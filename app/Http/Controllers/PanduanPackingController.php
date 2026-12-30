<?php

namespace App\Http\Controllers;

use PDF;

class PanduanPackingController extends Controller
{
    public function index()
    {
        return view('panduan.index', ['page' => '', 'brandRoute' => 'all-tools', 'containerFluid' => true, 'nama' => 'Packing', 'groups' => $this->groups()]);
    }

    public function exportPdf()
    {
        $pdf = PDF::loadView('panduan.pdf', ['nama' => 'Packing', 'groups' => $this->groups()])->setPaper('a4', 'portrait');

        return $pdf->download('panduan-packing.pdf');
    }

    /**
     * Isi panduan per menu navbar Packing. Tampilannya memakai view panduan bersama (views/panduan),
     * susunan datanya dijelaskan di PanduanSewingController::groups()
     */
    private function groups()
    {
        return [
            ['id' => 'transfer-garment', 'nama' => 'Transfer Garment', 'menus' => $this->menuTransferGarment()],
            ['id' => 'packing-in', 'nama' => 'Packing In', 'menus' => $this->menuPackingIn()],
            ['id' => 'packing-out', 'nama' => 'Packing Out', 'menus' => $this->menuPackingOut()],
            ['id' => 'master', 'nama' => 'Master', 'menus' => $this->menuMaster()],
            ['id' => 'report', 'nama' => 'Report', 'menus' => $this->menuReport()],
            ['id' => 'packing-line', 'nama' => 'Packing Line', 'menus' => $this->menuPackingLine()],
        ];
    }

    private function menuTransferGarment()
    {
        return [
            [
                'id' => 'transfer-garment',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'Transfer Garment',
                'icon' => 'fa-solid fa-right-left',
                'route' => 'transfer-garment',
                'fungsi' => 'Mencatat garment yang dikirim dari packing line ke Packing Central atau Temporary Packing.',
                'sumber' => [
                    ['Hasil packing line', 'Scan packing di line', ['output_rfts_packing_po']],
                    ['PO, barcode, dest', 'Master SO PPIC', ['ppic_master_so']],
                    ['Sisa tanpa line, tanpa PO, dan temporary', 'WIP Packing Line', ['saldo_wip_packing_line']],
                    ['WS, buyer, style, color, size', 'Data order', ['master_sb_ws']],
                ],
                'simpan' => 'Klik Ambil Sewing. Pilih Tujuan, Line, PO, dan Garment, isi Qty, lalu klik Tambah. Kalau List Garment sudah benar, klik Simpan. Untuk barang dari Temporary Packing, pakai tombol Ambil Temporary Packing.',
                'tabel_simpan' => ['packing_trf_garment', 'packing_trf_garment_out_temporary'],
                'dipakai' => 'Packing In, WIP Packing Line, dan Report Mutasi Packing (WIP).',
                'hitung' => [
                    'Sisa garment = Hasil packing line – Yang sudah ditransfer – Yang masih di List Garment.',
                ],
                'catatan' => [
                    'Garment di List Garment belum tersimpan sebagai transaksi sebelum klik Simpan.',
                    'Tanggal transaksi selalu tanggal hari ini.',
                    'Nomor SEW/OUT untuk transfer dari line, TMP/OUT untuk transfer dari Temporary Packing.',
                    'Status Full berarti semua qty sudah diterima di Packing In.',
                    'Stok Temporary menampilkan sisa barang yang masih ada di Temporary Packing.',
                ],
            ],
        ];
    }

