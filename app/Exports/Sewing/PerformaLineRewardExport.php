<?php

namespace App\Exports\Sewing;

use avadim\FastExcelWriter\Excel;

/**
 * Export Excel Performa Line dengan format Reward Proposal.
 * Satu pencapaian = $minDays hari Optimal berturut-turut (hari kerja line itu), dan satu hari hanya dihitung sekali.
 * $minDays mengikuti filter "Minimal berturut-turut" di halaman.
 *
 * $lines   = [["line" => 4, "days" => ["2026-12-01" => ["leader" => "...", "eff" => 95.6, "rft" => 97.1, "aql" => 1.56, "jk" => 8.5]]]]
 *            hanya hari kerja line, aql null = belum diinput
 * $tariffs = [["from" => "2026-12-01", "to" => "2026-12-31", "defect_standard" => 2.5, "defect_amount" => 100000, "rates" => [["min" => 0, "max" => 1, "payment" => 120, "amount" => 600000], ...]], ...]
 *            to null = berlaku seterusnya, rates urut dari AQL terkecil
 * $meta    = ["title" => "...", "subtitle" => "..."]
 */
class PerformaLineRewardExport
{
    const HEADER_ROW = 6;
    const FIRST_ROW = 8;
    const DATE_COL = 5;

    const NUMBER_FORMAT = '_(* #,##0_);_(* \(#,##0\);_(* "-"??_);_(@_)';

    protected $lines;
    protected $dates;
    protected $tariffs;
    protected $meta;
    protected $isOptimal;
    protected $minDays;

    protected $cells = [];
    protected $merges = [];
    protected $lineTops = [];

    public function __construct(array $lines, array $dates, array $tariffs, callable $isOptimal, int $minDays, array $meta)
    {
        $this->lines = $lines;
        $this->dates = $dates;
        $this->tariffs = $tariffs;
        $this->isOptimal = $isOptimal;
        $this->minDays = $minDays;
        $this->meta = $meta;
    }

    public function save($path)
    {
        $excel = Excel::create(['Reward']);
        $excel->setDefaultFont(['name' => 'Calibri', 'size' => 11]);
        $sheet = $excel->sheet();

        $lastCol = $this->col(8);
        $this->writeHeader();
        $lastTableRow = $this->writeLines();
        $this->setTableBorders($lastTableRow);
        $lastRow = $this->writeFooter($lastTableRow + 1);
        $this->writeTariffs();

        $rowCount = max(array_keys($this->cells));

        for ($row = 1; $row <= $rowCount; $row++) {
            $cells = $this->cells[$row] ?? [];
            $values = [];
            $styles = [];

            for ($col = 1; $cells && $col <= max(array_keys($cells)); $col++) {
                // '' = sel kosong yang gayanya tetap ditulis, null tidak ditulis sama sekali
                $values[] = $cells[$col][0] ?? '';
                $styles[] = ($cells[$col][1] ?? []) + ['vertical-align' => 'center'];
            }

            $sheet->writeRow($values ?: [''], ['height' => $this->rowHeight($row, $lastTableRow)], $styles);
        }

        foreach ($this->merges as $range) {
            $sheet->mergeCells($range);
        }

        $widths = array_merge([5, 6, 27, 11.5], array_fill(0, count($this->dates), 9.5), [7.5, 12, 12, 15, 12.5, 11, 17, 17, 3, 22, 11, 14]);

        foreach ($widths as $index => $width) {
            $sheet->setColWidth(Excel::colLetter($index + 1), $width);
        }

        $sheet->addImage('A1', public_path('assets/dist/img/nag-logo.png'), ['width' => 88]);
        $sheet->setFreeze(self::FIRST_ROW - 1, self::DATE_COL - 1);
        $sheet->pageLandscape()->pagePaperSize(9)->pageFitToWidth(1)->pageFitToHeight(0);
        $sheet->pageMargins(['left' => '0.4in', 'right' => '0.4in', 'top' => '0.5in', 'bottom' => '0.5in', 'header' => '0.3in', 'footer' => '0.3in']);
        // Warna tab wajib ada: tanpa ini FastExcelWriter tidak menulis pengaturan "pas selebar 1 halaman"
        $sheet->setTabColor('#15803D');
        $sheet->setPrintArea('A1:'.$lastCol.$lastRow);
        $sheet->setPrintTopRows(self::HEADER_ROW.':'.(self::HEADER_ROW + 1));

        return $excel->save($path);
    }

