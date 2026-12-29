<?php

namespace App\Http\Controllers\DC;

use App\Http\Controllers\Controller;
use App\Models\Stocker\Stocker;
use App\Models\Dc\DCIn;
use App\Models\Dc\SecondaryInhouse;
use App\Models\Dc\SecondaryIn;
use App\Models\Dc\LoadingLine;
use App\Models\Dc\LoadingLinePlan;
use App\Models\Dc\Trolley;
use App\Models\Dc\TrolleyStocker;
use App\Models\Stocker\YearSequence;
use App\Models\SignalBit\UserLine;
use App\Services\DcService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\Facades\DataTables;
use DB;

class DcToolsController extends Controller
{
    // Penanda log restore Logs DC di activity_log_history (diisi otomatis oleh logHistory dari route restore-logs-dc)
    const RESTORE_LOG_SUBJECT = 'DcTools';
    const RESTORE_LOG_ACTIVITY = 'restoreLogsDc';

    // subject_type log yang ditampilkan di Logs DC (diisi otomatis oleh logHistory dari nama controller)
    const LOGS_DC_SUBJECTS = ['DCIn', 'SecondaryInhouseIn', 'SecondaryInhouseOut', 'SecondaryIn', 'TrolleyStocker', 'LoadingOut'];

    // Model yang ditampilkan di Activity Log DC (tabel activity_log, dicatat otomatis oleh trait LogsActivity)
    const ACTIVITY_LOG_MODELS = [
        'dc_in'             => DCIn::class,
        'secondary_inhouse' => SecondaryInhouse::class,
        'secondary_in'      => SecondaryIn::class,
        'trolley_stocker'   => TrolleyStocker::class,
        'loading_line'      => LoadingLine::class,
    ];

    public function index() {
        return view('dc.tools.tools', [
            "page" => "dashboard-dc"
        ]);
    }

    public function emptyOrderLoading(Request $request) {
        $year = $request->input('year');
        $month = $request->input('month');
        $date = $request->input('date');

        $emptyOrder = LoadingLine::selectRaw("GROUP_CONCAT(loading_line.id) as loading_line_ids, loading_line.tanggal_loading, loading_line.line_id, master_sb_ws.buyer, master_sb_ws.id_act_cost as act_costing_id, stocker_input.act_costing_ws, master_sb_ws.styleno as style, stocker_input.color, MIN(loading_line_plan.id) as loading_plan_id")->
            leftJoin("stocker_input", "stocker_input.id", "=", "loading_line.stocker_id")->
            leftJoin("loading_line_plan", "loading_line_plan.id", "=", "loading_line.loading_plan_id")->
            leftJoin("master_sb_ws", "master_sb_ws.id_so_det", "=", "stocker_input.so_det_id")->
            whereRaw("(loading_line_plan.act_costing_id IS NULL OR loading_line_plan.act_costing_id = '')")->
            groupBy("stocker_input.act_costing_ws", "stocker_input.color", "loading_line.line_id", "loading_line.tanggal_loading")->
            get();

        if ($emptyOrder->count() < 1) {
            return array(
                'status' => 200,
                'message' => 'Tidak ada data yang perlu diubah',
            );
        }

        $success = [];
        $fails = [];
        foreach ($emptyOrder as $eo) {
            $loadingLinePlan = LoadingLinePlan::where("act_costing_id", $eo->act_costing_id)->where("color", $eo->color)->where("line_id", $eo->line_id)->where("tanggal", $eo->tanggal_loading)->first();

            if ($loadingLinePlan) {
                if (strlen($eo->loading_line_ids) > 0) {
                    $updateLoadingLine = LoadingLine::whereRaw("id in (".$eo->loading_line_ids.")")->update([
                        "loading_plan_id" => $loadingLinePlan->id
                    ]);

                    if ($updateLoadingLine) {
                        array_push($success, $eo->loading_line_ids);
                    } else {
                        array_push($fails, $eo->loading_line_ids);
                    }
                }
            } else if ($eo->loading_plan_id) {
                $updateLoadingLinePlan = LoadingLinePlan::where("id", $eo->loading_plan_id)->update([
                    "buyer" => $eo->buyer,
                    "act_costing_id" => $eo->act_costing_id,
                    "act_costing_ws" => $eo->act_costing_ws,
                    "style" => $eo->style,
                    "color" => $eo->color
                ]);

                if (strlen($eo->loading_line_ids) > 0) {
                    $updateLoadingLine = LoadingLine::whereRaw("id in (".$eo->loading_line_ids.")")->update([
                        "loading_plan_id" => $eo->loading_plan_id
                    ]);

                    if ($updateLoadingLinePlan && $updateLoadingLine) {
                        array_push($success, $eo->loading_line_ids);
                    } else {
                        array_push($fails, $eo->loading_line_ids);
                    }
                }
            } else {
                $currentLoadingLinePlan = LoadingLinePlan::where("act_costing_id", $eo->act_costing_id)->
                    where("act_costing_ws", $eo->act_costing_ws)->
                    where("style", $eo->style)->
                    where("color", $eo->color)->
                    where("tanggal", $eo->tanggal_loading)->
                    first();

                if ($currentLoadingLinePlan) {
                    $updateLoadingLine = LoadingLine::whereRaw("id in (".$eo->loading_line_ids.")")->update([
                        "loading_plan_id" => $currentLoadingLinePlan->id
                    ]);

                    if ($updateLoadingLine) {
                        array_push($success, $eo->loading_line_ids);
                    } else {
                        array_push($fails, $eo->loading_line_ids);
                    }
                } else {
                    $lastLoadingPlan = LoadingLinePlan::selectRaw("MAX(kode) latest_kode")->first();
                    $lastLoadingPlanNumber = intval(substr($lastLoadingPlan->latest_kode, -5)) + 1;
                    $kodeLoadingPlan = 'LLP'.sprintf('%05s', $lastLoadingPlanNumber);

                    $loadingLinePlan = LoadingLinePlan::create([
                        "kode" => $kodeLoadingPlan,
                        "tanggal" => $eo->tanggal_loading,
                        "line_id" => $eo->line_id,
                        "buyer" => $eo->buyer,
                        "act_costing_id" => $eo->act_costing_id,
                        "act_costing_ws" => $eo->act_costing_ws,
                        "style" => $eo->style,
                        "color" => $eo->color,
                    ]);

                    if ($loadingLinePlan) {
                        $updateLoadingLine = LoadingLine::whereRaw("id in (".$eo->loading_line_ids.")")->update([
                            "loading_plan_id" => $loadingLinePlan->id
                        ]);

                        if ($updateLoadingLine) {
                            array_push($success, $eo->loading_line_ids);
                        } else {
                            array_push($fails, $eo->loading_line_ids);
                        }
                    }
                }
            }
        }

        return array(
            'status' => 200,
            'message' => 'Berhasil mengubah '.count($success).' data <br> Gagal mengubah '.count($fails).' data',
        );
    }

