<?php

namespace App\Services\ReportBc;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Data Dashboard BC v2.
 *
 * Semua angka diambil dari query Report BC yang sama dengan menu Report BC:
 *  - Pemasukan / Pengeluaran  = Rekap All (PemasukanService / PengeluaranService::getDataRekap, kategori "all")
 *  - Mutasi Bahan Baku        = MutasiService::getDataMutasiBahanBaku (fabric & accessories)
 *  - Mutasi Barang Jadi       = MutasiService::getDataMutasiBarangJadiMerge
 *  - Mutasi Scrap & Mesin     = getDataMutasiBarangSisa + getDataMutasiMesinSparepart (sparepart & mesin)
 *
 * Periode selalu satu bulan penuh (filter bulan-tahun). "Pabean" = semua jenis dokumen selain INHOUSE;
 * KPI, grafik, dan rekap per jenis hanya menghitung baris pabean, sedangkan tabel tetap bisa menampilkan INHOUSE.
 * Hasil disimpan di cache 10 menit per bulan supaya pindah tab dan export Excel tidak mengulang query.
 */
class DashboardBcV2Service
{
    public const CACHE_MENIT = 10;

    public const NAMA_BULAN = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    public const KETERANGAN_JENIS = [
        'BC 2.3'   => 'Impor ke KB',
        'BC 4.0'   => 'Lokal / TLDDP ke KB',
        'BC 2.7'   => 'Antar TPB',
        'BC 2.6.2' => 'Kembali dari Subkontrak',
        'BC 3.0'   => 'Ekspor',
        'BC 3.3'   => 'Ekspor melalui PLB',
        'BC 2.5'   => 'Impor untuk Dipakai / Jual Lokal',
        'BC 4.1'   => 'Keluar ke TLDDP (Asal Lokal)',
        'BC 2.6.1' => 'Keluar Subkontrak',
        'INHOUSE'  => 'Non Pabean',
    ];

    // Urutan tampil per arah; jenis lain (mis. PEMUSNAHAN) ditaruh setelahnya
    public const URUTAN_MASUK = ['BC 2.3', 'BC 4.0', 'BC 2.7', 'BC 2.6.2'];
    public const URUTAN_KELUAR = ['BC 3.0', 'BC 3.3', 'BC 2.5', 'BC 4.1', 'BC 2.7', 'BC 2.6.1'];
    public const JENIS_EKSPOR = ['BC 3.0', 'BC 3.3'];

    // Kategori barang (filter tabel pemasukan / pengeluaran) -> nilai kategori_barang di Report BC
    public const KATEGORI = [
        'fabric'           => ['label' => 'Fabric', 'nama' => ['BAHAN BAKU']],
        'accesories'       => ['label' => 'Accessories', 'nama' => ['BAHAN PENOLONG']],
        'barang_jadi'      => ['label' => 'Barang Jadi', 'nama' => ['BARANG JADI']],
        'sparepart_mesin'  => ['label' => 'Sparepart & Mesin', 'nama' => ['SPAREPART', 'MESIN']],
        'peralatan_kantor' => ['label' => 'Peralatan Kantor', 'nama' => ['PERALATAN KANTOR']],
        'scrap'            => ['label' => 'Scrap', 'nama' => ['SCRAP']],
    ];

    // Urutan kolom baris dokumen saat dikirim ke halaman (array, bukan objek, supaya JSON rentang panjang tetap ringan)
    public const KOLOM_DOKUMEN = ['jenis', 'pabean', 'nopen', 'tgl_nopen', 'bukti', 'tgl_bukti', 'pihak', 'kode', 'nama', 'kategori', 'satuan', 'jumlah', 'valuta', 'nilai'];

    public const KATEGORI_MUTASI_SM = [
        'SCRAP'     => 'Barang Sisa / Scrap',
        'SPAREPART' => 'Sparepart',
        'MESIN'     => 'Mesin & Peralatan',
    ];

