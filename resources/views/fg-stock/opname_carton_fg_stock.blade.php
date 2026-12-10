@extends('layouts.index')

@section('custom-link')
    <!-- DataTables -->
    <link rel="stylesheet" href="{{ asset('plugins/datatables-bs4/css/dataTables.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('plugins/datatables-responsive/css/responsive.bootstrap4.min.css') }}">

    <style>
        .badge-status-open {
            background-color: #e7f6ec;
            color: #1f8f4d;
            border: 1px solid #c7ecd3;
        }

        .badge-status-closed {
            background-color: #fdeaea;
            color: #c0392b;
            border: 1px solid #f5c6c6;
        }
    </style>
@endsection

@section('content')
    <!-- Modal New Opname Carton -->
    <div class="modal fade" id="modalNew" tabindex="-1" role="dialog" aria-labelledby="modalNewLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content" style="border-radius: 12px; overflow: hidden; border: none;">
                <div class="modal-header bg-sb text-light">
                    <h3 class="modal-title fs-5 mb-0" id="modalNewLabel"><i class="fas fa-box"></i> New Opname per Carton</h3>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    @if ($refOpname)
                        <div class="alert alert-info py-2">
                            <small>
                                Qty sistem diambil dari opname terakhir
                                <b>{{ $refOpname->no_opname }}</b>
                                ({{ date('d-m-Y', strtotime($refOpname->tgl_opname)) }}).
                            </small>
                        </div>
                    @else
                        <div class="alert alert-warning py-2">
                            <small>Belum ada data Stock Opname yang bisa dijadikan acuan.</small>
                        </div>
                    @endif
                    <div class="form-group">
                        <label class="form-label"><small><b>Tgl. Opname</b></small></label>
                        <input type="date" class="form-control form-control-sm" id="new_tgl_opname">
                    </div>
                    <div class="form-group mb-0">
                        <label class="form-label"><small><b>Keterangan</b></small></label>
                        <textarea class="form-control form-control-sm" id="new_ket" rows="2" placeholder="Keterangan (opsional)"
                            autocomplete="off"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-primary btn-sm" id="btnLanjutkan" onclick="lanjutkanNew()"
                        {{ $refOpname ? '' : 'disabled' }}>
                        <i class="fas fa-arrow-right fa-sm"></i> Lanjutkan
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="card card-sb">
        <div class="card-header">
            <h5 class="card-title fw-bold mb-0"><i class="fas fa-box"></i> List Opname per Carton</h5>
        </div>
        <div class="card-body">
            <div class="mb-3">
                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalNew">
                    <i class="fas fa-plus fa-sm"></i> New
                </button>
            </div>
            <div class="row align-items-end">
                <div class="col-md-2 form-group">
                    <label class="form-label"><small><b>Tgl Awal</b></small></label>
                    <input type="date" class="form-control form-control-sm" id="tgl-awal" oninput="dataTableReload()"
                        value="{{ date('Y-m-d') }}">
                </div>
                <div class="col-md-2 form-group">
                    <label class="form-label"><small><b>Tgl Akhir</b></small></label>
                    <input type="date" class="form-control form-control-sm" id="tgl-akhir" oninput="dataTableReload()"
                        value="{{ date('Y-m-d') }}">
                </div>
                <div class="col-md-5 form-group">
                    <a onclick="exportExcel()" class="btn btn-outline-success btn-sm">
                        <i class="fas fa-file-excel fa-sm"></i> Export Excel
                    </a>
                </div>
            </div>

            <div class="table-responsive">
                <table id="datatable" class="table table-bordered table-hover display nowrap" style="width: 100%;">
                    <thead class="table-primary">
                        <tr style="text-align:center; vertical-align:middle">
                            <th>No. Opname Carton</th>
                            <th>Tgl. Opname</th>
                            <th>Opname Acuan</th>
                            <th>Keterangan</th>
                            <th>Total Carton</th>
                            <th>Qty Sistem</th>
                            <th>Qty Fisik</th>
                            <th>Selisih</th>
                            <th>Status</th>
                            <th style="width: 12%;">Aksi</th>
                        </tr>
                    </thead>
                </table>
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

    <script>
        $(document).ready(function() {
            dataTableReload();
        });

        $('#modalNew').on('show.bs.modal', function() {
            $('#new_tgl_opname').val(new Date().toISOString().slice(0, 10));
            $('#new_ket').val('');
        });

        function lanjutkanNew() {
            let tglOpname = $('#new_tgl_opname').val();

            if (!tglOpname) {
                Swal.fire({ title: 'Isi Tgl. Opname!', icon: 'warning' });
                return;
            }

            let $btn = $('#btnLanjutkan').prop('disabled', true);

            $.ajax({
                type: 'POST',
                url: '{{ route('store-header-opname-carton-fg-stock') }}',
                data: {
                    _token: '{{ csrf_token() }}',
                    tgl_opname: tglOpname,
                    ket: $('#new_ket').val(),
                },
                success: function(res) {
                    window.location.href = '{{ route('create-opname-carton-fg-stock') }}?no_opname_carton=' +
                        encodeURIComponent(res.no_opname_carton);
                },
                error: function(xhr) {
                    Swal.fire({
                        title: xhr.responseJSON?.message ?? 'Gagal membuat data opname carton!',
                        icon: 'warning',
                    });
                    $btn.prop('disabled', false);
                },
            });
        }

        function angka(data) {
            return Number(data ?? 0).toLocaleString('id-ID');
        }

        function dataTableReload() {
            $('#datatable').DataTable({
                ordering: false,
                processing: true,
                serverSide: true,
                paging: true,
                searching: true,
                destroy: true,
                scrollX: true,
                ajax: {
                    url: '{{ route('opname-carton-fg-stock') }}',
                    data: function(d) {
                        d.dateFrom = $('#tgl-awal').val();
                        d.dateTo = $('#tgl-akhir').val();
                    },
                },
                columns: [
                    { data: 'no_opname_carton' },
                    { data: 'tgl_opname_fix' },
                    { data: 'ref_no_opname' },
                    { data: 'ket', render: (data) => data ? $('<div>').text(data).html() : '-' },
                    { data: 'total_carton' },
                    { data: 'total_qty_sistem', render: angka },
                    { data: 'total_qty_fisik', render: angka },
                    {
                        data: null,
                        render: (data, type, row) => {
                            let selisih = Number(row.total_qty_fisik) - Number(row.total_qty_sistem);
                            let cls = selisih === 0 ? '' : 'text-danger fw-bold';
                            return `<span class="${cls}">${selisih > 0 ? '+' : ''}${angka(selisih)}</span>`;
                        }
                    },
                    {
                        data: 'status',
                        render: (data) => {
                            let cls = data === 'CLOSED' ? 'badge-status-closed' : 'badge-status-open';
                            return `<span class="badge ${cls}">${data ?? '-'}</span>`;
                        }
                    },
                    {
                        data: null,
                        render: (data, type, row) => `
                            <div class="d-flex gap-1 justify-content-center">
                                <a class="btn btn-outline-primary btn-sm"
                                    href="{{ route('create-opname-carton-fg-stock') }}?no_opname_carton=${encodeURIComponent(row.no_opname_carton)}">
                                    <i class="fas fa-folder-open fa-sm"></i> Buka
                                </a>
                                <a class="btn btn-outline-info btn-sm" target="_blank"
                                    href="{{ route('dashboard-opname-carton-fg-stock') }}?no_opname_carton=${encodeURIComponent(row.no_opname_carton)}">
                                    <i class="fas fa-chart-pie fa-sm"></i> Dashboard
                                </a>
                            </div>`
                    },
                ],
                columnDefs: [{ className: 'dt-center', targets: '_all' }],
            });
        }

        function exportExcel() {
            let from = $('#tgl-awal').val();
            let to = $('#tgl-akhir').val();

            Swal.fire({
                title: 'Please Wait...',
                html: 'Exporting Data...',
                didOpen: () => Swal.showLoading(),
                allowOutsideClick: false,
            });

            $.ajax({
                type: 'get',
                url: '{{ route('export-excel-opname-carton-fg-stock') }}',
                data: { dateFrom: from, dateTo: to },
                xhrFields: { responseType: 'blob' },
                success: function(response) {
                    Swal.fire({ title: 'Data Sudah Di Export!', icon: 'success' });
                    let link = document.createElement('a');
                    link.href = window.URL.createObjectURL(new Blob([response]));
                    link.download = 'Laporan Opname per Carton FG Stock ' + from + ' sd ' + to + '.xlsx';
                    link.click();
                },
                error: function() {
                    Swal.fire({ title: 'Gagal export data!', icon: 'error' });
                },
            });
        }
    </script>
@endsection
