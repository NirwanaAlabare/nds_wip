<?php

namespace App\Http\Controllers\Stocker;

use App\Http\Controllers\Controller;
use PDF;

class PanduanStockerController extends Controller
{
    public function index()
    {
        return view('panduan.index', ['page' => '', 'brandRoute' => 'all-tools', 'containerFluid' => true, 'nama' => 'Stocker', 'groups' => $this->groups()]);
    }

    public function exportPdf()
    {
        $pdf = PDF::loadView('panduan.pdf', ['nama' => 'Stocker', 'groups' => $this->groups()])->setPaper('a4', 'portrait');

        return $pdf->download('panduan-stocker.pdf');
    }

    /**
     * Isi panduan per menu navbar Stocker. Tampilannya memakai view panduan bersama (views/panduan),
     * susunan datanya dijelaskan di PanduanSewingController::groups()
     */
    private function groups()
    {
        return [
            ['id' => 'master', 'nama' => 'Master', 'menus' => $this->menuMaster()],
            ['id' => 'process', 'nama' => 'Process', 'menus' => $this->menuProcess()],
            ['id' => 'lainnya', 'nama' => 'Lainnya', 'menus' => $this->menuLainnya()],
        ];
    }

    private function menuMaster()
    {
        return [
            [
                'id' => 'master-part',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'Master Part',
                'icon' => 'fa-solid fa-puzzle-piece',
                'route' => 'master-part',
                'fungsi' => 'Mengatur daftar nama part (potongan baju) dan bagiannya.',
                'sumber' => [
                    ['Daftar part', 'Diisi langsung di menu ini', ['master_part']],
                ],
                'simpan' => 'Klik tombol tambah (+), isi Nama Part dan Bagian, lalu klik Simpan. Kode part dibuat otomatis.',
                'tabel_simpan' => ['master_part'],
                'dipakai' => 'Pilihan Part di menu Part.',
                'catatan' => [
                    'Part yang sudah dipakai di menu Part tidak bisa dihapus, tetapi namanya masih bisa diubah.',
                    'Nama yang sama tidak ditolak, jadi cari dulu di tabel sebelum menambah.',
                ],
            ],
            [
                'id' => 'master-secondary',
                'warna' => '#7c3aed',
                'latar' => '#f5f3ff',
                'nama' => 'Master Secondary',
                'icon' => 'fa-solid fa-list-check',
                'route' => 'master-secondary',
                'fungsi' => 'Mengatur daftar proses secondary beserta tujuannya, misalnya SECONDARY DALAM atau SECONDARY LUAR.',
                'sumber' => [
                    ['Daftar proses', 'Diisi langsung di menu ini', ['master_secondary']],
                    ['Pilihan tujuan', 'Data master tujuan', ['master_tujuan']],
                ],
                'simpan' => 'Klik tombol tambah (+), pilih Tujuan, isi Proses, lalu klik Simpan. Kode dibuat otomatis.',
                'tabel_simpan' => ['master_secondary'],
                'dipakai' => 'Pilihan Proses di menu Part.',
                'catatan' => [
                    'Tujuan menentukan proses muncul di pilihan NON SECONDARY atau SECONDARY saat membuat part.',
                    'Proses yang sudah dipakai di part tetap bisa dihapus, jadi pastikan dulu tidak dipakai.',
                ],
            ],
        ];
    }

