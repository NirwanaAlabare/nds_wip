<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Carbon\Carbon;
use Yajra\DataTables\Facades\DataTables;
use DB;
use Illuminate\Support\Facades\Auth;

class AssetDashboardController extends Controller
{
    // Sama dengan AssetMesinMasterController: gabungan main - sub - status lokasi, dipakai bareng JOIN lok_det / lok_main
    private const SQL_NAMA_LOKASI = "NULLIF(TRIM(CONCAT_WS(' - ', NULLIF(TRIM(lok_main.main_lokasi), ''), NULLIF(TRIM(lok_det.sub_lokasi), ''), NULLIF(TRIM(lok_det.status), ''))), '')";

    // Daftar unit di balik tiap kartu ringkasan dashboard (dibuka lewat modal saat kartu diklik).
    // Kondisinya harus sama persis dengan hitungan kartu di dashboard_asset(), supaya jumlah baris
    // di modal selalu cocok dengan angka di kartunya.
    public function dashboard_asset_unit(Request $request)
    {
        $request->validate([
            'kategori' => 'required|in:MILIK,SEWA,TANPA_STATUS,BREAKDOWN,KONTRAK',
        ]);

        $kosong = "(a.status IS NULL OR a.status = '')";

        // Kategori yang hanya menyangkut satu sumber mematikan cabang lainnya lewat 1=0.
        // Pakai switch, bukan match(): server masih PHP 7 dan match() baru ada di PHP 8.
        switch ($request->kategori) {
            case 'MILIK':
                $whereBeli = "a.status IN ('ACTIVE','IDLE','BREAKDOWN','SERVICE')";
                $whereSewa = '1=0';
                break;
            case 'SEWA':
                $whereBeli = '1=0';
                $whereSewa = "a.status IN ('ACTIVE','IDLE')";
                break;
            case 'TANPA_STATUS':
                $whereBeli = $kosong;
                $whereSewa = $kosong;
                break;
            case 'BREAKDOWN':
                $whereBeli = "a.status IN ('BREAKDOWN','SERVICE')";
                $whereSewa = '1=0';
                break;
            default: // KONTRAK
                $whereBeli = '1=0';
                $whereSewa = "a.status IN ('ACTIVE','IDLE') AND a.tgl_akhir_kontrak BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 2 DAY)";
                break;
        }

        // Keterangan hanya diisi untuk unit yang statusnya kosong. Penyebabnya dibedakan dari alur aplikasi:
        // - Pembelian: unit dibuat TANPA status saat penerimaan / inject, dan status baru diisi IDLE saat
        //   data unit (Serial Number / Foto) disimpan di menu Penerimaan Mesin.
        // - Sewa: unit selalu dibuat berstatus IDLE; status kosong berasal dari cut off lama yang
        //   menyimpan 'CUTT OFF' (tidak ada di enum) sehingga MySQL menyimpannya sebagai string kosong.
        $units = DB::select("
            SELECT
                a.id,
                'PEMBELIAN' AS sumber,
                a.kode_qr,
                a.serial_number,
                j.nm_jenis,
                k.nm_merk,
                m.tipe,
                " . self::SQL_NAMA_LOKASI . " AS lokasi,
                a.bpbno_int,
                DATE_FORMAT(a.tgl_trans, '%d-%m-%Y') AS tgl_terima,
                a.status,
                NULL AS tgl_akhir_kontrak,
                CASE
                    WHEN NULLIF(a.status, '') IS NOT NULL THEN NULL
                    WHEN EXISTS (SELECT 1 FROM asset_pengeluaran_mesin p WHERE p.id_penerimaan = a.id)
                        THEN 'Sudah pernah dikeluarkan di menu Pengeluaran Mesin, tetapi statusnya tersimpan kosong. Perlu dicek status yang seharusnya.'
                    WHEN NULLIF(TRIM(a.serial_number), '') IS NULL AND NULLIF(TRIM(a.foto), '') IS NULL
                        THEN 'Unit belum dilengkapi: Serial Number & Foto belum diisi di menu Penerimaan Mesin. Status baru otomatis menjadi IDLE setelah data unit disimpan.'
                    ELSE 'Data unit sudah terisi tetapi status kosong, kemungkinan diubah di luar aplikasi. Perlu dicek manual.'
                END AS keterangan
            FROM asset_penerimaan_mesin a
            LEFT JOIN asset_master_jenis_mesin m ON a.id_jenis = m.id_jenis
            LEFT JOIN asset_master_kd_jenis j ON m.kd_jenis = j.kd_jenis
            LEFT JOIN asset_master_kd_merk k ON m.kd_merk = k.kd_merk
            LEFT JOIN asset_master_lokasi_det lok_det ON lok_det.id = a.id_lokasi
            LEFT JOIN asset_master_main_lokasi lok_main ON lok_main.id = lok_det.id_main_lokasi
            WHERE $whereBeli

            UNION ALL

            SELECT
                a.id,
                'SEWA' AS sumber,
                a.kode_qr,
                a.serial_number,
                a.nm_jenis,
                a.nm_merk,
                a.tipe,
                " . self::SQL_NAMA_LOKASI . " AS lokasi,
                a.bpbno_int,
                DATE_FORMAT(a.tgl_trans, '%d-%m-%Y') AS tgl_terima,
                a.status,
                DATE_FORMAT(a.tgl_akhir_kontrak, '%d-%m-%Y') AS tgl_akhir_kontrak,
                CASE
                    WHEN NULLIF(a.status, '') IS NOT NULL THEN NULL
                    WHEN EXISTS (SELECT 1 FROM asset_pengeluaran_mesin_sewa p WHERE p.id_penerimaan_sewa = a.id)
                        THEN 'Sudah di-cut off, tetapi status tersimpan kosong karena salah tulis lama (\"CUTT OFF\"). Status seharusnya CUT OFF.'
                    ELSE 'Unit sewa selalu dibuat berstatus IDLE, jadi status kosong ini berasal dari luar aplikasi. Perlu dicek manual.'
                END AS keterangan
            FROM asset_penerimaan_mesin_sewa a
            LEFT JOIN asset_master_lokasi_det lok_det ON lok_det.id = a.id_lokasi
            LEFT JOIN asset_master_main_lokasi lok_main ON lok_main.id = lok_det.id_main_lokasi
            WHERE $whereSewa

            ORDER BY nm_jenis ASC, kode_qr ASC
        ");

        return response()->json($units);
    }

    public function dashboard_asset(Request $request)
    {
        // Total mesin milik & sewa (status aktif di gudang / produksi)
        $totalMesinMilik = DB::table('asset_penerimaan_mesin')
            ->whereIn('status', ['ACTIVE', 'IDLE', 'BREAKDOWN', 'SERVICE'])
            ->count();

        $totalMesinSewa = DB::table('asset_penerimaan_mesin_sewa')
            ->whereIn('status', ['ACTIVE', 'IDLE'])
            ->count();

        $totalMesinBreakdown = DB::table('asset_penerimaan_mesin')
            ->whereIn('status', ['BREAKDOWN', 'SERVICE'])
            ->count();

        // Unit (milik + sewa) yang statusnya belum diisi. Tidak masuk kartu Mesin Milik / Sewa
        // karena keduanya hanya menghitung status tertentu, tapi tetap ikut di donut sebagai
        // "TANPA STATUS" - kartu ini yang menjelaskan selisihnya.
        $totalMesinTanpaStatus = (int) DB::selectOne("
            SELECT
                (SELECT COUNT(*) FROM asset_penerimaan_mesin WHERE status IS NULL OR status = '')
              + (SELECT COUNT(*) FROM asset_penerimaan_mesin_sewa WHERE status IS NULL OR status = '')
              AS total
        ")->total;

        $totalKontrakSegeraBerakhir = DB::table('asset_penerimaan_mesin_sewa')
            ->whereIn('status', ['ACTIVE', 'IDLE'])
            ->whereRaw('tgl_akhir_kontrak BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 2 DAY)')
            ->count();

        // Mesin per status (milik + sewa)
        $mesinPerStatus = DB::select("
            SELECT
                COALESCE(NULLIF(status, ''), 'TANPA STATUS') AS status,
                SUM(total) AS total
            FROM (
                SELECT status, COUNT(*) AS total
                FROM asset_penerimaan_mesin
                WHERE status IN ('ACTIVE','IDLE','BREAKDOWN','SERVICE') OR status = '' OR status IS NULL
                GROUP BY status

                UNION ALL

                SELECT status, COUNT(*) AS total
                FROM asset_penerimaan_mesin_sewa
                WHERE status IN ('ACTIVE','IDLE') OR status = '' OR status IS NULL
                GROUP BY status
            ) x
            GROUP BY COALESCE(NULLIF(status, ''), 'TANPA STATUS')
            ORDER BY total DESC
        ");

        // Top 10 jenis mesin (milik + sewa)
        $mesinPerJenis = DB::select("
            SELECT nm_jenis, SUM(total) AS total
            FROM (
                SELECT j.nm_jenis, COUNT(*) AS total
                FROM asset_penerimaan_mesin a
                INNER JOIN asset_master_jenis_mesin m ON a.id_jenis = m.id_jenis
                INNER JOIN asset_master_kd_jenis j ON m.kd_jenis = j.kd_jenis
                GROUP BY j.nm_jenis

                UNION ALL

                SELECT nm_jenis, COUNT(*) AS total
                FROM asset_penerimaan_mesin_sewa
                GROUP BY nm_jenis
            ) x
            WHERE NULLIF(nm_jenis, '') IS NOT NULL
            GROUP BY nm_jenis
            ORDER BY total DESC
            LIMIT 10
        ");

        // Penerimaan mesin 6 bulan terakhir (milik vs sewa)
        $penerimaanPerBulan = DB::select("
            SELECT
                DATE_FORMAT(bulan, '%Y-%m') AS periode,
                SUM(milik) AS milik,
                SUM(sewa) AS sewa
            FROM (
                SELECT DATE_FORMAT(tgl_trans, '%Y-%m-01') AS bulan, COUNT(*) AS milik, 0 AS sewa
                FROM asset_penerimaan_mesin
                WHERE tgl_trans >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 5 MONTH), '%Y-%m-01')
                GROUP BY DATE_FORMAT(tgl_trans, '%Y-%m-01')

                UNION ALL

                SELECT DATE_FORMAT(tgl_trans, '%Y-%m-01') AS bulan, 0 AS milik, COUNT(*) AS sewa
                FROM asset_penerimaan_mesin_sewa
                WHERE tgl_trans >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 5 MONTH), '%Y-%m-01')
                GROUP BY DATE_FORMAT(tgl_trans, '%Y-%m-01')
            ) x
            GROUP BY DATE_FORMAT(bulan, '%Y-%m')
            ORDER BY periode ASC
        ");

        return view('asset_management.dashboard_asset', [
            'page' => 'dashboard-asset',
            'containerFluid' => true,
            'totalMesinMilik' => $totalMesinMilik,
            'totalMesinSewa' => $totalMesinSewa,
            'totalMesinBreakdown' => $totalMesinBreakdown,
            'totalMesinTanpaStatus' => $totalMesinTanpaStatus,
            'totalKontrakSegeraBerakhir' => $totalKontrakSegeraBerakhir,
            'mesinPerStatus' => $mesinPerStatus,
            'mesinPerJenis' => $mesinPerJenis,
            'penerimaanPerBulan' => $penerimaanPerBulan,
        ]);
    }
}
