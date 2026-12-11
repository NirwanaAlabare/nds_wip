<?php

namespace App\Http\Controllers\DC;

use App\Http\Controllers\Controller;
use App\Models\Stocker\Stocker;
use App\Models\Dc\DCIn;
use App\Models\Dc\SecondaryInhouse;
use App\Models\Dc\SecondaryIn;
use App\Models\Dc\LoadingLine;
use App\Models\Dc\LoadingLinePlan;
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
                    dc_in_input.qty_awal dc_qty_awal,
                    dc_in_input.qty_reject dc_qty_reject,
                    dc_in_input.qty_replace dc_qty_replace,
                    secondary_inhouse_input.qty_awal inhouse_qty_awal,
                    secondary_inhouse_input.qty_reject inhouse_qty_reject,
                    secondary_inhouse_input.qty_replace inhouse_qty_replace,
                    secondary_inhouse_input.qty_in inhouse_qty_in,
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

                        $loadingLinesUpdate = LoadingLine::whereIn("stocker_id", $stockerIds)->update([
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
