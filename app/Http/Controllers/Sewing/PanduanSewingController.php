<?php

namespace App\Http\Controllers\Sewing;

use App\Http\Controllers\Controller;
use PDF;

class PanduanSewingController extends Controller
{
    public function index()
    {
        return view('panduan.index', ['page' => '', 'brandRoute' => 'all-tools', 'containerFluid' => true, 'nama' => 'Sewing', 'groups' => $this->groups()]);
    }

    public function exportPdf()
    {
        $pdf = PDF::loadView('panduan.pdf', ['nama' => 'Sewing', 'groups' => $this->groups()])->setPaper('a4', 'portrait');

        return $pdf->download('panduan-sewing.pdf');
    }

    /**
     * Isi panduan per menu navbar, dipakai halaman panduan dan export PDF.
     *
     * sumber = [data di layar, asal data, tabel database]
     * tabel_simpan, dipakai, dan hitung boleh tidak diisi (menu laporan tidak menyimpan data)
     */
    private function groups()
    {
        return [
            ['id' => 'master', 'nama' => 'Master', 'menus' => $this->menuMaster()],
            ['id' => 'output', 'nama' => 'Output', 'menus' => $this->menuOutput()],
            ['id' => 'defect', 'nama' => 'Defect', 'menus' => $this->menuDefect()],
            ['id' => 'report', 'nama' => 'Report', 'menus' => $this->menuReport()],
            ['id' => 'wip', 'nama' => 'WIP', 'menus' => $this->menuWip()],
            ['id' => 'sewing-in', 'nama' => 'Sewing In', 'menus' => $this->menuSewingIn()],
            ['id' => 'sewing-out', 'nama' => 'Sewing Out', 'menus' => $this->menuSewingOut()],
            ['id' => 'lainnya', 'nama' => 'Lainnya', 'menus' => $this->menuLainnya()],
        ];
    }

    private function menuMaster()
    {
        return [
            [
                'id' => 'master-line',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'Master Line',
                'icon' => 'fa-solid fa-people-group',
                'route' => 'master-line',
                'fungsi' => 'Mencatat siapa yang bertanggung jawab di tiap line per tanggal: Chief, Leader, IE, Leader QC, Mechanic, dan Technical.',
                'sumber' => [
                    ['Daftar di halaman', 'Data yang pernah disimpan di menu ini, sesuai rentang tanggal', ['output_employee_line']],
                    ['Pilihan karyawan', 'Data karyawan HRIS yang berstatus aktif, disaring menurut departemen dan jabatan', ['employee_atribut (HRIS)']],
                    ['Pilihan line', 'User line sewing yang tidak dikunci', ['userpassword']],
                ],
                'simpan' => 'Input manual lewat tombol NEW atau upload Excel. Upload Excel menyimpan Master Line sekaligus Master Plan.',
                'tabel_simpan' => ['output_employee_line', 'output_employee', 'master_plan (hanya dari upload Excel)'],
                'dipakai' => 'Chief Performance, Line Performance, dan Hourly Output.',
                'catatan' => [
                    'Leader wajib diisi. Jika belum terdaftar di HRIS, namanya bisa diketik langsung.',
                    'Saat upload Excel, jabatan selain Leader harus karyawan yang terdaftar. Jika ada yang salah, semua data belum disimpan.',
                ],
            ],
            [
                'id' => 'master-plan',
                'warna' => '#059669',
                'latar' => '#ecfdf5',
                'nama' => 'Master Plan',
                'icon' => 'fa-solid fa-gears',
                'route' => 'master-plan',
                'fungsi' => 'Mengatur rencana produksi tiap line per tanggal: WS dan color yang dikerjakan, SMV, jam kerja, man power, dan target.',
                'sumber' => [
                    ['Daftar plan', 'Plan yang tidak dibatalkan pada tanggal yang dipilih', ['master_plan']],
                    ['No. WS dan Style', 'Data costing. Pilihan WS: tipe STD, tidak cancel, tanggal costing mulai 1 Januari 2023', ['act_costing']],
                    ['Color dan Style Production', 'Detail sales order dari WS tersebut', ['so', 'so_det']],
                    ['Output (di halaman detail line)', 'Jumlah output RFT sewing yang masuk ke plan tersebut', ['output_rfts']],
                ],
                'simpan' => 'Klik nama line untuk menambah atau mengubah plan, atau upload lewat Excel.',
                'tabel_simpan' => ['master_plan'],
                'dipakai' => 'Output, defect, dan reject sewing dicatat ke plan ini, jadi plan menjadi dasar laporan output dan efisiensi.',
                'catatan' => [
                    'Plan Target dihitung otomatis: Man Power × Jam Kerja × 60 ÷ SMV. Hasilnya masih bisa diubah.',
                    'Plan yang sudah punya output, defect, atau reject tidak bisa diubah maupun dihapus. Begitu juga plan di periode yang sudah ditutup (closing).',
                    'Saat upload Excel, baris yang WS atau color-nya tidak ditemukan tidak ikut disimpan.',
                ],
            ],
            [
                'id' => 'master-defect',
                'warna' => '#dc2626',
                'latar' => '#fef2f2',
                'nama' => 'Master Defect',
                'icon' => 'fa-solid fa-circle-exclamation',
                'route' => 'master-defect',
                'fungsi' => 'Daftar jenis defect (Defect Type) dan lokasi defect (Defect Area) yang dipakai saat mencatat defect dan reject.',
                'sumber' => [
                    ['Defect Type dan Alokasi', 'Data yang dibuat di menu ini. Alokasi: Sewing, Mending, Spotcleaning, atau Shading', ['output_defect_types']],
                    ['Defect Area', 'Data yang dibuat di menu ini', ['output_defect_areas']],
                    ['Dipakai: defect', 'Jumlah defect finishing/packing dan secondary', ['output_defects_packing', 'output_secondary_out_defect']],
                    ['Dipakai: reject', 'Jumlah reject sewing, finishing/packing, packing PO, reject in, dan secondary', ['output_rejects', 'output_rejects_packing', 'output_rejects_packing_po', 'output_reject_in_detail', 'output_secondary_out_reject']],
                ],
                'simpan' => 'Input manual. Tombol tambah dan Merge Defect Type hanya tampil untuk superadmin.',
                'tabel_simpan' => ['output_defect_types', 'output_defect_areas'],
                'dipakai' => 'Pencatatan defect dan reject, serta laporan defect.',
                'catatan' => [
                    'Angka "Dipakai" belum termasuk defect sewing (output_defects).',
                    'Data yang dihapus hanya disembunyikan, jadi riwayat transaksinya tetap ada.',
                    'Merge memindahkan defect dan reject sewing serta finishing/packing dari satu type ke type lain, lalu menyembunyikan type asal.',
                ],
            ],
            [
                'id' => 'master-secondary',
                'warna' => '#7c3aed',
                'latar' => '#f5f3ff',
                'nama' => 'Master Secondary Sewing',
                'icon' => 'fa-solid fa-diagram-project',
                'route' => 'sewing-secondary-master',
                'fungsi' => 'Daftar nama proses secondary di sewing.',
                'sumber' => [
                    ['Daftar secondary', 'Data yang dibuat di menu ini dan tidak disembunyikan', ['output_secondary_master']],
                ],
                'simpan' => 'Input manual. Tambah, ubah, dan hapus hanya untuk superadmin.',
                'tabel_simpan' => ['output_secondary_master'],
                'dipakai' => 'Report Finishing, Finishing Proses, Report QC Reject, dan Report Mutasi Sewing.',
                'catatan' => [
                    'Data yang dihapus hanya disembunyikan, jadi riwayat transaksinya tetap ada.',
                ],
            ],
            [
                'id' => 'master-aql',
                'warna' => '#c2410c',
                'latar' => '#fff7ed',
                'nama' => 'Master AQL',
                'icon' => 'fa-solid fa-percent',
                'route' => 'master-aql',
                'fungsi' => 'Mengatur tarif pembayaran menurut persentase defect, lengkap dengan masa aktifnya. Tab Input AQL dipakai untuk mengisi persentase defect tiap line per tanggal.',
                'sumber' => [
                    ['Master dan tingkat tarif', 'Data yang dibuat di tab Master AQL', ['output_aql_master', 'output_aql_master_details']],
                    ['% defect per line', 'Diisi manual di tab Input AQL, bukan dihitung dari transaksi defect', ['output_aql']],
                    ['Pilihan line di Input AQL', 'Line yang punya plan di tanggal itu. Jika belum ada plan, semua line ditampilkan', ['master_plan', 'userpassword']],
                ],
                'simpan' => 'Input manual di masing-masing tab. Setiap perubahan dicatat di riwayat.',
                'tabel_simpan' => ['output_aql_master', 'output_aql_master_details', 'output_aql'],
                'dipakai' => 'Export Excel di Performance Dashboard.',
                'catatan' => [
                    'Hanya satu master yang boleh aktif untuk tanggal yang sama.',
                    'Master yang berlaku seterusnya otomatis berakhir sehari sebelum master baru mulai.',
                ],
            ],
        ];
    }

