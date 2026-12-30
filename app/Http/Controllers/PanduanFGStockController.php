<?php

namespace App\Http\Controllers;

use PDF;

class PanduanFGStockController extends Controller
{
    public function index()
    {
        return view('panduan.index', ['page' => '', 'brandRoute' => 'all-tools', 'containerFluid' => true, 'nama' => 'FG Stock', 'groups' => $this->groups()]);
    }

    public function exportPdf()
    {
        $pdf = PDF::loadView('panduan.pdf', ['nama' => 'FG Stock', 'groups' => $this->groups()])->setPaper('a4', 'portrait');

        return $pdf->download('panduan-fg-stock.pdf');
    }

    /**
     * Isi panduan per menu navbar FG Stock. Tampilannya memakai view panduan bersama (views/panduan),
     * susunan datanya dijelaskan di PanduanSewingController::groups()
     */
    private function groups()
    {
        return [
            ['id' => 'master', 'nama' => 'Master', 'menus' => $this->menuMaster()],
            ['id' => 'penerimaan', 'nama' => 'Penerimaan', 'menus' => $this->menuPenerimaan()],
            ['id' => 'pengeluaran', 'nama' => 'Pengeluaran', 'menus' => $this->menuPengeluaran()],
            ['id' => 'mutasi', 'nama' => 'Mutasi', 'menus' => $this->menuMutasi()],
            ['id' => 'laporan', 'nama' => 'Laporan', 'menus' => $this->menuLaporan()],
            ['id' => 'tools', 'nama' => 'Tools', 'menus' => $this->menuTools()],
        ];
    }

    private function menuMaster()
    {
        return [
            [
                'id' => 'master-lokasi',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'Master Lokasi',
                'icon' => 'fa-solid fa-location-dot',
                'route' => 'master-lokasi-fg-stock',
                'fungsi' => 'Mengatur daftar lokasi penyimpanan barang jadi stok.',
                'sumber' => [
                    ['Daftar lokasi', 'Lokasi yang dibuat di menu ini', ['fg_stok_master_lok']],
                ],
                'simpan' => 'Klik Baru, isi lokasi, baris, dan tingkat, lalu simpan. Kode lokasinya terisi otomatis.',
                'tabel_simpan' => ['fg_stok_master_lok'],
                'dipakai' => 'Pilihan lokasi di penerimaan, pengeluaran, dan mutasi internal.',
                'hitung' => [
                    'Kode Lokasi = Lokasi.Baris.Tingkat, misalnya A.1.2.',
                ],
                'catatan' => [
                    'Kode yang sama tidak ditolak, jadi cari dulu sebelum menambah.',
                    'Tombol edit dan kunci belum berfungsi, jadi pastikan isinya benar sebelum disimpan.',
                ],
            ],
            [
                'id' => 'master-sumber-penerimaan',
                'warna' => '#059669',
                'latar' => '#ecfdf5',
                'nama' => 'Master Sumber Penerimaan',
                'icon' => 'fa-solid fa-right-to-bracket',
                'route' => 'master-sumber-penerimaan',
                'fungsi' => 'Mengatur daftar asal barang yang diterima di gudang stok.',
                'sumber' => [
                    ['Daftar sumber', 'Sumber yang dibuat di menu ini', ['fg_stok_master_sumber_penerimaan']],
                ],
                'simpan' => 'Klik Baru, isi sumber penerimaan, lalu simpan.',
                'tabel_simpan' => ['fg_stok_master_sumber_penerimaan'],
                'dipakai' => 'Pilihan sumber di Penerimaan Barang Jadi Stok.',
                'catatan' => [
                    'Laporan Mutasi Global hanya menghitung sumber SEWING, REJECT, EKSPEDISI, dan QA. Sumber lain tidak ikut dihitung di sana.',
                    'Nama yang sama tidak ditolak, jadi cari dulu sebelum menambah.',
                    'Tombol edit dan kunci belum berfungsi.',
                ],
            ],
            [
                'id' => 'master-tujuan-pengeluaran',
                'warna' => '#c2410c',
                'latar' => '#fff7ed',
                'nama' => 'Master Tujuan Pengeluaran',
                'icon' => 'fa-solid fa-right-from-bracket',
                'route' => 'master-tujuan-pengeluaran',
                'fungsi' => 'Mengatur daftar tujuan barang yang keluar dari gudang stok.',
                'sumber' => [
                    ['Daftar tujuan', 'Tujuan yang dibuat di menu ini', ['fg_stok_master_tujuan']],
                ],
                'simpan' => 'Klik Baru, isi tujuan pengeluaran, lalu simpan.',
                'tabel_simpan' => ['fg_stok_master_tujuan'],
                'dipakai' => 'Pilihan Tujuan Penerima di Pengeluaran Barang Jadi Stok.',
                'catatan' => [
                    'Laporan Mutasi Global hanya menghitung tujuan PRODUCTION-SEWING, QA, EKSPEDISI, PACKING CENTRAL, dan PEMUSNAHAN.',
                    'Nama yang sama tidak ditolak, jadi cari dulu sebelum menambah.',
                    'Tombol edit dan kunci belum berfungsi.',
                ],
            ],
        ];
    }

