<?php

namespace App\Http\Controllers\Cutting;

use App\Http\Controllers\Controller;
use App\Models\Cutting\CuttingReturnFabric;
use App\Models\Cutting\ScannedItem;
use App\Services\CuttingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use \avadim\FastExcelLaravel\Excel as FastExcel;
use Carbon\Carbon;

/**
 * Retur Fabric Cutting ke Warehouse.
 *
 * Alur singkat:
 * 1. Cutting scan barcode roll  -> tampil saldo roll menurut scanned_item (di-sync dulu lewat fixRollQty).
 * 2. Cutting isi qty retur      -> simpan ke signalbit.retur_inmaterial_barcode_cutting
 *                                  (status PENDING) lalu scanned_item di-sync ulang.
 * 3. Selama masih PENDING, retur boleh dibatalkan (saldo dikembalikan).
 *    Qty retur boleh diubah selama belum di-approve dan belum diterima Warehouse.
 * 4. Warehouse menerima         -> received = 1, status TERIMA (diisi dari sisi Warehouse).
 *
 * Saldo roll:
 * - Diambil dari scanned_item versi terbaru, satuan METER / KGM (yard dikonversi ke meter).
 *   Retur cutting (pending & sudah diterima) ikut alur qty roll di CuttingService
 *   (fixRollQty / fixChainedQty), dihitung per waktu kirim.
 * - Saldo Mutasi Fabric Barcode hanya sebagai pembanding (peringatan kalau selisih).
 * - Daftar semua roll : roll diambil dari query Mutasi Fabric Barcode (cache 10 menit),
 *   qty-nya dari scanned_item.
 *
 * Catatan: scanned_item ada di laravel_nds (koneksi default), tabel retur ada di
 * signalbit (koneksi mysql_sb). Karena beda koneksi, simpan & batal dibungkus
 * transaction di kedua koneksi.
 */
class CuttingReturnController extends Controller
{
    /**
     * Lama cache daftar saldo semua roll (detik).
     */
    private const CACHE_DETIK = 600;

    /**
     * Batas selisih saldo mutasi vs scanned_item yang dianggap wajar (pembulatan).
     */
    private const TOLERANSI = 1;

    private const YARD_KE_METER = 0.9144;

    /**
     * Raw query dasar tabel retur + info item dari scanned_item (beda database, server sama).
     */
    private const RETUR_SQL = "
        SELECT rc.*, si.id_item, si.detail_item, si.qty AS saldo
        FROM retur_inmaterial_barcode_cutting rc
        LEFT JOIN laravel_nds.scanned_item si ON si.id_roll = rc.id_roll
    ";

    /**
     * Halaman utama.
     */
    public function index()
    {
        return view('cutting.cutting-return.cutting-return', [
            'page' => 'dashboard-cutting',
            'subPageGroup' => 'proses-cutting',
            'subPage' => 'cutting-return',
            'containerFluid' => true,
        ]);
    }

    /**
     * Ringkasan untuk kotak di kanan atas.
     */
    public function summary()
    {
        // Jumlah roll yang masih punya saldo, per satuan
        $rollPerUnit = collect($this->saldoSemuaRoll()['rows'])
            ->groupBy('unit')
            ->map(function ($rows) {
                return $rows->count();
            });

        $returToday = CuttingReturnFabric::where('tanggal', date('Y-m-d'))->count();
        $returPending = CuttingReturnFabric::where('received', 0)->count();
        $oldestPending = CuttingReturnFabric::where('received', 0)->min('tanggal');

        return response()->json([
            'roll_per_unit' => $rollPerUnit,
            'retur_today' => $returToday,
            'retur_pending' => $returPending,
            'oldest_pending' => $oldestPending ? substr($oldestPending, 0, 10) : null,
        ]);
    }

