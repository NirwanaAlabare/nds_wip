@extends('layouts.index', ['containerFluid' => true])

@section('custom-link')
    <!-- DataTables -->
    <link rel="stylesheet" href="{{ asset('plugins/datatables-bs4/css/dataTables.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('plugins/datatables-responsive/css/responsive.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('plugins/datatables-buttons/css/buttons.bootstrap4.min.css') }}">
    <!-- <script type="module" src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.esm.js"></script>
    <script nomodule src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.js"></script> -->

    <!-- Select2 -->
    <link rel="stylesheet" href="{{ asset('plugins/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css') }}">
    <style type="text/css">
        .marginnya {
            margin-left: 350px;
            margin-right: 350px;
            margin-top: 10px;
        }
    </style>
@endsection

@section('content')
    <div class="marginnya">
        <div class="card card-sb card-outline">
            <div class="card-header">
                <h5 class="card-title fw-bold mb-0">Data Penerimaan Retur Bahan Baku</h5>
            </div>
            <div class="card-body">
                <div class="d-flex align-items-end gap-3 mb-3">
                    <div class="col-md-12">
                        <div class="form-group row">
                            <div class="col-md-2">
                                <div class="mb-1">
                                    <div class="form-group">
                                        <label class="form-label">From</label>
                                        <input type="date" class="form-control form-control" id="tgl_awal" name="tgl_awal" value="{{ date('Y-m-d') }}">
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-2">
                                <div class="mb-1">
                                    <div class="form-group">
                                        <label class="form-label">To</label>
                                        <input type="date" class="form-control form-control" id="tgl_akhir" name="tgl_akhir" value="{{ date('Y-m-d') }}">
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="mb-1">
                                    <div class="form-group">
                                        <label>Supplier</label>
                                        <select class="form-control select2supp" id="supplier" name="supplier" style="width: 100%;">
                                            <option selected="selected" value="ALL">ALL</option>
                                            @foreach ($msupplier as $msupp)
                                                <option value="{{ $msupp->Supplier }}">
                                                    {{ $msupp->Supplier }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-2">
                                <div class="mb-1">
                                    <div class="form-group">
                                        <label>Tipe BC</label>
                                        <select class="form-control select2type" id="bc_type" name="bc_type" style="width: 100%;">
                                            <option selected="selected" value="ALL">ALL</option>
                                            @foreach ($mtypebc as $type)
                                                <option value="{{ $type->nama_pilihan }}">
                                                    {{ $type->nama_pilihan }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-2">
                            </div>

                            <div class="col-md-2">
                                <div class="mb-1">
                                    <div class="form-group">
                                        <label>Status</label>
                                        <select class="form-control select2supp" id="status" name="status" style="width: 100%;">
                                            <option selected="selected" value="ALL">ALL</option>
                                            @foreach ($status as $sts)
                                                <option value="{{ $sts->nama_pilihan }}">
                                                    {{ $sts->nama_pilihan }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6" style="padding-top: 0.5rem;">
                                <div class="mt-4 ">
                                    <button class="btn btn-info" onclick="dataTableReload()"><i class="fas fa-search"></i> Search</button>

                                    <!-- <a href="{{ route('create-retur-inmaterial') }}" class="btn btn-info">
                                        <i class="fas fa-plus"></i>
                                        Add Data
                                    </a> -->

                                    <!-- <a href="{{ route('create-retur-inmaterial-cutting') }}" class="btn btn-success">
                                        <i class="fas fa-plus"></i>
                                        Add From Cutting
                                    </a> -->

                                    <a href="{{ route('create-retur-inmaterial') }}" class="btn btn-success">
                                        <i class="fas fa-plus"></i> Add New
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- <div class="d-flex justify-content-between">
                    <div class="ml-auto">
                        <span class="input-group-text"><i class="fa-solid fa-magnifying-glass"></i></span>
                    </div>
                    <input type="text" id="cari_grdok" name="cari_grdok" autocomplete="off" placeholder="Search Data..." onkeyup="carigrdok()">
                </div> -->

                <div>
                    <table id="datatable" class="table table-bordered table-striped w-100" style="table-layout: fixed;">
                        <thead>
                            <tr>
                                <th class="text-center">No RI</th>
                                <th class="text-center">Tgl RI</th>
                                <th class="text-center">WS</th>
                                <th class="text-center">Tipe Material</th>
                                <th class="text-center">Jenis Retur</th>
                                <th class="text-center">Tipe BC</th>
                                <th class="text-center">Supplier</th>
                                <th class="text-center">User</th>
                                <th class="text-center">Lokasi</th>
                                <th class="text-center">Status</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="modal fade" id="modal-edit-lokasi">
            <form action="{{ route('simpan-edit') }}" method="post" onsubmit="submitForm(this, event)">
                @method('GET')
                <div class="modal-dialog modal-lg modal-dialog-scrollable">
                    <div class="modal-content">
                        <div class="modal-header bg-sb text-light">
                            <h4 class="modal-title">Add Location</h4>
                            <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body">
                            <div class="form-group row">
                                <div class="col-md-6">
                                    <div class="form-group row">
                                        <div class="col-md-12">
                                            <div class="mb-1">
                                                <div class="form-group">
                                                    <label>ID</label>
                                                    <input type="text" class="form-control " id="txt_id" name="txt_id" value="" readonly>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-12">
                                            <div class="mb-1">
                                                <div class="form-group">
                                                    <label>Location Area</label>
                                                    <input class="form-control" list="txtarea" id="txt_area" name="txt_area" value="">
                                                    <datalist id="txtarea">
                                                        @foreach ($arealok as $alok)
                                                            <option value="{{ $alok->area }}">
                                                                {{ $alok->area }}
                                                            </option>
                                                        @endforeach
                                                    </datalist>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-12">
                                            <div class="mb-1">
                                                <div class="form-group">
                                                    <label>Storage Initial</label>
                                                    <input type="text" class="form-control " id="txt_inisial" name="txt_inisial" value="">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-12">
                                            <div class="mb-1">
                                                <div class="form-group">
                                                    <label>Row</label>
                                                    <input type="number" class="form-control " id="txt_baris" name="txt_baris" value="" min="0">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-12">
                                            <div class="mb-1">
                                                <div class="form-group">
                                                    <label>Level</label>
                                                    <input type="number" class="form-control " id="txt_level" name="txt_level" value="" min="0">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group row">
                                        <div class="col-md-12">
                                            <div class="mb-1">
                                                <div class="form-group">
                                                    <label>Number</label>
                                                    <input type="text" class="form-control " id="txt_num" name="txt_num" value="" maxlength="2">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-12">
                                            <div class="mb-1">
                                                <div class="form-group">
                                                    <label>Unit</label>
                                                    @foreach ($unit as $un)
                                                        <br>
                                                        <input type="checkbox" class="ml-2" id="{{ $un->nama_unit }}_edit" name="{{ $un->nama_unit }}_edit" /><label style="font-size: 0.9rem" for="{{ $un->nama_unit }}_edit">  <i>{{ $un->nama_unit }}</i></label>
                                                    @endforeach
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-12">
                                            <div class="mb-1">
                                                <div class="form-group">
                                                    <label>Capacity</label>
                                                    <input type="number" class="form-control " id="txt_capacity" name="txt_capacity" value="" min="0">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer justify-content-between">
                            <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="fa fa-window-close" aria-hidden="true"></i> Close</button>
                            <button type="submit" class="btn btn-primary toastsDefaultDanger"><i class="fa fa-thumbs-up" aria-hidden="true"></i> Save</button>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <div class="modal fade" id="modal-tambah-lokasi">
            <form action="{{ route('store-lokasi') }}" method="post" onsubmit="submitForm(this, event)">
                @method('POST')
                <div class="modal-dialog modal-lg modal-dialog-scrollable">
                    <div class="modal-content">
                        <div class="modal-header bg-sb text-light">
                            <h4 class="modal-title">Add Location</h4>
                            <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body">
                            <div class="form-group row">
                                <div class="col-md-6">
                                    <div class="form-group row">
                                        <div class="col-md-12">
                                            <div class="mb-1">
                                                <div class="form-group">
                                                    <label>Location Area</label>
                                                    <select class="form-control select2bs4" id="txt_area_new" name="txt_area_new" style="width: 100%;">
                                                        <option selected="selected" value="">Select Area</option>
                                                        @foreach ($arealok as $alok)
                                                            <option value="{{ $alok->area }}">
                                                                {{ $alok->area }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-12">
                                            <div class="mb-1">
                                                <div class="form-group">
                                                    <label>Storage Initial</label>
                                                    <input type="text" class="form-control " id="txt_inisial_new" name="txt_inisial_new" value="">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-12">
                                            <div class="mb-1">
                                                <div class="form-group">
                                                    <label>Row</label>
                                                    <input type="number" class="form-control " id="txt_baris_new" name="txt_baris_new" value="" min="0">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-12">
                                            <div class="mb-1">
                                                <div class="form-group">
                                                    <label>Level</label>
                                                    <input type="number" class="form-control " id="txt_level_new" name="txt_level_new" value="" min="0">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group row">
                                        <div class="col-md-12">
                                            <div class="mb-1">
                                                <div class="form-group">
                                                    <label>Number</label>
                                                    <input type="text" class="form-control " id="txt_num_new" name="txt_num_new" value="" maxlength="2">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-12">
                                            <div class="mb-1">
                                                <div class="form-group">
                                                    <label>Unit</label>
                                                    @foreach ($unit as $un)
                                                        <br>
                                                        <input type="checkbox" class="ml-2" id="{{ $un->nama_unit }}" name="{{ $un->nama_unit }}" /><label style="font-size: 0.9rem" for="{{ $un->nama_unit }}">  <i>{{ $un->nama_unit }}</i></label>
                                                    @endforeach
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-12">
                                            <div class="mb-1">
                                                <div class="form-group">
                                                    <label>Capacity</label>
                                                    <input type="number" class="form-control " id="txt_capacity_new" name="txt_capacity_new" value="" min="0">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer justify-content-between">
                            <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="fa fa-window-close" aria-hidden="true"></i> Close</button>
                            <button type="submit" class="btn btn-primary toastsDefaultDanger"><i class="fa fa-thumbs-up" aria-hidden="true"></i> Save</button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection

@section('custom-script')
    <!-- DataTables & Plugins -->
    <script src="{{ asset('plugins/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables-responsive/js/dataTables.responsive.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables-responsive/js/responsive.bootstrap4.min.js') }}"></script>
    <!-- <script src="{{ asset('plugins/ionicons/js/ionicons.esm.js') }}"></script>
    <script src="{{ asset('plugins/ionicons/js/ionicons.js') }}"></script> -->

    <!-- Select2 -->
    <script src="{{ asset('plugins/select2/js/select2.full.min.js') }}"></script>
    <script>
        $('.select2master').select2({
            theme: 'bootstrap4'
        })
        $('.select2bs4').select2({
            theme: 'bootstrap4'
        })
        $('.select2roll').select2({
            theme: 'bootstrap4'
        })
        $('.select2supp').select2({
            theme: 'bootstrap4'
        })
        $('.select2type').select2({
            theme: 'bootstrap4'
        })
    </script>

    <script type="text/javascript">
        $('.select2pchtype').select2({
            theme: 'bootstrap4'
        })
    </script>

    <script>
        function editRetUrl(row) {
            // RI dari Penerimaan Retur Cutting diedit di halamannya sendiri
            if (row.source_form === 'Retur Cutting') return '{{ route('terima-retur-cutting') }}?edit=' + row.id;
            return (row.source_form === 'Barcode' ? '{{ route('edit-retur-inmaterial-barcode') }}' : '{{ route('edit-retur-inmaterial') }}') + '/' + row.id;
        }

        let datatable = $("#datatable").DataTable({
            ordering: false,
            processing: true,
            serverSide: true,
            paging: false,
            searching: true,
            autoWidth: false,
            ajax: {
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                url: '{{ route('retur-inmaterial') }}',
                dataType: 'json',
                dataSrc: 'data',
                data: function(d) {
                    d.tgl_awal = $('#tgl_awal').val();
                    d.tgl_akhir = $('#tgl_akhir').val();
                    d.supplier = $('#supplier').val();
                    d.bc_type = $('#bc_type').val();
                    d.status = $('#status').val();
                },
            },
            columns: [
                { data: 'no_dok' },
                { data: 'tgl_dok' },
                { data: 'no_ws' },
                { data: 'type_material' },
                { data: 'jns_retur' },
                { data: 'type_bc' },
                { data: 'supplier' },
                { data: 'user_create' },
                { data: 'id' },
                { data: 'status' },
                { data: 'id' }
            ],
            columnDefs: [
                {
                    targets: [3, 4],
                    visible: false
                },
                {
                    targets: [10],
                    width: '12%'
                },
                {
                    targets: [6],
                    width: '20%'
                },
                {
                    targets: [4],
                    render: (data, type, row, meta) => data ? data.toUpperCase() : "-"
                },
                {
                    targets: [6],
                    render: (data, type, row, meta) => data ? data : "-"
                },
                {
                    targets: [7],
                    render: (data, type, row, meta) => data ? data : "-"
                },
                {
                    targets: [8],
                    render: (data, type, row, meta) => {
                        console.log(row);
                        if (row.status == 'Cancel') {
                            return `<div class='d-flex gap-1 justify-content-center'>
                                -
                            </div>`;
                        } else if (parseFloat(row.qty_balance) == 0) {
                            return `<div class='d-flex gap-1 justify-content-center'>
                                <a href="{{ route('lokasi-retur-inmaterial') }}/`+data+`"><i class="fa-solid fa-location-dot fa-lg" style='color:green;'></i></a>
                            </div>`;
                        } else if (parseFloat(row.qty_balance) == parseFloat(row.qty)) {
                            return `<div class='d-flex gap-1 justify-content-center'>
                                <a href="{{ route('lokasi-retur-inmaterial') }}/`+data+`"><i class="fa-solid fa-location-dot fa-lg" aria-hidden="true" style='color:red;'></i></a>
                            </div>`;
                        } else {
                            return `<div class='d-flex gap-1 justify-content-center'>
                                <a href="{{ route('lokasi-retur-inmaterial') }}/`+data+`"><i class="fa-solid fa-location-dot fa-lg" aria-hidden="true" style='color:#FFD700;'></i></a>
                            </div>`;
                        }
                    }
                },
                {
                    targets: [10],
                    render: (data, type, row, meta) => {
                        console.log(row);
                        if (row.status == 'Pending' && row.qty_balance == 0) {
                            return `<div class='d-flex gap-1 justify-content-center'>
                                <a href="`+editRetUrl(row)+`"><button type='button' class='btn btn-sm btn-primary'><i class="fa-solid fa-pen-to-square"></i></button></a>
                                <button type='button' class='btn btn-sm btn-warning' onclick='printpdf("` + row.id + `")'><i class="fa-solid fa-print "></i></button>
                                <a href="http://10.10.5.62:8080/erp/pages/forms/pdfBarcode_whs.php?id=`+row.id+`&mode='barcode'" target="_blank"><button type='button' class='btn btn-sm btn-success'><i class="fa-solid fa-barcode"></i></button></a>
                                <button type='button' class='btn btn-sm btn-danger' href='javascript:void(0)' onclick='approve_inmaterial("` + row.no_dok + `")'><i class="fa-solid fa-trash"></i></button>
                            </div>`;
                        } else if (row.status == 'Pending' && row.qty_balance != 0) {
                            return `<div class='d-flex gap-1 justify-content-center'>
                                <a href="`+editRetUrl(row)+`"><button type='button' class='btn btn-sm btn-primary'><i class="fa-solid fa-pen-to-square"></i></button></a>
                                <button type='button' class='btn btn-sm btn-warning' onclick='printpdf("` + row.id + `")'><i class="fa-solid fa-print "></i></button>
                                <a href="http://10.10.5.62:8080/erp/pages/forms/pdfBarcode_whs.php?id=`+row.id+`&mode='barcode'" target="_blank"><button type='button' class='btn btn-sm btn-success'><i class="fa-solid fa-barcode"></i></button></a>
                                <button type='button' class='btn btn-sm btn-danger' href='javascript:void(0)' onclick='approve_inmaterial("` + row.no_dok + `")'><i class="fa-solid fa-trash"></i></button>
                            </div>`;
                        } else if (row.status == 'Approved' && row.qty_balance == 0) {
                            return `<div class='d-flex gap-1 justify-content-center'>
                                <button type='button' class='btn btn-sm btn-warning' onclick='printpdf("` + row.id + `")'><i class="fa-solid fa-print "></i></button>
                                <a href="http://10.10.5.62:8080/erp/pages/forms/pdfBarcode_whs.php?id=`+row.id+`&mode='barcode'" target="_blank"><button type='button' class='btn btn-sm btn-success'><i class="fa-solid fa-barcode"></i></button></a>
                            </div>`;
                        } else if (row.status == 'Approved' && row.qty_balance != 0) {
                            return `<div class='d-flex gap-1 justify-content-center'>
                                <button type='button' class='btn btn-sm btn-warning' onclick='printpdf("` + row.id + `")'><i class="fa-solid fa-print "></i></button>
                                <a href="http://10.10.5.62:8080/erp/pages/forms/pdfBarcode_whs.php?id=`+row.id+`&mode='barcode'" target="_blank"><button type='button' class='btn btn-sm btn-success'><i class="fa-solid fa-barcode"></i></button></a>
                            </div>`;
                        } else {
                            return `<div class='d-flex gap-1 justify-content-center'>
                            </div>`;
                        }
                        // return `<div class='d-flex gap-1 justify-content-center'>
                        //     <a href="{{ route('edit-inmaterial') }}/`+data+`"><button type='button' class='btn btn-sm btn-danger'><i class="fa-solid fa-pen-to-square"></i></button></a>
                        //     <button type='button' class='btn btn-sm btn-warning' onclick='printlokasi("` + data + `")'><i class="fa-solid fa-print "></i></button>
                        //     <button type='button' class='btn btn-sm btn-success' href='javascript:void(0)' onclick='nonactive_lokasi("")'><i class="fa-solid fa-barcode"></i></button>
                        //     <button type='button' class='btn btn-sm btn-info' href='javascript:void(0)' onclick='approve_inmaterial("` + row.no_dok + `")'><i class="fa-solid fa-person-circle-check"></i></button>
                        // </div>`;
                    }
                }
                //<ion-icon name="location-outline"></ion-icon>
                // {
                //     targets: [6],
                //     render: (data, type, row, meta) => {
                //         console.log(row);
                //         if (row.status == 'Active') {
                //             return `<div class='d-flex gap-1 justify-content-center'>
                //                 <button type='button' class='btn btn-sm btn-warning' href='javascript:void(0)' onclick='editdata("` + row.id + `","` + row.kapasitas + `","` + row.inisial_lok + `","` + row.baris_lok + `","` + row.level_lok + `","` + row.no_lok + `","` + row.area_lok + `","` + row.unit + `","` + row.unit_roll + `","` + row.unit_bundle + `","` + row.unit_box + `","` + row.unit_pack + `")'><i class='fa fa-wrench'></i></button>
                //                 <button type='button' class='btn btn-sm btn-info' onclick='printlokasi("` + row.id + `")'><i class='fa fa-file-pdf'></i></button>
                //                 <button type='button' class='btn btn-sm btn-success' href='javascript:void(0)' onclick='nonactive_lokasi("` + row.id + `","` + row.status + `","` + row.kode_lok + `")'><i class='fa fa-unlock-alt'></i></button>
                //             </div>`;
                //         } else {
                //             return `<div class='d-flex gap-1 justify-content-center'>
                //                 <button type='button' class='btn btn-sm btn-danger' href='javascript:void(0)' onclick='nonactive_lokasi("` + row.id + `","` + row.status + `","` + row.kode_lok + `")'><i class='fa fa-lock'></i></button>
                //             </div>`;
                //         }
                //     }
                // }
            ]
        });

        function dataTableReload() {
            datatable.ajax.reload();
        }
    </script>

    <script type="text/javascript">
        function approve_inmaterial(nodok) {
            Swal.fire({
                icon: 'warning',
                title: 'Confirm Dialog',
                html: 'Sure Cancel BPB Number : <b>' + nodok + '</b>',
                showCancelButton: true,
                confirmButtonText: '<i class="fa fa-trash"></i> Cancel',
                confirmButtonColor: '#dc3545',
                cancelButtonText: 'Close'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: '{{ route('cancel-retur-material') }}',
                        type: 'get',
                        data: { txt_nodok: nodok },
                        success: function(res) {
                            if (res.status == 200) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Berhasil',
                                    html: res.message,
                                    showConfirmButton: true,
                                    confirmButtonText: 'Oke',
                                    timer: 5000,
                                    timerProgressBar: true
                                }).then(() => {
                                    datatable.ajax.reload();
                                });
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Gagal',
                                    html: res.message
                                });
                            }
                        },
                        error: function() {
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal',
                                html: 'Terjadi kesalahan saat menghubungi server.'
                            });
                        }
                    });
                }
            });
        }

        function nonactive_lokasi($id, $status, $kode_lok) {
            // alert($id);
            let id = $id;
            let status = $status;
            let kode = $kode_lok;
            let idnya = $id;

            $('#txt_kode_lok').val(kode);
            $('#id_lok').val(idnya);
            $('#status_lok').val(status);
            $('#modal-active-lokasi').modal('show');
        }

        function editdata($id, $kapasitas, $inisial_lok, $baris, $level, $nomor, $area, $unit, $u_roll, $u_bundle, $u_box, $u_pack) {
            // alert($id);
            $("#ROLL_edit").prop("checked", false);
            $("#BUNDLE_edit").prop("checked", false);
            $("#BOX_edit").prop("checked", false);
            $("#PACK_edit").prop("checked", false);
            let kapasitas = $kapasitas;
            let inisial_lok = $inisial_lok;
            let idnya = $id;
            let baris = $baris;
            let level = $level;
            let nomor = $nomor;
            let area = $area;
            let unit = $unit;
            let u_roll = $u_roll;
            let u_bundle = $u_bundle;
            let u_box = $u_box;
            let u_pack = $u_pack;

            console.log(u_roll);

            if (u_roll == 'ROLL') {
                $("#ROLL_edit").prop("checked", true);
            }

            if (u_bundle == 'BUNDLE') {
                $("#BUNDLE_edit").prop("checked", true);
            }

            if (u_box == 'BOX') {
                $("#BOX_edit").prop("checked", true);
            }

            if (u_pack == 'PACK') {
                $("#PACK_edit").prop("checked", true);
            }

            $('#txt_id').val(idnya);
            $('#txt_inisial').val(inisial_lok);
            $('#txt_capacity').val(kapasitas);
            $('#txt_baris').val(baris);
            $('#txt_level').val(level);
            $('#txt_num').val(nomor);
            $('#txt_area').val(area);
            // document.getElementById('txt_area').value=area;
            // document.getElementById('txt_area').selected=true;
            $('#modal-edit-lokasi').modal('show');
        }

        function tambahdata() {
            $('#modal-tambah-lokasi').modal('show');
        }
    </script>

    <script type="text/javascript">
        function carigrdok() {
            // Declare variables
            var input, filter, table, tr, td, i, txtValue;
            input = document.getElementById("cari_grdok");
            filter = input.value.toUpperCase();
            table = document.getElementById("datatable");
            tr = table.getElementsByTagName("tr");

            // Loop through all table rows, and hide those who don't match the search query
            for (i = 0; i < tr.length; i++) {
                td = tr[i].getElementsByTagName("td")[0]; //kolom ke berapa
                if (td) {
                    txtValue = td.textContent || td.innerText;
                    if (txtValue.toUpperCase().indexOf(filter) > -1) {
                        tr[i].style.display = "";
                    } else {
                        tr[i].style.display = "none";
                    }
                }
            }
        }
    </script>

    <script type="text/javascript">
        function printbarcode(id) {
            $.ajax({
                url: '{{ route('print-barcode-inmaterial') }}/'+id,
                type: 'post',
                processData: false,
                contentType: false,
                xhrFields: {
                    responseType: 'blob'
                },
                success: function(res) {
                    if (res) {
                        console.log(res);

                        var blob = new Blob([res], {type: 'application/pdf'});
                        var link = document.createElement('a');
                        link.href = window.URL.createObjectURL(blob);
                        link.download = id+".pdf";
                        link.click();
                    }
                }
            });
        }

        function printpdf(id) {
            window.open('{{ route('pdfbpb-inmaterial') }}/'+id, '_blank');
        }
    </script>
@endsection
