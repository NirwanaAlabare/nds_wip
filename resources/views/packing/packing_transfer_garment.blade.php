@extends('layouts.index')

@section('custom-link')
    <!-- DataTables -->
    <link rel="stylesheet" href="{{ asset('plugins/datatables-bs4/css/dataTables.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('plugins/datatables-responsive/css/responsive.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('plugins/datatables-buttons/css/buttons.bootstrap4.min.css') }}">

    <!-- Select2 -->
    <link rel="stylesheet" href="{{ asset('plugins/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css') }}">
@endsection

@section('content')
    <div class="modal fade" id="exampleModalStokTemporary" tabindex="-1" role="dialog"
        aria-labelledby="exampleModalStokTemporaryLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-sb text-light">
                    <h1 class="modal-title fs-5" id="exampleModalStokTemporaryLabel"> <i class="fas fa-box-open"></i>
                        Stok Temporary
                    </h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2">
                        <a onclick="export_excel_stok_temporary()" class="btn btn-outline-success btn-sm">
                            <i class="fas fa-file-excel fa-sm"></i>
                            Export Excel
                        </a>
                    </div>
                    <div class='row'>
                        <div class="col-md-12 table-responsive">
                            <table id="datatable_stok_temporary"
                                class="table table-bordered table-striped w-100 nowrap">
                                <thead>
                                    <tr>
                                        <th>Status</th>
                                        <th>Buyer</th>
                                        <th>PO</th>
                                        <th>WS</th>
                                        <th>Style</th>
                                        <th>Color</th>
                                        <th>Size</th>
                                        <th>Dest</th>
                                        <th>Qty</th>
                                    </tr>
                                </thead>
                                <tfoot>
                                    <tr>
                                        <th colspan="8"></th>
                                        <th> <input type = 'text' class="form-control form-control-sm" style="width:75px"
                                                readonly id = 'total_qty_chk'> </th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>



    <div class="card card-sb">
        <div class="card-header">
            <h5 class="card-title fw-bold mb-0"><i class="fas fa-shirt"></i> Transfer Garment</h5>
        </div>
        <div class="card-body">
            <div class="d-flex align-items-end gap-3 mb-3">
                <div class="mb-3">
                    <a href="{{ route('create-transfer-garment') }}" class="btn btn-outline-primary position-relative">
                        <i class="fas fa-hand"></i>
                        Ambil Sewing
                    </a>
                </div>
                <div class="mb-3">
                    <a href="{{ route('create-transfer-garment-temporary') }}"
                        class="btn btn-outline-warning position-relative">
                        <i class="fas fa-warehouse"></i>
                        Ambil Temporary Packing
                    </a>
                </div>
                <div class="mb-3">
                    <a class="btn btn-outline-secondary position-relative" data-bs-toggle="modal" data-bs-target="#exampleModalStokTemporary" onclick="dataTableStokTemporaryReload()">
                        <i class="fas fa-box-open fa-sm"></i>
                        Stok Temporary
                        <span id="badgeStokTemporary" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 14px; padding: 5px 8px;">
                            <i class="fas fa-spinner fa-spin"></i>
                        </span>
                    </a>
                </div>
            </div>
            <div class="d-flex align-items-end gap-3 mb-3">
                <div class="mb-3">
                    <label class="form-label"><small><b>Tgl Awal</b></small></label>
                    <input type="date" class="form-control form-control-sm " id="tgl-awal" name="tgl_awal"
                        oninput="dataTableReload()" value="{{ date('Y-m-d') }}">
                </div>
                <div class="mb-3">
                    <label class="form-label"><small><b>Tgl Akhir</b></small></label>
                    <input type="date" class="form-control form-control-sm" id="tgl-akhir" name="tgl_akhir"
                        oninput="dataTableReload()" value="{{ date('Y-m-d') }}">
                </div>
                <div class="mb-3">
                    <label class="form-label"><small><b>Sumber</b></small></label>
                    <select class="form-control form-control-sm select2bs4" id="sumber" name="sumber" style="width: 160px;" onchange="dataTableReload()">
                        <option value="Packing Line" checked>Packing Line</option>
                        <option value="Temporary Packing">Temporary Packing</option>
                    </select>
                </div>
                <div class="mb-3">
                    <a onclick="export_excel_trf_garment()" class="btn btn-outline-success position-relative btn-sm">
                        <i class="fas fa-file-excel fa-sm"></i>
                        Export Excel
                    </a>
                </div>
            </div>

            <div class="table-responsive">
                <table id="datatable" class="table table-bordered table-striped w-100 text-nowrap">
                    <thead class="table-success">
                        <tr style='text-align:center; vertical-align:middle'>
                            <th>No. Trans</th>
                            <th>Tgl. Trans</th>
                            <th>Line</th>
                            <th>PO</th>
                            <th>WS</th>
                            <th>Style</th>
                            <th>Color</th>
                            <th>Size</th>
                            <th>Qty</th>
                            <th>Tujuan</th>
                            <th>Sumber</th>
                            <th>Status</th>
                            <th>User</th>
                            <th>Tgl. Input</th>
                        </tr>
                    </thead>
                    <tfoot>
                        <tr>
                            <th colspan="8"></th>
                            <th> <input type = 'text' class="form-control form-control-sm" style="width:75px" readonly
                                    id = 'total_qty_chk'> </th>
                            <th>PCS</th>
                            <th colspan="4"></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