    /**
     * Daftar roll yang masih ada di Cutting (saldo mutasi > 0), per halaman.
     */
    public function rolls(Request $request)
    {
        $saldo = $this->saldoSemuaRoll();
        $rows = $this->filterCari(collect($saldo['rows']), $request->search);

        // Jumlah roll & total qty per satuan (sebelum filter satuan, supaya chip tetap menampilkan jumlahnya)
        $perUnit = $rows->groupBy('unit')->map(function ($unitRows, $unit) {
            return [
                'unit' => $unit,
                'total_roll' => $unitRows->count(),
                'total_qty' => round($unitRows->sum('qty'), 2),
            ];
        })->values();

        $rows = $this->filterSatuan($rows, $request->unit);

        $perPage = $request->per_page ? (int) $request->per_page : 40;
        $page = $request->page ? (int) $request->page : 1;
        $lastPage = max(1, (int) ceil($rows->count() / $perPage));
        $page = min($page, $lastPage);

        return response()->json([
            'data' => $this->addColor($rows->forPage($page, $perPage)->values()),
            'total' => $rows->count(),
            'page' => $page,
            'last_page' => $lastPage,
            'per_unit' => $perUnit,
            'generated_at' => $saldo['generated_at'],
        ]);
    }

    /**
     * Export Excel roll yang masih ada di Cutting (filter sama dengan tampilan, semua halaman).
     * qty_konv: METER -> YARD, YARD -> METER. Satuan lain (mis. KGM) sama dengan qty & unit asli.
     */
    public function exportRolls(Request $request)
    {
        $rows = $this->filterCari(collect($this->saldoSemuaRoll()['rows']), $request->search);
        $rows = $this->filterSatuan($rows, $request->unit);

        // Create Excel file using FastExcel
        $excel = FastExcel::create('data');
        $sheet = $excel->getSheet();

        // Headers
        $sheet->writeRow(['id_roll', 'id_item', 'detail_item', 'qty', 'unit', 'qty_konv', 'unit_konv'])
            ->applyFontStyleBold()
            ->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

        foreach ($rows as $row) {
            $unitKonv = $this->satuanKonversi($row['unit']);

            $sheet->writeRow([
                $row['id_roll'],
                $row['id_item'],
                $row['detail_item'],
                (float) $row['qty'],
                $row['unit'],
                $this->konversi($row['qty'], $row['unit'], $unitKonv),
                $unitKonv,
            ])->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        }

        $filename = 'Roll di Cutting (' . Carbon::now()->format('Y-m-d H:i:s') . ').xlsx';

        return $excel->download($filename);
    }

    /**
     * Export Excel histori pengeluaran (filter tanggal, cari, status sama dengan tampilan, semua halaman).
     */
    public function exportHistory(Request $request)
    {
        [$where, $params] = $this->filterHistory($request, true);

        $rows = DB::connection('mysql_sb')->select(self::RETUR_SQL . " WHERE $where ORDER BY rc.created_at DESC", $params);

        // Create Excel file using FastExcel
        $excel = FastExcel::create('data');
        $sheet = $excel->getSheet();

        // Headers
        $sheet->writeRow(['tanggal', 'jam', 'id_roll', 'id_item', 'detail_item', 'qty', 'unit', 'qty_konv', 'unit_konv', 'dikirim_oleh', 'status', 'diterima_oleh', 'tgl_diterima'])
            ->applyFontStyleBold()
            ->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

        foreach ($rows as $row) {
            $unitKonv = $this->satuanKonversi($row->unit);
            $createdAt = $row->created_at ? Carbon::parse($row->created_at) : null;

            $sheet->writeRow([
                $createdAt ? $createdAt->format('Y-m-d') : $row->tanggal,
                $createdAt ? $createdAt->format('H:i') : '',
                $row->id_roll,
                $row->id_item,
                $row->detail_item,
                (float) $row->qty,
                $row->unit,
                $this->konversi($row->qty, $row->unit, $unitKonv),
                $unitKonv,
                $row->created_by_username,
                $row->received ? 'Terima' : 'Pending',
                $row->received_by_username,
                $row->received_at,
            ])->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        }

        $filename = 'Histori Retur Fabric ' . $request->date_from . ' - ' . $request->date_to . ' (' . Carbon::now()->format('Y-m-d H:i:s') . ').xlsx';

        return $excel->download($filename);
    }

