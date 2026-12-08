<?php

namespace App\Http\Controllers\Sewing;

use \avadim\FastExcelLaravel\Excel as FastExcel;
use App\Http\Controllers\Controller;
use Carbon\Carbon;
use DB;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use Yajra\DataTables\Facades\DataTables;

class CheckOutputQrDetailController extends Controller
{
    public function checkOutputQrDetail() {
        $buyers = DB::connection("mysql_sb")->select("
            SELECT
                Id_Supplier as id,
                Supplier as buyer
            FROM
                mastersupplier
                LEFT JOIN act_costing ON act_costing.id_buyer = mastersupplier.Id_Supplier
            WHERE
                tipe_sup = 'C'
                AND act_costing.cost_date > DATE_SUB( CURRENT_DATE, INTERVAL 1 YEAR )
            GROUP BY
                mastersupplier.Id_Supplier
            ORDER BY
                mastersupplier.Supplier ASC
        ");

        $orders = DB::connection("mysql_sb")->table("act_costing")->selectRaw("act_costing.id, act_costing.kpno as ws, act_costing.styleno as style")->where('status', '!=', 'CANCEL')->where('cost_date', '>=', '2023-01-01')->where('type_ws', 'STD')->orderBy('cost_date', 'desc')->orderBy('kpno', 'asc')->groupBy('kpno')->get();

        $lines = DB::connection("mysql_sb")->table("userpassword")->select('line_id', "username")->where('Groupp', 'SEWING')->whereRaw("(Locked != 1 || Locked IS NULL)")->orderBy('line_id', 'asc')->get();

        $defectTypes = DB::connection("mysql_sb")->table("output_defect_types")->whereRaw("(hidden IS NULL OR hidden != 'Y')")->orderBy("updated_at", "desc")->get();

        return view("sewing.check-output-qr-detail.index", ["buyers" => $buyers, "orders" => $orders, "lines" => $lines, "defectTypes" => $defectTypes, "page" => "dashboard-sewing-eff", "subPageGroup" => "sewing-sewing", "subPage" => "check-output-qr-detail",]);
    }

    public function checkOutputQrDetailList(Request $request) {
        ini_set("max_execution_time", 3600);

        $buyerFilterYs = "";
        $buyerFilterOutput = "";
        if ($request->buyer) {
            $buyerFilterYs = " and msb.buyer = '".$request->buyer."'";
            $buyerFilterOutput = " and mastersupplier.Supplier = '".$request->buyer."'";
        }

        $wsFilterYs = "";
        $wsFilterOutput = "";
        if ($request->ws) {
            $wsFilterYs = " and msb.id_act_cost = '".$request->ws."'";
            $wsFilterOutput = " and act_costing.id = '".$request->ws."'";
        }

        $styleFilterYs = "";
        $styleFilterOutput = "";
        if ($request->style) {
            $styleFilterYs = " and msb.styleno = '".$request->style."'";
            $styleFilterOutput = " and act_costing.styleno = '".$request->style."'";
        }

        $colorFilterYs = "";
        $colorFilterOutput = "";
        if ($request->color) {
            $colorFilterYs = " and msb.color = '".$request->color."'";
            $colorFilterOutput = " and so_det.color = '".$request->color."'";
        }

        $sizeFilterYs = "";
        $sizeFilterOutput = "";
        if ($request->size && count($request->size) > 0) {
            $sizeList = addQuotesAround(implode("\n", $request->size));

            $sizeFilterYs = " and msb.id_so_det in (".$sizeList.")";
            $sizeFilterOutput = " and so_det.id in (".$sizeList.")";
        }

        $kodeFilterYs = "";
        $kodeFilterOutput = "";
        $kodeFilterOutputFinishing = "";
        if ($request->kode && strlen($request->kode) > 0) {
            $kodeList = addQuotesAround($request->kode);

            $kodeFilterYs = " and ys.id_year_sequence in (".$kodeList.")";
            $kodeFilterOutput = " and kode_numbering in (".$kodeList.")";
            $kodeFilterOutputFinishing = " and output_secondary_in.kode_numbering in (".$kodeList.")";
        }

        $additionalFilter = "";

        $tglLoading = "";
        if ($request->tanggal_loading_awal) {
            $tglLoading .= " and COALESCE(loading.tanggal_loading, loading_bk.tanggal_loading) >= '".$request->tanggal_loading_awal."'";
        }

        if ($request->tanggal_loading_akhir) {
            $tglLoading .= " and COALESCE(loading.tanggal_loading, loading_bk.tanggal_loading) <= '".$request->tanggal_loading_akhir."'";
        }

        $lineLoading = "";
        if ($request->line_loading) {
            $lineLoading = " and COALESCE(loading.nama_line, loading_bk.nama_line) = '".$request->line_loading."'";
        }

        $tglPlan = "";
        if ($request->tanggal_plan_awal || $request->tanggal_plan_akhir) {
            if ($request->tanggal_plan_awal) {
                $tglPlan .= " and master_plan.tgl_plan >= '".$request->tanggal_plan_awal."'";
            }
            if ($request->tanggal_plan_akhir) {
                $tglPlan .= " and master_plan.tgl_plan <= '".$request->tanggal_plan_akhir."'";
            }
            $additionalFilter .= " and output.kode_numbering is not null";
        }

        // Sewing/Packing
        $tglOutput = "";
        $tglDefect = "";
        $tglReject = "";
        if ($request->tanggal_output_awal || $request->tanggal_output_akhir) {
            $tglAwalOutput = $request->tanggal_output_awal ? $request->tanggal_output_awal : date("Y-m-d");
            $tglAkhirOutput = $request->tanggal_output_akhir ? $request->tanggal_output_akhir : date("Y-m-d");

            $tglOutput = " and output_rfts.updated_at between '".$tglAwalOutput." 00:00:00' and '".$tglAkhirOutput." 23:59:59'";
            $tglDefect = " and output_defects.updated_at between '".$tglAwalOutput." 00:00:00' and '".$tglAkhirOutput." 23:59:59'";
            $tglReject = " and output_rejects.updated_at between '".$tglAwalOutput." 00:00:00' and '".$tglAkhirOutput." 23:59:59'";

            $additionalFilter .= " and output.tgl is not null and output.tgl between '".$tglAwalOutput."' and '".$tglAkhirOutput."'";
        }

        $tglOutputPck = "";
        $tglDefectPck = "";
        $tglRejectPck = "";
        if ($request->tanggal_packing_awal || $request->tanggal_packing_akhir) {
            $tglAwalPacking = $request->tanggal_packing_awal ? $request->tanggal_packing_awal : date("Y-m-d");
            $tglAkhirPacking = $request->tanggal_packing_akhir ? $request->tanggal_packing_akhir : date("Y-m-d");

            $tglOutputPck = " and output_rfts.updated_at between '".$tglAwalPacking." 00:00:00' and '".$tglAkhirPacking." 23:59:59'";
            $tglDefectPck = " and output_defects.updated_at between '".$tglAwalPacking." 00:00:00' and '".$tglAkhirPacking." 23:59:59'";
            $tglRejectPck = " and output_rejects.updated_at between '".$tglAwalPacking." 00:00:00' and '".$tglAkhirPacking." 23:59:59'";

            $additionalFilter .= " and output_packing.tgl is not null and output_packing.tgl between '".$tglAwalPacking."' and '".$tglAkhirPacking."'";
        }

        // Sewing
        $lineOutput = "";
        if ($request->line_output) {
            $lineOutput = " and userpassword.username = '".$request->line_output."'";
            $additionalFilter .= " and output.line is not null";
        }

        $statusOutput = "";
        if ($request->status_output && count($request->status_output) > 0) {
            $statusList = addQuotesAround(implode("\n", $request->status_output));

            $statusOutput = " and output.status in (".$statusList.")";
        }

        $defectOutput = "";
        if ($request->defect_output && count($request->defect_output) > 0) {
            $defectList = addQuotesAround(implode("\n", $request->defect_output));

            $defectOutput = " and output_defect_types.id in (".$defectList.")";
            $additionalFilter .= " and output.defect_type is not null";
        }

        $allocationOutput = "";
        if ($request->allocation_output && count($request->allocation_output) > 0) {
            $allocationList = addQuotesAround(implode("\n", $request->allocation_output));

            $allocationOutput = " and output_defect_types.allocation in (".$allocationList.")";
            $additionalFilter .= " and output.allocation is not null";
        }

        // Packing
        $linePacking = "";
        if ($request->line_packing) {
            $linePacking = " and userpassword.username = '".$request->line_packing."'";
            $additionalFilter .= " and output_packing.line is not null";
        }

        $statusPacking = "";
        if ($request->status_packing && count($request->status_packing) > 0) {
            $statusList = addQuotesAround(implode("\n", $request->status_packing));

            $statusPacking = " and output_packing.status in (".$statusList.")";
        }

        $defectPacking = "";
        if ($request->defect_packing && count($request->defect_packing) > 0) {
            $defectList = addQuotesAround(implode("\n", $request->defect_packing));

            $defectPacking = " and output_defect_types.id in (".$defectList.")";
            $additionalFilter .= " and output_packing.defect_type is not null";
        }

        $allocationPacking = "";
        if ($request->allocation_packing && count($request->allocation_packing) > 0) {
            $allocationList = addQuotesAround(implode("\n", $request->allocation_packing));

            $allocationPacking = " and output_defect_types.allocation in (".$allocationList.")";
            $additionalFilter .= " and output_packing.allocation is not null";
        }

        // Cross-line loading
        $crossLineLoading = "";
        if ($request->crossline_loading) {
            $crossLineLoading = " and output.line != COALESCE(loading.nama_line, loading_bk.nama_line)";
            $additionalFilter .= " and output.line is not null and COALESCE(loading.nama_line, loading_bk.nama_line) is not null";
        }

        // Cross-line output
        $crossLineOutput = "";
        if ($request->crossline_output) {
            $crossLineOutput = " and output.line != output_packing.line";
            $additionalFilter .= " and output.line is not null and output_packing.line is not null";
        }

        // Missmatch
        $missmatchOutput = "";
        $missmatchDefect = "";
        $missmatchReject = "";
        if ($request->missmatch_code) {
            $missmatchOutput = " and output_rfts.kode_numbering != output_rfts.no_cut_size";
            $missmatchDefect = " and output_defects.kode_numbering != output_defects.no_cut_size";
            $missmatchReject = " and output_rejects.kode_numbering != output_rejects.no_cut_size";
            $additionalFilter .= " and output.kode_numbering is not null";
        }

        // Missmatch
        $missmatchOutputPck = "";
        $missmatchDefectPck = "";
        $missmatchRejectPck = "";
        if ($request->missmatch_code_packing) {
            $missmatchOutputPck = " and output_rfts.kode_numbering != output_rfts.no_cut_size";
            $missmatchDefectPck = " and output_defects.kode_numbering != output_defects.no_cut_size";
            $missmatchRejectPck = " and output_rejects.kode_numbering != output_rejects.no_cut_size";
            $additionalFilter .= " and output_packing.kode_numbering is not null";
        }

        // Backdate
        $backDateOutput = "";
        $backDateDefect = "";
        $backDateReject = "";
        if ($request->back_date) {
            $backDateOutput = " and DATE(output_rfts.updated_at) != master_plan.tgl_plan";
            $backDateDefect = " and DATE(output_defects.updated_at) != master_plan.tgl_plan";
            $backDateReject = " and DATE(output_rejects.updated_at) != master_plan.tgl_plan";
            $additionalFilter .= " and output.tgl is not null and (output.tgl_plan != output.tgl)";
        }

        // Backdate
        $backDateOutputPck = "";
        $backDateDefectPck = "";
        $backDateRejectPck = "";
        if ($request->back_date_packing) {
            $backDateOutputPck = " and DATE(output_rfts.updated_at) != master_plan.tgl_plan";
            $backDateDefectPck = " and DATE(output_defects.updated_at) != master_plan.tgl_plan";
            $backDateRejectPck = " and DATE(output_rejects.updated_at) != master_plan.tgl_plan";
            $additionalFilter .= " and output_packing.tgl is not null and (output_packing.tgl_plan != output_packing.tgl)";
        }

        $filterYs = $buyerFilterYs."
                    ".$wsFilterYs."
                    ".$styleFilterYs."
                    ".$colorFilterYs."
                    ".$sizeFilterYs."
                    ".$kodeFilterYs;

        $filterDefectOutput = $tglPlan."
                    ".$tglDefect."
                    ".$backDateDefect."
                    ".$buyerFilterOutput."
                    ".$wsFilterOutput."
                    ".$styleFilterOutput."
                    ".$colorFilterOutput."
                    ".$sizeFilterOutput."
                    ".$kodeFilterOutput."
                    ".$lineOutput."
                    ".$defectOutput."
                    ".$allocationOutput."
                    ".$missmatchDefect."
                    ".$backDateDefect;

        $filterRftOutput = $tglPlan."
                    ".$tglOutput."
                    ".$buyerFilterOutput."
                    ".$wsFilterOutput."
                    ".$styleFilterOutput."
                    ".$colorFilterOutput."
                    ".$sizeFilterOutput."
                    ".$kodeFilterOutput."
                    ".$lineOutput."
                    ".$missmatchOutput."
                    ".$backDateOutput;

        $filterRejectOutput = $tglPlan."
                    ".$tglReject."
                    ".$buyerFilterOutput."
                    ".$wsFilterOutput."
                    ".$styleFilterOutput."
                    ".$colorFilterOutput."
                    ".$sizeFilterOutput."
                    ".$kodeFilterOutput."
                    ".$lineOutput."
                    ".$defectOutput."
                    ".$allocationOutput."
                    ".$missmatchReject."
                    ".$backDateReject;

        $filterDefectPck = $tglPlan."
                    ".$tglDefectPck."
                    ".$buyerFilterOutput."
                    ".$wsFilterOutput."
                    ".$styleFilterOutput."
                    ".$colorFilterOutput."
                    ".$sizeFilterOutput."
                    ".$kodeFilterOutput."
                    ".$linePacking."
                    ".$lineOutput."
                    ".$defectPacking."
                    ".$allocationPacking."
                    ".$missmatchDefectPck."
                    ".$backDateDefectPck;

        $filterRftPck = $tglPlan."
                    ".$tglOutputPck."
                    ".$buyerFilterOutput."
                    ".$wsFilterOutput."
                    ".$styleFilterOutput."
                    ".$colorFilterOutput."
                    ".$sizeFilterOutput."
                    ".$kodeFilterOutput."
                    ".$linePacking."
                    ".$lineOutput."
                    ".$missmatchOutputPck."
                    ".$backDateOutputPck;

        $filterRejectPck = $tglPlan."
                    ".$tglRejectPck."
                    ".$buyerFilterOutput."
                    ".$wsFilterOutput."
                    ".$styleFilterOutput."
                    ".$colorFilterOutput."
                    ".$sizeFilterOutput."
                    ".$kodeFilterOutput."
                    ".$linePacking."
                    ".$lineOutput."
                    ".$defectPacking."
                    ".$allocationPacking."
                    ".$missmatchRejectPck."
                    ".$backDateRejectPck;

        $filterDefectFinishingProses = $tglPlan."
                    ".$buyerFilterOutput."
                    ".$wsFilterOutput."
                    ".$styleFilterOutput."
                    ".$colorFilterOutput."
                    ".$sizeFilterOutput."
                    ".$kodeFilterOutputFinishing."
                    ".$lineOutput."
                    ".$defectOutput."
                    ".$allocationOutput;

        $filterRftFinishingProses = $tglPlan."
                    ".$buyerFilterOutput."
                    ".$wsFilterOutput."
                    ".$styleFilterOutput."
                    ".$colorFilterOutput."
                    ".$sizeFilterOutput."
                    ".$kodeFilterOutputFinishing."
                    ".$lineOutput;

        $filterRejectFinishingProses = $tglPlan."
                    ".$buyerFilterOutput."
                    ".$wsFilterOutput."
                    ".$styleFilterOutput."
                    ".$colorFilterOutput."
                    ".$sizeFilterOutput."
                    ".$kodeFilterOutputFinishing."
                    ".$lineOutput."
                    ".$defectOutput."
                    ".$allocationOutput;

        $filterPackingLine = $buyerFilterOutput."
                    ".$wsFilterOutput."
                    ".$styleFilterOutput."
                    ".$colorFilterOutput."
                    ".$sizeFilterOutput."
                    ".$kodeFilterOutput;

        // Callback
        $callbackFilterYs = "";
        if (!trim(str_replace("\n", "", $filterYs)) && !trim(str_replace("\n", "", $filterDefectOutput)) && !trim(str_replace("\n", "", $filterRftOutput)) && !trim(str_replace("\n", "", $filterRejectOutput)) && !trim(str_replace("\n", "", $filterDefectPck)) && !trim(str_replace("\n", "", $filterRftPck)) && !trim(str_replace("\n", "", $filterRejectPck))) {
            $callbackFilterYs = " and DATE(ys.updated_at) > CURRENT_DATE()";
        }

        $callbackFilterOutput = "";
        if (!trim(str_replace("\n", "", $filterRftOutput)) && !trim(str_replace("\n", "", $filterDefectOutput)) && !trim(str_replace("\n", "", $filterRejectOutput))) {
            $callbackFilterOutput = " and master_plan.tgl_plan > CURRENT_DATE()";
        }

        $callbackFilterPacking = "";
        if (!trim(str_replace("\n", "", $filterRftPck)) && !trim(str_replace("\n", "", $filterDefectPck)) && !trim(str_replace("\n", "", $filterRejectPck))) {
            $callbackFilterPacking = " and master_plan.tgl_plan > CURRENT_DATE()";
        }

        $callbackFilterFinishingProses = "";
        if (!trim(str_replace("\n", "", $filterRftFinishingProses))  && !trim(str_replace("\n", "", $filterDefectFinishingProses))  && !trim(str_replace("\n", "", $filterRejectFinishingProses))) {
            $callbackFilterFinishingProses = " and master_plan.tgl_plan > CURRENT_DATE()";
        }

        $callbackFilterPackingLine = "";
        if (!trim(str_replace("\n", "", $filterPackingLine))) {
            $callbackFilterPackingLine = " and master_plan.tgl_plan > CURRENT_DATE()";
        }

        // New Filter Callback
        $outputQuery = "";
        $outputPackingQuery = "";
        $outputFinishingProsesgQuery = "";

        $filterOutput = trim(str_replace("\n", "", $tglOutput)) || trim(str_replace("\n", "", $tglDefect)) || trim(str_replace("\n", "", $tglReject)) ||
            trim(str_replace("\n", "", $lineOutput)) ||
            trim(str_replace("\n", "", $defectOutput)) ||
            trim(str_replace("\n", "", $allocationOutput)) ||
            trim(str_replace("\n", "", $missmatchDefect)) ||
            trim(str_replace("\n", "", $backDateDefect)) ||
            trim(str_replace("\n", "", $missmatchOutput)) ||
            trim(str_replace("\n", "", $backDateOutput)) ||
            trim(str_replace("\n", "", $missmatchReject)) ||
            trim(str_replace("\n", "", $backDateReject));
        $filterPacking = trim(str_replace("\n", "", $tglOutputPck)) || trim(str_replace("\n", "", $tglDefectPck)) || trim(str_replace("\n", "", $tglRejectPck)) ||
            trim(str_replace("\n", "", $linePacking)) ||
            trim(str_replace("\n", "", $defectPacking)) ||
            trim(str_replace("\n", "", $allocationPacking)) ||
            trim(str_replace("\n", "", $missmatchDefectPck)) ||
            trim(str_replace("\n", "", $backDateDefectPck)) ||
            trim(str_replace("\n", "", $missmatchOutputPck)) ||
            trim(str_replace("\n", "", $backDateOutputPck)) ||
            trim(str_replace("\n", "", $missmatchRejectPck)) ||
            trim(str_replace("\n", "", $backDateRejectPck));

        if ($filterOutput || $filterPacking) {
            $callbackFilterOutput = "";
            $callbackFilterPacking = "";
            $callbackFilterFinishingProses = "";

            // Output
            if ($filterOutput) {
                $outputQuery = "
                        select
                            kode_numbering kode_n
                        from
                            output_defects
                            left join master_plan on master_plan.id = output_defects.master_plan_id
                            left join so_det on so_det.id = output_defects.so_det_id
                            left join so on so.id = so_det.id_so
                            left join act_costing on act_costing.id = so.id_cost
                            left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
                            left join user_sb_wip on user_sb_wip.id = output_defects.created_by
                            left join userpassword on userpassword.line_id = user_sb_wip.line_id
                            left join output_defect_types on output_defect_types.id = output_defects.defect_type_id
                        where
                            output_defects.id is not null
                            {$filterDefectOutput}
                            {$callbackFilterOutput}
                    UNION ALL
                        select
                            kode_numbering kode_n
                        from
                            output_rfts
                            left join master_plan on master_plan.id = output_rfts.master_plan_id
                            left join so_det on so_det.id = output_rfts.so_det_id
                            left join so on so.id = so_det.id_so
                            left join act_costing on act_costing.id = so.id_cost
                            left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
                            left join user_sb_wip on user_sb_wip.id = output_rfts.created_by
                            left join userpassword on userpassword.line_id = user_sb_wip.line_id
                        where
                            output_rfts.id is not null
                            AND output_rfts.status = 'NORMAL'
                            {$filterRftOutput}
                            {$callbackFilterOutput}
                    UNION ALL
                        select
                            kode_numbering kode_n
                        from
                            output_rejects
                            left join master_plan on master_plan.id = output_rejects.master_plan_id
                            left join so_det on so_det.id = output_rejects.so_det_id
                            left join so on so.id = so_det.id_so
                            left join act_costing on act_costing.id = so.id_cost
                            left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
                            left join user_sb_wip on user_sb_wip.id = output_rejects.created_by
                            left join userpassword on userpassword.line_id = user_sb_wip.line_id
                            left join output_defect_types on output_defect_types.id = output_rejects.reject_type_id
                        where
                            output_rejects.reject_status = 'mati'
                            {$filterRejectOutput}
                            {$callbackFilterOutput}
                ";

                $callbackFilterPacking .= " and exists (
                        SELECT
                            1
                        FROM (
                            ".$outputQuery ."
                        ) k where k.kode_n = kode_numbering
                    )";
                $callbackFilterFinishingProses .=  " and exists (
                        SELECT
                            1
                        FROM (
                            ".$outputQuery ."
                        ) k where k.kode_n = output_secondary_in.kode_numbering
                    )";
                $callbackFilterPackingLine .= " and exists (
                        SELECT
                            1
                        FROM (
                            ".$outputQuery ."
                        ) k where k.kode_n = output_rfts_packing_po.kode_numbering
                    )";
            }