    protected $pemasukanService;
    protected $pengeluaranService;
    protected $mutasiService;

    public function __construct(
        PemasukanService $pemasukanService,
        PengeluaranService $pengeluaranService,
        MutasiService $mutasiService
    ) {
        $this->pemasukanService = $pemasukanService;
        $this->pengeluaranService = $pengeluaranService;
        $this->mutasiService = $mutasiService;
    }

    /**
     * Rentang bulan "2026-01" s/d "2026-11" -> from 2026-01-01, to 2026-11-30, label "Januari 2026 s/d November 2026".
     * Format & urutan sudah divalidasi controller (YYYY-MM, dari <= sampai, maks MAKS_BULAN bulan).
     */
    public const MAKS_BULAN = 12;

    public static function periode(string $dari, string $sampai): array
    {
        $awal = Carbon::createFromFormat('Y-m-d', $dari . '-01')->startOfDay();
        $akhir = Carbon::createFromFormat('Y-m-d', $sampai . '-01')->startOfDay();
        $nama = fn (Carbon $c) => self::NAMA_BULAN[$c->month] . ' ' . $c->year;

        return [
            'kode'   => $dari . '_' . $sampai,
            'dari'   => $dari,
            'sampai' => $sampai,
            'from'   => $awal->toDateString(),
            'to'     => $akhir->copy()->endOfMonth()->toDateString(),
            'bulan'  => $awal->diffInMonths($akhir) + 1,
            'label'  => $dari === $sampai ? $nama($awal) : $nama($awal) . ' s/d ' . $nama($akhir),
        ];
    }

    // =====================================================================
    // Pemasukan, pengeluaran & ringkasan
    // =====================================================================

    public function dokumen(array $p, bool $segar = false): array
    {
        return $this->ingat('dok:' . $p['kode'], $segar, function () use ($p) {
            $masuk = $this->pemasukanService->getDataRekap($p['from'], $p['to'], '', 'pemasukan', 'all')
                ->map(fn ($r) => $this->barisDokumen($r))->values()->all();
            $keluar = $this->pengeluaranService->getDataRekap($p['from'], $p['to'], '', 'pengeluaran', 'all')
                ->map(fn ($r) => $this->barisDokumen($r))->values()->all();

            return [
                'pemasukan'   => $masuk,
                'pengeluaran' => $keluar,
                'ringkasan'   => $this->ringkas($masuk, $keluar),
            ];
        });
    }