    private function menuPenerimaan()
    {
        return [
            [
                'id' => 'penerimaan-barang-jadi-stok',
                'warna' => '#059669',
                'latar' => '#ecfdf5',
                'nama' => 'Penerimaan Barang Jadi Stok',
                'icon' => 'fa-solid fa-box',
                'route' => 'bpb-fg-stock',
                'fungsi' => 'Mencatat barang jadi yang masuk ke gudang stok secara manual, tanpa scan.',
                'sumber' => [
                    ['Daftar penerimaan', 'Penerimaan manual sesuai tanggal', ['fg_stok_bpb']],
                    ['Buyer, WS, color, dan size', 'Master WS', ['master_sb_ws']],
                    ['Produk untuk sumber QC REJECT', 'Barang reject tanpa QR yang dikirim QC ke gudang', ['output_reject_in', 'output_reject_out', 'output_reject_out_detail']],
                    ['Lokasi, sumber, dan grade', 'Data master', ['fg_stok_master_lok', 'fg_stok_master_sumber_penerimaan', 'fg_stok_master_grade']],
                ],
                'simpan' => 'Klik tombol tambah, pilih tanggal, lokasi, dan sumber. Pilih produk, isi qty, no. karton, dan grade, lalu klik Tambah. Setelah semua barang masuk daftar sementara, klik Simpan.',
                'tabel_simpan' => ['fg_stok_bpb'],
                'dipakai' => 'Pengeluaran, mutasi internal, dan laporan.',
                'hitung' => [
                    'Sisa QC REJECT = Jumlah yang dikirim QC ke gudang – Jumlah yang sudah diterima.',
                ],
                'catatan' => [
                    'Batas qty hanya diperiksa untuk sumber QC REJECT. Sumber lain bebas diisi, jadi cek fisiknya.',
                    'WS yang sudah Close Order tidak bisa dipilih.',
                    'List Karton di halaman input belum menghitung penerimaan scan dan packing. Untuk saldo lengkap, pakai Cek Stok di Pengeluaran.',
                    'Penerimaan yang sudah disimpan tidak bisa diedit atau dihapus.',
                ],
            ],
            [
                'id' => 'penerimaan-barang-jadi-stok-scan',
                'warna' => '#0891b2',
                'latar' => '#ecfeff',
                'nama' => 'Penerimaan Barang Jadi Stok Scan',
                'icon' => 'fa-solid fa-qrcode',
                'route' => 'bpb-fg-stock-scan',
                'fungsi' => 'Mencatat barang reject yang masuk ke gudang stok dengan scan QR per pcs.',
                'sumber' => [
                    ['Daftar penerimaan scan', 'Hasil scan sesuai tanggal', ['fg_stok_bpb_scan']],
                    ['Data barang dari QR', 'Barang reject yang sudah dikeluarkan QC', ['output_reject_in', 'output_reject_out_detail']],
                    ['Buyer, WS, style, dan color', 'Master WS', ['master_sb_ws']],
                ],
                'simpan' => 'Pilih tanggal dan sumber penerimaan, isi no. karton, lalu scan QR barang satu per satu. Setiap scan langsung tersimpan.',
                'tabel_simpan' => ['fg_stok_bpb_scan'],
                'dipakai' => 'Penerimaan Lokasi Barang Jadi Stok Scan.',
                'catatan' => [
                    'Barang belum punya lokasi dan no. transaksi. Lanjutkan ke menu Penerimaan Lokasi supaya bisa dikeluarkan.',
                    'QR yang sama hanya bisa di-scan satu kali.',
                    'Tanggal bisa mundur paling lama 3 hari.',
                ],
            ],
            [
                'id' => 'penerimaan-lokasi-scan',
                'warna' => '#7c3aed',
                'latar' => '#f5f3ff',
                'nama' => 'Penerimaan Lokasi Barang Jadi Stok Scan',
                'icon' => 'fa-solid fa-map-location-dot',
                'route' => 'bpb-fg-stock-lokasi-scan',
                'fungsi' => 'Memberi lokasi pada karton yang isinya sudah di-scan.',
                'sumber' => [
                    ['Daftar penerimaan lokasi', 'Barang scan yang sudah diberi lokasi', ['fg_stok_bpb_lokasi_scan', 'fg_stok_bpb_scan']],
                    ['Isi karton', 'Hasil scan dengan tanggal dan no. karton yang sama, dan belum punya lokasi', ['fg_stok_bpb_scan', 'master_sb_ws']],
                    ['Pilihan lokasi', 'Master lokasi', ['fg_stok_master_lok']],
                ],
                'simpan' => 'Klik tombol tambah, isi tanggal penerimaan dan no. karton, lalu klik Tampilkan. Pilih lokasi tujuan dan simpan.',
                'tabel_simpan' => ['fg_stok_bpb_lokasi_scan', 'fg_stok_bpb_scan'],
                'dipakai' => 'Pengeluaran, mutasi internal, dan laporan.',
                'catatan' => [
                    'Tanggal dan no. karton harus sama dengan saat scan.',
                    'Satu karton diberi satu lokasi sekaligus, tidak bisa sebagian.',
                    'Jika karton dengan tanggal dan nomor yang sama sudah punya lokasi, lokasi lamanya ikut berubah.',
                    'Barang dari WS yang sudah Close Order tidak ditampilkan.',
                ],
            ],
            [
                'id' => 'penerimaan-packing',
                'warna' => '#db2777',
                'latar' => '#fdf2f8',
                'nama' => 'Penerimaan Barang Jadi Packing',
                'icon' => 'fa-solid fa-boxes-packing',
                'route' => 'bpb-fg-stok-penerimaan-packing',
                'fungsi' => 'Menerima barang jadi yang dikirim Packing ke gudang stok.',
                'sumber' => [
                    ['Daftar penerimaan', 'Penerimaan dari Packing sesuai tanggal input', ['fg_stok_penerimaan_packing']],
                    ['No. transaksi, karton asal, dan barang', 'Pengeluaran Packing dengan tujuan Gudang Stok', ['packing_out_gudang_stok']],
                    ['WS, style, color, dan size', 'Master WS', ['master_sb_ws']],
                    ['Pilihan lokasi palet', 'Master lokasi', ['fg_stok_master_lok']],
                ],
                'simpan' => 'Klik tombol tambah, pilih no. transaksi packing, karton asal, dan barangnya. Isi no. karton gudang, lokasi palet, dan qty, klik Tambah, lalu Simpan.',
                'tabel_simpan' => ['fg_stok_penerimaan_packing'],
                'dipakai' => 'Pengeluaran, mutasi internal, dan laporan.',
                'hitung' => [
                    'Sisa = Qty yang dikirim Packing – Qty yang sudah diterima.',
                ],
                'catatan' => [
                    'Qty tidak boleh melebihi sisa. Boleh diterima bertahap.',
                    'Transaksi yang sudah diterima semua tidak muncul lagi di pilihan.',
                    'Barang hasil mutasi internal tidak tampil di daftar ini.',
                ],
            ],
        ];
    }

