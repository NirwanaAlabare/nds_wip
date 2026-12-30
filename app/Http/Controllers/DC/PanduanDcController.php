<?php

namespace App\Http\Controllers\DC;

use App\Http\Controllers\Controller;
use PDF;

class PanduanDcController extends Controller
{
    public function index()
    {
        return view('panduan.index', ['page' => '', 'brandRoute' => 'all-tools', 'containerFluid' => true, 'nama' => 'DC', 'groups' => $this->groups()]);
    }

    public function exportPdf()
    {
        $pdf = PDF::loadView('panduan.pdf', ['nama' => 'DC', 'groups' => $this->groups()])->setPaper('a4', 'portrait');

        return $pdf->download('panduan-dc.pdf');
    }

    /**
     * Isi panduan per menu navbar DC. Tampilannya memakai view panduan bersama (views/panduan),
     * susunan datanya dijelaskan di PanduanSewingController::groups()
     */
    private function groups()
    {
        return [
            ['id' => 'dc', 'nama' => 'DC', 'menus' => $this->menuDc()],
            ['id' => 'secondary', 'nama' => 'Secondary', 'menus' => $this->menuSecondary()],
            ['id' => 'reject', 'nama' => 'Reject', 'menus' => $this->menuReject()],
            ['id' => 'stok', 'nama' => 'Stok', 'menus' => $this->menuStok()],
            ['id' => 'rak', 'nama' => 'Rak', 'menus' => $this->menuRak()],
            ['id' => 'trolley', 'nama' => 'Trolley', 'menus' => $this->menuTrolley()],
            ['id' => 'loading', 'nama' => 'Loading', 'menus' => $this->menuLoading()],
            ['id' => 'number', 'nama' => 'Number', 'menus' => $this->menuNumber()],
            ['id' => 'report', 'nama' => 'Report', 'menus' => $this->menuReport()],
            ['id' => 'lainnya', 'nama' => 'Lainnya', 'menus' => $this->menuLainnya()],
        ];
    }

    private function menuDc()
    {
        return [
            [
                'id' => 'dc-in',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'DC IN',
                'icon' => 'fa-solid fa-qrcode',
                'route' => 'dc-in',
                'fungsi' => 'Mencatat stocker hasil cutting yang masuk ke DC, sekaligus menentukan tujuannya.',
                'sumber' => [
                    ['Stocker', 'Menu Stocker', ['stocker_input']],
                    ['Part dan tujuan proses', 'Menu Part', ['part_detail', 'part_detail_secondary', 'master_secondary']],
                    ['WS, buyer, style, color, size', 'Data order', ['master_sb_ws']],
                    ['Pilihan rak', 'Master Rak', ['rack_detail']],
                ],
                'simpan' => 'Klik Baru, scan stocker. Lengkapi Tujuan, Tempat, dan Lokasi di List Data, isi Reject atau Replacement bila ada, lalu klik Simpan DC IN.',
                'tabel_simpan' => ['dc_in_input', 'rack_detail_stocker'],
                'dipakai' => 'Secondary, Rak, Trolley, dan Report WIP DC.',
                'hitung' => [
                    'Qty In = Qty Awal – Qty Reject + Qty Replace.',
                ],
                'catatan' => [
                    'Hasil scan masuk ke List Data dulu dan belum tersimpan sebelum klik Simpan DC IN.',
                    'Stocker yang Tujuan, Tempat, atau Lokasinya kosong tidak ikut tersimpan.',
                    'Stocker NON SECONDARY dengan tempat RAK langsung masuk ke stok rak.',
                    'Stocker yang sudah pernah discan bisa discan ulang dan data lamanya diganti, kecuali periodenya sudah ditutup.',
                    'WS yang sudah close order tidak bisa discan.',
                ],
            ],
        ];
    }