    private function menuOutput()
    {
        return [
            [
                'id' => 'daily-sewing-output',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'Daily Sewing Output',
                'icon' => 'fa-solid fa-calendar-days',
                'route' => 'daily-sewing',
                'param' => ['type' => 'output'],
                'fungsi' => 'Laporan output semua line: RFT, defect, rework, reject, target, dan efisiensi. Bisa dikelompokkan per line, WS, atau style.',
                'sumber' => [
                    ['RFT, Defect, Rework, Reject (End-line)', 'Hasil input QC End-line pada tanggal yang dipilih, ditambah data ringkasannya', ['output_rfts', 'output_defects', 'output_rejects', 'output_rfts_summary', 'output_defects_summary', 'output_rejects_summary']],
                    ['RFT, Defect, Rework, Reject (Finishing-line)', 'Sama seperti End-line, tetapi dari input QC Finishing', ['output_rfts_packing', 'output_defects_packing', 'output_rejects_packing', 'dan tabel _summary-nya']],
                    ['Target, SMV, Man Power, Jam Kerja', 'Rencana dari menu Master Plan', ['master_plan']],
                    ['NIK dan Leader', 'Data dari menu Master Line pada tanggal tersebut', ['output_employee_line']],
                    ['WS dan Style', 'Data costing', ['act_costing']],
                ],
                'simpan' => 'Klik tombol filter untuk memilih department (End-line atau Finishing-line), pengelompokan, dan periode. Hasilnya bisa di-export ke Excel.',
                'hitung' => [
                    'Actual = RFT + Rework.',
                    'Efisiensi = (Actual × SMV) ÷ (Man Power × menit kerja) × 100%.',
                    'Rate RFT, defect, dan reject dibagi total RFT + Defect + Rework + Reject. Rate defect sudah termasuk rework.',
                ],
                'catatan' => [
                    'Output dihitung menurut tanggal input, termasuk output dari plan tanggal lain.',
                    'Leader kosong berarti Master Line pada tanggal itu belum diisi.',
                    'Sebelum jam 16.00, target dan efisiensi hari ini mengikuti jam kerja yang sudah berjalan sejak 07.00.',
                ],
            ],
            [
                'id' => 'daily-sewing-line-output',
                'warna' => '#059669',
                'latar' => '#ecfdf5',
                'nama' => 'Daily Sewing Line Output',
                'icon' => 'fa-solid fa-people-line',
                'route' => 'daily-sewing',
                'param' => ['type' => 'production'],
                'fungsi' => 'Laporan output satu line per jam dalam satu hari, lengkap dengan 5 defect terbanyak.',
                'sumber' => [
                    ['RFT, Defect, Rework, Reject per jam', 'Hasil input QC End-line di line tersebut, dikelompokkan menurut jam input', ['output_rfts', 'output_defects', 'output_rejects']],
                    ['Target, SMV, Man Power', 'Rencana line dari menu Master Plan', ['master_plan']],
                    ['Data karyawan line', 'Data dari menu Master Line pada tanggal tersebut', ['output_employee_line']],
                    ['Top 5 Defects', 'Defect type dan area terbanyak dari plan di tanggal tersebut', ['output_defects', 'output_defect_types', 'output_defect_areas']],
                ],
                'simpan' => 'Pilih line dan tanggal. Halaman diperbarui otomatis setiap 30 detik, dan hasilnya bisa di-export ke Excel.',
                'hitung' => [
                    'Actual = RFT + Rework.',
                    'Efisiensi = (Actual × SMV) ÷ (Man Power × menit kerja) × 100%.',
                ],
                'catatan' => [
                    'Output dari plan yang dibatalkan tidak ikut dihitung.',
                    'Top 5 Defects mengikuti tanggal plan, sedangkan output per jam mengikuti waktu input.',
                ],
            ],
            [
                'id' => 'hourly-output',
                'warna' => '#c2410c',
                'latar' => '#fff7ed',
                'nama' => 'Hourly Output',
                'icon' => 'fa-solid fa-clock',
                'route' => 'report-hourly',
                'fungsi' => 'Laporan output per jam untuk semua line dalam satu tanggal, beserta target, efisiensi, dan perbandingan dengan hari sebelumnya.',
                'sumber' => [
                    ['Output Jam 1 sampai 13', 'Hasil input QC End-line, dikelompokkan menurut tabel jam kerja', ['output_rfts', 'dim_jam_kerja_sewing']],
                    ['SMV, Man Power, Jam Kerja, Target', 'Rencana dari menu Master Plan', ['master_plan']],
                    ['Chief dan Leader', 'Data dari menu Master Line pada tanggal tersebut', ['output_employee_line']],
                    ['Buyer, WS, Style, Product Group', 'Data costing dan sales order', ['act_costing', 'so', 'so_det', 'mastersupplier', 'masterproduct']],
                    ['Total hari dan efisiensi hari sebelumnya', 'Rekap harian yang sudah tersimpan', ['rep_hourly_output_tot_days']],
                ],
                'simpan' => 'Pilih tanggal, lalu klik cari. Export Excel tersedia harian dan bulanan.',
                'hitung' => [
                    'Efisiensi = (Output × SMV) ÷ (Man Power × menit kerja aktual) × 100%.',
                    'Jam kerja aktual dihitung sampai input terakhir line, dikurangi istirahat: 1 jam jika input terakhir setelah 12.00, atau 1,5 jam jika mulai 18.45.',
                    'RFT % = output berstatus NORMAL ÷ total output.',
                ],
                'catatan' => [
                    'Rekap hari sebelumnya baru tersimpan saat ada yang melakukan export Excel. Jika belum pernah di-export, angkanya bisa kosong atau masih memakai rekap yang lebih lama.',
                ],
            ],
            [
                'id' => 'user-line-output',
                'warna' => '#7c3aed',
                'latar' => '#f5f3ff',
                'nama' => 'User Line Output',
                'icon' => 'fa-solid fa-user',
                'route' => 'daily-sewing',
                'param' => ['type' => 'line-user'],
                'fungsi' => 'Melihat output setiap user input di masing-masing line, beserta waktu input terakhirnya.',
                'sumber' => [
                    ['Line', 'User line sewing yang tidak dikunci', ['userpassword']],
                    ['User', 'User input di line tersebut yang tidak dikunci', ['user_sb_wip']],
                    ['Output', 'RFT dan rework yang diinput user tersebut', ['output_rfts', 'output_defects', 'output_reworks']],
                    ['Last Input', 'Waktu input terakhir dari RFT, defect, rework, atau reject', ['output_rfts', 'output_defects', 'output_reworks', 'output_rejects']],
                ],
                'simpan' => 'Pilih tanggal, atau cari nama line maupun nama user.',
                'hitung' => [
                    'Output = RFT + Rework.',
                    'Total Output = jumlah output semua user di line tersebut.',
                ],
                'catatan' => [
                    'Hanya menghitung input yang tanggal plan-nya sama dengan tanggal yang dipilih. Karena itu totalnya bisa lebih kecil dari Daily Sewing Output.',
                    'User yang belum input tetap tampil dengan output 0.',
                ],
            ],
            [
                'id' => 'track-output',
                'warna' => '#0f766e',
                'latar' => '#f0fdfa',
                'nama' => 'Track Output',
                'icon' => 'fa-solid fa-shuffle',
                'route' => 'sewing-track-order-output',
                'fungsi' => 'Melacak output harian satu order per WS, style, color, line, dan size.',
                'sumber' => [
                    ['Pilihan Supplier dan WS', 'Data costing tipe STD, tidak cancel, tanggal costing mulai 1 Januari 2023', ['mastersupplier', 'act_costing']],
                    ['Output tipe QC', 'Hasil input QC End-line', ['output_rfts']],
                    ['Output tipe Finishing', 'Hasil input QC Finishing', ['output_rfts_packing']],
                    ['Output tipe Packing', 'Hasil input Packing Line', ['output_rfts_packing_po']],
                    ['Color dan Size', 'Detail sales order', ['so', 'so_det']],
                ],
                'simpan' => 'Pilih supplier, WS, dan rentang tanggal, lalu klik cari. Tipe output, color, line, dan size dipilih lewat tombol filter. Hasilnya bisa di-export ke Excel.',
                'hitung' => [
                    'Tiap kolom tanggal berisi jumlah output menurut tanggal input.',
                    'TOTAL = jumlah output dari semua tanggal yang dipilih.',
                ],
                'catatan' => [
                    'Saat WS dipilih, tanggal terisi otomatis dari plan pertama sampai output terakhir.',
                    'Size yang dibatalkan di sales order tidak ikut dihitung.',
                ],
            ],
            [
                'id' => 'undo-output-history',
                'warna' => '#dc2626',
                'latar' => '#fef2f2',
                'nama' => 'Undo Output History',
                'icon' => 'fa-solid fa-rotate-left',
                'route' => 'undo-output-history',
                'fungsi' => 'Riwayat output yang dibatalkan (undo) di QC End-line.',
                'sumber' => [
                    ['Keterangan, Total, Timestamp', 'Catatan undo pada rentang tanggal yang dipilih', ['output_undo']],
                    ['Tanggal Plan dan Line', 'Plan dari output yang di-undo', ['master_plan', 'user_sb_wip', 'userpassword']],
                    ['Worksheet, Style, Color, Size', 'Data costing dan sales order', ['act_costing', 'so', 'so_det']],
                ],
                'simpan' => 'Pilih rentang tanggal. Halaman ini hanya untuk melihat riwayat, bukan untuk melakukan undo.',
                'hitung' => [
                    'Total = jumlah data undo dengan waktu dan keterangan yang sama.',
                ],
                'catatan' => [
                    'Undo di Finishing dan Packing tidak tampil di halaman ini.',
                    'Kolom Line belum tentu sesuai dengan line yang melakukan input.',
                ],
            ],
            [
                'id' => 'check-output-qr-detail',
                'warna' => '#be185d',
                'latar' => '#fdf2f8',
                'nama' => 'Check Output QR Detail',
                'icon' => 'fa-solid fa-circle-info',
                'route' => 'check-output-qr-detail',
                'fungsi' => 'Menelusuri perjalanan satu kode QR, mulai dari loading line, QC End-line, QC Finishing, Finishing Proses, sampai Packing Line.',
                'sumber' => [
                    ['Kode QR dan data order', 'Data numbering dan order di NDS', ['year_sequence', 'master_sb_ws']],
                    ['Loading', 'Tanggal dan line saat stocker masuk ke line', ['loading_line', 'stocker_input']],
                    ['QC Endline', 'Hasil input QC End-line', ['output_rfts', 'output_defects', 'output_rejects']],
                    ['QC Finishing', 'Hasil input QC Finishing', ['output_rfts_packing', 'output_defects_packing', 'output_rejects_packing']],
                    ['Finishing Proses', 'Proses secondary sewing: masuk, keluar, defect, dan reject', ['output_secondary_in', 'output_secondary_out', 'output_secondary_out_defect', 'output_secondary_out_reject', 'output_secondary_master']],
                    ['Packing Line', 'Hasil input Packing Line beserta PO-nya', ['output_rfts_packing_po', 'ppic_master_so']],
                ],
                'simpan' => 'Isi filter atau kode numbering, lalu klik Search. Hasilnya bisa di-export ke Excel.',
                'hitung' => [
                    'Back-date input = tanggal input berbeda dari tanggal plan.',
                    'Cross-line Output = line QC End-line berbeda dari line QC Finishing.',
                    'Cross-line Loading = line loading berbeda dari line QC End-line.',
                ],
                'catatan' => [
                    'Isi minimal satu filter. Tanpa filter, data tidak ditampilkan.',
                    'Kolom yang kosong berarti kode tersebut belum tercatat di proses itu.',
                ],
            ],
        ];
    }

