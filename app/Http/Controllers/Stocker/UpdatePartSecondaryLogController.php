<?php

namespace App\Http\Controllers\Stocker;

use App\Http\Controllers\Controller;
use App\Services\PartService;
use DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\Facades\DataTables;

/**
 * Riwayat update part secondary, ditulis lewat logHistory() di PartController ke activity_log_history.
 * properties : before & after (lihat PartService@partSecondarySnapshot), deleted (transaksi DC yang ikut terhapus).
 */
class UpdatePartSecondaryLogController extends Controller
{
    const ACTIVITIES = ['updatePartSecondary', 'updatePartSecondaryComplement'];

    // Transaksi yang bisa di-restore
    const TABLES = [
        'secondary_inhouse_in_input' => 'Secondary Inhouse In',
        'secondary_inhouse_input'    => 'Secondary Inhouse Out',
        'secondary_in_input'         => 'Secondary In',
    ];

    public function index()
    {
        return view('stocker.tools.update-part-secondary-log', [
            'page' => 'dashboard-stocker',
        ]);
    }

    public function list(Request $request)
    {
        $validated = $request->validate([
            'date_from' => 'required|date_format:Y-m-d',
            'date_to' => 'required|date_format:Y-m-d|after_or_equal:date_from',
        ]);

        $logs = $this->logQuery()->
            where('l.created_at', '>=', $validated['date_from'].' 00:00:00')->
            where('l.created_at', '<=', $validated['date_to'].' 23:59:59');

        return DataTables::of($logs)->
            addColumn('sebelum', fn ($log) => $this->secondaryText(json_decode($log->properties, true)['before'] ?? []))->
            addColumn('sesudah', fn ($log) => $this->secondaryText(json_decode($log->properties, true)['after'] ?? []))->
            addColumn('total_deleted', fn ($log) => array_sum(array_map('count', json_decode($log->properties, true)['deleted'] ?? [])))->
            addColumn('restored_at', fn ($log) => json_decode($log->properties, true)['restored_at'] ?? null)->
            removeColumn('properties')->
            filterColumn('user_name', fn ($query, $keyword) => $query->where('users.username', 'like', '%'.$keyword.'%'))->
            toJson();
    }

    public function detail(Request $request)
    {
        $log = $this->logQuery()->where('l.id', $request->id)->first();
        if (!$log) {
            return response()->json(['message' => 'Log tidak ditemukan.'], 404);
        }

        $properties = json_decode($log->properties, true);

        $deleted = [];
        foreach (self::TABLES as $table => $label) {
            if (!empty($properties['deleted'][$table])) {
                $deleted[] = ['label' => $label, 'rows' => $properties['deleted'][$table]];
            }
        }

        return response()->json([
            'id' => $log->id,
            'before' => array_merge($properties['before']['part_detail'], ['secondary' => $this->secondaryText($properties['before'])]),
            'after' => array_merge($properties['after']['part_detail'], ['secondary' => $this->secondaryText($properties['after'])]),
            'deleted' => $deleted,
            'restored_at' => $properties['restored_at'] ?? null,
            'restored_by' => $properties['restored_by'] ?? null,
        ]);
    }

    /**
     * Kembalikan transaksi yang terhapus, dengan ID aslinya.
     * Secondary part harus sudah dikembalikan dulu lewat form edit part, karena form itu yang
     * menyesuaikan tujuan stocker & DC, dan menghapus transaksi yang tidak sesuai secondary-nya.
     */
    public function restore(Request $request, PartService $partService)
    {
        $request->validate(['id' => 'required|integer']);

        return DB::transaction(function () use ($request, $partService) {
            $reject = fn ($message) => ['status' => 400, 'message' => $message];

            $log = DB::table('activity_log_history')->
                where('id', $request->id)->
                where('subject_type', 'Part')->
                whereIn('activity', self::ACTIVITIES)->
                lockForUpdate()->
                first();
            if (!$log) {
                return $reject('Log tidak ditemukan.');
            }

            $properties = json_decode($log->properties, true);
            $deleted = array_intersect_key($properties['deleted'] ?? [], self::TABLES);

            if (!$deleted) {
                return $reject('Tidak ada transaksi yang terhapus pada log ini.');
            }

            if (!empty($properties['restored_at'])) {
                return $reject('Log ini sudah di-restore pada '.$properties['restored_at'].'.');
            }

            $current = $partService->partSecondarySnapshot($log->subject_id);
            if (array_column($current['secondaries'], 'master_secondary_id') != array_column($properties['before']['secondaries'], 'master_secondary_id')) {
                return $reject('Kembalikan dulu secondary part ini lewat form edit part secondary menjadi : <br><b>'.e($this->secondaryText($properties['before'])).'</b>');
            }

            if (checkClosingDate(collect($deleted)->flatten(1)->min('tgl_trans'))) {
                return $reject('Data tidak dapat di-restore karena periode sudah ditutup.');
            }

            $inserted = [];
            $skipped = 0;
            foreach ($deleted as $table => $rows) {
                $qrStockers = array_column($rows, 'id_qr_stocker');
                $rowKey = fn ($row) => $row['id_qr_stocker'].'|'.$row['urutan'];

                $validStockers = DB::table('stocker_input')->
                    whereIn('id_qr_stocker', $qrStockers)->
                    whereRaw("(cancel IS NULL OR cancel != 'Y')")->
                    pluck('id', 'id_qr_stocker');

                // Stocker yang sudah di-scan lagi setelah transaksinya terhapus
                $rescanned = DB::table($table)->
                    whereIn('id_qr_stocker', $qrStockers)->
                    get(['id_qr_stocker', 'urutan'])->
                    keyBy(fn ($row) => $rowKey((array) $row));

                $restoreRows = array_filter($rows, fn ($row) => isset($validStockers[$row['id_qr_stocker']]) && !isset($rescanned[$rowKey($row)]));
                foreach (array_chunk($restoreRows, 500) as $chunk) {
                    DB::table($table)->insert($chunk);
                }

                $inserted[] = self::TABLES[$table].' : <b>'.count($restoreRows).'</b> baris';
                $skipped += count($rows) - count($restoreRows);
            }

            $properties['restored_at'] = now()->toDateTimeString();
            $properties['restored_by'] = Auth::user()->username;
            DB::table('activity_log_history')->where('id', $log->id)->update(['properties' => json_encode($properties)]);

            return [
                'status' => 200,
                'message' => implode('<br>', $inserted).($skipped ? '<br><br>Dilewati (sudah di-scan lagi / stocker cancel) : '.$skipped.' baris' : ''),
            ];
        });
    }

    private function logQuery()
    {
        return DB::table('activity_log_history as l')->
            select('l.id', 'l.created_at', 'l.activity', 'l.properties', 'users.username as user_name', 'part.kode', 'part.act_costing_ws', 'part.panel', 'master_part.nama_part')->
            leftJoin('users', 'users.id', '=', 'l.user_id')->
            leftJoin('part_detail', 'part_detail.id', '=', DB::raw('CAST(l.subject_id AS UNSIGNED)'))->
            leftJoin('part', 'part.id', '=', 'part_detail.part_id')->
            leftJoin('master_part', 'master_part.id', '=', 'part_detail.master_part_id')->
            where('l.subject_type', 'Part')->
            whereIn('l.activity', self::ACTIVITIES);
    }

    private function secondaryText(array $snapshot): string
    {
        return implode(', ', array_map(fn ($row) => $row['tujuan'].' - '.$row['proses'], $snapshot['secondaries'] ?? [])) ?: '-';
    }
}