    private function menuPackingIn()
    {
        return [
            [
                'id' => 'packing-in',
                'warna' => '#059669',
                'latar' => '#ecfdf5',
                'nama' => 'Packing In',
                'icon' => 'fa-solid fa-people-carry',
                'route' => 'packing-in',
                'fungsi' => 'Menerima garment yang masuk ke Packing Central.',
                'sumber' => [
                    ['Kiriman dari packing line', 'Transfer Garment dengan tujuan Packing Central', ['packing_trf_garment']],
                    ['Kiriman dari Temporary Packing', 'Transfer Garment, Ambil Temporary Packing', ['packing_trf_garment_out_temporary']],
                    ['Kiriman dari gudang stok', 'Pengeluaran FG Stock dengan tujuan Packing Central', ['fg_stok_bppb']],
                    ['PO, barcode, dest', 'Master SO PPIC', ['ppic_master_so']],
                ],
                'simpan' => 'Pilih No. Transaksi, periksa barangnya di Preview, sesuaikan kolom Input bila yang datang tidak penuh, lalu klik Simpan.',
                'tabel_simpan' => ['packing_packing_in'],
                'dipakai' => 'Stok Packing Central untuk Packing Out, Packing Central Switching, dan Report Mutasi Packing (WIP).',
                'hitung' => [
                    'Sisa yang bisa diterima = Qty transfer – Qty yang sudah diterima.',
                ],
                'catatan' => [
                    'Hanya nomor transaksi yang masih punya sisa yang muncul di pilihan.',
                    'Nomor transaksi yang ordernya sudah close tidak bisa dipilih.',
                    'Qty yang diterima tidak boleh lebih dari sisanya.',
                    'Satu nomor transaksi boleh diterima beberapa kali sampai qty-nya habis.',
                ],
            ],
            [
                'id' => 'packing-central-switching',
                'warna' => '#7c3aed',
                'latar' => '#f5f3ff',
                'nama' => 'Packing Central Switching',
                'icon' => 'fa-solid fa-list',
                'route' => 'packing_central_switching',
                'fungsi' => 'Memindahkan stok Packing Central dari satu PO ke PO lain.',
                'sumber' => [
                    ['Stok PO asal', 'Saldo Packing Central', ['saldo_wip_packing_central', 'packing_packing_in', 'packing_packing_out_scan']],
                    ['PO tujuan', 'Master SO PPIC', ['ppic_master_so']],
                    ['Penerimaan barang jadi untuk Saldo WIP', 'Penerimaan FG (BPB)', ['bpb']],
                    ['WS, buyer, style, color, size', 'Data order', ['master_sb_ws']],
                ],
                'simpan' => 'Pilih barang di kotak Asal dan PO di kotak Tujuan. Isi Qty Switch di Preview Item, lalu klik Simpan Switching.',
                'tabel_simpan' => ['packing_central_switching', 'packing_packing_in'],
                'dipakai' => 'Stok Packing Out dan Report Mutasi Packing (WIP).',
                'hitung' => [
                    'Sisa stok = Saldo Awal + semua penerimaan – keluar packing – kirim gudang stok – switching keluar + switching masuk + adjustment.',
                ],
                'catatan' => [
                    'Hanya barang yang stoknya masih tersedia yang bisa dipilih sebagai asal.',
                    'Kartu Saldo Central mengurangi stok dari scan Packing Out, sedangkan Saldo WIP mengurangi stok dari penerimaan FG. Karena itu angkanya bisa berbeda.',
                    'Cek lagi PO asal dan tujuan sebelum menyimpan, karena di halaman ini tidak ada tombol batal.',
                ],
            ],
        ];
    }

