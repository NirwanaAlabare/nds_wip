<?php

namespace App\Http\Controllers\General;

use App\Http\Controllers\Controller;
use App\Models\User;
use Carbon\Carbon;
use Yajra\DataTables\Facades\DataTables;
use App\Models\Marker\Marker;
use App\Models\Marker\MarkerDetail;
use App\Models\Part\Part;
use App\Models\Part\PartDetail;
use App\Models\Part\PartDetailItem;
use App\Models\Cutting\CutPlanOutput;
use App\Models\Stocker\StockerAdditional;
use App\Models\Cutting\Piping;
use App\Models\Cutting\MasterPiping;
use App\Models\Cutting\PipingProcess;
use App\Models\Cutting\FormCutInput;
use App\Models\Cutting\FormCutInputDetail;
use App\Models\Cutting\FormCutPiece;
use App\Models\Cutting\FormCutPieceDetail;
use App\Models\Cutting\FormCutReject;
use App\Models\Cutting\ScannedItem;
use App\Models\Cutting\PenerimaanCutting;
use App\Models\Stocker\Stocker;
use App\Models\Dc\LoadingLinePlan;
use App\Models\SignalBit\MasterPlan;
use App\Models\SignalBit\DefectInOut;
use App\Models\SignalBit\RejectIn;
use App\Models\Hris\MasterEmployee;
use App\Services\GeneralService;
use App\Services\CuttingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use \avadim\FastExcelLaravel\Excel as FastExcel;
use PDF;

class GeneralController extends Controller
{
    public function getNoFormCutSelect(Request $request) {
        $search = $request->q;
        $page = $request->page && $request->page > 0 ? intval($request->page) : 1;
        $perPage = 20;

        // Stored procedure generate_form_cut_output hanya menangani form cut normal
        $formCuts = FormCutInput::select("form_cut_input.id", "form_cut_input.no_form", "form_cut_input.status")->
            whereRaw("form_cut_input.updated_at >= CONCAT(CURDATE() - INTERVAL 6 MONTH, ' 00:00:00')")->
            when($search, function ($query) use ($search) {
                $query->where("form_cut_input.no_form", "like", "%".$search."%");
            })->
            orderBy("form_cut_input.updated_at", "desc")->
            paginate($perPage, ["*"], "page", $page);

        return response()->json([
            "items" => $formCuts->map(function ($formCut) {
                return [
                    "id" => $formCut->id,
                    "text" => $formCut->no_form,
                ];
            }),
            "more_pages" => $formCuts->hasMorePages(),
        ]);
    }