    private function menuSecondary()
    {
        return [
            [
                'id' => 'secondary-inhouse-in',
                'warna' => '#7c3aed',
                'latar' => '#f5f3ff',
                'nama' => 'IN Secondary Dalam',
                'icon' => 'fa-solid fa-house-user',
                'route' => 'secondary-inhouse-in',
                'fungsi' => 'Mencatat stocker yang masuk ke proses secondary di dalam pabrik.',
                'sumber' => [
                    ['Stocker dari DC', 'Menu DC IN dengan tujuan SECONDARY DALAM', ['dc_in_input', 'stocker_input']],
                    ['Urutan proses', 'Menu Part', ['part_detail_secondary', 'master_secondary']],
                ],
                'simpan' => 'Klik Baru, scan stocker satu per satu sampai masuk ke tabel, lalu klik Simpan.',
                'tabel_simpan' => ['secondary_inhouse_in_input'],
                'dipakai' => 'OUT Secondary Dalam.',
                'catatan' => [
                    'Stocker harus sudah masuk DC IN.',
                    'Kalau part punya beberapa proses, scan mengikuti urutannya. Proses sebelumnya harus selesai dulu.',
                    'Hasil scan yang belum disimpan tetap ada di tabel milik user yang scan.',
                    'WS yang sudah close order tidak bisa discan.',
                ],
            ],
            [
                'id' => 'secondary-inhouse',
                'warna' => '#db2777',
                'latar' => '#fdf2f8',
                'nama' => 'OUT Secondary Dalam',
                'icon' => 'fa-solid fa-house-user',
                'route' => 'secondary-inhouse',
                'fungsi' => 'Mencatat stocker yang selesai dari proses secondary dalam, beserta reject dan penggantinya.',
                'sumber' => [
                    ['Stocker yang masuk', 'IN Secondary Dalam', ['secondary_inhouse_in_input']],
                    ['Data stocker', 'Menu Stocker', ['stocker_input', 'master_sb_ws']],
                    ['Urutan proses', 'Menu Part', ['part_detail_secondary', 'master_secondary']],
                ],
                'simpan' => 'Klik Baru, scan stocker, isi Reject dan Replacement bila ada, lalu klik Simpan.',
                'tabel_simpan' => ['secondary_inhouse_input'],
                'dipakai' => 'Secondary In, Stocker Ganti Reject, dan Report WIP DC.',
                'hitung' => [
                    'Qty In = Qty Awal – Reject + Replacement.',
                ],
                'catatan' => [
                    'Stocker harus sudah discan di IN Secondary Dalam.',
                    'Satu stocker hanya bisa discan satu kali untuk tiap urutan proses.',
                    'Qty In tidak boleh kurang dari 1.',
                ],
            ],
            [
                'id' => 'secondary-in',
                'warna' => '#0891b2',
                'latar' => '#ecfeff',
                'nama' => 'Secondary In',
                'icon' => 'fa-solid fa-sign-in-alt',
                'route' => 'secondary-in',
                'fungsi' => 'Mencatat stocker yang kembali ke DC setelah proses secondary dalam maupun luar.',
                'sumber' => [
                    ['Dari secondary dalam', 'OUT Secondary Dalam', ['secondary_inhouse_input']],
                    ['Dari secondary luar', 'Menu DC IN dengan tujuan SECONDARY LUAR', ['dc_in_input']],
                    ['Data stocker', 'Menu Stocker', ['stocker_input', 'master_sb_ws']],
                    ['Pilihan rak dan trolley', 'Master Rak dan Master Trolley', ['rack_detail', 'trolley']],
                ],
                'simpan' => 'Klik Baru, scan stocker, isi Reject dan Replacement bila ada, pilih Rak atau Trolley, lalu klik Simpan.',
                'tabel_simpan' => ['secondary_in_input', 'secondary_in_update', 'rack_detail_stocker', 'trolley_stocker'],
                'dipakai' => 'Rak, Trolley, Loading, dan Report WIP DC.',
                'hitung' => [
                    'Qty In = Qty Awal – Reject + Replacement.',
                ],
                'catatan' => [
                    'Tombol Ubah dipakai untuk menambah reject atau replace setelah data tersimpan. Tidak bisa kalau stocker sudah loading.',
                    'Rak dan Trolley hanya tersimpan bila prosesnya sudah yang terakhir.',
                    'Stocker dari secondary dalam harus sudah discan di OUT Secondary Dalam.',
                    'Stocker yang sudah discan di urutan yang sama akan ditolak.',
                ],
            ],
        ];
    }

    private function menuReject()
    {
        return [
            [
                'id' => 'stocker-reject',
                'warna' => '#dc2626',
                'latar' => '#fef2f2',
                'nama' => 'Stocker Ganti Reject',
                'icon' => 'fa-solid fa-ticket',
                'route' => 'stocker-reject',
                'fungsi' => 'Membuat stocker baru untuk panel pengganti yang reject di DC atau secondary.',
                'sumber' => [
                    ['Reject di DC', 'Menu DC IN', ['dc_in_input']],
                    ['Reject secondary dalam', 'OUT Secondary Dalam', ['secondary_inhouse_input']],
                    ['Reject secondary in', 'Secondary In, termasuk perubahannya', ['secondary_in_input', 'secondary_in_update']],
                    ['Stocker asal dan pasangannya', 'Menu Stocker', ['stocker_input']],
                ],
                'simpan' => 'Klik Scan lalu scan stocker yang reject dan pilih prosesnya, atau klik Batch untuk memproses banyak sekaligus. Isi qty, simpan, lalu cetak stockernya.',
                'tabel_simpan' => ['stocker_reject', 'stocker_input'],
                'dipakai' => 'Stocker baru diproses seperti stocker biasa sampai loading.',
                'hitung' => [
                    'Qty Reject = Reject – Replace di proses itu.',
                    'Qty Reject Balance = Qty Reject – Generated Qty.',
                ],
                'catatan' => [
                    'Generated Qty adalah qty yang sudah dibuatkan stocker pengganti.',
                    'Stocker dibuat untuk semua part dalam bundle yang sama, bukan hanya part yang reject.',
                    'Data DC IN untuk stocker baru dibuat otomatis.',
                ],
            ],
        ];
    }

