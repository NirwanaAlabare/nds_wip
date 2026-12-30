<?php

namespace App\Http\Controllers;

use PDF;

class PanduanManagementReportController extends Controller
{
    public function index()
    {
        return view('panduan.index', ['page' => '', 'brandRoute' => 'all-tools', 'containerFluid' => true, 'nama' => 'Management Report', 'groups' => $this->groups()]);
    }

    public function exportPdf()
    {
        $pdf = PDF::loadView('panduan.pdf', ['nama' => 'Management Report', 'groups' => $this->groups()])->setPaper('a4', 'portrait');

        return $pdf->download('panduan-management-report.pdf');
    }

    /**
     * Isi panduan per menu navbar Management Report. Tampilannya memakai view panduan bersama (views/panduan),
     * susunan datanya dijelaskan di PanduanSewingController::groups()
     */
    private function groups()
    {
        return [
            ['id' => 'proses', 'nama' => 'Proses', 'menus' => $this->menuProses()],
            ['id' => 'laporan', 'nama' => 'Laporan', 'menus' => $this->menuLaporan()],
        ];
    }

    private function menuProses()
    {
        return [
            [
                'id' => 'proses-daily-cost',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'Daily Cost',
                'icon' => 'fa-solid fa-file-import',
                'route' => 'mgt_report_proses_daily_cost',
                'fungsi' => 'Mengunggah projection biaya bulanan per COA, lalu membaginya menjadi biaya harian.',
                'sumber' => [
                    ['No. COA dan projection', 'File Excel yang diupload', ['mgt_rep_daily_cost_tmp']],
                    ['Nama COA', 'Master COA', ['mastercoa_v2']],
                    ['Working Days', 'Kalender kerja dan hari libur di HRIS', ['dim_date', 'ref_hari_libur']],
                ],
                'simpan' => 'Pilih Periode Bulan dan Periode Tahun, klik Upload, lalu pilih file sesuai Format Upload dan klik Import. Periksa datanya di tabel, lalu klik Simpan.',
                'tabel_simpan' => ['mgt_rep_daily_cost'],
                'dipakai' => 'Laporan Daily Cost dan semua laporan Earning.',
                'hitung' => [
                    'Daily Cost = Projection ÷ Working Days.',
                    'Working Days = jumlah hari kerja di bulan itu, tidak termasuk hari libur nasional.',
                ],
                'catatan' => [
                    'Data tidak bisa disimpan kalau ada No. COA yang tidak terdaftar di Master COA.',
                    'Satu bulan hanya bisa disimpan satu kali. Kalau ada koreksi, buka detail bulan itu, klik Delete, lalu upload ulang.',
                    'Delete menghapus semua COA di bulan itu, bukan satu baris saja.',
                    'Undo menghapus hasil upload yang belum disimpan.',
                ],
            ],
        ];
    }

