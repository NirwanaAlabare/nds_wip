<?php

namespace App\Http\Controllers\Stocker;

use App\Http\Controllers\Controller;
use App\Models\Stocker\Stocker;
use App\Models\Stocker\StockerDetail;
use App\Models\Stocker\StockerGroupNotes;
use App\Models\Stocker\BypassStockerLog;
use App\Models\Cutting\FormCutInput;
use App\Models\Cutting\FormCutInputDetail;
use App\Models\Cutting\FormCutInputDetailLap;
use App\Models\Cutting\FormCutInputDetailOutput;
use App\Models\Cutting\FormCutInputDetailOutputLog;
use App\Models\Cutting\FormCutReject;
use App\Models\Cutting\FormCutPiece;
use App\Models\Cutting\FormCutPieceDetail;
use App\Models\Cutting\FormCutPieceDetailSize;
use App\Models\Marker\Marker;
use App\Models\Marker\MarkerDetail;
use App\Models\Marker\SubSize;
use App\Models\Part\Part;
use App\Models\Part\PartDetail;
use App\Models\Part\PartForm;
use App\Models\Stocker\ModifySizeQty;
use App\Models\Stocker\MonthCount;
use App\Models\Stocker\YearSequence;
use App\Models\Stocker\StockerAdditional;
use App\Models\Stocker\StockerAdditionalDetail;
use App\Models\MasterSbWs;
use App\Models\Dc\DCIn;
use App\Models\Stocker\StockerSeparate;
use App\Models\Stocker\StockerSeparateDetail;
use App\Models\SignalBit\SoDet;
use App\Models\SignalBit\Rft;
use App\Models\SignalBit\Defect;
use App\Models\SignalBit\Reject;
use App\Models\SignalBit\OutputPacking;
use App\Exports\Stocker\StockerListExport;
use App\Exports\Stocker\StockerListDetailExport;
use App\Services\StockerService;
use App\Services\SewingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Yajra\DataTables\Facades\DataTables;
use Maatwebsite\Excel\Facades\Excel;
use Carbon\Carbon;
use DB;
use QrCode;
use PDF;

