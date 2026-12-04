<?php

namespace App\Exports\Sewing;

use avadim\FastExcelWriter\Excel;
use DB;

/**
 * Versi FastExcelWriter (avadim) dari sheet "defect" (TopDefectExport + top-defect-export.blade.php).
 * Isi dan susunan dibuat sama dengan versi Maatwebsite (tanpa grafik), tapi angka per tanggal dihitung sekali saja.
 */
class TopDefectFastExport
{
    protected $query;
    protected $dateFrom;
    protected $dateTo;
    protected $ws;
    protected $style;
    protected $color;
    protected $sewingLine;
    protected $department;

    public function __construct($query, $dateFrom, $dateTo, $ws, $style, $color, $sewingLine, $department)
    {
        ini_set('max_execution_time', 36000);
        ini_set('memory_limit', '2048M');

        $this->query = $query;
        $this->dateFrom = $dateFrom;
        $this->dateTo = $dateTo;
        $this->ws = $ws ? $ws : "All WS";
        $this->style = $style ? $style : "All Style";
        $this->color = $color ? $color : "All Color";
        $this->sewingLine = $sewingLine ? $sewingLine : "All Sewing Line";
        $this->department = $department ? $department : "";
    }

    public function download($fileName = 'report defect.xlsx')
    {
        $topDefect = DB::connection("mysql_sb")->select($this->query);

        // ---- Olah data (sekali jalan) ----
        $groups = [];      // grouping => data baris
        $cells = [];       // grouping => [tanggal => total]
        $dateTotals = [];  // tanggal => total
        $grandTotal = 0;
        $styles = [];

        foreach ($topDefect as $r) {
            $key = (string) $r->grouping;
            $qty = (int) $r->total_defect;

            if (!isset($groups[$key])) {
                $groups[$key] = [
                    'grouping' => $key,
                    'sewing_line' => $r->sewing_line,
                    'ws' => $r->ws,
                    'style' => $r->style,
                    'color' => $r->color,
                    'size' => $r->size,
                    'defect_type' => $r->defect_type,
                    'defect_area' => $r->defect_area,
                    'total_defect' => 0,
                ];
            }
            $groups[$key]['total_defect'] += $qty;

            $tgl = (string) $r->tanggal;
            $cells[$key][$tgl] = ($cells[$key][$tgl] ?? 0) + $qty;
            $dateTotals[$tgl] = ($dateTotals[$tgl] ?? 0) + $qty;
            $grandTotal += $qty;

            $styles[(string) $r->style] = true;
        }

        $dates = array_keys($dateTotals);
        sort($dates);

        // Urutan sama dengan sortBy di blade: line, ws, style, color (asc), total (desc)
        $rows = array_values($groups);
        usort($rows, function ($a, $b) {
            return ($a['sewing_line'] <=> $b['sewing_line'])
                ?: ($a['ws'] <=> $b['ws'])
                ?: ($a['style'] <=> $b['style'])
                ?: ($a['color'] <=> $b['color'])
                ?: ($b['total_defect'] <=> $a['total_defect']);
        });

        $rowCount = count($rows);
        $hasData = count($topDefect) > 0;

        // ---- Tulis sheet ----
        $excel = Excel::create(['defect']);
        $sheet = $excel->sheet();

        $border = ['border' => 'thin'];
        $bold = ['font-style' => 'bold'];
        $headerStyle = $bold + $border + ['text-align' => 'center', 'vertical-align' => 'center'];
        $numStyle = $border + ['format' => '0'];
        $textStyle = $border + ['format' => '@'];

        $widths = [];
        $track = function ($colIdx, $value, $isBold = false) use (&$widths) {
            $len = mb_strlen((string) $value) * ($isBold ? 1.2 : 1.1) + 2;
            if (!isset($widths[$colIdx]) || $widths[$colIdx] < $len) {
                $widths[$colIdx] = $len;
            }
        };

        // Baris 1-5: judul & filter (colspan 3)
        $styleText = ($this->ws && $this->ws != "All WS") ? implode(", ", array_keys($styles)) : $this->style;
        $titles = [
            "Defect " . ($this->department == "_packing" ? "Finishing" : "QC") . " " . $this->dateFrom . " s/d " . $this->dateTo,
            "WS : " . $this->ws,
            "Style : " . $styleText,
            "Color : " . $this->color,
            "Sewing Line : " . $this->sewingLine,
        ];
        foreach ($titles as $i => $title) {
            $sheet->writeRow([$this->text($title)], $bold + ['text-align' => 'left']);
            $sheet->mergeCells('A' . ($i + 1) . ':C' . ($i + 1));
        }

        // Baris 6: header
        $header = ['Line', 'WS', 'Style', 'Color', 'Size', 'Defect Type', 'Defect Area'];
        if ($hasData) {
            foreach ($dates as $tgl) {
                $header[] = date_format(date_create($tgl), "d-m-Y");
            }
            $header[] = 'Grand Total';
        }
        $sheet->writeRow($header, $headerStyle);
        foreach ($header as $c => $v) {
            $track($c, $v, true);
        }

        // Baris data
        if ($hasData) {
            foreach ($rows as $row) {
                $values = [
                    $this->text($row['sewing_line']),
                    $this->text($row['ws']),
                    $this->text($row['style']),
                    $this->text($row['color']),
                    $this->text($row['size']),
                    $this->text($row['defect_type']),
                    $this->text($row['defect_area']),
                ];
                $cellStyles = [$border, $textStyle, $border, $textStyle, $textStyle, $border, $border];

                foreach ($dates as $tgl) {
                    $values[] = $cells[$row['grouping']][$tgl] ?? 0;
                    $cellStyles[] = $numStyle;
                }
                $values[] = $row['total_defect'];
                $cellStyles[] = $numStyle + $bold + ['vertical-align' => 'center'];

                $sheet->writeRow($values, null, $cellStyles);
                foreach ($values as $c => $v) {
                    $track($c, $v);
                }
            }
        } else {
            $sheet->writeRow(['Data tidak ditemukan'], ['text-align' => 'center']);
        }

        // Baris TOTAL (colspan 7)
        $totalRowNum = 6 + ($hasData ? $rowCount : 1) + 1;
        $totalValues = ['TOTAL', '', '', '', '', '', ''];
        $totalStyles = array_fill(0, 7, $headerStyle);
        foreach ($dates as $tgl) {
            $totalValues[] = $dateTotals[$tgl];
            $totalStyles[] = $numStyle + $bold;
        }
        $totalValues[] = $grandTotal;
        $totalStyles[] = $numStyle + $bold;
        $sheet->writeRow($totalValues, null, $totalStyles);
        $sheet->mergeCells('A' . $totalRowNum . ':G' . $totalRowNum);
        foreach ($totalValues as $c => $v) {
            if ($c >= 7) {
                $track($c, $v, true);
            }
        }

        // Lebar kolom (pengganti ShouldAutoSize; judul yang di-merge tidak dihitung)
        $colWidths = [];
        foreach ($widths as $c => $w) {
            $colWidths[Excel::colLetter($c + 1)] = max(8.43, round($w, 2));
        }
        $sheet->setColWidths($colWidths);

        $tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'report-defect-' . uniqid('', true) . '.xlsx';
        $excel->save($tmp);

        return response()->download($tmp, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0, no-store',
        ])->deleteFileAfterSend(true);
    }

    // Teks diawali "=" akan dibaca sebagai rumus oleh FastExcelWriter
    private function text($value)
    {
        if ($value === null) {
            return null;
        }
        $value = (string) $value;

        return ($value !== '' && $value[0] === '=') ? ' ' . $value : $value;
    }
}
