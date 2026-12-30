<?php

namespace App\Http\Controllers;

use PDF;

class PanduanMutasiMesinController extends Controller
{
    public function index()
    {
        return view('panduan.index', ['page' => '', 'brandRoute' => 'all-tools', 'containerFluid' => true, 'nama' => 'Mutasi Mesin', 'groups' => $this->groups()]);
    }

    public function exportPdf()
    {
        $pdf = PDF::loadView('panduan.pdf', ['nama' => 'Mutasi Mesin', 'groups' => $this->groups()])->setPaper('a4', 'portrait');

        return $pdf->download('panduan-mutasi-mesin.pdf');
    }

    /**
     * Isi panduan Mutasi Mesin (tile di home). Tampilannya memakai view panduan bersama (views/panduan),
     * susunan datanya dijelaskan di PanduanSewingController::groups()
     */
    private function groups()
    {
        return [
            ['id' => 'mutasi', 'nama' => 'Mutasi Mesin', 'menus' => $this->menuMutasi()],
        ];
    }

    private function menuMutasi()
    {
        return [
            [
                'id' => 'sebaran-mesin',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'Sebaran Mesin',
                'icon' => 'fa-solid fa-map-location-dot',
                'route' => 'mutasi_mesin',
                'fungsi' => 'Halaman utama Mutasi Mesin. Menampilkan jumlah mesin di tiap lokasi dan riwayat semua mutasi.',
                'sumber' => [
                    ['Unit mesin', 'Mesin pembelian dan mesin sewa', ['asset_penerimaan_mesin', 'asset_penerimaan_mesin_sewa']],
                    ['Jenis dan merk', 'Master Jenis di Asset Management', ['asset_master_jenis_mesin', 'asset_master_kd_jenis', 'asset_master_kd_merk']],
                    ['Lokasi', 'Master Lokasi di Asset Management', ['asset_master_main_lokasi', 'asset_master_lokasi_det']],
                    ['History Mutasi', 'Hasil scan di Mutasi Baru', ['asset_mutasi_mesin_hist']],
                ],
                'simpan' => 'Klik nama area untuk membuka daftar lokasinya, lalu klik lokasi untuk melihat mesin di dalamnya. Pakai kotak Cari lokasi untuk mencari area. Di History Mutasi, klik satu baris untuk melihat semua perpindahan mesin itu.',
                'hitung' => [
                    'Total Mesin = mesin beli + mesin sewa yang masih ada di pabrik dan punya kode QR.',
                    'Sedang Jalan = mesin dengan status ACTIVE.',
                    'Lokasi Terisi = lokasi yang punya minimal satu mesin.',
                ],
                'catatan' => [
                    'Mesin yang sudah dikeluarkan, cut off, atau belum punya kode QR tidak dihitung.',
                    'Mesin sewa berstatus BREAKDOWN juga tidak dihitung. Kartu Idle / Breakdown hanya memuat breakdown mesin beli.',
                    'Belum ada lokasi berisi mesin yang lokasinya kosong atau sudah dihapus dari master. Scan mesinnya di Mutasi Baru supaya punya lokasi.',
                    'Lokasi yang kosong disembunyikan. Klik tombol Tampilkan lokasi kosong untuk melihatnya.',
                ],
            ],
            [
                'id' => 'mutasi-baru',
                'warna' => '#059669',
                'latar' => '#ecfdf5',
                'nama' => 'Mutasi Baru',
                'icon' => 'fa-solid fa-qrcode',
                'route' => 'create_mutasi_mesin',
                'fungsi' => 'Memindahkan mesin ke lokasi lain dengan scan kode QR.',
                'sumber' => [
                    ['Pilihan Lokasi Tujuan', 'Master Lokasi di Asset Management', ['asset_master_main_lokasi', 'asset_master_lokasi_det']],
                    ['Mesin dan lokasi asal', 'Data mesin dari kode QR yang discan', ['asset_penerimaan_mesin', 'asset_penerimaan_mesin_sewa']],
                    ['History Mutasi', 'Mutasi masuk dan keluar di lokasi yang dipilih', ['asset_mutasi_mesin_hist']],
                ],
                'simpan' => 'Klik Mutasi Baru, lalu pilih Lokasi Tujuan. Scan kode QR dengan scanner, ketik kodenya lalu tekan Enter, atau pilih Kamera. Lokasi asal terbaca otomatis. Lanjutkan scan mesin berikutnya selama tujuannya sama.',
                'tabel_simpan' => ['asset_mutasi_mesin_hist', 'asset_penerimaan_mesin', 'asset_penerimaan_mesin_sewa'],
                'dipakai' => 'Sebaran Mesin, serta lokasi dan status mesin di Asset Management.',
                'catatan' => [
                    'Setiap scan langsung tersimpan tanpa konfirmasi, jadi pastikan Lokasi Tujuan sudah benar.',
                    'Tidak ada tombol batal. Kalau salah lokasi, pilih lokasi yang benar lalu scan ulang mesinnya.',
                    'Setelah discan, status mesin menjadi ACTIVE, termasuk yang tadinya IDLE atau BREAKDOWN.',
                    'Kalau mesin sudah ada di lokasi tujuan, tidak dicatat sebagai mutasi, tetapi statusnya tetap menjadi ACTIVE.',
                    'Pesan "belum bisa dimutasi" berarti status mesinnya tidak sesuai. Betulkan dulu di Master Mesin.',
                ],
            ],
        ];
    }
}