    private function menuDefect()
    {
        return [
            [
                'id' => 'pareto-chart',
                'warna' => '#c2410c',
                'latar' => '#fff7ed',
                'nama' => 'Pareto Chart',
                'icon' => 'fa-solid fa-triangle-exclamation',
                'route' => 'order-defects',
                'fungsi' => 'Grafik 10 jenis defect terbanyak dalam satu periode, untuk semua buyer atau satu buyer.',
                'sumber' => [
                    ['Defect department QC', 'Defect hasil input QC End-line pada rentang tanggal yang dipilih', ['output_defects']],
                    ['Defect department Finishing', 'Defect hasil input QC Finishing pada rentang tanggal yang dipilih', ['output_defects_packing']],
                    ['Nama defect', 'Defect Type dari menu Master Defect', ['output_defect_types']],
                    ['Pilihan buyer', 'Buyer yang punya plan pada rentang tanggal tersebut', ['mastersupplier', 'act_costing', 'master_plan']],
                ],
                'simpan' => 'Pilih buyer, department, dan tanggal. Awalnya menampilkan 14 hari terakhir, dan grafik diperbarui otomatis setiap 30 detik.',
                'hitung' => [
                    'Tinggi batang = jumlah defect jenis tersebut.',
                    'Warna batang mengikuti porsinya dari Total Defect: hijau sampai 5%, oranye sampai 15%, merah sampai 35%, dan hitam di atas 35%.',
                ],
                'catatan' => [
                    'Total Defect adalah jumlah dari 10 jenis yang tampil, bukan semua defect.',
                    'Defect yang sudah di-rework tetap dihitung. Defect dari plan yang dibatalkan tidak dihitung.',
                ],
            ],
            [
                'id' => 'report-defect-in-out',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'Report Defect In Out',
                'icon' => 'fa-solid fa-circle-exclamation',
                'route' => 'report-defect-in-out',
                'fungsi' => 'Rekap defect yang masuk ke Mending atau Spotcleaning, dirinci per jenis defect, line, dan style.',
                'sumber' => [
                    ['Defect yang masuk', 'Catatan defect masuk ke Mending atau Spotcleaning pada rentang tanggal yang dipilih', ['output_defect_in_out']],
                    ['Jenis defect, line, dan size', 'Data defect asalnya, dari QC End-line atau QC Finishing', ['output_defects', 'output_defects_packing', 'output_defect_types']],
                    ['Total output untuk Defect Rate', 'RFT ditambah defect yang belum di-rework pada periode yang sama', ['output_rfts', 'output_rfts_packing', 'output_defects', 'output_defects_packing']],
                    ['Worksheet, Style, Color', 'Data costing dan sales order', ['act_costing', 'so', 'so_det']],
                ],
                'simpan' => 'Pilih tanggal, Mending atau Spotcleaning, dan asal defect (QC atau Finishing). Halaman diperbarui otomatis setiap 30 detik, dan hasilnya bisa di-export ke Excel.',
                'hitung' => [
                    'Defect Rate per jenis = qty ÷ total output semua line × 100%.',
                    'Defect Rate per line = qty ÷ total output line tersebut × 100%.',
                    'Defect Rate per style = qty ÷ total output style tersebut × 100%.',
                ],
                'catatan' => [
                    'Tanggal mengikuti waktu defect masuk. Waktu keluarnya bisa dilihat di Report Defect, kolom External OUT.',
                    'Tabel STYLE dijumlahkan per worksheet. Jika satu worksheet punya beberapa color, hanya satu color yang tertulis.',
                ],
            ],
            [
                'id' => 'report-defect',
                'warna' => '#dc2626',
                'latar' => '#fef2f2',
                'nama' => 'Report Defect',
                'icon' => 'fa-solid fa-file-circle-exclamation',
                'route' => 'report-defect',
                'fungsi' => 'Daftar rinci setiap defect: order, line, jenis, lokasi, status rework, dan proses di Mending atau Spotcleaning.',
                'sumber' => [
                    ['Defect End-line', 'Hasil input QC End-line', ['output_defects']],
                    ['Defect Finishing-line', 'Hasil input QC Finishing', ['output_defects_packing']],
                    ['Defect Type dan Defect Area', 'Data dari menu Master Defect', ['output_defect_types', 'output_defect_areas']],
                    ['Rework ID', 'Catatan rework QC End-line', ['output_reworks']],
                    ['Kolom External', 'Waktu masuk, waktu keluar, dan status di Mending atau Spotcleaning', ['output_defect_in_out']],
                    ['Buyer, WS, Style, Color, Size', 'Data costing dan sales order', ['mastersupplier', 'act_costing', 'so', 'so_det']],
                ],
                'simpan' => 'Pilih tanggal, department, atau No. WS, lalu klik cari. Filter lain ada di tombol filter. Export Excel punya tiga pilihan: Defect Rate, Defect, dan Reject.',
                'hitung' => [
                    'Total = jumlah data defect sesuai filter.',
                    'Status DEFECT berarti belum di-rework, REWORKED berarti sudah.',
                ],
                'catatan' => [
                    'Defect tampil jika tanggal input atau tanggal update terakhirnya masuk rentang yang dipilih.',
                    'Jika No. WS di atas tabel dipilih, semua defect WS itu tampil tanpa dibatasi tanggal.',
                    'Filter External IN dan External OUT belum berfungsi. Rework ID untuk Finishing-line belum bisa dijadikan acuan.',
                ],
            ],
            [
                'id' => 'report-reject',
                'warna' => '#be185d',
                'latar' => '#fdf2f8',
                'nama' => 'Report Reject',
                'icon' => 'fa-solid fa-file-circle-xmark',
                'route' => 'report-reject',
                'fungsi' => 'Rekap barang yang sudah diperiksa QC Reject dan dinyatakan reject, lengkap dengan grafik penyebabnya.',
                'sumber' => [
                    ['Tanggal, Department, Qty', 'Barang yang masuk ke QC Reject dengan status rejected', ['output_reject_in']],
                    ['Defect Name dan grafik', 'Hasil pemeriksaan QC Reject. Satu barang bisa punya beberapa jenis defect', ['output_reject_in_detail', 'output_defect_types']],
                    ['Line', 'Line dari plan barang tersebut', ['master_plan']],
                    ['Buyer, Worksheet, Style, Color, Size', 'Data costing dan sales order', ['mastersupplier', 'act_costing', 'so', 'so_det']],
                ],
                'simpan' => 'Pilih tanggal dan department, tambah No. WS jika perlu, lalu klik cari. Filter lain ada di tombol filter. Hasilnya bisa di-export ke Excel.',
                'hitung' => [
                    'Qty = jumlah barang reject dengan tanggal, department, size, dan gabungan jenis defect yang sama.',
                    'Batang grafik = jumlah reject per gabungan jenis defect.',
                ],
                'catatan' => [
                    'Tanggal mengikuti waktu barang masuk ke QC Reject, bukan waktu reject diinput di line. Barang yang dinyatakan bagus (GOOD) tidak tampil.',
                    'Barang yang sama dari beberapa line digabung di satu baris, dan hanya satu line yang tertulis.',
                    'Total di bawah tabel belum mengikuti filter line, buyer, style, color, dan size. Filter Defect Areas juga belum berfungsi.',
                ],
            ],
            [
                'id' => 'defect-map',
                'warna' => '#7c3aed',
                'latar' => '#f5f3ff',
                'nama' => 'Defect Map',
                'icon' => 'fa-solid fa-map-pin',
                'route' => 'defect-map',
                'fungsi' => 'Menampilkan titik lokasi defect di atas gambar style, supaya terlihat bagian mana yang paling sering bermasalah.',
                'sumber' => [
                    ['Titik defect End-line', 'Posisi yang ditandai saat QC End-line mencatat defect', ['output_defects']],
                    ['Titik defect Finishing-line', 'Posisi yang ditandai saat QC Finishing mencatat defect', ['output_defects_packing']],
                    ['Gambar style', 'Gambar yang di-upload di menu Master Plan', ['master_plan']],
                    ['Defect Type dan Defect Area', 'Data dari menu Master Defect', ['output_defect_types', 'output_defect_areas']],
                ],
                'simpan' => 'Pilih tanggal, jenis atau lokasi defect, dan department, lalu klik cari. Hasilnya bisa di-export ke PDF.',
                'hitung' => [
                    'Satu titik = satu defect, dan warnanya menunjukkan jenis defect.',
                    'Defect List = 10 jenis defect terbanyak di tiap style, beserta jumlahnya.',
                ],
                'catatan' => [
                    'Jenis defect di luar 10 terbanyak tidak ditampilkan di gambar maupun di daftar.',
                    'End-line memakai tanggal input, sedangkan Finishing-line memakai tanggal update terakhir.',
                    'Filter Defect Status dan Size belum berfungsi. Style yang gambarnya tidak ada bisa membuat halaman terus loading.',
                ],
            ],
        ];
    }

