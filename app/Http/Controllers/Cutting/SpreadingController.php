<?php

namespace App\Http\Controllers\Cutting;

use App\Http\Controllers\Controller;
use App\Models\Cutting\CutPlan;
use App\Models\Cutting\FormCutInput;
use App\Models\Cutting\FormCutInputDetail;
use App\Models\Cutting\FormCutInputDetailLap;
use App\Models\Cutting\FormCutInputDetailOutput;
use App\Models\Marker\MarkerDetail;
use App\Models\Marker\Marker;
use App\Models\Stocker\Stocker;
use App\Models\Stocker\StockerDetail;
use App\Models\Part\PartForm;
use App\Models\Auth\User;
use App\Exports\Cutting\ExportCuttingForm;
use App\Services\StockerService;
use App\Services\CuttingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Yajra\DataTables\Facades\DataTables;
use Maatwebsite\Excel\Facades\Excel;
use Carbon\Carbon;
use \avadim\FastExcelLaravel\Excel as FastExcel;
use DB;
use PDF;

class SpreadingController extends Controller
{
    // Status yang bisa dipilih di form ubah status
    private $editableFormStatuses = [
        'SPREADING',
        'PENGERJAAN FORM CUTTING',
        'PENGERJAAN FORM CUTTING DETAIL',
        'PENGERJAAN FORM CUTTING SPREAD',
        'SELESAI PENGERJAAN',
    ];

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $additionalQuery = "";

            $dateFrom = $request->dateFrom ?? date("Y-m-d");
            $dateTo = $request->dateTo ?? date("Y-m-d");

            if ($dateFrom) {
                $additionalQuery .= "and ( cutting_plan.tgl_plan >= '".$dateFrom."' OR COALESCE(DATE(a.waktu_selesai), DATE(a.waktu_mulai), a.tgl_form_cut) >= '" . $dateFrom . "')";
            }

            if ($dateTo) {
                $additionalQuery .= "and ( cutting_plan.tgl_plan <= '".$dateTo."' OR COALESCE(DATE(a.waktu_selesai), DATE(a.waktu_mulai), a.tgl_form_cut) <= '" . $dateTo . "')";
            }

            $keywordQuery = "";
            if ($request->search["value"]) {
                $keywordQuery = "
                    and (
                        a.id_marker like '%" . $request->search["value"] . "%' OR
                        a.no_meja like '%" . $request->search["value"] . "%' OR
                        a.no_form like '%" . $request->search["value"] . "%' OR
                        COALESCE(DATE(a.waktu_selesai), DATE(a.waktu_mulai), a.tgl_form_cut) like '%" . $request->search["value"] . "%' OR
                        b.act_costing_ws like '%" . $request->search["value"] . "%' OR
                        panel like '%" . $request->search["value"] . "%' OR
                        b.color like '%" . $request->search["value"] . "%' OR
                        a.status like '%" . $request->search["value"] . "%' OR
                        users.name like '%" . $request->search["value"] . "%'
                    )
                ";
            }

            $data_spreading = DB::select("
                SELECT
                    a.id,
                    a.no_meja,
                    a.id_marker,
                    a.no_form,
                    a.no_cut,
                    COALESCE(DATE(a.waktu_selesai), DATE(a.waktu_mulai), a.tgl_form_cut) tgl_form_cut,
                    b.id marker_id,
                    master_sb_ws.ws,
                    master_sb_ws.styleno style,
                    CONCAT(b.panel, ' - ', b.urutan_marker) panel,
                    master_sb_ws.color,
                    a.status,
                    UPPER(users.name) nama_meja,
                    b.panjang_marker,
                    UPPER(b.unit_panjang_marker) unit_panjang_marker,
                    b.comma_marker,
                    UPPER(b.unit_comma_marker) unit_comma_marker,
                    b.lebar_marker,
                    UPPER(b.unit_lebar_marker) unit_lebar_marker,
                    CONCAT(COALESCE(a2.total_lembar, a.total_lembar, '0'), '/', a.qty_ply) ply_progress,
                    COALESCE(a.qty_ply, 0) qty_ply,
                    COALESCE(b.gelar_qty, 0) gelar_qty,
                    COALESCE(a2.total_lembar, a.total_lembar, '0') total_lembar,
                    b.po_marker,
                    b.urutan_marker,
                    b.cons_marker,
                    b.unit_cons_marker,
                    UPPER(b.tipe_marker) tipe_marker,
                    a.tipe_form_cut,
                    REPLACE(COALESCE(b.notes, '-'), '\"', '') notes,
                    GROUP_CONCAT(DISTINCT CONCAT(COALESCE(master_size_new.size, master_sb_ws.size, marker_input_detail.size), '(', marker_input_detail.ratio, ')') ORDER BY master_size_new.urutan ASC SEPARATOR ' /  ') marker_details,
                    cutting_plan.tgl_plan,
                    cutting_plan.app,
                    cutting_plan.app as approve,
                    a.created_by_username,
                    a.created_at,
                    a.updated_at
                FROM `form_cut_input` a
                    left join (select form_cut_input_detail.form_cut_id, SUM(form_cut_input_detail.lembar_gelaran) total_lembar from form_cut_input_detail group by form_cut_input_detail.form_cut_id) a2 on a2.form_cut_id = a.id
                    left join cutting_plan on cutting_plan.form_cut_id = a.id
                    left join users on users.id = a.no_meja
                    left join marker_input b on a.id_marker = b.kode and b.cancel = 'N'
                    left join marker_input_detail on b.id = marker_input_detail.marker_id and marker_input_detail.ratio > 0
                    left join master_sb_ws on master_sb_ws.id_so_det = marker_input_detail.so_det_id
                left join master_size_new on master_sb_ws.size = master_size_new.size
                where
                    a.id is not null
                    " . $additionalQuery . "
                    " . $keywordQuery . "
                GROUP BY a.id
                ORDER BY
                    FIELD(a.status, 'PENGERJAAN MARKER', 'PENGERJAAN FORM CUTTING', 'PENGERJAAN FORM CUTTING DETAIL', 'PENGERJAAN FORM CUTTING SPREAD', 'SPREADING', 'SELESAI PENGERJAAN'),
                    FIELD(a.tipe_form_cut, null, 'PILOT', 'NORMAL', 'MANUAL'),
                    FIELD(a.app, 'Y', 'N', null),
                    a.no_form desc,
                    a.updated_at desc
            ");

            return DataTables::of($data_spreading)->toJson();
        }

        $meja = User::select("id", "name", "username")->where('type', 'meja')->get();

