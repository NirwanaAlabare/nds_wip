<?php

namespace App\Http\Controllers;

use PDF;

class PanduanMarketingController extends Controller
{
    public function index()
    {
        return view('panduan.index', ['page' => '', 'brandRoute' => 'all-tools', 'containerFluid' => true, 'nama' => 'Marketing', 'groups' => $this->groups()]);
    }

    public function exportPdf()
    {
        $pdf = PDF::loadView('panduan.pdf', ['nama' => 'Marketing', 'groups' => $this->groups()])->setPaper('a4', 'portrait');

        return $pdf->download('panduan-marketing.pdf');
    }

    /**
     * Isi panduan per menu navbar marketing. Tampilannya memakai view panduan bersama (views/panduan),
     * susunan datanya dijelaskan di PanduanSewingController::groups()
     */
    private function groups()
    {
        return [
            ['id' => 'master', 'nama' => 'Master', 'menus' => $this->menuMaster()],
            ['id' => 'approval', 'nama' => 'Approval', 'menus' => $this->menuApproval()],
            ['id' => 'document-handover', 'nama' => 'Document Handover', 'menus' => $this->menuDocumentHandover()],
            ['id' => 'laporan', 'nama' => 'Laporan', 'menus' => $this->menuLaporan()],
        ];
    }