    private function menuReport()
    {
        // Periode awal sama dengan link di navbar
        $periode = [date('Y-m-d', strtotime('-14 days')), date('Y-m-d')];

        return [
            [
                'id' => 'report-efficiency',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'Report Efficiency',
                'icon' => 'fa-solid fa-gauge-high',
                'route' => 'reportEfficiencynew',
                'fungsi' => 'Laporan efisiensi dan earning per line, WS, dan style untuk setiap tanggal.',
                'sumber' => [
                    ['Output dan RFT', 'Hasil input QC End-line. Untuk hari yang sudah lewat, angkanya diambil dari rekap harian', ['output_rfts', 'mgt_rep_tmp_earn']],
                    ['SMV, Man Power, Tgl. Plan', 'Rencana dari menu Master Plan', ['master_plan']],
                    ['CM Price dan Currency', 'Data costing', ['act_costing', 'act_costing_mfg']],
                    ['Kurs Tengah BI', 'Kurs terakhir yang tersedia sampai tanggal transaksi', ['masterrate', 'master_kurs_bi']],
                ],
                'simpan' => 'Pilih tanggal awal dan akhir, lalu klik cari. Hasilnya bisa di-export ke Excel. Tombol Download Kurs dipakai untuk mengambil data kurs BI pada tanggal tertentu.',
                'hitung' => [
                    'Mins Prod = Output × SMV.',
                    'Mins Avail = Man Power × jam kerja aktual × 60, dibagi menurut porsi output tiap WS di line itu.',
                    'Efficiency = Mins Prod ÷ Mins Avail × 100%. Target = Mins Avail ÷ SMV.',
                    'Earning = Output × CM Price, lalu dikali kurs jika bukan Rupiah.',
                ],
                'catatan' => [
                    'Tiga hari terakhir dari tanggal akhir dihitung langsung dari output, hari sebelumnya dari rekap. Jika tanggal akhir sudah lewat 30 hari, semuanya dari rekap.',
                    'Koreksi data lama baru terlihat setelah rekapnya diperbarui.',
                    'Istirahat dipotong 1 jam jika input terakhir lewat jam 12.00, dan 1,5 jam mulai 18.45.',
                ],
            ],
            [
                'id' => 'report-output-efficiency',
                'warna' => '#059669',
                'latar' => '#ecfdf5',
                'nama' => 'Report Output & Efficiency',
                'icon' => 'fa-solid fa-chart-area',
                'route' => 'reportDashboardEfficiency',
                'fungsi' => 'Dashboard efisiensi, output, target, dan earning. Isinya kartu ringkasan, grafik harian, peta efisiensi line, dan rekap per WS.',
                'sumber' => [
                    ['Efisiensi, output, target, earning', 'Sama dengan menu Report Efficiency', ['output_rfts', 'master_plan', 'mgt_rep_tmp_earn']],
                    ['Qty order', 'Qty sales order yang tidak dibatalkan', ['so_det']],
                    ['Output lalu, tanggal pertama dan terakhir', 'Seluruh output QC End-line untuk WS tersebut', ['output_rfts']],
                    ['Perubahan CM price', 'Riwayat perubahan CM price dalam 7 hari terakhir', ['act_costing_mfg_log']],
                ],
                'simpan' => 'Pilih periode, buyer, WS, atau line, lalu klik Tampilkan. Klik kartu, kotak di peta, atau baris WS untuk melihat rinciannya. Panduan lengkap ada di tombol Panduan di halamannya.',
                'hitung' => [
                    'Rumus efisiensi dan earning sama dengan Report Efficiency.',
                    'Balance = Total output – Qty order. Status Close jika Balance sudah 0 atau lebih.',
                ],
                'catatan' => [
                    'Perubahan filter baru berlaku setelah klik Tampilkan.',
                    'Kotak perubahan CM price tidak mengikuti filter. File Excel hanya mengikuti periode tanggal.',
                    'Earning untuk output lalu adalah perkiraan, karena memakai CM price dan kurs terakhir di periode.',
                ],
            ],
            [
                'id' => 'report-mutasi-sewing',
                'warna' => '#c2410c',
                'latar' => '#fff7ed',
                'nama' => 'Report Mutasi Sewing',
                'icon' => 'fa-solid fa-right-left',
                'route' => 'report_mut_output',
                'fungsi' => 'Mutasi barang di area sewing per WS, color, dan size: saldo awal, barang masuk, barang keluar, dan saldo akhir di setiap tahap.',
                'sumber' => [
                    ['Saldo awal', 'Saldo per 1 Maret 2026, ditambah semua transaksi sampai sehari sebelum periode', ['sa_report_output']],
                    ['Loading, gudang stok, dan subcont', 'Loading dari DC, pengeluaran gudang stok, serta kirim dan terima subcont', ['loading_line', 'fg_stok_bppb', 'packing_in_det', 'packing_out_det']],
                    ['Sewing dan QC Finishing', 'Output, defect, rework, dan reject dari kedua QC', ['output_rfts', 'output_defects', 'output_rejects', 'dan tabel _packing-nya']],
                    ['Finishing per proses', 'Pasang Kancing, Bartack, Heatseal, Snap, dan Embro', ['output_secondary_in', 'output_secondary_out']],
                    ['QC Reject', 'Barang yang masuk dan keluar dari QC Reject', ['output_reject_in', 'output_reject_out_detail']],
                    ['Adjustment', 'Data dari WIP Adjustment', ['wip_adjustment']],
                ],
                'simpan' => 'Pilih buyer jika perlu, isi tanggal awal dan akhir, lalu klik cari. Hasilnya bisa di-export ke Excel.',
                'hitung' => [
                    'Saldo akhir = Saldo awal + barang masuk – barang keluar + Adjustment.',
                    'Sewing: masuk = loading, gudang stok, subcont in, dan rework. Keluar = defect, reject, output, dan subcont out.',
                    'Output Sewing menjadi Terima di QC Finishing. Defect masuk ke saldo Defect dan keluar lagi setelah di-rework.',
                ],
                'catatan' => [
                    'Periode yang berakhir sebelum 1 Juli 2026 menampilkan Finishing sebagai satu kelompok. Setelahnya dipecah per proses.',
                    'Barang bagus dari QC Reject dan perpindahan antar WS ikut dihitung di saldo akhir, tetapi kolomnya tidak ada di tahap Sewing.',
                    'Mulai 1 November 2026 loading memakai rumus baru yang sama dengan Mutasi WIP DC Set. Baris yang semua angkanya 0 tidak tampil.',
                ],
            ],
            [
                'id' => 'chief-performance',
                'warna' => '#7c3aed',
                'latar' => '#f5f3ff',
                'nama' => 'Chief Performance',
                'icon' => 'fa-solid fa-user-tie',
                'route' => 'dashboard-chief-sewing-range',
                'param' => $periode,
                'fungsi' => 'Membandingkan efisiensi dan RFT setiap chief dari hari ke hari, lengkap dengan urutannya.',
                'sumber' => [
                    ['Chief dan line yang dipegang', 'Data dari menu Master Line pada tanggal tersebut', ['output_employee_line', 'userpassword']],
                    ['Output dan RFT', 'Hasil input QC End-line', ['output_rfts']],
                    ['SMV dan Man Power', 'Rencana dari menu Master Plan', ['master_plan']],
                ],
                'simpan' => 'Pilih rentang tanggal, lalu klik cari. Dari navbar, halaman langsung terbuka untuk 14 hari terakhir. Hasilnya bisa di-export ke Excel.',
                'hitung' => [
                    'Efisiensi = total (Output × SMV) ÷ total (Man Power × menit kerja) × 100%, dari semua line milik chief itu.',
                    'RFT = output yang langsung lolos ÷ total output × 100%.',
                    'Urutan chief = efisiensi + RFT periode, dari yang tertinggi.',
                ],
                'catatan' => [
                    'Line yang belum diisi di Master Line pada tanggal itu tidak ikut dihitung.',
                    'Menit kerja dihitung dari 07.00 sampai input terakhir, dipotong 1 jam jika lewat 13.00. Cara ini berbeda dengan Line Performance, jadi angkanya bisa sedikit berbeda.',
                ],
            ],
            [
                'id' => 'line-performance',
                'warna' => '#0f766e',
                'latar' => '#f0fdfa',
                'nama' => 'Line Performance',
                'icon' => 'fa-solid fa-chart-line',
                'route' => 'dashboard-leader-sewing',
                'param' => $periode,
                'fungsi' => 'Grafik efisiensi dan RFT harian setiap line beserta leader-nya.',
                'sumber' => [
                    ['Leader dan line', 'Data dari menu Master Line pada tanggal tersebut', ['output_employee_line', 'userpassword']],
                    ['Output dan RFT', 'Hasil input QC End-line', ['output_rfts']],
                    ['SMV, Man Power, jam mulai kerja', 'Rencana dari menu Master Plan', ['master_plan']],
                    ['Pilihan buyer, WS, dan style', 'Data costing dan sales order', ['mastersupplier', 'act_costing', 'so_det']],
                ],
                'simpan' => 'Pilih rentang tanggal dan buyer, lalu klik cari. Filter line, WS, style, color, dan leader ada di tombol filter. Hasilnya bisa di-export ke Excel.',
                'hitung' => [
                    'Efisiensi = total (Output × SMV) ÷ (Man Power × menit kerja) × 100%.',
                    'Menit kerja = jam mulai di Master Plan sampai input terakhir, dikurangi istirahat 1 jam (lewat 12.00) atau 1,5 jam (mulai 18.45).',
                    'RFT = output yang langsung lolos ÷ total output × 100%.',
                ],
                'catatan' => [
                    'Jika WS atau style dipilih, semua tanggal output WS itu diambil, tidak dibatasi rentang tanggal.',
                    'Line yang belum diisi di Master Line pada tanggal itu tidak tampil.',
                    'Filter Size belum berfungsi.',
                ],
            ],
            [
                'id' => 'performance-dashboard',
                'warna' => '#dc2626',
                'latar' => '#fef2f2',
                'nama' => 'Performance Dashboard',
                'icon' => 'fa-solid fa-trophy',
                'route' => 'dashboard-performa-line',
                'fungsi' => 'Ranking performa line menurut standar efisiensi dan RFT yang bisa diatur sendiri, untuk memilih line terbaik.',
                'sumber' => [
                    ['Efisiensi, RFT, dan leader', 'Sama dengan menu Line Performance', ['output_employee_line', 'output_rfts', 'master_plan']],
                    ['Buyer dan style', 'Data costing', ['mastersupplier', 'act_costing']],
                    ['% Defect AQL di file Excel', 'AQL yang sudah diinput per line per hari', ['output_aql']],
                    ['Tarif reward di file Excel', 'Data dari menu Master AQL', ['output_aql_master', 'output_aql_master_details']],
                ],
                'simpan' => 'Isi periode, buyer, minimal hari berturut-turut, dan kedua standar, lalu klik Terapkan. Hasilnya bisa di-export ke PDF atau Excel (Reward Proposal).',
                'hitung' => [
                    'Optimal = efisiensi dan RFT dua-duanya memenuhi Standar Optimal. Standar awalnya Eff minimal 90% dan RFT minimal 95%.',
                    'Belum Optimal = dua-duanya masuk Standar Belum Optimal. Standar awalnya Eff < 60% dan RFT < 90%. Selain itu Cukup.',
                    'Line masuk kelompok Optimal atau Belum Optimal jika statusnya bertahan minimal sekian hari berturut-turut sampai hari kerja terakhirnya.',
                ],
                'catatan' => [
                    'Hari libur line tidak memutus hitungan hari berturut-turut.',
                    'Line sample tidak ikut dinilai.',
                    'Penjelasan lebih lengkap ada di tombol Panduan di halamannya.',
                ],
            ],
            [
                'id' => 'sewing-out-subcont',
                'warna' => '#be185d',
                'latar' => '#fdf2f8',
                'nama' => 'Sewing Out Subcont',
                'icon' => 'fa-solid fa-truck-arrow-right',
                'route' => 'report-sewing-out-subcont',
                'fungsi' => 'Daftar barang yang dikirim ke subcont sewing, lengkap dengan dokumen pabean dan qty-nya.',
                'sumber' => [
                    ['Nomor, tanggal, PO, dan dokumen', 'Transaksi pengeluaran ke subcont', ['packing_out_h']],
                    ['Color, size, dan qty', 'Rincian pengeluaran yang masih aktif', ['packing_out_det']],
                    ['Supplier dan buyer', 'Master supplier', ['mastersupplier']],
                    ['WS, style, dan item', 'Data costing dan master item', ['act_costing', 'so', 'jo_det', 'masteritem']],
                ],
                'simpan' => 'Pilih tanggal From dan To, lalu klik Tampilkan. Hasilnya bisa di-export ke Excel.',
                'catatan' => [
                    'Tanggal mengikuti tanggal dokumen pengeluaran, bukan tanggal input.',
                    'Di tabel ini kolomnya tertulis No BPB dan Tgl BPB, tetapi isinya nomor dan tanggal pengeluaran.',
                ],
            ],
            [
                'id' => 'sewing-in-subcont',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'Sewing In Subcont',
                'icon' => 'fa-solid fa-truck-ramp-box',
                'route' => 'report-sewing-in-subcont',
                'fungsi' => 'Daftar barang yang diterima kembali dari subcont sewing, termasuk qty good, reject, dan harganya.',
                'sumber' => [
                    ['Nomor, tanggal, dan dokumen', 'Transaksi penerimaan dari subcont', ['packing_in_h']],
                    ['Qty BPB dan Qty Reject', 'Rincian penerimaan yang masih aktif', ['packing_in_det']],
                    ['Type PO dan Price', 'Purchase order subcont', ['po_header', 'po_header_draft', 'po_item']],
                    ['WS, style, supplier, dan item', 'Data costing dan master', ['act_costing', 'mastersupplier', 'masteritem']],
                ],
                'simpan' => 'Pilih tanggal From dan To, lalu klik Tampilkan. Hasilnya bisa di-export ke Excel.',
                'hitung' => [
                    'Qty Good = Qty BPB – Qty Reject.',
                    'Price = 0 jika tipe PO-nya FOC.',
                ],
                'catatan' => [
                    'Tanggal mengikuti tanggal BPB, bukan tanggal input.',
                    'Penerimaan yang nomor PO-nya tidak ada di data purchase order tidak tampil.',
                ],
            ],
            [
                'id' => 'monitoring-sewing-subcont',
                'warna' => '#059669',
                'latar' => '#ecfdf5',
                'nama' => 'Monitoring Sewing Subcont',
                'icon' => 'fa-solid fa-magnifying-glass-chart',
                'route' => 'report-sewing-monitoring-subcont',
                'fungsi' => 'Membandingkan barang yang dikirim ke subcont dengan yang sudah kembali, supaya terlihat sisa yang belum diterima.',
                'sumber' => [
                    ['Qty Out', 'Pengeluaran ke subcont', ['packing_out_h', 'packing_out_det']],
                    ['Qty In dan Qty In Reject', 'Penerimaan dari subcont', ['packing_in_h', 'packing_in_det']],
                    ['Supplier, buyer, WS, style', 'Master supplier dan data costing', ['mastersupplier', 'act_costing', 'so']],
                ],
                'simpan' => 'Klik Tampilkan untuk melihat data, lalu pakai kotak pencarian untuk menyaringnya. Hasilnya bisa di-export ke Excel.',
                'hitung' => [
                    'Balance = Qty Out – Qty In.',
                    'Qty In Good = Qty In – Qty In Reject.',
                ],
                'catatan' => [
                    'Tidak ada batas tanggal. Semua pengeluaran per PO, WS, color, dan size dijumlahkan.',
                    'Pilihan Supplier dan No PO belum berfungsi di tabel. Di file Excel, pilihan No PO masih ikut menampilkan PO lain.',
                ],
            ],
            [
                'id' => 'mutasi-sewing-subcont',
                'warna' => '#c2410c',
                'latar' => '#fff7ed',
                'nama' => 'Mutasi Sewing Subcont',
                'icon' => 'fa-solid fa-arrows-rotate',
                'route' => 'report-sewing-mutasi-subcont',
                'fungsi' => 'Mutasi barang yang sedang berada di subcont sewing: saldo awal, kirim, terima, dan saldo akhir.',
                'sumber' => [
                    ['Saldo Awal', 'Saldo awal yang di-input, ditambah transaksi sebelum periode', ['packing_saldo_subcont']],
                    ['Qty Out', 'Pengeluaran ke subcont dalam periode', ['packing_out_h', 'packing_out_det']],
                    ['Qty In', 'Penerimaan dari subcont dalam periode', ['packing_in_h', 'packing_in_det']],
                ],
                'simpan' => 'Pilih tanggal From dan To, lalu klik Tampilkan. Hasilnya bisa di-export ke Excel.',
                'hitung' => [
                    'Saldo Awal = saldo input + semua kirim sebelum periode – semua terima sebelum periode.',
                    'Saldo Akhir = Saldo Awal + Qty Out – Qty In.',
                ],
                'catatan' => [
                    'Saldo di sini adalah barang yang masih ada di subcont, bukan stok di pabrik.',
                    'Baris yang semua angkanya 0 tidak tampil.',
                ],
            ],
            [
                'id' => 'report-defect-dan-reject',
                'warna' => '#7c3aed',
                'latar' => '#f5f3ff',
                'nama' => 'Defect & Reject',
                'icon' => 'fa-solid fa-triangle-exclamation',
                'route' => 'reportDefectReject',
                'fungsi' => 'Daftar defect dan reject per nomor QR, lengkap dengan jenis, lokasi, dan status perbaikannya.',
                'sumber' => [
                    ['Defect', 'Defect dari QC End-line dan QC Finishing', ['output_defects', 'output_defects_packing']],
                    ['Reject Mati', 'Reject yang langsung dinyatakan mati oleh QC', ['output_rejects', 'output_rejects_packing']],
                    ['Proses In dan Out', 'Barang yang dikirim ke Mending atau Spotcleaning', ['output_defect_in_out']],
                    ['Defect Type dan Defect Area', 'Data dari menu Master Defect', ['output_defect_types', 'output_defect_areas']],
                ],
                'simpan' => 'Pilih tanggal, department, dan No. WS jika perlu, lalu klik cari. Hasilnya bisa di-export ke Excel.',
                'hitung' => [
                    'Satu baris = satu defect atau satu reject.',
                ],
                'catatan' => [
                    'Defect tampil jika tanggal input atau tanggal update terakhirnya masuk periode. Reject memakai tanggal input.',
                    'Reject yang berasal dari defect tampil sebagai defect dengan status rejected, bukan Reject Mati.',
                ],
            ],
            [
                'id' => 'finishing-proses',
                'warna' => '#0f766e',
                'latar' => '#f0fdfa',
                'nama' => 'Finishing Proses',
                'icon' => 'fa-solid fa-list-check',
                'route' => 'report-finishing-proses',
                'fungsi' => 'Rekap proses finishing seperti Pasang Kancing dan Bartack per line, WS, color, dan size dalam satu tabel.',
                'sumber' => [
                    ['In dan WIP', 'Barang yang masuk ke proses finishing', ['output_secondary_in']],
                    ['Output', 'Barang yang selesai diproses', ['output_secondary_out']],
                    ['Defect, Rework, Reject', 'Hasil pemeriksaan setelah proses, termasuk reject yang sudah dikembalikan', ['output_secondary_out_defect', 'output_secondary_out_reject', 'output_undo_secondary_out']],
                    ['Proses dan Line', 'Master proses, dan line asal output sewing', ['output_secondary_master', 'output_rfts', 'userpassword']],
                ],
                'simpan' => 'Pilih tanggal dan proses jika perlu, lalu klik cari. Hasilnya bisa di-export ke Excel.',
                'hitung' => [
                    'WIP = barang yang masuk dalam periode dan sampai sekarang belum keluar.',
                    'Output = barang yang langsung lolos + Rework.',
                ],
                'catatan' => [
                    'WIP bukan saldo keseluruhan. Barang yang masuk sebelum periode tidak ikut dihitung.',
                    'Tiap kolom memakai tanggal transaksinya sendiri, jadi In tidak selalu sama dengan jumlah kolom lainnya.',
                ],
            ],
            [
                'id' => 'report-sewing',
                'warna' => '#dc2626',
                'latar' => '#fef2f2',
                'nama' => 'Report Sewing',
                'icon' => 'fa-solid fa-shirt',
                'route' => 'sewing.report.index',
                'fungsi' => 'Jumlah output, defect, rework, atau reject QC End-line per buyer, WS, style, color, dan size.',
                'sumber' => [
                    ['Output Sewing', 'Barang yang lolos QC End-line', ['output_rfts']],
                    ['Defect dan Rework', 'Dipisah menurut alokasi jenis defect: Sewing, Mending, atau Spotcleaning', ['output_defects', 'output_defect_types']],
                    ['Reject', 'Reject di End-line, termasuk yang sudah dikembalikan', ['output_rejects', 'output_undo']],
                    ['Terima Reject', 'Barang bagus yang dikembalikan QC Reject ke sewing', ['output_reject_in', 'output_reject_out_detail']],
                ],
                'simpan' => 'Pilih Tipe Report, buyer, dan tanggal, lalu klik cari. Export Excel mengikuti tipe yang dipilih.',
                'hitung' => [
                    'Jumlah = banyaknya barang sesuai tipe yang dipilih.',
                    'Rework juga menghitung defect yang akhirnya di-reject, karena barangnya sama-sama keluar dari defect.',
                ],
                'catatan' => [
                    'Defect memakai tanggal input. Output, Rework, dan Reject memakai tanggal update terakhir.',
                    'Terima Reject baru tersedia mulai 1 September 2026.',
                ],
            ],
            [
                'id' => 'report-qc-finishing',
                'warna' => '#be185d',
                'latar' => '#fdf2f8',
                'nama' => 'Report QC Finishing',
                'icon' => 'fa-solid fa-clipboard-check',
                'route' => 'finishing.report.index',
                'fungsi' => 'Sama seperti Report Sewing, tetapi untuk hasil pemeriksaan QC Finishing.',
                'sumber' => [
                    ['Output Finishing', 'Barang yang lolos QC Finishing', ['output_rfts_packing']],
                    ['Defect dan Rework', 'Dipisah menurut alokasi jenis defect: Sewing, Mending, atau Spotcleaning', ['output_defects_packing', 'output_defect_types']],
                    ['Reject dan Terima Reject', 'Reject di QC Finishing, dan barang bagus yang dikembalikan QC Reject', ['output_rejects_packing', 'output_undo_packing', 'output_reject_out_detail']],
                    ['Data susulan', 'Angka tambahan yang di-input langsung ke tabel mutasi', ['inject_mutasi_sewing']],
                ],
                'simpan' => 'Pilih Tipe Report, buyer, dan tanggal, lalu klik cari. Export Excel mengikuti tipe yang dipilih.',
                'hitung' => [
                    'Jumlah = banyaknya barang sesuai tipe yang dipilih, ditambah data susulan pada periode itu.',
                    'Rework juga menghitung defect yang akhirnya di-reject.',
                ],
                'catatan' => [
                    'Defect memakai tanggal input. Output, Rework, dan Reject memakai tanggal update terakhir.',
                    'Data susulan tidak mengikuti filter buyer, jadi buyer lain bisa ikut tampil.',
                    'Terima Reject baru tersedia mulai 1 September 2026.',
                ],
            ],
            $this->menuDefectInOut('Sewing', '#2563eb', '#eff6ff', 'fa-solid fa-scissors', 'defect_inout.report.index'),
            $this->menuDefectInOut('Mending', '#059669', '#ecfdf5', 'fa-solid fa-screwdriver-wrench', 'defect_mending_inout.report.index'),
            $this->menuDefectInOut('Spotcleaning', '#c2410c', '#fff7ed', 'fa-solid fa-spray-can-sparkles', 'defect_spotcleaning_inout.report.index'),
            [
                'id' => 'report-finishing',
                'warna' => '#7c3aed',
                'latar' => '#f5f3ff',
                'nama' => 'Report Finishing',
                'icon' => 'fa-solid fa-layer-group',
                'route' => 'report-finishing',
                'fungsi' => 'Jumlah barang di proses finishing untuk satu kategori: Terima, Defect, Rework, Reject, atau Output.',
                'sumber' => [
                    ['Terima', 'Barang yang masuk ke proses finishing', ['output_secondary_in']],
                    ['Output', 'Barang yang selesai diproses', ['output_secondary_out']],
                    ['Defect, Rework, Reject', 'Hasil pemeriksaan setelah proses', ['output_secondary_out_defect', 'output_secondary_out_reject']],
                    ['Proses', 'Data dari menu Master Secondary Proses', ['output_secondary_master']],
                ],
                'simpan' => 'Pilih kategori dulu, lalu proses, buyer, dan tanggal. Klik cari untuk menampilkan data. Hasilnya bisa di-export ke Excel.',
                'hitung' => [
                    'Jumlah = banyaknya barang per proses, WS, color, dan size.',
                    'Rework juga menghitung defect yang akhirnya di-reject.',
                ],
                'catatan' => [
                    'Tabel kosong jika kategori belum dipilih.',
                    'Untuk melihat semua kategori sekaligus per line, pakai menu Finishing Proses. Cara hitungnya sedikit berbeda, jadi angkanya bisa tidak sama.',
                    'Barang dari plan yang dibatalkan tidak dihitung.',
                ],
            ],
            [
                'id' => 'report-qc-reject',
                'warna' => '#0f766e',
                'latar' => '#f0fdfa',
                'nama' => 'Report QC Reject',
                'icon' => 'fa-solid fa-ban',
                'route' => 'report-qc-reject',
                'fungsi' => 'Jumlah barang yang masuk dan keluar dari QC Reject per WS, color, dan size.',
                'sumber' => [
                    ['Terima', 'Barang yang masuk ke QC Reject', ['output_reject_in']],
                    ['Keluar Good', 'Barang yang dinyatakan bagus dan dikembalikan ke bagian asalnya', ['output_reject_out_detail', 'output_reject_in']],
                    ['Keluar Reject', 'Barang yang dipastikan reject dan dikeluarkan', ['output_reject_out_detail', 'output_reject_out']],
                    ['Data susulan', 'Angka tambahan yang di-input langsung ke tabel mutasi', ['inject_mutasi_sewing']],
                ],
                'simpan' => 'Pilih kategori dulu, lalu buyer dan tanggal. Klik cari untuk menampilkan data. Hasilnya bisa di-export ke Excel.',
                'hitung' => [
                    'Terima, Keluar Good, dan Keluar Reject = jumlah barang + data susulan.',
                    'Keluar Good Inject = data susulannya saja.',
                    'Keluar Sewing dan Keluar QC Finishing = barang bagus yang kembali ke bagian itu, tanpa data susulan.',
                ],
                'catatan' => [
                    'Tanggal keluar mengikuti waktu barang dikeluarkan dari QC Reject.',
                    'Pasang Kancing, Bartack, Heatseal, Snap, dan Embro masih menampilkan angka yang sama, yaitu gabungan semua proses finishing.',
                ],
            ],
            [
                'id' => 'cek-return-packing',
                'warna' => '#dc2626',
                'latar' => '#fef2f2',
                'nama' => 'QC Finishing Cek Return Packing',
                'icon' => 'fa-solid fa-box-open',
                'route' => 'report-qc-finishing-cek-return-packing',
                'fungsi' => 'Hasil pemeriksaan QC Finishing untuk barang yang dikembalikan dari Packing Line.',
                'sumber' => [
                    ['Nomor QR, WS, Packing Line, QC Finishing', 'Barang yang dikembalikan dari packing', ['output_rfts_packing_po_return']],
                    ['Defect dan Rework', 'Defect yang ditemukan pada barang return', ['output_defect_packing_po_return']],
                    ['Reject', 'Barang return yang dinyatakan reject', ['output_reject_packing_po_return']],
                    ['Defect Type, Area, dan Alokasi', 'Data dari menu Master Defect', ['output_defect_types', 'output_defect_areas']],
                ],
                'simpan' => 'Pilih tipe dulu (Detail atau salah satu Summary), lalu buyer dan tanggal. Klik cari untuk menampilkan data. Hasilnya bisa di-export ke Excel.',
                'hitung' => [
                    'Detail = satu baris per barang dengan status terakhirnya dalam periode.',
                    'Summary = jumlah defect, rework, atau reject per WS, style, color, dan size.',
                ],
                'catatan' => [
                    'Defect Summary menghitung semua defect, termasuk yang sudah di-rework. Karena itu jumlahnya bisa lebih besar dari status DEFECT di Detail.',
                    'Tgl Return berisi tanggal defect, rework, atau reject dicatat, bukan tanggal barang dikirim balik.',
                ],
            ],
        ];
    }

