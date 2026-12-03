<?php

namespace App\Http\Controllers\ReportBc;

use App\Exports\ReportBc\DashboardBcV2Excel;
use App\Http\Controllers\Controller;
use App\Services\ReportBc\DashboardBcV2Service;
use App\Services\ReportBc\DashboardReportBcService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class DashboardReportBcController extends Controller
{
    protected $dashboardService;

    public function __construct(DashboardReportBcService $dashboardService)
    {
        $this->dashboardService = $dashboardService;
    }

    public function index(Request $request)
    {
        return view('report-bc.dashboard', [
            'page' => 'dashboard-report-bc',
            'containerFluid' => true,
        ]);
    }

    // Dashboard BC v2 - menu terpisah dari dashboard lama, ada di menu EXIM > Laporan. Data diambil per rentang bulan lewat dataV2().
    public function indexV2(Request $request)
    {
        return view('report-bc.dashboard-v2', [
            'page' => 'dashboard-export-import',
            'subPageGroup' => 'laporan-export-import',
            'containerFluid' => true,
            'periodeAwal' => now()->format('Y-m'),
            'keteranganJenis' => DashboardBcV2Service::KETERANGAN_JENIS,
            'urutanMasuk' => DashboardBcV2Service::URUTAN_MASUK,
            'urutanKeluar' => DashboardBcV2Service::URUTAN_KELUAR,
            'kategori' => DashboardBcV2Service::KATEGORI,
            'maksBulan' => DashboardBcV2Service::MAKS_BULAN,
        ]);
    }

    // bagian: dokumen (pemasukan, pengeluaran & ringkasan) | tren | mutasi_bb | mutasi_bj | mutasi_sm
    public function dataV2(Request $request, DashboardBcV2Service $service)
    {
        $periode = $this->periodeV2($request);
        $request->validate(['bagian' => 'required|in:dokumen,tren,mutasi_bb,mutasi_bj,mutasi_sm']);
        $segar = $request->boolean('segar');

        ini_set('memory_limit', '1024M');
        ini_set('max_execution_time', '300');

        switch ($request->input('bagian')) {
            case 'dokumen':
                // Baris dikirim sebagai array berurutan KOLOM_DOKUMEN (lebih ringan untuk rentang panjang)
                $dok = $service->dokumen($periode, $segar);
                $kolom = DashboardBcV2Service::KOLOM_DOKUMEN;
                $padat = fn (array $rows) => array_map(fn ($r) => array_map(fn ($k) => $r[$k], $kolom), $rows);
                $data = [
                    'kolom' => $kolom,
                    'pemasukan' => $padat($dok['pemasukan']),
                    'pengeluaran' => $padat($dok['pengeluaran']),
                    'ringkasan' => $dok['ringkasan'],
                ];
                break;
            case 'tren':
                $data = $service->tren($periode, $segar);
                break;
            case 'mutasi_bb':
                $data = ['rows' => $service->mutasiBahanBaku($periode, $segar)];
                break;
            case 'mutasi_bj':
                $data = ['rows' => $service->mutasiBarangJadi($periode, $segar)];
                break;
            default:
                $data = ['rows' => $service->mutasiScrapMesin($periode, $segar)];
        }

        return response()->json(['success' => true, 'periode' => $periode, 'data' => $data]);
    }

    // Export Excel tab aktif, mengikuti filter yang sedang dipakai di halaman
    public function exportV2(Request $request, DashboardBcV2Service $service)
    {
        $periode = $this->periodeV2($request);
        $request->validate([
            'tab' => 'required|in:ringkasan,pemasukan,pengeluaran,mutasi_bb,mutasi_bj,mutasi_sm',
            'jenis' => 'nullable|string|max:40',
            'kategori' => 'nullable|string|max:40',
            'sub' => 'nullable|string|max:20',
            'q' => 'nullable|string|max:100',
        ]);

        ini_set('memory_limit', '1024M');
        ini_set('max_execution_time', '300');

        $tab = $request->input('tab');
        $jenis = $request->input('jenis') ?: 'PABEAN';
        $kategori = $request->input('kategori') ?: 'ALL';
        $sub = $request->input('sub') ?: 'ALL';
        $cari = trim((string) $request->input('q', ''));
        $p = $periode;

        $filter = [];
        if (in_array($tab, ['pemasukan', 'pengeluaran'])) {
            $filter[] = 'Jenis Dokumen = ' . ($jenis === 'PABEAN' ? 'Semua Dokumen Pabean' : ($jenis === 'SEMUA' ? 'Semua Data (termasuk INHOUSE)' : $jenis));
            $filter[] = 'Kategori = ' . (DashboardBcV2Service::KATEGORI[$kategori]['label'] ?? 'Semua Kategori');
        }
        if ($tab === 'mutasi_bb') {
            $filter[] = 'Kategori = ' . (['fabric' => 'Fabric', 'accesories' => 'Accessories'][$sub] ?? 'Semua');
        }
        if ($tab === 'mutasi_sm') {
            $filter[] = 'Kategori = ' . (DashboardBcV2Service::KATEGORI_MUTASI_SM[$sub] ?? 'Semua Kategori');
        }
        if ($cari !== '' && $tab !== 'ringkasan') {
            $filter[] = 'Kata kunci = "' . $cari . '"';
        }

        $excel = new DashboardBcV2Excel([
            'periode' => $p['label'],
            'rentang' => date('d-m-Y', strtotime($p['from'])) . ' s/d ' . date('d-m-Y', strtotime($p['to'])),
            'filter' => implode('; ', $filter),
            'waktu' => now()->format('d-m-Y H:i'),
            'user' => auth()->user()->username ?? '-',
        ]);

        switch ($tab) {
            case 'ringkasan':
                $dok = $service->dokumen($periode);
                $excel->ringkasan($dok['ringkasan'], $service->tren($periode), $service->daftarDokumen($dok));
                $nama = 'Ringkasan';
                break;
            case 'pemasukan':
            case 'pengeluaran':
                $rows = $service->dokumen($periode)[$tab];
                $excel->dokumen($tab === 'pemasukan' ? 'IN' : 'OUT', $service->filterDokumen($rows, $jenis, $kategori, $cari));
                $nama = ucfirst($tab);
                break;
            case 'mutasi_bb':
                $rows = $service->filterMutasi($service->mutasiBahanBaku($periode), $sub, $cari);
                $excel->mutasi('Mutasi Bahan Baku', 'LAPORAN MUTASI BAHAN BAKU & BAHAN PENOLONG', $rows, false);
                $nama = 'Mutasi Bahan Baku';
                break;
            case 'mutasi_bj':
                $rows = $service->filterMutasi($service->mutasiBarangJadi($periode), 'ALL', $cari);
                $excel->mutasi('Mutasi Barang Jadi', 'LAPORAN MUTASI BARANG JADI', $rows, false);
                $nama = 'Mutasi Barang Jadi';
                break;
            default:
                $rows = $service->filterMutasi($service->mutasiScrapMesin($periode), $sub, $cari);
                $excel->mutasi('Mutasi Scrap & Mesin', 'LAPORAN MUTASI BARANG SISA (SCRAP), SPAREPART, MESIN & PERALATAN', $rows, true, DashboardBcV2Service::KATEGORI_MUTASI_SM);
                $nama = 'Mutasi Scrap & Mesin';
        }

        return $excel->download('Dashboard BC - ' . $nama . ' - ' . str_replace(' s/d ', ' - ', $p['label']) . '.xlsx');
    }

    // Rentang bulan-tahun dari & sampai ("YYYY-MM"), default bulan berjalan; maksimal MAKS_BULAN bulan
    private function periodeV2(Request $request): array
    {
        $bulan = ['nullable', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'];
        $request->validate(['dari' => $bulan, 'sampai' => $bulan]);

        $dari = $request->input('dari') ?: now()->format('Y-m');
        $sampai = $request->input('sampai') ?: $dari;
        if ($dari > $sampai) {
            throw ValidationException::withMessages(['dari' => 'Periode awal tidak boleh setelah periode akhir.']);
        }

        $p = DashboardBcV2Service::periode($dari, $sampai);
        if ($p['bulan'] > DashboardBcV2Service::MAKS_BULAN) {
            throw ValidationException::withMessages(['sampai' => 'Rentang periode maksimal ' . DashboardBcV2Service::MAKS_BULAN . ' bulan.']);
        }

        return $p;
    }

    public function getSummary(Request $request)
    {
        $summary = $this->dashboardService->getSummary();

        return response()->json([
            'success' => true,
            'summary' => $summary,
        ]);
    }
}
