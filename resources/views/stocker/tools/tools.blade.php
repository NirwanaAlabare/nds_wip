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
        /* Tabel Undo Import Stocker Manual */
        #datatable-undo-import-stocker-manual {
            font-size: 0.8rem;
        }
        #datatable-undo-import-stocker-manual th,
        #datatable-undo-import-stocker-manual td {
            white-space: nowrap;
            vertical-align: middle;
            padding: 0.3rem 0.5rem;
        }
        #datatable-undo-import-stocker-manual thead tr:first-child th {
            background: #f8f9fa;
        }
        #datatable-undo-import-stocker-manual .undo-import-stocker-manual-filter {
            min-width: 70px;
            font-size: 0.75rem;
            padding: 0.15rem 0.35rem;
        }
        #datatable-undo-import-stocker-manual td.undo-notes {
            white-space: normal;
            min-width: 150px;
        }
        #datatable-undo-import-stocker-manual tfoot th {
            background: #f8f9fa;
        }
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
                <i class="fa-solid fa-screwdriver-wrench"></i> Stocker Tools
            </h5>
        </div>
        <div class="card-body">
            @include('layouts.tools-search')
            <div class="row g-3">
                <div class="col-md-12">
                    <h5 class="text-sb-secondary fw-bold mt-3">Reset Stocker</h5>
                </div>
                <div class="col-md-4">
                    <a type="button" class="home-item" data-keywords="reset hapus stocker form" data-bs-toggle="modal" data-bs-target="#resetStockerModal">
                        <div class="card h-100">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-gears"></i> Reset Stocker Form</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a type="button" class="home-item" data-keywords="reset hapus stocker id" data-bs-toggle="modal" data-bs-target="#resetStockerIdModal">
                        <div class="card h-100">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-gears"></i> Reset Stocker by ID</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a type="button" class="home-item" data-keywords="reset hapus stocker double duplikat redundant" onclick="resetRedundantStocker()">
                        <div class="card h-100">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-gears"></i> Reset Redundant Stocker</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a type="button" class="home-item" data-keywords="reset undo hapus stocker additional tambahan" data-bs-toggle="modal" data-bs-target="#undoStockerAdditionalModal">
                        <div class="card h-100">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-gears"></i> Reset Stocker Additional</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a type="button" class="home-item" data-keywords="reset undo modify size qty" data-bs-toggle="modal" data-bs-target="#resetModifySizeQty">
                        <div class="card h-100">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-gears"></i> Reset Modify Size Qty</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a type="button" class="home-item" data-keywords="reset undo separate pisah stocker" data-bs-toggle="modal" data-bs-target="#resetSeparateStocker">
                        <div class="card h-100">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-gears"></i> Reset Separate Stocker</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-12">
                    <h5 class="text-sb-secondary fw-bold mt-3">Restore Data</h5>
                </div>
                <div class="col-md-4">
                    <a type="button" class="home-item" data-keywords="restore kembalikan undo stocker logs log" data-bs-toggle="modal" data-bs-target="#restoreStockerLogModal">
                        <div class="card h-100">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-gears"></i> Restore Stocker Log</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a href="{{ route('reset-stocker-form-log') }}" class="home-item" data-keywords="log riwayat history reset hapus stocker form">
                        <div class="card h-100">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-clock-rotate-left"></i> Log Reset Stocker</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a href="{{ route('update-part-secondary-log') }}" class="home-item" data-keywords="log riwayat history update ubah part secondary restore">
                        <div class="card h-100">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-clock-rotate-left"></i> Log Update Part Secondary</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-12">
                    <h5 class="text-sb-secondary fw-bold mt-3">Modify Data</h5>
                </div>
                <div class="col-md-4">
                    <a type="button" class="home-item" data-keywords="ubah edit part split pisah" data-bs-toggle="modal" data-bs-target="#modifyPartSplitModal">
                        <div class="card h-100">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-gears"></i> Modify Part Split</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-12">
                    <h5 class="text-sb-secondary fw-bold mt-3">Populate Data</h5>
                </div>
                <div class="col-md-4">
                    <a type="button" class="home-item" data-keywords="import upload excel stocker manual" onclick="openImportStockerManual()">
                        <div class="card h-100">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-gears"></i> Import Stocker Manual</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a type="button" class="home-item" data-keywords="check undo batal hapus import stocker manual" data-bs-toggle="modal" data-bs-target="#undoImportStockerManualModal">
                        <div class="card h-100">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-gears"></i> Check & Undo Import Stocker Manual</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a type="button" class="home-item" data-keywords="inject stocker range awal akhir qty ply" onclick="openInjectStockerRange()">
                        <div class="card h-100">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-gears"></i> Inject Stocker Range</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a type="button" class="home-item" data-keywords="atur ulang urutan stocker group rearrange" data-bs-toggle="modal" data-bs-target="#rearrangeGroup">
                        <div class="card h-100">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-gears"></i> Rearrange Stocker Group</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a type="button" class="home-item" data-keywords="recalculate hitung ulang stocker transaksi qty" data-bs-toggle="modal" data-bs-target="#recalculateStockerTransaction">
                        <div class="card h-100">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-gears"></i> Recalculate Stocker</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4 d-none">
                    <a type="button" class="home-item" data-keywords="ubah edit stocker order ws" data-bs-toggle="modal" data-bs-target="#modifyStockerOrderModal">
                        <div class="card h-100">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-gears"></i> Modify Stocker Order</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-12">
                    <h5 class="text-sb-secondary fw-bold mt-3">Mismatch Data</h5>
                </div>
                <div class="col-md-4">
                    <a href="{{ route('check-cancel-stocker') }}" class="home-item" data-keywords="cek check stocker cancel batal">
                        <div class="card h-100">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-triangle-exclamation"></i> Check Cancel Stocker</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a href="{{ route('check-mismatch-part-stocker') }}" class="home-item" data-keywords="cek check mismatch selisih part stocker">
                        <div class="card h-100">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-triangle-exclamation"></i> Check Mismatch Part Stocker</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a href="{{ route('check-missmatched-order-stocker') }}" class="home-item" data-keywords="cek check mismatch selisih order ws stocker">
                        <div class="card h-100">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-triangle-exclamation"></i> Check Mismatch Order Stocker</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a href="{{ route('check-stocker-tidak-valid') }}" class="home-item" data-keywords="cek check stocker tanpa form tidak valid">
                        <div class="card h-100">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-triangle-exclamation"></i> Check Stocker Without Form</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a href="{{ route('check-stocker-by-filter') }}" class="home-item" data-keywords="cek check stocker sequence urutan year">
                        <div class="card h-100">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-filter"></i> Check Stocker Sequence</h5>
                            </div>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Reset Stocker -->
    <div class="modal fade" id="resetStockerModal" tabindex="-1" aria-labelledby="resetStockerModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-sb">
                    <h1 class="modal-title fs-5" id="resetStockerModalLabel">Reset Stocker Form</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">No. Form</label>
                        <select name="no_form" id="no_form" class="form-control" style="width: 100%;"  onchange="setFormType();getFormGroupList();getFormSizeList();getFormStockerList();">
                            <option value="">Pilih Form</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Form Type</label>
                        <input type="text" class="form-control" id="form_type" id="form_type" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Group</label>
                        <select name="form_group" id="form_group" class="form-control select2bs4form" style="width: 100%;" onchange="getFormSizeList();getFormStockerList()">
                            <option value="">Pilih Form Group</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Size</label>
                        <select name="form_size" id="form_size" class="form-control" style="width: 100%;" multiple onchange="getFormStockerList()">
                        </select>
                        <small class="text-muted">Kosongkan untuk semua size</small>
                    </div>
                    <div>
                        <label class="form-label">Stocker</label>
                        <select name="form_stocker" id="form_stocker" class="form-control" style="width: 100%;">
                            <option value="">Pilih Form Stocker</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="fa fa-times"></i> Batal</button>
                    <button type="button" class="btn btn-sb" onclick="resetStockerForm()"><i class="fa fa-rotate-left"></i> Reset</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Reset Stocker By id -->
    <div class="modal fade" id="resetStockerIdModal" tabindex="-1" aria-labelledby="resetStockerIdModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-sb">
                    <h1 class="modal-title fs-5" id="resetStockerIdModalLabel">Reset Stocker ID</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Stocker ID</label>
                        <textarea class="form-control" name="stocker_ids" id="stocker_ids" cols="30" rows="10"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="fa fa-times"></i> Batal</button>
                    <button type="button" class="btn btn-sb" onclick="resetStockerId()"><i class="fa fa-rotate-left"></i> Reset</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Restore Stocker Log -->
    <div class="modal fade" id="restoreStockerLogModal" tabindex="-1" aria-labelledby="restoreStockerLogModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-sb">
                    <h1 class="modal-title fs-5" id="restoreStockerLogModalLabel">Restore Stocker Log</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Table</label>
                        <select name="table" id="table" class="form-control select2bs4restorestockerlog" style="width: 100%;">
                            <option value="">Pilih Table</option>
                            <option value="stocker_input">Stocker</option>
                            <option value="dc_in_input">DC In Input</option>
                            <option value="secondary_in_input">Secondary In Input</option>
                            <option value="secondary_inhouse_in_input">Secondary Inhouse In Input</option>
                            <option value="secondary_inhouse_input">Secondary Inhouse Input</option>
                            <option value="trolley_stocker">Stock Trolley</option>
                            <option value="loading_line">Loading Line</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Log</label>
                        <textarea class="form-control" name="stocker_log" id="stocker_log" cols="30" rows="10"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="fa fa-times"></i> Batal</button>
                    <button type="button" class="btn btn-sb" onclick="restoreStockerLog()"><i class="fa fa-rotate-left"></i> Restore</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Reset Modify Size Qty -->
    <div class="modal fade" id="resetModifySizeQty" tabindex="-1" aria-labelledby="resetModifySizeQtyLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-sb">
                    <h1 class="modal-title fs-5" id="resetModifySizeQtyLabel">Reset Modify Size Qty</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">No. Form</label>
                        <select name="no_form_modify_size_qty" id="no_form_modify_size_qty" class="form-control select2bs4modifysizeqty" style="width: 100%;">
                            <option value="">Pilih Form</option>
                        </select>
                    </div>
                </div>

                <div class="card-body">
                        <div class="row">
                        <div class="table-responsive">
                            <table id="tableResetModifySizeQty" class="table table-bordered table-hover w-100">
                                <thead class="table-light">
                                    <tr>
                                        <th class="text-center">Size</th>
                                        <th class="text-center">Ratio</th>
                                        <th class="text-center">Qty Cut</th>
                                        <th class="text-center">Catatan</th>
                                        <th class="text-center">Group</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td colspan="5" class="text-center text-muted">
                                            Belum ada data
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="fa fa-times"></i> Batal</button>
                    <button type="button" class="btn btn-sb" onclick="resetModifySizeQty()"><i class="fa fa-rotate-left"></i> Reset</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Reset Separate Stocker -->
    <div class="modal fade" id="resetSeparateStocker" tabindex="-1" aria-labelledby="resetSeparateStockerLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-sb">
                    <h1 class="modal-title fs-5" id="resetSeparateStockerLabel">Reset Separate Stocker</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">No. Form</label>
                        <select name="no_form_separate_stocker" id="no_form_separate_stocker" class="form-control select2bs4separatestocker" style="width: 100%;">
                            <option value="">Pilih Form</option>
                        </select>
                    </div>
                </div>

                <div class="card-body">
                    <div class="row">
                        <div class="table-responsive">
                            <table id="tableResetSeparateStocker" class="table table-bordered table-hover w-100">
                                <thead class="table-light">
                                    <tr>
                                        <th class="text-center">Size</th>
                                        <th class="text-center">Ratio</th>
                                        <th class="text-center">Qty Cut</th>
                                        <th class="text-center">Group Roll</th>
                                        <th class="text-center">Group</th>
                                        <th class="text-center">Separate Qty</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td colspan="5" class="text-center text-muted">
                                            Belum ada data
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="fa fa-times"></i> Batal</button>
                    <button type="button" class="btn btn-sb" onclick="resetSeparateStocker()"><i class="fa fa-rotate-left"></i> Reset</button>
                </div>
            </div>
        </div>
    </div>


    {{-- Import Manual --}}
    {{-- <div class="modal fade" id="importExcel" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable" role="document">
            <form method="post" action="{{ route('import-stocker-manual') }}" enctype="multipart/form-data" style="display: contents;" onsubmit="submitImportStockerManual(this, event)">
                <div class="modal-content">
                    <div class="modal-header bg-sb text-light">
                        <h5 class="modal-title" id="exampleModalLabel">Import Stocker Manual</h5>
                        <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        {{ csrf_field() }}
                        <label for="images" class="drop-container" id="dropcontainer">
                            <input type="file" name="file" required="required">
                        </label>
                        <a href="{{ asset('example/contoh-import-stocker-manual.xlsx') }}" download class="btn btn-sb-secondary btn-sm"><i class="fa fa-solid fa-download"></i> Contoh Excel</a>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="fa fa-window-close" aria-hidden="true"></i> Close</button>
                        <button type="submit" class="btn btn-sb toastsDefaultDanger"><i class="fa fa-thumbs-up" aria-hidden="true"></i> Import</button>
                    </div>
                </div>
            </form>
        </div>
    </div> --}}

    <!-- Modify Part Split Data -->
    <div class="modal fade" id="modifyPartSplitModal" tabindex="-1" aria-labelledby="modifyPartSplitModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-sb">
                    <h1 class="modal-title fs-5" id="modifyPartSplitModalLabel">Modify Part Split</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted"><small>Tool ini digunakan ketika suatu part stocker ingin dibagi menjadi beberapa sekuen. Atau ketika ingin memulai sekuen baru di part yang sama. <br></p>
                    <div class="mb-3">
                        <label class="form-label">Kode Part</label>
                        <select class="form-select select2bs4partsplit" name="kode_part_split" id="kode_part_split">
                            <option value="">Pilih Part</option>
                        </select>
                    </div>
                    <button class="btn btn-success btn-block mb-3" onclick="getPartInformation();">Get Part Data</button>
                    <input type='hidden' name="part_id_part_split" id="part_id_part_split" class="form-control" style="width: 100%;" readonly>
                    <div class="row justify-content-center align-items-center">
                        <div class="col-md-12">
                            <div class="mb-3">
                                <label class="form-label">Part</label>
                                <input type='text' name="kode_part_part_split" id="kode_part_part_split" class="form-control" style="width: 100%;" readonly>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">No. WS</label>
                                <input type="text" name="no_ws_part_split" id="no_ws_part_split" class="form-control" style="width: 100%;" readonly>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Panel</label>
                                <input type='text' name="panel_part_split" id="panel_part_split" class="form-control" style="width: 100%;" readonly>
                            </div>
                        </div>
                    </div>
                    <hr>
                    <h5 class="my-3">Mulai sekuen baru pada : </h5>
                    <hr>
                    <div class="row justify-content-center align-items-center">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Pilih Form</label>
                                <select name="no_form_part_split" id="no_form_part_split" class="form-control select2bs4partsplit" style="width: 100%;">
                                    <option value="">Pilih Form</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Suffix</label>
                                <input type='text' name="suffix_part_split" id="suffix_part_split" class="form-control" style="width: 100%;">
                            </div>
                        </div>
                        <div class="col-12">
                            <span class="text-muted"><small>*Perubahan ini hanya akan berpengaruh ke range stocker</small></span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <div class="d-flex justify-content-between align-items-center gap-3 w-100">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" value="bypass" id="bypass_stocker_part_split" name="bypass_stocker_part_split">
                            <label class="form-check-label" for="bypass_stocker_part_split">
                                Bypass Stocker
                            </label>
                        </div>
                        <div class="d-flex justify-content-end gap-2">
                            <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="fa fa-times"></i> Batal</button>
                            <button type="button" class="btn btn-sb" onclick="modifyPartSplit()"><i class="fa fa-save"></i> Update</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Import Stocker Manual --}}
    <div class="modal fade" id="importExcel" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-dialog-unscrollable modal-lg" role="document">
            <form id="formImportExcel" enctype="multipart/form-data" style="display: contents;">
                <div class="modal-content">
                    <div class="modal-header bg-sb text-light">
                        <h5 class="modal-title">
                            Import Stocker Manual
                        </h5>
                        <button type="button" class="close" data-bs-dismiss="modal"> <span>&times;</span></button>
                    </div>

                    <div class="modal-body">
                        {{ csrf_field() }}
                        <label class="drop-container">
                            <input type="file" name="file" id="fileImport" required>
                        </label>
                        <a href="{{ asset('example/contoh-import-stocker-manual.xlsx') }}" download class="btn btn-sb-secondary btn-sm">
                            <i class="fa fa-download"></i> Contoh Excel
                        </a>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-danger" data-bs-dismiss="modal">
                            <i class="fa fa-window-close"></i> Close
                        </button>

                        <button type="button" class="btn btn-primary" onclick="previewImportStockerManual()">
                            <i class="fa fa-thumbs-up" aria-hidden="true"></i> Import
                        </button>
                    </div>

                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-12 table-responsive">
                                <table class="table table-bordered w-100" id="datatable-import-stocker-manual">
                                    <thead>
                                        <tr>
                                            <th>Tanggal</th>
                                            <th>WS</th>
                                            <th>Color</th>
                                            <th>Size</th>
                                            <th>Panel</th>
                                            <th>Panel Status</th>
                                            <th>Part Detail</th>
                                            <th>Main/Complement</th>
                                            <th>Part Complement</th>
                                            <th>Tujuan</th>
                                            <th>Proses</th>
                                            <th>Part Status</th>
                                            <th>Shade</th>
                                            <th>Qty Stocker</th>
                                            <th>Notes</th>
                                            <th>Status</th>
                                            <th>Tanggal Proses DC</th>
                                            <th>DC Qty</th>
                                            <th>In Secondary Qty</th>
                                            <th>Out Secondary Qty</th>
                                            <th>Secondary In Qty</th>
                                            <th>WIP Out</th>
                                            <th>Tanggal WIP Out</th>
                                            <th>Loading Line Qty</th>
                                            <th>Tanggal Loading</th>
                                            <th>Loading Line</th>
                                            <th>No Bon Loading</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                        <input type="hidden" name="items" id="items">

                        <div class="col-12 col-md-6 offset-md-3 mt-3 text-center">
                            <button type="button" class="btn btn-success w-100" id="btnSimpan" onclick="saveImportStockerManual()">
                                <i class="fa fa-save"></i> SIMPAN
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Inject Stocker Range --}}
    <div class="modal fade" id="injectStockerRangeModal" tabindex="-1" aria-labelledby="injectStockerRangeModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable modal-xl">
            <div class="modal-content">
                <div class="modal-header bg-sb text-light">
                    <h1 class="modal-title fs-5" id="injectStockerRangeModalLabel"><i class="fa-solid fa-gears"></i> Inject Stocker Range</h1>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info py-2 small mb-3">
                        Range yang di-inject ikut dihitung sebagai range sebelumnya saat generate stocker part ini.
                        Tanpa No. Form : dihitung sebelum semua form. Dengan No. Form : dihitung mulai form tersebut.
                    </div>
                    <form id="formInjectStockerRange" onsubmit="event.preventDefault(); storeInjectStockerRange();">
                        <div class="row g-2">
                            <div class="col-md-6">
                                <label class="form-label small mb-1">Part (WS / Color / Panel)</label>
                                <select class="form-select form-select-sm" name="part_id" id="inject_part_id" style="width: 100%;" required></select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small mb-1">Size</label>
                                <select class="form-select form-select-sm" name="so_det_id" id="inject_so_det_id" required disabled>
                                    <option value="">Pilih part dulu</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small mb-1">No. Form <small class="text-muted">(opsional)</small></label>
                                <select class="form-select form-select-sm" name="form_cut_id" id="inject_form_cut_id" disabled>
                                    <option value="">Tanpa form</option>
                                </select>
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label small mb-1">Ratio</label>
                                <input type="number" class="form-control form-control-sm" name="ratio" id="inject_ratio" min="1" step="1" required>
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label small mb-1">Shade</label>
                                <input type="text" class="form-control form-control-sm" name="shade" id="inject_shade">
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label small mb-1">Group Stocker</label>
                                <input type="number" class="form-control form-control-sm" name="group_stocker" id="inject_group_stocker" min="1" step="1" required>
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label small mb-1">Qty Ply</label>
                                <input type="number" class="form-control form-control-sm" name="qty_ply" id="inject_qty_ply" min="1" step="1" required>
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label small mb-1">Range Awal</label>
                                <input type="number" class="form-control form-control-sm" name="range_awal" id="inject_range_awal" min="1" step="1" required>
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label small mb-1">Range Akhir</label>
                                <input type="number" class="form-control form-control-sm" name="range_akhir" id="inject_range_akhir" min="1" step="1" required>
                            </div>
                            <div class="col-12 d-flex justify-content-end gap-2 mt-2">
                                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="resetInjectStockerRangeForm()"><i class="fa fa-eraser"></i> Bersihkan</button>
                                <button type="submit" class="btn btn-success btn-sm"><i class="fa fa-save"></i> Simpan</button>
                            </div>
                        </div>
                    </form>
                    <hr>
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm w-100" id="datatable-inject-stocker-range">
                            <thead>
                                <tr>
                                    <th>Action</th>
                                    <th>WS</th>
                                    <th>Style</th>
                                    <th>Color</th>
                                    <th>Panel</th>
                                    <th>Size</th>
                                    <th>Ratio</th>
                                    <th>Shade</th>
                                    <th>Group</th>
                                    <th>Qty Ply</th>
                                    <th>Range Awal</th>
                                    <th>Range Akhir</th>
                                    <th>No. Form</th>
                                    <th>No. Cut</th>
                                    <th>Dibuat</th>
                                    <th>Oleh</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Rearrange Group -->
    <div class="modal fade" id="rearrangeGroup" tabindex="-1" aria-labelledby="rearrangeGroupLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-sb">
                    <h1 class="modal-title fs-5" id="rearrangeGroupLabel">Rearrange Stocker Group</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Tanggal</label>
                        <input type="date" class="form-control" id="rearrange-date">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="fa fa-times"></i> Batal</button>
                    <button type="button" class="btn btn-sb" onclick="rearrangeStockerGroup()"><i class="fa fa-rotate-left"></i> Rearrange</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Recalculate Stocker -->
    <div class="modal fade" id="recalculateStockerTransaction" tabindex="-1" aria-labelledby="recalculateStockerTransactionLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-sb">
                    <h1 class="modal-title fs-5" id="recalculateStockerTransactionLabel">Recalculate Stocker Transaction</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">No. Form</label>
                        <select name="no_form_recalc" id="no_form_recalc" class="form-control" style="width: 100%;">
                            <option value="">Pilih Form</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="fa fa-times"></i> Batal</button>
                    <button type="button" class="btn btn-sb" onclick="recalculateStockerTransaction()"><i class="fa fa-rotate-left"></i> Recalculate</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Undo Stocker Additional -->
    <div class="modal fade" id="undoStockerAdditionalModal" tabindex="-1" aria-labelledby="undoStockerAdditionalModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-sb">
                    <h1 class="modal-title fs-5" id="undoStockerAdditionalModalLabel">Undo Stocker Addtiional</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">No. Form</label>
                        <select name="no_form_undo_stocker_additional" id="no_form_undo_stocker_additional" class="form-control" style="width: 100%;"  onchange="setFormType('_undo_stocker_additional');">
                            <option value="">Pilih Form</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Form Type</label>
                        <input type="text" class="form-control" id="form_type_undo_stocker_additional" id="form_type_undo_stocker_additional" readonly>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="fa fa-times"></i> Batal</button>
                    <button type="button" class="btn btn-sb" onclick="undoStockerAdditional()"><i class="fa fa-rotate-left"></i> Undo</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Undo Import Stocker Manual -->
    <div class="modal fade" id="undoImportStockerManualModal" tabindex="-1" aria-labelledby="undoImportStockerManualModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable modal-xl">
            <div class="modal-content">
                <div class="modal-header bg-sb">
                    <h1 class="modal-title fs-5" id="undoImportStockerManualModalLabel">Undo Import Stocker Manual</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Cari Berdasarkan</label>
                        <div class="input-group">
                            <select class="form-select" id="type_undo_import_stocker_manual" style="max-width: 200px;" onchange="resetUndoImportStockerManual();">
                                <option value="notes" selected>Notes</option>
                                <option value="stocker">ID Stocker / Batch</option>
                            </select>
                            <input type="text" class="form-control" id="stocker_undo_import_stocker_manual" placeholder="STK-xxxx / batch inject / notes" onkeydown="if (event.key == 'Enter') checkUndoImportStockerManual();">
                            <button type="button" class="btn btn-sb-secondary" onclick="checkUndoImportStockerManual()"><i class="fa fa-search"></i> Cek</button>
                        </div>
                        <small class="text-muted">ID Stocker / Batch : semua stocker dalam batch inject yang sama akan di-undo. Notes : semua stocker inject dengan notes yang sama persis akan di-undo (bisa lebih dari satu batch).</small>
                    </div>
                    <div id="result_undo_import_stocker_manual" class="d-none">
                        <div class="mb-3">
                            <label class="form-label">Batch</label>
                            <textarea class="form-control" id="batch_undo_import_stocker_manual" rows="2" readonly></textarea>
                        </div>
                        <p class="mb-2" id="summary_undo_import_stocker_manual"></p>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span><b id="selected_count_undo_import_stocker_manual">0</b> stocker dipilih</span>
                            <div class="d-flex gap-1">
                                <button type="button" class="btn btn-sm btn-success" onclick="exportUndoImportStockerManual()"><i class="fa fa-file-excel"></i> Export</button>
                                <button type="button" class="btn btn-sm btn-danger" id="button_delete_selected_undo_import_stocker_manual" onclick="deleteSelectedUndoImportStockerManual()" disabled><i class="fa fa-trash"></i> Hapus Terpilih</button>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover table-sm w-100" id="datatable-undo-import-stocker-manual">
                                <thead>
                                    <tr>
                                        <th class="text-center align-middle" style="width: 40px; min-width: 40px;"><input type="checkbox" class="form-check-input m-0 position-static" id="check_all_undo_import_stocker_manual" onchange="checkAllUndoImportStockerManual(this.checked)"></th>
                                        <th>Action</th>
                                        <th>ID Stocker</th>
                                        <th>WS</th>
                                        <th>Color</th>
                                        <th>Size</th>
                                        <th>Panel</th>
                                        <th>Qty</th>
                                        <th>Tanggal Proses</th>
                                        <th>DC Qty</th>
                                        <th>IN Secondary Qty</th>
                                        <th>OUT Secondary Qty</th>
                                        <th>Secondary IN Qty</th>
                                        <th>Tanggal WIP OUT</th>
                                        <th>WIP OUT Qty</th>
                                        <th>Loading Qty</th>
                                        <th>Tanggal Loading</th>
                                        <th>Notes</th>
                                        <th>Created By</th>
                                    </tr>
                                    <tr>
                                        <th></th>
                                        <th></th>
                                        <th><input type="text" class="form-control form-control-sm undo-import-stocker-manual-filter" placeholder="ID Stocker"></th>
                                        <th><input type="text" class="form-control form-control-sm undo-import-stocker-manual-filter" placeholder="WS"></th>
                                        <th><input type="text" class="form-control form-control-sm undo-import-stocker-manual-filter" placeholder="Color"></th>
                                        <th><input type="text" class="form-control form-control-sm undo-import-stocker-manual-filter" placeholder="Size"></th>
                                        <th><input type="text" class="form-control form-control-sm undo-import-stocker-manual-filter" placeholder="Panel"></th>
                                        <th><input type="text" class="form-control form-control-sm undo-import-stocker-manual-filter" placeholder="Qty"></th>
                                        <th><input type="text" class="form-control form-control-sm undo-import-stocker-manual-filter" placeholder="Tanggal Proses"></th>
                                        <th><input type="text" class="form-control form-control-sm undo-import-stocker-manual-filter" placeholder="DC Qty"></th>
                                        <th><input type="text" class="form-control form-control-sm undo-import-stocker-manual-filter" placeholder="IN Secondary Qty"></th>
                                        <th><input type="text" class="form-control form-control-sm undo-import-stocker-manual-filter" placeholder="OUT Secondary Qty"></th>
                                        <th><input type="text" class="form-control form-control-sm undo-import-stocker-manual-filter" placeholder="Secondary IN Qty"></th>
                                        <th><input type="text" class="form-control form-control-sm undo-import-stocker-manual-filter" placeholder="Tanggal WIP OUT"></th>
                                        <th><input type="text" class="form-control form-control-sm undo-import-stocker-manual-filter" placeholder="WIP OUT Qty"></th>
                                        <th><input type="text" class="form-control form-control-sm undo-import-stocker-manual-filter" placeholder="Loading Qty"></th>
                                        <th><input type="text" class="form-control form-control-sm undo-import-stocker-manual-filter" placeholder="Tanggal Loading"></th>
                                        <th><input type="text" class="form-control form-control-sm undo-import-stocker-manual-filter" placeholder="Notes"></th>
                                        <th><input type="text" class="form-control form-control-sm undo-import-stocker-manual-filter" placeholder="Created By"></th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                                <tfoot>
                                    <tr class="fw-bold">
                                        <th></th>
                                        <th></th>
                                        <th>Total</th>
                                        <th></th>
                                        <th></th>
                                        <th></th>
                                        <th></th>
                                        <th class="text-end"></th>
                                        <th></th>
                                        <th class="text-end"></th>
                                        <th class="text-end"></th>
                                        <th class="text-end"></th>
                                        <th class="text-end"></th>
                                        <th></th>
                                        <th class="text-end"></th>
                                        <th class="text-end"></th>
                                        <th></th>
                                        <th></th>
                                        <th></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="fa fa-times"></i> Batal</button>
                    <button type="button" class="btn btn-sb" id="button_undo_import_stocker_manual" onclick="undoImportStockerManual()" disabled><i class="fa fa-rotate-left"></i> Undo Semua</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modify Stocker Data -->
    <div class="modal fade" id="modifyStockerOrderModal" tabindex="-1" aria-labelledby="modifyStockerOrderModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-sb">
                    <h1 class="modal-title fs-5" id="modifyStockerOrderModalLabel">Modify Stocker Order</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">ID QR Stocker</label>
                        <input type="text" class="form-control" id="id_qr_stocker_stocker_order_current">
                    </div>
                    <button class="btn btn-success btn-block mb-3" onclick="getStocker('_stocker_order_current')">Get Stocker</button>
                    <div class="row justify-content-center align-items-center">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">No.WS</label>
                                <input type='text' name="no_ws_stocker_order_current" id="no_ws_stocker_order_current" class="form-control" style="width: 100%;" readonly>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Style</label>
                                <input type="text" name="style_stocker_order_current" id="style_stocker_order_current" class="form-control" style="width: 100%;" readonly>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Color</label>
                                <input type='text' name="color_stocker_order_current" id="color_stocker_order_current" class="form-control" style="width: 100%;" readonly>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Size</label>
                                <input type='text' name="size_stocker_order_current" id="size_stocker_order_current" class="form-control" style="width: 100%;" readonly>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Form</label>
                                <input type='text' name="no_form_stocker_order_current" id="no_form_stocker_order_current" class="form-control" style="width: 100%;" readonly>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Qty</label>
                                <input type='text' name="qty_stocker_order_current" id="qty_stocker_order_current" class="form-control" style="width: 100%;" readonly>
                            </div>
                        </div>
                    </div>
                    <hr>
                    <h5 class="my-3">Update TO </h5>
                    <hr>
                    <div class="row justify-content-center align-items-center">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">No.WS</label>
                                <select name="id_ws_stocker_order" id="id_ws_stocker_order" class="form-control select2bs4stockerorder" style="width: 100%;">
                                    <option value="">Pilih WS</option>
                                    @foreach ($orders as $order)
                                        <option value="{{ $order->id }}">{{ $order->kpno }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Style</label>
                                <select name="style_stocker_order" id="style_stocker_order" class="form-control select2bs4stockerorder" style="width: 100%;">
                                    <option value="">Pilih Style</option>
                                    @foreach ($orders as $style)
                                        <option value="{{ $style->id }}">{{ $style->styleno }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Color</label>
                                <select name="color_stocker_order" id="color_stocker_order" class="form-control select2bs4stockerorder" style="width: 100%;">
                                    <option value="">Pilih Color</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Size</label>
                                <select name="size_stocker_order" id="size_stocker_order" class="form-control select2bs4stockerorder" style="width: 100%;">
                                    <option value="">Pilih Size</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="fa fa-times"></i> Batal</button>
                    <button type="button" class="btn btn-sb" onclick="modifyStocker()"><i class="fa fa-save"></i> Update</button>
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

    <!-- ExcelJS -->
    <script src="{{ asset('plugins/export_excel_js/exceljs.min.js') }}"></script>
    <script>
        $('.select2').select2({
            theme: 'bootstrap4'
        });
        $('.select2bs4').select2({
            theme: 'bootstrap4'
        });
        $('.select2bs4form').select2({
            theme: 'bootstrap4',
            dropdownParent: $('#resetStockerModal')
        });
        $('.select2bs4partsplit').select2({
            theme: 'bootstrap4',
            dropdownParent: $('#modifyPartSplitModal')
        });
        $('#form_stocker').select2({
            theme: 'bootstrap4',
            dropdownParent: $('#resetStockerModal'),
            placeholder: 'Pilih Form Stocker',
            allowClear: true,
            minimumInputLength: 1,
            ajax: {
                url: '{{ route('get-form-stocker-select') }}',
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return {
                        q: params.term,
                        page: params.page || 1,
                        form_cut_id: $('#no_form').val(),
                        form_group: $('#form_group').val() ? $('#form_group').val() : null,
                        form_size: $('#form_size').val() || [],
                        form_type: getFormType('#no_form')
                    };
                },
                processResults: function (data) {
                    return {
                        results: data.items || [],
                        pagination: {
                            more: data.more_pages
                        }
                    };
                }
            }
        });
        // No. Form (normal, reject, piece) select2 server side
        function initFormSelect(selector, modal) {
            $(selector).select2({
                theme: 'bootstrap4',
                dropdownParent: $(modal),
                placeholder: 'Pilih Form',
                allowClear: true,
                minimumInputLength: 1,
                ajax: {
                    url: '{{ route('get-no-form-cut-all-select') }}',
                    dataType: 'json',
                    delay: 250,
                    data: function (params) {
                        return {
                            q: params.term,
                            page: params.page || 1
                        };
                    },
                    processResults: function (data) {
                        return {
                            results: data.items || [],
                            pagination: {
                                more: data.more_pages
                            }
                        };
                    }
                }
            });
        }

        // Tipe form (normal / reject / piece) diambil dari data select2 hasil server side
        function getFormType(selector) {
            const selected = $(selector).select2('data')[0];

            return selected && selected.type ? selected.type : '';
        }

        initFormSelect('#no_form', '#resetStockerModal');
        initFormSelect('#no_form_recalc', '#recalculateStockerTransaction');
        initFormSelect('#no_form_undo_stocker_additional', '#undoStockerAdditionalModal');

        $('.select2bs4restorestockerlog').select2({
            theme: 'bootstrap4',
            dropdownParent: $('#restoreStockerLogModal')
        });
        $('.select2bs4stockerorder').select2({
            theme: 'bootstrap4',
            dropdownParent: $('#modifyStockerOrderModal')
        });
        $('.select2bs4modifysizeqty').select2({
            theme: 'bootstrap4',
            dropdownParent: $('#resetModifySizeQty')
        });
        $('.select2bs4separatestocker').select2({
            theme: 'bootstrap4',
            dropdownParent: $('#resetSeparateStocker')
        });

        $(document).ready(function () {
            getFormListModifySizeQty();
            getFormListSeparateStocker();
        });

        function getFormListModifySizeQty() {
            $.ajax({
                type: "GET",
                url: "{{ route('get-no-form-modify-size-qty') }}",
                dataType: "json",
                success: function (response) {
                    let options = '<option value="">Pilih Form</option>';

                    $.each(response, function (key, value) {
                        options += `
                            <option value="${value.form_cut_id}">
                                ${value.no_form}
                            </option>
                        `;
                    });

                    $('#no_form_modify_size_qty').html(options);
                },
                error: function (xhr) {
                    console.error(xhr);
                }
            });
        }

        function getFormListSeparateStocker() {
            $.ajax({
                type: "GET",
                url: "{{ route('get-no-form-separate-stocker') }}",
                dataType: "json",
                success: function (response) {
                    let options = '<option value="">Pilih Form</option>';

                    $.each(response, function (key, value) {
                        options += `
                            <option value="${value.form_cut_id}">
                                ${value.no_form}
                            </option>
                        `;
                    });

                    $('#no_form_separate_stocker').html(options);
                },
                error: function (xhr) {
                    console.error(xhr);
                }
            });
        }

        function setFormType(suffix = '') {
            const formType = getFormType('#no_form'+suffix);
            $('#form_type'+suffix+'').val(formType);
        }

        function getFormGroupList() {
            document.getElementById("loading").classList.remove("d-none");

            $.ajax({
                type: "get",
                url: "{{ route('get-form-group') }}",
                data: {
                    form_cut_id: $("#no_form").val(),
                    form_group: $('#form_group').val() ? $('#form_group').val() : null,
                    form_type: getFormType('#no_form')
                },
                dataType: "json",
                success: function (response) {
                    if (response) {
                        $('#form_group').empty();
                        $('#form_group').append('<option value="">Pilih Form Group</option>');
                        $.each(response, function (key, value) {
                            $('#form_group').append('<option value="' + (value.group_stocker ? value.group_stocker : "") + '">' + (value.group_stocker ? value.group_stocker : '/') + " - " + (value.shade ? value.shade : '/') + '</option>');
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

        $('#form_size').select2({
            theme: 'bootstrap4',
            dropdownParent: $('#resetStockerModal'),
            placeholder: 'Semua Size',
            allowClear: true,
            closeOnSelect: false
        });

        // Daftar size stocker per form (dan group bila dipilih)
        function getFormSizeList() {
            let $sizeSelect = $('#form_size');
            $sizeSelect.empty().trigger('change.select2');

            if (!$('#no_form').val()) {
                return;
            }

            $.ajax({
                type: "get",
                url: "{{ route('get-form-size') }}",
                data: {
                    form_cut_id: $('#no_form').val(),
                    form_group: $('#form_group').val() ? $('#form_group').val() : null,
                    form_type: getFormType('#no_form')
                },
                dataType: "json",
                success: function (response) {
                    $.each(response || [], function (key, value) {
                        $sizeSelect.append($('<option>', { value: value.so_det_id, text: value.size + (value.dest && value.dest != '-' ? ' - ' + value.dest : '') }));
                    });
                    $sizeSelect.trigger('change.select2');
                },
                error: function (xhr) {
                    console.error(xhr);
                }
            });
        }

        function getFormStockerList() {
            // Data stocker diambil server side oleh select2, cukup kosongkan pilihan saat form / group berubah
            $('#form_stocker').val(null).trigger('change');
        }

        function resetStockerForm() {
            let selectedSizes = $('#form_size option:selected').map(function () { return $(this).text(); }).get();

            Swal.fire({
                title: 'Reset Stocker Form?',
                html: 'Data Stocker Form '+$('#no_form option:selected').text()+
                    ($('#form_group').val() ? '<br>Group : '+$('#form_group option:selected').text() : '')+
                    (selectedSizes.length > 0 ? '<br>Size : '+selectedSizes.join(', ') : '')+
                    '<br>akan di-reset.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, Reset',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Please Wait...',
                        html: 'Fixing Data...  <br><br> <b>0</b>s elapsed...',
                        didOpen: () => {
                            Swal.showLoading();

                            let estimatedTime = 0;
                            const estimatedTimeElement = Swal.getPopup().querySelector("b");
                            estimatedTimeInterval = setInterval(() => {
                                estimatedTime++;
                                estimatedTimeElement.textContent = estimatedTime;
                            }, 1000);
                        },
                        allowOutsideClick: false,
                    });

                    $.ajax({
                        type: "post",
                        url: "{{ route('reset-stocker-form') }}",
                        data: {
                            form_cut_id: $('#no_form').val(),
                            form_type: getFormType('#no_form'),
                            no_form: $('#no_form option:selected').text(),
                            form_group: $('#form_group').val() ? $('#form_group').val() : null,
                            form_size: $('#form_size').val() || [],
                            form_stocker: $('#form_stocker').val()
                        },
                        dataType: "json",
                        success: function (response) {
                            if (response.status == 200) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Berhasil',
                                    html: response.message,
                                    showCancelButton: false,
                                    showConfirmButton: true,
                                    confirmButtonText: 'Oke',
                                    confirmButtonColor: "#082149",
                                });
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Gagal',
                                    html: response && response.message ? response.message : 'Terjadi kesalahan',
                                    showCancelButton: false,
                                    showConfirmButton: true,
                                    confirmButtonText: 'Oke',
                                    confirmButtonColor: "#082149",
                                });
                            }
                        }
                    });
                }
            });
        }

        function resetStockerId() {
            Swal.fire({
                title: 'Reset Stocker ID?',
                html: "Data Stocker ID <br> "+$('#stocker_ids').val()+" <br> akan di-reset.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, Reset',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Please Wait...',
                        html: 'Fixing Data...  <br><br> <b>0</b>s elapsed...',
                        didOpen: () => {
                            Swal.showLoading();

                            let estimatedTime = 0;
                            const estimatedTimeElement = Swal.getPopup().querySelector("b");
                            estimatedTimeInterval = setInterval(() => {
                                estimatedTime++;
                                estimatedTimeElement.textContent = estimatedTime;
                            }, 1000);
                        },
                        allowOutsideClick: false,
                    });

                    $.ajax({
                        type: "post",
                        url: "{{ route('reset-stocker-id') }}",
                        data: {
                            stocker_ids: $('#stocker_ids').val(),
                        },
                        dataType: "json",
                        success: function (response) {
                            if (response.status == 200) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Berhasil',
                                    html: response.message,
                                    showCancelButton: false,
                                    showConfirmButton: true,
                                    confirmButtonText: 'Oke',
                                    confirmButtonColor: "#082149",
                                });
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Gagal',
                                    html: response && response.message ? response.message : 'Terjadi kesalahan',
                                    showCancelButton: false,
                                    showConfirmButton: true,
                                    confirmButtonText: 'Oke',
                                    confirmButtonColor: "#082149",
                                });
                            }
                        }
                    });
                }
            });
        }

        function restoreStockerLog() {
            Swal.fire({
                title: 'Please Wait...',
                html: 'Fixing Data...  <br><br> <b>0</b>s elapsed...',
                didOpen: () => {
                    Swal.showLoading();

                    let estimatedTime = 0;
                    const estimatedTimeElement = Swal.getPopup().querySelector("b");
                    estimatedTimeInterval = setInterval(() => {
                        estimatedTime++;
                        estimatedTimeElement.textContent = estimatedTime;
                    }, 1000);
                },
                allowOutsideClick: false,
            });

            $.ajax({
                type: "post",
                url: "{{ route('restore-stocker-log') }}",
                data: {
                    table: $('#table').val(),
                    stocker_log: $('#stocker_log').val(),
                },
                dataType: "json",
                success: function (response) {
                    let totalRow = response ? response : 0;
                    Swal.fire({
                        icon: 'info',
                        title: 'INFO',
                        html: totalRow+" Row(s) Affected.",
                        showCancelButton: false,
                        showConfirmButton: true,
                        confirmButtonText: 'Oke',
                        confirmButtonColor: "#082149",
                    });
                },
                error: function (xhr, status, error) {
                    console.error(xhr);

                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        html: 'Terjadi kesalahan',
                        showCancelButton: false,
                        showConfirmButton: true,
                        confirmButtonText: 'Oke',
                        confirmButtonColor: "#082149",
                    });
                }
            });
        }

        function resetRedundantStocker() {
            Swal.fire({
                title: 'Fix Redundant Stocker',
                html: '<span class="text-danger"><b>Critical</b></span> <br> Yakin akan mengubah data stocker?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'UBAH',
                cancelButtonText: 'BATAL',
                confirmButtonColor: "#dc3545"
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Please Wait...',
                        html: 'Fixing Data...  <br><br> <b>0</b>s elapsed...',
                        didOpen: () => {
                            Swal.showLoading();

                            let estimatedTime = 0;
                            const estimatedTimeElement = Swal.getPopup().querySelector("b");
                            estimatedTimeInterval = setInterval(() => {
                                estimatedTime++;
                                estimatedTimeElement.textContent = estimatedTime;
                            }, 1000);
                        },
                        allowOutsideClick: false,
                    });

                    $.ajax({
                        type: "post",
                        url: "{{ route('reset-redundant-stocker') }}",
                        processData: false,
                        contentType: false,
                        xhrFields:
                        {
                            responseType: 'blob'
                        },
                        success: function(res) {
                            if (res) {
                                console.log(res);

                                var blob = new Blob([res], {type: 'application/pdf'});
                                var link = document.createElement('a');
                                link.href = window.URL.createObjectURL(blob);
                                link.download = "Redundant Stocker.pdf";
                                link.click();
                            }

                            window.location.reload();
                        },
                        error: function(jqXHR) {
                            console.log(jqXHR);

                            Swal.fire({
                                icon:'error',
                                title: 'Error',
                                html: 'Terjadi kesalahan.',
                            });
                        }
                    });
                }
            })
        }

        function openImportStockerManual(){
            $('#importExcel').modal('show');
        }

        // -Inject Stocker Range-
        let datatableInjectStockerRange = null;

        function openInjectStockerRange() {
            $('#injectStockerRangeModal').modal('show');

            if (!datatableInjectStockerRange) {
                initInjectStockerRange();
            } else {
                datatableInjectStockerRange.ajax.reload(null, false);
            }
        }

        // Tabel dibuat saat modal masih tersembunyi : rapikan lebar kolom setelah modal tampil
        $('#injectStockerRangeModal').on('shown.bs.modal', function () {
            if (datatableInjectStockerRange) {
                datatableInjectStockerRange.columns.adjust();
            }
        });

        function initInjectStockerRange() {
            // Part : select2 ajax (cari kode / WS / style / color / panel)
            $('#inject_part_id').select2({
                theme: 'bootstrap4',
                dropdownParent: $('#injectStockerRangeModal'),
                placeholder: 'Cari kode / WS / style / color / panel',
                allowClear: true,
                ajax: {
                    url: '{{ route('inject-stocker-range-parts') }}',
                    dataType: 'json',
                    delay: 300,
                    data: (params) => ({ search: params.term }),
                    processResults: (response) => response,
                },
            }).on('change', function () {
                getInjectStockerRangePartData($(this).val());
            });

            datatableInjectStockerRange = $('#datatable-inject-stocker-range').DataTable({
                processing: true,
                serverSide: true,
                ordering: false,
                pageLength: 25,
                scrollX: true,
                ajax: {
                    url: '{{ route('inject-stocker-range-list') }}',
                },
                columns: [
                    { data: 'id' },
                    { data: 'act_costing_ws' },
                    { data: 'style' },
                    { data: 'color' },
                    { data: 'panel' },
                    { data: 'size' },
                    { data: 'ratio' },
                    { data: 'shade' },
                    { data: 'group_stocker' },
                    { data: 'qty_ply' },
                    { data: 'range_awal' },
                    { data: 'range_akhir' },
                    { data: 'no_form' },
                    { data: 'no_cut' },
                    { data: 'created_at' },
                    { data: 'created_by_username' },
                ],
                columnDefs: [
                    {
                        targets: [0],
                        render: (data) => `<button type="button" class="btn btn-sm btn-danger" onclick="destroyInjectStockerRange(${Number(data)})"><i class="fa fa-trash"></i></button>`
                    },
                    {
                        targets: [12],
                        render: (data) => data ? $('<div>').text(data).html() : '<span class="text-muted">-</span>'
                    },
                    {
                        targets: [14],
                        render: (data) => data ? formatDateTime(data) : '-'
                    },
                    {
                        targets: '_all',
                        className: 'text-nowrap',
                        render: $.fn.dataTable.render.text()
                    },
                ],
            });
        }

        // Size & form (opsional) mengikuti part yang dipilih
        function getInjectStockerRangePartData(partId) {
            let sizeSelect = $('#inject_so_det_id');
            let formSelect = $('#inject_form_cut_id');

            sizeSelect.html('<option value="">Pilih part dulu</option>').prop('disabled', true);
            formSelect.html('<option value="">Tanpa form</option>').prop('disabled', true);

            if (!partId) {
                return;
            }

            $.ajax({
                url: '{{ route('inject-stocker-range-part-data') }}',
                type: 'get',
                data: { part_id: partId },
                success: function (response) {
                    sizeSelect.html('<option value="">Pilih size</option>');
                    (response.sizes || []).forEach((size) => {
                        sizeSelect.append($('<option>').val(size.so_det_id).text(size.size_dest));
                    });
                    sizeSelect.prop('disabled', false);

                    (response.forms || []).forEach((form) => {
                        formSelect.append($('<option>').val(form.id).text(form.no_form + ' | Cut ' + form.no_cut + (form.waktu_selesai ? '' : ' (belum selesai)')));
                    });
                    formSelect.prop('disabled', false);
                },
                error: function (jqXHR) {
                    console.error(jqXHR);

                    iziToast.error({ title: 'Error', message: 'Gagal mengambil data size / form part', position: 'topCenter' });
                }
            });
        }

        function resetInjectStockerRangeForm() {
            $('#formInjectStockerRange')[0].reset();
            $('#inject_part_id').val(null).trigger('change');
        }

        function storeInjectStockerRange() {
            if (Number($('#inject_range_awal').val()) > Number($('#inject_range_akhir').val())) {
                return Swal.fire({ icon: 'warning', title: 'Range tidak valid', text: 'Range awal tidak boleh lebih besar dari range akhir.' });
            }

            Swal.fire({
                title: 'Loading...',
                text: 'Sedang menyimpan data',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            $.ajax({
                url: '{{ route('store-inject-stocker-range') }}',
                type: 'post',
                data: $('#formInjectStockerRange').serialize(),
                success: function (response) {
                    if (response.status != 200) {
                        return Swal.fire({ icon: 'error', title: 'Gagal', html: response.message });
                    }

                    Swal.fire({ icon: 'success', title: 'Berhasil', html: response.message });

                    // Part & size tetap, supaya bisa lanjut input size / range lain
                    $('#inject_ratio, #inject_shade, #inject_group_stocker, #inject_qty_ply, #inject_range_awal, #inject_range_akhir').val('');

                    datatableInjectStockerRange.ajax.reload(null, false);
                },
                error: function (jqXHR) {
                    let res = jqXHR.responseJSON;
                    let message = res && res.errors ? Object.values(res.errors).flat().join('<br>') : (res && res.message ? res.message : 'Terjadi kesalahan saat menyimpan data.');

                    Swal.fire({ icon: 'error', title: 'Gagal', html: message });
                }
            });
        }

        function destroyInjectStockerRange(id) {
            Swal.fire({
                icon: 'warning',
                title: 'Hapus inject stocker range?',
                showCancelButton: true,
                confirmButtonText: 'Hapus',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#dc3545',
            }).then((result) => {
                if (!result.isConfirmed) {
                    return;
                }

                $.ajax({
                    url: '{{ route('destroy-inject-stocker-range') }}/' + id,
                    type: 'delete',
                    success: function (response) {
                        if (response.status != 200) {
                            return Swal.fire({ icon: 'error', title: 'Gagal', html: response.message });
                        }

                        Swal.fire({ icon: 'success', title: 'Berhasil', html: response.message });

                        datatableInjectStockerRange.ajax.reload(null, false);
                    },
                    error: function (jqXHR) {
                        Swal.fire({ icon: 'error', title: 'Gagal', text: 'Terjadi kesalahan saat menghapus data.' });
                    }
                });
            });
        }

        function submitImportStockerManual(e, evt) {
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
                            title: 'Data Stocker berhasil diupload',
                            html: (res.additional && res.additional.batch ? 'Batch : <b>' + res.additional.batch + '</b>' : ''),
                            showCancelButton: false,
                            showConfirmButton: true,
                            confirmButtonText: 'Oke',
                        })
                    }
                },
                error: function (jqXHR) {
                    document.getElementById("loading").classList.add("d-none");

                    console.error(jqXHR);
                }
            });
        }

        function rearrangeStockerGroup() {
            Swal.fire({
                title: 'Rearrange Stocker Group',
                html: '<span class="text-danger"><b>Critical</b></span> <br> Yakin akan mengubah data group stocker di tanggal '+$('#rearrange-date').val()+'?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'UBAH',
                cancelButtonText: 'BATAL',
                confirmButtonColor: "#dc3545"
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Please Wait...',
                        html: 'Rearranging Data...',
                        didOpen: () => {
                            Swal.showLoading()
                        },
                        allowOutsideClick: false,
                    });

                    $.ajax({
                        url: '{{ route('rearrange-groups') }}',
                        type: 'post',
                        data: {
                            date : $('#rearrange-date').val()
                        },
                        success: function(res) {
                            console.log("successs", res);

                            location.reload();
                        },
                        error: function(jqXHR) {
                            console.log("error", jqXHR);
                        }
                    });
                }
            });
        }

        function recalculateStockerTransaction() {
            Swal.fire({
                title: 'Recalculate Stocker',
                html: '<span class="text-danger"><b>Critical</b></span> <br> Yakin akan mengubah data transaksi stocker?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'UBAH',
                cancelButtonText: 'BATAL',
                confirmButtonColor: "#dc3545"
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Please Wait...',
                        html: 'Fixing Data...  <br><br> <b>0</b>s elapsed...',
                        didOpen: () => {
                            Swal.showLoading();

                            let estimatedTime = 0;
                            const estimatedTimeElement = Swal.getPopup().querySelector("b");
                            estimatedTimeInterval = setInterval(() => {
                                estimatedTime++;
                                estimatedTimeElement.textContent = estimatedTime;
                            }, 1000);
                        },
                        allowOutsideClick: false,
                    });

                    $.ajax({
                        type: "post",
                        url: "{{ route('recalculate-stocker-transaction') }}",
                        data: {
                            formCutId: $('#no_form_recalc').val(),
                        },
                        dataType: "json",
                        success: function(res) {
                            if (res) {
                                console.log(res);

                                Swal.fire({
                                    icon: 'info',
                                    title: 'Info',
                                    html: 'Proses Selesai.',
                                });
                            }
                        },
                        error: function(jqXHR) {
                            console.log(jqXHR);

                            Swal.fire({
                                icon:'error',
                                title: 'Error',
                                html: 'Terjadi kesalahan.',
                            });
                        }
                    });
                }
            })
        }

        function undoStockerAdditional(bypass = false) {
            let isSuperAdmin = "{{  Auth::user()->roles()->whereIn('nama_role', ['superadmin', 'accounting'])->count(); }}"

            $.ajax({
                type: "delete",
                url: "{{ route('undo-stocker-additional') }}",
                data: {
                    'id': $('#no_form_undo_stocker_additional').val(),
                    'bypass': bypass
                },
                dataType: "json",
                success: function (response) {
                    console.log(response)

                    if (response) {
                        if (response.status == 401) {
                            Swal.fire({
                                icon: (response.status == 200 ? 'success' : 'error'),
                                title: (response.status == 200 ? 'Berhasil' : 'Gagal'),
                                html: response.message+(isSuperAdmin > 0 ? "<br>Hapus Stocker Additional?" : ""),
                                showConfirmButton: (isSuperAdmin > 0),
                                confirmButtonText: "Ya, Hapus",
                                confirmButtonColor: '#d33141',
                                showCancelButton: true,
                                cancelButtonText: "Batalkan",
                            }).then((result) => {
                                if (result.isConfirmed) {
                                    bypass = true;
                                    undoStockerAdditional(bypass);
                                }
                            });
                        } else {
                            Swal.fire({
                                icon: (response.status == 200 ? 'success' : 'error'),
                                title: (response.status == 200 ? 'Berhasil' : 'Gagal'),
                                html: response.message,
                            });
                        }
                    }
                },
                error: function (jqXHR) {
                    console.error(jqXHR);
                }
            });
        }

        // Undo Import Stocker Manual
        let undoImportStockerManualParam = null;
        let selectedUndoImportStockerManual = new Set();

        function escapeUndoImportStockerManual(value) {
            return $('<div>').text(value ?? '').html();
        }

        let tableUndoImportStockerManual = $('#datatable-undo-import-stocker-manual').DataTable({
            data: [],
            orderCellsTop: true,
            ordering: true,
            order: [],
            paging: true,
            pageLength: 25,
            lengthMenu: [
                [10, 25, 50, 100, -1],
                [10, 25, 50, 100, 'All']
            ],
            columns: [
                {
                    data: 'id_qr_stocker',
                    orderable: false,
                    searchable: false,
                    className: 'text-center align-middle',
                    width: '40px',
                    render: function (data) {
                        return '<input type="checkbox" class="form-check-input m-0 position-static check-undo-import-stocker-manual" value="' + escapeUndoImportStockerManual(data) + '"' + (selectedUndoImportStockerManual.has(data) ? ' checked' : '') + '>';
                    }
                },
                {
                    data: 'id_qr_stocker',
                    orderable: false,
                    searchable: false,
                    className: 'text-center',
                    width: '40px',
                    render: function (data) {
                        return '<button type="button" class="btn btn-sm btn-danger py-0 px-2" title="Hapus" onclick="deleteStockerUndoImportStockerManual([\'' + escapeUndoImportStockerManual(data) + '\'])"><i class="fa fa-trash"></i></button>';
                    }
                },
                { data: 'id_qr_stocker', className: 'fw-bold' },
                { data: 'act_costing_ws' },
                { data: 'color' },
                { data: 'size', className: 'text-center' },
                { data: 'panel' },
                { data: 'qty', className: 'text-end' },
                { data: 'tanggal_dc', className: 'text-center' },
                { data: 'dc_qty', className: 'text-end' },
                { data: 'in_secondary_qty', className: 'text-end' },
                { data: 'out_secondary_qty', className: 'text-end' },
                { data: 'secondary_in_qty', className: 'text-end' },
                { data: 'tanggal_wip_out', className: 'text-center' },
                { data: 'wip_out_qty', className: 'text-end' },
                { data: 'loading_qty', className: 'text-end' },
                { data: 'tanggal_loading', className: 'text-center' },
                { data: 'notes', className: 'undo-notes' },
                { data: 'created_by_username' },
            ],
            columnDefs: [
                {
                    targets: '_all',
                    defaultContent: '',
                    render: function (data, type) {
                        return type === 'display' ? escapeUndoImportStockerManual(data) : (data ?? '');
                    }
                },
            ],
            footerCallback: function () {
                let api = this.api();

                // Total kolom qty (mengikuti filter)
                [7, 9, 10, 11, 12, 14, 15].forEach((index) => {
                    let total = api.column(index, { search: 'applied' }).data().reduce((sum, value) => sum + (parseFloat(value) || 0), 0);

                    $(api.column(index).footer()).html(total.toLocaleString('id-ID'));
                });
            },
            drawCallback: function () {
                updateCheckAllUndoImportStockerManual(this.api());
            }
        });

        // Filter per kolom
        $('#datatable-undo-import-stocker-manual thead tr:eq(1) th').each(function (i) {
            $('input', this).on('keyup change', function () {
                if (tableUndoImportStockerManual.column(i).search() !== this.value) {
                    tableUndoImportStockerManual.column(i).search(this.value).draw();
                }
            });
        });

        // Pilih per baris
        $('#datatable-undo-import-stocker-manual tbody').on('change', '.check-undo-import-stocker-manual', function () {
            if (this.checked) {
                selectedUndoImportStockerManual.add(this.value);
            } else {
                selectedUndoImportStockerManual.delete(this.value);
            }

            updateSelectedUndoImportStockerManual();
        });

        // Pilih semua baris yang lolos filter
        function checkAllUndoImportStockerManual(checked) {
            tableUndoImportStockerManual.rows({ search: 'applied' }).data().each(function (item) {
                if (checked) {
                    selectedUndoImportStockerManual.add(item.id_qr_stocker);
                } else {
                    selectedUndoImportStockerManual.delete(item.id_qr_stocker);
                }
            });

            $('#datatable-undo-import-stocker-manual tbody .check-undo-import-stocker-manual').prop('checked', checked);
            updateSelectedUndoImportStockerManual();
        }

        function updateCheckAllUndoImportStockerManual(api = tableUndoImportStockerManual) {
            let filtered = api.rows({ search: 'applied' }).data().toArray();
            let allChecked = filtered.length > 0 && filtered.every((item) => selectedUndoImportStockerManual.has(item.id_qr_stocker));

            $('#check_all_undo_import_stocker_manual').prop('checked', allChecked);
        }

        function updateSelectedUndoImportStockerManual() {
            $('#selected_count_undo_import_stocker_manual').text(selectedUndoImportStockerManual.size);
            $('#button_delete_selected_undo_import_stocker_manual').prop('disabled', selectedUndoImportStockerManual.size < 1);
            updateCheckAllUndoImportStockerManual();
        }

        function resetUndoImportStockerManual() {
            undoImportStockerManualParam = null;
            selectedUndoImportStockerManual.clear();
            $('#result_undo_import_stocker_manual').addClass('d-none');
            $('#batch_undo_import_stocker_manual').val('');
            $('#summary_undo_import_stocker_manual').html('');
            $('.undo-import-stocker-manual-filter').val('');
            tableUndoImportStockerManual.search('').columns().search('').clear().draw();
            updateSelectedUndoImportStockerManual();
            $('#button_undo_import_stocker_manual').prop('disabled', true);
        }

        function checkUndoImportStockerManual(checkedParam = null) {
            resetUndoImportStockerManual();

            let param = checkedParam ?? {
                type: $('#type_undo_import_stocker_manual').val(),
                value: $('#stocker_undo_import_stocker_manual').val()
            };

            $.ajax({
                type: "get",
                url: "{{ route('check-undo-import-stocker-manual') }}",
                data: param,
                dataType: "json",
                success: function (response) {
                    if (response.status != 200) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            html: response.message,
                        });

                        return;
                    }

                    let data = response.data;

                    // Simpan parameter yang sudah dicek, supaya undo sesuai dengan data yang ditampilkan
                    undoImportStockerManualParam = param;

                    $('#batch_undo_import_stocker_manual').val(data.batch.join('\n'));
                    $('#summary_undo_import_stocker_manual').html(
                        '<b>' + data.batch.length + '</b> Batch, ' +
                        '<b>' + data.stockers.length + '</b> Stocker, ' +
                        '<b>' + data.dc_in + '</b> DC In, ' +
                        '<b>' + data.secondary_inhouse_in + '</b> Secondary Inhouse In, ' +
                        '<b>' + data.secondary_inhouse + '</b> Secondary Inhouse Out, ' +
                        '<b>' + data.secondary_in + '</b> Secondary In, ' +
                        '<b>' + data.wip_out + '</b> WIP Out, ' +
                        '<b>' + data.loading_line + '</b> Loading Line'
                    );

                    $('#result_undo_import_stocker_manual').removeClass('d-none');
                    tableUndoImportStockerManual.rows.add(data.stockers).draw();
                    tableUndoImportStockerManual.columns.adjust();

                    $('#button_undo_import_stocker_manual').prop('disabled', false);
                },
                error: function (jqXHR) {
                    console.error(jqXHR);
                }
            });
        }

        // Export tabel (mengikuti filter kolom)
        async function exportUndoImportStockerManual() {
            let rows = tableUndoImportStockerManual.rows({ search: 'applied', order: 'applied' }).data().toArray();

            if (rows.length < 1) {
                Swal.fire({ icon: 'warning', title: 'Tidak ada data', html: 'Tidak ada data untuk di-export.' });
                return;
            }

            let columns = [
                { header: 'ID Stocker', key: 'id_qr_stocker', width: 16 },
                { header: 'WS', key: 'act_costing_ws', width: 18 },
                { header: 'Color', key: 'color', width: 22 },
                { header: 'Size', key: 'size', width: 8 },
                { header: 'Panel', key: 'panel', width: 14 },
                { header: 'Qty', key: 'qty', width: 10, qty: true },
                { header: 'Tanggal Proses', key: 'tanggal_dc', width: 14 },
                { header: 'DC Qty', key: 'dc_qty', width: 10, qty: true },
                { header: 'IN Secondary Qty', key: 'in_secondary_qty', width: 16, qty: true },
                { header: 'OUT Secondary Qty', key: 'out_secondary_qty', width: 17, qty: true },
                { header: 'Secondary IN Qty', key: 'secondary_in_qty', width: 16, qty: true },
                { header: 'Tanggal WIP OUT', key: 'tanggal_wip_out', width: 15 },
                { header: 'WIP OUT Qty', key: 'wip_out_qty', width: 12, qty: true },
                { header: 'Loading Qty', key: 'loading_qty', width: 12, qty: true },
                { header: 'Tanggal Loading', key: 'tanggal_loading', width: 15 },
                { header: 'Notes', key: 'notes', width: 30 },
                { header: 'Batch', key: 'batch', width: 38 },
                { header: 'Created By', key: 'created_by_username', width: 15 },
            ];

            let workbook = new ExcelJS.Workbook();
            let sheet = workbook.addWorksheet('Stocker Inject');
            sheet.columns = columns.map((col) => ({ header: col.header, key: col.key, width: col.width }));

            rows.forEach((item) => {
                let row = {};
                columns.forEach((col) => {
                    let value = item[col.key];
                    row[col.key] = col.qty ? (value === null || value === undefined || value === '' ? null : Number(value)) : (value ?? '');
                });
                sheet.addRow(row);
            });

            // Total
            let totalRow = { id_qr_stocker: 'Total' };
            columns.filter((col) => col.qty).forEach((col) => {
                totalRow[col.key] = rows.reduce((sum, item) => sum + (parseFloat(item[col.key]) || 0), 0);
            });
            sheet.addRow(totalRow).font = { bold: true };

            let header = sheet.getRow(1);
            header.font = { bold: true };
            header.alignment = { vertical: 'middle', horizontal: 'center', wrapText: true };
            header.eachCell((cell) => {
                cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFD9E1F2' } };
            });

            sheet.eachRow((row) => {
                row.eachCell({ includeEmpty: true }, (cell) => {
                    cell.border = {
                        top: { style: 'thin' },
                        left: { style: 'thin' },
                        bottom: { style: 'thin' },
                        right: { style: 'thin' },
                    };
                });
            });

            sheet.views = [{ state: 'frozen', ySplit: 1 }];

            let buffer = await workbook.xlsx.writeBuffer();
            let blob = new Blob([buffer], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
            let link = document.createElement('a');
            let value = undoImportStockerManualParam ? String(undoImportStockerManualParam.value).replace(/[^a-zA-Z0-9-_]+/g, '_').substring(0, 40) : '';

            link.href = window.URL.createObjectURL(blob);
            link.download = 'Undo Import Stocker Manual ' + value + ' ' + new Date().toISOString().slice(0, 10) + '.xlsx';
            link.click();
            setTimeout(() => window.URL.revokeObjectURL(link.href), 1000);
        }

        function deleteSelectedUndoImportStockerManual() {
            deleteStockerUndoImportStockerManual(Array.from(selectedUndoImportStockerManual));
        }

        // Hapus stocker tertentu (per baris / terpilih)
        function deleteStockerUndoImportStockerManual(idQrStockers) {
            let checkedParam = undoImportStockerManualParam;

            if (!checkedParam || !idQrStockers || idQrStockers.length < 1) {
                return;
            }

            let label = idQrStockers.length == 1 ? 'stocker <b>' + escapeUndoImportStockerManual(idQrStockers[0]) + '</b>' : '<b>' + idQrStockers.length + '</b> stocker terpilih';

            Swal.fire({
                title: 'Hapus Stocker Inject',
                html: '<span class="text-danger"><b>Critical</b></span> <br> Yakin akan menghapus ' + label + ' beserta DC, Secondary, WIP Out dan Loading-nya?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'HAPUS',
                cancelButtonText: 'BATAL',
                confirmButtonColor: "#dc3545"
            }).then((result) => {
                if (!result.isConfirmed) {
                    return;
                }

                document.getElementById("loading").classList.remove("d-none");

                $.ajax({
                    type: "delete",
                    url: "{{ route('undo-import-stocker-manual') }}",
                    data: {
                        type: 'selected',
                        value: idQrStockers
                    },
                    dataType: "json",
                    success: function (response) {
                        document.getElementById("loading").classList.add("d-none");

                        Swal.fire({
                            icon: (response.status == 200 ? 'success' : 'error'),
                            title: (response.status == 200 ? 'Berhasil' : 'Gagal'),
                            html: response.message,
                        });

                        if (response.status == 200) {
                            // Refresh tabel sesuai pencarian sebelumnya
                            checkUndoImportStockerManual(checkedParam);
                        }
                    },
                    error: function (jqXHR) {
                        document.getElementById("loading").classList.add("d-none");

                        console.error(jqXHR);
                    }
                });
            });
        }

        function undoImportStockerManual() {
            let param = undoImportStockerManualParam;

            if (!param) {
                return;
            }

            Swal.fire({
                title: 'Undo Import Stocker Manual',
                html: '<span class="text-danger"><b>Critical</b></span> <br> Yakin akan menghapus semua stocker beserta DC, Secondary, WIP Out dan Loading dari ' + (param.type == 'notes' ? 'notes' : 'batch/stocker') + ' <b>' + param.value + '</b>?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'UNDO',
                cancelButtonText: 'BATAL',
                confirmButtonColor: "#dc3545"
            }).then((result) => {
                if (!result.isConfirmed) {
                    return;
                }

                document.getElementById("loading").classList.remove("d-none");

                $.ajax({
                    type: "delete",
                    url: "{{ route('undo-import-stocker-manual') }}",
                    data: param,
                    dataType: "json",
                    success: function (response) {
                        document.getElementById("loading").classList.add("d-none");

                        Swal.fire({
                            icon: (response.status == 200 ? 'success' : 'error'),
                            title: (response.status == 200 ? 'Berhasil' : 'Gagal'),
                            html: response.message,
                        });

                        if (response.status == 200) {
                            resetUndoImportStockerManual();
                            $('#stocker_undo_import_stocker_manual').val('');
                        }
                    },
                    error: function (jqXHR) {
                        document.getElementById("loading").classList.add("d-none");

                        console.error(jqXHR);
                    }
                });
            });
        }

        // Get Stocker Info
        function getStocker(suffix ='') {
            let stockerValue = $("#id_qr_stocker"+suffix).val();

            $("#id_ws"+suffix).val("");
            $("#no_ws"+suffix).val("");
            $("#style"+suffix).val("");
            $("#color"+suffix).val("");
            $("#so_det_id"+suffix).val("");
            $("#size"+suffix).val("");
            $("#no_form"+suffix).val("");
            $("#qty"+suffix).val("");

            $.ajax({
                type: "get",
                url: "{{ route("get-stocker") }}",
                data: {
                    stocker: stockerValue
                },
                dataType: "json",
                success: async function (response) {
                    console.log(response);

                    if (response) {
                        $("#id_ws"+suffix).val(response.act_costing_id);
                        $("#no_ws"+suffix).val(response.act_costing_ws);
                        $("#style"+suffix).val(response.style);
                        $("#color"+suffix).val(response.color);
                        $("#so_det_id"+suffix).val(response.so_det_id);
                        $("#size"+suffix).val(response.size);
                        $("#no_form"+suffix).val(response.no_form);
                        $("#qty"+suffix).val(response.qty);
                    }
                },
                error: function (jqXHR) {
                    console.error(jqXHR);
                }
            });
        }

        $("#id_ws_stocker_order").on("change", async () => {
            await updateWs("ws", "_stocker_order");
            await updateColorList("_stocker_order")
        })

        $("#style_stocker_order").on("change", async () => {
            await updateWs("style", "_stocker_order");
            await updateColorList("_stocker_order")
        })

        // Update WS Select Option
        function updateWs(currentVal, suffix = '') {
            console.log(currentVal, $("#style"+suffix).val(), $("#id_ws"+suffix).val());
            if (currentVal && ($("#style"+suffix).val() != $("#id_ws"+suffix).val())) {
                if (currentVal == "ws") {
                    $("#style"+suffix).val($("#id_ws"+suffix).val()).trigger("change");
                }

                if (currentVal == "style") {
                    $("#id_ws"+suffix).val($("#style"+suffix).val()).trigger("change");
                }
            }
        }

        // Update Color Select Option
        function updateColorList(suffix = "") {
            document.getElementById('color'+suffix).value = null;

            return $.ajax({
                url: '{{ route("get-colors") }}',
                type: 'get',
                data: {
                    act_costing_id: $('#id_ws'+suffix).val(),
                },
                success: function (res) {
                    if (res) {
                        let select = document.getElementById('color'+suffix);
                        select.innerHTML = "";

                        let latestVal = null;
                        for(let i = 0; i < res.length; i++) {
                            let option = document.createElement("option");
                            option.setAttribute("value", res[i].color);
                            option.innerHTML = res[i].color;
                            select.appendChild(option);
                        }

                        $("#color"+suffix).val(res[0].color).trigger("change");

                        // Open this step
                        $("#color"+suffix).prop("disabled", false);
                    }
                },
            });
        }

        $("#color_stocker_order").on("change", () => {
            updateSizeList("_stocker_order")
        })

        // Update Color Select Option
        function updateSizeList(suffix = '') {
            document.getElementById('size'+suffix).value = null;

            return $.ajax({
                url: '{{ route("get-sizes") }}',
                type: 'get',
                data: {
                    act_costing_id: $('#id_ws'+suffix).val(),
                    color: $('#color'+suffix).val(),
                },
                success: function (res) {
                    if (res) {
                        console.log(res, res[0]);
                        let select = document.getElementById('size'+suffix);
                        select.innerHTML = "";

                        // Init Option
                        let option = document.createElement("option");
                        option.setAttribute("value", "");
                        option.innerHTML = "DEPEND";
                        option.setAttribute("size", "");
                        select.appendChild(option);

                        let latestVal = null;
                        for(let i = 0; i < res.length; i++) {
                            let option = document.createElement("option");
                            option.setAttribute("value", res[i].so_det_id);
                            option.innerHTML = res[i].size+(res[i].dest && res[i].dest != '-' ? ' - '+res[i].dest : '');
                            option.setAttribute("size", res[i].size);
                            select.appendChild(option);
                        }

                        // $("#size"+suffix).val(res[0].so_det_id).trigger("change");

                        // Open this step
                        $("#size"+suffix).prop("disabled", false);
                    }
                },
            });
        }

        // INIT DATATABLE IMPORT STOCKER MANUAL
        let tableImportStockerManual = $('#datatable-import-stocker-manual').DataTable({
            paging: true,
            searching: true,
            ordering: false,
            info: true,
            autoWidth: false,
            responsive: true
        });

        // PREVIEW IMPORT STOCKER MANUAL
        function previewImportStockerManual()
        {
            let form = document.getElementById('formImportExcel');
            let formData = new FormData(form);

            $.ajax({
                url: "{{ route('preview-import-stocker-manual') }}",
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

                    tableImportStockerManual.clear().draw();

                    response.data.forEach((item) => {
                        tableImportStockerManual.row.add([
                            item.tanggal,
                            item.ws,
                            item.color,
                            item.size,
                            item.panel,
                            item.panel_status,
                            item.part_detail,
                            item.main_complement,
                            item.complement_part,
                            item.tujuan,
                            item.proses,
                            item.part_status,
                            item.shade,
                            item.qty_stocker,
                            item.notes,
                            item.status,
                            item.tanggal_proses_dc,
                            item.dc_qty,
                            item.in_secondary_qty,
                            item.out_secondary_qty,
                            item.secondary_in_qty,
                            item.wip_out,
                            item.tanggal_wip_out,
                            item.loading_line_qty,
                            item.tanggal_loading,
                            item.loading_line,
                            item.no_bon_loading
                        ]).draw(false);
                    });

                    $('#items').val(JSON.stringify(response.data));

                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: 'Preview berhasil ditampilkan',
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

        // SAVE IMPORT STOCKER MANUAL
        function saveImportStockerManual()
        {
            if (tableImportStockerManual.rows().count() == 0) {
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
                url: "{{ route('import-stocker-manual') }}",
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
                        return Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: response.message
                        });
                    }

                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: response.message,
                        showConfirmButton: false
                    });

                    tableImportStockerManual.clear().draw();

                    $('#formImportExcel')[0].reset();
                    $('#items').val('');

                    $('#importExcel').modal('hide');
                },
                error: function(xhr){
                    let message = xhr.message || 'Terjadi kesalahan saat menyimpan data';
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        html: 'Gagal simpan data <br>' + message
                    });
                }
            });
        }

        // Reset Modify Size Qty
        let tableResetModifySizeQty = $('#tableResetModifySizeQty').DataTable({
            processing: true,
            serverSide: false,
            searching: true,
            ordering: true,
            order: [],
            paging: true,
            pageLength: 10,
            lengthMenu: [
                [10, 25, 50, 100],
                [10, 25, 50, 100]
            ],
            ajax: function(data, callback, settings) {
                let noFormId = $('#no_form_modify_size_qty').val();

                if (!noFormId) {
                    callback({data: []});
                    return;
                }

                $.ajax({
                    url: "{{ route('get-data-form-reset-modify-size-qty') }}",
                    type: "POST",
                    data: {
                        _token: "{{ csrf_token() }}",
                        noFormId: noFormId
                    },
                    success: function(response) {
                        callback({data: response});
                    },
                    error: function(xhr) {
                        console.error(xhr);
                        callback({data: []});
                    }
                });
            },
            columns: [
                {
                    data: 'size',
                    className: 'text-center',
                    defaultContent: '-'
                },
                {
                    data: 'ratio',
                    className: 'text-center',
                    defaultContent: '-'
                },
                {
                    data: 'qty_cut',
                    className: 'text-center',
                    defaultContent: '-'
                },
                {
                    data: 'note',
                    defaultContent: '-'
                },
                {
                    data: 'group_stocker',
                    className: 'text-center',
                    defaultContent: '-'
                }
            ]
        });

        $('#no_form_modify_size_qty').on('change', function() {
            let noFormId = $(this).val();

            if (!noFormId) {
                tableResetModifySizeQty.clear().draw();
                return;
            }

            tableResetModifySizeQty.ajax.reload();
        });

        function resetModifySizeQty() {
            let noFormId = $('#no_form_modify_size_qty').val();

            if (!noFormId) {
                iziToast.warning({
                    title: 'Warning',
                    message: 'Silakan pilih No Form terlebih dahulu.'
                });
                return;
            }

            Swal.fire({
                title: 'Reset Modify Size Qty?',
                text: 'Data Modify Size Qty akan di-reset.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, Reset',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (!result.isConfirmed) {
                    return;
                }

                $.ajax({
                    url: "{{ route('reset-modify-size-qty') }}",
                    type: "POST",
                    data: {
                        _token: "{{ csrf_token() }}",
                        noFormId: noFormId
                    },
                    beforeSend: function() {
                        Swal.fire({
                            title: 'Processing...',
                            text: 'Sedang melakukan reset.',
                            allowOutsideClick: false,
                            didOpen: () => {
                                Swal.showLoading();
                            }
                        });
                    },
                    success: function(response) {
                        let table = $('#tableResetModifySizeQty').DataTable();
                        table.clear().draw();

                        $('#no_form_modify_size_qty').val('').trigger('change');
                        getFormListModifySizeQty();
                        // $('#resetModifySizeQty').modal('hide');

                        Swal.fire({
                            icon: response.status == 200 ? 'success' : 'error',
                            title: response.status == 200 ? 'Berhasil' : 'Gagal',
                            text: response.message,
                            showConfirmButton: false
                        });
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: xhr.responseJSON?.message ?? 'Terjadi kesalahan saat melakukan reset.'
                        });
                    }
                });
            });
        }

        // Reset Separate Stocker
        let tableResetSeparateStocker = $('#tableResetSeparateStocker').DataTable({
            processing: true,
            serverSide: false,
            searching: true,
            ordering: true,
            order: [],
            paging: true,
            pageLength: 10,
            lengthMenu: [
                [10, 25, 50, 100],
                [10, 25, 50, 100]
            ],
            ajax: function(data, callback, settings) {
                let noFormId = $('#no_form_separate_stocker').val();

                if (!noFormId) {
                    callback({data: []});
                    return;
                }

                $.ajax({
                    url: "{{ route('get-data-form-reset-separate-stocker') }}",
                    type: "POST",
                    data: {
                        _token: "{{ csrf_token() }}",
                        noFormId: noFormId
                    },
                    success: function(response) {
                        callback({data: response});
                    },
                    error: function(xhr) {
                        console.error(xhr);
                        callback({data: []});
                    }
                });
            },
            columns: [
                {
                    data: 'size',
                    className: 'text-center',
                    defaultContent: '-'
                },
                {
                    data: 'ratio',
                    className: 'text-center',
                    defaultContent: '-'
                },
                {
                    data: 'qty_cut',
                    className: 'text-center',
                    defaultContent: '-'
                },
                {
                    data: 'group_roll',
                    defaultContent: '-'
                },
                {
                    data: 'group_stocker',
                    className: 'text-center',
                    defaultContent: '-'
                },
                {
                    data: 'separate_qty',
                    className: 'text-center',
                    defaultContent: '-'
                }
            ]
        });

        $('#no_form_separate_stocker').on('change', function() {
            let noFormId = $(this).val();

            if (!noFormId) {
                tableResetSeparateStocker.clear().draw();
                return;
            }

            tableResetSeparateStocker.ajax.reload();
        });

        function resetSeparateStocker() {
            let noFormId = $('#no_form_separate_stocker').val();

            if (!noFormId) {
                iziToast.warning({
                    title: 'Warning',
                    message: 'Silakan pilih No Form terlebih dahulu.'
                });
                return;
            }

            Swal.fire({
                title: 'Reset Separate Stocker?',
                text: 'Data Separate Stocker akan di-reset.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, Reset',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (!result.isConfirmed) {
                    return;
                }

                $.ajax({
                    url: "{{ route('reset-separate-stocker') }}",
                    type: "POST",
                    data: {
                        _token: "{{ csrf_token() }}",
                        noFormId: noFormId
                    },
                    beforeSend: function() {
                        Swal.fire({
                            title: 'Processing...',
                            text: 'Sedang melakukan reset.',
                            allowOutsideClick: false,
                            didOpen: () => {
                                Swal.showLoading();
                            }
                        });
                    },
                    success: function(response) {
                        let table = $('#tableResetSeparateStocker').DataTable();
                        table.clear().draw();

                        $('#no_form_separate_stocker').val('').trigger('change');
                        getFormListSeparateStocker();

                        Swal.fire({
                            icon: response.status == 200 ? 'success' : 'error',
                            title: response.status == 200 ? 'Berhasil' : 'Gagal',
                            text: response.message,
                            showConfirmButton: false
                        });
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: xhr.responseJSON?.message ?? 'Terjadi kesalahan saat melakukan reset.'
                        });
                    }
                });
            });
        }

        $('#modifyPartSplitModal').on('show.bs.modal', function () {
            getPartList();
        });

        function getPartList() {
            showLoading();

            $.ajax({
                type: "get",
                url: "{{ route('get-part-list') }}",
                dataType: "json",
                success: function (response) {
                    hideLoading();

                    if (response) {
                        let mappedResponse = response.map(item => ({
                            ...item, // keep original fields if needed, or omit this line
                            id: item.kode, // Select2 expects 'id', not 'val'
                            val: item.kode,  // keep 'val' if your custom helper uses it
                            text: `${item.kode} | ${item.act_costing_ws} | ${item.panel}`
                        }));

                        appendSelectOption("kode_part_split", mappedResponse);
                    }
                },
                error: function (jqXHR) {
                    hideLoading();

                    iziToast.error({
                        title: 'Terjadi kesalahan',
                        message: 'Gagal mengambil data part.'
                    });

                    console.error(jqXHR);
                }
            });
        }

        function getPartInformation() {
            showLoading();

            $.ajax({
                type: "get",
                url: "{{ route('get-part-information') }}",
                data: {
                    kode: $("#kode_part_split").val(),
                },
                dataType: "json",
                success: function (response) {
                    hideLoading();

                    if (response) {
                        console.log(response);

                        document.getElementById("part_id_part_split").value = response.id;
                        document.getElementById("kode_part_part_split").value = response.kode;
                        document.getElementById("no_ws_part_split").value = response.act_costing_ws;
                        document.getElementById("panel_part_split").value = response.panel;

                        getPartFormList();
                    }
                },
                error: function (jqXHR) {
                    hideLoading();

                    iziToast.error({
                        title: 'Terjadi kesalahan',
                        message: 'Gagal mengambil data part.'
                    });

                    console.error(jqXHR);
                }
            });
        }

        function getPartFormList() {
            showLoading();

            $.ajax({
                type: "get",
                url: "{{ route('get-part-form-list') }}",
                data: {
                    filter_kode: $("#kode_part_part_split").val(),
                    status: 'allocated',
                },
                dataType: "json",
                success: function (response) {
                    hideLoading();

                    if (response) {
                        let mappedResponse = response.map(item => ({
                            ...item, // keep original fields if needed, or omit this line
                            id: item.id, // Select2 expects 'id', not 'val'
                            val: item.id,  // keep 'val' if your custom helper uses it
                            text: item.no_form + ' | No. ' + item.no_cut
                        }));

                        appendSelectOption("no_form_part_split", mappedResponse);
                    }
                },
                error: function (jqXHR) {
                    hideLoading();

                    iziToast.error({
                        title: 'Terjadi kesalahan',
                        message: 'Gagal mengambil data part.'
                    });

                    console.error(jqXHR);
                }
            });
        }

        function modifyPartSplit() {
            $.ajax({
                type: "post",
                url: "{{ route('store-modify-part-split') }}",
                data: {
                    part_id : $("#part_id_part_split").val(),
                    form_id : $("#no_form_part_split").val(),
                    suffix : $("#suffix_part_split").val(),
                    bypass_stocker : $('#bypass_stocker_part_split').is(':checked')
                },
                dataType: "json",
                success: function (response) {
                    if (response.status == 200) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            html: response.message,
                            showCancelButton: false,
                            showConfirmButton: true,
                            confirmButtonText: 'Oke',
                            confirmButtonColor: "#082149",
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            html: response.message,
                            showCancelButton: false,
                            showConfirmButton: true,
                            confirmButtonText: 'Oke',
                            confirmButtonColor: "#082149",
                        });
                    }
                },
                error: function (jqXHR) {
                    console.error(jqXHR);

                    iziToast.warning({
                        title: 'Error',
                        message: 'Terjadi kesalahan ketika memproses data part split.'
                    });
                },
            });
        }
    </script>
@endsection