    private function menuPackingOut()
    {
        return [
            [
                'id' => 'needle-check',
                'warna' => '#0f766e',
                'latar' => '#f0fdfa',
                'nama' => 'Needle Checking Scan (Optional)',
                'icon' => 'fa-solid fa-check-double',
                'route' => 'needle-check',
                'fungsi' => 'Mencatat garment yang sudah lewat pemeriksaan jarum. Langkah ini boleh dilewati.',
                'sumber' => [
                    ['PO, barcode, dest', 'Master SO PPIC', ['ppic_master_so']],
                    ['WS, buyer, style, color, size', 'Data order', ['master_sb_ws']],
                ],
                'simpan' => 'Klik Baru Scan, pilih PO, lalu scan barcode garment satu per satu. Setiap scan langsung tersimpan.',
                'tabel_simpan' => ['packing_packing_needle_check'],
                'hitung' => [
                    'Total = jumlah scan per tanggal, PO, barcode, dan dest.',
                ],
                'catatan' => [
                    'Barcode harus cocok dengan PO dan dest yang dipilih.',
                    'Pilihan PO hanya yang tanggal shipment-nya mulai 90 hari yang lalu dan sudah punya barcode.',
                    'PO yang ordernya sudah close tidak bisa dipilih.',
                    'Salah scan bisa dihapus dari History Transaksi. Riwayatnya tetap disimpan di log.',
                    'Hasil scan di sini tidak mengurangi stok dan tidak menjadi syarat Packing Out.',
                ],
            ],
            [
                'id' => 'packing-out',
                'warna' => '#c2410c',
                'latar' => '#fff7ed',
                'nama' => 'Packing Out',
                'icon' => 'fa-solid fa-compress',
                'route' => 'packing-out',
                'fungsi' => 'Mencatat garment yang dimasukkan ke karton untuk ekspedisi, atau dikirim ke gudang stok.',
                'sumber' => [
                    ['Isi karton', 'Menu Packing List', ['packing_master_packing_list']],
                    ['PO, barcode, dest', 'Master SO PPIC', ['ppic_master_so']],
                    ['Stok Packing Central', 'Packing In dan Packing Central Switching', ['packing_packing_in', 'packing_central_switching']],
                    ['Stok Temporary Packing', 'Transfer Garment', ['packing_trf_garment']],
                ],
                'simpan' => 'Klik Baru Scan, pilih PO dan Dest, pilih karton, lalu scan barcode. Untuk mengirim ke gudang stok, klik Kirim Gudang Stok, isi karton dan barangnya, klik Tambah ke Tabel, lalu Simpan Transaksi.',
                'tabel_simpan' => ['packing_packing_out_scan', 'packing_out_gudang_stok'],
                'dipakai' => 'Mutasi Packing List, FG Stock, dan Report Mutasi Packing (WIP).',
                'hitung' => [
                    '1 kali scan = 1 pcs untuk tiap baris karton yang cocok.',
                    'Sisa karton = Qty di packing list – Qty yang sudah discan.',
                ],
                'catatan' => [
                    'PO harus sudah punya packing list. Kalau belum, buat dulu di menu Packing List.',
                    'Scan ditolak kalau barcode bukan isi karton itu, kartonnya sudah penuh, atau stoknya habis.',
                    'Salah scan bisa dibatalkan dengan Batalkan scan terakhir, selama halaman belum di-refresh.',
                    'Pilih Tujuan Ekspedisi atau Gudang Stok di halaman daftar untuk melihat datanya masing-masing.',
                    'Kiriman gudang stok berstatus PENDING sampai semua qty diterima di FG Stock, setelah itu TERIMA.',
                    'Penjelasan rinci cara scan ada di tombol Panduan di halaman scan.',
                ],
            ],
        ];
    }

    private function menuMaster()
    {
        return [
            [
                'id' => 'packing-list-karton',
                'warna' => '#4f46e5',
                'latar' => '#eef2ff',
                'nama' => 'Packing List',
                'icon' => 'fa-solid fa-box',
                'route' => 'packing-list-karton',
                'fungsi' => 'Mengatur isi setiap karton per PO dan dest, sekaligus memantau karton yang sudah terisi.',
                'sumber' => [
                    ['PO, barcode, dest, qty PO', 'Master SO PPIC', ['ppic_master_so']],
                    ['WS, buyer, style, color, size', 'Data order', ['master_sb_ws']],
                    ['Qty Scan', 'Menu Packing Out', ['packing_packing_out_scan']],
                    ['Qty FG In dan FG Out', 'Finish Good', ['fg_fg_in', 'fg_fg_out']],
                ],
                'simpan' => 'Klik Tambah, pilih PO, isi nomor carton dan Tipe Packing, lalu klik Pilih Carton. Isi qty per size untuk 1 carton, klik Simpan ke Carton Terpilih, kemudian klik Simpan Packing List.',
                'tabel_simpan' => ['packing_master_packing_list'],
                'dipakai' => 'Packing Out dan Mutasi Packing List.',
                'hitung' => [
                    'Qty terpakai = Qty per carton × Jumlah carton.',
                    'Balance = Qty PO – Qty yang sudah masuk packing list.',
                ],
                'catatan' => [
                    'Hasil Packing List belum tersimpan sebelum klik Simpan Packing List.',
                    'Qty tidak boleh melebihi Qty PO.',
                    'Nomor carton yang sudah dipakai di PO dan dest yang sama tidak bisa dipakai lagi.',
                    'Size yang belum punya barcode tidak bisa diisi.',
                    'Untuk menambah carton ke PO yang sudah ada, klik tombol Tambah di baris PO itu. Tombolnya hilang kalau semua qty sudah masuk.',
                    'Status PENDING belum ada scan, PROSES sudah ada scan, FULL semua karton terisi.',
                    'Penjelasan rinci ada di tombol Panduan di halaman Packing List.',
                ],
            ],
        ];
    }

