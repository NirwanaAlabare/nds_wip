<?php

namespace App\Http\Controllers;

use PDF;

class PanduanGaController extends Controller
{
    public function index()
    {
        return view('panduan.index', ['page' => '', 'brandRoute' => 'all-tools', 'containerFluid' => true, 'nama' => 'G.A.I.S', 'groups' => $this->groups()]);
    }

    public function exportPdf()
    {
        $pdf = PDF::loadView('panduan.pdf', ['nama' => 'G.A.I.S', 'groups' => $this->groups()])->setPaper('a4', 'portrait');

        return $pdf->download('panduan-gais.pdf');
    }

    /**
     * Isi panduan per menu navbar G.A.I.S. Tampilannya memakai view panduan bersama (views/panduan),
     * susunan datanya dijelaskan di PanduanSewingController::groups()
     */
    private function groups()
    {
        return [
            ['id' => 'pengajuan', 'nama' => 'Pengajuan', 'menus' => $this->menuPengajuan()],
            ['id' => 'approval', 'nama' => 'Approval', 'menus' => $this->menuApproval()],
        ];
    }

    private function menuPengajuan()
    {
        return [
            [
                'id' => 'pengajuan-bahan-bakar',
                'warna' => '#c2410c',
                'latar' => '#fff7ed',
                'nama' => 'Bahan Bakar',
                'icon' => 'fa-solid fa-gas-pump',
                'route' => 'pengajuan-bahan-bakar',
                'fungsi' => 'Mengajukan pembelian bahan bakar kendaraan dan mencatat realisasinya.',
                'sumber' => [
                    ['Nama driver dan NIP', 'Karyawan aktif bagian driver di HRIS', ['employee_atribut']],
                    ['No. dan jenis kendaraan', 'Master Kendaraan di halaman ini', ['ga_master_kendaraan']],
                    ['Bahan bakar dan harga', 'Master Bensin di halaman ini', ['ga_master_bahan_bakar']],
                    ['Oddometer, jumlah, realisasi', 'Diisi di menu ini', ['ga_trans_pengajuan_bhn_bakar']],
                ],
                'simpan' => 'Di List Transaksi klik Baru, pilih Nama Driver, No. Kendaraan, dan Bahan Bakar, isi Oddometer dan Jumlah, lalu klik Simpan. Setelah bahan bakar dibeli, klik tombol jempol, isi Jumlah Realisasi dan Realisasi Bayar, lalu klik Simpan.',
                'tabel_simpan' => ['ga_trans_pengajuan_bhn_bakar', 'ga_master_kendaraan', 'ga_master_bahan_bakar'],
                'dipakai' => 'Approval Bahan Bakar.',
                'hitung' => [
                    'Total Bayar = Jumlah (liter) × Harga Per Liter.',
                ],
                'catatan' => [
                    'Urutan statusnya WAITING, lalu PENDING APPROVE setelah realisasi diisi, lalu APPROVE.',
                    'Data hanya bisa diedit selama WAITING. Realisasi masih bisa diubah selama belum APPROVE.',
                    'Saat edit, Total Bayar tidak dihitung ulang otomatis. Kalau Jumlah diubah, sesuaikan juga Total Bayar-nya.',
                    'Isi angka tanpa titik ribuan. Untuk desimal pakai titik, misalnya 10.5.',
                    'Kendaraan dan bahan bakar harus didaftarkan dulu di Master Kendaraan dan Master Bensin.',
                    'Pilihan bahan bakar mengikuti jenis kendaraannya, yaitu BENSIN atau SOLAR.',
                    'Kalau harga di Master Bensin diubah, pengajuan yang sudah dibuat tidak ikut berubah.',
                    'Tombol edit di Master Kendaraan belum berfungsi, jadi periksa datanya sebelum klik Simpan.',
                ],
            ],
        ];
    }

    private function menuApproval()
    {
        return [
            [
                'id' => 'approval-bahan-bakar',
                'warna' => '#059669',
                'latar' => '#ecfdf5',
                'nama' => 'Bahan Bakar',
                'icon' => 'fa-solid fa-circle-check',
                'route' => 'approval-bahan-bakar',
                'fungsi' => 'Menyetujui pengajuan bahan bakar yang realisasinya sudah diisi.',
                'sumber' => [
                    ['Pengajuan dan realisasi', 'Menu Pengajuan Bahan Bakar', ['ga_trans_pengajuan_bhn_bakar']],
                    ['Kendaraan dan bahan bakar', 'Master Kendaraan dan Master Bensin', ['ga_master_kendaraan', 'ga_master_bahan_bakar']],
                ],
                'simpan' => 'Bandingkan Jumlah dan Total Pembayaran dengan realisasinya, centang data yang disetujui, lalu klik Simpan.',
                'tabel_simpan' => ['ga_trans_pengajuan_bhn_bakar'],
                'catatan' => [
                    'Yang tampil hanya data berstatus PENDING APPROVE. Pengajuan yang realisasinya belum diisi tidak muncul.',
                    'Kotak centang di judul tabel mencentang semua data di halaman yang sedang tampil.',
                    'Data yang sudah APPROVE tidak bisa diedit atau dibatalkan dari menu ini.',
                    'Nama user dan waktu approve tampil di kolom Status di menu Pengajuan.',
                ],
            ],
        ];
    }
}
