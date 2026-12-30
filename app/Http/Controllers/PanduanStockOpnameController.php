<?php

namespace App\Http\Controllers;

use PDF;

class PanduanStockOpnameController extends Controller
{
    public function index()
    {
        return view('panduan.index', ['page' => '', 'brandRoute' => 'all-tools', 'containerFluid' => true, 'nama' => 'Stock Opname', 'groups' => $this->groups()]);
    }

    public function exportPdf()
    {
        $pdf = PDF::loadView('panduan.pdf', ['nama' => 'Stock Opname', 'groups' => $this->groups()])->setPaper('a4', 'portrait');

        return $pdf->download('panduan-stock-opname.pdf');
    }

    /**
     * Isi panduan per menu navbar Stock Opname. Tampilannya memakai view panduan bersama (views/panduan),
     * susunan datanya dijelaskan di PanduanSewingController::groups()
     */
    private function groups()
    {
        return [
            ['id' => 'proses', 'nama' => 'Proses', 'menus' => $this->menuProses()],
            ['id' => 'report', 'nama' => 'Report', 'menus' => $this->menuReport()],
        ];
    }

    private function menuProses()
    {
        return [
            [
                'id' => 'list-item',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'List Item',
                'icon' => 'fa-solid fa-clipboard-list',
                'route' => 'list-data-stok',
                'fungsi' => 'Membuat dokumen stock opname dari saldo stok, lalu memantau hasil dan statusnya.',
                'sumber' => [
                    ['Saldo Fabric', 'Laporan Mutasi Barcode di Warehouse', ['whs_sa_fabric_copy', 'whs_lokasi_inmaterial', 'whs_bppb_det', 'whs_mut_lokasi_h']],
                    ['Saldo Sparepart', 'Saldo awal, penerimaan, dan pengeluaran Signalbit', ['saldoawal_gd', 'bpb', 'bppb']],
                    ['Nama barang', 'Master item Signalbit', ['masteritem']],
                    ['Qty SO', 'Hasil scan di menu Stock Opname', ['whs_so_h', 'whs_so_detail']],
                ],
                'simpan' => 'Klik Add Data, pilih Tipe Item dan Date Filter, lalu klik Search. Klik Copy Saldo untuk membuat dokumen baru. Kalau hanya sebagian rak, pilih raknya dulu di Partial Copy. Di List Item, ubah status lewat Change Status dan lihat barcode lewat Show Data.',
                'tabel_simpan' => ['whs_saldo_stockopname', 'whs_log_copysaldo'],
                'dipakai' => 'Menu Stock Opname, List Stock Opname, dan Report Stock Opname.',
                'hitung' => [
                    'Sisa = Qty Item – Qty SO.',
                    'Saldo Fabric = Saldo Akhir di Mutasi Barcode pada tanggal Date Filter.',
                ],
                'catatan' => [
                    'Tanggal From dan To di List Item adalah tanggal dokumen dibuat, bukan tanggal stoknya.',
                    'Urutan status: OPEN, DRAFT, FINAL. Setelah FINAL, status tidak bisa diubah atau dicancel dari layar.',
                    'Saldo hanya tersalin untuk Fabric dan Sparepart. Tipe lain tetap muncul pesan berhasil, tetapi dokumennya kosong.',
                    'Replace mengambil ulang saldo untuk semua rak dengan tanggal dokumen yang lama. Date Filter dan pilihan rak tidak dipakai, statusnya kembali OPEN, dan barcode tambahan hilang dari saldo.',
                    'Di Show Data, hanya barcode yang belum discan yang bisa dihapus.',
                ],
            ],
            [
                'id' => 'stock-opname',
                'warna' => '#059669',
                'latar' => '#ecfdf5',
                'nama' => 'Stock Opname',
                'icon' => 'fa-solid fa-barcode',
                'route' => 'list-stok-opname',
                'fungsi' => 'Scan barcode fabric di tiap rak dan melihat rak mana yang belum selesai.',
                'sumber' => [
                    ['Saldo per rak', 'Hasil Copy Saldo di List Item', ['whs_saldo_stockopname', 'whs_log_copysaldo']],
                    ['Hasil scan', 'Scan yang sudah disimpan', ['whs_so_h', 'whs_so_detail']],
                    ['Barcode di luar saldo', 'Saldo awal dan penerimaan fabric', ['whs_sa_fabric', 'whs_lokasi_inmaterial']],
                    ['Kode rak', 'Master Lokasi Warehouse', ['whs_master_lokasi']],
                ],
                'simpan' => 'Pilih No Transaksi, klik Search, lalu klik tombol Aksi di rak yang mau discan. Scan barcode satu per satu, atau isi Multi Barcode lalu klik Send. Periksa Data Detail, ubah qty kalau berbeda, lalu klik Save.',
                'tabel_simpan' => ['whs_so_h', 'whs_so_detail'],
                'dipakai' => 'Qty SO di List Item, List Stock Opname, dan Report Stock Opname.',
                'hitung' => [
                    'Pending = belum ada roll yang discan.',
                    'Partial = sebagian roll sudah discan.',
                    'Completed = jumlah roll yang discan sama dengan roll di saldo.',
                    'Qty Rak di layar scan = saldo rak – qty yang sudah disimpan.',
                ],
                'catatan' => [
                    'Hanya untuk Fabric.',
                    'Scan belum masuk hasil sebelum klik Save. Sebelum itu hanya tersimpan sementara atas nama user yang scan.',
                    'Barcode dari rak lain tetap diterima. Hasilnya dihitung ke rak saldonya, bukan rak tempat scan.',
                    'Kalau barcode tidak ada di saldo, Tetap Proses menambahkannya ke saldo dan ke hasil scan dengan tanda Tambahan.',
                    'Qty satu scan hanya bisa diedit sekali. Kalau salah, hapus lalu scan ulang.',
                    'Barcode yang sedang discan user lain ditolak sampai scan itu disimpan atau dihapus.',
                    'Dokumen DRAFT dan FINAL masih bisa dipilih dan discan. Yang tidak muncul hanya CANCEL.',
                ],
            ],
        ];
    }

