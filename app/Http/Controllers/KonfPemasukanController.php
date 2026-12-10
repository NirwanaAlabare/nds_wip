<?php

namespace App\Http\Controllers;

use App\Models\InMaterialFabric;
use App\Models\InMaterialFabricDet;
use App\Models\Bpb;
use App\Models\Tempbpb;
use App\Models\InMaterialLokTemp;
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
use App\Http\Controllers\Traits\ChecksNomorDaftar;
use DB;
use QrCode;
use DNS1D;
use PDF;

class KonfPemasukanController extends Controller
{
    use LogsActivity, ChecksNomorDaftar;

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

            // belum_daftar = 1: selain INHOUSE, nomor daftar di bpb masih kosong -> tetap tampil, tapi tidak bisa diapprove
            $bpb_belum_daftar = $this->sqlNoIntBelumDaftar('bpb', "select no_dok from whs_inmaterial_fabric where status = 'Pending' and tgl_dok >= '2026-01-01'");
            $data_inmaterial = DB::connection('mysql_sb')->select("select a.*,COALESCE(qty_lok,0) qty_lok,round((round(COALESCE(qty,0),4) - round(COALESCE(qty_lok,0),4)),2) qty_balance, if(nd.no_int is null,0,1) belum_daftar from (select b.id,b.no_dok,b.tgl_dok,b.tgl_shipp,b.type_dok,b.no_po,b.supplier,b.no_invoice,b.type_bc,b.no_daftar,b.tgl_daftar, b.type_pch,CONCAT(b.created_by,' (',b.created_at, ') ') user_create,b.status,round(sum(COALESCE(qty_good,0)),2) qty, unit from whs_inmaterial_fabric_det a inner join whs_inmaterial_fabric b on b.no_dok = a.no_dok where a.status = 'Y' and b.tgl_dok >= '2026-01-01' GROUP BY b.id) a left JOIN
                (select no_dok nodok,round(SUM(qty_sj),2) qty_lok from whs_lokasi_inmaterial where status = 'Y' GROUP BY no_dok) b on b.nodok = a.no_dok
                left join ($bpb_belum_daftar) nd on nd.no_int = a.no_dok where status = 'Pending' order by no_dok asc");


            return DataTables::of($data_inmaterial)->toJson();
        }

        $msupplier = DB::connection('mysql_sb')->table('mastersupplier')->select('id_supplier', 'Supplier')->where('tipe_sup', '=', 'S')->get();
        $mtypebc = DB::connection('mysql_sb')->table('masterpilihan')->select('id', 'nama_pilihan')->where('kode_pilihan', '=', 'JENIS_DOK_IN')->get();
        $pch_type = DB::connection('mysql_sb')->table('whs_master_pilihan')->select('id', 'nama_pilihan')->where('type_pilihan', '=', 'Purchasing_type')->where('status', '=', 'Active')->get();
        $status = DB::connection('mysql_sb')->table('whs_master_pilihan')->select('id', 'nama_pilihan')->where('type_pilihan', '=', 'Status_material')->where('status', '=', 'Active')->get();
        $arealok = DB::connection('mysql_sb')->table('whs_master_area')->select('id', 'area')->where('status', '=', 'active')->get();
        $unit = DB::connection('mysql_sb')->table('whs_master_unit')->select('id', 'nama_unit')->where('status', '=', 'active')->get();

        return view("konfirmasi.konfirmasi-penerimaan", ['status' => $status,'pch_type' => $pch_type,'mtypebc' => $mtypebc,'msupplier' => $msupplier,'arealok' => $arealok,'unit' => $unit,"page" => "dashboard-warehouse"]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */

    public function getdatapenerimaan(Request $request)
    {

        $det_item = DB::connection('mysql_sb')->select("select no_dok,kpno,styleno,a.id_jo,a.id_item,goods_code,itemdesc, sum(qty_sj) qty,satuan from whs_lokasi_inmaterial a
            inner join masteritem b on b.id_item = a.id_item
            left join (select id_jo,kpno,styleno from act_costing ac inner join so on ac.id=so.id_cost inner join jo_det jod on so.id=jod.id_so group by id_jo) tmpjo on tmpjo.id_jo=a.id_jo where no_dok = '" . $request->no_bpb . "' GROUP BY no_dok,a.id_jo,a.id_item");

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


    public function approvematerialall(Request $request)
    {
        $timestamp = Carbon::now();
        $approved = [];
        $failed = [];

        foreach ($request->id_bpb as $i => $id_bpb) {

            $check = $request->chek_id[$i] ?? 0;
            if ($check <= 0) continue;

            // selain INHOUSE wajib sudah ada nomor daftar (update dokumen pabean di signalbit), yang masih kosong tidak diapprove
            if ($this->belumNomorDaftar('bpb', $id_bpb)) {
                // keterangan ditampilkan di daftar gagal (view), dan dokumennya tidak ikut "Coba Lagi"
                $failed[] = ['id_bpb' => $id_bpb, 'message' => 'Nomor daftar masih kosong', 'keterangan' => 'No. Daftar masih kosong'];
                continue;
            }

            try {
                DB::connection('mysql_sb')->beginTransaction();
                DB::connection('mysql_sb')->enableQueryLog();

            // Update status di InMaterialFabric
                InMaterialFabric::where('no_dok', $id_bpb)->update([
                    'status' => 'Approved',
                    'approved_by' => Auth::user()->name,
                    'approved_date' => $timestamp,
                ]);

            // Update status di BpbSB
                BpbSB::where('bpbno_int', $id_bpb)->update([
                    'confirm' => 'Y',
                    'confirm_by' => Auth::user()->name,
                    'confirm_date' => $timestamp,
                ]);

            // Update qty di DB mysql_sb jika bpbno_int ada
                $sqlbpb = DB::connection('mysql_sb')->select(
                    "select bpbno_int from bpb where bpbno_int = ? and bpbno_int like '%RI%' limit 1",
                    [$id_bpb]
                );

                $bpbnya = $sqlbpb ? $sqlbpb[0]->bpbno_int : '-';
                if ($bpbnya != '-') {
                    // GK/RI dari Barcode menyimpan qty di qty_temp (qty = 0) sampai dikonfirmasi.
                    // GK/RI dari Supplier langsung menyimpan qty (qty_temp = 0), jadi jangan ditimpa jadi 0.
                    DB::connection('mysql_sb')->update(
                        "update bpb set qty = qty_temp where bpbno_int = ? and COALESCE(qty_temp, 0) > 0",
                        [$id_bpb]
                    );
                }

                // Jurnal dibuat dari SQL yang sama dengan menu Repost Jurnal BPB di aplikasi
                // AP - lihat App\Services\JurnalBpbService. Cara lama menyusun jurnalnya di
                // PHP dan salah di dua hal: nilainya dibulatkan 2 desimal padahal kolomnya 4
                // desimal, dan hanya grup kategori pertama yang dijurnal kalau satu dokumen
                // berisi campuran kategori item.
                $barisJurnal = JurnalBpbService::tulisBpb($id_bpb);

                $this->logRawQueryActivity('Approve BPB', $id_bpb, DB::connection('mysql_sb')->getQueryLog());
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
