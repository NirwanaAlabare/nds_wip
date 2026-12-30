<?php

namespace App\Http\Controllers\Purchasing;

use App\Http\Controllers\Controller;
use PDF;

class PanduanPurchasingController extends Controller
{
    public function index()
    {
        return view('panduan.index', ['page' => '', 'brandRoute' => 'all-tools', 'containerFluid' => true, 'nama' => 'Purchasing', 'groups' => $this->groups()]);
    }

    public function exportPdf()
    {
        $pdf = PDF::loadView('panduan.pdf', ['nama' => 'Purchasing', 'groups' => $this->groups()])->setPaper('a4', 'portrait');

        return $pdf->download('panduan-purchasing.pdf');
    }

    /**
     * Isi panduan per menu navbar purchasing. Tampilannya memakai view panduan bersama (views/panduan),
     * susunan datanya dijelaskan di PanduanSewingController::groups()
     */
    private function groups()
    {
        return [
            ['id' => 'proses', 'nama' => 'Proses', 'menus' => $this->menuProses()],
            ['id' => 'laporan', 'nama' => 'Laporan', 'menus' => $this->menuLaporan()],
            ['id' => 'general-request', 'nama' => 'General Request', 'menus' => $this->menuGeneralRequest()],
        ];
    }

    private function menuProses()
    {
        return [
            [
                'id' => 'purchase-order',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'Purchase Order',
                'icon' => 'fa-solid fa-cart-shopping',
                'route' => 'purchasing',
                'fungsi' => 'Membuat PO ke supplier untuk material atau proses manufacturing, berdasarkan kebutuhan di BOM dan Sales Order.',
                'sumber' => [
                    ['Daftar Draft dan PO', 'PO sesuai tahun dan supplier. Draft berisi PO yang belum di-approve atau dibatalkan, PO berisi yang sudah di-approve', ['po_header']],
                    ['Pilihan Style', 'Style yang sudah punya Sales Order dari BOM marketing, 500 terbaru', ['so', 'bom_marketing', 'act_costing_new']],
                    ['Pilihan Item dan Qty BOM', 'Item di BOM style tersebut, dicocokkan dengan color, size, dan set di Sales Order terakhirnya', ['bom_marketing_detail', 'so_det', 'masteritem']],
                    ['Price Costing', 'Harga item di costing style tersebut', ['act_costing_detail_new']],
                    ['Supplier, Terms, Tax, dan Unit', 'Data master', ['mastersupplier', 'masterpterms', 'masterdayterms', 'mtax', 'masterpilihan']],
                    ['Kategori biaya tambahan', 'Master kategori yang masih aktif', ['po_master_pilihan']],
                ],
                'simpan' => 'Klik tombol tambah, isi data PO, lalu pilih item per style. Lengkapi Qty PR, konversi unit, dan harga. Tambahkan biaya lain jika ada, kemudian simpan. PO baru berstatus Draft.',
                'tabel_simpan' => ['po_header', 'po_item', 'po_item_draft', 'po_add_biaya', 'po_add_biaya_temp'],
                'dipakai' => 'Approval PO, laporan Purchasing, dan penerimaan barang di gudang.',
                'hitung' => [
                    'Qty BOM = Qty Sales Order × Cons, belum termasuk allowance.',
                    'Qty Need = Qty BOM – Stok Item. Stok Item diisi manual.',
                    'Qty PR (Conv) = Qty PR × Convert. Jika Convert 0, qty dan unit tidak berubah.',
                    'Price Costing Conv = Price Costing ÷ Cons × Convert.',
                    'PPN biaya tambahan = 11% dari nilai biaya.',
                ],
                'catatan' => [
                    'Pilih Jenis Item (Material atau Manufacturing) dulu sebelum memilih style.',
                    'Item dengan Qty PR 0 tidak ikut disimpan.',
                    'Nomor PO mengikuti kode buyer. Jika itemnya dari beberapa buyer, nomornya diawali C/.',
                    'PO yang sudah di-approve hanya bisa diubah ETD dan ETA-nya. PO yang dibatalkan bisa dikembalikan ke Draft lewat tombol Restore.',
                    'Jumlah Draft tidak menghitung PO yang dibatalkan, jadi bisa lebih kecil dari isi tabel.',
                ],
            ],
            [
                'id' => 'approval-po',
                'warna' => '#059669',
                'latar' => '#ecfdf5',
                'nama' => 'Approval PO',
                'icon' => 'fa-solid fa-circle-check',
                'route' => 'approval-purchase-order',
                'fungsi' => 'Menyetujui PO Draft supaya resmi menjadi PO.',
                'sumber' => [
                    ['Daftar PO', 'PO yang masih menunggu approval, sesuai tahun dan supplier', ['po_header']],
                    ['Detail item', 'Item, qty, dan harga di PO tersebut', ['po_item', 'masteritem']],
                    ['Biaya tambahan', 'Biaya lain yang diisi saat membuat PO', ['po_add_biaya', 'po_master_pilihan']],
                    ['Supplier dan P Terms', 'Data master', ['mastersupplier', 'masterpterms']],
                ],
                'simpan' => 'Pilih tahun dan supplier, lalu periksa isinya lewat tombol View, Print, atau Export Excel. Setelah sesuai, klik Approve.',
                'tabel_simpan' => ['po_header'],
                'dipakai' => 'PO yang di-approve pindah ke daftar PO dan masuk ke History Pembelian.',
                'catatan' => [
                    'Approve tidak bisa dibatalkan dari aplikasi ini, jadi periksa qty dan harga dulu.',
                    'Tidak ada tombol tolak. PO yang salah bisa diubah atau dibatalkan di menu Purchase Order selama masih Draft.',
                    'Nama yang menyetujui dan tanggalnya ikut tercatat.',
                ],
            ],
            [
                'id' => 'booking-stock',
                'warna' => '#7c3aed',
                'latar' => '#f5f3ff',
                'nama' => 'Booking Stock',
                'icon' => 'fa-solid fa-box-archive',
                'route' => 'booking-stock',
                'fungsi' => 'Mencatat rencana pemakaian stok fabric atau accessories dari satu WS untuk WS lain.',
                'sumber' => [
                    ['Daftar booking', 'Booking yang dibuat di menu ini, sesuai tanggal, status, dan jenis', ['booking_stock', 'booking_stock_detail']],
                    ['Pilihan barang dan Qty', 'Data stok yang nama barangnya cocok dengan jenis yang dipilih', ['data_stock_fabric']],
                    ['WS Asal', 'WS yang ada di data stok', ['data_stock_fabric']],
                    ['WS Tujuan', 'Semua WS', ['act_costing']],
                    ['Satuan', 'Master pilihan satuan', ['masterpilihan']],
                ],
                'simpan' => 'Klik tombol tambah, pilih jenis dan barang, isi qty serta WS tujuan, lalu klik Add. Ulangi untuk barang lain, kemudian Simpan.',
                'tabel_simpan' => ['booking_stock', 'booking_stock_detail'],
                'hitung' => [
                    'Qty terisi otomatis dari jumlah saldo awal barang tersebut (semua WS), dan masih bisa diubah.',
                ],
                'catatan' => [
                    'Booking hanya catatan. Stok tidak berkurang, dan qty yang melebihi stok tidak ditolak.',
                    'Status booking baru adalah Draft. Belum ada tombol approve atau cancel di menu ini.',
                    'WS Asal terisi otomatis dengan salah satu WS saja, jadi periksa lagi sebelum Add.',
                    'Booking tidak bisa diubah setelah disimpan. Hapus itemnya, lalu buat booking baru.',
                ],
            ],
        ];
    }