    private function menuMaster()
    {
        return [
            [
                'id' => 'costing',
                'warna' => '#059669',
                'latar' => '#ecfdf5',
                'nama' => 'Costing',
                'icon' => 'fa-solid fa-dollar-sign',
                'route' => 'master-costing',
                'fungsi' => 'Menghitung perkiraan biaya satu style: fabric, accessories, manufacturing, dan biaya lain. Costing menjadi dasar BOM dan Sales Order.',
                'sumber' => [
                    ['Daftar costing', 'Costing yang dibuat di menu ini, sesuai rentang tanggal dibuat', ['act_costing_new']],
                    ['Buyer dan Supplier', 'Master supplier. Pilihan buyer hanya yang bertipe customer', ['mastersupplier']],
                    ['Product Group dan Product Item', 'Master product', ['masterproduct']],
                    ['Item Fabric dan Accessories', 'Master item contents yang masih aktif', ['mastergroup', 'mastersubgroup', 'mastertype2', 'mastercontents']],
                    ['Item Manufacturing dan Other Cost', 'Master proses dan master biaya lain', ['mastercf', 'masterothers']],
                    ['Pilihan lainnya', 'Currency, unit, status, ship mode, destination, season, marketing order, dan set', ['masterpilihan', 'mastershipmode', 'master_destination', 'masterseason', 'master_mkt_order', 'master_set']],
                ],
                'simpan' => 'Klik Create Costing, isi data header, lalu simpan. Setelah itu tambahkan item biayanya di halaman edit. Tombol Copy menyalin header dan semua item ke nomor costing baru.',
                'tabel_simpan' => ['act_costing_new', 'act_costing_detail_new'],
                'dipakai' => 'Approval Costing, lalu BOM dan Sales Order.',
                'hitung' => [
                    'Value per item = Price × Cons × (1 + Allowance %).',
                    'Qty BOM = Qty Order × Cons × (1 + Allowance %), dibulatkan ke atas.',
                    'Total Value = Qty BOM × Price dalam IDR.',
                    'G&A = (Material + Manufacturing + Other Cost) × persen G&A.',
                    'Grand Total = Material + Manufacturing + Other Cost + G&A.',
                    'Harga dengan VAT = Grand Total × (1 + VAT %). Shipment export selalu 0%.',
                    'Harga dengan profit = harga dengan VAT × 1,06.',
                ],
                'catatan' => [
                    'Costing harus di-approve dulu di menu Approval sebelum bisa dipilih saat membuat BOM.',
                    'Costing yang sudah di-approve masih bisa diubah. Jika sudah punya Sales Order, perubahannya langsung ikut ke SO tersebut.',
                    'Biaya lain yang wajib otomatis ditambahkan saat costing dibuat, termasuk Overhead dengan allowance 6%.',
                    'Memilih shipment local mengisi VAT 11%, pilihan lain mengisi 0%.',
                ],
            ],
            [
                'id' => 'bom',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'Bill of Material (BOM)',
                'icon' => 'fa-solid fa-receipt',
                'route' => 'master-bom',
                'fungsi' => 'Menentukan material dan proses yang dipakai satu style, lengkap dengan pemakaian (cons) per color dan size.',
                'sumber' => [
                    ['Daftar BOM', 'BOM yang tidak dibatalkan. Jika Style diisi, rentang tanggal diabaikan', ['bom_marketing']],
                    ['Pilihan No Costing', 'Costing yang sudah di-approve dan belum dipakai BOM lain', ['act_costing_new']],
                    ['Item Contents', 'Item yang sudah diisi di costing tersebut', ['act_costing_detail_new']],
                    ['Pilihan item', 'Master item yang sesuai dengan contents yang dipilih', ['masteritem', 'masterdesc']],
                    ['Color, Size, dan Shell', 'Master color, master size, dan master panel', ['master_colors_gmt', 'master_size_new', 'masterpanel']],
                    ['WS', 'Sales Order yang memakai BOM ini', ['so', 'act_costing']],
                ],
                'simpan' => 'Klik tombol tambah, pilih No Costing, color, dan size, lalu simpan. Setelah itu isi itemnya di halaman edit sesuai Rule BOM. Color atau size yang belum ada bisa ditambah dari halaman yang sama.',
                'tabel_simpan' => ['bom_marketing', 'bom_marketing_detail', 'bom_marketing_others'],
                'dipakai' => 'Approval BOM, lalu Sales Order. Material dari BOM ikut masuk ke JO dan dipakai Purchasing serta produksi.',
                'hitung' => [
                    'Total Cons = jumlah cons semua item yang tidak dihapus.',
                ],
                'catatan' => [
                    'Satu costing hanya untuk satu BOM, dan satu BOM hanya untuk satu kali pembuatan Sales Order.',
                    'BOM harus di-approve dulu sebelum bisa dipilih di Sales Order.',
                    'Baris dengan cons 0 tidak disimpan. Baris tanpa item tersimpan di BOM, tetapi tidak ikut masuk ke material SO.',
                    'Perubahan item langsung ikut ke SO yang memakai BOM ini.',
                    'Item fabric yang sudah dipakai marker tidak bisa diubah atau dihapus.',
                    'Mengganti size sebaiknya satu per satu. Jika lebih dari satu sekaligus, size di item BOM dan SO tidak ikut diganti.',
                    'Menghapus BOM juga membatalkan SO-nya. Tombol Delete hilang jika sudah ada PO atau marker.',
                ],
            ],
            [
                'id' => 'sales-order',
                'warna' => '#7c3aed',
                'latar' => '#f5f3ff',
                'nama' => 'Sales Order',
                'icon' => 'fa-solid fa-file-invoice-dollar',
                'route' => 'master-marketing-so',
                'fungsi' => 'Mencatat pesanan buyer per PO, color, dan size. Saat disimpan, nomor SO, WS, dan JO dibuat otomatis.',
                'sumber' => [
                    ['Daftar SO', 'SO yang tidak dibatalkan, sesuai rentang tanggal input', ['so', 'act_costing']],
                    ['Pilihan No Katalog BOM', 'BOM yang sudah di-approve, tidak dibatalkan, dan belum dipakai SO', ['bom_marketing']],
                    ['Buyer, Style, Market, SMV, dan lainnya', 'Terisi otomatis dari costing milik BOM yang dipilih', ['act_costing_new']],
                    ['Qty per color dan size', 'File Excel yang di-upload. Isinya ditampung sementara sampai SO disimpan', ['temp_so_detail']],
                    ['Detail Material', 'Item BOM yang cocok dengan color, size, dan set di SO', ['bom_marketing_detail', 'so_det']],
                ],
                'simpan' => 'Klik Create SO, pilih No Katalog BOM, lengkapi data, lalu upload Excel memakai template yang tersedia. Periksa preview-nya sebelum Simpan.',
                'tabel_simpan' => ['so', 'so_det', 'act_costing', 'act_costing_mat', 'act_costing_mfg', 'act_costing_oth', 'jo', 'jo_det', 'bom_jo_item'],
                'dipakai' => 'Master SO PPIC, Purchasing, marker, dan proses produksi lain yang memakai nomor WS.',
                'hitung' => [
                    'Qty SO = jumlah qty semua color dan size yang tidak dibatalkan.',
                    'Qty BOM di Detail Material = Qty Garment × Cons, belum termasuk allowance.',
                ],
                'catatan' => [
                    'Sistem PO "1 WS 1 PO" membuat satu WS untuk tiap PO di Excel. "1 WS Beberapa PO" menggabungkan semua PO ke satu WS.',
                    'Upload ditolak jika color atau size tidak ada di master atau tidak terdaftar di BOM.',
                    'Jika ada size di BOM yang tidak ada di Excel, muncul peringatan, tetapi SO tetap bisa disimpan.',
                    'Color dan size yang sudah ada di marker tidak bisa dibatalkan. Market yang sudah masuk Master SO PPIC tidak bisa diubah.',
                    'Tombol Sync BOM menyamakan ulang material SO dengan BOM dan costing terbaru.',
                ],
            ],
            [
                'id' => 'katalog-style',
                'warna' => '#db2777',
                'latar' => '#fdf2f8',
                'nama' => 'Katalog Style',
                'icon' => 'fa-solid fa-images',
                'route' => 'master-marketing-catalog',
                'fungsi' => 'Galeri style yang pernah dibuatkan Sales Order: foto, color, size, destination, buyer, material, dan riwayat SO-nya.',
                'sumber' => [
                    ['Style, Color, dan Size', 'Detail Sales Order yang tidak dibatalkan', ['so', 'so_det', 'act_costing']],
                    ['Foto', 'Foto yang di-upload di menu Costing', ['act_costing_new']],
                    ['Buyer', 'Master supplier', ['mastersupplier']],
                    ['Rincian Material (BOM)', 'Material di JO dari semua SO dengan style tersebut', ['bom_jo_item', 'masteritem']],
                    ['Histori Sales Order', 'Semua SO dengan style yang sama, terbaru di atas', ['so', 'so_det']],
                ],
                'simpan' => 'Ketik nama style di kotak pencarian, lalu klik kartunya untuk melihat rincian material dan histori SO.',
                'hitung' => [
                    'Qty di histori = jumlah qty color dan size yang tidak dibatalkan di SO tersebut.',
                ],
                'catatan' => [
                    'Menu ini hanya untuk melihat. Style muncul otomatis setelah Sales Order dibuat.',
                    'Style yang sama bisa muncul lebih dari sekali jika buyer atau fotonya berbeda.',
                    'Foto hanya ada untuk SO yang dibuat dari BOM dan costing di aplikasi ini.',
                    'Destination hanya menampilkan salah satu, walaupun SO-nya punya beberapa tujuan.',
                ],
            ],
        ];
    }

