<?php

namespace App\Http\Controllers;

use PDF;

class PanduanFinishGoodController extends Controller
{
    public function index()
    {
        return view('panduan.index', ['page' => '', 'brandRoute' => 'all-tools', 'containerFluid' => true, 'nama' => 'Finish Good', 'groups' => $this->groups()]);
    }

    public function exportPdf()
    {
        $pdf = PDF::loadView('panduan.pdf', ['nama' => 'Finish Good', 'groups' => $this->groups()])->setPaper('a4', 'portrait');

        return $pdf->download('panduan-finish-good.pdf');
    }

    /**
     * Isi panduan per menu navbar Finish Good. Tampilannya memakai view panduan bersama (views/panduan),
     * susunan datanya dijelaskan di PanduanSewingController::groups()
     */
    private function groups()
    {
        return [
            ['id' => 'master', 'nama' => 'Master', 'menus' => $this->menuMaster()],
            ['id' => 'penerimaan', 'nama' => 'Penerimaan', 'menus' => $this->menuPenerimaan()],
            ['id' => 'pengeluaran', 'nama' => 'Pengeluaran', 'menus' => $this->menuPengeluaran()],
        ];
    }

    private function menuMaster()
    {
        return [
            [
                'id' => 'finish-good-master-lokasi',
                'warna' => '#7c3aed',
                'latar' => '#f5f3ff',
                'nama' => 'Master Lokasi',
                'icon' => 'fa-solid fa-map-marker',
                'route' => 'finish_good_master_lokasi',
                'fungsi' => 'Mengatur daftar lokasi penyimpanan karton di gudang finish good.',
                'sumber' => [
                    ['Daftar lokasi', 'Diisi di menu ini', ['fg_fg_master_lok']],
                    ['Lokasi yang sudah terpakai', 'Penerimaan karton finish good', ['fg_fg_in']],
                ],
                'simpan' => 'Klik Baru, isi Kode Lokasi, Lokasi, dan Keterangan, lalu klik Simpan. Untuk memperbaiki, klik tombol edit di kolom Act.',
                'tabel_simpan' => ['fg_fg_master_lok'],
                'dipakai' => 'Alokasi Karton.',
                'catatan' => [
                    'Isian otomatis diubah menjadi huruf besar.',
                    'Kode Lokasi yang sudah berisi karton tidak bisa diubah. Lokasi dan Keterangan tetap bisa.',
                    'Pastikan kodenya belum ada, karena sistem tidak menolak kode yang sama.',
                    'Tidak ada tombol hapus di menu ini.',
                ],
            ],
        ];
    }

    private function menuPenerimaan()
    {
        return [
            [
                'id' => 'pemasukan-barang-jadi-so',
                'warna' => '#059669',
                'latar' => '#ecfdf5',
                'nama' => 'Penerimaan Finish Good',
                'icon' => 'fa-solid fa-arrow-circle-left',
                'route' => 'pemasukan_barang_jadi_so',
                'fungsi' => 'Mencatat barang jadi yang masuk ke gudang finish good dan membuat nomor BPB.',
                'sumber' => [
                    ['Supplier, jenis pemasukan, jenis dokumen', 'Master Signalbit', ['mastersupplier', 'mastertransaksi', 'masterpilihan']],
                    ['Barang dari NAG', 'Menu Packing List dan Packing Out', ['packing_master_packing_list', 'packing_packing_out_scan']],
                    ['Barang dari supplier lain', 'PO dan data order Signalbit', ['po_header', 'po_item', 'so', 'so_det', 'act_costing']],
                    ['Yang sudah masuk dan diretur', 'BPB dan BPPB finish good', ['bpb', 'bppb', 'fg_fg_out']],
                ],
                'simpan' => 'Klik Tambah, pilih Supplier, Jenis Pemasukan, dan Jenis Dokumen. Pilih PO atau WS, isi Invoice, No. Reff, dan Grade, lalu isi Qty BPB dan klik Simpan.',
                'tabel_simpan' => ['bpb'],
                'dipakai' => 'Stok di Pengeluaran Finish Good dan Report Mutasi Packing (WIP).',
                'hitung' => [
                    'Sudah Masuk (NAG) = Qty BPB – Qty retur ke produksi.',
                    'Sisa Bisa Masuk (NAG) = Sudah Discan – Sudah Masuk.',
                ],
                'catatan' => [
                    'Untuk supplier NAG, barang harus sudah discan di Packing Out. Qty BPB tidak boleh melebihi Sisa Bisa Masuk.',
                    'Untuk supplier lain, kolom Bal hanya info dan Qty BPB tidak dibatasi. Periksa lagi angkanya sebelum menyimpan.',
                    'Nomor BPB dibuat otomatis dan tanggalnya selalu hari ini.',
                    'Mengganti Supplier, PO, atau WS bisa mengosongkan qty yang sudah diisi.',
                    'Bukti BPB bisa dicetak lewat tombol PDF di kolom Aksi, kecuali yang Cancelled.',
                    'Penjelasan rinci ada di tombol Panduan di halaman Tambah.',
                ],
            ],
            [
                'id' => 'finish-good-alokasi-karton',
                'warna' => '#c2410c',
                'latar' => '#fff7ed',
                'nama' => 'Alokasi Karton',
                'icon' => 'fa-solid fa-boxes-packing',
                'route' => 'finish_good_alokasi_karton',
                'fungsi' => 'Memindahkan karton ke lokasi penyimpanan dan melihat isi tiap lokasi.',
                'sumber' => [
                    ['Daftar lokasi', 'Master Lokasi', ['fg_fg_master_lok']],
                    ['Karton yang tersimpan', 'Penerimaan karton finish good', ['fg_fg_in']],
                    ['Karton yang sudah keluar', 'Pengeluaran karton finish good', ['fg_fg_out']],
                    ['WS, buyer, color, size, tgl shipment', 'Data order dan Master SO PPIC', ['master_sb_ws', 'ppic_master_so']],
                ],
                'simpan' => 'Klik tombol tambah di baris lokasi tujuan. Pilih PO dan No. Carton, klik Tambah, ulangi untuk karton lain, lalu klik Simpan.',
                'tabel_simpan' => ['fg_fg_in'],
                'dipakai' => 'Kolom Lokasi di Mutasi Packing List.',
                'hitung' => [
                    'Total Carton = jumlah karton di lokasi itu yang belum keluar.',
                ],
                'catatan' => [
                    'Karton belum pindah sebelum klik Simpan.',
                    'Pilihan karton hanya yang berada di lokasi lain. Lokasi sekarang tertulis di sebelah nomor kartonnya.',
                    'Menu Penerimaan Finish Good mencatat qty tanpa nomor karton, jadi penerimaan dari sana tidak muncul di sini.',
                ],
            ],
        ];
    }

