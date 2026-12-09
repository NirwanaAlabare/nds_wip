<?php

namespace App\Http\Controllers\Stocker;

use App\Http\Controllers\Controller;
use App\Models\Cutting\FormCutInput;
use DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * Riwayat Reset Stocker Form / Reset Stocker by ID.
 *
 * Dibaca langsung dari file log channel 'resetStockerForm' (storage/logs/resetStockerForm, driver daily).
 * Isi log berupa dump var_export: [0 => 'Deleting Data', 1 => 'By ...', 2.. => Collection data yang dihapus].
 * Log hanya diurai dengan regex (tidak di-eval).
 */
class ResetStockerFormLogController extends Controller
{
    private const CHANNEL = 'resetStockerForm';

    // Batas total ukuran file yang dibaca dalam sekali pencarian
    private const MAX_READ_BYTES = 30 * 1024 * 1024;

    // Penanda awal collection pada dump log (tanpa backslash depan, sama dengan format input Restore Stocker Log)
    private const COLLECTION_MARKER = 'Illuminate\Support\Collection::__set_state(array(';

    // Awal satu entri log: [2026-12-03 15:04:12] local.INFO:
    private const ENTRY_HEADER = '/^\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\] [\w-]+\.(\w+): /m';

    public function index()
    {
        return view('stocker.tools.reset-stocker-form-log', [
            'page' => 'dashboard-stocker',
        ]);
    }

    public function list(Request $request)
    {
        $validated = $request->validate([
            'date_from' => 'required|date_format:Y-m-d',
            'date_to' => 'required|date_format:Y-m-d|after_or_equal:date_from',
            'search' => 'nullable|string|max:255',
        ]);

        $search = trim($validated['search'] ?? '');
        $files = $this->logFiles($validated['date_from'], $validated['date_to']);

        $totalSize = array_sum(array_map('filesize', $files));
        if ($totalSize > self::MAX_READ_BYTES) {
            return response()->json([
                'status' => 400,
                'message' => 'Ukuran log pada rentang tanggal ini terlalu besar ('.round($totalSize / 1024 / 1024, 1).' MB). Persempit rentang tanggal.',
            ], 400);
        }

        $entries = [];
        foreach ($files as $date => $path) {
            $content = file_get_contents($path);

            foreach ($this->splitEntries($content) as $entry) {
                $summary = $this->summarizeEntry($entry['text']);
                $summary['file_date'] = $date;
                $summary['offset'] = $entry['offset'];
                $summary['waktu'] = $entry['waktu'];
                $summary['level'] = $entry['level'];
                $summary['match'] = $search === '' || stripos($entry['text'], $search) !== false;

                $entries[] = $summary;
            }

            unset($content);
        }

        // No. form dari form_cut_id
        $formCutIds = collect($entries)->pluck('form_cut_ids')->flatten()->unique()->filter()->values();
        $noForms = $formCutIds->isNotEmpty() ?
            FormCutInput::whereIn('id', $formCutIds)->pluck('no_form', 'id') :
            collect();

        $data = [];
        foreach ($entries as $entry) {
            $forms = [];
            foreach ($entry['form_cut_ids'] as $id) {
                $forms[] = $noForms[$id] ?? 'Form #'.$id;
            }
            foreach ($entry['form_reject_ids'] as $id) {
                $forms[] = 'Reject #'.$id;
            }
            foreach ($entry['form_piece_ids'] as $id) {
                $forms[] = 'Piece #'.$id;
            }
            $entry['forms'] = $forms;

            // pencarian juga mencakup no. form hasil lookup
            if (!$entry['match'] && stripos(implode(' ', $forms), $search) === false) {
                continue;
            }

            unset($entry['match'], $entry['form_cut_ids'], $entry['form_reject_ids'], $entry['form_piece_ids']);
            $data[] = $entry;
        }

        usort($data, function ($a, $b) {
            return strcmp($b['waktu'], $a['waktu']);
        });

        return response()->json([
            'status' => 200,
            'data' => $data,
            'files' => count($files),
        ]);
    }