    private function menuReport()
    {
        return [
            [
                'id' => 'summary-packing-line',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'Summary Packing Line',
                'icon' => 'fa-solid fa-file-upload',
                'route' => 'packing_rep_packing_line_sum',
                'fungsi' => 'Melihat jumlah output packing line per tanggal input atau per buyer.',
                'sumber' => [
                    ['Output packing line', 'Scan packing di line', ['output_rfts_packing']],
                    ['Order milik buyer', 'Master SO PPIC', ['ppic_master_so']],
                    ['WS, buyer, style, color, size', 'Data order', ['master_sb_ws']],
                ],
                'simpan' => 'Pilih Tipe. RANGE memakai tanggal input, BUYER memakai pilihan buyer. Klik Cari, atau Export Excel untuk mengunduh.',
                'hitung' => [
                    'Qty = jumlah pcs yang tercatat per WS, color, dan size. Tipe RANGE dirinci lagi per line.',
                ],
                'catatan' => [
                    'Tipe BUYER menghitung semua output tanpa batas tanggal.',
                    'Di tipe BUYER, size yang ada di beberapa PO bisa terhitung lebih dari sekali.',
                    'Tipe RANGE saat ini tidak bisa menampilkan data di layar. Pakai Export Excel untuk melihat hasilnya.',
                ],
            ],
            [
                'id' => 'mutasi-packing-list',
                'warna' => '#0891b2',
                'latar' => '#ecfeff',
                'nama' => 'Mutasi Packing List',
                'icon' => 'fa-solid fa-file-upload',
                'route' => 'packing_rep_packing_mutasi',
                'fungsi' => 'Membandingkan isi packing list dengan yang sudah discan, masuk, dan keluar dari finish good, per karton.',
                'sumber' => [
                    ['Qty PL', 'Menu Packing List', ['packing_master_packing_list']],
                    ['Qty Scan', 'Menu Packing Out', ['packing_packing_out_scan']],
                    ['Qty FG In dan Lokasi', 'Penerimaan Finish Good', ['fg_fg_in']],
                    ['Qty FG Out', 'Pengeluaran Finish Good', ['fg_fg_out']],
                    ['PO dan data order', 'Master SO PPIC', ['ppic_master_so', 'master_sb_ws']],
                ],
                'simpan' => 'Klik Cari untuk menampilkan data, lalu saring lewat kotak di judul kolom. Klik Export Excel untuk mengunduh.',
                'hitung' => [
                    'Balance = Qty PL – Qty FG Out.',
                ],
                'catatan' => [
                    'Tidak ada pilihan tanggal, jadi semua packing list dimuat sekaligus dan bisa agak lama.',
                    'Hanya penerimaan dan pengeluaran FG berstatus NORMAL yang dihitung.',
                    'Penerimaan dan pengeluaran dari menu Finish Good yang sekarang tidak mencatat nomor karton, jadi tidak terhitung di Qty FG In dan Qty FG Out.',
                    'Kalau satu karton ada di lebih dari satu lokasi, barisnya tampil lebih dari sekali.',
                ],
            ],
            [
                'id' => 'mutasi-packing-wip',
                'warna' => '#7c3aed',
                'latar' => '#f5f3ff',
                'nama' => 'Report Mutasi Packing (WIP)',
                'icon' => 'fa-solid fa-file-upload',
                'route' => 'packing_rep_packing_mutasi_wip',
                'fungsi' => 'Melihat mutasi dan saldo barang di transit, Packing Line, Packing Temporary, dan Packing Central.',
                'sumber' => [
                    ['Saldo awal', 'Saldo yang sudah ditetapkan', ['sa_report_pck']],
                    ['Output packing line', 'Scan packing di line', ['output_rfts_packing_po', 'saldo_packing_line']],
                    ['Transit dari finishing', 'Output finishing', ['saldo_finishing_packing']],
                    ['Transfer dan penerimaan', 'Transfer Garment dan Packing In', ['packing_trf_garment', 'packing_trf_garment_out_temporary', 'packing_packing_in']],
                    ['Return dan scan FG In', 'Pengeluaran FG (BPPB) dan penerimaan FG (BPB)', ['bppb', 'bpb']],
                    ['Kirim gudang stok', 'Menu Packing Out', ['packing_out_gudang_stok']],
                    ['Switching', 'Packing Central Switching dan penyesuaian switching', ['packing_central_switching', 'wip_switching_adj']],
                    ['Adjustment', 'Penyesuaian saldo', ['wip_adjustment', 'inject_mutasi_sewing']],
                ],
                'simpan' => 'Atur Tgl Awal dan Tgl Akhir, lalu klik tombol cari. Klik Export Excel untuk mengunduh.',
                'hitung' => [
                    'Transit = Saldo Awal + In – Out + Adjustment.',
                    'Packing Line = Saldo Awal + Terima Good + Terima Reject – Keluar Packing Central – Keluar Temporary Packing – Switching OUT + Switching IN + Adjustment.',
                    'Packing Temporary = Saldo Awal + Terima – Keluar Gudang Stok – Keluar Packing Central + Adjustment.',
                    'Packing Central = Saldo Awal + semua Terima – Packing Scan FG In – Keluar Gudang Stok – Switching OUT + Switching IN + Adjustment.',
                ],
                'catatan' => [
                    'Pengurang Packing Scan FG In diambil dari penerimaan FG (BPB), bukan dari scan di menu Packing Out.',
                    'Data dirinci per WS, buyer, style, color, dan size, tidak per PO atau line.',
                    'Baris yang semua angkanya 0 tidak ditampilkan.',
                    'Rentang tanggal yang panjang membuat prosesnya lebih lama.',
                ],
            ],
            [
                'id' => 'output-packing-line',
                'warna' => '#059669',
                'latar' => '#ecfdf5',
                'nama' => 'Output Packing Line',
                'icon' => 'fa-solid fa-file-upload',
                'route' => 'report-output-packing-line',
                'fungsi' => 'Melihat jumlah output packing line yang bagus (RFT) atau REJECT per WS, color, dan size.',
                'sumber' => [
                    ['Output packing line', 'Scan packing di line', ['output_rfts_packing_po']],
                    ['Data susulan', 'Penyesuaian mutasi', ['inject_mutasi_sewing']],
                    ['WS, buyer, style, color, size', 'Data order Signalbit', ['so_det', 'so', 'act_costing', 'mastersupplier']],
                ],
                'simpan' => 'Pilih Tipe RFT atau REJECT, pilih Buyer bila perlu, atur tanggal, lalu klik Cari. Klik Export Excel untuk mengunduh.',
                'hitung' => [
                    'Jumlah = jumlah scan di rentang tanggal + data susulan.',
                ],
                'catatan' => [
                    'Tipe wajib dipilih. Kalau kosong, tabel tidak menampilkan data.',
                    'Tanggal yang dipakai adalah tanggal terakhir data output berubah.',
                ],
            ],
            [
                'id' => 'packing-line-return',
                'warna' => '#dc2626',
                'latar' => '#fef2f2',
                'nama' => 'Packing Line Return',
                'icon' => 'fa-solid fa-file-upload',
                'route' => 'report-packing-line-return',
                'fungsi' => 'Melihat garment yang dikembalikan dari packing line ke QC finishing.',
                'sumber' => [
                    ['Data return', 'Return di packing line', ['output_rfts_packing_po_return']],
                    ['Buyer', 'Data order Signalbit', ['so_det', 'so', 'act_costing', 'mastersupplier']],
                ],
                'simpan' => 'Pilih Tipe Detail atau Summary, pilih Buyer bila perlu, atur tanggal, lalu klik Cari. Klik Export Excel untuk mengunduh.',
                'hitung' => [
                    'Qty return di Summary = jumlah garment per buyer, WS, style, color, dan size.',
                ],
                'catatan' => [
                    'Tipe wajib dipilih. Kalau kosong, tabel tidak menampilkan data.',
                    'Detail menampilkan satu baris per nomor QR, lengkap dengan line packing dan line QC finishing tujuannya.',
                ],
            ],
        ];
    }