        return view('cutting.spreading.spreading', ['meja' => $meja, 'page' => 'dashboard-cutting', "subPageGroup" => "proses-cutting", "subPage" => "spreading"]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $tgl_f = Carbon::today()->toDateString();
        // dd($tgl_f);

        // $data_ws = DB::select("select act_costing_id, act_costing_ws ws from marker_input where tgl_cutting = '$tgl_f' group by act_costing_id");

        $data_ws = DB::select("select act_costing_id, act_costing_ws ws , act.close_order from marker_input a
        left join (select id_marker from form_cut_input group by id_marker ) b on a.kode = b.id_marker
        left join signalbit_erp.act_costing act on a.act_costing_id = act.id
        where a.cancel = 'N' and ((a.gelar_qty_balance is null and b.id_marker is null) or a.gelar_qty_balance > 0)
        group by act_costing_id");


        return view('cutting.spreading.create-spreading', ['data_ws' => $data_ws, 'page' => 'dashboard-cutting', "subPageGroup" => "proses-cutting", "subPage" => "spreading"]);
    }

    public function getOrderInfo(Request $request)
    {
        $order = DB::connection('mysql_sb')->table('act_costing')->selectRaw('act_costing.id, act_costing.kpno, act_costing.styleno, act_costing.qty order_qty, mastersupplier.supplier buyer')->leftJoin('mastersupplier', 'mastersupplier.Id_Supplier', '=', 'act_costing.id_buyer')->where('act_costing.kpno', $request->ws)->first();

        return json_encode($order);
    }

    public function getno_marker(Request $request)
    {
        $tgl_f = Carbon::today()->toDateString();
        // $datano_marker = DB::select("select *,  concat(kode,' - ',color, ' - (',panel, ' - ',urutan_marker, ' )') tampil
        // from marker_input where act_costing_id = '" . $request->cbows . "' and tgl_cutting = '$tgl_f' order by urutan_marker asc");
        $datano_marker = DB::select("select *,  concat(kode,' - ',color, ' - (',panel, ' - ',urutan_marker, ' )') tampil  from marker_input a
        left join (select id_marker from form_cut_input group by id_marker ) b on a.kode = b.id_marker
        where act_costing_id = '" . $request->cbows . "' and (((a.gelar_qty_balance is null or a.gelar_qty_balance = 0) and b.id_marker is null) or a.gelar_qty_balance > 0) and a.cancel = 'N' order by urutan_marker asc");
        $html = "<option value=''>Pilih No Marker</option>";

        foreach ($datano_marker as $datanomarker) {
            $html .= " <option value='" . $datanomarker->id . "'>" . $datanomarker->tampil . "</option> ";
        }

        return $html;
    }

    public function getdata_marker(Request $request)
    {
        $data_marker = DB::select("select a.* from marker_input a where a.id = '" . $request->cri_item . "'");

        return json_encode($data_marker ? $data_marker[0] : null);
    }

    public function getdata_ratio(Request $request)
    {
        $markerId = $request->cbomarker ? $request->cbomarker : 0;

        $data_ratio = DB::select("
            select
                *
            from
                marker_input_detail
            where marker_id = '" . $markerId . "'
        ");

        return DataTables::of($data_ratio)->toJson();
    }

    public function store(Request $request)
    {
        ini_set('max_execution_time', 3600);

        $txttglcut = date('Y-m-d');
        $validatedRequest = $request->validate([
            "txtqty_ply_cut" => "required",
            "txtpanel" => "required",
            "txtcolor" => "required",
            "txtbuyer" => "required",
            "txtstyle" => "required",
            "txt_p_marker" => "required",
            "txt_unit_p_marker" => "required",
            "txt_comma_p_marker" => "required",
            "txt_unit_comma_p_marker" => "required",
            "txt_po_marker" => "required",
            "txt_l_marker" => "required",
            "txt_unit_l_marker" => "required",
            "txt_qty_gelar" => "required",
            "txt_ws" => "required",
            "txt_cons_ws" => "required",
            "txt_cons_marker" => "required",
            "txtid_marker" => "required",
            "txtid_marker" => "required",
            "cbomarker" => "required",
        ]);

        $qtyPlyMarkerModulus = intval($request['hitungmarker']) % intval($request['txtqty_ply_cut']);
        $maximumForm = floor(intval($request['hitungmarker'])/intval($request['txtqty_ply_cut'])) + ($qtyPlyMarkerModulus > 0 ? 1 : 0);
        $timestamp = Carbon::now();
        $formcutDetailData = [];
        $message = "";

        if ($request['tarik_sisa']) {
            if ($request['hitungform'] == $maximumForm) {
                $request['hitungform'] = $request['hitungform'] > 1 ? $request['hitungform'] - 1 : $request['hitungform'];
            }
        }

        $keterangan = $request["notes"];

        if ($request["tipe_form"] != "Pilot") {
            if ((!$request["notes"] || $request["notes"] == "") && $request["tipe_form"] != "Regular") {
                $keterangan = $request["tipe_form"];
            }

            $request["tipe_form"] = "normal";
        }

        $totalQtyPly = 0;
        for ($i = 1; $i <= intval($request['hitungform']); $i++) {
            $date = date('Y-m-d');
            $hari = substr($date, 8, 2);
            $bulan = substr($date, 5, 2);
            $now = Carbon::now();

            $lastForm = FormCutInput::select("no_form")->whereRaw("no_form LIKE '".$hari."-".$bulan."%'")->orderByRaw("CAST(SUBSTR(no_form, 7) as unsigned) desc")->first();

            $urutan =  $lastForm ? (str_replace($hari."-".$bulan."-", "", $lastForm->no_form) + $i + 1) : $i;

            $no_form = "$hari-$bulan-$urutan";

            $qtyPly = $request['txtqty_ply_cut'];

            if ($i == intval($request['hitungform'])) {
                if ($request['tarik_sisa']) {
                    $qtyPly = $request['sisa'] > 0 ? $request['txtqty_ply_cut'] + $request['sisa'] : $request['txtqty_ply_cut'];
                } else {
                    if (intval($request['hitungform']) == $maximumForm) {
                        $qtyPly = $request['sisa'] > 0 ? $request['sisa'] : $request['txtqty_ply_cut'];
                    }
                }
            }

            array_push($formcutDetailData, [
                "marker_id" => $request["cbomarker"],
                "id_marker" => $request["txtid_marker"],
                "tipe_form_cut" => $request["tipe_form"],
                "no_form" => $no_form,
                "tgl_form_cut" => $txttglcut,
                "status" => "SPREADING",
                "user" => Auth::user()->username,
                "cancel" => "N",
                "qty_ply" => $qtyPly,
                "tgl_input" => $timestamp,
                "notes" => $keterangan,
                "created_at" => $timestamp,
                "updated_at" => $timestamp,
                "created_by" => Auth::user()->id,
                "created_by_username" => Auth::user()->username,
            ]);

            $totalQtyPly += $qtyPly;
            $message .= "$no_form <br>";
        }

        $formCutInputStore = FormCutInput::insert($formcutDetailData);

        if ($totalQtyPly > 0) {
            $updateMarker = Marker::where("kode", $request["txtid_marker"])->
                update([
                    'gelar_qty_balance' => DB::raw('gelar_qty_balance - '.$totalQtyPly)
                ]);
        }

        return array(
            "status" => 200,
            "message" => $message,
            "additional" => [],
        );
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Spreading  $spreading
     * @return \Illuminate\Http\Response
     */
    public function show()   {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Spreading  $spreading
     * @return \Illuminate\Http\Response
     */
    public function edit()   {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Spreading  $spreading
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request)
    {
        $validatedRequest = $request->validate([
            "edit_id" => "required",
            "edit_no_meja" => "required",
        ]);

        // Form
        $formCutting = FormCutInput::where("id", $validatedRequest['edit_id'])->first();

        // Update Form
        $updateNoMeja = FormCutInput::where('id', $validatedRequest['edit_id'])->update([
            'no_meja' => $validatedRequest['edit_no_meja'],
            'edited' => 1,
            'edited_by' => Auth::user()->id,
            'edited_by_username' => Auth::user()->username,
            'edited_at' => Carbon::now(),
            'app' => $request->edit_approve ? "Y" : "N",
            'app_by' => $request->edit_approve ? Auth::user()->id : null,
            'app_at' => $request->edit_approve ? Carbon::now() : null,
        ]);

        // Edit Form Cut Plan
        if ($request->edit_tgl_plan) {
            $cuttingPlan = CutPlan::where('form_cut_id', $validatedRequest['edit_id'])->where('tgl_plan', $request->edit_tgl_plan)->first();

            // Update when exist
            if ($cuttingPlan) {
                $cuttingPlan->app = $request->edit_approve ? "Y" : "N";
                $cuttingPlan->app_by = $request->edit_approve ? Auth::user()->id : null;
                $cuttingPlan->app_at = $request->edit_approve ? Carbon::now() : null;
                $cuttingPlan->save();
            }

            // Create Cutting Plan when not exist
            else {
                $dateFormat = date("dmY", strtotime($request->edit_tgl_plan));
                $noCutPlan = "CP-" . $dateFormat;

                CutPlan::create([
                    'no_cut_plan' => $noCutPlan,
                    'no_form_cut_input' => $formCutting ? $formCutting->no_form : null,
                    'form_cut_id' => $validatedRequest['edit_id'],
                    'tgl_plan' => $request->edit_tgl_plan,
                    'created_by' => Auth::user()->id,
                    'created_by_username' => Auth::user()->username,
                    'app' => $request->edit_approve ? "Y" : "N",
                    'app_by' => $request->edit_approve ? Auth::user()->id : null,
                    'app_at' => $request->edit_approve ? Carbon::now() : null,
                ]);
            }
        }

        if ($updateNoMeja) {
            $updatedData = FormCutInput::where('id', $validatedRequest['edit_id'])->first();
            $meja = User::where('id', $validatedRequest['edit_no_meja'])->first();
            return array(
                'status' => 201,
                'message' => 'Alokasi Meja "' . ucfirst($meja->name) . '" ke form "' . $updatedData->no_form . '" berhasil',
                'table' => 'datatable',
                'additional' => [],
            );
        }

        return array(
            'status' => 400,
            'message' => 'Data produksi gagal diubah',
            'table' => 'datatable',
            'additional' => [],
        );
    }

    public function updateStatus(Request $request, StockerService $stockerService, CuttingService $cuttingService) {
        return $this->changeFormStatus($request, $stockerService, $cuttingService);
    }

    public function updateStatusRedirect(Request $request, StockerService $stockerService, CuttingService $cuttingService) {
        return $this->changeFormStatus($request, $stockerService, $cuttingService, true);
    }

    private function changeFormStatus(Request $request, StockerService $stockerService, CuttingService $cuttingService, $withRedirect = false) {
        $validatedRequest = $request->validate([
            "edit_id_status" => "required|exists:form_cut_input,id",
            "edit_status" => "required|in:".implode(",", $this->editableFormStatuses),
        ]);

        $formCutId = $validatedRequest['edit_id_status'];
        $status = $validatedRequest['edit_status'];

        $dataForm = FormCutInput::where("id", $formCutId)->first();
        $isSuperadmin = Auth::user()->roles->whereIn("nama_role", ["superadmin"])->count() > 0;

        // Check Closing
        if (!$dataForm->waktu_selesai && !$isSuperadmin) {
            return array(
                "status" => 400,
                "message" => "Form belum memiliki waktu selesai.",
                "additional" => ""
            );
        }

        if (checkClosingDate($dataForm->waktu_selesai)) {
            return array(
                "status" => 400,
                "message" => "Data tidak dapat disimpan karena periode sudah ditutup.",
                "additional" => "Closing"
            );
        }

        // Output hasil switching akan hangus kalau dihapus / digenerate ulang
        $hasSwitching = FormCutInputDetailOutput::where("form_cut_input_id", $formCutId)->
            whereColumn("qty_output_original", "!=", "qty_output_aktual")->
            exists();

        if ($hasSwitching) {
            return array(
                "status" => 400,
                "message" => "Form sudah ada transfer switching."
            );
        }

        // If the form already has stockers (return error)
        if (!$isSuperadmin) {
            $stockerForm = Stocker::where('form_cut_id', $formCutId)->first();
            if ($stockerForm) {
                return array(
                    'status' => 400,
                    'message' => 'Form sudah memiliki stocker',
                    'redirect' => '',
                    'table' => 'datatable',
                    'additional' => [],
                );
            }
        }

        DB::beginTransaction();
        try {
            // Bypass for superadmin
            if (!$dataForm->waktu_selesai) {
                $dataForm->waktu_selesai = Carbon::now()->toDateTimeString();
                $dataForm->save();
            }

            // If the form only has part form (delete part form & reorder)
            $partForm = PartForm::where('form_id', $formCutId)->first();
            if ($partForm) {
                // Delete part form
                $deletePartForm = PartForm::where('form_id', $formCutId)->delete();

                if ($deletePartForm) {
                    // Reorder part form group
                    $stockerService->reorderStockerNumbering($partForm->part_id);
                }
            }

            $updateStatusForm = FormCutInput::where('id', $formCutId)->update([
                'status' => $status,
                'edited' => 1,
                'edited_by' => Auth::user()->id,
                'edited_by_username' => Auth::user()->username,
                'edited_at' => Carbon::now(),
                'edit_notes' => DB::raw("CONCAT(COALESCE(edit_notes,''), CHAR(10), ' EDIT STATUS TO ', ".DB::getPdo()->quote($status).", ' AT ', CURRENT_TIMESTAMP )")
            ]);

            if (!$updateStatusForm) {
                DB::rollBack();

                return array(
                    'status' => 400,
                    'message' => 'Data produksi gagal diubah',
                    'redirect' => '',
                    'table' => 'datatable',
                    'additional' => [],
                );
            }

            // Update or delete form cut input detail output
            if ($status == 'SELESAI PENGERJAAN') {
                $generateOutput = $cuttingService->generateFormCutInputDetailOutput($formCutId, true);

                if ($generateOutput['status'] != 200) {
                    DB::rollBack();

                    return array(
                        'status' => 400,
                        'message' => $generateOutput['message'],
                        'redirect' => '',
                        'table' => 'datatable',
                        'additional' => [],
                    );
                }
            } else {
                FormCutInputDetailOutput::where("form_cut_input_id", $formCutId)->delete();
            }

            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();

            Log::error("Gagal mengubah status form ".$dataForm->no_form." : ".$th->getMessage());

            return array(
                'status' => 400,
                'message' => 'Data produksi gagal diubah',
                'redirect' => '',
                'table' => 'datatable',
                'additional' => [],
            );
        }

        return array(
            'status' => 201,
            'message' => 'Form  "' . $dataForm->no_form. '" berhasil diubah ke status '.$status.'. ',
            'redirect' => $withRedirect ? $this->formProcessRoute($dataForm) : '',
            'table' => 'datatable',
            'additional' => [],
        );
    }

    private function formProcessRoute($form) {
        switch ($form->tipe_form_cut) {
            case 'NORMAL' :
                return route('process-form-cut-input', $form->id);
            case 'MANUAL' :
                return route('process-manual-form-cut', $form->id);
            case 'PILOT' :
                return route('process-pilot-form-cut', $form->id);
            default :
                return null;
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Cutting\FormCutInput  $formCutInput
     * @return \Illuminate\Http\Response
     */
    public function destroy(FormCutInput $formCutInput, $id, CuttingService $cuttingService, StockerService $stockerService)
    {
        $spreadingForm = FormCutInput::where('id', $id)->first();

        if (!$spreadingForm) {
            return array(
                "status" => 400,
                "message" => "Form tidak ditemukan",
                "table" => "datatable",
                "callback" => "reloadDetailMarkerFormTable();"
            );
        } else {
            if ($spreadingForm->status != 'SPREADING') {
                return array(
                    "status" => 400,
                    "message" => "Form sudah aktif",
                    "table" => "datatable",
                    "callback" => "reloadDetailMarkerFormTable();"
                );
            }
        }

        // Check Closing
        if (checkClosingDate($spreadingForm->waktu_selesai)) {
            return array(
                "status" => 400,
                "message" => "Data tidak dapat disimpan karena periode sudah ditutup.",
                "additional" => "Closing",
                "callback" => "reloadDetailMarkerFormTable();"
            );
        }

        // Output hasil switching akan hangus kalau dihapus
        $hasSwitching = FormCutInputDetailOutput::where("form_cut_input_id", $id)->
            whereColumn("qty_output_original", "!=", "qty_output_aktual")->
            exists();

        if ($hasSwitching) {
            return array(
                "status" => 400,
                "message" => "Form sudah ada transfer switching.",
                "callback" => "reloadDetailMarkerFormTable();"
            );
        }

        $checkMarker = Marker::where("kode", $spreadingForm->id_marker)->first();

        // If the form already has stockers (return error)
        $stockerForm = Stocker::where('form_cut_id', $id)->first();
        if ($stockerForm) {
            return array(
                'status' => 400,
                'message' => 'Form sudah memiliki stocker',
                'redirect' => '',
                'table' => 'datatable',
                'additional' => [],
                "callback" => "reloadDetailMarkerFormTable();",
            );
        }

        DB::beginTransaction();
        try {
            // If the form only has part form (delete part form & reorder)
            $partForm = PartForm::where('form_id', $id)->first();
            if ($partForm) {
                // Delete part form
                $deletePartForm = PartForm::where('form_id', $id)->delete();

                if ($deletePartForm) {
                    // Reorder part form group
                    $stockerService->reorderStockerNumbering($partForm->part_id);
                }
            }

            // Delete Detail
            $spreadingFormDetails = FormCutInputDetail::where('form_cut_id', $spreadingForm->id)->get();

            $idRolls = [];
            $idFormDetailLapArr = [];
            foreach ($spreadingFormDetails as $spreadingFormDetail) {
                DB::table("form_cut_input_detail_delete")->insert([
                    "no_form_cut_input" => $spreadingFormDetail['no_form_cut_input'],
                    "id_roll" => $spreadingFormDetail['id_roll'],
                    "id_item" => $spreadingFormDetail['id_item'],
                    "color_act" => $spreadingFormDetail['color_act'],
                    "detail_item" => $spreadingFormDetail['detail_item'],
                    "group_roll" => $spreadingFormDetail['group_roll'],
                    "lot" => $spreadingFormDetail['lot'],
                    "roll" => $spreadingFormDetail['roll'],
                    "qty" => $spreadingFormDetail['qty'],
                    "unit" => $spreadingFormDetail['unit'],
                    "sisa_gelaran" => $spreadingFormDetail['sisa_gelaran'],
                    "sambungan" => $spreadingFormDetail['sambungan'],
                    "est_amparan" => $spreadingFormDetail['est_amparan'],
                    "lembar_gelaran" => $spreadingFormDetail['lembar_gelaran'],
                    "average_time" => $spreadingFormDetail['average_time'],
                    "kepala_kain" => $spreadingFormDetail['kepala_kain'],
                    "sisa_tidak_bisa" => $spreadingFormDetail['sisa_tidak_bisa'],
                    "reject" => $spreadingFormDetail['reject'],
                    "sisa_kain" => $spreadingFormDetail['sisa_kain'],
                    "total_pemakaian_roll" => $spreadingFormDetail['total_pemakaian_roll'],
                    "short_roll" => $spreadingFormDetail['short_roll'],
                    "piping" => $spreadingFormDetail['piping'],
                    "remark" => $spreadingFormDetail['remark'],
                    "status" => $spreadingFormDetail['status'],
                    "metode" => $spreadingFormDetail['metode'],
                    "group_stocker" => $spreadingFormDetail['group_stocker'],
                    "created_at" => $spreadingFormDetail['created_at'],
                    "updated_at" => $spreadingFormDetail['updated_at'],
                    "deleted_by" => Auth::user()->username,
                    "deleted_at" => Carbon::now(),
                ]);

                array_push($idRolls, $spreadingFormDetail->id_roll);
                array_push($idFormDetailLapArr, $spreadingFormDetail->id);

                // Delete Spreading Form Detail
                $spreadingFormDetail->delete();
            }

            // Delete Detail Lap
            $deleteSpreadingFormDetailLap = FormCutInputDetailLap::whereIn("form_cut_input_detail_id", $idFormDetailLapArr)->delete();

            // Delete Form Cut Input Detail Output
            FormCutInputDetailOutput::where("form_cut_input_id", $id)->delete();

            // Delete Cutting Plan Items
            $deleteCutPlan = CutPlan::where('form_cut_id', $id)->delete();

            // Spreading Form Delete Process
            $deleteSpreadingForm = FormCutInput::where('id', $id)->delete();
            if ($deleteSpreadingForm) {

                // Delete Spreading Form Detail All
                $deleteSpreadingFormDetails = FormCutInputDetail::where('form_cut_id', $spreadingForm->id)->delete();

                // Update Scanned Item Balance
                $cuttingService->fixMultipleRollQty($idRolls);

                // Update Marker Balance
                $updateMarkerBalance = Marker::where("kode", $spreadingForm->id_marker)->update([
                    "gelar_qty_balance" => DB::raw('gelar_qty_balance + '.($spreadingForm->qty_ply ? $spreadingForm->qty_ply : 0))
                ]);

                // Similar Form No. Cutting Update
                $formCuts = FormCutInput::selectRaw("form_cut_input.id as id, form_cut_input.no_form, form_cut_input.status")->
                    leftJoin("marker_input", "marker_input.kode", "=", "form_cut_input.id_marker")->
                    where("marker_input.act_costing_ws", $checkMarker ? $checkMarker->act_costing_ws : null)->
                    where("marker_input.color", $checkMarker ? $checkMarker->color : null)->
                    where("marker_input.panel", $checkMarker ? $checkMarker->panel : null)->
                    where("form_cut_input.status", "SELESAI PENGERJAAN")->
                    orderBy("form_cut_input.waktu_selesai", "asc")->
                    orderBy("form_cut_input.no_cut", "asc")->
                    get();

                if ($formCuts->count() > 0) {
                    $i=0;
                    foreach ($formCuts as $formCut) {
                        $i++;

                        $updateFormCut = FormCutInput::where("id", $formCut->id)->
                            update([
                                "no_cut" => $i
                            ]);
                    }
                }

                DB::commit();

                return array(
                    "status" => 200,
                    "message" => "Form berhasil dihapus",
                    "table" => "datatable",
                    "callback" => "reloadDetailMarkerFormTable();",
                );
            }

            DB::rollBack();
        } catch (\Throwable $th) {
            DB::rollBack();

            Log::error("Gagal menghapus form ".$spreadingForm->no_form." : ".$th->getMessage());
        }

        return array(
            "status" => 400,
            "message" => "Form tidak berhasil dihapus",
            "table" => "datatable",
            "callback" => "reloadDetailMarkerFormTable();",
        );
    }

    public function exportExcel(Request $request)
    {
        ini_set('memory_limit', '1024M');
        ini_set('max_execution_time', '3600');

        $dateFrom = $request->dateFrom ? $request->dateFrom : date('Y-m-d');
        $dateTo = $request->dateTo ? $request->dateTo : date('Y-m-d');

        $data = DB::select("
            SELECT
                cutting.tanggal,
                cutting.meja,
                cutting.worksheet,
                cutting.buyer,
                cutting.color,
                cutting.style,
                cutting.id_so_det,
                cutting.size,
                cutting.dest,
                cutting.size_dest,
                cutting.group_roll,
                cutting.lot,
                cutting.no_cut,
                cutting.no_form,
                cutting.no_marker,
                cutting.panel,
                cutting.max_group,
                cutting.group_stocker,
                SUM(cutting.qty_awal) qty_awal,
                SUM(cutting.qty_additional) qty_additional,
                SUM(cutting.qty_modify_size) qty_modify_size,
                SUM(cutting.switching_out) qty_switching_out,
                SUM(cutting.switching_in) qty_switching_in,
                SUM(cutting.qty - cutting.switching_out + cutting.switching_in) qty
            FROM
            (
                SELECT
                    COALESCE(DATE(form_cut_input.waktu_selesai), DATE(form_cut_input.waktu_mulai), DATE(form_cut_input.tgl_input)) tanggal,
                    UPPER(meja.name) meja,
                    master_sb_ws.ws worksheet,
                    master_sb_ws.buyer,
                    master_sb_ws.styleno style,
                    master_sb_ws.color,
                    master_sb_ws.id_so_det,
                    COALESCE(master_sb_ws.size, marker_input_detail.size) AS size,
                    master_sb_ws.dest,
                    (CASE WHEN master_sb_ws.dest IS NOT NULL AND master_sb_ws.dest != '-' THEN CONCAT(master_sb_ws.size, ' - ', master_sb_ws.dest) ELSE marker_input_detail.size END) size_dest,
                    form_cut_input_detail.group_roll,
                    form_cut_input_detail.lot,
                    form_cut_input.no_cut,
                    form_cut_input.no_form,
                    marker_input.kode no_marker,
                    marker_input.panel,
                    similar.max_group,
                    form_cut_input_detail.group_stocker,
                    COALESCE(modify_size_qty.difference_qty, 0),
                    COALESCE(modify_size_qty.modified_qty, 0),
                    ( COALESCE ( marker_input_detail.ratio, 0 ) * COALESCE ( form_cut_input_detail.total_lembar, 0 ) ) qty_awal,
                    0 as qty_additional,
                    (COALESCE(modify_size_qty.difference_qty, 0)) qty_modify_size,
                    0 AS switching_out,
                    0 AS switching_in,
                    ( COALESCE ( marker_input_detail.ratio, 0 ) * COALESCE ( form_cut_input_detail.total_lembar, 0 ) ) + COALESCE ( modify_size_qty.difference_qty, 0 ) qty
                FROM
                    form_cut_input
                    LEFT JOIN (
                        SELECT
                            form_cut_id,
                            no_form_cut_input,
                            group_roll,
                            group_stocker,
                            lot,
                            SUM( lembar_gelaran ) total_lembar
                        FROM
                            form_cut_input_detail
                        WHERE
                            (status != 'not complete' and status != 'extension')
                        GROUP BY
                            form_cut_id,
                            group_roll
                    ) form_cut_input_detail ON form_cut_input_detail.form_cut_id = form_cut_input.id
                    LEFT JOIN (
                        SELECT
                            form_cut_id,
                            MAX(group_stocker) max_group
                        FROM
                            form_cut_input_detail
                        WHERE
                            (status != 'not complete' and status != 'extension')
                        GROUP BY
                            form_cut_id
                    ) similar ON similar.form_cut_id = form_cut_input_detail.form_cut_id
                    LEFT JOIN users as meja on meja.id = form_cut_input.no_meja
                    LEFT JOIN marker_input ON marker_input.kode = form_cut_input.id_marker
                    LEFT JOIN marker_input_detail ON marker_input_detail.marker_id = marker_input.id
                    LEFT JOIN (
                        SELECT
                            modify_size_qty.form_cut_id, modify_size_qty.so_det_id, master_sb_ws.size, form_cut_input_detail.group_roll,
                            SUM(modify_size_qty.difference_qty) difference_qty,
                            SUM(modify_size_qty.original_qty) original_qty,
                            SUM(modify_size_qty.modified_qty) modified_qty
                        FROM
                            modify_size_qty
                            LEFT JOIN form_cut_input ON form_cut_input.id = modify_size_qty.form_cut_id
                            LEFT JOIN (select form_cut_id, group_stocker, group_roll from form_cut_input_detail group by form_cut_id, group_stocker) form_cut_input_detail
                                ON form_cut_input_detail.group_stocker = modify_size_qty.group_stocker and form_cut_input_detail.form_cut_id = form_cut_input.id
                            LEFT JOIN master_sb_ws ON master_sb_ws.id_so_det = modify_size_qty.so_det_id
                        WHERE
                            COALESCE ( DATE( form_cut_input.waktu_selesai ), DATE( form_cut_input.waktu_mulai ), DATE( form_cut_input.tgl_input )) >= '".$dateFrom."'
                            AND COALESCE ( DATE( form_cut_input.waktu_selesai ), DATE( form_cut_input.waktu_mulai ), DATE( form_cut_input.tgl_input )) <= '".$dateTo."'
                        group by
                            modify_size_qty.form_cut_id,
                            modify_size_qty.so_det_id,
                            form_cut_input_detail.group_roll
                    ) modify_size_qty ON modify_size_qty.form_cut_id = form_cut_input.id
                        AND modify_size_qty.so_det_id = marker_input_detail.so_det_id
                        AND (form_cut_input_detail.group_roll = modify_size_qty.group_roll)
                    LEFT JOIN master_sb_ws ON master_sb_ws.id_so_det = marker_input_detail.so_det_id
                    LEFT JOIN form_cut_input_detail_output
                        ON form_cut_input_detail_output.form_cut_input_id = form_cut_input.id
                        AND form_cut_input_detail_output.marker_input_detail_id = marker_input_detail.id
                        AND form_cut_input_detail_output.group_roll = form_cut_input_detail.group_roll
                WHERE
                    form_cut_input.status = 'SELESAI PENGERJAAN' and
                    COALESCE(DATE(form_cut_input.waktu_selesai), DATE(form_cut_input.waktu_mulai), DATE(form_cut_input.tgl_input)) between '".$dateFrom."' and '".$dateTo."' and
                    (marker_input_detail.ratio > 0 OR (similar.max_group = form_cut_input_detail.group_stocker AND modify_size_qty.difference_qty > 0) OR form_cut_input_detail_output.qty_output_aktual > 0)
                GROUP BY
                    form_cut_input.id,
                    form_cut_input_detail.group_roll,
                    marker_input_detail.id
                UNION ALL
                SELECT
                    DATE(form_cut_piece.waktu_selesai) tanggal,
                    '-' meja,
                    master_sb_ws.ws worksheet,
                    master_sb_ws.buyer,
                    master_sb_ws.styleno style,
                    master_sb_ws.color,
                    master_sb_ws.id_so_det,
                    COALESCE(master_sb_ws.size, form_cut_piece_detail_size.size) AS size,
                    master_sb_ws.dest,
                    (CASE WHEN master_sb_ws.dest IS NOT NULL AND master_sb_ws.dest != '-' THEN CONCAT(master_sb_ws.size, ' - ', master_sb_ws.dest) ELSE form_cut_piece_detail_size.size END) size_dest,
                    form_cut_piece_detail.group_roll,
                    form_cut_piece_detail.lot,
                    form_cut_piece.no_cut,
                    form_cut_piece.no_form,
                    '-' no_marker,
                    form_cut_piece.panel,
                    '-' max_group,
                    form_cut_piece_detail.group_stocker,
                    null,
                    null,
                    SUM(CASE WHEN form_cut_piece.waktu_selesai < '2026-05-01 00:00:00' THEN form_cut_piece_detail_size.qty ELSE form_cut_piece_detail_size.qty_aktual END) as qty_awal,
                    0 qty_additional,
                    0 qty_modify_size,
                    0 switching_out,
                    0 switching_in,
                    SUM(CASE WHEN form_cut_piece.waktu_selesai < '2026-05-01 00:00:00' THEN form_cut_piece_detail_size.qty ELSE form_cut_piece_detail_size.qty_aktual END) as qty
                FROM
                    form_cut_piece
                    LEFT JOIN form_cut_piece_detail ON form_cut_piece_detail.form_id = form_cut_piece.id
                    LEFT JOIN form_cut_piece_detail_size ON form_cut_piece_detail_size.form_detail_id = form_cut_piece_detail.id
                    LEFT JOIN master_sb_ws ON master_sb_ws.id_so_det = form_cut_piece_detail_size.so_det_id
                WHERE
                    DATE(form_cut_piece.waktu_selesai) between '".$dateFrom."' and '".$dateTo."' and
                    form_cut_piece_detail.status = 'complete' and form_cut_piece_detail.id not in (
                        7207
                    )
                GROUP BY
                    form_cut_piece.id,
                    form_cut_piece_detail.group_stocker,
                    form_cut_piece_detail_size.id
                UNION ALL
                SELECT
                    COALESCE(DATE(form_cut_input.waktu_selesai), DATE(form_cut_input.waktu_mulai), DATE(form_cut_input.tgl_input)) tanggal,
                    UPPER(meja.name) meja,
                    master_sb_ws.ws worksheet,
                    master_sb_ws.buyer,
                    master_sb_ws.styleno style,
                    master_sb_ws.color,
                    stocker_ws_additional_detail.so_det_id AS id_so_det,
                    COALESCE(master_sb_ws.size, stocker_ws_additional_detail.size) AS size,
                    master_sb_ws.dest,
                    (CASE WHEN master_sb_ws.dest IS NOT NULL AND master_sb_ws.dest != '-' THEN CONCAT(master_sb_ws.size, ' - ', master_sb_ws.dest) ELSE stocker_ws_additional_detail.size END) size_dest,
                    form_cut_input_detail.group_roll,
                    form_cut_input_detail.lot,
                    form_cut_input.no_cut,
                    form_cut_input.no_form,
                    marker_input.kode AS no_marker,
                    stocker_ws_additional.panel,
                    similar.max_group,
                    form_cut_input_detail.group_stocker,
                    COALESCE(modify_size_qty.difference_qty, 0),
                    COALESCE(modify_size_qty.modified_qty, 0),
                    0 qty_awal,
                    ( COALESCE ( stocker_ws_additional_detail.ratio, 0 ) * COALESCE ( form_cut_input_detail.total_lembar, 0 ) ) qty_additional,
                    (COALESCE(modify_size_qty.difference_qty, 0)) qty_modify_size,
                    0 AS switching_out,
                    0 AS switching_in,
                    ( COALESCE ( stocker_ws_additional_detail.ratio, 0 ) * COALESCE ( form_cut_input_detail.total_lembar, 0 ) ) + COALESCE ( modify_size_qty.difference_qty, 0 ) qty
                FROM laravel_nds.form_cut_input
                LEFT JOIN laravel_nds.stocker_ws_additional ON stocker_ws_additional.form_cut_id = form_cut_input.id
                LEFT JOIN laravel_nds.stocker_ws_additional_detail ON stocker_ws_additional_detail.stocker_additional_id = stocker_ws_additional.id
                LEFT JOIN laravel_nds.users AS meja ON meja.id = form_cut_input.no_meja
                LEFT JOIN laravel_nds.marker_input ON marker_input.kode = form_cut_input.id_marker
                LEFT JOIN laravel_nds.marker_input_detail ON marker_input_detail.marker_id = marker_input.id AND marker_input_detail.size = stocker_ws_additional_detail.size
                LEFT JOIN (
                    SELECT
                            form_cut_id,
                            no_form_cut_input,
                            group_roll,
                            group_stocker,
                            lot,
                            SUM( lembar_gelaran ) total_lembar
                    FROM
                            laravel_nds.form_cut_input_detail
                    WHERE
                            (status != 'not complete' and status != 'extension')
                    GROUP BY
                            form_cut_id,
                            group_roll
                ) form_cut_input_detail ON form_cut_input_detail.form_cut_id = form_cut_input.id
                LEFT JOIN (
                    SELECT
                        form_cut_id,
                        MAX(group_stocker) AS max_group
                    FROM laravel_nds.form_cut_input_detail
                    WHERE status NOT IN ('not complete', 'extension')
                    GROUP BY form_cut_id
                ) AS similar ON similar.form_cut_id = form_cut_input_detail.form_cut_id
                LEFT JOIN (
                    SELECT
                        modify_size_qty.form_cut_id, modify_size_qty.so_det_id, master_sb_ws.size, form_cut_input_detail.group_roll,
                        SUM(modify_size_qty.difference_qty) difference_qty,
                        SUM(modify_size_qty.original_qty) original_qty,
                        SUM(modify_size_qty.modified_qty) modified_qty
                    FROM
                        modify_size_qty
                        LEFT JOIN form_cut_input ON form_cut_input.id = modify_size_qty.form_cut_id
                        LEFT JOIN (select form_cut_id, group_stocker, group_roll from form_cut_input_detail group by form_cut_id, group_stocker) form_cut_input_detail
                            ON form_cut_input_detail.group_stocker = modify_size_qty.group_stocker and form_cut_input_detail.form_cut_id = form_cut_input.id
                        LEFT JOIN master_sb_ws ON master_sb_ws.id_so_det = modify_size_qty.so_det_id
                    WHERE
                        COALESCE ( DATE( form_cut_input.waktu_selesai ), DATE( form_cut_input.waktu_mulai ), DATE( form_cut_input.tgl_input )) >= '".$dateFrom."'
                        AND COALESCE ( DATE( form_cut_input.waktu_selesai ), DATE( form_cut_input.waktu_mulai ), DATE( form_cut_input.tgl_input )) <= '".$dateTo."'
                    group by
                        modify_size_qty.form_cut_id,
                        modify_size_qty.so_det_id,
                        form_cut_input_detail.group_roll
                ) modify_size_qty ON modify_size_qty.form_cut_id = form_cut_input.id
                    AND modify_size_qty.so_det_id = marker_input_detail.so_det_id
                    AND (form_cut_input_detail.group_roll = modify_size_qty.group_roll)
                LEFT JOIN master_sb_ws ON master_sb_ws.id_so_det = stocker_ws_additional_detail.so_det_id
                LEFT JOIN form_cut_input_detail_output
                    ON form_cut_input_detail_output.form_cut_input_id = form_cut_input.id
                    AND form_cut_input_detail_output.marker_input_detail_id = marker_input_detail.id
                    AND form_cut_input_detail_output.group_roll = form_cut_input_detail.group_roll
                WHERE
                    COALESCE(DATE(form_cut_input.waktu_selesai), DATE(form_cut_input.waktu_mulai), DATE(form_cut_input.tgl_input)) between '".$dateFrom."' and '".$dateTo."'
                    AND form_cut_input.status = 'SELESAI PENGERJAAN'
                    AND (
                        stocker_ws_additional_detail.ratio > 0
                        OR modify_size_qty.difference_qty != 0
                        OR form_cut_input_detail_output.qty_output_aktual > 0
                    )
                GROUP BY
                    form_cut_input.id,
                    form_cut_input_detail.group_roll,
                    stocker_ws_additional_detail.id
                UNION ALL
                SELECT
                    form_cut_reject.tanggal,
                    '-' meja,
                    master_sb_ws.ws worksheet,
                    master_sb_ws.buyer,
                    master_sb_ws.styleno style,
                    master_sb_ws.color,
                    master_sb_ws.id_so_det,
                    COALESCE(master_sb_ws.size, form_cut_reject_detail.size) AS size,
                    master_sb_ws.dest,
                    (CASE WHEN master_sb_ws.dest IS NOT NULL AND master_sb_ws.dest != '-' THEN CONCAT(master_sb_ws.size, ' - ', master_sb_ws.dest) ELSE form_cut_reject_detail.size END) size_dest,
                    null group_roll,
                    null lot,
                    null no_cut,
                    form_cut_reject.no_form,
                    '-' no_marker,
                    form_cut_reject.panel,
                    '-' max_group,
                    null group_stocker,
                    null,
                    null,
                    SUM(form_cut_reject_detail.qty) as qty_awal,
                    0 qty_additional,
                    0 qty_modify_size,
                    0 switching_out,
                    0 switching_in,
                    SUM(form_cut_reject_detail.qty) as qty
                FROM
                    form_cut_reject
                    LEFT JOIN form_cut_reject_detail ON form_cut_reject_detail.form_id = form_cut_reject.id
                    LEFT JOIN master_sb_ws ON master_sb_ws.id_so_det = form_cut_reject_detail.so_det_id
                WHERE
                    form_cut_reject.tanggal between '".$dateFrom."' and '".$dateTo."' and
                    form_cut_reject.tanggal > '2026-04-30' and
                    form_cut_reject_detail.qty > 0
                GROUP BY
                    form_cut_reject.id,
                    form_cut_reject_detail.so_det_id

                UNION ALL

                /* Switching: kolom disamakan dengan union di atas, tanpa join part (report ini tidak per part) */
                SELECT
                    tanggal_form AS tanggal,
                    meja,
                    ws AS worksheet,
                    buyer,
                    styleno AS style,
                    color,
                    msb_id_so_det AS id_so_det,
                    size,
                    dest,
                    (CASE WHEN dest IS NOT NULL AND dest != '-' THEN CONCAT(size, ' - ', dest) ELSE size END) size_dest,
                    group_roll,
                    NULL AS lot,
                    no_cut,
                    no_form,
                    no_marker,
                    panel,
                    '-' AS max_group,
                    NULL AS group_stocker,
                    NULL AS difference_qty,
                    NULL AS modified_qty,
                    0 AS qty_awal,
                    0 AS qty_additional,
                    0 AS qty_modify_size,
                    SUM(total_out) AS switching_out,
                    SUM(total_in) AS switching_in,
                    0 AS qty
                FROM (
                    /* LOGS ASAL (OUT) - Standard Form */
                    SELECT
                        form_cut_input_detail_output_logs.group_roll_asal AS group_roll,
                        form_asal.no_form AS no_form,
                        form_asal.no_cut AS no_cut,
                        COALESCE(DATE(form_asal.waktu_selesai), DATE(form_asal.waktu_mulai), DATE(form_asal.tgl_input)) AS tanggal_form,
                        UPPER(meja_asal.name) AS meja,
                        marker_asal.kode AS no_marker,
                        msb_asal.ws AS ws,
                        msb_asal.buyer AS buyer,
                        msb_asal.styleno AS styleno,
                        msb_asal.color AS color,
                        msb_asal.size AS size,
                        msb_asal.dest AS dest,
                        msb_asal.id_so_det AS msb_id_so_det,
                        marker_asal.panel AS panel,
                        form_cut_input_detail_output_logs.qty_transfer AS total_out,
                        0 AS total_in
                    FROM
                        form_cut_input_detail_output_logs
                        LEFT JOIN form_cut_input form_asal ON form_asal.id = form_cut_input_detail_output_logs.form_cut_input_id_asal
                        LEFT JOIN users meja_asal ON meja_asal.id = form_asal.no_meja
                        LEFT JOIN marker_input marker_asal ON marker_asal.id = form_asal.marker_id
                        LEFT JOIN marker_input_detail marker_detail_asal ON marker_detail_asal.marker_id = marker_asal.id AND marker_detail_asal.size = form_cut_input_detail_output_logs.size_asal
                        LEFT JOIN master_sb_ws msb_asal ON msb_asal.id_so_det = (CASE WHEN form_cut_input_detail_output_logs.so_det_id_asal IS NOT NULL THEN form_cut_input_detail_output_logs.so_det_id_asal ELSE marker_detail_asal.so_det_id END)
                    WHERE
                        (form_cut_input_detail_output_logs.is_active IS NULL OR form_cut_input_detail_output_logs.is_active > 0)
                        AND form_cut_input_detail_output_logs.created_at BETWEEN '".$dateFrom." 00:00:00' AND '".$dateTo." 23:59:59'
                        AND form_cut_input_detail_output_logs.so_det_id_tujuan is null and form_cut_input_detail_output_logs.so_det_id_asal is null

                    UNION ALL

                    /* LOGS TUJUAN (IN) - Standard Form */
                    SELECT
                        form_cut_input_detail_output_logs.group_roll_asal AS group_roll,
                        form_tujuan.no_form AS no_form,
                        form_tujuan.no_cut AS no_cut,
                        COALESCE(DATE(form_tujuan.waktu_selesai), DATE(form_tujuan.waktu_mulai), DATE(form_tujuan.tgl_input)) AS tanggal_form,
                        UPPER(meja_tujuan.name) AS meja,
                        marker_tujuan.kode AS no_marker,
                        msb_tujuan.ws AS ws,
                        msb_tujuan.buyer AS buyer,
                        msb_tujuan.styleno AS styleno,
                        msb_tujuan.color AS color,
                        msb_tujuan.size AS size,
                        msb_tujuan.dest AS dest,
                        msb_tujuan.id_so_det AS msb_id_so_det,
                        marker_tujuan.panel AS panel,
                        0 AS total_out,
                        form_cut_input_detail_output_logs.qty_transfer AS total_in
                    FROM
                        form_cut_input_detail_output_logs
                        LEFT JOIN form_cut_input form_tujuan ON form_tujuan.id = form_cut_input_detail_output_logs.form_cut_input_id_tujuan
                        LEFT JOIN users meja_tujuan ON meja_tujuan.id = form_tujuan.no_meja
                        LEFT JOIN marker_input marker_tujuan ON marker_tujuan.id = form_tujuan.marker_id
                        LEFT JOIN marker_input_detail marker_detail_tujuan ON marker_detail_tujuan.marker_id = marker_tujuan.id AND marker_detail_tujuan.size = form_cut_input_detail_output_logs.size_tujuan
                        LEFT JOIN master_sb_ws msb_tujuan ON msb_tujuan.id_so_det = (CASE WHEN form_cut_input_detail_output_logs.so_det_id_tujuan IS NOT NULL THEN form_cut_input_detail_output_logs.so_det_id_tujuan ELSE marker_detail_tujuan.so_det_id END)
                    WHERE
                        (form_cut_input_detail_output_logs.is_active IS NULL OR form_cut_input_detail_output_logs.is_active > 0)
                        AND form_cut_input_detail_output_logs.created_at BETWEEN '".$dateFrom." 00:00:00' AND '".$dateTo." 23:59:59'
                        AND form_cut_input_detail_output_logs.so_det_id_tujuan is null and form_cut_input_detail_output_logs.so_det_id_asal is null

                    UNION ALL

                    /* LOGS ASAL (OUT) - Additional Stocker */
                    SELECT
                        form_cut_input_detail_output_logs.group_roll_asal AS group_roll,
                        form_asal.no_form AS no_form,
                        form_asal.no_cut AS no_cut,
                        COALESCE(DATE(form_asal.waktu_selesai), DATE(form_asal.waktu_mulai), DATE(form_asal.tgl_input)) AS tanggal_form,
                        UPPER(meja_asal.name) AS meja,
                        marker_asal.kode AS no_marker,
                        stocker_ws_additional_asal.act_costing_ws AS ws,
                        stocker_ws_additional_asal.buyer AS buyer,
                        stocker_ws_additional_asal.style AS styleno,
                        stocker_ws_additional_asal.color AS color,
                        msb_asal.size AS size,
                        msb_asal.dest AS dest,
                        msb_asal.id_so_det AS msb_id_so_det,
                        stocker_ws_additional_asal.panel AS panel,
                        form_cut_input_detail_output_logs.qty_transfer AS total_out,
                        0 AS total_in
                    FROM
                        form_cut_input_detail_output_logs
                        LEFT JOIN form_cut_input form_asal ON form_asal.id = form_cut_input_detail_output_logs.form_cut_input_id_asal
                        LEFT JOIN users meja_asal ON meja_asal.id = form_asal.no_meja
                        LEFT JOIN marker_input marker_asal ON marker_asal.id = form_asal.marker_id
                        LEFT JOIN marker_input_detail marker_detail_asal ON marker_detail_asal.marker_id = marker_asal.id AND marker_detail_asal.size = form_cut_input_detail_output_logs.size_asal
                        INNER JOIN stocker_ws_additional stocker_ws_additional_asal ON stocker_ws_additional_asal.form_cut_id = form_cut_input_detail_output_logs.form_cut_input_id_asal
                        INNER JOIN stocker_ws_additional_detail stocker_ws_additional_detail_asal ON stocker_ws_additional_detail_asal.stocker_additional_id = stocker_ws_additional_asal.id
                            AND stocker_ws_additional_detail_asal.size = marker_detail_asal.size
                        LEFT JOIN master_sb_ws msb_asal ON msb_asal.id_so_det = stocker_ws_additional_detail_asal.so_det_id
                    WHERE
                        (form_cut_input_detail_output_logs.is_active IS NULL OR form_cut_input_detail_output_logs.is_active > 0)
                        AND form_cut_input_detail_output_logs.created_at BETWEEN '".$dateFrom." 00:00:00' AND '".$dateTo." 23:59:59'
                        AND form_cut_input_detail_output_logs.so_det_id_tujuan is null and form_cut_input_detail_output_logs.so_det_id_asal is null

                    UNION ALL

                    /* LOGS TUJUAN (IN) - Additional Stocker */
                    SELECT
                        form_cut_input_detail_output_logs.group_roll_asal AS group_roll,
                        form_tujuan.no_form AS no_form,
                        form_tujuan.no_cut AS no_cut,
                        COALESCE(DATE(form_tujuan.waktu_selesai), DATE(form_tujuan.waktu_mulai), DATE(form_tujuan.tgl_input)) AS tanggal_form,
                        UPPER(meja_tujuan.name) AS meja,
                        marker_tujuan.kode AS no_marker,
                        stocker_ws_additional_tujuan.act_costing_ws AS ws,
                        stocker_ws_additional_tujuan.buyer AS buyer,
                        stocker_ws_additional_tujuan.style AS styleno,
                        stocker_ws_additional_tujuan.color AS color,
                        msb_tujuan.size AS size,
                        msb_tujuan.dest AS dest,
                        msb_tujuan.id_so_det AS msb_id_so_det,
                        stocker_ws_additional_tujuan.panel AS panel,
                        0 AS total_out,
                        form_cut_input_detail_output_logs.qty_transfer AS total_in
                    FROM
                        form_cut_input_detail_output_logs
                        LEFT JOIN form_cut_input form_tujuan ON form_tujuan.id = form_cut_input_detail_output_logs.form_cut_input_id_tujuan
                        LEFT JOIN users meja_tujuan ON meja_tujuan.id = form_tujuan.no_meja
                        LEFT JOIN marker_input marker_tujuan ON marker_tujuan.id = form_tujuan.marker_id
                        LEFT JOIN marker_input_detail marker_detail_tujuan ON marker_detail_tujuan.marker_id = marker_tujuan.id AND marker_detail_tujuan.size = form_cut_input_detail_output_logs.size_tujuan
                        INNER JOIN stocker_ws_additional stocker_ws_additional_tujuan ON stocker_ws_additional_tujuan.form_cut_id = form_cut_input_detail_output_logs.form_cut_input_id_tujuan
                        INNER JOIN stocker_ws_additional_detail stocker_ws_additional_detail_tujuan ON stocker_ws_additional_detail_tujuan.stocker_additional_id = stocker_ws_additional_tujuan.id
                            AND stocker_ws_additional_detail_tujuan.size = marker_detail_tujuan.size
                        LEFT JOIN master_sb_ws msb_tujuan ON msb_tujuan.id_so_det = stocker_ws_additional_detail_tujuan.so_det_id
                    WHERE
                        (form_cut_input_detail_output_logs.is_active IS NULL OR form_cut_input_detail_output_logs.is_active > 0)
                        AND form_cut_input_detail_output_logs.created_at BETWEEN '".$dateFrom." 00:00:00' AND '".$dateTo." 23:59:59'
                        AND form_cut_input_detail_output_logs.so_det_id_tujuan is null and form_cut_input_detail_output_logs.so_det_id_asal is null

                    UNION ALL

                    /* LOGS ASAL (OUT) - Custom Case */
                    SELECT
                        form_cut_input_detail_output_logs.group_roll_asal AS group_roll,
                        form_asal.no_form AS no_form,
                        form_asal.no_cut AS no_cut,
                        COALESCE(DATE(form_asal.waktu_selesai), DATE(form_asal.waktu_mulai), DATE(form_asal.tgl_input)) AS tanggal_form,
                        UPPER(meja_asal.name) AS meja,
                        marker_asal.kode AS no_marker,
                        msb_asal.ws AS ws,
                        msb_asal.buyer AS buyer,
                        msb_asal.styleno AS styleno,
                        msb_asal.color AS color,
                        msb_asal.size AS size,
                        msb_asal.dest AS dest,
                        msb_asal.id_so_det AS msb_id_so_det,
                        marker_asal.panel AS panel,
                        form_cut_input_detail_output_logs.qty_transfer AS total_out,
                        0 AS total_in
                    FROM
                        form_cut_input_detail_output_logs
                        LEFT JOIN form_cut_input form_asal ON form_asal.id = form_cut_input_detail_output_logs.form_cut_input_id_asal
                        LEFT JOIN users meja_asal ON meja_asal.id = form_asal.no_meja
                        LEFT JOIN marker_input marker_asal ON marker_asal.id = form_asal.marker_id
                        LEFT JOIN marker_input_detail marker_detail_asal ON marker_detail_asal.marker_id = marker_asal.id AND marker_detail_asal.size = form_cut_input_detail_output_logs.size_asal
                        LEFT JOIN master_sb_ws msb_asal ON msb_asal.id_so_det = form_cut_input_detail_output_logs.so_det_id_asal
                    WHERE
                        (form_cut_input_detail_output_logs.is_active IS NULL OR form_cut_input_detail_output_logs.is_active > 0)
                        AND form_cut_input_detail_output_logs.created_at BETWEEN '".$dateFrom." 00:00:00' AND '".$dateTo." 23:59:59'
                        AND (form_cut_input_detail_output_logs.so_det_id_asal > 0 OR form_cut_input_detail_output_logs.so_det_id_tujuan > 0)

                    UNION ALL

                    /* LOGS TUJUAN (IN) - Custom Case */
                    SELECT
                        form_cut_input_detail_output_logs.group_roll_asal AS group_roll,
                        form_tujuan.no_form AS no_form,
                        form_tujuan.no_cut AS no_cut,
                        COALESCE(DATE(form_tujuan.waktu_selesai), DATE(form_tujuan.waktu_mulai), DATE(form_tujuan.tgl_input)) AS tanggal_form,
                        UPPER(meja_tujuan.name) AS meja,
                        marker_tujuan.kode AS no_marker,
                        msb_tujuan.ws AS ws,
                        msb_tujuan.buyer AS buyer,
                        msb_tujuan.styleno AS styleno,
                        msb_tujuan.color AS color,
                        msb_tujuan.size AS size,
                        msb_tujuan.dest AS dest,
                        msb_tujuan.id_so_det AS msb_id_so_det,
                        marker_tujuan.panel AS panel,
                        0 AS total_out,
                        form_cut_input_detail_output_logs.qty_transfer AS total_in
                    FROM
                        form_cut_input_detail_output_logs
                        LEFT JOIN form_cut_input form_tujuan ON form_tujuan.id = form_cut_input_detail_output_logs.form_cut_input_id_tujuan
                        LEFT JOIN users meja_tujuan ON meja_tujuan.id = form_tujuan.no_meja
                        LEFT JOIN marker_input marker_tujuan ON marker_tujuan.id = form_tujuan.marker_id
                        LEFT JOIN marker_input_detail marker_detail_tujuan ON marker_detail_tujuan.marker_id = marker_tujuan.id AND marker_detail_tujuan.size = form_cut_input_detail_output_logs.size_tujuan
                        LEFT JOIN master_sb_ws msb_tujuan ON msb_tujuan.id_so_det = form_cut_input_detail_output_logs.so_det_id_tujuan
                    WHERE
                        (form_cut_input_detail_output_logs.is_active IS NULL OR form_cut_input_detail_output_logs.is_active > 0)
                        AND form_cut_input_detail_output_logs.created_at BETWEEN '".$dateFrom." 00:00:00' AND '".$dateTo." 23:59:59'
                        AND (form_cut_input_detail_output_logs.so_det_id_asal > 0 OR form_cut_input_detail_output_logs.so_det_id_tujuan > 0)
                ) log_data
                GROUP BY
                    tanggal_form,
                    meja,
                    ws,
                    buyer,
                    styleno,
                    color,
                    msb_id_so_det,
                    size,
                    dest,
                    group_roll,
                    no_cut,
                    no_form,
                    no_marker,
                    panel
            ) cutting
            GROUP BY
                tanggal,
                meja,
                worksheet,
                buyer,
                color,
                style,
                id_so_det,
                size,
                dest,
                size_dest,
                group_roll,
                lot,
                no_cut,
                no_form,
                no_marker,
                panel,
                max_group,
                group_stocker
            ORDER BY
                tanggal desc,
                meja,
                worksheet,
                style,
                color,
                panel,
                id_so_det,
                group_stocker
        ");

        // Calculate total qty
        $totalQtyAwal = 0;
        $totalQtyAdditional = 0;
        $totalQtyModifySize = 0;
        $totalSwitchingOut = 0;
        $totalSwitchingIn = 0;
        $totalQty = 0;
        foreach ($data as $d) {
            $totalQtyAwal += $d->qty_awal;
            $totalQtyAdditional += $d->qty_additional;
            $totalQtyModifySize += $d->qty_modify_size;
            $totalSwitchingOut += $d->qty_switching_out;
            $totalSwitchingIn += $d->qty_switching_in;
            $totalQty += $d->qty;
        }

        // Create Excel file using FastExcel
        $excel = FastExcel::create('data');
        $sheet = $excel->getSheet();

        // Empty row
        $sheet->writeRow([]);

        // Date Range row
        $sheet->writeTo('B2', 'Dari : ' . $dateFrom);
        $sheet->writeTo('C2', 'Sampai : ' . $dateTo);
        $sheet->writeRow([]);

        // Empty row
        $sheet->writeRow([]);

        // Header row
        $headerStyle = [
            'background' => '#505154',
            'color' => '#FBFBFB',
            'font-weight' => 'bold',
        ];

        $headers = ['TANGGAL', 'MEJA', 'WORKSHEET', 'BUYER', 'STYLE', 'COLOR', 'SIZE', 'DESTINATION', 'GROUP', 'LOT', 'CUT NUMBER', 'NO FORM', 'NO MARKER', 'PANEL', 'QTY FORM', 'QTY ADDITIONAL', 'QTY MODIFY SIZE', 'SWITCHING OUT', 'SWITCHING IN', 'QTY AKTUAL'];
        foreach ($headers as $index => $header) {
            $col = chr(65 + $index); // A=65, B=66, etc.
            $sheet->writeTo($col . '4', $header)
                ->applyFontStyleBold()
                ->applyBgColor('#505154')
                ->applyTextColor('#FBFBFB')
                ->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        }

        // Data rows
        $rowNum = 5;
        collect($data)->chunk(1000)->each(function ($rows) use ($sheet, &$rowNum) {
            foreach ($rows as $row) {
                $rowArr = [
                    $row->tanggal ?? "-",
                    $row->meja ?? "-",
                    $row->worksheet ?? "-",
                    $row->buyer ?? "-",
                    $row->style ?? "-",
                    $row->color ?? "-",
                    $row->size ?? "-",
                    $row->dest ?? "-",
                    $row->group_roll ?? "-",
                    $row->lot ?? "-",
                    $row->no_cut ?? "-",
                    $row->no_form ?? "-",
                    $row->no_marker ?? "-",
                    (string) $row->panel ?: "-",
                    $row->qty_awal ?? 0,
                    $row->qty_additional ?? 0,
                    intval($row->qty_modify_size ?? 0),
                    intval($row->qty_switching_out ?? 0),
                    intval($row->qty_switching_in ?? 0),
                    $row->qty ?? 0,
                ];

                $sheet->writeRow($rowArr)->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                $rowNum++;
            }
        });

        // Total row
        $sheet->writeTo('A' . ($rowNum), 'TOTAL', ['text-align' => 'right', 'font-weight' => 'bold'])->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->mergeCells('A' . ($rowNum) . ':N' . ($rowNum));
        $sheet->writeTo('O' . ($rowNum), $totalQtyAwal, ['font-weight' => 'bold'])->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('P' . ($rowNum), $totalQtyAdditional, ['font-weight' => 'bold'])->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('Q' . ($rowNum), $totalQtyModifySize, ['font-weight' => 'bold'])->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('R' . ($rowNum), $totalSwitchingOut, ['font-weight' => 'bold'])->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('S' . ($rowNum), $totalSwitchingIn, ['font-weight' => 'bold'])->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('T' . ($rowNum), $totalQty, ['font-weight' => 'bold'])->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

        $filename = 'Laporan_pemakaian_cutting_' . $dateFrom . '_to_' . $dateTo . '.xlsx';

        return $excel->download($filename);
    }

    public function exportExcelPartDetail(Request $request)
    {
        ini_set('memory_limit', '1024M');
        ini_set('max_execution_time', '3600');

        $dateFrom = $request->dateFrom ? $request->dateFrom : date('Y-m-d');
        $dateTo = $request->dateTo ? $request->dateTo : date('Y-m-d');

        $data = DB::select("
            SELECT
                cutting.tanggal,
                cutting.meja,
                cutting.worksheet,
                cutting.buyer,
                cutting.color,
                cutting.style,
                cutting.id_so_det,
                cutting.size,
                cutting.dest,
                cutting.size_dest,
                cutting.group_roll,
                cutting.lot,
                cutting.no_cut,
                cutting.no_form,
                cutting.no_marker,
                cutting.panel,
                part.panel_status,
                master_part.nama_part,
                COALESCE(pcust.set_part_status, COALESCE(part_detail.part_status_notes, part_detail.part_status)) part_status,
                cutting.max_group,
                cutting.group_stocker,
                SUM(cutting.qty_awal) qty_awal,
                SUM(cutting.qty_additional) qty_additional,
                SUM(cutting.qty_modify_size) qty_modify_size,
                SUM(cutting.switching_out) qty_switching_out,
                SUM(cutting.switching_in) qty_switching_in,
                SUM(cutting.qty - cutting.switching_out + cutting.switching_in) qty
            FROM
            (
                SELECT
                    COALESCE(DATE(form_cut_input.waktu_selesai), DATE(form_cut_input.waktu_mulai), DATE(form_cut_input.tgl_input)) tanggal,
                    UPPER(meja.name) meja,
                    master_sb_ws.ws worksheet,
                    master_sb_ws.buyer,
                    master_sb_ws.styleno style,
                    master_sb_ws.color,
                    master_sb_ws.id_so_det,
                    COALESCE(master_sb_ws.size, marker_input_detail.size) AS size,
                    master_sb_ws.dest,
                    (CASE WHEN master_sb_ws.dest IS NOT NULL AND master_sb_ws.dest != '-' THEN CONCAT(master_sb_ws.size, ' - ', master_sb_ws.dest) ELSE marker_input_detail.size END) size_dest,
                    form_cut_input_detail.group_roll,
                    form_cut_input_detail.lot,
                    form_cut_input.no_cut,
                    form_cut_input.no_form,
                    marker_input.kode no_marker,
                    marker_input.panel,
                    similar.max_group,
                    form_cut_input_detail.group_stocker,
                    COALESCE(modify_size_qty.difference_qty, 0),
                    COALESCE(modify_size_qty.modified_qty, 0),
                    ( COALESCE ( marker_input_detail.ratio, 0 ) * COALESCE ( form_cut_input_detail.total_lembar, 0 ) ) qty_awal,
                    0 as qty_additional,
                    (COALESCE(modify_size_qty.difference_qty, 0)) qty_modify_size,
                    0 AS switching_out,
                    0 AS switching_in,
                    ( COALESCE ( marker_input_detail.ratio, 0 ) * COALESCE ( form_cut_input_detail.total_lembar, 0 ) ) + COALESCE ( modify_size_qty.difference_qty, 0 ) qty
                FROM
                    form_cut_input
                    LEFT JOIN (
                        SELECT
                            form_cut_id,
                            no_form_cut_input,
                            group_roll,
                            group_stocker,
                            lot,
                            SUM( lembar_gelaran ) total_lembar
                        FROM
                            form_cut_input_detail
                        WHERE
                            (status != 'not complete' and status != 'extension')
                        GROUP BY
                            form_cut_id,
                            group_roll
                    ) form_cut_input_detail ON form_cut_input_detail.form_cut_id = form_cut_input.id
                    LEFT JOIN (
                        SELECT
                            form_cut_id,
                            MAX(group_stocker) max_group
                        FROM
                            form_cut_input_detail
                        WHERE
                            (status != 'not complete' and status != 'extension')
                        GROUP BY
                            form_cut_id
                    ) similar ON similar.form_cut_id = form_cut_input_detail.form_cut_id
                    LEFT JOIN users as meja on meja.id = form_cut_input.no_meja
                    LEFT JOIN marker_input ON marker_input.kode = form_cut_input.id_marker
                    LEFT JOIN marker_input_detail ON marker_input_detail.marker_id = marker_input.id
                    LEFT JOIN (
                        SELECT
                            modify_size_qty.form_cut_id, modify_size_qty.so_det_id, master_sb_ws.size, form_cut_input_detail.group_roll,
                            SUM(modify_size_qty.difference_qty) difference_qty,
                            SUM(modify_size_qty.original_qty) original_qty,
                            SUM(modify_size_qty.modified_qty) modified_qty
                        FROM
                            modify_size_qty
                            LEFT JOIN form_cut_input ON form_cut_input.id = modify_size_qty.form_cut_id
                            LEFT JOIN (select form_cut_id, group_stocker, group_roll from form_cut_input_detail group by form_cut_id, group_stocker) form_cut_input_detail
                                ON form_cut_input_detail.group_stocker = modify_size_qty.group_stocker and form_cut_input_detail.form_cut_id = form_cut_input.id
                            LEFT JOIN master_sb_ws ON master_sb_ws.id_so_det = modify_size_qty.so_det_id
                        WHERE
                            COALESCE ( DATE( form_cut_input.waktu_selesai ), DATE( form_cut_input.waktu_mulai ), DATE( form_cut_input.tgl_input )) >= '".$dateFrom."'
                            AND COALESCE ( DATE( form_cut_input.waktu_selesai ), DATE( form_cut_input.waktu_mulai ), DATE( form_cut_input.tgl_input )) <= '".$dateTo."'
                        group by
                            modify_size_qty.form_cut_id,
                            modify_size_qty.so_det_id,
                            form_cut_input_detail.group_roll
                    ) modify_size_qty ON modify_size_qty.form_cut_id = form_cut_input.id
                        AND modify_size_qty.so_det_id = marker_input_detail.so_det_id
                        AND (form_cut_input_detail.group_roll = modify_size_qty.group_roll)
                    LEFT JOIN master_sb_ws ON master_sb_ws.id_so_det = marker_input_detail.so_det_id
                    LEFT JOIN form_cut_input_detail_output
                        ON form_cut_input_detail_output.form_cut_input_id = form_cut_input.id
                        AND form_cut_input_detail_output.marker_input_detail_id = marker_input_detail.id
                        AND form_cut_input_detail_output.group_roll = form_cut_input_detail.group_roll
                WHERE
                    form_cut_input.status = 'SELESAI PENGERJAAN' and
                    COALESCE(DATE(form_cut_input.waktu_selesai), DATE(form_cut_input.waktu_mulai), DATE(form_cut_input.tgl_input)) between '".$dateFrom."' and '".$dateTo."' and
                    (marker_input_detail.ratio > 0 OR (similar.max_group = form_cut_input_detail.group_stocker AND modify_size_qty.difference_qty > 0))
                GROUP BY
                    form_cut_input.id,
                    form_cut_input_detail.group_roll,
                    marker_input_detail.id
                UNION ALL
                SELECT
                    DATE(form_cut_piece.waktu_selesai) tanggal,
                    '-' meja,
                    master_sb_ws.ws worksheet,
                    master_sb_ws.buyer,
                    master_sb_ws.styleno style,
                    master_sb_ws.color,
                    master_sb_ws.id_so_det,
                    COALESCE(master_sb_ws.size, form_cut_piece_detail_size.size) AS size,
                    master_sb_ws.dest,
                    (CASE WHEN master_sb_ws.dest IS NOT NULL AND master_sb_ws.dest != '-' THEN CONCAT(master_sb_ws.size, ' - ', master_sb_ws.dest) ELSE form_cut_piece_detail_size.size END) size_dest,
                    form_cut_piece_detail.group_roll,
                    form_cut_piece_detail.lot,
                    form_cut_piece.no_cut,
                    form_cut_piece.no_form,
                    '-' no_marker,
                    form_cut_piece.panel,
                    '-' max_group,
                    form_cut_piece_detail.group_stocker,
                    null,
                    null,
                    SUM(CASE WHEN form_cut_piece.waktu_selesai < '2026-05-01 00:00:00' THEN form_cut_piece_detail_size.qty ELSE form_cut_piece_detail_size.qty_aktual END) as qty_awal,
                    0 qty_additional,
                    0 qty_modify_size,
                    0 as switching_out,
                    0 as switching_in,
                    SUM(CASE WHEN form_cut_piece.waktu_selesai < '2026-05-01 00:00:00' THEN form_cut_piece_detail_size.qty ELSE form_cut_piece_detail_size.qty_aktual END) as qty
                FROM
                    form_cut_piece
                    LEFT JOIN form_cut_piece_detail ON form_cut_piece_detail.form_id = form_cut_piece.id
                    LEFT JOIN form_cut_piece_detail_size ON form_cut_piece_detail_size.form_detail_id = form_cut_piece_detail.id
                    LEFT JOIN master_sb_ws ON master_sb_ws.id_so_det = form_cut_piece_detail_size.so_det_id
                WHERE
                    DATE(form_cut_piece.waktu_selesai) between '".$dateFrom."' and '".$dateTo."' and
                    form_cut_piece_detail.status = 'complete' and form_cut_piece_detail.id not in (
                        7207
                    )
                GROUP BY
                    form_cut_piece.id,
                    form_cut_piece_detail.group_stocker,
                    form_cut_piece_detail_size.id
                UNION ALL
                SELECT
                    COALESCE(DATE(form_cut_input.waktu_selesai), DATE(form_cut_input.waktu_mulai), DATE(form_cut_input.tgl_input)) tanggal,
                    UPPER(meja.name) meja,
                    master_sb_ws.ws AS worksheet,
                    master_sb_ws.buyer,
                    master_sb_ws.styleno style,
                    master_sb_ws.color,
                    stocker_ws_additional_detail.so_det_id AS id_so_det,
                    COALESCE(master_sb_ws.size, stocker_ws_additional_detail.size) AS size,
                    master_sb_ws.dest,
                    (CASE WHEN master_sb_ws.dest IS NOT NULL AND master_sb_ws.dest != '-' THEN CONCAT(master_sb_ws.size, ' - ', master_sb_ws.dest) ELSE stocker_ws_additional_detail.size END) size_dest,
                    form_cut_input_detail.group_roll,
                    form_cut_input_detail.lot,
                    form_cut_input.no_cut,
                    form_cut_input.no_form,
                    marker_input.kode AS no_marker,
                    stocker_ws_additional.panel,
                    similar.max_group,
                    form_cut_input_detail.group_stocker,
                    COALESCE(modify_size_qty.difference_qty, 0),
                    COALESCE(modify_size_qty.modified_qty, 0),
                    0 qty_awal,
                    ( COALESCE ( stocker_ws_additional_detail.ratio, 0 ) * COALESCE ( form_cut_input_detail.total_lembar, 0 ) ) qty_additional,
                    (COALESCE(modify_size_qty.difference_qty, 0)) qty_modify_size,
                    0 AS switching_out,
                    0 AS switching_in,
                    ( COALESCE ( stocker_ws_additional_detail.ratio, 0 ) * COALESCE ( form_cut_input_detail.total_lembar, 0 ) ) + COALESCE ( modify_size_qty.difference_qty, 0 ) qty
                FROM laravel_nds.form_cut_input
                LEFT JOIN laravel_nds.stocker_ws_additional ON stocker_ws_additional.form_cut_id = form_cut_input.id
                LEFT JOIN laravel_nds.stocker_ws_additional_detail ON stocker_ws_additional_detail.stocker_additional_id = stocker_ws_additional.id
                LEFT JOIN laravel_nds.users AS meja ON meja.id = form_cut_input.no_meja
                LEFT JOIN laravel_nds.marker_input ON marker_input.kode = form_cut_input.id_marker
                LEFT JOIN laravel_nds.marker_input_detail ON marker_input_detail.marker_id = marker_input.id AND marker_input_detail.size = stocker_ws_additional_detail.size
                LEFT JOIN (
                    SELECT
                            form_cut_id,
                            no_form_cut_input,
                            group_roll,
                            group_stocker,
                            lot,
                            SUM( lembar_gelaran ) total_lembar
                    FROM
                            laravel_nds.form_cut_input_detail
                    WHERE
                            (status != 'not complete' and status != 'extension')
                    GROUP BY
                            form_cut_id,
                            group_roll
                ) form_cut_input_detail ON form_cut_input_detail.form_cut_id = form_cut_input.id
                LEFT JOIN (
                    SELECT
                        form_cut_id,
                        MAX(group_stocker) AS max_group
                    FROM laravel_nds.form_cut_input_detail
                    WHERE status NOT IN ('not complete', 'extension')
                    GROUP BY form_cut_id
                ) AS similar ON similar.form_cut_id = form_cut_input_detail.form_cut_id
                LEFT JOIN (
                    SELECT
                        modify_size_qty.form_cut_id, modify_size_qty.so_det_id, master_sb_ws.size, form_cut_input_detail.group_roll,
                        SUM(modify_size_qty.difference_qty) difference_qty,
                        SUM(modify_size_qty.original_qty) original_qty,
                        SUM(modify_size_qty.modified_qty) modified_qty
                    FROM
                        modify_size_qty
                        LEFT JOIN form_cut_input ON form_cut_input.id = modify_size_qty.form_cut_id
                        LEFT JOIN (select form_cut_id, group_stocker, group_roll from form_cut_input_detail group by form_cut_id, group_stocker) form_cut_input_detail
                            ON form_cut_input_detail.group_stocker = modify_size_qty.group_stocker and form_cut_input_detail.form_cut_id = form_cut_input.id
                        LEFT JOIN master_sb_ws ON master_sb_ws.id_so_det = modify_size_qty.so_det_id
                    WHERE
                        COALESCE ( DATE( form_cut_input.waktu_selesai ), DATE( form_cut_input.waktu_mulai ), DATE( form_cut_input.tgl_input )) >= '".$dateFrom."'
                        AND COALESCE ( DATE( form_cut_input.waktu_selesai ), DATE( form_cut_input.waktu_mulai ), DATE( form_cut_input.tgl_input )) <= '".$dateTo."'
                    group by
                        modify_size_qty.form_cut_id,
                        modify_size_qty.so_det_id,
                        form_cut_input_detail.group_roll
                ) modify_size_qty ON modify_size_qty.form_cut_id = form_cut_input.id
                    AND modify_size_qty.so_det_id = marker_input_detail.so_det_id
                    AND (form_cut_input_detail.group_roll = modify_size_qty.group_roll)
                LEFT JOIN master_sb_ws ON master_sb_ws.id_so_det = stocker_ws_additional_detail.so_det_id
                LEFT JOIN form_cut_input_detail_output
                    ON form_cut_input_detail_output.form_cut_input_id = form_cut_input.id
                    AND form_cut_input_detail_output.marker_input_detail_id = marker_input_detail.id
                    AND form_cut_input_detail_output.group_roll = form_cut_input_detail.group_roll
                WHERE
                    COALESCE(DATE(form_cut_input.waktu_selesai), DATE(form_cut_input.waktu_mulai), DATE(form_cut_input.tgl_input)) between '".$dateFrom."' and '".$dateTo."'
                    AND form_cut_input.status = 'SELESAI PENGERJAAN'
                    AND (
                        stocker_ws_additional_detail.ratio > 0
                        OR modify_size_qty.difference_qty != 0
                    )
                GROUP BY
                    form_cut_input.id,
                    form_cut_input_detail.group_roll,
                    stocker_ws_additional_detail.id
                UNION ALL
                SELECT
                    form_cut_reject.tanggal,
                    '-' meja,
                    master_sb_ws.ws worksheet,
                    master_sb_ws.buyer,
                    master_sb_ws.styleno style,
                    master_sb_ws.color,
                    master_sb_ws.id_so_det,
                    COALESCE(master_sb_ws.size, form_cut_reject_detail.size) AS size,
                    master_sb_ws.dest,
                    (CASE WHEN master_sb_ws.dest IS NOT NULL AND master_sb_ws.dest != '-' THEN CONCAT(master_sb_ws.size, ' - ', master_sb_ws.dest) ELSE form_cut_reject_detail.size END) size_dest,
                    null group_roll,
                    null lot,
                    null no_cut,
                    form_cut_reject.no_form,
                    '-' no_marker,
                    form_cut_reject.panel,
                    '-' max_group,
                    null group_stocker,
                    null,
                    null,
                    SUM(form_cut_reject_detail.qty) as qty_awal,
                    0 qty_additional,
                    0 qty_modify_size,
                    0 as switching_out,
                    0 as switching_in,
                    SUM(form_cut_reject_detail.qty) as qty
                FROM
                    form_cut_reject
                    LEFT JOIN form_cut_reject_detail ON form_cut_reject_detail.form_id = form_cut_reject.id
                    LEFT JOIN master_sb_ws ON master_sb_ws.id_so_det = form_cut_reject_detail.so_det_id
                WHERE
                    form_cut_reject.tanggal between '".$dateFrom."' and '".$dateTo."' and
                    form_cut_reject.tanggal > '2026-04-30' and
                    form_cut_reject_detail.qty > 0
                GROUP BY
                    form_cut_reject.id,
                    form_cut_reject_detail.so_det_id


                UNION ALL

                /* Switching: kolom disamakan dengan union di atas, part di-join di luar subquery */
                SELECT
                    tanggal_form AS tanggal,
                    meja,
                    ws AS worksheet,
                    buyer,
                    styleno AS style,
                    color,
                    msb_id_so_det AS id_so_det,
                    size,
                    dest,
                    (CASE WHEN dest IS NOT NULL AND dest != '-' THEN CONCAT(size, ' - ', dest) ELSE size END) size_dest,
                    group_roll,
                    NULL AS lot,
                    no_cut,
                    no_form,
                    no_marker,
                    panel,
                    '-' AS max_group,
                    NULL AS group_stocker,
                    NULL AS difference_qty,
                    NULL AS modified_qty,
                    0 AS qty_awal,
                    0 AS qty_additional,
                    0 AS qty_modify_size,
                    SUM(total_out) AS switching_out,
                    SUM(total_in) AS switching_in,
                    0 AS qty
                FROM (
                    /* LOGS ASAL (OUT) - Standard Form */
                    SELECT
                        form_cut_input_detail_output_logs.group_roll_asal AS group_roll,
                        form_asal.no_form AS no_form,
                        form_asal.no_cut AS no_cut,
                        COALESCE(DATE(form_asal.waktu_selesai), DATE(form_asal.waktu_mulai), DATE(form_asal.tgl_input)) AS tanggal_form,
                        UPPER(meja_asal.name) AS meja,
                        marker_asal.kode AS no_marker,
                        msb_asal.ws AS ws,
                        msb_asal.buyer AS buyer,
                        msb_asal.styleno AS styleno,
                        msb_asal.color AS color,
                        msb_asal.size AS size,
                        msb_asal.dest AS dest,
                        msb_asal.id_so_det AS msb_id_so_det,
                        marker_asal.panel AS panel,
                        form_cut_input_detail_output_logs.qty_transfer AS total_out,
                        0 AS total_in
                    FROM
                        form_cut_input_detail_output_logs
                        LEFT JOIN form_cut_input form_asal ON form_asal.id = form_cut_input_detail_output_logs.form_cut_input_id_asal
                        LEFT JOIN users meja_asal ON meja_asal.id = form_asal.no_meja
                        LEFT JOIN marker_input marker_asal ON marker_asal.id = form_asal.marker_id
                        LEFT JOIN marker_input_detail marker_detail_asal ON marker_detail_asal.marker_id = marker_asal.id AND marker_detail_asal.size = form_cut_input_detail_output_logs.size_asal
                        LEFT JOIN master_sb_ws msb_asal ON msb_asal.id_so_det = (CASE WHEN form_cut_input_detail_output_logs.so_det_id_asal IS NOT NULL THEN form_cut_input_detail_output_logs.so_det_id_asal ELSE marker_detail_asal.so_det_id END)
                    WHERE
                        (form_cut_input_detail_output_logs.is_active IS NULL OR form_cut_input_detail_output_logs.is_active > 0)
                        AND form_cut_input_detail_output_logs.created_at BETWEEN '".$dateFrom." 00:00:00' AND '".$dateTo." 23:59:59'
                        AND form_cut_input_detail_output_logs.so_det_id_tujuan is null and form_cut_input_detail_output_logs.so_det_id_asal is null

                    UNION ALL

                    /* LOGS TUJUAN (IN) - Standard Form */
                    SELECT
                        form_cut_input_detail_output_logs.group_roll_asal AS group_roll,
                        form_tujuan.no_form AS no_form,
                        form_tujuan.no_cut AS no_cut,
                        COALESCE(DATE(form_tujuan.waktu_selesai), DATE(form_tujuan.waktu_mulai), DATE(form_tujuan.tgl_input)) AS tanggal_form,
                        UPPER(meja_tujuan.name) AS meja,
                        marker_tujuan.kode AS no_marker,
                        msb_tujuan.ws AS ws,
                        msb_tujuan.buyer AS buyer,
                        msb_tujuan.styleno AS styleno,
                        msb_tujuan.color AS color,
                        msb_tujuan.size AS size,
                        msb_tujuan.dest AS dest,
                        msb_tujuan.id_so_det AS msb_id_so_det,
                        marker_tujuan.panel AS panel,
                        0 AS total_out,
                        form_cut_input_detail_output_logs.qty_transfer AS total_in
                    FROM
                        form_cut_input_detail_output_logs
                        LEFT JOIN form_cut_input form_tujuan ON form_tujuan.id = form_cut_input_detail_output_logs.form_cut_input_id_tujuan
                        LEFT JOIN users meja_tujuan ON meja_tujuan.id = form_tujuan.no_meja
                        LEFT JOIN marker_input marker_tujuan ON marker_tujuan.id = form_tujuan.marker_id
                        LEFT JOIN marker_input_detail marker_detail_tujuan ON marker_detail_tujuan.marker_id = marker_tujuan.id AND marker_detail_tujuan.size = form_cut_input_detail_output_logs.size_tujuan
                        LEFT JOIN master_sb_ws msb_tujuan ON msb_tujuan.id_so_det = (CASE WHEN form_cut_input_detail_output_logs.so_det_id_tujuan IS NOT NULL THEN form_cut_input_detail_output_logs.so_det_id_tujuan ELSE marker_detail_tujuan.so_det_id END)
                    WHERE
                        (form_cut_input_detail_output_logs.is_active IS NULL OR form_cut_input_detail_output_logs.is_active > 0)
                        AND form_cut_input_detail_output_logs.created_at BETWEEN '".$dateFrom." 00:00:00' AND '".$dateTo." 23:59:59'
                        AND form_cut_input_detail_output_logs.so_det_id_tujuan is null and form_cut_input_detail_output_logs.so_det_id_asal is null

                    UNION ALL

                    /* LOGS ASAL (OUT) - Additional Stocker */
                    SELECT
                        form_cut_input_detail_output_logs.group_roll_asal AS group_roll,
                        form_asal.no_form AS no_form,
                        form_asal.no_cut AS no_cut,
                        COALESCE(DATE(form_asal.waktu_selesai), DATE(form_asal.waktu_mulai), DATE(form_asal.tgl_input)) AS tanggal_form,
                        UPPER(meja_asal.name) AS meja,
                        marker_asal.kode AS no_marker,
                        stocker_ws_additional_asal.act_costing_ws AS ws,
                        stocker_ws_additional_asal.buyer AS buyer,
                        stocker_ws_additional_asal.style AS styleno,
                        stocker_ws_additional_asal.color AS color,
                        msb_asal.size AS size,
                        msb_asal.dest AS dest,
                        msb_asal.id_so_det AS msb_id_so_det,
                        stocker_ws_additional_asal.panel AS panel,
                        form_cut_input_detail_output_logs.qty_transfer AS total_out,
                        0 AS total_in
                    FROM
                        form_cut_input_detail_output_logs
                        LEFT JOIN form_cut_input form_asal ON form_asal.id = form_cut_input_detail_output_logs.form_cut_input_id_asal
                        LEFT JOIN users meja_asal ON meja_asal.id = form_asal.no_meja
                        LEFT JOIN marker_input marker_asal ON marker_asal.id = form_asal.marker_id
                        LEFT JOIN marker_input_detail marker_detail_asal ON marker_detail_asal.marker_id = marker_asal.id AND marker_detail_asal.size = form_cut_input_detail_output_logs.size_asal
                        INNER JOIN stocker_ws_additional stocker_ws_additional_asal ON stocker_ws_additional_asal.form_cut_id = form_cut_input_detail_output_logs.form_cut_input_id_asal
                        INNER JOIN stocker_ws_additional_detail stocker_ws_additional_detail_asal ON stocker_ws_additional_detail_asal.stocker_additional_id = stocker_ws_additional_asal.id
                            AND stocker_ws_additional_detail_asal.size = marker_detail_asal.size
                        LEFT JOIN master_sb_ws msb_asal ON msb_asal.id_so_det = stocker_ws_additional_detail_asal.so_det_id
                    WHERE
                        (form_cut_input_detail_output_logs.is_active IS NULL OR form_cut_input_detail_output_logs.is_active > 0)
                        AND form_cut_input_detail_output_logs.created_at BETWEEN '".$dateFrom." 00:00:00' AND '".$dateTo." 23:59:59'
                        AND form_cut_input_detail_output_logs.so_det_id_tujuan is null and form_cut_input_detail_output_logs.so_det_id_asal is null

                    UNION ALL

                    /* LOGS TUJUAN (IN) - Additional Stocker */
                    SELECT
                        form_cut_input_detail_output_logs.group_roll_asal AS group_roll,
                        form_tujuan.no_form AS no_form,
                        form_tujuan.no_cut AS no_cut,
                        COALESCE(DATE(form_tujuan.waktu_selesai), DATE(form_tujuan.waktu_mulai), DATE(form_tujuan.tgl_input)) AS tanggal_form,
                        UPPER(meja_tujuan.name) AS meja,
                        marker_tujuan.kode AS no_marker,
                        stocker_ws_additional_tujuan.act_costing_ws AS ws,
                        stocker_ws_additional_tujuan.buyer AS buyer,
                        stocker_ws_additional_tujuan.style AS styleno,
                        stocker_ws_additional_tujuan.color AS color,
                        msb_tujuan.size AS size,
                        msb_tujuan.dest AS dest,
                        msb_tujuan.id_so_det AS msb_id_so_det,
                        stocker_ws_additional_tujuan.panel AS panel,
                        0 AS total_out,
                        form_cut_input_detail_output_logs.qty_transfer AS total_in
                    FROM
                        form_cut_input_detail_output_logs
                        LEFT JOIN form_cut_input form_tujuan ON form_tujuan.id = form_cut_input_detail_output_logs.form_cut_input_id_tujuan
                        LEFT JOIN users meja_tujuan ON meja_tujuan.id = form_tujuan.no_meja
                        LEFT JOIN marker_input marker_tujuan ON marker_tujuan.id = form_tujuan.marker_id
                        LEFT JOIN marker_input_detail marker_detail_tujuan ON marker_detail_tujuan.marker_id = marker_tujuan.id AND marker_detail_tujuan.size = form_cut_input_detail_output_logs.size_tujuan
                        INNER JOIN stocker_ws_additional stocker_ws_additional_tujuan ON stocker_ws_additional_tujuan.form_cut_id = form_cut_input_detail_output_logs.form_cut_input_id_tujuan
                        INNER JOIN stocker_ws_additional_detail stocker_ws_additional_detail_tujuan ON stocker_ws_additional_detail_tujuan.stocker_additional_id = stocker_ws_additional_tujuan.id
                            AND stocker_ws_additional_detail_tujuan.size = marker_detail_tujuan.size
                        LEFT JOIN master_sb_ws msb_tujuan ON msb_tujuan.id_so_det = stocker_ws_additional_detail_tujuan.so_det_id
                    WHERE
                        (form_cut_input_detail_output_logs.is_active IS NULL OR form_cut_input_detail_output_logs.is_active > 0)
                        AND form_cut_input_detail_output_logs.created_at BETWEEN '".$dateFrom." 00:00:00' AND '".$dateTo." 23:59:59'
                        AND form_cut_input_detail_output_logs.so_det_id_tujuan is null and form_cut_input_detail_output_logs.so_det_id_asal is null

                    UNION ALL

                    /* LOGS ASAL (OUT) - Custom Case */
                    SELECT
                        form_cut_input_detail_output_logs.group_roll_asal AS group_roll,
                        form_asal.no_form AS no_form,
                        form_asal.no_cut AS no_cut,
                        COALESCE(DATE(form_asal.waktu_selesai), DATE(form_asal.waktu_mulai), DATE(form_asal.tgl_input)) AS tanggal_form,
                        UPPER(meja_asal.name) AS meja,
                        marker_asal.kode AS no_marker,
                        msb_asal.ws AS ws,
                        msb_asal.buyer AS buyer,
                        msb_asal.styleno AS styleno,
                        msb_asal.color AS color,
                        msb_asal.size AS size,
                        msb_asal.dest AS dest,
                        msb_asal.id_so_det AS msb_id_so_det,
                        marker_asal.panel AS panel,
                        form_cut_input_detail_output_logs.qty_transfer AS total_out,
                        0 AS total_in
                    FROM
                        form_cut_input_detail_output_logs
                        LEFT JOIN form_cut_input form_asal ON form_asal.id = form_cut_input_detail_output_logs.form_cut_input_id_asal
                        LEFT JOIN users meja_asal ON meja_asal.id = form_asal.no_meja
                        LEFT JOIN marker_input marker_asal ON marker_asal.id = form_asal.marker_id
                        LEFT JOIN marker_input_detail marker_detail_asal ON marker_detail_asal.marker_id = marker_asal.id AND marker_detail_asal.size = form_cut_input_detail_output_logs.size_asal
                        LEFT JOIN master_sb_ws msb_asal ON msb_asal.id_so_det = form_cut_input_detail_output_logs.so_det_id_asal
                    WHERE
                        (form_cut_input_detail_output_logs.is_active IS NULL OR form_cut_input_detail_output_logs.is_active > 0)
                        AND form_cut_input_detail_output_logs.created_at BETWEEN '".$dateFrom." 00:00:00' AND '".$dateTo." 23:59:59'
                        AND (form_cut_input_detail_output_logs.so_det_id_asal > 0 OR form_cut_input_detail_output_logs.so_det_id_tujuan > 0)

                    UNION ALL

                    /* LOGS TUJUAN (IN) - Custom Case */
                    SELECT
                        form_cut_input_detail_output_logs.group_roll_asal AS group_roll,
                        form_tujuan.no_form AS no_form,
                        form_tujuan.no_cut AS no_cut,
                        COALESCE(DATE(form_tujuan.waktu_selesai), DATE(form_tujuan.waktu_mulai), DATE(form_tujuan.tgl_input)) AS tanggal_form,
                        UPPER(meja_tujuan.name) AS meja,
                        marker_tujuan.kode AS no_marker,
                        msb_tujuan.ws AS ws,
                        msb_tujuan.buyer AS buyer,
                        msb_tujuan.styleno AS styleno,
                        msb_tujuan.color AS color,
                        msb_tujuan.size AS size,
                        msb_tujuan.dest AS dest,
                        msb_tujuan.id_so_det AS msb_id_so_det,
                        marker_tujuan.panel AS panel,
                        0 AS total_out,
                        form_cut_input_detail_output_logs.qty_transfer AS total_in
                    FROM
                        form_cut_input_detail_output_logs
                        LEFT JOIN form_cut_input form_tujuan ON form_tujuan.id = form_cut_input_detail_output_logs.form_cut_input_id_tujuan
                        LEFT JOIN users meja_tujuan ON meja_tujuan.id = form_tujuan.no_meja
                        LEFT JOIN marker_input marker_tujuan ON marker_tujuan.id = form_tujuan.marker_id
                        LEFT JOIN marker_input_detail marker_detail_tujuan ON marker_detail_tujuan.marker_id = marker_tujuan.id AND marker_detail_tujuan.size = form_cut_input_detail_output_logs.size_tujuan
                        LEFT JOIN master_sb_ws msb_tujuan ON msb_tujuan.id_so_det = form_cut_input_detail_output_logs.so_det_id_tujuan
                    WHERE
                        (form_cut_input_detail_output_logs.is_active IS NULL OR form_cut_input_detail_output_logs.is_active > 0)
                        AND form_cut_input_detail_output_logs.created_at BETWEEN '".$dateFrom." 00:00:00' AND '".$dateTo." 23:59:59'
                        AND (form_cut_input_detail_output_logs.so_det_id_asal > 0 OR form_cut_input_detail_output_logs.so_det_id_tujuan > 0)
                ) log_data
                GROUP BY
                    tanggal_form,
                    meja,
                    ws,
                    buyer,
                    styleno,
                    color,
                    msb_id_so_det,
                    size,
                    dest,
                    group_roll,
                    no_cut,
                    no_form,
                    no_marker,
                    panel
            ) cutting
            LEFT JOIN part on part.act_costing_ws = cutting.worksheet and part.panel = cutting.panel
            LEFT JOIN part_detail on part_detail.part_id = part.id
            LEFT JOIN master_part on master_part.id = part_detail.master_part_id
            LEFT JOIN part_custom pcust ON pcust.part_id = part.id and pcust.part_detail_id = part_detail.id and pcust.color = cutting.color AND (CASE WHEN pcust.tanggal_berlaku IS NOT NULL THEN pcust.tanggal_berlaku <= cutting.tanggal ELSE 1=1 END)
            LEFT JOIN (
                -- part detail yang pertama kali dipakai oleh stocker manual SM-10112026 9:15 (injectan) tidak dihitung
                SELECT s.part_detail_id
                FROM stocker_input s
                INNER JOIN (
                    SELECT part_detail_id, MIN(id) min_id
                    FROM stocker_input
                    WHERE part_detail_id IN (SELECT part_detail_id FROM stocker_input WHERE notes = 'STOCKER MANUAL SM-10112026 9:15')
                    GROUP BY part_detail_id
                ) f ON f.min_id = s.id
                WHERE s.notes = 'STOCKER MANUAL SM-10112026 9:15'
            ) pd_manual ON pd_manual.part_detail_id = part_detail.id
            WHERE
                pd_manual.part_detail_id IS NULL AND
                (COALESCE(pcust.set_part_status, part_detail.part_status) != 'complement' OR COALESCE(pcust.set_part_status, part_detail.part_status) IS NULL) AND
                (CASE WHEN tanggal > '2026-09-30' THEN COALESCE(part_detail.status, 'active') = 'active' ELSE 1=1 END)
            GROUP BY
                tanggal,
                meja,
                worksheet,
                buyer,
                color,
                style,
                id_so_det,
                size,
                dest,
                size_dest,
                group_roll,
                lot,
                no_cut,
                no_form,
                no_marker,
                panel,
                nama_part
            ORDER BY
                tanggal desc,
                meja,
                worksheet,
                style,
                color,
                panel,
                id_so_det,
                group_stocker,
                nama_part
        ");

        // Calculate total qty
        $totalQtyAwal = 0;
        $totalQtyAdditional = 0;
        $totalQtyModifySize = 0;
        $totalSwitchingOut = 0;
        $totalSwitchingIn = 0;
        $totalQty = 0;
        foreach ($data as $d) {
            $totalQtyAwal += $d->qty_awal;
            $totalQtyAdditional += $d->qty_additional;
            $totalQtyModifySize += $d->qty_modify_size;
            $totalSwitchingOut += $d->qty_switching_out;
            $totalSwitchingIn += $d->qty_switching_in;
            $totalQty += $d->qty;
        }

        // Create Excel file using FastExcel
        $excel = FastExcel::create('data');
        $sheet = $excel->getSheet();

        // Empty row
        $sheet->writeRow([]);

        // Date Range row
        $sheet->writeTo('B2', 'Dari : ' . $dateFrom);
        $sheet->writeTo('C2', 'Sampai : ' . $dateTo);
        $sheet->writeRow([]);

        // Empty row
        $sheet->writeRow([]);

        // Header row
        $headerStyle = [
            'background' => '#505154',
            'color' => '#FBFBFB',
            'font-weight' => 'bold',
        ];

        $headers = ['TANGGAL', 'MEJA', 'WORKSHEET', 'BUYER', 'STYLE', 'COLOR', 'SIZE', 'DESTINATION', 'GROUP', 'LOT', 'CUT NUMBER', 'NO FORM', 'NO MARKER', 'PANEL', 'PANEL STATUS', 'NAMA PART', 'PART STATUS', 'QTY FORM', 'QTY ADDITIONAL', 'QTY MODIFY SIZE', 'QTY IN', 'SWITCHING OUT', 'SWITCHING IN', 'QTY AKTUAL'];
        foreach ($headers as $index => $header) {
            $col = chr(65 + $index); // A=65, B=66, etc.
            $sheet->writeTo($col . '4', $header)
                ->applyFontStyleBold()
                ->applyBgColor('#505154')
                ->applyTextColor('#FBFBFB')
                ->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        }

        // Data rows
        $rowNum = 5;
        collect($data)->chunk(1000)->each(function ($rows) use ($sheet, &$rowNum) {
            foreach ($rows as $row) {
                $rowArr = [
                    $row->tanggal ?? "-",
                    $row->meja ?? "-",
                    $row->worksheet ?? "-",
                    $row->buyer ?? "-",
                    $row->style ?? "-",
                    $row->color ?? "-",
                    $row->size ?? "-",
                    $row->dest ?? "-",
                    $row->group_roll ?? "-",
                    $row->lot ?? "-",
                    $row->no_cut ?? "-",
                    $row->no_form ?? "-",
                    $row->no_marker ?? "-",
                    (string) $row->panel ?: "-",
                    $row->panel_status ?? "-",
                    (string) $row->nama_part ?: "-",
                    $row->part_status ?? "-",
                    intval($row->qty_awal ?? 0),
                    intval($row->qty_additional ?? 0),
                    intval($row->qty_modify_size ?? 0),
                    (intval($row->qty_awal ?? 0) + intval($row->qty_additional ?? 0)  + intval($row->qty_modify_size ?? 0)),
                    intval($row->qty_switching_out ?? 0),
                    intval($row->qty_switching_in ?? 0),
                    $row->qty ?? 0,
                ];

                $sheet->writeRow($rowArr)->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                $rowNum++;
            }
        });

        // Total row
        $sheet->writeTo('A' . ($rowNum), 'TOTAL', ['text-align' => 'right', 'font-weight' => 'bold'])->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->mergeCells('A' . ($rowNum) . ':Q' . ($rowNum));
        $sheet->writeTo('R' . ($rowNum), $totalQtyAwal, ['font-weight' => 'bold'])->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('S' . ($rowNum), $totalQtyAdditional, ['font-weight' => 'bold'])->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('T' . ($rowNum), $totalQtyModifySize, ['font-weight' => 'bold'])->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('U' . ($rowNum), $totalQtyAwal + $totalQtyAdditional + $totalQtyModifySize, ['font-weight' => 'bold'])->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('V' . ($rowNum), $totalSwitchingOut, ['font-weight' => 'bold'])->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('W' . ($rowNum), $totalSwitchingIn, ['font-weight' => 'bold'])->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('X' . ($rowNum), $totalQty, ['font-weight' => 'bold'])->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

        $filename = 'Laporan_pemakaian_cutting_' . $dateFrom . '_to_' . $dateTo . '.xlsx';

        return $excel->download($filename);
    }

    public function exportPdf(Request $request)
    {
        if ($request->id) {
            $form = FormCutInput::where("id", $request->id)->first();

            if ($form) {
                $marker = $form->marker;

                if ($marker) {
                    $item = DB::connection("mysql_sb")->select("
                        select
                            DISTINCT
                            mi.id_item,
                            mi.itemdesc
                        from
                            act_costing ac
                            inner join so on ac.id = so.id_cost
                            inner join jo_det jod on so.id = jod.id_so
                            inner join bom_jo_item bji on bji.id_jo = jod.id_jo
                            inner join masterpanel mp on bji.id_panel = mp.id
                            inner join masteritem mi on mi.id_gen = bji.id_item
                        where
                            kpno = '".$marker->act_costing_ws."' AND
                            mi.color = '".$marker->color."' AND
                            matclass = 'FABRIC' and
                            nama_panel like '%".$marker->panel."%'
                    ");

                    $formNumber = DB::select("
                        SELECT
                            *
                        FROM (
                            select
                                ROW_NUMBER() OVER (PARTITION BY marker_id ORDER BY created_at, SUBSTRING_INDEX(no_form,'-',-1)) AS nomor,
                                no_form,
                                created_at
                            from
                                form_cut_input
                            where
                                marker_id = '".$marker->id."'
                        ) form
                        WHERE
                            form.no_form = '".$form->no_form."'
                    ");

                    PDF::setOption(['defaultFont' => 'Helvetica-Bold']);
                    $pdf = PDF::loadView('cutting.spreading.pdf.cutting-form', ["form" => $form, "item" => ($item && $item[0] ? $item[0] : null), "formNumber" => ($formNumber && $formNumber[0] ? $formNumber[0] : null)])->setPaper('A4', 'portrait');

                    return $pdf->download();
                }
            }
        }

        return array(
            "status" => 400,
            "message" => "Data form tidak valid",
        );
    }
}
