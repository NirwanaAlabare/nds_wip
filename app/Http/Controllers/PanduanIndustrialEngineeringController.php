<?php

namespace App\Http\Controllers;

use PDF;

class PanduanIndustrialEngineeringController extends Controller
{
    public function index()
    {
        return view('panduan.index', ['page' => '', 'brandRoute' => 'all-tools', 'containerFluid' => true, 'nama' => 'Industrial Engineering', 'groups' => $this->groups()]);
    }

    public function exportPdf()
    {
        $pdf = PDF::loadView('panduan.pdf', ['nama' => 'Industrial Engineering', 'groups' => $this->groups()])->setPaper('a4', 'portrait');

        return $pdf->download('panduan-industrial-engineering.pdf');
    }

    /**
     * Isi panduan per menu navbar Industrial Engineering. Tampilannya memakai view panduan bersama (views/panduan),
     * susunan datanya dijelaskan di PanduanSewingController::groups()
     */
    private function groups()
    {
        return [
            ['id' => 'master', 'nama' => 'Master', 'menus' => $this->menuMaster()],
            ['id' => 'proses', 'nama' => 'Proses', 'menus' => $this->menuProses()],
            ['id' => 'laporan', 'nama' => 'Laporan', 'menus' => $this->menuLaporan()],
        ];
    }

    private function menuMaster()
    {
        return [
            [
                'id' => 'master-process',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'Master Process',
                'icon' => 'fa-solid fa-gears',
                'route' => 'IE_master_process',
                'fungsi' => 'Mendaftarkan proses jahit beserta class, mesin, SMV, dan AMV-nya.',
                'sumber' => [
                    ['Data proses', 'Diisi di menu ini atau lewat file Excel', ['ie_master_process']],
                ],
                'simpan' => 'Klik New, isi Process Name, Class, Machine Type, SMV, AMV, Kategori, dan Remark, lalu klik Save. Untuk banyak data, klik Format Upload, isi filenya, lalu klik Import.',
                'tabel_simpan' => ['ie_master_process'],
                'dipakai' => 'Master Part Process dan Operational Breakdown.',
                'catatan' => [
                    'Process Name dengan Remark yang sama tidak bisa ditambahkan dua kali.',
                    'Kalau ada satu baris dobel di file import, semua baris di file itu batal tersimpan.',
                    'Kategori tidak ikut terisi lewat import. Isi lewat tombol edit di kolom Act.',
                    'SMV atau AMV yang dikosongkan saat klik New tersimpan sebagai 0.',
                    'Kalau SMV diubah, total SMV di Master Part Process dan Operational Breakdown ikut berubah.',
                ],
            ],
            [
                'id' => 'master-part-process',
                'warna' => '#059669',
                'latar' => '#ecfdf5',
                'nama' => 'Master Part Process',
                'icon' => 'fa-solid fa-puzzle-piece',
                'route' => 'IE_master_part_process',
                'fungsi' => 'Mengelompokkan beberapa proses menjadi satu part, lengkap dengan gambar dan total SMV.',
                'sumber' => [
                    ['Daftar proses, SMV, AMV', 'Master Process', ['ie_master_process']],
                    ['Nama part dan gambar', 'Diisi di menu ini', ['ie_master_part_process']],
                ],
                'simpan' => 'Klik New, isi Name, pilih Picture, centang proses yang dipakai, lalu klik Save.',
                'tabel_simpan' => ['ie_master_part_process'],
                'dipakai' => 'Operational Breakdown.',
                'hitung' => [
                    'Count Process = jumlah proses yang dicentang.',
                    'Total SMV = jumlah SMV semua proses yang dicentang.',
                    'Total AMV = jumlah AMV semua proses yang dicentang.',
                ],
                'catatan' => [
                    'Gambar wajib diisi saat membuat part baru, paling besar 2 MB.',
                    'Nama part tidak boleh sama dengan yang sudah ada.',
                    'Saat edit, gambar lama tetap dipakai kalau tidak memilih gambar baru.',
                ],
            ],
        ];
    }

    private function menuProses()
    {
        return [
            [
                'id' => 'operational-breakdown',
                'warna' => '#7c3aed',
                'latar' => '#f5f3ff',
                'nama' => 'Operational Breakdown',
                'icon' => 'fa-solid fa-diagram-project',
                'route' => 'IE_proses_op_breakdown',
                'fungsi' => 'Menyusun part dan proses yang dibutuhkan satu style untuk mendapatkan total SMV-nya.',
                'sumber' => [
                    ['Part', 'Master Part Process', ['ie_master_part_process']],
                    ['Proses, class, mesin, SMV', 'Master Process', ['ie_master_process']],
                    ['Product Type', 'Master Signalbit', ['masterproduct']],
                    ['Request By', 'Karyawan aktif bagian Merchandiser di HRIS', ['employee_atribut']],
                    ['Style, brand, tanggal, status', 'Diisi di menu ini', ['ie_op_breakdown']],
                ],
                'simpan' => 'Klik New, isi Style, Brand, Product Type, Request By, Request Date, Due Date, dan Picture. Centang part yang dipakai, periksa Summary Operational Breakdown, pilih Status, lalu klik Save.',
                'tabel_simpan' => ['ie_op_breakdown'],
                'hitung' => [
                    'Total SMV = jumlah SMV semua proses di part yang dicentang.',
                ],
                'catatan' => [
                    'Gambar wajib diisi saat membuat data baru.',
                    'Satu Style dan Brand hanya bisa dibuat satu kali. Kalau sudah ada, ubah lewat tombol edit.',
                    'Style diketik sendiri, tidak diambil dari data order. Pastikan penulisannya benar.',
                    'Status ada dua, yaitu DRAFT dan DONE.',
                    'Filter tanggal memakai tanggal data pertama dibuat, sedangkan kolom Tgl Input menampilkan tanggal terakhir diubah.',
                ],
            ],
        ];
    }