    private function menuProcess()
    {
        return [
            [
                'id' => 'part',
                'warna' => '#059669',
                'latar' => '#ecfdf5',
                'nama' => 'Part',
                'icon' => 'fa-solid fa-table-cells',
                'route' => 'part',
                'fungsi' => 'Menentukan part apa saja yang ada di satu panel per WS, beserta cons dan urutan proses secondary-nya.',
                'sumber' => [
                    ['WS, buyer, style, color', 'Data order', ['act_costing', 'so', 'so_det', 'mastersupplier']],
                    ['Pilihan panel', 'BOM kain dari WS', ['bom_jo_item', 'masteritem', 'masterpanel']],
                    ['Part dan proses', 'Master Part dan Master Secondary', ['master_part', 'master_secondary']],
                    ['Form cutting', 'Form dari marker dengan WS dan panel yang sama', ['form_cut_input', 'form_cut_piece', 'marker_input']],
                ],
                'simpan' => 'Klik tombol tambah (+), pilih WS, Panel, dan Status (MAIN atau COMPLEMENT). Isi part, cons, tujuan, dan proses, centang satu Main Part, lalu simpan.',
                'tabel_simpan' => ['part', 'part_detail', 'part_detail_secondary', 'part_detail_item', 'part_form'],
                'dipakai' => 'Stocker, dan proses secondary di DC.',
                'catatan' => [
                    'Satu WS hanya boleh punya satu panel MAIN. Panel yang sudah dibuat tidak muncul lagi di pilihan.',
                    'Saat part dibuat, form cutting yang sudah selesai dan cocok masuk otomatis. Kalau ada yang belum masuk, pakai tombol Atur Form Part lalu FORM IN.',
                    'Complement Part mengikuti cons dan proses dari part asalnya di panel lain.',
                    'Setelah ada form cutting atau stocker, part baru hanya bisa ditambah oleh superadmin.',
                    'Part yang masih punya form atau stocker tidak bisa dihapus. Periode yang sudah ditutup juga tidak bisa diubah.',
                    'Pilihan tanggal belum menyaring data. Pakai kotak cari di kepala kolom.',
                ],
            ],
            [
                'id' => 'stocker',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'Stocker',
                'icon' => 'fa-solid fa-ticket-simple',
                'route' => 'stocker',
                'fungsi' => 'Membuat dan mencetak stocker (label QR) untuk hasil cutting, per part, size, dan group.',
                'sumber' => [
                    ['Form yang sudah selesai', 'Form Cutting dan Form Pieces yang sudah masuk ke menu Part', ['form_cut_input', 'form_cut_piece', 'part_form']],
                    ['Daftar part dan proses', 'Menu Part', ['part', 'part_detail', 'part_detail_secondary']],
                    ['Size dan ratio', 'Menu Marker', ['marker_input', 'marker_input_detail']],
                    ['Qty hasil cutting', 'Output form, termasuk switching', ['form_cut_input_detail', 'form_cut_input_detail_output']],
                ],
                'simpan' => 'Atur tanggal, lalu klik tombol detail pada form. Buka part yang dituju, klik tombol print per size atau Generate All Size. Untuk beberapa part sekaligus, centang part-nya lalu klik Generate Checked Stocker.',
                'tabel_simpan' => ['stocker_input'],
                'dipakai' => 'Scan masuk DC, lalu proses secondary sampai loading ke line.',
                'hitung' => [
                    'Qty Cut = Ratio × Lembar gelaran di group itu, disesuaikan bila ada switching atau ubah size.',
                    'Range Awal = Range Akhir sebelumnya + 1. Nomornya berlanjut dari No. Cut sebelumnya untuk size yang sama.',
                ],
                'catatan' => [
                    'Tanda centang di kolom Generated berarti stocker sudah pernah dibuat. Mencetak ulang tidak membuat stocker baru.',
                    'Separate Qty dipakai untuk membagi qty per stocker. Tidak bisa dipakai kalau stocker form itu sudah discan di DC atau periodenya sudah ditutup.',
                    'Add Additional Stocker dipakai bila hasil cutting juga untuk WS lain. Semua size di form harus ada di WS itu.',
                    'Tombol Range dan Grouping mengubah nomor stocker yang sudah ada, jadi pakai hanya bila nomornya memang salah.',
                    'Form yang belum muncul biasanya belum masuk ke menu Part. Cek di Pending Part Form.',
                    'Menu ini memerlukan akses cutting.',
                ],
            ],
            [
                'id' => 'pending-part-form',
                'warna' => '#c2410c',
                'latar' => '#fff7ed',
                'nama' => 'Pending Part Form',
                'icon' => 'fa-solid fa-hourglass-half',
                'route' => 'pending-part-form',
                'fungsi' => 'Mencari form cutting yang sudah selesai tetapi belum masuk ke menu Part, lalu mengalokasikannya.',
                'sumber' => [
                    ['Daftar part', 'Menu Part', ['part', 'part_form']],
                    ['Form cutting', 'Form dari marker dengan WS dan panel yang sama', ['form_cut_input', 'form_cut_input_detail', 'marker_input']],
                ],
                'simpan' => 'Klik kartu Form Belum Terdaftar, lalu klik Alokasi pada form yang dituju. Pilih part-nya, kemudian klik Alokasikan.',
                'tabel_simpan' => ['part_form'],
                'dipakai' => 'Menu Stocker. Form baru muncul di sana setelah dialokasikan.',
                'hitung' => [
                    'Form Belum Selesai = form yang masih dikerjakan di cutting.',
                    'Form Belum Terdaftar = form sudah selesai, tetapi belum masuk ke part.',
                    'Form Terdaftar = form sudah selesai dan sudah masuk ke part.',
                ],
                'catatan' => [
                    'Hanya menampilkan part dan form satu tahun terakhir.',
                    'Form dari WS dan panel yang belum dibuatkan part tidak muncul. Buat dulu di menu Part.',
                    'Form Pieces tidak ikut ditampilkan di sini.',
                ],
            ],
        ];
    }

