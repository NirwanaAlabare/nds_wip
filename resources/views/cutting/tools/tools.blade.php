@extends('layouts.index')

@section('custom-link')
    <!-- DataTables -->
    <link rel="stylesheet" href="{{ asset('plugins/datatables-bs4/css/dataTables.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('plugins/datatables-responsive/css/responsive.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('plugins/datatables-buttons/css/buttons.bootstrap4.min.css') }}">

    <!-- Select2 -->
    <link rel="stylesheet" href="{{ asset('plugins/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css') }}">

    <style type="text/css">
        input[type=file]::file-selector-button {
        margin-right: 20px;
        border: none;
        background: #084cdf;
        padding: 10px 20px;
        border-radius: 10px;
        color: #fff;
        cursor: pointer;
        transition: background .2s ease-in-out;
        }

        input[type=file]::file-selector-button:hover {
        background: #0d45a5;
        }

        .drop-container {
        position: relative;
        display: flex;
        gap: 10px;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        height: 200px;
        padding: 20px;
        border-radius: 10px;
        border: 2px dashed #555;
        color: #444;
        cursor: pointer;
        transition: background .2s ease-in-out, border .2s ease-in-out;
        }

        .drop-container:hover {
        background: #eee;
        border-color: #111;
        }

        .drop-container:hover .drop-title {
        color: #222;
        }

        .drop-title {
        color: #444;
        font-size: 20px;
        font-weight: bold;
        text-align: center;
        transition: color .2s ease-in-out;
        }
    </style>
@endsection