    private function menuStok()
    {
        return [
            [
                'id' => 'stocker-process',
                'warna' => '#4f46e5',
                'latar' => '#eef2ff',
                'nama' => 'Stocker Bundle Process',
                'icon' => 'fa-solid fa-cog',
                'route' => 'stocker-process',
                'fungsi' => 'Melihat perjalanan stocker dari DC IN sampai loading, beserta qty di tiap proses.',
                'sumber' => [
                    ['Stocker', 'Menu Stocker', ['stocker_input']],
                    ['Riwayat DC dan secondary', 'Menu DC IN dan grup Secondary', ['dc_in_input', 'secondary_inhouse_in_input', 'secondary_inhouse_input', 'secondary_in_input', 'secondary_in_update']],
                    ['Trolley dan line', 'Stok Trolley dan Loading Line', ['trolley_stocker', 'loading_line']],
                ],
                'simpan' => 'Pilih Mode Cek, isi ID QR Stocker, lalu klik Cari Data. Hasilnya bisa di-Export Excel.',
                'hitung' => [
                    'Hasil tiap proses = Qty Awal – Reject + Replace.',
                ],
                'catatan' => [
                    'Per Bundle menampilkan semua part dalam bundle yang sama. Single Stocker hanya menampilkan stocker yang dicari, dan bisa diisi beberapa ID sekaligus.',
                    'Menu ini hanya untuk melihat data.',
                ],
            ],
            [
                'id' => 'stok-dc-complete',
                'warna' => '#059669',
                'latar' => '#ecfdf5',
                'nama' => 'Stocker Complete',
                'icon' => 'fa-solid fa-circle-check',
                'route' => 'stock-dc-complete',
                'fungsi' => 'Melihat stok per WS, color, dan size yang semua stockernya sudah masuk DC.',
                'sumber' => [
                    ['Stocker yang sudah masuk DC', 'Menu DC IN', ['dc_in_input']],
                    ['Semua stocker', 'Menu Stocker', ['stocker_input']],
                    ['Part dan form cutting', 'Menu Part', ['part', 'part_form', 'form_cut_input']],
                ],
                'simpan' => 'Atur Tanggal Awal dan Tanggal Akhir, lalu klik tombol cari. Klik tombol di kolom Action untuk melihat rincian stockernya.',
                'hitung' => [
                    'Complete = jumlah stocker yang sudah DC IN sama dengan jumlah stocker keseluruhan.',
                    'Qty = Range Akhir – Range Awal + 1 untuk tiap bundle.',
                ],
                'catatan' => [
                    'Tanggal yang dipakai adalah tanggal transaksi DC IN.',
                    'Qty dihitung dari range stocker, jadi reject dan replace belum mengubah angkanya.',
                    'Stocker dari Form Pieces tidak ikut dihitung.',
                ],
            ],
            [
                'id' => 'stok-dc-incomplete',
                'warna' => '#c2410c',
                'latar' => '#fff7ed',
                'nama' => 'Stocker Incomplete',
                'icon' => 'fa-solid fa-spinner',
                'route' => 'stock-dc-incomplete',
                'fungsi' => 'Melihat stok per WS, color, dan size yang masih punya stocker belum masuk DC.',
                'sumber' => [
                    ['Stocker yang sudah masuk DC', 'Menu DC IN', ['dc_in_input']],
                    ['Semua stocker', 'Menu Stocker', ['stocker_input']],
                    ['Part dan form cutting', 'Menu Part', ['part', 'part_form', 'form_cut_input']],
                ],
                'simpan' => 'Atur Tanggal Awal dan Tanggal Akhir, lalu klik tombol cari. Klik tombol di kolom Action untuk melihat stocker mana yang belum masuk.',
                'hitung' => [
                    'Incomplete = jumlah stocker yang sudah DC IN belum sama dengan jumlah stocker keseluruhan.',
                ],
                'catatan' => [
                    'Tanggal yang dipakai adalah tanggal terakhir stocker berubah, bukan tanggal DC IN.',
                    'Kalau stocker yang kurang sudah discan di DC IN, datanya pindah ke Stocker Complete.',
                ],
            ],
            [
                'id' => 'stok-dc-wip',
                'warna' => '#0f766e',
                'latar' => '#f0fdfa',
                'nama' => 'WIP',
                'icon' => 'fa-solid fa-shuffle',
                'route' => 'stock-dc-wip',
                'fungsi' => 'Melihat ringkasan stok complete dan incomplete per WS dan style.',
                'sumber' => [
                    ['Stocker yang sudah masuk DC', 'Menu DC IN', ['dc_in_input']],
                    ['Semua stocker', 'Menu Stocker', ['stocker_input']],
                    ['Part dan form cutting', 'Menu Part', ['part', 'part_form', 'form_cut_input']],
                ],
                'simpan' => 'Cari WS di tabel, lalu klik tombol di kolom Action untuk melihat rincian per color dan size.',
                'hitung' => [
                    'Stock Complete = qty stocker yang sudah masuk DC.',
                    'Stock Incomplete = qty stocker yang belum masuk DC.',
                ],
                'catatan' => [
                    'Pilihan tanggal belum menyaring data, jadi semua WS tetap tampil.',
                    'Qty dihitung dari range stocker dan belum dikurangi yang sudah loading. Untuk saldo, pakai Report WIP DC.',
                ],
            ],
        ];
    }