class StockerController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $additionalQuery = "";
            $additionalQuery1 = "";

            if ($request->dateFrom) {
                $additionalQuery .= ' AND DATE(form_cut_input.waktu_selesai) >= "'.$request->dateFrom.'"';
                $additionalQuery1 .= ' AND DATE(form_cut_piece.waktu_selesai) >= "'.$request->dateFrom.'"';
            }

            if ($request->dateTo) {
                $additionalQuery .= ' AND DATE(form_cut_input.waktu_selesai) <= "'.$request->dateTo.'"';
                $additionalQuery1 .= ' AND DATE(form_cut_piece.waktu_selesai) <= "'.$request->dateTo.'"';
            }

            $formCutInputs = DB::select("
                SELECT
                    form_cut_input.id form_cut_id,
                    form_cut_input.id_marker,
                    form_cut_input.no_form,
                    part.id part_id,
                    part.kode part_kode,
                    DATE ( form_cut_input.waktu_selesai ) tanggal_selesai,
                    users.NAME nama_meja,
                    marker_input.id AS marker_id,
                    marker_input.act_costing_ws,
                    marker_input.buyer,
                    marker_input.urutan_marker,
                    marker_input.style,
                    UPPER(TRIM(marker_input.color)) color,
                    marker_input.panel,
                    form_cut_input.no_cut,
                    form_cut_input.total_lembar,
                    part_form.kode kode_part_form,
                    part.kode kode_part,
                    GROUP_CONCAT( DISTINCT CONCAT( COALESCE(master_sb_ws.size, marker_input_detail.size), '(', marker_input_detail.ratio, ')' ) SEPARATOR ' / ' ) marker_details,
                    GROUP_CONCAT( DISTINCT master_part.nama_part SEPARATOR ' || ' ) part_details,
                    'GENERAL' type
                FROM
                    `form_cut_input`
                    LEFT JOIN `part_form` ON `part_form`.`form_id` = `form_cut_input`.`id`
                    LEFT JOIN `part` ON `part`.`id` = `part_form`.`part_id`
                    LEFT JOIN `part_detail` ON `part_detail`.`part_id` = `part`.`id`
                    LEFT JOIN `master_part` ON `master_part`.`id` = `part_detail`.`master_part_id`
                    LEFT JOIN `marker_input` ON `marker_input`.`kode` = `form_cut_input`.`id_marker`
                    LEFT JOIN `marker_input_detail` ON `marker_input_detail`.`marker_id` = `marker_input`.`id`
                    LEFT JOIN master_sb_ws ON master_sb_ws.id_so_det = marker_input_detail.so_det_id
                    LEFT JOIN `master_size_new` ON `master_size_new`.`size` = `master_sb_ws`.`size`
                    LEFT JOIN `users` ON `users`.`id` = `form_cut_input`.`no_meja`
                WHERE
                    part_form.id IS NOT NULL
                    AND form_cut_input.tgl_form_cut >= DATE (NOW()- INTERVAL 2 YEAR)
                    ".$additionalQuery."
                GROUP BY
                    form_cut_input.id
                UNION

                SELECT
                    form_cut_piece.id form_cut_id,
                    null as id_marker,
                    form_cut_piece.no_form,
                    part.id part_id,
                    part.kode part_kode,
                    DATE ( form_cut_piece.waktu_selesai ) tanggal_selesai,
                    '-' nama_meja,
                    NUll AS marker_id,
                    form_cut_piece.act_costing_ws,
                    form_cut_piece.buyer,
                    null as urutan_marker,
                    form_cut_piece.style,
                    UPPER(TRIM(form_cut_piece.color)),
                    form_cut_piece.panel,
                    form_cut_piece.no_cut,
                    SUM(form_cut_piece_detail_size.qty) as total_lembar,
                    part_form.kode kode_part_form,
                    part.kode kode_part,
                    GROUP_CONCAT( DISTINCT CONCAT( form_cut_piece_detail_size.size ) SEPARATOR ' / ' ) marker_details,
                    GROUP_CONCAT( DISTINCT master_part.nama_part SEPARATOR ' || ' ) part_details,
                    'PIECE' type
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
                    AND form_cut_piece.tanggal >= DATE (NOW()- INTERVAL 2 YEAR)
                    ".$additionalQuery1."
                GROUP BY
                    form_cut_piece.id
                ORDER BY
                    tanggal_selesai desc,
                    act_costing_ws desc,
                    style desc,
                    color desc,
                    CAST(no_cut AS UNSIGNED) desc
            ");

            return Datatables::of($formCutInputs)->toJson();
        }

        return view("stocker.stocker.stocker", ["page" => "dashboard-stocker",  "subPageGroup" => "proses-stocker", "subPage" => "stocker"]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Stocker\Stocker  $stocker
     * @return \Illuminate\Http\Response
     */
    public function show($formCutId = 0, StockerService $stockerService)
    {
        $dataSpreading = FormCutInput::selectRaw("
                part.id part_id,
                part_detail.id part_detail_id,
                form_cut_input.id as form_cut_id,
                form_cut_input.id,
                form_cut_input.no_meja,
                form_cut_input.id_marker,
                form_cut_input.no_form,
                form_cut_input.waktu_selesai,
                DATE(form_cut_input.waktu_selesai) tgl_form_cut,
                marker_input.id marker_id,
                marker_input.act_costing_ws ws,
                marker_input.buyer,
                marker_input.panel,
                UPPER(TRIM(marker_input.color)) color,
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
                form_detail.total_lembar,
                form_cut_input.no_cut,
                UPPER(form_cut_input.shell) shell,
                GROUP_CONCAT(DISTINCT COALESCE(marker_input_detail.size, master_sb_ws.size, master_size_new.size) ORDER BY master_size_new.urutan ASC SEPARATOR ', ') sizes,
                GROUP_CONCAT(DISTINCT CONCAT(' ', COALESCE(marker_input_detail.size, master_sb_ws.size, master_size_new.size), '(', marker_input_detail.ratio * form_cut_input.total_lembar, ')') ORDER BY master_size_new.urutan ASC) marker_details,
                GROUP_CONCAT(DISTINCT CONCAT(master_part.nama_part, ' - ', master_part.bag) SEPARATOR ', ') part,
                part.panel_status
            ")->
            leftJoin(DB::raw("(SELECT form_cut_id, SUM(form_cut_input_detail.lembar_gelaran) as total_lembar from form_cut_input_detail group by form_cut_id) as form_detail"), "form_detail.form_cut_id", "=", "form_cut_input.id")->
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

        $dataGroupNotes = StockerGroupNotes::where("form_cut_id", $formCutId)->get();

        $dataPartForm = PartForm::selectRaw("part_form.form_id, form_cut_input.waktu_selesai, CONCAT(form_cut_input.no_cut, (CASE WHEN form_split.id IS NOT NULL THEN part_split.suffix ELSE '' END)) no_cut")->
            leftJoin("form_cut_input", "form_cut_input.id", "=", "part_form.form_id")->
            leftJoin("marker_input", "marker_input.kode", "=", "form_cut_input.id_marker")->
            leftJoin("part_split", "part_split.part_id", "=", "part_form.part_id")->
            leftJoin(DB::raw("form_cut_input as form_split"), function ($join) {
                $join->on("form_split.id", "=", "part_split.form_id");
                $join->on("form_cut_input.waktu_selesai", ">=", "form_split.waktu_selesai");
            })->
            whereRaw("UPPER(TRIM(marker_input.color)) = '".strtoupper(trim($dataSpreading->color))."'")->
            where("part_form.part_id", $dataSpreading->part_id)->
            whereRaw("(form_cut_input.no_cut <= ".$dataSpreading->no_cut." or form_cut_input.no_cut > ".$dataSpreading->no_cut.")")->
            orderBy("form_cut_input.waktu_selesai", "desc")->
            get();

        $dataPartDetail = PartDetail::selectRaw("
                part_detail.id,
                master_part.nama_part,
                master_part.bag,
                COALESCE(part_cust.set_part_status, part_detail.part_status) part_status,
                part_detail.from_part_detail,
                part_com.panel panel_com,
                GROUP_CONCAT(DISTINCT COALESCE(master_secondary_new.tujuan, master_secondary.tujuan, '-') SEPARATOR ' | ') tujuan,
                GROUP_CONCAT(COALESCE(master_secondary_new.proses, master_secondary.proses, '-') SEPARATOR ' | ') proses,
                GROUP_CONCAT(DISTINCT COALESCE(master_secondary_new.proses, master_secondary.proses, '-') ORDER BY COALESCE(part_detail_secondary.urutan, part_detail.id) SEPARATOR ' , ') proses_tujuan
            ")->
            leftJoin("master_part", "master_part.id", "=", "part_detail.master_part_id")->
            leftJoin("master_secondary", "master_secondary.id", "=", "part_detail.master_secondary_id")->
            leftJoin("part", "part.id", "part_detail.part_id")->
            leftJoin("part_form", "part_form.part_id", "part.id")->
            leftJoin("form_cut_input", "form_cut_input.id", "part_form.form_id")->
            leftJoin("marker_input", "marker_input.id", "form_cut_input.marker_id")->
            leftJoin("part_detail_secondary", "part_detail_secondary.part_detail_id", "=", "part_detail.id")->
            leftJoin("master_secondary as master_secondary_new", "master_secondary_new.id", "=", "part_detail_secondary.master_secondary_id")->
            // Panel asal part complement
            leftJoin("part_detail as part_detail_com", "part_detail_com.id", "=", "part_detail.from_part_detail")->
            leftJoin("part as part_com", "part_com.id", "=", "part_detail_com.part_id")->
            leftJoin("part_custom as part_cust", function($join){
                $join->on("part_cust.part_detail_id", "=", "part_detail.id")->
                on("part_cust.color", "=", "marker_input.color")->
                whereRaw("
                    (part_cust.tanggal_berlaku IS NULL OR part_cust.tanggal_berlaku <= COALESCE(
                        DATE(form_cut_input.waktu_selesai),
                        DATE(form_cut_input.waktu_mulai),
                        DATE(form_cut_input.tgl_input)
                    ))
                ");
            })->
            where("form_cut_input.id", $formCutId)->
            whereRaw("(part_detail.status IS NULL OR part_detail.status = 'active')")->
            // part detail yang pertama kali dipakai oleh stocker manual SM-10112026 9:15 (injectan) tidak ditampilkan
            whereRaw("part_detail.id NOT IN (
                SELECT part_detail_id FROM (
                    SELECT s.part_detail_id
                    FROM stocker_input s
                    INNER JOIN (
                        SELECT part_detail_id, MIN(id) min_id
                        FROM stocker_input
                        WHERE part_detail_id IN (SELECT part_detail_id FROM stocker_input WHERE notes = 'STOCKER MANUAL SM-10112026 9:15')
                        GROUP BY part_detail_id
                    ) f ON f.min_id = s.id
                    WHERE s.notes = 'STOCKER MANUAL SM-10112026 9:15'
                ) pd_manual
            )")->
            groupBy("part_detail.id")->
            get();

        $dataRatio = MarkerDetail::selectRaw("
                marker_input_detail.id marker_detail_id,
                marker_input_detail.so_det_id,
                COALESCE(marker_input_detail.size, master_sb_ws.size) size,
                COALESCE((CASE WHEN master_sb_ws.dest IS NOT NULL AND master_sb_ws.dest != '-' THEN CONCAT(COALESCE(marker_input_detail.size, master_sb_ws.size), ' - ', master_sb_ws.dest) ELSE COALESCE(marker_input_detail.size, master_sb_ws.size) END), marker_input_detail.size) size_dest,
                marker_input_detail.ratio
            ")->
            leftJoin("master_sb_ws", "master_sb_ws.id_so_det", "=", "marker_input_detail.so_det_id")->
            leftJoin("marker_input", "marker_input_detail.marker_id", "=", "marker_input.id")->
            leftJoin("form_cut_input", "form_cut_input.id_marker", "=", "marker_input.kode")->
            leftJoin("part_form", "part_form.form_id", "=", "form_cut_input.id")->
            leftJoin("part", "part.id", "=", "part_form.part_id")->
            leftJoin("part_detail", "part_detail.part_id", "=", "part.id")->
            where("marker_input.id", $dataSpreading->marker_id)->
            whereRaw("(part_detail.status IS NULL OR part_detail.status = 'active')")->
            // where("marker_input_detail.ratio", ">", "0")->
            orderBy("marker_input_detail.id", "asc")->
            groupBy("marker_input_detail.id")->
            get();

        $dataRatioOutput = FormCutInputDetailOutput::selectRaw("
                marker_input_detail.id marker_detail_id,
                marker_input_detail.so_det_id,
                COALESCE(master_sb_ws.size, marker_input_detail.size) size,
                master_sb_ws.dest,
                COALESCE((CASE WHEN master_sb_ws.dest IS NOT NULL AND master_sb_ws.dest != '-' THEN CONCAT(master_sb_ws.size, ' - ', master_sb_ws.dest) ELSE master_sb_ws.size END), marker_input_detail.size) size_dest,
                marker_input_detail.ratio,
                form_cut_input_detail_output.group_roll,
                form_cut_input_detail_output.part_detail_id,
                form_cut_input_detail_output.qty_output_aktual
            ")->
            leftJoin("marker_input_detail", "marker_input_detail.id", "=", "form_cut_input_detail_output.marker_input_detail_id")->
            leftJoin("marker_input", "marker_input_detail.marker_id", "=", "marker_input.id")->
            leftJoin("form_cut_input", "form_cut_input.id", "=", "form_cut_input_detail_output.form_cut_input_id")->
            leftJoin("part_form", "part_form.form_id", "=", "form_cut_input.id")->
            leftJoin("stocker_input", function ($join) {
                $join->on("stocker_input.form_cut_id", "=", "form_cut_input.id");
                $join->on("stocker_input.so_det_id", "=", "marker_input_detail.so_det_id");
            })->
            leftJoin("master_sb_ws", "master_sb_ws.id_so_det", "=", "marker_input_detail.so_det_id")->
            where("form_cut_input.id", $formCutId)->
            // where("marker_input_detail.ratio", ">", "0")->
            groupBy("form_cut_input.no_form", "form_cut_input.no_cut", "marker_input_detail.so_det_id", "form_cut_input_detail_output.id")->
            orderBy("form_cut_input.no_cut", "desc")->
            orderBy("form_cut_input.no_form", "desc")->
            get();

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

        $dataStocker = $dataStockerProcess
            ->unionAll($dataStockerInject)   // atau ->union()
            ->orderBy('waktu_selesai', 'desc')
            ->orderBy('no_cut', 'desc')
            ->get();

        $dataNumbering = MarkerDetail::selectRaw("
                UPPER(TRIM(marker_input.color)) color,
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
                            AND UPPER(TRIM(`marker_input`.`color`)) = '".strtoupper(trim($dataSpreading->color))."'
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
            whereRaw("UPPER(TRIM(`marker_input`.`color`)) = '".$dataSpreading->color."'")->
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
                whereRaw("(part_detail.status IS NULL OR part_detail.status = 'active')")->
                groupBy("master_part.id")->
                get();

            $dataRatioAdditional = DB::table("stocker_ws_additional_detail")->selectRaw("
                    stocker_ws_additional_detail.id additional_detail_id,
                    stocker_ws_additional_detail.so_det_id,
                    UPPER(TRIM(master_sb_ws.color)) color,
                    COALESCE(stocker_ws_additional_detail.size, master_sb_ws.size) size,
                    master_sb_ws.dest dest,
                    COALESCE((CASE WHEN master_sb_ws.dest IS NOT NULL AND master_sb_ws.dest != '-' THEN CONCAT(COALESCE(stocker_ws_additional_detail.size, master_sb_ws.size), ' - ', master_sb_ws.dest) ELSE COALESCE(stocker_ws_additional_detail.size, master_sb_ws.size) END), stocker_ws_additional_detail.size) size_dest,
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
                    UPPER(TRIM(stocker_ws_additional.color)) color,
                    stocker_ws_additional_detail.so_det_id,
                    stocker_ws_additional_detail.size,
                    UPPER(TRIM(CONCAT(master_sb_ws.color, master_sb_ws.size, master_sb_ws.dest))) info,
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
                whereRaw("UPPER(TRIM(stocker_ws_additional.color)) = '".strtoupper(trim($dataAdditional->color))."'")->
                where("stocker_ws_additional.panel", $dataAdditional->panel)->
                where("form_cut_input.no_cut", "<=", $dataSpreading->no_cut)->
                where("part_form.part_id", $dataSpreading->part_id)->
                whereRaw("(stocker_input.cancel != 'Y' OR stocker_input.cancel is null OR stocker_input.cancel = '') AND stocker_input.id_qr_stocker IS NOT NULL AND stocker_input.stocker_reject IS NULL")->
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

        $dataStockerSeparate = StockerSeparate::where("form_cut_id", $dataSpreading->form_cut_id)->orderBy("updated_at", "desc")->get();

        // Complement
        $dataPartComplement = DB::table("part")->
            selectRaw("part.id")->
            where("part.act_costing_ws", $dataSpreading->ws)->
            where("part.color", $dataSpreading->color)->
            where("part.panel_status", "!=", "main")->
            get();

        $dataStockerCom = null;
        if ($dataPartComplement && $dataPartComplement->count() > 0) {
            $dataStockerCom = collect();
            foreach ($dataPartComplement as $partComplement) {
                $formCut = FormCutInput::selectRaw("form_cut_input.id")->leftJoin("part_form", "part_form.form_id", "=", "form_cut_input.id")->
                    where("part_form.part_id", $partComplement->id)->
                    where("form_cut_input.no_cut", $dataSpreading->no_cut)->
                    first();

                if ($formCut) {
                    $currentStockerData = $stockerService->getStockerGenerate($formCut->id);

                    if ($currentStockerData) {
                        $dataStockerCom->push($currentStockerData);
                    }
                }
            }
        }

        $orders = DB::connection('mysql_sb')->table('act_costing')->select('act_costing.id', 'act_costing.kpno')->leftJoin("so", "so.id_cost", "=", "act_costing.id")->leftJoin("so_det", "so_det.id_so", "=", "so.id")->where('status', '!=', 'CANCEL')->where('cost_date', '>=', '2023-01-01')->where('type_ws', 'STD')->where('so_det.qty', '>', 0)->orderBy('cost_date', 'desc')->orderBy('kpno', 'asc')->groupBy('kpno')->havingRaw("SUM(so_det.qty) > 0")->get();

        $partSplit = DB::table("part_split")->selectRaw("
                part_split.id,
                part_split.split_at,
                part_split.suffix,
                form_cut_input.waktu_selesai
            ")->
            leftJoin("form_cut_input", "form_cut_input.id", "=", "part_split.form_id")->
            where("part_id", $dataSpreading->part_id)->
            first();

        // Cutting vs Stocker part complement per size
        $dataComplementStock = $this->getComplementCuttingStock($dataPartDetail, $dataRatio->pluck("so_det_id")->unique()->values()->all());

        return view("stocker.stocker.stocker-detail", ["dataSpreading" => $dataSpreading, "dataPartDetail" => $dataPartDetail, "dataRatio" => $dataRatio, "dataRatioOutput" => $dataRatioOutput, "dataStocker" => $dataStocker, "dataNumbering" => $dataNumbering, "modifySizeQty" => $modifySizeQty, "dataAdditional" => $dataAdditional, "dataPartDetailAdditional" => $dataPartDetailAdditional, "dataRatioAdditional" => $dataRatioAdditional, "dataStockerAdditional" => $dataStockerAdditional, "dataStockerSeparate" => $dataStockerSeparate, "dataPartForm" => $dataPartForm, "orders" => $orders, "dataStockerCom" => $dataStockerCom, "dataGroupNotes" => $dataGroupNotes, "dataComplementStock" => $dataComplementStock, "page" => "dashboard-stocker", "subPageGroup" => "proses-stocker", "subPage" => "stocker"]);
    }

    /**
     * Cutting vs Stocker untuk part complement, per part complement + size.
     *
     * - Cutting : qty output (form_cut_input_detail_output) part sumber (from_part_detail)
     *             dari semua form part sumber. Output tanpa part (form lama) ikut dihitung.
     * - Stocker : qty stocker semua part complement yang mengambil dari part sumber yang sama.
     *
     * Hasil : collection dengan key "{part_detail_id complement}-{so_det_id}" => ['cutting_qty', 'stocker_qty']
     */
    private function getComplementCuttingStock($dataPartDetail, $soDetIds)
    {
        $result = collect();

        $complementParts = collect($dataPartDetail)->where("part_status", "complement");
        if ($complementParts->count() < 1 || count($soDetIds) < 1) {
            return $result;
        }

        $soDetPlaceholder = implode(",", array_fill(0, count($soDetIds), "?"));

        foreach ($complementParts as $complementPart) {
            $partDetailSource = PartDetail::where("id", $complementPart->from_part_detail)->first();
            if (!$partDetailSource) {
                continue;
            }

            // Cutting part sumber
            $cutting = DB::select("
                SELECT
                    marker_input_detail.so_det_id,
                    SUM(form_cut_input_detail_output.qty_output_aktual) qty
                FROM
                    form_cut_input_detail_output
                    INNER JOIN marker_input_detail ON marker_input_detail.id = form_cut_input_detail_output.marker_input_detail_id
                WHERE
                    form_cut_input_detail_output.form_cut_input_id IN (SELECT form_id FROM part_form WHERE part_id = ?)
                    AND (form_cut_input_detail_output.part_detail_id = ? OR form_cut_input_detail_output.part_detail_id IS NULL)
                    AND marker_input_detail.so_det_id IN (".$soDetPlaceholder.")
                GROUP BY
                    marker_input_detail.so_det_id
            ", array_merge([$partDetailSource->part_id, $partDetailSource->id], $soDetIds));

            // Stocker semua part complement dari part sumber
            $stocker = DB::select("
                SELECT
                    stocker_input.so_det_id,
                    SUM(CASE WHEN stocker_input.qty_ply_mod > 0 THEN stocker_input.qty_ply_mod ELSE stocker_input.qty_ply END) qty
                FROM
                    part_detail
                    INNER JOIN stocker_input ON stocker_input.part_detail_id = part_detail.id
                WHERE
                    part_detail.from_part_detail = ?
                    AND part_detail.part_status = 'complement'
                    AND stocker_input.so_det_id IN (".$soDetPlaceholder.")
                    AND (stocker_input.cancel != 'Y' OR stocker_input.cancel IS NULL OR stocker_input.cancel = '')
                    AND stocker_input.stocker_reject IS NULL
                GROUP BY
                    stocker_input.so_det_id
            ", array_merge([$partDetailSource->id], $soDetIds));

            $cutting = collect($cutting)->keyBy("so_det_id");
            $stocker = collect($stocker)->keyBy("so_det_id");

            foreach ($soDetIds as $soDetId) {
                $result->put($complementPart->id."-".$soDetId, [
                    "cutting_qty" => intval($cutting[$soDetId]->qty ?? 0),
                    "stocker_qty" => intval($stocker[$soDetId]->qty ?? 0),
                ]);
            }
        }

        return $result;
    }

    /**
     * Overview stock part complement per size : daftar form cutting part sumber vs daftar stocker part complement.
     * Angka total sama dengan getComplementCuttingStock.
     */
    public function complementStockOverview(Request $request)
    {
        $partDetail = PartDetail::where("id", $request->part_detail_id)->first();
        $partDetailSource = $partDetail ? PartDetail::where("id", $partDetail->from_part_detail)->first() : null;
        $soDetId = $request->so_det_id;

        if (!$partDetailSource || !$soDetId) {
            return response()->json(["status" => 400, "message" => "Part sumber complement tidak ditemukan"], 400);
        }

        // Part sumber (panel - part)
        $source = DB::table("part_detail")->
            selectRaw("part.panel, master_part.nama_part")->
            leftJoin("part", "part.id", "=", "part_detail.part_id")->
            leftJoin("master_part", "master_part.id", "=", "part_detail.master_part_id")->
            where("part_detail.id", $partDetailSource->id)->
            first();

        // Form cutting part sumber
        $cutting = DB::select("
            SELECT
                form_cut_input.id,
                form_cut_input.no_form,
                form_cut_input.no_cut,
                DATE(form_cut_input.waktu_selesai) tanggal,
                form_cut_input.status,
                SUM(form_cut_input_detail_output.qty_output_aktual) qty
            FROM
                form_cut_input_detail_output
                INNER JOIN marker_input_detail ON marker_input_detail.id = form_cut_input_detail_output.marker_input_detail_id
                LEFT JOIN form_cut_input ON form_cut_input.id = form_cut_input_detail_output.form_cut_input_id
            WHERE
                form_cut_input_detail_output.form_cut_input_id IN (SELECT form_id FROM part_form WHERE part_id = ?)
                AND (form_cut_input_detail_output.part_detail_id = ? OR form_cut_input_detail_output.part_detail_id IS NULL)
                AND marker_input_detail.so_det_id = ?
            GROUP BY
                form_cut_input.id
            ORDER BY
                form_cut_input.no_cut,
                form_cut_input.id
        ", [$partDetailSource->part_id, $partDetailSource->id, $soDetId]);

        // Stocker semua part complement dari part sumber
        $stocker = DB::select("
            SELECT
                stocker_input.id_qr_stocker,
                form_cut_input.no_form,
                form_cut_input.no_cut,
                part.panel,
                master_part.nama_part,
                stocker_input.range_awal,
                stocker_input.range_akhir,
                (CASE WHEN stocker_input.qty_ply_mod > 0 THEN stocker_input.qty_ply_mod ELSE stocker_input.qty_ply END) qty,
                stocker_input.created_at
            FROM
                part_detail
                INNER JOIN stocker_input ON stocker_input.part_detail_id = part_detail.id
                LEFT JOIN part ON part.id = part_detail.part_id
                LEFT JOIN master_part ON master_part.id = part_detail.master_part_id
                LEFT JOIN form_cut_input ON form_cut_input.id = stocker_input.form_cut_id
            WHERE
                part_detail.from_part_detail = ?
                AND part_detail.part_status = 'complement'
                AND stocker_input.so_det_id = ?
                AND (stocker_input.cancel != 'Y' OR stocker_input.cancel IS NULL OR stocker_input.cancel = '')
                AND stocker_input.stocker_reject IS NULL
            ORDER BY
                form_cut_input.no_cut,
                stocker_input.range_awal
        ", [$partDetailSource->id, $soDetId]);

        return response()->json([
            "status" => 200,
            "source" => $source,
            "cutting" => $cutting,
            "stocker" => $stocker,
            "cutting_qty" => collect($cutting)->sum("qty"),
            "stocker_qty" => collect($stocker)->sum("qty"),
        ]);
    }

    public function showPcs($formCutId = 0)
    {
        $dataSpreading = FormCutPiece::selectRaw("
                part.id part_id,
                part_detail.id part_detail_id,
                form_cut_piece.id,
                form_cut_piece.no_form,
                DATE(form_cut_piece.waktu_selesai) tgl_form_cut,
                form_cut_piece.act_costing_ws ws,
                form_cut_piece.buyer,
                form_cut_piece.panel,
                UPPER(TRIM(form_cut_piece.color)) as color,
                form_cut_piece.style,
                form_cut_piece.status,
                form_cut_piece.employee_name,
                form_cut_piece.cons_ws,
                form_cut_piece.no_cut,
                form_cut_piece.panel shell,
                GROUP_CONCAT(DISTINCT COALESCE(master_size_new.size, form_cut_piece_detail_size.size) ORDER BY master_size_new.urutan ASC SEPARATOR ', ') sizes,
                GROUP_CONCAT(DISTINCT CONCAT(' ', COALESCE(master_size_new.size, form_cut_piece_detail_size.size), '(', form_cut_piece_detail_size.qty, ')') ORDER BY master_size_new.urutan ASC) size_details,
                GROUP_CONCAT(DISTINCT CONCAT(master_part.nama_part, ' - ', master_part.bag) SEPARATOR ', ') part
            ")->
            leftJoin("part_form", "part_form.form_pcs_id", "=", "form_cut_piece.id")->
            leftJoin("part", "part.id", "=", "part_form.part_id")->
            leftJoin("part_detail", "part_detail.part_id", "=", "part.id")->
            leftJoin("master_part", "master_part.id", "=", "part_detail.master_part_id")->
            leftJoin("form_cut_piece_detail", "form_cut_piece_detail.form_id", "=", "form_cut_piece.id")->
            leftJoin("form_cut_piece_detail_size", "form_cut_piece_detail_size.form_detail_id", "=", "form_cut_piece_detail.id")->
            leftJoin("master_size_new", "master_size_new.size", "=", "form_cut_piece_detail_size.size")->
            where("form_cut_piece.id", $formCutId)->
            groupBy("form_cut_piece.id")->
            first();

        $dataPartForm = PartForm::selectRaw("part_form.form_pcs_id, form_cut_piece.no_cut")->
            leftJoin("form_cut_piece", "form_cut_piece.id", "=", "part_form.form_pcs_id")->
            whereRaw("UPPER(TRIM(form_cut_piece.color)) = '".strtoupper(trim($dataSpreading->color))."'")->
            where("part_form.part_id", $dataSpreading->part_id)->
            whereRaw("(form_cut_piece.no_cut <= ".$dataSpreading->no_cut." or form_cut_piece.no_cut > ".$dataSpreading->no_cut.")")->
            groupBy("part_form.form_pcs_id")->
            get();

        $dataPartDetail = PartDetail::selectRaw("
                part_detail.id,
                master_part.nama_part,
                master_part.bag,
                COALESCE(master_secondary.tujuan, '-') tujuan,
                COALESCE(master_secondary.proses, '-') proses
            ")->
            leftJoin("master_part", "master_part.id", "=", "part_detail.master_part_id")->
            leftJoin("part", "part.id", "part_detail.part_id")->
            leftJoin("part_form", "part_form.part_id", "part.id")->
            leftJoin("form_cut_piece", "form_cut_piece.id", "part_form.form_pcs_id")->
            leftJoin("master_secondary", "master_secondary.id", "=", "part_detail.master_secondary_id")->
            where("form_cut_piece.id", $formCutId)->
            whereRaw("(part_detail.status IS NULL OR part_detail.status = 'active')")->
            groupBy("master_part.id")->
            get();

        $dataDetail = FormCutPieceDetailSize::selectRaw("
                form_cut_piece_detail_size.id,
                form_cut_piece_detail_size.form_detail_id,
                form_cut_piece_detail_size.so_det_id,
                form_cut_piece_detail.group_roll,
                form_cut_piece_detail.group_stocker,
                COALESCE(master_sb_ws.size,form_cut_piece_detail_size.size) size,
                COALESCE((CASE WHEN master_sb_ws.dest IS NOT NULL AND master_sb_ws.dest != '-' THEN CONCAT(master_sb_ws.size, ' - ', master_sb_ws.dest) ELSE master_sb_ws.size END), form_cut_piece_detail_size.size) size_dest,
                SUM(form_cut_piece_detail_size.qty) qty
            ")->
            leftJoin("master_sb_ws", "master_sb_ws.id_so_det", "=", "form_cut_piece_detail_size.so_det_id")->
            leftJoin("form_cut_piece_detail", "form_cut_piece_detail.id", "=", "form_cut_piece_detail_size.form_detail_id")->
            leftJoin("form_cut_piece", "form_cut_piece.id", "=", "form_cut_piece_detail.form_id")->
            leftJoin("part_form", "part_form.form_pcs_id", "=", "form_cut_piece.id")->
            leftJoin("part", "part.id", "=", "part_form.part_id")->
            where("form_cut_piece.id", $dataSpreading->id)->
            // where("marker_input_detail.ratio", ">", "0")->
            orderBy("form_cut_piece_detail_size.id", "asc")->
            groupBy("form_cut_piece.id", "form_cut_piece_detail.group_roll", "form_cut_piece_detail.group_stocker", "form_cut_piece_detail_size.so_det_id")->
            get();

        $dataStocker = FormCutPieceDetailSize::selectRaw("
                MAX(stocker_input.id_qr_stocker) id_qr_stocker,
                UPPER(TRIM(form_cut_piece.color)) as color,
                form_cut_piece_detail_size.so_det_id,
                MAX(form_cut_piece.no_form) no_form,
                form_cut_piece.no_cut,
                MAX(stocker_input.id) stocker_id,
                MAX(stocker_input.shade) shade,
                MAX(stocker_input.group_stocker) group_stocker,
                MAX(stocker_input.qty_ply) qty_ply,
                MIN(CAST(stocker_input.range_awal as UNSIGNED)) range_awal,
                MAX(CAST(stocker_input.range_akhir as UNSIGNED)) range_akhir,
                form_cut_piece_detail_size.qty as modified_qty,
                0 as difference_qty
            ")->
            leftJoin("form_cut_piece_detail", "form_cut_piece_detail.id", "=", "form_cut_piece_detail_size.form_detail_id")->
            leftJoin("form_cut_piece", "form_cut_piece.id", "=", "form_cut_piece_detail.form_id")->
            leftJoin("part_form", "part_form.form_pcs_id", "=", "form_cut_piece.id")->
            leftJoin("stocker_input", function ($join) {
                $join->on("stocker_input.form_piece_id", "=", "form_cut_piece.id");
                $join->on("stocker_input.so_det_id", "=", "form_cut_piece_detail_size.so_det_id");
            })->
            where("form_cut_piece.act_costing_ws", $dataSpreading->ws)->
            whereRaw("UPPER(TRIM(form_cut_piece.color)) = '".strtoupper(trim($dataSpreading->color))."'")->
            where("form_cut_piece.panel", $dataSpreading->panel)->
            where("form_cut_piece.no_cut", "<=", $dataSpreading->no_cut)->
            where("part_form.part_id", $dataSpreading->part_id)->
            // where("marker_input_detail.ratio", ">", "0")->
            groupBy("form_cut_piece.no_form", "form_cut_piece.no_cut", "form_cut_piece_detail_size.so_det_id")->
            orderBy("form_cut_piece.no_cut", "desc")->
            orderBy("form_cut_piece.no_form", "desc")->
            get();

        $orders = DB::connection('mysql_sb')->table('act_costing')->select('act_costing.id', 'act_costing.kpno')->leftJoin("so", "so.id_cost", "=", "act_costing.id")->leftJoin("so_det", "so_det.id_so", "=", "so.id")->where('status', '!=', 'CANCEL')->where('cost_date', '>=', '2023-01-01')->where('type_ws', 'STD')->where('so_det.qty', '>', 0)->orderBy('cost_date', 'desc')->orderBy('kpno', 'asc')->groupBy('kpno')->havingRaw("SUM(so_det.qty) > 0")->get();

        $dataStockerSeparate = StockerSeparate::where("form_piece_id", $formCutId)->orderBy("updated_at", "desc")->get();

        return view("stocker.stocker.stocker-piece-detail", ["dataSpreading" => $dataSpreading, "dataPartDetail" => $dataPartDetail, "dataDetail" => $dataDetail, "dataStocker" => $dataStocker, "dataPartForm" => $dataPartForm, "dataStockerSeparate" => $dataStockerSeparate, "orders" => $orders, "page" => "dashboard-stocker", "subPageGroup" => "proses-stocker", "subPage" => "stocker"]);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Stocker\Stocker  $stocker
     * @return \Illuminate\Http\Response
     */
    public function edit(Stocker $stocker)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Stocker\Stocker  $stocker
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Stocker $stocker)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Stocker\Stocker  $stocker
     * @return \Illuminate\Http\Response
     */
    public function destroy(Stocker $stocker)
    {
        //
    }

    private function processStocker($data, $index = 0, $additional = false)
    {
        $formCutId = $data['formCutId'] ? $data['formCutId'] : null;
        $soDetId = $data['soDetId'] ? $data['soDetId'] : null;
        $rangeAwal = $data['rangeAwal'] ? $data['rangeAwal'] : null;
        $rangeAkhir = $data['rangeAkhir'] ? $data['rangeAkhir'] : null;
        $ratio = $data['ratio'] ? $data['ratio'] : null;
        $qtyPlyGroup = $data['qtyPlyGroup'] ? $data['qtyPlyGroup'] : null;
        $qtyCut = $data['qtyCut'] ? $data['qtyCut'] : null;
        $groupRoll = $data['groupRoll'] ? $data['groupRoll'] : null;
        $groupStocker = $data['groupStocker'] ? $data['groupStocker'] : null;
        $minGroupStocker = $data['minGroupStocker'] ? $data['minGroupStocker'] : null;
        $noWs = $data['noWs'] ? $data['noWs'] : null;
        $color = $data['color'] ? $data['color'] : null;
        $size = $data['size'] ? $data['size'] : null;
        $panel = $data['panel'] ? $data['panel'] : null;
        $partDetailId = $data['partDetailId'] ? $data['partDetailId'] : null;
        $note = $data['note'] ? $data['note'] : null;

        // Form Data
        $formData = FormCutInput::where("id", $formCutId)->first();

        // Modify Size Qty
        $modifySizeQty = ModifySizeQty::where("no_form", $formData->no_form)->where("so_det_id", $soDetId)->first();

        // Get stocker last id
        $stockerCount = Stocker::lastId()+1+$index;

        // Range
        $rangeAwal = $rangeAwal;
        $rangeAkhir = $rangeAkhir;

        // Cumulative Range
        $cumRangeAwal = $rangeAwal;
        $cumRangeAkhir = $rangeAwal - 1;

        // Ratio
        $ratio = intval($ratio);
        if ($ratio < 1 && $modifySizeQty) {
            $ratio += 1;
        }

        $storeItemArr = [];
        $incompleteModSizeQty = [];
        $lastRatio = null;

        // Check Separate Stocker
        $stockerSeparate = StockerSeparate::where("form_cut_id", $formCutId)->
            where("so_det_id", $soDetId)->
            whereRaw("group_roll = '".$groupRoll."' ".($groupStocker && $groupStocker != "" ? " and group_stocker = '" . $groupStocker . "'" : ""))->
            orderBy("updated_at", "desc")->
            first();

        // Form Detail Output (per part detail, fallback ke output tanpa part)
        if ($additional) {
            $formDetailOutput = FormCutInputDetailOutput::leftJoin("marker_input_detail", "marker_input_detail.id", "=", "form_cut_input_detail_output.marker_input_detail_id")->
                where("form_cut_input_detail_output.form_cut_input_id", $formCutId)->
                where("marker_input_detail.size", $size)->
                where("form_cut_input_detail_output.group_roll", $groupRoll)->
                whereRaw("(form_cut_input_detail_output.part_detail_id = '".$partDetailId."' OR form_cut_input_detail_output.part_detail_id IS NULL)")->
                orderBy("form_cut_input_detail_output.part_detail_id", "desc")->
                first();
        } else {
            $formDetailOutput = FormCutInputDetailOutput::leftJoin("marker_input_detail", "marker_input_detail.id", "=", "form_cut_input_detail_output.marker_input_detail_id")->
                where("form_cut_input_detail_output.form_cut_input_id", $formCutId)->
                where("marker_input_detail.so_det_id", $soDetId)->
                where("form_cut_input_detail_output.group_roll", $groupRoll)->
                whereRaw("(form_cut_input_detail_output.part_detail_id = '".$partDetailId."' OR form_cut_input_detail_output.part_detail_id IS NULL)")->
                orderBy("form_cut_input_detail_output.part_detail_id", "desc")->
                first();
        }

        $formDetailOutputLog = FormCutInputDetailOutputLog::
                whereRaw("(form_cut_input_id_asal = '".$formCutId."' OR form_cut_input_id_tujuan = '".$formCutId."')")->
                whereRaw("(size_asal = '".$size."' OR size_tujuan = '".$size."')")->
                whereRaw("(part_detail_id_asal = '".$partDetailId."' OR part_detail_id_tujuan = '".$partDetailId."' OR (part_detail_id_asal IS NULL AND part_detail_id_tujuan IS NULL))")->
                where("group_roll_asal", $groupRoll)->
                first();

        // When there is separate stocker
        if ($stockerSeparate) {

            // Get separate stocker details
            $stockerSeparateDetails = $stockerSeparate->stockerSeparateDetails()->orderBy('urutan', 'asc')->get();

            // When there are separate details
            if ($stockerSeparateDetails->count() > 0) {

                // Loop over separate details
                foreach ($stockerSeparateDetails as $i => $stockerSeparateDetail) {

                    // Check stocker availibility
                    $checkStocker = Stocker::select("id", "id_qr_stocker", "qty_ply", "range_awal", "range_akhir")->whereRaw("
                        part_detail_id = '" . $partDetailId . "' AND
                        form_cut_id = '" . $formCutId . "' AND
                        so_det_id = '" . $soDetId . "' AND
                        size = '" . $size . "' AND
                        color = '" . $color . "' AND
                        panel = '" . $panel . "' AND
                        shade = '" . $groupRoll . "' AND
                        " . ($groupStocker && $groupStocker != "" ? "group_stocker = '" . $groupStocker . "' AND" : "") . "
                        ratio = " . ($i + 1) . " AND
                        stocker_reject IS NULL AND
                        (notes IS NULL OR (notes NOT LIKE '%ADDITIONAL%' AND notes NOT LIKE '%CANCEL%'))
                    ")->first();

                    // Stocker Spec
                    $stockerId = $checkStocker ? $checkStocker->id_qr_stocker : "STK-" . ($stockerCount + $i);
                    $cumRangeAwal = $stockerSeparateDetail->range_awal;
                    $cumRangeAkhir = $stockerSeparateDetail->range_akhir;

                    // Create when stocker is not available
                    if (!$checkStocker) {
                        array_push($storeItemArr, [
                            'id_qr_stocker' => $stockerId,
                            'act_costing_ws' => $noWs,
                            'part_detail_id' => $partDetailId,
                            'form_cut_id' => $formCutId,
                            'so_det_id' => $soDetId,
                            'color' => $color,
                            'panel' => $panel,
                            'shade' => $groupRoll,
                            'group_stocker' => $groupStocker,
                            'ratio' => $i + 1,
                            'size' => $size,
                            'qty_ply' => $stockerSeparateDetail->qty,
                            'qty_ply_mod' => null,
                            'qty_cut' => $stockerSeparateDetail->qty,
                            'notes' => ($additional ? "ADDITIONAL " : "").$note." Separated Stocker",
                            'range_awal' => $cumRangeAwal,
                            'range_akhir' => $cumRangeAkhir,
                            'urutan' => 1,
                            'created_by' => Auth::user()->id,
                            'created_by_username' => Auth::user()->username,
                            'created_at' => Carbon::now(),
                            'updated_at' => Carbon::now(),
                            'cancel' => 'n'
                        ]);
                    }

                    // Update when available
                    else if ($checkStocker && ($checkStocker->qty_ply != $stockerSeparateDetail->qty || $checkStocker->range_awal != $cumRangeAwal || $checkStocker->range_akhir != $stockerSeparateDetail->$cumRangeAkhir || $checkStocker->qty_ply < 1)) {
                        $checkStocker->qty_ply = $stockerSeparateDetail->qty;
                        $checkStocker->qty_ply_mod = null;
                        $checkStocker->qty_cut = $stockerSeparateDetail->qty;
                        $checkStocker->range_awal = $cumRangeAwal;
                        $checkStocker->range_akhir = $cumRangeAkhir;
                        $checkStocker->notes .= $note." Separated Stocker";
                        $checkStocker->cancel = 'N';
                        $checkStocker->save();
                    }

                    if ($checkStocker && $note && $checkStocker->notes != ($additional ? "ADDITIONAL " : "").$note." Separated Stocker") {
                        $checkStocker->notes = ($additional ? "ADDITIONAL " : "").$note." Separated Stocker";
                        $checkStocker->save();

                        StockerGroupNotes::updateOrCreate(
                            ['form_cut_id' => $formCutId, 'group_stocker' => $groupStocker, "type" => ($additional ? "ADDITIONAL" : "NORMAL")], // Attributes to search for
                            ['notes' => $note] // Values to update or insert
                        );
                    }

                    // Update ratio limit
                    $lastRatio = $i+1;
                }
            }
        }

        // Default Method
        else {
            // Loop over ratio
            $ratio = ($ratio > 0 ? $ratio : 1);
            for ($i = 0; $i < $ratio; $i++) {
                // Check Stocker Availibility
                $checkStocker = Stocker::select("id","id_qr_stocker", "qty_ply", "range_awal", "range_akhir")->whereRaw("
                    part_detail_id = '" . $partDetailId . "' AND
                    form_cut_id = '" . $formCutId . "' AND
                    so_det_id = '" . $soDetId . "' AND
                    size = '" . $size . "' AND
                    color = '" . $color . "' AND
                    panel = '" . $panel . "' AND
                    shade = '" . $groupRoll . "' AND
                    " . ($groupStocker && $groupStocker != "" ? "group_stocker = '" . $groupStocker . "' AND" : "") . "
                    ratio = " . ($i + 1) . " AND
                    stocker_reject IS NULL AND
                    notes NOT LIKE '%CANCEL%' AND
                    ".($additional ? "(notes LIKE '%ADDITIONAL%')" : "(notes IS NULL OR notes NOT LIKE '%ADDITIONAL%')")."
                ")->first();

                // Stocker Spec
                $qtyPlyAct = floor(($qtyCut / $ratio));
                $qtyPlyActMod = round(($qtyCut % $ratio));

                // $qty = ($i == ($ratio - 1) && $formDetailOutput) ? (($ratio < 1 ? 0 : $qtyPlyAct + $qtyPlyActMod)) : ($ratio < 1 ? 0 : $qtyPlyAct);
                $currentMinGroupStocker = FormCutInputDetail::where("form_cut_id", $formCutId)->where("group_roll", $groupRoll)->min("group_stocker");

                $qty = ($i == ($ratio - 1) && $groupStocker == $currentMinGroupStocker && $formDetailOutputLog) ? (($ratio < 1 ? 0 : ($qtyPlyGroup)) + ($formDetailOutput->qty_output_aktual - ($ratio * $qtyPlyGroup))) : ($ratio < 1 ? 0 : $qtyPlyGroup);
                $stockerId = $checkStocker ? $checkStocker->id_qr_stocker : "STK-" . ($stockerCount + $i);
                $cumRangeAwal = $cumRangeAkhir + 1;
                $cumRangeAkhir = $cumRangeAkhir + ($ratio < 1 ? null : $qty);

                // if (($i == ($request['
                // ratio'][$index] - 1) && $formDetailOutput)) {
                // dd($qty, ($request['ratio'][$index] < 1 ? 0 : $request['qty_ply_group'][$index]), $formDetailOutput->qty_output_aktual, ($ratio * $request['qty_ply_group'][$index]), ($formDetailOutput->qty_output_aktual - ($ratio * $request['qty_ply_group'][$index])), (($request['ratio'][$index] < 1 ? 0 : $request['qty_ply_group'][$index]) + ($formDetailOutput->qty_output_aktual - ($ratio * $request['qty_ply_group'][$index]))));
                // }

                // -- MODIFY SIZE CONDITIONAL INFO --
                // $request['group_stocker'][$index] == (($modifySizeQty ? $modifySizeQty->group_stocker : min($request->group_stocker))) --> When the modify size's group is matched with the current stocker
                // (($i == ($request['ratio'][$index] - 1) && $modifySizeQty) || ($request['ratio'][$index] < 1 && $modifySizeQty)) --> When the matched stocker is the last ratio (or zero ratio)

                $qtyPly = $ratio < 1 ? 0 : $qty;
                $qtyPlyMod = (($groupStocker == ($modifySizeQty ? $modifySizeQty->group_stocker : $minGroupStocker)) && (($i == ($ratio - 1) && $modifySizeQty) || ($ratio < 1 && $modifySizeQty)) ? ($ratio < 1 ? null : $qty) + $modifySizeQty->difference_qty : null);
                $expectedQtyPly = $qtyPlyMod !== null ? $qtyPlyMod : $qtyPly;
                $expectedRangeAkhir = ( $groupStocker == ($modifySizeQty ? $modifySizeQty->group_stocker : $minGroupStocker) && (($i == ($ratio - 1) && $modifySizeQty) || ($ratio < 1 && $modifySizeQty)) ) ? $cumRangeAkhir + $modifySizeQty->difference_qty : $cumRangeAkhir;
                $conditional = $checkStocker && (($checkStocker->qty_ply != $qtyPly) || ($qtyPlyMod > 0 && $checkStocker->qty_ply_mod != $qtyPlyMod) || ($checkStocker->range_awal != $cumRangeAwal) || ($checkStocker->range_akhir != $expectedRangeAkhir) || ($cumRangeAwal > $expectedRangeAkhir && $checkStocker->cancel != 'Y') || ($expectedQtyPly < 1));

                // Create when the stocker is not available
                if (!$checkStocker) {
                    array_push($storeItemArr, [
                        'id_qr_stocker' => $stockerId,
                        'act_costing_ws' => $noWs,
                        'part_detail_id' => $partDetailId,
                        'form_cut_id' => $formCutId,
                        'so_det_id' => $soDetId,
                        'color' => $color,
                        'panel' => $panel,
                        'shade' => $groupRoll,
                        'group_stocker' => $groupStocker,
                        'ratio' => $i + 1,
                        'size' => $size,
                        'qty_ply' => $qtyPly,
                        'qty_ply_mod' => $qtyPlyMod,
                        'qty_cut' => $qtyCut,
                        'notes' => ($additional ? "ADDITIONAL " : "").$note,
                        'urutan' => 1,
                        'range_awal' => $cumRangeAwal,
                        'range_akhir' => $expectedRangeAkhir,
                        'created_by' => Auth::user()->id,
                        'created_by_username' => Auth::user()->username,
                        'created_at' => Carbon::now(),
                        'updated_at' => Carbon::now(),
                        'cancel' => $cumRangeAwal > $expectedRangeAkhir ? 'y' : 'n'
                    ]);

                    // Incomplete Modify Size Qty
                    if ($cumRangeAwal > $expectedRangeAkhir) {
                        array_push($incompleteModSizeQty, [
                            "form_cut_id" => $formCutId,
                            "so_det_id" =>  $soDetId,
                            'part_detail_id' => $partDetailId,
                            'shade' => $groupRoll,
                            "group_stocker" => $groupStocker,
                            "ratio" => ($i + 1),
                            "qty" => $expectedQtyPly,
                        ]);
                    }
                }

                // Update when the stocker is available
                else if ($conditional) {
                    $checkStocker->qty_ply = $qtyPly;
                    $checkStocker->qty_ply_mod = $qtyPlyMod;
                    $checkStocker->range_awal = $cumRangeAwal;
                    $checkStocker->range_akhir = $expectedRangeAkhir;

                    if ($cumRangeAwal <= $expectedRangeAkhir) {
                        // Uncancel when the range is right
                        $checkStocker->cancel = 'N';
                    } else {
                        // Cancel when the stocker is not right
                        $checkStocker->cancel = 'Y';

                        // Incomplete Modify Size Qty
                        array_push($incompleteModSizeQty, [
                            "form_cut_id" => $formCutId,
                            "so_det_id" =>  $soDetId,
                            'part_detail_id' => $partDetailId,
                            'shade' => $groupRoll,
                            "group_stocker" => $groupStocker,
                            "ratio" => ($i + 1),
                            "qty" => $expectedQtyPly,
                        ]);
                    }
                    $checkStocker->save();
                }

                if ($checkStocker && $note && $checkStocker->notes != ($additional ? "ADDITIONAL " : "").$note) {
                    $checkStocker->notes = ($additional ? "ADDITIONAL " : "").$note;
                    $checkStocker->save();

                    StockerGroupNotes::updateOrCreate(
                        ['form_cut_id' => $formCutId, 'group_stocker' => $groupStocker, "type" => ($additional ? "ADDITIONAL" : "NORMAL")], // Attributes to search for
                        ['notes' => $note] // Values to update or insert
                    );
                }

                // Update ratio limit
                $lastRatio = $i+1;
            }

        }

        return [
            'storeItemArr' => $storeItemArr,
            'incompleteModSizeQty' => $incompleteModSizeQty,
            'lastRatio' => $lastRatio
        ];
    }

    /**
     * Simpan log print stocker yang bypass stock part complement ke stocker_input_bypass_log.
     * Satu baris log per baris stocker (index form) yang di-bypass, dipanggil setelah stocker tersimpan.
     */
    private function storeComplementBypass(Request $request)
    {
        if (!$request->complement_bypass) {
            return;
        }

        $indexes = json_decode($request->complement_bypass_indexes ?? "[]", true) ?: [];
        $logs = [];

        foreach ($indexes as $index) {
            if (!isset($request['so_det_id'][$index])) {
                continue;
            }

            // Stocker hasil print baris ini
            $stockerIds = Stocker::where("form_cut_id", $request['form_cut_id'])->
                where("part_detail_id", $request['part_detail_id'][$index])->
                where("so_det_id", $request['so_det_id'][$index])->
                where("shade", $request['group'][$index])->
                when($request['group_stocker'][$index] ?? null, function ($query) use ($request, $index) {
                    $query->where("group_stocker", $request['group_stocker'][$index]);
                })->
                whereRaw("(cancel IS NULL OR cancel != 'y') AND stocker_reject IS NULL")->
                pluck("id")->
                implode(",");

            $logs[] = [
                "form_cut_id" => $request['form_cut_id'],
                "so_det_id" => $request['so_det_id'][$index],
                "part_detail_id" => $request['part_detail_id'][$index],
                "group_stocker" => $request['group_stocker'][$index] ?? null,
                "ratio" => $request['ratio'][$index] ?? null,
                "range_awal" => $request['range_awal'][$index] ?? null,
                "range_akhir" => $request['range_akhir'][$index] ?? null,
                "notes" => $request->complement_bypass_notes,
                "stocker_ids" => substr($stockerIds, 0, 255),
                "created_by" => Auth::user() ? Auth::user()->id : null,
                "created_by_username" => Auth::user() ? Auth::user()->username : null,
                "created_at" => Carbon::now(),
                "updated_at" => Carbon::now(),
            ];
        }

        if (count($logs) < 1) {
            return;
        }

        // Log gagal disimpan tidak membatalkan print, tapi tetap tercatat di log aplikasi
        try {
            BypassStockerLog::insert($logs);
        } catch (\Throwable $e) {
            Log::error("Gagal simpan stocker_input_bypass_log", ["logs" => $logs, "error" => $e->getMessage()]);
        }
    }

    public function printStocker(Request $request, StockerService $stockerService, $index)
    {
        $data = [
            "formCutId" => $request['form_cut_id'],
            "soDetId" => $request['so_det_id'][$index],
            "rangeAwal" => $request['range_awal'][$index],
            "rangeAkhir" => $request['range_akhir'][$index],
            "ratio" => $request['ratio'][$index],
            "qtyPlyGroup" => $request['qty_ply_group'][$index],
            "qtyCut" => $request['qty_cut'][$index],
            "groupRoll" => $request['group'][$index],
            "groupStocker" => $request['group_stocker'][$index],
            "minGroupStocker" => min($request['group_stocker']),
            "noWs" => $request['no_ws'],
            "color" => $request['color'],
            "size" => $request['size'][$index],
            "panel" => $request['panel'],
            "partDetailId" => $request['part_detail_id'][$index],
            "note" => $request['note_'.$request['group_stocker'][$index]] ? $request['note_'.$request['group_stocker'][$index]] : $request['note'],
        ];

        $processStockerData = $this->processStocker($data);

        $storeItemArr = $processStockerData['storeItemArr'];
        $incompleteModSizeQty = $processStockerData['incompleteModSizeQty'];
        $lastRatio = $processStockerData['lastRatio'];

        // Store Stocker
        if (count($storeItemArr) > 0) {
            $storeItem = Stocker::insert($storeItemArr);
        }

        // Modify Incomplete Mod Size
        $stockerService->modifyIncompleteModSizeQty($incompleteModSizeQty, $storeItemArr);

        // Cancel when it's exceeding limit
        if ($lastRatio > 0) {
            $deleteStocker = Stocker::whereRaw("
                    part_detail_id = '" . $request['part_detail_id'][$index] . "' AND
                    form_cut_id = '" . $request['form_cut_id'] . "' AND
                    so_det_id = '" . $request['so_det_id'][$index] . "' AND
                    color = '" . $request['color'] . "' AND
                    panel = '" . $request['panel'] . "' AND
                    shade = '" . $request['group'][$index] . "' AND
                    " . ($request['group_stocker'][$index] && $request['group_stocker'][$index] != "" ? "group_stocker = '" . $request['group_stocker'][$index] . "' AND" : "") . "
                    ratio > " . ($lastRatio) . " AND
                    stocker_reject IS NULL
                ")->update([
                    "cancel" => "y",
                ]);
        }

        // Log bypass stock complement
        $this->storeComplementBypass($request);

        // Get Stocker Data for PDF Printing
        $dataStockers = $stockerService->getStockerForPrint([
                "partDetailId" => $request['part_detail_id'][$index],
                "formCutId" => $request['form_cut_id'],
                "soDetId" => $request['so_det_id'][$index],
                "group" => $request['group'][$index],
                "group_stocker" => $request['group_stocker'][$index],
            ]);

        // generate pdf
        PDF::setOption(['dpi' => 150, 'defaultFont' => 'Helvetica-Bold']);
        $customPaper = array(0, 0, 300, 250);
        $pdf = PDF::loadView('stocker.stocker.pdf.print-stocker', ["dataStockers" => $dataStockers])->setPaper('A7', 'landscape');

        $fileName = 'STOCKER_'.$request["no_ws"]."_".$request['color']."_".$request['panel']."_".$request['group'][$index]."_".$request["size"][$index] . '.pdf';

        return $pdf->download(str_replace("/", "_", $fileName));
    }

    public function printStockerAllSize(Request $request, StockerService $stockerService, $partDetailId = 0)
    {
        // Form
        $formData = FormCutInput::where("id", $request['form_cut_id'])->first();

        // Initial Arr
        $index = 0;
        $storeItemArr = [];
        $incompleteModSizeQty = [];

        // Loop over Part Detail (pakai key asli, index di halaman bisa loncat)
        foreach ($request['part_detail_id'] as $i => $requestPartDetailId) {
            if (isset($request['so_det_id'][$i])) {
                $lastRatio = null;

                // When the part detail is matched
                if ($request['part_detail_id'][$i] == $partDetailId) {

                    $data = [
                        "formCutId" => $request['form_cut_id'],
                        "soDetId" => $request['so_det_id'][$i],
                        "rangeAwal" => $request['range_awal'][$i],
                        "rangeAkhir" => $request['range_akhir'][$i],
                        "ratio" => $request['ratio'][$i],
                        "qtyPlyGroup" => $request['qty_ply_group'][$i],
                        "qtyCut" => $request['qty_cut'][$i],
                        "groupRoll" => $request['group'][$i],
                        "groupStocker" => $request['group_stocker'][$i],
                        "minGroupStocker" => min($request['group_stocker']),
                        "noWs" => $request['no_ws'],
                        "color" => $request['color'],
                        "size" => $request['size'][$i],
                        "panel" => $request['panel'],
                        "partDetailId" => $request['part_detail_id'][$i],
                        "note" => $request['note_'.$request['group_stocker'][$i]] ? $request['note_'.$request['group_stocker'][$i]] : $request['note'],
                    ];

                    $processStockerData = $this->processStocker($data, $index);

                    $storeItemArr = [...$storeItemArr, ...$processStockerData['storeItemArr']];
                    $incompleteModSizeQty = [...$incompleteModSizeQty, ...$processStockerData['incompleteModSizeQty']];
                    $lastRatio = $processStockerData['lastRatio'];

                    // Cancel stocker when exceeding its limit
                    if ($lastRatio > 0) {
                        $deleteStocker = Stocker::whereRaw("
                                part_detail_id = '" . $request['part_detail_id'][$i] . "' AND
                                form_cut_id = '" . $request['form_cut_id'] . "' AND
                                so_det_id = '" . $request['so_det_id'][$i] . "' AND
                                color = '" . $request['color'] . "' AND
                                panel = '" . $request['panel'] . "' AND
                                shade = '" . $request['group'][$i] . "' AND
                                " . ($request['group_stocker'][$i] && $request['group_stocker'][$i] != "" ? "group_stocker = '" . $request['group_stocker'][$i] . "' AND" : "") . "
                                ratio > " . ($lastRatio) . " AND
                                stocker_reject IS NULL
                            ")->update([
                                "cancel" => "y",
                            ]);
                    }
                }
            }

            $index = $index + $lastRatio;
        }

        if (count($storeItemArr) > 0) {
            $storeItem = Stocker::insert($storeItemArr);
        }

        // Modify Incomplete Mod Size
        $stockerService->modifyIncompleteModSizeQty($incompleteModSizeQty, $storeItemArr);

        // Log bypass stock complement
        $this->storeComplementBypass($request);

        $dataStockers = $stockerService->getStockerForPrint(["partDetailId" => $partDetailId, "formCutId" => $request["form_cut_id"]]);

        // generate pdf
        PDF::setOption(['dpi' => 150, 'defaultFont' => 'Helvetica-Bold']);
        $customPaper = array(0, 0, 300, 250);
        $pdf = PDF::loadView('stocker.stocker.pdf.print-stocker', ["dataStockers" => $dataStockers])->setPaper('A7', 'landscape');

        $fileName = 'stocker-' . $request['form_cut_id'] . '-' . $partDetailId . '.pdf';

        return $pdf->download(str_replace("/", "_", $fileName));
    }

    public function printStockerChecked(Request $request, StockerService $stockerService)
    {
        ini_set('max_execution_time', 36000);
        ini_set('memory_limit', '2048M');

        // Form
        $formData = FormCutInput::where("id", $request['form_cut_id'])->first();

        // Part Detail
        $partDetail = collect($request['part_detail_id']);

        // Part Detail Keys
        $partDetailKeys = $partDetail->intersect($request['generate_stocker'])->keys();

        // Loop over part detail
        $i = 0;
        $storeItemArr = [];
        $incompleteModSizeQty = [];
        foreach ($partDetailKeys as $index) {
            $data = [
                "formCutId" => $request['form_cut_id'],
                "soDetId" => $request['so_det_id'][$index],
                "rangeAwal" => $request['range_awal'][$index],
                "rangeAkhir" => $request['range_akhir'][$index],
                "ratio" => $request['ratio'][$index],
                "qtyPlyGroup" => $request['qty_ply_group'][$index],
                "qtyCut" => $request['qty_cut'][$index],
                "groupRoll" => $request['group'][$index],
                "groupStocker" => $request['group_stocker'][$index],
                "minGroupStocker" => min($request['group_stocker']),
                "noWs" => $request['no_ws'],
                "color" => $request['color'],
                "size" => $request['size'][$index],
                "panel" => $request['panel'],
                "partDetailId" => $request['part_detail_id'][$index],
                "note" => $request['note_'.$request['group_stocker'][$index]] ? $request['note_'.$request['group_stocker'][$index]] : $request['note'],
            ];

            $processStockerData = $this->processStocker($data, $i);

            $storeItemArr = [...$storeItemArr, ...$processStockerData['storeItemArr']];
            $incompleteModSizeQty = [...$incompleteModSizeQty, ...$processStockerData['incompleteModSizeQty']];
            $lastRatio = $processStockerData['lastRatio'];

            if ($lastRatio > 0) {
                $deleteStocker = Stocker::whereRaw("
                        part_detail_id = '" . $request['part_detail_id'][$index] . "' AND
                        form_cut_id = '" . $request['form_cut_id'] . "' AND
                        so_det_id = '" . $request['so_det_id'][$index] . "' AND
                        color = '" . $request['color'] . "' AND
                        panel = '" . $request['panel'] . "' AND
                        shade = '" . $request['group'][$index] . "' AND
                        " . ($request['group_stocker'][$index] && $request['group_stocker'][$index] != "" ? "group_stocker = '" . $request['group_stocker'][$index] . "' AND" : "") . "
                        ratio > " . ($lastRatio) . " AND
                        stocker_reject IS NULL
                    ")->update([
                        "cancel" => "y",
                    ]);
            }

            $i = $i + $lastRatio;
        }

        // Store Stocker
        if (count($storeItemArr) > 0) {
            $storeItem = Stocker::insert($storeItemArr);
        }

        // Modify Incomplete Mod Size
        $stockerService->modifyIncompleteModSizeQty($incompleteModSizeQty, $storeItemArr);

        // Fetch Stocker
        // Log bypass stock complement
        $this->storeComplementBypass($request);

        $dataStockers = $stockerService->getStockerForPrint(["multiPartDetail" => $request['generate_stocker'], "formCutId" => $request["form_cut_id"]]);

        // generate pdf
        PDF::setOption(['dpi' => 150, 'defaultFont' => 'Helvetica-Bold']);
        $customPaper = array(0, 0, 300, 250);
        $pdf = PDF::loadView('stocker.stocker.pdf.print-stocker', ["dataStockers" => $dataStockers])->setPaper('A7', 'landscape');

        $fileName = 'stocker-' . $request['form_cut_id'] . '.pdf';

        return $pdf->download(str_replace("/", "_", $fileName));
    }

    public function printStockerPcs(Request $request, $index)
    {
        $formData = FormCutPiece::where("id", $request['form_cut_id'])->first();

        $stockerCount = Stocker::lastId()+1;

        $rangeAwal = $request['range_awal'][$index];
        $rangeAkhir = $request['range_akhir'][$index];

        $cumRangeAwal = $rangeAwal;
        $cumRangeAkhir = $rangeAwal - 1;

        $ratio = $request['ratio'][$index];

        $storeItemArr = [];
        $lastRatio = null;

        $stockerSeparate = StockerSeparate::where("form_piece_id", $request['form_cut_id'])->
            where("so_det_id", $request['so_det_id'][$index])->
            whereRaw("group_roll = '".$request['group'][$index]."' ".($request['group_stocker'][$index] && $request['group_stocker'][$index] != "" ? " and group_stocker = '" . $request['group_stocker'][$index] . "'" : ""))->
            orderBy("updated_at", "desc")->
            first();

        if ($stockerSeparate) {
            $stockerSeparateDetails = $stockerSeparate->stockerSeparateDetails()->orderBy('urutan', 'asc')->get();

            if ($stockerSeparateDetails->count() > 0) {
                foreach ($stockerSeparateDetails as $i => $stockerSeparateDetail) {
                    $checkStocker = Stocker::select("id", "id_qr_stocker", "qty_ply", "range_awal", "range_akhir")->whereRaw("
                        part_detail_id = '" . $request['part_detail_id'][$index] . "' AND
                        form_piece_id = '" . $request['form_cut_id'] . "' AND
                        so_det_id = '" . $request['so_det_id'][$index] . "' AND
                        size = '" . $request['size'][$index] . "' AND
                        color = '" . $request['color'] . "' AND
                        panel = '" . $request['panel'] . "' AND
                        shade = '" . $request['group'][$index] . "' AND
                        " . ($request['group_stocker'][$index] && $request['group_stocker'][$index] != "" ? "group_stocker = '" . $request['group_stocker'][$index] . "' AND" : "") . "
                        ratio = " . ($i + 1) . " AND
                        stocker_reject IS NULL AND
                        (notes IS NULL OR (notes NOT LIKE '%ADDITIONAL%' AND notes NOT LIKE '%CANCEL%'))
                    ")->first();

                    $stockerId = $checkStocker ? $checkStocker->id_qr_stocker : "STK-" . ($stockerCount + $i);
                    $cumRangeAwal = $stockerSeparateDetail->range_awal;
                    $cumRangeAkhir = $stockerSeparateDetail->range_akhir;

                    if (!$checkStocker) {
                        array_push($storeItemArr, [
                            'id_qr_stocker' => $stockerId,
                            'act_costing_ws' => $request["no_ws"],
                            'part_detail_id' => $request['part_detail_id'][$index],
                            'form_piece_id' => $request['form_cut_id'],
                            'so_det_id' => $request['so_det_id'][$index],
                            'color' => $request['color'],
                            'panel' => $request['panel'],
                            'shade' => $request['group'][$index],
                            'group_stocker' => $request['group_stocker'][$index],
                            'ratio' => $i + 1,
                            'size' => $request["size"][$index],
                            'qty_ply' => $stockerSeparateDetail->qty,
                            'qty_ply_mod' => null,
                            'qty_cut' => $stockerSeparateDetail->qty,
                            'notes' => 'Separated Stocker',
                            'range_awal' => $cumRangeAwal,
                            'range_akhir' => $cumRangeAkhir,
                            'created_by' => Auth::user()->id,
                            'created_by_username' => Auth::user()->username,
                            'created_at' => Carbon::now(),
                            'updated_at' => Carbon::now(),
                        ]);
                    } else if ($checkStocker && ($checkStocker->qty_ply != $stockerSeparateDetail->qty || $checkStocker->range_awal != $cumRangeAwal || $checkStocker->range_akhir != $stockerSeparateDetail->$cumRangeAkhir)) {
                        $checkStocker->qty_ply = $stockerSeparateDetail->qty;
                        $checkStocker->qty_ply_mod = null;
                        $checkStocker->qty_cut = $stockerSeparateDetail->qty;
                        $checkStocker->range_awal = $cumRangeAwal;
                        $checkStocker->range_akhir = $cumRangeAkhir;
                        $checkStocker->notes = "Separated Stocker";
                        $checkStocker->cancel = 'N';
                        $checkStocker->save();
                    }

                    $lastRatio = $i+1;
                }
            }
        } else {
            for ($i = 0; $i < $ratio; $i++) {
                $checkStocker = Stocker::select("id", "id_qr_stocker", "qty_ply", "range_awal", "range_akhir")->whereRaw("
                    part_detail_id = '" . $request['part_detail_id'][$index] . "' AND
                    form_piece_id = '" . $request['form_cut_id'] . "' AND
                    so_det_id = '" . $request['so_det_id'][$index] . "' AND
                    size = '" . $request['size'][$index] . "' AND
                    color = '" . $request['color'] . "' AND
                    panel = '" . $request['panel'] . "' AND
                    shade = '" . $request['group'][$index] . "' AND
                    " . ($request['group_stocker'][$index] && $request['group_stocker'][$index] != "" ? "group_stocker = '" . $request['group_stocker'][$index] . "' AND" : "") . "
                    ratio = " . ($i + 1) . " AND
                    stocker_reject IS NULL AND
                    (notes IS NULL OR (notes NOT LIKE '%ADDITIONAL%' AND notes NOT LIKE '%CANCEL%'))
                ")->first();

                $stockerId = $checkStocker ? $checkStocker->id_qr_stocker : "STK-" . ($stockerCount + $i);
                $cumRangeAwal = $cumRangeAkhir + 1;
                $cumRangeAkhir = $cumRangeAkhir + ($request['ratio'][$index] < 1 ? 0 : $request['qty_ply_group'][$index]);

                if (!$checkStocker) {
                    array_push($storeItemArr, [
                        'id_qr_stocker' => $stockerId,
                        'act_costing_ws' => $request["no_ws"],
                        'part_detail_id' => $request['part_detail_id'][$index],
                        'form_piece_id' => $request['form_cut_id'],
                        'so_det_id' => $request['so_det_id'][$index],
                        'color' => $request['color'],
                        'panel' => $request['panel'],
                        'shade' => $request['group'][$index],
                        'group_stocker' => $request['group_stocker'][$index],
                        'ratio' => $i + 1,
                        'size' => $request["size"][$index],
                        'qty_ply' => ($request['ratio'][$index] < 1 ? 0 : $request['qty_ply_group'][$index]),
                        'qty_cut' => $request['qty_cut'][$index],
                        'notes' => $request['note'],
                        'range_awal' => $cumRangeAwal,
                        'range_akhir' => $cumRangeAkhir,
                        'created_by' => Auth::user()->id,
                        'created_by_username' => Auth::user()->username,
                        'created_at' => Carbon::now(),
                        'updated_at' => Carbon::now()
                    ]);
                } else if ($checkStocker && $checkStocker->qty_ply != ($request['ratio'][$index] < 1 ? 0 : $request['qty_ply_group'][$index])) {
                    $checkStocker->qty_ply = ($request['ratio'][$index] < 1 ? 0 : $request['qty_ply_group'][$index]);
                    $checkStocker->qty_ply_mod = null;
                    $checkStocker->range_awal = $cumRangeAwal;
                    $checkStocker->range_akhir = $cumRangeAkhir;
                    $checkStocker->cancel = 'N';
                    $checkStocker->save();
                }

                $lastRatio = $i+1;
            }
        }

        if (count($storeItemArr) > 0) {
            $storeItem = Stocker::insert($storeItemArr);
        }

        if ($lastRatio > 0) {
            $deleteStocker = Stocker::whereRaw("
                    part_detail_id = '" . $request['part_detail_id'][$index] . "' AND
                    form_piece_id = '" . $request['form_cut_id'] . "' AND
                    so_det_id = '" . $request['so_det_id'][$index] . "' AND
                    color = '" . $request['color'] . "' AND
                    panel = '" . $request['panel'] . "' AND
                    shade = '" . $request['group'][$index] . "' AND
                    " . ($request['group_stocker'][$index] && $request['group_stocker'][$index] != "" ? "group_stocker = '" . $request['group_stocker'][$index] . "' AND" : "") . "
                    ratio > " . ($lastRatio) . " AND
                    stocker_reject IS NULL
                ")->update([
                    "cancel" => "y",
                ]);
        }

        $dataStockers = Stocker::selectRaw("
                (CASE WHEN (stocker_input.qty_ply_mod - stocker_input.qty_ply) != 0 THEN (CONCAT(stocker_input.qty_ply, (CASE WHEN (stocker_input.qty_ply_mod - stocker_input.qty_ply) > 0 THEN CONCAT('+', (stocker_input.qty_ply_mod - stocker_input.qty_ply)) ELSE (stocker_input.qty_ply_mod - stocker_input.qty_ply) END))) ELSE stocker_input.qty_ply END) bundle_qty,
                COALESCE(master_sb_ws.size, stocker_input.size) size,
                stocker_input.range_awal,
                stocker_input.range_akhir,
                stocker_input.id_qr_stocker,
                form_cut_piece.act_costing_ws,
                form_cut_piece.buyer,
                form_cut_piece.style,
                UPPER(TRIM(form_cut_piece.color)) color,
                stocker_input.shade,
                stocker_input.group_stocker,
                COALESCE(stocker_input.notes) notes,
                form_cut_piece.no_cut,
                master_part.nama_part part,
                master_sb_ws.dest
            ")->
            leftJoin("part_detail", "part_detail.id", "=", "stocker_input.part_detail_id")->
            leftJoin("master_part", "master_part.id", "=", "part_detail.master_part_id")->
            leftJoin("part", "part.id", "=", "part_detail.part_id")->
            leftJoin("part_form", "part_form.part_id", "=", "part.id")->
            leftJoin("form_cut_piece", "form_cut_piece.id", "=", "stocker_input.form_piece_id")->
            leftJoin("form_cut_piece_detail", "form_cut_piece_detail.form_id", "=", "form_cut_piece.id")->
            leftJoin("form_cut_piece_detail_size", "form_cut_piece_detail_size.form_detail_id", "=", "form_cut_piece_detail.id")->
            leftJoin("master_sb_ws", "stocker_input.so_det_id", "=", "master_sb_ws.id_so_det")->
            leftJoin("master_size_new", "master_size_new.size", "=", "master_sb_ws.size")->
            where("form_cut_piece.status", "complete")->
            where("part_detail.id", $request['part_detail_id'][$index])->
            where("stocker_input.form_piece_id", $request['form_cut_id'])->
            where("form_cut_piece_detail_size.so_det_id", $request['so_det_id'][$index])->
            where("stocker_input.so_det_id", $request['so_det_id'][$index])->
            where("stocker_input.shade", $request['group'][$index])->
            // where("stocker_input.qty_ply", $request['qty_ply_group'][$index])->
            where("stocker_input.group_stocker", $request['group_stocker'][$index])->
            whereNull("stocker_input.stocker_reject")->
            groupBy("form_cut_piece.id", "part_detail.id", "stocker_input.size", "stocker_input.group_stocker", "stocker_input.shade", "stocker_input.ratio")->
            orderBy("stocker_input.group_stocker", "desc")->
            orderBy("stocker_input.shade", "desc")->
            orderBy("stocker_input.so_det_id", "asc")->
            orderByRaw("CAST(stocker_input.ratio AS UNSIGNED) asc")->
            get();

        // generate pdf
        PDF::setOption(['dpi' => 150, 'defaultFont' => 'Helvetica-Bold']);
        $customPaper = array(0, 0, 300, 250);
        $pdf = PDF::loadView('stocker.stocker.pdf.print-stocker', ["dataStockers" => $dataStockers])->setPaper('A7', 'landscape');

        $fileName = 'STOCKER_'.$request["no_ws"]."_".$request['color']."_".$request['panel']."_".$request['group'][$index]."_".$request["size"][$index] . '.pdf';

        return $pdf->download(str_replace("/", "_", $fileName));;
    }

    public function printStockerAllSizePcs(Request $request, $partDetailId = 0)
    {
        $formData = FormCutPiece::where("id", $request['form_cut_id'])->first();

        $storeItemArr = [];
        $k = 0;
        for ($i = 0; $i < count($request['part_detail_id']); $i++) {
            $lastRatio = null;

            // Check Separate Stocker
            $stockerSeparate = StockerSeparate::where("form_piece_id", $request['form_cut_id'])->
                where("so_det_id", $request['so_det_id'][$i])->
                where("group_roll", $request['group'][$i])->
                whereRaw("group_roll = '".$request['group'][$i]."' ".($request['group_stocker'][$i] && $request['group_stocker'][$i] != "" ? " and group_stocker = '" . $request['group_stocker'][$i] . "'" : ""))->
                orderBy("updated_at", "desc")->
                first();

            $stockerSeparateDetails = $stockerSeparate ? $stockerSeparate->stockerSeparateDetails()->orderBy('urutan', 'asc')->get() : null;

            if ($request['part_detail_id'][$i] == $partDetailId) {
                $stockerCount = Stocker::lastId()+1;

                $rangeAwal = $request['range_awal'][$i];
                $rangeAkhir = $request['range_akhir'][$i];

                $cumRangeAwal = $rangeAwal;
                $cumRangeAkhir = $rangeAwal - 1;

                $ratio = $request['ratio'][$i];

                $j = 0;
                if ($stockerSeparateDetails && $stockerSeparateDetails->count() > 0) {
                    foreach ($stockerSeparateDetails as $stockerSeparateDetail) {
                        $checkStocker = Stocker::select("id", "id_qr_stocker", "qty_ply", "range_awal", "range_akhir", "notes")->whereRaw("
                            part_detail_id = '" . $request['part_detail_id'][$i] . "' AND
                            form_piece_id = '" . $request['form_cut_id'] . "' AND
                            so_det_id = '" . $request['so_det_id'][$i] . "' AND
                            size = '" . $request['size'][$i] . "' AND
                            color = '" . $request['color'] . "' AND
                            panel = '" . $request['panel'] . "' AND
                            shade = '" . $request['group'][$i] . "' AND
                            " . ( $request['group_stocker'][$i] && $request['group_stocker'][$i] != "" ? "group_stocker = '" . $request['group_stocker'][$i] . "' AND" : "" ) . "
                            ratio = " . ($j + 1) . " AND
                            stocker_reject IS NULL AND
                            (notes IS NULL OR (notes NOT LIKE '%ADDITIONAL%' AND notes NOT LIKE '%CANCEL%'))
                        ")->first();

                        $stockerId = $checkStocker ? $checkStocker->id_qr_stocker : "STK-" . ($stockerCount + $j + $k + 1);
                        $cumRangeAwal = $stockerSeparateDetail->range_awal;
                        $cumRangeAkhir = $stockerSeparateDetail->range_akhir;

                        if (!$checkStocker) {
                            array_push($storeItemArr, [
                                'id_qr_stocker' => $stockerId,
                                'act_costing_ws' => $request["no_ws"],
                                'part_detail_id' => $request['part_detail_id'][$i],
                                'form_piece_id' => $request['form_cut_id'],
                                'so_det_id' => $request['so_det_id'][$i],
                                'color' => $request['color'],
                                'panel' => $request['panel'],
                                'shade' => $request['group'][$i],
                                'group_stocker' => $request['group_stocker'][$i],
                                'ratio' => ($j + 1),
                                'size' => $request["size"][$i],
                                'qty_ply' => $stockerSeparateDetail->qty,
                                'qty_ply_mod' => null,
                                'qty_cut' => $stockerSeparateDetail->qty,
                                'notes' => $request['note']." (Separated Stocker)",
                                'range_awal' => $cumRangeAwal,
                                'range_akhir' => $cumRangeAkhir,
                                'created_by' => Auth::user()->id,
                                'created_by_username' => Auth::user()->username,
                                'created_at' => Carbon::now(),
                                'updated_at' => Carbon::now(),
                            ]);
                        } else if ($checkStocker && ($checkStocker->qty_ply != $stockerSeparateDetail->qty || $checkStocker->range_awal != $cumRangeAwal || $checkStocker->range_akhir != $stockerSeparateDetail->$cumRangeAkhir)) {
                            $checkStocker->qty_ply = $stockerSeparateDetail->qty;
                            $checkStocker->qty_ply_mod = null;
                            $checkStocker->range_awal = $cumRangeAwal;
                            $checkStocker->range_akhir = $cumRangeAkhir;
                            $checkStocker->notes = $request['note']." (Separated Stocker)";
                            $checkStocker->cancel = 'N';
                            $checkStocker->save();

                        } else if ($checkStocker && $checkStocker->notes != $request['note']) {
                            $checkStocker->notes = $request['note']." (Separated Stocker)";
                            $checkStocker->cancel = 'N';
                            $checkStocker->save();

                        }

                        $lastRatio = $j + 1;

                        $j++;
                    }
                } else {
                    for ($j = 0; $j < $ratio; $j++) {
                        $checkStocker = Stocker::select("id", "id_qr_stocker", "qty_ply", "range_awal", "range_akhir", "notes")->whereRaw("
                            part_detail_id = '" . $request['part_detail_id'][$i] . "' AND
                            form_piece_id = '" . $request['form_cut_id'] . "' AND
                            so_det_id = '" . $request['so_det_id'][$i] . "' AND
                            size = '" . $request['size'][$i] . "' AND
                            color = '" . $request['color'] . "' AND
                            panel = '" . $request['panel'] . "' AND
                            shade = '" . $request['group'][$i] . "' AND
                            " . ( $request['group_stocker'][$i] && $request['group_stocker'][$i] != "" ? "group_stocker = '" . $request['group_stocker'][$i] . "' AND" : "" ) . "
                            ratio = " . ($j + 1) . " AND
                            stocker_reject IS NULL AND
                            (notes IS NULL OR (notes NOT LIKE '%ADDITIONAL%' AND notes NOT LIKE '%CANCEL%'))
                        ")->first();

                        $stockerId = $checkStocker ? $checkStocker->id_qr_stocker : "STK-" . ($stockerCount + $j + $k + 1);
                        $cumRangeAwal = $cumRangeAkhir + 1;
                        $cumRangeAkhir = $cumRangeAkhir + ($request['ratio'][$i] < 1 ? 0 : $request['qty_ply_group'][$i]);

                        if (!$checkStocker) {
                            array_push($storeItemArr, [
                                'id_qr_stocker' => $stockerId,
                                'act_costing_ws' => $request["no_ws"],
                                'part_detail_id' => $request['part_detail_id'][$i],
                                'form_piece_id' => $request['form_cut_id'],
                                'so_det_id' => $request['so_det_id'][$i],
                                'color' => $request['color'],
                                'panel' => $request['panel'],
                                'shade' => $request['group'][$i],
                                'group_stocker' => $request['group_stocker'][$i],
                                'ratio' => ($j + 1),
                                'size' => $request["size"][$i],
                                'qty_ply' => ($request['ratio'][$i] < 1 ? 0 : $request['qty_ply_group'][$i]),
                                'qty_ply_mod' => null,
                                'qty_cut' => $request['qty_cut'][$i],
                                'notes' => $request['note'],
                                'range_awal' => $cumRangeAwal,
                                'range_akhir' => $cumRangeAkhir,
                                'created_by' => Auth::user()->id,
                                'created_by_username' => Auth::user()->username,
                                'created_at' => Carbon::now(),
                                'updated_at' => Carbon::now(),
                            ]);
                        } else if ($checkStocker && $checkStocker->qty_ply != ($request['ratio'][$i] < 1 ? 0 : $request['qty_ply_group'][$i])) {
                            $checkStocker->qty_ply = ($request['ratio'][$i] < 1 ? 0 : $request['qty_ply_group'][$i]);
                            $checkStocker->qty_ply_mod = null;
                            $checkStocker->range_awal = $cumRangeAwal;
                            $checkStocker->range_akhir = $cumRangeAkhir;
                            $checkStocker->cancel = 'N';
                            $checkStocker->save();
                        } else if ($checkStocker && $checkStocker->notes != $request['note']) {
                            $checkStocker->notes = $request['note'];
                            $checkStocker->cancel = 'N';
                            $checkStocker->save();
                        }

                        $lastRatio = $j + 1;
                    }
                }

                if ($lastRatio > 0) {
                    $deleteStocker = Stocker::whereRaw("
                            part_detail_id = '" . $request['part_detail_id'][$i] . "' AND
                            form_piece_id = '" . $request['form_cut_id'] . "' AND
                            so_det_id = '" . $request['so_det_id'][$i] . "' AND
                            color = '" . $request['color'] . "' AND
                            panel = '" . $request['panel'] . "' AND
                            shade = '" . $request['group'][$i] . "' AND
                            " . ($request['group_stocker'][$i] && $request['group_stocker'][$i] != "" ? "group_stocker = '" . $request['group_stocker'][$i] . "' AND" : "") . "
                            ratio > " . ($lastRatio) . " AND
                            stocker_reject IS NULL
                        ")->update([
                            "cancel" => "y",
                        ]);
                }
            }

            $k += $j;
        }

        if (count($storeItemArr) > 0) {
            $storeItem = Stocker::insert($storeItemArr);
        }

        $dataStockers = Stocker::selectRaw("
                (CASE WHEN (stocker_input.qty_ply_mod - stocker_input.qty_ply) != 0 THEN (CONCAT(stocker_input.qty_ply, (CASE WHEN (stocker_input.qty_ply_mod - stocker_input.qty_ply) > 0 THEN CONCAT('+', (stocker_input.qty_ply_mod - stocker_input.qty_ply)) ELSE (stocker_input.qty_ply_mod - stocker_input.qty_ply) END))) ELSE stocker_input.qty_ply END) bundle_qty,
                COALESCE(master_sb_ws.size, stocker_input.size) size,
                stocker_input.range_awal,
                stocker_input.range_akhir,
                stocker_input.id_qr_stocker,
                form_cut_piece.act_costing_ws,
                form_cut_piece.buyer,
                form_cut_piece.style,
                UPPER(TRIM(form_cut_piece.color)) color,
                stocker_input.shade,
                stocker_input.group_stocker,
                stocker_input.notes,
                form_cut_piece.no_cut,
                master_part.nama_part part,
                master_sb_ws.dest
            ")->
            leftJoin("part_detail", "part_detail.id", "=", "stocker_input.part_detail_id")->
            leftJoin("master_part", "master_part.id", "=", "part_detail.master_part_id")->
            leftJoin("part", "part.id", "=", "part_detail.part_id")->
            leftJoin("part_form", "part_form.part_id", "=", "part.id")->
            leftJoin("form_cut_piece", "form_cut_piece.id", "=", "stocker_input.form_piece_id")->
            leftJoin("form_cut_piece_detail", "form_cut_piece_detail.form_id", "=", "form_cut_piece.id")->
            leftJoin("form_cut_piece_detail_size", "form_cut_piece_detail_size.form_detail_id", "=", "form_cut_piece_detail.id")->
            leftJoin("master_sb_ws", "stocker_input.so_det_id", "=", "master_sb_ws.id_so_det")->
            leftJoin("master_size_new", "master_size_new.size", "=", "master_sb_ws.size")->
            where("form_cut_piece.status", "complete")->
            where("part_detail.id", $partDetailId)->
            where("stocker_input.form_piece_id", $request['form_cut_id'])->
            whereNull("stocker_input.stocker_reject")->
            groupBy("form_cut_piece.id", "part_detail.id", "stocker_input.size", "stocker_input.group_stocker", "stocker_input.shade", "stocker_input.ratio")->
            orderBy("stocker_input.group_stocker", "desc")->
            orderBy("stocker_input.shade", "desc")->
            orderBy("stocker_input.so_det_id", "asc")->
            orderByRaw("CAST(stocker_input.ratio AS UNSIGNED) asc")->
            get();

        // generate pdf
        PDF::setOption(['dpi' => 150, 'defaultFont' => 'Helvetica-Bold']);
        $customPaper = array(0, 0, 300, 250);
        $pdf = PDF::loadView('stocker.stocker.pdf.print-stocker', ["dataStockers" => $dataStockers])->setPaper('A7', 'landscape');

        $fileName = 'stocker-' . $request['form_cut_id'] . '-' . $partDetailId . '.pdf';

        return $pdf->download(str_replace("/", "_", $fileName));;
    }

    public function printStockerCheckedPcs(Request $request)
    {
        ini_set('max_execution_time', 36000);

        $formData = FormCutPiece::where("id", $request['form_cut_id'])->first();

        $partDetail = collect($request['part_detail_id']);

        $partDetailKeys = $partDetail->intersect($request['generate_stocker'])->keys();

        $i = 0;
        $storeItemArr = [];
        foreach ($partDetailKeys as $index) {
            $rangeAwal = $request['range_awal'][$index];
            $rangeAkhir = $request['range_akhir'][$index];

            $cumRangeAwal = $rangeAwal;
            $cumRangeAkhir = $rangeAwal - 1;

            $ratio = $request['ratio'][$index];
            if ($ratio < 1) {
                $ratio += 1;
            }

            $lastRatio = null;

            $stockerCount = Stocker::lastId() + 1;

            // Check Separate Stocker
            $stockerSeparate = StockerSeparate::where("form_piece_id", $request['form_cut_id'])->
                where("so_det_id", $request['so_det_id'][$index])->
                whereRaw("group_roll = '".$request['group'][$index]."' ".($request['group_stocker'][$index] && $request['group_stocker'][$index] != "" ? " and group_stocker = '" . $request['group_stocker'][$index] . "'" : ""))->
                orderBy("updated_at", "desc")->
                first();

            $stockerSeparateDetails = $stockerSeparate ? $stockerSeparate->stockerSeparateDetails()->orderBy('urutan', 'asc')->get() : null;

            $j = 0;
            if ($stockerSeparateDetails && $stockerSeparateDetails->count() > 0) {
                foreach ($stockerSeparateDetails as $stockerSeparateDetail) {
                    $checkStocker = Stocker::whereRaw("
                        part_detail_id = '" . $request['part_detail_id'][$index] . "' AND
                        form_piece_id = '" . $request['form_cut_id'] . "' AND
                        so_det_id = '" . $request['so_det_id'][$index] . "' AND
                        color = '" . $request['color'] . "' AND
                        panel = '" . $request['panel'] . "' AND
                        shade = '" . $request['group'][$index] . "' AND
                        " . ( $request['group_stocker'][$index] && $request['group_stocker'][$index] != "" ? "group_stocker = '" . $request['group_stocker'][$index] . "' AND" : "" ) . "
                        ratio = " . ($j + 1) . " AND
                        stocker_reject IS NULL AND
                        (notes IS NULL OR (notes NOT LIKE '%ADDITIONAL%' AND notes NOT LIKE '%CANCEL%'))
                    ")->first();

                    $stockerId = $checkStocker ? $checkStocker->id_qr_stocker : "STK-" . ($stockerCount + $j + $i + 1);
                    $cumRangeAwal = $stockerSeparateDetail->range_awal;
                    $cumRangeAkhir = $stockerSeparateDetail->range_akhir;

                    if (!$checkStocker) {
                        if ($request['qty_cut'][$index] > 0) {
                            array_push($storeItemArr, [
                                'id_qr_stocker' => $stockerId,
                                'act_costing_ws' => $request["no_ws"],
                                'part_detail_id' => $request['part_detail_id'][$index],
                                'form_piece_id' => $request['form_cut_id'],
                                'so_det_id' => $request['so_det_id'][$index],
                                'color' => $request['color'],
                                'panel' => $request['panel'],
                                'shade' => $request['group'][$index],
                                'group_stocker' => $request['group_stocker'][$index],
                                'ratio' => ($j + 1),
                                'size' => $request["size"][$index],
                                'qty_ply' => $stockerSeparateDetail->qty,
                                'qty_ply_mod' => null,
                                'qty_cut' => $stockerSeparateDetail->qty,
                                'notes' => $request['note']." (Separated Stocker)",
                                'range_awal' => $cumRangeAwal,
                                'range_akhir' => $cumRangeAkhir,
                                'created_by' => Auth::user()->id,
                                'created_by_username' => Auth::user()->username,
                                'created_at' => Carbon::now(),
                                'updated_at' => Carbon::now(),
                            ]);
                        }
                    } else if ($checkStocker && ($checkStocker->qty_ply != $stockerSeparateDetail->qty || $checkStocker->range_awal != $cumRangeAwal || $checkStocker->range_akhir != $stockerSeparateDetail->$cumRangeAkhir)) {
                        $checkStocker->qty_ply = $stockerSeparateDetail->qty;
                        $checkStocker->qty_ply_mod = null;
                        $checkStocker->qty_cut = $stockerSeparateDetail->qty;
                        $checkStocker->range_awal = $cumRangeAwal;
                        $checkStocker->range_akhir = $cumRangeAkhir;
                        $checkStocker->cancel = 'N';
                        $checkStocker->save();
                    }

                    $lastRatio = $j + 1;

                    $j++;
                }
            } else {
                for ($j = 0; $j < $ratio; $j++) {
                    $checkStocker = Stocker::whereRaw("
                        part_detail_id = '" . $request['part_detail_id'][$index] . "' AND
                        form_piece_id = '" . $request['form_cut_id'] . "' AND
                        so_det_id = '" . $request['so_det_id'][$index] . "' AND
                        color = '" . $request['color'] . "' AND
                        panel = '" . $request['panel'] . "' AND
                        shade = '" . $request['group'][$index] . "' AND
                        " . ( $request['group_stocker'][$index] && $request['group_stocker'][$index] != "" ? "group_stocker = '" . $request['group_stocker'][$index] . "' AND" : "" ) . "
                        ratio = " . ($j + 1) . " AND
                        stocker_reject IS NULL AND
                        (notes IS NULL OR (notes NOT LIKE '%ADDITIONAL%' AND notes NOT LIKE '%CANCEL%'))
                    ")->first();

                    $stockerId = $checkStocker ? $checkStocker->id_qr_stocker : "STK-" . ($stockerCount + $j + $i + 1);
                    $cumRangeAwal = $cumRangeAkhir + 1;
                    $cumRangeAkhir = $cumRangeAkhir + ($request['ratio'][$index] < 1 ? 0 : $request['qty_ply_group'][$index]);

                    if (!$checkStocker) {
                        if ($request['qty_cut'][$index] > 0) {
                            array_push($storeItemArr, [
                                'id_qr_stocker' => $stockerId,
                                'act_costing_ws' => $request["no_ws"],
                                'part_detail_id' => $request['part_detail_id'][$index],
                                'form_piece_id' => $request['form_cut_id'],
                                'so_det_id' => $request['so_det_id'][$index],
                                'color' => $request['color'],
                                'panel' => $request['panel'],
                                'shade' => $request['group'][$index],
                                'group_stocker' => $request['group_stocker'][$index],
                                'ratio' => ($j + 1),
                                'size' => $request["size"][$index],
                                'qty_ply' => ($request['ratio'][$index] < 1 ? 0 : $request['qty_ply_group'][$index]),
                                'qty_ply_mod' => null,
                                'qty_cut' => $request['qty_cut'][$index],
                                'notes' => $request['note'],
                                'range_awal' => $cumRangeAwal,
                                'range_akhir' => $cumRangeAkhir,
                                'created_by' => Auth::user()->id,
                                'created_by_username' => Auth::user()->username,
                                'created_at' => Carbon::now(),
                                'updated_at' => Carbon::now(),
                            ]);
                        }
                    } else if ($checkStocker && ($checkStocker->qty_ply != ($request['ratio'][$index] < 1 ? 0 : $request['qty_ply_group'][$index]) || $checkStocker->range_awal != $cumRangeAwal || $checkStocker->range_akhir != ($request['group_stocker'][$index] == (min($request['group_stocker'])) && $cumRangeAkhir ))) {
                        $checkStocker->qty_ply = ($request['ratio'][$index] < 1 ? 0 : $request['qty_ply_group'][$index]);
                        $checkStocker->qty_ply_mod = null;
                        $checkStocker->qty_cut = ($request['ratio'][$index] < 1 ? 0 : $request['qty_ply_group'][$index]);
                        $checkStocker->range_awal = $cumRangeAwal;
                        $checkStocker->range_akhir = $cumRangeAkhir;
                        $checkStocker->cancel = 'N';
                        $checkStocker->save();
                    }

                    $lastRatio = $j+1;
                }
            }

            if ($lastRatio > 0) {
                $deleteStocker = Stocker::whereRaw("
                        part_detail_id = '" . $request['part_detail_id'][$index] . "' AND
                        form_piece_id = '" . $request['form_cut_id'] . "' AND
                        so_det_id = '" . $request['so_det_id'][$index] . "' AND
                        color = '" . $request['color'] . "' AND
                        panel = '" . $request['panel'] . "' AND
                        shade = '" . $request['group'][$index] . "' AND
                        " . ($request['group_stocker'][$index] && $request['group_stocker'][$index] != "" ? "group_stocker = '" . $request['group_stocker'][$index] . "' AND" : "") . "
                        ratio > " . ($lastRatio) . " AND
                        stocker_reject IS NULL
                    ")->update([
                        "cancel" => "y",
                    ]);
            }

            $i += $j;
        }

        if (count($storeItemArr) > 0) {
            $storeItem = Stocker::insert($storeItemArr);
        }

        $dataStockers = Stocker::selectRaw("
                (CASE WHEN (stocker_input.qty_ply_mod - stocker_input.qty_ply) != 0 THEN (CONCAT(stocker_input.qty_ply, (CASE WHEN (stocker_input.qty_ply_mod - stocker_input.qty_ply) > 0 THEN CONCAT('+', (stocker_input.qty_ply_mod - stocker_input.qty_ply)) ELSE (stocker_input.qty_ply_mod - stocker_input.qty_ply) END))) ELSE stocker_input.qty_ply END) bundle_qty,
                COALESCE(master_sb_ws.size, stocker_input.size) size,
                stocker_input.range_awal,
                stocker_input.range_akhir,
                MAX(stocker_input.id_qr_stocker) id_qr_stocker,
                form_cut_piece.act_costing_ws,
                form_cut_piece.buyer,
                form_cut_piece.style,
                UPPER(TRIM(form_cut_piece.color)) color,
                stocker_input.shade,
                stocker_input.group_stocker,
                stocker_input.notes,
                form_cut_piece.no_cut,
                master_part.nama_part part,
                master_sb_ws.dest
            ")->
            leftJoin("part_detail", "part_detail.id", "=", "stocker_input.part_detail_id")->
            leftJoin("master_part", "master_part.id", "=", "part_detail.master_part_id")->
            leftJoin("part", "part.id", "=", "part_detail.part_id")->
            leftJoin("part_form", "part_form.part_id", "=", "part.id")->
            leftJoin("form_cut_piece", "form_cut_piece.id", "=", "stocker_input.form_piece_id")->
            leftJoin("form_cut_piece_detail", "form_cut_piece_detail.form_id", "=", "form_cut_piece.id")->
            leftJoin("form_cut_piece_detail_size", "form_cut_piece_detail_size.form_detail_id", "=", "form_cut_piece_detail.id")->
            leftJoin("master_sb_ws", "stocker_input.so_det_id", "=", "master_sb_ws.id_so_det")->
            leftJoin("master_size_new", "master_size_new.size", "=", "master_sb_ws.size")->
            where("form_cut_piece.status", "complete")->
            whereIn("part_detail.id", $request['generate_stocker'])->
            where("stocker_input.form_piece_id", $request['form_cut_id'])->
            whereNull("stocker_input.stocker_reject")->
            groupBy("form_cut_piece.id", "part_detail.id", "stocker_input.size", "stocker_input.group_stocker", "stocker_input.shade", "stocker_input.ratio")->
            orderBy("stocker_input.group_stocker", "desc")->
            orderBy("stocker_input.shade", "desc")->
            orderBy("stocker_input.so_det_id", "asc")->
            orderByRaw("CAST(stocker_input.ratio AS UNSIGNED) asc")->
            get();

        // generate pdf
        PDF::setOption(['dpi' => 150, 'defaultFont' => 'Helvetica-Bold']);
        $customPaper = array(0, 0, 300, 250);
        $pdf = PDF::loadView('stocker.stocker.pdf.print-stocker', ["dataStockers" => $dataStockers])->setPaper('A7', 'landscape');

        $fileName = 'stocker-' . $request['form_cut_id'] . '.pdf';

        return $pdf->download(str_replace("/", "_", $fileName));
    }

    public function printStockerCheckedAdd(Request $request, StockerService $stockerService)
    {
        ini_set('max_execution_time', 36000);

        $formData = FormCutInput::where("id", $request['form_cut_id'])->first();
        if (!$formData) {
            return response()->json([
                "status" => 400,
                "message" => "Form tidak ditemukan",
            ], 400);
        }

        $partDetail = collect($request['part_detail_id_add']);

        $partDetailKeys = $partDetail->intersect($request['generate_stocker_add'])->keys();

        // Cek Marker
        $formMarker = $formData->marker;
        $formMarkerDetails = $formMarker ? $formMarker->markerDetails()->with("masterSbWs")->where("ratio", ">", 0)->get() : collect([]);

        if ($formMarkerDetails->isEmpty()) {
            return response()->json([
                "status" => 400,
                "message" => "Size dan rasio form tidak ditemukan",
            ], 400);
        }

        foreach ($partDetailKeys as $index) {
            $currentSoDetId = $request['so_det_id_add'][$index];
            $currentMasterSbWs = MasterSbWs::where("id_so_det", $currentSoDetId)->first();
            $currentSize = $currentMasterSbWs ? $currentMasterSbWs->size : $request['size_add'][$index];

            // Cari marker detail dengan so det yang sama, jika tidak ada cari dengan size master sb ws yang sama
            $currentFormMarkerDetail = $formMarkerDetails->firstWhere("so_det_id", $currentSoDetId) ?? $formMarkerDetails->first(function ($markerDetail) use ($currentSize) {
                return $markerDetail->masterSbWs && $markerDetail->masterSbWs->size == $currentSize;
            });

            if (!$currentFormMarkerDetail) {
                return response()->json([
                    "status" => 400,
                    "message" => "Rasio dari size '".$currentSize."' tidak ditemukan",
                ], 400);
            }
        }

        DB::beginTransaction();

        try {
            $i = 0;
            $storeItemArr = [];
            $incompleteModSizeQty = [];
            foreach ($partDetailKeys as $index) {
                $data = [
                    "formCutId" => $request['form_cut_id'],
                    "soDetId" => $request['so_det_id_add'][$index],
                    "rangeAwal" => $request['range_awal_add'][$index],
                    "rangeAkhir" => $request['range_akhir_add'][$index],
                    "ratio" => $request['ratio_add'][$index],
                    "qtyPlyGroup" => $request['qty_ply_group_add'][$index],
                    "qtyCut" => $request['qty_cut_add'][$index],
                    "groupRoll" => $request['group_add'][$index],
                    "groupStocker" => $request['group_stocker_add'][$index],
                    "minGroupStocker" => min($request['group_stocker_add']),
                    "noWs" => $request['no_ws_add'],
                    "color" => $request['color_add'],
                    "size" => $request['size_add'][$index],
                    "panel" => $request['panel_add'],
                    "partDetailId" => $request['part_detail_id_add'][$index],
                    "note" => $request['note_add_'.$request['group_stocker_add'][$index]] ? $request['note_add_'.$request['group_stocker_add'][$index]] : $request['note'],
                ];

                $processStockerData = $this->processStocker($data, $i, $additional = true);

                \Log::info($processStockerData);

                $storeItemArr = [...$storeItemArr, ...$processStockerData['storeItemArr']];
                $incompleteModSizeQty = [...$incompleteModSizeQty, ...$processStockerData['incompleteModSizeQty']];
                $lastRatio = $processStockerData['lastRatio'];

                if ($lastRatio > 0) {
                    $deleteStocker = Stocker::whereRaw("
                            part_detail_id = '" . $request['part_detail_id_add'][$index] . "' AND
                            form_cut_id = '" . $request['form_cut_id'] . "' AND
                            so_det_id = '" . $request['so_det_id_add'][$index] . "' AND
                            color = '" . $request['color_add'] . "' AND
                            panel = '" . $request['panel_add'] . "' AND
                            shade = '" . $request['group_add'][$index] . "' AND
                            " . ($request['group_stocker_add'][$index] && $request['group_stocker_add'][$index] != "" ? "group_stocker = '" . $request['group_stocker_add'][$index] . "' AND" : "") . "
                            ratio > " . ($lastRatio) . " AND
                            stocker_reject IS NULL
                        ")->update([
                            "cancel" => "y",
                        ]);
                }

                $i = $i + $lastRatio;
            }

            if (count($storeItemArr) > 0) {
                $storeItem = Stocker::insert($storeItemArr);
            }

            // Modify Incomplete Mod Size
            $stockerService->modifyIncompleteModSizeQty($incompleteModSizeQty, $storeItemArr, $additional = true);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                "status" => 400,
                "message" => "Gagal generate stocker additional: ".$e->getMessage(),
            ], 400);
        }

        $dataStockers = $stockerService->getStockerAdditionalForPrint(["multiPartDetail" => $request["generate_stocker_add"], "formCutId" => $request['form_cut_id']]);

        // generate pdf
        PDF::setOption(['dpi' => 150, 'defaultFont' => 'Helvetica-Bold']);
        $customPaper = array(0, 0, 300, 250);
        $pdf = PDF::loadView('stocker.stocker.pdf.print-stocker', ["dataStockers" => $dataStockers])->setPaper('A7', 'landscape');

        $fileName = 'stocker-' . $request['form_cut_id'] . '.pdf';

        return $pdf->download(str_replace("/", "_", $fileName));
    }

    public function submitStockerAdd(Request $request) {
        $totalQty = 0;

        $validatedRequest = $request->validate([
            "add_form_cut_id" => "required",
            "add_no_form" => "required",
            "add_ws" => "required",
            "add_ws_ws" => "required",
            "add_buyer" => "required",
            "add_style" => "required",
            "add_color" => "required",
            "add_panel" => "required",
        ]);

        foreach ($request["add_cut_qty"] ?? [] as $qty) {
            $totalQty += $qty;
        }

        if ($totalQty < 1) {
            return array(
                "status" => 400,
                "message" => "Total Cut Qty Kosong",
                "additional" => [],
            );
        }

        // Cek form
        $form = FormCutInput::where("id", $validatedRequest['add_form_cut_id'])->first();
        if (!$form) {
            return array(
                "status" => 400,
                "message" => "Form tidak ditemukan",
                "additional" => [],
            );
        }

        // Cek Marker
        $formMarker = $form->marker;
        $formMarkerDetails = $formMarker ? $formMarker->markerDetails()->with("masterSbWs")->where("ratio", ">", 0)->get() : collect([]);

        if ($formMarkerDetails->isEmpty()) {
            return array(
                "status" => 400,
                "message" => "Size dan rasio form tidak ditemukan",
                "additional" => [],
            );
        }

        // Cek kelengkapan size, semua size ratio form harus ada di additional dengan cut qty > 0
        $normalizeSize = fn ($size) => strtoupper(trim((string) $size));

        $formSizes = $formMarkerDetails->map(function ($markerDetail) use ($normalizeSize) {
            return $normalizeSize($markerDetail->size ?: ($markerDetail->masterSbWs ? $markerDetail->masterSbWs->size : null));
        })->filter()->unique()->values();

        $additionalSizes = collect();
        for ($i = 0; $i < intval($request['jumlah_so_det']); $i++) {
            if (intval($request["add_cut_qty"][$i] ?? 0) > 0) {
                $additionalSizes->push($normalizeSize($request["add_size"][$i] ?? null));
            }
        }

        $missingSizes = $formSizes->diff($additionalSizes);
        if ($missingSizes->isNotEmpty()) {
            return array(
                "status" => 400,
                "message" => "Size tidak lengkap. Size ".$missingSizes->implode(", ")." dari ratio form tidak ada di WS/Color ini.",
                "additional" => [],
            );
        }

        DB::beginTransaction();

        try {
            $stockerAddId = StockerAdditional::create([
                'form_cut_id' => $validatedRequest['add_form_cut_id'],
                'no_form' => $validatedRequest['add_no_form'],
                'act_costing_id' => $validatedRequest['add_ws'],
                'act_costing_ws' => $validatedRequest['add_ws_ws'],
                'buyer' => $validatedRequest['add_buyer'],
                'style' => $validatedRequest['add_style'],
                'color' => $validatedRequest['add_color'],
                'panel' => $validatedRequest['add_panel'],
                'cancel' => 'N',
            ]);

            $timestamp = Carbon::now();
            $addId = $stockerAddId->id;
            $stockerAddDetailData = [];
            for ($i = 0; $i < intval($request['jumlah_so_det']); $i++) {
                $currentMasterSbWs = MasterSbWs::where("id_so_det", $request["add_so_det_id"][$i])->first();
                $currentSize = $currentMasterSbWs ? $currentMasterSbWs->size : $request["add_size"][$i];

                // Cari marker detail dengan so det yang sama, jika tidak ada cari dengan size master sb ws yang sama
                $currentFormMarkerDetail = $formMarkerDetails->firstWhere("so_det_id", $request["add_so_det_id"][$i]) ?? $formMarkerDetails->first(function ($markerDetail) use ($currentSize) {
                    return $markerDetail->masterSbWs && $markerDetail->masterSbWs->size == $currentSize;
                });

                if (!$currentFormMarkerDetail && intval($request["add_cut_qty"][$i]) > 0) {
                    DB::rollBack();

                    return array(
                        "status" => 400,
                        "message" => "Rasio dari size '".$currentSize."' tidak ditemukan",
                        "additional" => [],
                    );
                }

                array_push($stockerAddDetailData, [
                    "stocker_additional_id" => $addId,
                    "so_det_id" => $request["add_so_det_id"][$i],
                    "size" => $request["add_size"][$i],
                    "ratio" => $request["add_ratio"][$i],
                    "cut_qty" => $request["add_cut_qty"][$i],
                    "cancel" => 'N',
                    "created_at" => $timestamp,
                    "updated_at" => $timestamp,
                ]);
            }

            StockerAdditionalDetail::insert($stockerAddDetailData);

            DB::commit();

            return array(
                "status" => 200,
                "message" => $validatedRequest['add_ws_ws'],
                "additional" => [],
            );
        } catch (\Throwable $e) {
            DB::rollBack();

            return array(
                "status" => 400,
                "message" => "Gagal menyimpan stocker additional: ".$e->getMessage(),
                "additional" => [],
            );
        }
    }

    public function printNumbering(Request $request, $index)
    {
        $stockerDetailCount = StockerDetail::select("kode")->orderBy("id", "desc")->first() ? str_replace("WIP-", "", StockerDetail::select("kode")->orderBy("id", "desc")->first()->kode) + 1 : 1;
        $stockerDetailMonth = StockerDetail::select('year_month_number')->where('year_month', Carbon::now()->format('Y-m'))->orderBy('year_month_number', 'desc');
        $stockerDetailMonthCount = $stockerDetailMonth->first() ? $stockerDetailMonth->first()->year_month_number + 1 : 1;

        $rangeAwal = $request['range_awal'][$index];
        $rangeAkhir = $request['range_akhir'][$index] + 1;

        $now = Carbon::now();
        $noCutSize = str_replace(" ", "", $request["size"][$index]) . "" . sprintf('%02s', $request['no_cut']);
        $detailItemArr = [];
        $storeDetailItemArr = [];

        $n = 0;
        for ($i = $rangeAwal; $i < $rangeAkhir; $i++) {
            $checkStockerDetailData = StockerDetail::where('form_cut_id', $request["form_cut_id"])->where('act_costing_ws', $request["no_ws"])->where('color', $request['color'])->where('panel', $request['panel'])->where('so_det_id', $request['so_det_id'][$index])->where('no_cut_size', $noCutSize . sprintf('%04s', ($i)))->orderBy("updated_at", "desc")->first();

            if (!$checkStockerDetailData) {
                array_push($storeDetailItemArr, [
                    'kode' => "WIP-" . ($stockerDetailCount + $n),
                    'form_cut_id' => $request['form_cut_id'],
                    'no_cut_size' => $noCutSize . sprintf('%04s', ($i)),
                    'so_det_id' => $request['so_det_id'][$index],
                    'act_costing_ws' => $request["no_ws"],
                    'color' => $request['color'],
                    'size' => $request['size'][$index],
                    'shade' => $request['shade'],
                    'panel' => $request['panel'],
                    'number' => $i,
                    'year_month' => $now->format('Y-m'),
                    'year_month_number' => ($stockerDetailMonthCount + $n),
                    'created_by' => Auth::user()->id,
                    'created_by_username' => Auth::user()->username,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            // array_push($detailItemArr, [
            //     'kode' => $checkStockerDetailData ? $checkStockerDetailData->kode : "WIP-" . ($stockerDetailCount + $n),
            //     'no_cut_size' => $noCutSize . sprintf('%04s', ($i)),
            //     'size' => $request['size'][$index],
            //     'so_det_id' => $request['so_det_id'][$index],
            //     'created_at' => $now,
            //     'updated_at' => $now
            // ]);

            array_push($detailItemArr, [
                'kode' => $checkStockerDetailData ? $checkStockerDetailData->kode : "WIP-" . ($stockerDetailCount + $n),
                'year_month' => $checkStockerDetailData ? $checkStockerDetailData->year_month : $now->format('Y-m'),
                'year_month_number' => $checkStockerDetailData ? $checkStockerDetailData->year_month_number : ($stockerDetailMonthCount + $n)
            ]);

            $n++;
        }

        if (count($storeDetailItemArr) > 0) {
            $storeDetailItem = StockerDetail::insert($storeDetailItemArr);
        }

        // generate pdf
        // $customPaper = array(0, 0, 56.70, 33.39);
        // $pdf = PDF::loadView('stocker.stocker.pdf.print-numbering', ["ws" => $request["no_ws"], "color" => $request["color"], "no_cut" => $request["no_cut"], "dataNumbering" => $detailItemArr])->setPaper($customPaper);

        $customPaper = array(0, 0, 35.35, 110.90);
        $pdf = PDF::loadView('stocker.stocker.pdf.print-numbering-yearmonth', ["ws" => $request["no_ws"], "color" => $request["color"], "no_cut" => $request["no_cut"], "dataNumbering" => $detailItemArr])->setPaper($customPaper);

        $fileName = str_replace("/", "-", ($request["no_ws"]. '-' . $request["color"] . '-' . $request["no_cut"] . '-Numbering.pdf'));

        return $pdf->download(str_replace("/", "_", $fileName));
    }

    public function printNumberingChecked(Request $request)
    {
        ini_set('max_execution_time', 36000);

        $type = $request->type ? $request->type : 'numbering';

        $detailItemArr = [];
        $detailItemMonthArr = [];

        $storeDetailItemArr = [];
        $updateDetailItemIds = [];

        $checkedSize = collect($request['generate_num']);

        $checkedSizeKeys = $checkedSize->keys();

        $stockerDetail = StockerDetail::orderBy("id", "desc");
        $stockerDetailCount = $stockerDetail->first() ? str_replace("WIP-", "", $stockerDetail->first()->kode) + 1 : 1;
        $stockerDetailMonth = StockerDetail::select('year_month_number')->where('year_month', Carbon::now()->format('Y-m'))->orderBy('year_month_number', 'desc');
        $stockerDetailMonthCount = $stockerDetailMonth->first() ? $stockerDetailMonth->first()->year_month_number + 1 : 1;

        $n = 0;
        foreach ($checkedSizeKeys as $index) {
            $rangeAwal = $request['range_awal'][$index];
            $rangeAkhir = $request['range_akhir'][$index] + 1;

            $now = Carbon::now();
            $noCutSize = str_replace(" ", "", $request["size"][$index]) . "" . sprintf('%02s', $request['no_cut']);

            for ($i = $rangeAwal; $i < $rangeAkhir; $i++) {
                $checkStockerDetailData = StockerDetail::where('form_cut_id', $request['form_cut_id'])->where('act_costing_ws', $request["no_ws"])->where('color', $request['color'])->where('panel', $request['panel'])->where('so_det_id', $request['so_det_id'][$index])->where('no_cut_size', $noCutSize . sprintf('%04s', ($i))    )->orderBy("updated_at", "desc")->first();

                if (!$checkStockerDetailData) {
                    array_push($storeDetailItemArr, [
                        'kode' => "WIP-" . ($stockerDetailCount + $n),
                        'form_cut_id' => $request['form_cut_id'],
                        'no_cut_size' => $noCutSize . sprintf('%04s', ($i)),
                        'so_det_id' => $request['so_det_id'][$index],
                        'act_costing_ws' => $request["no_ws"],
                        'color' => $request['color'],
                        'size' => $request['size'][$index],
                        'shade' => $request['shade'],
                        'panel' => $request['panel'],
                        'number' => $i,
                        'year_month' => $now->format('Y-m'),
                        'year_month_number' => ($stockerDetailMonthCount + $n),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                } else if ($checkStockerDetailData && $checkStockerDetailData->cancel == "Y") {
                    array_push($updateDetailItemIds, $checkStockerDetailData->id);
                }

                if ($type == "numbering") {
                    array_push($detailItemArr, [
                        'kode' => $checkStockerDetailData ? $checkStockerDetailData->kode : "WIP-" . ($stockerDetailCount + $n),
                        'no_cut_size' => $noCutSize . sprintf('%04s', ($i)),
                        'size' => $request['size'][$index],
                        'so_det_id' => $request['so_det_id'][$index],
                        'created_at' => $now,
                        'updated_at' => $now
                    ]);
                }

                if ($type == "month_count") {
                    array_push($detailItemMonthArr , [
                        'kode' => $checkStockerDetailData ? $checkStockerDetailData->kode : "WIP-" . ($stockerDetailCount + $n),
                        'year_month' => $checkStockerDetailData ? $checkStockerDetailData->year_month : $now->format('Y-m'),
                        'year_month_number' => $checkStockerDetailData ? $checkStockerDetailData->year_month_number : ($stockerDetailMonthCount + $n)
                    ]);
                }

                $n++;
            }
        }

        if (count($storeDetailItemArr) > 0) {
            $storeDetailItem = StockerDetail::insert($storeDetailItemArr);
        }

        if (count($updateDetailItemIds) > 0) {
            $updateDetailItem = StockerDetail::whereIn("id", $updateDetailItemIds)->
                update([
                    "cancel" => "N"
                ]);
        }

        // generate pdf
        if ($type == "numbering") {
            $customPaper = array(0, 0, 56.70, 33.39);
            $pdf = PDF::loadView('stocker.stocker.pdf.print-numbering', ["ws" => $request["no_ws"], "color" => $request["color"], "no_cut" => $request["no_cut"], "dataNumbering" => $detailItemArr])->setPaper($customPaper);
        }

        // if ($type == "month_count") {
        //     $customPaper = array(0, 0, 35.35, 110.90);
        //     $pdf = PDF::loadView('stocker.stocker.pdf.print-numbering-yearmonth', ["ws" => $request["no_ws"], "color" => $request["color"], "no_cut" => $request["no_cut"], "dataNumbering" => $detailItemArr])->setPaper($customPaper);
        // }

        $fileName = str_replace("/", "-", ($request["no_ws"]. '-' . $request["color"] . '-' . $request["no_cut"] . '-Numbering.pdf'));

        return $pdf->download(str_replace("/", "_", $fileName));;
    }

    public function fullGenerateNumbering(Request $request) {
        ini_set('max_execution_time', 360000);

        $formCutInputs = FormCutInput::selectRaw("
                UPPER(TRIM(marker_input.color)) color,
                form_cut_input.id as id_form,
                form_cut_input.no_form as no_form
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
            whereRaw("part_form.id is not null")->
            where("part.id", $request->id)->
            groupBy("form_cut_input.id")->
            orderByRaw("UPPER(TRIM(marker_input.color)) asc")->
            orderBy("form_cut_input.no_cut", "asc")->
            get();

        $stockerDetail = StockerDetail::orderBy("id", "desc");
        $stockerDetailCount = $stockerDetail->first() ? str_replace("WIP-", "", $stockerDetail->first()->kode) + 1 : 1;
        $stockerDetailMonth = StockerDetail::select('year_month_number')->where('year_month', Carbon::now()->format('Y-m'))->orderBy('year_month_number', 'desc');
        $stockerDetailMonthCount = $stockerDetailMonth->first() ? $stockerDetailMonth->first()->year_month_number + 1 : 1;

        $n = 0;
        foreach ($formCutInputs as $formCut) {
            $dataSpreading = FormCutInput::selectRaw("
                    part_detail.id part_detail_id,
                    form_cut_input.id form_cut_id,
                    form_cut_input.no_meja,
                    form_cut_input.id_marker,
                    form_cut_input.no_form,
                    DATE(form_cut_input.waktu_selesai) tgl_form_cut,
                    marker_input.id marker_id,
                    marker_input.act_costing_ws ws,
                    marker_input.buyer,
                    marker_input.panel,
                    UPPER(TRIM(marker_input.color)) color,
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
                    GROUP_CONCAT(DISTINCT master_size_new.size ORDER BY master_size_new.urutan ASC SEPARATOR ', ') sizes,
                    GROUP_CONCAT(DISTINCT CONCAT(' ', master_size_new.size, '(', marker_input_detail.ratio * form_cut_input.total_lembar, ')') ORDER BY master_size_new.urutan ASC) marker_details,
                    GROUP_CONCAT(DISTINCT CONCAT(master_part.nama_part, ' - ', master_part.bag) SEPARATOR ', ') part
                ")->
                leftJoin("part_form", "part_form.form_id", "=", "form_cut_input.id")->
                leftJoin("part", "part.id", "=", "part_form.part_id")->
                leftJoin("part_detail", "part_detail.part_id", "=", "part.id")->
                leftJoin("master_part", "master_part.id", "=", "part_detail.master_part_id")->
                leftJoin("marker_input", "marker_input.kode", "=", "form_cut_input.id_marker")->
                leftJoin("marker_input_detail", "marker_input_detail.marker_id", "=", "marker_input.id")->
                leftJoin("master_size_new", "master_size_new.size", "=", "marker_input_detail.size")->
                leftJoin("users", "users.id", "=", "form_cut_input.no_meja")->
                where("form_cut_input.id", $formCut->id_form)->
                groupBy("form_cut_input.id")->
                first();

            $dataPartDetail = PartDetail::selectRaw("part_detail.id, master_part.nama_part, master_part.bag, COALESCE(master_secondary.tujuan, '-') tujuan, COALESCE(master_secondary.proses, '-') proses")->
                leftJoin("master_part", "master_part.id", "=", "part_detail.master_part_id")->
                leftJoin("part", "part.id", "part_detail.part_id")->
                leftJoin("part_form", "part_form.part_id", "part.id")->
                leftJoin("form_cut_input", "form_cut_input.id", "part_form.form_id")->
                leftJoin("master_secondary", "master_secondary.id", "=", "part_detail.master_secondary_id")->
                where("form_cut_input.id", $formCut->id_form)->
                groupBy("master_part.id")->
                get();

            $dataRatio = MarkerDetail::selectRaw("
                    marker_input_detail.id marker_detail_id,
                    marker_input_detail.so_det_id,
                    COALESCE(marker_input_detail.size, master_sb_ws.size) size,
                    COALESCE((CASE WHEN master_sb_ws.dest IS NOT NULL AND master_sb_ws.dest != '-' THEN CONCAT(COALESCE(marker_input_detail.size, master_sb_ws.size), ' - ', master_sb_ws.dest) ELSE COALESCE(marker_input_detail.size, master_sb_ws.size) END), marker_input_detail.size) size_dest,
                    marker_input_detail.ratio,
                    stocker_input.id stocker_id
                ")->
                leftJoin("master_sb_ws", "master_sb_ws.id_so_det", "=", "marker_input_detail.so_det_id")->
                leftJoin("marker_input", "marker_input_detail.marker_id", "=", "marker_input.id")->
                leftJoin("form_cut_input", "form_cut_input.id_marker", "=", "marker_input.kode")->
                leftJoin("part_form", "part_form.form_id", "=", "form_cut_input.id")->
                leftJoin("part", "part.id", "=", "part_form.part_id")->
                leftJoin("part_detail", "part_detail.part_id", "=", "part.id")->
                leftJoin("stocker_input", function ($join) {
                    $join->on("stocker_input.form_cut_id", "=", "form_cut_input.id");
                    $join->on("stocker_input.part_detail_id", "=", "part_detail.id");
                    $join->on("stocker_input.so_det_id", "=", "marker_input_detail.so_det_id");
                })->
                where("marker_input.id", $dataSpreading->marker_id)->
                where("marker_input_detail.ratio", ">", "0")->
                orderBy("marker_input_detail.id", "asc")->
                groupBy("marker_input_detail.id")->
                get();

            $dataStocker = MarkerDetail::selectRaw("
                    UPPER(TRIM(marker_input.color)) color,
                    marker_input_detail.so_det_id,
                    marker_input_detail.ratio,
                    part_detail.id part_detail_id,
                    form_cut_input.no_cut,
                    stocker_input.id stocker_id,
                    stocker_input.shade,
                    stocker_input.group_stocker,
                    stocker_input.qty_ply,
                    stocker_input.range_awal,
                    stocker_input.range_akhir
                ")->
                leftJoin("marker_input", "marker_input_detail.marker_id", "=", "marker_input.id")->
                leftJoin("form_cut_input", "form_cut_input.id_marker", "=", "marker_input.kode")->
                leftJoin("part_form", "part_form.form_id", "=", "form_cut_input.id")->
                leftJoin("part", "part.id", "=", "part_form.part_id")->
                leftJoin("part_detail", "part_detail.part_id", "=", "part.id")->
                leftJoin("stocker_input", function ($join) {
                    $join->on("stocker_input.form_cut_id", "=", "form_cut_input.id");
                    $join->on("stocker_input.part_detail_id", "=", "part_detail.id");
                    $join->on("stocker_input.so_det_id", "=", "marker_input_detail.so_det_id");
                })->
                where("marker_input.act_costing_ws", $dataSpreading->ws)->
                whereRaw("UPPER(TRIM(marker_input.color)) = '".strtoupper(trim($dataSpreading->color))."'")->
                where("marker_input.panel", $dataSpreading->panel)->
                where("form_cut_input.no_cut", "<=", $dataSpreading->no_cut)->
                groupByRaw("form_cut_input.no_cut, UPPER(TRIM(marker_input.color)), marker_input_detail.so_det_id, part_detail.id, stocker_input.ratio, stocker_input.range_awal, stocker_input.range_akhir")->
                orderBy("form_cut_input.no_cut", "desc")->
                orderBy("stocker_input.shade", "asc")->
                orderBy("stocker_input.size", "desc")->
                orderBy("stocker_input.ratio", "desc")->
                orderBy("stocker_input.group_stocker", "desc")->
                orderBy("stocker_input.part_detail_id", "desc")->
                get();

            $dataNumbering = MarkerDetail::selectRaw("
                    UPPER(TRIM(marker_input.color)) color,
                    marker_input_detail.so_det_id,
                    marker_input_detail.ratio,
                    form_cut_input.no_cut,
                    stocker_numbering.id numbering_id,
                    stocker_numbering.no_cut_size,
                    MAX(stocker_numbering.number) range_akhir
                ")->
                leftJoin("marker_input", "marker_input_detail.marker_id", "=", "marker_input.id")->leftJoin("form_cut_input", "form_cut_input.id_marker", "=", "marker_input.kode")->leftJoin("stocker_numbering", function ($join) {
                    $join->on("stocker_numbering.form_cut_id", "=", "form_cut_input.id");
                    $join->on("stocker_numbering.so_det_id", "=", "marker_input_detail.so_det_id");
                })->
                where("marker_input.act_costing_ws", $dataSpreading->ws)->
                whereRaw("UPPER(TRIM(marker_input.color)) = '".strtoupper(trim($dataSpreading->color))."'")->
                where("marker_input.panel", $dataSpreading->panel)->
                where("form_cut_input.no_cut", "<=", $dataSpreading->no_cut)->
                whereRaw("(stocker_numbering.cancel IS NULL OR stocker_numbering.cancel != 'Y')")->
                groupByRaw("form_cut_input.no_cut, UPPER(TRIM(marker_input.color)), marker_input_detail.so_det_id")->
                orderBy("form_cut_input.no_cut", "desc")->
                get();

            $storeDetailItemArr = [];
            foreach ($dataRatio as $ratio) {
                $qty = intval($ratio->ratio) * intval($dataSpreading->total_lembar);

                $numberingThis = $dataNumbering ? $dataNumbering->where("so_det_id", $ratio->so_det_id)->where("no_cut", $dataSpreading->no_cut)->where("color", $dataSpreading->color)->where("ratio", ">", "0")->first() : null;
                $numberingBefore = $dataNumbering ? $dataNumbering->where("so_det_id", $ratio->so_det_id)->where("no_cut", "<", $dataSpreading->no_cut)->where("color", $dataSpreading->color)->where("ratio", ">", "0")->sortByDesc('no_cut')->first() : null;

                if ($numberingThis->numbering_id == null) {
                    $rangeAwal = ($dataSpreading->no_cut > 1 ? ($numberingBefore ? ($numberingBefore->numbering_id != null ? $numberingBefore->range_akhir + 1 : "-") : 1) : 1);
                    $rangeAkhir = ($dataSpreading->no_cut > 1 ? ($numberingBefore ? ($numberingBefore->numbering_id != null ? $numberingBefore->range_akhir + $qty : "-") : $qty) : $qty);

                    $now = Carbon::now();
                    $noCutSize = $ratio->size . "" . sprintf('%02s', $dataSpreading->no_cut);

                    if (is_numeric($rangeAwal) && is_numeric($rangeAkhir))
                    for ($i = $rangeAwal; $i <= $rangeAkhir; $i++) {
                        array_push($storeDetailItemArr, [
                            'kode' => "WIP-" . ($stockerDetailCount + $n),
                            'form_cut_id' => $formCut->id_form,
                            'no_cut_size' => $noCutSize . sprintf('%04s', ($i)),
                            'so_det_id' => $ratio->so_det_id,
                            'act_costing_ws' => $dataSpreading->ws,
                            'color' => strtoupper(trim($dataSpreading->color)),
                            'size' => $ratio->size,
                            'panel' => $dataSpreading->panel,
                            'number' => $i,
                            'year_month' => $now->format('Y-m'),
                            'year_month_number' => ($stockerDetailMonthCount + $n),
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);

                        $n++;
                    }
                }
            }

            StockerDetail::insert($storeDetailItemArr);
        }

        return $storeDetailItemArr;
    }

    public function fixRedundantStocker(Request $request)
    {
        ini_set('max_execution_time', 360000);

        $stockerCount = Stocker::lastId()+1;

        $redundantStockers = DB::select("
            select
                id_qr_stocker,
                count(stocker_input.id)
            from
                stocker_input
            group by id_qr_stocker having count(stocker_input.id) > 1
        ");

        if ($redundantStockers) {
            $i = 0;
            foreach($redundantStockers as $redundantStocker) {
                $stockers = Stocker::where("id_qr_stocker", $redundantStocker->id_qr_stocker)->get();

                $j = 0;
                foreach ($stockers as $stocker) {
                    if ($j != 0) {
                        \Log::info($stockerCount + $i + $j +1);

                        $stocker->id_qr_stocker = "STK-".($stockerCount + $i + $j +1);

                        $stocker->save();
                    } else {
                        $stocker = $stocker->id_qr_stocker;
                    }

                    $j++;
                }

                $i += $j;
            }
        }

        return $redundantStocker;
    }

    public function fixRedundantNumbering()
    {
        ini_set('max_execution_time', 360000);

        $numberingCount = StockerDetail::select("kode")->orderBy("id", "desc")->first() ? str_replace("WIP-", "", StockerDetail::select("kode")->orderBy("id", "desc")->first()->kode) + 1 : 1;

        $redundantNumberings = DB::select("
            select
                kode,
                count(id)
            from
                stocker_numbering
            group by kode having count(id) > 1
        ");

        if ($redundantNumberings) {
            $i = 0;
            foreach($redundantNumberings as $redundantNumbering) {
                $numberings = StockerDetail::where("kode", $redundantNumbering->kode)->get();
                $j = 0;
                foreach ($numberings as $numbering) {
                    if ($j != 0) {
                        $numbering->kode = "WIP-".($numberingCount + $i + $j + 1);

                        $numbering->save();

                        \Log::info($numbering->kode.", "."WIP-".($numberingCount + $i + $j + 1).", ".$i.", ".$j);
                    } else {
                        // $numbering = $numbering->kode;

                        \Log::info($numbering->kode.", ".$i.", ".$j);
                    }

                    $j++;
                }

                $i += $j;
            }
        }
    }

    public function part(Request $request)
    {
        if ($request->ajax()) {
            $partQuery = Part::selectRaw("
                    part.id,
                    part.kode,
                    part.buyer,
                    part.act_costing_ws ws,
                    part.style,
                    UPPER(TRIM(part.color)) color,
                    part.panel,
                    COUNT(DISTINCT form_cut_input.id) total_form,
                    GROUP_CONCAT(DISTINCT CONCAT(master_part.nama_part, ' - ', master_part.bag) ORDER BY master_part.nama_part SEPARATOR ', ') part_details,
                    a.sisa
                ")->leftJoin("part_detail", "part_detail.part_id", "=", "part.id")
                ->leftJoin("master_part", "master_part.id", "part_detail.master_part_id")
                ->leftJoin("part_form", "part_form.part_id", "part.id")
                ->leftJoin("form_cut_input", "form_cut_input.id", "part_form.form_id")
                ->leftJoin(
                    DB::raw("
                        (
                            select
                                part_id,
                                count(id) total,
                                SUM(CASE WHEN cons IS NULL THEN 0 ELSE 1 END) terisi,
                                count(id) - SUM(CASE WHEN cons IS NULL THEN 0 ELSE 1 END) sisa
                            from
                                part_detail
                            group by part_id
                        ) a
                    "),
                    "part.id", "=", "a.part_id"
                )
                ->groupBy("part.id");

            return DataTables::eloquent($partQuery)->
                filterColumn('ws', function ($query, $keyword) {
                    $query->whereRaw("LOWER(act_costing_ws) LIKE LOWER('%" . $keyword . "%')");
                })->filterColumn('style', function ($query, $keyword) {
                    $query->whereRaw("LOWER(style) LIKE LOWER('%" . $keyword . "%')");
                })->filterColumn('color', function ($query, $keyword) {
                    $query->whereRaw("LOWER(TRIM(color)) LIKE LOWER('%" . strtolower(trim($keyword)) . "%')");
                })->filterColumn('panel', function ($query, $keyword) {
                    $query->whereRaw("LOWER(panel) LIKE LOWER('%" . $keyword . "%')");
                })->order(function ($query) {
                    $query->orderBy('part.kode', 'desc')->orderBy('part.updated_at', 'desc');
                })->toJson();
        }

        return view("marker.part.part", ["page" => "dashboard-stocker", "subPageGroup" => "proses-stocker", "subPage" => "part"]);
    }

    // Fixing Things...
    public function rearrangeGroup(Request $request) {
        $formCutDetails = FormCutInputDetail::where("form_cut_id", $request->form_cut_id)->where("no_form_cut_input", $request->no_form)->orderBy("created_at", "asc")->orderBy("updated_at", "asc")->get();

        $currentGroup = "";
        $groupNumber = 0;
        foreach ($formCutDetails as $formCutDetail) {
            if ($currentGroup != $formCutDetail->group_roll) {
                $currentGroup = $formCutDetail->group_roll;
                $groupNumber += 1;
            }

            $formCutDetail->group_stocker = $groupNumber;
            $formCutDetail->save();
        }

        return $formCutDetails;
    }

    // public function reorderStockerNumbering(Request $request) {
    //     ini_set('max_execution_time', 360000);

    //     $formCutInputs = FormCutInput::selectRaw("
    //             marker_input.color,
    //             form_cut_input.id as id_form,
    //             form_cut_input.no_cut,
    //             form_cut_input.no_form as no_form,
    //             marker_input.act_costing_ws,
    //             marker_input.color,
    //             marker_input.panel
    //         ")->
    //         leftJoin("part_form", "part_form.form_id", "=", "form_cut_input.id")->
    //         leftJoin("part", "part.id", "=", "part_form.part_id")->
    //         leftJoin("part_detail", "part_detail.part_id", "=", "part.id")->
    //         leftJoin("master_part", "master_part.id", "=", "part_detail.master_part_id")->
    //         leftJoin("marker_input", "marker_input.kode", "=", "form_cut_input.id_marker")->
    //         leftJoin("marker_input_detail", "marker_input_detail.marker_id", "=", "marker_input.id")->
    //         leftJoin("master_size_new", "master_size_new.size", "=", "marker_input_detail.size")->
    //         leftJoin("users", "users.id", "=", "form_cut_input.no_meja")->
    //         whereRaw("part_form.id is not null")->
    //         where("part.id", $request->id)->
    //         groupBy("form_cut_input.id")->
    //         orderBy("marker_input.color", "asc")->
    //         orderBy("form_cut_input.waktu_selesai", "asc")->
    //         orderBy("form_cut_input.no_cut", "asc")->
    //         get();

    //     // if ($formCutInputs->where("act_costing_ws", "FBL/0325/003")->count() > 0) {
    //     //     return null;
    //     // }

    //     $rangeAwal = 0;
    //     $sizeRangeAkhir = collect();

    //     $rangeAwalAdd = 0;
    //     $sizeRangeAkhirAdd = collect();

    //     $currentColor = "";
    //     $currentNumber = 0;

    //     // Loop over all forms
    //     foreach ($formCutInputs as $formCut) {
    //         $modifySizeQty = ModifySizeQty::where("form_cut_id", $formCut->id_form)->get();

    //         // Reset cumulative data on color switch
    //         if ($formCut->color != $currentColor) {
    //             $rangeAwal = 0;
    //             $sizeRangeAkhir = collect();

    //             $rangeAwalAdd = 0;
    //             $sizeRangeAkhirAdd = collect();

    //             $currentColor = $formCut->color;
    //             $currentNumber = 0;
    //         }

    //         // Adjust form data
    //         $currentNumber++;
    //         FormCutInput::where("id", $formCut->id_form)->update([
    //             "no_cut" => $currentNumber
    //         ]);

    //         // Adjust form cut detail data
    //         $formCutInputDetails = FormCutInputDetail::where("form_cut_id", $formCut->id_form)->where("no_form_cut_input", $formCut->no_form)->orderBy("created_at", "asc")->orderBy("updated_at", "asc")->get();

    //         $currentGroup = "";
    //         $currentGroupNumber = 0;
    //         foreach ($formCutInputDetails as $formCutInputDetail) {
    //             if ($currentGroup != $formCutInputDetail->group_roll) {
    //                 $currentGroup = $formCutInputDetail->group_roll;
    //                 $currentGroupNumber += 1;
    //             }

    //             $formCutInputDetail->group_stocker = $currentGroupNumber;
    //             $formCutInputDetail->save();
    //         }

    //         // Adjust stocker data
    //         $stockerForm = Stocker::where("form_cut_id", $formCut->id_form)->whereRaw("(`notes` IS NULL OR `notes` NOT LIKE '%ADDITIONAL%')")->orderBy("group_stocker", "desc")->orderBy("size", "asc")->orderBy("so_det_id", "asc")->orderBy("ratio", "asc")->orderBy("part_detail_id", "asc")->get();

    //         $currentStockerPart = $stockerForm->first() ? $stockerForm->first()->part_detail_id : "";
    //         $currentStockerSize = "";
    //         $currentStockerGroup = "initial";
    //         $currentStockerRatio = 0;

    //         foreach ($stockerForm as $key => $stocker) {
    //             $lembarGelaran = 1;
    //             if ($stocker->group_stocker) {
    //                 $lembarGelaran = FormCutInputDetail::where("form_cut_id", $formCut->id_form)->where("no_form_cut_input", $formCut->no_form)->where('group_stocker', $stocker->group_stocker)->sum('lembar_gelaran');
    //             } else {
    //                 $lembarGelaran = FormCutInputDetail::where("form_cut_id", $formCut->id_form)->where("no_form_cut_input", $formCut->no_form)->where('group_roll', $stocker->shade)->sum('lembar_gelaran');
    //             }

    //             if ($currentStockerPart == $stocker->part_detail_id) {
    //                 if ($stockerForm->min("group_stocker") == $stocker->group_stocker && $stockerForm->filter(function ($item) use ($stocker) { return $item->size == $stocker->size; })->max("ratio") == $stocker->ratio) {
    //                     $modifyThis = $modifySizeQty->where("so_det_id", $stocker->so_det_id)->first();

    //                     if ($modifyThis) {
    //                         $lembarGelaran = ($stocker->qty_ply < 1 ? 0 : $lembarGelaran) + $modifyThis->difference_qty;
    //                     }
    //                 }

    //                 if (isset($sizeRangeAkhir[$stocker->so_det_id]) && ($currentStockerSize != $stocker->so_det_id || $currentStockerGroup != $stocker->group_stocker || $currentStockerRatio != $stocker->ratio)) {
    //                     $rangeAwal = $sizeRangeAkhir[$stocker->so_det_id] + 1;
    //                     $sizeRangeAkhir[$stocker->so_det_id] = ($sizeRangeAkhir[$stocker->so_det_id] + $lembarGelaran);

    //                     $currentStockerSize = $stocker->so_det_id;
    //                     $currentStockerGroup = $stocker->group_stocker;
    //                     $currentStockerRatio = $stocker->ratio;
    //                 } else if (!isset($sizeRangeAkhir[$stocker->so_det_id])) {
    //                     $rangeAwal =  1;
    //                     $sizeRangeAkhir->put($stocker->so_det_id, $lembarGelaran);
    //                 }
    //             }

    //             $stocker->so_det_id && (($sizeRangeAkhir[$stocker->so_det_id] - ($rangeAwal-1)) != $stocker->qty || $stocker->qty_ply < 1) ? ($stocker->qty_ply_mod = ($sizeRangeAkhir[$stocker->so_det_id] - ($rangeAwal-1))) : $stocker->qty_ply_mod = 0;
    //             $stocker->range_awal = $rangeAwal;
    //             $stocker->range_akhir = $stocker->so_det_id ? $sizeRangeAkhir[$stocker->so_det_id] : 0;
    //             $stocker->save();

    //             if ($stocker->qty_ply < 1 && $stocker->qty_ply_mod < 1) {
    //                 $stocker->cancel = "y";
    //                 $stocker->save();
    //             }
    //         }

    //         // Adjust numbering data
    //         $numbers = StockerDetail::selectRaw("
    //                 form_cut_id,
    //                 act_costing_ws,
    //                 color,
    //                 panel,
    //                 so_det_id,
    //                 size,
    //                 no_cut_size,
    //                 MAX(number) number
    //             ")->
    //             where("form_cut_id", $formCut->id_form)->
    //             whereRaw("(cancel is null OR cancel = 'N')")->
    //             groupBy("form_cut_id", "size")->
    //             get();

    //         // Stocker Additional
    //         $stockerFormAdd = Stocker::where("form_cut_id", $formCut->id_form)->where("notes", "ADDITIONAL")->orderBy("group_stocker", "desc")->orderBy("size", "asc")->orderBy("so_det_id", "asc")->orderBy("ratio", "asc")->orderBy("part_detail_id", "asc")->get();

    //         $currentStockerPartAdd = $stockerFormAdd->first() ? $stockerFormAdd->first()->part_detail_id : "";
    //         $currentStockerSizeAdd = "";
    //         $currentStockerGroupAdd = "initial";
    //         $currentStockerRatioAdd = 0;

    //         foreach ($stockerFormAdd as $key => $stocker) {
    //             $lembarGelaran = 1;
    //             if ($stocker->group_stocker) {
    //                 $lembarGelaran = FormCutInputDetail::where("form_cut_id", $formCut->id_form)->where("no_form_cut_input", $formCut->no_form)->where('group_stocker', $stocker->group_stocker)->sum('lembar_gelaran');
    //             } else {
    //                 $lembarGelaran = FormCutInputDetail::where("form_cut_id", $formCut->id_form)->where("no_form_cut_input", $formCut->no_form)->where('group_roll', $stocker->shade)->sum('lembar_gelaran');
    //             }

    //             if ($currentStockerPartAdd == $stocker->part_detail_id) {
    //                 if ($stockerForm->min("group_stocker") == $stocker->group_stocker && $stockerForm->filter(function ($item) use ($stocker) { return $item->size == $stocker->size; })->max("ratio") == $stocker->ratio) {
    //                     $modifyThis = $modifySizeQty->where("so_det_id", $stocker->so_det_id)->first();

    //                     if ($modifyThis) {
    //                         $lembarGelaran = ($stocker->qty_ply < 1 ? 0 : $lembarGelaran) + $modifyThis->difference_qty;
    //                     }
    //                 }

    //                 if (isset($sizeRangeAkhirAdd[$stocker->so_det_id]) && ($currentStockerSizeAdd != $stocker->so_det_id || $currentStockerGroupAdd != $stocker->group_stocker || $currentStockerRatioAdd != $stocker->ratio)) {
    //                     $rangeAwalAdd = $sizeRangeAkhirAdd[$stocker->so_det_id] + 1;
    //                     $sizeRangeAkhirAdd[$stocker->so_det_id] = ($sizeRangeAkhirAdd[$stocker->so_det_id] + $lembarGelaran);

    //                     $currentStockerSizeAdd = $stocker->so_det_id;
    //                     $currentStockerGroupAdd = $stocker->group_stocker;
    //                     $currentStockerRatioAdd = $stocker->ratio;
    //                 } else if (!isset($sizeRangeAkhirAdd[$stocker->so_det_id])) {
    //                     $rangeAwalAdd =  1;
    //                     $sizeRangeAkhirAdd->put($stocker->so_det_id, $lembarGelaran);
    //                 }
    //             }

    //             $stocker->so_det_id && (($sizeRangeAkhirAdd[$stocker->so_det_id] - ($rangeAwalAdd-1)) != $stocker->qty || $stocker->qty_ply < 1) ? ($stocker->qty_ply_mod = ($sizeRangeAkhirAdd[$stocker->so_det_id] - ($rangeAwalAdd-1))) : $stocker->qty_ply_mod = 0;
    //             $stocker->range_awal = $rangeAwalAdd;
    //             $stocker->range_akhir = $stocker->so_det_id ? $sizeRangeAkhirAdd[$stocker->so_det_id] : 0;
    //             $stocker->save();

    //             if ($stocker->qty_ply < 1 && $stocker->qty_ply_mod < 1) {
    //                 $stocker->cancel = "y";
    //                 $stocker->save();
    //             }
    //         }

    //         // Numbering Data
    //         foreach ($numbers as $number) {
    //             if (isset($sizeRangeAkhir[$number->so_det_id])) {
    //                 if ($number->number > $sizeRangeAkhir[$number->so_det_id]) {
    //                     StockerDetail::where("form_cut_id", $number->form_cut_id)->
    //                         where("so_det_id", $number->so_det_id)->
    //                         where("number", ">", $sizeRangeAkhir[$number->so_det_id])->
    //                         update([
    //                             "cancel" => "Y"
    //                         ]);
    //                 } else {
    //                     StockerDetail::where("form_cut_id", $number->form_cut_id)->
    //                         where("so_det_id", $number->so_det_id)->
    //                         where("number", "<=", $sizeRangeAkhir[$number->so_det_id])->
    //                         where("cancel", "Y")->
    //                         update([
    //                             "cancel" => "N"
    //                         ]);
    //                 }

    //                 if ($number->number < $sizeRangeAkhir[$number->so_det_id]) {
    //                     $stockerDetailCount = StockerDetail::select("kode")->orderBy("id", "desc")->first() ? str_replace("WIP-", "", StockerDetail::select("kode")->orderBy("id", "desc")->first()->kode) + 1 : 1;
    //                     $noCutSize = substr($number->no_cut_size, 0, strlen($number->size)+2);

    //                     $no = 0;
    //                     for ($i = $number->number; $i < $sizeRangeAkhir[$number->so_det_id]; $i++) {
    //                         StockerDetail::create([
    //                             "kode" => "WIP-".($stockerDetailCount+$no),
    //                             "form_cut_id" => $number->form_cut_id,
    //                             "act_costing_ws" => $number->act_costing_ws,
    //                             "color" => $number->color,
    //                             "panel" => $number->panel,
    //                             "so_det_id" => $number->so_det_id,
    //                             "size" => $number->size,
    //                             "no_cut_size" => $noCutSize. sprintf('%04s', ($i+1)),
    //                             "number" => $i+1
    //                         ]);

    //                         $no++;
    //                     }
    //                 }
    //             }
    //         }
    //     }

    //     return $sizeRangeAkhir;
    // }

    public function reorderStockerNumbering(Request $request, StockerService $stockerService)
    {
        ini_set('max_execution_time', 360000);

        return $stockerService->reorderStockerNumbering($request->id);

        // $formCutInputs = collect(DB::select("
        //     SELECT
        //         marker_input.color,
        //         form_cut_input.id AS id_form,
        //         form_cut_input.no_cut,
        //         form_cut_input.no_form AS no_form,
        //         form_cut_input.waktu_selesai,
        //         'GENERAL' AS type
        //     FROM
        //         `form_cut_input`
        //         LEFT JOIN `part_form` ON `part_form`.`form_id` = `form_cut_input`.`id`
        //         LEFT JOIN `part` ON `part`.`id` = `part_form`.`part_id`
        //         LEFT JOIN `part_detail` ON `part_detail`.`part_id` = `part`.`id`
        //         LEFT JOIN `master_part` ON `master_part`.`id` = `part_detail`.`master_part_id`
        //         LEFT JOIN `marker_input` ON `marker_input`.`kode` = `form_cut_input`.`id_marker`
        //         LEFT JOIN `marker_input_detail` ON `marker_input_detail`.`marker_id` = `marker_input`.`id`
        //         LEFT JOIN `master_size_new` ON `master_size_new`.`size` = `marker_input_detail`.`size`
        //         LEFT JOIN `users` ON `users`.`id` = `form_cut_input`.`no_meja`
        //     WHERE
        //         part_form.id IS NOT NULL
        //         AND `part`.`id` = ".$request->id."
        //         AND form_cut_input.tgl_form_cut >= DATE ( NOW()- INTERVAL 2 YEAR )
        //     GROUP BY
        //         `form_cut_input`.`id`

        //     UNION

        //     SELECT
        //         form_cut_piece.color,
        //         form_cut_piece.id AS id_form,
        //         form_cut_piece.no_cut,
        //         form_cut_piece.no_form AS no_form,
        //         form_cut_piece.updated_at as waktu_selesai,
        //         'PIECE' AS type
        //     FROM
        //         `form_cut_piece`
        //         LEFT JOIN `part_form` ON `part_form`.`form_pcs_id` = `form_cut_piece`.`id`
        //         LEFT JOIN `part` ON `part`.`id` = `part_form`.`part_id`
        //         LEFT JOIN `part_detail` ON `part_detail`.`part_id` = `part`.`id`
        //         LEFT JOIN `master_part` ON `master_part`.`id` = `part_detail`.`master_part_id`
        //         LEFT JOIN `form_cut_piece_detail` ON `form_cut_piece_detail`.`form_id` = `form_cut_piece`.`id`
        //         LEFT JOIN `form_cut_piece_detail_size` ON `form_cut_piece_detail_size`.`form_detail_id` = `form_cut_piece_detail`.`id`
        //         LEFT JOIN `master_size_new` ON `master_size_new`.`size` = `form_cut_piece_detail_size`.`size`
        //     WHERE
        //         part_form.id IS NOT NULL
        //         AND `part`.`id` = ".$request->id."
        //         AND form_cut_piece.tanggal >= DATE ( NOW()- INTERVAL 2 YEAR )
        //     GROUP BY
        //         `form_cut_piece`.`id`
        //     ORDER BY
        //         `type` ASC,
        //         `color` ASC,
        //         `waktu_selesai` ASC,
        //         CAST(`no_cut` AS UNSIGNED) ASC
        // "));

        // $rangeAwal = 0;
        // $sizeRangeAkhir = collect();

        // $rangeAwalAdd = 0;
        // $sizeRangeAkhirAdd = collect();

        // $currentColor = "";
        // $currentNumber = 0;

        // // Loop over all forms
        // foreach ($formCutInputs as $formCut) {
        //     // Reset cumulative data on color switch
        //     if ($formCut->color != $currentColor) {
        //         $rangeAwal = 0;
        //         $sizeRangeAkhir = collect();

        //         $rangeAwalAdd = 0;
        //         $sizeRangeAkhirAdd = collect();

        //         $currentColor = $formCut->color;
        //         $currentNumber = 0;
        //     }

        //     // Type Checking
        //     if ($formCut->type == "PIECE") {
        //         // Adjust form data
        //         $currentNumber++;
        //         DB::table("form_cut_piece")->where("id", $formCut->id_form)->update([
        //             "no_cut" => $currentNumber
        //         ]);

        //         $stockerForm = Stocker::where("form_piece_id", $formCut->id_form)->orderBy("group_stocker", "desc")->orderBy("size", "asc")->orderBy("so_det_id", "asc")->orderBy("ratio", "asc")->orderBy("part_detail_id", "asc")->get();

        //         $currentStockerPart = $stockerForm->first() ? $stockerForm->first()->part_detail_id : "";
        //         $currentStockerSize = "";
        //         $currentStockerGroup = "initial";

        //         foreach ($stockerForm as $key => $stocker) {

        //             $separate = StockerSeparateDetail::selectRaw("stocker_separate_detail.*")->leftJoin("stocker_separate", "stocker_separate.id", "=", "stocker_separate_detail.separate_id")->where("form_piece_id", $formCut->id_form)->where("so_det_id", $stocker->so_det_id)->where("group_stocker", $stocker->group_stocker)->where("group_roll", $stocker->shade)->where("urutan", $stocker->ratio)->first();

        //             // Qty Ply
        //             if ($stocker->group_stocker) {
        //                 $lembarGelaran = FormCutPieceDetailSize::selectRaw("form_cut_piece_detail_size.*")->leftJoin("form_cut_piece_detail", "form_cut_piece_detail.id", "=", "form_cut_piece_detail_size.form_detail_id")->where("form_id", $formCut->id_form)->where("so_det_id", $stocker->so_det_id)->where("group_stocker", $stocker->group_stocker)->sum("form_cut_piece_detail_size.qty");
        //             } else {
        //                 $lembarGelaran = FormCutPieceDetailSize::selectRaw("form_cut_piece_detail_size.*")->leftJoin("form_cut_piece_detail", "form_cut_piece_detail.id", "=", "form_cut_piece_detail_size.form_detail_id")->where("form_id", $formCut->id_form)->where("so_det_id", $stocker->so_det_id)->where("group_roll", $stocker->shade)->sum("form_cut_piece_detail_size.qty");
        //             }

        //             if ($separate) {
        //                 $lembarGelaran = $separate->qty;
        //             }

        //             if ($currentStockerPart == $stocker->part_detail_id) {
        //                 if (isset($sizeRangeAkhir[$stocker->so_det_id]) && ($currentStockerSize != $stocker->so_det_id || $currentStockerGroup != ($stocker->group_stocker ?: $stocker->shade))) {
        //                     $rangeAwal = $sizeRangeAkhir[$stocker->so_det_id] + 1;
        //                     $sizeRangeAkhir[$stocker->so_det_id] = ($sizeRangeAkhir[$stocker->so_det_id] + $lembarGelaran);

        //                     $currentStockerSize = $stocker->so_det_id;
        //                     $currentStockerGroup = ($stocker->group_stocker ?: $stocker->shade);
        //                 } else if (!isset($sizeRangeAkhir[$stocker->so_det_id])) {
        //                     $rangeAwal =  1;
        //                     $sizeRangeAkhir->put($stocker->so_det_id, $lembarGelaran);
        //                 }
        //             }

        //             $stocker->so_det_id && (($sizeRangeAkhir[$stocker->so_det_id] - ($rangeAwal-1)) != $stocker->qty || $stocker->qty_ply < 1) ? ($stocker->qty_ply_mod = ($sizeRangeAkhir[$stocker->so_det_id] - ($rangeAwal-1))) : $stocker->qty_ply_mod = 0;
        //             $stocker->range_awal = $rangeAwal;
        //             $stocker->range_akhir = $stocker->so_det_id ? $sizeRangeAkhir[$stocker->so_det_id] : 0;
        //             $stocker->save();

        //             if ($stocker->qty_ply < 1 && $stocker->qty_ply_mod < 1) {
        //                 $stocker->cancel = "y";
        //                 $stocker->save();
        //             }
        //         }
        //     } else {
        //         $modifySizeQty = ModifySizeQty::selectRaw("modify_size_qty.*, master_sb_ws.size, master_sb_ws.dest ")->leftJoin("master_sb_ws","master_sb_ws.id_so_det", "=", "modify_size_qty.so_det_id")->where("form_cut_id", $formCut->id_form)->get();

        //         // Adjust form data
        //         $currentNumber++;
        //         FormCutInput::where("id", $formCut->id_form)->update([
        //             "no_cut" => $currentNumber
        //         ]);

        //         // Adjust form cut detail data
        //         $formCutInputDetails = FormCutInputDetail::where("form_cut_id", $formCut->id_form)->where("no_form_cut_input", $formCut->no_form)->orderBy("created_at", "asc")->orderBy("updated_at", "asc")->get();

        //         $currentGroup = "";
        //         $currentGroupNumber = 0;
        //         foreach ($formCutInputDetails as $formCutInputDetail) {
        //             if ($currentGroup != $formCutInputDetail->group_roll) {
        //                 $currentGroup = $formCutInputDetail->group_roll;
        //                 $currentGroupNumber += 1;
        //             }

        //             $formCutInputDetail->group_stocker = $currentGroupNumber;
        //             $formCutInputDetail->save();
        //         }

        //         // Adjust stocker data
        //         $stockerForm = Stocker::where("form_cut_id", $formCut->id_form)->whereRaw("(`notes` IS NULL OR `notes` NOT LIKE '%ADDITIONAL%')")->orderBy("group_stocker", "desc")->orderBy("size", "asc")->orderBy("so_det_id", "asc")->orderBy("ratio", "asc")->orderBy("part_detail_id", "asc")->get();

        //         $currentStockerPart = $stockerForm->first() ? $stockerForm->first()->part_detail_id : "";
        //         $currentStockerSize = "";
        //         $currentStockerGroup = "initial";
        //         $currentStockerRatio = 0;

        //         $currentModifySizeQty = $modifySizeQty->filter(function ($item) {
        //             return !is_null($item->group_stocker);
        //         })->count();

        //         foreach ($stockerForm as $key => $stocker) {
        //             $lembarGelaran = 1;
        //             if ($stocker->group_stocker) {
        //                 $lembarGelaran = FormCutInputDetail::where("form_cut_id", $formCut->id_form)->where("no_form_cut_input", $formCut->no_form)->where('group_stocker', $stocker->group_stocker)->sum('lembar_gelaran');
        //             } else {
        //                 $lembarGelaran = FormCutInputDetail::where("form_cut_id", $formCut->id_form)->where("no_form_cut_input", $formCut->no_form)->where('group_roll', $stocker->shade)->sum('lembar_gelaran');
        //             }

        //             if ($currentStockerPart == $stocker->part_detail_id) {
        //                 if ($stockerForm->filter(function ($item) use ($stocker) { return $item->size == $stocker->size; })->max("ratio") == $stocker->ratio) {

        //                     $modifyThis = null;
        //                     if ($currentModifySizeQty > 0) {
        //                         $modifyThis = $modifySizeQty->where("group_stocker", $stocker->group_stocker)->where("so_det_id", $stocker->so_det_id)->first();
        //                     } else {
        //                         if ($stockerForm->min("group_stocker") == $stocker->group) {
        //                             $modifyThis = $modifySizeQty->where("so_det_id", $stocker->so_det_id)->first();
        //                         }
        //                     }

        //                     if ($modifyThis) {
        //                         $lembarGelaran = ($stocker->qty_ply < 1 ? 0 : $lembarGelaran) + $modifyThis->difference_qty;
        //                     }
        //                 }

        //                 $separate = StockerSeparateDetail::selectRaw("stocker_separate_detail.*")->leftJoin("stocker_separate", "stocker_separate.id", "=", "stocker_separate_detail.separate_id")->where("form_cut_id", $formCut->id_form)->where("so_det_id", $stocker->so_det_id)->where("group_stocker", $stocker->group_stocker)->where("group_roll", $stocker->shade)->where("urutan", $stocker->ratio)->first();

        //                 if ($separate) {
        //                     $lembarGelaran = $separate->qty;
        //                 }

        //                 if (isset($sizeRangeAkhir[$stocker->so_det_id]) && ($currentStockerSize != $stocker->so_det_id || $currentStockerGroup != $stocker->group_stocker || $currentStockerRatio != $stocker->ratio)) {
        //                     $rangeAwal = $sizeRangeAkhir[$stocker->so_det_id] + 1;
        //                     $sizeRangeAkhir[$stocker->so_det_id] = ($sizeRangeAkhir[$stocker->so_det_id] + $lembarGelaran);

        //                     $currentStockerSize = $stocker->so_det_id;
        //                     $currentStockerGroup = $stocker->group_stocker;
        //                     $currentStockerRatio = $stocker->ratio;
        //                 } else if (!isset($sizeRangeAkhir[$stocker->so_det_id])) {
        //                     $rangeAwal =  1;
        //                     $sizeRangeAkhir->put($stocker->so_det_id, $lembarGelaran);
        //                 }
        //             }

        //             $stocker->so_det_id && (($sizeRangeAkhir[$stocker->so_det_id] - ($rangeAwal-1)) != $stocker->qty || $stocker->qty_ply < 1) ? ($stocker->qty_ply_mod = ($sizeRangeAkhir[$stocker->so_det_id] - ($rangeAwal-1))) : $stocker->qty_ply_mod = 0;
        //             $stocker->range_awal = $rangeAwal;
        //             $stocker->range_akhir = $stocker->so_det_id ? $sizeRangeAkhir[$stocker->so_det_id] : 0;
        //             $stocker->save();

        //             if ($stocker->qty_ply < 1 && $stocker->qty_ply_mod < 1) {
        //                 $stocker->cancel = "y";
        //                 $stocker->save();
        //             }
        //         }

        //         // Stocker Additional
        //         $stockerFormAdd = Stocker::selectRaw("stocker_input.*, master_sb_ws.dest")->leftJoin("master_sb_ws", "master_sb_ws.id_so_det", "=", "stocker_input.so_det_id")->where("form_cut_id", $formCut->id_form)->where("notes", "ADDITIONAL")->orderBy("group_stocker", "desc")->orderBy("size", "asc")->orderBy("so_det_id", "asc")->orderBy("ratio", "asc")->orderBy("part_detail_id", "asc")->get();

        //         $currentStockerPartAdd = $stockerFormAdd->first() ? $stockerFormAdd->first()->part_detail_id : "";
        //         $currentStockerSizeAdd = "";
        //         $currentStockerGroupAdd = "initial";
        //         $currentStockerRatioAdd = 0;

        //         $currentModifySizeQty = $modifySizeQty->filter(function ($item) {
        //             return !is_null($item->group_stocker);
        //         })->count();

        //         foreach ($stockerFormAdd as $key => $stocker) {
        //             $lembarGelaran = 1;
        //             if ($stocker->group_stocker) {
        //                 $lembarGelaran = FormCutInputDetail::where("form_cut_id", $formCut->id_form)->where("no_form_cut_input", $formCut->no_form)->where('group_stocker', $stocker->group_stocker)->sum('lembar_gelaran');
        //             } else {
        //                 $lembarGelaran = FormCutInputDetail::where("form_cut_id", $formCut->id_form)->where("no_form_cut_input", $formCut->no_form)->where('group_roll', $stocker->shade)->sum('lembar_gelaran');
        //             }

        //             if ($currentStockerPartAdd == $stocker->part_detail_id) {
        //                 if ($stockerForm->filter(function ($item) use ($stocker) { return $item->size == $stocker->size; })->max("ratio") == $stocker->ratio) {
        //                     $modifyThis = null;
        //                     if ($currentModifySizeQty > 0) {
        //                         $modifyThis = $modifySizeQty->where("group_stocker", $stocker->group_stocker)->where("size", $stocker->size)->where("dest", $stocker->dest)->first();
        //                     } else {
        //                         if ($stockerForm->min("group_stocker") == $stocker->group) {
        //                             $modifyThis = $modifySizeQty->where("size", $stocker->size)->where("dest", $stocker->dest)->first();
        //                         }
        //                     }

        //                     if ($modifyThis) {
        //                         $lembarGelaran = ($stocker->qty_ply < 1 ? 0 : $lembarGelaran) + $modifyThis->difference_qty;
        //                     }
        //                 }

        //                 if (isset($sizeRangeAkhirAdd[$stocker->so_det_id]) && ($currentStockerSizeAdd != $stocker->so_det_id || $currentStockerGroupAdd != $stocker->group_stocker || $currentStockerRatioAdd != $stocker->ratio)) {
        //                     $rangeAwalAdd = $sizeRangeAkhirAdd[$stocker->so_det_id] + 1;
        //                     $sizeRangeAkhirAdd[$stocker->so_det_id] = ($sizeRangeAkhirAdd[$stocker->so_det_id] + $lembarGelaran);

        //                     $currentStockerSizeAdd = $stocker->so_det_id;
        //                     $currentStockerGroupAdd = $stocker->group_stocker;
        //                     $currentStockerRatioAdd = $stocker->ratio;
        //                 } else if (!isset($sizeRangeAkhirAdd[$stocker->so_det_id])) {
        //                     $rangeAwalAdd =  1;
        //                     $sizeRangeAkhirAdd->put($stocker->so_det_id, $lembarGelaran);
        //                 }
        //             }

        //             $stocker->so_det_id && (($sizeRangeAkhirAdd[$stocker->so_det_id] - ($rangeAwalAdd-1)) != $stocker->qty || $stocker->qty_ply < 1) ? ($stocker->qty_ply_mod = ($sizeRangeAkhirAdd[$stocker->so_det_id] - ($rangeAwalAdd-1))) : $stocker->qty_ply_mod = 0;
        //             $stocker->range_awal = $rangeAwalAdd;
        //             $stocker->range_akhir = $stocker->so_det_id ? $sizeRangeAkhirAdd[$stocker->so_det_id] : 0;
        //             $stocker->save();

        //             if ($stocker->qty_ply < 1 && $stocker->qty_ply_mod < 1) {
        //                 $stocker->cancel = "y";
        //                 $stocker->save();
        //             }
        //         }

        //         // Adjust numbering data
        //         $numbers = StockerDetail::selectRaw("
        //                 form_cut_id,
        //                 act_costing_ws,
        //                 color,
        //                 panel,
        //                 so_det_id,
        //                 size,
        //                 no_cut_size,
        //                 MAX(number) number
        //             ")->
        //             where("form_cut_id", $formCut->id_form)->
        //             whereRaw("(cancel is null OR cancel = 'N')")->
        //             groupBy("form_cut_id", "size")->
        //             get();

        //         // Numbering Data
        //         foreach ($numbers as $number) {
        //             if (isset($sizeRangeAkhir[$number->so_det_id])) {
        //                 if ($number->number > $sizeRangeAkhir[$number->so_det_id]) {
        //                     StockerDetail::where("form_cut_id", $number->form_cut_id)->
        //                         where("so_det_id", $number->so_det_id)->
        //                         where("number", ">", $sizeRangeAkhir[$number->so_det_id])->
        //                         update([
        //                             "cancel" => "Y"
        //                         ]);
        //                 } else {
        //                     StockerDetail::where("form_cut_id", $number->form_cut_id)->
        //                         where("so_det_id", $number->so_det_id)->
        //                         where("number", "<=", $sizeRangeAkhir[$number->so_det_id])->
        //                         where("cancel", "Y")->
        //                         update([
        //                             "cancel" => "N"
        //                         ]);
        //                 }

        //                 if ($number->number < $sizeRangeAkhir[$number->so_det_id]) {
        //                     $stockerDetailCount = StockerDetail::select("kode")->orderBy("id", "desc")->first() ? str_replace("WIP-", "", StockerDetail::select("kode")->orderBy("id", "desc")->first()->kode) + 1 : 1;
        //                     $noCutSize = substr($number->no_cut_size, 0, strlen($number->size)+2);

        //                     $no = 0;
        //                     for ($i = $number->number; $i < $sizeRangeAkhir[$number->so_det_id]; $i++) {
        //                         StockerDetail::create([
        //                             "kode" => "WIP-".($stockerDetailCount+$no),
        //                             "form_cut_id" => $number->form_cut_id,
        //                             "act_costing_ws" => $number->act_costing_ws,
        //                             "color" => $number->color,
        //                             "panel" => $number->panel,
        //                             "so_det_id" => $number->so_det_id,
        //                             "size" => $number->size,
        //                             "no_cut_size" => $noCutSize. sprintf('%04s', ($i+1)),
        //                             "number" => $i+1
        //                         ]);

        //                         $no++;
        //                     }
        //                 }
        //             }
        //         }
        //     }
        // }

        // return $sizeRangeAkhir;
    }

    public function countStockerUpdate(Request $request)
    {
        // Take Part Form
        $currentPartForm = PartForm::where("form_cut_id", $request->form_cut_id)->first();

        if (!$currentPartForm) {
            return response()->json([
                'message' => 'Part form not found for the given form_cut_id.'
            ], 404);
        }

        $currentPartId = $currentPartForm->part_id;

        // Retrieve all related form IDs
        $partFormIds = PartForm::where("part_id", $currentPartId)->pluck("form_id");

        // Fetch stocker groups with strict-mode compatibility
        $stockerGroups = Stocker::whereIn("form_cut_id", $partFormIds)
            ->select(
                "so_det_id",
                "color",
                "panel",
                "part_detail_id",
                \DB::raw("MIN(id) as id") // Required to sort safely under SQL strict mode
            )
            ->groupBy("so_det_id", "color", "panel", "part_detail_id")
            ->orderBy("id", "asc")
            ->get();

        $updatedStocker = [];
        foreach ($stockerGroups as $stockerGroup) {
            $i = 0;
            $rangeAkhir = 0;
            $formBefore = null;

            $stockers = Stocker::where("so_det_id", $stockerGroup->so_det_id)->where("color", $stockerGroup->color)->where("panel", $stockerGroup->panel)->where("part_detail_id", $stockerGroup->part_detail_id)->orderBy("id", "asc")->orderBy("form_cut_id", "asc")->get();

            foreach ($stockers as $stocker) {
                $i++;

                if ($stocker->form_cut_input == $formBefore) {
                    $rangeAkhir = 0;
                }

                $rangeAwal = $rangeAkhir + 1;
                $rangeAkhir = $rangeAkhir + ($stocker->qty_ply);

                $updateStockerCount = Stocker::where("id", $stocker->id)->update([
                    "range_awal" => $rangeAwal,
                    "range_akhir" => $rangeAkhir
                ]);

                if ($updateStockerCount) {
                    array_push($updatedStocker, ["stocker" => $stocker->id_qr_stocker]);

                    $formBefore = $stocker->form_cut_id;
                }
            }
        }

        return $stocker;
    }

    public function modifySizeQty(Request $request, StockerService $stockerService) {
        ini_set('max_execution_time', 360000);

        // Check Closing
        $dataCheckClosing = DB::table("form_cut_input")->where("id", $request->form_cut_id)->where("no_form", $request->no_form)->first();
        if (!$dataCheckClosing) {
            $dataCheckClosing = DB::table("form_cut_piece")->where("id", $request->form_cut_id)
                ->where("no_form", $request->no_form)
                ->first();
        }

        if (checkClosingDate($dataCheckClosing->waktu_selesai)) {
            return array(
                "status" => 400,
                "message" => "Data tidak dapat disimpan karena periode sudah ditutup.",
                "additional" => "Closing"
            );
        }

        $formCutId = $request->form_cut_id;
        $noForm = $request->no_form;

        $dcInCount = DCIn::leftJoin("stocker_input", "dc_in_input.id_qr_stocker", "=", "stocker_input.id_qr_stocker")->
            where("stocker_input.form_cut_id", $formCutId)->
            count();

        // if ($dcInCount > 1) {
        //     return array(
        //         'status' => 400,
        //         'message' => 'Stocker Form ini sudah di scan di DC',
        //         'redirect' => '',
        //         'table' => '',
        //         'additional' => [],
        //     );
        // }

        $formData = FormCutInput::selectRaw("
                form_cut_input.id form_id,
                form_cut_input.no_form,
                form_cut_input.no_cut,
                part_form.part_id part_id
            ")->
            leftJoin("part_form", "part_form.form_id", "=", "form_cut_input.id")->
            where("form_cut_input.id", $formCutId)->
            where("form_cut_input.no_form", $noForm)->
            first();

        $message = "";
        $index = array_keys($request->mod_so_det_id);

        foreach ($index as $i) {
            $soDetId = $request->mod_so_det_id[$i];
            $ratio = $request->mod_ratio[$i];
            $size = $request->mod_size[$i];
            $originalQty = $request->mod_original_qty[$i];
            $modifiedQty = $request->mod_qty_cut[$i];
            $differenceQty = $request->mod_difference_qty[$i];
            $note = $request->mod_note[$i];
            $groupStocker = $request->mod_group_stocker[$i];

            // $dcInCount = DCIn::leftJoin("stocker_input", "dc_in_input.id_qr_stocker", "=", "stocker_input.id_qr_stocker")->
            //     where("stocker_input.form_cut_id", $formCutId)->
            //     where("stocker_input.so_det_id", $soDetId)->
            //     where("stocker_input.ratio", $ratio)->
            //     count();

            // if ($dcInCount < 1) {
                $createModifySizeQty = ModifySizeQty::updateOrCreate([
                    "form_cut_id" => $formCutId,
                    "no_form" => $noForm,
                    "so_det_id" => $soDetId,
                    "group_stocker" => $groupStocker,
                ],[
                    "original_qty" => $originalQty,
                    "modified_qty" => $modifiedQty,
                    "difference_qty" => $differenceQty,
                    "note" => $note,
                    "created_by" => Auth::user()->id,
                    "created_by_username" => Auth::user()->username
                ]);

                if ($createModifySizeQty) {
                    $message .= $size."(".(($differenceQty > 0) ? "+".$differenceQty : $differenceQty).") berhasil di simpan. <br>";
                } else {
                    $message .= $size."(".(($differenceQty > 0) ? "+".$differenceQty : $differenceQty).") gagal di simpan. <br>";
                }
            // }
        }

        if ($message != "") {
            // Adjust stocker data
            $stockerService->reorderStockerNumbering($formData->part_id);

            return array(
                'status' => 200,
                'message' => $message,
                'redirect' => '',
                'table' => '',
                'additional' => [],
            );
        }

        return array(
            'status' => 400,
            'message' => 'Perubahan qty size gagal disimpan',
            'redirect' => '',
            'table' => '',
            'additional' => [],
        );
    }

    public function printStockerRejectAllSize(Request $request, $partDetailId = 0)
    {
        $formData = FormCutReject::where("id", $request['form_cut_id'])->first();

        $storeItemArr = [];
        for ($i = 0; $i < count($request['part_detail_id']); $i++) {
            if ($request['part_detail_id'][$i] == $partDetailId) {
                $checkStocker = Stocker::where("form_reject_id", $request["id"])->
                    where("part_detail_id", $request["part_detail_id"][$i])->
                    where("so_det_id", $request["so_det_id"][$i])->
                    where("shade", $request["group"])->
                    first();

                $stockerId = $checkStocker ? $checkStocker->id_qr_stocker : "STK-" . ($i + 1);

                if (!$checkStocker) {
                    if ($request['qty'][$i] > 0) {
                        array_push($storeItemArr, [
                            'id_qr_stocker' => $stockerId,
                            'form_reject_id' => $request['id'],
                            'act_costing_ws' => $request["act_costing_ws"],
                            'color' => $request["color"],
                            'panel' => $request["panel"],
                            'shade' => $request["group"],
                            'so_det_id' => $request["so_det_id"][$i],
                            'size' => $request["size"][$i],
                            'part_detail_id' => $request['part_detail_id'][$i],
                            'qty_ply' => $request['qty'][$i],
                            'notes' => $request['note'],
                            'range_awal' => 1,
                            'range_akhir' => $request['qty'][$i],
                            'created_by' => Auth::user()->id,
                            'created_by_username' => Auth::user()->username,
                            'created_at' => Carbon::now(),
                            'updated_at' => Carbon::now(),
                        ]);
                    }
                } else if ($checkStocker && ($checkStocker->qty_ply != $request['qty'][$i] || $request['note'] != $checkStocker->notes)) {
                    $checkStocker->qty_ply = $request["qty"][$i];
                    $checkStocker->range_awal = 1;
                    $checkStocker->range_akhir = $request["qty"][$i];
                    $checkStocker->notes = $request["note"];
                    $checkStocker->cancel = 'N';
                    $checkStocker->save();
                }
            }
        }

        if (count($storeItemArr) > 0) {
            $storeItem = Stocker::insert($storeItemArr);
        }

        $stockers = Stocker::selectRaw("
                stocker_input.qty_ply bundle_qty,
                COALESCE(master_sb_ws.size, stocker_input.size) size,
                stocker_input.range_awal,
                stocker_input.range_akhir,
                MAX(stocker_input.id_qr_stocker) id_qr_stocker,
                form_cut_reject.act_costing_ws,
                form_cut_reject.buyer,
                form_cut_reject.style,
                UPPER(TRIM(form_cut_reject.color)) as color,
                form_cut_reject.no_form,
                stocker_input.shade,
                stocker_input.notes,
                master_part.nama_part part,
                master_sb_ws.dest
            ")->
            leftJoin("part_detail", "part_detail.id", "=", "stocker_input.part_detail_id")->
            leftJoin("master_part", "master_part.id", "=", "part_detail.master_part_id")->
            leftJoin("part", "part.id", "=", "part_detail.part_id")->
            leftJoin("form_cut_reject", "form_cut_reject.id", "=", "stocker_input.form_reject_id")->
            leftJoin("master_sb_ws", "stocker_input.so_det_id", "=", "master_sb_ws.id_so_det")->
            leftJoin("master_size_new", "master_size_new.size", "=", "master_sb_ws.size")->
            where("stocker_input.form_reject_id", $request['id'])->
            where("part_detail.id", $partDetailId)->
            groupBy("form_cut_reject.id", "part_detail.id", "stocker_input.size", "stocker_input.shade")->
            orderBy("stocker_input.so_det_id", "asc")->
            get();

        // generate pdf
        PDF::setOption(['dpi' => 150, 'defaultFont' => 'Helvetica-Bold']);
        $customPaper = array(0, 0, 300, 250);
        $pdf = PDF::loadView('stocker.stocker.pdf.print-stocker-reject', ["stockers" => $stockers])->setPaper('A7', 'landscape');

        $fileName = 'stocker-' . $request['id'] . '-' . $partDetailId . '.pdf';

        return $pdf->download(str_replace("/", "_", $fileName));;
    }

    public function printStockerRejectChecked(Request $request)
    {
        $formData = FormCutReject::where("id", $request['id'])->first();

        $stockerCount = Stocker::lastId()+1;

        $i = 0;
        $storeItemArr = [];
        for ($i = 0; $i < count($request['so_det_id']); $i++) {
            $checkStocker = Stocker::where("form_reject_id", $request["id"])->
                where("part_detail_id", $request["part_detail_id"][$i])->
                where("so_det_id", $request["so_det_id"][$i])->
                where("shade", $request["group"])->
                first();

            $stockerId = $checkStocker ? $checkStocker->id_qr_stocker : "STK-" . ($stockerCount + $i + 1);

            if (!$checkStocker) {
                if ($request['qty'][$i] > 0) {
                    array_push($storeItemArr, [
                        'id_qr_stocker' => $stockerId,
                        'form_reject_id' => $request['id'],
                        'act_costing_ws' => $request["act_costing_ws"],
                        'color' => $request["color"],
                        'panel' => $request["panel"],
                        'shade' => $request["group"],
                        'so_det_id' => $request["so_det_id"][$i],
                        'size' => $request["size"][$i],
                        'part_detail_id' => $request['part_detail_id'][$i],
                        'qty_ply' => $request['qty'][$i],
                        'notes' => $request['note'],
                        'range_awal' => 1,
                        'range_akhir' => $request['qty'][$i],
                        'created_by' => Auth::user()->id,
                        'created_by_username' => Auth::user()->username,
                        'created_at' => Carbon::now(),
                        'updated_at' => Carbon::now(),
                    ]);
                }
            } else if ($checkStocker && ($checkStocker->qty_ply != $request['qty'][$i]  || $request['note'] != $checkStocker->notes)) {
                $checkStocker->qty_ply = $request["qty"][$i];
                $checkStocker->range_awal = 1;
                $checkStocker->range_akhir = $request["qty"][$i];
                $checkStocker->notes = $request["note"];
                $checkStocker->cancel = 'N';
                $checkStocker->save();
            }
        }

        if (count($storeItemArr) > 0) {
            $storeItem = Stocker::insert($storeItemArr);
        }

        $stockers = Stocker::selectRaw("
                stocker_input.qty_ply bundle_qty,
                COALESCE(master_sb_ws.size, stocker_input.size) size,
                stocker_input.range_awal,
                stocker_input.range_akhir,
                MAX(stocker_input.id_qr_stocker) id_qr_stocker,
                form_cut_reject.act_costing_ws,
                form_cut_reject.buyer,
                form_cut_reject.style,
                UPPER(TRIM(form_cut_reject.color)) color,
                form_cut_reject.no_form,
                stocker_input.shade,
                stocker_input.notes,
                master_part.nama_part part,
                master_sb_ws.dest
            ")->
            leftJoin("part_detail", "part_detail.id", "=", "stocker_input.part_detail_id")->
            leftJoin("master_part", "master_part.id", "=", "part_detail.master_part_id")->
            leftJoin("part", "part.id", "=", "part_detail.part_id")->
            leftJoin("form_cut_reject", "form_cut_reject.id", "=", "stocker_input.form_reject_id")->
            leftJoin("master_sb_ws", "stocker_input.so_det_id", "=", "master_sb_ws.id_so_det")->
            leftJoin("master_size_new", "master_size_new.size", "=", "master_sb_ws.size")->
            where("stocker_input.form_reject_id", $request['id'])->
            whereIn("part_detail.id", $request['generate_stocker'])->
            groupBy("form_cut_reject.id", "part_detail.id", "stocker_input.size", "stocker_input.shade")->
            orderBy("stocker_input.so_det_id", "asc")->
            get();

        // generate pdf
        PDF::setOption(['dpi' => 150, 'defaultFont' => 'Helvetica-Bold']);
        $customPaper = array(0, 0, 300, 250);
        $pdf = PDF::loadView('stocker.stocker.pdf.print-stocker-reject', ["stockers" => $stockers])->setPaper('A7', 'landscape');

        $fileName = 'stocker-' . $request['id'] . '.pdf';

        return $pdf->download(str_replace("/", "_", $fileName));;
    }

    public function printStockerReject($id = 0)
    {
        $stockers = Stocker::selectRaw("
                stocker_input.qty_ply bundle_qty,
                COALESCE(master_sb_ws.size, stocker_input.size) size,P
                stocker_input.range_awal,
                stocker_input.range_akhir,
                MAX(stocker_input.id_qr_stocker) id_qr_stocker,
                form_cut_reject.act_costing_ws,
                form_cut_reject.buyer,
                form_cut_reject.style,
                UPPER(TRIM(form_cut_reject.color)) color,
                form_cut_reject.no_form,
                stocker_input.shade,
                stocker_input.notes,
                master_part.nama_part part,
                master_sb_ws.dest
            ")->
            leftJoin("part_detail", "part_detail.id", "=", "stocker_input.part_detail_id")->
            leftJoin("master_part", "master_part.id", "=", "part_detail.master_part_id")->
            leftJoin("part", "part.id", "=", "part_detail.part_id")->
            leftJoin("form_cut_reject", "form_cut_reject.id", "=", "stocker_input.form_reject_id")->
            leftJoin("master_sb_ws", "stocker_input.so_det_id", "=", "master_sb_ws.id_so_det")->
            leftJoin("master_size_new", "master_size_new.size", "=", "master_sb_ws.size")->
            where("stocker_input.id", $id)->
            groupBy("form_cut_reject.id", "part_detail.id", "stocker_input.size", "stocker_input.shade")->
            orderBy("stocker_input.so_det_id", "asc")->
            get();

        // generate pdf
        PDF::setOption(['dpi' => 150, 'defaultFont' => 'Helvetica-Bold']);
        $customPaper = array(0, 0, 300, 250);
        $pdf = PDF::loadView('stocker.stocker.pdf.print-stocker-reject', ["stockers" => $stockers])->setPaper('A7', 'landscape');

        $fileName = 'stocker-' . $id . '.pdf';

        return $pdf->download(str_replace("/", "_", $fileName));
    }

    public function separateStocker(Request $request) {

        // Check Closing
        $dataCheckClosing = DB::table("form_cut_input")->where("id", $request->form_cut_id)->where("no_form", $request->no_form)->first();
        if (!$dataCheckClosing) {
            $dataCheckClosing = DB::table("form_cut_piece")->where("id", $request->form_cut_id)
                ->where("no_form", $request->no_form)
                ->first();
        }

        if (checkClosingDate($dataCheckClosing->waktu_selesai)) {
            return array(
                "status" => 400,
                "message" => "Data tidak dapat disimpan karena periode sudah ditutup.",
                "additional" => "Closing"
            );
        }

        $validatedRequest = $request->validate([
            "form_cut_id" => "required",
            "no_form" => "required",
        ]);

        if ($validatedRequest) {

            // DC IN check
            $dcInCount = DCIn::leftJoin("stocker_input", "dc_in_input.id_qr_stocker", "=", "stocker_input.id_qr_stocker")->
                where("stocker_input.form_cut_id", $validatedRequest['form_cut_id'])->
                count();

            if ($dcInCount > 1) {
                return array(
                    "status" => 400,
                    "message" => "Stocker Form ini sudah di scan di DC"
                );
            }

            $result = [];
            foreach ($request["so_det_id"] as $i => $so_det_id) {
                if (count($request["separate_qty"][$i]) > 0 && $request["ratio"][$i] != count($request["separate_qty"][$i])) {
                    if ($request["type"] && $request["type"] == "piece") {
                        $storeSeparateStocker = StockerSeparate::create([
                            "form_piece_id" => $validatedRequest["form_cut_id"],
                            "no_form" => $validatedRequest["no_form"],
                            "so_det_id" => $request["so_det_id"][$i],
                            "group_roll" => $request["group"][$i],
                            "group_stocker" => $request["group_stocker"][$i],
                            "created_by" => Auth::user()->id,
                            "created_by_username" => Auth::user()->username,
                        ]);
                    } else {
                        $storeSeparateStocker = StockerSeparate::create([
                            "form_cut_id" => $validatedRequest["form_cut_id"],
                            "no_form" => $validatedRequest["no_form"],
                            "so_det_id" => $request["so_det_id"][$i],
                            "group_roll" => $request["group"][$i],
                            "group_stocker" => $request["group_stocker"][$i],
                            "created_by" => Auth::user()->id,
                            "created_by_username" => Auth::user()->username,
                        ]);
                    }

                    $rangeAwal = $request["range_awal"][$i];
                    if ($storeSeparateStocker) {
                        for ($j = 0; $j < count($request["separate_qty"][$i]); $j++) {
                            if ($storeSeparateStocker->id) {
                                $storeSeparateStockerDetail = StockerSeparateDetail::create([
                                    "separate_id" => $storeSeparateStocker->id,
                                    "urutan" => $j+1,
                                    "qty" => $request["separate_qty"][$i][$j],
                                    "range_awal" => $rangeAwal,
                                    "range_akhir" => $rangeAwal + ($request["separate_qty"][$i][$j] - 1),
                                ]);

                                if ($storeSeparateStockerDetail) {
                                    $rangeAwal = $rangeAwal + ($request["separate_qty"][$i][$j] - 1) + 1;
                                }

                                array_push($result, $request["so_det_id"][$i]);
                            }
                        }
                    }
                } else {
                    StockerSeparate::where("form_cut_id", $validatedRequest["form_cut_id"])->
                        where("no_form", $validatedRequest["no_form"])->
                        where("so_det_id", $request["so_det_id"][$i])->
                        where("group_roll", $request["group"][$i])->
                        where("group_stocker", $request["group_stocker"][$i])->
                        delete();
                }
            }

            return array(
                "status" => 200,
                "message" => "Proses Selesai",
                "data" => $result
            );
        }

        return array(
            "status" => 400,
            "message" => "Proses Gagal"
        );
    }

    // public function printMonthCountChecked(Request $request) {
    //     $checkedSize = collect($request['generate_num']);

    //     $checkedSizeKeys = $checkedSize->keys();

    //     $n = 0;
    //     foreach ($checkedSizeKeys as $index) {
    //         $rangeAwal = $request['range_awal'][$index];
    //         $rangeAkhir = $request['range_akhir'][$index] + 1;

    //         $now = Carbon::now();
    //     }
    // }

    public function getStocker(Request $request) {
        if ($request->stocker) {
            $stockerData = Stocker::selectRaw("
                    stocker_input.id_qr_stocker,
                    COALESCE(form_cut_input.id, form_cut_piece.id, form_cut_reject.id) form_cut_id,
                    COALESCE(form_cut_input.no_form, form_cut_piece.no_form, form_cut_reject.no_form) no_form,
                    stocker_input.so_det_id,
                    stocker_input.act_costing_ws,
                    part.act_costing_id,
                    part.style,
                    UPPER(TRIM(master_sb_ws.color)) color,
                    master_sb_ws.size,
                    master_sb_ws.ws,
                    COALESCE(CONCAT(part_com.panel, (CASE WHEN part_com.panel_status IS NOT NULL THEN CONCAT(' - ', part_com.panel_status) ELSE '' END)), CONCAT(part.panel, (CASE WHEN part.panel_status IS NOT NULL THEN CONCAT(' - ', part.panel_status) ELSE '' END))) panel,
                    GROUP_CONCAT(DISTINCT master_part.nama_part SEPARATOR ', ') nama_part,
                    COALESCE(form_cut_input.no_form, form_cut_piece.no_form, form_cut_reject.no_form) no_form,
                    (
                        (COALESCE ( dc_in_input.qty_awal, stocker_input.qty_ply_mod, stocker_input.qty_ply )) -
                        (COALESCE ( MAX(dc_in_input.qty_reject), 0 )) +
                        (COALESCE ( MAX(dc_in_input.qty_replace), 0 )) -
                        (COALESCE ( MAX(secondary_in_input.qty_reject), 0 )) +
                        (COALESCE ( MAX(secondary_in_input.qty_replace), 0 )) -
                        (COALESCE ( MAX(secondary_inhouse_input.qty_reject), 0 )) +
                        (COALESCE ( MAX(secondary_inhouse_input.qty_replace), 0 ))
                    ) qty,
                    stocker_input.range_awal,
                    stocker_input.range_akhir,
                    (CASE WHEN stocker_input.form_piece_id > 0 THEN 'PIECE' ELSE (CASE WHEN stocker_input.form_reject_id > 0 THEN 'REJECT' ELSE 'NORMAL' END) END) tipe
                ")->
                leftJoin("part_detail", "part_detail.id", "=", "stocker_input.part_detail_id")->
                leftJoin("part", "part.id", "=", "part_detail.part_id")->
                leftJoin("part_detail as part_detail_com", function ($join) {
                    $join->on("part_detail_com.id", "=", "part_detail.from_part_detail");
                    $join->on("part_detail.part_status", "=", DB::raw("'complement'"));
                })->
                leftJoin("part as part_com", "part_com.id", "=", "part_detail_com.part_id")->
                leftJoin("master_part", "master_part.id", "=", "part_detail.master_part_id")->
                leftJoin("form_cut_input", "form_cut_input.id", "=", "stocker_input.form_cut_id")->
                leftJoin("form_cut_reject", "form_cut_reject.id", "=", "stocker_input.form_reject_id")->
                leftJoin("form_cut_piece", "form_cut_piece.id", "=", "stocker_input.form_piece_id")->
                leftJoin("dc_in_input", "dc_in_input.id_qr_stocker", "=", "stocker_input.id_qr_stocker")->
                leftJoin("secondary_in_input", "secondary_in_input.id_qr_stocker", "=", "stocker_input.id_qr_stocker")->
                leftJoin("secondary_inhouse_input", "secondary_inhouse_input.id_qr_stocker", "=", "stocker_input.id_qr_stocker")->
                leftJoin("master_sb_ws", "master_sb_ws.id_so_det", "=", "stocker_input.so_det_id")->
                where("stocker_input.id_qr_stocker", $request->stocker)->
                first();

            if ($stockerData) {
                return json_encode($stockerData);
            }

            return array(
                "status" => "400",
                "message" => "Stocker tidak ditemukan",
            );
        }

        return array(
            "status" => "400",
            "message" => "Stocker tidak valid",
        );
    }

    public function checkComplementCuttingStock(Request $request) {
        $soDetId = $request->so_det_id;
        $partDetailId = $request->part_detail_id;

        $soDet = SoDet::where("id", $soDetId)->first();
        $partDetail = PartDetail::where("id", $partDetailId)->first();
        if ($soDetId && $partDetail) {
            $partDetailSource = PartDetail::where("id", $partDetail->from_part_detail)->first();

            if ($partDetailSource) {
                $cuttingStocker = DB::select("
                    select
                        so_det_id,
                        part_detail_id,
                        SUM(cutting_qty) cutting_qty,
                        SUM(stocker_qty) stocker_qty
                    from (
                        select
                            so_det_id,
                            part_detail_id,
                            sum(qty_output_aktual) cutting_qty,
                            0 stocker_qty
                        from
                            form_cut_input_detail_output
                            left join marker_input_detail on marker_input_detail.id = form_cut_input_detail_output.marker_input_detail_id
                        where
                            part_detail_id = '".$partDetailSource->id."'
                            and so_det_id = '".$soDet->id."'
                        group by
                            so_det_id, part_detail_id
                        UNION ALL
                        select
                            so_det_id,
                            part_detail_id,
                            0 cutting_qty,
                            SUM((CASE WHEN stocker_input.qty_ply_mod > 0 THEN stocker_input.qty_ply_mod ELSE stocker_input.qty_ply END)) stocker_qty
                        from
                            stocker_input
                            left join part_detail on part_detail.id = stocker_input.part_detail_id
                        WHERE
                            (CASE WHEN part_detail.part_status = 'complement' THEN part_detail.from_part_detail = '".$partDetailSource->id."' ELSE part_detail.id = '".$partDetailId."' END)
                            and so_det_id = '".$soDet->id."'
                        GROUP BY
                            so_det_id, part_detail_id
                    ) cuttingStocker
                    group by
                        part_detail_id,
                        so_det_id
                ");

                return response()->json(["status" => 200, "message" => "Data ditemukan", "data" => $cuttingStocker], 200);
            }
        }
    }
}

