<?php

namespace App\Http\Controllers\Stocker;

use App\Http\Controllers\Controller;
use App\Models\Stocker\Stocker;
use Carbon\Carbon;
use DB;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use avadim\FastExcelLaravel\Excel as FastExcel;

/**
 * Riwayat perubahan stocker_input dari activity_log (trait LogsActivity di model Stocker). Hanya tampilan.
 *
 * Hanya perubahan lewat event model yang tercatat. Stocker::insert(), update / delete massal lewat
 * query builder, dan raw query tidak menghasilkan log.
 */
class StockerActivityLogController extends Controller
{
    private const ACTIVITIES = ['created', 'updated', 'deleted'];

    // activity_log besar (DB bersama), jadi pencarian tanpa ID stocker dibatasi rentang tanggalnya
    private const MAX_RANGE_DAYS = 31;

    // Pencarian ID stocker yang sudah terhapus harus membaca isi properties, jadi rentangnya lebih sempit
    private const MAX_DELETED_LOOKUP_DAYS = 7;

    private const MAX_STOCKERS = 500;

    private const MAX_EXPORT_ROWS = 20000;

    public function index()
    {
        return view('stocker.tools.stocker-activity-log', [
            'page' => 'dashboard-stocker',
            'activities' => self::ACTIVITIES,
            'maxRangeDays' => self::MAX_RANGE_DAYS,
            'maxDeletedLookupDays' => self::MAX_DELETED_LOOKUP_DAYS,
        ]);
    }

    public function list(Request $request)
    {
        $filter = $this->filter($request);

        if (is_string($filter)) {
            return response()->json(['status' => 400, 'message' => $filter], 400);
        }

        $query = $this->query($filter);
        $total = (clone $query)->count();

        $length = min(max((int) $request->input('length', 25), 1), 100);
        $ids = $this->latestFirst($query)
            ->offset(max((int) $request->input('start', 0), 0))
            ->limit($length)
            ->pluck('activity_log.id');

        return response()->json([
            'draw' => (int) $request->input('draw'),
            'recordsTotal' => $total,
            'recordsFiltered' => $total,
            'data' => $this->rows($ids),
            'not_found' => $filter['not_found'],
        ]);
    }

    public function export(Request $request)
    {
        $filter = $this->filter($request);

        if (is_string($filter)) {
            return response()->json(['status' => 400, 'message' => $filter], 400);
        }

        // Ambil ID dulu (ringan), isi properties dibaca bertahap
        $ids = $this->latestFirst($this->query($filter))
            ->limit(self::MAX_EXPORT_ROWS + 1)
            ->pluck('activity_log.id');

        if ($ids->count() > self::MAX_EXPORT_ROWS) {
            return response()->json([
                'status' => 400,
                'message' => 'Data lebih dari '.number_format(self::MAX_EXPORT_ROWS, 0, ',', '.').' baris. Persempit filter.',
            ], 400);
        }

        $excel = FastExcel::create('data');
        $sheet = $excel->getSheet();
        $sheet->writeRow(
            ['Log ID', 'Waktu', 'Activity', 'ID Stocker', 'No. Form', 'WS', 'Color', 'Size', 'Panel', 'Part', 'Group', 'Perubahan', 'Route', 'User'],
            ['font-style' => 'bold']
        );
        $sheet->writeAreas();

        foreach ($ids->chunk(500) as $chunk) {
            foreach ($this->rows($chunk) as $row) {
                $changes = array_map(function ($change) use ($row) {
                    return $row['activity'] == 'updated'
                        ? $change['field'].': '.($change['old_unknown'] ? '(nilai lama tidak tercatat)' : ($change['old'] ?? '-')).' -> '.($change['new'] ?? '-')
                        : $change['field'].': '.$change['new'];
                }, $row['changes']);

                $sheet->writeRow([
                    $row['id'],
                    $row['created_at'],
                    $row['activity'],
                    $row['id_qr_stocker'] ?? '',
                    $row['no_form'] ?? '',
                    $row['ws'] ?? '',
                    $row['color'] ?? '',
                    $row['size'] ?? '',
                    $row['panel'] ?? '',
                    $row['part'] ?? '',
                    $row['group'] ?? '',
                    implode("\n", $changes),
                    $row['route'] ?? '',
                    $row['user'] ?? '',
                ]);
            }
        }

        return $excel->download('Log_Aktivitas_Stocker_'.date('Ymd_His').'.xlsx');
    }

