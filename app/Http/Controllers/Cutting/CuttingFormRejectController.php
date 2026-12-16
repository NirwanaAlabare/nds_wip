<?php

namespace App\Http\Controllers\Cutting;

use App\Http\Controllers\Controller;
use App\Models\Cutting\FormCutReject;
use App\Models\Cutting\FormCutRejectDetail;
use App\Models\Cutting\FormCutRejectBarcode;
use App\Models\Dc\DCIn;
use App\Models\Dc\SecondaryInhouseIn;
use App\Models\Dc\SecondaryInhouse;
use App\Models\Dc\SecondaryIn;
use App\Models\Dc\TrolleyStocker;
use App\Models\Dc\LoadingLine;
use App\Models\Part\PartDetail;
use App\Models\Stocker\Stocker;
use App\Models\Cutting\FormCutInputDetail;
use App\Models\Cutting\Piping;
use App\Models\Cutting\ScannedItem;
use App\Services\CuttingService;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\Cutting\ExportCuttingFormReject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\Facades\DataTables;
use Carbon\Carbon;
use DB;

class CuttingFormRejectController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $dateFrom = $request->dateFrom ? $request->dateFrom : date("Y-m-d");
            $dateTo = $request->dateTo ? $request->dateTo : date("Y-m-d");

            $formCutReject = FormCutReject::whereBetween("tanggal", [$dateFrom, $dateTo]);

            return DataTables::eloquent($formCutReject)->addColumn('sizes', function ($row) {
                $sizes = $row->formCutRejectDetails->filter(function ($item) {
                    return $item->qty > 0;
                });

                $sizeList = "";
                foreach ($sizes as $size) {
                    $sizeList .= $size->size . ($size->soDet && $size->soDet->dest && $size->soDet->dest != '-' ? " - " . $size->soDet->dest . " / " : " / ");
                }

                return $sizeList;
            })->addColumn('qty', function ($row) {
                $qty = $row->formCutRejectDetails ? $row->formCutRejectDetails->sum("qty") : "-";

                return $qty;
            })->addColumn('jml_barcode', function ($row) {
                $jml_barcode = $row->formCutRejectDetailsBarcode->count();
                return $jml_barcode;
            })->toJSON();
        }

        return view("cutting.cutting-form-reject.cutting-form-reject", ["page" => "dashboard-cutting", "subPageGroup" => "cutting-reject", "subPage" => "cutting-reject"]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $orders = DB::connection('mysql_sb')->table('act_costing')->select('id', 'kpno', 'close_order')->where('status', '!=', 'CANCEL')->where('cost_date', '>=', '2023-01-01')->where('type_ws', 'STD')->orderBy('cost_date', 'desc')->orderBy('kpno', 'asc')->groupBy('kpno')->get();

        return view("cutting.cutting-form-reject.create-cutting-form-reject", ["page" => "dashboard-cutting", "subPageGroup" => "cutting-reject", "subPage" => "cutting-reject", "orders" => $orders]);
    }

    public function generateCode()
    {
        $date = date('Y-m-d');
        $hari = substr($date, 8, 2);
        $bulan = substr($date, 5, 2);
        $now = Carbon::now();

        $lastForm = FormCutReject::select("no_form")->whereRaw("no_form LIKE 'GR" . $hari . "-" . $bulan . "%'")->orderBy("id", "desc")->first();
        $urutan =  $lastForm ? (str_replace("GR" . $hari . "-" . $bulan . "-", "", $lastForm->no_form) + 1) : 1;

        $noForm = "GR" . $hari . "-" . $bulan . "-" . $urutan;

        $form = FormCutReject::create([
            "no_form" => $noForm,
            "tanggal" => date("Y-m-d")
        ]);

        return $form;
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $validatedRequest = $request->validate([
            "id" => "required",
            "no_form" => "required",
            "tanggal" => "required",
            "act_costing_id" => "required",
            "act_costing_ws" => "required",
            "buyer_id" => "required",
            "buyer" => "required",
            "style" => "required",
            "color" => "required",
            "panel" => "required",
            "group" => "required",
        ]);

        if ($validatedRequest) {
            $storeFormCutReject = FormCutReject::updateOrCreate([
                "id" => $validatedRequest["id"],
                "no_form" => $validatedRequest["no_form"],
            ], [
                "tanggal" => $validatedRequest["tanggal"],
                "act_costing_id" => $validatedRequest["act_costing_id"],
                "act_costing_ws" => $validatedRequest["act_costing_ws"],
                "buyer_id" => $validatedRequest["buyer_id"],
                "buyer" => $validatedRequest["buyer"],
                "style" => $validatedRequest["style"],
                "color" => $validatedRequest["color"],
                "panel" => $validatedRequest["panel"],
                "group" => $validatedRequest["group"],
                "created_by" => Auth::user()->id,
                "created_by_username" => Auth::user()->username,
            ]);

            if ($storeFormCutReject) {
                $formCutRejectDetails = [];

                $soDet = DB::connection("mysql_sb")->table("so_det")->whereIn("id", $request["so_det_id"])->get();
                for ($i = 0; $i < count($request["so_det_id"]); $i++) {
                    $currentSoDet = $soDet->where("id", $request["so_det_id"][$i])->first();

                    array_push($formCutRejectDetails, [
                        "form_id" => $storeFormCutReject->id,
                        "so_det_id" => $request["so_det_id"][$i],
                        "size" => $currentSoDet->size,
                        "qty" => $request["qty"][$i],
                        "created_by" => Auth::user()->id,
                        "created_by_username" => Auth::user()->username
                    ]);
                }

                $upsertFormCutRejectDetail = FormCutRejectDetail::upsert($formCutRejectDetails, ['form_id', 'so_det_id']);

                if ($upsertFormCutRejectDetail) {
                    // Log form cut reject detail
                    activity()->
                    performedOn($storeFormCutReject)-> // Sets subject_type & subject_id
                    causedBy(Auth::user())->           // Sets causer_type & causer_id
                    withProperties([
                        'attributes' => $formCutRejectDetails,
                        'route' => request()->route()->getName(),
                        'action' => request()->route()->getActionMethod(),
                        'url' => request()->fullUrl(),
                    ])->
                    log('created_details');

                    return array(
                        "status" => 200,
                        "message" => "Form Ganti Reject Berhasil disimpan.",
                        "redirect" => route("cutting-reject")
                    );
                }

                return array(
                    "status" => 400,
                    "message" => "Terjadi Kesalahan."
                );
            }

            return array(
                "status" => 400,
                "message" => "Terjadi Kesalahan."
            );
        }

        return array(
            "status" => 400,
            "message" => "Terjadi Kesalahan."
        );
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Cutting\FormCutReject  $formCutReject
     * @return \Illuminate\Http\Response
     */
    public function show($id = 0)
    {
        if ($id) {
            $formCutReject = FormCutReject::with("formCutRejectDetails")->where("id", $id)->first();

            $partDetails = PartDetail::selectRaw("
                    part_detail.id,
                    master_part.nama_part,
                    master_part.bag,
                    COALESCE(master_secondary.tujuan, '-') tujuan,
                    COALESCE(master_secondary.proses, '-') proses
                ")->leftJoin("master_part", "master_part.id", "=", "part_detail.master_part_id")->leftJoin("part", "part.id", "part_detail.part_id")->leftJoin("master_secondary", "master_secondary.id", "=", "part_detail.master_secondary_id")->where("part.act_costing_id", $formCutReject->act_costing_id)->where("part.panel", $formCutReject->panel)->groupBy("master_part.id")->get();

            return view("cutting.cutting-form-reject.show-cutting-form-reject", ["page" => "dashboard-cutting", "subPageGroup" => "cutting-reject", "subPage" => "cutting-reject", "formCutReject" => $formCutReject, "partDetails" => $partDetails]);
        }
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Cutting\FormCutReject  $formCutReject
     * @return \Illuminate\Http\Response
     */
    public function edit(FormCutReject $formCutReject, $id = 0)
    {
        $form = FormCutReject::where("id", $id)->first();
        $wsList = DB::table('master_sb_ws')->select('tgl_kirim', 'id_act_cost', 'ws')->distinct()->orderBy('tgl_kirim', 'desc')->limit(1000)->get();

        return view("cutting.cutting-form-reject.edit-cutting-form-reject", ["page" => "dashboard-cutting", "subPageGroup" => "cutting-reject", "subPage" => "cutting-reject", "form" => $form, "wsList" => $wsList]);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Cutting\FormCutReject  $formCutReject
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, FormCutReject $formCutReject)
    {
        // Check Closing
        $dataCheckClosing = DB::table("form_cut_reject")->where("id", $request->id)->first();
        if (checkClosingDate($dataCheckClosing->tanggal)) {
            return array(
                "status" => 400,
                "message" => "Data tidak dapat disimpan karena periode sudah ditutup.",
                "additional" => "Closing"
            );
        }

        $validatedRequest = $request->validate([
            "id" => "required",
            "no_form" => "required",
            "tanggal" => "required",
            "act_costing_id" => "required",
            "act_costing_ws" => "required",
            "buyer_id" => "required",
            "buyer" => "required",
            "style" => "required",
            "color" => "required",
            "panel" => "required",
            "group" => "required",
        ]);

        $totalStocker = Stocker::where("form_reject_id", $validatedRequest["id"])->count();

        if ($totalStocker < 1) {
            if ($validatedRequest) {
                // DEPRECATED BACKUP

                // $updateFormCutReject = FormCutReject::where("id", $validatedRequest["id"])->update([
                //     "no_form" => $validatedRequest["no_form"],
                //     "tanggal" => $validatedRequest["tanggal"],
                //     "act_costing_id" => $validatedRequest["act_costing_id"],
                //     "act_costing_ws" => $validatedRequest["act_costing_ws"],
                //     "buyer_id" => $validatedRequest["buyer_id"],
                //     "buyer" => $validatedRequest["buyer"],
                //     "style" => $validatedRequest["style"],
                //     "color" => $validatedRequest["color"],
                //     "panel" => $validatedRequest["panel"],
                //     "group" => $validatedRequest["group"],
                //     "created_by" => Auth::user()->id,
                //     "created_by_username" => Auth::user()->username,
                // ]);

                // if ($updateFormCutReject) {
                //     $formCutRejectDetails = [];

                //     $soDet = DB::connection("mysql_sb")->table("so_det")->whereIn("id", $request["so_det_id"])->get();
                //     for ($i = 0; $i < count($request["so_det_id"]); $i++) {
                //         $currentSoDet = $soDet->where("id", $request["so_det_id"][$i])->first();

                //         array_push($formCutRejectDetails, [
                //             "form_id" => $validatedRequest["id"],
                //             "so_det_id" => $request["so_det_id"][$i],
                //             "size" => $currentSoDet->size,
                //             "qty" => $request["qty"][$i],
                //             "created_by" => Auth::user()->id,
                //             "created_by" => Auth::user()->username
                //         ]);
                //     }

                //     $upsertFormCutRejectDetail = FormCutRejectDetail::upsert($formCutRejectDetails, ['form_id', 'so_det_id'], ['qty']);

                //     if ($upsertFormCutRejectDetail) {
                //         return array(
                //             "status" => 200,
                //             "message" => "Form Ganti Reject Berhasil disimpan."
                //         );
                //     }

                //     return array(
                //         "status" => 400,
                //         "message" => "Terjadi Kesalahan."
                //     );
                // }

                $currentForm = FormCutReject::find($validatedRequest["id"]);
                if (!$currentForm) {
                    return ["status" => 400, "message" => "Form tidak ditemukan."];
                }

                $wsChanged = $currentForm->act_costing_ws != $validatedRequest["act_costing_ws"];
                $colorChanged = $currentForm->color != $validatedRequest["color"];

                $updateFormCutReject = $currentForm->update([
                    "no_form" => $validatedRequest["no_form"],
                    "tanggal" => $validatedRequest["tanggal"],
                    "act_costing_id" => $validatedRequest["act_costing_id"],
                    "act_costing_ws" => $validatedRequest["act_costing_ws"],
                    "buyer_id" => $validatedRequest["buyer_id"],
                    "buyer" => $validatedRequest["buyer"],
                    "style" => $validatedRequest["style"],
                    "color" => $validatedRequest["color"],
                    "panel" => $validatedRequest["panel"],
                    "group" => $validatedRequest["group"],
                    "created_by" => Auth::user()->id,
                    "created_by_username" => Auth::user()->username,
                ]);

                if ($updateFormCutReject) {

                    // =====================================================
                    // JIKA WS / COLOR BERUBAH
                    // =====================================================
                    if ($wsChanged || $colorChanged) {
                        // ambil detail lama
                        $oldDetails = FormCutRejectDetail::where("form_id", $validatedRequest["id"])->get();

                        // hapus detail lama
                        FormCutRejectDetail::where(
                            "form_id",
                            $validatedRequest["id"]
                        )->delete();

                        // Delete detail logging
                        activity()
                            ->performedOn($currentForm)
                            ->causedBy(Auth::user())
                            ->withProperties([
                                'old' => $oldDetails->toArray(),
                                'reason' => 'WS or Color changed',
                                'route' => request()->route()->getName(),
                                'action' => request()->route()->getActionMethod(),
                                'url' => request()->fullUrl(),
                            ])
                            ->log('deleted_details');

                        $newDetails = [];

                        $soDet = DB::connection("mysql_sb")
                            ->table("so_det")
                            ->whereIn("id", $request["new_so_det_id"])
                            ->get();

                        for ($i = 0; $i < count($request["new_so_det_id"]); $i++) {

                            $currentSoDet = $soDet
                                ->where("id", $request["new_so_det_id"][$i])
                                ->first();

                            $newDetails[] = [
                                "form_id" => $validatedRequest["id"],
                                "so_det_id" => $request["new_so_det_id"][$i],
                                "size" => $currentSoDet->size,
                                "qty" => $request["new_qty"][$i],
                                "created_by" => Auth::user()->id,
                                "created_by_username" => Auth::user()->username,
                                "created_at" => now(),
                                "updated_at" => now(),
                            ];
                        }

                        // Insert detail logging
                        if (count($newDetails) > 0) {
                            FormCutRejectDetail::insert($newDetails);

                            activity()
                                ->performedOn($currentForm)
                                ->causedBy(Auth::user())
                                ->withProperties([
                                    'attributes' => $newDetails,
                                    'route' => request()->route()->getName(),
                                    'action' => request()->route()->getActionMethod(),
                                    'url' => request()->fullUrl(),
                                ])
                                ->log('inserted_new_details');
                        }
                    }

                    // =====================================================
                    // JIKA WS / COLOR TIDAK BERUBAH
                    // =====================================================
                    else {

                        $formCutRejectDetails = [];

                        $soDet = DB::connection("mysql_sb")
                            ->table("so_det")
                            ->whereIn("id", $request["so_det_id"])
                            ->get();

                        for ($i = 0; $i < count($request["so_det_id"]); $i++) {

                            $currentSoDet = $soDet
                                ->where("id", $request["so_det_id"][$i])
                                ->first();

                            $formCutRejectDetails[] = [
                                "form_id" => $validatedRequest["id"],
                                "so_det_id" => $request["so_det_id"][$i],
                                "size" => $currentSoDet->size,
                                "qty" => $request["qty"][$i],
                                "created_by" => Auth::user()->id,
                                "created_by_username" => Auth::user()->username,
                            ];
                        }

                        if (count($formCutRejectDetails) > 0) {
                            FormCutRejectDetail::upsert(
                                $formCutRejectDetails,
                                ['form_id', 'so_det_id'],
                                ['qty']
                            );

                            // Upsert detail logging
                            activity()
                                ->performedOn($currentForm)
                                ->causedBy(Auth::user())
                                ->withProperties([
                                    'attributes' => $formCutRejectDetails,
                                    'route' => request()->route()->getName(),
                                    'action' => request()->route()->getActionMethod(),
                                    'url' => request()->fullUrl(),
                                ])
                                ->log('updated_details');
                        }
                    }

                    return [
                        "status" => 200,
                        "message" => "Form Ganti Reject Berhasil disimpan."
                    ];
                }

                return array(
                    "status" => 400,
                    "message" => "Terjadi Kesalahan."
                );
            }
        } else {
            return array(
                "status" => 400,
                "message" => "Form sudah memiliki Stocker."
            );
        }

        return array(
            "status" => 400,
            "message" => "Terjadi Kesalahan."
        );
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Cutting\FormCutReject  $formCutReject
     * @return \Illuminate\Http\Response
     */
    public function destroy(FormCutReject $formCutReject, $id, CuttingService $cuttingService)
    {
        // Check Closing
        $dataCheckClosing = DB::table("form_cut_reject")->where("id", $id)->first();
        if (checkClosingDate($dataCheckClosing->tanggal)) {
            return array(
                "status" => 400,
                "message" => "Data tidak dapat disimpan karena periode sudah ditutup.",
                "additional" => "Closing"
            );
        }

        $stocker = Stocker::selectRaw("
                stocker_input.id,
                stocker_input.form_reject_id,
                form_cut_reject.tanggal,
                stocker_input.id_qr_stocker,
                form_cut_reject.no_form,
                COALESCE(master_sb_ws.ws, stocker_input.act_costing_ws, form_cut_reject.act_costing_ws) act_costing_ws,
                COALESCE(master_sb_ws.styleno, form_cut_reject.style) style,
                COALESCE(master_sb_ws.color, stocker_input.color, form_cut_reject.color) color,
                COALESCE(master_sb_ws.id_so_det, stocker_input.so_det_id) so_det_id,
                COALESCE(master_sb_ws.size, stocker_input.size) size,
                COALESCE(stocker_input.panel, form_cut_reject.panel) panel,
                COALESCE(stocker_input.shade, form_cut_reject.group) group_reject,
                master_part.nama_part part,
                stocker_input.qty_ply qty,
                stocker_input.notes
            ")->leftJoin("master_sb_ws", "master_sb_ws.id_so_det", "=", "stocker_input.so_det_id")->leftJoin("part_detail", "part_detail.id", "=", "stocker_input.part_detail_id")->leftJoin("master_part", "master_part.id", "=", "part_detail.master_part_id")->leftJoin("form_cut_reject", "form_cut_reject.id", "=", "stocker_input.form_reject_id")->where("form_cut_reject.id", $id)->first();

        if (!$stocker || (Auth::user()->roles->whereIn("nama_role", ["superadmin"])->count() > 0)) {

            $rejectRolls = [];

            DB::transaction(function () use ($id, &$rejectRolls) {
                // 1. Ambil parent model terlebih dahulu agar bisa memicu event 'deleted' otomatis
                $formCutReject = FormCutReject::find($id);

                if (! $formCutReject) {
                    throw new \Exception('Form Cut Reject not found.');
                }

                // 2. Ambil semua data child SEBELUM dihapus untuk keperluan log & kalkulasi roll
                $oldDetails = FormCutRejectDetail::where('form_id', $id)->get();

                $formCutRejectRolls = FormCutRejectBarcode::where('form_id', $id)
                    ->orderBy('created_at', 'asc')
                    ->get();

                foreach ($formCutRejectRolls as $roll) {
                    if ($roll->barcode && !array_key_exists($roll->barcode, $rejectRolls)) {
                        $rejectRolls[$roll->barcode] = $roll->qty_roll;
                    }
                }

                $stockers = Stocker::where('form_reject_id', $id)->get();

                // 3. Hapus semua child records (bulk delete)
                FormCutRejectDetail::where('form_id', $id)->delete();
                FormCutRejectBarcode::where('form_id', $id)->delete();

                $deletedRelatedCounts = [];

                if ($stockers->isNotEmpty()) {
                    $stockerIds = $stockers->pluck('id');
                    $stockerIdQrs = $stockers->pluck('id_qr_stocker')->filter(); // filter() mencegah null masuk ke whereIn

                    $deletedRelatedCounts = [
                        'loading_lines' => LoadingLine::whereIn('stocker_id', $stockerIds)->delete(),
                        'trolley_stockers' => TrolleyStocker::whereIn('stocker_id', $stockerIds)->delete(),
                        'dc_ins' => DCIn::whereIn('id_qr_stocker', $stockerIdQrs)->delete(),
                        'secondary_inhouse_ins' => SecondaryInhouseIn::whereIn('id_qr_stocker', $stockerIdQrs)->delete(),
                        'secondary_inhouses' => SecondaryInhouse::whereIn('id_qr_stocker', $stockerIdQrs)->delete(),
                        'secondary_ins' => SecondaryIn::whereIn('id_qr_stocker', $stockerIdQrs)->delete(),
                    ];

                    Stocker::where('form_reject_id', $id)->delete();
                }

                // 4. Catat semua child yang terhapus ke activity_log
                activity()
                    ->performedOn($formCutReject)
                    ->causedBy(Auth::user())
                    ->withProperties([
                        'old' => [
                            'details' => $oldDetails->toArray(),
                            'barcodes' => $formCutRejectRolls->toArray(),
                            'stockers' => $stockers->toArray(),
                            'related_deleted_counts' => $deletedRelatedCounts,
                        ],
                        'route' => request()->route()->getName(),
                        'action' => request()->route()->getActionMethod(),
                        'url' => request()->fullUrl(),
                    ])
                    ->log('deleted_relations');

                // 5. Terakhir, hapus parent model (memicu log 'deleted' otomatis untuk FormCutReject)
                $formCutReject->delete();
            });

            // Rantai qty roll yang dipakai di form reject ini
            foreach ($rejectRolls as $barcode => $qtyRoll) {
                if ($cuttingService->isRollUsed($barcode)) {
                    // masih ada pemakaian lain: hitung ulang rantai qty + scanned_item
                    $cuttingService->fixChainedQty($barcode, null);
                } else {
                    // tidak ada pemakaian lain: kembalikan qty roll seperti sebelum dipakai
                    // Lewat model (bukan mass update) supaya perubahan qty tercatat di activity_log
                    $scannedItem = ScannedItem::where('id_roll', $barcode)->first();
                    if ($scannedItem) {
                        $scannedItem->update([
                            'qty' => $qtyRoll,
                        ]);
                    }
                }
            }

            return array(
                "status" => 200,
                "message" => "Form Reject berhasil dihapus.",
                "table" => "cutting-reject-table"
            );
        } else {
            return array(
                "status" => 400,
                "message" => "Form sudah memiliki stocker.",
                "table" => "cutting-reject-table"
            );
        }
    }

    public function stock(Request $request)
    {
        if ($request->ajax()) {
            $dateFrom = $request->dateFrom ? $request->dateFrom : date("Y-m-d");
            $dateTo = $request->dateTo ? $request->dateTo : date("Y-m-d");

            $stocker = Stocker::selectRaw("
                    stocker_input.id,
                    stocker_input.form_reject_id,
                    form_cut_reject.tanggal,
                    stocker_input.id_qr_stocker,
                    form_cut_reject.no_form,
                    COALESCE(master_sb_ws.ws, stocker_input.act_costing_ws, form_cut_reject.act_costing_ws) act_costing_ws,
                    COALESCE(master_sb_ws.styleno, form_cut_reject.style) style,
                    COALESCE(master_sb_ws.color, stocker_input.color, form_cut_reject.color) color,
                    COALESCE(master_sb_ws.id_so_det, stocker_input.so_det_id) so_det_id,
                    COALESCE(master_sb_ws.size, stocker_input.size) size,
                    COALESCE(stocker_input.panel, form_cut_reject.panel) panel,
                    COALESCE(stocker_input.shade, form_cut_reject.group) group_reject,
                    master_part.nama_part part,
                    stocker_input.qty_ply qty,
                    stocker_input.notes
                ")->leftJoin("master_sb_ws", "master_sb_ws.id_so_det", "=", "stocker_input.so_det_id")->leftJoin("part_detail", "part_detail.id", "=", "stocker_input.part_detail_id")->leftJoin("master_part", "master_part.id", "=", "part_detail.master_part_id")->leftJoin("form_cut_reject", "form_cut_reject.id", "=", "stocker_input.form_reject_id")->whereBetween("form_cut_reject.tanggal", [$dateFrom, $dateTo])->whereNotNull("stocker_input.form_reject_id")->get();

            return DataTables::of($stocker)->toJSON();
        }

        return view("cutting.cutting-form-reject.stock-cutting-reject", ["page" => "dashboard-cutting", "subPageGroup" => "cutting-reject", "subPage" => "cutting-reject"]);
    }

    public function getSizeList(Request $request)
    {
        $sizeQuery = DB::table("master_sb_ws")->selectRaw("
                master_sb_ws.id_so_det so_det_id,
                master_sb_ws.ws no_ws,
                master_sb_ws.color,
                master_sb_ws.size,
                master_sb_ws.dest,
                (CASE WHEN master_sb_ws.dest IS NOT NULL AND master_sb_ws.dest != '-' THEN CONCAT(master_sb_ws.size, ' - ', master_sb_ws.dest) ELSE master_sb_ws.size END) size_dest,
                master_sb_ws.qty order_qty,
                COALESCE(form_cut_reject_detail.qty, 0) qty
            ")->where("master_sb_ws.id_act_cost", $request->act_costing_id)->where("master_sb_ws.color", $request->color)->leftJoin('form_cut_reject_detail', 'form_cut_reject_detail.so_det_id', '=', 'master_sb_ws.id_so_det')->leftJoin('form_cut_reject', 'form_cut_reject.id', '=', 'form_cut_reject_detail.form_id')->leftJoin("master_size_new", "master_size_new.size", "=", "master_sb_ws.size");

        if ($request->ws_change != 1) {
            $totalFormDetail = FormCutRejectDetail::where("form_id", $request->id)->count();
            if ($totalFormDetail > 0) {
                $sizeQuery->where("form_cut_reject_detail.form_id", $request->id);
            }
        } else {
            $soDetIds = DB::table('master_sb_ws')
                ->where('id_act_cost', $request->act_costing_id)
                ->where('color', $request->color)
                ->pluck('id_so_det');

            $sizeQuery->whereIn('form_cut_reject_detail.so_det_id', $soDetIds);
        }

        $sizes = $sizeQuery->groupBy("id_so_det")->orderBy("master_size_new.urutan")->get();

        return json_encode([
            "draw" => intval($request->input('draw')),
            "recordsTotal" => intval(count($sizes)),
            "recordsFiltered" => intval(count($sizes)),
            "data" => $sizes
        ]);
    }

    public function exportExcel(Request $request)
    {
        return Excel::download(new ExportCuttingFormReject($request->dateFrom, $request->dateTo), 'Report Cutting.xlsx');
    }

    public function save_fabric_form_reject(Request $request, CuttingService $cuttingService)
    {
        $validated = $request->validate([
            'id' => 'required',
            'barcode' => 'required',
            'qty_pakai' => 'required|numeric|min:0',
            'qty_reject' => 'required|numeric|min:0',
            'qty_sisa' => 'required|numeric|min:0',
        ], [
            'barcode.required' => 'Barcode roll belum diisi.',
            'required' => 'Harap isi :attribute.',
            'numeric' => ':attribute harus berupa angka.',
            'min' => ':attribute tidak boleh negatif.',
        ]);

        $user = Auth::user()->name;
        $timestamp = Carbon::now();
        $today = date('Y-m-d');

        $id = $validated['id'];
        $barcode = trim($validated['barcode']);
        $qty_pakai = round(floatval($validated['qty_pakai']), 2);
        $qty_reject = round(floatval($validated['qty_reject']), 2);
        $qty_sisa = round(floatval($validated['qty_sisa']), 2);

        // Check Closing
        $formCutReject = DB::table("form_cut_reject")->where("id", $id)->first();
        if (!$formCutReject) {
            return response()->json([
                'status' => 'error',
                'message' => 'Form reject tidak ditemukan.'
            ], 400);
        }
        // Closing: tanggal form reject maupun tanggal input barcode (hari ini)
        if (checkClosingDate($formCutReject->tanggal) || checkClosingDate($today)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data tidak dapat disimpan karena periode sudah ditutup.'
            ], 400);
        }

        // Roll harus terdaftar di sistem & masih ada qty (qty roll diambil dari server, bukan dari input)
        $scannedItem = ScannedItem::where("id_roll", $barcode)->first();
        if (!$scannedItem) {
            return response()->json([
                'status' => 'error',
                'message' => 'Roll '.$barcode.' tidak terdaftar di sistem. Scan ulang barcode.'
            ], 400);
        }

        // Qty konversi (sama seperti form cutting): roll YARD/YRD dihitung & disimpan dalam METER
        $unit = strtoupper(trim($scannedItem->unit ?? ''));
        $isYard = in_array($unit, ['YARD', 'YRD']);

        $qty_roll = $isYard ? round(floatval($scannedItem->qty) * 0.9144, 2) : round(floatval($scannedItem->qty), 2);
        $unit_konversi = $isYard ? 'METER' : $scannedItem->unit;
        if ($qty_roll <= 0) {
            return response()->json([
                'status' => 'error',
                'message' => 'Qty roll '.$barcode.' sudah habis.'
            ], 400);
        }

        if ($qty_sisa > $qty_roll) {
            return response()->json([
                'status' => 'error',
                'message' => 'Sisa kain ('.$qty_sisa.') tidak bisa lebih besar dari qty roll ('.$qty_roll.').'
            ], 400);
        }

        if ($qty_pakai + $qty_reject <= 0) {
            return response()->json([
                'status' => 'error',
                'message' => 'Qty pakai / qty reject belum diisi.'
            ], 400);
        }

        DB::beginTransaction();
        try {
            FormCutRejectBarcode::create([
                'form_id'               => $id,
                'tgl_trans'             => $today,
                'barcode'               => $barcode,
                'qty_roll'              => $qty_roll,
                'unit'                  => $unit_konversi,
                'qty_pakai'             => $qty_pakai,
                'qty_reject'            => $qty_reject,
                'sisa_kain'             => $qty_sisa,
                'qty_total'             => round($qty_pakai + $qty_reject, 2),
                'created_by'            => $user,
                'created_at'            => $timestamp,
                'updated_at'            => $timestamp,
            ]);

            // Update scanned item qty (dalam satuan konversi)
            $scannedItem->qty = $qty_sisa;
            if ($isYard) {
                $scannedItem->qty_in = round(floatval($scannedItem->qty_in) * 0.9144, 2);
                $scannedItem->qty_stok = round(floatval($scannedItem->qty_stok) * 0.9144, 2);
                $scannedItem->unit = 'METER';
            }
            $scannedItem->save();

            // Rantai qty roll (lintas form / piping / GR panel / form reject) + scanned_item
            $cuttingService->fixChainedQty($barcode, null);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'status' => 'error',
                'message' => 'Gagal menyimpan data. '.$e->getMessage()
            ], 400);
        }

        // Return detailed response
        return response()->json([
            'status' => 'success',
            'message' => 'Form berhasil disimpan.'
        ]);
    }

    public function show_fabric_form_reject(Request $request)
    {
        $id = $request->id;

        $data_input = DB::select("
            SELECT
            a.id,
            barcode,
            lot,
            roll_buyer,
            b.id_item,
            b.detail_item,
            COALESCE(a.unit, b.unit) as unit,
            qty_in,
            a.qty_roll,
            a.qty_pakai,
            a.qty_reject,
            a.sisa_kain,
            round(a.qty_pakai + a.qty_reject + a.sisa_kain - a.qty_roll,2) as short_roll
            from form_cut_reject_barcode a
            left join scanned_item b on a.barcode = b.id_roll
            where a.form_id = '$id'
            order by a.created_at asc, a.id asc
        ");

        return DataTables::of($data_input)->toJson();
    }

    /**
     * Ambil baris barcode form reject + cek closing periode form.
     * Mengembalikan [row, null] atau [null, response error].
     */
    private function getEditableRejectBarcode($barcodeId)
    {
        $row = DB::table('form_cut_reject_barcode')->where('id', $barcodeId)->first();
        if (!$row) {
            return [null, response()->json([
                'status' => 'error',
                'message' => 'Data barcode tidak ditemukan.'
            ], 400)];
        }

        // Closing: tanggal form reject maupun tanggal input barcode-nya
        // (fixChainedQty juga memakai created_at baris barcode untuk cek closing)
        $formCutReject = DB::table('form_cut_reject')->where('id', $row->form_id)->first();
        $rowDate = ($row->created_at && $row->created_at != '0') ? $row->created_at : $row->tgl_trans;
        if (($formCutReject && checkClosingDate($formCutReject->tanggal)) || checkClosingDate($rowDate)) {
            return [null, response()->json([
                'status' => 'error',
                'message' => 'Data tidak dapat diubah karena periode sudah ditutup.'
            ], 400)];
        }

        return [$row, null];
    }

    /**
     * Edit qty pakai / reject / sisa kain satu barcode form reject.
     */
    public function update_fabric_form_reject(Request $request, CuttingService $cuttingService)
    {
        $validated = $request->validate([
            'barcode_id' => 'required',
            'qty_pakai' => 'required|numeric|min:0',
            'qty_reject' => 'required|numeric|min:0',
            'qty_sisa' => 'required|numeric|min:0',
        ], [
            'required' => 'Harap isi :attribute.',
            'numeric' => ':attribute harus berupa angka.',
            'min' => ':attribute tidak boleh negatif.',
        ]);

        [$row, $error] = $this->getEditableRejectBarcode($validated['barcode_id']);
        if ($error) {
            return $error;
        }

        $qtyPakai = round(floatval($validated['qty_pakai']), 2);
        $qtyReject = round(floatval($validated['qty_reject']), 2);
        $qtySisa = round(floatval($validated['qty_sisa']), 2);

        if ($qtyPakai + $qtyReject <= 0) {
            return response()->json([
                'status' => 'error',
                'message' => 'Qty pakai / qty reject belum diisi.'
            ], 400);
        }

        if ($qtySisa > round(floatval($row->qty_roll), 2)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Sisa kain tidak bisa lebih besar dari qty roll ('.$row->qty_roll.').'
            ], 400);
        }

        DB::beginTransaction();
        try {
            $barcodeRow = FormCutRejectBarcode::find($row->id);

            if ($barcodeRow) {
                $barcodeRow->update([
                    'qty_pakai'  => $qtyPakai,
                    'qty_reject' => $qtyReject,
                    'sisa_kain'  => $qtySisa,
                    'qty_total'  => round($qtyPakai + $qtyReject, 2),
                    'updated_at' => Carbon::now(),
                ]);
            }

            // Rantai qty roll (pemakaian setelahnya) + scanned_item
            $cuttingService->fixChainedQty($row->barcode, null);

            // qty roll bisa berubah setelah rantai dihitung ulang: sisa kain tetap tidak boleh melebihi qty roll
            $after = DB::table('form_cut_reject_barcode')->where('id', $row->id)->first();
            if ($after && round(floatval($after->sisa_kain), 2) > round(floatval($after->qty_roll), 2)) {
                DB::rollBack();

                return response()->json([
                    'status' => 'error',
                    'message' => 'Sisa kain ('.$after->sisa_kain.') tidak bisa lebih besar dari qty roll ('.$after->qty_roll.'). Coba Fetch Ulang dulu untuk melihat qty roll terbaru.'
                ], 400);
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'status' => 'error',
                'message' => 'Gagal mengubah data. '.$e->getMessage()
            ], 400);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Barcode '.$row->barcode.' berhasil diubah.'
        ]);
    }

    /**
     * Fetch ulang qty roll satu barcode form reject dari rantai pemakaian roll.
     */
    public function refetch_fabric_form_reject(Request $request, CuttingService $cuttingService)
    {
        [$row, $error] = $this->getEditableRejectBarcode($request->barcode_id);
        if ($error) {
            return $error;
        }

        DB::beginTransaction();
        try {
            $cuttingService->fixChainedQty($row->barcode, null);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'status' => 'error',
                'message' => 'Gagal fetch ulang. '.$e->getMessage()
            ], 400);
        }

        $after = DB::table('form_cut_reject_barcode')->where('id', $row->id)->first();

        return response()->json([
            'status' => 'success',
            'message' => 'Barcode '.$row->barcode.' berhasil di-fetch ulang.'.
                ($after && round($after->qty_roll, 2) != round($row->qty_roll, 2) ? ' Qty roll '.$row->qty_roll.' &rarr; '.$after->qty_roll.'.' : ' Qty roll tidak berubah.'),
        ]);
    }

    /**
     * Hapus satu barcode form reject, lalu kembalikan / hitung ulang qty roll.
     */
    public function destroy_fabric_form_reject(Request $request, CuttingService $cuttingService)
    {
        [$row, $error] = $this->getEditableRejectBarcode($request->barcode_id);
        if ($error) {
            return $error;
        }

        DB::beginTransaction();
        try {
            $currentForm = FormCutRejectBarcode::find($row->id);
            $currentForm->delete();

            if ($cuttingService->isRollUsed($row->barcode)) {
                // masih ada pemakaian lain: hitung ulang rantai qty + scanned_item
                $cuttingService->fixChainedQty($row->barcode, null);
            } else {
                // tidak ada pemakaian lain: kembalikan qty roll seperti sebelum dipakai
                // Lewat model (bukan mass update) supaya perubahan qty tercatat di activity_log
                $scannedItem = ScannedItem::where('id_roll', $row->barcode)->first();
                if ($scannedItem) {
                    $scannedItem->update([
                        'qty' => $row->qty_roll,
                    ]);
                }
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'status' => 'error',
                'message' => 'Gagal menghapus data. '.$e->getMessage()
            ], 400);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Barcode '.$row->barcode.' berhasil dihapus.'
        ]);
    }

    public function getDataWs(Request $request)
    {
        $data = DB::table('master_sb_ws')
            ->select(
                'id_act_cost',
                'ws',
                'buyer',
                'styleno',
                'color'
            )
            ->where('ws', $request->ws)
            ->distinct()
            ->get();

        return response()->json([
            'status' => 200,
            'data' => $data
        ]);
    }
}