    private function menuPengeluaran()
    {
        return [
            [
                'id' => 'pengeluaran-barang-jadi-so',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'Pengeluaran Finish Good',
                'icon' => 'fa-solid fa-arrow-circle-right',
                'route' => 'pengeluaran_barang_jadi_so',
                'fungsi' => 'Mencatat barang jadi yang keluar dari gudang finish good, termasuk retur ke produksi, dan membuat nomor BPPB.',
                'sumber' => [
                    ['Buyer, tujuan, jenis pengeluaran, dokumen', 'Master Signalbit', ['mastersupplier', 'master_agent', 'mastertransaksi', 'masterpilihan']],
                    ['PO dan qty PO', 'Master SO PPIC', ['ppic_master_so']],
                    ['WS, style, color, size', 'Data order', ['master_sb_ws', 'so', 'so_det', 'act_costing']],
                    ['Stok masuk', 'Penerimaan Finish Good', ['bpb']],
                    ['Yang sudah keluar dan diretur', 'Pengeluaran sebelumnya', ['bppb', 'fg_fg_out']],
                    ['Carton untuk retur', 'Menu Packing List dan Packing Out', ['packing_master_packing_list', 'packing_packing_out_scan']],
                ],
                'simpan' => 'Klik Tambah, pilih Jenis Pengeluaran, Type Document, Buyer, dan Sent To. Pilih PO atau WS, isi Invoice dan Grade, lalu isi Qty BPPB dan klik Simpan.',
                'tabel_simpan' => ['bppb', 'fg_fg_out'],
                'dipakai' => 'Sisa di Penerimaan Finish Good dan stok pengeluaran berikutnya.',
                'hitung' => [
                    'Stok Grade = Masuk – Sudah Keluar – Retur, dihitung per grade.',
                ],
                'catatan' => [
                    'Qty BPPB tidak boleh melebihi Stok Grade.',
                    'Pilihan PO hanya untuk Penjualan Lokal, Penjualan Ekspor, dan Retur ke Produksi. Jenis lain memakai WS.',
                    'Stok per PO dan stok per WS dihitung terpisah.',
                    'Size yang sama untuk dua PO harus disimpan terpisah per PO.',
                    'Retur ke Produksi memakai carton utuh. Scan carton itu dihapus dari Packing Out supaya bisa discan ulang.',
                    'Tanggal BPPB bisa diganti, tetapi tidak bisa ke periode yang sudah closing.',
                    'Pengeluaran ke pihak luar baru bisa dicetak PDF setelah dikonfirmasi.',
                    'Penjelasan rinci ada di tombol Panduan di halaman Tambah.',
                ],
            ],
        ];
    }
}