    // Report Defect Sewing, Mending, dan Spotcleaning (In/Out) hanya beda alokasi defect
    private function menuDefectInOut($alokasi, $warna, $latar, $icon, $route)
    {
        return [
            'id' => 'report-defect-' . strtolower($alokasi) . '-in-out',
            'warna' => $warna,
            'latar' => $latar,
            'nama' => "Defect $alokasi (In/Out)",
            'icon' => $icon,
            'route' => $route,
            'fungsi' => "Jumlah defect $alokasi yang masuk (IN) dan yang sudah selesai (OUT) per WS, color, dan size.",
            'sumber' => [
                ['Defect dari End-line', "Defect QC End-line dengan alokasi $alokasi", ['output_defects']],
                ['Defect dari Finishing', "Defect QC Finishing dengan alokasi $alokasi", ['output_defects_packing']],
                ['Alokasi', 'Ditentukan oleh jenis defect di menu Master Defect', ['output_defect_types']],
                ['Koreksi untuk OUT', 'Barang yang dikembalikan QC Reject dan berasal dari defect', ['output_undo', 'output_undo_packing', 'output_reject_in']],
            ],
            'simpan' => 'Pilih IN atau OUT di Tipe Report, pilih buyer dan tanggal, lalu klik Cari. Hasilnya bisa di-export ke Excel.',
            'hitung' => [
                'IN = defect yang dicatat dalam periode, gabungan End-line dan Finishing.',
                'OUT = defect yang sudah di-rework atau akhirnya di-reject dalam periode.',
            ],
            'catatan' => [
                'IN memakai tanggal input defect, OUT memakai tanggal update terakhir. Karena itu OUT bisa berasal dari defect periode sebelumnya.',
                'Angka ini dari input QC, bukan dari scan masuk dan keluar di menu Report Defect In Out.',
            ],
        ];
    }

