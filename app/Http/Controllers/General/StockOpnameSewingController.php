<?php

namespace App\Http\Controllers\General;

use App\Http\Controllers\Controller;
use App\Models\Marker\Marker;
use App\Models\Part\Part;
use App\Models\Stocker\Stocker;
use DB;
use Excel;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class StockOpnameSewingController extends Controller
{

    public function index() {

        return view("general.tools.stock-opname-sewing");
    }

    public function contohUploadImport()
    {
        $path = public_path('assets/example/contoh-import-stock-opname-sewing.xlsx');
        return response()->download($path);
    }

    public function importData(Request $request)
    {
        $file = $request->file('file');

        $rows = Excel::toArray([], $file)[0];

        $data = [];

        foreach ($rows as $i => $row) {
            if ($i == 0) continue;

            if ($request->type == 'Finishing') {
                $data[] = [
                    'no_qr'     => $row[0] ?? null,
                    'worksheet' => $row[1] ?? null,
                    'style'     => $row[2] ?? null,
                    'color'     => $row[3] ?? null,
                    'size'      => $row[4] ?? null,
                    'proses'    => $row[5] ?? null,
                    'line'      => $row[6] ?? null,
                    'qty'       => $row[7] ?? null,
                ];
            } else {
                $data[] = [
                    'no_qr'     => $row[0] ?? null,
                    'worksheet' => $row[1] ?? null,
                    'style'     => $row[2] ?? null,
                    'color'     => $row[3] ?? null,
                    'size'      => $row[4] ?? null,
                    'line'      => $row[5] ?? null,
                    'qty'       => $row[6] ?? null,
                ];
            }
        }

        return response()->json([
            'status' => 200,
            'data' => $data
        ]);
    }

    public function store(Request $request)
    {
        $type = $request->type;
        $items = $request->items;

        foreach ($items as $item) {

            if ($type == 'QC Endline') {

                $dataWs = DB::table('master_sb_ws')
                    ->selectRaw("
                        id_so_det,
                        id_act_cost
                    ")
                    ->where('ws', $item['worksheet'])
                    ->where('styleno', $item['style'])
                    ->where('color', $item['color'])
                    ->where('size', $item['size'])
                    ->first();

                $dataMasterPlan = DB::connection('mysql_sb')->table('master_plan')
                    ->selectRaw("
                        master_plan.id
                    ")
                    ->leftJoin('laravel_nds.master_sb_ws', 'master_sb_ws.id_act_cost', '=', 'master_plan.id_ws')
                    ->where('master_sb_ws.ws', $item['worksheet'])
                    ->where('master_sb_ws.styleno', $item['style'])
                    ->where('master_sb_ws.color', $item['color'])
                    ->where('master_sb_ws.size', $item['size'])
                    ->where('master_plan.sewing_line', $item['line'])
                    ->whereDate('master_plan.tgl_plan', '2026-08-03')
                    ->first();
                // dd($dataMasterPlan);

                if (!$dataMasterPlan) {
                    $gambar = DB::connection('mysql_sb')
                        ->table('master_plan')
                        ->where('id_ws', $dataWs->id_act_cost)
                        ->orderByDesc('id')
                        ->value('gambar');

                    $idMasterPlan = DB::connection('mysql_sb')
                        ->table('master_plan')
                        ->insertGetId([
                            'id_plan'      => str_replace("-", "", date('Y-m-d')),
                            'tgl_plan'     => date('Y-m-d'),
                            'sewing_line'  => $item['line'],
                            'id_ws'        => $dataWs->id_act_cost,
                            'color'        => $item['color'],
                            'create_by'    => auth()->user()->username,
                            'smv'          => 0,
                            'jam_kerja'    => 0,
                            'man_power'    => 0,
                            'plan_target'  => 0,
                            'target_effy'  => 0,
                            'set_target'   => 0,
                            'gambar'       => $gambar,
                            'tgl_input'    => now(),
                            'cancel'       => 'N',
                        ]);
                } else {
                    $idMasterPlan = $dataMasterPlan->id;
                }

                // Jika ada QR
                if (!empty($item['no_qr'])) {
                    $dataDefect = DB::connection('mysql_sb')
                        ->table('output_defects')
                        ->where('defect_status', 'defect')
                        ->where('kode_numbering', $item['no_qr'])
                        ->first();

                    $dataSewing = DB::connection('mysql_sb')
                        ->table('output_rfts')
                        ->where('kode_numbering', $item['no_qr'])
                        ->first();

                    if (!$dataSewing) {

                        // Tidak ada defect → insert normal
                        if (!$dataDefect) {

                            DB::connection('mysql_sb')
                                ->table('output_rfts')
                                ->insert([
                                    'master_plan_id' => $idMasterPlan,
                                    'so_det_id'      => $dataWs->id_so_det,
                                    'status'         => 'NORMAL',
                                    'rework_id'      => null,
                                    'created_by'     => auth()->user()->id,
                                    'created_at'     => now(),
                                    'updated_at'     => now(),
                                    'kode_numbering' => $item['no_qr'],
                                    'no_cut_size'    => $item['no_qr'],
                                ]);
                        }

                        // Ada defect → proses rework
                        else {

                            DB::connection('mysql_sb')
                                ->table('output_defects')
                                ->where('id', $dataDefect->id)
                                ->update([
                                    'defect_status' => 'reworked',
                                    'updated_at'    => now(),
                                ]);

                            $reworkId = DB::connection('mysql_sb')
                                ->table('output_reworks')
                                ->insertGetId([
                                    'defect_id'  => $dataDefect->id,
                                    'status'     => 'NORMAL',
                                    'created_by' => auth()->user()->id,
                                    'created_at' => now(),
                                    'updated_at' => now(),
                                ]);

                            DB::connection('mysql_sb')
                                ->table('output_rfts')
                                ->insert([
                                    'master_plan_id' => $idMasterPlan,
                                    'so_det_id'      => $dataWs->id_so_det,
                                    'status'         => 'REWORK',
                                    'rework_id'      => $reworkId,
                                    'created_by'     => auth()->user()->id,
                                    'created_at'     => now(),
                                    'updated_at'     => now(),
                                    'kode_numbering' => $item['no_qr'],
                                    'no_cut_size'    => $item['no_qr'],
                                ]);
                        }
                    }
                }

                // Jika QR kosong
                // else {

                //     $jumlahSaatIni = DB::connection('mysql_sb')
                //         ->table('output_rfts')
                //         ->leftJoin('user_sb_wip', 'user_sb_wip.id', '=', 'output_rfts.created_by')
                //         ->leftJoin('userpassword', 'userpassword.line_id', '=', 'user_sb_wip.line_id')
                //         ->where('userpassword.username', $item['line'])
                //         ->where('so_det_id', $dataWs->id_so_det)
                //         ->whereNull('kode_numbering')
                //         ->count();

                //     dd($jumlahSaatIni);

                //     $kurang = $item['qty'] - $jumlahSaatIni;

                //     // Insert jika kurang
                //     if ($kurang > 0) {
                //         $insertData = [];
                        
                //         for ($i = 0; $i < $kurang; $i++) {
                //             $insertData[] = [
                //                 'master_plan_id' => $idMasterPlan,
                //                 'so_det_id'      => $dataWs->id_so_det,
                //                 'status'         => 'NORMAL',
                //                 'rework_id'      => null,
                //                 'created_by'     => auth()->user()->id,
                //                 'created_at'     => now(),
                //                 'updated_at'     => now(),
                //                 'kode_numbering' => null,
                //                 'no_cut_size'    => null,
                //             ];
                //         }

                //         DB::connection('mysql_sb')->table('output_rfts')->insert($insertData);
                //     }

                //     // Hapus jika kelebihan
                //     elseif ($kurang < 0) {

                //         $hapus = abs($kurang);

                //         $ids = DB::connection('mysql_sb')
                //             ->table('output_rfts')
                //             ->where('master_plan_id', $idMasterPlan)
                //             ->where('so_det_id', $dataWs->id_so_det)
                //             ->whereNull('kode_numbering')
                //             ->orderByDesc('id')
                //             ->limit($hapus)
                //             ->pluck('id');

                //         DB::connection('mysql_sb')->table('output_rfts')->whereIn('id', $ids)->delete();
                //     }
                // }
            } 
            // else if ($type == 'QC Finishing') {

            //     $dataWs = DB::table('master_sb_ws')
            //         ->selectRaw("
            //             id_so_det,
            //             id_act_cost
            //         ")
            //         ->where('ws', $item['worksheet'])
            //         ->where('styleno', $item['style'])
            //         ->where('color', $item['color'])
            //         ->where('size', $item['size'])
            //         ->first();

            //     $dataMasterPlan = DB::connection('mysql_sb')->table('master_plan')
            //         ->selectRaw("
            //             master_plan.id
            //         ")
            //         ->leftJoin('laravel_nds.master_sb_ws', 'master_sb_ws.id_act_cost', '=', 'master_plan.id_ws')
            //         ->where('master_sb_ws.ws', $item['worksheet'])
            //         ->where('master_sb_ws.styleno', $item['style'])
            //         ->where('master_sb_ws.color', $item['color'])
            //         ->where('master_sb_ws.size', $item['size'])
            //         ->where('master_plan.sewing_line', $item['line'])
            //         ->where('master_plan.tgl_plan', date('Y-m-d'))
            //         ->first();

            //     if (!$dataMasterPlan) {
            //         $gambar = DB::connection('mysql_sb')
            //             ->table('master_plan')
            //             ->where('id_ws', $dataWs->id_act_cost)
            //             ->orderByDesc('id')
            //             ->value('gambar');

            //         $idMasterPlan = DB::connection('mysql_sb')
            //             ->table('master_plan')
            //             ->insertGetId([
            //                 'id_plan'      => str_replace("-", "", date('Y-m-d')),
            //                 'tgl_plan'     => date('Y-m-d'),
            //                 'sewing_line'  => $item['line'],
            //                 'id_ws'        => $dataWs->id_act_cost,
            //                 'color'        => $item['color'],
            //                 'create_by'    => auth()->user()->username,
            //                 'smv'          => 0,
            //                 'jam_kerja'    => 0,
            //                 'man_power'    => 0,
            //                 'plan_target'  => 0,
            //                 'target_effy'  => 0,
            //                 'set_target'   => 0,
            //                 'gambar'       => $gambar,
            //                 'tgl_input'    => now(),
            //                 'cancel'       => 'N',
            //             ]);
            //     } else {
            //         $idMasterPlan = $dataMasterPlan->id;
            //     }

            //     // Jika ada QR
            //     if (!empty($item['no_qr'])) {
            //         $dataDefect = DB::connection('mysql_sb')
            //             ->table('output_defects_packing')
            //             ->where('defect_status', 'defect')
            //             ->where('kode_numbering', $item['no_qr'])
            //             ->first();

            //         $dataSewing = DB::connection('mysql_sb')
            //             ->table('output_rfts_packing')
            //             ->where('kode_numbering', $item['no_qr'])
            //             ->first();

            //         if (!$dataSewing) {

            //             // Tidak ada defect → insert normal
            //             if (!$dataDefect) {

            //                 DB::connection('mysql_sb')
            //                     ->table('output_rfts_packing')
            //                     ->insert([
            //                         'master_plan_id' => $idMasterPlan,
            //                         'so_det_id'      => $dataWs->id_so_det,
            //                         'status'         => 'NORMAL',
            //                         'rework_id'      => null,
            //                         'created_by'     => auth()->user()->username,
            //                         'created_at'     => now(),
            //                         'updated_at'     => now(),
            //                         'kode_numbering' => $item['no_qr'],
            //                         'no_cut_size'    => $item['no_qr'],
            //                     ]);
            //             }

            //             // Ada defect → proses rework
            //             else {

            //                 DB::connection('mysql_sb')
            //                     ->table('output_defects_packing')
            //                     ->where('id', $dataDefect->id)
            //                     ->update([
            //                         'defect_status' => 'reworked',
            //                         'updated_at'    => now(),
            //                         'reworked_by'   => auth()->user()->username,
            //                         'reworked_at'   => now(),
            //                     ]);

            //                 $reworkId = DB::connection('mysql_sb')
            //                     ->table('output_reworks_packing')
            //                     ->insertGetId([
            //                         'defect_id'  => $dataDefect->id,
            //                         'status'     => 'NORMAL',
            //                         'created_by' => auth()->user()->id,
            //                         'created_at' => now(),
            //                         'updated_at' => now(),
            //                     ]);

            //                 DB::connection('mysql_sb')
            //                     ->table('output_rfts_packing')
            //                     ->insert([
            //                         'master_plan_id' => $idMasterPlan,
            //                         'so_det_id'      => $dataWs->id_so_det,
            //                         'status'         => 'REWORK',
            //                         'rework_id'      => $reworkId,
            //                         'created_by'     => auth()->user()->username,
            //                         'created_at'     => now(),
            //                         'updated_at'     => now(),
            //                         'kode_numbering' => $item['no_qr'],
            //                         'no_cut_size'    => $item['no_qr'],
            //                     ]);
            //             }
            //         }
            //     }

            //     // Jika QR kosong
            //     else {

            //         $jumlahSaatIni = DB::connection('mysql_sb')
            //             ->table('output_rfts_packing')
            //             ->where('master_plan_id', $idMasterPlan)
            //             ->where('so_det_id', $dataWs->id_so_det)
            //             ->whereNull('kode_numbering')
            //             ->count();

            //         $kurang = $item['qty'] - $jumlahSaatIni;

            //         // Insert jika kurang
            //         if ($kurang > 0) {
            //             $insertData = [];
                        
            //             for ($i = 0; $i < $kurang; $i++) {
            //                 $insertData[] = [
            //                     'master_plan_id' => $idMasterPlan,
            //                     'so_det_id'      => $dataWs->id_so_det,
            //                     'status'         => 'NORMAL',
            //                     'rework_id'      => null,
            //                     'created_by'     => auth()->user()->username,
            //                     'created_at'     => now(),
            //                     'updated_at'     => now(),
            //                     'kode_numbering' => null,
            //                     'no_cut_size'    => null,
            //                 ];
            //             }

            //             DB::connection('mysql_sb')->table('output_rfts_packing')->insert($insertData);
            //         }

            //         // Hapus jika kelebihan
            //         elseif ($kurang < 0) {

            //             $hapus = abs($kurang);

            //             $ids = DB::connection('mysql_sb')
            //                 ->table('output_rfts_packing')
            //                 ->where('master_plan_id', $idMasterPlan)
            //                 ->where('so_det_id', $dataWs->id_so_det)
            //                 ->whereNull('kode_numbering')
            //                 ->orderByDesc('id')
            //                 ->limit($hapus)
            //                 ->pluck('id');

            //             DB::connection('mysql_sb')->table('output_rfts_packing')->whereIn('id', $ids)->delete();
            //         }
            //     }
            // } else if ($type == 'Finishing Proses') {

            //     $dataWs = DB::table('master_sb_ws')
            //         ->selectRaw("
            //             id_so_det,
            //             id_act_cost
            //         ")
            //         ->where('ws', $item['worksheet'])
            //         ->where('styleno', $item['style'])
            //         ->where('color', $item['color'])
            //         ->where('size', $item['size'])
            //         ->first();

            //     $dataMasterPlan = DB::connection('mysql_sb')->table('master_plan')
            //         ->selectRaw("
            //             master_plan.id
            //         ")
            //         ->leftJoin('laravel_nds.master_sb_ws', 'master_sb_ws.id_act_cost', '=', 'master_plan.id_ws')
            //         ->where('master_sb_ws.ws', $item['worksheet'])
            //         ->where('master_sb_ws.styleno', $item['style'])
            //         ->where('master_sb_ws.color', $item['color'])
            //         ->where('master_sb_ws.size', $item['size'])
            //         ->where('master_plan.sewing_line', $item['line'])
            //         ->where('master_plan.tgl_plan', date('Y-m-d'))
            //         ->first();

            //     if (!$dataMasterPlan) {
            //         $gambar = DB::connection('mysql_sb')
            //             ->table('master_plan')
            //             ->where('id_ws', $dataWs->id_act_cost)
            //             ->orderByDesc('id')
            //             ->value('gambar');

            //         $idMasterPlan = DB::connection('mysql_sb')
            //             ->table('master_plan')
            //             ->insertGetId([
            //                 'id_plan'      => str_replace("-", "", date('Y-m-d')),
            //                 'tgl_plan'     => date('Y-m-d'),
            //                 'sewing_line'  => $item['line'],
            //                 'id_ws'        => $dataWs->id_act_cost,
            //                 'color'        => $item['color'],
            //                 'create_by'    => auth()->user()->username,
            //                 'smv'          => 0,
            //                 'jam_kerja'    => 0,
            //                 'man_power'    => 0,
            //                 'plan_target'  => 0,
            //                 'target_effy'  => 0,
            //                 'set_target'   => 0,
            //                 'gambar'       => $gambar,
            //                 'tgl_input'    => now(),
            //                 'cancel'       => 'N',
            //             ]);
            //     } else {
            //         $idMasterPlan = $dataMasterPlan->id;
            //     }

            //     // Jika ada QR
            //     if (!empty($item['no_qr'])) {

            //         $dataSewing = DB::connection('mysql_sb')
            //             ->table('output_secondary_in')
            //             ->where('kode_numbering', $item['no_qr'])
            //             ->first();

            //         if (!$dataSewing) {

            //             $rftId = DB::connection('mysql_sb')
            //                 ->table('output_rfts')
            //                 ->insertGetId([
            //                     'master_plan_id' => $idMasterPlan,
            //                     'so_det_id'      => $dataWs->id_so_det,
            //                     'status'         => 'NORMAL',
            //                     'rework_id'      => null,
            //                     'created_by'     => auth()->user()->id,
            //                     'created_at'     => now(),
            //                     'updated_at'     => now(),
            //                     'kode_numbering' => $item['no_qr'],
            //                     'no_cut_size'    => $item['no_qr'],
            //                 ]);

            //             DB::connection('mysql_sb')
            //                 ->table('output_secondary_in')
            //                 ->insert([
            //                     'kode_numbering'        => $item['no_qr'],
            //                     'rft_id'                => $rftId,
            //                     'secondary_id'          => null,
            //                     'created_by'            => auth()->user()->id,
            //                     'created_by_username'   => auth()->user()->username,
            //                     'created_at'            => now(),
            //                     'updated_at'            => now(),
            //                 ]);
            //         }
            //     }

            //     // Jika QR kosong
            //     else {

            //         $jumlahSaatIni = DB::connection('mysql_sb')
            //             ->table('output_secondary_in')
            //             ->leftJoin('output_rfts', 'output_rfts.id', '=', 'output_secondary_in.rft_id')
            //             ->where('output_rfts.master_plan_id', $idMasterPlan)
            //             ->where('output_rfts.so_det_id', $dataWs->id_so_det)
            //             ->whereNull('output_secondary_in.kode_numbering')
            //             ->count();

            //         $kurang = $item['qty'] - $jumlahSaatIni;

            //         // Insert jika kurang
            //         if ($kurang > 0) {

            //             for ($i = 0; $i < $kurang; $i++) {

            //                 $rftId = DB::connection('mysql_sb')
            //                     ->table('output_rfts')
            //                     ->insertGetId([
            //                         'master_plan_id' => $idMasterPlan,
            //                         'so_det_id'      => $dataWs->id_so_det,
            //                         'status'         => 'NORMAL',
            //                         'rework_id'      => null,
            //                         'created_by'     => auth()->user()->id,
            //                         'created_at'     => now(),
            //                         'updated_at'     => now(),
            //                         'kode_numbering' => null,
            //                         'no_cut_size'    => null,
            //                     ]);

            //                 DB::connection('mysql_sb')
            //                     ->table('output_secondary_in')
            //                     ->insert([
            //                         'kode_numbering'      => null,
            //                         'rft_id'              => $rftId,
            //                         'secondary_id'        => null,
            //                         'created_by'          => auth()->user()->id,
            //                         'created_by_username' => auth()->user()->username,
            //                         'created_at'          => now(),
            //                         'updated_at'          => now(),
            //                     ]);
            //             }
            //         }

            //         // Hapus jika kelebihan
            //         elseif ($kurang < 0) {

            //             $hapus = abs($kurang);

            //             $dataHapus = DB::connection('mysql_sb')
            //                 ->table('output_secondary_in')
            //                 ->join('output_rfts', 'output_rfts.id', '=', 'output_secondary_in.rft_id')
            //                 ->where('output_rfts.master_plan_id', $idMasterPlan)
            //                 ->where('output_rfts.so_det_id', $dataWs->id_so_det)
            //                 ->whereNull('output_secondary_in.kode_numbering')
            //                 ->orderByDesc('output_rfts.id')
            //                 ->limit($hapus)
            //                 ->select(
            //                     'output_secondary_in.id as secondary_in_id',
            //                     'output_rfts.id as rft_id'
            //                 )
            //                 ->get();

            //             DB::connection('mysql_sb')
            //                 ->table('output_secondary_in')
            //                 ->whereIn('id', $dataHapus->pluck('secondary_in_id'))
            //                 ->delete();

            //             DB::connection('mysql_sb')
            //                 ->table('output_rfts')
            //                 ->whereIn('id', $dataHapus->pluck('rft_id'))
            //                 ->delete();
            //         }
            //     }
            // }
        }

        return response()->json([
            'status' => 200,
            'message' => 'Data berhasil disimpan'
        ]);
    }

    public function delete(Request $request)
    {
        if($request->source == 'NDS'){
            DB::connection('mysql')
                ->table('wip_adjustment')
                ->whereIn('id', $request->ids)
                ->delete();
        }else{
            DB::connection('mysql_sb')
                ->table('wip_adjustment')
                ->whereIn('id', $request->ids)
                ->delete();
        }

        return response()->json([
            'status' => 200,
            'message' => 'Data berhasil dihapus'
        ]);
    }

    public function getData(Request $request)
    {
        $type = $request->type;

        switch ($type) {
            case 'QC Endline':
                $data = DB::connection('mysql_so')->select("
    SELECT 
        *,
        kode_numbering AS no_qr,
        ws AS worksheet
    FROM nds_opname.opname_sewing_detail
    WHERE output_type = 'QCENDLINE'
      AND kode_numbering = '2026_7_451372'
      AND kode_numbering IS NOT NULL
    LIMIT 1
");
                break;

            case 'QC Finishing':
                $data = DB::select("
                    SELECT 
                        *,
                        kode_numbering AS no_qr,
                        ws AS worksheet
                    FROM nds_opname.opname_sewing_detail
                    WHERE output_type = 'QCFINISHING'
                    AND kode_numbering IS NOT NULL
                ");
                break;

            case 'Finishing Proses':
                $data = DB::select("
                    SELECT 
                        *,
                        kode_numbering AS no_qr,
                        ws AS worksheet,
                        secondary AS proses
                    FROM nds_opname.opname_sewing_detail
                    LEFT JOIN signalbit_erp.output_secondary_master ON output_secondary_master.id = opname_sewing_detail.secondary_id
                    WHERE output_type = 'FINISHINGPROCESS'
                    AND kode_numbering IS NOT NULL
                ");
                break;
            
            case 'Defect Sewing':
                $data = DB::select("
                    SELECT 
                        *,
                        kode_numbering AS no_qr,
                        ws AS worksheet
                    FROM nds_opname.opname_sewing_detail
                    WHERE output_type = 'DEFECT_SEWING'
                    AND kode_numbering IS NOT NULL
                ");
                break;

            case 'Defect Spotcleaning':
                $data = DB::select("
                    SELECT 
                        *,
                        kode_numbering AS no_qr,
                        ws AS worksheet
                    FROM nds_opname.opname_sewing_detail
                    WHERE output_type = 'DEFECT_SPOTCLEANING'
                    AND kode_numbering IS NOT NULL
                ");
                break;

            case 'Defect Mending':
                $data = DB::select("
                    SELECT 
                        *,
                        kode_numbering AS no_qr,
                        ws AS worksheet
                    FROM nds_opname.opname_sewing_detail
                    WHERE output_type = 'DEFECT_MENDING'
                    AND kode_numbering IS NOT NULL
                ");
                break;

            case 'QC Reject':
                $data = DB::select("
                    SELECT 
                        *,
                        kode_numbering AS no_qr,
                        ws AS worksheet
                    FROM nds_opname.opname_sewing_detail
                    WHERE output_type = 'REJECT'
                    AND kode_numbering IS NOT NULL
                ");
                break;

            default:
                $data = collect();
                break;
        }

        return response()->json([
            'status' => 200,
            'data' => $data
        ]);
    }
}