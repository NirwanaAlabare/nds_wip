@extends('layouts.index')

@section('custom-link')
    <link rel="stylesheet" href="{{ asset('plugins/datatables-bs4/css/dataTables.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('plugins/datatables-responsive/css/responsive.bootstrap4.min.css') }}">
@endsection

@section('content')
    <div class="d-flex justify-content-between mb-3">
        <h5 class="fw-bold text-sb"><i class="fa-solid fa-list-check"></i> Check Activity Log DC</h5>
        <a href="{{ route('dc-tools') }}" class="btn btn-primary btn-sm px-1 py-1"><i class="fas fa-reply"></i> Kembali ke Tools</a>
    </div>

    <div class="card card-sb mb-3">
        <div class="card-header">
            <h5 class="card-title fw-bold mb-0">Filter</h5>
        </div>
        <div class="card-body">
            <div class="row align-items-end g-2">
                <div class="col-md-2">
                    <label class="form-label">Dari</label>
                    <input type="date" class="form-control" id="tanggal_awal" value="{{ date('Y-m-d') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Sampai</label>
                    <input type="date" class="form-control" id="tanggal_akhir" value="{{ date('Y-m-d') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Modul</label>
                    <select class="form-control" id="modul">
                        <option value="">Semua</option>
                        <option value="dc_in">DC In</option>
                        <option value="secondary_inhouse">Secondary Inhouse</option>
                        <option value="secondary_in">Secondary In</option>
                        <option value="trolley_stocker">Trolley Stocker</option>
                        <option value="loading_line">Loading Line</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Aktivitas</label>
                    <select class="form-control" id="activity">
                        <option value="">Semua</option>
                        <option value="created">Created</option>
                        <option value="updated">Updated</option>
                        <option value="deleted">Deleted</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">No. Stocker</label>
                    <input type="text" class="form-control" id="stocker" placeholder="STK-123456">
                </div>
                <div class="col-md-2">
                    <button class="btn btn-sb w-100" onclick="reloadActivityLog()">
                        <i class="fa fa-search"></i> Cari
                    </button>
                </div>
            </div>
            <small class="text-muted d-block mt-2">
                Berisi perubahan data per baris. Simpan massal (scan DC In, alokasi &amp; kirim trolley ke line) ada di
                <a href="{{ route('logs-dc') }}" target="_blank">Logs DC</a>.
            </small>
        </div>
    </div>

    <div class="card card-sb">
        <div class="card-header">
            <h5 class="card-title fw-bold mb-0">Activity Log</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover table-sm w-100" id="datatable-activity-log-dc">
                    <thead>
                        <tr class="text-center">
                            <th>Waktu</th>
                            <th>User</th>
                            <th>Modul</th>
                            <th>Aktivitas</th>
                            <th>No. Stocker</th>
                            <th>ID Data</th>
                            <th>Perubahan</th>
                            <th>Route</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@section('custom-script')
    <script src="{{ asset('plugins/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables-bs4/js/dataTables.bootstrap4.min.js') }}"></script>

    <script>
        const modulLabels = {
            dc_in: 'DC In',
            secondary_inhouse: 'Secondary Inhouse',
            secondary_in: 'Secondary In',
            trolley_stocker: 'Trolley Stocker',
            loading_line: 'Loading Line',
        };

        const activityLabels = {
            created: '<span class="badge bg-success">Created</span>',
            updated: '<span class="badge bg-warning text-dark">Updated</span>',
            deleted: '<span class="badge bg-danger">Deleted</span>',
        };

        function esc(value) {
            return $('<div>').text(value === null || value === undefined ? '' : String(value)).html();
        }

        function orDash(value) {
            return (value === null || value === undefined || value === '') ? '-' : esc(value);
        }

        function changesHtml(changes, activity) {
            if (!changes || changes.length === 0) {
                return '<span class="text-muted fst-italic">Tidak ada nilai yang berubah</span>';
            }

            if (activity === 'updated') {
                return changes.map(c => '<b>' + esc(c.field) + '</b>: <span class="text-muted">' + orDash(c.old) + '</span> &rarr; <span class="text-primary fw-bold">' + orDash(c.new) + '</span>').join('<br>');
            }

            return changes.map(c => '<b>' + esc(c.field) + '</b>: ' + orDash(c.new)).join(', ');
        }

        let activityLogTable = $('#datatable-activity-log-dc').DataTable({
            processing: true,
            serverSide: true,
            ordering: true,
            pageLength: 25,
            ajax: {
                url: '{{ route('get-activity-log-dc') }}',
                data: function (d) {
                    d.tanggal_awal = $('#tanggal_awal').val();
                    d.tanggal_akhir = $('#tanggal_akhir').val();
                    d.modul = $('#modul').val();
                    d.activity = $('#activity').val();
                    d.stocker = $('#stocker').val();
                },
            },
            columns: [
                { data: 'created_at', className: 'text-nowrap', searchable: false, render: orDash },
                { data: 'user_name', render: orDash },
                { data: 'modul', className: 'text-nowrap', searchable: false, orderable: false, render: d => esc(modulLabels[d] || d) },
                { data: 'activity', className: 'text-center', searchable: false, orderable: false, render: d => activityLabels[d] || orDash(d) },
                { data: 'stocker', className: 'text-nowrap', searchable: false, orderable: false, render: orDash },
                { data: 'subject_id', className: 'text-end', searchable: false, orderable: false, render: orDash },
                { data: 'changes', searchable: false, orderable: false, render: (d, type, row) => changesHtml(d, row.activity) },
                { data: 'route', searchable: false, orderable: false, render: orDash },
            ],
            order: [[0, 'desc']],
            language: {
                processing: '<i class="fa fa-spinner fa-spin"></i> Memuat data...',
                search: 'Cari User:',
            },
        });

        function reloadActivityLog() {
            activityLogTable.ajax.reload();
        }

        $('#stocker').on('keyup', function (e) {
            if (e.key === 'Enter') {
                reloadActivityLog();
            }
        });
    </script>
@endsection
