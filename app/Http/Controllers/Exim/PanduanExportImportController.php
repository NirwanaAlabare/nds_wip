<?php

namespace App\Http\Controllers\Exim;

use App\Http\Controllers\Controller;
use PDF;

class PanduanExportImportController extends Controller
{
    public function index()
    {
        return view('panduan.index', ['page' => '', 'brandRoute' => 'all-tools', 'containerFluid' => true, 'nama' => 'Export Import', 'groups' => $this->groups()]);
    }

    public function exportPdf()
    {
        $pdf = PDF::loadView('panduan.pdf', ['nama' => 'Export Import', 'groups' => $this->groups()])->setPaper('a4', 'portrait');

        return $pdf->download('panduan-export-import.pdf');
    }

    /**
     * Isi panduan per menu navbar Export Import. Tampilannya memakai view panduan bersama (views/panduan),
     * susunan datanya dijelaskan di PanduanSewingController::groups()
     */
    private function groups()
    {
        return [
            ['id' => 'proses', 'nama' => 'Proses', 'menus' => $this->menuProses()],
            ['id' => 'invoice', 'nama' => 'Invoice', 'menus' => $this->menuInvoice()],
            ['id' => 'laporan', 'nama' => 'Laporan', 'menus' => $this->menuLaporan()],
        ];
    }

    private function menuProses()
    {
        return [
            [
                'id' => 'dokumen-pabean',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'Dokumen Pabean',
                'icon' => 'fa-solid fa-file-signature',
                'route' => 'dokumen-pabean-index',
                'fungsi' => 'Melengkapi data dokumen BC dari transaksi BPB dan BPPB, lalu mengirimkannya ke CEISA.',
                'sumber' => [
                    ['Pemasukan', 'BPB Signalbit', ['bpb']],
                    ['Pengeluaran', 'BPPB Signalbit', ['bppb']],
                    ['Supplier dan penerima', 'Master Signalbit', ['mastersupplier']],
                    ['Draft, nomor aju, status kirim', 'Diisi di menu ini', ['bpb_ceisa']],
                    ['Akun untuk mengirim', 'Master CEISA Kredensial', ['master_ceisa_credentials']],
                ],
                'simpan' => 'Pilih Jenis Transaksi, Tipe BC, dan tanggal, lalu klik Filter. Klik Edit Dokumen di kolom Act, lengkapi isiannya, dan simpan. Setelah itu klik Kirim ke CEISA.',
                'tabel_simpan' => ['bpb_ceisa'],
                'dipakai' => 'Nomor daftar di BPB dan BPPB, yang dibaca laporan BC.',
                'catatan' => [
                    'Yang mengirim harus sudah punya akun di Master CEISA Kredensial.',
                    'Beberapa dokumen bisa dikirim sekaligus lewat Buat Batch Dokumen Pabean.',
                    'Tombol Status CEISA muncul setelah dokumen terkirim. Isinya respon Bea Cukai dan tombol Simpan ke No Daftar.',
                    'Simpan ke No Daftar hanya mengisi nomornya. Tanggal daftar tidak ikut terisi.',
                    'Rollback Status CEISA hanya mengubah status di sistem ini supaya bisa dikirim ulang. Dokumen di CEISA tidak ikut dibatalkan.',
                ],
            ],
            [
                'id' => 'master-ceisa-kredensial',
                'warna' => '#7c3aed',
                'latar' => '#f5f3ff',
                'nama' => 'Master CEISA Kredensial',
                'icon' => 'fa-solid fa-users-cog',
                'route' => 'master-ceisa.index',
                'fungsi' => 'Menyimpan akun CEISA tiap user untuk mengirim dokumen dan mengecek status.',
                'sumber' => [
                    ['Akun CEISA', 'Diisi di menu ini', ['master_ceisa_credentials']],
                    ['Daftar user', 'User Signalbit', ['userpassword']],
                ],
                'simpan' => 'Klik Tambah Kredensial, isi username, password, dan API Key CEISA, lalu simpan.',
                'tabel_simpan' => ['master_ceisa_credentials'],
                'dipakai' => 'Dokumen Pabean.',
                'catatan' => [
                    'API Key diambil dari Portal Ceisa, menu Apps Manager, lalu Webhook.',
                    'API Key Live wajib diisi. API Key Dev boleh kosong.',
                    'Satu user hanya punya satu akun. Hanya admin yang bisa memilih user lain.',
                    'Kalau API Key di portal diganti, perbarui juga di sini.',
                ],
            ],
            [
                'id' => 'master-kantor',
                'warna' => '#0f766e',
                'latar' => '#f0fdfa',
                'nama' => 'Master Kantor',
                'icon' => 'fa-solid fa-building',
                'route' => 'master_kantor',
                'fungsi' => 'Mengatur daftar kantor Bea Cukai beserta kodenya.',
                'sumber' => [
                    ['Daftar kantor', 'Diisi di menu ini', ['master_kantor']],
                ],
                'simpan' => 'Klik Tambah Data Kantor, isi Kode dan Nama, lalu simpan. Data yang ada bisa diedit atau dihapus.',
                'tabel_simpan' => ['master_kantor'],
                'dipakai' => 'Data kantor yang dicatat di BPB dan BPPB saat dokumen terkirim.',
                'catatan' => [
                    'Kode harus sama dengan kode kantor di CEISA. Kalau kodenya tidak ditemukan, yang tercatat kantor bawaan (Bandung).',
                    'Pilihan kantor di form dokumen memakai daftar tetap, jadi kantor baru dari menu ini tidak otomatis muncul di sana.',
                    'Data yang dihapus hanya disembunyikan dari daftar.',
                ],
            ],
            [
                'id' => 'update-data-ceisa',
                'warna' => '#c2410c',
                'latar' => '#fff7ed',
                'nama' => 'Update Data Ceisa',
                'icon' => 'fa-solid fa-pen-to-square',
                'route' => 'update-data-ceisa',
                'fungsi' => 'Memberi keterangan pada dokumen CEISA, misalnya alasan selisih.',
                'sumber' => [
                    ['Dokumen hasil upload', 'Data CEISA', ['exim_header']],
                    ['Dokumen input manual', 'Data CEISA manual', ['exim_ceisa_manual']],
                    ['Jenis dokumen', 'Master Signalbit', ['masterpilihan']],
                ],
                'simpan' => 'Klik Add Data, pilih Jenis Dok dan tanggal, lalu klik Cari. Centang dokumennya, isi Update Keterangan, dan klik Simpan.',
                'tabel_simpan' => ['exim_update_keterangan'],
                'dipakai' => 'Kolom Description Update di Rekonsiliasi Ceisa.',
                'catatan' => [
                    'Baris hanya tersimpan kalau dicentang dan keterangannya diisi.',
                    'Tanggal di halaman Add Data adalah tanggal aju, bukan tanggal daftar.',
                    'Dokumen yang sudah punya keterangan tidak muncul lagi di Add Data. Ubah lewat tombol edit di daftar.',
                    'Data yang di-cancel tidak dipakai di Rekonsiliasi Ceisa.',
                ],
            ],
        ];
    }