    /**
     * Validasi & olah filter. Mengembalikan string (pesan error) jika filter tidak bisa dipakai.
     *
     * @return array|string
     */
    private function filter(Request $request)
    {
        $validated = $request->validate([
            'date_from' => 'required|date_format:Y-m-d',
            'date_to' => 'required|date_format:Y-m-d|after_or_equal:date_from',
            'stocker' => 'nullable|string|max:20000',
            'activity' => 'nullable|in:'.implode(',', self::ACTIVITIES),
            'user' => 'nullable|string|max:100',
        ]);

        $from = Carbon::parse($validated['date_from'])->startOfDay();
        $to = Carbon::parse($validated['date_to'])->addDay()->startOfDay();
        $days = $from->diffInDays($to);

        $filter = [
            'from' => $from->toDateTimeString(),
            'to' => $to->toDateTimeString(),
            'activity' => $validated['activity'] ?? null,
            'user' => trim($validated['user'] ?? ''),
            'subject_ids' => null,
            'not_found' => [],
        ];

        $qrCodes = collect(preg_split('/[\s,;]+/', $validated['stocker'] ?? '', -1, PREG_SPLIT_NO_EMPTY))
            ->map(fn ($qr) => strtoupper($qr))
            ->unique()
            ->values();

        if ($qrCodes->isEmpty()) {
            return $days > self::MAX_RANGE_DAYS
                ? 'Rentang tanggal maksimal '.self::MAX_RANGE_DAYS.' hari. Isi ID Stocker untuk melihat seluruh riwayatnya.'
                : $filter;
        }

        if ($qrCodes->count() > self::MAX_STOCKERS) {
            return 'Maksimal '.self::MAX_STOCKERS.' ID stocker.';
        }

        // Termasuk stocker yang sudah di-cancel
        $found = Stocker::withoutGlobalScopes()->whereIn('id_qr_stocker', $qrCodes)->pluck('id', 'id_qr_stocker');
        $missing = $qrCodes->diff($found->keys()->map(fn ($qr) => strtoupper($qr)))->values();

        if ($missing->isNotEmpty() && $days <= self::MAX_DELETED_LOOKUP_DAYS) {
            $deleted = $this->deletedStockerIds($missing, $filter);
            $missing = $missing->diff($deleted->keys())->values();
            $found = $found->values()->merge($deleted->flatten());
        }

        // subject_id bertipe varchar : harus string, angka membuat index tidak terpakai (baca semua log stocker)
        $filter['subject_ids'] = $found->values()->map(fn ($id) => (string) $id)->unique()->values()->all();
        $filter['not_found'] = $missing->all();

        return $filter;
    }

    /**
     * ID stocker yang sudah tidak ada di stocker_input, dicari dari isi log pada rentang tanggal filter.
     * Hasil di-cache sebentar supaya pindah halaman tabel tidak mengulang pencarian.
     *
     * @return Collection id_qr_stocker => daftar subject_id
     */
    private function deletedStockerIds(Collection $qrCodes, array $filter): Collection
    {
        $key = 'stocker-activity-log-deleted:'.md5($qrCodes->implode(',').$filter['from'].$filter['to']);

        $found = Cache::remember($key, now()->addMinutes(5), function () use ($qrCodes, $filter) {
            $qrColumn = "JSON_UNQUOTE(JSON_EXTRACT(properties, '$.attributes.id_qr_stocker'))";

            return DB::table('activity_log')
                ->selectRaw("subject_id, {$qrColumn} as id_qr_stocker")
                ->where('subject_type', Stocker::class)
                ->where('created_at', '>=', $filter['from'])
                ->where('created_at', '<', $filter['to'])
                ->whereIn(DB::raw($qrColumn), $qrCodes->all())
                ->distinct()
                ->get()
                ->groupBy(fn ($row) => strtoupper($row->id_qr_stocker))
                ->map(fn ($rows) => $rows->pluck('subject_id')->all())
                ->all();
        });

        return collect($found);
    }

    private function query(array $filter)
    {
        return DB::table('activity_log')
            ->where('activity_log.subject_type', Stocker::class)
            ->when(
                $filter['subject_ids'] !== null,
                // ID stocker diisi : seluruh riwayatnya, tanpa batas tanggal
                fn ($q) => $q->whereIn('activity_log.subject_id', $filter['subject_ids']),
                fn ($q) => $q->where('activity_log.created_at', '>=', $filter['from'])->where('activity_log.created_at', '<', $filter['to'])
            )
            ->when($filter['activity'], fn ($q, $activity) => $q->where('activity_log.description', $activity))
            ->when($filter['user'] !== '', fn ($q) => $q->whereIn(
                'activity_log.causer_id',
                DB::table('users')->where('username', 'like', '%'.$filter['user'].'%')->pluck('id')
            ));
    }

    private function latestFirst($query)
    {
        return $query->orderByDesc('activity_log.created_at')->orderByDesc('activity_log.id');
    }