@endsection

@section('custom-script')
    <!-- DataTables & Plugins -->
    <script src="{{ asset('plugins/select2/js/select2.full.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables-responsive/js/dataTables.responsive.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables-responsive/js/responsive.bootstrap4.min.js') }}"></script>
    <script>
        function notif() {
            alert("Maaf, Fitur belum tersedia!");
        }
    </script>
    <script>
        $(document).ready(() => {
            dataTableReload();
            getStokTemporaryCount();
        });

        // Initialize Select2 Elements
        $('.select2').select2();

        // Initialize Select2BS4 Elements
        $('.select2bs4').select2({
            theme: 'bootstrap4',
            width: 'resolve' // Ensures it respects the 100% width from inline style or Bootstrap
        });

        // Now set height and font-size on the Select2 container after init
        $('.select2-container--bootstrap4 .select2-selection--single').css({
            'height': '30px', // your desired height
            'font-size': '13px', // your desired font size
            'line-height': '30px' // vertically center text
        });

        function getStokTemporaryCount() {
            $.ajax({
                url: "{{ route('get_stok_temporary_count') }}",
                type: "GET",
                success: function(response) {
                    const badge = $('#badgeStokTemporary');
                    const total = parseInt(response.total_stok || 0);

                    badge.text(total.toLocaleString('id-ID'));
                    badge.show();
                },
                error: function() {
                    $('#badgeStokTemporary').text(0);
                    $('#badgeStokTemporary').show();
                }
            });
        }

        function dataTableReload() {
            datatable.ajax.reload();
        }

        function dataTableStokTemporaryReload() {
            datatable_stok_temporary.ajax.reload();
        }

        $('#datatable thead tr').clone(true).appendTo('#datatable thead');
        $('#datatable thead tr:eq(1) th').each(function(i) {
            var title = $(this).text();
            $(this).html('<input type="text" class="form-control form-control-sm"/>');
            $('input', this).on('keyup change', function() {
                if (datatable.column(i).search() !== this.value) {
                    datatable
                        .column(i)
                        .search(this.value)
                        .draw();
                }
            });
        });

        let datatable = $("#datatable").DataTable({
            "footerCallback": function(row, data, start, end, display) {
                var api = this.api(),
                    data;

                // converting to interger to find total
                var intVal = function(i) {
                    return typeof i === 'string' ?
                        i.replace(/[\$,]/g, '') * 1 :
                        typeof i === 'number' ?
                        i : 0;
                };

                // computing column Total of the complete result
                var sumTotal = api
                    .column(8)
                    .data()
                    .reduce(function(a, b) {
                        return intVal(a) + intVal(b);
                    }, 0);

                // Update footer by showing the total with the reference of the column index
                $(api.column(0).footer()).html('Total');
                $(api.column(8).footer()).html(sumTotal);
            },


            ordering: false,
            processing: true,
            serverSide: true,
            paging: false,
            searching: true,
            scrollY: '300px',
            scrollX: '300px',
            scrollCollapse: true,
            ajax: {
                url: '{{ route('transfer-garment') }}',
                data: function(d) {
                    d.dateFrom = $('#tgl-awal').val();
                    d.dateTo = $('#tgl-akhir').val();
                    d.sumber = $('#sumber').val();
                },
            },
            columns: [{
                    data: 'no_trans'

                }, {
                    data: 'tgl_trans_fix'
                },
                {
                    data: 'line'
                },
                {
                    data: 'po'
                },
                {
                    data: 'ws'
                },
                {
                    data: 'styleno'
                },
                {
                    data: 'color'
                },
                {
                    data: 'size'
                },
                {
                    data: 'qty'
                },
                {
                    data: 'tujuan'
                },
                {
                    data: 'sumber'
                },
                {
                    data: 'status'
                },
                {
                    data: 'created_by'
                },
                {
                    data: 'created_at'
                },
            ],

            columnDefs: [{
                    "className": "align-left",
                    "targets": "_all"
                },
                {
                    targets: '_all',
                    className: 'text-nowrap',
                    render: (data, type, row, meta) => {

                        if (row.tujuan == 'TEMPORARY PACKING') {
                            color = ' #d68910';
                        } else if (row.status == 'Full' && row.tujuan != 'Temporary' && row.line !=
                            'Temporary') {
                            color = '#087521';
                        } else if (row.status != 'Full' && row.tujuan != 'Temporary' && row.line !=
                            'Temporary') {
                            color = 'blue';
                        } else if (row.status != 'Full' && row.tujuan != 'Temporary' && row.line !=
                            'Temporary') {
                            color = 'blue';
                        } else if (row.status != 'Full' && row.tujuan != 'Temporary' && row.line !=
                            'Temporary') {
                            color = 'blue';
                        } else if (row.status != 'Full' && row.line == 'Temporary') {
                            color = 'purple';
                        } else if (row.status == 'Full' && row.line == 'Temporary') {
                            color = 'green';
                        }
                        return '<span style="font-weight: 600; color:' + color + '">' + data + '</span>';
                    }
                },

            ]

        });


        $('#datatable_stok_temporary thead tr').clone(true).appendTo('#datatable_stok_temporary thead');
        $('#datatable_stok_temporary thead tr:eq(1) th').each(function(i) {
            var title = $(this).text();
            $(this).html('<input type="text" class="form-control form-control-sm"/>');
            $('input', this).on('keyup change', function() {
                if (datatable_stok_temporary.column(i).search() !== this.value) {
                    datatable_stok_temporary
                        .column(i)
                        .search(this.value)
                        .draw();
                }
            });
        });
        let datatable_stok_temporary = $("#datatable_stok_temporary").DataTable({
            "footerCallback": function(row, data, start, end, display) {
                var api = this.api(),
                    data;

                // converting to interger to find total
                var intVal = function(i) {
                    return typeof i === 'string' ?
                        i.replace(/[\$,]/g, '') * 1 :
                        typeof i === 'number' ?
                        i : 0;
                };

                // computing column Total of the complete result
                var sumTotal = api
                    .column(8)
                    .data()
                    .reduce(function(a, b) {
                        return intVal(a) + intVal(b);
                    }, 0);

                // Update footer by showing the total with the reference of the column index
                $(api.column(0).footer()).html('Total');
                $(api.column(8).footer()).html(sumTotal);
            },

            ordering: false,
            processing: true,
            serverSide: true,
            paging: true,
            pageLength: 10,
            lengthChange: false,
            searching: true,
            scrollY: true,
            scrollX: true,
            scrollCollapse: true,
            ajax: {
                url: '{{ route('stok-temporary-transfer-garment') }}',
            },
            columns: [{
                    data: 'status_order',
                    render: function(data, type, row) {
                        if (type !== 'display') return data;
                        const badge = data === 'Close Order' ? 'bg-danger' : 'bg-success';
                        return `<span class="badge text-nowrap ${badge}">${data}</span>`;
                    }
                }, {
                    data: 'buyer'

                }, {
                    data: 'po'
                },
                {
                    data: 'ws'
                },
                {
                    data: 'styleno'
                },
                {
                    data: 'color'
                },
                {
                    data: 'size'
                },
                {
                    data: 'dest'
                },
                {
                    data: 'stok'
                },
            ],

            columnDefs: [{
                    "className": "align-left",
                    "targets": "_all"
                },

            ]

        });


        function export_excel_trf_garment() {
            let from = document.getElementById("tgl-awal").value;
            let to = document.getElementById("tgl-akhir").value;
            let sumber = document.getElementById("sumber").value;

            Swal.fire({
                title: 'Please Wait...',
                html: 'Exporting Data...',
                didOpen: () => {
                    Swal.showLoading()
                },
                allowOutsideClick: false,
            });

            $.ajax({
                type: "get",
                url: '{{ route('export_excel_trf_garment') }}',
                data: {
                    from: from,
                    to: to,
                    sumber: sumber,
                },
                xhrFields: {
                    responseType: 'blob'
                },
                success: function(response) {
                    {
                        swal.close();
                        Swal.fire({
                            title: 'Data Sudah Di Export!',
                            icon: "success",
                            showConfirmButton: true,
                            allowOutsideClick: false
                        });
                        var blob = new Blob([response]);
                        var link = document.createElement('a');
                        link.href = window.URL.createObjectURL(blob);
                        link.download = "Laporan Trf Garment " + from + " sampai " +
                            to + ".xlsx";
                        link.click();

                    }
                },
            });
        }

        function export_excel_stok_temporary() {
            Swal.fire({
                title: 'Please Wait...',
                html: 'Exporting Data...',
                didOpen: () => {
                    Swal.showLoading()
                },
                allowOutsideClick: false,
            });

            $.ajax({
                type: "get",
                url: '{{ route('export_excel_stok_temporary') }}',
                xhrFields: {
                    responseType: 'blob'
                },
                success: function(response) {
                    Swal.fire({
                        title: 'Data Sudah Di Export!',
                        icon: "success",
                        showConfirmButton: true,
                        allowOutsideClick: false
                    });
                    var blob = new Blob([response]);
                    var link = document.createElement('a');
                    link.href = window.URL.createObjectURL(blob);
                    link.download = "Stok Temporary " + new Date().toISOString().slice(0, 10) + ".xlsx";
                    link.click();
                },
                error: function() {
                    Swal.fire({
                        title: 'Export Gagal!',
                        icon: "error",
                        showConfirmButton: true
                    });
                }
            });
        }
    </script>
@endsection
