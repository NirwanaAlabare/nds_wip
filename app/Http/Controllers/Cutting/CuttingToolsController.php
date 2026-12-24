<?php

namespace App\Http\Controllers\Cutting;

use App\Http\Controllers\Controller;
use App\Models\Cutting\FormCutInputDetail;
use App\Models\Cutting\FormCutInputDetailOutput;
use App\Models\Cutting\FormCutPiece;
use App\Models\Cutting\FormCutPieceDetail;
use App\Models\Cutting\FormCutPieceDetailSize;
use App\Models\Cutting\ScannedItem;
use App\Models\Cutting\FormCutInput;
use App\Models\Cutting\MutasiCuttingPcsSaldoTmp;
use App\Models\Cutting\MutasiCuttingPcsSaldo;
use App\Models\Cutting\MutasiCuttingPcsSaldoDetailTmp;
use App\Models\Cutting\MutasiCuttingPcsSaldoDetail;
use App\Models\Marker\Marker;
use App\Models\Marker\MarkerDetail;
use App\Models\Part\Part;
use App\Models\Part\PartDetail;
use App\Models\Part\PartForm;
use App\Models\Stocker\Stocker;
use App\Models\Stocker\StockerAdditional;
use App\Models\SignalBit\ActCosting;
use App\Models\MasterSbWs;
use App\Services\StockerService;
use App\Services\CuttingService;
use App\Services\CuttingPieceService;
use App\Services\CuttingFabricRekapService;
use App\Imports\ImportCuttingManual;
use App\Imports\ImportSaldoAwalCutting;
use App\Imports\ImportSaldoAwalCuttingDetail;
use Maatwebsite\Excel\Facades\Excel;
use \avadim\FastExcelLaravel\Excel as FastExcel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Yajra\DataTables\Facades\DataTables;
use DB;

class CuttingToolsController extends Controller
{
    const MODIFY_FORM_MARKER_LOG = 'modify_form_marker';

    // Model pemakaian roll => kolom ID roll, qty roll-nya dihitung ulang setelah restore dari activity_log
    const RESTORE_ROLL_COLUMNS = [
        "App\Models\Cutting\FormCutInputDetail"             => "id_roll",
        "App\Models\Cutting\Piping"                         => "id_roll",
        "App\Models\Cutting\FormCutAlokasiGantiRejectPanel" => "barcode",
        "App\Models\Cutting\FormCutRejectBarcode"           => "barcode",
    ];

    public function index() {
        $orders = ActCosting::select('id', 'kpno', 'styleno')->where('status', '!=', 'CANCEL')->where('cost_date', '>=', '2023-01-01')->where('type_ws', 'STD')->orderBy('cost_date', 'desc')->orderBy('kpno', 'asc')->get();

        return view('cutting.tools.tools', [
            "page" => "dashboard-cutting",
            "orders" => $orders
        ]);
    }