    // Huruf kolom rekap: 1 = Achv. Freq. ... 8 = Rp. Total
    private function col($number)
    {
        return Excel::colLetter($this->summaryCol($number));
    }

    private function summaryCol($number)
    {
        return self::DATE_COL + count($this->dates) + $number - 1;
    }

    private function set($row, $col, $value, array $style = [])
    {
        $this->cells[$row][$col] = [$value, $style];
    }

    private function writeHeader()
    {
        $row = self::HEADER_ROW;
        $style = ['font-style' => 'bold', 'text-align' => 'center', 'text-wrap' => true];

        $this->set(1, 4, 'PT NIRWANA ALABARE GARMENT', ['font-style' => 'bold', 'font-size' => 12]);
        $this->set(4, 1, $this->meta['title'], ['font-style' => 'bold', 'font-size' => 14]);
        $this->set(5, 1, $this->meta['subtitle']);

        $this->set($row, 1, 'No', $style);
        $this->set($row, 2, 'Sewing Line', $style);
        $this->set($row, self::DATE_COL, 'Date', $style);
        $this->set($row + 1, 2, 'Line', $style);
        $this->set($row + 1, 3, 'Leader', $style);
        $this->set($row + 1, 4, 'Kriteria', $style);

        foreach ($this->dates as $index => $date) {
            $this->set($row + 1, self::DATE_COL + $index, $date, $style + ['format' => 'dd\-mmm']);
        }

        $titles = [
            "Achv.\nFreq.",
            "% Efficiency\naverage",
            "% AQL\naverage",
            "%\nPayment",
            "Rp.\nAmount",
            "Rata-rata",
            "Potongan diatas\n".$this->defectStandardLabel(),
            "Rp.\nTotal",
        ];

        foreach ($titles as $index => $title) {
            $this->set($row, $this->summaryCol($index + 1), $title, $style);
        }

        $this->set($row + 1, $this->summaryCol(6), 'JK Akt', $style);

        $this->merges[] = 'A'.$row.':A'.($row + 1);
        $this->merges[] = 'B'.$row.':D'.$row;

        if (count($this->dates) > 1) {
            $this->merges[] = $this->dateRange($row);
        }

        foreach ([1, 2, 3, 4, 5, 7, 8] as $number) {
            $this->merges[] = $this->col($number).$row.':'.$this->col($number).($row + 1);
        }
    }

    // Menulis semua line yang punya pencapaian, hasilnya nomor baris terakhir tabel
    private function writeLines()
    {
        $row = self::FIRST_ROW;
        $number = 0;

        foreach ($this->lines as $line) {
            $achievements = $this->findAchievements($line['days']);

            if (!$achievements) {
                continue;
            }

            $this->lineTops[] = $row;
            $this->writeLine($row, ++$number, $line, $achievements);
            $row += count($achievements) * 3;
        }

        if (!$number) {
            $this->lineTops[] = $row;
            $this->set($row, 1, 'Belum ada line dengan '.$this->minDays.' hari Optimal berturut-turut di periode ini.', ['text-align' => 'center']);
            $this->merges[] = 'A'.$row.':'.$this->col(8).$row;
            $row++;
        }

        return $row - 1;
    }

    private function findAchievements(array $days)
    {
        ksort($days);

        $achievements = [];
        $streak = [];

        foreach ($days as $date => $day) {
            if (!call_user_func($this->isOptimal, $day)) {
                $streak = [];
                continue;
            }

            $streak[$date] = $day;

            if (count($streak) == $this->minDays) {
                $achievements[] = $streak;
                $streak = [];
            }
        }

        return $achievements;
    }

