<?php

namespace App\Services;

use App\Models\Part\PartForm;
use App\Models\Cutting\ScannedItem;
use App\Models\Cutting\FormCutInput;
use App\Models\Cutting\FormCutInputDetail;
use App\Models\Cutting\FormCutInputDetailLap;
use App\Models\Cutting\FormCutInputDetailOutput;
use App\Models\Cutting\FormCutInputDetailOutputLog;
use App\Models\Cutting\FormCutInputDetailDelete;
use App\Models\Cutting\FormCutAlokasiGantiRejectPanel;
use App\Models\Cutting\FormCutRejectBarcode;
use App\Models\Cutting\PenerimaanCutting;
use App\Models\Cutting\Piping;
use App\Models\Cutting\PipingProcessDetail;
use Illuminate\Http\Request;
use Illuminate\HttpRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use DB;
use Carbon\Carbon;

class CuttingService
{
    /**
     * Tanggal mulai output form_cut_input_detail_output digenerate per part detail (Y-m-d).
     * Form dengan tanggal (waktu_selesai -> waktu_mulai -> tgl_form_cut) sebelum tanggal ini
     * digenerate tanpa part detail (part_detail_id null).
     * null = semua form digenerate per part detail.
     */
    const OUTPUT_PER_PART_DETAIL_START_DATE = '2026-11-01';

    private function sanitizePayloadDates(array $data): array
    {
        // Hapus relasi Eloquent yang sering ikut ter-serialize
        unset(
            $data['form_cut_input_detail_laps'],
            $data['form_cut_input_detail'],
            $data['marker_details'],
            $data['marker'],
            $data['form_cut_inputs']
        );

        // Format kolom timestamp ISO-8601 (UTC) ke Local Timezone (WIB)
        $dateColumns = ['created_at', 'updated_at', 'deleted_at', 'edited_at'];

        foreach ($dateColumns as $column) {
            if (!empty($data[$column])) {
                $data[$column] = Carbon::parse($data[$column])
                    ->setTimezone(config('app.timezone', 'Asia/Jakarta')) // Pergeseran +7 jam ke WIB
                    ->format('Y-m-d H:i:s');
            }
        }

        return $data;
    }

    public function undoStep($id)
    {
        $user = Auth::user();

        DB::beginTransaction();

        try {
            $currentForm = FormCutInput::find($id);

            if (!$currentForm) {
                return response()->json([
                    "status" => 400,
                    "message" => "Form tidak ditemukan",
                ], 400);
            }

            if (in_array($currentForm->status, ["SPREADING", "SELESAI PENGERJAAN"])) {
                return response()->json([
                    "status" => 400,
                    "message" => "Form tidak dapat diundo.",
                ], 400);
            }

            $affectedRollIds = [];

            switch ($currentForm->status) {
                case "PENGERJAAN MARKER":
                    $currentMarker = $currentForm->marker;

                    if ($currentMarker) {
                        $hasOtherForm = $currentMarker->formCutInputs()
                            ->where("id", "!=", $currentForm->id)
                            ->exists();

                        if ($hasOtherForm) {
                            return response()->json([
                                "status" => 400,
                                "message" => "Marker tidak dapat dihapus/diundo karena sedang digunakan oleh Form Cut lain.",
                            ], 400);
                        }

                        $currentMarkerDetails = $currentMarker->markerDetails;

                        DB::table('form_cut_undo_redo_logs')->insert([
                            'form_cut_input_id'   => $currentForm->id,
                            'step_type'           => 'marker',
                            'payload'             => json_encode([
                                'marker'         => $currentMarker->toArray(),
                                'marker_details' => $currentMarkerDetails ? $currentMarkerDetails->toArray() : []
                            ]),
                            'created_by'          => $user->id ?? null,
                            'created_by_username' => $user->username ?? null,
                            'created_at'          => now(),
                            'updated_at'          => now(),
                        ]);

                        $currentForm->marker_id = null;
                        $currentForm->id_marker = null;

                        if ($currentMarkerDetails && $currentMarkerDetails->count() > 0) {
                            foreach ($currentMarkerDetails as $currentMarkerDetail) {
                                $currentMarkerDetail->delete();
                            }
                        }

                        $currentMarker->delete();

                    } else {
                        $currentForm->status = 'SPREADING';
                    }
                    break;

                case "PENGERJAAN FORM CUTTING":
                    DB::table('form_cut_undo_redo_logs')->insert([
                        'form_cut_input_id'   => $currentForm->id,
                        'step_type'           => 'status_change',
                        'payload'             => json_encode([
                            'from_status' => $currentForm->status,
                            'to_status'   => 'SPREADING'
                        ]),
                        'created_by'          => $user->id ?? null,
                        'created_by_username' => $user->username ?? null,
                        'created_at'          => now(),
                        'updated_at'          => now(),
                    ]);

                    $currentForm->status = 'SPREADING';
                    break;

                case "PENGERJAAN FORM CUTTING DETAIL":
                    $targetStatus = ($currentForm->tipe_form_cut == "MANUAL")
                        ? 'PENGERJAAN MARKER'
                        : 'PENGERJAAN FORM CUTTING';

                    DB::table('form_cut_undo_redo_logs')->insert([
                        'form_cut_input_id'   => $currentForm->id,
                        'step_type'           => 'status_change',
                        'payload'             => json_encode([
                            'from_status' => $currentForm->status,
                            'to_status'   => $targetStatus
                        ]),
                        'created_by'          => $user->id ?? null,
                        'created_by_username' => $user->username ?? null,
                        'created_at'          => now(),
                        'updated_at'          => now(),
                    ]);

                    $currentForm->status = $targetStatus;
                    break;

                case "PENGERJAAN FORM CUTTING SPREAD":
                    $formDetails = $currentForm->formCutInputDetails;

                    if ($formDetails->isEmpty()) {
                        $currentForm->status = 'PENGERJAAN FORM CUTTING DETAIL';
                    } else {
                        $currentFormDetail = $formDetails->sortByDesc("created_at")->first();

                        if ($currentFormDetail) {
                            $isDeleted = false;

                            switch ($currentFormDetail->status) {
                                case "complete":
                                    DB::table('form_cut_undo_redo_logs')->insert([
                                        'form_cut_input_id'   => $currentForm->id,
                                        'step_type'           => 'detail_spread',
                                        'payload'             => json_encode([
                                            'detail'        => $currentFormDetail->toArray(),
                                            'status_before' => 'complete'
                                        ]),
                                        'created_by'          => $user->id ?? null,
                                        'created_by_username' => $user->username ?? null,
                                        'created_at'          => now(),
                                        'updated_at'          => now(),
                                    ]);

                                    $currentFormDetail->status = "not complete";
                                    break;

                                case "not complete":
                                    if (!empty($currentFormDetail->id_roll)) {
                                        $affectedRollIds[] = $currentFormDetail->id_roll;
                                    }

                                    $laps = $currentFormDetail->formCutInputDetailLaps;

                                    if ($laps && $laps->count() > 0) {
                                        $lastLap = $laps->last();

                                        DB::table('form_cut_undo_redo_logs')->insert([
                                            'form_cut_input_id'   => $currentForm->id,
                                            'step_type'           => 'detail_lap',
                                            'payload'             => json_encode([
                                                'detail_id' => $currentFormDetail->id,
                                                'id_roll'   => $currentFormDetail->id_roll,
                                                'lastLap'   => $lastLap->toArray()
                                            ]),
                                            'created_by'          => $user->id ?? null,
                                            'created_by_username' => $user->username ?? null,
                                            'created_at'          => now(),
                                            'updated_at'          => now(),
                                        ]);

                                        $lastLap->delete();
                                    } else {
                                        $checkExtensionTimeRecord = FormCutInputDetail::where("form_cut_id", $currentFormDetail->form_cut_id)
                                            ->where("id_roll", $currentFormDetail->id_roll)
                                            ->where("qty", ">", $currentFormDetail->qty)
                                            ->where("created_at", "<=", $currentFormDetail->created_at)
                                            ->where("id", "!=", $currentFormDetail->id)
                                            ->where("status", "extension complete")
                                            ->orderBy("created_at", "desc")
                                            ->first();

                                        DB::table('form_cut_undo_redo_logs')->insert([
                                            'form_cut_input_id'   => $currentForm->id,
                                            'step_type'           => 'detail_spread',
                                            'payload'             => json_encode([
                                                'detail'               => $currentFormDetail->toArray(),
                                                'status_before'        => 'not complete',
                                                'extension_record_id'  => $checkExtensionTimeRecord ? $checkExtensionTimeRecord->id : null
                                            ]),
                                            'created_by'          => $user->id ?? null,
                                            'created_by_username' => $user->username ?? null,
                                            'created_at'          => now(),
                                            'updated_at'          => now(),
                                        ]);

                                        $checkSimilarTimeRecord = DB::table("form_cut_input_detail")
                                            ->where("form_cut_id", $currentFormDetail->form_cut_id)
                                            ->where("id_roll", $currentFormDetail->id_roll)
                                            ->where("qty", $currentFormDetail->qty)
                                            ->where("id", "!=", $currentFormDetail->id)
                                            ->first();

                                        if (!$checkSimilarTimeRecord) {
                                            $formCutDetailRoll = ScannedItem::where("id_roll", $currentFormDetail->id_roll)->first();
                                            if ($formCutDetailRoll) {
                                                $formCutDetailRoll->qty_pakai = max(0, $formCutDetailRoll->qty_pakai - round($currentFormDetail->total_pemakaian_roll, 2));
                                                $formCutDetailRoll->qty += round(($currentFormDetail->qty ?? 0) - ($currentFormDetail->sisa_kain ?? 0), 2);
                                                $formCutDetailRoll->save();
                                            }
                                        }

                                        if ($checkExtensionTimeRecord) {
                                            $checkExtensionTimeRecord->status = 'extension';
                                            $checkExtensionTimeRecord->save();
                                        }

                                        $currentFormDetail->delete();
                                        $isDeleted = true;
                                    }
                                    break;

                                case "extension complete":
                                    DB::table('form_cut_undo_redo_logs')->insert([
                                        'form_cut_input_id'   => $currentForm->id,
                                        'step_type'           => 'detail_spread',
                                        'payload'             => json_encode([
                                            'detail'        => $currentFormDetail->toArray(),
                                            'status_before' => 'extension complete'
                                        ]),
                                        'created_by'          => $user->id ?? null,
                                        'created_by_username' => $user->username ?? null,
                                        'created_at'          => now(),
                                        'updated_at'          => now(),
                                    ]);

                                    $currentFormDetail->status = "extension";
                                    break;

                                case "extension":
                                    DB::table('form_cut_undo_redo_logs')->insert([
                                        'form_cut_input_id'   => $currentForm->id,
                                        'step_type'           => 'detail_spread',
                                        'payload'             => json_encode([
                                            'detail'        => $currentFormDetail->toArray(),
                                            'status_before' => 'extension'
                                        ]),
                                        'created_by'          => $user->id ?? null,
                                        'created_by_username' => $user->username ?? null,
                                        'created_at'          => now(),
                                        'updated_at'          => now(),
                                    ]);

                                    $needExtensionDetail = $formDetails->firstWhere("id", $currentFormDetail->id_sambungan);
                                    if ($needExtensionDetail) {
                                        $needExtensionDetail->status = "not complete";
                                        $needExtensionDetail->save();

                                        if (!empty($needExtensionDetail->id_roll)) {
                                            $affectedRollIds[] = $needExtensionDetail->id_roll;
                                        }
                                    }

                                    if (!empty($currentFormDetail->id_roll)) {
                                        $affectedRollIds[] = $currentFormDetail->id_roll;
                                    }

                                    $checkSimilarTimeRecord = DB::table("form_cut_input_detail")
                                        ->where("form_cut_id", $currentFormDetail->form_cut_id)
                                        ->where("id_roll", $currentFormDetail->id_roll)
                                        ->where("qty", $currentFormDetail->qty)
                                        ->where("id", "!=", $currentFormDetail->id)
                                        ->first();

                                    if (!$checkSimilarTimeRecord) {
                                        $formCutDetailRoll = ScannedItem::where("id_roll", $currentFormDetail->id_roll)->first();
                                        if ($formCutDetailRoll) {
                                            $formCutDetailRoll->qty_pakai = max(0, $formCutDetailRoll->qty_pakai - round($currentFormDetail->total_pemakaian_roll, 2));
                                            $formCutDetailRoll->qty += round($currentFormDetail->total_pemakaian_roll, 2);
                                            $formCutDetailRoll->save();
                                        }
                                    }

                                    $currentFormDetail->delete();
                                    $isDeleted = true;
                                    break;

                                case "need extension":
                                    DB::table('form_cut_undo_redo_logs')->insert([
                                        'form_cut_input_id'   => $currentForm->id,
                                        'step_type'           => 'detail_spread',
                                        'payload'             => json_encode([
                                            'detail'        => $currentFormDetail->toArray(),
                                            'status_before' => 'need extension'
                                        ]),
                                        'created_by'          => $user->id ?? null,
                                        'created_by_username' => $user->username ?? null,
                                        'created_at'          => now(),
                                        'updated_at'          => now(),
                                    ]);

                                    $extensionDetail = $formDetails->firstWhere("id_sambungan", $currentFormDetail->id);
                                    if ($extensionDetail) {
                                        if (!empty($extensionDetail->id_roll)) {
                                            $affectedRollIds[] = $extensionDetail->id_roll;
                                        }
                                        $extensionDetail->delete();
                                    }

                                    $currentFormDetail->status = "not complete";
                                    break;

                                default:
                                    $currentForm->status = 'PENGERJAAN FORM CUTTING DETAIL';
                                    break;
                            }

                            if (!$isDeleted) {
                                $currentFormDetail->save();
                            }
                        }
                    }
                    break;
            }

            $currentForm->save();

            $uniqueRollIds = array_unique($affectedRollIds);
            foreach ($uniqueRollIds as $rollId) {
                $this->fixChainedQty($rollId, null);
            }

            DB::commit();

            return response()->json([
                "status" => 200,
                "message" => "Status form di undo ke '" . $currentForm->status . "'",
            ], 200);

        } catch (\Throwable $e) {
            DB::rollBack();

            Log::error("Undo Form Cut Error: " . $e->getMessage(), [
                'form_cut_id' => $id,
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                "status" => 500,
                "message" => "Terjadi kesalahan saat melakukan undo: " . $e->getMessage(),
            ], 500);
        }
    }