    private function menuWip()
    {
        return [
            [
                'id' => 'line-wip',
                'warna' => '#0f766e',
                'latar' => '#f0fdfa',
                'nama' => 'Line WIP',
                'icon' => 'fa-solid fa-bars-progress',
                'route' => 'line-wip',
                'fungsi' => 'Melihat sisa barang yang belum selesai di setiap tahap, mulai dari loading ke line sampai transfer garment, per line, WS, color, dan size.',
                'sumber' => [
                    ['Last Shipment Date', 'Tanggal shipment paling akhir dari data PPIC', ['ppic_master_so', 'master_sb_ws']],
                    ['Qty Loading', 'Stocker yang masuk ke line, dikurangi reject dan ditambah penggantian di DC dan secondary', ['loading_line', 'stocker_input', 'dc_in_input', 'secondary_in_input', 'secondary_inhouse_input']],
                    ['Qty Output, Defect, Reject', 'Hasil input QC End-line. Defect hanya yang belum di-rework', ['output_rfts', 'output_defects', 'output_rejects']],
                    ['Qty QC Finishing', 'Barang yang lolos QC Finishing', ['output_rfts_packing']],
                    ['Qty Transfer Garment', 'Barang yang sudah ditransfer dari line ke packing', ['packing_trf_garment']],
                ],
                'simpan' => 'Pilih rentang tanggal shipment, lalu klik cari. Pilih line jika perlu, atau ketik di kotak bawah judul kolom untuk menyaring. Hasilnya bisa di-export ke Excel.',
                'hitung' => [
                    'WIP Sewing Line = Qty Loading – (Reject + Defect + Qty Output).',
                    'WIP Steam = Qty Output – Qty QC Finishing.',
                    'WIP QC Finishing = Qty QC Finishing – Qty Transfer Garment.',
                ],
                'catatan' => [
                    'Tanggal yang dipilih adalah tanggal shipment, bukan tanggal produksi. Semua angka dihitung dari awal order sampai sekarang.',
                    'WIP minus berarti barang yang keluar lebih banyak dari yang tercatat masuk, misalnya karena loading belum di-scan atau output diinput di line lain.',
                    'Output di line yang tidak punya loading untuk WS itu tidak tampil di baris tabel, tetapi bisa ikut terhitung di Total.',
                ],
            ],
        ];
    }