    /**
     * Nilai pabean per bulan. Rentang > 1 bulan: tiap bulan dalam rentang (dihitung dari data dokumen yang sama).
     * Rentang 1 bulan: Januari s/d bulan itu (tahun berjalan) supaya grafik tetap bermakna.
     */
    public function tren(array $p, bool $segar = false): array
    {
        return $this->ingat('tren:' . $p['kode'], $segar, function () use ($p) {
            ini_set('memory_limit', '1024M');

            $mulai = $p['dari'] === $p['sampai'] ? substr($p['sampai'], 0, 4) . '-01' : $p['dari'];
            $bulan = [];
            for ($c = Carbon::createFromFormat('Y-m-d', $mulai . '-01'); $c->format('Y-m') <= $p['sampai']; $c->addMonth()) {
                $bulan[$c->format('Y-m')] = $c->copy();
            }
            $nol = array_fill_keys(array_keys($bulan), 0.0);
            $masuk = $keluar = $nol;

            if ($mulai === $p['dari']) {
                $dok = $this->dokumen($p); // tanpa segar: request dokumen yang dikirim bersamaan sudah menyegarkan cache
                $perBulan = function (array $rows) use ($nol) {
                    $hasil = $nol;
                    foreach ($rows as $r) {
                        $bln = substr((string) $r['tgl_bukti'], 0, 7);
                        if ($r['pabean'] && isset($hasil[$bln])) {
                            $hasil[$bln] += $r['nilai'];
                        }
                    }
                    return $hasil;
                };
                $masuk = $perBulan($dok['pemasukan']);
                $keluar = $perBulan($dok['pengeluaran']);
            } else {
                // Satu bulan: tahun berjalan dihitung langsung dari rekap (cukup totalnya, baris tidak disimpan)
                $hitung = function ($rows, array $hasil) {
                    foreach ($rows as $r) {
                        $bln = substr((string) ($r->tanggal_bpb ?? ''), 0, 7);
                        if ($this->pabean($r->jenis_dokumen ?? null) && isset($hasil[$bln])) {
                            $hasil[$bln] += (float) ($r->nilai_barang_idr ?? 0);
                        }
                    }
                    return $hasil;
                };
                $from = $mulai . '-01';
                $masuk = $hitung($this->pemasukanService->getDataRekap($from, $p['to'], '', 'pemasukan', 'all'), $masuk);
                $keluar = $hitung($this->pengeluaranService->getDataRekap($from, $p['to'], '', 'pengeluaran', 'all'), $keluar);
            }

            $lintasTahun = substr($mulai, 0, 4) !== substr($p['sampai'], 0, 4);
            $pendek = fn (Carbon $c) => substr(self::NAMA_BULAN[$c->month], 0, 3) . ($lintasTahun ? " '" . $c->format('y') : '');
            $awal = reset($bulan);
            $akhir = end($bulan);
            if (count($bulan) === 1) {
                $judul = $pendek($awal) . ' ' . $awal->year;
            } else {
                $judul = $pendek($awal) . ' – ' . $pendek($akhir) . ($lintasTahun ? '' : ' ' . $akhir->year);
            }

            return [
                'judul'   => $judul,
                'kode'    => array_keys($bulan),
                'bulan'   => array_values(array_map($pendek, $bulan)),
                'panjang' => array_values(array_map(fn (Carbon $c) => self::NAMA_BULAN[$c->month] . ' ' . $c->year, $bulan)),
                'masuk'   => array_values(array_map(fn ($v) => round($v, 2), $masuk)),
                'keluar'  => array_values(array_map(fn ($v) => round($v, 2), $keluar)),
            ];
        });
    }

    private function barisDokumen($r): array
    {
        $jenis = trim((string) ($r->jenis_dokumen ?? ''));
        $jenis = $jenis === '' ? '-' : $jenis;
        $inhouse = ReportBcDokumen::inhouse($r);
        $kategori = $r->kategori_barang ?? '-';

        // Kode barang sama dengan kolom "Kode Barang" di Report BC
        $kode = $kategori === 'BARANG JADI'
            ? ($r->ws ?? $r->kode_brg ?? $r->id_item ?? '-')
            : (! empty($r->id_item) ? $r->id_item : ($r->ws ?? $r->kode_brg ?? '-'));

        $valuta = array_unique(array_filter(
            array_map('trim', explode(',', (string) ($r->kode_valuta ?? ''))),
            fn ($v) => $v !== '' && $v !== '-'
        ));

        return [
            'jenis'     => $jenis,
            'pabean'    => $this->pabean($jenis),
            'nopen'     => ReportBcDokumen::nomor($r),
            'tgl_nopen' => $inhouse ? null : $this->tanggal($r->tanggal_daftar ?? null),
            'bukti'     => (string) ($r->nomor_bpb ?? '-'),
            'tgl_bukti' => $this->tanggal($r->tanggal_bpb ?? null),
            'pihak'     => (string) ($r->nama_pengirim ?? '-'),
            'kode'      => (string) $kode,
            'nama'      => (string) ($r->uraian_barang ?? '-'),
            'kategori'  => (string) $kategori,
            'satuan'    => (string) ($r->jenis_satuan ?? '-'),
            'jumlah'    => round((float) ($r->jumlah_satuan ?? 0), 4),
            'valuta'    => $valuta ? implode(', ', $valuta) : '-',
            'nilai'     => round((float) ($r->nilai_barang_idr ?? 0), 2),
        ];
    }

