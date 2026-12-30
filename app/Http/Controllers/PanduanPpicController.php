<?php

namespace App\Http\Controllers;

use PDF;

class PanduanPpicController extends Controller
{
    public function index()
    {
        return view('panduan.index', ['page' => '', 'brandRoute' => 'all-tools', 'containerFluid' => true, 'nama' => 'PPIC', 'groups' => $this->groups()]);
    }

    public function exportPdf()
    {
        $pdf = PDF::loadView('panduan.pdf', ['nama' => 'PPIC', 'groups' => $this->groups()])->setPaper('a4', 'portrait');

        return $pdf->download('panduan-ppic.pdf');
    }

    /**
     * Isi panduan per menu navbar PPIC. Tampilannya memakai view panduan bersama (views/panduan),
     * susunan datanya dijelaskan di PanduanSewingController::groups()
     */
    private function groups()
    {
        return [
            ['id' => 'master', 'nama' => 'Master', 'menus' => $this->menuMaster()],
            ['id' => 'laporan', 'nama' => 'Laporan', 'menus' => $this->menuLaporan()],
            ['id' => 'monitoring', 'nama' => 'Monitoring', 'menus' => $this->menuMonitoring()],
            ['id' => 'barcode', 'nama' => 'Barcode Packing', 'menus' => $this->menuBarcode()],
            ['id' => 'line-map', 'nama' => 'Line MAP', 'menus' => $this->menuLineMap()],
            ['id' => 'tools', 'nama' => 'Tools', 'menus' => $this->menuTools()],
        ];
    }

    private function menuMaster()
    {
        return [
            [
                'id' => 'master-sales-order',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'Master Sales Order',
                'icon' => 'fa-solid fa-file-invoice',
                'route' => 'master-so-new',
                'fungsi' => 'Mengunggah data PO dari PPIC dan memantau progresnya sampai Packing Out.',
                'sumber' => [
                    ['PO, qty, tgl shipment, barcode', 'File Excel yang diupload', ['ppic_master_so']],
                    ['WS, style, color, size, dest', 'Data order Signalbit', ['master_sb_ws', 'act_costing', 'so', 'so_det']],
                    ['Packing Line', 'Output packing di line', ['output_rfts_packing_po']],
                    ['Transfer Garment dan Packing In', 'Modul Packing', ['packing_trf_garment', 'packing_packing_in']],
                    ['Switching', 'Packing Central Switching', ['packing_central_switching']],
                    ['Packing List dan Packing Out', 'Modul Packing', ['packing_master_packing_list', 'packing_packing_out_scan']],
                ],
                'simpan' => 'Klik kotak Upload Master SO PPIC, pilih file Excel sesuai Contoh Upload, periksa preview-nya, lalu klik Simpan. Untuk melihat data, isi filter di List Master dan klik Cari.',
                'tabel_simpan' => ['ppic_master_so'],
                'dipakai' => 'Modul Packing dan Finish Good, Monitoring Order, dan Monitoring Material.',
                'hitung' => [
                    'Balance = Qty PO – Qty di tahap itu.',
                    'Progres = Packing Out ÷ Qty PO, paling tinggi 100%.',
                ],
                'catatan' => [
                    'Tombol Simpan baru aktif kalau semua baris berstatus Ok.',
                    'Status Tidak Valid berarti WS, color, size, style, atau dest tidak cocok dengan data SB, atau tgl shipment kosong.',
                    'Tgl shipment dan qty PO bisa diubah lewat tombol pensil, atau lewat Edit Multiple untuk satu PO sekaligus.',
                    'No. PO terkunci kalau sudah ada transaksi. Barcode terkunci kalau sudah ada Packing Out.',
                    'Baris yang sudah ada transaksi tidak bisa dihapus.',
                    'Di Edit Multiple, user biasa hanya bisa mengubah data yang diupload sendiri.',
                    'Kotak merah menampilkan PO yang shipment-nya 7 hari lagi atau kurang dan Packing Out-nya belum lengkap.',
                    'Penjelasan rinci ada di tombol Panduan di halaman ini.',
                ],
            ],
        ];
    }

