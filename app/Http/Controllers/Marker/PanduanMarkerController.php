<?php

namespace App\Http\Controllers\Marker;

use App\Http\Controllers\Controller;
use PDF;

class PanduanMarkerController extends Controller
{
    public function index()
    {
        return view('panduan.index', ['page' => '', 'brandRoute' => 'all-tools', 'containerFluid' => true, 'nama' => 'Marker', 'groups' => $this->groups()]);
    }

    public function exportPdf()
    {
        $pdf = PDF::loadView('panduan.pdf', ['nama' => 'Marker', 'groups' => $this->groups()])->setPaper('a4', 'portrait');

        return $pdf->download('panduan-marker.pdf');
    }

    /**
     * Isi panduan per menu navbar Marker. Tampilannya memakai view panduan bersama (views/panduan),
     * susunan datanya dijelaskan di PanduanSewingController::groups()
     */
    private function groups()
    {
        return [
            ['id' => 'master', 'nama' => 'Master', 'menus' => $this->menuMaster()],
            ['id' => 'process', 'nama' => 'Process', 'menus' => $this->menuProcess()],
            ['id' => 'tools', 'nama' => 'Tools', 'menus' => $this->menuTools()],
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
                'id' => 'marker',
                'warna' => '#db2777',
                'latar' => '#fdf2f8',
                'nama' => 'Marker',
                'icon' => 'fa-solid fa-marker',
                'route' => 'marker',
                'fungsi' => 'Membuat marker per WS, color, dan panel: ukuran, jumlah gelar, dan ratio tiap size.',
                'sumber' => [
                    ['WS, buyer, style, color', 'Data order', ['act_costing', 'so', 'so_det', 'mastersupplier']],
                    ['Panel, Cons. WS, qty order', 'BOM kain dari WS', ['bom_jo_item', 'masteritem', 'masterpanel']],
                    ['Size dan qty per size', 'Master WS, atau sub size bila size-nya dipecah', ['master_sb_ws', 'sub_size']],
                    ['Total form dan lembar', 'Form cutting dari marker', ['form_cut_input']],
                ],
                'simpan' => 'Klik tombol tambah (+), pilih WS, Color, dan Panel. Isi ukuran marker, cons, gramasi, Qty Gelar Marker, dan PO. Isi Ratio tiap size, lalu klik SIMPAN.',
                'tabel_simpan' => ['marker_input', 'marker_input_detail'],
                'dipakai' => 'Form cutting (spreading), menu Part, dan Stocker.',
                'hitung' => [
                    'Cut Qty = Ratio × Qty Gelar Marker.',
                    'Sisa = Qty Order – Total Cut Qty semua marker aktif di panel itu.',
                    'Persentase = Total Cut Qty ÷ Qty Order × 100.',
                    'Cons. WS dalam yard diubah ke meter (× 0,9144).',
                    'Gelar QTYs = lembar yang sudah digelar / Qty Gelar Marker.',
                ],
                'catatan' => [
                    'Warna tulisan: biru = belum ada form, hijau = sudah ada form, merah = dibatalkan.',
                    'WS yang sudah close order dan size yang sudah cancel tidak bisa dipakai.',
                    'Marker yang sudah punya form tidak bisa dibatalkan. Kalau sudah diproses di Stocker, marker tidak bisa diubah.',
                    'Marker yang form-nya sudah selesai hanya bisa diubah superadmin.',
                    'Pilot Marker yang di-approve berubah menjadi Bulk Marker.',
                    'Panel tidak ikut berubah kalau form-nya sudah masuk ke menu Part.',
                ],
            ],
        ];
    }

    // Dipakai juga di PanduanToolsController
    public function menuTools()
    {
        return [
            [
                'id' => 'marker-tools',
                'warna' => '#c2410c',
                'latar' => '#fff7ed',
                'nama' => 'Marker Tools',
                'icon' => 'fa-solid fa-toolbox',
                'route' => 'marker-tools',
                'fungsi' => 'Melihat riwayat perubahan marker dan part, serta memecah satu size order menjadi beberapa sub size.',
                'sumber' => [
                    ['Activity Log', 'Tercatat otomatis saat marker atau part berubah', ['activity_log', 'users']],
                    ['Pilihan WS', 'Data order', ['act_costing']],
                    ['Color dan size', 'Master WS', ['master_sb_ws']],
                ],
                'simpan' => 'Buka tab Split Size, klik Tambah Sub Size, pilih WS, Color, dan Size, isi nama sub size dan qty-nya, lalu simpan. Untuk banyak data, klik Import dan pakai template-nya.',
                'tabel_simpan' => ['sub_size'],
                'dipakai' => 'Daftar size saat membuat atau mengubah marker.',
                'catatan' => [
                    'Ikon menu ini hanya tampil untuk superadmin.',
                    'Size yang sudah dipecah diganti sub size-nya di form marker, dan qty order memakai qty sub size.',
                    'Kalau ada satu baris import yang salah, semua baris dibatalkan. Sub size yang sudah ada hanya diperbarui qty-nya.',
                    'Tombol Restore mengembalikan marker yang diubah superadmin setelah form-nya selesai. Tidak bisa kalau sudah diproses di Stocker.',
                    'Export Activity Log hanya berisi data marker, tanpa data part.',
                ],
            ],
        ];
    }
}
