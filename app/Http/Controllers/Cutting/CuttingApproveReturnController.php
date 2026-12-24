<?php

namespace App\Http\Controllers\Cutting;

use App\Http\Controllers\Controller;
use App\Models\Cutting\CuttingReturnFabric;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;
use Carbon\Carbon;

/**
 * Approve Retur Fabric Cutting.
 *
 * - Approve : kolom approved = 1 & approved_by diisi. Kolom status tidak diubah
 *             (tetap PENDING sampai diterima Warehouse).
 * - Reject  : retur dibatalkan, sama seperti tombol Batalkan di halaman Retur Fabric
 *             (data retur dihapus, saldo roll dikembalikan). Tidak bisa kalau sudah diterima Warehouse.
 * - Belum approve = approved masih null / 0, termasuk yang sudah diterima Warehouse.
 */
class CuttingApproveReturnController extends Controller
{
    /**
     * Halaman utama.
     */
    public function index(Request $request)
    {
        return view("cutting.cutting-approve-return.cutting-approve-return", ['page' => 'dashboard-cutting', "subPageGroup" => "cutting-approve", "subPage" => "cutting-approve-return"]);
    }

    /**
     * Daftar retur, per halaman.
     * Filter: status (pending / approved / kosong = semua), pencarian (barcode, item, warna, user).
     */
    public function cuttingReturnData(Request $request)
    {
        $tanggalFrom = $request->tanggalFrom;
        $tanggalTo = $request->tanggalTo;

        // Info item diambil dari scanned_item (1 baris per roll)
        $query = CuttingReturnFabric::selectRaw("
                retur_inmaterial_barcode_cutting.*,
                scanned_item.id_item,
                scanned_item.detail_item,
                scanned_item.color,
                scanned_item.lot,
                users.username approved_by_username
            ")->
            leftJoin("laravel_nds.scanned_item", "scanned_item.id_roll", "=", "retur_inmaterial_barcode_cutting.id_roll")->
            leftJoin("laravel_nds.users", "users.id", "=", "retur_inmaterial_barcode_cutting.approved_by");

        if ($request->status == "pending") {
            $query->whereRaw("IFNULL(approved, 0) != 1");
        }

        if ($request->status == "approved") {
            $query->where("approved", 1);
        }

        if ($request->search) {
            $like = "%" . $request->search . "%";

            $query->whereRaw("(
                retur_inmaterial_barcode_cutting.id_roll LIKE ? OR
                scanned_item.detail_item LIKE ? OR
                scanned_item.color LIKE ? OR
                retur_inmaterial_barcode_cutting.created_by_username LIKE ?
            )", [$like, $like, $like, $like]);
        }

        if ($tanggalFrom) {
            $query->where("tanggal", ">=", $tanggalFrom);
        }

        if ($tanggalTo) {
            $query->where("tanggal", "<=", $tanggalTo);
        }

        if ($request->table) {
            $data = $query->orderBy("retur_inmaterial_barcode_cutting.id", "desc")->get();
        } else {
            $data = $query->orderBy("retur_inmaterial_barcode_cutting.id", "desc")->paginate(20);
        }

        // Jumlah untuk kotak ringkasan (tidak ikut filter)
        $count = CuttingReturnFabric::selectRaw("
                COUNT(*) total,
                IFNULL(SUM(IFNULL(approved, 0) != 1), 0) pending,
                IFNULL(SUM(approved = 1), 0) approved
            ")->
            first();

        if ($request->table) { 
            return DataTables::of($data)->toJson();
        } else {
            return response()->json([
                'data' => $data->items(),
                'total' => $data->total(),
                'page' => $data->currentPage(),
                'last_page' => $data->lastPage(),
                'count' => $count,
            ]);
        }

        return "Hell nah";
    }

    /**
     * Approve retur.
     */
    public function approve($id = null)
    {
        $result = DB::connection('mysql_sb')->transaction(function () use ($id) {
            $retur = CuttingReturnFabric::where('id', $id)->lockForUpdate()->first();

            $error = $this->cekRetur($retur);
            if ($error) {
                return $error;
            }

            $retur->update([
                'approved' => 1,
                'approved_by' => Auth::user()->id,
                'approved_at' => Carbon::now(),
            ]);

            return ['status' => 200, 'message' => 'Retur Roll : ' . $retur->id_roll . ' Nomer : ' . $retur->no_ri . ' berhasil di-approve.'];
        });

        return response()->json($result, $result['status']);
    }

    /**
     * Unapprove retur.
     */
    public function unapprove($id = null)
    {
        $result = DB::connection('mysql_sb')->transaction(function () use ($id) {
            $retur = CuttingReturnFabric::where('id', $id)->lockForUpdate()->first();

            $error = $this->cekReturWarehouse($retur);
            if ($error) {
                return $error;
            }

            $retur->update([
                'approved' => null,
                'approved_by' => null,
                'approved_at' => null,
            ]);

            return ['status' => 200, 'message' => 'Approve retur Roll : ' . $retur->id_roll . ' Nomer : ' . $retur->no_ri . ' berhasil dibatalkan.'];
        });

        return response()->json($result, $result['status']);
    }

    /**
     * Reject retur : retur dibatalkan & saldo roll dikembalikan.
     */
    public function reject($id = null)
    {
        $error = $this->cekRetur(CuttingReturnFabric::where('id', $id)->first());
        if ($error) {
            return response()->json($error, $error['status']);
        }

        return app(CuttingReturnController::class)->destroy($id);
    }

    /**
     * Mass Approve retur.
     */
    public function massApprove(Request $request)
    {
        $ids = $request->ids;

        $result = DB::connection('mysql_sb')->transaction(function () use ($ids) {
            if(!$ids || count($ids) < 1) {
                return ['status' => 400, 'message' => 'Retur tidak ditemukan.'];
            }

            $message = "";
            foreach ($ids as $id) {
                $retur = CuttingReturnFabric::where('id', $id)->lockForUpdate()->first();

                $error = $this->cekRetur($retur);
                if ($error) {
                    return $error;
                }

                $retur->update([
                    'approved' => 1,
                    'approved_by' => Auth::user()->id,
                    'approved_at' => Carbon::now(),
                ]);

                $message .= 'Retur ' . $retur->id_roll . ' berhasil di-approve. <br>';
            }

            return ['status' => 200, 'message' => $message];
        });

        return response()->json($result, $result['status']);
    }

    /**
     * Unapprove retur.
     */
    public function massUnapprove(Request $request)
    {
        $ids = $request->ids;

        $result = DB::connection('mysql_sb')->transaction(function () use ($ids) {
            if(!$ids || count($ids) < 1) {
                return ['status' => 400, 'message' => 'Retur tidak ditemukan.'];
            }

            $message = "";
            foreach ($ids as $id) {
                $retur = CuttingReturnFabric::where('id', $id)->lockForUpdate()->first();

                $error = $this->cekReturWarehouse($retur);
                if ($error) {
                    return $error;
                }

                $retur->update([
                    'approved' => NULL,
                    'approved_by' => NULL,
                    'approved_at' => NULL,
                ]);

                $message .= 'Approve retur ' . $retur->id_roll . ' berhasil dibatalkan. <br>';
            }

            return ['status' => 200, 'message' => $message];
        });

        return response()->json($result, $result['status']);
    }

    /**
     * Reject retur : retur dibatalkan & saldo roll dikembalikan.
     */
    public function massReject(Request $request)
    {
        $ids = $request->ids;

        $result = DB::connection('mysql_sb')->transaction(function () use ($ids) {
            if(!$ids || count($ids) < 1) {
                return ['status' => 400, 'message' => 'Retur tidak ditemukan.'];
            }

            $message = "";
            foreach ($ids as $id) {
                $retur = CuttingReturnFabric::where('id', $id)->first();

                $error = $this->cekRetur(CuttingReturnFabric::where('id', $id)->first());
                if ($error) {
                    return response()->json($error, $error['status']);
                }

                app(CuttingReturnController::class)->destroy($id);

                $message .= 'Retur ' . $retur->id_roll . ' berhasil di-reject. <br>';
            }

            return ['status' => 200, 'message' => $message];
        });

        return response()->json($result, $result['status']);
    }

    /**
     * Retur hanya bisa diproses kalau belum di-approve.
     * (Reject retur yang sudah diterima Warehouse ditolak di CuttingReturnController::destroy)
     * Hasil: null kalau boleh, array status & message kalau tidak.
     */
    private function cekRetur($retur)
    {
        if (!$retur) {
            return ['status' => 404, 'message' => 'Data retur tidak ditemukan.'];
        }

        if ($retur->approved == 1) {
            return ['status' => 400, 'message' => 'Retur ' . $retur->id_roll . ' sudah di-approve.'];
        }

        return null;
    }

    private function cekReturWarehouse($retur) {
        if ($retur) {
            $whsLokasiInmaterial = DB::connection("mysql_sb")->table("whs_lokasi_inmaterial")->where("no_barcode", $retur->id_roll)->where("no_dok", $retur->no_ri)->first();

            if ($whsLokasiInmaterial) {
                return ['status' => 400, 'message' => 'Retur Roll : ' . $retur->id_roll . ' Nomor : ' . $retur->no_ri . ' sudah diterima gudang.'];
            }
        }

        return null;
    }
}