    public function redoStep($id)
    {
        DB::beginTransaction();

        try {
            $currentForm = FormCutInput::find($id);

            if (!$currentForm) {
                return response()->json([
                    "status"  => 400,
                    "message" => "Form tidak ditemukan",
                ], 400);
            }

            $lastLog = DB::table('form_cut_undo_redo_logs')
                ->where('form_cut_input_id', $currentForm->id)
                ->orderByDesc('id')
                ->first();

            if (!$lastLog) {
                return response()->json([
                    "status"  => 400,
                    "message" => "Tidak ada riwayat undo yang dapat di-redo.",
                ], 400);
            }

            $payload = json_decode($lastLog->payload, true);
            $affectedRollIds = [];

            switch ($lastLog->step_type) {

                case 'marker':
                    if (isset($payload['marker'])) {
                        $markerData = $this->sanitizePayloadDates($payload['marker']);
                        $newMarker = Marker::updateOrCreate(['id' => $markerData['id'] ?? null], $markerData);

                        $currentForm->id_marker = $newMarker->id;
                        if (array_key_exists('marker_id', $currentForm->getAttributes())) {
                            $currentForm->marker_id = $newMarker->id;
                        }
                    }

                    if (isset($payload['marker_details']) && is_array($payload['marker_details'])) {
                        foreach ($payload['marker_details'] as $detailData) {
                            $detailData = $this->sanitizePayloadDates($detailData);
                            MarkerDetail::updateOrCreate(['id' => $detailData['id'] ?? null], $detailData);
                        }
                    }

                    $currentForm->status = 'PENGERJAAN MARKER';
                    break;

                case 'detail_lap':
                    if (isset($payload['lastLap'])) {
                        $lapData = $this->sanitizePayloadDates($payload['lastLap']);
                        FormCutInputDetailLap::updateOrCreate(['id' => $lapData['id'] ?? null], $lapData);

                        if (!empty($payload['id_roll'])) {
                            $affectedRollIds[] = $payload['id_roll'];
                        }
                    }
                    break;

                case 'detail_spread':
                    if (isset($payload['detail'])) {
                        $detailData = $this->sanitizePayloadDates($payload['detail']);
                        $statusBefore = $payload['status_before'] ?? 'not complete';
                        $extensionRecordId = $payload['extension_record_id'] ?? null;

                        $detailId = $detailData['id'] ?? null;
                        $searchKey = $detailId ? ['id' => $detailId] : ['form_cut_id' => $currentForm->id];

                        $restoredDetail = FormCutInputDetail::updateOrCreate($searchKey, $detailData);

                        if ($extensionRecordId) {
                            $extRecord = FormCutInputDetail::find($extensionRecordId);
                            if ($extRecord) {
                                $extRecord->status = 'extension complete';
                                $extRecord->save();
                            }
                        }

                        if (!empty($restoredDetail->id_roll)) {
                            $affectedRollIds[] = $restoredDetail->id_roll;

                            $formCutDetailRoll = ScannedItem::where("id_roll", $restoredDetail->id_roll)->first();
                            if ($formCutDetailRoll) {
                                $pemakaian = round($restoredDetail->total_pemakaian_roll ?? 0, 2);
                                $sisaAwal = round(($restoredDetail->qty ?? 0) - ($restoredDetail->sisa_kain ?? 0), 2);

                                $formCutDetailRoll->qty_pakai = round($formCutDetailRoll->qty_pakai + $pemakaian, 2);

                                $reduceQty = ($statusBefore == 'extension complete' || $statusBefore == 'extension')
                                    ? $pemakaian
                                    : $sisaAwal;

                                $formCutDetailRoll->qty = max(0, round($formCutDetailRoll->qty - $reduceQty, 2));
                                $formCutDetailRoll->save();
                            }
                        }
                    }
                    break;

                case 'status_change':
                    if (isset($payload['from_status'])) {
                        $currentForm->status = $payload['from_status'];
                    }
                    break;
            }

            $currentForm->save();

            DB::table('form_cut_undo_redo_logs')->where('id', $lastLog->id)->delete();

            $uniqueRollIds = array_unique($affectedRollIds);
            foreach ($uniqueRollIds as $rollId) {
                $this->fixChainedQty($rollId, null);
            }

            DB::commit();

            return response()->json([
                "status"  => 200,
                "message" => "Redo berhasil. Status form kembali ke '" . $currentForm->status . "'",
            ], 200);

        } catch (\Throwable $e) {
            DB::rollBack();

            Log::error("Redo Form Cut Error: " . $e->getMessage(), [
                'form_cut_id' => $id,
                'trace'       => $e->getTraceAsString()
            ]);

            return response()->json([
                "status"  => 500,
                "message" => "Terjadi kesalahan saat melakukan redo: " . $e->getMessage(),
            ], 500);
        }
    }

    public function isRollUsed($idRoll, $time = false) {
        $isRollUsed = FormCutInputDetail::where("id_roll", $idRoll)->exists() ||
                    Piping::where("id_roll", $idRoll)->exists() ||
                    PipingProcessDetail::where("id_roll", $idRoll)->exists() ||
                    DB::table("form_cut_alokasi_gr_panel_barcode")->where("barcode", $idRoll)->exists() ||
                    FormCutRejectBarcode::where("barcode", $idRoll)->exists();

        if ($isRollUsed) {
            if ($time) {
                // FIX 1: Ubah $rollId jadi $idRoll
                if ($idRoll) {
                    // FIX 2: Gunakan Parameter Binding untuk keamanan & efisiensi
                    $query = "
                        WITH latest_input AS (
                            SELECT
                                id_roll,
                                ROUND(
                                    CASE
                                        WHEN status IN ('extension', 'extension complete') THEN qty - total_pemakaian_roll
                                        ELSE sisa_kain
                                    END,
                                    2
                                ) AS sisa_kain,
                                COALESCE(created_at, updated_at) AS ts,
                                ROW_NUMBER() OVER (
                                    PARTITION BY id_roll
                                    ORDER BY COALESCE(created_at, updated_at) ASC
                                ) AS rn
                            FROM form_cut_input_detail
                            WHERE id_roll = ?
                        ),
                        latest_piping AS (
                            SELECT
                                id_roll,
                                qty,
                                qty_sisa AS sisa_kain,
                                created_at AS ts,
                                ROW_NUMBER() OVER (
                                    PARTITION BY id_roll
                                    ORDER BY created_at ASC
                                ) AS rn
                            FROM form_cut_piping
                            WHERE id_roll = ?
                        ),
                        latest_gr_panel AS (
                            SELECT
                                barcode AS id_roll,
                                sisa_kain,
                                COALESCE(created_at, updated_at) AS ts,
                                ROW_NUMBER() OVER (
                                    PARTITION BY barcode
                                    ORDER BY COALESCE(created_at, updated_at) ASC
                                ) AS rn
                            FROM form_cut_alokasi_gr_panel_barcode
                            WHERE barcode = ?
                        ),
                        latest_reject_barcode AS (
                            SELECT
                                barcode AS id_roll,
                                sisa_kain,
                                COALESCE(created_at, updated_at) AS ts,
                                ROW_NUMBER() OVER (
                                    PARTITION BY barcode
                                    ORDER BY COALESCE(created_at, updated_at) ASC
                                ) AS rn
                            FROM form_cut_reject_barcode
                            WHERE barcode = ?
                        ),
                        agg AS (
                            SELECT id_roll, MIN(DATE(created_at)) created_at, MAX(max_qty) max_qty, SUM(total_pakai_qty) total_pakai_qty
                            FROM (
                                SELECT
                                    id_roll,
                                    created_at,
                                    MAX(qty) AS max_qty,
                                    SUM(total_pemakaian_roll + short_roll) AS total_pakai_qty
                                FROM form_cut_input_detail
                                WHERE id_roll = ?
                                GROUP BY id_roll, created_at

                                UNION ALL

                                SELECT
                                    id_roll,
                                    created_at,
                                    MAX(qty) AS max_qty,
                                    SUM(piping) AS total_pakai_qty
                                FROM form_cut_piping
                                WHERE id_roll = ?
                                GROUP BY id_roll, created_at

                                UNION ALL

                                SELECT
                                    barcode AS id_roll,
                                    created_at,
                                    MAX(qty_roll) AS max_qty,
                                    SUM(qty_pakai) AS total_pakai_qty
                                FROM form_cut_alokasi_gr_panel_barcode
                                WHERE barcode = ?
                                GROUP BY barcode, created_at

                                UNION ALL

                                SELECT
                                    barcode AS id_roll,
                                    created_at,
                                    MAX(qty_roll) AS max_qty,
                                    SUM(COALESCE(qty_pakai, 0) + COALESCE(qty_reject, 0)) AS total_pakai_qty
                                FROM form_cut_reject_barcode
                                WHERE barcode = ?
                                GROUP BY barcode, created_at
                            ) form
                            GROUP BY id_roll
                        ),
                        combined_latest AS (
                            SELECT id_roll, sisa_kain, ts FROM latest_input WHERE rn = 1
                            UNION ALL
                            SELECT id_roll, sisa_kain, ts FROM latest_piping WHERE rn = 1
                            UNION ALL
                            SELECT id_roll, sisa_kain, ts FROM latest_gr_panel WHERE rn = 1
                            UNION ALL
                            SELECT id_roll, sisa_kain, ts FROM latest_reject_barcode WHERE rn = 1
                        ),
                        latest_sisa_overall AS (
                            SELECT id_roll, ts, sisa_kain
                            FROM (
                                SELECT *,
                                    ROW_NUMBER() OVER (
                                        PARTITION BY id_roll
                                        ORDER BY ts ASC
                                    ) AS rn
                                FROM combined_latest
                            ) t
                            WHERE rn = 1
                        )
                        SELECT
                            si.id_roll,
                            si.qty_in,
                            si.qty,
                            agg.total_pakai_qty,
                            latest_sisa_overall.sisa_kain,
                            COALESCE(latest_sisa_overall.ts, agg.created_at) as created_at
                        FROM scanned_item si
                        LEFT JOIN agg ON si.id_roll = agg.id_roll
                        INNER JOIN latest_sisa_overall ON si.id_roll = latest_sisa_overall.id_roll
                        WHERE si.id_roll = ?
                    ";

                    $roll = collect(DB::select($query, [
                        $idRoll, $idRoll, $idRoll, $idRoll, $idRoll, $idRoll, $idRoll
                    ]));

                    if ($roll->isNotEmpty()) {
                        return $roll->first()->created_at;
                    }
                }
            }

            return true;
        }

        return false;
    }

    /**
     * Langkah lanjutan setelah detail (roll) form berubah: tambah / atur urutan.
     *
     * @param  mixed  $formId
     * @param  array  $rolls  [id_roll => firstId|null] roll yang rantai qty-nya perlu dibetulkan
     */
    public function afterFormDetailChanged($formId, array $rolls = [])
    {
        // Rantai qty roll (lintas form / piping) + scanned_item
        foreach ($rolls as $idRoll => $firstId) {
            if (!empty($idRoll)) {
                $this->fixChainedQty($idRoll, $firstId);
            }
        }

        // Group stocker, sambungan & perhitungan form
        $this->recalculateForm($formId);

        // Form cut output
        $this->generateFormCutInputDetailOutput($formId);
    }

    public function recalculateForm($formId)
    {
        ini_set('max_execution_time', 360000);

        if ($formId) {
            $formCut = FormCutInput::where("id", $formId)->first();

            if ($formCut) {
                // group stocker
                $formCutDetailsGroup = FormCutInputDetail::where("form_cut_id", $formCut->id)->where("no_form_cut_input", $formCut->no_form)->orderBy("created_at", "asc")->get();
                $currentGroup = "";
                $groupNumber = 0;
                foreach ($formCutDetailsGroup as $formCutDetailGroup) {
                    if ($currentGroup != $formCutDetailGroup->group_roll) {
                        $currentGroup = $formCutDetailGroup->group_roll;
                        $groupNumber += 1;
                    }

                    $formCutDetailGroup->group_stocker = $groupNumber;
                    $formCutDetailGroup->save();
                }

                // Calculate
                $formCutDetails = $formCut->formCutInputDetails()->orderBy("form_cut_input_detail.created_at")->orderBy("form_cut_input_detail.updated_at")->get();

                if ($formCutDetails) {
                    // Recalculate

                    // Cons Data
                    $consWs = $formCut->marker->cons_ws;
                    $consMarker = $formCut->marker->cons_marker;
                    $consPiping = $formCut->marker->cons_piping;

                    // Ratio & Qty Cut
                    $totalRatio = $formCut->marker->markerDetails->sum("ratio");
                    $totalQtyCut = $totalRatio * $formCut->qty_ply;

                    // Details
                    $currentIdRoll = 0;
                    $currentSambungan = 0;
                    $currentQty = 0;
                    $totalLembar = 0;
                    $totalQtyFabric = 0;
                    $totalSisaFabric = 0;
                    $totalShortRoll = 0;
                    $latestStatus = "";
                    $currentStatus = "";
                    foreach ($formCutDetails as $formCutDetail) {
                        // Sambungan Roll
                        // $sambunganRoll = $formCutDetail->formCutInputDetailSambungan ? $formCutDetail->formCutInputDetailSambungan->sum("sambungan_roll") : 0;
                        $sambunganRoll = $formCutDetail->sambungan_roll;

                        // Check Qty
                        $qty = $currentQty > 0 && $formCutDetail->id_roll == $currentIdRoll ? $currentQty : $formCutDetail->qty;

                        // Panjang Act
                        $pAct = $formCut->p_act + ($formCut->comma_p_act/100);

                        if ($formCutDetail->berat_amparan > 0) {
                            $pAct = $formCutDetail->berat_amparan;
                        }

                        // Normal
                        if ($formCutDetail->sambungan == 0) {
                            // Sambungan
                            $sambungan = 0;

                            // Est. Ampar
                            $estAmpar = $qty / $pAct;

                            // Pemakaian Lembar
                            $pemakaianLembar = ($pAct * $formCutDetail->lembar_gelaran) + $sambunganRoll + $formCutDetail->sisa_gelaran;

                            // Total Pemakaian
                            $totalPemakaian = (($pAct * $formCutDetail->lembar_gelaran) + $formCutDetail->sisa_gelaran + $formCutDetail->kepala_kain + $formCutDetail->sisa_tidak_bisa + $formCutDetail->reject + $formCutDetail->piping + $sambunganRoll);

                            // Short Roll
                            $shortRoll = (($pAct * $formCutDetail->lembar_gelaran) + $formCutDetail->sambungan + $formCutDetail->sisa_gelaran + $formCutDetail->kepala_kain + $formCutDetail->sisa_tidak_bisa + $formCutDetail->reject + $formCutDetail->piping + $formCutDetail->sisa_kain + $sambunganRoll) - $qty;

                            // Sambungan
                            if ($formCutDetail->sisa_gelaran > 0) {
                                $currentSambungan = $pAct - $formCutDetail->sisa_gelaran;

                                $currentStatus = 'need extension';
                            } else {
                                $currentStatus = 'complete';
                            }

                            // Sisa Kain
                            $sisaKain = $formCutDetail->sisa_kain;

                            // Reset Qty
                            $currentQty = $sisaKain;
                            $currentIdRoll = $formCutDetail->id_roll;
                        // Sambungan
                        } else {
                            // Check Sambungan
                            $sambungan = $currentSambungan > 0 ? $currentSambungan : $formCutDetail->sambungan;
                            // Reset Sambungan
                            $currentSambungan = 0;

                            // Est. Ampar
                            $estAmpar = $qty / $pAct;

                            // Pemakaian Lembar
                            $pemakaianLembar = ($sambungan * $formCutDetail->lembar_gelaran) + $sambunganRoll + $formCutDetail->sisa_gelaran;

                            // Total Pemakaian
                            $totalPemakaian = (($sambungan * $formCutDetail->lembar_gelaran) + $formCutDetail->sisa_gelaran + $formCutDetail->kepala_kain + $formCutDetail->sisa_tidak_bisa + $formCutDetail->reject + $formCutDetail->piping + $sambunganRoll);

                            // Short Roll
                            $shortRoll = 0;

                            // Sisa Kain
                            $sisaKain = 0;

                            $currentStatus = 'extension complete';

                            // Reset Qty
                            $currentQty = $qty - (($sambungan * $formCutDetail->lembar_gelaran) + $formCutDetail->kepala_kain + $formCutDetail->sisa_tidak_bisa + $formCutDetail->reject + $formCutDetail->piping);
                            $currentIdRoll = $formCutDetail->id_roll;
                        }

                        // Save Detail
                        $formCutDetail->status = $currentStatus;
                        $formCutDetail->est_amparan = $estAmpar;
                        $formCutDetail->pemakaian_lembar = $pemakaianLembar;
                        $formCutDetail->total_pemakaian_roll = $totalPemakaian;
                        $formCutDetail->sambungan = $sambungan;
                        $formCutDetail->sisa_kain = $sisaKain;
                        $formCutDetail->short_roll = $shortRoll;
                        Log::channel("fixChainedQty")->info("Detail Value = pemakaian : $pemakaianLembar, totalpemakaian : $totalPemakaian, sisakain : $sisaKain, shortroll : $shortRoll, currentIdRoll : $currentIdRoll, currentQty : $currentQty, currentSambungan : $currentSambungan");
                        $formCutDetail->save();

                        $totalLembar += $formCutDetail->lembar_gelaran;
                        $totalSisaFabric += $sisaKain;
                        $totalShortRoll += $shortRoll;
                        if ($latestStatus != 'extension complete') {
                            $totalQtyFabric += $qty;
                        }
                        $latestStatus = $formCutDetail->status;
                    }

                    // Cons. Calculate
                    $consActualGelaran = ($totalLembar * $totalRatio) > 0 ? ($totalQtyFabric - $totalSisaFabric)/($totalLembar * $totalRatio) : 0;
                    $consActualGelaranShortRolless = ($totalLembar * $totalRatio) > 0 ? ($totalQtyFabric - $totalSisaFabric + $totalSisaFabric)/($totalLembar * $totalRatio) : 0;

                    $consUpRateWs = (($consActualGelaran - $consWs)/$consWs) * 100;
                    $consUpRateMarker = (($consActualGelaran - $consMarker)/$consMarker) * 100;

                    $consUpRateWsNoSr = (($consActualGelaranShortRolless - $consWs)/$consWs) * 100;
                    $consUpRateMarkerNoSr = (($consActualGelaranShortRolless - $consMarker)/$consMarker) * 100;

                    $consAmpar = $formCut->gramasi * ($formCut->p_act + ($formCut->comma_p_act/100)) * $formCut->l_act / 1000;
                    $estPiping = $consPiping * $totalQtyCut;
                    $estKain = $consMarker * $totalQtyCut;

                    // Cons. Update
                    $formCut->cons_act = $consActualGelaran;
                    $formCut->cons_act_nosr = $consActualGelaranShortRolless;

                    $formCut->cons_ws_uprate = $consUpRateWs;
                    $formCut->cons_marker_uprate = $consUpRateMarker;

                    $formCut->cons_ws_uprate_nosr = $consUpRateWsNoSr;
                    $formCut->cons_marker_uprate_nosr = $consUpRateMarkerNoSr;

                    $formCut->cons_ampar = $consAmpar;
                    $formCut->est_pipping = $estPiping;
                    $formCut->est_kain = $estKain;

                    // Total Lembar
                    $formCut->total_lembar = $totalLembar;

                    // Save Form Cut
                    $formCut->save();
                }

                return $formCut;
            }
        }
    }