    private function ringkas(array $masuk, array $keluar): array
    {
        $perJenisMasuk = $this->perJenis($masuk, self::URUTAN_MASUK);
        $perJenisKeluar = $this->perJenis($keluar, self::URUTAN_KELUAR);

        $total = fn ($list, $k) => array_sum(array_column($list, $k));
        $ekspor = array_filter($perJenisKeluar, fn ($j) => in_array($j['jenis'], self::JENIS_EKSPOR));
        $nilaiKeluar = $total($perJenisKeluar, 'nilai');

        return [
            'kpi' => [
                'masuk' => [
                    'nilai' => $total($perJenisMasuk, 'nilai'),
                    'dok'   => $total($perJenisMasuk, 'dok'),
                    'jenis' => array_column($perJenisMasuk, 'jenis'),
                ],
                'keluar' => [
                    'nilai' => $nilaiKeluar,
                    'dok'   => $total($perJenisKeluar, 'dok'),
                    'jenis' => array_column($perJenisKeluar, 'jenis'),
                ],
                'ekspor' => [
                    'nilai'  => $total($ekspor, 'nilai'),
                    'dok'    => $total($ekspor, 'dok'),
                    'persen' => $nilaiKeluar > 0 ? round($total($ekspor, 'nilai') / $nilaiKeluar * 100, 2) : 0,
                ],
            ],
            'per_jenis' => ['masuk' => $perJenisMasuk, 'keluar' => $perJenisKeluar],
            'terbaru'   => $this->dokumenTerbaru($masuk, $keluar, 8),
        ];
    }

    // Jumlah dokumen pabean (nomor daftar unik, atau nomor bukti bila nomor daftar belum diisi) & nilai per jenis
    private function perJenis(array $rows, array $urutan): array
    {
        $grup = [];
        foreach ($rows as $r) {
            if (! $r['pabean']) {
                continue;
            }
            $j = $r['jenis'];
            $grup[$j] ??= ['jenis' => $j, 'ket' => self::KETERANGAN_JENIS[$j] ?? '-', 'dok' => [], 'nilai' => 0.0];
            $grup[$j]['dok'][$r['nopen'] !== '-' ? $r['nopen'] : 'BUKTI ' . $r['bukti']] = true;
            $grup[$j]['nilai'] += $r['nilai'];
        }

        uksort($grup, function ($a, $b) use ($urutan) {
            $ia = array_search($a, $urutan);
            $ib = array_search($b, $urutan);
            $ia = $ia === false ? 99 : $ia;
            $ib = $ib === false ? 99 : $ib;
            return $ia === $ib ? strcmp($a, $b) : $ia <=> $ib;
        });

        return array_values(array_map(function ($g) {
            $g['dok'] = count($g['dok']);
            $g['nilai'] = round($g['nilai'], 2);
            return $g;
        }, $grup));
    }

    // Semua dokumen pabean periode ini (satu baris per nomor bukti), terbaru di atas - untuk export Ringkasan
    public function daftarDokumen(array $dokumen): array
    {
        return $this->dokumenTerbaru($dokumen['pemasukan'], $dokumen['pengeluaran'], null);
    }

    private function dokumenTerbaru(array $masuk, array $keluar, ?int $jumlah): array
    {
        $dok = [];
        foreach (['IN' => $masuk, 'OUT' => $keluar] as $arah => $rows) {
            foreach ($rows as $r) {
                if (! $r['pabean']) {
                    continue;
                }
                $key = $arah . '|' . $r['bukti'];
                $dok[$key] ??= [
                    'arah'      => $arah,
                    'jenis'     => $r['jenis'],
                    'nopen'     => $r['nopen'],
                    'tgl_nopen' => $r['tgl_nopen'],
                    'bukti'     => $r['bukti'],
                    'tgl_bukti' => $r['tgl_bukti'],
                    'pihak'     => $r['pihak'],
                    'total'     => 0.0,
                    'item'      => 0,
                ];
                $dok[$key]['total'] += $r['nilai'];
                $dok[$key]['item']++;
            }
        }

        usort($dok, fn ($a, $b) => [($b['tgl_nopen'] ?? $b['tgl_bukti']), $b['nopen'], $b['bukti']]
            <=> [($a['tgl_nopen'] ?? $a['tgl_bukti']), $a['nopen'], $a['bukti']]);

        return $jumlah === null ? $dok : array_slice($dok, 0, $jumlah);
    }

