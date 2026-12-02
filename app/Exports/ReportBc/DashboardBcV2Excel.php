<?php

namespace App\Exports\ReportBc;

use avadim\FastExcelWriter\Excel;
use avadim\FastExcelWriter\Sheet;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Export Excel Dashboard BC v2 (FastExcelWriter: ditulis baris per baris, cepat untuk puluhan ribu baris).
 * Warna mengikuti tabel di halaman: header slate gelap, kolom Pemasukan hijau, Pengeluaran kuning,
 * Saldo Akhir lebih gelap & tebal, baris selang-seling abu muda.
 * Angka & tanggal ditulis sebagai angka/tanggal Excel asli (bisa dijumlah & difilter),
 * kode/nomor ditulis sebagai teks supaya nol di depan tidak hilang.
 */
class DashboardBcV2Excel
{
    private const NAVY = '#0F172A';
    private const SLATE_800 = '#1E293B';
    private const GARIS_HEADER = '#334155';
    private const GARIS = '#CBD5E1';
    private const ZEBRA = '#F8FAFC';
    private const TOTAL = '#E2E8F0';
    private const SUBTOTAL = '#F1F5F9';
    private const FMT_ANGKA = '#,##0.00';
    private const FMT_BULAT = '#,##0';
    private const FMT_PERSEN = '0.00"%"';
    private const FMT_TGL = 'DD-MM-YYYY';
    private const FMT_TEKS = '@';

    private Excel $book;
    private array $meta;
    private bool $kosong = true;

    /**
     * $meta: periode (label), rentang (dd-mm-yyyy s/d dd-mm-yyyy), filter (teks), waktu, user
     */
    public function __construct(array $meta)
    {
        $this->meta = $meta;
        $this->book = Excel::create();
        $this->book->setDefaultFont(['font-name' => 'Calibri', 'font-size' => 10]);
    }

    // =====================================================================
    // Sheet laporan
    // =====================================================================

    // $arah: IN (pemasukan) | OUT (pengeluaran)
    public function dokumen(string $arah, array $rows): self
    {
        $in = $arah === 'IN';
        $grupBukti = $in ? 'Bukti Penerimaan Barang (BPB)' : 'Bukti Pengeluaran Barang (BPPB)';

        $kolom = [
            ['judul' => 'No', 'lebar' => 6, 'tipe' => 'no'],
            ['judul' => 'Jenis', 'lebar' => 11, 'tipe' => 'tengah', 'grup' => 'Dokumen Pabean'],
            ['judul' => 'Nomor', 'lebar' => 10, 'tipe' => 'tengah', 'grup' => 'Dokumen Pabean'],
            ['judul' => 'Tanggal', 'lebar' => 11, 'tipe' => 'tgl', 'grup' => 'Dokumen Pabean'],
            ['judul' => 'Nomor', 'lebar' => 21, 'tipe' => 'teks', 'grup' => $grupBukti],
            ['judul' => 'Tanggal', 'lebar' => 11, 'tipe' => 'tgl', 'grup' => $grupBukti],
            ['judul' => $in ? 'Pemasok / Pengirim' : 'Pembeli / Penerima', 'lebar' => 30, 'tipe' => 'teks'],
            ['judul' => 'Kode Barang', 'lebar' => 16, 'tipe' => 'teks'],
            ['judul' => 'Nama Barang', 'lebar' => 42, 'tipe' => 'teks'],
            ['judul' => 'Kategori', 'lebar' => 16, 'tipe' => 'tengah'],
            ['judul' => 'Satuan', 'lebar' => 8, 'tipe' => 'tengah'],
            ['judul' => 'Jumlah', 'lebar' => 14, 'tipe' => 'angka'],
            ['judul' => 'Valuta', 'lebar' => 8, 'tipe' => 'tengah'],
            ['judul' => 'Nilai Barang (IDR)', 'lebar' => 19, 'tipe' => 'angka'],
        ];

        $data = [];
        foreach ($rows as $i => $r) {
            $data[] = [
                $i + 1, $r['jenis'], $r['nopen'], $r['tgl_nopen'], $r['bukti'], $r['tgl_bukti'], $r['pihak'],
                $r['kode'], $r['nama'], $r['kategori'], $r['satuan'], $r['jumlah'], $r['valuta'], $r['nilai'],
            ];
        }

        $ws = $this->sheetBaru($in ? 'Pemasukan' : 'Pengeluaran');
        $this->judul($ws, $in ? 'LAPORAN PEMASUKAN BARANG PER DOKUMEN PABEAN' : 'LAPORAN PENGELUARAN BARANG PER DOKUMEN PABEAN', count($kolom));
        [$hdAwal, $hdAkhir, $awal, $akhir] = $this->tabel($ws, $kolom, $data);

        if ($data) {
            $this->barisTotal($ws, $akhir + 1, count($kolom), 'TOTAL (' . number_format(count($data), 0, ',', '.') . ' baris)', [14 => "=SUM(N$awal:N$akhir)"]);
        }
        $this->rapikan($ws, $hdAwal, $hdAkhir);

        return $this;
    }

