@extends('layouts.index')

@section('custom-link')
    <link rel="stylesheet" href="{{ asset('plugins/datatables 2.0/jquery.dataTables.min.css') }}">
    <link rel="stylesheet" href="{{ asset('plugins/datatables 2.0/dataTables.bootstrap4.min.css') }}">
    <script src="{{ asset('plugins/datatables 2.0/jquery-3.3.1.js') }}"></script>
@endsection

@section('content')
    <div class="card card-sb">
        <div class="card-header">
            <h5 class="card-title mb-0">
                <i class="fa-solid fa-clock-rotate-left"></i> Riwayat Undo
            </h5>
        </div>
        <div class="card-body">
            @if (!$ready)
                <div class="alert alert-warning">
                    Riwayat Undo belum aktif : kolom <b>batch_id</b> di tabel output_modify_logs belum ada. Jalankan migration terlebih dahulu.
                </div>
            @endif

            <div class="row g-3 mb-3">
                <div class="col-md-2">
                    <label class="form-label" for="tgl_awal"><small><b>Tanggal Undo Awal</b></small></label>
                    <input type="date" class="form-control form-control-sm" id="tgl_awal" value="{{ date('Y-m-d', strtotime('-7 days')) }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="tgl_akhir"><small><b>Tanggal Undo Akhir</b></small></label>
                    <input type="date" class="form-control form-control-sm" id="tgl_akhir" value="{{ date('Y-m-d') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="tool"><small><b>Tool</b></small></label>
                    <select class="form-control form-control-sm" id="tool">
                        <option value="">Semua Tool</option>
                        @foreach ($tools as $tool)
                            <option value="{{ $tool }}">{{ $tool }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="kode_numbering"><small><b>Kode Numbering</b></small></label>
                    <input type="text" class="form-control form-control-sm" id="kode_numbering" placeholder="Filter kode numbering...">
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="button" class="btn btn-sb btn-sm w-100" onclick="table.ajax.reload()">
                        <i class="fas fa-search fa-xs"></i> Cari
                    </button>
                </div>
            </div>

            <div class="form-text mb-2">
                Satu baris = satu kali undo, dan Restore mengembalikan semua datanya sekaligus. Undo yang dilakukan sebelum halaman ini ada tidak tampil di sini.
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-sm w-100" id="undo-history-table">
                    <thead>
                        <tr>
                            <th>Action</th>
                            <th>Waktu Undo</th>
                            <th>Tool</th>
                            <th>Department</th>
                            <th style="min-width: 220px;">Isi</th>
                            <th style="min-width: 150px;">Kode Numbering</th>
                            <th>WS</th>
                            <th>Style</th>
                            <th>Color</th>
                            <th>Size</th>
                            <th>Undo By</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@section('custom-script')
    <script src="{{ asset('plugins/datatables 2.0/dataTables.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables 2.0/dataTables.bootstrap4.min.js') }}"></script>

    <script>
        const escapeHtml = (value) => $('<div>').text(value ?? '').html();
        const renderText = (value, type) => type === 'display' ? (escapeHtml(value) || '-') : value;

        const table = $('#undo-history-table').DataTable({
            processing: true,
            serverSide: true,
            ordering: false,
            searching: false,
            pageLength: 25,
            ajax: {
                url: "{{ route('get-undo-history') }}",
                type: "GET",
                data: (d) => ({
                    draw: d.draw,
                    start: d.start,
                    length: d.length,
                    tgl_awal: $('#tgl_awal').val(),
                    tgl_akhir: $('#tgl_akhir').val(),
                    tool: $('#tool').val(),
                    kode_numbering: $('#kode_numbering').val().trim(),
                }),
                error: function (xhr) {
                    Swal.fire({ icon: 'error', title: 'Gagal', text: xhr.responseJSON?.message ?? 'Terjadi kesalahan.' });
                },
            },
            columns: [
                {
                    data: 'batch_id',
                    render: function (data, type, row) {
                        if (row.status === 'restored') {
                            return `<span class="badge bg-success">Sudah direstore</span><br><small>${escapeHtml(row.restored_at)}<br>${escapeHtml(row.restored_by)}</small>`;
                        }

                        if (row.status === 'elsewhere') {
                            return `<span class="badge bg-secondary">Direstore di halaman lain</span>`;
                        }

                        return `<button type="button" class="btn btn-sm btn-success btn-restore"><i class="fas fa-undo"></i> Restore</button>`;
                    }
                },
                { data: 'undo_at', render: renderText },
                { data: 'tool', render: renderText },
                { data: 'department', render: renderText },
                { data: 'isi', render: renderText },
                { data: 'kode_numbering', render: renderText },
                { data: 'ws', render: renderText },
                { data: 'style', render: renderText },
                { data: 'color', render: renderText },
                { data: 'size', render: renderText },
                { data: 'undo_by', render: renderText },
            ],
            columnDefs: [
                { targets: [0, 1, 2, 3], className: 'text-nowrap' },
            ],
        });

        $('#tgl_awal, #tgl_akhir, #tool').on('change', () => table.ajax.reload());
        $('#kode_numbering').on('keydown', (e) => { if (e.key === 'Enter') table.ajax.reload(); });

        $('#undo-history-table').on('click', '.btn-restore', function () {
            const row = table.row($(this).closest('tr')).data();

            Swal.fire({
                title: 'Restore Undo?',
                html: `<b>${escapeHtml(row.tool)}</b> - ${escapeHtml(row.undo_at)}<br>${escapeHtml(row.isi)}<br><br>Semua data dari undo ini akan dikembalikan.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, Restore',
                cancelButtonText: 'Batal',
                showLoaderOnConfirm: true,
                allowOutsideClick: () => !Swal.isLoading(),
                preConfirm: () => $.ajax({
                    url: "{{ route('restore-undo-history-submit') }}",
                    type: "POST",
                    data: { batch_id: row.batch_id, _token: "{{ csrf_token() }}" },
                }).then((res) => res, (xhr) => $.Deferred().resolve({ status: xhr.status, message: xhr.responseJSON?.message ?? 'Terjadi kesalahan.' })),
            }).then((result) => {
                if (!result.isConfirmed) {
                    return;
                }

                const success = result.value.status === 200;

                Swal.fire({
                    icon: success ? 'success' : 'warning',
                    title: success ? 'Berhasil' : 'Tidak Direstore',
                    text: result.value.message,
                });

                table.ajax.reload(null, false);
            });
        });
    </script>
@endsection