    /**
     * Cari 1 roll berdasarkan barcode (dipakai saat scan dan saat buka detail).
     */
    public function scan($id = null)
    {
        $idRoll = strtoupper(trim($id));

        $roll = $this->saldoSatuRoll($idRoll);

        if (!$roll) {
            return response()->json([
                'status' => 404,
                'message' => 'Roll ' . $idRoll . ' belum pernah di-scan di Cutting.',
            ], 404);
        }

        // Riwayat retur roll ini
        $history = DB::connection('mysql_sb')->select(self::RETUR_SQL . " WHERE rc.id_roll = ? ORDER BY rc.created_at DESC", [$idRoll]);

        return response()->json([
            'status' => 200,
            'roll' => $roll,
            'history' => $history,
        ]);
    }

    /**
     * Simpan retur. Qty yang dikirim dalam satuan saldo mutasi (METER / KGM).
     */
    public function store(Request $request)
    {
        $request->validate([
            'id_roll' => 'required',
            'qty' => 'required|numeric|min:0.01',
        ]);

        $idRoll = strtoupper(trim($request->id_roll));
        $qty = round((float) $request->qty, 2);

        // Roll yang sedang dipakai di meja tidak boleh diretur
        if ($this->rollSedangDipakai($idRoll)) {
            return response()->json([
                'status' => 400,
                'message' => 'Roll ini sedang dipakai di form cutting yang belum selesai.',
            ], 400);
        }

        $user = Auth::user();

        // Transaction di 2 koneksi (laravel_nds & signalbit). scanned_item dikunci dulu
        // (lockForUpdate) supaya retur roll yang sama tidak diproses bersamaan.
        $result = DB::transaction(function () use ($idRoll, $qty, $user) {
            return DB::connection('mysql_sb')->transaction(function () use ($idRoll, $qty, $user) {
                $scannedItem = ScannedItem::where('id_roll', $idRoll)->lockForUpdate()->first();

                if (!$scannedItem) {
                    return ['status' => 404, 'message' => 'Roll ' . $idRoll . ' belum pernah di-scan di Cutting.'];
                }

                // Saldo = scanned_item setelah di-sync, dihitung setelah roll dikunci supaya selalu yang terbaru
                $roll = $this->saldoSatuRoll($idRoll, false);

                if ($roll['qty'] <= 0) {
                    return ['status' => 400, 'message' => 'Saldo roll ini sudah 0, tidak bisa diretur.'];
                }

                if ($qty > $roll['qty']) {
                    return ['status' => 400, 'message' => 'Qty retur melebihi saldo roll (' . $roll['qty'] . ' ' . $roll['unit'] . ').'];
                }

                $retur = CuttingReturnFabric::create([
                    'id_roll' => $idRoll,
                    'tanggal' => date('Y-m-d'),
                    'qty' => $qty,
                    'unit' => $roll['unit'],
                    'status' => 'PENDING',
                    'received' => 0,
                    'created_by' => $user ? $user->id : null,
                    'created_by_username' => $user ? $user->username : null,
                ]);

                // Kurangi saldo scanned_item : sync ulang (retur cutting sudah masuk alur qty roll)
                $this->syncScannedItem($idRoll, -$qty, $roll['unit']);

                return ['status' => 200, 'message' => 'Retur tersimpan.', 'data' => $retur];
            });
        });

        return response()->json($result, $result['status']);
    }

