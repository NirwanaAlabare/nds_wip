<?php

namespace App\Http\Controllers;

use PDF;

class PanduanAssetManagementController extends Controller
{
    public function index()
    {
        return view('panduan.index', ['page' => '', 'brandRoute' => 'all-tools', 'containerFluid' => true, 'nama' => 'Asset Management', 'groups' => $this->groups()]);
    }

    public function exportPdf()
    {
        $pdf = PDF::loadView('panduan.pdf', ['nama' => 'Asset Management', 'groups' => $this->groups()])->setPaper('a4', 'portrait');

        return $pdf->download('panduan-asset-management.pdf');
    }

    /**
     * Isi panduan per menu navbar Asset Management. Tampilannya memakai view panduan bersama (views/panduan),
     * susunan datanya dijelaskan di PanduanSewingController::groups()
     */
    private function groups()
    {
        return [
            ['id' => 'master-data', 'nama' => 'Master Data', 'menus' => $this->menuMaster()],
            ['id' => 'mesin', 'nama' => 'Mesin', 'menus' => $this->menuMesin()],
            ['id' => 'it', 'nama' => 'IT', 'menus' => $this->menuIt()],
        ];
    }

    private function menuMaster()
    {
        return [
            [
                'id' => 'master-lokasi',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'Master lokasi',
                'icon' => 'fa-solid fa-location-dot',
                'route' => 'asset_master_lokasi',
                'fungsi' => 'Mengatur daftar lokasi mesin: main lokasi, sub lokasi, dan divisi.',
                'sumber' => [
                    ['Data lokasi', 'Diisi manual di menu ini', ['asset_master_main_lokasi', 'asset_master_lokasi_det']],
                ],
                'simpan' => 'Pilih Main Lokasi, isi Sub Lokasi dan Divisi, lalu klik Save. Kalau Main Lokasi belum ada, tambahkan lewat tombol + di sebelahnya.',
                'tabel_simpan' => ['asset_master_main_lokasi', 'asset_master_lokasi_det'],
                'dipakai' => 'Opname Mesin, Mutasi Mesin, Machine Requirement, dan tujuan di Trans Tab.',
                'catatan' => [
                    'Lokasi bisa dihapus walau masih dipakai mesin. Mesinnya akan tampil sebagai belum ada lokasi.',
                    'Sub Lokasi yang sama bisa tersimpan dua kali, jadi cek dulu di tabel sebelum menambah.',
                ],
            ],
            [
                'id' => 'master-rak',
                'warna' => '#059669',
                'latar' => '#ecfdf5',
                'nama' => 'Master Rak',
                'icon' => 'fa-solid fa-warehouse',
                'route' => 'asset_master_rak_sparepart',
                'fungsi' => 'Mengatur rak sparepart dan melihat stok tiap rak.',
                'sumber' => [
                    ['Data rak', 'Diisi manual di menu ini', ['asset_master_rak_spareparts']],
                    ['Stok rak', 'Transaksi masuk dan keluar sparepart', ['asset_penerimaan_spareparts_mesin', 'asset_pengeluaran_spareparts_mesin']],
                    ['Nama barang', 'Master item Signalbit', ['masteritem']],
                ],
                'simpan' => 'Isi Nama Rak, No Rak, dan Deskripsi, lalu klik Save. Buka history rak untuk melihat Stok Saat Ini dan Riwayat Transaksi. Klik Export Stok Global untuk stok semua rak.',
                'tabel_simpan' => ['asset_master_rak_spareparts'],
                'dipakai' => 'Tambah Spareparts dan Pengeluaran Spareparts.',
                'hitung' => [
                    'Stok Saat Ini = Total Masuk – Total Keluar.',
                ],
                'catatan' => [
                    'Nama Rak dan No Rak yang sama tidak bisa disimpan dua kali.',
                    'Rak yang sudah punya transaksi tidak bisa dihapus.',
                ],
            ],
            [
                'id' => 'master-jenis',
                'warna' => '#7c3aed',
                'latar' => '#f5f3ff',
                'nama' => 'Master Jenis',
                'icon' => 'fa-solid fa-tags',
                'route' => 'asset_master_jenis_mesin',
                'fungsi' => 'Mengatur jenis mesin: gabungan jenis, merk, tipe, dan supplier.',
                'sumber' => [
                    ['Jenis dan merk', 'Diisi manual di menu ini', ['asset_master_kd_jenis', 'asset_master_kd_merk']],
                    ['Supplier', 'Master supplier Signalbit', ['mastersupplier']],
                ],
                'simpan' => 'Pilih Jenis dan Merk, isi Tipe, pilih Supplier, lalu klik Save. Jenis atau merk baru ditambahkan lewat tombol + di sebelahnya.',
                'tabel_simpan' => ['asset_master_jenis_mesin', 'asset_master_kd_jenis', 'asset_master_kd_merk'],
                'dipakai' => 'Tambah Mesin (Pembelian), Master Mesin, dan Machine Requirement.',
                'catatan' => [
                    'Kode jenis dan kode merk menjadi awalan kode QR mesin pembelian.',
                    'Kalau sudah ada mesin yang diterima, kode jenis, merk, dan tipe tidak bisa diubah, dan datanya tidak bisa dihapus.',
                ],
            ],
            [
                'id' => 'master-tab',
                'warna' => '#c2410c',
                'latar' => '#fff7ed',
                'nama' => 'Master Tab',
                'icon' => 'fa-solid fa-tablet-screen-button',
                'route' => 'asset_master_tab',
                'fungsi' => 'Mengatur daftar tablet beserta kode RFID dan statusnya.',
                'sumber' => [
                    ['Data tab', 'Diisi manual atau diupload dari Excel', ['asset_master_tab']],
                ],
                'simpan' => 'Klik New lalu isi RFID Code, Line Code, dan Tab Code. Untuk banyak tab, unduh Format Upload lalu klik Upload Data. Tab rusak ditandai lewat tombol Kirim repair di tabel.',
                'tabel_simpan' => ['asset_master_tab', 'asset_trans_tab'],
                'dipakai' => 'Trans Tab, Monitoring Tab, dan Opname Tab.',
                'catatan' => [
                    'RFID Code tidak boleh sama. Upload ditolak kalau ada RFID yang dobel.',
                    'Status IDLE berarti ada di ruangan IT, TAKEN berarti sedang dibawa, REPAIR berarti sedang diperbaiki.',
                    'Tab yang sedang dibawa harus dikembalikan dulu sebelum dikirim repair.',
                    'Hapus Semua menghapus seluruh data tab dan tidak bisa dibatalkan.',
                ],
            ],
        ];
    }

