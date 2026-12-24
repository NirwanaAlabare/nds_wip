<?php

namespace App\Http\Controllers\Part;

use App\Http\Controllers\Controller;
use App\Models\Part\MasterPart;
use App\Models\Part\MasterTujuan;
use App\Models\Part\MasterSecondary;
use App\Models\Part\Part;
use App\Models\Part\PartDetail;
use App\Models\Part\PartDetailItem;
use App\Models\Part\PartItem;
use App\Models\Part\PartDetailSecondary;
use App\Models\Part\PartForm;
use App\Models\Part\PartCustom;
use App\Models\Cutting\FormCutInput;
use App\Models\Cutting\FormCutInputDetail;
use App\Models\Cutting\FormCutPiece;
use App\Services\CuttingService;
use App\Models\Stocker\Stocker;
use App\Models\Stocker\StockerDetail;
use App\Models\Dc\DCIn;
use App\Models\Dc\SecondaryIn;
use App\Models\Dc\SecondaryInhouseIn;
use App\Models\Dc\SecondaryInhouse;
use App\Models\Dc\RackDetailStocker;
use App\Models\Dc\TrolleyStocker;
use App\Models\Dc\LoadingLine;
use App\Models\Stocker\ModifySizeQty;
use App\Services\PartService;
use App\Services\StockerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Maatwebsite\Excel\Facades\Excel;
use Yajra\DataTables\Facades\DataTables;
use \avadim\FastExcelLaravel\Excel as FastExcel;

