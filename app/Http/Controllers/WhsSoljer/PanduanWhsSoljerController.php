<?php

namespace App\Http\Controllers\WhsSoljer;

use App\Http\Controllers\Controller;
use PDF;

class PanduanWhsSoljerController extends Controller
{
    public function index()
    {
        return view('panduan.index', ['page' => '', 'brandRoute' => 'all-tools', 'containerFluid' => true, 'nama' => 'Whs Soljer', 'groups' => $this->groups()]);
    }

    public function exportPdf()
    {
        $pdf = PDF::loadView('panduan.pdf', ['nama' => 'Whs Soljer', 'groups' => $this->groups()])->setPaper('a4', 'portrait');

        return $pdf->download('panduan-whs-soljer.pdf');
    }

    /**
     * Isi panduan per menu navbar Whs Soljer. Tampilannya memakai view panduan bersama (views/panduan),
     * susunan datanya dijelaskan di PanduanSewingController::groups()
     */
    private function groups()
    {
        return [
            ['id' => 'master', 'nama' => 'Master', 'menus' => $this->menuMaster()],
            ['id' => 'penerimaan', 'nama' => 'Penerimaan', 'menus' => $this->menuPenerimaan()],
            ['id' => 'pengeluaran', 'nama' => 'Pengeluaran', 'menus' => $this->menuPengeluaran()],
            ['id' => 'laporan', 'nama' => 'Laporan', 'menus' => $this->menuLaporan()],
            ['id' => 'dashboard', 'nama' => 'Dashboard', 'menus' => $this->menuDashboard()],
        ];
    }

    private function menuMaster()
    {
        return [
            [
                'id' => 'master-barang',
                'warna' => '#4f46e5',
                'latar' => '#eef2ff',
                'nama' => 'Master Barang',
                'icon' => 'fa-solid fa-boxes-stacked',
                'route' => 'master-barang-per-kategori',
                'fungsi' => 'Melihat stok barang saat ini per kategori, beserta riwayat masuk dan keluarnya.',
                'sumber' => [
                    ['Stok fabric', 'Penerimaan dan pengeluaran fabric', ['penerimaan_gudang_inputan_detail', 'pengeluaran_gudang_inputan_detail']],
                    ['Stok accesories', 'Penerimaan dan pengeluaran accesories', ['penerimaan_gudang_inputan_accesories_detail', 'pengeluaran_gudang_inputan_accesories_detail']],
                    ['Stok FG', 'Penerimaan dan pengeluaran FG', ['penerimaan_gudang_inputan_fg_detail', 'pengeluaran_gudang_inputan_fg_detail']],
                ],
                'simpan' => 'Pilih kategori, lalu klik cari. Klik tombol di kolom Action untuk melihat riwayat barang. Stok dan riwayatnya bisa di-export ke Excel.',
                'hitung' => [
                    'Qty = Jumlah diterima – Jumlah yang sudah keluar.',
                    'Accesories juga dihitung dalam KGM dengan cara yang sama.',
                    'Fabric yang sudah dimutasi dihitung di lokasi terakhirnya.',
                ],
                'catatan' => [
                    'Barang tidak ditambah di sini. Isinya datang dari menu Penerimaan.',
                    'Barang yang sudah habis tetap tampil dengan Qty 0.',
                    'Transaksi yang dibatalkan tidak ikut dihitung.',
                    'Riwayat juga mencatat perubahan qty, jadi satu No. BPB bisa muncul lebih dari sekali setelah diedit.',
                ],
            ],
            [
                'id' => 'master-lokasi',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'Master Lokasi',
                'icon' => 'fa-solid fa-location-dot',
                'route' => 'master-lokasi-whs-soljer',
                'fungsi' => 'Melihat daftar lokasi rak dan mencetak labelnya.',
                'sumber' => [
                    ['Daftar lokasi', 'Master lokasi gudang, sama dengan menu Warehouse', ['whs_master_lokasi']],
                    ['Pilihan area', 'Area gudang yang aktif', ['whs_master_area']],
                ],
                'simpan' => 'Pilih area, lalu klik Search. Di kolom Aksi ada dua tombol cetak: label lokasi untuk fabric dan label lokasi untuk FG.',
                'dipakai' => 'Daftar rak di Dashboard Rak.',
                'catatan' => [
                    'Lokasi tidak bisa ditambah atau diedit dari menu ini.',
                    'Lokasi yang nonaktif tidak bisa dicetak. Yang tampil hanya tombol gembok untuk mengaktifkannya lagi.',
                    'Pilihan lokasi di menu Penerimaan dan Mutasi Rak diambil dari daftar lain (masterlokasi), jadi isinya bisa berbeda.',
                ],
            ],
            [
                'id' => 'master-koli',
                'warna' => '#c2410c',
                'latar' => '#fff7ed',
                'nama' => 'Master Koli',
                'icon' => 'fa-solid fa-box',
                'route' => 'master-koli-whs-soljer',
                'fungsi' => 'Mendaftarkan nomor koli untuk barang FG dan mencetak barcodenya.',
                'sumber' => [
                    ['Daftar koli', 'Koli yang dibuat di menu ini', ['whs_master_koli']],
                ],
                'simpan' => 'Klik tombol tambah, isi No Koli dengan angka, lalu klik Simpan. Setelah itu klik tombol barcode untuk mencetak labelnya.',
                'tabel_simpan' => ['whs_master_koli'],
                'dipakai' => 'Barcode barang di Penerimaan dan Pengeluaran FG.',
                'hitung' => [
                    'Kode Koli = WHSKOLI_ diikuti No Koli, misalnya WHSKOLI_12.',
                ],
                'catatan' => [
                    'No Koli tidak boleh sama dengan yang sudah ada.',
                    'Daftarkan koli di sini dulu sebelum menerima FG. Tanpa itu, penerimaannya ditolak.',
                    'Koli yang dihapus tidak bisa dikembalikan. Pastikan tidak sedang dipakai.',
                ],
            ],
        ];
    }