    private function menuApproval()
    {
        return [
            [
                'id' => 'approval-costing-bom',
                'warna' => '#c2410c',
                'latar' => '#fff7ed',
                'nama' => 'Approval Costing & BOM',
                'icon' => 'fa-solid fa-circle-check',
                'route' => 'marketing-approval-center',
                'fungsi' => 'Menyetujui costing dan BOM supaya bisa dipakai ke tahap berikutnya. Costing dan BOM ada di tab yang terpisah.',
                'sumber' => [
                    ['Tab Approval Costing', 'Costing yang belum di-approve, sesuai rentang tanggal dibuat', ['act_costing_new']],
                    ['Tab Approval BOM', 'BOM yang belum di-approve, sesuai rentang tanggal dibuat', ['bom_marketing', 'bom_marketing_detail']],
                    ['Buyer', 'Master supplier', ['mastersupplier']],
                ],
                'simpan' => 'Pilih tab, atur tanggal, lalu klik Filter. Periksa isinya lewat PDF atau Excel (costing) atau tombol Detail (BOM), kemudian klik Approve.',
                'tabel_simpan' => ['act_costing_new', 'bom_marketing'],
                'dipakai' => 'Costing yang di-approve muncul di pilihan BOM. BOM yang di-approve muncul di pilihan Sales Order.',
                'catatan' => [
                    'Tanggal awalnya hanya hari ini. Jika data tidak muncul, mundurkan Tgl Awal ke tanggal costing atau BOM dibuat.',
                    'Approve tidak bisa dibatalkan dan tidak ada tombol tolak di menu ini.',
                    'BOM yang sudah dihapus masih bisa muncul di daftar, dan Total Cons ikut menghitung item yang sudah dihapus.',
                ],
            ],
        ];
    }