    private function menuLaporan()
    {
        return [
            [
                'id' => 'list-item-po',
                'warna' => '#c2410c',
                'latar' => '#fff7ed',
                'nama' => 'List Item Purchase Order',
                'icon' => 'fa-solid fa-list-ul',
                'route' => 'item-report-purchasing',
                'fungsi' => 'Daftar semua item di PO beserta qty, konversi unit, harga, dan totalnya.',
                'sumber' => [
                    ['Tanggal, No PO, dan Jenis', 'Data PO sesuai rentang tanggal PO', ['po_header']],
                    ['Qty, Unit, Convert, dan Price', 'Item yang diisi saat membuat PO', ['po_item']],
                    ['Item Description', 'Master item', ['masteritem']],
                    ['Supplier', 'Master supplier', ['mastersupplier']],
                ],
                'simpan' => 'Atur Dari Tanggal dan Sampai Tanggal, lalu tampilkan datanya. Hasilnya bisa di-export ke Excel.',
                'hitung' => [
                    'Total Price = Qty × Price, memakai qty setelah konversi.',
                ],
                'catatan' => [
                    'Tanggal awalnya hanya hari ini, jadi ubah dulu rentangnya jika data kosong.',
                    'PO yang masih Draft dan yang dibatalkan ikut tampil, tanpa kolom status.',
                    'Mata uang tidak ditampilkan. Total Price belum dikalikan kurs dan belum termasuk pajak atau biaya tambahan.',
                ],
            ],
            [
                'id' => 'history-pembelian',
                'warna' => '#0891b2',
                'latar' => '#ecfeff',
                'nama' => 'History Pembelian',
                'icon' => 'fa-solid fa-clock-rotate-left',
                'route' => 'history-item-purchasing',
                'fungsi' => 'Melihat riwayat pembelian satu item: kapan dibeli, dari supplier mana, dan berapa harganya.',
                'sumber' => [
                    ['Pilihan item', 'Master item yang masih aktif. Bisa dicari lewat ID, kode, nama, color, size, atau keterangan', ['masteritem']],
                    ['Riwayat PO', 'PO yang sudah di-approve dan itemnya tidak dibatalkan', ['po_header', 'po_item']],
                    ['Jenis', 'Kategori item. Jika belum ada kategori, dipakai kelas material', ['mapping_category', 'masteritem']],
                    ['Supplier', 'Master supplier', ['mastersupplier']],
                ],
                'simpan' => 'Ketik minimal 2 huruf di Cari Item, lalu pilih itemnya. Hasilnya bisa di-export ke Excel.',
                'hitung' => [
                    'Qty dijumlahkan jika No PO, item, unit, dan harganya sama.',
                    'Total Price = Qty × Price.',
                ],
                'catatan' => [
                    'Tidak ada filter tanggal. Semua riwayat ditampilkan, terbaru di atas.',
                    'PO yang masih Draft tidak ikut tampil.',
                    'Mata uang tidak ditampilkan, jadi cek PO-nya sebelum membandingkan harga.',
                ],
            ],
        ];
    }