    /**
     * Preview restore by ID : tampilkan nilai saat ini vs setelah restore, tanpa menyimpan apa pun.
     * Validasinya sama dengan restoreActivityLog (checkRestoreLog / checkReverseFormMarker).
     */
    public function previewRestoreActivityLog(Request $request)
    {
        $validatedRequest = $request->validate([
            "log_id" => "required|numeric",
        ]);

        try {
            $check = $this->checkRestoreLog($validatedRequest['log_id']);

            if (isset($check['error'])) {
                return response()->json(['message' => $check['error']], $check['status']);
            }

            $log = $check['log'];

            if ($check['mode'] == 'reverse') {
                $preview = $this->previewReverseFormMarker($log);

                if (isset($preview['error'])) {
                    return response()->json(['message' => $preview['error']], $preview['status']);
                }
            } else {
                $preview = $this->previewRestoreModel($check);
            }

            return response()->json(array_merge([
                'mode' => $check['mode'],
                'log'  => [
                    'id'           => $log->id,
                    'created_at'   => $log->created_at,
                    'activity'     => $log->description,
                    'subject_type' => class_basename($log->subject_type),
                    'subject_id'   => $log->subject_id,
                    'user'         => $log->causer_id ? DB::table('users')->where('id', $log->causer_id)->value('username') : null,
                ],
            ], $preview));
        } catch (\Exception $e) {
            return response()->json(['message' => 'Terjadi kesalahan: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Preview log "deleted" / "updated". Model hanya di-fill (tidak di-save), jadi nilai yang tampil
     * sudah melewati cast / mutator yang sama dengan saat restore.
     */
    private function previewRestoreModel(array $check): array
    {
        $log      = $check['log'];
        $notes    = [];
        $rows     = [];
        $isCreate = $check['mode'] == 'create';

        $restored = $isCreate ? new $check['modelClass'] : clone $check['model'];
        $restored->fill($check['attributes']);
        $restoredValues = $restored->getAttributes();

        foreach (array_keys($check['attributes']) as $field) {
            if (!array_key_exists($field, $restoredValues)) {
                continue;
            }

            $rows[] = [
                'group'    => null,
                'field'    => $field,
                'current'  => $isCreate ? null : $check['model']->getRawOriginal($field),
                'restored' => $restoredValues[$field],
                'changed'  => $isCreate || $restored->isDirty($field),
            ];
        }

        if (!$isCreate) {
            // Nilai sekarang berbeda dengan hasil update di log ini = sudah diubah lagi setelahnya
            $afterLog = clone $check['model'];
            $afterLog->fill(array_intersect_key($check['logged'], $check['attributes']));
            $changedLater = array_diff(array_keys($afterLog->getDirty()), ['created_at', 'updated_at']);

            if ($changedLater) {
                $notes[] = 'Data sudah berubah lagi setelah log ini (' . implode(', ', $changedLater) . '). Restore akan menimpa perubahan yang lebih baru.';
            }
        }

        $rollColumn = self::RESTORE_ROLL_COLUMNS[$check['modelClass']] ?? null;
        if ($rollColumn && !empty($restoredValues[$rollColumn])) {
            $notes[] = 'Qty roll ' . $restoredValues[$rollColumn] . ' beserta pemakaian lainnya akan dihitung ulang setelah restore.';
        }

        return ['rows' => $rows, 'notes' => $notes];
    }

    /**
     * Preview reverse Modify Form Marker : marker form, alokasi part & stocker yang akan dikembalikan.
     */
    private function previewReverseFormMarker($log): array
    {
        $check = $this->checkReverseFormMarker($log);

        if (isset($check['error'])) {
            return $check;
        }

        $snapshot = $check['snapshot'];
        $form     = $check['form'];
        $rows     = [];
        $notes    = [];

        $addRow = function ($group, $field, $current, $restored) use (&$rows) {
            $rows[] = [
                'group'    => $group,
                'field'    => $field,
                'current'  => $current,
                'restored' => $restored,
                'changed'  => $current != $restored,
            ];
        };

        $addRow('Form ' . $form->no_form, 'marker_id', $form->marker_id, $snapshot['old_marker_id']);
        $addRow('Form ' . $form->no_form, 'id_marker', $form->id_marker, $snapshot['old_id_marker']);

        $partForms = PartForm::whereIn('id', array_keys($snapshot['part_forms'] ?? []))->pluck('part_id', 'id');
        foreach (($snapshot['part_forms'] ?? []) as $partFormId => $partId) {
            if ($partForms->has($partFormId)) {
                $addRow('Part Form #' . $partFormId, 'part_id', $partForms[$partFormId], $partId);
            }
        }

        // Stocker bisa ratusan, jadi hanya kolom yang berubah yang ditampilkan
        $snapshotStockers = $snapshot['stockers'] ?? [];
        $stockers = Stocker::withoutGlobalScopes()->whereIn('id', array_keys($snapshotStockers))->get()->keyBy('id');
        $changedStocker = 0;
        foreach ($snapshotStockers as $stockerId => $attributes) {
            if (!$stockers->has($stockerId)) {
                continue;
            }

            $stocker = $stockers[$stockerId];
            $stocker->fill($attributes);
            $dirty = $stocker->getDirty();

            foreach ($dirty as $field => $value) {
                $addRow('Stocker ' . ($stocker->getRawOriginal('id_qr_stocker') ?: '#' . $stockerId), $field, $stocker->getRawOriginal($field), $value);
            }

            $changedStocker += $dirty ? 1 : 0;
        }

        if ($snapshotStockers) {
            $notes[] = $changedStocker . ' dari ' . count($snapshotStockers) . ' stocker akan dikembalikan, lalu range numbering stocker diurutkan ulang.';
        }

        $newMarker = $check['newMarker'];
        if ($newMarker && !FormCutInput::where('marker_id', $newMarker->id)->where('id', '!=', $form->id)->exists()) {
            $notes[] = 'Marker ' . $newMarker->kode . ' (hasil modify) akan di-cancel karena tidak dipakai form lain.';
        }

        return ['rows' => $rows, 'notes' => $notes];
    }

    /**
     * Validasi log yang akan di-restore, dipakai preview & restore.
     * Gagal : ['error' => pesan, 'status' => kode http].
     * Berhasil : ['log', 'mode' => create|update|reverse, 'modelClass', 'model', 'attributes', 'logged'].
     */
    private function checkRestoreLog($logId): array
    {
        $log = DB::table('activity_log')->where('id', $logId)->first();

        if (!$log) {
            return ['error' => 'Log tidak ditemukan.', 'status' => 404];
        }

        // Reverse Modify Form Marker
        if ($log->log_name == self::MODIFY_FORM_MARKER_LOG) {
            return ['log' => $log, 'mode' => 'reverse'];
        }

        if (!in_array($log->description, ['deleted', 'updated'])) {
            return ['error' => 'Hanya bisa melakukan restore untuk event "deleted" atau "updated".', 'status' => 400];
        }

        $modelClass = $log->subject_type;
        if (!class_exists($modelClass)) {
            return ['error' => 'Model class tidak valid: ' . $modelClass, 'status' => 400];
        }

        $properties = json_decode($log->properties, true);

        if ($log->description == 'deleted') {
            $attributes = $properties['attributes'] ?? null;

            if (!$attributes) {
                return ['error' => 'Tidak ada data atribut untuk direstore dari log "deleted".', 'status' => 400];
            }

            // Data dibuat ulang dengan ID asli, jadi tidak bisa jika ID-nya sudah ada lagi
            $key = (new $modelClass)->fill($attributes)->getKey();
            if ($key && $modelClass::withoutGlobalScopes()->whereKey($key)->exists()) {
                return ['error' => 'Data dengan ID ' . $key . ' sudah ada (kemungkinan sudah pernah di-restore).', 'status' => 400];
            }

            return ['log' => $log, 'mode' => 'create', 'modelClass' => $modelClass, 'model' => null, 'attributes' => $attributes, 'logged' => $attributes];
        }

        $oldAttributes = $properties['old'] ?? null;
        $modelId = $log->subject_id;

        if (!$oldAttributes || !$modelId) {
            return ['error' => 'Tidak ada data "old" atau "subject_id" untuk direstore dari log "updated".', 'status' => 400];
        }

        $model = $modelClass::find($modelId);
        if (!$model) {
            return ['error' => 'Data dengan ID ' . $modelId . ' tidak ditemukan untuk diupdate.', 'status' => 404];
        }

        return ['log' => $log, 'mode' => 'update', 'modelClass' => $modelClass, 'model' => $model, 'attributes' => $oldAttributes, 'logged' => $properties['attributes'] ?? []];
    }

    public function restoreActivityLog(Request $request)
    {
        $validatedRequest = $request->validate([
            "log_id" => "required|numeric",
        ]);

        try {
            $check = $this->checkRestoreLog($validatedRequest['log_id']);

            if (isset($check['error'])) {
                return response()->json(['message' => $check['error']], $check['status']);
            }

            $log = $check['log'];

            if ($check['mode'] == 'reverse') {
                return $this->reverseFormMarker($log);
            }

            $modelClass = $check['modelClass'];

            if ($check['mode'] == 'create') {
                $modelClass::create($check['attributes']);
                $message = 'Data dari log #' . $log->id . ' berhasil dibuat ulang.';
            } else {
                $check['model']->update($check['attributes']);
                $message = 'Data dengan ID ' . $log->subject_id . ' berhasil dikembalikan ke kondisi sebelum diupdate (dari log #' . $log->id . ').';
            }

            // Model pemakaian roll: hitung ulang rantai qty roll + scanned_item setelah restore
            if (array_key_exists($modelClass, self::RESTORE_ROLL_COLUMNS)) {
                $rollColumn = self::RESTORE_ROLL_COLUMNS[$modelClass];
                $model = $modelClass::find($log->subject_id);

                if ($model && $model[$rollColumn]) {
                    $cuttingService = new CuttingService();
                    $cuttingService->fixChainedQty($model[$rollColumn], null);
                }
            }

            return response()->json(['message' => $message]);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Terjadi kesalahan: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Mass restore dari Logs Cutting (checkbox). Tiap log diproses lewat restoreActivityLog,
     * urut dari log terbaru ke terlama supaya beberapa "updated" pada data yang sama
     * berakhir di kondisi paling awal (seperti undo berurutan).
     */
    public function restoreActivityLogMass(Request $request)
    {
        $validatedRequest = $request->validate([
            "log_ids"   => "required|array|max:500",
            "log_ids.*" => "numeric",
        ]);

        $logIds = collect($validatedRequest['log_ids'])->map(fn ($id) => (int) $id)->unique()->sortDesc()->values();

        $success = [];
        $failed  = [];

        foreach ($logIds as $logId) {
            $response = $this->restoreActivityLog(new Request(['log_id' => $logId]));
            $message  = $response->getData(true)['message'] ?? '-';

            if ($response->getStatusCode() == 200) {
                $success[] = $logId;
            } else {
                $failed[] = ['log_id' => $logId, 'message' => $message];
            }
        }

        return response()->json([
            'message' => count($success) . ' log berhasil di-restore, ' . count($failed) . ' gagal.',
            'success' => $success,
            'failed'  => $failed,
        ], count($success) ? 200 : 400);
    }

    /**
     * Validasi reverse Modify Form Marker, dipakai preview & restore.
     * Gagal : ['error', 'status']. Berhasil : ['snapshot', 'form', 'oldMarker', 'newMarker'].
     */
    private function checkReverseFormMarker($log): array
    {
        $snapshot = json_decode($log->properties, true);

        if (!$snapshot || empty($snapshot['form_id']) || empty($snapshot['new_marker_id']) || empty($snapshot['old_marker_id'])) {
            return ['error' => 'Snapshot modify marker tidak lengkap.', 'status' => 400];
        }

        if (!empty($snapshot['reversed_at'])) {
            return ['error' => 'Modify marker ini sudah di-reverse pada '.$snapshot['reversed_at'].'.', 'status' => 400];
        }

        $form = FormCutInput::find($snapshot['form_id']);
        if (!$form) {
            return ['error' => 'Form tidak ditemukan.', 'status' => 404];
        }

        if (checkClosingDate($form->waktu_selesai)) {
            return ['error' => 'Data tidak dapat disimpan karena periode sudah ditutup.', 'status' => 400];
        }

        // Only reverse when the form still uses the marker created by this modification
        if ($form->marker_id != $snapshot['new_marker_id']) {
            return ['error' => 'Marker form sudah berubah lagi setelah modifikasi ini (sekarang '.$form->id_marker.'). Reverse modifikasi yang lebih baru terlebih dahulu.', 'status' => 400];
        }

        $oldMarker = Marker::find($snapshot['old_marker_id']);
        if (!$oldMarker) {
            return ['error' => 'Marker lama ('.$snapshot['old_id_marker'].') tidak ditemukan.', 'status' => 400];
        }

        // Check Form Cut Input Detail Output
        $hasSwitching = FormCutInputDetailOutput::where("form_cut_input_id", $form->id)
            ->whereColumn("qty_output_original", "!=", "qty_output_aktual")
            ->exists();
        if ($hasSwitching) {
            return ['error' => 'Form sudah ada transfer switching.', 'status' => 400];
        }

        return [
            'snapshot'  => $snapshot,
            'form'      => $form,
            'oldMarker' => $oldMarker,
            'newMarker' => Marker::find($snapshot['new_marker_id']),
        ];
    }

    /**
     * Reverse updateFormMarker using the snapshot stored in activity_log (log_name modify_form_marker).
     */
    private function reverseFormMarker($log)
    {
        $check = $this->checkReverseFormMarker($log);

        if (isset($check['error'])) {
            return response()->json(['message' => $check['error']], $check['status']);
        }

        ['snapshot' => $snapshot, 'form' => $form, 'oldMarker' => $oldMarker, 'newMarker' => $newMarker] = $check;

        $logPrefix = $form->no_form." / ".$form->id." REVERSE (log #".$log->id.")";

        DB::transaction(function () use ($snapshot, $form, $newMarker, $log, $logPrefix) {
            // Restore form marker (Eloquent, so it is recorded in activity_log)
            $form->update([
                "marker_id" => $snapshot['old_marker_id'],
                "id_marker" => $snapshot['old_id_marker'],
            ]);
            Log::channel("Modify Form Marker")->info($logPrefix." Restore Form Marker : ".$snapshot['old_marker_id']." ".$snapshot['old_id_marker']);

            // Restore part form allocation
            foreach (($snapshot['part_forms'] ?? []) as $partFormId => $partId) {
                PartForm::where("id", $partFormId)->update(["part_id" => $partId]);
            }
            Log::channel("Modify Form Marker")->info($logPrefix." Restore Part Form : ".json_encode($snapshot['part_forms'] ?? []));

            // Restore stockers (including the ones canceled by the modification)
            foreach (($snapshot['stockers'] ?? []) as $stockerId => $attributes) {
                $stocker = Stocker::withoutGlobalScopes()->find($stockerId);
                if ($stocker) {
                    $stocker->fill($attributes);
                    $stocker->save();
                }
            }
            Log::channel("Modify Form Marker")->info($logPrefix." Restore Stocker : ".implode(",", array_keys($snapshot['stockers'] ?? [])));

            // Cancel the marker created by the modification when no other form uses it
            if ($newMarker && !FormCutInput::where("marker_id", $newMarker->id)->exists()) {
                $newMarker->update(["cancel" => "Y"]);
                MarkerDetail::where("marker_id", $newMarker->id)->update(["cancel" => "Y"]);
                Log::channel("Modify Form Marker")->info($logPrefix." Cancel New Marker : ".$newMarker->id);
            }

            // Mark snapshot as reversed
            $snapshot['reversed_at'] = Carbon::now()->toDateTimeString();
            $snapshot['reversed_by'] = Auth::user() ? Auth::user()->username : null;
            DB::table('activity_log')->where('id', $log->id)->update(["properties" => json_encode($snapshot)]);
        });

        // Reorder Stocker Range Numbering for both old and new part
        // (data is already committed, so a reorder failure is only reported)
        $stockerService = app(StockerService::class);
        $reorderFailed = false;
        try {
            if (!empty($snapshot['old_part_id'])) {
                $stockerService->reorderStockerNumbering($snapshot['old_part_id'], $oldMarker->color);
            }
            if (!empty($snapshot['new_part_id']) && $snapshot['new_part_id'] != ($snapshot['old_part_id'] ?? null)) {
                $stockerService->reorderStockerNumbering($snapshot['new_part_id'], $newMarker ? $newMarker->color : null);
            }
        } catch (\Throwable $e) {
            $reorderFailed = true;
            Log::channel("Modify Form Marker")->error($logPrefix." Reorder Stocker Numbering Failed : ".$e->getMessage()." at line ".$e->getLine());
        }

        $message = 'Modify marker form '.$form->no_form.' berhasil di-reverse ke marker '.$snapshot['old_id_marker'].'.';
        if ($reorderFailed) {
            $message .= ' Namun reorder numbering stocker gagal, silahkan jalankan ulang reorder.';
        }
        if (!empty($snapshot['created_part_id'])) {
            $message .= ' Part baru (ID '.$snapshot['created_part_id'].') yang dibuat saat modify tidak dihapus.';
        }
        if (!empty($snapshot['created_com_part_detail_ids'])) {
            $message .= ' Complement part detail di part lain (ID '.implode(', ', $snapshot['created_com_part_detail_ids']).') tidak dihapus.';
        }

        return response()->json(['message' => $message]);
    }

    public function getRollQty(Request $request) {
        $id = $request->id;

        $scannedItem = ScannedItem::selectRaw("
            marker_input.buyer,
            marker_input.act_costing_ws no_ws,
            marker_input.style style,
            marker_input.color color,
            scanned_item.id_roll,
            scanned_item.id_item,
            scanned_item.detail_item,
            scanned_item.lot,
            COALESCE(scanned_item.roll, scanned_item.roll_buyer) no_roll,
            scanned_item.qty,
            scanned_item.qty_in,
            scanned_item.qty_stok,
            scanned_item.unit,
            COALESCE(scanned_item.updated_at, scanned_item.created_at) updated_at
        ")->
        leftJoin('form_cut_input_detail', 'form_cut_input_detail.id_roll', '=', 'scanned_item.id_roll')->
        leftJoin('form_cut_input', 'form_cut_input.id', '=', 'form_cut_input_detail.form_cut_id')->
        leftJoin('marker_input', 'marker_input.kode', '=', 'form_cut_input.id_marker')->
        where('scanned_item.id_roll', $id)->
        first();

        if ($scannedItem) {
            return json_encode($scannedItem);
        }

        return  null;
    }

    public function fixRollQty(Request $request, CuttingService $cuttingService) {
        $rollId = $request->id_roll;
        $rollQty = $request->qty;
        $rollUse = null;

        return $cuttingService->fixRollQty($rollId, $rollQty);
    }

    /**
     * Sync Roll Qty: hitung ulang rantai qty satu roll (fixChainedQty) + scanned_item.
     */
    public function syncRollQty(Request $request, CuttingService $cuttingService) {
        $idRoll = trim((string) $request->id_roll);

        if ($idRoll === "") {
            return array(
                "status" => 400,
                "message" => "Harap isi barcode / ID roll."
            );
        }

        if (!$cuttingService->isRollUsed($idRoll)) {
            return array(
                "status" => 400,
                "message" => "Roll <b>".$idRoll."</b> belum memiliki pemakaian (form cutting / piping / GR / form reject)."
            );
        }

        $qtyBefore = ScannedItem::where("id_roll", $idRoll)->value("qty");

        DB::beginTransaction();
        try {
            $cuttingService->fixChainedQty($idRoll, null);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            return array(
                "status" => 400,
                "message" => "Gagal sync roll <b>".$idRoll."</b>.<br>".$e->getMessage()
            );
        }

        $qtyAfter = ScannedItem::where("id_roll", $idRoll)->value("qty");

        Log::channel("fixChainedQty")->info("Sync Roll Qty '".$idRoll."' By ".(Auth::user() ? Auth::user()->id." ".Auth::user()->username : "System")." : ".$qtyBefore." -> ".$qtyAfter);

        return array(
            "status" => 200,
            "message" => "Roll <b>".$idRoll."</b> berhasil di-sync.<br>Qty roll : <b>".($qtyBefore ?? "-")."</b> &rarr; <b>".($qtyAfter ?? "-")."</b>"
        );
    }

    public function getFormRatio(Request $request) {
        $noForm = $request->no_form;

        if ($noForm) {
            $form = FormCutInput::where("no_form", $noForm)->orderBy("created_at", "desc")->first();

            if ($form && $form->marker && $form->marker->markerDetails) {

                // 1. Load existing details with relation (2 queries)
                $existingDetails = $form->marker->markerDetails()
                    ->with('masterSbWs')
                    ->get();

                $existingSoDetIds = $existingDetails->pluck('so_det_id');

                // 2. Load only missing MasterSbWs rows (1 query) and wrap them as MarkerDetail
                $missingDetails = MasterSbWs::where('id_act_cost', $form->marker->act_costing_id)
                    ->where('color', $form->marker->color)
                    ->whereNotIn('id_so_det', $existingSoDetIds)
                    ->get()
                    ->map(function ($sbWs) {
                        $detail = new \App\Models\Marker\MarkerDetail([
                            'id' => null,
                            'marker_id' => null,
                            'so_det_id' => $sbWs->id_so_det,
                            'size' => $sbWs->size,
                            'ratio' => null,
                            'cut_qty' => 0,
                            'cancel' => 'N',
                        ]);

                        // Attach the already-loaded MasterSbWs model directly as the relation
                        $detail->setRelation('masterSbWs', $sbWs);

                        return $detail;
                    });

                // 3. Merge into one collection
                $ratios = $existingDetails->concat($missingDetails);

                return array(
                    "form_id" => $form->id,
                    "kode_marker" => $form->marker->kode,
                    "no_ws" => $form->marker->act_costing_ws,
                    "style" => $form->marker->style,
                    "color" => $form->marker->color,
                    "panel" => $form->marker->panel,
                    "qty_ply" => $form->total_lembar ? ($form->qty_ply ? $form->qty_ply : 0) : 0,
                    "ratio" => $ratios
                );
            }

            return null;
        }

        return null;
    }

    public function updateFormRatio(Request $request) {

        // Check Closing
        $dataCheckClosing = DB::table("form_cut_input")->where("id", $request->modify_ratio_form_id)->first();
        if (checkClosingDate($dataCheckClosing->waktu_selesai)) {
            return array(
                "status" => 400,
                "message" => "Data tidak dapat disimpan karena periode sudah ditutup.",
                "additional" => "Closing"
            );
        }

        $validatedRequest = $request->validate([
            "modify_ratio_form_id" => "required",
            "modify_ratio_kode_marker" => "required",
            "modify_ratio_no_ws" => "required",
            "modify_ratio_style" => "required",
            "modify_ratio_color" => "required",
            "modify_ratio_panel" => "required",
            "modify_ratio_qty_ply" => "required",
        ]);

        if ($validatedRequest) {
            // Check Form Cut Input Detail Output
            $formCutOutputs = FormCutInputDetailOutput::where("form_cut_input_id", $validatedRequest['modify_ratio_form_id'])->get();
            foreach ($formCutOutputs as $formCutOutput) {
                if ($formCutOutput->qty_output_original != $formCutOutput->qty_output_aktual) {
                    return array(
                        "status" => 400,
                        "message" => "Form sudah ada transfer switching."
                    );
                }
            }

            // If not Bypassed
            if (!isset($request['modify_ratio_bypass_stocker'])) {
                $checkStocker = Stocker::where("form_cut_id", $validatedRequest['modify_ratio_form_id'])->first();
                if ($checkStocker) {
                    return array(
                        "status" => 400,
                        "message" => "Form sudah memiliki Stocker."
                    );
                }
            }

            // Check Stocker WS Additional
            $checkStockerWsAdditional = StockerAdditional::where("form_cut_id", $validatedRequest['modify_ratio_form_id'])->first();
            if ($checkStockerWsAdditional) {
                return array(
                    "status" => 400,
                    "message" => "Form sudah ada Stocker Additional."
                );
            }

            // Check SO Det cancel. Dicek sebelum marker baru dibuat, supaya tidak
            // tersisa marker tanpa detail/form kalau transaksi dibatalkan.
            $soDetIds = array_values(array_filter((array) $request["modify_ratio_so_det_id"]));
            $canceledSoDetIds = DB::connection('mysql_sb')->table('so_det')->
                whereIn('id', $soDetIds)->
                where('cancel', 'Y')->
                pluck('id')->
                all();

            // SO Det cancel dengan ratio 0 cukup dibuang dari detail marker baru.
            // Yang ratio-nya > 0 tetap membatalkan transaksi.
            $canceledSizes = [];
            foreach ($request["modify_ratio_so_det_id"] as $i => $soDetId) {
                if (in_array($soDetId, $canceledSoDetIds) && floatval($request["modify_ratio_ratio"][$i] ?? 0) > 0) {
                    $canceledSizes[] = $request["modify_ratio_size"][$i] ?? $soDetId;
                }
            }

            if (count($canceledSizes) > 0) {
                return array(
                    "status" => 400,
                    "message" => "Transaksi dibatalkan. SO Det sudah cancel (Size : " . implode(', ', $canceledSizes) . ")",
                    "additional" => [],
                );
            }

            $oldMarker = Marker::where("kode", $validatedRequest['modify_ratio_kode_marker'])->first();

            $markerCount = Marker::selectRaw("MAX(kode) latest_kode")->whereRaw("kode LIKE 'MRK/" . date('ym') . "/%'")->first();
            $markerNumber = intval(substr($markerCount->latest_kode, -5)) + 1;
            $markerCode = 'MRK/' . date('ym') . '/' . sprintf('%05s', $markerNumber);
            $totalQty = 0;

            foreach ($request["modify_ratio_cut_qty"] as $qty) {
                $totalQty += $qty;
            }

            if ($totalQty != 0) {
                $markerStore = Marker::create([
                    'tgl_cutting' => $oldMarker->tgl_cutting,
                    'kode' => $markerCode,
                    'act_costing_id' => $oldMarker->act_costing_id,
                    'act_costing_ws' => $oldMarker->act_costing_ws,
                    'buyer' => $oldMarker->buyer,
                    'style' => $oldMarker->style,
                    'cons_ws' => $oldMarker->cons_ws,
                    'color' => $oldMarker->color,
                    'panel' => $oldMarker->panel,
                    'panjang_marker' => $oldMarker->panjang_marker,
                    'unit_panjang_marker' => $oldMarker->unit_panjang_marker,
                    'comma_marker' => $oldMarker->comma_marker,
                    'unit_comma_marker' => $oldMarker->unit_comma_marker,
                    'lebar_marker' => $oldMarker->lebar_marker,
                    'unit_lebar_marker' => $oldMarker->unit_lebar_marker,
                    'gelar_qty' => $oldMarker->gelar_qty,
                    'gelar_qty_balance' => $oldMarker->gelar_qty_balance,
                    'po_marker' => $oldMarker->po_marker,
                    'urutan_marker' => $oldMarker->urutan_marker,
                    'cons_marker' => $oldMarker->cons_marker,
                    'gramasi' => $oldMarker->gramasi,
                    'tipe_marker' => $oldMarker->tipe_marker,
                    'notes' => $oldMarker->notes,
                    'cons_piping' => $oldMarker->cons_piping,
                    'cancel' => 'N',
                ]);

                $timestamp = Carbon::now();
                $markerId = $markerStore->id;
                $markerDetailData = [];
                for ($i = 0; $i < count($request["modify_ratio_so_det_id"]); $i++) {
                    // SO Det cancel (ratio pasti 0, yang > 0 sudah ditolak di atas)
                    if (in_array($request["modify_ratio_so_det_id"][$i], $canceledSoDetIds)) {
                        continue;
                    }

                    array_push($markerDetailData, [
                        "marker_id" => $markerId,
                        "so_det_id" => $request["modify_ratio_so_det_id"][$i],
                        "size" => $request["modify_ratio_size"][$i],
                        "ratio" => $request["modify_ratio_ratio"][$i],
                        "cut_qty" => $request["modify_ratio_cut_qty"][$i],
                        "cancel" => 'N',
                        "created_at" => $timestamp,
                        "updated_at" => $timestamp,
                    ]);
                }

                // Ditulis per baris lewat model, bukan MarkerDetail::insert(), karena
                // mass insert tidak memicu event Eloquent sehingga ratio barunya tidak
                // pernah masuk activity log.
                foreach ($markerDetailData as $markerDetailRow) {
                    MarkerDetail::create($markerDetailRow);
                }

                $markerDetailStore = MarkerDetail::where("marker_id", $markerId)->count() == count($markerDetailData);

                if ($markerStore && $markerDetailStore) {
                    // Diambil sebagai instance model supaya update-nya memicu event
                    // (FormCutInput::where(...)->update() tidak memicu apa pun)
                    $formCutInput = FormCutInput::find($validatedRequest["modify_ratio_form_id"]);

                    if (!$formCutInput) {
                        return array(
                            "status" => 400,
                            "message" => "Form Cut tidak ditemukan.",
                            "additional" => [],
                        );
                    }

                    $formCutInput->update([
                        "marker_id" => $markerId,
                        "id_marker" => $markerCode
                    ]);

                    $oldMarkerDeleted = false;
                    if ($oldMarker->id) {
                        $oldMarkerForm = FormCutInput::where("marker_id", $oldMarker->id)->count();

                        if ($oldMarkerForm < 1) {
                            // Dihapus lewat instance, bukan Marker::where(...)->delete()
                            $oldMarkerDeleted = (bool) $oldMarker->delete();
                        }
                    }

                    // Regenerate form cut detail output
                    $cuttingService = new CuttingService();
                    $generateOutput = $cuttingService->generateFormCutInputDetailOutput($validatedRequest['modify_ratio_form_id']);

                    logHistory(
                        $formCutInput->id,
                        [
                            "no_form" => $formCutInput->no_form,
                            "marker_lama" => [
                                "id" => $oldMarker->id,
                                "kode" => $oldMarker->kode,
                                "dihapus" => $oldMarkerDeleted,
                            ],
                            "marker_baru" => [
                                "id" => $markerId,
                                "kode" => $markerCode,
                            ],
                            "ratio" => $markerDetailData,
                            "bypass_stocker" => isset($request['modify_ratio_bypass_stocker']),
                            "generate_output" => $generateOutput,
                        ]
                    );

                    // Ratio sudah berubah, jadi output yang gagal digenerate harus
                    // dilaporkan dan tidak boleh lewat diam-diam seperti sebelumnya
                    if (!is_array($generateOutput) || ($generateOutput['status'] ?? 400) != 200) {
                        return array(
                            "status" => 400,
                            "message" => "Ratio Form berhasil diubah, tetapi output form gagal digenerate : ".(is_array($generateOutput) && isset($generateOutput['message']) ? $generateOutput['message'] : "penyebab tidak diketahui"),
                            "additional" => [],
                        );
                    }

                    return array(
                        "status" => 200,
                        "message" => "Ratio Form berhasil diubah.",
                        "additional" => [],
                    );
                }
            }

            return array(
                "status" => 400,
                "message" => "Total Cut Qty Kosong",
                "additional" => [],
            );
        }
    }

    public function getFormMarker(Request $request) {
        $noForm = $request->no_form;

        if ($noForm) {
            $form = FormCutInput::where("no_form", $noForm)->orderBy("created_at", "desc")->first();

            if ($form && $form->marker && $form->marker->markerDetails) {
                return array(
                    "form_id" => $form->id,
                    "kode_marker" => $form->marker->kode,
                    "no_ws" => $form->marker->act_costing_id,
                    "no_ws_input" => $form->marker->act_costing_ws,
                    "style" => $form->marker->style,
                    "color" => $form->marker->color,
                    "panel" => $form->marker->panel,
                );
            }

            return null;
        }

        return null;
    }

    public function updateFormMarker(Request $request, StockerService $stockerService) {

        // Check Closing
        $dataCheckClosing = DB::table("form_cut_input")->where("id", $request->modify_marker_form_id)->first();
        if (checkClosingDate($dataCheckClosing->waktu_selesai)) {
            return array(
                "status" => 400,
                "message" => "Data tidak dapat disimpan karena periode sudah ditutup.",
                "additional" => "Closing"
            );
        }

        $validatedRequest = $request->validate([
            "modify_marker_form_id" => "required",
            "modify_marker_kode_marker" => "required",
            "modify_marker_no_ws" => "required",
            "modify_marker_color" => "required",
            "modify_marker_panel" => "required",
        ]);

        if ($validatedRequest) {
            // Check Current Form
            $currentForm = FormCutInput::where("id", $validatedRequest['modify_marker_form_id'])->first();

            // Snapshot for reverse (see reverseFormMarker)
            $reverseSnapshot = [
                "form_id" => $currentForm->id,
                "no_form" => $currentForm->no_form,
                "old_marker_id" => $currentForm->marker_id,
                "old_id_marker" => $currentForm->id_marker,
                "new_marker_id" => null,
                "new_id_marker" => null,
                "part_forms" => [],
                "old_part_id" => null,
                "new_part_id" => null,
                "created_part_id" => null,
                "stockers" => [],
            ];
            $stockerSnapshotColumns = ["part_detail_id", "act_costing_ws", "color", "so_det_id", "size", "notes", "cancel"];

            // Check Form Cut Input Detail Output
            $formCutOutputs = FormCutInputDetailOutput::where("form_cut_input_id", $validatedRequest['modify_marker_form_id'])->get();
            foreach ($formCutOutputs as $formCutOutput) {
                if ($formCutOutput->qty_output_original != $formCutOutput->qty_output_aktual) {
                    return array(
                        "status" => 400,
                        "message" => "Form sudah ada transfer switching."
                    );
                }
            }

            // If not Bypassed
            if (!isset($request['modify_bypass_stocker'])) {

                // Check Stocker Availability
                $checkStocker = Stocker::where("form_cut_id", $validatedRequest['modify_marker_form_id'])->first();

                if ($checkStocker) {
                    return array(
                        "status" => 400,
                        "message" => "Form sudah memiliki Stocker."
                    );
                }
            }

            $reorderPartId = null;

            DB::beginTransaction();
            try {

                // Old Marker
                $oldMarker = Marker::where("kode", $validatedRequest['modify_marker_kode_marker'])->first();

                // if (
                //     $oldMarker->act_costing_id != $validatedRequest["modify_marker_no_ws"] ||
                //     $oldMarker->color != $validatedRequest["modify_marker_color"] ||
                //     $oldMarker->panel != $validatedRequest["modify_marker_panel"]
                // ) {

                    // Marker Code
                    $markerCount = Marker::selectRaw("MAX(kode) latest_kode")->whereRaw("kode LIKE 'MRK/" . date('ym') . "/%'")->first();
                    $markerNumber = intval(substr($markerCount->latest_kode, -5)) + 1;
                    $markerCode = 'MRK/' . date('ym') . '/' . sprintf('%05s', $markerNumber);

                    // Order Detail Data
                    $data = collect(DB::connection('mysql_sb')->select("
                        select
                            ac.id,
                            ac.id_buyer,
                            ac.kpno,
                            ac.styleno,
                            sd.color,
                            so_det_color.color as colors,
                            ac.qty order_qty,
                            ms.supplier buyer,
                            k.cons cons_ws,
                            k.unit unit_cons_ws,
                            mp.id panel_id,
                            mp.nama_panel panel,
                            sd.id as so_det_id,
                            sd.size,
                            sd.dest,
                            sum(sd.qty) order_qty
                        from
                            bom_jo_item k
                            inner join so_det sd on k.id_so_det = sd.id
                            inner join so on sd.id_so = so.id
                            inner join act_costing ac on so.id_cost = ac.id
                            inner join mastersupplier ms on ac.id_buyer = ms.Id_Supplier
                            inner join masteritem mi on k.id_item = mi.id_gen
                            inner join masterpanel mp on k.id_panel = mp.id
                            left join (
                                select
                                    ac.id,
                                    GROUP_CONCAT(DISTINCT sd.color) as color
                                from
                                    so_det sd
                                    inner join so on so.id = sd.id_so
                                    inner join act_costing ac on ac.id = so.id_cost
                                where
                                    ac.id = '" . $validatedRequest["modify_marker_no_ws"] . "'
                                group by
                                    ac.id
                            ) so_det_color on so_det_color.id = ac.id
                        where
                            ac.id = '" . $validatedRequest["modify_marker_no_ws"] . "' and sd.color = '" . $validatedRequest["modify_marker_color"] . "' and mp.nama_panel ='" . $validatedRequest["modify_marker_panel"] . "' and k.status = 'M' and k.cancel = 'N' and sd.cancel = 'N' and so.cancel_h = 'N' and ac.status = 'confirm' and mi.mattype = 'F'
                        group by
                            sd.id, k.id_item, k.unit
                    "));

                    // Current Order Data
                    $currentData = $data->first();

                    if (!$oldMarker || !$currentData) {
                        DB::rollBack();

                        return array(
                            "status" => 400,
                            "message" => !$oldMarker ? "Marker lama tidak ditemukan." : "Data order (WS / color / panel) tidak ditemukan.",
                            "additional" => [],
                        );
                    }

                    // Create New Marker
                    $markerStore = Marker::create([
                        'tgl_cutting' => $oldMarker->tgl_cutting,
                        'kode' => $markerCode,
                        'act_costing_id' => $currentData->id,
                        'act_costing_ws' => $currentData->kpno,
                        'buyer' => $currentData->buyer,
                        'style' => $currentData->styleno,
                        'cons_ws' => $currentData->cons_ws,
                        'unit_cons_ws' => $currentData->unit_cons_ws,
                        'color' => $currentData->color,
                        'panel_id' => $currentData->panel_id,
                        'panel' => $currentData->panel,
                        'panjang_marker' => $oldMarker->panjang_marker,
                        'unit_panjang_marker' => $oldMarker->unit_panjang_marker,
                        'comma_marker' => $oldMarker->comma_marker,
                        'unit_comma_marker' => $oldMarker->unit_comma_marker,
                        'lebar_marker' => $oldMarker->lebar_marker,
                        'unit_lebar_marker' => $oldMarker->unit_lebar_marker,
                        'lebar_ws' => $oldMarker->lebar_ws,
                        'unit_lebar_ws' => $oldMarker->unit_lebar_ws,
                        'gelar_qty' => $oldMarker->gelar_qty,
                        'gelar_qty_balance' => $oldMarker->gelar_qty_balance,
                        'po_marker' => $oldMarker->po_marker,
                        'urutan_marker' => $oldMarker->urutan_marker,
                        'cons_marker' => $oldMarker->cons_marker,
                        'unit_cons_marker' => $oldMarker->unit_cons_marker,
                        'gramasi' => $oldMarker->gramasi,
                        'tipe_marker' => $oldMarker->tipe_marker,
                        'notes' => $oldMarker->notes,
                        'cons_piping' => $oldMarker->cons_piping,
                        'unit_cons_piping' => $oldMarker->unit_cons_piping,
                        'cancel' => 'N',
                        'created_by' => Auth::user()->id,
                        'created_by_username' => Auth::user()->username
                    ]);

                    Log::channel("Modify Form Marker")->info($currentForm->no_form." / ".$validatedRequest["modify_marker_form_id"]." Create New Marker : ".($markerStore->id));

                    // Generate Marker Detail Array
                    $timestamp = Carbon::now();
                    $markerId = $markerStore->id;
                    $markerDetailData = [];
                    if ($oldMarker && $oldMarker->markerDetails) {

                        // Loop through old marker detail
                        foreach ($oldMarker->markerDetails as $markerDetail) {

                            // When Marker Detail's Order is available
                            if ($markerDetail->masterSbWs) {

                                // Search for Similar So Det
                                $currentSoDet = $data->where("size", ($markerDetail->masterSbWs->size))->where("dest", $markerDetail->masterSbWs->dest)->first();
                                if (!$currentSoDet) {
                                    $currentSoDet = $data->where("size", ($markerDetail->masterSbWs->size))->first();
                                }
                                if (!$currentSoDet) {
                                    $currentSoDet = $data->filter(function($item) use ($markerDetail) {
                                        return Str::startsWith($item->size, $markerDetail->masterSbWs->size);
                                    })->first();
                                }
                                if (!$currentSoDet) {
                                    $currentSoDet = $data->filter(function($item) use ($markerDetail) {
                                        return Str::endsWith($item->size, $markerDetail->masterSbWs->size);
                                    })->first();
                                }

                                // When So Det Found
                                if ($currentSoDet) {

                                    // Check marker detail array availability
                                    $filtered = array_filter($markerDetailData, function($value) use ($currentSoDet, $markerDetail) {
                                        return $value["so_det_id"] == $currentSoDet->so_det_id && $value["ratio"] > $markerDetail->ratio;
                                    });

                                    // If not found, push to marker detail array
                                    if (count($filtered) < 1) {

                                        // Push to Marker Detail Array
                                        array_push($markerDetailData, [
                                            "marker_id" => $markerId,
                                            "so_det_id" => $currentSoDet->so_det_id,
                                            "size" => $currentSoDet->size.($currentSoDet->dest && $currentSoDet->dest != "-" ? " - ".$currentSoDet->dest : ""),
                                            "ratio" => $markerDetail->ratio,
                                            "cut_qty" => ($markerDetail->cut_qty > 0 ? $markerDetail->cut_qty : $markerDetail->ratio * $markerStore->gelar_qty),
                                            "cancel" => 'N',
                                            "created_at" => $timestamp,
                                            "updated_at" => $timestamp,
                                        ]);
                                    }
                                }
                            }
                        }
                    }

                    // Upsert to marker detail
                    $markerDetailStore = null;
                    if (count($markerDetailData) > 0) {
                        $markerDetailStore = MarkerDetail::upsert(
                                $markerDetailData, // array of rows
                                ['marker_id', 'so_det_id'], // unique constraint columns
                                ['ratio', 'cut_qty', 'cancel', 'updated_at'] // columns to update if a match is found
                            );

                        Log::channel("Modify Form Marker")->info($currentForm->no_form." / ".$validatedRequest["modify_marker_form_id"]." Modify Marker Detail : ".json_encode($markerDetailData));
                    } else {
                        DB::rollBack();

                        return array(
                            "status" => 400,
                            "message" => "Tidak ditemukan size.",
                            "additional" => [],
                        );
                    }

                    // When marker and marker detail successfully stored
                    if ($markerStore && $markerDetailStore) {

                        // Update Form Cut with new marker
                        $updateFormCut = FormCutInput::where("id", $validatedRequest["modify_marker_form_id"])->update([
                            "marker_id" => $markerId,
                            "id_marker" => $markerCode
                        ]);

                        Log::channel("Modify Form Marker")->info($currentForm->no_form." / ".$validatedRequest["modify_marker_form_id"]." Update Form Marker : ".($markerId)." ".($markerCode));

                        $reverseSnapshot["new_marker_id"] = $markerId;
                        $reverseSnapshot["new_id_marker"] = $markerCode;

                        // Check Part Form
                        $partForm = PartForm::where("form_id", $validatedRequest["modify_marker_form_id"])->first();

                        // If Part Form exist, update the part form with new part
                        if ($partForm) {

                            // Check Part
                            $part = Part::where("act_costing_id", $currentData->id)->where("panel", $currentData->panel)->first();

                            // When Part is not exist then create it
                            if (!$part) {

                                // Part Code
                                $partCount = Part::selectRaw("MAX(kode) latest_kode")->first();
                                $latestPartNumber = intval(substr($partCount->latest_kode, -5)) + 1;
                                $partNumber = 'PRT' . str_pad($latestPartNumber, 5, '0', STR_PAD_LEFT);

                                // Create Part
                                $part = Part::create([
                                    "kode" => $partNumber,
                                    "act_costing_id" => $currentData->id,
                                    "act_costing_ws" => $currentData->kpno,
                                    "buyer" => $currentData->buyer,
                                    "style" => $currentData->styleno,
                                    "color" => $data->unique('colors')->pluck('colors')->implode(', '),
                                    "panel_id" => $currentData->panel_id,
                                    "panel" => $currentData->panel,
                                ]);

                                Log::channel("Modify Form Marker")->info($currentForm->no_form." / ".$validatedRequest["modify_marker_form_id"]." Create New Part : ".($part->id));

                                $reverseSnapshot["created_part_id"] = $part->id;

                                // Check Old Part
                                $oldPart = Part::where("act_costing_id", $oldMarker->act_costing_id)->
                                    where("panel", $oldMarker->panel)->
                                    first();
                                if ($oldPart) {
                                    // Panel Status
                                    $part->panel_status = $oldPart->panel_status;
                                    $part->save();

                                    // Check Old Part Detail (main/regular first, complement last because it needs from_part_detail)
                                    $oldPartDetails = PartDetail::where("part_id", $oldPart->id)
                                        ->orderByRaw("FIELD(part_status, 'main', 'regular', 'complement')")
                                        ->orderBy("id")
                                        ->get();

                                    // Old part detail id => new part detail id
                                    $partDetailMap = [];

                                    // Loop through old part detail to create new part detail
                                    foreach ($oldPartDetails as $oldPartDetail) {

                                        // Complement: point to the copied source when the source is in the same old part,
                                        // otherwise keep the original source (from another part)
                                        $fromPartDetail = null;
                                        if ($oldPartDetail->from_part_detail) {
                                            $fromPartDetail = $partDetailMap[$oldPartDetail->from_part_detail] ?? $oldPartDetail->from_part_detail;
                                        }

                                        // New Part Detail
                                        $currentPartDetail = PartDetail::create([
                                            "part_id" => $part->id,
                                            "master_part_id" => $oldPartDetail->master_part_id,
                                            "master_secondary_id" => $oldPartDetail->master_secondary_id,
                                            "cons" => $oldPartDetail->cons,
                                            "unit" => $oldPartDetail->unit,
                                            "from_part_detail" => $fromPartDetail,
                                            "tujuan" => $oldPartDetail->tujuan,
                                            "part_status" => $oldPartDetail->part_status,
                                            "part_status_notes" => $oldPartDetail->part_status_notes,
                                            "stocker_count" => $oldPartDetail->stocker_count,
                                            "batch" => "MODIFY MARKER FORM",
                                            "status" => $oldPartDetail->status,
                                            "ignore_part" => $oldPartDetail->ignore_part,
                                            "notes" => $oldPartDetail->notes,
                                            "created_by" => Auth::user()->id,
                                            "created_by_username" => Auth::user()->username,
                                        ]);
                                        $partDetailMap[$oldPartDetail->id] = $currentPartDetail->id;

                                        Log::channel("Modify Form Marker")->info($currentForm->no_form." / ".$validatedRequest["modify_marker_form_id"]." Create Part's Part Detail : ".($currentPartDetail));

                                        // New Part Detail Secondaries
                                        foreach ($oldPartDetail->secondaries()->orderBy("urutan")->get() as $partDetailSecondary) {
                                            $currentPartDetailSecondary = PartDetailSecondary::create([
                                                "part_detail_id" => $currentPartDetail->id,
                                                "master_secondary_id" => $partDetailSecondary->master_secondary_id,
                                                "urutan" => $partDetailSecondary->urutan,
                                                "batch" => "MODIFY MARKER FORM",
                                                "created_by" => Auth::user()->id,
                                                "created_by_username" => Auth::user()->username,
                                            ]);

                                            Log::channel("Modify Form Marker")->info($currentForm->no_form." / ".$validatedRequest["modify_marker_form_id"]." Create Part Detail's Secondaries : ".($currentPartDetailSecondary));
                                        }

                                        // Complement Part Detail that uses this old part detail as its source
                                        // (complements inside the old part itself are already copied & remapped above)
                                        $comPartDetails = PartDetail::where("from_part_detail", $oldPartDetail->id)
                                            ->where("part_id", "!=", $oldPart->id)
                                            ->get();

                                        foreach ($comPartDetails as $comPartDetail) {

                                            // Skip when the complement already exists for the new part detail
                                            $existingComPartDetail = PartDetail::where("from_part_detail", $currentPartDetail->id)
                                                ->where("part_id", $comPartDetail->part_id)
                                                ->where("master_part_id", $comPartDetail->master_part_id)
                                                ->exists();
                                            if ($existingComPartDetail) {
                                                continue;
                                            }

                                            // New Complement Part Detail on the same part as the old complement, sourced from the new part detail
                                            $newComPartDetail = PartDetail::create([
                                                "part_id" => $comPartDetail->part_id,
                                                "master_part_id" => $comPartDetail->master_part_id,
                                                "master_secondary_id" => $comPartDetail->master_secondary_id,
                                                "cons" => $comPartDetail->cons,
                                                "unit" => $comPartDetail->unit,
                                                "from_part_detail" => $currentPartDetail->id,
                                                "tujuan" => $comPartDetail->tujuan,
                                                "part_status" => $comPartDetail->part_status,
                                                "part_status_notes" => $comPartDetail->part_status_notes,
                                                "stocker_count" => $comPartDetail->stocker_count,
                                                "batch" => "MODIFY MARKER FORM",
                                                "status" => $comPartDetail->status,
                                                "ignore_part" => $comPartDetail->ignore_part,
                                                "notes" => $comPartDetail->notes,
                                                "created_by" => Auth::user()->id,
                                                "created_by_username" => Auth::user()->username,
                                            ]);

                                            Log::channel("Modify Form Marker")->info($currentForm->no_form." / ".$validatedRequest["modify_marker_form_id"]." Create Complement Part Detail : ".($newComPartDetail));

                                            $reverseSnapshot["created_com_part_detail_ids"][] = $newComPartDetail->id;

                                            // New Complement Part Detail Secondaries
                                            foreach ($comPartDetail->secondaries()->orderBy("urutan")->get() as $comPartDetailSecondary) {
                                                PartDetailSecondary::create([
                                                    "part_detail_id" => $newComPartDetail->id,
                                                    "master_secondary_id" => $comPartDetailSecondary->master_secondary_id,
                                                    "urutan" => $comPartDetailSecondary->urutan,
                                                    "batch" => "MODIFY MARKER FORM",
                                                    "created_by" => Auth::user()->id,
                                                    "created_by_username" => Auth::user()->username,
                                                ]);
                                            }
                                        }
                                    }
                                }
                            }

                            // Get Part Detail
                            $partId = $part->id;
                            $partDetail = PartDetail::where("part_id", $partId)->get();

                            // Part Form Code
                            $partFormCount = PartForm::selectRaw("MAX(kode) latest_kode")->first();
                            $latestPartFormNumber = intval(substr($partFormCount->latest_kode, -5)) + 1;
                            $partFormNumber = 'PFM' . str_pad($latestPartFormNumber, 5, '0', STR_PAD_LEFT);

                            // Snapshot Part Form
                            $reverseSnapshot["old_part_id"] = $partForm->part_id;
                            $reverseSnapshot["new_part_id"] = $partId;
                            $reverseSnapshot["part_forms"] = PartForm::where("form_id", $validatedRequest["modify_marker_form_id"])->pluck("part_id", "id")->toArray();

                            // Part Form Update
                            $partFormCut = PartForm::where("form_id", $validatedRequest["modify_marker_form_id"])->update([
                                "part_id" => $partId,
                            ]);

                            Log::channel("Modify Form Marker")->info($currentForm->no_form." / ".$validatedRequest["modify_marker_form_id"]." Update Part Form Allocation : ".($partFormCut));

                            // Update Stocker
                            if ($oldMarker && $oldMarker->markerDetails) {

                                // Loop through old marker detail to find matching so det id with new marker detail
                                foreach ($oldMarker->markerDetails as $markerDetail) {

                                    // Check marker detail master_sb_ws
                                    if ($markerDetail->masterSbWs) {

                                        // Search for Similar So Det
                                        $currentSoDet = $data->where("size", ($markerDetail->masterSbWs->size))->where("dest", $markerDetail->masterSbWs->dest)->first();
                                        if (!$currentSoDet) {
                                            $currentSoDet = $data->where("size", ($markerDetail->masterSbWs->size))->first();
                                        }
                                        if (!$currentSoDet) {
                                            $currentSoDet = $data->filter(function($item) use ($markerDetail) {
                                                return Str::startsWith($item->size, $markerDetail->masterSbWs->size);
                                            })->first();
                                        }
                                        if (!$currentSoDet) {
                                            $currentSoDet = $data->filter(function($item) use ($markerDetail) {
                                                return Str::endsWith($item->size, $markerDetail->masterSbWs->size);
                                            })->first();
                                        }

                                        // When Similar So Det was Found, update Stocker with matching so det id
                                        if ($currentSoDet) {

                                            // Get Stocker List
                                            $checkStocker = Stocker::where("form_cut_id", $validatedRequest["modify_marker_form_id"])
                                                ->where("so_det_id", $markerDetail->masterSbWs->id_so_det)
                                                ->get();

                                            // Loop through stocker list to update
                                            foreach ($checkStocker as $stocker) {

                                                // Snapshot Stocker (keep the earliest state)
                                                if (!isset($reverseSnapshot["stockers"][$stocker->id])) {
                                                    $reverseSnapshot["stockers"][$stocker->id] = $stocker->only($stockerSnapshotColumns);
                                                }

                                                // Current Master Part
                                                $stockerPartDetail = $stocker->partDetail;
                                                $currentMasterPart = $stockerPartDetail ? $stockerPartDetail->master_part_id : null;
                                                $currentPartStatus = $stockerPartDetail ? $stockerPartDetail->part_status : null;

                                                // Update Stocker when Master Part was found
                                                if ($currentMasterPart) {

                                                    // Get matching Master Part (prefer the same part_status, e.g. main vs complement)
                                                    $currentPartDetail = $partDetail->filter(function ($item) use ($currentMasterPart) {
                                                        return $item->master_part_id == $currentMasterPart;
                                                    })->sortBy(function ($item) use ($currentPartStatus) {
                                                        return $item->part_status == $currentPartStatus ? 0 : 1;
                                                    })->first();

                                                    if ($currentPartDetail) {
                                                        // Update Stocker
                                                        $stocker->part_detail_id = $currentPartDetail->id;
                                                        $stocker->act_costing_ws = $currentSoDet->kpno;
                                                        $stocker->color = $currentSoDet->color;
                                                        $stocker->so_det_id = $currentSoDet->so_det_id;
                                                        $stocker->size = $currentSoDet->size;
                                                        $stocker->notes .= " MODIFY MARKER UPDATE SO DET AND PART DETAIL";
                                                        $stocker->save();

                                                        Log::channel("Modify Form Marker")->info($currentForm->no_form." / ".$validatedRequest["modify_marker_form_id"]." Update Stocker MASTER_PART found : ".($partFormCut));
                                                    } else {
                                                        $stocker->cancel = 'Y';
                                                        $stocker->notes .= " MODIFY MARKER CANCEL NO PART DETAIL FOUND";
                                                        $stocker->save();

                                                        Log::channel("Modify Form Marker")->info($currentForm->no_form." / ".$validatedRequest["modify_marker_form_id"]." Cancel Stocker PART DETAIL not found : ".($partFormCut));
                                                    }

                                                }

                                                // Cancel Stocker when master part was not found
                                                else {
                                                    $stocker->cancel = 'Y';
                                                    $stocker->notes .= " MODIFY MARKER CANCEL NO MASTER PART FOUND";
                                                    $stocker->save();

                                                    Log::channel("Modify Form Marker")->info($currentForm->no_form." / ".$validatedRequest["modify_marker_form_id"]." Cancel Stocker MASTER_PART not found : ".($partFormCut));
                                                }
                                            }
                                        }

                                        // When Similar So Det was not found, cancel all stocker with matching so det id
                                        else {
                                            // Snapshot Stocker
                                            $snapshotStockers = Stocker::where("form_cut_id", $validatedRequest["modify_marker_form_id"])
                                                ->where("so_det_id", $markerDetail->masterSbWs->id_so_det)
                                                ->get();
                                            foreach ($snapshotStockers as $snapshotStocker) {
                                                if (!isset($reverseSnapshot["stockers"][$snapshotStocker->id])) {
                                                    $reverseSnapshot["stockers"][$snapshotStocker->id] = $snapshotStocker->only($stockerSnapshotColumns);
                                                }
                                            }

                                            // Get Stocker List
                                            $checkStocker = Stocker::where("form_cut_id", $validatedRequest["modify_marker_form_id"])
                                                ->where("so_det_id", $markerDetail->masterSbWs->id_so_det)
                                                ->update([
                                                    "notes" => DB::raw("CONCAT(notes, ' MODIFY MARKER CANCEL NO SIMILAR SO DET FOUND')"),
                                                    "cancel" => 'Y',
                                                ]);

                                            Log::channel("Modify Form Marker")->info($currentForm->no_form." / ".$validatedRequest["modify_marker_form_id"]." Cancel Stocker SIMILAR SO DET not found : ".($partFormCut));
                                        }
                                    }
                                }
                            }

                            // Reorder Stocker Range Numbering (after commit)
                            $reorderPartId = $partId;
                        }

                        // Save snapshot to activity log so it can be reversed via restoreActivityLog
                        activity(self::MODIFY_FORM_MARKER_LOG)
                            ->performedOn($currentForm)
                            ->causedBy(Auth::user())
                            ->withProperties($reverseSnapshot)
                            ->log("modify form marker");

                        DB::commit();

                        // Data is already committed, so a reorder failure must not be reported as a failed modify
                        $reorderMessage = "";
                        if ($reorderPartId) {
                            try {
                                $stockerService->reorderStockerNumbering($reorderPartId, $validatedRequest["modify_marker_color"]);
                            } catch (\Throwable $e) {
                                Log::channel("Modify Form Marker")->error($currentForm->no_form." / ".$validatedRequest["modify_marker_form_id"]." Reorder Stocker Numbering Failed : ".$e->getMessage()." at line ".$e->getLine());

                                $reorderMessage = " Namun reorder numbering stocker gagal, silahkan jalankan ulang reorder.";
                            }
                        }

                        return array(
                            "status" => 300,
                            "message" => "Marker Form berhasil diubah.".$reorderMessage,
                            "additional" => [],
                        );
                    } else {
                        DB::rollBack();

                        return array(
                            "status" => 400,
                            "message" => "Marker tidak berhasil diubah.",
                            "additional" => [],
                        );
                    }
            } catch (\Throwable $e) {
                DB::rollBack();

                Log::channel("Modify Form Marker")->error($currentForm->no_form." / ".$validatedRequest["modify_marker_form_id"]." Failed : ".$e->getMessage()." at line ".$e->getLine());

                return array(
                    "status" => 400,
                    "message" => "Marker tidak berhasil diubah : ".$e->getMessage(),
                    "additional" => [],
                );
            }
        }

        return array(
            "status" => 400,
            "message" => "Terjadi Kesalahan.",
            "additional" => [],
        );
    }

    public function updateFormSwap(Request $request, StockerService $stockerService) {
        ini_set("max_execution_time", 36000);
        ini_set("memory_limit", "2048M");

        $validatedRequest = $request->validate([
            "modify_swap_form_id" => "required",
            "modify_swap_from" => "required",
            "modify_swap_to" => "required",
        ]);

        if ($validatedRequest) {
            $form = FormCutInput::where("id", $validatedRequest['modify_swap_form_id'])->first();

            $oldMarker = Marker::where("id", $form->marker->id)->first();

            $markerCount = Marker::selectRaw("MAX(kode) latest_kode")->whereRaw("kode LIKE 'MRK/" . date('ym') . "/%'")->first();
            $markerNumber = intval(substr($markerCount->latest_kode, -5)) + 1;
            $markerCode = 'MRK/' . date('ym') . '/' . sprintf('%05s', $markerNumber);

            $markerStore = Marker::create([
                'tgl_cutting' => $oldMarker->tgl_cutting,
                'kode' => $markerCode,
                'act_costing_id' => $oldMarker->act_costing_id,
                'act_costing_ws' => $oldMarker->act_costing_ws,
                'buyer' => $oldMarker->buyer,
                'style' => $oldMarker->style,
                'cons_ws' => $oldMarker->cons_ws,
                'color' => $oldMarker->color,
                'panel' => $oldMarker->panel,
                'panjang_marker' => $oldMarker->panjang_marker,
                'unit_panjang_marker' => $oldMarker->unit_panjang_marker,
                'comma_marker' => $oldMarker->comma_marker,
                'unit_comma_marker' => $oldMarker->unit_comma_marker,
                'lebar_marker' => $oldMarker->lebar_marker,
                'unit_lebar_marker' => $oldMarker->unit_lebar_marker,
                'gelar_qty' => $oldMarker->gelar_qty,
                'gelar_qty_balance' => $oldMarker->gelar_qty_balance,
                'po_marker' => $oldMarker->po_marker,
                'urutan_marker' => $oldMarker->urutan_marker,
                'cons_marker' => $oldMarker->cons_marker,
                'gramasi' => $oldMarker->gramasi,
                'tipe_marker' => $oldMarker->tipe_marker,
                'notes' => $oldMarker->notes,
                'cons_piping' => $oldMarker->cons_piping,
                'cancel' => 'N',
            ]);

            $timestamp = Carbon::now();
            $markerId = $markerStore->id;
            $markerDetailData = [];

            if ($oldMarker && $oldMarker->markerDetails()) {
                $fromSize = $oldMarker->markerDetails()->firstWhere("so_det_id", $validatedRequest["modify_swap_from"]);
                $toSize = $oldMarker->markerDetails()->firstWhere("so_det_id", $validatedRequest["modify_swap_to"]);

                foreach ($oldMarker->markerDetails()->get() as $markerDetail) {
                    if ($fromSize && $markerDetail->so_det_id == $fromSize->so_det_id) {
                        array_push($markerDetailData, [
                            "marker_id" => $markerId,
                            "so_det_id" => $fromSize->so_det_id,
                            "size" => $fromSize->size,
                            "ratio" => $toSize->ratio,
                            "cut_qty" => ($toSize->cut_qty > 0 ? $toSize->cut_qty : $toSize->ratio * $markerStore->gelar_qty),
                            "cancel" => 'N',
                            "created_at" => $timestamp,
                            "updated_at" => $timestamp,
                        ]);
                    } else if ($toSize && $markerDetail->so_det_id == $toSize->so_det_id) {
                        array_push($markerDetailData, [
                            "marker_id" => $markerId,
                            "so_det_id" => $toSize->so_det_id,
                            "size" => $toSize->size,
                            "ratio" => $fromSize->ratio,
                            "cut_qty" => ($fromSize->cut_qty > 0 ? $fromSize->cut_qty : $fromSize->ratio * $markerStore->gelar_qty),
                            "cancel" => 'N',
                            "created_at" => $timestamp,
                            "updated_at" => $timestamp,
                        ]);
                    } else {
                        array_push($markerDetailData, [
                            "marker_id" => $markerId,
                            "so_det_id" => $markerDetail->so_det_id,
                            "size" => $markerDetail->size,
                            "ratio" => $markerDetail->ratio,
                            "cut_qty" => ($markerDetail->cut_qty > 0 ? $markerDetail->cut_qty : $markerDetail->ratio * $markerStore->gelar_qty),
                            "cancel" => 'N',
                            "created_at" => $timestamp,
                            "updated_at" => $timestamp,
                        ]);
                    }
                }

                $markerDetailStore = null;
                if (count($markerDetailData) > 0) {
                    $markerDetailStore = MarkerDetail::upsert(
                            $markerDetailData, // array of rows
                            ['marker_id', 'so_det_id'], // unique constraint columns
                            ['ratio', 'cut_qty', 'cancel', 'updated_at'] // columns to update if a match is found
                        );
                }

                if ($markerStore && $markerDetailStore && ($fromSize && $toSize)) {
                    $updateFormCut = FormCutInput::where("id", $form->id)->update([
                        "marker_id" => $markerId,
                        "id_marker" => $markerCode
                    ]);

                    // Stocker
                    if ($fromSize && $toSize) {
                        $tempId = -1 * time(); // use a unique negative temp value

                        // Step 1: Temporarily move one of the rows to a temp so_det_id
                        Stocker::where("form_cut_id", $form->id)
                            ->where("so_det_id", $fromSize->so_det_id)
                            ->update([
                                "so_det_id" => $tempId,
                                "size" => $toSize->size,
                                "notes" => "SWAP SIZE"
                            ]);

                        // Step 2: Move second row to first's original so_det_id
                        Stocker::where("form_cut_id", $form->id)
                            ->where("so_det_id", $toSize->so_det_id)
                            ->update([
                                "so_det_id" => $fromSize->so_det_id,
                                "size" => $fromSize->size,
                                "notes" => "SWAP SIZE"
                            ]);

                        // Step 3: Move temp row to second's original so_det_id
                        Stocker::where("form_cut_id", $form->id)
                            ->where("so_det_id", $tempId)
                            ->update([
                                "so_det_id" => $toSize->so_det_id
                            ]);
                    }
                    $partForm = PartForm::where("form_id", $form->id)->first();
                    $partId = $partForm->part->id;

                    $stockerService->reorderStockerNumbering($partId);

                    return array(
                        "status" => 300,
                        "message" => "Proses Selesai.",
                        "additional" => [],
                    );
                }
            }
        }

        return array(
            "status" => 400,
            "message" => "Terjadi Kesalahan.",
            "additional" => [],
        );
    }

    public function updateFormGroup(Request $request) {
        ini_set('max_execution_time', 3600);

        // Check Closing
        if($request->form_type == 'reject'){
            $dataCheckClosing = DB::table("form_cut_reject")
            ->selectRaw("tanggal")
            ->where("id", $request->form_cut_id)
            ->first();
        }elseif($request->form_type == 'piece'){
            $dataCheckClosing = DB::table("form_cut_piece")
            ->selectRaw("DATE_FORMAT(waktu_selesai, '%Y-%m-%d') as tanggal")
            ->where("id", $request->form_cut_id)
            ->first();
        }else{
            $dataCheckClosing = DB::table("form_cut_input")
            ->selectRaw("DATE_FORMAT(waktu_selesai, '%Y-%m-%d') as tanggal")
            ->where("id", $request->form_cut_id)
            ->first();
        }

        if (checkClosingDate($dataCheckClosing->tanggal)) {
            return array(
                "status" => 400,
                "message" => "Data tidak dapat disimpan karena periode sudah ditutup.",
                "additional" => "Closing"
            );
        }

        $validatedRequest = $request->validate([
            "form_cut_id" => "required",
            "no_form" => "required",
            "form_group" => "required",
            "form_group_new" => "required",
        ]);

        $formTable = 'form_cut_input_detail';
        $formType = 'form_cut_id';
        switch ($request->form_type) {
            case 'reject' :
                $formTable = 'form_cut_reject';
                $formType = 'form_reject_id';
                break;
            case 'piece' :
                $formTable = 'form_cut_piece_detail';
                $formType = 'form_piece_id';
                break;
            default :
                $formTable = 'form_cut_input_detail';
                $formType = 'form_cut_id';
                break;
        }

        if ($validatedRequest['form_group']) {
            if ($validatedRequest['form_group_new']) {
                // Update Form Group
                $updateFormGroup = DB::table($formTable)->where(($formTable == "form_cut_reject" ? "id" : ($formTable == "form_cut_piece_detail" ? "form_id" : ($formTable == "form_cut_input_detail" ? "form_cut_id" : ""))), $validatedRequest["form_cut_id"])->where("group_stocker", $validatedRequest["form_group"])->update([
                    ($formTable == "form_cut_reject" ? "group" : "group_roll") => $validatedRequest["form_group_new"]
                ]);

                // Update Stocker Group
                $updateStockerGroup = DB::table("stocker_input")->where($formType, $validatedRequest["form_cut_id"])->where("group_stocker", $validatedRequest["form_group"])->update([
                    "shade" => $validatedRequest["form_group_new"]
                ]);

                if ($updateFormGroup && $updateStockerGroup) {
                    return array(
                        'status' => 200,
                        'message' => 'Form Group <br> "'.$validatedRequest['no_form'].'" <br> "'.$validatedRequest['form_group'].'" <br> berhasil diubah ke <br> <b>"'.$validatedRequest['form_group_new'].'"</b>',
                        'redirect' => '',
                        'table' => '',
                        'additional' => [],
                    );
                }
            }
        }

        return array(
            'status' => 400,
            'message' => 'Terjadi Kesalahan.',
            'redirect' => '',
            'table' => '',
            'additional' => [],
        );
    }

    public function generateFormCutOutput(Request $request, CuttingService $cuttingService) {
        ini_set('max_execution_time', 3600);

        $validatedRequest = $request->validate([
            "form_cut_id" => "required",
        ]);

        // Check Form
        $formCut = FormCutInput::where("id", $validatedRequest["form_cut_id"])->first();
        if (!$formCut) {
            return array(
                "status" => 400,
                "message" => "Form Cut tidak ditemukan.",
                "additional" => [],
            );
        }

        // Check Closing
        if (checkClosingDate($formCut->waktu_selesai)) {
            return array(
                "status" => 400,
                "message" => "Data tidak dapat disimpan karena periode sudah ditutup.",
                "additional" => "Closing",
            );
        }

        // Check Form Cut Input Detail Output
        $formCutOutputs = FormCutInputDetailOutput::where("form_cut_input_id", $formCut->id)->get();
        foreach ($formCutOutputs as $formCutOutput) {
            if ($formCutOutput->qty_output_original != $formCutOutput->qty_output_aktual) {
                return array(
                    "status" => 400,
                    "message" => "Form sudah ada transfer switching."
                );
            }
        }

        return $cuttingService->callGenerateFormCutOutputDetail($formCut->id, $request->force ? true : false);
    }

    public function generateFormCutOutputAll(Request $request, CuttingService $cuttingService) {
        ini_set('max_execution_time', 3600);

        // Rentang tanggal (opsional) : kosong = semua form
        $validatedRequest = $request->validate([
            "date_from" => "nullable|date_format:Y-m-d",
            "date_to" => "nullable|date_format:Y-m-d|after_or_equal:date_from",
        ]);

        $dateFrom = $validatedRequest["date_from"] ?? null;
        $dateTo = $validatedRequest["date_to"] ?? null;

        return $cuttingService->generateFormCutInputDetailOutputAll($request->force ? true : false, $dateFrom, $dateTo);
    }

    public function deleteRedundantRoll(Request $request, CuttingService $cuttingService) {
        if ($request->id_roll) {
            return $cuttingService->deleteRedundantRoll($request->id_roll);
        }

        return array([
            "status" => 400,
            "message" => "Gagal"
        ]);
    }

    public function previewImportCuttingManual(Request $request)
    {
        $this->validate($request, [
            'file' => 'required|mimes:xlsx,xls,csv'
        ]);

        $rows = Excel::toArray([], $request->file('file'));

        $data = [];

        foreach ($rows[0] as $i => $row) {

            // skip header
            if ($i == 0) {
                continue;
            }

            $data[] = [
                'tanggal' => $row[0] ?? '',
                'ws'       => $row[1] ?? '',
                'color'    => $row[2] ?? '',
                'size'     => $row[3] ?? '',
                'panel'    => $row[4] ?? '',
                'qty'      => $row[5] ?? '',
            ];
        }

        return response()->json([
            'status' => 200,
            'data' => $data
        ]);
    }

    private function validateRekapCustom(Request $request)
    {
        $request->validate([
            'date_from' => 'required|date',
            'date_to' => 'required|date|after_or_equal:date_from|before:today',
        ], [
            'date_from.required' => 'Tanggal awal harus diisi.',
            'date_to.required' => 'Tanggal akhir harus diisi.',
            'date_to.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
            'date_to.before' => 'Tanggal akhir harus sebelum hari ini.',
        ]);
    }

    public function rekapFabricCustom(Request $request, CuttingFabricRekapService $cuttingFabricRekapService)
    {
        $this->validateRekapCustom($request);

        set_time_limit(0);

        return $cuttingFabricRekapService->runRekapCustom($request->date_from, $request->date_to);
    }

    public function importCuttingManual(Request $request)
    {
        // validasi
        $this->validate($request, [
            'file' => 'required|mimes:csv,xls,xlsx'
        ]);

        $file = $request->file('file');

        $nama_file = rand().$file->getClientOriginalName();

        $file->move('file_upload',$nama_file);

        try {
            $import = Excel::import(new importCuttingManual, public_path('/file_upload/'.$nama_file));
        } catch (\Exception $e) {
            return array(
                "status" => 400,
                "message" => $e->getMessage(),
                "additional" => [],
            );
        }

        if ($import) {
            return array(
                "status" => 200,
                "message" => 'Data Berhasil Di Upload',
                "additional" => [],
            );
        }

        return array(
            "status" => 400,
            "message" => 'Terjadi Kesalahan',
            "additional" => [],
        );
    }

    public function importSaldoAwalCutting(Request $request)
    {
        // validasi
        $this->validate($request, [
            'file' => 'required|mimes:csv,xls,xlsx'
        ]);

        $file = $request->file('file');

        $nama_file = rand().$file->getClientOriginalName();

        $file->move('file_upload',$nama_file);

        $import = Excel::import(new importSaldoAwalCutting, public_path('/file_upload/'.$nama_file));

        if ($import) {
            return array(
                "status" => 200,
                "message" => 'Data Berhasil Di Upload',
                "additional" => [],
            );
        }

        return array(
            "status" => 400,
            "message" => 'Terjadi Kesalahan',
            "additional" => [],
        );
    }

    public function getSaldoAwalCuttingTmp(Request $request)
    {
        $saldo = MutasiCuttingPcsSaldoTmp::selectRaw("
                mut_cut_pcs_tmp_pre.tgl_trans,
                mut_cut_pcs_tmp_pre.id_so_det,
                mastersupplier.Supplier as buyer,
                act_costing.kpno ws,
                act_costing.styleno style,
                so_det.color,
                so_det.size,
                masterpanel.nama_panel as panel,
                mut_cut_pcs_tmp_pre.saldo
            ")->
            leftJoin("signalbit_erp.so_det", "so_det.id", "=", "mut_cut_pcs_tmp_pre.id_so_det")->
            leftJoin("signalbit_erp.so", "so.id", "=", "so_det.id_so")->
            leftJoin("signalbit_erp.act_costing", "act_costing.id", "=", "so.id_cost")->
            leftJoin("signalbit_erp.mastersupplier", "mastersupplier.Id_Supplier", "=", "act_costing.id_buyer")->
            leftJoin("signalbit_erp.masterpanel", "masterpanel.nama_panel", "=", "mut_cut_pcs_tmp_pre.panel")->
            where("mut_cut_pcs_tmp_pre.created_by", Auth::user()->id)->
            get();

        return DataTables::of($saldo)->toJson();
    }

    public function saveSaldoAwalCutting(Request $request)
    {
        $saldoTmps = MutasiCuttingPcsSaldoTmp::where("created_by", Auth::user()->id)->get();

        $status = null;
        $message = "";
        if ($saldoTmps && $saldoTmps->count() > 0) {

            foreach ($saldoTmps as $saldoTmp) {
                // Take Order Info
                $orderInfo = DB::connection("mysql_sb")->select("
                    SELECT
                        mastersupplier.Supplier as buyer,
                        act_costing.id as id_cost,
                        act_costing.kpno as ws,
                        act_costing.styleno as style,
                        so_det.color,
                        so_det.size,
                        so_det.id
                    FROM
                        so_det
                        LEFT JOIN so ON so.id = so_det.id_so
                        LEFT JOIN act_costing ON act_costing.id = so.id_cost
                        LEFT JOIN mastersupplier ON mastersupplier.Id_Supplier = act_costing.id_buyer
                    WHERE
                        so_det.id = '".$saldoTmp->id_so_det."' and
                        (so_det.cancel != 'Y' OR so_det.cancel IS NULL)
                    LIMIT 1
                ");

                if ($orderInfo && isset($orderInfo[0])) {

                    // Take Panel
                    $panel = DB::connection("mysql_sb")->table("masterpanel")->
                        select("id", "nama_panel")->
                        where("nama_panel", $saldoTmp->panel)->
                        first();

                    if ($panel) {

                        // Create Cutting Pcs Saldo
                        $createMutasiCuttingPcsSaldo = MutasiCuttingPcsSaldo::create([
                            "tgl_trans" => $saldoTmp->tgl_trans,
                            "id_so_det" => $orderInfo[0]->id,
                            "panel" => $panel->nama_panel,
                            "saldo" => $saldoTmp->saldo,
                        ]);

                        if ($createMutasiCuttingPcsSaldo) {
                            // Delete Created Saldo Temporary
                            $saldoTmp->delete();

                            $message .= "Saldo ".$orderInfo[0]->ws." / ".$orderInfo[0]->color." / ".$orderInfo[0]->size." / ".$orderInfo[0]->id." untuk panel ".$panel->nama_panel." dengan QTY : ".$saldoTmp->saldo." berhasil disimpan <br>";
                        }
                    } else {
                        $message .= "Saldo ".$orderInfo[0]->ws." / ".$orderInfo[0]->color." / ".$orderInfo[0]->size." / ".$orderInfo[0]->id." Panel tidak ditemukan <br>";
                    }
                } else {
                    $message .= "Saldo ".$saldoTmp->id_so_det." Gagal disimpan <br>";
                }
            }
        } else {
            $message .= "Saldo Cutting Temporary tidak ditemukan";
        }

        return array(
            "status" => 200,
            "message" => $message,
        );
    }

    public function emptySaldoAwalCutting(Request $request)
    {
        $type = $request->type ? $request->type : 'tmp';

        switch ($type) {
            case "tmp" :
                // Backup
                DB::table('mut_cut_pcs_tmp_pre_bk')->insertUsing([], DB::table('mut_cut_pcs_tmp_pre')->where("created_by", Auth::user()->id));

                // Delete Saldo Tmp
                $deleteSaldoTmp = MutasiCuttingPcsSaldoTmp::where("created_by", Auth::user()->id)->delete();

                return array(
                    "status" => $deleteSaldoTmp > 0 ? 200 : 400,
                    "message" => $deleteSaldoTmp > 0 ? $deleteSaldoTmp." mutasi temporary cutting berhasil dihapus." : "Mutasi temporary cutting tidak ditemukan",
                );

                break;

            case "actual" :
                // Backup
                DB::table('mut_cut_pcs_tmp_bk')->insertUsing([], DB::table('mut_cut_pcs_tmp'));

                // Delete Saldo Tmp
                $deleteSaldo = MutasiCuttingPcsSaldo::query()->delete();

                return array(
                    "status" => $deleteSaldo > 0 ? 200 : 400,
                    "message" => $deleteSaldo > 0 ? $deleteSaldo." mutasi cutting berhasil dihapus." : "Mutasi cutting tidak ditemukan",
                );

                break;
        }

        return array(
            "status" => 400,
            "message" => "Gagal menghapus mutasi",
        );
    }

    public function importSaldoAwalCuttingDetail(Request $request)
    {
        // validasi
        $this->validate($request, [
            'file' => 'required|mimes:csv,xls,xlsx'
        ]);

        $file = $request->file('file');

        $nama_file = rand().$file->getClientOriginalName();

        $file->move('file_upload',$nama_file);

        $import = Excel::import(new importSaldoAwalCuttingDetail, public_path('/file_upload/'.$nama_file));

        if ($import) {
            return array(
                "status" => 200,
                "message" => 'Data Berhasil Di Upload',
                "additional" => [],
            );
        }

        return array(
            "status" => 400,
            "message" => 'Terjadi Kesalahan',
            "additional" => [],
        );
    }

    public function getSaldoAwalCuttingDetailTmp(Request $request)
    {
        $saldo = MutasiCuttingPcsSaldoDetailTmp::selectRaw("
                mut_cut_pcs_tmp_detail_pre.tgl_trans,
                mut_cut_pcs_tmp_detail_pre.id_so_det,
                mastersupplier.Supplier as buyer,
                act_costing.kpno ws,
                act_costing.styleno style,
                so_det.color,
                so_det.size,
                masterpanel.nama_panel as panel,
                master_part.nama_part as part,
                mut_cut_pcs_tmp_detail_pre.saldo
            ")->
            leftJoin("signalbit_erp.so_det", "so_det.id", "=", "mut_cut_pcs_tmp_detail_pre.id_so_det")->
            leftJoin("signalbit_erp.so", "so.id", "=", "so_det.id_so")->
            leftJoin("signalbit_erp.act_costing", "act_costing.id", "=", "so.id_cost")->
            leftJoin("signalbit_erp.mastersupplier", "mastersupplier.Id_Supplier", "=", "act_costing.id_buyer")->
            leftJoin("signalbit_erp.masterpanel", "masterpanel.nama_panel", "=", "mut_cut_pcs_tmp_detail_pre.panel")->
            leftJoin("part_detail", "part_detail.id", "=", "mut_cut_pcs_tmp_detail_pre.part_detail_id")->
            leftJoin("master_part", "master_part.id", "=", "part_detail.master_part_id")->
            where("mut_cut_pcs_tmp_detail_pre.created_by", Auth::user()->id)->
            get();

        return DataTables::of($saldo)->toJson();
    }

    public function saveSaldoAwalCuttingDetail(Request $request)
    {
        $saldoTmps = MutasiCuttingPcsSaldoDetailTmp::where("created_by", Auth::user()->id)->get();

        $status = null;
        $message = "";
        if ($saldoTmps && $saldoTmps->count() > 0) {

            foreach ($saldoTmps as $saldoTmp) {
                // Take Order Info
                $orderInfo = DB::connection("mysql_sb")->select("
                    SELECT
                        mastersupplier.Supplier as buyer,
                        act_costing.id as id_cost,
                        act_costing.kpno as ws,
                        act_costing.styleno as style,
                        so_det.color,
                        so_det.size,
                        so_det.id
                    FROM
                        so_det
                        LEFT JOIN so ON so.id = so_det.id_so
                        LEFT JOIN act_costing ON act_costing.id = so.id_cost
                        LEFT JOIN mastersupplier ON mastersupplier.Id_Supplier = act_costing.id_buyer
                    WHERE
                        so_det.id = '".$saldoTmp->id_so_det."'
                    LIMIT 1
                ");

                if ($orderInfo && isset($orderInfo[0])) {

                    // Take Panel
                    $panel = DB::connection("mysql_sb")->table("masterpanel")->
                        select("id", "nama_panel")->
                        where("nama_panel", $saldoTmp->panel)->
                        first();

                    if ($panel) {

                        // Create Cutting Pcs Saldo
                        $createMutasiCuttingPcsSaldo = MutasiCuttingPcsSaldoDetail::create([
                            "tgl_trans" => $saldoTmp->tgl_trans,
                            "id_so_det" => $orderInfo[0]->id,
                            "panel" => $panel->nama_panel,
                            "part_detail_id" => $saldoTmp->part_detail_id,
                            "saldo" => $saldoTmp->saldo,
                        ]);

                        if ($createMutasiCuttingPcsSaldo) {
                            // Delete Created Saldo Temporary
                            $saldoTmp->delete();

                            $message .= "Saldo ".$orderInfo[0]->ws." / ".$orderInfo[0]->color." / ".$orderInfo[0]->size." / ".$orderInfo[0]->id." untuk panel ".$panel->nama_panel." dengan QTY : ".$saldoTmp->saldo." berhasil disimpan <br>";
                        }
                    } else {
                        $message .= "Saldo ".$orderInfo[0]->ws." / ".$orderInfo[0]->color." / ".$orderInfo[0]->size." / ".$orderInfo[0]->id." Panel tidak ditemukan <br>";
                    }
                } else {
                    $message .= "Saldo ".$saldoTmp->id_so_det." Gagal disimpan <br>";
                }
            }
        } else {
            $message .= "Saldo Cutting Temporary tidak ditemukan";
        }

        return array(
            "status" => 200,
            "message" => $message,
        );
    }

    public function emptySaldoAwalCuttingDetail(Request $request)
    {
        $type = $request->type ? $request->type : 'tmp';

        switch ($type) {
            case "tmp" :
                // Backup
                DB::table('mut_cut_pcs_tmp_pre_bk')->insertUsing([], DB::table('mut_cut_pcs_tmp_pre')->where("created_by", Auth::user()->id));

                // Delete Saldo Tmp
                $deleteSaldoTmp = MutasiCuttingPcsSaldoDetailTmp::where("created_by", Auth::user()->id)->delete();

                return array(
                    "status" => $deleteSaldoTmp > 0 ? 200 : 400,
                    "message" => $deleteSaldoTmp > 0 ? $deleteSaldoTmp." mutasi temporary cutting berhasil dihapus." : "Mutasi temporary cutting tidak ditemukan",
                );

                break;

            case "actual" :
                // Backup
                DB::table('mut_cut_pcs_tmp_bk')->insertUsing([], DB::table('mut_cut_pcs_tmp'));

                // Delete Saldo Tmp
                $deleteSaldo = MutasiCuttingPcsSaldoDetail::query()->delete();

                return array(
                    "status" => $deleteSaldo > 0 ? 200 : 400,
                    "message" => $deleteSaldo > 0 ? $deleteSaldo." mutasi cutting berhasil dihapus." : "Mutasi cutting tidak ditemukan",
                );

                break;
        }

        return array(
            "status" => 400,
            "message" => "Gagal menghapus mutasi",
        );
    }

    // Check FormCutPieceDetail with no FormCutPieceDetailSize
    public function checkEmptyPieceDetail()
    {
        return view('cutting.tools.check-empty-piece-detail', [
            'page' => 'dashboard-cutting',
        ]);
    }

    public function checkEmptyPieceDetailList(Request $request)
    {
        $data = FormCutPieceDetail::selectRaw("
                form_cut_piece_detail.id,
                form_cut_piece_detail.form_id,
                form_cut_piece.no_form,
                form_cut_piece_detail.id_roll,
                form_cut_piece_detail.lot,
                form_cut_piece_detail.group_roll,
                form_cut_piece_detail.group_stocker,
                form_cut_piece_detail.qty,
                form_cut_piece_detail.qty_pemakaian,
                form_cut_piece_detail.qty_sisa,
                form_cut_piece_detail.status,
                form_cut_piece_detail.created_at
            ")
            ->leftJoin('form_cut_piece', 'form_cut_piece.id', '=', 'form_cut_piece_detail.form_id')
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('form_cut_piece_detail_size')
                    ->whereColumn('form_cut_piece_detail_size.form_detail_id', 'form_cut_piece_detail.id');
            })
            ->where('form_cut_piece_detail.qty_pemakaian', '>', 0)
            ->where('form_cut_piece_detail.status', 'complete')
            ->orderBy('form_cut_piece_detail.created_at', 'desc');

        return DataTables::eloquent($data)->make(true);
    }

    public function deleteEmptyPieceDetail(Request $request, CuttingPieceService $cuttingPieceService)
    {
        try {
            DB::transaction(function () use ($cuttingPieceService) {
                $records = FormCutPieceDetail::selectRaw("
                        form_cut_piece_detail.*,
                        form_cut_piece.no_form
                    ")
                    ->leftJoin('form_cut_piece', 'form_cut_piece.id', '=', 'form_cut_piece_detail.form_id')
                    ->whereNotExists(function ($query) {
                        $query->select(DB::raw(1))
                            ->from('form_cut_piece_detail_size')
                            ->whereColumn('form_cut_piece_detail_size.form_detail_id', 'form_cut_piece_detail.id');
                    })
                    ->where('form_cut_piece_detail.qty_pemakaian', '>', 0)
                    ->where('form_cut_piece_detail.status', 'complete')
                    ->lockForUpdate()
                    ->get();

                if ($records->isEmpty()) {
                    throw new \Exception("Tidak ada data yang perlu dihapus.");
                }

                // Log before delete
                Log::channel('daily')->info('deleteEmptyPieceDetail', [
                    'executed_by' => Auth::user()->username,
                    'total'       => $records->count(),
                    'records'     => $records->map(fn($r) => [
                        'id'            => $r->id,
                        'no_form'       => $r->no_form,
                        'id_roll'       => $r->id_roll,
                        'lot'           => $r->lot,
                        'group_roll'    => $r->group_roll,
                        'group_stocker' => $r->group_stocker,
                        'qty'           => $r->qty,
                        'qty_pemakaian' => $r->qty_pemakaian,
                        'qty_sisa'      => $r->qty_sisa,
                        'status'        => $r->status,
                        'created_at'    => $r->created_at,
                    ])->toArray(),
                ]);

                foreach ($records as $detail) {
                    $qtyUsageBefore = $detail->qty_pemakaian;

                    // Zero out pemakaian before fixing chain
                    $detail->update([
                        'qty_pemakaian'      => 0,
                        'qty_sisa'           => $detail->qty,
                        'edited_by'          => Auth::id(),
                        'edited_by_username' => Auth::user()->username,
                        'edited_at'          => now(),
                        'edited_notes'       => 'Reset qty_pemakaian to 0 before delete (deleteEmptyPieceDetail)',
                    ]);

                    // Fix chained qty downstream
                    $cuttingPieceService->fixChainedQty($detail->id, $qtyUsageBefore);

                    $detail->delete();
                }
            });

            return [
                'status'  => 200,
                'message' => 'Form Cut Piece Detail berhasil dihapus.',
            ];
        } catch (\Exception $e) {
            return [
                'status'  => 400,
                'message' => $e->getMessage(),
            ];
        }
    }

    public function logsCutting()
    {
        return view('cutting.tools.logs-cutting', [
            'page' => 'dashboard-cutting',
        ]);
    }

    /**
     * Mapping subject_type (dari dropdown Logs Cutting) ke nilai subject_type di activity_log.
     * form_cut_piece tidak ada di sini karena log-nya disimpan di activity_log_history.
     *
     * Sengaja pakai daftar class persis (bukan LIKE '%FormCutInput%') supaya index
     * activity_log.subject bisa dipakai; isinya sama dengan hasil LIKE lama.
     */
    private function logsCuttingSubjectTypes(?string $subjectType): array
    {
        return [
            'form_cut_input' => [
                'App\Models\Cutting\FormCutInput',
                'App\Models\Cutting\FormCutInputDetail',
                'App\Models\Cutting\FormCutInputDetailOutput',
                'App\Models\Cutting\FormCutInputDetailOutputLog',
            ],
            'scanned_item' => [
                'App\Models\Cutting\ScannedItem',
            ],
            'form_reject' => [
                'App\Models\Cutting\FormCutReject',
                'App\Models\Cutting\FormCutRejectDetail',
                'App\Models\Cutting\FormCutRejectBarcode',
            ],
        ][$subjectType] ?? [];
    }

    /**
     * Rentang tanggal [awal 00:00:00, akhir+1 00:00:00) supaya index created_at terpakai
     * (whereDate / DATE(created_at) membuat index tidak bisa dipakai).
     */
    private function logsDateRange($tanggalAwal, $tanggalAkhir): array
    {
        return [
            Carbon::parse($tanggalAwal)->startOfDay()->toDateTimeString(),
            Carbon::parse($tanggalAkhir)->addDay()->startOfDay()->toDateTimeString(),
        ];
    }

    public function getLogsCutting(Request $request)
    {
        if ($request->subject_type == 'form_cut_piece') {
            return $this->getLogsCuttingPiece($request);
        }

        $types = $this->logsCuttingSubjectTypes($request->subject_type);
        [$dari, $sampai] = $this->logsDateRange($request->tanggal_awal, $request->tanggal_akhir);

        $data = DB::table('activity_log')
            ->select(
                'activity_log.id',
                'activity_log.log_name',
                'activity_log.created_at',
                'activity_log.description as activity',
                'activity_log.subject_id',
                DB::raw("SUBSTRING_INDEX(activity_log.subject_type, '\\\\', -1) AS subject_type"),
                'activity_log.properties',
                'activity_log.properties->route AS route_name',
                'users.username AS user_name'
            )
            ->leftJoin('users', 'users.id', '=', 'activity_log.causer_id')
            ->whereIn('activity_log.subject_type', $types)
            ->where('activity_log.created_at', '>=', $dari)
            ->where('activity_log.created_at', '<', $sampai)
            ->when($request->activity, fn ($q, $act) => $q->where('activity_log.description', $act));

        // Kolom alias / tambahan diarahkan ke kolom asli supaya filter thead & search tidak error
        // skipTotalRecords: lewati query COUNT total (activity_log besar), recordsTotal = recordsFiltered
        return DataTables::of($data)
            ->skipTotalRecords()
            ->filterColumn('activity', fn ($q, $keyword) => $q->where('activity_log.description', 'like', '%' . $keyword . '%'))
            ->filterColumn('subject_type', fn ($q, $keyword) => $q->where('activity_log.subject_type', 'like', '%' . $keyword . '%'))
            ->filterColumn('properties_formatted', fn ($q, $keyword) => $q->where('activity_log.properties', 'like', '%' . $keyword . '%'))
            ->filterColumn('route_name', fn ($q, $keyword) => $q->where('activity_log.properties->route', 'like', '%' . $keyword . '%'))
            ->filterColumn('user_name', fn ($q, $keyword) => $q->where('users.username', 'like', '%' . $keyword . '%'))
            ->orderColumn('id', 'activity_log.id $1')
            ->orderColumn('created_at', 'activity_log.created_at $1')
            // Sama dengan syarat di restoreActivityLog
            ->addColumn('can_restore', fn ($row) => $row->log_name == self::MODIFY_FORM_MARKER_LOG || in_array($row->activity, ['deleted', 'updated']))
            ->orderColumn('activity', 'activity_log.description $1')
            ->orderColumn('subject_type', 'activity_log.subject_type $1')
            ->orderColumn('user_name', 'users.username $1')
            ->addColumn('properties_formatted', fn ($row) => $this->formatActivityLogProperties($row->properties, true))
            ->rawColumns(['properties_formatted'])
            ->toJson();
    }

    public function getLogsCuttingActivity(Request $request)
    {
        if ($request->subject_type == 'form_cut_piece') {
            return $this->getLogsCuttingPieceActivity($request);
        }

        $types = $this->logsCuttingSubjectTypes($request->subject_type);

        if (!$types) {
            return response()->json([]);
        }

        // DISTINCT description harus membaca semua baris type tsb (tabel besar), padahal
        // daftar activity jarang berubah -> cache 1 jam
        $data = Cache::remember('logs-cutting-activity:' . $request->subject_type, now()->addHour(), function () use ($types) {
            return DB::table('activity_log')
                ->whereIn('subject_type', $types)
                ->distinct()
                ->pluck('description')
                ->all();
        });

        return response()->json($data);
    }

    public function getLogsCuttingPiece(Request $request)
    {
        $type = $request->subject_type == 'form_cut_piece' ? 'CuttingFormPiece' : '';

        $data = DB::table('activity_log_history')
            ->select(
                'activity_log_history.created_at',
                'activity_log_history.activity',
                'activity_log_history.subject_id',
                'activity_log_history.subject_type',
                'activity_log_history.route_name',
                'activity_log_history.properties',
                'users.username AS user_name'
            )
            ->leftJoin('users', 'users.id', '=', 'activity_log_history.user_id')
            ->where('activity_log_history.subject_type', $type)
            ->whereDate('activity_log_history.created_at', '>=', $request->tanggal_awal)
            ->whereDate('activity_log_history.created_at', '<=', $request->tanggal_akhir)
            ->when($request->activity, fn ($q, $act) => $q->where('activity_log_history.activity', $act));

        // Kolom alias / tambahan diarahkan ke kolom asli supaya filter thead & search tidak error
        // Kolom 'id' hanya ada di log activity_log (dipakai view gabungan Logs Cutting), di sini diabaikan
        return DataTables::of($data)
            ->filterColumn('id', fn ($q, $keyword) => $q)
            ->filterColumn('properties_formatted', fn ($q, $keyword) => $q->where('activity_log_history.properties', 'like', '%' . $keyword . '%'))
            ->filterColumn('user_name', fn ($q, $keyword) => $q->where('users.username', 'like', '%' . $keyword . '%'))
            ->orderColumn('id', 'activity_log_history.created_at $1')
            ->orderColumn('created_at', 'activity_log_history.created_at $1')
            ->orderColumn('user_name', 'users.username $1')
            ->addColumn('properties_formatted', function ($row) {
                $props = json_decode($row->properties, true);

                if (!$props) {
                    return '-';
                }

                $lines = [];

                foreach ($props as $key => $value) {

                    if (is_array($value)) {
                        $value = json_encode($value, JSON_PRETTY_PRINT);
                    }

                    if ($value === null || $value === '') {
                        continue;
                    }

                    $lines[] = '<b>' . ucwords(str_replace('_', ' ', $key)) . '</b>: '
                        . e((string) $value);
                }

                return implode('<br>', $lines);
            })
            ->rawColumns(['properties_formatted'])
            ->toJson();
    }

    public function getLogsCuttingPieceActivity(Request $request)
    {
        if ($request->subject_type == 'form_cut_piece') {
            $type = 'CuttingFormPiece';
        } else {
            return response()->json([]);
        }

        $data = DB::table('activity_log_history')
            ->where('subject_type', $type)
            ->distinct()
            ->pluck('activity');

        return response()->json($data);
    }

    public function exportLogsCutting(Request $request)
    {
        if ($request->subject_type == 'form_cut_piece') {
            return $this->exportLogsCuttingPiece($request);
        }

        if ($request->subject_type == 'scanned_item') {
            return $this->exportLogsScannedItem($request);
        }

        // form_cut_input / form_reject
        $data = $this->logsCuttingExportRows($request->subject_type, $request);

        $filename = 'Logs_Cutting_' . $request->tanggal_awal . '_' . $request->tanggal_akhir . '.xlsx';

        $excel = FastExcel::create('data');
        $sheet = $excel->getSheet();
        $sheet->writeRow(['Tanggal', 'Subject ID', 'Activity', 'Type', 'Properties', 'User'], ['font-style' => 'bold']);

        collect($data)->chunk(1000)->each(function ($rows) use ($sheet) {
            $sheet->writeAreas();
            foreach ($rows as $row) {
                $sheet->writeRow([
                    $row->created_at   ?? '',
                    $row->subject_id   ?? '',
                    $row->activity     ?? '',
                    $row->subject_type ?? '',
                    $this->formatActivityLogProperties($row->properties, false),
                    $row->user_name    ?? '',
                ]);
            }
        });

        return $excel->download($filename);
    }

    public function exportLogsCuttingPiece(Request $request)
    {
        if ($request->subject_type == 'form_cut_piece') {
            $type = 'CuttingFormPiece';
        } else {
            $type = '';
        }

        $data = DB::select("
            SELECT
                activity_log_history.created_at,
                activity_log_history.activity,
                activity_log_history.subject_id,
                activity_log_history.subject_type,
                activity_log_history.route_name,
                activity_log_history.properties,
                users.username AS user_name
            FROM activity_log_history
            LEFT JOIN users
                ON users.id = activity_log_history.user_id
            WHERE activity_log_history.subject_type = ?
                AND activity_log_history.activity = COALESCE(NULLIF(?, ''), activity_log_history.activity)
                AND DATE(activity_log_history.created_at) BETWEEN ? AND ?
        ", [
            $type,
            $request->activity,
            $request->tanggal_awal,
            $request->tanggal_akhir
        ]);

        $filename = 'Logs_Cutting_Piece_' . $request->tanggal_awal . '_' . $request->tanggal_akhir . '.xlsx';

        $excel = FastExcel::create('data');
        $sheet = $excel->getSheet();
        $sheet->writeRow(['Tanggal', 'Subject ID', 'Activity', 'Type', 'Route', 'Properties', 'User'], ['font-style' => 'bold']);

        collect($data)->chunk(1000)->each(function ($rows) use ($sheet) {
            $sheet->writeAreas();
            foreach ($rows as $row) {
                $props = json_decode($row->properties, true);
                $lines = [];
                if ($props) {
                    foreach ($props as $key => $value) {
                        if (is_array($value)) {
                            $value = json_encode($value);
                        }
                        if ($value === null || $value === '') {
                            continue;
                        }
                        $lines[] = ucwords(str_replace('_', ' ', $key)) . ': ' . $value;
                    }
                }
                $sheet->writeRow([
                    $row->created_at   ?? '',
                    $row->subject_id   ?? '',
                    $row->activity     ?? '',
                    $row->subject_type ?? '',
                    $row->route_name   ?? '',
                    implode("\n", $lines),
                    $row->user_name    ?? '',
                ]);
            }
        });

        return $excel->download($filename);
    }

    /**
     * Data export Logs Cutting dari activity_log (Form Cutting / Scanned Item),
     * memakai filter yang sama dengan getLogsCutting supaya index terpakai.
     */
    private function logsCuttingExportRows(?string $subjectType, Request $request)
    {
        [$dari, $sampai] = $this->logsDateRange($request->tanggal_awal, $request->tanggal_akhir);

        return DB::table('activity_log')
            ->select(
                'activity_log.created_at',
                'activity_log.description as activity',
                'activity_log.subject_id',
                DB::raw("SUBSTRING_INDEX(activity_log.subject_type, '\\\\', -1) AS subject_type"),
                'activity_log.properties',
                'users.username AS user_name'
            )
            ->leftJoin('users', 'users.id', '=', 'activity_log.causer_id')
            ->whereIn('activity_log.subject_type', $this->logsCuttingSubjectTypes($subjectType))
            ->where('activity_log.created_at', '>=', $dari)
            ->where('activity_log.created_at', '<', $sampai)
            ->when($request->activity, fn ($q, $act) => $q->where('activity_log.description', $act))
            ->get();
    }

    public function exportLogsScannedItem(Request $request)
    {
        $data = $this->logsCuttingExportRows('scanned_item', $request);

        $filename = 'Logs_Scanned_Item_' . $request->tanggal_awal . '_' . $request->tanggal_akhir . '.xlsx';

        $excel = FastExcel::create('data');
        $sheet = $excel->getSheet();
        $sheet->writeRow(['Tanggal', 'Subject ID', 'Activity', 'Type', 'Properties', 'User'], ['font-style' => 'bold']);

        collect($data)->chunk(1000)->each(function ($rows) use ($sheet) {
            $sheet->writeAreas();
            foreach ($rows as $row) {
                $sheet->writeRow([
                    $row->created_at   ?? '',
                    $row->subject_id   ?? '',
                    $row->activity     ?? '',
                    $row->subject_type ?? '',
                    $this->formatActivityLogProperties($row->properties, false),
                    $row->user_name    ?? '',
                ]);
            }
        });

        return $excel->download();
    }

    /**
     * Format properties activity_log (attributes / old + key lain seperti route, action, url)
     * untuk tabel ($html = true) maupun export Excel ($html = false).
     * Nilai bisa berupa array (mis. log kustom created_details / deleted_relations): ditampilkan sebagai JSON.
     */
    private function formatActivityLogProperties($properties, bool $html)
    {
        $props = json_decode($properties, true);

        if (!is_array($props) || !$props) {
            return $html ? '-' : '';
        }

        $toString = function ($value) {
            if (is_array($value)) {
                return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }

            if (is_bool($value)) {
                return $value ? 'true' : 'false';
            }

            return (string) $value;
        };

        $esc = fn ($value) => $html ? e($toString($value)) : $toString($value);
        $key = fn ($name) => $html ? '<b>' . e($name) . '</b>' : $name;

        $attributes = is_array($props['attributes'] ?? null) ? $props['attributes'] : [];
        $old        = is_array($props['old'] ?? null) ? $props['old'] : [];

        $lines = [];

        foreach (array_unique(array_merge(array_keys($attributes), array_keys($old))) as $name) {
            $newVal = $attributes[$name] ?? null;
            $oldVal = $old[$name] ?? null;

            if ($oldVal !== null && $newVal !== null) {
                if ($oldVal != $newVal) {
                    // Berubah
                    $lines[] = $html
                        ? $key($name) . ": <span class='text-muted'>" . $esc($oldVal) . "</span> → <span class='text-primary'>" . $esc($newVal) . "</span>"
                        : "{$name}: " . $esc($oldVal) . " -> " . $esc($newVal);
                }
            } elseif ($newVal !== null) {
                // Hanya nilai baru (created / deleted)
                $lines[] = $html
                    ? $key($name) . ": <span class='text-success'>" . $esc($newVal) . "</span>"
                    : "{$name}: " . $esc($newVal);
            } elseif ($oldVal !== null) {
                // Hanya nilai lama (mis. deleted_relations)
                $lines[] = $html
                    ? $key($name) . ": <span class='text-danger'>" . $esc($oldVal) . "</span>"
                    : "{$name}: " . $esc($oldVal);
            }
        }

        // Key lain di luar attributes / old (route, action, url, snapshot kustom, dll)
        foreach ($props as $name => $value) {
            if (in_array($name, ['attributes', 'old'], true) || $value === null || $value === '' || $value === []) {
                continue;
            }

            $lines[] = $html
                ? $key($name) . ": <span class='text-secondary'>" . $esc($value) . "</span>"
                : "{$name}: " . $esc($value);
        }

        return implode($html ? '<br>' : "\n", $lines) ?: ($html ? '-' : '');
    }

    public function getLogsMethod(Request $request)
    {
        $data = DB::select("
            SELECT
                form_cut_select_method.*,
                COALESCE(form_cut_input.no_form, form_cut_piece.no_form) AS no_form
            FROM form_cut_select_method
            LEFT JOIN form_cut_input
                ON form_cut_input.id = form_cut_select_method.form_cut_id
            LEFT JOIN form_cut_piece
                ON form_cut_piece.id = form_cut_select_method.form_piece_id
            WHERE DATE(form_cut_select_method.created_at) BETWEEN ? AND ?
        ", [
            $request->tanggal_awal,
            $request->tanggal_akhir
        ]);

        return DataTables::of($data)->toJson();
    }

    public function exportLogsMethod(Request $request)
    {
        $data = DB::select("
            SELECT
                form_cut_select_method.*,
                COALESCE(form_cut_input.no_form, form_cut_piece.no_form) AS no_form
            FROM form_cut_select_method
            LEFT JOIN form_cut_input
                ON form_cut_input.id = form_cut_select_method.form_cut_id
            LEFT JOIN form_cut_piece
                ON form_cut_piece.id = form_cut_select_method.form_piece_id
            WHERE DATE(form_cut_select_method.created_at) BETWEEN ? AND ?
        ", [
            $request->tanggal_awal,
            $request->tanggal_akhir
        ]);

        $filename = 'Logs_Method_' . $request->tanggal_awal . '_' . $request->tanggal_akhir . '.xlsx';

        $excel = FastExcel::create('data');
        $sheet = $excel->getSheet();
        $sheet->writeRow(['Tanggal', 'No Form', 'Roll', 'Notes', 'User'], ['font-style' => 'bold']);

        collect($data)->chunk(1000)->each(function ($rows) use ($sheet) {
            $sheet->writeAreas();
            foreach ($rows as $row) {
                $sheet->writeRow([
                    $row->created_at   ?? '',
                    $row->no_form   ?? '',
                    $row->roll_count     ?? '',
                    $row->notes ?? '',
                    $row->username_app    ?? '',
                ]);
            }
        });

        return $excel->download();
    }
}