    private function menuPengeluaran()
    {
        return [
            [
                'id' => 'pengeluaran-barang-jadi-stok',
                'warna' => '#dc2626',
                'latar' => '#fef2f2',
                'nama' => 'Pengeluaran Barang Jadi Stok',
                'icon' => 'fa-solid fa-box-open',
                'route' => 'bppb-fg-stock',
                'fungsi' => 'Mencatat barang jadi yang keluar dari gudang stok, misalnya ke Sewing, QA, atau Packing Central.',
                'sumber' => [
                    ['Daftar pengeluaran', 'Pengeluaran sesuai tanggal', ['fg_stok_bppb']],
                    ['Status', 'Penerimaan di Packing untuk tujuan Packing Central', ['packing_packing_in']],
                    ['Saldo barang', 'Semua penerimaan dikurangi pengeluaran', ['fg_stok_bpb', 'fg_stok_bpb_scan', 'fg_stok_penerimaan_packing', 'fg_stok_bppb']],
                    ['Requester, tujuan, dan jenis pengeluaran', 'Data master', ['fg_stok_master_requester', 'fg_stok_master_tujuan', 'fg_stok_master_jenis_pengeluaran']],
                ],
                'simpan' => 'Klik tombol tambah, pilih lokasi, requester, tujuan penerima, dan jenis pengeluaran. Isi qty di baris barang yang keluar, lalu klik Simpan. Tombol Cek Stok menampilkan stok semua lokasi.',
                'tabel_simpan' => ['fg_stok_bppb'],
                'dipakai' => 'Penerimaan di Packing Central dan laporan.',
                'hitung' => [
                    'Saldo = Penerimaan manual + scan + packing – Pengeluaran, per lokasi, karton, barang, dan grade.',
                ],
                'catatan' => [
                    'Status TERIMA berarti Packing Central sudah menerima semuanya, PENDING berarti belum. Tujuan lain selalu KIRIM.',
                    'Qty dibatasi sesuai saldo saat halaman dibuka. Muat ulang halamannya jika ada user lain yang mengeluarkan dari lokasi yang sama.',
                    'Pengeluaran yang sudah disimpan tidak bisa diedit atau dihapus.',
                ],
            ],
        ];
    }

