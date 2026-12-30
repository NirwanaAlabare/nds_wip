<?php

use App\Events\TestEvent;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\AccountingController;
use App\Http\Controllers\BarcodePackingController;
use App\Http\Controllers\CeisaAPIController;
use App\Http\Controllers\DashboardFabricController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\Exim\DokumenPabeanController;
use App\Http\Controllers\Exim\ExportImportController;
use App\Http\Controllers\Exim\InvoiceEximController;
use App\Http\Controllers\Exim\PanduanExportImportController;
use App\Http\Controllers\MasterData\MasterDataController;
use App\Http\Controllers\MasterData\MasterItemController;
use App\Http\Controllers\MasterData\MasterItemNewController;
use App\Http\Controllers\MasterData\MasterGroupGeneralController;
use App\Http\Controllers\MasterData\PanduanMasterDataController;
use App\Http\Controllers\FGStokBPBController;
use App\Http\Controllers\FGStokBPPBController;
use App\Http\Controllers\FGStokLaporanController;
use App\Http\Controllers\FGStokOpnameController;
use App\Http\Controllers\FGStokCekQrCartonController;
use App\Http\Controllers\FGStokOpnameCartonController;
use App\Http\Controllers\FGStokLokasiScanBPBController;
use App\Http\Controllers\FGStokMasterController;
use App\Http\Controllers\FGStokMutasiController;
use App\Http\Controllers\FGStokScanBPBController;
use App\Http\Controllers\FinishGoodAlokasiKartonController;
use App\Http\Controllers\FinishGoodDashboardController;
use App\Http\Controllers\FinishGoodMasterLokasiController;
use App\Http\Controllers\FinishGoodPenerimaanController;
use App\Http\Controllers\PemasukanBarangJadiSoController;
use App\Http\Controllers\PengeluaranBarangJadiSoController;
use App\Http\Controllers\FinishGoodPengeluaranController;
use App\Http\Controllers\FinishGoodReturController;
use App\Http\Controllers\GAApprovalBahanBakarController;
use App\Http\Controllers\GAPengajuanBahanBakarController;
use App\Http\Controllers\IE_Laporan_Controller;
use App\Http\Controllers\IE_Output_Perfomance_Controller;
use App\Http\Controllers\IE_Proses_OB_Controller;
use App\Http\Controllers\IEDashboardController;
use App\Http\Controllers\IEMasterPartProcessController;
use App\Http\Controllers\IEMasterProcessController;
use App\Http\Controllers\InMaterialController;
use App\Http\Controllers\KonfPemasukanController;
use App\Http\Controllers\KonfPengeluaranController;
use App\Http\Controllers\LapDetPemasukanController;
use App\Http\Controllers\LapDetPemasukanRollController;
use App\Http\Controllers\LapDetPengeluaranController;
use App\Http\Controllers\LapDetPengeluaranRollController;
use App\Http\Controllers\LapMutasiBarcodeController;
use App\Http\Controllers\LapMutasiDetailController;
use App\Http\Controllers\LapMutasiGlobalController;
use App\Http\Controllers\RekonsiliasiMutasiController;
use App\Http\Controllers\BarcodeRakController;
use App\Http\Controllers\MaintainBpbController;
use App\Http\Controllers\Marketing_AdditionalBomController;
use App\Http\Controllers\Marketing_BomController;
use App\Http\Controllers\Marketing_CostingController;
use App\Http\Controllers\Marketing_SOController;
use App\Http\Controllers\MarketingDashboardController;
use App\Http\Controllers\MasterLokasiController;
use App\Http\Controllers\MgtReportDailyCostController;
use App\Http\Controllers\MgtReportDailyEarnBuyerController;
use App\Http\Controllers\MgtReportDashboardController;
use App\Http\Controllers\MgtReportEarningController;
use App\Http\Controllers\MgtReportProfitLineController;
use App\Http\Controllers\MgtReportProsesController;
use App\Http\Controllers\MgtReportSumBuyerController;
use App\Http\Controllers\MgtReportSumFullEarnController;
use App\Http\Controllers\MgtReportSumProdEarnController;
use App\Http\Controllers\MutasiMesinController;
use App\Http\Controllers\MutasiMesinLaporanController;
use App\Http\Controllers\MutasiMesinMasterController;
use App\Http\Controllers\MutasiMesinStockOpnameController;
use App\Http\Controllers\MutLokasiController;
use App\Http\Controllers\OutMaterialController;
use App\Http\Controllers\PackingCentralSwitchingController;
use App\Http\Controllers\PackingDashboardController;
use App\Http\Controllers\PackingLineController;
use App\Http\Controllers\PackingMasterKartonController;
use App\Http\Controllers\PackingNeedleCheckController;
use App\Http\Controllers\PackingPackingInController;
use App\Http\Controllers\PackingPackingListController;
use App\Http\Controllers\PackingPackingOutController;
use App\Http\Controllers\PackingReportController;
use App\Http\Controllers\PackingSubcontController;
use App\Http\Controllers\PackingTransferGarmentController;
use App\Http\Controllers\PPIC_LaporanTrackingController;
use App\Http\Controllers\PPIC_MasterSOController;
use App\Http\Controllers\PPIC_MonitoringMaterialController;
use App\Http\Controllers\PPIC_MonitoringMaterialDetController;
use App\Http\Controllers\PPIC_MonitoringMaterialSumController;
use App\Http\Controllers\PPIC_tools_adjustmentController;
use App\Http\Controllers\PPICDashboardController;
use App\Http\Controllers\PPICLineMapController;
use App\Http\Controllers\ProcurementController;
use App\Http\Controllers\Purchasing\BookingStockController;
use App\Http\Controllers\Purchasing\GeneralRequestController;
use App\Http\Controllers\Purchasing\PanduanPurchasingController;
use App\Http\Controllers\PurchasingController;
use App\Http\Controllers\PurchasingDashboardController;
use App\Http\Controllers\PurchasingReportController;
use App\Http\Controllers\QCInspectDashboardController;
use App\Http\Controllers\QCInspectLaporanController;
use App\Http\Controllers\QCInspectMasterController;
use App\Http\Controllers\QCInspectPrintBintexShadeBandController;
use App\Http\Controllers\QCInspectProsesFabricRelaxationController;
use App\Http\Controllers\QCInspectProsesFormInspectController;
use App\Http\Controllers\QCInspectProsesPackingListController;
use App\Http\Controllers\QCInspectShadeBandController;
use App\Http\Controllers\PanduanFabricInspectionController;
use App\Http\Controllers\QcPassController;
use App\Http\Controllers\ReportDocController;
use App\Http\Controllers\ReportOutputPackingLineController;
use App\Http\Controllers\ReportPackingLineReturnController;
use App\Http\Controllers\ReqMaterialController;
use App\Http\Controllers\ReturInMaterialController;
use App\Http\Controllers\ReturMaterialController;
use App\Http\Controllers\Sewing\DefectMendingInReportController;
use App\Http\Controllers\Sewing\DefectMendingOutReportController;
use App\Http\Controllers\Sewing\DefectSewingInReportController;
use App\Http\Controllers\Sewing\DefectSewingOutReportController;
use App\Http\Controllers\Sewing\DefectSpotcleaningInReportController;
use App\Http\Controllers\Sewing\DefectSpotcleaningOutReportController;
use App\Http\Controllers\Sewing\FinishingDefectReportController;
use App\Http\Controllers\Sewing\FinishingMendingReportController;
use App\Http\Controllers\Sewing\FinishingOutputReportController;
use App\Http\Controllers\Sewing\FinishingRejectReportController;
use App\Http\Controllers\Sewing\FinishingTerimaRejectReportController;
use App\Http\Controllers\Sewing\FinishingReworkMendingReportController;
use App\Http\Controllers\Sewing\FinishingReworkReportController;
use App\Http\Controllers\Sewing\FinishingReworkSewingReportController;
use App\Http\Controllers\Sewing\FinishingReworkSpotcleaningReportController;
use App\Http\Controllers\Sewing\FinishingSpotcleaningReportController;
use App\Http\Controllers\Sewing\SewingDefectReportController;
use App\Http\Controllers\Sewing\SewingMendingReportController;
use App\Http\Controllers\Sewing\SewingOutputReportController;
use App\Http\Controllers\Sewing\SewingRejectReportController;
use App\Http\Controllers\Sewing\SewingTerimaRejectReportController;
use App\Http\Controllers\Sewing\SewingReworkMendingReportController;
use App\Http\Controllers\Sewing\SewingReworkReportController;
use App\Http\Controllers\Sewing\SewingReworkSpotcleaningReportController;
use App\Http\Controllers\Sewing\SewingSpotcleaningReportController;
use App\Http\Controllers\SewingOutController;
use App\Http\Controllers\StockOpnameController;
use App\Http\Controllers\TransferBpbController;
use App\Http\Controllers\TransferMemoController;
use App\Http\Controllers\WarehouseController;
use App\Http\Controllers\WhsSoljer\LaporanMutasiPerKategoriController;
use App\Http\Controllers\WhsSoljer\LaporanPenerimaanPerKategoriController;
use App\Http\Controllers\WhsSoljer\LaporanPengeluaranPerKategoriController;
use App\Http\Controllers\WhsSoljer\MasterBarangPerKategoriController;
use App\Http\Controllers\WhsSoljer\MasterKoliWhsSoljerController;
use App\Http\Controllers\WhsSoljer\MasterLokasiWhsSoljerController;
use App\Http\Controllers\WhsSoljer\MutasiRakController;
use App\Http\Controllers\WhsSoljer\PanduanWhsSoljerController;
use App\Http\Controllers\WhsSoljer\PenerimaanGudangInputanAccesoriesController;
use App\Http\Controllers\WhsSoljer\PenerimaanGudangInputanController;
use App\Http\Controllers\WhsSoljer\PenerimaanGudangInputanFgController;
use App\Http\Controllers\WhsSoljer\PengeluaranGudangInputanAccesoriesController;
use App\Http\Controllers\WhsSoljer\PengeluaranGudangInputanController;
use App\Http\Controllers\WhsSoljer\PengeluaranGudangInputanFgController;
use App\Http\Controllers\AssetDashboardController;
use App\Http\Controllers\AssetMasterLokasiController;
use App\Http\Controllers\AssetMasterJenisMesinController;
use App\Http\Controllers\AssetMasterRakSparepartController;
use App\Http\Controllers\AssetMesinTambahController;
use App\Http\Controllers\AssetMesinPengeluaranController;
use App\Http\Controllers\AssetMesinSewaController;
use App\Http\Controllers\AssetMesinSewaPengeluaranController;
use App\Http\Controllers\AssetMesinMasterController;
use App\Http\Controllers\AssetMesinMutasiController;
use App\Http\Controllers\AssetMesinRequirementController;
use App\Http\Controllers\AssetMesinOpnameController;
use App\Http\Controllers\AssetMesinTambahSparepartsController;
use App\Http\Controllers\AssetMesinPengeluaranSparepartsController;
use App\Http\Controllers\AssetMasterTabController;
use App\Http\Controllers\AssetTransTabController;
use App\Http\Controllers\AssetMonitoringTabController;
use App\Http\Controllers\AssetOpnameTabController;
use App\Http\Controllers\AssetMesinReportController;
use App\Http\Controllers\Marketing_ApprovalCenterController;
use App\Http\Controllers\MarketingReportController;
use App\Http\Controllers\Marketing_CatalogController;
use App\Http\Controllers\PanduanMarketingController;
use App\Http\Controllers\PanduanPackingController;
use App\Http\Controllers\PanduanAccountingController;
use App\Http\Controllers\PanduanGaController;
use App\Http\Controllers\PanduanIndustrialEngineeringController;
use App\Http\Controllers\PanduanAssetManagementController;
use App\Http\Controllers\PanduanDocumentReportController;
use App\Http\Controllers\PanduanHelpdeskController;
use App\Http\Controllers\PanduanManageUserController;
use App\Http\Controllers\PanduanMutasiMesinController;
use App\Http\Controllers\PanduanReportBcController;
use App\Http\Controllers\PanduanStockOpnameController;
use App\Http\Controllers\PanduanWorksheetController;
use App\Http\Controllers\PanduanManagementReportController;
use App\Http\Controllers\PanduanPpicController;
use App\Http\Controllers\PanduanFinishGoodController;
use App\Http\Controllers\PanduanWarehouseController;
use App\Http\Controllers\PanduanFGStockController;
use App\Http\Controllers\HelpdeskDashboardController;
use App\Http\Controllers\BAPFormController;
use App\Http\Controllers\MaintenanceACFormController;
use App\Http\Controllers\ReportBc\ReportBcController;
use App\Http\Controllers\ReportBc\DashboardReportBcController;
use App\Http\Controllers\FGStokPenerimaanPackingController;
use App\Http\Controllers\WipAdjustmentController;
use App\Http\Controllers\PackingOutScanController;
use App\Http\Controllers\PackingListController;
use Illuminate\Support\Facades\Route;



/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

// Authentication
Auth::routes(['register' => false]);

// Home
Route::get('/', [App\Http\Controllers\General\HomeController::class, 'index']);

Route::get('/home', [App\Http\Controllers\General\HomeController::class, 'index'])->name('home');

// Dashboard
require base_path('routes/dashboard.php');

// User
require base_path('routes/user.php');

// General
require base_path('routes/general.php');

// Part
require base_path('routes/part.php');

// Marker
require base_path('routes/marker.php');

// Cutting
require base_path('routes/cutting.php');

// Cutting
require base_path('routes/stocker.php');

// DC
require base_path('routes/dc.php');

// Sewing
require base_path('routes/sewing.php');

// QC Inspect
require base_path('routes/qcinspect.php');

// SB WIP SUMMARY
require base_path('routes/sbwipsummary.php');