    /**
     * Batalkan retur (hanya bisa selama Warehouse belum terima).
     */
    public function destroy($id = null)
    {
        $result = DB::transaction(function () use ($id) {
            return DB::connection('mysql_sb')->transaction(function () use ($id) {
                $retur = CuttingReturnFabric::where('id', $id)->lockForUpdate()->first();

                if (!$retur) {
                    return ['status' => 404, 'message' => 'Data retur tidak ditemukan.'];
                }

                if ($retur->received == 1 || $retur->status != 'PENDING') {
                    return ['status' => 400, 'message' => 'Sudah diterima Warehouse, tidak bisa dibatalkan.'];
                }

                ScannedItem::where('id_roll', $retur->id_roll)->lockForUpdate()->first();

                $retur->delete();

                // Kembalikan saldo scanned_item : sync ulang (retur yang dihapus tidak dihitung lagi)
                $this->syncScannedItem($retur->id_roll, $retur->qty, $retur->unit);

                $roll = $this->saldoSatuRoll($retur->id_roll, false, false);

                return [
                    'status' => 200,
                    'message' => 'Retur dibatalkan.',
                    'saldo' => $roll ? $roll['qty'] : null,
                    'unit' => $roll ? $roll['unit'] : $retur->unit,
                ];
            });
        });

        return response()->json($result, $result['status']);
    }

    /**
     * Ubah qty retur yang sudah dikirim.
     * Hanya bisa selama belum di-approve dan belum diterima Warehouse.
     * Qty baru maksimal = saldo roll sekarang + qty retur lama (qty lama dianggap kembali dulu ke roll).
     */
    public function update(Request $request, $id = null)
    {
        $request->validate([
            'qty' => 'required|numeric|min:0.01',
        ]);

        $qtyBaru = round((float) $request->qty, 2);

        $result = DB::transaction(function () use ($id, $qtyBaru) {
            return DB::connection('mysql_sb')->transaction(function () use ($id, $qtyBaru) {
                $retur = CuttingReturnFabric::where('id', $id)->lockForUpdate()->first();

                if (!$retur) {
                    return ['status' => 404, 'message' => 'Data retur tidak ditemukan.'];
                }

                if ($retur->approved == 1) {
                    return ['status' => 400, 'message' => 'Retur ' . $retur->id_roll . ' sudah di-approve, qty tidak bisa diubah.'];
                }

                if ($retur->received == 1 || $retur->status != 'PENDING') {
                    return ['status' => 400, 'message' => 'Sudah diterima Warehouse, qty tidak bisa diubah.'];
                }

                $qtyLama = round((float) $retur->qty, 2);

                if ($qtyBaru == $qtyLama) {
                    return ['status' => 400, 'message' => 'Qty retur tidak berubah.'];
                }

                // Qty retur ditambah = ada fabric yang keluar lagi dari roll, roll tidak boleh sedang dipakai di meja
                if ($qtyBaru > $qtyLama && $this->rollSedangDipakai($retur->id_roll)) {
                    return ['status' => 400, 'message' => 'Roll ini sedang dipakai di form cutting yang belum selesai, qty retur tidak bisa ditambah.'];
                }

                $scannedItem = ScannedItem::where('id_roll', $retur->id_roll)->lockForUpdate()->first();

                if (!$scannedItem) {
                    return ['status' => 404, 'message' => 'Roll ' . $retur->id_roll . ' belum pernah di-scan di Cutting.'];
                }

                // Saldo setelah di-sync (retur lama sudah terpotong di sini)
                $roll = $this->saldoSatuRoll($retur->id_roll, false);
                $maksimal = round($roll['qty'] + $this->konversi($qtyLama, $retur->unit, $roll['unit']), 2);
                $qtyBaruRoll = $this->konversi($qtyBaru, $retur->unit, $roll['unit']);

                if ($qtyBaruRoll > $maksimal) {
                    return ['status' => 400, 'message' => 'Qty retur melebihi saldo roll. Maksimal ' . $maksimal . ' ' . $roll['unit'] . '.'];
                }

                $retur->qty = $qtyBaru;
                $retur->save();

                // Saldo scanned_item : sync ulang (selisih qty lama - qty baru kembali / keluar dari roll)
                $this->syncScannedItem($retur->id_roll, $qtyLama - $qtyBaru, $retur->unit);

                $roll = $this->saldoSatuRoll($retur->id_roll, false, false);

                return [
                    'status' => 200,
                    'message' => 'Qty retur diubah.',
                    'data' => $retur,
                    'qty_lama' => $qtyLama,
                    'saldo' => $roll ? $roll['qty'] : null,
                    'unit' => $roll ? $roll['unit'] : $retur->unit,
                ];
            });
        });

        return response()->json($result, $result['status']);
    }