    private function menuMutasi()
    {
        return [
            [
                'id' => 'mutasi-internal',
                'warna' => '#4f46e5',
                'latar' => '#eef2ff',
                'nama' => 'Mutasi Internal',
                'icon' => 'fa-solid fa-right-left',
                'route' => 'mutasi-fg-stock',
                'fungsi' => 'Memindahkan barang jadi ke lokasi atau karton lain di dalam gudang stok.',
                'sumber' => [
                    ['Daftar mutasi', 'Mutasi sesuai tanggal', ['fg_stok_mutasi_log']],
                    ['No. karton asal dan saldonya', 'Semua penerimaan dikurangi pengeluaran di lokasi asal', ['fg_stok_bpb', 'fg_stok_bpb_scan', 'fg_stok_penerimaan_packing', 'fg_stok_bppb']],
                    ['Pilihan lokasi', 'Master lokasi', ['fg_stok_master_lok']],
                ],
                'simpan' => 'Klik tombol tambah, pilih lokasi dan karton asal, lalu lokasi dan no. karton tujuan. Isi qty yang dipindah di tiap baris, lalu klik Simpan.',
                'tabel_simpan' => ['fg_stok_mutasi_log', 'fg_stok_bppb', 'fg_stok_bpb', 'fg_stok_bpb_scan', 'fg_stok_penerimaan_packing'],
                'dipakai' => 'Saldo per lokasi dan laporan.',
                'catatan' => [
                    'Mutasi tercatat sebagai pengeluaran dari lokasi asal dan penerimaan di lokasi tujuan, dengan keterangan MUTASI INTERNAL.',
                    'Boleh dipindah sebagian, asal tidak melebihi saldo.',
                    'Tanggal mutasi selalu hari ini.',
                    'Mutasi yang sudah disimpan tidak bisa dibatalkan. Jika salah, buat mutasi balik.',
                ],
            ],
        ];
    }