    private function menuInvoice()
    {
        return [
            [
                'id' => 'invoice-local',
                'warna' => '#059669',
                'latar' => '#ecfdf5',
                'nama' => 'Invoice Local',
                'icon' => 'fa-solid fa-file-invoice',
                'route' => 'invoice-exim-local',
                'fungsi' => 'Membuat invoice penjualan lokal dari surat jalan (SJ) atau WS.',
                'sumber' => [
                    ['SJ garment (NAG)', 'BPPB yang sudah dikonfirmasi', ['bppb', 'so_det', 'so', 'act_costing']],
                    ['SJ knitting (NAK)', 'Database knitting', ['official_out_h', 'official_out_barcode']],
                    ['Customer dan profit center', 'Master Signalbit', ['mastersupplier', 'master_pc']],
                    ['SJ yang sudah dipakai', 'Invoice EXIM lain', ['tbl_book_invoice', 'tbl_book_invoice_exim_det']],
                ],
                'simpan' => 'Klik Create, isi Invoice Date, Billed To, Shipped To, dan Document Type. Klik Add SJ / WS untuk memilih barang, periksa Summary, lalu klik Save.',
                'tabel_simpan' => ['tbl_book_invoice', 'tbl_book_invoice_exim_det', 'tbl_book_invoice_exim_so', 'tbl_book_invoice_exim_pot'],
                'dipakai' => 'Create Invoice di aplikasi AR.',
                'hitung' => [
                    'Total Without Tax = Total – Discount – Down Payment – Return.',
                    'Grand Total = Total Without Tax + VAT.',
                ],
                'catatan' => [
                    'Nomor invoice dibuat otomatis, contoh 0211/L/NAG/0926. Nomor akhirnya baru pasti setelah disimpan.',
                    'Nomor urut diulang tiap bulan dan dipakai bersama Invoice Export.',
                    'Tanggal SJ di BPPB ikut berubah mengikuti Invoice Date. Tanggal aslinya tetap tersimpan.',
                    'Invoice hanya bisa diedit atau dibatalkan selama berstatus DRAFT.',
                    'Kalau invoice dibatalkan, SJ-nya bisa dipilih lagi, tetapi tanggal SJ tidak kembali ke tanggal asli.',
                    'WS dipakai kalau SJ belum terbit, dan hanya tersedia untuk NAG.',
                ],
            ],
            [
                'id' => 'invoice-export',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'Invoice Export',
                'icon' => 'fa-solid fa-file-export',
                'route' => 'invoice-exim-export',
                'fungsi' => 'Membuat invoice ekspor dengan dua versi harga: CM untuk tagihan dan FOB untuk Bea Cukai.',
                'sumber' => [
                    ['SJ garment (NAG)', 'BPPB yang sudah dikonfirmasi', ['bppb', 'so_det', 'so', 'act_costing']],
                    ['SJ knitting (NAK)', 'Database knitting', ['official_out_h', 'official_out_barcode']],
                    ['Seller dan shipper', 'Master Signalbit', ['mastersupplier']],
                    ['SJ yang sudah dipakai', 'Invoice EXIM lain', ['tbl_book_invoice', 'tbl_book_invoice_exim_det']],
                ],
                'simpan' => 'Klik Create, isi Invoice Date, Document Type, Seller, Purchaser, dan Receiver. Isi minimal satu baris Shipment Details, pilih SJ atau WS, lengkapi Invoice Summary, lalu klik Save.',
                'tabel_simpan' => ['tbl_book_invoice', 'tbl_book_invoice_exim_export_h', 'tbl_book_invoice_exim_export_ship', 'tbl_book_invoice_exim_export_det', 'tbl_book_invoice_exim_det', 'tbl_book_invoice_exim_so', 'tbl_book_invoice_exim_pot'],
                'dipakai' => 'Create Invoice di aplikasi AR.',
                'hitung' => [
                    'Total Without Tax = Total – Discount – Down Payment – Return.',
                    'Grand Total = Total Without Tax + VAT, dihitung untuk CM dan FOB.',
                ],
                'catatan' => [
                    'Total CM di Invoice Summary harus sama dengan total Detail SJ/SO. Kalau berbeda, invoice tidak bisa disimpan.',
                    'SJ dan Invoice Summary boleh dikosongkan dulu untuk memesan nomor, lalu dilengkapi lewat Edit.',
                    'Satu baris Invoice Summary mewakili satu warna dengan satu harga.',
                    'Tanggal SJ di BPPB ikut berubah mengikuti Invoice Date.',
                    'Invoice hanya bisa diedit atau dibatalkan selama berstatus DRAFT.',
                    'Saat mencetak, pilih versinya: CM untuk AR, FOB untuk Bea Cukai.',
                ],
            ],
        ];
    }