Route::middleware('auth')->group(function () {
    // Mutasi Mesin
    Route::controller(MutasiMesinController::class)->prefix("mut-mesin")->middleware("role:machine")->group(function () {
        Route::get('/', 'index')->name('mut-mesin');
        Route::get('/create', 'create')->name('create-mut-mesin');
        Route::post('/store', 'store')->name('store-mut-mesin');
        Route::get('/getdataline', 'getdataline')->name('getdataline');
        Route::get('/gettotal', 'gettotal')->name('gettotal');
        Route::get('/getdatamesin', 'getdatamesin')->name('getdatamesin');
        Route::get('/getdatalinemesin', 'getdatalinemesin')->name('getdatalinemesin');
        Route::get('/export_excel_mut_mesin', 'export_excel_mut_mesin')->name('export_excel_mut_mesin');
        Route::get('/line-chart-data', 'lineChartData')->name('line-chart-data');
        Route::post('/webcam_capture', 'webcam_capture')->name('webcam_capture');
    });
    Route::controller(MutasiMesinStockOpnameController::class)->prefix("mut-mesin")->middleware("role:machine")->group(function () {
        Route::get('/so_mesin', 'so_mesin')->name('so_mesin');
        Route::get('/export_excel_so_mesin', 'export_excel_so_mesin')->name('export_excel_so_mesin');
        Route::get('/so_mesin_detail_modal', 'so_mesin_detail_modal')->name('so_mesin_detail_modal');
        Route::get('/create_so_mesin', 'create_so_mesin')->name('create_so_mesin');
        Route::get('/getdata_so_mesin', 'getdata_so_mesin')->name('getdata_so_mesin');
        Route::post('/store_so_mesin', 'store_so_mesin')->name('store_so_mesin');
        Route::post('/update_ket_so_mesin', 'update_ket_so_mesin')->name('update_ket_so_mesin');
        Route::post('/so_mesin_delete', 'so_mesin_delete')->name('so_mesin_delete');
    });

    // Mutasi Mesin Master
    Route::controller(MutasiMesinMasterController::class)->prefix("master-mut-mesin")->middleware("role:machine")->group(function () {
        Route::get('/', 'index')->name('master-mut-mesin');
        Route::post('/store', 'store')->name('store-master-mut-mesin');
        Route::get('/export_excel_master_mesin', 'export_excel_master_mesin')->name('export_excel_master_mesin');
        Route::post('/hapus_data_mesin', 'hapus_data_mesin')->name('hapus-data-mesin');
        Route::get('/getdata_mesin', 'getdata_mesin')->name('getdata_mesin');
        Route::post('/edit_master_mut_mesin', 'edit_master_mut_mesin')->name('edit-master-mut-mesin');
        Route::get('/master_mesin_lokasi', 'master_mesin_lokasi')->name('master_mesin_lokasi');
        Route::post('/store_master_lokasi_mesin', 'store_master_lokasi_mesin')->name('store_master_lokasi_mesin');
    });

    // Laporan Mesin
    Route::controller(MutasiMesinLaporanController::class)->prefix("master-mut-mesin")->middleware("role:machine")->group(function () {
        Route::get('/lap_stok_mesin', 'lap_stok_mesin')->name('lap_stok_mesin');
        Route::get('/export_excel_stok_mesin', 'export_excel_stok_mesin')->name('export_excel_stok_mesin');
        Route::get('/lap_stok_detail_mesin', 'lap_stok_detail_mesin')->name('lap_stok_detail_mesin');
        Route::get('/export_excel_stok_detail_mesin', 'export_excel_stok_detail_mesin')->name('export_excel_stok_detail_mesin');
    });

    //warehouse
    Route::controller(WarehouseController::class)->prefix("warehouse")->middleware('warehouse')->group(function () {
        Route::get('/', 'index')->name('warehouse');
    });

    //master lokasi
    Route::controller(MasterLokasiController::class)->prefix("master-lokasi")->middleware('master-lokasi')->group(function () {
        Route::get('/', 'index')->name('master-lokasi');
        Route::get('/create', 'create')->name('create-lokasi');
        Route::post('/store', 'store')->name('store-lokasi');
        Route::get('/update/{id?}', 'update')->name('update-lokasi');
        Route::get('/updatestatus', 'updatestatus')->name('updatestatus');
        Route::get('/simpanedit', 'simpanedit')->name('simpan-edit');
        Route::post('/print-lokasi/{id?}', 'printlokasi')->name('print-lokasi');
        Route::post('/print-lokasi-all', 'printLokasiAll')->name('print-lokasi-all');
    });

    //dashboard fabric
    Route::controller(DashboardFabricController::class)->group(function () {
        Route::get('/dashboard-warehouse', 'index')->name('dashboard-warehouse');
        Route::get('/get-data-rak', 'getdatarak')->name('get-data-rak');
        Route::get('/get-data-rak2', 'getdatarak2')->name('get-data-rak2');
        Route::get('/get-data-rak3', 'getdatarak3')->name('get-data-rak3');
    });

    // stock opname
    Route::controller(StockOpnameController::class)->prefix("so")->group(function () {
        // get worksheet
        Route::get('stock_opname/', 'index')->name('stock_opname');
        Route::get('/list-data-stok', 'ListDataStok')->name('list-data-stok');
        Route::get('/cancel-data-opname', 'cancelopname')->name('cancel-data-opname');
        Route::get('/datarak', 'datarak')->name('data-rak');
        Route::get('/get-detail-opname', 'GetdetailOpname')->name('get-detail-opname');
        Route::get('/copysaldostok', 'copysaldostok')->name('copy-saldo-stokopname');
        Route::get('/copysaldostokpartial', 'copysaldostokpartial')->name('copy-saldo-stokopname-partial');
        Route::get('/replacesaldostok', 'replacesaldostok')->name('replace-saldo-stokopname');
        Route::get('/list-stok-opname', 'stokopname')->name('list-stok-opname');
        Route::get('/proses-scan-so/{lok?}/{nodok?}', 'prosesscanso')->name('proses-scan-so');
        Route::get('/get-barcode', 'getbarcodeso')->name('get-data-barcodeso');
        Route::get('/save-barcode', 'simpanbarcodeso')->name('simpan-scan-barcode-so');
        Route::get('/list-scan-barcode', 'listscanbarcode')->name('list-scan-barcode-so');
        Route::get('/list-scan-barcode-cancel', 'listscanbarcodecancel')->name('list-scan-barcode-so-cancel');
        Route::get('/get-sum-barcode', 'getsumbarcodeso')->name('get-sum-barcodeso');
        Route::get('/get-nomor-so', 'getNolapSO')->name('get-nomor-so');
        Route::get('/laporan-stok-opname', 'laporanstokopname')->name('laporan-stok-opname');
        Route::get('/export_excel_laporan_so', 'export_excel_laporanso')->name('export_excel_laporan_so');
        Route::get('/delete-so-temp', 'deletesotemp')->name('delete-so-temp');
        Route::get('/delete-so-temp-all', 'deletesotempall')->name('delete-so-temp-all');
        Route::get('/undo-so-temp', 'undosotemp')->name('undo-so-temp');
        Route::get('/undo-so-temp-all', 'undosotempall')->name('undo-so-temp-all');
        Route::get('/edit-barcode', 'editbarcodeso')->name('simpan-edit-barcode-so');
        Route::post('/store', 'store')->name('save-stockopname-fabric');
        Route::get('/detail-stock-opname', 'detailstokopname')->name('detail-stok-opname');
        Route::get('/export_excel_detail_so', 'export_excel_detailso')->name('export_excel_detail_so');
        Route::get('/get-list-partial-so', 'getListpartialso')->name('get-list-partial-so');
        Route::get('/get-list-partial-so-replace', 'getListpartialsoreplace')->name('get-list-partial-so-replace');
        Route::get('/show-detail-so/{id?}', 'showdetailso')->name('show-detail-so');
        Route::get('/list-so-detail-show', 'listsodetailshow')->name('list-so-detail-show');
        Route::get('/export_excel_laporan_so_detail', 'export_excel_laporanso_detail')->name('export_excel_laporan_so_detail');
        Route::get('/export_excel_laporan_so_detail_barcode', 'export_excel_laporanso_detail_barcode')->name('export_excel_laporan_so_detail_barcode');
        Route::get('/cancel-report-so', 'cancelreportso')->name('cancel-report-so');
        Route::get('/draft-report-so', 'draftreportso')->name('draft-report-so');
        Route::get('/final-report-so', 'finalreportso')->name('final-report-so');
        Route::get('/list-scan-barcode2', 'listscanbarcode2')->name('list-scan-barcode-so2');
        Route::get('/list-scan-barcode3', 'listscanbarcode3')->name('list-scan-barcode-so3');
        Route::post('/simpan-barcode-force', 'SimpanBarcodeForce')->name('simpan-barcode-force');
        Route::get('/delete-barcode-saldo-opname', 'deletesaldoso')->name('delete-barcode-saldo-opname');
    });

    // Panduan Stock Opname
    Route::controller(PanduanStockOpnameController::class)->prefix("panduan-stock-opname")->group(function () {
        Route::get('/', 'index')->name('panduan-stock-opname');
        Route::get('/export-pdf', 'exportPdf')->name('export-panduan-stock-opname');
    });

    // stock opname
    Route::controller(ProcurementController::class)->prefix("procurement")->group(function () {
        Route::get('procurement/', 'index')->name('procurement');
        Route::get('/detail-return-sb', 'detailreturnsb')->name('detail-return-sb');
        Route::get('/export_excel_detail_return_sb', 'export_excel_detailreturn_sb')->name('export_excel_detail_return_sb');
        Route::get('/simpanedit-returnsb', 'simpaneditreturnsb')->name('simpan-edit-returnsb');
    });

    //Notifikasi log activity (khusus modul fabric/warehouse)
    Route::get('/warehouse-log-notifikasi', [InMaterialController::class, 'get_notif_log_activity'])->middleware('warehouse')->name('warehouse_log_notifikasi');

    //Penerimaan
    Route::controller(InMaterialController::class)->prefix("in-material")->middleware('in-material')->group(function () {
        Route::get('/', 'index')->name('in-material');
        Route::get('/create', 'create')->name('create-inmaterial');
        Route::get('/lokasi-material/{id?}', 'lokmaterial')->name('lokasi-inmaterial');
        Route::get('/edit-material/{id?}', 'editmaterial')->name('edit-inmaterial');
        Route::post('/store', 'store')->name('store-inmaterial-fabric');
        Route::get('/updatedet', 'updatedet')->name('update-inmaterial-fabric');
        Route::get('/get-po', 'getPOList')->name('get-po-list');
        Route::get('/get-ws', 'getWSList')->name('get-ws-list');
        Route::get('/get-detail', 'getDetailList')->name('get-detail-list');
        Route::get('/get-detail-lok', 'getdetaillok')->name('get-detail-addlok');
        Route::get('/show-detail-lok', 'showdetaillok')->name('get-detail-showlok');
        Route::post('/save-lokasi', 'savelokasi')->name('save-lokasi');
        Route::get('/approve-material', 'approvematerial')->name('approve-material');
        Route::post('/print-barcode-inmaterial/{id?}', 'barcodeinmaterial')->name('print-barcode-inmaterial');
        Route::post('/print-pdf-inmaterial/{id?}', 'pdfinmaterial')->name('print-pdf-inmaterial');
        Route::get('/pdfbpb/{id?}', 'pdfinmaterial')->name('pdfbpb-inmaterial');
        Route::get('/upload-lokasi/{id?}', 'UploadLokasi')->name('upload-lokasi');
        Route::get('/data-upload-lokasi', 'DataUploadLokasi')->name('data-upload-lokasi');
        Route::get('/delete-upload', 'DeleteDataUpload')->name('delete-upload');
        Route::post('/import-excel-material', 'import_excel')->name('import-excel-material');
        Route::get('/get-qty-upload', 'getqtyupload')->name('get-qty-upload');
        Route::post('/save-upload-lokasi', 'saveuploadlokasi')->name('save-upload-lokasi');
        Route::get('/cancel-retur-material', 'CancelReturMaterial')->name('cancel-retur-material');
        Route::post('/delete-detail-barcode-rak', 'DeleteDataBarcode')->name('delete-detail-barcode-rak');
        Route::get('/export-format-upload-roll', 'ExportUploadRoll')->name('export-format-upload-roll');
        Route::post('/update-all-barcode-rak', 'updateAllLokasi')->name('update-all-barcode-rak');
    });

    //permintaan
    Route::controller(ReqMaterialController::class)->prefix("req-material")->middleware('req-material')->group(function () {
        Route::get('/', 'index')->name('req-material');
        Route::get('/create', 'create')->name('create-reqmaterial');
        Route::get('/get-ws-req', 'getWSReq')->name('get-ws-req');
        Route::get('/get-ws-act', 'getWSact')->name('get-ws-act');
        Route::get('/show-detail', 'showdetail')->name('get-detail-req');
        Route::get('/sum-detail', 'sumdetail')->name('get-sum-req');
        Route::get('/get-style-actual', 'getStyleAct')->name('get-style-actual');
        Route::post('/store', 'store')->name('store-reqmaterial-fabric');
        Route::get('/print-pdf-reqmaterial/{bppbno?}', 'pdfreqmaterial')->name('print-pdf-reqmaterial');
        Route::get('/edit-request/{id?}', 'editrequest')->name('edit-reqmaterial');
        Route::get('/update-req-fabric', 'updateReq')->name('update-reqmaterial-fabric');
        Route::get('/cancel-request', 'CancelRequest')->name('cancel-request');
    });

    //Pengeluaran
    Route::controller(OutMaterialController::class)->prefix("out-material")->middleware('out-material')->group(function () {
        Route::get('/', 'index')->name('out-material');
        Route::get('/create', 'create')->name('create-outmaterial');
        Route::get('/get-detail_req', 'getdetailreq')->name('get-detail_req');
        Route::get('/get-detail', 'getDetailList')->name('get-detail-item');
        Route::get('/show-detail-item', 'showdetailitem')->name('get-detail-showitem');
        Route::get('/get-list-barcode', 'getListbarcode')->name('get-list-barcode');
        Route::get('/get-data-barcode', 'showdetailbarcode')->name('get-data-barcode');
        Route::post('/save-out-manual', 'saveoutmanual')->name('save-out-manual');
        Route::post('/save-out-scan', 'saveoutscan')->name('save-out-scan');
        Route::post('/store', 'store')->name('store-outmaterial-fabric');
        Route::post('/approve-outmaterial', 'approveOutMaterial')->name('approve-outmaterial');
        Route::get('/print-pdf-outmaterial/{id?}', 'pdfoutmaterial')->name('print-pdf-outmaterial');
        Route::get('/delete-scan-temp', 'deletescantemp')->name('delete-scan-temp');
        Route::get('/delete-all-temp', 'deletealltemp')->name('delete-all-temp');
        Route::get('/edit-out-material/{id?}', 'editoutmaterial')->name('edit-out-material');
        Route::get('/update-out-material', 'updateOut')->name('update-outmaterial-fabric');
        Route::get('/show-detail-bppb', 'showdetailBppb')->name('get-detail-bppb');
        Route::post('/update-detail-barcode-bppb', 'updateBarcodeBppb')->name('update-detail-barcode-bppb');
        Route::post('/delete-detail-barcode-bppb', 'DeleteDataBarcodeBppb')->name('delete-detail-barcode-bppb');
        Route::post('/save-out-scan-edit', 'saveoutscanEdit')->name('save-out-scan-edit');
        Route::post('/save-out-manual-edit', 'saveoutmanualEdit')->name('save-out-manual-edit');
    });

    //mutasi-lokasi
    Route::controller(MutLokasiController::class)->prefix("mutasi-lokasi")->middleware('mutasi-lokasi')->group(function () {
        Route::get('/', 'index')->name('mutasi-lokasi');
        Route::get('/create', 'create')->name('create-mutlokasi');
        Route::get('/get-rak', 'getRakList')->name('get-rak-list');
        Route::get('/get-list-roll', 'getListroll')->name('get-list-roll');
        Route::get('/get-sum-roll', 'getSumroll')->name('get-sum-roll');
        Route::post('/store', 'store')->name('store-mutlokasi');
        Route::get('/approve-mutlok', 'approvemutlok')->name('approve-mutlok');
        Route::get('/edit-mutlok/{id?}', 'editmutlok')->name('edit-mutlok');
        Route::get('/update-mutlokasi', 'updatemutlok')->name('update-mutlokasi');
        Route::get('/get-barcode', 'getbarcodemutasi')->name('get-data-barcodemutasi');
        Route::get('/save-barcode', 'simpanbarcodemutasi')->name('simpan-scan-barcode-mutasi');
        Route::get('/list-scan-barcode', 'listscanbarcodemut')->name('list-scan-barcode-mutasi');
        Route::get('/delete-mut-temp', 'deletemuttemp')->name('delete-mut-temp');
        Route::get('/delete-mut-temp-all', 'deletemuttempall')->name('delete-mut-temp-all');
        Route::get('/update_lokasi-mut-temp', 'updatelokasimuttemp')->name('update_lokasi-mut-temp');
        Route::get('/update-row-lokasi-mut-temp', 'updateRowLokasiMutTemp')->name('update-row-lokasi-mut-temp');
        Route::post('/store_new', 'store_new')->name('save-mutasi-rak-fabric');
    });

    //Retur
    Route::controller(ReturMaterialController::class)->prefix("retur-material")->middleware('retur-material')->group(function () {
        Route::get('/', 'index')->name('retur-material');
        Route::get('/create', 'create')->name('create-returmaterial');
        Route::get('/create-new', 'createRoBarcode')->name('create-returmaterial-new');
        Route::get('/get-no-bpb', 'getNobpb')->name('get-no-bpb');
        Route::get('/get-detail', 'getDetailBpb')->name('get-detail-bpb');
        Route::get('/show-detail-itemro', 'showdetailitemro')->name('get-detail-item-ro');
        Route::get('/get-list-barcode-ro', 'getListbarcodero')->name('get-list-barcode-ro');
        Route::get('/get-tujuan-pemasukan-ro', 'getTujuanRo')->name('get-tujuan-pemasukan-ro');
        Route::get('/get-data-barcode-ro', 'showdetailbarcodeRo')->name('get-data-barcode-ro');
        Route::post('/save-out-scan-ro', 'saveoutscanRo')->name('save-out-scan-ro');
        Route::post('/save-out-manual-ro', 'saveoutmanualRo')->name('save-out-manual-ro');
        Route::post('/store', 'store')->name('store-returmaterial-fabric');
        Route::get('/get-supplier-ro', 'getSuppro')->name('get-supplier-ro');
        Route::get('/approve-returmaterial', 'approveReturMaterial')->name('approve-returmaterial');
        Route::get('/barcode-ro/{id?}', 'barcodeRO')->name('barcode-ro');
        Route::get('/ro-list-barcode', 'ROListbarcode')->name('ro-list-barcode');
        Route::post('/save-ro-scan', 'saveroscan')->name('save-ro-scan');
        Route::post('/save-ro-manual', 'saveromanual')->name('save-ro-manual');
        // RO Barcode temp
        Route::get('/create-ro-barcode', 'createRoBarcode')->name('create-ro-barcode');
        Route::get('/get-grouped-ro-barcode-temp', 'getGroupedRoBarcodeTemp')->name('get-grouped-ro-barcode-temp');
        Route::get('/get-ro-barcode-temp-summary', 'getRoBarcodeTempSummary')->name('get-ro-barcode-temp-summary');
        Route::get('/get-detail-group-ro-barcode-temp', 'getDetailGroupRoBarcodeTemp')->name('get-detail-group-ro-barcode-temp');
        Route::post('/insert-ro-barcode-temp', 'insertRoBarcodeTemp')->name('insert-ro-barcode-temp');
        Route::post('/update-ro-barcode-qty', 'updateRoBarcodeQty')->name('update-ro-barcode-qty');
        Route::post('/update-ro-barcode-qty-all', 'updateRoBarcodeQtyAll')->name('update-ro-barcode-qty-all');
        Route::post('/upload-ro-barcode-temp', 'uploadRoBarcodeTemp')->name('upload-ro-barcode-temp');
        Route::get('/download-template-ro-bc', 'downloadTemplateRoBc')->name('download-template-ro-bc');
        Route::post('/delete-ro-barcode-temp', 'deleteRoBarcodeTemp')->name('delete-ro-barcode-temp');
        Route::post('/delete-ro-barcode-temp-group', 'deleteGroupRoBarcodeTemp')->name('delete-ro-barcode-temp-group');
        Route::post('/clear-ro-barcode-temp', 'clearRoBarcodeTemp')->name('clear-ro-barcode-temp');
        Route::post('/store-ro-barcode', 'storeRoBarcode')->name('store-ro-barcode');
        Route::post('/cancel-ro', 'cancelReturMaterial')->name('cancel-ro-barcode');
        Route::get('/edit-ro/{id?}', 'editRoBarcode')->name('edit-ro-barcode');
        Route::post('/update-ro-barcode', 'updateRoBarcode')->name('update-ro-barcode');
    });

    //Retur Penerimaan
    Route::controller(ReturInMaterialController::class)->prefix("retur-inmaterial")->middleware('retur-inmaterial')->group(function () {
        Route::get('/', 'index')->name('retur-inmaterial');
        Route::get('/create', 'create')->name('create-retur-inmaterial');
        Route::get('/edit/{id?}', 'editRetur')->name('edit-retur-inmaterial');
        Route::get('/get-no-bppb', 'getNobppb')->name('get-no-bppb');
        Route::get('/get-tujuan-pemasukan', 'getTujuan')->name('get-tujuan-pemasukan');
        Route::get('/get-supplier-ri', 'getSuppri')->name('get-supplier-ri');
        Route::get('/get-list-bppb', 'getListBppb')->name('get-list-bppb');
        Route::get('/get-list-bppb-edit', 'getListBppbEdit')->name('get-list-bppb-edit');
        Route::post('/store', 'store')->name('store-retur-inmaterial-fabric');
        Route::post('/update', 'updateRetur')->name('update-retur-inmaterial-fabric');
        Route::post('/store-new', 'storeNew')->name('store-retur-inmaterial-fabric-new');
        Route::get('/lokasi-retur-material/{id?}', 'lokreturmaterial')->name('lokasi-retur-inmaterial');
        Route::post('/save-lokasi-retur', 'savelokasiretur')->name('save-lokasi-retur');
        Route::get('/upload-lokasi-retur/{id?}', 'UploadLokasiRetur')->name('upload-lokasi-retur');
        Route::post('/save-upload-lokasi-retur', 'saveuploadlokasirtr')->name('save-upload-lokasi-retur');
        Route::get('/approve-material-retur', 'approvematerialretur')->name('approve-material-retur');
        Route::get('/create-ri-cutting', 'createricutting')->name('create-retur-inmaterial-cutting');
        Route::get('/get-no-bppb-cutting', 'getNobppbCutting')->name('get-no-bppb-cutting');
        Route::get('/get-list-barcode-out', 'getListbarcodeout')->name('get-list-barcode-out');
        Route::get('/get-data-barcode-out', 'showdetailbarcodeout')->name('get-data-barcode-out');
        Route::post('/save-barcode-ri-scan', 'savebarcoderiscan')->name('save-barcode-ri-scan');
        Route::get('/delete-scanri-temp', 'deletescanritemp')->name('delete-scanri-temp');
        Route::get('/create-ri-barcode', 'createribarcode')->name('create-retur-inmaterial-barcode');
        Route::post('/save-barcode-ri-temp', 'saveBarcodeRiTemp')->name('save-barcode-ri-temp');
        Route::get('/download-template-barcode-ri', 'downloadTemplateBarcodeRi')->name('download-template-barcode-ri');
        Route::post('/upload-barcode-ri-temp', 'uploadBarcodeRiTemp')->name('upload-barcode-ri-temp');
        Route::get('/get-grouped-barcode-ri-temp', 'getGroupedBarcodeRiTemp')->name('get-grouped-barcode-ri-temp');
        Route::get('/get-detail-group-barcode-ri-temp', 'getDetailGroupBarcodeRiTemp')->name('get-detail-group-barcode-ri-temp');
        Route::get('/get-supplier-barcode-ri-temp', 'getSupplierBarcodeRiTemp')->name('get-supplier-barcode-ri-temp');
        Route::post('/update-barcode-ri-temp-qty', 'updateBarcodeRiTempQty')->name('update-barcode-ri-temp-qty');
        Route::post('/update-barcode-ri-temp-qty-all', 'updateBarcodeRiTempQtyAll')->name('update-barcode-ri-temp-qty-all');
        Route::post('/delete-barcode-ri-temp-row', 'deleteBarcodeRiTempRow')->name('delete-barcode-ri-temp-row');
        Route::post('/delete-barcode-ri-temp-group', 'deleteBarcodeRiTempGroup')->name('delete-barcode-ri-temp-group');
        Route::post('/clear-barcode-ri-temp', 'clearBarcodeRiTemp')->name('clear-barcode-ri-temp');
        Route::get('/edit-ri-barcode/{id?}', 'editRiBarcode')->name('edit-retur-inmaterial-barcode');
        Route::post('/update-ri-barcode', 'updateRiBarcode')->name('update-retur-inmaterial-barcode');
    });

    //qc pass
    Route::controller(QcPassController::class)->prefix("qc-pass")->middleware('qc-pass')->group(function () {
        Route::get('/', 'index')->name('qc-pass');
        Route::post('/store', 'store')->name('store-qcpass');
        Route::get('/get-data-item', 'getListItem')->name('get-data-item');
        Route::get('/get-data-item2', 'getListItem2')->name('get-data-item2');
        Route::get('/get-defect', 'getdefect')->name('get-defect');
        Route::get('/create-qcpass/{id?}', 'create')->name('create-qcpass');
        Route::post('/store-defect', 'storedefect')->name('store-defect');
        Route::post('/store-qcdet-temp', 'storeQcTemp')->name('store-qcdet-temp');
        Route::post('/store-qcdet-save', 'storeQcSave')->name('store-qcdet-save');
        Route::get('/get-detail-defect', 'getDetailList')->name('get-detail-defect');
        Route::get('/get-sum-data', 'getDataSum')->name('get-sum-data');
        Route::get('/get-avg-poin', 'getavgpoin')->name('get-avg-poin');
        Route::get('/get-poin', 'getpoin')->name('get-poin');
        Route::get('/finish-data', 'finishdata')->name('finish-data');
        Route::get('/finish-data-modal', 'finishdatamodal')->name('finish-data-modal');
        Route::get('/get_data_detailqc', 'getdatadetailqc')->name('get_data_detailqc');
        Route::get('/delete-qc-temp', 'deleteqctemp')->name('delete-qc-temp');
        Route::get('/show-qcpass/{id?}', 'showdata')->name('show-qcpass');
        Route::get('/export-qcpass/{id?}', 'exportdata')->name('export-qcpass');
        Route::get('/get-no-form', 'getnoform')->name('get-no-form');
        Route::get('/delete-qc-det', 'deleteqcdet')->name('delete-qc-det');
    });

    //laporan detail pemasukan
    Route::controller(LapDetPemasukanController::class)->prefix("lap_det_pemasukan")->middleware('warehouse')->group(function () {
        Route::get('/', 'index')->name('lap-det-pemasukan');
        // export excel
        Route::get('/export_excel_pemasukan', 'export_excel_pemasukan')->name('export_excel_pemasukan');
        // Route::get('/export', 'export')->name('export');
    });

    //laporan detail pemasukan roll
    Route::controller(LapDetPemasukanRollController::class)->prefix("lap_det_pemasukanroll")->middleware('warehouse')->group(function () {
        Route::get('/', 'index')->name('lap-det-pemasukanroll');
        Route::get('/export_excel_pemasukanroll', 'export_excel_roll')->name('export_excel_pemasukanroll');
    });

    //laporan detail pengeluaran
    Route::controller(LapDetPengeluaranController::class)->prefix("lap_det_pengeluaran")->middleware('warehouse')->group(function () {
        Route::get('/', 'index')->name('lap-det-pengeluaran');
        Route::get('/export_excel_pengeluaran', 'export_excel_pengeluaran')->name('export_excel_pengeluaran');
    });

    //laporan detail pengeluaran roll
    Route::controller(LapDetPengeluaranRollController::class)->prefix("lap_det_pengeluaranroll")->middleware('warehouse')->group(function () {
        Route::get('/', 'index')->name('lap-det-pengeluaranroll');
        Route::get('/export_excel_pengeluaranroll', 'export_excel_roll')->name('export_excel_pengeluaranroll');
    });

    //laporan mutasi global
    Route::controller(LapMutasiGlobalController::class)->prefix("lap-mutasi-global")->middleware('warehouse')->group(function () {
        Route::get('/', 'index')->name('lap-mutasi-global');
        // export excel
        Route::get('/export_excel_mut_global', 'export_excel_mut_global')->name('export_excel_mut_global');
        // Route::get('/export', 'export')->name('export');
    });

    //laporan mutasi detail
    Route::controller(LapMutasiDetailController::class)->prefix("lap-mutasi-detail")->middleware('warehouse')->group(function () {
        Route::get('/', 'index')->name('lap-mutasi-detail');
        // export excel
        Route::get('/export_excel_mut_detail', 'export_excel_mut_detail')->name('export_excel_mut_detail');
        // Route::get('/export', 'export')->name('export');
    });

    //laporan mutasi barcode
    Route::controller(LapMutasiBarcodeController::class)->prefix("lap-mutasi-barcode")->middleware('warehouse')->group(function () {
        Route::get('/', 'index')->name('lap-mutasi-barcode');
        Route::post('/copy_saldo_mutasi_barcode', 'CopySaldo')->name('copy-saldo-mutasi-barcode');
        // export excel
        Route::get('/export_excel_mut_barcode', 'export_excel_mut_barcode')->name('export_excel_mut_barcode');
        // Route::get('/export', 'export')->name('export');
    });

    //rekonsiliasi mutasi (akses terbatas, daftar user di RekonsiliasiMutasiController::ALLOWED_USERNAMES)
    Route::controller(RekonsiliasiMutasiController::class)->prefix("rekonsiliasi-mutasi")->middleware('warehouse')->group(function () {
        Route::get('/', 'index')->name('rekonsiliasi-mutasi');
        Route::get('/hitung', 'hitung')->name('rekonsiliasi-mutasi-hitung');
        Route::get('/status', 'status')->name('rekonsiliasi-mutasi-status');
        Route::get('/hasil', 'hasil')->name('rekonsiliasi-mutasi-hasil');
    });

    //print barcode roll per rak
    Route::controller(BarcodeRakController::class)->prefix("barcode-rak")->middleware('warehouse')->group(function () {
        Route::get('/', 'index')->name('barcode-rak');
        Route::get('/detail', 'detail')->name('barcode-rak-detail');
        Route::get('/pdf', 'pdf')->name('barcode-rak-pdf');
    });

    //konfirmasi penerimaan
    Route::controller(KonfPemasukanController::class)->prefix("konfirmasi-pemasukan")->middleware('warehouse')->group(function () {
        Route::get('/', 'index')->name('konfirmasi-pemasukan');
        Route::get('/approve-material-all', 'approvematerialall')->name('approve-material-all');
        Route::get('/get-data-penerimaan', 'getdatapenerimaan')->name('get-data-penerimaan');
    });

    //konfirmasi pengeluaran
    Route::controller(KonfPengeluaranController::class)->prefix("konfirmasi-pengeluaran")->middleware('warehouse')->group(function () {
        Route::get('/', 'index')->name('konfirmasi-pengeluaran');
        Route::get('/approve-pengeluaran-all', 'approvepengeluaranall')->name('approve-pengeluaran-all');
        Route::get('/get-data-pengeluaran', 'getdatapengeluaran')->name('get-data-pengeluaran');
    });

    //transfer memo
    Route::controller(TransferMemoController::class)->prefix("transfer-memo")->middleware('marketing')->group(function () {
        Route::get('/approve-transfer-memo', 'ApproveTransferMemo')->name('approve-transfer-memo');
        Route::get('/get-detail-transfer-memo/{id?}', 'DetailTransferMemo')->name('get-detail-transfer-memo');
        Route::post('/update-transfer-memo-approve', 'UpdateTransferMemoApprove')->name('update-transfer-memo-approve');
        Route::post('/update-transfer-memo-cancel', 'UpdateTransferMemoCancel')->name('update-transfer-memo-cancel');
        Route::get('/', 'index')->name('transfer-memo-to-exim');
        Route::get('/create', 'create')->name('create-transfer-memo');
        Route::post('/store', 'store')->name('save-transfer-memo');
        Route::get('/cancel-transfer-memo', 'canceltransfer')->name('cancel-transfer-memo');
    });

    //transfer bpb
    Route::controller(TransferBpbController::class)->prefix("transfer-bpb")->middleware('warehouse')->group(function () {
        Route::get('/', 'index')->name('transfer-bpb');
        Route::get('/create', 'create')->name('create-transfer-bpb');
        Route::post('/store', 'store')->name('save-transferbpb');
        Route::get('/cancel-transfer', 'canceltransfer')->name('cancel-transfer');
    });

    //maintain bpb
    Route::controller(MaintainBpbController::class)->prefix("maintain-bpb")->middleware('warehouse')->group(function () {
        Route::get('/', 'index')->name('maintain-bpb');
        Route::get('/create', 'create')->name('create-maintain-bpb');
        Route::post('/store', 'store')->name('save-maintainbpb');
        Route::get('/detail', 'detailmodal')->name('maintain-bpb-detail');
        Route::get('/cancel-maintain', 'cancelmaintain')->name('cancel-maintain');
    });

    // Panduan Warehouse
    Route::controller(PanduanWarehouseController::class)->prefix("panduan-warehouse")->middleware('warehouse')->group(function () {
        Route::get('/', 'index')->name('panduan-warehouse');
        Route::get('/export-pdf', 'exportPdf')->name('export-panduan-warehouse');
    });

    //FG Stock
    // Master Lokasi FG Stock
    Route::controller(FGStokMasterController::class)->prefix("master-lokasi-fg-stock")->middleware('fg-stock')->group(function () {
        Route::get('/', 'index')->name('master-lokasi-fg-stock');
        Route::post('/store', 'store')->name('store-lokasi-fg-stock');
        Route::get('/master_sumber_penerimaan', 'master_sumber_penerimaan')->name('master-sumber-penerimaan');
        Route::post('/store_master_sumber_penerimaan', 'store_master_sumber_penerimaan')->name('store-master-sumber-penerimaan');
        Route::get('/master_tujuan_pengeluaran', 'master_tujuan_pengeluaran')->name('master-tujuan-pengeluaran');
        Route::post('/store_master_tujuan_pengeluaran', 'store_master_tujuan_pengeluaran')->name('store-master-tujuan-pengeluaran');
        // Route::put('/update/{id?}', 'update')->name('update-master-part');
        // Route::delete('/destroy/{id?}', 'destroy')->name('destroy-master-part');
    });

    Route::controller(FGStokBPBController::class)->prefix("bpb-fg-stock")->middleware('fg-stock')->group(function () {
        Route::get('/', 'index')->name('bpb-fg-stock');
        Route::post('/store', 'store')->name('store-bpb-fg-stock');
        Route::get('/create', 'create')->name('create-bpb-fg-stock');
        Route::get('/getbuyer', 'getbuyer')->name('getbuyer');
        Route::get('/getno_ws', 'getno_ws')->name('getno_ws');
        Route::get('/getcolor', 'getcolor')->name('getcolor');
        Route::get('/getsize', 'getsize')->name('getsize');
        Route::get('/getproduct', 'getproduct')->name('getproduct');
        Route::post('/store_tmp', 'store_tmp')->name('store_tmp');
        Route::get('/show_tmp', 'show_tmp')->name('show_tmp');
        Route::post('/undo', 'undo')->name('undo');
        Route::get('/show_lok', 'show_lok')->name('show_lok');
        Route::get('/getdet_carton', 'getdet_carton')->name('getdet_carton');
        Route::get('/export_excel_bpb_fg_stok', 'export_excel_bpb_fg_stok')->name('export_excel_bpb_fg_stok');
        Route::post('/hapus_data_temp_bpb_fg_stok', 'hapus_data_temp_bpb_fg_stok')->name('hapus-data-temp-bpb-fg-stok');
    });

    Route::controller(FGStokScanBPBController::class)->prefix("bpb-fg-stock-scan")->middleware('fg-stock')->group(function () {
        Route::get('/', 'index')->name('bpb-fg-stock-scan');
        Route::post('/store', 'store')->name('store-bpb-fg-stock-scan');
        Route::get('/getDataBarcode', 'getDataBarcode')->name('get-data-barcode-bpb-fg-stock-scan');
        Route::get('/getDataDetail', 'getDataDetail')->name('get-data-detail-bpb-fg-stock-scan');
        Route::get('/export_excel_bpb_fg_stok_scan', 'export_excel_bpb_fg_stok_scan')->name('export_excel_bpb_fg_stok_scan');
    });

    Route::controller(FGStokLokasiScanBPBController::class)->prefix("bpb-fg-stock-lokasi-scan")->middleware('fg-stock')->group(function () {
        Route::get('/', 'index')->name('bpb-fg-stock-lokasi-scan');
        Route::get('/create', 'create')->name('create-bpb-fg-stock-lokasi-scan');
        Route::post('/store', 'store')->name('store-bpb-fg-stock-lokasi-scan');
        Route::get('/getDataStockScan', 'getDataStockScan')->name('get-data-stok-scan-bpb-fg-stock-lokasi-scan');
        Route::get('/export_excel_bpb_fg_stok_lokasi_scan', 'export_excel_bpb_fg_stok_lokasi_scan')->name('export_excel_bpb_fg_stok_lokasi_scan');
    });

    Route::controller(FGStokPenerimaanPackingController::class)->prefix("bpb-fg-stok-penerimaan-packing")->middleware('fg-stock')->group(function () {
        Route::get('/', 'index')->name('bpb-fg-stok-penerimaan-packing');
        Route::get('/create', 'create')->name('create-bpb-fg-stok-penerimaan-packing');
        Route::post('/store', 'store')->name('store-bpb-fg-stok-penerimaan-packing');
        Route::get('/getNoTransaksi', 'getNoTransaksi')->name('get-no-transaksi-bpb-fg-stok-penerimaan-packing');
        Route::get('/getNoKarton', 'getNoKarton')->name('get-no-karton-bpb-fg-stok-penerimaan-packing');
        Route::get('/getDetailBarang', 'getDetailBarang')->name('get-detail-barang-bpb-fg-stok-penerimaan-packing');
        Route::get('/export_excel_bpb_fg_stok_penerimaan_packing', 'export_excel_bpb_fg_stok_penerimaan_packing')->name('export_excel_bpb_fg_stok_penerimaan_packing');
    });

    Route::controller(FGStokBPPBController::class)->prefix("bppb-fg-stock")->middleware('fg-stock')->group(function () {
        Route::get('/', 'index')->name('bppb-fg-stock');
        Route::post('/store', 'store')->name('store-bppb-fg-stock');
        Route::get('/create', 'create')->name('create-bppb-fg-stock');
        Route::get('/getws', 'getws')->name('getws');
        Route::get('/show_det', 'show_det')->name('show_det');
        Route::get('/getstok', 'getstok')->name('getstok-bppb-fg-stock');
        Route::get('/export_excel_bppb_fg_stok', 'export_excel_bppb_fg_stok')->name('export_excel_bppb_fg_stok');
    });

    Route::controller(FGStokLaporanController::class)->prefix("laporan-fg-stock")->middleware('fg-stock')->group(function () {
        Route::get('/', 'index')->name('laporan-fg-stock');
        Route::get('/get-data-penerimaan', 'getDataPenerimaan')->name('get-data-penerimaan-laporan-fg-stock');
        Route::get('/export-penerimaan', 'exportPenerimaan')->name('export-penerimaan-laporan-fg-stock');
        Route::get('/export_excel_mutasi_fg_stok', 'export_excel_mutasi_fg_stok')->name('export_excel_mutasi_fg_stok');
        Route::get('/rep_mutasi_fg_stock', 'rep_mutasi_fg_stock')->name('rep_mutasi_fg_stock');
        Route::post('/export_excel_mutasi_fg_stock', 'export_excel_mutasi_fg_stock')->name('export_excel_mutasi_fg_stock');
        Route::get('/rep_mutasi_global_fg_stock', 'rep_mutasi_global_fg_stock')->name('rep_mutasi_global_fg_stock');
        Route::get('/export_excel_rep_mutasi_global_fg_stock', 'export_excel_rep_mutasi_global_fg_stock')->name('export_excel_rep_mutasi_global_fg_stock');
        Route::get('/report_mutasi_barang_jadi', 'report_mutasi_barang_jadi')->name('report_mutasi_barang_jadi');

    });

    Route::controller(FGStokOpnameController::class)->prefix("opname-fg-stock")->middleware('fg-stock')->group(function () {
        Route::get('/', 'index')->name('opname-fg-stock');
        Route::get('/create', 'create')->name('create-opname-fg-stock');
        Route::get('/print-qr', 'printQr')->name('print-qr-opname-fg-stock');
        Route::get('/get-master-carton', 'getMasterCarton')->name('get-master-carton-opname-fg-stock');
        Route::post('/store-master-carton', 'storeMasterCarton')->name('store-master-carton-opname-fg-stock');
        Route::get('/get-master-pallet', 'getMasterPallet')->name('get-master-pallet-opname-fg-stock');
        Route::post('/store-master-pallet', 'storeMasterPallet')->name('store-master-pallet-opname-fg-stock');
        Route::get('/get-buyer', 'getBuyer')->name('get-buyer-opname-fg-stock');
        Route::get('/get-ws', 'getWs')->name('get-ws-opname-fg-stock');
        Route::get('/get-buyer-by-ws', 'getBuyerByWs')->name('get-buyer-by-ws-opname-fg-stock');
        Route::get('/get-buyer-ws', 'getBuyerWs')->name('get-buyer-ws-opname-fg-stock');
        Route::get('/get-style', 'getStyle')->name('get-style-opname-fg-stock');
        Route::get('/get-dest', 'getDest')->name('get-dest-opname-fg-stock');
        Route::get('/get-color', 'getColor')->name('get-color-opname-fg-stock');
        Route::get('/get-size', 'getSize')->name('get-size-opname-fg-stock');
        Route::get('/get-grade', 'getGrade')->name('get-grade-opname-fg-stock');
        Route::post('/store-header', 'storeOpnameHeader')->name('store-opname-header-fg-stock');
        Route::get('/get-header', 'getOpnameHeader')->name('get-opname-header-fg-stock');
        Route::post('/store', 'storeOpname')->name('store-opname-fg-stock');
        Route::post('/cancel-item', 'cancelOpnameItem')->name('cancel-opname-item-fg-stock');
        Route::post('/update-item', 'updateOpnameItem')->name('update-opname-item-fg-stock');
        Route::post('/update-carton-pallet', 'updateCartonPallet')->name('update-carton-pallet-opname-fg-stock');
        Route::get('/get-opname-items', 'getOpnameItems')->name('get-opname-items-fg-stock');
        Route::get('/get-carton-list', 'getCartonList')->name('get-carton-list-opname-fg-stock');
        Route::post('/store-carton-header', 'storeCartonHeader')->name('store-carton-header-opname-fg-stock');
        Route::post('/hapus-carton', 'hapusCarton')->name('hapus-carton-opname-fg-stock');
        Route::post('/finish', 'finishOpname')->name('finish-opname-fg-stock');
        Route::post('/finish-carton', 'finishOpnameCarton')->name('finish-carton-opname-fg-stock');
        Route::post('/change-carton-status', 'changeCartonStatus')->name('change-carton-status-opname-fg-stock');
        Route::post('/reopen-carton', 'reopenCarton')->name('reopen-carton-opname-fg-stock');
        Route::get('/export-excel', 'exportExcel')->name('export-excel-opname-fg-stock');
        Route::get('/dashboard', 'dashboardAnalytics')->name('dashboard-analytics-opname-fg-stock');
        Route::get('/dashboard/opname-list', 'getOpnameList')->name('get-opname-list-opname-fg-stock');
        Route::get('/dashboard/summary', 'getSummary')->name('get-summary-opname-fg-stock');
        Route::get('/dashboard/chart-grade', 'getChartGrade')->name('get-chart-grade-opname-fg-stock');
        Route::get('/dashboard/chart-buyer', 'getChartBuyer')->name('get-chart-buyer-opname-fg-stock');
        Route::get('/dashboard/master-data', 'getMasterData')->name('get-master-data-opname-fg-stock');
        Route::get('/dashboard/warehouse-map', 'getWarehouseMap')->name('get-warehouse-map-opname-fg-stock');
        Route::get('/dashboard/warehouse-filter-options', 'getWarehouseFilterOptions')->name('get-warehouse-filter-options-opname-fg-stock');
        Route::get('/dashboard/pallet-detail', 'getPalletDetail')->name('get-pallet-detail-opname-fg-stock');
    });

    Route::controller(FGStokCekQrCartonController::class)->prefix("cek-qr-carton-fg-stock")->middleware('fg-stock')->group(function () {
        Route::get('/', 'index')->name('cek-qr-carton-opname-fg-stock');
        Route::get('/get-data', 'getData')->name('get-cek-qr-carton-opname-fg-stock');
    });

    Route::controller(FGStokOpnameCartonController::class)->prefix("opname-carton-fg-stock")->middleware('fg-stock')->group(function () {
        Route::get('/', 'index')->name('opname-carton-fg-stock');
        Route::post('/store-header', 'storeHeader')->name('store-header-opname-carton-fg-stock');
        Route::get('/create', 'create')->name('create-opname-carton-fg-stock');
        Route::get('/cek-pallet', 'cekPallet')->name('cek-pallet-opname-carton-fg-stock');
        Route::get('/get-carton', 'getCarton')->name('get-carton-opname-carton-fg-stock');
        Route::post('/store', 'store')->name('store-opname-carton-fg-stock');
        Route::get('/scanned-list', 'getScannedList')->name('scanned-list-opname-carton-fg-stock');
        Route::get('/detail-carton', 'detailCarton')->name('detail-carton-opname-carton-fg-stock');
        Route::post('/cancel-carton', 'cancelCarton')->name('cancel-carton-opname-carton-fg-stock');
        Route::post('/finish', 'finish')->name('finish-opname-carton-fg-stock');
        Route::get('/export-excel', 'exportExcel')->name('export-excel-opname-carton-fg-stock');
        Route::get('/dashboard', 'dashboard')->name('dashboard-opname-carton-fg-stock');
        Route::get('/dashboard/data', 'dashboardData')->name('dashboard-data-opname-carton-fg-stock');
    });

    Route::controller(FGStokMutasiController::class)->prefix("mutasi-fg-stock")->middleware('fg-stock')->group(function () {
        Route::get('/', 'index')->name('mutasi-fg-stock');
        Route::post('/store', 'store')->name('store-mutasi-fg-stock');
        Route::get('/create', 'create')->name('create-mutasi-fg-stock');
        Route::get('/getno_karton_asal', 'getno_karton_asal')->name('getno-karton-asal-fg-stock');
        Route::get('/show_det_mutasi', 'show_det_mutasi')->name('show_det-fg-stock');
        Route::get('/export_excel_mutasi_int_fg_stok', 'export_excel_mutasi_int_fg_stok')->name('export_excel_mutasi_int_fg_stok');
    });

    // Panduan FG Stock
    Route::controller(PanduanFGStockController::class)->prefix("panduan-fg-stock")->middleware('fg-stock')->group(function () {
        Route::get('/', 'index')->name('panduan-fg-stock');
        Route::get('/export-pdf', 'exportPdf')->name('export-panduan-fg-stock');
    });

    // Packing
    // Dashboard
    Route::controller(PackingDashboardController::class)->middleware('packing')->group(function () {
        Route::get('/dashboard_packing', 'dashboard_packing')->name('dashboard-packing');
        Route::get('/show_tot_dash_packing', 'show_tot_dash_packing')->name('show_tot_dash_packing');
    });

    // Transfer Garment
    Route::controller(PackingTransferGarmentController::class)->prefix("transfer-garment-packing")->middleware('packing')->group(function () {
        Route::get('/', 'index')->name('transfer-garment');
        Route::get('/create', 'create')->name('create-transfer-garment');
        Route::get('/get_po', 'get_po')->name('get_po');
        Route::get('/get_line_by_po', 'get_line_by_po')->name('get_line_by_po');
        Route::get('/get_garment', 'get_garment')->name('get_garment');
        Route::post('/store_tmp_trf_garment', 'store_tmp_trf_garment')->name('store_tmp_trf_garment');
        Route::get('/show_tmp_trf_garment', 'show_tmp_trf_garment')->name('show_tmp_trf_garment');
        Route::post('/hapus_tmp_trf_garment', 'hapus_tmp_trf_garment')->name('hapus_tmp_trf_garment');
        Route::post('/store', 'store')->name('store_trf_garment');
        Route::post('/undo', 'undo')->name('undo-trf-garment');
        Route::post('/reset', 'reset')->name('reset-trf-garment');
        Route::get('/create_transfer_garment_temporary', 'create_transfer_garment_temporary')->name('create-transfer-garment-temporary');
        Route::get('/get_garment_temporary', 'get_garment_temporary')->name('get_garment_temporary');
        Route::get('/export_excel_trf_garment', 'export_excel_trf_garment')->name('export_excel_trf_garment');
        Route::post('/store_tmp_trf_garment_temporary', 'store_tmp_trf_garment_temporary')->name('store_tmp_trf_garment_temporary');
        Route::get('/show_tmp_trf_garment_temporary', 'show_tmp_trf_garment_temporary')->name('show_tmp_trf_garment_temporary');
        Route::post('/hapus_tmp_trf_garment_temporary', 'hapus_tmp_trf_garment_temporary')->name('hapus_tmp_trf_garment_temporary');
        Route::post('/store_trf_garment_temporary', 'store_trf_garment_temporary')->name('store_trf_garment_temporary');
        Route::post('/undo_trf_garment_temporary', 'undo_trf_garment_temporary')->name('undo_trf_garment_temporary');
        Route::post('/reset_trf_garment_temporary', 'reset_trf_garment_temporary')->name('reset_trf_garment_temporary');
        Route::get('/stok_temporary_transfer_garment', 'stok_temporary_transfer_garment')->name('stok-temporary-transfer-garment');
        Route::get('/get_stok_temporary_count', 'get_stok_temporary_count')->name('get_stok_temporary_count');
        Route::get('/export_excel_stok_temporary', 'export_excel_stok_temporary')->name('export_excel_stok_temporary');
        Route::post('/get_ws_trf_garment_temporary', 'get_ws_trf_garment_temporary')->name('get_ws_trf_garment_temporary');
        Route::post('/get_color_trf_garment_temporary', 'get_color_trf_garment_temporary')->name('get_color_trf_garment_temporary');
        Route::post('/get_size_trf_garment_temporary', 'get_size_trf_garment_temporary')->name('get_size_trf_garment_temporary');
        Route::post('/get_qty_trf_garment_temporary', 'get_qty_trf_garment_temporary')->name('get_qty_trf_garment_temporary');
    });

    // Packing In
    Route::controller(PackingPackingInController::class)->prefix("packing-in-packing")->middleware('packing')->group(function () {
        Route::get('/', 'index')->name('packing-in');
        Route::get('/show_preview_packing_in', 'show_preview_packing_in')->name('show_preview_packing_in');
        Route::post('/store', 'store')->name('store-packing-packing-in');
        Route::get('/export_excel_packing_in', 'export_excel_packing_in')->name('export_excel_packing_in');
    });

    // Packing Central Switching
    Route::controller(PackingCentralSwitchingController::class)->prefix("packing-central-switching")->middleware('packing')->group(function () {
        Route::get('/', 'index')->name('packing_central_switching');
        Route::get('/getData', 'getData')->name('getData_packing_central_switching');
        Route::get('/getDataAsalPo', 'getDataAsalPo')->name('getDataAsalPo_packing_central_switching');
        Route::get('/getDataTujuanPo', 'getDataTujuanPo')->name('getDataTujuanPo_packing_central_switching');
        Route::get('/preview', 'preview')->name('preview_packing_central_switching');
        Route::post('/store', 'store')->name('store_packing_central_switching');
        Route::get('/export_excel_packing_central_switching', 'export_excel_packing_central_switching')->name('export_excel_packing_central_switching');

        Route::get('/summary-wip-po', 'summaryWipPo')->name('summary_wip_po_packing_central_switching');
        Route::get('/detail-transaksi', 'detailTransaksi')->name('detail_transaksi_packing_central_switching');
        Route::get('/export-detail-transaksi', 'export_detail_transaksi_packing_central_switching')->name('export_detail_transaksi_packing_central_switching');
        Route::get('/summary-wip-po-fg-in', 'summaryWipPoFgIn')->name('summary_wip_po_fg_in_packing_central_switching');
        Route::get('/detail-transaksi-wip', 'detailTransaksiWip')->name('detail_transaksi_wip_packing_central_switching');
        Route::get('/export-detail-transaksi-wip', 'export_detail_transaksi_wip_packing_central_switching')->name('export_detail_transaksi_wip_packing_central_switching');
    });

    // Packing Out
    Route::controller(PackingPackingOutController::class)->prefix("packing-out-packing")->middleware('packing')->group(function () {
        Route::get('/', 'index')->name('packing-out');
        // Route::get('/create', 'create')->name('create-packing-out');
        Route::get('/getno_carton', 'getno_carton')->name('getno_carton');
        Route::get('/getpo', 'getpo')->name('getpo');
        Route::get('/packing_out_show_summary', 'packing_out_show_summary')->name('packing_out_show_summary');
        Route::get('/packing_out_show_tot_input', 'packing_out_show_tot_input')->name('packing_out_show_tot_input');
        Route::get('/packing_out_show_history', 'packing_out_show_history')->name('packing_out_show_history');
        Route::post('/store', 'store')->name('store_packing_out');
        Route::get('/export_excel_packing_out', 'export_excel_packing_out')->name('export_excel_packing_out');
        Route::post('/packing_out_hapus_history', 'packing_out_hapus_history')->name('packing_out_hapus_history');
        Route::get('/packing_out_tot_barcode', 'packing_out_tot_barcode')->name('packing_out_tot_barcode');
        Route::get('/show_sum_max_carton', 'show_sum_max_carton')->name('show_sum_max_carton');
        Route::get('/create_packing_out_kirim_gudang_stok', 'create_packing_out_kirim_gudang_stok')->name('create_packing_out_kirim_gudang_stok');
        Route::post('/store_packing_out_kirim_gudang_stok', 'store_packing_out_kirim_gudang_stok')->name('store_packing_out_kirim_gudang_stok');
        Route::post('/getpo_packing_out_kirim_gudang_stok', 'getpo_packing_out_kirim_gudang_stok')->name('getpo_packing_out_kirim_gudang_stok');
        Route::post('/getws_packing_out_kirim_gudang_stok', 'getws_packing_out_kirim_gudang_stok')->name('getws_packing_out_kirim_gudang_stok');
        Route::post('/getstyle_packing_out_kirim_gudang_stok', 'getstyle_packing_out_kirim_gudang_stok')->name('getstyle_packing_out_kirim_gudang_stok');
        Route::post('/getcolor_packing_out_kirim_gudang_stok', 'getcolor_packing_out_kirim_gudang_stok')->name('getcolor_packing_out_kirim_gudang_stok');
        Route::post('/getsize_packing_out_kirim_gudang_stok', 'getsize_packing_out_kirim_gudang_stok')->name('getsize_packing_out_kirim_gudang_stok');
        Route::post('/getqty_packing_out_kirim_gudang_stok', 'getqty_packing_out_kirim_gudang_stok')->name('getqty_packing_out_kirim_gudang_stok');
    });

    Route::controller(PackingOutScanController::class)->prefix("packing-out-scan")->middleware('packing')->group(function () {
        Route::get('/', 'index')->name('packing-out-scan');
        Route::get('/create', 'create')->name('create-packing-out-scan');
        Route::get('/get-carton-data', 'getCartonData')->name('get-carton-data-packing-out-scan');
        Route::get('/get-saldo-po', 'getSaldoPo')->name('get-saldo-po-packing-out-scan');
        Route::post('/store', 'store')->name('store-packing-out-scan');
        Route::post('/destroy', 'destroy')->name('destroy-packing-out-scan');    
    });

    Route::controller(PackingListController::class)->prefix("packing-list")->middleware('packing')->group(function () {
        Route::get('/', 'index')->name('packing-list-karton');
        Route::get('/create', 'create')->name('create-packing-list-karton');
        Route::get('/create_repeat', 'create_repeat')->name('create-repeat-packing-list-karton');
        Route::get('/get_used_carton', 'get_used_carton')->name('get-used-carton-packing-list-karton');
        Route::get('/get_po_detail', 'get_po_detail')->name('get-po-detail-packing-list-karton');
        Route::get('/show_preview_packing_list', 'show_preview_packing_list')->name('show_preview_packing_list');
        Route::post('/store', 'store')->name('store-packing-list-karton');
    });

    Route::controller(PackingLineController::class)->prefix("packing-line")->middleware('packing')->group(function () {
        Route::get('/track-packing-output', 'trackPackingOutput')->name('track-packing-output');
        Route::post('/track-packing-output/export', 'exportPackingOutput')->name('export-packing-output');
        Route::get('/wip_packing_line', 'wip_packing_line')->name('wip_packing_line');
        Route::get('/wip_packing_line_data', 'wip_packing_line_data')->name('wip_packing_line_data');
        Route::get('/wip_packing_line_detail', 'wip_packing_line_detail')->name('wip_packing_line_detail');
        Route::get('/wip_packing_line_export', 'wip_packing_line_export')->name('wip_packing_line_export');
    });

    Route::controller(PackingSubcontController::class)->prefix("packing-subcont")->middleware('role:sewing,packing')->group(function () {
        Route::get('/packing-out-subcont', 'index')->name('sewing-out-subcont');
        Route::get('/create-packing-out-subcont', 'create')->name('create-sewing-out-subcont');
        Route::get('/get-detail-item-subcont', 'getDetailList')->name('get-detail-item-subcont');
        Route::get('/show-detail-so-subcont', 'showdetailitem')->name('show-detail-so-subcont');
        Route::post('/save-out-detail-temp', 'SaveOutDetailTemp')->name('save-out-detail-temp');
        Route::get('/delete-out-detail-temp', 'DeleteOutDetailTemp')->name('delete-out-detail-temp');
        Route::post('/store', 'store')->name('store-sewing-out-subcont');
        Route::get('/get-detail-packing-out/{id?}', 'DetailPackingOut')->name('get-detail-sewing-out');
        Route::get('/export-pl-packing-out/{id?}', 'PLPackingOut')->name('export-pl-sewing-out');

        Route::get('/approve-packing-out-subcont', 'ApprovePackingOutSubcont')->name('approve-sewing-out-subcont');
        Route::get('/save-approve-packing-out', 'SaveApprovePackingOut')->name('save-approve-sewing-out');

        Route::get('/report-packing-out-subcont', 'ReportOutSubcont')->name('report-sewing-out-subcont');
        Route::get('/export-excel-packing-subcont-out', 'ExportOutSubcont')->name('export-excel-sewing-subcont-out');

        Route::get('/packing-in-subcont', 'indexIN')->name('sewing-in-subcont');
        Route::get('/create-packing-in-subcont', 'createIN')->name('create-sewing-in-subcont');
        Route::get('/get-detail-item-in-subcont', 'getDetailListIN')->name('get-detail-item-in-subcont');
        Route::get('/get-supplier-subcont', 'getsupplierSubcont')->name('get-supplier-subcont');
        Route::get('/show-detail-po-in-subcont', 'showdetailitemIN')->name('show-detail-po-in-subcont');
        Route::post('/save-in-detail-temp', 'SaveINDetailTemp')->name('save-in-detail-temp');
        Route::post('/store-in', 'storeIN')->name('store-sewing-in-subcont');
        Route::get('/get-detail-packing-in/{id?}', 'DetailPackingIN')->name('get-detail-sewing-in');

        Route::get('/report-packing-in-subcont', 'ReportINSubcont')->name('report-sewing-in-subcont');
        Route::get('/export-excel-packing-subcont-in', 'ExportINSubcont')->name('export-excel-sewing-subcont-in');

        Route::get('/report-packing-monitoring-subcont', 'ReportMonitoringSubcont')->name('report-sewing-monitoring-subcont');
        Route::get('/export-excel-packing-subcont-monitoring', 'ExportMonitoringSubcont')->name('export-excel-sewing-subcont-monitoring');

        Route::get('/report-packing-mutasi-subcont', 'ReportMutasiSubcont')->name('report-sewing-mutasi-subcont');
        Route::get('/export-excel-packing-subcont-mutasi', 'ExportMutasiSubcont')->name('export-excel-sewing-subcont-mutasi');

        Route::get('/approve-packing-in-subcont', 'ApprovePackingInSubcont')->name('approve-sewing-in-subcont');
        Route::get('/save-approve-packing-in', 'SaveApprovePackingIn')->name('save-approve-sewing-in');
        Route::post('/cancel-packing-in-subcont', 'CancelPackingInSubcont')->name('cancel-sewing-in-subcont');
        Route::post('/cancel-packing-out-subcont', 'CancelPackingOutSubcont')->name('cancel-sewing-out-subcont');
    });

    // Sewing Out
    Route::controller(SewingOutController::class)->prefix("sewing-out")->middleware('role:sewing,packing')->group(function () {
        Route::get('/', 'index')->name('sewing-out');
        Route::get('/create', 'create')->name('create-sewing-out');
        Route::get('/get-detail-item', 'getDetailList')->name('get-detail-item-sewing-out');
        Route::get('/show-detail-so', 'showdetailitem')->name('show-detail-so-sewing-out');
        Route::post('/save-out-detail-temp', 'SaveOutDetailTemp')->name('save-out-detail-temp-sewing');
        Route::get('/delete-out-detail-temp', 'DeleteOutDetailTemp')->name('delete-out-detail-temp-sewing');
        Route::post('/store', 'store')->name('store-sewing-out');
        Route::get('/edit/{id}', 'editSewingOut')->name('edit-sewing-out');
        Route::put('/update/{id}', 'updateSewingOut')->name('update-sewing-out');
        Route::get('/detail/{id}', 'DetailSewingOut')->name('detail-sewing-out');
        Route::get('/print-pdf/{id}', 'PrintPdfSewingOut')->name('print-pdf-sewing-out');
        Route::get('/export-excel', 'ExportExcelSewingOut')->name('export-excel-sewing-out');
        Route::get('/export-excel-detail/{id}', 'ExportExcelSewingOut')->name('export-excel-sewing-out-detail');
        Route::get('/report', 'ReportSewingOut')->name('report-sewing-out');
        Route::post('/cancel', 'CancelSewingOut')->name('cancel-sewing-out');
        Route::get('/delete-det/{id}', 'DeleteSewingOutDet')->name('delete-sewing-out-det');
    });

    // Needle Check
    Route::controller(PackingNeedleCheckController::class)->prefix("packing-needle-check")->middleware('packing')->group(function () {
        Route::get('/', 'index')->name('needle-check');
        Route::get('/create', 'create')->name('create-needle-check');
        Route::post('/store_packing_needle', 'store_packing_needle')->name('store_packing_needle');
        Route::get('/packing_needle_check_show_summary', 'packing_needle_check_show_summary')->name('packing_needle_check_show_summary');
        Route::get('/packing_needle_check_show_history', 'packing_needle_check_show_history')->name('packing_needle_check_show_history');
        Route::get('/packing_needle_check_show_tot_input', 'packing_needle_check_show_tot_input')->name('packing_needle_check_show_tot_input');
        Route::post('/packing_needle_check_hapus_history', 'packing_needle_check_hapus_history')->name('packing_needle_check_hapus_history');
        Route::get('/export_excel_packing_needle_check', 'export_excel_packing_needle_check')->name('export_excel_packing_needle_check');
    });

    // Master Karton
    Route::controller(PackingMasterKartonController::class)->prefix("packing-master-karton")->middleware('packing')->group(function () {
        // Route::get('/', 'index')->name('master-karton');
        Route::post('/store', 'store')->name('store-tambah-karton');
        Route::get('/show_tot', 'show_tot')->name('show_tot');
        Route::get('/show_detail_karton', 'show_detail_karton')->name('show_detail_karton');
        Route::get('/getno_carton_hapus', 'getno_carton_hapus')->name('getno_carton_hapus');
        Route::get('/list_data_no_carton', 'list_data_no_carton')->name('list_data_no_carton');
        // Route::post('/hapus_master_karton_det', 'hapus_master_karton_det')->name('hapus_master_karton_det');
        Route::get('/getno_carton_tambah', 'getno_carton_tambah')->name('getno_carton_tambah');
        Route::get('/getbarcode_tambah', 'getbarcode_tambah')->name('getbarcode_tambah');
        Route::get('/list_data_no_carton_tambah', 'list_data_no_carton_tambah')->name('list_data_no_carton_tambah');
        Route::post('/store_tambah_data_karton_det', 'store_tambah_data_karton_det')->name('store_tambah_data_karton_det');
        Route::get('/get_data_stok_packing_in', 'get_data_stok_packing_in')->name('get_data_stok_packing_in');
        Route::post('/simpan_short_karton', 'simpan_short_karton')->name('simpan_short_karton');
        Route::get('/export_excel_packing_master_carton', 'export_excel_packing_master_carton')->name('export_excel_packing_master_carton');
        Route::get('/show_data_upload_karton', 'show_data_upload_karton')->name('show_data_upload_karton');
        Route::get('/export_data_po_upload', 'export_data_po_upload')->name('export_data_po_upload');
        Route::post('/upload_qty_karton', 'upload_qty_karton')->name('upload_qty_karton');
        Route::post('/delete_upload_po_karton', 'delete_upload_po_karton')->name('delete_upload_po_karton');
        Route::post('/store_upload_qty_karton', 'store_upload_qty_karton')->name('store_upload_qty_karton');
        Route::get('/list_data_no_carton_hapus', 'list_data_no_carton_hapus')->name('list_data_no_carton_hapus');
        Route::post('/hapus_master_karton', 'hapus_master_karton')->name('hapus_master_karton');
        // Route::get('/show_preview_packing_in', 'show_preview_packing_in')->name('show_preview_packing_in');
        // Route::post('/store', 'store')->name('store-packing-packing-in');
    });

    // Packing List
    Route::controller(PackingPackingListController::class)->prefix("packing-packing-list")->middleware('packing')->group(function () {
        // Route::get('/', 'index')->name('packing-list');
        Route::post('/upload_packing_list', 'upload_packing_list')->name('upload-packing-list');
        Route::get('/show_det_po', 'show_det_po')->name('show_det_po');
        Route::get('/export_data_template_po_packing_list_horizontal', 'export_data_template_po_packing_list_horizontal')->name('export_data_template_po_packing_list_horizontal');
        Route::get('/export_data_template_po_packing_list_vertical', 'export_data_template_po_packing_list_vertical')->name('export_data_template_po_packing_list_vertical');
        Route::get('/show_datatable_upload_packing_list', 'show_datatable_upload_packing_list')->name('show_datatable_upload_packing_list');
        Route::post('/delete_upload_packing_list', 'delete_upload_packing_list')->name('delete_upload_packing_list');
        Route::post('/store', 'store')->name('store_upload_packing_list');
        Route::get('/getPoData', 'getPoData')->name('getPoData');
        Route::get('/show_detail_packing_list', 'show_detail_packing_list')->name('show_detail_packing_list');
        Route::get('/show_detail_packing_list_hapus', 'show_detail_packing_list_hapus')->name('show_detail_packing_list_hapus');
        Route::post('/hapus_packing_list', 'hapus_packing_list')->name('hapus_packing_list');
        Route::post('/tambah_packing_list', 'tambah_packing_list')->name('tambah_packing_list');
        Route::get('/show_datatable_upload_packing_list_tambah', 'show_datatable_upload_packing_list_tambah')->name('show_datatable_upload_packing_list_tambah');
        Route::get('/export_excel_packing_list', 'export_excel_packing_list')->name('export_excel_packing_list');
    });

    // Packing List
    Route::controller(PackingReportController::class)->prefix("packing-packing-report")->middleware('packing')->group(function () {
        Route::get('/packing_rep_packing_line_sum', 'packing_rep_packing_line_sum')->name('packing_rep_packing_line_sum');
        Route::get('/packing_rep_packing_line_sum_range', 'packing_rep_packing_line_sum_range')->name('packing_rep_packing_line_sum_range');
        Route::get('/packing_rep_packing_line_sum_buyer', 'packing_rep_packing_line_sum_buyer')->name('packing_rep_packing_line_sum_buyer');
        Route::get('/packing_rep_packing_mutasi', 'packing_rep_packing_mutasi')->name('packing_rep_packing_mutasi');
        Route::get('/packing_rep_packing_mutasi_load', 'packing_rep_packing_mutasi_load')->name('packing_rep_packing_mutasi_load');
        Route::match(['get', 'post'], '/packing_rep_packing_mutasi_wip', 'packing_rep_packing_mutasi_wip')->name('packing_rep_packing_mutasi_wip');
        Route::get('/export_excel_rep_packing_line_sum_range', 'export_excel_rep_packing_line_sum_range')->name('export_excel_rep_packing_line_sum_range');
        Route::get('/export_excel_rep_packing_line_sum_buyer', 'export_excel_rep_packing_line_sum_buyer')->name('export_excel_rep_packing_line_sum_buyer');
        Route::get('/export_excel_rep_packing_mutasi', 'export_excel_rep_packing_mutasi')->name('export_excel_rep_packing_mutasi');
        Route::get('/export_excel_rep_packing_mutasi_wip', 'export_excel_rep_packing_mutasi_wip')->name('export_excel_rep_packing_mutasi_wip');
    });

    // Panduan Packing
    Route::controller(PanduanPackingController::class)->prefix("panduan-packing")->middleware('packing')->group(function () {
        Route::get('/', 'index')->name('panduan-packing');
        Route::get('/export-pdf', 'exportPdf')->name('export-panduan-packing');
    });

    // Finish Good
    // Dashboard Finish Good
    Route::controller(FinishGoodDashboardController::class)->middleware('finishgood')->group(function () {
        Route::get('/dashboard_finish_good', 'dashboard_finish_good')->name('dashboard_finish_good');
        Route::get('/get_data_dashboard_fg_ekspedisi', 'get_data_dashboard_fg_ekspedisi')->name('get_data_dashboard_fg_ekspedisi');
        Route::get('/show_tot_dash_fg_ekspedisi', 'show_tot_dash_fg_ekspedisi')->name('show_tot_dash_fg_ekspedisi');
        Route::get('/getws_dashboard_ekspedisi', 'getws_dashboard_ekspedisi')->name('getws_dashboard_ekspedisi');
        Route::get('/getpo_dashboard_ekspedisi', 'getpo_dashboard_ekspedisi')->name('getpo_dashboard_ekspedisi');
        Route::get('/get_detail_dashboard_ekspedisi', 'get_detail_dashboard_ekspedisi')->name('get_detail_dashboard_ekspedisi');
    });

    // Master Finish Good
    Route::controller(FinishGoodMasterLokasiController::class)->prefix("finish_good_master")->middleware('finishgood')->group(function () {
        Route::get('/', 'index')->name('finish_good_master_lokasi');
        Route::post('/store', 'store')->name('store_finish_good_master_lokasi');
        Route::get('/getdata_finish_good_master_lokasi', 'getdata_finish_good_master_lokasi')->name('getdata_finish_good_master_lokasi');
        Route::post('/edit_finish_good_master_lokasi', 'edit_finish_good_master_lokasi')->name('edit_finish_good_master_lokasi');
    });

    // Alokasi Karton
    Route::controller(FinishGoodAlokasiKartonController::class)->prefix("finish_good_alokasi_karton")->middleware('finishgood')->group(function () {
        Route::get('/', 'index')->name('finish_good_alokasi_karton');
        Route::get('/getdata_lokasi_alokasi', 'getdata_lokasi_alokasi')->name('getdata_lokasi_alokasi');
        Route::get('/getno_carton_alokasi', 'getno_carton_alokasi')->name('getno_carton_alokasi');
        Route::get('/show_preview_detail_alokasi', 'show_preview_detail_alokasi')->name('show_preview_detail_alokasi');
        Route::post('/insert_tmp_alokasi_karton', 'insert_tmp_alokasi_karton')->name('insert_tmp_alokasi_karton');
        Route::post('/alokasi_hapus_tmp', 'alokasi_hapus_tmp')->name('alokasi_hapus_tmp');
        Route::post('/delete_tmp_all_alokasi_karton', 'delete_tmp_all_alokasi_karton')->name('delete_tmp_all_alokasi_karton');
        Route::post('/store', 'store')->name('store_karton_alokasi');
        Route::get('/export_excel_fg_alokasi', 'export_excel_fg_alokasi')->name('export_excel_fg_alokasi');
    });

    // Penerimaan Finish Good
    // Route::controller(FinishGoodPenerimaanController::class)->prefix("finish_good_penerimaan")->middleware('finishgood')->group(function () {
    //     Route::get('/', 'index')->name('finish_good_penerimaan');
    //     Route::get('/fg_in_getno_carton', 'fg_in_getno_carton')->name('fg_in_getno_carton');
    //     Route::get('/search_po', 'search_po')->name('fg_in_search_po');
    //     Route::get('/show_preview_fg_in', 'show_preview_fg_in')->name('show_preview_fg_in');
    //     Route::get('/create', 'create')->name('create_penerimaan_finish_good');
    //     Route::post('/check_fg_in', 'check_fg_in')->name('check-fg-in');
    //     Route::post('/store', 'store')->name('store-fg-in');
    //     Route::get('/export_excel_fg_in_list', 'export_excel_fg_in_list')->name('export_excel_fg_in_list');
    //     Route::get('/export_excel_fg_in_summary', 'export_excel_fg_in_summary')->name('export_excel_fg_in_summary');
    // });

    // Pemasukan Barang Jadi SO
    Route::controller(PemasukanBarangJadiSoController::class)->prefix("pemasukan_barang_jadi_so")->middleware('finishgood')->group(function () {
        Route::get('/', 'index')->name('pemasukan_barang_jadi_so');
        Route::get('/create', 'create')->name('create_pemasukan_barang_jadi_so');
        Route::get('/get_po', 'get_po')->name('pbj_so_get_po');
        Route::get('/get_ws_by_po', 'get_ws_by_po')->name('pbj_so_get_ws_by_po');
        Route::get('/get_ws_by_supplier', 'get_ws_by_supplier')->name('pbj_so_get_ws_by_supplier');
        Route::get('/get_detail_by_ws', 'get_detail_by_ws')->name('pbj_so_get_detail_by_ws');
        Route::post('/store', 'store')->name('pbj_so_store');
        Route::get('/export_excel', 'export_excel')->name('pbj_so_export_excel');
        Route::get('/export_pdf', 'export_pdf')->name('pbj_so_export_pdf');
    });

    // Pengeluaran Barang Jadi SO
    Route::controller(PengeluaranBarangJadiSoController::class)->prefix("pengeluaran_barang_jadi_so")->middleware('finishgood')->group(function () {
        Route::get('/', 'index')->name('pengeluaran_barang_jadi_so');
        Route::get('/create', 'create')->name('create_pengeluaran_barang_jadi_so');
        Route::get('/export_excel', 'export_excel')->name('pbj_out_export_excel');
        Route::get('/export_pdf', 'export_pdf')->name('pbj_out_export_pdf');
        Route::get('/get_sent_to', 'get_sent_to')->name('pbj_out_get_sent_to');
        Route::get('/get_ref', 'get_ref')->name('pbj_out_get_ref');
        Route::get('/get_detail', 'get_detail')->name('pbj_out_get_detail');
        Route::get('/get_carton', 'get_carton')->name('pbj_out_get_carton');
        Route::post('/store', 'store')->name('pbj_out_store');
    });

    // Pengeluaran Finish Good
    Route::controller(FinishGoodPengeluaranController::class)->prefix("finish_good_pengeluaran")->middleware('finishgood')->group(function () {
        // Route::get('/', 'index')->name('finish_good_pengeluaran');
        Route::post('/store', 'store')->name('store-fg-out');
        Route::get('/create', 'create')->name('create_pengeluaran_finish_good');
        Route::get('/getpo_fg_out', 'getpo_fg_out')->name('getpo_fg_out');
        Route::get('/getcarton_notes_fg_out', 'getcarton_notes_fg_out')->name('getcarton_notes_fg_out');
        Route::get('/show_number_carton_fg_out', 'show_number_carton_fg_out')->name('show_number_carton_fg_out');
        Route::post('/insert_tmp_fg_out', 'insert_tmp_fg_out')->name('insert_tmp_fg_out');
        Route::get('/show_det_karton_fg_out', 'show_det_karton_fg_out')->name('show_det_karton_fg_out');
        Route::get('/show_summary_karton_fg_out', 'show_summary_karton_fg_out')->name('show_summary_karton_fg_out');
        Route::get('/show_delete_karton_fg_out', 'show_delete_karton_fg_out')->name('show_delete_karton_fg_out');
        Route::post('/delete_karton_fg_out', 'delete_karton_fg_out')->name('delete_karton_fg_out');
        Route::post('/clear_tmp_fg_out', 'clear_tmp_fg_out')->name('clear_tmp_fg_out');
        Route::get('/edit_fg_out/{id?}', 'edit_fg_out')->name('edit_fg_out');
        Route::get('/show_det_karton_fg_out_terinput', 'show_det_karton_fg_out_terinput')->name('show_det_karton_fg_out_terinput');
        Route::get('/show_summary_karton_fg_out_terinput', 'show_summary_karton_fg_out_terinput')->name('show_summary_karton_fg_out_terinput');
        Route::post('/edit_store_fg_out', 'edit_store_fg_out')->name('edit-store-fg-out');
        Route::get('/export_excel_fg_out_list', 'export_excel_fg_out_list')->name('export_excel_fg_out_list');
        Route::get('/export_excel_fg_out_summary', 'export_excel_fg_out_summary')->name('export_excel_fg_out_summary');
    });

    // Retur Finish Good
    Route::controller(FinishGoodReturController::class)->prefix("finish_good_retur")->middleware('finishgood')->group(function () {
        // Route::get('/', 'index')->name('finish_good_retur');
        Route::post('/store', 'store')->name('store-fg-retur');
        Route::get('/create', 'create')->name('create_retur_finish_good');
        Route::get('/getpo_fg_retur', 'getpo_fg_retur')->name('getpo_fg_retur');
        Route::get('/getcarton_notes_fg_retur', 'getcarton_notes_fg_retur')->name('getcarton_notes_fg_retur');
        Route::get('/show_number_carton_fg_retur', 'show_number_carton_fg_retur')->name('show_number_carton_fg_retur');
        Route::post('/insert_tmp_fg_retur', 'insert_tmp_fg_retur')->name('insert_tmp_fg_retur');
        Route::get('/show_det_karton_fg_retur', 'show_det_karton_fg_retur')->name('show_det_karton_fg_retur');
        Route::get('/show_summary_karton_fg_retur', 'show_summary_karton_fg_retur')->name('show_summary_karton_fg_retur');
        Route::get('/show_delete_karton_fg_retur', 'show_delete_karton_fg_retur')->name('show_delete_karton_fg_retur');
        Route::post('/delete_karton_fg_retur', 'delete_karton_fg_retur')->name('delete_karton_fg_retur');
        Route::post('/clear_tmp_fg_retur', 'clear_tmp_fg_retur')->name('clear_tmp_fg_retur');
        Route::get('/export_excel_fg_retur_list', 'export_excel_fg_retur_list')->name('export_excel_fg_retur_list');
        Route::get('/export_excel_fg_retur_summary', 'export_excel_fg_retur_summary')->name('export_excel_fg_retur_summary');
    });

    // Panduan Finish Good
    Route::controller(PanduanFinishGoodController::class)->prefix("panduan-finish-good")->middleware('finishgood')->group(function () {
        Route::get('/', 'index')->name('panduan-finish-good');
        Route::get('/export-pdf', 'exportPdf')->name('export-panduan-finish-good');
    });

    // Report Doc
    // Laporan BC
    Route::controller(ReportDocController::class)->prefix("report_doc_laporan")->middleware('bc')->group(function () {
        Route::get('/report_doc_laporan_wip', 'report_doc_laporan_wip')->name('report-doc-laporan-wip');
        Route::get('/show_report_doc_lap_wip', 'show_report_doc_lap_wip')->name('show_report_doc_lap_wip');
        Route::get('/export_excel_doc_lap_wip', 'export_excel_doc_lap_wip')->name('export_excel_doc_lap_wip');
    });

    // Panduan Document Report
    Route::controller(PanduanDocumentReportController::class)->prefix("panduan-document-report")->middleware('bc')->group(function () {
        Route::get('/', 'index')->name('panduan-document-report');
        Route::get('/export-pdf', 'exportPdf')->name('export-panduan-document-report');
    });

    // PPIC
    // Dashboard
    Route::controller(PPICDashboardController::class)->middleware('packing')->group(function () {
        Route::get('/dashboard_ppic', 'dashboard_ppic')->name('dashboard-ppic');
        Route::get('/show_tot_dash_ppic', 'show_tot_dash_ppic')->name('show_tot_dash_ppic');
        Route::get('/get_data_dash_ppic', 'get_data_dash_ppic')->name('get_data_dash_ppic');
        Route::get('/show_data_dash_ship_hr_ini', 'show_data_dash_ship_hr_ini')->name('show_data_dash_ship_hr_ini');
    });

    // Master
    Route::controller(PPIC_MasterSOController::class)->prefix("master-so-ppic")->middleware('packing')->group(function () {
        // Route::get('/', 'index')->name('master-so');
        Route::get('/new', 'index_new')->name('master-so-new');
        Route::get('/new/opsi-filter', 'opsi_filter_new')->name('master-so-new-opsi-filter');
        Route::get('/new/mepet', 'mepet_new')->name('master-so-new-mepet');
        Route::get('/new/export-excel', 'export_excel_master_so_new')->name('export_excel_master_so_new');
        Route::post('/import-excel-so', 'import_excel_so')->name('import-excel-so');
        Route::get('/show_tmp_ppic_so', 'show_tmp_ppic_so')->name('show_tmp_ppic_so');
        Route::get('/data_cek_double_tmp_ppic_so', 'data_cek_double_tmp_ppic_so')->name('data_cek_double_tmp_ppic_so');
        Route::get('/contoh_upload_ppic_so', 'contoh_upload_ppic_so')->name('contoh_upload_ppic_so');
        Route::post('/undo_tmp_ppic_so', 'undo_tmp_ppic_so')->name('undo_tmp_ppic_so');
        Route::get('/export_excel_master_sb_so', 'export_excel_master_sb_so')->name('export_excel_master_sb_so');
        Route::post('/store_tmp_ppic_so', 'store_tmp_ppic_so')->name('store_tmp_ppic_so');
        Route::get('/export_excel_master_so_ppic', 'export_excel_master_so_ppic')->name('export_excel_master_so_ppic');
        Route::post('/hapus_data_temp_ppic_so', 'hapus_data_temp_ppic_so')->name('hapus-data-temp-ppic-so');
        Route::get('/master_so_tracking_output', 'master_so_tracking_output')->name('master_so_tracking_output');
        Route::get('/show_data_ppic_master_so', 'show_data_ppic_master_so')->name('show_data_ppic_master_so');
        Route::post('/update_data_ppic_master_so', 'update_data_ppic_master_so')->name('update_data_ppic_master_so');
        Route::get('/list_master_ppic_edit', 'list_master_ppic_edit')->name('list_master_ppic_edit');
        Route::post('/edit_multiple_ppic_master_so', 'edit_multiple_ppic_master_so')->name('edit_multiple_ppic_master_so');
        Route::get('/getpo_ppic_edit_tgl', 'getpo_ppic_edit_tgl')->name('getpo_ppic_edit_tgl');
        Route::post('/update_tgl_ppic_master_so', 'update_tgl_ppic_master_so')->name('update_tgl_ppic_master_so');
        Route::get('/getpo_ppic_hapus', 'getpo_ppic_hapus')->name('getpo_ppic_hapus');
        Route::post('/hapus_multiple_ppic_master_so', 'hapus_multiple_ppic_master_so')->name('hapus_multiple_ppic_master_so');
        Route::get('/get_ws_header_ppic', 'get_ws_header_ppic')->name('get_ws_header_ppic');
        Route::get('/get_style_header_ppic', 'get_style_header_ppic')->name('get_style_header_ppic');
        Route::get('/get_ws_style_ppic', 'get_ws_style_ppic')->name('get_ws_style_ppic');
    });

    // PPIC Laporan Tracking
    Route::controller(PPIC_LaporanTrackingController::class)->prefix("laporan-ppic")->middleware('packing')->group(function () {
        Route::get('/', 'index')->name('ppic-laporan-tracking');
        Route::get('/show_lap_tracking_ppic', 'show_lap_tracking_ppic')->name('show_lap_tracking_ppic');
        Route::get('/export_excel_tracking', 'export_excel_tracking')->name('export_excel_tracking');
        Route::get('/ppic_monitoring_order', 'ppic_monitoring_order')->name('ppic_monitoring_order');
        Route::get('/get_ppic_monitoring_order_reff', 'get_ppic_monitoring_order_reff')->name('get_ppic_monitoring_order_reff');
        Route::get('/get_ppic_monitoring_order_ws', 'get_ppic_monitoring_order_ws')->name('get_ppic_monitoring_order_ws');
        Route::get('/get_ppic_monitoring_order_color', 'get_ppic_monitoring_order_color')->name('get_ppic_monitoring_order_color');
        Route::get('/get_ppic_monitoring_order_size', 'get_ppic_monitoring_order_size')->name('get_ppic_monitoring_order_size');
        Route::get('/show_lap_monitoring_order', 'show_lap_monitoring_order')->name('show_lap_monitoring_order');
        Route::get('/show_lap_monitoring_order_defect', 'show_lap_monitoring_order_defect')->name('show_lap_monitoring_order_defect');
        Route::get('/show_lap_monitoring_order_switching', 'show_lap_monitoring_order_switching')->name('show_lap_monitoring_order_switching');
        Route::post('/export_excel_monitoring_order', 'export_excel_monitoring_order')->name('export_excel_monitoring_order');
    });

    // PPIC Monitoring Order
    Route::controller(PPIC_MonitoringMaterialController::class)->prefix("laporan-ppic")->middleware('packing')->group(function () {
        Route::get('/ppic_monitoring_material', 'ppic_monitoring_material')->name('ppic_monitoring_material');
        Route::get('/show_lap_monitoring_material_f_det', 'show_lap_monitoring_material_f_det')->name('show_lap_monitoring_material_f_det');
    });

    // PPIC Monitoring Order Detail
    Route::controller(PPIC_MonitoringMaterialDetController::class)->prefix("laporan-ppic")->middleware('packing')->group(function () {
        Route::get('/ppic_monitoring_material_det', 'ppic_monitoring_material_det')->name('ppic_monitoring_material_det');
        Route::get('/show_lap_monitoring_material_f_detail', 'show_lap_monitoring_material_f_detail')->name('show_lap_monitoring_material_f_detail');
    });

    // PPIC Monitoring Order Summary
    Route::controller(PPIC_MonitoringMaterialSumController::class)->prefix("laporan-ppic")->middleware('packing')->group(function () {
        Route::get('/ppic_monitoring_material_sum', 'ppic_monitoring_material_sum')->name('ppic_monitoring_material_sum');
        Route::get('/get_ppic_monitoring_material_sum_style', 'get_ppic_monitoring_material_sum_style')->name('get_ppic_monitoring_material_sum_style');
        Route::get('/show_lap_monitoring_material_f_sum', 'show_lap_monitoring_material_f_sum')->name('show_lap_monitoring_material_f_sum');
    });

    // Barcode Packing Controller
    Route::controller(BarcodePackingController::class)->prefix("barcode-packing")->middleware('role:ppic,packing')->group(function () {
        Route::get('/index', 'index')->name('barcode-packing');
        Route::get('/get-barcode', 'getBarcode')->name('get-barcode-packing');
        Route::get('/generate-barcode/{barcode?}', 'generateBarcode')->name('generate-barcode-packing');
        Route::post('/download-barcode', 'downloadBarcode')->name('download-barcode-packing');
    });

    // PPIC Line MAP
    Route::controller(PPICLineMapController::class)->prefix("laporan-ppic")->middleware('packing')->group(function () {
        Route::get('/ppic_line_map', 'ppic_line_map')->name('ppic_line_map');
        Route::get('/ppic_line_map/refresh', 'ppic_line_map_refresh')->name('ppic_line_map_refresh');
        Route::get('/ppic_line_map/live', 'ppic_line_map_live')->name('ppic_line_map_live');
        Route::post('/ppic_line_map/store', 'store_ppic_line_map')->name('store_ppic_line_map');
        Route::post('/ppic_line_map/move', 'move_ppic_line_map')->name('move_ppic_line_map');
        Route::post('/ppic_line_map/move-to-temp', 'move_to_temp_ppic_line_map')->name('move_to_temp_ppic_line_map');
        Route::post('/ppic_line_map/undo', 'undo_ppic_line_map')->name('undo_ppic_line_map');
        Route::post('/ppic_line_map/preview-move', 'preview_move_ppic_line_map')->name('preview_move_ppic_line_map');
        Route::post('/ppic_line_map/cancel/{id}', 'cancel_ppic_line_map')->name('cancel_ppic_line_map');
        Route::post('/ppic_line_map/set-color', 'set_ppic_line_map_color')->name('set_ppic_line_map_color');
    });

    // Tools Adjustment PPIC
    Route::controller(PPIC_tools_adjustmentController::class)->prefix("laporan-ppic")->middleware('packing')->group(function () {
        Route::get('/ppic_tools_adj_mut_output', 'ppic_tools_adj_mut_output')->name('ppic_tools_adj_mut_output');
        Route::get('/contoh_upload_adj_mut_output', 'contoh_upload_adj_mut_output')->name('contoh_upload_adj_mut_output');
        Route::post('/upload_adj_mut_output', 'upload_adj_mut_output')->name('upload_adj_mut_output');
        Route::get('/show_datatable_upload_adj_mut_output', 'show_datatable_upload_adj_mut_output')->name('show_datatable_upload_adj_mut_output');
        Route::post('/undo_upload_adj_mut_output', 'undo_upload_adj_mut_output')->name('undo_upload_adj_mut_output');
        Route::post('/store_upload_adj_mut_output', 'store_upload_adj_mut_output')->name('store_upload_adj_mut_output');
        Route::post('/delete_upload_adj_mut_output', 'delete_upload_adj_mut_output')->name('delete_upload_adj_mut_output');
    });

    // Panduan PPIC
    Route::controller(PanduanPpicController::class)->prefix("panduan-ppic")->middleware('packing')->group(function () {
        Route::get('/', 'index')->name('panduan-ppic');
        Route::get('/export-pdf', 'exportPdf')->name('export-panduan-ppic');
    });

    // GA
    // Pengajuan
    Route::controller(GAPengajuanBahanBakarController::class)->prefix("ga-pengajuan-bahan-bakar")->middleware('ga')->group(function () {
        Route::get('/', 'index')->name('pengajuan-bahan-bakar');
        Route::post('/store_ga_master_bahan_bakar', 'store_ga_master_bahan_bakar')->name('store-ga-master-bahan-bakar');
        Route::get('/show_master_bahan_bakar', 'show_master_bahan_bakar')->name('show-master-bahan-bakar');
        Route::post('/store_ga_master_kendaraan', 'store_ga_master_kendaraan')->name('store-ga-master-kendaraan');
        Route::get('/show_master_kendaraan', 'show_master_kendaraan')->name('show-master-kendaraan');
        Route::get('/show_getnip', 'show_getnip')->name('show-ga-get-nip');
        Route::get('/show_getjns', 'show_getjns')->name('show-ga-get-jns');
        Route::get('/show_getbhn_bakar', 'show_getbhn_bakar')->name('show-ga-get-bhn-bakar');
        Route::get('/show_getharga', 'show_getharga')->name('show-ga-get-harga');
        Route::post('/store_ga_trans', 'store_ga_trans')->name('store-ga-trans');
        Route::get('/export_pdf_pengajuan_bhn_bakar', 'export_pdf_pengajuan_bhn_bakar')->name('export_pdf_pengajuan_bhn_bakar');
        Route::get('/show_data_bahan_bakar', 'show_data_bahan_bakar')->name('show_data_bahan_bakar');
        Route::post('/update_ga_master_bahan_bakar', 'update_ga_master_bahan_bakar')->name('update-ga-master-bahan-bakar');
        Route::get('/show_data_transaksi_edit', 'show_data_transaksi_edit')->name('show_data_transaksi_edit');
        Route::get('/show_data_transaksi', 'show_data_transaksi')->name('show_data_transaksi');
        Route::get('/show_ga_get_jns_edit', 'show_ga_get_jns_edit')->name('show_ga_get_jns_edit');
        Route::get('/show_ga_get_bhn_bakar_edit', 'show_ga_get_bhn_bakar_edit')->name('show_ga_get_bhn_bakar_edit');
        Route::post('/update_ga_trans', 'update_ga_trans')->name('update_ga_trans');
        Route::post('/update_ga_realisasi', 'update_ga_realisasi')->name('update_ga_realisasi');
        Route::get('/export_excel_data_bahan_bakar', 'export_excel_data_bahan_bakar')->name('export_excel_data_bahan_bakar');

        // Route::post('/store', 'store')->name('store-packing-packing-in');
    });

    // Approval
    Route::controller(GAApprovalBahanBakarController::class)->prefix("ga-approval-bahan-bakar")->middleware('ga')->group(function () {
        Route::get('/', 'index')->name('approval-bahan-bakar');
        Route::post('/store', 'store')->name('store-approval-bahan-bakar');
    });

    // Panduan G.A.I.S
    Route::controller(PanduanGaController::class)->prefix("panduan-gais")->middleware('ga')->group(function () {
        Route::get('/', 'index')->name('panduan-gais');
        Route::get('/export-pdf', 'exportPdf')->name('export-panduan-gais');
    });

    // Marketing
    // Dashboard
    Route::controller(MarketingDashboardController::class)->middleware('marketing')->group(function () {
        Route::get('/dashboard_marketing', 'dashboard_marketing')->name('dashboard-marketing');
        Route::get('/get_data_dash_marketing', 'get_data_dash_marketing')->name('get_data_dash_marketing');
        Route::get('/get_data_dash_marketing_top_buyer', 'get_data_dash_marketing_top_buyer')->name('get_data_dash_marketing_top_buyer');
    });

    // Approval Center
    Route::get('/marketing/approval-center', [Marketing_ApprovalCenterController::class, 'index'])->middleware('marketing')->name('marketing-approval-center');

    // Master
    // Route::controller(Marketing_CostingController::class)->prefix("master-costing")->middleware('marketing')->group(function () {
    //     Route::get('/', 'index')->name('master-costing');
    //     Route::get('/getprod_item_costing', 'getprod_item_costing')->name('getprod_item_costing');
    //     Route::post('/store_master_costing_production', 'store_master_costing_production')->name('store_master_costing_production');
    //     Route::get('/edit_costing/{id?}', 'edit_costing')->name('edit_costing');
    //     Route::post('/update_header_master_costing', 'update_header_master_costing')->name('update_header_master_costing');
    //     Route::get('/get_jns_costing_material', 'get_jns_costing_material')->name('get_jns_costing_material');
    //     Route::get('/get_material_costing', 'get_material_costing')->name('get_material_costing');

    // });

    // Master BOM
    Route::controller(Marketing_CostingController::class)->prefix("master-costing")->middleware('marketing')->group(function () {
        Route::get('/', 'index')->name('master-costing');
        Route::get('/create', 'create')->name('create-costing');
        Route::post('/store', 'store')->name('store-costing');
        Route::get('/get-item-contents', 'getItemContents')->name('get-item-contents');
        Route::get('/edit/{id}', 'edit')->name('edit-costing');
        Route::post('/store-detail', 'storeDetail')->name('store-costing-detail');
        Route::put('/update-header/{id}', 'updateHeader')->name('update-costing-header');
        Route::delete('/delete-detail/{id}', 'destroyDetail')->name('delete-costing-detail');
        Route::get('/print-pdf/{id}', 'printPdf')->name('print-costing-pdf');
        Route::get('get-detail-row-costing/{id}', 'getDetailRow')->name('get-detail-row-costing');
        Route::post('update-detail', 'updateDetail')->name('update-detail-costing');
        Route::get('print-excel-costing/{id}', 'printExcel')->name('print-excel-costing');
        Route::get('/approval', 'approval')->name('master-costing-approval');
        Route::post('/approve/{id}', 'submitApproval')->name('submit-costing-approval');
        Route::get('/copy/{id}', 'copyCosting')->name('copy-costing');
    });

    // Master BOM
    Route::controller(Marketing_BomController::class)->prefix("master-bom")->middleware('marketing')->group(function () {
        Route::get('/', 'index')->name('master-bom');
        Route::get('/create', 'create')->name('create-bom');
        Route::post('/store-color', [Marketing_BomController::class, 'storeColor'])->name('store-color');
        Route::post('/store-size', [Marketing_BomController::class, 'storeSize'])->name('store-size');
        Route::post('/get-rule-bom', [Marketing_BomController::class, 'getRuleBom'])->name('get-rule-bom');
        Route::post('/get-list-data-bom', [Marketing_BomController::class, 'getListData'])->name('get-list-data-bom');
        Route::get('/detail/{id}', [Marketing_BomController::class, 'showDetail'])->name('show-detail-bom');
        Route::post('/store-header', [Marketing_BomController::class, 'storeHeader'])->name('store-bom-header');
        Route::post('/store-detail', [Marketing_BomController::class, 'storeDetail'])->name('store-bom');
        Route::get('/get-items/{id}', 'getItems')->name('get-items');
        Route::get('/edit/{id}', 'edit')->name('edit-bom');
        Route::get('/get-item-row/{id}', [Marketing_BomController::class, 'getItemRow'])->name('get-item-row-bom');
        Route::post('/update-item-row/{id}', [Marketing_BomController::class, 'updateItemRow'])->name('update-item-row-bom');
        Route::post('/delete-batch-bom', [Marketing_BomController::class, 'deleteBatch'])->name('delete-batch-bom');
        Route::get('/export-excel-bom', [Marketing_BomController::class, 'exportExcel'])->name('export-excel-bom');
        Route::post('/get-item-contents', [Marketing_BomController::class, 'getItemContents'])->name('get-item-contents-bom');
        Route::post('store-other', [Marketing_BomController::class, 'storeOther'])->name('bom.store_other');
        Route::get('/bom-marketing/get-other/{id}', [Marketing_BomController::class, 'getOther'])->name('bom.get_other');
        Route::delete('/bom-marketing/delete-other/{id}', [Marketing_BomController::class, 'destroyOther'])->name('bom.destroy_other');
        Route::post('/master-marketing-bom/store-detail-edit', [Marketing_BomController::class, 'storeDetailEdit'])->name('store-bom-detail-edit');
        Route::post('/master-marketing-bom/update-header', [Marketing_BomController::class, 'updateBomHeader'])->name('update-bom-header');
        Route::get('/approval', 'approval')->name('master-bom-approval');
        Route::post('/approve/{id}', 'submitApproval')->name('submit-bom-approval');
        Route::delete('/delete-bom/{id}', 'delete')->name('delete-bom');
        Route::get('/print-pdf/{id}', 'printPdf')->name('print-bom-pdf');
    });

    // Master BOM Additional
    Route::controller(Marketing_AdditionalBomController::class)->prefix("master-bom-additional")->middleware('marketing')->group(function () {

        Route::get('/', 'index')->name('master-bom-additional');
        Route::get('/create', 'create')->name('create-bom-additional');
        Route::get('/edit/{id}', 'edit')->name('edit-bom-additional');
        Route::get('/detail/{id}', 'showDetail')->name('show-detail-bom-additional');


        Route::get('/get-po-by-so', 'getPoBySo')->name('get-po-by-so');
        Route::get('/get-items/{id}', 'getItems')->name('get-items-additional');
        Route::get('/get-item-row/{id}', 'getItemRow')->name('get-item-row-bom-additional');

        Route::post('/get-rule-bom-additional', 'getRuleBom')->name('get-rule-bom-additional');
        Route::post('/get-list-data-bom-additional', 'getListData')->name('get-list-data-bom-additional');

        Route::post('/store-header', 'storeHeader')->name('store-bom-additional-header');
        Route::post('/store-item', 'storeDetail')->name('store-bom-additional-item');
        Route::post('/update-po', 'updatePo')->name('bom-add.update-po');
        Route::post('/update-item-row/{id}', 'updateItemRow')->name('update-item-row-bom-additional');


        Route::post('/delete-batch-bom-additional', 'deleteBatch')->name('delete-batch-bom-additional');
        Route::get('/export-excel-bom-additional', 'exportExcel')->name('export-excel-bom-additional');
    });

    // Input Barcode SO (Multi SO)
    Route::controller(Marketing_SOController::class)->prefix('so-barcode')->middleware('marketing')->group(function () {
        Route::get('/', 'barcodeInputPage')->name('so-barcode-input-page');
        Route::get('/get-so-list', 'getBarcodeSOList')->name('so-barcode-get-so-list');
        Route::get('/get-details', 'getBarcodeDetails')->name('so-barcode-get-details');
        Route::post('/save', 'saveBarcode')->name('so-barcode-save');
    });

    // Master SO
    Route::controller(Marketing_SOController::class)->prefix("master-marketing-so")->middleware('marketing')->group(function () {
        Route::get('/', 'index')->name('master-marketing-so');
        Route::get('/create', 'create')->name('create-so');
        Route::get('/detail/{id}', 'get_detail')->name('get-detail-so');
        Route::post('/get-product-items', 'getProductItems')->name('get-product-items');
        Route::post('/upload-excel', 'uploadExcelSO')->name('so-upload-excel');
        Route::get('/get-temp-data', 'getTempData')->name('so-get-temp-data');
        Route::post('/store', 'store')->name('so-store');
        Route::get('/get-detail-material/{id}', 'getDetailMaterialSo')->name('get-detail-material-so');
        Route::post('/store-detail', 'storeDetail')->name('store-bom-detail');
        Route::post('/so-get-item-contents', 'getItemContents')->name('so-get-item-contents');
        Route::post('/so-get-rule', 'getRuleBom')->name('so-get-rule');
        Route::post('/so-get-list-data', 'getListData')->name('so-get-list-data');
        Route::post('/so-store-bom-detail', 'storeDetail')->name('so-store-bom-detail');
        Route::get('/so-get-bom-items/{id}', 'getItems')->name('so-get-bom-items');
        Route::get('/so-get-bom-master', 'getBomMasterData')->name('so-get-bom-master');
        Route::post('/so-update-bom-header', 'updateBomHeader')->name('so-update-bom-header');
        Route::post('/so-store-master-color', 'storeMasterColorQuick')->name('so-store-master-color');
        Route::post('/so-store-master-size', 'storeMasterSizeQuick')->name('so-store-master-size');
        Route::post('/update-qty', 'updateQtySO')->name('update-qty-so');
        Route::post('/cancel-restore-so', 'cancelRestoreSO')->name('cancel-restore-so');
        Route::post('/add-so-detail', 'addSoDetailRow')->name('add-so-detail');
        Route::get('/print-pdf/{id}', 'printPdfSO')->name('print-pdf-so');
        Route::get('/get-bom-data', 'getBomCostingData')->name('so-get-bom-data');
        Route::post('/sync-bom/{id}', 'syncBom')->name('so-sync-bom');
        Route::get('/merge-candidates/{id}', 'getMergeCandidates')->name('so-merge-candidates');
        Route::get('/merge-source-detail/{id}', 'getMergeSourceDetail')->name('so-merge-source-detail');
        Route::post('/execute-merge', 'executeMerge')->name('so-execute-merge');
        Route::get('/input-barcode/{id}', 'inputBarcodePage')->name('so-input-barcode');
        Route::post('/save-barcode', 'saveBarcode')->name('so-save-barcode');
    });

    // Marketing Report
    Route::controller(MarketingReportController::class)->middleware('marketing')->group(function () {
        Route::get('/marketing_report_cvs_detail', 'marketing_report_cvs_detail')->name('marketing_report_cvs_detail');
        Route::get('/marketing_report_cvs_detail/export_excel', 'export_excel_marketing_cvs_detail')->name('export_excel_marketing_cvs_detail');
    });

    // Marketing Catalog
    Route::controller(Marketing_CatalogController::class)->prefix("master-marketing-catalog")->middleware('marketing')->group(function () {
        Route::get('/', 'index')->name('master-marketing-catalog');
        Route::get('/detail/{styleno}', 'catalogDetail')->name('master-marketing-catalog-detail');
    });

    // Panduan Marketing
    Route::controller(PanduanMarketingController::class)->prefix("panduan-marketing")->middleware('marketing')->group(function () {
        Route::get('/', 'index')->name('panduan-marketing');
        Route::get('/export-pdf', 'exportPdf')->name('export-panduan-marketing');
    });

    // QC Inspect Kain
    // Dashboard
    Route::controller(QCInspectDashboardController::class)->middleware('warehouse')->group(function () {
        Route::get('/dashboard_qc_inspect', 'dashboard_qc_inspect')->name('dashboard-qc-inspect');
        Route::get('/show_tot_dash_qc_inspect', 'show_tot_dash_qc_inspect')->name('show_tot_dash_qc_inspect');
        Route::get('/get_detail_dashboard_qc_inspect', 'get_detail_dashboard_qc_inspect')->name('get_detail_dashboard_qc_inspect');
        Route::get('/getws_dashboard_qc_inspect', 'getws_dashboard_qc_inspect')->name('getws_dashboard_qc_inspect');
    });

    // Master QC Inspect
    Route::controller(QCInspectMasterController::class)->prefix("master")->middleware('warehouse')->group(function () {
        Route::get('/qc_inspect_master_critical_defect_show', 'qc_inspect_master_critical_defect_show')->name('qc_inspect_master_critical_defect_show');
        Route::post('/qc_inspect_master_critical_defect_add', 'qc_inspect_master_critical_defect_add')->name('qc_inspect_master_critical_defect_add');
        Route::get('/qc_inspect_master_founding_issue_show', 'qc_inspect_master_founding_issue_show')->name('qc_inspect_master_founding_issue_show');
        Route::post('/qc_inspect_master_founding_issue_add', 'qc_inspect_master_founding_issue_add')->name('qc_inspect_master_founding_issue_add');
    });

    // Proses Packing List
    Route::controller(QCInspectProsesPackingListController::class)->prefix("proses-packing-list")->middleware('warehouse')->group(function () {
        Route::get('/', 'index')->name('qc_inspect_proses_packing_list');
        Route::get('/qc_inspect_proses_packing_list_det/{id_lok_in_material?}', 'qc_inspect_proses_packing_list_det')->name('qc_inspect_proses_packing_list_det');
        Route::get('/show_calculate_qc_inspect', 'show_calculate_qc_inspect')->name('show_calculate_qc_inspect');
        Route::post('/generate_qc_inspect', 'generate_qc_inspect')->name('generate_qc_inspect');
        Route::get('/show_qc_inspect_form_modal', 'show_qc_inspect_form_modal')->name('show_qc_inspect_form_modal');
        Route::post('/generate_form_kedua', 'generate_form_kedua')->name('generate_form_kedua');
        Route::get('/show_inspect_pertama', 'show_inspect_pertama')->name('show_inspect_pertama');
        Route::get('/show_inspect_kedua', 'show_inspect_kedua')->name('show_inspect_kedua');
        Route::get('/export_qc_inspect/{id_lok_in_material?}', 'export_qc_inspect')->name('export_qc_inspect');
        Route::post('/pass_with_condition', 'pass_with_condition')->name('pass_with_condition');
        Route::post('/upload_blanket_photo', 'upload_blanket_photo')->name('upload_blanket_photo');
        Route::get('/get_blanket_photo', 'get_blanket_photo')->name('get_blanket_photo');
        Route::get('/get_info_modal_defect_packing_list', 'get_info_modal_defect_packing_list')->name('get_info_modal_defect_packing_list');
        Route::post('/upload_modal_defect_photo', 'upload_modal_defect_photo')->name('upload_modal_defect_photo');
        Route::get('/show_modal_defect_packing_list', 'show_modal_defect_packing_list')->name('show_modal_defect_packing_list');
        Route::post('/delete_modal_defect_packing_list', 'delete_modal_defect_packing_list')->name('delete_modal_defect_packing_list');
        Route::get('/export_pdf_list_defect/{id_lok_in_material?}', 'export_pdf_list_defect')->name('export_pdf_list_defect');
        Route::get('/print_sticker_packing_list', 'print_sticker_packing_list')->name('print_sticker_packing_list');
    });

    // Proses Form Inspect
    Route::controller(QCInspectProsesFormInspectController::class)->prefix("proses-form-inspect")->middleware('warehouse')->group(function () {
        Route::get('/', 'index')->name('qc_inspect_proses_form_inspect');
        Route::get('/qc_inspect_proses_form_inspect_det/{id?}', 'qc_inspect_proses_form_inspect_det')->name('qc_inspect_proses_form_inspect_det');
        Route::post('/get_operator_info', 'get_operator_info')->name('get_operator_info');
        Route::post('/save_start_form_inspect', 'save_start_form_inspect')->name('save_start_form_inspect');
        Route::post('/get_barcode_info', 'get_barcode_info')->name('get_barcode_info');
        Route::post('/save_fabric_form_inspect', 'save_fabric_form_inspect')->name('save_fabric_form_inspect');
        Route::post('/save_detail_fabric', 'save_detail_fabric')->name('save_detail_fabric');
        Route::post('/save_visual_inspection', 'save_visual_inspection')->name('save_visual_inspection');
        Route::get('/qc_inspect_show_visual_inspect', 'qc_inspect_show_visual_inspect')->name('qc_inspect_show_visual_inspect');
        Route::post('/qc_inspect_delete_visual', 'qc_inspect_delete_visual')->name('qc_inspect_delete_visual');
        Route::post('/calculate_act_point', 'calculate_act_point')->name('calculate_act_point');
        Route::get('/qc_inspect_show_act_point', 'qc_inspect_show_act_point')->name('qc_inspect_show_act_point');
        Route::post('/finish_form_inspect', 'finish_form_inspect')->name('finish_form_inspect');
        Route::get('/show_calculate_width_length', 'show_calculate_width_length')->name('show_calculate_width_length');
    });

    // Proses Form Inspect
    Route::controller(QCInspectProsesFabricRelaxationController::class)->prefix("proses-fabric-relaxation")->middleware('warehouse')->group(function () {
        Route::get('/', 'index')->name('qc_inspect_proses_fabric_relaxation');
        Route::get('/input_fabric_relaxation', 'input_fabric_relaxation')->name('input_fabric_relaxation');
        Route::post('/get_barcode_info_fabric_relaxation', 'get_barcode_info_fabric_relaxation')->name('get_barcode_info_fabric_relaxation');
        Route::post('/save_form_fabric_relaxation', 'save_form_fabric_relaxation')->name('save_form_fabric_relaxation');
        Route::get('/input_fabric_relaxation_det/{id?}', 'input_fabric_relaxation_det')->name('input_fabric_relaxation_det');
        Route::post('/finish_form_fabric_relaxation', 'finish_form_fabric_relaxation')->name('finish_form_fabric_relaxation');
        Route::get('/print_sticker_fabric_relaxation', 'print_sticker_fabric_relaxation')->name('print_sticker_fabric_relaxation');
    });

    // Laporan QC Inspect
    Route::controller(QCInspectLaporanController::class)->prefix("proses-form-inspect")->middleware('warehouse')->group(function () {
        Route::get('/qc_inspect_laporan_roll', 'qc_inspect_laporan_roll')->name('qc_inspect_laporan_roll');
        Route::get('/export_excel_qc_inspect_roll', 'export_excel_qc_inspect_roll')->name('export_excel_qc_inspect_roll');
        Route::get('/qc_inspect_laporan_lot', 'qc_inspect_laporan_lot')->name('qc_inspect_laporan_lot');
        Route::get('/export_excel_qc_inspect_lot', 'export_excel_qc_inspect_lot')->name('export_excel_qc_inspect_lot');
        Route::get('/qc_inspect_report_shade_band', 'qc_inspect_report_shade_band')->name('qc_inspect_report_shade_band');
        Route::get('/qc_inspect_report_shade_band_add/{id_item}/{id_jo}/{group}', 'qc_inspect_report_shade_band_add')->name('qc_inspect_report_shade_band_add');
        Route::get('/qc_inspect_report_shade_band_print/{id_item}/{id_jo}/{group}', 'qc_inspect_report_shade_band_print')->name('qc_inspect_report_shade_band_print');
        Route::get('/qc_inspect_sticker_shade_band_print/{id_item}/{id_jo}/{group}', 'qc_inspect_sticker_shade_band_print')->name('qc_inspect_sticker_shade_band_print');
        Route::get('/qc_inspect_report_shade_band_detail', 'qc_inspect_report_shade_band_detail')->name('qc_inspect_report_shade_band_detail');
        Route::post('/save_report_shade_band_detail', 'save_report_shade_band_detail')->name('save_report_shade_band_detail');
        Route::get('/get_photo_shade_band', 'get_photo_shade_band')->name('get_photo_shade_band');
        Route::post('/delete_photo_shade_band', 'delete_photo_shade_band')->name('delete_photo_shade_band');
    });

    // Proses Print Bintex Shade Band
    Route::controller(QCInspectPrintBintexShadeBandController::class)->prefix("proses-print-bintex-shade-band")->middleware('warehouse')->group(function () {
        Route::get('/', 'index')->name('qc_inspect_print_bintex_shade_band');
        Route::get('/print_sticker_bintex_shade_band', 'print_sticker_bintex_shade_band')->name('print_sticker_bintex_shade_band');
    });

    // Proses Shade Band
    Route::controller(QCInspectShadeBandController::class)->prefix("proses-shade-band")->middleware('warehouse')->group(function () {
        Route::get('/', 'index')->name('qc_inspect_shade_band');
        Route::get('/input_shade_band', 'input_shade_band')->name('input_shade_band');
        Route::post('/insert_tmp_shade_band', 'insert_tmp_shade_band')->name('insert_tmp_shade_band');
        Route::post('/get_barcode_info_shade_band', 'get_barcode_info_shade_band')->name('get_barcode_info_shade_band');
        Route::get('/get_list_shade_band_tmp', 'get_list_shade_band_tmp')->name('get_list_shade_band_tmp');
        Route::post('/delete_barcode_tmp_shade_band', 'delete_barcode_tmp_shade_band')->name('delete_barcode_tmp_shade_band');
        Route::post('/save_proses_shade_band', 'save_proses_shade_band')->name('save_proses_shade_band');
        Route::get('/print_sticker_group_shade_band', 'print_sticker_group_shade_band')->name('print_sticker_group_shade_band');
    });

    // Panduan Fabric Inspection
    Route::controller(PanduanFabricInspectionController::class)->prefix("panduan-fabric-inspection")->middleware('warehouse')->group(function () {
        Route::get('/', 'index')->name('panduan-fabric-inspection');
        Route::get('/export-pdf', 'exportPdf')->name('export-panduan-fabric-inspection');
    });


    // Management Report
    // Dashboard
    Route::controller(MgtReportDashboardController::class)->middleware('role:management')->group(function () {
        Route::get('/dashboard_mgt_report', 'dashboard_mgt_report')->name('dashboard-mgt-report');
        Route::get('/dashboard_mgt_report/raw-data', 'getRawData')->name('dashboard-mgt-report.raw-data');
        Route::get('/dashboard_mgt_report/raw-data-full-earn', 'getFullEarnData')->name('dashboard-mgt-report.raw-data-full-earn');
        Route::get('/dashboard_mgt_report/daily-summary', 'getDailySummary')->name('dashboard-mgt-report.daily-summary');
        Route::get('/dashboard_mgt_report/product-costing-comparison', 'getProductCostingComparison')->name('dashboard-mgt-report.product-costing-comparison');
        Route::post('/dashboard_mgt_report/sync', 'syncData')->name('dashboard-mgt-report.sync');
        Route::get('/dashboard_mgt_report/export', 'exportExcel')->name('dashboard-mgt-report.export');
    });

    // Proses Management Report
    Route::controller(MgtReportProsesController::class)->prefix("proses")->middleware('role:management')->group(function () {
        Route::get('/mgt_report_proses_daily_cost', 'mgt_report_proses_daily_cost')->name('mgt_report_proses_daily_cost');
        Route::get('/mgt_report_proses_daily_cost_show_working_days', 'mgt_report_proses_daily_cost_show_working_days')->name('mgt_report_proses_daily_cost_show_working_days');
        Route::get('/contoh_upload_daily_cost', 'contoh_upload_daily_cost')->name('contoh_upload_daily_cost');
        Route::post('/upload_excel_daily_cost', 'upload_excel_daily_cost')->name('upload_excel_daily_cost');
        Route::get('/mgt_report_proses_daily_cost_show_preview', 'mgt_report_proses_daily_cost_show_preview')->name('mgt_report_proses_daily_cost_show_preview');
        Route::post('/save_tmp_upload_daily_cost', 'save_tmp_upload_daily_cost')->name('save_tmp_upload_daily_cost');
        Route::post('/delete_tmp_upload_daily_cost', 'delete_tmp_upload_daily_cost')->name('delete_tmp_upload_daily_cost');
        Route::get('/show_mgt_report_det_daily_cost', 'show_mgt_report_det_daily_cost')->name('show_mgt_report_det_daily_cost');
        Route::post('/delete_daily_cost', 'delete_daily_cost')->name('delete_daily_cost');
        Route::post('/update_data_labor', 'update_data_labor')->name('update_data_labor');
    });

    Route::controller(MgtReportDailyCostController::class)->prefix("proses")->middleware('role:management')->group(function () {
        Route::get('/mgt_report_daily_cost', 'mgt_report_daily_cost')->name('mgt_report_daily_cost');
        Route::get('/export_excel_laporan_daily_cost', 'export_excel_laporan_daily_cost')->name('export_excel_laporan_daily_cost');
    });

    Route::controller(MgtReportEarningController::class)->prefix("proses")->middleware('role:management')->group(function () {
        Route::get('/mgt_report_earning', 'mgt_report_earning')->name('mgt_report_earning');
        Route::get('/export_excel_laporan_earning', 'export_excel_laporan_earning')->name('export_excel_laporan_earning');
    });

    Route::controller(MgtReportSumProdEarnController::class)->prefix("proses")->middleware('role:management')->group(function () {
        Route::get('/mgt_report_sum_prod_earn', 'mgt_report_sum_prod_earn')->name('mgt_report_sum_prod_earn');
        Route::get('/export_excel_laporan_sum_prod_earn', 'export_excel_laporan_sum_prod_earn')->name('export_excel_laporan_sum_prod_earn');
    });

    Route::controller(MgtReportSumFullEarnController::class)->prefix("proses")->middleware('role:management')->group(function () {
        Route::get('/mgt_report_sum_full_earn', 'mgt_report_sum_full_earn')->name('mgt_report_sum_full_earn');
        Route::get('/export_excel_laporan_sum_fullearn', 'export_excel_laporan_sum_full_earn')->name('export_excel_laporan_sum_full_earn');
    });

    Route::controller(MgtReportSumBuyerController::class)->prefix("proses")->middleware('role:management')->group(function () {
        Route::get('/mgt_report_sum_buyer', 'mgt_report_sum_buyer')->name('mgt_report_sum_buyer');
        Route::get('/export_excel_laporan_sum_buyer', 'export_excel_laporan_sum_buyer')->name('export_excel_laporan_sum_buyer');
    });

    Route::controller(MgtReportDailyEarnBuyerController::class)->prefix("proses")->middleware('role:management')->group(function () {
        Route::get('/mgt_report_daily_earn_buyer', 'mgt_report_daily_earn_buyer')->name('mgt_report_daily_earn_buyer');
        Route::get('/export_excel_laporan_daily_earn_buyer', 'export_excel_laporan_daily_earn_buyer')->name('export_excel_laporan_daily_earn_buyer');
    });

    Route::controller(MgtReportProfitLineController::class)->prefix("proses")->middleware('role:management')->group(function () {
        Route::get('/mgt_report_profit_line', 'mgt_report_profit_line')->name('mgt_report_profit_line');
        Route::get('/export_excel_laporan_profit_line', 'export_excel_laporan_profit_line')->name('export_excel_laporan_profit_line');
    });

    // Panduan Management Report
    Route::controller(PanduanManagementReportController::class)->prefix("panduan-management-report")->middleware('role:management')->group(function () {
        Route::get('/', 'index')->name('panduan-management-report');
        Route::get('/export-pdf', 'exportPdf')->name('export-panduan-management-report');
    });


    // Industrial Engineering
    // Dashboard
    Route::controller(IEDashboardController::class)->middleware('role:ie')->group(function () {
        Route::get('/dashboard_IE', 'dashboard_IE')->name('dashboard-IE');
    });

    // Proses Industrial Engineering Master Process
    Route::controller(IEMasterProcessController::class)->prefix("master")->middleware('role:ie')->group(function () {
        Route::get('/IE_master_process', 'IE_master_process')->name('IE_master_process');
        Route::post('/IE_save_master_process', 'IE_save_master_process')->name('IE_save_master_process');
        Route::get('/IE_show_master_process', 'IE_show_master_process')->name('IE_show_master_process');
        Route::post('/IE_edit_master_process', 'IE_edit_master_process')->name('IE_edit_master_process');
        Route::get('/contoh_upload_master_process', 'contoh_upload_master_process')->name('contoh_upload_master_process');
        Route::post('/upload_excel_master_process', 'upload_excel_master_process')->name('upload_excel_master_process');
    });
    // Proses Industrial Engineering Master Part Process
    Route::controller(IEMasterPartProcessController::class)->prefix("master")->middleware('role:ie')->group(function () {
        Route::get('/IE_master_part_process', 'IE_master_part_process')->name('IE_master_part_process');
        Route::get('/IE_master_part_process_show_new', 'IE_master_part_process_show_new')->name('IE_master_part_process_show_new');
        Route::post('/IE_save_master_part_process', 'IE_save_master_part_process')->name('IE_save_master_part_process');
        Route::get('/IE_show_master_part_process', 'IE_show_master_part_process')->name('IE_show_master_part_process');
        Route::get('/IE_master_part_process_show_edit', 'IE_master_part_process_show_edit')->name('IE_master_part_process_show_edit');
        Route::post('/IE_update_master_part_process', 'IE_update_master_part_process')->name('IE_update_master_part_process');
    });

    // Proses Industrial Engineering Operational Breakdown
    Route::controller(IE_Proses_OB_Controller::class)->prefix("proses")->middleware('role:ie')->group(function () {
        Route::get('/IE_proses_op_breakdown', 'IE_proses_op_breakdown')->name('IE_proses_op_breakdown');
        Route::get('/show_modal_proses_breakdown_new', 'show_modal_proses_breakdown_new')->name('show_modal_proses_breakdown_new');
        Route::get('/show_modal_summary_breakdown', 'show_modal_summary_breakdown')->name('show_modal_summary_breakdown');
        Route::post('/IE_save_op_breakdown', 'IE_save_op_breakdown')->name('IE_save_op_breakdown');
        Route::get('/IE_show_op_breakdown', 'IE_show_op_breakdown')->name('IE_show_op_breakdown');
        Route::get('/IE_show_op_breakdown_edit', 'IE_show_op_breakdown_edit')->name('IE_show_op_breakdown_edit');
        Route::post('/IE_update_op_breakdown', 'IE_update_op_breakdown')->name('IE_update_op_breakdown');
    });

    // Laporan Industrial Engineering Recap SMV
    Route::controller(IE_Laporan_Controller::class)->prefix("laporan")->middleware('role:ie')->group(function () {
        Route::get('/IE_lap_recap_smv', 'IE_lap_recap_smv')->name('IE_lap_recap_smv');
        Route::get('/IE_lap_recap_cm_price', 'IE_lap_recap_cm_price')->name('IE_lap_recap_cm_price');
    });

    // Industrial Engineering Output Perfomance Analyzer
    Route::controller(IE_Output_Perfomance_Controller::class)->prefix("laporan")->middleware('role:ie')->group(function () {
        Route::get('/IE_output_performance', 'IE_output_performance')->name('IE_output_performance');
        Route::get('/IE_output_performance_styleno_suggest', 'styleno_suggest')->name('IE_output_performance_styleno_suggest');
    });

    // Panduan Industrial Engineering
    Route::controller(PanduanIndustrialEngineeringController::class)->prefix("panduan-industrial-engineering")->middleware('role:ie')->group(function () {
        Route::get('/', 'index')->name('panduan-industrial-engineering');
        Route::get('/export-pdf', 'exportPdf')->name('export-panduan-industrial-engineering');
    });

    // Asset Management
    // Dashboard
    Route::controller(AssetDashboardController::class)->middleware('role:asset')->group(function () {
        Route::get('/dashboard_asset', 'dashboard_asset')->name('dashboard-asset');
        Route::get('/dashboard_asset/unit', 'dashboard_asset_unit')->name('dashboard-asset-unit');
    });
    // Master Asset Management Lokasi
    Route::controller(AssetMasterLokasiController::class)->middleware('role:asset')->group(function () {
        Route::get('/asset_master_lokasi', 'asset_master_lokasi')->name('asset_master_lokasi');
        Route::post('/asset_main_lokasi/store', 'store_main_lokasi')->name('store_main_lokasi');
        Route::get('/asset_main_lokasi/show', 'show_main_lokasi')->name('show_main_lokasi');
        Route::post('/asset_main_lokasi/update', 'update_main_lokasi')->name('update_main_lokasi');
        Route::post('/asset_main_lokasi/delete', 'delete_main_lokasi')->name('delete_main_lokasi');
        Route::post('/asset_lokasi_det/store', 'store_lokasi_det')->name('store_lokasi_det');
        Route::get('/asset_lokasi_det/show', 'show_lokasi_det')->name('show_lokasi_det');
        Route::post('/asset_lokasi_det/update', 'update_lokasi_det')->name('update_lokasi_det');
        Route::post('/asset_lokasi_det/delete', 'delete_lokasi_det')->name('delete_lokasi_det');
    });
    // Master Asset Management Jenis Mesin
    Route::controller(AssetMasterJenisMesinController::class)->middleware('role:asset')->group(function () {
        Route::get('/asset_master_jenis_mesin', 'asset_master_jenis_mesin')->name('asset_master_jenis_mesin');
        Route::post('/asset_jenis_mesin/store', 'store_jenis_mesin')->name('store_jenis_mesin');
        Route::get('/asset_jenis_mesin/show', 'show_jenis_mesin')->name('show_jenis_mesin');
        Route::post('/asset_jenis_mesin/update', 'update_jenis_mesin')->name('update_jenis_mesin');
        Route::post('/asset_jenis_mesin/delete', 'delete_jenis_mesin')->name('delete_jenis_mesin');
        Route::post('/asset_kd_jenis/store', 'store_kd_jenis')->name('store_kd_jenis');
        Route::post('/asset_kd_jenis/update', 'update_kd_jenis')->name('update_kd_jenis');
        Route::post('/asset_kd_merk/store', 'store_kd_merk')->name('store_kd_merk');
        Route::post('/asset_kd_merk/update', 'update_kd_merk')->name('update_kd_merk');
    });
    // Master Asset Management Rak Sparepart
    Route::controller(AssetMasterRakSparepartController::class)->middleware('role:asset')->group(function () {
        Route::get('/asset_master_rak_sparepart', 'asset_master_rak_sparepart')->name('asset_master_rak_sparepart');
        Route::post('/asset_rak_sparepart/store', 'store_rak_sparepart')->name('store_rak_sparepart');
        Route::get('/asset_rak_sparepart/show', 'show_rak_sparepart')->name('show_rak_sparepart');
        Route::post('/asset_rak_sparepart/update', 'update_rak_sparepart')->name('update_rak_sparepart');
        Route::post('/asset_rak_sparepart/delete', 'delete_rak_sparepart')->name('delete_rak_sparepart');
        Route::get('/asset_rak_sparepart/stok', 'get_stok_rak')->name('get_stok_rak');
        Route::get('/asset_rak_sparepart/history', 'get_history_rak')->name('get_history_rak');
        Route::get('/asset_rak_sparepart/export_excel', 'export_excel_rak')->name('export_excel_rak_sparepart');
        Route::get('/asset_rak_sparepart/export_excel_global', 'export_excel_stok_global')->name('export_excel_stok_global_sparepart');
    });
    // Master Asset Management Tambah Mesin (Pembelian Mesin)
    Route::controller(AssetMesinTambahController::class)->middleware('role:asset')->group(function () {
        Route::get('/asset_mesin_tambah', 'asset_mesin_tambah')->name('asset_mesin_tambah');
        Route::get('/asset_mesin_tambah/list', 'get_penerimaan_mesin')->name('asset_mesin_tambah_list');
        Route::get('/asset_mesin_tambah/export_excel', 'export_excel_penerimaan_mesin')->name('export_excel_penerimaan_mesin');
        Route::get('/asset_mesin_tambah/bpb_detail', 'get_bpb_detail')->name('asset_mesin_tambah_bpb_detail');
        Route::post('/asset_mesin_tambah/penerimaan/store', 'store_penerimaan_mesin')->name('store_penerimaan_mesin');
        Route::post('/asset_mesin_tambah/inject/store', 'store_inject')->name('store_inject_mesin');
        Route::get('/asset_mesin_tambah/unit', 'get_penerimaan_mesin_unit')->name('asset_mesin_tambah_unit');
        Route::post('/asset_mesin_tambah/unit/store', 'store_penerimaan_mesin_unit')->name('store_penerimaan_mesin_unit');
        Route::get('/asset_mesin_tambah/unit/{id}/print_qr', 'print_qr_mesin')->name('asset_mesin_tambah_print_qr');
        Route::get('/asset_mesin_tambah/qr_list', 'get_penerimaan_mesin_qr_list')->name('asset_mesin_tambah_qr_list');
        Route::get('/asset_mesin_tambah/qr_list/filter_options', 'get_penerimaan_mesin_qr_filter_options')->name('asset_mesin_tambah_qr_filter_options');
        Route::match(['get', 'post'], '/asset_mesin_tambah/qr_list/print', 'print_qr_list_mesin')->name('asset_mesin_tambah_qr_list_print');
    });
    // Master Asset Management Pengeluaran Mesin Replacement (Pembelian)
    Route::controller(AssetMesinPengeluaranController::class)->middleware('role:asset')->group(function () {
        Route::get('/asset_mesin_pengeluaran', 'asset_mesin_pengeluaran')->name('asset_mesin_pengeluaran');
        Route::get('/asset_mesin_pengeluaran/list', 'get_pengeluaran_mesin')->name('asset_mesin_pengeluaran_list');
        Route::get('/asset_mesin_pengeluaran/export_excel', 'export_excel_pengeluaran_mesin')->name('export_excel_pengeluaran_mesin');
        Route::get('/asset_mesin_pengeluaran/unit_list', 'get_active_unit_mesin')->name('asset_mesin_pengeluaran_unit_list');
        Route::get('/asset_mesin_pengeluaran/search_item', 'search_item_sparepart')->name('asset_mesin_pengeluaran_search_item');
        Route::post('/asset_mesin_pengeluaran/store', 'store_pengeluaran_mesin')->name('store_pengeluaran_mesin');
        Route::get('/asset_mesin_pengeluaran/service', 'get_pengeluaran_mesin_service')->name('asset_mesin_pengeluaran_service');
        Route::post('/asset_mesin_pengeluaran/service/store', 'store_pengeluaran_mesin_service')->name('store_pengeluaran_mesin_service');
        Route::delete('/asset_mesin_pengeluaran/service/{id}', 'delete_pengeluaran_mesin_service')->name('delete_pengeluaran_mesin_service');
    });
    // Master Asset Management Master Mesin
    Route::controller(AssetMesinMasterController::class)->middleware('role:asset')->group(function () {
        Route::get('/asset_mesin_master', 'asset_mesin_master')->name('asset_mesin_master');
        Route::get('/asset_mesin_master/unit', 'get_master_mesin_unit')->name('asset_mesin_master_unit');
        Route::get('/asset_mesin_master/export_excel', 'export_excel_master_mesin_detail')->name('export_excel_master_mesin_detail');
        Route::get('/asset_mesin_master/export_excel_jenis', 'export_excel_master_mesin_jenis')->name('export_excel_master_mesin_jenis');
    });
    // Master Asset Management Opname Mesin
    Route::controller(AssetMesinOpnameController::class)->middleware('role:asset')->group(function () {
        Route::get('/asset_mesin_opname', 'asset_mesin_opname')->name('asset_mesin_opname');
        Route::get('/asset_mesin_opname/create', 'create_asset_mesin_opname')->name('create_asset_mesin_opname');
        Route::post('/asset_mesin_opname/header/store', 'store_header_asset_mesin_opname')->name('store_header_asset_mesin_opname');
        Route::get('/asset_mesin_opname/list', 'getdata_asset_mesin_opname')->name('getdata_asset_mesin_opname');
        Route::get('/asset_mesin_opname/export_excel', 'export_excel_asset_mesin_opname')->name('export_excel_asset_mesin_opname');
        Route::get('/asset_mesin_opname/apply/preview', 'preview_apply_asset_mesin_opname')->name('preview_apply_asset_mesin_opname');
        Route::post('/asset_mesin_opname/apply', 'apply_asset_mesin_opname')->name('apply_asset_mesin_opname');
        Route::post('/asset_mesin_opname/store', 'store_asset_mesin_opname')->name('store_asset_mesin_opname');
        Route::delete('/asset_mesin_opname/delete', 'delete_asset_mesin_opname')->name('delete_asset_mesin_opname');
        Route::get('/asset_mesin_opname/lokasi', 'getdata_lokasi_mesin')->name('getdata_lokasi_mesin');
        Route::post('/asset_mesin_opname/lokasi/store', 'store_lokasi_mesin')->name('store_lokasi_mesin');
    });

    // Master Asset Management Mutasi Mesin
    Route::controller(AssetMesinMutasiController::class)->middleware('role:asset')->group(function () {
        Route::get('/asset_mesin_mutasi', 'asset_mesin_mutasi')->name('asset_mesin_mutasi');
        Route::get('/asset_mesin_mutasi/create', 'create_asset_mesin_mutasi')->name('create_asset_mesin_mutasi');
    });
    // Pintu masuk dari tile home "Mutasi Mesin": halaman sama, navbar hanya logo + home.
    // Endpoint data ikut dibuka untuk role machine karena dipakai kedua halaman.
    Route::controller(AssetMesinMutasiController::class)->middleware('role:asset,machine')->group(function () {
        Route::get('/mutasi_mesin', 'asset_mesin_mutasi')->name('mutasi_mesin');
        Route::get('/mutasi_mesin/create', 'create_asset_mesin_mutasi')->name('create_mutasi_mesin');
        Route::get('/asset_mesin_mutasi/lokasi', 'getdata_mesin_per_lokasi')->name('getdata_mesin_per_lokasi');
        Route::get('/asset_mesin_mutasi/history', 'getdata_history_mutasi')->name('getdata_history_mutasi');
        Route::get('/asset_mesin_mutasi/history/mesin', 'getdata_history_mesin')->name('getdata_history_mesin');
        Route::get('/asset_mesin_mutasi/cek_qr', 'cek_qr_asset_mesin_mutasi')->name('cek_qr_asset_mesin_mutasi');
        Route::get('/asset_mesin_mutasi/list', 'getdata_asset_mesin_mutasi')->name('getdata_asset_mesin_mutasi');
        Route::post('/asset_mesin_mutasi/store', 'store_asset_mesin_mutasi')->name('store_asset_mesin_mutasi');
    });

    // Asset Management Machine Requirement
    Route::controller(AssetMesinRequirementController::class)->middleware('role:asset')->group(function () {
        Route::get('/asset_mesin_requirement', 'asset_mesin_requirement')->name('asset_mesin_requirement');
        Route::get('/asset_mesin_requirement/list', 'getdata_asset_mesin_requirement')->name('getdata_asset_mesin_requirement');
        Route::get('/asset_mesin_requirement/preview', 'preview_asset_mesin_requirement')->name('preview_asset_mesin_requirement');
        Route::get('/asset_mesin_requirement/style', 'get_style')->name('asset_mesin_requirement_style');        Route::post('/asset_mesin_requirement/store', 'store_asset_mesin_requirement')->name('store_asset_mesin_requirement');
        Route::post('/asset_mesin_requirement/cek_stok', 'cek_stok_asset_mesin_requirement')->name('cek_stok_asset_mesin_requirement');
    });

    // Master Asset Management Tambah Mesin (Sewa Mesin)
    Route::controller(AssetMesinSewaController::class)->middleware('role:asset')->group(function () {
        Route::get('/asset_mesin_sewa', 'asset_mesin_sewa')->name('asset_mesin_sewa');
        Route::get('/asset_mesin_sewa/list', 'get_penerimaan_mesin_sewa')->name('asset_mesin_sewa_list');
        Route::get('/asset_mesin_sewa/export_excel', 'export_excel_penerimaan_mesin_sewa')->name('export_excel_penerimaan_mesin_sewa');
        Route::get('/asset_mesin_sewa/bpb_detail', 'get_bpb_detail_sewa')->name('asset_mesin_sewa_bpb_detail');
        Route::post('/asset_mesin_sewa/penerimaan/store', 'store_penerimaan_mesin_sewa')->name('store_penerimaan_mesin_sewa');
        Route::get('/asset_mesin_sewa/unit', 'get_penerimaan_mesin_sewa_unit')->name('asset_mesin_sewa_unit');
        Route::post('/asset_mesin_sewa/unit/store', 'store_penerimaan_mesin_sewa_unit')->name('store_penerimaan_mesin_sewa_unit');
        Route::get('/asset_mesin_sewa/unit/{id}/print_qr', 'print_qr_mesin_sewa')->name('asset_mesin_sewa_print_qr');
        Route::get('/asset_mesin_sewa/qr/list', 'get_mesin_sewa_qr_list')->name('asset_mesin_sewa_qr_list');
        Route::post('/asset_mesin_sewa/qr/store', 'store_mesin_sewa_qr')->name('store_mesin_sewa_qr');
        Route::post('/asset_mesin_sewa/qr/update', 'update_mesin_sewa_qr')->name('update_mesin_sewa_qr');
        Route::get('/asset_mesin_sewa/qr/print', 'print_mesin_sewa_qr')->name('print_mesin_sewa_qr');
        Route::get('/asset_mesin_sewa/qr/print_grid', 'print_mesin_sewa_qr_grid')->name('print_mesin_sewa_qr_grid');
        Route::get('/asset_mesin_sewa/qr/usage', 'get_mesin_sewa_qr_usage')->name('asset_mesin_sewa_qr_usage');
    });
    // Notifikasi navbar: kontrak mesin sewa H-2 menjelang berakhir (semua role login bisa lihat, sama seperti navbar lainnya)
    Route::get('/asset_mesin_sewa/notifikasi', [AssetMesinSewaController::class, 'get_notif_mesin_sewa'])->name('asset_mesin_sewa_notifikasi');

    // Master Asset Management Tambah Mesin (Sewa Mesin)
    Route::controller(AssetMesinSewaPengeluaranController::class)->middleware('role:asset')->group(function () {
        Route::get('/asset_mesin_sewa_pengeluaran', 'asset_mesin_sewa_pengeluaran')->name('asset_mesin_sewa_pengeluaran');
        Route::get('/asset_mesin_sewa_pengeluaran/list', 'get_pengeluaran_mesin_sewa')->name('asset_mesin_sewa_pengeluaran_list');
        Route::get('/asset_mesin_sewa_pengeluaran/export_excel', 'export_excel_pengeluaran_mesin_sewa')->name('export_excel_pengeluaran_mesin_sewa');
        Route::get('/asset_mesin_sewa_pengeluaran/unit_list', 'get_active_unit_mesin_sewa')->name('asset_mesin_sewa_pengeluaran_unit_list');
        Route::post('/asset_mesin_sewa_pengeluaran/store', 'store_pengeluaran_mesin_sewa')->name('store_pengeluaran_mesin_sewa');
    });

    // Asset Management Tambah Spareparts mesin
    Route::controller(AssetMesinTambahSparepartsController::class)->middleware('role:asset')->group(function () {
        Route::get('/asset_mesin_spareparts_tambah', 'asset_mesin_spareparts_tambah')->name('asset_mesin_spareparts_tambah');
        Route::get('/asset_mesin_spareparts_tambah/list', 'get_penerimaan_spareparts_mesin')->name('asset_mesin_spareparts_tambah_list');
        Route::get('/asset_mesin_spareparts_tambah/export_excel', 'export_excel_spareparts_mesin')->name('export_excel_spareparts_mesin');
        Route::get('/asset_mesin_spareparts_tambah/bpb_detail', 'get_bpb_detail')->name('asset_mesin_spareparts_tambah_bpb_detail');
        Route::get('/asset_mesin_spareparts_tambah/rak_select', 'get_rak_select')->name('asset_mesin_spareparts_tambah_rak_select');
        Route::post('/asset_mesin_spareparts_tambah/penerimaan/store', 'store_penerimaan_spareparts_mesin')->name('store_penerimaan_spareparts_mesin');
    });

    // Asset Management Pengeluaran Spareparts mesin
    Route::controller(AssetMesinPengeluaranSparepartsController::class)->middleware('role:asset')->group(function () {
        Route::get('/asset_mesin_spareparts_pengeluaran', 'asset_mesin_spareparts_pengeluaran')->name('asset_mesin_spareparts_pengeluaran');
        Route::get('/asset_mesin_spareparts_pengeluaran/list', 'get_pengeluaran_spareparts_mesin')->name('asset_mesin_spareparts_pengeluaran_list');
        Route::get('/asset_mesin_spareparts_pengeluaran/export_excel', 'export_excel_pengeluaran_spareparts_mesin')->name('export_excel_pengeluaran_spareparts_mesin');
        Route::get('/asset_mesin_spareparts_pengeluaran/sparepart_select', 'get_sparepart_select')->name('asset_mesin_spareparts_pengeluaran_sparepart_select');
        Route::get('/asset_mesin_spareparts_pengeluaran/rak_by_sparepart', 'get_rak_by_sparepart')->name('asset_mesin_spareparts_pengeluaran_rak_by_sparepart');
        Route::get('/asset_mesin_spareparts_pengeluaran/unit_mesin_select', 'get_unit_mesin_select')->name('asset_mesin_spareparts_pengeluaran_unit_mesin_select');
        Route::get('/asset_mesin_spareparts_pengeluaran/mekanik_select', 'get_mekanik_select')->name('asset_mesin_spareparts_pengeluaran_mekanik_select');
        Route::post('/asset_mesin_spareparts_pengeluaran/store', 'store_pengeluaran_spareparts_mesin')->name('store_pengeluaran_spareparts_mesin');
    });

    // Report Asset Management Mesin
    Route::controller(AssetMesinMasterController::class)->middleware('role:asset')->group(function () {
        Route::get('/asset_mesin_master', 'asset_mesin_master')->name('asset_mesin_master');
        Route::get('/asset_mesin_master/unit', 'get_master_mesin_unit')->name('asset_mesin_master_unit');
    });

    // Report Asset Management Mesin
    Route::controller(AssetMesinReportController::class)->middleware('role:asset')->group(function () {
        Route::get('/asset_mesin_report_stok_jenis_area', 'asset_mesin_report_stok_jenis_area')->name('asset_mesin_report_stok_jenis_area');
        Route::get('/asset_mesin_report_stok_jenis_area/unit', 'get_area_jenis_unit')->name('asset_mesin_report_area_jenis_unit');
    });

    // Master Asset Tab IT
    Route::controller(AssetMasterTabController::class)->middleware('role:asset')->group(function () {
        Route::get('/asset_master_tab', 'asset_master_tab')->name('asset_master_tab');
        Route::post('/asset_master_tab/store', 'store_master_tab')->name('store_master_tab');
        Route::get('/asset_master_tab/show', 'show_master_tab')->name('show_master_tab');
        Route::post('/asset_master_tab/update', 'update_master_tab')->name('update_master_tab');
        Route::post('/asset_master_tab/delete', 'delete_master_tab')->name('delete_master_tab');
        Route::post('/asset_master_tab/delete_all', 'delete_all_master_tab')->name('delete_all_master_tab');
        Route::post('/asset_master_tab/import', 'import_master_tab')->name('import_master_tab');
        Route::post('/asset_master_tab/repair', 'repair_master_tab')->name('repair_master_tab');
        Route::post('/asset_master_tab/selesai_repair', 'selesai_repair_master_tab')->name('selesai_repair_master_tab');
    });

    // Trans Asset Tab IT
    Route::controller(AssetTransTabController::class)->middleware('role:asset')->group(function () {
        Route::get('/asset_trans_tab', 'asset_trans_tab')->name('asset_trans_tab');
        Route::get('/asset_trans_tab/nik_suggest', 'nik_suggest_trans_tab')->name('nik_suggest_trans_tab');
        Route::get('/asset_trans_tab/check_rfid', 'check_rfid_trans_tab')->name('check_rfid_trans_tab');
        Route::post('/asset_trans_tab/check_rfid_batch', 'check_rfid_batch_trans_tab')->name('check_rfid_batch_trans_tab');
        Route::post('/asset_trans_tab/store', 'store_trans_tab')->name('store_trans_tab');
    });

    // Monitoring Asset Tab IT
    Route::controller(AssetMonitoringTabController::class)->middleware('role:asset')->group(function () {
        Route::get('/asset_monitoring_tab', 'asset_monitoring_tab')->name('asset_monitoring_tab');
        Route::get('/asset_monitoring_tab/taken', 'taken_monitoring_tab')->name('taken_monitoring_tab');
        Route::get('/asset_monitoring_tab/export_taken', 'export_taken_monitoring_tab')->name('export_taken_monitoring_tab');
        Route::get('/asset_monitoring_tab/history', 'history_monitoring_tab')->name('history_monitoring_tab');
        Route::get('/asset_monitoring_tab/export_history', 'export_history_monitoring_tab')->name('export_history_monitoring_tab');
    });

    // Opname Asset Tab IT
    Route::controller(AssetOpnameTabController::class)->middleware('role:asset')->group(function () {
        Route::get('/asset_opname_tab', 'asset_opname_tab')->name('asset_opname_tab');
        Route::get('/asset_opname_tab/master', 'master_opname_tab')->name('master_opname_tab');
        Route::post('/asset_opname_tab/kembalikan', 'kembalikan_opname_tab')->name('kembalikan_opname_tab');
        Route::post('/asset_opname_tab/store', 'store_opname_tab')->name('store_opname_tab');
        Route::get('/asset_opname_tab/list', 'list_opname_tab')->name('list_opname_tab');
        Route::get('/asset_opname_tab/detail', 'detail_opname_tab')->name('detail_opname_tab');
        Route::get('/asset_opname_tab/export', 'export_opname_tab')->name('export_opname_tab');
    });

    // Panduan Asset Management
    Route::controller(PanduanAssetManagementController::class)->prefix("panduan-asset-management")->middleware('role:asset')->group(function () {
        Route::get('/', 'index')->name('panduan-asset-management');
        Route::get('/export-pdf', 'exportPdf')->name('export-panduan-asset-management');
    });

    // Dashboard Helpdesk
    Route::controller(HelpdeskDashboardController::class)->group(function () {
        Route::get('/dashboard_helpdesk', 'dashboard_helpdesk')->name('dashboard-helpdesk');
        Route::get('/dashboard_helpdesk/chart-bap-department', 'chartBapDepartment')->name('chart-bap-department');
        Route::get('/dashboard_helpdesk/chart-bap-monthly', 'chartBapMonthly')->name('chart-bap-monthly');
        Route::get('/dashboard_helpdesk/summary-bap', 'summaryBap')->name('summary-bap-helpdesk');
        Route::get('/dashboard_helpdesk/recent-activity-bap', 'recentActivityBap')->name('recent-activity-bap');
    });

    // Form BAP
    Route::controller(BAPFormController::class)->group(function () {
        Route::get('/dashboard_bap/form', 'form_bap')->name('form-bap');
        Route::post('/dashboard_bap/form/store', 'store')->name('store-form-bap');
        Route::post('/dashboard_bap/form/toggle-status', 'toggleStatus')->name('toggle-status-form-bap');
        Route::get('/dashboard_bap/form/edit', 'edit')->name('edit-form-bap');
        Route::post('/dashboard_bap/form/update', 'update')->name('update-form-bap');
        Route::post('/dashboard_bap/form/cancel', 'cancel')->name('cancel-form-bap');
        Route::post('/dashboard_bap/form/restore-cancel', 'restoreCancel')->name('restore-cancel-form-bap');
        Route::get('/dashboard_bap/form/print/{id}', 'printPdf')->name('print-form-bap');
        Route::get('/dashboard_bap/form/departments', 'getDepartments')->name('departments-form-bap');
        Route::get('/dashboard_bap/form/my-departments', 'getMyDepartments')->name('my-departments-form-bap');
        Route::get('/dashboard_bap/form/summary', 'summary')->name('summary-form-bap');
        Route::get('/dashboard_bap/form/users-department', 'listUsersDepartment')->name('list-users-department-form-bap');
        Route::get('/dashboard_bap/form/users-department/list', 'getUserDepartments')->name('get-user-departments-form-bap');
        Route::post('/dashboard_bap/form/users-department/sync', 'syncUserDepartment')->name('sync-user-department-form-bap');
    });

    // Form Maintenance AC
    Route::controller(MaintenanceACFormController::class)->group(function () {
        Route::get('/dashboard_mt_ac', 'form_maintenance_ac')->name('dashboard-mt-ac');
        Route::post('/dashboard_mt_ac/store', 'store')->name('store-form-maintenance-ac');
        Route::get('/dashboard_mt_ac/edit', 'edit')->name('edit-form-maintenance-ac');
        Route::post('/dashboard_mt_ac/update', 'update')->name('update-form-maintenance-ac');
        Route::post('/dashboard_mt_ac/start-progress', 'startProgress')->name('start-progress-form-maintenance-ac');
        Route::post('/dashboard_mt_ac/finish-progress', 'finishProgress')->name('finish-progress-form-maintenance-ac');
        Route::post('/dashboard_mt_ac/cancel', 'cancel')->name('cancel-form-maintenance-ac');
        Route::post('/dashboard_mt_ac/restore-cancel', 'restoreCancel')->name('restore-cancel-form-maintenance-ac');
        Route::get('/dashboard_mt_ac/summary', 'summary')->name('summary-form-maintenance-ac');
        Route::get('/dashboard_mt_ac/departments', 'getDepartments')->name('departments-form-maintenance-ac');
    });

    // Panduan Helpdesk
    Route::controller(PanduanHelpdeskController::class)->prefix("panduan-helpdesk")->group(function () {
        Route::get('/', 'index')->name('panduan-helpdesk');
        Route::get('/export-pdf', 'exportPdf')->name('export-panduan-helpdesk');
    });

    // Master Data (customer & supplier dari mastersupplier SB)
    Route::get('/dashboard-master-data', [MasterDataController::class, 'dashboard'])->middleware('role:master_data')->name('dashboard-master-data');

    Route::controller(MasterDataController::class)->prefix("master-data")->middleware('role:master_data')->group(function () {
        Route::get('/customer', 'customer')->name('master-data-customer');
        Route::get('/supplier', 'supplier')->name('master-data-supplier');
        Route::get('/{jenis}/data', 'data')->where('jenis', 'customer|supplier')->name('master-data-list');
        Route::get('/{jenis}/excel', 'excel')->where('jenis', 'customer|supplier')->name('master-data-excel');
        Route::get('/{jenis}/create', 'create')->where('jenis', 'customer|supplier')->name('master-data-create');
        Route::post('/{jenis}/simpan', 'simpan')->where('jenis', 'customer|supplier')->name('master-data-simpan');
        Route::get('/{jenis}/detail', 'detail')->where('jenis', 'customer|supplier')->name('master-data-detail');
        Route::post('/{jenis}/status', 'status')->where('jenis', 'customer|supplier')->name('master-data-status');
        Route::get('/{jenis}/histori', 'histori')->where('jenis', 'customer|supplier')->name('master-data-histori');
        Route::get('/{jenis}/edit', 'edit')->where('jenis', 'customer|supplier')->name('master-data-edit');
        Route::post('/{jenis}/perbarui', 'perbarui')->where('jenis', 'customer|supplier')->name('master-data-perbarui');
    });
    // Master Item General (masteritem mattype N)
    Route::controller(MasterItemController::class)->prefix("master-data/item")->middleware('role:master_data')->group(function () {
        Route::get('/', 'index')->name('master-data-item');
        Route::get('/data', 'data')->name('master-data-item-list');
        Route::get('/excel', 'excel')->name('master-data-item-excel');
        Route::get('/create', 'create')->name('master-data-item-create');
        Route::get('/edit', 'edit')->name('master-data-item-edit');
        Route::post('/simpan', 'simpan')->name('master-data-item-simpan');
        Route::post('/perbarui', 'perbarui')->name('master-data-item-perbarui');
        Route::get('/detail', 'detail')->name('master-data-item-detail');
        Route::post('/status', 'status')->name('master-data-item-status');
        Route::get('/gambar', 'gambar')->name('master-data-item-gambar');
    });
    // Master Item General - tab New (database nds). Tab Old = MasterItemController di atas.
    Route::controller(MasterItemNewController::class)->prefix("master-data/item/new")->middleware('role:master_data')->group(function () {
        Route::get('/', 'index')->name('master-data-item-new');
        Route::get('/data', 'data')->name('master-data-item-new-list');
        Route::get('/excel', 'excel')->name('master-data-item-new-excel');
        Route::get('/create', 'create')->name('master-data-item-new-create');
        Route::post('/simpan', 'simpan')->name('master-data-item-new-simpan');
        Route::get('/edit', 'edit')->name('master-data-item-new-edit');
        Route::post('/perbarui', 'perbarui')->name('master-data-item-new-perbarui');
        Route::get('/detail', 'detail')->name('master-data-item-new-detail');
        Route::post('/status', 'status')->name('master-data-item-new-status');
        Route::get('/gambar', 'gambar')->name('master-data-item-new-gambar');
    });
    // Master Group General (master_general_groups & master_general_subgroups di database nds)
    Route::controller(MasterGroupGeneralController::class)->prefix("master-data/group-general")->middleware('role:master_data')->group(function () {
        Route::get('/', 'index')->name('master-data-group-general');
        Route::get('/data', 'data')->name('master-data-group-general-list');
        Route::get('/excel', 'excel')->name('master-data-group-general-excel');
        Route::post('/simpan', 'simpan')->name('master-data-group-general-simpan');
        Route::post('/perbarui', 'perbarui')->name('master-data-group-general-perbarui');
        Route::post('/status', 'status')->name('master-data-group-general-status');
        Route::post('/hapus-grup', 'hapusGrup')->name('master-data-group-general-hapus-grup');
    });

    // Panduan Master Data
    Route::controller(PanduanMasterDataController::class)->prefix("panduan-master-data")->middleware('role:master_data')->group(function () {
        Route::get('/', 'index')->name('panduan-master-data');
        Route::get('/export-pdf', 'exportPdf')->name('export-panduan-master-data');
    });

    // Export Import (EXIM)

    Route::get('/dashboard-export-import', [ExportImportController::class, 'index'])->middleware('role:export_import')->name('dashboard-export-import');

    Route::controller(ExportImportController::class)->prefix("export-import")->middleware('role:export_import')->group(function () {
        Route::get('/alert-detail', 'getDetail')->name('export-import.alert-detail');
        Route::get('/report-rekonsiliasi-ceisa', 'ReportRekonsiliasi')->name('report-rekonsiliasi-ceisa');
        Route::get('/export-rekonsiliasi-ceisa', 'ExportReportRekonsiliasi')->name('export-rekonsiliasi-ceisa');
        Route::get('/report-ceisa-detail', 'ReportCeisaDetail')->name('report-ceisa-detail');
        Route::get('/export-ceisa-detail', 'ExportReportCeisaDetail')->name('export-ceisa-detail');
        Route::get('/report-signalbit-bc', 'ReportSignalbitBC')->name('report-signalbit-bc');
        Route::get('/export-excel-report-signalbit-bc', 'ExportReportSignalbitBC')->name('export-excel-report-signalbit-bc');
    });

    Route::controller(InvoiceEximController::class)->prefix("invoice-exim")->middleware('role:export_import')->group(function () {
        Route::get('/local', 'local')->name('invoice-exim-local');
        Route::get('/export', 'export')->name('invoice-exim-export');
        Route::get('/local/data', 'dataLocal')->name('invoice-exim-local-data');
        Route::get('/export/data', 'dataExport')->name('invoice-exim-export-data');
        Route::get('/local/create', 'createLocal')->name('invoice-exim-local-create');
        Route::get('/export/create', 'createExport')->name('invoice-exim-export-create');
        Route::get('/kode-negara', 'kodeNegara')->name('invoice-exim-kode-negara');
        Route::get('/brand', 'daftarMerek')->name('invoice-exim-brand');
        Route::get('/nomor-invoice', 'nomorInvoice')->name('invoice-exim-nomor');
        Route::get('/sj', 'daftarSj')->name('invoice-exim-sj');
        Route::get('/ws', 'daftarWs')->name('invoice-exim-ws');
        Route::get('/riwayat', 'riwayat')->name('invoice-exim-riwayat');
        Route::post('/local/simpan', 'simpanLocal')->name('invoice-exim-local-simpan');
        Route::post('/export/simpan', 'simpanExport')->name('invoice-exim-export-simpan');
        Route::get('/local/{id}/edit', 'editLocal')->name('invoice-exim-local-edit');
        Route::post('/local/perbarui', 'perbaruiLocal')->name('invoice-exim-local-perbarui');
        Route::post('/local/batal', 'batalLocal')->name('invoice-exim-local-batal');
        Route::get('/local/detail', 'detailLocal')->name('invoice-exim-local-detail');
        Route::get('/local/pdf', 'pdfLocal')->name('invoice-exim-local-pdf');
        Route::get('/local/pdf-ringkas', 'pdfLocalRingkas')->name('invoice-exim-local-pdf-ringkas');
        Route::get('/local/pdf-knitting', 'pdfLocalKnitting')->name('invoice-exim-local-pdf-knitting');
        Route::get('/local/excel', 'excelLocal')->name('invoice-exim-local-excel');
        Route::get('/local/excel-ringkas', 'excelLocalRingkas')->name('invoice-exim-local-excel-ringkas');
        Route::get('/local/excel-knitting', 'excelLocalKnitting')->name('invoice-exim-local-excel-knitting');
        Route::get('/export/{id}/edit', 'editExport')->name('invoice-exim-export-edit');
        Route::post('/export/perbarui', 'perbaruiExport')->name('invoice-exim-export-perbarui');
        Route::post('/export/batal', 'batalExport')->name('invoice-exim-export-batal');
        Route::get('/export/detail', 'detailExport')->name('invoice-exim-export-detail');
        Route::get('/export/pdf', 'pdfExport')->name('invoice-exim-export-pdf');
        Route::get('/export/excel', 'excelExport')->name('invoice-exim-export-excel');
        // Tombol Export di layar daftar - daftar yang sedang tersaring jadi Excel.
        Route::get('/local/excel-daftar', 'excelDaftarLocal')->name('invoice-exim-local-excel-daftar');
        Route::get('/export/excel-daftar', 'excelDaftarExport')->name('invoice-exim-export-excel-daftar');
    });

    // Panduan Export Import
    Route::controller(PanduanExportImportController::class)->prefix("panduan-export-import")->middleware('role:export_import')->group(function () {
        Route::get('/', 'index')->name('panduan-export-import');
        Route::get('/export-pdf', 'exportPdf')->name('export-panduan-export-import');
    });

    Route::controller(DokumenPabeanController::class)->prefix("dokumen-pabean")->middleware('role:export_import')->group(function () {
        Route::get('/', 'index')->name('dokumen-pabean-index');
        Route::get('/{id}/edit', 'edit')->name('dokumen-pabean-edit')->where('id', '.*');
        Route::post('/send/{id}', 'sendCeisa')->name('dokumen-pabean-send')->where('id', '.*');
        Route::put('/update-draft/{id}', 'updateDraft')->name('dokumen-pabean-update_draft')->where('id', '.*');
        Route::get('/get-draft-status/{noAju}', 'getDraftData')->name('dokumen-pabean-status')->where('noAju', '.*');
        Route::delete('/delete-ceisa-draft/{noAju}', 'deleteDraft')->name('dokumen-pabean-delete-draft')->where('noAju', '.*');
        Route::get('/get-status-periode', 'getStatusPeriode')->name('dokumen-pabean-status-periode');
        Route::get('/get-respon-status/{noAju}', 'getResponData')->name('dokumen-pabean-respon')->where('noAju', '.*');
        Route::post('/rollback-status/{id}', 'rollbackStatus')->name('dokumen-pabean-rollback')->where('id', '.*');
        Route::post('/sync-bcno/{noAju}', 'syncBcNo')->name('dokumen-pabean-sync-bcno')->where('noAju', '.*');
        Route::post('/send-batch-ceisa', 'sendBatchCeisa')->name('dokumen-pabean-send-batch-ceisa');

        // BC 4.0 routes

        Route::get('/dokumen-pabean/edit-batch-bc40/{ids}', 'editBatchBc40')->name('dokumen-pabean-edit-batch-bc40');
        Route::put('/dokumen-pabean/update-draft-batch-bc40/{ids}', 'updateDraftBatchBc40')->name('dokumen-pabean-update_draft_batch_bc40');

        // BC 2.3 routes
        Route::get('/{id}/edit-bc23', 'editBc23')->name('dokumen-pabean-edit-bc23')->where('id', '.*');
        Route::put('/update-draft-bc23/{id}', 'updateDraftBc23')->name('dokumen-pabean-update_draft_bc23')->where('id', '.*');
        Route::post('/send-bc23/{id}', 'sendCeisaBc23')->name('dokumen-pabean-send-bc23')->where('id', '.*');
        Route::get('/dokumen-pabean/edit-batch-bc23/{ids}', 'editBatchBc23')->name('dokumen-pabean-edit-batch-bc23');
        Route::put('/dokumen-pabean/update-draft-batch-bc23/{ids}', 'updateDraftBatchBc23')->name('dokumen-pabean-update_draft_batch_bc23');

        // BC 2.7 routes
        Route::get('/{id}/edit-bc27', 'editBc27')->name('dokumen-pabean-edit-bc27')->where('id', '.*');
        Route::put('/update-draft-bc27/{id}', 'updateDraftBc27')->name('dokumen-pabean-update_draft_bc27')->where('id', '.*');
        Route::post('/send-bc27/{id}', 'sendCeisaBc27')->name('dokumen-pabean-send-bc27')->where('id', '.*');
        Route::get('/dokumen-pabean/edit-batch-bc27/{ids}', 'editBatchBc27')->name('dokumen-pabean-edit-batch-bc27');
        Route::put('/dokumen-pabean/update-draft-batch-bc27/{ids}', 'updateDraftBatchBc27')->name('dokumen-pabean-update_draft_batch_bc27');

        // BC 3.0 routes
        Route::get('/{id}/edit-bc30', 'editBc30')->name('dokumen-pabean-edit-bc30')->where('id', '.*');
        Route::put('/update-draft-bc30/{id}', 'updateDraftBc30')->name('dokumen-pabean-update_draft_bc30')->where('id', '.*');
        Route::post('/send-bc30/{id}', 'sendCeisaBc30')->name('dokumen-pabean-send-bc30')->where('id', '.*');
        Route::get('/dokumen-pabean/edit-batch-bc30/{ids}', 'editBatchBc30')->name('dokumen-pabean-edit-batch-bc30');
        Route::put('/dokumen-pabean/update-draft-batch-bc30/{ids}', 'updateDraftBatchBc30')->name('dokumen-pabean-update_draft_batch_bc30');
        Route::get('/{id}/edit-trial-bc30', 'editBcTrial30')->name('dokumen-pabean-edit-bc30-trial')->where('id', '.*');

        // BC 3.3 routes
        Route::get('/{id}/edit-bc33', 'editBc33')->name('dokumen-pabean-edit-bc33')->where('id', '.*');
        Route::put('/update-draft-bc33/{id}', 'updateDraftBc33')->name('dokumen-pabean-update_draft_bc33')->where('id', '.*');
        Route::post('/send-bc33/{id}', 'sendCeisaBc33')->name('dokumen-pabean-send-bc33')->where('id', '.*');
        Route::get('/dokumen-pabean/edit-batch-bc33/{ids}', 'editBatchBc33')->name('dokumen-pabean-edit-batch-bc33');
        Route::put('/dokumen-pabean/update-draft-batch-bc33/{ids}', 'updateDraftBatchBc33')->name('dokumen-pabean-update_draft_batch_bc33');


        // BC 4.1 routes
        Route::get('/{id}/edit-bc41', 'editBc41')->name('dokumen-pabean-edit-bc41')->where('id', '.*');
        Route::put('/update-draft-bc41/{id}', 'updateDraftBc41')->name('dokumen-pabean-update_draft_bc41')->where('id', '.*');
        Route::post('/send-bc41/{id}', 'sendCeisaBc41')->name('dokumen-pabean-send-bc41')->where('id', '.*');
        Route::get('/dokumen-pabean/edit-batch-bc41/{ids}', 'editBatchBc41')->name('dokumen-pabean-edit-batch-bc41');
        Route::put('/dokumen-pabean/update-draft-batch-bc41/{ids}', 'updateDraftBatchBc41')->name('dokumen-pabean-update_draft_batch_bc41');


        // BC 2.5 routes
        Route::get('/{id}/edit-bc25', 'editBc25')->name('dokumen-pabean-edit-bc25')->where('id', '.*');
        Route::put('/update-draft-bc25/{id}', 'updateDraftBc25')->name('dokumen-pabean-update_draft_bc25')->where('id', '.*');
        Route::post('/send-bc25/{id}', 'sendCeisaBc25')->name('dokumen-pabean-send-bc25')->where('id', '.*');
        Route::get('/dokumen-pabean/edit-batch-bc25/{ids}', 'editBatchBc25')->name('dokumen-pabean-edit-batch-bc25');
        Route::put('/dokumen-pabean/update-draft-batch-bc25/{ids}', 'updateDraftBatchBc25')->name('dokumen-pabean-update_draft_batch_bc25');


        // BC 2.6.1 routes
        Route::get('/{id}/edit-bc261', 'editBc261')->name('dokumen-pabean-edit-bc261')->where('id', '.*');
        Route::put('/update-draft-bc261/{id}', 'updateDraftBc261')->name('dokumen-pabean-update_draft_bc261')->where('id', '.*');
        Route::post('/send-bc261/{id}', 'sendCeisaBc261')->name('dokumen-pabean-send-bc261')->where('id', '.*');
        Route::get('/dokumen-pabean/edit-batch-bc261/{ids}', 'editBatchBc261')->name('dokumen-pabean-edit-batch-bc261');
        Route::put('/dokumen-pabean/update-draft-batch-bc261/{ids}', 'updateDraftBatchBc261')->name('dokumen-pabean-update_draft_batch_bc261');

        // BC 2.6.2 routes
        Route::get('/{id}/edit-bc262', 'editBc262')->name('dokumen-pabean-edit-bc262')->where('id', '.*');
        Route::put('/update-draft-bc262/{id}', 'updateDraftBc262')->name('dokumen-pabean-update_draft_bc262')->where('id', '.*');
        Route::post('/send-bc262/{id}', 'sendCeisaBc262')->name('dokumen-pabean-send-bc262')->where('id', '.*');
        Route::get('/dokumen-pabean/edit-batch-bc262/{ids}', 'editBatchBc262')->name('dokumen-pabean-edit-batch-bc262');
        Route::put('/dokumen-pabean/update-draft-batch-bc262/{ids}', 'updateDraftBatchBc262')->name('dokumen-pabean-update_draft_batch_bc262');

        Route::get('/master_kantor', 'master_kantor')->name('master_kantor');
        Route::post('/master_kantor_store', 'master_kantor_store')->name('master_kantor_store');
        Route::post('/master_kantor_update/{id}', 'master_kantor_update')->name('master_kantor_update');
        Route::post('/master_kantor_delete/{id}', 'master_kantor_delete')->name('master_kantor_delete');
    });

    // WHS Soljer
    Route::controller(PenerimaanGudangInputanController::class)->prefix("penerimaan-gudang-inputan")->middleware('role:warehouse')->group(function () {
        Route::get('/', 'index')->name('penerimaan-gudang-inputan');
        Route::get('/create', 'create')->name('create-penerimaan-gudang-inputan');
        Route::post('/store', 'store')->name('store-penerimaan-gudang-inputan');
        Route::get('/edit/{id}', 'edit')->name('edit-penerimaan-gudang-inputan');
        Route::put('/update/{id}', 'update')->name('update-penerimaan-gudang-inputan');
        Route::put('/cancel/{id}', 'cancel')->name('cancel-penerimaan-gudang-inputan');
        Route::get('/print-sj/{id}', 'printSj')->name('print-sj-penerimaan-gudang-inputan');
        Route::get('/print-barcode/{id}', 'printBarcode')->name('print-barcode-penerimaan-gudang-inputan');
        Route::get('/contoh-upload-import', 'contohUploadImport')->name('contoh-upload-import-penerimaan-gudang-inputan');
        Route::post('/import-data', 'importData')->name('import-data-penerimaan-gudang-inputan');
    });

    Route::controller(PenerimaanGudangInputanAccesoriesController::class)->prefix("penerimaan-gudang-inputan-accesories")->middleware('role:warehouse')->group(function () {
        Route::get('/', 'index')->name('penerimaan-gudang-inputan-accesories');
        Route::get('/create', 'create')->name('create-penerimaan-gudang-inputan-accesories');
        Route::post('/store', 'store')->name('store-penerimaan-gudang-inputan-accesories');
        Route::get('/edit/{id}', 'edit')->name('edit-penerimaan-gudang-inputan-accesories');
        Route::put('/update/{id}', 'update')->name('update-penerimaan-gudang-inputan-accesories');
        Route::put('/cancel/{id}', 'cancel')->name('cancel-penerimaan-gudang-inputan-accesories');
        Route::get('/print-sj/{id}', 'printSj')->name('print-sj-penerimaan-gudang-inputan-accesories');
        Route::get('/print-barcode/{id}', 'printBarcode')->name('print-barcode-penerimaan-gudang-inputan-accesories');
        Route::get('/contoh-upload-import', 'contohUploadImport')->name('contoh-upload-import-penerimaan-gudang-inputan-accesories');
        Route::post('/import-data', 'importData')->name('import-data-penerimaan-gudang-inputan-accesories');
    });

    Route::controller(PenerimaanGudangInputanFgController::class)->prefix("penerimaan-gudang-inputan-fg")->middleware('role:warehouse')->group(function () {
        Route::get('/', 'index')->name('penerimaan-gudang-inputan-fg');
        Route::get('/create', 'create')->name('create-penerimaan-gudang-inputan-fg');
        Route::post('/store', 'store')->name('store-penerimaan-gudang-inputan-fg');
        Route::get('/edit/{id}', 'edit')->name('edit-penerimaan-gudang-inputan-fg');
        Route::put('/update/{id}', 'update')->name('update-penerimaan-gudang-inputan-fg');
        Route::put('/cancel/{id}', 'cancel')->name('cancel-penerimaan-gudang-inputan-fg');
        Route::get('/print-sj/{id}', 'printSj')->name('print-sj-penerimaan-gudang-inputan-fg');
        Route::get('/print-barcode/{id}', 'printBarcode')->name('print-barcode-penerimaan-gudang-inputan-fg');
        Route::get('/contoh-upload-import', 'contohUploadImport')->name('contoh-upload-import-penerimaan-gudang-inputan-fg');
        Route::post('/import-data', 'importData')->name('import-data-penerimaan-gudang-inputan-fg');
    });

    Route::controller(PengeluaranGudangInputanController::class)->prefix("pengeluaran-gudang-inputan")->middleware('role:warehouse')->group(function () {
        Route::get('/', 'index')->name('pengeluaran-gudang-inputan');
        Route::get('/create', 'create')->name('create-pengeluaran-gudang-inputan');
        Route::post('/store', 'store')->name('store-pengeluaran-gudang-inputan');
        Route::get('/edit/{id}', 'edit')->name('edit-pengeluaran-gudang-inputan');
        Route::put('/update/{id}', 'update')->name('update-pengeluaran-gudang-inputan');
        Route::put('/cancel/{id}', 'cancel')->name('cancel-pengeluaran-gudang-inputan');
        Route::get('/print-sj/{id}', 'printSj')->name('print-sj-pengeluaran-gudang-inputan');
        Route::get('/print-barcode/{id}', 'printBarcode')->name('print-barcode-pengeluaran-gudang-inputan');
        Route::get('/get-data-barcode', 'getDataBarcode')->name('get-data-barcode-pengeluaran-gudang-inputan');
    });


    Route::controller(PurchasingController::class)->prefix("purchasing")->middleware('role:purchasing')->group(function () {
        Route::get('/', 'index')->name('purchasing');
        Route::get('/list-data', 'index')->name('index-purchase-order');
        Route::get('/count-data', 'countData')->name('count-purchase-order');
        Route::get('/create', 'create')->name('create-purchase-order');
        Route::post('/store', 'store')->name('store-purchase-order');
        Route::get('/get-items-by-bom', 'getItemsByBom')->name('get-items-by-bom');
        Route::get('/edit/{id}', 'edit')->name('edit-purchase-order');
        Route::post('/update/{id}', 'update')->name('update-purchase-order');
        Route::get('/show/{id}', 'show')->name('show-purchase-order');
        Route::post('/update-date/{id}', 'updateDate')->name('update-date-purchase-order');
        Route::get('/approval', 'approval')->name('approval-purchase-order');
        Route::post('/approve/{id}', 'approve')->name('approve-purchase-order');
        Route::get('/export-excel/{id}', 'exportExcel')->name('export-purchase-order');
        Route::post('/cancel/{id}', 'cancel')->name('cancel-purchase-order');
        Route::post('restore/{id}', 'restore')->name('restore-purchase-order');
    });

    Route::controller(BookingStockController::class)->prefix("booking-stock")->middleware('role:purchasing')->group(function () {
        Route::get('/', 'index')->name('booking-stock');
        Route::get('/create', 'create')->name('booking-stock-create');
        Route::post('/store', 'store')->name('booking-stock-store');
        Route::get('/get-items/{jenis}', 'getItems')->name('booking-stock-get-items');
        Route::delete('/delete/{id}', 'delete')->name('booking-stock-delete');
        Route::get('/export-excel', 'exportExcel')->name('booking-stock-export');
        Route::get('/get-ws-asal', 'getWsAsal')->name('booking-stock-get-ws-asal');
    });

    // General Request (database nds: general_requests & general_request_items)
    Route::controller(GeneralRequestController::class)->prefix("general-request")->middleware('role:purchasing')->group(function () {
        Route::get('/', 'index')->name('general-request');
        Route::post('/simpan', 'simpan')->name('general-request-simpan');
        Route::get('/barang', 'cariBarang')->name('general-request-barang');
        Route::get('/barang/gambar', 'gambarBarang')->name('general-request-gambar');
        Route::post('/ajukan', 'ajukan')->name('general-request-ajukan');
        Route::post('/batal', 'batal')->name('general-request-batal');
        Route::get('/pdf/{id}', 'cetakPdf')->whereNumber('id')->name('general-request-pdf');
        Route::get('/export-excel', 'exportExcel')->name('general-request-export-excel');
        Route::get('/data', 'requestData')->name('general-request-data');
        Route::get('/role-access', 'roleAccessData')->name('general-request-role-access');
        Route::post('/role-access/simpan', 'roleAccessSimpan')->name('general-request-role-access-simpan');
        Route::get('/role-department', 'roleDepartmentData')->name('general-request-role-department');
        Route::post('/role-department/simpan', 'roleDepartmentSimpan')->name('general-request-role-department-simpan');
    });

    // Approval General Request: semua user login (approver dipilih pemohon, tidak harus role purchasing)
    Route::controller(GeneralRequestController::class)->prefix("general-request/approval")->group(function () {
        Route::get('/', 'approvalIndex')->name('general-request-approval');
        Route::post('/setuju', 'approvalSetuju')->name('general-request-approval-setuju');
        Route::post('/tolak', 'approvalTolak')->name('general-request-approval-tolak');
        Route::get('/pdf/{id}', 'cetakPdf')->whereNumber('id')->name('general-request-approval-pdf');
    });

    Route::controller(PurchasingDashboardController::class)->middleware('role:purchasing')->group(function () {
        Route::get('/dashboard_purchasing', 'dashboard_purchasing')->name('dashboard-purchasing');
        Route::get('/dashboard-list-po', 'get_list_po_status')->name('dashboard-list-po');
    });

    Route::controller(PurchasingReportController::class)->prefix("report")->middleware('role:purchasing')->group(function () {
        Route::get('/item-report', 'itemReport')->name('item-report-purchasing');
        Route::get('/item-report/export', 'exportItemReport')->name('export-item-report-purchasing');
        Route::get('/history-item-purchasing', 'historyItemPurchasing')->name('history-item-purchasing');
        Route::get('/history-item-purchasing/search-item', 'searchItemPurchasing')->name('history-item-purchasing-search-item');
        Route::get('/history-item-purchasing/export', 'exportHistoryItemPurchasing')->name('history-item-purchasing-export');
    });

    // Panduan Purchasing
    Route::controller(PanduanPurchasingController::class)->prefix("panduan-purchasing")->middleware('role:purchasing')->group(function () {
        Route::get('/', 'index')->name('panduan-purchasing');
        Route::get('/export-pdf', 'exportPdf')->name('export-panduan-purchasing');
    });

    Route::controller(PengeluaranGudangInputanAccesoriesController::class)->prefix("pengeluaran-gudang-inputan-accesories")->middleware('role:warehouse')->group(function () {
        Route::get('/', 'index')->name('pengeluaran-gudang-inputan-accesories');
        Route::get('/create', 'create')->name('create-pengeluaran-gudang-inputan-accesories');
        Route::post('/store', 'store')->name('store-pengeluaran-gudang-inputan-accesories');
        Route::get('/edit/{id}', 'edit')->name('edit-pengeluaran-gudang-inputan-accesories');
        Route::put('/update/{id}', 'update')->name('update-pengeluaran-gudang-inputan-accesories');
        Route::put('/cancel/{id}', 'cancel')->name('cancel-pengeluaran-gudang-inputan-accesories');
        Route::get('/print-sj/{id}', 'printSj')->name('print-sj-pengeluaran-gudang-inputan-accesories');
        Route::get('/print-barcode/{id}', 'printBarcode')->name('print-barcode-pengeluaran-gudang-inputan-accesories');
        Route::get('/get-data-barcode', 'getDataBarcode')->name('get-data-barcode-pengeluaran-gudang-inputan-accesories');
    });

    Route::controller(PengeluaranGudangInputanFgController::class)->prefix("pengeluaran-gudang-inputan-fg")->middleware('role:warehouse')->group(function () {
        Route::get('/', 'index')->name('pengeluaran-gudang-inputan-fg');
        Route::get('/create', 'create')->name('create-pengeluaran-gudang-inputan-fg');
        Route::post('/store', 'store')->name('store-pengeluaran-gudang-inputan-fg');
        Route::get('/edit/{id}', 'edit')->name('edit-pengeluaran-gudang-inputan-fg');
        Route::put('/update/{id}', 'update')->name('update-pengeluaran-gudang-inputan-fg');
        Route::put('/cancel/{id}', 'cancel')->name('cancel-pengeluaran-gudang-inputan-fg');
        Route::get('/print-sj/{id}', 'printSj')->name('print-sj-pengeluaran-gudang-inputan-fg');
        Route::get('/print-barcode/{id}', 'printBarcode')->name('print-barcode-pengeluaran-gudang-inputan-fg');
        Route::get('/get-data-barcode', 'getDataBarcode')->name('get-data-barcode-pengeluaran-gudang-inputan-fg');
    });

    Route::controller(LaporanPenerimaanPerKategoriController::class)->prefix("laporan-penerimaan-per-kategori")->middleware('role:warehouse')->group(function () {
        Route::get('/', 'index')->name('laporan-penerimaan-per-kategori');
        Route::post('/export', 'export')->name('export-laporan-penerimaan-per-kategori');
    });

    Route::controller(LaporanPengeluaranPerKategoriController::class)->prefix("laporan-pengeluaran-per-kategori")->middleware('role:warehouse')->group(function () {
        Route::get('/', 'index')->name('laporan-pengeluaran-per-kategori');
        Route::post('/export', 'export')->name('export-laporan-pengeluaran-per-kategori');
    });

    Route::controller(LaporanMutasiPerKategoriController::class)->prefix("laporan-mutasi-per-kategori")->middleware('role:warehouse')->group(function () {
        Route::get('/', 'index')->name('laporan-mutasi-per-kategori');
        Route::post('/export', 'export')->name('export-laporan-mutasi-per-kategori');
    });

    Route::controller(MasterBarangPerKategoriController::class)->prefix("master-barang-per-kategori")->middleware('role:warehouse')->group(function () {
        Route::get('/', 'index')->name('master-barang-per-kategori');
        Route::post('/export', 'export')->name('export-master-barang-per-kategori');
        Route::post('/export-history', 'exportHistory')->name('export-history-master-barang-per-kategori');
        Route::get('/history-fabric', 'historyFabric')->name('history-fabric-master-barang-per-kategori');
        Route::get('/history-detail-fabric', 'historyDetailFabric')->name('history-detail-fabric-master-barang-per-kategori');
        Route::get('/history-accesories', 'historyAccesories')->name('history-accesories-master-barang-per-kategori');
        Route::get('/history-detail-accesories', 'historyDetailAccesories')->name('history-detail-accesories-master-barang-per-kategori');
        Route::get('/history-fg', 'historyFg')->name('history-fg-master-barang-per-kategori');
        Route::get('/history-detail-fg', 'historyDetailFg')->name('history-detail-fg-master-barang-per-kategori');
    });

    Route::controller(MasterLokasiWhsSoljerController::class)->prefix("master-lokasi-whs-soljer")->middleware('role:warehouse')->group(function () {
        Route::get('/', 'index')->name('master-lokasi-whs-soljer');
        Route::get('/create', 'create')->name('create-lokasi-master-lokasi-whs-soljer');
        Route::post('/store', 'store')->name('store-lokasi-master-lokasi-whs-soljer');
        Route::get('/update/{id?}', 'update')->name('update-lokasi-master-lokasi-whs-soljer');
        Route::get('/updatestatus', 'updatestatus')->name('updatestatus-master-lokasi-whs-soljer');
        Route::get('/simpanedit', 'simpanedit')->name('simpan-edit-master-lokasi-whs-soljer');
        Route::post('/print-lokasi/{id?}', 'printlokasi')->name('print-lokasi-master-lokasi-whs-soljer');
        Route::post('/print-lokasi-fg/{id?}', 'printlokasifg')->name('print-lokasi-fg-master-lokasi-whs-soljer');
        Route::post('/print-lokasi-all', 'printLokasiAll')->name('print-lokasi-all-master-lokasi-whs-soljer');
    });

    Route::controller(MasterKoliWhsSoljerController::class)->prefix("master-koli-whs-soljer")->middleware('role:warehouse')->group(function () {
        Route::get('/', 'index')->name('master-koli-whs-soljer');
        Route::post('/store', 'store')->name('store-master-koli-whs-soljer');
        Route::put('/delete/{id}', 'delete')->name('delete-master-koli-whs-soljer');
        Route::get('/print-barcode/{id}', 'printBarcode')->name('print-barcode-master-koli-whs-soljer');
    });

    Route::controller(ReportOutputPackingLineController::class)->prefix("report-output-packing-line")->middleware('packing')->group(function () {
        Route::get('/', 'index')->name('report-output-packing-line');
        Route::post('/export', 'export')->name('export-report-output-packing-line');
    });

    Route::controller(MutasiRakController::class)->prefix("mutasi-rak")->middleware('role:warehouse')->group(function () {
        Route::get('/', 'index')->name('mutasi-rak');
        Route::get('/create', 'create')->name('create-mutasi-rak');
        Route::post('/store', 'store')->name('store-mutasi-rak');
        Route::get('/edit/{id}', 'edit')->name('edit-mutasi-rak');
        Route::put('/update/{id}', 'update')->name('update-mutasi-rak');
        Route::put('/cancel/{id}', 'cancel')->name('cancel-mutasi-rak');
        Route::get('/print-sj/{id}', 'printSj')->name('print-sj-mutasi-rak');
        Route::get('/print-barcode/{id}', 'printBarcode')->name('print-barcode-mutasi-rak');
        Route::get('/get-data-barcode', 'getDataBarcode')->name('get-data-barcode-mutasi-rak');
    });

    // Panduan Whs Soljer
    Route::controller(PanduanWhsSoljerController::class)->prefix("panduan-whs-soljer")->middleware('role:warehouse')->group(function () {
        Route::get('/', 'index')->name('panduan-whs-soljer');
        Route::get('/export-pdf', 'exportPdf')->name('export-panduan-whs-soljer');
    });

    Route::middleware(['role:sewing'])->prefix('report-sewing')->group(function () {

        Route::get('/sentral', [SewingOutputReportController::class, 'index'])->name('sewing.report.index');

        Route::controller(SewingOutputReportController::class)->prefix('output')->group(function () {
            Route::get('/data', 'getData')->name('report.output.data');
            Route::get('/export', 'exportExcel')->name('report.output.export');
        });

        Route::controller(SewingDefectReportController::class)->prefix('defect')->group(function () {
            Route::get('/data', 'getData')->name('report.defect.data');
            Route::get('/export', 'exportExcel')->name('report.defect.export');
        });

        Route::controller(SewingMendingReportController::class)->prefix('mending')->group(function () {
            Route::get('/data', 'getData')->name('report.mending.data');
            Route::get('/export', 'exportExcel')->name('report.mending.export');
        });

        Route::controller(SewingSpotcleaningReportController::class)->prefix('spotcleaning')->group(function () {
            Route::get('/data', 'getData')->name('report.spotcleaning.data');
            Route::get('/export', 'exportExcel')->name('report.spotcleaning.export');
        });

        Route::controller(SewingReworkReportController::class)->prefix('rework')->group(function () {
            Route::get('/data', 'getData')->name('report.rework.data');
            Route::get('/export', 'exportExcel')->name('report.rework.export');
        });

        Route::controller(SewingReworkMendingReportController::class)->prefix('rework-mending')->group(function () {
            Route::get('/data', 'getData')->name('report.rework_mending.data');
            Route::get('/export', 'exportExcel')->name('report.rework_mending.export');
        });


        Route::controller(SewingReworkSpotcleaningReportController::class)->prefix('rework-spotcleaning')->group(function () {
            Route::get('/data', 'getData')->name('report.rework_spotcleaning.data');
            Route::get('/export', 'exportExcel')->name('report.rework_spotcleaning.export');
        });

        Route::controller(SewingRejectReportController::class)->prefix('reject')->group(function () {
            Route::get('/data', 'getData')->name('report.reject.data');
            Route::get('/export', 'exportExcel')->name('report.reject.export');
        });

        Route::controller(SewingTerimaRejectReportController::class)->prefix('terima-reject')->group(function () {
            Route::get('/data', 'getData')->name('report.terima_reject.data');
            Route::get('/export', 'exportExcel')->name('report.terima_reject.export');
        });
    });

    Route::middleware(['role:sewing'])->prefix('report-finishing')->group(function () {
        Route::get('/sentral', [FinishingOutputReportController::class, 'index'])->name('finishing.report.index');

        Route::controller(FinishingOutputReportController::class)->prefix('output')->group(function () {
            Route::get('/data', 'getData')->name('report.f_output.data');
            Route::get('/export', 'exportExcel')->name('report.f_output.export');
        });

        Route::prefix('defect')->group(function () {
            Route::get('/sewing/data', [FinishingDefectReportController::class, 'getData'])->name('report.f_defect_sewing.data');
            Route::get('/mending/data', [FinishingMendingReportController::class, 'getData'])->name('report.f_defect_mending.data');
            Route::get('/spotcleaning/data', [FinishingSpotcleaningReportController::class, 'getData'])->name('report.f_defect_spot.data');
            Route::get('/sewing/export', [FinishingDefectReportController::class, 'exportExcel'])->name('report.f_defect_sewing.export');
            Route::get('/mending/export', [FinishingMendingReportController::class, 'exportExcel'])->name('report.f_defect_mending.export');
            Route::get('/spotcleaning/export', [FinishingSpotcleaningReportController::class, 'exportExcel'])->name('report.f_defect_spot.export');
        });

        Route::prefix('rework')->group(function () {
            Route::controller(FinishingReworkSewingReportController::class)->prefix('sewing')->group(function () {
                Route::get('/data', 'getData')->name('report.f_rework_sewing.data');
                Route::get('/export', 'exportExcel')->name('report.f_rework_sewing.export');
            });
            Route::controller(FinishingReworkMendingReportController::class)->prefix('mending')->group(function () {
                Route::get('/data', 'getData')->name('report.f_rework_mending.data');
                Route::get('/export', 'exportExcel')->name('report.f_rework_mending.export');
            });
            Route::controller(FinishingReworkSpotcleaningReportController::class)->prefix('spotcleaning')->group(function () {
                Route::get('/data', 'getData')->name('report.f_rework_spot.data');
                Route::get('/export', 'exportExcel')->name('report.f_rework_spot.export');
            });
        });

        Route::controller(FinishingRejectReportController::class)->prefix('reject')->group(function () {
            Route::get('/data', 'getData')->name('report.f_reject.data');
            Route::get('/export', 'exportExcel')->name('report.f_reject.export');
        });

        Route::controller(FinishingTerimaRejectReportController::class)->prefix('terima-reject')->group(function () {
            Route::get('/data', 'getData')->name('report.f_terima_reject.data');
            Route::get('/export', 'exportExcel')->name('report.f_terima_reject.export');
        });
    });

    Route::middleware(['role:sewing'])->prefix('report-defect-inout')->group(function () {

        Route::get('/sentral', [DefectSewingInReportController::class, 'index'])->name('defect_inout.report.index');

        Route::controller(DefectSewingInReportController::class)->prefix('in')->group(function () {
            Route::get('/data', 'getData')->name('report.defect_in.data');
            Route::get('/export', 'exportExcel')->name('report.defect_in.export');
        });

        Route::controller(DefectSewingOutReportController::class)->prefix('out')->group(function () {
            Route::get('/data', 'getData')->name('report.defect_out.data');
            Route::get('/export', 'exportExcel')->name('report.defect_out.export');
        });
    });

    Route::middleware(['role:sewing'])->prefix('report-defect-mending-inout')->group(function () {

        Route::get('/sentral', [DefectMendingInReportController::class, 'index'])->name('defect_mending_inout.report.index');

        Route::controller(DefectMendingInReportController::class)->prefix('in')->group(function () {
            Route::get('/data', 'getData')->name('report.defect_mending_in.data');
            Route::get('/export', 'exportExcel')->name('report.defect_mending_in.export');
        });

        Route::controller(DefectMendingOutReportController::class)->prefix('out')->group(function () {
            Route::get('/data', 'getData')->name('report.defect_mending_out.data');
            Route::get('/export', 'exportExcel')->name('report.defect_mending_out.export');
        });
    });



    Route::middleware(['role:sewing'])->prefix('report-defect-spotcleaning-inout')->group(function () {

        Route::get('/sentral', [DefectSpotcleaningInReportController::class, 'index'])->name('defect_spotcleaning_inout.report.index');

        Route::controller(DefectSpotcleaningInReportController::class)->prefix('in')->group(function () {
            Route::get('/data', 'getData')->name('report.defect_spotcleaning_in.data');
            Route::get('/export', 'exportExcel')->name('report.defect_spotcleaning_in.export');
        });

        Route::controller(DefectSpotcleaningOutReportController::class)->prefix('out')->group(function () {
            Route::get('/data', 'getData')->name('report.defect_spotcleaning_out.data');
            Route::get('/export', 'exportExcel')->name('report.defect_spotcleaning_out.export');
        });
    });

    Route::controller(ReportPackingLineReturnController::class)->prefix("report-packing-line-return")->middleware('role:packing')->group(function () {
        Route::get('/', 'index')->name('report-packing-line-return');
        Route::post('/export', 'export')->name('export-report-packing-line-return');
    });

    Route::controller(DashboardReportBcController::class)->prefix("dashboard-report-bc")->middleware('role:export_import')->group(function () {
        Route::get('/index', 'index')->name('dashboard-report-bc');
        Route::get('/summary', 'getSummary')->name('dashboard-report-bc.summary');
        Route::get('/v2', 'indexV2')->name('dashboard-report-bc-v2');
        Route::get('/v2/data', 'dataV2')->name('dashboard-report-bc-v2.data');
        Route::get('/v2/export', 'exportV2')->name('dashboard-report-bc-v2.export');
    });

    Route::controller(ReportBcController::class)->prefix("report-bc")->middleware('role:export_import')->group(function () {
        Route::get('/index', 'index')->name('index-report-bc');
        Route::get('/{jenis}/{kategori}/{kategoribarang}', 'showReport')->name('report-bc.show');
        Route::get('/report-bc/mutasi-gudang-jadi', [ReportBcController::class, 'getMutasiGudangJadi'])->name('mutasi-gudang-ajax');
        Route::get('/export_excel_mutasi_barang_jadi', 'export_excel_mutasi_barang_jadi')->name('export_excel_mutasi_barang_jadi');
        Route::get('/export_excel_mutasi_barang_jadi_gudang', 'export_excel_mutasi_barang_jadi_gudang')->name('export_excel_mutasi_barang_jadi_gudang');
        Route::get('/export_excel_pemasukan_bc', 'export_excel_pemasukan_bc')->name('export_excel_pemasukan_bc');
        Route::get('/export_excel_pengeluaran_bc', 'export_excel_pengeluaran_bc')->name('export_excel_pengeluaran_bc');
        Route::get('/export_excel_mutasi_bahan_baku', 'export_excel_mutasi_bahan_baku')->name('export_excel_mutasi_bahan_baku');
        Route::get('/export_excel_mutasi_mesin', 'export_excel_mutasi_mesin')->name('export_excel_mutasi_mesin');
        Route::get('/export_excel_mutasi_barang_sisa', 'export_excel_mutasi_barang_sisa')->name('export_excel_mutasi_barang_sisa');
        Route::get('/export_excel_mutasi_barang_jadi_merge', 'export_excel_mutasi_barang_jadi_merge')->name('export_excel_mutasi_barang_jadi_merge');
        // report
        Route::get('/report-bc/pemasukan', 'getPemasukanData')->name('get_pemasukan_data');
        Route::get('/report-bc/pengeluaran', 'getPengeluaranData')->name('get_pengeluaran_data');
    });

    // Panduan Report BC
    Route::controller(PanduanReportBcController::class)->prefix("panduan-report-bc")->middleware('role:export_import')->group(function () {
        Route::get('/', 'index')->name('panduan-report-bc');
        Route::get('/export-pdf', 'exportPdf')->name('export-panduan-report-bc');
    });

    // Panduan Manage User
    Route::controller(PanduanManageUserController::class)->prefix("panduan-manage-user")->middleware('role:superadmin')->group(function () {
        Route::get('/', 'index')->name('panduan-manage-user');
        Route::get('/export-pdf', 'exportPdf')->name('export-panduan-manage-user');
    });

    // Panduan Worksheet
    Route::controller(PanduanWorksheetController::class)->prefix("panduan-worksheet")->middleware('role:sewing,dc,cutting,stocker')->group(function () {
        Route::get('/', 'index')->name('panduan-worksheet');
        Route::get('/export-pdf', 'exportPdf')->name('export-panduan-worksheet');
    });

    // Panduan Mutasi Mesin
    Route::controller(PanduanMutasiMesinController::class)->prefix("panduan-mutasi-mesin")->middleware('role:asset,machine')->group(function () {
        Route::get('/', 'index')->name('panduan-mutasi-mesin');
        Route::get('/export-pdf', 'exportPdf')->name('export-panduan-mutasi-mesin');
    });

    Route::controller(WipAdjustmentController::class)->prefix("wip-adjustment")->middleware('packing')->group(function () {
        Route::get('/', 'index')->name("wip-adjustment");
        Route::get('/contoh-upload-import', 'contohUploadImport')->name('contoh-upload-import-wip-adjustment');
        Route::post('/import-data', 'importData')->name('import-data-wip-adjustment');
        Route::post('/store', 'store')->name('store-wip-adjustment');
        Route::post('/delete', 'delete')->name('delete-wip-adjustment');
        Route::post('/get-data', 'getData')->name('get-data-wip-adjustment');
        Route::post('/cancel', 'cancel')->name('cancel-wip-adjustment');
        Route::get('/export-excel', 'exportExcel')->name('export-excel-wip-adjustment');
    });
});