    private function menuPenerimaan()
    {
        return [
            [
                'id' => 'penerimaan-fabric',
                'warna' => '#059669',
                'latar' => '#ecfdf5',
                'nama' => 'Penerimaan Gudang Inputan (FABRIC)',
                'icon' => 'fa-solid fa-scroll',
                'route' => 'penerimaan-gudang-inputan',
                'fungsi' => 'Mencatat fabric yang masuk ke gudang, satu baris untuk satu roll.',
                'sumber' => [
                    ['Daftar penerimaan', 'Penerimaan fabric sesuai tanggal', ['penerimaan_gudang_inputan', 'penerimaan_gudang_inputan_detail']],
                    ['Pilihan lokasi', 'Master lokasi', ['masterlokasi']],
                    ['Pilihan satuan', 'Master pilihan', ['masterpilihan']],
                ],
                'simpan' => 'Klik New dan pilih tanggal. Isi data tiap roll lalu masukkan ke tabel, atau klik Upload untuk mengisi dari Excel. Setelah lengkap, klik Simpan lalu cetak barcodenya dari daftar.',
                'tabel_simpan' => ['penerimaan_gudang_inputan', 'penerimaan_gudang_inputan_detail', 'penerimaan_gudang_inputan_history'],
                'dipakai' => 'Pengeluaran fabric, Mutasi Rak, Master Barang, Dashboard Rak, dan laporan.',
                'hitung' => [
                    'No. BPB = WHS/F/IN/bulan tahun/nomor urut. Nomor urut mulai lagi tiap bulan.',
                    'Barcode dibuat otomatis per roll: WF + tahun bulan + nomor urut.',
                ],
                'catatan' => [
                    'Semua kolom wajib diisi kecuali keterangan.',
                    'Isi Excel tidak diperiksa sistem. Pakai Contoh Upload, dan tulis lokasi serta satuan sama persis dengan pilihannya.',
                    'Roll yang sudah dikeluarkan tidak bisa diubah. Penerimaan yang salah satu rollnya sudah keluar tidak bisa dibatalkan.',
                    'Baris kuning berasal dari Mutasi Rak. Ubah atau batalkan dari menu Mutasi Rak.',
                ],
            ],
            [
                'id' => 'penerimaan-accesories',
                'warna' => '#0891b2',
                'latar' => '#ecfeff',
                'nama' => 'Penerimaan Gudang Inputan (ACCESORIES)',
                'icon' => 'fa-solid fa-puzzle-piece',
                'route' => 'penerimaan-gudang-inputan-accesories',
                'fungsi' => 'Mencatat accesories yang masuk ke gudang, dalam qty dan KGM.',
                'sumber' => [
                    ['Daftar penerimaan', 'Penerimaan accesories sesuai tanggal', ['penerimaan_gudang_inputan_accesories', 'penerimaan_gudang_inputan_accesories_detail']],
                    ['Pilihan lokasi', 'Master lokasi', ['masterlokasi']],
                    ['Pilihan satuan', 'Master pilihan', ['masterpilihan']],
                ],
                'simpan' => 'Klik New. Isi data tiap box lalu masukkan ke tabel, atau klik Upload untuk mengisi dari Excel. Setelah lengkap, klik Simpan lalu cetak barcodenya dari daftar.',
                'tabel_simpan' => ['penerimaan_gudang_inputan_accesories', 'penerimaan_gudang_inputan_accesories_detail', 'penerimaan_gudang_inputan_accesories_history'],
                'dipakai' => 'Pengeluaran accesories, Master Barang, dan laporan.',
                'hitung' => [
                    'No. BPB = WHS/A/IN/bulan tahun/nomor urut.',
                    'Barcode dibuat otomatis per baris: WA + tahun bulan + nomor urut.',
                ],
                'catatan' => [
                    'Semua kolom wajib diisi kecuali kode dan keterangan. Qty KGM juga wajib.',
                    'Tanggal yang tersimpan selalu tanggal hari ini, walaupun Tgl BPB diganti.',
                    'Isi Excel tidak diperiksa sistem, jadi cek lagi sebelum disimpan.',
                    'Saat edit, yang bisa diubah hanya Qty dan Qty KGM.',
                    'Kalau salah satu barangnya sudah keluar, penerimaan tidak bisa diedit atau dibatalkan.',
                ],
            ],
            [
                'id' => 'penerimaan-fg',
                'warna' => '#7c3aed',
                'latar' => '#f5f3ff',
                'nama' => 'Penerimaan Gudang Inputan (FG)',
                'icon' => 'fa-solid fa-shirt',
                'route' => 'penerimaan-gudang-inputan-fg',
                'fungsi' => 'Mencatat barang jadi yang masuk ke gudang, dikelompokkan per koli.',
                'sumber' => [
                    ['Daftar penerimaan', 'Penerimaan FG sesuai tanggal', ['penerimaan_gudang_inputan_fg', 'penerimaan_gudang_inputan_fg_detail']],
                    ['Barcode koli', 'Koli yang terdaftar di Master Koli', ['whs_master_koli']],
                    ['Pilihan lokasi', 'Master lokasi', ['masterlokasi']],
                    ['Pilihan satuan', 'Master pilihan', ['masterpilihan']],
                ],
                'simpan' => 'Pastikan No Koli sudah ada di Master Koli. Klik New, isi data barang lalu masukkan ke tabel, atau klik Upload untuk mengisi dari Excel. Setelah lengkap, klik Simpan.',
                'tabel_simpan' => ['penerimaan_gudang_inputan_fg', 'penerimaan_gudang_inputan_fg_detail', 'penerimaan_gudang_inputan_fg_history'],
                'dipakai' => 'Pengeluaran FG, Master Barang, Dashboard Rak, dan laporan.',
                'hitung' => [
                    'No. BPB = WHS/FG/IN/bulan tahun/nomor urut.',
                    'Barcode = Kode Koli. Satu koli boleh berisi beberapa barang.',
                ],
                'catatan' => [
                    'Kalau ada satu No Koli yang belum terdaftar, seluruh penerimaan tidak tersimpan.',
                    'Semua kolom wajib diisi kecuali No WS dan keterangan.',
                    'Tanggal yang tersimpan selalu tanggal hari ini, walaupun Tgl BPB diganti.',
                    'Saat edit, yang bisa diubah hanya Qty. Kalau barangnya sudah ada yang keluar, penerimaan tidak bisa diedit atau dibatalkan.',
                    'Label barcode dicetak dari Master Koli.',
                ],
            ],
            [
                'id' => 'mutasi-rak',
                'warna' => '#db2777',
                'latar' => '#fdf2f8',
                'nama' => 'Mutasi Rak (FABRIC)',
                'icon' => 'fa-solid fa-right-left',
                'route' => 'mutasi-rak',
                'fungsi' => 'Memindahkan roll fabric dari satu lokasi ke lokasi lain.',
                'sumber' => [
                    ['Daftar mutasi', 'Mutasi rak sesuai tanggal', ['mutasi_rak', 'mutasi_rak_detail']],
                    ['Data roll dan sisa stok', 'Penerimaan dan pengeluaran fabric', ['penerimaan_gudang_inputan_detail', 'pengeluaran_gudang_inputan_detail']],
                    ['Pilihan lokasi tujuan', 'Master lokasi', ['masterlokasi']],
                ],
                'simpan' => 'Klik New, isi lokasi tujuan, lalu scan barcode roll. Untuk banyak roll, isi Multi Barcode dengan satu barcode per baris lalu klik Scan Multi Barcode. Setelah lengkap, klik Simpan.',
                'tabel_simpan' => ['mutasi_rak', 'mutasi_rak_detail', 'penerimaan_gudang_inputan', 'penerimaan_gudang_inputan_detail', 'penerimaan_gudang_inputan_history', 'pengeluaran_gudang_inputan', 'pengeluaran_gudang_inputan_detail', 'pengeluaran_gudang_inputan_history'],
                'dipakai' => 'Lokasi dan stok fabric di Master Barang dan laporan.',
                'hitung' => [
                    'Seluruh sisa stok roll ikut pindah.',
                    'Sistem otomatis membuat satu pengeluaran dari lokasi asal dan satu penerimaan di lokasi tujuan.',
                ],
                'catatan' => [
                    'Roll yang sudah pernah dimutasi tidak bisa dimutasi lagi. Saat discan muncul pesan barcode tidak ditemukan.',
                    'Mutasi yang rollnya sudah dikeluarkan dari lokasi tujuan tidak bisa diedit atau dibatalkan.',
                    'Menghapus roll lewat edit tidak mengembalikan stoknya ke lokasi asal. Untuk mengembalikan, batalkan mutasinya.',
                    'Lokasi tujuan bisa diketik bebas, jadi pilih dari daftar supaya tulisannya sama.',
                ],
            ],
        ];
    }