    private function writeLine($top, $number, array $line, array $achievements)
    {
        $center = ['text-align' => 'center'];
        $bottom = $top + count($achievements) * 3 - 1;
        $amount = 0;
        $deduction = 0;
        $paid = false;
        $leaders = [];

        foreach ($achievements as $index => $days) {
            $leaders = array_merge($leaders, array_column($days, 'leader'));
            $row = $top + $index * 3;
            $result = $this->writeAchievement($row, $days);

            if ($result !== null) {
                $amount += $result;
                $paid = true;
            }

            // Pencapaian yang tidak punya master AQL dihitung 0, jadi tidak ada potongan
            $master = $this->findMaster($days);

            foreach ($days as $day) {
                $deduction += $this->isOverStandard($day['aql'], $master) ? $master['defect_amount'] : 0;
            }
        }

        $this->set($top, 1, $number, $center);
        $this->set($top, 2, $line['line'], $center);
        // Kalau leader berganti di antara hari pencapaian, semua namanya ditulis
        $this->set($top, 3, strtoupper(implode("\n", array_unique($leaders))), $center + ['text-wrap' => true]);
        $this->set($top, $this->summaryCol(1), count($achievements), $center);
        $this->set($top, $this->summaryCol(7), $deduction, ['format' => self::NUMBER_FORMAT]);
        $this->set($top, $this->summaryCol(8), $paid ? $amount - $deduction : '', ['format' => self::NUMBER_FORMAT]);

        foreach (['A', 'B', 'C', $this->col(1), $this->col(7), $this->col(8)] as $col) {
            $this->merges[] = $col.$top.':'.$col.$bottom;
        }
    }

    // Tiga baris (Efficiency, % Defect, JK Akt) untuk satu pencapaian, hasilnya amount, 0 kalau tidak ada master AQL, atau null kalau tidak ada tarif
    private function writeAchievement($row, array $days)
    {
        $center = ['text-align' => 'center'];
        $bold = $center + ['font-style' => 'bold'];
        $master = $this->findMaster($days);

        foreach (['Efficiency', '% Defect', 'JK Akt'] as $index => $label) {
            $this->set($row + $index, 4, $label, $center);
        }

        foreach ($this->dates as $index => $date) {
            if (!isset($days[$date])) {
                continue;
            }

            $day = $days[$date];
            $col = self::DATE_COL + $index;
            $aqlStyle = [];

            if ($day['aql'] === null) {
                $aqlStyle = ['fill-color' => '#FFD9A8'];
            } elseif ($this->isOverStandard($day['aql'], $master)) {
                $aqlStyle = ['font-color' => '#FF0000'];
            }

            $this->set($row, $col, round($day['eff'] / 100, 6), $bold + ['format' => '0.00%', 'fill-color' => '#92D050']);
            $this->set($row + 1, $col, $day['aql'] === null ? null : round($day['aql'] / 100, 6), $bold + $aqlStyle + ['format' => '0.00%']);
            $this->set($row + 2, $col, $day['jk'], $bold + ['format' => '0.00', 'fill-color' => '#FFFF00']);
        }

        $aqlValues = array_filter(array_column($days, 'aql'), function ($aql) {
            return $aql !== null;
        });
        $aqlAverage = $aqlValues ? array_sum($aqlValues) / count($aqlValues) : null;
        $isComplete = count($aqlValues) == $this->minDays;

        if (!$master) {
            $tariff = ['payment' => 0, 'amount' => 0];
        } else {
            $tariff = $isComplete ? $this->findTariff($aqlAverage, $master['rates']) : null;
        }

        $summary = [
            2 => [round(array_sum(array_column($days, 'eff')) / count($days) / 100, 6), '0%'],
            3 => [$aqlAverage === null ? '' : round($aqlAverage / 100, 6), '0.00%'],
            4 => [$tariff ? $tariff['payment'] / 100 : ($isComplete ? 'Tidak ada tarif' : ''), '0.0%'],
            5 => [$tariff ? $tariff['amount'] : '', self::NUMBER_FORMAT],
            6 => [round(array_sum(array_column($days, 'jk')) / count($days), 6), '0.00'],
        ];

        foreach ($summary as $number => $cell) {
            $this->set($row, $this->summaryCol($number), $cell[0], ($number == 5 ? [] : $center) + ['format' => $cell[1]]);
            $this->merges[] = $this->col($number).$row.':'.$this->col($number).($row + 2);
        }

        return $tariff ? $tariff['amount'] : null;
    }