// Update Data Ceisa (menu di Export Import > Proses), bisa dibuka user export import dan accounting
Route::controller(AccountingController::class)->prefix("accounting")->middleware('role:accounting,export_import')->group(function () {
    Route::get('/update-data-ceisa', 'UpdateData')->name('update-data-ceisa');
    Route::get('/create', 'create')->name('create-update-ceisa');
    Route::get('/get-data-ceisa', 'getData')->name('get-data-ceisa');
    Route::post('/store', 'store')->name('store-update-ceisa');
    Route::get('/cancel-keterangan-ceisa', 'CancelDataCeisa')->name('cancel-keterangan-ceisa');
    Route::get('/edit-keterangan-ceisa', 'EditDataCeisa')->name('edit-keterangan-ceisa');
});

// Panduan Accounting
Route::controller(PanduanAccountingController::class)->prefix("panduan-accounting")->middleware(['auth', 'role:accounting'])->group(function () {
    Route::get('/', 'index')->name('panduan-accounting');
    Route::get('/export-pdf', 'exportPdf')->name('export-panduan-accounting');
});

// Accounting
Route::controller(AccountingController::class)->prefix("accounting")->middleware('role:accounting')->group(function () {
    // get worksheet
    Route::get('/', 'index')->name('accounting');

    // Memo Permintaan Pembayaran
    Route::get('/memo', 'memoIndex')->name('accounting-memo');
    Route::get('/memo/create', 'memoCreate')->name('accounting-memo-create');
    Route::post('/memo/store', 'memoStore')->name('accounting-memo-store');
    Route::get('/memo/edit/{id}', 'memoEdit')->name('accounting-memo-edit');
    Route::put('/memo/update/{id}', 'memoUpdate')->name('accounting-memo-update');
    Route::delete('/memo/delete/{id}', 'memoDelete')->name('accounting-memo-delete');
    Route::get('/memo/pdf/{id}', 'memoPrintPdf')->name('accounting-memo-pdf');
    // Route::get('/report-rekonsiliasi-ceisa', 'ReportRekonsiliasi')->name('report-rekonsiliasi-ceisa');
    // Route::get('/export-rekonsiliasi-ceisa', 'ExportReportRekonsiliasi')->name('export-rekonsiliasi-ceisa');
    // Route::get('/report-ceisa-detail', 'ReportCeisaDetail')->name('report-ceisa-detail');
    // Route::get('/export-ceisa-detail', 'ExportReportCeisaDetail')->name('export-ceisa-detail');

    // Route::get('/report-signalbit-bc', 'ReportSignalbitBC')->name('report-signalbit-bc');
    // Route::get('/export-excel-report-signalbit-bc', 'ExportReportSignalbitBC')->name('export-excel-report-signalbit-bc');
});