    private function menuLaporan()
    {
        return [
            [
                'id' => 'rekonsiliasi-ceisa',
                'warna' => '#dc2626',
                'latar' => '#fef2f2',
                'nama' => 'Rekonsiliasi Ceisa',
                'icon' => 'fa-solid fa-scale-balanced',
                'route' => 'report-rekonsiliasi-ceisa',
                'fungsi' => 'Membandingkan qty, nilai, dan satuan dokumen CEISA dengan data Signalbit.',
                'sumber' => [
                    ['Dokumen dan barang CEISA', 'Data CEISA', ['exim_header', 'exim_barang', 'exim_entitas']],
                    ['Dokumen input manual', 'Data CEISA manual', ['exim_ceisa_manual']],
                    ['Data Signalbit', 'BPB dan BPPB', ['bpb', 'bppb']],
                    ['Penyamaan satuan dan kurs', 'Master Signalbit', ['mapping_satuan_ceisa', 'masterrate']],
                    ['Description Update', 'Update Data Ceisa', ['exim_update_keterangan']],
                ],
                'simpan' => 'Pilih Jenis Dok, Status, dan rentang tanggal daftar, lalu klik Search. Klik Export untuk mengunduh Excel.',
                'hitung' => [
                    'Diff Qty = Qty Ceisa – Qty SB.',
                    'Diff Total = Total IDR – Total SB IDR.',
                ],
                'catatan' => [
                    'Issue List berisi SESUAI kalau qty, total, dan satuan sama.',
                    'SELISIH PEMBULATAN berarti selisihnya kecil: qty di bawah 1 atau total di bawah Rp1.000.',
                    'TIDAK ADA DI SIGNALBIT berarti dokumennya belum ditemukan di BPB atau BPPB. Periksa nomor daftar dan nomor aju di Signalbit.',
                    'BC 2.7 dipisah menjadi IN dan OUT.',
                ],
            ],
            [
                'id' => 'ceisa-detail',
                'warna' => '#0891b2',
                'latar' => '#ecfeff',
                'nama' => 'Ceisa Detail',
                'icon' => 'fa-solid fa-list-ul',
                'route' => 'report-ceisa-detail',
                'fungsi' => 'Melihat rincian barang di setiap dokumen CEISA.',
                'sumber' => [
                    ['Dokumen dan barang', 'Data CEISA', ['exim_header', 'exim_barang']],
                    ['Supplier', 'Data CEISA', ['exim_entitas']],
                    ['Dokumen input manual', 'Data CEISA manual', ['exim_ceisa_manual', 'mastersupplier']],
                    ['Kurs dokumen manual', 'Kurs pajak', ['masterrate']],
                ],
                'simpan' => 'Pilih Jenis Dok dan rentang tanggal daftar, lalu klik Search. Klik Export untuk mengunduh Excel.',
                'hitung' => [
                    'Price = Total ÷ Qty.',
                ],
                'catatan' => [
                    'Sumber nilai barang mengikuti jenis dokumen: harga penyerahan untuk BC 2.5, 4.0, dan 4.1; CIF untuk BC 2.3, 2.6.1, 2.6.2, dan 2.7; FOB untuk BC 3.0 dan 3.3.',
                    'BC 2.7 dan BC 3.0 dengan tanggal daftar sebelum 15 November 2026 masih memakai rumus lama.',
                    'Data di sini hanya dari CEISA, tidak dibandingkan dengan Signalbit.',
                ],
            ],
            [
                'id' => 'data-bc-signalbit',
                'warna' => '#4f46e5',
                'latar' => '#eef2ff',
                'nama' => 'Data BC Signalbit',
                'icon' => 'fa-solid fa-table-list',
                'route' => 'report-signalbit-bc',
                'fungsi' => 'Melihat barang di BPB dan BPPB yang sudah punya nomor daftar BC.',
                'sumber' => [
                    ['Pemasukan', 'BPB Signalbit', ['bpb']],
                    ['Pengeluaran', 'BPPB Signalbit', ['bppb']],
                    ['Nama barang', 'Master Signalbit', ['masteritem', 'masterstyle']],
                    ['Kurs', 'Kurs pajak', ['masterrate']],
                ],
                'simpan' => 'Pilih rentang tanggal daftar, lalu klik Search. Klik Export untuk mengunduh Excel.',
                'hitung' => [
                    'Total = Qty × Price.',
                    'Nilai IDR = Total × Rate.',
                ],
                'catatan' => [
                    'Transaksi INHOUSE dan yang belum punya nomor daftar tidak ditampilkan.',
                    'Qty, satuan, dan harga memakai data BC. Kalau kosong, dipakai data transaksinya.',
                    'Rate memakai kurs yang tersimpan di transaksi. Kalau kosong, dipakai kurs pajak pada tanggal aju, atau paling lama 7 hari sebelumnya.',
                ],
            ],
            [
                'id' => 'dashboard-bc-v2',
                'warna' => '#db2777',
                'latar' => '#fdf2f8',
                'nama' => 'Dashboard BC v2',
                'icon' => 'fa-solid fa-chart-line',
                'route' => 'dashboard-report-bc-v2',
                'fungsi' => 'Melihat ringkasan pemasukan, pengeluaran, dan mutasi barang kawasan berikat.',
                'sumber' => [
                    ['Pemasukan', 'Rekap Pemasukan Report BC', ['bpb', 'fg_stok_bpb']],
                    ['Pengeluaran', 'Rekap Pengeluaran Report BC', ['bppb', 'fg_stok_bppb']],
                    ['Mutasi barang', 'Report Mutasi di Report BC', ['bpb', 'bppb', 'whs_inmaterial_fabric', 'whs_bppb_h']],
                    ['Nama barang dan order', 'Master dan data order', ['masteritem', 'masterstyle', 'act_costing', 'so', 'so_det']],
                    ['Kurs', 'Kurs pajak', ['masterrate']],
                ],
                'simpan' => 'Pilih periode bulan, lalu klik Terapkan. Buka tab yang dibutuhkan, dan klik Export Excel untuk mengunduhnya.',
                'hitung' => [
                    'Saldo Akhir = Saldo Awal + Pemasukan – Pengeluaran, ditambah atau dikurangi Penyesuaian.',
                ],
                'catatan' => [
                    'Periode dihitung per bulan penuh, paling banyak 12 bulan.',
                    'Transaksi INHOUSE tidak dihitung di kartu ringkasan dan grafik.',
                    'Data disimpan sementara selama 10 menit, jadi transaksi baru bisa belum terlihat. Klik Terapkan lagi dengan periode yang sama untuk memuat data terbaru.',
                ],
            ],
        ];
    }
}