            // Output Packing
            if ($filterPacking) {
                $outputPackingQuery = "
                        select
                            kode_numbering kode_n
                        from
                            output_defects_packing as output_defects
                            left join master_plan on master_plan.id = output_defects.master_plan_id
                            left join so_det on so_det.id = output_defects.so_det_id
                            left join so on so.id = so_det.id_so
                            left join act_costing on act_costing.id = so.id_cost
                            left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
                            left join userpassword on userpassword.username = output_defects.created_by
                            left join output_defect_types on output_defect_types.id = output_defects.defect_type_id
                        where
                            output_defects.id is not null
                            {$filterDefectPck}
                            {$callbackFilterPacking}
                    UNION ALL
                        select
                            kode_numbering kode_n
                        from
                            output_rfts_packing as output_rfts
                            left join master_plan on master_plan.id = output_rfts.master_plan_id
                            left join so_det on so_det.id = output_rfts.so_det_id
                            left join so on so.id = so_det.id_so
                            left join act_costing on act_costing.id = so.id_cost
                            left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
                            left join userpassword on userpassword.username = output_rfts.created_by
                        where
                            output_rfts.id is not null
                            and output_rfts.status = 'NORMAL'
                            {$filterRftPck}
                            {$callbackFilterPacking}
                    UNION ALL
                        select
                            kode_numbering kode_n
                        from
                            output_rejects_packing as output_rejects
                            left join master_plan on master_plan.id = output_rejects.master_plan_id
                            left join so_det on so_det.id = output_rejects.so_det_id
                            left join so on so.id = so_det.id_so
                            left join act_costing on act_costing.id = so.id_cost
                            left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
                            left join userpassword on userpassword.username = output_rejects.created_by
                            left join output_defect_types on output_defect_types.id = output_rejects.reject_type_id
                        where
                            output_rejects.reject_status = 'mati'
                            {$filterRejectPck}
                            {$callbackFilterPacking}
                ";

                $callbackFilterOutput .=" and exists (
                        SELECT
                            1
                        FROM (
                            ".$outputPackingQuery ."
                        ) k where k.kode_n = kode_numbering
                    )";
                $callbackFilterFinishingProses .= " and exists (
                        SELECT
                            1
                        FROM (
                            ".$outputPackingQuery ."
                        ) k where k.kode_n = output_secondary_in.kode_numbering
                    )";
                $callbackFilterPackingLine .= " and exists (
                        SELECT
                            1
                        FROM (
                            ".$outputPackingQuery ."
                        ) k where k.kode_n = output_rfts_packing_po.kode_numbering
                    )";
            }
        }
        // End New Filter Callback

        $outputList = DB::connection("mysql_sb")->table(DB::raw("
            (
                    SELECT
                        kode_numbering,

                        MAX(Supplier) AS Supplier,
                        MAX(ws) AS ws,
                        MAX(styleno) AS style,
                        MAX(color) AS color,
                        MAX(size) AS size,
                        MIN(tgl_plan) AS tanggal_plan,

                        -- OUTPUT (SEWING DEFECT)
                        MAX(tgl) AS tanggal_output,
                        MAX(line) AS line_output,
                        MAX(status) AS status_output,
                        MAX(defect_type) AS defect_output,
                        MAX(allocation) AS allocation_output,

                        -- OUTPUT PACKING
                        MAX(pck_tgl) AS tanggal_output_packing,
                        MAX(pck_line) AS line_output_packing,
                        MAX(pck_status) AS status_output_packing,
                        MAX(pck_defect_type) AS defect_output_packing,
                        MAX(pck_allocation) AS allocation_output_packing,

                        -- STOCKER & LOADING
                        MAX(COALESCE(stk_id_qr_stocker, stk_bk_id_qr_stocker)) AS stocker,
                        MAX(COALESCE(line_loading, line_loading_bk)) AS line_loading,
                        MAX(COALESCE(tanggal_loading, tanggal_loading_bk)) AS tanggal_loading,

                        -- FINISHING PROSES
                        MAX(fp_tipe) AS tipe_finishing_proses,
                        MAX(fp_tgl_in) AS tanggal_in_finishing_proses,
                        MAX(fp_tgl_out) AS tanggal_out_finishing_proses,
                        MAX(fp_line) AS line_finishing_proses,
                        MAX(fp_status) AS status_finishing_proses,
                        MAX(fp_defect_type) AS defect_finishing_proses,
                        MAX(fp_allocation) AS allocation_finishing_proses,

                        -- PACKING LINE
                        MAX(apl_tgl) AS tanggal_packing_line,
                        MAX(apl_line) AS line_packing_line,
                        MAX(apl_po) AS po_packing_line,

                        GROUP_CONCAT(DISTINCT COALESCE(id_year_sequence)) id_year_sequence

                    FROM (

                        -- DEFECT SEWING --
                        select
                                mastersupplier.Supplier,
                                act_costing.kpno ws,
                                act_costing.styleno,
                                master_plan.tgl_plan,
                                DATE(output_defects.updated_at) as tgl,
                                so_det.color,
                                so_det.size,
                                userpassword.username line,
                                kode_numbering,
                                UPPER(defect_status) as status,
                                CONCAT(UPPER(output_defects.defect_status), ' - ', output_defect_types.defect_type) defect_type,
                                output_defect_types.allocation,
                                null as pck_tgl, null as pck_line, null as pck_status, null as pck_defect_type, null as pck_allocation,
                                null as fp_tipe, null as fp_tgl_in, null as fp_tgl_out, null as fp_line, null as fp_status, null as fp_defect_type, null as fp_allocation,
                                null as apl_tgl, null as apl_line, null as apl_po,
                                null as id_year_sequence,
                                null as stk_id_qr_stocker, null as stk_bk_id_qr_stocker,
                                null as line_loading, null as tanggal_loading,
                                null as line_loading_bk, null as tanggal_loading_bk
                        from output_defects
                        left join master_plan on master_plan.id = output_defects.master_plan_id
                        left join so_det on so_det.id = output_defects.so_det_id
                        left join so on so.id = so_det.id_so
                        left join act_costing on act_costing.id = so.id_cost
                        left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
                        left join user_sb_wip on user_sb_wip.id = output_defects.created_by
                        left join userpassword on userpassword.line_id = user_sb_wip.line_id
                        left join output_defect_types on output_defect_types.id = output_defects.defect_type_id
                        where output_defects.id is not null
                        {$filterDefectOutput}
                        {$callbackFilterOutput}
                        UNION ALL

                        -- RFT SEWING --
                        select
                                mastersupplier.Supplier,
                                act_costing.kpno ws,
                                act_costing.styleno,
                                master_plan.tgl_plan,
                                DATE(output_rfts.updated_at) as tgl,
                                so_det.color,
                                so_det.size,
                                userpassword.username line,
                                output_rfts.kode_numbering,
                                'RFT' as status,
                                null as defect_type,
                                '-',
                                null, null, null, null, null,
                                null, null, null, null, null, null, null,
                                null, null, null,
                                null,
                                null, null,
                                null, null,
                                null, null
                        from output_rfts
                        left join master_plan on master_plan.id = output_rfts.master_plan_id
                        left join so_det on so_det.id = output_rfts.so_det_id
                        left join so on so.id = so_det.id_so
                        left join act_costing on act_costing.id = so.id_cost
                        left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
                        left join user_sb_wip on user_sb_wip.id = output_rfts.created_by
                        left join userpassword on userpassword.line_id = user_sb_wip.line_id
                        where output_rfts.id is not null
                        AND output_rfts.status = 'NORMAL'
                        {$filterRftOutput}
                        {$callbackFilterOutput}
                        UNION ALL

                        -- REJECT SEWING --
                        select
                                mastersupplier.Supplier,
                                act_costing.kpno ws,
                                act_costing.styleno,
                                master_plan.tgl_plan,
                                DATE(output_rejects.updated_at) as tgl,
                                so_det.color,
                                so_det.size,
                                userpassword.username line,
                                output_rejects.kode_numbering,
                                'REJECT' as status,
                                CONCAT('REJECT - ', output_defect_types.defect_type),
                                output_defect_types.allocation,
                                null, null, null, null, null,
                                null, null, null, null, null, null, null,
                                null, null, null,
                                null,
                                null, null,
                                null, null,
                                null, null
                        from output_rejects
                        left join master_plan on master_plan.id = output_rejects.master_plan_id
                        left join so_det on so_det.id = output_rejects.so_det_id
                        left join so on so.id = so_det.id_so
                        left join act_costing on act_costing.id = so.id_cost
                        left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
                        left join user_sb_wip on user_sb_wip.id = output_rejects.created_by
                        left join userpassword on userpassword.line_id = user_sb_wip.line_id
                        left join output_defect_types on output_defect_types.id = output_rejects.reject_type_id
                        where output_rejects.reject_status = 'mati'
                        {$filterRejectOutput}
                        {$callbackFilterOutput}
                        UNION ALL

                        -- DEFECT PACKING --
                        select
                                mastersupplier.Supplier,
                                act_costing.kpno ws,
                                act_costing.styleno,
                                null tgl_plan,
                                null, null, null, null,
                                kode_numbering,
                                null, null, null,
                                DATE(output_defects.updated_at) as pck_tgl,
                                userpassword.username pck_line,
                                UPPER(defect_status) as pck_status,
                                CONCAT(UPPER(output_defects.defect_status), ' - ', output_defect_types.defect_type) pck_defect_type,
                                output_defect_types.allocation as pck_allocation,
                                null, null, null, null, null, null, null,
                                null, null, null,
                                null,
                                null, null,
                                null, null,
                                null, null
                        from output_defects_packing as output_defects
                        left join master_plan on master_plan.id = output_defects.master_plan_id
                        left join so_det on so_det.id = output_defects.so_det_id
                        left join so on so.id = so_det.id_so
                        left join act_costing on act_costing.id = so.id_cost
                        left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
                        left join userpassword on userpassword.username = output_defects.created_by
                        left join output_defect_types on output_defect_types.id = output_defects.defect_type_id
                        where output_defects.id is not null
                        {$filterDefectPck}
                        {$callbackFilterPacking}
                        UNION ALL

                        -- RFT PACKING --
                        select
                                mastersupplier.Supplier,
                                act_costing.kpno ws,
                                act_costing.styleno,
                                null tgl_plan,
                                null, null, null, null,
                                output_rfts.kode_numbering,
                                null, null, null,
                                DATE(output_rfts.updated_at) as pck_tgl,
                                userpassword.username pck_line,
                                'RFT' as pck_status,
                                null as pck_defect_type,
                                '-' as pck_allocation,
                                null, null, null, null, null, null, null,
                                null, null, null,
                                null,
                                null, null,
                                null, null,
                                null, null
                        from output_rfts_packing as output_rfts
                        left join master_plan on master_plan.id = output_rfts.master_plan_id
                        left join so_det on so_det.id = output_rfts.so_det_id
                        left join so on so.id = so_det.id_so
                        left join act_costing on act_costing.id = so.id_cost
                        left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
                        left join userpassword on userpassword.username = output_rfts.created_by
                        where output_rfts.id is not null
                        and output_rfts.status = 'NORMAL'
                        {$filterRftPck}
                        {$callbackFilterPacking}
                        UNION ALL

                        -- REJECT PACKING --
                        select
                                mastersupplier.Supplier,
                                act_costing.kpno ws,
                                act_costing.styleno,
                                null tgl_plan,
                                null, null, null, null,
                                output_rejects.kode_numbering,
                                null, null, null,
                                DATE(output_rejects.updated_at) as pck_tgl,
                                userpassword.username pck_line,
                                'REJECT' as pck_status,
                                CONCAT('REJECT - ', output_defect_types.defect_type) as pck_defect_type,
                                output_defect_types.allocation as pck_allocation,
                                null, null, null, null, null, null, null,
                                null, null, null,
                                null,
                                null, null,
                                null, null,
                                null, null
                        from output_rejects_packing as output_rejects
                        left join master_plan on master_plan.id = output_rejects.master_plan_id
                        left join so_det on so_det.id = output_rejects.so_det_id
                        left join so on so.id = so_det.id_so
                        left join act_costing on act_costing.id = so.id_cost
                        left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
                        left join userpassword on userpassword.username = output_rejects.created_by
                        left join output_defect_types on output_defect_types.id = output_rejects.reject_type_id
                        where output_rejects.reject_status = 'mati'
                        {$filterRejectPck}
                        {$callbackFilterPacking}
                        UNION ALL

                        -- FINISHING PROSES (DEFECT) --
                        select
                                mastersupplier.Supplier,
                                act_costing.kpno ws,
                                act_costing.styleno,
                                null tgl_plan,
                                null, null, null, null,
                                output_secondary_out_defect.kode_numbering,
                                null, null, null,
                                null, null, null, null, null,
                                output_secondary_master.secondary tipe,
                                DATE(output_secondary_in.updated_at) as fp_tgl_in,
                                DATE(output_secondary_out.updated_at) as fp_tgl_out,
                                userpassword.username fp_line,
                                UPPER(output_secondary_out_defect.status) as fp_status,
                                CONCAT(UPPER(output_secondary_out_defect.status), ' - ', output_defect_types.defect_type) fp_defect_type,
                                output_defect_types.allocation as fp_allocation,
                                null, null, null,
                                null,
                                null, null,
                                null, null,
                                null, null
                        from output_secondary_out_defect
                        left join output_secondary_out on output_secondary_out.id = output_secondary_out_defect.secondary_out_id
                        left join output_secondary_in on output_secondary_in.id = output_secondary_out.secondary_in_id
                        left join output_rfts on output_rfts.id = output_secondary_in.rft_id
                        left join master_plan on master_plan.id = output_rfts.master_plan_id
                        left join so_det on so_det.id = output_rfts.so_det_id
                        left join so on so.id = so_det.id_so
                        left join act_costing on act_costing.id = so.id_cost
                        left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
                        left join userpassword on userpassword.username = output_secondary_out_defect.created_by_username
                        left join output_defect_types on output_defect_types.id = output_secondary_out_defect.defect_type_id
                        left join output_secondary_master on output_secondary_master.id = output_secondary_in.secondary_id
                        where output_secondary_out_defect.id is not null
                        {$filterDefectFinishingProses}
                        {$callbackFilterFinishingProses}
                        UNION ALL

                        -- FINISHING PROSES (RFT) --
                        select
                                mastersupplier.Supplier,
                                act_costing.kpno ws,
                                act_costing.styleno,
                                null tgl_plan,
                                null, null, null, null,
                                output_secondary_in.kode_numbering,
                                null, null, null,
                                null, null, null, null, null,
                                output_secondary_master.secondary tipe,
                                DATE(output_secondary_in.updated_at) as fp_tgl_in,
                                DATE(output_secondary_out.updated_at) as fp_tgl_out,
                                userpassword.username fp_line,
                                'RFT' as fp_status,
                                'RFT' as fp_defect_type,
                                '-' as fp_allocation,
                                null, null, null,
                                null,
                                null, null,
                                null, null,
                                null, null
                        from output_secondary_in
                        left join output_rfts on output_rfts.id = output_secondary_in.rft_id
                        left join master_plan on master_plan.id = output_rfts.master_plan_id
                        left join so_det on so_det.id = output_rfts.so_det_id
                        left join so on so.id = so_det.id_so
                        left join act_costing on act_costing.id = so.id_cost
                        left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
                        left join userpassword on userpassword.username = output_secondary_in.created_by_username
                        left join output_secondary_out on output_secondary_out.secondary_in_id = output_secondary_in.id
                        left join output_secondary_master on output_secondary_master.id = output_secondary_in.secondary_id
                        where output_secondary_in.id is not null
                        and output_rfts.status = 'NORMAL'
                        {$filterRftFinishingProses}
                        {$callbackFilterFinishingProses}
                        UNION ALL

                        -- FINISHING PROSES (REJECT) --
                        select
                                mastersupplier.Supplier,
                                act_costing.kpno ws,
                                act_costing.styleno,
                                null tgl_plan,
                                null, null, null, null,
                                output_secondary_out_reject.kode_numbering,
                                null, null, null,
                                null, null, null, null, null,
                                output_secondary_master.secondary tipe,
                                DATE(output_secondary_in.updated_at) as fp_tgl_in,
                                DATE(output_secondary_out.updated_at) as fp_tgl_out,
                                userpassword.username fp_line,
                                'REJECT' as fp_status,
                                CONCAT('REJECT - ', output_defect_types.defect_type) as fp_defect_type,
                                output_defect_types.allocation as fp_allocation,
                                null, null, null,
                                null,
                                null, null,
                                null, null,
                                null, null
                        from output_secondary_out_reject
                        left join output_secondary_out on output_secondary_out.id = output_secondary_out_reject.secondary_out_id
                        left join output_secondary_in on output_secondary_in.id = output_secondary_out.secondary_in_id
                        left join output_rfts on output_rfts.id = output_secondary_in.rft_id
                        left join master_plan on master_plan.id = output_rfts.master_plan_id
                        left join so_det on so_det.id = output_rfts.so_det_id
                        left join so on so.id = so_det.id_so
                        left join act_costing on act_costing.id = so.id_cost
                        left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
                        left join userpassword on userpassword.username = output_secondary_out_reject.created_by_username
                        left join output_defect_types on output_defect_types.id = output_secondary_out_reject.defect_type_id
                        left join output_secondary_master on output_secondary_master.id = output_secondary_in.secondary_id
                        where output_secondary_out_reject.status = 'mati'
                        {$filterRejectFinishingProses}
                        {$callbackFilterFinishingProses}
                        UNION ALL

                        -- PACKING LINE (RFT) --
                        select
                                mastersupplier.Supplier,
                                act_costing.kpno ws,
                                act_costing.styleno,
                                null tgl_plan,
                                null, null, null, null,
                                output_rfts_packing_po.kode_numbering,
                                null, null, null,
                                null, null, null, null, null,
                                null, null, null, null, null, null, null,
                                DATE(output_rfts_packing_po.updated_at) as apl_tgl,
                                output_rfts_packing_po.created_by_line as apl_line,
                                COALESCE(ppic_master_so.po, UPPER(output_rfts_packing_po.alokasi)) AS apl_po,
                                null,
                                null, null,
                                null, null,
                                null, null
                        from output_rfts_packing_po
                        left join master_plan on master_plan.id = output_rfts_packing_po.master_plan_id
                        left join so_det on so_det.id = output_rfts_packing_po.so_det_id
                        left join so on so.id = so_det.id_so
                        left join act_costing on act_costing.id = so.id_cost
                        left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
                        left join userpassword on userpassword.username = output_rfts_packing_po.created_by_username
                        left join laravel_nds.ppic_master_so on ppic_master_so.id = output_rfts_packing_po.po_id
                        where output_rfts_packing_po.id is not null
                        -- and output_rfts_packing_po.status = 'NORMAL'
                        {$filterPackingLine}
                        {$callbackFilterPackingLine}
                        UNION ALL

                        -- YEAR SEQUENCE (YS) TANPA JOIN DI DALAMNYA --
                        select
                                msb.buyer as Supplier,
                                msb.ws,
                                msb.styleno,
                                null as tgl_plan,
                                null as tgl,
                                msb.color,
                                ys.size,
                                null as line,
                                ys.id_year_sequence as kode_numbering,
                                null as status,
                                null as defect_type,
                                null as allocation,
                                null as pck_tgl, null as pck_line, null as pck_status, null as pck_defect_type, null as pck_allocation,
                                null as fp_tipe, null as fp_tgl_in, null as fp_tgl_out, null as fp_line, null as fp_status, null as fp_defect_type, null as fp_allocation,
                                null as apl_tgl, null as apl_line, null as apl_po,
                                ys.id_year_sequence,
                                stk.id_qr_stocker as stk_id_qr_stocker,
                                NULL as stk_bk_id_qr_stocker,
                                -- stk_bk.id_qr_stocker as stk_bk_id_qr_stocker,
                                loading.nama_line as line_loading,
                                loading.tanggal_loading as tanggal_loading,
                                NULL as line_loading_bk,
                                NULL as tanggal_loading_bk
                                -- loading_bk.nama_line as line_loading_bk,
                                -- loading_bk.tanggal_loading as tanggal_loading_bk
                        from laravel_nds.year_sequence as ys
                        left join laravel_nds.master_sb_ws as msb on msb.id_so_det = ys.so_det_id
                        left join laravel_nds.stocker_input as stk on stk.id_qr_stocker = ys.id_qr_stocker
                        -- left join laravel_nds.stocker_input as stk_bk on stk_bk.form_cut_id = ys.form_cut_id
                                -- and stk_bk.form_reject_id = ys.form_reject_id
                                -- and stk_bk.form_piece_id = ys.form_piece_id
                                -- and stk_bk.so_det_id = ys.so_det_id
                                -- and CAST(stk_bk.range_awal AS UNSIGNED) <= CAST(ys.number AS UNSIGNED)
                                -- and CAST(stk_bk.range_akhir AS UNSIGNED) >= CAST(ys.number AS UNSIGNED)
                        left join laravel_nds.loading_line as loading on loading.stocker_id = stk.id
                        -- left join laravel_nds.loading_line as loading_bk on loading_bk.stocker_id = stk_bk.id
                        where ys.id is not null
                        {$filterYs}
                        {$callbackFilterYs}
                    ) x

                    GROUP BY kode_numbering

            ) output
        "))->
        selectRaw("
            COALESCE(kode_numbering) kode,
            COALESCE(output.Supplier) buyer,
            COALESCE(output.ws) ws,
            COALESCE(output.style) style,
            COALESCE(output.color) color,
            COALESCE(output.size) size,
            COALESCE(output.stocker) as stocker,
            COALESCE(output.line_loading) as line_loading,
            COALESCE(output.tanggal_loading) as tanggal_loading,
            output.tanggal_plan tanggal_plan,
            output.tanggal_output tanggal_output,
            output.line_output line_output,
            output.status_output status_output,
            output.defect_output as defect_output,
            output.allocation_output as allocation_output,
            output.tanggal_output_packing tanggal_output_packing,
            output.line_output_packing line_output_packing,
            output.status_output_packing status_output_packing,
            output.defect_output_packing as defect_output_packing,
            output.allocation_output_packing as allocation_output_packing,
            output.tipe_finishing_proses,
            output.tanggal_in_finishing_proses,
            output.tanggal_out_finishing_proses,
            output.line_finishing_proses,
            output.status_finishing_proses,
            output.defect_finishing_proses,
            output.allocation_finishing_proses,
            output.tanggal_packing_line,
            output.line_packing_line,
            output.po_packing_line
        ")->
        whereRaw("id_year_sequence is not null")->
        orderBy("id_year_sequence");

        // Old
            // $outputList = DB::connection("mysql_sb")->table(DB::raw("
            //         (
            //             select
            //                 ys.*,
            //                 msb.buyer,
            //                 msb.ws,
            //                 msb.styleno,
            //                 msb.color
            //             from
            //                 laravel_nds.year_sequence as ys
            //                 left join laravel_nds.master_sb_ws as msb on msb.id_so_det = ys.so_det_id
            //             where
            //                 ys.id is not null
            //                 ".$filterYs."
            //                 ".$callbackFilterYs."
            //         ) as ys
            //     "))->selectRaw("
            //         COALESCE(output.kode_numbering, output_packing.kode_numbering, id_year_sequence) kode,
            //         COALESCE(output.Supplier, ys.buyer) buyer,
            //         COALESCE(output.ws, ys.ws) ws,
            //         COALESCE(output.styleno, ys.styleno) style,
            //         COALESCE(output.color, ys.color) color,
            //         COALESCE(output.size, ys.size) size,
            //         COALESCE(stk.id_qr_stocker, stk_bk.id_qr_stocker) as stocker,
            //         COALESCE(loading.nama_line, loading_bk.nama_line) as line_loading,
            //         COALESCE(loading.tanggal_loading, loading_bk.tanggal_loading) as tanggal_loading,
            //         output.tgl_plan tanggal_plan,
            //         output.tgl tanggal_output,
            //         output.line line_output,
            //         output.status status_output,
            //         output.defect_type as defect_output,
            //         output.allocation as allocation_output,
            //         output_packing.tgl tanggal_output_packing,
            //         output_packing.line line_output_packing,
            //         output_packing.status status_output_packing,
            //         output_packing.defect_type as defect_output_packing,
            //         output_packing.allocation as allocation_output_packing,
            //         output_finishing_proses.tipe tipe_finishing_proses,
            //         output_finishing_proses.tgl_in tanggal_in_finishing_proses,
            //         output_finishing_proses.tgl_out tanggal_out_finishing_proses,
            //         output_finishing_proses.line line_finishing_proses,
            //         output_finishing_proses.status status_finishing_proses,
            //         output_finishing_proses.defect_type defect_finishing_proses,
            //         output_finishing_proses.allocation allocation_finishing_proses,
            //         output_packing_line.tgl tanggal_packing_line,
            //         output_packing_line.line line_packing_line,
            //         output_packing_line.po po_packing_line
            //     ")->leftJoin(DB::raw("(
            //             select
            //                 mastersupplier.Supplier,
            //                 act_costing.kpno ws,
            //                 act_costing.styleno,
            //                 master_plan.tgl_plan,
            //                 DATE(output_defects.updated_at) as tgl,
            //                 so_det.color,
            //                 so_det.size,
            //                 userpassword.username line,
            //                 kode_numbering,
            //                 UPPER(defect_status) as status,
            //                 CONCAT(UPPER(output_defects.defect_status), ' - ', output_defect_types.defect_type) defect_type,
            //                 output_defect_types.allocation
            //             from
            //                 output_defects
            //                 left join master_plan on master_plan.id = output_defects.master_plan_id
            //                 left join so_det on so_det.id = output_defects.so_det_id
            //                 left join so on so.id = so_det.id_so
            //                 left join act_costing on act_costing.id = so.id_cost
            //                 left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
            //                 left join user_sb_wip on user_sb_wip.id = output_defects.created_by
            //                 left join userpassword on userpassword.line_id = user_sb_wip.line_id
            //                 left join output_defect_types on output_defect_types.id = output_defects.defect_type_id
            //             where
            //                 output_defects.id is not null
            //                 {$filterDefectOutput}
            //                 {$callbackFilterOutput}
            //         UNION ALL
            //             select
            //                 mastersupplier.Supplier,
            //                 act_costing.kpno ws,
            //                 act_costing.styleno,
            //                 master_plan.tgl_plan,
            //                 DATE(output_rfts.updated_at) as tgl,
            //                 so_det.color,
            //                 so_det.size,
            //                 userpassword.username line,
            //                 output_rfts.kode_numbering,
            //                 'RFT' as status,
            //                 'RFT',
            //                 '-'
            //             from
            //                 output_rfts
            //                 left join master_plan on master_plan.id = output_rfts.master_plan_id
            //                 left join so_det on so_det.id = output_rfts.so_det_id
            //                 left join so on so.id = so_det.id_so
            //                 left join act_costing on act_costing.id = so.id_cost
            //                 left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
            //                 left join user_sb_wip on user_sb_wip.id = output_rfts.created_by
            //                 left join userpassword on userpassword.line_id = user_sb_wip.line_id
            //             where
            //                 output_rfts.id is not null
            //                 AND output_rfts.status = 'NORMAL'
            //                 {$filterRftOutput}
            //                 {$callbackFilterOutput}
            //         UNION ALL
            //             select
            //                 mastersupplier.Supplier,
            //                 act_costing.kpno ws,
            //                 act_costing.styleno,
            //                 master_plan.tgl_plan,
            //                 DATE(output_rejects.updated_at) as tgl,
            //                 so_det.color,
            //                 so_det.size,
            //                 userpassword.username line,
            //                 output_rejects.kode_numbering,
            //                 'REJECT' as status,
            //                 CONCAT('REJECT - ', output_defect_types.defect_type),
            //                 output_defect_types.allocation
            //             from
            //                 output_rejects
            //                 left join master_plan on master_plan.id = output_rejects.master_plan_id
            //                 left join so_det on so_det.id = output_rejects.so_det_id
            //                 left join so on so.id = so_det.id_so
            //                 left join act_costing on act_costing.id = so.id_cost
            //                 left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
            //                 left join user_sb_wip on user_sb_wip.id = output_rejects.created_by
            //                 left join userpassword on userpassword.line_id = user_sb_wip.line_id
            //                 left join output_defect_types on output_defect_types.id = output_rejects.reject_type_id
            //             where
            //                 output_rejects.reject_status = 'mati'
            //                 {$filterRejectOutput}
            //                 {$callbackFilterOutput}
            //         ) output
            //     "), "output.kode_numbering", "=", "ys.id_year_sequence")->
            //     leftJoin(DB::raw("(
            //             select
            //                 mastersupplier.Supplier,
            //                 act_costing.kpno ws,
            //                 act_costing.styleno,
            //                 master_plan.tgl_plan,
            //                 DATE(output_defects.updated_at) as tgl,
            //                 so_det.color,
            //                 so_det.size,
            //                 userpassword.username line,
            //                 kode_numbering,
            //                 UPPER(defect_status) as status,
            //                 CONCAT(UPPER(output_defects.defect_status), ' - ', output_defect_types.defect_type) defect_type,
            //                 output_defect_types.allocation
            //             from
            //                 output_defects_packing as output_defects
            //                 left join master_plan on master_plan.id = output_defects.master_plan_id
            //                 left join so_det on so_det.id = output_defects.so_det_id
            //                 left join so on so.id = so_det.id_so
            //                 left join act_costing on act_costing.id = so.id_cost
            //                 left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
            //                 left join userpassword on userpassword.username = output_defects.created_by
            //                 left join output_defect_types on output_defect_types.id = output_defects.defect_type_id
            //             where
            //                 output_defects.id is not null
            //                 {$filterDefectPck}
            //                 {$callbackFilterPacking}
            //         UNION ALL
            //             select
            //                 mastersupplier.Supplier,
            //                 act_costing.kpno ws,
            //                 act_costing.styleno,
            //                 master_plan.tgl_plan,
            //                 DATE(output_rfts.updated_at) as tgl,
            //                 so_det.color,
            //                 so_det.size,
            //                 userpassword.username line,
            //                 output_rfts.kode_numbering,
            //                 'RFT' as status,
            //                 'RFT',
            //                 '-'
            //             from
            //                 output_rfts_packing as output_rfts
            //                 left join master_plan on master_plan.id = output_rfts.master_plan_id
            //                 left join so_det on so_det.id = output_rfts.so_det_id
            //                 left join so on so.id = so_det.id_so
            //                 left join act_costing on act_costing.id = so.id_cost
            //                 left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
            //                 left join userpassword on userpassword.username = output_rfts.created_by
            //             where
            //                 output_rfts.id is not null
            //                 and output_rfts.status = 'NORMAL'
            //                 {$filterRftPck}
            //                 {$callbackFilterPacking}
            //         UNION ALL
            //             select
            //                 mastersupplier.Supplier,
            //                 act_costing.kpno ws,
            //                 act_costing.styleno,
            //                 master_plan.tgl_plan,
            //                 DATE(output_rejects.updated_at) as tgl,
            //                 so_det.color,
            //                 so_det.size,
            //                 userpassword.username line,
            //                 output_rejects.kode_numbering,
            //                 'REJECT' as status,
            //                 CONCAT('REJECT - ', output_defect_types.defect_type),
            //                 output_defect_types.allocation
            //             from
            //                 output_rejects_packing as output_rejects
            //                 left join master_plan on master_plan.id = output_rejects.master_plan_id
            //                 left join so_det on so_det.id = output_rejects.so_det_id
            //                 left join so on so.id = so_det.id_so
            //                 left join act_costing on act_costing.id = so.id_cost
            //                 left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
            //                 left join userpassword on userpassword.username = output_rejects.created_by
            //                 left join output_defect_types on output_defect_types.id = output_rejects.reject_type_id
            //             where
            //                 output_rejects.reject_status = 'mati'
            //                 {$filterRejectPck}
            //                 {$callbackFilterPacking}
            //         ) output_packing
            //     "), "output_packing.kode_numbering", "=", "output.kode_numbering")->
            //     leftJoin(DB::raw("(
            //             select
            //                 mastersupplier.Supplier,
            //                 act_costing.kpno ws,
            //                 act_costing.styleno,
            //                 master_plan.tgl_plan,
            //                 DATE(output_secondary_in.updated_at) as tgl_in,
            //                 DATE(output_secondary_out.updated_at) as tgl_out,
            //                 so_det.color,
            //                 so_det.size,
            //                 userpassword.username line,
            //                 output_secondary_out_defect.kode_numbering,
            //                 UPPER(output_secondary_out_defect.status) as status,
            //                 CONCAT(UPPER(output_secondary_out_defect.status), ' - ', output_defect_types.defect_type) defect_type,
            //                 output_defect_types.allocation,
            //                 output_secondary_master.secondary tipe
            //             from
            //                 output_secondary_out_defect
            //                 left join output_secondary_out on output_secondary_out.id = output_secondary_out_defect.secondary_out_id
            //                 left join output_secondary_in on output_secondary_in.id = output_secondary_out.secondary_in_id
            //                 left join output_rfts on output_rfts.id = output_secondary_in.rft_id
            //                 left join master_plan on master_plan.id = output_rfts.master_plan_id
            //                 left join so_det on so_det.id = output_rfts.so_det_id
            //                 left join so on so.id = so_det.id_so
            //                 left join act_costing on act_costing.id = so.id_cost
            //                 left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
            //                 left join userpassword on userpassword.username = output_secondary_out_defect.created_by_username
            //                 left join output_defect_types on output_defect_types.id = output_secondary_out_defect.defect_type_id
            //                 left join output_secondary_master on output_secondary_master.id = output_secondary_in.secondary_id
            //             where
            //                 output_secondary_out_defect.id is not null
            //                 {$filterDefectFinishingProses}
            //                 {$callbackFilterFinishingProses}
            //         UNION ALL
            //             select
            //                 mastersupplier.Supplier,
            //                 act_costing.kpno ws,
            //                 act_costing.styleno,
            //                 master_plan.tgl_plan,
            //                 DATE(output_secondary_in.updated_at) as tgl_in,
            //                 DATE(output_secondary_out.updated_at) as tgl_out,
            //                 so_det.color,
            //                 so_det.size,
            //                 userpassword.username line,
            //                 output_secondary_in.kode_numbering,
            //                 'RFT' as status,
            //                 'RFT',
            //                 '-',
            //                 output_secondary_master.secondary tipe
            //             from
            //                 output_secondary_in
            //                 left join output_rfts on output_rfts.id = output_secondary_in.rft_id
            //                 left join master_plan on master_plan.id = output_rfts.master_plan_id
            //                 left join so_det on so_det.id = output_rfts.so_det_id
            //                 left join so on so.id = so_det.id_so
            //                 left join act_costing on act_costing.id = so.id_cost
            //                 left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
            //                 left join userpassword on userpassword.username = output_secondary_in.created_by_username
            //                 left join output_secondary_out on output_secondary_out.secondary_in_id = output_secondary_in.id
            //                 left join output_secondary_master on output_secondary_master.id = output_secondary_in.secondary_id
            //             where
            //                 output_secondary_in.id is not null
            //                 and output_rfts.status = 'NORMAL'
            //                 {$filterRftFinishingProses}
            //                 {$callbackFilterFinishingProses}
            //         UNION ALL
            //             select
            //                 mastersupplier.Supplier,
            //                 act_costing.kpno ws,
            //                 act_costing.styleno,
            //                 master_plan.tgl_plan,
            //                 DATE(output_secondary_in.updated_at) as tgl_in,
            //                 DATE(output_secondary_out.updated_at) as tgl_out,
            //                 so_det.color,
            //                 so_det.size,
            //                 userpassword.username line,
            //                 output_secondary_out_reject.kode_numbering,
            //                 'REJECT' as status,
            //                 CONCAT('REJECT - ', output_defect_types.defect_type),
            //                 output_defect_types.allocation,
            //                 output_secondary_master.secondary tipe
            //             from
            //                 output_secondary_out_reject
            //                 left join output_secondary_out on output_secondary_out.id = output_secondary_out_reject.secondary_out_id
            //                 left join output_secondary_in on output_secondary_in.id = output_secondary_out.secondary_in_id
            //                 left join output_rfts on output_rfts.id = output_secondary_in.rft_id
            //                 left join master_plan on master_plan.id = output_rfts.master_plan_id
            //                 left join so_det on so_det.id = output_rfts.so_det_id
            //                 left join so on so.id = so_det.id_so
            //                 left join act_costing on act_costing.id = so.id_cost
            //                 left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
            //                 left join userpassword on userpassword.username = output_secondary_out_reject.created_by_username
            //                 left join output_defect_types on output_defect_types.id = output_secondary_out_reject.defect_type_id
            //                 left join output_secondary_master on output_secondary_master.id = output_secondary_in.secondary_id
            //             where
            //                 output_secondary_out_reject.status = 'mati'
            //                 {$filterRejectFinishingProses}
            //                 {$callbackFilterFinishingProses}
            //         ) output_finishing_proses
            //     "), "output_finishing_proses.kode_numbering", "=", "output.kode_numbering")->
            //     leftJoin(DB::raw("(
            //             select
            //                 mastersupplier.Supplier,
            //                 act_costing.kpno ws,
            //                 act_costing.styleno,
            //                 master_plan.tgl_plan,
            //                 DATE(output_rfts_packing_po.updated_at) as tgl,
            //                 so_det.color,
            //                 so_det.size,
            //                 userpassword.username line,
            //                 output_rfts_packing_po.kode_numbering,
            //                 'RFT' as status,
            //                 'RFT',
            //                 '-',
            //                 ppic_master_so.po
            //             from
            //                 output_rfts_packing_po
            //                 left join master_plan on master_plan.id = output_rfts_packing_po.master_plan_id
            //                 left join so_det on so_det.id = output_rfts_packing_po.so_det_id
            //                 left join so on so.id = so_det.id_so
            //                 left join act_costing on act_costing.id = so.id_cost
            //                 left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
            //                 left join userpassword on userpassword.username = output_rfts_packing_po.created_by_username
            //                 left join laravel_nds.ppic_master_so on ppic_master_so.id = output_rfts_packing_po.po_id
            //             where
            //                 output_rfts_packing_po.id is not null
            //                 and output_rfts_packing_po.status = 'NORMAL'
            //         ) output_packing_line
            //     "), "output_packing_line.kode_numbering", "=", "output.kode_numbering")->
            //     leftJoin(DB::raw("laravel_nds.stocker_input as stk"), "stk.id_qr_stocker", "=", "ys.id_qr_stocker")->
            //     leftJoin(DB::raw("laravel_nds.stocker_input as stk_bk"), function ($join) {
            //         $join->on("stk_bk.form_cut_id", "=", "ys.form_cut_id");
            //         $join->on("stk_bk.form_reject_id", "=", "ys.form_reject_id");
            //         $join->on("stk_bk.form_piece_id", "=", "ys.form_piece_id");
            //         $join->on("stk_bk.so_det_id", "=", "ys.so_det_id");
            //         $join->on(DB::raw("CAST(stk_bk.range_awal AS UNSIGNED)"), "<=", DB::raw("CAST(ys.number AS UNSIGNED)"));
            //         $join->on(DB::raw("CAST(stk_bk.range_akhir AS UNSIGNED)"), ">=", DB::raw("CAST(ys.number AS UNSIGNED)"));
            //     })->
            //     leftJoin(DB::raw("laravel_nds.loading_line as loading"), "loading.stocker_id", "=", "stk.id")->
            //     leftJoin(DB::raw("laravel_nds.loading_line as loading_bk"), "loading_bk.stocker_id", "=", "stk_bk.id")->
            //     whereRaw("
            //         ys.id is not null
            //         ".$tglLoading."
            //         ".$lineLoading."
            //         ".$statusOutput."
            //         ".$statusPacking."
            //         ".$crossLineLoading."
            //         ".$crossLineOutput."
            //         ".$crossLineOutput."
            //         ".$additionalFilter."
            //     ")->get();

            // // return Datatables::queryBuilder($outputList)->toJson();
        return Datatables::of($outputList)->toJson();
    }

    public function checkOutputQrDetailExport(Request $request) {
        ini_set("max_execution_time", 3600000);
        ini_set('memory_limit', '5120000M');

        $buyerFilterYs = "";
        $buyerFilterOutput = "";
        if ($request->buyer) {
            $buyerFilterYs = " and msb.buyer = '".$request->buyer."'";
            $buyerFilterOutput = " and mastersupplier.Supplier = '".$request->buyer."'";
        }

        $wsFilterYs = "";
        $wsFilterOutput = "";
        if ($request->ws) {
            $wsFilterYs = " and msb.id_act_cost = '".$request->ws."'";
            $wsFilterOutput = " and act_costing.id = '".$request->ws."'";
        }

        $styleFilterYs = "";
        $styleFilterOutput = "";
        if ($request->style) {
            $styleFilterYs = " and msb.styleno = '".$request->style."'";
            $styleFilterOutput = " and act_costing.styleno = '".$request->style."'";
        }

        $colorFilterYs = "";
        $colorFilterOutput = "";
        if ($request->color) {
            $colorFilterYs = " and msb.color = '".$request->color."'";
            $colorFilterOutput = " and so_det.color = '".$request->color."'";
        }

        $sizeFilterYs = "";
        $sizeFilterOutput = "";
        if ($request->size && count($request->size) > 0) {
            $sizeList = addQuotesAround(implode("\n", $request->size));

            $sizeFilterYs = " and msb.id_so_det in (".$sizeList.")";
            $sizeFilterOutput = " and so_det.id in (".$sizeList.")";
        }

        $kodeFilterYs = "";
        $kodeFilterOutput = "";
        $kodeFilterOutputFinishing = "";
        if ($request->kode && strlen($request->kode) > 0) {
            $kodeList = addQuotesAround($request->kode);

            $kodeFilterYs = " and ys.id_year_sequence in (".$kodeList.")";
            $kodeFilterOutput = " and kode_numbering in (".$kodeList.")";
            $kodeFilterOutputFinishing = " and output_secondary_in.kode_numbering in (".$kodeList.")";
        }

        $additionalFilter = "";

        $tglLoading = "";
        if ($request->tanggal_loading_awal) {
            $tglLoading .= " and COALESCE(loading.tanggal_loading, loading_bk.tanggal_loading) >= '".$request->tanggal_loading_awal."'";
        }

        if ($request->tanggal_loading_akhir) {
            $tglLoading .= " and COALESCE(loading.tanggal_loading, loading_bk.tanggal_loading) <= '".$request->tanggal_loading_akhir."'";
        }

        $lineLoading = "";
        if ($request->line_loading) {
            $lineLoading = " and COALESCE(loading.nama_line, loading_bk.nama_line) = '".$request->line_loading."'";
        }

        $tglPlan = "";
        if ($request->tanggal_plan_awal || $request->tanggal_plan_akhir) {
            if ($request->tanggal_plan_awal) {
                $tglPlan .= " and master_plan.tgl_plan >= '".$request->tanggal_plan_awal."'";
            }
            if ($request->tanggal_plan_akhir) {
                $tglPlan .= " and master_plan.tgl_plan <= '".$request->tanggal_plan_akhir."'";
            }
            $additionalFilter .= " and output.kode_numbering is not null";
        }

        // Sewing/Packing
        $tglOutput = "";
        $tglDefect = "";
        $tglReject = "";
        if ($request->tanggal_output_awal || $request->tanggal_output_akhir) {
            $tglAwalOutput = $request->tanggal_output_awal ? $request->tanggal_output_awal : date("Y-m-d");
            $tglAkhirOutput = $request->tanggal_output_akhir ? $request->tanggal_output_akhir : date("Y-m-d");

            $tglOutput = " and output_rfts.updated_at between '".$tglAwalOutput." 00:00:00' and '".$tglAkhirOutput." 23:59:59'";
            $tglDefect = " and output_defects.updated_at between '".$tglAwalOutput." 00:00:00' and '".$tglAkhirOutput." 23:59:59'";
            $tglReject = " and output_rejects.updated_at between '".$tglAwalOutput." 00:00:00' and '".$tglAkhirOutput." 23:59:59'";

            $additionalFilter .= " and output.tgl is not null and output.tgl between '".$tglAwalOutput."' and '".$tglAkhirOutput."'";
        }

        $tglOutputPck = "";
        $tglDefectPck = "";
        $tglRejectPck = "";
        if ($request->tanggal_packing_awal || $request->tanggal_packing_akhir) {
            $tglAwalPacking = $request->tanggal_packing_awal ? $request->tanggal_packing_awal : date("Y-m-d");
            $tglAkhirPacking = $request->tanggal_packing_akhir ? $request->tanggal_packing_akhir : date("Y-m-d");

            $tglOutputPck = " and output_rfts.updated_at between '".$tglAwalPacking." 00:00:00' and '".$tglAkhirPacking." 23:59:59'";
            $tglDefectPck = " and output_defects.updated_at between '".$tglAwalPacking." 00:00:00' and '".$tglAkhirPacking." 23:59:59'";
            $tglRejectPck = " and output_rejects.updated_at between '".$tglAwalPacking." 00:00:00' and '".$tglAkhirPacking." 23:59:59'";

            $additionalFilter .= " and output_packing.tgl is not null and output_packing.tgl between '".$tglAwalPacking."' and '".$tglAkhirPacking."'";
        }

        // Sewing
        $lineOutput = "";
        if ($request->line_output) {
            $lineOutput = " and userpassword.username = '".$request->line_output."'";
            $additionalFilter .= " and output.line is not null";
        }

        $statusOutput = "";
        if ($request->status_output && count($request->status_output) > 0) {
            $statusList = addQuotesAround(implode("\n", $request->status_output));

            $statusOutput = " and output.status in (".$statusList.")";
        }

        $defectOutput = "";
        if ($request->defect_output && count($request->defect_output) > 0) {
            $defectList = addQuotesAround(implode("\n", $request->defect_output));

            $defectOutput = " and output_defect_types.id in (".$defectList.")";
            $additionalFilter .= " and output.defect_type is not null";
        }

        $allocationOutput = "";
        if ($request->allocation_output && count($request->allocation_output) > 0) {
            $allocationList = addQuotesAround(implode("\n", $request->allocation_output));

            $allocationOutput = " and output_defect_types.allocation in (".$allocationList.")";
            $additionalFilter .= " and output.allocation is not null";
        }

        // Packing
        $linePacking = "";
        if ($request->line_packing) {
            $linePacking = " and userpassword.username = '".$request->line_packing."'";
            $additionalFilter .= " and output_packing.line is not null";
        }

        $statusPacking = "";
        if ($request->status_packing && count($request->status_packing) > 0) {
            $statusList = addQuotesAround(implode("\n", $request->status_packing));

            $statusPacking = " and output_packing.status in (".$statusList.")";
        }

        $defectPacking = "";
        if ($request->defect_packing && count($request->defect_packing) > 0) {
            $defectList = addQuotesAround(implode("\n", $request->defect_packing));

            $defectPacking = " and output_defect_types.id in (".$defectList.")";
            $additionalFilter .= " and output_packing.defect_type is not null";
        }

        $allocationPacking = "";
        if ($request->allocation_packing && count($request->allocation_packing) > 0) {
            $allocationList = addQuotesAround(implode("\n", $request->allocation_packing));

            $allocationPacking = " and output_defect_types.allocation in (".$allocationList.")";
            $additionalFilter .= " and output_packing.allocation is not null";
        }

        // Cross-line loading
        $crossLineLoading = "";
        if ($request->crossline_loading) {
            $crossLineLoading = " and output.line_output != output.line_loading";
            $additionalFilter .= " and output.line_output is not null and output.line_loading is not null";
        }

        // Cross-line output
        $crossLineOutput = "";
        if ($request->crossline_output) {
            $crossLineOutput = " and output.line_output != output.line_output_packing";
            $additionalFilter .= " and output.line_output is not null and output.line_output_packing is not null";
        }

        // Missmatch
        $missmatchOutput = "";
        $missmatchDefect = "";
        $missmatchReject = "";
        if ($request->missmatch_code) {
            $missmatchOutput = " and output_rfts.kode_numbering != output_rfts.no_cut_size";
            $missmatchDefect = " and output_defects.kode_numbering != output_defects.no_cut_size";
            $missmatchReject = " and output_rejects.kode_numbering != output_rejects.no_cut_size";
            $additionalFilter .= " and output.kode_numbering is not null";
        }

        // Missmatch
        $missmatchOutputPck = "";
        $missmatchDefectPck = "";
        $missmatchRejectPck = "";
        if ($request->missmatch_code_packing) {
            $missmatchOutputPck = " and output_rfts.kode_numbering != output_rfts.no_cut_size";
            $missmatchDefectPck = " and output_defects.kode_numbering != output_defects.no_cut_size";
            $missmatchRejectPck = " and output_rejects.kode_numbering != output_rejects.no_cut_size";
            $additionalFilter .= " and output_packing.kode_numbering is not null";
        }

        // Backdate
        $backDateOutput = "";
        $backDateDefect = "";
        $backDateReject = "";
        if ($request->back_date) {
            $backDateOutput = " and DATE(output_rfts.updated_at) != master_plan.tgl_plan";
            $backDateDefect = " and DATE(output_defects.updated_at) != master_plan.tgl_plan";
            $backDateReject = " and DATE(output_rejects.updated_at) != master_plan.tgl_plan";
            $additionalFilter .= " and output.tgl is not null and (output.tgl_plan != output.tgl)";
        }

        // Backdate
        $backDateOutputPck = "";
        $backDateDefectPck = "";
        $backDateRejectPck = "";
        if ($request->back_date_packing) {
            $backDateOutputPck = " and DATE(output_rfts.updated_at) != master_plan.tgl_plan";
            $backDateDefectPck = " and DATE(output_defects.updated_at) != master_plan.tgl_plan";
            $backDateRejectPck = " and DATE(output_rejects.updated_at) != master_plan.tgl_plan";
            $additionalFilter .= " and output_packing.tgl is not null and (output_packing.tgl_plan != output_packing.tgl)";
        }

        $filterYs = $buyerFilterYs."
                    ".$wsFilterYs."
                    ".$styleFilterYs."
                    ".$colorFilterYs."
                    ".$sizeFilterYs."
                    ".$kodeFilterYs;

        $filterDefectOutput = $tglPlan."
                    ".$tglDefect."
                    ".$backDateDefect."
                    ".$buyerFilterOutput."
                    ".$wsFilterOutput."
                    ".$styleFilterOutput."
                    ".$colorFilterOutput."
                    ".$sizeFilterOutput."
                    ".$kodeFilterOutput."
                    ".$lineOutput."
                    ".$defectOutput."
                    ".$allocationOutput."
                    ".$missmatchDefect."
                    ".$backDateDefect;

        $filterRftOutput = $tglPlan."
                    ".$tglOutput."
                    ".$buyerFilterOutput."
                    ".$wsFilterOutput."
                    ".$styleFilterOutput."
                    ".$colorFilterOutput."
                    ".$sizeFilterOutput."
                    ".$kodeFilterOutput."
                    ".$lineOutput."
                    ".$missmatchOutput."
                    ".$backDateOutput;

        $filterRejectOutput = $tglPlan."
                    ".$tglReject."
                    ".$buyerFilterOutput."
                    ".$wsFilterOutput."
                    ".$styleFilterOutput."
                    ".$colorFilterOutput."
                    ".$sizeFilterOutput."
                    ".$kodeFilterOutput."
                    ".$lineOutput."
                    ".$defectOutput."
                    ".$allocationOutput."
                    ".$missmatchReject."
                    ".$backDateReject;

        $filterDefectPck = $tglPlan."
                    ".$tglDefectPck."
                    ".$buyerFilterOutput."
                    ".$wsFilterOutput."
                    ".$styleFilterOutput."
                    ".$colorFilterOutput."
                    ".$sizeFilterOutput."
                    ".$kodeFilterOutput."
                    ".$linePacking."
                    ".$lineOutput."
                    ".$defectPacking."
                    ".$allocationPacking."
                    ".$missmatchDefectPck."
                    ".$backDateDefectPck;

        $filterRftPck = $tglPlan."
                    ".$tglOutputPck."
                    ".$buyerFilterOutput."
                    ".$wsFilterOutput."
                    ".$styleFilterOutput."
                    ".$colorFilterOutput."
                    ".$sizeFilterOutput."
                    ".$kodeFilterOutput."
                    ".$linePacking."
                    ".$lineOutput."
                    ".$missmatchOutputPck."
                    ".$backDateOutputPck;

        $filterRejectPck = $tglPlan."
                    ".$tglRejectPck."
                    ".$buyerFilterOutput."
                    ".$wsFilterOutput."
                    ".$styleFilterOutput."
                    ".$colorFilterOutput."
                    ".$sizeFilterOutput."
                    ".$kodeFilterOutput."
                    ".$linePacking."
                    ".$lineOutput."
                    ".$defectPacking."
                    ".$allocationPacking."
                    ".$missmatchRejectPck."
                    ".$backDateRejectPck;

        $filterDefectFinishingProses = $tglPlan."
                    ".$buyerFilterOutput."
                    ".$wsFilterOutput."
                    ".$styleFilterOutput."
                    ".$colorFilterOutput."
                    ".$sizeFilterOutput."
                    ".$kodeFilterOutputFinishing."
                    ".$lineOutput."
                    ".$defectOutput."
                    ".$allocationOutput;

        $filterRftFinishingProses = $tglPlan."
                    ".$buyerFilterOutput."
                    ".$wsFilterOutput."
                    ".$styleFilterOutput."
                    ".$colorFilterOutput."
                    ".$sizeFilterOutput."
                    ".$kodeFilterOutputFinishing."
                    ".$lineOutput;

        $filterRejectFinishingProses = $tglPlan."
                    ".$buyerFilterOutput."
                    ".$wsFilterOutput."
                    ".$styleFilterOutput."
                    ".$colorFilterOutput."
                    ".$sizeFilterOutput."
                    ".$kodeFilterOutputFinishing."
                    ".$lineOutput."
                    ".$defectOutput."
                    ".$allocationOutput;

        $filterPackingLine = $buyerFilterOutput."
                    ".$wsFilterOutput."
                    ".$styleFilterOutput."
                    ".$colorFilterOutput."
                    ".$sizeFilterOutput."
                    ".$kodeFilterOutput;

        // Callback
        $callbackFilterYs = "";
        if (!trim(str_replace("\n", "", $filterYs)) && !trim(str_replace("\n", "", $filterDefectOutput)) && !trim(str_replace("\n", "", $filterRftOutput)) && !trim(str_replace("\n", "", $filterRejectOutput)) && !trim(str_replace("\n", "", $filterDefectPck)) && !trim(str_replace("\n", "", $filterRftPck)) && !trim(str_replace("\n", "", $filterRejectPck))) {
            $callbackFilterYs = " and DATE(ys.updated_at) > CURRENT_DATE()";
        }

        $callbackFilterOutput = "";
        if (!trim(str_replace("\n", "", $filterRftOutput)) && !trim(str_replace("\n", "", $filterDefectOutput)) && !trim(str_replace("\n", "", $filterRejectOutput))) {
            $callbackFilterOutput = " and master_plan.tgl_plan > CURRENT_DATE()";
        }

        $callbackFilterPacking = "";
        if (!trim(str_replace("\n", "", $filterRftPck)) && !trim(str_replace("\n", "", $filterDefectPck)) && !trim(str_replace("\n", "", $filterRejectPck))) {
            $callbackFilterPacking = " and master_plan.tgl_plan > CURRENT_DATE()";
        }

        $callbackFilterFinishingProses = "";
        if (!trim(str_replace("\n", "", $filterRftFinishingProses))  && !trim(str_replace("\n", "", $filterDefectFinishingProses))  && !trim(str_replace("\n", "", $filterRejectFinishingProses))) {
            $callbackFilterFinishingProses = " and master_plan.tgl_plan > CURRENT_DATE()";
        }

        $callbackFilterPackingLine = "";
        if (!trim(str_replace("\n", "", $filterPackingLine))) {
            $callbackFilterPackingLine = " and master_plan.tgl_plan > CURRENT_DATE()";
        }

        // New Filter Callback
        $outputQuery = "";
        $outputPackingQuery = "";
        $outputFinishingProsesgQuery = "";

        $filterOutput = trim(str_replace("\n", "", $tglOutput)) || trim(str_replace("\n", "", $tglDefect)) || trim(str_replace("\n", "", $tglReject)) ||
            trim(str_replace("\n", "", $lineOutput)) ||
            trim(str_replace("\n", "", $defectOutput)) ||
            trim(str_replace("\n", "", $allocationOutput)) ||
            trim(str_replace("\n", "", $missmatchDefect)) ||
            trim(str_replace("\n", "", $backDateDefect)) ||
            trim(str_replace("\n", "", $missmatchOutput)) ||
            trim(str_replace("\n", "", $backDateOutput)) ||
            trim(str_replace("\n", "", $missmatchReject)) ||
            trim(str_replace("\n", "", $backDateReject));
        $filterPacking = trim(str_replace("\n", "", $tglOutputPck)) || trim(str_replace("\n", "", $tglDefectPck)) || trim(str_replace("\n", "", $tglRejectPck)) ||
            trim(str_replace("\n", "", $linePacking)) ||
            trim(str_replace("\n", "", $defectPacking)) ||
            trim(str_replace("\n", "", $allocationPacking)) ||
            trim(str_replace("\n", "", $missmatchDefectPck)) ||
            trim(str_replace("\n", "", $backDateDefectPck)) ||
            trim(str_replace("\n", "", $missmatchOutputPck)) ||
            trim(str_replace("\n", "", $backDateOutputPck)) ||
            trim(str_replace("\n", "", $missmatchRejectPck)) ||
            trim(str_replace("\n", "", $backDateRejectPck));

        if ($filterOutput || $filterPacking) {
            $callbackFilterOutput = "";
            $callbackFilterPacking = "";
            $callbackFilterFinishingProses = "";
            $callbackFilterPackingLine = "";

            // Output
            if ($filterOutput) {
                $outputQuery = "
                        select
                            kode_numbering kode_n
                        from
                            output_defects
                            left join master_plan on master_plan.id = output_defects.master_plan_id
                            left join so_det on so_det.id = output_defects.so_det_id
                            left join so on so.id = so_det.id_so
                            left join act_costing on act_costing.id = so.id_cost
                            left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
                            left join user_sb_wip on user_sb_wip.id = output_defects.created_by
                            left join userpassword on userpassword.line_id = user_sb_wip.line_id
                            left join output_defect_types on output_defect_types.id = output_defects.defect_type_id
                        where
                            output_defects.id is not null
                            {$filterDefectOutput}
                            {$callbackFilterOutput}
                    UNION ALL
                        select
                            kode_numbering kode_n
                        from
                            output_rfts
                            left join master_plan on master_plan.id = output_rfts.master_plan_id
                            left join so_det on so_det.id = output_rfts.so_det_id
                            left join so on so.id = so_det.id_so
                            left join act_costing on act_costing.id = so.id_cost
                            left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
                            left join user_sb_wip on user_sb_wip.id = output_rfts.created_by
                            left join userpassword on userpassword.line_id = user_sb_wip.line_id
                        where
                            output_rfts.id is not null
                            AND output_rfts.status = 'NORMAL'
                            {$filterRftOutput}
                            {$callbackFilterOutput}
                    UNION ALL
                        select
                            kode_numbering kode_n
                        from
                            output_rejects
                            left join master_plan on master_plan.id = output_rejects.master_plan_id
                            left join so_det on so_det.id = output_rejects.so_det_id
                            left join so on so.id = so_det.id_so
                            left join act_costing on act_costing.id = so.id_cost
                            left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
                            left join user_sb_wip on user_sb_wip.id = output_rejects.created_by
                            left join userpassword on userpassword.line_id = user_sb_wip.line_id
                            left join output_defect_types on output_defect_types.id = output_rejects.reject_type_id
                        where
                            output_rejects.reject_status = 'mati'
                            {$filterRejectOutput}
                            {$callbackFilterOutput}
                ";

                $callbackFilterPacking .= " and exists (
                        SELECT
                            1
                        FROM (
                            ".$outputQuery ."
                        ) k where k.kode_n = kode_numbering
                    )";
                $callbackFilterFinishingProses .=  " and exists (
                        SELECT
                            1
                        FROM (
                            ".$outputQuery ."
                        ) k where k.kode_n = output_secondary_in.kode_numbering
                    )";
                $callbackFilterPackingLine .= " and exists (
                    SELECT
                        1
                    FROM (
                        ".$outputQuery ."
                    ) k where k.kode_n = output_rfts_packing_po.kode_numbering
                )";
            }

            // Output Packing
            if ($filterPacking) {
                $outputPackingQuery = "
                        select
                            kode_numbering kode_n
                        from
                            output_defects_packing as output_defects
                            left join master_plan on master_plan.id = output_defects.master_plan_id
                            left join so_det on so_det.id = output_defects.so_det_id
                            left join so on so.id = so_det.id_so
                            left join act_costing on act_costing.id = so.id_cost
                            left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
                            left join userpassword on userpassword.username = output_defects.created_by
                            left join output_defect_types on output_defect_types.id = output_defects.defect_type_id
                        where
                            output_defects.id is not null
                            {$filterDefectPck}
                            {$callbackFilterPacking}
                    UNION ALL
                        select
                            kode_numbering kode_n
                        from
                            output_rfts_packing as output_rfts
                            left join master_plan on master_plan.id = output_rfts.master_plan_id
                            left join so_det on so_det.id = output_rfts.so_det_id
                            left join so on so.id = so_det.id_so
                            left join act_costing on act_costing.id = so.id_cost
                            left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
                            left join userpassword on userpassword.username = output_rfts.created_by
                        where
                            output_rfts.id is not null
                            and output_rfts.status = 'NORMAL'
                            {$filterRftPck}
                            {$callbackFilterPacking}
                    UNION ALL
                        select
                            kode_numbering kode_n
                        from
                            output_rejects_packing as output_rejects
                            left join master_plan on master_plan.id = output_rejects.master_plan_id
                            left join so_det on so_det.id = output_rejects.so_det_id
                            left join so on so.id = so_det.id_so
                            left join act_costing on act_costing.id = so.id_cost
                            left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
                            left join userpassword on userpassword.username = output_rejects.created_by
                            left join output_defect_types on output_defect_types.id = output_rejects.reject_type_id
                        where
                            output_rejects.reject_status = 'mati'
                            {$filterRejectPck}
                            {$callbackFilterPacking}
                ";

                $callbackFilterOutput .=" and exists (
                        SELECT
                            1
                        FROM (
                            ".$outputPackingQuery ."
                        ) k where k.kode_n = kode_numbering
                    )";
                $callbackFilterFinishingProses .= " and exists (
                        SELECT
                            1
                        FROM (
                            ".$outputPackingQuery ."
                        ) k where k.kode_n = output_secondary_in.kode_numbering
                    )";
                $callbackFilterPackingLine .= " and exists (
                        SELECT
                            1
                        FROM (
                            ".$outputPackingQuery ."
                        ) k where k.kode_n = output_rfts_packing_po.kode_numbering
                    )";
            }
        }
        // End New Filter Callback

        $data = DB::connection("mysql_sb")->table(DB::raw("
            (
                select
                    ys.*,
                    msb.buyer,
                    msb.ws,
                    msb.styleno,
                    msb.color
                from
                    laravel_nds.year_sequence as ys
                    left join laravel_nds.master_sb_ws as msb on msb.id_so_det = ys.so_det_id
                where
                    ys.id is not null
                    ".$filterYs."
                    ".$callbackFilterYs."
            ) as ys
        "))->selectRaw("
            COALESCE(output.kode_numbering, output_packing.kode_numbering, id_year_sequence) kode,
            COALESCE(output.Supplier, ys.buyer) buyer,
            COALESCE(output.ws, ys.ws) ws,
            COALESCE(output.styleno, ys.styleno) style,
            COALESCE(output.color, ys.color) color,
            COALESCE(output.size, ys.size) size,
            COALESCE(stk.id_qr_stocker, stk_bk.id_qr_stocker) as stocker,
            COALESCE(loading.nama_line, loading_bk.nama_line) as line_loading,
            COALESCE(loading.tanggal_loading, loading_bk.tanggal_loading) as tanggal_loading,
            output.tgl_plan tanggal_plan,
            output.tgl tanggal_output,
            output.line line_output,
            output.status status_output,
            output.defect_type as defect_output,
            output.allocation as allocation_output,
            output_packing.tgl tanggal_output_packing,
            output_packing.line line_output_packing,
            output_packing.status status_output_packing,
            output_packing.defect_type as defect_output_packing,
            output_packing.allocation as allocation_output_packing,
            output_finishing_proses.tipe tipe_finishing_proses,
            output_finishing_proses.tgl_in tanggal_in_finishing_proses,
            output_finishing_proses.tgl_out tanggal_out_finishing_proses,
            output_finishing_proses.line line_finishing_proses,
            output_finishing_proses.status status_finishing_proses,
            output_finishing_proses.defect_type defect_finishing_proses,
            output_finishing_proses.allocation allocation_finishing_proses,
            output_packing_line.tgl tanggal_packing_line,
            output_packing_line.line line_packing_line,
            output_packing_line.po po_packing_line
        ")->leftJoin(DB::raw("(
                select
                    mastersupplier.Supplier,
                    act_costing.kpno ws,
                    act_costing.styleno,
                    master_plan.tgl_plan,
                    DATE(output_defects.updated_at) as tgl,
                    so_det.color,
                    so_det.size,
                    userpassword.username line,
                    kode_numbering,
                    UPPER(defect_status) as status,
                    CONCAT(UPPER(output_defects.defect_status), ' - ', output_defect_types.defect_type) defect_type,
                    output_defect_types.allocation
                from
                    output_defects
                    left join master_plan on master_plan.id = output_defects.master_plan_id
                    left join so_det on so_det.id = output_defects.so_det_id
                    left join so on so.id = so_det.id_so
                    left join act_costing on act_costing.id = so.id_cost
                    left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
                    left join user_sb_wip on user_sb_wip.id = output_defects.created_by
                    left join userpassword on userpassword.line_id = user_sb_wip.line_id
                    left join output_defect_types on output_defect_types.id = output_defects.defect_type_id
                where
                    output_defects.id is not null
                    {$filterDefectOutput}
                    {$callbackFilterOutput}
            UNION ALL
                select
                    mastersupplier.Supplier,
                    act_costing.kpno ws,
                    act_costing.styleno,
                    master_plan.tgl_plan,
                    DATE(output_rfts.updated_at) as tgl,
                    so_det.color,
                    so_det.size,
                    userpassword.username line,
                    output_rfts.kode_numbering,
                    'RFT' as status,
                    'RFT',
                    ''
                from
                    output_rfts
                    left join master_plan on master_plan.id = output_rfts.master_plan_id
                    left join so_det on so_det.id = output_rfts.so_det_id
                    left join so on so.id = so_det.id_so
                    left join act_costing on act_costing.id = so.id_cost
                    left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
                    left join user_sb_wip on user_sb_wip.id = output_rfts.created_by
                    left join userpassword on userpassword.line_id = user_sb_wip.line_id
                where
                    output_rfts.id is not null
                    AND output_rfts.status = 'NORMAL'
                    {$filterRftOutput}
                    {$callbackFilterOutput}
            UNION ALL
                select
                    mastersupplier.Supplier,
                    act_costing.kpno ws,
                    act_costing.styleno,
                    master_plan.tgl_plan,
                    DATE(output_rejects.updated_at) as tgl,
                    so_det.color,
                    so_det.size,
                    userpassword.username line,
                    output_rejects.kode_numbering,
                    'REJECT' as status,
                    CONCAT('REJECT - ', output_defect_types.defect_type),
                    output_defect_types.allocation
                from
                    output_rejects
                    left join master_plan on master_plan.id = output_rejects.master_plan_id
                    left join so_det on so_det.id = output_rejects.so_det_id
                    left join so on so.id = so_det.id_so
                    left join act_costing on act_costing.id = so.id_cost
                    left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
                    left join user_sb_wip on user_sb_wip.id = output_rejects.created_by
                    left join userpassword on userpassword.line_id = user_sb_wip.line_id
                    left join output_defect_types on output_defect_types.id = output_rejects.reject_type_id
                where
                    output_rejects.reject_status = 'mati'
                    {$filterRejectOutput}
                    {$callbackFilterOutput}
            ) output
        "), "output.kode_numbering", "=", "ys.id_year_sequence")->
        leftJoin(DB::raw("(
                select
                    mastersupplier.Supplier,
                    act_costing.kpno ws,
                    act_costing.styleno,
                    master_plan.tgl_plan,
                    DATE(output_defects.updated_at) as tgl,
                    so_det.color,
                    so_det.size,
                    userpassword.username line,
                    kode_numbering,
                    UPPER(defect_status) as status,
                    CONCAT(UPPER(output_defects.defect_status), ' - ', output_defect_types.defect_type) defect_type,
                    output_defect_types.allocation
                from
                    output_defects_packing as output_defects
                    left join master_plan on master_plan.id = output_defects.master_plan_id
                    left join so_det on so_det.id = output_defects.so_det_id
                    left join so on so.id = so_det.id_so
                    left join act_costing on act_costing.id = so.id_cost
                    left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
                    left join userpassword on userpassword.username = output_defects.created_by
                    left join output_defect_types on output_defect_types.id = output_defects.defect_type_id
                where
                    output_defects.id is not null
                    {$filterDefectPck}
                    {$callbackFilterPacking}
            UNION ALL
                select
                    mastersupplier.Supplier,
                    act_costing.kpno ws,
                    act_costing.styleno,
                    master_plan.tgl_plan,
                    DATE(output_rfts.updated_at) as tgl,
                    so_det.color,
                    so_det.size,
                    userpassword.username line,
                    output_rfts.kode_numbering,
                    'RFT' as status,
                    'RFT',
                    ''
                from
                    output_rfts_packing as output_rfts
                    left join master_plan on master_plan.id = output_rfts.master_plan_id
                    left join so_det on so_det.id = output_rfts.so_det_id
                    left join so on so.id = so_det.id_so
                    left join act_costing on act_costing.id = so.id_cost
                    left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
                    left join userpassword on userpassword.username = output_rfts.created_by
                where
                    output_rfts.id is not null
                    and output_rfts.status = 'NORMAL'
                    {$filterRftPck}
                    {$callbackFilterPacking}
            UNION ALL
                select
                    mastersupplier.Supplier,
                    act_costing.kpno ws,
                    act_costing.styleno,
                    master_plan.tgl_plan,
                    DATE(output_rejects.updated_at) as tgl,
                    so_det.color,
                    so_det.size,
                    userpassword.username line,
                    output_rejects.kode_numbering,
                    'REJECT' as status,
                    CONCAT('REJECT - ', output_defect_types.defect_type),
                    output_defect_types.allocation
                from
                    output_rejects_packing as output_rejects
                    left join master_plan on master_plan.id = output_rejects.master_plan_id
                    left join so_det on so_det.id = output_rejects.so_det_id
                    left join so on so.id = so_det.id_so
                    left join act_costing on act_costing.id = so.id_cost
                    left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
                    left join userpassword on userpassword.username = output_rejects.created_by
                    left join output_defect_types on output_defect_types.id = output_rejects.reject_type_id
                where
                    output_rejects.reject_status = 'mati'
                    {$filterRejectPck}
                    {$callbackFilterPacking}
            ) output_packing
        "), "output_packing.kode_numbering", "=", "output.kode_numbering")->
        leftJoin(DB::raw("(
                select
                    mastersupplier.Supplier,
                    act_costing.kpno ws,
                    act_costing.styleno,
                    master_plan.tgl_plan,
                    DATE(output_secondary_in.updated_at) as tgl_in,
                    DATE(output_secondary_out.updated_at) as tgl_out,
                    so_det.color,
                    so_det.size,
                    userpassword.username line,
                    output_secondary_out_defect.kode_numbering,
                    UPPER(output_secondary_out_defect.status) as status,
                    CONCAT(UPPER(output_secondary_out_defect.status), ' - ', output_defect_types.defect_type) defect_type,
                    output_defect_types.allocation,
                    output_secondary_master.secondary tipe
                from
                    output_secondary_out_defect
                    left join output_secondary_out on output_secondary_out.id = output_secondary_out_defect.secondary_out_id
                    left join output_secondary_in on output_secondary_in.id = output_secondary_out.secondary_in_id
                    left join output_rfts on output_rfts.id = output_secondary_in.rft_id
                    left join master_plan on master_plan.id = output_rfts.master_plan_id
                    left join so_det on so_det.id = output_rfts.so_det_id
                    left join so on so.id = so_det.id_so
                    left join act_costing on act_costing.id = so.id_cost
                    left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
                    left join userpassword on userpassword.username = output_secondary_out_defect.created_by_username
                    left join output_defect_types on output_defect_types.id = output_secondary_out_defect.defect_type_id
                    left join output_secondary_master on output_secondary_master.id = output_secondary_in.secondary_id
                where
                    output_secondary_out_defect.id is not null
                    {$filterDefectFinishingProses}
                    {$callbackFilterFinishingProses}
            UNION ALL
                select
                    mastersupplier.Supplier,
                    act_costing.kpno ws,
                    act_costing.styleno,
                    master_plan.tgl_plan,
                    DATE(output_secondary_in.updated_at) as tgl_in,
                    DATE(output_secondary_out.updated_at) as tgl_out,
                    so_det.color,
                    so_det.size,
                    userpassword.username line,
                    output_secondary_in.kode_numbering,
                    'RFT' as status,
                    'RFT',
                    '',
                    output_secondary_master.secondary tipe
                from
                    output_secondary_in
                    left join output_rfts on output_rfts.id = output_secondary_in.rft_id
                    left join master_plan on master_plan.id = output_rfts.master_plan_id
                    left join so_det on so_det.id = output_rfts.so_det_id
                    left join so on so.id = so_det.id_so
                    left join act_costing on act_costing.id = so.id_cost
                    left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
                    left join userpassword on userpassword.username = output_secondary_in.created_by_username
                    left join output_secondary_out on output_secondary_out.secondary_in_id = output_secondary_in.id
                    left join output_secondary_master on output_secondary_master.id = output_secondary_in.secondary_id
                where
                    output_secondary_in.id is not null
                    and output_rfts.status = 'NORMAL'
                    {$filterRftFinishingProses}
                    {$callbackFilterFinishingProses}
            UNION ALL
                select
                    mastersupplier.Supplier,
                    act_costing.kpno ws,
                    act_costing.styleno,
                    master_plan.tgl_plan,
                    DATE(output_secondary_in.updated_at) as tgl_in,
                    DATE(output_secondary_out.updated_at) as tgl_out,
                    so_det.color,
                    so_det.size,
                    userpassword.username line,
                    output_secondary_out_reject.kode_numbering,
                    'REJECT' as status,
                    CONCAT('REJECT - ', output_defect_types.defect_type),
                    output_defect_types.allocation,
                    output_secondary_master.secondary tipe
                from
                    output_secondary_out_reject
                    left join output_secondary_out on output_secondary_out.id = output_secondary_out_reject.secondary_out_id
                    left join output_secondary_in on output_secondary_in.id = output_secondary_out.secondary_in_id
                    left join output_rfts on output_rfts.id = output_secondary_in.rft_id
                    left join master_plan on master_plan.id = output_rfts.master_plan_id
                    left join so_det on so_det.id = output_rfts.so_det_id
                    left join so on so.id = so_det.id_so
                    left join act_costing on act_costing.id = so.id_cost
                    left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
                    left join userpassword on userpassword.username = output_secondary_out_reject.created_by_username
                    left join output_defect_types on output_defect_types.id = output_secondary_out_reject.defect_type_id
                    left join output_secondary_master on output_secondary_master.id = output_secondary_in.secondary_id
                where
                    output_secondary_out_reject.status = 'mati'
                    {$filterRejectFinishingProses}
                    {$callbackFilterFinishingProses}
            ) output_finishing_proses
        "), "output_finishing_proses.kode_numbering", "=", "output.kode_numbering")->
        leftJoin(DB::raw("(
                select
                    mastersupplier.Supplier,
                    act_costing.kpno ws,
                    act_costing.styleno,
                    master_plan.tgl_plan,
                    DATE(output_rfts_packing_po.updated_at) as tgl,
                    so_det.color,
                    so_det.size,
                    userpassword.username line,
                    output_rfts_packing_po.kode_numbering,
                    'RFT' as status,
                    'RFT',
                    '',
                    ppic_master_so.po
                from
                    output_rfts_packing_po
                    left join master_plan on master_plan.id = output_rfts_packing_po.master_plan_id
                    left join so_det on so_det.id = output_rfts_packing_po.so_det_id
                    left join so on so.id = so_det.id_so
                    left join act_costing on act_costing.id = so.id_cost
                    left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
                    left join userpassword on userpassword.username = output_rfts_packing_po.created_by_username
                    left join laravel_nds.ppic_master_so on ppic_master_so.id = output_rfts_packing_po.po_id
                where
                    output_rfts_packing_po.id is not null
                    and output_rfts_packing_po.status = 'NORMAL'
            ) output_packing_line
        "), "output_packing_line.kode_numbering", "=", "output.kode_numbering")->
        leftJoin(DB::raw("laravel_nds.stocker_input as stk"), "stk.id_qr_stocker", "=", "ys.id_qr_stocker")->
        leftJoin(DB::raw("laravel_nds.stocker_input as stk_bk"), function ($join) {
            $join->on("stk_bk.form_cut_id", "=", "ys.form_cut_id");
            $join->on("stk_bk.form_reject_id", "=", "ys.form_reject_id");
            $join->on("stk_bk.form_piece_id", "=", "ys.form_piece_id");
            $join->on("stk_bk.so_det_id", "=", "ys.so_det_id");
            $join->on(DB::raw("CAST(stk_bk.range_awal AS UNSIGNED)"), "<=", DB::raw("CAST(ys.number AS UNSIGNED)"));
            $join->on(DB::raw("CAST(stk_bk.range_akhir AS UNSIGNED)"), ">=", DB::raw("CAST(ys.number AS UNSIGNED)"));
        })->
        leftJoin(DB::raw("laravel_nds.loading_line as loading"), "loading.stocker_id", "=", "stk.id")->
        leftJoin(DB::raw("laravel_nds.loading_line as loading_bk"), "loading_bk.stocker_id", "=", "stk_bk.id")->
        whereRaw("
            ys.id is not null
            ".$tglLoading."
            ".$lineLoading."
            ".$statusOutput."
            ".$statusPacking."
            ".$crossLineLoading."
            ".$crossLineOutput."
            ".$crossLineOutput."
            ".$additionalFilter."
        ")->
        orderBy("ys.id_year_sequence")->
        toSql();

        $data = DB::connection("mysql_sb")->table(DB::raw("
            (
                    SELECT
                        kode_numbering,

                        MAX(Supplier) AS Supplier,
                        MAX(ws) AS ws,
                        MAX(styleno) AS style,
                        MAX(color) AS color,
                        MAX(size) AS size,
                        MIN(tgl_plan) AS tanggal_plan,

                        -- OUTPUT (SEWING DEFECT)
                        MAX(tgl) AS tanggal_output,
                        MAX(line) AS line_output,
                        MAX(status) AS status_output,
                        MAX(defect_type) AS defect_output,
                        MAX(allocation) AS allocation_output,

                        -- OUTPUT PACKING
                        MAX(pck_tgl) AS tanggal_output_packing,
                        MAX(pck_line) AS line_output_packing,
                        MAX(pck_status) AS status_output_packing,
                        MAX(pck_defect_type) AS defect_output_packing,
                        MAX(pck_allocation) AS allocation_output_packing,

                        -- STOCKER & LOADING
                        MAX(COALESCE(stk_id_qr_stocker, stk_bk_id_qr_stocker)) AS stocker,
                        MAX(COALESCE(line_loading, line_loading_bk)) AS line_loading,
                        MAX(COALESCE(tanggal_loading, tanggal_loading_bk)) AS tanggal_loading,

                        -- FINISHING PROSES
                        MAX(fp_tipe) AS tipe_finishing_proses,
                        MAX(fp_tgl_in) AS tanggal_in_finishing_proses,
                        MAX(fp_tgl_out) AS tanggal_out_finishing_proses,
                        MAX(fp_line) AS line_finishing_proses,
                        MAX(fp_status) AS status_finishing_proses,
                        MAX(fp_defect_type) AS defect_finishing_proses,
                        MAX(fp_allocation) AS allocation_finishing_proses,

                        -- PACKING LINE
                        MAX(apl_tgl) AS tanggal_packing_line,
                        MAX(apl_line) AS line_packing_line,
                        MAX(apl_po) AS po_packing_line,

                        GROUP_CONCAT(DISTINCT COALESCE(id_year_sequence)) id_year_sequence

                    FROM (

                        -- DEFECT SEWING --
                        select
                                mastersupplier.Supplier,
                                act_costing.kpno ws,
                                act_costing.styleno,
                                master_plan.tgl_plan,
                                DATE(output_defects.updated_at) as tgl,
                                so_det.color,
                                so_det.size,
                                userpassword.username line,
                                kode_numbering,
                                UPPER(defect_status) as status,
                                CONCAT(UPPER(output_defects.defect_status), ' - ', output_defect_types.defect_type) defect_type,
                                output_defect_types.allocation,
                                null as pck_tgl, null as pck_line, null as pck_status, null as pck_defect_type, null as pck_allocation,
                                null as fp_tipe, null as fp_tgl_in, null as fp_tgl_out, null as fp_line, null as fp_status, null as fp_defect_type, null as fp_allocation,
                                null as apl_tgl, null as apl_line, null as apl_po,
                                null as id_year_sequence,
                                null as stk_id_qr_stocker, null as stk_bk_id_qr_stocker,
                                null as line_loading, null as tanggal_loading,
                                null as line_loading_bk, null as tanggal_loading_bk
                        from output_defects
                        left join master_plan on master_plan.id = output_defects.master_plan_id
                        left join so_det on so_det.id = output_defects.so_det_id
                        left join so on so.id = so_det.id_so
                        left join act_costing on act_costing.id = so.id_cost
                        left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
                        left join user_sb_wip on user_sb_wip.id = output_defects.created_by
                        left join userpassword on userpassword.line_id = user_sb_wip.line_id
                        left join output_defect_types on output_defect_types.id = output_defects.defect_type_id
                        where output_defects.id is not null
                        {$filterDefectOutput}
                        {$callbackFilterOutput}
                        UNION ALL

                        -- RFT SEWING --
                        select
                                mastersupplier.Supplier,
                                act_costing.kpno ws,
                                act_costing.styleno,
                                master_plan.tgl_plan,
                                DATE(output_rfts.updated_at) as tgl,
                                so_det.color,
                                so_det.size,
                                userpassword.username line,
                                output_rfts.kode_numbering,
                                'RFT' as status,
                                'RFT',
                                '-',
                                null, null, null, null, null,
                                null, null, null, null, null, null, null,
                                null, null, null,
                                null,
                                null, null,
                                null, null,
                                null, null
                        from output_rfts
                        left join master_plan on master_plan.id = output_rfts.master_plan_id
                        left join so_det on so_det.id = output_rfts.so_det_id
                        left join so on so.id = so_det.id_so
                        left join act_costing on act_costing.id = so.id_cost
                        left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
                        left join user_sb_wip on user_sb_wip.id = output_rfts.created_by
                        left join userpassword on userpassword.line_id = user_sb_wip.line_id
                        where output_rfts.id is not null
                        AND output_rfts.status = 'NORMAL'
                        {$filterRftOutput}
                        {$callbackFilterOutput}
                        UNION ALL

                        -- REJECT SEWING --
                        select
                                mastersupplier.Supplier,
                                act_costing.kpno ws,
                                act_costing.styleno,
                                master_plan.tgl_plan,
                                DATE(output_rejects.updated_at) as tgl,
                                so_det.color,
                                so_det.size,
                                userpassword.username line,
                                output_rejects.kode_numbering,
                                'REJECT' as status,
                                CONCAT('REJECT - ', output_defect_types.defect_type),
                                output_defect_types.allocation,
                                null, null, null, null, null,
                                null, null, null, null, null, null, null,
                                null, null, null,
                                null,
                                null, null,
                                null, null,
                                null, null
                        from output_rejects
                        left join master_plan on master_plan.id = output_rejects.master_plan_id
                        left join so_det on so_det.id = output_rejects.so_det_id
                        left join so on so.id = so_det.id_so
                        left join act_costing on act_costing.id = so.id_cost
                        left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
                        left join user_sb_wip on user_sb_wip.id = output_rejects.created_by
                        left join userpassword on userpassword.line_id = user_sb_wip.line_id
                        left join output_defect_types on output_defect_types.id = output_rejects.reject_type_id
                        where output_rejects.reject_status = 'mati'
                        {$filterRejectOutput}
                        {$callbackFilterOutput}
                        UNION ALL

                        -- DEFECT PACKING --
                        select
                                mastersupplier.Supplier,
                                act_costing.kpno ws,
                                act_costing.styleno,
                                null tgl_plan,
                                null, null, null, null,
                                kode_numbering,
                                null, null, null,
                                DATE(output_defects.updated_at) as pck_tgl,
                                userpassword.username pck_line,
                                UPPER(defect_status) as pck_status,
                                CONCAT(UPPER(output_defects.defect_status), ' - ', output_defect_types.defect_type) pck_defect_type,
                                output_defect_types.allocation as pck_allocation,
                                null, null, null, null, null, null, null,
                                null, null, null,
                                null,
                                null, null,
                                null, null,
                                null, null
                        from output_defects_packing as output_defects
                        left join master_plan on master_plan.id = output_defects.master_plan_id
                        left join so_det on so_det.id = output_defects.so_det_id
                        left join so on so.id = so_det.id_so
                        left join act_costing on act_costing.id = so.id_cost
                        left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
                        left join userpassword on userpassword.username = output_defects.created_by
                        left join output_defect_types on output_defect_types.id = output_defects.defect_type_id
                        where output_defects.id is not null
                        {$filterDefectPck}
                        {$callbackFilterPacking}
                        UNION ALL

                        -- RFT PACKING --
                        select
                                mastersupplier.Supplier,
                                act_costing.kpno ws,
                                act_costing.styleno,
                                null tgl_plan,
                                null, null, null, null,
                                output_rfts.kode_numbering,
                                null, null, null,
                                DATE(output_rfts.updated_at) as pck_tgl,
                                userpassword.username pck_line,
                                'RFT' as pck_status,
                                'RFT' as pck_defect_type,
                                '-' as pck_allocation,
                                null, null, null, null, null, null, null,
                                null, null, null,
                                null,
                                null, null,
                                null, null,
                                null, null
                        from output_rfts_packing as output_rfts
                        left join master_plan on master_plan.id = output_rfts.master_plan_id
                        left join so_det on so_det.id = output_rfts.so_det_id
                        left join so on so.id = so_det.id_so
                        left join act_costing on act_costing.id = so.id_cost
                        left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
                        left join userpassword on userpassword.username = output_rfts.created_by
                        where output_rfts.id is not null
                        and output_rfts.status = 'NORMAL'
                        {$filterRftPck}
                        {$callbackFilterPacking}
                        UNION ALL

                        -- REJECT PACKING --
                        select
                                mastersupplier.Supplier,
                                act_costing.kpno ws,
                                act_costing.styleno,
                                null tgl_plan,
                                null, null, null, null,
                                output_rejects.kode_numbering,
                                null, null, null,
                                DATE(output_rejects.updated_at) as pck_tgl,
                                userpassword.username pck_line,
                                'REJECT' as pck_status,
                                CONCAT('REJECT - ', output_defect_types.defect_type) as pck_defect_type,
                                output_defect_types.allocation as pck_allocation,
                                null, null, null, null, null, null, null,
                                null, null, null,
                                null,
                                null, null,
                                null, null,
                                null, null
                        from output_rejects_packing as output_rejects
                        left join master_plan on master_plan.id = output_rejects.master_plan_id
                        left join so_det on so_det.id = output_rejects.so_det_id
                        left join so on so.id = so_det.id_so
                        left join act_costing on act_costing.id = so.id_cost
                        left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
                        left join userpassword on userpassword.username = output_rejects.created_by
                        left join output_defect_types on output_defect_types.id = output_rejects.reject_type_id
                        where output_rejects.reject_status = 'mati'
                        {$filterRejectPck}
                        {$callbackFilterPacking}
                        UNION ALL

                        -- FINISHING PROSES (DEFECT) --
                        select
                                mastersupplier.Supplier,
                                act_costing.kpno ws,
                                act_costing.styleno,
                                master_plan.tgl_plan,
                                null, null, null, null,
                                output_secondary_out_defect.kode_numbering,
                                null, null, null,
                                null, null, null, null, null,
                                output_secondary_master.secondary tipe,
                                DATE(output_secondary_in.updated_at) as fp_tgl_in,
                                DATE(output_secondary_out.updated_at) as fp_tgl_out,
                                userpassword.username fp_line,
                                UPPER(output_secondary_out_defect.status) as fp_status,
                                CONCAT(UPPER(output_secondary_out_defect.status), ' - ', output_defect_types.defect_type) fp_defect_type,
                                output_defect_types.allocation as fp_allocation,
                                null, null, null,
                                null,
                                null, null,
                                null, null,
                                null, null
                        from output_secondary_out_defect
                        left join output_secondary_out on output_secondary_out.id = output_secondary_out_defect.secondary_out_id
                        left join output_secondary_in on output_secondary_in.id = output_secondary_out.secondary_in_id
                        left join output_rfts on output_rfts.id = output_secondary_in.rft_id
                        left join master_plan on master_plan.id = output_rfts.master_plan_id
                        left join so_det on so_det.id = output_rfts.so_det_id
                        left join so on so.id = so_det.id_so
                        left join act_costing on act_costing.id = so.id_cost
                        left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
                        left join userpassword on userpassword.username = output_secondary_out_defect.created_by_username
                        left join output_defect_types on output_defect_types.id = output_secondary_out_defect.defect_type_id
                        left join output_secondary_master on output_secondary_master.id = output_secondary_in.secondary_id
                        where output_secondary_out_defect.id is not null
                        {$filterDefectFinishingProses}
                        {$callbackFilterFinishingProses}
                        UNION ALL

                        -- FINISHING PROSES (RFT) --
                        select
                                mastersupplier.Supplier,
                                act_costing.kpno ws,
                                act_costing.styleno,
                                null tgl_plan,
                                null, null, null, null,
                                output_secondary_in.kode_numbering,
                                null, null, null,
                                null, null, null, null, null,
                                output_secondary_master.secondary tipe,
                                DATE(output_secondary_in.updated_at) as fp_tgl_in,
                                DATE(output_secondary_out.updated_at) as fp_tgl_out,
                                userpassword.username fp_line,
                                'RFT' as fp_status,
                                'RFT' as fp_defect_type,
                                '-' as fp_allocation,
                                null, null, null,
                                null,
                                null, null,
                                null, null,
                                null, null
                        from output_secondary_in
                        left join output_rfts on output_rfts.id = output_secondary_in.rft_id
                        left join master_plan on master_plan.id = output_rfts.master_plan_id
                        left join so_det on so_det.id = output_rfts.so_det_id
                        left join so on so.id = so_det.id_so
                        left join act_costing on act_costing.id = so.id_cost
                        left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
                        left join userpassword on userpassword.username = output_secondary_in.created_by_username
                        left join output_secondary_out on output_secondary_out.secondary_in_id = output_secondary_in.id
                        left join output_secondary_master on output_secondary_master.id = output_secondary_in.secondary_id
                        where output_secondary_in.id is not null
                        and output_rfts.status = 'NORMAL'
                        {$filterRftFinishingProses}
                        {$callbackFilterFinishingProses}
                        UNION ALL

                        -- FINISHING PROSES (REJECT) --
                        select
                                mastersupplier.Supplier,
                                act_costing.kpno ws,
                                act_costing.styleno,
                                null tgl_plan,
                                null, null, null, null,
                                output_secondary_out_reject.kode_numbering,
                                null, null, null,
                                null, null, null, null, null,
                                output_secondary_master.secondary tipe,
                                DATE(output_secondary_in.updated_at) as fp_tgl_in,
                                DATE(output_secondary_out.updated_at) as fp_tgl_out,
                                userpassword.username fp_line,
                                'REJECT' as fp_status,
                                CONCAT('REJECT - ', output_defect_types.defect_type) as fp_defect_type,
                                output_defect_types.allocation as fp_allocation,
                                null, null, null,
                                null,
                                null, null,
                                null, null,
                                null, null
                        from output_secondary_out_reject
                        left join output_secondary_out on output_secondary_out.id = output_secondary_out_reject.secondary_out_id
                        left join output_secondary_in on output_secondary_in.id = output_secondary_out.secondary_in_id
                        left join output_rfts on output_rfts.id = output_secondary_in.rft_id
                        left join master_plan on master_plan.id = output_rfts.master_plan_id
                        left join so_det on so_det.id = output_rfts.so_det_id
                        left join so on so.id = so_det.id_so
                        left join act_costing on act_costing.id = so.id_cost
                        left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
                        left join userpassword on userpassword.username = output_secondary_out_reject.created_by_username
                        left join output_defect_types on output_defect_types.id = output_secondary_out_reject.defect_type_id
                        left join output_secondary_master on output_secondary_master.id = output_secondary_in.secondary_id
                        where output_secondary_out_reject.status = 'mati'
                        {$filterRejectFinishingProses}
                        {$callbackFilterFinishingProses}
                        UNION ALL

                        -- PACKING LINE (RFT) --
                        select
                                mastersupplier.Supplier,
                                act_costing.kpno ws,
                                act_costing.styleno,
                                null tgl_plan,
                                null, null, null, null,
                                output_rfts_packing_po.kode_numbering,
                                null, null, null,
                                null, null, null, null, null,
                                null, null, null, null, null, null, null,
                                DATE(output_rfts_packing_po.updated_at) as apl_tgl,
                                output_rfts_packing_po.created_by_line as apl_line,
                                COALESCE(ppic_master_so.po, UPPER(output_rfts_packing_po.alokasi)) AS apl_po,
                                null,
                                null, null,
                                null, null,
                                null, null
                        from output_rfts_packing_po
                        left join master_plan on master_plan.id = output_rfts_packing_po.master_plan_id
                        left join so_det on so_det.id = output_rfts_packing_po.so_det_id
                        left join so on so.id = so_det.id_so
                        left join act_costing on act_costing.id = so.id_cost
                        left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
                        left join userpassword on userpassword.username = output_rfts_packing_po.created_by_username
                        left join laravel_nds.ppic_master_so on ppic_master_so.id = output_rfts_packing_po.po_id
                        where output_rfts_packing_po.id is not null
                        -- and output_rfts_packing_po.status = 'NORMAL'
                        {$filterPackingLine}
                        {$callbackFilterPackingLine}
                        UNION ALL

                        -- YEAR SEQUENCE (YS) TANPA JOIN DI DALAMNYA --
                        select
                                msb.buyer as Supplier,
                                msb.ws,
                                msb.styleno,
                                null as tgl_plan,
                                null as tgl,
                                msb.color,
                                ys.size,
                                null as line,
                                ys.id_year_sequence as kode_numbering,
                                null as status,
                                null as defect_type,
                                null as allocation,
                                null as pck_tgl, null as pck_line, null as pck_status, null as pck_defect_type, null as pck_allocation,
                                null as fp_tipe, null as fp_tgl_in, null as fp_tgl_out, null as fp_line, null as fp_status, null as fp_defect_type, null as fp_allocation,
                                null as apl_tgl, null as apl_line, null as apl_po,
                                ys.id_year_sequence,
                                stk.id_qr_stocker as stk_id_qr_stocker,
                                stk_bk.id_qr_stocker as stk_bk_id_qr_stocker,
                                loading.nama_line as line_loading,
                                loading.tanggal_loading as tanggal_loading,
                                loading_bk.nama_line as line_loading_bk,
                                loading_bk.tanggal_loading as tanggal_loading_bk
                        from laravel_nds.year_sequence as ys
                        left join laravel_nds.master_sb_ws as msb on msb.id_so_det = ys.so_det_id
                        left join laravel_nds.stocker_input as stk on stk.id_qr_stocker = ys.id_qr_stocker
                        left join laravel_nds.stocker_input as stk_bk on stk_bk.form_cut_id = ys.form_cut_id
                                and stk_bk.form_reject_id = ys.form_reject_id
                                and stk_bk.form_piece_id = ys.form_piece_id
                                and stk_bk.so_det_id = ys.so_det_id
                                and CAST(stk_bk.range_awal AS UNSIGNED) <= CAST(ys.number AS UNSIGNED)
                                and CAST(stk_bk.range_akhir AS UNSIGNED) >= CAST(ys.number AS UNSIGNED)
                        left join laravel_nds.loading_line as loading on loading.stocker_id = stk.id
                        left join laravel_nds.loading_line as loading_bk on loading_bk.stocker_id = stk_bk.id
                        where ys.id is not null
                        {$filterYs}
                        {$callbackFilterYs}
                    ) x

                    GROUP BY kode_numbering

            ) output
        "))->
        selectRaw("
            COALESCE(kode_numbering) kode,
            COALESCE(output.Supplier) buyer,
            COALESCE(output.ws) ws,
            COALESCE(output.style) style,
            COALESCE(output.color) color,
            COALESCE(output.size) size,
            COALESCE(output.stocker) as stocker,
            COALESCE(output.line_loading) as line_loading,
            COALESCE(output.tanggal_loading) as tanggal_loading,
            output.tanggal_plan tanggal_plan,
            output.tanggal_output tanggal_output,
            output.line_output line_output,
            output.status_output status_output,
            output.defect_output as defect_output,
            output.allocation_output as allocation_output,
            output.tanggal_output_packing tanggal_output_packing,
            output.line_output_packing line_output_packing,
            output.status_output_packing status_output_packing,
            output.defect_output_packing as defect_output_packing,
            output.allocation_output_packing as allocation_output_packing,
            output.tipe_finishing_proses,
            output.tanggal_in_finishing_proses,
            output.tanggal_out_finishing_proses,
            output.line_finishing_proses,
            output.status_finishing_proses,
            output.defect_finishing_proses,
            output.allocation_finishing_proses,
            output.tanggal_packing_line,
            output.line_packing_line,
            output.po_packing_line
        ")->
        whereRaw("
            id_year_sequence is not null
            ".$tglLoading."
            ".$lineLoading."
            ".$statusOutput."
            ".$statusPacking."
            ".$crossLineLoading."
            ".$crossLineOutput."
            ".$additionalFilter."
        ")->
        orderBy("id_year_sequence")->get();

        $fileName = 'check-output-qr-detail';

        $excel = FastExcel::create($fileName);

        $sheet = $excel->sheet();

        $sheet->writeRow(
            ['Check Output QR Detail'],
            [
                'font-style' => 'bold',
                'font-size'  => 16,
                'halign'     => 'center',
                'valign'     => 'center',
            ]
        );

        $sheet->mergeCells('A1:AB1');

        $sheet->writeRow([
            'Kode',
            'Buyer',
            'WS',
            'Style',
            'Color',
            'Size',
            'Tanggal Loading',
            'Line Loading',
            'Tanggal Plan',
            'Tanggal QC Endline',
            'Line QC Endline',
            'Status QC Endline',
            'Defect QC Endline',
            'Alokasi QC Endline',
            'Tanggal QC Finishing',
            'Line QC Finishing',
            'Status QC Finishing',
            'Defect QC Finishing',
            'Alokasi QC Finishing',
            'Tipe Finishing Proses',
            'Tanggal In Finishing Proses',
            'Tanggal Out Finishing Proses',
            'Line Finishing Proses',
            'Status Finishing Proses',
            'Defect Finishing Proses',
            'Alokasi Finishing Proses',
            'Tanggal Packing Line',
            'Line Packing Line',
            'PO Packing Line',
        ], [
            'font-style' => 'bold',
            'border'     => 'thin',
            'halign'     => 'center',
            'valign'     => 'center',
        ]);

        $sheet->setCellStyle('A2:F2', [
            'fill' => '#ADD8E6',
            'text-align' => 'center',
        ]);

        $sheet->setCellStyle('G2:H2', [
            'fill' => '#90EE90',
            'text-align' => 'center',
        ]);

        $sheet->setCellStyle('I2:N2', [
            'fill' => '#FFFF99',
            'text-align' => 'center',
        ]);

        $sheet->setCellStyle('O2:S2', [
            'fill' => '#FFDAB9',
            'text-align' => 'center',
        ]);

        $sheet->setCellStyle('T2:Z2', [
            'fill' => '#DDA0DD',
            'text-align' => 'center',
        ]);

        $sheet->setCellStyle('AA2:AC2', [
            'fill' => '#F4CCCC',
            'text-align' => 'center',
        ]);

        foreach ($data as $row) {

            $sheet->writeRow([
                $row->kode ?? "",
                $row->buyer ?? "",
                $row->ws ?? "",
                $row->style ?? "",
                $row->color ?? "",
                $row->size ?? "",
                $row->tanggal_loading ?? "",
                $row->line_loading ?? "",
                $row->tanggal_plan ?? "",
                $row->tanggal_output ?? "",
                $row->line_output ?? "",
                $row->status_output ?? "",
                $row->defect_output ?? "",
                $row->allocation_output ?? "",
                $row->tanggal_output_packing ?? "",
                $row->line_output_packing ?? "",
                $row->status_output_packing ?? "",
                $row->defect_output_packing ?? "",
                $row->allocation_output_packing ?? "",
                $row->tipe_finishing_proses ?? "",
                $row->tanggal_in_finishing_proses ?? "",
                $row->tanggal_out_finishing_proses ?? "",
                $row->line_finishing_proses ?? "",
                $row->status_finishing_proses ?? "",
                $row->defect_finishing_proses ?? "",
                $row->allocation_finishing_proses ?? "",
                $row->tanggal_packing_line ?? "",
                $row->line_packing_line ?? "",
                $row->po_packing_line ?? "",
            ], [
                'border' => 'thin',
            ], [
                'C' => ['format' => '@'],
                'E' => ['format' => '@'],
                'F' => ['format' => '@'],
            ]);
        }


        foreach (range('A', 'Z') as $col) {
            $sheet->setColWidth($col, 20);
        }

        $sheet->setColWidth('AA', 20);
        $sheet->setColWidth('AB', 20);
        $sheet->setColWidth('AC', 20);


        return $excel->download();
    }
}
