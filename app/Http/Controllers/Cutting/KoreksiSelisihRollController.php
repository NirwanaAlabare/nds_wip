<?php

namespace App\Http\Controllers\Cutting;

use App\Http\Controllers\Controller;
use App\Services\KoreksiSelisihRollService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Yajra\DataTables\Facades\DataTables;
use DB;

/**
 * Cutting Tools > Koreksi Selisih Roll
 * Menyamakan qty scanned_item dengan saldo Report Mutasi Fabric Barcode untuk roll yang sedang tidak aktif.
 */
class KoreksiSelisihRollController extends Controller
{
    const KUNCI_CARI = 'koreksi-selisih-roll-cari';
    const HASIL_CARI = 'koreksi-selisih-roll-hasil';

    public function index()
    {
        return view('cutting.tools.koreksi-selisih-roll', [
            'page' => 'dashboard-cutting',
            'adaTabel' => Schema::hasTable('koreksi_selisih_roll'),
            'hasilCari' => Cache::get(self::HASIL_CARI),
        ]);
    }

    /**
     * Riwayat koreksi yang sudah dibuat.
     */
    public function list(Request $request)
    {
        if (!Schema::hasTable('koreksi_selisih_roll')) {
            return DataTables::of([])->make(true);
        }

        $data = DB::table('koreksi_selisih_roll as k')->
            leftJoin('scanned_item as si', 'si.id_roll', '=', 'k.id_roll')->
            selectRaw("k.*, si.qty qty_sekarang, si.detail_item")->
            when($request->status, fn ($q) => $q->where('k.status', $request->status));

        return DataTables::of($data)->
            order(fn ($q) => $q->orderBy('k.id', 'desc'))->
            make(true);
    }

    /**
     * Cari roll tidak aktif yang beda dengan report. Hasilnya disimpan sementara supaya tidak perlu cari ulang.
     */
    public function cari()
    {
        if (!Schema::hasTable('koreksi_selisih_roll')) {
            return ['status' => 400, 'message' => 'Tabel koreksi_selisih_roll belum dibuat.'];
        }

        ini_set('max_execution_time', 3600);
        ini_set('memory_limit', '2048M');

        // Query report untuk semua roll berat, jangan sampai jalan dobel
        $kunci = Cache::lock(self::KUNCI_CARI, 3600);
        if (!$kunci->get()) {
            return ['status' => 400, 'message' => 'Pencarian sedang berjalan, tunggu sampai selesai dulu.'];
        }

        try {
            $mulai = microtime(true);
            $hasil = app(KoreksiSelisihRollService::class)->cariRoll();

            $hasil['waktu'] = date('Y-m-d H:i:s');
            $hasil['oleh'] = Auth::user() ? Auth::user()->username : 'System';
            $hasil['lama'] = round(microtime(true) - $mulai);

            Cache::put(self::HASIL_CARI, $hasil, now()->addDay());

            return ['status' => 200, 'hasil' => $hasil];
        } catch (\Throwable $e) {
            return ['status' => 400, 'message' => 'Gagal mencari roll.<br>'.$e->getMessage()];
        } finally {
            $kunci->release();
        }
    }

    public function proses(Request $request)
    {
        $request->validate(['id_roll' => 'required|string']);

        ini_set('max_execution_time', 600);

        return app(KoreksiSelisihRollService::class)->proses(trim($request->id_roll));
    }

    public function batal(Request $request)
    {
        $request->validate([
            'id' => 'required|integer',
            'alasan' => 'required|string|max:500',
        ]);

        ini_set('max_execution_time', 600);

        return app(KoreksiSelisihRollService::class)->batal($request->id, $request->alasan);
    }
}
