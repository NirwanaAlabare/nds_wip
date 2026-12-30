<?php

namespace App\Http\Controllers;

use PDF;

class PanduanFabricInspectionController extends Controller
{
    public function index()
    {
        return view('panduan.index', ['page' => '', 'brandRoute' => 'all-tools', 'containerFluid' => true, 'nama' => 'Fabric Inspection', 'groups' => $this->groups()]);
    }

    public function exportPdf()
    {
        $pdf = PDF::loadView('panduan.pdf', ['nama' => 'Fabric Inspection', 'groups' => $this->groups()])->setPaper('a4', 'portrait');

        return $pdf->download('panduan-fabric-inspection.pdf');
    }

    /**
     * Isi panduan per menu navbar Fabric Inspection. Tampilannya memakai view panduan bersama (views/panduan),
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
                'id' => 'critical-defect',
                'warna' => '#dc2626',
                'latar' => '#fef2f2',
                'nama' => 'Critical Defect',
                'icon' => 'fa-solid fa-triangle-exclamation',
                'route' => 'qc_inspect_master_critical_defect_show',
                'fungsi' => 'Mengatur daftar cacat kain yang bisa dipilih saat inspect.',
                'sumber' => [
                    ['Daftar cacat', 'Diisi langsung di menu ini', ['qc_inspect_master_defect']],
                ],
                'simpan' => 'Klik Add Critical Defect, isi nama cacatnya, pilih Point Defect (KNITTING DEFECT atau DYEING DEFECT), lalu simpan.',
                'tabel_simpan' => ['qc_inspect_master_defect'],
                'dipakai' => 'Form Inspect, foto defect di Packing List, dan kolom defect di Report Inspection Roll.',
                'catatan' => [
                    'Cacat dengan Point Defect yang sama tidak bisa ditambah dua kali.',
                    'Data yang sudah disimpan tidak bisa diubah atau dihapus dari menu ini, jadi cek dulu penulisannya.',
                ],
            ],
            [
                'id' => 'founding-issue',
                'warna' => '#c2410c',
                'latar' => '#fff7ed',
                'nama' => 'Founding Issue',
                'icon' => 'fa-solid fa-flag',
                'route' => 'qc_inspect_master_founding_issue_show',
                'fungsi' => 'Mengatur daftar masalah lain pada kain yang bisa dipilih di Form Inspect.',
                'sumber' => [
                    ['Daftar founding issue', 'Diisi langsung di menu ini', ['qc_inspect_master_founding_issue']],
                ],
                'simpan' => 'Klik Add Founding Issue, isi namanya, lalu simpan.',
                'tabel_simpan' => ['qc_inspect_master_founding_issue'],
                'dipakai' => 'Form Inspect. Roll yang diberi founding issue tidak bisa mendapat hasil PASS.',
                'catatan' => [
                    'Nama yang sama tidak bisa ditambah dua kali.',
                    'Data yang sudah disimpan tidak bisa diubah atau dihapus dari menu ini.',
                ],
            ],
        ];
    }

    private function menuProses()
    {
        return [
            [
                'id' => 'packing-list',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'Packing List',
                'icon' => 'fa-solid fa-clipboard-list',
                'route' => 'qc_inspect_proses_packing_list',
                'fungsi' => 'Membuat form inspect dari kain yang diterima, lalu melihat hasil inspect per lot.',
                'sumber' => [
                    ['Kain diterima', 'Penerimaan fabric di Warehouse', ['whs_inmaterial_fabric', 'whs_inmaterial_fabric_det', 'whs_lokasi_inmaterial']],
                    ['Barang, buyer, style', 'Master barang dan data order', ['masteritem', 'jo_det', 'so', 'act_costing', 'mastersupplier']],
                    ['Batas point', 'Warehouse > Master Group Inspect', ['qc_inspect_master_group_inspect']],
                    ['Hasil inspect', 'Menu Form Inspect', ['qc_inspect_form', 'qc_inspect_form_det']],
                ],
                'simpan' => 'Cari tanggal BPB, buka detail, pilih Group Inspect dan isi Cek Inspect (%). Klik Calculate, lalu Generate. Setelah inspect selesai, klik Blanket untuk mengisi foto dan rate.',
                'tabel_simpan' => ['qc_inspect_form', 'qc_inspect_form_blanket', 'qc_inspect_packing_list_defect'],
                'dipakai' => 'Form Inspect dan semua laporan inspection.',
                'hitung' => [
                    'Jml Roll (Cek) = Jml Roll per lot × Cek Inspect (%), dibulatkan ke atas. Satu roll dicek = satu form.',
                    'Shipment Point = rata-rata point semua form yang selesai di lot itu.',
                    'Visual Defect Result PASS bila Shipment Point tidak lebih dari Max Shipment Point. Lebih dari itu REJECT.',
                    'Blanket PASS bila rate 4 ke atas. Di bawah 4 REJECT, kecuali dicentang Pass With Condition.',
                    'Final Inspect Result PASS bila visual dan blanket PASS. Salah satu REJECT = REJECT.',
                ],
                'catatan' => [
                    'Baris hijau di daftar berarti sudah dibuatkan form. Tombol PDF muncul setelah semua form selesai.',
                    'Final Inspect Result masih "-" selama blanket belum diisi.',
                    'Lot yang REJECT di inspect pertama bisa dibuatkan form kedua (Generate) atau diterima dengan syarat (Pass With Condition).',
                    'Foto blanket maksimal 5 MB dan wajib saat pertama kali diisi.',
                    'Tombol Defect di daftar dipakai untuk upload foto cacat dan mencetak PDF-nya.',
                ],
            ],
            [
                'id' => 'form-inspect',
                'warna' => '#059669',
                'latar' => '#ecfdf5',
                'nama' => 'Form Inspect',
                'icon' => 'fa-solid fa-magnifying-glass',
                'route' => 'qc_inspect_proses_form_inspect',
                'fungsi' => 'Mencatat hasil pemeriksaan kain per roll sampai keluar hasil PASS, HOLD, atau REJECT.',
                'sumber' => [
                    ['Daftar form', 'Dibuat dari menu Packing List', ['qc_inspect_form']],
                    ['Operator', 'Data karyawan HRIS', ['employee_atribut']],
                    ['Barcode roll', 'Stok roll di Warehouse', ['whs_lokasi_inmaterial']],
                    ['Pilihan length, defect, issue', 'Master inspect', ['qc_inspect_master_lenght', 'qc_inspect_master_defect', 'qc_inspect_master_founding_issue']],
                ],
                'simpan' => 'Buka form, scan operator, lalu scan barcode roll. Isi berat, lebar, dan gramage. Catat cacat per length, isi panjang bintex dan aktual, klik Calculate, lalu Finish.',
                'tabel_simpan' => ['qc_inspect_form', 'qc_inspect_form_det'],
                'dipakai' => 'Hasil lot di Packing List, Report Inspection Roll, dan Report Inspection Lot.',
                'hitung' => [
                    'Point cacat: sampai 3" × 1, 3"–6" × 2, 6"–9" × 3, lebih dari 9" × 4.',
                    'Act Point = (Total point × 36 × 100) ÷ (Rata-rata cuttable width × Panjang aktual).',
                    'Visual PASS bila Act Point tidak lebih dari batas individu di Group Inspect. Lebih dari itu REJECT.',
                    'Short roll PASS bila kurangnya di bawah 3 inch (lebar) dan di bawah 3 yard (panjang). Selain itu HOLD.',
                    'Final Result: visual REJECT = REJECT. Visual PASS tapi short roll HOLD atau ada founding issue = HOLD. Selain itu PASS.',
                ],
                'catatan' => [
                    'Warna baris: putih = belum mulai, kuning = operator sudah scan, biru = sedang inspect, hijau = selesai.',
                    'Barcode harus cocok dengan barang, WS, lot, dan warna di form, dan belum dipakai form lain.',
                    'No. Mesin terisi dari nama user yang login.',
                    'Klik Calculate dulu sebelum Finish. Setelah Finish data tidak bisa diubah.',
                ],
            ],
            [
                'id' => 'fabric-relaxation',
                'warna' => '#0891b2',
                'latar' => '#ecfeff',
                'nama' => 'Fabric Relaxation',
                'icon' => 'fa-solid fa-hourglass-half',
                'route' => 'qc_inspect_proses_fabric_relaxation',
                'fungsi' => 'Mencatat proses relaxation per roll dan kapan kain selesai relax.',
                'sumber' => [
                    ['Operator', 'Data karyawan HRIS', ['employee_atribut']],
                    ['Barcode roll', 'Stok roll di Warehouse', ['whs_lokasi_inmaterial']],
                ],
                'simpan' => 'Klik New, scan operator dan barcode roll, isi Durasi Relax (jam), lalu simpan. Buka lagi form-nya dari daftar dan klik Finish Form.',
                'tabel_simpan' => ['qc_inspect_fabric_relaxation'],
                'hitung' => [
                    'Selesai relax = Waktu klik Finish Form + Durasi Relax (jam).',
                ],
                'catatan' => [
                    'Waktu relax mulai dihitung saat Finish Form diklik, bukan saat form dibuat.',
                    'Durasi masih bisa diubah sebelum Finish Form. Setelah itu data terkunci.',
                    'Satu barcode hanya bisa diinput satu kali.',
                    'Daftar awalnya hanya menampilkan hari ini. Ubah tanggal untuk melihat form lama.',
                    'Centang beberapa form untuk mencetak stiker sekaligus. Daftar bisa di-export ke Excel.',
                ],
            ],
            [
                'id' => 'print-bintex-shade-band',
                'warna' => '#7c3aed',
                'latar' => '#f5f3ff',
                'nama' => 'Print Bintex Shade Band',
                'icon' => 'fa-solid fa-print',
                'route' => 'qc_inspect_print_bintex_shade_band',
                'fungsi' => 'Mencetak stiker barcode roll untuk potongan kain shade band.',
                'sumber' => [
                    ['Daftar roll', 'Penerimaan fabric di Warehouse', ['whs_inmaterial_fabric', 'whs_inmaterial_fabric_det', 'whs_lokasi_inmaterial']],
                ],
                'simpan' => 'Pilih tanggal BPB, klik Cari, centang roll yang dibutuhkan, lalu klik Print.',
                'catatan' => [
                    'Menu ini hanya mencetak, tidak menyimpan data.',
                    'Isi stiker: lot, no roll, qty, satuan, ID item, dan barcode.',
                    'Barcode di stiker dipakai untuk scan di menu Shade Band.',
                ],
            ],
            [
                'id' => 'shade-band',
                'warna' => '#db2777',
                'latar' => '#fdf2f8',
                'nama' => 'Shade Band',
                'icon' => 'fa-solid fa-palette',
                'route' => 'qc_inspect_shade_band',
                'fungsi' => 'Mengelompokkan roll kain berdasarkan warnanya ke group A sampai Z.',
                'sumber' => [
                    ['Barcode roll', 'Stok roll di Warehouse', ['whs_lokasi_inmaterial']],
                    ['Hasil scan sementara', 'Scan yang belum disimpan, per user', ['qc_inspect_shade_band_tmp']],
                ],
                'simpan' => 'Klik New, scan barcode roll satu per satu, pilih Group, lalu klik Simpan. Semua roll di daftar masuk ke group itu.',
                'tabel_simpan' => ['qc_inspect_shade_band'],
                'dipakai' => 'Report Shade Band.',
                'catatan' => [
                    'Satu barcode hanya bisa masuk satu group. Barcode yang sedang ada di daftar scan user lain juga ditolak.',
                    'Roll yang salah scan bisa dihapus sebelum disimpan. Setelah disimpan, group tidak bisa diubah dari menu ini.',
                    'Centang roll di daftar lalu klik Print untuk mencetak stiker group.',
                ],
            ],
        ];
    }

    private function menuLaporan()
    {
        return [
            [
                'id' => 'report-inspection-roll',
                'warna' => '#4f46e5',
                'latar' => '#eef2ff',
                'nama' => 'Report Inspection Roll',
                'icon' => 'fa-solid fa-scroll',
                'route' => 'qc_inspect_laporan_roll',
                'fungsi' => 'Melihat hasil inspect lengkap per roll: berat, lebar, panjang, cacat, dan hasil akhirnya.',
                'sumber' => [
                    ['Hasil inspect', 'Form Inspect yang sudah selesai', ['qc_inspect_form', 'qc_inspect_form_det']],
                    ['Batas point', 'Warehouse > Master Group Inspect', ['qc_inspect_master_group_inspect']],
                    ['Kolom defect', 'Master Critical Defect', ['qc_inspect_master_defect']],
                ],
                'simpan' => 'Pilih tanggal selesai inspect, lalu klik cari. Hasilnya bisa di-export ke Excel.',
                'hitung' => [
                    'Lbs = Kg × 2,205. CM = Inch × 2,54. Meter = Yard × 0,9144.',
                    'Point dihitung sama seperti Act Point di Form Inspect.',
                    'Grade A bila point tidak lebih dari Standard (batas individu). Lebih dari itu Grade B.',
                ],
                'catatan' => [
                    'Hanya form yang sudah Finish yang tampil.',
                    'Tanggal yang dipakai adalah tanggal selesai inspect, bukan tanggal BPB.',
                ],
            ],
            [
                'id' => 'report-inspection-lot',
                'warna' => '#0f766e',
                'latar' => '#f0fdfa',
                'nama' => 'Report Inspection Lot',
                'icon' => 'fa-solid fa-layer-group',
                'route' => 'qc_inspect_laporan_lot',
                'fungsi' => 'Melihat rangkuman hasil inspect per lot, termasuk hasil blanket dan perkiraan reject.',
                'sumber' => [
                    ['Penerimaan kain', 'Penerimaan fabric di Warehouse', ['whs_inmaterial_fabric', 'whs_lokasi_inmaterial']],
                    ['Hasil inspect', 'Form Inspect yang sudah selesai', ['qc_inspect_form', 'qc_inspect_form_det']],
                    ['Hasil blanket', 'Blanket di menu Packing List', ['qc_inspect_form_blanket']],
                    ['Batas point', 'Warehouse > Master Group Inspect', ['qc_inspect_master_group_inspect']],
                ],
                'simpan' => 'Pilih tanggal, lalu klik cari. Hasilnya bisa di-export ke Excel.',
                'hitung' => [
                    'Average Point = rata-rata point semua form selesai di lot itu.',
                    'Visual PASS bila Average Point kurang dari Standard (batas shipment). Selain itu REJECT.',
                    'Blanket PASS bila rate 4 ke atas.',
                    'Final Result PASS bila visual dan blanket PASS.',
                    'Est Reject Panel = Rata-rata point cacat per form × Jml Roll.',
                ],
                'catatan' => [
                    'Label tanggalnya "Tgl Selesai", tetapi yang dipakai adalah tanggal BPB.',
                    'Lot yang belum punya form selesai tidak tampil. Final Result masih "-" bila blanket belum diisi.',
                    'Hasil Pass With Condition tidak dibedakan di laporan ini, jadi bisa berbeda dengan menu Packing List.',
                    'Point yang tepat sama dengan batas dihitung REJECT di sini, sedangkan di Packing List masih PASS.',
                ],
            ],
            [
                'id' => 'report-shade-band',
                'warna' => '#c2410c',
                'latar' => '#fff7ed',
                'nama' => 'Report Shade Band',
                'icon' => 'fa-solid fa-swatchbook',
                'route' => 'qc_inspect_report_shade_band',
                'fungsi' => 'Mengisi hasil pemeriksaan shade band per group, lalu mencetak laporan dan stikernya.',
                'sumber' => [
                    ['Group dan jumlah roll', 'Menu Shade Band', ['qc_inspect_shade_band']],
                    ['Hasil, keterangan, foto', 'Diisi di menu ini', ['qc_inspect_shade_band_result']],
                ],
                'simpan' => 'Klik ikon kaca pembesar di kolom Act, upload foto, pilih Result (Pass, Reject, atau Pass With Condition), isi keterangan, lalu simpan.',
                'tabel_simpan' => ['qc_inspect_shade_band_result'],
                'catatan' => [
                    'Tombol Print baru muncul setelah Result diisi. Tombol Sticker selalu ada.',
                    'Foto wajib diisi dan maksimal 5 MB. Foto bisa dihapus lalu diganti.',
                    'Pilihan tanggal belum menyaring data, jadi semua group selalu tampil. Pakai kotak cari di kepala kolom.',
                ],
            ],
        ];
    }
}