    public function redundantLoadingPlan(Request $request) {
        $year = $request->input('year');
        $month = $request->input('month');
        $date = $request->input('date');

        $redundantPlan = collect(DB::select("select MAX(id) as id, act_costing_id, act_costing_ws, color, line_id, tanggal from loading_line_plan group by act_costing_id, color, line_id, tanggal having count(id) > 1"));

        if ($redundantPlan->count() < 1) {
            return array(
                'status' => 200,
                'message' => 'Tidak ada data yang perlu diubah',
            );
        }

        $success = [];
        $fails = [];
        foreach ($redundantPlan as $rp) {
            // Similar Loading Plan
            $loadingLinePlan = LoadingLinePlan::where("id", "!=", $rp->id)->where("act_costing_id", $rp->act_costing_id)->where("color", $rp->color)->where("line_id", $rp->line_id)->where("tanggal", $rp->tanggal)->get();

            foreach ($loadingLinePlan as $lp) {
                // Update Similar Loading Plan to current ID
                LoadingLine::where("loading_plan_id",  $lp->id)->update([
                    "loading_plan_id" => $rp->id
                ]);

                // Delete Loading Plan
                LoadingLinePlan::where("id", $lp->id)->delete();

                array_push($success, $lp);
            }
        }

        return array(
            'status' => 200,
            'message' => 'Berhasil mengubah '.count($success).' data <br> Gagal mengubah '.count($fails).' data',
        );
    }

    public function runRekapDc(Request $request, DcService $dcService) {
        $request->validate([
            'date_from' => 'required|date',
            'date_to' => 'required|date|after_or_equal:date_from|before:today',
        ], [
            'date_from.required' => 'Tanggal awal harus diisi.',
            'date_to.required' => 'Tanggal akhir harus diisi.',
            'date_to.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
            'date_to.before' => 'Tanggal akhir harus sebelum hari ini.',
        ]);

        set_time_limit(0);

        $result = $dcService->runRekap($request->date_to, $request->date_from);

        return array(
            'status' => $result['status'],
            'message' => $result['message'],
        );
    }

    public function modifyDcQty(Request $request) {
        $lines = UserLine::where('Groupp', 'SEWING')->whereRaw('(Locked != 1 || Locked is NULL)')->orderBy('line_id', 'asc')->get();

        return view("dc.tools.modify-dc-qty", ['page' => 'dashboard-dc', "lines" => $lines]);
    }