    private function menuPengeluaran()
    {
        return [
            [
                'id' => 'pengeluaran-fabric',
                'warna' => '#c2410c',
                'latar' => '#fff7ed',
                'nama' => 'Pengeluaran Gudang Inputan (FABRIC)',
                'icon' => 'fa-solid fa-truck-ramp-box',
                'route' => 'pengeluaran-gudang-inputan',
                'fungsi' => 'Mencatat fabric yang keluar dari gudang dengan scan barcode roll.',
                'sumber' => [
                    ['Daftar pengeluaran', 'Pengeluaran fabric sesuai tanggal', ['pengeluaran_gudang_inputan', 'pengeluaran_gudang_inputan_detail']],
                    ['Data roll', 'Penerimaan fabric yang terakhir untuk barcode itu', ['penerimaan_gudang_inputan_detail']],
                ],
                'simpan' => 'Klik New dan pilih tanggal. Scan barcode roll, isi Qty Out dan tujuan, lalu klik Simpan.',
                'tabel_simpan' => ['pengeluaran_gudang_inputan', 'pengeluaran_gudang_inputan_detail', 'pengeluaran_gudang_inputan_history'],
                'dipakai' => 'Master Barang, Dashboard Rak, dan laporan.',
                'hitung' => [
                    'Qty = Jumlah diterima di lokasi terakhir – Jumlah yang sudah keluar dari lokasi itu.',
                    'No. BPB = WHS/F/OUT/bulan tahun/nomor urut.',
                ],
                'catatan' => [
                    'Qty Out otomatis terisi seluruh sisa stok. Ubah kalau hanya keluar sebagian.',
                    'Qty Out tidak boleh lebih besar dari Qty.',
                    'Saat edit, yang bisa diubah hanya Qty Out dan tujuan. Kalau dibatalkan, stoknya kembali.',
                    'Pengeluaran yang dibuat otomatis oleh Mutasi Rak hanya bisa diubah dari menu Mutasi Rak.',
                ],
            ],
            [
                'id' => 'pengeluaran-accesories',
                'warna' => '#dc2626',
                'latar' => '#fef2f2',
                'nama' => 'Pengeluaran Gudang Inputan (ACCESORIES)',
                'icon' => 'fa-solid fa-dolly',
                'route' => 'pengeluaran-gudang-inputan-accesories',
                'fungsi' => 'Mencatat accesories yang keluar dari gudang, dalam qty dan KGM.',
                'sumber' => [
                    ['Daftar pengeluaran', 'Pengeluaran accesories sesuai tanggal', ['pengeluaran_gudang_inputan_accesories', 'pengeluaran_gudang_inputan_accesories_detail']],
                    ['Data barang', 'Penerimaan accesories', ['penerimaan_gudang_inputan_accesories_detail']],
                ],
                'simpan' => 'Klik New, scan barcode barang, isi Qty Out dan Qty KGM Out, lalu klik Simpan.',
                'tabel_simpan' => ['pengeluaran_gudang_inputan_accesories', 'pengeluaran_gudang_inputan_accesories_detail', 'pengeluaran_gudang_inputan_accesories_history'],
                'dipakai' => 'Master Barang dan laporan.',
                'hitung' => [
                    'Qty = Jumlah diterima – Jumlah yang sudah keluar.',
                    'Qty KGM = KGM diterima – KGM yang sudah keluar.',
                    'No. BPB = WHS/A/OUT/bulan tahun/nomor urut.',
                ],
                'catatan' => [
                    'Kalau salah satu dari Qty atau KGM sudah habis, barang tidak bisa dikeluarkan lagi. Isi keduanya dengan seimbang.',
                    'Tanggal yang tersimpan selalu tanggal hari ini, walaupun Tgl BPB diganti.',
                    'Saat edit, yang bisa diubah hanya Qty Out dan Qty KGM Out. Kalau dibatalkan, stoknya kembali.',
                ],
            ],
            [
                'id' => 'pengeluaran-fg',
                'warna' => '#7c3aed',
                'latar' => '#f5f3ff',
                'nama' => 'Pengeluaran Gudang Inputan (FG)',
                'icon' => 'fa-solid fa-box-open',
                'route' => 'pengeluaran-gudang-inputan-fg',
                'fungsi' => 'Mencatat barang jadi yang keluar dari gudang dengan scan barcode koli.',
                'sumber' => [
                    ['Daftar pengeluaran', 'Pengeluaran FG sesuai tanggal', ['pengeluaran_gudang_inputan_fg', 'pengeluaran_gudang_inputan_fg_detail']],
                    ['Isi koli', 'Penerimaan FG', ['penerimaan_gudang_inputan_fg_detail']],
                ],
                'simpan' => 'Klik New dan scan barcode koli. Semua barang di koli itu yang masih ada stoknya langsung tampil. Isi Qty Out, hapus barang yang tidak keluar, lalu klik Simpan.',
                'tabel_simpan' => ['pengeluaran_gudang_inputan_fg', 'pengeluaran_gudang_inputan_fg_detail', 'pengeluaran_gudang_inputan_fg_history'],
                'dipakai' => 'Master Barang, Dashboard Rak, dan laporan.',
                'hitung' => [
                    'Qty = Jumlah diterima – Jumlah yang sudah keluar, dihitung per barang di dalam koli.',
                    'No. BPB = WHS/FG/OUT/bulan tahun/nomor urut.',
                ],
                'catatan' => [
                    'Qty Out otomatis terisi seluruh sisa stok, jadi periksa tiap baris sebelum disimpan.',
                    'Tanggal yang tersimpan selalu tanggal hari ini, walaupun Tgl BPB diganti.',
                    'Saat edit, yang bisa diubah hanya Qty Out. Kalau dibatalkan, stoknya kembali.',
                    'Untuk koli yang berisi beberapa barang, cek lagi hasil cetak surat jalannya karena barisnya bisa berulang.',
                ],
            ],
        ];
    }

