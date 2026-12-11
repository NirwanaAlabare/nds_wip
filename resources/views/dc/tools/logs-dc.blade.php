@extends('layouts.index')

@section('custom-link')
    <link rel="stylesheet" href="{{ asset('plugins/datatables-bs4/css/dataTables.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('plugins/datatables-responsive/css/responsive.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('plugins/datatables-buttons/css/buttons.bootstrap4.min.css') }}">
@endsection

@section('content')
    <div class="d-flex justify-content-between mb-3">
        <h5 class="fw-bold text-sb"><i class="fa-solid fa-clock-rotate-left"></i> Logs DC</h5>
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
                <div class="col-md-3">
                    <label class="form-label">Aktivitas</label>
                    <select class="form-control" id="activity">
                        <option value="">Semua</option>
                        <optgroup label="DC In">
                            <option value="DCIn:store">Simpan DC In</option>
                            <option value="DCIn:destroy">Hapus List DC In</option>
                        </optgroup>
                        <optgroup label="Secondary Inhouse In">
                            <option value="SecondaryInhouseIn:storeSecondaryInhouseIn">Simpan List Secondary Inhouse In</option>
                            <option value="SecondaryInhouseIn:store">Simpan Secondary Inhouse In</option>
                            <option value="SecondaryInhouseIn:massStore">Mass Store Secondary Inhouse In</option>
                        </optgroup>
                        <optgroup label="Secondary Inhouse Out">
                            <option value="SecondaryInhouseOut:store">Simpan Secondary Inhouse Out</option>
                            <option value="SecondaryInhouseOut:massStore">Mass Store Secondary Inhouse Out</option>
                        </optgroup>
                        <optgroup label="Secondary In">
                            <option value="SecondaryIn:store">Simpan Secondary In</option>
                            <option value="SecondaryIn:massStore">Mass Store Secondary In</option>
                            <option value="SecondaryIn:update">Update Reject / Replace Secondary In</option>
                        </optgroup>
                        <optgroup label="Trolley Stocker">
                            <option value="TrolleyStocker:storeAllocate">Alokasi Trolley</option>
                            <option value="TrolleyStocker:storeAllocateThis">Alokasi Trolley (Stocker)</option>
                            <option value="TrolleyStocker:destroy">Keluarkan dari Trolley</option>
                            <option value="TrolleyStocker:submitSend">Kirim Trolley (Line / Trolley)</option>
                        </optgroup>
                        <optgroup label="Loading Out">
                            <option value="LoadingOut:save_loading_out">Simpan Loading Out</option>
                        </optgroup>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">No. Stocker</label>
                    <input type="text" class="form-control" id="stocker" placeholder="STK-123456">
                </div>
                <div class="col-md-2">
                    <button class="btn btn-sb w-100" onclick="reloadLogs()">
                        <i class="fa fa-search"></i> Cari
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="card card-sb">
        <div class="card-header">
            <h5 class="card-title fw-bold mb-0">Riwayat DC</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover table-sm w-100" id="datatable-logs-dc">
                    <thead>
                        <tr class="text-center">
                            <th>Detail</th>
                            <th>Waktu</th>
                            <th>User</th>
                            <th>Modul</th>
                            <th>Aktivitas</th>
                            <th>Status</th>
                            <th>Keterangan</th>
                            <th>Jumlah Stocker</th>
                            <th>Rescan</th>
                            <th>Cek Saldo WIP Cutting</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Detail Log --}}
    <div class="modal fade" id="logDetailModal" tabindex="-1" aria-labelledby="logDetailModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-sb">
                    <h1 class="modal-title fs-5" id="logDetailModalLabel"><i class="fa-solid fa-clock-rotate-left"></i> Detail Log DC</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="logDetailBody"></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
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
        // Label per "subject_type:activity" (subject_type = nama controller tanpa "Controller")
        const subjectLabel = {
            DCIn: 'DC In',
            SecondaryInhouseIn: 'Secondary Inhouse In',
            SecondaryInhouseOut: 'Secondary Inhouse Out',
            SecondaryIn: 'Secondary In',
            TrolleyStocker: 'Trolley Stocker',
            LoadingOut: 'Loading Out',
        };

        const activityLabels = {
            'DCIn:store': '<span class="badge bg-primary">Simpan DC In</span>',
            'DCIn:destroy': '<span class="badge bg-danger">Hapus List DC In</span>',
            'SecondaryInhouseIn:storeSecondaryInhouseIn': '<span class="badge bg-primary">Simpan List</span>',
            'SecondaryInhouseIn:store': '<span class="badge bg-primary">Simpan</span>',
            'SecondaryInhouseIn:massStore': '<span class="badge bg-info text-dark">Mass Store</span>',
            'SecondaryInhouseOut:store': '<span class="badge bg-primary">Simpan</span>',
            'SecondaryInhouseOut:massStore': '<span class="badge bg-info text-dark">Mass Store</span>',
            'SecondaryIn:store': '<span class="badge bg-primary">Simpan</span>',
            'SecondaryIn:massStore': '<span class="badge bg-info text-dark">Mass Store</span>',
            'SecondaryIn:update': '<span class="badge bg-warning text-dark">Update Reject / Replace</span>',
            'TrolleyStocker:storeAllocate': '<span class="badge bg-primary">Alokasi Trolley</span>',
            'TrolleyStocker:storeAllocateThis': '<span class="badge bg-primary">Alokasi Trolley</span>',
            'TrolleyStocker:destroy': '<span class="badge bg-danger">Keluarkan dari Trolley</span>',
            'TrolleyStocker:submitSend': '<span class="badge bg-success">Kirim Trolley</span>',
            'LoadingOut:save_loading_out': '<span class="badge bg-primary">Simpan Loading Out</span>',
        };

        function activityLabel(subjectType, activity) {
            return activityLabels[subjectType + ':' + activity] || orDash(activity);
        }

        function statusLabel(status) {
            if (status === 'success') return '<span class="badge bg-success">success</span>';
            if (status === 'failed') return '<span class="badge bg-danger">failed</span>';
            return orDash(status);
        }

        // Kolom properties yang tidak ditampilkan di blok "Info" detail generik
        const genericSkipKeys = ['status', 'message', 'stockers', 'fail', 'exist'];

        function labelize(key) {
            return String(key).replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
        }

        function esc(value) {
            return $('<div>').text(value === null || value === undefined ? '' : String(value)).html();
        }

        function orDash(value) {
            return (value === null || value === undefined || value === '') ? '-' : esc(value);
        }

        let logsTable = $('#datatable-logs-dc').DataTable({
            processing: true,
            serverSide: true,
            ordering: true,
            pageLength: 25,
            ajax: {
                url: '{{ route('get-logs-dc') }}',
                data: function (d) {
                    d.tanggal_awal = $('#tanggal_awal').val();
                    d.tanggal_akhir = $('#tanggal_akhir').val();
                    d.activity = $('#activity').val();
                    d.stocker = $('#stocker').val();
                },
            },
            columns: [
                { data: 'id', orderable: false, searchable: false, className: 'text-center text-nowrap', render: function (id, type, row) {
                    let html = '<button class="btn btn-sb-secondary btn-sm" onclick="showLogDetail(' + parseInt(id) + ')" title="Detail"><i class="fa fa-search-plus"></i></button>';

                    // Restore hanya untuk log Hapus List DC In
                    if (row.subject_type === 'DCIn' && row.activity === 'destroy') {
                        html += row.restored_at
                            ? ' <span class="badge bg-secondary" title="Di-restore ' + esc(row.restored_at) + '">Restored</span>'
                            : ' <button class="btn btn-primary btn-sm" onclick="restoreLog(' + parseInt(id) + ')" title="Restore ke list DC In"><i class="fa fa-rotate-left"></i></button>';
                    }

                    return html;
                }},
                { data: 'created_at', className: 'text-nowrap', searchable: false, render: function (d) {
                    return d ? formatDateTime(d) : '-';
                }},
                { data: 'user_name', defaultContent: '-' },
                { data: 'subject_type', className: 'text-nowrap', searchable: false, render: function (d) {
                    return esc(subjectLabel[d] || d || '-');
                }},
                { data: 'activity', className: 'text-center', render: function (d, type, row) {
                    return activityLabel(row.subject_type, d);
                }},
                { data: 'status', className: 'text-center', render: function (d) {
                    return statusLabel(d);
                }},
                { data: 'message', render: orDash },
                { data: 'total', className: 'text-end', searchable: false, orderable: false, render: orDash },
                { data: 'rescan_total', className: 'text-end', searchable: false, orderable: false, render: function (d) {
                    return d > 0 ? '<span class="text-danger fw-bold">' + esc(d) + '</span>' : orDash(d);
                }},
                { data: 'saldo_kurang', className: 'text-center', searchable: false, orderable: false, render: function (d, type, row) {
                    if (row.saldo_checked === null || row.saldo_checked === undefined) {
                        return '<span class="text-muted">-</span>';
                    }
                    if (d > 0) {
                        return '<span class="badge bg-warning text-dark">' + esc(d) + ' kombinasi kurang</span>';
                    }
                    return '<span class="badge bg-success">Cukup</span>';
                }},
            ],
            order: [[1, 'desc']],
            language: { processing: '<i class="fa fa-spinner fa-spin"></i> Memuat data...' },
        });

        function reloadLogs() {
            logsTable.ajax.reload();
        }

        function restoreLog(id) {
            Swal.fire({
                title: 'Restore List DC In',
                html: 'Kembalikan stocker dari log ini ke list DC In user asal?<br><small class="text-muted">Stocker yang sedang ada di list DC In / sudah cancel akan dilewati. Tiap log hanya bisa di-restore sekali.</small>',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'RESTORE',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#082149',
            }).then((result) => {
                if (!result.isConfirmed) return;

                Swal.fire({
                    title: 'Please Wait...',
                    html: 'Restore data...',
                    didOpen: () => { Swal.showLoading(); },
                    allowOutsideClick: false,
                });

                $.ajax({
                    type: 'POST',
                    url: '{{ route('restore-logs-dc') }}',
                    data: { _token: '{{ csrf_token() }}', id: id },
                    dataType: 'json',
                    success: function (response) {
                        Swal.fire({
                            icon: response.status == 200 ? 'success' : 'error',
                            title: response.status == 200 ? 'Berhasil' : 'Gagal',
                            html: response.message,
                            confirmButtonColor: '#082149',
                        }).then(() => logsTable.ajax.reload(null, false));
                    },
                    error: function (jqXHR) {
                        let message = (jqXHR.responseJSON && jqXHR.responseJSON.message) ? jqXHR.responseJSON.message : 'Restore gagal.';
                        Swal.fire({ icon: 'error', title: 'Error', html: esc(message) });
                    },
                });
            });
        }

        $('#stocker').on('keyup', function (e) {
            if (e.key === 'Enter') {
                reloadLogs();
            }
        });

        function tableHtml(headers, rows) {
            if (!rows || rows.length === 0) {
                return '<div class="text-muted fst-italic mb-3">Tidak ada data.</div>';
            }

            let html = '<div class="table-responsive mb-3"><table class="table table-bordered table-sm w-100"><thead><tr>';
            headers.forEach(h => html += '<th class="text-nowrap">' + esc(h.label) + '</th>');
            html += '</tr></thead><tbody>';
            rows.forEach(row => {
                html += '<tr>';
                headers.forEach(h => html += '<td class="' + (h.className || '') + '">' + (h.render ? h.render(row) : orDash(row[h.key])) + '</td>');
                html += '</tr>';
            });
            html += '</tbody></table></div>';

            return html;
        }

        // Daftar stocker generik : array string -> satu kolom, array object -> kolom dari gabungan key
        function stockerListHtml(title, list, titleClass) {
            list = list || [];
            let html = '<h6 class="fw-bold ' + (titleClass || 'text-sb') + '">' + esc(title) + ' (' + list.length + ')</h6>';

            let rows = list.map(item => (item !== null && typeof item === 'object') ? item : { id_qr_stocker: item });
            let keys = [];
            rows.forEach(r => Object.keys(r).forEach(k => { if (!keys.includes(k)) keys.push(k); }));

            return html + tableHtml(keys.map(k => ({
                label: k === 'id_qr_stocker' ? 'No. Stocker' : labelize(k),
                key: k,
                className: k === 'id_qr_stocker' ? 'text-nowrap' : '',
                render: r => (r[k] !== null && typeof r[k] === 'object') ? esc(JSON.stringify(r[k])) : orDash(r[k]),
            })), rows);
        }

        function genericDetailHtml(props) {
            let info = Object.keys(props).filter(k => !genericSkipKeys.includes(k) && props[k] !== null && props[k] !== '');
            let html = '';

            if (info.length > 0) {
                html += '<div class="row mb-3">';
                info.forEach(k => {
                    let v = props[k];
                    v = (typeof v === 'object') ? JSON.stringify(v) : (typeof v === 'boolean' ? (v ? 'Ya' : 'Tidak') : v);
                    html += '<div class="col-md-3 mb-2"><small class="text-muted">' + esc(labelize(k)) + '</small><div class="fw-bold text-break">' + orDash(v) + '</div></div>';
                });
                html += '</div>';
            }

            html += stockerListHtml('Stocker', props.stockers);

            if (props.fail && props.fail.length > 0) {
                html += stockerListHtml('Stocker gagal', props.fail, 'text-danger');
            }
            if (props.exist && props.exist.length > 0) {
                html += stockerListHtml('Stocker sudah ada di loading line', props.exist, 'text-warning');
            }

            return html;
        }

        function showLogDetail(id) {
            $('#logDetailBody').html('<div class="text-center py-4"><i class="fa fa-spinner fa-spin"></i> Memuat detail...</div>');
            $('#logDetailModal').modal('show');

            $.ajax({
                url: '{{ route('get-logs-dc-detail') }}',
                data: { id: id },
                dataType: 'json',
                success: function (log) {
                    let html = '<div class="row mb-3">' +
                        '<div class="col-md-3"><small class="text-muted">Waktu</small><div class="fw-bold">' + (log.created_at ? formatDateTime(log.created_at) : '-') + '</div></div>' +
                        '<div class="col-md-3"><small class="text-muted">User</small><div class="fw-bold">' + orDash(log.user_name) + '</div></div>' +
                        '<div class="col-md-3"><small class="text-muted">Aktivitas</small><div>' + esc(subjectLabel[log.subject_type] || log.subject_type || '') + ' ' + activityLabel(log.subject_type, log.activity) + ' ' + statusLabel(log.status) + '</div></div>' +
                        '<div class="col-md-3"><small class="text-muted">Keterangan</small><div class="fw-bold">' + orDash(log.message) + '</div></div>' +
                        '</div>';

                    // Modul selain DC In : tampilkan properties apa adanya
                    if (log.subject_type !== 'DCIn') {
                        $('#logDetailBody').html(html + genericDetailHtml(log.properties || {}));
                        return;
                    }

                    // Stocker yang disimpan / dihapus
                    html += '<h6 class="fw-bold text-sb">' + (log.activity === 'destroy' ? 'Stocker yang dihapus dari list' : 'Stocker yang disimpan') +
                        ' (' + (log.stockers ? log.stockers.length : 0) + ')</h6>';
                    html += tableHtml([
                        { label: 'No. Stocker', key: 'id_qr_stocker', className: 'text-nowrap' },
                        { label: 'Tujuan', key: 'tujuan' },
                        { label: 'Tempat', key: 'tempat' },
                        { label: 'Lokasi', key: 'lokasi' },
                        { label: 'Qty Reject', key: 'qty_reject', className: 'text-end' },
                        { label: 'Qty Replace', key: 'qty_replace', className: 'text-end' },
                        { label: 'Ket', key: 'ket' },
                    ], log.stockers);

                    // Data DC In lama dari stocker rescan
                    if (log.activity === 'store') {
                        html += '<h6 class="fw-bold text-danger">Data DC In lama (stocker rescan) (' + (log.rescan_old ? log.rescan_old.length : 0) + ')</h6>';
                        html += tableHtml([
                            { label: 'No. Stocker', key: 'id_qr_stocker', className: 'text-nowrap' },
                            { label: 'Tgl Trans', key: 'tgl_trans', className: 'text-nowrap' },
                            { label: 'Tujuan', key: 'tujuan' },
                            { label: 'Tempat', key: 'tempat' },
                            { label: 'Lokasi', key: 'lokasi' },
                            { label: 'Qty Awal', key: 'qty_awal', className: 'text-end' },
                            { label: 'Qty Reject', key: 'qty_reject', className: 'text-end' },
                            { label: 'Qty Replace', key: 'qty_replace', className: 'text-end' },
                            { label: 'User', key: 'created_by_username' },
                            { label: 'Created At', key: 'created_at', className: 'text-nowrap' },
                        ], log.rescan_old);

                        // Hasil cek saldo WIP Cutting
                        html += '<h6 class="fw-bold text-sb">Cek Saldo WIP Cutting</h6>';
                        let check = log.wip_cutting_check;
                        if (!check) {
                            html += '<div class="text-muted fst-italic mb-3">Tidak dicek (mode off, semua stocker rescan, atau pengecekan gagal).</div>';
                        } else {
                            html += '<div class="mb-2"><small class="text-muted">' + esc(check.checked) + ' stocker baru dicek dalam ' + esc(check.duration_ms) + ' ms</small></div>';
                            if (!check.insufficient || check.insufficient.length === 0) {
                                html += '<div class="text-success fw-bold mb-3">Saldo cukup untuk semua stocker.</div>';
                            } else {
                                html += tableHtml([
                                    { label: 'WS', key: 'ws', className: 'text-nowrap' },
                                    { label: 'Color', key: 'color' },
                                    { label: 'Size', key: 'size' },
                                    { label: 'Panel', key: 'panel' },
                                    { label: 'Part', key: 'part' },
                                    { label: 'Qty', key: 'qty', className: 'text-end' },
                                    { label: 'Saldo', className: 'text-end', render: r => r.found ? esc(r.saldo) : '<span class="text-danger">tidak ditemukan</span>' },
                                    { label: 'Sisa', key: 'sisa', className: 'text-end text-danger fw-bold' },
                                    { label: 'Stocker', render: r => '<small>' + esc((r.stockers || []).join(', ')) + '</small>' },
                                ], check.insufficient);
                            }
                        }
                    }

                    $('#logDetailBody').html(html);
                },
                error: function (jqXHR) {
                    let message = (jqXHR.responseJSON && jqXHR.responseJSON.message) ? jqXHR.responseJSON.message : 'Gagal memuat detail log.';
                    $('#logDetailBody').html('<div class="text-danger text-center py-4">' + esc(message) + '</div>');
                },
            });
        }
    </script>
@endsection