    private function menuLaporan()
    {
        return [
            [
                'id' => 'laporan-tracking',
                'warna' => '#059669',
                'latar' => '#ecfdf5',
                'nama' => 'Laporan Tracking',
                'icon' => 'fa-solid fa-route',
                'route' => 'ppic-laporan-tracking',
                'fungsi' => 'Melihat total qty tiap WS, color, dan size dari QC sampai Packing Out untuk satu buyer.',
                'sumber' => [
                    ['Buyer, WS, color, size', 'Data order', ['master_sb_ws']],
                    ['Qc Output', 'Output QC sewing', ['output_rfts']],
                    ['Qc Finishing Output', 'Output QC finishing', ['output_rfts_packing']],
                    ['Transfer Garment dan Packing In', 'Modul Packing', ['packing_trf_garment', 'packing_packing_in']],
                    ['Packing Out', 'Scan Packing Out', ['packing_packing_out_scan', 'ppic_master_so']],
                ],
                'simpan' => 'Pilih Buyer, pilih WS kalau perlu, lalu klik tombol cari. Klik Export untuk mengunduh Excel.',
                'catatan' => [
                    'Angkanya total dari awal sampai sekarang, tidak ada filter tanggal.',
                    'Transfer Garment, Packing In, dan Packing Out hanya terhitung kalau PO-nya ada di Master Sales Order.',
                    'Packing Out dicocokkan lewat barcode, PO, dan dest. Kalau salah satunya berbeda, qty-nya tidak ikut.',
                ],
            ],
            [
                'id' => 'monitoring-order',
                'warna' => '#4f46e5',
                'latar' => '#eef2ff',
                'nama' => 'Monitoring Order',
                'icon' => 'fa-solid fa-chart-column',
                'route' => 'ppic_monitoring_order',
                'fungsi' => 'Membandingkan hasil tiap proses dengan Qty PO, dari cutting sampai shipment.',
                'sumber' => [
                    ['Qty PO dan tgl shipment', 'Master Sales Order', ['ppic_master_so']],
                    ['Cutting', 'Form cutting, reject, dan piece', ['form_cut_input', 'form_cut_reject', 'form_cut_piece']],
                    ['Loading', 'Loading line', ['loading_line', 'stocker_input']],
                    ['Sewing In', 'Sewing In', ['sewing_in', 'sewing_in_detail']],
                    ['Sewing dan finishing', 'Output line', ['output_rfts', 'output_secondary_out', 'output_rfts_packing', 'output_rfts_packing_po']],
                    ['Packing Scan', 'Scan Packing Out', ['packing_packing_out_scan']],
                    ['Shipment', 'BPPB barang jadi', ['bppb']],
                ],
                'simpan' => 'Pilih Buyer dan Reff / Style, tambahkan WS, Color, atau Size kalau perlu, lalu klik Tampilkan. Klik Export Excel untuk mengunduhnya.',
                'hitung' => [
                    'Blc = Qty proses – Qty PO.',
                    'Belum Dikirim = Qty PO – Sudah Shipment.',
                    'Total Reject = Reject Sewing + Reject Finishing Proses + Reject QC Finishing.',
                ],
                'catatan' => [
                    'Reff / Style wajib dipilih.',
                    'Hasil tiap proses dibagi ke PO dengan tgl shipment paling awal dulu, baru sisanya ke PO berikutnya.',
                    'Sewing In baru tercatat di Line 1-6, jadi angkanya bisa lebih kecil dari Sewing.',
                    'Finishing Proses hanya muncul kalau order itu punya datanya.',
                    'Penjelasan rinci ada di tombol Panduan di halaman ini.',
                ],
            ],
        ];
    }