    private function menuMesin()
    {
        return [
            [
                'id' => 'tambah-mesin-pembelian',
                'warna' => '#059669',
                'latar' => '#ecfdf5',
                'nama' => 'Tambah Mesin (Pembelian)',
                'icon' => 'fa-solid fa-plus',
                'route' => 'asset_mesin_tambah',
                'fungsi' => 'Mencatat mesin yang dibeli, per unit, lengkap dengan kode QR.',
                'sumber' => [
                    ['BPB mesin', 'Penerimaan barang di Signalbit', ['bpb', 'masteritem', 'mastersupplier']],
                    ['Jenis, merk, tipe', 'Master Jenis', ['asset_master_jenis_mesin']],
                ],
                'simpan' => 'Klik New, pilih Nomor BPB, pilih barangnya, tentukan Jenis, lalu klik Save. Setelah itu buka detail unit untuk mengisi Serial Number dan Foto. Klik Print QR untuk mencetak stiker. Klik Search untuk melihat transaksi per periode dan Export untuk mengunduhnya.',
                'tabel_simpan' => ['asset_penerimaan_mesin'],
                'dipakai' => 'Master Mesin, stok, opname, mutasi, dan pengeluaran mesin.',
                'hitung' => [
                    'Total = jumlah unit di BPB itu.',
                    'Terisi = jumlah unit yang Serial Number dan Fotonya sudah diisi.',
                ],
                'catatan' => [
                    'Kode QR dibuat otomatis dari kode jenis, kode merk, dan nomor urut.',
                    'Isi Serial Number dan simpan unitnya. Sebelum itu statusnya masih kosong, jadi mesin belum masuk stok dan belum bisa diopname, dimutasi, atau dikeluarkan.',
                    'QR baru bisa dicetak setelah Serial Number dan Foto terisi.',
                    'BPB yang semua unitnya sudah diterima tidak muncul lagi di pilihan.',
                    'Menyimpan ulang data unit mengembalikan statusnya ke IDLE, termasuk mesin yang sedang ACTIVE.',
                    'Inject dipakai untuk mesin tanpa BPB, misalnya koreksi stok.',
                ],
            ],
            [
                'id' => 'tambah-mesin-sewa',
                'warna' => '#0891b2',
                'latar' => '#ecfeff',
                'nama' => 'Tambah Mesin (Sewa)',
                'icon' => 'fa-solid fa-file-contract',
                'route' => 'asset_mesin_sewa',
                'fungsi' => 'Mencatat mesin sewa per unit beserta masa kontraknya.',
                'sumber' => [
                    ['BPB mesin sewa', 'Penerimaan barang di Signalbit', ['bpb', 'masteritem', 'mastersupplier']],
                    ['Kode QR', 'List Kode QR di menu ini', ['asset_master_mesin_sewa_qr']],
                ],
                'simpan' => 'Klik New, pilih Nomor BPB, lalu simpan barangnya. Buka detail unit untuk mengisi QR Code, Serial Number, Foto, Jenis, Merk, Tipe, dan Masa Kontrak. Kode QR dibuat lebih dulu lewat List Kode QR. Klik Search untuk melihat transaksi per periode dan Export untuk mengunduhnya.',
                'tabel_simpan' => ['asset_penerimaan_mesin_sewa', 'asset_master_mesin_sewa_qr'],
                'dipakai' => 'Master Mesin, stok, opname, mutasi, dan cut off mesin sewa.',
                'hitung' => [
                    'Tanggal Akhir Kontrak = Tanggal Terima + Masa Kontrak (hari).',
                ],
                'catatan' => [
                    'Tanggal Terima awalnya mengikuti tanggal BPB dan Masa Kontrak awalnya 30 hari. Keduanya bisa diubah.',
                    'Satu Kode QR hanya untuk satu unit.',
                    'Ikon lonceng menampilkan mesin yang kontraknya berakhir hari ini sampai 2 hari ke depan.',
                    'Isi Jenis dengan kode jenis dari Master Jenis supaya ikut terhitung di Machine Requirement.',
                ],
            ],
            [
                'id' => 'pengeluaran-mesin-pembelian',
                'warna' => '#dc2626',
                'latar' => '#fef2f2',
                'nama' => 'Pengeluaran Mesin (Pembelian)',
                'icon' => 'fa-solid fa-minus',
                'route' => 'asset_mesin_pengeluaran',
                'fungsi' => 'Mencatat mesin pembelian yang diganti, rusak, dibuang, dijual, diretur, atau diservis.',
                'sumber' => [
                    ['Mesin yang bisa dipilih', 'Mesin pembelian berstatus IDLE', ['asset_penerimaan_mesin']],
                    ['Sparepart service', 'Master item Signalbit', ['masteritem']],
                ],
                'simpan' => 'Klik New, centang mesinnya, klik Tambah Terpilih, pilih Status Keluar tiap unit, lalu klik Simpan. Klik Search untuk melihat transaksi per periode dan Export untuk mengunduhnya.',
                'tabel_simpan' => ['asset_pengeluaran_mesin', 'asset_pengeluaran_mesin_service'],
                'dipakai' => 'Status mesin di Master Mesin.',
                'catatan' => [
                    'Hanya mesin berstatus IDLE yang bisa dipilih. Mesin yang sudah dimutasi berstatus ACTIVE, jadi tidak muncul.',
                    'Untuk status SERVICE, sparepart yang dipakai bisa dicatat dari tabel transaksi.',
                    'Catatan sparepart service di sini tidak mengurangi stok rak. Untuk mengurangi stok, pakai Pengeluaran Spareparts.',
                ],
            ],
            [
                'id' => 'pengeluaran-mesin-sewa',
                'warna' => '#db2777',
                'latar' => '#fdf2f8',
                'nama' => 'Pengeluaran Mesin Cutt Off (Sewa)',
                'icon' => 'fa-solid fa-right-from-bracket',
                'route' => 'asset_mesin_sewa_pengeluaran',
                'fungsi' => 'Mencatat mesin sewa yang dihentikan sewanya.',
                'sumber' => [
                    ['Mesin yang bisa dipilih', 'Mesin sewa yang belum cut off dan kontraknya belum lewat', ['asset_penerimaan_mesin_sewa']],
                    ['Supplier dan nama mesin', 'Penerimaan barang di Signalbit', ['bpb', 'mastersupplier', 'masteritem']],
                ],
                'simpan' => 'Klik New, pilih Mesin, klik Add untuk tiap unit, lalu klik Simpan. Klik Search untuk melihat transaksi per periode dan Export untuk mengunduhnya.',
                'tabel_simpan' => ['asset_pengeluaran_mesin_sewa'],
                'dipakai' => 'Status mesin sewa di Master Mesin.',
                'catatan' => [
                    'Setelah disimpan, status mesin menjadi CUT OFF dan tidak dihitung stok lagi.',
                    'Mesin yang Tanggal Akhir Kontraknya sudah lewat tidak muncul di pilihan. Perbarui dulu Masa Kontraknya di Tambah Mesin (Sewa).',
                ],
            ],
            [
                'id' => 'stok-mesin',
                'warna' => '#4f46e5',
                'latar' => '#eef2ff',
                'nama' => 'Stok Mesin Per Area, Jenis dan Status',
                'icon' => 'fa-solid fa-chart-pie',
                'route' => 'asset_mesin_report_stok_jenis_area',
                'fungsi' => 'Melihat jumlah mesin per area, jenis, status, dan kepemilikan.',
                'sumber' => [
                    ['Unit mesin', 'Mesin pembelian dan mesin sewa', ['asset_penerimaan_mesin', 'asset_penerimaan_mesin_sewa']],
                    ['Jenis dan merk', 'Master Jenis', ['asset_master_jenis_mesin', 'asset_master_kd_jenis']],
                    ['Lokasi', 'Master Lokasi', ['asset_master_lokasi_det', 'asset_master_main_lokasi']],
                ],
                'simpan' => 'Buka menunya, datanya langsung tampil. Klik salah satu angka atau baris untuk melihat Detail Unit Mesin.',
                'hitung' => [
                    'Mesin pembelian yang dihitung berstatus ACTIVE, IDLE, dan BREAKDOWN.',
                    'Mesin sewa yang dihitung berstatus ACTIVE dan IDLE.',
                ],
                'catatan' => [
                    'Mesin tanpa lokasi masuk ke Belum didata lokasinya.',
                    'Mesin berstatus SERVICE tidak dihitung di sini, tetapi masih dihitung di Master Mesin, jadi totalnya bisa berbeda.',
                ],
            ],
            [
                'id' => 'master-mesin',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'Master Mesin',
                'icon' => 'fa-solid fa-list',
                'route' => 'asset_mesin_master',
                'fungsi' => 'Melihat semua mesin pembelian dan sewa, per jenis atau per unit.',
                'sumber' => [
                    ['Unit mesin', 'Mesin pembelian dan mesin sewa', ['asset_penerimaan_mesin', 'asset_penerimaan_mesin_sewa']],
                    ['Tanggal keluar', 'Transaksi pengeluaran', ['asset_pengeluaran_mesin', 'asset_pengeluaran_mesin_sewa']],
                    ['Supplier dan kode barang', 'Data Signalbit', ['bpb', 'mastersupplier', 'masteritem']],
                    ['Lokasi', 'Master Lokasi', ['asset_master_lokasi_det', 'asset_master_main_lokasi']],
                ],
                'simpan' => 'Pilih filter Sumber, Jenis, Merk, Supplier, Lokasi, atau Status. Pilih tampilan Per Jenis atau List Detail, lalu klik Export Excel kalau perlu.',
                'hitung' => [
                    'Total Unit = Masuk – Keluar.',
                    'Keluar untuk mesin pembelian = unit berstatus REPLACE, DISPOSE, SELL, dan RETUR.',
                    'Keluar untuk mesin sewa = unit berstatus CUT OFF.',
                ],
                'catatan' => [
                    'BREAKDOWN dan SERVICE masih dihitung stok karena mesinnya masih milik sendiri.',
                    'Menu ini hanya untuk melihat data. Untuk mengubahnya, buka menu tambah, mutasi, atau pengeluaran.',
                ],
            ],
            [
                'id' => 'opname-mesin',
                'warna' => '#0f766e',
                'latar' => '#f0fdfa',
                'nama' => 'Opname Mesin',
                'icon' => 'fa-solid fa-clipboard-check',
                'route' => 'asset_mesin_opname',
                'fungsi' => 'Mengecek fisik mesin di lapangan dengan scan QR per lokasi.',
                'sumber' => [
                    ['Data opname', 'Hasil scan di menu ini', ['asset_stok_opname_header_mesin', 'asset_stok_opname_mesin']],
                    ['Unit mesin', 'Mesin pembelian dan mesin sewa', ['asset_penerimaan_mesin', 'asset_penerimaan_mesin_sewa']],
                    ['Lokasi', 'Master Lokasi', ['asset_master_lokasi_det', 'asset_master_main_lokasi']],
                ],
                'simpan' => 'Klik New, isi periode, lalu klik Simpan & Mulai Scan. Pilih Lokasi, kemudian scan QR mesinnya dengan scanner atau kamera. Lihat hasilnya lewat tombol List Mesin di tabel.',
                'tabel_simpan' => ['asset_stok_opname_header_mesin', 'asset_stok_opname_mesin'],
                'dipakai' => 'Lokasi mesin di Master Mesin, kalau hasilnya diterapkan.',
                'hitung' => [
                    'Sesuai = lokasi hasil scan sama dengan lokasi mesin di sistem.',
                    'Tidak Sesuai = lokasinya berbeda.',
                ],
                'catatan' => [
                    'Satu mesin hanya bisa discan sekali dalam satu No SO.',
                    'Scan opname belum mengubah lokasi mesin. Lokasi baru berubah setelah hasilnya diterapkan, dan itu tidak bisa dibatalkan.',
                    'Hanya user tertentu yang bisa menerapkan hasil, dan hanya untuk SO terbaru.',
                ],
            ],
            [
                'id' => 'mutasi-mesin',
                'warna' => '#c2410c',
                'latar' => '#fff7ed',
                'nama' => 'Mutasi Mesin',
                'icon' => 'fa-solid fa-right-left',
                'route' => 'asset_mesin_mutasi',
                'fungsi' => 'Memindahkan mesin ke lokasi lain dan melihat sebaran mesin.',
                'sumber' => [
                    ['Unit mesin', 'Mesin pembelian dan mesin sewa', ['asset_penerimaan_mesin', 'asset_penerimaan_mesin_sewa']],
                    ['Lokasi', 'Master Lokasi', ['asset_master_lokasi_det', 'asset_master_main_lokasi']],
                    ['Riwayat mutasi', 'Mutasi sebelumnya', ['asset_mutasi_mesin_hist']],
                ],
                'simpan' => 'Klik Mutasi Baru, pilih Lokasi Tujuan, lalu scan QR mesinnya dengan scanner atau kamera. Lokasi asal terbaca otomatis.',
                'tabel_simpan' => ['asset_mutasi_mesin_hist'],
                'dipakai' => 'Lokasi dan status mesin di Master Mesin dan laporan stok.',
                'catatan' => [
                    'Setelah discan, lokasi mesin langsung berubah dan statusnya menjadi ACTIVE, termasuk yang tadinya IDLE atau BREAKDOWN.',
                    'Kalau mesin sudah ada di lokasi tujuan, tidak dicatat sebagai mutasi.',
                    'Mesin yang sudah dikeluarkan atau cut off tidak bisa dimutasi.',
                ],
            ],
            [
                'id' => 'machine-requirement',
                'warna' => '#7c3aed',
                'latar' => '#f5f3ff',
                'nama' => 'Machine Requirement',
                'icon' => 'fa-solid fa-list-check',
                'route' => 'asset_mesin_requirement',
                'fungsi' => 'Merencanakan kebutuhan mesin per style dan line, lalu membandingkannya dengan stok.',
                'sumber' => [
                    ['Style', 'Data worksheet', ['master_sb_ws']],
                    ['Line', 'Master Lokasi', ['asset_master_lokasi_det']],
                    ['Jenis mesin', 'Master Jenis', ['asset_master_kd_jenis']],
                    ['Stok', 'Mesin pembelian dan mesin sewa', ['asset_penerimaan_mesin', 'asset_penerimaan_mesin_sewa']],
                ],
                'simpan' => 'Klik New, isi Tgl. Plan, Style, Line, dan Kebutuhan Mesin, lalu klik Simpan. Klik Preview untuk melihat kebutuhan dan sisa stok dalam satu periode.',
                'tabel_simpan' => ['asset_mesin_req'],
                'hitung' => [
                    'Total Stok = mesin pembelian ACTIVE, IDLE, BREAKDOWN + mesin sewa ACTIVE, IDLE.',
                    'Pemakaian = jumlah mesin di hari paling sibuk dalam periode itu.',
                    'Sisa = Total Stok – Pemakaian.',
                ],
                'catatan' => [
                    'Kalau kebutuhan melebihi stok, muncul peringatan, tetapi datanya tetap bisa disimpan.',
                    'Mesin sewa hanya terhitung kalau isian Jenisnya sama dengan kode jenis di master.',
                    'Periode Preview paling lama 62 hari.',
                ],
            ],
            [
                'id' => 'tambah-spareparts',
                'warna' => '#0891b2',
                'latar' => '#ecfeff',
                'nama' => 'Tambah Spareparts (Pembelian)',
                'icon' => 'fa-solid fa-screwdriver-wrench',
                'route' => 'asset_mesin_spareparts_tambah',
                'fungsi' => 'Mencatat sparepart yang masuk ke rak.',
                'sumber' => [
                    ['BPB sparepart', 'Penerimaan barang di Signalbit', ['bpb', 'masteritem', 'mastersupplier']],
                    ['Rak', 'Master Rak', ['asset_master_rak_spareparts']],
                ],
                'simpan' => 'Klik New, pilih Nomor BPB, pilih barangnya, tentukan Rak dan Qty, lalu klik Save. Klik Tambah Rak kalau barangnya dibagi ke beberapa rak. Klik Search untuk melihat transaksi per periode dan Export untuk mengunduhnya.',
                'tabel_simpan' => ['asset_penerimaan_spareparts_mesin'],
                'dipakai' => 'Stok di Master Rak dan Pengeluaran Spareparts.',
                'hitung' => [
                    'Selisih = Qty BPB – qty yang sudah diterima.',
                ],
                'catatan' => [
                    'Total qty di semua rak tidak boleh melebihi sisa yang belum diterima.',
                    'BPB yang sudah diterima semua tidak muncul lagi di pilihan.',
                ],
            ],
            [
                'id' => 'pengeluaran-spareparts',
                'warna' => '#dc2626',
                'latar' => '#fef2f2',
                'nama' => 'Pengeluaran Spareparts (Pembelian)',
                'icon' => 'fa-solid fa-toolbox',
                'route' => 'asset_mesin_spareparts_pengeluaran',
                'fungsi' => 'Mencatat sparepart yang dipakai untuk mesin.',
                'sumber' => [
                    ['Stok sparepart', 'Transaksi masuk dan keluar sparepart', ['asset_penerimaan_spareparts_mesin', 'asset_pengeluaran_spareparts_mesin']],
                    ['Unit mesin', 'Mesin pembelian', ['asset_penerimaan_mesin']],
                    ['Mekanik', 'Karyawan aktif departemen Mechanic di HRIS', ['employee_atribut']],
                ],
                'simpan' => 'Klik New, pilih Sparepart, Rak, Unit Mesin, dan Mekanik, isi Qty, lalu klik Tambah. Setelah semua masuk daftar, klik Simpan. Klik Search untuk melihat transaksi per periode dan Export untuk mengunduhnya.',
                'tabel_simpan' => ['asset_pengeluaran_spareparts_mesin'],
                'dipakai' => 'Stok di Master Rak.',
                'hitung' => [
                    'Stok tersedia = Total masuk – Total keluar di rak itu.',
                ],
                'catatan' => [
                    'Stok diambil dari BPB yang paling lama masuk. Satu baris bisa tercatat menjadi beberapa baris kalau stoknya dari BPB berbeda.',
                    'Kalau stok satu baris tidak cukup, periksa tabel transaksi sebelum menyimpan ulang, karena baris sebelumnya bisa sudah tersimpan.',
                    'Mesin sewa tidak ada di pilihan Unit Mesin.',
                ],
            ],
        ];
    }