    private function dateRange($row)
    {
        return Excel::colLetter(self::DATE_COL).$row.':'.Excel::colLetter(self::DATE_COL + count($this->dates) - 1).$row;
    }

    // Perhitungan selalu memakai master pertama, master lainnya hanya info. Tapi semua tanggal pencapaian wajib punya master AQL
    private function findMaster(array $days)
    {
        foreach (array_keys($days) as $date) {
            $masters = array_filter($this->tariffs, function ($master) use ($date) {
                return $master['from'] <= $date && (!$master['to'] || $date <= $master['to']);
            });

            if (!$masters) {
                return null;
            }
        }

        return $this->tariffs[0];
    }

    private function isOverStandard($aql, $master)
    {
        return $aql !== null && $master && $master['defect_standard'] !== null && $aql > $master['defect_standard'];
    }

    private function defectStandardLabel()
    {
        $standard = $this->tariffs[0]['defect_standard'] ?? null;

        return $standard === null ? 'standar' : $this->percent($standard);
    }

    private function percent($value)
    {
        return str_replace('.', ',', $value).'%';
    }

    // AQL tepat di batas ikut rentang berikutnya, kecuali batas paling akhir
    private function findTariff($aql, array $rates)
    {
        $aql = round($aql, 4);

        if ($aql > end($rates)['max']) {
            return null;
        }

        foreach (array_reverse($rates) as $rate) {
            if ($aql >= $rate['min']) {
                return $rate;
            }
        }

        return null;
    }

    // Garis tipis di semua sel, garis tebal di tepi tabel dan pemisah tiap line
    private function setTableBorders($lastRow)
    {
        $lastCol = $this->summaryCol(8);

        for ($row = self::HEADER_ROW; $row <= $lastRow; $row++) {
            $isTop = $row == self::HEADER_ROW || in_array($row, $this->lineTops);
            $isBottom = $row == $lastRow || in_array($row + 1, $this->lineTops);

            for ($col = 1; $col <= $lastCol; $col++) {
                $cell = $this->cells[$row][$col] ?? [null, []];
                $cell[1]['border'] = [
                    'left' => $col == 1 ? 'medium' : 'thin',
                    'right' => $col == $lastCol ? 'medium' : 'thin',
                    'top' => $isTop ? 'medium' : 'thin',
                    'bottom' => $isBottom ? 'medium' : 'thin',
                ];
                $this->cells[$row][$col] = $cell;
            }
        }
    }

