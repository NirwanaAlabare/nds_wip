@extends('layouts.index')

@section('custom-link')
    <!-- DataTables -->
    <link rel="stylesheet" href="{{ asset('plugins/datatables-bs4/css/dataTables.bootstrap4.min.css') }}">

    <style type="text/css">
        #datatable {
            font-size: 0.8rem;
        }
        #datatable td {
            vertical-align: top;
        }
        .log-changes {
            min-width: 260px;
            white-space: normal;
            word-break: break-word;
        }
        .log-changes.collapsed .log-change:nth-child(n+6),
        .log-changes.collapsed .log-change.old-unknown {
            display: none;
        }
    </style>
@endsection

@section('content')
    <div class="d-flex justify-content-between mb-3">
        <h5 class="fw-bold text-sb"><i class="fa-solid fa-clock-rotate-left"></i> Log Aktivitas Stocker</h5>
        <a href="{{ route('stocker-tools') }}" class="btn btn-primary btn-sm px-1 py-1"><i class="fas fa-reply"></i> Kembali ke Tools</a>
    </div>

    <div class="card card-sb mb-3">
        <div class="card-header">
            <h5 class="card-title fw-bold">Filter</h5>
        </div>
        <div class="card-body">
            <form id="filter-form">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">ID Stocker</label>
                        <textarea class="form-control h-100" id="stocker" rows="4" placeholder="STK-123456 (bisa lebih dari satu, pisahkan dengan enter / koma)"></textarea>
                    </div>
                    <div class="col-md-8">
                        <div class="row align-items-end g-3">
                            <div class="col-md-6">
                                <label class="form-label">Dari</label>
                                <input type="date" class="form-control" id="date_from" value="{{ date('Y-m-d', strtotime('-6 days')) }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Sampai</label>
                                <input type="date" class="form-control" id="date_to" value="{{ date('Y-m-d') }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Activity</label>
                                <select class="form-control" id="activity">
                                    <option value="">Semua</option>
                                    @foreach ($activities as $activity)
                                        <option value="{{ $activity }}">{{ $activity }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">User</label>
                                <input type="text" class="form-control" id="user" placeholder="Username...">
                            </div>
                            <div class="col-md-4 d-flex align-items-end gap-2">
                                <button type="submit" class="btn btn-sb flex-fill"><i class="fa fa-search"></i> Cari</button>
                                <button type="button" class="btn btn-success flex-fill" onclick="exportLog()"><i class="fa fa-file-excel"></i> Export</button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
            <small class="text-muted d-block mt-2">
                Jika ID Stocker diisi, seluruh riwayatnya ditampilkan tanpa batas tanggal. Tanpa ID Stocker, rentang tanggal maksimal {{ $maxRangeDays }} hari.<br>
                Pembuatan stocker saat print, serta perubahan / penghapusan massal, tidak tercatat di log ini. Untuk reset stocker, lihat <a href="{{ route('reset-stocker-form-log') }}">Log Reset Stocker</a>.
            </small>
        </div>
    </div>

    <div class="card card-sb">
        <div class="card-header">
            <h5 class="card-title fw-bold mb-0">Riwayat Perubahan</h5>
        </div>
        <div class="card-body">
            <div class="alert alert-warning py-2 d-none" id="not-found"></div>
            <div class="table-responsive">
                <table class="table table-bordered table-hover table-sm w-100" id="datatable">
                    <thead>
                        <tr class="text-center">
                            <th>Waktu</th>
                            <th>Activity</th>
                            <th>ID Stocker</th>
                            <th>No. Form</th>
                            <th>WS</th>
                            <th>Color</th>
                            <th>Size</th>
                            <th>Panel / Part</th>
                            <th>Group</th>
                            <th>Perubahan</th>
                            <th>Route</th>
                            <th>User</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@section('custom-script')
    <!-- DataTables  & Plugins -->
    <script src="{{ asset('plugins/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables-bs4/js/dataTables.bootstrap4.min.js') }}"></script>

    <script>
        const ACTIVITY_BADGE = { created: 'bg-success', updated: 'bg-primary', deleted: 'bg-danger' };

        function esc(value) {
            return $('<div>').text(value === null || value === undefined || value === '' ? '-' : value).html();
        }

        function filterData() {
            return {
                _token: '{{ csrf_token() }}',
                stocker: $('#stocker').val(),
                date_from: $('#date_from').val(),
                date_to: $('#date_to').val(),
                activity: $('#activity').val(),
                user: $('#user').val(),
            };
        }

        // Pesan dari response error (400 : message, 422 : errors validasi)
        function errorMessage(res) {
            if (res && res.errors) {
                return Object.values(res.errors).flat().join(' ');
            }
            return (res && res.message) || 'Terjadi kesalahan.';
        }

        function renderChanges(changes, type, row) {
            if (!changes.length) {
                return '<span class="text-muted">Tidak ada nilai yang berubah</span>';
            }

            const lines = changes.map(function (change) {
                const old = change.old_unknown ? '<i>(nilai lama tidak tercatat)</i>' : esc(change.old);
                const value = row.activity === 'updated'
                    ? `<span class="text-muted">${old}</span> &rarr; <span class="text-primary">${esc(change.new)}</span>`
                    : esc(change.new);
                return `<div class="log-change ${change.old_unknown ? 'old-unknown' : ''}"><b>${esc(change.field)}</b>: ${value}</div>`;
            }).join('');

            // Kolom yang nilai lamanya tidak tercatat belum tentu berubah, jadi disembunyikan dulu
            const known = changes.filter((change) => !change.old_unknown).length;
            const note = known ? '' : '<span class="text-muted">Nilai lama tidak tercatat</span><br>';
            const toggle = known > 5 || known < changes.length
                ? `<a href="#" class="btn-toggle-changes" data-total="${changes.length}">Lihat semua (${changes.length})</a>`
                : '';

            return `<div class="log-changes collapsed">${lines}</div>${note}${toggle}`;
        }

        const table = $('#datatable').DataTable({
            processing: true,
            serverSide: true,
            searching: false,
            ordering: false,
            pageLength: 25,
            lengthMenu: [10, 25, 50, 100],
            ajax: {
                url: "{{ route('stocker-activity-log-list') }}",
                type: 'POST',
                data: function (d) {
                    // Kolom bawaan DataTables tidak dipakai di server
                    return Object.assign({ draw: d.draw, start: d.start, length: d.length }, filterData());
                },
                dataSrc: function (json) {
                    const missing = json.not_found || [];
                    $('#not-found')
                        .toggleClass('d-none', missing.length < 1)
                        .text('Tidak ditemukan di data stocker : ' + missing.join(', ') + '. Jika stocker sudah terhapus, persempit rentang tanggal (maks. {{ $maxDeletedLookupDays }} hari) di sekitar waktu perubahannya.');
                    return json.data;
                },
                error: function (jqXHR) {
                    $('#datatable_processing').hide();
                    Swal.fire({ icon: 'error', title: 'Gagal', text: errorMessage(jqXHR.responseJSON) });
                },
            },
            columns: [
                { data: 'created_at', className: 'text-nowrap', render: esc },
                { data: 'activity', className: 'text-center', render: (data) => `<span class="badge ${ACTIVITY_BADGE[data] || 'bg-secondary'}">${esc(data)}</span>` },
                { data: 'id_qr_stocker', className: 'text-nowrap', render: (data, type, row) => data ? esc(data) : 'ID ' + esc(row.subject_id) },
                { data: 'no_form', className: 'text-nowrap', render: esc },
                { data: 'ws', className: 'text-nowrap', render: esc },
                { data: 'color', render: esc },
                { data: 'size', render: esc },
                { data: 'panel', render: (data, type, row) => `${esc(data)}<br><small class="text-muted">${esc(row.part)}</small>` },
                { data: 'group', className: 'text-center', render: esc },
                { data: 'changes', render: renderChanges },
                { data: 'route', render: esc },
                { data: 'user', className: 'text-nowrap', render: esc },
            ],
            language: { emptyTable: 'Tidak ada log pada filter ini' },
        });

        $('#filter-form').on('submit', function (e) {
            e.preventDefault();
            table.ajax.reload();
        });

        $('#datatable').on('click', '.btn-toggle-changes', function (e) {
            e.preventDefault();
            const collapsed = $(this).siblings('.log-changes').toggleClass('collapsed').hasClass('collapsed');
            $(this).text(collapsed ? `Lihat semua (${$(this).data('total')})` : 'Sembunyikan');
        });

        function exportLog() {
            Swal.fire({ title: 'Please Wait...', html: 'Exporting Data...', didOpen: () => { Swal.showLoading(); }, allowOutsideClick: false });

            $.ajax({
                url: "{{ route('stocker-activity-log-export') }}",
                type: 'POST',
                data: filterData(),
                xhrFields: { responseType: 'blob' },
                success: function (blob) {
                    Swal.close();
                    const link = document.createElement('a');
                    link.href = window.URL.createObjectURL(blob);
                    link.download = 'Log_Aktivitas_Stocker.xlsx';
                    link.click();
                    window.URL.revokeObjectURL(link.href);
                },
                error: async function (jqXHR) {
                    // Response error ikut berbentuk blob
                    let res = null;
                    try { res = JSON.parse(await jqXHR.response.text()); } catch (e) {}
                    Swal.fire({ icon: 'error', title: 'Gagal Export', text: errorMessage(res) });
                },
            });
        }
    </script>
@endsection