    private function menuIt()
    {
        return [
            [
                'id' => 'trans-tab',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'Trans Tab',
                'icon' => 'fa-solid fa-tablet-screen-button',
                'route' => 'asset_trans_tab',
                'fungsi' => 'Mencatat tablet yang diambil dan dikembalikan dengan scan RFID.',
                'sumber' => [
                    ['Data tab', 'Master Tab', ['asset_master_tab']],
                    ['Tujuan', 'Main lokasi di Master Lokasi', ['asset_master_main_lokasi']],
                    ['Karyawan', 'Karyawan di HRIS', ['employee_atribut']],
                ],
                'simpan' => 'Pilih Ambil atau Kembalikan, isi ID Card Karyawan kalau ada, lalu scan tag. Untuk Ambil, pilih juga Tujuan. Terakhir klik tombol simpan di bawah.',
                'tabel_simpan' => ['asset_trans_tab'],
                'dipakai' => 'Status tab di Master Tab, Monitoring Tab, dan Opname Tab.',
                'catatan' => [
                    'Tab yang diambil berstatus TAKEN. Setelah dikembalikan, statusnya IDLE dan lokasinya IT.',
                    'Tab yang sedang dibawa atau repair tidak bisa diambil.',
                    'Kalau ada satu tag yang tidak valid, semua tag di transaksi itu batal disimpan.',
                    'ID Card belum wajib diisi, tetapi tanpa itu nama pembawanya tidak tercatat.',
                ],
            ],
            [
                'id' => 'monitoring-tab',
                'warna' => '#059669',
                'latar' => '#ecfdf5',
                'nama' => 'Monitoring Tab',
                'icon' => 'fa-solid fa-display',
                'route' => 'asset_monitoring_tab',
                'fungsi' => 'Melihat tablet yang sedang dibawa dan riwayat semua transaksinya.',
                'sumber' => [
                    ['Status tab', 'Master Tab', ['asset_master_tab']],
                    ['Transaksi', 'Trans Tab, repair, dan koreksi opname', ['asset_trans_tab']],
                    ['Nama karyawan', 'Karyawan di HRIS', ['employee_atribut']],
                ],
                'simpan' => 'Buka Sedang Dibawa untuk melihat siapa yang membawa tab. Buka Riwayat untuk melihat transaksi per tanggal, aksi, dan tipe. Klik Export untuk mengunduhnya.',
                'hitung' => [
                    'Lama = waktu sekarang – waktu tab diambil.',
                ],
                'catatan' => [
                    'Tab yang dibawa 12 jam atau lebih ditandai belum kembali.',
                    'Riwayat awalnya menampilkan 7 hari terakhir.',
                ],
            ],
            [
                'id' => 'opname-tab',
                'warna' => '#7c3aed',
                'latar' => '#f5f3ff',
                'nama' => 'Opname Tab',
                'icon' => 'fa-solid fa-clipboard-check',
                'route' => 'asset_opname_tab',
                'fungsi' => 'Mencocokkan tablet di ruangan IT dengan status di sistem.',
                'sumber' => [
                    ['Data tab', 'Master Tab', ['asset_master_tab']],
                    ['Pembawa tab', 'Trans Tab', ['asset_trans_tab']],
                ],
                'simpan' => 'Scan semua tag di ruangan, lalu periksa hasilnya. Kalau ada tab yang tercatat dibawa padahal ada di ruangan, klik Catat sudah kembali. Terakhir klik Simpan Hasil Opname.',
                'tabel_simpan' => ['asset_opname_tab', 'asset_opname_tab_det'],
                'dipakai' => 'Monitoring Tab, kalau ada koreksi pengembalian.',
                'hitung' => [
                    'Harus ada di ruangan = tab berstatus IDLE.',
                    'Belum terbaca = tab IDLE yang tag-nya tidak ikut discan.',
                ],
                'catatan' => [
                    'Simpan Hasil Opname tidak mengubah status tab. Yang mengubah status hanya Catat sudah kembali.',
                    'Hasil dihitung dari status terbaru saat disimpan, jadi bisa sedikit berbeda dari yang tampil saat scan.',
                ],
            ],
        ];
    }
}