    private function menuRak()
    {
        return [
            [
                'id' => 'rack',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'Master Rak',
                'icon' => 'fa-solid fa-plus-square',
                'route' => 'rack',
                'fungsi' => 'Mengatur daftar rak dan ruang di dalamnya.',
                'sumber' => [
                    ['Daftar rak', 'Diisi langsung di menu ini', ['rack', 'rack_detail']],
                ],
                'simpan' => 'Klik Baru, pilih Single atau Multi, isi Nama Rak, Jumlah Baris, dan Jumlah Ruang, lalu klik Simpan. Kode rak dibuat otomatis.',
                'tabel_simpan' => ['rack', 'rack_detail'],
                'dipakai' => 'Pilihan rak di DC IN, Secondary In, dan Alokasi Rak.',
                'catatan' => [
                    'Single memberi nomor ruang berurutan, contoh A.1, A.2. Multi memberi nomor baris dan ruang, contoh A.1.1, A.1.2.',
                    'Mengurangi Jumlah Ruang akan menghapus ruang yang paling akhir, jadi pastikan sudah kosong.',
                    'Rak yang pernah diisi stocker tidak bisa dihapus.',
                    'Label QR rak bisa dicetak per rak atau sekaligus lewat Print Selected.',
                ],
            ],
            [
                'id' => 'stock-rack',
                'warna' => '#059669',
                'latar' => '#ecfdf5',
                'nama' => 'Rak',
                'icon' => 'fa-solid fa-table',
                'route' => 'stock-rack',
                'fungsi' => 'Melihat isi tiap rak dan menempatkan stocker ke rak.',
                'sumber' => [
                    ['Rak', 'Master Rak', ['rack', 'rack_detail']],
                    ['Isi rak', 'DC IN, Secondary In, dan Alokasi Rak', ['rack_detail_stocker']],
                    ['Data stocker', 'Menu Stocker', ['stocker_input', 'form_cut_input', 'marker_input']],
                ],
                'simpan' => 'Klik Alokasi, scan rak, scan stocker, lalu klik Simpan. Untuk melihat isi rak, pilih Group Rak lalu klik nama raknya.',
                'tabel_simpan' => ['rack_detail_stocker', 'rack_detail_stocker_mutasi', 'stocker_input'],
                'dipakai' => 'Stok Rak dan Stok Trolley.',
                'hitung' => [
                    'Qty = Qty DC – semua reject + semua replace dari DC dan secondary.',
                ],
                'catatan' => [
                    'Hanya stocker yang masih aktif di rak yang tampil. Setelah masuk trolley atau loading, stocker keluar dari rak.',
                    'Stocker yang dialokasikan ke rak lain akan pindah, dan perpindahannya dicatat.',
                    'Export Excel Stock Opname berisi semua stocker yang masih aktif di rak.',
                ],
            ],
            [
                'id' => 'stock-rack-visual',
                'warna' => '#7c3aed',
                'latar' => '#f5f3ff',
                'nama' => 'Stok Rak',
                'icon' => 'fa-solid fa-th-list',
                'route' => 'stock-rack-visual',
                'fungsi' => 'Melihat isi rak dalam bentuk gambar rak, supaya mudah tahu ruang mana yang terisi.',
                'sumber' => [
                    ['Rak', 'Master Rak', ['rack', 'rack_detail']],
                    ['Isi rak', 'Stocker yang aktif di rak', ['rack_detail_stocker']],
                    ['Data stocker', 'Menu Stocker', ['stocker_input', 'form_cut_input', 'marker_input']],
                ],
                'simpan' => 'Geser dengan tombol kiri dan kanan untuk pindah rak. Klik ruang yang terisi untuk melihat stockernya.',
                'catatan' => [
                    'Hanya menampilkan stocker yang berubah dalam 7 hari terakhir. Untuk isi rak lengkap, buka menu Rak.',
                    'Warna kuning berarti ruang itu ada isinya.',
                ],
            ],
        ];
    }

