@extends('layouts.index', ["containerFluid" => true])

@section('custom-link')
    <link rel="stylesheet" href="{{ asset('plugins/datatables-bs4/css/dataTables.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('plugins/datatables-responsive/css/responsive.bootstrap4.min.css') }}">
@endsection

@section('content')
    <h5 class="text-sb fw-bold"><i class="fa fa-history text-sb-secondary"></i> Stocker Bypass History</h5>

    <div class="card card-body mb-3">
        <div class="d-flex justify-content-between align-items-end flex-wrap gap-3">
            <div class="d-flex flex-wrap align-items-end gap-3">
                <div>
                    <label for="tgl-awal" class="form-label small">Tanggal Awal</label>
                    <input type="date" class="form-control form-control-sm" id="tgl-awal" name="tgl_awal">
                </div>
                <div>
                    <label for="tgl-akhir" class="form-label small">Tanggal Akhir</label>
                    <input type="date" class="form-control form-control-sm" id="tgl-akhir" name="tgl_akhir" value="{{ date('Y-m-d') }}">
                </div>
                <div>
                    <button type="button" class="btn btn-primary btn-sm" onclick="dataTableReload()">
                        <i class="fa fa-search"></i> Cari
                    </button>
                </div>
            </div>

            <div>
                <button type="button" class="btn btn-success btn-sm" id="exportExcel" data-title="Report Stocker Bypass Log" data-url="{{ route('export-stocker-bypass-log') }}">
                    <i class="fa fa-file-excel"></i> Export
                </button>
            </div>
        </div>
    </div>

    <div class="card card-sb">
        <div class="card-body">
            <div class="table-responsive">
                <table id="datatable" class="table table-bordered table-hover table-sm w-100">
                    <thead>
                        <tr>
                            <th>Notes</th><th>Tanggal</th><th>No. Form</th><th>No. Cut</th><th>WS</th><th>Style</th><th>Color</th><th>Size</th>
                            <th>Panel</th><th>Part</th><th>Group Stocker</th><th>Ratio</th><th>Range</th><th>Stocker</th><th>User</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
@endsection

@section('custom-script')
    <script src="{{ asset('plugins/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables-responsive/js/dataTables.responsive.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables-responsive/js/responsive.bootstrap4.min.js') }}"></script>

    <script>
        $(document).ready(() => {
            const sevenDaysAgo = new Date();
            sevenDaysAgo.setDate(sevenDaysAgo.getDate() - 7);
            $('#tgl-awal').val(sevenDaysAgo.toISOString().slice(0, 10));

            dataTableReload();
        });

        // Filter per kolom (kolom Stocker tidak bisa difilter)
        $('#datatable thead tr').first().clone(false).appendTo('#datatable thead');
        $('#datatable thead tr:eq(1) th').each(function(index) {
            const columnTitle = $('#datatable thead tr:first th').eq(index).text().trim();

            if (columnTitle == 'Stocker') {
                $(this).html('');
                return;
            }

            $(this).html(`<input type="text" class="form-control form-control-sm" data-column="${index}" placeholder="Filter ${columnTitle}" aria-label="Filter ${columnTitle}">`);
        });

        const datatable = $('#datatable').DataTable({
            processing: true,
            serverSide: true,
            ordering: false,
            scrollX: true,
            pageLength: 50,
            ajax: {
                url: '{{ route('stocker-bypass-log') }}',
                data: (data) => {
                    data.dateFrom = $('#tgl-awal').val();
                    data.dateTo = $('#tgl-akhir').val();
                },
            },
            columns: [
                // Sama dengan kolom export (columns di StockerBypassLogController)
                { data: 'notes' }, { data: 'tanggal' }, { data: 'no_form' }, { data: 'no_cut' }, { data: 'ws' }, { data: 'style' }, { data: 'color' }, { data: 'size' },
                { data: 'panel' }, { data: 'part' }, { data: 'group_stocker' }, { data: 'ratio' }, { data: 'range_stocker' },
                { data: 'stocker', searchable: false },
                { data: 'created_by_username' },
            ],
            columnDefs: [
                {
                    targets: '_all',
                    defaultContent: '-',
                    className: 'text-nowrap align-middle',
                },
                {
                    targets: [2],
                    render: (data, type, row, meta) => {
                        return "<a class='text-decoration-underline' href='{{ route('show-stocker') }}/"+row.form_cut_id+"' target='_blank'>"+data+"</a>"
                    }
                }
            ],
        });

        $('#datatable_wrapper').on('keyup change', '.dataTables_scrollHead thead tr:eq(1) input', function() {
            const columnIndex = Number(this.dataset.column);

            if (datatable.column(columnIndex).search() !== this.value) {
                datatable.column(columnIndex).search(this.value).draw();
            }
        });

        function dataTableReload() {
            datatable.ajax.reload();
        }

        document.getElementById('exportExcel').addEventListener('click', function () {
            exportExcelGlobal(this, {
                dateFrom: $('#tgl-awal').val(),
                dateTo: $('#tgl-akhir').val(),
                keyword: datatable.search(),
            });
        });

        $('#tgl-awal, #tgl-akhir').on('change', dataTableReload);
    </script>
@endsection