    /**
     * Roll sedang dipakai di form cutting yang belum selesai.
     */
    private function rollSedangDipakai($idRoll)
    {
        return DB::table('form_cut_input_detail')
            ->join('form_cut_input', 'form_cut_input.id', '=', 'form_cut_input_detail.form_cut_id')
            ->where('form_cut_input_detail.id_roll', $idRoll)
            ->whereIn('form_cut_input_detail.status', ['not complete', 'extension'])
            ->where('form_cut_input.status', '!=', 'SELESAI PENGERJAAN')
            ->exists();
    }

    /**
     * Histori pengeluaran (retur), per halaman.
     * Filter: rentang tanggal, pencarian, status (all / pd = pending / ok = terima).
     */
    public function history(Request $request)
    {
        // 1. Jumlah per status (untuk angka di chip Semua / Pending / Terima), sebelum filter status
        [$where, $params] = $this->filterHistory($request, false);

        $jumlah = DB::connection('mysql_sb')->selectOne("
            SELECT COUNT(*) AS total, IFNULL(SUM(rc.received = 0), 0) AS pending
            FROM retur_inmaterial_barcode_cutting rc
            LEFT JOIN laravel_nds.scanned_item si ON si.id_roll = rc.id_roll
            WHERE $where
        ", $params);

        $count = [
            'all' => (int) $jumlah->total,
            'pd' => (int) $jumlah->pending,
            'ok' => (int) $jumlah->total - (int) $jumlah->pending,
        ];

        // 2. Filter status
        [$where, $params] = $this->filterHistory($request, true);

        // 3. Total qty per satuan
        $perUnit = DB::connection('mysql_sb')->select("
            SELECT rc.unit, SUM(rc.qty) AS total_qty
            FROM retur_inmaterial_barcode_cutting rc
            LEFT JOIN laravel_nds.scanned_item si ON si.id_roll = rc.id_roll
            WHERE $where
            GROUP BY rc.unit
        ", $params);

        // 4. Data per halaman
        $total = $request->status == 'pd' ? $count['pd'] : ($request->status == 'ok' ? $count['ok'] : $count['all']);
        $perPage = $request->per_page ? (int) $request->per_page : 20;
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, (int) $request->page), $lastPage);

        $data = DB::connection('mysql_sb')->select(
            self::RETUR_SQL . " WHERE $where ORDER BY rc.created_at DESC LIMIT ? OFFSET ?",
            array_merge($params, [$perPage, ($page - 1) * $perPage])
        );

        return response()->json([
            'data' => $data,
            'total' => $total,
            'page' => $page,
            'last_page' => $lastPage,
            'count' => $count,
            'per_unit' => $perUnit,
        ]);
    }

    /* =====================================================================
     * Saldo roll dari Mutasi Fabric Barcode
     * ===================================================================== */