    public function deleteRedundant($idForm, $idRoll, $qtyRoll, $status) {
        if ($idForm && $idRoll && $qtyRoll && $status) {
            // Get the current roll usage
            $currentDetails = FormCutInputDetail::where("form_cut_id", $idForm)->where("id_roll", $idRoll)->where("qty", $qtyRoll)->where("status", $status)->whereNotNull("form_cut_id")->whereNotNull("id_roll")->get();
            if ($currentDetails && $currentDetails->count() > 1) {

                // Set Exception for the last row
                $exceptionId = $currentDetails->last() ? $currentDetails->last()->id : null;

                // Loop Over to delete all except the last row (exception)
                foreach ($currentDetails as $currentDetail) {
                    if ($exceptionId && $currentDetail->id != $exceptionId) {
                        // Delete history
                        DB::table("form_cut_input_detail_delete")->insert([
                            "form_cut_id" => $currentDetail->form_cut_id,
                            "no_form_cut_input" => $currentDetail->no_form_cut_input,
                            "id_roll" => $currentDetail->id_roll,
                            "id_item" => $currentDetail->id_item,
                            "color_act" => $currentDetail->color_act,
                            "detail_item" => $currentDetail->detail_item,
                            "group_roll" => $currentDetail->group_roll,
                            "lot" => $currentDetail->lot,
                            "roll" => $currentDetail->roll,
                            "qty" => $currentDetail->qty,
                            "unit" => $currentDetail->unit,
                            "sisa_gelaran" => $currentDetail->sisa_gelaran,
                            "sambungan" => $currentDetail->sambungan,
                            "sambungan_roll" => $currentDetail->sambungan_roll,
                            "est_amparan" => $currentDetail->est_amparan,
                            "lembar_gelaran" => $currentDetail->lembar_gelaran,
                            "average_time" => $currentDetail->average_time,
                            "kepala_kain" => $currentDetail->kepala_kain,
                            "sisa_tidak_bisa" => $currentDetail->sisa_tidak_bisa,
                            "reject" => $currentDetail->reject,
                            "sisa_kain" => ($currentDetail->sisa_kain ? $currentDetail->sisa_kain : 0),
                            "pemakaian_lembar" => $currentDetail->pemakaian_lembar,
                            "total_pemakaian_roll" => $currentDetail->total_pemakaian_roll,
                            "short_roll" => $currentDetail->short_roll,
                            "piping" => $currentDetail->piping,
                            "status" => $currentDetail->status,
                            "metode" => $currentDetail->metode,
                            "group_stocker" => $currentDetail->group_stocker,
                            "created_at" => $currentDetail->created_at,
                            "updated_at" => $currentDetail->updated_at,
                            "deleted_by" => "REDUNDANT",
                            "deleted_at" => Carbon::now(),
                        ]);

                        // Delete the redundant
                        Log::channel("deleteRedundantRollUsage")->info($currentDetail);
                        $currentDetail->delete();
                    }
                }
            }
        }

        return true;
    }

    public function deleteRedundantRoll($idRoll) {
        $currentDetails = FormCutInputDetail::selectRaw("
                form_cut_id,
                id_roll,
                qty,
                status,
                COUNT(id) as total
            ")->
            where("id_roll", $idRoll)->
            groupBy("form_cut_id", "id_roll", "qty", "status")->
            having("total", ">", 1)->
            get();

        $deletedRoll = [];
        if ($currentDetails && $currentDetails->count() > 0) {
            foreach ($currentDetails as $currentDetail) {
                $formDetails = FormCutInputDetail::where("form_cut_id", $currentDetail->form_cut_id)->where("id_roll", $currentDetail->id_roll)->where("qty", $currentDetail->qty)->where("status", $currentDetail->status)->get();

                $exceptionId = $formDetails->last() ? $formDetails->last()->id : null;
                foreach ($formDetails as $formDetail) {
                    if ($exceptionId && $formDetail->id != $exceptionId) {
                        // Delete history
                        DB::table("form_cut_input_detail_delete")->insert([
                            "form_cut_id" => $formDetail->form_cut_id,
                            "no_form_cut_input" => $formDetail->no_form_cut_input,
                            "id_roll" => $formDetail->id_roll,
                            "id_item" => $formDetail->id_item,
                            "color_act" => $formDetail->color_act,
                            "detail_item" => $formDetail->detail_item,
                            "group_roll" => $formDetail->group_roll,
                            "lot" => $formDetail->lot,
                            "roll" => $formDetail->roll,
                            "qty" => $formDetail->qty,
                            "unit" => $formDetail->unit,
                            "sisa_gelaran" => $formDetail->sisa_gelaran,
                            "sambungan" => $formDetail->sambungan,
                            "sambungan_roll" => $formDetail->sambungan_roll,
                            "est_amparan" => $formDetail->est_amparan,
                            "lembar_gelaran" => $formDetail->lembar_gelaran,
                            "average_time" => $formDetail->average_time,
                            "kepala_kain" => $formDetail->kepala_kain,
                            "sisa_tidak_bisa" => $formDetail->sisa_tidak_bisa,
                            "reject" => $formDetail->reject,
                            "sisa_kain" => ($formDetail->sisa_kain ? $formDetail->sisa_kain : 0),
                            "pemakaian_lembar" => $formDetail->pemakaian_lembar,
                            "total_pemakaian_roll" => $formDetail->total_pemakaian_roll,
                            "short_roll" => $formDetail->short_roll,
                            "piping" => $formDetail->piping,
                            "status" => $formDetail->status,
                            "metode" => $formDetail->metode,
                            "group_stocker" => $formDetail->group_stocker,
                            "created_at" => $formDetail->created_at,
                            "updated_at" => $formDetail->updated_at,
                            "deleted_by" => "REDUNDANT",
                            "deleted_at" => Carbon::now(),
                        ]);

                        // Delete the redundant
                        array_push($deletedRoll, $formDetail);
                        Log::channel("deleteRedundantRollUsage")->info($formDetail);
                        $formDetail->delete();
                    }
                }
            }
        }

        return array(
            "status" => 200,
            "message" => "Deleted ".count($deletedRoll)." Rows."
        );
    }

    /**
     * Total adjustment fabric barcode (menu WIP Adjustment) untuk satu roll, YRD sudah jadi meter.
     * Dipakai di alur qty roll (fixChainedQty / fixRollQty) seperti penerimaan & retur,
     * filternya disamakan dengan Report Mutasi Fabric Barcode : status Y dan tgl_saldo sampai hari ini.
     *
     * $setelahTanggal / $sampaiTanggal dibandingkan per tanggal saja, karena tgl_saldo tidak punya jam.
     */
    public function qtyAdjustmentRoll($idRoll, $setelahTanggal = null, $sampaiTanggal = null) {
        if (empty($idRoll)) {
            return 0;
        }

        $total = DB::table("wip_adjustment_fabric_barcode")->
            where("id_roll", $idRoll)->
            where("status", "Y")->
            where("tgl_saldo", "<=", date("Y-m-d"))->
            when($setelahTanggal, fn ($q) => $q->where("tgl_saldo", ">", date("Y-m-d", strtotime($setelahTanggal))))->
            when($sampaiTanggal, fn ($q) => $q->where("tgl_saldo", "<=", date("Y-m-d", strtotime($sampaiTanggal))))->
            sum(DB::raw("ROUND(CASE WHEN satuan IN ('YRD', 'YARD') THEN COALESCE(qty, 0) * 0.9144 ELSE COALESCE(qty, 0) END, 2)"));

        return round((float) $total, 2);
    }

    /**
     * Total koreksi selisih roll vs Report Mutasi Fabric Barcode (Cutting Tools > Koreksi Selisih Roll).
     * Koreksi ikut alur qty roll seperti penerimaan / retur / adjustment, tapi tidak dihitung di report,
     * jadi qty scanned_item bisa sama dengan saldo report. Satuan qty_koreksi sudah ikut scanned_item.
     *
     * $setelah / $sampai berupa datetime : koreksi yang koreksi_at-nya > $setelah dan <= $sampai.
     */
    public function qtyKoreksiRoll($idRoll, $setelah = null, $sampai = null) {
        if (empty($idRoll) || !$this->adaTabelKoreksiRoll()) {
            return 0;
        }

        $total = DB::table("koreksi_selisih_roll")->
            where("id_roll", $idRoll)->
            where("status", "aktif")->
            when($setelah, fn ($q) => $q->where("koreksi_at", ">", $setelah))->
            when($sampai, fn ($q) => $q->where("koreksi_at", "<=", $sampai))->
            sum("qty_koreksi");

        return round((float) $total, 2);
    }

    /**
     * Tabel koreksi_selisih_roll dibuat langsung di DB. Selama belum ada, koreksi dianggap 0
     * supaya fixChainedQty / fixRollQty tetap jalan.
     */
    protected function adaTabelKoreksiRoll() {
        static $ada = null;

        if ($ada === null) {
            $ada = \Illuminate\Support\Facades\Schema::hasTable("koreksi_selisih_roll");
        }

        return $ada;
    }

    /**
     * Kondisi SQL : baris form_cut_input_detail yang form-nya (atau marker-nya) tidak di-cancel.
     * Disamakan dengan Report Mutasi Fabric Barcode, form / marker cancel tidak ikut alur qty roll.
     */
    public function sqlFormCutTidakCancel($kolomFormCutId = "form_cut_input_detail.form_cut_id") {
        return "NOT EXISTS (
            SELECT 1
            FROM form_cut_input fci_cancel
            LEFT JOIN marker_input mi_cancel ON mi_cancel.kode = fci_cancel.id_marker
            WHERE fci_cancel.id = ".$kolomFormCutId."
                AND (COALESCE(fci_cancel.cancel, 'N') != 'N' OR COALESCE(mi_cancel.cancel, 'N') != 'N')
        )";
    }

