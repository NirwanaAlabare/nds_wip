<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Yajra\DataTables\Facades\DataTables;
use \avadim\FastExcelLaravel\Excel as FastExcel;
use DB;

// Stock Opname per Carton: scan pallet, lalu scan No. Carton -> isi carton diambil dari
// opname acuan (opname terakhir saat sesi dibuat), user tinggal mengisi qty fisik yang beda.
class FGStokOpnameCartonController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $data = DB::select("
                SELECT
                    h.no_opname_carton,
                    h.tgl_awal,
                    h.tgl_akhir,
                    DATE_FORMAT(h.tgl_awal, '%d-%b-%Y') AS tgl_awal_fix,
                    DATE_FORMAT(h.tgl_akhir, '%d-%b-%Y') AS tgl_akhir_fix,
                    h.ref_no_opname,
                    h.ket,
                    h.status,
                    COUNT(DISTINCT d.no_carton) AS total_carton,
                    IFNULL(SUM(d.qty_sistem), 0) AS total_qty_sistem,
                    IFNULL(SUM(d.qty_fisik), 0) AS total_qty_fisik
                FROM fg_stok_opname_carton_header h
                LEFT JOIN fg_stok_opname_carton_detail d
                    ON d.no_opname_carton = h.no_opname_carton AND d.cancel = 'N'
                -- sesi yang rentang tanggalnya bersinggungan dengan filter
                WHERE h.tgl_awal <= ? AND h.tgl_akhir >= ?
                    AND h.cancel = 'N'
                GROUP BY h.no_opname_carton, h.tgl_awal, h.tgl_akhir, h.ref_no_opname, h.ket, h.status
                ORDER BY h.tgl_awal DESC, h.no_opname_carton DESC
            ", [$request->dateTo, $request->dateFrom]);

            return DataTables::of($data)->toJson();
        }

        return view('fg-stock.opname_carton_fg_stock', [
            'page' => 'dashboard-fg-stock',
            'subPageGroup' => 'fgstock-opname',
            'subPage' => 'opname-carton-fg-stock',
            'refOpname' => $this->lastOpnameHeader(),
            // Rentang yang sudah dipakai, ditampilkan di modal New supaya user tidak menebak-nebak
            'periodeTerpakai' => DB::select("
                SELECT no_opname_carton, tgl_awal, tgl_akhir, status
                FROM fg_stok_opname_carton_header
                WHERE cancel = 'N'
                ORDER BY tgl_akhir DESC, tgl_awal DESC
                LIMIT 6
            "),
            'containerFluid' => true,
        ]);
    }

    // Acuan qty sistem = opname terakhir (sama seperti Check QR Carton)
    private function lastOpnameHeader()
    {
        $header = DB::select("
            SELECT no_opname, tgl_opname, status
            FROM fg_stok_opname_header
            WHERE cancel = 'N'
            ORDER BY tgl_opname DESC, no_opname DESC
            LIMIT 1
        ");

        return count($header) > 0 ? $header[0] : null;
    }

    private function getHeader($noOpnameCarton)
    {
        $header = DB::select("
            SELECT no_opname_carton, tgl_awal, tgl_akhir, ref_no_opname, ket, status
            FROM fg_stok_opname_carton_header
            WHERE no_opname_carton = ? AND cancel = 'N'
            LIMIT 1
        ", [$noOpnameCarton]);

        return count($header) > 0 ? $header[0] : null;
    }

    public function storeHeader(Request $request)
    {
        $request->validate([
            'tgl_awal' => 'required|date',
            'tgl_akhir' => 'required|date|after_or_equal:tgl_awal',
            'ket' => 'nullable|string',
        ], [
            'tgl_akhir.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
        ]);

        $ref = $this->lastOpnameHeader();

        if (!$ref) {
            return response()->json(['message' => 'Belum ada data Stock Opname yang bisa dijadikan acuan.'], 422);
        }

        $user = Auth::user()->name;
        $now = Carbon::now();
        $tglAwal = $request->tgl_awal;
        $tglAkhir = $request->tgl_akhir;

        // Dikunci supaya dua user yang membuat sesi bersamaan tidak lolos cek bentrok bersama-sama
        $kunci = DB::selectOne("SELECT GET_LOCK('fg_stok_opname_carton_header', 10) AS ok");
        if (!$kunci || !$kunci->ok) {
            return response()->json(['message' => 'Server sedang sibuk, coba lagi.'], 423);
        }

        try {
            // Satu rentang tanggal hanya boleh punya satu No. Opname (sesi yang dibatalkan tidak dihitung)
            $bentrok = DB::selectOne("
                SELECT no_opname_carton, tgl_awal, tgl_akhir
                FROM fg_stok_opname_carton_header
                WHERE cancel = 'N' AND tgl_awal <= ? AND tgl_akhir >= ?
                ORDER BY tgl_awal
                LIMIT 1
            ", [$tglAkhir, $tglAwal]);

            if ($bentrok) {
                $fmt = fn($d) => Carbon::parse($d)->format('d-m-Y');
                return response()->json([
                    'message' => 'Tanggal ' . $fmt($tglAwal) . ' s/d ' . $fmt($tglAkhir) . ' bentrok dengan ' . $bentrok->no_opname_carton .
                        ' (' . $fmt($bentrok->tgl_awal) . ' s/d ' . $fmt($bentrok->tgl_akhir) . '). Satu rentang tanggal hanya boleh satu No. Opname.',
                ], 422);
            }

            $counter = DB::select("
                SELECT IF(MAX(no_opname_carton) IS NULL, 1, MAX(RIGHT(no_opname_carton, 5)) + 1) nomor
                FROM fg_stok_opname_carton_header
                WHERE DATE_FORMAT(created_at, '%Y-%m') = DATE_FORMAT(CURRENT_DATE(), '%Y-%m')
                AND LEFT(no_opname_carton, 3) = 'OPC'
            ");

            $noOpnameCarton = 'OPC' . date('ym') . str_pad($counter[0]->nomor, 5, '0', STR_PAD_LEFT);

            DB::insert("
                INSERT INTO fg_stok_opname_carton_header (no_opname_carton, tgl_awal, tgl_akhir, ref_no_opname, ket, status, cancel, created_by, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, 'OPEN', 'N', ?, ?, ?)
            ", [$noOpnameCarton, $tglAwal, $tglAkhir, $ref->no_opname, $request->ket, $user, $now, $now]);
        } finally {
            DB::select("SELECT RELEASE_LOCK('fg_stok_opname_carton_header')");
        }

        return response()->json([
            'message' => 'Opname carton ' . $noOpnameCarton . ' berhasil dibuat.',
            'no_opname_carton' => $noOpnameCarton,
        ]);
    }

    public function create(Request $request)
    {
        $header = $this->getHeader($request->no_opname_carton);

        if (!$header) {
            return redirect()->route('opname-carton-fg-stock');
        }

        return view('fg-stock.create_opname_carton_fg_stock', [
            'page' => 'dashboard-fg-stock',
            'subPageGroup' => 'fgstock-opname',
            'subPage' => 'opname-carton-fg-stock',
            'header' => $header,
            'containerFluid' => true,
        ]);
    }

    public function cekPallet(Request $request)
    {
        $request->validate([
            'no_pallet' => 'required|string',
        ]);

        $pallet = DB::select("
            SELECT no_pallet FROM fg_stok_master_pallet
            WHERE no_pallet = ? AND cancel = 'N'
            LIMIT 1
        ", [trim($request->no_pallet)]);

        if (count($pallet) === 0) {
            return response()->json(['message' => 'No. Pallet ' . trim($request->no_pallet) . ' tidak terdaftar di master pallet.'], 404);
        }

        return response()->json(['no_pallet' => $pallet[0]->no_pallet]);
    }

    // Isi carton pada opname acuan, dijumlah per id_so_det + grade
    private function cartonItems($refNoOpname, $noCarton)
    {
        return DB::select("
            SELECT
                d.id_so_det,
                d.grade,
                MAX(d.no_pallet) AS no_pallet,
                SUM(d.qty) AS qty_sistem,
                m.buyer,
                m.ws,
                m.styleno,
                m.dest,
                m.color,
                m.size,
                m.product_item
            FROM fg_stok_opname_detail d
            LEFT JOIN master_sb_ws m ON m.id_so_det = d.id_so_det
            LEFT JOIN master_size_new ms ON ms.size = m.size
            WHERE d.no_opname = ? AND d.no_carton = ? AND d.cancel = 'N' AND d.id_so_det IS NOT NULL
            GROUP BY d.id_so_det, d.grade, m.buyer, m.ws, m.styleno, m.dest, m.color, m.size, m.product_item, ms.urutan
            ORDER BY ms.urutan ASC, m.ws ASC, m.color ASC
        ", [$refNoOpname, $noCarton]);
    }

    public function getCarton(Request $request)
    {
        $request->validate([
            'no_opname_carton' => 'required|string',
            'no_carton' => 'required|string',
        ]);

        $header = $this->getHeader($request->no_opname_carton);

        if (!$header) {
            return response()->json(['message' => 'Data opname carton tidak ditemukan.'], 404);
        }

        $noCarton = trim($request->no_carton);

        $exists = DB::select("
            SELECT no_carton, MAX(no_pallet) AS no_pallet FROM fg_stok_opname_detail
            WHERE no_opname = ? AND no_carton = ? AND cancel = 'N'
            GROUP BY no_carton
        ", [$header->ref_no_opname, $noCarton]);

        if (count($exists) === 0) {
            return response()->json([
                'message' => 'No. Carton ' . $noCarton . ' tidak ada di opname acuan ' . $header->ref_no_opname . '.',
            ], 404);
        }

        // Carton yang sudah diopname di sesi ini tidak boleh di-scan lagi.
        // Koreksi = hapus dulu carton itu dari daftar, lalu scan ulang.
        $sudah = $this->cartonSudahDiopname($header->no_opname_carton, $noCarton);

        if ($sudah) {
            return response()->json(['message' => $this->pesanSudahDiopname($noCarton, $sudah), 'sudah_diopname' => true], 422);
        }

        $items = $this->cartonItems($header->ref_no_opname, $noCarton);

        foreach ($items as $item) {
            $item->qty_sistem = (float) $item->qty_sistem;
        }

        return response()->json([
            'no_carton' => $exists[0]->no_carton,
            'no_pallet_sistem' => $exists[0]->no_pallet,
            'items' => $items,
        ]);
    }

    private function cartonSudahDiopname($noOpnameCarton, $noCarton)
    {
        return DB::selectOne("
            SELECT no_pallet, created_by, DATE_FORMAT(created_at, '%d-%m-%Y %H:%i') AS waktu
            FROM fg_stok_opname_carton_detail
            WHERE no_opname_carton = ? AND no_carton = ? AND cancel = 'N'
            LIMIT 1
        ", [$noOpnameCarton, $noCarton]);
    }

    private function pesanSudahDiopname($noCarton, $sudah)
    {
        return 'Carton ' . $noCarton . ' sudah diopname (pallet ' . $sudah->no_pallet . ', oleh ' . $sudah->created_by
            . ', ' . $sudah->waktu . '). Kalau ada koreksi, hapus dulu carton ini dari daftar lalu scan ulang.';
    }

    public function store(Request $request)
    {
        $request->validate([
            'no_opname_carton' => 'required|string',
            'no_pallet' => 'required|string',
            'no_carton' => 'required|string',
            'items' => 'required|array|min:1',
            'items.*.id_so_det' => 'required',
            'items.*.grade' => 'nullable|string',
            'items.*.qty_fisik' => 'required|numeric|min:0',
        ]);

        $header = $this->getHeader($request->no_opname_carton);

        if (!$header) {
            return response()->json(['message' => 'Data opname carton tidak ditemukan.'], 404);
        }

        if ($header->status !== 'OPEN') {
            return response()->json(['message' => 'Opname carton ' . $header->no_opname_carton . ' sudah CLOSED.'], 422);
        }

        $pallet = DB::select("
            SELECT 1 FROM fg_stok_master_pallet WHERE no_pallet = ? AND cancel = 'N' LIMIT 1
        ", [$request->no_pallet]);

        if (count($pallet) === 0) {
            return response()->json(['message' => 'No. Pallet tidak terdaftar di master pallet.'], 422);
        }

        // Qty sistem selalu diambil ulang dari server, bukan dari kiriman browser
        $sistem = [];
        foreach ($this->cartonItems($header->ref_no_opname, $request->no_carton) as $item) {
            $sistem[$item->id_so_det . '|' . $item->grade] = $item;
        }

        if (count($sistem) === 0) {
            return response()->json(['message' => 'Carton ini tidak punya item di opname acuan.'], 422);
        }

        $palletSistem = reset($sistem)->no_pallet;
        $fisik = [];
        $tambahan = []; // item yang ditemukan di carton tapi tidak ada di opname acuan (qty sistem 0)

        foreach ($request->items as $item) {
            $key = $item['id_so_det'] . '|' . ($item['grade'] ?? '');

            if (array_key_exists($key, $sistem)) {
                $fisik[$key] = (float) $item['qty_fisik'];
                continue;
            }

            if (empty($item['tambahan'])) {
                return response()->json(['message' => 'Ada item yang tidak termasuk isi carton ini. Scan ulang carton.'], 422);
            }

            if ((float) $item['qty_fisik'] <= 0) {
                return response()->json(['message' => 'Qty item tambahan minimal 1.'], 422);
            }

            // Item sama yang ditambahkan dua kali digabung qty-nya
            $tambahan[$key] = [
                'id_so_det' => $item['id_so_det'],
                'grade' => $item['grade'] ?? '',
                'qty_fisik' => ($tambahan[$key]['qty_fisik'] ?? 0) + (float) $item['qty_fisik'],
            ];
        }

        if (count($fisik) !== count($sistem)) {
            return response()->json(['message' => 'Qty fisik semua item harus diisi.'], 422);
        }

        // Item tambahan harus ada di master WS dan grade-nya terdaftar
        foreach ($tambahan as $item) {
            $ada = DB::selectOne("
                SELECT
                    (SELECT COUNT(*) FROM master_sb_ws WHERE id_so_det = ?) AS so_det,
                    (SELECT COUNT(*) FROM fg_stok_master_grade WHERE grade = ? AND cancel = 'N') AS grade
            ", [$item['id_so_det'], $item['grade']]);

            if (!$ada->so_det || !$ada->grade) {
                return response()->json(['message' => 'Item tambahan tidak valid (WS / size / grade tidak terdaftar).'], 422);
            }
        }

        $user = Auth::user()->name;
        $now = Carbon::now();

        $sudah = DB::transaction(function () use ($header, $request, $sistem, $fisik, $tambahan, $palletSistem, $user, $now) {
            // Kunci baris header supaya dua operator yang menyimpan carton yang sama
            // bersamaan tidak sama-sama lolos pengecekan di bawah
            DB::select("
                SELECT id FROM fg_stok_opname_carton_header WHERE no_opname_carton = ? FOR UPDATE
            ", [$header->no_opname_carton]);

            $sudah = $this->cartonSudahDiopname($header->no_opname_carton, $request->no_carton);
            if ($sudah) {
                return $sudah;
            }

            foreach ($sistem as $key => $item) {
                DB::insert("
                    INSERT INTO fg_stok_opname_carton_detail
                        (no_opname_carton, no_pallet, no_pallet_sistem, no_carton, id_so_det, grade, qty_sistem, qty_fisik, cancel, created_by, created_at, updated_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'N', ?, ?, ?)
                ", [
                    $header->no_opname_carton,
                    $request->no_pallet,
                    $item->no_pallet,
                    $request->no_carton,
                    $item->id_so_det,
                    $item->grade,
                    $item->qty_sistem,
                    $fisik[$key],
                    $user,
                    $now,
                    $now,
                ]);
            }

            foreach ($tambahan as $item) {
                DB::insert("
                    INSERT INTO fg_stok_opname_carton_detail
                        (no_opname_carton, no_pallet, no_pallet_sistem, no_carton, id_so_det, grade, qty_sistem, qty_fisik, cancel, created_by, created_at, updated_at)
                    VALUES (?, ?, ?, ?, ?, ?, 0, ?, 'N', ?, ?, ?)
                ", [
                    $header->no_opname_carton,
                    $request->no_pallet,
                    $palletSistem,
                    $request->no_carton,
                    $item['id_so_det'],
                    $item['grade'],
                    $item['qty_fisik'],
                    $user,
                    $now,
                    $now,
                ]);
            }

            return null;
        });

        if ($sudah) {
            return response()->json(['message' => $this->pesanSudahDiopname($request->no_carton, $sudah), 'sudah_diopname' => true], 422);
        }

        return response()->json(['message' => 'Carton ' . $request->no_carton . ' tersimpan.']);
    }

    public function getScannedList(Request $request)
    {
        $data = DB::select("
            SELECT
                no_carton,
                no_pallet,
                no_pallet_sistem,
                COUNT(*) AS jml_item,
                SUM(qty_sistem) AS qty_sistem,
                SUM(qty_fisik) AS qty_fisik,
                SUM(qty_fisik) - SUM(qty_sistem) AS selisih,
                MAX(created_by) AS created_by,
                DATE_FORMAT(MAX(created_at), '%d-%m-%Y %H:%i') AS waktu,
                DATE_FORMAT(MAX(created_at), '%Y-%m-%dT%H:%i:%s') AS waktu_iso
            FROM fg_stok_opname_carton_detail
            WHERE no_opname_carton = ? AND cancel = 'N'
            GROUP BY no_carton, no_pallet, no_pallet_sistem
            ORDER BY MAX(created_at) DESC
        ", [$request->no_opname_carton]);

        return DataTables::of($data)->toJson();
    }

    // Detail hasil opname satu carton (untuk modal di daftar "Sudah Diopname")
    public function detailCarton(Request $request)
    {
        $request->validate([
            'no_opname_carton' => 'required|string',
            'no_carton' => 'required|string',
        ]);

        $items = DB::select("
            SELECT
                d.id_so_det,
                d.grade,
                d.no_pallet,
                d.no_pallet_sistem,
                d.qty_sistem,
                d.qty_fisik,
                d.qty_fisik - d.qty_sistem AS selisih,
                d.created_by,
                DATE_FORMAT(d.created_at, '%d-%m-%Y %H:%i') AS waktu,
                m.buyer,
                m.ws,
                m.styleno,
                m.dest,
                m.color,
                m.size,
                m.product_item
            FROM fg_stok_opname_carton_detail d
            LEFT JOIN master_sb_ws m ON m.id_so_det = d.id_so_det
            LEFT JOIN master_size_new ms ON ms.size = m.size
            WHERE d.no_opname_carton = ? AND d.no_carton = ? AND d.cancel = 'N'
            ORDER BY (d.qty_fisik <> d.qty_sistem) DESC, m.ws, m.color, ms.urutan, d.id
        ", [$request->no_opname_carton, $request->no_carton]);

        if (count($items) === 0) {
            return response()->json(['message' => 'Carton ' . $request->no_carton . ' tidak ditemukan di sesi ini.'], 404);
        }

        return response()->json(['no_carton' => $request->no_carton, 'items' => $items]);
    }

    public function cancelCarton(Request $request)
    {
        $request->validate([
            'no_opname_carton' => 'required|string',
            'no_carton' => 'required|string',
        ]);

        $header = $this->getHeader($request->no_opname_carton);

        if (!$header || $header->status !== 'OPEN') {
            return response()->json(['message' => 'Opname carton tidak ditemukan atau sudah CLOSED.'], 422);
        }

        DB::update("
            UPDATE fg_stok_opname_carton_detail SET cancel = 'Y', updated_at = ?
            WHERE no_opname_carton = ? AND no_carton = ? AND cancel = 'N'
        ", [Carbon::now(), $header->no_opname_carton, $request->no_carton]);

        return response()->json(['message' => 'Carton ' . $request->no_carton . ' dibatalkan.']);
    }

    public function finish(Request $request)
    {
        $request->validate([
            'no_opname_carton' => 'required|string',
        ]);

        $header = $this->getHeader($request->no_opname_carton);

        if (!$header) {
            return response()->json(['message' => 'Data opname carton tidak ditemukan.'], 404);
        }

        DB::update("
            UPDATE fg_stok_opname_carton_header SET status = 'CLOSED', updated_at = ?
            WHERE no_opname_carton = ? AND cancel = 'N'
        ", [Carbon::now(), $header->no_opname_carton]);

        return response()->json(['message' => 'Opname carton ' . $header->no_opname_carton . ' selesai.']);
    }

    public function dashboard(Request $request)
    {
        $header = $this->getHeader($request->no_opname_carton);

        if (!$header) {
            return redirect()->route('opname-carton-fg-stock');
        }

        return view('fg-stock.dashboard_opname_carton_fg_stock', [
            'page' => 'dashboard-fg-stock',
            'subPageGroup' => 'fgstock-opname',
            'subPage' => 'opname-carton-fg-stock',
            'header' => $header,
            'containerFluid' => true,
        ]);
    }

    public function dashboardData(Request $request)
    {
        $header = $this->getHeader($request->no_opname_carton);

        if (!$header) {
            return response()->json(['message' => 'Data opname carton tidak ditemukan.'], 404);
        }

        $no = $header->no_opname_carton;
        $ref = $header->ref_no_opname;

        // Ringkasan per carton yang sudah diopname
        $cartons = DB::select("
            SELECT
                no_carton,
                no_pallet,
                no_pallet_sistem,
                COUNT(*) AS jml_item,
                SUM(qty_sistem) AS qty_sistem,
                SUM(qty_fisik) AS qty_fisik,
                SUM(GREATEST(qty_sistem - qty_fisik, 0)) AS qty_kurang,
                SUM(GREATEST(qty_fisik - qty_sistem, 0)) AS qty_lebih,
                SUM(CASE WHEN qty_fisik <> qty_sistem THEN 1 ELSE 0 END) AS item_selisih,
                MAX(created_by) AS created_by,
                DATE_FORMAT(MAX(created_at), '%d-%m-%Y %H:%i') AS waktu
            FROM fg_stok_opname_carton_detail
            WHERE no_opname_carton = ? AND cancel = 'N'
            GROUP BY no_carton, no_pallet, no_pallet_sistem
            ORDER BY no_carton
        ", [$no]);

        $totalCartonAcuan = DB::selectOne("
            SELECT COUNT(DISTINCT no_carton) AS n
            FROM fg_stok_opname_detail
            WHERE no_opname = ? AND cancel = 'N' AND id_so_det IS NOT NULL
        ", [$ref])->n;

        $cartonSelisih = array_values(array_filter($cartons, fn($c) => (int) $c->item_selisih > 0));
        $cartonPindah = array_values(array_filter($cartons, fn($c) => $c->no_pallet_sistem && $c->no_pallet_sistem !== $c->no_pallet));

        $summary = [
            'carton_acuan' => (int) $totalCartonAcuan,
            'carton_scan' => count($cartons),
            'carton_sesuai' => count($cartons) - count($cartonSelisih),
            'carton_selisih' => count($cartonSelisih),
            'carton_pindah' => count($cartonPindah),
            'qty_sistem' => array_sum(array_map(fn($c) => (float) $c->qty_sistem, $cartons)),
            'qty_fisik' => array_sum(array_map(fn($c) => (float) $c->qty_fisik, $cartons)),
            'qty_kurang' => array_sum(array_map(fn($c) => (float) $c->qty_kurang, $cartons)),
            'qty_lebih' => array_sum(array_map(fn($c) => (float) $c->qty_lebih, $cartons)),
        ];

        // Selisih per WS & per size (kurang/lebih dipisah supaya tidak saling menutupi)
        $perWs = DB::select("
            SELECT
                m.ws,
                SUM(GREATEST(d.qty_sistem - d.qty_fisik, 0)) AS qty_kurang,
                SUM(GREATEST(d.qty_fisik - d.qty_sistem, 0)) AS qty_lebih
            FROM fg_stok_opname_carton_detail d
            LEFT JOIN master_sb_ws m ON m.id_so_det = d.id_so_det
            WHERE d.no_opname_carton = ? AND d.cancel = 'N' AND d.qty_fisik <> d.qty_sistem
            GROUP BY m.ws
            ORDER BY SUM(ABS(d.qty_fisik - d.qty_sistem)) DESC
            LIMIT 10
        ", [$no]);

        $perSize = DB::select("
            SELECT
                m.size,
                SUM(GREATEST(d.qty_sistem - d.qty_fisik, 0)) AS qty_kurang,
                SUM(GREATEST(d.qty_fisik - d.qty_sistem, 0)) AS qty_lebih
            FROM fg_stok_opname_carton_detail d
            LEFT JOIN master_sb_ws m ON m.id_so_det = d.id_so_det
            LEFT JOIN master_size_new ms ON ms.size = m.size
            WHERE d.no_opname_carton = ? AND d.cancel = 'N' AND d.qty_fisik <> d.qty_sistem
            GROUP BY m.size, ms.urutan
            ORDER BY ms.urutan ASC, m.size ASC
        ", [$no]);

        // Progres scan: jumlah carton per jam (jam pertama carton itu disimpan)
        $perJam = DB::select("
            SELECT DATE_FORMAT(waktu, '%d-%m %H:00') AS jam, COUNT(*) AS jml_carton
            FROM (
                SELECT no_carton, MIN(created_at) AS waktu
                FROM fg_stok_opname_carton_detail
                WHERE no_opname_carton = ? AND cancel = 'N'
                GROUP BY no_carton
            ) c
            GROUP BY DATE_FORMAT(waktu, '%Y-%m-%d %H'), DATE_FORMAT(waktu, '%d-%m %H:00')
            ORDER BY DATE_FORMAT(waktu, '%Y-%m-%d %H')
        ", [$no]);

        $itemSelisih = DB::select("
            SELECT
                d.no_carton,
                d.no_pallet,
                m.buyer,
                m.ws,
                m.styleno,
                m.color,
                m.size,
                d.grade,
                d.qty_sistem,
                d.qty_fisik,
                d.qty_fisik - d.qty_sistem AS selisih
            FROM fg_stok_opname_carton_detail d
            LEFT JOIN master_sb_ws m ON m.id_so_det = d.id_so_det
            LEFT JOIN master_size_new ms ON ms.size = m.size
            WHERE d.no_opname_carton = ? AND d.cancel = 'N' AND d.qty_fisik <> d.qty_sistem
            ORDER BY d.no_carton ASC, ms.urutan ASC
        ", [$no]);

        $belumScan = DB::select("
            SELECT d.no_carton, MAX(d.no_pallet) AS no_pallet, COUNT(DISTINCT d.id_so_det) AS jml_item, SUM(d.qty) AS qty_sistem
            FROM fg_stok_opname_detail d
            WHERE d.no_opname = ? AND d.cancel = 'N' AND d.id_so_det IS NOT NULL
                AND NOT EXISTS (
                    SELECT 1 FROM fg_stok_opname_carton_detail c
                    WHERE c.no_opname_carton = ? AND c.cancel = 'N' AND c.no_carton = d.no_carton
                )
            GROUP BY d.no_carton
            ORDER BY MAX(d.no_pallet) ASC, d.no_carton ASC
        ", [$ref, $no]);

        return response()->json([
            'summary' => $summary,
            'per_ws' => $perWs,
            'per_size' => $perSize,
            'per_jam' => $perJam,
            'item_selisih' => $itemSelisih,
            'carton_pindah' => $cartonPindah,
            'belum_scan' => $belumScan,
        ]);
    }

    public function exportExcel(Request $request)
    {
        $tglAwal = $request->dateFrom;
        $tglAkhir = $request->dateTo;

        $data = DB::select("
            SELECT
                h.no_opname_carton,
                CONCAT(DATE_FORMAT(h.tgl_awal, '%d-%m-%Y'), ' s/d ', DATE_FORMAT(h.tgl_akhir, '%d-%m-%Y')) AS periode,
                h.ref_no_opname,
                h.status AS status_opname,
                d.no_pallet,
                d.no_pallet_sistem,
                d.no_carton,
                m.buyer,
                m.ws,
                m.styleno,
                m.dest,
                m.color,
                m.size,
                m.product_item,
                d.grade,
                d.qty_sistem,
                d.qty_fisik,
                d.created_by
            FROM fg_stok_opname_carton_header h
            JOIN fg_stok_opname_carton_detail d ON d.no_opname_carton = h.no_opname_carton AND d.cancel = 'N'
            LEFT JOIN master_sb_ws m ON m.id_so_det = d.id_so_det
            LEFT JOIN master_size_new ms ON ms.size = m.size
            WHERE h.tgl_awal <= ? AND h.tgl_akhir >= ?
                AND h.cancel = 'N'
            ORDER BY h.tgl_awal DESC, h.no_opname_carton DESC, d.no_carton ASC, ms.urutan ASC, d.id ASC
        ", [$tglAkhir, $tglAwal]);

        // Sheet 1: rekap per carton (satu baris per carton)
        $rekap = DB::select("
            SELECT
                h.no_opname_carton,
                CONCAT(DATE_FORMAT(h.tgl_awal, '%d-%m-%Y'), ' s/d ', DATE_FORMAT(h.tgl_akhir, '%d-%m-%Y')) AS periode,
                h.ref_no_opname,
                h.status AS status_opname,
                d.no_carton,
                d.no_pallet,
                d.no_pallet_sistem,
                COUNT(*) AS jml_item,
                SUM(d.qty_sistem) AS qty_sistem,
                SUM(d.qty_fisik) AS qty_fisik,
                SUM(GREATEST(d.qty_sistem - d.qty_fisik, 0)) AS qty_kurang,
                SUM(GREATEST(d.qty_fisik - d.qty_sistem, 0)) AS qty_lebih,
                SUM(CASE WHEN d.qty_fisik <> d.qty_sistem THEN 1 ELSE 0 END) AS item_selisih,
                MAX(d.created_by) AS created_by,
                DATE_FORMAT(MAX(d.created_at), '%Y-%m-%d %H:%i') AS waktu
            FROM fg_stok_opname_carton_header h
            JOIN fg_stok_opname_carton_detail d ON d.no_opname_carton = h.no_opname_carton AND d.cancel = 'N'
            WHERE h.tgl_awal <= ? AND h.tgl_akhir >= ?
                AND h.cancel = 'N'
            GROUP BY h.no_opname_carton, h.tgl_awal, h.tgl_akhir, h.ref_no_opname, h.status, d.no_carton, d.no_pallet, d.no_pallet_sistem
            ORDER BY h.tgl_awal DESC, h.no_opname_carton DESC, d.no_carton ASC
        ", [$tglAkhir, $tglAwal]);

        $judul = ['font-style' => 'bold', 'font-size' => 14];
        $kepala = [
            'font-style' => 'bold',
            'border' => 'thin',
            'halign' => 'center',
            'fill' => '#F4F6FB',
        ];

        $excel = FastExcel::create(['Rekap per Carton', 'Detail Item']);

        $sheetRekap = $excel->sheet('Rekap per Carton');
        $sheetRekap->writeRow(['Rekap Opname per Carton FG Stock'], $judul);
        $sheetRekap->writeRow(['Periode ' . $tglAwal . ' s/d ' . $tglAkhir], ['font-size' => 12]);
        $sheetRekap->writeRow(['']);

        $sheetRekap->writeRow([
            'No. Opname Carton',
            'Periode Opname',
            'Opname Acuan',
            'Status',
            'No. Carton',
            'No. Pallet (Scan)',
            'No. Pallet (Sistem)',
            'Pindah Pallet',
            'Jml Item',
            'Qty Sistem',
            'Qty Fisik',
            'Selisih',
            'Qty Kurang',
            'Qty Lebih',
            'Hasil',
            'Dibuat Oleh',
            'Waktu',
        ], $kepala);

        $total = ['jml_item' => 0, 'qty_sistem' => 0, 'qty_fisik' => 0, 'qty_kurang' => 0, 'qty_lebih' => 0];

        foreach ($rekap as $row) {
            $pindah = $row->no_pallet_sistem && $row->no_pallet_sistem !== $row->no_pallet;

            $sheetRekap->writeRow([
                $row->no_opname_carton ?? '',
                $row->periode ?? '',
                $row->ref_no_opname ?? '',
                $row->status_opname ?? '',
                $row->no_carton ?? '',
                $row->no_pallet ?? '',
                $row->no_pallet_sistem ?? '',
                $pindah ? 'Ya' : '',
                (int) $row->jml_item,
                (float) $row->qty_sistem,
                (float) $row->qty_fisik,
                (float) $row->qty_fisik - (float) $row->qty_sistem,
                (float) $row->qty_kurang,
                (float) $row->qty_lebih,
                (int) $row->item_selisih > 0 ? 'Selisih' : 'Sesuai',
                $row->created_by ?? '',
                $row->waktu ?? '',
            ], ['border' => 'thin']);

            foreach ($total as $key => $nilai) {
                $total[$key] = $nilai + (float) $row->$key;
            }
        }

        $sheetRekap->writeRow([
            'TOTAL', '', '', '', count($rekap) . ' carton', '', '', '',
            $total['jml_item'],
            $total['qty_sistem'],
            $total['qty_fisik'],
            $total['qty_fisik'] - $total['qty_sistem'],
            $total['qty_kurang'],
            $total['qty_lebih'],
            '', '', '',
        ], ['font-style' => 'bold', 'border' => 'thin', 'fill' => '#F4F6FB']);

        foreach (range('A', 'Q') as $col) {
            $sheetRekap->setColWidth($col, 16);
        }

        // Sheet 2: detail per item
        $sheet = $excel->sheet('Detail Item');

        $sheet->writeRow(['Detail Opname per Carton FG Stock'], $judul);
        $sheet->writeRow(['Periode ' . $tglAwal . ' s/d ' . $tglAkhir], ['font-size' => 12]);
        $sheet->writeRow(['']);

        $sheet->writeRow([
            'No. Opname Carton',
            'Periode Opname',
            'Opname Acuan',
            'Status',
            'No. Pallet (Scan)',
            'No. Pallet (Sistem)',
            'No. Carton',
            'Buyer',
            'WS',
            'Style',
            'Dest',
            'Color',
            'Size',
            'Product Item',
            'Grade',
            'Qty Sistem',
            'Qty Fisik',
            'Selisih',
            'Dibuat Oleh',
        ], $kepala);

        foreach ($data as $row) {
            $sheet->writeRow([
                $row->no_opname_carton ?? '',
                $row->periode ?? '',
                $row->ref_no_opname ?? '',
                $row->status_opname ?? '',
                $row->no_pallet ?? '',
                $row->no_pallet_sistem ?? '',
                $row->no_carton ?? '',
                $row->buyer ?? '',
                $row->ws ?? '',
                $row->styleno ?? '',
                $row->dest ?? '',
                $row->color ?? '',
                $row->size ?? '',
                $row->product_item ?? '',
                $row->grade ?? '',
                (float) $row->qty_sistem,
                (float) $row->qty_fisik,
                (float) $row->qty_fisik - (float) $row->qty_sistem,
                $row->created_by ?? '',
            ], ['border' => 'thin']);
        }

        foreach (range('A', 'S') as $col) {
            $sheet->setColWidth($col, 18);
        }

        return $excel->download();
    }
}