    private function menuLaporan()
    {
        return [
            [
                'id' => 'laporan-daily-cost',
                'warna' => '#059669',
                'latar' => '#ecfdf5',
                'nama' => 'Daily Cost',
                'icon' => 'fa-solid fa-calendar-days',
                'route' => 'mgt_report_daily_cost',
                'fungsi' => 'Melihat biaya tiap COA per tanggal dalam satu bulan.',
                'sumber' => [
                    ['Projection', 'Proses Daily Cost', ['mgt_rep_daily_cost']],
                    ['Gaji, lembur, BPJS, THR', 'Data gaji harian dari HRIS', ['mgt_rep_labor']],
                    ['COA dan bagian', 'Master COA dan master cost center', ['mastercoa_v2', 'b_master_cc']],
                    ['Hari kerja dan libur', 'Kalender kerja', ['dim_date', 'mgt_rep_hari_libur']],
                ],
                'simpan' => 'Pilih Periode Tahun dan bulan, lalu klik Submit. Klik Export Excel untuk mengunduhnya.',
                'hitung' => [
                    'Biaya per tanggal = Daily Cost + biaya gaji hari itu sesuai COA-nya.',
                    'Daily Cost = Projection ÷ jumlah hari kerja di bulan itu.',
                ],
                'catatan' => [
                    'Daily Cost hanya dihitung di hari kerja. Di hari libur yang muncul hanya biaya gaji.',
                    'Biaya gaji yang diambil dari HRIS hanya karyawan NON STAFF.',
                    'Yang tampil hanya COA yang ditandai untuk management report di Master COA.',
                    'Tombol Update Data untuk menarik ulang data gaji dari HRIS hanya tampil untuk user tertentu.',
                ],
            ],
            [
                'id' => 'earning',
                'warna' => '#7c3aed',
                'latar' => '#f5f3ff',
                'nama' => 'Earning',
                'icon' => 'fa-solid fa-money-bill-trend-up',
                'route' => 'mgt_report_earning',
                'fungsi' => 'Membandingkan earning dan biaya tiap line per WS setiap hari.',
                'sumber' => [
                    ['Data sebelum hari ini', 'Rekap earning', ['mgt_rep_tmp_earning']],
                    ['Output hari ini', 'Output QC sewing', ['output_rfts']],
                    ['SMV, man power, jam kerja', 'Master Plan Sewing', ['master_plan']],
                    ['CM price dan biaya lain', 'Costing', ['act_costing', 'act_costing_mfg', 'act_others']],
                    ['Kurs', 'Kurs harian, atau kurs BI kalau kurs harian belum ada', ['masterrate', 'master_kurs_bi']],
                    ['Biaya', 'Laporan Daily Cost', ['mgt_rep_daily_cost', 'mgt_rep_labor']],
                ],
                'simpan' => 'Isi Start Date dan End Date, lalu klik Submit. Klik Export Excel untuk mengunduhnya.',
                'hitung' => [
                    'Mins. Prod = Output × SMV. Mins. Avail = Man power × Jam kerja × 60. Eff = Mins. Prod ÷ Mins. Avail × 100%.',
                    'Est Earning = Output × CM price, dikali kurs kalau bukan Rupiah.',
                    'Full CM Price = CM price + allowance + biaya lain di costing, tanpa service, handling, import, dan shipping.',
                    'Est Full Earning = Output × Full CM Price, dikali kurs kalau bukan Rupiah.',
                    'Est Total Cost = Total biaya hari itu ÷ Total Mins. Avail semua line × Mins. Avail line.',
                    'Est Earning Mkt = Est Full Earning – Est Earning.',
                    'Balance = Earning – Cost. % Of Earn = Balance ÷ Earning × 100%.',
                ],
                'catatan' => [
                    'Est Cost Prod berisi biaya direct labor, indirect labor, dan overhead. Est Cost Mkt berisi biaya selling, general & administration, dan other expense.',
                    'Angka biaya hari ini belum memuat projection Daily Cost, jadi Balance hari ini bisa terlihat lebih besar.',
                    'Data sebelum hari ini diambil dari tabel rekap, sedangkan data hari ini dihitung langsung. Kalau Daily Cost atau costing lama diubah, laporan baru ikut berubah setelah rekapnya diperbarui.',
                    'Line sample tidak ikut dihitung.',
                ],
            ],
            [
                'id' => 'summary-production-earning',
                'warna' => '#c2410c',
                'latar' => '#fff7ed',
                'nama' => 'Summary Production Earning',
                'icon' => 'fa-solid fa-chart-line',
                'route' => 'mgt_report_sum_prod_earn',
                'fungsi' => 'Merangkum earning dan biaya per hari, dalam Rupiah dan USD, per menit dan per orang.',
                'sumber' => [
                    ['Data sebelum hari ini', 'Rekap harian', ['mgt_rep_tmp_sum_prod_earning']],
                    ['Earning dan biaya hari ini', 'Dihitung sama seperti laporan Earning', ['output_rfts', 'master_plan', 'act_costing_mfg', 'mgt_rep_daily_cost']],
                    ['Total Min dan No Of MP', 'Data kehadiran dari HRIS', ['mgt_rep_labor']],
                    ['Rate', 'Kurs tengah BI', ['master_kurs_bi']],
                ],
                'simpan' => 'Isi Start Date dan End Date, lalu klik Submit. Klik Export Excel untuk mengunduhnya.',
                'hitung' => [
                    'Balance = Est Earning – Est Total Cost.',
                    'Est Earning / Min = Est Earning ÷ Total Min. Est Cost / Min = Est Total Cost ÷ Total Min.',
                    'Est Earning / MP = Est Earning ÷ No Of MP. Est Cost / MP = Est Total Cost ÷ No Of MP.',
                    'Nilai USD = nilai Rupiah ÷ Rate.',
                ],
                'catatan' => [
                    'Total Min hanya menit hadir karyawan sewing NON STAFF, sedangkan No Of MP adalah karyawan dari semua bagian.',
                    'Kolom sebelum Rate dalam Rupiah, kolom sesudahnya dalam USD.',
                    'Kalau kurs BI tanggal itu belum ada, kolom USD tidak terisi.',
                    'Data sebelum hari ini diambil dari tabel rekap, sedangkan data hari ini dihitung langsung. Kalau Daily Cost atau costing lama diubah, laporan baru ikut berubah setelah rekapnya diperbarui.',
                ],
            ],
            [
                'id' => 'summary-production-full-earning',
                'warna' => '#4f46e5',
                'latar' => '#eef2ff',
                'nama' => 'Summary Production Full Earning',
                'icon' => 'fa-solid fa-chart-column',
                'route' => 'mgt_report_sum_full_earn',
                'fungsi' => 'Merangkum earning, full earning, serta bagian produksi dan marketing per hari.',
                'sumber' => [
                    ['Data sebelum hari ini', 'Rekap harian', ['mgt_rep_tmp_sum_prod_full_earning']],
                    ['Earning hari ini', 'Dihitung sama seperti laporan Earning', ['output_rfts', 'master_plan', 'act_costing_mfg', 'act_others']],
                    ['Biaya hari ini', 'Laporan Daily Cost', ['mgt_rep_daily_cost', 'mgt_rep_labor']],
                ],
                'simpan' => 'Isi Start Date dan End Date, lalu klik Submit. Klik Export Excel untuk mengunduhnya.',
                'hitung' => [
                    'Balance pertama = Est Earning – Est Total Cost.',
                    'Balance kedua = Est Full Earning – Est Total Cost.',
                    'Balance produksi = Est Earning Prod – Est Cost Prod.',
                    'Balance marketing = Est Earning Mkt – Est Cost Mkt.',
                ],
                'catatan' => [
                    'Rumus tiap earning dan cost sama dengan laporan Earning.',
                    'Est Total Cost tetap muncul di hari tanpa output, jadi Balance hari itu minus.',
                    'Angka biaya hari ini belum memuat projection Daily Cost, jadi Balance hari ini bisa terlihat lebih besar.',
                    'Data sebelum hari ini diambil dari tabel rekap, sedangkan data hari ini dihitung langsung. Kalau Daily Cost atau costing lama diubah, laporan baru ikut berubah setelah rekapnya diperbarui.',
                ],
            ],
            [
                'id' => 'summary-buyer',
                'warna' => '#0891b2',
                'latar' => '#ecfeff',
                'nama' => 'Summary Buyer',
                'icon' => 'fa-solid fa-handshake',
                'route' => 'mgt_report_sum_buyer',
                'fungsi' => 'Merangkum target, output, efisiensi, earning, dan biaya per buyer.',
                'sumber' => [
                    ['Target, output, dan menit', 'Rekap output sewing', ['mgt_rep_tmp_earn']],
                    ['Earning dan biaya', 'Rekap earning', ['mgt_rep_tmp_earning']],
                    ['Data hari ini', 'Output QC sewing dan Master Plan', ['output_rfts', 'master_plan']],
                    ['Pilihan buyer', 'Data order Signalbit', ['act_costing', 'so', 'mastersupplier']],
                ],
                'simpan' => 'Isi Start Date dan End Date, pilih Buyer kalau perlu, lalu klik Submit. Klik Export Excel untuk mengunduhnya.',
                'hitung' => [
                    'Qty Target = Mins. Avail ÷ SMV.',
                    'Effy = Mins. Prod ÷ Mins. Avail × 100%.',
                    'Balance = Earning – Cost.',
                    '% of Earning = Balance ÷ Earning × 100%.',
                ],
                'catatan' => [
                    'Kalau Buyer dikosongkan, semua buyer tampil.',
                    'Biaya di hari tanpa output tidak dibagi ke buyer, jadi total biayanya bisa lebih kecil dari Summary Production Earning.',
                    'Data sebelum hari ini diambil dari tabel rekap, sedangkan data hari ini dihitung langsung. Kalau Daily Cost atau costing lama diubah, laporan baru ikut berubah setelah rekapnya diperbarui.',
                ],
            ],
            [
                'id' => 'daily-earn-per-buyer',
                'warna' => '#db2777',
                'latar' => '#fdf2f8',
                'nama' => 'Daily Earn Per Buyer',
                'icon' => 'fa-solid fa-table',
                'route' => 'mgt_report_daily_earn_buyer',
                'fungsi' => 'Melihat balance full earning tiap buyer per tanggal.',
                'sumber' => [
                    ['Total Balance dan Day Off', 'Rekap harian', ['mgt_rep_tmp_sum_prod_full_earning']],
                    ['Balance per buyer', 'Rekap earning', ['mgt_rep_tmp_earning']],
                    ['Data hari ini', 'Dihitung sama seperti laporan Earning', ['output_rfts', 'master_plan']],
                ],
                'simpan' => 'Isi Start Date dan End Date, lalu klik Submit. Klik Export Excel untuk mengunduhnya.',
                'hitung' => [
                    'Total Balance = Est Full Earning – Est Total Cost di tanggal itu.',
                    'Nilai per buyer = Est Full Earning buyer – Est Total Cost buyer.',
                    'Day Off (Without Output) = Balance di hari yang tidak ada earning.',
                ],
                'catatan' => [
                    'Angka merah berarti biayanya lebih besar dari earning.',
                    'Buyer yang nilainya 0 di semua tanggal tidak ditampilkan.',
                    'Data sebelum hari ini diambil dari tabel rekap, sedangkan data hari ini dihitung langsung. Kalau Daily Cost atau costing lama diubah, laporan baru ikut berubah setelah rekapnya diperbarui.',
                ],
            ],
            [
                'id' => 'profit-line',
                'warna' => '#0f766e',
                'latar' => '#f0fdfa',
                'nama' => 'Profit Line',
                'icon' => 'fa-solid fa-chart-simple',
                'route' => 'mgt_report_profit_line',
                'fungsi' => 'Melihat untung atau rugi tiap line per tanggal.',
                'sumber' => [
                    ['Data sebelum hari ini', 'Rekap earning', ['mgt_rep_tmp_earning']],
                    ['Data hari ini', 'Dihitung sama seperti laporan Earning', ['output_rfts', 'master_plan', 'act_costing_mfg']],
                ],
                'simpan' => 'Isi Start Date dan End Date, lalu klik Submit. Klik Export Excel untuk mengunduhnya.',
                'hitung' => [
                    'Nilai per tanggal = Est Full Earning line – Est Total Cost line.',
                ],
                'catatan' => [
                    'Nilai minus berarti biaya line itu lebih besar dari earning-nya.',
                    'Nilai 0 berarti line itu tidak punya data di tanggal tersebut.',
                    'Data sebelum hari ini diambil dari tabel rekap, sedangkan data hari ini dihitung langsung. Kalau Daily Cost atau costing lama diubah, laporan baru ikut berubah setelah rekapnya diperbarui.',
                ],
            ],
        ];
    }
}