// Route::get('/dashboard-chart', function () {
//    return view('cutting.chart.dashboard-chart');
// });
Route::get('/trigger', function () {
    event(new TestEvent('This is realtime data'));
    return response()->json(['status' => 'Event sent testing']);
});

//warehouse
// Route::get('/dashboard-warehouse', function () {
//     return view('dashboard-fabric', ['page' => 'dashboard-warehouse']);
// })->middleware('auth')->name('dashboard-warehouse');

//fg stock
Route::get('/dashboard-fg-stock', function () {
    return view('dashboard', ['page' => 'dashboard-fg-stock']);
})->middleware('auth')->name('dashboard-fg-stock');

//Finish Good
Route::get('/dashboard-finish-good', function () {
    return view('dashboard', ['page' => 'dashboard-finish-good']);
})->middleware('auth')->name('dashboard-finish-good');

//Report Doc
Route::get('/dashboard-report-doc', function () {
    return view('dashboard', ['page' => 'dashboard-report-doc']);
})->middleware('auth')->name('dashboard-report-doc');

//GA
Route::get('/dashboard-ga', function () {
    return view('dashboard', ['page' => 'dashboard-ga']);
})->middleware('auth')->name('dashboard-ga');

Route::get('/dashboard-mut-karyawan', function () {
    return view('dashboard', ['page' => 'dashboard-mut-karyawan']);
})->middleware('auth')->name('dashboard-mut-karyawan');