    // $denganKategori: kolom Kategori ditampilkan (tab Scrap & Mesin)
    public function mutasi(string $namaSheet, string $judul, array $rows, bool $denganKategori, array $labelKategori = []): self
    {
        $kolom = [['judul' => 'No', 'lebar' => 6, 'tipe' => 'no']];
        if ($denganKategori) {
            $kolom[] = ['judul' => 'Kategori', 'lebar' => 18, 'tipe' => 'tengah'];
        }
        $kolom = array_merge($kolom, [
            ['judul' => 'Kode Barang', 'lebar' => 18, 'tipe' => 'teks'],
            ['judul' => 'Nama Barang', 'lebar' => 44, 'tipe' => 'teks'],
            ['judul' => 'Satuan', 'lebar' => 8, 'tipe' => 'tengah'],
            ['judul' => 'Saldo Awal', 'lebar' => 15, 'tipe' => 'angka'],
            ['judul' => 'Pemasukan', 'lebar' => 15, 'tipe' => 'angka', 'warna' => '#6EE7B7'],
            ['judul' => 'Pengeluaran', 'lebar' => 15, 'tipe' => 'angka', 'warna' => '#FCD34D'],
            ['judul' => 'Penyesuaian', 'lebar' => 13, 'tipe' => 'angka'],
            ['judul' => 'Saldo Akhir', 'lebar' => 15, 'tipe' => 'angka', 'isi' => self::SLATE_800, 'tebal' => true],
            ['judul' => 'Stock Opname', 'lebar' => 13, 'tipe' => 'angka'],
            ['judul' => 'Selisih', 'lebar' => 11, 'tipe' => 'angka'],
            ['judul' => 'Keterangan', 'lebar' => 28, 'tipe' => 'teks'],
        ]);

        $data = [];
        foreach ($rows as $i => $r) {
            $baris = [$i + 1];
            if ($denganKategori) {
                $baris[] = $labelKategori[$r['kat']] ?? $r['kat'];
            }
            // Report BC belum punya data penyesuaian & stock opname: penyesuaian 0, opname & selisih "-"
            $data[] = array_merge($baris, [
                $r['kode'], $r['nama'], $r['satuan'], $r['awal'], $r['masuk'], $r['keluar'], 0, $r['akhir'], null, null, $r['ket'],
            ]);
        }

        $ws = $this->sheetBaru($namaSheet);
        $this->judul($ws, $judul, count($kolom));
        [$hdAwal, $hdAkhir, $awal, $akhir] = $this->tabel($ws, $kolom, $data);

        $this->catatan($ws, max($akhir, $awal) + 2, count($kolom), 'Rumus: Saldo Akhir = Saldo Awal + Pemasukan - Pengeluaran ± Penyesuaian. Data Stock Opname belum tersedia di Report BC.');
        $this->rapikan($ws, $hdAwal, $hdAkhir);

        return $this;
    }

