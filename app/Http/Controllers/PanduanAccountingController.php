<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Cutting\PanduanCuttingController;
use App\Http\Controllers\DC\PanduanDcController;
use App\Http\Controllers\Sewing\PanduanSewingController;
use PDF;

class PanduanAccountingController extends Controller
{
    /** Warna dan latar tiap menu, dipakai bergiliran sesuai urutan */
    private const WARNA = [
        ['#2563eb', '#eff6ff'],
        ['#059669', '#ecfdf5'],
        ['#7c3aed', '#f5f3ff'],
        ['#c2410c', '#fff7ed'],
        ['#0891b2', '#ecfeff'],
        ['#db2777', '#fdf2f8'],
        ['#4f46e5', '#eef2ff'],
        ['#0f766e', '#f0fdfa'],
    ];

    public function index()
    {
        return view('panduan.index', ['page' => '', 'brandRoute' => 'all-tools', 'containerFluid' => true, 'nama' => 'Accounting', 'groups' => $this->groups()]);
    }

    public function exportPdf()
    {
        $pdf = PDF::loadView('panduan.pdf', ['nama' => 'Accounting', 'groups' => $this->groups()])->setPaper('a4', 'portrait');

        return $pdf->download('panduan-accounting.pdf');
    }

    /**
     * Isi panduan per menu navbar Accounting. Tampilannya memakai view panduan bersama (views/panduan),
     * susunan datanya dijelaskan di PanduanSewingController::groups()
     *
     * Selain Master Data Closing, semua menu Accounting membuka halaman milik modul lain.
     * Penjelasannya diambil dari panduan modul itu (dicari lewat nama route) supaya cukup diubah di satu tempat.
     */
    private function groups()
    {
        $modul = collect([
            PanduanCuttingController::class,
            PanduanDcController::class,
            PanduanSewingController::class,
            PanduanPackingController::class,
            PanduanWarehouseController::class,
            PanduanPpicController::class,
        ])
            ->flatMap(fn ($controller) => app($controller)->index()->getData()['groups'])
            ->flatMap(fn ($group) => $group['menus'])
            ->keyBy('route');

        // nama route => nama menu di navbar Accounting
        $ambil = fn ($daftar) => collect($daftar)->map(fn ($nama, $route) => ['nama' => $nama] + $modul[$route])->values()->all();

        $penerimaan = $ambil([
            'roll_fabric_cutting_in' => 'Cutting - Penerimaan Fabric',
            'report_gr_panel' => 'Cutting - Ganti Reject Panel',
            'report-cutting' => 'Cutting - Output Cutting',
            'dc-in' => 'DC - DC IN',
            'secondary-inhouse-in' => 'DC - IN Secondary Dalam',
            'secondary-in' => 'DC - Secondary IN',
        ]);

        $pengeluaran = $ambil([
            'lap_pemakaian' => 'Cutting - Manajemen Roll',
            'report_return_fabric_cutting' => 'Cutting - Return Fabric Cutting',
            'lap-det-pemasukanroll' => 'Warehouse Fabric - Pemasukan Detail Roll',
            'secondary-inhouse' => 'DC - OUT Secondary Dalam',
            'loading_out' => 'DC - Loading Out / WIP Out',
            'loading-line' => 'DC - Loading Line',
        ]);

        $laporan = $ambil([
            'report_cutting_mutasi_fabric' => 'Cutting - Mutasi Fabric',
            'report_cutting_mutasi_fabric_proporsional' => 'Cutting - Mutasi Fabric Proporsional',
            'report_mutasi_wip_cutting_detail' => 'Cutting - Mutasi WIP Cutting Detail',
            'dc-report' => 'DC - Report WIP DC',
            'report_mut_output' => 'Sewing - Report Mutasi Output',
            'report-sewing-mutasi-subcont' => 'Sewing - Mutasi Sewing Subcont',
            'packing_rep_packing_mutasi_wip' => 'Packing - Mutasi Packing (WIP)',
            'part-detail-list' => 'Part Detail Status',
        ]);

        // Di Accounting halaman ini dibuka dengan parameter page supaya navbar-nya tetap Accounting
        $laporan[7]['param'] = ['page' => 'accounting', 'subPage' => 'part-detail-list'];

        // Catatan ini soal navbar DC, tidak berlaku di navbar Accounting
        $laporan[3]['catatan'] = array_values(array_diff($laporan[3]['catatan'], ['Grup Report hanya tampil untuk admin.']));

        return [
            ['id' => 'proses', 'nama' => 'Proses', 'menus' => $this->warnai($this->menuProses())],
            ['id' => 'penerimaan', 'nama' => 'Penerimaan', 'menus' => $this->warnai($penerimaan)],
            ['id' => 'pengeluaran', 'nama' => 'Pengeluaran', 'menus' => $this->warnai($pengeluaran)],
            ['id' => 'laporan', 'nama' => 'Laporan', 'menus' => $this->warnai($laporan)],
        ];
    }

    private function warnai($menus)
    {
        foreach ($menus as $i => $menu) {
            [$menus[$i]['warna'], $menus[$i]['latar']] = self::WARNA[$i % count(self::WARNA)];
        }

        return $menus;
    }

    private function menuProses()
    {
        return [
            [
                'id' => 'master-data-closing',
                'nama' => 'Master Data Closing',
                'icon' => 'fa-solid fa-lock',
                'route' => 'lock',
                'fungsi' => 'Menutup periode supaya transaksi di periode itu tidak bisa ditambah atau diubah lagi.',
                'sumber' => [
                    ['Periode closing', 'Diisi di menu ini', ['data_locks']],
                    ['Riwayat perubahan', 'Tercatat otomatis setiap simpan, lock, unlock, dan hapus', ['activity_log_history']],
                ],
                'simpan' => 'Isi Tanggal Awal, Tanggal Akhir, dan Deskripsi, lalu klik SIMPAN. Setelah itu klik tombol Lock (gembok hijau) di List Data untuk menutup periodenya.',
                'tabel_simpan' => ['data_locks'],
                'dipakai' => 'Transaksi dan tools di Marker, Stocker, Cutting, DC, Sewing, Packing, dan Finish Good, serta WIP Adjustment.',
                'catatan' => [
                    'Data yang baru disimpan masih Unlocked. Periodenya baru tertutup setelah di-lock.',
                    'Yang menentukan adalah Tanggal Akhir paling baru yang Locked. Semua tanggal sampai tanggal itu ikut tertutup, termasuk sebelum Tanggal Awal.',
                    'Untuk membuka periode, klik Unlock. Kalau ada periode lain yang masih Locked, batasnya mengikuti periode itu.',
                    'Data yang Locked tidak bisa dihapus. Unlock dulu sebelum menghapus.',
                    'Tidak ada tombol edit. Kalau tanggalnya salah, hapus lalu buat lagi.',
                ],
            ],
        ];
    }
}