class PartController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            // Get Part Data
            $partQuery = Part::selectRaw("
                    part.id,
                    part.kode,
                    part.buyer,
                    part.act_costing_ws,
                    REPLACE(part.style, '\"', ' ') style,
                    COALESCE(GROUP_CONCAT(DISTINCT COALESCE(marker_input.color, form_cut_piece.color)), part.color) color,
                    part.panel,
                    UPPER(COALESCE(part.panel_status, '')) panel_status,
                    COUNT(DISTINCT form_cut_input.id) total_form,
                    GROUP_CONCAT(DISTINCT CONCAT(master_part.nama_part, '-', master_part.bag) ORDER BY master_part.nama_part SEPARATOR ' || ') part_details,
                    a.sisa
                ")->leftJoin("part_detail", "part_detail.part_id", "=", "part.id")
                ->leftJoin("master_part", "master_part.id", "part_detail.master_part_id")
                ->leftJoin("part_form", "part_form.part_id", "part.id")
                ->leftJoin("form_cut_input", "form_cut_input.id", "part_form.form_id")
                ->leftJoin("form_cut_piece", "form_cut_piece.id", "part_form.form_pcs_id")
                ->leftJoin("marker_input", "marker_input.id", "form_cut_input.marker_id")
                ->leftJoin(
                    DB::raw("
                        (
                            select
                            part_id,
                            count(id) total,
                            SUM(CASE WHEN cons IS NULL THEN 0 ELSE 1 END) terisi,
                            count(id) - SUM(CASE WHEN cons IS NULL THEN 0 ELSE 1 END) sisa
                            from part_detail
                            group by part_id
                        ) a
                    "),
                    "part.id", "=", "a.part_id"
                )
                ->groupBy("part.id");

            return DataTables::eloquent($partQuery)->
            filterColumn('act_costing_ws', function ($query, $keyword) {
                $query->whereRaw("LOWER(part.act_costing_ws) LIKE LOWER('%" . $keyword . "%')");
            })->filterColumn('style', function ($query, $keyword) {
                $query->whereRaw("LOWER(part.style) LIKE LOWER('%" . $keyword . "%')");
            })->filterColumn('color', function ($query, $keyword) {
                $query->whereRaw("LOWER(marker_input.color) LIKE LOWER('%" . $keyword . "%')");
            })->filterColumn('panel', function ($query, $keyword) {
                $query->whereRaw("LOWER(part.panel) LIKE LOWER('%" . $keyword . "%')");
            })->order(function ($query) {
                $query->orderBy('part.kode', 'desc')->orderBy('part.updated_at', 'desc');
            })->toJson();
        }

        return view("marker.part.part", ["page" => "dashboard-marker", "subPageGroup" => "proses-marker", "subPage" => "part"]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $orders = DB::connection('mysql_sb')->table('act_costing')->select('act_costing.id', 'act_costing.kpno', 'act_costing.close_order')->leftJoin("so", "so.id_cost", "=", "act_costing.id")->leftJoin("so_det", "so_det.id_so", "=", "so.id")->where('status', '!=', 'CANCEL')->where('cost_date', '>=', '2023-01-01')->where('type_ws', 'STD')->where('so_det.qty', '>', 0)->orderBy('cost_date', 'desc')->orderBy('kpno', 'asc')->groupBy('kpno')->havingRaw("SUM(so_det.qty) > 0")->get();

        $partDetail = PartDetail::all();
        $masterParts = MasterPart::all();
        $masterTujuan = MasterTujuan::all();
        $masterSecondary = MasterSecondary::whereRaw("(cancel IS NULL OR cancel != 'Y')")->get();

        return view('marker.part.create-part', ['orders' => $orders, 'masterParts' => $masterParts, 'masterTujuan' => $masterTujuan, 'masterSecondary' => $masterSecondary, 'page' => 'dashboard-marker',  "subPageGroup" => "proses-marker", "subPage" => "part"]);
    }

    public function getOrderInfo(Request $request)
    {
        $order = DB::connection('mysql_sb')->table('act_costing')->selectRaw('
                act_costing.id,
                act_costing.kpno,
                act_costing.styleno,
                act_costing.qty order_qty,
                mastersupplier.supplier buyer,
                GROUP_CONCAT(DISTINCT so_det.color SEPARATOR ", ") colors
            ')->leftJoin('mastersupplier', 'mastersupplier.Id_Supplier', '=', 'act_costing.id_buyer')->leftJoin('so', 'so.id_cost', '=', 'act_costing.id')->leftJoin('so_det', 'so_det.id_so', '=', 'so.id')->where('act_costing.id', $request->act_costing_id)->groupBy('act_costing.id')->first();

        return json_encode($order);
    }

    public function getColorList(Request $request)
    {
        $colors = DB::connection('mysql_sb')->select("
            select sd.color from so_det sd
            inner join so on sd.id_so = so.id
            inner join act_costing ac on so.id_cost = ac.id
            where ac.id = '" . $request->act_costing_id . "' and sd.cancel = 'N'
            group by sd.color");

        return $colors ? $colors[0] : null;
    }

    public function getPanelList(Request $request)
    {
        $notInclude = "";
        $existParts = Part::where("act_costing_id", $request->act_costing_id)->get();

        if ($existParts->count() > 0) {
            $i = 0;
            $notInclude = "where nama_panel not in (";

            foreach ($existParts as $existPart) {
                $notInclude .= ($i == 0 ? "'" . $existPart->panel . "'" : ", '" . $existPart->panel . "'");
                $i++;
            }

            $notInclude .= ")";
        }

        $panels = DB::connection('mysql_sb')->select("
                select mp.id, nama_panel panel from
                    (select id_panel from bom_jo_item k
                        inner join so_det sd on k.id_so_det = sd.id
                        inner join so on sd.id_so = so.id
                        inner join act_costing ac on so.id_cost = ac.id
                        inner join masteritem mi on k.id_item = mi.id_gen
                        where ac.id = '" . $request->act_costing_id . "' and k.status = 'M' and k.cancel = 'N' and sd.cancel = 'N' and so.cancel_h = 'N' and mi.mattype = 'F'
                        group by id_panel
                    ) a
                inner join masterpanel mp on a.id_panel = mp.id
                " . $notInclude . "
            ");

        $html = "<option value=''>Pilih Panel</option>";

        foreach ($panels as $panel) {
            $html .= " <option value='" . $panel->id . "'>" . $panel->panel . "</option> ";
        }

        return $html;
    }

    public function getComplementPanelList(Request $request)
    {
        $include = "";
        $complementPanels = Part::select("part.id", "part.panel")->where("part.act_costing_id", $request->act_costing_id)->where("part.panel", "!=", $request->panel)->get();

        $html = "<option value=''>Pilih Panel</option>";

        foreach ($complementPanels as $panel) {
            $html .= " <option value='" . $panel->id . "'>" . $panel->panel . "</option> ";
        }

        return $html;
    }

    public function getComplementPanelPartList(Request $request)
    {
        $complementPanelParts = PartDetail::select("part_detail.id", "master_part.nama_part")->leftJoin("master_part", "master_part.id", "=", "part_detail.master_part_id")->
            where("part_detail.part_id", $request->part_id)->
            get();

        $html = "<option value=''>Pilih Part</option>";

        foreach ($complementPanelParts as $panelPart) {
            $html .= " <option value='" . $panelPart->id . "'>" . ($panelPart->nama_part) . "</option> ";
        }

        return $html;
    }

    public function getMasterParts(Request $request)
    {
        $masterParts = MasterPart::all();

        $masterPartOptions = "<option value=''>Pilih Part</option>";
        foreach ($masterParts as $masterPart) {
            $masterPartOptions .= "<option value='".$masterPart->id."'>".$masterPart->nama_part." - ".$masterPart->bag."</option>";
        }

        return $masterPartOptions;
    }

    public function getMasterTujuan(Request $request)
    {
        $masterTujuan = MasterTujuan::all();

        $masterTujuanOptions = "<option value=''>Pilih Proses</option>";
        foreach ($masterTujuan as $tujuan) {
            $masterTujuanOptions .= "<option value='".$tujuan->id."'>".$tujuan->tujuan."</option>";
        }

        return $masterTujuanOptions;
    }

    public function getMasterSecondary(Request $request)
    {
        if ($request->type) {
            if ($request->type == "non secondary") {
                $masterSecondary = MasterSecondary::where("tujuan", "NON SECONDARY")->whereRaw("(cancel IS NULL OR cancel != 'Y')")->get();
            } else if ($request->type == "secondary") {
                $masterSecondary = MasterSecondary::whereIn("tujuan", ["SECONDARY DALAM", "SECONDARY LUAR"])->whereRaw("(cancel IS NULL OR cancel != 'Y')")->get();
            } else {
                $masterSecondary = MasterSecondary::whereRaw("(cancel IS NULL OR cancel != 'Y')")->get();
            }
        } else {
            $masterSecondary = MasterSecondary::whereRaw("(cancel IS NULL OR cancel != 'Y')")->get();
        }

        $masterSecondaryOptions = '';
        foreach ($masterSecondary as $secondary) {
            $masterSecondaryOptions .= "<option value='".$secondary->id."' data-tujuan='".$secondary->id_tujuan."'>".$secondary->proses." / ".$secondary->tujuan."</option>";
        }

        return $masterSecondaryOptions;
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(PartService $partService, Request $request)
    {
        $part = Part::select("kode")->orderBy("kode", "desc")->first();
        $partNumber = $part ? intval(substr($part->kode, -5)) + 1 : 1;
        $partCode = 'PRT' . sprintf('%05s', $partNumber);
        $totalPartDetail = intval($request["jumlah_part_detail"]);
        $totalComplementPartDetail = intval($request["jumlah_complement_part_detail"]);

        $validatedRequest = $request->validate([
            "ws_id" => "required",
            "ws" => "required",
            "color" => "required",
            "panel_id" => "required",
            "panel" => "required",
            "buyer" => "required",
            "style" => "required",
            "panel_status" => "required",
        ]);

        if (!($request["main_part"]) || ($request["main_part"] && count($request["main_part"]) < 1)) {
            return array(
                    "status" => 400,
                    "message" => "Harap tentukan satu main part",
                    "additional" => [],
                );
        }

        // Check Remaining Panel
        $checkRemainingPanel = $partService->checkRemainingPanel($validatedRequest['ws_id'], $validatedRequest['panel_id'], $validatedRequest['panel'], $validatedRequest['panel_status']);
        if ($checkRemainingPanel && $checkRemainingPanel['status'] && $checkRemainingPanel['status'] != 200) {
            return $checkRemainingPanel;
        }

        if ($totalPartDetail > 0) {
            DB::beginTransaction();

            try {
                $partStore = Part::create([
                    "kode" => $partCode,
                    "act_costing_id" => $validatedRequest['ws_id'],
                    "act_costing_ws" => $validatedRequest['ws'],
                    "color" => $validatedRequest['color'],
                    "panel_id" => $validatedRequest['panel_id'],
                    "panel" => $validatedRequest['panel'],
                    "buyer" => $validatedRequest['buyer'],
                    "style" => $validatedRequest['style'],
                    "panel_status" => $validatedRequest['panel_status'],
                    "created_by" => Auth::user()->id,
                    "created_by_username" => Auth::user()->username,
                ]);

                // Main/Regular Part
                $batch = Str::uuid();

                $timestamp = Carbon::now();
                $partId = $partStore->id;
                $partDetailSecondaryData = [];
                for ($i = 0; $i < $totalPartDetail; $i++) {
                    $secondaryValue = $request["urutan"][$i] ?? $request["proses"][$i] ?? null;

                    if ($secondaryValue === null || $secondaryValue === '') {
                        throw new \Exception("Data proses atau urutan belum lengkap");
                    }

                    if (isset($request["part_details"][$i]) && isset($request["cons"][$i]) && isset($request["cons_unit"][$i]) && isset($request["tujuan"][$i])) {
                        // Store to Part Detail
                        $currentPartDetail = PartDetail::create([
                            "part_id" => $partId,
                            "batch" => $batch,
                            "master_part_id" => $request["part_details"][$i],
                            // "master_secondary_id" => $request["proses"][$i],
                            "tujuan" => $request["tujuan"][$i],
                            "cons" => $request["cons"][$i],
                            "from_part_detail" => null,
                            "part_status" => isset($request["main_part"][$i]) ? 'main' : 'regular',
                            "part_status_notes" => $validatedRequest['panel_status'] == "complement" && isset($request["main_part"][$i]) ? 'main' : 'regular',
                            "created_by" => Auth::user()->id,
                            "created_by_username" => Auth::user()->username,
                            "unit" => $request["cons_unit"][$i],
                            "created_at" => $timestamp,
                            "updated_at" => $timestamp
                        ]);

                        // Part Detail Item
                        if ($currentPartDetail) {
                            if (isset($request["item"][$i]) && $request["item"][$i] && count($request["item"][$i]) > 0) {
                                $partItemData = [];

                                for ($j = 0; $j < count($request["item"][$i]); $j++) {
                                    array_push($partItemData, [
                                        "part_detail_id" => $currentPartDetail->id,
                                        "bom_jo_item_id" => $request["item"][$i][$j],
                                        "created_at" => $timestamp,
                                        "updated_at" => $timestamp,
                                    ]);
                                }

                                PartDetailItem::insert($partItemData);
                            }

                            // Store Secondaries
                            $currentSecondaries = explode(',', $secondaryValue);
                            for ($j = 0; $j < count($currentSecondaries); $j++) {
                                array_push($partDetailSecondaryData, [
                                    "part_detail_id" => $currentPartDetail->id,
                                    "master_secondary_id" => $currentSecondaries[$j],
                                    "urutan" => $j+1,
                                    "batch" => $batch,
                                    "created_by" => Auth::user()->id,
                                    "created_by_username" => Auth::user()->username,
                                    "created_at" => $timestamp,
                                    "updated_at" => $timestamp,
                                ]);
                            }
                        }
                    }
                }

                // Complement Part
                for ($i = 0; $i < $totalComplementPartDetail; $i++) {
                    if ($request["com_part_details"][$i] && $request["com_from_part_id"][$i]) {
                        $currentFromPartDetail = PartDetail::where("id", $request["com_from_part_id"][$i])->first();

                        if ($currentFromPartDetail) {
                            // Store to Part Detail
                            $currentPartDetail = PartDetail::create([
                                "part_id" => $partId,
                                "batch" => $batch,
                                "master_part_id" => $request["com_part_details"][$i],
                                // "master_secondary_id" => $request["com_proses"][$i],
                                "cons" => $currentFromPartDetail->cons,
                                "unit" => $currentFromPartDetail->unit,
                                "from_part_detail" => $request["com_from_part_id"][$i],
                                "tujuan" => $currentFromPartDetail->tujuan,
                                "part_status" => 'complement',
                                "created_by" => Auth::user()->id,
                                "created_by_username" => Auth::user()->username,
                                "created_at" => $timestamp,
                                "updated_at" => $timestamp,
                            ]);

                            // Store Secondaries
                            $currentPartDetailSecondaries = $currentFromPartDetail->secondaries;
                            if ($currentPartDetail && $currentPartDetailSecondaries) {
                                foreach ($currentPartDetailSecondaries as $secondary) {
                                    array_push($partDetailSecondaryData, [
                                        "part_detail_id" => $currentPartDetail->id,
                                        "master_secondary_id" => $secondary->master_secondary_id,
                                        "urutan" => $secondary->urutan,
                                        "batch" => $batch,
                                        "created_by" => Auth::user()->id,
                                        "created_by_username" => Auth::user()->username,
                                        "created_at" => $timestamp,
                                        "updated_at" => $timestamp,
                                    ]);
                                }
                            }
                        }
                    }
                }

                // Store Part Detail Secondary Detail
                $partDetailSecondaryStore = PartDetailSecondary::insert($partDetailSecondaryData);

                // Part Form IN
                $formCutData = FormCutInput::select('form_cut_input.id')->leftJoin('marker_input', 'marker_input.id', '=', 'form_cut_input.marker_id')->where("marker_input.act_costing_id", $partStore->act_costing_id)->where("marker_input.panel", $partStore->panel)->where("form_cut_input.status", "SELESAI PENGERJAAN")->orderBy("no_cut", "asc")->get();
                foreach ($formCutData as $formCut) {
                    $isExist = PartForm::where("part_id", $partId)->where("form_id", $formCut->id)->count();

                    if ($isExist < 1) {
                        $lastPartForm = PartForm::select("kode")->orderBy("kode", "desc")->first();
                        $urutanPartForm = $lastPartForm ? intval(substr($lastPartForm->kode, -5)) + 1 : 1;
                        $kodePartForm = "PFM" . sprintf('%05s', $urutanPartForm);

                        $addToPartForm = PartForm::create([
                            "kode" => $kodePartForm,
                            "part_id" => $partId,
                            "form_id" => $formCut->id,
                            "created_at" => Carbon::now(),
                            "updated_at" => Carbon::now(),
                        ]);
                    }
                }

                // Part Form Piece IN
                $formPieceData = FormCutPiece::select('form_cut_piece.id')->where("form_cut_piece.act_costing_id", $partStore->act_costing_id)->where("form_cut_piece.act_costing_ws", $partStore->act_costing_ws)->where("form_cut_piece.panel", $partStore->panel)->where("form_cut_piece.buyer", $partStore->buyer)->where("form_cut_piece.style", $partStore->style)->where("form_cut_piece.status", "complete")->orderBy("no_cut", "asc")->get();
                foreach ($formPieceData as $formPiece) {
                    $isExist = PartForm::where("part_id", $partId)->where("form_pcs_id", $formPiece->id)->count();

                    if ($isExist < 1) {
                        $lastPartForm = PartForm::select("kode")->orderBy("kode", "desc")->first();
                        $urutanPartForm = $lastPartForm ? intval(substr($lastPartForm->kode, -5)) + 1 : 1;
                        $kodePartForm = "PFM" . sprintf('%05s', $urutanPartForm);

                        $addToPartForm = PartForm::create([
                            "kode" => $kodePartForm,
                            "part_id" => $partId,
                            "form_pcs_id" => $formPiece->id,
                            "created_at" => Carbon::now(),
                            "updated_at" => Carbon::now(),
                        ]);
                    }
                }

                DB::commit();

                return array(
                    "status" => 200,
                    "message" => $partCode,
                    "additional" => [],
                    "redirect" => route('manage-part-secondary', ["id" => $partStore->id])
                );
            } catch (\Exception $e) {
                DB::rollBack();

                return array(
                    "status" => 400,
                    "message" => $e->getMessage(),
                    "additional" => []
                );
            }
        }

        return array(
            "status" => 400,
            "message" => "Harap pilih part",
            "additional" => []
        );
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Part\Part  $part
     * @return \Illuminate\Http\Response
     */
    public function show(Part $part)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Part\Part  $part
     * @return \Illuminate\Http\Response
     */
    public function edit(Part $part)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Part\Part  $part
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Part $part, $id = 0)
    {
        if (!$id) {
            return [
                "status" => 400,
                "message" => "ID tidak valid",
                "reload" => true
            ];
        }

        // Transaction
        try {

            // Check Closing
            $dataCheckClosing = DB::table("form_cut_input")->selectRaw("form_cut_input.*")
                ->leftJoin("part_form", "part_form.form_id", "=", "form_cut_input.id")
                ->where("part_form.part_id", $id)
                ->groupBy("form_cut_input.id")
                ->get();

            foreach($dataCheckClosing as $data){
                if (checkClosingDate($data->waktu_selesai)) {
                    return array(
                        "status" => 400,
                        "message" => "Data tidak dapat disimpan karena periode sudah ditutup.",
                        "additional" => "Closing"
                    );
                }
            }

            $part = Part::find($id);

            if (!$part) {
                return [
                    "status" => 404,
                    "message" => "Part tidak valid",
                    "reload" => true
                ];
            }

            $partPanelStatus = $request->panel_status;

            if (!$partPanelStatus) {
                return [
                    "status" => 400,
                    "message" => "Panel status tidak valid",
                    "reload" => true
                ];
            }

            // Validate panel status based on current part details
            switch ($partPanelStatus) {
                case "complement":
                    $complementPartDetails = $part->partDetails()->where("part_status", "complement")->get();
                    if ($complementPartDetails->isNotEmpty()) {
                        return [
                            "status" => 400,
                            "message" => "Part Group memiliki Part Complement",
                        ];
                    }
                    break;

                case "main":
                    $mainPart = Part::where("id", "!=", $part->id)
                        ->where("act_costing_id", $part->act_costing_id)
                        ->where("panel_status", "main")
                        ->first();

                    if ($mainPart) {
                        return [
                            "status" => 400,
                            "message" => "Main Panel sudah ada untuk WS ".$part->act_costing_ws." <a href='".route("manage-part-secondary")."/".$part->id."' target='_blank'>".$part->kode."</a>",
                            "reload" => true
                        ];
                    }
                    break;

                default:
                    // For other statuses, no additional checks
                    break;
            }

            $part->panel_status = $partPanelStatus;
            $part->save();

            return [
                "status" => 200,
                "message" => "Part berhasil diubah",
            ];
        } catch (\Exception $e) {
            return [
                "status" => 400,
                "message" => "Terjadi kesalahan saat mengubah part : " . $e->getMessage(),
                "reload" => true
            ];
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Part\Part  $part
     * @return \Illuminate\Http\Response
     */
    public function destroy(Part $part, $id = 0)
    {
        // Check Part Form
        $countPartForm = PartForm::where("part_id", $id)->count();

        // Check Closing
        $dataCheckClosing = DB::table("form_cut_input")->selectRaw("form_cut_input.*")
            ->leftJoin("part_form", "part_form.form_id", "=", "form_cut_input.id")
            ->where("part_form.part_id", $id)
            ->groupBy("form_cut_input.id")
            ->get();

        foreach($dataCheckClosing as $data){
            if (checkClosingDate($data->waktu_selesai)) {
                return array(
                    "status" => 400,
                    "message" => "Data tidak dapat disimpan karena periode sudah ditutup.",
                    "additional" => "Closing"
                );
            }
        }

        if ($countPartForm < 1) {

            // Get Part Detail IDs
            $partDetailIds = PartDetail::where("part_id", $id)->get()->pluck("id")->toArray();
            $linkedPartDetailIds = PartDetail::whereIn("from_part_detail", $partDetailIds)->get()->pluck("id")->toArray();

            $partDetailIds = array_unique(array_merge($partDetailIds, $linkedPartDetailIds));

            // Get
            $stockers = Stocker::whereIn("part_detail_id", $partDetailIds)->get();

            if ($stockers->count() < 1) {
                // Delete Stocker when bypass
                $stockerIdQrs = $stockers->pluck('id_qr_stocker')->toArray();
                $stockerIds = $stockers->pluck('id')->toArray();

                // Log the deletion
                Log::channel('destroyPart')->info([
                    "Deleting Stocker Data",
                    "By ".(Auth::user() ? Auth::user()->id." ".Auth::user()->username : "System"),
                    DB::table("part")->where("id", $id)->first(),
                    DB::table("part_form")->where("part_id", $id)->get(),
                    DB::table("part_detail")->whereIn("id", $partDetailIds)->get(),
                    DB::table("part_detail_secondary")->whereIn("part_detail_id", $partDetailIds)->get(),
                    DB::table("stocker_input")->whereIn('id', $stockerIds)->get(),
                    DB::table("dc_in_input")->whereIn('id_qr_stocker', $stockerIdQrs)->get(),
                    DB::table("secondary_in_input")->whereIn('id_qr_stocker', $stockerIdQrs)->get(),
                    DB::table("secondary_inhouse_in_input")->whereIn('id_qr_stocker', $stockerIdQrs)->get(),
                    DB::table("secondary_inhouse_input")->whereIn('id_qr_stocker', $stockerIdQrs)->get(),
                    DB::table("rack_detail_stocker")->whereIn('stocker_id', $stockerIds)->get(),
                    DB::table("trolley_stocker")->whereIn('stocker_id', $stockerIds)->get(),
                    DB::table("loading_line")->whereIn('stocker_id', $stockerIds)->get()
                ]);

                // Delete Stocker Process When bypass
                $deleteStocker = Stocker::whereIn('id', $stockerIds)->delete();
                $deleteDc = DCIn::whereIn('id_qr_stocker', $stockerIdQrs)->delete();
                $deleteSecondaryIn = SecondaryIn::whereIn('id_qr_stocker', $stockerIdQrs)->delete();
                $deleteSecondaryInHouseIn = SecondaryInHouseIn::whereIn('id_qr_stocker', $stockerIdQrs)->delete();
                $deleteSecondaryInHouse = SecondaryInHouse::whereIn('id_qr_stocker', $stockerIdQrs)->delete();
                $deleteRackDetailStocker = RackDetailStocker::whereIn('stocker_id', $stockerIds)->delete();
                $deleteTrolleyStocker = TrolleyStocker::whereIn('stocker_id', $stockerIds)->delete();
                $deleteLoadingLine = LoadingLine::whereIn('stocker_id', $stockerIds)->delete();

                // Delete Part Form when bypass
                $deletePartForm = PartForm::where("part_id", $id)->delete();

                // Delete Part Detail Secondary
                $deletePartDetailSecondary = PartDetailSecondary::whereIn("part_detail_id", $partDetailIds)->delete();

                // Delete Part Detail
                $deletePartDetail = PartDetail::whereIn("id", $partDetailIds)->delete();

                // Delete Part
                $deletePart = Part::where("id", $id)->delete();

                if ($deletePart) {
                    return array(
                        'status' => 200,
                        'message' => 'Part berhasil dihapus',
                        'redirect' => '',
                        'table' => 'datatable-part',
                        'additional' => [],
                    );
                }
            } else {
                return array(
                    'status' => 400,
                    'message' => 'Part ini memiliki data stocker terkait, hapus data stocker terlebih dahulu untuk dapat menghapus part ini',
                    'redirect' => '',
                    'table' => 'datatable-part',
                    'additional' => [],
                );
            }
        } else {
            return array(
                'status' => 400,
                'message' => 'Part ini memiliki data part form terkait, hapus data part form terlebih dahulu untuk dapat menghapus part ini',
                'redirect' => '',
                'table' => 'datatable-part',
                'additional' => [],
            );
        }

        return array(
            'status' => 400,
            'message' => 'Part ini tidak dapat dihapus',
            'redirect' => '',
            'table' => 'datatable-part',
            'additional' => [],
        );
    }

    public function managePartForm(Request $request, $id = 0)
    {
        if ($request->ajax()) {
            $formCutInputs = DB::select("
                SELECT
                    form_cut_input.id,
                    form_cut_input.id_marker,
                    form_cut_input.no_form,
                    COALESCE ( DATE ( form_cut_input.waktu_mulai ), form_cut_input.tgl_form_cut ) tgl_mulai_form,
                    users.NAME nama_meja,
                    marker_input.id AS marker_id,
                    marker_input.act_costing_ws,
                    marker_input.buyer,
                    marker_input.urutan_marker,
                    marker_input.style,
                    marker_input.color,
                    marker_input.panel,
                    GROUP_CONCAT(DISTINCT CONCAT((CASE WHEN master_sb_ws.dest IS NOT NULL AND master_sb_ws.dest != '-' THEN CONCAT( master_sb_ws.size, ' - ', master_sb_ws.dest ) ELSE master_sb_ws.size  END  ), '(', marker_input_detail.ratio, ')'  )  ORDER BY master_size_new.urutan ASC SEPARATOR ' / '  ) marker_details,
                    form_cut_input.qty_ply,
                    form_cut_input.no_cut,
                    'GENERAL' as type
                FROM
                    `form_cut_input`
                    LEFT JOIN `marker_input` ON `marker_input`.`kode` = `form_cut_input`.`id_marker`
                    LEFT JOIN `marker_input_detail` ON `marker_input_detail`.`marker_id` = `marker_input`.`id`
                    LEFT JOIN `master_sb_ws` ON `master_sb_ws`.`id_so_det` = `marker_input_detail`.`so_det_id`
                    LEFT JOIN `master_size_new` ON `master_size_new`.`size` = `master_sb_ws`.`size`
                    LEFT JOIN `users` ON `users`.`id` = `form_cut_input`.`no_meja`
                    LEFT JOIN `part_form` ON `part_form`.`form_id` = `form_cut_input`.`id`
                WHERE
                    `form_cut_input`.`status` = 'SELESAI PENGERJAAN'
                    AND part_form.id IS NOT NULL
                    AND `part_form`.`part_id` = '".$id."'
                    AND `marker_input`.`act_costing_ws` = '".$request->act_costing_ws."'
                    AND `marker_input`.`panel` = '".$request->panel."'
                    AND form_cut_input.tgl_form_cut >= DATE ( NOW()- INTERVAL 2 YEAR )
                GROUP BY
                    `form_cut_input`.`id`
            UNION
                 SELECT
                    form_cut_piece.id,
                    null as id_marker,
                    form_cut_piece.no_form,
                    COALESCE ( DATE ( form_cut_piece.created_at ), form_cut_piece.tanggal ) tgl_mulai_form,
                    null nama_meja,
                    form_cut_piece.id AS marker_id,
                    form_cut_piece.act_costing_ws,
                    form_cut_piece.buyer,
                    null as urutan_marker,
                    form_cut_piece.style,
                    form_cut_piece.color,
                    form_cut_piece.panel,
                    GROUP_CONCAT(DISTINCT CONCAT((CASE WHEN master_sb_ws.dest IS NOT NULL AND master_sb_ws.dest != '-' THEN CONCAT( master_sb_ws.size, ' - ', master_sb_ws.dest ) ELSE master_sb_ws.size  END  ), '(', form_cut_piece_detail_size.qty, ')'  )  ORDER BY master_size_new.urutan ASC SEPARATOR ' / '  ) marker_details,
                    SUM(form_cut_piece_detail.qty) total_qty,
                    form_cut_piece.no_cut,
                    'PIECE' as type
                FROM
                    `form_cut_piece`
                    LEFT JOIN `form_cut_piece_detail` ON `form_cut_piece_detail`.`form_id` = `form_cut_piece`.`id`
                    LEFT JOIN `form_cut_piece_detail_size` ON `form_cut_piece_detail_size`.`form_detail_id` = `form_cut_piece_detail`.`id`
                    LEFT JOIN `master_sb_ws` ON `master_sb_ws`.`id_so_det` = `form_cut_piece_detail_size`.`so_det_id`
                    LEFT JOIN `master_size_new` ON `master_size_new`.`size` = `master_sb_ws`.`size`
                    LEFT JOIN `part_form` ON `part_form`.`form_pcs_id` = `form_cut_piece`.`id`
                WHERE
                    `form_cut_piece`.`status` = 'complete'
                    AND part_form.id IS NOT NULL
                    AND `part_form`.`part_id` = '".$id."'
                    AND `form_cut_piece`.`act_costing_ws` = '".$request->act_costing_ws."'
                    AND `form_cut_piece`.`panel` = '".$request->panel."'
                    AND form_cut_piece.tanggal >= DATE ( NOW()- INTERVAL 2 YEAR )
                GROUP BY
                    `form_cut_piece`.`id`
                ORDER BY
                    CAST(no_cut as UNSIGNED),
                    color
            ");

            return Datatables::of($formCutInputs)->toJson();
        }

        $part = Part::selectRaw("
                part.id,
                part.kode,
                part.buyer,
                part.act_costing_ws,
                part.style,
                GROUP_CONCAT(DISTINCT master_sb_ws.color) color,
                part.panel,
                part.panel_status,
                GROUP_CONCAT(DISTINCT CONCAT(master_part.nama_part, ' - ', master_part.bag) ORDER BY master_part.nama_part SEPARATOR ', ') part_details
            ")->
            leftJoin("part_detail", "part_detail.part_id", "=", "part.id")->
            leftJoin("master_part", "master_part.id", "part_detail.master_part_id")->
            leftJoin("master_sb_ws", "master_sb_ws.id_act_cost", "part.act_costing_id")->
            where("part.id", $id)->
            groupBy("part.id")->
            first();

        return view("marker.part.manage-part-form", ["part" => $part, "page" => "dashboard-marker",  "subPageGroup" => "proses-marker", "subPage" => "part"]);
    }

    public function managePartSecondary(Request $request, $id = 0)
    {
        if ($request->ajax()) {
            $formCutInputs = FormCutInput::selectRaw("
                    form_cut_input.id,
                    form_cut_input.id_marker,
                    form_cut_input.no_form,
                    form_cut_input.tgl_form_cut,
                    users.name nama_meja,
                    marker_input.act_costing_ws,
                    marker_input.buyer,
                    marker_input.urutan_marker,
                    marker_input.style,
                    marker_input.color,
                    marker_input.panel,
                    GROUP_CONCAT(DISTINCT CONCAT((CASE WHEN master_sb_ws.dest IS NOT NULL AND master_sb_ws.dest != '-' THEN CONCAT(master_sb_ws.size, ' - ', master_sb_ws.dest) ELSE master_sb_ws.size END), '(', marker_input_detail.ratio, ')') SEPARATOR ', ') marker_details,
                    form_cut_input.qty_ply,
                    form_cut_input.no_cut
                ")->
                leftJoin("marker_input", "marker_input.kode", "=", "form_cut_input.id_marker")->
                leftJoin("marker_input_detail", "marker_input_detail.marker_id", "=", "marker_input.id")->
                leftJoin("master_sb_ws", "master_sb_ws.id_so_det", "=", "marker_input_detail.so_det_id")->
                leftJoin("master_size_new", "master_size_new.size", "=", "master_sb_ws.size")->
                leftJoin("users", "users.id", "=", "form_cut_input.no_meja")->
                leftJoin("part_form", "part_form.form_id", "=", "form_cut_input.id")->
                where("form_cut_input.status", "SELESAI PENGERJAAN")->
                whereRaw("part_form.id is not null")->
                where("part_form.part_id", $id)->
                where("marker_input.act_costing_ws", $request->act_costing_ws)->
                where("marker_input.panel", $request->panel)->
                groupBy("form_cut_input.id");

            return Datatables::eloquent($formCutInputs)->filterColumn('act_costing_ws', function ($query, $keyword) {
                $query->whereRaw("LOWER(act_costing_ws) LIKE LOWER('%" . $keyword . "%')");
            })->filterColumn('buyer', function ($query, $keyword) {
                $query->whereRaw("LOWER(buyer) LIKE LOWER('%" . $keyword . "%')");
            })->filterColumn('style', function ($query, $keyword) {
                $query->whereRaw("LOWER(style) LIKE LOWER('%" . $keyword . "%')");
            })->filterColumn('color', function ($query, $keyword) {
                $query->whereRaw("LOWER(color) LIKE LOWER('%" . $keyword . "%')");
            })->filterColumn('panel', function ($query, $keyword) {
                $query->whereRaw("LOWER(panel) LIKE LOWER('%" . $keyword . "%')");
            })->filterColumn('nama_meja', function ($query, $keyword) {
                $query->whereRaw("LOWER(users.name) LIKE LOWER('%" . $keyword . "%')");
            })->order(function ($query) {
                $query->orderBy('form_cut_input.no_cut', 'asc');
            })->toJson();
        }

        $part = Part::selectRaw("
                part.id,
                part.kode,
                part.buyer,
                part.act_costing_id,
                part.act_costing_ws,
                part.style,
                COALESCE(GROUP_CONCAT(DISTINCT COALESCE(marker_input.color, form_cut_piece.color)), part.color) color,
                part.panel,
                part.panel_status,
                GROUP_CONCAT(DISTINCT CONCAT(master_part.nama_part, ' - ', master_part.bag) ORDER BY master_part.nama_part SEPARATOR ', ') part_details
            ")->
            leftJoin("part_form", "part_form.part_id", "part.id")->
            leftJoin("form_cut_input", "form_cut_input.id", "part_form.form_id")->
            leftJoin("form_cut_piece", "form_cut_piece.id", "part_form.form_pcs_id")->
            leftJoin("marker_input", "marker_input.id", "form_cut_input.marker_id")->
            leftJoin("part_detail", "part_detail.part_id", "=", "part.id")->
            leftJoin("master_part", "master_part.id", "part_detail.master_part_id")->
            where("part.id", $id)->
            groupBy("part.id")->
            first();

        $currentPartDetails = PartDetail::select(
                "part_detail.id",
                "master_part.nama_part",
                "master_part.bag",
                "part_detail.part_status"
            )->
            leftJoin("master_part","master_part.id", "=", "part_detail.master_part_id")->
            where("part_detail.part_id", $id)->
            get();

        // $data_part = DB::select("select pd.id isi, concat(nama_part,' - ',bag) tampil from part_detail pd
        // inner join master_part mp on pd.master_part_id = mp.id
        // where part_id = '$id'");

        $data_part = MasterPart::all();
        $data_secondary = MasterSecondary::whereRaw("(cancel IS NULL OR cancel != 'Y')")->get();
        $data_tujuan = DB::select("select tujuan isi, tujuan tampil from master_tujuan");

        $complementPanels = Part::select("part.id", "part.panel")->where("part.act_costing_id", $part->act_costing_id)->where("part.panel", "!=", $part->panel)->get();

        $partItemList = DB::connection("mysql_sb")->select("
                select bom_jo_item.id, masteritem.itemdesc from bom_jo_item
                left join jo_det on jo_det.id_jo = bom_jo_item.id_jo
                left join so on so.id = jo_det.id_so
                left join act_costing on act_costing.id = so.id_cost
                left join masteritem on bom_jo_item.id_item = masteritem.id_item
                where act_costing.id = '".$part->act_costing_id."' and bom_jo_item.`status` = 'P' and matclass != 'CMT'
                group by bom_jo_item.id_item
            ");

        return view("marker.part.manage-part-secondary", ["part" => $part, "currentPartDetails" => $currentPartDetails, "partItemList" => $partItemList, "data_part" => $data_part, "data_tujuan" => $data_tujuan, "data_secondary" => $data_secondary, "complementPanels" => $complementPanels, "page" => "dashboard-marker",  "subPageGroup" => "proses-marker", "subPage" => "part"]);
    }

    public function get_proses(Request $request)
    {
        $data_proses = DB::select("select id isi, proses tampil from master_secondary where tujuan = '" . $request->cbotuj . "'");
        $html = "<option value=''>Pilih Proses</option>";

        foreach ($data_proses as $dataproses) {
            $html .= " <option value='" . $dataproses->isi . "'>" . $dataproses->tampil . "</option> ";
        }

        return $html;
    }

    public function store_part_secondary(Request $request)
    {
        // Deprecated
            // $update_part = DB::update("
            //     update part_detail
            //     set
            //     master_secondary_id = '" . $validatedRequest['cboproses'] . "',
            //     cons = '$request->txtcons',
            //     unit = 'METER'
            //     where id = '$request->txtpart'");
        // End Deprecated

        // Check Closing
        $dataCheckClosing = DB::table("form_cut_input")->selectRaw("form_cut_input.*")
            ->leftJoin("part_form", "part_form.form_id", "=", "form_cut_input.id")
            ->where("part_form.part_id", $request->id)
            ->groupBy("form_cut_input.id")
            ->get();

        foreach($dataCheckClosing as $data){
            if (checkClosingDate($data->waktu_selesai)) {
                return array(
                    "status" => 400,
                    "message" => "Data tidak dapat disimpan karena periode sudah ditutup.",
                    "additional" => "Closing"
                );
            }
        }

        // Cek apakah part sudah memiliki part_form (sudah digunakan di form cut)
        if (Auth::user()->roles->whereIn("nama_role", ["superadmin"])->count() < 1) {
            if (PartForm::where('part_id', $request->id)->exists()) {
                return array(
                    'icon' => 'salah',
                    'msg'  => 'Part sudah memiliki Form Cut, tidak dapat menambah Part Detail.',
                );
            }
        }

        // Cek apakah part sudah memiliki stocker (sudah print stocker)
        $partDetailIds = PartDetail::where("part_id", $request->id)->get()->pluck("id")->toArray();
        $stockerCount = Stocker::whereIn("part_detail_id", $partDetailIds)->count();
        if (Auth::user()->roles->whereIn("nama_role", ["superadmin"])->count() < 1 && $stockerCount > 0) {
            return array(
                'icon' => 'salah',
                'msg'  => 'Part sudah memiliki data Stocker terkait, tidak dapat menambah Part Detail.',
            );
        }

        DB::beginTransaction();

        try {
            // IF COMPLEMENT
            if ($request->is_complement) {
                $validator = Validator::make($request->all(), [
                    "txtpart" => "required",
                    "partSource" => "required",
                ], [
                    "txtpart.required" => "Data part wajib diisi",
                    "partSource.required" => "Data part sumber wajib diisi",
                ]);

                if ($validator->fails()) {
                    DB::rollBack();

                    return array(
                        'icon' => 'salah',
                        'msg' => $validator->errors()->first(),
                    );
                }

                $validatedRequest = $validator->validated();

                // Check Part Detail
                $checkPartDetail = PartDetail::where("part_id", $request->id)->where('master_part_id', $request->txtpart)->whereRaw("(status != 'inactive' OR status IS NULL)")->first();
                if ($checkPartDetail) {
                    DB::rollBack();

                    return array(
                        'icon' => 'salah',
                        'msg' => 'Data Part "' . $request->txtpart . '" sudah ada.',
                    );
                }

                // Part Detail Source
                $currentFromPartDetail = PartDetail::where("id", $request["partSource"])->first();
                if (!$currentFromPartDetail) {
                    DB::rollBack();

                    return array(
                        'icon' => 'salah',
                        'msg' => 'Data Part Sumber "' . $request->txtpart . '" sudah tidak ada.',
                    );
                }

                // Create New Part Detail
                $createNewPartDetail = PartDetail::create([
                    'part_id' => $request->id,
                    'master_part_id' => $validatedRequest['txtpart'],
                    'part_status' => 'complement',
                    'from_part_detail' => $currentFromPartDetail->id,
                    'cons' => $currentFromPartDetail->cons,
                    'unit' => $currentFromPartDetail->unit,
                    'tujuan' => $currentFromPartDetail->tujuan,
                    'notes' => $request->notes,
                    "created_by" => Auth::user()->id,
                    "created_by_username" => Auth::user()->username,
                ]);

                // Logging
                Log::channel("storePartDetailSecondary")->info([
                    "Creating Data",
                    "By ".(Auth::user() ? Auth::user()->id." ".Auth::user()->username : "System"),
                    $createNewPartDetail
                ]);

                if (!$createNewPartDetail) {
                    DB::rollBack();

                    return array(
                        'icon' => 'salah',
                        'msg' => 'Data Part "' . $request->txtpart . '" gagal disimpan.',
                    );
                }

                // Get Current Secondaries
                $currentPartDetailSecondaries = $currentFromPartDetail->secondaries;
                if ($currentPartDetailSecondaries) {
                    // Store Secondaries
                    $batch = Str::uuid();
                    $timestamp = Carbon::now();
                    $partDetailSecondaryData = [];
                    foreach ($currentPartDetailSecondaries as $secondary) {
                        array_push($partDetailSecondaryData, [
                            "part_detail_id" => $createNewPartDetail->id,
                            "master_secondary_id" => $secondary->master_secondary_id,
                            "urutan" => $secondary->urutan,
                            "batch" => $batch,
                            "created_by" => Auth::user()->id,
                            "created_by_username" => Auth::user()->username,
                            "created_at" => $timestamp,
                            "updated_at" => $timestamp,
                        ]);
                    }

                    PartDetailSecondary::insert($partDetailSecondaryData);
                }

                DB::commit();

                return array(
                    'icon' => 'benar',
                    'msg' => 'Data Part "' . $request->txtpart . '" berhasil diupdate',
                );
            }
            // IF NOT COMPLEMENT
            else {
                $validator = Validator::make($request->all(), [
                    "txtpart" => "required",
                    "txtcons" => "required",
                    "txtconsunit" => "required",
                    "tujuan" => "required",
                    "urutan" => "required",
                ], [
                    "txtpart.required" => "Data part wajib diisi",
                    "txtcons.required" => "Data cons wajib diisi",
                    "txtconsunit.required" => "Data satuan cons wajib diisi",
                    "tujuan.required" => "Data tujuan wajib diisi",
                    "urutan.required" => "Data urutan belum lengkap",
                ]);

                if ($validator->fails()) {
                    DB::rollBack();

                    return array(
                        'icon' => 'salah',
                        'msg' => $validator->errors()->first(),
                    );
                }

                $validatedRequest = $validator->validated();

                // Check Part Detail
                $checkPartDetail = PartDetail::where("part_id", $request->id)->where('master_part_id', $request->txtpart)->first();
                if ($checkPartDetail) {
                    $masterPart = MasterPart::where("id", $request->txtpart)->first();
                    DB::rollBack();

                    return array(
                        'icon' => 'salah',
                        'msg' => 'Data Part "' . $masterPart->nama_part . '" sudah ada.',
                    );
                }

                // Part Detail
                $createNewPartDetail = PartDetail::create([
                    'part_id' => $request->id,
                    'master_part_id' => $request->txtpart,
                    'part_status' => 'regular',
                    'cons' => $validatedRequest['txtcons'],
                    'unit' => $validatedRequest['txtconsunit'],
                    'tujuan' => $validatedRequest['tujuan'],
                    "created_by" => Auth::user()->id,
                    "created_by_username" => Auth::user()->username,
                ]);

                // Logging
                Log::channel("storePartDetailSecondary")->info([
                    "Creating Data",
                    "By ".(Auth::user() ? Auth::user()->id." ".Auth::user()->username : "System"),
                    $createNewPartDetail
                ]);

                if (!$createNewPartDetail) {
                    DB::rollBack();

                    return array(
                        'icon' => 'salah',
                        'msg' => 'Data Part "' . $request->txtpart . '" gagal diupdate',
                    );
                }

                // Insert Part Detail Secondary Urutan
                $currentSecondaries = explode(',', $request["urutan"]);
                if ($currentSecondaries) {
                    $batch = Str::uuid();
                    $timestamp = Carbon::now();
                    $partDetailSecondaryData = [];
                    for ($j = 0; $j < count($currentSecondaries); $j++) {
                        array_push($partDetailSecondaryData, [
                            "part_detail_id" => $createNewPartDetail->id,
                            "master_secondary_id" => $currentSecondaries[$j],
                            "urutan" => $j+1,
                            "batch" => $batch,
                            "created_by" => Auth::user()->id,
                            "created_by_username" => Auth::user()->username,
                            "created_at" => $timestamp,
                            "updated_at" => $timestamp,
                        ]);
                    }

                    PartDetailSecondary::insert($partDetailSecondaryData);
                }

                DB::commit();

                return array(
                    'icon' => 'benar',
                    'msg' => 'Data Part "' . $request->txtpart . '" berhasil diupdate',
                );
            }
        } catch (\Exception $e) {
            DB::rollBack();

            return array(
                'icon' => 'salah',
                'msg' => $e->getMessage(),
            );
        }
    }

    public function getEditPartDetailProcess(Request $request) {
        if ($request->edit_id) {
            $currentPartDetail = PartDetail::select("master_secondary_id")->where("id", $request->edit_id)->first();

            if ($currentPartDetail && $currentPartDetail->master_secondary_id) {
                return $currentPartDetail->master_secondary_id;
            }
        }

        return null;
    }

    public function getEditPartDetailItems(Request $request) {
        if ($request->edit_id) {
            $currentPartDetailItems = PartDetailItem::select("bom_jo_item_id")->where("part_detail_id", $request->edit_id)->pluck('bom_jo_item_id');

            if ($currentPartDetailItems) {
                return $currentPartDetailItems;
            }
        }

        return null;
    }

    public function getPartDetailItemList(Request $request) {
        $partDetailItems = DB::select("
            SELECT
                part_detail_item.id,
                part_detail_item.part_detail_id,
                part_detail_item.bom_jo_item_id,
                masteritem.id_item,
                masteritem.itemdesc,
                part_detail_item.created_at,
                COALESCE(stocker.total, 0) total_stocker
            FROM
                part_detail_item
                left join signalbit_erp.bom_jo_item on bom_jo_item.id = part_detail_item.bom_jo_item_id
                left join signalbit_erp.masteritem on masteritem.id_item = bom_jo_item.id_item
                left join (
                    select part_detail_id, COUNT(stocker_input.id) total
                    from stocker_input
                    left join wip_out_det on wip_out_det.id_qr_stocker = stocker_input.id_qr_stocker
                    where part_detail_id = ? and wip_out_det.id is not null
                    group by part_detail_id
                ) stocker on stocker.part_detail_id = part_detail_item.part_detail_id
            WHERE
                part_detail_item.part_detail_id = ?
            ORDER BY
                part_detail_item.id asc
        ", [$request->part_detail_id ?? 0, $request->part_detail_id ?? 0]);

        return DataTables::of($partDetailItems)->toJson();
    }

    public function destroyPartDetailItem($id = 0) {
        $partDetailItem = PartDetailItem::find($id);

        if (!$partDetailItem) {
            return array(
                'status' => 400,
                'message' => 'Item tidak ditemukan.',
                'table' => 'datatable_part_detail_item',
                'callback' => '',
            );
        }

        // Tidak bisa dihapus jika stocker part detail ini sudah ada yang WIP Out
        // (sama dengan pengecekan total_stocker di getPartDetailItemList)
        $stockerCount = Stocker::join("wip_out_det", "wip_out_det.id_qr_stocker", "=", "stocker_input.id_qr_stocker")
            ->where("stocker_input.part_detail_id", $partDetailItem->part_detail_id)
            ->distinct()
            ->count("stocker_input.id");
        if ($stockerCount > 0) {
            return array(
                'status' => 400,
                'message' => 'Part Detail sudah memiliki '.$stockerCount.' Stocker yang sudah WIP Out, item tidak dapat dihapus.',
                'table' => 'datatable_part_detail_item',
                'callback' => '',
            );
        }

        Log::channel('deletePartDetail')->info([
            "Deleting Part Detail Item",
            "By ".(Auth::user() ? Auth::user()->id." ".Auth::user()->username : "System"),
            $partDetailItem,
        ]);

        if ($partDetailItem->delete()) {
            return array(
                'status' => 200,
                'message' => 'Item berhasil dihapus dari Part Detail.',
                'table' => 'datatable_part_detail_item',
                'callback' => "$('#datatable_list_part').DataTable().ajax.reload(null, false); $('#datatable_list_part_complement').DataTable().ajax.reload(null, false);",
            );
        }

        return array(
            'status' => 400,
            'message' => 'Item gagal dihapus.',
            'table' => 'datatable_part_detail_item',
            'callback' => '',
        );
    }

    public function updatePartSecondary(Request $request, PartService $partService)
    {
        // Check Closing
        $dataCheckClosing = DB::table("form_cut_input")->selectRaw("form_cut_input.*")
            ->leftJoin("part_form", "part_form.form_id", "=", "form_cut_input.id")
            ->leftJoin("part", "part.id", "=", "part_form.part_id")
            ->leftJoin("part_detail", "part_detail.part_id", "=", "part.id")
            ->where("part_detail.id", $request->edit_id)
            ->groupBy("form_cut_input.id")
            ->get();

        foreach($dataCheckClosing as $data){
            if (checkClosingDate($data->waktu_selesai)) {
                return array(
                    "status" => 400,
                    "message" => "Data tidak dapat disimpan karena periode sudah ditutup.",
                    "additional" => "Closing"
                );
            }
        }

        $validatedRequest = $request->validate([
            "edit_id" => "required",
            "edit_tujuan" => "required",
        ]);

        Log::channel('updatePartSecondary')->info([
            "Updating Data",
            "By " . (Auth::user() ? Auth::user()->id . " " . Auth::user()->username : "System"),
            "edit_id"             => $validatedRequest['edit_id'],
            "edit_tujuan"         => $validatedRequest['edit_tujuan'],
            "edit_master_part_id" => $request->edit_master_part_id,
            "edit_cons"           => $request->edit_cons,
            "edit_urutan"         => $request->edit_urutan,
            "edit_part_status"    => $request->edit_part_status,
            "edit_item"           => $request->edit_item,
            "edit_notes"          => $request->edit_notes,
        ]);

        // Check Part Item: item yang sudah terdaftar tidak boleh ditambahkan lagi
        if ($request->edit_item && count($request->edit_item) > 0) {
            $duplicateItems = DB::table("part_detail_item")->
                leftJoin("signalbit_erp.bom_jo_item", "bom_jo_item.id", "=", "part_detail_item.bom_jo_item_id")->
                leftJoin("signalbit_erp.masteritem", "masteritem.id_item", "=", "bom_jo_item.id_item")->
                where("part_detail_item.part_detail_id", $validatedRequest['edit_id'])->
                whereIn("part_detail_item.bom_jo_item_id", $request->edit_item)->
                pluck("masteritem.itemdesc");

            if ($duplicateItems->count() > 0) {
                return array(
                    'status' => 400,
                    'message' => 'Item sudah terdaftar di Part Detail ini: '.$duplicateItems->filter()->implode(", "),
                    'redirect' => '',
                    'table' => 'datatable_part_detail_item',
                    'additional' => [],
                );
            }
        }

        // Phase 1
        $checkDc = DcIn::leftJoin("stocker_input", "stocker_input.id_qr_stocker", "=", "dc_in_input.id_qr_stocker")->
            where("part_detail_id", $validatedRequest['edit_id'])->
            count();

        if ($checkDc < 1 || (Auth::user()->roles->whereIn("nama_role", ["superadmin"])->count() > 0)) {
            $update_part = PartDetail::where("id", $validatedRequest['edit_id'])->
                update([
                    'tujuan' => $validatedRequest['edit_tujuan'],
                ]);

            if ($update_part) {
                // Phase 2 (Update Master Part)
                $partDetail = PartDetail::where("id", $validatedRequest['edit_id'])->first();
                if ($request->edit_master_part_id && $request->edit_master_part_id != $partDetail->master_part_id) {
                    // Check Part Detail with same master_part_id on same part_id
                    $checkPartDetail = PartDetail::where("id", "!=", $partDetail->id)->where("part_id", $partDetail->part_id)->where("master_part_id", $request->edit_master_part_id)->whereRaw("(status != 'inactive' OR status IS NULL)")->count();

                    dd($checkPartDetail);

                    if ($checkPartDetail > 0) {
                        $masterPart = MasterPart::where("id", $request->edit_master_part_id)->first();
                        return array(
                            'status' => 400,
                            'message' => 'Master Part "'.$masterPart->nama_part.'" sudah terdaftar.',
                            'redirect' => '',
                            'table' => 'datatable_list_part',
                            'additional' => [],
                        );
                    }

                    $updatePartDetail = $partDetail->update([
                        "master_part_id" => $request->edit_master_part_id
                    ]);
                }

                // Phase 3 (Update Cons)
                if ($request->edit_cons && $request->edit_cons != $partDetail->edit_cons) {
                    $updatePartDetail = $partDetail->update([
                        "cons" => $request->edit_cons
                    ]);
                }

                // Phase 3 (Update Secondary(s))
                if ($request->edit_urutan) {
                    // Create New Secondaries
                    $partDetailSecondaryData = [];
                    $batch = Str::uuid();
                    $timestamp = Carbon::now();
                    $currentSecondaries = explode(',', $request->edit_urutan);
                    for ($j = 0; $j < count($currentSecondaries); $j++) {


                        array_push($partDetailSecondaryData, [
                            "part_detail_id" => $validatedRequest['edit_id'],
                            "master_secondary_id" => $currentSecondaries[$j],
                            "urutan" => $j+1,
                            "batch" => $batch,
                            "created_by" => Auth::user()->id,
                            "created_by_username" => Auth::user()->username,
                            "created_at" => $timestamp,
                            "updated_at" => $timestamp,
                        ]);
                    }
                    $storeCurrentSecondaries = PartDetailSecondary::insert($partDetailSecondaryData);

                    if ($storeCurrentSecondaries) {
                        // Delete Old Secondaries
                        $deleteOldSecondaries = PartDetailSecondary::where("part_detail_id", $validatedRequest['edit_id'])->
                            where("batch", "!=", $batch)->
                            delete();
                    }
                }

                // Phase 4 (Update Part Status)
                if ($request->edit_part_status && $request->edit_part_status != $partDetail->part_status) {
                    // Update Current Part Status
                    $updatePartDetail = $partDetail->update([
                        "part_status" => $request->edit_part_status
                    ]);

                    if ($updatePartDetail && $request->edit_part_status == "main") {
                        // Update Other Part Details (Main Part to Regular Part)
                        $updateMainPartDetail = PartDetail::where("part_id", $partDetail->part_id)->
                            where("id", "!=", $partDetail->id)->
                            where("part_status", $request->edit_part_status)->
                            update([
                                "part_status" => "regular"
                            ]);
                    }
                }

                // Phase 5 (Add Part Item)
                // Hanya menambah item baru (seperti Add Roles di Manage User).
                // Penghapusan item dilakukan per baris lewat destroyPartDetailItem.
                // Item duplikat sudah ditolak di awal (Check Part Item).
                if ($request->edit_item && count($request->edit_item) > 0) {
                    $newItems = collect($request->edit_item)->
                        filter(fn ($id) => $id !== null && $id !== '')->
                        unique()->
                        values();

                    if ($newItems->count() > 0) {
                        $itemTimestamp = Carbon::now();

                        PartDetailItem::insert($newItems->map(fn ($id) => [
                            "part_detail_id" => $partDetail->id,
                            "bom_jo_item_id" => $id,
                            "created_at" => $itemTimestamp,
                            "updated_at" => $itemTimestamp,
                        ])->all());
                    }
                }

                // Phase 6 (Update Notes)
                if ($request->edit_notes && $request->edit_notes != $partDetail->notes) {
                    $updatePartDetail = $partDetail->update([
                        "notes" => $request->edit_notes
                    ]);
                }

                // Update DC Transaction if exist
                $partService->updateDcTransaction($validatedRequest['edit_id']);

                // Similar Recursive Call — propagate secondary changes to complement parts
                $similarPartDetail = PartDetail::where("from_part_detail", $validatedRequest['edit_id'])->get();
                if ($similarPartDetail) {
                    foreach ($similarPartDetail as $similar) {
                        $similarRequest = new Request([
                            'edit_com_id'             => $similar->id,
                            'edit_com_master_part_id' => $similar->master_part_id,
                            'edit_com_from_part_id'   => $validatedRequest['edit_id'],
                        ]);
                        $this->updatePartSecondaryComplement($similarRequest);
                    }
                }

                return array(
                    'status' => '201',
                    'table' => 'datatable_list_part',
                    'message' => 'Data Part Secondary "' . $validatedRequest["edit_id"] . '" berhasil diupdate',
                );
            }
        } else {
            return array(
                'status' => '400',
                'table' => 'datatable_list_part',
                'message' => 'Data Part Secondary "' . $validatedRequest["edit_id"] . '" sudah masuk ke DC',
            );
        }

        return array(
            'status' => '400',
            'table' => 'datatable_list_part',
            'message' => 'Data Part Secondary "' . $validatedRequest["edit_id"] . '" gagal diupdate',
        );
    }

    public function updatePartSecondaryComplement(Request $request) {

        // Check Closing
        $dataCheckClosing = DB::table("form_cut_input")->selectRaw("form_cut_input.*")
            ->leftJoin("part_form", "part_form.form_id", "=", "form_cut_input.id")
            ->leftJoin("part", "part.id", "=", "part_form.part_id")
            ->leftJoin("part_detail", "part_detail.part_id", "=", "part.id")
            ->where("part_detail.id", $request->edit_com_id)
            ->groupBy("form_cut_input.id")
            ->get();

        foreach($dataCheckClosing as $data){
            if (checkClosingDate($data->waktu_selesai)) {
                return array(
                    "status" => 400,
                    "message" => "Data tidak dapat disimpan karena periode sudah ditutup.",
                    "additional" => "Closing"
                );
            }
        }

        $validatedRequest = $request->validate([
            "edit_com_id" => "required",
            "edit_com_master_part_id" => "required",
            "edit_com_from_part_id" => "required",
        ]);

        // Status & Message
        $status = "";
        $message = "";

        // Phase 1 (Check DC In Input)
        $checkDc = DcIn::leftJoin("stocker_input", "stocker_input.id_qr_stocker", "=", "dc_in_input.id_qr_stocker")->
            where("part_detail_id", $validatedRequest['edit_com_id'])->
            count();

        if ($checkDc < 1 || Auth::user()->roles->whereIn("nama_role", ["superadmin"])) {
            // When DC In was not inputted

            // Phase 2 (Check Part Detail)
            $currentPartDetail = PartDetail::where("id", $validatedRequest['edit_com_id'])->first();
            if ($currentPartDetail) {
                // Check Part Detail with same master_part_id on same part_id
                $checkPartDetail = PartDetail::where("id", "!=", $currentPartDetail->id)->where("part_id", $currentPartDetail->part_id)->where("master_part_id", $request->edit_com_master_part_id)->whereRaw("(status != 'inactive' OR status IS NULL)")->count();
                if ($checkPartDetail > 0) {
                    $masterPart = MasterPart::where("id", $request->edit_com_master_part_id)->first();
                    return array(
                        'status' => 400,
                        'message' => 'Master Part '.$masterPart->nama_part.' sudah terdaftar.',
                        'redirect' => '',
                        'table' => 'datatable_list_part_complement',
                        'additional' => [],
                    );
                }

                // Phase 3 (Check New Part Detail's Sources)
                $fromPartDetail = PartDetail::where("id", $validatedRequest['edit_com_from_part_id'])->first();
                if ($fromPartDetail) {
                    // Phase 4 (Delete Part Detail's old Secondaries)
                    $deletePartDetailSecondary = PartDetailSecondary::where("part_detail_id", $validatedRequest['edit_com_id'])->delete();
                    // if ($deletePartDetailSecondary) {
                        // Phase 5 (Create New Part Detail's Secondaries)
                        $partDetailSecondaryData = [];
                        $batch = Str::uuid();
                        $timestamp = Carbon::now();
                        $currentSecondaries = $fromPartDetail->secondaries;
                        if ($currentSecondaries) {
                            foreach ($currentSecondaries as $secondary) {
                                array_push($partDetailSecondaryData, [
                                    "part_detail_id" => $validatedRequest['edit_com_id'],
                                    "master_secondary_id" => $secondary->master_secondary_id,
                                    "urutan" => $secondary->urutan,
                                    "batch" => $batch,
                                    "created_by" => Auth::user()->id,
                                    "created_by_username" => Auth::user()->username,
                                    "created_at" => $timestamp,
                                    "updated_at" => $timestamp,
                                ]);
                            }

                            PartDetailSecondary::insert($partDetailSecondaryData);
                        }

                        // Phase 6 (Update Part Detail)
                        PartDetail::where("id", $validatedRequest['edit_com_id'])->update([
                            "master_part_id" => $validatedRequest['edit_com_master_part_id'],
                            "from_part_detail" => $validatedRequest['edit_com_from_part_id'],
                        ]);

                        // Phase 7 (Update Part Item)
                        if ($request->edit_com_item && count($request->edit_com_item) > 0) {
                            // Delete Current Part Detail Item
                            PartDetailItem::where("part_detail_id", $validatedRequest['edit_com_id'])->delete();

                            // Repopulate Part Detail Item
                            $partItemData = [];
                            for ($i = 0; $i < count($request->edit_com_item); $i++) {
                                array_push($partItemData, [
                                    "part_detail_id" => $validatedRequest['edit_com_id'],
                                    "bom_jo_item_id" => $request->edit_com_item[$i],
                                    "created_at" => $timestamp,
                                    "updated_at" => $timestamp,
                                ]);
                            }

                            PartDetailItem::upsert($partItemData, ['part_detail_id', 'bom_jo_item_id'], ["updated_at"]);
                        }

                        $status = "200";
                        $message = 'Data Part Secondary "' . $validatedRequest["edit_com_id"] . '" berhasil disimpan.';
                    // } else {
                    //     $status = "400";
                    //     $message = 'Data Part Secondary Tujuan "' . $validatedRequest["edit_com_id"] . '" tidak ditemukan.';
                    // }
                } else {
                    $status = "400";
                    $message = 'Data Part Secondary "' . $validatedRequest["edit_com_id"] . '" gagal dihapus.';
                }
            } else {
                $status = "400";
                $message = 'Data Part Secondary Tujuan "' . $validatedRequest["edit_com_id"] . '" tidak ditemukan.';
            }
        } else {
            $status = "400";
            $message = 'Data Part Secondary Tujuan "' . $validatedRequest["edit_com_id"] . '" sudah masuk ke DC.';
        }

        return array(
            'status' => $status,
            'table' => 'datatable_list_part_complement',
            'message' => $message,
        );
    }

    public function getFormCut(Request $request, $id = 0)
    {
        $formFilter = "";
        $formPieceFilter = "";

        if ($request->act_costing_ws) {
            $formFilter .= "AND `marker_input`.`act_costing_ws` = '".$request->act_costing_ws."'";
            $formPieceFilter .= "AND `form_cut_piece`.`act_costing_ws` = '".$request->act_costing_ws."'";
        }

        if ($request->act_costing_ws) {
            $formFilter .= "AND `marker_input`.`panel` = '".$request->panel."'";
            $formPieceFilter .= "AND `form_cut_piece`.`panel` = '".$request->panel."'";
        }

        $formCutInputs = DB::select("
            SELECT
                form_cut_input.id,
                form_cut_input.id_marker,
                form_cut_input.no_form,
                COALESCE ( DATE ( form_cut_input.waktu_mulai ), form_cut_input.tgl_form_cut ) tgl_mulai_form,
                users.NAME nama_meja,
                marker_input.id AS marker_id,
                marker_input.act_costing_ws ws,
                marker_input.buyer,
                marker_input.urutan_marker,
                marker_input.color,
                marker_input.style,
                marker_input.panel,
                GROUP_CONCAT( DISTINCT CONCAT((CASE WHEN master_sb_ws.dest IS NOT NULL AND master_sb_ws.dest != '-' THEN CONCAT( master_sb_ws.size, ' - ', master_sb_ws.dest ) ELSE master_sb_ws.size END ), '(', marker_input_detail.ratio, ')'  ) ORDER BY master_size_new.urutan ASC SEPARATOR ' / ' ) marker_details,
                form_cut_input.qty_ply,
                form_cut_input.no_cut,
                'GENERAL' as type
            FROM
                `form_cut_input`
                LEFT JOIN `marker_input` ON `marker_input`.`kode` = `form_cut_input`.`id_marker`
                LEFT JOIN `marker_input_detail` ON `marker_input_detail`.`marker_id` = `marker_input`.`id`
                LEFT JOIN `master_sb_ws` ON `master_sb_ws`.`id_so_det` = `marker_input_detail`.`so_det_id`
                LEFT JOIN `master_size_new` ON `master_size_new`.`size` = `master_sb_ws`.`size`
                LEFT JOIN `users` ON `users`.`id` = `form_cut_input`.`no_meja`
                LEFT JOIN `part_form` ON `part_form`.`form_id` = `form_cut_input`.`id`
            WHERE
                `form_cut_input`.`status` = 'SELESAI PENGERJAAN'
                AND part_form.id IS NULL
                ".$formFilter."
                AND form_cut_input.tgl_form_cut >= DATE ( NOW()- INTERVAL 2 YEAR )
            GROUP BY
                `form_cut_input`.`id`

            UNION

            SELECT
                form_cut_piece.id,
                null as id_marker,
                form_cut_piece.no_form,
                COALESCE ( DATE ( form_cut_piece.created_at ), form_cut_piece.tanggal ) tgl_mulai_form,
                null as nama_meja,
                form_cut_piece.id AS marker_id,
                form_cut_piece.act_costing_ws ws,
                form_cut_piece.buyer,
                null as urutan_marker,
                form_cut_piece.color,
                form_cut_piece.style,
                form_cut_piece.panel,
                GROUP_CONCAT( DISTINCT CONCAT(( CASE WHEN master_sb_ws.dest IS NOT NULL AND master_sb_ws.dest != '-' THEN  CONCAT( master_sb_ws.size, ' - ', master_sb_ws.dest ) ELSE master_sb_ws.size END ), '(', form_cut_piece_detail_size.qty, ')' ) ORDER BY master_size_new.urutan ASC SEPARATOR ' / ' ) marker_details,
                SUM(form_cut_piece_detail_size.qty) as qty_ply,
                form_cut_piece.no_cut,
                'PIECE' as type
            FROM
                `form_cut_piece`
                LEFT JOIN `form_cut_piece_detail` ON `form_cut_piece_detail`.`form_id` = `form_cut_piece`.`id`
                LEFT JOIN `form_cut_piece_detail_size` ON `form_cut_piece_detail_size`.`form_detail_id` = `form_cut_piece_detail`.`id`
                LEFT JOIN `master_sb_ws` ON `master_sb_ws`.`id_so_det` = `form_cut_piece_detail_size`.`so_det_id`
                LEFT JOIN `master_size_new` ON `master_size_new`.`size` = `master_sb_ws`.`size`
                LEFT JOIN `part_form` ON `part_form`.`form_pcs_id` = `form_cut_piece`.`id`
            WHERE
                `form_cut_piece`.`status` = 'complete'
                AND part_form.id IS NULL
                ".$formPieceFilter."
                AND form_cut_piece.tanggal >= DATE ( NOW()- INTERVAL 2 YEAR )
            GROUP BY
                `form_cut_piece`.`id`
            ORDER BY
                no_cut,
                color
        ");

        return Datatables::of($formCutInputs)->toJson();
    }

    public function storePartForm(Request $request, StockerService $stockerService, CuttingService $cuttingService)
    {
        $success = [];
        $fail = [];
        $exist = [];

        // Check Closing
        foreach ($request->partForms as $partForm) {
            $currentForm = DB::table("form_cut_input")->where("id", $partForm['form_id'])->first();

            if ($currentForm && checkClosingDate($currentForm->waktu_selesai)) {
                return array(
                    "status" => 400,
                    "message" => "Data tidak dapat disimpan karena periode sudah ditutup.",
                    "additional" => "Closing"
                );
            }
        }

        DB::beginTransaction();

        try {
            foreach ($request->partForms as $partForm) {
                $isExist = PartForm::where("part_id", $request->part_id)->where("form_id", $partForm['no_form'])->count();

                if ($isExist < 1) {
                    $lastPartForm = PartForm::select("kode")->orderBy("kode", "desc")->first();
                    $urutanPartForm = $lastPartForm ? intval(substr($lastPartForm->kode, -5)) + 1 : 1;
                    $kodePartForm = "PFM" . sprintf('%05s', $urutanPartForm);

                    if ($partForm['type'] == 'PIECE') {
                        $addToPartForm = PartForm::create([
                            "kode" => $kodePartForm,
                            "part_id" => $request->part_id,
                            "form_pcs_id" => $partForm['form_id'],
                            "created_at" => Carbon::now(),
                            "updated_at" => Carbon::now(),
                        ]);
                    } else {
                        $addToPartForm = PartForm::create([
                            "kode" => $kodePartForm,
                            "part_id" => $request->part_id,
                            "form_id" => $partForm['form_id'],
                            "created_at" => Carbon::now(),
                            "updated_at" => Carbon::now(),
                        ]);
                    }

                    if ($addToPartForm) {
                        array_push($success, ['no_form' => $partForm['no_form']]);

                        // Output detail hanya untuk form cut (form piece tidak punya form_cut_input_detail_output)
                        if ($partForm['type'] != 'PIECE') {
                            $generateOutput = $cuttingService->generateFormCutInputDetailOutput($addToPartForm->form_id);

                            if (($generateOutput['status'] ?? 400) != 200) {
                                throw new \Exception($generateOutput['message'] ?? "Gagal generate output form ".$partForm['no_form']);
                            }
                        }
                    } else {
                        array_push($fail, ['no_form' => $partForm['no_form']]);
                    }
                } else {
                    array_push($exist, ['no_form' => $partForm['no_form']]);
                }
            }

            if (count($success) > 0) {
                ini_set('max_execution_time', 360000);

                // Reorder Stocker Numbering
                $stockerService->reorderStockerNumbering($request->part_id);
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            Log::error("storePartForm gagal", [
                "part_id" => $request->part_id,
                "error" => $e->getMessage(),
            ]);

            return array(
                'status' => 400,
                'message' => 'Form gagal ditambahkan, semua perubahan dibatalkan. '.$e->getMessage(),
                'redirect' => '',
                'table' => 'datatable-selected',
                'additional' => ["success" => [], "fail" => $request->partForms, "exist" => []],
            );
        }

        if (count($success) > 0) {
            return array(
                'status' => 200,
                'message' => 'Form berhasil ditambahkan',
                'redirect' => '',
                'table' => 'datatable-selected',
                'additional' => ["success" => $success, "fail" => $fail, "exist" => $exist],
            );
        } else {
            return array(
                'status' => 400,
                'message' => 'Data tidak ditemukan',
                'redirect' => '',
                'table' => 'datatable-selected',
                'additional' => ["success" => $success, "fail" => $fail, "exist" => $exist],
            );
        }
    }

    public function destroyPartForm(Request $request, CuttingService $cuttingService)
    {
        $success = [];
        $fail = [];
        $exist = [];

        // Check Closing
        foreach ($request->partForms as $partForm) {
            $currentForm = DB::table("form_cut_input")->where("id", $partForm['form_id'])->first();

            if ($currentForm && checkClosingDate($currentForm->waktu_selesai)) {
                return array(
                    "status" => 400,
                    "message" => "Data tidak dapat disimpan karena periode sudah ditutup.",
                    "additional" => "Closing"
                );
            }
        }

        DB::beginTransaction();

        try {
            foreach ($request->partForms as $partForm) {

                if ($partForm['type'] == "PIECE") {
                    $isExist = PartForm::where("part_id", $request->part_id)->where("form_pcs_id", $partForm['form_id'])->count();
                    $checkStocker = Stocker::where("form_piece_id", $partForm['form_id'])->count();
                } else {
                    $isExist = PartForm::where("part_id", $request->part_id)->where("form_id", $partForm['form_id'])->count();
                    $checkStocker = Stocker::where("form_cut_id", $partForm['form_id'])->count();
                }

                // Check Stocker
                if ($checkStocker > 0) {
                    array_push($fail, ['no_form' => $partForm['no_form'], 'reason' => 'Form sudah memiliki Stocker']);
                    continue;
                }

                // If Exist then Remove
                if ($isExist > 0) {
                    if ($partForm['type'] == "PIECE") {
                        $removePartForm = PartForm::where("part_id", $request->part_id)->where("form_pcs_id", $partForm['form_id'])->delete();
                    } else {
                        $removePartForm = PartForm::where("part_id", $request->part_id)->where("form_id", $partForm['form_id'])->delete();
                    }

                    if ($removePartForm) {
                        array_push($success, ['no_form' => $partForm['no_form']]);

                        // Output detail hanya untuk form cut (form piece tidak punya form_cut_input_detail_output)
                        if ($partForm['type'] != "PIECE") {
                            $deleteOutput = $cuttingService->deleteFormCutInputDetailOutput($partForm['form_id']);

                            if (($deleteOutput['status'] ?? 400) != 200) {
                                throw new \Exception($deleteOutput['message'] ?? "Gagal menghapus output form ".$partForm['no_form']);
                            }
                        }
                    } else {
                        array_push($fail, ['no_form' => $partForm['no_form']]);
                    }
                } else {
                    array_push($exist, ['no_form' => $partForm['no_form']]);
                }
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            Log::error("destroyPartForm gagal", [
                "part_id" => $request->part_id,
                "error" => $e->getMessage(),
            ]);

            return array(
                'status' => 400,
                'message' => 'Form gagal dihapus, semua perubahan dibatalkan. '.$e->getMessage(),
                'redirect' => '',
                'table' => 'datatable-selected',
                'additional' => ["success" => [], "fail" => $request->partForms, 'exist' => []],
            );
        }

        if (count($success) > 0) {
            return array(
                'status' => 200,
                'message' => 'Transaksi Selesai',
                'redirect' => '',
                'table' => 'datatable-selected',
                'additional' => ["success" => $success, "fail" => $fail, 'exist' => $exist],
            );
        } else {
            return array(
                'status' => 400,
                'message' => 'Data tidak ditemukan',
                'redirect' => '',
                'table' => 'datatable-selected',
                'additional' => ["success" => $success, "fail" => $fail, 'exist' => $exist],
            );
        }
    }

    public function showPartForm(Request $request)
    {
        $formCutInputs = DB::select("
            SELECT
                part_detail.id part_detail_id,
                form_cut_input.id form_cut_id,
                form_cut_input.id_marker,
                form_cut_input.no_form,
                form_cut_input.waktu_selesai,
                DATE ( form_cut_input.waktu_selesai ) tanggal_selesai,
                users.NAME nama_meja,
                marker_input.id marker_id,
                marker_input.act_costing_ws,
                marker_input.buyer,
                marker_input.urutan_marker,
                marker_input.style,
                marker_input.color,
                marker_input.panel,
                CONCAT(form_cut_input.no_cut, (CASE WHEN form_split.id IS NOT NULL THEN part_split.suffix ELSE '' END)) no_cut,
                form_cut_input.total_lembar,
                part_form.kode kode_part_form,
                part.kode kode_part,
                GROUP_CONCAT( DISTINCT master_part.nama_part ORDER BY master_part.nama_part ASC SEPARATOR ' || ' ) part_details,
                GROUP_CONCAT(DISTINCT CONCAT((CASE WHEN master_sb_ws.dest IS NOT NULL AND master_sb_ws.dest != '-' THEN CONCAT( master_sb_ws.size, ' - ', master_sb_ws.dest ) ELSE master_sb_ws.size END ),'(',marker_input_detail.ratio,')' ) ORDER BY master_sb_ws.dest,master_size_new.urutan SEPARATOR ' / ' ) marker_details,
                'GENERAL' as type
            FROM
                `form_cut_input`
                LEFT JOIN `part_form` ON `part_form`.`form_id` = `form_cut_input`.`id`
                LEFT JOIN `part` ON `part`.`id` = `part_form`.`part_id`
                LEFT JOIN `part_detail` ON `part_detail`.`part_id` = `part`.`id`
                LEFT JOIN `master_part` ON `master_part`.`id` = `part_detail`.`master_part_id`
                LEFT JOIN `marker_input` ON `marker_input`.`kode` = `form_cut_input`.`id_marker`
                LEFT JOIN `marker_input_detail` ON `marker_input_detail`.`marker_id` = `marker_input`.`id`
                LEFT JOIN `master_sb_ws` ON `master_sb_ws`.`id_so_det` = `marker_input_detail`.`so_det_id`
                LEFT JOIN `master_size_new` ON `master_size_new`.`size` = `master_sb_ws`.`size`
                LEFT JOIN `users` ON `users`.`id` = `form_cut_input`.`no_meja`
                LEFT JOIN part_split ON part_split.part_id = part.id
                LEFT JOIN form_cut_input form_split ON form_split.id = part_split.form_id and form_cut_input.waktu_selesai >= form_split.waktu_selesai
            WHERE
                part_form.id IS NOT NULL
                AND `marker_input_detail`.`ratio` > 0
                AND `part`.`id` = '".$request->id."'
                AND form_cut_input.tgl_form_cut >= DATE (NOW()- INTERVAL 2 YEAR)
            GROUP BY
                form_cut_input.id

            UNION

            SELECT
                part_detail.id part_detail_id,
                form_cut_piece.id form_cut_id,
                null as id_marker,
                form_cut_piece.no_form,
                form_cut_piece.waktu_selesai,
                DATE ( form_cut_piece.waktu_selesai ) tanggal_selesai,
                null nama_meja,
                form_cut_piece.id marker_id,
                form_cut_piece.act_costing_ws,
                form_cut_piece.buyer,
                null urutan_marker,
                form_cut_piece.style,
                form_cut_piece.color,
                form_cut_piece.panel,
                form_cut_piece.no_cut,
                SUM(form_cut_piece_detail_size.qty) total_lembar,
                part_form.kode kode_part_form,
                part.kode kode_part,
                GROUP_CONCAT( DISTINCT master_part.nama_part ORDER BY master_part.nama_part ASC SEPARATOR ' || ' ) part_details,
                GROUP_CONCAT(DISTINCT CONCAT((CASE WHEN master_sb_ws.dest IS NOT NULL AND master_sb_ws.dest != '-' THEN CONCAT( master_sb_ws.size, ' - ', master_sb_ws.dest ) ELSE master_sb_ws.size END ),'(',form_cut_piece_detail_size.qty,')' ) ORDER BY master_sb_ws.dest,master_size_new.urutan SEPARATOR ' / ' ) marker_details,
                'PIECE' as type
            FROM
                `form_cut_piece`
                LEFT JOIN `part_form` ON `part_form`.`form_pcs_id` = `form_cut_piece`.`id`
                LEFT JOIN `part` ON `part`.`id` = `part_form`.`part_id`
                LEFT JOIN `part_detail` ON `part_detail`.`part_id` = `part`.`id`
                LEFT JOIN `master_part` ON `master_part`.`id` = `part_detail`.`master_part_id`
                LEFT JOIN `form_cut_piece_detail` ON `form_cut_piece_detail`.`form_id` = `form_cut_piece`.`id`
                LEFT JOIN `form_cut_piece_detail_size` ON `form_cut_piece_detail_size`.`form_detail_id` = `form_cut_piece_detail`.`id`
                LEFT JOIN `master_sb_ws` ON `master_sb_ws`.`id_so_det` = `form_cut_piece_detail_size`.`so_det_id`
                LEFT JOIN `master_size_new` ON `master_size_new`.`size` = `master_sb_ws`.`size`
            WHERE
                part_form.id IS NOT NULL
                AND `form_cut_piece_detail`.`qty` > 0
                AND `part`.`id` = '".$request->id."'
                AND form_cut_piece.tanggal >= DATE (NOW()- INTERVAL 2 YEAR)
            GROUP BY
                form_cut_piece.id
            order by
                waktu_selesai asc,
                CAST(no_cut AS UNSIGNED) asc,
                color asc
            ");

        return Datatables::of($formCutInputs)->toJson();
    }

    public function datatable_list_part(Request $request)
    {
        $list_part = DB::select(
            "
            SELECT
                pd.id,
                CONCAT(mp.nama_part, ' - ', mp.bag) nama_part,
                master_part_id,
                master_secondary_id,
                UPPER(COALESCE(pd.tujuan, ms.tujuan)) as tujuan,
                COALESCE(pds.proses, ms.proses) as proses,
                pd.cons,
                UPPER(pd.unit) unit,
                COALESCE(pd.part_status, '-') part_status,
                stocker.total total_stocker,
                GROUP_CONCAT(DISTINCT masteritem.itemdesc) item,
                pd.status,
                pd.notes
            FROM
                `part_detail` pd
                inner join master_part mp on pd.master_part_id = mp.id
                left join master_secondary ms on pd.master_secondary_id = ms.id
                left join part_detail_item on part_detail_item.part_detail_id = pd.id
                left join signalbit_erp.bom_jo_item on bom_jo_item.id = part_detail_item.bom_jo_item_id
                left join signalbit_erp.masteritem on masteritem.id_item = bom_jo_item.id_item
                left join (
                    select
                        part_detail_id,
                        GROUP_CONCAT(CONCAT(master_secondary.proses, ' - ', master_secondary.tujuan) ORDER BY part_detail_secondary.urutan SEPARATOR ' // ') as proses
                    from
                        part_detail_secondary
                        left join master_secondary on master_secondary.id = part_detail_secondary.master_secondary_id
                    group by
                        part_detail_id
                ) pds on pds.part_detail_id = pd.id
                left join (
                    select
                        COUNT(id) total,
                        part_detail_id
                    from
                        stocker_input
                    group by
                        part_detail_id
                ) stocker on stocker.part_detail_id = pd.id
                left join part_detail_item pdi on pdi.part_detail_id = pd.id
                left join signalbit_erp.bom_jo_item bji on bji.id = pdi.bom_jo_item_id
                left join signalbit_erp.masteritem mi on mi.id_item = bji.id_item
            where
                part_id = '" . $request->id . "' and
                (part_status IS NULL OR part_status != 'complement')
            GROUP BY
                pd.id
            order by
                pd.id asc
            "
        );

        return DataTables::of($list_part)->toJson();
    }

    public function datatable_list_part_complement(Request $request)
    {
        $list_part = DB::select(
            "
            SELECT
                pd.id,
                pd.id com_id,
                from_part.id com_from_part_id,
                from_part.panel com_from_panel,
                CONCAT(mp.nama_part, ' - ', mp.bag) com_nama_part,
                CONCAT(from_master_part.nama_part, ' - ', from_master_part.bag) as com_from_part,
                pd.master_part_id com_master_part_id,
                pd.master_secondary_id com_master_secondary_id,
                COALESCE(pd.tujuan, ms.tujuan) as com_tujuan,
                COALESCE(pds.proses, ms.proses) as com_proses,
                pd.cons com_cons,
                UPPER(pd.unit) com_unit,
                COALESCE(pd.part_status, '-') com_part_status,
                stocker.total com_total_stocker,
                GROUP_CONCAT(DISTINCT masteritem.itemdesc) com_item,
                pd.status
            FROM
                `part_detail` pd
                inner join master_part mp on pd.master_part_id = mp.id
                left join master_secondary ms on pd.master_secondary_id = ms.id
                left join part_detail_item on part_detail_item.part_detail_id = pd.id
                left join signalbit_erp.bom_jo_item on bom_jo_item.id = part_detail_item.bom_jo_item_id
                left join signalbit_erp.masteritem on masteritem.id_item = bom_jo_item.id_item
                left join part_detail as from_part_detail on from_part_detail.id = pd.from_part_detail
                left join master_part as from_master_part on from_master_part.id = from_part_detail.master_part_id
                left join part as from_part on from_part.id = from_part_detail.part_id
                left join (
                    select
                        part_detail_id,
                        GROUP_CONCAT(CONCAT(master_secondary.proses, ' - ', master_secondary.tujuan) ORDER BY part_detail_secondary.urutan SEPARATOR ' // ') as proses
                    from
                        part_detail_secondary
                        left join master_secondary on master_secondary.id = part_detail_secondary.master_secondary_id
                    group by
                        part_detail_id
                ) pds on pds.part_detail_id = pd.id
                left join (
                    select
                        COUNT(id) total,
                        part_detail_id
                    from
                        stocker_input
                    group by
                        part_detail_id
                ) stocker on stocker.part_detail_id = pd.id
            where
                pd.part_id = '" . $request->id . "' and
                (pd.part_status = 'complement')
            GROUP BY
                pd.id
            order by
                pd.id asc
            "
        );

        return DataTables::of($list_part)->toJson();
    }

    public function cancelPartDetail(Request $request, $id=0) {
        $partDetail = PartDetail::with('masterPart')->find($id);

        if ($partDetail) {

            // Check Closing
            $dataCheckClosing = DB::table("form_cut_input")->selectRaw("form_cut_input.*")
                ->leftJoin("part_form", "part_form.form_id", "=", "form_cut_input.id")
                ->leftJoin("part", "part.id", "=", "part_form.part_id")
                ->leftJoin("part_detail", "part_detail.part_id", "=", "part.id")
                ->where("part_detail.id", $partDetail->id)
                ->groupBy("form_cut_input.id")
                ->get();

            foreach($dataCheckClosing as $data){
                if (checkClosingDate($data->waktu_selesai)) {
                    return array(
                        "status" => 400,
                        "message" => "Data tidak dapat disimpan karena periode sudah ditutup.",
                        "additional" => "Closing"
                    );
                }
            }

            // Update Part Detail Status to Inactive
            $partDetailUpdate = $partDetail->update([
               "status" => "inactive",
               "updated_by" => Auth::user() ? Auth::user()->id : null,
               "updated_by_username" => Auth::user() ? Auth::user()->username : null,
            ]);

            if ($partDetailUpdate) {
                // Opsi : ikut cancel stocker yang sudah di-print
                $cancelStockerMessage = "";
                if ($request->cancel_stocker == 1) {
                    $printedStockers = Stocker::where('part_detail_id', $partDetail->id)
                        ->where(function ($query) {
                            $query->whereNull('cancel')->orWhere('cancel', '!=', 'y');
                        });

                    Log::channel('deletePartDetail')->info([
                        "Cancel Part Detail With Printed Stocker",
                        "By ".(Auth::user() ? Auth::user()->id." ".Auth::user()->username : "System"),
                        $partDetail,
                        (clone $printedStockers)->get(),
                    ]);

                    $cancelledStocker = $printedStockers->update(["cancel" => "y"]);

                    $cancelStockerMessage = '<br>'.$cancelledStocker.' stocker ikut di-cancel.';
                }

                return array(
                    'status' => 200,
                    'message' => 'Part Detail <br> "'.$partDetail->masterPart->nama_part.'" <br> berhasil diupdate menjadi Inactive. <br> "'.$partDetail->id.'"'.$cancelStockerMessage,
                    'redirect' => '',
                    'table' => $partDetail->part_status == 'complement' ? 'datatable_list_part_complement' : 'datatable_list_part',
                    'additional' => [],
                );
            }
        }

        return array(
            'status' => 400,
            'message' => 'Part Detail <br> "'.$partDetail->masterPart->nama_part.'" <br> gagal diupdate menjadi Inactive. <br> "'.$partDetail->id.'"',
            'redirect' => '',
            'table' => $partDetail->part_status == 'complement' ? 'datatable_list_part_complement' : 'datatable_list_part',
            'additional' => [],
        );
    }

    public function uncancelPartDetail($id=0) {
        $partDetail = PartDetail::with('masterPart')->find($id);

        if ($partDetail) {

            // Check Closing
            $dataCheckClosing = DB::table("form_cut_input")->selectRaw("form_cut_input.*")
                ->leftJoin("part_form", "part_form.form_id", "=", "form_cut_input.id")
                ->leftJoin("part", "part.id", "=", "part_form.part_id")
                ->leftJoin("part_detail", "part_detail.part_id", "=", "part.id")
                ->where("part_detail.id", $partDetail->id)
                ->groupBy("form_cut_input.id")
                ->get();

            foreach($dataCheckClosing as $data){
                if (checkClosingDate($data->waktu_selesai)) {
                    return array(
                        "status" => 400,
                        "message" => "Data tidak dapat disimpan karena periode sudah ditutup.",
                        "additional" => "Closing"
                    );
                }
            }

            // Update Part Detail Status to Inactive
            $partDetailUpdate = $partDetail->update([
               "status" => "active",
               "updated_by" => Auth::user() ? Auth::user()->id : null,
               "updated_by_username" => Auth::user() ? Auth::user()->username : null,
            ]);

            if ($partDetailUpdate) {
                $cancelledStocker = Stocker::where('part_detail_id', $partDetail->id)
                    ->where(function ($query) {
                        $query->where('cancel', '=', 'y');
                    });

                Log::channel('deletePartDetail')->info([
                    "Cancel Part Detail With Printed Stocker",
                    "By ".(Auth::user() ? Auth::user()->id." ".Auth::user()->username : "System"),
                    $partDetail,
                    (clone $cancelledStocker)->get(),
                ]);

                $uncancelStocker = $cancelledStocker->update(["cancel" => "n"]);

                $uncancelStockerMessage = '<br>'.$uncancelStocker.' stocker ikut di restore.';

                return array(
                    'status' => 200,
                    'message' => 'Part Detail <br> "'.$partDetail->masterPart->nama_part.'" <br> berhasil diupdate menjadi Active. <br> "'.$partDetail->id.'" <br> '.$uncancelStockerMessage,
                    'redirect' => '',
                    'table' => $partDetail->part_status == 'complement' ? 'datatable_list_part_complement' : 'datatable_list_part',
                    'additional' => [],
                );
            }
        }

        return array(
            'status' => 400,
            'message' => 'Part Detail <br> "'.$partDetail->masterPart->nama_part.'" <br> gagal diupdate menjadi Active. <br> "'.$partDetail->id.'"',
            'redirect' => '',
            'table' => $partDetail->part_status == 'complement' ? 'datatable_list_part_complement' : 'datatable_list_part',
            'additional' => [],
        );
    }

    public function destroyPartDetail($id=0) {
        ini_set('max_execution_time', 3600);

        $partDetail = PartDetail::with('masterPart')->find($id);

        if ($partDetail) {

            // Check Closing
            $dataCheckClosing = DB::table("form_cut_input")->selectRaw("form_cut_input.*")
                ->leftJoin("part_form", "part_form.form_id", "=", "form_cut_input.id")
                ->leftJoin("part", "part.id", "=", "part_form.part_id")
                ->leftJoin("part_detail", "part_detail.part_id", "=", "part.id")
                ->where("part_detail.id", $partDetail->id)
                ->groupBy("form_cut_input.id")
                ->get();

            foreach($dataCheckClosing as $data){
                if (checkClosingDate($data->waktu_selesai)) {
                    return array(
                        "status" => 400,
                        "message" => "Data tidak dapat disimpan karena periode sudah ditutup.",
                        "additional" => "Closing"
                    );
                }
            }

            // Check Part Form
            if (PartForm::where('part_id', $partDetail->part_id)->exists()) {
                return array(
                    'status' => 400,
                    'message' => 'Part sudah memiliki Form Cut, tidak dapat dihapus.',
                    'redirect' => '',
                    'table' => $partDetail->part_status == 'complement' ? 'datatable_list_part_complement' : 'datatable_list_part',
                    'additional' => [],
                );
            }

            // Cek apakah part sudah memiliki stocker (sudah print stocker)
            $stockerCount = Stocker::where("part_detail_id", $partDetail->id)->count();
            if ($stockerCount > 0) {
                return array(
                    'status' => 400,
                    'message'  => 'Part sudah memiliki data Stocker terkait, tidak dapat menambah Part Detail.',
                );
            }

            if ($partDetail->delete()) {
                // Delete related stocker input
                $stockers = Stocker::where('part_detail_id', $id)->get();
                $stockerIdQrs = $stockers->pluck('id_qr_stocker')->toArray();
                $stockerIds = $stockers->pluck('id')->toArray();

                // Log the deletion
                Log::channel('deletePartDetail')->info([
                    "Deleting Data",
                    "By ".(Auth::user() ? Auth::user()->id." ".Auth::user()->username : "System"),
                    $partDetail,
                    DB::table("part_detail_secondary")->where('part_detail_id', $id)->get(),
                    DB::table("stocker_input")->whereIn('id_qr_stocker', $stockerIdQrs)->get(),
                    DB::table("dc_in_input")->whereIn('id_qr_stocker', $stockerIdQrs)->get(),
                    DB::table("secondary_in_input")->whereIn('id_qr_stocker', $stockerIdQrs)->get(),
                    DB::table("secondary_inhouse_in_input")->whereIn('id_qr_stocker', $stockerIdQrs)->get(),
                    DB::table("secondary_inhouse_input")->whereIn('id_qr_stocker', $stockerIdQrs)->get(),
                    DB::table("rack_detail_stocker")->whereIn('stocker_id', $stockerIds)->get(),
                    DB::table("trolley_stocker")->whereIn('stocker_id', $stockerIds)->get(),
                    DB::table("loading_line")->whereIn('stocker_id', $stockerIds)->get()
                ]);

                $deletePartDetailSecondary = PartDetailSecondary::where('part_detail_id', $id)->delete();
                // $deleteStocker = Stocker::where('part_detail_id', $id)->delete();
                $deleteStocker = Stocker::where('part_detail_id', $id)->update(["cancel" => "y"]);
                $deleteDc = DCIn::whereIn('id_qr_stocker', $stockerIdQrs)->delete();
                $deleteSecondaryIn = SecondaryIn::whereIn('id_qr_stocker', $stockerIdQrs)->delete();
                $deleteSecondaryInHouseIn = SecondaryInHouseIn::whereIn('id_qr_stocker', $stockerIdQrs)->delete();
                $deleteSecondaryInHouseOut = SecondaryInHouse::whereIn('id_qr_stocker', $stockerIdQrs)->delete();
                $deleteRackDetailStocker = RackDetailStocker::whereIn('stocker_id', $stockerIds)->delete();
                $deleteTrolleyStocker = TrolleyStocker::whereIn('stocker_id', $stockerIds)->delete();
                $deleteLoadingLine = LoadingLine::whereIn('stocker_id', $stockerIds)->delete();

                return array(
                    'status' => 200,
                    'message' => 'Part Detail <br> "'.$partDetail->masterPart->nama_part.'" <br> berhasil dihapus. <br> "'.$partDetail->id.'"',
                    'redirect' => '',
                    'table' => $partDetail->part_status == 'complement' ? 'datatable_list_part_complement' : 'datatable_list_part',
                    'additional' => [],
                );
            }
        }

        return array(
            'status' => 400,
            'message' => 'Part Detail <br> "'.$partDetail->masterPart->nama_part.'" <br> gagal dihapus. <br> "'.$partDetail->id.'"',
            'redirect' => '',
            'table' => 'datatable_list_part',
            'additional' => [],
        );
    }

    public function partDetailList(Request $request) {

        if ($request->ajax()) {
            $partDetails = $this->partDetailListQuery($request)->get();

            return DataTables::of($partDetails)->toJson();
        }

        return view("marker.part.part-detail-list", [
            "page" => $request->page ? $request->page : "dashboard-marker",
            "subPageGroup" => $request->subPageGroup ? $request->subPageGroup : "proses-marker",
            "subPage" => $request->subPage ? $request->subPage : "part",
        ]);
    }

    public function exportPartDetailList(Request $request) {
        ini_set("max_execution_time", 36000);
        ini_set('memory_limit', '1024M');

        $partDetails = $this->partDetailListQuery($request)->get();

        $excel = FastExcel::create('list-part-detail');

        $sheet = $excel->sheet();

        $sheet->writeRow(
            ['List Part Detail'],
            [
                'font-style' => 'bold',
                'font-size'  => 14,
                'halign'     => 'center',
                'valign'     => 'center',
            ]
        );

        $filterInfo = [];
        foreach (["dateFrom" => "Tanggal Awal", "dateTo" => "Tanggal Akhir", "ws" => "No. WS", "color" => "Color", "panel" => "Panel", "part" => "Part", "part_status" => "Status Part"] as $key => $label) {
            if ($request->filled($key)) {
                $filterInfo[] = $label.' : '.$request->input($key);
            }
        }

        $sheet->writeRow(
            [count($filterInfo) > 0 ? implode('  |  ', $filterInfo) : 'Semua Data'],
            [
                'halign' => 'center',
            ]
        );

        $sheet->writeRow(['']);

        $sheet->writeRow(
            [
                'No. WS',
                'Style',
                'Color',
                'Panel',
                'Status Panel',
                'Part',
                'Status Part',
                'Proses',
                'Created At',
            ],
            [
                'font-style' => 'bold',
                'fill-color' => '#DDEBF7',
                'border'     => 'thin',
                'halign'     => 'center',
                'valign'     => 'center',
            ]
        );

        foreach ($partDetails as $partDetail) {
            $sheet->writeRow(
                [
                    $partDetail->ws,
                    $partDetail->styleno,
                    $partDetail->color,
                    $partDetail->panel,
                    $partDetail->panel_status,
                    $partDetail->nama_part,
                    $partDetail->part_status,
                    $partDetail->proses,
                    $partDetail->created_at_text ?: '',
                ],
                [
                    'border' => 'thin',
                ]
            );
        }

        foreach (range('A', 'I') as $col) {
            $sheet->setColWidth($col, 20);
        }

        return $excel->download();
    }

    /**
     * Query bersama untuk datatable & export supaya isinya tidak bisa berbeda.
     */
    private function partDetailListQuery(Request $request) {
        return PartDetail::selectRaw("
                part_detail.id,
                master_sb_ws.ws,
                master_sb_ws.styleno,
                master_sb_ws.color,
                ( CASE WHEN COALESCE(pcust.set_part_status, part_detail.part_status) = 'complement' THEN COALESCE ( p_com.panel, part.panel ) ELSE part.panel END ) panel,
                ( CASE WHEN COALESCE(pcust.set_part_status, part_detail.part_status) = 'complement' THEN COALESCE ( p_com.panel_status, part.panel_status ) ELSE part.panel_status END ) panel_status,
                master_part.nama_part,
                COALESCE(pcust.set_part_status, part_detail.part_status) part_status,
                COALESCE(GROUP_CONCAT(DISTINCT multi_master_secondary.proses ORDER BY multi_master_secondary.proses SEPARATOR ', '), master_secondary.proses) proses,
                DATE_FORMAT(MIN(part_detail.created_at), '%Y-%m-%d %H:%i') created_at_text
            ")->
            leftJoin("part", "part.id", "=", "part_detail.part_id")->
            leftJoin("master_sb_ws", "master_sb_ws.id_act_cost", "=", "part.act_costing_id")->
            leftJoin("part_custom as pcust", function ($join) {
                $join->on("pcust.part_id", "=", "part.id");
                $join->on("pcust.part_detail_id", "=", "part_detail.id");
                $join->on("pcust.color", "=", "master_sb_ws.color");
            })->
            // com
            leftJoin("part_detail as pd_com", function ($join) {
                $join->on("pd_com.id", "=", "part_detail.from_part_detail");
                $join->whereRaw("part_detail.part_status = 'complement'");
            })->
            leftJoin("part as p_com", "p_com.id", "=", "pd_com.part_id")->
            // main
            leftJoin("part_detail as pd_main", function ($join) {
                $join->on("pd_main.from_part_detail", "=", "part_detail.id");
                $join->whereRaw("part_detail.part_status != 'complement'");
            })->
            leftJoin("part as p_main", "p_main.id", "=", "pd_main.part_id")->
            leftJoin("part_custom as pcust_main", function ($join) {
                $join->on("pcust_main.part_id", "=", "p_main.id");
                $join->on("pcust_main.part_detail_id", "=", "pd_main.id");
                $join->on("pcust_main.color", "=", "master_sb_ws.color");
            })->
            leftJoin("master_part", "master_part.id", "=", "part_detail.master_part_id")->
            leftJoin("master_secondary", "master_secondary.id", "=", "part_detail.master_secondary_id")->
            leftJoin("part_detail_secondary", "part_detail_secondary.part_detail_id", "=", "part_detail.id")->
            leftJoin("master_secondary as multi_master_secondary", "multi_master_secondary.id", "=", "part_detail_secondary.master_secondary_id")->
            when($request->dateFrom, function ($query) use ($request) {
                // Dibandingkan langsung ke timestamp (bukan DATE(created_at)) supaya index created_at tetap terpakai
                $query->where("part_detail.created_at", ">=", $request->dateFrom." 00:00:00");
            })->
            when($request->dateTo, function ($query) use ($request) {
                $query->where("part_detail.created_at", "<=", $request->dateTo." 23:59:59");
            })->
            when($request->ws, function ($query) use ($request) {
                $query->where("master_sb_ws.ws", "like", "%".$request->ws."%");
            })->
            when($request->color, function ($query) use ($request) {
                $query->where("master_sb_ws.color", $request->color);
            })->
            when($request->panel, function ($query) use ($request) {
                $query->whereRaw("( CASE WHEN COALESCE(pcust.set_part_status, part_detail.part_status) = 'complement' THEN COALESCE ( p_com.panel, part.panel ) ELSE part.panel END ) = ?", [$request->panel]);
            })->
            when($request->part, function ($query) use ($request) {
                $query->where("master_part.nama_part", "like", "%".$request->part."%");
            })->
            when($request->part_status, function ($query) use ($request) {
                $query->whereRaw("COALESCE(pcust.set_part_status, part_detail.part_status) = ?", [$request->part_status]);
            })->
            whereNotNull("part.act_costing_id")->
            whereRaw("( ( part.panel_status = 'complement' AND (pcust_main.set_part_status is null OR pcust_main.set_part_status = 'complement') ) OR part.panel_status != 'complement' ) ")->
            whereRaw("COALESCE(pcust.set_part_status, part_detail.part_status) != 'complement'")->
            whereRaw("COALESCE(part_detail.status, 'active') = 'active'")->
            groupByRaw("
                master_sb_ws.id_act_cost,
                master_sb_ws.color,
                ( CASE WHEN COALESCE(pcust.set_part_status, part_detail.part_status) = 'complement' THEN COALESCE ( p_com.panel, part.panel ) ELSE part.panel END ),
                ( CASE WHEN COALESCE(pcust.set_part_status, part_detail.part_status) = 'complement' THEN COALESCE ( p_com.panel_status, part.panel_status ) ELSE part.panel_status END ),
                master_part.nama_part,
                COALESCE(pcust.set_part_status, part_detail.part_status)
            ")->
            orderBy("part_detail.created_at", "desc")->
            orderBy("master_sb_ws.ws")->
            orderBy("master_part.nama_part");
    }

    public function previewImportPartCustom(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv|max:2048',
        ], [
            'file.required' => 'Pilih file Excel terlebih dahulu.',
            'file.mimes'    => 'Format file harus .xlsx, .xls, atau .csv',
            'file.max'      => 'Ukuran file maksimal 2 MB',
        ]);

        try {
            // Read Excel File to Array
            $data = Excel::toArray([], $request->file('file'))[0];

            if (count($data) <= 1) {
                return response()->json([
                    'status'  => 400,
                    'message' => 'File Excel kosong atau hanya berisi header.'
                ], 400);
            }

            // Ambil header (baris ke-0) & buat lowercase
            $header = array_map('strtolower', array_map('trim', $data[0]));

            // Mapping index kolom dari header
            $colTglBerlaku = array_search('tanggal berlaku', $header);
            $colWs         = array_search('worksheet', $header);
            $colBuyer      = array_search('buyer', $header);
            $colStyle      = array_search('style', $header);
            $colColor      = array_search('color', $header);
            $colPanel      = array_search('panel', $header);
            $colPart       = array_search('part', $header);
            $colPartStatus = array_search('part status', $header);

            // Validasi keberadaan kolom di header Excel
            if (
                $colTglBerlaku === false || $colWs === false || $colBuyer === false || $colStyle === false || $colColor === false || $colPanel === false || $colPart === false || $colPartStatus === false
            ) {
                return response()->json([
                    'status'  => 400,
                    'message' => 'Format header Excel tidak sesuai. Wajib ada kolom: Tanggal berlaku, Worksheet, Buyer, Style, Color, Panel, Part, Part Status'
                ], 400);
            }

            $mappedCols = [$colTglBerlaku, $colWs, $colBuyer, $colStyle, $colColor, $colPanel, $colPart, $colPartStatus];

            $previewData = [];
            $errorRows = [];
            $closingPartCache = [];

            // Loop data mulai baris ke-1 (setelah header)
            for ($i = 1; $i < count($data); $i++) {
                $row = $data[$i];

                // Abaikan jika baris kosong (hanya cek kolom data, kolom keterangan di samping diabaikan)
                $mappedValues = array_map(fn ($c) => trim((string) ($row[$c] ?? '')), $mappedCols);
                if (empty(array_filter($mappedValues, fn ($v) => $v !== ''))) {
                    continue;
                }

                $tglBerlakuRaw = $row[$colTglBerlaku] ?? null;
                $tglBerlaku = $this->parseImportDate($tglBerlakuRaw);
                $ws         = trim($row[$colWs] ?? '');
                $buyer      = trim($row[$colBuyer] ?? '');
                $style      = trim($row[$colStyle] ?? '');
                $color      = trim($row[$colColor] ?? '');
                $panel      = trim($row[$colPanel] ?? '');
                $part       = trim($row[$colPart] ?? '');
                $partStatus = strtolower(trim($row[$colPartStatus] ?? ''));

                // 1. Validasi Kelengkapan Data per Baris
                if (empty($ws) || empty($buyer) || empty($style) || empty($color) || empty($panel) || empty($part) || empty($partStatus)) {
                    $errorRows[] = "Baris " . ($i + 1) . ": Ada kolom yang masih kosong.";
                    continue;
                }

                // Tanggal berlaku boleh kosong; jika diisi, formatnya harus valid
                if (trim((string) $tglBerlakuRaw) !== '' && !$tglBerlaku) {
                    $errorRows[] = "Baris " . ($i + 1) . ": Format Tanggal berlaku '{$tglBerlakuRaw}' tidak valid.";
                    continue;
                }

                if (!in_array($partStatus, ['regular', 'complement'])) {
                    $errorRows[] = "Baris " . ($i + 1) . ": Part Status '{$partStatus}' tidak valid (regular / complement).";
                    continue;
                }

                // 2. Cari Master Part berdasarkan WS & Panel
                $currentPart = Part::where("act_costing_ws", $ws)->where("panel", $panel)->first();
                if (!$currentPart) {
                    $errorRows[] = "Baris " . ($i + 1) . ": Data Part dengan WS '{$ws}' dan Panel '{$panel}' tidak ditemukan.";
                    continue;
                }

                // Check closing form per part & color marker (cache agar tidak query berulang)
                $closingKey = $currentPart->id . '|' . strtolower($color);
                if (!array_key_exists($closingKey, $closingPartCache)) {
                    $dataCheckClosing = DB::table("form_cut_input")->selectRaw("form_cut_input.id, form_cut_input.waktu_selesai")
                        ->join("part_form", "part_form.form_id", "=", "form_cut_input.id")
                        ->join("marker_input", "marker_input.id", "=", "form_cut_input.marker_id")
                        ->where("part_form.part_id", $currentPart->id)
                        ->where("marker_input.color", $color)
                        ->groupBy("form_cut_input.id", "form_cut_input.waktu_selesai")
                        ->get();

                    $closingPartCache[$closingKey] = $dataCheckClosing->contains(fn ($data) => checkClosingDate($data->waktu_selesai));
                }

                if ($closingPartCache[$closingKey]) {
                    $errorRows[] = "Baris " . ($i + 1) . ": Part dengan WS '{$ws}', Panel '{$panel}' dan Color '{$color}' memiliki form yang periodenya sudah ditutup.";
                    continue;
                }

                // 3. Cari Detail Part
                $currentPartDetail = PartDetail::selectRaw("part_detail.*, master_part.nama_part")
                    ->leftJoin("master_part", "master_part.id", "=", "part_detail.master_part_id")
                    ->where("part_id", $currentPart->id)
                    ->where("master_part.nama_part", $part)
                    ->first();

                if (!$currentPartDetail) {
                    $errorRows[] = "Baris " . ($i + 1) . ": Nama Part '{$part}' tidak ditemukan pada WS '{$ws}' dan Panel '{$panel}'.";
                    continue;
                }

                $currentPartCustom = PartCustom::where("part_detail_id", $currentPartDetail->id)->where("color", $color)->first();
                if ($currentPartCustom) {
                    $errorRows[] = "Baris " . ($i + 1) . " Sudah ada Custom Part.";
                    continue;
                }

                // Push ke array preview jika semua data valid
                $previewData[] = [
                    'row'             => $i + 1,
                    'tanggal_berlaku' => $tglBerlaku,
                    'ws'              => $currentPart->act_costing_ws,
                    'buyer'           => $currentPart->buyer,
                    'style'           => $currentPart->style,
                    'color'           => $color,
                    'panel'           => $currentPart->panel,
                    'part'            => $currentPartDetail->nama_part,
                    'part_id'         => $currentPart->id,
                    'part_detail_id'  => $currentPartDetail->id,
                    'part_status'     => $currentPartDetail->part_status,
                    'set_part_status' => $partStatus,
                ];
            }

            return response()->json([
                'status'     => 200,
                'message'    => 'Preview data berhasil dibaca.',
                'total_data' => count($previewData),
                'errors'     => $errorRows,
                'data'       => $previewData
            ]);

        } catch (\Exception $e) {
            Log::error($e->getMessage());

            return response()->json([
                'status'  => 500,
                'message' => 'Gagal membaca file Excel: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Menyimpan data hasil import Excel yang sudah dipreview
     */
    public function storePartCustomImport(Request $request)
    {
        $request->validate([
            'data' => 'required|array|min:1',
        ], [
            'data.required' => 'Data import tidak boleh kosong.',
        ]);

        try {
            // Check closing form per part & color marker
            $importItems = collect($request->data);
            $partIds = $importItems->pluck('part_id')->filter()->unique()->values();
            $colors = $importItems->pluck('color')->filter()->unique()->values();
            $importKeys = $importItems->map(fn ($item) => ($item['part_id'] ?? '') . '|' . strtolower(trim($item['color'] ?? '')))->unique()->flip();

            $dataCheckClosing = DB::table("form_cut_input")->selectRaw("form_cut_input.id, form_cut_input.waktu_selesai, part_form.part_id, marker_input.color")
                ->join("part_form", "part_form.form_id", "=", "form_cut_input.id")
                ->join("marker_input", "marker_input.id", "=", "form_cut_input.marker_id")
                ->whereIn("part_form.part_id", $partIds)
                ->whereIn("marker_input.color", $colors)
                ->groupBy("form_cut_input.id", "form_cut_input.waktu_selesai", "part_form.part_id", "marker_input.color")
                ->get();

            foreach ($dataCheckClosing as $data) {
                $dataKey = $data->part_id . '|' . strtolower(trim($data->color));

                if ($importKeys->has($dataKey) && checkClosingDate($data->waktu_selesai)) {
                    return response()->json([
                        'status'  => 400,
                        'message' => "Data tidak dapat disimpan karena ada form dengan Color '{$data->color}' yang periodenya sudah ditutup."
                    ]);
                }
            }

            DB::beginTransaction();

            foreach ($request->data as $item) {
                // Sesuaikan nama kolom tabel database 'part_custom' Anda
                PartCustom::create([
                    'part_id'             => $item['part_id'],
                    'part_detail_id'      => $item['part_detail_id'],
                    'color'               => $item['color'],
                    'part_status'         => strtolower($item['part_status'] ?? ''),
                    'set_part_status'     => strtolower($item['set_part_status'] ?? ''),
                    'tanggal_berlaku'     => $this->parseImportDate($item['tanggal_berlaku'] ?? null),
                    'created_by'          => auth()->user()->id,
                    'created_by_username' => auth()->user()->username,
                ]);
            }

            DB::commit();

            return response()->json([
                'status'  => 200,
                'message' => count($request->data) . ' Data Custom Part berhasil disimpan!'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e->getMessage());

            return response()->json([
                'status'  => 500,
                'message' => 'Gagal menyimpan data: ' . $e->getMessage()
            ], 500);
        }
    }

    // Pending part form
    public function pendingPartForm(Request $request)
    {
        return view("part.pending-part-form", ["page" => "dashboard-stocker"]);
    }

    private function pendingPartFilter($filterKode = null, $filterWs = null, $filterPanel = null)
    {
        $filter = "";
        if ($filterKode) {
            $filter .= " AND part.kode LIKE ".DB::getPdo()->quote('%'.$filterKode.'%')." ";
        }
        if ($filterWs) {
            $filter .= " AND part.act_costing_ws LIKE ".DB::getPdo()->quote('%'.$filterWs.'%')." ";
        }
        if ($filterPanel) {
            $filter .= " AND part.panel LIKE ".DB::getPdo()->quote('%'.$filterPanel.'%')." ";
        }

        return $filter;
    }

    // COUNT(DISTINCT ...) supaya satu form tidak terhitung berkali-kali
    // akibat fan-out join (beberapa baris part_form per form, dsb).
    private function pendingPartCountColumns()
    {
        return "
            COUNT(DISTINCT marker_input.id) total_marker,
            COUNT(DISTINCT form_cut_input.id) total_form,
            COUNT(DISTINCT CASE WHEN form_cut_input.status != 'SELESAI PENGERJAAN' THEN form_cut_input.id END) total_incomplete,
            COUNT(DISTINCT CASE WHEN form_cut_input.status = 'SELESAI PENGERJAAN' AND part_form.id IS NULL THEN form_cut_input.id END) total_pending,
            COUNT(DISTINCT CASE WHEN form_cut_input.status = 'SELESAI PENGERJAAN' AND part_form.id IS NOT NULL THEN form_cut_input.id END) total_allocated
        ";
    }

    private function pendingPartFrom($filter)
    {
        return "
            from part
            left join marker_input on marker_input.act_costing_id = part.act_costing_id and marker_input.panel = part.panel
            -- tgl_form_cut disamakan dengan ThisYearScope pada model FormCutInput (dipakai getPartForms)
            left join form_cut_input on form_cut_input.marker_id = marker_input.id
                and form_cut_input.tgl_form_cut >= DATE ( NOW()- INTERVAL 1 YEAR )
            left join part_form on part_form.form_id = form_cut_input.id
            where
                part.created_at >= DATE ( NOW()- INTERVAL 1 YEAR )
                ".$filter."
        ";
    }

    public function pendingPartQuery($filterKode = null, $filterWs = null, $filterPanel = null)
    {
        $filter = $this->pendingPartFilter($filterKode, $filterWs, $filterPanel);

        $query = "
            select
                part.id,
                part.kode,
                part.act_costing_ws,
                part.panel,
                ".$this->pendingPartCountColumns()."
            ".$this->pendingPartFrom($filter)."
            GROUP BY
                part.id
            order by
                total_pending desc,
                total_form desc,
                part.id desc
        ";

        return $query;
    }

    public function getPendingPart(Request $request)
    {
        $query = $this->pendingPartQuery();
        $parts = DB::select($query);

        return Datatables::of($parts)->toJson();
    }

    public function getPendingPartSummary(Request $request)
    {
        $filterKode  = $request->filter_kode ?? null;
        $filterWs    = $request->filter_ws ?? null;
        $filterPanel = $request->filter_panel ?? null;

        // Hitung langsung tanpa GROUP BY part.id, supaya form yang dimiliki
        // beberapa part (act_costing_id + panel sama) tidak dijumlah dobel.
        $filter = $this->pendingPartFilter($filterKode, $filterWs, $filterPanel);
        $summary = DB::selectOne("
            select
                ".$this->pendingPartCountColumns()."
            ".$this->pendingPartFrom($filter)."
        ");

        return array(
            'totalMarker' => (int) ($summary->total_marker ?? 0),
            'totalForm' => (int) ($summary->total_form ?? 0),
            'totalIncomplete' => (int) ($summary->total_incomplete ?? 0),
            'totalPending' => (int) ($summary->total_pending ?? 0),
            'totalAllocated' => (int) ($summary->total_allocated ?? 0),
        );
    }

    public function partFormQuery($filterKode = null, $filterWs = null, $filterPanel = null, $status = null)
    {
        $formsQuery = FormCutInput::selectRaw("
            form_cut_input.id,
            users.name as alokasi,
            form_cut_input.status,
            marker_input.id marker_id,
            part.id part_id,
            form_cut_input.no_form,
            part.kode kode_part,
            marker_input.kode kode_marker,
            marker_input.act_costing_ws,
            marker_input.color,
            marker_input.panel,
            form_cut_input.waktu_mulai,
            form_cut_input.waktu_selesai,
            form_cut_input.tipe_form_cut,
            form_cut_input.no_cut,
            form_cut_input.operator,
            form_cut_input.edited,
            form_cut_input.edit_notes,
            form_cut_input.edited_by_username,
            SUM(form_cut_input_detail.lembar_gelaran) total_lembar
        ")->
        leftJoin("users", "users.id", "=", "form_cut_input.no_meja")->
        leftJoin("form_cut_input_detail", "form_cut_input_detail.form_cut_id", "=", "form_cut_input.id")->
        leftJoin("part_form", "part_form.form_id", "=", "form_cut_input.id")->
        leftJoin("marker_input", "marker_input.id", "=", "form_cut_input.marker_id")->
        leftJoin("part", function ($join) {
            $join->on("part.act_costing_id", "=", "marker_input.act_costing_id");
            $join->on("part.panel", "=", "marker_input.panel");
        })->
        whereRaw("part.created_at >= DATE ( NOW()- INTERVAL 1 YEAR )");
        // Filter disamakan dengan pendingPartFilter() (kolom part, LIKE %...%)
        if ($filterKode) {
            $formsQuery->where("part.kode", "LIKE", "%".$filterKode."%");
        }
        if ($filterWs) {
            $formsQuery->where("part.act_costing_ws", "LIKE", "%".$filterWs."%");
        }
        if ($filterPanel) {
            $formsQuery->where("part.panel", "LIKE", "%".$filterPanel."%");
        }
        if ($status == "incomplete") {
            $formsQuery->where("form_cut_input.status", "!=", "SELESAI PENGERJAAN");
        }
        if ($status == "pending") {
            $formsQuery->where("form_cut_input.status", "=", "SELESAI PENGERJAAN")->whereNull("part_form.id");
        }
        if ($status == "allocated") {
            $formsQuery->where("form_cut_input.status", "=", "SELESAI PENGERJAAN")->whereNotNull("part_form.id");
        }
        $forms = $formsQuery->groupBy("form_cut_input.id")->orderBy("form_cut_input.waktu_mulai", "desc");

        return $forms;
    }

    public function getPartForms(Request $request)
    {
        $filterKode = $request->filter_kode;
        $filterWs = $request->filter_ws;
        $filterPanel = $request->filter_panel;
        $status = $request->status;

        $formsQuery = $this->partFormQuery($filterKode, $filterWs, $filterPanel, $status);
        $forms = $formsQuery->get();

        // Total lembar dihitung dari data yang sudah terfilter (filter kolom datatable), sebelum dipotong per halaman
        $datatable = new class($forms) extends \Yajra\DataTables\CollectionDataTable {
            protected $sumTotalLembar = 0;

            protected function paginate()
            {
                $this->sumTotalLembar = $this->collection->sum(fn ($row) => (float) data_get($row, 'total_lembar', 0));

                parent::paginate();
            }

            protected function render(array $data)
            {
                $this->appends['sum_total_lembar'] = $this->sumTotalLembar;

                return parent::render($data);
            }
        };

        return $datatable->toJson();
    }

    public function getPartFormList(Request $request)
    {
        $filterKode = $request->filter_kode;
        $filterWs = $request->filter_ws;
        $filterPanel = $request->filter_panel;
        $status = $request->status;

        $formsQuery = $this->partFormQuery($filterKode, $filterWs, $filterPanel, $status);
        $forms = $formsQuery->get();

        return $forms;
    }

    /**
     * Daftar part yang bisa dipilih untuk alokasi sebuah form
     * (part dengan act_costing_id + panel yang sama dengan marker form tsb).
     */
    public function getFormPartOptions(Request $request)
    {
        $request->validate([
            'form_id' => 'required|integer',
        ]);

        $marker = DB::table("form_cut_input")
            ->select("marker_input.act_costing_id", "marker_input.panel")
            ->join("marker_input", "marker_input.id", "=", "form_cut_input.marker_id")
            ->where("form_cut_input.id", $request->form_id)
            ->first();

        if (!$marker) {
            return response()->json(["status" => 404, "message" => "Form / marker tidak ditemukan.", "parts" => []]);
        }

        $parts = DB::table("part")
            ->selectRaw("
                part.id,
                part.kode,
                part.act_costing_ws,
                part.style,
                part.panel,
                DATE_FORMAT(part.created_at, '%d-%m-%Y') tanggal,
                COUNT(part_form.id) total_form
            ")
            ->leftJoin("part_form", "part_form.part_id", "=", "part.id")
            ->where("part.act_costing_id", $marker->act_costing_id)
            ->where("part.panel", $marker->panel)
            ->groupBy("part.id")
            ->orderBy("part.id", "desc")
            ->get();

        return response()->json(["status" => 200, "parts" => $parts]);
    }

    public function getPartList(Request $request)
    {
        $parts = Part::where('created_at', '>', now()->subYear());

        if ($request->filled('act_costing_ws')) {
            $parts->where('act_costing_ws', $request->act_costing_ws);
        }

        if ($request->filled('panel')) {
            $parts->where('panel', $request->panel);
        }

        return response()->json($parts->orderBy('id', "desc")->get());
    }

    public function getPartInformation(Request $request)
    {
        $part = Part::with('partDetails')->where('kode', $request->kode)->first();

        return $part;
    }

    /**
     * Ubah nilai tanggal dari Excel (serial number atau teks) ke format Y-m-d.
     * Mengembalikan null jika tidak bisa dibaca.
     */
    private function parseImportDate($value)
    {
        if ($value === null || $value === '') {
            return null;
        }

        // Cell bertipe tanggal di Excel terbaca sebagai serial number
        if (is_numeric($value)) {
            try {
                return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float) $value)->format('Y-m-d');
            } catch (\Throwable $e) {
                return null;
            }
        }

        $value = trim((string) $value);

        // Urutan sesuai template (m/d/Y), lalu format umum lainnya
        foreach (['Y-m-d', 'm/d/Y', 'd-m-Y', 'Y/m/d'] as $format) {
            try {
                $date = Carbon::createFromFormat('!' . $format, $value);
                if ($date && $date->format($format) === $value) {
                    return $date->format('Y-m-d');
                }
            } catch (\Throwable $e) {
                // coba format berikutnya
            }
        }

        return null;
    }
}