    /**
     * Tab Ringkasan: 3 sheet - rekap per jenis dokumen, tren bulanan, daftar dokumen pabean periode ini.
     */
    public function ringkasan(array $ringkasan, array $tren, array $daftarDokumen): self
    {
        // ---- Sheet 1: rekap per jenis ----
        $kolom = [
            ['judul' => 'No', 'lebar' => 6, 'tipe' => 'no'],
            ['judul' => 'Arah', 'lebar' => 14, 'tipe' => 'tengah'],
            ['judul' => 'Jenis Dokumen', 'lebar' => 16, 'tipe' => 'tengah'],
            ['judul' => 'Keterangan', 'lebar' => 50, 'tipe' => 'teks'],
            ['judul' => 'Jumlah Dokumen', 'lebar' => 16, 'tipe' => 'bulat'],
            ['judul' => 'Nilai Barang (IDR)', 'lebar' => 22, 'tipe' => 'angka'],
            ['judul' => 'Porsi (%)', 'lebar' => 12, 'tipe' => 'persen'],
        ];

        $kpi = $ringkasan['kpi'];
        $data = [];
        $sub = [];
        $no = 1;
        foreach (['masuk' => 'Pemasukan', 'keluar' => 'Pengeluaran'] as $k => $arah) {
            $tot = $kpi[$k]['nilai'];
            foreach ($ringkasan['per_jenis'][$k] as $j) {
                $data[] = [$no++, $arah, $j['jenis'], $j['ket'], $j['dok'], $j['nilai'], $tot > 0 ? $j['nilai'] / $tot * 100 : 0];
            }
            $sub[count($data)] = true;
            $data[] = ['', '', '', 'Total ' . $arah . ' Pabean', $kpi[$k]['dok'], $tot, $tot > 0 ? 100 : 0];
        }
        $sub[count($data)] = true;
        $data[] = ['', '', '', 'Nilai Ekspor (BC 3.0 + BC 3.3) - porsi dari pengeluaran', $kpi['ekspor']['dok'], $kpi['ekspor']['nilai'], $kpi['ekspor']['persen']];

        $ws = $this->sheetBaru('Ringkasan');
        $this->judul($ws, 'RINGKASAN NILAI BARANG PER JENIS DOKUMEN PABEAN', count($kolom));
        [$hdAwal, $hdAkhir, , $akhir] = $this->tabel($ws, $kolom, $data, $sub);
        $this->catatan($ws, $akhir + 2, count($kolom), 'Dihitung dari Rekap Pemasukan & Pengeluaran Report BC untuk periode yang dipilih. Jumlah dokumen = nomor pendaftaran unik per jenis.');
        $this->rapikan($ws, $hdAwal, $hdAkhir);

        // ---- Sheet 2: tren bulanan ----
        $kolom = [
            ['judul' => 'Bulan', 'lebar' => 18, 'tipe' => 'teks'],
            ['judul' => 'Pemasukan Pabean (IDR)', 'lebar' => 24, 'tipe' => 'angka', 'warna' => '#93C5FD'],
            ['judul' => 'Pengeluaran Pabean (IDR)', 'lebar' => 24, 'tipe' => 'angka', 'warna' => '#6EE7B7'],
        ];
        $data = [];
        foreach ($tren['panjang'] as $i => $b) {
            $data[] = [$b, $tren['masuk'][$i] ?? 0, $tren['keluar'][$i] ?? 0];
        }
        $ws = $this->sheetBaru('Tren Bulanan');
        $this->judul($ws, 'TREN NILAI PEMASUKAN & PENGELUARAN PABEAN (' . strtoupper($tren['judul']) . ')', count($kolom), false);
        [$hdAwal, $hdAkhir, $awal, $akhir] = $this->tabel($ws, $kolom, $data);
        if ($data) {
            $this->barisTotal($ws, $akhir + 1, 3, 'TOTAL', [2 => "=SUM(B$awal:B$akhir)", 3 => "=SUM(C$awal:C$akhir)"]);
        }
        $this->rapikan($ws, $hdAwal, $hdAkhir, false);

        // ---- Sheet 3: daftar dokumen ----
        $kolom = [
            ['judul' => 'No', 'lebar' => 6, 'tipe' => 'no'],
            ['judul' => 'Arah', 'lebar' => 13, 'tipe' => 'tengah'],
            ['judul' => 'Jenis', 'lebar' => 11, 'tipe' => 'tengah', 'grup' => 'Dokumen Pabean'],
            ['judul' => 'Nomor', 'lebar' => 10, 'tipe' => 'tengah', 'grup' => 'Dokumen Pabean'],
            ['judul' => 'Tanggal', 'lebar' => 11, 'tipe' => 'tgl', 'grup' => 'Dokumen Pabean'],
            ['judul' => 'Nomor', 'lebar' => 21, 'tipe' => 'teks', 'grup' => 'Bukti Barang (BPB / BPPB)'],
            ['judul' => 'Tanggal', 'lebar' => 11, 'tipe' => 'tgl', 'grup' => 'Bukti Barang (BPB / BPPB)'],
            ['judul' => 'Pemasok / Penerima', 'lebar' => 34, 'tipe' => 'teks'],
            ['judul' => 'Jumlah Item', 'lebar' => 11, 'tipe' => 'bulat'],
            ['judul' => 'Nilai Barang (IDR)', 'lebar' => 20, 'tipe' => 'angka'],
        ];
        $data = [];
        foreach ($daftarDokumen as $i => $d) {
            $data[] = [$i + 1, $d['arah'] === 'IN' ? 'Pemasukan' : 'Pengeluaran', $d['jenis'], $d['nopen'], $d['tgl_nopen'],
                $d['bukti'], $d['tgl_bukti'], $d['pihak'], $d['item'], $d['total']];
        }
        $ws = $this->sheetBaru('Daftar Dokumen');
        $this->judul($ws, 'DAFTAR DOKUMEN PABEAN', count($kolom));
        [$hdAwal, $hdAkhir, $awal, $akhir] = $this->tabel($ws, $kolom, $data);
        if ($data) {
            $this->barisTotal($ws, $akhir + 1, count($kolom), 'TOTAL (' . number_format(count($data), 0, ',', '.') . ' dokumen)', [10 => "=SUM(J$awal:J$akhir)"]);
        }
        $this->rapikan($ws, $hdAwal, $hdAkhir);

        return $this;
    }

