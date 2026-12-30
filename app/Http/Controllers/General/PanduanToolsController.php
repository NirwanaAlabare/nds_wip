<?php

namespace App\Http\Controllers\General;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Cutting\PanduanCuttingController;
use App\Http\Controllers\DC\PanduanDcController;
use App\Http\Controllers\Marker\PanduanMarkerController;
use App\Http\Controllers\Sewing\PanduanSewingController;
use App\Http\Controllers\Stocker\PanduanStockerController;
use PDF;

class PanduanToolsController extends Controller
{
    public function index()
    {
        return view('panduan.index', ['page' => '', 'brandRoute' => 'all-tools', 'containerFluid' => true, 'nama' => 'Tools', 'groups' => $this->groups()]);
    }

    public function exportPdf()
    {
        $pdf = PDF::loadView('panduan.pdf', ['nama' => 'Tools', 'groups' => $this->groups()])->setPaper('a4', 'portrait');

        return $pdf->download('panduan-tools.pdf');
    }

    /**
     * Isi panduan halaman Tools (tile di home). Tampilannya memakai view panduan bersama (views/panduan),
     * susunan datanya dijelaskan di PanduanSewingController::groups()
     */
    private function groups()
    {
        return [
            ['id' => 'tools', 'nama' => 'Tools', 'menus' => $this->menuTools()],
            ['id' => 'modul', 'nama' => 'Per Modul', 'menus' => $this->menuModul()],
            ['id' => 'umum', 'nama' => 'Umum', 'menus' => $this->menuUmum()],
        ];
    }

    private function menuTools()
    {
        return [
            [
                'id' => 'all-tools',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'Semua Tools',
                'icon' => 'fa-solid fa-toolbox',
                'route' => 'all-tools',
                'fungsi' => 'Mencari dan membuka semua tools dari tiap modul di satu halaman.',
                'sumber' => [
                    ['Daftar tools', 'Diatur di kode program (config/tools.php), bukan dari database', []],
                    ['Terakhir dipakai', 'Tersimpan di browser masing-masing, paling banyak 6 tools', []],
                ],
                'simpan' => 'Ketik apa yang mau dikerjakan, misalnya "hapus stocker dobel", lalu klik tool yang cocok. Bisa juga disaring lewat tombol modul (Marker sampai Umum) atau kategori seperti Ubah Data dan Cek / Mismatch.',
                'catatan' => [
                    'Tools yang tampil mengikuti akses user. Tools Marker bisa dibuka user Marker, sedangkan yang lain hanya untuk superadmin.',
                    'Pencarian mengerti kata yang mirip artinya dan salah ketik ringan.',
                    'Tidak semua tools ada di sini. Kalau tidak ketemu, klik Buka halaman pada modulnya.',
                ],
            ],
        ];
    }

    // Penjelasannya satu sumber dengan panduan tiap modul, jadi cukup diubah di sana
    private function menuModul()
    {
        return collect([
            (new PanduanMarkerController)->menuTools(),
            (new PanduanCuttingController)->menuLainnya(),
            (new PanduanStockerController)->menuLainnya(),
            (new PanduanDcController)->menuLainnya(),
            (new PanduanSewingController)->menuLainnya(),
        ])->flatten(1)->whereIn('id', ['marker-tools', 'cutting-tools', 'stocker-tools', 'dc-tools', 'sewing-tools'])->values()->all();
    }