    /**
     * Saldo 1 roll dari scanned_item versi terbaru (di-sync dulu lewat fixRollQty, sama seperti saat scan roll di form).
     * Hasil: id_roll, id_item, detail_item, color, qty, unit, saldo_sistem, unit_sistem, selisih.
     * saldo_sistem / unit_sistem = saldo Mutasi Fabric Barcode, hanya sebagai pembanding ($denganMutasi).
     * null kalau roll belum pernah di-scan di cutting (tidak ada di scanned_item).
     */
    private function saldoSatuRoll($idRoll, $denganMutasi = true, $sync = true)
    {
        $scannedItem = ScannedItem::where('id_roll', $idRoll)->first();

        if (!$scannedItem) {
            return null;
        }

        if ($sync && !$this->satuanPcs($scannedItem->unit)) {
            app(CuttingService::class)->fixRollQty($idRoll);
            $scannedItem->refresh();
        }

        $roll = [
            'id_roll' => $scannedItem->id_roll,
            'id_item' => $scannedItem->id_item,
            'detail_item' => $scannedItem->detail_item,
            'color' => $scannedItem->color,
            'qty' => round((float) $scannedItem->qty, 2),
            'unit' => $this->satuanMutasi($scannedItem->unit),
            'saldo_sistem' => null,
            'unit_sistem' => null,
            'selisih' => null,
            'toleransi' => self::TOLERANSI,
        ];

        // Yard di scanned_item ditampilkan dalam meter (sama dengan satuan retur selama ini)
        $roll['qty'] = $this->konversi($roll['qty'], $scannedItem->unit, $roll['unit']);

        if ($denganMutasi) {
            // Info pembanding: saldo Mutasi Fabric Barcode (sudah dikurangi retur pending)
            $mutasi = collect($this->hitungSaldoMutasi($idRoll))->sortByDesc('qty')->first();

            if ($mutasi) {
                $roll['saldo_sistem'] = $mutasi['qty'];
                $roll['unit_sistem'] = $mutasi['unit'];
                $roll['selisih'] = round($roll['qty'] - $this->konversi($mutasi['qty'], $mutasi['unit'], $roll['unit']), 2);
            }
        }

        return $roll;
    }

    /**
     * Sync scanned_item setelah retur disimpan / dibatalkan.
     * Unit panjang / berat : fixRollQty (retur cutting sudah masuk alur qty roll).
     * PCS tidak lewat fixRollQty, jadi qty diubah langsung sebesar $perubahan.
     */
    private function syncScannedItem($idRoll, $perubahan, $unit)
    {
        $scannedItem = ScannedItem::where('id_roll', $idRoll)->first();

        if (!$scannedItem) {
            return;
        }

        if ($this->satuanPcs($scannedItem->unit)) {
            $scannedItem->qty = max(0, round($scannedItem->qty + $this->konversi($perubahan, $unit, $scannedItem->unit), 2));
            $scannedItem->save();

            return;
        }

        app(CuttingService::class)->fixRollQty($idRoll);
    }

    private function satuanPcs($unit)
    {
        return in_array(strtoupper(trim((string) $unit)), ['PCS', 'PCE']);
    }

    /**
     * Saldo semua roll (query report penuh), disimpan di cache supaya tidak berat.
     * Retur PENDING tetap dikurangkan setiap kali dipanggil, jadi daftar langsung
     * berubah setelah retur disimpan / dibatalkan.
     */
    private function saldoSemuaRoll()
    {
        $today = date('Y-m-d');

        $cached = Cache::remember('cutting-return-saldo-mutasi-' . $today, self::CACHE_DETIK, function () {
            return [
                'rows' => $this->hitungSaldoMutasi(null, false),
                'generated_at' => date('Y-m-d H:i:s'),
            ];
        });

        // Qty diambil dari scanned_item (retur pending sudah terpotong di sana), saldo mutasi disimpan sebagai pembanding
        $rows = $this->pakaiQtyScannedItem($this->kurangiReturPending($cached['rows']));

        // Hanya roll yang masih punya saldo
        $rows = array_values(array_filter($rows, function ($row) {
            return $row['qty'] > 0;
        }));

        return [
            'rows' => $rows,
            'generated_at' => $cached['generated_at'],
        ];
    }