    public function download(string $namaFile): BinaryFileResponse
    {
        $tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'dashboard-bc-v2-' . uniqid('', true) . '.xlsx';
        $this->book->save($tmp);

        return response()->download($tmp, str_replace(['"', '/', '\\'], '', $namaFile), [
            'Content-Type'  => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0, no-store',
        ])->deleteFileAfterSend(true);
    }

    // =====================================================================
    // Bagian umum
    // =====================================================================

    private function sheetBaru(string $nama): Sheet
    {
        // FastExcelWriter tidak meng-escape nama sheet di definedName (Print_Titles): "&" membuat file rusak.
        // Karakter yang dilarang Excel di nama sheet juga dibuang.
        $nama = mb_substr(trim(preg_replace('/[\[\]:*?\/\'&]+/', ' ', str_replace('&', 'dan', $nama))), 0, 31);
        if ($this->kosong) {
            $this->kosong = false;
            $ws = $this->book->sheet();
            $ws->setName($nama);
        } else {
            $ws = $this->book->makeSheet($nama);
        }

        return $ws;
    }

    // Judul laporan di baris 1-4, baris 5 kosong, tabel mulai baris 6
    private function judul(Sheet $ws, string $judul, int $nKolom, bool $denganFilter = true): void
    {
        $akhir = Excel::colLetter(max($nKolom, 3));
        $baris = [
            ['PT NIRWANA ALABARE GARMENT', ['font-size' => 13, 'font-style' => 'bold', 'font-color' => self::NAVY]],
            [$judul, ['font-size' => 12, 'font-style' => 'bold', 'font-color' => '#1D4ED8', 'height' => 18]],
            ['Periode: ' . $this->meta['periode'] . '  (' . $this->meta['rentang'] . ')', ['font-color' => '#334155']],
            [($denganFilter && ! empty($this->meta['filter']) ? 'Filter: ' . $this->meta['filter'] . '   •   ' : '')
                . 'Diekspor: ' . $this->meta['waktu'] . ' oleh ' . $this->meta['user'], ['font-size' => 9, 'font-color' => '#64748B']],
        ];
        foreach ($baris as $i => [$teks, $gaya]) {
            $ws->writeRow([$this->teks($teks)], $gaya + ['format' => self::FMT_TEKS]);
            $ws->mergeCells('A' . ($i + 1) . ":{$akhir}" . ($i + 1), -1);
        }
        $ws->skipRow();
    }

