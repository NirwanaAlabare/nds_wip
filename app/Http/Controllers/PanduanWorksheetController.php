<?php

namespace App\Http\Controllers;

use PDF;

class PanduanWorksheetController extends Controller
{
    public function index()
    {
        return view('panduan.index', ['page' => '', 'brandRoute' => 'all-tools', 'containerFluid' => true, 'nama' => 'Worksheet', 'groups' => $this->groups()]);
    }

    public function exportPdf()
    {
        $pdf = PDF::loadView('panduan.pdf', ['nama' => 'Worksheet', 'groups' => $this->groups()])->setPaper('a4', 'portrait');

        return $pdf->download('panduan-worksheet.pdf');
    }

    /**
     * Isi panduan per menu navbar Worksheet. Tampilannya memakai view panduan bersama (views/panduan),
     * susunan datanya dijelaskan di PanduanSewingController::groups()
     */
    private function groups()
    {
        return [
            ['id' => 'track', 'nama' => 'Track', 'menus' => $this->menuTrack()],
        ];
    }

    private function menuTrack()
    {
        return [
            [
                'id' => 'worksheet',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'Worksheet',
                'icon' => 'fa-solid fa-file-invoice',
                'route' => 'track-ws',
                'fungsi' => 'Memantau progres tiap WS dari marker sampai packing sewing, dirinci per color, size, dan panel.',
                'sumber' => [
                    ['WS, qty, dan tanggal kirim', 'Data order', ['master_sb_ws']],
                    ['Cut Marker', 'Marker', ['marker_input', 'marker_input_detail']],
                    ['Cut Form', 'Form Cutting', ['form_cut_input']],
                    ['Stocker', 'Stocker', ['stocker_input']],
                    ['DC, Secondary In, Secondary Inhouse', 'DC', ['dc_in_input', 'secondary_in_input', 'secondary_inhouse_input']],
                    ['QC Sewing dan Packing Sewing', 'Output line Signalbit', ['output_rfts', 'output_rfts_packing']],
                    ['Part dan Roll di halaman detail', 'Part dan pemakaian kain di Cutting', ['part', 'part_detail', 'form_cut_input_detail']],
                    ['Output Line di halaman detail', 'Rencana dan output line Signalbit', ['master_plan', 'output_rfts', 'output_defects', 'output_rejects', 'output_rfts_packing']],
                ],
                'simpan' => 'Pilih Bulan dan Tahun tanggal kirim. Ketik di bawah judul kolom untuk mencari WS, style, atau color. Klik nomor WS untuk membuka detail Part, Marker, Form, Roll, Stocker, dan Output Line. Klik tombol Excel untuk mengunduh daftarnya.',
                'hitung' => [
                    'Cut Marker = total cut qty di marker.',
                    'Cut Form = ratio marker × jumlah lembar yang sudah digelar.',
                    'Stocker = qty stocker dari satu part saja, supaya part lain tidak ikut terhitung.',
                    'DC = qty awal – reject + replace.',
                    'QC Sewing dan Packing Sewing = jumlah output yang lolos (RFT) sampai saat ini.',
                ],
                'catatan' => [
                    'Bulan dan Tahun memakai tanggal kirim, bukan tanggal produksi.',
                    'Kalau satu size punya beberapa panel, Qty, QC Sewing, dan Packing Sewing tampil sama di tiap panel. Jangan dijumlahkan antar panel.',
                    'Stocker dari form reject dan form piece tidak ikut dihitung di daftar ini.',
                    'Secondary Inhouse hanya terhitung kalau stockernya juga sudah masuk Secondary In.',
                    'Di halaman detail, kalau tanggal dikosongkan, semua data tampil.',
                    'Filter Size di halaman detail tidak berpengaruh ke Form dan Roll.',
                    'Total di bagian Form mengikuti tanggal di bagian Marker, bukan tanggal di bagian Form.',
                    'Part, Marker, dan Form bisa diubah dari halaman detail. Perubahannya langsung berlaku di modul aslinya.',
                ],
            ],
            [
                'id' => 'stocker',
                'warna' => '#059669',
                'latar' => '#ecfdf5',
                'nama' => 'Stocker',
                'icon' => 'fa-solid fa-receipt',
                'route' => 'track-stocker',
                'fungsi' => 'Melihat total qty stocker tiap WS dan color, lalu melacak posisi tiap stocker di DC.',
                'sumber' => [
                    ['Stocker', 'Stocker', ['stocker_input']],
                    ['WS dan tanggal kirim', 'Data order', ['master_sb_ws']],
                    ['Reject dan replace', 'DC, Secondary In, dan Secondary Inhouse', ['dc_in_input', 'secondary_in_input', 'secondary_inhouse_input']],
                    ['Asal stocker', 'Form cutting, form reject, dan form piece', ['form_cut_input', 'form_cut_reject', 'form_cut_piece']],
                    ['Posisi rak, trolley, dan line', 'DC', ['rack_detail_stocker', 'trolley_stocker', 'loading_line']],
                ],
                'simpan' => 'Pilih Bulan dan Tahun tanggal kirim, lalu klik tombol di kolom Action untuk melihat stocker satu WS. Di halaman detail, saring dengan Color, Panel, Size, atau tanggal. Klik tombol Excel untuk mengunduhnya.',
                'hitung' => [
                    'Qty di detail = qty awal – reject + replace, dari DC, Secondary In, dan Secondary Inhouse.',
                    'Difference = total replace – total reject.',
                    'Total Qty hanya menghitung satu part dari tiap kelompok stocker, jadi lebih kecil dari jumlah semua baris.',
                ],
                'catatan' => [
                    'Bulan dan Tahun memakai tanggal kirim.',
                    'Di halaman daftar, replace ikut mengurangi qty, padahal di halaman detail menambah. Kalau ada replace, angkanya berbeda. Pakai angka di detail.',
                    'Tanggal di halaman detail adalah terakhir kali stocker diubah, bukan tanggal stocker dibuat.',
                    'Tombol di kolom Action membuka semua color di WS itu. Pilih Color kalau hanya perlu satu.',
                    'Line "- (-)" berarti stocker belum masuk loading line.',
                ],
            ],
        ];
    }
}
