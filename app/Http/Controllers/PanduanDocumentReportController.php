<?php

namespace App\Http\Controllers;

use PDF;

class PanduanDocumentReportController extends Controller
{
    public function index()
    {
        return view('panduan.index', ['page' => '', 'brandRoute' => 'all-tools', 'containerFluid' => true, 'nama' => 'Document Report', 'groups' => $this->groups()]);
    }

    public function exportPdf()
    {
        $pdf = PDF::loadView('panduan.pdf', ['nama' => 'Document Report', 'groups' => $this->groups()])->setPaper('a4', 'portrait');

        return $pdf->download('panduan-document-report.pdf');
    }

    /**
     * Isi panduan per menu navbar Document Report. Tampilannya memakai view panduan bersama (views/panduan),
     * susunan datanya dijelaskan di PanduanSewingController::groups()
     */
    private function groups()
    {
        return [
            ['id' => 'laporan', 'nama' => 'Laporan', 'menus' => $this->menuLaporan()],
        ];
    }

    private function menuLaporan()
    {
        return [
            [
                'id' => 'laporan-saldo-wip',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'Laporan Saldo WIP',
                'icon' => 'fa-solid fa-chart-line',
                'route' => 'report-doc-laporan-wip',
                'fungsi' => 'Melihat saldo barang dalam proses tiap WS: yang masuk dari DC dikurangi yang keluar dari packing.',
                'sumber' => [
                    ['IN', 'Stocker yang masuk DC', ['stocker_input', 'dc_in_input']],
                    ['OUT', 'Scan Packing Out', ['packing_packing_out_scan']],
                    ['Pencocokan barcode dan PO', 'Master Sales Order PPIC', ['ppic_master_so']],
                    ['Nomor WS', 'Data order Signalbit', ['so_det', 'so', 'act_costing']],
                ],
                'simpan' => 'Isi Tgl Awal dan Tgl Akhir, lalu klik tombol cari. Klik Export Excel untuk mengunduhnya.',
                'hitung' => [
                    'Saldo Awal = total DC masuk – total Packing Out sebelum Tgl Awal.',
                    'IN = qty stocker – reject + replace di DC.',
                    'OUT = jumlah barcode yang discan di Packing Out.',
                    'Saldo Akhir = Saldo Awal + IN – OUT.',
                ],
                'catatan' => [
                    'Tanggal yang dipakai adalah terakhir kali data diubah. Kalau data DC lama diedit, qty-nya pindah ke tanggal edit itu.',
                    'Beberapa part dari stocker yang sama dihitung satu kali. Kalau part-nya masuk DC di periode berbeda, qty-nya bisa terhitung di Saldo Awal dan di IN.',
                    'OUT hanya terhitung kalau barcode dan PO-nya ada di Master Sales Order.',
                    'Kalau barcode dan PO yang sama ada di beberapa baris Master Sales Order, OUT terhitung lebih dari sekali.',
                    'Saldo bisa minus kalau Packing Out lebih besar dari yang masuk DC.',
                    'Isinya hanya total per WS, tidak dirinci per color atau size.',
                ],
            ],
        ];
    }
}
