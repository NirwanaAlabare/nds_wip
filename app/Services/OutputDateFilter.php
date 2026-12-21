<?php

namespace App\Services;

// Kondisi SQL untuk filter tanggal output (bukan tanggal master plan)
class OutputDateFilter
{
    // Tanpa tanggal = tidak difilter, format tanggal salah = tidak ada data
    public static function on($column, $date): string
    {
        if (!$date) {
            return "1 = 1";
        }

        $parsedDate = \DateTime::createFromFormat("Y-m-d", (string) $date);

        if (!$parsedDate || $parsedDate->format("Y-m-d") !== $date) {
            return "1 = 0";
        }

        // Range, bukan DATE(), supaya index kolom tetap terpakai
        return $column." BETWEEN '".$date." 00:00:00' AND '".$date." 23:59:59'";
    }

    // Tanggal output rework / reject dari baris output_defects : tanggal di output_reworks / output_rejects. $dept : suffix tabel ('' / '_packing')
    public static function onDefectResult($table, $dept, $date): string
    {
        return "EXISTS (SELECT 1 FROM ".$table.$dept." defect_result WHERE defect_result.defect_id = output_defects.id AND ".self::on("defect_result.created_at", $date).")";
    }

    // Baris output_defects sesuai statusnya saat ini : defect -> tanggal defect, reworked -> tanggal rework, rejected -> tanggal reject
    public static function onDefect($dept, $date): string
    {
        if (!$date) {
            return "1 = 1";
        }

        return "(
            (output_defects.defect_status = 'defect' AND ".self::on("output_defects.created_at", $date).")
            OR (output_defects.defect_status = 'reworked' AND ".self::onDefectResult("output_reworks", $dept, $date).")
            OR (output_defects.defect_status = 'rejected' AND ".self::onDefectResult("output_rejects", $dept, $date).")
        )";
    }
}
