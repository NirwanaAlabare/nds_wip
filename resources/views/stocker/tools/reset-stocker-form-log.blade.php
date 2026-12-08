@extends('layouts.index')

@section('custom-link')
    <!-- DataTables -->
    <link rel="stylesheet" href="{{ asset('plugins/datatables-bs4/css/dataTables.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('plugins/datatables-responsive/css/responsive.bootstrap4.min.css') }}">

    <style type="text/css">
        #datatable {
            font-size: 0.8rem;
        }
        #datatable td {
            vertical-align: top;
        }
        .log-stocker-list {
            max-width: 260px;
            white-space: normal;
        }
        .log-rows-wrapper {
            max-height: 320px;
            overflow: auto;
        }
        .log-rows {
            font-size: 0.75rem;
        }
        .log-rows th,
        .log-rows td {
            white-space: nowrap;
            vertical-align: middle;
        }
        .log-rows td {
            background: #fff;
        }
        /* header (judul + baris filter) tetap di atas saat di-scroll */
        .log-rows thead {
            position: sticky;
            top: 0;
            z-index: 3;
        }
        .log-rows thead th {
            background: #f8f9fa;
        }
        .log-rows thead tr.log-filter th {
            padding: 0.2rem;
        }
        .log-rows thead tr.log-filter input,
        .log-rows thead tr.log-filter select {
            font-size: 0.7rem;
            padding: 0.1rem 0.3rem;
            height: auto;
            min-width: 70px;
        }

        /* filter thead tabel riwayat */
        #datatable thead tr.filters th {
            padding: 0.2rem;
        }
        #datatable thead tr.filters input {
            font-size: 0.75rem;
            padding: 0.1rem 0.3rem;
            height: auto;
        }

        /* Kolom pilih (checkbox + status) dalam satu kolom, tetap terlihat saat tabel digeser ke samping */
        .log-rows .log-col-select {
            position: sticky;
            left: 0;
            z-index: 1;
            min-width: 150px;
            box-shadow: inset -1px 0 0 #dee2e6;
        }
        .log-rows thead .log-col-select {
            z-index: 3;
        }
        /* nonaktifkan padding-left 1.5rem bawaan AdminLTE (.card-body.p-0 .table ... :first-of-type) */
        .card-body.p-0.log-rows-wrapper .table.log-rows thead > tr > th.log-col-select,
        .card-body.p-0.log-rows-wrapper .table.log-rows tbody > tr > td.log-col-select {
            padding-left: 0.25rem;
        }
        .log-rows .log-select {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .log-rows .log-select-box {
            flex: 0 0 16px;
            width: 16px;
            text-align: center;
        }

        /* Checkbox native (tanpa .form-check-input, supaya tidak bentrok dengan CSS AdminLTE/BS4) */
        .log-rows .log-select-box input[type="checkbox"] {
            display: block;
            margin: 0;
            width: 16px;
            height: 16px;
            accent-color: #082149;
            cursor: pointer;
        }
        .log-rows .log-select-box .log-lock {
            color: #adb5bd;
            font-size: 0.7rem;
        }
        .log-rows .log-select select {
            flex: 1 1 auto;
        }

        .log-rows tbody tr.log-row-selectable {
            cursor: pointer;
        }
        .log-rows tbody tr.log-row-selectable:hover td {
            background: #eef4ff;
        }
        .log-rows tbody tr.log-row-checked td {
            background: #dbe7ff;
        }
        .log-rows tr.log-row-exists td {
            color: #6c757d;
            background: #f1f3f5;
        }
    </style>
@endsection

@section('content')
    <div class="d-flex justify-content-between mb-3">
        <h5 class="fw-bold text-sb"><i class="fa-solid fa-clock-rotate-left"></i> Log Reset Stocker</h5>
        <a href="{{ route('stocker-tools') }}" class="btn btn-primary btn-sm px-1 py-1"><i class="fas fa-reply"></i> Kembali ke Tools</a>
    </div>

    <div class="card card-sb mb-3">
        <div class="card-header">
            <h5 class="card-title fw-bold">Filter</h5>
        </div>
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label">Dari</label>
                    <input type="date" class="form-control" id="date_from" value="{{ date('Y-m-d', strtotime('-30 days')) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Sampai</label>
                    <input type="date" class="form-control" id="date_to" value="{{ date('Y-m-d') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Cari</label>
                    <input type="text" class="form-control" id="search" placeholder="ID stocker, no. form, WS, user...">
                </div>
                <div class="col-md-2">
                    <button class="btn btn-sb w-100" onclick="loadData()">
                        <i class="fa fa-search"></i> Cari
                    </button>
                </div>
            </div>
            <small class="text-muted d-block mt-2">
                Sumber : log Reset Stocker Form &amp; Reset Stocker by ID (storage/logs/resetStockerForm). Log disimpan per hari dan dihapus otomatis setelah 30 file.
            </small>
        </div>
    </div>

    <div class="card card-sb">
        <div class="card-header">
            <div class="d-flex justify-content-between">
                <h5 class="card-title fw-bold mb-0">Riwayat Reset</h5>
                <span class="badge bg-sb-secondary" id="total-badge">0 data</span>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover table-sm w-100" id="datatable">
                    <thead>
                        <tr class="text-center">
                            <th>Waktu</th>
                            <th>User</th>
                            <th>Form</th>
                            <th>WS</th>
                            <th>Color</th>
                            <th>Panel</th>
                            <th>Size</th>
                            <th>Stocker</th>
                            <th>Data Terhapus</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Detail Log -->
    <div class="modal fade" id="detailLogModal" tabindex="-1" aria-labelledby="detailLogModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-sb">
                    <h1 class="modal-title fs-5" id="detailLogModalLabel">Detail Log Reset Stocker</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info py-2 small mb-3">
                        Pilih baris yang akan dikembalikan, lalu klik <b>Restore Terpilih</b>. Data di-insert dengan <b>ID aslinya</b> supaya relasi antar tabel tetap tersambung.
                        Baris yang sudah ada di database (ID / ID QR sudah dipakai) tidak bisa dipilih.
                    </div>
                    <div class="row g-2 align-items-end mb-3">
                        <div class="col-md-3">
                            <label class="form-label small mb-1">Created At Dari</label>
                            <input type="date" class="form-control form-control-sm" id="detail_date_from" onchange="applyDetailFilters()">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small mb-1">Created At Sampai</label>
                            <input type="date" class="form-control form-control-sm" id="detail_date_to" onchange="applyDetailFilters()">
                        </div>
                        <div class="col-md-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary w-100" onclick="resetDetailFilters()"><i class="fa fa-eraser"></i> Reset Filter</button>
                        </div>
                        <div class="col-md-4 text-md-end">
                            <small class="text-muted">Baris yang tersembunyi oleh filter otomatis tidak dipilih.</small>
                        </div>
                    </div>
                    <div id="detail-log-content"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><i class="fa fa-times"></i> Tutup</button>
                    <button type="button" class="btn btn-sb" id="restore-selected-button" onclick="restoreSelected()" disabled>
                        <i class="fa fa-rotate-left"></i> Restore Terpilih (<span id="restore-selected-count">0</span>)
                    </button>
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

    <script>
        function escapeHtml(value) {
            return String(value ?? '').replace(/[&<>"']/g, (char) => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;',
            })[char]);
        }

        function listText(values) {
            return values && values.length ? values.map(escapeHtml).join('<br>') : '-';
        }

        // filter thead tabel riwayat (kecuali kolom Aksi)
        $('#datatable thead tr').first().clone(false).addClass('filters').appendTo('#datatable thead');
        $('#datatable thead tr.filters th').each(function (index, th) {
            let last = index == $('#datatable thead tr.filters th').length - 1;
            $(th).removeClass('sorting sorting_asc sorting_desc').html(last ? '' : '<input type="text" class="form-control form-control-sm" placeholder="' + escapeHtml($(th).text().trim()) + '">');
        });

        var table = $('#datatable').DataTable({
            data: [],
            order: [[0, 'desc']],
            pageLength: 25,
            orderCellsTop: true,
            columns: [
                { data: 'waktu', className: 'text-nowrap' },
                { data: 'user', render: (data) => escapeHtml(data) },
                { data: 'forms', className: 'text-nowrap', render: (data) => listText(data) },
                { data: 'ws', className: 'text-nowrap', render: (data) => listText(data) },
                { data: 'color', render: (data) => listText(data) },
                { data: 'panel', render: (data) => listText(data) },
                { data: 'size', render: (data) => data && data.length ? data.map(escapeHtml).join(', ') : '-' },
                {
                    data: 'stockers',
                    className: 'log-stocker-list',
                    render: function (data, type) {
                        if (type !== 'display') {
                            return (data || []).join(' ');
                        }

                        if (!data || !data.length) {
                            return '-';
                        }

                        let shown = data.slice(0, 5).map(escapeHtml).join(', ');
                        return '<b>' + data.length + ' stocker</b><br>' + shown + (data.length > 5 ? ', <span class="text-muted">+' + (data.length - 5) + ' lainnya</span>' : '');
                    }
                },
                {
                    data: 'counts',
                    render: function (data) {
                        if (!data || !data.length) {
                            return '<span class="text-muted">Tidak ada data</span>';
                        }

                        return data.map((item) => '<span class="badge bg-sb-secondary me-1 mb-1">' + escapeHtml(item.label) + ' : ' + item.count + '</span>').join('');
                    }
                },
                {
                    data: null,
                    orderable: false,
                    className: 'text-center',
                    render: function (data) {
                        return '<button type="button" class="btn btn-sb btn-sm" onclick="showDetail(\'' + data.file_date + '\', ' + data.offset + ')"><i class="fa fa-eye"></i></button>';
                    }
                },
            ],
        });

        $('#datatable thead tr.filters').on('keyup change', 'input', function () {
            let index = $(this).closest('th').index();
            if (table.column(index).search() !== this.value) {
                table.column(index).search(this.value).draw();
            }
        });

        function loadData() {
            document.getElementById("loading").classList.remove("d-none");

            $.ajax({
                url: '{{ route('reset-stocker-form-log-list') }}',
                type: 'get',
                dataType: 'json',
                data: {
                    date_from: $('#date_from').val(),
                    date_to: $('#date_to').val(),
                    search: $('#search').val(),
                },
                success: function (res) {
                    document.getElementById("loading").classList.add("d-none");

                    table.clear().rows.add(res.data || []).draw();
                    $('#total-badge').text((res.data || []).length + ' data');
                },
                error: function (jqXHR) {
                    document.getElementById("loading").classList.add("d-none");

                    let message = jqXHR.responseJSON && jqXHR.responseJSON.message ? jqXHR.responseJSON.message : 'Gagal memuat log.';
                    Swal.fire({ icon: 'error', title: 'Gagal', html: message });
                }
            });
        }

        // detail yang sedang dibuka
        var currentDetail = null;

        function showDetail(fileDate, offset) {
            document.getElementById("loading").classList.remove("d-none");

            $.ajax({
                url: '{{ route('reset-stocker-form-log-detail') }}',
                type: 'get',
                dataType: 'json',
                data: {
                    file_date: fileDate,
                    offset: offset,
                },
                success: function (res) {
                    document.getElementById("loading").classList.add("d-none");

                    // buka log lain: filter tanggal dikosongkan (reload setelah restore tetap pakai filter yang sama)
                    if (!currentDetail || currentDetail.file_date != fileDate || currentDetail.offset != offset) {
                        $('#detail_date_from, #detail_date_to').val('');
                    }

                    currentDetail = { file_date: fileDate, offset: offset };
                    renderDetail(res);
                    $('#detailLogModal').modal('show');
                },
                error: function (jqXHR) {
                    document.getElementById("loading").classList.add("d-none");

                    let message = jqXHR.responseJSON && jqXHR.responseJSON.message ? jqXHR.responseJSON.message : 'Gagal memuat detail log.';
                    Swal.fire({ icon: 'error', title: 'Gagal', html: message });
                }
            });
        }

        function renderDetail(res) {
            let html = '<p class="mb-3"><b>' + escapeHtml(res.waktu) + '</b> &middot; ' + escapeHtml(res.user) + '</p>';

            if (!res.collections.length) {
                html += '<p class="text-muted">Tidak ada data yang terhapus pada reset ini.</p>';
            }

            res.collections.forEach((collection) => {
                let restorableRows = collection.restorable ? collection.rows.filter((row) => !row.exists).length : 0;

                html += '<div class="card mb-3">' +
                    '<div class="card-header d-flex justify-content-between align-items-center py-2">' +
                        '<span><b>' + escapeHtml(collection.label) + '</b>' +
                        (collection.table ? ' <small class="text-muted">(' + escapeHtml(collection.table) + ')</small>' : '') +
                        ' &middot; <span class="log-visible-count" data-total="' + collection.rows.length + '">' + collection.rows.length + ' baris</span>' +
                        (collection.rows.length - restorableRows > 0 && collection.restorable ? ' <span class="badge bg-secondary">' + (collection.rows.length - restorableRows) + ' sudah ada</span>' : '') +
                        (!collection.restorable ? ' <span class="badge bg-warning text-dark">Tabel tidak dikenali, tidak bisa di-restore</span>' : '') +
                        '</span>' +
                    '</div>' +
                    '<div class="card-body p-0 log-rows-wrapper">' +
                        '<table class="table table-bordered table-sm mb-0 log-rows">' +
                            '<thead><tr>' +
                                '<th class="log-col-select"><div class="log-select">' +
                                    '<span class="log-select-box">' + (restorableRows > 0 ? '<input type="checkbox" class="log-check-all" data-collection="' + collection.index + '" title="Pilih semua">' : '') + '</span>' +
                                    '<span>Status</span>' +
                                '</div></th>' +
                                collection.columns.map((column) => '<th>' + escapeHtml(column) + '</th>').join('') +
                            '</tr>' +
                            '<tr class="log-filter">' +
                                '<th class="log-col-select"><div class="log-select">' +
                                    '<span class="log-select-box"></span>' +
                                    '<select class="form-select form-select-sm log-filter-status">' +
                                        '<option value="">Semua</option>' +
                                        '<option value="deleted">Terhapus</option>' +
                                        '<option value="exists">Sudah ada</option>' +
                                    '</select>' +
                                '</div></th>' +
                                collection.columns.map((column, i) => '<th><input type="text" class="form-control form-control-sm log-filter-column" data-column="' + i + '" placeholder="' + escapeHtml(column) + '"></th>').join('') +
                            '</tr></thead>' +
                            '<tbody>' +
                                collection.rows.map((row) => {
                                    let disabled = !collection.restorable || row.exists;

                                    let createdAt = row.data.created_at ? String(row.data.created_at).substring(0, 10) : '';

                                    return '<tr class="' + (row.exists ? 'log-row-exists' : (disabled ? '' : 'log-row-selectable')) + '" data-status="' + (row.exists ? 'exists' : 'deleted') + '" data-created="' + escapeHtml(createdAt) + '">' +
                                        '<td class="log-col-select"><div class="log-select">' +
                                            '<span class="log-select-box">' + (disabled ?
                                                '<i class="fa fa-lock log-lock" title="' + escapeHtml(row.exists || 'Tidak bisa di-restore') + '"></i>' :
                                                '<input type="checkbox" class="log-check" data-collection="' + collection.index + '" value="' + row.row + '">') +
                                            '</span>' +
                                            (row.exists ? '<span class="badge bg-secondary">' + escapeHtml(row.exists) + '</span>' : '<span class="badge bg-success">Terhapus</span>') +
                                        '</div></td>' +
                                        collection.columns.map((column) => {
                                            let value = row.data[column];
                                            return '<td>' + (value === null || value === undefined ? '<span class="text-muted">NULL</span>' : escapeHtml(value)) + '</td>';
                                        }).join('') +
                                    '</tr>';
                                }).join('') +
                            '</tbody>' +
                        '</table>' +
                    '</div>' +
                '</div>';
            });

            $('#detail-log-content').html(html);
            applyDetailFilters();
        }

        // -Filter detail: tanggal created_at (semua tabel) + filter thead per tabel-
        $(document).on('keyup change', '.log-filter-column, .log-filter-status', function () {
            applyDetailFilters();
        });

        function resetDetailFilters() {
            $('#detail_date_from, #detail_date_to').val('');
            $('.log-filter-column, .log-filter-status').val('');
            applyDetailFilters();
        }

        function applyDetailFilters() {
            let dateFrom = $('#detail_date_from').val();
            let dateTo = $('#detail_date_to').val();

            $('#detail-log-content table.log-rows').each(function () {
                let tableElement = $(this);
                let status = tableElement.find('.log-filter-status').val();
                let columnFilters = [];
                tableElement.find('.log-filter-column').each(function () {
                    let value = this.value.trim().toLowerCase();
                    if (value) {
                        columnFilters.push({ column: $(this).data('column'), value: value });
                    }
                });

                let visible = 0;
                tableElement.find('tbody tr').each(function () {
                    let row = $(this);
                    let created = row.data('created') || '';
                    let show = (!status || row.data('status') == status) &&
                        (!dateFrom || (created && created >= dateFrom)) &&
                        (!dateTo || (created && created <= dateTo));

                    if (show && columnFilters.length) {
                        let cells = row.children('td');
                        // kolom pertama: pilih (checkbox + status)
                        show = columnFilters.every((filter) => cells.eq(filter.column + 1).text().toLowerCase().includes(filter.value));
                    }

                    row.toggleClass('d-none', !show);

                    // baris tersembunyi tidak ikut dipilih
                    if (!show) {
                        row.find('.log-check').prop('checked', false);
                        row.removeClass('log-row-checked');
                    } else {
                        visible++;
                    }
                });

                let counter = tableElement.closest('.card').find('.log-visible-count');
                let total = counter.data('total');
                counter.text(visible == total ? total + ' baris' : 'tampil ' + visible + ' dari ' + total + ' baris');
            });

            syncCheckAll();
            updateSelectedCount();
        }

        // status checkbox "pilih semua" mengikuti baris yang tampil
        function syncCheckAll() {
            $('.log-check-all').each(function () {
                let checks = $('.log-check[data-collection="' + $(this).data('collection') + '"]').filter(function () {
                    return !$(this).closest('tr').hasClass('d-none');
                });
                $(this).prop('checked', checks.length > 0 && checks.filter(':checked').length == checks.length);
                $(this).prop('disabled', checks.length < 1);
            });
        }

        // pilih semua per tabel (hanya baris yang tampil)
        $(document).on('change', '.log-check-all', function () {
            let checked = this.checked;
            $('.log-check[data-collection="' + $(this).data('collection') + '"]').each(function () {
                let row = $(this).closest('tr');
                if (!row.hasClass('d-none')) {
                    $(this).prop('checked', checked);
                    row.toggleClass('log-row-checked', checked);
                }
            });
            updateSelectedCount();
        });

        // klik di mana saja pada baris ikut mencentang
        $(document).on('click', '.log-rows tbody tr.log-row-selectable', function (event) {
            if ($(event.target).is('.log-check')) {
                return;
            }

            let check = $(this).find('.log-check');
            check.prop('checked', !check.prop('checked')).trigger('change');
        });

        $(document).on('change', '.log-check', function () {
            $(this).closest('tr').toggleClass('log-row-checked', this.checked);

            syncCheckAll();
            updateSelectedCount();
        });

        function updateSelectedCount() {
            let count = $('.log-check:checked').length;
            $('#restore-selected-count').text(count);
            $('#restore-selected-button').prop('disabled', count < 1);
        }

        function restoreSelected() {
            if (!currentDetail) {
                return;
            }

            let selections = {};
            let summary = {};
            $('.log-check:checked').each(function () {
                let collection = $(this).data('collection');
                (selections[collection] = selections[collection] || []).push(parseInt(this.value));

                let label = $(this).closest('.card').find('.card-header b').first().text();
                summary[label] = (summary[label] || 0) + 1;
            });

            if (Object.keys(selections).length < 1) {
                return;
            }

            Swal.fire({
                icon: 'warning',
                title: 'Restore data?',
                html: 'Data berikut akan dikembalikan ke database :<br><br>' +
                    Object.keys(summary).map((label) => '<b>' + escapeHtml(label) + '</b> : ' + summary[label] + ' baris').join('<br>'),
                showCancelButton: true,
                confirmButtonText: 'Restore',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#082149',
            }).then((result) => {
                if (!result.isConfirmed) {
                    return;
                }

                document.getElementById("loading").classList.remove("d-none");

                $.ajax({
                    url: '{{ route('reset-stocker-form-log-restore') }}',
                    type: 'post',
                    dataType: 'json',
                    data: {
                        _token: '{{ csrf_token() }}',
                        file_date: currentDetail.file_date,
                        offset: currentDetail.offset,
                        selections: selections,
                    },
                    success: function (res) {
                        document.getElementById("loading").classList.add("d-none");

                        Swal.fire({ icon: 'success', title: 'Restore selesai', html: res.message }).then(() => {
                            // muat ulang status baris
                            showDetail(currentDetail.file_date, currentDetail.offset);
                        });
                    },
                    error: function (jqXHR) {
                        document.getElementById("loading").classList.add("d-none");

                        let message = jqXHR.responseJSON && jqXHR.responseJSON.message ? jqXHR.responseJSON.message : 'Restore gagal.';
                        Swal.fire({ icon: 'error', title: 'Gagal', html: message });
                    }
                });
            });
        }

        document.getElementById('search').addEventListener('keyup', (event) => {
            if (event.keyCode === 13) {
                loadData();
            }
        });

        $(document).ready(function () {
            loadData();
        });
    </script>
@endsection