    private function menuLaporan()
    {
        return [
            [
                'id' => 'laporan-penerimaan',
                'warna' => '#059669',
                'latar' => '#ecfdf5',
                'nama' => 'Penerimaan Per Kategori',
                'icon' => 'fa-solid fa-file-import',
                'route' => 'laporan-penerimaan-per-kategori',
                'fungsi' => 'Melihat rincian barang yang masuk pada periode tertentu.',
                'sumber' => [
                    ['Fabric', 'Penerimaan fabric', ['penerimaan_gudang_inputan', 'penerimaan_gudang_inputan_detail']],
                    ['Accesories', 'Penerimaan accesories', ['penerimaan_gudang_inputan_accesories', 'penerimaan_gudang_inputan_accesories_detail']],
                    ['FG', 'Penerimaan FG', ['penerimaan_gudang_inputan_fg', 'penerimaan_gudang_inputan_fg_detail']],
                ],
                'simpan' => 'Pilih tanggal awal, tanggal akhir, dan kategori, lalu klik cari. Hasilnya bisa di-export ke Excel.',
                'catatan' => [
                    'Tanggal yang dipakai adalah Tgl BPB.',
                    'Penerimaan yang dibatalkan tidak ditampilkan.',
                    'Fabric yang masuk karena Mutasi Rak ikut tampil, walaupun bukan barang baru.',
                ],
            ],
            [
                'id' => 'laporan-pengeluaran',
                'warna' => '#c2410c',
                'latar' => '#fff7ed',
                'nama' => 'Pengeluaran Per Kategori',
                'icon' => 'fa-solid fa-file-export',
                'route' => 'laporan-pengeluaran-per-kategori',
                'fungsi' => 'Melihat rincian barang yang keluar pada periode tertentu.',
                'sumber' => [
                    ['Fabric', 'Pengeluaran fabric, data rollnya dari penerimaan', ['pengeluaran_gudang_inputan', 'pengeluaran_gudang_inputan_detail', 'penerimaan_gudang_inputan_detail']],
                    ['Accesories', 'Pengeluaran accesories, data barangnya dari penerimaan', ['pengeluaran_gudang_inputan_accesories', 'pengeluaran_gudang_inputan_accesories_detail', 'penerimaan_gudang_inputan_accesories_detail']],
                    ['FG', 'Pengeluaran FG, data barangnya dari penerimaan', ['pengeluaran_gudang_inputan_fg', 'pengeluaran_gudang_inputan_fg_detail', 'penerimaan_gudang_inputan_fg_detail']],
                ],
                'simpan' => 'Pilih tanggal awal, tanggal akhir, dan kategori, lalu klik cari. Hasilnya bisa di-export ke Excel.',
                'hitung' => [
                    'Qty = Stok saat barang discan, sebelum dikeluarkan.',
                    'Qty Out = Jumlah yang keluar.',
                ],
                'catatan' => [
                    'Tanggal yang dipakai adalah Tgl BPB.',
                    'Pengeluaran yang dibatalkan tidak ditampilkan.',
                    'Fabric yang keluar karena Mutasi Rak ikut tampil, walaupun barangnya masih di gudang.',
                ],
            ],
            [
                'id' => 'laporan-mutasi',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'Mutasi Per Kategori',
                'icon' => 'fa-solid fa-chart-column',
                'route' => 'laporan-mutasi-per-kategori',
                'fungsi' => 'Melihat saldo awal, pemasukan, pengeluaran, dan saldo akhir per barcode.',
                'sumber' => [
                    ['Fabric', 'Penerimaan dan pengeluaran fabric', ['penerimaan_gudang_inputan_detail', 'pengeluaran_gudang_inputan_detail']],
                    ['Accesories', 'Penerimaan dan pengeluaran accesories', ['penerimaan_gudang_inputan_accesories_detail', 'pengeluaran_gudang_inputan_accesories_detail']],
                    ['FG', 'Penerimaan dan pengeluaran FG', ['penerimaan_gudang_inputan_fg_detail', 'pengeluaran_gudang_inputan_fg_detail']],
                ],
                'simpan' => 'Pilih tanggal awal, tanggal akhir, dan kategori, lalu klik cari. Hasilnya bisa di-export ke Excel.',
                'hitung' => [
                    'Saldo Awal = Semua yang masuk – Semua yang keluar sebelum tanggal awal.',
                    'Saldo Akhir = Saldo Awal + Pemasukan – Pengeluaran.',
                ],
                'catatan' => [
                    'Semua barcode tetap tampil, walaupun tidak ada transaksi di periode itu.',
                    'Mutasi Rak fabric menambah pemasukan dan pengeluaran sama besar, jadi saldo akhirnya tidak berubah.',
                    'Accesories dihitung dari Qty saja, tanpa KGM.',
                    'FG dihitung per koli. Kalau satu koli berisi beberapa item atau warna, tiap barisnya menampilkan jumlah seluruh koli, sehingga TOTAL bisa lebih besar dari stok sebenarnya.',
                ],
            ],
        ];
    }

