<?php

namespace App\Http\Controllers;

use PDF;

class PanduanReportBcController extends Controller
{
    public function index()
    {
        return view('panduan.index', ['page' => '', 'brandRoute' => 'all-tools', 'containerFluid' => true, 'nama' => 'Report BC', 'groups' => $this->groups()]);
    }

    public function exportPdf()
    {
        $pdf = PDF::loadView('panduan.pdf', ['nama' => 'Report BC', 'groups' => $this->groups()])->setPaper('a4', 'portrait');

        return $pdf->download('panduan-report-bc.pdf');
    }

    /**
     * Isi panduan per menu navbar Report BC. Tampilannya memakai view panduan bersama (views/panduan),
     * susunan datanya dijelaskan di PanduanSewingController::groups()
     */
    private function groups()
    {
        return [
            ['id' => 'report', 'nama' => 'Report', 'menus' => $this->menuReport()],
        ];
    }

    private function menuReport()
    {
        return [
            [
                'id' => 'report-bc',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'Report BC',
                'icon' => 'fa-solid fa-file-alt',
                'route' => 'index-report-bc',
                'fungsi' => 'Menampilkan laporan pabean: barang masuk, barang keluar, dan mutasi stok dalam satu periode.',
                'sumber' => [
                    ['Pemasukan', 'Penerimaan Signalbit, Warehouse Fabric, dan FG Stock', ['bpb', 'whs_inmaterial_fabric', 'whs_inmaterial_fabric_det', 'fg_stok_bpb', 'fg_stok_bpb_scan']],
                    ['Pengeluaran', 'Pengeluaran Signalbit, Warehouse Fabric, dan FG Stock', ['bppb', 'whs_bppb_h', 'whs_bppb_det', 'fg_stok_bppb']],
                    ['Saldo awal mutasi', 'Saldo awal tiap jenis barang', ['whs_sa_fabric', 'saldoawal_fg', 'saldoawal_fg_merge', 'saldoawal_gd', 'whs_sa_asset']],
                    ['Nama barang dan kategori', 'Master item dan data order Signalbit', ['masteritem', 'mastercontents', 'mapping_category', 'act_costing', 'masterproduct']],
                    ['Kurs', 'Kurs pajak Signalbit', ['masterrate']],
                ],
                'simpan' => 'Pilih Jenis Laporan, lalu Kategori Dokumen dan Kategori Barang kalau muncul. Isi Range Tanggal, lalu klik Tampilkan. Klik Export untuk mengunduh Excel.',
                'hitung' => [
                    'Nilai (IDR) = nilai barang × kurs pajak pada tanggal dokumen.',
                    'Saldo akhir = Saldo Awal + Pemasukan – Pengeluaran.',
                    'Saldo Awal = saldo awal tersimpan + semua yang masuk – semua yang keluar sebelum tanggal awal. Accessories dan Barang Sisa dihitung langsung dari transaksi, tanpa saldo awal tersimpan.',
                    'Mutasi Barang Jadi hanya dari barang jadi Signalbit. Gudang Jadi hanya dari FG Stock. Merge menggabungkan keduanya, tanpa perpindahan antar gudang.',
                ],
                'catatan' => [
                    'Range Tanggal memakai tanggal penerimaan atau pengeluaran, bukan tanggal dokumen pabean.',
                    'Kalau kurs di tanggal itu belum ada, nilai dihitung dengan kurs 1.',
                    'Nilai Fabric di Pemasukan tidak dikalikan kurs, karena mata uangnya tidak ikut terbaca.',
                    'Nomor pabean "-" berarti dokumennya INHOUSE atau nomornya belum diisi EXIM.',
                    'Penyesuaian, Stock Opname, dan Selisih di laporan mutasi selalu 0, karena belum ada datanya.',
                    'Mutasi Barang Jadi (Gudang Jadi): pakai tanggal awal 1 Mei 2026 atau sesudahnya. Kalau lebih awal, transaksi sebelum 1 Mei terhitung dua kali.',
                    'Mutasi Barang Jadi Merge mulai dari 1 November 2025. Tanggal yang lebih awal otomatis digeser.',
                    'Mutasi Barang Jadi dan Gudang Jadi ikut menghitung transaksi yang sudah dibatalkan. Merge tidak, jadi angkanya bisa berbeda.',
                    'Mesin & Peralatan Kantor tidak menghitung transaksi INHOUSE.',
                ],
            ],
            [
                'id' => 'dashboard-bc',
                'warna' => '#059669',
                'latar' => '#ecfdf5',
                'nama' => 'Dashboard BC',
                'icon' => 'fa-solid fa-chart-line',
                'route' => 'dashboard-report-bc',
                'fungsi' => 'Ringkasan nilai barang dan jumlah dokumen tiap jenis BC, untuk tahun ini dan bulan ini.',
                'sumber' => [
                    ['Dokumen masuk', 'Penerimaan Signalbit', ['bpb']],
                    ['Dokumen keluar', 'Pengeluaran Signalbit', ['bppb']],
                    ['Kurs', 'Kurs pajak Signalbit', ['masterrate']],
                ],
                'simpan' => 'Buka menunya, angkanya langsung tampil. Tidak ada filter.',
                'hitung' => [
                    'Januari – Saat Ini = dari 1 Januari tahun ini sampai hari ini.',
                    'Periode Bulan Ini = dari tanggal 1 bulan ini sampai hari ini.',
                    'Nilai = total nilai barang × kurs pajak pada tanggal dokumen.',
                    'Jumlah dokumen = banyaknya nomor penerimaan atau pengeluaran, bukan nomor pabean.',
                ],
                'catatan' => [
                    'Tanggal yang dipakai adalah tanggal dokumen pabean. Report BC memakai tanggal penerimaan atau pengeluaran, jadi angkanya bisa berbeda.',
                    'Penangguhan BC 23 (Bea Masuk, BMT, PPN, PPh) selalu 0, karena belum diambil dari data.',
                    'Jumlah dokumen BC 27 Out selalu 0, walaupun nilainya terisi.',
                    'BC 33, BC 40, BC 261, dan BC 262 hanya dihitung jumlah dokumennya, tanpa nilai.',
                    'INHOUSE tidak ikut dihitung.',
                    'Kalau kurs di tanggal itu belum ada, nilai dihitung dengan kurs 1.',
                ],
            ],
        ];
    }
}
