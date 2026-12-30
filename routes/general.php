<?php

use App\Http\Controllers\General\ErdController;
use App\Http\Controllers\General\WorkTrackerController;
use App\Http\Controllers\General\ActionPointController;
use App\Http\Controllers\General\AllToolsController;
use App\Http\Controllers\General\GeneralController;
use App\Http\Controllers\General\InjectAdjustmentController;
use App\Http\Controllers\General\LockController;
use App\Http\Controllers\General\LockTransactionController;
use App\Http\Controllers\General\PanduanModulController;
use App\Http\Controllers\General\PanduanToolsController;
use App\Http\Controllers\General\SwitchingController;
use App\Http\Controllers\General\SwitchSoDetController;
use App\Http\Controllers\General\TrackController;
use App\Http\Controllers\General\WorksheetController;

Route::middleware('auth')->group(function () {
    // All Tools (semua tools modul yang boleh diakses user, lihat config/tools.php)
    Route::get('/all-tools', [AllToolsController::class, 'index'])->name('all-tools');

    // Panduan Modul (daftar panduan semua modul)
    Route::get('/panduan-modul', [PanduanModulController::class, 'index'])->name('panduan-modul');

    // Panduan Tools
    Route::controller(PanduanToolsController::class)->prefix("panduan-tools")->middleware('role:marker')->group(function () {
        Route::get('/', 'index')->name('panduan-tools');
        Route::get('/export-pdf', 'exportPdf')->name('export-panduan-tools');
    });

    // General
    Route::controller(GeneralController::class)->prefix("general")->group(function () {
        // generate unlock token
        Route::post('/generate-unlock-token', 'generateUnlockToken')->name('generate-unlock-token');
        // get order
        Route::get('/get-order', 'getOrderInfo')->name('get-general-order');
        // get colors
        Route::get('/get-colors', 'getColorList')->name('get-general-colors');
        // get panels
        Route::get('/get-panels', 'getPanelList')->name('get-general-panels');
        // get sizes
        Route::get('/get-sizes', 'getSizeList')->name('get-general-sizes');
        // get count
        Route::get('/get-count', 'getCount')->name('get-general-count');
        // get number
        Route::get('/get-number', 'getNumber')->name('get-general-number');
        // get no form
        Route::get('/get-no-form-cut', 'getNoFormCut')->name('get-no-form-cut');
        // get no form for select2
        Route::get('/get-no-form-cut-select', 'getNoFormCutSelect')->name('get-no-form-cut-select');
        // get no form (normal, reject, piece) for select2
        Route::get('/get-no-form-cut-all-select', 'getNoFormCutAllSelect')->name('get-no-form-cut-all-select');
        // get group
        Route::get('/get-form-group', 'getFormGroup')->name('get-form-group');
        // get size stocker
        Route::get('/get-form-size', 'getFormSize')->name('get-form-size');
        // get stocker
        Route::get('/get-form-stocker', 'getFormStocker')->name('get-form-stocker');
        // get stocker for select2
        Route::get('/get-form-stocker-select', 'getFormStockerSelect')->name('get-form-stocker-select');

        // new general
        // get buyers
        Route::get('/get-buyers-new', 'getBuyers')->name('get-buyers');
        // get orders
        Route::get('/get-orders-new', 'getOrders')->name('get-orders');
        // get colors
        Route::get('/get-colors-new', 'getColors')->name('get-colors');
        // get sizes
        Route::get('/get-sizes-new', 'getSizes')->name('get-sizes');
        // get po
        Route::get('/get-pos', 'getPos')->name('get-pos');
        // get panels new
        Route::get('/get-panels-new', 'getPanelListNew')->name('get-panels');

        // General Tools
        Route::get('/general-tools', 'generalTools')->middleware('role:superadmin')->name('general-tools');
        Route::post('/update-master-sb-ws', 'updateMasterSbWs')->middleware('role:superadmin')->name('update-master-sb-ws');
        Route::post('/update-general-order', 'updateGeneralOrder')->middleware('role:superadmin')->name('update-general-order');

        Route::post('/get-general-order-color-from', 'getGeneralOrderColorFrom')->middleware('role:superadmin')->name('get-general-order-color-from');
        Route::post('/get-general-order-color-to', 'getGeneralOrderColorTo')->middleware('role:superadmin')->name('get-general-order-color-to');
        Route::post('/update-general-order-color', 'updateGeneralOrderColor')->middleware('role:superadmin')->name('update-general-order-color');

        // get scanned employee
        Route::get('/get-scanned-employee/{id?}', 'getScannedEmployee')->name('get-scanned-employee');

        // cutting items
        Route::get('/get-scanned-item/{id?}', 'getScannedItem')->name('get-scanned-form-cut-input');
        Route::get('/get-item', 'getItem')->name('get-item-form-cut-input');

        // output
        Route::get('/get-output', 'getOutput')->name('get-output');
        Route::post('/get-output-post', 'getOutput')->name('get-output-post');

        // master plan
        Route::get('/get-master-plan', 'getMasterPlan')->name('get-master-plan');
        Route::get('/get-master-plan-detail/{id?}', 'getMasterPlanDetail')->name('get-master-plan-detail');
        Route::get('/get-master-plan-output', 'getMasterPlanOutput')->name('get-master-plan-output');
        Route::get('/get-master-plan-output-size', 'getMasterPlanOutputSize')->name('get-master-plan-output-size');

        // reject in out
        Route::get('/get-reject-in', 'getRejectIn')->name('get-reject-in');
        // defect in out
        Route::get('/get-defect-in-out', 'getDefectInOut')->name('get-defect-in-out');

        // Part Item
        Route::get('/get-part-item', 'getPartItemList')->name('get-part-item');

        // Item by WS, Color, Panel
        Route::get('/get-item-by-ws-color-panel', 'getItemByWsColorPanel')->name('get-item-by-ws-color-panel');

        // Export Switching
        Route::post('/export-switching', 'exportDataSwitching')->name('export-switching');
    });

    // Track
    Route::controller(TrackController::class)->prefix("track")->middleware('role:sewing,dc,cutting,stocker')->group(function () {
        // worksheet
        Route::get('/worksheet', 'worksheet')->name('track-ws');
        Route::post('/worksheet/export', 'worksheetExport')->name('track-ws-export');
        Route::get('/worksheet/show/{actCostingId?}', 'showWorksheet')->name('track-ws-detail');
        Route::get('/worksheet/show-part', 'wsPart')->name('track-ws-part');
        Route::get('/worksheet/show-part-id', 'wsPartId')->name('track-ws-part-id');
        Route::get('/worksheet/show-marker', 'wsMarker')->name('track-ws-marker');
        Route::get('/worksheet/show-marker-total', 'wsMarkerTotal')->name('track-ws-marker-total');
        Route::get('/worksheet/show-form', 'wsForm')->name('track-ws-form');
        Route::get('/worksheet/show-form-total', 'wsFormTotal')->name('track-ws-form-total');
        Route::get('/worksheet/show-roll', 'wsRoll')->name('track-ws-roll');
        Route::get('/worksheet/show-roll-total', 'wsRollTotal')->name('track-ws-roll-total');
        Route::get('/worksheet/show-stocker', 'wsStocker')->name('track-ws-stocker');
        Route::get('/worksheet/show-stocker-total', 'wsStockerTotal')->name('track-ws-stocker-total');
        Route::get('/worksheet/ws-sewing-output', 'wsSewingOutput')->name('track-ws-sewing-output');

        // stocker
        Route::get('/stocker', 'stocker')->name('track-stocker');
        Route::get('/stocker/show/{actCostingId?}', 'showStocker')->name('track-stocker-detail');
        Route::post('/stocker/export', 'stockerExport')->name('track-stocker-export');
        Route::post('/stocker/detail/export', 'exportWsStocker')->name('track-stocker-detail-export');
    });

    // Worksheet
    Route::controller(WorksheetController::class)->prefix("worksheet")->group(function () {
        // get worksheet
        Route::get('/', 'index')->name('worksheet');
        Route::post('/print-qr', 'printQr')->name('worksheet-print-qr');
    });

    Route::controller(InjectAdjustmentController::class)->prefix("inject-adjustment")->group(function () {
        Route::get('/', 'index')->name("inject-adjustment");
        Route::get('/contoh-upload-import', 'contohUploadImport')->name('contoh-upload-import-inject-adjustment');
        Route::post('/import-data', 'importData')->name('import-data-inject-adjustment');
        Route::post('/store', 'store')->name('store-inject-adjustment');
        Route::post('/delete', 'delete')->name('delete-inject-adjustment');
        Route::post('/get-data', 'getData')->name('get-data-inject-adjustment');
    });

    Route::controller(LockController::class)->prefix("lock")->group(function () {
        Route::get('/', 'index')->name("lock");
        Route::post('/store', 'store')->name('store-lock');
        Route::post('/delete', 'delete')->name('delete-lock');
        Route::post('/get-data', 'getData')->name('get-data-lock');
        Route::post('/locked', 'locked')->name('locked-lock');
        Route::post('/unlocked', 'unlocked')->name('unlocked-lock');
    });

    Route::controller(LockTransactionController::class)->prefix("lock-transaction")->middleware('role:superadmin')->group(function () {
        Route::get('/', 'index')->name("lock-transaction");
        Route::post('/get-data', 'getData')->name('get-data-lock-transaction');
        Route::post('/store', 'store')->name('store-lock-transaction');
        Route::post('/delete', 'delete')->name('delete-lock-transaction');
        Route::post('/locked', 'locked')->name('locked-lock-transaction');
        Route::post('/unlocked', 'unlocked')->name('unlocked-lock-transaction');

        Route::post('/detail/get-data', 'getDetail')->name('get-detail-lock-transaction');
        Route::post('/detail/store', 'storeDetail')->name('store-detail-lock-transaction');
        Route::post('/detail/delete', 'deleteDetail')->name('delete-detail-lock-transaction');
    });

    Route::controller(ErdController::class)->prefix("erd")->group(function () {
        Route::get('/', 'index')->name("erd");
        Route::get('/list', 'list')->name('list-erd');
        Route::post('/create', 'create')->name('create-erd');
        Route::post('/delete', 'delete')->name('delete-erd');
        Route::get('/state/{id}', 'state')->name('state-erd');
        Route::post('/op/{id}', 'op')->name('op-erd');
        Route::post('/undo/{id}', 'undo')->name('undo-erd');
        Route::get('/preview/{id}', 'preview')->name('preview-erd');
        Route::post('/apply/{id}', 'apply')->name('apply-erd');
        Route::get('/sql/{id}', 'sql')->name('sql-erd');
    });

    Route::controller(WorkTrackerController::class)->prefix("work-tracker")->middleware('role:superadmin')->group(function () {
        Route::get('/', 'index')->name("work-tracker");
        Route::get('/dashboard', 'dashboard')->name('work-tracker-dashboard');
        Route::get('/dashboard/data', 'dashboardData')->name('data-work-tracker-dashboard');
        Route::get('/world', 'world')->name('work-tracker-world');
        Route::post('/world/presence', 'worldPresence')->name('presence-work-tracker-world');
        Route::post('/world/chat', 'worldChat')->name('chat-work-tracker-world');
        Route::get('/data', 'data')->name('data-work-tracker');
        Route::get('/report', 'report')->name('report-work-tracker');
        Route::get('/export', 'export')->name('export-work-tracker');
        Route::get('/users', 'users')->name('users-work-tracker');
        Route::get('/logs/{id}', 'logs')->name('logs-work-tracker');
        Route::get('/detail/{id}', 'detail')->name('detail-work-tracker');
        Route::post('/point/store', 'storePoint')->name('store-point-work-tracker');
        Route::post('/point/toggle', 'togglePoint')->name('toggle-point-work-tracker');
        Route::post('/point/delete', 'deletePoint')->name('delete-point-work-tracker');
        Route::post('/attachment/store', 'storeAttachment')->name('store-attachment-work-tracker');
        Route::post('/attachment/delete', 'deleteAttachment')->name('delete-attachment-work-tracker');
        Route::get('/attachment/{id}/download', 'downloadAttachment')->where('id', '[0-9]+')->name('download-attachment-work-tracker');
        Route::get('/memo', 'memos')->name('memo-work-tracker');
        Route::get('/memo/list', 'memoList')->name('list-memo-work-tracker');
        Route::post('/memo/store', 'storeMemo')->name('store-memo-work-tracker');
        Route::post('/memo/delete', 'deleteMemo')->name('delete-memo-work-tracker');
        Route::post('/store', 'store')->name('store-work-tracker');
        Route::post('/progress', 'updateProgress')->name('progress-work-tracker');
        Route::post('/status', 'updateStatus')->name('status-work-tracker');
        Route::post('/assign', 'assign')->name('assign-work-tracker');
        Route::post('/reschedule', 'reschedule')->name('reschedule-work-tracker');
        Route::post('/delete', 'delete')->name('delete-work-tracker');
        Route::post('/programmer/store', 'storeProgrammer')->name('store-programmer-work-tracker');
        Route::post('/programmer/delete', 'deleteProgrammer')->name('delete-programmer-work-tracker');
    });

    Route::controller(ActionPointController::class)->prefix("action-points")->middleware('role:superadmin')->group(function () {
        Route::get('/', 'index')->name('action-points');
        Route::get('/data', 'data')->name('data-action-points');
        Route::get('/export', 'export')->name('export-action-points');
        Route::get('/logs/{id}', 'logs')->name('logs-action-points');
        Route::post('/store', 'store')->name('store-action-points');
        Route::post('/update', 'update')->name('update-action-points');
        Route::post('/follow-up', 'followUp')->name('follow-up-action-points');
        Route::post('/delete', 'delete')->name('delete-action-points');
    });

    Route::controller(SwitchingController::class)->prefix("switching")->middleware("admin")->group(function () {
        Route::get('/', 'index')->name("switching");
        Route::post('/store', 'store')->name('store-switching');
        Route::post('/update', 'update')->name('update-switching');
        Route::post('/delete', 'delete')->name('delete-switching');
        Route::post('/get-data', 'getData')->name('get-data-switching');
        Route::post('/get-data-color', 'getDataColor')->name('get-data-color-switching');
        Route::post('/get-data-size', 'getDataSize')->name('get-data-size-switching');
        Route::post('/get-data-panel', 'getDataPanel')->name('get-data-panel-switching');
        Route::post('/get-data-part', 'getDataPart')->name('get-data-part-switching');
    });

    // Switch Transaction SO Det (pindah seluruh transaksi so_det ke so_det lain)
    Route::controller(SwitchSoDetController::class)->prefix("switch-so-det")->middleware('role:superadmin')->group(function () {
        Route::get('/', 'index')->name('switch-so-det');
        Route::get('/get-so-det', 'getSoDet')->name('get-so-det-switch-so-det');
        Route::post('/preview', 'preview')->name('preview-switch-so-det');
        Route::post('/store', 'store')->name('store-switch-so-det');
        Route::post('/get-data', 'getData')->name('get-data-switch-so-det');
        Route::post('/undo-preview', 'undoPreview')->name('undo-preview-switch-so-det');
        Route::post('/undo', 'undo')->name('undo-switch-so-det');
    });
});