    private function menuPackingLine()
    {
        return [
            [
                'id' => 'track-packing-output',
                'warna' => '#db2777',
                'latar' => '#fdf2f8',
                'nama' => 'Track Packing Output',
                'icon' => 'fa-solid fa-shuffle',
                'route' => 'track-packing-output',
                'fungsi' => 'Memantau output packing line per hari untuk satu WS.',
                'sumber' => [
                    ['Output packing line', 'Scan packing di line', ['output_rfts_packing_po']],
                    ['Line dan tanggal plan', 'Master Plan', ['master_plan', 'userpassword']],
                    ['WS, style, color, size', 'Data order Signalbit', ['act_costing', 'so', 'so_det']],
                    ['PO', 'Master SO PPIC', ['ppic_master_so']],
                ],
                'simpan' => 'Pilih Supplier dan WS, atur rentang tanggal, lalu klik tombol cari. Pakai tombol filter untuk memilih color, line, PO, atau size, dan Group By untuk merinci per size.',
                'hitung' => [
                    'TOTAL di kanan = jumlah semua tanggal per baris.',
                    'TOTAL di bawah = jumlah semua baris per tanggal.',
                ],
                'catatan' => [
                    'Saat WS dipilih, tanggalnya otomatis mengikuti plan pertama sampai output terakhir WS itu.',
                    'Kolom Quality membedakan output RFT dan REJECT.',
                    'Rentang tanggal yang panjang membuat prosesnya lebih lama.',
                ],
            ],
            [
                'id' => 'wip-packing-line',
                'warna' => '#0f766e',
                'latar' => '#f0fdfa',
                'nama' => 'WIP Packing Line',
                'icon' => 'fa-solid fa-shuffle',
                'route' => 'wip_packing_line',
                'fungsi' => 'Memantau sisa garment yang masih ada di packing line hari ini, per line dan PO.',
                'sumber' => [
                    ['Saldo awal', 'Saldo WIP yang sudah ditetapkan', ['saldo_wip_packing_line']],
                    ['Terima Good dan Reject', 'Scan packing di line', ['output_rfts_packing_po']],
                    ['Keluar Central dan Temporary', 'Menu Transfer Garment', ['packing_trf_garment']],
                    ['Switching dan adjustment', 'Penyesuaian saldo', ['wip_switching_adj', 'wip_adjustment']],
                ],
                'simpan' => 'Halaman langsung menampilkan data. Pakai Filter Line dan Filter PO, lalu klik salah satu PO untuk melihat Detail WIP. Klik Export Excel untuk mengunduh.',
                'dipakai' => 'Pilihan garment di menu Transfer Garment.',
                'hitung' => [
                    'Saldo Akhir = Saldo Awal + Terima Good + Terima Reject – Keluar Packing Central – Keluar Temporary Packing – Switching OUT + Switching IN + Adjustment.',
                ],
                'catatan' => [
                    'Data hanya untuk hari ini. Untuk tanggal lain, pakai Report Mutasi Packing (WIP).',
                    'Saldo dihitung mulai dari saldo tanggal 1 Desember 2026.',
                    'Halaman memuat ulang sendiri setiap 120 detik, tetapi angkanya bisa tertinggal sampai 5 menit. Klik Refresh untuk angka terbaru.',
                    'TANPA LINE dan TANPA PO adalah barang yang line atau PO-nya tidak diketahui.',
                ],
            ],
        ];
    }
}