    private function menuLaporan()
    {
        return [
            [
                'id' => 'recap-smv',
                'warna' => '#c2410c',
                'latar' => '#fff7ed',
                'nama' => 'Recap SMV',
                'icon' => 'fa-solid fa-stopwatch',
                'route' => 'IE_lap_recap_smv',
                'fungsi' => 'Melihat SMV yang pernah dipakai tiap WS di Master Plan.',
                'sumber' => [
                    ['SMV dan tanggal plan', 'Master Plan Sewing', ['master_plan']],
                    ['WS, style, buyer', 'Data order Signalbit', ['act_costing', 'mastersupplier']],
                    ['Style Production', 'Detail sales order', ['so', 'so_det']],
                ],
                'simpan' => 'Buka menunya, data langsung tampil. Ketik buyer, WS, atau style di kotak Search untuk mencari.',
                'hitung' => [
                    'Number of Changes = banyaknya SMV berbeda di WS itu.',
                ],
                'catatan' => [
                    'Number of Changes 1 berarti SMV-nya belum pernah berubah, karena SMV pertama ikut dihitung.',
                    'SMV yang sama di beberapa tanggal plan hanya muncul satu kali.',
                    'SMV di sini dari Master Plan, bukan dari Operational Breakdown.',
                    'Plan yang sudah di-cancel tidak ikut.',
                ],
            ],
            [
                'id' => 'recap-cm-price',
                'warna' => '#0891b2',
                'latar' => '#ecfeff',
                'nama' => 'Recap CM Price',
                'icon' => 'fa-solid fa-money-bill-trend-up',
                'route' => 'IE_lap_recap_cm_price',
                'fungsi' => 'Melihat CM price tiap WS sekarang dan riwayat perubahannya, dalam Rupiah.',
                'sumber' => [
                    ['WS yang tampil', 'Master Plan Sewing', ['master_plan']],
                    ['Price', 'CM di costing', ['act_costing_mfg']],
                    ['Riwayat perubahan', 'Log perubahan costing', ['act_costing_mfg_log']],
                    ['Kurs', 'Kurs harian', ['masterrate']],
                    ['Style dan buyer', 'Data order Signalbit', ['act_costing', 'so', 'so_det', 'mastersupplier']],
                ],
                'simpan' => 'Buka menunya, data langsung tampil. Ketik buyer, WS, atau style di kotak cari. Klik Export Excel untuk mengunduhnya.',
                'hitung' => [
                    'Price dalam USD = harga × kurs harian di tanggal delivery.',
                    'Price dalam Rupiah tidak dikali kurs.',
                    'Number of Changes = banyaknya perubahan yang tercatat.',
                ],
                'catatan' => [
                    'Kolom Price adalah harga sekarang.',
                    'Price 1, Price 2, dan seterusnya adalah harga lama sebelum diubah di tanggal sebelahnya.',
                    'Kalau kurs di tanggal delivery belum ada, yang dipakai adalah kurs harian tertinggi yang pernah tercatat.',
                    'Hanya WS yang sudah punya Master Plan yang tampil.',
                    'Export Excel mengikuti hasil pencarian.',
                ],
            ],
            [
                'id' => 'output-performance',
                'warna' => '#db2777',
                'latar' => '#fdf2f8',
                'nama' => 'Output Perfomance Analyze',
                'icon' => 'fa-solid fa-ranking-star',
                'route' => 'IE_output_performance',
                'fungsi' => 'Mencari line dengan RFT, output, dan efisiensi terbaik untuk satu style.',
                'sumber' => [
                    ['Output, RFT, SMV, man power, jam kerja', 'Rekap harian Management Report', ['mgt_rep_tmp_earn']],
                    ['Nama line', 'User line', ['user_sb_wip']],
                    ['Nama leader', 'Data karyawan per line', ['output_employee_line']],
                ],
                'simpan' => 'Ketik style di Cari Style, lalu pilih dari daftar. Hasilnya langsung tampil.',
                'hitung' => [
                    'Efficiency = menit produksi ÷ menit tersedia × 100%.',
                    'AMV = Operator × Jam Kerja Act × 60 ÷ Output.',
                    'Output / Operator = pcs ÷ jumlah operator.',
                ],
                'catatan' => [
                    'Yang dibandingkan adalah hasil satu line dalam satu hari, bukan total semua hari.',
                    'Kalau RFT atau output-nya sama, yang dipilih adalah line dengan efisiensi lebih tinggi.',
                    'Angkanya dari data rekap, bukan langsung dari scan. Lihat Data diperbarui untuk waktu rekap terakhirnya.',
                    'Grafik batang menampilkan jumlah RFT, termasuk untuk Top Output.',
                    'Kalau halaman di-refresh, hasilnya kosong lagi dan style perlu dipilih ulang.',
                ],
            ],
        ];
    }
}