    private function menuUmum()
    {
        return [
            [
                'id' => 'general-tools',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'General Tools',
                'icon' => 'fa-solid fa-screwdriver-wrench',
                'route' => 'general-tools',
                'fungsi' => 'Memperbarui data order di NDS supaya sama dengan Signalbit. Halaman ini juga berisi tautan ke tools umum lainnya.',
                'sumber' => [
                    ['Update Master SB', 'Data order di Signalbit', ['act_costing', 'so', 'so_det', 'jo_det', 'mastersupplier', 'masterproduct']],
                    ['Update General Order Info dan Color', 'Master WS di NDS', ['master_sb_ws']],
                ],
                'simpan' => 'Klik Update Master SB bila WS baru atau perubahan order belum muncul di NDS. Klik Update General Order Info lalu pilih WS bila buyer, style, atau color di transaksi masih data lama. Klik Update General Order Color untuk mengganti satu color ke color lain di satu WS.',
                'tabel_simpan' => ['master_sb_ws', 'marker_input', 'part', 'cutting_plan_output', 'loading_line_plan'],
                'dipakai' => 'Semua modul yang memakai data WS.',
                'catatan' => [
                    'Hanya untuk role superadmin.',
                    'Jalankan Update Master SB dulu, baru Update General Order Info, karena datanya diambil dari master itu.',
                    'Update Master SB mengosongkan master WS lalu mengisinya lagi. Selama berjalan, pilihan WS di semua modul bisa kosong, jadi jalankan saat sepi.',
                    'Hanya order dengan tanggal costing mulai 2019 dan tipe WS STD yang masuk.',
                    'Track Worksheet dijelaskan di Panduan Worksheet.',
                ],
            ],
            [
                'id' => 'inject-adjustment',
                'warna' => '#059669',
                'latar' => '#ecfdf5',
                'nama' => 'Inject Adjustment',
                'icon' => 'fa-solid fa-file-import',
                'route' => 'inject-adjustment',
                'fungsi' => 'Menambah penyesuaian qty di laporan lewat upload Excel.',
                'sumber' => [
                    ['Data adjustment', 'File Excel yang di-upload', ['wip_adjustment']],
                ],
                'simpan' => 'Klik Contoh Upload untuk mengambil format Excel-nya. Isi, klik Upload, lalu periksa datanya di tabel. Pilih tujuan NDS atau SignalBit, kemudian klik SIMPAN.',
                'tabel_simpan' => ['wip_adjustment'],
                'dipakai' => 'Laporan mutasi dan WIP di beberapa modul, seperti Cutting, DC, Sewing, dan Packing.',
                'catatan' => [
                    'NDS dan SignalBit adalah dua database berbeda. Salah pilih membuat adjustment tidak muncul di laporan yang dituju.',
                    'Isi file tidak dicek ke data order dan tidak dicek dobel. Upload dua kali berarti qty-nya masuk dua kali.',
                    'Simpan dan hapus di sini tidak mengecek closing.',
                ],
            ],
            [
                'id' => 'switching-adjustment',
                'warna' => '#0f766e',
                'latar' => '#f0fdfa',
                'nama' => 'Switching Adjustment',
                'icon' => 'fa-solid fa-shuffle',
                'route' => 'switching',
                'fungsi' => 'Mencatat perpindahan qty dari satu WS ke WS lain untuk laporan.',
                'sumber' => [
                    ['WS, buyer, style, color, size', 'Master WS', ['master_sb_ws']],
                    ['Panel dan part', 'Menu Part', ['part', 'part_detail', 'master_part']],
                ],
                'simpan' => 'Isi bagian OUT (asal) dan pilih CUTTING, DC, SEWING, atau PACKING. Isi bagian IN (tujuan), lalu klik SIMPAN. Data yang sudah ada bisa diedit atau dihapus di List Data.',
                'tabel_simpan' => ['wip_switching_adj'],
                'dipakai' => 'Laporan yang menghitung switching, misalnya di Cutting dan Packing.',
                'catatan' => [
                    'Hanya mencatat qty untuk laporan. Stocker dan output aslinya tidak ikut pindah.',
                    'Qty OUT dan IN diisi sendiri-sendiri dan tidak dicek sama.',
                    'Ditolak kalau tanggal OUT atau IN sudah closing.',
                ],
            ],
            [
                'id' => 'switch-so-det',
                'warna' => '#c2410c',
                'latar' => '#fff7ed',
                'nama' => 'Switch Transaction SO Det',
                'icon' => 'fa-solid fa-right-left',
                'route' => 'switch-so-det',
                'fungsi' => 'Memindahkan semua transaksi satu size order ke size order di WS lain, dari marker sampai output.',
                'sumber' => [
                    ['Pilihan SO Det', 'Master WS', ['master_sb_ws']],
                    ['Transaksi cutting dan stocker', 'Marker sampai DC', ['marker_input', 'form_cut_input', 'part', 'stocker_input', 'year_sequence', 'loading_line']],
                    ['Output', 'Output line di Signalbit', ['master_plan', 'output_rfts', 'output_rfts_packing']],
                    ['Riwayat', 'Switch yang pernah dijalankan', ['switch_so_det_logs', 'switch_so_det_log_details']],
                ],
                'simpan' => 'Pilih SO Det Asal dan SO Det Tujuan, isi Catatan, lalu klik PREVIEW. Periksa jumlah datanya, kemudian klik EKSEKUSI. Untuk membatalkan, klik Undo di Riwayat Switch.',
                'tabel_simpan' => ['marker_input', 'form_cut_input', 'stocker_input', 'year_sequence', 'loading_line', 'switch_so_det_logs'],
                'dipakai' => 'Marker, Cutting, Stocker, DC, dan output Sewing sampai Finishing.',
                'catatan' => [
                    'Yang dipindah adalah semua transaksinya, bukan sebagian qty. Selalu periksa PREVIEW dulu.',
                    'Ditolak kalau sudah ada output packing, atau kalau form atau output-nya masuk periode closing.',
                    'Undo ditolak kalau data hasil switch sudah berubah atau sudah dipakai transaksi lain.',
                ],
            ],
            [
                'id' => 'lock',
                'warna' => '#dc2626',
                'latar' => '#fef2f2',
                'nama' => 'Lock',
                'icon' => 'fa-solid fa-lock',
                'route' => 'lock',
                'fungsi' => 'Menutup periode (closing) supaya transaksinya tidak bisa diubah lagi.',
                'sumber' => [
                    ['Periode closing', 'Diisi di menu ini', ['data_locks']],
                ],
                'simpan' => 'Isi Tanggal Awal, Tanggal Akhir, dan Deskripsi, lalu klik SIMPAN. Setelah itu klik tombol Lock di List Data untuk menutup periodenya.',
                'tabel_simpan' => ['data_locks'],
                'dipakai' => 'Semua transaksi dan tools yang mengecek closing.',
                'catatan' => [
                    'Sama dengan menu Master Data Closing di Accounting.',
                    'Data yang baru disimpan masih Unlocked. Periodenya baru tertutup setelah di-lock.',
                    'Semua tanggal sampai Tanggal Akhir terbaru yang Locked ikut tertutup, termasuk sebelum Tanggal Awal.',
                    'Superadmin juga ikut terkena closing.',
                ],
            ],
            [
                'id' => 'lock-transaction',
                'warna' => '#be185d',
                'latar' => '#fdf2f8',
                'nama' => 'Lock Transaction',
                'icon' => 'fa-solid fa-user-lock',
                'route' => 'lock-transaction',
                'fungsi' => 'Mengunci transaksi tertentu untuk sementara, tanpa melihat tanggal.',
                'sumber' => [
                    ['Nama transaksi', 'Diisi di menu ini', ['lock_transaction']],
                    ['Route yang dikunci', 'Daftar route di aplikasi', ['lock_transaction_detail']],
                ],
                'simpan' => 'Isi Nama Transaksi lalu klik SIMPAN. Buka detailnya, pilih Route Name yang mau dikunci, lalu simpan. Terakhir klik Lock pada transaksinya.',
                'tabel_simpan' => ['lock_transaction', 'lock_transaction_detail'],
                'dipakai' => 'Semua menu yang route-nya didaftarkan. User akan melihat pesan bahwa transaksi sedang dikunci.',
                'catatan' => [
                    'Superadmin tetap bisa memakai transaksi yang dikunci.',
                    'Pilih route untuk simpan, ubah, atau hapus. Kalau route halamannya yang dipilih, user tidak bisa membuka halamannya.',
                    'Transaksi yang masih Locked tidak bisa dihapus. Unlock dulu.',
                ],
            ],
            [
                'id' => 'erd-designer',
                'warna' => '#7c3aed',
                'latar' => '#f5f3ff',
                'nama' => 'ERD Designer',
                'icon' => 'fa-solid fa-diagram-project',
                'route' => 'erd',
                'fungsi' => 'Melihat dan merancang hubungan antar tabel database dalam bentuk diagram.',
                'sumber' => [
                    ['Tabel dan kolom', 'Dibaca langsung dari struktur database', []],
                    ['Posisi, catatan, dan tabel draft', 'Disimpan di menu ini', ['erd_diagrams']],
                    ['Riwayat', 'Tercatat otomatis', ['erd_activities']],
                ],
                'simpan' => 'Pilih atau buat diagram, lalu atur tabelnya. Tabel baru dibuat sebagai draft. Klik Buat di DB kalau tabel draft-nya sudah siap dibuat di database.',
                'tabel_simpan' => ['erd_diagrams', 'erd_activities'],
                'catatan' => [
                    'Khusus untuk tim programmer.',
                    'Buat di DB langsung membuat tabel di database asli dan tidak bisa dibatalkan dari sini. Periksa SQL-nya dulu.',
                    'Satu koneksi database hanya punya satu diagram, jadi perubahannya terlihat oleh semua user.',
                    'Penjelasan lebih lengkap ada di tombol Panduan di halamannya.',
                ],
            ],
            [
                'id' => 'work-tracker',
                'warna' => '#0891b2',
                'latar' => '#ecfeff',
                'nama' => 'Work Tracker',
                'icon' => 'fa-solid fa-person-running',
                'route' => 'work-tracker',
                'fungsi' => 'Mencatat dan memantau kerjaan tim: plan, masalah, dan request.',
                'sumber' => [
                    ['Kerjaan', 'Diisi di menu ini', ['work_items', 'work_item_points', 'work_item_attachments']],
                    ['Anggota tim', 'Dipilih dari user NDS', ['work_programmers', 'users']],
                    ['Riwayat progress', 'Tercatat setiap progress atau status berubah', ['work_item_logs']],
                ],
                'simpan' => 'Klik Tambah Kerjaan, pilih Plan, Masalah, atau Request, isi anggota dan target selesai, lalu klik Simpan. Perbarui progress atau statusnya dari daftar. Tampilan bisa diganti ke Kanban, Timeline, atau Laporan.',
                'tabel_simpan' => ['work_items', 'work_item_points', 'work_item_attachments', 'work_item_logs'],
                'catatan' => [
                    'Hanya untuk role superadmin.',
                    'Kerjaan yang sudah selesai atau ditolak masuk arsip setelah 60 hari. Centang Tampilkan arsip untuk melihatnya.',
                    'Lampiran paling banyak 10 file, masing-masing maksimal 20 MB.',
                    'Penjelasan lebih lengkap ada di tombol Panduan di halamannya.',
                ],
            ],
            [
                'id' => 'action-points',
                'warna' => '#4f46e5',
                'latar' => '#eef2ff',
                'nama' => 'Action Points',
                'icon' => 'fa-solid fa-list-check',
                'route' => 'action-points',
                'fungsi' => 'Mencatat hasil meeting dan temuan, lalu memantau tindak lanjutnya.',
                'sumber' => [
                    ['Poin', 'Diisi di menu ini', ['action_points']],
                    ['Riwayat tindak lanjut', 'Tercatat setiap status berubah atau catatan ditambah', ['action_point_logs']],
                ],
                'simpan' => 'Klik Tambah Poin, pilih Hasil Meeting atau Temuan, isi judul dan poinnya, lalu klik Simpan. Satu meeting bisa berisi beberapa poin. Perbarui statusnya (Open, Progress, Selesai, Batal) sesuai tindak lanjutnya.',
                'tabel_simpan' => ['action_points', 'action_point_logs'],
                'catatan' => [
                    'Hanya untuk role superadmin.',
                    'Status Batal wajib diisi alasannya.',
                    'Foto paling banyak 6 per poin, masing-masing maksimal 8 MB.',
                    'Poin lama yang belum selesai tampil kalau pilihan "Ikutkan poin belum selesai dari sebelum periode" aktif.',
                ],
            ],
        ];
    }
}