    // =====================================================================
    // Mutasi
    // =====================================================================

    public function mutasiBahanBaku(array $p, bool $segar = false): array
    {
        return $this->ingat('mbb:' . $p['kode'], $segar, function () use ($p) {
            $rows = [];
            foreach (['fabric' => 'Fabric', 'accesories' => 'Accessories'] as $kat => $ket) {
                foreach ($this->mutasiService->getDataMutasiBahanBaku($p['from'], $p['to'], $kat) as $r) {
                    $rows[] = $this->barisMutasi(
                        $r->id_item ?? '-', $r->itemdesc ?? '-', $r->unit ?? '-',
                        $r->saldoawal ?? 0, $r->qtyterima ?? 0, $r->qtykeluar ?? 0, $r->saldoakhir ?? 0,
                        $ket, $kat
                    );
                }
            }
            return $rows;
        });
    }

    public function mutasiBarangJadi(array $p, bool $segar = false): array
    {
        return $this->ingat('mbj:' . $p['kode'], $segar, function () use ($p) {

            // Nama barang = "produk - style" seperti uraian barang jadi di Rekap Pemasukan/Pengeluaran
            return collect($this->mutasiService->getDataMutasiBarangJadiMerge($p['from'], $p['to']))
                ->map(fn ($r) => $this->barisMutasi(
                    $r->ws ?? '-',
                    implode(' - ', array_filter([$r->product_item ?? null, $r->styleno ?? null], fn ($v) => $v && $v !== '-')) ?: '-',
                    'PCS',
                    $r->saldoawal ?? 0, $r->qtyterima ?? 0, $r->qtykeluar ?? 0, $r->saldoakhir ?? 0,
                    $r->product_group ?? '-',
                    'BARANG JADI'
                ))->values()->all();
        });
    }

    public function mutasiScrapMesin(array $p, bool $segar = false): array
    {
        return $this->ingat('msm:' . $p['kode'], $segar, function () use ($p) {
            $rows = [];

            $sumber = [
                'SCRAP'     => $this->mutasiService->getDataMutasiBarangSisa($p['from'], $p['to'], 'all'),
                'SPAREPART' => $this->mutasiService->getDataMutasiMesinSparepart($p['from'], $p['to'], 'sparepart'),
                'MESIN'     => $this->mutasiService->getDataMutasiMesinSparepart($p['from'], $p['to'], 'mesin'),
            ];

            foreach ($sumber as $kat => $list) {
                foreach ($list as $r) {
                    $ket = '-';
                    if ($kat === 'MESIN' && ! empty($r->jenis_dok_list)) {
                        $ket = 'Dok: ' . str_replace('saldo_awal', 'Saldo Awal 2023', $r->jenis_dok_list);
                    }
                    $rows[] = $this->barisMutasi(
                        $r->kode_brg ?? '-', $r->nama_brg ?? '-', $r->unit ?: '-',
                        $r->saldo_awal ?? 0, $r->qtyrcv ?? 0, $r->qtyout ?? 0, $r->qty_akhir ?? 0,
                        $ket, $kat
                    );
                }
            }
            return $rows;
        });
    }