    private function menuTrolley()
    {
        return [
            [
                'id' => 'trolley',
                'warna' => '#c2410c',
                'latar' => '#fff7ed',
                'nama' => 'Master Trolley',
                'icon' => 'fa-solid fa-plus-square',
                'route' => 'trolley',
                'fungsi' => 'Mengatur daftar trolley untuk tiap line.',
                'sumber' => [
                    ['Daftar trolley', 'Diisi langsung di menu ini', ['trolley']],
                    ['Pilihan line', 'Data user line sewing', ['userpassword']],
                ],
                'simpan' => 'Klik Baru, pilih Line, isi nama Trolley dan Jumlah, lalu klik SIMPAN. Kode dan nomor trolley dibuat otomatis.',
                'tabel_simpan' => ['trolley'],
                'dipakai' => 'Stok Trolley dan pilihan trolley di Secondary In.',
                'catatan' => [
                    'Trolley tetap bisa dihapus walaupun masih ada isinya, jadi pastikan dulu sudah kosong.',
                    'Label QR trolley bisa dicetak dari tombol di kolom Action.',
                ],
            ],
            [
                'id' => 'stock-trolley',
                'warna' => '#0891b2',
                'latar' => '#ecfeff',
                'nama' => 'Stok Trolley',
                'icon' => 'fa-solid fa-dolly-flatbed',
                'route' => 'stock-trolley',
                'fungsi' => 'Mengisi trolley dengan stocker, lalu mengirimnya ke line.',
                'sumber' => [
                    ['Trolley', 'Master Trolley', ['trolley']],
                    ['Stocker yang siap', 'DC IN dan Secondary In', ['dc_in_input', 'secondary_in_input', 'secondary_in_update']],
                    ['Data stocker', 'Menu Stocker', ['stocker_input', 'master_sb_ws']],
                ],
                'simpan' => 'Klik Alokasi, scan trolley, scan stocker, lalu klik Simpan. Untuk loading, klik tombol Send, pilih Line, centang stocker, isi No. BON, lalu klik Kirim.',
                'tabel_simpan' => ['trolley_stocker', 'loading_line', 'loading_line_plan'],
                'dipakai' => 'Loading Line, Summary Loading, dan Report WIP DC.',
                'hitung' => [
                    'Qty loading = qty paling kecil dari semua part dalam satu bundle.',
                ],
                'catatan' => [
                    'Scan satu stocker otomatis membawa semua part dalam bundle yang sama.',
                    'Semua part harus sudah selesai prosesnya. Yang belum masuk DC atau Secondary In akan ditolak.',
                    'Kirim juga bisa ke trolley lain untuk memindahkan isinya.',
                    'Kalau rencana loading untuk line, WS, color, dan tanggal itu belum ada, sistem membuatnya otomatis.',
                    'Stocker yang dikeluarkan dari trolley kembali aktif di rak asalnya.',
                ],
            ],
        ];
    }

    private function menuLoading()
    {
        return [
            [
                'id' => 'loading-line',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'Loading Line',
                'icon' => 'fa-solid fa-users-line',
                'route' => 'loading-line',
                'fungsi' => 'Mengatur rencana loading per line dan melihat hasilnya dibanding target.',
                'sumber' => [
                    ['Rencana loading', 'Diisi di menu ini atau dibuat otomatis saat kirim trolley', ['loading_line_plan']],
                    ['Hasil loading', 'Kirim dari Stok Trolley', ['loading_line', 'stocker_input']],
                    ['Isi trolley', 'Stok Trolley', ['trolley_stocker', 'trolley']],
                ],
                'simpan' => 'Klik Baru, isi Tanggal, Line, No. WS, Color, Target Sewing, dan Target Loading, lalu klik SIMPAN.',
                'tabel_simpan' => ['loading_line_plan'],
                'dipakai' => 'Dasar pengelompokan hasil loading per line.',
                'hitung' => [
                    'Balance Loading = Loading – Target Loading.',
                ],
                'catatan' => [
                    'Rencana yang belum punya hasil loading di rentang tanggal itu tidak tampil di tabel.',
                    'Satu line hanya bisa punya satu rencana untuk WS, color, dan tanggal yang sama.',
                ],
            ],
            [
                'id' => 'summary-loading',
                'warna' => '#059669',
                'latar' => '#ecfdf5',
                'nama' => 'Summary Loading',
                'icon' => 'fa-solid fa-list-check',
                'route' => 'summary-loading',
                'fungsi' => 'Melihat total qty yang sudah loading per line, WS, color, dan size.',
                'sumber' => [
                    ['Hasil loading', 'Kirim dari Stok Trolley', ['loading_line']],
                    ['Data stocker', 'Menu Stocker', ['stocker_input', 'master_sb_ws']],
                ],
                'simpan' => 'Atur tanggal, pilih Tampilan dan Panel, lalu gunakan Filter bila perlu. Hasilnya bisa diunduh lewat tombol Excel.',
                'hitung' => [
                    'Loading Qty = jumlah qty loading per bundle, bukan per part.',
                ],
                'catatan' => [
                    'Tampilan Harian memisahkan data per tanggal. Rentang harian menggabungkannya.',
                    'Stocker yang dibatalkan tidak ikut dihitung.',
                ],
            ],
            [
                'id' => 'modify-loading-line',
                'warna' => '#dc2626',
                'latar' => '#fef2f2',
                'nama' => 'Modify Loading',
                'icon' => 'fa-solid fa-sliders',
                'route' => 'modify-loading-line',
                'fungsi' => 'Memperbaiki line tujuan loading yang salah, atau membatalkan loading.',
                'sumber' => [
                    ['Hasil loading', 'Kirim dari Stok Trolley', ['loading_line']],
                    ['Data stocker', 'Menu Stocker', ['stocker_input', 'master_sb_ws']],
                ],
                'simpan' => 'Isi ID stocker di kotak Stocker, satu baris satu ID, lalu klik Check. Pilih Line yang benar dan klik UPDATE. Untuk membatalkan loading, klik DELETE.',
                'tabel_simpan' => ['loading_line', 'loading_line_plan'],
                'dipakai' => 'Loading Line, Summary Loading, dan Report WIP DC.',
                'catatan' => [
                    'Perubahan berlaku untuk semua part dalam bundle yang sama, bukan hanya stocker yang diketik.',
                    'Setelah DELETE, stocker kembali ke trolley.',
                    'Tanggal, Reject, dan Replace hanya bisa diubah oleh superadmin.',
                    'Periode yang sudah ditutup tidak bisa diubah.',
                ],
            ],
            [
                'id' => 'loading-out',
                'warna' => '#c2410c',
                'latar' => '#fff7ed',
                'nama' => 'Loading Out / WIP Out',
                'icon' => 'fa-solid fa-long-arrow-alt-right',
                'route' => 'loading_out',
                'fungsi' => 'Mencatat pengiriman panel ke supplier berdasarkan PO.',
                'sumber' => [
                    ['Supplier dan PO', 'Data purchase order', ['po_header', 'po_item', 'mastersupplier']],
                    ['Stocker', 'DC IN', ['dc_in_input', 'stocker_input']],
                    ['Item per part', 'Menu Part dan BOM', ['part_detail_item', 'bom_jo_item']],
                    ['Jenis dokumen dan pengeluaran', 'Data master', ['masterpilihan', 'mastertransaksi']],
                ],
                'simpan' => 'Klik New, pilih Supplier, PO, Jenis Dokumen, dan Jenis Pengeluaran. Isi No. Karung, scan stocker, lalu klik Save. Nomor transaksi dibuat otomatis.',
                'tabel_simpan' => ['wip_out', 'wip_out_det'],
                'hitung' => [
                    'Qty = Qty Awal – Reject + Replace dari DC IN.',
                ],
                'catatan' => [
                    'Stocker harus sudah DC IN dan part-nya sudah punya item di menu Part.',
                    'WS stocker harus termasuk dalam PO yang dipilih.',
                    'Satu stocker hanya bisa discan sekali untuk PO yang sama.',
                    'Pilihan PO hanya menampilkan PO yang sudah di-approve.',
                ],
            ],
        ];
    }