    private function menuDocumentHandover()
    {
        return [
            [
                'id' => 'approve-transfer-memo',
                'warna' => '#0891b2',
                'latar' => '#ecfeff',
                'nama' => 'Approve Transfer MEMO',
                'icon' => 'fa-solid fa-check-double',
                'route' => 'approve-transfer-memo',
                'fungsi' => 'Menerima serah terima memo dari Exim ke Marketing (nomor transfer TETM).',
                'sumber' => [
                    ['Daftar transfer', 'Transfer TETM yang statusnya masih POST, sesuai tanggal transfer', ['transfer_memo_exim_h', 'transfer_memo_exim_det']],
                    ['Detail memo', 'Data memo: supplier, buyer, jenis transaksi, dan jenis pengiriman', ['memo_h', 'mastersupplier']],
                ],
                'simpan' => 'Klik Action pada transfer, hilangkan centang memo yang tidak diterima, lalu klik Approve. Tombol Cancel membatalkan seluruh transfer.',
                'tabel_simpan' => ['transfer_memo_exim_h', 'transfer_memo_exim_det', 'memo_h'],
                'dipakai' => 'Memo yang diterima muncul di pilihan memo saat membuat Transfer MEMO.',
                'hitung' => [
                    'Angka di icon lonceng = semua transfer TETM yang masih menunggu, tanpa melihat filter tanggal.',
                ],
                'catatan' => [
                    'Semua memo sudah tercentang saat detail dibuka, jadi periksa dulu sebelum Approve.',
                    'Memo yang tidak dicentang kembali berstatus PENDING dan harus ditransfer ulang.',
                    'Transfer yang sudah di-approve atau di-cancel hilang dari daftar ini.',
                ],
            ],
            [
                'id' => 'transfer-memo',
                'warna' => '#4f46e5',
                'latar' => '#eef2ff',
                'nama' => 'Transfer MEMO',
                'icon' => 'fas fa-paper-plane',
                'route' => 'transfer-memo-to-exim',
                'fungsi' => 'Mencatat serah terima memo dari Marketing kembali ke Exim (nomor transfer TMTE).',
                'sumber' => [
                    ['Daftar transfer', 'Transfer TMTE yang dibuat di menu ini, sesuai tanggal transfer', ['transfer_memo_exim_h', 'transfer_memo_exim_det']],
                    ['Pilihan memo', 'Memo yang sudah diterima lewat Approve Transfer MEMO dan tidak dibatalkan, sesuai tanggal memo', ['memo_h']],
                    ['Supplier dan Buyer', 'Master supplier', ['mastersupplier']],
                ],
                'simpan' => 'Klik tombol tambah, isi keterangan, cari memo menurut supplier dan tanggal, centang memo yang dikirim, lalu Save. Nomor transfer dibuat otomatis.',
                'tabel_simpan' => ['transfer_memo_exim_h', 'transfer_memo_exim_det', 'memo_h'],
                'catatan' => [
                    'Keterangan wajib diisi.',
                    'Pastikan minimal satu memo sudah dicentang. Tanpa memo, nomor transfer tetap tersimpan tetapi tidak muncul di daftar.',
                    'Transfer yang di-cancel mengembalikan memonya ke pilihan, jadi bisa ditransfer lagi.',
                ],
            ],
        ];
    }

    private function menuLaporan()
    {
        return [
            [
                'id' => 'costing-vs-so',
                'warna' => '#dc2626',
                'latar' => '#fef2f2',
                'nama' => 'Costing vs Sales Order Detail (SB)',
                'icon' => 'fa-solid fa-list-ul',
                'route' => 'marketing_report_cvs_detail',
                'fungsi' => 'Membandingkan harga jual di Sales Order dengan total biaya di costing untuk tiap WS.',
                'sumber' => [
                    ['WS, Style, dan data costing', 'Costing milik WS, sesuai rentang tanggal costing', ['act_costing']],
                    ['SO Date, Qty SO, Sales Price, dan Season', 'Sales Order dari costing tersebut', ['so', 'masterseason']],
                    ['Buyer dan Product Type', 'Master supplier dan master product', ['mastersupplier', 'masterproduct']],
                    ['Fabric dan Accessories', 'Rekap biaya material per costing', ['act_material']],
                    ['CMT, Embro, Washing, dan lainnya', 'Rekap biaya manufacturing per costing', ['act_manufacturing']],
                    ['Overhead, Shipping, Profit, dan lainnya', 'Rekap biaya lain per costing', ['act_others']],
                ],
                'simpan' => 'Atur Tgl Awal dan Tgl Akhir, lalu klik Search. Klik Export untuk mengunduh Excel.',
                'hitung' => [
                    'Total Material = Fabric + Acc Sewing + Acc Packing.',
                    'Total Cost = Total Material + Total Manufacturing + Total Others.',
                    'Selisih = Sales Price – Total Cost. Hasil minus berarti biaya lebih besar dari harga jual.',
                    'Nilai biaya memakai IDR jika currency costing IDR, selain itu memakai USD.',
                ],
                'catatan' => [
                    'Tanggal yang dipakai adalah tanggal costing milik WS, bukan tanggal SO.',
                    'Costing dari menu Costing baru muncul di sini setelah Sales Order-nya dibuat.',
                    'Sales Price diambil dari kolom FOB di header SO. Jika saat membuat SO kolom itu kosong, nilainya 0 dan selisihnya jadi minus.',
                    'SO yang dibatalkan tetap tampil dengan status CANCEL.',
                ],
            ],
        ];
    }
}