    private function menuMonitoring()
    {
        return [
            [
                'id' => 'monitoring-material',
                'warna' => '#c2410c',
                'latar' => '#fff7ed',
                'nama' => 'Monitoring Material',
                'icon' => 'fa-solid fa-layer-group',
                'route' => 'ppic_monitoring_material',
                'fungsi' => 'Melihat apakah kain yang sudah diterima cukup untuk memenuhi order satu style, per panel dan per bulan shipment.',
                'sumber' => [
                    ['Style dan qty order', 'Data order Signalbit', ['act_costing', 'so', 'so_det', 'jo_det']],
                    ['Kebutuhan kain', 'BOM', ['bom_jo_item', 'bom_jo_global_item', 'masterpanel', 'masteritem']],
                    ['Penerimaan dan retur produksi', 'Warehouse Fabric', ['whs_inmaterial_fabric', 'whs_inmaterial_fabric_det']],
                    ['Pengeluaran produksi', 'Warehouse Fabric', ['whs_bppb_h', 'whs_bppb_det']],
                    ['Qty PO per bulan', 'Master Sales Order', ['ppic_master_so']],
                ],
                'simpan' => 'Pilih Style, lalu klik tombol cari. Klik Export Excel untuk mengunduhnya.',
                'hitung' => [
                    'Need Material = Qty order × Cons WS.',
                    'Blc Material = Penerimaan Gudang + Return Produksi – Pengeluaran Produksi.',
                    'Output Pcs = bagian kain untuk panel itu ÷ Cons WS, dibulatkan ke bawah.',
                    'Blc To Order = Output Pcs – Qty order.',
                ],
                'catatan' => [
                    'Hanya untuk kain. Accessories tidak ditampilkan.',
                    'Satuan yard diubah ke meter (× 0,9144).',
                    'Kain yang dipakai beberapa panel dibagi sesuai porsi kebutuhannya.',
                    'Kolom bulan mengikuti tgl shipment di Master Sales Order. Kain dibagi ke bulan paling awal dulu.',
                    'Pilihan Style hanya order berstatus CONFIRM dengan tanggal costing mulai 1 Mei 2024.',
                ],
            ],
            [
                'id' => 'monitoring-material-detail',
                'warna' => '#0891b2',
                'latar' => '#ecfeff',
                'nama' => 'Monitoring Material Detail',
                'icon' => 'fa-solid fa-list-ul',
                'route' => 'ppic_monitoring_material_det',
                'fungsi' => 'Melihat penerimaan dan pengeluaran kain satu style per tanggal transaksi.',
                'sumber' => [
                    ['Style dan daftar kain', 'Data order dan BOM', ['act_costing', 'so', 'so_det', 'bom_jo_item', 'bom_jo_global_item', 'masteritem']],
                    ['Penerimaan', 'Warehouse Fabric', ['whs_inmaterial_fabric', 'whs_inmaterial_fabric_det']],
                    ['Pengeluaran', 'Warehouse Fabric', ['whs_bppb_h', 'whs_bppb_det']],
                    ['Pengelompokan jenis transaksi', 'Master jenis transaksi', ['whs_master_pilihan', 'mastertransaksi']],
                ],
                'simpan' => 'Pilih Style, lalu klik tombol cari. Klik Export Excel untuk mengunduhnya.',
                'catatan' => [
                    'Satu baris adalah satu kain di satu tanggal.',
                    'Satuan yard diubah ke meter (× 0,9144).',
                    'Hanya untuk kain. Accessories tidak ditampilkan.',
                    'Untuk melihat sisanya, buka Monitoring Material Summary.',
                ],
            ],
            [
                'id' => 'monitoring-material-summary',
                'warna' => '#0f766e',
                'latar' => '#f0fdfa',
                'nama' => 'Monitoring Material Summary',
                'icon' => 'fa-solid fa-table-list',
                'route' => 'ppic_monitoring_material_sum',
                'fungsi' => 'Melihat total penerimaan, pengeluaran, dan sisa tiap kain untuk satu style.',
                'sumber' => [
                    ['Style dan daftar kain', 'Data order dan BOM', ['act_costing', 'so', 'so_det', 'bom_jo_item', 'bom_jo_global_item', 'masteritem']],
                    ['Penerimaan', 'Warehouse Fabric', ['whs_inmaterial_fabric', 'whs_inmaterial_fabric_det']],
                    ['Pengeluaran', 'Warehouse Fabric', ['whs_bppb_h', 'whs_bppb_det']],
                    ['Pengelompokan jenis transaksi', 'Master jenis transaksi', ['whs_master_pilihan', 'mastertransaksi']],
                ],
                'simpan' => 'Pilih Style, lalu klik tombol cari. Klik Export Excel untuk mengunduhnya.',
                'hitung' => [
                    'Balance = total Penerimaan – total Pengeluaran.',
                    'Penerimaan = Pembelian + Pengembalian dari Subkontraktor + Retur Produksi + Adjustment.',
                    'Pengeluaran = Produksi + Subkontraktor + Sample + Retur Pembelian + Adjustment + Lainnya.',
                ],
                'catatan' => [
                    'Satu baris adalah satu kain, gabungan semua tanggal.',
                    'Satuan yard diubah ke meter (× 0,9144).',
                    'Hanya untuk kain. Accessories tidak ditampilkan.',
                ],
            ],
        ];
    }