    private function menuSewingIn()
    {
        return [
            [
                'id' => 'trx-sewing-in',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'Sewing In',
                'icon' => 'fa-solid fa-qrcode',
                'route' => 'sewing-in',
                'fungsi' => 'Mencatat potongan yang masuk ke line dengan scan stocker. Satu kali simpan = satu set, yaitu semua part dari satu WS, color, dan size.',
                'sumber' => [
                    ['Pilihan Line', 'Line sewing yang masih aktif', ['userpassword']],
                    ['Data stocker dan qty', 'Stocker yang di-scan dan belum di-cancel', ['stocker_input']],
                    ['Daftar Part 1 Set', 'Susunan part yang aktif untuk style itu', ['part', 'part_detail', 'master_part']],
                    ['Sisa stocker', 'Qty stocker dikurangi yang sudah dipakai di Sewing In', ['stocker_input', 'sewing_in_detail']],
                    ['Tab Outstanding', 'Stocker yang sudah pernah dipakai tetapi masih ada sisa', ['sewing_in_detail', 'sewing_in_mutasi', 'stocker_input']],
                ],
                'simpan' => 'Pilih line, lalu scan stocker sampai semua part dalam daftar terisi. Ubah Qty Act jika perlu, lalu klik Apply. Tombol Riwayat menampilkan data yang sudah masuk dan bisa di-export ke Excel.',
                'tabel_simpan' => ['sewing_in', 'sewing_in_detail'],
                'dipakai' => 'Stok di menu Mutasi Line dan Closing Stok.',
                'hitung' => [
                    'Qty 1 Set = Qty Act terkecil dari semua part. Setiap stocker dipotong sebanyak angka ini.',
                    'Sisa stocker = Qty stocker – total yang sudah dipakai.',
                ],
                'catatan' => [
                    'WS, color, dan size semua stocker harus sama dengan stocker pertama, dan satu part hanya boleh satu stocker.',
                    'Stocker yang masih ada sisa hanya bisa dipakai di line terakhirnya. Untuk memakainya di line lain, pindahkan dulu lewat Mutasi Line.',
                    'Line yang sudah closing hari ini tidak bisa Sewing In lagi sampai besok.',
                ],
            ],
            [
                'id' => 'trx-sewing-in-mutasi',
                'warna' => '#7c3aed',
                'latar' => '#f5f3ff',
                'nama' => 'Mutasi Line',
                'icon' => 'fa-solid fa-right-left',
                'route' => 'sewing-in-mutasi',
                'fungsi' => 'Memindahkan stok Sewing In dari satu line ke line lain, baik WIP yang sudah jadi set maupun sisa stocker.',
                'sumber' => [
                    ['WIP set', 'Saldo closing terakhir ditambah transaksi sesudahnya', ['sewing_in_closing', 'sewing_in', 'sewing_in_mutasi']],
                    ['Output pengurang WIP', 'Output QC End-line dari line itu', ['output_rfts', 'user_sb_wip']],
                    ['Stocker Outstanding', 'Stocker yang masih ada sisa dan lokasi terakhirnya di line itu', ['sewing_in_detail', 'stocker_input']],
                    ['Riwayat', 'Mutasi yang sudah disimpan', ['sewing_in_mutasi']],
                ],
                'simpan' => 'Pilih Line Asal, centang WS, color, dan size yang mau dipindah, pilih Line Tujuan, isi keterangan jika perlu, lalu simpan.',
                'tabel_simpan' => ['sewing_in_mutasi'],
                'dipakai' => 'Stok line asal dan tujuan, menu Closing Stok, serta pengecekan lokasi stocker di Sewing In.',
                'hitung' => [
                    'WIP set = Saldo closing terakhir + Sewing In + Mutasi masuk – Mutasi keluar – Output.',
                ],
                'catatan' => [
                    'Yang dicentang pindah seluruhnya. Tidak bisa memindahkan sebagian qty.',
                    'Mutasi selalu tercatat dengan tanggal hari ini, dan ditolak jika salah satu line sudah closing.',
                    'WIP set yang minus tetap tampil, tetapi tidak ikut dipindah.',
                ],
            ],
            [
                'id' => 'trx-sewing-in-closing',
                'warna' => '#c2410c',
                'latar' => '#fff7ed',
                'nama' => 'Closing Stok',
                'icon' => 'fa-solid fa-lock',
                'route' => 'sewing-in-closing',
                'fungsi' => 'Mengunci stok Sewing In per line dan tanggal. Saldo akhirnya menjadi saldo awal hari berikutnya.',
                'sumber' => [
                    ['Saldo Awal', 'Stok sampai hari sebelumnya, dihitung dari closing terakhir', ['sewing_in_closing']],
                    ['Sewing In', 'Qty set yang masuk di tanggal itu', ['sewing_in']],
                    ['Mutasi In dan Mutasi Out', 'WIP set yang pindah masuk dan keluar line', ['sewing_in_mutasi']],
                    ['Output', 'Output QC End-line dari line itu', ['output_rfts', 'user_sb_wip']],
                    ['Daftar stocker', 'Stocker yang masih ada sisa di line itu', ['sewing_in_detail', 'stocker_input']],
                ],
                'simpan' => 'Pilih line dan tanggal, periksa angkanya, lalu klik tombol closing. Klik baris di Riwayat Closing untuk melihat hasil yang sudah tersimpan.',
                'tabel_simpan' => ['sewing_in_closing', 'sewing_in_closing_stocker'],
                'dipakai' => 'Saldo awal di Mutasi Line dan closing berikutnya, serta pengunci transaksi Sewing In dan mutasi.',
                'hitung' => [
                    'Saldo Akhir = Saldo Awal + Sewing In + Mutasi In – Mutasi Out – Output.',
                ],
                'catatan' => [
                    'Closing tidak bisa dibatalkan dari menu ini. Pastikan output hari itu sudah selesai diinput, karena output yang menyusul di tanggal itu tidak ikut terhitung.',
                    'Tanggal yang akan datang dan tanggal sebelum closing terakhir tidak bisa di-closing.',
                    'Output hanya dihitung untuk WS, color, dan size yang pernah masuk ke line itu lewat Sewing In atau mutasi.',
                ],
            ],
            [
                'id' => 'trx-sewing-in-subcont',
                'warna' => '#059669',
                'latar' => '#ecfdf5',
                'nama' => 'Sewing In Subcont',
                'icon' => 'fa-solid fa-truck-loading',
                'route' => 'sewing-in-subcont',
                'fungsi' => 'Mencatat barang yang diterima kembali dari subcont, termasuk qty yang reject.',
                'sumber' => [
                    ['Daftar transaksi', 'Penerimaan yang sudah dibuat, sesuai rentang tanggal', ['packing_in_h', 'packing_in_det', 'bpb']],
                    ['Pilihan No PO', 'PO yang sudah punya pengiriman di Sewing Out Subcont', ['packing_out_h']],
                    ['Supplier', 'Terisi otomatis dari PO', ['po_header', 'mastersupplier']],
                    ['Qty Pengiriman', 'Barang yang dikirim ke subcont untuk PO itu', ['packing_out_det']],
                    ['Qty Penerimaan', 'Barang yang sudah diterima sebelumnya', ['packing_in_det']],
                ],
                'simpan' => 'Buat transaksi baru, pilih No PO, isi jenis penerimaan, dokumen BC, dan no invoice. Klik Add di tiap item, isi Qty dan Qty Reject per color dan size, lalu simpan. Statusnya DRAFT sampai di-approve.',
                'tabel_simpan' => ['packing_in_h', 'packing_in_det', 'bpb'],
                'dipakai' => 'Approval Sewing In Subcont, stok di menu Sewing Out, dan report subcont.',
                'hitung' => [
                    'Outstanding = Qty Pengiriman – Qty Penerimaan – Qty Input – Qty Reject Input.',
                ],
                'catatan' => [
                    'Qty tidak bisa melebihi sisa per color dan size. Setelah disimpan, Qty Penerimaan hanya menghitung Qty, tidak termasuk Qty Reject.',
                    'Jika semua barang reject dan Qty kosong, item tidak bisa ditambahkan.',
                    'Tombol hapus hanya ada saat status DRAFT. Transaksi yang dihapus menjadi CANCEL dan tidak ikut dihitung lagi.',
                ],
            ],
            [
                'id' => 'trx-approve-sewing-in-subcont',
                'warna' => '#0f766e',
                'latar' => '#f0fdfa',
                'nama' => 'Approval Sewing In Subcont',
                'icon' => 'fa-solid fa-thumbs-up',
                'route' => 'approve-sewing-in-subcont',
                'fungsi' => 'Menyetujui penerimaan dari subcont. Saat disetujui, jurnal pembeliannya ikut dibuat.',
                'sumber' => [
                    ['Daftar transaksi', 'Sewing In Subcont yang masih DRAFT', ['packing_in_h', 'packing_in_det']],
                    ['Supplier dan Buyer', 'Dari master supplier dan costing', ['mastersupplier', 'act_costing', 'so', 'jo_det']],
                    ['Nilai jurnal', 'Qty dan harga penerimaan, pajak dari PO', ['bpb', 'po_header']],
                    ['Kurs dan akun jurnal', 'Kurs pajak di tanggal penerimaan dan master akun', ['masterrate', 'mastercoa_v2']],
                ],
                'simpan' => 'Pilih tanggal, klik Search, lihat Detail jika perlu, centang transaksi yang disetujui, lalu simpan. Status berubah dari DRAFT menjadi APPROVED.',
                'dipakai' => 'Jurnal pembelian (AP – BPB) di accounting.',
                'hitung' => [
                    'Nilai barang = (Qty – Qty Reject) × Harga PO.',
                    'Total = Nilai barang + PPN. Jika bukan IDR, dikali kurs pajak.',
                ],
                'catatan' => [
                    'Setelah APPROVED, transaksi tidak bisa dihapus lagi dari menu Sewing In Subcont. Periksa qty sebelum menyetujui.',
                    'Jika kurs di tanggal itu belum diisi, sistem memakai kurs 1.',
                ],
            ],
        ];
    }

