<?php

namespace App\Services;

use App\Models\Dc\DCIn;
use App\Models\Dc\SecondaryIn;
use App\Models\Dc\SecondaryInhouse;
use App\Models\Dc\SecondaryInhouseIn;
use App\Models\Dc\LoadingLine;
use App\Models\Stocker\Stocker;
use App\Models\Stocker\StockerDetail;
use App\Models\Cutting\FormCutInput;
use App\Models\Cutting\FormCutInputDetail;
use App\Models\Cutting\FormCutInputDetailLap;
use App\Models\Cutting\FormCutInputDetailOutput;
use App\Models\Cutting\FormCutReject;
use App\Models\Cutting\FormCutPiece;
use App\Models\Cutting\FormCutPieceDetail;
use App\Models\Cutting\FormCutPieceDetailSize;
use App\Models\Marker\Marker;
use App\Models\Marker\MarkerDetail;
use App\Models\Part\Part;
use App\Models\Part\PartDetail;
use App\Models\Part\PartForm;
use App\Models\Stocker\ModifySizeQty;
use App\Models\Stocker\MonthCount;
use App\Models\Stocker\YearSequence;
use App\Models\Stocker\StockerAdditional;
use App\Models\Stocker\StockerAdditionalDetail;
use App\Models\Stocker\StockerSeparate;
use App\Models\Stocker\StockerSeparateDetail;
use Illuminate\Http\Request;
use DB;
use PDF;

class StockerService
{
    public function getStockerForm($formCutId) {
        $stockerForm = DB::table("stocker_input")->where("form_cut_id", $formCutId)->get();

        return $stockerForm;
    }