Route::get('/dashboard-mut-mesin', function () {
    return view('dashboard-mesin', ['page' => 'dashboard-mut-mesin']);
})->middleware('auth')->name('dashboard-mut-mesin');

// Sym Link
Route::get('/symlink', function () {
    Artisan::call('storage:link');
});

// Misc
Route::get('/timer', function () {
    return view('example.timeout');
})->middleware('auth');

Route::get('/widgets', function () {
    return view('component.widgets');
})->middleware('auth');

Route::get('/kanban', function () {
    return view('component.kanban');
})->middleware('auth');

Route::get('/gallery', function () {
    return view('component.gallery');
})->middleware('auth');

Route::get('/calendar', function () {
    return view('component.calendar');
})->middleware('auth');

Route::get('/timeline', function () {
    return view('component.UI.timeline');
})->middleware('auth');

Route::get('/sliders', function () {
    return view('component.UI.sliders');
})->middleware('auth');

Route::get('/modals', function () {
    return view('component.UI.modals');
})->middleware('auth');

Route::get('/ribbons', function () {
    return view('component.UI.ribbons');
})->middleware('auth');

Route::get('/general', function () {
    return view('component.UI.general');
})->middleware('auth');

Route::get('/datatable', function () {
    return view('component.tables.data');
})->middleware('auth');

Route::get('/jsgrid', function () {
    return view('component.tables.jsgrid');
})->middleware('auth');

Route::get('/simpletable', function () {
    return view('component.tables.simple');
})->middleware('auth');

Route::get('/advanced-form', function () {
    return view('component.forms.advanced');
})->middleware('auth');

Route::get('/general-form', function () {
    return view('component.forms.general');
})->middleware('auth');

Route::get('/validation-form', function () {
    return view('component.forms.validation');
})->middleware('auth');

Route::get('/bon-mutasi', function () {
    return view('bon-mutasi');
})->middleware('auth');


Route::get('/tes-ceisa-status', [CeisaAPIController::class, 'testStatus']);
Route::get('/tes-ceisa-kurs/{kode}', [CeisaAPIController::class, 'testKurs']);
Route::get('/ceisa/pelabuhan', [CeisaAPIController::class, 'getPelabuhan'])->name('ceisa.pelabuhan');

Route::middleware(['auth', 'role:export_import'])->group(function () {
    Route::resource('master-ceisa', \App\Http\Controllers\MasterCeisaCredentialController::class)->except(['create', 'show', 'edit']);
});