    /**
     * Jalankan query Mutasi Fabric Barcode untuk hari ini.
     * $idRoll diisi = hanya 1 roll, kosong = semua roll.
     */
    private function hitungSaldoMutasi($idRoll = null, $kurangiPending = true)
    {
        $today = date('Y-m-d');

        $query = app(ReportCuttingController::class)->buildMutasiFabricBarcodeQueryNew($today, $today, 'Barcode', $idRoll);
        $result = DB::select($query);

        // Gabungkan per barcode + satuan (yard diubah ke meter, sama seperti report)
        $rows = [];
        foreach ($result as $item) {
            $unit = $this->satuanMutasi($item->satuan);
            $qty = $this->konversi($item->saldo_akhir, $item->satuan, $unit);
            $key = $item->barcode . '|' . $unit;

            if (!isset($rows[$key])) {
                $rows[$key] = [
                    'id_roll' => $item->barcode,
                    'id_item' => $item->id_item,
                    'detail_item' => $item->itemdesc,
                    'qty' => 0,
                    'unit' => $unit,
                ];
            }

            $rows[$key]['qty'] += $qty;
        }

        $rows = array_values($rows);

        foreach ($rows as $i => $row) {
            $rows[$i]['qty'] = round($row['qty'], 2);
        }

        if ($kurangiPending) {
            $rows = $this->kurangiReturPending($rows);
        }

        return $rows;
    }

    /**
     * Kurangi saldo dengan retur yang belum diterima Warehouse
     * (report baru menghitung retur setelah ada RI di Warehouse).
     */
    private function kurangiReturPending($rows)
    {
        $pending = CuttingReturnFabric::select('id_roll', 'unit', DB::raw('SUM(qty) AS qty'))
            ->where('received', 0)
            ->groupBy('id_roll', 'unit')
            ->get();

        $pendingPerRoll = [];
        foreach ($pending as $item) {
            $unit = $this->satuanMutasi($item->unit);
            $key = $item->id_roll . '|' . $unit;
            $pendingPerRoll[$key] = ($pendingPerRoll[$key] ?? 0) + $this->konversi($item->qty, $item->unit, $unit);
        }

        foreach ($rows as $i => $row) {
            $key = $row['id_roll'] . '|' . $row['unit'];
            if (isset($pendingPerRoll[$key])) {
                $rows[$i]['qty'] = round($row['qty'] - $pendingPerRoll[$key], 2);
            }
        }

        return $rows;
    }

    /**
     * Ganti qty daftar roll dengan qty scanned_item (dikonversi ke satuan baris).
     * Roll yang tidak ada di scanned_item tidak bisa diretur, jadi qty-nya 0 (tidak tampil).
     */
    private function pakaiQtyScannedItem($rows)
    {
        $scanned = collect();
        foreach (array_chunk(array_unique(array_column($rows, 'id_roll')), 1000) as $ids) {
            $scanned = $scanned->merge(
                ScannedItem::whereIn('id_roll', $ids)->get(['id_roll', 'qty', 'unit'])->keyBy('id_roll')
            );
        }

        foreach ($rows as $i => $row) {
            $si = $scanned->get($row['id_roll']);

            $rows[$i]['saldo_mutasi'] = $row['qty'];
            $rows[$i]['qty'] = $si ? $this->konversi($si->qty, $si->unit, $row['unit']) : 0;
        }

        return $rows;
    }

    /**
     * Tambahkan warna dari scanned_item (hanya untuk baris yang dikirim ke tampilan).
     */
    private function addColor($rows)
    {
        $colors = ScannedItem::whereIn('id_roll', $rows->pluck('id_roll'))->pluck('color', 'id_roll');

        return $rows->map(function ($row) use ($colors) {
            $row['color'] = $colors[$row['id_roll']] ?? null;

            return $row;
        })->values();
    }

    /* =====================================================================
     * Fungsi bantu
     * ===================================================================== */