    private function barisMutasi($kode, $nama, $satuan, $awal, $masuk, $keluar, $akhir, $ket, $kat): array
    {
        return [
            'kode'   => (string) $kode,
            'nama'   => (string) $nama,
            'satuan' => (string) $satuan,
            'awal'   => round((float) $awal, 4),
            'masuk'  => round((float) $masuk, 4),
            'keluar' => round((float) $keluar, 4),
            'akhir'  => round((float) $akhir, 4),
            'ket'    => (string) $ket,
            'kat'    => (string) $kat,
        ];
    }

    // =====================================================================
    // Filter (dipakai export Excel; logikanya sama dengan filter di halaman)
    // =====================================================================

    /**
     * $jenis: PABEAN (semua selain INHOUSE, default) | SEMUA (termasuk INHOUSE) | nama jenis, mis. "BC 4.0" / "INHOUSE"
     */
    public function filterDokumen(array $rows, string $jenis, string $kategori, string $cari): array
    {
        $namaKategori = self::KATEGORI[$kategori]['nama'] ?? null;

        return array_values(array_filter($rows, function ($r) use ($jenis, $namaKategori, $cari) {
            if ($jenis === 'PABEAN' && ! $r['pabean']) {
                return false;
            }
            if (! in_array($jenis, ['PABEAN', 'SEMUA']) && $r['jenis'] !== $jenis) {
                return false;
            }
            if ($namaKategori && ! in_array($r['kategori'], $namaKategori)) {
                return false;
            }
            return $this->cocok([$r['nopen'], $r['bukti'], $r['kode'], $r['nama'], $r['pihak'], $r['jenis']], $cari);
        }));
    }

    public function filterMutasi(array $rows, string $sub, string $cari): array
    {
        return array_values(array_filter($rows, fn ($r) =>
            ($sub === 'ALL' || $r['kat'] === $sub) && $this->cocok([$r['kode'], $r['nama'], $r['ket']], $cari)));
    }

    private function cocok(array $kolom, string $cari): bool
    {
        $cari = mb_strtolower(trim($cari));
        if ($cari === '') {
            return true;
        }
        foreach ($kolom as $k) {
            if (str_contains(mb_strtolower((string) $k), $cari)) {
                return true;
            }
        }
        return false;
    }

    // =====================================================================
    // Util
    // =====================================================================

    private function pabean($jenis): bool
    {
        $jenis = strtoupper(trim((string) $jenis));
        return $jenis !== '' && $jenis !== '-' && $jenis !== 'INHOUSE';
    }

    private function tanggal($tgl): ?string
    {
        if (! $tgl || str_starts_with((string) $tgl, '0000-00-00')) {
            return null;
        }
        return substr((string) $tgl, 0, 10);
    }

    /**
     * Cache file sendiri (storage/framework/cache/dashboard-bc-v2), bukan Cache Laravel: data rentang panjang
     * bisa puluhan MB, dan file cache Laravel yang kedaluwarsa baru terhapus saat dibaca lagi sehingga bisa
     * menumpuk per rentang. Di sini setiap kali menulis, file yang lebih tua dari CACHE_MENIT ikut dihapus.
     */
    private function ingat(string $key, bool $segar, \Closure $isi)
    {
        $umur = self::CACHE_MENIT * 60;
        $dir = storage_path('framework/cache/dashboard-bc-v2');
        $file = $dir . '/' . preg_replace('/[^A-Za-z0-9_.-]/', '_', $key) . '.ser';

        if (! $segar && is_file($file) && filemtime($file) > time() - $umur) {
            $data = @unserialize((string) @file_get_contents($file));
            if ($data !== false) {
                return $data;
            }
        }

        $data = $isi();

        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        foreach (glob($dir . '/*') ?: [] as $lama) {
            if (@filemtime($lama) < time() - $umur) {
                @unlink($lama);
            }
        }
        $tmp = $file . '.' . getmypid() . '.tmp';
        if (@file_put_contents($tmp, serialize($data)) !== false) {
            @rename($tmp, $file);
        }

        return $data;
    }
}