    private function menuLaporan()
    {
        return [
            [
                'id' => 'list-laporan',
                'warna' => '#0891b2',
                'latar' => '#ecfeff',
                'nama' => 'List Laporan',
                'icon' => 'fa-solid fa-chart-column',
                'route' => 'laporan-fg-stock',
                'fungsi' => 'Empat laporan gudang stok: Penerimaan, Pengeluaran, Mutasi Detail, dan Mutasi Global.',
                'sumber' => [
                    ['Penerimaan', 'Penerimaan manual, scan, dan packing, termasuk mutasi internal', ['fg_stok_bpb', 'fg_stok_bpb_scan', 'fg_stok_penerimaan_packing']],
                    ['Pengeluaran', 'Semua pengeluaran, termasuk mutasi internal', ['fg_stok_bppb']],
                    ['Mutasi Detail', 'Saldo per barang, grade, lokasi, dan karton', ['fg_stok_bpb', 'fg_stok_bpb_scan', 'fg_stok_penerimaan_packing', 'fg_stok_bppb']],
                    ['Mutasi Global: Transit', 'Barang yang dikirim ke gudang stok dan belum diterima', ['output_reject_out_detail', 'bppb', 'packing_out_gudang_stok', 'wip_adjustment']],
                    ['Mutasi Global: Gudang Stok', 'Barang di gudang stok per WS, style, color, dan size', ['fg_stok_bpb', 'fg_stok_bpb_scan', 'fg_stok_penerimaan_packing', 'fg_stok_bppb']],
                ],
                'simpan' => 'Pilih jenis laporan dan tanggalnya, lalu klik Tampilkan. Hasilnya bisa di-export ke Excel.',
                'hitung' => [
                    'Saldo Akhir = Saldo Awal + Masuk – Keluar.',
                    'Transit = Barang dikirim ke gudang stok – Barang diterima + Adjustment.',
                ],
                'catatan' => [
                    'Mutasi Global dihitung mulai 1 Mei 2026. Jangan pilih tanggal awal sebelum itu.',
                    'Mutasi Global tidak menampilkan mutasi internal, jadi total masuk dan keluarnya bisa berbeda dari Mutasi Detail.',
                    'Penerimaan bersumber QC REJECT belum dihitung di Mutasi Global.',
                    'Barang scan yang belum diberi lokasi sudah muncul di laporan, dengan lokasi kosong.',
                ],
            ],
        ];
    }