    public function getDcQty(Request $request) {
        if ($request->id_qr_stocker) {
            $stocker = DB::select("
                select
                    stocker_input.id,
                    stocker_input.id_qr_stocker,
                    master_sb_ws.ws,
                    master_sb_ws.styleno,
                    master_sb_ws.color,
                    master_sb_ws.size,
                    dc_in_input.tgl_trans dc_tanggal,
                    dc_in_input.qty_awal dc_qty_awal,
                    dc_in_input.qty_reject dc_qty_reject,
                    dc_in_input.qty_replace dc_qty_replace,
                    secondary_inhouse_input.tgl_trans inhouse_tanggal,
                    secondary_inhouse_input.qty_awal inhouse_qty_awal,
                    secondary_inhouse_input.qty_reject inhouse_qty_reject,
                    secondary_inhouse_input.qty_replace inhouse_qty_replace,
                    secondary_inhouse_input.qty_in inhouse_qty_in,
                    secondary_in_input.tgl_trans in_tanggal,
                    secondary_in_input.qty_awal in_qty_awal,
                    secondary_in_input.qty_reject in_qty_reject,
                    secondary_in_input.qty_replace in_qty_replace,
                    secondary_in_input.qty_in in_qty_in,
                    loading_line.line_id,
                    loading_line.nama_line as line_name,
                    loading_line.tanggal_loading as line_tanggal,
                    loading_line.qty as line_qty
                from
                    stocker_input
                    left join dc_in_input on dc_in_input.id_qr_stocker = stocker_input.id_qr_stocker
                    left join secondary_inhouse_input on secondary_inhouse_input.id_qr_stocker = stocker_input.id_qr_stocker
                    left join secondary_in_input on secondary_in_input.id_qr_stocker = stocker_input.id_qr_stocker
                    left join loading_line on loading_line.stocker_id = stocker_input.id
                    left join master_sb_ws on master_sb_ws.id_so_det = stocker_input.so_det_id
                where
                    stocker_input.id_qr_stocker = '".$request->id_qr_stocker."'
            ");

            if ($stocker) {
                return array(
                    "status" => 200,
                    "message" => "Data ditemukan",
                    "data" => $stocker[0]
                );
            }
        }

        return array(
            "status" => 400,
            "message" => "Data tidak ditemukan",
        );
    }

    public function updateDcQty(Request $request) {

        // Check Closing
        $dataCheckClosing = DB::table("dc_in_input")
            ->selectRaw("DATE_FORMAT(tgl_trans, '%Y-%m-%d') as tanggal")
            ->where("id_qr_stocker", $request->id_qr_stocker)
            ->first();
        if(!$dataCheckClosing){
            $dataCheckClosing = DB::table("secondary_inhouse_input")
                ->selectRaw("tgl_trans as tanggal")
                ->where("id_qr_stocker", $request->id_qr_stocker)
                ->first();
        }
        if(!$dataCheckClosing){
            $dataCheckClosing = DB::table("secondary_in_input")
                ->selectRaw("tgl_trans as tanggal")
                ->where("id_qr_stocker", $request->id_qr_stocker)
                ->first();
        }
        if(!$dataCheckClosing){
            $dataCheckClosing = DB::table("loading_line")
                ->selectRaw("loading_line.tanggal_loading as tanggal")
                ->leftJoin("stocker_input", "stocker_input.id", "=", "loading_line.stocker_id")
                ->where("stocker_input.id_qr_stocker", $request->id_qr_stocker)
                ->first();
        }

        if (checkClosingDate($dataCheckClosing->tanggal)) {
            return array(
                "status" => 400,
                "message" => "Data tidak dapat disimpan karena periode sudah ditutup.",
                "additional" => "Closing",
            );
        }

        if ($request->id_qr_stocker) {
            $stocker = Stocker::selectRaw("stocker_input.*, master_sb_ws.buyer master_act_costing_buyer, master_sb_ws.id_act_cost master_act_costing_id, master_sb_ws.ws master_act_costing_ws, master_sb_ws.styleno master_act_costing_style, master_sb_ws.color master_act_costing_color")->leftJoin("master_sb_ws", "master_sb_ws.id_so_det", "=", "stocker_input.so_det_id")->where("id_qr_stocker", $request->id_qr_stocker)->first();

            if ($stocker) {
                // Validasi Line Loading (sebelum ada data yang diubah)
                $loadingLine = LoadingLine::where("stocker_id", $stocker->id)->first();
                $loadingLineId = null;
                $loadingLineName = null;
                if ($loadingLine) {
                    if ($request->filled("line_id")) {
                        $lineData = UserLine::where("line_id", $request->line_id)->first();
                        if (!$lineData) {
                            return array(
                                "status" => 400,
                                "message" => "Line tidak ditemukan. Harap tentukan Line yang valid.",
                            );
                        }

                        $loadingLineId = $lineData->line_id;
                        $loadingLineName = $lineData->username;
                    } else {
                        // Line tidak diisi, pertahankan line sebelumnya
                        $loadingLineId = $loadingLine->line_id;
                        $loadingLineName = $loadingLine->nama_line;
                    }

                    if (!$loadingLineId) {
                        return array(
                            "status" => 400,
                            "message" => "Line Loading kosong. Harap tentukan Line.",
                        );
                    }
                }

                // DC in
                $dc = DcIn::where("id_qr_stocker", $request->id_qr_stocker)->first();
                if ($dc) {
                    $dc->qty_awal = $request->dc_qty_awal != null ? $request->dc_qty_awal : $dc->qty_awal;
                    $dc->qty_reject = $request->dc_qty_reject != null ? $request->dc_qty_reject : $dc->qty_reject;
                    $dc->qty_replace = $request->dc_qty_replace != null ? $request->dc_qty_replace : $dc->qty_replace;
                    $dc->save();
                }

                // Sec inhouse
                $secondaryInhouse = SecondaryInhouse::where("id_qr_stocker", $request->id_qr_stocker)->first();
                if ($secondaryInhouse) {
                    $secondaryInhouse->qty_awal = $request->inhouse_qty_awal != null ? $request->inhouse_qty_awal : $secondaryInhouse->qty_awal;
                    $secondaryInhouse->qty_reject = $request->inhouse_qty_reject != null ? $request->inhouse_qty_reject : $secondaryInhouse->qty_reject;
                    $secondaryInhouse->qty_replace = $request->inhouse_qty_replace != null ? $request->inhouse_qty_replace : $secondaryInhouse->qty_replace;
                    $secondaryInhouse->qty_in = $request->inhouse_qty_in != null ? $request->inhouse_qty_in : $secondaryInhouse->qty_in;
                    $secondaryInhouse->save();
                }

                // Sec in
                $secondaryIn = SecondaryIn::where("id_qr_stocker", $request->id_qr_stocker)->first();
                if ($secondaryIn) {
                    $secondaryIn->qty_awal = $request->in_qty_awal != null ? $request->in_qty_awal : $secondaryIn->qty_awal;
                    $secondaryIn->qty_reject = $request->in_qty_reject != null ? $request->in_qty_reject : $secondaryIn->qty_reject;
                    $secondaryIn->qty_replace = $request->in_qty_replace != null ? $request->in_qty_replace : $secondaryIn->qty_replace;
                    $secondaryIn->qty_in = $request->in_qty_in != null ? $request->in_qty_in : $secondaryIn->qty_in;
                    $secondaryIn->save();
                }

                if ($loadingLine) {
                    $loadingLinePlan = LoadingLinePlan::where("line_id", $loadingLineId)->where("act_costing_id", $stocker->master_act_costing_id)->where("color", $stocker->master_act_costing_color)->where("tanggal", $request->line_tanggal)->first();

                    if (!$loadingLinePlan) {
                        $lastLoadingPlan = LoadingLinePlan::selectRaw("MAX(kode) latest_kode")->first();
                        $lastLoadingPlanNumber = intval(substr($lastLoadingPlan->latest_kode, -5)) + 1;
                        $kodeLoadingPlan = 'LLP'.sprintf('%05s', $lastLoadingPlanNumber);

                        $loadingLinePlan = LoadingLinePlan::create([
                            "kode" => $kodeLoadingPlan,
                            "line_id" => $loadingLineId,
                            "buyer" => $stocker->master_act_costing_buyer,
                            "act_costing_id" => $stocker->master_act_costing_id,
                            "act_costing_ws" => $stocker->master_act_costing_ws,
                            "style" => $stocker->master_act_costing_style,
                            "color" => $stocker->master_act_costing_color,
                            "tanggal" => $request->line_tanggal
                        ]);
                    }

                    if ($loadingLinePlan) {
                        $similarStocker = Stocker::selectRaw("stocker_input.*, master_secondary.tujuan, dc_in_input.id dc_id, secondary_in_input.id secondary_id, secondary_inhouse_input.id secondary_inhouse_id")->
                            where(($stocker->form_reject_id > 0 ? "form_reject_id" : "form_cut_id"), ($stocker->form_reject_id > 0 ? $stocker->form_reject_id : $stocker->form_cut_id))->
                            leftJoin("part_detail", "part_detail.id", "=", "stocker_input.part_detail_id")->
                            leftJoin("master_secondary", "master_secondary.id", "=", "part_detail.master_secondary_id")->
                            leftJoin("dc_in_input", "dc_in_input.id_qr_stocker", "=", "stocker_input.id_qr_stocker")->
                            leftJoin("secondary_in_input", "secondary_in_input.id_qr_stocker", "=", "stocker_input.id_qr_stocker")->
                            leftJoin("secondary_inhouse_input", "secondary_inhouse_input.id_qr_stocker", "=", "stocker_input.id_qr_stocker")->
                            where("so_det_id", $stocker->so_det_id)->
                            where("group_stocker", $stocker->group_stocker)->
                            where("ratio", $stocker->ratio)->
                            get();

                        $stockerIds = $similarStocker->pluck("id")->toArray();

                        // Update per model (bukan query massal) supaya tercatat di activity_log
                        LoadingLine::whereIn("stocker_id", $stockerIds)->get()->each->update([
                            "loading_plan_id" => $loadingLinePlan->id,
                            "line_id" => $loadingLineId,
                            "nama_line" => $loadingLineName,
                            "tanggal_loading" => $request->line_tanggal,
                            "qty" => $request->line_qty,
                        ]);
                    }
                }

                return array(
                    "dc" => $dc,
                    "secondaryInhouse" => $secondaryInhouse,
                    "secondaryIn" => $secondaryIn,
                    "loadingLine" => $loadingLine
                );
            }
        }

        return array(
            "status" => 400,
            "message" => "Data tidak valid"
        );
    }

    public function updateDcIn(Request $request) {
        $idQrStockers = explode("\n", $request->stocker_ids);
        $idQrStockers = array_filter(array_map('trim', $idQrStockers));

        // Check Closing
        $dataCheckClosing = DB::table("dc_in_input")
            ->selectRaw("DATE_FORMAT(tgl_trans, '%Y-%m-%d') as tanggal")
            ->whereIn("id_qr_stocker", $idQrStockers)
            ->get();

        foreach ($dataCheckClosing as $data) {
            if (checkClosingDate($data->tanggal)) {
                return [
                    "status" => 400,
                    "message" => "Data tidak dapat disimpan karena periode sudah ditutup.",
                    "additional" => "Closing"
                ];
            }
        }

        if ($idQrStockers && $request->tanggal) {
            $errors = [];
            $validStockers = [];

            foreach ($idQrStockers as $idQrStocker) {
                // Get Stocker
                $stocker = Stocker::where("id_qr_stocker", $idQrStocker)->first();

                if (!$stocker) {
                    $errors[] = $idQrStocker . " - Stocker tidak ditemukan";
                    continue;
                }

                // Check SecondaryInhouse
                // if (SecondaryInhouse::where("id_qr_stocker", $idQrStocker)->exists()) {
                //     $errors[] = $idQrStocker . " - Secondary Inhouse sudah ada";
                //     continue;
                // }

                // // Check SecondaryIn
                // if (SecondaryIn::where("id_qr_stocker", $idQrStocker)->exists()) {
                //     $errors[] = $idQrStocker . " - Secondary In sudah ada";
                //     continue;
                // }

                // // Check TrolleyStocker
                // if (TrolleyStocker::where("stocker_id", $stocker->id)->exists()) {
                //     $errors[] = $idQrStocker . " - Trolley Stocker sudah ada";
                //     continue;
                // }

                // // Check LoadingLine
                // if (LoadingLine::where("stocker_id", $stocker->id)->exists()) {
                //     $errors[] = $idQrStocker . " - Loading Line sudah ada";
                //     continue;
                // }

                $validStockers[] = $idQrStocker;
            }

            if (count($errors) > 0) {
                return array(
                    "status" => 400,
                    "message" => implode("<br>", $errors)
                );
            }

            // Get DC IN
            $dcInList = DCIn::whereIn("id_qr_stocker", $validStockers)->get();

            $message = "";
            foreach ($dcInList as $dcIn) {
                $dcIn->tgl_trans = $request->tanggal;
                $dcIn->save();
                $message .= "<br>".$dcIn->id_qr_stocker." diubah ke tanggal ".$request->tanggal;
            }

            return array(
                "status" => 200,
                "message" => $message
            );
        }

        return array(
            "status" => 400,
            "message" => "Request tidak sesuai"
        );
    }

    public function deleteDcIn(Request $request) {
        $idQrStockers = explode("\n", $request->stocker_ids);
        $idQrStockers = array_filter(array_map('trim', $idQrStockers));

        // Check Closing
        $dataCheckClosing = DB::table("dc_in_input")
            ->selectRaw("DATE_FORMAT(tgl_trans, '%Y-%m-%d') as tanggal")
            ->whereIn("id_qr_stocker", $idQrStockers)
            ->get();

        foreach ($dataCheckClosing as $data) {
            if (checkClosingDate($data->tanggal)) {
                return [
                    "status" => 400,
                    "message" => "Data tidak dapat disimpan karena periode sudah ditutup.",
                    "additional" => "Closing"
                ];
            }
        }

        if ($idQrStockers) {
            $errors = [];
            $validStockers = [];

            foreach ($idQrStockers as $idQrStocker) {
                // Get Stocker
                $stocker = Stocker::where("id_qr_stocker", $idQrStocker)->first();

                // if (!$stocker) {
                //     $errors[] = $idQrStocker . " - Stocker tidak ditemukan";
                //     continue;
                // }

                // Check SecondaryInhouse
                if (SecondaryInhouse::where("id_qr_stocker", $idQrStocker)->exists()) {
                    $errors[] = $idQrStocker . " - Secondary Inhouse sudah ada";
                    continue;
                }

                // Check SecondaryIn
                if (SecondaryIn::where("id_qr_stocker", $idQrStocker)->exists()) {
                    $errors[] = $idQrStocker . " - Secondary In sudah ada";
                    continue;
                }

                if ($stocker) {
                    // Check TrolleyStocker
                    if (TrolleyStocker::where("stocker_id", $stocker->id)->exists()) {
                        $errors[] = $idQrStocker . " - Trolley Stocker sudah ada";
                        continue;
                    }

                    // Check LoadingLine
                    if (LoadingLine::where("stocker_id", $stocker->id)->exists()) {
                        $errors[] = $idQrStocker . " - Loading Line sudah ada";
                        continue;
                    }
                }

                $validStockers[] = $idQrStocker;
            }

            if (count($errors) > 0) {
                return array(
                    "status" => 400,
                    "message" => implode("<br>", $errors)
                );
            }

            // Get DC IN
            $dcInList = DCIn::whereIn("id_qr_stocker", $validStockers)->get();

            $message = "";
            foreach ($dcInList as $dcIn) {
                $dcIn->delete();
                $message .= "<br>".$dcIn->id_qr_stocker." berhasil dihapus.";
            }

            return array(
                "status" => 200,
                "message" => $message
            );
        }

        return array(
            "status" => 400,
            "message" => "Request tidak sesuai"
        );
    }

    public function checkOrphanTransaction()
    {
        return view('dc.tools.check-orphan-transaction', [
            'page' => 'dashboard-dc',
        ]);
    }

    public function checkOrphanTransactionList(Request $request)
    {
        $tableMap = [
            'dc'                   => 'dc_in_input',
            'secondary_inhouse_in' => 'secondary_inhouse_in_input',
            'secondary_inhouse'    => 'secondary_inhouse_input',
            'secondary_in'         => 'secondary_in_input',
        ];

        $qtyColumnMap = [
            'dc'                   => 't.qty_awal',
            'secondary_inhouse_in' => 't.qty_in',
            'secondary_inhouse'    => 't.qty_awal',
            'secondary_in'         => 't.qty_awal',
        ];

        $type = $request->transaction_type;

        if (!isset($tableMap[$type])) {
            return response()->json(['error' => 'Jenis transaksi tidak valid'], 400);
        }

        $table     = $tableMap[$type];
        $qtyColumn = $qtyColumnMap[$type];

        $query = DB::table($table . ' as t')
            ->leftJoin('stocker_input as s', 's.id_qr_stocker', '=', 't.id_qr_stocker')
            ->leftJoin('part_detail as pd', 'pd.id', '=', 's.part_detail_id')
            ->leftJoin('master_part as mp', 'mp.id', '=', 'pd.master_part_id')
            ->whereNull('s.id')
            ->whereNotNull('t.tgl_trans')
            ->selectRaw("
                t.id,
                t.id_qr_stocker,
                t.tgl_trans,
                t.created_at,
                {$qtyColumn} as qty,
                s.act_costing_ws,
                s.color,
                s.size,
                s.ratio,
                s.group_stocker,
                CONCAT(COALESCE(s.range_awal, '-'), ' - ', COALESCE(s.range_akhir, '-')) as stocker_range,
                s.panel,
                mp.nama_part as part
            ");

        if ($request->date_from) {
            $query->where('t.tgl_trans', '>=', $request->date_from . ' 00:00:00');
        }
        if ($request->date_to) {
            $query->where('t.tgl_trans', '<=', $request->date_to . ' 23:59:59');
        }

        $query->orderBy('t.tgl_trans', 'desc');

        return DataTables::queryBuilder($query)->make(true);
    }

    public function deleteOrphanTransaction(Request $request)
    {
        $tableMap = [
            'dc'                   => 'dc_in_input',
            'secondary_inhouse_in' => 'secondary_inhouse_in_input',
            'secondary_inhouse'    => 'secondary_inhouse_input',
            'secondary_in'         => 'secondary_in_input',
        ];

        $type = $request->transaction_type;

        if (!isset($tableMap[$type])) {
            return ['status' => 400, 'message' => 'Jenis transaksi tidak valid.'];
        }

        $table = $tableMap[$type];

        $query = DB::table($table . ' as t')
            ->leftJoin('stocker_input as s', 's.id_qr_stocker', '=', 't.id_qr_stocker')
            ->whereNull('s.id')
            ->whereNotNull('t.tgl_trans');

        if ($request->date_from) {
            $query->where('t.tgl_trans', '>=', $request->date_from . ' 00:00:00');
        }
        if ($request->date_to) {
            $query->where('t.tgl_trans', '<=', $request->date_to . ' 23:59:59');
        }

        $ids   = $query->pluck('t.id');
        $count = $ids->count();

        if ($count === 0) {
            return ['status' => 400, 'message' => 'Tidak ada data yang dihapus.'];
        }

        DB::table($table)->whereIn('id', $ids)->delete();

        return ['status' => 200, 'message' => $count . ' data orphan transaction berhasil dihapus.'];
    }

    /**
     * Batas jumlah ID stocker sekali cek di Check Posisi Stocker.
     */
    const STOCKER_POSITION_MAX_IDS = 5000;

    /**
     * Halaman Check Posisi Stocker : posisi transaksi terakhir tiap stocker
     * (DC / Secondary Dalam Masuk / Secondary Dalam Keluar / Secondary Masuk / Troli / Line).
     */
    public function checkStockerPosition()
    {
        return view('dc.tools.check-stocker-position', [
            'page' => 'dashboard-dc',
            'maxIds' => self::STOCKER_POSITION_MAX_IDS,
        ]);
    }

    public function checkStockerPositionData(Request $request)
    {
        $request->validate([
            'stocker_ids' => 'required|string',
        ]);

        $ids = $this->parseStockerIds($request->stocker_ids);

        if (count($ids) > self::STOCKER_POSITION_MAX_IDS) {
            return response()->json([
                'status' => 400,
                'message' => 'Maksimal ' . self::STOCKER_POSITION_MAX_IDS . ' stocker sekali cek (input: ' . count($ids) . ').',
            ], 400);
        }

        $detail = $this->stockerPositionDetail($ids);

        // Bandingkan tanpa beda huruf besar / kecil (collation MySQL case insensitive)
        $foundIds = array_map('strtoupper', array_column($detail, 'id_qr_stocker'));
        $notFound = array_values(array_filter($ids, function ($id) use ($foundIds) {
            return !in_array(strtoupper($id), $foundIds, true);
        }));

        return response()->json([
            'status' => 200,
            'total_input' => count($ids),
            'not_found' => $notFound,
            'summary' => $this->stockerPositionSummary($detail),
            'summary_proses' => $this->stockerPositionSummaryByProses($detail),
            'detail' => $detail,
        ]);
    }

    public function exportStockerPosition(Request $request)
    {
        $request->validate([
            'stocker_ids' => 'required|string',
        ]);

        $ids = array_slice($this->parseStockerIds($request->stocker_ids), 0, self::STOCKER_POSITION_MAX_IDS);
        $detail = $this->stockerPositionDetail($ids);
        $summary = $this->stockerPositionSummary($detail);

        $border = \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN;
        $headerStyle = ['font-style' => 'bold', 'border' => 'thin', 'text-align' => 'center', 'vertical-align' => 'center', 'fill-color' => '#CFE2F3'];

        $excel = \avadim\FastExcelLaravel\Excel::create(['Statistik', 'Detail Stocker']);

        // Sheet 1 : Statistik
        $sheetSummary = $excel->sheet('Statistik');
        $sheetSummary->writeRow([
            'WS', 'Color', 'Size', 'Proses', 'Troli / Line', 'Jumlah Stocker', 'Total Qty Stocker', 'Total Qty Terakhir',
            'Transaksi Terakhir Paling Awal', 'Transaksi Terakhir Paling Akhir',
        ], $headerStyle);

        foreach ($summary as $row) {
            $sheetSummary->writeRow([
                $row['ws'] ?? '-',
                $row['color'] ?? '-',
                $row['size'] ?? '-',
                $row['proses'],
                $row['lokasi'] ?? '-',
                $row['jumlah_stocker'],
                $row['total_qty_stocker'],
                $row['total_qty_terakhir'],
                $row['waktu_awal'] ?? '-',
                $row['waktu_akhir'] ?? '-',
            ])->applyBorder($border);
        }

        // Sheet 2 : Detail per stocker
        $sheetDetail = $excel->sheet('Detail Stocker');
        $sheetDetail->writeRow([
            'ID QR Stocker', 'WS', 'Color', 'Size', 'Panel', 'Part', 'Proses', 'Troli / Line',
            'Waktu Transaksi Terakhir', 'Qty Stocker', 'Qty Terakhir',
        ], $headerStyle);

        foreach ($detail as $row) {
            $sheetDetail->writeRow([
                $row['id_qr_stocker'],
                $row['ws'] ?? '-',
                $row['color'] ?? '-',
                $row['size'] ?? '-',
                $row['panel'] ?? '-',
                $row['part'] ?? '-',
                $row['proses'],
                $row['lokasi'] ?? '-',
                $row['waktu'] ?? '-',
                $row['qty_stocker'],
                $row['qty_terakhir'],
            ])->applyBorder($border);
        }

        return $excel->download('posisi-stocker-' . count($ids) . '-stocker-' . date('Ymd-His') . '.xlsx');
    }

    /**
     * Pecah input ID stocker (dipisah baris baru, koma, titik koma, atau spasi) menjadi array unik.
     */
    private function parseStockerIds(string $input): array
    {
        $ids = preg_split('/[\s,;\'"]+/', $input, -1, PREG_SPLIT_NO_EMPTY);

        return array_values(array_unique($ids));
    }

    /**
     * Posisi transaksi terakhir per stocker (1 baris per stocker).
     *
     * Transaksi terakhir = transaksi dengan waktu scan paling akhir dari :
     * DC, Secondary Dalam Masuk, Secondary Dalam Keluar, Secondary Masuk, Troli, Line.
     * Jika waktu sama persis, tahap yang lebih jauh di alur yang dipakai.
     *
     * Qty terakhir mengikuti aturan current_qty (App/Models/Stocker/Stocker.php) :
     * qty dari transaksi ber-qty terakhir, secondary masuk sudah dikurangi / ditambah secondary update,
     * fallback ke qty stocker jika kosong / < 1.
     */
    private function stockerPositionDetail(array $ids): array
    {
        if (empty($ids)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        // Seragamkan collation kolom teks di UNION (tabel transaksi beda collation),
        // mengikuti collation koneksi (config/database.php)
        $text = function ($expr) {
            return "CONVERT({$expr} USING utf8mb4) COLLATE utf8mb4_unicode_ci";
        };

        // Kunci per stocker di UNION pakai stk.id (angka), bukan id_qr_stocker (teks beda collation)
        $rows = DB::select("
            WITH stk AS (
                SELECT * FROM stocker_input WHERE id_qr_stocker IN ({$placeholders})
            ),
            upd AS (
                SELECT stk.id AS stocker_id, SUM(u.`reject`) AS upd_reject, SUM(u.`replace`) AS upd_replace
                FROM secondary_in_update u
                JOIN secondary_in_input x ON x.id = u.secondary_in_id
                JOIN stk ON stk.id_qr_stocker = x.id_qr_stocker
                GROUP BY stk.id
            ),
            trx AS (
                SELECT stk.id AS stocker_id, 1 AS tahap,
                       {$text("'DC'")} AS proses,
                       {$text('NULL')} AS lokasi,
                       COALESCE(x.created_at, x.tgl_trans) AS waktu,
                       (x.qty_awal - x.qty_reject + x.qty_replace) AS qty
                FROM dc_in_input x
                JOIN stk ON stk.id_qr_stocker = x.id_qr_stocker

                UNION ALL
                SELECT stk.id, 2,
                       {$text("'SECONDARY DALAM MASUK'")},
                       {$text('NULL')},
                       COALESCE(x.created_at, x.tgl_trans), x.qty_in
                FROM secondary_inhouse_in_input x
                JOIN stk ON stk.id_qr_stocker = x.id_qr_stocker

                UNION ALL
                SELECT stk.id, 3,
                       {$text("'SECONDARY DALAM KELUAR'")},
                       {$text('NULL')},
                       COALESCE(x.created_at, x.tgl_trans), (x.qty_awal - x.qty_reject + x.qty_replace)
                FROM secondary_inhouse_input x
                JOIN stk ON stk.id_qr_stocker = x.id_qr_stocker

                UNION ALL
                SELECT stk.id, 4,
                       {$text("'SECONDARY MASUK'")},
                       {$text('NULL')},
                       COALESCE(x.created_at, x.tgl_trans),
                       (x.qty_in - COALESCE(upd.upd_reject, 0) + COALESCE(upd.upd_replace, 0))
                FROM secondary_in_input x
                JOIN stk ON stk.id_qr_stocker = x.id_qr_stocker
                LEFT JOIN upd ON upd.stocker_id = stk.id

                UNION ALL
                SELECT stk.id, 5,
                       {$text("'TROLI'")},
                       {$text('t.nama_trolley')},
                       ts.created_at, NULL
                FROM trolley_stocker ts
                JOIN stk ON stk.id = ts.stocker_id
                LEFT JOIN trolley t ON t.id = ts.trolley_id

                UNION ALL
                SELECT stk.id, 6,
                       {$text("'LINE'")},
                       {$text('ll.nama_line')},
                       COALESCE(ll.created_at, ll.tanggal_loading), ll.qty
                FROM loading_line ll
                JOIN stk ON stk.id = ll.stocker_id
            ),
            trx_akhir AS (
                SELECT trx.*, ROW_NUMBER() OVER (PARTITION BY stocker_id ORDER BY waktu DESC, tahap DESC) AS rn
                FROM trx
            ),
            qty_akhir AS (
                SELECT stocker_id, qty, ROW_NUMBER() OVER (PARTITION BY stocker_id ORDER BY waktu DESC, tahap DESC) AS rn
                FROM trx
                WHERE qty IS NOT NULL
            )
            SELECT
                stk.id_qr_stocker,
                msb.ws,
                msb.color,
                COALESCE(msb.size, stk.size) AS size,
                (CASE WHEN COALESCE(pcust.set_part_status, pd.part_status) = 'complement'
                      THEN COALESCE(p_com.panel, p.panel) ELSE p.panel END) AS panel,
                mp.nama_part AS part,
                COALESCE(stk.qty_ply_mod, stk.qty_ply) AS qty_stocker,
                COALESCE(a.tahap, 0) AS tahap,
                COALESCE(a.proses, 'BELUM ADA TRANSAKSI') AS proses,
                a.lokasi,
                DATE_FORMAT(a.waktu, '%Y-%m-%d %H:%i:%s') AS waktu,
                (CASE WHEN q.qty IS NULL OR q.qty < 1
                      THEN COALESCE(stk.qty_ply_mod, stk.qty_ply) ELSE q.qty END) AS qty_terakhir
            FROM stk
            LEFT JOIN master_sb_ws msb   ON msb.id_so_det = stk.so_det_id
            LEFT JOIN part_detail pd     ON pd.id = stk.part_detail_id
            LEFT JOIN part p             ON p.id = pd.part_id
            LEFT JOIN master_part mp     ON mp.id = pd.master_part_id
            LEFT JOIN part_detail pd_com ON pd_com.id = pd.from_part_detail
            LEFT JOIN part p_com         ON p_com.id = pd_com.part_id
            LEFT JOIN part_custom pcust  ON pcust.part_id = p.id AND pcust.part_detail_id = pd.id AND pcust.color = msb.color
                                        AND " . DcService::partCustomCondition('DATE(stk.created_at)', null, 'stk') . "
            LEFT JOIN trx_akhir a        ON a.stocker_id = stk.id AND a.rn = 1
            LEFT JOIN qty_akhir q        ON q.stocker_id = stk.id AND q.rn = 1
            ORDER BY msb.ws, msb.color, msb.size, COALESCE(a.tahap, 0) DESC, stk.id_qr_stocker
        ", $ids);

        // 1 baris per stocker (jaga-jaga part_custom ganda)
        return collect($rows)
            ->unique('id_qr_stocker')
            ->map(function ($row) {
                $row = (array) $row;
                $row['tahap'] = (int) $row['tahap'];
                $row['qty_stocker'] = (float) $row['qty_stocker'];
                $row['qty_terakhir'] = (float) $row['qty_terakhir'];

                return $row;
            })
            ->values()
            ->all();
    }

    /**
     * Statistik per WS, Color, Size, Proses, Troli / Line. Diurutkan per WS, Color, Size lalu jumlah stocker terbanyak.
     */
    private function stockerPositionSummary(array $detail): array
    {
        return collect($detail)
            ->groupBy(function ($row) {
                return implode('|', [$row['ws'], $row['color'], $row['size'], $row['tahap'], $row['proses'], $row['lokasi']]);
            })
            ->map(function ($rows) {
                $first = $rows->first();
                $waktu = $rows->pluck('waktu')->filter();

                return [
                    'ws' => $first['ws'],
                    'color' => $first['color'],
                    'size' => $first['size'],
                    'tahap' => $first['tahap'],
                    'proses' => $first['proses'],
                    'lokasi' => $first['lokasi'],
                    'jumlah_stocker' => $rows->count(),
                    'total_qty_stocker' => $rows->sum('qty_stocker'),
                    'total_qty_terakhir' => $rows->sum('qty_terakhir'),
                    'waktu_awal' => $waktu->min(),
                    'waktu_akhir' => $waktu->max(),
                ];
            })
            ->sort(function ($a, $b) {
                return [$a['ws'], $a['color'], $a['size'], $b['jumlah_stocker'], $a['tahap']]
                    <=> [$b['ws'], $b['color'], $b['size'], $a['jumlah_stocker'], $b['tahap']];
            })
            ->values()
            ->all();
    }

    /**
     * Ringkasan global per proses (tanpa WS / Color / Size), urut tahap alur.
     */
    private function stockerPositionSummaryByProses(array $detail): array
    {
        return collect($detail)
            ->groupBy('proses')
            ->map(function ($rows, $proses) {
                return [
                    'tahap' => $rows->first()['tahap'],
                    'proses' => $proses,
                    'jumlah_stocker' => $rows->count(),
                    'total_qty_terakhir' => $rows->sum('qty_terakhir'),
                ];
            })
            ->sortBy('tahap')
            ->values()
            ->all();
    }

    /**
     * Halaman Logs DC : log DC In, Secondary Inhouse In / Out, Secondary In, Trolley Stocker & Loading Out
     * dari activity_log_history.
     */
    public function logsDc()
    {
        return view('dc.tools.logs-dc', [
            'page' => 'dashboard-dc',
        ]);
    }

    /**
     * DataTable Logs DC. Log ditulis lewat logHistory() (subject_type = nama controller tanpa "Controller"):
     * - DCIn                : store / destroy
     * - SecondaryInhouseIn  : storeSecondaryInhouseIn / store / massStore
     * - SecondaryInhouseOut : store / massStore
     * - SecondaryIn         : store / massStore / update
     * - TrolleyStocker      : storeAllocate / storeAllocateThis / destroy / submitSend
     * - LoadingOut          : save_loading_out
     * activity = nama method. Filter aktivitas dikirim sebagai "subject_type:activity".
     */
    public function getLogsDc(Request $request)
    {
        $tanggalAwal  = $request->tanggal_awal ?: date('Y-m-d');
        $tanggalAkhir = $request->tanggal_akhir ?: date('Y-m-d');

        // Rentang [awal 00:00:00, akhir+1 00:00:00) supaya index created_at bisa dipakai
        $dari   = date('Y-m-d 00:00:00', strtotime($tanggalAwal));
        $sampai = date('Y-m-d 00:00:00', strtotime($tanggalAkhir . ' +1 day'));

        $data = DB::table('activity_log_history as l')
            ->leftJoin('users', 'users.id', '=', 'l.user_id')
            ->select(
                'l.id',
                'l.created_at',
                'l.subject_type',
                'l.activity',
                'l.route_name',
                'users.username as user_name',
                DB::raw("JSON_UNQUOTE(JSON_EXTRACT(l.properties, '$.status')) as status"),
                DB::raw("JSON_UNQUOTE(JSON_EXTRACT(l.properties, '$.message')) as message"),
                DB::raw("JSON_EXTRACT(l.properties, '$.total') as total"),
                DB::raw("JSON_EXTRACT(l.properties, '$.rescan_total') as rescan_total"),
                DB::raw("JSON_LENGTH(l.properties, '$.wip_cutting_check.insufficient') as saldo_kurang"),
                DB::raw("JSON_EXTRACT(l.properties, '$.wip_cutting_check.checked') as saldo_checked"),
                // Waktu restore (khusus log destroy yang sudah di-restore lewat restoreLogsDc)
                DB::raw("(
                    SELECT MAX(r.created_at) FROM activity_log_history r
                    WHERE r.subject_type = '".self::RESTORE_LOG_SUBJECT."' AND r.activity = '".self::RESTORE_LOG_ACTIVITY."' AND r.subject_id = l.id
                ) as restored_at")
            )
            ->whereIn('l.subject_type', self::LOGS_DC_SUBJECTS)
            ->where('l.created_at', '>=', $dari)
            ->where('l.created_at', '<', $sampai)
            ->when($request->activity, function ($q, $activity) {
                if (strpos($activity, ':') !== false) {
                    [$subjectType, $activity] = explode(':', $activity, 2);
                    $q->where('l.subject_type', $subjectType);
                }

                $q->where('l.activity', $activity);
            })
            ->when(trim((string) $request->stocker), fn ($q, $stocker) => $q->where('l.properties', 'like', '%"' . $stocker . '"%'));

        return DataTables::of($data)
            ->filterColumn('user_name', fn ($q, $keyword) => $q->where('users.username', 'like', '%' . $keyword . '%'))
            ->filterColumn('activity', fn ($q, $keyword) => $q->where('l.activity', 'like', '%' . $keyword . '%'))
            ->filterColumn('message', fn ($q, $keyword) => $q->where('l.properties', 'like', '%' . $keyword . '%'))
            ->filterColumn('status', fn ($q, $keyword) => $q->where('l.properties', 'like', '%' . $keyword . '%'))
            ->orderColumn('id', 'l.id $1')
            ->orderColumn('created_at', 'l.created_at $1')
            ->orderColumn('activity', 'l.activity $1')
            ->orderColumn('user_name', 'users.username $1')
            ->toJson();
    }

    /**
     * Halaman Activity Log DC : perubahan data (created / updated / deleted) DC In, Secondary Inhouse, Secondary In,
     * Trolley Stocker & Loading Line dari activity_log.
     *
     * Hanya perubahan lewat model yang tercatat di sini. Simpan massal (insert / upsert, mis. scan DC In,
     * alokasi & kirim trolley) tercatat di Logs DC (activity_log_history).
     */
    public function activityLogDc()
    {
        return view('dc.tools.activity-log-dc', [
            'page' => 'dashboard-dc',
        ]);
    }

    /**
     * DataTable Activity Log DC.
     */
    public function getActivityLogDc(Request $request)
    {
        // Rentang [awal 00:00:00, akhir+1 00:00:00) supaya index (subject_type, created_at) bisa dipakai
        $dari   = date('Y-m-d 00:00:00', strtotime($request->tanggal_awal ?: date('Y-m-d')));
        $sampai = date('Y-m-d 00:00:00', strtotime(($request->tanggal_akhir ?: date('Y-m-d')) . ' +1 day'));

        $models = self::ACTIVITY_LOG_MODELS;
        $types  = isset($models[$request->modul]) ? [$models[$request->modul]] : array_values($models);

        $data = DB::table('activity_log as l')
            ->leftJoin('users', 'users.id', '=', 'l.causer_id')
            ->select('l.id', 'l.created_at', 'l.subject_type', 'l.subject_id', 'l.description as activity', 'l.properties', 'users.username as user_name')
            ->whereIn('l.subject_type', $types)
            ->where('l.created_at', '>=', $dari)
            ->where('l.created_at', '<', $sampai)
            ->when($request->activity, fn ($q, $activity) => $q->where('l.description', $activity))
            ->when(trim((string) $request->stocker), function ($q, $stocker) {
                // Trolley Stocker & Loading Line menyimpan stocker_id, bukan id_qr_stocker
                $stockerId = Stocker::where('id_qr_stocker', $stocker)->value('id');

                $q->where(function ($q) use ($stocker, $stockerId) {
                    $q->where('l.properties', 'like', '%"id_qr_stocker":"' . addcslashes($stocker, '%_\\') . '"%');

                    if ($stockerId) {
                        $q->orWhere(function ($q) use ($stockerId) {
                            $q->whereIn('l.subject_type', [TrolleyStocker::class, LoadingLine::class])
                                ->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(l.properties, '$.attributes.stocker_id')) = ?", [(string) $stockerId]);
                        });
                    }
                });
            });

        // escapeColumns([]) : properties harus tetap JSON mentah, nilai di-escape di view
        $payload = DataTables::of($data)
            ->skipTotalRecords()
            ->escapeColumns([])
            ->filterColumn('user_name', fn ($q, $keyword) => $q->where('users.username', 'like', '%' . $keyword . '%'))
            ->orderColumn('created_at', 'l.created_at $1, l.id $1')
            ->orderColumn('user_name', 'users.username $1')
            ->make(true)
            ->getData(true);

        $payload['data'] = $this->formatActivityLogDc($payload['data'] ?? []);

        return response()->json($payload);
    }

    /**
     * Baris activity_log -> modul, no. stocker, route & daftar perubahan (field, old, new).
     */
    private function formatActivityLogDc(array $rows): array
    {
        $rows = collect($rows)->map(function ($row) {
            $row['properties'] = json_decode($row['properties'], true) ?: [];
            return $row;
        });

        $moduls = array_flip(self::ACTIVITY_LOG_MODELS);

        $stockers = Stocker::whereIn('id', $rows->pluck('properties.attributes.stocker_id')->filter()->unique()->values())->pluck('id_qr_stocker', 'id');

        $trolleyIds = $rows->pluck('properties.attributes.trolley_id')->merge($rows->pluck('properties.old.trolley_id'));
        $trolleys = Trolley::whereIn('id', $trolleyIds->filter()->unique()->values())->pluck('nama_trolley', 'id');

        return $rows->map(function ($row) use ($moduls, $stockers, $trolleys) {
            $attributes = $row['properties']['attributes'] ?? [];
            $old        = $row['properties']['old'] ?? [];
            $isUpdate   = $row['activity'] == 'updated';
            $stockerId  = $attributes['stocker_id'] ?? null;

            $display = function ($field, $value) use ($trolleys) {
                return $field == 'trolley_id' && isset($trolleys[$value]) ? $trolleys[$value] : $value;
            };

            $changes = [];
            foreach ($attributes as $field => $value) {
                if (in_array($field, ['id', 'created_at', 'updated_at'])) {
                    continue;
                }

                $oldValue = $old[$field] ?? null;

                // Updated : hanya yang berubah. Created / deleted : semua nilai yang terisi, selain stocker (sudah ada kolomnya)
                if ($isUpdate ? (string) $value === (string) $oldValue : ($value === null || $value === '' || in_array($field, ['id_qr_stocker', 'stocker_id']))) {
                    continue;
                }

                $changes[] = [
                    'field' => $field,
                    'old'   => $display($field, $oldValue),
                    'new'   => $display($field, $value),
                ];
            }

            return [
                'id'         => $row['id'],
                'created_at' => $row['created_at'],
                'user_name'  => $row['user_name'],
                'modul'      => $moduls[$row['subject_type']] ?? $row['subject_type'],
                'activity'   => $row['activity'],
                'subject_id' => $row['subject_id'],
                'stocker'    => $attributes['id_qr_stocker'] ?? $stockers[$stockerId] ?? ($stockerId ? 'ID '.$stockerId : null),
                'changes'    => $changes,
                'route'      => $row['properties']['route'] ?? null,
            ];
        })->all();
    }

    /**
     * Detail satu log DC (stocker yang disimpan / dihapus, data lama stocker rescan, hasil cek saldo WIP Cutting).
     */
    public function getLogsDcDetail(Request $request)
    {
        $log = DB::table('activity_log_history as l')
            ->leftJoin('users', 'users.id', '=', 'l.user_id')
            ->select('l.id', 'l.created_at', 'l.subject_type', 'l.activity', 'l.route_name', 'l.properties', 'users.username as user_name')
            ->whereIn('l.subject_type', self::LOGS_DC_SUBJECTS)
            ->where('l.id', $request->id)
            ->first();

        if (!$log) {
            return response()->json(['message' => 'Log tidak ditemukan.'], 404);
        }

        $properties = json_decode($log->properties, true) ?: [];

        return response()->json([
            'id'                => $log->id,
            'created_at'        => $log->created_at,
            'subject_type'      => $log->subject_type,
            'activity'          => $log->activity,
            'route_name'        => $log->route_name,
            'user_name'         => $log->user_name,
            'status'            => $properties['status'] ?? null,
            'message'           => $properties['message'] ?? null,
            'total'             => $properties['total'] ?? null,
            'rescan_total'      => $properties['rescan_total'] ?? null,
            'stockers'          => $properties['stockers'] ?? [],
            'rescan_old'        => $properties['rescan_old'] ?? [],
            'wip_cutting_check' => $properties['wip_cutting_check'] ?? null,
            // Modul selain DC In ditampilkan generik dari properties
            'properties'        => $properties,
        ]);
    }

    /**
     * Restore log "Hapus List DC In" (destroy): stocker dimasukkan lagi ke tmp_dc_in_input_new milik user asal,
     * lengkap dengan tujuan / tempat / lokasi / qty reject / qty replace / ket seperti sebelum dihapus.
     *
     * - Hanya untuk log destroy, dan tiap log hanya bisa di-restore sekali.
     * - Stocker yang sedang ada di list tmp (user mana pun), tidak ditemukan, atau sudah cancel dilewati.
     * - Restore dicatat di activity_log_history (subject_type DcTools, subject_id = id log yang di-restore).
     */
    public function restoreLogsDc(Request $request)
    {
        $log = DB::table('activity_log_history as l')
            ->leftJoin('users', 'users.id', '=', 'l.user_id')
            ->select('l.id', 'l.activity', 'l.properties', 'l.user_id', 'users.name as user_name')
            ->where('l.subject_type', 'DCIn')
            ->where('l.id', $request->id)
            ->first();

        if (!$log) {
            return ['status' => 400, 'message' => 'Log tidak ditemukan.'];
        }

        if ($log->activity != 'destroy') {
            return ['status' => 400, 'message' => 'Hanya log Hapus List DC In yang bisa di-restore.'];
        }

        $restored = DB::table('activity_log_history')
            ->where('subject_type', self::RESTORE_LOG_SUBJECT)
            ->where('activity', self::RESTORE_LOG_ACTIVITY)
            ->where('subject_id', $log->id)
            ->first();
        if ($restored) {
            return ['status' => 400, 'message' => 'Log ini sudah di-restore pada '.$restored->created_at.'.'];
        }

        // tmp_dc_in_input_new.user diisi users.name (lihat DCInController::store / destroy)
        if (!$log->user_name) {
            return ['status' => 400, 'message' => 'User asal log tidak ditemukan.'];
        }

        $properties = json_decode($log->properties, true) ?: [];
        $stockers = collect($properties['stockers'] ?? [])->filter(fn ($s) => !empty($s['id_qr_stocker']))->values();

        if ($stockers->isEmpty()) {
            return ['status' => 400, 'message' => 'Log tidak berisi data stocker.'];
        }

        $ids = $stockers->pluck('id_qr_stocker')->all();

        // Stocker yang sedang ada di list tmp (punya user mana pun)
        $inTmp = DB::table('tmp_dc_in_input_new')->whereIn('id_qr_stocker', $ids)->pluck('user', 'id_qr_stocker');

        // Stocker yang masih valid
        $validStockers = DB::table('stocker_input')
            ->whereIn('id_qr_stocker', $ids)
            ->whereRaw("(cancel IS NULL OR cancel != 'y')")
            ->pluck('id_qr_stocker')
            ->flip();

        $toInsert = [];
        $skipped = [];
        foreach ($stockers as $s) {
            $id = $s['id_qr_stocker'];

            if (isset($inTmp[$id])) {
                $skipped[] = $id.' - sudah ada di list DC In user '.$inTmp[$id];
                continue;
            }

            if (!isset($validStockers[$id])) {
                $skipped[] = $id.' - stocker tidak ditemukan / cancel';
                continue;
            }

            $toInsert[$id] = [
                'id_qr_stocker' => $id,
                'tujuan'        => $s['tujuan'] ?? null,
                'tempat'        => $s['tempat'] ?? null,
                'lokasi'        => $s['lokasi'] ?? null,
                'qty_reject'    => $s['qty_reject'] ?? 0,
                'qty_replace'   => $s['qty_replace'] ?? 0,
                'ket'           => $s['ket'] ?? null,
                'user'          => $log->user_name,
            ];
        }

        if (count($toInsert) > 0) {
            DB::transaction(function () use ($toInsert, $log, $skipped) {
                DB::table('tmp_dc_in_input_new')->insert(array_values($toInsert));

                logHistory($log->id, [
                    'status'        => 'success',
                    'message'       => 'Restore list DC In dari log #'.$log->id.'.',
                    'restored_user' => $log->user_name,
                    'restored'      => array_keys($toInsert),
                    'skipped'       => $skipped,
                ]);
            });
        }

        $message = count($toInsert).' stocker dikembalikan ke list DC In user <b>'.e($log->user_name).'</b>.';
        if (count($skipped) > 0) {
            $message .= '<br><br>Dilewati :<br>'.implode('<br>', array_map('e', $skipped));
        }

        return [
            'status'  => count($toInsert) > 0 ? 200 : 400,
            'message' => $message,
        ];
    }
}