    /**
     * Satuan yang dipakai report: yard jadi METER, sisanya tetap.
     */
    private function satuanMutasi($unit)
    {
        $unit = strtoupper(trim((string) $unit));

        if ($unit == 'YARD' || $unit == 'YRD') {
            return 'METER';
        }

        return $unit;
    }

    /**
     * Satuan tujuan konversi untuk export: METER -> YARD, YARD -> METER,
     * satuan lain (mis. KGM) tetap sama.
     */
    private function satuanKonversi($unit)
    {
        $unit = strtoupper(trim((string) $unit));

        if ($unit == 'METER') {
            return 'YARD';
        }

        if ($unit == 'YARD' || $unit == 'YRD') {
            return 'METER';
        }

        return $unit;
    }

    /**
     * Konversi qty antar satuan (hanya yard <-> meter, satuan lain tidak diubah).
     */
    private function konversi($qty, $dariUnit, $keUnit)
    {
        $dari = strtoupper(trim((string) $dariUnit));
        $ke = strtoupper(trim((string) $keUnit));
        $dariYard = $dari == 'YARD' || $dari == 'YRD';
        $keYard = $ke == 'YARD' || $ke == 'YRD';

        if ($dariYard && $ke == 'METER') {
            return round($qty * self::YARD_KE_METER, 2);
        }

        if ($dari == 'METER' && $keYard) {
            return round($qty / self::YARD_KE_METER, 2);
        }

        return round((float) $qty, 2);
    }

    /**
     * WHERE untuk histori & export histori: tanggal, cari, dan (kalau $pakaiStatus) status.
     * Hasil: [string where, array params] untuk raw query (alias retur = rc, scanned_item = si).
     */
    private function filterHistory(Request $request, $pakaiStatus)
    {
        $where = "rc.tanggal BETWEEN ? AND ?";
        $params = [
            $request->date_from ? $request->date_from : date('Y-m-d'),
            $request->date_to ? $request->date_to : date('Y-m-d'),
        ];

        if ($request->search) {
            $where .= " AND (rc.id_roll LIKE ? OR si.id_item LIKE ? OR si.detail_item LIKE ? OR rc.created_by_username LIKE ? OR rc.received_by_username LIKE ?)";
            $like = '%' . $request->search . '%';
            array_push($params, $like, $like, $like, $like, $like);
        }

        if ($pakaiStatus && $request->status == 'pd') {
            $where .= " AND rc.received = 0";
        }
        if ($pakaiStatus && $request->status == 'ok') {
            $where .= " AND rc.received = 1";
        }

        return [$where, $params];
    }

    /**
     * Filter daftar roll berdasarkan kata pencarian (barcode, id item, nama item).
     */
    private function filterCari($rows, $search)
    {
        $search = trim((string) $search);
        if ($search == '') {
            return $rows;
        }

        return $rows->filter(function ($row) use ($search) {
            return stripos((string) $row['id_roll'], $search) !== false
                || stripos((string) $row['id_item'], $search) !== false
                || stripos((string) $row['detail_item'], $search) !== false;
        });
    }

    /**
     * Filter daftar roll berdasarkan satuan (kode Y / M / K dari tampilan), lalu urutkan per barcode.
     */
    private function filterSatuan($rows, $code)
    {
        if ($code) {
            $units = $this->unitList($code);
            $rows = $rows->filter(function ($row) use ($units) {
                return in_array($row['unit'], $units);
            });
        }

        return $rows->sortBy('id_roll')->values();
    }

    /**
     * Kode satuan dari tampilan (Y / M / K) ke nilai unit saldo mutasi.
     */
    private function unitList($code)
    {
        if ($code == 'Y') {
            return ['YARD', 'YRD'];
        }

        if ($code == 'M') {
            return ['METER'];
        }

        if ($code == 'K') {
            return ['KGM', 'KG'];
        }

        return [$code];
    }
}