    private function menuReport()
    {
        return [
            [
                'id' => 'list-stock-opname',
                'warna' => '#7c3aed',
                'latar' => '#f5f3ff',
                'nama' => 'List Stock Opname',
                'icon' => 'fa-solid fa-list-check',
                'route' => 'detail-stok-opname',
                'fungsi' => 'Melihat hasil scan per barcode: siapa yang scan, di rak mana, dan berapa qty-nya.',
                'sumber' => [
                    ['Hasil scan', 'Menu Stock Opname', ['whs_so_h', 'whs_so_detail']],
                    ['Qty Saldo', 'Hasil Copy Saldo di List Item', ['whs_saldo_stockopname']],
                    ['Kode dan nama barang', 'Master item Signalbit', ['masteritem']],
                ],
                'simpan' => 'Pilih Tipe Item, atur tanggal From dan To, lalu klik Search. Klik Export untuk mengunduh Excel.',
                'hitung' => [
                    'Qty Saldo = qty barcode saat Copy Saldo.',
                    'Qty SO = qty hasil scan.',
                ],
                'catatan' => [
                    'Datanya hanya ada untuk Fabric.',
                    'Tanggal From dan To adalah tanggal scan disimpan, bukan tanggal saldo.',
                    'Lokasi Scan adalah rak tempat barcode discan. Lokasi Aktual adalah rak menurut saldo.',
                    'Barcode yang belum discan tidak muncul di sini. Lihat di Report Stock Opname lewat Export Barcode.',
                    'Menu ini tidak tampil untuk user Accounting.',
                ],
            ],
            [
                'id' => 'report-stock-opname',
                'warna' => '#c2410c',
                'latar' => '#fff7ed',
                'nama' => 'Report Stock Opname',
                'icon' => 'fa-solid fa-chart-column',
                'route' => 'laporan-stok-opname',
                'fungsi' => 'Membandingkan saldo dengan hasil scan per dokumen, lalu melihat rinciannya per rak atau per barcode.',
                'sumber' => [
                    ['Saldo', 'Hasil Copy Saldo di List Item', ['whs_saldo_stockopname']],
                    ['Qty SO', 'Menu Stock Opname', ['whs_so_h', 'whs_so_detail']],
                    ['Kode dan nama barang', 'Master item Signalbit', ['masteritem']],
                ],
                'simpan' => 'Pilih Tipe Item, atur tanggal From dan To, lalu klik Search. Klik Show Data untuk membuka rincian per rak. Di sana, klik Export untuk rincian per rak atau Export Barcode untuk rincian per barcode.',
                'hitung' => [
                    'Sisa = Qty Item – Qty SO.',
                ],
                'catatan' => [
                    'Tanggal From dan To adalah tanggal saldo dokumen, bukan tanggal scan.',
                    'Qty hanya tampil untuk Fabric. Untuk Sparepart, qty dan status tidak tampil dan Export gagal.',
                    'Status dokumen juga bisa diubah atau dicancel dari sini, sama seperti di List Item.',
                    'Dokumen yang dicancel tetap tampil, tetapi tidak punya tombol aksi.',
                ],
            ],
        ];
    }
}