    private function menuBarcode()
    {
        return [
            [
                'id' => 'barcode-packing',
                'warna' => '#7c3aed',
                'latar' => '#f5f3ff',
                'nama' => 'Barcode Packing',
                'icon' => 'fa-solid fa-barcode',
                'route' => 'barcode-packing',
                'fungsi' => 'Membuat dan mencetak barcode packing per size.',
                'sumber' => [
                    ['WS dan style', 'Data order Signalbit', ['act_costing']],
                    ['Color, size, dest', 'Data order Signalbit', ['so', 'so_det']],
                ],
                'simpan' => 'Pilih No. WS atau Style, lalu pilih Color dan Size. Klik Generate untuk melihat hasilnya, lalu klik Download untuk mengunduh PDF.',
                'catatan' => [
                    'Isi barcode adalah ID SO Det, yaitu nomor unik tiap kombinasi WS, color, size, dan dest.',
                    'Kalau Size tidak dipilih, barcode dibuat untuk semua size di color itu.',
                    'Ukuran cetaknya A7 mendatar, jadi sesuaikan kertas di printer.',
                    'Pilihan WS hanya WS standar dengan tanggal costing mulai 2023 yang tidak CANCEL.',
                ],
            ],
        ];
    }

    private function menuLineMap()
    {
        return [
            [
                'id' => 'line-map',
                'warna' => '#db2777',
                'latar' => '#fdf2f8',
                'nama' => 'Line MAP',
                'icon' => 'fa-solid fa-map',
                'route' => 'ppic_line_map',
                'fungsi' => 'Mengatur rencana style di tiap line sewing dalam bentuk kalender, lengkap dengan perkiraan tanggal selesainya.',
                'sumber' => [
                    ['Rencana line', 'Diisi di menu ini', ['ppic_line_map']],
                    ['Daftar line', 'User line Signalbit', ['userpassword']],
                    ['Product group', 'Master Signalbit', ['masterproduct', 'hist_product_per_line']],
                    ['Hari kerja dan libur', 'Kalender kerja', ['dim_date', 'mgt_rep_hari_libur']],
                    ['Output aktual', 'Output QC sewing', ['output_rfts', 'master_plan']],
                ],
                'simpan' => 'Klik New, isi Style, Buyer, Product Group, dan SMV. Pilih line dan isi Order Qty Total, lalu lengkapi tanggal mulai, man power, menit kerja, efisiensi, dan qty tiap line. Setelah itu klik Simpan.',
                'tabel_simpan' => ['ppic_line_map', 'ppic_line_map_history'],
                'hitung' => [
                    'Output per hari = Man power × Menit kerja ÷ SMV × Efisiensi.',
                    'Total Days = jumlah hari kerja sampai qty order terpenuhi.',
                ],
                'catatan' => [
                    'Hanya user tertentu yang bisa menambah atau mengubah rencana. User lain hanya bisa melihat.',
                    'Jumlah qty semua line harus sama dengan Order Qty Total.',
                    'Satu line tidak bisa diisi dua style di tanggal yang sama.',
                    'Hari libur dilewati saat menghitung tanggal selesai.',
                    'Isi Ramp Up kalau efisiensi di hari-hari awal belum penuh.',
                    'Rencana bisa digeser ke line atau tanggal lain. Area Temporary menampung paling banyak 3 rencana.',
                    'Undo hanya untuk 3 pemindahan terakhir, bukan untuk tambah, edit, atau batal.',
                    'Live View menampilkan rencana di tab baru.',
                ],
            ],
        ];
    }