    public function detail(Request $request)
    {
        $validated = $request->validate([
            'file_date' => 'required|date_format:Y-m-d',
            'offset' => 'required|integer|min:0',
        ]);

        $entry = $this->readEntry($validated['file_date'], (int) $validated['offset']);
        if (is_string($entry)) {
            return response()->json(['status' => 404, 'message' => $entry], 404);
        }

        $summary = $this->summarizeEntry($entry['text']);

        // Data dipisah per baris, ditandai apakah sudah ada di DB (sudah di-restore / tidak pernah terhapus)
        $collections = [];
        foreach ($this->parseCollections($entry['text']) as $collection) {
            if ($collection['count'] < 1) {
                continue;
            }

            $rows = $this->parseRows($collection['dump']);
            $existing = $collection['table'] ? $this->existingRows($collection['table'], $rows) : [];

            $columns = [];
            foreach ($rows as $row) {
                $columns = array_merge($columns, array_diff(array_keys($row), $columns));
            }

            $collections[] = [
                'index' => $collection['index'],
                'table' => $collection['table'],
                'label' => $collection['label'],
                'restorable' => $collection['table'] !== null,
                'columns' => $columns,
                'rows' => array_map(function ($row, $i) use ($existing) {
                    return [
                        'row' => $i,
                        'exists' => $existing[$i] ?? null,
                        'data' => $row,
                    ];
                }, $rows, array_keys($rows)),
            ];
        }

        return response()->json([
            'status' => 200,
            'waktu' => $entry['waktu'],
            'user' => $summary['user'],
            'collections' => $collections,
        ]);
    }