    /**
     * Retur Cutting ke Warehouse (signalbit.retur_inmaterial_barcode_cutting) untuk 1 roll.
     * Retur ini dihitung per waktu kirim (created_at), bukan per tgl RI, supaya :
     * - retur yang masih PENDING (belum ada RI) sudah mengurangi qty roll,
     * - retur yang dikirim di hari yang sama dengan pemakaian terakhir tetap terhitung.
     * Qty : sudah diterima = qty terima di RI (sisanya kembali ke cutting), belum = qty kirim. Yard -> meter.
     * Hasil : collection [created_at, qty, received, no_ri].
     */
    public function returCuttingRoll($idRoll) {
        if (empty($idRoll) || !$this->adaTabelReturCutting()) {
            return collect([]);
        }

        return collect(DB::connection("mysql_sb")->select("
            SELECT
                rc.created_at,
                rc.received,
                rc.no_ri,
                ROUND(CASE
                    WHEN rc.received = 1 AND rc.no_ri IS NOT NULL THEN COALESCE(terima.qty, 0)
                    WHEN UPPER(rc.unit) IN ('YARD', 'YRD') THEN rc.qty * 0.9144
                    ELSE rc.qty
                END, 2) qty
            FROM retur_inmaterial_barcode_cutting rc
            LEFT JOIN (
                SELECT no_dok, no_barcode, SUM(CASE WHEN satuan IN ('YARD', 'YRD') THEN qty_aktual * 0.9144 ELSE qty_aktual END) qty
                FROM whs_lokasi_inmaterial
                WHERE no_barcode = ?
                GROUP BY no_dok, no_barcode
            ) terima ON terima.no_dok = rc.no_ri AND terima.no_barcode = rc.id_roll
            WHERE rc.id_roll = ?
        ", [$idRoll, $idRoll]));
    }

    /**
     * Jumlah retur cutting dari returCuttingRoll() dengan created_at > $setelah dan <= $sampai.
     * $hanyaPending = true : hanya yang belum diterima Warehouse.
     */
    public function qtyReturCutting($returCutting, $setelah = null, $sampai = null, $hanyaPending = false) {
        return round((float) collect($returCutting)->
            filter(fn ($r) => !$setelah || strtotime($r->created_at) > strtotime($setelah))->
            filter(fn ($r) => !$sampai || strtotime($r->created_at) <= strtotime($sampai))->
            filter(fn ($r) => !$hanyaPending || $r->received != 1)->
            sum("qty"), 2);
    }

    /**
     * No RI dari Retur Cutting. RI ini sudah dihitung lewat qtyReturCutting(),
     * jadi dikeluarkan dari hitungan retur GK/RI biasa supaya tidak dobel.
     */
    public function noRiReturCutting($returCutting) {
        return collect($returCutting)->pluck("no_ri")->filter()->unique()->values()->all();
    }

    protected function adaTabelReturCutting() {
        static $ada = null;

        if ($ada === null) {
            $ada = \Illuminate\Support\Facades\Schema::connection("mysql_sb")->hasTable("retur_inmaterial_barcode_cutting");
        }

        return $ada;
    }

    // Fix Roll Qty (Excep)
    public function fixRollQty($idRoll, $qty = null) {
        $rollId = $idRoll;
        $rollQty = $qty;
        $rollUse = null;

        if ($rollId) {
            // When there are no input
            if (!$rollQty) {
                $roll = ScannedItem::where("id_roll", $idRoll)->first();

                if ($roll && $roll->unit == 'PCS') {
                    return array(
                        "status" => 200,
                        "message" => "Qty Roll ID ".$idRoll." dengan unit PCS belum bisa diperbaiki otomatis."
                    );
                }

                $agg = DB::table(function ($q) use ($idRoll) {
                    $q->selectRaw('id_roll, SUM(total_pemakaian_roll) AS total_pakai')
                        ->from('form_cut_input_detail')
                        ->where('id_roll', $idRoll)
                        ->whereRaw($this->sqlFormCutTidakCancel())
                        ->groupBy('id_roll');

                    $q->unionAll(function ($q2) use ($idRoll) {
                        $q2->selectRaw('id_roll, SUM(piping) AS total_pakai')
                            ->from('form_cut_piping')
                            ->where('id_roll', $idRoll)
                            ->groupBy('id_roll');
                    });

                    $q->unionAll(function ($q3) use ($idRoll) {
                        $q3->selectRaw('barcode as id_roll, SUM(qty_pakai) AS total_pakai')
                            ->from('form_cut_alokasi_gr_panel_barcode')
                            ->where('barcode', $idRoll)
                            ->groupBy('barcode');
                    });

                    $q->unionAll(function ($q4) use ($idRoll) {
                        $q4->selectRaw('barcode as id_roll, SUM(COALESCE(qty_pakai, 0) + COALESCE(qty_reject, 0)) AS total_pakai')
                            ->from('form_cut_reject_barcode')
                            ->where('barcode', $idRoll)
                            ->groupBy('barcode');
                    });
                }, 'form')
                ->selectRaw('id_roll, SUM(total_pakai) AS total_pakai')
                ->groupBy('id_roll')
                ->first();

                $inputLatest = FormCutInputDetail::selectRaw("
                        id_roll,
                        ROUND(
                            CASE
                                WHEN status IN ('extension','extension complete')
                                    THEN qty - total_pemakaian_roll
                                ELSE sisa_kain
                            END,
                            2
                        ) AS sisa_kain,
                        COALESCE(created_at, updated_at) AS ts
                    ")
                    ->where('id_roll', $idRoll)
                    ->whereRaw($this->sqlFormCutTidakCancel())
                    ->orderByDesc('ts')
                    ->limit(1);

                $pipingLatest = Piping::selectRaw("
                        id_roll,
                        ROUND(qty_sisa, 2) AS sisa_kain,
                        created_at AS ts
                    ")
                    ->where('id_roll', $idRoll)
                    ->orderByDesc('created_at')
                    ->limit(1);

                $alokasiGantiRejectPanelLatest = FormCutAlokasiGantiRejectPanel::selectRaw("
                        barcode as id_roll,
                        ROUND(sisa_kain, 2) AS sisa_kain,
                        created_at AS ts
                    ")
                    ->where('barcode', $idRoll)
                    ->orderByDesc('created_at')
                    ->limit(1);

                $rejectBarcodeLatest = FormCutRejectBarcode::selectRaw("
                        barcode as id_roll,
                        ROUND(sisa_kain, 2) AS sisa_kain,
                        created_at AS ts
                    ")
                    ->where('barcode', $idRoll)
                    ->orderByDesc('created_at')
                    ->limit(1);

                $latestUnion = DB::query()
                    ->select('id_roll','sisa_kain','ts')
                    ->fromSub($inputLatest, 'input')
                    ->unionAll($pipingLatest)
                    ->unionAll($alokasiGantiRejectPanelLatest)
                    ->unionAll($rejectBarcodeLatest);

                $newestSisa = DB::query()
                    ->fromSub($latestUnion, 'latest')
                    ->orderByDesc('ts')
                    ->value('sisa_kain');

                if ($agg) {
                    $rollQty = $newestSisa;
                    $rollUse = $agg->total_pakai;
                } else {

                    // Check Origin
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
                            size_list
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
                                GROUP_CONCAT(DISTINCT so_det.size ORDER BY so_det.id ASC SEPARATOR ', ') as size_list
                            FROM
                                laravel_nds.penerimaan_cutting
                                LEFT JOIN whs_bppb_det ON whs_bppb_det.id = penerimaan_cutting.whs_bppb_det_id
                                LEFT JOIN whs_bppb_h ON whs_bppb_h.no_bppb = whs_bppb_det.no_bppb
                                LEFT JOIN (SELECT no_barcode, id_item, no_roll_buyer FROM whs_lokasi_inmaterial where no_barcode = '".$idRoll."' GROUP BY no_barcode, no_roll_buyer) whs_lokasi_inmaterial ON whs_lokasi_inmaterial.no_barcode = whs_bppb_det.id_roll
                                LEFT JOIN masteritem ON masteritem.id_item = whs_lokasi_inmaterial.id_item
                                LEFT JOIN bom_jo_item bji ON bji.id_item = masteritem.id_gen
                                LEFT JOIN so_det ON so_det.id = bji.id_so_det
                                LEFT JOIN so ON so.id = so_det.id_so
                                LEFT JOIN act_costing ON act_costing.id = so.id_cost
                            WHERE
                                whs_bppb_det.id_roll = '".$idRoll."'
                                AND whs_bppb_h.tujuan = 'Production - Cutting'
                                AND cast(whs_bppb_det.qty_out AS DECIMAL ( 11, 3 )) > 0.000
                                AND whs_bppb_det.no_bppb LIKE '%GK/OUT%'
                                AND COALESCE(whs_bppb_det.status, 'Y') <> 'N'
                            GROUP BY
                                whs_bppb_det.id
                        ) item
                        LEFT JOIN (select a.no_barcode, (CASE WHEN supplier_in.no_barcode IS NULL THEN 0 ELSE sum(qty_aktual) END) qty_ri from whs_lokasi_inmaterial a INNER JOIN whs_inmaterial_fabric b on b.no_dok = a.no_dok LEFT JOIN (select b.no_barcode from whs_inmaterial_fabric a left join whs_lokasi_inmaterial b on b.no_dok = a.no_dok where b.no_barcode = '".$idRoll."' and supplier != 'Production - Cutting' and b.status = 'Y' GROUP BY no_barcode) supplier_in on supplier_in.no_barcode = a.no_barcode where a.no_barcode = '".$idRoll."' and supplier = 'Production - Cutting' and a.status = 'Y' GROUP BY no_barcode) as ri on ri.no_barcode = item.id_roll
                        GROUP BY
                            id_roll
                        LIMIT 1
                    ");

                    // Set Qty based on Origin Source
                    $rollQty = $newItem && $newItem[0] ? ($newItem[0]->unit == 'YARD' || $newItem[0]->unit == 'YRD' ? round(($newItem[0]->qty * 0.9144), 2) : $newItem[0]->qty) : null;
                    $rollUse = 0;
                }
            }

            // Roll Filter Query
            $additionalQuery = "";
            $additionalQuerySub = "";
            if ($rollId) {
                $additionalQuery = "WHERE si.id_roll = '".$rollId."'";
                $additionalQuerySub = " and id_roll = '".$rollId."'";
                $additionalQuerySubGr = " and barcode = '".$rollId."'";
            } else {
                $additionalQuery = "WHERE si.qty != latest_sisa_overall.sisa_kain";
                $additionalQuerySub = "";
                $additionalQuerySubGr = "";
            }

            // Roll Query
            $roll = collect(DB::select("
                WITH latest_input AS (
                    SELECT
                        id_roll,
                        ROUND(
                            CASE
                                WHEN status IN ('extension', 'extension complete') THEN qty - total_pemakaian_roll
                                ELSE sisa_kain
                            END,
                            2
                        ) AS sisa_kain,
                        COALESCE(created_at, updated_at) AS ts,
                        ROW_NUMBER() OVER (
                            PARTITION BY id_roll
                            ORDER BY COALESCE(created_at, updated_at) DESC
                        ) AS rn
                    FROM form_cut_input_detail
                    WHERE id_roll IS NOT NULL ".$additionalQuerySub."
                        AND ".$this->sqlFormCutTidakCancel()."
                ),
                latest_piping AS (
                    SELECT
                        id_roll,
                        qty,
                        qty_sisa AS sisa_kain,
                        created_at AS ts,
                        ROW_NUMBER() OVER (
                            PARTITION BY id_roll
                            ORDER BY created_at DESC
                        ) AS rn
                    FROM form_cut_piping
                    WHERE id_roll IS NOT NULL ".$additionalQuerySub."
                ),
                latest_gr_panel AS (
                    SELECT
                        barcode AS id_roll,
                        sisa_kain,
                        COALESCE(created_at, updated_at) AS ts,
                        ROW_NUMBER() OVER (
                            PARTITION BY barcode
                            ORDER BY COALESCE(created_at, updated_at) DESC
                        ) AS rn
                    FROM form_cut_alokasi_gr_panel_barcode
                    WHERE barcode IS NOT NULL ".$additionalQuerySubGr."
                ),
                latest_reject_barcode AS (
                    SELECT
                        barcode AS id_roll,
                        sisa_kain,
                        COALESCE(created_at, updated_at) AS ts,
                        ROW_NUMBER() OVER (
                            PARTITION BY barcode
                            ORDER BY COALESCE(created_at, updated_at) DESC
                        ) AS rn
                    FROM form_cut_reject_barcode
                    WHERE barcode IS NOT NULL ".$additionalQuerySubGr."
                ),
                agg AS (
                        SELECT id_roll, MAX(DATE(created_at)) created_at,  MAX(max_qty) max_qty, SUM(total_pakai_qty) total_pakai_qty FROM (
                            SELECT
                                    id_roll,
                                    created_at,
                                    MAX(qty) AS max_qty,
                                    SUM(total_pemakaian_roll + short_roll) AS total_pakai_qty
                            FROM form_cut_input_detail
                            WHERE id_roll IS NOT NULL  ".$additionalQuerySub."
                                AND ".$this->sqlFormCutTidakCancel()."
                            GROUP BY id_roll

                            UNION ALL

                            SELECT
                                    id_roll,
                                    created_at,
                                    MAX(qty) AS max_qty,
                                    SUM(piping) AS total_pakai_qty
                            FROM form_cut_piping
                            WHERE id_roll IS NOT NULL ".$additionalQuerySub."
                            GROUP BY id_roll

                            UNION ALL

                            SELECT
                                    barcode AS id_roll,
                                    created_at,
                                    MAX(qty_roll) AS max_qty,
                                    SUM(qty_pakai) AS total_pakai_qty
                            FROM form_cut_alokasi_gr_panel_barcode
                            WHERE barcode IS NOT NULL ".$additionalQuerySubGr."
                            GROUP BY barcode

                            UNION ALL

                            SELECT
                                    barcode AS id_roll,
                                    created_at,
                                    MAX(qty_roll) AS max_qty,
                                    SUM(COALESCE(qty_pakai, 0) + COALESCE(qty_reject, 0)) AS total_pakai_qty
                            FROM form_cut_reject_barcode
                            WHERE barcode IS NOT NULL ".$additionalQuerySubGr."
                            GROUP BY barcode
                        ) form
                        group by id_roll
                ),
                combined_latest AS (
                    SELECT id_roll, sisa_kain, ts FROM latest_input WHERE rn = 1
                    UNION ALL
                    SELECT id_roll, sisa_kain, ts FROM latest_piping WHERE rn = 1
                    UNION ALL
                    SELECT id_roll, sisa_kain, ts FROM latest_gr_panel WHERE rn = 1
                    UNION ALL
                    SELECT id_roll, sisa_kain, ts FROM latest_reject_barcode WHERE rn = 1
                ),
                latest_sisa_overall AS (
                    SELECT id_roll, ts, sisa_kain
                    FROM (
                        SELECT *,
                            ROW_NUMBER() OVER (
                                PARTITION BY id_roll
                                ORDER BY ts DESC
                            ) AS rn
                        FROM combined_latest
                    ) t
                    WHERE rn = 1
                )
                SELECT
                    si.id_roll,
                    si.qty_in,
                    si.qty,
                    agg.total_pakai_qty,
                    latest_sisa_overall.sisa_kain,
                    COALESCE(latest_sisa_overall.ts, agg.created_at) as created_at
                FROM scanned_item si
                LEFT JOIN agg ON si.id_roll = agg.id_roll
                INNER JOIN latest_sisa_overall ON si.id_roll = latest_sisa_overall.id_roll
                ".$additionalQuery."
            "));

            if ($roll) {

                // Single Item
                if ($rollId) {
                    $scannedItem = ScannedItem::where("id_roll", $rollId)->first();

                    if ($scannedItem) {
                        Log::channel('fixRollQty')->info([
                            "Fix Roll Qty",
                            "By ".(Auth::user() ? Auth::user()->id." ".Auth::user()->username : "System"),
                            $scannedItem
                        ]);

                        $currentRoll = $roll->where("id_roll", $rollId)->first();
                        $returCutting = $this->returCuttingRoll($rollId);
                        if (($qty && $scannedItem->qty != $rollQty) || empty($currentRoll)) {
                            $scannedItem->qty = $rollQty;

                            // Roll belum pernah dipakai : qty dari BPPB ditambah semua adjustment & koreksi selisih,
                            // dikurangi Retur Cutting yang masih PENDING (yang sudah diterima sudah terpotong lewat RI di qty BPPB).
                            // Qty yang diisi manual dibiarkan apa adanya.
                            if (!$qty && empty($currentRoll) && $rollQty !== null) {
                                $scannedItem->qty = round($rollQty + $this->qtyAdjustmentRoll($rollId) + $this->qtyKoreksiRoll($rollId) - $this->qtyReturCutting($returCutting, null, null, true), 2);
                            }
                        } else {
                            if ($currentRoll) {
                                // Set Qty IN
                                // qty_in harus mencakup SEMUA penerimaan, karena di bawah qty juga ditambah penerimaan baru.
                                // Kalau qty_in hanya sampai updated_at, getScannedItem akan menambah (qty_in baru - qty_in) lagi -> penerimaan terhitung dobel.
                                $currentPenerimaan = PenerimaanCutting::where("id_roll", $rollId)->
                                    sum("qty_konv");
                                $currentReturQuery = DB::connection("mysql_sb")->table("whs_lokasi_inmaterial")->
                                    selectRaw("whs_lokasi_inmaterial.id, ROUND((CASE WHEN whs_lokasi_inmaterial.satuan = 'YARD' OR whs_lokasi_inmaterial.satuan = 'YRD' THEN whs_lokasi_inmaterial.qty_aktual * 0.9144 ELSE whs_lokasi_inmaterial.qty_aktual END), 2) qty_aktual_konv")->
                                    leftJoin("whs_inmaterial_fabric", "whs_inmaterial_fabric.no_dok", "=", "whs_lokasi_inmaterial.no_dok")->
                                    where("whs_lokasi_inmaterial.no_dok", "LIKE", "GK/RI%")->
                                    where("supplier", "LIKE", "Production - Cutting")->
                                    where("whs_lokasi_inmaterial.no_barcode", $rollId)->get();
                                $currentRetur = $currentReturQuery->sum("qty_aktual_konv");
                                $currentQtyIn = ($currentPenerimaan ?? 0) - ($currentRetur ?? 0);
                                if ($scannedItem->qty_in != $currentQtyIn) {
                                    $scannedItem->qty_in = $currentQtyIn;
                                }

                                // Set Current Qty
                                if ($scannedItem->qty != $currentRoll->sisa_kain) {
                                    $scannedItem->qty = $currentRoll->sisa_kain;
                                }

                                // Checking new penerimaan after last input
                                $newPenerimaan = PenerimaanCutting::where("id_roll", $rollId)->
                                    where("created_at", ">", $currentRoll->created_at)->
                                    sum("qty_konv");

                                $newReturQuery = DB::connection("mysql_sb")->table("whs_lokasi_inmaterial")->
                                    selectRaw("whs_lokasi_inmaterial.id, ROUND((CASE WHEN whs_lokasi_inmaterial.satuan = 'YARD' OR whs_lokasi_inmaterial.satuan = 'YRD' THEN whs_lokasi_inmaterial.qty_aktual * 0.9144 ELSE whs_lokasi_inmaterial.qty_aktual END), 2) qty_aktual_konv")->
                                    leftJoin("whs_inmaterial_fabric", "whs_inmaterial_fabric.no_dok", "=", "whs_lokasi_inmaterial.no_dok")->
                                    where("whs_lokasi_inmaterial.no_dok", "LIKE", "GK/RI%")->
                                    where("supplier", "LIKE", "Production - Cutting")->
                                    where("whs_lokasi_inmaterial.no_barcode", $rollId)->
                                    whereNotIn("whs_lokasi_inmaterial.no_dok", $this->noRiReturCutting($returCutting))->
                                    where("whs_inmaterial_fabric.tgl_dok", ">", date("Y-m-d", strtotime($currentRoll->created_at)))->get();
                                // Retur Cutting (pending & sudah diterima) dihitung per waktu kirim, RI-nya tidak dihitung lagi di atas
                                $newRetur = $newReturQuery->sum("qty_aktual_konv") + $this->qtyReturCutting($returCutting, $currentRoll->created_at);

                                if ($newPenerimaan > 0) {
                                    $scannedItem->qty += $newPenerimaan;
                                }

                                if ($newRetur > 0) {
                                    $scannedItem->qty -= $newRetur;
                                }

                                // Adjustment & koreksi selisih setelah pemakaian terakhir langsung masuk ke qty roll
                                $newAdjustment = $this->qtyAdjustmentRoll($rollId, $currentRoll->created_at) + $this->qtyKoreksiRoll($rollId, $currentRoll->created_at);
                                if ($newAdjustment != 0) {
                                    $scannedItem->qty = round($scannedItem->qty + $newAdjustment, 2);
                                }
                            }
                        }

                        if (($rollUse > 0 && $scannedItem->qty_pakai != $rollUse) || empty($currentRoll)) {
                            $scannedItem->qty_pakai = $rollUse;
                        }

                        $scannedItem->save();

                        return array(
                            "status" => 200,
                            "message" => $scannedItem->id_roll." berhasil diubah."
                        );
                    }
                }

                // Multi Item
                else {
                    return array(
                        "status" => 400,
                        "message" => "Fitur dinonaktifkan."
                    );

                    // Pre update Log
                    $toUpdateRoll = DB::select("
                        SELECT si.* FROM scanned_item si
                        INNER JOIN (
                            SELECT cand.id_roll, cand.sisa_kain
                            FROM (
                                SELECT
                                    id_roll,
                                    ROUND(
                                        CASE
                                            WHEN status IN ('extension','extension complete')
                                                THEN qty - total_pemakaian_roll
                                            ELSE sisa_kain
                                        END,
                                        2
                                    ) AS sisa_kain,
                                    COALESCE(created_at, updated_at) AS ts
                                FROM form_cut_input_detail
                                WHERE id_roll IS NOT NULL

                                UNION ALL

                                SELECT
                                    id_roll,
                                    qty_sisa AS sisa_kain,
                                    created_at AS ts
                                FROM form_cut_piping
                                WHERE id_roll IS NOT NULL

                                UNION ALL

                                SELECT
                                    barcode AS id_roll,
                                    sisa_kain,
                                    COALESCE(created_at, updated_at) AS ts
                                FROM form_cut_alokasi_gr_panel_barcode
                                WHERE barcode IS NOT NULL

                                UNION ALL

                                SELECT
                                    barcode AS id_roll,
                                    sisa_kain,
                                    COALESCE(created_at, updated_at) AS ts
                                FROM form_cut_reject_barcode
                                WHERE barcode IS NOT NULL
                            ) cand
                            JOIN (
                                SELECT id_roll, MAX(ts) AS ts
                                FROM (
                                    SELECT id_roll, COALESCE(created_at, updated_at) AS ts
                                    FROM form_cut_input_detail
                                    WHERE id_roll IS NOT NULL

                                    UNION ALL

                                    SELECT id_roll, created_at AS ts
                                    FROM form_cut_piping
                                    WHERE id_roll IS NOT NULL

                                    UNION ALL

                                    SELECT barcode AS id_roll, COALESCE(created_at, updated_at) AS ts
                                    FROM form_cut_alokasi_gr_panel_barcode
                                    WHERE barcode IS NOT NULL

                                    UNION ALL

                                    SELECT barcode AS id_roll, COALESCE(created_at, updated_at) AS ts
                                    FROM form_cut_reject_barcode
                                    WHERE barcode IS NOT NULL
                                ) all_ts
                                GROUP BY id_roll
                            ) last_ts ON cand.id_roll = last_ts.id_roll
                            AND cand.ts = last_ts.ts
                        ) sub ON si.id_roll = sub.id_roll
                        WHERE si.qty != sub.sisa_kain
                    ");

                    Log::channel('fixRollQty')->info([
                        "Fix Roll Qty",
                        "By ".(Auth::user() ? Auth::user()->id." ".Auth::user()->username : "System"),
                        $roll,
                        $toUpdateRoll
                    ]);

                    // Update Roll
                    $updateRollQty = DB::statement("
                        UPDATE scanned_item si
                        INNER JOIN (
                            SELECT cand.id_roll, cand.sisa_kain
                            FROM (
                                SELECT
                                    id_roll,
                                    ROUND(
                                        CASE
                                            WHEN status IN ('extension','extension complete')
                                                THEN qty - total_pemakaian_roll
                                            ELSE sisa_kain
                                        END,
                                        2
                                    ) AS sisa_kain,
                                    COALESCE(created_at, updated_at) AS ts
                                FROM form_cut_input_detail
                                WHERE id_roll IS NOT NULL

                                UNION ALL

                                SELECT
                                    id_roll,
                                    qty_sisa AS sisa_kain,
                                    created_at AS ts
                                FROM form_cut_piping
                                WHERE id_roll IS NOT NULL

                                UNION ALL

                                SELECT
                                    barcode AS id_roll,
                                    sisa_kain,
                                    COALESCE(created_at, updated_at) AS ts
                                FROM form_cut_alokasi_gr_panel_barcode
                                WHERE barcode IS NOT NULL

                                UNION ALL

                                SELECT
                                    barcode AS id_roll,
                                    sisa_kain,
                                    COALESCE(created_at, updated_at) AS ts
                                FROM form_cut_reject_barcode
                                WHERE barcode IS NOT NULL
                            ) cand
                            JOIN (
                                SELECT id_roll, MAX(ts) AS ts
                                FROM (
                                    SELECT id_roll, COALESCE(created_at, updated_at) AS ts
                                    FROM form_cut_input_detail
                                    WHERE id_roll IS NOT NULL

                                    UNION ALL

                                    SELECT id_roll, created_at AS ts
                                    FROM form_cut_piping
                                    WHERE id_roll IS NOT NULL

                                    UNION ALL

                                    SELECT barcode AS id_roll, COALESCE(created_at, updated_at) AS ts
                                    FROM form_cut_alokasi_gr_panel_barcode
                                    WHERE barcode IS NOT NULL

                                    UNION ALL

                                    SELECT barcode AS id_roll, COALESCE(created_at, updated_at) AS ts
                                    FROM form_cut_reject_barcode
                                    WHERE barcode IS NOT NULL
                                ) all_ts
                                GROUP BY id_roll
                            ) last_ts ON cand.id_roll = last_ts.id_roll
                            AND cand.ts = last_ts.ts
                        ) sub ON si.id_roll = sub.id_roll
                        SET si.qty = sub.sisa_kain
                        WHERE si.qty != sub.sisa_kain
                    ");

                    return array(
                        "status" => 200,
                        "message" => $roll->count()." roll berhasil diubah."
                    );
                }
            }

            return array(
                "status" => 400,
                "message" => "Roll yang tidak sesuai tidak ditemukan."
            );
        }

        return array(
            "status" => 400,
            "message" => "Roll tidak valid."
        );
    }

    public function fixMultipleRollQty($idRolls) {
        $rollSuccessArr = [];
        $rollFailedArr = [];
        for ($i = 0; $i < count($idRolls); $i++) {
            $idRoll = $idRolls[$i];
            $rollId = $idRoll;
            $rollQty = null;
            $rollUse = null;

            if ($rollId) {
                $fixRollQty = $this->fixRollQty($rollId, $rollQty);

                if ($fixRollQty) {
                    if (isset($fixRollQty->status)) {
                        if ($fixRollQty->status == 200) {
                            array_push($rollSuccessArr, $rollId);

                            continue;
                        }
                    }
                }
            }

            array_push($rollFailedArr, $rollId);
        }

        return array(
            "status" => 200,
            "message" => count($rollSuccessArr)." berhasil diupdate <br> ".count($rollFailedArr)." gagal diupdate <br>",
            "success" => $rollSuccessArr,
            "failed" => $rollFailedArr
        );
    }

    public function fixChainedQty($idRoll, $firstId) {
        DB::enableQueryLog();

        if (empty($idRoll)) {
            return false;
        }

        $formCutDetail = FormCutInputDetail::selectRaw("
                id,
                id_roll,
                ROUND(qty, 2) qty,
                ROUND(
                    CASE
                        WHEN status IN ('extension','extension complete')
                            THEN qty - total_pemakaian_roll
                        ELSE sisa_kain
                    END,
                    2
                ) AS sisa_kain,
                COALESCE(created_at, updated_at) created_at,
                'form_cut_input_detail' AS type
            ")
            ->where('id_roll', $idRoll)
            // Form / marker cancel tidak ikut rantai, sama seperti report mutasi
            ->whereRaw($this->sqlFormCutTidakCancel());

        $piping = Piping::selectRaw("
                id,
                id_roll,
                ROUND(qty, 2) AS qty,
                ROUND(qty_sisa, 2) AS sisa_kain,
                created_at,
                'form_cut_piping' AS type
            ")
            ->where('id_roll', $idRoll);

        $formCutAlokasiGantiRejectPanel = FormCutAlokasiGantiRejectPanel::selectRaw("
                id,
                barcode AS id_roll,
                ROUND(qty_roll, 2) AS qty,
                ROUND(sisa_kain, 2) AS sisa_kain,
                created_at,
                'form_cut_alokasi_gr_panel_barcode' AS type
            ")
            ->where('barcode', $idRoll);

        $formCutRejectBarcode = FormCutRejectBarcode::selectRaw("
                id,
                barcode AS id_roll,
                ROUND(qty_roll, 2) AS qty,
                ROUND(sisa_kain, 2) AS sisa_kain,
                created_at,
                'form_cut_reject_barcode' AS type
            ")
            ->where('barcode', $idRoll);

        // Gabungkan query dengan union (atau unionAll) dan tambahkan orderBy di akhir
        $pemakaian = $formCutDetail
            ->union($piping)
            ->union($formCutAlokasiGantiRejectPanel)
            ->union($formCutRejectBarcode)
            ->orderBy('created_at') // Menggunakan alias 'ts' (atau 'created_at' jika subquery disamakan nama aliasnya)
            ->get();

        if ($pemakaian && $pemakaian->count() > 0) {
            // Check first Qty
            if ($firstId) {
                $firstFormCutDetail = FormCutInputDetail::where("id_roll", $idRoll)->where("id", $firstId)->first();

                if (!$firstFormCutDetail) {
                    $firstFormCutDetail = DB::table("form_cut_input_detail_delete")->where("old_id", $firstId)->first();
                }
            } else {
                $firstFormCutDetail = $pemakaian->first();
            }

            $currentPenerimaan = [];
            $currentQty = null;
            $createdBefore = null;
            $returCutting = $this->returCuttingRoll($idRoll);
            $noRiReturCutting = $this->noRiReturCutting($returCutting);
            foreach ($pemakaian as $index => $detail) {
                // Ambil batas bawah dari iterasi sebelumnya, lalu langsung update di awal
                // supaya tidak terlewat ketika iterasi kena `continue`
                $prevCreatedAt = $createdBefore;
                $currentCreatedAt = $detail->created_at;
                if ($currentCreatedAt) {
                    $createdBefore = $currentCreatedAt;
                }

                // Check Penerimaan
                $penerimaan = null;
                if ($index == 0) {
                    $penerimaan = DB::table("penerimaan_cutting")->where("id_roll", $detail->id_roll)->when($currentCreatedAt, fn ($q) => $q->where("created_at", "<=", $currentCreatedAt))->whereNotIn("id", $currentPenerimaan)->get();

                    if ($penerimaan->count() < 1 && $currentCreatedAt) {
                        $penerimaan = DB::table("penerimaan_cutting")->where("id_roll", $detail->id_roll)->where("created_at", ">", $currentCreatedAt)->whereNotIn("id", $currentPenerimaan)->orderBy("created_at", "asc")->limit(1)->get();
                    }

                    // when there is no penerimaan on first roll
                    if ($penerimaan->count() < 1) {
                        $currentQty = $firstFormCutDetail ? $firstFormCutDetail->qty : null;
                    }
                } else {
                    $penerimaan = DB::table("penerimaan_cutting")->where("id_roll", $detail->id_roll)->
                        when($prevCreatedAt, fn ($q) => $q->where("created_at", ">", $prevCreatedAt))->
                        when($currentCreatedAt, fn ($q) => $q->where("created_at", "<=", $currentCreatedAt))->
                        whereNotIn("id", $currentPenerimaan)->get();
                }

                $retur = DB::connection("mysql_sb")->table("whs_lokasi_inmaterial")->
                        selectRaw("whs_lokasi_inmaterial.id, ROUND((CASE WHEN whs_lokasi_inmaterial.satuan = 'YARD' OR whs_lokasi_inmaterial.satuan = 'YRD' THEN whs_lokasi_inmaterial.qty_aktual * 0.9144 ELSE whs_lokasi_inmaterial.qty_aktual END), 2) qty_aktual_konv")->
                        leftJoin("whs_inmaterial_fabric", "whs_inmaterial_fabric.no_dok", "=", "whs_lokasi_inmaterial.no_dok")->
                        where("whs_lokasi_inmaterial.no_dok", "LIKE", "GK/RI%")->
                        where("supplier", "LIKE", "Production - Cutting")->
                        where("whs_lokasi_inmaterial.no_barcode", $detail->id_roll)->
                        whereNotIn("whs_lokasi_inmaterial.no_dok", $noRiReturCutting)->
                        when($prevCreatedAt, fn ($q) => $q->where("whs_inmaterial_fabric.tgl_dok", ">", date("Y-m-d", strtotime($prevCreatedAt))))->
                        when($currentCreatedAt, fn ($q) => $q->where("whs_inmaterial_fabric.tgl_dok", "<=", date("Y-m-d", strtotime($currentCreatedAt))))->
                        get();

                $qtyPenerimaan = 0;
                if ($penerimaan) {
                    foreach ($penerimaan as $p) {
                        $qtyPenerimaan += $p->qty_konv;

                        array_push($currentPenerimaan, $p->id);
                    }
                }

                $qtyRetur = 0;
                if ($retur) {
                    foreach ($retur as $r) {
                        $qtyRetur += $r->qty_aktual_konv;
                    }
                }

                // Adjustment fabric barcode & koreksi selisih ikut menambah / mengurangi qty roll, sama seperti penerimaan & retur.
                // Adjustment dibatasi per tanggal (tgl_saldo tanpa jam), koreksi per waktu (koreksi_at).
                // Kalau baris pertama tidak punya penerimaan, qty awalnya diambil dari form (sudah termasuk adjustment / koreksi
                // waktu roll di-scan), jadi tidak ditambah lagi supaya tidak dobel.
                $qtyAdjustment = 0;
                $pakaiQtyForm = $index == 0 && (!$penerimaan || $penerimaan->count() < 1);
                if (!$pakaiQtyForm) {
                    $qtyAdjustment = $this->qtyAdjustmentRoll($detail->id_roll, $prevCreatedAt, $currentCreatedAt)
                        + $this->qtyKoreksiRoll($detail->id_roll, $prevCreatedAt, $currentCreatedAt);

                    // Retur Cutting ke Warehouse (pending & sudah diterima) per waktu kirim
                    $qtyRetur += $this->qtyReturCutting($returCutting, $prevCreatedAt, $currentCreatedAt);
                }

                if ($detail->type == "form_cut_input_detail") {
                    // Ganti where()->first() menjadi find()
                    $currentDetail = FormCutInputDetail::find($detail->id);
                    if (!$currentDetail) {
                        continue;
                    }

                    $formCut = $currentDetail->formCutInput;
                    if (!$formCut) {
                        continue;
                    }

                    $currentDetail->qty = $currentQty + $qtyPenerimaan - $qtyRetur + $qtyAdjustment;

                    // Recalculate :
                    $sambunganRoll = $currentDetail->sambungan_roll;
                    $qty = $currentDetail->qty;

                    // Panjang Act
                    $pAct = $formCut->p_act + ($formCut->comma_p_act / 100);
                    if ($currentDetail->berat_amparan > 0) {
                        $pAct = $currentDetail->berat_amparan;
                    }

                    // Normal
                    if ($currentDetail->sambungan == 0) {
                        $sambungan = 0;
                        $estAmpar = $pAct > 0 ? $qty / $pAct : 0;
                        $pemakaianLembar = ($pAct * $currentDetail->lembar_gelaran) + $sambunganRoll + $currentDetail->sisa_gelaran;
                        $totalPemakaian = (($pAct * $currentDetail->lembar_gelaran) + $currentDetail->sisa_gelaran + $currentDetail->kepala_kain + $currentDetail->sisa_tidak_bisa + $currentDetail->reject + $currentDetail->piping + $sambunganRoll);
                        $shortRoll = (($pAct * $currentDetail->lembar_gelaran) + $currentDetail->sambungan + $currentDetail->sisa_gelaran + $currentDetail->kepala_kain + $currentDetail->sisa_tidak_bisa + $currentDetail->reject + $currentDetail->piping + $currentDetail->sisa_kain + $sambunganRoll) - $qty;
                        $sisaKain = $currentDetail->sisa_kain;

                        $currentQty = $sisaKain;
                        $currentIdRoll = $currentDetail->id_roll;
                    } else { // Sambungan
                        $sambungan = $currentDetail->sambungan;
                        $estAmpar = $pAct > 0 ? $qty / $pAct : 0; // Proteksi division by zero
                        $pemakaianLembar = ($sambungan * $currentDetail->lembar_gelaran) + $sambunganRoll + $currentDetail->sisa_gelaran;
                        $totalPemakaian = (($sambungan * $currentDetail->lembar_gelaran) + $currentDetail->sisa_gelaran + $currentDetail->kepala_kain + $currentDetail->sisa_tidak_bisa + $currentDetail->reject + $currentDetail->piping + $sambunganRoll);
                        $shortRoll = 0;
                        $sisaKain = 0;
                        $currentStatus = 'extension complete';

                        $currentQty = $qty - (($sambungan * $currentDetail->lembar_gelaran) + $currentDetail->kepala_kain + $currentDetail->sisa_tidak_bisa + $currentDetail->reject + $currentDetail->piping);
                        $currentIdRoll = $currentDetail->id_roll;
                    }

                    // Save Detail
                    $currentDetail->est_amparan = round($estAmpar, 2);
                    $currentDetail->pemakaian_lembar = round($pemakaianLembar, 2);
                    $currentDetail->total_pemakaian_roll = round($totalPemakaian, 2);
                    $currentDetail->sambungan = round($sambungan, 2);
                    $currentDetail->sisa_kain = round($sisaKain, 2);
                    $currentDetail->short_roll = round($shortRoll, 2);
                    Log::channel("fixChainedQty")->info("Detail Value = pemakaian : $pemakaianLembar, totalpemakaian : $totalPemakaian, sisakain : $sisaKain, shortroll : $shortRoll, currentIdRoll : $currentIdRoll, currentQty : $currentQty");

                    // Don't save when closed
                    $checkClosing = checkClosingDate($formCut->waktu_selesai);
                    if (!$checkClosing) {
                        $currentDetail->save();
                    }
                }

                if ($detail->type == "form_cut_piping") {
                    // Ganti find()
                    $currentDetail = Piping::find($detail->id);
                    if ($currentDetail) {
                        $currentDetail->qty = $currentQty + $qtyPenerimaan - $qtyRetur + $qtyAdjustment;
                        $currentDetail->short_roll = $currentDetail->qty - $currentDetail->piping + $currentDetail->qty_sisa;

                        $currentQty = $currentDetail->qty_sisa;
                        $currentIdRoll = $currentDetail->id_roll;
                        Log::channel("fixChainedQty")->info("Detail Value = piping : {$currentDetail->piping}, sisakain : {$currentDetail->qty_sisa}, shortroll : {$currentDetail->short_roll}, currentIdRoll : $currentIdRoll, currentQty : $currentQty");

                        // Don't save when closed
                        $checkClosing = checkClosingDate($currentDetail->created_at);
                        if (!$checkClosing) {
                            $currentDetail->save();
                        }
                    }
                }

                if ($detail->type == "form_cut_alokasi_gr_panel_barcode") {
                    // Ganti find()
                    $currentDetail = FormCutAlokasiGantiRejectPanel::find($detail->id);
                    if ($currentDetail) {
                        $currentDetail->qty_roll = $currentQty + $qtyPenerimaan - $qtyRetur + $qtyAdjustment;
                        $currentDetail->sisa_kain = $currentDetail->qty_roll - $currentDetail->qty_pakai;

                        $currentQty = $currentDetail->sisa_kain;
                        $currentIdRoll = $currentDetail->barcode;
                        Log::channel("fixChainedQty")->info("Detail Value = reject : {$currentDetail->qty_pakai}, sisakain : {$currentDetail->sisa_kain}, currentIdRoll : $currentIdRoll, currentQty : $currentQty");

                        // Don't save when closed
                        $checkClosing = checkClosingDate($currentDetail->created_at);
                        if (!$checkClosing) {
                            $currentDetail->save();
                        }
                    }
                }

                if ($detail->type == "form_cut_reject_barcode") {
                    // Ganti find()
                    $currentDetail = FormCutRejectBarcode::find($detail->id);
                    if ($currentDetail) {
                        // Pemakaian form reject = qty pakai + qty reject.
                        // Sisa kain tetap sesuai input (seperti form_cut_input_detail),
                        // short roll = qty_pakai + qty_reject + sisa_kain - qty_roll ikut menyesuaikan.
                        $currentDetail->qty_roll = round($currentQty + $qtyPenerimaan - $qtyRetur + $qtyAdjustment, 2);
                        $currentDetail->qty_total = round(($currentDetail->qty_pakai ?? 0) + ($currentDetail->qty_reject ?? 0), 2);

                        $currentQty = $currentDetail->sisa_kain;
                        $currentIdRoll = $currentDetail->barcode;
                        Log::channel("fixChainedQty")->info("Detail Value = form reject pakai : {$currentDetail->qty_pakai}, reject : {$currentDetail->qty_reject}, sisakain : {$currentDetail->sisa_kain}, currentIdRoll : $currentIdRoll, currentQty : $currentQty");

                        // Don't save when closed
                        $checkClosing = checkClosingDate($currentDetail->created_at);
                        if (!$checkClosing) {
                            $currentDetail->save();
                        }
                    }
                }
            }

            // Fix Scanned Item
            $this->fixRollQty($idRoll);
        }
    }

    /**
     * Regenerate isi form_cut_input_detail_output untuk seluruh Form Cut yang sudah selesai.
     * Form pada periode yang sudah closing selalu dilewati, form yang punya transaksi
     * switching output dilewati kecuali $force bernilai true.
     *
     * Jika $dateFrom / $dateTo diisi, hanya form dengan tanggal selesai (waktu_selesai) di rentang tersebut.
     *
     * @param  bool         $force     lanjutkan walaupun form pernah dipakai switching output
     * @param  string|null  $dateFrom  tanggal awal (Y-m-d), null = tanpa batas awal
     * @param  string|null  $dateTo    tanggal akhir (Y-m-d), null = tanpa batas akhir
     */
    public function generateFormCutInputDetailOutputAll($force = false, $dateFrom = null, $dateTo = null) {
        ini_set('max_execution_time', 3600);

        // Query log menyimpan tiap query beserta binding-nya sepanjang request.
        // Pada ribuan form, log inilah yang paling cepat menghabiskan memory.
        DB::connection()->disableQueryLog();

        // Debugbar (lokal / APP_DEBUG) punya collector query & model sendiri, jadi
        // tidak ikut mati oleh disableQueryLog() di atas dan harus dimatikan terpisah
        if (class_exists(\Barryvdh\Debugbar\LaravelDebugbar::class) && app()->bound(\Barryvdh\Debugbar\LaravelDebugbar::class)) {
            app(\Barryvdh\Debugbar\LaravelDebugbar::class)->disable();
        }

        $total = 0;
        $generated = 0;
        $skippedClosing = 0;
        $skippedSwitching = 0;
        $failedCount = 0;
        $failed = [];

        // Tanggal closing diambil sekali saja, kalau lewat checkClosingDate akan
        // ada satu query tambahan untuk tiap form yang diproses
        $lastClosing = DB::table('data_locks')->where('is_locked', true)->orderBy('end_date', 'desc')->value('end_date');

        // Query builder (bukan Eloquent) + kolom seperlunya, supaya tidak ada model
        // beserta relasinya yang menumpuk di memory selama proses berjalan.
        $formCutQuery = DB::table("form_cut_input")->
            select("id", "no_form", "waktu_selesai")->
            where("status", 'SELESAI PENGERJAAN');

        // Filter rentang tanggal selesai (opsional)
        if ($dateFrom) {
            $formCutQuery->where("waktu_selesai", ">=", $dateFrom." 00:00:00");
        }
        if ($dateTo) {
            $formCutQuery->where("waktu_selesai", "<=", $dateTo." 23:59:59");
        }

        $formCutQuery->
            orderBy("id")->
            chunkById(200, function ($formCuts) use ($force, $lastClosing, &$total, &$generated, &$skippedClosing, &$skippedSwitching, &$failedCount, &$failed) {
                foreach ($formCuts as $formCut) {
                    $total++;

                    // Periode sudah ditutup, form tidak boleh diubah
                    if ($lastClosing && $formCut->waktu_selesai && $lastClosing >= date('Y-m-d', strtotime($formCut->waktu_selesai))) {
                        $skippedClosing++;

                        continue;
                    }

                    $result = $this->generateFormCutInputDetailOutput($formCut->id, $force);

                    $status = is_array($result) && isset($result['status']) ? $result['status'] : 400;

                    if ($status == 200) {
                        $generated++;
                    } else if ($status == 409) {
                        $skippedSwitching++;
                    } else {
                        $failedCount++;

                        // Daftar form gagal dibatasi supaya tidak ikut membengkak
                        if (count($failed) < 50) {
                            $failed[] = $formCut->no_form." : ".(is_array($result) && isset($result['message']) ? $result['message'] : "Gagal generate output.");
                        }
                    }

                    unset($result);
                }

                unset($formCuts);

                gc_collect_cycles();
            });

        return [
            'status' => 200,
            'message' => "Generate output selesai. <b>".$generated."</b> dari <b>".$total."</b> form berhasil digenerate.".
                ($skippedClosing > 0 ? "<br>".$skippedClosing." form dilewati (periode sudah closing)." : "").
                ($skippedSwitching > 0 ? "<br>".$skippedSwitching." form dilewati (ada transaksi switching output)." : "").
                ($failedCount > 0 ? "<br>".$failedCount." form gagal :<br>".implode("<br>", array_slice($failed, 0, 10)).($failedCount > 10 ? "<br>..." : "") : ""),
            'additional' => [
                'total' => $total,
                'generated' => $generated,
                'skipped_closing' => $skippedClosing,
                'skipped_switching' => $skippedSwitching,
                'failed' => $failedCount,
                'failed_forms' => $failed,
            ],
        ];
    }

    /**
     * @param  int   $formCutId  id form_cut_input
     * @param  bool  $force      lanjutkan walaupun form pernah dipakai switching output
     */
    public function generateFormCutInputDetailOutput($formCutId, $force = false) {
        $isSuperadmin = Auth::user()->roles->whereIn("nama_role", ["superadmin"])->count() > 0;

        $formCut = DB::table("form_cut_input")->
            selectRaw("id, no_form, id_marker, COALESCE(DATE(waktu_selesai), DATE(waktu_mulai), tgl_form_cut) as tanggal_form")->
            where("id", $formCutId)->
            first();

        if (!$formCut) {
            return [
                "status" => 400,
                "message" => "Form Cut tidak ditemukan.",
            ];
        }

        // Output hasil switching akan hangus karena generate mengisi ulang seluruh output form
        if (!$force) {
            $switchingCount = DB::table("form_cut_input_detail_output_logs")->
                where("is_active", 1)->
                where(function ($query) use ($formCutId) {
                    $query->where("form_cut_input_id_asal", $formCutId)->orWhere("form_cut_input_id_tujuan", $formCutId);
                })->
                count();

            if ($switchingCount > 0) {
                return [
                    "status" => 409,
                    "message" => $formCut->no_form." sudah ada transfer switching.",
                ];
            }
        }

        // Group gelaran dihitung langsung di database, tidak perlu memuat seluruh detail gelaran
        $formCutDetailGroups = DB::table("form_cut_input_detail")->
            selectRaw("group_roll, SUM(lembar_gelaran) as total_lembar_gelaran")->
            where("form_cut_id", $formCut->id)->
            groupBy("group_roll")->
            get();

        if ($formCutDetailGroups->count() < 1) {
            if ($isSuperadmin) {
                // Menambahkan array/object baru ke collection
                $formCutDetailGroups->push((object)[
                    'group_roll' => "",
                    'total_lembar_gelaran' => 0
                ]);
            } else {
                return [
                    "status" => 400,
                    "message" => "Form ".$formCut->no_form." belum memiliki detail gelaran.",
                ];
            }
        }

        // Marker Detail
        $markerDetails = DB::table("marker_input_detail")->
            select("marker_input_detail.id", "marker_input_detail.size", "marker_input_detail.ratio")->
            join("marker_input", "marker_input.id", "=", "marker_input_detail.marker_id")->
            where("marker_input.kode", $formCut->id_marker)->
            get();

        if ($markerDetails->count() < 1) {
            return [
                "status" => 400,
                "message" => "Marker / detail marker untuk form ".$formCut->no_form." tidak ditemukan.",
            ];
        }

        // Part Detail: semua part detail aktif dari part yang terhubung ke form ini (lewat part_form).
        // Form sebelum tanggal OUTPUT_PER_PART_DETAIL_START_DATE tidak dipecah per part detail.
        $perPartDetail = !self::OUTPUT_PER_PART_DETAIL_START_DATE || ($formCut->tanggal_form && $formCut->tanggal_form >= self::OUTPUT_PER_PART_DETAIL_START_DATE);

        $partDetailIds = !$perPartDetail ? collect() : PartForm::with(['part', 'part.partDetails'])->
            where("form_id", $formCut->id)->
            get()->
            flatMap(function ($partForm) {
                return $partForm->part ? $partForm->part->partDetails : [];
            })->
            filter(function ($partDetail) {
                return $partDetail->status != "inactive";
            })->
            pluck("id")->
            unique()->
            values();

        // Form belum terhubung ke part: tetap generate satu baris per group x size (part_detail_id null)
        if ($partDetailIds->count() < 1) {
            $partDetailIds = collect([null]);
        }

        $createdBy = Auth::user() ? Auth::user()->id : null;
        $now = Carbon::now();

        // Clear form cut input detail output when exist
        FormCutInputDetailOutput::where("form_cut_input_id", $formCutId)->delete();

        // Insert Form Cut Detail Output: group roll x marker detail (size) x part detail
        // (ditulis per batch supaya array tidak menumpuk)
        $formCutDetailOutput = [];
        foreach ($formCutDetailGroups as $detailGroup) {
            foreach ($markerDetails as $markerDetail) {
                foreach ($partDetailIds as $partDetailId) {
                    $formCutDetailOutput[] = [
                        "form_cut_input_id" => $formCut->id,
                        "group_roll" => $detailGroup->group_roll,
                        "marker_input_detail_id" => $markerDetail->id,
                        "part_detail_id" => $partDetailId,
                        "size_asal" => $markerDetail->size,
                        "ratio" => $markerDetail->ratio,
                        "total_lembar_gelaran" => $detailGroup->total_lembar_gelaran,
                        "qty_output_original" => $markerDetail->ratio * $detailGroup->total_lembar_gelaran,
                        "qty_output_aktual" => $markerDetail->ratio * $detailGroup->total_lembar_gelaran,
                        "is_active" => 1,
                        "created_by" => $createdBy,
                        "created_at" => $now,
                        "updated_at" => $now
                    ];

                    if (count($formCutDetailOutput) >= 500) {
                        $this->upsertFormCutInputDetailOutput($formCutDetailOutput);

                        $formCutDetailOutput = [];
                    }
                }
            }
        }

        if (count($formCutDetailOutput) > 0) {
            $this->upsertFormCutInputDetailOutput($formCutDetailOutput);
        }

        unset($formCutDetailOutput, $formCutDetailGroups, $markerDetails, $partDetailIds);

        return [
            "status" => 200,
            "message" => $formCut->no_form." Berhasil digenerate",
        ];
    }

    public function deleteFormCutInputDetailOutput($formCutId, $force = false) {
        $formCut = DB::table("form_cut_input")->select("id", "no_form", "waktu_selesai")->where("id", $formCutId)->first();

        if (!$formCut) {
            return [
                "status" => 400,
                "message" => "Form Cut tidak ditemukan.",
            ];
        }

        // Tidak bisa dihapus kalau periode form sudah ditutup (berlaku juga saat $force)
        if (checkClosingDate($formCut->waktu_selesai)) {
            return [
                "status" => 400,
                "message" => $formCut->no_form." tidak dapat dihapus karena periode sudah ditutup.",
            ];
        }

        // Tidak bisa dihapus kalau form sudah punya stocker (berlaku juga saat $force)
        $stockerCount = DB::table("stocker_input")->where("form_cut_id", $formCut->id)->count();

        if ($stockerCount > 0) {
            return [
                "status" => 400,
                "message" => $formCut->no_form." sudah memiliki ".$stockerCount." stocker, output tidak dapat dihapus.",
            ];
        }

        // Output hasil switching ikut hangus kalau output form dihapus
        if (!$force) {
            $switchingCount = DB::table("form_cut_input_detail_output_logs")->
                where("is_active", 1)->
                where(function ($query) use ($formCutId) {
                    $query->where("form_cut_input_id_asal", $formCutId)->orWhere("form_cut_input_id_tujuan", $formCutId);
                })->
                count();

            if ($switchingCount > 0) {
                return [
                    "status" => 409,
                    "message" => $formCut->no_form." sudah ada transfer switching.",
                ];
            }
        }

        $deletedCount = FormCutInputDetailOutput::where("form_cut_input_id", $formCut->id)->delete();

        return [
            "status" => 200,
            "message" => $formCut->no_form." Berhasil dihapus (".$deletedCount." output)",
        ];
    }

    private function upsertFormCutInputDetailOutput($rows) {
        FormCutInputDetailOutput::upsert($rows, ['form_cut_input_id', 'group_roll', 'marker_input_detail_id', 'part_detail_id'], ['size_asal', 'ratio', 'total_lembar_gelaran', 'qty_output_original', 'qty_output_aktual', 'is_active', 'created_by', 'created_at', 'updated_at']);
    }

    public function finishProcess($id = null, $data = []) {
        if ($id && count($data) > 0) {
            $finishTime = $data['finishTime'];
            $consAct = $data['consAct'];
            $unitConsAct = $data['unitConsAct'];
            $consActNoSr = $data['consActNoSr'];
            $unitConsActNoSr = $data['unitConsActNoSr'];
            $totalLembar = $data['totalLembar'];
            $consWsUprate = $data['consWsUprate'];
            $consMarkerUprate = $data['consMarkerUprate'];
            $consWsUprateNoSr = $data['consWsUprateNoSr'];
            $consMarkerUprateNoSr = $data['consMarkerUprateNoSr'];
            $operator = $data['operator'];
            $formNotes = $data['formNotes'];

            DB::beginTransaction();
            try {
                $formCutInputData = FormCutInput::where("id", $id)->first();

                // Last Detail
                $lastDetail = FormCutInputDetail::where("form_cut_id", $formCutInputData->id)->orderBy("created_at", "desc")->first();

                if ($lastDetail) {

                    // When extension on last
                    if ($lastDetail->status == "extension") {

                        // Get the roll in need for extension
                        $needExtensionDetail = DB::table("form_cut_input_detail")->where("id", $lastDetail->id_sambungan)->first();
                        if ($needExtensionDetail) {
                            return array(
                                "status" => 400,
                                "message" => "Sambungan untuk Roll berikut belum ada <br><b>".($needExtensionDetail->id_roll ? " ROLL ".$needExtensionDetail->id_roll : "  ITEM ".$needExtensionDetail->id_item)."</b><br> (Sisa Gelaran : ".($needExtensionDetail->sisa_gelaran).")" ,
                            );
                        }
                    }
                    // the needing roll for extension
                    else if ($lastDetail->status == "need extension") {
                        $currentIdRoll = $lastDetail->id_roll;

                        // Delete the roll in need for extension (fail to create extension so user must input it again)
                        $lastDetail->delete();

                        // Update scanned item (roll detail & qty)
                        $this->fixRollQty($currentIdRoll);

                        return array(
                            "status" => 400,
                            "message" => "Roll ".$currentIdRoll." gagal disimpan" ,
                        );
                    }
                }

                // Get latest no. cut
                $formCutInputSimilarLatestData = DB::table("form_cut_input")->leftJoin("marker_input", "marker_input.id", "=", "form_cut_input.marker_id")->
                    where("marker_input.act_costing_ws", $formCutInputData->marker->act_costing_ws)->
                    where("marker_input.color", $formCutInputData->marker->color)->
                    where("marker_input.panel", $formCutInputData->marker->panel)->
                    where("form_cut_input.status", "SELESAI PENGERJAAN")->
                    where("form_cut_input.id", "!=", $formCutInputData->id)->
                    orderBy("form_cut_input.waktu_selesai", "desc")->
                    first();

                $formCutInputSimilarLatest = $formCutInputSimilarLatestData ? $formCutInputSimilarLatestData->no_cut : 0;

                // Update the Form to be Finished
                $finishTime = $finishTime;
                $waktuSelesai = (empty($finishTime) || !strtotime($finishTime)) ? Carbon::now() : Carbon::parse($finishTime);

                $updateFormCutInput = FormCutInput::where("id", $id)->update([
                    "status" => "SELESAI PENGERJAAN",
                    "waktu_selesai" => $waktuSelesai,
                    "cons_act" => $consAct,
                    "unit_cons_act" => $unitConsAct,
                    "cons_act_nosr" => $consActNoSr,
                    "unit_cons_act_nosr" => $unitConsActNoSr,
                    "total_lembar" => $totalLembar,
                    "no_cut" => $formCutInputSimilarLatest + 1,
                    "cons_ws_uprate" => $consWsUprate,
                    "cons_marker_uprate" => $consMarkerUprate,
                    "cons_ws_uprate_nosr" => $consWsUprateNoSr,
                    "cons_marker_uprate_nosr" => $consMarkerUprateNoSr,
                    "operator" => $operator,
                    "notes" => $formNotes,
                ]);

                // Backup the incomplete Form Cut Detail (Roll Spreading)
                $notCompletedDetails = DB::table("form_cut_input_detail")->where("form_cut_id", $formCutInputData->id)->where("no_form_cut_input", $formCutInputData->no_form)->whereRaw("(status = 'not complete' OR status = 'extension')")->whereRaw("form_cut_input_detail.updated_at >= DATE(NOW()-INTERVAL 6 MONTH)")->get();
                if ($notCompletedDetails->count() > 0) {
                    foreach ($notCompletedDetails as $notCompletedDetail) {
                        DB::table("form_cut_input_detail_delete")->insert([
                            "form_cut_id" => $notCompletedDetail->form_cut_id,
                            "no_form_cut_input" => $notCompletedDetail->no_form_cut_input,
                            "id_roll" => $notCompletedDetail->id_roll,
                            "id_item" => $notCompletedDetail->id_item,
                            "color_act" => $notCompletedDetail->color_act,
                            "detail_item" => $notCompletedDetail->detail_item,
                            "group_roll" => $notCompletedDetail->group_roll,
                            "lot" => $notCompletedDetail->lot,
                            "roll" => $notCompletedDetail->roll,
                            "roll_buyer" => $notCompletedDetail->roll_buyer,
                            "qty" => $notCompletedDetail->qty,
                            "unit" => $notCompletedDetail->unit,
                            "sisa_gelaran" => $notCompletedDetail->sisa_gelaran,
                            "sambungan_roll" => $notCompletedDetail->sambungan_roll,
                            "sambungan" => $notCompletedDetail->sambungan,
                            "est_amparan" => $notCompletedDetail->est_amparan,
                            "lembar_gelaran" => $notCompletedDetail->lembar_gelaran,
                            "average_time" => $notCompletedDetail->average_time,
                            "kepala_kain" => $notCompletedDetail->kepala_kain,
                            "sisa_tidak_bisa" => $notCompletedDetail->sisa_tidak_bisa,
                            "reject" => $notCompletedDetail->reject,
                            "sisa_kain" => ($notCompletedDetail->sisa_kain ? $notCompletedDetail->sisa_kain : 0),
                            "pemakaian_lembar" => $notCompletedDetail->pemakaian_lembar,
                            "short_roll" => $notCompletedDetail->short_roll,
                            "piping" => $notCompletedDetail->piping,
                            "total_pemakaian_roll" => $notCompletedDetail->total_pemakaian_roll,
                            "status" => $notCompletedDetail->status,
                            "metode" => $notCompletedDetail->metode,
                            "group_stocker" => $notCompletedDetail->group_stocker,
                            "created_at" => $notCompletedDetail->created_at,
                            "updated_at" => $notCompletedDetail->updated_at,
                            "deleted_by" => Auth::user()->username,
                            "deleted_at" => Carbon::now(),
                        ]);

                        // delete incomplete lap
                        FormCutInputDetailLap::where("form_cut_input_detail_id", $notCompletedDetail->id)->delete();
                    }
                }

                // delete incomplete detail
                FormCutInputDetail::where("form_cut_id", $formCutInputData->id)->where("no_form_cut_input", $formCutInputData->no_form)->whereRaw("(status = 'not complete' OR status = 'extension')")->delete();

                // store to part form
                $partData = DB::table("part")->select('part.id')->
                    where("act_costing_id", $formCutInputData->marker->act_costing_id)->
                    where("act_costing_ws", $formCutInputData->marker->act_costing_ws)->
                    where("panel", $formCutInputData->marker->panel)->
                    first();

                if ($partData) {
                    $currentPartForm = PartForm::where("part_id", $partData->id)->where("form_id", $formCutInputData->id)->first();

                    if (!$currentPartForm) {
                        $lastPartForm = DB::table("part_form")->select("kode")->orderBy("kode", "desc")->first();
                        $urutanPartForm = $lastPartForm ? intval(substr($lastPartForm->kode, -5)) + 1 : 1;
                        $kodePartForm = "PFM" . sprintf('%05s', $urutanPartForm);

                        $addToPartForm = PartForm::create([
                            "kode" => $kodePartForm,
                            "part_id" => $partData->id,
                            "form_id" => $formCutInputData->id,
                            "created_at" => Carbon::now(),
                            "updated_at" => Carbon::now(),
                        ]);

                        // check part form before generate form cut input detail output
                        if ($addToPartForm) {
                            $this->generateFormCutInputDetailOutput($id, $force = true);
                        }

                        // check part split
                        $partSplit = DB::table("part_split")->where('part_id', $partData->id)->where("form_id", $formCutInputData->id)->first();
                        if ($partSplit) {

                            // reset no. cut
                            $updateFormCutInput = FormCutInput::where("id", $id)->update([
                                'no_cut' => 1
                            ]);
                        }
                    }
                }

                app('App\Http\Controllers\General\DashboardController')->cutting_chart_trigger_all(date("Y-m-d"));
                app('App\Http\Controllers\General\DashboardController')->cutting_trigger_chart_by_mejaid(date("Y-m-d"), (($formCutInputData && $formCutInputData->alokasiMeja) ? $formCutInputData->alokasiMeja->username : null));

                DB::commit();

                return $updateFormCutInput;
            } catch (\Throwable $th) {
                DB::rollBack();

                return ['status' => 400, 'message' => $th->getMessage()];
            }
        }

        return ['status' => 400, 'message' => "Data tidak ditemukan"];
    }

    /**
     * Regenerate isi form_cut_input_detail_output milik sebuah Form Cut (normal)
     * dengan memanggil stored procedure generate_form_cut_output.
     *
     * @param  int   $id     id form_cut_input
     * @param  bool  $force  lanjutkan walaupun form pernah dipakai switching output
     */
    public function callGenerateFormCutOutputDetail($id, $force = false) {
        $formCut = FormCutInput::where("id", $id)->first();

        if (!$formCut) {
            return ['status' => 400, 'message' => "Form Cut tidak ditemukan."];
        }

        if (!$formCut->marker || $formCut->marker->markerDetails->count() < 1) {
            return ['status' => 400, 'message' => "Marker / detail marker untuk form ".$formCut->no_form." tidak ditemukan."];
        }

        if (FormCutInputDetail::where("form_cut_id", $formCut->id)->count() < 1) {
            return ['status' => 400, 'message' => "Form ".$formCut->no_form." belum memiliki detail gelaran."];
        }

        // Output hasil switching akan hangus karena generate menghapus lalu mengisi ulang seluruh output form
        $switchingCount = DB::table("form_cut_input_detail_output_logs")->
            where("is_active", 1)->
            whereRaw("(form_cut_input_id_asal = ? OR form_cut_input_id_tujuan = ?)", [$formCut->id, $formCut->id])->
            count();

        if ($switchingCount > 0 && !$force) {
            return [
                'status' => 409,
                'message' => "Form ".$formCut->no_form." memiliki ".$switchingCount." transaksi switching output. Generate ulang akan mengembalikan qty output ke hasil marker (data switching hangus).",
                'additional' => ['switching' => $switchingCount],
            ];
        }

        DB::beginTransaction();
        try {
            $this->generateFormCutInputDetailOutput($formCut->id);

            // Stored procedure tidak mengisi is_active, samakan dengan penulis output yang lain
            FormCutInputDetailOutput::where("form_cut_input_id", $formCut->id)->update(["is_active" => 1]);

            $generated = FormCutInputDetailOutput::where("form_cut_input_id", $formCut->id)->count();

            if ($generated < 1) {
                DB::rollBack();

                return ['status' => 400, 'message' => "Output form ".$formCut->no_form." gagal digenerate (tidak ada baris yang dihasilkan)."];
            }

            DB::commit();

            return [
                'status' => 200,
                'message' => "Output form ".$formCut->no_form." berhasil digenerate (".$generated." baris).",
                'additional' => ['total' => $generated],
            ];
        } catch (\Throwable $th) {
            DB::rollBack();

            Log::error("Gagal generate form cut output form ".$formCut->no_form." : ".$th->getMessage());

            return ['status' => 400, 'message' => $th->getMessage()];
        }
    }

    public function takeSimilarFormCutDetailBef($idRoll, $createdAt) {
        if (!$idRoll || !$createdAt) {
            return "Parameter tidak valid";
        }

        $formCutDetailUsage = FormCutInputDetail::selectRaw("
                id,
                id_roll,
                ROUND(qty, 2) qty,
                ROUND(
                    CASE
                        WHEN status IN ('extension','extension complete')
                            THEN qty - total_pemakaian_roll
                        ELSE sisa_kain
                    END,
                    2
                ) AS sisa_kain,
                COALESCE(created_at, updated_at) created_at,
                'form_cut_input_detail' AS type
            ")
            ->where('id_roll', $idRoll)
            ->where('created_at', '<', $createdAt);

        $piping = Piping::selectRaw("
                id,
                id_roll,
                ROUND(qty, 2) AS qty,
                ROUND(qty_sisa, 2) AS sisa_kain,
                created_at,
                'form_cut_piping' AS type
            ")
            ->where('id_roll', $idRoll)
            ->where('created_at', '<', $createdAt);

        $formCutAlokasiGantiRejectPanel = FormCutAlokasiGantiRejectPanel::selectRaw("
                id,
                barcode AS id_roll,
                ROUND(qty_roll, 2) AS qty,
                ROUND(sisa_kain, 2) AS sisa_kain,
                created_at,
                'form_cut_alokasi_gr_panel_barcode' AS type
            ")
            ->where('barcode', $idRoll)
            ->where('created_at', '<', $createdAt);

        $formCutRejectBarcode = FormCutRejectBarcode::selectRaw("
                id,
                barcode AS id_roll,
                ROUND(qty_roll, 2) AS qty,
                ROUND(sisa_kain, 2) AS sisa_kain,
                created_at,
                'form_cut_reject_barcode' AS type
            ")
            ->where('barcode', $idRoll)
            ->where('created_at', '<', $createdAt);

        // Gabungkan query dengan union (atau unionAll) dan tambahkan orderBy di akhir
        $similarFormCutDetailBef = $formCutDetailUsage
            ->union($piping)
            ->union($formCutAlokasiGantiRejectPanel)
            ->union($formCutRejectBarcode)
            ->orderBy('created_at')
            ->first();

        return $similarFormCutDetailBef;
    }

    /**
     * Stock checker WIP Cutting.
     *
     * Query laporan Mutasi WIP Cutting Detail itu besar (semua WS). Supaya cepat, filter
     * ws / color / size / so_det disisipkan langsung ke setiap sumber data di dalam query,
     * bukan di hasil akhirnya.
     *
     * Langkah:
     *  1. Cari daftar so_det yang mau dicek (query kecil ke master_sb_ws).
     *  2. Ubah daftar itu jadi potongan SQL, misalnya "IN (11,12)".
     *  3. Sisipkan potongan SQL itu ke titik-titik tertentu di query laporan.
     *
     * Kalau titik sisip tidak ketemu (karena query laporan berubah), fungsi ini error,
     * supaya hasilnya tidak diam-diam salah.
     *
     * @param  string $query       hasil ReportCuttingController::buildReportMutasiWipCuttingDetailQuery()
     * @param  string $start_date  tanggal awal yang sama dengan saat query dibuat
     * @param  array  $filters     isi salah satu / gabungan:
     *                             'ws', 'color', 'size'          → teks
     *                             'so_det_id'                    → [11, 12] atau "11,12"
     *                             'combos'                       → [[ws, color, size], ...] (semua dest dari size itu ikut)
     * @return array  [$query, $bindings]  ($bindings selalu kosong, semua nilai sudah tersisip)
     */
    public function applyStockCheckerWipCuttingFilter(string $query, $start_date, array $filters)
    {
        // Langkah 1: cari so_det yang mau dicek
        $soDetRows = $this->findStockCheckerSoDets($filters);

        // Langkah 2a: filter untuk sumber yang punya kolom so_det → "IN (11,12)"
        $soDetIds = [];
        foreach ($soDetRows as $row) {
            $soDetIds[] = (int) $row->id_so_det; // dipaksa angka, jadi aman disisipkan langsung
        }
        $soDetIds = array_values(array_unique($soDetIds));

        if (count($soDetIds) > 0) {
            $inSoDet = 'IN (' . implode(',', $soDetIds) . ')';
        } else {
            $inSoDet = 'IN (NULL)'; // tidak ada so_det → tidak ada data yang cocok
        }

        // Langkah 2b: filter untuk sumber yang hanya punya teks ws / color / size
        // (adjustment, switching adjustment, inject mutasi). Size bisa ditulis "M" atau "M - dest".
        $pdo = DB::connection()->getPdo();
        $textList = [];
        foreach ($soDetRows as $row) {
            foreach ([$row->size, $row->size_dest] as $sizeText) {
                if ($row->ws === null || $row->color === null || $sizeText === null) {
                    continue;
                }

                // PDO::quote memberi tanda kutip & escape, jadi teks aman disisipkan
                $textList[] = '(' . $pdo->quote((string) $row->ws) . ', ' . $pdo->quote((string) $row->color) . ', ' . $pdo->quote((string) $sizeText) . ')';
            }
        }
        $textList = array_values(array_unique($textList));

        // Menghasilkan: (tabel.ws, tabel.color, tabel.size) IN (('WS','COLOR','SIZE'), ...) AND
        $textFilter = function ($table, $wsColumn, $colorColumn, $sizeColumn) use ($textList) {
            if (count($textList) == 0) {
                return "0 = 1 AND"; // tidak ada yang cocok
            }

            return "({$table}.{$wsColumn}, {$table}.{$colorColumn}, {$table}.{$sizeColumn}) IN (" . implode(', ', $textList) . ") AND";
        };

        // Langkah 3: sisipkan filter ke query laporan.
        // Query laporan punya 2 versi: lama (sebelum 2026-05-01) dan baru. Jumlah titik sisip-nya beda.
        $isOldQuery = $start_date < '2026-05-01';

        // Setiap baris: [pola yang dicari, teks pengganti, jumlah wajib di query lama, jumlah wajib di query baru]
        // $m = hasil pencarian pola; $m[1], $m[2] = bagian dalam kurung (...) pada pola.
        $injections = [
            // Cutting form biasa
            [
                "/form_cut_input\.`status` = 'SELESAI PENGERJAAN'/",
                fn ($m) => "form_cut_input.`status` = 'SELESAI PENGERJAAN' AND marker_input_detail.so_det_id {$inSoDet}",
                2, 2,
            ],
            // Cutting stocker additional
            [
                "/form_cut_input\.STATUS = 'SELESAI PENGERJAAN'/",
                fn ($m) => "form_cut_input.STATUS = 'SELESAI PENGERJAAN' AND stocker_ws_additional_detail.so_det_id {$inSoDet}",
                2, 2,
            ],
            // Cutting piece
            [
                "/form_cut_piece_detail\.STATUS = 'complete'/",
                fn ($m) => "form_cut_piece_detail.STATUS = 'complete' AND form_cut_piece_detail_size.so_det_id {$inSoDet}",
                2, 2,
            ],
            // Cutting reject
            [
                "/AND form_cut_reject_detail\.qty > 0/",
                fn ($m) => "AND form_cut_reject_detail.qty > 0 AND form_cut_reject_detail.so_det_id {$inSoDet}",
                2, 2,
            ],
            // Stocker / DC (query lama pakai 'Y', query baru pakai 'y')
            [
                "/\(s\.cancel IS NULL OR s\.cancel != '([Yy])'\) and/",
                fn ($m) => "(s.cancel IS NULL OR s.cancel != '{$m[1]}') and s.so_det_id {$inSoDet} and",
                2, 4,
            ],
            // Saldo awal cutting
            [
                "/where mut_cut_pcs_tmp_detail\.tgl_trans/",
                fn ($m) => "where mut_cut_pcs_tmp_detail.id_so_det {$inSoDet} and mut_cut_pcs_tmp_detail.tgl_trans",
                1, 1,
            ],
            // Switching log: $m[2] = "asal" atau "tujuan"
            [
                "/WHERE(\s*)\(COALESCE\(pcust\.set_part_status, pd_(asal|tujuan)\.part_status\) != 'complement'/",
                fn ($m) => "WHERE{$m[1]}msb_{$m[2]}.id_so_det {$inSoDet} AND (COALESCE(pcust.set_part_status, pd_{$m[2]}.part_status) != 'complement'",
                0, 12,
            ],
            // Scrap
            [
                "/WHERE fcs\.status = 'complete'/",
                fn ($m) => "WHERE fss.so_det_id {$inSoDet} AND fcs.status = 'complete'",
                0, 2,
            ],
            // Inject mutasi cutting (teks)
            [
                "/inject_mutasi_cutting(\s*)WHERE/",
                fn ($m) => "inject_mutasi_cutting{$m[1]}WHERE " . $textFilter('inject_mutasi_cutting', 'ws', 'color', 'size'),
                2, 2,
            ],
            // WIP adjustment (teks)
            [
                "/wip_adjustment(\s*)WHERE/",
                fn ($m) => "wip_adjustment{$m[1]}WHERE " . $textFilter('wip_adjustment', 'no_ws', 'color', 'size'),
                1, 1,
            ],
            // WIP switching adjustment, sisi asal (kolom from_*)
            [
                "/wip_switching_adj(\s*)WHERE(\s*)from_tgl_saldo/",
                fn ($m) => "wip_switching_adj{$m[1]}WHERE{$m[2]}" . $textFilter('wip_switching_adj', 'from_no_ws', 'from_color', 'from_size') . " from_tgl_saldo",
                1, 1,
            ],
            // WIP switching adjustment, sisi tujuan
            [
                "/wip_switching_adj(\s*)WHERE(\s*)tgl_saldo/",
                fn ($m) => "wip_switching_adj{$m[1]}WHERE{$m[2]}" . $textFilter('wip_switching_adj', 'no_ws', 'color', 'size') . " tgl_saldo",
                1, 1,
            ],
        ];

        foreach ($injections as [$pattern, $replacement, $countOld, $countNew]) {
            // preg_replace_callback (bukan preg_replace) supaya teks berisi "$" atau "\" tidak dianggap kode regex
            $query = preg_replace_callback($pattern, $replacement, $query, -1, $found);

            $expected = $isOldQuery ? $countOld : $countNew;
            if ($found !== $expected) {
                throw new \RuntimeException("Stock checker: titik filter '{$pattern}' ditemukan {$found}x, seharusnya {$expected}x. Query Mutasi WIP Cutting Detail kemungkinan berubah, sesuaikan CuttingService::applyStockCheckerWipCuttingFilter.");
            }
        }

        return [$query, []];
    }

    /**
     * Cari so_det (beserta ws, color, size) yang mau dicek stock checker.
     * Semua isian filter digabung dengan AND. Nilai dari user masuk lewat binding (?).
     */
    private function findStockCheckerSoDets(array $filters): array
    {
        $ws    = trim((string) ($filters['ws'] ?? ''));
        $color = trim((string) ($filters['color'] ?? ''));
        $size  = trim((string) ($filters['size'] ?? ''));

        // so_det_id boleh array [11, 12] atau teks "11,12". Yang bukan angka dibuang.
        $soDetInput = $filters['so_det_id'] ?? [];
        if (!is_array($soDetInput)) {
            $soDetInput = explode(',', (string) $soDetInput);
        }

        $soDetIds = [];
        foreach ($soDetInput as $id) {
            $id = trim((string) $id);
            if ($id !== '' && is_numeric($id)) {
                $soDetIds[] = (int) $id;
            }
        }
        $soDetIds = array_values(array_unique($soDetIds));

        // combos: [[ws, color, size], ...]. Yang tidak lengkap dibuang, yang dobel diambil sekali.
        $comboInput = $filters['combos'] ?? [];
        if (!is_array($comboInput)) {
            $comboInput = [];
        }

        $combos = [];
        foreach ($comboInput as $combo) {
            if (!is_array($combo) || count($combo) !== 3) {
                continue;
            }

            $combo = array_values($combo);
            $comboWs    = trim((string) $combo[0]);
            $comboColor = trim((string) $combo[1]);
            $comboSize  = trim((string) $combo[2]);

            if ($comboWs === '' || $comboColor === '' || $comboSize === '') {
                continue;
            }

            $combos[$comboWs . '|' . $comboColor . '|' . $comboSize] = [$comboWs, $comboColor, $comboSize];
        }

        if ($ws === '' && count($soDetIds) == 0 && count($combos) == 0) {
            throw new \InvalidArgumentException('Isi minimal WS atau SO Det ID.');
        }

        // Susun WHERE
        $where    = [];
        $bindings = [];

        if ($ws !== '') {
            $where[]    = 'ws = ?';
            $bindings[] = $ws;
        }

        if ($color !== '') {
            $where[]    = 'color = ?';
            $bindings[] = $color;
        }

        if ($size !== '') {
            $where[]    = "(size = ? OR CONCAT(size, ' - ', dest) = ?)";
            $bindings[] = $size;
            $bindings[] = $size;
        }

        if (count($soDetIds) > 0) {
            $where[] = 'id_so_det IN (' . implode(',', array_fill(0, count($soDetIds), '?')) . ')';
            foreach ($soDetIds as $id) {
                $bindings[] = $id;
            }
        }

        if (count($combos) > 0) {
            $comboWhere = [];
            foreach ($combos as $combo) {
                $comboWhere[] = '(ws = ? AND color = ? AND size = ?)';
                $bindings[]   = $combo[0];
                $bindings[]   = $combo[1];
                $bindings[]   = $combo[2];
            }
            $where[] = '(' . implode(' OR ', $comboWhere) . ')';
        }

        return DB::select("
            SELECT id_so_det, ws, color, size, CONCAT(size, ' - ', dest) size_dest
            FROM master_sb_ws
            WHERE " . implode(' AND ', $where), $bindings);
    }

    /**
     * Saldo akhir WIP Cutting per ws / color / size / panel / part.
     *
     * Memakai query stock checker yang sama (sudah difilter di sumber), lalu dijumlah
     * per ws, color, size, panel, nama_part.
     *
     * @param  string $date     tanggal saldo (Y-m-d), saldo akhir = posisi akhir tanggal ini
     * @param  array  $filters  sama dengan applyStockCheckerWipCuttingFilter (ws / color / size / so_det_id / combos)
     * @return array  [{ws, color, size, panel, nama_part, saldo_akhir}, ...]
     */
    public function getSaldoAkhirWipCutting($date, array $filters): array
    {
        [$query, $bindings] = $this->applyStockCheckerWipCuttingFilter(
            app(\App\Http\Controllers\Cutting\ReportCuttingController::class)->buildReportMutasiWipCuttingDetailQuery($date, $date, '2026-03-01'),
            $date,
            $filters
        );

        // Laporan bisa punya beberapa baris untuk kombinasi yang sama (beda dest / part detail).
        // Jumlahkan di PHP; barisnya sudah sedikit karena query sudah difilter.
        $saldo = [];
        foreach (DB::select($query, $bindings) as $row) {
            $key = $row->ws . '|' . $row->color . '|' . $row->size . '|' . $row->panel . '|' . $row->nama_part;

            // Baris pertama untuk kombinasi ini: buat dulu dengan saldo 0
            if (!isset($saldo[$key])) {
                $saldo[$key] = (object) [
                    'ws'          => $row->ws,
                    'color'       => $row->color,
                    'size'        => $row->size,
                    'panel'       => $row->panel,
                    'nama_part'   => $row->nama_part,
                    'saldo_akhir' => 0,
                ];
            }

            $saldo[$key]->saldo_akhir += (float) $row->saldo_akhir_adjustment;
        }

        return array_values($saldo);
    }

    /**
     * Filter panel / part untuk hasil stock checker.
     *
     * Panel & nama part baru terbentuk di tengah query (part complement, part_custom, STK-bag),
     * jadi tidak disisipkan ke sumber data; cukup difilter di sini karena hasil query sudah
     * dipersempit oleh filter WS / SO Det. Pencocokan: sama persis, tidak peka huruf besar/kecil.
     */
    public function filterStockCheckerRowsByPanelPart(array $rows, $panel = null, $part = null): array
    {
        $normalize = fn ($value) => mb_strtoupper(trim((string) $value));

        $panel = $normalize($panel);
        $part  = $normalize($part);

        if ($panel === '' && $part === '') {
            return $rows;
        }

        return array_values(array_filter($rows, function ($row) use ($normalize, $panel, $part) {
            return ($panel === '' || $normalize($row->panel ?? '') === $panel)
                && ($part === '' || $normalize($row->nama_part ?? '') === $part);
        }));
    }
}