    private function menuNumber()
    {
        return [
            [
                'id' => 'year-sequence',
                'warna' => '#4f46e5',
                'latar' => '#eef2ff',
                'nama' => 'Set Year Sequence',
                'icon' => 'fa-solid fa-list-ol',
                'route' => 'year-sequence',
                'fungsi' => 'Memasangkan nomor label (year sequence) ke stocker, supaya tiap pcs bisa dikenali saat discan di sewing.',
                'sumber' => [
                    ['Stocker', 'Menu Stocker', ['stocker_input']],
                    ['Nomor label', 'Nomor per tahun dan sequence', ['year_sequence']],
                    ['WS, style, color, size', 'Data order', ['master_sb_ws']],
                ],
                'simpan' => 'Scan stocker, pilih Tahun dan Sequence, isi Range Awal dan Range Akhir sesuai label, lalu klik Set Year Sequence.',
                'tabel_simpan' => ['year_sequence'],
                'dipakai' => 'Scan output sewing, finishing, dan packing.',
                'catatan' => [
                    'Satu sequence berisi paling banyak 999.999 nomor.',
                    'Nomor yang sudah dipakai stocker lain akan ditolak.',
                    'Cocokkan range dengan label yang fisiknya dipakai, karena size dan WS mengikuti nomor ini.',
                ],
            ],
            [
                'id' => 'stocker-list',
                'warna' => '#0891b2',
                'latar' => '#ecfeff',
                'nama' => 'Registration List',
                'icon' => 'fa-solid fa-list-ul',
                'route' => 'stocker-list',
                'fungsi' => 'Melihat stocker yang sudah dipasangkan nomor label, dan mencetak labelnya.',
                'sumber' => [
                    ['Nomor label', 'Set Year Sequence', ['year_sequence']],
                    ['Data stocker', 'Menu Stocker', ['stocker_input', 'form_cut_input']],
                    ['WS, buyer, style, dest', 'Data order', ['master_sb_ws']],
                ],
                'simpan' => 'Atur tanggal, lalu cari stockernya. Klik tombol di kolom Act untuk melihat nomor satu per satu. Untuk mencetak, pakai Print Label atau Print New Label.',
                'catatan' => [
                    'Tanggal yang dipakai adalah tanggal terakhir nomor dipasangkan atau diubah.',
                    'Rentang tanggal paling lama 30 hari. Kalau lebih, tanggal akhirnya dipotong otomatis.',
                    'Halaman detail juga menampilkan nomor mana yang sudah diinput di sewing dan packing.',
                ],
            ],
            [
                'id' => 'modify-year-sequence',
                'warna' => '#dc2626',
                'latar' => '#fef2f2',
                'nama' => 'Modify Year Sequence',
                'icon' => 'fa-solid fa-pen-to-square',
                'route' => 'modify-year-sequence',
                'fungsi' => 'Memperbaiki WS, color, atau size pada nomor label yang salah pasang, atau mengosongkannya.',
                'sumber' => [
                    ['Nomor label', 'Set Year Sequence', ['year_sequence']],
                    ['Output sewing', 'Hasil scan QC sewing', ['output_rfts', 'output_defects', 'output_rejects']],
                    ['Stocker tujuan', 'Menu Stocker', ['stocker_input']],
                    ['WS, style, color, size', 'Data order', ['master_sb_ws']],
                ],
                'simpan' => 'Isi Year, Sequence, dan range, atau daftar Year Sequences, lalu klik Check. Pilih WS, Style, Color, dan Size yang benar, lalu klik UPDATE. Untuk mengosongkan, klik DELETE.',
                'tabel_simpan' => ['year_sequence'],
                'dipakai' => 'Scan output sewing, finishing, dan packing.',
                'catatan' => [
                    'Paling banyak 5.000 nomor sekali proses.',
                    'DELETE hanya bisa kalau semua nomor di range itu belum punya output.',
                    'Kalau output pertamanya ada di periode yang sudah ditutup, nomor tidak bisa diubah.',
                    'Nomor yang sudah punya output hanya bisa diubah oleh superadmin, dan data output-nya ikut berubah.',
                ],
            ],
        ];
    }

