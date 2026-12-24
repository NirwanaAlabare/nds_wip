<?php

namespace App\Http\Controllers\Warehouse;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\ChecksClosingPeriode;
use App\Http\Controllers\Traits\LogsActivity;
use App\Models\Cutting\CuttingReturnFabric;
use App\Models\Cutting\ScannedItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use \avadim\FastExcelLaravel\Excel as FastExcel;
use Carbon\Carbon;

/**
 * Penerimaan Retur Fabric dari Cutting (sisi Warehouse)
 *
 * Alur singkat:
 * 1. Cutting mengirim retur  -> baris baru di signalbit.retur_inmaterial_barcode_cutting
 *                               (received = 0, status PENDING). Ini "Antrian dari Cutting".
 *    Retur harus di-approve dulu (approved = 1, menu Approve Retur Cutting) sebelum bisa diterima.
 * 2. Warehouse menerima      -> dibuat dokumen GK/RI seperti RI barcode biasa:
 *                               bpb, whs_inmaterial_fabric (+ _det), whs_lokasi_inmaterial.
 *                               Baris retur ditandai received = 1, status TERIMA, no_ri = nomor RI.
 * 3. Dokumen RI masuk ke Report Mutasi Fabric Barcode (kolom retur), jadi saldo
 *    roll di Cutting otomatis berkurang.
 *
 * Catatan qty:
 * - Qty retur dari Cutting tercatat dalam satuan report mutasi (yard sudah jadi METER).
 * - Di Warehouse qty ditampilkan & disimpan dalam satuan gudang (satuan whs_bppb_det, mis. YRD).
 * - Kalau qty terima lebih kecil dari qty kirim, selisihnya dikembalikan ke scanned_item
 *   (roll dianggap masih punya sisa di Cutting).
 */
class WarehouseReturnInController extends Controller
{
    use ChecksClosingPeriode, LogsActivity;

    const SUPPLIER = 'Production - Cutting';
    const SOURCE_FORM = 'Retur Cutting';
    const TYPE_BC = 'INHOUSE';
    const TYPE_PCH = 'Pengembalian dari Produksi';
    const YARD_KE_METER = 0.9144;

    /**
     * Halaman utama
     */
    public function index()
    {
        // Daftar lokasi rak aktif untuk pilihan rak
        $lokasi = DB::connection('mysql_sb')->table('whs_master_lokasi')
            ->where('status', 'Active')
            ->orderBy('kode_lok')
            ->pluck('kode_lok');

        return view('warehouse.terima-retur-cutting.terima-retur-cutting', [
            'page' => 'dashboard-warehouse',
            'containerFluid' => true,
            'lokasi' => $lokasi,
            'minTgl' => $this->getMinTglRo(),
        ]);
    }

