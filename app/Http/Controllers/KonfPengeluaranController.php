<?php

namespace App\Http\Controllers;

use App\Models\InMaterialFabric;
use App\Models\InMaterialFabricDet;
use App\Models\BppbDet;
use App\Models\BppbHeader;
use App\Models\BppbSB;
use Illuminate\Support\Facades\Auth;
use App\Models\Marker\MarkerDetail;
use App\Models\InMaterialLokasi;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;
use Carbon\Carbon;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\ImportLokasiMaterial;
use App\Models\Journal;
use App\Services\JurnalBpbService;
use App\Models\BpbSB;
use App\Http\Controllers\Traits\LogsActivity;
use DB;
use QrCode;
use DNS1D;
use PDF;

class KonfPengeluaranController extends Controller
{
    use LogsActivity;

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $additionalQuery = "";
            $keywordQuery = "";

            $data_inmaterial = DB::connection('mysql_sb')->select("select a.no_bppb,tgl_bppb,no_req,no_jo,buyer,tujuan,dok_bc,jenis_pengeluaran,no_invoice,no_daftar,tgl_daftar,CONCAT(a.created_by,' (',a.created_at, ') ') user_create,a.status,a.id, SUM(qty_out) qty, b.satuan from whs_bppb_h a inner join whs_bppb_det b on b.no_bppb = a.no_bppb where a.status = 'Pending' and a.tgl_bppb >= '2026-01-01' GROUP BY a.no_bppb order by no_bppb asc");


            return DataTables::of($data_inmaterial)->toJson();
        }

        $msupplier = DB::connection('mysql_sb')->table('mastersupplier')->select('id_supplier', 'Supplier')->where('tipe_sup', '=', 'S')->get();
        $mtypebc = DB::connection('mysql_sb')->table('masterpilihan')->select('id', 'nama_pilihan')->where('kode_pilihan', '=', 'JENIS_DOK_IN')->get();
        $pch_type = DB::connection('mysql_sb')->table('whs_master_pilihan')->select('id', 'nama_pilihan')->where('type_pilihan', '=', 'Purchasing_type')->where('status', '=', 'Active')->get();
        $status = DB::connection('mysql_sb')->table('whs_master_pilihan')->select('id', 'nama_pilihan')->where('type_pilihan', '=', 'Status_material')->where('status', '=', 'Active')->get();
        $arealok = DB::connection('mysql_sb')->table('whs_master_area')->select('id', 'area')->where('status', '=', 'active')->get();
        $unit = DB::connection('mysql_sb')->table('whs_master_unit')->select('id', 'nama_unit')->where('status', '=', 'active')->get();

        return view("konfirmasi.konfirmasi-pengeluaran", ['status' => $status,'pch_type' => $pch_type,'mtypebc' => $mtypebc,'msupplier' => $msupplier,'arealok' => $arealok,'unit' => $unit,"page" => "dashboard-warehouse"]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */

    public function getdatapengeluaran(Request $request)
    {

    $det_item = DB::connection('mysql_sb')->select("select no_bppb,kpno,styleno,a.id_jo,a.id_item,goods_code,itemdesc, sum(qty_out) qty,satuan from whs_bppb_det a
inner join masteritem b on b.id_item = a.id_item
left join (select id_jo,kpno,styleno from act_costing ac inner join so on ac.id=so.id_cost inner join jo_det jod on so.id=jod.id_so group by id_jo) tmpjo on tmpjo.id_jo=a.id_jo where no_bppb = '" . $request->no_bppb . "' GROUP BY no_bppb,a.id_jo,a.id_item");

        $html = '<div class="table-responsive">
            <table id="tableshow" class="table table-head-fixed table-bordered table-striped w-100">
                <thead>
                    <tr>
                        <th class="text-center" style="font-size: 0.6rem;">No WS</th>
                        <th class="text-center" style="font-size: 0.6rem;">Style</th>
                        <th class="text-center" style="font-size: 0.6rem;">ID JO</th>
                        <th class="text-center" style="font-size: 0.6rem;">ID Item</th>
                        <th class="text-center" style="font-size: 0.6rem;">Nama Item</th>
                        <th class="text-center" style="font-size: 0.6rem;">Qty</th>
                        <th class="text-center" style="font-size: 0.6rem;">Satuan</th>
                    </tr>
                </thead>
                <tbody>';
            $jml_qty_sj = 0;
            $jml_qty_ak = 0;
            $x = 1;
        foreach ($det_item as $detitem) {
            $html .= ' <tr>
                        <td> '.$detitem->kpno.'</td>
                        <td> '.$detitem->styleno.'</td>
                        <td> '.$detitem->id_jo.'</td>
                        <td> '.$detitem->id_item.'</td>
                        <td> '.$detitem->itemdesc.'</td>
                        <td> '.$detitem->qty.'</td>
                        <td> '.$detitem->satuan.'</td>
                       </tr>';
                       $x++;
        }

        $html .= '</tbody>
            </table>
        </div>';

        return $html;
    }


    public function approvepengeluaranall(Request $request)
{
    $timestamp = Carbon::now();
    $approved = [];
    $failed = [];

    foreach ($request->id_bpb as $i => $id_bpb) {
        $check = $request->chek_id[$i] ?? 0;
        if ($check <= 0) continue;

        try {
            DB::connection('mysql_sb')->beginTransaction();
            DB::connection('mysql_sb')->enableQueryLog();

            // Update status BPPB
            BppbHeader::where('no_bppb', $id_bpb)->update([
                'status' => 'Approved',
                'approved_by' => Auth::user()->name,
                'approved_date' => $timestamp,
            ]);

            BppbSB::where('bppbno_int', $id_bpb)->update([
                'confirm' => 'Y',
                'confirm_by' => Auth::user()->name,
                'confirm_date' => $timestamp,
            ]);

            // Jurnal dibuat dari SQL yang sama dengan menu Repost Jurnal BPB di aplikasi
            // AP - lihat App\Services\JurnalBpbService. Cara lama menyusun jurnalnya di
            // PHP dan salah di dua hal: nilainya tidak dibulatkan sehingga bisa lebih
            // dari 4 desimal lalu dipotong oleh kolomnya, dan hanya grup kategori
            // pertama yang dijurnal kalau satu dokumen berisi campuran kategori item.
            $barisJurnal = JurnalBpbService::tulisBppb($id_bpb);

            $this->logRawQueryActivity('Approve BPPB Return', $id_bpb, DB::connection('mysql_sb')->getQueryLog());
            DB::connection('mysql_sb')->flushQueryLog();

            DB::connection('mysql_sb')->commit();
            $approved[] = $id_bpb;

        } catch (\Throwable $e) {
            DB::connection('mysql_sb')->rollBack();
            DB::connection('mysql_sb')->flushQueryLog();
            $failed[] = ['id_bpb' => $id_bpb, 'message' => $e->getMessage()];
        }
    }

    return response()->json([
        "status" => 200,
        "message" => count($failed) > 0 ? "Sebagian data gagal diapprove" : "Approved Data Successfully",
        "total" => count($approved) + count($failed),
        "approved_count" => count($approved),
        "approved" => $approved,
        "failed" => $failed,
    ]);
}



    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */


    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Stocker\Stocker  $stocker
     * @return \Illuminate\Http\Response
     */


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




}