    /**
     * Tulis header + data mulai baris 6. Kolom: judul, lebar, tipe (no|teks|tengah|angka|bulat|persen|tgl),
     * grup (header 2 tingkat), warna (warna teks header), isi (warna latar header), tebal.
     * $tebal: [indeks baris data => true] untuk baris subtotal.
     * Hasil: [baris header awal, baris header akhir, baris data awal, baris data akhir]
     */
    private function tabel(Sheet $ws, array $kolom, array $data, array $tebal = []): array
    {
        $n = count($kolom);
        $kolAkhir = Excel::colLetter($n);
        $adaGrup = (bool) array_filter($kolom, fn ($k) => ! empty($k['grup']));
        $baris = 6;
        $hdAkhir = $adaGrup ? 7 : 6;

        $ws->setColWidths(array_column($kolom, 'lebar'));

        // ---- header ----
        $gayaHeader = [
            'font-style' => 'bold', 'font-color' => '#FFFFFF', 'fill-color' => self::NAVY,
            'text-align' => 'center', 'vertical-align' => 'center', 'text-wrap' => true,
            'border' => self::GARIS_HEADER, 'height' => 20,
        ];
        $gayaSelHeader = array_map(fn ($k) => array_filter([
            'font-color' => $k['warna'] ?? null,
            'fill-color' => $k['isi'] ?? null,
        ]), $kolom);

        $atas = $bawah = [];
        foreach ($kolom as $i => $k) {
            if (! $adaGrup) {
                $atas[] = $k['judul'];
                continue;
            }
            $awalGrup = ! empty($k['grup']) && ($kolom[$i - 1]['grup'] ?? null) !== $k['grup'];
            $atas[] = empty($k['grup']) ? $k['judul'] : ($awalGrup ? $k['grup'] : '');
            $bawah[] = empty($k['grup']) ? '' : $k['judul'];
        }
        $ws->writeRow($atas, $gayaHeader, $gayaSelHeader);
        if ($adaGrup) {
            $ws->writeRow($bawah, $gayaHeader, $gayaSelHeader);
            for ($i = 1; $i <= $n; $i++) {
                $k = $kolom[$i - 1];
                $c = Excel::colLetter($i);
                if (empty($k['grup'])) {
                    $ws->mergeCells("{$c}6:{$c}7", -1);
                } elseif (($kolom[$i - 2]['grup'] ?? null) !== $k['grup']) {
                    $j = $i;
                    while ($j < $n && ($kolom[$j]['grup'] ?? null) === $k['grup']) {
                        $j++;
                    }
                    $ws->mergeCells("{$c}6:" . Excel::colLetter($j) . '6', -1);
                }
            }
        }

        // ---- data ----
        $awal = $hdAkhir + 1;
        if (! $data) {
            $ws->writeRow(['Tidak ada data untuk periode / filter ini.'], [
                'font-style' => 'italic', 'font-color' => '#94A3B8', 'text-align' => 'center', 'border' => self::GARIS,
            ]);
            $ws->mergeCells("A$awal:$kolAkhir$awal", -1);

            return [$baris, $hdAkhir, $awal, $awal - 1];
        }

        $gayaSel = array_map(fn ($k) => $this->gayaKolom($k), $kolom);
        $teksKolom = array_map(fn ($k) => in_array($k['tipe'] ?? 'teks', ['teks', 'tengah']), $kolom);

        foreach ($data as $idx => $row) {
            foreach ($row as $i => $nilai) {
                if ($nilai === null) {
                    $row[$i] = '-';
                } elseif ($teksKolom[$i]) {
                    $row[$i] = $this->teks($nilai);
                }
            }
            $gayaBaris = ($awal + $idx) % 2 === 0 ? ['fill-color' => self::ZEBRA] : [];
            if (isset($tebal[$idx])) {
                $gayaBaris = ['font-style' => 'bold', 'fill-color' => self::SUBTOTAL];
            }
            $ws->writeRow($row, $gayaBaris, $gayaSel);
        }

        return [$baris, $hdAkhir, $awal, $awal + count($data) - 1];
    }