    private function menuDashboard()
    {
        return [
            [
                'id' => 'dashboard-rak',
                'warna' => '#0f766e',
                'latar' => '#f0fdfa',
                'nama' => 'Dashboard Rak',
                'icon' => 'fa-solid fa-pager',
                'route' => 'dashboard-rak',
                'fungsi' => 'Melihat isi tiap rak untuk fabric dan FG.',
                'sumber' => [
                    ['Daftar rak', 'Master Lokasi', ['whs_master_lokasi']],
                    ['Isi rak fabric', 'Penerimaan dan pengeluaran fabric', ['penerimaan_gudang_inputan_detail', 'pengeluaran_gudang_inputan_detail']],
                    ['Isi rak FG', 'Penerimaan dan pengeluaran FG', ['penerimaan_gudang_inputan_fg_detail', 'pengeluaran_gudang_inputan_fg_detail']],
                ],
                'simpan' => 'Klik ikon di sebelah menu Laporan. Cari raknya, lalu klik FABRIC atau FG. Isi rak terbuka di tab baru. Untuk FG, klik tombol di kolom Action untuk melihat isi koli.',
                'hitung' => [
                    'Jumlah Barang fabric = Jumlah roll yang masih ada stoknya.',
                    'Jumlah Barang FG = Jumlah koli yang masih ada stoknya.',
                ],
                'catatan' => [
                    'Angka Kapasitas saat ini sama dengan Jumlah Barang dan Ruang Kosong selalu 0, jadi belum bisa dipakai untuk melihat sisa tempat.',
                    'Roll yang sudah dimutasi tidak muncul di sini. Lihat lokasinya di Master Barang.',
                    'Barang hanya muncul kalau lokasi di penerimaan sama persis dengan kode raknya.',
                    'Accesories belum ada di dashboard ini.',
                ],
            ],
        ];
    }
}