@section('content')
    <div class="card card-sb">
        <div class="card-header">
            <h5 class="card-title">
                <i class="fa-solid fa-screwdriver-wrench"></i> Cutting Tools
            </h5>
        </div>
        <div class="card-body">
            @include('layouts.tools-search')
            <div class="row">
                <div class="col-md-12">
                    <h5 class="text-sb-secondary fw-bold mt-3">Modify Data</h5>
                </div>
                <div class="col-md-4">
                    <a type="button" class="home-item" data-keywords="ubah edit form ratio rasio size ukuran" data-bs-toggle="modal" data-bs-target="#modifyFormRatio">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-gears"></i> Modify Form Ratio</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a type="button" class="home-item" data-keywords="ubah edit ganti form marker" data-bs-toggle="modal" data-bs-target="#modifyFormMarker">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-gears"></i> Modify Form Marker</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a type="button" class="home-item" data-keywords="ubah edit form group shade" data-bs-toggle="modal" data-bs-target="#modifyFormGroup">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-gears"></i> Modify Form Group</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4 d-none">
                    <a type="button" class="home-item" data-keywords="ubah edit tukar swap form" data-bs-toggle="modal" data-bs-target="#modifyFormSwap">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-gears"></i> Modify Form Swap</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-12">
                    <h5 class="text-sb-secondary fw-bold mt-3">Synchronize Data</h5>
                </div>
                <div class="col-md-4">
                    <a type="button" class="home-item" data-keywords="fix perbaiki roll qty sisa kain fabric sync" data-bs-toggle="modal" data-bs-target="#fixRollQty">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-gears"></i> Fix Roll Qty</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a type="button" class="home-item" data-keywords="sync sinkron roll qty chain rantai fix chained barcode" data-bs-toggle="modal" data-bs-target="#syncRollQty">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-rotate"></i> Sync Roll Qty</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a type="button" class="home-item" data-keywords="hapus delete roll double duplikat redundant" data-bs-toggle="modal" data-bs-target="#deleteRedundantRoll">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-gears"></i> Delete Redundant</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-12">
                    <h5 class="text-sb-secondary fw-bold mt-3">Populate Data</h5>
                </div>
                <div class="col-md-4">
                    <a type="button" class="home-item" data-keywords="import upload excel cutting manual" onclick="openImportCuttingManual()">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-gears"></i> Import Cutting Manual</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a type="button" class="home-item" data-keywords="inject import saldo awal cutting stok" onclick="openImportSaldoAwalCutting()">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-gears"></i> Inject Saldo Awal Cutting</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a type="button" class="home-item" data-keywords="inject import saldo awal cutting detail stok" onclick="openImportSaldoAwalCuttingDetail()">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-gears"></i> Inject Saldo Awal Cutting Detail</h5>
                            </div>
                        </div>
                    </a>
                </div>
                {{-- New Card for Stock Opname Cutting --}}
                {{-- <div class="col-md-4">
                    <a href="{{ route('stock-opname-cutting') }}" class="home-item" data-keywords="stock opname so stok cutting">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-boxes-stacked"></i> Stock Opname Cutting</h5>
                            </div>
                        </div>
                    </a>
                </div> --}}
                <div class="col-md-4">
                    <a type="button" class="home-item" data-keywords="regenerate generate ulang form cut output" onclick="openGenerateFormCutOutput()">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-gears"></i> Regenerate Form Cut Output</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a type="button" class="home-item" data-keywords="rekap laporan fabric barcode roll kain" onclick="openRekapCustom('fabric')">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-gears"></i> Rekap Fabric Barcode</h5>
                            </div>
                        </div>
                    </a>
                </div>

                <div class="col-md-12">
                    <h5 class="text-sb-secondary fw-bold mt-3">Mismatch</h5>
                </div>
                <div class="col-md-4">
                    <a href="{{ route('check-empty-piece-detail') }}" class="home-item" data-keywords="cek check form cut piece size kosong empty">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-triangle-exclamation"></i> Form Cut Piece Empty Size</h5>
                            </div>
                        </div>
                    </a>
                </div>

                <div class="col-md-12">
                    <h5 class="text-sb-secondary fw-bold mt-3">Logs</h5>
                </div>
                <div class="col-md-4">
                    <a type="button" class="home-item" data-keywords="logs log history riwayat cutting" onclick="openLogsCutting()">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-gears"></i> Logs Cutting</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a type="button" class="home-item" data-keywords="logs log history riwayat cutting piece" onclick="openLogsCuttingPiece()">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-gears"></i> Logs Cutting Piece</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a type="button" class="home-item" data-keywords="logs log history riwayat scanned item roll barcode" onclick="openLogsScannedItem()">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-gears"></i> Logs Scanned Item</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a type="button" class="home-item" data-keywords="restore kembalikan undo logs log" data-bs-toggle="modal" data-bs-target="#restoreLogModal">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="text-sb mb-0">
                                    <i class="fa-solid fa-undo"></i> Restore from Log
                                </h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a type="button" class="home-item" data-keywords="logs log history riwayat method" onclick="openLogsMethod()">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-gears"></i> Logs Method</h5>
                            </div>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- Sync Roll Qty --}}
    <div class="modal fade" id="syncRollQty" tabindex="-1" aria-labelledby="syncRollQtyLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable modal-xl">
            <div class="modal-content">
                <div class="modal-header bg-sb">
                    <h1 class="modal-title fs-5" id="syncRollQtyLabel">Sync Roll Qty</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3 align-items-end mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Barcode / ID Roll</label>
                            <div class="input-group">
                                <input type="text" class="form-control" id="sync_roll_id" placeholder="Scan / ketik barcode roll" onkeyup="if (event.keyCode === 13) previewSyncRoll()">
                                <button type="button" class="btn btn-sb-secondary" onclick="previewSyncRoll()"><i class="fa fa-search"></i> Preview</button>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Qty Roll Saat Ini</label>
                            <div class="input-group">
                                <input type="text" class="form-control fw-bold" id="sync_roll_qty" readonly>
                                <span class="input-group-text" id="sync_roll_unit">-</span>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <button type="button" class="btn btn-sb btn-block w-100" id="sync_roll_button" onclick="syncRollQty()" disabled><i class="fa-solid fa-rotate"></i> Sync Roll Qty</button>
                        </div>
                        <div class="col-12">
                            <small class="text-muted">Qty roll dihitung ulang dari urutan pemakaiannya (penerimaan, form cutting, piping, GR, form reject) lalu scanned item disesuaikan. Preview dulu, lalu Sync; tabel akan menampilkan hasil setelah sync.</small>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm w-100" id="sync_roll_table">
                            <thead>
                                <tr>
                                    <th>No. Form</th>
                                    <th>No. Cut</th>
                                    <th>Tipe</th>
                                    <th>Qty</th>
                                    <th>Unit</th>
                                    <th>Total Pemakaian</th>
                                    <th>Short Roll</th>
                                    <th>Sisa Kain</th>
                                    <th>Status</th>
                                    <th>Waktu</th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Delete Redundant Roll --}}
    <div class="modal fade" id="deleteRedundantRoll" tabindex="-1" aria-labelledby="deleteRedundantRollLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-sb">
                    <h1 class="modal-title fs-5" id="deleteRedundantRollLabel">Delete Redundant Roll</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">ID Roll</label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="delete_roll_id">
                            <button class="btn btn-sb" onclick="fetchScan(document.getElementById('delete_roll_id'), 'delete_roll_')">Get</button>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">ID Item</label>
                        <input type="text" class="form-control" id="delete_roll_id_item" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <input type="text" class="form-control" id="delete_roll_detail_item" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Color</label>
                        <input type="text" class="form-control" id="delete_roll_color" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Buyer</label>
                        <input type="text" class="form-control" id="delete_roll_buyer" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">No. WS</label>
                        <input type="text" class="form-control" id="delete_roll_no_ws" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Style</label>
                        <input type="text" class="form-control" id="delete_roll_style" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Lot</label>
                        <input type="text" class="form-control" id="delete_roll_lot" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">No. Roll</label>
                        <input type="text" class="form-control" id="delete_roll_no_roll" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Qty</label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="delete_roll_qty" readonly>
                            <input type="text" class="form-control" id="delete_roll_unit" readonly>
                        </div>
                    </div>
                    <button type="button" class="btn btn-sb btn-block" onclick="deleteRedundantRoll()">Delete Redundant Roll</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Fix Roll Qty -->
    <div class="modal fade" id="fixRollQty" tabindex="-1" aria-labelledby="fixRollQtyLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-sb">
                    <h1 class="modal-title fs-5" id="fixRollQtyLabel">Fix Roll Qty</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">ID Roll</label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="fix_roll_id">
                            <button class="btn btn-sb" onclick="fetchScan(document.getElementById('fix_roll_id'), 'fix_roll_')">Get</button>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">ID Item</label>
                        <input type="text" class="form-control" id="fix_roll_id_item" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <input type="text" class="form-control" id="fix_roll_detail_item" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Color</label>
                        <input type="text" class="form-control" id="fix_roll_color" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Buyer</label>
                        <input type="text" class="form-control" id="fix_roll_buyer" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">No. WS</label>
                        <input type="text" class="form-control" id="fix_roll_no_ws" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Style</label>
                        <input type="text" class="form-control" id="fix_roll_style" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Lot</label>
                        <input type="text" class="form-control" id="fix_roll_lot" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">No. Roll</label>
                        <input type="text" class="form-control" id="fix_roll_no_roll" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Qty</label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="fix_roll_qty">
                            <input type="text" class="form-control" id="fix_roll_unit" readonly>
                        </div>
                    </div>
                    <button type="button" class="btn btn-sb btn-block" onclick="fixRollQty()">Fix Roll Qty</button>
                    {{-- <hr class="border-sb">
                    <h5 class="text-center">OR</h5>
                    <hr class="border-sb">
                    <button type="button" class="btn btn-sb-secondary btn-block" onclick="fixRollQtyUpdate()">Fix All Roll Qty</button> --}}
                </div>
            </div>
        </div>
    </div>

    <!-- Modify Form Ratio -->
    <div class="modal fade" id="modifyFormRatio" tabindex="-1" aria-labelledby="modifyFormRatioLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-sb">
                    <h1 class="modal-title fs-5" id="modifyFormRatioLabel">Modify Form Ratio</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form action="{{ route('update-form-ratio') }}" method="post" onsubmit="submitForm(this, event)">
                        <div class="mb-3">
                            <label class="form-label">No. Form</label>
                            <div class="input-group">
                                <input type="text" class="form-control" id="modify_ratio_no_form" name="modify_ratio_no_form">
                                <button type="button" class="btn btn-sb" onclick="getFormCut(document.getElementById('modify_ratio_no_form').value, 'modify_ratio_')">Get</button>
                            </div>
                        </div>
                        <div class="mb-3 d-none">
                            <label class="form-label">ID</label>
                            <input type="hidden" class="form-control" id="modify_ratio_form_id" name="modify_ratio_form_id" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Kode Marker</label>
                            <input type="text" class="form-control" id="modify_ratio_kode_marker" name="modify_ratio_kode_marker" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">No. WS</label>
                            <input type="text" class="form-control" id="modify_ratio_no_ws" name="modify_ratio_no_ws" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Style</label>
                            <input type="text" class="form-control" id="modify_ratio_style" name="modify_ratio_style" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Color</label>
                            <input type="text" class="form-control" id="modify_ratio_color" name="modify_ratio_color" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Panel</label>
                            <input type="text" class="form-control" id="modify_ratio_panel" name="modify_ratio_panel" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Qty Ply</label>
                            <input type="text" class="form-control" id="modify_ratio_qty_ply" name="modify_ratio_qty_ply" readonly>
                        </div>
                        <div class="table-responsive mb-3">
                            <table class="table table-bordered" id="modify_ratio_table">
                                <thead>
                                    <th>So Det Id</th>
                                    <th>Size</th>
                                    <th>Ratio</th>
                                    <th>Qty Cut</th>
                                </thead>
                                <tbody>
                                </tbody>
                            </table>
                        </div>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" value="bypass" id="modify_ratio_bypass_stocker" name="modify_ratio_bypass_stocker">
                                <label class="form-check-label" for="modify_ratio_bypass_stocker">
                                    Bypass Stocker
                                </label>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-sb btn-block">Simpan</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Modify Form Marker --}}
    <div class="modal fade" id="modifyFormMarker" tabindex="-1" aria-labelledby="modifyFormMarkerLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-sb">
                    <h1 class="modal-title fs-5" id="modifyFormMarkerLabel">Modify Form Marker</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form action="{{ route('update-form-marker') }}" method="post" onsubmit="submitForm(this, event)" id="modify-form-marker">
                        <div class="mb-3">
                            <label class="form-label">No. Form</label>
                            <div class="input-group">
                                <input type="text" class="form-control" id="modify_marker_no_form" name="modify_marker_no_form">
                                <button type="button" class="btn btn-sb" onclick="getFormMarker(document.getElementById('modify_marker_no_form').value, 'modify_marker_')">Get</button>
                            </div>
                        </div>
                        <div class="mb-3 d-none">
                            <label class="form-label">ID</label>
                            <input type="hidden" class="form-control" id="modify_marker_form_id" name="modify_marker_form_id" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Kode Marker</label>
                            <input type="text" class="form-control" id="modify_marker_kode_marker" name="modify_marker_kode_marker" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">No. WS</label>
                            <select class="form-control select2bs4formmarker" id="modify_marker_no_ws" name="modify_marker_no_ws" onchange="getColors(this, 'modify_marker_')">
                                <option value=""></option>
                                @foreach ($orders as $order)
                                    <option value="{{ $order->id }}" >{{ $order->kpno }}</option>
                                @endforeach
                            </select>
                            <input type="hidden" class="form-control" id="modify_marker_no_ws_input" name="modify_marker_no_ws_input">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Style</label>
                            <input type="text" class="form-control" id="modify_marker_style" name="modify_marker_style" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Color</label>
                            <select class="form-control select2bs4formmarker" id="modify_marker_color" name="modify_marker_color" onchange="getPanels('modify_marker_')">
                                <option value=""></option>
                            </select>
                            <input type="hidden" class="form-control" id="modify_marker_color_input" name="modify_marker_color_input">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Panel</label>
                            <select class="form-control select2bs4formmarker" id="modify_marker_panel" name="modify_marker_panel">
                                <option value=""></option>
                            </select>
                            <input type="hidden" class="form-control" id="modify_marker_panel_input" name="modify_marker_panel_input">
                        </div>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" value="bypass" id="modify_bypass_stocker" name="modify_bypass_stocker">
                                <label class="form-check-label" for="modify_bypass_stocker">
                                    Bypass Stocker
                                </label>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-sb btn-block mt-3">Simpan</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Modify Form Swap -->
    <div class="modal fade" id="modifyFormSwap" tabindex="-1" aria-labelledby="modifyFormSwapLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-sb">
                    <h1 class="modal-title fs-5" id="modifyFormSwapLabel">Modify Form Swap</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form action="{{ route('update-form-swap') }}" method="post" onsubmit="submitForm(this, event)">
                        <div class="mb-3">
                            <label class="form-label">No. Form</label>
                            <div class="input-group">
                                <input type="text" class="form-control" id="modify_swap_no_form" name="modify_swap_no_form">
                                <button type="button" class="btn btn-sb" onclick="getFormCut(document.getElementById('modify_swap_no_form').value, 'modify_swap_')">Get</button>
                            </div>
                        </div>
                        <div class="mb-3 d-none">
                            <label class="form-label">ID</label>
                            <input type="hidden" class="form-control" id="modify_swap_form_id" name="modify_swap_form_id" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Kode Marker</label>
                            <input type="text" class="form-control" id="modify_swap_kode_marker" name="modify_swap_kode_marker" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">No. WS</label>
                            <input type="text" class="form-control" id="modify_swap_no_ws" name="modify_swap_no_ws" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Style</label>
                            <input type="text" class="form-control" id="modify_swap_style" name="modify_swap_style" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Color</label>
                            <input type="text" class="form-control" id="modify_swap_color" name="modify_swap_color" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Panel</label>
                            <input type="text" class="form-control" id="modify_swap_panel" name="modify_swap_panel" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Qty Ply</label>
                            <input type="text" class="form-control" id="modify_swap_qty_ply" name="modify_swap_qty_ply" readonly>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">From Size</label>
                                <select class="form-control select2bs4formswap" name="modify_swap_from" id="modify_swap_from">
                                    <option value=""></option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">To Size</label>
                                <select class="form-control select2bs4formswap" name="modify_swap_to" id="modify_swap_to">
                                    <option value=""></option>
                                </select>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-sb btn-block">Simpan</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Modify Form Group --}}
    <div class="modal fade" id="modifyFormGroup" tabindex="-1" aria-labelledby="modifyFormGroupLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-sb">
                    <h1 class="modal-title fs-5" id="modifyFormGroupLabel">Modify Form Group</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">No. Form</label>
                        <select name="no_form_modify_group" id="no_form_modify_group" class="form-control select2bs4formgroup" style="width: 100%;"  onchange="getFormGroupList();setFormType();">
                            <option value="">Pilih Form</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Form Type</label>
                        <input type="text" class="form-control" id="form_type_modify_group" id="form_type_modify_group" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Group</label>
                        <select name="form_group_modify_group" id="form_group_modify_group" class="form-control select2bs4formgroup" style="width: 100%;">
                            <option value="">Pilih Form Group</option>
                        </select>
                    </div>
                    <hr class="border-top mt-3" style="border: 1px solid black;">
                    <h6 class="text-sb fw-bold text-center">UPDATE</h6>
                    <div>
                        <label class="form-label">New Group</label>
                        <input type="text" name="form_group_new_modify_group" id="form_group_new_modify_group" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="fa fa-times"></i> Batal</button>
                    <button type="button" class="btn btn-sb" onclick="modifyFormGroup()"><i class="fa fa-save"></i> Ubah</button>
                </div>
            </div>
        </div>
    </div>

    {{-- Import Manual --}}
    <div class="modal fade" id="importExcel" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <form id="formImportExcel" enctype="multipart/form-data">
                <div class="modal-content">
                    <div class="modal-header bg-sb text-light">
                        <h5 class="modal-title">
                            Import Cutting Manual
                        </h5>
                        <button type="button" class="close" data-bs-dismiss="modal"> <span>&times;</span></button>
                    </div>

                    <div class="modal-body">
                        {{ csrf_field() }}
                        <label class="drop-container">
                            <input type="file" name="file" id="fileImport" required>
                        </label>
                        <a href="{{ asset('example/contoh-import-cutting-manual.xlsx') }}" download class="btn btn-sb-secondary btn-sm">
                            <i class="fa fa-download"></i> Contoh Excel
                        </a>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-danger" data-bs-dismiss="modal">
                            <i class="fa fa-window-close"></i> Close
                        </button>

                        <button type="button" class="btn btn-primary" onclick="previewImportCuttingManual()">
                            <i class="fa fa-thumbs-up" aria-hidden="true"></i> Import
                        </button>
                    </div>

                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-12 table-responsive">
                                <table class="table table-bordered w-100" id="datatable-import-cutting-manual">
                                    <thead>
                                        <tr>
                                            <th>Tanggal</th>
                                            <th>WS</th>
                                            <th>Color</th>
                                            <th>Size</th>
                                            <th>Panel</th>
                                            <th>Qty</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                        <input type="hidden" name="items" id="items">

                        <div class="col-12 col-md-6 offset-md-3 mt-3 text-center">
                            <button type="button" class="btn btn-success w-100" id="btnSimpan" onclick="saveImportCuttingManual()">
                                <i class="fa fa-save"></i> SIMPAN
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Inject Cutting Saldo Awal --}}
    <div class="modal fade" id="importSaldoAwalExcel" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <form method="post" action="{{ route('save-saldo-awal-cutting') }}" enctype="multipart/form-data" id="importSaldoAwalForm" onsubmit="submitSaldoAwalCutting(this, event)">
                <div class="modal-content">
                    <div class="modal-header bg-sb text-light">
                        <h5 class="modal-title" id="exampleModalLabel">Inject Saldo Awal Cutting PCS</h5>
                        <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        {{ csrf_field() }}
                        <label for="images" class="drop-container" id="dropcontainer">
                            <input type="file" name="file" id="saldoAwalFileInput" onchange="submitImportSaldoAwalCutting(document.getElementById('importSaldoAwalForm'), event)">
                        </label>
                        <div class="d-flex justify-content-between">
                            <a href="{{ asset('example/contoh-import-cutting-saldo-awal.xlsx') }}" download class="btn btn-sb-secondary btn-sm"><i class="fa fa-solid fa-download"></i> Contoh Excel</a>
                            <button class="btn btn-no btn-sm" onclick="emptySaldoAwal('actual')" type="button"><i class="fa fa-trash"></i> Kosongkan Saldo Awal</button>
                        </div>

                        <div class="table-responsive mt-5">
                            <table class="table table-bordered w-100" id="saldo-awal-cutting-pcs-table">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>ID SO Detail</th>
                                        <th>Buyer</th>
                                        <th>No. WS</th>
                                        <th>Style</th>
                                        <th>Color</th>
                                        <th>Size</th>
                                        <th>Panel</th>
                                        <th>Qty</th>
                                    </tr>
                                </thead>
                                <tbody>
                                </tbody>
                            </table>
                        </div>

                        <div class="d-flex justify-content-end my-3">
                            <button class="btn btn-danger btn-sm" onclick="emptySaldoAwal('tmp')" type="button"><i class="fa fa-trash"></i> Kosongkan Saldo Awal Temporary</button>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="fa fa-window-close" aria-hidden="true"></i> Close</button>
                        <button type="submit" class="btn btn-sb toastsDefaultDanger"><i class="fa fa-thumbs-up" aria-hidden="true"></i> Inject</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Inject Cutting Saldo Awal Tmp --}}
    <div class="modal fade" id="importSaldoAwalDetailExcel" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <form method="post" action="{{ route('save-saldo-awal-cutting-detail') }}" enctype="multipart/form-data" id="importSaldoAwalDetailForm" onsubmit="submitSaldoAwalCutting(this, event)">
                <div class="modal-content">
                    <div class="modal-header bg-sb text-light">
                        <h5 class="modal-title" id="exampleModalLabel">Inject Saldo Awal Cutting Detail PCS</h5>
                        <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        {{ csrf_field() }}
                        <label for="images" class="drop-container" id="dropcontainer">
                            <input type="file" name="file" id="saldoAwalDetailFileInput" onchange="submitImportSaldoAwalCuttingDetail(document.getElementById('importSaldoAwalDetailForm'), event)">
                        </label>
                        <div class="d-flex justify-content-between">
                            <a href="{{ asset('example\contoh-import-cutting-saldo-awal-detail.xlsx') }}" download class="btn btn-sb-secondary btn-sm"><i class="fa fa-solid fa-download"></i> Contoh Excel</a>
                        </div>

                        <div class="table-responsive mt-5">
                            <table class="table table-bordered w-100" id="saldo-awal-cutting-pcs-detail-table">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>ID SO Detail</th>
                                        <th>Buyer</th>
                                        <th>No. WS</th>
                                        <th>Style</th>
                                        <th>Color</th>
                                        <th>Size</th>
                                        <th>Panel</th>
                                        <th>Part</th>
                                        <th>Qty</th>
                                    </tr>
                                </thead>
                                <tbody>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="fa fa-window-close" aria-hidden="true"></i> Close</button>
                        <button type="submit" class="btn btn-sb toastsDefaultDanger"><i class="fa fa-thumbs-up" aria-hidden="true"></i> Inject</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="logsCutting" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-xl" role="document">
            <form id="formLogsCutting" enctype="multipart/form-data">
                <div class="modal-content">
                    <div class="modal-header bg-sb text-light">
                        <h5 class="modal-title">
                            Logs Cutting
                        </h5>
                        <button type="button" class="close" data-bs-dismiss="modal"> <span>&times;</span></button>
                    </div>

                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-3">
                                <label>Tanggal Awal</label>
                                <input type="date" class="form-control" name="logs_cutting_tanggal_awal" id="logs_cutting_tanggal_awal" value="{{ date('Y-m-d') }}">
                            </div>

                            <div class="col-md-3">
                                <label>Tanggal Akhir</label>
                                <input type="date" class="form-control" name="logs_cutting_tanggal_akhir" id="logs_cutting_tanggal_akhir" value="{{ date('Y-m-d') }}">
                            </div>

                            <div class="col-md-3">
                                <label>Type</label>
                                <select class="form-control select2bs4" name="logs_cutting_subject_type" id="logs_cutting_subject_type">
                                    <option value="form_cut_input">Form Cutting</option>
                                </select>
                            </div>

                            <div class="col-md-3">
                                <label>Activity</label>
                                <select class="form-control select2bs4" name="logs_cutting_activity" id="logs_cutting_activity">
                                    <option value="">Semua</option>
                                </select>
                            </div>
                        </div>

                        <div class="row mb-2">
                            <div class="col-md-12">
                                <a onclick="exportExcelLogsCutting()" class="btn btn-outline-success btn-sm">
                                    <i class="fas fa-file-excel fa-sm"></i> Export Excel
                                </a>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-12 table-responsive">
                                <table class="table table-bordered w-100" id="datatable-logs-cutting">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Tanggal</th>
                                            <th>Subject ID</th>
                                            <th>Activity</th>
                                            <th>Type</th>
                                            <th>Properties</th>
                                            <th>User</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="logsCuttingPiece" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-xl" role="document">
            <form id="formLogsCuttingPiece" enctype="multipart/form-data">
                <div class="modal-content">
                    <div class="modal-header bg-sb text-light">
                        <h5 class="modal-title">
                            Logs Cutting Piece
                        </h5>
                        <button type="button" class="close" data-bs-dismiss="modal"> <span>&times;</span></button>
                    </div>

                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-3">
                                <label>Tanggal Awal</label>
                                <input type="date" class="form-control" name="logs_cutting_piece_tanggal_awal" id="logs_cutting_piece_tanggal_awal" value="{{ date('Y-m-d') }}">
                            </div>

                            <div class="col-md-3">
                                <label>Tanggal Akhir</label>
                                <input type="date" class="form-control" name="logs_cutting_piece_tanggal_akhir" id="logs_cutting_piece_tanggal_akhir" value="{{ date('Y-m-d') }}">
                            </div>

                            <div class="col-md-3">
                                <label>Type</label>
                                <select class="form-control select2bs4" name="logs_cutting_piece_subject_type" id="logs_cutting_piece_subject_type">
                                    <option value="form_cut_piece">Form Cut Piece</option>
                                </select>
                            </div>

                            <div class="col-md-3">
                                <label>Activity</label>
                                <select class="form-control select2bs4" name="logs_cutting_piece_activity" id="logs_cutting_piece_activity">
                                    <option value="">Semua</option>
                                </select>
                            </div>
                        </div>

                        <div class="row mb-2">
                            <div class="col-md-12">
                                <a onclick="exportExcelLogsCuttingPiece()" class="btn btn-outline-success btn-sm">
                                    <i class="fas fa-file-excel fa-sm"></i> Export Excel
                                </a>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-12 table-responsive">
                                <table class="table table-bordered w-100" id="datatable-logs-cutting-piece">
                                    <thead>
                                        <tr>
                                            <th>Tanggal</th>
                                            <th>Subject ID</th>
                                            <th>Activity</th>
                                            <th>Type</th>
                                            <th>Route</th>
                                            <th>Properties</th>
                                            <th>User</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="logsScannedItem" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-xl" role="document">
            <form id="formLogsScannedItem" enctype="multipart/form-data">
                <div class="modal-content">
                    <div class="modal-header bg-sb text-light">
                        <h5 class="modal-title">
                            Logs Scanned Item
                        </h5>
                        <button type="button" class="close" data-bs-dismiss="modal"> <span>&times;</span></button>
                    </div>

                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-3">
                                <label>Tanggal Awal</label>
                                <input type="date" class="form-control" name="logs_scanned_item_tanggal_awal" id="logs_scanned_item_tanggal_awal" value="{{ date('Y-m-d') }}">
                            </div>

                            <div class="col-md-3">
                                <label>Tanggal Akhir</label>
                                <input type="date" class="form-control" name="logs_scanned_item_tanggal_akhir" id="logs_scanned_item_tanggal_akhir" value="{{ date('Y-m-d') }}">
                            </div>

                            <div class="col-md-3">
                                <label>Type</label>
                                <select class="form-control select2bs4" name="logs_scanned_item_subject_type" id="logs_scanned_item_subject_type">
                                    <option value="scanned_item">Scanned Item</option>
                                </select>
                            </div>

                            <div class="col-md-3">
                                <label>Activity</label>
                                <select class="form-control select2bs4" name="logs_scanned_item_activity" id="logs_scanned_item_activity">
                                    <option value="">Semua</option>
                                </select>
                            </div>
                        </div>

                        <div class="row mb-2">
                            <div class="col-md-12">
                                <a onclick="exportExcelLogsScannedItem()" class="btn btn-outline-success btn-sm">
                                    <i class="fas fa-file-excel fa-sm"></i> Export Excel
                                </a>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-12 table-responsive">
                                <table class="table table-bordered w-100" id="datatable-logs-scanned-item">
                                    <thead>
                                        <tr>
                                            <th>Tanggal</th>
                                            <th>Subject ID</th>
                                            <th>Activity</th>
                                            <th>Type</th>
                                            <th>Route</th>
                                            <th>Properties</th>
                                            <th>User</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Restore from Log Modal --}}
    <div class="modal fade" id="restoreLogModal" tabindex="-1" aria-labelledby="restoreLogModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-sb">
                    <h1 class="modal-title fs-5" id="restoreLogModalLabel">
                        <i class="fa fa-undo"></i> Restore Data dari Activity Log
                    </h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-1">
                        <label class="form-label">Log ID</label>
                        <div class="input-group">
                            <input type="number" class="form-control" id="log_id_restore" name="log_id_restore" placeholder="Masukkan ID dari activity_log..." />
                            <button class="btn btn-primary" type="button" id="btn-restore" onclick="restoreLog()">
                                <i class="fa fa-undo"></i>
                                Restore
                            </button>
                        </div>
                        <small class="form-text text-muted">Hanya event `deleted` atau `updated` yang bisa dipulihkan.</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="logsMethod" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-xl" role="document">
            <form id="formLogsMethod" enctype="multipart/form-data">
                <div class="modal-content">
                    <div class="modal-header bg-sb text-light">
                        <h5 class="modal-title">
                            Logs Method
                        </h5>
                        <button type="button" class="close" data-bs-dismiss="modal"> <span>&times;</span></button>
                    </div>

                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-3">
                                <label>Tanggal Awal</label>
                                <input type="date" class="form-control" name="logs_method_tanggal_awal" id="logs_method_tanggal_awal" value="{{ date('Y-m-d') }}">
                            </div>

                            <div class="col-md-3">
                                <label>Tanggal Akhir</label>
                                <input type="date" class="form-control" name="logs_method_tanggal_akhir" id="logs_method_tanggal_akhir" value="{{ date('Y-m-d') }}">
                            </div>
                        </div>

                        <div class="row mb-2">
                            <div class="col-md-12">
                                <a onclick="exportExcelLogsMethod()" class="btn btn-outline-success btn-sm">
                                    <i class="fas fa-file-excel fa-sm"></i> Export Excel
                                </a>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-12 table-responsive">
                                <table class="table table-bordered w-100" id="datatable-logs-method">
                                    <thead>
                                        <tr>
                                            <th>Tanggal</th>
                                            <th>No Form</th>
                                            <th>Roll</th>
                                            <th>Notes</th>
                                            <th>User</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Structure -->
    <div class="modal fade" id="generateFormCutOutputModal" tabindex="-1" aria-labelledby="generateFormCutOutput" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <!-- Header -->
                <div class="modal-header">
                    <h5 class="modal-title" id="generateFormCutOutput">Generate Form Cut Output</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <!-- Body -->
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Generate by No. Form</label>
                        <select name="no_form_generate_cut_output" id="no_form_generate_cut_output" class="form-control select2bs4cutoutput" style="width: 100%;">
                            <option value="">Pilih Form</option>
                        </select>
                        <small class="text-muted">Output form akan dihapus lalu diisi ulang berdasarkan marker &amp; gelaran form.</small>
                        <button type="button" class="btn btn-primary btn-sm btn-block mt-2" onclick="generateFormCutOutput()">Generate</button>
                    </div>

                    <hr>

                    <div class="mb-0">
                        <label class="form-label">Generate Semua Form</label>
                        <div>
                            <button type="button" class="btn btn-outline-danger btn-sm btn-block mt-2" onclick="generateFormCutOutputAll()">
                                <i class="fas fa-sync-alt"></i> Generate Semua
                            </button>
                        </div>
                        <small class="text-muted">
                            Regenerate output semua form.
                        </small>
                    </div>
                </div>

                <!-- Footer -->
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
    {{-- Rekap Custom --}}
    <div class="modal fade" id="rekapCustomModal" tabindex="-1" aria-labelledby="rekapCustomLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="rekapCustomLabel">Rekap Custom</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="rekap_custom_type">
                    <div class="mb-3">
                        <label class="form-label">Tanggal Awal</label>
                        <input type="date" class="form-control" id="rekap_custom_date_from" max="{{ date('Y-m-d', strtotime('-1 day')) }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tanggal Akhir</label>
                        <input type="date" class="form-control" id="rekap_custom_date_to" max="{{ date('Y-m-d', strtotime('-1 day')) }}">
                    </div>
                    <small class="text-muted" id="rekap_custom_note"></small>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-danger" onclick="runRekapCustom()"><i class="fa-solid fa-gears"></i> Jalankan</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('custom-script')
    <!-- DataTables & Plugins -->
    <script src="{{ asset('plugins/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables-responsive/js/dataTables.responsive.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables-responsive/js/responsive.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables-rowsgroup/dataTables.rowsGroup.js') }}"></script>

    <!-- Select2 -->
    <script src="{{ asset('plugins/select2/js/select2.full.min.js') }}"></script>
    <script>
        $('.select2').select2({
            theme: 'bootstrap4'
        });
        $('.select2bs4').select2({
            theme: 'bootstrap4'
        });
        $('.select2bs4form').select2({
            theme: 'bootstrap4',
            dropdownParent: $('#fixRollQty')
        });
        $('.select2bs4formmarker').select2({
            theme: 'bootstrap4',
            dropdownParent: $('#modifyFormMarker')
        });
        $('.select2bs4formswap').select2({
            theme: 'bootstrap4',
            dropdownParent: $('#modifyFormSwap')
        });
        $('.select2bs4formgroup').select2({
            theme: 'bootstrap4',
            dropdownParent: $('#modifyFormGroup')
        });
        $('#no_form_generate_cut_output').select2({
            theme: 'bootstrap4',
            dropdownParent: $('#generateFormCutOutputModal'),
            ajax: {
                url: '{{ route('get-no-form-cut-select') }}',
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return {
                        q: params.term,
                        page: params.page || 1
                    };
                },
                processResults: function (data, params) {
                    let items = data.items || [];

                    // Cek properti asli dari server di Console browser (F12)
                    if (items.length > 0) {
                        console.log("Contoh 1 item data dari server:", items[0]);
                    }

                    return {
                        results: items.map(function (item) {
                            return {
                                id: item.id,   // <-- Periksa apakah di console namanya benar "form_cut_id"
                                text: item.text     // <-- Periksa apakah di console namanya benar "no_form"
                            };
                        }),
                        pagination: {
                            more: false
                        }
                    };
                },
                cache: true
            },
            placeholder: 'Masukkan no. form...',
            minimumInputLength: 2
        });

        $(document).ready(function () {
            document.getElementById("modify-form-marker").reset();

            getFormList();
        });

        document.getElementById("fix_roll_id").addEventListener("onkeydown", (event) => {
            if (event.keyCode == 13) {
                fetchScan(this, "fix_roll_");
            }
        })

        function fetchScan(element, prefix) {
            let idRoll = element.value;

            getScannedItem(idRoll, prefix);
        }

        async function getScannedItem(id, prefix) {

            document.getElementById("loading").classList.remove("d-none");

            document.getElementById(prefix+"id_item").value = "";
            document.getElementById(prefix+"detail_item").value = "";
            document.getElementById(prefix+"color").value = "";
            document.getElementById(prefix+"buyer").value = "";
            document.getElementById(prefix+"no_ws").value = "";
            document.getElementById(prefix+"lot").value = "";
            document.getElementById(prefix+"no_roll").value = "";
            document.getElementById(prefix+"qty").value = "";
            document.getElementById(prefix+"unit").value = "";

            if (isNotNull(id)) {
                return $.ajax({
                    url: '{{ route('get-roll-qty') }}',
                    type: 'get',
                    data: {
                        id: id
                    },
                    dataType: 'json',
                    success: function(res) {
                        if (typeof res === 'object' && res !== null) {
                            document.getElementById(prefix+"id_item").value = res.id_item;
                            document.getElementById(prefix+"detail_item").value = res.detail_item;
                            document.getElementById(prefix+"buyer").value = res.buyer;
                            document.getElementById(prefix+"no_ws").value = res.no_ws;
                            document.getElementById(prefix+"style").value = res.style;
                            document.getElementById(prefix+"color").value = res.color;
                            document.getElementById(prefix+"lot").value = res.lot;
                            document.getElementById(prefix+"no_roll").value = res.no_roll;
                            document.getElementById(prefix+"qty").value = res.qty;
                            document.getElementById(prefix+"unit").value = res.unit;

                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal',
                                text: res ? res : 'Roll tidak tersedia.',
                                showCancelButton: false,
                                showConfirmButton: true,
                                confirmButtonText: 'Oke',
                            });
                        }

                        document.getElementById("loading").classList.add("d-none");
                    },
                    error: function(jqXHR) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: 'Roll tidak tersedia.',
                            showCancelButton: false,
                            showConfirmButton: true,
                            confirmButtonText: 'Oke',
                        });

                        document.getElementById("loading").classList.add("d-none");
                    }
                });
            }

            document.getElementById("loading").classList.add("d-none");

            return Swal.fire({
                icon: 'error',
                title: 'Gagal',
                text: 'Item tidak ditemukan',
                showCancelButton: false,
                showConfirmButton: true,
                confirmButtonText: 'Oke',
            });
        }

        async function fixRollQty() {
            let idRoll = document.getElementById("fix_roll_id").value;
            let qtyRoll = document.getElementById("fix_roll_qty").value;

            if (!idRoll) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Invalid Input',
                    text: 'Please enter a valid Roll ID.',
                });
                return;
            }

            await fixRollQtyUpdate(idRoll, qtyRoll);
        }

        async function fixRollQtyUpdate(idRoll = null, qtyRoll = null) {
            document.getElementById("loading").classList.remove("d-none");

            $.ajax({
                type: "post",
                url: "{{ route('fix-roll-qty') }}",
                data: {
                    id_roll: idRoll,
                    qty: qtyRoll,
                },
                dataType: "json",
                success: function (response) {
                    if (response && response.status == 200) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            text: response.message,
                            showCancelButton: false,
                            showConfirmButton: true,
                            confirmButtonText: 'Oke',
                        });

                        if (idRoll) {
                            getScannedItem(idRoll, "fix_roll_");
                        }
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: 'Roll yang tidak sesuai tidak ditemukan',
                            showCancelButton: false,
                            showConfirmButton: true,
                            confirmButtonText: 'Oke',
                        });
                    }

                    document.getElementById("loading").classList.add("d-none");
                },
                error: function (jqXHR) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        text: 'Terjadi kesalahan saat memperbarui Roll.',
                        showCancelButton: false,
                        showConfirmButton: true,
                        confirmButtonText: 'Oke',
                    });

                    document.getElementById("loading").classList.add("d-none");
                }
            });
        }

        async function getFormCut(noForm, prefix) {
            document.getElementById("loading").classList.remove("d-none");

            document.getElementById(prefix+"form_id").value = "";
            document.getElementById(prefix+"kode_marker").value = "";
            document.getElementById(prefix+"no_ws").value = "";
            document.getElementById(prefix+"style").value = "";
            document.getElementById(prefix+"color").value = "";
            document.getElementById(prefix+"panel").value = "";
            document.getElementById(prefix+"qty_ply").value = "";

            // RATIO
            if (prefix == "modify_ratio_") {
                document.getElementById(prefix+"table").innerHTML = "";
            }

            // SWAP
            if (prefix == "modify_swap_") {
                document.getElementById(prefix+"from").innerHTML = "";
                document.getElementById(prefix+"to").innerHTML = "";
            }

            if (isNotNull(noForm)) {
                return $.ajax({
                    url: '{{ route('get-form-ratio') }}',
                    type: 'get',
                    data: {
                        no_form: noForm
                    },
                    dataType: 'json',
                    success: function(res) {
                        if (typeof res === 'object' && res !== null) {
                            document.getElementById(prefix+"form_id").value = res.form_id;
                            document.getElementById(prefix+"kode_marker").value = res.kode_marker;
                            document.getElementById(prefix+"no_ws").value = res.no_ws;
                            document.getElementById(prefix+"style").value = res.style;
                            document.getElementById(prefix+"color").value = res.color;
                            document.getElementById(prefix+"panel").value = res.panel;
                            document.getElementById(prefix+"qty_ply").value = res.qty_ply;

                            // RATIO
                            if (prefix == "modify_ratio_") {
                                if (res.ratio && res.ratio.length > 0) {
                                    let tableTbodyInnerHTML = `
                                        <tr>
                                            <th>So Det</th>
                                            <th>Size</th>
                                            <th>Ratio</th>
                                            <th>Qty Cut</th>
                                        </tr>
                                    `;

                                    res.ratio.forEach((item, i) => {
                                        tableTbodyInnerHTML += `
                                            <tr>
                                                <td><input type='text' class='form-control' value='`+item.so_det_id+`' id='`+prefix+`so_det_id_`+i+`' data-index='`+i+`' name='`+prefix+`so_det_id[`+i+`]' readonly /></td>
                                                <td><input type='text' class='form-control' value='`+(item.size ?? item.master_sb_ws.size)+`' id='`+prefix+`size_`+i+`' data-index='`+i+`' name='`+prefix+`size[`+i+`]' readonly /></td>
                                                <td><input type='number' class='form-control' value='`+item.ratio+`' id='`+prefix+`ratio_`+i+`' data-index='`+i+`' name='`+prefix+`ratio[`+i+`]' onkeyup='calculateRatio(this)' oninput='calculateRatio(this)' onchange='calculateRatio(this)'/></td>
                                                <td><input type='number' class='form-control' value='`+(item.ratio * res.qty_ply)+`' id='`+prefix+`cut_qty_`+i+`' data-index='`+i+`' name='`+prefix+`cut_qty[`+i+`]' readonly /></td>
                                            </tr>
                                        `;
                                    });

                                    document.getElementById(prefix+"table").innerHTML = tableTbodyInnerHTML;
                                }
                            }

                            // SWAP
                            if (prefix == 'modify_swap_') {
                                let optionHTML = "";
                                res.ratio.forEach((item, i) => {
                                    optionHTML += `
                                        <option value='`+item.so_det_id+`'>`+item.size+` (`+item.cut_qty+`)</option>
                                    `;
                                });

                                document.getElementById(prefix+"from").innerHTML = optionHTML;
                                document.getElementById(prefix+"to").innerHTML = optionHTML;
                            }
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal',
                                text: res ? res : 'Form tidak ditemukan.',
                                showCancelButton: false,
                                showConfirmButton: true,
                                confirmButtonText: 'Oke',
                            });
                        }

                        document.getElementById("loading").classList.add("d-none");
                    },
                    error: function(jqXHR) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: 'Form tidak ditemukan.',
                            showCancelButton: false,
                            showConfirmButton: true,
                            confirmButtonText: 'Oke',
                        });

                        document.getElementById("loading").classList.add("d-none");
                    }
                });
            }

            document.getElementById("loading").classList.add("d-none");

            return Swal.fire({
                icon: 'error',
                title: 'Gagal',
                text: 'No. Form tidak ditemukan',
                showCancelButton: false,
                showConfirmButton: true,
                confirmButtonText: 'Oke',
            });
        }

        async function getFormMarker(noForm, prefix) {
            document.getElementById("loading").classList.remove("d-none");

            $("#"+prefix+"form_id").val("");
            $("#"+prefix+"kode_marker").val("");
            $("#"+prefix+"no_ws").val("");
            $("#"+prefix+"style").val("");
            $("#"+prefix+"color").val("");
            $("#"+prefix+"panel").val("");

            if (isNotNull(noForm)) {
                return $.ajax({
                    url: '{{ route('get-form-marker') }}',
                    type: 'get',
                    data: {
                        no_form: noForm
                    },
                    dataType: 'json',
                    success: function(res) {
                        if (typeof res === 'object' && res !== null) {
                            $("#"+prefix+"form_id").val(res.form_id).trigger("change");
                            $("#"+prefix+"kode_marker").val(res.kode_marker).trigger("change");
                            $("#"+prefix+"no_ws").val(res.no_ws).trigger("change");
                            $("#"+prefix+"no_ws_input").val(res.no_ws_input).trigger("change");
                            $("#"+prefix+"style").val(res.style).trigger("change");
                            $("#"+prefix+"style_input").val(res.style).trigger("change");
                            $("#"+prefix+"color_input").val(res.color).trigger("change");
                            $("#"+prefix+"panel_input").val(res.panel).trigger("change");
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal',
                                text: res ? res : 'Form tidak ditemukan.',
                                showCancelButton: false,
                                showConfirmButton: true,
                                confirmButtonText: 'Oke',
                            });
                        }

                        document.getElementById("loading").classList.add("d-none");
                    },
                    error: function(jqXHR) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: 'Form tidak ditemukan.',
                            showCancelButton: false,
                            showConfirmButton: true,
                            confirmButtonText: 'Oke',
                        });

                        document.getElementById("loading").classList.add("d-none");
                    }
                });
            }

            document.getElementById("loading").classList.add("d-none");

            return Swal.fire({
                icon: 'error',
                title: 'Gagal',
                text: 'No. Form tidak ditemukan',
                showCancelButton: false,
                showConfirmButton: true,
                confirmButtonText: 'Oke',
            });
        }

        function getColors(element, prefix) {
            let order = element.value;

            // if (order) {
                document.getElementById("loading").classList.remove("d-none");

                $.ajax({
                    url: "{{ route('get-colors') }}",
                    type: "GET",
                    data: { act_costing_id: order },
                    success: function (response) {
                        document.getElementById("loading").classList.add("d-none");

                        if (response) {
                            $('#'+prefix+'color').empty().append('<option value="">Pilih Color</option>');
                            response.forEach(function (color) {
                                $('#'+prefix+'color').append(`<option value="${color.color}">${color.color}</option>`);
                            });
                            $('#'+prefix+'color').val($('#'+prefix+'color_input').val()).trigger('change');
                        }
                    },
                    error: function (jqXHR) {
                        document.getElementById("loading").classList.add("d-none");

                        console.error(jqXHR);
                    }
                });
            // }
        }

        function getPanels(prefix) {
            let order = $("#"+prefix+"no_ws").val();
            let color = $("#"+prefix+"color").val();

            // if (order && color) {
                document.getElementById("loading").classList.remove("d-none");

                $.ajax({
                    url: "{{ route('get-panels') }}",
                    type: "GET",
                    data: {
                        act_costing_id: order,
                        color: color,
                    },
                    success: function (response) {
                        document.getElementById("loading").classList.add("d-none");

                        if (response) {
                            $('#'+prefix+'panel').empty().append('<option value="">Pilih Panel</option>');
                            response.forEach(function (panel) {
                                $('#'+prefix+'panel').append(`<option value="${panel.panel}">${panel.panel}</option>`);
                            });
                            $('#'+prefix+'panel').val($('#'+prefix+'panel_input').val()).trigger('change');
                        }
                    },
                    error: function (jqXHR) {
                        document.getElementById("loading").classList.add("d-none");

                        console.error(jqXHR);
                    }
                });
            // }
        }

        function calculateRatio(el) {
            let ratio = el.value;
            let ratioIndex = el.getAttribute("data-index");

            if (document.getElementById("modify_ratio_cut_qty_"+ratioIndex)) {
                if (ratio && ratio > 0) {
                    let qtyPly = document.getElementById("modify_ratio_qty_ply").value;
                    let qtyCut = qtyPly * ratio;

                    if (qtyCut != 0) {
                        document.getElementById("modify_ratio_cut_qty_"+ratioIndex).value = qtyCut;
                    } else {
                        document.getElementById("modify_ratio_cut_qty_"+ratioIndex).value = 0;
                    }
                } else {
                    document.getElementById("modify_ratio_cut_qty_"+ratioIndex).value = 0;
                }
            }
        }

        function getFormList() {
            document.getElementById("loading").classList.remove("d-none");

            $.ajax({
                type: "get",
                url: "{{ route('get-no-form-cut') }}",
                dataType: "json",
                success: function (response) {
                    if (response) {
                        $('#no_form_modify_group').empty();
                        $('#no_form_modify_group').append('<option value="">Pilih Form</option>');
                        $.each(response, function (key, value) {
                            $('#no_form_modify_group').append('<option value="' + value.form_cut_id + '" data-type="'+value.type+'">' + value.no_form + '</option>');
                        });
                    }

                    document.getElementById("form_type_modify_group").value = "";

                    document.getElementById("loading").classList.add("d-none");
                },
                error: function (xhr, status, error) {
                    console.error(xhr);

                    document.getElementById("loading").classList.add("d-none");
                }
            });
        }

        function setFormType() {
            const formType = $('#no_form_modify_group option:selected').attr('data-type');
            $('#form_type_modify_group').val(formType);
        }

        function getFormGroupList() {
            document.getElementById("loading").classList.remove("d-none");

            $.ajax({
                type: "get",
                url: "{{ route('get-form-group') }}",
                data: {
                    form_cut_id: $("#no_form_modify_group").val(),
                    form_group: $('#form_group_modify_group').val() ? $('#form_group_modify_group').val() : null,
                    form_type: $('#no_form_modify_group option:selected').attr('data-type')
                },
                dataType: "json",
                success: function (response) {
                    if (response) {
                        $('#form_group_modify_group').empty();
                        $('#form_group_modify_group').append('<option value="">Pilih Form Group</option>');
                        $.each(response, function (key, value) {
                            $('#form_group_modify_group').append('<option value="' + (value.group_stocker ? value.group_stocker : "") + '">' + (value.group_stocker ? value.group_stocker : '/') + " - " + (value.shade ? value.shade : '/') + '</option>');
                        });

                        document.getElementById("loading").classList.add("d-none");
                    }
                },
                error: function (xhr, status, error) {
                    console.error(xhr);

                    document.getElementById("loading").classList.add("d-none");
                }
            });
        }

        function modifyFormGroup() {
            Swal.fire({
                title: 'Update Form Group?',
                html: 'Yakin akan mengubah data group form <br> '+$('#no_form_modify_group option:selected').text()+' / '+$('#form_group_modify_group option:selected').text()+' <br> ke <br> '+$('#form_group_new_modify_group').val()+'?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'UBAH',
                cancelButtonText: 'BATAL',
                confirmButtonColor: "#dc3545"
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById("loading").classList.remove("d-none");

                    $.ajax({
                        type: "post",
                        url: "{{ route("update-form-group") }}",
                        data: {
                            form_cut_id: $('#no_form_modify_group').val(),
                            form_type: $('#no_form_modify_group option:selected').attr('data-type'),
                            no_form: $('#no_form_modify_group option:selected').text(),
                            form_group: $('#form_group_modify_group').val() ? $('#form_group_modify_group').val() : null,
                            form_group_new: $('#form_group_new_modify_group').val() ? $('#form_group_new_modify_group').val() : null,
                        },
                        dataType: "json",
                        success: function (response) {
                            document.getElementById("loading").classList.add("d-none");

                            console.log(response);
                            if (response.status == 200) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Berhasil',
                                    html: response.message,
                                    showCancelButton: false,
                                    showConfirmButton: true,
                                    confirmButtonText: 'Oke',
                                });

                                clearModifyFormGroup();
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Gagal',
                                    html: response.message,
                                    showCancelButton: false,
                                    showConfirmButton: true,
                                    confirmButtonText: 'Oke',
                                });
                            }
                        }, error (jqXHR) {
                            document.getElementById("loading").classList.add("d-none");

                            console.error(jqXHR);

                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal',
                                text: "Terjadi Kesalahan.",
                                showCancelButton: false,
                                showConfirmButton: true,
                                confirmButtonText: 'Oke',
                            });
                        }
                    });
                }
            })
        }

        function clearModifyFormGroup() {
            $('#no_form_modify_group').val("").trigger("change");
            $('#no_form_modify_group').val("").trigger("change");
            $('#no_form_modify_group').val("").trigger("change");
            $('#form_group_modify_group').val("").trigger("change");
            $('#form_group_modify_group').val("").trigger("change");
            $('#form_group_new_modify_group').val("").trigger("change");
        }

        // -Sync Roll Qty-
        let syncRollTable = null;
        let syncRollPreviewId = '';

        function initSyncRollTable() {
            if (syncRollTable) return syncRollTable;

            syncRollTable = $("#sync_roll_table").DataTable({
                processing: true,
                serverSide: false,
                ordering: false,
                searching: false,
                paging: false,
                info: false,
                deferLoading: 0,
                ajax: {
                    url: '{{ route('sisa_kain_form') }}',
                    method: "GET",
                    data: function(d) {
                        d.id = syncRollPreviewId;
                    },
                },
                columns: [
                    { data: "no_form_cut_input" },
                    { data: "no_cut" },
                    { data: "tipe" },
                    { data: "qty" },
                    { data: "unit" },
                    { data: "total_pemakaian_roll" },
                    { data: "short_roll" },
                    { data: "sisa_kain" },
                    { data: "status" },
                    { data: "updated_at" },
                ],
                columnDefs: [
                    {
                        targets: [0],
                        render: (data, type, row, meta) => {
                            switch (row.tipe) {
                                case "REGULAR" :
                                    return "<a class='text-decoration-underline' href = '{{ route("detail-cutting") }}/"+row.id_form+"' target='_blank'>"+data+"</a>"
                                    break;
                                case "PIECE" :
                                    return "<a class='text-decoration-underline' href = '{{ route("process-cutting-piece") }}/"+row.id_form+"' target='_blank'>"+data+"</a>";
                                    break;
                                case "PENERIMAAN CUTTING" :
                                    return "<a class='text-success text-decoration-underline' href = '{{ route("edit-penerimaan-cutting") }}/"+row.id_form+"' target='_blank'>"+data+"</a>";
                                    break;
                                case "REJECT" :
                                    return "<a class='text-decoration-underline' href = '{{ route("edit-cutting-reject") }}/"+row.id_form+"' target='_blank'>"+data+"</a>";
                                    break;
                                default :
                                    return data;
                                    break;
                            }

                            return data;
                        }
                    },
                    {
                        targets: [9],
                        render: (data) => isNotNull(data) ? formatDateTime(data) : '-',
                    },
                    {
                        targets: '_all',
                        className: 'text-nowrap'
                    }
                ],
                createdRow: function (row, data) {
                    // penerimaan cutting hijau, retur cutting merah
                    if (data.tipe == "PENERIMAAN CUTTING") {
                        $(row).find('td').addClass('text-success');
                    } else if (data.tipe == "RETUR CUTTING") {
                        $(row).find('td').addClass('text-danger');
                    }
                }
            });

            return syncRollTable;
        }

        // qty roll saat ini (scanned item) + tabel pemakaian
        function loadSyncRollPreview() {
            initSyncRollTable().ajax.reload();

            return $.ajax({
                url: '{{ route('get-roll-qty') }}',
                type: 'get',
                dataType: 'json',
                data: { id: syncRollPreviewId },
                success: function (res) {
                    document.getElementById('sync_roll_qty').value = res && res.qty !== undefined ? res.qty : '-';
                    document.getElementById('sync_roll_unit').innerText = res && res.unit ? res.unit : '-';
                },
                error: function () {
                    document.getElementById('sync_roll_qty').value = '-';
                    document.getElementById('sync_roll_unit').innerText = '-';
                }
            });
        }

        function previewSyncRoll() {
            let idRoll = $('#sync_roll_id').val().trim();

            if (!idRoll) {
                return Swal.fire({
                    icon: 'warning',
                    title: 'Barcode kosong',
                    text: 'Harap isi barcode / ID roll.',
                });
            }

            syncRollPreviewId = idRoll;
            document.getElementById('sync_roll_button').disabled = false;

            loadSyncRollPreview();
        }

        function syncRollQty() {
            let idRoll = syncRollPreviewId;

            if (!idRoll || idRoll != $('#sync_roll_id').val().trim()) {
                return Swal.fire({
                    icon: 'info',
                    title: 'Preview dulu',
                    text: 'Klik Preview untuk melihat pemakaian roll sebelum sync.',
                });
            }

            document.getElementById("loading").classList.remove("d-none");

            $.ajax({
                type: "post",
                url: "{{ route("sync-roll-qty") }}",
                data: {
                    id_roll: idRoll,
                },
                dataType: "json",
                success: function (response) {
                    document.getElementById("loading").classList.add("d-none");

                    Swal.fire({
                        icon: response.status == 200 ? "success" : "error",
                        title: response.status == 200 ? "Proses Selesai" : "Proses Gagal",
                        html: response.message,
                        confirmButtonText: 'Oke',
                    });

                    // tampilkan hasil setelah sync
                    loadSyncRollPreview();
                },
                error: function (jqXHR) {
                    document.getElementById("loading").classList.add("d-none");

                    console.error(jqXHR);

                    Swal.fire({
                        icon: "error",
                        title: "Proses Gagal",
                        html: (jqXHR.responseJSON && jqXHR.responseJSON.message) ? jqXHR.responseJSON.message : "Terjadi kesalahan.",
                        confirmButtonText: 'Oke',
                    });
                }
            });
        }

        // input barcode berubah -> wajib preview ulang
        document.getElementById('sync_roll_id').addEventListener('input', () => {
            document.getElementById('sync_roll_button').disabled = $('#sync_roll_id').val().trim() != syncRollPreviewId || !syncRollPreviewId;
        });

        // tabel di dalam modal: sesuaikan lebar kolom saat modal dibuka
        document.getElementById('syncRollQty').addEventListener('shown.bs.modal', () => {
            initSyncRollTable().columns.adjust();
            document.getElementById('sync_roll_id').focus();
        });

        function deleteRedundantRoll() {
            Swal.fire({
                title: 'Hapus Redundant Roll?',
                html: 'Yakin akan menghapus redundant roll? <br> '+$('#delete_roll_id').val()+'?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'UBAH',
                cancelButtonText: 'BATAL',
                confirmButtonColor: "#dc3545"
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById("loading").classList.remove("d-none");

                    $.ajax({
                        type: "post",
                        url: "{{ route("delete-redundant-roll") }}",
                        data: {
                            id_roll: $('#delete_roll_id').val(),
                        },
                        dataType: "json",
                        success: function (response) {
                            document.getElementById("loading").classList.add("d-none");

                            console.log(response);

                            if (response.status == 200) {
                                Swal.fire({
                                    icon: "success",
                                    title: "Proses Selesai",
                                    html: response.message,
                                    showCancelButton: false,
                                    showConfirmButton: true,
                                    confirmButtonText: 'Oke',
                                });
                            } else {
                                Swal.fire({
                                    icon: "error",
                                    title: "Proses Gagal",
                                    html: response.message,
                                    showCancelButton: false,
                                    showConfirmButton: true,
                                    confirmButtonText: 'Oke',
                                });
                            }
                        },
                        error: function (jqXHR) {
                            document.getElementById("loading").classList.add("d-none");

                            console.error(jqXHR);

                            Swal.fire({
                                icon: "error",
                                title: "Terjadi Kesalahan",
                                showCancelButton: false,
                                showConfirmButton: true,
                                confirmButtonText: 'Oke',
                            });
                        }
                    });
                }
            });
        }

        function openImportCuttingManual(){
            $('#importExcel').modal('show');

            saldoAwalCuttingReload();
        }

        function submitImportCuttingManual(e, evt) {
            document.getElementById("loading").classList.remove("d-none");

            evt.preventDefault();

            clearModified();

            $.ajax({
                url: e.getAttribute('action'),
                type: e.getAttribute('method'),
                data: new FormData(e),
                processData: false,
                contentType: false,
                success: async function(res) {
                    document.getElementById("loading").classList.add("d-none");

                    if (res.status == 200) {
                        console.log(res);

                        e.reset();

                        Swal.fire({
                            icon: 'success',
                            title: 'Data Cutting berhasil diupload',
                            showCancelButton: false,
                            showConfirmButton: true,
                            confirmButtonText: 'Oke',
                            timer: 5000,
                            timerProgressBar: true
                        });
                    }
                },
                error: function (jqXHR) {
                    document.getElementById("loading").classList.add("d-none");

                    console.error(jqXHR);
                }
            });
        }

        function openImportSaldoAwalCutting() {
            $('#importSaldoAwalExcel').modal('show');

            saldoAwalCuttingReload();
        }

        function submitImportSaldoAwalCutting(e, evt) {
            document.getElementById("loading").classList.remove("d-none");

            if (evt && evt.preventDefault) {
                evt.preventDefault();
            }

            // Get file input
            const fileInput = e.querySelector('input[type="file"]');

            if (!fileInput || !fileInput.files || fileInput.files.length === 0) {
                document.getElementById("loading").classList.add("d-none");
                Swal.fire({
                    icon: 'warning',
                    title: 'File Belum Dipilih',
                    text: 'Silakan pilih file Excel terlebih dahulu.',
                    showCancelButton: false,
                    showConfirmButton: true,
                    confirmButtonText: 'Oke',
                });
                return;
            }

            // Validate file extension
            const file = fileInput.files[0];
            const validExtensions = ['xlsx', 'xls'];
            const fileExtension = file.name.split('.').pop().toLowerCase();

            if (!validExtensions.includes(fileExtension)) {
                document.getElementById("loading").classList.add("d-none");
                Swal.fire({
                    icon: 'error',
                    title: 'Format File Salah',
                    text: 'Hanya file Excel (.xlsx, .xls) yang diperbolehkan.',
                    showCancelButton: false,
                    showConfirmButton: true,
                    confirmButtonText: 'Oke',
                });
                return;
            }

            $.ajax({
                url: '{{ route('import-saldo-awal-cutting') }}',
                type: 'post',
                data: new FormData(e),
                processData: false,
                contentType: false,
                success: async function(res) {
                    document.getElementById("loading").classList.add("d-none");

                    if (res.status == 200) {
                        console.log(res);

                        e.reset();
                        fileInput.value = '';

                        Swal.fire({
                            icon: 'success',
                            title: 'Data Cutting berhasil diupload',
                            showCancelButton: false,
                            showConfirmButton: true,
                            confirmButtonText: 'Oke'
                        }).then(() => {
                            saldoAwalCuttingReload();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: res.message || 'Terjadi kesalahan saat upload file',
                            showCancelButton: false,
                            showConfirmButton: true,
                            confirmButtonText: 'Oke',
                        });
                    }
                },
                error: function (jqXHR) {
                    document.getElementById("loading").classList.add("d-none");

                    console.error(jqXHR);

                    Swal.fire({
                        icon: 'error',
                        title: 'Terjadi Kesalahan',
                        text: 'Gagal mengupload file. Silakan coba lagi.',
                        showCancelButton: false,
                        showConfirmButton: true,
                        confirmButtonText: 'Oke',
                    });
                }
            });
        }

        // Initialize DataTable for #saldo-awal-cutting-pcs-table
        $('#saldo-awal-cutting-pcs-table').DataTable({
            processing: true,
            serverSide: true,
            ordering: false,
            paging: true,
            searching: true,
            info: true,
            lengthChange: true,
            pageLength: 10,
            ajax: {
                url: '{{ route('get-saldo-awal-cutting-tmp') }}',
                type: 'GET'
            },
            columns: [
                { data: 'tgl_trans' },
                { data: 'id_so_det' },
                { data: 'buyer' },
                { data: 'ws' },
                { data: 'style' },
                { data: 'color' },
                { data: 'size' },
                { data: 'panel' },
                { data: 'saldo' }
            ],
            columnDefs: [
                {
                    targets: "_all",
                    className: "text-nowrap"
                }
            ]
        });

        function saldoAwalCuttingReload() {
            $('#saldo-awal-cutting-pcs-table').DataTable().ajax.reload();
        }

        function submitSaldoAwalCutting(e, evt) {
            if (evt && evt.preventDefault) {
                evt.preventDefault();
            }

            // Ask for confirmation before sending request
            Swal.fire({
                icon: 'warning',
                title: 'Konfirmasi',
                text: 'Yakin akan simpan, Saldo Awal Cutting?',
                showCancelButton: true,
                confirmButtonText: 'Ya, Simpan',
                cancelButtonText: 'Batal',
                reverseButtons: true
            }).then((result) => {
                if (!result.isConfirmed) return;

                document.getElementById("loading").classList.remove("d-none");

                $.ajax({
                    url: e.getAttribute('action'),
                    type: e.getAttribute('method'),
                    processData: false,
                    contentType: false,
                    success: async function(res) {
                        document.getElementById("loading").classList.add("d-none");

                        if (res.status == 200) {
                            console.log(res);

                            e.reset();

                            Swal.fire({
                                icon: 'success',
                                title: 'Data Saldo Cutting berhasil disimpan',
                                html: res.message,
                                showCancelButton: false,
                                showConfirmButton: true,
                                confirmButtonText: 'Oke'
                            }).then(() => {
                                $('#importSaldoAwalExcel').modal('hide');
                                saldoAwalCuttingReload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal',
                                text: res.message || 'Terjadi kesalahan',
                                showCancelButton: false,
                                showConfirmButton: true,
                                confirmButtonText: 'Oke',
                            });
                        }
                    },
                    error: function (jqXHR) {
                        document.getElementById("loading").classList.add("d-none");

                        console.error(jqXHR);

                        Swal.fire({
                            icon: 'error',
                            title: 'Terjadi Kesalahan',
                            text: 'Gagal menyimpan saldo awal. Silakan coba lagi.',
                            showCancelButton: false,
                            showConfirmButton: true,
                            confirmButtonText: 'Oke',
                        });
                    }
                });
            });
        }

        function emptySaldoAwal(type = 'tmp') {
            Swal.fire({
                title: 'Kosongkan Saldo Awal?',
                html: 'Yakin akan mengosongkan semua saldo awal '+(type == 'tmp' ? 'Temporary' : 'Aktual')+'?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'KOSONGKAN',
                cancelButtonText: 'BATAL',
                confirmButtonColor: "#dc3545"
            }).then((result) => {
                if (result.isConfirmed) {
                    emptySaldoAwalSubmit(type);
                }
            });
        }

        function emptySaldoAwalSubmit(type = 'tmp') {
            document.getElementById("loading").classList.remove("d-none");

            $.ajax({
                type: "post",
                url: '{{ route('empty-saldo-awal-cutting') }}',
                data: {
                    type: type
                },
                dataType: "json",
                success: function (response) {
                    document.getElementById("loading").classList.add("d-none");

                    Swal.fire({
                        icon: response.status == 200 ? "success" : "error" ,
                        title: response.status == 200 ? "Berhasil" : "Gagal" ,
                        html: response.message ? response.message : (response.status == 200 ? "Berhasil mengosongkan saldo awal" : "Terjadi kesalahan saat mengosongkan saldo awal")
                    }).then(() => {
                        saldoAwalCuttingReload();
                    });
                },
                error: function (jqXHR) {
                    document.getElementById("loading").classList.add("d-none");

                    Swal.fire({
                        icon: "error",
                        title: "Gagal",
                        html: "Terjadi Kesalahan"
                    }).then(() => {
                        saldoAwalCuttingReload();
                    });
                }
            });
        }

        function openImportSaldoAwalCuttingDetail() {
            $('#importSaldoAwalDetailExcel').modal('show');

            saldoAwalCuttingDetailReload();
        }

        function submitImportSaldoAwalCuttingDetail(e, evt) {
            document.getElementById("loading").classList.remove("d-none");

            if (evt && evt.preventDefault) {
                evt.preventDefault();
            }

            // Get file input
            const fileInput = e.querySelector('input[type="file"]');

            if (!fileInput || !fileInput.files || fileInput.files.length === 0) {
                document.getElementById("loading").classList.add("d-none");
                Swal.fire({
                    icon: 'warning',
                    title: 'File Belum Dipilih',
                    text: 'Silakan pilih file Excel terlebih dahulu.',
                    showCancelButton: false,
                    showConfirmButton: true,
                    confirmButtonText: 'Oke',
                });
                return;
            }

            // Validate file extension
            const file = fileInput.files[0];
            const validExtensions = ['xlsx', 'xls'];
            const fileExtension = file.name.split('.').pop().toLowerCase();

            if (!validExtensions.includes(fileExtension)) {
                document.getElementById("loading").classList.add("d-none");
                Swal.fire({
                    icon: 'error',
                    title: 'Format File Salah',
                    text: 'Hanya file Excel (.xlsx, .xls) yang diperbolehkan.',
                    showCancelButton: false,
                    showConfirmButton: true,
                    confirmButtonText: 'Oke',
                });
                return;
            }

            $.ajax({
                url: '{{ route('import-saldo-awal-cutting-detail') }}',
                type: 'post',
                data: new FormData(e),
                processData: false,
                contentType: false,
                success: async function(res) {
                    document.getElementById("loading").classList.add("d-none");

                    if (res.status == 200) {
                        console.log(res);

                        e.reset();
                        fileInput.value = '';

                        Swal.fire({
                            icon: 'success',
                            title: 'Data Cutting Detail berhasil diupload',
                            showCancelButton: false,
                            showConfirmButton: true,
                            confirmButtonText: 'Oke'
                        }).then(() => {
                            saldoAwalCuttingDetailReload();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: res.message || 'Terjadi kesalahan saat upload file',
                            showCancelButton: false,
                            showConfirmButton: true,
                            confirmButtonText: 'Oke',
                        });
                    }
                },
                error: function (jqXHR) {
                    document.getElementById("loading").classList.add("d-none");

                    console.error(jqXHR);

                    Swal.fire({
                        icon: 'error',
                        title: 'Terjadi Kesalahan',
                        text: 'Gagal mengupload file. Silakan coba lagi.',
                        showCancelButton: false,
                        showConfirmButton: true,
                        confirmButtonText: 'Oke',
                    });
                }
            });
        }

        // Initialize DataTable for #saldo-awal-cutting-pcs-table
        $('#saldo-awal-cutting-pcs-detail-table').DataTable({
            processing: true,
            serverSide: true,
            ordering: false,
            paging: true,
            searching: true,
            info: true,
            lengthChange: true,
            pageLength: 10,
            ajax: {
                url: '{{ route('get-saldo-awal-cutting-detail-tmp') }}',
                type: 'GET'
            },
            columns: [
                { data: 'tgl_trans' },
                { data: 'id_so_det' },
                { data: 'buyer' },
                { data: 'ws' },
                { data: 'style' },
                { data: 'color' },
                { data: 'size' },
                { data: 'panel' },
                { data: 'part' },
                { data: 'saldo' }
            ],
            columnDefs: [
                {
                    targets: "_all",
                    className: "text-nowrap"
                }
            ]
        });

        function saldoAwalCuttingDetailReload() {
            $('#saldo-awal-cutting-pcs-detail-table').DataTable().ajax.reload();
        }

        function submitSaldoAwalCuttingDetail(e, evt) {
            if (evt && evt.preventDefault) {
                evt.preventDefault();
            }

            // Ask for confirmation before sending request
            Swal.fire({
                icon: 'warning',
                title: 'Konfirmasi',
                text: 'Yakin akan simpan, Saldo Awal Cutting?',
                showCancelButton: true,
                confirmButtonText: 'Ya, Simpan',
                cancelButtonText: 'Batal',
                reverseButtons: true
            }).then((result) => {
                if (!result.isConfirmed) return;

                document.getElementById("loading").classList.remove("d-none");

                $.ajax({
                    url: e.getAttribute('action'),
                    type: e.getAttribute('method'),
                    processData: false,
                    contentType: false,
                    success: async function(res) {
                        document.getElementById("loading").classList.add("d-none");

                        if (res.status == 200) {
                            console.log(res);

                            e.reset();

                            Swal.fire({
                                icon: 'success',
                                title: 'Data Saldo Cutting berhasil disimpan',
                                html: res.message,
                                showCancelButton: false,
                                showConfirmButton: true,
                                confirmButtonText: 'Oke'
                            }).then(() => {
                                $('#importSaldoAwalExcel').modal('hide');
                                saldoAwalCuttingReload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal',
                                text: res.message || 'Terjadi kesalahan',
                                showCancelButton: false,
                                showConfirmButton: true,
                                confirmButtonText: 'Oke',
                            });
                        }
                    },
                    error: function (jqXHR) {
                        document.getElementById("loading").classList.add("d-none");

                        console.error(jqXHR);

                        Swal.fire({
                            icon: 'error',
                            title: 'Terjadi Kesalahan',
                            text: 'Gagal menyimpan saldo awal. Silakan coba lagi.',
                            showCancelButton: false,
                            showConfirmButton: true,
                            confirmButtonText: 'Oke',
                        });
                    }
                });
            });
        }

        // INIT DATATABLE IMPORT CUTTING MANUAL
        let tableImportCuttingManual = $('#datatable-import-cutting-manual').DataTable({
            paging: true,
            searching: true,
            ordering: false,
            info: true,
            autoWidth: false,
            responsive: true
        });

        // PREVIEW IMPORT CUTTING MANUAL
        function previewImportCuttingManual()
        {
            let form = document.getElementById('formImportExcel');
            let formData = new FormData(form);

            $.ajax({
                url: "{{ route('preview-import-cutting-manual') }}",
                type: "POST",
                data: formData,
                processData: false,
                contentType: false,
                beforeSend: function(){
                    Swal.fire({
                        title: 'Loading...',
                        text: 'Sedang preview data',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                },
                success: function(response){
                    Swal.close();

                    tableImportCuttingManual.clear().draw();

                    response.data.forEach((item) => {
                        tableImportCuttingManual.row.add([
                            item.tanggal,
                            item.ws,
                            item.color,
                            item.size,
                            item.panel,
                            item.qty
                        ]).draw(false);
                    });

                    $('#items').val(JSON.stringify(response.data));

                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: 'Preview berhasil ditampilkan',
                        timer: 1500,
                        showConfirmButton: false
                    });
                },
                error: function(xhr){
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        text: 'Preview gagal'
                    });
                }
            });
        }

        // SAVE IMPORT CUTTING MANUAL
        function saveImportCuttingManual()
        {
            if (tableImportCuttingManual.rows().count() == 0) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Warning',
                    text: 'Data masih kosong!'
                });
                return;
            }

            let form = document.getElementById('formImportExcel');
            let formData = new FormData(form);

            $.ajax({
                url: "{{ route('import-cutting-manual') }}",
                type: "POST",
                data: formData,
                processData: false,
                contentType: false,
                beforeSend: function(){
                    Swal.fire({
                        title: 'Loading...',
                        text: 'Sedang menyimpan data',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                },
                success: function(response){
                    if (response.status != 200) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: response.message
                        });

                        return;
                    }

                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: response.message,
                        timer: 1500,
                        showConfirmButton: false
                    });

                    tableImportCuttingManual.clear().draw();

                    $('#formImportExcel')[0].reset();
                    $('#items').val('');

                    $('#importExcel').modal('hide');
                },
                error: function(xhr){
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        text: 'Gagal simpan data'
                    });
                }
            });
        }

        // Log Cutting
        $(document).on('click', '.btn-toggle-properties-cutting', function (e) {
            e.preventDefault();
            let $wrap = $(this).prev('.properties-cutting-wrap');
            let expanded = $wrap.data('expanded');
            if (expanded) {
                $wrap.css('max-height', '42px').data('expanded', false);
                $(this).html('<i class="fas fa-chevron-down fa-xs"></i> Lihat');
            } else {
                $wrap.css('max-height', $wrap[0].scrollHeight + 'px').data('expanded', true);
                $(this).html('<i class="fas fa-chevron-up fa-xs"></i> Sembunyikan');
            }
        });

        $('#logs_cutting_subject_type').on('change', function() {
            loadActivity();
            logsCuttingReload()
        });

        $('#logs_cutting_tanggal_awal, #logs_cutting_tanggal_akhir, #logs_cutting_activity').on('change', function () {
            logsCuttingReload();
        });

        function openLogsCutting() {
            $('#logsCutting').modal('show');

            logsCuttingReload();
            loadActivity();
        }

        let logsCuttingTable = null;

        function logsCuttingReload() {
            if ($.fn.DataTable.isDataTable('#datatable-logs-cutting')) {
                $('#datatable-logs-cutting').DataTable().ajax.reload();
                return;
            }

            logsCuttingTable = $('#datatable-logs-cutting').DataTable({
                processing: true,
                serverSide: true,
                destroy: true,
                order: [[0, 'desc']],
                ajax: {
                    url: "{{ route('get-logs-cutting') }}",
                    type: "GET",
                    data: function(d) {
                        d.tanggal_awal = $('#logs_cutting_tanggal_awal').val();
                        d.tanggal_akhir = $('#logs_cutting_tanggal_akhir').val();
                        d.subject_type = $('#logs_cutting_subject_type').val();
                        d.activity = $('#logs_cutting_activity').val();
                    }
                },
                columns: [
                    {
                        data: 'id'
                    },
                    {
                        data: 'created_at'
                    },
                    {
                        data: 'subject_id'
                    },
                    {
                        data: 'activity'
                    },
                    {
                        data: 'subject_type'
                    },
                    {
                        data: 'properties_formatted',
                        orderable: false,
                    },
                    {
                        data: 'user_name'
                    }
                ],
                columnDefs: [
                    {
                        targets: [5],
                        render: (data) => {
                            if (!data || data === '-') return '-';
                            return `
                                <div class="properties-cutting-wrap" style="max-height:45px;overflow:hidden;transition:max-height .3s ease;">
                                    <small>${data}</small>
                                </div>
                                <a href="#" class="btn-toggle-properties-cutting text-primary" style="font-size:11px;cursor:pointer;">
                                    <i class="fas fa-chevron-down fa-xs"></i> Lihat
                                </a>`;
                        },
                    },
                    {
                        targets: '_all',
                        defaultContent: '-',
                    },
                ],
                initComplete: function() {
                    var api = this.api();
                    // Baris filter : clone tanpa event & kelas sorting supaya klik / ketik di input tidak ikut mengurutkan
                    $('#datatable-logs-cutting thead tr:first').clone().appendTo('#datatable-logs-cutting thead');
                    $('#datatable-logs-cutting thead tr:eq(1) th').each(function(i) {
                        $(this).removeClass('sorting sorting_asc sorting_desc').removeAttr('aria-sort aria-label tabindex');
                        $(this).html('<input type="text" class="form-control form-control-sm" placeholder="Filter..." />');

                        let timer = null;
                        $('input', this).on('click', function(e) {
                            e.stopPropagation();
                        }).on('keyup change', function() {
                            const value = this.value;
                            clearTimeout(timer);
                            timer = setTimeout(function() {
                                if (api.column(i).search() !== value) {
                                    api.column(i).search(value).draw();
                                }
                            }, 400);
                        });
                    });
                },
            });
        }

        function loadActivity() {
            $.ajax({
                url: "{{ route('get-logs-cutting-activity') }}",
                type: "GET",
                data: {
                    subject_type: $('#logs_cutting_subject_type').val()
                },
                success: function(res) {

                    let html = '<option value="">Semua</option>';

                    $.each(res, function(i, item) {
                        html += `<option value="${item}">${item}</option>`;
                    });

                    $('#logs_cutting_activity').html(html);
                }
            });
        }

        // Log Cutting Piece
        $(document).on('click', '.btn-toggle-properties-cutting-piece', function (e) {
            e.preventDefault();
            let $wrap = $(this).prev('.properties-cutting-piece-wrap');
            let expanded = $wrap.data('expanded');
            if (expanded) {
                $wrap.css('max-height', '42px').data('expanded', false);
                $(this).html('<i class="fas fa-chevron-down fa-xs"></i> Lihat');
            } else {
                $wrap.css('max-height', $wrap[0].scrollHeight + 'px').data('expanded', true);
                $(this).html('<i class="fas fa-chevron-up fa-xs"></i> Sembunyikan');
            }
        });
        $('#logs_cutting_piece_subject_type').on('change', function() {
            loadPieceActivity();
            logsCuttingPieceReload()
        });

        $('#logs_cutting_piece_tanggal_awal, #logs_cutting_piece_tanggal_akhir, #logs_cutting_piece_activity').on('change', function () {
            logsCuttingPieceReload();
        });

        function openLogsCuttingPiece() {
            $('#logsCuttingPiece').modal('show');

            logsCuttingPieceReload();
            loadPieceActivity();
        }

        let logsCuttingPieceTable = null;

        function logsCuttingPieceReload() {
            if ($.fn.DataTable.isDataTable('#datatable-logs-cutting-piece')) {
                $('#datatable-logs-cutting-piece').DataTable().ajax.reload();
                return;
            }

            logsCuttingPieceTable = $('#datatable-logs-cutting-piece').DataTable({
                orderCellsTop: true,
                processing: true,
                serverSide: true,
                destroy: true,
                order: [[0, 'desc']],
                ajax: {
                    url: "{{ route('get-logs-cutting-piece') }}",
                    type: "GET",
                    data: function(d) {
                        d.tanggal_awal = $('#logs_cutting_piece_tanggal_awal').val();
                        d.tanggal_akhir = $('#logs_cutting_piece_tanggal_akhir').val();
                        d.subject_type = $('#logs_cutting_piece_subject_type').val();
                        d.activity = $('#logs_cutting_piece_activity').val();
                    }
                },
                columns: [
                    {
                        data: 'created_at'
                    },
                    {
                        data: 'subject_id'
                    },
                    {
                        data: 'activity'
                    },
                    {
                        data: 'subject_type'
                    },
                    {
                        data: 'route_name'
                    },
                    {
                        data: 'properties_formatted',
                        orderable: false,
                    },
                    {
                        data: 'user_name'
                    }
                ],
                columnDefs: [
                    {
                        targets: [5],
                        render: (data) => {
                            if (!data || data === '-') return '-';
                            return `
                                <div class="properties-cutting-piece-wrap" style="max-height:45px;overflow:hidden;transition:max-height .3s ease;">
                                    <small>${data}</small>
                                </div>
                                <a href="#" class="btn-toggle-properties-cutting-piece text-primary" style="font-size:11px;cursor:pointer;">
                                    <i class="fas fa-chevron-down fa-xs"></i> Lihat
                                </a>`;
                        },
                    },
                    {
                        targets: '_all',
                        defaultContent: '-',
                    },
                ],
                initComplete: function() {
                    var api = this.api();
                    // Baris filter : clone tanpa event & kelas sorting supaya klik / ketik di input tidak ikut mengurutkan
                    $('#datatable-logs-cutting-piece thead tr:first').clone().appendTo('#datatable-logs-cutting-piece thead');
                    $('#datatable-logs-cutting-piece thead tr:eq(1) th').each(function(i) {
                        $(this).removeClass('sorting sorting_asc sorting_desc').removeAttr('aria-sort aria-label tabindex');
                        $(this).html('<input type="text" class="form-control form-control-sm" placeholder="Filter..." />');

                        let timer = null;
                        $('input', this).on('click', function(e) {
                            e.stopPropagation();
                        }).on('keyup change', function() {
                            const value = this.value;
                            clearTimeout(timer);
                            timer = setTimeout(function() {
                                if (api.column(i).search() !== value) {
                                    api.column(i).search(value).draw();
                                }
                            }, 400);
                        });
                    });
                },
            });
        }

        function loadPieceActivity() {
            $.ajax({
                url: "{{ route('get-logs-cutting-piece-activity') }}",
                type: "GET",
                data: {
                    subject_type: $('#logs_cutting_piece_subject_type').val()
                },
                success: function(res) {

                    let html = '<option value="">Semua</option>';

                    $.each(res, function(i, item) {
                        html += `<option value="${item}">${item}</option>`;
                    });

                    $('#logs_cutting_piece_activity').html(html);
                }
            });
        }

        function exportExcelLogsCutting() {
            Swal.fire({ title: 'Please Wait...', html: 'Exporting Data...', didOpen: () => { Swal.showLoading(); }, allowOutsideClick: false });
            $.ajax({
                type: 'GET',
                url: "{{ route('export-logs-cutting') }}",
                data: {
                    tanggal_awal  : $('#logs_cutting_tanggal_awal').val(),
                    tanggal_akhir : $('#logs_cutting_tanggal_akhir').val(),
                    subject_type  : $('#logs_cutting_subject_type').val(),
                    activity      : $('#logs_cutting_activity').val(),
                },
                xhrFields: { responseType: 'blob' },
                success: function(response) {
                    Swal.close();
                    let link = document.createElement('a');
                    link.href = window.URL.createObjectURL(new Blob([response]));
                    link.download = 'Logs_Cutting_' + $('#logs_cutting_tanggal_awal').val() + '_' + $('#logs_cutting_tanggal_akhir').val() + '.xlsx';
                    link.click();
                },
                error: function() { Swal.fire({ title: 'Gagal Export', icon: 'error' }); }
            });
        }

        function exportExcelLogsCuttingPiece() {
            Swal.fire({ title: 'Please Wait...', html: 'Exporting Data...', didOpen: () => { Swal.showLoading(); }, allowOutsideClick: false });
            $.ajax({
                type: 'GET',
                url: "{{ route('export-logs-cutting-piece') }}",
                data: {
                    tanggal_awal  : $('#logs_cutting_piece_tanggal_awal').val(),
                    tanggal_akhir : $('#logs_cutting_piece_tanggal_akhir').val(),
                    subject_type  : $('#logs_cutting_piece_subject_type').val(),
                    activity      : $('#logs_cutting_piece_activity').val(),
                },
                xhrFields: { responseType: 'blob' },
                success: function(response) {
                    Swal.close();
                    let link = document.createElement('a');
                    link.href = window.URL.createObjectURL(new Blob([response]));
                    link.download = 'Logs_Cutting_Piece_' + $('#logs_cutting_piece_tanggal_awal').val() + '_' + $('#logs_cutting_piece_tanggal_akhir').val() + '.xlsx';
                    link.click();
                },
                error: function() { Swal.fire({ title: 'Gagal Export', icon: 'error' }); }
            });
        }

        function exportExcelLogsScannedItem() {
            Swal.fire({ title: 'Please Wait...', html: 'Exporting Data...', didOpen: () => { Swal.showLoading(); }, allowOutsideClick: false });
            $.ajax({
                type: 'GET',
                url: "{{ route('export-logs-scanned-item') }}",
                data: {
                    tanggal_awal  : $('#logs_scanned_item_tanggal_awal').val(),
                    tanggal_akhir : $('#logs_scanned_item_tanggal_akhir').val(),
                    activity      : $('#logs_scanned_item_activity').val(),
                },
                xhrFields: { responseType: 'blob' },
                success: function(response) {
                    Swal.close();
                    let link = document.createElement('a');
                    link.href = window.URL.createObjectURL(new Blob([response]));
                    link.download = 'Logs_Scanned_Item_' + $('#logs_scanned_item_tanggal_awal').val() + '_' + $('#logs_scanned_item_tanggal_akhir').val() + '.xlsx';
                    link.click();
                },
                error: function() { Swal.fire({ title: 'Gagal Export', icon: 'error' }); }
            });
        }

        function exportExcelLogsMethod() {
            let url = "{{ route('export-logs-method') }}";

            let params = new URLSearchParams({
                tanggal_awal: $('#logs_method_tanggal_awal').val(),
                tanggal_akhir: $('#logs_method_tanggal_akhir').val()
            });

            fetch(url + '?' + params.toString())
                .then(response => response.blob())
                .then(blob => {

                    let downloadUrl = window.URL.createObjectURL(blob);

                    let a = document.createElement('a');
                    a.href = downloadUrl;
                    a.download = 'Logs_Method_' + $('#logs_method_tanggal_awal').val() + '_' + $('#logs_method_tanggal_akhir').val() + '.xlsx';

                    document.body.appendChild(a);
                    a.click();

                    a.remove();
                    window.URL.revokeObjectURL(downloadUrl);
                })
                .catch(error => {
                    console.error(error);

                    Swal.fire({
                        icon: 'error',
                        title: 'Export gagal'
                    });
                });
        }

        // Log Scanned Item
        $(document).on('click', '.btn-toggle-properties-scanned-item', function (e) {
            e.preventDefault();
            let $wrap = $(this).prev('.properties-scanned-item-wrap');
            let expanded = $wrap.data('expanded');
            if (expanded) {
                $wrap.css('max-height', '42px').data('expanded', false);
                $(this).html('<i class="fas fa-chevron-down fa-xs"></i> Lihat');
            } else {
                $wrap.css('max-height', $wrap[0].scrollHeight + 'px').data('expanded', true);
                $(this).html('<i class="fas fa-chevron-up fa-xs"></i> Sembunyikan');
            }
        });
        $('#logs_scanned_item_subject_type').on('change', function() {
            loadScannedItemActivity();
            logsScannedItemReload()
        });

        $('#logs_scanned_item_tanggal_awal, #logs_scanned_item_tanggal_akhir, #logs_scanned_item_activity').on('change', function () {
            logsScannedItemReload();
        });

        function openLogsScannedItem() {
            $('#logsScannedItem').modal('show');

            logsScannedItemReload();
            loadScannedItemActivity();
        }

        let logsScannedItemTable = null;

        function logsScannedItemReload() {
            if ($.fn.DataTable.isDataTable('#datatable-logs-scanned-item')) {
                $('#datatable-logs-scanned-item').DataTable().ajax.reload();
                return;
            }

            logsScannedItemTable = $('#datatable-logs-scanned-item').DataTable({
                processing: true,
                serverSide: true,
                destroy: true,
                order: [[0, 'desc']],
                ajax: {
                    url: "{{ route('get-logs-cutting') }}",
                    type: "GET",
                    data: function(d) {
                        d.tanggal_awal = $('#logs_scanned_item_tanggal_awal').val();
                        d.tanggal_akhir = $('#logs_scanned_item_tanggal_akhir').val();
                        d.subject_type = $('#logs_scanned_item_subject_type').val();
                        d.activity = $('#logs_scanned_item_activity').val();
                    }
                },
                columns: [
                    {
                        data: 'created_at'
                    },
                    {
                        data: 'subject_id'
                    },
                    {
                        data: 'activity'
                    },
                    {
                        data: 'subject_type'
                    },
                    {
                        data: 'route_name'
                    },
                    {
                        data: 'properties_formatted',
                        orderable: false,
                    },
                    {
                        data: 'user_name'
                    }
                ],
                columnDefs: [
                    {
                        targets: [5],
                        render: (data) => {
                            if (!data || data === '-') return '-';
                            return `
                                <div class="properties-scanned-item-wrap" style="max-height:45px;overflow:hidden;transition:max-height .3s ease;">
                                    <small>${data}</small>
                                </div>
                                <a href="#" class="btn-toggle-properties-scanned-item text-primary" style="font-size:11px;cursor:pointer;">
                                    <i class="fas fa-chevron-down fa-xs"></i> Lihat
                                </a>`;
                        },
                    },
                    {
                        targets: '_all',
                        defaultContent: '-',
                    },
                ],
                initComplete: function() {
                    var api = this.api();
                    $('#datatable-logs-scanned-item thead tr:first').clone(true).appendTo('#datatable-logs-scanned-item thead');
                    $('#datatable-logs-scanned-item thead tr:eq(1) th').each(function(i) {
                        $(this).html('<input type="text" class="form-control form-control-sm" placeholder="Filter..." />');
                        $('input', this).on('keyup change', function() {
                            if (api.column(i).search() !== this.value) {
                                api.column(i).search(this.value).draw();
                            }
                        });
                    });
                },
            });
        }

        function loadScannedItemActivity() {
            $.ajax({
                url: "{{ route('get-logs-cutting-activity') }}",
                type: "GET",
                data: {
                    subject_type: $('#logs_scanned_item_subject_type').val()
                },
                success: function(res) {

                    let html = '<option value="">Semua</option>';

                    $.each(res, function(i, item) {
                        html += `<option value="${item}">${item}</option>`;
                    });

                    $('#logs_scanned_item_activity').html(html);
                }
            });
        }

        function restoreLog() {
            let logId = $('#log_id_restore').val();

            if (!logId) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Gagal',
                    text: 'Harap masukkan Log ID.',
                    showConfirmButton: true,
                });
                return;
            }

            Swal.fire({
                title: 'Anda Yakin?',
                text: `Akan memulihkan data dari log ID #${logId}. Tindakan ini tidak dapat diurungkan.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Ya, Lanjutkan!',
                cancelButtonText: 'Batal',
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: '{{ route('restore-activity-log') }}',
                        type: 'POST',
                        data: {
                            _token: '{{ csrf_token() }}',
                            log_id: logId
                        },
                        success: function(res) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil',
                                text: res.message,
                                showConfirmButton: true,
                            });
                        },
                        error: function(jqXHR) {
                            let res = jqXHR.responseJSON;
                            let message = (res && res.message ? res.message : 'Terjadi kesalahan.');
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal',
                                text: message,
                                showConfirmButton: true,
                            });
                        }
                    });
                }
            });
        }

        function openLogsMethod() {
            $('#logsMethod').modal('show');
            logsMethodReload();
        }

        let logsMethodTable = null;

        function logsMethodReload() {
            console.log('meee')
            if ($.fn.DataTable.isDataTable('#datatable-logs-method')) {
                $('#datatable-logs-method').DataTable().ajax.reload();
                return;
            }

            logsMethodTable = $('#datatable-logs-method').DataTable({
                processing: true,
                serverSide: true,
                destroy: true,
                order: [[0, 'desc']],
                ajax: {
                    url: "{{ route('get-logs-method') }}",
                    type: "GET",
                    data: function(d) {
                        d.tanggal_awal = $('#logs_method_tanggal_awal').val();
                        d.tanggal_akhir = $('#logs_method_tanggal_akhir').val();
                    }
                },
                columns: [
                    {
                        data: 'created_at'
                    },
                    {
                        data: 'no_form'
                    },
                    {
                        data: 'roll_count'
                    },
                    {
                        data: 'note'
                    },
                    {
                        data: 'username_app'
                    }
                ],
                columnDefs: [
                    {
                        targets: '_all',
                        defaultContent: '-',
                    },
                ],
                initComplete: function() {
                    var api = this.api();
                    $('#datatable-logs-method thead tr:first').clone(true).appendTo('#datatable-logs-method thead');
                    $('#datatable-logs-method thead tr:eq(1) th').each(function(i) {
                        $(this).html('<input type="text" class="form-control form-control-sm" placeholder="Filter..." />');
                        $('input', this).on('keyup change', function() {
                            if (api.column(i).search() !== this.value) {
                                api.column(i).search(this.value).draw();
                            }
                        });
                    });
                },
            });
        }

        function openGenerateFormCutOutput() {
            $('#no_form_generate_cut_output').val(null).trigger('change');

            $('#generateFormCutOutputModal').modal('show');
        }

        function generateFormCutOutput(force = false) {
            const formCutId = $('#no_form_generate_cut_output').val();
            const noForm = $('#no_form_generate_cut_output option:selected').text();

            if (!formCutId) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Gagal',
                    text: 'Harap pilih No. Form terlebih dahulu.',
                    showConfirmButton: true,
                });

                return;
            }

            Swal.fire({
                title: 'Generate Form Cut Output?',
                html: force ?
                    'Data switching output form <b>'+noForm+'</b> akan hangus. Tetap lanjutkan?' :
                    'Form <b>'+noForm+'</b> digenerate ulang. Lanjutkan?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: force ? 'TETAP GENERATE' : 'GENERATE',
                cancelButtonText: 'BATAL',
                confirmButtonColor: "#dc3545"
            }).then((result) => {
                if (!result.isConfirmed) {
                    return;
                }

                document.getElementById("loading").classList.remove("d-none");

                $.ajax({
                    type: "post",
                    url: "{{ route('generate-form-cut-output') }}",
                    data: {
                        _token: '{{ csrf_token() }}',
                        form_cut_id: formCutId,
                        force: force ? 1 : 0,
                    },
                    dataType: "json",
                    success: function (response) {
                        document.getElementById("loading").classList.add("d-none");

                        // Form pernah dipakai switching output, minta konfirmasi ulang
                        if (response.status == 409) {
                            Swal.fire({
                                icon: 'warning',
                                title: 'Perhatian',
                                html: response.message,
                                showCancelButton: true,
                                confirmButtonText: 'LANJUTKAN',
                                cancelButtonText: 'BATAL',
                                confirmButtonColor: "#dc3545"
                            }).then((confirmation) => {
                                if (confirmation.isConfirmed) {
                                    generateFormCutOutput(true);
                                }
                            });

                            return;
                        }

                        if (response.status == 200) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil',
                                html: response.message,
                                showCancelButton: false,
                                showConfirmButton: true,
                                confirmButtonText: 'Oke',
                            });

                            $('#no_form_generate_cut_output').val(null).trigger('change');
                            $('#generateFormCutOutputModal').modal('hide');
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal',
                                html: response.message,
                                showCancelButton: false,
                                showConfirmButton: true,
                                confirmButtonText: 'Oke',
                            });
                        }
                    },
                    error: function (jqXHR) {
                        document.getElementById("loading").classList.add("d-none");

                        console.error(jqXHR);

                        let response = jqXHR.responseJSON;

                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            html: (response && response.message ? response.message : 'Terjadi kesalahan.'),
                            showCancelButton: false,
                            showConfirmButton: true,
                            confirmButtonText: 'Oke',
                        });
                    }
                });
            });
        }

        function generateFormCutOutputAll(force = false) {
            Swal.fire({
                title: 'Generate Semua Form Cut Output?',
                html: force ?
                    'Data switching output pada form yang dilewati akan hangus. Tetap lanjutkan?' :
                    'Output <b>seluruh form berstatus SELESAI PENGERJAAN</b> akan digenerate ulang. Proses ini memakan waktu lama. Lanjutkan?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: force ? 'TETAP GENERATE' : 'GENERATE SEMUA',
                cancelButtonText: 'BATAL',
                confirmButtonColor: "#dc3545"
            }).then((result) => {
                if (!result.isConfirmed) {
                    return;
                }

                document.getElementById("loading").classList.remove("d-none");

                $.ajax({
                    type: "post",
                    url: "{{ route('generate-form-cut-output-all') }}",
                    data: {
                        _token: '{{ csrf_token() }}',
                        force: force ? 1 : 0,
                    },
                    dataType: "json",
                    success: function (response) {
                        document.getElementById("loading").classList.add("d-none");

                        if (response.status == 200) {
                            let skippedSwitching = response.additional ? response.additional.skipped_switching : 0;

                            // Masih ada form yang dilewati karena switching, tawarkan generate paksa
                            if (!force && skippedSwitching > 0) {
                                Swal.fire({
                                    icon: 'warning',
                                    title: 'Perhatian',
                                    html: response.message + '<br><br>Generate ulang form yang ada switching output?',
                                    showCancelButton: true,
                                    confirmButtonText: 'LANJUTKAN',
                                    cancelButtonText: 'CUKUP',
                                    confirmButtonColor: "#dc3545"
                                }).then((confirmation) => {
                                    if (confirmation.isConfirmed) {
                                        generateFormCutOutputAll(true);
                                    }
                                });

                                return;
                            }

                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil',
                                html: response.message,
                                showCancelButton: false,
                                showConfirmButton: true,
                                confirmButtonText: 'Oke',
                            });

                            $('#no_form_generate_cut_output').val(null).trigger('change');
                            $('#generateFormCutOutputModal').modal('hide');
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal',
                                html: response.message,
                                showCancelButton: false,
                                showConfirmButton: true,
                                confirmButtonText: 'Oke',
                            });
                        }
                    },
                    error: function (jqXHR) {
                        document.getElementById("loading").classList.add("d-none");

                        console.error(jqXHR);

                        let response = jqXHR.responseJSON;

                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            html: (response && response.message ? response.message : 'Terjadi kesalahan.'),
                            showCancelButton: false,
                            showConfirmButton: true,
                            confirmButtonText: 'Oke',
                        });
                    }
                });
            });
        }

        const rekapCustomConfig = {
            fabric: {
                title: 'Rekap Fabric Barcode',
                url: "{{ route('rekap-fabric-custom') }}",
                note: 'Hanya untuk tanggal setelah 30 September 2026 dan periode yang sudah closing. Saldo diambil dari report Mutasi Fabric Barcode. Rekap yang sudah ada di periode ini dihapus lalu diisi ulang, rekap sesudahnya yang sudah ada ikut diperbarui berurutan.',
                // Default 2 bulan sebelum hari ini (sama dengan jadwal), paling awal Oktober 2026
                dateFrom: "{{ max(now()->subMonthsNoOverflow(2)->startOfMonth()->toDateString(), '2026-10-01') }}",
                dateTo: "{{ max(now()->subMonthsNoOverflow(2)->endOfMonth()->toDateString(), '2026-10-31') }}",
            },
        };

        function openRekapCustom(type) {
            document.getElementById("rekap_custom_type").value = type;
            document.getElementById("rekapCustomLabel").innerText = rekapCustomConfig[type].title;
            document.getElementById("rekap_custom_note").innerText = rekapCustomConfig[type].note;
            document.getElementById("rekap_custom_date_from").value = rekapCustomConfig[type].dateFrom || "";
            document.getElementById("rekap_custom_date_to").value = rekapCustomConfig[type].dateTo || "";

            bootstrap.Modal.getOrCreateInstance(document.getElementById("rekapCustomModal")).show();
        }

        function runRekapCustom() {
            const config = rekapCustomConfig[document.getElementById("rekap_custom_type").value];
            const dateFrom = document.getElementById("rekap_custom_date_from").value;
            const dateTo = document.getElementById("rekap_custom_date_to").value;

            if (!dateFrom || !dateTo) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Peringatan',
                    html: 'Tanggal awal dan akhir harus diisi.',
                    confirmButtonText: 'Oke',
                });

                return;
            }

            Swal.fire({
                title: 'Mulai ' + config.title + '?',
                html: '<span class="text-danger"><b>Critical</b></span> <br> Periode <b>' + dateFrom + '</b> s/d <b>' + dateTo + '</b>',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'JALANKAN',
                cancelButtonText: 'BATAL',
                confirmButtonColor: "#dc3545"
            }).then((result) => {
                if (!result.isConfirmed) {
                    return;
                }

                let elapsedInterval = null;

                Swal.fire({
                    title: 'Please Wait...',
                    html: 'Menjalankan ' + config.title + '... <br><br> <b>0</b>s elapsed...',
                    didOpen: () => {
                        Swal.showLoading();

                        let elapsed = 0;
                        const elapsedElement = Swal.getPopup().querySelector("b");
                        elapsedInterval = setInterval(() => {
                            elapsed++;
                            elapsedElement.textContent = elapsed;
                        }, 1000);
                    },
                    allowOutsideClick: false,
                });

                $.ajax({
                    type: "post",
                    url: config.url,
                    data: {
                        date_from: dateFrom,
                        date_to: dateTo,
                    },
                    dataType: "json",
                    success: function (response) {
                        clearInterval(elapsedInterval);

                        if (response.status == 200) {
                            bootstrap.Modal.getOrCreateInstance(document.getElementById("rekapCustomModal")).hide();
                        }

                        Swal.fire({
                            icon: response.status == 200 ? 'success' : 'error',
                            title: response.status == 200 ? 'Berhasil' : 'Gagal',
                            html: response.message ? response.message : 'Terjadi kesalahan.',
                            confirmButtonText: 'Oke',
                        });
                    },
                    error: function (jqXHR) {
                        clearInterval(elapsedInterval);

                        console.error(jqXHR);

                        let response = jqXHR.responseJSON;
                        let message = response && response.message ? response.message : 'Terjadi kesalahan.';
                        if (response && response.errors) {
                            message = Object.values(response.errors).flat().join('<br>');
                        }

                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            html: message,
                            confirmButtonText: 'Oke',
                        });
                    }
                });
            });
        }
    </script>
@endsection