    private function menuGeneralRequest()
    {
        return [
            [
                'id' => 'input-request',
                'warna' => '#4f46e5',
                'latar' => '#eef2ff',
                'nama' => 'Input Request',
                'icon' => 'fa-solid fa-clipboard-list',
                'route' => 'general-request',
                'fungsi' => 'Mengajukan permintaan barang umum per departemen, lalu memantau status persetujuannya.',
                'sumber' => [
                    ['Daftar request', 'Request departemen Anda, atau yang approver-nya Anda, sesuai tanggal request', ['general_requests', 'general_request_items']],
                    ['Pilihan departemen', 'Departemen yang didaftarkan untuk user Anda', ['user_access_general_requests', 'master_departments']],
                    ['Nama departemen dan sub dept', 'Data HRIS yang masih aktif', ['department_all (HRIS)']],
                    ['Katalog barang', 'Master barang umum beserta satuan dan fotonya', ['master_item_generals', 'master_general_subgroups', 'master_units']],
                    ['Mata uang', 'Master mata uang', ['master_currencies']],
                    ['Approver', 'Semua user aktif', ['users']],
                ],
                'simpan' => 'Klik Buat Request, pilih departemen dan approver, lalu tambahkan barang beserta sub dept, qty, dan tanggal dibutuhkan. Simpan sebagai Draft atau langsung ajukan.',
                'tabel_simpan' => ['general_requests', 'general_request_items'],
                'dipakai' => 'Approval Request.',
                'hitung' => [
                    'Subtotal di Export Excel = Qty × Harga. Kosong jika harga tidak diisi.',
                    'Barang, tanggal dibutuhkan, dan sub dept yang sama digabung, qty-nya dijumlahkan.',
                ],
                'catatan' => [
                    'Approver 1 wajib saat mengajukan, Approver 2 boleh kosong.',
                    'Hanya Draft yang bisa diubah, dan departemennya tidak bisa diganti. Request yang masih menunggu approval hanya bisa dibatalkan. Keduanya hanya oleh pembuatnya.',
                    'Jika departemen tidak muncul atau belum punya alias, minta admin mengaturnya di Role Access dan Role Department.',
                    'Request belum terhubung ke PO dan penerimaan barang, jadi status terakhirnya Proses PO.',
                ],
            ],
            [
                'id' => 'approval-request',
                'warna' => '#db2777',
                'latar' => '#fdf2f8',
                'nama' => 'Approval Request',
                'icon' => 'fa-solid fa-user-check',
                'route' => 'general-request-approval',
                'fungsi' => 'Menyetujui atau menolak General Request yang memilih Anda sebagai approver.',
                'sumber' => [
                    ['Tab Menunggu Saya', 'Semua request yang menunggu keputusan Anda, tanpa melihat rentang tanggal', ['general_requests']],
                    ['Tab lainnya', 'Request yang sudah disetujui, ditolak, atau dibatalkan pemohon, sesuai tanggal request', ['general_requests']],
                    ['Detail barang', 'Barang, sub dept, qty, dan harga yang diminta', ['general_request_items', 'master_item_generals', 'department_all (HRIS)']],
                ],
                'simpan' => 'Buka request di tab Menunggu Saya, periksa barangnya, lalu klik Approve atau Reject. Beberapa request bisa dicentang untuk di-approve sekaligus.',
                'tabel_simpan' => ['general_requests'],
                'dipakai' => 'Status request yang dilihat pemohon di Input Request.',
                'catatan' => [
                    'Jika ada dua approver, status baru menjadi Proses PO setelah keduanya menyetujui.',
                    'Satu approver saja menolak, request langsung berstatus Ditolak. Alasannya tidak dicatat.',
                    'Reject hanya bisa satu per satu. Approve sekaligus maksimal 200 request.',
                    'Menu ini bisa dibuka semua user yang login, tidak harus bagian Purchasing.',
                ],
            ],
        ];
    }
}