    private function menuReport()
    {
        return [
            [
                'id' => 'dc-report',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'Report WIP DC',
                'icon' => 'fa-solid fa-file',
                'route' => 'dc-report',
                'fungsi' => 'Melihat mutasi dan saldo WIP di DC, secondary dalam, dan secondary luar, per part.',
                'sumber' => [
                    ['Masuk DC', 'DC IN', ['dc_in_input', 'dc_in_dump']],
                    ['Secondary', 'Grup Secondary', ['secondary_inhouse_input', 'secondary_in_input']],
                    ['Loading', 'Loading ke line', ['loading_line', 'dc_loading_inject']],
                    ['Terima secondary luar', 'Menu Terima Secondary Luar', ['inject_mutasi_dc']],
                    ['Adjustment', 'Penyesuaian saldo', ['wip_adjustment']],
                    ['Saldo sebelumnya', 'Rekap saldo DC', ['dc_report_rekap']],
                ],
                'simpan' => 'Atur Tanggal Awal dan Tanggal Akhir, lalu tampilkan datanya. Klik Export untuk mengunduh Excel.',
                'hitung' => [
                    'Saldo Akhir DC = Saldo Awal + Masuk – Kirim Secondary + Terima Secondary (repaired dan good) – Loading + Adjustment.',
                    'Saldo Akhir Secondary Dalam = Saldo Awal + Terima DC – Kirim Repaired – Kirim Good + Adjustment.',
                    'Saldo Akhir Secondary Luar = Saldo Awal + Terima DC – Kirim ke DC + Adjustment.',
                ],
                'catatan' => [
                    'Transit Secondary Luar adalah panel yang sudah diterima dari secondary luar tetapi belum discan di Secondary In.',
                    'Rentang tanggal yang panjang membuat prosesnya lebih lama.',
                    'Grup Report hanya tampil untuk admin.',
                ],
            ],
            [
                'id' => 'dc-report-mutasi-wip-dc-set',
                'warna' => '#7c3aed',
                'latar' => '#f5f3ff',
                'nama' => 'Report WIP Set DC',
                'icon' => 'fa-solid fa-file',
                'route' => 'dc-report-mutasi-wip-dc-set',
                'fungsi' => 'Melihat mutasi dan saldo WIP DC dalam hitungan set, tidak dirinci per part.',
                'sumber' => [
                    ['Pemasukan', 'DC IN', ['dc_in_input', 'dc_in_dump']],
                    ['Pengeluaran', 'Loading ke line', ['loading_line', 'dc_loading_inject']],
                    ['Adjustment', 'Penyesuaian saldo', ['wip_adjustment']],
                    ['Saldo awal', 'Saldo yang sudah ditetapkan', ['saldo_mutasi_dc_set']],
                ],
                'simpan' => 'Atur Tanggal Awal dan Tanggal Akhir, lalu tampilkan datanya. Klik Export untuk mengunduh Excel.',
                'hitung' => [
                    'Saldo Akhir = Saldo Awal + Pemasukan – Pengeluaran + Adjustment.',
                    'Pemasukan dan Pengeluaran diambil dari part dengan qty paling besar di tiap WS, color, dan size.',
                ],
                'catatan' => [
                    'Data dimulai dari 1 November 2026. Tanggal sebelum itu otomatis dihitung dari 1 November 2026.',
                    'Angkanya berbeda dengan Report WIP DC karena di sini dihitung per set, bukan per part.',
                    'Pemasukan memakai Qty Awal, jadi belum dikurangi reject.',
                ],
            ],
            [
                'id' => 'dc-report-terima-secondary-luar',
                'warna' => '#c2410c',
                'latar' => '#fff7ed',
                'nama' => 'Terima Secondary Luar',
                'icon' => 'fa-solid fa-file',
                'route' => 'dc-report-terima-secondary-luar',
                'fungsi' => 'Mencatat dan melihat panel yang diterima dari secondary luar, lewat import Excel.',
                'sumber' => [
                    ['Data penerimaan', 'File Excel yang di-import', ['inject_mutasi_dc']],
                ],
                'simpan' => 'Klik Import, unduh Contoh Excel, lalu isi dan unggah filenya. Periksa hasil preview, kemudian klik Simpan.',
                'tabel_simpan' => ['inject_mutasi_dc'],
                'dipakai' => 'Kolom Terima Transit Secondary Luar di Report WIP DC.',
                'catatan' => [
                    'File harus xlsx, xls, atau csv, paling besar 10 MB. Baris pertama dianggap judul kolom.',
                    'File yang sama bisa tersimpan dua kali, jadi cek dulu sebelum mengunggah ulang.',
                    'Data yang salah dibatalkan dengan mencentangnya lalu klik Cancel Terpilih.',
                    'Periode yang sudah ditutup tidak bisa ditambah atau dibatalkan.',
                ],
            ],
            [
                'id' => 'dc-report-stocker-checker',
                'warna' => '#0f766e',
                'latar' => '#f0fdfa',
                'nama' => 'Stocker Checker',
                'icon' => 'fa-solid fa-file',
                'route' => 'dc-report-stocker-checker',
                'fungsi' => 'Mengecek posisi terakhir stocker dan riwayatnya dari cutting sampai line.',
                'sumber' => [
                    ['Stocker dan form', 'Menu Stocker dan Form Cutting', ['stocker_input', 'form_cut_input']],
                    ['DC dan secondary', 'DC IN dan grup Secondary', ['dc_in_input', 'secondary_inhouse_in_input', 'secondary_inhouse_input', 'secondary_in_input']],
                    ['Trolley dan line', 'Stok Trolley dan Loading Line', ['trolley_stocker', 'loading_line']],
                ],
                'simpan' => 'Pilih pencarian BY Stocker, BY Nomor Form, atau BY Nomor WS, isi nomornya, lalu klik Cari Data. Hasilnya bisa di-Export Excel.',
                'hitung' => [
                    'Qty In = Qty Awal – Reject + Replace di DC IN.',
                ],
                'catatan' => [
                    'Beberapa ID stocker bisa dicari sekaligus, pisahkan dengan koma.',
                    'BELUM MASUK DC berarti stocker belum discan di DC IN.',
                ],
            ],
        ];
    }