    public function getNoFormCut(Request $request)
    {
        // Get No. Form Cutting List
        $formCuts = collect(
            DB::select("
                    SELECT id as form_cut_id, no_form, updated_at, 'normal' AS type
                    FROM form_cut_input
                    WHERE updated_at >= CONCAT(CURDATE() - INTERVAL 6 MONTH, ' 00:00:00')

                UNION ALL

                    SELECT id as form_cut_id, no_form, updated_at, 'reject' AS type
                    FROM form_cut_reject
                    WHERE updated_at >= CONCAT(CURDATE() - INTERVAL 6 MONTH, ' 00:00:00')

                UNION ALL

                    SELECT id as form_cut_id, no_form, updated_at, 'piece' AS type
                    FROM form_cut_piece
                    WHERE updated_at >= CONCAT(CURDATE() - INTERVAL 6 MONTH, ' 00:00:00')
                ORDER BY
                    updated_at ASC
            "));

        return $formCuts ? json_encode($formCuts) : null;
    }

    public function getNoFormCutAllSelect(Request $request)
    {
        // Get No. Form Cutting List (normal, reject, piece) for select2 (server side)
        $search = $request->q;
        $page = $request->page && $request->page > 0 ? intval($request->page) : 1;
        $perPage = 20;

        // Wajib mengetik dulu, data terlalu banyak untuk ditampilkan semua
        if (!$search) {
            return response()->json([
                "items" => [],
                "more_pages" => false,
            ]);
        }

        $formNormal = DB::table("form_cut_input")->
            selectRaw("id as form_cut_id, no_form, updated_at, 'normal' AS type")->
            whereRaw("updated_at >= CONCAT(CURDATE() - INTERVAL 6 MONTH, ' 00:00:00')")->
            where("no_form", "like", "%".$search."%");

        $formReject = DB::table("form_cut_reject")->
            selectRaw("id as form_cut_id, no_form, updated_at, 'reject' AS type")->
            whereRaw("updated_at >= CONCAT(CURDATE() - INTERVAL 6 MONTH, ' 00:00:00')")->
            where("no_form", "like", "%".$search."%");

        $formPiece = DB::table("form_cut_piece")->
            selectRaw("id as form_cut_id, no_form, updated_at, 'piece' AS type")->
            whereRaw("updated_at >= CONCAT(CURDATE() - INTERVAL 6 MONTH, ' 00:00:00')")->
            where("no_form", "like", "%".$search."%");

        $formCuts = DB::query()->
            fromSub($formNormal->unionAll($formReject)->unionAll($formPiece), "forms")->
            orderBy("updated_at", "desc")->
            paginate($perPage, ["*"], "page", $page);

        return response()->json([
            "items" => $formCuts->map(function ($formCut) {
                return [
                    "id" => $formCut->form_cut_id,
                    "text" => $formCut->no_form,
                    "type" => $formCut->type,
                ];
            }),
            "more_pages" => $formCuts->hasMorePages(),
        ]);
    }

    public function getFormGroup(Request $request)
    {
        // Get Form's Grouping List
        $formType = 'stocker_input.form_cut_id';
        switch ($request->form_type) {
            case 'reject' :
                $formType = 'stocker_input.form_reject_id';
                break;
            case 'piece' :
                $formType = 'stocker_input.form_piece_id';
                break;
            default :
                $formType = 'stocker_input.form_cut_id';
                break;
        }

        $groups = Stocker::selectRaw($formType.' form_cut_id, stocker_input.group_stocker, stocker_input.shade')
            ->whereRaw('DATE(stocker_input.updated_at) between DATE_SUB(CURDATE(), INTERVAL 6 MONTH) AND CURDATE()')
            ->whereRaw($formType.' = "'.$request->form_cut_id.'"')
            ->groupByRaw($formType.', stocker_input.group_stocker, stocker_input.shade')
            ->orderBy('stocker_input.group_stocker', 'asc')
            ->get();

        return $groups ? json_encode($groups) : null;
    }

    public function getFormSize(Request $request)
    {
        // Get Form's Stocker Size List (opsional per group)
        $formType = 'stocker_input.form_cut_id';
        switch ($request->form_type) {
            case 'reject' :
                $formType = 'stocker_input.form_reject_id';
                break;
            case 'piece' :
                $formType = 'stocker_input.form_piece_id';
                break;
            default :
                $formType = 'stocker_input.form_cut_id';
                break;
        }

        $sizes = Stocker::selectRaw('stocker_input.so_det_id, COALESCE(master_sb_ws.size, stocker_input.size) size, master_sb_ws.dest')
            ->leftJoin("master_sb_ws", "master_sb_ws.id_so_det", "=", "stocker_input.so_det_id")
            ->whereRaw('DATE(stocker_input.updated_at) between DATE_SUB(CURDATE(), INTERVAL 6 MONTH) AND CURDATE()')
            ->where($formType, $request->form_cut_id)
            ->when($request->form_group, function ($query) use ($request) {
                $query->where('stocker_input.group_stocker', $request->form_group);
            })
            ->groupBy('stocker_input.so_det_id')
            ->orderBy('stocker_input.so_det_id', 'asc')
            ->get();

        return response()->json($sizes);
    }

    public function getFormStocker(Request $request)
    {
        // Get Form's Stocker

        // Define current form cut type (different table)
        $formType = 'stocker_input.form_cut_id';
        switch ($request->form_type) {
            case 'reject' :
                $formType = 'stocker_input.form_reject_id';
                break;
            case 'piece' :
                $formType = 'stocker_input.form_piece_id';
                break;
            default :
                $formType = 'stocker_input.form_cut_id';
                break;
        }

        // Stocker Query
        $stockers = Stocker::selectRaw('GROUP_CONCAT(stocker_input.id) stocker_ids, '.$formType.' form_cut_id, stocker_input.group_stocker, COALESCE(master_sb_ws.size, stocker_input.size) size, stocker_input.ratio, GROUP_CONCAT(stocker_input.id_qr_stocker) id_qr_stocker')
            ->leftJoin("master_sb_ws", "master_sb_ws.id_so_det", "=", "stocker_input.so_det_id")
            ->whereRaw('DATE(stocker_input.updated_at) between DATE_SUB(CURDATE(), INTERVAL 6 MONTH) AND CURDATE()')
            ->whereRaw($formType.' = "'.$request->form_cut_id.'"')
            ->where('stocker_input.group_stocker', $request->form_group)
            ->groupByRaw($formType.', stocker_input.group_stocker, stocker_input.so_det_id, stocker_input.ratio')
            ->orderBy('stocker_input.so_det_id', 'asc')
            ->get();

        return $stockers ? json_encode($stockers) : null;
    }

    public function getFormStockerSelect(Request $request)
    {
        // Get Form's Stocker for select2 (server side)
        $search = $request->q;
        $page = $request->page && $request->page > 0 ? intval($request->page) : 1;
        $perPage = 20;

        // Wajib mengetik dulu, data terlalu banyak untuk ditampilkan semua
        if (!$search) {
            return response()->json([
                "items" => [],
                "more_pages" => false,
            ]);
        }

        // Define current form cut type (different table)
        $formType = 'stocker_input.form_cut_id';
        switch ($request->form_type) {
            case 'reject' :
                $formType = 'stocker_input.form_reject_id';
                break;
            case 'piece' :
                $formType = 'stocker_input.form_piece_id';
                break;
            default :
                $formType = 'stocker_input.form_cut_id';
                break;
        }

        // Stocker Query (search pakai HAVING agar stocker_ids dalam satu grup tetap utuh)
        $stockers = Stocker::selectRaw('GROUP_CONCAT(stocker_input.id) stocker_ids, '.$formType.' form_cut_id, stocker_input.group_stocker, COALESCE(master_sb_ws.size, stocker_input.size) size, stocker_input.ratio, GROUP_CONCAT(stocker_input.id_qr_stocker) id_qr_stocker')
            ->leftJoin("master_sb_ws", "master_sb_ws.id_so_det", "=", "stocker_input.so_det_id")
            ->whereRaw('DATE(stocker_input.updated_at) between DATE_SUB(CURDATE(), INTERVAL 6 MONTH) AND CURDATE()')
            ->where($formType, $request->form_cut_id)
            ->where('stocker_input.group_stocker', $request->form_group)
            ->when($request->form_size, function ($query) use ($request) {
                $query->whereIn('stocker_input.so_det_id', (array) $request->form_size);
            })
            ->groupByRaw($formType.', stocker_input.group_stocker, stocker_input.so_det_id, stocker_input.ratio')
            ->when($search, function ($query) use ($search) {
                $query->havingRaw('id_qr_stocker LIKE ? OR size LIKE ?', ["%".$search."%", "%".$search."%"]);
            })
            ->orderBy('stocker_input.so_det_id', 'asc')
            ->paginate($perPage, ["*"], "page", $page);

        return response()->json([
            "items" => $stockers->map(function ($stocker) {
                return [
                    "id" => $stocker->stocker_ids,
                    "text" => $stocker->id_qr_stocker." || Size '".$stocker->size."' || Ratio ".($stocker->ratio ? $stocker->ratio : null),
                ];
            }),
            "more_pages" => $stockers->hasMorePages(),
        ]);
    }

    public function getBuyers(Request $request)
    {
        // Get Buyer List (From mastersupplier SB)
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

        return $buyers ? $buyers : null;
    }

    public function getPos(Request $request) {
        // Get Inserted PO by PPIC on Costing, Color and Size (For Packing Line)
        $pos = DB::table("ppic_master_so")->selectRaw("
                ppic_master_so.id,
                ppic_master_so.po as po
            ")
            ->leftJoin('signalbit_erp.so_det', 'so_det.id', '=', 'ppic_master_so.id_so_det')
            ->leftJoin('signalbit_erp.so', 'so.id', '=', 'so_det.id_so')
            ->leftJoin('signalbit_erp.act_costing', 'act_costing.id', '=', 'so.id_cost')
            ->leftJoin('signalbit_erp.mastersupplier', 'mastersupplier.id_supplier', '=', 'act_costing.id_buyer')
            ->leftJoin('signalbit_erp.master_size_new', 'master_size_new.size', '=', 'so_det.size')
            ->leftJoin('signalbit_erp.masterproduct', 'masterproduct.id', '=', 'act_costing.id_product')
            ->where('so_det.cancel', '!=', 'Y')
            ->where('act_costing.id', $request->act_costing_id)
            ->where('so_det.color', $request->color)
            ->where('so_det.id', $request->so_det_id)
            ->groupBy('ppic_master_so.id')
            ->get();

        $pos->push((object)[
            'id' => null,
            'po' => 'GUDANG_STOK',
        ]);

        return $pos ? $pos : null;
    }

    public function getOrders(Request $request)
    {
        // Get Costing List (From act_costing SB) by Buyer
        $orders = DB::select("select id_act_cost, ws from master_sb_ws left join signalbit_erp.act_costing on act_costing.id = master_sb_ws.id_act_cost where buyer = '" . $request->buyer . "' and tgl_kirim >= DATE_SUB( CURRENT_DATE, INTERVAL 1 YEAR ) and act_costing.close_order = 'N' group by id_act_cost");

        return $orders ? $orders : null;
    }

    public function getOrderInfo(Request $request)
    {
        // Get Costing Detail by Costing ID
        $order = DB::connection('mysql_sb')->
            table('act_costing')->
            selectRaw('
                act_costing.id,
                act_costing.id_buyer,
                act_costing.kpno,
                act_costing.styleno,
                act_costing.qty order_qty,
                mastersupplier.supplier buyer,
                GROUP_CONCAT(DISTINCT so_det.color SEPARATOR ", ") colors
            ')->
            leftJoin('mastersupplier', 'mastersupplier.Id_Supplier', '=', 'act_costing.id_buyer')->
            leftJoin('so', 'so.id_cost', '=', 'act_costing.id')->
            leftJoin('so_det', 'so_det.id_so', '=', 'so.id')->
            where('act_costing.id', $request->act_costing_id)->
            groupBy('act_costing.id')->
            first();

        return json_encode($order);
    }

    public function getColors(Request $request)
    {
        // Get Color List (From so_det group by color SB) by Costing
        $colors = DB::connection("mysql_sb")->select("select color from so_det left join so on so.id = so_det.id_so left join act_costing on act_costing.id = so.id_cost where act_costing.id = '" . $request->act_costing_id . "' group by color");

        return $colors ? $colors : null;
    }

    public function getColorList(Request $request)
    {
        // Get Color List by Costing ID
        $colors = DB::connection('mysql_sb')->select("
            select sd.color from so_det sd
            inner join so on sd.id_so = so.id
            inner join act_costing ac on so.id_cost = ac.id
            where ac.id = '" . $request->act_costing_id . "' and sd.cancel = 'N'
            group by sd.color");

        return $colors ? $colors : null;
    }

    public function getSizes(Request $request) {
        // Get Size List (From so_det group by id SB) by Costing & Color
        $sizes = DB::connection("mysql_sb")->table("so_det")->selectRaw("
                so_det.id as so_det_id,
                act_costing.kpno no_ws,
                so_det.color,
                so_det.size,
                so_det.dest,
                (CASE WHEN so_det.dest IS NOT NULL AND so_det.dest != '-' THEN CONCAT(so_det.size, ' - ', so_det.dest) ELSE so_det.size END) size_dest
            ")->
            leftJoin("so", "so.id", "=", "so_det.id_so")->
            leftJoin("act_costing", "act_costing.id", "=", "so.id_cost")->
            leftJoin("master_size_new", "master_size_new.size", "=", "so_det.size")->
            where("act_costing.id", $request->act_costing_id)->
            where("so_det.color", $request->color)->
            groupBy("so_det.id")->
            orderBy("master_size_new.urutan")->
            get();

        return $sizes ? $sizes : null;
    }

    public function getSizeList(Request $request)
    {
        // Get Size List by Costing ID, Color (with additional size_list or marker)
        $sizeQuery = DB::table("master_sb_ws")->selectRaw("
                master_sb_ws.id_so_det so_det_id,
                master_sb_ws.ws no_ws,
                master_sb_ws.color,
                master_sb_ws.size,
                master_sb_ws.dest,
                (CASE WHEN master_sb_ws.dest IS NOT NULL AND master_sb_ws.dest != '-' THEN CONCAT(master_sb_ws.size, ' - ', master_sb_ws.dest) ELSE master_sb_ws.size END) size_dest,
                master_sb_ws.qty order_qty,
                COALESCE(marker_input_detail.ratio, 0) ratio,
                COALESCE(marker_input_detail.cut_qty, 0) cut_qty
            ")->
            where("master_sb_ws.id_act_cost", $request->act_costing_id)->
            where("master_sb_ws.color", $request->color)->
            where("master_sb_ws.qty", ">", 0);
            // When there is size list filter
            // if ($request->size_list) {
            //     $sizeQuery->whereRaw("master_sb_ws.size in (".addQuotesAround(str_replace(", ", "\n", $request->size_list)).")");
            // }
            $sizeQuery->leftJoin('marker_input_detail', 'marker_input_detail.so_det_id', '=', 'master_sb_ws.id_so_det')->
            leftJoin('marker_input', 'marker_input.id', '=', 'marker_input_detail.marker_id')->
            leftJoin("master_size_new", "master_size_new.size", "=", "master_sb_ws.size");

        // When there is marker filter
        $thisMarkerDetail = MarkerDetail::where("marker_id", $request->marker_id)->count();
        if ($thisMarkerDetail > 0) {
            $sizeQuery->whereRaw("(marker_input_detail.id is null OR marker_input_detail.marker_id = '".$request->marker_id."')");
        }

        $sizes = $sizeQuery->groupBy("id_so_det")->orderBy("master_size_new.urutan")->get();

        // return Datatable
        return json_encode([
            "draw" => intval($request->input('draw')),
            "recordsTotal" => intval(count($sizes)),
            "recordsFiltered" => intval(count($sizes)),
            "data" => $sizes
        ]);
    }

    public function getPanelList(Request $request)
    {
        // Get Panel List (From masterpanel SB) by Costing and Color
        $panels = DB::connection('mysql_sb')->select("
                select nama_panel panel from
                    (select id_panel from bom_jo_item k
                        inner join so_det sd on k.id_so_det = sd.id
                        inner join so on sd.id_so = so.id
                        inner join act_costing ac on so.id_cost = ac.id
                        inner join masteritem mi on k.id_item = mi.id_gen
                        where ac.id = '" . $request->act_costing_id . "' and sd.color = '" . $request->color . "' and k.status = 'M'
                        and k.cancel = 'N' and sd.cancel = 'N' and so.cancel_h = 'N' and ac.status = 'confirm' and mi.mattype = 'F'
                        group by id_panel
                    ) a
                inner join masterpanel mp on a.id_panel = mp.id
            ");

        $html = "<option value=''>Pilih Panel</option>";

        foreach ($panels as $panel) {
            $html .= " <option value='" . $panel->panel . "'>" . $panel->panel . "</option> ";
        }

        // Return Option HTML (string)
        return $html;
    }

    public function getPanelListNew(Request $request)
    {
        // Get Panel List (From masterpanel SB) by Costing and Color
        $panels = DB::connection('mysql_sb')->select("
                select nama_panel panel from
                    (select id_panel from bom_jo_item k
                        inner join so_det sd on k.id_so_det = sd.id
                        inner join so on sd.id_so = so.id
                        inner join act_costing ac on so.id_cost = ac.id
                        inner join masteritem mi on k.id_item = mi.id_gen
                        where ac.id = '" . $request->act_costing_id . "' and sd.color = '" . $request->color . "' and k.status = 'M'
                        and k.cancel = 'N' and sd.cancel = 'N' and so.cancel_h = 'N' and ac.status = 'confirm' and mi.mattype = 'F'
                        group by id_panel
                    ) a
                inner join masterpanel mp on a.id_panel = mp.id
            ");

        return $panels;
    }

    public function getNumber(Request $request)
    {
        // Ger BOM JO consumption and qty
        $number = DB::connection('mysql_sb')->select("
                select k.cons cons_ws, k.unit unit_cons_ws, sum(sd.qty) order_qty from bom_jo_item k
                    inner join so_det sd on k.id_so_det = sd.id
                    inner join so on sd.id_so = so.id
                    inner join act_costing ac on so.id_cost = ac.id
                    inner join masteritem mi on k.id_item = mi.id_gen
                    inner join masterpanel mp on k.id_panel = mp.id
                where ac.id = '" . $request->act_costing_id . "' and sd.color = '" . $request->color . "' and mp.nama_panel ='" . $request->panel . "' and k.status = 'M'
                and k.cancel = 'N' and sd.cancel = 'N' and so.cancel_h = 'N' and ac.status = 'confirm' and mi.mattype = 'F' and (k.cons > 0 and k.unit is not null)
                group by sd.color, k.id_item, k.unit
                limit 1
            ");

        return json_encode($number ? $number[0] : null);
    }

    public function getItemByWsColorPanel(Request $request, GeneralService $generalService) {
        // Get Item List by Costing, Color and Size
        $items = $generalService->getItemByWsColorPanel($request->act_costing_ws, $request->color, $request->panel);

        return json_encode($items);
    }

    public function getCount(Request $request)
    {
        // Marker Counter
        $countMarker = Marker::where('act_costing_id', $request->act_costing_id)->where('color', $request->color)->where('panel', $request->panel)->count() + 1;

        return $countMarker ? $countMarker : 1;
    }

    // Deprecated
    public function generateUnlockToken(Request $request) {
        if ($request->id) {
            // Generate Unlock Token for specific user
            $user = User::where("type", "admin")->where("id", $request->id)->first();

            if ($user) {
                $user->unlock_token = ($user->unlock_token ? $user->id."".Carbon::now()->format('ymd')."".(intval(substr($user->unlock_token, -1))+1) : $user->id."".Carbon::now()->format('ymd')."1");
                $user->save();
            }

            return $user->unlock_token;
        } else {
            // Generate Unlock Token for all user
            $users = User::where("type", "admin")->get();

            if ($users->count() > 0) {
                foreach ($users as $user) {
                    $user->unlock_token = ($user->unlock_token ? $user->id."".Carbon::now()->format('ymd')."".(intval(substr($user->unlock_token, -1))+1) : $user->id."".Carbon::now()->format('ymd')."1");
                    $user->save();
                }
            }

            return $users;
        }
    }

    // Tools
    public function generalTools(Request $request) {
        // Costing List
        $orders = DB::table("master_sb_ws")->
            selectRaw("
                master_sb_ws.id_act_cost act_costing_id,
                master_sb_ws.ws act_costing_ws
            ")->
            groupBy("master_sb_ws.id_act_cost")->
            orderBy("master_sb_ws.id_act_cost", "desc")->
            limit(1000)->
            get();

        return view('general.tools.tools', [
            "orders" => $orders,
        ]);
    }

    // Synchronize NDS SB Detail Data
    public function updateMasterSbWs(GeneralService $generalService) {
        // Call a Service
        return $generalService->updateMasterSbWs();
    }

    // Resynchronize Detail Information on NDS Production Data
    public function updateGeneralOrder(Request $request) {
        ini_set('max_execution_time', 3600); // 1 hour

        // Get order data and join with production data
        $orderInfo = DB::table("master_sb_ws")->
            selectRaw("
                master_sb_ws.buyer buyer,
                master_sb_ws.id_act_cost act_costing_id,
                master_sb_ws.ws act_costing_ws,
                master_sb_ws.styleno style,
                master_sb_ws.color,
                GROUP_CONCAT(DISTINCT marker_input.id) as marker_ids,
                GROUP_CONCAT(DISTINCT part.id) as part_ids,
                GROUP_CONCAT(DISTINCT cutting_plan_output.id) as cutting_plan_ids,
                null as stocker_ids,
                GROUP_CONCAT(DISTINCT stocker_ws_additional.id) as stocker_ws_additional_ids,
                GROUP_CONCAT(DISTINCT master_piping.id) as master_piping_ids,
                GROUP_CONCAT(DISTINCT form_cut_piping.id) as form_cut_piping_ids,
                GROUP_CONCAT(DISTINCT form_cut_reject.id) as form_cut_reject_ids,
                GROUP_CONCAT(DISTINCT loading_line_plan.id) as loading_line_plan_ids
            ")->
            leftJoin("marker_input", function ($join) {
                $join->on("marker_input.act_costing_id", "=", "master_sb_ws.id_act_cost");
                $join->on("master_sb_ws.color", 'LIKE', DB::raw('CONCAT("%", marker_input.color, "%")'));
            })->
            leftJoin("part", function ($join) {
                $join->on("part.act_costing_id", "=", "master_sb_ws.id_act_cost");
            })->
            leftJoin("cutting_plan_output", function ($join) {
                $join->on("cutting_plan_output.id_ws", "=", "master_sb_ws.id_act_cost");
                $join->on("master_sb_ws.color", 'LIKE', DB::raw('CONCAT("%", cutting_plan_output.color, "%")'));
            })->
            leftJoin("stocker_ws_additional", function ($join) {
                $join->on("stocker_ws_additional.act_costing_id", "=", "master_sb_ws.id_act_cost");
                $join->on("master_sb_ws.color", 'LIKE', DB::raw('CONCAT("%", stocker_ws_additional.color, "%")'));
            })->
            leftJoin("master_piping", function ($join) {
                $join->on("master_piping.act_costing_id", "=", "master_sb_ws.id_act_cost");
            })->
            leftJoin("form_cut_piping", function ($join) {
                $join->on("form_cut_piping.act_costing_id", "=", "master_sb_ws.id_act_cost");
                $join->on("master_sb_ws.color", 'LIKE', DB::raw('CONCAT("%", form_cut_piping.color, "%")'));
            })->
            leftJoin("form_cut_reject", function ($join) {
                $join->on("form_cut_reject.act_costing_id", "=", "master_sb_ws.id_act_cost");
                $join->on("master_sb_ws.color", 'LIKE', DB::raw('CONCAT("%", form_cut_reject.color, "%")'));
            })->
            leftJoin("loading_line_plan", function ($join) {
                $join->on("loading_line_plan.act_costing_id", "=", "master_sb_ws.id_act_cost");
                $join->on("master_sb_ws.color", 'LIKE', DB::raw('CONCAT("%", loading_line_plan.color, "%")'));
            })->
            whereIn("master_sb_ws.id_act_cost", $request->ids)->
            groupBy("master_sb_ws.id_act_cost", "master_sb_ws.color")->
            get();

        $marker = 0;
        $part = 0;
        $cuttingPlan = 0;
        $stocker = 0;
        $stockerAdditional = 0;
        $piping = 0;
        $masterPiping = 0;
        $pipingProcess = 0;
        $formCutReject = 0;
        $loadingLinePlan = 0;
        $wipAdjustmentNds = 0;
        $wipAdjustmentSb = 0;
        foreach ($orderInfo as $oi) {
            // Update marker
            if (strlen($oi->marker_ids) > 0) {
                $updateData = Marker::whereRaw("id in (".$oi->marker_ids.")")->update([
                    "buyer" => $oi->buyer,
                    "act_costing_id" => $oi->act_costing_id,
                    "act_costing_ws" => $oi->act_costing_ws,
                    "style" => $oi->style,
                    "color" => $oi->color
                ]);

                if ($updateData) {
                    $marker++;
                }
            }

            // Update part
            if (strlen($oi->part_ids) > 0) {
                $updateData = Part::whereRaw("id in (".$oi->part_ids.")")->update([
                    "buyer" => $oi->buyer,
                    "act_costing_id" => $oi->act_costing_id,
                    "act_costing_ws" => $oi->act_costing_ws,
                    "style" => $oi->style
                ]);

                if ($updateData) {
                    $part++;
                }
            }

            // Update cutting
            if (strlen($oi->cutting_plan_ids) > 0) {
                $updateData = CutPlanOutput::whereRaw("id in (".$oi->cutting_plan_ids.")")->update([
                    "ws" => $oi->act_costing_ws,
                    "style" => $oi->style,
                    "color" => $oi->color
                ]);

                if ($updateData) {
                    $cuttingPlan++;
                }
            }

            // Update stocker
            if ($oi->act_costing_ws && $oi->color) {
                $updateData = Stocker::where("act_costing_ws", $oi->act_costing_ws)->whereRaw("'".$oi->color."' LIKE CONCAT('%', stocker_input.color, '%')")->update([
                    "act_costing_ws" => $oi->act_costing_ws,
                    "color" => $oi->color
                ]);

                if ($updateData) {
                    $stocker++;
                }
            }

            // Update stocker additional
            if (strlen($oi->stocker_ws_additional_ids) > 0) {
                $updateData = StockerAdditional::whereRaw("id in (".$oi->stocker_ws_additional_ids.")")->update([
                    "buyer" => $oi->buyer,
                    "act_costing_ws" => $oi->act_costing_ws,
                    "style" => $oi->style,
                    "color" => $oi->color
                ]);

                if ($updateData) {
                    $stockerAdditional++;
                }
            }

            // Update piping master
            if (strlen($oi->master_piping_ids) > 0) {
                $updateData = MasterPiping::whereRaw("id in (".$oi->master_piping_ids.")")->update([
                    "buyer" => $oi->buyer,
                    "act_costing_ws" => $oi->act_costing_ws,
                    "style" => $oi->style
                ]);

                if ($updateData) {
                    $masterPiping++;
                }
            }

            // Update piping
            if (strlen($oi->form_cut_piping_ids) > 0) {
                $updateData = Piping::whereRaw("id in (".$oi->form_cut_piping_ids.")")->update([
                    "act_costing_ws" => $oi->act_costing_ws,
                    "style" => $oi->style,
                    "color" => $oi->color
                ]);

                if ($updateData) {
                    $piping++;
                }
            }

            // Update form cut reject
            if (strlen($oi->form_cut_reject_ids) > 0) {
                $updateData = FormCutReject::whereRaw("id in (".$oi->form_cut_reject_ids.")")->update([
                    "buyer" => $oi->buyer,
                    "act_costing_ws" => $oi->act_costing_ws,
                    "style" => $oi->style,
                    "color" => $oi->color
                ]);

                if ($updateData) {
                    $formCutReject++;
                }
            }

            // Update loading line
            if (strlen($oi->loading_line_plan_ids) > 0) {
                $updateData = LoadingLinePlan::whereRaw("id in (".$oi->loading_line_plan_ids.")")->update([
                    "buyer" => $oi->buyer,
                    "act_costing_ws" => $oi->act_costing_ws,
                    "style" => $oi->style,
                    "color" => $oi->color
                ]);

                if ($updateData) {
                    $loadingLinePlan++;
                }
            }

            // Update wip adjustment
            if ($oi->act_costing_ws && $oi->color) {
                $otherColors = $orderInfo->where("act_costing_id", $oi->act_costing_id)->pluck("color")->filter()->reject(fn ($color) => $color === $oi->color);

                // laravel_nds
                $wipAdjustmentNds += $this->updateWipAdjustment("mysql", $oi, $otherColors);

                // signalbit_erp
                $wipAdjustmentSb += $this->updateWipAdjustment("mysql_sb", $oi, $otherColors);
            }
        }

        return array(
            'status' => 200,
            'message' => 'Berhasil memperbarui '.$marker.' data marker <br> Berhasil memperbarui '.$part.' data part <br> Berhasil memperbarui '.$cuttingPlan.' data cutting plan <br> Berhasil memperbarui '.$stocker.' data stocker <br> Berhasil memperbarui '.$stockerAdditional.' data stocker additional <br> Berhasil memperbarui '.$piping.' data piping <br> Berhasil memperbarui '.$masterPiping.' data master piping <br> Berhasil memperbarui '.$pipingProcess.' data piping process <br> Berhasil memperbarui '.$formCutReject.' data form cut reject <br> Berhasil memperbarui '.$loadingLinePlan.' data loading line plan <br> Berhasil memperbarui '.$wipAdjustmentNds.' data wip adjustment NDS <br> Berhasil memperbarui '.$wipAdjustmentSb.' data wip adjustment SB',
        );
    }

    // Update buyer, style & color on wip_adjustment (no act_costing_id there, so it's matched by ws & color)
    private function updateWipAdjustment($connection, $order, $otherColors)
    {
        return DB::connection($connection)->table("wip_adjustment")->
            where("no_ws", $order->act_costing_ws)->
            where(function ($query) use ($order, $otherColors) {
                $query->where("color", $order->color)->
                    orWhere(function ($query) use ($order, $otherColors) {
                        $query->where("color", "!=", "")->whereRaw("? LIKE CONCAT('%', color, '%')", [$order->color]);

                        // Skip when the color also fits another color of the same ws (ex : BLUE & NAVY BLUE)
                        foreach ($otherColors as $otherColor) {
                            $query->whereRaw("? NOT LIKE CONCAT('%', color, '%')", [$otherColor]);
                        }
                    });
            })->
            update([
                "buyer" => $order->buyer,
                "style" => $order->style,
                "color" => $order->color
            ]);
    }

    // Get NDS Production Color List Data
    public function getGeneralOrderColorFrom(Request $request) {
        $id = $request->id;

        // Filter by Costing ID on various table
        $msbFilter = "";
        $ndsFilter = "";
        $idWsFilter = "";
        if ($id > 0) {
            $msbFilter = " WHERE id_act_cost = ".$id." ";
            $ndsFilter = " WHERE act_costing_id = ".$id." ";
            $idWsFilter = " WHERE id_ws = ".$id." ";
        }

        // Color List
        $colors = DB::table('master_sb_ws as m')
            ->selectRaw("
                m.buyer AS buyer,
                m.id_act_cost AS act_costing_id,
                m.ws AS act_costing_ws,
                m.styleno AS style,
                colors.colors AS colors
            ")
            ->leftJoin(DB::raw("
                (
                    SELECT
                        act_costing_id,
                        GROUP_CONCAT(DISTINCT color ORDER BY color SEPARATOR ', ') AS colors
                    FROM (
                        SELECT id_act_cost AS act_costing_id, color FROM master_sb_ws ".$msbFilter."
                        UNION ALL
                        SELECT act_costing_id, color FROM marker_input ".$ndsFilter."
                        UNION ALL
                        SELECT id_ws, color FROM cutting_plan_output ".$idWsFilter."
                        UNION ALL
                        SELECT master_sb_ws.id_act_cost as act_costing_id, stocker_input.color FROM stocker_input left join master_sb_ws on stocker_input.act_costing_ws = master_sb_ws.ws ".$msbFilter."
                        UNION ALL
                        SELECT act_costing_id, color FROM stocker_ws_additional ".$ndsFilter."
                        UNION ALL
                        SELECT act_costing_id, color FROM form_cut_piping ".$ndsFilter."
                        UNION ALL
                        SELECT act_costing_id, color FROM form_cut_reject ".$ndsFilter."
                        UNION ALL
                        SELECT act_costing_id, color FROM loading_line_plan ".$ndsFilter."
                    ) all_colors
                    WHERE color IS NOT NULL
                    GROUP BY act_costing_id
                ) colors
            "), 'colors.act_costing_id', '=', 'm.id_act_cost')
            ->where('m.id_act_cost', $id)
            ->groupBy('m.id_act_cost')
            ->get();

        return response()->json($colors);
    }

    // Get Color List (for target)
    public function getGeneralOrderColorTo(Request $request) {
        $colors = DB::table('master_sb_ws as m')
            ->selectRaw("
                m.buyer AS buyer,
                m.id_act_cost AS act_costing_id,
                m.ws AS act_costing_ws,
                m.styleno AS style,
                GROUP_CONCAT(DISTINCT m.color ORDER BY m.color SEPARATOR ', ') AS colors
            ")
            ->where('m.id_act_cost', $request->id)
            ->groupBy('m.id_act_cost')
            ->get();

        return response()->json($colors);
    }

    // Update to synchronize nds production color data with sb
    public function updateGeneralOrderColor(Request $request) {
        ini_set('max_execution_time', 3600); // 1 hour

        // NDS Production Data
        $orderInfo = DB::table("master_sb_ws")->
            selectRaw("
                master_sb_ws.buyer buyer,
                master_sb_ws.id_act_cost act_costing_id,
                master_sb_ws.ws act_costing_ws,
                master_sb_ws.styleno style,
                master_sb_ws.color,
                GROUP_CONCAT(DISTINCT marker_input.id) as marker_ids,
                GROUP_CONCAT(DISTINCT part.id) as part_ids,
                GROUP_CONCAT(DISTINCT cutting_plan_output.id) as cutting_plan_ids,
                null as stocker_ids,
                GROUP_CONCAT(DISTINCT stocker_ws_additional.id) as stocker_ws_additional_ids,
                GROUP_CONCAT(DISTINCT master_piping.id) as master_piping_ids,
                GROUP_CONCAT(DISTINCT form_cut_piping.id) as form_cut_piping_ids,
                GROUP_CONCAT(DISTINCT form_cut_reject.id) as form_cut_reject_ids,
                GROUP_CONCAT(DISTINCT loading_line_plan.id) as loading_line_plan_ids
            ")->
            leftJoin("marker_input", function ($join) use ($request) {
                $join->on("marker_input.act_costing_id", "=", "master_sb_ws.id_act_cost");
                $join->on("marker_input.color", 'LIKE', DB::raw('"%'.$request->colorFrom.'%"'));
            })->
            leftJoin("part", function ($join) use ($request) {
                $join->on("part.act_costing_id", "=", "master_sb_ws.id_act_cost");
            })->
            leftJoin("cutting_plan_output", function ($join) use ($request) {
                $join->on("cutting_plan_output.id_ws", "=", "master_sb_ws.id_act_cost");
                $join->on("cutting_plan_output.color", 'LIKE', DB::raw('"%'.$request->colorFrom.'%"'));
            })->
            leftJoin("stocker_ws_additional", function ($join) use ($request) {
                $join->on("stocker_ws_additional.act_costing_id", "=", "master_sb_ws.id_act_cost");
                $join->on("stocker_ws_additional.color", 'LIKE', DB::raw('"%'.$request->colorFrom.'%"'));
            })->
            leftJoin("master_piping", function ($join) use ($request) {
                $join->on("master_piping.act_costing_id", "=", "master_sb_ws.id_act_cost");
            })->
            leftJoin("form_cut_piping", function ($join) use ($request) {
                $join->on("form_cut_piping.act_costing_id", "=", "master_sb_ws.id_act_cost");
                $join->on("form_cut_piping.color", 'LIKE', DB::raw('"%'.$request->colorFrom.'%"'));
            })->
            leftJoin("form_cut_reject", function ($join) use ($request) {
                $join->on("form_cut_reject.act_costing_id", "=", "master_sb_ws.id_act_cost");
                $join->on("form_cut_reject.color", 'LIKE', DB::raw('"%'.$request->colorFrom.'%"'));
            })->
            leftJoin("loading_line_plan", function ($join) use ($request) {
                $join->on("loading_line_plan.act_costing_id", "=", "master_sb_ws.id_act_cost");
                $join->on("loading_line_plan.color", 'LIKE', DB::raw('"%'.$request->colorFrom.'%"'));
            })->
            where("master_sb_ws.id_act_cost", $request->id)->
            where("master_sb_ws.color", $request->colorTo)->
            groupBy("master_sb_ws.id_act_cost", "master_sb_ws.color")->
            get();

        $marker = 0;
        $part = 0;
        $cuttingPlan = 0;
        $stocker = 0;
        $stockerAdditional = 0;
        $piping = 0;
        $masterPiping = 0;
        $pipingProcess = 0;
        $formCutReject = 0;
        $loadingLinePlan = 0;
        foreach ($orderInfo as $oi) {
            // Update marker
            if (strlen($oi->marker_ids) > 0) {
                $updateData = Marker::whereRaw("id in (".$oi->marker_ids.")")->update([
                    "buyer" => $oi->buyer,
                    "act_costing_id" => $oi->act_costing_id,
                    "act_costing_ws" => $oi->act_costing_ws,
                    "style" => $oi->style,
                    "color" => $oi->color
                ]);

                if ($updateData) {
                    $marker++;
                }
            }

            // Update part
            if (strlen($oi->part_ids) > 0) {
                $updateData = Part::whereRaw("id in (".$oi->part_ids.")")->update([
                    "buyer" => $oi->buyer,
                    "act_costing_id" => $oi->act_costing_id,
                    "act_costing_ws" => $oi->act_costing_ws,
                    "style" => $oi->style
                ]);

                if ($updateData) {
                    $part++;
                }
            }

            // Update Cutting Plan Output
            if (strlen($oi->cutting_plan_ids) > 0) {
                $updateData = CutPlanOutput::whereRaw("id in (".$oi->cutting_plan_ids.")")->update([
                    "ws" => $oi->act_costing_ws,
                    "style" => $oi->style,
                    "color" => $oi->color
                ]);

                if ($updateData) {
                    $cuttingPlan++;
                }
            }

            // Update Stocker
            if ($oi->act_costing_ws && $oi->color) {
                $updateData = Stocker::where("act_costing_ws", $oi->act_costing_ws)->whereRaw("color LIKE ?", ['%'.$request->colorFrom.'%'])->update([
                    "act_costing_ws" => $oi->act_costing_ws,
                    "color" => $oi->color
                ]);

                if ($updateData) {
                    $stocker++;
                }
            }

            // Update Stocker Additional
            if (strlen($oi->stocker_ws_additional_ids) > 0) {
                $updateData = StockerAdditional::whereRaw("id in (".$oi->stocker_ws_additional_ids.")")->update([
                    "buyer" => $oi->buyer,
                    "act_costing_ws" => $oi->act_costing_ws,
                    "style" => $oi->style,
                    "color" => $oi->color
                ]);

                if ($updateData) {
                    $stockerAdditional++;
                }
            }

            // Update Master Piping
            if (strlen($oi->master_piping_ids) > 0) {
                $updateData = MasterPiping::whereRaw("id in (".$oi->master_piping_ids.")")->update([
                    "buyer" => $oi->buyer,
                    "act_costing_ws" => $oi->act_costing_ws,
                    "style" => $oi->style
                ]);

                if ($updateData) {
                    $masterPiping++;
                }
            }

            // Update Piping
            if (strlen($oi->form_cut_piping_ids) > 0) {
                $updateData = Piping::whereRaw("id in (".$oi->form_cut_piping_ids.")")->update([
                    "act_costing_ws" => $oi->act_costing_ws,
                    "style" => $oi->style,
                    "color" => $oi->color
                ]);

                if ($updateData) {
                    $piping++;
                }
            }

            // Update Form Cut Reject
            if (strlen($oi->form_cut_reject_ids) > 0) {
                $updateData = FormCutReject::whereRaw("id in (".$oi->form_cut_reject_ids.")")->update([
                    "buyer" => $oi->buyer,
                    "act_costing_ws" => $oi->act_costing_ws,
                    "style" => $oi->style,
                    "color" => $oi->color
                ]);

                if ($updateData) {
                    $formCutReject++;
                }
            }

            // Update Loading Line Plan
            if (strlen($oi->loading_line_plan_ids) > 0) {
                $updateData = LoadingLinePlan::whereRaw("id in (".$oi->loading_line_plan_ids.")")->update([
                    "buyer" => $oi->buyer,
                    "act_costing_ws" => $oi->act_costing_ws,
                    "style" => $oi->style,
                    "color" => $oi->color
                ]);

                if ($updateData) {
                    $loadingLinePlan++;
                }
            }
        }

        return array(
            'status' => 200,
            'message' => 'Berhasil memperbarui '.$marker.' data marker <br> Berhasil memperbarui '.$part.' data part <br> Berhasil memperbarui '.$cuttingPlan.' data cutting plan <br> Berhasil memperbarui '.$stocker.' data stocker <br> Berhasil memperbarui '.$stockerAdditional.' data stocker additional <br> Berhasil memperbarui '.$piping.' data piping <br> Berhasil memperbarui '.$masterPiping.' data master piping <br> Berhasil memperbarui '.$pipingProcess.' data piping process <br> Berhasil memperbarui '.$formCutReject.' data form cut reject <br> Berhasil memperbarui '.$loadingLinePlan.' data loading line plan',
        );
    }

    public function getScannedEmployee($id = 0)
    {
        // Get Employee Data by Enroll ID
        $employee = MasterEmployee::select(
                "enroll_id",
                "employee_name",
                "status_jabatan",
                "department_name",
                "nik"
            )->
            where("enroll_id", $id)->
            first();

        return $employee;
    }

    public function getPartItemList(Request $request)
    {
        if ($request->act_costing_id) {
            $items = DB::connection("mysql_sb")->select("
                select bom_jo_item.id, masteritem.itemdesc from bom_jo_item
                left join jo_det on jo_det.id_jo = bom_jo_item.id_jo
                left join so on so.id = jo_det.id_so
                left join act_costing on act_costing.id = so.id_cost
                left join masteritem on bom_jo_item.id_item = masteritem.id_item
                where act_costing.id = '".$request->act_costing_id."' and bom_jo_item.`status` = 'P' and matclass != 'CMT'
                group by bom_jo_item.id_item
            ");

            return $items;
        }

        return null;
    }

    public function getPartDetails($id = 0) {
        $partDetails = PartDetail::selectRaw("
                part_detail.id,
                master_part.nama_part
            ")->
            leftJoin("master_part", "master_part.id", "=", "part_detail.master_part_id")->
            where("part_id", $id)->
            get();

        return $partDetails;
    }

    // Deprecated
    public function getScannedItem($id = 0, Request $request, CuttingService $cuttingService)
    {
        // Fix Roll Qty right before the roll is used
        $fixRollQty = $cuttingService->fixRollQty($id);

        // When there is Additional Request
        $newItemAdditional = "";
        $itemAdditional = "";
        if ($request->unit) {
            $newItemAdditional .= " and whs_bppb_det.satuan = '".$request->unit."'";
            $itemAdditional .= " and br.unit = '".$request->unit."'";
        }

        // When there is a certain order Request
        if ($request->act_costing_id) {
            $newItemAdditional .= " and (act_costing.id = '".$request->act_costing_id."' or whs_bppb_h.no_ws_aktual = '".$request->act_costing_ws."')";
            $itemAdditional .= " and ac.id = '".$request->act_costing_id."'";
        }

        // When pemakaian
        // atau ketika roll akan disisipkan di waktu tertentu (tambah roll di completed form)
        if ($request->form_cut_detail_id || $request->at_time) {
            $currentFormCutDetail = $request->form_cut_detail_id ? FormCutInputDetail::where("id", $request->form_cut_detail_id)->first() : null;

            if (!$currentFormCutDetail && $request->at_time && strtotime($request->at_time)) {
                $currentFormCutDetail = (object) [
                    "id_roll" => null,
                    "created_at" => date("Y-m-d H:i:s", strtotime($request->at_time)),
                ];
            }

            if ($currentFormCutDetail) {
                if (!empty($id) && $currentFormCutDetail->id_roll != $id) {
                    // FIX: Menggunakan key spesifik 'current_id_roll' dari array $validatedRequest
                    $checkPenerimaan = PenerimaanCutting::where("id_roll", $id)->min("created_at");

                    if ($checkPenerimaan && $checkPenerimaan > $currentFormCutDetail->created_at) {
                        return [
                            'status' => 400,
                            'message' => "Roll ".$id." belum ada penerimaan pada : ".$currentFormCutDetail->created_at."<br><br> Penerimaan pertama : ".$checkPenerimaan,
                            'redirect' => '',
                            'table' => 'datatable',
                            'additional' => [],
                        ];
                    }
                }

                $beforeFormCutDetail = FormCutInputDetail::where("id_roll", $id)->where('created_at', "<", $currentFormCutDetail->created_at)->orderBy("created_at", "desc")->first();
                $afterFormCutDetail = FormCutInputDetail::where("id_roll", $id)->where('created_at', ">", $currentFormCutDetail->created_at)->orderBy("created_at", "asc")->first();

                $currentQty = 0;
                if (!$beforeFormCutDetail) {
                    $penerimaan = DB::table("penerimaan_cutting")->where("id_roll", $id)->where("created_at", "<=", $currentFormCutDetail->created_at)->sum("qty_konv");
                    if ($penerimaan < 1) {
                        $penerimaan = DB::table("penerimaan_cutting")->where("id_roll", $id)->where("created_at", ">", $currentFormCutDetail->created_at)->orderBy("created_at", "asc")->limit(1)->sum("qty_konv");
                    }

                    $currentQty = ($penerimaan ?? 0);
                } else {
                    $penerimaan = DB::table("penerimaan_cutting")->where("id_roll", $id)->where("created_at", ">", $beforeFormCutDetail->created_at)->where("created_at", "<=", $currentFormCutDetail->created_at)->sum("qty_konv");

                    $currentQty = ($beforeFormCutDetail->sisa_kain + $penerimaan ?? 0);
                }

                if (!$afterFormCutDetail) {
                    $penerimaan = DB::table("penerimaan_cutting")->where("id_roll", $id)->where("created_at", ">", $currentFormCutDetail->created_at)->sum("qty_konv");

                    $currentQty += $penerimaan;
                }

                $returQuery = DB::connection("mysql_sb")->table("whs_lokasi_inmaterial")->
                    selectRaw("whs_lokasi_inmaterial.id, (CASE WHEN whs_lokasi_inmaterial.satuan = 'YARD' OR whs_lokasi_inmaterial.satuan = 'YRD' THEN whs_lokasi_inmaterial.qty_aktual * 0.9144 ELSE whs_lokasi_inmaterial.qty_aktual END) qty_aktual_konv")->
                    leftJoin("whs_inmaterial_fabric", "whs_inmaterial_fabric.no_dok", "=", "whs_lokasi_inmaterial.no_dok")->
                    where("whs_lokasi_inmaterial.no_dok", "LIKE", "GK/RI%")->
                    where("supplier", "LIKE", "Production - Cutting")->
                    where("whs_lokasi_inmaterial.no_barcode", $id);
                    if ($beforeFormCutDetail) {
                        $returQuery->where("whs_inmaterial_fabric.tgl_dok", ">", date("Y-m-d", strtotime($beforeFormCutDetail->created_at)));
                    }
                $retur = $returQuery->where("whs_inmaterial_fabric.tgl_dok", "<=", date("Y-m-d", strtotime($currentFormCutDetail->created_at)))->get();

                $currentQty -= $retur->sum("qty_aktual_konv") ?? 0;

                $currentScannedItem = ScannedItem::selectRaw("
                        scanned_item.id,
                        scanned_item.id_roll,
                        scanned_item.id_jo,
                        scanned_item.id_item,
                        scanned_item.detail_item,
                        scanned_item.detail_item_color,
                        scanned_item.detail_item_size,
                        scanned_item.color,
                        scanned_item.lot,
                        scanned_item.roll,
                        scanned_item.roll_buyer,
                        '".$currentQty."' qty,
                        scanned_item.qty_stok,
                        scanned_item.qty_in,
                        COALESCE(pemakaian.total_pemakaian, scanned_item.qty_pakai) qty_pakai,
                        scanned_item.unit,
                        scanned_item.berat_amparan,
                        scanned_item.so_det_list,
                        scanned_item.size_list,
                        penerimaan_cutting.tanggal_terima tanggal
                    ")->
                    leftJoin(DB::raw("
                        (
                            select
                                id_roll,
                                max( qty_awal ) qty_awal,
                                sum( total_pemakaian ) total_pemakaian
                            from
                                (
                                    SELECT
                                        id_roll,
                                        max( qty ) qty_awal,
                                        sum( COALESCE(total_pemakaian_roll, 0) + COALESCE(sisa_kain, 0) ) total_pemakaian
                                    FROM
                                        form_cut_input_detail
                                    WHERE
                                        id_roll = '".$id."'
                                    GROUP BY
                                        id_roll
                                    UNION
                                    SELECT
                                        id_roll,
                                        max( qty ) qty_awal,
                                        sum( COALESCE(piping, 0) + COALESCE(qty_sisa, 0) ) total_pemakaian
                                    FROM
                                        form_cut_piping
                                    WHERE
                                        id_roll = '".$id."'
                                    GROUP BY
                                        id_roll
                                    UNION
                                    SELECT
                                        barcode id_roll,
                                        max( qty_roll ) qty_awal,
                                        sum( COALESCE(qty_pakai, 0) + COALESCE(qty_reject, 0) + COALESCE(sisa_kain, 0) ) total_pemakaian
                                    FROM
                                        form_cut_reject_barcode
                                    WHERE
                                        barcode = '".$id."'
                                    GROUP BY
                                        barcode
                                ) pemakaian
                            group by
                                id_roll
                        ) pemakaian
                    "), "pemakaian.id_roll", "=", "scanned_item.id_roll")->
                    leftJoin("penerimaan_cutting", "penerimaan_cutting.id_roll", "=", "scanned_item.id_roll")->
                    where("scanned_item.id_roll", $id)->
                    first();

                if ($currentScannedItem) {
                    return json_encode($currentScannedItem);
                }
            }
        }
        // if ($request->color) {
        //     $newItemAdditional .= " and masteritem.color = '".$request->color."'";
        // }

        // Current Item QUERY
        $newItem = DB::connection("mysql_sb")->select("
            SELECT
                id_roll,
                id_jo,
                detail_item,
                detail_item_color,
                detail_item_size,
                id_item,
                lot,
                roll,
                roll_buyer,
                qty_stok,
                SUM(qty)-COALESCE(qty_ri, 0) as qty,
                unit,
                rule_bom,
                so_det_list,
                size_list,
                tanggal
            FROM (
                SELECT
                    whs_bppb_det.id_roll,
                    whs_bppb_det.id_jo,
                    masteritem.itemdesc detail_item,
                    masteritem.color detail_item_color,
                    masteritem.size detail_item_size,
                    whs_bppb_det.id_item,
                    whs_bppb_det.no_lot lot,
                    whs_bppb_det.no_roll roll,
                    whs_lokasi_inmaterial.no_roll_buyer roll_buyer,
                    whs_bppb_det.qty_stok,
                    whs_bppb_det.qty_out qty,
                    whs_bppb_det.satuan unit,
                    bji.rule_bom,
                    GROUP_CONCAT(DISTINCT so_det.id ORDER BY so_det.id ASC SEPARATOR ', ') as so_det_list,
                    GROUP_CONCAT(DISTINCT so_det.size ORDER BY so_det.id ASC SEPARATOR ', ') as size_list,
                    COALESCE(penerimaan_cutting.tanggal_terima, whs_bppb_h.tgl_bppb) tanggal
                FROM
                    laravel_nds.penerimaan_cutting
                    LEFT JOIN whs_bppb_det ON whs_bppb_det.id = penerimaan_cutting.whs_bppb_det_id
                    LEFT JOIN whs_bppb_h ON whs_bppb_h.no_bppb = whs_bppb_det.no_bppb
                    LEFT JOIN (SELECT no_barcode, id_item, no_roll_buyer FROM whs_lokasi_inmaterial where no_barcode = '".$id."' GROUP BY no_barcode, no_roll_buyer) whs_lokasi_inmaterial ON whs_lokasi_inmaterial.no_barcode = whs_bppb_det.id_roll
                    LEFT JOIN masteritem ON masteritem.id_item = whs_lokasi_inmaterial.id_item
                    LEFT JOIN bom_jo_item bji ON bji.id_item = masteritem.id_gen
                    LEFT JOIN so_det ON so_det.id = bji.id_so_det
                    LEFT JOIN so ON so.id = so_det.id_so
                    LEFT JOIN act_costing ON act_costing.id = so.id_cost
                WHERE
                    whs_bppb_det.id_roll = '".$id."'
                    AND whs_bppb_h.tujuan = 'Production - Cutting'
                    AND cast(whs_bppb_det.qty_out AS DECIMAL ( 11, 3 )) > 0.000
                    AND whs_bppb_det.no_bppb LIKE '%GK/OUT%'
                    AND COALESCE(whs_bppb_det.status, 'Y') <> 'N'
                GROUP BY
                    whs_bppb_det.id
            ) item
            LEFT JOIN (select a.no_barcode, (CASE WHEN supplier_in.no_barcode IS NULL THEN 0 ELSE sum(qty_aktual) END) qty_ri from whs_lokasi_inmaterial a INNER JOIN whs_inmaterial_fabric b on b.no_dok = a.no_dok LEFT JOIN (select b.no_barcode from whs_inmaterial_fabric a left join whs_lokasi_inmaterial b on b.no_dok = a.no_dok where b.no_barcode = '".$id."' and supplier != 'Production - Cutting' and b.status = 'Y' GROUP BY no_barcode) supplier_in on supplier_in.no_barcode = a.no_barcode where a.no_barcode = '".$id."' and supplier = 'Production - Cutting' and a.status = 'Y' GROUP BY no_barcode) as ri on ri.no_barcode = item.id_roll
            GROUP BY
                id_roll
            LIMIT 1
        ");

        // dd($newItem);

        // When current item
        if ($newItem) {

            // Check local stock
            $scannedItem = ScannedItem::selectRaw("
                scanned_item.id,
                scanned_item.id_roll,
                scanned_item.id_jo,
                scanned_item.id_item,
                scanned_item.detail_item,
                scanned_item.detail_item_color,
                scanned_item.detail_item_size,
                scanned_item.color,
                scanned_item.lot,
                scanned_item.roll,
                scanned_item.roll_buyer,
                scanned_item.qty,
                scanned_item.qty_stok,
                scanned_item.qty_in,
                COALESCE(pemakaian.total_pemakaian, scanned_item.qty_pakai) qty_pakai,
                scanned_item.unit,
                scanned_item.berat_amparan,
                scanned_item.so_det_list,
                scanned_item.size_list,
                penerimaan_cutting.tanggal_terima tanggal
            ")->
            leftJoin(DB::raw("
                (
                    select
                        id_roll,
                        max( qty_awal ) qty_awal,
                        sum( total_pemakaian ) total_pemakaian
                    from
                        (
                            SELECT
                                id_roll,
                                max( qty ) qty_awal,
                                sum( COALESCE(total_pemakaian_roll, 0) + COALESCE(sisa_kain, 0) ) total_pemakaian
                            FROM
                                form_cut_input_detail
                            WHERE
                                id_roll = '".$id."'
                            GROUP BY
                                id_roll
                            UNION
                            SELECT
                                id_roll,
                                max( qty ) qty_awal,
                                sum( COALESCE(piping, 0) + COALESCE(qty_sisa, 0) ) total_pemakaian
                            FROM
                                form_cut_piping
                            WHERE
                                id_roll = '".$id."'
                            GROUP BY
                                id_roll
                            UNION
                            SELECT
                                barcode id_roll,
                                max( qty_roll ) qty_awal,
                                sum( COALESCE(qty_pakai, 0) + COALESCE(qty_reject, 0) + COALESCE(sisa_kain, 0) ) total_pemakaian
                            FROM
                                form_cut_reject_barcode
                            WHERE
                                barcode = '".$id."'
                            GROUP BY
                                barcode
                        ) pemakaian
                    group by
                        id_roll
                ) pemakaian
            "), "pemakaian.id_roll", "=", "scanned_item.id_roll")->
            leftJoin('penerimaan_cutting', 'penerimaan_cutting.id_roll', '=', 'scanned_item.id_roll')->
            where('scanned_item.id_roll', $id)->
            where('scanned_item.id_item', $newItem[0]->id_item)->
            first();

            // When there is local stock
            if ($scannedItem) {

                // Update local stock
                $scannedItemUpdate = ScannedItem::where("id_roll", $id)->first();

                $newItemQtyStok = (($newItem[0]->unit == "YARD" || $newItem[0]->unit == "YRD") && $scannedItemUpdate->unit == "METER") ? round($newItem[0]->qty_stok * 0.9144, 2) : $newItem[0]->qty_stok;
                $newItemQty = (($newItem[0]->unit == "YARD" || $newItem[0]->unit == "YRD") && $scannedItemUpdate->unit == "METER") ? round($newItem[0]->qty * 0.9144, 2) : $newItem[0]->qty;
                $newItemUnit = (($newItem[0]->unit == "YARD" || $newItem[0]->unit == "YRD") && $scannedItemUpdate->unit == "METER") ? 'METER' : $newItem[0]->unit;

                if ($scannedItemUpdate) {
                    // dd($newItemQty, $scannedItem->qty_in, $scannedItem->qty);

                    // Update local stock qty & specs
                    $scannedItemUpdate->qty_stok = $newItemQtyStok;
                    $scannedItemUpdate->qty_in = $newItemQty;
                    $scannedItemUpdate->qty = ($scannedItem->qty_pakai > 0 ? floatval(($newItemQty - $scannedItem->qty_in) + $scannedItem->qty) : $newItemQty);
                    $scannedItemUpdate->so_det_list = $newItem[0]->so_det_list;
                    $scannedItemUpdate->size_list = $newItem[0]->size_list;
                    $scannedItemUpdate->save();

                    if (floatval($scannedItemUpdate->qty) > 0) {
                        $scannedItemUpdate = ScannedItem::selectRaw("scanned_item.*, penerimaan_cutting.tanggal_terima tanggal")->where("scanned_item.id_roll", $id)->
                            leftJoin("penerimaan_cutting", "penerimaan_cutting.id_roll", "=", "scanned_item.id_roll")->
                            first();

                        return json_encode($scannedItemUpdate);
                    }
                }

                // Return the message when it was because of roll exhausted on other form
                $formCutInputDetail = FormCutInputDetail::where("id_roll", $id)->orderBy("updated_at", "desc")->first();
                if ($formCutInputDetail) {
                    return "Roll sudah habis di form '".$formCutInputDetail->no_form_cut_input."'";
                } else {
                    // Piece
                    $formCutPieceDetail = FormCutPieceDetail::where("id_roll", $id)->orderBy("updated_at", "desc")->first();

                    if ($formCutPieceDetail) {
                        return "Roll sudah habis di form '".($formCutPieceDetail->formCutPiece ? $formCutPieceDetail->formCutpiece->no_form : "-")."'";
                    } else {
                        // Piping
                        $formCutPiping = Piping::where("id_roll", $id)->orderBy("updated_at", "desc")->first();

                        if ($formCutPiping) {
                            return "Roll sudah habis di form '".($formCutPiping ? $formCutPiping->no_form : "-")."'";
                        } else {
                            // Reject
                            $formCutReject = DB::table('form_cut_alokasi_gr_panel_barcode')->where("barcode", $id)->orderBy("updated_at", "desc")->first();

                            if ($formCutReject) {

                                return "Roll sudah habis di form reject ws '".($formCutReject ? $formCutReject->ws : "-")."'";
                            }

                            // Form Reject (Barcode)
                            $formCutRejectBarcode = DB::table('form_cut_reject_barcode')->
                                leftJoin('form_cut_reject', 'form_cut_reject.id', '=', 'form_cut_reject_barcode.form_id')->
                                where("form_cut_reject_barcode.barcode", $id)->
                                orderBy("form_cut_reject_barcode.created_at", "desc")->
                                select("form_cut_reject.no_form")->
                                first();

                            if ($formCutRejectBarcode) {
                                return "Roll sudah habis di form reject '".($formCutRejectBarcode->no_form ?? "-")."'";
                            }
                        }
                    }

                    return "Roll sudah habis";
                }
            } else {

                // When there ain't no local stock
                if ($newItem[0]->unit != "PCS" || $newItem[0]->unit != "PCE") {
                    $newItemQtyStok = (($newItem[0]->unit == "YARD" || $newItem[0]->unit == "YRD")) ? round($newItem[0]->qty_stok * 0.9144, 2) : $newItem[0]->qty_stok;
                    $newItemQty = (($newItem[0]->unit == "YARD" || $newItem[0]->unit == "YRD")) ? round($newItem[0]->qty * 0.9144, 2) : $newItem[0]->qty;
                    $newItemUnit = (($newItem[0]->unit == "YARD" || $newItem[0]->unit == "YRD")) ? 'METER' : $newItem[0]->unit;
                } else {
                    $newItemQtyStok = $newItem[0]->qty_stok;
                    $newItemQty = $newItem[0]->qty;
                    $newItemUnit = $newItem[0]->unit;
                }

                // Create Local Stock
                ScannedItem::create(
                    [
                        "id_roll" => strtoupper($id),
                        "id_item" => $newItem[0]->id_item,
                        "id_jo" => $newItem[0]->id_jo,
                        "color" => '-',
                        "detail_item" => $newItem[0]->detail_item,
                        "detail_item_color" => $newItem[0]->detail_item_color,
                        "detail_item_size" => $newItem[0]->detail_item_size,
                        "lot" => $newItem[0]->lot,
                        "roll" => $newItem[0]->roll,
                        "roll_buyer" => $newItem[0]->roll_buyer,
                        "qty" => $newItemQty,
                        "qty_stok" => $newItemQtyStok,
                        "qty_in" => $newItemQty,
                        "qty_pakai" => 0,
                        "unit" => $newItemUnit,
                        "rule_bom" => $newItem[0]->rule_bom,
                        "so_det_list" => $newItem[0]->so_det_list,
                        "size_list" => $newItem[0]->size_list,
                        "created_by" => Auth::user()->id,
                        "created_by_username" => Auth::user()->username
                    ]
                );
            }

            // Return it
            return json_encode($newItem ? $newItem[0] : null);
        }

        // From here it's just the old way (the flow might change), it maybe deprecated soon (need to make sure about it tho)
        $item = DB::connection("mysql_sb")->select("
            SELECT
                br.id id_roll,
                mi.id_item,
                mi.itemdesc detail_item,
                mi.color detail_item_color,
                mi.size detail_item_size,
                goods_code,
                supplier,
                bpbno_int,
                pono,
                invno,
                ac.kpno,
                roll_no roll,
                roll_qty qty,
                lot_no lot,
                bpb.unit,
                kode_rak,
                bpb.bpbdate tanggal
            FROM
                bpb_roll br
                INNER JOIN bpb_roll_h brh ON br.id_h = brh.id
                INNER JOIN masteritem mi ON brh.id_item = mi.id_item
                INNER JOIN bpb ON brh.bpbno = bpb.bpbno AND brh.id_jo = bpb.id_jo AND brh.id_item = bpb.id_item
                INNER JOIN mastersupplier ms ON bpb.id_supplier = ms.Id_Supplier
                INNER JOIN jo_det jd ON brh.id_jo = jd.id_jo
                INNER JOIN so ON jd.id_so = so.id
                INNER JOIN act_costing ac ON so.id_cost = ac.id
                INNER JOIN master_rak mr ON br.id_rak_loc = mr.id
            WHERE
                br.id = '" . $id . "'
                AND cast(roll_qty AS DECIMAL ( 11, 3 )) > 0.000
                ".$itemAdditional."
            GROUP BY
                br.id
            LIMIT 1
        ");
        if ($item) {
            $scannedItem = ScannedItem::where('id_roll', $id)->where('id_item', $item[0]->id_item)->first();

            if ($scannedItem) {

                $scannedItemUpdate = ScannedItem::where("id_roll", $id)->first();

                if (($item[0]->unit != "PCS" || $item[0]->unit != "PCE")) {
                    $itemQtyStok = (($item[0]->unit == "YARD" || $item[0]->unit == "YRD") && $scannedItemUpdate->unit == "METER") ? round($item[0]->qty * 0.9144, 2) : $item[0]->qty;
                    $itemQty = (($item[0]->unit == "YARD" || $item[0]->unit == "YRD") && $scannedItemUpdate->unit == "METER") ? round($item[0]->qty * 0.9144, 2) : $item[0]->qty;
                    $itemUnit = (($item[0]->unit == "YARD" || $item[0]->unit == "YRD") && $scannedItemUpdate->unit == "METER") ? 'METER' : $item[0]->unit;
                } else {
                    $itemQtyStok = $item[0]->qty;
                    $itemQty = $item[0]->qty;
                    $itemUnit = $item[0]->unit;
                }

                if ($scannedItemUpdate) {
                    $scannedItemUpdate->qty_stok = $itemQtyStok;
                    $scannedItemUpdate->qty_in = $itemQty;
                    $scannedItemUpdate->qty = floatval(($itemQty - $scannedItem->qty_in) + $scannedItem->qty);
                    $scannedItemUpdate->save();

                    if ($scannedItemUpdate->qty > 0) {
                        return json_encode($scannedItemUpdate);
                    }
                }

                $formCutInputDetail = FormCutInputDetail::where("id_roll", $id)->orderBy("updated_at", "desc")->first();
                if ($formCutInputDetail) {
                    return "Roll sudah habis di form '".$formCutInputDetail->no_form_cut_input."'";
                } else {
                    // Piece
                    $formCutPieceDetail = FormCutPieceDetail::where("id_roll", $id)->orderBy("updated_at", "desc")->first();

                    if ($formCutPieceDetail) {
                        return "Roll sudah habis di form '".($formCutPieceDetail->formCutPiece ? $formCutPieceDetail->formCutpiece->no_form : "-")."'";
                    } else {
                        // Piping
                        $formCutPiping = Piping::where("id_roll", $id)->orderBy("updated_at", "desc")->first();

                        if ($formCutPiping) {
                            return "Roll sudah habis di form '".($formCutPiping ? $formCutPiping->no_form : "-")."'";
                        } else {
                            // Reject
                            $formCutReject = DB::table('form_cut_alokasi_gr_panel_barcode')->where("barcode", $id)->orderBy("updated_at", "desc")->first();

                            if ($formCutReject) {

                                return "Roll sudah habis di form reject ws '".($formCutReject ? $formCutReject->ws : "-")."'";
                            }

                            // Form Reject (Barcode)
                            $formCutRejectBarcode = DB::table('form_cut_reject_barcode')->
                                leftJoin('form_cut_reject', 'form_cut_reject.id', '=', 'form_cut_reject_barcode.form_id')->
                                where("form_cut_reject_barcode.barcode", $id)->
                                orderBy("form_cut_reject_barcode.created_at", "desc")->
                                select("form_cut_reject.no_form")->
                                first();

                            if ($formCutRejectBarcode) {
                                return "Roll sudah habis di form reject '".($formCutRejectBarcode->no_form ?? "-")."'";
                            }
                        }
                    }

                    return "Roll sudah habis";
                }
            } else {
                $itemQtyStok = (($item[0]->unit == "YARD" || $item[0]->unit == "YRD")) ? round($item[0]->qty_stok * 0.9144, 2) : $item[0]->qty_stok;
                $itemQty = (($item[0]->unit == "YARD" || $item[0]->unit == "YRD")) ? round($item[0]->qty * 0.9144, 2) : $item[0]->qty;
                $itemUnit = (($item[0]->unit == "YARD" || $item[0]->unit == "YRD")) ? 'METER' : $item[0]->unit;

                $itemData = ScannedItem::create(
                    [
                        "id_roll" => strtoupper($id),
                        "id_item" => $item[0]->id_item,
                        "color" => '-',
                        "detail_item" => $item[0]->detail_item,
                        "detail_item_color" => $item[0]->detail_item_color,
                        "detail_item_size" => $item[0]->detail_item_size,
                        "lot" => $item[0]->lot,
                        "roll" => $item[0]->roll,
                        "roll_buyer" => $item[0]->roll_buyer,
                        "qty" => $itemQty,
                        "qty_stok" => $itemQtyStok,
                        "qty_in" => $itemQty,
                        "qty_pakai" => 0,
                        "unit" => $itemUnit,
                        "created_by" => Auth::user()->id,
                        "created_by_username" => Auth::user()->username,
                    ]
                );
            }

            return json_encode($item ? $item[0] : null);
        }

        return null;
    }

    // public function getScannedItem($id = 0, Request $request, CuttingService $cuttingService)
    // {
    //     // Fix Roll Qty right before the roll is used
    //     $fixRollQty = $cuttingService->fixRollQty($id);

    //     // When there is Additional Request
    //     $newItemAdditional = "";
    //     $itemAdditional = "";
    //     if ($request->unit) {
    //         $newItemAdditional .= " and whs_bppb_det.satuan = '".$request->unit."'";
    //         $itemAdditional .= " and br.unit = '".$request->unit."'";
    //     }

    //     // When there is a certain order Request
    //     if ($request->act_costing_id) {
    //         $newItemAdditional .= " and (act_costing.id = '".$request->act_costing_id."' or whs_bppb_h.no_ws_aktual = '".$request->act_costing_ws."')";
    //         $itemAdditional .= " and ac.id = '".$request->act_costing_id."'";
    //     }

    //     // if ($request->color) {
    //     //     $newItemAdditional .= " and masteritem.color = '".$request->color."'";
    //     // }

    //     // Current Item QUERY
    //     $newItem = DB::connection("mysql_sb")->select("
    //         SELECT
    //             id_roll,
    //             id_jo,
    //             detail_item,
    //             detail_item_color,
    //             detail_item_size,
    //             id_item,
    //             lot,
    //             roll,
    //             roll_buyer,
    //             qty_stok,
    //             SUM(qty)-COALESCE(qty_ri, 0) as qty,
    //             unit,
    //             rule_bom,
    //             so_det_list,
    //             size_list
    //         FROM (
    //             SELECT
    //                 whs_bppb_det.id_roll,
    //                 whs_bppb_det.id_jo,
    //                 masteritem.itemdesc detail_item,
    //                 masteritem.color detail_item_color,
    //                 masteritem.size detail_item_size,
    //                 whs_bppb_det.id_item,
    //                 whs_bppb_det.no_lot lot,
    //                 whs_bppb_det.no_roll roll,
    //                 whs_lokasi_inmaterial.no_roll_buyer roll_buyer,
    //                 whs_bppb_det.qty_stok,
    //                 whs_bppb_det.qty_out qty,
    //                 whs_bppb_det.satuan unit,
    //                 bji.rule_bom,
    //                 GROUP_CONCAT(DISTINCT so_det.id ORDER BY so_det.id ASC SEPARATOR ', ') as so_det_list,
    //                 GROUP_CONCAT(DISTINCT so_det.size ORDER BY so_det.id ASC SEPARATOR ', ') as size_list
    //             FROM
    //                 laravel_nds.penerimaan_cutting
    //                 LEFT JOIN whs_bppb_det ON whs_bppb_det.id = penerimaan_cutting.whs_bppb_det_id
    //                 LEFT JOIN whs_bppb_h ON whs_bppb_h.no_bppb = whs_bppb_det.no_bppb
    //                 LEFT JOIN (SELECT no_barcode, id_item, no_roll_buyer FROM whs_lokasi_inmaterial where no_barcode = '".$id."' GROUP BY no_barcode, no_roll_buyer) whs_lokasi_inmaterial ON whs_lokasi_inmaterial.no_barcode = whs_bppb_det.id_roll
    //                 LEFT JOIN masteritem ON masteritem.id_item = whs_lokasi_inmaterial.id_item
    //                 LEFT JOIN bom_jo_item bji ON bji.id_item = masteritem.id_gen
    //                 LEFT JOIN so_det ON so_det.id = bji.id_so_det
    //                 LEFT JOIN so ON so.id = so_det.id_so
    //                 LEFT JOIN act_costing ON act_costing.id = so.id_cost
    //             WHERE
    //                 whs_bppb_det.id_roll = '".$id."'
    //                 AND whs_bppb_h.tujuan = 'Production - Cutting'
    //                 AND cast(whs_bppb_det.qty_out AS DECIMAL ( 11, 3 )) > 0.000
    //                 AND whs_bppb_det.no_bppb LIKE '%GK/OUT%'
    //             GROUP BY
    //                 whs_bppb_det.id
    //         ) item
    //         LEFT JOIN (select a.no_barcode, (CASE WHEN supplier_in.no_barcode IS NULL THEN 0 ELSE sum(qty_aktual) END) qty_ri from whs_lokasi_inmaterial a INNER JOIN whs_inmaterial_fabric b on b.no_dok = a.no_dok LEFT JOIN (select b.no_barcode from whs_inmaterial_fabric a left join whs_lokasi_inmaterial b on b.no_dok = a.no_dok where b.no_barcode = '".$id."' and supplier != 'Production - Cutting' and b.status = 'Y' GROUP BY no_barcode) supplier_in on supplier_in.no_barcode = a.no_barcode where a.no_barcode = '".$id."' and supplier = 'Production - Cutting' and a.status = 'Y' GROUP BY no_barcode) as ri on ri.no_barcode = item.id_roll
    //         GROUP BY
    //             id_roll
    //         LIMIT 1
    //     ");

    //     // When current item
    //     if ($newItem) {

    //         // Check local stock
    //         $scannedItem = ScannedItem::selectRaw("
    //             scanned_item.id,
    //             scanned_item.id_roll,
    //             scanned_item.id_jo,
    //             scanned_item.id_item,
    //             scanned_item.detail_item,
    //             scanned_item.detail_item_color,
    //             scanned_item.detail_item_size,
    //             scanned_item.color,
    //             scanned_item.lot,
    //             scanned_item.roll,
    //             scanned_item.roll_buyer,
    //             scanned_item.qty,
    //             scanned_item.qty_stok,
    //             scanned_item.qty_in,
    //             COALESCE(pemakaian.total_pemakaian, scanned_item.qty_pakai) qty_pakai,
    //             scanned_item.unit,
    //             scanned_item.berat_amparan,
    //             scanned_item.so_det_list,
    //             scanned_item.size_list
    //         ")->
    //         leftJoin(DB::raw("
    //             (
    //                 select
    //                     id_roll,
    //                     max( qty_awal ) qty_awal,
    //                     sum( total_pemakaian ) total_pemakaian
    //                 from
    //                     (
    //                         SELECT
    //                             id_roll,
    //                             max( qty ) qty_awal,
    //                             sum( COALESCE(total_pemakaian_roll, 0) + COALESCE(sisa_kain, 0) ) total_pemakaian
    //                         FROM
    //                             form_cut_input_detail
    //                         WHERE
    //                             id_roll = '".$id."'
    //                         GROUP BY
    //                             id_roll
    //                         UNION
    //                         SELECT
    //                             id_roll,
    //                             max( qty ) qty_awal,
    //                             sum( COALESCE(piping, 0) + COALESCE(qty_sisa, 0) ) total_pemakaian
    //                         FROM
    //                             form_cut_piping
    //                         WHERE
    //                             id_roll = '".$id."'
    //                         GROUP BY
    //                             id_roll
    //                         UNION
    //                         SELECT
    //                             barcode id_roll,
    //                             max( qty_roll ) qty_awal,
    //                             sum( COALESCE(qty_pakai, 0) + COALESCE(sisa_kain, 0) ) total_pemakaian
    //                         FROM
    //                             form_cut_reject_barcode
    //                         WHERE
    //                             barcode = '".$id."'
    //                         GROUP BY
    //                             barcode
    //                     ) pemakaian
    //                 group by
    //                     id_roll
    //             ) pemakaian
    //         "), "pemakaian.id_roll", "=", "scanned_item.id_roll")->
    //         where('scanned_item.id_roll', $id)->
    //         where('scanned_item.id_item', $newItem[0]->id_item)->
    //         first();

    //         // When there is local stock
    //         if ($scannedItem) {

    //             // Update local stock
    //             $scannedItemUpdate = ScannedItem::where("id_roll", $id)->first();

    //             $newItemQtyStok = (($newItem[0]->unit == "YARD" || $newItem[0]->unit == "YRD") && $scannedItemUpdate->unit == "METER") ? round($newItem[0]->qty_stok * 0.9144, 2) : $newItem[0]->qty_stok;
    //             $newItemQty = (($newItem[0]->unit == "YARD" || $newItem[0]->unit == "YRD") && $scannedItemUpdate->unit == "METER") ? round($newItem[0]->qty * 0.9144, 2) : $newItem[0]->qty;
    //             $newItemUnit = (($newItem[0]->unit == "YARD" || $newItem[0]->unit == "YRD") && $scannedItemUpdate->unit == "METER") ? 'METER' : $newItem[0]->unit;

    //             if ($scannedItemUpdate) {

    //                 // Update local stock qty & specs
    //                 $scannedItemUpdate->qty_stok = $newItemQtyStok;
    //                 $scannedItemUpdate->qty_in = $newItemQty;
    //                 $scannedItemUpdate->qty = ($scannedItem->qty_pakai > 0 ? floatval(($newItemQty - $scannedItem->qty_in) + $scannedItem->qty) : $newItemQty);
    //                 $scannedItemUpdate->so_det_list = $newItem[0]->so_det_list;
    //                 $scannedItemUpdate->size_list = $newItem[0]->size_list;
    //                 $scannedItemUpdate->save();

    //                 if (floatval($scannedItemUpdate->qty) > 0) {
    //                     return json_encode($scannedItemUpdate);
    //                 }
    //             }

    //             // Return the message when it was because of roll exhausted on other form
    //             $formCutInputDetail = FormCutInputDetail::where("id_roll", $id)->orderBy("updated_at", "desc")->first();
    //             if ($formCutInputDetail) {
    //                 return "Roll sudah terpakai di form '".$formCutInputDetail->no_form_cut_input."'";
    //             } else {
    //                 $formCutPieceDetail = FormCutPieceDetail::where("id_roll", $id)->orderBy("updated_at", "desc")->first();

    //                 if ($formCutPieceDetail) {
    //                     return "Roll sudah terpakai di form '".($formCutPieceDetail->formCutPiece ? $formCutPieceDetail->formCutpiece->no_form : "-")."'";
    //                 }
    //             }
    //         } else {

    //             // When there ain't no local stock
    //             if ($newItem[0]->unit != "PCS" || $newItem[0]->unit != "PCE") {
    //                 $newItemQtyStok = (($newItem[0]->unit == "YARD" || $newItem[0]->unit == "YRD")) ? round($newItem[0]->qty_stok * 0.9144, 2) : $newItem[0]->qty_stok;
    //                 $newItemQty = (($newItem[0]->unit == "YARD" || $newItem[0]->unit == "YRD")) ? round($newItem[0]->qty * 0.9144, 2) : $newItem[0]->qty;
    //                 $newItemUnit = (($newItem[0]->unit == "YARD" || $newItem[0]->unit == "YRD")) ? 'METER' : $newItem[0]->unit;
    //             } else {
    //                 $newItemQtyStok = $newItem[0]->qty_stok;
    //                 $newItemQty = $newItem[0]->qty;
    //                 $newItemUnit = $newItem[0]->unit;
    //             }

    //             // Create Local Stock
    //             ScannedItem::create(
    //                 [
    //                     "id_roll" => strtoupper($id),
    //                     "id_item" => $newItem[0]->id_item,
    //                     "id_jo" => $newItem[0]->id_jo,
    //                     "color" => '-',
    //                     "detail_item" => $newItem[0]->detail_item,
    //                     "detail_item_color" => $newItem[0]->detail_item_color,
    //                     "detail_item_size" => $newItem[0]->detail_item_size,
    //                     "lot" => $newItem[0]->lot,
    //                     "roll" => $newItem[0]->roll,
    //                     "roll_buyer" => $newItem[0]->roll_buyer,
    //                     "qty" => $newItemQty,
    //                     "qty_stok" => $newItemQtyStok,
    //                     "qty_in" => $newItemQty,
    //                     "qty_pakai" => 0,
    //                     "unit" => $newItemUnit,
    //                     "rule_bom" => $newItem[0]->rule_bom,
    //                     "so_det_list" => $newItem[0]->so_det_list,
    //                     "size_list" => $newItem[0]->size_list,
    //                     "created_by" => Auth::user()->id,
    //                     "created_by_username" => Auth::user()->username
    //                 ]
    //             );
    //         }

    //         // Return it
    //         return json_encode($newItem ? $newItem[0] : null);
    //     }

    //     // From here it's just the old way (the flow might change), it maybe deprecated soon (need to make sure about it tho)
    //     $item = DB::connection("mysql_sb")->select("
    //         SELECT
    //             br.id id_roll,
    //             mi.id_item,
    //             mi.itemdesc detail_item,
    //             mi.color detail_item_color,
    //             mi.size detail_item_size,
    //             goods_code,
    //             supplier,
    //             bpbno_int,
    //             pono,
    //             invno,
    //             ac.kpno,
    //             roll_no roll,
    //             roll_qty qty,
    //             lot_no lot,
    //             bpb.unit,
    //             kode_rak
    //         FROM
    //             bpb_roll br
    //             INNER JOIN bpb_roll_h brh ON br.id_h = brh.id
    //             INNER JOIN masteritem mi ON brh.id_item = mi.id_item
    //             INNER JOIN bpb ON brh.bpbno = bpb.bpbno AND brh.id_jo = bpb.id_jo AND brh.id_item = bpb.id_item
    //             INNER JOIN mastersupplier ms ON bpb.id_supplier = ms.Id_Supplier
    //             INNER JOIN jo_det jd ON brh.id_jo = jd.id_jo
    //             INNER JOIN so ON jd.id_so = so.id
    //             INNER JOIN act_costing ac ON so.id_cost = ac.id
    //             INNER JOIN master_rak mr ON br.id_rak_loc = mr.id
    //         WHERE
    //             br.id = '" . $id . "'
    //             AND cast(roll_qty AS DECIMAL ( 11, 3 )) > 0.000
    //             ".$itemAdditional."
    //         GROUP BY
    //             br.id
    //         LIMIT 1
    //     ");
    //     if ($item) {
    //         $scannedItem = ScannedItem::where('id_roll', $id)->where('id_item', $item[0]->id_item)->first();

    //         if ($scannedItem) {

    //             $scannedItemUpdate = ScannedItem::where("id_roll", $id)->first();

    //             if (($item[0]->unit != "PCS" || $item[0]->unit != "PCE")) {
    //                 $itemQtyStok = (($item[0]->unit == "YARD" || $item[0]->unit == "YRD") && $scannedItemUpdate->unit == "METER") ? round($item[0]->qty * 0.9144, 2) : $item[0]->qty;
    //                 $itemQty = (($item[0]->unit == "YARD" || $item[0]->unit == "YRD") && $scannedItemUpdate->unit == "METER") ? round($item[0]->qty * 0.9144, 2) : $item[0]->qty;
    //                 $itemUnit = (($item[0]->unit == "YARD" || $item[0]->unit == "YRD") && $scannedItemUpdate->unit == "METER") ? 'METER' : $item[0]->unit;
    //             } else {
    //                 $itemQtyStok = $item[0]->qty;
    //                 $itemQty = $item[0]->qty;
    //                 $itemUnit = $item[0]->unit;
    //             }

    //             if ($scannedItemUpdate) {
    //                 $scannedItemUpdate->qty_stok = $itemQtyStok;
    //                 $scannedItemUpdate->qty_in = $itemQty;
    //                 $scannedItemUpdate->qty = floatval(($itemQty - $scannedItem->qty_in) + $scannedItem->qty);
    //                 $scannedItemUpdate->save();

    //                 if ($scannedItemUpdate->qty > 0) {
    //                     return json_encode($scannedItemUpdate);
    //                 }
    //             }

    //             $formCutInputDetail = FormCutInputDetail::where("id_roll", $id)->orderBy("updated_at", "desc")->first();

    //             if ($formCutInputDetail) {
    //                 return "Roll sudah terpakai di form '".$formCutInputDetail->no_form_cut_input."'";
    //             }
    //         } else {
    //             $itemQtyStok = (($item[0]->unit == "YARD" || $item[0]->unit == "YRD")) ? round($item[0]->qty_stok * 0.9144, 2) : $item[0]->qty_stok;
    //             $itemQty = (($item[0]->unit == "YARD" || $item[0]->unit == "YRD")) ? round($item[0]->qty * 0.9144, 2) : $item[0]->qty;
    //             $itemUnit = (($item[0]->unit == "YARD" || $item[0]->unit == "YRD")) ? 'METER' : $item[0]->unit;

    //             $itemData = ScannedItem::create(
    //                 [
    //                     "id_roll" => strtoupper($id),
    //                     "id_item" => $item[0]->id_item,
    //                     "color" => '-',
    //                     "detail_item" => $item[0]->detail_item,
    //                     "detail_item_color" => $item[0]->detail_item_color,
    //                     "detail_item_size" => $item[0]->detail_item_size,
    //                     "lot" => $item[0]->lot,
    //                     "roll" => $item[0]->roll,
    //                     "roll_buyer" => $item[0]->roll_buyer,
    //                     "qty" => $itemQty,
    //                     "qty_stok" => $itemQtyStok,
    //                     "qty_in" => $itemQty,
    //                     "qty_pakai" => 0,
    //                     "unit" => $itemUnit,
    //                     "created_by" => Auth::user()->id,
    //                     "created_by_username" => Auth::user()->username,
    //                 ]
    //             );
    //         }

    //         return json_encode($item ? $item[0] : null);
    //     }

    //     return null;
    // }

    public function getItem(Request $request) {
        $additional = "";
        if ($request->unit) {
            $additional .= " and k.unit = '".$request->unit."'";
        }

        $items = DB::connection("mysql_sb")->select("
            select ac.id,ac.id_buyer,ac.styleno,jd.id_jo, ac.kpno, mi.id_item, mi.itemdesc, k.unit, GROUP_CONCAT(DISTINCT sd.size ORDER BY sd.id ASC) sizes from jo_det jd
            inner join (select * from so where so_date >= '2023-01-01') so on jd.id_so = so.id
            inner join act_costing ac on so.id_cost = ac.id
            inner join bom_jo_item k on jd.id_jo = k.id_jo
            inner join masteritem mi on k.id_item = mi.id_gen
            left join so_det sd on sd.id = k.id_so_det
            where jd.cancel = 'N' and k.cancel = 'N' and mi.Mattype = 'F' and ac.id = '".$request->act_costing_id."'
            ".$additional."
            group by id_cost, k.id_item
        ");

        return json_encode($items ? $items : null);
    }

    public function getOutput(Request $request) {
        if ($request->department == "qc_fns_pck_return") {
            return $this->getOutputPackingReturn($request);
        }

        if ($request->kode_numbering) {
            $kodeNumbering = addQuotesAround($request->kode_numbering);
        } else {
            $kodeNumbering = "'no_filter'";
        }

        if ($request->department) {
            $department = ($request->department == "packing_po" ? "_packing_po" : ($request->department == "packing" ? "_packing" : ""));
        } else {
            $department = "";
        }

        $kodeNumberingOutput = collect(
            DB::connection("mysql_sb")->select("
                SELECT output.*, act_costing.kpno as ws, act_costing.styleno style, so_det.color, so_det.size, userpassword.username as sewing_line, ".($department && $department == "_packing_po" ? "'packing' as type" : ($department && $department == "_packing" ? "'finishing' as type" : "'qc' as type"))." FROM (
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

        return Datatables::of($kodeNumberingOutput)->toJson();
    }

    // QC Finishing Packing Return : return yang masih menunggu (rft), defect & reject mati
    private function getOutputPackingReturn(Request $request) {
        $kodeNumbering = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $request->kode_numbering))));

        $returnQuery = function ($table, $prefix) use ($kodeNumbering) {
            return DB::connection("mysql_sb")->table($table." as output")
                ->join("output_rfts_packing_po_return as retur", "retur.id", "=", "output.output_rfts_packing_po_return_id")
                ->leftJoin("output_defect_types", "output_defect_types.id", "=", "output.".$prefix."_type_id")
                ->whereIn("retur.kode_numbering", $kodeNumbering)
                ->selectRaw("retur.kode_numbering, 'qc fns pck retur' as type, retur.kpno as ws, retur.style, retur.color, retur.size, output.".$prefix."_status as status, retur.line_qc_finishing as sewing_line, output.updated_at, output_defect_types.defect_type as defect, output_defect_types.allocation");
        };

        $output = DB::connection("mysql_sb")->table("output_rfts_packing_po_return as retur")
            ->whereIn("retur.kode_numbering", $kodeNumbering)
            ->where("retur.status", "rft")
            ->selectRaw("retur.kode_numbering, 'qc fns pck retur' as type, retur.kpno as ws, retur.style, retur.color, retur.size, retur.status, retur.line_qc_finishing as sewing_line, retur.updated_at, '-' as defect, '-' as allocation")
            ->get()
            ->concat($returnQuery("output_defect_packing_po_return", "defect")->get())
            ->concat($returnQuery("output_reject_packing_po_return", "reject")->where("output.reject_status", "mati")->get());

        return Datatables::of($output)->toJson();
    }

    public function getMasterPlan(Request $request) {
        $masterPlanSql = MasterPlan::selectRaw('
                master_plan.id,
                master_plan.tgl_plan as tanggal,
                master_plan.id_ws as id_ws,
                act_costing.kpno as no_ws,
                act_costing.styleno as style,
                master_plan.color as color,
                master_plan.cancel
            ')->
            leftJoin('act_costing', 'act_costing.id', '=', 'master_plan.id_ws');

            // Date Filter
            if ($request->tanggal) {
                $masterPlanSql->whereRaw('master_plan.tgl_plan = "'.$request->tanggal.'"');
            } else {
                $masterPlanSql->whereRaw('YEAR(master_plan.tgl_plan) = "'.date('Y').'"');
            }

            // Line Filter
            if ($request->line) {
                $masterPlanSql->where('master_plan.sewing_line', $request->line);
            }

            $masterPlan = $masterPlanSql->
                orderBy('master_plan.tgl_plan', 'desc')->
                orderBy('act_costing.kpno', 'asc')->
                get();

        return $masterPlan;
    }

    public function getMasterPlanDetail($id = 0) {
        $masterPlan = MasterPlan::selectRaw('
                master_plan.id,
                master_plan.tgl_plan as tanggal,
                master_plan.id_ws as id_ws,
                act_costing.kpno as no_ws,
                act_costing.styleno as style,
                master_plan.color as color,
                master_plan.cancel,
                master_plan.jam_kerja,
                master_plan.smv,
                master_plan.man_power,
                master_plan.plan_target
            ')->
            leftJoin('act_costing', 'act_costing.id', '=', 'master_plan.id_ws')->
            where('master_plan.id', $id)->
            orderBy('master_plan.tgl_plan', 'desc')->
            orderBy('act_costing.kpno', 'asc')->
            first();

        return $masterPlan;
    }

    public function getMasterPlanOutput(Request $request) {
        $output = collect(
            DB::connection("mysql_sb")->select("
                SELECT output.*, act_costing.kpno as ws, act_costing.styleno style, so_det.color, so_det.size, userpassword.username as sewing_line FROM (
                    select master_plan_id, so_det_id, created_by, ".($request->department == "_packing_po" ? ' created_by_username, created_by_line, ' : '')." kode_numbering, id, created_at, updated_at, 'RFT' as status, '-' as defect, '-' as allocation from output_rfts".$request->department." as output_rfts WHERE status = 'NORMAL' and master_plan_id = '".$request->id."'
                    ".
                    (
                        $request->department != "_packing_po" ?
                            "
                                UNION
                                select master_plan_id, so_det_id, created_by, kode_numbering, output_defects.id, output_defects.created_at, output_defects.updated_at, UPPER(defect_status) as status, output_defect_types.defect_type as defect, output_defect_types.allocation from output_defects left join output_defect_types on output_defect_types.id = output_defects.defect_type_id WHERE master_plan_id = '".$request->id."'
                                UNION
                                select master_plan_id, so_det_id, created_by, kode_numbering, output_rejects.id, output_rejects.created_at, output_rejects.updated_at, UPPER(reject_status) as status, output_defect_types.defect_type as defect, output_defect_types.allocation from output_rejects left join output_defect_types on output_defect_types.id = output_rejects.reject_type_id WHERE reject_status = 'mati' and master_plan_id = '".$request->id."'
                            "
                        :
                        (
                            $request->department == "_packing_po" ?
                            "
                            UNION
                            select output_rejects.master_plan_id, output_rejects.so_det_id, output_rejects.created_by, created_by_username, created_by_line, output_rejects.kode_numbering, output_rejects.id, output_rejects.created_at, output_rejects.updated_at, 'mati' as status, output_defect_types.defect_type as defect, output_defect_types.allocation from output_rfts".$request->department." as output_rejects
                            LEFT JOIN output_rejects orj ON orj.id = output_rejects.reject_id and output_rejects.department = 'qc'
                            LEFT JOIN output_rejects_packing orp ON orp.id = output_rejects.reject_id and output_rejects.department = 'packing'
                            left join output_defect_types on output_defect_types.id = COALESCE(orj.reject_type_id, orp.reject_type_id)
                            WHERE output_rejects.type = 'reject' and output_rejects.master_plan_id = '".$request->id."'
                            "
                            :
                            ""
                        )
                    )
                    ."
                ) output
                ".(
                    $request->department == "_packing_po" ?
                        "left join userpassword on userpassword.username = output_rfts.created_by_line"
                    :
                    (
                        $request->department == "_packing" ?
                            "left join userpassword on userpassword.username = output_rfts.created_by"
                        :
                        (
                            "
                                left join user_sb_wip on user_sb_wip.id = output.created_by
                                left join userpassword on userpassword.line_id = user_sb_wip.line_id
                            "
                        )
                    )
                )."
                left join so_det on so_det.id = output.so_det_id
                left join so on so.id = so_det.id_so
                left join act_costing on act_costing.id = so.id_cost
            ")
        );

        return Datatables::of($output)->toJson();
    }

    public function getMasterPlanOutputSize(Request $request) {
        $output = collect(
            DB::connection("mysql_sb")->select("
                SELECT
                    sewing_line,
                    id_ws,
                    ws,
                    style,
                    color,
                    size,
                    dest,
                    ".(
                        $request->department == "_packing_po" ?
                            "
                                po_id,
                                po,
                            "
                        :
                            ""
                    )."
                    so_det_id,
                    master_plan_id,
                    CONCAT(master_plan_id, ws, style, color, size) `grouping`,
                    SUM(CASE WHEN status = 'RFT' THEN 1 ELSE 0 END) rft,
                    SUM(CASE WHEN status = 'defect' THEN 1 ELSE 0 END) defect,
                    SUM(CASE WHEN status = 'reworked' THEN 1 ELSE 0 END) rework,
                    SUM(CASE WHEN status = 'rejected' OR status = 'mati' THEN 1 ELSE 0 END) reject
                FROM
                (
                    SELECT output.*, act_costing.id as id_ws, act_costing.kpno as ws, act_costing.styleno style, so_det.color, so_det.size, so_det.dest, userpassword.username as sewing_line ".($request->department == "_packing_po" ? ", COALESCE(ppic_master_so.po, UPPER(NULLIF(output.alokasi, ''))) as po " : '')." FROM (
                        select master_plan_id, so_det_id, created_by, ".($request->department == "_packing_po" ? ' po_id, created_by_username, created_by_line, alokasi, ' : '')." kode_numbering, id, created_at, updated_at, 'RFT' as status, '-' as defect, '-' as allocation from output_rfts".$request->department." as output_rfts WHERE status = 'NORMAL' and master_plan_id = '".$request->id."' and ".\App\Services\OutputDateFilter::on("output_rfts.created_at", $request->tanggal)."
                        ".
                        (
                            $request->department != "_packing_po" ?
                                "
                                    UNION
                                    select master_plan_id, so_det_id, created_by, kode_numbering, output_defects.id, output_defects.created_at, output_defects.updated_at, UPPER(defect_status) as status, output_defect_types.defect_type as defect, output_defect_types.allocation from output_defects".$request->department." as output_defects left join output_defect_types on output_defect_types.id = output_defects.defect_type_id WHERE master_plan_id = '".$request->id."' and ".\App\Services\OutputDateFilter::onDefect($request->department, $request->tanggal)."
                                    UNION
                                    select master_plan_id, so_det_id, created_by, kode_numbering, output_rejects.id, output_rejects.created_at, output_rejects.updated_at, UPPER(reject_status) as status, output_defect_types.defect_type as defect, output_defect_types.allocation from output_rejects".$request->department." as output_rejects left join output_defect_types on output_defect_types.id = output_rejects.reject_type_id WHERE reject_status = 'mati' and master_plan_id = '".$request->id."' and ".\App\Services\OutputDateFilter::on("output_rejects.created_at", $request->tanggal)."
                                "
                            :
                            (
                                $request->department == "_packing_po" ?
                                "
                                UNION
                                select output_rejects.master_plan_id, output_rejects.so_det_id, output_rejects.created_by, output_rejects.po_id, created_by_username, created_by_line, output_rejects.alokasi, output_rejects.kode_numbering, output_rejects.id, output_rejects.created_at, output_rejects.updated_at, 'mati' as status, output_defect_types.defect_type as defect, output_defect_types.allocation from output_rfts".$request->department." as output_rejects
                                LEFT JOIN output_rejects orj ON orj.id = output_rejects.reject_id and output_rejects.department = 'qc'
                                LEFT JOIN output_rejects_packing orp ON orp.id = output_rejects.reject_id and output_rejects.department = 'packing'
                                left join output_defect_types on output_defect_types.id = COALESCE(orj.reject_type_id, orp.reject_type_id)
                                WHERE output_rejects.type = 'reject' and output_rejects.master_plan_id = '".$request->id."' and ".\App\Services\OutputDateFilter::on("output_rejects.created_at", $request->tanggal)."
                                "
                                :
                                ""
                            )
                        )
                        ."
                    ) output
                    ".(
                        $request->department == "_packing_po" ?
                            "left join userpassword on userpassword.username = output.created_by_line"
                        :
                        (
                            $request->department == "_packing" ?
                                "left join userpassword on userpassword.username = output.created_by"
                            :
                            (
                                "
                                    left join user_sb_wip on user_sb_wip.id = output.created_by
                                    left join userpassword on userpassword.line_id = user_sb_wip.line_id
                                "
                            )
                        )
                    )."
                    ".
                        (
                            $request->department == "_packing_po" ?
                                "
                                    left join laravel_nds.ppic_master_so on ppic_master_so.id = output.po_id
                                "
                            :
                                ""
                        )
                    ."
                    left join so_det on so_det.id = output.so_det_id
                    left join so on so.id = so_det.id_so
                    left join act_costing on act_costing.id = so.id_cost
                ) as output
                GROUP BY
                    master_plan_id,
                    ".(
                        $request->department == "_packing_po" ?
                            "
                                po_id,
                                po,
                            "
                        :
                            ""
                    )."
                    so_det_id
            ")
        );

        return $output;
    }

    public function getRejectIn(Request $request) {
        if ($request->kode_numbering) {
            $kodeNumbering = addQuotesAround($request->kode_numbering);
        } else {
            $kodeNumbering = "'no_filter'";
        }

        if ($request->department) {
            $department = $request->department == "packing" ? "_packing" : "";
        } else {
            $department = "";
        }

        $kodeNumberingOutput = RejectIn::selectRaw("
                output_reject_in.id,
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

        return Datatables::of($kodeNumberingOutput)->toJson();
    }

    public function getDefectInOut(Request $request) {
        if ($request->kode_numbering) {
            $kodeNumbering = addQuotesAround($request->kode_numbering);
        } else {
            $kodeNumbering = "'no_filter'";
        }

        $department = $request->department;

        $defectInOutList = DefectInOut::selectRaw("
            master_plan.id master_plan_id,
            master_plan.id_ws,
            master_plan.sewing_line,
            act_costing.kpno as ws,
            act_costing.styleno as style,
            master_plan.color as color,
            output_defect_in_out.created_at as time_in,
            output_defect_in_out.updated_at as time_out,
            output_defect_in_out.reworked_at as time_reworked,
            output_defects.defect_type_id,
            output_defect_types.defect_type,
            output_defect_areas.defect_area,
            output_defects.so_det_id,
            output_defect_in_out.kode_numbering,
            output_defect_in_out.output_type,
            output_defect_in_out.updated_at as defect_time,
            output_defect_in_out.status,
            output_defect_types.allocation,
            so_det.size
        ")->
        leftJoin(($department == 'packing' ? 'output_defects_packing' : ($department == 'qcf' ? 'output_check_finishing' : 'output_defects'))." as output_defects", "output_defects.id", "=", "output_defect_in_out.defect_id")->
        leftJoin("so_det", "so_det.id", "=", "output_defects.so_det_id")->
        leftJoin("master_plan", "master_plan.id", "=", "output_defects.master_plan_id")->
        leftJoin("act_costing", "act_costing.id", "=", "master_plan.id_ws")->
        leftJoin("output_defect_types", "output_defect_types.id", "=", "output_defects.defect_type_id")->
        leftJoin("output_defect_areas", "output_defect_areas.id", "=", "output_defects.defect_area_id")->
        whereNotNull("output_defects.id")->
        where("output_defect_in_out.output_type", $department)->
        whereRaw("YEAR(output_defect_in_out.created_at) = '".date("Y")."' AND output_defects.kode_numbering in (".$kodeNumbering.")")->
        groupBy("output_defect_in_out.id")->
        orderBy("output_defect_in_out.updated_at", "desc")->
        get();

        return Datatables::of($defectInOutList)->toJson();
    }

    public function exportDataSwitching(Request $request)
    {
        $tglAwal = $request->dateFrom;
        $tglAkhir = $request->dateTo;
        $source = $request->source ?? 'NDS';

        if($source == 'NDS'){
            $data = DB::connection("mysql")->select("
                SELECT
                    type_report,
                    DATE_FORMAT(from_tgl_saldo, '%d-%m-%Y') AS from_tgl_saldo,
                    from_no_ws,
                    from_buyer,
                    from_style,
                    from_color,
                    from_size,
                    from_panel,
                    from_part,
                    from_qty,
                    DATE_FORMAT(tgl_saldo, '%d-%m-%Y') AS tgl_saldo,
                    no_ws,
                    buyer,
                    style,
                    color,
                    size,
                    panel,
                    part,
                    qty
                FROM
                    wip_switching_adj
                WHERE
                    from_tgl_saldo BETWEEN '$tglAwal' AND '$tglAkhir'
                ORDER BY
                    id DESC
            ");
        }else{
            $data = DB::connection("mysql_sb")->select("
                SELECT
                    type_report,
                    DATE_FORMAT(from_tgl_saldo, '%d-%m-%Y') AS from_tgl_saldo,
                    from_no_ws,
                    from_buyer,
                    from_style,
                    from_color,
                    from_size,
                    from_panel,
                    from_part,
                    from_qty,
                    DATE_FORMAT(tgl_saldo, '%d-%m-%Y') AS tgl_saldo,
                    no_ws,
                    buyer,
                    style,
                    color,
                    size,
                    panel,
                    part,
                    qty
                FROM
                    wip_switching_adj
                WHERE
                    from_tgl_saldo BETWEEN '$tglAwal' AND '$tglAkhir'
                ORDER BY
                    id DESC
            ");
        }

        $filename = 'Switching_' . $tglAwal . '_' . $tglAkhir . '.xlsx';

        $excel = FastExcel::create('data');
        $sheet = $excel->getSheet();
        $sheet->writeRow(['Type Report', 'From Tgl Saldo', 'From No WS', 'From Buyer', 'From Style', 'From Color', 'From Size', 'From Panel', 'From Part', 'From Qty', 'Tgl Saldo', 'No WS', 'Buyer', 'Style', 'Color', 'Size', 'Panel', 'Part', 'Qty'], ['font-style' => 'bold']);

        collect($data)->chunk(1000)->each(function ($rows) use ($sheet) {
            foreach ($rows as $row) {
                $sheet->writeRow([
                    $row->type_report,
                    $row->from_tgl_saldo,
                    $row->from_no_ws,
                    $row->from_buyer,
                    $row->from_style,
                    $row->from_color,
                    $row->from_size,
                    $row->from_panel,
                    $row->from_part,
                    $row->from_qty,
                    $row->tgl_saldo,
                    $row->no_ws,
                    $row->buyer,
                    $row->style,
                    $row->color,
                    $row->size,
                    $row->panel,
                    $row->part,
                    $row->qty,
                ]);
            }
        });

        return $excel->download($filename);
    }
}