    private function gayaKolom(array $k): array
    {
        $tipe = $k['tipe'] ?? 'teks';
        $gaya = [
            'text-align' => ['no' => 'center', 'tengah' => 'center', 'tgl' => 'center', 'angka' => 'right', 'bulat' => 'right', 'persen' => 'right'][$tipe] ?? 'left',
            'vertical-align' => 'center',
            'border' => self::GARIS,
            'format' => ['tgl' => self::FMT_TGL, 'angka' => self::FMT_ANGKA, 'bulat' => self::FMT_BULAT, 'persen' => self::FMT_PERSEN, 'no' => self::FMT_BULAT][$tipe] ?? self::FMT_TEKS,
        ];
        if ($tipe === 'no') {
            $gaya['font-color'] = '#64748B';
        }
        if (! empty($k['tebal'])) {
            $gaya['font-style'] = 'bold';
        }

        return $gaya;
    }

    // Baris $r. $rumus: [nomor kolom => formula]; label digabung dari kolom 1 s/d sebelum kolom rumus pertama
    private function barisTotal(Sheet $ws, int $r, int $nKolom, string $label, array $rumus): void
    {
        $labelSampai = min(array_keys($rumus)) - 1;
        $nilai = array_fill(0, $nKolom, '');
        $nilai[0] = $label;
        $gayaSel = [['text-align' => 'right']];
        foreach ($rumus as $kol => $f) {
            $nilai[$kol - 1] = $f;
            $gayaSel[$kol - 1] = ['format' => self::FMT_ANGKA, 'text-align' => 'right'];
        }

        $ws->writeRow($nilai, [
            'font-style' => 'bold', 'fill-color' => self::TOTAL, 'border' => self::GARIS, 'vertical-align' => 'center', 'height' => 18,
        ], $gayaSel);

        if ($labelSampai > 1) {
            $ws->mergeCells("A$r:" . Excel::colLetter($labelSampai) . $r, -1);
        }
    }

    // Catatan di baris $r (satu baris kosong setelah tabel), digabung selebar tabel
    private function catatan(Sheet $ws, int $r, int $nKolom, string $teks): void
    {
        $ws->skipRow();
        $ws->writeRow([$teks], ['font-style' => 'italic', 'font-size' => 9, 'font-color' => '#64748B', 'format' => self::FMT_TEKS]);
        $ws->mergeCells("A$r:" . Excel::colLetter($nKolom) . $r, -1);
    }

    // Freeze header & siap cetak (A4, muat 1 halaman lebar, header tabel diulang tiap halaman)
    private function rapikan(Sheet $ws, int $hdAwal, int $hdAkhir, bool $landscape = true): void
    {
        $ws->setFreeze('A' . ($hdAkhir + 1));
        $landscape ? $ws->pageLandscape() : $ws->pagePortrait();
        $ws->pagePaperSize(9); // A4
        $ws->pageFitToWidth(1);
        $ws->pageFitToHeight(0);
        $ws->setPrintTopRows($hdAwal . ':' . $hdAkhir);
    }

    // Teks yang diawali "=" jangan sampai dibaca sebagai rumus
    private function teks($nilai): string
    {
        $nilai = (string) $nilai;

        return ($nilai !== '' && $nilai[0] === '=') ? ' ' . $nilai : $nilai;
    }
}