    private function writeFooter($row)
    {
        $bold = ['font-style' => 'bold'];
        $total = 0;

        foreach ($this->lineTops as $top) {
            $total += (float) ($this->cells[$top][$this->summaryCol(8)][0] ?? 0);
        }

        $totalStyle = $bold + ['font-size' => 12, 'format' => self::NUMBER_FORMAT, 'border' => 'thin'];
        $this->set($row, $this->summaryCol(7), 'Total', $totalStyle + ['text-align' => 'center']);
        $this->set($row, $this->summaryCol(8), $total, $totalStyle);

        $this->set($row + 1, 1, 'Keterangan :', $bold);
        $this->set($row + 2, 1, 'JK Akt = Jam kerja aktual');
        $this->set($row + 3, 1, '% Defect berwarna oranye = AQL belum diisi. Payment dan amount muncul setelah AQL di '.$this->minDays.' tanggalnya terisi.');
        $this->set($row + 4, 1, 'Achv. Freq. = jumlah pencapaian. Satu pencapaian = '.$this->minDays.' hari Optimal berturut-turut.');
        $this->set($row + 5, 1, 'Potongan = jumlah tanggal dengan % Defect di atas standar x potongan per tanggal. Kalau ada beberapa master AQL, semua perhitungan memakai yang pertama, sisanya hanya info.');

        $this->set($row + 6, 1, 'Payment dan amount 0 = ada tanggal pencapaian yang tidak punya master AQL.');

        // Tanda tangan
        $middle = self::DATE_COL + (int) floor(count($this->dates) * .3);
        $step = max(2, (int) floor(($this->summaryCol(1) - $middle) / 3));
        $approvedCol = max($this->summaryCol(1), $middle + 2 * $step + 1);
        $verifiedCol = $this->summaryCol(7);
        $signRow = $row + 8;

        $this->set($signRow, 2, 'Diajukan oleh,', $bold);
        $this->set($signRow, $middle, 'Diketahui oleh,', $bold);
        $this->set($signRow, $approvedCol, 'Disetujui oleh,', $bold);
        $this->set($signRow, $verifiedCol, 'Di Verifikasi', $bold);

        $this->set($signRow + 5, 2, 'Production', $bold);
        $this->set($signRow + 5, $middle, 'HR', $bold);
        $this->set($signRow + 5, $middle + $step, 'General Manager', $bold);
        $this->set($signRow + 5, $middle + 2 * $step, 'IE', $bold);
        $this->set($signRow + 5, $approvedCol, 'COO', $bold);
        $this->set($signRow + 5, $verifiedCol, 'Accounting', $bold);

        return $signRow + 5;
    }

    // Tabel tarif di kanan, di luar area cetak. Satu tabel untuk tiap master yang berlaku di periode ini
    private function writeTariffs()
    {
        $col = $this->summaryCol(8) + 2;
        $row = self::HEADER_ROW - 1;
        $border = ['border' => 'thin', 'text-align' => 'center'];

        if (!$this->tariffs) {
            $this->set($row, $col, 'Tarif AQL periode ini belum ada', ['font-style' => 'bold']);
        }

        foreach ($this->tariffs as $master) {
            $period = $this->longDate($master['from']).' – '.($master['to'] ? $this->longDate($master['to']) : 'seterusnya');
            $this->set($row, $col, 'Tarif AQL, '.$period, ['font-style' => 'bold']);
            $row++;

            foreach (['AQL %', 'Payment', 'Rp. Amount'] as $index => $title) {
                $this->set($row, $col + $index, $title, $border + ['font-style' => 'bold']);
            }

            foreach ($master['rates'] as $index => $rate) {
                $next = $master['rates'][$index + 1] ?? null;

                if (!$next) {
                    $label = $rate['min'].'% – '.$rate['max'].'%';
                } elseif ($rate['min'] <= 0) {
                    $label = 'Kurang dari '.$next['min'].'%';
                } else {
                    $label = $rate['min'].'% – di bawah '.$next['min'].'%';
                }

                $row++;
                $this->set($row, $col, $label, $border);
                $this->set($row, $col + 1, $rate['payment'] / 100, $border + ['format' => '0.0%']);
                $this->set($row, $col + 2, $rate['amount'], ['border' => 'thin', 'format' => self::NUMBER_FORMAT]);
            }

            if ($master['defect_standard'] !== null) {
                $row++;
                $this->set($row, $col, 'Potongan di atas '.$this->percent($master['defect_standard']), $border);
                $this->set($row, $col + 1, '', $border);
                $this->set($row, $col + 2, $master['defect_amount'], ['border' => 'thin', 'format' => self::NUMBER_FORMAT]);
            }

            $row += 2;
        }
    }

    private function longDate($date)
    {
        $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $time = strtotime($date);

        return date('j', $time).' '.$months[date('n', $time) - 1].' '.date('Y', $time);
    }

    private function rowHeight($row, $lastTableRow)
    {
        if ($row <= 3) {
            return 17;
        }

        if ($row == self::HEADER_ROW) {
            return 24;
        }

        return $row <= $lastTableRow + 1 ? 20 : 16;
    }
}