    private function menuSewingOut()
    {
        return [
            [
                'id' => 'trx-sewing-out-subcont',
                'warna' => '#c2410c',
                'latar' => '#fff7ed',
                'nama' => 'Sewing Out Subcont',
                'icon' => 'fa-solid fa-shipping-fast',
                'route' => 'sewing-out-subcont',
                'fungsi' => 'Mencatat barang yang dikirim ke subcont berdasarkan PO.',
                'sumber' => [
                    ['Daftar transaksi', 'Pengiriman yang sudah dibuat, sesuai rentang tanggal', ['packing_out_h', 'packing_out_det']],
                    ['Pilihan No PO', 'PO jenis P yang sudah di-approve, mulai tahun 2025', ['po_header']],
                    ['Item dan Qty PO', 'Isi PO beserta WS dan style', ['po_item', 'bom_jo_item', 'act_costing', 'so', 'masteritem']],
                    ['Color dan Size', 'Dari sales order', ['so_det']],
                    ['Qty Out', 'Barang yang sudah dikirim sebelumnya untuk PO itu', ['packing_out_det']],
                ],
                'simpan' => 'Buat transaksi baru, pilih No PO dan tujuan kirim, isi jenis pengeluaran, dokumen BC, serta berat garment dan karton. Klik Add di tiap item, isi qty per color dan size, lalu simpan. Statusnya DRAFT sampai di-approve.',
                'tabel_simpan' => ['packing_out_h', 'packing_out_det', 'bppb'],
                'dipakai' => 'Approval Sewing Out Subcont, daftar PO di Sewing In Subcont, dan report subcont.',
                'hitung' => [
                    'Balance = Qty PO – Qty Out – Qty Input.',
                ],
                'catatan' => [
                    'Sistem tidak menolak qty yang melebihi PO. Periksa kolom Balance, jika minus berarti kelebihan kirim.',
                    'Tombol PL mengunduh packing list dalam bentuk Excel.',
                    'Tombol hapus hanya ada saat status DRAFT. Transaksi yang dihapus menjadi CANCEL.',
                ],
            ],
            [
                'id' => 'trx-approve-sewing-out-subcont',
                'warna' => '#0f766e',
                'latar' => '#f0fdfa',
                'nama' => 'Approval Sewing Out Subcont',
                'icon' => 'fa-solid fa-thumbs-up',
                'route' => 'approve-sewing-out-subcont',
                'fungsi' => 'Menyetujui pengiriman ke subcont yang masih DRAFT.',
                'sumber' => [
                    ['Daftar transaksi', 'Sewing Out Subcont yang masih DRAFT', ['packing_out_h', 'packing_out_det']],
                    ['Supplier dan Buyer', 'Dari master supplier dan costing', ['mastersupplier', 'act_costing', 'so', 'jo_det']],
                    ['Detail', 'Isi pengiriman per WS, item, color, dan size', ['packing_out_det', 'masteritem']],
                ],
                'simpan' => 'Pilih tanggal, klik Search, lihat Detail jika perlu, centang transaksi yang disetujui, lalu simpan. Status berubah dari DRAFT menjadi APPROVED, dan data pengeluaran di Signalbit (bppb) ikut terkonfirmasi.',
                'catatan' => [
                    'Setelah APPROVED, transaksi tidak bisa dihapus lagi dari menu Sewing Out Subcont.',
                    'Berbeda dengan approval Sewing In Subcont, approval ini tidak membuat jurnal.',
                    'Barang yang masih DRAFT sudah bisa diterima di Sewing In Subcont, jadi approval sebaiknya tidak ditunda.',
                ],
            ],
            [
                'id' => 'trx-sewing-out',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'Sewing Out',
                'icon' => 'fa-solid fa-sign-out-alt',
                'route' => 'sewing-out',
                'fungsi' => 'Mencatat barang hasil subcont yang dikeluarkan ke bagian produksi di dalam pabrik.',
                'sumber' => [
                    ['Daftar transaksi', 'Sewing Out yang sudah dibuat, sesuai rentang tanggal', ['sewing_out_h', 'sewing_out_det']],
                    ['Pilihan No PO', 'PO yang sudah punya penerimaan di Sewing In Subcont', ['packing_in_h']],
                    ['Tujuan Kirim', 'Supplier yang namanya mengandung "Production -"', ['mastersupplier']],
                    ['Qty In', 'Barang yang diterima dari subcont untuk PO itu', ['packing_in_det']],
                    ['Qty Out', 'Barang yang sudah dikeluarkan sebelumnya', ['sewing_out_det']],
                ],
                'simpan' => 'Buat transaksi baru, pilih No PO dan tujuan kirim. Klik Add di tiap item, isi qty per color dan size, lalu simpan. Daftarnya bisa dicetak ke PDF per transaksi atau di-export ke Excel.',
                'tabel_simpan' => ['sewing_out_h', 'sewing_out_det'],
                'dipakai' => 'Report Sewing Out.',
                'hitung' => [
                    'Balance = Qty In – Qty Out – Qty Input.',
                ],
                'catatan' => [
                    'Qty tidak bisa melebihi stok per color dan size. Qty reject dari subcont tidak termasuk stok.',
                    'Menu ini belum punya approval, jadi status tetap DRAFT dan transaksi masih bisa diedit atau dibatalkan.',
                    'Jangan tertukar dengan Sewing Out Subcont, yang mencatat pengiriman ke luar pabrik.',
                ],
            ],
        ];
    }

    // Menu navbar yang hanya berupa ikon (dipakai juga di PanduanToolsController)
    public function menuLainnya()
    {
        return [
            [
                'id' => 'dashboard-wip',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'Dashboard WIP',
                'icon' => 'fa-solid fa-pager',
                'route' => 'dashboard-wip',
                'fungsi' => 'Halaman kumpulan dashboard sewing: output tiap line, performa chief dan leader, serta ringkasan factory.',
                'sumber' => [
                    ['Daftar line', 'User line sewing yang masih aktif', ['userpassword']],
                    ['Target dan jam kerja', 'Master Plan', ['master_plan']],
                    ['Output dan defect', 'Hasil input QC Sewing', ['output_rfts', 'output_defects']],
                    ['Chief dan leader', 'Menu Master Line', ['output_employee_line']],
                ],
                'simpan' => 'Klik nomor line untuk membuka dashboard line itu. Untuk dashboard chief, leader, atau factory, klik kartunya, pilih periode bila diminta, lalu dashboard terbuka di tab baru.',
                'hitung' => [
                    'Target sekarang = Target per menit × Menit kerja yang sudah berjalan.',
                    'Efisiensi di dashboard line = Total output ÷ Target sekarang × 100%.',
                    'RFT = Output tanpa defect ÷ (Total output + Defect) × 100%.',
                ],
                'catatan' => [
                    'Dashboard line hanya menampilkan data kalau line itu punya Master Plan yang tidak dibatalkan di hari tersebut.',
                    'Efisiensi di dashboard line dibanding target berjalan, jadi angkanya bisa berbeda dari efisiensi di dashboard chief dan leader yang memakai SMV dan man power.',
                    'Factory Dashboard dan Factory Defect Dashboard dibuka dari server lain, jadi hanya bisa diakses dari jaringan pabrik.',
                ],
            ],
            [
                'id' => 'sewing-tools',
                'warna' => '#c2410c',
                'latar' => '#fff7ed',
                'nama' => 'Sewing Tools',
                'icon' => 'fa-solid fa-toolbox',
                'route' => 'sewing-tools',
                'fungsi' => 'Kumpulan alat untuk mengubah, membatalkan, memindahkan, dan memperbaiki data output sewing.',
                'sumber' => [
                    ['Modify Data', 'Output QC Sewing, QC Finishing, dan Packing PO', ['output_rfts', 'output_rfts_packing', 'output_rfts_packing_po']],
                    ['Defect dan reject', 'Defect In Out dan Reject In Out', ['output_defect_in_out', 'output_reject_in']],
                    ['Transfer Data', 'Output dan Master Plan per line', ['master_plan', 'output_rfts']],
                    ['Inject Mutasi Sewing', 'File Excel yang di-upload', ['inject_mutasi_sewing']],
                    ['Riwayat Undo', 'Catatan perubahan dari alat ini', ['output_modify_logs', 'output_undo']],
                ],
                'simpan' => 'Cari alatnya lewat kotak pencarian, lalu klik. Untuk Modify Output, Defect, Reject, dan Secondary, pilih Manual bila datanya tanpa QR, atau QR bila ada kode numbering. Untuk membatalkan undo, buka Riwayat Undo lalu restore.',
                'tabel_simpan' => ['output_rfts', 'output_defects', 'output_rejects', 'output_rfts_packing_po', 'master_plan', 'output_modify_logs'],
                'dipakai' => 'Semua laporan output, defect, reject, dan WIP sewing.',
                'catatan' => [
                    'Hanya untuk role superadmin. User lain tidak melihat ikonnya dan tidak bisa membuka menunya.',
                    'Modify dan undo ditolak kalau periodenya sudah closing.',
                    'Tanggal Packing PO tidak bisa dibuat lebih awal dari tanggal QC Finishing.',
                    'Line Migration memindahkan semua output QC Sewing di Master Plan itu ke line baru, lalu Master Plan lamanya dibatalkan. Alat ini tidak mengecek closing.',
                    'Alat Fix langsung memperbaiki banyak data sekaligus. Fix di Check Mismatched Master Plan bisa membuat Master Plan baru kalau tidak ada yang cocok.',
                    'Refresh Mutasi WIP dan Refresh Rekap Reject Out bisa berjalan lama, dan hanya satu user yang bisa menjalankannya dalam satu waktu.',
                    'Kalau data yang sama di-undo beberapa kali, restore dulu undo yang terbaru.',
                ],
            ],
        ];
    }
}