    private function menuTools()
    {
        return [
            [
                'id' => 'wip-adjustment',
                'warna' => '#dc2626',
                'latar' => '#fef2f2',
                'nama' => 'WIP Adjustment',
                'icon' => 'fa-solid fa-sliders',
                'route' => 'wip-adjustment',
                'fungsi' => 'Menyesuaikan saldo WIP di laporan mutasi lewat upload Excel.',
                'sumber' => [
                    ['Data adjustment', 'File Excel yang diupload', ['wip_adjustment', 'wip_adjustment_fabric', 'wip_adjustment_fabric_barcode']],
                    ['Pengecekan WS', 'Data order', ['master_sb_ws']],
                    ['Pengecekan panel', 'Master Signalbit', ['masterpanel']],
                    ['Periode closing', 'Kunci periode', ['data_locks']],
                ],
                'simpan' => 'Klik Template Report untuk mengunduh format sesuai jenis laporannya. Isi file itu, klik Import Adjustment, pilih Jenis Report, pilih file, lalu klik Import & Validasi.',
                'tabel_simpan' => ['wip_adjustment', 'wip_adjustment_fabric', 'wip_adjustment_fabric_barcode'],
                'dipakai' => 'Laporan mutasi Cutting, DC, Sewing, dan Packing.',
                'catatan' => [
                    'Import dan cancel hanya bisa dilakukan user tertentu.',
                    'Data langsung tersimpan kalau semua baris valid. Kalau ada satu baris salah, tidak ada yang tersimpan.',
                    'Tanggal mengikuti kolom tgl_saldo di file. Periode yang sudah closing ditolak.',
                    'WS harus ada di data order dan tidak boleh digabung dengan koma.',
                    'Adjustment yang salah tidak dihapus, tetapi di-cancel. Yang periodenya sudah closing tidak bisa di-cancel.',
                ],
            ],
            [
                'id' => 'part-detail-list',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'Part Detail List',
                'icon' => 'fa-solid fa-puzzle-piece',
                'route' => 'part-detail-list',
                'fungsi' => 'Melihat daftar part tiap WS, color, dan panel beserta proses secondary-nya.',
                'sumber' => [
                    ['Part dan panel', 'Menu Part di Marker', ['part', 'part_detail', 'part_custom']],
                    ['Nama part', 'Master Part', ['master_part']],
                    ['Proses', 'Master Secondary', ['master_secondary', 'part_detail_secondary']],
                    ['WS, style, color', 'Data order', ['master_sb_ws']],
                ],
                'simpan' => 'Pilih Tanggal Awal dan Tanggal Akhir, lalu saring lewat kolom di atas tabel kalau perlu. Klik Export untuk mengunduh Excel.',
                'catatan' => [
                    'Tanggalnya adalah tanggal part dibuat, bukan tanggal order.',
                    'Menu ini hanya untuk melihat. Perubahan part dilakukan di menu Part di modul Marker.',
                    'Part complement dan part yang tidak aktif tidak ditampilkan.',
                ],
            ],
        ];
    }
}