    /**
     * Ringkasan: antrian, RI pending, diterima hari ini, grafik 14 hari
     */
    public function summary()
    {
        $today = date('Y-m-d');

        // Antrian dari Cutting
        $antrian = $this->barisAntrian(CuttingReturnFabric::where('received', 0)->orderBy('created_at')->get());

        $umur = [0, 0, 0, 0]; // hari ini, 1 hari, 2 hari, >= 3 hari
        foreach ($antrian as $row) {
            $umur[min(3, $row['umur'])]++;
        }

        // Jumlah RI pending & RI hari ini
        $ri = DB::connection('mysql_sb')->selectOne("
            SELECT
                SUM(h.status = 'Pending') AS ri_pending,
                MIN(IF(h.status = 'Pending', h.tgl_dok, NULL)) AS ri_pending_terlama,
                SUM(h.tgl_dok = ?) AS ri_today
            FROM whs_inmaterial_fabric h
            WHERE h.source_form = ? AND h.status != 'Cancel'
        ", [$today, self::SOURCE_FORM]);

        // Jumlah roll di RI pending & RI hari ini
        $roll = DB::connection('mysql_sb')->selectOne("
            SELECT
                SUM(h.status = 'Pending') AS ri_pending_roll,
                SUM(h.tgl_dok = ?) AS ri_today_roll
            FROM whs_lokasi_inmaterial l
            JOIN whs_inmaterial_fabric h ON h.no_dok = l.no_dok
            WHERE h.source_form = ? AND h.status != 'Cancel'
        ", [$today, self::SOURCE_FORM]);

        // Grafik: jumlah roll diterima per hari (14 hari terakhir)
        $chart = DB::connection('mysql_sb')->select("
            SELECT h.tgl_dok AS tanggal, COUNT(l.id) AS roll, COUNT(DISTINCT h.no_dok) AS ri
            FROM whs_inmaterial_fabric h
            JOIN whs_lokasi_inmaterial l ON l.no_dok = h.no_dok
            WHERE h.source_form = ? AND h.status != 'Cancel' AND h.tgl_dok >= ?
            GROUP BY h.tgl_dok
        ", [self::SOURCE_FORM, date('Y-m-d', strtotime('-13 days'))]);

        return response()->json([
            'antrian_roll' => $antrian->count(),
            'antrian_ws' => $antrian->pluck('no_ws')->unique()->count(),
            'antrian_per_satuan' => $antrian->countBy('satuan'),
            'antrian_umur' => $umur,
            'antrian_terlama' => $antrian->min('tanggal'),
            'ri_pending' => (int) $ri->ri_pending,
            'ri_pending_roll' => (int) $roll->ri_pending_roll,
            'ri_pending_terlama' => $ri->ri_pending_terlama,
            'ri_today' => (int) $ri->ri_today,
            'ri_today_roll' => (int) $roll->ri_today_roll,
            'chart' => $chart,
        ]);
    }

    /**
     * Antrian dari Cutting: roll yang sudah dikirim Cutting tapi belum diterima Warehouse
     */
    public function queue(Request $request)
    {
        $rows = $this->barisAntrian(CuttingReturnFabric::where('received', 0)->orderBy('created_at')->get());
        $wsList = $rows->pluck('no_ws')->unique()->sort()->values();

        // Filter
        $search = strtolower(trim((string) $request->search));
        if ($search != '') {
            $rows = $rows->filter(function ($row) use ($search) {
                return str_contains(strtolower($row['id_roll'] . ' ' . $row['no_ws'] . ' ' . $row['item'] . ' ' . $row['created_by_username']), $search);
            });
        }
        if ($request->ws) {
            $rows = $rows->where('no_ws', $request->ws);
        }
        if ($request->umur != null && $request->umur != '' && $request->umur >= 0) {
            $rows = $rows->filter(function ($row) use ($request) {
                return min(3, $row['umur']) == $request->umur;
            });
        }

        $perSatuan = $rows->groupBy('satuan')->map(function ($list, $satuan) {
            return ['satuan' => $satuan, 'total_roll' => $list->count(), 'total_qty' => round($list->sum('qty_kirim'), 2)];
        })->values();

        $total = $rows->count();
        $perPage = max(1, (int) ($request->per_page ?: 40));
        $page = max(1, (int) ($request->page ?: 1));
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min($page, $lastPage);

        return response()->json([
            'data' => $rows->forPage($page, $perPage)->values(),
            'total' => $total,
            'page' => $page,
            'last_page' => $lastPage,
            'ws_list' => $wsList,
            'jumlah_ws' => $rows->pluck('no_ws')->unique()->count(),
            'per_satuan' => $perSatuan,
        ]);
    }

    /**
     * Daftar RI retur Cutting (server-side)
     */
    public function riList(Request $request)
    {
        [$where, $params] = $this->filterRi($request);

        // Jumlah per status (sebelum filter status, untuk angka di chip)
        $count = collect(DB::connection('mysql_sb')->select("
            SELECT h.status, COUNT(*) AS total
            FROM whs_inmaterial_fabric h
            WHERE $where
            GROUP BY h.status
        ", $params))->pluck('total', 'status');

        // Filter status
        if ($request->status && $request->status != 'all') {
            $where .= " AND h.status = ?";
            $params[] = $request->status;
        }

        // Total roll & qty per satuan untuk semua RI yang tersaring
        $perSatuan = DB::connection('mysql_sb')->select("
            SELECT l.satuan, COUNT(*) AS total_roll, ROUND(SUM(l.qty_aktual), 2) AS total_qty
            FROM whs_lokasi_inmaterial l
            JOIN whs_inmaterial_fabric h ON h.no_dok = l.no_dok
            WHERE $where
            GROUP BY l.satuan
        ", $params);

        // Header RI
        $headers = collect(DB::connection('mysql_sb')->select("
            SELECT h.id, h.no_dok, h.tgl_dok, h.status, h.deskripsi, h.created_by, h.created_at, h.approved_by, h.approved_date
            FROM whs_inmaterial_fabric h
            WHERE $where
            ORDER BY h.tgl_dok DESC, h.no_dok DESC
        ", $params));

        // Paging
        $total = $headers->count();
        $perPage = max(1, (int) ($request->per_page ?: 20));
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, (int) ($request->page ?: 1)), $lastPage);
        $headers = $headers->forPage($page, $perPage)->values();

        // Detail roll per RI (hanya RI di halaman ini)
        $lines = collect();
        if ($headers->count()) {
            $noDok = $headers->pluck('no_dok')->all();
            $tanda = implode(',', array_fill(0, count($noDok), '?'));

            $lines = collect(DB::connection('mysql_sb')->select("
                SELECT l.no_dok, l.no_barcode, l.no_ws, l.id_item, mi.itemdesc, l.qty_sj, l.qty_aktual, l.satuan, l.kode_lok
                FROM whs_lokasi_inmaterial l
                LEFT JOIN masteritem mi ON mi.id_item = l.id_item
                WHERE l.no_dok IN ($tanda)
                ORDER BY l.no_barcode
            ", $noDok))->groupBy('no_dok');
        }

        $data = $headers->map(function ($h) use ($lines) {
            $h->lines = $lines->get($h->no_dok, collect())->values();
            return $h;
        });

        return response()->json([
            'data' => $data,
            'total' => $total,
            'page' => $page,
            'last_page' => $lastPage,
            'count' => [
                'all' => (int) $count->sum(),
                'Pending' => (int) ($count['Pending'] ?? 0),
                'Approved' => (int) ($count['Approved'] ?? 0),
            ],
            'per_satuan' => $perSatuan,
        ]);
    }

    /**
     * Export Excel daftar RI (filter sama dengan tab Daftar RI, semua halaman). 1 baris = 1 roll.
     */
    public function export(Request $request)
    {
        [$where, $params] = $this->filterRi($request);

        if ($request->status && $request->status != 'all') {
            $where .= " AND h.status = ?";
            $params[] = $request->status;
        }

        $rows = DB::connection('mysql_sb')->select("
            SELECT h.no_dok, h.tgl_dok, l.no_ws, h.created_by, h.created_at, h.status,
                l.no_barcode, l.id_item, mi.itemdesc, l.qty_sj, l.qty_aktual, l.satuan, l.kode_lok, h.deskripsi
            FROM whs_inmaterial_fabric h
            JOIN whs_lokasi_inmaterial l ON l.no_dok = h.no_dok
            LEFT JOIN masteritem mi ON mi.id_item = l.id_item
            WHERE $where
            ORDER BY h.tgl_dok DESC, h.no_dok DESC, l.no_barcode
        ", $params);

        // Create Excel file using FastExcel
        $excel = FastExcel::create('data');
        $sheet = $excel->getSheet();

        // Headers
        $sheet->writeRow(['No RI', 'Tgl RI', 'WS', 'Tipe BC', 'Supplier', 'User', 'Waktu Input', 'Status', 'Barcode', 'ID Item', 'Item', 'Qty Kirim', 'Qty Terima', 'Satuan', 'Rak', 'Notes'])
            ->applyFontStyleBold()
            ->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

        foreach ($rows as $row) {
            $sheet->writeRow([
                $row->no_dok,
                $row->tgl_dok,
                $row->no_ws,
                self::TYPE_BC,
                self::SUPPLIER,
                $row->created_by,
                $row->created_at,
                $row->status,
                $row->no_barcode,
                $row->id_item,
                $row->itemdesc,
                (float) $row->qty_sj,
                (float) $row->qty_aktual,
                $row->satuan,
                $row->kode_lok,
                $row->deskripsi,
            ])->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        }

        $filename = 'Retur In Cutting ' . $request->date_from . ' - ' . $request->date_to . ' (' . Carbon::now()->format('Y-m-d H:i:s') . ').xlsx';

        return $excel->download($filename);
    }

    /**
     * Data untuk form penerimaan.
     * Baru  : semua roll di antrian.
     * Edit  : roll di RI tsb (sudah dicentang) + semua roll di antrian.
     */
    public function form($id = null)
    {
        $header = null;
        $rows = collect();

        if ($id) {
            $header = DB::connection('mysql_sb')->table('whs_inmaterial_fabric')
                ->where('id', $id)->where('source_form', self::SOURCE_FORM)->first();

            if (!$header) {
                return response()->json(['message' => 'RI tidak ditemukan.'], 404);
            }
            if ($header->status != 'Pending') {
                return response()->json(['message' => 'RI ' . $header->no_dok . ' sudah ' . $header->status . ', tidak bisa diedit.'], 400);
            }

            // Roll yang sudah ada di RI ini, lengkap dengan qty terima & rak
            $lokasi = DB::connection('mysql_sb')->table('whs_lokasi_inmaterial')
                ->where('no_dok', $header->no_dok)->get()->keyBy('no_barcode');

            $rows = $this->barisAntrian(CuttingReturnFabric::where('no_ri', $header->no_dok)->get())
                ->map(function ($row) use ($lokasi) {
                    $lok = $lokasi->get($row['id_roll']);
                    $row['dipilih'] = true;
                    // Sudah diterima di RI ini, tetap boleh disimpan ulang walaupun data lama belum di-approve
                    $row['sudah_di_ri'] = true;
                    $row['qty_terima'] = $lok ? round($lok->qty_aktual, 2) : $row['qty_kirim'];
                    $row['kode_lok'] = $lok ? $lok->kode_lok : '';
                    return $row;
                });
        }

        $antrian = $this->barisAntrian(CuttingReturnFabric::where('received', 0)->orderBy('created_at')->get())
            ->map(function ($row) {
                $row['dipilih'] = false;
                $row['qty_terima'] = $row['qty_kirim'];
                $row['kode_lok'] = '';
                return $row;
            });

        return response()->json([
            'header' => $header,
            'no_preview' => $header ? $header->no_dok : $this->nomorRi(date('Y-m-d'), false)['no_dok'],
            'rows' => $rows->concat($antrian)->values(),
        ]);
    }

    /**
     * Cek barcode yang di-scan tapi tidak ada di form (untuk pesan ke user)
     */
    public function cek($barcode = null)
    {
        $retur = CuttingReturnFabric::where('id_roll', $barcode)->orderBy('created_at', 'desc')->first();

        if (!$retur) {
            return response()->json(['message' => $barcode . ' tidak ada di data retur dari Cutting.'], 404);
        }

        if ($retur->received == 1) {
            $ri = DB::connection('mysql_sb')->table('whs_inmaterial_fabric')->where('no_dok', $retur->no_ri)->first();
            $lok = DB::connection('mysql_sb')->table('whs_lokasi_inmaterial')
                ->where('no_dok', $retur->no_ri)->where('no_barcode', $barcode)->first();

            return response()->json([
                'message' => $barcode . ' sudah diterima di ' . $retur->no_ri . ($ri ? ' (' . $ri->status . ')' : '') . ($lok ? ' · rak ' . $lok->kode_lok : '') . '.',
                'ri_id' => $ri ? $ri->id : null,
            ], 400);
        }

        if ($retur->approved != 1) {
            return response()->json(['message' => $barcode . ' belum di-approve, belum bisa diterima.'], 400);
        }

        return response()->json(['message' => $barcode . ' masih di antrian.']);
    }

    /**
     * Simpan penerimaan baru (buat dokumen GK/RI)
     */
    public function store(Request $request)
    {
        return $this->simpan($request, null);
    }

    /**
     * Simpan perubahan RI yang masih Pending
     */
    public function update(Request $request, $id = null)
    {
        return $this->simpan($request, $id);
    }

    /**
     * Hapus (cancel) RI yang masih Pending. Roll kembali ke antrian.
     * Caranya sama dengan Cancel di halaman Retur In (status Cancel, bpb cancel = Y).
     */
    public function destroy($id = null)
    {
        $user = Auth::user();

        $noDok = DB::transaction(function () use ($id, $user) {
            return DB::connection('mysql_sb')->transaction(function () use ($id, $user) {
                $header = DB::connection('mysql_sb')->table('whs_inmaterial_fabric')
                    ->where('id', $id)->where('source_form', self::SOURCE_FORM)->lockForUpdate()->first();

                if (!$header) {
                    abort(404, 'RI tidak ditemukan.');
                }
                if ($header->status != 'Pending') {
                    abort(400, 'RI ' . $header->no_dok . ' sudah ' . $header->status . ', tidak bisa dihapus.');
                }

                DB::connection('mysql_sb')->enableQueryLog();

                // 1. Roll kembali ke antrian (harus sebelum lokasi dihapus)
                $this->kembalikanKeAntrian($header->no_dok);

                // 2. Header & detail jadi Cancel
                DB::connection('mysql_sb')->table('whs_inmaterial_fabric')->where('no_dok', $header->no_dok)->update(['status' => 'Cancel']);
                DB::connection('mysql_sb')->table('whs_inmaterial_fabric_det')->where('no_dok', $header->no_dok)->update(['status' => 'N', 'qty_good' => 0]);

                // 3. bpb ditandai cancel
                DB::connection('mysql_sb')->table('bpb')->where('bpbno_int', $header->no_dok)->update([
                    'qty_temp' => DB::raw('qty'),
                    'qty' => 0,
                    'cancel' => 'Y',
                    'cancel_by' => $user->name,
                    'cancel_date' => now(),
                ]);

                // 4. Lokasi dipindah ke tabel cancel
                DB::connection('mysql_sb')->insert("INSERT INTO whs_lokasi_inmaterial_cancel SELECT * FROM whs_lokasi_inmaterial WHERE no_dok = ?", [$header->no_dok]);
                DB::connection('mysql_sb')->table('whs_lokasi_inmaterial')->where('no_dok', $header->no_dok)->delete();

                $this->logRawQueryActivity('Cancel BPB Retur Cutting', $header->no_dok, DB::connection('mysql_sb')->getQueryLog());
                DB::connection('mysql_sb')->flushQueryLog();

                return $header->no_dok;
            });
        });

        $this->hapusCacheCutting();

        return response()->json(['status' => 200, 'message' => $noDok . ' dihapus. Roll kembali ke antrian.', 'no_dok' => $noDok]);
    }

    /**
     * Kembalikan roll di RI ke antrian (received = 0).
     * Dipanggil saat RI dihapus / diedit, dan dari Cancel di halaman Retur In.
     * Harus dipanggil SEBELUM whs_lokasi_inmaterial RI tsb dihapus.
     */
    public function kembalikanKeAntrian($noDok)
    {
        $lokasi = DB::connection('mysql_sb')->table('whs_lokasi_inmaterial')
            ->where('no_dok', $noDok)->get()->keyBy('no_barcode');

        $returs = CuttingReturnFabric::where('no_ri', $noDok)->lockForUpdate()->get();

        foreach ($returs as $retur) {
            // Batalkan selisih qty yang dulu dikembalikan ke scanned_item
            $lok = $lokasi->get($retur->id_roll);
            if ($lok) {
                $selisih = $this->selisihTerima($retur, $lok->qty_aktual, $lok->satuan);
                $this->ubahScannedItem($retur->id_roll, -$selisih, $retur->unit);
            }

            $retur->update([
                'received' => 0,
                'status' => 'PENDING',
                'received_by' => null,
                'received_by_username' => null,
                'received_at' => null,
                'no_ri' => null,
            ]);
        }

        return $returs->count();
    }

    /* =====================================================================
     * Proses simpan (baru & edit)
     * ===================================================================== */

    private function simpan(Request $request, $id)
    {
        $request->validate([
            'tgl' => 'required|date',
            'lines' => 'required|array|min:1',
            'lines.*.id' => 'required',
            'lines.*.qty' => 'required|numeric|min:0.01',
            'lines.*.kode_lok' => 'required|string',
        ], [
            'lines.required' => 'Pilih minimal 1 roll.',
            'lines.*.kode_lok.required' => 'Semua roll wajib diisi rak.',
            'lines.*.qty.min' => 'Qty terima harus lebih dari 0.',
        ]);

        $tgl = $request->tgl;
        $note = mb_substr(trim((string) $request->note), 0, 255);
        $lines = collect($request->lines)->keyBy('id');
        $user = Auth::user();

        // Cek tanggal
        if ($tgl > date('Y-m-d')) {
            abort(400, 'Tgl RI tidak boleh lebih dari hari ini.');
        }
        $minTgl = $this->getMinTglRo();
        if ($minTgl && $tgl < $minTgl) {
            abort(400, "Tgl RI tidak boleh sebelum $minTgl (periode sudah closed).");
        }
        if ($this->isTglRoClosed($tgl)) {
            abort(400, "Tgl RI $tgl berada pada periode yang sudah closed.");
        }

        // Cek rak
        $rakAda = DB::connection('mysql_sb')->table('whs_master_lokasi')
            ->where('status', 'Active')
            ->whereIn('kode_lok', $lines->pluck('kode_lok')->unique())
            ->pluck('kode_lok');
        $rakSalah = $lines->pluck('kode_lok')->unique()->diff($rakAda);
        if ($rakSalah->count()) {
            abort(400, 'Rak tidak dikenal: ' . $rakSalah->implode(', '));
        }

        // Transaction di 2 koneksi: signalbit (dokumen RI) & laravel_nds (scanned_item)
        $noDok = DB::transaction(function () use ($id, $tgl, $note, $lines, $user) {
            return DB::connection('mysql_sb')->transaction(function () use ($id, $tgl, $note, $lines, $user) {
                DB::connection('mysql_sb')->enableQueryLog();

                // Id retur yang sebelumnya sudah ada di RI yang diedit (boleh disimpan ulang tanpa cek approve)
                $idDiRiLama = [];

                if ($id) {
                    // ===== Edit: pakai nomor lama, isi dokumen dibuat ulang =====
                    $header = DB::connection('mysql_sb')->table('whs_inmaterial_fabric')
                        ->where('id', $id)->where('source_form', self::SOURCE_FORM)->lockForUpdate()->first();

                    if (!$header) {
                        abort(404, 'RI tidak ditemukan.');
                    }
                    if ($header->status != 'Pending') {
                        abort(400, 'RI ' . $header->no_dok . ' sudah ' . $header->status . ', tidak bisa diedit.');
                    }

                    $nomor = [
                        'no_dok' => $header->no_dok,
                        'bpbno' => DB::connection('mysql_sb')->table('bpb')->where('bpbno_int', $header->no_dok)->value('bpbno'),
                    ];

                    $idDiRiLama = CuttingReturnFabric::where('no_ri', $header->no_dok)->pluck('id')->all();

                    // Roll lama dikembalikan dulu ke antrian, lalu isi dokumen lama dihapus
                    $this->kembalikanKeAntrian($header->no_dok);
                    DB::connection('mysql_sb')->table('whs_lokasi_inmaterial')->where('no_dok', $header->no_dok)->delete();
                    DB::connection('mysql_sb')->table('whs_inmaterial_fabric_det')->where('no_dok', $header->no_dok)->delete();
                    DB::connection('mysql_sb')->table('bpb')->where('bpbno_int', $header->no_dok)->delete();
                    DB::connection('mysql_sb')->table('whs_inmaterial_fabric')->where('no_dok', $header->no_dok)->delete();
                } else {
                    $nomor = $this->nomorRi($tgl, true);
                }

                // Roll yang dipilih harus masih di antrian
                $returs = CuttingReturnFabric::whereIn('id', $lines->keys())->lockForUpdate()->get();
                if ($returs->count() != $lines->count()) {
                    abort(400, 'Ada roll yang sudah dibatalkan Cutting. Muat ulang form.');
                }
                $sudahDiterima = $returs->where('received', 1)->pluck('id_roll');
                if ($sudahDiterima->count()) {
                    abort(400, 'Sudah diterima di RI lain: ' . $sudahDiterima->implode(', '));
                }
                $belumApprove = $returs->filter(function ($retur) use ($idDiRiLama) {
                    return $retur->approved != 1 && !in_array($retur->id, $idDiRiLama);
                })->pluck('id_roll');
                if ($belumApprove->count()) {
                    abort(400, 'Retur belum di-approve, belum bisa diterima: ' . $belumApprove->implode(', '));
                }

                // Data gudang per roll (WS, item, harga, dll) dari pengeluaran terakhir
                $info = $this->infoGudang($returs->pluck('id_roll')->unique()->values()->all());

                $baris = [];
                foreach ($returs as $retur) {
                    $g = $info->get($retur->id_roll);
                    if (!$g) {
                        abort(400, 'Data pengeluaran gudang roll ' . $retur->id_roll . ' tidak ditemukan.');
                    }

                    $line = $lines->get($retur->id);
                    $qtyKirim = $this->konversi($retur->qty, $retur->unit, $g->satuan);
                    $qtyTerima = round((float) $line['qty'], 2);

                    if ($qtyTerima > $qtyKirim + 0.005) {
                        abort(400, 'Qty terima ' . $retur->id_roll . ' melebihi qty kirim (' . $qtyKirim . ' ' . $g->satuan . ').');
                    }

                    $baris[] = [
                        'retur' => $retur,
                        'gudang' => $g,
                        'qty_kirim' => $qtyKirim,
                        'qty_terima' => $qtyTerima,
                        'kode_lok' => $line['kode_lok'],
                    ];
                }

                $this->buatDokumen($nomor, $tgl, $note, $baris, $user);

                // Tandai retur sudah diterima + kembalikan selisih qty ke scanned_item
                foreach ($baris as $b) {
                    $retur = $b['retur'];
                    $retur->update([
                        'received' => 1,
                        'status' => 'TERIMA',
                        'received_by' => $user->id,
                        'received_by_username' => $user->username,
                        'received_at' => now(),
                        'no_ri' => $nomor['no_dok'],
                    ]);

                    $selisih = $this->selisihTerima($retur, $b['qty_terima'], $b['gudang']->satuan);
                    $this->ubahScannedItem($retur->id_roll, $selisih, $retur->unit);
                }

                $this->logRawQueryActivity($id ? 'Update BPB Retur Cutting' : 'Create BPB Retur Cutting', $nomor['no_dok'], DB::connection('mysql_sb')->getQueryLog());
                DB::connection('mysql_sb')->flushQueryLog();

                return $nomor['no_dok'];
            });
        });

        $this->hapusCacheCutting();

        $header = DB::connection('mysql_sb')->table('whs_inmaterial_fabric')->where('no_dok', $noDok)->first();

        return response()->json([
            'status' => 200,
            'message' => $noDok . ($id ? ' diperbarui.' : ' tersimpan.'),
            'data' => $header,
        ]);
    }

    /**
     * Buat isi dokumen RI: bpb, whs_inmaterial_fabric (+ det), whs_lokasi_inmaterial.
     * Isinya mengikuti RI barcode biasa (ReturInMaterialController::storeNew).
     */
    private function buatDokumen($nomor, $tgl, $note, $baris, $user)
    {
        $now = now();
        $noBppbList = collect($baris)->pluck('gudang.no_bppb')->unique()->values()->all();

        // Data dokumen pengeluaran (bppb) per no_bppb + id_item
        $bppb = DB::connection('mysql_sb')->table('bppb as a')
            ->leftJoin('masteritem as mi', 'mi.id_item', '=', 'a.id_item')
            ->leftJoin('mastersupplier as s', 's.id_supplier', '=', 'a.id_supplier')
            ->whereIn('a.bppbno_int', $noBppbList)
            ->select('a.bppbno_int', 'a.bppbno_req', 'a.id_item', 'a.id_item_fg', 'a.unit', 'a.curr', 'a.price', 'a.id_gudang', 'a.id_so_det', 'a.id_supplier', 's.supplier', 'mi.matclass')
            ->get()
            ->keyBy(function ($row) {
                return $row->bppbno_int . '|' . $row->id_item;
            });

        // Kelompokkan roll per no_bppb + item + jo (1 baris bpb & det per kelompok)
        $kelompok = collect($baris)->groupBy(function ($b) {
            return $b['gudang']->no_bppb . '|' . $b['gudang']->id_item . '|' . $b['gudang']->id_jo;
        });

        $dataBpb = [];
        $dataDet = [];
        foreach ($kelompok as $list) {
            $g = $list->first()['gudang'];
            $p = $bppb->get($g->no_bppb . '|' . $g->id_item);
            $qty = round($list->sum('qty_terima'), 2);

            $dataBpb[] = [
                'id_item' => $g->id_item,
                'id_item_fg' => $p->id_item_fg ?? null,
                'qty' => 0,
                'qty_temp' => $qty,
                'unit' => $p->unit ?? $g->satuan,
                'curr' => $p->curr ?? null,
                'price' => $p->price ?? null,
                'remark' => '',
                'jam_masuk' => '',
                'nomor_mobil' => '',
                'pono' => '',
                'id_supplier' => $p->id_supplier ?? null,
                'invno' => $p->bppbno_req ?? '',
                'bpbno' => $nomor['bpbno'],
                'bpbno_int' => $nomor['no_dok'],
                'bpbdate' => $tgl,
                'jenis_dok' => self::TYPE_BC,
                'tujuan' => '',
                'username' => $user->name,
                'use_kite' => '1',
                'kpno' => $g->no_ws,
                'id_gudang' => $p->id_gudang ?? null,
                'nomor_rak' => '',
                'status_retur' => 'Y',
                'bppbno_ri' => $g->no_bppb,
                'bppbno' => $g->no_bppb,
                'id_jo' => $g->id_jo,
                'id_so_det' => $p->id_so_det ?? null,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            $dataDet[] = [
                'no_dok' => $nomor['no_dok'],
                'tgl_dok' => $tgl,
                'no_ws' => $g->no_ws,
                'no_po' => $g->no_po ?? '',
                'id_jo' => $g->id_jo,
                'id_item' => $g->id_item,
                'kode_item' => $g->goods_code,
                'produk_item' => $p->matclass ?? null,
                'desc_item' => $g->itemdesc,
                'qty_po' => 0,
                'qty_good' => $qty,
                'qty_reject' => 0,
                'unit' => $p->unit ?? $g->satuan,
                'curr' => $p->curr ?? null,
                'price' => $p->price ?? null,
                'status' => 'Y',
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        // Lokasi rak per roll
        $dataLokasi = [];
        foreach ($baris as $b) {
            $g = $b['gudang'];
            $dataLokasi[] = [
                'no_barcode' => $g->id_roll,
                'no_dok' => $nomor['no_dok'],
                'no_ws' => $g->no_ws,
                'id_jo' => $g->id_jo,
                'id_item' => $g->id_item,
                'kode_item' => $g->goods_code,
                'item_desc' => $g->itemdesc,
                'no_roll' => $g->no_roll,
                'no_roll_buyer' => $g->no_roll_buyer,
                'no_lot' => $g->no_lot ?: '-',
                'qty_sj' => $b['qty_kirim'],
                'qty_aktual' => $b['qty_terima'],
                'satuan' => $g->satuan,
                'kode_lok' => $b['kode_lok'],
                'status' => 'Y',
                'created_by' => $user->name,
                'created_at' => $now,
                'updated_at' => $now,
                'nilai_barang' => (float) $g->price_in + (float) $g->nilai_barang,
                'no_barcode_old' => $g->id_roll,
                'np_curr' => $g->np_curr,
                'np_tgl_in' => $g->np_tgl_in,
                'np_price' => $g->np_price,
            ];
        }

        $first = $bppb->first();
        $noInvoice = $bppb->pluck('bppbno_req')->filter()->unique()->implode(', ');

        DB::connection('mysql_sb')->table('bpb')->insert($dataBpb);
        DB::connection('mysql_sb')->table('whs_inmaterial_fabric')->insert([
            'no_dok' => $nomor['no_dok'],
            'tgl_dok' => $tgl,
            'tgl_shipp' => $tgl,
            'supplier' => $first->supplier ?? self::SUPPLIER,
            'type_dok' => '',
            'no_po' => '',
            'no_ws' => '',
            'type_bc' => self::TYPE_BC,
            'type_pch' => self::TYPE_PCH,
            'ori_dok' => '',
            'no_invoice' => $noInvoice,
            'type_material' => 'Fabric',
            'deskripsi' => $note,
            'status' => 'Pending',
            'created_by' => $user->name,
            'source_form' => self::SOURCE_FORM,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::connection('mysql_sb')->table('whs_inmaterial_fabric_det')->insert($dataDet);
        DB::connection('mysql_sb')->table('whs_lokasi_inmaterial')->insert($dataLokasi);
    }

    /**
     * Nomor RI: GK/RI/MMYY/00001 (urut per bulan) & bpbno F00001-R.
     * $simpan = true -> counter di tempbpb ikut diperbarui (sama seperti storeNew).
     */
    private function nomorRi($tgl, $simpan)
    {
        $a = DB::connection('mysql_sb')->selectOne("
            SELECT CONCAT('GK-IN-', DATE_FORMAT(?, '%Y')) mattype,
                IF(MAX(bpbno_int) IS NULL, '00001', LPAD(MAX(SUBSTR(bpbno_int, 12, 5)) + 1, 5, 0)) nomor,
                CONCAT('GK/RI/', DATE_FORMAT(?, '%m'), DATE_FORMAT(?, '%y'), '/', IF(MAX(bpbno_int) IS NULL, '00001', LPAD(MAX(SUBSTR(bpbno_int, 12, 5)) + 1, 5, 0))) no_dok
            FROM bpb WHERE MONTH(bpbdate) = MONTH(?) AND YEAR(bpbdate) = YEAR(?) AND LEFT(bpbno_int, 2) = 'GK'
        ", [$tgl, $tgl, $tgl, $tgl, $tgl]);

        if (!$simpan) {
            return ['no_dok' => $a->no_dok, 'bpbno' => null];
        }

        $b = DB::connection('mysql_sb')->selectOne("
            SELECT 'RI.F' mattype,
                IF(MAX(bpbno_int) IS NULL, '00001', LPAD(MAX(SUBSTR(bpbno, 2, 5)) + 1, 5, 0)) nomor,
                CONCAT('F', IF(MAX(bpbno_int) IS NULL, '00001', LPAD(MAX(SUBSTR(bpbno, 2, 5)) + 1, 5, 0)), '-R') bpbno
            FROM bpb WHERE LEFT(bpbno_int, 5) = 'GK/RI'
        ");

        foreach ([[$a->mattype, $a->nomor], [$b->mattype, $b->nomor]] as [$mattype, $nomor]) {
            DB::connection('mysql_sb')->table('tempbpb')->updateOrInsert(['Mattype' => $mattype], ['BPBNo' => $nomor]);
        }

        return ['no_dok' => $a->no_dok, 'bpbno' => $b->bpbno];
    }

    /* =====================================================================
     * Fungsi bantu
     * ===================================================================== */

    /**
     * WHERE untuk daftar RI & export: RI dari modul ini (bukan Cancel) + filter tanggal & cari.
     * Hasil: [string where, array params] untuk raw query (alias header = h).
     */
    private function filterRi(Request $request)
    {
        $where = "h.source_form = ? AND h.status != 'Cancel'";
        $params = [self::SOURCE_FORM];

        if ($request->date_from) {
            $where .= " AND h.tgl_dok >= ?";
            $params[] = $request->date_from;
        }
        if ($request->date_to) {
            $where .= " AND h.tgl_dok <= ?";
            $params[] = $request->date_to;
        }

        // Cari di no RI, user, atau barcode / rak / WS roll di dalam RI
        $search = trim((string) $request->search);
        if ($search != '') {
            $where .= " AND (
                h.no_dok LIKE ? OR h.created_by LIKE ?
                OR h.no_dok IN (
                    SELECT no_dok FROM whs_lokasi_inmaterial
                    WHERE no_dok LIKE 'GK/RI%' AND (no_barcode LIKE ? OR kode_lok LIKE ? OR no_ws LIKE ?)
                )
            )";
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like, $like, $like);
        }

        return [$where, $params];
    }

    /**
     * Data gudang per roll dari pengeluaran (whs_bppb_det) terakhir roll tsb
     */
    private function infoGudang(array $idRolls)
    {
        if (empty($idRolls)) {
            return collect();
        }

        $tanda = implode(',', array_fill(0, count($idRolls), '?'));

        $rows = DB::connection('mysql_sb')->select("
            SELECT
                wbd.id_roll, wbd.no_bppb, wbd.id_item, wbd.id_jo, wbd.satuan,
                wbd.no_roll, wbd.no_roll_buyer, wbd.no_lot, wbd.price_in, wbd.nilai_barang,
                IFNULL(wbd.np_curr_rev, wbd.np_curr) AS np_curr,
                wbd.np_tgl_in,
                IFNULL(wbd.np_price_rev, wbd.np_price) AS np_price,
                mi.goods_code, mi.itemdesc, ac.kpno AS no_ws, bi.no_po
            FROM whs_bppb_det wbd
            JOIN (
                -- pengeluaran terakhir per roll
                SELECT id_roll, MAX(id) AS id
                FROM whs_bppb_det
                WHERE status = 'Y' AND no_bppb NOT LIKE '%MT%' AND id_roll IN ($tanda)
                GROUP BY id_roll
            ) terakhir ON terakhir.id = wbd.id
            LEFT JOIN masteritem mi ON mi.id_item = wbd.id_item
            LEFT JOIN jo_det jd ON jd.id_jo = wbd.id_jo
            LEFT JOIN so ON so.id = jd.id_so
            LEFT JOIN act_costing ac ON ac.id = so.id_cost
            LEFT JOIN whs_barcode_in bi ON bi.no_barcode = wbd.id_roll
        ", $idRolls);

        return collect($rows)->keyBy('id_roll');
    }

    /**
     * Baris retur -> data tampilan (qty dalam satuan gudang)
     */
    private function barisAntrian($returs)
    {
        $info = $this->infoGudang($returs->pluck('id_roll')->unique()->values()->all());
        $today = strtotime(date('Y-m-d'));

        return $returs->map(function ($r) use ($info, $today) {
            $g = $info->get($r->id_roll);
            $satuan = $g ? $g->satuan : $r->unit;

            return [
                'id' => $r->id,
                'id_roll' => $r->id_roll,
                'tanggal' => $r->tanggal,
                'umur' => max(0, (int) round(($today - strtotime($r->tanggal)) / 86400)),
                'created_at' => $r->created_at ? $r->created_at->format('Y-m-d H:i:s') : null,
                'created_by_username' => $r->created_by_username,
                'qty_retur' => $r->qty,
                'unit_retur' => $r->unit,
                'qty_kirim' => $this->konversi($r->qty, $r->unit, $satuan),
                'satuan' => $satuan,
                'id_item' => $g->id_item ?? null,
                'item' => $g->itemdesc ?? '-',
                'no_ws' => $g->no_ws ?? '-',
                'ada_data_gudang' => (bool) $g,
                // Retur baru bisa diterima Warehouse setelah di-approve (menu Approve Retur Cutting)
                'approved' => $r->approved == 1,
                'sudah_di_ri' => false,
            ];
        })->values();
    }

    /**
     * Selisih qty kirim - qty terima, dalam satuan retur (satuan report mutasi)
     */
    private function selisihTerima($retur, $qtyTerima, $satuanTerima)
    {
        $terima = $this->konversi($qtyTerima, $satuanTerima, $retur->unit);
        return max(0, round($retur->qty - $terima, 2));
    }

    /**
     * Tambah (qty positif) / kurangi (qty negatif) saldo scanned_item
     */
    private function ubahScannedItem($idRoll, $qty, $unit)
    {
        if (abs($qty) < 0.005) {
            return;
        }

        $scannedItem = ScannedItem::where('id_roll', $idRoll)->lockForUpdate()->first();
        if ($scannedItem) {
            $scannedItem->qty = max(0, round($scannedItem->qty + $this->konversi($qty, $unit, $scannedItem->unit), 2));
            $scannedItem->save();
        }
    }

    /**
     * Konversi yard <-> meter. Satuan lain tidak dikonversi.
     */
    private function konversi($qty, $dariUnit, $keUnit)
    {
        $yard = ['YARD', 'YRD'];
        $dari = strtoupper(trim((string) $dariUnit));
        $ke = strtoupper(trim((string) $keUnit));

        if (in_array($dari, $yard) && $ke == 'METER') {
            return round($qty * self::YARD_KE_METER, 2);
        }
        if ($dari == 'METER' && in_array($ke, $yard)) {
            return round($qty / self::YARD_KE_METER, 2);
        }
        return round($qty, 2);
    }

    /**
     * Saldo roll di modul Cutting di-cache 10 menit. Dihapus supaya langsung ikut berubah.
     */
    private function hapusCacheCutting()
    {
        Cache::forget('cutting-return-saldo-mutasi-' . date('Y-m-d'));
    }
}