    private function menuTools()
    {
        return [
            [
                'id' => 'stock-opname',
                'warna' => '#059669',
                'latar' => '#ecfdf5',
                'nama' => 'Stock Opname',
                'icon' => 'fa-solid fa-clipboard-list',
                'route' => 'opname-fg-stock',
                'fungsi' => 'Mencatat hasil hitung fisik barang jadi per pallet dan karton, lalu mencetak QR kartonnya.',
                'sumber' => [
                    ['Daftar opname', 'Opname sesuai tanggal', ['fg_stok_opname_header', 'fg_stok_opname_detail']],
                    ['Pilihan karton dan pallet', 'Data master, bisa ditambah dari halaman ini', ['fg_stok_master_carton', 'fg_stok_master_pallet']],
                    ['Buyer, WS, color, dan size', 'Master WS', ['master_sb_ws']],
                    ['Grade', 'Data master', ['fg_stok_master_grade']],
                ],
                'simpan' => 'Klik New, isi periode dan tanggal. Pilih karton dan pallet, klik Isi Item, lalu masukkan barang dan qty-nya. Klik Finish & Cetak QR di tiap karton. Setelah semua karton CLOSED, selesaikan opname-nya.',
                'tabel_simpan' => ['fg_stok_opname_header', 'fg_stok_opname_detail', 'fg_stok_master_carton', 'fg_stok_master_pallet'],
                'dipakai' => 'Acuan Stock Opname per Carton dan Check QR Carton.',
                'hitung' => [
                    'Total Qty = jumlah qty semua barang di opname tersebut.',
                ],
                'catatan' => [
                    'Hasil opname tidak mengubah saldo di laporan mutasi.',
                    'Tanggal opname harus di bulan yang sama dengan periodenya.',
                    'Satu karton hanya boleh ada di satu pallet dalam opname yang sama.',
                    'Karton yang sudah CLOSED tidak bisa diubah. Hanya superadmin dan accounting yang bisa membukanya lagi.',
                ],
            ],
            [
                'id' => 'stock-opname-per-carton',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'Stock Opname per Carton',
                'icon' => 'fa-solid fa-boxes-stacked',
                'route' => 'opname-carton-fg-stock',
                'fungsi' => 'Mencocokkan isi karton dengan opname terakhir. Cukup scan pallet dan karton, lalu ubah qty yang berbeda.',
                'sumber' => [
                    ['Daftar opname per carton', 'Opname yang periodenya masuk rentang tanggal', ['fg_stok_opname_carton_header', 'fg_stok_opname_carton_detail']],
                    ['Qty sistem dan isi karton', 'Stock Opname terakhir saat opname ini dibuat', ['fg_stok_opname_header', 'fg_stok_opname_detail']],
                    ['No. pallet', 'Master pallet', ['fg_stok_master_pallet']],
                    ['Item tambahan', 'Master WS dan master grade', ['master_sb_ws', 'fg_stok_master_grade']],
                ],
                'simpan' => 'Klik New dan isi periodenya. Scan pallet, lalu scan karton. Ubah qty fisik yang berbeda, tambahkan item yang belum terdaftar, lalu simpan. Klik Selesai jika semua karton sudah diperiksa.',
                'tabel_simpan' => ['fg_stok_opname_carton_header', 'fg_stok_opname_carton_detail'],
                'dipakai' => 'Dashboard opname dan Export Excel di menu ini.',
                'hitung' => [
                    'Selisih = Qty Fisik – Qty Sistem.',
                ],
                'catatan' => [
                    'Qty sistem berasal dari Stock Opname terakhir, bukan dari saldo laporan mutasi.',
                    'Periode tidak boleh bertumpuk dengan opname per carton yang lain.',
                    'Karton yang sudah disimpan tidak bisa di-scan lagi. Untuk koreksi, hapus dari daftar lalu scan ulang.',
                    'Setelah Selesai, opname tidak bisa diubah. Cek dulu daftar karton yang belum di-scan di Dashboard.',
                ],
            ],
            [
                'id' => 'check-qr-carton',
                'warna' => '#7c3aed',
                'latar' => '#f5f3ff',
                'nama' => 'Check QR Carton',
                'icon' => 'fa-solid fa-magnifying-glass',
                'route' => 'cek-qr-carton-opname-fg-stock',
                'fungsi' => 'Melihat isi karton, pallet, dan qty-nya dengan scan QR.',
                'sumber' => [
                    ['Isi karton', 'Stock Opname terakhir', ['fg_stok_opname_header', 'fg_stok_opname_detail']],
                    ['Buyer, WS, style, color, dan size', 'Master WS', ['master_sb_ws']],
                ],
                'simpan' => 'Scan QR karton dengan scanner atau kamera, atau ketik no. karton lalu klik Cek.',
                'hitung' => [
                    'Total Qty = jumlah qty semua barang di karton tersebut.',
                ],
                'catatan' => [
                    'Menu ini hanya untuk melihat, tidak mengubah data.',
                    'Isinya sesuai opname terakhir. Barang yang masuk atau keluar setelah opname belum terlihat.',
                    'Karton yang tidak ada di opname terakhir tidak ditemukan.',
                ],
            ],
        ];
    }
}
