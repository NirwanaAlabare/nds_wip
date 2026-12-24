<?php

namespace App\Http\Controllers\DC;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Dc\LoadingLinePlan;
use App\Models\SignalBit\UserLine;
use App\Models\Dc\TrolleyStocker;
use App\Models\Dc\LoadingLine;
use App\Models\Stocker\Stocker;
use App\Exports\DC\ExportLaporanLoading;
use App\Exports\DC\ExportLoadingLine;
use Yajra\DataTables\Facades\DataTables;
use App\Services\DcService;
use DB;
use Excel;
use \avadim\FastExcelLaravel\Excel as FastExcel;
use Carbon\Carbon;

class LoadingLineController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $detailDateFilter = "";
            if ($request->dateFrom || $request->dateTo) {
                $detailDateFilter = "WHERE ";
                $dateFromFilter = " loading_line.tanggal_loading >= '".$request->dateFrom."' ";
                $dateToFilter = " loading_line.tanggal_loading <= '".$request->dateTo."' ";

                if ($request->dateFrom && $request->dateTo) {
                    $detailDateFilter .= $dateFromFilter." AND ".$dateToFilter;
                } else {
                    if ($request->dateTo) {
                        $detailDateFilter .= $dateFromFilter;
                    }

                    if ($request->dateFrom) {
                        $detailDateFilter .= $dateToFilter;
                    }
                }
            }

            $dateFilter = "";
            if ($request->dateFrom || $request->dateTo) {
                $dateFilter = "WHERE ";
                $dateFromFilter = " loading_line_plan.tanggal >= '".$request->dateFrom."' ";
                $dateToFilter = " loading_line_plan.tanggal <= '".$request->dateTo."' ";

                if ($request->dateFrom && $request->dateTo) {
                    $dateFilter .= $dateFromFilter." AND ".$dateToFilter;
                } else {
                    if ($request->dateTo) {
                        $dateFilter .= $dateFromFilter;
                    }

                    if ($request->dateFrom) {
                        $dateFilter .= $dateToFilter;
                    }
                }
            }

            $line = DB::select("
                SELECT
                    loading_line_plan.id,
                    loading_line_plan.line_id,
                    loading_line_plan.act_costing_ws,
                    loading_line_plan.style,
                    loading_line_plan.color,
                    loading_line_plan.target_sewing,
                    loading_line_plan.target_loading,
                    sum( loading_stock.qty ) loading_qty,
                    sum( loading_stock.qty ) - loading_line_plan.target_loading loading_balance,
                    loading_stock.nama_trolley nama_trolley,
                    trolley_stock.trolley_color trolley_color,
                    trolley_stock.trolley_qty trolley_qty,
                    loading_stock.stockers
                FROM
                    loading_line_plan
                    INNER JOIN (
                            SELECT
                                (
                                    ( COALESCE ( dc_in_input.qty_awal, stocker_input.qty_ply_mod, stocker_input.qty_ply )) -
                                    ( COALESCE ( dc_in_input.qty_reject, 0 )) + ( COALESCE ( dc_in_input.qty_replace, 0 )) -
                                    ( COALESCE ( secondary_in_input.qty_reject, 0 )) + ( COALESCE ( secondary_in_input.qty_replace, 0 )) -
                                    ( COALESCE ( secondary_inhouse_input.qty_reject, 0 )) + (COALESCE ( secondary_inhouse_input.qty_replace, 0 ))
                                ) qty_old,
                                MIN(loading_line.qty) qty,
                                trolley.id trolley_id,
                                trolley.nama_trolley,
                                stocker_input.so_det_id,
                                COALESCE(stocker_input.size, master_sb_ws.size) size,
                                loading_line.loading_plan_id,
                                GROUP_CONCAT(DISTINCT stocker_input.id_qr_stocker) stockers
                            FROM
                                loading_line
                                LEFT JOIN stocker_input ON stocker_input.id = loading_line.stocker_id
                                LEFT JOIN part_detail ON part_detail.id = stocker_input.part_detail_id
                                LEFT JOIN dc_in_input ON dc_in_input.id_qr_stocker = stocker_input.id_qr_stocker
                                LEFT JOIN secondary_in_input ON secondary_in_input.id_qr_stocker = stocker_input.id_qr_stocker
                                LEFT JOIN secondary_inhouse_input ON secondary_inhouse_input.id_qr_stocker = stocker_input.id_qr_stocker
                                LEFT JOIN trolley_stocker ON stocker_input.id = trolley_stocker.stocker_id
                                LEFT JOIN trolley ON trolley.id = trolley_stocker.trolley_id
                                LEFT JOIN master_sb_ws ON master_sb_ws.id_so_det = stocker_input.so_det_id
                                LEFT JOIN master_size_new ON master_size_new.size = master_sb_ws.size
                                ".$detailDateFilter."
                            GROUP BY
                                loading_line.tanggal_loading,
                                loading_line.loading_plan_id,
                                stocker_input.form_cut_id,
                                stocker_input.form_reject_id,
                                stocker_input.form_piece_id,
                                stocker_input.so_det_id,
                                stocker_input.size,
                                stocker_input.group_stocker,
                                stocker_input.ratio,
                                stocker_input.stocker_reject
                            ORDER BY
                                FIELD(part_detail.part_status, 'main', 'regular', 'complement') ASC
                        ) loading_stock ON loading_stock.loading_plan_id = loading_line_plan.id
                    LEFT JOIN (
                        select
                            trolley.id trolley_id,
                            group_concat(distinct trolley_stock_bundle.trolley_ws) trolley_ws,
                            group_concat(distinct trolley_stock_bundle.trolley_color) trolley_color,
                            sum(trolley_stock_bundle.trolley_qty) trolley_qty
                        from
                            trolley
                            left join trolley_stocker on trolley_stocker.trolley_id = trolley.id
                            inner join (
                                SELECT
                                    trolley_stocker.stocker_id,
                                    stocker_input.act_costing_ws trolley_ws,
                                    stocker_input.color trolley_color,
                                    stocker_input.size trolley_size,
                                    stocker_input.qty_ply trolley_qty
                                FROM
                                    trolley_stocker
                                    LEFT JOIN stocker_input ON stocker_input.id = trolley_stocker.stocker_id
                                    LEFT JOIN part_detail ON part_detail.id = stocker_input.part_detail_id
                                WHERE
                                    trolley_stocker.STATUS = 'active'
                                GROUP BY
                                    stocker_input.form_cut_id,
                                    stocker_input.form_reject_id,
                                    stocker_input.form_piece_id,
                                    stocker_input.so_det_id,
                                    stocker_input.size,
                                    stocker_input.group_stocker,
                                    stocker_input.ratio,
                                    stocker_input.stocker_reject
                                ORDER BY
                                    FIELD(part_detail.part_status, 'MAIN', 'REGULAR', 'COMPLEMENT')
                            ) trolley_stock_bundle on trolley_stock_bundle.stocker_id = trolley_stocker.stocker_id
                        group by
                            trolley.id
                    ) trolley_stock ON trolley_stock.trolley_id = loading_stock.trolley_id
                GROUP BY
                    loading_line_plan.id
                ORDER BY
                    loading_line_plan.line_id,
                    loading_line_plan.act_costing_ws,
                    loading_line_plan.color
            ");

            return DataTables::of($line)
                ->addColumn('nama_line', function ($row) {
                    $lineData = UserLine::where('line_id', $row->line_id)->first();
                    $line = $lineData ? strtoupper(str_replace("_", " ", $lineData->username)) : "";

                    return $line;
                })
                ->toJson();
        }

        return view("dc.loading-line.loading-line", ['page' => 'dashboard-dc', 'subPageGroup' => 'loading-dc', 'subPage' => 'loading-line']);
    }

    public function totalLoading(Request $request)
    {
        $detailDateFilter = "";
        if ($request->dateFrom || $request->dateTo) {
            $detailDateFilter = "WHERE ";
            $dateFromFilter = " loading_line.tanggal_loading >= '".$request->dateFrom."' ";
            $dateToFilter = " loading_line.tanggal_loading <= '".$request->dateTo."' ";

            if ($request->dateFrom && $request->dateTo) {
                $detailDateFilter .= $dateFromFilter." AND ".$dateToFilter;
            } else {
                if ($request->dateTo) {
                    $detailDateFilter .= $dateFromFilter;
                }

                if ($request->dateFrom) {
                    $detailDateFilter .= $dateToFilter;
                }
            }
        }

        $dateFilter = "";
        if ($request->dateFrom || $request->dateTo) {
            $dateFilter = "WHERE ";
            $dateFromFilter = " loading_line_plan.tanggal >= '".$request->dateFrom."' ";
            $dateToFilter = " loading_line_plan.tanggal <= '".$request->dateTo."' ";

            if ($request->dateFrom && $request->dateTo) {
                $dateFilter .= $dateFromFilter." AND ".$dateToFilter;
            } else {
                if ($request->dateTo) {
                    $dateFilter .= $dateFromFilter;
                }

                if ($request->dateFrom) {
                    $dateFilter .= $dateToFilter;
                }
            }
        }

        $stockerFilter = "";
        $bindings = [];
        $stocker = trim((string) $request->input('stocker', ''));
        if ($stocker !== '') {
            $stockerFilter = " HAVING GROUP_CONCAT(DISTINCT stocker_input.id_qr_stocker) LIKE ?";
            $bindings[] = "%".$stocker."%";
        }

        $lineFilter = "";
        $detailLineFilter = "";
        if ($request->lineFilter) {
            $lineData = UserLine::whereRaw('username like "%'.$request->lineFilter.'%" OR FullName like "%'.$request->lineFilter.'%"')->get();
            $lineIds = $lineData->count() > 0 ? $lineData->pluck("line_id")->toArray() : [];

            if (count($lineIds) > 0) {
                $lineIds = implode(",", $lineIds);
                $lineFilter .= " AND line_id in ('".$lineIds."')";
                $detailLineFilter .= " AND loading_line.line_id in ('".$lineIds."')";
            }
        }

        $wsFilter = "";
        if ($request->wsFilter) {
            $wsFilter .= " AND act_costing_ws LIKE '%".$request->wsFilter."%'";
        }

        $styleFilter = "";
        if ($request->styleFilter) {
            $styleFilter .= " AND style LIKE '%".$request->styleFilter."%'";
        }

        $colorFilter = "";
        if ($request->colorFilter) {
            $colorFilter .= " AND color LIKE '%".$request->colorFilter."%'";
        }

        $trolleyFilter = "";
        if ($request->trolleyFilter) {
            $trolleyFilter .= " AND nama_trolley LIKE '%".$request->trolleyFilter."%'";
        }

        $trolleyColorFilter = "";
        if ($request->trolleyColorFilter) {
            $trolleyColorFilter .= " AND trolley_color LIKE '%".$request->trolleyColorFilter."%'";
        }

        $loadingLine = DB::select("
            SELECT
                sum(target_sewing) total_target_loading,
                sum(target_loading) total_target_sewing,
                sum(loading_qty) total_loading,
                sum(loading_balance) total_balance_loading
            FROM
                (
                    SELECT
                        loading_line_plan.id,
                        loading_line_plan.line_id,
                        loading_line_plan.act_costing_ws,
                        loading_line_plan.style,
                        loading_line_plan.color,
                        loading_line_plan.target_sewing,
                        loading_line_plan.target_loading,
                        sum( loading_stock.qty ) loading_qty,
                        sum( loading_stock.qty ) - loading_line_plan.target_loading loading_balance,
                        loading_stock.nama_trolley nama_trolley,
                        trolley_stock.trolley_color trolley_color,
                        trolley_stock.trolley_qty trolley_qty
                    FROM
                        loading_line_plan
                        INNER JOIN (
                                SELECT
                                    (
                                        ( COALESCE ( dc_in_input.qty_awal, stocker_input.qty_ply_mod, stocker_input.qty_ply )) -
                                        ( COALESCE ( dc_in_input.qty_reject, 0 )) + ( COALESCE ( dc_in_input.qty_replace, 0 )) -
                                        ( COALESCE ( secondary_in_input.qty_reject, 0 )) + ( COALESCE ( secondary_in_input.qty_replace, 0 )) -
                                        ( COALESCE ( secondary_inhouse_input.qty_reject, 0 )) + (COALESCE ( secondary_inhouse_input.qty_replace, 0 ))
                                    ) qty_old,
                                    MIN(loading_line.qty) qty,
                                    trolley.id trolley_id,
                                    trolley.nama_trolley,
                                    stocker_input.so_det_id,
                                    COALESCE(stocker_input.size, master_sb_ws.size) size,
                                    loading_line.loading_plan_id
                                FROM
                                    loading_line
                                    LEFT JOIN stocker_input ON stocker_input.id = loading_line.stocker_id
                                    LEFT JOIN part_detail ON part_detail.id = stocker_input.part_detail_id
                                    LEFT JOIN dc_in_input ON dc_in_input.id_qr_stocker = stocker_input.id_qr_stocker
                                    LEFT JOIN secondary_in_input ON secondary_in_input.id_qr_stocker = stocker_input.id_qr_stocker
                                    LEFT JOIN secondary_inhouse_input ON secondary_inhouse_input.id_qr_stocker = stocker_input.id_qr_stocker
                                    LEFT JOIN trolley_stocker ON stocker_input.id = trolley_stocker.stocker_id
                                    LEFT JOIN trolley ON trolley.id = trolley_stocker.trolley_id
                                    LEFT JOIN master_sb_ws ON master_sb_ws.id_so_det = stocker_input.so_det_id
                                    LEFT JOIN master_size_new ON master_size_new.size = master_sb_ws.size
                                    ".$detailDateFilter."
                                GROUP BY
                                    loading_line.tanggal_loading,
                                    loading_line.loading_plan_id,
                                    stocker_input.form_cut_id,
                                    stocker_input.form_reject_id,
                                    stocker_input.form_piece_id,
                                    stocker_input.so_det_id,
                                    stocker_input.size,
                                    stocker_input.group_stocker,
                                    stocker_input.ratio,
                                    stocker_input.stocker_reject
                                    ".$stockerFilter."
                                ORDER BY
                                    FIELD(part_detail.part_status, 'main', 'regular', 'complement') ASC
                            ) loading_stock ON loading_stock.loading_plan_id = loading_line_plan.id
                        LEFT JOIN (
                            select
                                trolley.id trolley_id,
                                group_concat(distinct trolley_stock_bundle.trolley_ws) trolley_ws,
                                group_concat(distinct trolley_stock_bundle.trolley_color) trolley_color,
                                sum(trolley_stock_bundle.trolley_qty) trolley_qty
                            from
                                trolley
                                left join trolley_stocker on trolley_stocker.trolley_id = trolley.id
                                inner join (
                                    SELECT
                                        trolley_stocker.stocker_id,
                                        stocker_input.act_costing_ws trolley_ws,
                                        stocker_input.color trolley_color,
                                        stocker_input.size trolley_size,
                                        stocker_input.qty_ply trolley_qty
                                    FROM
                                        trolley_stocker
                                        LEFT JOIN stocker_input ON stocker_input.id = trolley_stocker.stocker_id
                                        LEFT JOIN part_detail ON part_detail.id = stocker_input.part_detail_id
                                    WHERE
                                        trolley_stocker.STATUS = 'active'
                                    GROUP BY
                                        stocker_input.form_cut_id,
                                        stocker_input.form_reject_id,
                                        stocker_input.form_piece_id,
                                        stocker_input.so_det_id,
                                        stocker_input.size,
                                        stocker_input.group_stocker,
                                        stocker_input.ratio,
                                        stocker_input.stocker_reject
                                    ORDER BY
                                        FIELD(part_detail.part_status, 'main', 'regular', 'complement') ASC
                                ) trolley_stock_bundle on trolley_stock_bundle.stocker_id = trolley_stocker.stocker_id
                            group by
                                trolley.id
                        ) trolley_stock ON trolley_stock.trolley_id = loading_stock.trolley_id
                    GROUP BY
                        loading_line_plan.id
                    ORDER BY
                        loading_line_plan.line_id,
                        loading_line_plan.act_costing_ws,
                        loading_line_plan.color
                ) loading
        ", $bindings);

        return json_encode($loadingLine ? $loadingLine[0] : null);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $orders = DB::connection('mysql_sb')->table('act_costing')->select('id', 'kpno', 'close_order')->where('status', '!=', 'CANCEL')->where('cost_date', '>=', '2023-01-01')->where('type_ws', 'STD')->orderBy('cost_date', 'desc')->orderBy('kpno', 'asc')->groupBy('kpno')->get();
        $lines = UserLine::where('Groupp', 'SEWING')->whereRaw("(Locked != 1 || Locked IS NULL)")->orderBy('line_id', 'asc')->get();

        return view("dc.loading-line.create-loading-plan", ['page' => 'dashboard-dc', 'subPageGroup' => 'loading-dc', 'subPage' => 'loading-line', 'lines' => $lines, 'orders' => $orders]);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $lastLoadingPlan = LoadingLinePlan::selectRaw("MAX(kode) latest_kode")->first();
        $lastLoadingPlanNumber = intval(substr($lastLoadingPlan->latest_kode, -5)) + 1;
        $kodeLoadingPlan = 'LLP'.sprintf('%05s', $lastLoadingPlanNumber);

        $validatedRequest = $request->validate([
            "tanggal" => "required",
            "line_id" => "required",
            "ws_id" => "required",
            "ws" => "required",
            "buyer" => "required",
            "style" => "required",
            "color" => "required",
            "target_sewing" => "required",
            "target_loading" => "required",
        ]);

        $checkLoadingPlan = LoadingLinePlan::where("line_id", $validatedRequest['line_id'])->
            where("act_costing_id",$validatedRequest['ws_id'])->
            where("color",$validatedRequest['color'])->
            where("tanggal",$validatedRequest['tanggal'])->
            first();

        if (!$checkLoadingPlan) {
            $storeLoadingPlan = LoadingLinePlan::create([
                "line_id" => $validatedRequest['line_id'],
                "kode" => $kodeLoadingPlan,
                "act_costing_id" => $validatedRequest['ws_id'],
                "act_costing_ws" => $validatedRequest['ws'],
                "buyer" => $validatedRequest['buyer'],
                "style" => $validatedRequest['style'],
                "color" => $validatedRequest['color'],
                "target_sewing" => $validatedRequest['target_sewing'],
                "target_loading" => $validatedRequest['target_loading'],
                "tanggal" => $validatedRequest['tanggal'],
            ]);

            if ($storeLoadingPlan) {
                return array(
                    "status" => 200,
                    "message" => $kodeLoadingPlan,
                    "redirect" => route("create-loading-plan"),
                    "additional" => [],
                );
            }
        } else {
            return array(
                "status" => 400,
                "message" => "Plan LINE ".$validatedRequest['line_id']." - ".$validatedRequest['tanggal']." - ".$validatedRequest['ws']." - ".$validatedRequest['color']." sudah ada.",
                "redirect" => route("create-loading-plan"),
                "additional" => [],
            );
        }

        return array(
            "status" => 400,
            "message" => "Gagal Menyimpan Loading Plan",
            "redirect" => route("create-loading-plan"),
            "additional" => [],
        );
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show(Request $request, $id, $dateFrom, $dateTo)
    {
        $dateFrom = $dateFrom ? $dateFrom : date("Y-m-d");
        $dateTo = $dateTo ? $dateTo : date("Y-m-d");

        if ($request->ajax() && !$request->boolean('export')) {
            $lineStocker = LoadingLinePlan::selectRaw("
                stocker_input.color,
                stocker_input.id_qr_stocker
            ")->
            leftJoin("loading_line", "loading_line.loading_plan_id", "=", "loading_line_plan.id")->
            leftJoin("stocker_input", "stocker_input.id", "loading_line.stocker_id")->
            leftJoin("form_cut_input", "form_cut_input.id", "=", "stocker_input.form_cut_id")->
            leftJoin("form_cut_reject", "form_cut_reject.id", "=", "stocker_input.form_reject_id")->
            leftJoin("form_cut_piece", "form_cut_piece.id", "=", "stocker_input.form_piece_id")->
            groupBy("loading_line_plan.id");

            return DataTables::eloquent($lineStocker)
            ->filter(function ($query) {
                    if (request()->has('dateFrom') && request('dateFrom') != null && request('dateFrom') != "") {
                        $query->where("loading_line_plan.tanggal", ">=", request('dateFrom'));
                    }

                    if (request()->has('dateTo') && request('dateTo') != null && request('dateTo') != "") {
                        $query->where("loading_line_plan.tanggal", "<=", request('dateTo'));
                    }
                })
                ->addColumn('nama_line', function ($row) {
                    $lineData = UserLine::where('line_id', $row->line_id)->first();
                    $line = $lineData ? strtoupper(str_replace("_", " ", $lineData->username)) : "";

                    return $line;
                })
                ->toJson();
        }

        $loadingLinePlan = LoadingLinePlan::where("id", $id)->with(['loadingLines', 'loadingLines.stocker', 'loadingLines.stocker.dcIn', 'loadingLines.stocker.dcIn.secondaryIn', 'loadingLines.stocker.dcIn.secondaryInHouse'])->first();

        $loadingLines = collect(DB::select("
            SELECT
                COALESCE(loading_line.tanggal_loading, DATE(loading_line.updated_at)) tanggal_loading,
                loading_line.loading_plan_id,
                loading_line.nama_line,
                (
                    (COALESCE(dc_in_input.qty_awal, stocker_input.qty_ply_mod, stocker_input.qty_ply)) -
                    (COALESCE(MAX(dc_in_input.qty_reject), 0)) +
                    (COALESCE(MAX(dc_in_input.qty_replace), 0)) -
                    (COALESCE(MAX(secondary_in_input.qty_reject), 0)) +
                    (COALESCE(MAX(secondary_in_input.qty_replace), 0)) -
                    (COALESCE(MAX(secondary_inhouse_input.qty_reject), 0)) +
                    (COALESCE(MAX(secondary_inhouse_input.qty_replace), 0))
                ) qty_old,
                COALESCE(loading_qty.loading_qty, loading_line.qty) qty,
                trolley.id trolley_id,
                trolley.nama_trolley,
                stocker_input.id_qr_stocker,
                stocker_input.so_det_id,
                COALESCE(stocker_input.size, master_sb_ws.size) size,
                master_sb_ws.dest,
                stocker_input.shade,
                stocker_input.group_stocker,
                stocker_input.range_awal,
                stocker_input.range_akhir,
                (CASE WHEN stocker_input.form_piece_id > 0 THEN 'PIECE' ELSE (CASE WHEN stocker_input.form_reject_id > 0 THEN 'REJECT' ELSE 'NORMAL' END) END) tipe,
                loading_line_plan.act_costing_id,
                loading_line_plan.act_costing_ws,
                loading_line_plan.buyer,
                loading_line_plan.style,
                loading_line_plan.color,
                loading_line_plan.line_id,
                CONCAT( (CASE WHEN COALESCE(pcust.set_part_status, part_detail.part_status) = 'complement' THEN COALESCE(part_com.panel, part.panel) ELSE part.panel END), ' - ', (CASE WHEN COALESCE(pcust.set_part_status, part_detail.part_status) = 'complement' THEN COALESCE(part_com.panel_status, part.panel_status) ELSE part.panel_status END) ) panel,
                COALESCE(CONCAT(part_com.panel, (CASE WHEN part_com.panel_status IS NOT NULL THEN CONCAT(' - ', part_com.panel_status) ELSE '' END)), CONCAT(part.panel, (CASE WHEN part.panel_status IS NOT NULL THEN CONCAT(' - ', part.panel_status) ELSE '' END))) panel_old,
                CONCAT(master_part.nama_part, ' - ', COALESCE(pcust.set_part_status, part_detail.part_status)) nama_part,
                COALESCE(pcust.set_part_status, part_detail.part_status) part_status,
                COALESCE(loading_line.no_bon, '-') no_bon,
                COALESCE(form_cut_input.no_form, form_cut_piece.no_form, form_cut_reject.no_form) no_form,
                COALESCE(form_cut_input.no_cut, form_cut_piece.no_cut, '-') no_cut,
                DATE_FORMAT(loading_line.updated_at, '%H:%i:%s') waktu_loading,
                users.username AS user
            FROM
                loading_line
                LEFT JOIN loading_line_plan ON loading_line_plan.id = loading_line.loading_plan_id
                LEFT JOIN stocker_input ON stocker_input.id = loading_line.stocker_id
                LEFT JOIN part_detail ON stocker_input.part_detail_id = part_detail.id
                LEFT JOIN part ON part.id = part_detail.part_id
                LEFT JOIN part_detail part_detail_com ON part_detail_com.id = part_detail.from_part_detail
                    AND part_detail.part_status = 'complement'
                LEFT JOIN part part_com ON part_com.id = part_detail_com.part_id
                LEFT JOIN master_part ON master_part.id = part_detail.master_part_id
                LEFT JOIN form_cut_input ON form_cut_input.id = stocker_input.form_cut_id
                LEFT JOIN form_cut_reject ON form_cut_reject.id = stocker_input.form_reject_id
                LEFT JOIN form_cut_piece ON form_cut_piece.id = stocker_input.form_piece_id
                LEFT JOIN dc_in_input ON dc_in_input.id_qr_stocker = stocker_input.id_qr_stocker
                LEFT JOIN secondary_in_input ON secondary_in_input.id_qr_stocker = stocker_input.id_qr_stocker
                LEFT JOIN secondary_inhouse_input ON secondary_inhouse_input.id_qr_stocker = stocker_input.id_qr_stocker
                LEFT JOIN trolley_stocker ON stocker_input.id = trolley_stocker.stocker_id
                LEFT JOIN trolley ON trolley.id = trolley_stocker.trolley_id
                LEFT JOIN master_sb_ws ON master_sb_ws.id_so_det = stocker_input.so_det_id
                LEFT JOIN master_size_new ON master_size_new.size = master_sb_ws.size
                LEFT JOIN users ON users.id = loading_line.created_by
                left join part_custom pcust on pcust.part_id = part.id and pcust.part_detail_id = part_detail.id and pcust.color = master_sb_ws.color and ".DcService::partCustomCondition('loading_line.tanggal_loading', 'form_cut_input')."
                LEFT JOIN (
                    SELECT
                        s.id_qr_stocker,
                        COALESCE(
                            MIN(ll.qty) OVER (
                                PARTITION BY
                                (CASE WHEN COALESCE(pcust.set_part_status, pd.part_status) = 'complement' THEN COALESCE(p_com.panel, p.panel) ELSE p.panel END),
                                    s.form_cut_id,
                                    s.form_reject_id,
                                    s.form_piece_id,
                                    s.so_det_id,
                                    s.size,
                                    s.group_stocker,
                                    s.ratio,
                                    s.stocker_reject
                            ),
                            ll.qty
                        ) AS loading_qty
                    FROM loading_line ll
                    JOIN stocker_input s ON s.id = ll.stocker_id
                    LEFT JOIN master_sb_ws msb on msb.id_so_det = s.so_det_id
                    LEFT JOIN part_detail pd ON pd.id = s.part_detail_id
                    LEFT JOIN part p ON p.id = pd.part_id
                    LEFT JOIN part_detail pd_com ON pd_com.id = pd.from_part_detail
                        AND pd.part_status = 'complement'
                    LEFT JOIN part p_com ON p_com.id = pd_com.part_id
                    left join part_custom pcust on pcust.part_id = p.id and pcust.part_detail_id = pd.id and pcust.color = msb.color and ".DcService::partCustomCondition('ll.tanggal_loading')."
                    WHERE
                        ll.tanggal_loading BETWEEN '".$dateFrom."' AND '".$dateTo."'
                        AND COALESCE(s.cancel, 'n') != 'y'
                        AND (s.notes IS NULL OR s.notes NOT LIKE '%STOCKER MANUAL%')
                ) AS loading_qty ON loading_qty.id_qr_stocker = stocker_input.id_qr_stocker
            WHERE
                loading_line_plan.id = '".$id."'
                AND (loading_line.tanggal_loading BETWEEN '".$dateFrom."' AND '".$dateTo."')
            GROUP BY
                stocker_input.id_qr_stocker
            ORDER BY
                loading_line.tanggal_loading,
                stocker_input.form_cut_id,
                stocker_input.form_reject_id,
                stocker_input.form_piece_id,
                stocker_input.so_det_id,
                stocker_input.size,
                stocker_input.range_awal,
                stocker_input.stocker_reject,
                FIELD(part_detail.part_status, 'main', 'regular', 'complement') ASC
        "));

        if ($request->boolean('export')) {
            return $this->exportDetailExcel($loadingLines, $dateFrom, $dateTo);
        }

        return view("dc.loading-line.detail-loading-plan", ['page' => 'dashboard-dc', 'subPageGroup' => 'loading-dc', 'subPage' => 'loading-line', "loadingLinePlan" => $loadingLinePlan, "loadingLines" => $loadingLines, "dateFrom" => $dateFrom, "dateTo" => $dateTo,]);
    }

    private function exportDetailExcel($loadingLines, $dateFrom, $dateTo)
    {
        $excel = FastExcel::create('Loading Line Detail');
        $sheet = $excel->getSheet();
        $sheet->writeTo('A1', 'Loading Line Detail', ['font-size' => 16]);
        $sheet->mergeCells('A1:R1');

        $headers = [
            'A2' => 'No. WS',
            'B2' => 'Color',
            'C2' => 'No. Cut',
            'D2' => 'No. Form',
            'E2' => 'Panel',
            'F2' => 'Size',
            'G2' => 'Group Stocker',
            'H2' => 'Shade',
            'I2' => 'Range Awal',
            'J2' => 'Range',
            'K2' => 'Part',
            'L2' => 'No. Stocker',
            'M2' => 'Stock',
            'N2' => 'No. Bon',
            'O2' => 'Qty',
            'P2' => 'Tanggal',
            'Q2' => 'Waktu',
            'R2' => 'By',
        ];

        foreach ($headers as $cell => $text) {
            $sheet->writeTo($cell, $text)
                ->applyFontStyleBold()
                ->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        }

        foreach ($loadingLines as $loadingLine) {
            $sheet->writeRow([
                $loadingLine->act_costing_ws,
                $loadingLine->color,
                $loadingLine->no_form." / ".$loadingLine->no_cut,
                $loadingLine->no_form,
                $loadingLine->panel,
                $loadingLine->size,
                $loadingLine->group_stocker,
                $loadingLine->shade,
                $loadingLine->range_awal,
                $loadingLine->range_awal." - ".$loadingLine->range_akhir,
                $loadingLine->nama_part,
                $loadingLine->id_qr_stocker,
                strtoupper($loadingLine->tipe != 'REJECT' ? $loadingLine->part_status : $loadingLine->tipe),
                $loadingLine->no_bon,
                $loadingLine->qty,
                $loadingLine->tanggal_loading,
                $loadingLine->waktu_loading,
                $loadingLine->user,
            ])->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        }

        return $excel->download('Loading Line Detail '.$dateFrom.' - '.$dateTo.'.xlsx');
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $loadingLinePlan = LoadingLinePlan::where("id", $id)->first();

        $orders = DB::connection('mysql_sb')->table('act_costing')->select('id', 'kpno')->where('status', '!=', 'CANCEL')->where('cost_date', '>=', '2023-01-01')->where('type_ws', 'STD')->orderBy('cost_date', 'desc')->orderBy('kpno', 'asc')->groupBy('kpno')->get();
        $lines = UserLine::where('Groupp', 'SEWING')->whereRaw("(Locked != 1 || Locked IS NULL)")->orderBy('line_id', 'asc')->get();

        return view("dc.loading-line.edit-loading-plan", ['page' => 'dashboard-dc', 'subPageGroup' => 'loading-dc', 'subPage' => 'loading-line', 'loadingLinePlan' => $loadingLinePlan, 'lines' => $lines, 'orders' => $orders]);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $validatedRequest = $request->validate([
            "tanggal" => "required",
            "line_id" => "required",
            "ws_id" => "required",
            "ws" => "required",
            "buyer" => "required",
            "style" => "required",
            "color" => "required",
            "target_sewing" => "required",
            "target_loading" => "required",
        ]);

        $updateLoadingPlan = LoadingLinePlan::where("id", $id)->
            update([
                "line_id" => $validatedRequest['line_id'],
                "act_costing_id" => $validatedRequest['ws_id'],
                "act_costing_ws" => $validatedRequest['ws'],
                "buyer" => $validatedRequest['buyer'],
                "style" => $validatedRequest['style'],
                "color" => $validatedRequest['color'],
                "target_sewing" => $validatedRequest['target_sewing'],
                "target_loading" => $validatedRequest['target_loading'],
                "tanggal" => $validatedRequest['tanggal'],
            ]);

        if ($updateLoadingPlan) {
            return array(
                "status" => 200,
                "message" => $request['kode'] ? $request['kode'] : $updateLoadingPlan->kode,
                "redirect" => route('loading-line'),
                "additional" => [],
            );
        }

        return array(
            "status" => 400,
            "message" => "Gagal Menyimpan Loading Plan",
            "redirect" => route('loading-line'),
            "additional" => [],
        );
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }

    public function exportLoadingLine(Request $request) {
        ini_set('memory_limit', '2048M');
        ini_set('max_execution_time', '3600');

        $from = $request->from ?: date('Y-m-d');
        $to = $request->to ?: date('Y-m-d');

        // --- Filter Date Builder ---
        $detailDateFilter = "WHERE loading_line.tanggal_loading BETWEEN '{$from}' AND '{$to}'";
        $dateFilter       = "WHERE loading_line_plan.tanggal BETWEEN '{$from}' AND '{$to}'";

        $generalFilter = "";
        if ($request->lineFilter || $request->wsFilter || $request->styleFilter || $request->colorFilter ||
            $request->targetSewingFilter || $request->targetLoadingFilter || $request->trolleyFilter || $request->trolleyColorFilter) {

            $generalFilter .= " WHERE ( loading_line_plan.id IS NOT NULL ";
            if ($request->lineFilter) $generalFilter .= "AND loading_line_plan.line_id LIKE '%".$request->lineFilter."%'";
            if ($request->wsFilter) $generalFilter .= "AND loading_line_plan.act_costing_ws LIKE '%".$request->wsFilter."%'";
            if ($request->styleFilter) $generalFilter .= "AND loading_line_plan.style LIKE '%".$request->styleFilter."%'";
            if ($request->colorFilter) $generalFilter .= "AND loading_line_plan.color LIKE '%".$request->colorFilter."%'";
            if ($request->targetSewingFilter) $generalFilter .= "AND loading_line_plan.target_sewing LIKE '%".$request->targetSewingFilter."%'";
            if ($request->targetLoadingFilter) $generalFilter .= "AND loading_line_plan.target_loading LIKE '%".$request->targetLoadingFilter."%'";
            if ($request->trolleyFilter) $generalFilter .= "AND loading_stock.nama_trolley LIKE '%".$request->trolleyFilter."%'";
            if ($request->trolleyColorFilter) $generalFilter .= "AND trolley_stock.trolley_color LIKE '%".$request->trolleyColorFilter."%'";
            $generalFilter .= " )";
        }

        // 1. Ambil ID Plan secara efisien (menggunakan pluck/select minimal)
        $loadingPlanIds = DB::table('loading_line_plan')
            ->join(DB::raw("(
                SELECT loading_line.loading_plan_id, trolley.nama_trolley, trolley.id trolley_id
                FROM loading_line
                LEFT JOIN stocker_input ON stocker_input.id = loading_line.stocker_id
                LEFT JOIN trolley_stocker ON stocker_input.id = trolley_stocker.stocker_id
                LEFT JOIN trolley ON trolley.id = trolley_stocker.trolley_id
                {$detailDateFilter}
                GROUP BY loading_line.loading_plan_id
            ) loading_stock"), 'loading_stock.loading_plan_id', '=', 'loading_line_plan.id')
            ->pluck('loading_line_plan.id')
            ->toArray();

        if (empty($loadingPlanIds)) {
            return back()->with('error', 'Data tidak ditemukan.');
        }

        $innerDetailDateFilter = "AND COALESCE(loading_line.tanggal_loading, DATE(loading_line.updated_at)) BETWEEN '{$from}' AND '{$to}'";

        // Build SQL Query Utama
        $loadingPlanIdsStr = implode("','", $loadingPlanIds);
        $querySql = "
            SELECT
                COALESCE(loading_line.tanggal_loading, DATE(loading_line.updated_at)) tanggal_loading,
                loading_line.loading_plan_id,
                loading_line.nama_line,
                (
                    (COALESCE(dc_in_input.qty_awal, stocker_input.qty_ply_mod, stocker_input.qty_ply)) -
                    (COALESCE(MAX(dc_in_input.qty_reject), 0)) +
                    (COALESCE(MAX(dc_in_input.qty_replace), 0)) -
                    (COALESCE(MAX(secondary_in_input.qty_reject), 0)) +
                    (COALESCE(MAX(secondary_in_input.qty_replace), 0)) -
                    (COALESCE(MAX(secondary_inhouse_input.qty_reject), 0)) +
                    (COALESCE(MAX(secondary_inhouse_input.qty_replace), 0))
                ) qty_old,
                loading_line.qty qty_old_1,
                COALESCE(loading_qty.loading_qty, loading_line.qty) qty,
                trolley.id trolley_id,
                trolley.nama_trolley,
                stocker_input.id_qr_stocker,
                stocker_input.so_det_id,
                COALESCE(master_sb_ws.size, stocker_input.size) size,
                master_sb_ws.dest,
                stocker_input.shade,
                stocker_input.group_stocker,
                stocker_input.range_awal,
                stocker_input.range_akhir,
                master_sb_ws.id_act_cost act_costing_id,
                master_sb_ws.ws act_costing_ws,
                master_sb_ws.buyer,
                master_sb_ws.styleno style,
                TRIM(master_sb_ws.color) color,
                loading_line_plan.line_id,
                COALESCE(form_cut_input.no_form, form_cut_piece.no_form, form_cut_reject.no_form) no_form,
                COALESCE(form_cut_input.no_cut, form_cut_piece.no_cut, '-') no_cut,
                (CASE WHEN stocker_input.form_piece_id > 0 THEN 'PIECE' ELSE (CASE WHEN stocker_input.form_reject_id > 0 THEN 'REJECT' ELSE 'NORMAL' END) END) type,
                (CASE WHEN COALESCE(pcust.set_part_status, part_detail.part_status) = 'complement' THEN COALESCE(part_com.panel, part.panel) ELSE part.panel END) panel,
                (CASE WHEN COALESCE(pcust.set_part_status, part_detail.part_status) = 'complement' THEN COALESCE(part_com.panel_status, part.panel_status) ELSE part.panel_status END) panel_status,
                (CASE WHEN master_part.nama_part = 'STK' THEN CONCAT(master_part.nama_part, '-', master_part.bag) ELSE master_part.nama_part END) part,
                COALESCE(pcust.set_part_status, part_detail.part_status) part_status,
                loading_line.no_bon,
                DATE_FORMAT(loading_line.updated_at, '%H:%i:%s') waktu_loading,
                users.username AS user,
                stocker_input.notes
            FROM loading_line
            LEFT JOIN loading_line_plan ON loading_line_plan.id = loading_line.loading_plan_id
            LEFT JOIN stocker_input ON stocker_input.id = loading_line.stocker_id
            LEFT JOIN part_detail ON stocker_input.part_detail_id = part_detail.id
            LEFT JOIN part ON part.id = part_detail.part_id
            LEFT JOIN part_detail part_detail_com ON part_detail_com.id = part_detail.from_part_detail AND part_detail.part_status = 'complement'
            LEFT JOIN part part_com ON part_com.id = part_detail_com.part_id
            LEFT JOIN master_part ON master_part.id = part_detail.master_part_id
            LEFT JOIN form_cut_input ON form_cut_input.id = stocker_input.form_cut_id
            LEFT JOIN form_cut_reject ON form_cut_reject.id = stocker_input.form_reject_id
            LEFT JOIN form_cut_piece ON form_cut_piece.id = stocker_input.form_piece_id
            LEFT JOIN dc_in_input ON dc_in_input.id_qr_stocker = stocker_input.id_qr_stocker
            LEFT JOIN secondary_in_input ON secondary_in_input.id_qr_stocker = stocker_input.id_qr_stocker
            LEFT JOIN secondary_inhouse_input ON secondary_inhouse_input.id_qr_stocker = stocker_input.id_qr_stocker
            LEFT JOIN trolley_stocker ON stocker_input.id = trolley_stocker.stocker_id
            LEFT JOIN trolley ON trolley.id = trolley_stocker.trolley_id
            LEFT JOIN master_sb_ws ON master_sb_ws.id_so_det = stocker_input.so_det_id
            LEFT JOIN part_custom pcust ON pcust.part_id = part.id AND pcust.part_detail_id = part_detail.id AND pcust.color = master_sb_ws.color and ".DcService::partCustomCondition('loading_line.tanggal_loading', 'form_cut_input')."
            LEFT JOIN master_size_new ON master_size_new.size = master_sb_ws.size
            LEFT JOIN users ON users.id = loading_line.created_by
            LEFT JOIN (
                SELECT
                    s.id_qr_stocker,
                    COALESCE(
                        MIN(ll.qty) OVER (
                            PARTITION BY
                            (CASE WHEN COALESCE(pcust.set_part_status, pd.part_status) = 'complement' THEN COALESCE(p_com.panel, p.panel) ELSE p.panel END),
                                s.form_cut_id,
                                s.form_reject_id,
                                s.form_piece_id,
                                s.so_det_id,
                                s.size,
                                s.group_stocker,
                                s.ratio,
                                s.stocker_reject
                        ),
                        ll.qty
                    ) AS loading_qty
                FROM loading_line ll
                JOIN stocker_input s ON s.id = ll.stocker_id
                LEFT JOIN master_sb_ws msb ON msb.id_so_det = s.so_det_id
                LEFT JOIN part_detail pd ON pd.id = s.part_detail_id
                LEFT JOIN part p ON p.id = pd.part_id
                LEFT JOIN part_detail pd_com ON pd_com.id = pd.from_part_detail AND pd.part_status = 'complement'
                LEFT JOIN part p_com ON p_com.id = pd_com.part_id
                LEFT JOIN part_custom pcust ON pcust.part_id = p.id AND pcust.part_detail_id = pd.id AND pcust.color = msb.color and ".DcService::partCustomCondition('ll.tanggal_loading')."
                WHERE ll.tanggal_loading BETWEEN '{$from}' AND '{$to}'
                    AND COALESCE(s.cancel, 'n') != 'y'
                    AND (s.notes IS NULL OR s.notes NOT LIKE '%STOCKER MANUAL%')
            ) AS loading_qty ON loading_qty.id_qr_stocker = stocker_input.id_qr_stocker
            WHERE (stocker_input.cancel IS NULL OR stocker_input.cancel != 'Y')
                AND loading_line_plan.id IN ('{$loadingPlanIdsStr}')
                AND NOT (COALESCE(master_part.nama_part, '') = 'STK' AND COALESCE(stocker_input.notes, '') = 'INJECT 10-11-2026 10:00')
                {$innerDetailDateFilter}
            GROUP BY stocker_input.id_qr_stocker

            UNION ALL

            SELECT
                tanggal AS tanggal_loading,
                NULL AS loading_plan_id,
                'INJECT' AS nama_line,
                qty AS qty_old,
                qty AS qty_old_1,
                qty AS qty,
                NULL AS trolley_id,
                NULL AS nama_trolley,
                NULL AS id_qr_stocker,
                NULL AS so_det_id,
                size,
                NULL AS dest,
                NULL AS shade,
                NULL AS group_stocker,
                NULL AS range_awal,
                NULL AS range_akhir,
                NULL AS act_costing_id,
                ws AS act_costing_ws,
                buyer,
                style,
                color,
                NULL AS line_id,
                'INJECT' AS no_form,
                NULL AS no_cut,
                NULL AS type,
                panel,
                NULL AS panel_status,
                part,
                NULL AS part_status,
                'INJECT' AS no_bon,
                NULL AS waktu_loading,
                'INJECT' AS user,
                'INJECT' AS notes
            FROM dc_loading_inject
            WHERE tanggal BETWEEN '{$from}' AND '{$to}'
            GROUP BY ws, color, size, panel, part
        ";

        // 2. Gunakan DB::cursor() / LazyCollection untuk Streaming Data dari Database
        $excel = FastExcel::create('Loading Line Report');
        $sheet = $excel->getSheet();

        // Title & Header setup
        $sheet->writeTo('A1', 'Loading Line Report', ['font-size' => 16]);
        $sheet->mergeCells('A1:U1');

        $headers = [
            'A2' => 'Tanggal Loading', 'B2' => 'Nama Line', 'C2' => 'WS', 'D2' => 'Buyer',
            'E2' => 'Style', 'F2' => 'Color', 'G2' => 'Panel', 'H2' => 'Part',
            'I2' => 'Size', 'J2' => 'No Cut', 'K2' => 'No Form', 'L2' => 'Type',
            'M2' => 'No Bon', 'N2' => 'QR Stocker', 'O2' => 'Range Awal', 'P2' => 'Range Akhir',
            'Q2' => 'Trolley', 'R2' => 'Qty', 'S2' => 'Waktu Loading', 'T2' => 'User',
            'U2' => 'Part Status', 'V2' => 'Stocker Notes'
        ];

        foreach ($headers as $cell => $text) {
            $sheet->writeTo($cell, $text)->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        }

        // 3. Tulis baris secara streaming satu per satu langsung ke file
        foreach (DB::cursor($querySql) as $row) {
            $rowArr = [
                $row->tanggal_loading ?? "-",
                $row->nama_line ?? "-",
                $row->act_costing_ws ?? "-",
                $row->buyer ?? "-",
                $row->style ?? "-",
                $row->color ?? "-",
                $row->panel ? $row->panel : "-",
                $row->part ? $row->part : "-",
                $row->size ?? "-",
                $row->no_cut ?? "-",
                $row->no_form ?? "-",
                $row->type ?? "-",
                $row->no_bon ?? "-",
                $row->id_qr_stocker ?? "-",
                $row->range_awal ?? "-",
                $row->range_akhir ?? "-",
                $row->nama_trolley ?? "-",
                $row->qty,
                $row->waktu_loading ?? "-",
                $row->user ?? "-",
                $row->part_status ?? "-",
                $row->notes ?? "-",
            ];

            $sheet->writeRow($rowArr)->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        }

        $filename = 'Laporan Loading '.$from.' - '.$to.' ('.Carbon::now()->format('Y-m-d H:i:s').').xlsx';
        return $excel->download($filename);
    }

    public function summary(Request $request) {
        ini_set("max_execution_time", 36000);

        if ($request->ajax()) {

            // group_mode: "daily" (default, group per tanggal) atau "range" (satu baris per kombinasi, tanpa group tanggal)
            $rangeMode = $request->group_mode === 'range';
            $panelMode = $request->panel_mode === 'with_panel';

            $dateFilter = "";
            if ($request->dateFrom || $request->dateTo) {
                $dateFilter = "HAVING ";
                $dateFromFilter = " loading_stock.tanggal_loading >= '".($request->dateFrom ? $request->dateFrom : date("Y-m-d"))."' ";
                $dateToFilter = " loading_stock.tanggal_loading <= '".($request->dateTo ? $request->dateTo : date("Y-m-d"))."' ";

                if ($request->dateFrom && $request->dateTo) {
                    $dateFilter .= $dateFromFilter." AND ".$dateToFilter;
                } else {
                    if ($request->dateTo) {
                        $dateFilter .= $dateFromFilter;
                    }

                    if ($request->dateFrom) {
                        $dateFilter .= $dateToFilter;
                    }
                }
            }

            $innerDateFilter = "WHERE (stocker_input.cancel IS NULL OR stocker_input.cancel != 'Y')";
            if ($request->dateFrom || $request->dateTo) {
                $innerDateFilter .= " AND ";
                $innerDateFromFilter = " loading_line.tanggal_loading >= '".($request->dateFrom ? $request->dateFrom : date("Y-m-d"))."' ";
                $innerDateToFilter = " loading_line.tanggal_loading <= '".($request->dateTo ? $request->dateTo : date("Y-m-d"))."' ";

                if ($request->dateFrom && $request->dateTo) {
                    $innerDateFilter .= $innerDateFromFilter." AND ".$innerDateToFilter;
                } else {
                    if ($request->dateTo) {
                        $innerDateFilter .= $innerDateFromFilter;
                    }

                    if ($request->dateFrom) {
                        $innerDateFilter .= $innerDateToFilter;
                    }
                }
            }

            $additionalFilter = "";
            if ($request->filter_line && count($request->filter_line) > 0) {
                $additionalFilter .= " and loading_stock.nama_line in (".addQuotesAround(implode("\n", $request->filter_line)).")";
            }
            if ($request->filter_ws && count($request->filter_ws) > 0) {
                $additionalFilter .= " and loading_line_plan.act_costing_ws in (".addQuotesAround(implode("\n", $request->filter_ws)).")";
            }
            if ($request->filter_style && count($request->filter_style) > 0) {
                $additionalFilter .= " and loading_line_plan.style in (".addQuotesAround(implode("\n", $request->filter_style)).")";
            }
            if ($request->filter_color && count($request->filter_color) > 0) {
                $additionalFilter .= " and loading_line_plan.color in (".addQuotesAround(implode("\n", $request->filter_color)).")";
            }
            if ($request->filter_size && count($request->filter_size) > 0) {
                $additionalFilter .= " and loading_stock.size in (".addQuotesAround(implode("\n", $request->filter_size)).")";
            }
            if ($request->filter_panel && count($request->filter_panel) > 0) {
                $additionalFilter .= " and loading_stock.panel in (".addQuotesAround(implode("\n", $request->filter_panel)).")";
            }
            if ($request->size_filter && count($request->size_filter) > 0) {
                $additionalFilter .= " and loading_stock.size in (".addQuotesAround(implode("\n", $request->size_filter)).")";
            }
            if ($request->panel_filter && count($request->panel_filter) > 0) {
                $additionalFilter .= " and loading_stock.panel in (".addQuotesAround(implode("\n", $request->panel_filter)).")";
            }

            $line = DB::select("
                SELECT
                    loading_stock.tanggal_loading,
                    loading_line_plan.id,
                    loading_line_plan.line_id,
                    loading_stock.nama_line,
                    loading_line_plan.act_costing_ws,
                    loading_line_plan.style,
                    loading_line_plan.color,
                    loading_stock.size size,
                    loading_stock.panel,
                    sum( loading_stock.qty ) loading_qty
                FROM
                    loading_line_plan
                    LEFT JOIN (
                        SELECT
                            MAX(COALESCE ( loading_line.tanggal_loading, DATE ( loading_line.updated_at ) )) tanggal_loading,
                            loading_line.loading_plan_id,
                            loading_line.nama_line,
                            (CASE WHEN COALESCE(pcust.set_part_status, part_detail.part_status) = 'complement' THEN COALESCE(part_com.panel, part.panel) ELSE part.panel END) as panel,
                            (
                                COALESCE ( dc_in_input.qty_awal, stocker_input.qty_ply_mod, stocker_input.qty_ply ) -
                                ( COALESCE ( dc_in_input.qty_reject, 0 )) + ( COALESCE ( dc_in_input.qty_replace, 0 )) -
                                ( COALESCE ( secondary_in_input.qty_reject, 0 )) + ( COALESCE ( secondary_in_input.qty_replace, 0 )) -
                                ( COALESCE ( secondary_inhouse_input.qty_reject, 0 )) + (COALESCE ( secondary_inhouse_input.qty_replace, 0 ))
                            ) qty_old,
                            MIN(loading_line.qty) qty,
                            trolley.id trolley_id,
                            trolley.nama_trolley,
                            stocker_input.so_det_id,
                            COALESCE(master_sb_ws.size, stocker_input.size) size,
                            master_size_new.urutan
                        FROM
                            loading_line
                            LEFT JOIN stocker_input ON stocker_input.id = loading_line.stocker_id
                            LEFT JOIN master_sb_ws ON master_sb_ws.id_so_det = stocker_input.so_det_id
                            LEFT JOIN part_detail ON part_detail.id = stocker_input.part_detail_id
                            LEFT JOIN part ON part.id = part_detail.part_id
                            left join part_detail part_detail_com on part_detail_com.id = part_detail.from_part_detail
                            left join part_custom pcust on pcust.part_id = part.id and pcust.part_detail_id = part_detail.id and pcust.color = master_sb_ws.color and ".DcService::partCustomCondition('COALESCE(loading_line.tanggal_loading, DATE(loading_line.updated_at))', null, 'stocker_input')."
                            left join part part_com on part_com.id = part_detail_com.part_id
                            LEFT JOIN dc_in_input ON dc_in_input.id_qr_stocker = stocker_input.id_qr_stocker
                            LEFT JOIN secondary_in_input ON secondary_in_input.id_qr_stocker = stocker_input.id_qr_stocker
                            LEFT JOIN secondary_inhouse_input ON secondary_inhouse_input.id_qr_stocker = stocker_input.id_qr_stocker
                            LEFT JOIN trolley_stocker ON stocker_input.id = trolley_stocker.stocker_id
                            LEFT JOIN trolley ON trolley.id = trolley_stocker.trolley_id
                            LEFT JOIN master_size_new ON master_size_new.size = master_sb_ws.size
                            ".$innerDateFilter."
                        GROUP BY
                            ".($panelMode ? "(CASE WHEN COALESCE(pcust.set_part_status, part_detail.part_status) = 'complement' THEN COALESCE(part_com.panel, part.panel) ELSE part.panel END)," : "")."
                            stocker_input.form_cut_id,
                            stocker_input.form_reject_id,
                            stocker_input.form_piece_id,
                            stocker_input.so_det_id,
                            stocker_input.size,
                            stocker_input.group_stocker,
                            stocker_input.ratio,
                            stocker_input.stocker_reject
                        ORDER BY
                            FIELD(part_detail.part_status, 'main', 'regular', 'complement') ASC
                    ) loading_stock ON loading_stock.loading_plan_id = loading_line_plan.id
                WHERE
                    loading_stock.tanggal_loading IS NOT NULL
                    ".$additionalFilter."
                GROUP BY
                    ".($rangeMode ? "" : "loading_stock.tanggal_loading,")."
                    loading_line_plan.line_id,
                    loading_line_plan.act_costing_ws,
                    loading_line_plan.color,
                    loading_stock.size
                    ".($panelMode ? ",loading_stock.panel" : "")."
                    ".($rangeMode ? "" : $dateFilter)."
                ORDER BY
                    ".($rangeMode ? "" : "loading_stock.tanggal_loading,")."
                    loading_line_plan.line_id,
                    loading_line_plan.act_costing_ws,
                    loading_line_plan.color,
                    loading_stock.so_det_id,
                    loading_stock.size,
                    loading_stock.urutan
                    ".($panelMode ? ",loading_stock.panel" : "")."
            ");

            if ($rangeMode) {
                // Tanpa group tanggal, kolom tanggal diisi dengan rentang yang dipilih
                $rangeLabel = ($request->dateFrom ?: date("Y-m-d"))." s/d ".($request->dateTo ?: date("Y-m-d"));

                foreach ($line as $row) {
                    $row->tanggal_loading = $rangeLabel;
                }
            }

            return DataTables::of($line)->toJson();
        }

        return view("dc.loading-line.summary-loading", ['page' => 'dashboard-dc', 'subPageGroup' => 'loading-dc', 'subPage' => 'summary-loading']);
    }

    public function filterSummary(Request $request) {
        $dateFilter = "";
        if ($request->dateFrom || $request->dateTo) {
            $dateFilter = "HAVING ";
            $dateFromFilter = " loading_stock.tanggal_loading >= '".($request->dateFrom ? $request->dateFrom : date("Y-m-d"))."' ";
            $dateToFilter = " loading_stock.tanggal_loading <= '".($request->dateTo ? $request->dateTo : date("Y-m-d"))."' ";

            if ($request->dateFrom && $request->dateTo) {
                $dateFilter .= $dateFromFilter." AND ".$dateToFilter;
            } else {
                if ($request->dateTo) {
                    $dateFilter .= $dateFromFilter;
                }

                if ($request->dateFrom) {
                    $dateFilter .= $dateToFilter;
                }
            }
        }

        $innerDateFilter = "WHERE (stocker_input.cancel IS NULL OR stocker_input.cancel != 'Y')";
        if ($request->dateFrom || $request->dateTo) {
            $innerDateFilter .= " AND ";
            $innerDateFromFilter = " loading_line.tanggal_loading >= '".($request->dateFrom ? $request->dateFrom : date("Y-m-d"))."' ";
            $innerDateToFilter = " loading_line.tanggal_loading <= '".($request->dateTo ? $request->dateTo : date("Y-m-d"))."' ";

            if ($request->dateFrom && $request->dateTo) {
                $innerDateFilter .= $innerDateFromFilter." AND ".$innerDateToFilter;
            } else {
                if ($request->dateTo) {
                    $innerDateFilter .= $innerDateFromFilter;
                }

                if ($request->dateFrom) {
                    $innerDateFilter .= $innerDateToFilter;
                }
            }
        }

        $line = collect(DB::select("
            SELECT
                loading_stock.tanggal_loading,
                loading_line_plan.id,
                loading_line_plan.line_id,
                loading_stock.nama_line,
                loading_line_plan.act_costing_ws,
                loading_line_plan.style,
                loading_line_plan.color,
                loading_stock.size size,
                loading_stock.panel,
                sum( loading_stock.qty ) loading_qty
            FROM
                loading_line_plan
                LEFT JOIN (
                    SELECT
                        MAX(COALESCE ( loading_line.tanggal_loading, DATE ( loading_line.updated_at ) )) tanggal_loading,
                        loading_line.loading_plan_id,
                        loading_line.nama_line,
                        (CASE WHEN COALESCE(pcust.set_part_status, part_detail.part_status) = 'complement' THEN COALESCE(part_com.panel, part.panel) ELSE part.panel END) as panel,
                        (
                            COALESCE ( dc_in_input.qty_awal, stocker_input.qty_ply_mod, stocker_input.qty_ply ) -
                            ( COALESCE ( dc_in_input.qty_reject, 0 )) + ( COALESCE ( dc_in_input.qty_replace, 0 )) -
                            ( COALESCE ( secondary_in_input.qty_reject, 0 )) + ( COALESCE ( secondary_in_input.qty_replace, 0 )) -
                            ( COALESCE ( secondary_inhouse_input.qty_reject, 0 )) + (COALESCE ( secondary_inhouse_input.qty_replace, 0 ))
                        ) qty_old,
                        MIN(loading_line.qty) qty,
                        trolley.id trolley_id,
                        trolley.nama_trolley,
                        stocker_input.so_det_id,
                        COALESCE(master_sb_ws.size, stocker_input.size) size,
                        master_size_new.urutan
                    FROM
                        loading_line
                        LEFT JOIN stocker_input ON stocker_input.id = loading_line.stocker_id
                        LEFT JOIN master_sb_ws ON master_sb_ws.id_so_det = stocker_input.so_det_id
                        LEFT JOIN part_detail ON part_detail.id = stocker_input.part_detail_id
                        LEFT JOIN part ON part.id = part_detail.part_id
                        left join part_detail part_detail_com on part_detail_com.id = part_detail.from_part_detail
                        left join part_custom pcust on pcust.part_id = part.id and pcust.part_detail_id = part_detail.id and pcust.color = master_sb_ws.color and ".DcService::partCustomCondition('COALESCE(loading_line.tanggal_loading, DATE(loading_line.updated_at))', null, 'stocker_input')."
                        left join part part_com on part_com.id = part_detail_com.part_id
                        LEFT JOIN dc_in_input ON dc_in_input.id_qr_stocker = stocker_input.id_qr_stocker
                        LEFT JOIN secondary_in_input ON secondary_in_input.id_qr_stocker = stocker_input.id_qr_stocker
                        LEFT JOIN secondary_inhouse_input ON secondary_inhouse_input.id_qr_stocker = stocker_input.id_qr_stocker
                        LEFT JOIN trolley_stocker ON stocker_input.id = trolley_stocker.stocker_id
                        LEFT JOIN trolley ON trolley.id = trolley_stocker.trolley_id
                        LEFT JOIN master_size_new ON master_size_new.size = master_sb_ws.size
                        ".$innerDateFilter."
                    GROUP BY
                        (CASE WHEN COALESCE(pcust.set_part_status, part_detail.part_status) = 'complement' THEN COALESCE(part_com.panel, part.panel) ELSE part.panel END),
                        stocker_input.form_cut_id,
                        stocker_input.form_reject_id,
                        stocker_input.form_piece_id,
                        stocker_input.so_det_id,
                        stocker_input.size,
                        stocker_input.group_stocker,
                        stocker_input.ratio,
                        stocker_input.stocker_reject
                    ORDER BY
                        FIELD(part_detail.part_status, 'main', 'regular', 'complement') ASC
                ) loading_stock ON loading_stock.loading_plan_id = loading_line_plan.id
            WHERE
                loading_stock.tanggal_loading IS NOT NULL
            GROUP BY
                loading_stock.tanggal_loading,
                loading_line_plan.line_id,
                loading_line_plan.act_costing_ws,
                loading_line_plan.color,
                loading_stock.size,
                loading_stock.panel
                ".$dateFilter."
            ORDER BY
                loading_stock.tanggal_loading,
                loading_line_plan.line_id,
                loading_line_plan.act_costing_ws,
                loading_line_plan.color,
                loading_stock.so_det_id,
                loading_stock.size,
                loading_stock.urutan,
                loading_stock.panel
        "));

        $lines = $line->groupBy("nama_line")->keys();
        $ws = $line->groupBy("act_costing_ws")->keys();
        $style = $line->groupBy("style")->keys();
        $color = $line->groupBy("color")->keys();
        $size = $line->groupBy("size")->keys();
        $panel = $line->groupBy("panel")->keys();

        return array(
            'lines' => $lines,
            'ws' => $ws,
            'style' => $style,
            'color' => $color,
            'size' => $size,
            'panel' => $panel,
        );
    }

    public function getTotalSummary(Request $request) {
        ini_set("max_execution_time", 36000);

        $panelMode = $request->panel_mode === 'with_panel';

        $dateFilter = "";
        if ($request->dateFrom || $request->dateTo) {
            $dateFilter = "HAVING ";
            $dateFromFilter = " loading_stock.tanggal_loading >= '".($request->dateFrom ? $request->dateFrom : date("Y-m-d"))."' ";
            $dateToFilter = " loading_stock.tanggal_loading <= '".($request->dateTo ? $request->dateTo : date("Y-m-d"))."' ";

            if ($request->dateFrom && $request->dateTo) {
                $dateFilter .= $dateFromFilter." AND ".$dateToFilter;
            } else {
                if ($request->dateTo) {
                    $dateFilter .= $dateFromFilter;
                }

                if ($request->dateFrom) {
                    $dateFilter .= $dateToFilter;
                }
            }
        }

        $innerDateFilter = "WHERE (stocker_input.cancel IS NULL OR stocker_input.cancel != 'Y')";
        if ($request->dateFrom || $request->dateTo) {
            $innerDateFilter .= " AND ";
            $innerDateFromFilter = " loading_line.tanggal_loading >= '".($request->dateFrom ? $request->dateFrom : date("Y-m-d"))."' ";
            $innerDateToFilter = " loading_line.tanggal_loading <= '".($request->dateTo ? $request->dateTo : date("Y-m-d"))."' ";

            if ($request->dateFrom && $request->dateTo) {
                $innerDateFilter .= $innerDateFromFilter." AND ".$innerDateToFilter;
            } else {
                if ($request->dateTo) {
                    $innerDateFilter .= $innerDateFromFilter;
                }

                if ($request->dateFrom) {
                    $innerDateFilter .= $innerDateToFilter;
                }
            }
        }

        $generalFilter = "";
        if ($request->tanggal_loading) {
            $generalFilter .= " AND loading_stock.tanggal_loading LIKE '%".$request->tanggal_loading."%'";
        }
        if ($request->nama_line) {
            $generalFilter .= " AND loading_stock.nama_line LIKE '%".$request->nama_line."%'";
        }
        if ($request->act_costing_ws) {
            $generalFilter .= " AND loading_line_plan.act_costing_ws LIKE '%".$request->act_costing_ws."%'";
        }
        if ($request->style) {
            $generalFilter .= " AND loading_line_plan.style LIKE '%".$request->style."%'";
        }
        if ($request->color) {
            $generalFilter .= " AND loading_line_plan.color LIKE '%".$request->color."%'";
        }
        if ($request->size) {
            $generalFilter .= " and loading_stock.size in (".addQuotesAround(implode("\n", $request->size_filter)).")";
        }
        if ($request->panel) {
            $generalFilter .= " and loading_stock.panel in (".addQuotesAround(implode("\n", $request->panel_filter)).")";
        }

        $additionalFilter = "";
        if ($request->filter_line && count($request->filter_line) > 0) {
            $additionalFilter .= " and loading_stock.nama_line in (".addQuotesAround(implode("\n", $request->filter_line)).")";
        }
        if ($request->filter_ws && count($request->filter_ws) > 0) {
            $additionalFilter .= " and loading_line_plan.act_costing_ws in (".addQuotesAround(implode("\n", $request->filter_ws)).")";
        }
        if ($request->filter_style && count($request->filter_style) > 0) {
            $additionalFilter .= " and loading_line_plan.style in (".addQuotesAround(implode("\n", $request->filter_style)).")";
        }
        if ($request->filter_color && count($request->filter_color) > 0) {
            $additionalFilter .= " and loading_line_plan.color in (".addQuotesAround(implode("\n", $request->filter_color)).")";
        }
        if ($request->filter_size && count($request->filter_size) > 0) {
            $additionalFilter .= " and loading_stock.size in (".addQuotesAround(implode("\n", $request->filter_size)).")";
        }
        if ($request->filter_panel && count($request->filter_panel) > 0) {
            $additionalFilter .= " and loading_stock.panel in (".addQuotesAround(implode("\n", $request->filter_panel)).")";
        }
        if ($request->size_filter && count($request->size_filter) > 0) {
            $additionalFilter .= " and loading_stock.size in (".addQuotesAround(implode("\n", $request->size_filter)).")";
        }
        if ($request->panel_filter && count($request->panel_filter) > 0) {
            $additionalFilter .= " and loading_stock.panel in (".addQuotesAround(implode("\n", $request->panel_filter)).")";
        }

        $line = DB::select("
                SELECT
                    loading_stock.tanggal_loading,
                    loading_line_plan.id,
                    loading_line_plan.line_id,
                    loading_stock.nama_line,
                    loading_line_plan.act_costing_ws,
                    loading_line_plan.style,
                    loading_line_plan.color,
                    loading_stock.size size,
                    sum( loading_stock.qty ) loading_qty
                FROM
                    loading_line_plan
                    LEFT JOIN (
                        SELECT
                            MAX(COALESCE ( loading_line.tanggal_loading, DATE ( loading_line.updated_at ) )) tanggal_loading,
                            loading_line.loading_plan_id,
                            loading_line.nama_line,
                            (CASE WHEN COALESCE(pcust.set_part_status, part_detail.part_status) = 'complement' THEN COALESCE(part_com.panel, part.panel) ELSE part.panel END) as panel,
                            (
                                COALESCE ( dc_in_input.qty_awal, stocker_input.qty_ply_mod, stocker_input.qty_ply ) -
                                ( COALESCE ( dc_in_input.qty_reject, 0 )) + ( COALESCE ( dc_in_input.qty_replace, 0 )) -
                                ( COALESCE ( secondary_in_input.qty_reject, 0 )) + ( COALESCE ( secondary_in_input.qty_replace, 0 )) -
                                ( COALESCE ( secondary_inhouse_input.qty_reject, 0 )) + (COALESCE ( secondary_inhouse_input.qty_replace, 0 ))
                            ) qty_old,
                            MIN(loading_line.qty) qty,
                            trolley.id trolley_id,
                            trolley.nama_trolley,
                            stocker_input.so_det_id,
                            COALESCE(master_sb_ws.size, stocker_input.size) size,
                            master_size_new.urutan
                        FROM
                            loading_line
                            LEFT JOIN stocker_input ON stocker_input.id = loading_line.stocker_id
                            LEFT JOIN master_sb_ws ON master_sb_ws.id_so_det = stocker_input.so_det_id
                            LEFT JOIN part_detail ON part_detail.id = stocker_input.part_detail_id
                            LEFT JOIN part ON part.id = part_detail.part_id
                            left join part_detail part_detail_com on part_detail_com.id = part_detail.from_part_detail
                            left join part_custom pcust on pcust.part_id = part.id and pcust.part_detail_id = part_detail.id and pcust.color = master_sb_ws.color and ".DcService::partCustomCondition('COALESCE(loading_line.tanggal_loading, DATE(loading_line.updated_at))', null, 'stocker_input')."
                            left join part part_com on part_com.id = part_detail_com.part_id
                            LEFT JOIN dc_in_input ON dc_in_input.id_qr_stocker = stocker_input.id_qr_stocker
                            LEFT JOIN secondary_in_input ON secondary_in_input.id_qr_stocker = stocker_input.id_qr_stocker
                            LEFT JOIN secondary_inhouse_input ON secondary_inhouse_input.id_qr_stocker = stocker_input.id_qr_stocker
                            LEFT JOIN trolley_stocker ON stocker_input.id = trolley_stocker.stocker_id
                            LEFT JOIN trolley ON trolley.id = trolley_stocker.trolley_id
                            LEFT JOIN master_size_new ON master_size_new.size = master_sb_ws.size
                            ".$innerDateFilter."
                        GROUP BY
                            ".($panelMode ? "(CASE WHEN COALESCE(pcust.set_part_status, part_detail.part_status) = 'complement' THEN COALESCE(part_com.panel, part.panel) ELSE part.panel END)," : "")."
                            stocker_input.form_cut_id,
                            stocker_input.form_reject_id,
                            stocker_input.form_piece_id,
                            stocker_input.so_det_id,
                            stocker_input.size,
                            stocker_input.group_stocker,
                            stocker_input.ratio,
                            stocker_input.stocker_reject
                        ORDER BY
                            FIELD(part_detail.part_status, 'main', 'regular', 'complement') ASC
                    ) loading_stock ON loading_stock.loading_plan_id = loading_line_plan.id
                WHERE
                    loading_stock.tanggal_loading IS NOT NULL
                    ".$additionalFilter."
                    ".$generalFilter."
                GROUP BY
                    loading_stock.tanggal_loading,
                    loading_line_plan.line_id,
                    loading_line_plan.act_costing_ws,
                    loading_line_plan.color,
                    loading_stock.size
                    ".($panelMode ? ",loading_stock.panel" : "")."
                    ".$dateFilter."
                ORDER BY
                    loading_stock.tanggal_loading,
                    loading_line_plan.line_id,
                    loading_line_plan.act_costing_ws,
                    loading_line_plan.color,
                    loading_stock.so_det_id,
                    loading_stock.size,
                    loading_stock.urutan
                    ".($panelMode ? ",loading_stock.panel" : "")."
            ");

        return $line ? array_sum(array_column($line, 'loading_qty')) : 0;
    }

    public function exportExcel(Request $request)
    {
        ini_set('memory_limit', '2048M');
        ini_set('max_execution_time', '3600');

        $dateFrom = $request->dateFrom ? $request->dateFrom : date('Y-m-d');
        $dateTo = $request->dateTo ? $request->dateTo : date('Y-m-d');
        $rangeMode = $request->group_mode === 'range';
        $panelMode = $request->panel_mode === 'with_panel';

        $innerDateFilter = "WHERE (stocker_input.cancel IS NULL OR stocker_input.cancel != 'Y')";
        if ($dateFrom || $dateTo) {
            $innerDateFilter .= " AND ";
            $innerDateFromFilter = " loading_line.tanggal_loading >= '".$dateFrom."' ";
            $innerDateToFilter = " loading_line.tanggal_loading <= '".$dateTo."' ";

            if ($dateFrom && $dateTo) {
                $innerDateFilter .= $innerDateFromFilter." AND ".$innerDateToFilter;
            } else {
                if ($dateTo) {
                    $innerDateFilter .= $innerDateFromFilter;
                }

                if ($dateFrom) {
                    $innerDateFilter .= $innerDateToFilter;
                }
            }
        }

        $dateFilter = "";
        if ($dateFrom || $dateTo) {
            $dateFilter = "HAVING ";
            $dateFromFilter = " loading_stock.tanggal_loading >= '".$dateFrom."' ";
            $dateToFilter = " loading_stock.tanggal_loading <= '".$dateTo."' ";

            if ($dateFrom && $dateTo) {
                $dateFilter .= $dateFromFilter." AND ".$dateToFilter;
            } else {
                if ($dateTo) {
                    $dateFilter .= $dateFromFilter;
                }

                if ($dateFrom) {
                    $dateFilter .= $dateToFilter;
                }
            }
        }

        $data = DB::select("
            SELECT
                loading_stock.tanggal_loading,
                loading_line_plan.id,
                loading_line_plan.line_id,
                loading_stock.nama_line,
                loading_line_plan.act_costing_ws,
                loading_line_plan.style,
                loading_line_plan.color,
                loading_stock.size size,
                loading_stock.panel,
                sum( loading_stock.qty ) loading_qty
            FROM
                loading_line_plan
                LEFT JOIN (
                    SELECT
                        MAX(COALESCE ( loading_line.tanggal_loading, DATE ( loading_line.updated_at ) )) tanggal_loading,
                        loading_line.loading_plan_id,
                        loading_line.nama_line,
                        (CASE WHEN COALESCE(pcust.set_part_status, part_detail.part_status) = 'complement' THEN COALESCE(part_com.panel, part.panel) ELSE part.panel END) as panel,
                        (
                            COALESCE ( dc_in_input.qty_awal, stocker_input.qty_ply_mod, stocker_input.qty_ply ) -
                            ( COALESCE ( dc_in_input.qty_reject, 0 )) + ( COALESCE ( dc_in_input.qty_replace, 0 )) -
                            ( COALESCE ( secondary_in_input.qty_reject, 0 )) + ( COALESCE ( secondary_in_input.qty_replace, 0 )) -
                            ( COALESCE ( secondary_inhouse_input.qty_reject, 0 )) + (COALESCE ( secondary_inhouse_input.qty_replace, 0 ))
                        ) qty_old,
                        MIN(loading_line.qty) qty,
                        trolley.id trolley_id,
                        trolley.nama_trolley,
                        stocker_input.so_det_id,
                        COALESCE(master_sb_ws.size, stocker_input.size) size,
                        master_size_new.urutan
                    FROM
                        loading_line
                        LEFT JOIN stocker_input ON stocker_input.id = loading_line.stocker_id
                        LEFT JOIN master_sb_ws ON master_sb_ws.id_so_det = stocker_input.so_det_id
                        LEFT JOIN part_detail ON part_detail.id = stocker_input.part_detail_id
                        LEFT JOIN part ON part.id = part_detail.part_id
                        left join part_detail part_detail_com on part_detail_com.id = part_detail.from_part_detail
                        left join part_custom pcust on pcust.part_id = part.id and pcust.part_detail_id = part_detail.id and pcust.color = master_sb_ws.color and ".DcService::partCustomCondition('COALESCE(loading_line.tanggal_loading, DATE(loading_line.updated_at))', null, 'stocker_input')."
                        left join part part_com on part_com.id = part_detail_com.part_id
                        LEFT JOIN dc_in_input ON dc_in_input.id_qr_stocker = stocker_input.id_qr_stocker
                        LEFT JOIN secondary_in_input ON secondary_in_input.id_qr_stocker = stocker_input.id_qr_stocker
                        LEFT JOIN secondary_inhouse_input ON secondary_inhouse_input.id_qr_stocker = stocker_input.id_qr_stocker
                        LEFT JOIN trolley_stocker ON stocker_input.id = trolley_stocker.stocker_id
                        LEFT JOIN trolley ON trolley.id = trolley_stocker.trolley_id
                        LEFT JOIN master_size_new ON master_size_new.size = master_sb_ws.size
                        ".$innerDateFilter."
                    GROUP BY
                        ".($panelMode ? "(CASE WHEN COALESCE(pcust.set_part_status, part_detail.part_status) = 'complement' THEN COALESCE(part_com.panel, part.panel) ELSE part.panel END)," : "")."
                        stocker_input.form_cut_id,
                        stocker_input.form_reject_id,
                        stocker_input.form_piece_id,
                        stocker_input.so_det_id,
                        stocker_input.size,
                        stocker_input.group_stocker,
                        stocker_input.ratio,
                        stocker_input.stocker_reject
                    ORDER BY
                        FIELD(part_detail.part_status, 'main', 'regular', 'complement') ASC
                ) loading_stock ON loading_stock.loading_plan_id = loading_line_plan.id
            WHERE
                loading_stock.tanggal_loading IS NOT NULL
            GROUP BY
                ".($rangeMode ? "" : "loading_stock.tanggal_loading,")."
                loading_line_plan.line_id,
                loading_line_plan.act_costing_ws,
                loading_line_plan.color,
                loading_stock.size
                ".($panelMode ? ",loading_stock.panel" : "")."
                ".($rangeMode ? "" : $dateFilter)."
            ORDER BY
                ".($rangeMode ? "" : "tanggal,")."
                act_costing_ws,
                color,
                size,
                urutan
                ".($panelMode ? ",loading_stock.panel" : "")."
        ");

        if ($rangeMode) {
            // Tanpa group tanggal, kolom tanggal diisi dengan rentang yang dipilih
            foreach ($data as $row) {
                $row->tanggal_loading = $dateFrom." s/d ".$dateTo;
            }
        }

        // Create Excel file using FastExcel
        $excel = FastExcel::create('Loading Report');
        $sheet = $excel->getSheet();

        // Title
        $sheet->writeTo('A1', 'Loading Report', ['font-size' => 16]);
        $mergeTitle = $panelMode ? 'A1:J1' : 'A1:I1';
        $sheet->mergeCells($mergeTitle);

        // Headers
        // $sheet->writeTo('A2', 'Tanggal Loading')->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        // $sheet->writeTo('B2', 'Line ID')->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        // $sheet->writeTo('C2', 'Nama Line')->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        // $sheet->writeTo('D2', 'WS')->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        // $sheet->writeTo('E2', 'Style')->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        // $sheet->writeTo('F2', 'Color')->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        // $sheet->writeTo('G2', 'Size')->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        // $sheet->writeTo('H2', 'Loading Qty')->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        // $sheet->writeTo('I2', 'Plan ID')->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $header = array_merge(
            [
                'Tanggal Loading' => $rangeMode ? '@string' : '@date',
                'Line ID'         => '@string',
                'Nama Line'       => '@string',
                'WS'              => '@string',
                'Style'           => '@string',
                'Color'           => '@string',
                'Size'            => '@string',
            ],
            $panelMode ? ['Panel' => '@string'] : [],
            [
                'Loading Qty'     => '@integer',
                'Plan ID'         => '@integer',
            ]
        );
        $sheet->setTopLeftCell('A2');
        $sheet->writeHeader($header)->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        collect($data)->chunk(1000)->each(function ($rows) use ($sheet, $panelMode) {
            $sheet->writeAreas();

            foreach ($rows as $row) {
                $rowArr = array_merge(
                    [
                        $row->tanggal_loading ?? "-",
                        $row->line_id ?? "-",
                        $row->nama_line ?? "-",
                        $row->act_costing_ws ?? "-",
                        $row->style ?? "-",
                        $row->color ?? "-",
                        $row->size ?? "-",
                    ],
                    $panelMode ? [$row->panel ?? "-"] : [],
                    [
                        $row->loading_qty,
                        $row->id ?? "-",
                    ]
                );

                $sheet->writeRow($rowArr)->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
            }
        });

        $filename = 'Laporan Loading '.$dateFrom.' - '.$dateTo.' ('.Carbon::now()->format('Y-m-d H:i:s').').xlsx';

        return $excel->download($filename);
    }

    public function modifyLoadingLine(Request $request)
    {
        ini_set("max_execution_time", 36000);

        if ($request->ajax()) {
            $stockerIds = addQuotesAround($request->stocker_ids);

            $stockerDatas = Stocker::whereRaw("id_qr_stocker in (".$stockerIds.")")->get();

            $allStockerIds = [];
            foreach($stockerDatas as $stockerData) {
                $similarStockerData = Stocker::where(($stockerData->form_piece_id ? "form_piece_id" : ($stockerData->form_reject_id > 0 ? "form_reject_id" : "form_cut_id")), ($stockerData->form_piece_id ? $stockerData->form_piece_id : ($stockerData->form_reject_id > 0 ? $stockerData->form_reject_id : $stockerData->form_cut_id)))->
                    where("so_det_id", $stockerData->so_det_id)->
                    where("size", $stockerData->size)->
                    where("group_stocker", $stockerData->group_stocker)->
                    where("ratio", $stockerData->ratio)->
                    where("stocker_reject", $stockerData->stocker_reject)->
                    get();

                array_push($allStockerIds, ...$similarStockerData->pluck('id')->toArray());
            }

            $loadingLines = LoadingLine::selectRaw("
                    GROUP_CONCAT(stocker_input.id SEPARATOR ', ') ids,
                    GROUP_CONCAT(loading_line.id SEPARATOR ', ') loading_line_ids,
                    GROUP_CONCAT(stocker_input.id SEPARATOR ', ') stocker_ids,
                    GROUP_CONCAT(stocker_input.id_qr_stocker SEPARATOR ', ') stocker_ids_qr,
                    loading_line.tanggal_loading,
                    loading_line.nama_line,
                    stocker_input.act_costing_ws,
                    stocker_input.color,
                    COALESCE(stocker_input.size, master_sb_ws.size) size,
                    GROUP_CONCAT(DISTINCT stocker_input.lokasi SEPARATOR ' || ') as lokasi,
                    GROUP_CONCAT(DISTINCT trolley.nama_trolley SEPARATOR ' || ') as trolley,
                    GROUP_CONCAT(COALESCE(COALESCE(stocker_input.qty_ply, stocker_input.qty_ply_mod), '-') SEPARATOR ' || ') qty,
                    GROUP_CONCAT(COALESCE((dc_in_input.qty_awal - dc_in_input.qty_reject + dc_in_input.qty_replace), '-') SEPARATOR ' || ') dc_qty,
                    GROUP_CONCAT(COALESCE((secondary_in_input.qty_awal - secondary_in_input.qty_reject + secondary_in_input.qty_replace), '-') SEPARATOR ' || ') secondary_in_qty,
                    GROUP_CONCAT(COALESCE((secondary_inhouse_input.qty_awal - secondary_inhouse_input.qty_reject + secondary_in_input.qty_replace), '-') SEPARATOR ' || ') secondary_inhouse_qty,
                    MIN(loading_line.qty) loading_qty,
                    CONCAT(stocker_input.range_awal, ' - ', stocker_input.range_akhir) range_awal_akhir
                ")->
                leftJoin("stocker_input", "stocker_input.id", "=", "loading_line.stocker_id")->
                leftJoin("dc_in_input", "dc_in_input.id_qr_stocker", "=", "stocker_input.id_qr_stocker")->
                leftJoin("secondary_in_input", "secondary_in_input.id_qr_stocker", "=", "stocker_input.id_qr_stocker")->
                leftJoin("secondary_inhouse_input", "secondary_inhouse_input.id_qr_stocker", "=", "stocker_input.id_qr_stocker")->
                leftJoin("trolley_stocker", "trolley_stocker.stocker_id", "=", "stocker_input.id")->
                leftJoin("trolley", "trolley.id", "=", "trolley_stocker.trolley_id")->
                leftJoin("master_sb_ws", "master_sb_ws.id_so_det", "=", "stocker_input.so_det_id")->
                whereIn("stocker_input.id", $allStockerIds)->
                groupBy('stocker_input.form_cut_id', 'stocker_input.form_reject_id', 'stocker_input.form_piece_id', 'stocker_input.so_det_id', 'stocker_input.size', 'stocker_input.group_stocker', 'stocker_input.ratio', 'stocker_input.stocker_reject')->
                get();

            return DataTables::of($loadingLines)->toJson();
        }

        $lines = UserLine::where('Groupp', 'SEWING')->whereRaw('(Locked != 1 || Locked is NULL)')->orderBy('line_id', 'asc')->get();

        return view("dc.loading-line.modify-loading-line", ['page' => 'dashboard-dc', 'subPageGroup' => 'loading-dc', 'subPage' => 'modify-loading-line', 'lines' => $lines]);
    }

    public function modifyLoadingLineUpdate(Request $request) {
        $stockerIds = addQuotesAround($request->stockerIds);

        // Check Closing (tanggal tujuan)
        if ($request->tanggal_loading && checkClosingDate($request->tanggal_loading)) {
            return [
                "status" => 400,
                "message" => "Tanggal loading tujuan berada di periode yang sudah ditutup.",
                "additional" => "Closing"
            ];
        }

        // Check Closing
        $dataCheckClosing = DB::table("loading_line")
            ->selectRaw("loading_line.*")
            ->leftJoin("stocker_input", "stocker_input.id", "=", "loading_line.stocker_id")
            ->whereRaw("stocker_input.id_qr_stocker in (" . $stockerIds . ")")
            ->get();

        foreach ($dataCheckClosing as $data) {
            if (checkClosingDate($data->tanggal_loading)) {
                return [
                    "status" => 400,
                    "message" => "Data tidak dapat disimpan karena periode sudah ditutup.",
                    "additional" => "Closing"
                ];
            }
        }

        $stockerDatas = Stocker::whereRaw("id_qr_stocker in (".$stockerIds.")")->get();

        $allLoadingLineIds = [];
        foreach($stockerDatas as $stockerData) {
            $similarStockerData = Stocker::selectRaw("loading_line.id")->
                leftJoin("loading_line", "loading_line.stocker_id", "=", "stocker_input.id")->
                where(($stockerData->form_piece_id > 0 ? "stocker_input.form_piece_id" : ($stockerData->form_reject_id > 0 ? "stocker_input.form_reject_id" : "stocker_input.form_cut_id")), ($stockerData->form_piece_id > 0 ? $stockerData->form_piece_id : ($stockerData->form_reject_id > 0 ? $stockerData->form_reject_id : $stockerData->form_cut_id)))->
                where("stocker_input.so_det_id", $stockerData->so_det_id)->
                where("stocker_input.size", $stockerData->size)->
                where("stocker_input.group_stocker", $stockerData->group_stocker)->
                where("stocker_input.ratio", $stockerData->ratio)->
                where("stocker_input.stocker_reject", $stockerData->stocker_reject)->
                get();

            array_push($allLoadingLineIds, ...$similarStockerData->pluck('id')->toArray());
        }

        $lines = UserLine::where('Groupp', 'SEWING')->whereRaw('(Locked != 1 || Locked is NULL)')->orderBy('line_id', 'asc')->get();

        // Validasi Line tujuan (jika diisi)
        if ($request->lineId && !$lines->where("line_id", $request->lineId)->first()) {
            return array(
                "status" => 400,
                "message" => "Line tidak ditemukan. Harap tentukan Line yang valid.",
            );
        }

        $loadingLines = LoadingLine::whereIn("id", $allLoadingLineIds)->get();

        // Check Closing (semua loading line stocker serupa yang akan ikut diubah)
        foreach ($loadingLines as $loadingLine) {
            if (checkClosingDate($loadingLine->tanggal_loading)) {
                return [
                    "status" => 400,
                    "message" => "Data tidak dapat disimpan karena ada stocker serupa di periode yang sudah ditutup.",
                    "additional" => "Closing"
                ];
            }
        }

        $success = [];
        $fails = [];

        DB::beginTransaction();
        try {
            foreach ($loadingLines as $loadingLine) {
                // Tidak ada Line tujuan dan Line sebelumnya kosong, lewati
                if (!$request->lineId && !$loadingLine->line_id) {
                    array_push($fails, $loadingLine->id);
                    continue;
                }

                if ($loadingLine->loadingPlan) {
                    $line = $lines->where("line_id", ($request->lineId ? $request->lineId : $loadingLine->line_id))->first();

                    $loadingLinePlan = LoadingLinePlan::where("line_id", ($request->lineId ? $request->lineId : $loadingLine->line_id))->
                        where("act_costing_id", $loadingLine->stocker->masterSbWs->id_act_cost)->
                        where("color", $loadingLine->stocker->masterSbWs->color)->
                        where("tanggal", ($request->tanggal_loading ? $request->tanggal_loading : $loadingLine->tanggal_loading))->
                        first();

                    if ($loadingLinePlan) {
                        $loadingLine->line_id = $request->lineId ? $request->lineId : $loadingLine->line_id;
                        $loadingLine->nama_line = $line ? $line->username : $loadingLine->nama_line;
                        $loadingLine->loading_plan_id = $loadingLinePlan->id;
                        if ($request->tanggal_loading) {
                            $loadingLine->tanggal_loading = $request->tanggal_loading;
                        }
                        if ($request->qty_reject > 0) {
                            $loadingLine->qty = $loadingLine->qty - $request->qty_reject;
                        }
                        if ($request->qty_replace > 0) {
                            $loadingLine->qty = $loadingLine->qty + $request->qty_replace;
                        }
                        $loadingLine->save();

                        array_push($success, $loadingLine->id);
                    } else {
                        $lastLoadingPlan = LoadingLinePlan::selectRaw("MAX(kode) latest_kode")->first();
                        $lastLoadingPlanNumber = intval(substr($lastLoadingPlan->latest_kode, -5)) + 1;
                        $kodeLoadingPlan = 'LLP'.sprintf('%05s', $lastLoadingPlanNumber);

                        $newLoadingPlan = LoadingLinePlan::create([
                            "line_id" => ($request->lineId ? $request->lineId : $loadingLine->line_id),
                            "kode" => $kodeLoadingPlan,
                            "act_costing_id" => $loadingLine->stocker->masterSbWs->id_act_cost,
                            "act_costing_ws" => $loadingLine->stocker->act_costing_ws,
                            "buyer" => $loadingLine->stocker->masterSbWs->buyer,
                            "style" => $loadingLine->stocker->masterSbWs->styleno,
                            "color" => $loadingLine->stocker->masterSbWs->color,
                            "target_sewing" => $loadingLine->loadingPlan->target_sewing,
                            "target_loading" => $loadingLine->loadingPlan->target_loading,
                            "tanggal" => ($request->tanggal_loading ? $request->tanggal_loading : $loadingLine->tanggal_loading)
                        ]);

                        $loadingLine->line_id = $request->lineId ? $request->lineId : $loadingLine->line_id;
                        $loadingLine->nama_line = $line ? $line->username : $loadingLine->nama_line;
                        $loadingLine->loading_plan_id = $newLoadingPlan->id;
                        if ($request->tanggal_loading) {
                            $loadingLine->tanggal_loading = $request->tanggal_loading;
                        }
                        if ($request->qty_reject > 0) {
                            $loadingLine->qty = $loadingLine->qty - $request->qty_reject;
                        }
                        if ($request->qty_replace > 0) {
                            $loadingLine->qty = $loadingLine->qty + $request->qty_replace;
                        }
                        $loadingLine->save();

                        array_push($success, $loadingLine->id);
                    }
                } else {
                    array_push($fails, $loadingLine->id);
                }
            }
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            return array(
                "status" => 400,
                "message" => "Terjadi kesalahan, tidak ada data yang diubah. <br> ".$e->getMessage(),
            );
        }

        return array(
            "status" => 200,
            "message" => "Berhasil '".count($success)."' <br> Gagal ".count($fails),
        );
    }

    public function modifyLoadingLineDelete(Request $request) {
        $stockerIds = addQuotesAround($request->stockerIds);

        // Check Closing
        $dataCheckClosing = DB::table("loading_line")
            ->selectRaw("loading_line.*")
            ->leftJoin("stocker_input", "stocker_input.id", "=", "loading_line.stocker_id")
            ->whereRaw("stocker_input.id_qr_stocker in (" . $stockerIds . ")")
            ->get();

        foreach ($dataCheckClosing as $data) {
            if (checkClosingDate($data->tanggal_loading)) {
                return [
                    "status" => 400,
                    "message" => "Data tidak dapat disimpan karena periode sudah ditutup.",
                    "additional" => "Closing"
                ];
            }
        }

        $stockerDatas = Stocker::whereRaw("id_qr_stocker in (".$stockerIds.")")->get();

        $stockerIds = [];
        foreach($stockerDatas as $stockerData) {
            $similarStockerData = Stocker::selectRaw("stocker_input.id")->
                leftJoin("loading_line", "loading_line.stocker_id", "=", "stocker_input.id")->
                where(($stockerData->form_piece_id > 0 ? "stocker_input.form_piece_id" : ($stockerData->form_reject_id > 0 ? "stocker_input.form_reject_id" : "stocker_input.form_cut_id")), ($stockerData->form_piece_id > 0 ? $stockerData->form_piece_id : ($stockerData->form_reject_id > 0 ? $stockerData->form_reject_id : $stockerData->form_cut_id)))->
                where("stocker_input.so_det_id", $stockerData->so_det_id)->
                where("stocker_input.size", $stockerData->size)->
                where("stocker_input.group_stocker", $stockerData->group_stocker)->
                where("stocker_input.ratio", $stockerData->ratio)->
                where("stocker_input.stocker_reject", $stockerData->stocker_reject)->
                get();

            array_push($stockerIds, ...$similarStockerData->pluck('id')->toArray());
        }

        // Hapus / update per model (bukan query massal) supaya tercatat di activity_log
        $deleteLoadingLine = DB::transaction(function () use ($stockerIds) {
            return LoadingLine::whereIn("stocker_id", $stockerIds)->get()->each->delete()->count();
        });

        if ($deleteLoadingLine) {
            TrolleyStocker::whereIn("stocker_id", $stockerIds)->get()->each->update(["status" => "active"]);
            $updateStocker = Stocker::whereIn("id", $stockerIds)->update(["status" => "trolley"]);

            return array(
                "status" => 200,
                "message" => "Berhasil dihapus.",
            );
        }

        return array(
            "status" => 400,
            "message" => "Terjadi kesalahan.",
        );
    }
}