    public function getStockerForPrint(array $filters = [])
    {
        $formCutId = $filters['formCutId'] ?? null;

        if ($formCutId > 0) {

            $idQrStocker      = $filters['idQrStocker']      ?? null;
            $multiIdQrStocker = $filters['multiIdQrStocker'] ?? null;
            $stockerId        = $filters['stockerId']        ?? null;
            $multiStockerId   = $filters['multiStockerId']   ?? null;
            $partDetailId     = $filters['partDetailId']     ?? null;
            $soDetId          = $filters['soDetId']          ?? null;
            $group            = $filters['group']            ?? null;
            $groupStocker     = $filters['groupStocker']     ?? null;
            $multiPartDetail  = $filters['multiPartDetail']  ?? null;

            $stockerSql = Stocker::selectRaw("
                    (CASE WHEN (stocker_input.qty_ply_mod - stocker_input.qty_ply) != 0 THEN (CONCAT(stocker_input.qty_ply, (CASE WHEN (stocker_input.qty_ply_mod - stocker_input.qty_ply) > 0 THEN CONCAT('+', (stocker_input.qty_ply_mod - stocker_input.qty_ply)) ELSE (stocker_input.qty_ply_mod - stocker_input.qty_ply) END))) ELSE stocker_input.qty_ply END) bundle_qty,
                    COALESCE(stocker_input.size, master_sb_ws.size) size,
                    stocker_input.range_awal,
                    stocker_input.range_akhir,
                    MAX(stocker_input.id_qr_stocker) id_qr_stocker,
                    COALESCE(CONCAT(part_com.panel, (CASE WHEN part_com.panel_status IS NOT NULL THEN CONCAT(' - ', UPPER(part_com.panel_status)) ELSE '' END)), CONCAT(part.panel, (CASE WHEN part.panel_status IS NOT NULL THEN CONCAT(' - ', UPPER(part.panel_status)) ELSE '' END))) panel,
                    marker_input.act_costing_ws,
                    marker_input.buyer,
                    marker_input.style,
                    UPPER(TRIM(marker_input.color)) as color,
                    stocker_input.shade,
                    stocker_input.group_stocker,
                    stocker_input.notes,
                    CONCAT(form_cut_input.no_cut, (CASE WHEN form_split.id IS NOT NULL THEN part_split.suffix ELSE '' END)) no_cut,
                    CONCAT(master_part.nama_part, (CASE WHEN part_detail.part_status IS NOT NULL AND part_detail.part_status != 'regular' THEN CONCAT(' - ', UPPER(part_detail.part_status)) ELSE '' END)) part,
                    master_sb_ws.dest,
                    COALESCE(GROUP_CONCAT(DISTINCT master_secondary.proses), single_master_secondary.proses) as proses,
                    part_detail.notes as part_detail_notes
                ")->
                leftJoin("part_detail", "part_detail.id", "=", "stocker_input.part_detail_id")->
                leftJoin("part_detail_secondary", "part_detail_secondary.part_detail_id", "=", "part_detail.id")->
                leftJoin("master_secondary", "master_secondary.id", "=", "part_detail_secondary.master_secondary_id")->
                leftJoin("master_secondary as single_master_secondary", "single_master_secondary.id", "=", "part_detail.master_secondary_id")->
                leftJoin("master_part", "master_part.id", "=", "part_detail.master_part_id")->
                leftJoin("part", "part.id", "=", "part_detail.part_id")->
                leftJoin("part_form", "part_form.part_id", "=", "part.id")->
                leftJoin(DB::raw("part_detail as part_detail_com"), function ($join) {
                    $join->on("part_detail_com.id", "=", "part_detail.from_part_detail");
                    $join->on("part_detail.part_status", "=", DB::raw("'complement'"));
                })->
                leftJoin(DB::raw("part as part_com"), "part_com.id", "=", "part_detail_com.part_id")->
                leftJoin("form_cut_input", "form_cut_input.id", "=", "stocker_input.form_cut_id")->
                leftJoin("marker_input", "marker_input.kode", "=", "form_cut_input.id_marker")->
                leftJoin("master_sb_ws", "stocker_input.so_det_id", "=", "master_sb_ws.id_so_det")->
                leftJoin("master_size_new", "master_size_new.size", "=", "master_sb_ws.size")->
                leftJoin("users", "users.id", "=", "form_cut_input.no_meja")->
                where("form_cut_input.status", "SELESAI PENGERJAAN")->
                leftJoin("part_split", "part_split.part_id", "=", "part.id")->
                leftJoin(DB::raw("form_cut_input as form_split"), function ($join) {
                    $join->on("form_split.id", "=", "part_split.form_id");
                    $join->on("form_split.waktu_selesai", ">=", "form_split.waktu_selesai");
                })->
                where("stocker_input.form_cut_id", $formCutId);
                if ($stockerId) {
                    $stockerSql->where("stocker_input.id", $stockerId);
                }
                if ($multiStockerId) {
                    $stockerSql->whereIn("stocker_input.id", $multiStockerId);
                }
                if ($idQrStocker) {
                    $stockerSql->where("stocker_input.id_qr_stocker", $idQrStocker);
                }
                if ($multiIdQrStocker) {
                    $stockerSql->whereIn("stocker_input.id_qr_stocker", $multiIdQrStocker);
                }
                if ($multiPartDetail) {
                    $stockerSql->whereIn("part_detail.id", $multiPartDetail);
                }
                if ($partDetailId) {
                    $stockerSql->where("part_detail.id", $partDetailId);
                }
                if ($soDetId) {
                    $stockerSql->where("stocker_input.so_det_id", $soDetId);
                }
                if ($group) {
                    $stockerSql->where("stocker_input.shade", $group);
                }
                if ($groupStocker) {
                    $stockerSql->where("stocker_input.group_stocker", $groupStocker);
                }
                $stockerData = $stockerSql->groupBy("form_cut_input.id", "form_cut_input.id", "stocker_input.stocker_reject", "part_detail.id", "stocker_input.size", "stocker_input.group_stocker", "stocker_input.shade", "stocker_input.ratio")->
                    orderBy("stocker_input.group_stocker", "desc")->
                    orderBy("stocker_input.so_det_id", "asc")->
                    orderByRaw("CAST(stocker_input.ratio AS UNSIGNED) ASC")->
                    get();

            return $stockerData;
        }

        return ["notes" => "Form tidak ditemukan"];
    }

    public function getStockerAdditionalForPrint(array $filters = [])
    {
        $formCutId = $filters['formCutId'] ?? null;

        if ($formCutId > 0) {
            $noWs = $filters['noWs'] ?? null;
            $style = $filters['style'] ?? null;
            $color = $filters['color'] ?? null;
            $multiPartDetail = $filters['multiPartDetail'] ?? null;

            $stockerAdditionalSql = Stocker::selectRaw("
                    (CASE WHEN (stocker_input.qty_ply_mod - stocker_input.qty_ply) != 0 THEN (CONCAT(stocker_input.qty_ply, (CASE WHEN (stocker_input.qty_ply_mod - stocker_input.qty_ply) > 0 THEN CONCAT('+', (stocker_input.qty_ply_mod - stocker_input.qty_ply)) ELSE (stocker_input.qty_ply_mod - stocker_input.qty_ply) END))) ELSE stocker_input.qty_ply END) bundle_qty,
                    COALESCE(stocker_input.size, master_sb_ws.size) size,
                    stocker_input.range_awal,
                    stocker_input.range_akhir,
                    stocker_input.id_qr_stocker,
                    stocker_ws_additional.act_costing_ws,
                    stocker_ws_additional.buyer,
                    stocker_ws_additional.style,
                    UPPER(TRIM(stocker_ws_additional.color)) color,
                    COALESCE(CONCAT(part_com.panel, (CASE WHEN part_com.panel_status IS NOT NULL THEN CONCAT(' - ', UPPER(part_com.panel_status)) ELSE '' END)), CONCAT(part.panel, (CASE WHEN part.panel_status IS NOT NULL THEN CONCAT(' - ', UPPER(part.panel_status)) ELSE '' END))) panel,
                    stocker_input.shade,
                    stocker_input.group_stocker,
                    stocker_input.notes,
                    CONCAT(form_cut_input.no_cut, (CASE WHEN form_split.id IS NOT NULL THEN part_split.suffix ELSE '' END)) no_cut,
                    CONCAT(master_part.nama_part, (CASE WHEN part_detail.part_status IS NOT NULL AND part_detail.part_status != 'regular' THEN CONCAT(' - ', UPPER(part_detail.part_status)) ELSE '' END)) part,
                    master_sb_ws.dest
                ")->
                leftJoin("part_detail", "part_detail.id", "=", "stocker_input.part_detail_id")->
                leftJoin("master_part", "master_part.id", "=", "part_detail.master_part_id")->
                leftJoin("part", "part.id", "=", "part_detail.part_id")->
                leftJoin("part_form", "part_form.part_id", "=", "part.id")->
                leftJoin(DB::raw("part_detail as part_detail_com"), function ($join) {
                    $join->on("part_detail_com.id", "=", "part_detail.from_part_detail");
                    $join->on("part_detail.part_status", "=", DB::raw("'complement'"));
                })->
                leftJoin(DB::raw("part as part_com"), "part_com.id", "=", "part_detail_com.part_id")->
                leftJoin("form_cut_input", "form_cut_input.id", "=", "stocker_input.form_cut_id")->
                leftJoin("part_form as part_form_source", "part_form_source.form_id", "=", "form_cut_input.id")->
                leftJoin("stocker_ws_additional", "stocker_ws_additional.form_cut_id", "=", "form_cut_input.id")->
                leftJoin("stocker_ws_additional_detail", "stocker_ws_additional_detail.stocker_additional_id", "=", "stocker_ws_additional.id")->
                leftJoin("master_size_new", "master_size_new.size", "=", "stocker_ws_additional_detail.size")->
                leftJoin("master_sb_ws", "stocker_input.so_det_id", "=", "master_sb_ws.id_so_det")->
                leftJoin("users", "users.id", "=", "form_cut_input.no_meja")->
                leftJoin("part_split", "part_split.part_id", "=", "part_form_source.part_id")->
                leftJoin(DB::raw("form_cut_input as form_split"), function ($join) {
                    $join->on("form_split.id", "=", "part_split.form_id");
                    $join->on("form_cut_input.waktu_selesai", ">=", "form_split.waktu_selesai");
                })->
                where("form_cut_input.status", "SELESAI PENGERJAAN")->
                where("form_cut_input.id", $formCutId);
                if ($noWs) {
                    $stockerAdditionalSql->where("stocker_ws_additional.act_costing_ws", $noWs);
                }
                if ($style) {
                    $stockerAdditionalSql->where("stocker_ws_additional.style", $style);
                }
                if ($color) {
                    $stockerAdditionalSql->whereRaw("UPPER(TRIM(stocker_ws_additional.color)) = '".strtoupper(trim($color))."'");
                }
                if ($multiPartDetail) {
                    $stockerAdditionalSql->whereIn("part_detail.id", $multiPartDetail);
                }
                $stockerData = $stockerAdditionalSql->groupBy("form_cut_input.id", "part_detail.id", "stocker_input.size", "stocker_input.group_stocker", "stocker_input.shade", "stocker_input.ratio")->
                orderBy("stocker_input.group_stocker", "desc")->
                orderBy("stocker_input.shade", "desc")->
                orderBy("stocker_input.so_det_id", "asc")->
                orderByRaw("CAST(stocker_input.ratio AS UNSIGNED) asc")->
                get();

            return $stockerData;
        }

        return ["notes" => "Form tidak ditemukan"];
    }

    /**
     * Data stocker per form + size + part detail untuk part (WS, color, panel) form ini,
     * dari form ini sampai form-form sebelumnya (no_cut <=). Termasuk data inject_stocker_range.
     *
     * Dipakai untuk hitung range stocker dan cek urutan print (lihat findStockerBefore).
     *
     * $dataSpreading butuh : ws, color, panel, no_cut, waktu_selesai, part_id
     */
    public function getStockerSequence($dataSpreading)
    {
        $dataStockerProcess = MarkerDetail::selectRaw("
                form_cut_input.waktu_selesai,
                MAX(stocker_input.id_qr_stocker) id_qr_stocker,
                UPPER(TRIM(marker_input.color)) color,
                marker_input_detail.so_det_id,
                marker_input_detail.size,
                COALESCE(stocker_input.ratio, marker_input_detail.ratio) ratio,
                MAX(form_cut_input.no_form) no_form,
                form_cut_input.no_cut,
                MAX(stocker_input.id) stocker_id,
                MAX(stocker_input.shade) shade,
                MAX(stocker_input.group_stocker) group_stocker,
                MAX(stocker_input.qty_ply) qty_ply,
                MIN(CAST(stocker_input.range_awal as UNSIGNED)) range_awal,
                MAX(CAST(stocker_input.range_akhir as UNSIGNED)) range_akhir,
                modify_size_qty.modified_qty,
                modify_size_qty.difference_qty,
                stocker_input.part_detail_id
            ")->
            leftJoin("marker_input", "marker_input_detail.marker_id", "=", "marker_input.id")->
            leftJoin("form_cut_input", "form_cut_input.id_marker", "=", "marker_input.kode")->
            leftJoin("part_form", "part_form.form_id", "=", "form_cut_input.id")->
            leftJoin("stocker_input", function ($join) {
                $join->on("stocker_input.form_cut_id", "=", "form_cut_input.id");
                $join->on("stocker_input.so_det_id", "=", "marker_input_detail.so_det_id");
                // Filter stocker di ON (bukan WHERE) supaya cutting yang belum punya stocker tetap ikut
                // (stocker_id null) -> cutting berikutnya tidak bisa print sebelum yang ini di-print
                $join->whereRaw("(stocker_input.cancel != 'Y' OR stocker_input.cancel is null OR stocker_input.cancel = '') AND stocker_input.id_qr_stocker IS NOT NULL AND stocker_input.stocker_reject IS NULL");
            })->
            leftJoin("modify_size_qty", function ($join) {
                $join->on("modify_size_qty.form_cut_id", "=", "form_cut_input.id");
                $join->on("modify_size_qty.so_det_id", "=", "marker_input_detail.so_det_id");
            })->
            where("marker_input.act_costing_ws", $dataSpreading->ws)->
            whereRaw("UPPER(TRIM(marker_input.color)) = '".strtoupper(trim($dataSpreading->color))."'")->
            where("marker_input.panel", $dataSpreading->panel)->
            where("form_cut_input.no_cut", "<=", $dataSpreading->no_cut)->
            where("form_cut_input.waktu_selesai", "<=", $dataSpreading->waktu_selesai)->
            where("part_form.part_id", $dataSpreading->part_id)->
            // where("marker_input_detail.ratio", ">", "0")->
            // Per part detail : range stocker tiap part bisa berbeda (output per part)
            groupBy("form_cut_input.no_form", "form_cut_input.no_cut", "marker_input_detail.so_det_id", "stocker_input.part_detail_id")->
            orderBy("form_cut_input.waktu_selesai", "desc")->
            orderBy("form_cut_input.no_cut", "desc")->
            orderBy("form_cut_input.no_form", "desc");

        $dataStockerInject = DB::table("inject_stocker_range")->selectRaw("
                waktu_selesai,
                '' as id_qr_stocker,
                UPPER(TRIM(color)) color,
                so_det_id,
                size,
                ratio,
                '' no_form,
                '' no_cut,
                '' stocker_id,
                MAX(shade) shade,
                MAX(group_stocker) group_stocker,
                MAX(qty_ply) qty_ply,
                MIN(CAST(range_awal as UNSIGNED)) range_awal,
                MAX(CAST(range_akhir as UNSIGNED)) range_akhir,
                null modified_qty,
                null difference_qty,
                null part_detail_id
            ")->
            where("act_costing_ws", $dataSpreading->ws)->
            whereRaw("UPPER(TRIM(color)) = '".strtoupper($dataSpreading->color)."'")->
            where("panel", $dataSpreading->panel)->
            where("no_cut", "<=", $dataSpreading->no_cut)->
            where("waktu_selesai", "<=", $dataSpreading->waktu_selesai)->
            where("part_id", $dataSpreading->part_id)->
            groupBy("no_form", "no_cut", "so_det_id");

        return $dataStockerProcess
            ->unionAll($dataStockerInject)   // atau ->union()
            ->orderBy('waktu_selesai', 'desc')
            ->orderBy('no_cut', 'desc')
            ->get();
    }

    /**
     * Stocker form sebelumnya (no_cut lebih kecil) untuk size + part detail ini, dari hasil getStockerSequence.
     *
     * stocker_id null pada hasil = form sebelumnya belum print -> form ini belum boleh print (range "-").
     *
     * Selain form yang belum print sama sekali, juga form terdekat sebelumnya yang baru print sebagian part :
     * kalau part detail ini belum di-print di form itu, hasilnya baris form itu dengan stocker_id null.
     * Kecuali part detail dibuat setelah form itu selesai (form itu memang belum punya part ini).
     */
    public static function findStockerBefore($dataStocker, $soDetId, $partDetailId, $noCut, $partDetailCreatedAt = null)
    {
        if (!$dataStocker) {
            return null;
        }

        $counted = function ($item) {
            return ($item->ratio > 0 && ($item->difference_qty > 0 || $item->difference_qty == null)) || ($item->difference_qty > 0);
        };

        $dataBefore = $dataStocker->where("so_det_id", $soDetId)->where("no_cut", "<", $noCut);

        // Baris part detail ini, atau baris form yang belum punya stocker sama sekali (part_detail_id null)
        $stockerBefore = $dataBefore->whereIn("part_detail_id", [$partDetailId, null])->sortBy([['no_cut', 'desc'], ['range_akhir', 'desc']])->filter($counted)->first();

        // Form terdekat sebelumnya, part apa pun (tanpa data inject)
        $formBefore = $dataBefore->filter(function ($item) { return $item->no_form != ""; })->sortBy([['no_cut', 'desc'], ['range_akhir', 'desc']])->filter($counted)->first();

        if (!$formBefore) {
            return $stockerBefore;
        }

        // Form terdekat sudah punya baris part ini (sudah print / belum print sama sekali) -> pakai hasil biasa
        $formHasPart = $dataBefore->where("no_form", $formBefore->no_form)->whereIn("part_detail_id", [$partDetailId, null])->isNotEmpty();
        if ($formHasPart) {
            return $stockerBefore;
        }

        // Part detail baru (dibuat setelah form sebelumnya selesai) -> form itu memang tidak punya part ini
        $partCreatedAt = $partDetailCreatedAt ? strtotime((string) $partDetailCreatedAt) : null;
        $formFinishedAt = $formBefore->waktu_selesai ? strtotime((string) $formBefore->waktu_selesai) : null;
        if ($partCreatedAt && $formFinishedAt && $partCreatedAt > $formFinishedAt) {
            return $stockerBefore;
        }

        // Form sebelumnya sudah print part lain, tapi part ini belum
        $missingBefore = clone $formBefore;
        $missingBefore->stocker_id = null;
        $missingBefore->part_detail_id = $partDetailId;
        $missingBefore->range_awal = null;
        $missingBefore->range_akhir = null;

        return $missingBefore;
    }

    /**
     * Validasi urutan print stocker di server : form sebelumnya harus sudah print size + part detail yang sama.
     *
     * $items : [["so_det_id" => .., "part_detail_id" => .., "size" => .., "range_awal" => .., "range_akhir" => ..], ...]
     *
     * Return pesan error (string), atau null kalau boleh print.
     */
    public function checkStockerBeforePrinted($formCutId, array $items)
    {
        if (count($items) < 1) {
            return null;
        }

        $dataSpreading = FormCutInput::selectRaw("
                form_cut_input.id,
                form_cut_input.no_cut,
                form_cut_input.waktu_selesai,
                marker_input.act_costing_ws ws,
                UPPER(TRIM(marker_input.color)) color,
                marker_input.panel,
                part_form.part_id
            ")->
            leftJoin("marker_input", "marker_input.kode", "=", "form_cut_input.id_marker")->
            leftJoin("part_form", "part_form.form_id", "=", "form_cut_input.id")->
            where("form_cut_input.id", $formCutId)->
            first();

        if (!$dataSpreading) {
            return "Form cutting tidak ditemukan.";
        }

        // Sama dengan kondisi tombol print di halaman stocker (stocker-detail-part)
        $checkBefore = $dataSpreading->no_cut > 1 || $dataSpreading->part_id == '3383' || $dataSpreading->part_id == '3401';

        $partDetails = PartDetail::selectRaw("part_detail.id, part_detail.created_at, master_part.nama_part, master_part.bag")->
            leftJoin("master_part", "master_part.id", "=", "part_detail.master_part_id")->
            whereIn("part_detail.id", collect($items)->pluck("part_detail_id")->unique()->values()->all())->
            get()->
            keyBy("id");

        $dataStocker = $checkBefore ? $this->getStockerSequence($dataSpreading) : null;

        $errors = [];
        foreach (collect($items)->unique(function ($item) { return $item["part_detail_id"]."-".$item["so_det_id"]; }) as $item) {
            $partDetail = $partDetails->get($item["part_detail_id"]);
            $partName = $partDetail ? $partDetail->nama_part." - ".$partDetail->bag : $item["part_detail_id"];

            // Range "-" : halaman dibuka saat form sebelumnya belum print, harus refresh dulu
            if (!is_numeric($item["range_awal"]) || !is_numeric($item["range_akhir"])) {
                $errors[] = $partName." size ".$item["size"]." : range belum valid, refresh halaman.";
                continue;
            }

            if (!$checkBefore) {
                continue;
            }

            $stockerBefore = self::findStockerBefore($dataStocker, $item["so_det_id"], $item["part_detail_id"], $dataSpreading->no_cut, $partDetail ? $partDetail->created_at : null);

            if ($stockerBefore && $stockerBefore->stocker_id === null) {
                $errors[] = $partName." size ".$item["size"]." : form ".$stockerBefore->no_form." (cut ".$stockerBefore->no_cut.") belum print.";
            }
        }

        if (count($errors) > 0) {
            return "Stocker belum bisa di-print :\n".implode("\n", array_unique($errors));
        }

        return null;
    }

    public function getStockerGenerate($formCutId)
    {
        $dataSpreading = FormCutInput::selectRaw("
                part.id part_id,
                part_detail.id part_detail_id,
                form_cut_input.id as form_cut_id,
                form_cut_input.id,
                form_cut_input.no_meja,
                form_cut_input.id_marker,
                form_cut_input.no_form,
                DATE(form_cut_input.waktu_selesai) tgl_form_cut,
                marker_input.id marker_id,
                marker_input.act_costing_ws ws,
                marker_input.buyer,
                marker_input.panel,
                marker_input.color,
                marker_input.style,
                form_cut_input.status,
                users.name nama_meja,
                marker_input.panjang_marker,
                UPPER(marker_input.unit_panjang_marker) unit_panjang_marker,
                marker_input.comma_marker,
                UPPER(marker_input.unit_comma_marker) unit_comma_marker,
                marker_input.lebar_marker,
                UPPER(marker_input.unit_lebar_marker) unit_lebar_marker,
                form_cut_input.qty_ply,
                marker_input.gelar_qty,
                marker_input.po_marker,
                marker_input.urutan_marker,
                marker_input.cons_marker,
                form_cut_input.total_lembar,
                form_cut_input.no_cut,
                UPPER(form_cut_input.shell) shell,
                GROUP_CONCAT(DISTINCT COALESCE(master_sb_ws.size, master_size_new.size, marker_input_detail.size) ORDER BY master_size_new.urutan ASC SEPARATOR ', ') sizes,
                GROUP_CONCAT(DISTINCT CONCAT(' ', COALESCE(master_sb_ws.size, master_size_new.size, marker_input_detail.size), '(', marker_input_detail.ratio * form_cut_input.total_lembar, ')') ORDER BY master_size_new.urutan ASC) marker_details,
                GROUP_CONCAT(DISTINCT CONCAT(master_part.nama_part, ' - ', master_part.bag) SEPARATOR ', ') part,
                part.panel_status
            ")->
            leftJoin("part_form", "part_form.form_id", "=", "form_cut_input.id")->
            leftJoin("part", "part.id", "=", "part_form.part_id")->
            leftJoin("part_detail", "part_detail.part_id", "=", "part.id")->
            leftJoin("master_part", "master_part.id", "=", "part_detail.master_part_id")->
            leftJoin("marker_input", "marker_input.kode", "=", "form_cut_input.id_marker")->
            leftJoin("marker_input_detail", "marker_input_detail.marker_id", "=", "marker_input.id")->
            leftJoin("master_sb_ws", "master_sb_ws.id_so_det", "=", "marker_input_detail.so_det_id")->
            leftJoin("master_size_new", "master_size_new.size", "=", "master_sb_ws.size")->
            leftJoin("users", "users.id", "=", "form_cut_input.no_meja")->
            where("form_cut_input.id", $formCutId)->
            groupBy("form_cut_input.id")->
            first();

        $dataPartForm = PartForm::selectRaw("part_form.form_id, form_cut_input.no_cut")->
            leftJoin("form_cut_input", "form_cut_input.id", "=", "part_form.form_id")->
            leftJoin("marker_input", "marker_input.kode", "=", "form_cut_input.id_marker")->
            where("marker_input.color", $dataSpreading->color)->
            where("part_form.part_id", $dataSpreading->part_id)->
            whereRaw("(form_cut_input.no_cut <= ".$dataSpreading->no_cut." or form_cut_input.no_cut > ".$dataSpreading->no_cut.")")->
            get();

        $dataPartDetail = PartDetail::selectRaw("
                part_detail.id,
                master_part.nama_part,
                master_part.bag,
                GROUP_CONCAT(DISTINCT COALESCE(master_secondary.tujuan, '-') SEPARATOR ' | ') tujuan,
                GROUP_CONCAT(COALESCE(master_secondary.proses, '-') SEPARATOR ' | ') proses,
                GROUP_CONCAT(DISTINCT COALESCE(master_secondary.proses, '-') ORDER BY part_detail_secondary.urutan SEPARATOR ' , ') proses_tujuan
            ")->
            leftJoin("master_part", "master_part.id", "=", "part_detail.master_part_id")->
            leftJoin("part", "part.id", "part_detail.part_id")->
            leftJoin("part_form", "part_form.part_id", "part.id")->
            leftJoin("form_cut_input", "form_cut_input.id", "part_form.form_id")->
            leftJoin("part_detail_secondary", "part_detail_secondary.part_detail_id", "=", "part_detail.id")->
            leftJoin("master_secondary", "master_secondary.id", "=", "part_detail_secondary.master_secondary_id")->
            where("form_cut_input.id", $formCutId)->
            groupBy("master_part.id")->
            get();

        $dataRatio = MarkerDetail::selectRaw("
                marker_input_detail.id marker_detail_id,
                marker_input_detail.so_det_id,
                COALESCE(master_sb_ws.size, marker_input_detail.size) size,
                COALESCE((CASE WHEN master_sb_ws.dest IS NOT NULL AND master_sb_ws.dest != '-' THEN CONCAT(marker_input_detail.size, ' - ', master_sb_ws.dest) ELSE master_sb_ws.size END), marker_input_detail.size) size_dest,
                marker_input_detail.ratio
            ")->
            leftJoin("master_sb_ws", "master_sb_ws.id_so_det", "=", "marker_input_detail.so_det_id")->
            leftJoin("marker_input", "marker_input_detail.marker_id", "=", "marker_input.id")->
            leftJoin("form_cut_input", "form_cut_input.id_marker", "=", "marker_input.kode")->
            leftJoin("part_form", "part_form.form_id", "=", "form_cut_input.id")->
            leftJoin("part", "part.id", "=", "part_form.part_id")->
            leftJoin("part_detail", "part_detail.part_id", "=", "part.id")->
            where("marker_input.id", $dataSpreading->marker_id)->
            // where("marker_input_detail.ratio", ">", "0")->
            orderBy("marker_input_detail.id", "asc")->
            groupBy("marker_input_detail.id")->
            get();

        $dataStocker = MarkerDetail::selectRaw("
                MAX(stocker_input.id_qr_stocker) id_qr_stocker,
                marker_input.color,
                marker_input_detail.so_det_id,
                COALESCE(stocker_input.ratio, marker_input_detail.ratio) ratio,
                MAX(form_cut_input.no_form) no_form,
                form_cut_input.no_cut,
                MAX(stocker_input.id) stocker_id,
                MAX(stocker_input.shade) shade,
                MAX(stocker_input.group_stocker) group_stocker,
                MAX(stocker_input.qty_ply) qty_ply,
                MIN(CAST(stocker_input.range_awal as UNSIGNED)) range_awal,
                MAX(CAST(stocker_input.range_akhir as UNSIGNED)) range_akhir,
                modify_size_qty.modified_qty,
                modify_size_qty.difference_qty
            ")->
            leftJoin("marker_input", "marker_input_detail.marker_id", "=", "marker_input.id")->
            leftJoin("form_cut_input", "form_cut_input.id_marker", "=", "marker_input.kode")->
            leftJoin("part_form", "part_form.form_id", "=", "form_cut_input.id")->
            leftJoin("master_sb_ws", "master_sb_ws.id_so_det", "=", "marker_input_detail.so_det_id")->
            leftJoin("stocker_input", function ($join) {
                $join->on("stocker_input.form_cut_id", "=", "form_cut_input.id");
                $join->on("stocker_input.so_det_id", "=", "marker_input_detail.so_det_id");
            })->
            leftJoin("modify_size_qty", function ($join) {
                $join->on("modify_size_qty.form_cut_id", "=", "form_cut_input.id");
                $join->on("modify_size_qty.so_det_id", "=", "marker_input_detail.so_det_id");
            })->
            where("marker_input.act_costing_ws", $dataSpreading->ws)->
            where("marker_input.color", $dataSpreading->color)->
            where("marker_input.panel", $dataSpreading->panel)->
            where("form_cut_input.no_cut", "<=", $dataSpreading->no_cut)->
            where("part_form.part_id", $dataSpreading->part_id)->
            // where("marker_input_detail.ratio", ">", "0")->
            groupBy("form_cut_input.no_form", "form_cut_input.no_cut", "marker_input_detail.so_det_id")->
            orderBy("form_cut_input.no_cut", "desc")->
            orderBy("form_cut_input.no_form", "desc")->
            get();

        $dataNumbering = MarkerDetail::selectRaw("
                marker_input.color,
                marker_input_detail.so_det_id,
                marker_input_detail.ratio,
                MAX(form_cut_input.no_form) no_form,
                form_cut_input.no_cut,
                MAX(number.numbering_id) numbering_id,
                MAX(number.no_cut_size) no_cut_size,
                MAX(number.range_akhir) range_akhir,
                modify_size_qty.difference_qty
            ")->
            leftJoin("marker_input", "marker_input_detail.marker_id", "=", "marker_input.id")->
            leftJoin("form_cut_input", "form_cut_input.id_marker", "=", "marker_input.kode")->
            leftJoin("part_form", "part_form.form_id", "=", "form_cut_input.id")->
            leftJoin(
                DB::raw(
                    "(
                        SELECT
                            stocker_numbering.form_cut_id,
                            stocker_numbering.so_det_id,
                            MAX( stocker_numbering.no_cut_size ) no_cut_size,
                            MAX( stocker_numbering.id ) numbering_id,
                            MAX( stocker_numbering.number ) range_akhir
                        FROM
                            form_cut_input
                            INNER JOIN marker_input ON form_cut_input.id_marker = marker_input.kode
                            INNER JOIN `stocker_numbering` ON form_cut_input.id = stocker_numbering.form_cut_id
                        WHERE
                            `marker_input`.`act_costing_ws` = '".$dataSpreading->ws."'
                            AND `marker_input`.`color` = '".$dataSpreading->color."'
                            AND `marker_input`.`panel` = '".$dataSpreading->panel."'
                            AND ( stocker_numbering.cancel IS NULL OR stocker_numbering.cancel != 'Y' )
                            AND `form_cut_input`.`no_cut` <= ".$dataSpreading->no_cut."
                        GROUP BY
                            stocker_numbering.form_cut_id,
                            stocker_numbering.so_det_id
                    ) number"
                ), function ($join) {
                    $join->on("number.form_cut_id", "=", "form_cut_input.id");
                    $join->on("number.so_det_id", "=", "marker_input_detail.so_det_id");
                }
            )->
            leftJoin("modify_size_qty", function ($join) {
                $join->on("modify_size_qty.form_cut_id", "=", "form_cut_input.id");
                $join->on("modify_size_qty.so_det_id", "=", "marker_input_detail.so_det_id");
            })->
            where("marker_input.act_costing_ws", $dataSpreading->ws)->
            where("marker_input.color", $dataSpreading->color)->
            where("marker_input.panel", $dataSpreading->panel)->
            where("form_cut_input.no_cut", "<=", $dataSpreading->no_cut)->
            where("part_form.part_id", $dataSpreading->part_id)->
            // where("marker_input_detail.ratio", ">", "0")->
            groupBy("form_cut_input.no_form", "form_cut_input.no_cut", "marker_input_detail.so_det_id")->
            orderBy("form_cut_input.no_cut", "desc")->
            orderBy("form_cut_input.no_form", "desc")->
            get();

        $modifySizeQty = ModifySizeQty::selectRaw("modify_size_qty.*, master_sb_ws.size, master_sb_ws.dest ")->leftJoin("master_sb_ws","master_sb_ws.id_so_det", "=", "modify_size_qty.so_det_id")->where("form_cut_id", $dataSpreading->form_cut_id)->where("difference_qty", "!=", 0)->get();

        $dataAdditional = DB::table("stocker_ws_additional")->where("form_cut_id", $dataSpreading->form_cut_id)->first();

        if ($dataAdditional) {
            $dataPartDetailAdditional = StockerAdditional::selectRaw("
                    part_detail.id,
                    master_part.nama_part,
                    master_part.bag,
                    COALESCE(master_secondary.tujuan, '-') tujuan,
                    COALESCE(master_secondary.proses, '-') proses
                ")->
                leftJoin("part", function($join) {
                    $join->on("stocker_ws_additional.act_costing_id", "=", "part.act_costing_id");
                    $join->on("stocker_ws_additional.panel", "=", "part.panel");
                })->
                leftJoin("part_detail", "part_detail.part_id", "part.id")->
                leftJoin("master_part", "master_part.id", "=", "part_detail.master_part_id")->
                leftJoin("master_secondary", "master_secondary.id", "=", "part_detail.master_secondary_id")->
                where("stocker_ws_additional.id", $dataAdditional->id)->
                groupBy("master_part.id")->
                get();

            $dataRatioAdditional = DB::table("stocker_ws_additional_detail")->selectRaw("
                    stocker_ws_additional_detail.id additional_detail_id,
                    stocker_ws_additional_detail.so_det_id,
                    master_sb_ws.color,
                    COALESCE(master_sb_ws.size, stocker_ws_additional_detail.size) size,
                    master_sb_ws.dest dest,
                    COALESCE((CASE WHEN master_sb_ws.dest IS NOT NULL AND master_sb_ws.dest != '-' THEN CONCAT(master_sb_ws.size, ' - ', master_sb_ws.dest) ELSE master_sb_ws.size END), stocker_ws_additional_detail.size) size_dest,
                    stocker_ws_additional_detail.ratio
                ")->
                leftJoin("master_sb_ws", "master_sb_ws.id_so_det", "=", "stocker_ws_additional_detail.so_det_id")->
                leftJoin("stocker_ws_additional", "stocker_ws_additional.id", "=", "stocker_ws_additional_detail.stocker_additional_id")->
                leftJoin("form_cut_input", "form_cut_input.id", "=", "stocker_ws_additional.form_cut_id")->
                where("stocker_ws_additional.id", $dataAdditional->id)->
                // where("marker_input_detail.ratio", ">", "0")->
                orderBy("stocker_ws_additional_detail.id", "asc")->
                groupBy("stocker_ws_additional_detail.id")->
                get();

            $dataStockerAdditional = DB::table("stocker_ws_additional_detail")->selectRaw("
                    MAX(stocker_input.id_qr_stocker) id_qr_stocker,
                    stocker_ws_additional.color,
                    stocker_ws_additional_detail.so_det_id,
                    CONCAT(master_sb_ws.color, master_sb_ws.size, master_sb_ws.dest) info,
                    COALESCE(stocker_input.ratio, stocker_ws_additional_detail.ratio) ratio,
                    MAX(form_cut_input.no_form) no_form,
                    form_cut_input.no_cut,
                    MAX(stocker_input.id) stocker_id,
                    MAX(stocker_input.shade) shade,
                    MAX(stocker_input.group_stocker) group_stocker,
                    MAX(stocker_input.qty_ply) qty_ply,
                    MIN(CAST(stocker_input.range_awal as UNSIGNED)) range_awal,
                    MAX(CAST(stocker_input.range_akhir as UNSIGNED)) range_akhir,
                    modify_size_qty.modified_qty,
                    modify_size_qty.difference_qty
                ")->
                leftJoin("stocker_ws_additional", "stocker_ws_additional.id", "=", "stocker_ws_additional_detail.stocker_additional_id")->
                leftJoin("form_cut_input", "form_cut_input.id", "=", "stocker_ws_additional.form_cut_id")->
                leftJoin("part_form", "part_form.form_id", "=", "form_cut_input.id")->
                leftJoin("master_sb_ws", "master_sb_ws.id_so_det", "=", "stocker_ws_additional_detail.so_det_id")->
                leftJoin("stocker_input", function ($join) {
                    $join->on("stocker_input.form_cut_id", "=", "form_cut_input.id");
                    $join->on("stocker_input.so_det_id", "=", "stocker_ws_additional_detail.so_det_id");
                })->
                leftJoin("modify_size_qty", function ($join) {
                    $join->on("modify_size_qty.form_cut_id", "=", "form_cut_input.id");
                    $join->on("modify_size_qty.so_det_id", "=", "stocker_ws_additional_detail.so_det_id");
                })->
                where("stocker_ws_additional.act_costing_ws", $dataAdditional->act_costing_ws)->
                where("stocker_ws_additional.color", $dataAdditional->color)->
                where("stocker_ws_additional.panel", $dataAdditional->panel)->
                where("form_cut_input.no_cut", "<=", $dataSpreading->no_cut)->
                where("part_form.part_id", $dataSpreading->part_id)->
                // where("marker_input_detail.ratio", ">", "0")->
                groupBy("form_cut_input.no_form", "form_cut_input.no_cut", "stocker_ws_additional_detail.so_det_id")->
                orderBy("form_cut_input.no_cut", "desc")->
                orderBy("form_cut_input.no_form", "desc")->
                get();
        } else {
            $dataPartDetailAdditional = null;
            $dataRatioAdditional = null;
            $dataStockerAdditional = null;
        }

        return ["dataSpreading" => $dataSpreading, "dataPartForm" => $dataPartForm, "dataPartDetail" => $dataPartDetail, "dataRatio" => $dataRatio, "dataStocker" => $dataStocker, "dataNumbering" => $dataNumbering, "modifySizeQty" => $modifySizeQty, "dataAdditional" => $dataAdditional, "dataPartDetailAdditional" => $dataPartDetailAdditional, "dataRatioAdditional" => $dataRatioAdditional, "dataStockerAdditional" => $dataStockerAdditional];
    }

    public function reorderStockerNumbering($partId, $color = null)
    {
        ini_set('max_execution_time', 360000);

        $colorFormCutFilter = $color ? " and UPPER(TRIM(marker_input.color)) = '".strtoupper(trim($color))."'" : null;
        $colorFormPieceFilter = $color ? " and UPPER(TRIM(form_cut_piece.color)) = '".strtoupper(trim($color))."'" : null;

        if ($partId == 3383 || $partId == 3401) {
            \Log::info("Reorder Stocker Numbering interrupted for partId 3383 and 3401 due to manual modification.");

            return "data was manually modified";
        }

        // Check Closing
        // $dataCheckClosing = DB::table("form_cut_input")->selectRaw("form_cut_input.*")
        //     ->leftJoin("part_form", "part_form.form_id", "=", "form_cut_input.id")
        //     ->where("part_form.part_id", $partId)
        //     ->groupBy("form_cut_input.id")
        //     ->get();

        // foreach($dataCheckClosing as $data){
        //     if (checkClosingDate($data->waktu_selesai)) {
        //         \Log::info("Reorder Stocker Numbering interrupted due to Closed Period.");

        //         return array(
        //             "status" => 400,
        //             "message" => "Data tidak dapat disimpan karena periode sudah ditutup.",
        //             "additional" => "Closing"
        //         );
        //     }
        // }

        $formCutInputs = collect(DB::select("
            SELECT
                UPPER(TRIM(marker_input.color)) color,
                form_cut_input.id AS id_form,
                form_cut_input.no_cut,
                form_cut_input.no_form AS no_form,
                form_cut_input.waktu_selesai,
                'GENERAL' AS type,
                marker_input.act_costing_ws
            FROM
                `form_cut_input`
                LEFT JOIN `part_form` ON `part_form`.`form_id` = `form_cut_input`.`id`
                LEFT JOIN `part` ON `part`.`id` = `part_form`.`part_id`
                LEFT JOIN `part_detail` ON `part_detail`.`part_id` = `part`.`id`
                LEFT JOIN `master_part` ON `master_part`.`id` = `part_detail`.`master_part_id`
                LEFT JOIN `marker_input` ON `marker_input`.`kode` = `form_cut_input`.`id_marker`
                LEFT JOIN `marker_input_detail` ON `marker_input_detail`.`marker_id` = `marker_input`.`id`
                LEFT JOIN `master_size_new` ON `master_size_new`.`size` = `marker_input_detail`.`size`
                LEFT JOIN `users` ON `users`.`id` = `form_cut_input`.`no_meja`
            WHERE
                part_form.id IS NOT NULL
                AND `part`.`id` = ".$partId."
                ".$colorFormCutFilter."
                AND form_cut_input.tgl_form_cut >= DATE ( NOW()- INTERVAL 2 YEAR )
            GROUP BY
                `form_cut_input`.`id`

            UNION

            SELECT
                UPPER(TRIM(form_cut_piece.color)) color,
                form_cut_piece.id AS id_form,
                form_cut_piece.no_cut,
                form_cut_piece.no_form AS no_form,
                form_cut_piece.waktu_selesai as waktu_selesai,
                'PIECE' AS type,
                form_cut_piece.act_costing_ws
            FROM
                `form_cut_piece`
                LEFT JOIN `part_form` ON `part_form`.`form_pcs_id` = `form_cut_piece`.`id`
                LEFT JOIN `part` ON `part`.`id` = `part_form`.`part_id`
                LEFT JOIN `part_detail` ON `part_detail`.`part_id` = `part`.`id`
                LEFT JOIN `master_part` ON `master_part`.`id` = `part_detail`.`master_part_id`
                LEFT JOIN `form_cut_piece_detail` ON `form_cut_piece_detail`.`form_id` = `form_cut_piece`.`id`
                LEFT JOIN `form_cut_piece_detail_size` ON `form_cut_piece_detail_size`.`form_detail_id` = `form_cut_piece_detail`.`id`
                LEFT JOIN `master_size_new` ON `master_size_new`.`size` = `form_cut_piece_detail_size`.`size`
            WHERE
                part_form.id IS NOT NULL
                AND `part`.`id` = ".$partId."
                ".$colorFormPieceFilter."
                AND form_cut_piece.tanggal >= DATE ( NOW()- INTERVAL 2 YEAR )
            GROUP BY
                `form_cut_piece`.`id`
            ORDER BY
                `color` ASC,
                waktu_selesai ASC,
                CAST(no_cut AS UNSIGNED) ASC
        "));

        $partSplit = DB::table("part_split")->where("part_id", $partId)->get();

        $rangeAwal = 0;
        $sizeRangeAkhir = collect();
        $sizeRangeAwal = [];
        $sizeRangeStep = [];

        $rangeAwalAdd = 0;
        $sizeRangeAkhirAdd = collect();

        $currentColor = "";
        $currentNumber = 0;

        // Loop over all forms
        foreach ($formCutInputs as $formCut) {
            // Part Split
            $currentPartSplit = $partSplit->where("form_id", $formCut->id_form)->first();

            // Reset cumulative data on split
            if ($currentPartSplit) {
                $rangeAwal = 0;
                $sizeRangeAkhir = collect();
                $sizeRangeAwal = [];
                $sizeRangeStep = [];

                $rangeAwalAdd = 0;
                $sizeRangeAkhirAdd = collect();

                $currentColor = $formCut->color;
                $currentNumber = 0;
            } else {
                // Reset cumulative data on color switch
                if ($formCut->color != $currentColor) {
                    $rangeAwal = 0;
                    $sizeRangeAkhir = collect();
                    $sizeRangeAwal = [];
                    $sizeRangeStep = [];

                    $rangeAwalAdd = 0;
                    $sizeRangeAkhirAdd = collect();

                    $currentColor = $formCut->color;
                    $currentNumber = 0;
                }
            }

            // Type Checking
            if ($formCut->type == "PIECE") {
                // Piece Form
                $currentNumber++;
                FormCutPiece::where("id", $formCut->id_form)->update([
                    "no_cut" => $currentNumber
                ]);

                $stockerForm = Stocker::where("act_costing_ws", $formCut->act_costing_ws)->where("color", $formCut->color)->whereRaw("stocker_input.id_qr_stocker IS NOT NULL")->where("form_piece_id", $formCut->id_form)->whereNotNull("stocker_input.id_qr_stocker")->whereNull("stocker_input.stocker_reject")->orderBy("group_stocker", "desc")->orderBy("size", "asc")->orderBy("so_det_id", "asc")->orderBy("ratio", "asc")->orderBy("part_detail_id", "asc")->get();

                $currentStockerPart = $stockerForm->first() ? $stockerForm->first()->part_detail_id : "";
                $currentStockerSize = "";

                foreach ($stockerForm as $key => $stocker) {
                    $lembarGelaran = FormCutPieceDetailSize::selectRaw("form_cut_piece_detail_size.*")->leftJoin("form_cut_piece_detail", "form_cut_piece_detail.id", "=", "form_cut_piece_detail_size.form_detail_id")->where("form_id", $formCut->id_form)->where("so_det_id", $stocker->so_det_id)->sum("form_cut_piece_detail_size.qty");

                    $separate = StockerSeparateDetail::selectRaw("stocker_separate_detail.*")->leftJoin("stocker_separate", "stocker_separate.id", "=", "stocker_separate_detail.separate_id")->where("form_piece_id", $formCut->id_form)->where("so_det_id", $stocker->so_det_id)->where("group_stocker", $stocker->group_stocker)->where("group_roll", $stocker->shade)->where("urutan", $stocker->ratio)->first();

                    if ($separate) {
                        $lembarGelaran = $separate->qty;
                        $stocker->qty_ply_mod = null;
                    }

                    // Range per size + part (sama dengan form regular)
                    $rangeKey = $stocker->so_det_id."-".$stocker->part_detail_id;
                    $rangeStep = $formCut->id_form."-".$stocker->group_stocker."-".$stocker->ratio;

                    if (isset($sizeRangeAkhir[$rangeKey]) && ($sizeRangeStep[$rangeKey] ?? null) != $rangeStep) {
                        $rangeAwal = $sizeRangeAkhir[$rangeKey] + 1;
                        $sizeRangeAkhir[$rangeKey] = ($sizeRangeAkhir[$rangeKey] + $lembarGelaran);
                    } else if (!isset($sizeRangeAkhir[$rangeKey])) {
                        $rangeAwal =  1;
                        $sizeRangeAkhir->put($rangeKey, $lembarGelaran);
                    } else {
                        $rangeAwal = $sizeRangeAwal[$rangeKey];
                    }

                    $sizeRangeAwal[$rangeKey] = $rangeAwal;
                    $sizeRangeStep[$rangeKey] = $rangeStep;

                    // $stocker->so_det_id && (($sizeRangeAkhir[$stocker->so_det_id] - ($rangeAwal-1)) != $stocker->qty_ply || $stocker->qty_ply < 1) ? ($stocker->qty_ply_mod = ($sizeRangeAkhir[$stocker->so_det_id] - ($rangeAwal-1))) : $stocker->qty_ply_mod = $stocker->qty_ply_mod;
                    $stocker->qty_ply_mod = $stocker->qty_ply_mod;
                    $stocker->range_awal = $rangeAwal;
                    $stocker->range_akhir = isset($sizeRangeAkhir[$rangeKey]) ? $sizeRangeAkhir[$rangeKey] : $rangeAwal + $lembarGelaran;
                    $stocker->save();

                    if ($stocker->qty_ply < 1 && $stocker->qty_ply_mod < 1) {
                        $stocker->cancel = "y";
                        $stocker->save();
                    }
                }
            } else {
                // Regular Form
                $modifySizeQty = ModifySizeQty::selectRaw("modify_size_qty.*, master_sb_ws.size, master_sb_ws.dest ")->leftJoin("master_sb_ws","master_sb_ws.id_so_det", "=", "modify_size_qty.so_det_id")->where("form_cut_id", $formCut->id_form)->get();

                // Adjust form data
                $currentNumber++;
                FormCutInput::where("id", $formCut->id_form)->update([
                    "no_cut" => $currentNumber
                ]);

                // Adjust form cut detail data
                $formCutInputDetails = FormCutInputDetail::where("form_cut_id", $formCut->id_form)->where("no_form_cut_input", $formCut->no_form)->orderBy("created_at", "asc")->orderBy("updated_at", "asc")->get();

                $currentGroup = "";
                $currentGroupNumber = 0;
                foreach ($formCutInputDetails as $formCutInputDetail) {
                    if ($currentGroup != $formCutInputDetail->group_roll) {
                        $currentGroup = $formCutInputDetail->group_roll;
                        $currentGroupNumber += 1;
                    }

                    $formCutInputDetail->group_stocker = $currentGroupNumber;
                    $formCutInputDetail->save();
                }

                // Adjust stocker data
                $stockerForm = Stocker::withoutGlobalScopes()->where("act_costing_ws", $formCut->act_costing_ws)->where("color", $formCut->color)->where("form_cut_id", $formCut->id_form)->whereRaw("(notes IS NULL OR (notes NOT LIKE '%ADDITIONAL%' AND notes NOT LIKE '%CANCEL%'))")->whereNotNull("stocker_input.id_qr_stocker")->whereNull("stocker_input.stocker_reject")->orderBy("group_stocker", "desc")->orderBy("size", "asc")->orderBy("so_det_id", "asc")->orderBy("ratio", "asc")->orderBy("part_detail_id", "asc")->get();

                $currentStockerPart = $stockerForm->first() ? $stockerForm->first()->part_detail_id : "";
                $currentStockerSize = "";
                $currentStockerGroup = "initial";
                $currentStockerRatio = 0;

                $currentModifySizeQty = $modifySizeQty->filter(function ($item) {
                    return !is_null($item->group_stocker);
                })->count();

                $incompleteModSizeQty = [];

                // Marker Detail & Ratio Output Data
                $dataMarkerDetail = MarkerDetail::selectRaw("
                        marker_input_detail.id marker_detail_id,
                        marker_input_detail.so_det_id,
                        marker_input_detail.ratio
                    ")->
                    leftJoin("marker_input", "marker_input.id", "=", "marker_input_detail.marker_id")->
                    leftJoin("form_cut_input", "form_cut_input.id_marker", "=", "marker_input.kode")->
                    where("form_cut_input.id", $formCut->id_form)->
                    groupBy("marker_input_detail.id")->
                    get();

                $dataRatioOutput = FormCutInputDetailOutput::selectRaw("
                        form_cut_input_detail_output.marker_input_detail_id marker_detail_id,
                        form_cut_input_detail_output.group_roll,
                        form_cut_input_detail_output.part_detail_id,
                        form_cut_input_detail_output.qty_output_aktual
                    ")->
                    where("form_cut_input_detail_output.form_cut_input_id", $formCut->id_form)->
                    get();

                $ratioOutputList = [];
                $ratioOutputAllocation = [];

                foreach ($stockerForm as $key => $stocker) {
                    // Qty Ply
                    $lembarGelaran = 1;
                    if ($stocker->group_stocker) {
                        $lembarGelaran = FormCutInputDetail::where("form_cut_id", $formCut->id_form)->where("no_form_cut_input", $formCut->no_form)->where('group_stocker', $stocker->group_stocker)->sum('lembar_gelaran');
                    } else {
                        $lembarGelaran = FormCutInputDetail::where("form_cut_id", $formCut->id_form)->where("no_form_cut_input", $formCut->no_form)->where('group_roll', $stocker->shade)->sum('lembar_gelaran');
                    }

                    // Get Marker Detail of current stocker size
                    $markerInputDetail = $dataMarkerDetail->where("so_det_id", $stocker->so_det_id)->first();

                    // Ratio Output Qty
                    $currentOutputQty = 0;
                    if ($markerInputDetail) {
                        $currentGroupRoll = $stocker->shade;
                        $currentGroupStocker = $stocker->group_stocker;
                        $partDetailId = $stocker->part_detail_id;
                        $currentTotal = $lembarGelaran;
                        $markerDetailId = $markerInputDetail->marker_detail_id;

                        // Allocate output qty once for every group stocker - size - part
                        $outputKey = $currentGroupStocker."-".$currentGroupRoll."-".$markerDetailId."-".$partDetailId;

                        if (isset($ratioOutputAllocation[$outputKey])) {
                            $currentOutputQty = $ratioOutputAllocation[$outputKey];
                        } else {
                            // Get Ratio Output List Array
                            $checkRatioOutputList = array_filter($ratioOutputList, function ($ratioOutput) use ($currentGroupRoll, $markerDetailId, $partDetailId) { return $ratioOutput['currentGroupRoll'] == $currentGroupRoll && $ratioOutput['currentMarkerDetailId'] == $markerDetailId && $ratioOutput['currentPartDetailId'] == $partDetailId; });

                            // When Ratio Output List Exist
                            if (count($checkRatioOutputList) > 0) {
                                $outputIndex = array_key_first($checkRatioOutputList);

                                // When Found Ratio Output Qty is greater than current qty
                                if ($ratioOutputList[$outputIndex]['qty'] > (intval($markerInputDetail->ratio) * intval($currentTotal))) {
                                    $currentOutputQty = intval($markerInputDetail->ratio) * intval($currentTotal);
                                    $ratioOutputList[$outputIndex]['qty'] = intval($ratioOutputList[$outputIndex]['qty']) - $currentOutputQty;
                                }
                                // When less
                                else {
                                    $currentOutputQty = $ratioOutputList[$outputIndex]['qty'];
                                    $ratioOutputList[$outputIndex]['qty'] = 0;
                                }

                                // Next Group Stocker
                                $checkNextGroupStocker = $formCutInputDetails->where('status', '!=', 'not complete')->where('group_roll', $currentGroupRoll)->where('group_stocker', '<', $currentGroupStocker)->first();
                                if (!$checkNextGroupStocker) {
                                    $currentOutputQty += $ratioOutputList[$outputIndex]['qty'];
                                    $ratioOutputList[$outputIndex]['qty'] = 0;
                                }
                            }
                            // When Ratio Output List not Exist
                            else {

                                // Get Ratio Output Data
                                // Output per part detail, fallback ke output tanpa part (form lama / belum terhubung ke part)
                                $currentOutput = $dataRatioOutput ? $dataRatioOutput->where("marker_detail_id", $markerDetailId)->where("group_roll", $currentGroupRoll)->whereIn("part_detail_id", [$partDetailId, null])->sortByDesc("part_detail_id")->first() : null;

                                if ($currentOutput) {
                                    $currentOutputStock = $currentOutput['qty_output_aktual'];
                                    // When Found Ratio Output Qty is greater than current qty
                                    if ($currentOutput['qty_output_aktual'] > (intval($markerInputDetail->ratio) * intval($currentTotal))) {
                                        $currentOutputQty = intval($markerInputDetail->ratio) * intval($currentTotal);
                                        $currentOutputStock = $currentOutputStock - $currentOutputQty;
                                    }
                                    // When less
                                    else {
                                        $currentOutputQty = $currentOutputStock;
                                        $currentOutputStock = 0;
                                    }

                                    // Next Group Stocker
                                    $checkNextGroupStocker = $formCutInputDetails->where('status', '!=', 'not complete')->where('group_roll', $currentGroupRoll)->where('group_stocker', '<', $currentGroupStocker)->first();
                                    if (!$checkNextGroupStocker) {
                                        $currentOutputQty += $currentOutputStock;
                                        $currentOutputStock = 0;
                                    }

                                    array_push($ratioOutputList, [
                                        "currentGroupRoll" => $currentGroupRoll,
                                        "currentMarkerDetailId" => $currentOutput["marker_detail_id"],
                                        "currentPartDetailId" => $partDetailId,
                                        "qty" => $currentOutputStock
                                    ]);
                                }
                            }

                            $ratioOutputAllocation[$outputKey] = $currentOutputQty;
                        }

                        // Adjust last ratio qty ply with the actual output qty
                        if ($currentOutputQty > 0 && intval($markerInputDetail->ratio) > 0 && $stocker->ratio == intval($markerInputDetail->ratio)) {
                            $lembarGelaran = $lembarGelaran + ($currentOutputQty - (intval($markerInputDetail->ratio) * intval($lembarGelaran)));
                        }
                    }

                    // Range dihitung per size + part : qty output tiap part bisa berbeda (switching per part)
                    $rangeKey = $stocker->so_det_id."-".$stocker->part_detail_id;
                    $rangeStep = $formCut->id_form."-".$stocker->group_stocker."-".$stocker->ratio;

                    // Modify Size Qty Check
                    if ($stockerForm->filter(function ($item) use ($stocker) { return $item->size == $stocker->size; })->max("ratio") == $stocker->ratio) {

                        $modifyThis = null;
                        if ($currentModifySizeQty > 0) {
                            $modifyThis = $modifySizeQty->where("group_stocker", $stocker->group_stocker)->where("so_det_id", $stocker->so_det_id)->first();
                        } else {
                            if ($stockerForm->min("group_stocker") == $stocker->group_stocker) {
                                $modifyThis = $modifySizeQty->where("so_det_id", $stocker->so_det_id)->first();
                            }
                        }

                        if ($modifyThis) {
                            $lembarGelaran = ($stocker->qty_ply < 1 ? 0 : $lembarGelaran) + $modifyThis->difference_qty;
                            if ($lembarGelaran < 0) {
                                array_push($incompleteModSizeQty, [
                                    "form_cut_id"    => $stocker->form_cut_id,
                                    "so_det_id"      => $stocker->so_det_id,
                                    'part_detail_id' => $stocker->part_detail_id,
                                    'shade'          => $stocker->shade,
                                    "group_stocker"  => $stocker->group_stocker,
                                    "ratio"          => $stocker->ratio+1,
                                    "qty"            => $lembarGelaran,
                                ]);
                            }
                        }
                    }

                    // Stocker Separate Ratio Check
                    $separate = StockerSeparateDetail::selectRaw("stocker_separate_detail.*")->leftJoin("stocker_separate", "stocker_separate.id", "=", "stocker_separate_detail.separate_id")->where("form_cut_id", $formCut->id_form)->where("so_det_id", $stocker->so_det_id)->where("group_stocker", $stocker->group_stocker)->where("group_roll", $stocker->shade)->where("urutan", $stocker->ratio)->first();

                    if ($separate) {
                        $lembarGelaran = $separate->qty;
                        $stocker->qty_ply_mod = null;
                    }

                    if (isset($sizeRangeAkhir[$rangeKey]) && ($sizeRangeStep[$rangeKey] ?? null) != $rangeStep) {
                        $rangeAwal = $sizeRangeAkhir[$rangeKey] + 1;
                        $sizeRangeAkhir[$rangeKey] = ($sizeRangeAkhir[$rangeKey] + $lembarGelaran);
                    } else if (!isset($sizeRangeAkhir[$rangeKey])) {
                        $rangeAwal =  1;
                        $sizeRangeAkhir->put($rangeKey, $lembarGelaran);
                    } else {
                        $rangeAwal = $sizeRangeAwal[$rangeKey];
                    }

                    $sizeRangeAwal[$rangeKey] = $rangeAwal;
                    $sizeRangeStep[$rangeKey] = $rangeStep;

                    // don't change qty ply mod
                    // $stocker->so_det_id && (isset($sizeRangeAkhir[$stocker->so_det_id]) && ($sizeRangeAkhir[$stocker->so_det_id] - ($rangeAwal-1)) != $stocker->qty_ply || $stocker->qty_ply < 1) ? ($stocker->qty_ply_mod = ($sizeRangeAkhir[$stocker->so_det_id] - ($rangeAwal-1))) : $stocker->qty_ply_mod = $stocker->qty_ply_mod;
                    $stocker->qty_ply_mod = $stocker->qty_ply_mod;

                    // Stocker Range
                    $stocker->range_awal = $rangeAwal;
                    $stocker->range_akhir = isset($sizeRangeAkhir[$rangeKey]) ? $sizeRangeAkhir[$rangeKey] : $rangeAwal + $lembarGelaran;

                    $stocker->save();

                    $checkFormRatio = $stocker->formCut && $stocker->formCut->marker && $stocker->formCut->markerDetails ? $stocker->formCut->marker->markerDetails()->where("so_det_id", $stocker->so_det_id)->orderBy("ratio", "desc")->first() : null;
                    $checkFormPart = $stocker->partDetail->part;
                    $formPartWs = $checkFormPart ? ($checkFormPart->act_costing_ws ?? null) : null;
                    $maxFormRatio = $checkFormRatio ? ($checkFormRatio->ratio ?? null) : null;

                    if (
                        // Qty minimal : 0
                        (($stocker->qty_ply_mod ?? $stocker->qty_ply) < 1)
                        // Part not match
                        || ($formPartWs && $formPartWs != $stocker->act_costing_ws)
                        // Ratio  exceed
                        || ($maxFormRatio && $stocker->ratio > $maxFormRatio && !isset($separate))
                        // Range
                        || ($stocker->range_awal > $stocker->range_akhir)
                    ) {
                        $stocker->cancel = "Y";
                        $stocker->save();
                    } else {
                        $stocker->cancel = "N";
                        $stocker->save();
                    }

                    \Log::info([$stocker, $rangeAwal, isset($sizeRangeAkhir[$rangeKey]) ? $sizeRangeAkhir[$rangeKey] : $rangeAwal + $lembarGelaran]);
                }

                $emptyArr = [];
                $this->modifyIncompleteModSizeQty($incompleteModSizeQty, $emptyArr);

                // Stocker Additional
                $stockerFormAdd = Stocker::selectRaw("stocker_input.*, master_sb_ws.dest")->leftJoin("master_sb_ws", "master_sb_ws.id_so_det", "=", "stocker_input.so_det_id")->where("form_cut_id", $formCut->id_form)->whereRaw("notes LIKE '%ADDITIONAL%' AND notes NOT LIKE '%CANCEL%'")->whereNotNull("stocker_input.id_qr_stocker")->whereNull("stocker_input.stocker_reject")->orderBy("group_stocker", "desc")->orderBy("size", "asc")->orderBy("so_det_id", "asc")->orderBy("ratio", "asc")->orderBy("part_detail_id", "asc")->get();

                $currentStockerPartAdd = $stockerFormAdd->first() ? $stockerFormAdd->first()->part_detail_id : "";
                $currentStockerSizeAdd = "";
                $currentStockerGroupAdd = "initial";
                $currentStockerRatioAdd = 0;

                $currentModifySizeQty = $modifySizeQty->filter(function ($item) {
                    return !is_null($item->group_stocker);
                })->count();

                foreach ($stockerFormAdd as $key => $stocker) {
                    $lembarGelaran = 1;
                    if ($stocker->group_stocker) {
                        $lembarGelaran = FormCutInputDetail::where("form_cut_id", $formCut->id_form)->where("no_form_cut_input", $formCut->no_form)->where('group_stocker', $stocker->group_stocker)->sum('lembar_gelaran');
                    } else {
                        $lembarGelaran = FormCutInputDetail::where("form_cut_id", $formCut->id_form)->where("no_form_cut_input", $formCut->no_form)->where('group_roll', $stocker->shade)->sum('lembar_gelaran');
                    }

                    if ($currentStockerPartAdd == $stocker->part_detail_id) {
                        // Modify Size Qty Check
                        if ($stockerFormAdd->filter(function ($item) use ($stocker) { return $item->size == $stocker->size; })->max("ratio") == $stocker->ratio) {

                            $modifyThis = null;
                            if ($currentModifySizeQty > 0) {
                                $modifyThis = $modifySizeQty->where("group_stocker", $stocker->group_stocker)->where("size", $stocker->size)->where("dest", $stocker->dest)->first();
                            } else {
                                if ($stockerFormAdd->min("group_stocker") == $stocker->group_stocker) {
                                    $modifyThis = $modifySizeQty->where("size", $stocker->size)->where("dest", $stocker->dest)->first();
                                }
                            }

                            if ($modifyThis) {
                                $lembarGelaran = ($stocker->qty_ply < 1 ? 0 : $lembarGelaran) + $modifyThis->difference_qty;
                            }
                        }

                        // Separate Check (Similar Size with Different ID for Additional)
                        $separate = StockerSeparateDetail::selectRaw("stocker_separate_detail.*")->leftJoin("stocker_separate", "stocker_separate.id", "=", "stocker_separate_detail.separate_id")->leftJoin("master_sb_ws", "master_sb_ws.id_so_det", "=", "stocker_separate.so_det_id")->where("form_cut_id", $formCut->id_form)->where("master_sb_ws.size", $stocker->size)->where("group_stocker", $stocker->group_stocker)->where("group_roll", $stocker->shade)->where("urutan", $stocker->ratio)->first();
                        if ($separate) {
                            $lembarGelaran = $separate->qty;
                            $stocker->qty_ply_mod = null;
                        }

                        // Set Size Range Akhir
                        if (isset($sizeRangeAkhirAdd[$stocker->so_det_id]) && ($currentStockerSizeAdd != $stocker->so_det_id || $currentStockerGroupAdd != $stocker->group_stocker || $currentStockerRatioAdd != $stocker->ratio)) {
                            $rangeAwalAdd = $sizeRangeAkhirAdd[$stocker->so_det_id] + 1;
                            $sizeRangeAkhirAdd[$stocker->so_det_id] = ($sizeRangeAkhirAdd[$stocker->so_det_id] + $lembarGelaran);

                            $currentStockerSizeAdd = $stocker->so_det_id;
                            $currentStockerGroupAdd = $stocker->group_stocker;
                            $currentStockerRatioAdd = $stocker->ratio;
                        } else if (!isset($sizeRangeAkhirAdd[$stocker->so_det_id])) {
                            $rangeAwalAdd =  1;
                            $sizeRangeAkhirAdd->put($stocker->so_det_id, $lembarGelaran);
                        }
                    }

                    // don't change qty ply mod
                    // $stocker->so_det_id && (($sizeRangeAkhirAdd[$stocker->so_det_id] - ($rangeAwalAdd-1)) != $stocker->qty_ply || $stocker->qty_ply < 1) ? ($stocker->qty_ply_mod = ($sizeRangeAkhirAdd[$stocker->so_det_id] - ($rangeAwalAdd-1))) : $stocker->qty_ply_mod = $stocker->qty_ply_mod;
                    $stocker->qty_ply_mod = $stocker->qty_ply_mod;

                    // Stocker Range
                    $stocker->range_awal = $rangeAwalAdd;
                    $stocker->range_akhir = isset($sizeRangeAkhirAdd[$stocker->so_det_id]) ? $sizeRangeAkhirAdd[$stocker->so_det_id] : $rangeAwalAdd + $lembarGelaran;
                    $stocker->save();

                    $checkFormRatio = $stocker->formCut && $stocker->formCut->marker && $stocker->formCut->markerDetails ? $stocker->formCut->marker->markerDetails()->where("so_det_id", $stocker->so_det_id)->orderBy("ratio", "desc")->first() : null;
                    $checkFormPart = $stocker->partDetail->part;
                    $formPartWs = $checkFormPart ? ($checkFormPart->act_costing_ws ?? null) : null;
                    $maxFormRatio = $checkFormRatio ? ($checkFormRatio->ratio ?? null) : null;

                    if (
                        // Qty minimal : 0
                        (($stocker->qty_ply_mod ?? $stocker->qty_ply) < 1)
                        // Part not match
                        || ($formPartWs && $formPartWs != $stocker->act_costing_ws)
                        // Ratio  exceed
                        || ($maxFormRatio && $stocker->ratio > $maxFormRatio && !isset($separate))
                        // Range
                        || ($stocker->range_awal > $stocker->range_akhir)
                    ) {
                        $stocker->cancel = "Y";
                        $stocker->save();
                    } else {
                        $stocker->cancel = "N";
                        $stocker->save();
                    }

                    \Log::info([$stocker, $rangeAwalAdd, isset($sizeRangeAkhirAdd[$stocker->so_det_id]) ? $sizeRangeAkhirAdd[$stocker->so_det_id] : $rangeAwalAdd + $lembarGelaran]);
                }

                // Adjust numbering data
                $numbers = StockerDetail::selectRaw("
                        form_cut_id,
                        act_costing_ws,
                        color,
                        panel,
                        so_det_id,
                        size,
                        no_cut_size,
                        MAX(number) number
                    ")->
                    where("form_cut_id", $formCut->id_form)->
                    whereRaw("(cancel is null OR cancel = 'N')")->
                    groupBy("form_cut_id", "size")->
                    get();

                // Numbering Data
                foreach ($numbers as $number) {
                    if (isset($sizeRangeAkhir[$number->so_det_id])) {
                        if ($number->number > $sizeRangeAkhir[$number->so_det_id]) {
                            StockerDetail::where("form_cut_id", $number->form_cut_id)->
                                where("so_det_id", $number->so_det_id)->
                                where("number", ">", $sizeRangeAkhir[$number->so_det_id])->
                                update([
                                    "cancel" => "Y"
                                ]);
                        } else {
                            StockerDetail::where("form_cut_id", $number->form_cut_id)->
                                where("so_det_id", $number->so_det_id)->
                                where("number", "<=", $sizeRangeAkhir[$number->so_det_id])->
                                where("cancel", "Y")->
                                update([
                                    "cancel" => "N"
                                ]);
                        }

                        if ($number->number < $sizeRangeAkhir[$number->so_det_id]) {
                            $stockerDetailCount = StockerDetail::select("kode")->orderBy("id", "desc")->first() ? str_replace("WIP-", "", StockerDetail::select("kode")->orderBy("id", "desc")->first()->kode) + 1 : 1;
                            $noCutSize = substr($number->no_cut_size, 0, strlen($number->size)+2);

                            $no = 0;
                            for ($i = $number->number; $i < $sizeRangeAkhir[$number->so_det_id]; $i++) {
                                StockerDetail::create([
                                    "kode" => "WIP-".($stockerDetailCount+$no),
                                    "form_cut_id" => $number->form_cut_id,
                                    "act_costing_ws" => $number->act_costing_ws,
                                    "color" => $number->color,
                                    "panel" => $number->panel,
                                    "so_det_id" => $number->so_det_id,
                                    "size" => $number->size,
                                    "no_cut_size" => $noCutSize. sprintf('%04s', ($i+1)),
                                    "number" => $i+1
                                ]);

                                $no++;
                            }
                        }
                    }
                }
            }

            \Log::channel("reorderStockerNumbering")->info("row ".$formCut->no_form." & ".$formCut->no_cut);
        }

        return $sizeRangeAkhir;
    }

    public function printYearSequence($year, $yearSequence, $rangeAwal, $rangeAkhir) {
        $yearSequence = YearSequence::selectRaw("(CASE WHEN COALESCE(master_sb_ws.reff_no, '-') != '-' THEN master_sb_ws.reff_no ELSE master_sb_ws.styleno END) style, UPPER(TRIM(master_sb_ws.color)) color, master_sb_ws.size, id_year_sequence, year, year_sequence, year_sequence_number")->
            leftJoin("master_sb_ws", "master_sb_ws.id_so_det", "=", "year_sequence.so_det_id")->
            where("year", $year)->
            where("year_sequence", $yearSequence)->
            where("year_sequence_number", ">=", $rangeAwal)->
            where("year_sequence_number", "<=", $rangeAkhir)->
            orderBy("year_sequence", "asc")->
            orderBy("year_sequence_number", "asc")->
            get()->
            toArray();

        $customPaper = array(0, 0, 35.35, 110.90);
        $pdf = PDF::loadView('stocker.stocker.pdf.print-numbering-yearsequence-1-new', ["data" => $yearSequence])->setPaper($customPaper);

        $fileName = str_replace("/", "-", ('Year Sequence.pdf'));
    }

    function recalculateStockerTransaction($formCutId = null){
        $stockers = Stocker::selectRaw("stocker_input.*")->
            leftJoin("dc_in_input", "dc_in_input.id_qr_stocker", "=", "stocker_input.id_qr_stocker")->
            leftJoin("secondary_inhouse_input as secondary_inhouse", "secondary_inhouse.id_qr_stocker", "=", "dc_in_input.id_qr_stocker")->
            leftJoin("secondary_in_input as secondary_in", "secondary_in.id_qr_stocker", "=", "secondary_inhouse.id_qr_stocker")->
            whereRaw("
                (
                    dc_in_input.qty_awal != COALESCE(stocker_input.qty_ply_mod, stocker_input.qty_ply) OR
                    (COALESCE(dc_in_input.qty_awal, 0) - COALESCE(dc_in_input.qty_reject, 0) + COALESCE(dc_in_input.qty_replace, 0)) != COALESCE(secondary_inhouse.qty_awal, 0) OR
                    (COALESCE(secondary_inhouse.qty_in, 0)) != COALESCE(secondary_in.qty_awal, 0)
                )
            ".($formCutId ? " and stocker_input.form_cut_id = '".$formCutId."' " : " AND DATE(stocker_input.updated_at) > '".(date('Y-m-d', strtotime('-7 days')))."'")."")->
            whereNull("stocker_input.stocker_reject")->
            get();

        $log = [];
        foreach ($stockers as $s) {
            $s->qty_ply_mod = null;
            $s->save();

            $dc = DcIn::where("id_qr_stocker", $s->id_qr_stocker)->first();
            if ($dc) {
                // DC
                $dc->qty_awal = $s->qty_ply_mod != null ? $s->qty_ply_mod : $s->qty_ply;
                $dc->save();

                // Sec inhouse in
                $secondaryInhouseIn = SecondaryInhouseIn::where("id_qr_stocker", $s->id_qr_stocker)->first();
                if ($secondaryInhouseIn) {
                    $secondaryInhouseIn->qty_in = $dc->qty_awal - $dc->qty_reject + $dc->qty_replace;
                    $secondaryInhouseIn->save();
                }

                // Sec inhouse
                $secondaryInhouse = SecondaryInhouse::where("id_qr_stocker", $s->id_qr_stocker)->first();
                if ($secondaryInhouse) {
                    $secondaryInhouse->qty_awal = $dc->qty_awal - $dc->qty_reject + $dc->qty_replace;
                    $secondaryInhouse->qty_in = $secondaryInhouse->qty_awal - $secondaryInhouse->qty_reject + $secondaryInhouse->qty_replace;
                    $secondaryInhouse->save();
                }

                // Sec in
                $secondaryIn = SecondaryIn::where("id_qr_stocker", $s->id_qr_stocker)->first();
                if ($secondaryIn) {
                    $secondaryIn->qty_awal = (isset($secondaryInhouse) && $secondaryInhouse ? $secondaryInhouse->qty_in : ($dc->qty_awal - $dc->qty_reject + $dc->qty_replace));
                    $secondaryIn->qty_in = $secondaryIn->qty_awal - $secondaryIn->qty_reject + $secondaryIn->qty_replace;
                    $secondaryIn->save();
                }

                // Loading Line
                $loadingLine = LoadingLine::where("stocker_id", $s->id)->first();
                if ($loadingLine) {
                    $loadingLine->qty = (isset($secondaryIn) && $secondaryInhouse ? $secondaryIn->qty_in : ($dc->qty_awal - $dc->qty_reject + $dc->qty_replace));
                    $loadingLine->save();
                }

                array_push($log, $s->id_qr_stocker." Recalculate Stocker - Qty Updated.");

                \Log::info("Recalculate Stocker ".$s->id_qr_stocker);
            }
        }

        logHistory($s->id, $log);

        return $log;
    }

    /**
     * Handle incomplete modify size qty — when a mod adjustment exceeds the stocker's range,
     * the overflow cascades to adjacent stockers (lower ratio first, then higher).
     *
     * @param  array  $incompleteModSizeQty  Entries where the mod qty exceeded the stocker's capacity
     * @param  array  &$storeItemArr         New stockers not yet persisted; modified in-place
     */
    public function modifyIncompleteModSizeQty(array $incompleteModSizeQty, array &$storeItemArr, bool $additional = false): void
    {
        // **INFO** Incomplete modify size qty is when the modify size qty exceeding it's stocker (example : stocker is (10) but modify size qty is (-15), so it should consume the stocker before it, because there still be (-5) on (10 - 15))
        // This logic is to handle the incomplete modify size qty

        for ($i = 0; $i < count($incompleteModSizeQty); $i++) {
            $criteria = $incompleteModSizeQty[$i];

            $currentStocker = Stocker::whereRaw("
                part_detail_id = '".$criteria['part_detail_id']."' and
                form_cut_id = '".$criteria['form_cut_id']."' and
                so_det_id = '".$criteria['so_det_id']."' and
                shade = '".$criteria['shade']."' and
                group_stocker = '".$criteria['group_stocker']."' and
                ratio < '".$criteria['ratio']."' AND
                stocker_reject IS NULL AND
                notes NOT LIKE '%CANCEL%' AND
                ".($additional ? "(notes LIKE '%ADDITIONAL%')" : "(notes IS NULL OR notes NOT LIKE '%ADDITIONAL%')")."
            ")->orderBy("ratio", "desc")->first();

            if (!$currentStocker) {
                $currentStocker = Stocker::whereRaw("
                    part_detail_id = '".$criteria['part_detail_id']."' and
                    form_cut_id = '".$criteria['form_cut_id']."' and
                    so_det_id = '".$criteria['so_det_id']."' and
                    shade = '".$criteria['shade']."' and
                    group_stocker = '".$criteria['group_stocker']."' and
                    ratio > '".$criteria['ratio']."' AND
                    stocker_reject IS NULL AND
                    notes NOT LIKE '%CANCEL%' AND
                    ".($additional ? "(notes LIKE '%ADDITIONAL%')" : "(notes IS NULL OR notes NOT LIKE '%ADDITIONAL%')")."
                ")->orderBy("ratio", "desc")->first();
            }

            if ($currentStocker) {
                $currentStocker->qty_ply_mod = $currentStocker->qty_ply + $criteria['qty'];
                $currentStocker->range_akhir = $currentStocker->range_akhir + $criteria['qty'];

                if ($currentStocker->range_awal > $currentStocker->range_akhir) {
                    $currentStocker->cancel = 'Y';

                    array_push($incompleteModSizeQty, [
                        "form_cut_id"    => $currentStocker->form_cut_id,
                        "so_det_id"      => $currentStocker->so_det_id,
                        'part_detail_id' => $currentStocker->part_detail_id,
                        'shade'          => $currentStocker->shade,
                        "group_stocker"  => $currentStocker->group_stocker,
                        "ratio"          => $currentStocker->ratio,
                        "qty"            => ($currentStocker->range_akhir - $currentStocker->range_awal) + 1,
                    ]);
                } else {
                    $currentStocker->cancel = 'N';
                }
                $currentStocker->save();
            } else {
                // Fall back to new stockers not yet saved to DB
                $found = null;

                foreach ($storeItemArr as &$item) {
                    if (
                        $item['part_detail_id'] === $criteria['part_detail_id'] &&
                        $item['form_cut_id']    === $criteria['form_cut_id'] &&
                        $item['so_det_id']      === $criteria['so_det_id'] &&
                        $item['shade']          === $criteria['shade'] &&
                        $item['group_stocker']  === $criteria['group_stocker'] &&
                        $item['ratio'] < $criteria['ratio']
                    ) {
                        $item['qty_ply_mod'] = ($item['qty_ply_mod'] ? $item['qty_ply_mod'] : $item['qty_ply']) + $criteria['qty'];
                        $item['range_akhir'] = $item['range_akhir'] + $criteria['qty'];

                        if ($item['range_awal'] > $item['range_akhir']) {
                            $item['cancel'] = 'y';

                            array_push($incompleteModSizeQty, [
                                "form_cut_id"    => $item['form_cut_id'],
                                "so_det_id"      => $item['so_det_id'],
                                'part_detail_id' => $item['part_detail_id'],
                                'shade'          => $item['shade'],
                                "group_stocker"  => $item['group_stocker'],
                                "ratio"          => $item['ratio'],
                                "qty"            => $item['range_akhir'] - $item['range_awal'],
                            ]);
                        } else {
                            $item['cancel'] = 'n';
                        }

                        $found = $item;
                        break;
                    }
                }

                if (!$found) {
                    foreach ($storeItemArr as &$item) {
                        if (
                            $item['part_detail_id'] === $criteria['part_detail_id'] &&
                            $item['form_cut_id']    === $criteria['form_cut_id'] &&
                            $item['so_det_id']      === $criteria['so_det_id'] &&
                            $item['shade']          === $criteria['shade'] &&
                            $item['group_stocker']  === $criteria['group_stocker'] &&
                            $item['ratio'] > $criteria['ratio']
                        ) {
                            $item['qty_ply_mod'] = $item['qty_ply'] + $criteria['qty'];
                            $item['range_akhir'] = $item['range_akhir'] + $criteria['qty'];

                            if ($item['range_awal'] > $item['range_akhir']) {
                                $item['cancel'] = 'y';

                                array_push($incompleteModSizeQty, [
                                    "form_cut_id"    => $item['form_cut_id'],
                                    "so_det_id"      => $item['so_det_id'],
                                    'part_detail_id' => $item['part_detail_id'],
                                    'shade'          => $item['shade'],
                                    "group_stocker"  => $item['group_stocker'],
                                    "ratio"          => $item['ratio'],
                                    "qty"            => ($item['range_akhir'] - $item['range_awal']),
                                ]);
                            } else {
                                $item['cancel'] = 'n';
                            }

                            $found = $item;
                            break;
                        }
                    }
                }

                unset($item);
            }
        }
    }
}