    // Menu navbar yang hanya berupa ikon (dipakai juga di PanduanToolsController)
    public function menuLainnya()
    {
        return [
            [
                'id' => 'dc-tools',
                'warna' => '#c2410c',
                'latar' => '#fff7ed',
                'nama' => 'DC Tools',
                'icon' => 'fa-solid fa-toolbox',
                'route' => 'dc-tools',
                'fungsi' => 'Kumpulan alat untuk memperbaiki data DC, mengecek posisi stocker, melihat riwayat, dan menjalankan rekap DC.',
                'sumber' => [
                    ['Modify Data', 'Transaksi stocker dari DC IN sampai Loading Line', ['dc_in_input', 'secondary_inhouse_input', 'secondary_in_input', 'loading_line']],
                    ['Fix Loading', 'Loading Line dan rencana loading-nya', ['loading_line', 'loading_line_plan']],
                    ['Check Posisi Stocker', 'Transaksi terakhir tiap stocker', ['stocker_input', 'dc_in_input', 'trolley_stocker', 'loading_line']],
                    ['Logs DC', 'Riwayat simpan dan hapus di menu DC', ['activity_log_history']],
                    ['Check Activity Log', 'Riwayat perubahan per baris data', ['activity_log']],
                ],
                'simpan' => 'Cari alatnya lewat kotak pencarian, lalu klik. Untuk mengubah qty satu stocker, pakai Modify DC Qty: isi nomor stocker, klik Get, ubah angkanya, lalu klik SIMPAN. Untuk mengganti tanggal atau membatalkan DC IN, pakai Modify DC IN. Untuk mencari stocker, pakai Check Posisi Stocker.',
                'tabel_simpan' => ['dc_in_input', 'secondary_inhouse_input', 'secondary_in_input', 'loading_line', 'loading_line_plan', 'dc_report_rekap'],
                'dipakai' => 'Semua menu transaksi DC, Loading Line, dan Report WIP DC.',
                'catatan' => [
                    'Hanya untuk role superadmin. User lain tidak melihat ikonnya dan tidak bisa membuka menunya.',
                    'Modify DC Qty dan Modify DC IN ditolak kalau periodenya sudah closing.',
                    'Di Modify DC Qty, perubahan line, tanggal, dan qty loading juga berlaku untuk stocker part lain di form, size, group, dan ratio yang sama.',
                    'UNDO di Modify DC IN ditolak kalau stocker sudah masuk Secondary, Trolley, atau Loading Line.',
                    'Check Incomplete Transaction menampilkan transaksi yang stockernya sudah tidak ada. Tombol hapusnya menghapus semua data di rentang tanggal itu tanpa mengecek closing.',
                    'Check Posisi Stocker bisa mengecek paling banyak 5.000 stocker sekali jalan.',
                    'Restore di Logs DC hanya untuk stocker yang dihapus dari list DC IN, dan tiap log hanya bisa di-restore sekali.',
                    'Mulai Rekap DC hanya untuk periode yang sudah closing. Rekap lama di periode itu dihapus lalu diisi ulang, dan rekap sesudahnya ikut diperbarui.',
                ],
            ],
        ];
    }
}