    /**
     * Restore baris terpilih dari satu entri log.
     * Data diambil ulang dari file log (bukan dari kiriman browser) dan di-insert dengan ID aslinya,
     * supaya relasi antar tabel (stocker_id / id_qr_stocker) tetap tersambung.
     */
    public function restore(Request $request)
    {
        $validated = $request->validate([
            'file_date' => 'required|date_format:Y-m-d',
            'offset' => 'required|integer|min:0',
            'selections' => 'required|array',
            'selections.*' => 'array',
            'selections.*.*' => 'integer|min:0',
        ]);

        $entry = $this->readEntry($validated['file_date'], (int) $validated['offset']);
        if (is_string($entry)) {
            return response()->json(['status' => 404, 'message' => $entry], 404);
        }

        $collections = collect($this->parseCollections($entry['text']))->keyBy('index');

        $inserted = [];
        $skipped = [];

        try {
            DB::transaction(function () use ($validated, $collections, &$inserted, &$skipped) {
                foreach ($validated['selections'] as $collectionIndex => $rowIndexes) {
                    $collection = $collections->get((int) $collectionIndex);
                    if (!$collection || !$collection['table'] || count($rowIndexes) < 1) {
                        continue;
                    }

                    $table = $collection['table'];
                    $rows = $this->parseRows($collection['dump']);
                    $tableColumns = array_flip(DB::getSchemaBuilder()->getColumnListing($table));

                    $selectedRows = [];
                    foreach (array_unique($rowIndexes) as $rowIndex) {
                        if (isset($rows[$rowIndex])) {
                            $selectedRows[$rowIndex] = $rows[$rowIndex];
                        }
                    }

                    $existing = $this->existingRows($table, $selectedRows);

                    foreach ($selectedRows as $rowIndex => $row) {
                        $label = $collection['label'].' '.($row['id_qr_stocker'] ?? ('#'.($row['id'] ?? $rowIndex)));

                        if (!empty($existing[$rowIndex])) {
                            $skipped[] = $label.' ('.$existing[$rowIndex].')';
                            continue;
                        }

                        // kolom yang sudah tidak ada di tabel dibuang
                        DB::table($table)->insert(array_intersect_key($row, $tableColumns));
                        $inserted[$collection['label']] = ($inserted[$collection['label']] ?? 0) + 1;
                    }
                }
            });
        } catch (\Throwable $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Restore gagal, tidak ada data yang dikembalikan.<br><small>'.e($e->getMessage()).'</small>',
            ], 500);
        }

        Log::channel('daily')->info('Restore Reset Stocker Log', [
            'by' => Auth::user() ? Auth::user()->id.' '.Auth::user()->username : 'System',
            'log' => $validated['file_date'].' @'.$validated['offset'].' ('.$entry['waktu'].')',
            'inserted' => $inserted,
            'skipped' => $skipped,
        ]);

        $message = count($inserted) > 0 ?
            'Data dikembalikan :<br>'.implode('<br>', array_map(function ($label, $count) {
                return '<b>'.e($label).'</b> : '.$count.' baris';
            }, array_keys($inserted), $inserted)) :
            'Tidak ada data yang dikembalikan.';

        if (count($skipped) > 0) {
            $message .= '<br><br>Dilewati (sudah ada) : '.count($skipped).' baris';
        }

        return response()->json([
            'status' => 200,
            'message' => $message,
            'inserted' => $inserted,
            'skipped' => $skipped,
        ]);
    }

    /**
     * Ambil satu entri log berdasarkan tanggal file & offset byte.
     * Mengembalikan [waktu, text] atau pesan error (string).
     */
    private function readEntry($fileDate, $offset)
    {
        $path = $this->logFiles($fileDate, $fileDate)[$fileDate] ?? null;
        if (!$path) {
            return 'File log tidak ditemukan.';
        }

        $content = file_get_contents($path);

        // offset harus tepat di awal entri
        if ($offset >= strlen($content) || !preg_match('/\G\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\] [\w-]+\.(\w+): /', $content, $header, 0, $offset)) {
            return 'Entri log tidak ditemukan. File log mungkin sudah berubah, muat ulang data.';
        }

        $end = strlen($content);
        if (preg_match(self::ENTRY_HEADER, $content, $next, PREG_OFFSET_CAPTURE, $offset + 1)) {
            $end = $next[0][1];
        }

        return [
            'waktu' => $header[1],
            'text' => substr($content, $offset, $end - $offset),
        ];
    }

    /**
     * Baris pada dump collection: tiap "(object) array(...)" jadi array kolom => nilai.
     */
    private function parseRows($dump)
    {
        $parts = explode('(object) array(', $dump);
        array_shift($parts);

        $rows = [];
        foreach ($parts as $part) {
            preg_match_all("/'(\w+)' => ('(?:[^'\\\\]|\\\\.)*'|NULL|true|false|-?\d+(?:\.\d+)?(?:E[+-]?\d+)?)/", $part, $matches, PREG_SET_ORDER);

            $row = [];
            foreach ($matches as $match) {
                $row[$match[1]] = $this->parseValue($match[2]);
            }

            $rows[] = $row;
        }

        return $rows;
    }

    private function parseValue($value)
    {
        if ($value === 'NULL') return null;
        if ($value === 'true') return true;
        if ($value === 'false') return false;
        if ($value[0] === "'") return $this->unescape(substr($value, 1, -1));

        return preg_match('/[.E]/', $value) ? (float) $value : (int) $value;
    }

    /**
     * Baris yang sudah ada di DB: [row index => alasan].
     * Dicek dari id, dan untuk stocker juga dari id_qr_stocker.
     */
    private function existingRows($table, $rows)
    {
        $ids = array_filter(array_column($rows, 'id'), function ($id) {
            return $id !== null;
        });

        $existingIds = [];
        foreach (array_chunk(array_values($ids), 1000) as $chunk) {
            $existingIds = array_merge($existingIds, DB::table($table)->whereIn('id', $chunk)->pluck('id')->all());
        }
        $existingIds = array_flip($existingIds);

        $existingQrs = [];
        if ($table == 'stocker_input') {
            $qrs = array_filter(array_column($rows, 'id_qr_stocker'));
            foreach (array_chunk(array_values($qrs), 1000) as $chunk) {
                $existingQrs = array_merge($existingQrs, DB::table($table)->whereIn('id_qr_stocker', $chunk)->pluck('id_qr_stocker')->all());
            }
            $existingQrs = array_flip($existingQrs);
        }

        $existing = [];
        foreach ($rows as $index => $row) {
            if (isset($row['id']) && isset($existingIds[$row['id']])) {
                $existing[$index] = 'ID sudah ada';
            } else if (isset($row['id_qr_stocker']) && isset($existingQrs[$row['id_qr_stocker']])) {
                $existing[$index] = 'ID QR sudah dipakai';
            }
        }

        return $existing;
    }

    /**
     * File log daily dalam rentang tanggal: [Y-m-d => path].
     */
    private function logFiles($dateFrom, $dateTo)
    {
        $basePath = config('logging.channels.'.self::CHANNEL.'.path');
        $dir = dirname($basePath);
        $name = pathinfo($basePath, PATHINFO_FILENAME);

        $files = [];
        foreach (glob($dir.DIRECTORY_SEPARATOR.$name.'-*.log') ?: [] as $path) {
            if (!preg_match('/^'.preg_quote($name, '/').'-(\d{4}-\d{2}-\d{2})\.log$/', basename($path), $match)) {
                continue;
            }

            if ($match[1] >= $dateFrom && $match[1] <= $dateTo) {
                $files[$match[1]] = $path;
            }
        }

        ksort($files);

        return $files;
    }

    /**
     * Pecah isi file menjadi entri log: [offset, waktu, level, text].
     */
    private function splitEntries($content)
    {
        preg_match_all(self::ENTRY_HEADER, $content, $matches, PREG_OFFSET_CAPTURE);

        $entries = [];
        $count = count($matches[0]);
        for ($i = 0; $i < $count; $i++) {
            $start = $matches[0][$i][1];
            $end = $i + 1 < $count ? $matches[0][$i + 1][1] : strlen($content);

            $entries[] = [
                'offset' => $start,
                'waktu' => $matches[1][$i][0],
                'level' => $matches[2][$i][0],
                'text' => substr($content, $start, $end - $start),
            ];
        }

        return $entries;
    }

    /**
     * Ringkasan satu entri: user, data stocker yang dihapus dan jumlah baris per tabel.
     */
    private function summarizeEntry($text)
    {
        $user = preg_match("/^  1 => 'By (.*)',\r?$/m", $text, $match) ? $this->unescape($match[1]) : '-';

        $collections = $this->parseCollections($text);

        $stocker = collect($collections)->firstWhere('table', 'stocker_input');
        $stockerDump = $stocker ? $stocker['dump'] : '';

        return [
            'user' => $user,
            'stockers' => $this->values($stockerDump, 'id_qr_stocker'),
            'ws' => array_values(array_unique($this->values($stockerDump, 'act_costing_ws'))),
            'color' => array_values(array_unique($this->values($stockerDump, 'color'))),
            'panel' => array_values(array_unique($this->values($stockerDump, 'panel'))),
            'size' => array_values(array_unique($this->values($stockerDump, 'size'))),
            'form_cut_ids' => $this->ids($this->values($stockerDump, 'form_cut_id')),
            'form_reject_ids' => $this->ids($this->values($stockerDump, 'form_reject_id')),
            'form_piece_ids' => $this->ids($this->values($stockerDump, 'form_piece_id')),
            'counts' => array_values(array_map(function ($collection) {
                return ['label' => $collection['label'], 'count' => $collection['count']];
            }, array_filter($collections, function ($collection) {
                return $collection['count'] > 0;
            }))),
        ];
    }

    /**
     * Ambil tiap Collection pada entri beserta tabel asalnya.
     * Urutan & jumlah collection berbeda antar versi kode, jadi tabel ditebak dari kolomnya.
     */
    private function parseCollections($text)
    {
        $parts = preg_split('/^  (\d+) => ?\r?$/m', $text, -1, PREG_SPLIT_DELIM_CAPTURE);

        $collections = [];
        for ($i = 1; $i + 1 < count($parts); $i += 2) {
            $body = $parts[$i + 1];
            $start = strpos($body, self::COLLECTION_MARKER);
            $end = strrpos($body, '))');

            if ($start === false || $end === false || $end < $start) {
                continue;
            }

            $dump = substr($body, $start, $end + 2 - $start);
            $table = $this->guessTable($dump);

            $collections[] = [
                'index' => (int) $parts[$i],
                'table' => $table,
                'label' => $this->tableLabel($table),
                'count' => substr_count($dump, '(object) array('),
                'dump' => $dump,
            ];
        }

        return $collections;
    }

    private function guessTable($dump)
    {
        preg_match_all("/^\s+'(\w+)' => /m", $dump, $matches);
        $keys = array_flip($matches[1]);

        // kolom pembeda tiap tabel
        if (isset($keys['part_detail_id'], $keys['range_awal'])) return 'stocker_input';
        if (isset($keys['det_alokasi'])) return 'dc_in_input';
        if (isset($keys['alokasi'], $keys['tgl_trans'])) return 'secondary_in_input';
        if (isset($keys['batch'], $keys['tgl_trans']) && !isset($keys['qty_awal'])) return 'secondary_inhouse_in_input';
        if (isset($keys['qty_awal'], $keys['tgl_trans'])) return 'secondary_inhouse_input';
        if (isset($keys['detail_rack_id'])) return 'rack_detail_stocker';
        if (isset($keys['trolley_id'])) return 'trolley_stocker';
        if (isset($keys['nama_line'], $keys['loading_plan_id'])) return 'loading_line';

        return null;
    }

    private function tableLabel($table)
    {
        $labels = [
            'stocker_input' => 'Stocker',
            'dc_in_input' => 'DC In',
            'secondary_in_input' => 'Secondary In',
            'secondary_inhouse_in_input' => 'Secondary Inhouse In',
            'secondary_inhouse_input' => 'Secondary Inhouse',
            'rack_detail_stocker' => 'Rack',
            'trolley_stocker' => 'Trolley',
            'loading_line' => 'Loading Line',
        ];

        return $labels[$table] ?? 'Lainnya';
    }

    /**
     * Semua nilai sebuah kolom pada dump var_export (NULL dilewati).
     */
    private function values($dump, $key)
    {
        if (!$dump) {
            return [];
        }

        preg_match_all("/'".preg_quote($key, '/')."' => (?:'((?:[^'\\\\]|\\\\.)*)'|(-?\d+(?:\.\d+)?))/", $dump, $matches, PREG_SET_ORDER);

        $values = [];
        foreach ($matches as $match) {
            $values[] = isset($match[2]) && $match[2] !== '' ? $match[2] : $this->unescape($match[1]);
        }

        return $values;
    }

    // ID unik selain kosong / 0
    private function ids($values)
    {
        return array_values(array_unique(array_filter($values, function ($value) {
            return $value !== '' && $value !== '0';
        })));
    }

    private function unescape($value)
    {
        return str_replace(["\\'", '\\\\'], ["'", '\\'], $value);
    }
}
