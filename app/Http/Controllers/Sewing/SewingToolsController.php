<?php

namespace App\Http\Controllers\Sewing;

use \avadim\FastExcelLaravel\Excel as FastExcel;
use App\Exports\Sewing\CheckOutputDetailListExport;
use App\Http\Controllers\Controller;
use App\Http\Controllers\PPIC_MasterSOController;
use App\Models\ActivityLogHistory;
use App\Models\OutputPackingNds;
use App\Models\PPICMasterSo;
use App\Models\SignalBit\ActCosting;
use App\Models\SignalBit\Defect;
use App\Models\SignalBit\DefectInOut;
use App\Models\SignalBit\DefectPacking;
use App\Models\SignalBit\MasterPlan;
use App\Models\SignalBit\OutputGudangStok;
use App\Models\SignalBit\Reject;
use App\Models\SignalBit\RejectIn;
use App\Models\SignalBit\RejectInDetail;
use App\Models\SignalBit\RejectInDetailPosition;
use App\Models\SignalBit\RejectOut;
use App\Models\SignalBit\RejectOutDetail;
use App\Models\SignalBit\RejectPacking;
use App\Models\SignalBit\RejectPackingPo; // Added for packing_po
use App\Models\SignalBit\Rework;
use App\Models\SignalBit\ReworkPacking;
use App\Models\SignalBit\Rft;
use App\Models\SignalBit\RftPacking;
use App\Models\SignalBit\RftPackingPo; // Added for packing_po
use App\Models\SignalBit\SewingSecondaryIn;
use App\Models\SignalBit\SewingSecondaryMaster;
use App\Models\SignalBit\SoDet;
use App\Models\SignalBit\Undo;
use App\Models\SignalBit\UndoPacking;
use App\Models\SignalBit\UndoPackingPo;
use App\Models\SignalBit\UndoPackingPoReturn;
use App\Models\SignalBit\UserLine;
use App\Models\SignalBit\UserSbWip;
use App\Models\Stocker\YearSequence;
use App\Services\OutputDateFilter;
use App\Services\SewingService;
use App\Services\UndoHistoryService;
use Carbon\Carbon;
use DB;
use Excel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use PDF;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use Yajra\DataTables\Facades\DataTables;

class SewingToolsController extends Controller
{
    // Semua log dalam satu request = satu batch (satu kali undo), dipakai Riwayat Undo untuk restore
    private $modifyBatchId = null;

    public function index() {
        return view('sewing.tools.tools', [
            "page" => "dashboard-sewing-eff"
        ]);
    }

    public function missUser() {
        ini_set("max_execution_time", 3600);

        // Rft
        $masterUser = collect(DB::connection("mysql_sb")->select("
            SELECT
                output_rfts.id,
                userpassword.username as actual_sewing_line,
                userpassword.line_id as actual_line_id,
                master_plan.sewing_line as plan_sewing_line,
                plan_line.line_id as plan_line_id,
                MAX(actual_plan.id) as actual_plan_id,
                master_plan.id as plan_plan_id,
                (so_det.id IS NOT NULL AND (so.id_cost != master_plan.id_ws OR TRIM(so_det.color) != TRIM(master_plan.color))) as plan_mismatch,
                MAX(plan_user.id) as plan_user_id
            FROM
                output_rfts
                LEFT JOIN user_sb_wip on user_sb_wip.id = output_rfts.created_by
                LEFT JOIN userpassword on userpassword.line_id = user_sb_wip.line_id
                LEFT JOIN master_plan on master_plan.id = output_rfts.master_plan_id
                LEFT JOIN so_det on so_det.id = output_rfts.so_det_id
                LEFT JOIN so on so.id = so_det.id_so
                LEFT JOIN userpassword plan_line on plan_line.username = master_plan.sewing_line
                LEFT JOIN user_sb_wip plan_user on plan_user.line_id = plan_line.line_id
                LEFT JOIN master_plan actual_plan on actual_plan.id_ws = COALESCE(so.id_cost, master_plan.id_ws) and TRIM(actual_plan.color) = COALESCE(TRIM(so_det.color), TRIM(master_plan.color)) and actual_plan.tgl_plan = master_plan.tgl_plan and actual_plan.sewing_line = userpassword.username and (actual_plan.cancel IS NULL OR actual_plan.cancel != 'Y')
            WHERE
                output_rfts.updated_at between '".date("Y-m-d", strtotime(date("Y-m-d")." - 30 days"))." 00:00:00' AND '".date("Y-m-d")." 23:59:59'
                AND (userpassword.username != master_plan.sewing_line)
                AND (master_plan.cancel IS NULL OR master_plan.cancel != 'Y')
            GROUP BY
                output_rfts.id
        "));

        // Defect
        $masterUserDef = collect(DB::connection("mysql_sb")->select("
            SELECT
                output_defects.id,
                userpassword.username as actual_sewing_line,
                userpassword.line_id as actual_line_id,
                master_plan.sewing_line as plan_sewing_line,
                plan_line.line_id as plan_line_id,
                MAX(actual_plan.id) as actual_plan_id,
                master_plan.id as plan_plan_id,
                (so_det.id IS NOT NULL AND (so.id_cost != master_plan.id_ws OR TRIM(so_det.color) != TRIM(master_plan.color))) as plan_mismatch,
                MAX(plan_user.id) as plan_user_id
            FROM
                output_defects
                LEFT JOIN user_sb_wip on user_sb_wip.id = output_defects.created_by
                LEFT JOIN userpassword on userpassword.line_id = user_sb_wip.line_id
                LEFT JOIN master_plan on master_plan.id = output_defects.master_plan_id
                LEFT JOIN so_det on so_det.id = output_defects.so_det_id
                LEFT JOIN so on so.id = so_det.id_so
                LEFT JOIN userpassword plan_line on plan_line.username = master_plan.sewing_line
                LEFT JOIN user_sb_wip plan_user on plan_user.line_id = plan_line.line_id
                LEFT JOIN master_plan actual_plan on actual_plan.id_ws = COALESCE(so.id_cost, master_plan.id_ws) and TRIM(actual_plan.color) = COALESCE(TRIM(so_det.color), TRIM(master_plan.color)) and actual_plan.tgl_plan = master_plan.tgl_plan and actual_plan.sewing_line = userpassword.username and (actual_plan.cancel IS NULL OR actual_plan.cancel != 'Y')
            WHERE
                output_defects.updated_at between '".date("Y-m-d", strtotime(date("Y-m-d")." - 30 days"))." 00:00:00' AND '".date("Y-m-d")." 23:59:59'
                AND (userpassword.username != master_plan.sewing_line)
                AND (master_plan.cancel IS NULL OR master_plan.cancel != 'Y')
            GROUP BY
                output_defects.id
        "));

        // Reject
        $masterUserRej = collect(DB::connection("mysql_sb")->select("
            SELECT
                output_rejects.id,
                userpassword.username as actual_sewing_line,
                userpassword.line_id as actual_line_id,
                master_plan.sewing_line as plan_sewing_line,
                plan_line.line_id as plan_line_id,
                MAX(actual_plan.id) as actual_plan_id,
                master_plan.id as plan_plan_id,
                (so_det.id IS NOT NULL AND (so.id_cost != master_plan.id_ws OR TRIM(so_det.color) != TRIM(master_plan.color))) as plan_mismatch,
                MAX(plan_user.id) as plan_user_id
            FROM
                output_rejects
                LEFT JOIN user_sb_wip on user_sb_wip.id = output_rejects.created_by
                LEFT JOIN userpassword on userpassword.line_id = user_sb_wip.line_id
                LEFT JOIN master_plan on master_plan.id = output_rejects.master_plan_id
                LEFT JOIN so_det on so_det.id = output_rejects.so_det_id
                LEFT JOIN so on so.id = so_det.id_so
                LEFT JOIN userpassword plan_line on plan_line.username = master_plan.sewing_line
                LEFT JOIN user_sb_wip plan_user on plan_user.line_id = plan_line.line_id
                LEFT JOIN master_plan actual_plan on actual_plan.id_ws = COALESCE(so.id_cost, master_plan.id_ws) and TRIM(actual_plan.color) = COALESCE(TRIM(so_det.color), TRIM(master_plan.color)) and actual_plan.tgl_plan = master_plan.tgl_plan and actual_plan.sewing_line = userpassword.username and (actual_plan.cancel IS NULL OR actual_plan.cancel != 'Y')
            WHERE
                output_rejects.updated_at between '".date("Y-m-d", strtotime(date("Y-m-d")." - 30 days"))." 00:00:00' AND '".date("Y-m-d")." 23:59:59'
                AND (userpassword.username != master_plan.sewing_line)
                AND (master_plan.cancel IS NULL OR master_plan.cancel != 'Y')
            GROUP BY
                output_rejects.id
        "));

        if (($masterUser->count() + $masterUserDef->count() + $masterUserRej->count()) < 1) {
            return array(
                'status' => 400,
                'message' => 'Tidak ada output user line yang miss',
                'redirect' => '',
                'table' => '',
                'additional' => [],
            );
        }

        $success = [];
        $fails = [];
        $unavailable = [];

        // Rft
        foreach ($masterUser as $mu) {
            if ($mu->actual_plan_id) {
                $updateRft = DB::connection("mysql_sb")->table("output_rfts")->where("id", $mu->id)->update([
                    "master_plan_id" => $mu->actual_plan_id
                ]);

                if ($updateRft) {
                    array_push($success, [$mu->id, "change output master plan"]);
                } else {
                    array_push($fails, [$mu->id, "change output master plan"]);
                }
            } else if ($mu->plan_mismatch) {
                // Warna/WS output tidak sesuai plan & tidak ada plan yang cocok di line aktual -> serahkan ke Miss Master Plan / Fix Output Master Plan
                array_push($unavailable, [$mu->id, "plan color mismatch"]);
            } else if ($mu->plan_user_id) {
                $updateRft = DB::connection("mysql_sb")->table("output_rfts")->where("id", $mu->id)->update([
                    "created_by" => $mu->plan_user_id
                ]);

                if ($updateRft) {
                    array_push($success, [$mu->id, "change output user"]);
                } else {
                    array_push($fails, [$mu->id, "change output user"]);
                }
            }
        }

        // Defect
        foreach ($masterUserDef as $muDef) {
            if ($muDef->actual_plan_id) {
                $updateDef = DB::connection("mysql_sb")->table("output_defects")->where("id", $muDef->id)->update([
                    "master_plan_id" => $muDef->actual_plan_id
                ]);

                if ($updateDef) {
                    array_push($success, [$muDef->id, "change output master plan"]);
                } else {
                    array_push($fails, [$muDef->id, "change output master plan"]);
                }
            } else if ($muDef->plan_mismatch) {
                array_push($unavailable, [$muDef->id, "plan color mismatch defect"]);
            } else if ($muDef->plan_user_id) {
                $updateDef = DB::connection("mysql_sb")->table("output_defects")->where("id", $muDef->id)->update([
                    "created_by" => $muDef->plan_user_id
                ]);

                if ($updateDef) {
                    array_push($success, [$muDef->id, "change output user defect"]);
                } else {
                    array_push($fails, [$muDef->id, "change output user defect"]);
                }
            }
        }

        // Reject
        foreach ($masterUserRej as $muRej) {
            if ($muRej->actual_plan_id) {
                $updateRej = DB::connection("mysql_sb")->table("output_rejects")->where("id", $muRej->id)->update([
                    "master_plan_id" => $muRej->actual_plan_id
                ]);

                if ($updateRej) {
                    array_push($success, [$muRej->id, "change output master plan"]);
                } else {
                    array_push($fails, [$muRej->id, "change output master plan"]);
                }
            } else if ($muRej->plan_mismatch) {
                array_push($unavailable, [$muRej->id, "plan color mismatch reject"]);
            } else if ($muRej->plan_user_id) {
                $updateRej = DB::connection("mysql_sb")->table("output_rejects")->where("id", $muRej->id)->update([
                    "created_by" => $muRej->plan_user_id
                ]);

                if ($updateRej) {
                    array_push($success, [$muRej->id, "change output user defect"]);
                } else {
                    array_push($fails, [$muRej->id, "change output user defect"]);
                }
            }
        }

        Log::channel('missUserOutput')->info([
            "Repair User Output",
            "By ".(Auth::user() ? Auth::user()->id." ".Auth::user()->username : "System"),
            "Total Data ".count($success),
            "Success" => $success,
            "Fails" => $fails,
            "Unavailable" => $unavailable
        ]);

        return array(
            'status' => 200,
            'message' => (count($success) > 0 ? 'Berhasil mengubah '.count($success).' data </br>': '').' '.(count($unavailable) > 0 ? 'Tidak dapat menemukan '.count($unavailable).' data </br>': '').' '.(count($fails) > 0 ? 'Gagal mengubah '.count($fails).' data </br>': ''),
            'redirect' => '',
            'table' => '',
            'additional' => [],
        );
    }

    // public function missMasterPlan() {
    //     ini_set("max_execution_time", 3600);

    //     // Rft
    //     $masterPlan = collect(DB::connection("mysql_sb")->select("
    //         SELECT
    //             output.id,
    //             output.plan_id,
    //             output.plan_color,
    //             output.plan_act_costing_id,
    //             actual.id as act_plan_id,
    //             actual.color as act_color,
    //             actual.id_ws as act_act_costing_id,
    //             output.actual_color as color,
    //             output.size,
    //             output.dest
    //         FROM
    //         (
    //             SELECT
    //                 output_rfts.id,
    //                 master_plan.id plan_id,
    //                 master_plan.color plan_color,
    //                 master_plan.id_ws plan_act_costing_id,
    //                 TRIM(so_det.color) actual_color,
    //                 act_costing.id actual_act_costing_id,
    //                 so_det.size,
    //                 so_det.dest,
    //                 userpassword.username line,
    //                 COALESCE(master_plan.tgl_plan, DATE(output_rfts.updated_at)) as tgl_plan
    //             FROM
    //                 output_rfts
    //                 LEFT JOIN user_sb_wip on user_sb_wip.id = output_rfts.created_by
    //                 LEFT JOIN userpassword on userpassword.line_id = user_sb_wip.line_id
    //                 LEFT JOIN so_det ON so_det.id = output_rfts.so_det_id
    //                 LEFT JOIN so ON so.id = so_det.id_so
    //                 LEFT JOIN act_costing ON act_costing.id = so.id_cost
    //                 LEFT JOIN master_plan on master_plan.id = output_rfts.master_plan_id
    //             WHERE
    //                 output_rfts.updated_at BETWEEN '".date("Y-m-d", strtotime(date("Y-m-d")." - 30 days"))." 00:00:00' AND '".date("Y-m-d")." 23:59:59'
    //                 and (master_plan.id_ws != act_costing.id OR master_plan.color != so_det.color OR master_plan.id is null)
    //             GROUP BY
    //                 output_rfts.id
    //         ) output
    //         LEFT JOIN master_plan actual on
    //             actual.id_ws = output.actual_act_costing_id AND
    //             actual.color = output.actual_color and
    //             actual.sewing_line = output.line and
    //             actual.tgl_plan = output.tgl_plan
    //         WHERE
    //             actual.id IS NULL OR output.plan_id is null OR actual.id != output.plan_id
    //         GROUP BY
    //             output.id
    //     "));

    //     // Defect
    //     $masterPlanDef = collect(DB::connection("mysql_sb")->select("
    //         SELECT
    //             output.id,
    //             output.plan_id,
    //             output.plan_color,
    //             output.plan_act_costing_id,
    //             actual.id as act_plan_id,
    //             actual.color as act_color,
    //             actual.id_ws as act_act_costing_id,
    //             output.actual_color as color,
    //             output.size,
    //             output.dest
    //         FROM
    //         (
    //             SELECT
    //                 output_defects.id,
    //                 master_plan.id plan_id,
    //                 master_plan.color plan_color,
    //                 master_plan.id_ws plan_act_costing_id,
    //                 so_det.color actual_color,
    //                 act_costing.id actual_act_costing_id,
    //                 so_det.size,
    //                 so_det.dest,
    //                 userpassword.username line,
    //                 COALESCE(master_plan.tgl_plan, DATE(output_defects.updated_at)) as tgl_plan
    //             FROM
    //                 output_defects
    //                 LEFT JOIN user_sb_wip on user_sb_wip.id = output_defects.created_by
    //                 LEFT JOIN userpassword on userpassword.line_id = user_sb_wip.line_id
    //                 LEFT JOIN so_det ON so_det.id = output_defects.so_det_id
    //                 LEFT JOIN so ON so.id = so_det.id_so
    //                 LEFT JOIN act_costing ON act_costing.id = so.id_cost
    //                 LEFT JOIN master_plan on master_plan.id = output_defects.master_plan_id
    //             WHERE
    //                 output_defects.updated_at BETWEEN '".date("Y-m-d", strtotime(date("Y-m-d")." - 30 days"))." 00:00:00' AND '".date("Y-m-d")." 23:59:59'
    //                 and (master_plan.id_ws != act_costing.id OR master_plan.color != so_det.color OR master_plan.id is null)
    //             GROUP BY
    //                 output_defects.id
    //         ) output
    //         LEFT JOIN master_plan actual on
    //             actual.id_ws = output.actual_act_costing_id AND
    //             actual.color = output.actual_color and
    //             actual.sewing_line = output.line and
    //             actual.tgl_plan = output.tgl_plan
    //         WHERE
    //             actual.id IS NULL OR output.plan_id is null OR actual.id != output.plan_id
    //         GROUP BY
    //             output.id
    //     "));

    //     // Reject
    //     $masterPlanRej = collect(DB::connection("mysql_sb")->select("
    //         SELECT
    //             output.id,
    //             output.plan_id,
    //             output.plan_color,
    //             output.plan_act_costing_id,
    //             actual.id as act_plan_id,
    //             actual.color as act_color,
    //             actual.id_ws as act_act_costing_id,
    //             output.actual_color as color,
    //             output.size,
    //             output.dest
    //         FROM
    //         (
    //             SELECT
    //                 output_rejects.id,
    //                 master_plan.id plan_id,
    //                 master_plan.color plan_color,
    //                 master_plan.id_ws plan_act_costing_id,
    //                 so_det.color actual_color,
    //                 act_costing.id actual_act_costing_id,
    //                 so_det.size,
    //                 so_det.dest,
    //                 userpassword.username line,
    //                 COALESCE(master_plan.tgl_plan, DATE(output_rejects.updated_at)) as tgl_plan
    //             FROM
    //                 output_rejects
    //                 LEFT JOIN user_sb_wip on user_sb_wip.id = output_rejects.created_by
    //                 LEFT JOIN userpassword on userpassword.line_id = user_sb_wip.line_id
    //                 LEFT JOIN so_det ON so_det.id = output_rejects.so_det_id
    //                 LEFT JOIN so ON so.id = so_det.id_so
    //                 LEFT JOIN act_costing ON act_costing.id = so.id_cost
    //                 LEFT JOIN master_plan on master_plan.id = output_rejects.master_plan_id
    //             WHERE
    //                 output_rejects.updated_at BETWEEN '".date("Y-m-d", strtotime(date("Y-m-d")." - 30 days"))." 00:00:00' AND '".date("Y-m-d")." 23:59:59'
    //                 and (master_plan.id_ws != act_costing.id OR master_plan.color != so_det.color OR master_plan.id is null)
    //             GROUP BY
    //                 output_rejects.id
    //         ) output
    //         LEFT JOIN master_plan actual on
    //             actual.id_ws = output.actual_act_costing_id AND
    //             actual.color = output.actual_color and
    //             actual.sewing_line = output.line and
    //             actual.tgl_plan = output.tgl_plan
    //         WHERE
    //             actual.id IS NULL OR output.plan_id is null OR actual.id != output.plan_id
    //         GROUP BY
    //             output.id
    //     "));

    //     if (($masterPlan->count() + $masterPlanDef->count() + $masterPlanRej->count()) < 1) {
    //         return array(
    //             'status' => 400,
    //             'message' => 'Tidak ada master plan yang miss',
    //             'redirect' => '',
    //             'table' => '',
    //             'additional' => [],
    //         );
    //     }

    //     $success = [];
    //     $fails = [];
    //     $unavailable = [];

    //     // RFT
    //     foreach ($masterPlan as $mp) {
    //         $soDet = DB::connection("mysql_sb")->table("so_det")->select("so_det.id")->leftJoin("so", "so.id", "=", "so_det.id_so")->leftJoin("act_costing", "act_costing.id", "=", "so.id_cost")->where("act_costing.id", $mp->plan_act_costing_id)->where("so_det.color", $mp->plan_color)->where("so_det.size", $mp->size)->where("so_det.dest", $mp->dest)->first();

    //         if (!$soDet) {
    //             $soDet = DB::connection("mysql_sb")->table("so_det")->select("so_det.id")->leftJoin("so", "so.id", "=", "so_det.id_so")->leftJoin("act_costing", "act_costing.id", "=", "so.id_cost")->where("act_costing.id", $mp->plan_act_costing_id)->where("so_det.color", $mp->plan_color)->where("so_det.size", $mp->size)->first();
    //         }

    //         if ($soDet) {
    //             // Update Origin
    //             $rft = Rft::where("id", $mp->id)->first();

    //             if ($rft) {
    //                 $rft->timestamps = false;
    //                 $rft->so_det_id = $soDet->id;
    //                 $rft->save();

    //                 $yearSequence = YearSequence::where("id_year_sequence", $rft->kode_numbering)->update(["so_det_id" => $rft->so_det_id]);

    //                 if ($yearSequence) {
    //                     array_push($success, [$mp, "change output origin"]);
    //                 }
    //             } else {
    //                 array_push($fails, [$mp, "change output origin"]);
    //             }
    //         } else {
    //             if ($mp->act_plan_id) {
    //                 // Update Master Plan
    //                 $updateRft = DB::connection("mysql_sb")->table("output_rfts")->where("id", $mp->id)->update([
    //                     "master_plan_id" => $mp->act_plan_id,
    //                 ]);

    //                 if ($updateRft) {
    //                     array_push($success, [$mp, "change output master plan"]);
    //                 } else {
    //                     array_push($fails, [$mp, "change output master plan"]);
    //                 }
    //             }
    //         }
    //     }

    //     // Defect
    //     foreach ($masterPlanDef as $mpDef) {
    //         $soDet = DB::connection("mysql_sb")->table("so_det")->select("so_det.id")->leftJoin("so", "so.id", "=", "so_det.id_so")->leftJoin("act_costing", "act_costing.id", "=", "so.id_cost")->where("act_costing.id", $mpDef->plan_act_costing_id)->where("so_det.color", $mpDef->plan_color)->where("so_det.size", $mpDef->size)->where("so_det.dest", $mpDef->dest)->first();

    //         if (!$soDet) {
    //             $soDet = DB::connection("mysql_sb")->table("so_det")->select("so_det.id")->leftJoin("so", "so.id", "=", "so_det.id_so")->leftJoin("act_costing", "act_costing.id", "=", "so.id_cost")->where("act_costing.id", $mpDef->plan_act_costing_id)->where("so_det.color", $mpDef->plan_color)->where("so_det.size", $mpDef->size)->first();
    //         }

    //         if ($soDet) {
    //             // Update Origin
    //             $defect = Defect::where("id", $mpDef->id)->first();

    //             if ($defect) {
    //                 $defect->timestamps = false;
    //                 $defect->so_det_id = $soDet->id;
    //                 $defect->save();

    //                 $yearSequence = YearSequence::where("id_year_sequence", $defect->kode_numbering)->update(["so_det_id" => $defect->so_det_id]);

    //                 if ($yearSequence) {
    //                     array_push($success, [$mpDef, "change output origin defect"]);
    //                 }
    //             } else {
    //                 array_push($fails, [$mpDef, "change output origin defect"]);
    //             }
    //         } else {
    //             if ($mpDef->act_plan_id) {
    //                 // Update Master Plan
    //                 $updateDefect = DB::connection("mysql_sb")->table("output_defects")->where("id", $mpDef->id)->update([
    //                     "master_plan_id" => $mpDef->act_plan_id,
    //                 ]);

    //                 if ($updateDefect) {
    //                     array_push($success, [$mpDef, "change output master plan defect"]);
    //                 } else {
    //                     array_push($fails, [$mpDef, "change output master plan defect"]);
    //                 }
    //             }
    //         }
    //     }

    //     // Reject
    //     foreach ($masterPlanRej as $mpRej) {
    //         $soDet = DB::connection("mysql_sb")->table("so_det")->select("so_det.id")->leftJoin("so", "so.id", "=", "so_det.id_so")->leftJoin("act_costing", "act_costing.id", "=", "so.id_cost")->where("act_costing.id", $mpRej->plan_act_costing_id)->where("so_det.color", $mpRej->plan_color)->where("so_det.size", $mpRej->size)->where("so_det.dest", $mpRej->dest)->first();

    //         if (!$soDet) {
    //             $soDet = DB::connection("mysql_sb")->table("so_det")->select("so_det.id")->leftJoin("so", "so.id", "=", "so_det.id_so")->leftJoin("act_costing", "act_costing.id", "=", "so.id_cost")->where("act_costing.id", $mpRej->plan_act_costing_id)->where("so_det.color", $mpRej->plan_color)->where("so_det.size", $mpRej->size)->first();
    //         }

    //         if ($soDet) {
    //             // Update Origin
    //             $reject = Reject::where("id", $mpRej->id)->first();
    //             if ($reject) {
    //                 $reject->timestamps = false;
    //                 $reject->so_det_id = $soDet->id;
    //                 $reject->save();

    //                 $yearSequence = YearSequence::where("id_year_sequence", $reject->kode_numbering)->update(["so_det_id" => $reject->so_det_id]);

    //                 if ($yearSequence) {
    //                     array_push($success, [$mpRej, "change output origin reject"]);
    //                 }
    //             } else {
    //                 array_push($fails, [$mpRej, "change output origin reject"]);
    //             }
    //         } else {
    //             if ($mpRej->act_plan_id) {
    //                 // Update Master Plan
    //                 $updateReject = DB::connection("mysql_sb")->table("output_rejects")->where("id", $mpRej->id)->update([
    //                     "master_plan_id" => $mpRej->act_plan_id,
    //                 ]);

    //                 if ($updateReject) {
    //                     array_push($success, [$mpRej, "change output master plan reject"]);
    //                 } else {
    //                     array_push($fails, [$mpRej, "change output master plan reject"]);
    //                 }
    //             }
    //         }
    //     }

    //     Log::channel('missMasterPlanOutput')->info([
    //         "Repair Master Plan Missing Output",
    //         "By ".(Auth::user() ? Auth::user()->id." ".Auth::user()->username : "System"),
    //         "Total Data ".count($success),
    //         "Success" => $success,
    //         "Fails" => $fails,
    //         "Unavailable" => $unavailable
    //     ]);

    //     return array(
    //         'status' => 200,
    //         'message' => (count($success) > 0 ? 'Berhasil mengubah '.count($success).' data </br>': '').' '.(count($unavailable) > 0 ? 'Tidak dapat menemukan master plan '.count($unavailable).' data </br>': '').' '.(count($fails) > 0 ? 'Gagal mengubah '.count($fails).' data </br>': ''),
    //         'redirect' => '',
    //         'table' => '',
    //         'additional' => [],
    //     );
    // }

    public function missMasterPlan(Request $request, SewingService $sewingService) {
        $kodeNumbering = $request->kode_numbering ? $request->kode_numbering : null;
        $updateOrigin = isset($request->update_origin) && $request->update_origin === 'true';

        return $sewingService->missMasterPlan($kodeNumbering, $updateOrigin);
    }

    public function missRework() {
        ini_set("max_execution_time", 3600);

        // Get Defects with Missing Rework
        $defects = collect(DB::connection("mysql_sb")->select("select null as id, output_defects.id as defect_id, 'NORMAL' as status, output_defects.created_by, output_defects.created_at, output_defects.updated_at from output_defects left join output_reworks on output_reworks.defect_id = output_defects.id where output_reworks.id is null and defect_status = 'reworked'"));

        $defectArr = $defects->map(function ($item, $key) {
            return (array) $item;
        })->toArray();

        $storeToRework = Rework::insert($defectArr);

        // Get Reworks Data with Of Course Missing RFT
        $reworks = collect(DB::connection("mysql_sb")->select("select null as id, output_defects.master_plan_id, output_defects.so_det_id, 'REWORK' as status, output_reworks.id as rework_id, output_defects.created_by, output_reworks.created_at, output_reworks.updated_at, output_defects.kode_numbering, output_defects.kode_numbering no_cut_size from output_reworks left join output_defects on output_defects.id = output_reworks.defect_id left join output_rfts on output_rfts.rework_id = output_reworks.id where output_rfts.id is null"));

        if ($reworks->count() < 1) {
            return array(
                'status' => 400,
                'message' => 'Tidak ada rework yang hilang',
                'redirect' => '',
                'table' => '',
                'additional' => [],
            );
        }

        $reworkArr = $reworks->map(function ($item, $key) {
            return (array) $item;
        })->toArray();

        $storeToRft = Rft::insert($reworkArr);

        // Get Defects with Missing Rework Packing
        $defectsPacking = collect(DB::connection("mysql_sb")->select("select null as id, output_defects_packing.id as defect_id, 'NORMAL' as status, output_defects_packing.created_by, output_defects_packing.created_at, output_defects_packing.updated_at from output_defects_packing left join output_reworks_packing on output_reworks_packing.defect_id = output_defects_packing.id where output_reworks_packing.id is null and defect_status = 'reworked'"));

        $defectPackingArr = $defectsPacking->map(function ($item, $key) {
            return (array) $item;
        })->toArray();

        $storeToReworkPacking = ReworkPacking::insert($defectPackingArr);

        // Get Reworks Data with Of Course Missing RFT Packing
        $reworksPacking = collect(DB::connection("mysql_sb")->select("select null as id, output_defects_packing.master_plan_id, output_defects_packing.so_det_id, 'REWORK' as status, output_reworks_packing.id as rework_id, output_defects_packing.created_by, output_reworks_packing.created_at, output_reworks_packing.updated_at, output_defects_packing.kode_numbering, output_defects_packing.kode_numbering no_cut_size from output_reworks_packing left join output_defects_packing on output_defects_packing.id = output_reworks_packing.defect_id left join output_rfts_packing on output_rfts_packing.rework_id = output_reworks_packing.id where output_rfts_packing.id is null"));

        $reworkPackingArr = $reworksPacking->map(function ($item, $key) {
            return (array) $item;
        })->toArray();

        $storeToRftPacking = RftPacking::insert($reworkPackingArr);

        if ($storeToRework && $storeToRft) {
            Log::channel('missReworkOutput')->info([
                "Repair Defect->Rework->RFT Chain Data",
                "By ".(Auth::user() ? Auth::user()->id." ".Auth::user()->username : "System"),
                "Total Data ".count($defects)." - ".$defects,
                "Total Data Packing ".count($defectsPacking)." - ".$defectsPacking,
                $reworks
            ]);

            return array(
                'status' => 200,
                'message' => 'Berhasil memperbaiki <br> Data Defect = '.count($defects).' <br> Data Rework = '.count($reworks).'',
                'redirect' => '',
                'table' => '',
                'additional' => [],
            );
        }

        return array(
            'status' => 400,
            'message' => 'Terjadi kesalahan',
            'redirect' => '',
            'table' => '',
            'additional' => [],
        );
    }

    public function missReject() {
        ini_set("max_execution_time", 3600);

        // Get Defects with Missing Reject
        $defects = collect(DB::connection("mysql_sb")->select("select null as id, output_defects.master_plan_id, output_defects.so_det_id, 'NORMAL' as status, output_defects.id as defect_id, output_defects.defect_type_id as reject_type_id, output_defects.defect_area_id as reject_area_id, output_defects.defect_area_x as reject_area_x, output_defects.defect_area_y as reject_area_y, 'defect' as reject_status, output_defects.created_by, output_defects.created_at, output_defects.updated_at from output_defects left join output_rejects on output_rejects.defect_id = output_defects.id where output_rejects.id is null and defect_status = 'rejected'"));

        $defectArr = $defects->map(function ($item, $key) {
            return (array) $item;
        })->toArray();

        $storeToReject = Reject::insert($defectArr);

        // Get Defects with Missing Reject Packing
        $defectsPacking = collect(DB::connection("mysql_sb")->select("select null as id, output_defects.master_plan_id, output_defects.so_det_id, 'NORMAL' as status, output_defects.id as defect_id, output_defects.defect_type_id as reject_type_id, output_defects.defect_area_id as reject_area_id, output_defects.defect_area_x as reject_area_x, output_defects.defect_area_y as reject_area_y, 'defect' as reject_status, output_defects.created_by, output_defects.created_at, output_defects.updated_at from output_defects_packing as output_defects left join output_rejects_packing as output_rejects on output_rejects.defect_id = output_defects.id where output_rejects.id is null and defect_status = 'rejected'"));

        $defectPackingArr = $defectsPacking->map(function ($item, $key) {
            return (array) $item;
        })->toArray();

        $storeToRejectPacking = RejectPacking::insert($defectPackingArr);

        if ($storeToReject && $storeToRejectPacking) {
            Log::channel('missRejectOutput')->info([
                "Repair Defect->Reject Chain Data",
                "By ".(Auth::user() ? Auth::user()->id." ".Auth::user()->username : "System"),
                "Total Data ".count($defects)." - ".$defects,
                "Total Data Packing ".count($defectsPacking)." - ".$defectsPacking
            ]);

            return array(
                'status' => 200,
                'message' => 'Berhasil memperbaiki <br> Data Defect = '.count($defects).' <br>',
                'redirect' => '',
                'table' => '',
                'additional' => [],
            );
        }

        return array(
            'status' => 400,
            'message' => 'Terjadi kesalahan',
            'redirect' => '',
            'table' => '',
            'additional' => [],
        );
    }

    /**
     * Procedure rekap yang boleh dipanggil dari Sewing Tools.
     * key => [koneksi, nama procedure, label]
     */
    private const REFRESH_REKAP_PROCEDURES = [
        'mut_wip' => ['mysql_sb', 'get_mut_wip_tmp_new_1', 'Mutasi WIP (signalbit)'],
        'reject_out_rekap' => ['mysql', 'get_output_reject_out_rekap', 'Rekap Reject Out (laravel_nds)'],
    ];

    public function refreshRekap(Request $request) {
        $key = $request->input('procedure');

        if (!isset(self::REFRESH_REKAP_PROCEDURES[$key])) {
            return array(
                'status' => 400,
                'message' => 'Procedure tidak dikenal.',
                'additional' => [],
            );
        }

        [$connection, $procedure, $label] = self::REFRESH_REKAP_PROCEDURES[$key];

        // Procedure-nya lama, jangan sampai terputus di tengah karena timeout / user menutup halaman
        ignore_user_abort(true);
        set_time_limit(0);

        // Cegah procedure yang sama jalan bersamaan di DB bersama
        $lock = Cache::lock('sewing-refresh-rekap-'.$key, 3600);
        if (!$lock->get()) {
            return array(
                'status' => 400,
                'message' => $label.' sedang diproses oleh user lain. Silahkan coba lagi setelah selesai.',
                'additional' => [],
            );
        }

        $user = Auth::user() ? Auth::user()->id.' '.Auth::user()->username : 'System';
        $start = microtime(true);

        try {
            DB::connection($connection)->statement('CALL '.$procedure.'()');

            $duration = round(microtime(true) - $start, 1);
            Log::info('Sewing Tools refresh rekap', ['procedure' => $procedure, 'by' => $user, 'duration' => $duration]);

            return array(
                'status' => 200,
                'message' => $label.' berhasil diperbarui. <br> Durasi : '.$duration.' detik',
                'additional' => [],
            );
        } catch (\Throwable $e) {
            Log::error('Sewing Tools refresh rekap gagal', ['procedure' => $procedure, 'by' => $user, 'error' => $e->getMessage()]);

            return array(
                'status' => 400,
                'message' => $label.' gagal diperbarui : '.$e->getMessage(),
                'additional' => [],
            );
        } finally {
            $lock->release();
        }
    }

    public function fixRejectOutDetail() {
        ini_set("max_execution_time", 3600);

        // Cari reject_out_detail yang reject_out_id-nya null atau referensinya tidak ada
        $orphans = DB::connection("mysql_sb")->select("
            SELECT
                rod.id,
                rod.reject_in_id,
                rod.created_by,
                rod.created_by_username,
                DATE(rod.created_at) AS tgl,
                rod.created_at
            FROM output_reject_out_detail rod
            LEFT JOIN output_reject_out ro ON ro.id = rod.reject_out_id
            WHERE rod.reject_out_id IS NULL OR ro.id IS NULL
            ORDER BY rod.created_by, DATE(rod.created_at)
        ");

        if (empty($orphans)) {
            return [
                'status'     => 200,
                'message'    => 'Tidak ada Reject Out Detail yang perlu diperbaiki',
                'redirect'   => '',
                'additional' => [],
            ];
        }

        // Group by created_by + tgl untuk 1 RejectOut per user per hari
        $groups = collect($orphans)->groupBy(fn($r) => $r->created_by . '_' . $r->tgl);

        $totalFixed = 0;

        foreach ($groups as $key => $details) {
            $first = $details->first();

            // Generate no_transaksi: R{dmy}/{increment}
            $prefix  = 'R' . date('dmy', strtotime($first->tgl));
            $lastNum = DB::connection("mysql_sb")
                ->table("output_reject_out")
                ->selectRaw("MAX(CAST(SUBSTRING_INDEX(no_transaksi, '/', -1) AS UNSIGNED)) as max_id")
                ->whereRaw("SUBSTRING_INDEX(no_transaksi, '/', 1) LIKE ?", ['%' . $prefix . '%'])
                ->value('max_id');
            $nextNum      = ($lastNum ?? 0) + 1;
            $noTransaksi  = $prefix . '/' . sprintf('%05d', $nextNum);

            // Buat RejectOut header
            $rejectOutId = DB::connection("mysql_sb")->table("output_reject_out")->insertGetId([
                'tanggal'              => $first->tgl,
                'no_transaksi'         => $noTransaksi,
                'tujuan'               => 'gudang',
                'created_by'           => $first->created_by,
                'created_by_username'  => $first->created_by_username ?? '',
                'created_at'           => $first->created_at,
                'updated_at'           => now(),
            ]);

            // Update semua detail dalam group ke reject_out_id baru
            $detailIds = $details->pluck('id')->toArray();
            DB::connection("mysql_sb")
                ->table("output_reject_out_detail")
                ->whereIn("id", $detailIds)
                ->update(['reject_out_id' => $rejectOutId]);

            $totalFixed += count($detailIds);
        }

        Log::channel('missRejectOutput')->info([
            "Fix Missing Reject Out for Reject Out Detail",
            "By " . (Auth::user() ? Auth::user()->id . " " . Auth::user()->username : "System"),
            "Total Fixed: " . $totalFixed,
        ]);

        return [
            'status'     => 200,
            'message'    => "Berhasil memperbaiki <br> Reject Out Detail = {$totalFixed} record <br> Reject Out dibuat = " . $groups->count(),
            'redirect'   => '',
            'additional' => [],
        ];
    }

    public function missPackingPo(SewingService $sewingService) {
        ini_set("max_execution_time", 3600);

        $response = $sewingService->missPackingPo();

        return $response;
    }

    // DEPRECATED
    // public function restoreUndoPackingPoList(Request $request)
    // {
    //     try {
    //         $kodeNumbering = $request->input('kode_numbering');
    //         $currentUserId = Auth::user() ? Auth::user()->id : null;
    //         $currentUsername = Auth::user() ? Auth::user()->username : "System";
    //         dd($kodeNumbering);

    //         DB::connection('mysql_sb')->beginTransaction();

    //         $message = [];
    //         $undoPackingPos = UndoPackingPo::where('kode_numbering', $kodeNumbering)->get();

    //         if ($undoPackingPos->isEmpty()) {
    //             return response()->json([
    //                 'status' => 404,
    //                 'message' => 'No records found to restore for kode numbering: '.$kodeNumbering,
    //             ]);
    //         }

    //         foreach ($undoPackingPos as $undo) {
    //             switch ($undo->keterangan) {
    //                 case 'rft':
    //                     $rft = RftPackingPo::create([
    //                         'id'                    => $undo->output_rft_id,
    //                         'master_plan_id'        => $undo->master_plan_id,
    //                         'so_det_id'             => $undo->so_det_id,
    //                         'po_id'                 => $undo->po_id,
    //                         'kode_numbering'        => $undo->kode_numbering,
    //                         'alokasi'               => $undo->alokasi,
    //                         'created_by'            => $undo->created_by,
    //                         'created_by_username'   => $undo->created_by_username,
    //                         'created_by_line'       => $undo->created_by_line,
    //                         'created_at'            => $undo->created_at,
    //                         'updated_at'            => $undo->updated_at,
    //                     ]);
    //                     if ($undo->alokasi == "gudang stok") {
    //                         OutputGudangStok::create([
    //                             'packing_po_id' => $undo->output_rft_id,
    //                             'so_det_id' => $undo->so_det_id,
    //                             'kode_numbering' => $undo->kode_numbering,
    //                             'status' => 'in',
    //                         ]);
    //                     }
    //                     $message[] = "RFT Packing PO ".$kodeNumbering." (ID: ".$undo->output_rft_id.") restored.";
    //                     break;
    //                 case 'reject':
    //                     RftPackingPo::create([
    //                         'id'                => $undo->output_reject_id,
    //                         'master_plan_id'    => $undo->master_plan_id,
    //                         'so_det_id'         => $undo->so_det_id,
    //                         'kode_numbering'    => $undo->kode_numbering,
    //                         'reject_type_id'    => $undo->reject_type_id,
    //                         'reject_area_id'    => $undo->reject_area_id,
    //                         'reject_area_x'     => $undo->reject_area_x,
    //                         'reject_area_y'     => $undo->reject_area_y,
    //                         'created_by'        => $undo->created_by,
    //                         'created_at'        => $undo->created_at,
    //                         'updated_at'        => $undo->updated_at,
    //                     ]);
    //                     $message[] = "Reject Packing PO ".$kodeNumbering." (ID: ".$undo->output_reject_id.") restored.";
    //                     break;
    //             }
    //             $undo->delete();
    //         }

    //         DB::connection('mysql_sb')->commit();

    //         Log::channel('restorePackingPo')->info("Restore Packing PO request successfully processed for kode_numbering: ".$kodeNumbering." by user: ".$currentUsername.". Details: ".implode(", ", $message));

    //         return response()->json([
    //             'status' => 200,
    //             'message' => 'Restore request for '.$kodeNumbering.' processed successfully. '.(count($message) > 0 ? implode(". ", $message) : "No records found to restore."),
    //         ]);

    //     } catch (\Exception $e) {
    //         DB::connection('mysql_sb')->rollBack();
    //         Log::channel('restorePackingPo')->error("Error processing restore Packing PO request: ".$e->getMessage()." for kode_numbering: ".$request->input('kode_numbering')." by user: ".(Auth::user() ? Auth::user()->username : "System"));
    //         return response()->json([
    //             'status' => 500,
    //             'message' => 'Failed to process restore request: '.$e->getMessage(),
    //         ]);
    //     }
    // }

    public function restoreUndoPackingPoList(Request $request)
    {
        $ids = addQuotesAround($request->id);
        $department = 'packing_po';

        if ($ids) {
            $restoreData = UndoPackingPo::selectRaw("*, output_undo_packing_po.id as undo_id, master_plan.cancel as plan_cancel, ".$this->restorePlanMismatchSelect("output_undo_packing_po"))->leftJoin("master_plan", "master_plan.id", "=", "output_undo_packing_po.master_plan_id")->whereRaw("output_undo_packing_po.id in (".$ids.")")->get();

            // Master Plan Cancel
            if ($restoreData->contains(fn ($restore) => $restore->plan_cancel == 'Y')) {
                return response()->json([
                    'status' => 400,
                    'message' => 'Data tidak dapat direstore karena master plan sudah di-cancel.',
                ], 400);
            }

            // Master Plan tidak sesuai WS / warna output
            if ($mismatchMessage = $this->restorePlanMismatchMessage($restoreData)) {
                return response()->json([
                    'status' => 400,
                    'message' => $mismatchMessage,
                ], 400);
            }

            $rft = [];
            $rftNds = [];
            $defect = [];
            $rework = [];
            $reject = [];
            $gudangStok = [];
            $deleteUndoIds = [];

            foreach ($restoreData as $restore) {
                $restore = $this->normalizePackingPoUndo($restore);

                // Data undo lama menyimpan id packing po di output_id
                $packingPoId = $restore->output_rft_id ? $restore->output_rft_id : $restore->output_id;

                // RFT
                if ($packingPoId && $restore->keterangan == "rft") {
                    array_push($rft, [
                        "id" => $packingPoId,
                        "master_plan_id" => $restore->master_plan_id,
                        "so_det_id" => $restore->so_det_id,
                        "po_id" => $restore->po_id,
                        'status' => 'NORMAL',
                        "kode_numbering" => $restore->kode_numbering,
                        "no_cut_size" => $restore->kode_numbering,
                        "alokasi" => $restore->alokasi,
                        "created_by" => $restore->created_by,
                        "created_by_username" => $restore->created_by_username,
                        "created_by_line" => $restore->created_by_line,
                        "created_at" => $restore->created_at,
                        "updated_at" => $restore->updated_at,
                    ]);

                    if ($restore->alokasi == "gudang stok") {
                        array_push($gudangStok, [
                            "kode_numbering" => $restore->kode_numbering,
                            "so_det_id" => $restore->so_det_id,
                            "packing_po_id" => $packingPoId,
                            "created_by" => $restore->created_by,
                            "created_by_username" => $restore->created_by_username,
                            "created_by_line" => $restore->created_by_line,
                            "created_at" => $restore->created_at,
                            "updated_at" => $restore->updated_at,
                        ]);
                    }

                    array_push($deleteUndoIds, $restore->undo_id);
                }

                // REJECT : dikembalikan ke output_rfts_packing_po (type reject)
                if ($restore->output_reject_id) {
                    array_push($reject, $this->packingPoRejectRestoreRow($restore));

                    array_push($deleteUndoIds, $restore->undo_id);
                }
            }

            if (count($rft) > 0) {
                RftPackingPo::insert($rft);

                if (count($gudangStok) > 0) {
                    OutputGudangStok::insert($gudangStok);
                }
            }

            if (count($reject) > 0) {
                RftPackingPo::insert($reject);
            }

            // Log restore
            $this->logRestoreHistory($restoreData, $deleteUndoIds, $department);

            if (count($deleteUndoIds) > 0) {
                UndoPackingPo::whereIn("id", $deleteUndoIds)->delete();
            }

            return array("rft" => $rft, "defect" => $defect, "reject" => $reject, "rework" => $rework);
        }
    }

    public function checkOutputDetail() {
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

        return view("sewing.tools.check-output-detail", ["buyers" => $buyers, "orders" => $orders, "lines" => $lines, "defectTypes" => $defectTypes, "page" => "dashboard-sewing-eff"]);
    }

    public function checkOutputDetailList(Request $request) {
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
        if ($request->kode && strlen($request->kode) > 0) {
            $kodeList = addQuotesAround($request->kode);

            $kodeFilterYs = " and ys.id_year_sequence in (".$kodeList.")";
            $kodeFilterOutput = " and kode_numbering in (".$kodeList.")";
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

        ini_set("max_execution_time", 3600);

        $outputList = DB::connection("mysql_sb")->table(DB::raw("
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
                output_packing.allocation as allocation_output_packing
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
                        '-'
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
                        '-'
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
            ");

        return Datatables::queryBuilder($outputList)->toJson();
    }

    // public function checkOutputDetailExportOld(Request $request) {
    //     $buyerFilterYs = "";
    //     $buyerFilterOutput = "";
    //     if ($request->buyer) {
    //         $buyerFilterYs = " and msb.buyer = '".$request->buyer."'";
    //         $buyerFilterOutput = " and mastersupplier.Supplier = '".$request->buyer."'";
    //     }

    //     $wsFilterYs = "";
    //     $wsFilterOutput = "";
    //     if ($request->ws) {
    //         $wsFilterYs = " and msb.id_act_cost = '".$request->ws."'";
    //         $wsFilterOutput = " and act_costing.id = '".$request->ws."'";
    //     }

    //     $styleFilterYs = "";
    //     $styleFilterOutput = "";
    //     if ($request->style) {
    //         $styleFilterYs = " and msb.styleno = '".$request->style."'";
    //         $styleFilterOutput = " and act_costing.styleno = '".$request->style."'";
    //     }

    //     $colorFilterYs = "";
    //     $colorFilterOutput = "";
    //     if ($request->color) {
    //         $colorFilterYs = " and msb.color = '".$request->color."'";
    //         $colorFilterOutput = " and so_det.color = '".$request->color."'";
    //     }

    //     $sizeFilterYs = "";
    //     $sizeFilterOutput = "";
    //     if ($request->size && count($request->size) > 0) {
    //         $sizeList = addQuotesAround(implode("\n", $request->size));

    //         $sizeFilterYs = " and msb.id_so_det in (".$sizeList.")";
    //         $sizeFilterOutput = " and so_det.id in (".$sizeList.")";
    //     }

    //     $kodeFilterYs = "";
    //     $kodeFilterOutput = "";
    //     if ($request->kode && strlen($request->kode) > 0) {
    //         $kodeList = addQuotesAround($request->kode);

    //         $kodeFilterYs = " and ys.id_year_sequence in (".$kodeList.")";
    //         $kodeFilterOutput = " and kode_numbering in (".$kodeList.")";
    //     }

    //     $additionalFilter = "";

    //     $tglLoading = "";
    //     if ($request->tanggal_loading_awal) {
    //         $tglLoading .= " and COALESCE(loading.tanggal_loading, loading_bk.tanggal_loading) >= '".$request->tanggal_loading_awal."'";
    //     }

    //     if ($request->tanggal_loading_akhir) {
    //         $tglLoading .= " and COALESCE(loading.tanggal_loading, loading_bk.tanggal_loading)<= '".$request->tanggal_loading_akhir."'";
    //     }

    //     $lineLoading = "";
    //     if ($request->line_loading) {
    //         $lineLoading = " and COALESCE(loading.nama_line, loading_bk.nama_line) = '".$request->line_loading."'";
    //     }

    //     $tglPlan = "";
    //     if ($request->tanggal_plan_awal || $request->tanggal_plan_akhir) {
    //         if ($request->tanggal_plan_awal) {
    //             $tglPlan .= " and master_plan.tgl_plan >= '".$request->tanggal_plan_awal."'";
    //         }
    //         if ($request->tanggal_plan_akhir) {
    //             $tglPlan .= " and master_plan.tgl_plan <= '".$request->tanggal_plan_akhir."'";
    //         }
    //         $additionalFilter .= "output.kode_numbering is not null";
    //     }

    //     // Sewing/Packing
    //     $tglOutput = "";
    //     $tglDefect = "";
    //     $tglReject = "";
    //     if ($request->tanggal_output_awal || $request->tanggal_output_akhir) {
    //         $tglAwalOutput = $request->tanggal_output_awal ? $request->tanggal_output_awal : date("Y-m-d");
    //         $tglAkhirOutput = $request->tanggal_output_akhir ? $request->tanggal_output_akhir : date("Y-m-d");

    //         $tglOutput = " and output_rfts.updated_at between '".$tglAwalOutput." 00:00:00' and '".$tglAkhirOutput." 23:59:59'";
    //         $tglDefect = " and output_defects.updated_at between '".$tglAwalOutput." 00:00:00' and '".$tglAkhirOutput." 23:59:59'";
    //         $tglReject = " and output_rejects.updated_at between '".$tglAwalOutput." 00:00:00' and '".$tglAkhirOutput." 23:59:59'";

    //         $additionalFilter .= " and output.tgl is not null";
    //     }

    //     $tglOutputPck = "";
    //     $tglDefectPck = "";
    //     $tglRejectPck = "";
    //     if ($request->tanggal_packing_awal || $request->tanggal_packing_akhir) {
    //         $tglAwalPacking = $request->tanggal_packing_awal ? $request->tanggal_packing_awal : date("Y-m-d");
    //         $tglAkhirPacking = $request->tanggal_packing_akhir ? $request->tanggal_packing_akhir : date("Y-m-d");

    //         $tglOutputPck = " and output_rfts.updated_at between '".$tglAwalPacking." 00:00:00' and '".$tglAkhirPacking." 23:59:59'";
    //         $tglDefectPck = " and output_defects.updated_at between '".$tglAwalPacking." 00:00:00' and '".$tglAkhirPacking." 23:59:59'";
    //         $tglRejectPck = " and output_rejects.updated_at between '".$tglAwalPacking." 00:00:00' and '".$tglAkhirPacking." 23:59:59'";

    //         $additionalFilter .= " and output_packing.tgl is not null";
    //     }

    //     // Sewing
    //     $lineOutput = "";
    //     if ($request->line_output) {
    //         $lineOutput = " and userpassword.username = '".$request->line_output."'";
    //         $additionalFilter .= " and output.line is not null";
    //     }

    //     $statusOutput = "";
    //     if ($request->status_output && count($request->status_output) > 0) {
    //         $statusList = addQuotesAround(implode("\n", $request->status_output));

    //         $statusOutput = " and output.status in (".$statusList.")";
    //     }

    //     $defectOutput = "";
    //     if ($request->defect_output && count($request->defect_output) > 0) {
    //         $defectList = addQuotesAround(implode("\n", $request->defect_output));

    //         $defectOutput = " and output_defect_types.id in (".$defectList.")";
    //         $additionalFilter .= " and output.defect_type is not null";
    //     }

    //     $allocationOutput = "";
    //     if ($request->allocation_output && count($request->allocation_output) > 0) {
    //         $allocationList = addQuotesAround(implode("\n", $request->allocation_output));

    //         $allocationOutput = " and output_defect_types.allocation in (".$allocationList.")";
    //         $additionalFilter .= " and output.allocation is not null";
    //     }

    //     // Packing
    //     $linePacking = "";
    //     if ($request->line_packing) {
    //         $linePacking = " and userpassword.username = '".$request->line_packing."'";
    //         $additionalFilter .= " and output_packing.line is not null";
    //     }

    //     $statusPacking = "";
    //     if ($request->status_packing && count($request->status_packing) > 0) {
    //         $statusList = addQuotesAround(implode("\n", $request->status_packing));

    //         $statusPacking = " and output_packing.status in (".$statusList.")";
    //     }

    //     $defectPacking = "";
    //     if ($request->defect_packing && count($request->defect_packing) > 0) {
    //         $defectList = addQuotesAround(implode("\n", $request->defect_packing));

    //         $defectPacking = " and output_defect_types.id in (".$defectList.")";
    //         $additionalFilter .= " and output_packing.defect_type is not null";
    //     }

    //     $allocationPacking = "";
    //     if ($request->allocation_packing && count($request->allocation_packing) > 0) {
    //         $allocationList = addQuotesAround(implode("\n", $request->allocation_packing));

    //         $allocationPacking = " and output_defect_types.allocation in (".$allocationList.")";
    //         $additionalFilter .= " and output_packing.allocation is not null";
    //     }

    //     // Cross-line loading
    //     $crossLineLoading = "";
    //     if ($request->crossline_loading) {
    //         $crossLineLoading = " and output.line != COALESCE(loading.nama_line, loading_bk.nama_line)";
    //         $additionalFilter .= " and output.line is not null and COALESCE(loading.nama_line, loading_bk.nama_line) is not null";
    //     }

    //     // Cross-line output
    //     $crossLineOutput = "";
    //     if ($request->crossline_output) {
    //         $crossLineOutput = " and output.line != output_packing.line";
    //         $additionalFilter .= " and output.line is not null and output_packing.line is not null";
    //     }

    //     // Missmatch
    //     $missmatchOutput = "";
    //     $missmatchDefect = "";
    //     $missmatchReject = "";
    //     if ($request->missmatch_code) {
    //         $missmatchOutput = " and output_rfts.kode_numbering != output_rfts.no_cut_size";
    //         $missmatchDefect = " and output_defects.kode_numbering != output_defects.no_cut_size";
    //         $missmatchReject = " and output_rejects.kode_numbering != output_rejects.no_cut_size";
    //         $additionalFilter .= " and output.kode_numbering is not null";
    //     }

    //     // Missmatch
    //     $missmatchOutputPck = "";
    //     $missmatchDefectPck = "";
    //     $missmatchRejectPck = "";
    //     if ($request->missmatch_code_packing) {
    //         $missmatchOutputPck = " and output_rfts.kode_numbering != output_rfts.no_cut_size";
    //         $missmatchDefectPck = " and output_defects.kode_numbering != output_defects.no_cut_size";
    //         $missmatchRejectPck = " and output_rejects.kode_numbering != output_rejects.no_cut_size";
    //         $additionalFilter .= " and output_packing.kode_numbering is not null";
    //     }

    //     // Backdate
    //     $backDateOutput = "";
    //     $backDateDefect = "";
    //     $backDateReject = "";
    //     if ($request->back_date) {
    //         $backDateOutput = " and DATE(output_rfts.updated_at) != master_plan.tgl_plan";
    //         $backDateDefect = " and DATE(output_defects.updated_at) != master_plan.tgl_plan";
    //         $backDateReject = " and DATE(output_rejects.updated_at) != master_plan.tgl_plan";
    //         $additionalFilter .= " and output.tgl is not null";
    //     }

    //     // Backdate
    //     $backDateOutputPck = "";
    //     $backDateDefectPck = "";
    //     $backDateRejectPck = "";
    //     if ($request->back_date_packing) {
    //         $backDateOutputPck = " and DATE(output_rfts.updated_at) != master_plan.tgl_plan";
    //         $backDateDefectPck = " and DATE(output_defects.updated_at) != master_plan.tgl_plan";
    //         $backDateRejectPck = " and DATE(output_rejects.updated_at) != master_plan.tgl_plan";
    //         $additionalFilter .= " and output_packing.tgl is not null";
    //     }

    //     $filterYs = $buyerFilterYs."
    //                 ".$wsFilterYs."
    //                 ".$styleFilterYs."
    //                 ".$colorFilterYs."
    //                 ".$sizeFilterYs."
    //                 ".$kodeFilterYs;

    //     $filterDefectOutput = $tglPlan."
    //                 ".$tglDefect."
    //                 ".$backDateDefect."
    //                 ".$buyerFilterOutput."
    //                 ".$wsFilterOutput."
    //                 ".$styleFilterOutput."
    //                 ".$colorFilterOutput."
    //                 ".$sizeFilterOutput."
    //                 ".$kodeFilterOutput."
    //                 ".$lineOutput."
    //                 ".$defectOutput."
    //                 ".$allocationOutput."
    //                 ".$missmatchDefect."
    //                 ".$backDateDefect;

    //     $filterRftOutput = $tglPlan."
    //                 ".$tglOutput."
    //                 ".$buyerFilterOutput."
    //                 ".$wsFilterOutput."
    //                 ".$styleFilterOutput."
    //                 ".$colorFilterOutput."
    //                 ".$sizeFilterOutput."
    //                 ".$kodeFilterOutput."
    //                 ".$lineOutput."
    //                 ".$missmatchOutput."
    //                 ".$backDateOutput;

    //     $filterRejectOutput = $tglPlan."
    //                 ".$tglReject."
    //                 ".$buyerFilterOutput."
    //                 ".$wsFilterOutput."
    //                 ".$styleFilterOutput."
    //                 ".$colorFilterOutput."
    //                 ".$sizeFilterOutput."
    //                 ".$kodeFilterOutput."
    //                 ".$lineOutput."
    //                 ".$defectOutput."
    //                 ".$allocationOutput."
    //                 ".$missmatchReject."
    //                 ".$backDateReject;

    //     $filterDefectPck = $tglPlan."
    //                 ".$tglDefectPck."
    //                 ".$buyerFilterOutput."
    //                 ".$wsFilterOutput."
    //                 ".$styleFilterOutput."
    //                 ".$colorFilterOutput."
    //                 ".$sizeFilterOutput."
    //                 ".$kodeFilterOutput."
    //                 ".$lineOutput."
    //                 ".$linePacking."
    //                 ".$defectPacking."
    //                 ".$allocationPacking."
    //                 ".$missmatchDefectPck."
    //                 ".$backDateDefectPck;

    //     $filterRftPck = $tglPlan."
    //                 ".$tglOutputPck."
    //                 ".$buyerFilterOutput."
    //                 ".$wsFilterOutput."
    //                 ".$styleFilterOutput."
    //                 ".$colorFilterOutput."
    //                 ".$sizeFilterOutput."
    //                 ".$kodeFilterOutput."
    //                 ".$lineOutput."
    //                 ".$linePacking."
    //                 ".$missmatchOutputPck."
    //                 ".$backDateOutputPck;

    //     $filterRejectPck = $tglPlan."
    //                 ".$tglRejectPck."
    //                 ".$buyerFilterOutput."
    //                 ".$wsFilterOutput."
    //                 ".$styleFilterOutput."
    //                 ".$colorFilterOutput."
    //                 ".$sizeFilterOutput."
    //                 ".$kodeFilterOutput."
    //                 ".$lineOutput."
    //                 ".$linePacking."
    //                 ".$defectPacking."
    //                 ".$allocationPacking."
    //                 ".$missmatchRejectPck."
    //                 ".$backDateRejectPck;

    //     // Callback
    //     $callbackFilterYs = "";
    //     if (!trim(str_replace("\n", "", $filterYs)) && !trim(str_replace("\n", "", $filterDefectOutput)) && !trim(str_replace("\n", "", $filterRftOutput)) && !trim(str_replace("\n", "", $filterRejectOutput)) && !trim(str_replace("\n", "", $filterDefectPck)) && !trim(str_replace("\n", "", $filterRftPck)) && !trim(str_replace("\n", "", $filterRejectPck))) {
    //         $callbackFilterYs = " and DATE(ys.updated_at) > CURRENT_DATE()";
    //     }

    //     $callbackFilterOutput = "";
    //     if (!trim(str_replace("\n", "", $filterRftOutput)) && !trim(str_replace("\n", "", $filterDefectOutput)) && !trim(str_replace("\n", "", $filterRejectOutput))) {
    //         $callbackFilterOutput = " and master_plan.tgl_plan > CURRENT_DATE()";
    //     }

    //     $callbackFilterPacking = "";
    //     if (!trim(str_replace("\n", "", $filterRftPck)) && !trim(str_replace("\n", "", $filterDefectPck)) && !trim(str_replace("\n", "", $filterRejectPck))) {
    //         $callbackFilterPacking = " and master_plan.tgl_plan > CURRENT_DATE()";
    //     }

    //     $outputQuery = DB::connection("mysql_sb")->select("
    //         SELECT
    //             DISTINCT kode_numbering
    //         FROM (
    //             -- Output defects
    //             SELECT
    //                 output_defects.kode_numbering
    //             FROM output_defects
    //                 LEFT JOIN master_plan ON master_plan.id = output_defects.master_plan_id
    //                 LEFT JOIN so_det ON so_det.id = output_defects.so_det_id
    //                 LEFT JOIN so ON so.id = so_det.id_so
    //                 LEFT JOIN act_costing ON act_costing.id = so.id_cost
    //                 LEFT JOIN mastersupplier ON mastersupplier.Id_Supplier = act_costing.id_buyer
    //                 LEFT JOIN user_sb_wip ON user_sb_wip.id = output_defects.created_by
    //                 LEFT JOIN userpassword ON userpassword.line_id = user_sb_wip.line_id
    //                 LEFT JOIN output_defect_types ON output_defect_types.id = output_defects.defect_type_id
    //             WHERE
    //                 output_defects.id IS NOT NULL
    //                 {$filterDefectOutput}
    //                 {$callbackFilterOutput}

    //             UNION ALL

    //             -- Output RFT
    //             SELECT
    //                 output_rfts.kode_numbering
    //             FROM output_rfts
    //                 LEFT JOIN master_plan ON master_plan.id = output_rfts.master_plan_id
    //                 LEFT JOIN so_det ON so_det.id = output_rfts.so_det_id
    //                 LEFT JOIN so ON so.id = so_det.id_so
    //                 LEFT JOIN act_costing ON act_costing.id = so.id_cost
    //                 LEFT JOIN mastersupplier ON mastersupplier.Id_Supplier = act_costing.id_buyer
    //                 LEFT JOIN user_sb_wip ON user_sb_wip.id = output_rfts.created_by
    //                 LEFT JOIN userpassword ON userpassword.line_id = user_sb_wip.line_id
    //             WHERE
    //                 output_rfts.id IS NOT NULL
    //                 AND output_rfts.status = 'NORMAL'
    //                 {$filterRftOutput}
    //                 {$callbackFilterOutput}

    //             UNION ALL

    //             -- Output rejects
    //             SELECT
    //                 output_rejects.kode_numbering
    //             FROM output_rejects
    //                 LEFT JOIN master_plan ON master_plan.id = output_rejects.master_plan_id
    //                 LEFT JOIN so_det ON so_det.id = output_rejects.so_det_id
    //                 LEFT JOIN so ON so.id = so_det.id_so
    //                 LEFT JOIN act_costing ON act_costing.id = so.id_cost
    //                 LEFT JOIN mastersupplier ON mastersupplier.Id_Supplier = act_costing.id_buyer
    //                 LEFT JOIN user_sb_wip ON user_sb_wip.id = output_rejects.created_by
    //                 LEFT JOIN userpassword ON userpassword.line_id = user_sb_wip.line_id
    //                 LEFT JOIN output_defect_types ON output_defect_types.id = output_rejects.reject_type_id
    //             WHERE
    //                 output_rejects.reject_status = 'mati'
    //                 {$filterRejectOutput}
    //                 {$callbackFilterOutput}

    //             UNION ALL

    //             -- Output defects packing
    //             SELECT
    //                 output_defects.kode_numbering
    //             FROM output_defects_packing AS output_defects
    //                 LEFT JOIN master_plan ON master_plan.id = output_defects.master_plan_id
    //                 LEFT JOIN so_det ON so_det.id = output_defects.so_det_id
    //                 LEFT JOIN so ON so.id = so_det.id_so
    //                 LEFT JOIN act_costing ON act_costing.id = so.id_cost
    //                 LEFT JOIN mastersupplier ON mastersupplier.Id_Supplier = act_costing.id_buyer
    //                 LEFT JOIN userpassword ON userpassword.username = output_defects.created_by
    //                 LEFT JOIN output_defect_types ON output_defect_types.id = output_defects.defect_type_id
    //             WHERE
    //                 output_defects.id IS NOT NULL
    //                 {$filterDefectPck}
    //                 {$callbackFilterPacking}

    //             UNION ALL

    //             -- Output RFT packing
    //             SELECT
    //                 output_rfts.kode_numbering
    //             FROM output_rfts_packing AS output_rfts
    //                 LEFT JOIN master_plan ON master_plan.id = output_rfts.master_plan_id
    //                 LEFT JOIN so_det ON so_det.id = output_rfts.so_det_id
    //                 LEFT JOIN so ON so.id = so_det.id_so
    //                 LEFT JOIN act_costing ON act_costing.id = so.id_cost
    //                 LEFT JOIN mastersupplier ON mastersupplier.Id_Supplier = act_costing.id_buyer
    //                 LEFT JOIN userpassword ON userpassword.username = output_rfts.created_by
    //             WHERE
    //                 output_rfts.id IS NOT NULL
    //                 AND output_rfts.status = 'NORMAL'
    //                 {$filterRftPck}
    //                 {$callbackFilterPacking}

    //             UNION ALL

    //             -- Output rejects packing
    //             SELECT
    //                 output_rejects.kode_numbering
    //             FROM output_rejects_packing AS output_rejects
    //                 LEFT JOIN master_plan ON master_plan.id = output_rejects.master_plan_id
    //                 LEFT JOIN so_det ON so_det.id = output_rejects.so_det_id
    //                 LEFT JOIN so ON so.id = so_det.id_so
    //                 LEFT JOIN act_costing ON act_costing.id = so.id_cost
    //                 LEFT JOIN mastersupplier ON mastersupplier.Id_Supplier = act_costing.id_buyer
    //                 LEFT JOIN userpassword ON userpassword.username = output_rejects.created_by
    //                 LEFT JOIN output_defect_types ON output_defect_types.id = output_rejects.reject_type_id
    //             WHERE
    //                 output_rejects.reject_status = 'mati'
    //                 {$filterRejectPck}
    //                 {$callbackFilterPacking}
    //         ) AS kode_list
    //     ");

    //     $kodeList = "'none'";
    //     if (count($outputQuery) > 0) {
    //         $kodeList = addQuotesAround(implode("\n", array_column($outputQuery, 'kode_numbering')));
    //     }

    //     $outputList ="
    //         select
    //             COALESCE(output.kode_numbering, output_packing.kode_numbering, id_year_sequence) kode,
    //             COALESCE(output.Supplier, ys.buyer) buyer,
    //             COALESCE(output.ws, ys.ws) ws,
    //             COALESCE(output.styleno, ys.styleno) style,
    //             COALESCE(output.color, ys.color) color,
    //             COALESCE(output.size, ys.size) size,
    //             COALESCE(stk.id_qr_stocker, stk_bk.id_qr_stocker) as stocker,
    //             COALESCE(loading.nama_line, loading_bk.nama_line) as line_loading,
    //             COALESCE(loading.tanggal_loading, loading_bk.tanggal_loading) as tanggal_loading,
    //             output.tgl_plan tanggal_plan,
    //             output.tgl tanggal_output,
    //             output.line line_output,
    //             output.status status_output,
    //             output.defect_type as defect_output,
    //             output.allocation as allocation_output,
    //             output_packing.tgl tanggal_output_packing,
    //             output_packing.line line_output_packing,
    //             output_packing.status status_output_packing,
    //             output_packing.defect_type as defect_output_packing,
    //             output_packing.allocation as allocation_output_packing
    //         from
    //             (
    //                 select
    //                     ys.*,
    //                     msb.buyer,
    //                     msb.ws,
    //                     msb.styleno,
    //                     msb.color
    //                 from
    //                     laravel_nds.year_sequence as ys
    //                     left join laravel_nds.master_sb_ws as msb on msb.id_so_det = ys.so_det_id
    //                 where
    //                     ys.id is not null
    //                     ".$filterYs."
    //                     ".$callbackFilterYs."
    //             ) as ys
    //             left join (
    //                 select
    //                     mastersupplier.Supplier,
    //                     act_costing.kpno ws,
    //                     act_costing.styleno,
    //                     master_plan.tgl_plan,
    //                     DATE(output_defects.updated_at) as tgl,
    //                     so_det.color,
    //                     so_det.size,
    //                     userpassword.username line,
    //                     kode_numbering,
    //                     UPPER(defect_status) as status,
    //                     CONCAT(UPPER(output_defects.defect_status), ' - ', output_defect_types.defect_type) defect_type,
    //                     output_defect_types.allocation
    //                 from
    //                     output_defects
    //                     left join master_plan on master_plan.id = output_defects.master_plan_id
    //                     left join so_det on so_det.id = output_defects.so_det_id
    //                     left join so on so.id = so_det.id_so
    //                     left join act_costing on act_costing.id = so.id_cost
    //                     left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
    //                     left join user_sb_wip on user_sb_wip.id = output_defects.created_by
    //                     left join userpassword on userpassword.line_id = user_sb_wip.line_id
    //                     left join output_defect_types on output_defect_types.id = output_defects.defect_type_id
    //                 where
    //                     output_defects.id is not null
    //                     and kode_numbering in (".$kodeList.")
    //             UNION ALL
    //                 select
    //                     mastersupplier.Supplier,
    //                     act_costing.kpno ws,
    //                     act_costing.styleno,
    //                     master_plan.tgl_plan,
    //                     DATE(output_rfts.updated_at) as tgl,
    //                     so_det.color,
    //                     so_det.size,
    //                     userpassword.username line,
    //                     output_rfts.kode_numbering,
    //                     'RFT' as status,
    //                     'RFT',
    //                     '-'
    //                 from
    //                     output_rfts
    //                     left join master_plan on master_plan.id = output_rfts.master_plan_id
    //                     left join so_det on so_det.id = output_rfts.so_det_id
    //                     left join so on so.id = so_det.id_so
    //                     left join act_costing on act_costing.id = so.id_cost
    //                     left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
    //                     left join user_sb_wip on user_sb_wip.id = output_rfts.created_by
    //                     left join userpassword on userpassword.line_id = user_sb_wip.line_id
    //                 where
    //                     output_rfts.id is not null
    //                     and output_rfts.status = 'NORMAL'
    //                     and kode_numbering in (".$kodeList.")
    //             UNION ALL
    //                 select
    //                     mastersupplier.Supplier,
    //                     act_costing.kpno ws,
    //                     act_costing.styleno,
    //                     master_plan.tgl_plan,
    //                     DATE(output_rejects.updated_at) as tgl,
    //                     so_det.color,
    //                     so_det.size,
    //                     userpassword.username line,
    //                     output_rejects.kode_numbering,
    //                     'REJECT' as status,
    //                     CONCAT('REJECT - ', output_defect_types.defect_type),
    //                     output_defect_types.allocation
    //                 from
    //                     output_rejects
    //                     left join master_plan on master_plan.id = output_rejects.master_plan_id
    //                     left join so_det on so_det.id = output_rejects.so_det_id
    //                     left join so on so.id = so_det.id_so
    //                     left join act_costing on act_costing.id = so.id_cost
    //                     left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
    //                     left join user_sb_wip on user_sb_wip.id = output_rejects.created_by
    //                     left join userpassword on userpassword.line_id = user_sb_wip.line_id
    //                     left join output_defect_types on output_defect_types.id = output_rejects.reject_type_id
    //                 where
    //                     output_rejects.reject_status = 'mati'
    //                     and kode_numbering in (".$kodeList.")
    //             ) output ON output.kode_numbering = ys.id_year_sequence
    //             left join (
    //                 select
    //                     mastersupplier.Supplier,
    //                     act_costing.kpno ws,
    //                     act_costing.styleno,
    //                     master_plan.tgl_plan,
    //                     DATE(output_defects.updated_at) as tgl,
    //                     so_det.color,
    //                     so_det.size,
    //                     userpassword.username line,
    //                     kode_numbering,
    //                     UPPER(defect_status) as status,
    //                     CONCAT(UPPER(output_defects.defect_status), ' - ', output_defect_types.defect_type) defect_type,
    //                     output_defect_types.allocation
    //                 from
    //                     output_defects_packing as output_defects
    //                     left join master_plan on master_plan.id = output_defects.master_plan_id
    //                     left join so_det on so_det.id = output_defects.so_det_id
    //                     left join so on so.id = so_det.id_so
    //                     left join act_costing on act_costing.id = so.id_cost
    //                     left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
    //                     left join userpassword on userpassword.username = output_defects.created_by
    //                     left join output_defect_types on output_defect_types.id = output_defects.defect_type_id
    //                 where
    //                     output_defects.id is not null
    //                     and kode_numbering in (".$kodeList.")
    //             UNION ALL
    //                 select
    //                     mastersupplier.Supplier,
    //                     act_costing.kpno ws,
    //                     act_costing.styleno,
    //                     master_plan.tgl_plan,
    //                     DATE(output_rfts.updated_at) as tgl,
    //                     so_det.color,
    //                     so_det.size,
    //                     userpassword.username line,
    //                     output_rfts.kode_numbering,
    //                     'RFT' as status,
    //                     'RFT',
    //                     '-'
    //                 from
    //                     output_rfts_packing as output_rfts
    //                     left join master_plan on master_plan.id = output_rfts.master_plan_id
    //                     left join so_det on so_det.id = output_rfts.so_det_id
    //                     left join so on so.id = so_det.id_so
    //                     left join act_costing on act_costing.id = so.id_cost
    //                     left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
    //                     left join userpassword on userpassword.username = output_rfts.created_by
    //                 where
    //                     output_rfts.id is not null
    //                     and output_rfts.status = 'NORMAL'
    //                     and kode_numbering in (".$kodeList.")
    //             UNION ALL
    //                 select
    //                     mastersupplier.Supplier,
    //                     act_costing.kpno ws,
    //                     act_costing.styleno,
    //                     master_plan.tgl_plan,
    //                     DATE(output_rejects.updated_at) as tgl,
    //                     so_det.color,
    //                     so_det.size,
    //                     userpassword.username line,
    //                     output_rejects.kode_numbering,
    //                     'REJECT' as status,
    //                     CONCAT('REJECT - ', output_defect_types.defect_type),
    //                     output_defect_types.allocation
    //                 from
    //                     output_rejects_packing as output_rejects
    //                     left join master_plan on master_plan.id = output_rejects.master_plan_id
    //                     left join so_det on so_det.id = output_rejects.so_det_id
    //                     left join so on so.id = so_det.id_so
    //                     left join act_costing on act_costing.id = so.id_cost
    //                     left join mastersupplier on mastersupplier.Id_Supplier = act_costing.id_buyer
    //                     left join userpassword on userpassword.username = output_rejects.created_by
    //                     left join output_defect_types on output_defect_types.id = output_rejects.reject_type_id
    //                 where
    //                     output_rejects.reject_status = 'mati'
    //                     and kode_numbering in (".$kodeList.")
    //             ) output_packing ON output_packing.kode_numbering = output.kode_numbering
    //         left join laravel_nds.stocker_input as stk on stk.id_qr_stocker = ys.id_qr_stocker
    //         left join laravel_nds.stocker_input as stk_bk on (stk_bk.form_cut_id = ys.form_cut_id and stk_bk.form_reject_id = ys.form_reject_id and stk_bk.form_piece_id = ys.form_piece_id) and stk_bk.so_det_id = ys.so_det_id and CAST(stk_bk.range_awal AS UNSIGNED) <= CAST(ys.number AS UNSIGNED) and CAST(stk_bk.range_akhir AS UNSIGNED) >= CAST(ys.number AS UNSIGNED)
    //         left join laravel_nds.loading_line as loading on loading.stocker_id = stk.id
    //         left join laravel_nds.loading_line as loading_bk on loading_bk.stocker_id = stk_bk.id
    //         WHERE
    //             ys.id is not null
    //             ".$tglLoading."
    //             ".$lineLoading."
    //             ".$statusOutput."
    //             ".$statusPacking."
    //             ".$crossLineLoading."
    //             ".$crossLineOutput."
    //             ".$additionalFilter."
    //     ";

    //     $buyer = $request->buyer;
    //     $ws = $request->ws;
    //     $style = $request->style;
    //     $color = $request->color;
    //     $size = $request->size;
    //     $kode = $request->kode;
    //     $tanggal_loading = $request->tanggal_loading;
    //     $line_loading = $request->line_loading;
    //     $tanggal_plan = $request->tanggal_plan;
    //     $tanggal_output = $request->tanggal_output;
    //     $tanggal_packing = $request->tanggal_packing;
    //     $line_output = $request->line_output;
    //     $status_output = $request->status_output;
    //     $defect_output = $request->defect_output;
    //     $allocation_output = $request->allocation_output;
    //     $line_packing = $request->line_packing;
    //     $status_packing = $request->status_packing;
    //     $defect_packing = $request->defect_packing;
    //     $allocation_packing = $request->allocation_packing;
    //     $crossline_loading = $request->crossline_loading;
    //     $crossline_output = $request->crossline_output;
    //     $missmatch_code = $request->missmatch_code;
    //     $missmatch_code_packing = $request->missmatch_code_packing;
    //     $back_date = $request->back_date;
    //     $back_date_packing = $request->back_date_packing;

    //     return Excel::download(new CheckOutputDetailListExport($outputList, $buyer, $ws, $style, $color, $size, $kode, $tanggal_loading, $line_loading, $tanggal_plan, $tanggal_output, $tanggal_packing, $line_output, $status_output, $defect_output, $allocation_output, $line_packing, $status_packing, $defect_packing, $allocation_packing, $crossline_loading, $crossline_output, $missmatch_code, $missmatch_code_packing, $back_date, $back_date_packing), 'Laporan Output Detail.xlsx');
    // }

    // public function checkOutputDetailExport(Request $request) {
    //     $buyer = $request->buyer;
    //     $ws = $request->ws;
    //     $style = $request->style;
    //     $color = $request->color;
    //     $size = $request->size;
    //     $kode = $request->kode;
    //     $tanggal_loading = $request->tanggal_loading;
    //     $line_loading = $request->line_loading;
    //     $tanggal_plan = $request->tanggal_plan;
    //     $tanggal_output = $request->tanggal_output;
    //     $tanggal_packing = $request->tanggal_packing;
    //     $line_output = $request->line_output;
    //     $status_output = $request->status_output;
    //     $defect_output = $request->defect_output;
    //     $allocation_output = $request->allocation_output;
    //     $line_packing = $request->line_packing;
    //     $status_packing = $request->status_packing;
    //     $defect_packing = $request->defect_packing;
    //     $allocation_packing = $request->allocation_packing;
    //     $crossline_loading = $request->crossline_loading;
    //     $crossline_output = $request->crossline_output;
    //     $missmatch_code = $request->missmatch_code;
    //     $missmatch_code_packing = $request->missmatch_code_packing;
    //     $back_date = $request->back_date;
    //     $back_date_packing = $request->back_date_packing;
    //     $tanggal_loading_awal = $request->tanggal_loading_awal;
    //     $tanggal_loading_akhir = $request->tanggal_loading_akhir;
    //     $tanggal_plan_awal = $request->tanggal_plan_awal;
    //     $tanggal_plan_akhir = $request->tanggal_plan_akhir;
    //     $tanggal_output_awal = $request->tanggal_output_awal;
    //     $tanggal_output_akhir = $request->tanggal_output_akhir;
    //     $tanggal_packing_awal = $request->tanggal_packing_awal;
    //     $tanggal_packing_akhir = $request->tanggal_packing_akhir;

    //     return Excel::download(new CheckOutputDetailListExport($buyer, $ws, $style, $color, $size, $kode, $tanggal_loading_awal, $tanggal_loading_akhir, $line_loading, $tanggal_plan_awal, $tanggal_plan_akhir, $tanggal_output_awal, $tanggal_output_akhir, $tanggal_packing_awal, $tanggal_packing_akhir, $line_output, $status_output, $defect_output, $allocation_output, $line_packing, $status_packing, $defect_packing, $allocation_packing, $crossline_loading, $crossline_output, $missmatch_code, $missmatch_code_packing, $back_date, $back_date_packing), 'Laporan Output Detail.xlsx');
    // }

    public function checkOutputDetailExport(Request $request) {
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
        if ($request->kode && strlen($request->kode) > 0) {
            $kodeList = addQuotesAround($request->kode);

            $kodeFilterYs = " and ys.id_year_sequence in (".$kodeList.")";
            $kodeFilterOutput = " and kode_numbering in (".$kodeList.")";
        }

        $additionalFilter = "";

        $tglLoading = "";
        if ($request->tanggal_loading_awal) {
            $tglLoading .= " and COALESCE(loading.tanggal_loading, loading_bk.tanggal_loading) >= '".$request->tanggal_loading_awal."'";
        }

        if ($request->tanggal_loading_akhir) {
            $tglLoading .= " and COALESCE(loading.tanggal_loading, loading_bk.tanggal_loading)<= '".$request->tanggal_loading_akhir."'";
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
            $additionalFilter .= "output.kode_numbering is not null";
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

            $additionalFilter .= " and output.tgl is not null";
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

            $additionalFilter .= " and output_packing.tgl is not null";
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
            $additionalFilter .= " and output.tgl is not null";
        }

        // Backdate
        $backDateOutputPck = "";
        $backDateDefectPck = "";
        $backDateRejectPck = "";
        if ($request->back_date_packing) {
            $backDateOutputPck = " and DATE(output_rfts.updated_at) != master_plan.tgl_plan";
            $backDateDefectPck = " and DATE(output_defects.updated_at) != master_plan.tgl_plan";
            $backDateRejectPck = " and DATE(output_rejects.updated_at) != master_plan.tgl_plan";
            $additionalFilter .= " and output_packing.tgl is not null";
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
                    ".$lineOutput."
                    ".$linePacking."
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
                    ".$lineOutput."
                    ".$linePacking."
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
                    ".$lineOutput."
                    ".$linePacking."
                    ".$defectPacking."
                    ".$allocationPacking."
                    ".$missmatchRejectPck."
                    ".$backDateRejectPck;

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

        $excel = FastExcel::create('data');
        $sheet = $excel->getSheet();

        $area = $sheet->beginArea();

        $sheet->writeTo('A1', 'Check Output Detail', ['font-size' => 16]);
        $sheet->mergeCells('A1:S1');

        $sheet->writeTo('A2', "Kode")->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('B2', "Buyer")->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('C2', "WS")->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('D2', "Style")->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('E2', "Color")->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('F2', "Size")->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('G2', "Tanggal Loading")->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('H2', "Line Loading")->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('I2', "Tanggal Plan")->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('J2', "Tanggal Sewing")->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('K2', "Line Sewing")->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('L2', "Status Sewing")->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('M2', "Defect Sewing")->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('N2', "Alokasi Sewing")->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('O2', "Tanggal Finishing")->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('P2', "Line Finishing")->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('Q2', "Status Finishing")->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('R2', "Defect Finishing")->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('S2', "Alokasi Finishing")->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

        DB::connection("mysql_sb")->table(DB::raw("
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
                output_packing.allocation as allocation_output_packing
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
                        '-'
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
                        '-'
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
            orderBy("ys.id_year_sequence")->
            chunk(100000, function ($rows) use ($sheet) {
                $sheet->writeAreas();

                foreach ($rows as $row) {
                    $rowArr = [
                        $row->kode ?? "-",
                        $row->buyer ?? "-",
                        $row->ws ?? "-",
                        $row->style ?? "-",
                        $row->color ?? "-",
                        $row->size ?? "-",
                        $row->tanggal_loading ?? "-",
                        $row->line_loading ?? "-",
                        $row->tanggal_plan ?? "-",
                        $row->tanggal_output ?? "-",
                        $row->line_output ?? "-",
                        $row->status_output ?? "-",
                        $row->defect_output ?? "-",
                        $row->allocation_output ?? "-",
                        $row->tanggal_output_packing ?? "-",
                        $row->line_output_packing ?? "-",
                        $row->status_output_packing ?? "-",
                        $row->defect_output_packing ?? "-",
                        $row->allocation_output_packing ?? "-",
                    ];

                    $sheet->writeRow($rowArr, null, ['C' => ['format' => '@'], 'E' => ['format' => '@'], 'F' => ['format' => '@']])->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                }
            });

        $filename = date('Y-m-d') . ' Check Output Detail.xlsx';

        return $excel->download($filename);
    }

    public function undoOutput(Request $request) {
        return view("sewing.tools.undo-output", ["page" => "dashboard-sewing-eff"]);
    }

    public function undoOutputSubmit(Request $request) {
        if ($request->department == "qc_fns_pck_return") {
            return $this->undoPackingReturn($request);
        }

        if ($request->kode_numbering) {
            $kodeNumbering = addQuotesAround($request->kode_numbering);

            if ($request->department) {
                $department = ($request->department == "packing_po" ? "_packing_po" : ($request->department == "packing" ? "_packing" : ""));
            } else {
                $department = "";
            }

            // Tentukan table sesuai department
            $tableOutput = "output_rfts" . $department;

            // Check Closing
            $dataCheckClosing = DB::connection('mysql_sb')
                ->table($tableOutput)
                ->selectRaw("DATE_FORMAT(created_at, '%Y-%m-%d') as tanggal")
                ->whereRaw("kode_numbering in (" . $kodeNumbering . ")")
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

            if ($kodeNumbering) {
                $kodeNumberingOutput = collect(
                    DB::connection("mysql_sb")->select("
                        SELECT output.*, act_costing.kpno as ws, act_costing.styleno style, so_det.color, so_det.size, userpassword.username as sewing_line, ".($department && $department == "_packing" ? "'packing' as type" : "'qc' as type")." FROM (
                            select master_plan_id, so_det_id, created_by ".($department == "_packing_po" ? ", created_by_username, created_by_line" : "").", kode_numbering, id, created_at, updated_at, 'rft' as status, '-' as defect, '-' as allocation from output_rfts".$department." as output_rfts WHERE status = 'NORMAL' and kode_numbering in (".$kodeNumbering.")
                            ".
                            (
                                $department != "_packing_po" ?
                                    "
                                        UNION
                                        select master_plan_id, so_det_id, created_by, kode_numbering, output_defects.id, output_defects.created_at, output_defects.updated_at, defect_status as status, output_defect_types.defect_type as defect, output_defect_types.allocation from output_defects".$department." as output_defects left join output_defect_types on output_defect_types.id = output_defects.defect_type_id WHERE kode_numbering in (".$kodeNumbering.")
                                        UNION
                                        select master_plan_id, so_det_id, created_by, kode_numbering, output_rejects.id, output_rejects.created_at, output_rejects.updated_at, reject_status as status, output_defect_types.defect_type as defect, output_defect_types.allocation from output_rejects".$department." as output_rejects left join output_defect_types on output_defect_types.id = output_rejects.reject_type_id WHERE reject_status = 'mati' and kode_numbering in (".$kodeNumbering.")
                                    "
                                    :
                                    (
                                        $department == "_packing_po" ?
                                        "
                                        UNION
                                        select output_rejects.master_plan_id, output_rejects.so_det_id, output_rejects.created_by, created_by_username, created_by_line, output_rejects.kode_numbering, output_rejects.id, output_rejects.created_at, output_rejects.updated_at, 'mati' as status, output_defect_types.defect_type as defect, output_defect_types.allocation from output_rfts".$department." as output_rejects
                                        LEFT JOIN output_rejects orj ON orj.id = output_rejects.reject_id and output_rejects.department = 'qc'
                                        LEFT JOIN output_rejects_packing orp ON orp.id = output_rejects.reject_id and output_rejects.department = 'packing'
                                        left join output_defect_types on output_defect_types.id = COALESCE(orj.reject_type_id, orp.reject_type_id)
                                        WHERE output_rejects.type = 'reject' and output_rejects.kode_numbering in (".$kodeNumbering.")
                                        "
                                        :
                                        ""
                                    )
                            )
                            ."
                        ) output
                        ".
                        (
                            $department && $department == "_packing_po" ?
                            "
                                left join userpassword on userpassword.username = output.created_by_line
                            "
                            :
                            (
                                $department && $department == "_packing" ?
                                "
                                    left join userpassword on userpassword.username = output.created_by
                                "
                                :
                                "
                                    left join user_sb_wip on user_sb_wip.id = output.created_by
                                    left join userpassword on userpassword.line_id = user_sb_wip.line_id
                                "
                            )
                        )."
                        left join so_det on so_det.id = output.so_det_id
                        left join so on so.id = so_det.id_so
                        left join act_costing on act_costing.id = so.id_cost
                    ")
                );

                $result = [];

                DB::connection("mysql_sb")->beginTransaction();

                foreach ($kodeNumberingOutput as $output) {
                    switch ($output->status) {
                        case 'rft' :
                            // Undo RFT
                            $rft = DB::connection("mysql_sb")->table("output_rfts".$department)->where('id', $output->id)->first();

                            if ($rft && $rft->id) {
                                $deleteRft = DB::connection("mysql_sb")->table("output_rfts".$department)->where('id', $rft->id)->delete();

                                if ($deleteRft) {
                                    $this->logModifyRows("rft_qr", "undo", "output_rfts".$department, $department, [$rft]);

                                    if ($department == "_packing_po") {
                                        $this->insertUndoRows("rft_qr", "output_undo".$department, $department, [['master_plan_id' => $rft ? $rft->master_plan_id : null, 'so_det_id' => $rft ? $rft->so_det_id : null, 'po_id' => $rft ? $rft->po_id : null, 'output_rft_id' => $rft ? $rft->id : null, 'kode_numbering' => $rft ? $rft->kode_numbering : null, 'keterangan' => 'rft', 'alokasi' => $rft ? $rft->alokasi : null, 'created_by' => $rft ? $rft->created_by : null, 'created_by_username' => $rft ? $rft->created_by_username : null, 'created_by_line' => $rft ? $rft->created_by_line : null, 'created_at' => $rft ? $rft->created_at : null, 'updated_at' => $rft ? $rft->updated_at : null, 'undo_by_nds' => Auth::user()->id, 'undo_at' => Carbon::now()]]);

                                        // Delete Gudang Stok on Packing Po GudangStok
                                        if ($rft->alokasi == "gudang stok") {
                                            $this->logModifyRows("rft_qr", "undo", "output_gudang_stok", $department, DB::connection("mysql_sb")->table("output_gudang_stok")->where('packing_po_id', $rft->id)->get());
                                            DB::connection("mysql_sb")->table("output_gudang_stok")->where('packing_po_id', $rft->id)->delete();
                                        }
                                    } else {
                                        $this->insertUndoRows("rft_qr", "output_undo".$department, $department, [['master_plan_id' => $rft->master_plan_id, 'so_det_id' => $rft->so_det_id, 'output_rft_id' => $rft->id, 'kode_numbering' => $rft->kode_numbering, 'keterangan' => 'rft', 'created_by' => $rft->created_by, 'created_at' => $rft->created_at, 'updated_at' => $rft->updated_at, 'undo_by_nds' => Auth::user()->id, 'undo_at' => Carbon::now()]]);
                                    }

                                    array_push($result, "RFT '".$rft->kode_numbering."' -> DELETED");
                                }
                            }

                            break;
                        case 'defect' :
                            // Undo DEFECT
                            $defect = DB::connection("mysql_sb")->table("output_defects".$department)->where('id', $output->id)->first();

                            if ($defect) {
                                $deleteDefect = DB::connection("mysql_sb")->table("output_defects".$department)->where('id', $defect->id)->delete();

                                if ($deleteDefect) {
                                    $this->logModifyRows("defect_qr", "undo", "output_defects".$department, $department, [$defect]);
                                    $this->insertUndoRows("defect_qr", "output_undo".$department, $department, [['master_plan_id' => $defect->master_plan_id, 'so_det_id' => $defect->so_det_id, 'output_defect_id' => $defect->id, 'kode_numbering' => $defect->kode_numbering, 'keterangan' => 'defect', 'defect_type_id' => $defect->defect_type_id, 'defect_area_id' => $defect->defect_area_id, 'defect_area_x' => $defect->defect_area_x, 'defect_area_y' => $defect->defect_area_y,'created_by' => $defect->created_by, 'created_at' => $defect->created_at, 'updated_at' => $defect->updated_at, 'undo_by_nds' => Auth::user()->id, 'undo_at' => Carbon::now()]]);

                                    array_push($result, "DEFECT '".$defect->kode_numbering."' -> DELETED");
                                }
                            }

                            break;
                        case 'rejected' :
                            // Undo Reject
                            $defect = DB::connection("mysql_sb")->table("output_defects".$department)->where('id', $output->id)->first();

                            if ($defect) {
                                $reject = DB::connection("mysql_sb")->table("output_rejects".$department)->where('defect_id', $defect->id)->first();

                                if ($reject && $reject->id) {
                                    $deleteReject = DB::connection("mysql_sb")->table("output_rejects".$department)->where("id", $reject->id)->delete();

                                    if ($deleteReject) {
                                        $this->logModifyRows("reject_qr", "undo", "output_rejects".$department, $department, [$reject]);
                                        $this->insertUndoRows("reject_qr", "output_undo".$department, $department, [['master_plan_id' => $reject ? $reject->master_plan_id : null, 'so_det_id' => $reject ? $reject->so_det_id : null, 'output_defect_id' => $defect ? $defect->id : null, 'output_reject_id' => $reject ? $reject->id : null, 'kode_numbering' => $reject ? $reject->kode_numbering : null, 'defect_type_id' => $reject ? $reject->reject_type_id : null, 'defect_area_id' => $reject ? $reject->reject_area_id : null, 'defect_area_x' => $reject ? $reject->reject_area_x : null, 'defect_area_y' => $reject ? $reject->reject_area_y : null, 'keterangan' => 'defect-reject', 'created_by' => $reject ? $reject->created_by : null, 'created_at' => $reject ? $reject->created_at : null, 'updated_at' => $reject ? $reject->updated_at : null, 'undo_by_nds' => Auth::user()->id, 'undo_at' => Carbon::now()]]);

                                        if ($defect && $defect->id) {
                                            $this->logUndoUpdate("reject_qr", "output_defects".$department, $department, [$defect], ["defect_status" => "defect"]);
                                            DB::connection("mysql_sb")->table("output_defects".$department)->where('id', $defect->id)->update([
                                                "defect_status" => "defect"
                                            ]);

                                            array_push($result, "REJECT '".$reject->kode_numbering."' -> DEFECT");
                                        }
                                    }
                                }
                            }

                            break;
                        case 'reworked' :
                            // Undo REWORK
                            $connection = DB::connection("mysql_sb");
                            $defect = $connection->table("output_defects".$department)->where('id', $output->id)->first();

                            if ($defect) {
                                $connection->transaction(function () use ($connection, $defect, $department) {
                                    $rework = $connection->table("output_reworks".$department)->where('defect_id', $defect->id)->first();

                                    if ($rework) {
                                        $rfts = $connection->table("output_rfts".$department)->where('rework_id', $rework->id)->get();

                                        // Log
                                        $this->insertUndoRows("rework_qr", "output_undo".$department, $department, [$this->reworkUndoRow($defect, $rework, $rfts->first())]);
                                        $this->logModifyRows("rework_qr", "undo", "output_reworks".$department, $department, [$rework]);
                                        $this->logModifyRows("rework_qr", "undo", "output_rfts".$department, $department, $rfts);

                                        // Delete Rework & Rft
                                        $connection->table("output_reworks".$department)->where('id', $rework->id)->delete();
                                        $connection->table("output_rfts".$department)->where("rework_id", $rework->id)->delete();
                                    }

                                    // Update Defect
                                    $after = ["defect_status" => "defect"];
                                    $this->logUndoUpdate("rework_qr", "output_defects".$department, $department, [$defect], $after);
                                    $connection->table("output_defects".$department)->where('id', $defect->id)->update($after);
                                });

                                array_push($result, "REWORK '".$defect->kode_numbering."' -> DEFECT");
                            }

                            break;
                        case 'mati' :
                            $tableName = $department != '_packing_po' ? "output_rejects".$department : "output_rfts".$department;

                            // Undo REJECT
                            $reject = DB::connection("mysql_sb")->table($tableName)->where('id', $output->id)->first();

                            $deleteReject = null;
                            if ($reject && $reject->id) {
                                $deleteReject = DB::connection("mysql_sb")->table($tableName)->where('id', $reject->id)->delete();
                            }

                            if ($deleteReject) {
                                $insertArr = "";

                                if ($department != '_packing_po') {
                                    $insertArr = ['master_plan_id' => $reject->master_plan_id, 'so_det_id' => $reject->so_det_id, 'output_reject_id' => $reject->id, 'kode_numbering' => $reject->kode_numbering, 'keterangan' => 'reject', 'defect_type_id' => $reject->reject_type_id, 'defect_area_id' => $reject->reject_area_id, 'defect_area_x' => $reject->reject_area_x, 'defect_area_y' => $reject->reject_area_y, 'created_by' => $reject->created_by, 'created_at' => $reject->created_at, 'updated_at' => $reject->updated_at, 'undo_by_nds' => Auth::user()->id, 'undo_at' => Carbon::now()];
                                } else {
                                    $insertArr = ['master_plan_id' => $reject->master_plan_id, 'so_det_id' => $reject->so_det_id, 'po_id' => $reject->po_id, 'output_reject_id' => $reject->id, 'rft_id' => $reject->rft_id, 'reject_id' => $reject->reject_id, 'kode_numbering' => $reject->kode_numbering, 'keterangan' => 'reject', 'alokasi' => $reject->alokasi, 'created_by' => $reject->created_by, 'created_by_username' => $reject->created_by_username, 'created_by_line' => $reject->created_by_line, 'created_at' => $reject->created_at, 'updated_at' => $reject->updated_at, 'undo_by_nds' => Auth::user()->id, 'undo_at' => Carbon::now()];
                                }

                                $this->logModifyRows("reject_qr", "undo", $tableName, $department, [$reject]);
                                $this->insertUndoRows("reject_qr", "output_undo".$department, $department, [$insertArr]);

                                array_push($result, "REJECT '".$reject->kode_numbering."' -> DELETED");
                            }

                            break;
                    }
                }

                DB::connection("mysql_sb")->commit();

                return $result;
            }
        }
    }

    public function changeOutputDateSubmit(Request $request) {
        $request->validate([
            'kode_numbering' => 'required',
            'department' => 'required|in:qc,packing,packing_po,qc_fns_pck_return',
            'tanggal' => 'required|date_format:Y-m-d',
        ]);

        $kodeNumberingList = collect(preg_split('/\r\n|\r|\n/', $request->kode_numbering))
            ->map(function ($item) { return trim($item); })
            ->filter()
            ->unique()
            ->values();

        if ($kodeNumberingList->isEmpty()) {
            return ["status" => 400, "message" => "Kode numbering tidak boleh kosong."];
        }

        $isPackingReturn = $request->department == "qc_fns_pck_return";
        $department = ($isPackingReturn ? "_packing_po_return" : ($request->department == "packing_po" ? "_packing_po" : ($request->department == "packing" ? "_packing" : "")));
        $newDate = $request->tanggal;

        if (checkClosingDate($newDate)) {
            return ["status" => 400, "message" => "Tanggal tujuan ".$newDate." sudah masuk periode closing.", "additional" => "Closing"];
        }

        $connection = DB::connection("mysql_sb");

        // Kumpulkan data per table : [table => [rows, kolom tanggal]]
        // packing_po hanya punya output_rfts_packing_po (reject juga disimpan di sana)
        $dateColumns = ["created_at", "updated_at"];
        $dateReworkColumns = ["created_at", "updated_at", "reworked_at"];

        $targets = [];
        $targets["output_rfts".$department] = [$connection->table("output_rfts".$department)->whereIn("kode_numbering", $kodeNumberingList)->get(), $dateColumns];

        if ($isPackingReturn) {
            $returnIds = $targets["output_rfts".$department][0]->pluck("id");

            $targets["output_defect".$department] = [$connection->table("output_defect".$department)->whereIn("output_rfts_packing_po_return_id", $returnIds)->get(), $dateReworkColumns];
            $targets["output_reject".$department] = [$connection->table("output_reject".$department)->whereIn("output_rfts_packing_po_return_id", $returnIds)->get(), $dateColumns];
        } else if ($department != "_packing_po") {
            $targets["output_defects".$department] = [$connection->table("output_defects".$department)->whereIn("kode_numbering", $kodeNumberingList)->get(), $dateColumns];
            $targets["output_rejects".$department] = [$connection->table("output_rejects".$department)->whereIn("kode_numbering", $kodeNumberingList)->get(), $dateColumns];

            $defectIds = $targets["output_defects".$department][0]->pluck("id");
            $targets["output_reworks".$department] = [
                $defectIds->isNotEmpty() ? $connection->table("output_reworks".$department)->whereIn("defect_id", $defectIds)->get() : collect(),
                $dateColumns
            ];
        }

        // Defect In Out & QC Reject (Reject In), output_type : qc / packing (finishing) / qc_fns_pck_return
        if ($department != "_packing_po") {
            $outputType = $isPackingReturn ? "qc_fns_pck_return" : ($department == "_packing" ? "packing" : "qc");

            $targets["output_defect_in_out"] = [$connection->table("output_defect_in_out")->where("output_type", $outputType)->whereIn("kode_numbering", $kodeNumberingList)->get(), $dateReworkColumns];
            $targets["output_reject_in"] = [$connection->table("output_reject_in")->where("output_type", $outputType)->whereIn("kode_numbering", $kodeNumberingList)->get(), $dateReworkColumns];
        }

        $totalRows = collect($targets)->sum(function ($target) { return $target[0]->count(); });
        if ($totalRows < 1) {
            return ["status" => 400, "message" => "Data output tidak ditemukan."];
        }

        // Check Closing tanggal asal
        foreach ($targets as $target) {
            [$rows, $columns] = $target;

            foreach ($rows as $row) {
                foreach ($columns as $column) {
                    if (isset($row->$column) && checkClosingDate($row->$column)) {
                        return ["status" => 400, "message" => "Data tidak dapat diubah karena tanggal asal sudah masuk periode closing.", "additional" => "Closing"];
                    }
                }
            }
        }

        $labels = [
            "output_rfts" => "RFT",
            "output_defects" => "DEFECT",
            "output_defect" => "DEFECT",
            "output_rejects" => "REJECT",
            "output_reject" => "REJECT",
            "output_reworks" => "REWORK",
            "output_defect_in_out" => "DEFECT IN OUT",
            "output_reject_in" => "QC REJECT",
        ];

        $result = [];
        $connection->transaction(function () use ($targets, $newDate, $department, $request, $labels, &$result) {
            foreach ($targets as $table => $target) {
                [$rows, $columns] = $target;

                if ($rows->isEmpty()) {
                    continue;
                }

                // Ubah tanggal saja, jam tetap (+ log output_modify_logs)
                $affected = $this->shiftRowsDate($table, $rows->pluck("id")->toArray(), $newDate, "change_output_date", $request->department, $columns);

                $baseTable = $department ? str_replace($department, "", $table) : $table;
                $result[] = ($labels[$baseTable] ?? strtoupper($table))." : ".$affected." data";
            }
        });

        return [
            "status" => 200,
            "message" => "Tanggal berhasil diubah ke ".$newDate."<br>".implode("<br>", $result),
        ];
    }

    public function lineMigration() {
        $lines = UserLine::select('line_id', "username")->where('Groupp', 'SEWING')->whereRaw("(Locked != 1 || Locked IS NULL)")->orderBy('line_id', 'asc')->get();

        return view("sewing.tools.line-migration", [
            "page" => "dashboard-sewing-eff",
            "lines" => $lines,
        ]);
    }

    public function lineMigrationSubmit(Request $request) {
        $validatedRequest = $request->validate([
            'tanggal_from' => 'required',
            'line_from' => 'required',
            'master_plan_from' => 'required',
            'line_to' => 'required'
        ]);

        if ($validatedRequest) {
            $tanggalFrom = $request->tanggal_from;
            $lineFrom = $request->line_from;
            $masterPlanFrom = $request->master_plan_from;
            $lineTo = $request->line_to;

            $masterPlan = MasterPlan::where('id', $masterPlanFrom)->first();

            if ($masterPlan) {
                $newMasterPlan = MasterPlan::create([
                    "id_ws" => $masterPlan->id_ws,
                    "color" => $masterPlan->color,
                    "tgl_plan" => $masterPlan->tgl_plan,
                    "jam_kerja" => $masterPlan->jam_kerja,
                    "smv" => $masterPlan->smv,
                    "man_power" => $masterPlan->man_power,
                    "plan_target" => $masterPlan->plan_target,
                    "sewing_line" => $lineTo,
                    "cancel" => "N",
                ]);

                if ($newMasterPlan) {
                    $lineId = UserLine::where('line_id', $lineTo)->value('line_id');
                    $userLineId = UserSbWip::where('line_id', $lineId)->orderBy("id", "desc")->first() ?? UserSbWip::where('line_id', $lineId)->orderBy("id", "desc")->first()->id;

                    // RFT
                    $updateRft = DB::connection("mysql_sb")->table('output_rfts')->where('master_plan_id', $masterPlan->id)->update([
                        "master_plan_id" => $newMasterPlan->id,
                        "created_by" => $userLineId,
                    ]);

                    // Defect & Rework
                    $updateDefect = Defect::where('master_plan_id', $masterPlan->id)->get();
                    foreach ($updateDefect as $defect) {
                        $defect->timestamps = false;
                        $defect->master_plan_id = $newMasterPlan->id;
                        $defect->created_by = $userLineId;
                        $defect->save();

                        DB::connection("mysql_sb")->table('output_reworks')->where('defect_id', $defect->id)->update([
                            "created_by" => $lineId,
                        ]);
                    }

                    // Reject
                    $updateReject = DB::connection("mysql_sb")->table('output_rejects')->where('master_plan_id', $masterPlan->id)->update([
                        "master_plan_id" => $newMasterPlan->id,
                        "created_by" => $userLineId,
                    ]);

                    $masterPlan->cancel = 'Y';
                    $masterPlan->save();

                    $orderInfo = ActCosting::where('id', $masterPlan->id_ws)->first();

                    return array(
                        "status" => "200",
                        "message" => "Migrasi Line berhasil dari '".$lineFrom."' ke '".$lineTo."' <br> Master Plan ID : '".$masterPlan->id."' <br> Tanggal : ".$masterPlan->tgl_plan." <br> WS : ".$orderInfo->kpno." <br> Color : ".$masterPlan->color."",
                    );
                }

                return array(
                    "status" => "400",
                    "message" => "Terjadi kesalahan.",
                );
            }

            return array(
                "status" => "400",
                "message" => "Master Plan tidak ditemukan.",
            );
        }

        return array(
            "status" => "400",
            "message" => "Harap tentukan line dan masterplan.",
        );
    }

    public function modifyOutput(Request $request) {
        $lines = UserLine::select('line_id', "username")->where('Groupp', 'SEWING')->whereRaw("(Locked != 1 || Locked IS NULL)")->orderBy('line_id', 'asc')->get();

        $orders = DB::connection('mysql_sb')->table('act_costing')->select('id', 'kpno', 'styleno')->where('status', '!=', 'CANCEL')->where('cost_date', '>=', '2023-01-01')->where('type_ws', 'STD')->orderBy('cost_date', 'desc')->orderBy('kpno', 'asc')->groupBy('kpno')->get();

        return view("sewing.tools.modify-output", ["lines" => $lines, "orders" => $orders, "page" => "dashboard-sewing-eff"]);
    }

    // Modify Defect In Out (Undo & Ubah SO Det)
    public function modifyDefectInOut(Request $request) {
        $lines = UserLine::select('line_id', "username")->where('Groupp', 'SEWING')->whereRaw("(Locked != 1 || Locked IS NULL)")->orderBy('line_id', 'asc')->get();

        $orders = DB::connection('mysql_sb')->table('act_costing')->select('id', 'kpno', 'styleno')->where('status', '!=', 'CANCEL')->where('cost_date', '>=', '2023-01-01')->where('type_ws', 'STD')->orderBy('cost_date', 'desc')->orderBy('kpno', 'asc')->groupBy('kpno')->get();

        $allocations = DB::connection("mysql_sb")->table("output_defect_types")->select("allocation")->whereNotNull("allocation")->where("allocation", "!=", "")->groupBy("allocation")->orderBy("allocation", "asc")->pluck("allocation");

        return view("sewing.tools.modify-defect-in-out", ["lines" => $lines, "orders" => $orders, "allocations" => $allocations, "page" => "dashboard-sewing-eff"]);
    }

    // Modify Secondary In Out (Undo & Ubah SO Det)
    public function modifySecondaryInOut(Request $request) {
        $lines = UserLine::select('line_id', "username")->where('Groupp', 'SEWING')->whereRaw("(Locked != 1 || Locked IS NULL)")->orderBy('line_id', 'asc')->get();

        $orders = DB::connection('mysql_sb')->table('act_costing')->select('id', 'kpno', 'styleno')->where('status', '!=', 'CANCEL')->where('cost_date', '>=', '2023-01-01')->where('type_ws', 'STD')->orderBy('cost_date', 'desc')->orderBy('kpno', 'asc')->groupBy('kpno')->get();

        $secondaries = SewingSecondaryMaster::select("id", "secondary", "hidden")->orderBy("secondary", "asc")->get();

        return view("sewing.tools.modify-secondary-in-out", ["lines" => $lines, "orders" => $orders, "secondaries" => $secondaries, "page" => "dashboard-sewing-eff"]);
    }

    // Status secondary per garment (output_secondary_in) berdasarkan output_secondary_out
    // $date (opsional) : tanggal output, WIP -> tanggal secondary in, lainnya -> tanggal secondary out
    private function secondaryInOutStatusCondition($type, $date = null) {
        $outDate = " AND ".OutputDateFilter::on("output_secondary_out.created_at", $date);

        switch ($type) {
            case "wip_":
                return "output_secondary_out.id IS NULL AND ".OutputDateFilter::on("output_secondary_in.created_at", $date);
            case "rft_":
                return "output_secondary_out.status = 'rft'".$outDate;
            case "defect_":
                return "output_secondary_out.status = 'defect'".$outDate;
            case "rework_":
                return "output_secondary_out.status = 'rework'".$outDate;
            case "reject_":
                return "output_secondary_out.status = 'reject'".$outDate;
        }

        return null;
    }

    // Base query output_secondary_in -> output_rfts (so_det ada di output_rfts) + output_secondary_out, filter master plan & secondary
    private function secondaryInOutBaseQuery($masterPlanId, $secondaryId = null) {
        $query = DB::connection("mysql_sb")->table("output_secondary_in")
            ->join("output_rfts", "output_rfts.id", "=", "output_secondary_in.rft_id")
            ->leftJoin("output_secondary_out", "output_secondary_out.secondary_in_id", "=", "output_secondary_in.id")
            ->when($masterPlanId, fn ($query) => $query->where("output_rfts.master_plan_id", $masterPlanId))
            // Hanya data tanpa QR (kode_numbering null)
            ->whereNull("output_secondary_in.kode_numbering")
            ->whereNull("output_rfts.kode_numbering");

        if ($secondaryId) {
            $query->where("output_secondary_in.secondary_id", $secondaryId);
        }

        return $query;
    }

    // Response: [{ id_ws, ws, style, color, so_det_id, size, dest, wip, rft, defect, rework, reject }]
    public function getMasterPlanSecondaryInOutSize(Request $request) {
        if (!$request->id) {
            return [];
        }

        return $this->secondaryInOutBaseQuery($request->id, $request->secondary_id)
            ->leftJoin("so_det", "so_det.id", "=", "output_rfts.so_det_id")
            ->leftJoin("so", "so.id", "=", "so_det.id_so")
            ->leftJoin("act_costing", "act_costing.id", "=", "so.id_cost")
            ->selectRaw("
                act_costing.id as id_ws,
                act_costing.kpno as ws,
                act_costing.styleno as style,
                so_det.color,
                so_det.size,
                so_det.dest,
                output_rfts.so_det_id,
                COUNT(DISTINCT CASE WHEN ".$this->secondaryInOutStatusCondition("wip_", $request->tanggal)." THEN output_secondary_in.id END) as wip,
                COUNT(DISTINCT CASE WHEN ".$this->secondaryInOutStatusCondition("rft_", $request->tanggal)." THEN output_secondary_in.id END) as rft,
                COUNT(DISTINCT CASE WHEN ".$this->secondaryInOutStatusCondition("defect_", $request->tanggal)." THEN output_secondary_in.id END) as defect,
                COUNT(DISTINCT CASE WHEN ".$this->secondaryInOutStatusCondition("rework_", $request->tanggal)." THEN output_secondary_in.id END) as rework,
                COUNT(DISTINCT CASE WHEN ".$this->secondaryInOutStatusCondition("reject_", $request->tanggal)." THEN output_secondary_in.id END) as reject
            ")
            ->groupBy("output_rfts.so_det_id")
            ->orderBy("so_det.id", "asc")
            ->get();
    }

    public function modifySecondaryInOutAction(Request $request) {
        $typeLabels = ["wip_" => "SECONDARY IN (WIP)", "rft_" => "SECONDARY RFT", "defect_" => "SECONDARY DEFECT", "rework_" => "SECONDARY REWORK", "reject_" => "SECONDARY REJECT"];
        $isUndo = $request->action == "undo";
        $qty = (int) $request->qty;

        $logContext = [
            "action" => $isUndo ? "undo" : "modify",
            "request" => $request->only(["tanggal", "line", "master_plan_id", "secondary_id", "so_det_id", "mod_so_det_id", "mod_secondary_id", "mod_tanggal", "qty", "type"]),
            "user" => Auth::user() ? Auth::user()->username : null,
        ];

        $fail = function ($status, $message) use ($logContext) {
            Log::channel("modifySecondaryInOut")->warning("Modify Secondary In Out gagal: ".$message, $logContext);

            return ["status" => $status, "message" => $message];
        };

        if (!isset($typeLabels[$request->type])) {
            return $fail(400, "Tipe tidak valid.");
        }

        // Modify bisa ubah size (so_det), secondary, tanggal, atau kombinasinya
        $modifySize = !$isUndo && $request->mod_so_det_id && $request->mod_so_det_id != $request->so_det_id;
        $modifySecondary = !$isUndo && $request->mod_secondary_id && $request->mod_secondary_id != $request->secondary_id;
        $modifyDate = !$isUndo && $request->mod_tanggal;

        if (!$request->tanggal || !$request->line || !$request->master_plan_id || !$request->so_det_id || $qty <= 0 || (!$isUndo && !$request->mod_so_det_id && !$request->mod_secondary_id && !$request->mod_tanggal)) {
            return $fail(400, "Harap isi form dengan lengkap.");
        }

        if (!$isUndo && !$modifySize && !$modifySecondary && !$modifyDate) {
            return $fail(400, "Size dan secondary tujuan sama dengan asal.");
        }

        $modTanggal = null;
        if ($modifyDate) {
            $modTanggal = $request->mod_tanggal;
            $parsedDate = \DateTime::createFromFormat("Y-m-d", $modTanggal);

            if (!$parsedDate || $parsedDate->format("Y-m-d") !== $modTanggal) {
                return $fail(400, "Format tanggal tujuan tidak valid.");
            }

            if ($modTanggal > date("Y-m-d")) {
                return $fail(400, "Tanggal tujuan tidak boleh melebihi hari ini.");
            }

            if (checkClosingDate($modTanggal)) {
                return $fail(400, "Tanggal tujuan termasuk ke periode yang sudah ditutup.") + ["additional" => "Closing"];
            }
        }

        $modSecondary = null;
        if ($modifySecondary) {
            $modSecondary = SewingSecondaryMaster::select("id", "secondary")->where("id", $request->mod_secondary_id)->first();

            if (!$modSecondary) {
                return $fail(400, "Secondary tujuan tidak ditemukan.");
            }
        }

        if (checkClosingDate($request->tanggal)) {
            return $fail(400, "Data tidak dapat disimpan karena periode sudah ditutup.") + ["additional" => "Closing"];
        }

        $type = $request->type;
        $label = $typeLabels[$type];
        $logType = "secondary_".rtrim($type, "_");
        $dept = "secondary";

        $connection = DB::connection("mysql_sb");
        $connection->beginTransaction();

        try {
            $rows = $this->secondaryInOutBaseQuery($request->master_plan_id, $request->secondary_id)
                ->selectRaw("
                    output_secondary_in.id as secondary_in_id,
                    output_secondary_in.kode_numbering,
                    output_secondary_in.rft_id,
                    output_secondary_in.secondary_id,
                    output_secondary_in.created_at as in_created_at,
                    output_secondary_out.id as secondary_out_id,
                    output_secondary_out.created_at as out_created_at,
                    output_rfts.created_at as rft_created_at
                ")
                ->whereRaw($this->secondaryInOutStatusCondition($type, $request->tanggal))
                ->where("output_rfts.so_det_id", $request->so_det_id)
                ->orderBy("output_secondary_in.id", "desc")
                ->limit($qty)
                ->lockForUpdate()
                ->get();

            if ($rows->isEmpty()) {
                $connection->rollBack();

                return $fail(400, "Data ".$label." tanpa kode numbering (QR) tidak ditemukan.");
            }

            // Validasi closing per data
            foreach ($rows as $row) {
                $dates = array_filter([$row->in_created_at, $row->out_created_at, $modifySize ? $row->rft_created_at : null]);

                foreach ($dates as $date) {
                    if (checkClosingDate(date("Y-m-d", strtotime($date)))) {
                        $connection->rollBack();

                        return $fail(400, "Data ".$label." dengan ID : '".$row->secondary_in_id."' termasuk ke periode yang sudah ditutup.") + ["additional" => "Closing"];
                    }
                }

                // Tanggal secondary tidak boleh sebelum output RFT QC-nya
                if ($modifyDate && $row->rft_created_at && date("Y-m-d", strtotime($row->rft_created_at)) > $modTanggal) {
                    $connection->rollBack();

                    return $fail(400, "Tanggal tujuan lebih kecil dari tanggal output RFT QC (".date("Y-m-d", strtotime($row->rft_created_at)).") pada data ".$label." dengan ID : '".$row->secondary_in_id."'.");
                }
            }

            $inIds = $rows->pluck("secondary_in_id")->toArray();
            $outIds = $rows->pluck("secondary_out_id")->filter()->values()->toArray();

            if ($isUndo) {
                $affected = 0;

                switch ($type) {
                    // WIP -> hapus secondary in
                    case "wip_":
                        $this->logModifyRows($logType, "undo", "output_secondary_in", $dept, $connection->table("output_secondary_in")->whereIn("id", $inIds)->get());

                        $affected = $connection->table("output_secondary_in")->whereIn("id", $inIds)->delete();

                        break;

                    // RFT -> hapus secondary out, kembali ke WIP
                    case "rft_":
                        $this->logModifyRows($logType, "undo", "output_secondary_out", $dept, $connection->table("output_secondary_out")->whereIn("id", $outIds)->get());

                        $affected = $connection->table("output_secondary_out")->whereIn("id", $outIds)->delete();

                        break;

                    // DEFECT -> hapus defect & reject turunan + secondary out, kembali ke WIP
                    case "defect_":
                        $outDefects = $connection->table("output_secondary_out_defect")->whereIn("secondary_out_id", $outIds)->get();

                        $usedDefectInOut = $outDefects->isNotEmpty() ? $connection->table("output_defect_in_out")->where("output_type", "finishing_proses")->whereIn("defect_id", $outDefects->pluck("id")->toArray())->count() : 0;
                        if ($usedDefectInOut > 0) {
                            $connection->rollBack();

                            return $fail(400, $usedDefectInOut." data defect sudah masuk Defect In/Out Finishing Proses. Undo data tersebut terlebih dahulu.");
                        }

                        $outRejects = $connection->table("output_secondary_out_reject")->whereIn("secondary_out_id", $outIds)->get();
                        if ($outRejects->isNotEmpty() && $this->secondaryRejectInQuery($outIds)->exists()) {
                            $connection->rollBack();

                            return $fail(400, "Sebagian data sudah masuk Reject In Finishing Proses. Undo data tersebut terlebih dahulu.");
                        }

                        $this->logModifyRows($logType, "undo", "output_secondary_out_defect", $dept, $outDefects);
                        $this->logModifyRows($logType, "undo", "output_secondary_out_reject", $dept, $outRejects);
                        $this->logModifyRows($logType, "undo", "output_secondary_out", $dept, $connection->table("output_secondary_out")->whereIn("id", $outIds)->get());

                        $connection->table("output_secondary_out_defect")->whereIn("secondary_out_id", $outIds)->delete();
                        $connection->table("output_secondary_out_reject")->whereIn("secondary_out_id", $outIds)->delete();
                        $affected = $connection->table("output_secondary_out")->whereIn("id", $outIds)->delete();

                        break;

                    // REWORK -> defect reworked kembali ke defect
                    case "rework_":
                        $resetDefect = ["status" => "defect", "reworked_by" => null, "reworked_by_username" => null, "reworked_at" => null];

                        $outDefects = $connection->table("output_secondary_out_defect")->whereIn("secondary_out_id", $outIds)->where("status", "reworked")->get();
                        foreach ($outDefects as $outDefect) {
                            $this->saveModifyLog($logType, "undo", "output_secondary_out_defect", $outDefect->id, $dept, $outDefect, array_merge((array) $outDefect, $resetDefect));
                        }

                        $outs = $connection->table("output_secondary_out")->whereIn("id", $outIds)->get();
                        foreach ($outs as $out) {
                            $this->saveModifyLog($logType, "undo", "output_secondary_out", $out->id, $dept, $out, array_merge((array) $out, ["status" => "defect"]));
                        }

                        $connection->table("output_secondary_out_defect")->whereIn("secondary_out_id", $outIds)->where("status", "reworked")->update($resetDefect);
                        $affected = $connection->table("output_secondary_out")->whereIn("id", $outIds)->update(["status" => "defect"]);

                        break;

                    // REJECT -> hapus reject; jika berasal dari defect kembali ke defect, jika tidak kembali ke WIP
                    case "reject_":
                        if ($this->secondaryRejectInQuery($outIds)->exists()) {
                            $connection->rollBack();

                            return $fail(400, "Sebagian data sudah masuk Reject In Finishing Proses. Undo data tersebut terlebih dahulu.");
                        }

                        $this->logModifyRows($logType, "undo", "output_secondary_out_reject", $dept, $connection->table("output_secondary_out_reject")->whereIn("secondary_out_id", $outIds)->get());
                        $connection->table("output_secondary_out_reject")->whereIn("secondary_out_id", $outIds)->delete();

                        $rejectedDefects = $connection->table("output_secondary_out_defect")->whereIn("secondary_out_id", $outIds)->where("status", "rejected")->get();
                        $fromDefectOutIds = $rejectedDefects->pluck("secondary_out_id")->unique()->values()->toArray();
                        $directOutIds = array_values(array_diff($outIds, $fromDefectOutIds));

                        if (count($fromDefectOutIds) > 0) {
                            foreach ($rejectedDefects as $rejectedDefect) {
                                $this->saveModifyLog($logType, "undo", "output_secondary_out_defect", $rejectedDefect->id, $dept, $rejectedDefect, array_merge((array) $rejectedDefect, ["status" => "defect"]));
                            }

                            foreach ($connection->table("output_secondary_out")->whereIn("id", $fromDefectOutIds)->get() as $out) {
                                $this->saveModifyLog($logType, "undo", "output_secondary_out", $out->id, $dept, $out, array_merge((array) $out, ["status" => "defect"]));
                            }

                            $connection->table("output_secondary_out_defect")->whereIn("secondary_out_id", $fromDefectOutIds)->where("status", "rejected")->update(["status" => "defect"]);
                            $affected += $connection->table("output_secondary_out")->whereIn("id", $fromDefectOutIds)->update(["status" => "defect"]);
                        }

                        if (count($directOutIds) > 0) {
                            $this->logModifyRows($logType, "undo", "output_secondary_out", $dept, $connection->table("output_secondary_out")->whereIn("id", $directOutIds)->get());

                            $affected += $connection->table("output_secondary_out")->whereIn("id", $directOutIds)->delete();
                        }

                        break;
                }

                $message = $affected." ".$label." berhasil di UNDO.";
            } else {
                $messages = [];

                if ($modifySize) {
                    // Size tujuan
                    $modSoDet = SoDet::selectRaw("so_det.id, act_costing.id id_ws, so_det.color, so_det.size")
                        ->leftJoin("so", "so.id", "=", "so_det.id_so")
                        ->leftJoin("act_costing", "act_costing.id", "=", "so.id_cost")
                        ->where("so_det.id", $request->mod_so_det_id)
                        ->first();

                    if (!$modSoDet) {
                        $connection->rollBack();

                        return $fail(400, "Size tujuan tidak ditemukan.");
                    }

                    // Master plan tujuan (tanggal plan asal & line yang sama)
                    $modMasterPlan = MasterPlan::select("master_plan.id")
                        ->where("tgl_plan", $this->masterPlanDate($request->master_plan_id))
                        ->where("id_ws", $modSoDet->id_ws)
                        ->where("color", $modSoDet->color)
                        ->where("sewing_line", $request->line)
                        ->whereRaw("(cancel IS NULL or cancel = 'N')")
                        ->first();

                    if (!$modMasterPlan) {
                        $connection->rollBack();

                        return $fail(400, "Master Plan untuk size tujuan tidak ditemukan.");
                    }

                    $updateData = [
                        "so_det_id" => $modSoDet->id,
                        "master_plan_id" => $modMasterPlan->id,
                    ];

                    // so_det secondary berasal dari output_rfts (rft_id di output_secondary_in)
                    $rftIds = $rows->pluck("rft_id")->unique()->values()->toArray();

                    foreach ($connection->table("output_rfts")->whereIn("id", $rftIds)->get() as $beforeRft) {
                        $this->saveModifyLog($logType, "modify", "output_rfts", $beforeRft->id, $dept, $beforeRft, array_merge((array) $beforeRft, $updateData));
                    }

                    $affected = $connection->table("output_rfts")->whereIn("id", $rftIds)->update($updateData);

                    // Reject In Finishing Proses ikut diubah
                    $affectedRejectIn = 0;
                    if (count($outIds) > 0) {
                        $rejectIns = $this->secondaryRejectInQuery($outIds)->get();

                        if ($rejectIns->isNotEmpty()) {
                            foreach ($rejectIns as $rejectIn) {
                                $this->saveModifyLog($logType, "modify", "output_reject_in", $rejectIn->id, $dept, $rejectIn, array_merge((array) $rejectIn, $updateData));
                            }

                            $affectedRejectIn = $connection->table("output_reject_in")->whereIn("id", $rejectIns->pluck("id")->toArray())->update($updateData);
                        }
                    }

                    $messages[] = $affected." ".$label." berhasil diubah ke ".$modSoDet->color." - ".$modSoDet->size.($affectedRejectIn > 0 ? " (".$affectedRejectIn." Reject In ikut diubah)" : "").".";
                }

                // Secondary tujuan (output_secondary_in.secondary_id)
                if ($modifySecondary) {
                    $secondaryInIds = $rows->filter(function ($row) use ($modSecondary) {
                        return $row->secondary_id != $modSecondary->id;
                    })->pluck("secondary_in_id")->values()->toArray();

                    $affectedSecondary = 0;
                    if (count($secondaryInIds) > 0) {
                        // updated_at di-set eksplisit agar tanggal IN di laporan tidak ikut berubah
                        $secondaryUpdate = ["secondary_id" => $modSecondary->id, "updated_at" => DB::raw("updated_at")];

                        foreach ($connection->table("output_secondary_in")->whereIn("id", $secondaryInIds)->get() as $beforeIn) {
                            $this->saveModifyLog($logType, "modify", "output_secondary_in", $beforeIn->id, $dept, $beforeIn, array_merge((array) $beforeIn, ["secondary_id" => $modSecondary->id]));
                        }

                        $affectedSecondary = $connection->table("output_secondary_in")->whereIn("id", $secondaryInIds)->update($secondaryUpdate);
                    }

                    $messages[] = $affectedSecondary." ".$label." berhasil diubah ke secondary ".$modSecondary->secondary.".";
                }

                // Tanggal tujuan : WIP -> tanggal IN, selain WIP -> tanggal OUT (IN ikut mundur jika lebih besar dari OUT)
                if ($modifyDate) {
                    $affectedDate = $this->modifySecondaryInOutDate($connection, $type, $inIds, $outIds, $modTanggal, $logType, $dept);

                    $messages[] = $affectedDate["main"]." ".$label." berhasil diubah ke tanggal ".$modTanggal.($affectedDate["in"] > 0 ? " (".$affectedDate["in"]." tanggal Secondary IN ikut diubah)" : "").".";
                }

                $message = implode("<br>", $messages);
            }

            $connection->commit();

            Log::channel("modifySecondaryInOut")->info("Modify Secondary In Out berhasil: ".$message, $logContext + ["output_secondary_in_ids" => $inIds]);

            return [
                "status" => 200,
                "message" => $message,
            ];
        } catch (\Throwable $e) {
            $connection->rollBack();

            Log::channel("modifySecondaryInOut")->error("Modify Secondary In Out error: ".$e->getMessage(), $logContext + ["trace" => $e->getTraceAsString()]);

            return [
                "status" => 500,
                "message" => "Terjadi kesalahan sistem: ".$e->getMessage(),
            ];
        }
    }

    // Ubah tanggal Secondary In Out (jam tetap, hanya tanggal yang diganti). $date sudah tervalidasi format Y-m-d.
    // WIP   : tanggal output_secondary_in
    // Lainnya: tanggal output_secondary_out (+ defect & reject-nya), output_secondary_in ikut mundur jika lebih besar dari OUT
    private function modifySecondaryInOutDate($connection, $type, $inIds, $outIds, $date, $logType, $dept) {
        $result = ["main" => 0, "in" => 0];

        $shiftSql = function ($column, $table = null) use ($date) {
            $prefix = $table ? $table."." : "";

            return "CONCAT('".$date."', ' ', COALESCE(TIME(".$prefix.$column."), TIME(".$prefix."created_at), '00:00:00'))";
        };

        $shift = function ($column) use ($shiftSql) {
            return DB::raw($shiftSql($column));
        };

        $logChanges = function ($tableName, $before, $after) use ($logType, $dept) {
            foreach ($before as $id => $beforeRow) {
                $this->saveModifyLog($logType, "modify", $tableName, $id, $dept, $beforeRow, isset($after[$id]) ? (array) $after[$id] : null);
            }
        };

        $changedIds = function ($table, $column, $ids) use ($connection, $date) {
            return $connection->table($table)
                ->whereIn($column, $ids)
                ->whereRaw("(DATE(created_at) != ? OR DATE(COALESCE(updated_at, created_at)) != ?)", [$date, $date])
                ->pluck("id")
                ->toArray();
        };

        if ($type == "wip_") {
            $ids = $changedIds("output_secondary_in", "id", $inIds);

            if (count($ids) > 0) {
                $before = $connection->table("output_secondary_in")->whereIn("id", $ids)->get()->keyBy("id");

                $result["main"] = $connection->table("output_secondary_in")->whereIn("id", $ids)->update([
                    "created_at" => $shift("created_at"),
                    "updated_at" => $shift("updated_at"),
                ]);

                $logChanges("output_secondary_in", $before, $connection->table("output_secondary_in")->whereIn("id", $ids)->get()->keyBy("id"));
            }

            return $result;
        }

        if (count($outIds) < 1) {
            return $result;
        }

        // OUT beserta defect & reject-nya
        $changedOutIds = $changedIds("output_secondary_out", "id", $outIds);

        if (count($changedOutIds) > 0) {
            $outBefore = $connection->table("output_secondary_out")->whereIn("id", $changedOutIds)->get()->keyBy("id");
            $defectBefore = $connection->table("output_secondary_out_defect")->whereIn("secondary_out_id", $changedOutIds)->get()->keyBy("id");
            $rejectBefore = $connection->table("output_secondary_out_reject")->whereIn("secondary_out_id", $changedOutIds)->get()->keyBy("id");

            $result["main"] = $connection->table("output_secondary_out")->whereIn("id", $changedOutIds)->update([
                "created_at" => $shift("created_at"),
                "updated_at" => $shift("updated_at"),
            ]);

            if ($defectBefore->isNotEmpty()) {
                $connection->table("output_secondary_out_defect")->whereIn("id", $defectBefore->keys()->toArray())->update([
                    "created_at" => $shift("created_at"),
                    "updated_at" => $shift("updated_at"),
                    "reworked_at" => DB::raw("CASE WHEN reworked_at IS NULL THEN NULL ELSE CONCAT('".$date."', ' ', TIME(reworked_at)) END"),
                ]);
            }

            if ($rejectBefore->isNotEmpty()) {
                $connection->table("output_secondary_out_reject")->whereIn("id", $rejectBefore->keys()->toArray())->update([
                    "created_at" => $shift("created_at"),
                    "updated_at" => $shift("updated_at"),
                ]);
            }

            $logChanges("output_secondary_out", $outBefore, $connection->table("output_secondary_out")->whereIn("id", $changedOutIds)->get()->keyBy("id"));
            $logChanges("output_secondary_out_defect", $defectBefore, $connection->table("output_secondary_out_defect")->whereIn("id", $defectBefore->keys()->toArray())->get()->keyBy("id"));
            $logChanges("output_secondary_out_reject", $rejectBefore, $connection->table("output_secondary_out_reject")->whereIn("id", $rejectBefore->keys()->toArray())->get()->keyBy("id"));
        }

        // IN yang lebih besar dari OUT ikut diubah (tanggal tujuan, maksimal sama dengan waktu OUT)
        $inMoveIds = $connection->table("output_secondary_in")
            ->join("output_secondary_out", "output_secondary_out.secondary_in_id", "=", "output_secondary_in.id")
            ->whereIn("output_secondary_out.id", $outIds)
            ->whereRaw("(output_secondary_in.created_at > output_secondary_out.created_at OR output_secondary_in.updated_at > output_secondary_out.created_at)")
            ->pluck("output_secondary_in.id")
            ->unique()
            ->values()
            ->toArray();

        if (count($inMoveIds) > 0) {
            $inBefore = $connection->table("output_secondary_in")->whereIn("id", $inMoveIds)->get()->keyBy("id");

            $connection->table("output_secondary_in")
                ->join("output_secondary_out", "output_secondary_out.secondary_in_id", "=", "output_secondary_in.id")
                ->whereIn("output_secondary_in.id", $inMoveIds)
                ->whereIn("output_secondary_out.id", $outIds)
                ->update([
                    "output_secondary_in.created_at" => DB::raw("CASE WHEN output_secondary_in.created_at > output_secondary_out.created_at THEN LEAST(".$shiftSql("created_at", "output_secondary_in").", output_secondary_out.created_at) ELSE output_secondary_in.created_at END"),
                    "output_secondary_in.updated_at" => DB::raw("CASE WHEN output_secondary_in.updated_at > output_secondary_out.created_at THEN LEAST(".$shiftSql("updated_at", "output_secondary_in").", output_secondary_out.created_at) ELSE output_secondary_in.updated_at END"),
                ]);

            $logChanges("output_secondary_in", $inBefore, $connection->table("output_secondary_in")->whereIn("id", $inMoveIds)->get()->keyBy("id"));

            $result["in"] = count($inMoveIds);
        }

        return $result;
    }

    // Master plan yang punya output di tanggal tersebut (berdasarkan tanggal output, bukan tgl_plan)
    // source : output (Modify Output) / defect_in_out / secondary_in_out / reject_in_out
    public function getMasterPlanByOutputDate(Request $request) {
        if (!$request->tanggal || !$request->line) {
            return [];
        }

        $date = $request->tanggal;
        $queries = [];

        switch ($request->source) {
            case "output":
                $dept = in_array($request->department, ["_packing", "_packing_po"]) ? $request->department : "";

                foreach ($dept == "_packing_po" ? ["output_rfts"] : ["output_rfts", "output_defects", "output_rejects"] as $table) {
                    $queries[] = [DB::connection("mysql_sb")->table($table.$dept." as output")->whereRaw(OutputDateFilter::on("output.created_at", $date)), "output.master_plan_id"];
                }

                if ($dept != "_packing_po") {
                    $queries[] = [
                        DB::connection("mysql_sb")->table("output_reworks".$dept." as output_reworks")
                            ->join("output_defects".$dept." as output", "output.id", "=", "output_reworks.defect_id")
                            ->whereRaw(OutputDateFilter::on("output_reworks.created_at", $date)),
                        "output.master_plan_id"
                    ];
                }

                break;
            case "defect_in_out":
                $planColumn = str_replace("so_det_id", "master_plan_id", $this->defectInOutSoDetColumn($request->department));

                foreach (["in_", "out_"] as $type) {
                    $queries[] = [$this->defectInOutBaseQuery($request->department, null)->whereRaw($this->defectInOutTypeCondition($type, $date)), $planColumn];
                }

                break;
            case "secondary_in_out":
                foreach (["wip_", "rft_", "defect_", "rework_", "reject_"] as $type) {
                    $queries[] = [$this->secondaryInOutBaseQuery(null)->whereRaw($this->secondaryInOutStatusCondition($type, $date)), "output_rfts.master_plan_id"];
                }

                break;
            case "reject_in_out":
                foreach (["in_", "out_", "reworked_"] as $type) {
                    $queries[] = [$this->rejectInOutBaseQuery($request->department, null)->whereRaw($this->rejectInOutStatusCondition($type, $date)), "output_reject_in.master_plan_id"];
                }

                break;
        }

        $masterPlanIds = collect($queries)
            ->flatMap(fn ($query) => $query[0]
                ->join("master_plan as plan_line", "plan_line.id", "=", $query[1])
                ->where("plan_line.sewing_line", $request->line)
                ->distinct()
                ->pluck("plan_line.id"))
            ->unique()
            ->values();

        return MasterPlan::selectRaw("
                master_plan.id,
                master_plan.tgl_plan as tanggal,
                master_plan.id_ws,
                act_costing.kpno as no_ws,
                act_costing.styleno as style,
                master_plan.color,
                master_plan.cancel
            ")
            ->leftJoin("act_costing", "act_costing.id", "=", "master_plan.id_ws")
            ->whereIn("master_plan.id", $masterPlanIds)
            ->orderBy("master_plan.tgl_plan", "desc")
            ->orderBy("act_costing.kpno", "asc")
            ->get();
    }

    // Modify Reject In Out (Undo & Ubah SO Det)
    public function modifyRejectInOut(Request $request) {
        $lines = UserLine::select('line_id', "username")->where('Groupp', 'SEWING')->whereRaw("(Locked != 1 || Locked IS NULL)")->orderBy('line_id', 'asc')->get();

        $orders = DB::connection('mysql_sb')->table('act_costing')->select('id', 'kpno', 'styleno')->where('status', '!=', 'CANCEL')->where('cost_date', '>=', '2023-01-01')->where('type_ws', 'STD')->orderBy('cost_date', 'desc')->orderBy('kpno', 'asc')->groupBy('kpno')->get();

        $grades = DB::connection('mysql_sb')->table('output_reject_in')->select('grade')->whereNotNull('grade')->where('grade', '!=', '')->groupBy('grade')->orderBy('grade', 'asc')->pluck('grade');

        return view("sewing.tools.modify-reject-in-out", ["lines" => $lines, "orders" => $orders, "grades" => $grades, "page" => "dashboard-sewing-eff"]);
    }

    // Department (qc / packing / finishing_proses / qc_fns_pck_return) -> [output_type di output_reject_in, suffix tabel output_rejects/defects/undo]
    private function rejectInOutDepartment($dept) {
        switch ($dept) {
            case "packing":
                return ["packing", "_packing"];
            case "finishing_proses":
                return ["finishing_proses", ""];
            case "qc_fns_pck_return":
                // Reject asal di output_reject_packing_po_return (tanpa suffix)
                return ["qc_fns_pck_return", ""];
        }

        return ["qc", ""];
    }

    // Status reject in berdasarkan output_reject_out_detail & status
    // $date (opsional) : tanggal output, IN -> tanggal reject in, OUT -> tanggal reject out, REWORKED -> tanggal rework (updated_at)
    private function rejectInOutStatusCondition($type, $date = null) {
        switch ($type) {
            case "in_":
                return "output_reject_out_detail.id IS NULL AND output_reject_in.status = 'rejected' AND ".OutputDateFilter::on("output_reject_in.created_at", $date);
            case "out_":
                return "output_reject_out_detail.id IS NOT NULL AND ".OutputDateFilter::on("output_reject_out_detail.created_at", $date);
            case "reworked_":
                return "output_reject_out_detail.id IS NULL AND output_reject_in.status = 'reworked' AND ".OutputDateFilter::on("output_reject_in.updated_at", $date);
        }

        return null;
    }

    // Base query output_reject_in + output_reject_out_detail, filter department, master plan & grade ('-' = tanpa grade)
    private function rejectInOutBaseQuery($dept, $masterPlanId, $grade = null) {
        [$outputType, $suffix] = $this->rejectInOutDepartment($dept);

        $query = DB::connection("mysql_sb")->table("output_reject_in")
            ->leftJoin("output_reject_out_detail", "output_reject_out_detail.reject_in_id", "=", "output_reject_in.id")
            ->where("output_reject_in.output_type", $outputType)
            ->when($masterPlanId, fn ($query) => $query->where("output_reject_in.master_plan_id", $masterPlanId))
            // Hanya data tanpa QR (kode_numbering null)
            ->whereNull("output_reject_in.kode_numbering");

        if ($outputType == "finishing_proses") {
            // Finishing Proses: reject_id = output_secondary_out_reject.id -> secondary out -> secondary in -> output_rfts (semua tanpa QR)
            $query->join("output_secondary_out_reject", "output_secondary_out_reject.id", "=", "output_reject_in.reject_id")
                ->join("output_secondary_out", "output_secondary_out.id", "=", "output_secondary_out_reject.secondary_out_id")
                ->join("output_secondary_in", "output_secondary_in.id", "=", "output_secondary_out.secondary_in_id")
                ->join("output_rfts", "output_rfts.id", "=", "output_secondary_in.rft_id")
                ->whereNull("output_secondary_out_reject.kode_numbering")
                ->whereNull("output_secondary_in.kode_numbering")
                ->whereNull("output_rfts.kode_numbering");
        }

        if ($grade == "-") {
            $query->whereRaw("(output_reject_in.grade IS NULL OR output_reject_in.grade = '')");
        } else if ($grade) {
            $query->where("output_reject_in.grade", $grade);
        }

        return $query;
    }

    // Response: [{ id_ws, ws, style, color, so_det_id, size, dest, reject_in, reject_out, reject_reworked }]
    public function getMasterPlanRejectInOutSize(Request $request) {
        if (!$request->id) {
            return [];
        }

        return $this->rejectInOutBaseQuery($request->department, $request->id, $request->grade)
            ->leftJoin("so_det", "so_det.id", "=", "output_reject_in.so_det_id")
            ->leftJoin("so", "so.id", "=", "so_det.id_so")
            ->leftJoin("act_costing", "act_costing.id", "=", "so.id_cost")
            ->selectRaw("
                act_costing.id as id_ws,
                act_costing.kpno as ws,
                act_costing.styleno as style,
                so_det.color,
                so_det.size,
                so_det.dest,
                output_reject_in.so_det_id,
                COUNT(DISTINCT CASE WHEN ".$this->rejectInOutStatusCondition("in_", $request->tanggal)." THEN output_reject_in.id END) as reject_in,
                COUNT(DISTINCT CASE WHEN ".$this->rejectInOutStatusCondition("out_", $request->tanggal)." THEN output_reject_in.id END) as reject_out,
                COUNT(DISTINCT CASE WHEN ".$this->rejectInOutStatusCondition("reworked_", $request->tanggal)." THEN output_reject_in.id END) as reject_reworked
            ")
            ->groupBy("output_reject_in.so_det_id")
            ->orderBy("so_det.id", "asc")
            ->get();
    }

    public function modifyRejectInOutAction(Request $request) {
        $typeLabels = ["in_" => "REJECT IN", "out_" => "REJECT OUT", "reworked_" => "REJECT REWORKED"];
        $isUndo = $request->action == "undo";
        $qty = (int) $request->qty;

        $logContext = [
            "action" => $isUndo ? "undo" : "modify",
            "request" => $request->only(["dept", "tanggal", "line", "master_plan_id", "grade", "so_det_id", "mod_so_det_id", "mod_tanggal", "mod_grade", "qty", "type"]),
            "user" => Auth::user() ? Auth::user()->username : null,
        ];

        $fail = function ($status, $message) use ($logContext) {
            Log::channel("modifyRejectInOut")->warning("Modify Reject In Out gagal: ".$message, $logContext);

            return ["status" => $status, "message" => $message];
        };

        if (!isset($typeLabels[$request->type])) {
            return $fail(400, "Tipe tidak valid.");
        }

        // Undo REJECT REWORKED dinonaktifkan: tanpa QR tidak bisa dipastikan RFT hasil rework belum ada (risiko double output)
        if ($isUndo && $request->type == "reworked_") {
            return $fail(400, "Undo REJECT REWORKED tidak tersedia.");
        }

        // Modify bisa ubah size, tanggal, grade, atau kombinasinya ('-' = tanpa grade)
        $modifySize = !$isUndo && $request->mod_so_det_id && $request->mod_so_det_id != $request->so_det_id;
        $modTanggal = !$isUndo && $request->mod_tanggal ? $request->mod_tanggal : null;
        $modifyGrade = !$isUndo && $request->mod_grade;
        $modGrade = $request->mod_grade == "-" ? null : $request->mod_grade;

        if (!$request->tanggal || !$request->line || !$request->master_plan_id || !$request->so_det_id || $qty <= 0 || (!$isUndo && !$request->mod_so_det_id && !$modTanggal && !$modifyGrade)) {
            return $fail(400, "Harap isi form dengan lengkap.");
        }

        if (!$isUndo && !$modifySize && !$modTanggal && !$modifyGrade) {
            return $fail(400, "Size tujuan sama dengan size asal.");
        }

        if ($modTanggal && ($dateError = $this->modifyDateError($modTanggal))) {
            return $fail(400, $dateError);
        }

        if ($modifyGrade && mb_strlen($request->mod_grade) > 50) {
            return $fail(400, "Grade tidak valid.");
        }

        if (checkClosingDate($request->tanggal)) {
            return $fail(400, "Data tidak dapat disimpan karena periode sudah ditutup.") + ["additional" => "Closing"];
        }

        [$outputType, $suffix] = $this->rejectInOutDepartment($request->dept);
        $isFinishingProses = $outputType == "finishing_proses";
        $isPackingReturn = $outputType == "qc_fns_pck_return";
        $rejectTable = $isPackingReturn ? "output_reject_packing_po_return" : "output_rejects".$suffix;
        $type = $request->type;
        $label = $typeLabels[$type];
        $logType = "reject_".rtrim($type, "_");
        $dept = $outputType;

        $connection = DB::connection("mysql_sb");
        $connection->beginTransaction();

        try {
            $rows = $this->rejectInOutBaseQuery($request->dept, $request->master_plan_id, $request->grade)
                ->selectRaw("output_reject_in.*, output_reject_out_detail.id as reject_out_detail_id, output_reject_out_detail.created_at as out_created_at".
                    // source_created_at : tanggal reject asal (untuk validasi tanggal tujuan REJECT IN)
                    ($isFinishingProses ? ", output_secondary_in.rft_id as fp_rft_id, output_rfts.created_at as fp_rft_created_at, output_secondary_out_reject.created_at as source_created_at" : ", (SELECT src.created_at FROM ".$rejectTable." src WHERE src.id = output_reject_in.reject_id) as source_created_at"))
                ->whereRaw($this->rejectInOutStatusCondition($type, $request->tanggal))
                ->where("output_reject_in.so_det_id", $request->so_det_id)
                ->orderBy("output_reject_in.id", "desc")
                ->limit($qty)
                ->lockForUpdate()
                ->get();

            if ($rows->isEmpty()) {
                $connection->rollBack();

                return $fail(400, "Data ".$label." tanpa kode numbering (QR) tidak ditemukan.");
            }

            // Validasi closing per data
            foreach ($rows as $row) {
                // Finishing Proses modify mengubah output_rfts, ikut cek closing RFT
                foreach (array_filter([$row->created_at, $row->out_created_at, ($isFinishingProses && $modifySize) ? $row->fp_rft_created_at : null]) as $date) {
                    if (checkClosingDate(date("Y-m-d", strtotime($date)))) {
                        $connection->rollBack();

                        return $fail(400, "Data ".$label." dengan ID : '".$row->id."' termasuk ke periode yang sudah ditutup.") + ["additional" => "Closing"];
                    }
                }

                // Tanggal tujuan tidak boleh sebelum tanggal source (REJECT IN : tanggal reject asal, OUT / REWORKED : tanggal reject in)
                if ($modTanggal) {
                    $sourceDate = $type == "in_" ? $row->source_created_at : $row->created_at;

                    if ($sourceDate && date("Y-m-d", strtotime($sourceDate)) > $modTanggal) {
                        $connection->rollBack();

                        return $fail(400, "Tanggal tujuan lebih kecil dari tanggal ".($type == "in_" ? "reject" : "reject in")." (".date("Y-m-d", strtotime($sourceDate)).") pada data ".$label." dengan ID : '".$row->id."'.");
                    }
                }
            }

            $rejectInIds = $rows->pluck("id")->toArray();

            if ($isUndo) {
                $qrs = $rows->pluck("kode_numbering")->filter()->unique()->values()->toArray();

                if (count($qrs) > 0) {
                    $fgQrs = DB::table("fg_stok_bpb_scan")
                        ->where("sumber_pemasukan", "REJECT")
                        ->whereIn("qr_code", $qrs)
                        ->pluck("qr_code")->unique()->toArray();

                    if (count($fgQrs) > 0) {
                        $connection->rollBack();

                        return $fail(400, "QR ".implode(", ", $fgQrs)." sudah masuk FG stock.");
                    }
                }


                if ($type == "out_") {
                    // REJECT OUT -> hapus dari reject out, kembali ke REJECT IN
                    $affected = $this->undoRejectOutDetail($rejectInIds, $logType, $dept);

                    $message = $affected." ".$label." berhasil di UNDO (kembali ke Reject In).";
                } else {
                    // REJECT IN -> hapus detail position, detail & reject in
                    $rejectInDetails = $connection->table("output_reject_in_detail")->whereIn("reject_in_id", $rejectInIds)->get();
                    $rejectInDetailIds = $rejectInDetails->pluck("id")->toArray();

                    if (count($rejectInDetailIds) > 0) {
                        $this->logModifyRows($logType, "undo", "output_reject_in_detail_position", $dept, $connection->table("output_reject_in_detail_position")->whereIn("reject_in_detail_id", $rejectInDetailIds)->get());
                        $connection->table("output_reject_in_detail_position")->whereIn("reject_in_detail_id", $rejectInDetailIds)->delete();
                    }

                    $this->logModifyRows($logType, "undo", "output_reject_in_detail", $dept, $rejectInDetails);
                    $connection->table("output_reject_in_detail")->whereIn("reject_in_id", $rejectInIds)->delete();

                    $this->logModifyRows($logType, "undo", "output_reject_in", $dept, $connection->table("output_reject_in")->whereIn("id", $rejectInIds)->get());
                    $affected = $connection->table("output_reject_in")->whereIn("id", $rejectInIds)->delete();

                    $message = $affected." ".$label." berhasil di UNDO.";
                }
            } else {
                $messages = [];

                if ($modifySize) {
                    // Size tujuan
                    $modSoDet = SoDet::selectRaw("so_det.id, act_costing.id id_ws, act_costing.kpno, act_costing.styleno, so_det.color, so_det.size")
                        ->leftJoin("so", "so.id", "=", "so_det.id_so")
                        ->leftJoin("act_costing", "act_costing.id", "=", "so.id_cost")
                        ->where("so_det.id", $request->mod_so_det_id)
                        ->first();

                    if (!$modSoDet) {
                        $connection->rollBack();

                        return $fail(400, "Size tujuan tidak ditemukan.");
                    }

                    // Master plan tujuan (tanggal plan asal & line yang sama)
                    $modMasterPlan = MasterPlan::select("master_plan.id")
                        ->where("tgl_plan", $this->masterPlanDate($request->master_plan_id))
                        ->where("id_ws", $modSoDet->id_ws)
                        ->where("color", $modSoDet->color)
                        ->where("sewing_line", $request->line)
                        ->whereRaw("(cancel IS NULL or cancel = 'N')")
                        ->first();

                    if (!$modMasterPlan) {
                        $connection->rollBack();

                        return $fail(400, "Master Plan untuk size tujuan tidak ditemukan.");
                    }

                    $updateData = [
                        "so_det_id" => $modSoDet->id,
                        "master_plan_id" => $modMasterPlan->id,
                    ];

                    // Return packing asal : pastikan bisa dipindah ke size tujuan sebelum ada yang diubah
                    $packingReturns = collect();
                    if ($isPackingReturn) {
                        [$packingReturns, $packingReturnError] = $this->packingReturnsForSizeChange($rows->pluck("reject_id")->filter()->unique()->values()->toArray(), $modSoDet);

                        if ($packingReturnError) {
                            $connection->rollBack();

                            return $fail(400, $packingReturnError);
                        }
                    }

                    // Reject In
                    foreach ($connection->table("output_reject_in")->whereIn("id", $rejectInIds)->get() as $beforeRejectIn) {
                        $this->saveModifyLog($logType, "modify", "output_reject_in", $beforeRejectIn->id, $dept, $beforeRejectIn, array_merge((array) $beforeRejectIn, $updateData));
                    }

                    $affected = $connection->table("output_reject_in")->whereIn("id", $rejectInIds)->update($updateData);

                    // Reject asal (output_rejects) & defect asal ikut diubah
                    $rejectIds = $rows->pluck("reject_id")->filter()->unique()->values()->toArray();
                    $affectedReject = 0;
                    $affectedDefect = 0;

                    if ($isFinishingProses) {
                        // Finishing Proses: so_det asal ada di output_rfts (QC RFT ikut berubah) + Reject In Finishing Proses lain dari RFT tersebut
                        $rftIds = $rows->pluck("fp_rft_id")->filter()->unique()->values()->toArray();

                        [$affectedRft, $affectedOtherRejectIn] = $this->updateFinishingProsesRft($rftIds, $updateData, $logType, $dept, $rejectInIds);

                        $message = $affected." ".$label." berhasil diubah ke ".$modSoDet->color." - ".$modSoDet->size.
                            ($affectedRft > 0 ? "<br>".$affectedRft." Garment (QC RFT & Secondary) ikut diubah" : "").
                            ($affectedOtherRejectIn > 0 ? "<br>".$affectedOtherRejectIn." Reject In Finishing Proses lain dari garment yang sama ikut diubah" : "").".";
                    } else if ($isPackingReturn) {
                        [$affectedReturn, $affectedReject, $affectedDefect, $affectedOtherRejectIn] = $this->updatePackingReturnSize($packingReturns, $modSoDet, $updateData, $logType, $dept, $rejectInIds);

                        $message = $affected." ".$label." berhasil diubah ke ".$modSoDet->color." - ".$modSoDet->size.
                            ($affectedReturn > 0 ? "<br>".$affectedReturn." Return Packing ikut diubah" : "").
                            ($affectedReject > 0 ? "<br>".$affectedReject." Reject ikut diubah" : "").
                            ($affectedDefect > 0 ? "<br>".$affectedDefect." Defect ikut diubah" : "").
                            ($affectedOtherRejectIn > 0 ? "<br>".$affectedOtherRejectIn." Reject In lain dari return yang sama ikut diubah" : "").".";
                    } else if (count($rejectIds) > 0) {
                        $beforeRejects = $connection->table("output_rejects".$suffix)->whereIn("id", $rejectIds)->whereNull("kode_numbering")->get();

                        foreach ($beforeRejects as $beforeReject) {
                            $this->saveModifyLog($logType, "modify", "output_rejects".$suffix, $beforeReject->id, $dept, $beforeReject, array_merge((array) $beforeReject, $updateData));
                        }

                        $affectedReject = $connection->table("output_rejects".$suffix)->whereIn("id", $rejectIds)->whereNull("kode_numbering")->update($updateData);

                        $defectIds = $beforeRejects->pluck("defect_id")->filter()->unique()->values()->toArray();

                        if (count($defectIds) > 0) {
                            foreach ($connection->table("output_defects".$suffix)->whereIn("id", $defectIds)->whereNull("kode_numbering")->get() as $beforeDefect) {
                                $this->saveModifyLog($logType, "modify", "output_defects".$suffix, $beforeDefect->id, $dept, $beforeDefect, array_merge((array) $beforeDefect, $updateData));
                            }

                            $affectedDefect = $connection->table("output_defects".$suffix)->whereIn("id", $defectIds)->whereNull("kode_numbering")->update($updateData);
                        }
                    }

                    if (!$isFinishingProses && !$isPackingReturn) {
                        $message = $affected." ".$label." berhasil diubah ke ".$modSoDet->color." - ".$modSoDet->size.
                            ($affectedReject > 0 ? "<br>".$affectedReject." Reject ikut diubah" : "").
                            ($affectedDefect > 0 ? "<br>".$affectedDefect." Defect ikut diubah" : "").".";
                    }

                    $messages[] = $message;
                }

                // Tanggal tujuan (jam tetap) : IN -> output_reject_in.created_at, OUT -> output_reject_out_detail, REWORKED -> output_reject_in.updated_at
                if ($modTanggal) {
                    if ($type == "out_") {
                        $affectedDate = $this->shiftRowsDate("output_reject_out_detail", $rows->pluck("reject_out_detail_id")->toArray(), $modTanggal, $logType, $dept);
                    } else {
                        $affectedDate = $this->shiftRowsDate("output_reject_in", $rejectInIds, $modTanggal, $logType, $dept, $type == "in_" ? ["created_at", "updated_at"] : ["updated_at"]);
                    }

                    $messages[] = $affectedDate." ".$label." berhasil diubah ke tanggal ".$modTanggal.".";
                }

                // Grade
                if ($modifyGrade) {
                    $gradeRows = $connection->table("output_reject_in")->whereIn("id", $rejectInIds)->get()->filter(function ($row) use ($modGrade) {
                        return (string) $row->grade !== (string) $modGrade;
                    });

                    foreach ($gradeRows as $gradeRow) {
                        $this->saveModifyLog($logType, "modify", "output_reject_in", $gradeRow->id, $dept, $gradeRow, array_merge((array) $gradeRow, ["grade" => $modGrade]));
                    }

                    $affectedGrade = $gradeRows->isNotEmpty() ? $connection->table("output_reject_in")->whereIn("id", $gradeRows->pluck("id")->toArray())->update(["grade" => $modGrade, "updated_at" => DB::raw("updated_at")]) : 0;

                    $messages[] = $affectedGrade." ".$label." berhasil diubah ke grade ".($modGrade ?: "(tanpa grade)").".";
                }

                $message = implode("<br>", $messages);
            }

            $connection->commit();

            Log::channel("modifyRejectInOut")->info("Modify Reject In Out berhasil: ".$message, $logContext + ["output_reject_in_ids" => $rejectInIds]);

            return [
                "status" => 200,
                "message" => $message,
            ];
        } catch (\Throwable $e) {
            $connection->rollBack();

            Log::channel("modifyRejectInOut")->error("Modify Reject In Out error: ".$e->getMessage(), $logContext + ["trace" => $e->getTraceAsString()]);

            return [
                "status" => 500,
                "message" => "Terjadi kesalahan sistem: ".$e->getMessage(),
            ];
        }
    }

    // Return packing (tanpa QR) dari reject yang akan diubah size-nya + PO tujuan (new_ppic_master_id). Return : [returns, pesan error atau null]
    private function packingReturnsForSizeChange($rejectIds, $modSoDet) {
        $connection = DB::connection("mysql_sb");

        $returns = $connection->table("output_rfts_packing_po_return")
            ->whereNull("kode_numbering")
            ->whereIn("id", $connection->table("output_reject_packing_po_return")->whereIn("id", $rejectIds)->pluck("output_rfts_packing_po_return_id"))
            ->lockForUpdate()
            ->get();

        foreach ($returns as $return) {
            if (checkClosingDate($return->created_at)) {
                return [$returns, "Data return packing dengan ID : '".$return->id."' termasuk ke periode yang sudah ditutup."];
            }

            // PO yang sama untuk size tujuan (kolom po di return bisa berbeda jika nama PO sudah diubah)
            $pos = array_filter([$return->po, DB::table("ppic_master_so")->where("id", $return->ppic_master_id)->value("po")]);

            $return->new_ppic_master_id = DB::table("ppic_master_so")->where("id_so_det", $modSoDet->id)->whereIn("po", $pos)->orderBy("id", "desc")->value("id");

            if (!$return->new_ppic_master_id) {
                return [$returns, "PO '".$return->po."' tidak memiliki size tujuan (".$modSoDet->kpno." - ".$modSoDet->color." - ".$modSoDet->size.")."];
            }
        }

        return [$returns, null];
    }

    // Ubah size return packing beserta semua reject, defect & reject in dari return tersebut, dipakai di dalam transaksi
    private function updatePackingReturnSize($returns, $modSoDet, $updateData, $logType, $dept, $excludeRejectInIds = []) {
        $connection = DB::connection("mysql_sb");

        $updateRows = function ($table, $rows, $data) use ($connection, $logType, $dept) {
            foreach ($rows as $row) {
                $this->saveModifyLog($logType, "modify", $table, $row->id, $dept, $row, array_merge((array) $row, $data));
            }

            return $rows->isNotEmpty() ? $connection->table($table)->whereIn("id", $rows->pluck("id")->toArray())->update($data) : 0;
        };

        $affectedReturn = 0;
        foreach ($returns->groupBy("new_ppic_master_id") as $ppicMasterId => $poReturns) {
            $before = $connection->table("output_rfts_packing_po_return")->whereIn("id", $poReturns->pluck("id"))->get();

            // Return menyimpan salinan ws, style, color & size (dipakai report)
            $affectedReturn += $updateRows("output_rfts_packing_po_return", $before, $updateData + [
                "ppic_master_id" => $ppicMasterId,
                "act_costing_id" => $modSoDet->id_ws,
                "kpno" => $modSoDet->kpno,
                "style" => $modSoDet->styleno,
                "color" => $modSoDet->color,
                "size" => $modSoDet->size,
            ]);
        }

        $rejects = $connection->table("output_reject_packing_po_return")->whereIn("output_rfts_packing_po_return_id", $returns->pluck("id"))->get();
        $defects = $connection->table("output_defect_packing_po_return")->whereIn("output_rfts_packing_po_return_id", $returns->pluck("id"))->get();

        // Satu return bisa punya lebih dari satu reject (input dobel)
        $otherRejectIns = $connection->table("output_reject_in")
            ->where("output_type", "qc_fns_pck_return")
            ->whereIn("reject_id", $rejects->pluck("id"))
            ->whereNotIn("id", $excludeRejectInIds)
            ->get();

        return [
            $affectedReturn,
            $updateRows("output_reject_packing_po_return", $rejects, $updateData),
            $updateRows("output_defect_packing_po_return", $defects, $updateData),
            $updateRows("output_reject_in", $otherRejectIns, $updateData),
        ];
    }

    // Hapus reject out detail (+ gudang stok & header reject out yang kosong), dipakai di dalam transaksi
    private function undoRejectOutDetail($rejectInIds, $logType, $dept) {
        $connection = DB::connection("mysql_sb");

        $rejectOutDetails = $connection->table("output_reject_out_detail")->whereIn("reject_in_id", $rejectInIds)->get();
        if ($rejectOutDetails->isEmpty()) {
            return 0;
        }

        $rejectOutDetailIds = $rejectOutDetails->pluck("id")->toArray();
        $rejectOutIds = $rejectOutDetails->pluck("reject_out_id")->filter()->unique()->values()->toArray();

        // Gudang stok (output_gudang_stok.reject_out_id = output_reject_out_detail.id, lihat model OutputGudangStok)
        $gudangStoks = $connection->table("output_gudang_stok")->whereIn("reject_out_id", $rejectOutDetailIds)->get();

        if ($gudangStoks->isNotEmpty()) {
            $this->logModifyRows($logType, "undo", "output_gudang_stok", $dept, $gudangStoks);

            // Catat ke output_undo_gudang_stok (sama seperti undo gudang stok di tools lain)
            $this->insertUndoRows($logType, "output_undo_gudang_stok", $dept, $gudangStoks->map(function ($gudangStok) {
                return [
                    "kode_numbering" => $gudangStok->kode_numbering,
                    "output_id" => $gudangStok->id,
                    "so_det_id" => $gudangStok->so_det_id,
                    "reject_out_id" => $gudangStok->reject_out_id,
                    "packing_po_id" => $gudangStok->packing_po_id,
                    "type" => $gudangStok->type,
                    // created_by di tabel undo bigint, di gudang stok varchar
                    "created_by" => is_numeric($gudangStok->created_by) ? $gudangStok->created_by : null,
                    "created_by_username" => $gudangStok->created_by_username,
                    "created_by_line" => $gudangStok->created_by_line,
                    "created_at" => $gudangStok->created_at,
                    "updated_at" => $gudangStok->updated_at,
                    "undo_by_nds" => Auth::user()->id,
                    "undo_at" => Carbon::now(),
                ];
            })->toArray());

            $connection->table("output_gudang_stok")->whereIn("id", $gudangStoks->pluck("id")->toArray())->delete();
        }

        $this->logModifyRows($logType, "undo", "output_reject_out_detail", $dept, $rejectOutDetails);
        $affected = $connection->table("output_reject_out_detail")->whereIn("id", $rejectOutDetailIds)->delete();

        // Hapus header reject out yang sudah tidak punya detail
        if (count($rejectOutIds) > 0) {
            $emptyRejectOuts = $connection->table("output_reject_out")
                ->whereIn("id", $rejectOutIds)
                ->whereNotExists(function ($q) {
                    $q->selectRaw("1")->from("output_reject_out_detail")->whereColumn("output_reject_out_detail.reject_out_id", "output_reject_out.id");
                })
                ->get();

            if ($emptyRejectOuts->isNotEmpty()) {
                $this->logModifyRows($logType, "undo", "output_reject_out", $dept, $emptyRejectOuts);
                $connection->table("output_reject_out")->whereIn("id", $emptyRejectOuts->pluck("id")->toArray())->delete();
            }
        }

        return $affected;
    }

    // Reject In Finishing Proses terhubung lewat output_reject_in.reject_id = output_secondary_out_reject.id
    private function secondaryRejectInQuery($secondaryOutIds) {
        return DB::connection("mysql_sb")->table("output_reject_in")
            ->where("output_type", "finishing_proses")
            ->whereIn("reject_id", function ($q) use ($secondaryOutIds) {
                $q->select("id")->from("output_secondary_out_reject")->whereIn("secondary_out_id", count($secondaryOutIds) > 0 ? $secondaryOutIds : [0]);
            });
    }

    // Log setiap baris yang akan dihapus ke output_modify_logs
    private function logModifyRows($type, $actionType, $tableName, $dept, $rows) {
        foreach ($rows as $row) {
            $this->saveModifyLog($type, $actionType, $tableName, $row->id, $dept, $row, null);
        }
    }

    // Catat ke tabel output_undo* + log id-nya, supaya baris undo ikut dihapus saat direstore dari Riwayat Undo
    private function insertUndoRows($type, $undoTable, $dept, $undoRows) {
        foreach ($undoRows as $undoRow) {
            $undoId = DB::connection("mysql_sb")->table($undoTable)->insertGetId($undoRow);

            $this->saveModifyLog($type, "insert", $undoTable, $undoId, $dept, null, $undoRow);
        }
    }

    // Log baris yang diubah saat undo (belum di-update)
    private function logUndoUpdate($type, $tableName, $dept, $rows, $after) {
        foreach ($rows as $row) {
            $this->saveModifyLog($type, "undo", $tableName, $row->id, $dept, $row, array_merge((array) $row, $after));
        }
    }

    // Baris output_undo untuk undo rework. output_defect_id wajib ada supaya restore memakai defect aslinya, bukan membuat defect baru
    private function reworkUndoRow($defect, $rework, $rft) {
        return [
            "master_plan_id" => $rft->master_plan_id ?? $defect->master_plan_id,
            "so_det_id" => $rft->so_det_id ?? $defect->so_det_id,
            "output_rft_id" => $rft->id ?? null,
            "output_defect_id" => $defect->id,
            "output_rework_id" => $rework->id,
            "kode_numbering" => $rft->kode_numbering ?? $defect->kode_numbering,
            "keterangan" => "defect-rework",
            "defect_type_id" => $defect->defect_type_id,
            "defect_area_id" => $defect->defect_area_id,
            "defect_area_x" => $defect->defect_area_x,
            "defect_area_y" => $defect->defect_area_y,
            "created_by" => $rft->created_by ?? $rework->created_by ?? $defect->created_by,
            "undo_by_nds" => Auth::user()->id,
            "undo_at" => Carbon::now(),
            "created_at" => $rework->created_at,
            "updated_at" => $rework->updated_at,
        ];
    }

    // Department (qc / packing / finishing_proses) -> [output_type di output_defect_in_out, suffix tabel output_defects/reworks/rfts]
    private function defectInOutDepartment($dept) {
        switch ($dept) {
            case "packing":
                return ["packing", "_packing"];
            case "finishing_proses":
                return ["finishing_proses", ""];
        }

        return ["qc", ""];
    }

    // Kolom so_det asal: qc/packing di output_defects, finishing proses di output_rfts (lewat secondary out defect -> out -> in)
    private function defectInOutSoDetColumn($dept) {
        return $this->defectInOutDepartment($dept)[0] == "finishing_proses" ? "output_rfts.so_det_id" : "output_defects.so_det_id";
    }

    // Base query output_defect_in_out + defect asal, filter master plan & type (output_defect_types.allocation)
    // Status defect in out. $date (opsional) : tanggal output, IN -> tanggal defect in, OUT -> tanggal defect out (reworked_at)
    private function defectInOutTypeCondition($type, $date = null) {
        return $type == "in_"
            ? "output_defect_in_out.status = 'defect' AND ".OutputDateFilter::on("output_defect_in_out.created_at", $date)
            : "output_defect_in_out.status = 'reworked' AND ".OutputDateFilter::on("output_defect_in_out.reworked_at", $date);
    }

    private function defectInOutBaseQuery($dept, $masterPlanId, $allocation = null) {
        [$outputType, $suffix] = $this->defectInOutDepartment($dept);

        $query = DB::connection("mysql_sb")->table("output_defect_in_out")
            ->where("output_defect_in_out.output_type", $outputType)
            // Hanya data tanpa QR (kode_numbering null)
            ->whereNull("output_defect_in_out.kode_numbering");

        if ($outputType == "finishing_proses") {
            // Finishing Proses: defect_id = output_secondary_out_defect.id, so_det dari output_rfts
            $query->join("output_secondary_out_defect", "output_secondary_out_defect.id", "=", "output_defect_in_out.defect_id")
                ->join("output_secondary_out", "output_secondary_out.id", "=", "output_secondary_out_defect.secondary_out_id")
                ->join("output_secondary_in", "output_secondary_in.id", "=", "output_secondary_out.secondary_in_id")
                ->join("output_rfts", "output_rfts.id", "=", "output_secondary_in.rft_id")
                ->when($masterPlanId, fn ($query) => $query->where("output_rfts.master_plan_id", $masterPlanId))
                ->whereNull("output_secondary_out_defect.kode_numbering")
                ->whereNull("output_secondary_in.kode_numbering")
                ->whereNull("output_rfts.kode_numbering");

            $defectTypeColumn = "output_secondary_out_defect.defect_type_id";
        } else {
            $query->join("output_defects".$suffix." as output_defects", "output_defects.id", "=", "output_defect_in_out.defect_id")
                ->when($masterPlanId, fn ($query) => $query->where("output_defects.master_plan_id", $masterPlanId))
                ->whereNull("output_defects.kode_numbering");

            $defectTypeColumn = "output_defects.defect_type_id";
        }

        if ($allocation) {
            $query->join("output_defect_types", "output_defect_types.id", "=", $defectTypeColumn)
                ->where("output_defect_types.allocation", $allocation);
        }

        return $query;
    }

    // Finishing Proses: ubah so_det di output_rfts (tanpa QR) + semua Reject In Finishing Proses dari RFT tersebut. Dipakai di dalam transaksi
    private function updateFinishingProsesRft($rftIds, $updateData, $logType, $dept, $excludeRejectInIds = []) {
        $connection = DB::connection("mysql_sb");

        if (count($rftIds) < 1) {
            return [0, 0];
        }

        $beforeRfts = $connection->table("output_rfts")->whereIn("id", $rftIds)->whereNull("kode_numbering")->get();
        foreach ($beforeRfts as $beforeRft) {
            $this->saveModifyLog($logType, "modify", "output_rfts", $beforeRft->id, $dept, $beforeRft, array_merge((array) $beforeRft, $updateData));
        }

        $affectedRft = $connection->table("output_rfts")->whereIn("id", $rftIds)->whereNull("kode_numbering")->update($updateData);

        $rejectIns = $connection->table("output_reject_in")
            ->where("output_type", "finishing_proses")
            ->whereNull("kode_numbering")
            ->whereNotIn("id", count($excludeRejectInIds) > 0 ? $excludeRejectInIds : [0])
            ->whereIn("reject_id", function ($q) use ($rftIds) {
                $q->select("output_secondary_out_reject.id")
                    ->from("output_secondary_out_reject")
                    ->join("output_secondary_out", "output_secondary_out.id", "=", "output_secondary_out_reject.secondary_out_id")
                    ->join("output_secondary_in", "output_secondary_in.id", "=", "output_secondary_out.secondary_in_id")
                    ->whereIn("output_secondary_in.rft_id", $rftIds);
            })
            ->get();

        $affectedRejectIn = 0;
        if ($rejectIns->isNotEmpty()) {
            foreach ($rejectIns as $rejectIn) {
                $this->saveModifyLog($logType, "modify", "output_reject_in", $rejectIn->id, $dept, $rejectIn, array_merge((array) $rejectIn, $updateData));
            }

            $affectedRejectIn = $connection->table("output_reject_in")->whereIn("id", $rejectIns->pluck("id")->toArray())->update($updateData);
        }

        return [$affectedRft, $affectedRejectIn];
    }

    // Response: [{ id_ws, ws, style, color, so_det_id, size, dest, defect_in, defect_out }]
    public function getMasterPlanDefectInOutSize(Request $request) {
        if (!$request->id) {
            return [];
        }

        $soDetColumn = $this->defectInOutSoDetColumn($request->department);

        return $this->defectInOutBaseQuery($request->department, $request->id, $request->allocation)
            ->leftJoin("so_det", "so_det.id", "=", $soDetColumn)
            ->leftJoin("so", "so.id", "=", "so_det.id_so")
            ->leftJoin("act_costing", "act_costing.id", "=", "so.id_cost")
            ->selectRaw("
                act_costing.id as id_ws,
                act_costing.kpno as ws,
                act_costing.styleno as style,
                so_det.color,
                so_det.size,
                so_det.dest,
                ".$soDetColumn." as so_det_id,
                SUM(CASE WHEN ".$this->defectInOutTypeCondition("in_", $request->tanggal)." THEN 1 ELSE 0 END) as defect_in,
                SUM(CASE WHEN ".$this->defectInOutTypeCondition("out_", $request->tanggal)." THEN 1 ELSE 0 END) as defect_out
            ")
            ->groupBy($soDetColumn)
            ->orderBy("so_det.id", "asc")
            ->get();
    }

    public function modifyDefectInOutAction(Request $request) {
        $statusMap = ["in_" => "defect", "out_" => "reworked"];
        $isUndo = $request->action == "undo";
        $qty = (int) $request->qty;

        $logContext = [
            "action" => $isUndo ? "undo" : "modify",
            "request" => $request->only(["dept", "tanggal", "line", "master_plan_id", "allocation", "so_det_id", "mod_so_det_id", "mod_tanggal", "qty", "type"]),
            "user" => Auth::user() ? Auth::user()->username : null,
        ];

        $fail = function ($status, $message) use ($logContext) {
            Log::channel("modifyDefectInOut")->warning("Modify Defect In Out gagal: ".$message, $logContext);

            return ["status" => $status, "message" => $message];
        };

        if (!isset($statusMap[$request->type])) {
            return $fail(400, "Tipe tidak valid.");
        }

        // Modify bisa ubah size, tanggal, atau keduanya
        $modifySize = !$isUndo && $request->mod_so_det_id && $request->mod_so_det_id != $request->so_det_id;
        $modTanggal = !$isUndo && $request->mod_tanggal ? $request->mod_tanggal : null;

        if (!$request->tanggal || !$request->line || !$request->master_plan_id || !$request->so_det_id || $qty <= 0 || (!$isUndo && !$request->mod_so_det_id && !$modTanggal)) {
            return $fail(400, "Harap isi form dengan lengkap.");
        }

        if (!$isUndo && !$modifySize && !$modTanggal) {
            return $fail(400, "Size tujuan sama dengan size asal.");
        }

        if ($modTanggal && ($dateError = $this->modifyDateError($modTanggal))) {
            return $fail(400, $dateError);
        }

        if (checkClosingDate($request->tanggal)) {
            return $fail(400, "Data tidak dapat disimpan karena periode sudah ditutup.") + ["additional" => "Closing"];
        }

        [$outputType, $suffix] = $this->defectInOutDepartment($request->dept);
        $isFinishingProses = $outputType == "finishing_proses";
        $dept = $outputType;
        $status = $statusMap[$request->type];
        $logType = $request->type == "in_" ? "defect_in" : "defect_out";

        $connection = DB::connection("mysql_sb");
        $connection->beginTransaction();

        try {
            $rows = $this->defectInOutBaseQuery($request->dept, $request->master_plan_id, $request->allocation)
                ->selectRaw("output_defect_in_out.*".($isFinishingProses ? ", output_secondary_in.rft_id as fp_rft_id, output_rfts.created_at as fp_rft_created_at, output_secondary_out_defect.created_at as source_created_at" : ", output_defects.created_at as source_created_at"))
                ->whereRaw($this->defectInOutTypeCondition($request->type, $request->tanggal))
                ->where($this->defectInOutSoDetColumn($request->dept), $request->so_det_id)
                ->orderBy("output_defect_in_out.id", "desc")
                ->limit($qty)
                ->lockForUpdate()
                ->get();

            if ($rows->isEmpty()) {
                $connection->rollBack();

                return $fail(400, "Data Defect In Out tanpa kode numbering (QR) tidak ditemukan.");
            }

            // Validasi closing per data
            foreach ($rows as $row) {
                // Finishing Proses modify mengubah output_rfts, ikut cek closing RFT
                $dates = array_filter([$row->created_at, ($isFinishingProses && $modifySize) ? $row->fp_rft_created_at : null]);

                foreach ($dates as $date) {
                    if (checkClosingDate(date("Y-m-d", strtotime($date)))) {
                        $connection->rollBack();

                        return $fail(400, "Data Defect In Out dengan ID : '".$row->id."' termasuk ke periode yang sudah ditutup.") + ["additional" => "Closing"];
                    }
                }

                // Tanggal tujuan tidak boleh sebelum tanggal source (DEFECT IN : tanggal defect, DEFECT OUT : tanggal defect in)
                if ($modTanggal) {
                    $sourceDate = $status == "defect" ? $row->source_created_at : $row->created_at;

                    if ($sourceDate && date("Y-m-d", strtotime($sourceDate)) > $modTanggal) {
                        $connection->rollBack();

                        return $fail(400, "Tanggal tujuan lebih kecil dari tanggal ".($status == "defect" ? "defect" : "defect in")." (".date("Y-m-d", strtotime($sourceDate)).") pada data Defect In Out dengan ID : '".$row->id."'.");
                    }
                }
            }

            $inOutIds = $rows->pluck("id")->toArray();

            if ($isUndo) {
                // Data asli (tanpa kolom tambahan join) untuk log
                $beforeInOuts = $connection->table("output_defect_in_out")->whereIn("id", $inOutIds)->get();

                if ($status == "reworked") {
                    // DEFECT OUT -> kembali ke DEFECT IN (sama seperti Undo Defect In Out)
                    foreach ($beforeInOuts as $row) {
                        $this->saveModifyLog($logType, "undo", "output_defect_in_out", $row->id, $dept, $row, array_merge((array) $row, ["status" => "defect"]));
                    }

                    $affected = $connection->table("output_defect_in_out")->whereIn("id", $inOutIds)->update(["status" => "defect"]);

                    $message = $affected." DEFECT OUT berhasil di UNDO menjadi DEFECT IN.";
                } else {
                    // DEFECT IN -> hapus data in out
                    foreach ($beforeInOuts as $row) {
                        $this->saveModifyLog($logType, "undo", "output_defect_in_out", $row->id, $dept, $row, null);
                    }

                    $affected = $connection->table("output_defect_in_out")->whereIn("id", $inOutIds)->delete();

                    $message = $affected." DEFECT IN berhasil di UNDO.";
                }
            } else {
                $messages = [];

                if ($modifySize) {
                    // Size tujuan
                    $modSoDet = SoDet::selectRaw("so_det.id, act_costing.id id_ws, so_det.color, so_det.size")
                        ->leftJoin("so", "so.id", "=", "so_det.id_so")
                        ->leftJoin("act_costing", "act_costing.id", "=", "so.id_cost")
                        ->where("so_det.id", $request->mod_so_det_id)
                        ->first();

                    if (!$modSoDet) {
                        $connection->rollBack();

                        return $fail(400, "Size tujuan tidak ditemukan.");
                    }

                    // Master plan tujuan (tanggal plan asal & line yang sama)
                    $modMasterPlan = MasterPlan::select("master_plan.id")
                        ->where("tgl_plan", $this->masterPlanDate($request->master_plan_id))
                        ->where("id_ws", $modSoDet->id_ws)
                        ->where("color", $modSoDet->color)
                        ->where("sewing_line", $request->line)
                        ->whereRaw("(cancel IS NULL or cancel = 'N')")
                        ->first();

                    if (!$modMasterPlan) {
                        $connection->rollBack();

                        return $fail(400, "Master Plan untuk size tujuan tidak ditemukan.");
                    }

                    $updateData = [
                        "so_det_id" => $modSoDet->id,
                        "master_plan_id" => $modMasterPlan->id,
                    ];

                    $defectIds = $rows->pluck("defect_id")->unique()->values()->toArray();
                    $selectedLabel = count($inOutIds)." ".($status == "defect" ? "DEFECT IN" : "DEFECT OUT")." dipilih";

                    if ($isFinishingProses) {
                        // Finishing Proses: so_det ada di output_rfts (QC RFT ikut berubah) + Reject In Finishing Proses dari RFT tersebut
                        $rftIds = $rows->pluck("fp_rft_id")->unique()->values()->toArray();

                        [$affected, $affectedRejectIn] = $this->updateFinishingProsesRft($rftIds, $updateData, $logType, $dept);

                        // Semua defect in/out finishing proses dari RFT tersebut ikut berpindah
                        $movedInOut = $connection->table("output_defect_in_out")
                            ->where("output_type", "finishing_proses")
                            ->whereIn("defect_id", function ($q) use ($rftIds) {
                                $q->select("output_secondary_out_defect.id")
                                    ->from("output_secondary_out_defect")
                                    ->join("output_secondary_out", "output_secondary_out.id", "=", "output_secondary_out_defect.secondary_out_id")
                                    ->join("output_secondary_in", "output_secondary_in.id", "=", "output_secondary_out.secondary_in_id")
                                    ->whereIn("output_secondary_in.rft_id", $rftIds);
                            })
                            ->count();

                        $message = $affected." Garment (".$selectedLabel.") berhasil diubah ke ".$modSoDet->color." - ".$modSoDet->size.
                            "<br>Size QC RFT & Secondary garment tersebut ikut berubah".
                            ($movedInOut > count($inOutIds) ? "<br>Total ".$movedInOut." data Defect In/Out ikut berpindah karena garment yang sama" : "").
                            ($affectedRejectIn > 0 ? "<br>".$affectedRejectIn." Reject In Finishing Proses ikut diubah" : "").".";
                    } else {
                        // Defect (so_det ada di output_defects)
                        $beforeDefects = $connection->table("output_defects".$suffix)->whereIn("id", $defectIds)->whereNull("kode_numbering")->get();
                        foreach ($beforeDefects as $beforeDefect) {
                            $this->saveModifyLog($logType, "modify", "output_defects".$suffix, $beforeDefect->id, $dept, $beforeDefect, array_merge((array) $beforeDefect, $updateData));
                        }

                        $affected = $connection->table("output_defects".$suffix)->whereIn("id", $defectIds)->whereNull("kode_numbering")->update($updateData);

                        // RFT hasil rework dari defect tersebut ikut diubah
                        $reworkIds = $connection->table("output_reworks".$suffix)->whereIn("defect_id", $defectIds)->pluck("id")->toArray();

                        $affectedRft = 0;
                        if (count($reworkIds) > 0) {
                            $beforeRfts = $connection->table("output_rfts".$suffix)->whereIn("rework_id", $reworkIds)->whereNull("kode_numbering")->get();
                            foreach ($beforeRfts as $beforeRft) {
                                $this->saveModifyLog($logType, "modify", "output_rfts".$suffix, $beforeRft->id, $dept, $beforeRft, array_merge((array) $beforeRft, $updateData));
                            }

                            $affectedRft = $connection->table("output_rfts".$suffix)->whereIn("rework_id", $reworkIds)->whereNull("kode_numbering")->update($updateData);
                        }

                        // Hitung semua in/out yang ikut berpindah (satu defect bisa punya beberapa in/out)
                        $movedInOut = $connection->table("output_defect_in_out")->where("output_type", $outputType)->whereIn("defect_id", $defectIds)->count();

                        $message = $affected." Defect (".$selectedLabel.") berhasil diubah ke ".$modSoDet->color." - ".$modSoDet->size.
                            ($movedInOut > count($inOutIds) ? "<br>Total ".$movedInOut." data Defect In/Out ikut berpindah karena defect yang sama" : "").
                            ($affectedRft > 0 ? "<br>".$affectedRft." RFT rework ikut diubah" : "").".";
                    }

                    $messages[] = $message;
                }

                // Tanggal tujuan : DEFECT IN -> created_at, DEFECT OUT -> reworked_at (jam tetap)
                if ($modTanggal) {
                    $affectedDate = $this->shiftRowsDate("output_defect_in_out", $inOutIds, $modTanggal, $logType, $dept, $status == "defect" ? ["created_at", "updated_at"] : ["reworked_at", "updated_at"]);

                    $messages[] = $affectedDate." ".($status == "defect" ? "DEFECT IN" : "DEFECT OUT")." berhasil diubah ke tanggal ".$modTanggal.".";
                }

                $message = implode("<br>", $messages);
            }

            $connection->commit();

            Log::channel("modifyDefectInOut")->info("Modify Defect In Out berhasil: ".$message, $logContext + ["output_defect_in_out_ids" => $inOutIds]);

            return [
                "status" => 200,
                "message" => $message,
            ];
        } catch (\Throwable $e) {
            $connection->rollBack();

            Log::channel("modifyDefectInOut")->error("Modify Defect In Out error: ".$e->getMessage(), $logContext + ["trace" => $e->getTraceAsString()]);

            return [
                "status" => 500,
                "message" => "Terjadi kesalahan sistem: ".$e->getMessage(),
            ];
        }
    }

    // Deprecated
        // public function modifyOutputAction(Request $request) {
        //     switch ($request->type) {
        //         case 'rft_' :
        //             // Take Rft
        //             $rfts = DB::connection("mysql_sb")->table("output_rfts".$request->dept." as output_rfts")
        //                 ->select("output_rfts.*")
        //                 ->leftJoin("master_plan", "master_plan.id", "=", "output_rfts.master_plan_id");
        //                 if ($request->dept == "_packing_po") {
        //                     $rfts->leftJoin("userpassword", "userpassword.username", "=", "output_rfts.created_by_line")->leftJoin("laravel_nds.ppic_master_so", "ppic_master_so.id", "=", "output_rfts.po_id");
        //                 } else {
        //                     if ($request->dept == "_packing") {
        //                         $rfts->leftJoin("userpassword", "userpassword.username", "=", "output_rfts.created_by");
        //                     } else {
        //                         $rfts->leftJoin("user_sb_wip", "user_sb_wip.id", "=", "output_rfts.created_by")->leftJoin("userpassword", "userpassword.line_id", "=", "user_sb_wip.line_id");
        //                     }
        //                 }
        //                 $rfts->where("output_rfts.status", "NORMAL")
        //                 ->where("userpassword.username", $request->line)
        //                 ->where("master_plan.id", $request->master_plan_id)
        //                 ->where("output_rfts.so_det_id", $request->so_det_id);
        //                 if ($request->dept == "_packing_po") {
        //                     $rfts->where("ppic_master_so.po", $request->po_id);
        //                 }
        //                 $rfts->take($request->qty);

        //             $rftIds = $rfts->pluck("id")->toArray();

        //             if (count($rftIds) > 0) {
        //                 // Undo
        //                 if ($request->action == "undo") {
        //                     // Log
        //                     $undoArray = [];
        //                     foreach ($rftIds as $rftId) {
        //                         $rft = DB::connection("mysql_sb")->table("output_rfts".$request->dept)->where('id', $rftId)->first();

        //                         if ($rft) {
        //                             if ($request->dept == "_packing_po") {
        //                                 array_push($undoArray, ['master_plan_id' => $rft->master_plan_id, 'so_det_id' => $rft->so_det_id, 'po_id' => $rft->po_id, 'output_rft_id' => $rft->id, 'kode_numbering' => $rft->kode_numbering, 'keterangan' => 'rft', 'alokasi' => $rft->alokasi, 'created_by' => $rft->created_by, 'created_by_username' => $rft->created_by_username, 'created_by_line' => $rft->created_by_line, 'undo_by_nds' => Auth::user()->id, 'undo_at' => Carbon::now(), 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()]);

        //                                 // Delete Gudang Stok on Packing Po GudangStok
        //                                 if ($rft->alokasi == "gudang stok") {
        //                                     DB::connection("mysql_sb")->table("output_gudang_stok")->where('packing_po_id', $rft->id)->delete();
        //                                 }
        //                             } else {
        //                                 array_push($undoArray, ['master_plan_id' => $rft->master_plan_id, 'so_det_id' => $rft->so_det_id, 'output_rft_id' => $rft->id, 'kode_numbering' => $rft->kode_numbering, 'keterangan' => 'rft', 'created_by' => $rft->created_by, 'undo_by_nds' => Auth::user()->id, 'undo_at' => Carbon::now(), 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()]);
        //                             }
        //                         }
        //                     }

        //                     DB::connection("mysql_sb")->table("output_undo".$request->dept)->insert($undoArray);

        //                     // Delete
        //                     $deleteRft = DB::connection("mysql_sb")->table("output_rfts".$request->dept)->whereIn('id', $rftIds)->delete();

        //                     if ($deleteRft) {
        //                         return [
        //                             "status"  => 200,
        //                             "message" => $deleteRft." berhasil di UNDO.",
        //                         ];
        //                     }
        //                 // Modify
        //                 } else {
        //                     // Check So Det
        //                     $modSoDet = SoDet::selectRaw("so_det.id, act_costing.id id_ws, so_det.color, so_det.size")
        //                         ->leftJoin("so", "so.id", "=", "so_det.id_so")
        //                         ->leftJoin("act_costing", "act_costing.id", "=", "so.id_cost")
        //                         ->where("so_det.id", $request->mod_so_det_id)
        //                         ->first();

        //                     if ($modSoDet) {

        //                         // Check Master Plan
        //                         $modMasterPlan = MasterPlan::select("master_plan.id", "master_plan.sewing_line")
        //                             ->where("tgl_plan", $request->tanggal)
        //                             ->where("id_ws", $modSoDet->id_ws)
        //                             ->where("color", $modSoDet->color)
        //                             ->where("sewing_line", $request->line)
        //                             ->whereRaw("(cancel IS NULL or cancel = 'N')")
        //                             ->first();

        //                         $userPlan = UserSbWip::select("user_sb_wip.id")->leftJoin("userpassword", "userpassword.line_id", "=", "user_sb_wip.line_id")
        //                             ->where("userpassword.username", $request->line)
        //                             ->orderBy("user_sb_wip.id", "desc")
        //                             ->first();

        //                         if ($modMasterPlan) {
        //                             if ($request->dept == "_packing_po") {
        //                                 // Check Po
        //                                 $modPo = PPICMasterSo::selectRaw("ppic_master_so.id")
        //                                     ->where("ppic_master_so.id", $request->mod_po_id)
        //                                     ->first();

        //                                 $currentRft = [
        //                                     "so_det_id" => $modSoDet->id,
        //                                     "po_id" => $modPo ? $modPo->id : null,
        //                                     "master_plan_id" => $modMasterPlan->id,
        //                                     "alokasi" => ($modPo ? ($modPo->id ? "po" : "gudang stok") : null),
        //                                     "created_by_line" => $modMasterPlan->sewing_line
        //                                 ];

        //                                 if ($modPo && $modPo->id) {
        //                                     // IF PO
        //                                     DB::connection("mysql_sb")->table("output_gudang_stok")->whereIn("packing_po_id", $rftIds)->delete();
        //                                 } else {
        //                                     // IF Gudang Stok
        //                                     $gudangStokArr = [];
        //                                     foreach ($rftIds as $rftId) {
        //                                         $rft = DB::connection("mysql_sb")->table("output_rfts".$request->dept)->where('id', $rftId)->first();

        //                                         if ($rft) {
        //                                             array_push($gudangStokArr, [
        //                                                 "kode_numbering" => $rft->kode_numbering,
        //                                                 "packing_po_id" => $rft->id,
        //                                                 "so_det_id" => $rft->so_det_id,
        //                                                 "created_by" => $rft->created_by,
        //                                                 "created_by_username" => $rft->created_by_line,
        //                                                 "created_by_line" => $rft->created_by_line,
        //                                                 "created_at" => $rft->created_at,
        //                                                 "updated_at" => $rft->updated_at,
        //                                             ]);
        //                                         }
        //                                     }

        //                                     DB::connection("mysql_sb")->table("output_gudang_stok")->upsert(
        //                                         $gudangStokArr,
        //                                         ['packing_po_id'],
        //                                         ['kode_numbering', 'so_det_id', 'created_by', 'created_by_username', 'created_by_line', 'created_at', 'updated_at']
        //                                     );
        //                                 }
        //                             } else {
        //                                 $currentRft = [
        //                                     "so_det_id" => $modSoDet->id,
        //                                     "master_plan_id" => $modMasterPlan->id,
        //                                     "created_by" => ($request->dept == '_packing' ? $modMasterPlan->sewing_line : $userPlan->id)
        //                                 ];
        //                             }

        //                             $updateRfts = DB::connection("mysql_sb")->table("output_rfts".$request->dept)->whereIn("id", $rftIds)->update($currentRft);

        //                             if ($updateRfts) {
        //                                 return [
        //                                     "status"  => 200,
        //                                     "message" => $updateRfts." RFT berhasil di ubah.",
        //                                 ];
        //                             }
        //                         } else {
        //                             return [
        //                                 "status"  => 400,
        //                                 "message" => "Master Plan untuk size tujuan tidak ditemukan.",
        //                             ];
        //                         }
        //                     } else {
        //                         return [
        //                             "status"  => 400,
        //                             "message" => "Size tujuan tidak ditemukan.",
        //                         ];
        //                     }
        //                 }
        //             }

        //             break;

        //         case 'defect_' :
        //             // Take Defect
        //             $defects = DB::connection("mysql_sb")->table("output_defects".$request->dept." as output_defects")
        //                 ->select("output_defects.*")
        //                 ->leftJoin("master_plan", "master_plan.id", "=", "output_defects.master_plan_id");
        //                 if ($request->dept == "_packing") {
        //                     $defects->leftJoin("userpassword", "userpassword.username", "=", "output_defects.created_by");
        //                 } else {
        //                     $defects->leftJoin("user_sb_wip", "user_sb_wip.id", "=", "output_defects.created_by")->leftJoin("userpassword", "userpassword.line_id", "=", "user_sb_wip.line_id");
        //                 }
        //                 $defects->where("output_defects.defect_status", "defect")
        //                 ->where("userpassword.username", $request->line)
        //                 ->where("master_plan.id", $request->master_plan_id)
        //                 ->where("output_defects.so_det_id", $request->so_det_id)
        //                 ->take($request->qty);

        //             $defectIds = $defects->pluck("id")->toArray();

        //             if (count($defectIds) > 0) {
        //                 // Undo
        //                 if ($request->action == "undo") {
        //                     // Log
        //                     $undoArray = [];
        //                     foreach ($defectIds as $defectId) {
        //                         $defect = DB::connection("mysql_sb")->table("output_defects".$request->dept)->where('id', $defectId)->first();

        //                         if ($defect) {
        //                             array_push($undoArray, ['master_plan_id' => $defect->master_plan_id, 'so_det_id' => $defect->so_det_id, 'output_defect_id' => $defect->id, 'kode_numbering' => $defect->kode_numbering, 'keterangan' => 'defect', 'defect_type_id' => $defect->defect_type_id, 'defect_area_id' => $defect->defect_area_id, 'defect_area_x' => $defect->defect_area_x, 'defect_area_y' => $defect->defect_area_y, 'created_by' => $defect->created_by, 'undo_by_nds' => Auth::user()->id, 'undo_at' => Carbon::now(), 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()]);
        //                         }
        //                     }

        //                     // Delete
        //                     $deleteDefect = DB::connection("mysql_sb")->table("output_defects".$request->dept)->whereIn('id', $defectIds)->delete();

        //                     if ($deleteDefect) {
        //                         return [
        //                             "status"  => 200,
        //                             "message" => $deleteDefect." berhasil di UNDO.",
        //                         ];
        //                     }
        //                 // Modify
        //                 } else {
        //                     // Check So Det
        //                     $modSoDet = SoDet::selectRaw("so_det.id, act_costing.id id_ws, so_det.color, so_det.size")
        //                         ->leftJoin("so", "so.id", "=", "so_det.id_so")
        //                         ->leftJoin("act_costing", "act_costing.id", "=", "so.id_cost")
        //                         ->where("so_det.id", $request->mod_so_det_id)
        //                         ->first();

        //                     if ($modSoDet) {
        //                         // Check Master Plan
        //                         $modMasterPlan = MasterPlan::select("master_plan.id", "sewing_line")
        //                             ->where("tgl_plan", $request->tanggal)
        //                             ->where("id_ws", $modSoDet->id_ws)
        //                             ->where("color", $modSoDet->color)
        //                             ->where("sewing_line", $request->line)
        //                             ->whereRaw("(cancel IS NULL or cancel = 'N')")
        //                             ->first();

        //                         $userPlan = UserSbWip::select("user_sb_wip.id")->leftJoin("userpassword", "userpassword.line_id", "=", "user_sb_wip.line_id")
        //                             ->where("userpassword.username", $request->line)
        //                             ->orderBy("user_sb_wip.id", "desc")
        //                             ->first();

        //                         if ($modMasterPlan) {
        //                             $updateDefects = DB::connection("mysql_sb")->table("output_defects".$request->dept)->whereIn("id", $defectIds)->update([
        //                                 "so_det_id"       => $modSoDet->id,
        //                                 "master_plan_id"  => $modMasterPlan->id,
        //                                 "created_by" => ($request->dept == '_packing' ? $modMasterPlan->sewing_line : $userPlan->id)
        //                             ]);

        //                             if ($updateDefects) {
        //                                 return [
        //                                     "status"  => 200,
        //                                     "message" => $updateDefects." Defect berhasil di ubah.",
        //                                 ];
        //                             }
        //                         } else {
        //                             return [
        //                                 "status"  => 400,
        //                                 "message" => "Master Plan untuk size tujuan tidak ditemukan.",
        //                             ];
        //                         }
        //                     } else {
        //                         return [
        //                             "status"  => 400,
        //                             "message" => "Size tujuan tidak ditemukan.",
        //                         ];
        //                     }
        //                 }
        //             }

        //             break;

        //         case 'rework_' :
        //             // Take Reworks
        //             $defects = DB::connection("mysql_sb")->table("output_defects".$request->dept." as output_defects")
        //                 ->select("output_defects.*")
        //                 ->leftJoin("master_plan", "master_plan.id", "=", "output_defects.master_plan_id");
        //                 if ($request->dept == "_packing") {
        //                     $defects->leftJoin("userpassword", "userpassword.username", "=", "output_defects.created_by");
        //                 } else {
        //                     $defects->leftJoin("user_sb_wip", "user_sb_wip.id", "=", "output_defects.created_by")->leftJoin("userpassword", "userpassword.line_id", "=", "user_sb_wip.line_id");
        //                 }
        //                 $defects->where("output_defects.defect_status", "reworked")
        //                 ->where("userpassword.username", $request->line)
        //                 ->where("master_plan.id", $request->master_plan_id)
        //                 ->where("output_defects.so_det_id", $request->so_det_id)
        //                 ->take($request->qty);

        //             $defectIds = $defects->pluck("id")->toArray();

        //             if (count($defectIds) > 0) {
        //                 // Undo
        //                 if ($request->action == "undo") {
        //                     // Log
        //                     $undoArray = [];
        //                     foreach ($defectIds as $defectId) {
        //                         $rework = DB::connection("mysql_sb")->table("output_reworks".$request->dept)->selectRaw("output_reworks.*, output_rfts.id as rft_id, output_rfts.master_plan_id, output_rfts.so_det_id, output_rfts.kode_numbering")->leftJoin("output_rfts", "output_rfts.rework_id", "=", "output_reworks.id")->where('defect_id', $defectId)->first();

        //                         if ($rework) {
        //                             array_push($undoArray, ['master_plan_id' => $rework->master_plan_id, 'so_det_id' => $rework->so_det_id, 'output_rework_id' => $rework->id, 'output_rft_id' => $rework->rft_id, 'kode_numbering' => $rework->kode_numbering, 'keterangan' => 'rework', 'created_by' => $rework->created_by, 'undo_by_nds' => Auth::user()->id, 'undo_at' => Carbon::now(), 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()]);
        //                         }
        //                     }

        //                     DB::connection("mysql_sb")->table("output_undo".$request->dept)->insert($undoArray);

        //                     // Delete
        //                     $reworkIds = DB::connection("mysql_sb")->table("output_reworks".$request->dept)->whereIn('defect_id', $defectIds)->pluck("id")->toArray();
        //                     $deleteReworks = DB::connection("mysql_sb")->table("output_reworks".$request->dept)->whereIn('defect_id', $defectIds)->delete();
        //                     $deleteRfts = DB::connection("mysql_sb")->table("output_rfts".$request->dept)->whereIn('rework_id', $reworkIds)->delete();

        //                     if ($deleteReworks) {
        //                         $updateDefects = DB::connection("mysql_sb")->table("output_defects".$request->dept)->whereIn("id", $defectIds)->update([
        //                             "defect_status" => "defect",
        //                         ]);

        //                         return [
        //                             "status"  => 200,
        //                             "message" => $deleteReworks." Rework berhasil di UNDO.",
        //                         ];
        //                     }
        //                 // Modify
        //                 } else {
        //                     // Check So Det
        //                     $modSoDet = SoDet::selectRaw("so_det.id, act_costing.id id_ws, so_det.color, so_det.size")
        //                         ->leftJoin("so", "so.id", "=", "so_det.id_so")
        //                         ->leftJoin("act_costing", "act_costing.id", "=", "so.id_cost")
        //                         ->where("so_det.id", $request->mod_so_det_id)
        //                         ->first();

        //                     if ($modSoDet) {
        //                         // Check Master Plan
        //                         $modMasterPlan = MasterPlan::select("master_plan.id", "sewing_line")
        //                             ->where("tgl_plan", $request->tanggal)
        //                             ->where("id_ws", $modSoDet->id_ws)
        //                             ->where("color", $modSoDet->color)
        //                             ->where("sewing_line", $request->line)
        //                             ->whereRaw("(cancel IS NULL or cancel = 'N')")
        //                             ->first();

        //                         $userPlan = UserSbWip::select("user_sb_wip.id")->leftJoin("userpassword", "userpassword.line_id", "=", "user_sb_wip.line_id")
        //                             ->where("userpassword.username", $request->line)
        //                             ->orderBy("user_sb_wip.id", "desc")
        //                             ->first();

        //                         if ($modMasterPlan) {
        //                             $updateDefects = DB::connection("mysql_sb")->table("output_defects".$request->dept)->whereIn("id", $defectIds)->update([
        //                                 "so_det_id"       => $modSoDet->id,
        //                                 "master_plan_id"  => $modMasterPlan->id,
        //                                 "created_by" => ($request->dept == '_packing' ? $modMasterPlan->sewing_line : $userPlan->id)
        //                             ]);

        //                             if ($updateDefects) {
        //                                 $reworkIds = DB::connection("mysql_sb")->table("output_reworks".$request->dept)->whereIn("defect_id", $defectIds)->pluck("id")->toArray();

        //                                 if ($reworkIds && count($reworkIds) > 0) {
        //                                     $updateRft = DB::connection("mysql_sb")->table("output_rfts".$request->dept)->whereIn("rework_id", $reworkIds)->update([
        //                                         "so_det_id"       => $modSoDet->id,
        //                                         "master_plan_id"  => $modMasterPlan->id,
        //                                     ]);
        //                                 }

        //                                 return [
        //                                     "status"  => 200,
        //                                     "message" => $updateDefects." Rework berhasil di ubah.",
        //                                 ];
        //                             }
        //                         } else {
        //                             return [
        //                                 "status"  => 400,
        //                                 "message" => "Master Plan untuk size tujuan tidak ditemukan.",
        //                             ];
        //                         }
        //                     } else {
        //                         return [
        //                             "status"  => 400,
        //                             "message" => "Size tujuan tidak ditemukan.",
        //                         ];
        //                     }
        //                 }
        //             }

        //             break;

        //         case 'reject_' :
        //             // Take Rejects
        //             $rejects = DB::connection("mysql_sb")->table("output_rejects".$request->dept." as output_rejects")
        //                 ->select("output_rejects.*")
        //                 ->leftJoin("master_plan", "master_plan.id", "=", "output_rejects.master_plan_id");
        //                 if ($request->dept == "_packing") {
        //                     $rejects->leftJoin("userpassword", "userpassword.username", "=", "output_rejects.created_by");
        //                 } else {
        //                     $rejects->leftJoin("user_sb_wip", "user_sb_wip.id", "=", "output_rejects.created_by")->leftJoin("userpassword", "userpassword.line_id", "=", "user_sb_wip.line_id");
        //                 }
        //                 $rejects
        //                 ->where("userpassword.username", $request->line)
        //                 ->where("master_plan.id", $request->master_plan_id)
        //                 ->where("output_rejects.so_det_id", $request->so_det_id)
        //                 ->take($request->qty);

        //             $rejectIds = $rejects->pluck("id")->toArray();

        //             if (count($rejectIds) > 0) {
        //                 // Undo
        //                 if ($request->action == "undo") {
        //                     // Log
        //                     $undoArray = [];
        //                     foreach ($rejectIds as $rejectId) {
        //                         $reject = DB::connection("mysql_sb")->table("output_rejects".$request->dept)->where('id', $rejectId)->first();

        //                         if ($reject) {
        //                             array_push($undoArray, ['master_plan_id' => $reject->master_plan_id, 'so_det_id' => $reject->so_det_id, 'output_defect_id' => $reject->defect_id, 'output_reject_id' => $reject->id, 'defect_type_id' => $reject->reject_type_id, 'defect_area_id' => $reject->reject_area_id, 'defect_area_x' => $reject->reject_area_x, 'defect_area_y' => $reject->reject_area_y, 'kode_numbering' => $reject->kode_numbering, 'keterangan' => 'reject', 'created_by' => $reject->created_by, 'undo_by_nds' => Auth::user()->id, 'undo_at' => Carbon::now(), 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()]);
        //                         }
        //                     }

        //                     DB::connection("mysql_sb")->table("output_undo".$request->dept)->insert($undoArray);

        //                     // Delete
        //                     $defectIds = DB::connection("mysql_sb")->table("output_rejects".$request->dept)->whereNotNull("defect_id")->whereIn('id', $rejectIds)->pluck("defect_id")->toArray();
        //                     $deleteRejects = DB::connection("mysql_sb")->table("output_rejects".$request->dept)->whereIn('id', $rejectIds)->delete();

        //                     if ($deleteRejects) {
        //                         $updateDefects = DB::connection("mysql_sb")->table("output_defects".$request->dept)->whereIn("id", $defectIds)->update([
        //                             "defect_status" => "defect",
        //                         ]);

        //                         return [
        //                             "status"  => 200,
        //                             "message" => $deleteRejects." Reject berhasil di UNDO.",
        //                         ];
        //                     }
        //                 // Modify
        //                 } else {
        //                     // Check So Det
        //                     $modSoDet = SoDet::selectRaw("so_det.id, act_costing.id id_ws, so_det.color, so_det.size")
        //                         ->leftJoin("so", "so.id", "=", "so_det.id_so")
        //                         ->leftJoin("act_costing", "act_costing.id", "=", "so.id_cost")
        //                         ->where("so_det.id", $request->mod_so_det_id)
        //                         ->first();

        //                     if ($modSoDet) {
        //                         // Check Master Plan
        //                         $modMasterPlan = MasterPlan::select("master_plan.id", "sewing_line")
        //                             ->where("tgl_plan", $request->tanggal)
        //                             ->where("id_ws", $modSoDet->id_ws)
        //                             ->where("color", $modSoDet->color)
        //                             ->where("sewing_line", $request->line)
        //                             ->whereRaw("(cancel IS NULL or cancel = 'N')")
        //                             ->first();

        //                         $userPlan = UserSbWip::select("user_sb_wip.id")->leftJoin("userpassword", "userpassword.line_id", "=", "user_sb_wip.line_id")
        //                             ->where("userpassword.username", $request->line)
        //                             ->orderBy("user_sb_wip.id", "desc")
        //                             ->first();

        //                         if ($modMasterPlan) {
        //                             $updateRejects = DB::connection("mysql_sb")->table("output_rejects".$request->dept)->whereIn("id", $rejectIds)->update([
        //                                 "so_det_id"       => $modSoDet->id,
        //                                 "master_plan_id"  => $modMasterPlan->id,
        //                                 "created_by" => ($request->dept == '_packing' ? $modMasterPlan->sewing_line : $userPlan->id)
        //                             ]);

        //                             if ($updateRejects) {
        //                                 $defectIds = DB::connection("mysql_sb")->table("output_rejects".$request->dept)->whereIn("id", $rejectIds)->whereNotNull("defect_id")->pluck("defect_id")->toArray();

        //                                 if ($defectIds && count($defectIds) > 0) {
        //                                     $updateDefects = DB::connection("mysql_sb")->table("output_defects".$request->dept)->whereIn("id", $defectIds)->update([
        //                                         "so_det_id"       => $modSoDet->id,
        //                                         "master_plan_id"  => $modMasterPlan->id,
        //                                     ]);
        //                                 }

        //                                 return [
        //                                     "status"  => 200,
        //                                     "message" => $updateRejects." Reject berhasil di ubah.",
        //                                 ];
        //                             }
        //                         } else {
        //                             return [
        //                                 "status"  => 400,
        //                                 "message" => "Master Plan untuk size tujuan tidak ditemukan.",
        //                             ];
        //                         }
        //                     } else {
        //                         return [
        //                             "status"  => 400,
        //                             "message" => "Size tujuan tidak ditemukan.",
        //                         ];
        //                     }
        //                 }
        //             }

        //             break;

        //         default:
        //             return [
        //                 "status"  => 400,
        //                 "message" => "Terjadi kesalahan.",
        //             ];
        //     }
        // }

    public function modifyOutputAction(Request $request) {
        if (checkClosingDate($request->tanggal)) {
            return [
                "status" => 400,
                "message" => "Data tidak dapat disimpan karena periode sudah ditutup.",
                "additional" => "Closing"
            ];
        }

        // Tanggal tujuan (opsional) : output pindah ke master plan di tanggal tujuan (line, WS & color sama), jam tetap
        $modTanggal = $request->action != "undo" && $request->mod_tanggal ? $request->mod_tanggal : null;

        if ($modTanggal && ($dateError = $this->modifyDateError($modTanggal))) {
            return [
                "status" => 400,
                "message" => $dateError,
            ];
        }

        // Hanya ubah tanggal (size tetap)
        $dateOnly = $modTanggal && !$request->mod_so_det_id;
        $modSoDetId = $dateOnly ? $request->so_det_id : $request->mod_so_det_id;
        // request tanggal = tanggal output, master plan tujuan dicari di tanggal plan asal
        $planDate = $modTanggal ? $modTanggal : $this->masterPlanDate($request->master_plan_id);
        $dateMessage = $modTanggal ? " (tanggal ".$modTanggal.")" : "";

        switch ($request->type) {
            case 'rft_':
                DB::connection("mysql_sb")->beginTransaction();
                try {
                    // Take Rft
                    $rfts = DB::connection("mysql_sb")->table("output_rfts".$request->dept." as output_rfts")
                        ->select("output_rfts.*")
                        ->leftJoin("master_plan", "master_plan.id", "=", "output_rfts.master_plan_id");

                    if ($request->dept == "_packing_po") {
                        $rfts->leftJoin("userpassword", "userpassword.username", "=", "output_rfts.created_by_line")
                            ->leftJoin("laravel_nds.ppic_master_so", "ppic_master_so.id", "=", "output_rfts.po_id");
                    } else {
                        if ($request->dept == "_packing") {
                            $rfts->leftJoin("userpassword", "userpassword.username", "=", "output_rfts.created_by");
                        } else {
                            $rfts->leftJoin("user_sb_wip", "user_sb_wip.id", "=", "output_rfts.created_by")
                                ->leftJoin("userpassword", "userpassword.line_id", "=", "user_sb_wip.line_id");
                        }
                    }

                    $rfts->where("output_rfts.status", "NORMAL")
                        ->where("userpassword.username", $request->line)
                        ->where("master_plan.id", $request->master_plan_id)
                        ->where("output_rfts.so_det_id", $request->so_det_id)
                        ->whereRaw(OutputDateFilter::on("output_rfts.created_at", $request->tanggal));

                    if ($request->dept == "_packing_po") {
                        // po_id berisi nama PO, jika PO null pakai alokasi (sama dengan getMasterPlanOutputSize); kosong = tanpa PO & tanpa alokasi
                        if ($request->po_id) {
                            $rfts->whereRaw("COALESCE(ppic_master_so.po, UPPER(NULLIF(output_rfts.alokasi, ''))) = ?", [$request->po_id]);
                        } else {
                            $rfts->whereNull("output_rfts.po_id")->whereRaw("(output_rfts.alokasi IS NULL OR output_rfts.alokasi = '')");
                        }
                    }

                    $rfts->take($request->qty);

                    $rftIds = $rfts->pluck("id")->toArray();

                    if (count($rftIds) > 0) {
                        // VALIDASI CLOSING DATE DI AWAL (Sebelum Ubah/Hapus Data)
                        foreach ($rftIds as $rftId) {
                            $rftCheck = DB::connection("mysql_sb")->table("output_rfts".$request->dept)->where('id', $rftId)->first();
                            if ($rftCheck && checkClosingDate(date("Y-m-d", strtotime($rftCheck->created_at)))) {
                                DB::connection("mysql_sb")->rollBack();
                                return [
                                    "status"     => 400,
                                    "message"    => "Data RFT dengan id : '".$rftCheck->id."' dan QR : '".($rftCheck->kode_numbering ?? 'Manual')."' termasuk ke periode yang sudah ditutup.",
                                    "additional" => "Closing",
                                ];
                            }
                        }

                        // Undo
                        if ($request->action == "undo") {
                            // Log
                            $undoArray = [];
                            foreach ($rftIds as $rftId) {
                                $rft = DB::connection("mysql_sb")->table("output_rfts".$request->dept)->where('id', $rftId)->first();

                                if ($rft) {
                                    if ($request->dept == "_packing_po") {
                                        array_push($undoArray, [
                                            'master_plan_id'      => $rft->master_plan_id,
                                            'so_det_id'           => $rft->so_det_id,
                                            'po_id'               => $rft->po_id,
                                            'output_rft_id'       => $rft->id,
                                            'kode_numbering'      => $rft->kode_numbering,
                                            'keterangan'          => 'rft',
                                            'alokasi'             => $rft->alokasi,
                                            'created_by'          => $rft->created_by,
                                            'created_by_username' => $rft->created_by_username,
                                            'created_by_line'     => $rft->created_by_line,
                                            'undo_by_nds'         => Auth::user()->id,
                                            'undo_at'              => Carbon::now(),
                                            'created_at'          => $rft->created_at,
                                            'updated_at'          => $rft->updated_at
                                        ]);

                                        // Delete Gudang Stok on Packing Po GudangStok
                                        if ($rft->alokasi == "gudang stok") {
                                            $this->logModifyRows("rft", "undo", "output_gudang_stok", $request->dept, DB::connection("mysql_sb")->table("output_gudang_stok")->where('packing_po_id', $rft->id)->get());
                                            DB::connection("mysql_sb")->table("output_gudang_stok")->where('packing_po_id', $rft->id)->delete();
                                        }
                                    } else {
                                        array_push($undoArray, [
                                            'master_plan_id' => $rft->master_plan_id,
                                            'so_det_id'      => $rft->so_det_id,
                                            'output_rft_id'  => $rft->id,
                                            'kode_numbering' => $rft->kode_numbering,
                                            'keterangan'     => 'rft',
                                            'created_by'     => $rft->created_by,
                                            'undo_by_nds'    => Auth::user()->id,
                                            'undo_at'         => Carbon::now(),
                                            'created_at'     => $rft->created_at,
                                            'updated_at'     => $rft->updated_at
                                        ]);
                                    }
                                }
                            }

                            $this->insertUndoRows("rft", "output_undo".$request->dept, $request->dept, $undoArray);

                            foreach ($rftIds as $rftId) {
                                $beforeRft = DB::connection("mysql_sb")
                                    ->table("output_rfts".$request->dept)
                                    ->where('id', $rftId)
                                    ->first();

                                if ($beforeRft) {
                                    $this->saveModifyLog(
                                        'rft',
                                        'undo',
                                        'output_rfts'.$request->dept,
                                        $beforeRft->id,
                                        $request->dept,
                                        $beforeRft,
                                        null
                                    );
                                }
                            }

                            // Delete
                            $deleteRft = DB::connection("mysql_sb")->table("output_rfts".$request->dept)->whereIn('id', $rftIds)->delete();

                            if ($deleteRft) {
                                DB::connection("mysql_sb")->commit();
                                return [
                                    "status"  => 200,
                                    "message" => $deleteRft." berhasil di UNDO.",
                                ];
                            }
                        // Modify
                        } else {
                            // Check So Det
                            $modSoDet = SoDet::selectRaw("so_det.id, act_costing.id id_ws, so_det.color, so_det.size")
                                ->leftJoin("so", "so.id", "=", "so_det.id_so")
                                ->leftJoin("act_costing", "act_costing.id", "=", "so.id_cost")
                                ->where("so_det.id", $modSoDetId)
                                ->first();

                            if ($modSoDet) {
                                // Check Master Plan
                                $modMasterPlan = MasterPlan::select("master_plan.id", "master_plan.sewing_line")
                                    ->where("tgl_plan", $planDate)
                                    ->where("id_ws", $modSoDet->id_ws)
                                    ->where("color", $modSoDet->color)
                                    ->where("sewing_line", $request->line)
                                    ->whereRaw("(cancel IS NULL or cancel = 'N')")
                                    ->first();

                                $userPlan = UserSbWip::select("user_sb_wip.id")
                                    ->leftJoin("userpassword", "userpassword.line_id", "=", "user_sb_wip.line_id")
                                    ->where("userpassword.username", $request->line)
                                    ->orderBy("user_sb_wip.id", "desc")
                                    ->first();

                                if ($modMasterPlan) {
                                    // Hanya ubah tanggal : PO / alokasi tetap
                                    if ($request->dept == "_packing_po" && !$dateOnly) {
                                        // Check Po
                                        $modPo = $request->mod_po_id ? PPICMasterSo::selectRaw("ppic_master_so.id")
                                            ->where("ppic_master_so.id", $request->mod_po_id)
                                            ->first() : null;

                                        $currentRft = [
                                            "so_det_id"       => $modSoDet->id,
                                            "po_id"           => $modPo ? $modPo->id : null,
                                            "master_plan_id"  => $modMasterPlan->id,
                                            "alokasi"         => ($modPo ? ($modPo->id ? "po" : "gudang stok") : null),
                                            "created_by_line" => $request->line
                                        ];

                                        if ($modPo && $modPo->id) {
                                            // IF PO
                                            DB::connection("mysql_sb")->table("output_gudang_stok")->whereIn("packing_po_id", $rftIds)->delete();
                                        } else {
                                            // IF Gudang Stok
                                            $gudangStokArr = [];
                                            foreach ($rftIds as $rftId) {
                                                $rft = DB::connection("mysql_sb")->table("output_rfts".$request->dept)->where('id', $rftId)->first();

                                                if ($rft) {
                                                    array_push($gudangStokArr, [
                                                        "kode_numbering"      => $rft->kode_numbering,
                                                        "packing_po_id"       => $rft->id,
                                                        "so_det_id"           => $rft->so_det_id,
                                                        "created_by"          => $rft->created_by,
                                                        "created_by_username" => $rft->created_by_line,
                                                        "created_by_line"     => $rft->created_by_line,
                                                        "created_at"          => $rft->created_at,
                                                        "updated_at"          => $rft->updated_at,
                                                    ]);
                                                }
                                            }

                                            DB::connection("mysql_sb")->table("output_gudang_stok")->upsert(
                                                $gudangStokArr,
                                                ['packing_po_id'],
                                                ['kode_numbering', 'so_det_id', 'created_by', 'created_by_username', 'created_by_line', 'created_at', 'updated_at']
                                            );
                                        }
                                    } else {
                                        $currentRft = [
                                            "so_det_id"      => $modSoDet->id,
                                            "master_plan_id" => $modMasterPlan->id,
                                            "created_by"     => ($request->dept == '_packing' ? $request->line : $userPlan->id)
                                        ];
                                    }

                                    if ($dateOnly) {
                                        unset($currentRft["created_by"]);
                                    }

                                    $beforeRfts = DB::connection("mysql_sb")
                                        ->table("output_rfts".$request->dept)
                                        ->whereIn("id", $rftIds)
                                        ->get();

                                    foreach ($beforeRfts as $beforeRft) {
                                        $afterData = array_merge(
                                            (array) $beforeRft,
                                            $currentRft,
                                            $this->dateShiftLog($beforeRft, $modTanggal)
                                        );

                                        $this->saveModifyLog(
                                            'rft',
                                            'modify',
                                            'output_rfts'.$request->dept,
                                            $beforeRft->id,
                                            $request->dept,
                                            $beforeRft,
                                            $afterData
                                        );
                                    }

                                    $updateRfts = DB::connection("mysql_sb")->table("output_rfts".$request->dept)->whereIn("id", $rftIds)->update($currentRft + $this->dateShiftColumns($modTanggal));

                                    // Gudang stok dari packing po ikut pindah tanggal
                                    if ($updateRfts && $modTanggal && $request->dept == "_packing_po") {
                                        $this->shiftRowsDate("output_gudang_stok", $rftIds, $modTanggal, "rft", $request->dept, ["created_at", "updated_at"], "packing_po_id");
                                    }

                                    if ($updateRfts) {
                                        DB::connection("mysql_sb")->commit();
                                        return [
                                            "status"  => 200,
                                            "message" => $updateRfts." RFT berhasil di ubah".$dateMessage.".",
                                        ];
                                    }
                                } else {
                                    DB::connection("mysql_sb")->rollBack();
                                    return [
                                        "status"  => 400,
                                        "message" => "Master Plan untuk size tujuan".($modTanggal ? " di tanggal ".$modTanggal : "")." tidak ditemukan.",
                                    ];
                                }
                            } else {
                                DB::connection("mysql_sb")->rollBack();
                                return [
                                    "status"  => 400,
                                    "message" => "Size tujuan tidak ditemukan.",
                                ];
                            }
                        }
                    }

                    DB::connection("mysql_sb")->rollBack();
                    return [
                        "status"  => 400,
                        "message" => "Data RFT tidak ditemukan.",
                    ];
                } catch (\Exception $e) {
                    DB::connection("mysql_sb")->rollBack();
                    return [
                        "status"  => 500,
                        "message" => "Terjadi kesalahan sistem: ".$e->getMessage(),
                    ];
                }

            case 'defect_':
                DB::connection("mysql_sb")->beginTransaction();
                try {
                    // Take Defect
                    $defects = DB::connection("mysql_sb")->table("output_defects".$request->dept." as output_defects")
                        ->select("output_defects.*")
                        ->leftJoin("master_plan", "master_plan.id", "=", "output_defects.master_plan_id");

                    if ($request->dept == "_packing") {
                        $defects->leftJoin("userpassword", "userpassword.username", "=", "output_defects.created_by");
                    } else {
                        $defects->leftJoin("user_sb_wip", "user_sb_wip.id", "=", "output_defects.created_by")
                            ->leftJoin("userpassword", "userpassword.line_id", "=", "user_sb_wip.line_id");
                    }

                    $defects->where("output_defects.defect_status", "defect")
                        ->where("userpassword.username", $request->line)
                        ->where("master_plan.id", $request->master_plan_id)
                        ->where("output_defects.so_det_id", $request->so_det_id)
                        ->whereRaw(OutputDateFilter::on("output_defects.created_at", $request->tanggal))
                        ->take($request->qty);

                    $defectIds = $defects->pluck("id")->toArray();

                    if (count($defectIds) > 0) {
                        // VALIDASI CLOSING DATE DI AWAL
                        foreach ($defectIds as $defectId) {
                            $defectCheck = DB::connection("mysql_sb")->table("output_defects".$request->dept)->where('id', $defectId)->first();
                            if ($defectCheck && checkClosingDate(date("Y-m-d", strtotime($defectCheck->created_at)))) {
                                DB::connection("mysql_sb")->rollBack();
                                return [
                                    "status"     => 400,
                                    "message"    => "Data Defect dengan id : '".$defectCheck->id."' dan QR : '".($defectCheck->kode_numbering ?? 'Manual')."' termasuk ke periode yang sudah ditutup.",
                                    "additional" => "Closing",
                                ];
                            }
                        }

                        // Undo
                        if ($request->action == "undo") {
                            // Log
                            $undoArray = [];
                            foreach ($defectIds as $defectId) {
                                $defect = DB::connection("mysql_sb")->table("output_defects".$request->dept)->where('id', $defectId)->first();

                                if ($defect) {
                                    array_push($undoArray, [
                                        'master_plan_id'   => $defect->master_plan_id,
                                        'so_det_id'        => $defect->so_det_id,
                                        'output_defect_id' => $defect->id,
                                        'kode_numbering'   => $defect->kode_numbering,
                                        'keterangan'       => 'defect',
                                        'defect_type_id'   => $defect->defect_type_id,
                                        'defect_area_id'   => $defect->defect_area_id,
                                        'defect_area_x'    => $defect->defect_area_x,
                                        'defect_area_y'    => $defect->defect_area_y,
                                        'created_by'       => $defect->created_by,
                                        'undo_by_nds'      => Auth::user()->id,
                                        'undo_at'          => Carbon::now(),
                                        'created_at'       => $defect->created_at,
                                        'updated_at'       => $defect->updated_at
                                    ]);
                                }
                            }

                            foreach ($defectIds as $defectId) {
                                $beforeDefect = DB::connection("mysql_sb")
                                    ->table("output_defects".$request->dept)
                                    ->where('id', $defectId)
                                    ->first();

                                if ($beforeDefect) {
                                    $this->saveModifyLog(
                                        'defect',
                                        'undo',
                                        'output_defects'.$request->dept,
                                        $beforeDefect->id,
                                        $request->dept,
                                        $beforeDefect,
                                        null
                                    );
                                }
                            }

                            // Delete
                            $deleteDefect = DB::connection("mysql_sb")->table("output_defects".$request->dept)->whereIn('id', $defectIds)->delete();

                            if ($deleteDefect) {
                                DB::connection("mysql_sb")->commit();
                                return [
                                    "status"  => 200,
                                    "message" => $deleteDefect." berhasil di UNDO.",
                                ];
                            }
                        // Modify
                        } else {
                            // Check So Det
                            $modSoDet = SoDet::selectRaw("so_det.id, act_costing.id id_ws, so_det.color, so_det.size")
                                ->leftJoin("so", "so.id", "=", "so_det.id_so")
                                ->leftJoin("act_costing", "act_costing.id", "=", "so.id_cost")
                                ->where("so_det.id", $modSoDetId)
                                ->first();

                            if ($modSoDet) {
                                // Check Master Plan
                                $modMasterPlan = MasterPlan::select("master_plan.id", "sewing_line")
                                    ->where("tgl_plan", $planDate)
                                    ->where("id_ws", $modSoDet->id_ws)
                                    ->where("color", $modSoDet->color)
                                    ->where("sewing_line", $request->line)
                                    ->whereRaw("(cancel IS NULL or cancel = 'N')")
                                    ->first();

                                $userPlan = UserSbWip::select("user_sb_wip.id")
                                    ->leftJoin("userpassword", "userpassword.line_id", "=", "user_sb_wip.line_id")
                                    ->where("userpassword.username", $request->line)
                                    ->orderBy("user_sb_wip.id", "desc")
                                    ->first();

                                if ($modMasterPlan) {
                                    $updateData = [
                                        "so_det_id"      => $modSoDet->id,
                                        "master_plan_id" => $modMasterPlan->id,
                                        "created_by"     => (
                                            $request->dept == '_packing'
                                                ? $request->line
                                                : $userPlan->id
                                        )
                                    ];

                                    if ($dateOnly) {
                                        unset($updateData["created_by"]);
                                    }

                                    $beforeDefects = DB::connection("mysql_sb")
                                        ->table("output_defects".$request->dept)
                                        ->whereIn("id", $defectIds)
                                        ->get();

                                    foreach ($beforeDefects as $beforeDefect) {
                                        $afterData = array_merge(
                                            (array) $beforeDefect,
                                            $updateData,
                                            $this->dateShiftLog($beforeDefect, $modTanggal)
                                        );

                                        $this->saveModifyLog(
                                            'defect',
                                            'modify',
                                            'output_defects'.$request->dept,
                                            $beforeDefect->id,
                                            $request->dept,
                                            $beforeDefect,
                                            $afterData
                                        );
                                    }

                                    $updateDefects = DB::connection("mysql_sb")
                                        ->table("output_defects".$request->dept)
                                        ->whereIn("id", $defectIds)
                                        ->update($updateData + $this->dateShiftColumns($modTanggal));

                                    if ($updateDefects) {
                                        DB::connection("mysql_sb")->commit();
                                        return [
                                            "status"  => 200,
                                            "message" => $updateDefects." Defect berhasil di ubah".$dateMessage.".",
                                        ];
                                    }
                                } else {
                                    DB::connection("mysql_sb")->rollBack();
                                    return [
                                        "status"  => 400,
                                        "message" => "Master Plan untuk size tujuan".($modTanggal ? " di tanggal ".$modTanggal : "")." tidak ditemukan.",
                                    ];
                                }
                            } else {
                                DB::connection("mysql_sb")->rollBack();
                                return [
                                    "status"  => 400,
                                    "message" => "Size tujuan tidak ditemukan.",
                                ];
                            }
                        }
                    }

                    DB::connection("mysql_sb")->rollBack();
                    return [
                        "status"  => 400,
                        "message" => "Data Defect tidak ditemukan.",
                    ];
                } catch (\Exception $e) {
                    DB::connection("mysql_sb")->rollBack();
                    return [
                        "status"  => 500,
                        "message" => "Terjadi kesalahan sistem: ".$e->getMessage(),
                    ];
                }

            case 'rework_':
                DB::connection("mysql_sb")->beginTransaction();
                try {
                    // Take Reworks
                    $defects = DB::connection("mysql_sb")->table("output_defects".$request->dept." as output_defects")
                        ->select("output_defects.*")
                        ->leftJoin("master_plan", "master_plan.id", "=", "output_defects.master_plan_id");

                    if ($request->dept == "_packing") {
                        $defects->leftJoin("userpassword", "userpassword.username", "=", "output_defects.created_by");
                    } else {
                        $defects->leftJoin("user_sb_wip", "user_sb_wip.id", "=", "output_defects.created_by")
                            ->leftJoin("userpassword", "userpassword.line_id", "=", "user_sb_wip.line_id");
                    }

                    $defects->where("output_defects.defect_status", "reworked")
                        ->where("userpassword.username", $request->line)
                        ->where("master_plan.id", $request->master_plan_id)
                        ->where("output_defects.so_det_id", $request->so_det_id)
                        ->whereRaw(OutputDateFilter::onDefectResult("output_reworks", $request->dept, $request->tanggal))
                        ->take($request->qty);

                    $defectIds = $defects->pluck("id")->toArray();

                    if (count($defectIds) > 0) {
                        // VALIDASI CLOSING DATE DI AWAL
                        foreach ($defectIds as $defectId) {
                            $reworkCheck = DB::connection("mysql_sb")->table("output_reworks".$request->dept)->where('defect_id', $defectId)->first();
                            if ($reworkCheck && checkClosingDate(date("Y-m-d", strtotime($reworkCheck->created_at)))) {
                                DB::connection("mysql_sb")->rollBack();
                                return [
                                    "status"     => 400,
                                    "message"    => "Data Rework dengan id : '".$reworkCheck->id."' termasuk ke periode yang sudah ditutup.",
                                    "additional" => "Closing",
                                ];
                            }
                        }

                        // Undo
                        if ($request->action == "undo") {
                            // Log
                            $undoArray = [];
                            foreach ($defectIds as $defectId) {
                                $defect = DB::connection("mysql_sb")->table("output_defects".$request->dept)->where("id", $defectId)->first();
                                $rework = DB::connection("mysql_sb")->table("output_reworks".$request->dept)->where("defect_id", $defectId)->first();

                                if ($defect && $rework) {
                                    $rft = DB::connection("mysql_sb")->table("output_rfts".$request->dept)->where("rework_id", $rework->id)->first();

                                    array_push($undoArray, $this->reworkUndoRow($defect, $rework, $rft));
                                }
                            }

                            $this->insertUndoRows("rework", "output_undo".$request->dept, $request->dept, $undoArray);

                            $beforeReworks = DB::connection("mysql_sb")
                                ->table("output_reworks".$request->dept)
                                ->whereIn("defect_id", $defectIds)
                                ->get();

                            foreach ($beforeReworks as $beforeRework) {
                                $this->saveModifyLog(
                                    'rework',
                                    'undo',
                                    'output_reworks'.$request->dept,
                                    $beforeRework->id,
                                    $request->dept,
                                    $beforeRework,
                                    null
                                );
                            }

                            $beforeRfts = DB::connection("mysql_sb")
                                ->table("output_rfts".$request->dept)
                                ->whereIn("rework_id", $beforeReworks->pluck('id')->toArray())
                                ->get();

                            foreach ($beforeRfts as $beforeRft) {
                                $this->saveModifyLog(
                                    'rft',
                                    'undo',
                                    'output_rfts'.$request->dept,
                                    $beforeRft->id,
                                    $request->dept,
                                    $beforeRft,
                                    null
                                );
                            }

                            // Delete
                            $reworkIds = DB::connection("mysql_sb")->table("output_reworks".$request->dept)->whereIn('defect_id', $defectIds)->pluck("id")->toArray();
                            $deleteReworks = DB::connection("mysql_sb")->table("output_reworks".$request->dept)->whereIn('defect_id', $defectIds)->delete();
                            $deleteRfts = DB::connection("mysql_sb")->table("output_rfts".$request->dept)->whereIn('rework_id', $reworkIds)->delete();

                            if ($deleteReworks) {
                                $this->logUndoUpdate("rework", "output_defects".$request->dept, $request->dept, DB::connection("mysql_sb")->table("output_defects".$request->dept)->whereIn("id", $defectIds)->get(), ["defect_status" => "defect"]);
                                $updateDefects = DB::connection("mysql_sb")->table("output_defects".$request->dept)->whereIn("id", $defectIds)->update([
                                    "defect_status" => "defect",
                                ]);

                                DB::connection("mysql_sb")->commit();
                                return [
                                    "status"  => 200,
                                    "message" => $deleteReworks." Rework berhasil di UNDO.",
                                ];
                            }
                        // Modify
                        } else {
                            // Check So Det
                            $modSoDet = SoDet::selectRaw("so_det.id, act_costing.id id_ws, so_det.color, so_det.size")
                                ->leftJoin("so", "so.id", "=", "so_det.id_so")
                                ->leftJoin("act_costing", "act_costing.id", "=", "so.id_cost")
                                ->where("so_det.id", $modSoDetId)
                                ->first();

                            if ($modSoDet) {
                                // Check Master Plan
                                $modMasterPlan = MasterPlan::select("master_plan.id", "sewing_line")
                                    ->where("tgl_plan", $planDate)
                                    ->where("id_ws", $modSoDet->id_ws)
                                    ->where("color", $modSoDet->color)
                                    ->where("sewing_line", $request->line)
                                    ->whereRaw("(cancel IS NULL or cancel = 'N')")
                                    ->first();

                                $userPlan = UserSbWip::select("user_sb_wip.id")
                                    ->leftJoin("userpassword", "userpassword.line_id", "=", "user_sb_wip.line_id")
                                    ->where("userpassword.username", $request->line)
                                    ->orderBy("user_sb_wip.id", "desc")
                                    ->first();

                                if ($modMasterPlan) {
                                    $updateDataDefect = [
                                        "so_det_id"      => $modSoDet->id,
                                        "master_plan_id" => $modMasterPlan->id,
                                        "created_by"     => (
                                            $request->dept == '_packing'
                                                ? $request->line
                                                : $userPlan->id
                                        )
                                    ];

                                    if ($dateOnly) {
                                        unset($updateDataDefect["created_by"]);
                                    }

                                    $beforeDefects = DB::connection("mysql_sb")
                                        ->table("output_defects".$request->dept)
                                        ->whereIn("id", $defectIds)
                                        ->get();

                                    foreach ($beforeDefects as $beforeDefect) {
                                        $afterData = array_merge(
                                            (array) $beforeDefect,
                                            $updateDataDefect,
                                            $this->dateShiftLog($beforeDefect, $modTanggal)
                                        );

                                        $this->saveModifyLog(
                                            'defect',
                                            'modify',
                                            'output_defects'.$request->dept,
                                            $beforeDefect->id,
                                            $request->dept,
                                            $beforeDefect,
                                            $afterData
                                        );
                                    }

                                    $updateDefects = DB::connection("mysql_sb")
                                        ->table("output_defects".$request->dept)
                                        ->whereIn("id", $defectIds)
                                        ->update($updateDataDefect + $this->dateShiftColumns($modTanggal));

                                    if ($updateDefects) {
                                        $reworkIds = DB::connection("mysql_sb")
                                            ->table("output_reworks".$request->dept)
                                            ->whereIn("defect_id", $defectIds)
                                            ->pluck("id")
                                            ->toArray();

                                        // Rework ikut pindah tanggal
                                        $this->shiftRowsDate("output_reworks".$request->dept, $reworkIds, $modTanggal, "rework", $request->dept);

                                        if ($reworkIds && count($reworkIds) > 0) {
                                            $updateDataRft = [
                                                "so_det_id"      => $modSoDet->id,
                                                "master_plan_id" => $modMasterPlan->id,
                                            ];

                                            $beforeRfts = DB::connection("mysql_sb")
                                                ->table("output_rfts".$request->dept)
                                                ->whereIn("rework_id", $reworkIds)
                                                ->get();

                                            foreach ($beforeRfts as $beforeRft) {
                                                $afterData = array_merge(
                                                    (array) $beforeRft,
                                                    $updateDataRft,
                                                    $this->dateShiftLog($beforeRft, $modTanggal)
                                                );

                                                $this->saveModifyLog(
                                                    'rft',
                                                    'modify',
                                                    'output_rfts'.$request->dept,
                                                    $beforeRft->id,
                                                    $request->dept,
                                                    $beforeRft,
                                                    $afterData
                                                );
                                            }

                                            $updateRft = DB::connection("mysql_sb")
                                                ->table("output_rfts".$request->dept)
                                                ->whereIn("rework_id", $reworkIds)
                                                ->update($updateDataRft + $this->dateShiftColumns($modTanggal));
                                        }

                                        DB::connection("mysql_sb")->commit();
                                        return [
                                            "status"  => 200,
                                            "message" => $updateDefects." Rework berhasil di ubah".$dateMessage.".",
                                        ];
                                    }
                                } else {
                                    DB::connection("mysql_sb")->rollBack();
                                    return [
                                        "status"  => 400,
                                        "message" => "Master Plan untuk size tujuan".($modTanggal ? " di tanggal ".$modTanggal : "")." tidak ditemukan.",
                                    ];
                                }
                            } else {
                                DB::connection("mysql_sb")->rollBack();
                                return [
                                    "status"  => 400,
                                    "message" => "Size tujuan tidak ditemukan.",
                                ];
                            }
                        }
                    }

                    DB::connection("mysql_sb")->rollBack();
                    return [
                        "status"  => 400,
                        "message" => "Data Rework tidak ditemukan.",
                    ];
                } catch (\Exception $e) {
                    DB::connection("mysql_sb")->rollBack();
                    return [
                        "status"  => 500,
                        "message" => "Terjadi kesalahan sistem: ".$e->getMessage(),
                    ];
                }

            case 'reject_':
                DB::connection("mysql_sb")->beginTransaction();
                try {
                    // Take Rejects
                    $rejects = DB::connection("mysql_sb")->table("output_rejects".$request->dept." as output_rejects")
                        ->select("output_rejects.*")
                        ->leftJoin("master_plan", "master_plan.id", "=", "output_rejects.master_plan_id");

                    if ($request->dept == "_packing") {
                        $rejects->leftJoin("userpassword", "userpassword.username", "=", "output_rejects.created_by");
                    } else {
                        $rejects->leftJoin("user_sb_wip", "user_sb_wip.id", "=", "output_rejects.created_by")
                            ->leftJoin("userpassword", "userpassword.line_id", "=", "user_sb_wip.line_id");
                    }

                    $rejects->where("userpassword.username", $request->line)
                        ->where("master_plan.id", $request->master_plan_id)
                        ->where("output_rejects.so_det_id", $request->so_det_id)
                        ->whereRaw(OutputDateFilter::on("output_rejects.created_at", $request->tanggal))
                        ->take($request->qty);

                    $rejectIds = $rejects->pluck("id")->toArray();

                    if (count($rejectIds) > 0) {
                        // VALIDASI CLOSING DATE DI AWAL
                        foreach ($rejectIds as $rejectId) {
                            $rejectCheck = DB::connection("mysql_sb")->table("output_rejects".$request->dept)->where('id', $rejectId)->first();
                            if ($rejectCheck && checkClosingDate(date("Y-m-d", strtotime($rejectCheck->created_at)))) {
                                DB::connection("mysql_sb")->rollBack();
                                return [
                                    "status"     => 400,
                                    "message"    => "Data Reject dengan id : '".$rejectCheck->id."' dan QR : '".($rejectCheck->kode_numbering ?? 'Manual')."' termasuk ke periode yang sudah ditutup.",
                                    "additional" => "Closing",
                                ];
                            }
                        }

                        // Undo
                        if ($request->action == "undo") {
                            // Log
                            $undoArray = [];
                            foreach ($rejectIds as $rejectId) {
                                $reject = DB::connection("mysql_sb")->table("output_rejects".$request->dept)->where('id', $rejectId)->first();

                                if ($reject) {
                                    array_push($undoArray, [
                                        'master_plan_id'   => $reject->master_plan_id,
                                        'so_det_id'        => $reject->so_det_id,
                                        'output_defect_id' => $reject->defect_id,
                                        'output_reject_id' => $reject->id,
                                        'defect_type_id'   => $reject->reject_type_id,
                                        'defect_area_id'   => $reject->reject_area_id,
                                        'defect_area_x'    => $reject->reject_area_x,
                                        'defect_area_y'    => $reject->reject_area_y,
                                        'kode_numbering'   => $reject->kode_numbering,
                                        'keterangan'       => 'reject',
                                        'created_by'       => $reject->created_by,
                                        'undo_by_nds'      => Auth::user()->id,
                                        'undo_at'          => Carbon::now(),
                                        'created_at'       => $reject->created_at,
                                        'updated_at'       => $reject->updated_at
                                    ]);
                                }
                            }

                            $this->insertUndoRows("reject", "output_undo".$request->dept, $request->dept, $undoArray);

                            $beforeRejects = DB::connection("mysql_sb")
                                ->table("output_rejects".$request->dept)
                                ->whereIn("id", $rejectIds)
                                ->get();

                            foreach ($beforeRejects as $beforeReject) {
                                $this->saveModifyLog(
                                    'reject',
                                    'undo',
                                    'output_rejects'.$request->dept,
                                    $beforeReject->id,
                                    $request->dept,
                                    $beforeReject,
                                    null
                                );
                            }

                            // Delete
                            $defectIds = DB::connection("mysql_sb")->table("output_rejects".$request->dept)->whereNotNull("defect_id")->whereIn('id', $rejectIds)->pluck("defect_id")->toArray();
                            $deleteRejects = DB::connection("mysql_sb")->table("output_rejects".$request->dept)->whereIn('id', $rejectIds)->delete();

                            if ($deleteRejects) {
                                $this->logUndoUpdate("reject", "output_defects".$request->dept, $request->dept, DB::connection("mysql_sb")->table("output_defects".$request->dept)->whereIn("id", $defectIds)->get(), ["defect_status" => "defect"]);
                                $updateDefects = DB::connection("mysql_sb")->table("output_defects".$request->dept)->whereIn("id", $defectIds)->update([
                                    "defect_status" => "defect",
                                ]);

                                DB::connection("mysql_sb")->commit();
                                return [
                                    "status"  => 200,
                                    "message" => $deleteRejects." Reject berhasil di UNDO.",
                                ];
                            }
                        // Modify
                        } else {
                            // Check So Det
                            $modSoDet = SoDet::selectRaw("so_det.id, act_costing.id id_ws, so_det.color, so_det.size")
                                ->leftJoin("so", "so.id", "=", "so_det.id_so")
                                ->leftJoin("act_costing", "act_costing.id", "=", "so.id_cost")
                                ->where("so_det.id", $modSoDetId)
                                ->first();

                            if ($modSoDet) {
                                // Check Master Plan
                                $modMasterPlan = MasterPlan::select("master_plan.id", "sewing_line")
                                    ->where("tgl_plan", $planDate)
                                    ->where("id_ws", $modSoDet->id_ws)
                                    ->where("color", $modSoDet->color)
                                    ->where("sewing_line", $request->line)
                                    ->whereRaw("(cancel IS NULL or cancel = 'N')")
                                    ->first();

                                $userPlan = UserSbWip::select("user_sb_wip.id")
                                    ->leftJoin("userpassword", "userpassword.line_id", "=", "user_sb_wip.line_id")
                                    ->where("userpassword.username", $request->line)
                                    ->orderBy("user_sb_wip.id", "desc")
                                    ->first();

                                if ($modMasterPlan) {
                                    $updateDataReject = [
                                        "so_det_id"      => $modSoDet->id,
                                        "master_plan_id" => $modMasterPlan->id,
                                        "created_by"     => (
                                            $request->dept == '_packing'
                                                ? $request->line
                                                : $userPlan->id
                                        )
                                    ];

                                    if ($dateOnly) {
                                        unset($updateDataReject["created_by"]);
                                    }

                                    $beforeRejects = DB::connection("mysql_sb")
                                        ->table("output_rejects".$request->dept)
                                        ->whereIn("id", $rejectIds)
                                        ->get();

                                    foreach ($beforeRejects as $beforeReject) {
                                        $afterData = array_merge(
                                            (array) $beforeReject,
                                            $updateDataReject,
                                            $this->dateShiftLog($beforeReject, $modTanggal)
                                        );

                                        $this->saveModifyLog(
                                            'reject',
                                            'modify',
                                            'output_rejects'.$request->dept,
                                            $beforeReject->id,
                                            $request->dept,
                                            $beforeReject,
                                            $afterData
                                        );
                                    }

                                    $updateRejects = DB::connection("mysql_sb")
                                        ->table("output_rejects".$request->dept)
                                        ->whereIn("id", $rejectIds)
                                        ->update($updateDataReject + $this->dateShiftColumns($modTanggal));

                                    if ($updateRejects) {
                                        $defectIds = DB::connection("mysql_sb")
                                            ->table("output_rejects".$request->dept)
                                            ->whereIn("id", $rejectIds)
                                            ->whereNotNull("defect_id")
                                            ->pluck("defect_id")
                                            ->toArray();

                                        if ($defectIds && count($defectIds) > 0) {
                                            $updateDataDefect = [
                                                "so_det_id"      => $modSoDet->id,
                                                "master_plan_id" => $modMasterPlan->id,
                                            ];

                                            $beforeDefects = DB::connection("mysql_sb")
                                                ->table("output_defects".$request->dept)
                                                ->whereIn("id", $defectIds)
                                                ->get();

                                            foreach ($beforeDefects as $beforeDefect) {
                                                $afterData = array_merge(
                                                    (array) $beforeDefect,
                                                    $updateDataDefect,
                                                    $this->dateShiftLog($beforeDefect, $modTanggal)
                                                );

                                                $this->saveModifyLog(
                                                    'defect',
                                                    'modify',
                                                    'output_defects'.$request->dept,
                                                    $beforeDefect->id,
                                                    $request->dept,
                                                    $beforeDefect,
                                                    $afterData
                                                );
                                            }

                                            $updateDefects = DB::connection("mysql_sb")
                                                ->table("output_defects".$request->dept)
                                                ->whereIn("id", $defectIds)
                                                ->update($updateDataDefect + $this->dateShiftColumns($modTanggal));
                                        }

                                        DB::connection("mysql_sb")->commit();
                                        return [
                                            "status"  => 200,
                                            "message" => $updateRejects." Reject berhasil di ubah".$dateMessage.".",
                                        ];
                                    }
                                } else {
                                    DB::connection("mysql_sb")->rollBack();
                                    return [
                                        "status"  => 400,
                                        "message" => "Master Plan untuk size tujuan".($modTanggal ? " di tanggal ".$modTanggal : "")." tidak ditemukan.",
                                    ];
                                }
                            } else {
                                DB::connection("mysql_sb")->rollBack();
                                return [
                                    "status"  => 400,
                                    "message" => "Size tujuan tidak ditemukan.",
                                ];
                            }
                        }
                    }

                    DB::connection("mysql_sb")->rollBack();
                    return [
                        "status"  => 400,
                        "message" => "Data Reject tidak ditemukan.",
                    ];
                } catch (\Exception $e) {
                    DB::connection("mysql_sb")->rollBack();
                    return [
                        "status"  => 500,
                        "message" => "Terjadi kesalahan sistem: ".$e->getMessage(),
                    ];
                }

            default:
                return [
                    "status"  => 400,
                    "message" => "Terjadi kesalahan.",
                ];
        }
    }

    private function masterPlanDate($masterPlanId) {
        return MasterPlan::where("id", $masterPlanId)->value("tgl_plan");
    }

    // Validasi tanggal tujuan modify (format Y-m-d, tidak melebihi hari ini, bukan periode closing). Return pesan error atau null
    private function modifyDateError($date) {
        $parsedDate = \DateTime::createFromFormat("Y-m-d", (string) $date);

        if (!$parsedDate || $parsedDate->format("Y-m-d") !== $date) {
            return "Format tanggal tujuan tidak valid.";
        }

        if ($date > date("Y-m-d")) {
            return "Tanggal tujuan tidak boleh melebihi hari ini.";
        }

        if (checkClosingDate($date)) {
            return "Tanggal tujuan termasuk ke periode yang sudah ditutup.";
        }

        return null;
    }

    // SQL: ganti tanggal kolom (jam tetap). $date wajib sudah lolos modifyDateError
    private function shiftDateSql($date, $column, $table = null) {
        $col = ($table ? $table."." : "").$column;

        return "CASE WHEN ".$col." IS NULL THEN NULL ELSE CONCAT('".$date."', ' ', TIME(".$col.")) END";
    }

    // Kolom update created_at & updated_at ke tanggal tujuan (jam tetap), kosong jika tanpa tanggal
    private function dateShiftColumns($date, $columns = ["created_at", "updated_at"]) {
        $result = [];

        if ($date) {
            foreach ($columns as $column) {
                $result[$column] = DB::raw($this->shiftDateSql($date, $column));
            }
        }

        return $result;
    }

    // Nilai after untuk log dari dateShiftColumns
    private function dateShiftLog($row, $date, $columns = ["created_at", "updated_at"]) {
        $result = [];

        if ($date) {
            foreach ($columns as $column) {
                $result[$column] = isset($row->$column) && $row->$column ? $date." ".date("H:i:s", strtotime($row->$column)) : null;
            }
        }

        return $result;
    }

    // Ganti tanggal (jam tetap) pada baris $table dengan id $ids + log. Return jumlah baris yang berubah
    private function shiftRowsDate($table, $ids, $date, $logType, $dept, $columns = ["created_at", "updated_at"], $idColumn = "id") {
        $ids = array_values(array_filter(array_unique($ids)));

        if (!$date || count($ids) < 1) {
            return 0;
        }

        $connection = DB::connection("mysql_sb");

        $before = $connection->table($table)->whereIn($idColumn, $ids)->get();

        if ($before->isEmpty()) {
            return 0;
        }

        foreach ($before as $row) {
            $this->saveModifyLog($logType, "modify", $table, $row->id, $dept, $row, array_merge((array) $row, $this->dateShiftLog($row, $date, $columns)));
        }

        return $connection->table($table)->whereIn("id", $before->pluck("id")->toArray())->update($this->dateShiftColumns($date, $columns));
    }

    private function saveModifyLog($type, $actionType, $tableName, $recordId, $dept, $before, $after = null)
    {
        $changed = [];

        if ($after) {
            foreach ($after as $key => $value) {

                $beforeValue = isset($before->$key) ? $before->$key : null;

                if ($beforeValue != $value) {
                    $changed[$key] = [
                        'before' => $beforeValue,
                        'after'  => $value
                    ];
                }
            }
        }

        $batch = UndoHistoryService::hasBatchColumn() ? ['batch_id' => $this->modifyBatchId ??= (string) Str::uuid()] : [];

        DB::connection("mysql_sb")->table("output_modify_logs")->insert($batch + [
            'type'           => $type,
            'action_type'    => $actionType,
            'table_name'     => $tableName,
            'record_id'      => $recordId,
            'dept'           => $dept,

            'before_data'    => json_encode($before),
            'after_data'     => $after ? json_encode($after) : null,
            'changed_fields' => json_encode($changed),

            'modified_by'    => Auth::user()->id,
            'modified_at'    => Carbon::now(),

            'created_at'     => Carbon::now(),
            'updated_at'     => Carbon::now(),
        ]);
    }

    public function getMasterPlan(Request $request) {
        // Master Plan for From
        $fromMasterPlanSql = MasterPlan::selectRaw('
                master_plan.id,
                master_plan.tgl_plan as tanggal,
                master_plan.id_ws as id_ws,
                act_costing.kpno as no_ws,
                act_costing.styleno as style,
                master_plan.color as color,
                master_plan.cancel
            ')->
            leftJoin('act_costing', 'act_costing.id', '=', 'master_plan.id_ws');
            // where('master_plan.cancel', '!=', 'Y');

        // Date Filter
        if ($request->date) {
            $fromMasterPlanSql->whereRaw('master_plan.tgl_plan = "'.$request->date.'"');
        } else {
            $fromMasterPlanSql->whereRaw('YEAR(master_plan.tgl_plan) = "'.date('Y').'"');
        }
        // Line Filter
        if ($request->line) {
            $fromMasterPlanSql->where('master_plan.sewing_line', $request->line);
        }
        $fromMasterPlans = $fromMasterPlanSql->
            orderBy('master_plan.tgl_plan', 'desc')->
            orderBy('act_costing.kpno', 'asc')->
            get();

        return $fromMasterPlans;
    }

    public function undoDefectInOut(Request $request) {
        return view("sewing.tools.undo-defect-in-out", ["page" => "dashboard-sewing-eff"]);
    }

    public function undoDefectInOutSubmit(Request $request) {
        $department = $request->department == "packing" ? "packing" : "qc";
        $kodeNumbering = $this->parseKodeNumbering($request->kode_numbering);

        if (count($kodeNumbering) < 1) {
            return ["status" => 400, "message" => "Harap isi kode numbering."];
        }

        $connection = DB::connection("mysql_sb");
        $connection->beginTransaction();

        try {
            // Satu kode bisa ada di QC dan Finishing, undo hanya department yang dipilih
            $rows = $connection->table("output_defect_in_out")
                ->where("output_type", $department)
                ->whereIn("kode_numbering", $kodeNumbering)
                ->lockForUpdate()
                ->get();

            if ($rows->isEmpty()) {
                $connection->rollBack();

                return ["status" => 400, "message" => "Data Defect In Out ".($department == "packing" ? "FINISHING" : "QC")." tidak ditemukan."];
            }

            // Check Closing
            foreach ($rows as $row) {
                if (checkClosingDate(date("Y-m-d", strtotime($row->created_at)))) {
                    $connection->rollBack();

                    return [
                        "status" => 400,
                        "message" => "Data tidak dapat disimpan karena periode sudah ditutup.",
                        "additional" => "Closing"
                    ];
                }
            }

            $result = [];
            foreach ($rows as $row) {
                $query = $connection->table("output_defect_in_out")->where("id", $row->id);

                if ($row->status == "reworked") {
                    // Undo OUT
                    $after = ["status" => "defect"];

                    $this->saveModifyLog("defect_in_out_qr", "undo", "output_defect_in_out", $row->id, $department, $row, array_merge((array) $row, $after));
                    $query->update($after);

                    array_push($result, "Defect IN/OUT ".$row->kode_numbering." -> UPDATED TO DEFECT <br>");
                } else {
                    // Undo IN
                    $this->saveModifyLog("defect_in_out_qr", "undo", "output_defect_in_out", $row->id, $department, $row);
                    $query->delete();

                    array_push($result, "Defect IN/OUT ".$row->kode_numbering." -> DELETED <br>");
                }
            }

            $connection->commit();

            return $result;
        } catch (\Throwable $e) {
            $connection->rollBack();

            Log::channel("modifyDefectInOut")->error("Undo Defect In Out (QR) error: ".$e->getMessage());

            return ["status" => 500, "message" => "Terjadi kesalahan sistem: ".$e->getMessage()];
        }
    }

    // Kode numbering dari textarea (pisah baris / koma / spasi)
    private function parseKodeNumbering($input) {
        if (is_array($input)) {
            $input = implode("\n", $input);
        }

        return array_values(array_unique(array_filter(array_map("trim", preg_split('/[\s,]+/', str_replace(["'", '"'], '', (string) $input))))));
    }

    // Update tanggal Defect In Out (QR). Tanggal IN >= tanggal defect, Tanggal OUT >= tanggal IN
    public function updateDefectInOutDate(Request $request) {
        $department = $request->department == "packing" ? "packing" : "qc";
        $suffix = $department == "packing" ? "_packing" : "";
        $kodeNumbering = $this->parseKodeNumbering($request->kode_numbering);
        $tanggalIn = $request->tanggal_in ?: null;
        $tanggalOut = $request->tanggal_out ?: null;

        if (count($kodeNumbering) < 1 || (!$tanggalIn && !$tanggalOut)) {
            return ["status" => 400, "message" => "Harap isi kode numbering dan tanggal."];
        }

        foreach (array_filter([$tanggalIn, $tanggalOut]) as $date) {
            if ($dateError = $this->modifyDateError($date)) {
                return ["status" => 400, "message" => $dateError];
            }
        }

        $connection = DB::connection("mysql_sb");
        $connection->beginTransaction();

        try {
            $rows = $connection->table("output_defect_in_out")
                ->leftJoin("output_defects".$suffix." as output_defects", "output_defects.id", "=", "output_defect_in_out.defect_id")
                ->selectRaw("output_defect_in_out.*, output_defects.created_at as source_created_at")
                ->where("output_defect_in_out.output_type", $department)
                ->whereIn("output_defect_in_out.kode_numbering", $kodeNumbering)
                ->lockForUpdate()
                ->get();

            if ($rows->isEmpty()) {
                $connection->rollBack();

                return ["status" => 400, "message" => "Data Defect In Out tidak ditemukan."];
            }

            $inIds = [];
            $inWithUpdatedIds = [];
            $outIds = [];
            $messages = [];

            foreach ($rows as $row) {
                $outDate = $row->reworked_at ?: $row->updated_at;

                foreach (array_filter([$row->created_at, $row->status == "reworked" ? $outDate : null]) as $date) {
                    if (checkClosingDate(date("Y-m-d", strtotime($date)))) {
                        $connection->rollBack();

                        return ["status" => 400, "message" => "Defect In Out ".$row->kode_numbering." termasuk ke periode yang sudah ditutup.", "additional" => "Closing"];
                    }
                }

                $newIn = $tanggalIn ?: date("Y-m-d", strtotime($row->created_at));

                if ($row->source_created_at && date("Y-m-d", strtotime($row->source_created_at)) > $newIn) {
                    $connection->rollBack();

                    return ["status" => 400, "message" => "Tanggal IN ".$row->kode_numbering." lebih kecil dari tanggal defect (".date("Y-m-d", strtotime($row->source_created_at)).")."];
                }

                if ($row->status == "reworked") {
                    $newOut = $tanggalOut ?: ($outDate ? date("Y-m-d", strtotime($outDate)) : null);

                    if ($newOut && $newOut < $newIn) {
                        $connection->rollBack();

                        return ["status" => 400, "message" => "Tanggal OUT ".$row->kode_numbering." (".$newOut.") lebih kecil dari tanggal IN (".$newIn.")."];
                    }

                    if ($tanggalOut) {
                        $outIds[] = $row->id;
                    }
                } else if ($tanggalOut) {
                    $messages[] = $row->kode_numbering." belum OUT, tanggal OUT dilewati";
                }

                if ($tanggalIn) {
                    // Status defect : updated_at masih tanggal IN
                    if ($row->status == "reworked") {
                        $inIds[] = $row->id;
                    } else {
                        $inWithUpdatedIds[] = $row->id;
                    }
                }
            }

            $logType = "defect_in_out_qr";
            $affectedIn = $this->shiftRowsDate("output_defect_in_out", $inIds, $tanggalIn, $logType, $department, ["created_at"]) +
                $this->shiftRowsDate("output_defect_in_out", $inWithUpdatedIds, $tanggalIn, $logType, $department, ["created_at", "updated_at"]);
            $affectedOut = $this->shiftRowsDate("output_defect_in_out", $outIds, $tanggalOut, $logType, $department, ["reworked_at", "updated_at"]);

            $connection->commit();

            if ($tanggalIn) {
                array_unshift($messages, $affectedIn." Defect IN berhasil diubah ke tanggal ".$tanggalIn);
            }

            if ($tanggalOut) {
                array_splice($messages, $tanggalIn ? 1 : 0, 0, [$affectedOut." Defect OUT berhasil diubah ke tanggal ".$tanggalOut]);
            }

            Log::channel("modifyDefectInOut")->info("Update tanggal Defect In Out (QR)", ["request" => $request->only(["department", "kode_numbering", "tanggal_in", "tanggal_out"]), "user" => Auth::user()->username]);

            return ["status" => 200, "message" => implode("<br>", $messages)];
        } catch (\Throwable $e) {
            $connection->rollBack();

            Log::channel("modifyDefectInOut")->error("Update tanggal Defect In Out (QR) error: ".$e->getMessage());

            return ["status" => 500, "message" => "Terjadi kesalahan sistem: ".$e->getMessage()];
        }
    }

    // Update tanggal & grade Reject In (QR). Tanggal >= tanggal reject asal dan <= tanggal reject out (jika sudah out)
    public function updateRejectIn(Request $request) {
        $department = $request->department == "packing" ? "packing" : "qc";
        $suffix = $department == "packing" ? "_packing" : "";
        $kodeNumbering = $this->parseKodeNumbering($request->kode_numbering);
        $tanggal = $request->tanggal ?: null;
        $modifyGrade = (bool) $request->grade;
        $grade = $request->grade == "-" ? null : $request->grade;

        if (count($kodeNumbering) < 1 || (!$tanggal && !$modifyGrade)) {
            return ["status" => 400, "message" => "Harap isi kode numbering dan tanggal / grade."];
        }

        if ($tanggal && ($dateError = $this->modifyDateError($tanggal))) {
            return ["status" => 400, "message" => $dateError];
        }

        if ($modifyGrade && mb_strlen($request->grade) > 50) {
            return ["status" => 400, "message" => "Grade tidak valid."];
        }

        $connection = DB::connection("mysql_sb");
        $connection->beginTransaction();

        try {
            $rows = $connection->table("output_reject_in")
                ->selectRaw("
                    output_reject_in.*,
                    (SELECT src.created_at FROM output_rejects".$suffix." src WHERE src.id = output_reject_in.reject_id) as source_created_at,
                    (SELECT MIN(output_reject_out_detail.created_at) FROM output_reject_out_detail WHERE output_reject_out_detail.reject_in_id = output_reject_in.id) as out_created_at
                ")
                ->where("output_reject_in.output_type", $department)
                ->whereIn("output_reject_in.kode_numbering", $kodeNumbering)
                ->lockForUpdate()
                ->get();

            if ($rows->isEmpty()) {
                $connection->rollBack();

                return ["status" => 400, "message" => "Data Reject In tidak ditemukan."];
            }

            foreach ($rows as $row) {
                if (checkClosingDate(date("Y-m-d", strtotime($row->created_at)))) {
                    $connection->rollBack();

                    return ["status" => 400, "message" => "Reject In ".$row->kode_numbering." termasuk ke periode yang sudah ditutup.", "additional" => "Closing"];
                }

                if ($tanggal && $row->source_created_at && date("Y-m-d", strtotime($row->source_created_at)) > $tanggal) {
                    $connection->rollBack();

                    return ["status" => 400, "message" => "Tanggal ".$row->kode_numbering." lebih kecil dari tanggal reject (".date("Y-m-d", strtotime($row->source_created_at)).")."];
                }

                if ($tanggal && $row->out_created_at && date("Y-m-d", strtotime($row->out_created_at)) < $tanggal) {
                    $connection->rollBack();

                    return ["status" => 400, "message" => "Tanggal ".$row->kode_numbering." lebih besar dari tanggal reject out (".date("Y-m-d", strtotime($row->out_created_at)).")."];
                }
            }

            $logType = "reject_in_qr";
            $messages = [];

            if ($tanggal) {
                // Status rejected : updated_at masih tanggal IN, reworked : updated_at = waktu rework (tetap)
                $affectedDate = $this->shiftRowsDate("output_reject_in", $rows->where("status", "!=", "reworked")->pluck("id")->toArray(), $tanggal, $logType, $department, ["created_at", "updated_at"]) +
                    $this->shiftRowsDate("output_reject_in", $rows->where("status", "reworked")->pluck("id")->toArray(), $tanggal, $logType, $department, ["created_at"]);

                $messages[] = $affectedDate." Reject In berhasil diubah ke tanggal ".$tanggal;
            }

            if ($modifyGrade) {
                $gradeRows = $connection->table("output_reject_in")->whereIn("id", $rows->pluck("id")->toArray())->get()->filter(function ($row) use ($grade) {
                    return (string) $row->grade !== (string) $grade;
                });

                foreach ($gradeRows as $gradeRow) {
                    $this->saveModifyLog($logType, "modify", "output_reject_in", $gradeRow->id, $department, $gradeRow, array_merge((array) $gradeRow, ["grade" => $grade]));
                }

                $affectedGrade = $gradeRows->isNotEmpty() ? $connection->table("output_reject_in")->whereIn("id", $gradeRows->pluck("id")->toArray())->update(["grade" => $grade, "updated_at" => DB::raw("updated_at")]) : 0;

                $messages[] = $affectedGrade." Reject In berhasil diubah ke grade ".($grade ?: "(tanpa grade)");
            }

            $connection->commit();

            Log::channel("modifyRejectInOut")->info("Update Reject In (QR)", ["request" => $request->only(["department", "kode_numbering", "tanggal", "grade"]), "user" => Auth::user()->username]);

            return ["status" => 200, "message" => implode("<br>", $messages)];
        } catch (\Throwable $e) {
            $connection->rollBack();

            Log::channel("modifyRejectInOut")->error("Update Reject In (QR) error: ".$e->getMessage());

            return ["status" => 500, "message" => "Terjadi kesalahan sistem: ".$e->getMessage()];
        }
    }

    public function undoReject(Request $request) {
        $grades = DB::connection('mysql_sb')->table('output_reject_in')->select('grade')->whereNotNull('grade')->where('grade', '!=', '')->groupBy('grade')->orderBy('grade', 'asc')->pluck('grade');

        return view("sewing.tools.undo-reject", ["page" => "dashboard-sewing-eff", "grades" => $grades]);
    }

    public function undoRejectSubmit(Request $request) {
        if ($request->kode_numbering) {
            $kodeNumbering = addQuotesAround($request->kode_numbering);

            if ($request->department) {
                $department = $request->department == "packing" ? "_packing" : "";
            } else {
                $department = "";
            }

            // Check Closing
            $dataCheckClosing = DB::connection('mysql_sb')
                ->table("output_reject_in")
                ->selectRaw("DATE_FORMAT(created_at, '%Y-%m-%d') as tanggal")
                ->whereRaw("kode_numbering in (" . $kodeNumbering . ")")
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

            if ($kodeNumbering) {
                $kodeNumberingOutput = RejectIn::selectRaw("
                        output_reject_in.id,
                        output_reject_in.reject_id,
                        output_reject_in.kode_numbering,
                        DATE(output_reject_in.created_at) as tanggal,
                        output_reject_in.created_at time_in,
                        output_reject_in.updated_at time_out,
                        master_plan.sewing_line sewing_line,
                        (CASE WHEN output_reject_in.output_type = 'packing' THEN 'finishing' ELSE output_reject_in.output_type END) as output_type,
                        output_reject_in.kode_numbering,
                        mastersupplier.Supplier as buyer,
                        act_costing.kpno ws,
                        act_costing.styleno style,
                        so_det.color color,
                        so_det.size size,
                        master_plan.gambar gambar,
                        output_reject_in.reject_area_x reject_area_x,
                        output_reject_in.reject_area_y reject_area_y,
                        output_reject_in.status,
                        output_reject_in.grade,
                        COALESCE(reject_detail.defect_types_check, output_defect_types.defect_type) as defect_type,
                        COALESCE(reject_detail.defect_areas_check, output_defect_areas.defect_area) as defect_area,
                        output_reject_out.tujuan as allocation
                    ")->
                    // Reject
                    leftJoin("output_rejects", "output_rejects.id", "=", "output_reject_in.reject_id")->
                    // Reject Packing
                    leftJoin("output_rejects_packing", "output_rejects_packing.id", "=", "output_reject_in.reject_id")->
                    // Reject Finishing
                    leftJoin("output_check_finishing", "output_check_finishing.id", "=", "output_reject_in.reject_id")->
                    // Reject Detail
                    leftJoin("output_reject_out_detail", "output_reject_out_detail.reject_in_id", "=", "output_reject_in.id")->
                    leftJoin("output_reject_out", "output_reject_out.id", "=", "output_reject_out_detail.reject_out_id")->
                    leftJoin("output_defect_types", "output_defect_types.id", "=", "output_reject_in.reject_type_id")->
                    leftJoin("output_defect_areas", "output_defect_areas.id", "=", "output_reject_in.reject_area_id")->
                    leftJoin("so_det", "so_det.id", "=", "output_reject_in.so_det_id")->
                    leftJoin("so", "so.id", "=", "so_det.id_so")->
                    leftJoin("act_costing", "act_costing.id", "=", "so.id_cost")->
                    leftJoin("mastersupplier", "mastersupplier.Id_Supplier", "=", "act_costing.id_buyer")->
                    leftJoin("master_plan", "master_plan.id", "=", "output_reject_in.master_plan_id")->
                    leftJoin(DB::raw("(select output_reject_in_detail.reject_in_id, GROUP_CONCAT(output_defect_types.defect_type SEPARATOR ' , ') defect_types_check, GROUP_CONCAT(output_defect_areas.defect_area SEPARATOR ' , ') defect_areas_check from output_reject_in_detail left join output_defect_types on output_defect_types.id = output_reject_in_detail.reject_type_id left join output_defect_areas on output_defect_areas.id = output_reject_in_detail.reject_area_id where output_reject_in_detail.id is not null group by output_reject_in_detail.reject_in_id) as reject_detail"), "reject_detail.reject_in_id", "=", "output_reject_in.id")->
                    leftJoin("userpassword", "userpassword.line_id", "=", "output_reject_in.line_id")->
                    whereRaw("
                        output_reject_in.kode_numbering IN (".$kodeNumbering.")
                        AND
                        output_reject_in.output_type = '".($request->department ? $request->department : 'qc')."'
                    ")->
                    groupByRaw("output_reject_in.id")->
                    get();

                // Batch log agar undo ini bisa di-restore (lihat restoreUndoRejectSubmit)
                $undoBatch = (string) Str::uuid();
                $undoDepartment = $request->department ? $request->department : 'qc';
                $logUndoReject = function ($table, $rowId, $output, array $data, array $extra = []) use ($undoBatch, $undoDepartment) {
                    logHistory($rowId, array_merge([
                        "batch" => $undoBatch,
                        "table" => $table,
                        "action" => "deleted",
                        "reject_in_id" => $output->id,
                        "kode_numbering" => $output->kode_numbering,
                        "department" => $undoDepartment,
                        "data" => $data,
                    ], $extra), "undoRejectSubmit");

                    // Log Riwayat Undo (action 'created' dicatat sendiri di bawah)
                    if (empty($extra)) {
                        $this->saveModifyLog("undo_reject_qr", "undo", $table, $rowId, $undoDepartment, (object) $data);
                    }
                };

                $result = [];

                DB::connection('mysql_sb')->beginTransaction();

                foreach ($kodeNumberingOutput as $output) {
                    $message = "";

                    // Restore reject when reworked
                    if ($output->status == 'reworked') {
                        // output_type 'packing' di-alias menjadi 'finishing' pada query di atas
                        $isPacking = $output->output_type == 'finishing';

                        $rft = null;
                        $defect = null;
                        $reject = null;

                        if ($isPacking) {
                            $rft = RftPacking::where("kode_numbering", $output->kode_numbering)->first();
                            $defect = DefectPacking::where("kode_numbering", $output->kode_numbering)->first();
                            $reject = RejectPacking::where("kode_numbering", $output->kode_numbering)->first();
                        } else {
                            $rft = Rft::where("kode_numbering", $output->kode_numbering)->first();
                            $defect = Defect::where("kode_numbering", $output->kode_numbering)->first();
                            $reject = Reject::where("kode_numbering", $output->kode_numbering)->first();
                        }

                        if ($rft || $defect || $reject) {
                            // Jangan delete dan jangan update
                            array_push($result, "Reject In ".$output->kode_numbering." -> SKIPPED (output sudah ada) <br>");
                            continue;
                        } else {
                            // Output undo & Tentukan model dinamis berdasarkan departemen
                            if ($isPacking) {
                                $undoModel = UndoPacking::query();
                                $tableName = "output_undo_packing";
                                $defectModel = DefectPacking::class;
                                $rejectModel = RejectPacking::class;
                            } else {
                                $undoModel = Undo::query();
                                $tableName = "output_undo";
                                $defectModel = Defect::class;
                                $rejectModel = Reject::class;
                            }

                            $restoreData = $undoModel->selectRaw("{$tableName}.*, {$tableName}.id as undo_id, master_plan.cancel as plan_cancel, ".$this->restorePlanMismatchSelect($tableName))
                                ->leftJoin("master_plan", "master_plan.id", "=", "{$tableName}.master_plan_id")
                                ->where("{$tableName}.output_reject_id", $output->reject_id)
                                ->first();

                            // Jika data restore tidak ditemukan, lewati proses
                            if (!$restoreData) {
                                array_push($result, "Reject In ".$output->kode_numbering." -> SKIPPED (data undo tidak ditemukan) <br>");
                                continue;
                            }

                            // Jika Master Plan Cancel, lewati proses
                            if ($restoreData->plan_cancel == 'Y') {
                                array_push($result, "Reject In ".$output->kode_numbering." -> SKIPPED (master plan cancel) <br>");
                                continue;
                            }

                            // Jika Master Plan tidak sesuai WS / warna output, lewati proses
                            if ($restoreData->plan_mismatch == 1) {
                                array_push($result, "Reject In ".$output->kode_numbering." -> SKIPPED (WS/warna master plan tidak sesuai) <br>");
                                continue;
                            }

                            // Handle Defect
                            $currentDefect = null;
                            $defectCreated = false;
                            $defectPrevStatus = null;
                            if ($restoreData->output_defect_id) {
                                // Cari defect menggunakan model departemen yang sesuai
                                $currentDefect = $defectModel::where("id", $restoreData->output_defect_id)->first();

                                if (!$currentDefect) {
                                    $defectCreated = true;
                                    // Buat Defect Baru
                                    $currentDefect = $defectModel::create([
                                        "master_plan_id" => $restoreData->master_plan_id,
                                        "so_det_id"      => $restoreData->so_det_id,
                                        "kode_numbering" => $restoreData->kode_numbering,
                                        "no_cut_size"    => $restoreData->kode_numbering,
                                        "defect_type_id" => $restoreData->defect_type_id,
                                        "defect_area_id" => $restoreData->defect_area_id,
                                        "defect_area_x"  => $restoreData->defect_area_x,
                                        "defect_area_y"  => $restoreData->defect_area_y,
                                        'status'         => 'NORMAL',
                                        'defect_status'  => 'rejected',
                                        "created_by"     => $restoreData->created_by,
                                        "created_at"     => $restoreData->created_at,
                                        "updated_at"     => $restoreData->updated_at,
                                    ]);
                                } else {
                                    // Update Defect yang ada
                                    $defectPrevStatus = $currentDefect->defect_status;
                                    $this->logUndoUpdate("undo_reject_qr", $currentDefect->getTable(), $undoDepartment, [(object) $currentDefect->getRawOriginal()], ["defect_status" => "rejected"]);
                                    $currentDefect->timestamps = false;
                                    $currentDefect->defect_status = 'rejected';
                                    $currentDefect->save();
                                }
                            }

                            // Create REJECT menggunakan model departemen yang sesuai dan variabel $restoreData
                            $createdReject = $rejectModel::create([
                                "master_plan_id" => $restoreData->master_plan_id,
                                "so_det_id"      => $restoreData->so_det_id,
                                'defect_id'      => $currentDefect ? $currentDefect->id : null,
                                "kode_numbering" => $restoreData->kode_numbering,
                                "no_cut_size"    => $restoreData->kode_numbering,
                                'status'         => "NORMAL",
                                'reject_status'  => $currentDefect ? 'defect' : 'mati',
                                "reject_type_id" => $restoreData->defect_type_id,
                                "reject_area_id" => $restoreData->defect_area_id,
                                "reject_area_x"  => $restoreData->defect_area_x,
                                "reject_area_y"  => $restoreData->defect_area_y,
                                "created_by"     => $restoreData->created_by,
                                "created_at"     => $restoreData->created_at,
                                "updated_at"     => $restoreData->updated_at,
                            ]);

                            // Log restore
                            logHistory($restoreData->undo_id, array_merge($restoreData->toArray(), [
                                "restore_department" => $isPacking ? "packing" : "sewing",
                            ]), "restoreUndoReject");

                            // Log untuk restore undo reject: reject yang dibuat, defect, dan baris undo mentah
                            $undoRaw = DB::connection('mysql_sb')->table($tableName)->where("id", $restoreData->undo_id)->first();
                            $logUndoReject($createdReject->getTable(), $createdReject->id, $output, $undoRaw ? (array) $undoRaw : [], [
                                "action" => "created",
                                "undo_table" => $tableName,
                                "defect_table" => $currentDefect ? $currentDefect->getTable() : null,
                                "defect_id" => $currentDefect ? $currentDefect->id : null,
                                "defect_created" => $defectCreated,
                                "defect_prev_status" => $defectPrevStatus,
                            ]);

                            // Log Riwayat Undo : baris yang dibuat & data undo yang dihapus
                            foreach (array_filter([$createdReject, $defectCreated ? $currentDefect : null]) as $created) {
                                $createdRaw = DB::connection('mysql_sb')->table($created->getTable())->where("id", $created->id)->first();
                                $this->saveModifyLog("undo_reject_qr", "insert", $created->getTable(), $created->id, $undoDepartment, null, (array) $createdRaw);
                            }

                            $this->logModifyRows("undo_reject_qr", "undo", $tableName, $undoDepartment, array_filter([$undoRaw]));

                            // Hapus data undo yang sudah di-restore agar tidak di-restore dua kali
                            $undoModel->getModel()->newQuery()->where("id", $restoreData->undo_id)->delete();

                            $message .= "Reject ".$output->kode_numbering." -> RESTORED <br>";
                        }
                    }

                    // Reject In Detail
                    $rejectInDetail = RejectInDetail::where("reject_in_id", $output->id)->get();
                    if ($rejectInDetail && $rejectInDetail->count() > 0) {
                        $rejectInDetailIds = $rejectInDetail->pluck("id")->toArray();

                        // Delete Detail Position
                        $rejectInDetailPositions = RejectInDetailPosition::whereIn("reject_in_detail_id", $rejectInDetailIds)->get();
                        foreach ($rejectInDetailPositions as $rejectInDetailPosition) {
                            $logUndoReject($rejectInDetailPosition->getTable(), $rejectInDetailPosition->id, $output, $rejectInDetailPosition->getRawOriginal());
                        }
                        $deleteRejectInDetailPosition = RejectInDetailPosition::whereIn("reject_in_detail_id", $rejectInDetailIds)->delete();

                        // Delete Detail
                        foreach ($rejectInDetail as $rejectInDetailItem) {
                            $logUndoReject($rejectInDetailItem->getTable(), $rejectInDetailItem->id, $output, $rejectInDetailItem->getRawOriginal());
                        }
                        RejectInDetail::where("reject_in_id", $output->id)->delete();

                        if ($deleteRejectInDetailPosition || $rejectInDetail->count() > 0) {
                            $message .= "Reject In ".$output->kode_numbering." -> DELETED <br>";
                        }
                    }

                    // Reject Out
                    $rejectOutDetail = RejectOutDetail::where("reject_in_id", $output->id)->get();
                    if ($rejectOutDetail && $rejectOutDetail->count() > 0) {
                        $rejectOutIds = $rejectOutDetail->pluck("reject_out_id")->toArray();
                        $rejectOutDetailIds = $rejectOutDetail->pluck("id")->toArray();

                        // Delete Detail
                        foreach ($rejectOutDetail as $rejectOutDetailItem) {
                            $logUndoReject($rejectOutDetailItem->getTable(), $rejectOutDetailItem->id, $output, $rejectOutDetailItem->getRawOriginal());
                        }
                        $deleteRejectOutDetail = RejectOutDetail::where("reject_in_id", $output->id)->delete();

                        if ($deleteRejectOutDetail) {
                            // Output Gudang Stok
                            $outputGudangStok = OutputGudangStok::whereIn("reject_out_id", $rejectOutDetailIds)->get();
                            foreach ($outputGudangStok as $ogs) {
                                $logUndoReject($ogs->getTable(), $ogs->id, $output, $ogs->getRawOriginal());

                                $ogs->delete();
                            }

                            // Delete Group
                            $rejectOut = RejectOut::whereIn("id", $rejectOutIds)->get();
                            foreach ($rejectOut as $ro) {
                                // Check Reject Out Detail before delete the group
                                if ($ro->rejectOutDetail()->count() < 1) {
                                    $logUndoReject($ro->getTable(), $ro->id, $output, $ro->getRawOriginal());

                                    $ro->delete();
                                }
                            }
                        }

                        $message .= "Reject Out ".$output->kode_numbering." -> DELETED <br>";
                    }

                    // Reject In (simpan baris mentah, bukan hasil select beralias di atas)
                    $rejectInRaw = DB::connection('mysql_sb')->table("output_reject_in")->where("id", $output->id)->first();
                    $logUndoReject("output_reject_in", $output->id, $output, $rejectInRaw ? (array) $rejectInRaw : $output->toArray());

                    $deleteRejectIn = RejectIn::where("id", $output->id)->delete();

                    array_push($result, $message);
                }

                DB::connection('mysql_sb')->commit();

                return $result;
            }
        }
    }

    /**
     * Restore hasil undoRejectSubmit berdasarkan log batch di activity_log_history.
     * Hanya bisa untuk undo yang dilakukan setelah log batch diterapkan (log lama tidak menyimpan baris mentah).
     */
    public function restoreUndoRejectSubmit(Request $request) {
        if (!$request->kode_numbering) {
            return ["Harap isi kode numbering. <br>"];
        }

        $department = $request->department ? $request->department : 'qc';
        $kodeList = array_values(array_unique(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $request->kode_numbering)))));

        $conn = DB::connection('mysql_sb');

        // Urutan insert mengikuti relasi (parent dulu)
        $insertOrder = [
            "output_reject_in",
            "output_reject_in_detail",
            "output_reject_in_detail_position",
            "output_reject_out",
            "output_reject_out_detail",
            "output_gudang_stok",
        ];

        $result = [];
        foreach ($kodeList as $kode) {
            // Log reject in terakhir yang di-undo untuk kode ini
            $rejectInLog = ActivityLogHistory::where("activity", "undoRejectSubmit")
                ->whereRaw('JSON_UNQUOTE(JSON_EXTRACT(properties, \'$.table\')) = ?', ["output_reject_in"])
                ->whereRaw('JSON_UNQUOTE(JSON_EXTRACT(properties, \'$.kode_numbering\')) = ?', [$kode])
                ->whereRaw('JSON_UNQUOTE(JSON_EXTRACT(properties, \'$.department\')) = ?', [$department])
                ->orderBy("id", "desc")
                ->first();

            if (!$rejectInLog || empty($rejectInLog->properties["batch"]) || empty($rejectInLog->properties["data"]["id"])) {
                array_push($result, "Reject In ".$kode." -> SKIPPED (log undo tidak ditemukan) <br>");
                continue;
            }

            $batch = $rejectInLog->properties["batch"];
            $rejectInData = $rejectInLog->properties["data"];
            $rejectInId = $rejectInData["id"];

            // Check Closing
            if (checkClosingDate($rejectInData["created_at"] ?? null)) {
                array_push($result, "Reject In ".$kode." -> SKIPPED (periode sudah ditutup) <br>");
                continue;
            }

            // Jangan restore jika reject in untuk kode ini sudah ada lagi
            $alreadyExists = $conn->table("output_reject_in")
                ->where(function ($q) use ($kode, $department, $rejectInId) {
                    $q->where(function ($q) use ($kode, $department) {
                        $q->where("kode_numbering", $kode)->where("output_type", $department);
                    })->orWhere("id", $rejectInId);
                })
                ->exists();

            if ($alreadyExists) {
                array_push($result, "Reject In ".$kode." -> SKIPPED (reject in sudah ada) <br>");
                continue;
            }

            $batchLogs = ActivityLogHistory::where("activity", "undoRejectSubmit")
                ->whereRaw('JSON_UNQUOTE(JSON_EXTRACT(properties, \'$.batch\')) = ?', [$batch])
                ->orderBy("id", "asc")
                ->get()
                ->filter(function ($log) use ($rejectInId) {
                    return ($log->properties["reject_in_id"] ?? null) == $rejectInId;
                });

            try {
                $message = $conn->transaction(function () use ($conn, $batchLogs, $insertOrder, $kode) {
                    $message = "";

                    // 1. Balikkan reject yang dibuat ulang saat undo (kasus reject in 'reworked')
                    foreach ($batchLogs->filter(fn ($log) => ($log->properties["action"] ?? null) == "created") as $log) {
                        $props = $log->properties;

                        $conn->table($props["table"])->where("id", $log->subject_id)->delete();

                        if (!empty($props["defect_table"]) && !empty($props["defect_id"])) {
                            if (!empty($props["defect_created"])) {
                                $conn->table($props["defect_table"])->where("id", $props["defect_id"])->delete();
                            } else if (array_key_exists("defect_prev_status", $props) && $props["defect_prev_status"] !== null) {
                                $conn->table($props["defect_table"])->where("id", $props["defect_id"])->update(["defect_status" => $props["defect_prev_status"]]);
                            }
                        }

                        if (!empty($props["undo_table"]) && !empty($props["data"]["id"]) && !$conn->table($props["undo_table"])->where("id", $props["data"]["id"])->exists()) {
                            $conn->table($props["undo_table"])->insert($props["data"]);
                        }

                        $message .= "Reject ".$kode." -> UNDO KEMBALI <br>";
                    }

                    // 2. Insert ulang baris yang dihapus dengan id aslinya
                    $restoredTables = [];
                    foreach ($insertOrder as $table) {
                        foreach ($batchLogs->filter(fn ($log) => ($log->properties["action"] ?? null) == "deleted" && ($log->properties["table"] ?? null) == $table) as $log) {
                            $data = $log->properties["data"] ?? [];

                            if (empty($data["id"]) || $conn->table($table)->where("id", $data["id"])->exists()) {
                                continue;
                            }

                            $conn->table($table)->insert($data);
                            $restoredTables[$table] = true;
                        }
                    }

                    if (isset($restoredTables["output_reject_in"])) {
                        $message .= "Reject In ".$kode." -> RESTORED <br>";
                    }
                    if (isset($restoredTables["output_reject_out_detail"])) {
                        $message .= "Reject Out ".$kode." -> RESTORED <br>";
                    }

                    return $message;
                });

                logHistory($rejectInId, [
                    "batch" => $batch,
                    "kode_numbering" => $kode,
                    "department" => $department,
                    "log_ids" => $batchLogs->pluck("id")->values()->toArray(),
                ], "restoreUndoRejectSubmit");

                array_push($result, $message);
            } catch (\Throwable $e) {
                Log::channel("undoReject")->error("Restore Undo Reject ".$kode." error: ".$e->getMessage());

                array_push($result, "Reject In ".$kode." -> GAGAL (".$e->getMessage().") <br>");
            }
        }

        return $result;
    }

    // Riwayat Undo semua tools sewing + restore per batch
    public function undoHistory()
    {
        return view("sewing.tools.undo-history", [
            "page" => "dashboard-sewing-eff",
            "tools" => array_keys(UndoHistoryService::TOOLS),
            "ready" => UndoHistoryService::hasBatchColumn(),
        ]);
    }

    public function getUndoHistory(Request $request, UndoHistoryService $undoHistoryService)
    {
        $request->validate([
            "tgl_awal" => "required|date_format:Y-m-d",
            "tgl_akhir" => "required|date_format:Y-m-d",
        ]);

        $result = UndoHistoryService::hasBatchColumn()
            ? $undoHistoryService->list($request->only(["tgl_awal", "tgl_akhir", "tool", "kode_numbering"]), $request->start, $request->length ?: 25)
            : ["total" => 0, "data" => []];

        return [
            "draw" => (int) $request->draw,
            "recordsTotal" => $result["total"],
            "recordsFiltered" => $result["total"],
            "data" => $result["data"],
        ];
    }

    public function restoreUndoHistorySubmit(Request $request, UndoHistoryService $undoHistoryService)
    {
        if (!$request->batch_id || !UndoHistoryService::hasBatchColumn()) {
            return ["status" => 400, "message" => "Riwayat undo tidak ditemukan."];
        }

        return $undoHistoryService->restore((string) $request->batch_id);
    }

    public function undoOutputList(Request $request)
    {
        return view("sewing.tools.undo-output-list", ["page" => "dashboard-sewing-eff"]);
    }

    public function getUndoOutputList(Request $request)
    {
        $tglAwal  = $request->tgl_awal  ?: date('Y-m-d');
        $tglAkhir = $request->tgl_akhir ?: date('Y-m-d');
        $kode     = $request->kode_numbering;
        $type     = $request->type ?: 'qc';

        if ($type === 'packing') {
            $data = UndoPacking::selectRaw("
                    output_undo_packing.id,
                    output_undo_packing.kode_numbering,
                    CASE
                        WHEN output_undo_packing.output_rft_id    IS NOT NULL THEN 'RFT'
                        WHEN output_undo_packing.output_defect_id IS NOT NULL THEN 'Defect'
                        WHEN output_undo_packing.output_reject_id IS NOT NULL THEN 'Reject'
                        WHEN output_undo_packing.output_rework_id IS NOT NULL THEN 'Rework'
                        ELSE '-'
                    END AS output_type,
                    act_costing.kpno AS ws,
                    act_costing.styleno AS style,
                    so_det.color,
                    so_det.size,
                    master_plan.sewing_line AS line,
                    master_plan.tgl_plan,
                    output_undo_packing.undo_by undo_by_id,
                    userpassword.username undo_by,
                    output_undo_packing.undo_by_nds undo_by_nds_id,
                    users.username undo_by_nds,
                    output_undo_packing.keterangan,
                    output_undo_packing.undo_at AS undo_at,
                    output_undo_packing.created_at AS output_created_at,
                    output_undo_packing.updated_at AS output_updated_at
                ")
                ->leftJoin('master_plan', 'master_plan.id', '=', 'output_undo_packing.master_plan_id')
                ->leftJoin('so_det', 'so_det.id', '=', 'output_undo_packing.so_det_id')
                ->leftJoin('so', 'so.id', '=', 'so_det.id_so')
                ->leftJoin('act_costing', 'act_costing.id', '=', 'so.id_cost')
                ->leftJoin('output_rfts_packing as orft', 'orft.id', '=', 'output_undo_packing.output_rft_id')
                ->leftJoin('output_defects_packing as odef', 'odef.id', '=', 'output_undo_packing.output_defect_id')
                ->leftJoin('output_rejects_packing as orej', 'orej.id', '=', 'output_undo_packing.output_reject_id')
                ->leftJoin('output_reworks_packing as orw', 'orw.id', '=', 'output_undo_packing.output_rework_id')
                ->leftJoin('userpassword', 'userpassword.line_id', '=', 'output_undo_packing.undo_by')
                ->leftJoin('laravel_nds.users', 'users.id', '=', 'output_undo_packing.undo_by_nds')
                ->whereRaw("DATE(COALESCE(output_undo_packing.updated_at, output_undo_packing.created_at)) BETWEEN ? AND ?", [$tglAwal, $tglAkhir])
                ->when($kode, fn($q) => $q->where('output_undo_packing.kode_numbering', 'like', '%'.$kode.'%'))
                ->orderByRaw("COALESCE(output_undo_packing.updated_at, output_undo_packing.created_at) DESC")
                ->get();
        } else {
            $data = Undo::selectRaw("
                    output_undo.id,
                    output_undo.kode_numbering,
                    CASE
                        WHEN output_undo.output_rft_id    IS NOT NULL THEN 'RFT'
                        WHEN output_undo.output_defect_id IS NOT NULL THEN 'Defect'
                        WHEN output_undo.output_reject_id IS NOT NULL THEN 'Reject'
                        WHEN output_undo.output_rework_id IS NOT NULL THEN 'Rework'
                        ELSE '-'
                    END AS output_type,
                    act_costing.kpno          AS ws,
                    act_costing.styleno       AS style,
                    so_det.color,
                    so_det.size,
                    master_plan.sewing_line   AS line,
                    master_plan.tgl_plan,
                    output_undo.undo_by undo_by_id,
                    userpassword.username undo_by,
                    output_undo.undo_by_nds undo_by_nds_id,
                    users.username undo_by_nds,
                    output_undo.keterangan,
                    output_undo.undo_at,
                    output_undo.created_at AS output_created_at,
                    output_undo.updated_at AS output_updated_at
                ")
                ->leftJoin('master_plan', 'master_plan.id', '=', 'output_undo.master_plan_id')
                ->leftJoin('so_det', 'so_det.id', '=', 'output_undo.so_det_id')
                ->leftJoin('so', 'so.id', '=', 'so_det.id_so')
                ->leftJoin('act_costing', 'act_costing.id', '=', 'so.id_cost')
                ->leftJoin('output_rfts as orft', 'orft.id', '=', 'output_undo.output_rft_id')
                ->leftJoin('output_defects as odef', 'odef.id', '=', 'output_undo.output_defect_id')
                ->leftJoin('output_rejects as orej', 'orej.id', '=', 'output_undo.output_reject_id')
                ->leftJoin('output_reworks as orw', 'orw.id', '=', 'output_undo.output_rework_id')
                ->leftJoin('userpassword', 'userpassword.line_id', '=', 'output_undo.undo_by')
                ->leftJoin('laravel_nds.users', 'users.id', '=', 'output_undo.undo_by_nds')
                ->whereRaw("DATE(COALESCE(output_undo.undo_at, output_undo.updated_at, output_undo.created_at)) BETWEEN ? AND ?", [$tglAwal, $tglAkhir])
                ->when($kode, fn($q) => $q->where('output_undo.kode_numbering', 'like', '%'.$kode.'%'))
                ->orderByRaw("COALESCE(output_undo.undo_at, output_undo.updated_at, output_undo.created_at) DESC")
                ->get();
        }

        return DataTables::of($data)->toJson();
    }

    public function exportUndoOutputList(Request $request)
    {
        $tglAwal  = $request->tgl_awal  ?: date('Y-m-d');
        $tglAkhir = $request->tgl_akhir ?: date('Y-m-d');
        $kode     = $request->kode_numbering;
        $type     = $request->type ?: 'qc';

        if ($type === 'packing') {
            $data = UndoPacking::selectRaw("
                    output_undo_packing.kode_numbering,
                    CASE
                        WHEN output_undo_packing.output_rft_id    IS NOT NULL THEN 'RFT'
                        WHEN output_undo_packing.output_defect_id IS NOT NULL THEN 'Defect'
                        WHEN output_undo_packing.output_reject_id IS NOT NULL THEN 'Reject'
                        WHEN output_undo_packing.output_rework_id IS NOT NULL THEN 'Rework'
                        ELSE '-'
                    END AS output_type,
                    act_costing.kpno        AS ws,
                    act_costing.styleno     AS style,
                    so_det.color,
                    so_det.size,
                    master_plan.sewing_line AS line,
                    master_plan.tgl_plan,
                    output_undo_packing.undo_by,
                    output_undo_packing.undo_by_nds,
                    output_undo_packing.keterangan,
                    output_undo_packing.undo_at,
                    COALESCE(orft.created_at, odef.created_at, orej.created_at, orw.created_at) AS output_created_at,
                    COALESCE(orft.updated_at, odef.updated_at, orej.updated_at, orw.updated_at) AS output_updated_at
                ")
                ->leftJoin('master_plan', 'master_plan.id', '=', 'output_undo_packing.master_plan_id')
                ->leftJoin('so_det', 'so_det.id', '=', 'output_undo_packing.so_det_id')
                ->leftJoin('so', 'so.id', '=', 'so_det.id_so')
                ->leftJoin('act_costing', 'act_costing.id', '=', 'so.id_cost')
                ->leftJoin('output_rfts_packing as orft', 'orft.id', '=', 'output_undo_packing.output_rft_id')
                ->leftJoin('output_defects_packing as odef', 'odef.id', '=', 'output_undo_packing.output_defect_id')
                ->leftJoin('output_rejects_packing as orej', 'orej.id', '=', 'output_undo_packing.output_reject_id')
                ->leftJoin('output_reworks_packing as orw', 'orw.id', '=', 'output_undo_packing.output_rework_id')
                ->whereRaw("DATE(COALESCE(output_undo_packing.updated_at, output_undo_packing.created_at)) BETWEEN ? AND ?", [$tglAwal, $tglAkhir])
                ->when($kode, fn($q) => $q->where('output_undo_packing.kode_numbering', 'like', '%'.$kode.'%'))
                ->orderByRaw("COALESCE(output_undo_packing.updated_at, output_undo_packing.created_at) DESC")
                ->get();
        } else {
            $data = Undo::selectRaw("
                    output_undo.kode_numbering,
                    CASE
                        WHEN output_undo.output_rft_id    IS NOT NULL THEN 'RFT'
                        WHEN output_undo.output_defect_id IS NOT NULL THEN 'Defect'
                        WHEN output_undo.output_reject_id IS NOT NULL THEN 'Reject'
                        WHEN output_undo.output_rework_id IS NOT NULL THEN 'Rework'
                        ELSE '-'
                    END AS output_type,
                    act_costing.kpno        AS ws,
                    act_costing.styleno     AS style,
                    so_det.color,
                    so_det.size,
                    master_plan.sewing_line AS line,
                    master_plan.tgl_plan,
                    output_undo.undo_by,
                    output_undo.undo_by_nds,
                    output_undo.keterangan,
                    output_undo.undo_at,
                    COALESCE(orft.created_at, odef.created_at, orej.created_at, orw.created_at) AS output_created_at,
                    COALESCE(orft.updated_at, odef.updated_at, orej.updated_at, orw.updated_at) AS output_updated_at
                ")
                ->leftJoin('master_plan', 'master_plan.id', '=', 'output_undo.master_plan_id')
                ->leftJoin('so_det', 'so_det.id', '=', 'output_undo.so_det_id')
                ->leftJoin('so', 'so.id', '=', 'so_det.id_so')
                ->leftJoin('act_costing', 'act_costing.id', '=', 'so.id_cost')
                ->leftJoin('output_rfts as orft', 'orft.id', '=', 'output_undo.output_rft_id')
                ->leftJoin('output_defects as odef', 'odef.id', '=', 'output_undo.output_defect_id')
                ->leftJoin('output_rejects as orej', 'orej.id', '=', 'output_undo.output_reject_id')
                ->leftJoin('output_reworks as orw', 'orw.id', '=', 'output_undo.output_rework_id')
                ->whereRaw("DATE(COALESCE(output_undo.undo_at, output_undo.updated_at, output_undo.created_at)) BETWEEN ? AND ?", [$tglAwal, $tglAkhir])
                ->when($kode, fn($q) => $q->where('output_undo.kode_numbering', 'like', '%'.$kode.'%'))
                ->orderByRaw("COALESCE(output_undo.undo_at, output_undo.updated_at, output_undo.created_at) DESC")
                ->get();
        }

        $filename = 'List_Output_Undo_' . strtoupper($type) . '_' . $tglAwal . '_' . $tglAkhir . '.xlsx';

        $excel = FastExcel::create('data');
        $sheet = $excel->getSheet();
        $sheet->writeRow([
            'Tanggal Undo', 'Kode Numbering', 'Type', 'WS', 'Style',
            'Color', 'Size', 'Line', 'Tgl Plan', 'Undo By (SB)',
            'Undo By (NDS)', 'Keterangan', 'Output Created At', 'Output Updated At',
        ], ['font-style' => 'bold']);

        collect($data)->chunk(1000)->each(function ($rows) use ($sheet) {
            $sheet->writeAreas();
            foreach ($rows as $row) {
                $sheet->writeRow([
                    $row->undo_at           ?? '',
                    $row->kode_numbering    ?? '',
                    $row->output_type       ?? '',
                    $row->ws                ?? '',
                    $row->style             ?? '',
                    $row->color             ?? '',
                    $row->size              ?? '',
                    $row->line              ?? '',
                    $row->tgl_plan          ?? '',
                    $row->undo_by           ?? '',
                    $row->undo_by_nds       ?? '',
                    $row->keterangan        ?? '',
                    $row->output_created_at ?? '',
                    $row->output_updated_at ?? '',
                ], null, ['D' => ['format' => '@'], 'F' => ['format' => '@'], 'G' => ['format' => '@']]);
            }
        });

        return $excel->download($filename);
    }

    public function restoreUndoOutputListSubmit(Request $request)
    {
        $ids = addQuotesAround($request->id);
        $department = $request->department;

        if($department == 'packing_po'){
            $departmentClosing = '_packing_po';
        }else if($department == 'packing'){
            $departmentClosing = '_packing';
        }else{
            $departmentClosing = '';
        }

        $tableOutput = "output_undo" . $departmentClosing;

        // Check Closing
        $dataCheckClosing = DB::connection('mysql_sb')
            ->table($tableOutput)
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m-%d') as tanggal")
            ->whereRaw("id in (" . $ids . ")")
            ->get();

        foreach ($dataCheckClosing as $data) {
            if (checkClosingDate($data->tanggal)) {
                return [
                    "status" => 400,
                    "message" => "Data tidak dapat direstore karena periode sudah ditutup.",
                    "additional" => "Closing"
                ];
            }
        }

        if ($ids) {
            if ($department == "packing_po") {
                $restoreData = UndoPackingPo::selectRaw("*, output_undo_packing_po.id as undo_id, master_plan.cancel as plan_cancel, ".$this->restorePlanMismatchSelect("output_undo_packing_po"))->leftJoin("master_plan", "master_plan.id", "=", "output_undo_packing_po.master_plan_id")->whereRaw("output_undo_packing_po.id in (".$ids.")")->get();
            } else if ($department == "packing") {
                $restoreData = UndoPacking::selectRaw("*, output_undo_packing.id as undo_id, master_plan.cancel as plan_cancel, ".$this->restorePlanMismatchSelect("output_undo_packing"))->leftJoin("master_plan", "master_plan.id", "=", "output_undo_packing.master_plan_id")->whereRaw("output_undo_packing.id in (".$ids.")")->get();
            } else {
                $restoreData = Undo::selectRaw("*, output_undo.id as undo_id, master_plan.cancel as plan_cancel, ".$this->restorePlanMismatchSelect("output_undo"))->leftJoin("master_plan", "master_plan.id", "=", "output_undo.master_plan_id")->whereRaw("output_undo.id in (".$ids.")")->get();
            }

            // Master Plan Cancel
            if ($restoreData->contains(fn ($restore) => $restore->plan_cancel == 'Y')) {
                return [
                    "status" => 400,
                    "message" => "Data tidak dapat direstore karena master plan sudah di-cancel."
                ];
            }

            // Master Plan tidak sesuai WS / warna output
            if ($mismatchMessage = $this->restorePlanMismatchMessage($restoreData)) {
                return [
                    "status" => 400,
                    "message" => $mismatchMessage
                ];
            }

            $rft = [];
            $rftNds = [];
            $defect = [];
            $rework = [];
            $reject = [];
            $gudangStok = [];
            $deleteUndoIds = [];

            foreach ($restoreData as $restore) {
                if ($department == "packing_po") {
                    $restore = $this->normalizePackingPoUndo($restore);

                    // Tidak ada data packing po yang bisa dikembalikan, undo jangan dihapus
                    if (!$restore->output_rft_id && !$restore->output_reject_id) {
                        continue;
                    }
                }

                // RFT
                if ($restore->output_rft_id && $restore->keterangan == "rft") {
                    if ($department == "packing_po") {
                        array_push($rft, [
                            "id" => $restore->output_rft_id,
                            "master_plan_id" => $restore->master_plan_id,
                            "so_det_id" => $restore->so_det_id,
                            "po_id" => $restore->po_id,
                            'status' => 'NORMAL',
                            "kode_numbering" => $restore->kode_numbering,
                            "no_cut_size" => $restore->kode_numbering,
                            "alokasi" => $restore->alokasi,
                            "created_by" => $restore->created_by,
                            "created_by_username" => $restore->created_by_username,
                            "created_by_line" => $restore->created_by_line,
                            "created_at" => $restore->created_at,
                            "updated_at" => $restore->updated_at,
                        ]);

                        if ($restore->alokasi == "gudang stok") {
                            array_push($gudangStok, [
                                "kode_numbering" => $restore->kode_numbering,
                                "so_det_id" => $restore->so_det_id,
                                "packing_po_id" => $restore->output_rft_id,
                                "created_by" => $restore->created_by,
                                "created_by_username" => $restore->created_by_username,
                                "created_by_line" => $restore->created_by_line,
                                "created_at" => $restore->created_at,
                                "updated_at" => $restore->updated_at,
                            ]);
                        }
                    } else {
                        array_push($rft, [
                            "master_plan_id" => $restore->master_plan_id,
                            "so_det_id" => $restore->so_det_id,
                            'status' => 'NORMAL',
                            "kode_numbering" => $restore->kode_numbering,
                            "no_cut_size" => $restore->kode_numbering,
                            "created_by" => $restore->created_by,
                            "created_at" => $restore->created_at,
                            "updated_at" => $restore->updated_at,
                        ]);

                        if ($department == "packing") {
                            array_push($rftNds, [
                                "master_plan_id" => $restore->master_plan_id,
                                "so_det_id" => $restore->so_det_id,
                                'status' => 'NORMAL',
                                "sewing_line" => Auth::user()->username,
                                "created_by" => Auth::user()->username,
                                "created_at" => $restore->created_at,
                                "updated_at" => $restore->updated_at,
                            ]);
                        }
                    }
                }

                // DEFECT (rework & reject mengurus defect-nya sendiri di bawah)
                if ($restore->output_defect_id && !$restore->output_rework_id && !$restore->output_reject_id) {
                    array_push($defect, [
                        "master_plan_id" => $restore->master_plan_id,
                        "so_det_id" => $restore->so_det_id,
                        'status' => 'NORMAL',
                        'defect_status' => 'defect',
                        "kode_numbering" => $restore->kode_numbering,
                        "no_cut_size" => $restore->kode_numbering,
                        "defect_type_id" => $restore->defect_type_id,
                        "defect_area_id" => $restore->defect_area_id,
                        "defect_area_x" => $restore->defect_area_x,
                        "defect_area_y" => $restore->defect_area_y,
                        "created_by" => $restore->created_by,
                        "created_at" => $restore->created_at,
                        "updated_at" => $restore->updated_at,
                    ]);
                }

                // REWORK
                if ($restore->output_rework_id) {

                    // With Defect
                    $currentDefect = null;
                    if ($restore->output_defect_id) {
                        // Update Defect
                        $currentDefect = ($department == "packing" ? DefectPacking::where("id", $restore->output_defect_id)->first() : Defect::where("id", $restore->output_defect_id)->first());
                        if ($currentDefect) {
                            $currentDefect->timestamps = false;
                            $currentDefect->defect_status = 'reworked';
                            $currentDefect->save();
                        }
                    }

                    // No Defect
                    if (!$currentDefect) {
                        // Create Defect
                        if ($department == "packing") {
                            $createDefect = DefectPacking::forceCreate([
                                "master_plan_id" => $restore->master_plan_id,
                                "so_det_id" => $restore->so_det_id,
                                "kode_numbering" => $restore->kode_numbering,
                                "no_cut_size" => $restore->kode_numbering,
                                "defect_type_id" => $restore->defect_type_id,
                                "defect_area_id" => $restore->defect_area_id,
                                "defect_area_x" => $restore->defect_area_x,
                                "defect_area_y" => $restore->defect_area_y,
                                'status' => 'NORMAL',
                                'defect_status' => 'reworked',
                                "created_by" => $restore->created_by,
                                "created_at" => $restore->created_at,
                                "updated_at" => $restore->updated_at,
                            ]);
                        } else {
                            $createDefect = Defect::forceCreate([
                                "master_plan_id" => $restore->master_plan_id,
                                "so_det_id" => $restore->so_det_id,
                                "kode_numbering" => $restore->kode_numbering,
                                "no_cut_size" => $restore->kode_numbering,
                                "defect_type_id" => $restore->defect_type_id,
                                "defect_area_id" => $restore->defect_area_id,
                                "defect_area_x" => $restore->defect_area_x,
                                "defect_area_y" => $restore->defect_area_y,
                                'status' => 'NORMAL',
                                'defect_status' => 'reworked',
                                "created_by" => $restore->created_by,
                                "created_at" => $restore->created_at,
                                "updated_at" => $restore->updated_at,
                            ]);
                        }

                        $currentDefect = $createDefect;
                    }

                    // Create Rework
                    if ($department == "packing") {
                        $createRework = ReworkPacking::forceCreate([
                            "defect_id" => $currentDefect ? $currentDefect->id : '',
                            "status" => "NORMAL",
                            "created_at" => $restore->created_at,
                            "updated_at" => $restore->updated_at,
                        ]);
                    } else {
                        $createRework = Rework::forceCreate([
                            "defect_id" => $currentDefect ? $currentDefect->id : '',
                            "status" => "NORMAL",
                            "created_by" => $restore->created_by,
                            "created_at" => $restore->created_at,
                            "updated_at" => $restore->updated_at,
                        ]);
                    }

                    if ($createRework) {
                        // Create RFT
                        if ($department == "packing") {
                            $createRft = RftPacking::forceCreate([
                                "master_plan_id" => $restore->master_plan_id,
                                "so_det_id" => $restore->so_det_id,
                                'status' => 'REWORK',
                                'rework_id' => $createRework ? $createRework->id : '',
                                "kode_numbering" => $restore->kode_numbering,
                                "no_cut_size" => $restore->kode_numbering,
                                "created_by" => $restore->created_by,
                                "created_at" => $restore->created_at,
                                "updated_at" => $restore->updated_at,
                            ]);
                        } else {
                            $createRft = Rft::forceCreate([
                                "master_plan_id" => $restore->master_plan_id,
                                "so_det_id" => $restore->so_det_id,
                                'status' => 'REWORK',
                                'rework_id' => $createRework ? $createRework->id : '',
                                "kode_numbering" => $restore->kode_numbering,
                                "no_cut_size" => $restore->kode_numbering,
                                "created_by" => $restore->created_by,
                                "created_at" => $restore->created_at,
                                "updated_at" => $restore->updated_at,
                            ]);
                        }
                    }

                    // Log
                    array_push($rework, [
                        "master_plan_id" => $restore->master_plan_id,
                        "so_det_id" => $restore->so_det_id,
                        'defect_id' => $currentDefect ? $currentDefect->id : '',
                        'rework_id' => $createRework ? $createRework->id : '',
                        'rft_id' => $createRft ? $createRft->id : '',
                        "kode_numbering" => $restore->kode_numbering,
                        "no_cut_size" => $restore->kode_numbering,
                        "created_by" => $restore->created_by,
                        "created_at" => $restore->created_at,
                        "updated_at" => $restore->updated_at,
                    ]);
                }

                // REJECT
                if ($restore->output_reject_id) {

                    // Packing PO : reject dikembalikan ke output_rfts_packing_po (type reject), bukan ke output_rejects (endline)
                    if ($department == "packing_po") {
                        array_push($reject, $this->packingPoRejectRestoreRow($restore));
                        array_push($deleteUndoIds, $restore->undo_id);

                        continue;
                    }

                    // With REJECT
                    $currentDefect = null;
                    if ($restore->output_defect_id) {
                        // Update REJECT
                        $currentDefect = ($department == "packing" ? DefectPacking::where("id", $restore->output_defect_id)->first() : Defect::where("id", $restore->output_defect_id)->first());

                        // No REJECT
                        if (!$currentDefect) {
                            // Create REJECT
                            if ($department == "packing") {
                                $createDefect = DefectPacking::forceCreate([
                                    "master_plan_id" => $restore->master_plan_id,
                                    "so_det_id" => $restore->so_det_id,
                                    "kode_numbering" => $restore->kode_numbering,
                                    "no_cut_size" => $restore->kode_numbering,
                                    "defect_type_id" => $restore->defect_type_id,
                                    "defect_area_id" => $restore->defect_area_id,
                                    "defect_area_x" => $restore->defect_area_x,
                                    "defect_area_y" => $restore->defect_area_y,
                                    'status' => 'NORMAL',
                                    'defect_status' => 'rejected',
                                    "created_by" => $restore->created_by,
                                    "created_at" => $restore->created_at,
                                    "updated_at" => $restore->updated_at,
                                ]);
                            } else {
                                $createDefect = Defect::forceCreate([
                                    "master_plan_id" => $restore->master_plan_id,
                                    "so_det_id" => $restore->so_det_id,
                                    "kode_numbering" => $restore->kode_numbering,
                                    "no_cut_size" => $restore->kode_numbering,
                                    "defect_type_id" => $restore->defect_type_id,
                                    "defect_area_id" => $restore->defect_area_id,
                                    "defect_area_x" => $restore->defect_area_x,
                                    "defect_area_y" => $restore->defect_area_y,
                                    'status' => 'NORMAL',
                                    'defect_status' => 'rejected',
                                    "created_by" => $restore->created_by,
                                    "created_at" => $restore->created_at,
                                    "updated_at" => $restore->updated_at,
                                ]);
                            }

                            $currentDefect = $createDefect;
                        } else {
                            $currentDefect->timestamps = false;
                            $currentDefect->defect_status = 'rejected';
                            $currentDefect->save();
                        }
                    }

                    // Create REJECT
                    array_push($reject, [
                        "master_plan_id" => $restore->master_plan_id,
                        "so_det_id" => $restore->so_det_id,
                        'defect_id' => $currentDefect ? $currentDefect->id : null,
                        "kode_numbering" => $restore->kode_numbering,
                        "no_cut_size" => $restore->kode_numbering,
                        'status' => "NORMAL",
                        'reject_status' => $currentDefect ? 'defect' : 'mati',
                        "reject_type_id" => $restore->defect_type_id,
                        "reject_area_id" => $restore->defect_area_id,
                        "reject_area_x" => $restore->defect_area_x,
                        "reject_area_y" => $restore->defect_area_y,
                        "created_by" => $restore->created_by,
                        "created_at" => $restore->created_at,
                        "updated_at" => $restore->updated_at,
                    ]);
                }

                array_push($deleteUndoIds, $restore->undo_id);
            }

            if (count($rft) > 0) {
                if ($department == "packing_po") {
                    RftPackingPo::insert($rft);

                    if (count($gudangStok) > 0) {
                        OutputGudangStok::insert($gudangStok);
                    }
                } else if ($department == "packing") {
                    RftPacking::insert($rft);

                    if (count($rftNds) > 0) {
                        OutputPackingNds::insert($rftNds);
                    }
                } else {
                    Rft::insert($rft);
                }
            }

            if (count($defect) > 0) {
                if ($department == "packing") {
                    DefectPacking::insert($defect);
                } else {
                    Defect::insert($defect);
                }
            }

            if (count($reject) > 0) {
                if ($department == "packing_po") {
                    RftPackingPo::insert($reject);
                } else if ($department == "packing") {
                    RejectPacking::insert($reject);
                } else {
                    Reject::insert($reject);
                }
            }

            // if (count($rework) > 0) {
            //     Rework::insert($rework);
            // }

            // Log restore
            $this->logRestoreHistory($restoreData, $deleteUndoIds, $department);

            if (count($deleteUndoIds) > 0) {
                if ($department == "packing_po") {
                    UndoPackingPo::whereIn("id", $deleteUndoIds)->delete();
                } else if ($department == "packing") {
                    UndoPacking::whereIn("id", $deleteUndoIds)->delete();
                } else {
                    Undo::whereIn("id", $deleteUndoIds)->delete();
                }
            }

            return array("rft" => $rft, "defect" => $defect, "reject" => $reject, "rework" => $rework);
        }
    }

    public function undoPackingPoList(Request $request)
    {
        return view("sewing.tools.undo-packing-po-list", ["page" => "dashboard-sewing-eff"]);
    }

    public function getUndoPackingPoList(Request $request)
    {
        $tglAwal  = $request->tgl_awal  ?: date('Y-m-d');
        $tglAkhir = $request->tgl_akhir ?: date('Y-m-d');
        $kode     = $request->kode_numbering;

        $data = UndoPackingPo::selectRaw("
                output_undo_packing_po.id,
                output_undo_packing_po.kode_numbering,
                ppic_master_so.po,
                CASE
                    WHEN output_undo_packing_po.output_rft_id    IS NOT NULL THEN 'RFT'
                    WHEN output_undo_packing_po.output_defect_id IS NOT NULL THEN 'Defect'
                    WHEN output_undo_packing_po.output_reject_id IS NOT NULL THEN 'Reject'
                    WHEN output_undo_packing_po.output_rework_id IS NOT NULL THEN 'Rework'
                    ELSE '-'
                END AS output_type,
                act_costing.kpno            AS ws,
                act_costing.styleno         AS style,
                so_det.color,
                so_det.size,
                master_plan.sewing_line     AS line,
                master_plan.tgl_plan,
                output_undo_packing_po.alokasi,
                output_undo_packing_po.keterangan,
                output_undo_packing_po.created_by,
                output_undo_packing_po.created_by_username,
                output_undo_packing_po.created_by_line,
                output_undo_packing_po.created_at,
                output_undo_packing_po.updated_at,
                COALESCE(orft.created_at, orej.created_at) AS output_created_at,
                COALESCE(orft.updated_at, orej.updated_at) AS output_updated_at
            ")
            ->leftJoin('laravel_nds.ppic_master_so', 'ppic_master_so.id', '=', 'output_undo_packing_po.po_id')
            ->leftJoin('master_plan', 'master_plan.id', '=', 'output_undo_packing_po.master_plan_id')
            ->leftJoin('so_det', 'so_det.id', '=', 'output_undo_packing_po.so_det_id')
            ->leftJoin('so', 'so.id', '=', 'so_det.id_so')
            ->leftJoin('act_costing', 'act_costing.id', '=', 'so.id_cost')
            ->leftJoin('output_rfts_packing_po as orft', 'orft.id', '=', 'output_undo_packing_po.output_rft_id')
            ->leftJoin('output_rejects_packing_po as orej', 'orej.id', '=', 'output_undo_packing_po.output_reject_id')
            ->whereRaw("DATE(COALESCE(output_undo_packing_po.updated_at, output_undo_packing_po.created_at)) BETWEEN ? AND ?", [$tglAwal, $tglAkhir])
            ->when($kode, fn($q) => $q->where('output_undo_packing_po.kode_numbering', 'like', '%'.$kode.'%'))
            ->orderByRaw("COALESCE(output_undo_packing_po.updated_at, output_undo_packing_po.created_at) DESC")
            ->get();

        return DataTables::of($data)->toJson();
    }

    public function exportUndoPackingPoList(Request $request)
    {
        $tglAwal  = $request->tgl_awal  ?: date('Y-m-d');
        $tglAkhir = $request->tgl_akhir ?: date('Y-m-d');
        $kode     = $request->kode_numbering;

        $data = UndoPackingPo::selectRaw("
                output_undo_packing_po.kode_numbering,
                COALESCE(ppic_master_so.po, output_undo_packing_po.alokasi) po,
                CASE
                    WHEN output_undo_packing_po.output_rft_id    IS NOT NULL THEN 'RFT'
                    WHEN output_undo_packing_po.output_defect_id IS NOT NULL THEN 'Defect'
                    WHEN output_undo_packing_po.output_reject_id IS NOT NULL THEN 'Reject'
                    WHEN output_undo_packing_po.output_rework_id IS NOT NULL THEN 'Rework'
                    ELSE '-'
                END AS output_type,
                act_costing.kpno            AS ws,
                act_costing.styleno         AS style,
                so_det.color,
                so_det.size,
                master_plan.sewing_line     AS line,
                master_plan.tgl_plan,
                output_undo_packing_po.alokasi,
                output_undo_packing_po.keterangan,
                output_undo_packing_po.created_by_username,
                output_undo_packing_po.created_by_line,
                output_undo_packing_po.created_at,
                output_undo_packing_po.updated_at,
                COALESCE(orft.created_at, odef.created_at, orej.created_at, orw.created_at) AS output_created_at,
                COALESCE(orft.updated_at, odef.updated_at, orej.updated_at, orw.updated_at) AS output_updated_at
            ")
            ->leftJoin('laravel_nds.ppic_master_so', 'ppic_master_so.id', '=', 'output_undo_packing_po.po_id')
            ->leftJoin('master_plan', 'master_plan.id', '=', 'output_undo_packing_po.master_plan_id')
            ->leftJoin('so_det', 'so_det.id', '=', 'output_undo_packing_po.so_det_id')
            ->leftJoin('so', 'so.id', '=', 'so_det.id_so')
            ->leftJoin('act_costing', 'act_costing.id', '=', 'so.id_cost')
            ->leftJoin('output_rfts_packing_po as orft', 'orft.id', '=', 'output_undo_packing_po.output_rft_id')
            ->leftJoin('output_defects_packing_po as odef', 'odef.id', '=', 'output_undo_packing_po.output_defect_id')
            ->leftJoin('output_rejects_packing_po as orej', 'orej.id', '=', 'output_undo_packing_po.output_reject_id')
            ->leftJoin('output_reworks_packing_po as orw', 'orw.id', '=', 'output_undo_packing_po.output_rework_id')
            ->whereRaw("DATE(COALESCE(output_undo_packing_po.updated_at, output_undo_packing_po.created_at)) BETWEEN ? AND ?", [$tglAwal, $tglAkhir])
            ->when($kode, fn($q) => $q->where('output_undo_packing_po.kode_numbering', 'like', '%'.$kode.'%'))
            ->orderByRaw("COALESCE(output_undo_packing_po.updated_at, output_undo_packing_po.created_at) DESC")
            ->get();

        $filename = 'List_Undo_Packing_PO_' . $tglAwal . '_' . $tglAkhir . '.xlsx';

        $excel = FastExcel::create('data');
        $sheet = $excel->getSheet();
        $sheet->writeRow([
            'Tanggal', 'Kode Numbering', 'Type', 'WS', 'Style', 'Color', 'Size',
            'Line', 'Tgl Plan', 'Alokasi', 'Keterangan',
            'By Username', 'By Line', 'Created At', 'Updated At',
            'Output Created At', 'Output Updated At',
        ], ['font-style' => 'bold']);

        collect($data)->chunk(1000)->each(function ($rows) use ($sheet) {
            $sheet->writeAreas();
            foreach ($rows as $row) {
                $sheet->writeRow([
                    $row->updated_at            ?? $row->created_at ?? '',
                    $row->kode_numbering        ?? '',
                    $row->output_type           ?? '',
                    $row->po                    ?? '',
                    $row->ws                    ?? '',
                    $row->style                 ?? '',
                    $row->color                 ?? '',
                    $row->size                  ?? '',
                    $row->line                  ?? '',
                    $row->tgl_plan              ?? '',
                    $row->alokasi               ?? '',
                    $row->keterangan            ?? '',
                    $row->created_by_username   ?? '',
                    $row->created_by_line       ?? '',
                    $row->created_at            ?? '',
                    $row->updated_at            ?? '',
                    $row->output_created_at     ?? '',
                    $row->output_updated_at     ?? '',
                ], null, ['D' => ['format' => '@'], 'F' => ['format' => '@'], 'G' => ['format' => '@']]);
            }
        });

        return $excel->download($filename);
    }

    // Flag 1 jika master plan pada data undo tidak sesuai WS / warna so_det-nya
    // (mis. warna plan diedit setelah output di-undo). Dipakai bersama join master_plan pada query restore.
    // Catat data undo yang berhasil di-restore ke activity log history (sebelum data undo dihapus)
    private function logRestoreHistory($restoreData, array $restoredUndoIds, $department = null): void
    {
        if (count($restoredUndoIds) < 1) {
            return;
        }

        foreach ($restoreData as $restore) {
            if (!in_array($restore->undo_id, $restoredUndoIds)) {
                continue;
            }

            logHistory($restore->undo_id, array_merge($restore->toArray(), [
                "restore_department" => $department ? $department : "sewing",
            ]));
        }
    }

    private function restorePlanMismatchSelect(string $undoTable): string
    {
        return "(
            master_plan.id IS NOT NULL
            AND {$undoTable}.so_det_id IS NOT NULL
            AND NOT EXISTS (
                SELECT 1
                FROM so_det so_det_chk
                JOIN so so_chk ON so_chk.id = so_det_chk.id_so
                WHERE so_det_chk.id = {$undoTable}.so_det_id
                    AND so_chk.id_cost = master_plan.id_ws
                    AND TRIM(so_det_chk.color) = TRIM(master_plan.color)
            )
        ) as plan_mismatch";
    }

    // Pesan error restore jika ada data undo dengan master plan yang tidak sesuai
    private function restorePlanMismatchMessage($restoreData): ?string
    {
        $mismatch = $restoreData->filter(fn ($restore) => $restore->plan_mismatch == 1);

        if ($mismatch->isEmpty()) {
            return null;
        }

        $labels = $mismatch->map(fn ($restore) => $restore->kode_numbering ?? ("ID ".$restore->undo_id))->unique()->implode(", ");

        return "Data tidak dapat direstore karena WS/warna master plan tidak sesuai dengan output (master plan kemungkinan sudah diubah). <br> Data : ".$labels;
    }

    // Undo lama dari modify packing po : keterangan berisi status & id packing po selalu di output_rft_id
    private function normalizePackingPoUndo($restore)
    {
        if ($restore->output_rft_id && !in_array($restore->keterangan, ["rft", "reject"])) {
            if ($restore->reject_id || in_array($restore->keterangan, ["mati", "defect"])) {
                $restore->restore_status = $restore->keterangan;
                $restore->output_reject_id = $restore->output_rft_id;
                $restore->output_rft_id = null;
                $restore->keterangan = "reject";
            } else {
                $restore->keterangan = "rft";
            }
        }

        return $restore;
    }

    // Susun ulang baris reject output_rfts_packing_po dari data undo packing po
    private function packingPoRejectRestoreRow($restore)
    {
        // Department & status tidak tersimpan di undo, ambil dari reject asalnya (packing / qc)
        $sourceReject = null;
        $rejectDepartment = "qc_fns_pck_return";

        foreach (["packing" => RejectPacking::class, "qc" => Reject::class] as $sourceDepartment => $sourceModel) {
            $sourceQuery = $sourceModel::where("kode_numbering", $restore->kode_numbering);

            if ($restore->reject_id) {
                $sourceQuery->where("id", $restore->reject_id);
            }

            $sourceReject = $sourceQuery->orderBy("id", "desc")->first();

            if ($sourceReject) {
                $rejectDepartment = $sourceDepartment;

                break;
            }
        }

        return [
            "id" => $restore->output_reject_id,
            "master_plan_id" => $restore->master_plan_id,
            "so_det_id" => $restore->so_det_id,
            "po_id" => $restore->po_id,
            "kode_numbering" => $restore->kode_numbering,
            "no_cut_size" => $restore->kode_numbering,
            "status" => $restore->restore_status ? $restore->restore_status : ($sourceReject ? $sourceReject->reject_status : "mati"),
            "alokasi" => $restore->alokasi,
            "type" => "reject",
            "rft_id" => $restore->rft_id,
            "reject_id" => $restore->reject_id ? $restore->reject_id : ($sourceReject ? $sourceReject->id : null),
            "department" => $rejectDepartment,
            "created_by" => $restore->created_by,
            "created_by_username" => $restore->created_by_username,
            "created_by_line" => $restore->created_by_line,
            "created_at" => $restore->created_at,
            "updated_at" => $restore->updated_at,
        ];
    }

    // Undo QC Finishing Packing Return, mundur satu tahap per kode :
    // reject -> defect / waiting, rework -> defect, defect -> waiting (status 'rft'), waiting -> data return dihapus
    private function undoPackingReturn(Request $request)
    {
        $kodeNumberingList = collect($this->parseKodeNumbering($request->kode_numbering));

        if ($kodeNumberingList->isEmpty()) {
            return ["status" => 400, "message" => "Kode numbering tidak boleh kosong."];
        }

        $connection = DB::connection("mysql_sb");

        return $connection->transaction(function () use ($connection, $kodeNumberingList) {
            $returns = $connection->table("output_rfts_packing_po_return")->whereIn("kode_numbering", $kodeNumberingList)->lockForUpdate()->get();

            if ($returns->isEmpty()) {
                return ["status" => 400, "message" => "Data return packing tidak ditemukan."];
            }

            $defects = $connection->table("output_defect_packing_po_return")->whereIn("output_rfts_packing_po_return_id", $returns->pluck("id"))->get()->groupBy("output_rfts_packing_po_return_id");
            $rejects = $connection->table("output_reject_packing_po_return")->whereIn("output_rfts_packing_po_return_id", $returns->pluck("id"))->get()->groupBy("output_rfts_packing_po_return_id");

            // Tentukan tahap terakhir tiap return
            $steps = $returns->map(function ($return) use ($defects, $rejects) {
                $returnDefects = $defects->get($return->id, collect());
                $returnRejects = $rejects->get($return->id, collect());
                $reworks = $returnDefects->where("defect_status", "reworked")->values();

                if ($returnRejects->isNotEmpty()) {
                    $step = ["reject", $returnRejects];
                } else if ($reworks->isNotEmpty()) {
                    $step = ["rework", $reworks];
                } else if ($returnDefects->isNotEmpty()) {
                    $step = ["defect", $returnDefects];
                } else if ($return->status == "rft") {
                    $step = ["rft", collect([$return])];
                } else {
                    $step = [null, collect()];
                }

                return (object) ["return" => $return, "type" => $step[0], "rows" => $step[1], "has_defect" => $returnDefects->isNotEmpty()];
            });

            // Check Closing
            $dates = $steps->pluck("rows")->flatten(1)
                ->flatMap(fn ($row) => [$row->created_at, $row->reworked_at ?? null])
                ->filter()
                ->map(fn ($date) => substr($date, 0, 10))
                ->unique();

            foreach ($dates as $date) {
                if (checkClosingDate($date)) {
                    return ["status" => 400, "message" => "Data tidak dapat disimpan karena periode sudah ditutup.", "additional" => "Closing"];
                }
            }

            $undoAt = Carbon::now();
            $result = [];

            foreach ($steps as $step) {
                $return = $step->return;
                $ids = $step->rows->pluck("id");

                switch ($step->type) {
                    case "reject" :
                        // Sudah diproses di tahap berikutnya
                        if ($connection->table("output_reject_in")->where("output_type", "qc_fns_pck_return")->whereIn("reject_id", $ids)->exists()) {
                            $result[] = "REJECT '".$return->kode_numbering."' -> DILEWATI (sudah diterima QC Reject)";
                            break;
                        }

                        if ($connection->table("output_rfts_packing_po")->where("department", "qc_fns_pck_return")->whereIn("reject_id", $ids)->exists()) {
                            $result[] = "REJECT '".$return->kode_numbering."' -> DILEWATI (sudah masuk Packing)";
                            break;
                        }

                        $this->deletePackingReturnRows("output_reject_packing_po_return", "reject", $return, $step->rows, $undoAt);

                        $defectReturns = $connection->table("output_defect_packing_po_return")->whereIn("id", $step->rows->pluck("defect_return_id")->filter())->get();
                        $this->logUndoUpdate("undo_packing_return", "output_defect_packing_po_return", "qc_fns_pck_return", $defectReturns, ["defect_status" => "defect"]);
                        $connection->table("output_defect_packing_po_return")->whereIn("id", $defectReturns->pluck("id"))->update(["defect_status" => "defect"]);

                        $returnStatus = ["status" => $step->has_defect ? "defect" : "rft"];
                        $this->logUndoUpdate("undo_packing_return", "output_rfts_packing_po_return", "qc_fns_pck_return", [$return], $returnStatus);
                        $connection->table("output_rfts_packing_po_return")->where("id", $return->id)->update($returnStatus);

                        $result[] = "REJECT '".$return->kode_numbering."' -> ".($step->has_defect ? "DEFECT" : "WAITING");

                        break;
                    case "rework" :
                        $reworkReset = ["defect_status" => "defect", "reworked_by" => null, "reworked_at" => null];

                        $this->logUndoUpdate("undo_packing_return", "output_defect_packing_po_return", "qc_fns_pck_return", $step->rows, $reworkReset);
                        $connection->table("output_defect_packing_po_return")->whereIn("id", $ids)->update($reworkReset);

                        $result[] = "REWORK '".$return->kode_numbering."' -> DEFECT";

                        break;
                    case "defect" :
                        if ($connection->table("output_defect_in_out")->where("output_type", "qc_fns_pck_return")->whereIn("defect_id", $ids)->exists()) {
                            $result[] = "DEFECT '".$return->kode_numbering."' -> DILEWATI (sudah masuk Defect In Out)";
                            break;
                        }

                        $this->deletePackingReturnRows("output_defect_packing_po_return", "defect", $return, $step->rows, $undoAt);

                        $this->logUndoUpdate("undo_packing_return", "output_rfts_packing_po_return", "qc_fns_pck_return", [$return], ["status" => "rft"]);
                        $connection->table("output_rfts_packing_po_return")->where("id", $return->id)->update(["status" => "rft"]);

                        $result[] = "DEFECT '".$return->kode_numbering."' -> WAITING";

                        break;
                    case "rft" :
                        $this->deletePackingReturnRows("output_rfts_packing_po_return", "rft", $return, $step->rows, $undoAt);

                        $result[] = "RETURN '".$return->kode_numbering."' -> DELETED";

                        break;
                    default :
                        $result[] = "RETURN '".$return->kode_numbering."' -> DILEWATI (status ".$return->status." tanpa data defect/reject)";
                }
            }

            foreach ($kodeNumberingList->diff($returns->pluck("kode_numbering")) as $kodeNumbering) {
                $result[] = "'".e($kodeNumbering)."' -> TIDAK DITEMUKAN";
            }

            return $result;
        });
    }

    // Hapus baris return + catat ke output_undo_packing_po_return. Baris utuh disimpan di output_modify_logs untuk restore
    private function deletePackingReturnRows($table, $keterangan, $return, $rows, $undoAt)
    {
        foreach ($rows as $row) {
            $this->saveModifyLog("undo_packing_return", "delete", $table, $row->id, "qc_fns_pck_return", $row);

            $this->insertUndoRows("undo_packing_return", "output_undo_packing_po_return", "qc_fns_pck_return", [[
                "master_plan_id" => $row->master_plan_id,
                "so_det_id" => $row->so_det_id,
                "po_id" => $return->ppic_master_id,
                "output_rft_id" => $keterangan == "rft" ? $row->id : null,
                "output_defect_id" => $keterangan == "defect" ? $row->id : ($row->defect_return_id ?? null),
                "output_reject_id" => $keterangan == "reject" ? $row->id : null,
                "kode_numbering" => $return->kode_numbering,
                "keterangan" => $keterangan,
                "defect_type_id" => $row->defect_type_id ?? $row->reject_type_id ?? null,
                "defect_area_id" => $row->defect_area_id ?? $row->reject_area_id ?? null,
                "defect_area_x" => $row->defect_area_x ?? $row->reject_area_x ?? null,
                "defect_area_y" => $row->defect_area_y ?? $row->reject_area_y ?? null,
                "created_by" => $row->created_by,
                "created_by_username" => $row->created_by_username ?? null,
                "created_by_line" => $row->created_by_line ?? null,
                "created_at" => $row->created_at,
                "updated_at" => $row->updated_at,
                "undo_by_nds" => Auth::user()->id,
                "undo_at" => $undoAt,
            ]]);
        }

        DB::connection("mysql_sb")->table($table)->whereIn("id", $rows->pluck("id"))->delete();
    }

    // Restore undo terakhir tiap kode. Hanya undo dari NDS, undo dari aplikasi QC Reject tidak menyimpan baris utuh
    private function restorePackingReturn(Request $request)
    {
        $kodeNumberingList = collect($this->parseKodeNumbering($request->kode_numbering));

        if ($kodeNumberingList->isEmpty()) {
            return ["status" => 400, "message" => "Kode numbering tidak boleh kosong."];
        }

        $connection = DB::connection("mysql_sb");

        return $connection->transaction(function () use ($connection, $kodeNumberingList) {
            $undoTable = "output_undo_packing_po_return";

            $restoreData = UndoPackingPoReturn::selectRaw($undoTable.".*, ".$undoTable.".id as undo_id, master_plan.cancel as plan_cancel, ".$this->restorePlanMismatchSelect($undoTable))
                ->leftJoin("master_plan", "master_plan.id", "=", $undoTable.".master_plan_id")
                ->whereIn($undoTable.".kode_numbering", $kodeNumberingList)
                ->whereNotNull($undoTable.".undo_by_nds")
                ->orderBy($undoTable.".id", "desc")
                ->lockForUpdate()
                ->get()
                ->groupBy("kode_numbering")
                // Satu undo bisa berisi beberapa baris (reject dobel)
                ->map(fn ($undos) => $undos->filter(fn ($undo) => $undo->keterangan == $undos->first()->keterangan && $undo->undo_at == $undos->first()->undo_at)->values());

            if ($restoreData->isEmpty()) {
                return ["status" => 400, "message" => "Data undo return packing tidak ditemukan."];
            }

            $allRestore = $restoreData->flatten(1);

            foreach ($allRestore->pluck("created_at")->filter()->map(fn ($date) => Carbon::parse($date)->format("Y-m-d"))->unique() as $date) {
                if (checkClosingDate($date)) {
                    return ["status" => 400, "message" => "Data tidak dapat disimpan karena periode sudah ditutup.", "additional" => "Closing"];
                }
            }

            // Master Plan Cancel
            if ($allRestore->contains(fn ($restore) => $restore->plan_cancel == 'Y')) {
                return ["status" => 400, "message" => "Data tidak dapat direstore karena master plan sudah di-cancel."];
            }

            // Master Plan tidak sesuai WS / warna output
            if ($mismatchMessage = $this->restorePlanMismatchMessage($allRestore)) {
                return ["status" => 400, "message" => $mismatchMessage];
            }

            $tables = [
                "rft" => ["output_rfts_packing_po_return", "output_rft_id"],
                "defect" => ["output_defect_packing_po_return", "output_defect_id"],
                "reject" => ["output_reject_packing_po_return", "output_reject_id"],
            ];

            $result = ["rft" => [], "defect" => [], "reject" => [], "rework" => []];
            $skipped = [];
            $restoredIds = [];

            foreach ($restoreData as $kodeNumbering => $undos) {
                $type = $undos->first()->keterangan;
                [$table, $idColumn] = $tables[$type];

                $rows = $undos->map(function ($undo) use ($connection, $table, $idColumn) {
                    $log = $connection->table("output_modify_logs")
                        ->where("type", "undo_packing_return")
                        ->where("action_type", "delete")
                        ->where("table_name", $table)
                        ->where("record_id", $undo->$idColumn)
                        ->orderBy("id", "desc")
                        ->value("before_data");

                    return $log ? json_decode($log, true) : null;
                })->filter()->sortBy("id")->values();

                if ($rows->count() != $undos->count()) {
                    $skipped[] = $kodeNumbering." : data asal tidak ditemukan";
                    continue;
                }

                if ($error = $this->packingReturnRestoreError($type, $kodeNumbering, $rows)) {
                    $skipped[] = $kodeNumbering." : ".$error;
                    continue;
                }

                $connection->table($table)->insert($rows->all());

                if ($type != "rft") {
                    $connection->table("output_rfts_packing_po_return")->where("id", $rows[0]["output_rfts_packing_po_return_id"])->update(["status" => $type]);
                }

                if ($type == "reject") {
                    $connection->table("output_defect_packing_po_return")->whereIn("id", $rows->pluck("defect_return_id")->filter())->update(["defect_status" => "rejected"]);
                }

                $result[$type] = array_merge($result[$type], $rows->all());
                $restoredIds = array_merge($restoredIds, $undos->pluck("undo_id")->all());
            }

            if (count($restoredIds) < 1) {
                return ["status" => 400, "message" => "Data tidak dapat direstore :<br>".implode("<br>", $skipped)];
            }

            $this->logRestoreHistory($allRestore, $restoredIds, "qc_fns_pck_return");

            UndoPackingPoReturn::whereIn("id", $restoredIds)->delete();

            return array_merge($result, ["message" => count($skipped) > 0 ? "Dilewati :<br>".implode("<br>", $skipped) : ""]);
        });
    }

    // Alasan data return tidak bisa direstore karena kondisinya sudah berubah sejak di-undo, atau null
    private function packingReturnRestoreError($type, $kodeNumbering, $rows)
    {
        $connection = DB::connection("mysql_sb");

        if ($type == "rft") {
            return $connection->table("output_rfts_packing_po_return")->where("kode_numbering", $kodeNumbering)->exists() ? "sudah di-return ulang" : null;
        }

        $returnId = $rows[0]["output_rfts_packing_po_return_id"];
        $return = $connection->table("output_rfts_packing_po_return")->where("id", $returnId)->lockForUpdate()->first();

        if (!$return) {
            return "data return tidak ditemukan";
        }

        if ($type == "defect") {
            return $return->status != "rft" ? "status return sudah ".$return->status : null;
        }

        if ($connection->table("output_reject_packing_po_return")->where("output_rfts_packing_po_return_id", $returnId)->exists()) {
            return "sudah di-reject ulang";
        }

        $defectIds = $rows->pluck("defect_return_id")->filter()->unique();
        $openDefects = $connection->table("output_defect_packing_po_return")->whereIn("id", $defectIds)->where("defect_status", "defect")->count();

        return $openDefects != $defectIds->count() ? "status defect sudah berubah" : null;
    }

    public function restoreUndoSubmit(Request $request)
    {
        if ($request->department == "qc_fns_pck_return") {
            return $this->restorePackingReturn($request);
        }

        $kodeNumbering = addQuotesAround($request->kode_numbering);

        $department = $request->department;

        if ($request->department) {
            $departmentClosing = ($request->department == "packing_po" ? "_packing_po" : ($request->department == "packing" ? "_packing" : ""));
        } else {
            $departmentClosing = "";
        }

        // Tentukan table sesuai department
        $tableOutput = "output_undo" . $departmentClosing;

        // Check Closing
        $dataCheckClosing = DB::connection('mysql_sb')
            ->table($tableOutput)
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m-%d') as tanggal")
            ->whereRaw("kode_numbering in (" . $kodeNumbering . ")")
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

        if ($kodeNumbering) {
            if ($department == "packing_po") {
                $restoreData = UndoPackingPo::selectRaw("*, output_undo_packing_po.id as undo_id, master_plan.cancel as plan_cancel, ".$this->restorePlanMismatchSelect("output_undo_packing_po"))->leftJoin("master_plan", "master_plan.id", "=", "output_undo_packing_po.master_plan_id")->whereRaw("output_undo_packing_po.kode_numbering is not null and output_undo_packing_po.kode_numbering in (".$kodeNumbering.")")->get();
            } else if ($department == "packing") {
                $restoreData = UndoPacking::selectRaw("*, output_undo_packing.id as undo_id, master_plan.cancel as plan_cancel, ".$this->restorePlanMismatchSelect("output_undo_packing"))->leftJoin("master_plan", "master_plan.id", "=", "output_undo_packing.master_plan_id")->whereRaw("output_undo_packing.kode_numbering is not null and output_undo_packing.kode_numbering in (".$kodeNumbering.")")->groupBy("output_undo_packing.kode_numbering")->get();
            } else {
                $restoreData = Undo::selectRaw("*, output_undo.id as undo_id, master_plan.cancel as plan_cancel, ".$this->restorePlanMismatchSelect("output_undo"))->leftJoin("master_plan", "master_plan.id", "=", "output_undo.master_plan_id")->whereRaw("output_undo.kode_numbering is not null and output_undo.kode_numbering in (".$kodeNumbering.")")->groupBy("output_undo.kode_numbering")->get();
            }
            // Master Plan Cancel
            if ($restoreData->contains(fn ($restore) => $restore->plan_cancel == 'Y')) {
                return [
                    "status" => 400,
                    "message" => "Data tidak dapat direstore karena master plan sudah di-cancel."
                ];
            }

            // Master Plan tidak sesuai WS / warna output
            if ($mismatchMessage = $this->restorePlanMismatchMessage($restoreData)) {
                return [
                    "status" => 400,
                    "message" => $mismatchMessage
                ];
            }

            $rft = [];
            $rftNds = [];
            $defect = [];
            $rework = [];
            $reject = [];
            $gudangStok = [];
            $deleteUndoIds = [];

            foreach ($restoreData as $restore) {
                if ($department == "packing_po") {
                    $restore = $this->normalizePackingPoUndo($restore);

                    // Tidak ada data packing po yang bisa dikembalikan, undo jangan dihapus
                    if (!$restore->output_rft_id && !$restore->output_reject_id) {
                        continue;
                    }
                }

                // RFT
                if ($restore->output_rft_id && $restore->keterangan == "rft") {
                    if ($department == "packing_po") {
                        array_push($rft, [
                            "id" => $restore->output_rft_id,
                            "master_plan_id" => $restore->master_plan_id,
                            "so_det_id" => $restore->so_det_id,
                            "po_id" => $restore->po_id,
                            'status' => 'NORMAL',
                            "kode_numbering" => $restore->kode_numbering,
                            "no_cut_size" => $restore->kode_numbering,
                            "alokasi" => $restore->alokasi,
                            "created_by" => $restore->created_by,
                            "created_by_username" => $restore->created_by_username,
                            "created_by_line" => $restore->created_by_line,
                            "created_at" => $restore->created_at,
                            "updated_at" => $restore->updated_at,
                        ]);

                        if ($restore->alokasi == "gudang stok") {
                            array_push($gudangStok, [
                                "kode_numbering" => $restore->kode_numbering,
                                "so_det_id" => $restore->so_det_id,
                                "packing_po_id" => $restore->output_rft_id,
                                "created_by" => $restore->created_by,
                                "created_by_username" => $restore->created_by_username,
                                "created_by_line" => $restore->created_by_line,
                                "created_at" => $restore->created_at,
                                "updated_at" => $restore->updated_at,
                            ]);
                        }
                    } else {
                        array_push($rft, [
                            "master_plan_id" => $restore->master_plan_id,
                            "so_det_id" => $restore->so_det_id,
                            'status' => 'NORMAL',
                            "kode_numbering" => $restore->kode_numbering,
                            "no_cut_size" => $restore->kode_numbering,
                            "created_by" => $restore->created_by,
                            "created_at" => $restore->created_at,
                            "updated_at" => $restore->updated_at,
                        ]);

                        if ($department == "packing") {
                            array_push($rftNds, [
                                "master_plan_id" => $restore->master_plan_id,
                                "so_det_id" => $restore->so_det_id,
                                'status' => 'NORMAL',
                                "sewing_line" => Auth::user()->username,
                                "created_by" => Auth::user()->username,
                                "created_at" => $restore->created_at,
                                "updated_at" => $restore->updated_at,
                            ]);
                        }
                    }
                }

                // DEFECT (rework & reject mengurus defect-nya sendiri di bawah)
                if ($restore->output_defect_id && !$restore->output_rework_id && !$restore->output_reject_id) {
                    array_push($defect, [
                        "master_plan_id" => $restore->master_plan_id,
                        "so_det_id" => $restore->so_det_id,
                        'status' => 'NORMAL',
                        'defect_status' => 'defect',
                        "kode_numbering" => $restore->kode_numbering,
                        "no_cut_size" => $restore->kode_numbering,
                        "defect_type_id" => $restore->defect_type_id,
                        "defect_area_id" => $restore->defect_area_id,
                        "defect_area_x" => $restore->defect_area_x,
                        "defect_area_y" => $restore->defect_area_y,
                        "created_by" => $restore->created_by,
                        "created_at" => $restore->created_at,
                        "updated_at" => $restore->updated_at,
                    ]);
                }

                // REWORK
                if ($restore->output_rework_id) {

                    // With Defect
                    $currentDefect = null;
                    if ($restore->output_defect_id) {
                        // Update Defect
                        $currentDefect = ($department == "packing" ? DefectPacking::where("id", $restore->output_defect_id)->first() : Defect::where("id", $restore->output_defect_id)->first());
                        if ($currentDefect) {
                            $currentDefect->timestamps = false;
                            $currentDefect->defect_status = 'reworked';
                            $currentDefect->save();
                        }
                    }

                    // No Defect
                    if (!$currentDefect) {
                        // Create Defect
                        if ($department == "packing") {
                            $createDefect = DefectPacking::forceCreate([
                                "master_plan_id" => $restore->master_plan_id,
                                "so_det_id" => $restore->so_det_id,
                                "kode_numbering" => $restore->kode_numbering,
                                "no_cut_size" => $restore->kode_numbering,
                                "defect_type_id" => $restore->defect_type_id,
                                "defect_area_id" => $restore->defect_area_id,
                                "defect_area_x" => $restore->defect_area_x,
                                "defect_area_y" => $restore->defect_area_y,
                                'status' => 'NORMAL',
                                'defect_status' => 'reworked',
                                "created_by" => $restore->created_by,
                                "created_at" => $restore->created_at,
                                "updated_at" => $restore->updated_at,
                            ]);
                        } else {
                            $createDefect = Defect::forceCreate([
                                "master_plan_id" => $restore->master_plan_id,
                                "so_det_id" => $restore->so_det_id,
                                "kode_numbering" => $restore->kode_numbering,
                                "no_cut_size" => $restore->kode_numbering,
                                "defect_type_id" => $restore->defect_type_id,
                                "defect_area_id" => $restore->defect_area_id,
                                "defect_area_x" => $restore->defect_area_x,
                                "defect_area_y" => $restore->defect_area_y,
                                'status' => 'NORMAL',
                                'defect_status' => 'reworked',
                                "created_by" => $restore->created_by,
                                "created_at" => $restore->created_at,
                                "updated_at" => $restore->updated_at,
                            ]);
                        }

                        $currentDefect = $createDefect;
                    }

                    // Create Rework
                    if ($department == "packing") {
                        $createRework = ReworkPacking::forceCreate([
                            "defect_id" => $currentDefect ? $currentDefect->id : '',
                            "status" => "NORMAL",
                            "created_at" => $restore->created_at,
                            "updated_at" => $restore->updated_at,
                        ]);
                    } else {
                        $createRework = Rework::forceCreate([
                            "defect_id" => $currentDefect ? $currentDefect->id : '',
                            "status" => "NORMAL",
                            "created_by" => $restore->created_by,
                            "created_at" => $restore->created_at,
                            "updated_at" => $restore->updated_at,
                        ]);
                    }

                    if ($createRework) {
                        // Create RFT
                        if ($department == "packing") {
                            $createRft = RftPacking::forceCreate([
                                "master_plan_id" => $restore->master_plan_id,
                                "so_det_id" => $restore->so_det_id,
                                'status' => 'REWORK',
                                'rework_id' => $createRework ? $createRework->id : '',
                                "kode_numbering" => $restore->kode_numbering,
                                "no_cut_size" => $restore->kode_numbering,
                                "created_by" => $restore->created_by,
                                "created_at" => $restore->created_at,
                                "updated_at" => $restore->updated_at,
                            ]);
                        } else {
                            $createRft = Rft::forceCreate([
                                "master_plan_id" => $restore->master_plan_id,
                                "so_det_id" => $restore->so_det_id,
                                'status' => 'REWORK',
                                'rework_id' => $createRework ? $createRework->id : '',
                                "kode_numbering" => $restore->kode_numbering,
                                "no_cut_size" => $restore->kode_numbering,
                                "created_by" => $restore->created_by,
                                "created_at" => $restore->created_at,
                                "updated_at" => $restore->updated_at,
                            ]);
                        }
                    }

                    // Log
                    array_push($rework, [
                        "master_plan_id" => $restore->master_plan_id,
                        "so_det_id" => $restore->so_det_id,
                        'defect_id' => $currentDefect ? $currentDefect->id : '',
                        'rework_id' => $createRework ? $createRework->id : '',
                        'rft_id' => $createRft ? $createRft->id : '',
                        "kode_numbering" => $restore->kode_numbering,
                        "no_cut_size" => $restore->kode_numbering,
                        "created_by" => $restore->created_by,
                        "created_at" => $restore->created_at,
                        "updated_at" => $restore->updated_at,
                    ]);
                }

                // REJECT
                if ($restore->output_reject_id) {

                    // Packing PO : reject dikembalikan ke output_rfts_packing_po (type reject), bukan ke output_rejects (endline)
                    if ($department == "packing_po") {
                        array_push($reject, $this->packingPoRejectRestoreRow($restore));
                        array_push($deleteUndoIds, $restore->undo_id);

                        continue;
                    }

                    // With REJECT
                    $currentDefect = null;
                    if ($restore->output_defect_id) {
                        // Update REJECT
                        $currentDefect = ($department == "packing" ? DefectPacking::where("id", $restore->output_defect_id)->first() : Defect::where("id", $restore->output_defect_id)->first());

                        // No REJECT
                        if (!$currentDefect) {
                            // Create REJECT
                            if ($department == "packing") {
                                $createDefect = DefectPacking::forceCreate([
                                    "master_plan_id" => $restore->master_plan_id,
                                    "so_det_id" => $restore->so_det_id,
                                    "kode_numbering" => $restore->kode_numbering,
                                    "no_cut_size" => $restore->kode_numbering,
                                    "defect_type_id" => $restore->defect_type_id,
                                    "defect_area_id" => $restore->defect_area_id,
                                    "defect_area_x" => $restore->defect_area_x,
                                    "defect_area_y" => $restore->defect_area_y,
                                    'status' => 'NORMAL',
                                    'defect_status' => 'rejected',
                                    "created_by" => $restore->created_by,
                                    "created_at" => $restore->created_at,
                                    "updated_at" => $restore->updated_at,
                                ]);
                            } else {
                                $createDefect = Defect::forceCreate([
                                    "master_plan_id" => $restore->master_plan_id,
                                    "so_det_id" => $restore->so_det_id,
                                    "kode_numbering" => $restore->kode_numbering,
                                    "no_cut_size" => $restore->kode_numbering,
                                    "defect_type_id" => $restore->defect_type_id,
                                    "defect_area_id" => $restore->defect_area_id,
                                    "defect_area_x" => $restore->defect_area_x,
                                    "defect_area_y" => $restore->defect_area_y,
                                    'status' => 'NORMAL',
                                    'defect_status' => 'rejected',
                                    "created_by" => $restore->created_by,
                                    "created_at" => $restore->created_at,
                                    "updated_at" => $restore->updated_at,
                                ]);
                            }

                            $currentDefect = $createDefect;
                        } else {
                            $currentDefect->timestamps = false;
                            $currentDefect->defect_status = 'rejected';
                            $currentDefect->save();
                        }
                    }

                    // Create REJECT
                    array_push($reject, [
                        "master_plan_id" => $restore->master_plan_id,
                        "so_det_id" => $restore->so_det_id,
                        'defect_id' => $currentDefect ? $currentDefect->id : null,
                        "kode_numbering" => $restore->kode_numbering,
                        "no_cut_size" => $restore->kode_numbering,
                        'status' => "NORMAL",
                        'reject_status' => $currentDefect ? 'defect' : 'mati',
                        "reject_type_id" => $restore->defect_type_id,
                        "reject_area_id" => $restore->defect_area_id,
                        "reject_area_x" => $restore->defect_area_x,
                        "reject_area_y" => $restore->defect_area_y,
                        "created_by" => $restore->created_by,
                        "created_at" => $restore->created_at,
                        "updated_at" => $restore->updated_at,
                    ]);
                }

                array_push($deleteUndoIds, $restore->undo_id);
            }

            if (count($rft) > 0) {
                if ($department == "packing_po") {
                    RftPackingPo::insert($rft);

                    if (count($gudangStok) > 0) {
                        OutputGudangStok::insert($gudangStok);
                    }
                } else if ($department == "packing") {
                    RftPacking::insert($rft);

                    if (count($rftNds) > 0) {
                        OutputPackingNds::insert($rftNds);
                    }
                } else {
                    Rft::insert($rft);
                }
            }

            if (count($defect) > 0) {
                if ($department == "packing") {
                    DefectPacking::insert($defect);
                } else {
                    Defect::insert($defect);
                }
            }

            if (count($reject) > 0) {
                if ($department == "packing_po") {
                    RftPackingPo::insert($reject);
                } else if ($department == "packing") {
                    RejectPacking::insert($reject);
                } else {
                    Reject::insert($reject);
                }
            }

            // if (count($rework) > 0) {
            //     Rework::insert($rework);
            // }

            // Log restore
            $this->logRestoreHistory($restoreData, $deleteUndoIds, $department);

            if (count($deleteUndoIds) > 0) {
                if ($department == "packing_po") {
                    UndoPackingPo::whereIn("id", $deleteUndoIds)->delete();
                } else if ($department == "packing") {
                    UndoPacking::whereIn("id", $deleteUndoIds)->delete();
                } else {
                    Undo::whereIn("id", $deleteUndoIds)->delete();
                }
            }

            return array("rft" => $rft, "defect" => $defect, "reject" => $reject, "rework" => $rework);
        }
    }

    public function modifySecondaryType() {
        $secondaryTypes = SewingSecondaryMaster::where("hidden", "N")->get();

        return view("sewing.tools.modify-secondary-type", ['page' => 'dashboard-sewing-eff', 'secondaryTypes' => $secondaryTypes]);
    }

    public function modifySecondaryTypeUpdate(Request $request) {
        $kodeNumbering = addQuotesAround($request->kode_numbering);

        $outputSecondaryIn = SewingSecondaryIn::whereRaw("kode_numbering in (".($kodeNumbering).")")->update([

        ]);

        return $outputSecondaryIn;
    }

    public function getOutputSecondary(Request $request) {
        if ($request->kode_numbering) {
            $kodeNumbering = addQuotesAround($request->kode_numbering);
        } else {
            $kodeNumbering = "'no_filter'";
        }

        $outputSecondary = DB::connection("mysql_sb")->select("
            select
                output_secondary_in.*,
                act_costing.kpno ws,
                act_costing.styleno style,
                so_det.color,
                so_det.size,
                so_det.id,
                output_secondary_master.secondary,
                master_plan.tgl_plan,
                COALESCE(userpassword.username, master_plan.sewing_line) sewing_line
            from
                output_secondary_in
                left join output_rfts on output_rfts.id = output_secondary_in.rft_id
                left join so_det on so_det.id = output_rfts.so_det_id
                left join so on so.id = so_det.id_so
                left join act_costing on act_costing.id = so.id_cost
                left join output_secondary_master on output_secondary_master.id = output_secondary_in.secondary_id
                left join user_sb_wip on user_sb_wip.id = output_rfts.created_by
                left join userpassword on userpassword.line_id = user_sb_wip.line_id
                left join master_plan on master_plan.id = output_rfts.master_plan_id
            where
                output_secondary_in.kode_numbering in (".$kodeNumbering.")
        ");

        return Datatables::of($outputSecondary)->toJson();
    }

    public function updateSecondary(Request $request) {
        if ($request->kode_numbering) {
            $kodeNumbering = addQuotesAround($request->kode_numbering);
        } else {
            $kodeNumbering = "'no_filter'";
        }

        // Check Closing
        $dataCheckClosing = DB::connection('mysql_sb')->table("output_secondary_in")
            ->selectRaw("DATE_FORMAT(updated_at, '%Y-%m-%d') as tanggal")
            ->whereRaw("kode_numbering in (" . $kodeNumbering . ")")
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

        if ($request->edit_secondary) {
            $message = [];
            $sewingSecondaryIn = SewingSecondaryIn::whereRaw("kode_numbering in (".$kodeNumbering.")")->get();
            foreach ($sewingSecondaryIn as $secondaryIn) {
                $secondaryIn->secondary_id = $request->edit_secondary;
                $secondaryIn->save();

                array_push($message, $secondaryIn->kode_numbering." berhasil diubah");
            }

            return array(
                "status" => 200,
                "message" => implode("<br>", $message)
            );
        }

        return array(
            "status" => 400,
            "message" => "Secondary gagal diubah"
        );
    }

    public function undoSecondary(Request $request) {
        if ($request->kode_numbering) {
            $kodeNumbering = addQuotesAround($request->kode_numbering);
        } else {
            $kodeNumbering = "'no_filter'";
        }

        // Check Closing
        $dataCheckClosing = DB::connection('mysql_sb')->table("output_secondary_in")
            ->selectRaw("DATE_FORMAT(updated_at, '%Y-%m-%d') as tanggal")
            ->whereRaw("kode_numbering in (" . $kodeNumbering . ")")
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

        $message = DB::connection("mysql_sb")->transaction(function () use ($kodeNumbering) {
            $rows = DB::connection("mysql_sb")->table("output_secondary_in")->whereRaw("kode_numbering in (".$kodeNumbering.")")->lockForUpdate()->get();

            $this->logModifyRows("secondary_in_qr", "undo", "output_secondary_in", null, $rows);
            DB::connection("mysql_sb")->table("output_secondary_in")->whereIn("id", $rows->pluck("id"))->delete();

            return $rows->map(fn ($row) => $row->kode_numbering." berhasil dihapus")->all();
        });

        return array(
            "message" => implode("<br>", $message)
        );
    }

    public function printLineLabel() {
        $customPaper = array(0, 0, 35.35, 110.90);
        $data = [
            'LINE 01',
            'LINE 02',
            'LINE 03',
            'LINE 04',
            'LINE 05',
            'LINE 06',
            'LINE 07',
            'LINE 08',
            'LINE 09',
            'LINE 10',
            'LINE 11',
            'LINE 12',
            'LINE 13',
            'LINE 14',
            'LINE 15',
            'LINE 16',
            'LINE 17',
            'LINE 18',
            'LINE 19',
            'LINE 20',
            'LINE 21',
            'LINE 22',
            'LINE 23',
            'LINE 24',
            'LINE 25',
            'LINE 26',
            'LINE 27',
            'LINE 28',
            'LINE 29',
            'LINE 30',
            'LINE 31',
            'LINE 32',
            'LINE 33',
            'LINE 34',
            'LINE 35',
            'LINE 36',
            'LINE 37',
            'LINE 38',
            'LINE 39',
            'LINE 40',
            'LINE 41',
            'LINE 42',
            'LINE 43',
            'LINE 44',
            'LINE 45',
            'CUTTING',
            'MENDING',
            'SPOT CLEANING',
            'IT',
            'DC'
        ];
        $pdf = PDF::loadView('sewing.pdf.print-line-label', ["data" => $data])->setPaper($customPaper);

        $fileName = str_replace("/", "-", ('Line Label.pdf'));

        return $pdf->download(str_replace("/", "_", $fileName));
    }

    public function injectMutasiSewing() {
        return view("sewing.tools.inject-mutasi-sewing", ['page' => 'dashboard-sewing-eff']);
    }

    public function contohUploadImportInjectMutasiSewing()
    {
        $path = public_path('assets/example/contoh-import-inject-mutasi-sewing.xlsx');
        return response()->download($path);
    }

    public function importDataInjectMutasiSewing(Request $request)
    {
        $file = $request->file('file');

        $rows = Excel::toArray([], $file)[0];

        $data = [];

        foreach ($rows as $i => $row) {
            if ($i == 0) continue;

            $data[] = [
                'tgl_saldo'                       => Date::excelToDateTimeObject($row[0])->format('d-m-Y'),
                'type_saldo'                      => $row[1] ?? null,
                'buyer'                           => $row[2] ?? null,
                'ws'                              => $row[3] ?? null,
                'styleno'                         => $row[4] ?? null,
                'color'                           => $row[5] ?? null,
                'size'                            => $row[6] ?? null,
                'qty_loading'                     => $row[7] ?? null,
                'input_rework_sewing'             => $row[8] ?? null,
                'input_rework_spotcleaning'       => $row[9] ?? null,
                'input_rework_mending'            => $row[10] ?? null,
                'defect_sewing'                   => $row[11] ?? null,
                'defect_spotcleaning'             => $row[12] ?? null,
                'defect_mending'                  => $row[13] ?? null,
                'qty_sew_reject'                  => $row[14] ?? null,
                'qty_sewing'                      => $row[15] ?? null,
                'input_rework_sewing_f'           => $row[16] ?? null,
                'input_rework_spotcleaning_f'     => $row[17] ?? null,
                'input_rework_mending_f'          => $row[18] ?? null,
                'defect_sewing_f'                 => $row[19] ?? null,
                'defect_spotcleaning_f'           => $row[20] ?? null,
                'defect_mending_f'                => $row[21] ?? null,
                'qty_fin_reject'                  => $row[22] ?? null,
                'qty_finishing'                   => $row[23] ?? null,
                'total_in_sp'                     => $row[24] ?? null,
                'rework_sp'                       => $row[25] ?? null,
                'defect_sp'                       => $row[26] ?? null,
                'reject_sp'                       => $row[27] ?? null,
                'rft_sp'                          => $row[28] ?? null,
                'total_defect_sewing'             => $row[29] ?? null,
                'total_input_rework_sewing'       => $row[30] ?? null,
                'total_defect_spotcleaning'       => $row[31] ?? null,
                'total_input_rework_spotcleaning' => $row[32] ?? null,
                'total_defect_mending'            => $row[33] ?? null,
                'total_input_rework_mending'      => $row[34] ?? null,
                'qty_reject_in'                   => $row[35] ?? null,
                'qty_rejected'                    => $row[36] ?? null,
                'qty_reworked'                    => $row[37] ?? null,
                'packing_rft'                     => $row[38] ?? null,
                'packing_reject'                  => $row[39] ?? null,
                'packing_keluar'                  => $row[40] ?? null,
                'pc_terima'                       => $row[41] ?? null,
                'pc_packing_scan'                 => $row[42] ?? null,
            ];
        }

        return response()->json([
            'status' => 200,
            'data' => $data
        ]);
    }

    public function storeInjectMutasiSewing(Request $request)
    {
        $items = $request->items;

        foreach ($items as $item) {

            DB::connection('mysql_sb')
            ->table('inject_mutasi_sewing')
            ->insert([
                'tgl_saldo' => date('Y-m-d', strtotime($item['tgl_saldo'])),
                'type_saldo' => $item['type_saldo'],
                'buyer' => $item['buyer'],
                'ws' => $item['ws'],
                'styleno' => $item['styleno'],
                'color' => $item['color'],
                'size' => $item['size'],
                'qty_loading' => $item['qty_loading'],
                'input_rework_sewing' => $item['input_rework_sewing'],
                'input_rework_spotcleaning' => $item['input_rework_spotcleaning'],
                'input_rework_mending' => $item['input_rework_mending'],
                'defect_sewing' => $item['defect_sewing'],
                'defect_spotcleaning' => $item['defect_spotcleaning'],
                'defect_mending' => $item['defect_mending'],
                'qty_sew_reject' => $item['qty_sew_reject'],
                'qty_sewing' => $item['qty_sewing'],
                'input_rework_sewing_f' => $item['input_rework_sewing_f'],
                'input_rework_spotcleaning_f' => $item['input_rework_spotcleaning_f'],
                'input_rework_mending_f' => $item['input_rework_mending_f'],
                'defect_sewing_f' => $item['defect_sewing_f'],
                'defect_spotcleaning_f' => $item['defect_spotcleaning_f'],
                'defect_mending_f' => $item['defect_mending_f'],
                'qty_fin_reject' => $item['qty_fin_reject'],
                'qty_finishing' => $item['qty_finishing'],
                'total_in_sp' => $item['total_in_sp'],
                'rework_sp' => $item['rework_sp'],
                'defect_sp' => $item['defect_sp'],
                'reject_sp' => $item['reject_sp'],
                'rft_sp' => $item['rft_sp'],
                'total_defect_sewing' => $item['total_defect_sewing'],
                'total_input_rework_sewing' => $item['total_input_rework_sewing'],
                'total_defect_spotcleaning' => $item['total_defect_spotcleaning'],
                'total_input_rework_spotcleaning' => $item['total_input_rework_spotcleaning'],
                'total_defect_mending' => $item['total_defect_mending'],
                'total_input_rework_mending' => $item['total_input_rework_mending'],
                'qty_reject_in' => $item['qty_reject_in'],
                'qty_rejected' => $item['qty_rejected'],
                'qty_reworked' => $item['qty_reworked'],
                'packing_rft' => $item['packing_rft'],
                'packing_reject' => $item['packing_reject'],
                'packing_keluar' => $item['packing_keluar'],
                'pc_terima' => $item['pc_terima'],
                'pc_packing_scan' => $item['pc_packing_scan'],
            ]);
        }

        return response()->json([
            'status' => 200,
            'message' => 'Data berhasil disimpan'
        ]);
    }

    public function deleteInjectMutasiSewing(Request $request)
    {
        $ids = (array) $request->ids;

        DB::connection('mysql_sb')->transaction(function () use ($ids) {
            $rows = DB::connection('mysql_sb')
                ->table('inject_mutasi_sewing')
                ->whereIn('no', $ids)
                ->lockForUpdate()
                ->get();

            // Primary key tabel ini "no", bukan "id"
            foreach ($rows as $row) {
                $this->saveModifyLog('inject_mutasi_sewing', 'delete', 'inject_mutasi_sewing', $row->no, null, $row);
            }

            DB::connection('mysql_sb')
                ->table('inject_mutasi_sewing')
                ->whereIn('no', $rows->pluck('no'))
                ->delete();
        });

        return response()->json([
            'status' => 200,
            'message' => 'Data berhasil dihapus'
        ]);
    }

    public function getDataInjectMutasiSewing(Request $request)
    {
        $tglAwal = $request->dateFrom;
        $tglAkhir = $request->dateTo;

        $data = DB::connection("mysql_sb")->select("
            SELECT
                *,
                DATE_FORMAT(tgl_saldo, '%d-%m-%Y') AS tgl_saldo
            FROM
                inject_mutasi_sewing
            WHERE
                tgl_saldo BETWEEN '$tglAwal' AND '$tglAkhir'
            ORDER BY
                no DESC
        ");

        return Datatables::of($data)->toJson();
    }

    public function exportDataInjectMutasiSewing(Request $request)
    {
        ini_set('max_execution_time', 3600);

        $tglAwal  = $request->dateFrom ?? date('Y-m-d');
        $tglAkhir = $request->dateTo   ?? date('Y-m-d');

        $data = DB::connection("mysql_sb")->select("
            SELECT *
            FROM inject_mutasi_sewing
            WHERE tgl_saldo BETWEEN '$tglAwal' AND '$tglAkhir'
            ORDER BY no DESC
        ");

        $excel = FastExcel::create('Inject Mutasi Sewing');
        $sheet = $excel->getSheet();

        $sheet->writeTo('A1', 'Data Inject Mutasi Sewing', ['font-size' => 14, 'font-bold' => true]);
        $sheet->mergeCells('A1:AR1');

        $sheet->writeTo('A2', 'Periode : ' . $tglAwal . ' s/d ' . $tglAkhir);
        $sheet->mergeCells('A2:AR2');

        $headers = [
            'A3' => 'Tgl Saldo',              'B3' => 'Type Saldo',
            'C3' => 'Buyer',                   'D3' => 'WS',
            'E3' => 'Style',                   'F3' => 'Color',
            'G3' => 'Size',                    'H3' => 'Qty Loading',
            'I3' => 'Input Rework Sewing',     'J3' => 'Input Rework Spotcleaning',
            'K3' => 'Input Rework Mending',    'L3' => 'Defect Sewing',
            'M3' => 'Defect Spotcleaning',     'N3' => 'Defect Mending',
            'O3' => 'Qty Sew Reject',          'P3' => 'Qty Sewing',
            'Q3' => 'Input Rework Sewing F',   'R3' => 'Input Rework Spotcleaning F',
            'S3' => 'Input Rework Mending F',  'T3' => 'Defect Sewing F',
            'U3' => 'Defect Spotcleaning F',   'V3' => 'Defect Mending F',
            'W3' => 'Qty Fin Reject',          'X3' => 'Qty Finishing',
            'Y3' => 'Total In SP',             'Z3' => 'Rework SP',
            'AA3' => 'Defect SP',              'AB3' => 'Reject SP',
            'AC3' => 'RFT SP',                 'AD3' => 'Total Defect Sewing',
            'AE3' => 'Total Input Rework Sewing', 'AF3' => 'Total Defect Spotcleaning',
            'AG3' => 'Total Input Rework Spotcleaning', 'AH3' => 'Total Defect Mending',
            'AI3' => 'Total Input Rework Mending', 'AJ3' => 'Qty Reject In',
            'AK3' => 'Qty Rejected',           'AL3' => 'Qty Reworked',
            'AM3' => 'Packing RFT',            'AN3' => 'Packing Reject',
            'AO3' => 'Packing Keluar',         'AP3' => 'Packing Central Terima',
            'AQ3' => 'Packing Central Packing Scan',
        ];

        foreach ($headers as $cell => $label) {
            $sheet->writeTo($cell, $label)->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        }

        $sheet->writeAreas();

        foreach ($data as $row) {
            $sheet->writeRow([
                $row->tgl_saldo                       ?? '-',
                $row->type_saldo                      ?? '-',
                $row->buyer                           ?? '-',
                $row->ws                              ?? '-',
                $row->styleno                         ?? '-',
                $row->color                           ?? '-',
                $row->size                            ?? '-',
                $row->qty_loading                     ?? 0,
                $row->input_rework_sewing             ?? 0,
                $row->input_rework_spotcleaning       ?? 0,
                $row->input_rework_mending            ?? 0,
                $row->defect_sewing                   ?? 0,
                $row->defect_spotcleaning             ?? 0,
                $row->defect_mending                  ?? 0,
                $row->qty_sew_reject                  ?? 0,
                $row->qty_sewing                      ?? 0,
                $row->input_rework_sewing_f           ?? 0,
                $row->input_rework_spotcleaning_f     ?? 0,
                $row->input_rework_mending_f          ?? 0,
                $row->defect_sewing_f                 ?? 0,
                $row->defect_spotcleaning_f           ?? 0,
                $row->defect_mending_f                ?? 0,
                $row->qty_fin_reject                  ?? 0,
                $row->qty_finishing                   ?? 0,
                $row->total_in_sp                     ?? 0,
                $row->rework_sp                       ?? 0,
                $row->defect_sp                       ?? 0,
                $row->reject_sp                       ?? 0,
                $row->rft_sp                          ?? 0,
                $row->total_defect_sewing             ?? 0,
                $row->total_input_rework_sewing       ?? 0,
                $row->total_defect_spotcleaning       ?? 0,
                $row->total_input_rework_spotcleaning ?? 0,
                $row->total_defect_mending            ?? 0,
                $row->total_input_rework_mending      ?? 0,
                $row->qty_reject_in                   ?? 0,
                $row->qty_rejected                    ?? 0,
                $row->qty_reworked                    ?? 0,
                $row->packing_rft                     ?? 0,
                $row->packing_reject                  ?? 0,
                $row->packing_keluar                  ?? 0,
                $row->pc_terima                       ?? 0,
                $row->pc_packing_scan                 ?? 0,
            ], null, ['D' => ['format' => '@'], 'F' => ['format' => '@'], 'G' => ['format' => '@']])->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        }

        $filename = 'Inject_Mutasi_Sewing_' . $tglAwal . '_sd_' . $tglAkhir . '.xlsx';

        return $excel->download($filename);
    }

    public function modifyPackingPo() {
        return view("sewing.tools.modify-packing-po", ['page' => 'dashboard-sewing-eff']);
    }

    public function getPo(Request $request) {
        ini_set('max_execution_time', 36000);

        if ($request->kode_numbering) {
            $kodeNumbering = addQuotesAround($request->kode_numbering);
        } else {
            $kodeNumbering = "'no_filter'";
        }

        $pos = DB::connection("mysql_sb")->table("output_rfts_packing_po")->selectRaw("
                ppic_master_so.id,
                ppic_master_so.po as po
            ")
            ->join('laravel_nds.ppic_master_so', 'ppic_master_so.id_so_det', '=', 'output_rfts_packing_po.so_det_id')
            ->whereRaw("output_rfts_packing_po.kode_numbering in (".$kodeNumbering.")")
            ->groupBy('ppic_master_so.po')
            ->get();

        return response()->json($pos);
    }

    public function getPackingPo(Request $request) {
        if ($request->kode_numbering) {
            $kodeNumbering = addQuotesAround($request->kode_numbering);
        } else {
            $kodeNumbering = "'no_filter'";
        }

        $packingPo = RftPackingPo::selectRaw("
                output_rfts_packing_po.kode_numbering,
                ppic_master_so.po,
                act_costing.kpno ws,
                act_costing.styleno style,
                so_det.color,
                so_det.size,
                output_rfts_packing_po.created_by_username,
                output_rfts_packing_po.created_by_line sewing_line,
                output_rfts_packing_po.created_at,
                output_rfts_packing_po.updated_at
            ")->
            leftJoin("so_det", "output_rfts_packing_po.so_det_id", "=", "so_det.id")->
            leftJoin("so", "so.id", "=", "so_det.id_so")->
            leftJoin("act_costing", "act_costing.id", "=", "so.id_cost")->
            leftJoin("laravel_nds.ppic_master_so", "ppic_master_so.id", "=", "output_rfts_packing_po.po_id")->
            whereRaw("kode_numbering in (".$kodeNumbering.")")->get();

        return Datatables::of($packingPo)->toJson();
    }

    public function modifyPackingPoUpdate(Request $request)
    {
        // Kode numbering (pisah baris / koma)
        $kodeNumbering = $this->parseKodeNumbering($request->kode_numbering);
        $tanggal = $request->tanggal ?: null;

        if (empty($kodeNumbering) || (!$request->edit_packing_po && !$tanggal)) {
            return [
                "status" => 400,
                "message" => "Packing PO gagal diubah: Parameter input tidak lengkap."
            ];
        }

        if ($tanggal && ($dateError = $this->modifyDateError($tanggal))) {
            return [
                "status" => 400,
                "message" => $dateError
            ];
        }

        // 1. Check Closing Date (Sebelum memulai transaksi DB)
        $dataCheckClosing = DB::connection('mysql_sb')->table("output_rfts_packing_po")
            ->selectRaw("DATE_FORMAT(updated_at, '%Y-%m-%d') as tanggal")
            ->whereIn("kode_numbering", $kodeNumbering)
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

        // 2. Mulai Database Transaction
        DB::beginTransaction();
        DB::connection("mysql_sb")->beginTransaction();

        try {
            // Tanggal tujuan tidak boleh sebelum tanggal QC Finishing (output_rfts_packing)
            if ($tanggal) {
                $invalidDates = DB::connection("mysql_sb")->table("output_rfts_packing_po")
                    ->join("output_rfts_packing", "output_rfts_packing.kode_numbering", "=", "output_rfts_packing_po.kode_numbering")
                    ->selectRaw("output_rfts_packing_po.kode_numbering, MAX(DATE(output_rfts_packing.created_at)) as finishing_date")
                    ->whereIn("output_rfts_packing_po.kode_numbering", $kodeNumbering)
                    ->groupBy("output_rfts_packing_po.kode_numbering")
                    ->havingRaw("MAX(DATE(output_rfts_packing.created_at)) > ?", [$tanggal])
                    ->get();

                if ($invalidDates->isNotEmpty()) {
                    DB::rollBack();
                    DB::connection("mysql_sb")->rollBack();

                    return [
                        "status" => 400,
                        "message" => "Tanggal tujuan lebih kecil dari tanggal QC Finishing :<br>".$invalidDates->map(function ($row) {
                            return $row->kode_numbering." (".$row->finishing_date.")";
                        })->implode("<br>")
                    ];
                }
            }

            // PPIC Master SO
            $poList = DB::table("ppic_master_so")
                ->where("po", $request->edit_packing_po)
                ->get();

            // RFT Packing PO
            $packingPos = RftPackingPo::whereIn("kode_numbering", $kodeNumbering)->get();

            if ($packingPos->isEmpty()) {
                DB::rollBack();
                DB::connection("mysql_sb")->rollBack();
                return [
                    "status" => 404,
                    "message" => "Data Packing PO tidak ditemukan."
                ];
            }

            $message = "";
            foreach (($request->edit_packing_po ? $packingPos : []) as $packingPo) {
                // Get current PO with matching so_det_id
                $currentPo = $poList->filter(function($item) use ($packingPo) {
                    return $item->id_so_det == $packingPo->so_det_id;
                })->first();

                if ($currentPo) {
                    Log::channel('modifyPackingPo')->info([
                        "update packing po",
                        "by " . Auth::user()->id . " - " . Auth::user()->username,
                        $packingPo
                    ]);

                    // Update PO ID
                    $packingPo->po_id = $currentPo->id;
                    $packingPo->timestamps = false;
                    $packingPo->save();

                    $message .= $packingPo->kode_numbering . " berhasil diubah <br>";
                } else {
                    $message .= $packingPo->kode_numbering . " tidak ditemukan PO yang sesuai <br>";
                }
            }

            // Tanggal tujuan (jam tetap) : packing po + gudang stok dari packing po tersebut
            if ($tanggal) {
                $packingPoIds = $packingPos->pluck("id")->toArray();

                $affectedDate = $this->shiftRowsDate("output_rfts_packing_po", $packingPoIds, $tanggal, "packing_po_qr", "_packing_po");
                $this->shiftRowsDate("output_gudang_stok", $packingPoIds, $tanggal, "packing_po_qr", "_packing_po", ["created_at", "updated_at"], "packing_po_id");

                $message .= $affectedDate." Packing PO berhasil diubah ke tanggal ".$tanggal." <br>";
            }

            // Commit perubahan jika semua iterasi berjalan lancar
            DB::connection("mysql_sb")->commit();
            DB::commit();

            return [
                "status" => 200,
                "message" => $message
            ];

        } catch (\Exception $e) {
            // Rollback semua query jika terjadi error
            DB::connection("mysql_sb")->rollBack();
            DB::rollBack();

            Log::channel('modifyPackingPo')->error("Error pada modifyPackingPoUpdate: " . $e->getMessage());

            return [
                "status" => 500,
                "message" => "Terjadi kesalahan saat mengubah Packing PO: " . $e->getMessage()
            ];
        }
    }

    public function modifyPackingPoDelete(Request $request)
    {
        // Pastikan kode_numbering dalam bentuk array
        $kodeNumbering = $this->parseKodeNumbering($request->kode_numbering);

        if (empty($kodeNumbering)) {
            return [
                "status" => 400,
                "message" => "Data kode numbering tidak ditemukan."
            ];
        }

        // 1. Check Closing Date (Di luar transaksi DB agar tidak me-lock database jika gagal)
        $dataCheckClosing = DB::connection('mysql_sb')->table("output_rfts_packing_po")
            ->selectRaw("DATE_FORMAT(updated_at, '%Y-%m-%d') as tanggal")
            ->whereIn("kode_numbering", $kodeNumbering)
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

        // 2. Mulai Database Transaction (semua tabelnya ada di mysql_sb)
        DB::connection("mysql_sb")->beginTransaction();

        try {
            $deletePackingPo = RftPackingPo::whereIn("kode_numbering", $kodeNumbering)->get();

            if ($deletePackingPo->isEmpty()) {
                DB::connection("mysql_sb")->rollBack();
                return [
                    "status" => 404,
                    "message" => "Data Packing PO tidak ditemukan."
                ];
            }

            $undoPackingPoArray = [];
            foreach ($deletePackingPo as $packingPo) {
                // Format disamakan dengan undoOutputSubmit supaya bisa di-restore (keterangan rft / reject)
                $isReject = $packingPo->type == "reject";

                $undoPackingPoArray[] = [
                    "so_det_id"           => $packingPo->so_det_id,
                    "po_id"               => $packingPo->po_id,
                    "master_plan_id"      => $packingPo->master_plan_id,
                    "output_rft_id"       => $isReject ? null : $packingPo->id,
                    "output_reject_id"    => $isReject ? $packingPo->id : null,
                    "kode_numbering"      => $packingPo->kode_numbering,
                    "keterangan"          => $isReject ? "reject" : "rft",
                    "rft_id"              => $packingPo->rft_id,
                    "reject_id"           => $packingPo->reject_id,
                    "alokasi"             => $packingPo->alokasi,
                    "created_by"          => $packingPo->created_by,
                    "created_by_username" => $packingPo->created_by_username,
                    "created_by_line"     => $packingPo->created_by_line,
                    "created_at"          => $packingPo->created_at,
                    "updated_at"          => $packingPo->updated_at,
                    "undo_by_nds"         => Auth::user()->id,
                    "undo_at"             => Carbon::now(),
                ];

                $this->saveModifyLog("packing_po_delete", "delete", "output_rfts_packing_po", $packingPo->id, "_packing_po", (object) $packingPo->getRawOriginal());

                $packingPo->delete();
            }

            // Proses Gudang Stok (Menggunakan Model GudangStok)
            $deleteGudangStok = OutputGudangStok::whereIn("kode_numbering", $kodeNumbering)->get();
            $undoGudangStokArray = [];

            foreach ($deleteGudangStok as $gudangStok) {
                $undoGudangStokArray[] = [
                    'kode_numbering'      => $gudangStok->kode_numbering,
                    'output_id'           => $gudangStok->output_id,
                    'so_det_id'           => $gudangStok->so_det_id,
                    'reject_out_id'       => $gudangStok->reject_out_id,
                    'packing_po_id'       => $gudangStok->packing_po_id,
                    'type'                => $gudangStok->type,
                    'created_by'          => $gudangStok->created_by,
                    'created_by_username' => $gudangStok->created_by_username,
                    'created_by_line'     => $gudangStok->created_by_line,
                    'created_at'          => $gudangStok->created_at,
                    'updated_at'          => $gudangStok->updated_at,
                    'undo_by_nds'         => Auth::user()->id,
                    'undo_at'             => Carbon::now()
                ];

                $this->saveModifyLog("packing_po_delete", "delete", "output_gudang_stok", $gudangStok->id, "_packing_po", (object) $gudangStok->getRawOriginal());

                $gudangStok->delete();
            }

            // Insert log undo jika array tidak kosong
            if (!empty($undoPackingPoArray)) {
                $this->insertUndoRows("packing_po_delete", "output_undo_packing_po", "_packing_po", $undoPackingPoArray);
            }

            if (!empty($undoGudangStokArray)) {
                $this->insertUndoRows("packing_po_delete", "output_undo_gudang_stok", "_packing_po", $undoGudangStokArray);
            }

            // Commit seluruh perubahan jika semua proses sukses
            DB::connection("mysql_sb")->commit();

            return [
                "status" => 200,
                "message" => "Packing PO berhasil dihapus"
            ];

        } catch (\Exception $e) {
            // Rollback semua query jika terjadi kesalahan/error
            DB::connection("mysql_sb")->rollBack();

            // Optional: Log pesan error untuk pemeliharaan
            Log::error("Error pada modifyPackingPoDelete: " . $e->getMessage());

            return [
                "status" => 500,
                "message" => "Terjadi kesalahan saat menghapus Packing PO: " . $e->getMessage()
            ];
        }
    }

    // Check Output vs Master Plan
    public function checkOutputMasterPlan() {
        $lines = DB::connection("mysql_sb")->table("userpassword")
            ->select('line_id', 'username')
            ->where('Groupp', 'SEWING')
            ->whereRaw("(Locked != 1 OR Locked IS NULL)")
            ->orderBy('line_id', 'asc')
            ->get();

        return view("sewing.tools.check-output-master-plan", [
            "lines"   => $lines,
            "page"    => "dashboard-sewing-eff",
        ]);
    }

    /**
     * Daftar sumber output yang dicek terhadap master plan.
     *
     * line_from:
     *  - 'user'            : created_by berisi id user_sb_wip (output sewing)
     *  - 'created_by'      : created_by langsung berisi username line (output finishing)
     *  - 'created_by_line' : created_by_line berisi username line (output packing po)
     *  - 'sewing_line'     : line diambil dari master_plan.sewing_line, bukan dari pembuat output.
     *                        Dipakai untuk output packing, karena line pembuatnya adalah line
     *                        packing yang memang berbeda dari line sewing pada plan. Efeknya
     *                        pengecekan line dilewati untuk sumber ini.
     *  - 'reject_in'       : sama seperti 'sewing_line', tapi fallback line dari line_id (output_reject_in).
     *                        Reject in packing / finishing proses dicatat oleh line yang berbeda dari
     *                        line sewing, jadi yang dicek hanya WS / warna.
     *
     * Secondary in/out & defect in/out tidak dimasukkan karena master plan & so_det-nya
     * mengikuti output_rfts / output_defects asal yang sudah dicek di sini.
     */
    private function missMasterPlanSources(): array {
        return [
            'RFT'            => ['table' => 'output_rfts',            'line_from' => 'user'],
            'Defect'         => ['table' => 'output_defects',         'line_from' => 'user'],
            'Reject'         => ['table' => 'output_rejects',         'line_from' => 'user'],
            'Finishing'      => ['table' => 'output_check_finishing', 'line_from' => 'created_by'],
            'Packing RFT'    => ['table' => 'output_rfts_packing',    'line_from' => 'sewing_line'],
            'Packing Defect' => ['table' => 'output_defects_packing', 'line_from' => 'sewing_line'],
            'Packing Reject' => ['table' => 'output_rejects_packing', 'line_from' => 'sewing_line'],
            'Reject In'      => ['table' => 'output_reject_in',       'line_from' => 'reject_in'],
            'Packing PO'     => ['table' => 'output_rfts_packing_po', 'line_from' => 'created_by_line'],

        ];
    }

    private function buildMissMasterPlanSql(string $dateFrom, string $dateTo, string $lineFilter): string {
        $outerSelect = "
                '{TIPE}' AS tipe,
                output.kode_numbering,
                output.id,
                output.line,
                output.tgl_plan,
                output.actual_color          AS color,
                output.actual_act_costing_id AS actual_act_costing_id,
                output.size,
                output.dest,
                ac_actual.kpno  AS ws_actual,
                ac_plan.kpno    AS ws_plan,
                output.plan_color,
                output.plan_line,
                actual.id       AS correct_plan_id,
                ac_correct.kpno AS ws_correct,
                actual.color    AS color_correct
        ";

        $unions = [];

        foreach ($this->missMasterPlanSources() as $tipe => $source) {
            $table = $source['table'];

            if ($source['line_from'] == 'user') {
                $lineJoin = "LEFT JOIN user_sb_wip   ON user_sb_wip.id         = $table.created_by
                LEFT JOIN userpassword  ON userpassword.line_id   = user_sb_wip.line_id";

                $lineSelect = "userpassword.username";
            } else if ($source['line_from'] == 'sewing_line') {
                $lineJoin   = "LEFT JOIN userpassword  ON userpassword.username  = $table.created_by";

                // Line diambil dari plan yang terpasang; fallback ke line pembuat output
                // hanya jika output belum punya master plan sama sekali.
                $lineSelect = "COALESCE(master_plan.sewing_line, userpassword.username, $table.created_by)";
            } else if ($source['line_from'] == 'reject_in') {
                $lineJoin   = "LEFT JOIN userpassword  ON userpassword.line_id   = $table.line_id";
                $lineSelect = "COALESCE(master_plan.sewing_line, userpassword.username)";
            } else {
                $lineColumn = $source['line_from'] == 'created_by_line' ? 'created_by_line' : 'created_by';

                $lineJoin   = "LEFT JOIN userpassword  ON userpassword.username  = $table.$lineColumn";
                $lineSelect = "COALESCE(userpassword.username, $table.$lineColumn)";
            }

            $unions[] = "
                SELECT " . str_replace("{TIPE}", $tipe, $outerSelect) . "
                FROM (
                    SELECT
                        $table.id,
                        $table.kode_numbering,
                        master_plan.id                                      AS plan_id,
                        master_plan.color                                   AS plan_color,
                        master_plan.sewing_line                             AS plan_line,
                        master_plan.id_ws                                   AS plan_act_costing_id,
                        TRIM(so_det.color)                                  AS actual_color,
                        act_costing.id                                      AS actual_act_costing_id,
                        so_det.size,
                        so_det.dest,
                        $lineSelect                                         AS line,
                        COALESCE(master_plan.tgl_plan, DATE($table.updated_at)) AS tgl_plan
                    FROM $table
                    $lineJoin
                    LEFT JOIN so_det        ON so_det.id              = $table.so_det_id
                    LEFT JOIN so            ON so.id                  = so_det.id_so
                    LEFT JOIN act_costing   ON act_costing.id         = so.id_cost
                    LEFT JOIN master_plan   ON master_plan.id         = $table.master_plan_id
                    WHERE $table.updated_at BETWEEN '$dateFrom 00:00:00' AND '$dateTo 23:59:59'
                        AND (master_plan.id_ws != act_costing.id OR master_plan.color != TRIM(so_det.color) OR master_plan.sewing_line != $lineSelect OR master_plan.id IS NULL)
                        AND (master_plan.cancel IS NULL OR master_plan.cancel != 'Y')
                        $lineFilter
                    GROUP BY $table.id
                ) output
                LEFT JOIN master_plan actual ON actual.id_ws = output.actual_act_costing_id AND actual.color = output.actual_color AND actual.sewing_line = output.line AND actual.tgl_plan = output.tgl_plan AND (actual.cancel IS NULL OR actual.cancel != 'Y')
                LEFT JOIN act_costing ac_actual  ON ac_actual.id  = output.actual_act_costing_id
                LEFT JOIN act_costing ac_plan    ON ac_plan.id    = output.plan_act_costing_id
                LEFT JOIN act_costing ac_correct ON ac_correct.id = actual.id_ws
                WHERE actual.id IS NULL OR output.plan_id IS NULL OR actual.id != output.plan_id
                GROUP BY output.id
            ";
        }

        return implode(" UNION ALL ", $unions);
    }

    public function checkOutputMasterPlanList(Request $request) {
        $dateFrom   = $request->date_from ?? date("Y-m-d", strtotime("-30 days"));
        $dateTo     = $request->date_to   ?? date("Y-m-d");
        $lineFilter = $request->line ? "AND userpassword.username = '" . addslashes($request->line) . "'" : "";

        $data = collect(DB::connection("mysql_sb")->select($this->buildMissMasterPlanSql($dateFrom, $dateTo, $lineFilter)));

        return DataTables::of($data)
            ->addColumn('keterangan', function ($row) {
                if (!$row->ws_plan && !$row->plan_color) {
                    return '<span class="badge bg-secondary">Tidak ada plan</span>';
                }
                if ($row->correct_plan_id) {
                    return '<span class="badge bg-warning text-dark">Plan tidak sesuai</span>';
                }
                return '<span class="badge bg-danger">Tidak ada plan yang cocok</span>';
            })
            ->rawColumns(['keterangan'])
            ->make(true);
    }

    public function fixOutputMasterPlan(Request $request) {
        ini_set('max_execution_time', 3600);

        $dateFrom   = $request->date_from ?? date("Y-m-d", strtotime("-30 days"));
        $dateTo     = $request->date_to   ?? date("Y-m-d");
        $lineFilter = $request->line ? "AND userpassword.username = '" . addslashes($request->line) . "'" : "";

        $sources    = $this->missMasterPlanSources();
        $data       = collect(DB::connection("mysql_sb")->select($this->buildMissMasterPlanSql($dateFrom, $dateTo, $lineFilter)));

        if ($data->count() < 1) {
            return array(
                'status'  => 400,
                'message' => 'Tidak ada data yang perlu diperbaiki.',
            );
        }

        $fixed   = 0;
        $created = 0;
        $failed  = 0;
        $logs    = [];

        // Cache new plans created in this run to avoid duplicates: key = id_ws_color_line_tglplan
        $newPlanCache = [];

        foreach ($data as $row) {
            $targetPlanId  = null;
            $planAction    = null;

            if ($row->correct_plan_id) {
                // Correct plan already exists — just point to it
                $targetPlanId = $row->correct_plan_id;
                $planAction   = 'use_existing';
            } else if (!$row->actual_act_costing_id || !$row->color || !$row->line || !$row->tgl_plan) {
                // so_det / line output tidak ditemukan — jangan buat master plan dengan WS / warna / line kosong
                $failed++;
                $logs[] = [
                    'status'    => 'failed',
                    'tipe'      => $row->tipe,
                    'output_id' => $row->id,
                    'line'      => $row->line,
                    'tgl_plan'  => $row->tgl_plan,
                    'reason'    => 'WS / warna / line output tidak ditemukan',
                ];

                continue;
            } else {
                // Try to find or create a plan for actual ws+color+line+date
                $cacheKey = $row->actual_act_costing_id . '|' . $row->color . '|' . $row->line . '|' . $row->tgl_plan;

                if (isset($newPlanCache[$cacheKey])) {
                    $targetPlanId = $newPlanCache[$cacheKey];
                    $planAction   = 'use_cached';
                } else {
                    // Check if an active plan already exists (possibly created by a previous fix run)
                    $existing = DB::connection("mysql_sb")->table("master_plan")
                        ->where("id_ws",       $row->actual_act_costing_id)
                        ->where("color",       $row->color)
                        ->where("sewing_line", $row->line)
                        ->where("tgl_plan",    $row->tgl_plan)
                        ->where("cancel",      "N")
                        ->first();

                    if ($existing) {
                        $targetPlanId = $existing->id;
                        $planAction   = 'use_existing';
                    } else {
                        // Create a new master_plan with jam_kerja = 0
                        $newPlan = MasterPlan::create([
                            "id_plan"      => str_replace("-", "", $row->tgl_plan),
                            "id_ws"        => $row->actual_act_costing_id,
                            "color"        => $row->color,
                            "sewing_line"  => $row->line,
                            "tgl_plan"     => $row->tgl_plan,
                            "tgl_input"    => Carbon::now(),
                            "jam_kerja"    => 0,
                            "smv"          => 0,
                            "man_power"    => 0,
                            "plan_target"  => 0,
                            "target_effy"  => 0,
                            "create_by"    => Auth::user()->username,
                            "cancel"       => "N",
                        ]);

                        if ($newPlan) {
                            $targetPlanId = $newPlan->id;
                            $planAction   = 'created_new';
                            $newPlanCache[$cacheKey] = $newPlan->id;
                            $created++;
                        }
                    }

                    if ($targetPlanId) {
                        $newPlanCache[$cacheKey] = $targetPlanId;
                    }
                }
            }

            if ($targetPlanId) {
                $outputTable = $sources[$row->tipe]['table'] ?? null;

                if (!$outputTable) {
                    $failed++;
                    $logs[] = [
                        'status'    => 'failed',
                        'tipe'      => $row->tipe,
                        'output_id' => $row->id,
                        'reason'    => 'tipe output tidak dikenali',
                    ];

                    continue;
                }

                $updated = DB::connection("mysql_sb")->table($outputTable)
                    ->where('id', $row->id)
                    ->update([
                        'master_plan_id' => $targetPlanId,
                        'updated_at'     => DB::raw('updated_at'),
                    ]);

                if ($updated) {
                    $fixed++;
                    $logs[] = [
                        'status'          => 'fixed',
                        'tipe'            => $row->tipe,
                        'output_id'       => $row->id,
                        'line'            => $row->line,
                        'tgl_plan'        => $row->tgl_plan,
                        'ws_actual'       => $row->ws_actual,
                        'color'           => $row->color,
                        'ws_plan_lama'    => $row->ws_plan   ?? '-',
                        'color_plan_lama' => $row->plan_color ?? '-',
                        'master_plan_id_baru' => $targetPlanId,
                        'plan_action'     => $planAction,
                        'fixed_by'        => Auth::user()->username,
                        'fixed_at'        => Carbon::now()->toDateTimeString(),
                    ];
                } else {
                    $failed++;
                    $logs[] = [
                        'status'    => 'failed',
                        'tipe'      => $row->tipe,
                        'output_id' => $row->id,
                        'reason'    => 'update query returned 0 rows',
                    ];
                }
            } else {
                $failed++;
                $logs[] = [
                    'status'    => 'failed',
                    'tipe'      => $row->tipe,
                    'output_id' => $row->id,
                    'line'      => $row->line,
                    'tgl_plan'  => $row->tgl_plan,
                    'ws_actual' => $row->ws_actual,
                    'color'     => $row->color,
                    'reason'    => 'no target plan id resolved',
                ];
            }
        }

        Log::channel('daily')->info('fixOutputMasterPlan', [
            'executed_by' => Auth::user()->username,
            'date_from'   => $dateFrom,
            'date_to'     => $dateTo,
            'line_filter' => $request->line ?? 'all',
            'summary'     => ['fixed' => $fixed, 'created' => $created, 'failed' => $failed],
            'detail'      => $logs,
        ]);

        return array(
            'status'  => 200,
            'message' => "Fix selesai.<br><b>$fixed</b> output berhasil diperbaiki &mdash; <b>$created</b> master plan baru dibuat &mdash; <b>$failed</b> output gagal.",
        );
    }

    public function getMasterPlanNullGambar()
    {
        $data = MasterPlan::whereNull('gambar')
            ->orWhere('gambar', '')
            ->get();

        return array(
            'status' => 200,
            'data' => $data,
            'total' => $data->count(),
        );
    }

    public function updateMasterPlanGambar()
    {
        $affected = DB::connection('mysql_sb')->update("
            UPDATE master_plan
            LEFT JOIN (
                SELECT id_ws, gambar FROM master_plan
                WHERE gambar IS NOT NULL AND gambar != ''
                GROUP BY id_ws
            ) mp ON mp.id_ws = master_plan.id_ws
            SET master_plan.gambar = mp.gambar
            WHERE master_plan.gambar IS NULL OR master_plan.gambar = ''
        ");

        return array(
            'status' => 200,
            'message' => $affected . ' data master plan berhasil diupdate gambar.',
            'additional' => [],
        );
    }
}
