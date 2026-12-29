@extends('layouts.index')

@section('custom-link')
    <link rel="stylesheet" href="{{ asset('plugins/datatables-bs4/css/dataTables.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('plugins/datatables-responsive/css/responsive.bootstrap4.min.css') }}">
@endsection

@section('content')
    <div class="d-flex justify-content-between mb-3">
        <h5 class="fw-bold text-sb"><i class="fa-solid fa-clock-rotate-left"></i> Log Update Part Secondary</h5>
        <a href="{{ route('stocker-tools') }}" class="btn btn-primary btn-sm px-1 py-1"><i class="fas fa-reply"></i> Kembali ke Tools</a>
    </div>

    <div class="card card-sb">
        <div class="card-header">
            <h5 class="card-title fw-bold mb-0">Riwayat Update</h5>
        </div>
        <div class="card-body">
            <div class="row align-items-end g-2 mb-3">
                <div class="col-md-3">
                    <label class="form-label">Dari</label>
                    <input type="date" class="form-control" id="date_from" value="{{ date('Y-m-d', strtotime('-7 days')) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Sampai</label>
                    <input type="date" class="form-control" id="date_to" value="{{ date('Y-m-d') }}">
                </div>
                <div class="col-md-2">
                    <button class="btn btn-sb w-100" onclick="logTable.ajax.reload()"><i class="fa fa-search"></i> Cari</button>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-bordered table-hover table-sm w-100" id="datatable">
                    <thead>
                        <tr>
                            <th>Detail</th>
                            <th>Waktu</th>
                            <th>User</th>
                            <th>Kode Part</th>
                            <th>No. WS</th>
                            <th>Panel</th>
                            <th>Part</th>
                            <th>Secondary Sebelum</th>
                            <th>Secondary Sesudah</th>
                            <th>Transaksi Terhapus</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal fade" id="logDetailModal" tabindex="-1" aria-labelledby="logDetailModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-sb">
                    <h1 class="modal-title fs-5" id="logDetailModalLabel">Detail Log Update Part Secondary</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="logDetailBody"></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                    <button type="button" class="btn btn-sb d-none" id="btnRestore"><i class="fa fa-rotate-left"></i> Restore Transaksi</button>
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
        const partFields = {
            nama_part: 'Part',
            tujuan: 'Tujuan',
            secondary: 'Secondary',
            cons: 'Cons',
            part_status: 'Status Part',
            notes: 'Notes',
        };

        let detailLogId = null;

        function esc(value) {
            return (value === null || value === undefined || value === '') ? '-' : $('<div>').text(value).html();
        }

        function tableHtml(headers, rows) {
            return '<div class="table-responsive mb-3"><table class="table table-bordered table-sm w-100"><thead><tr>'
                + headers.map(header => '<th class="text-nowrap">' + esc(header) + '</th>').join('')
                + '</tr></thead><tbody>'
                + rows.map(row => '<tr>' + row.map(cell => '<td>' + esc(cell) + '</td>').join('') + '</tr>').join('')
                + '</tbody></table></div>';
        }

        // Nilai teks sudah di-escape oleh server (DataTables)
        const logTable = $('#datatable').DataTable({
            processing: true,
            serverSide: true,
            pageLength: 25,
            order: [[1, 'desc']],
            ajax: {
                url: '{{ route('update-part-secondary-log-list') }}',
                data: function (d) {
                    d.date_from = $('#date_from').val();
                    d.date_to = $('#date_to').val();
                },
            },
            columns: [
                { data: 'id', name: 'l.id', orderable: false, searchable: false, className: 'text-center text-nowrap', render: function (id, type, row) {
                    return '<button class="btn btn-sb-secondary btn-sm" onclick="showDetail(' + parseInt(id) + ')"><i class="fa fa-search-plus"></i></button>'
                        + (row.restored_at ? ' <span class="badge bg-secondary">Restored</span>' : '');
                }},
                { data: 'created_at', name: 'l.created_at', searchable: false, className: 'text-nowrap' },
                { data: 'user_name', name: 'user_name', orderable: false, defaultContent: '-' },
                { data: 'kode', name: 'part.kode', defaultContent: '-' },
                { data: 'act_costing_ws', name: 'part.act_costing_ws', defaultContent: '-' },
                { data: 'panel', name: 'part.panel', defaultContent: '-' },
                { data: 'nama_part', name: 'master_part.nama_part', defaultContent: '-', render: function (data, type, row) {
                    return (data || '-') + (row.activity === 'updatePartSecondaryComplement' ? ' <span class="badge bg-info text-dark">Complement</span>' : '');
                }},
                { data: 'sebelum', orderable: false, searchable: false },
                { data: 'sesudah', orderable: false, searchable: false },
                { data: 'total_deleted', orderable: false, searchable: false, className: 'text-end', render: function (data) {
                    return data > 0 ? '<span class="text-danger fw-bold">' + data + '</span>' : data;
                }},
            ],
        });

        function showDetail(id) {
            $.get('{{ route('update-part-secondary-log-detail') }}', { id: id }).done(function (res) {
                detailLogId = res.id;

                let html = tableHtml(['', 'Sebelum', 'Sesudah'], Object.keys(partFields).map(field => [partFields[field], res.before[field], res.after[field]]));

                res.deleted.forEach(function (item) {
                    const columns = Object.keys(item.rows[0]);
                    html += '<h6 class="fw-bold text-danger">Terhapus : ' + esc(item.label) + ' (' + item.rows.length + ')</h6>'
                        + tableHtml(columns, item.rows.map(row => columns.map(column => row[column])));
                });

                if (res.restored_at) {
                    html += '<div class="text-muted">Di-restore pada ' + esc(res.restored_at) + ' oleh ' + esc(res.restored_by) + '</div>';
                }

                $('#logDetailBody').html(html);
                $('#btnRestore').toggleClass('d-none', !res.deleted.length || !!res.restored_at);
                $('#logDetailModal').modal('show');
            }).fail(showError);
        }

        function showError(xhr) {
            Swal.fire({ icon: 'error', title: 'Gagal', text: xhr.responseJSON?.message ?? 'Terjadi kesalahan' });
        }

        $('#btnRestore').on('click', function () {
            Swal.fire({
                icon: 'question',
                title: 'Restore Transaksi',
                html: 'Kembalikan transaksi yang terhapus pada log ini?<br><small class="text-muted">Stocker yang sudah di-scan lagi atau sudah cancel akan dilewati.</small>',
                showCancelButton: true,
                confirmButtonText: 'Restore',
                cancelButtonText: 'Batal',
            }).then(function (result) {
                if (!result.isConfirmed) return;

                $('#btnRestore').prop('disabled', true);

                $.post('{{ route('update-part-secondary-log-restore') }}', { _token: '{{ csrf_token() }}', id: detailLogId }).done(function (res) {
                    if (res.status == 200) {
                        $('#logDetailModal').modal('hide');
                        logTable.ajax.reload(null, false);
                    }

                    Swal.fire({ icon: res.status == 200 ? 'success' : 'error', title: res.status == 200 ? 'Berhasil' : 'Gagal', html: res.message });
                }).fail(showError).always(() => $('#btnRestore').prop('disabled', false));
            });
        });
    </script>
@endsection