    // Menu navbar yang hanya berupa ikon (dipakai juga di PanduanToolsController)
    public function menuLainnya()
    {
        return [
            [
                'id' => 'stocker-tools',
                'warna' => '#c2410c',
                'latar' => '#fff7ed',
                'nama' => 'Stocker Tools',
                'icon' => 'fa-solid fa-toolbox',
                'route' => 'stocker-tools',
                'fungsi' => 'Kumpulan alat untuk mereset, mengembalikan, dan memperbaiki data stocker, serta mencari stocker yang datanya tidak cocok.',
                'sumber' => [
                    ['Reset Stocker', 'Stocker dan transaksinya di DC', ['stocker_input', 'dc_in_input', 'secondary_in_input', 'secondary_inhouse_input', 'loading_line']],
                    ['Restore Data', 'Log reset stocker (file log server) dan log perubahan part secondary', ['activity_log_history']],
                    ['Modify Data', 'Menu Part dan Form Cutting', ['part', 'part_split', 'form_cut_input']],
                    ['Populate Data', 'File Excel yang di-upload dan isian manual', ['stocker_input', 'inject_stocker_range']],
                    ['Mismatch Data', 'Stocker yang sudah dibuat', ['stocker_input', 'part_detail', 'master_sb_ws']],
                ],
                'simpan' => 'Cari alatnya lewat kotak pencarian, lalu klik. Untuk menghapus stocker, pakai Reset Stocker Form atau Reset Stocker by ID. Untuk mengembalikannya, buka Log Reset Stocker, pilih datanya, lalu restore. Untuk mencari data yang salah, pakai alat di bagian Mismatch Data.',
                'tabel_simpan' => ['stocker_input', 'dc_in_input', 'secondary_in_input', 'secondary_inhouse_input', 'loading_line', 'part_split', 'inject_stocker_range'],
                'dipakai' => 'Menu Stocker, dan semua proses DC yang memakai stocker.',
                'hitung' => [
                    'Recalculate Stocker: qty di DC dan Secondary dihitung ulang dari qty asli stocker, dikurangi reject, ditambah replace.',
                    'Modify Part Split: nomor range stocker dimulai lagi dari form yang dipilih.',
                ],
                'catatan' => [
                    'Hanya untuk role superadmin. User lain tidak melihat ikonnya dan tidak bisa membuka menunya.',
                    'Reset Stocker Form dan Reset Stocker by ID juga menghapus transaksi stocker itu di DC, Secondary, Rak, Trolley, dan Loading Line.',
                    'Kedua reset itu ditolak kalau periodenya sudah closing. Reset Stocker Form juga ditolak kalau sudah ada label QR.',
                    'Di Reset Stocker by ID, pengecekan label QR bisa terlewat. Pastikan sendiri stockernya belum punya label QR sebelum direset.',
                    'Log Reset Stocker hanya menyimpan 30 file harian terakhir. Yang lebih lama tidak bisa dikembalikan dari sini.',
                    'Reset Redundant Stocker tidak menghapus stocker. Nomor yang dobel diganti nomor baru, lalu stockernya harus dicetak ulang dari PDF yang terunduh.',
                    'Recalculate Stocker menghilangkan perubahan qty yang pernah dibuat di stocker yang tidak cocok.',
                    'Undo Import Stocker Manual ditolak kalau stocker sudah masuk Rak atau Trolley.',
                    'Restore Stocker Log menjalankan isi log yang ditempel. Pakai hanya log asli dari sistem, jangan dari sumber lain.',
                ],
            ],
        ];
    }
}