    /**
     * Baris siap tampil. Info stocker diambil dari isi log, jadi stocker yang sudah terhapus tetap terbaca.
     */
    private function rows(Collection $ids): array
    {
        if ($ids->isEmpty()) {
            return [];
        }

        $logs = $this->latestFirst(DB::table('activity_log'))
            ->leftJoin('users', 'users.id', '=', 'activity_log.causer_id')
            ->whereIn('activity_log.id', $ids->values())
            ->get([
                'activity_log.id',
                'activity_log.created_at',
                'activity_log.description',
                'activity_log.subject_id',
                'activity_log.properties',
                'users.username',
            ])
            ->map(function ($log) {
                $log->properties = json_decode($log->properties, true) ?: [];
                $log->stocker = $log->properties['attributes'] ?? [];

                return $log;
            });

        $lookup = fn ($table, $column) => DB::table($table)
            ->whereIn('id', $logs->pluck('stocker.'.$column)->filter()->unique()->values())
            ->pluck('no_form', 'id');

        $forms = $lookup('form_cut_input', 'form_cut_id');
        $rejects = $lookup('form_cut_reject', 'form_reject_id');
        $pieces = $lookup('form_cut_piece', 'form_piece_id');
        $parts = DB::table('part_detail')
            ->join('master_part', 'master_part.id', '=', 'part_detail.master_part_id')
            ->whereIn('part_detail.id', $logs->pluck('stocker.part_detail_id')->filter()->unique()->values())
            ->pluck('master_part.nama_part', 'part_detail.id');

        return $logs->map(function ($log) use ($forms, $rejects, $pieces, $parts) {
            $stocker = $log->stocker;

            return [
                'id' => $log->id,
                'created_at' => $log->created_at,
                'activity' => $log->description,
                'subject_id' => $log->subject_id,
                'id_qr_stocker' => $stocker['id_qr_stocker'] ?? null,
                'no_form' => $forms[$stocker['form_cut_id'] ?? ''] ?? $rejects[$stocker['form_reject_id'] ?? ''] ?? $pieces[$stocker['form_piece_id'] ?? ''] ?? null,
                'ws' => $stocker['act_costing_ws'] ?? null,
                'color' => $stocker['color'] ?? null,
                'size' => $stocker['size'] ?? null,
                'panel' => $stocker['panel'] ?? null,
                'part' => $parts[$stocker['part_detail_id'] ?? ''] ?? null,
                'group' => $stocker['group_stocker'] ?? null,
                'changes' => $this->changes($log->description, $stocker, $log->properties['old'] ?? []),
                'route' => $log->properties['route'] ?? null,
                'user' => $log->username,
            ];
        })->all();
    }

    /**
     * updated : hanya kolom yang nilainya berubah (updated_at diabaikan).
     * created / deleted : semua kolom yang terisi.
     *
     * Jika model di-update setelah di-select sebagian kolom saja, kolom yang tidak di-select tercatat null
     * di 'old', padahal belum tentu berubah. Kolom seperti itu ditandai old_unknown & ditaruh paling akhir.
     */
    private function changes(string $activity, array $attributes, array $old): array
    {
        $changes = [];
        $unknown = [];

        // Kolom ini selalu terisi di stocker_input, jadi null di 'old' berarti tidak ikut di-select
        $partial = collect(['id_qr_stocker', 'so_det_id', 'created_at'])
            ->contains(fn ($field) => isset($attributes[$field]) && !isset($old[$field]));

        foreach ($attributes as $field => $value) {
            $new = $this->displayValue($value);

            if ($activity == 'updated') {
                $before = $this->displayValue($old[$field] ?? null);

                // Dibandingkan sebagai string : range_awal "15" dan 15 dianggap sama
                if ($field != 'updated_at' && $before !== $new) {
                    if ($partial && $before === null) {
                        $unknown[] = ['field' => $field, 'old' => null, 'new' => $new, 'old_unknown' => true];
                    } else {
                        $changes[] = ['field' => $field, 'old' => $before, 'new' => $new, 'old_unknown' => false];
                    }
                }
            } elseif ($new !== null) {
                $changes[] = ['field' => $field, 'old' => null, 'new' => $new, 'old_unknown' => false];
            }
        }

        return array_merge($changes, $unknown);
    }

    private function displayValue($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (!is_scalar($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        // Tanggal di log tersimpan dalam UTC, disamakan dengan jam aplikasi
        if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\.\d+Z$/', $value)) {
            return Carbon::parse($value)->setTimezone(config('app.timezone'))->toDateTimeString();
        }

        return (string) $value;
    }
}
