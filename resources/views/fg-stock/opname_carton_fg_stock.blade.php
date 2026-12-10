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

        /* Periode opname di modal New */
        .pr-range {
            display: flex;
            align-items: flex-end;
            gap: .5rem;
        }

        .pr-field {
            flex: 1;
            min-width: 0;
        }

        .pr-field small {
            display: block;
            font-size: 11px;
            color: #6c7a91;
            margin-bottom: 2px;
        }

        .pr-arrow {
            color: #9aa8bd;
            padding-bottom: .55rem;
        }

        .pr-presets {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: .35rem;
            margin-top: .5rem;
        }

        .pr-presets .btn {
            font-size: 12px;
            padding: .2rem .6rem;
            border: 1px solid #dfe5ef;
            border-radius: 999px;
        }

        .pr-durasi {
            font-size: 12px;
            font-weight: 700;
            color: var(--sb-color);
            background: #eef3fb;
            border-radius: 999px;
            padding: .2rem .65rem;
        }

        .pr-bentrok {
            margin-top: .6rem;
            padding: .5rem .7rem;
            font-size: 12.5px;
            color: #a12a2b;
            background: #fdeeee;
            border: 1px solid #f5c6c6;
            border-radius: 10px;
        }

        .pr-used {
            margin-top: .75rem;
            padding: .6rem .7rem;
            background: #f7f9fc;
            border: 1px solid #eef1f6;
            border-radius: 10px;
        }

        .pr-used-item {
            display: flex;
            align-items: center;
            gap: .5rem;
            font-size: 12.5px;
            padding: 3px 0;
        }

        .pr-used-item+.pr-used-item {
            border-top: 1px dashed #e3e8f0;
        }

        .pr-used-no {
            font-weight: 700;
            color: var(--sb-color);
            min-width: 112px;
        }

        .pr-used-item .badge {
            margin-left: auto;
            font-size: 10px;
        }

        .pr-used-item.bentrok {
            color: #a12a2b;
            font-weight: 600;
        }

        /* Kolom periode di tabel */
        .pr-cell {
            line-height: 1.25;
        }

        .pr-cell small {
            display: block;
            color: #6c7a91;
            font-size: 11px;
        }

        .pr-now {
            font-size: 10px;
            background: #e7f6ec;
            color: #1f8f4d;
            border: 1px solid #c7ecd3;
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
                    <label class="form-label mb-1"><small><b>Periode Opname</b></small></label>
                    <div class="pr-range">
                        <div class="pr-field">
                            <small>Tgl Awal</small>
                            <input type="date" class="form-control form-control-sm" id="new_tgl_awal">
                        </div>
                        <i class="fas fa-arrow-right pr-arrow"></i>
                        <div class="pr-field">
                            <small>Tgl Akhir</small>
                            <input type="date" class="form-control form-control-sm" id="new_tgl_akhir">
                        </div>
                    </div>
                    <div class="pr-presets">
                        <button type="button" class="btn btn-light btn-sm" data-preset="hari">Hari ini</button>
                        <button type="button" class="btn btn-light btn-sm" data-preset="minggu">7 hari</button>
                        <button type="button" class="btn btn-light btn-sm" data-preset="bulan">Sampai akhir bulan</button>
                        <span class="pr-durasi ms-auto" id="new_durasi"></span>
                    </div>
                    <div class="pr-bentrok d-none" id="new_bentrok"></div>

                    @if (count($periodeTerpakai) > 0)
                        <div class="pr-used">
                            <small class="text-muted d-block mb-1">
                                <i class="fas fa-lock fa-xs"></i> Periode yang sudah dipakai (satu periode hanya boleh satu No. Opname):
                            </small>
                            @foreach ($periodeTerpakai as $p)
                                <div class="pr-used-item" data-no="{{ $p->no_opname_carton }}"
                                    data-awal="{{ $p->tgl_awal }}" data-akhir="{{ $p->tgl_akhir }}">
                                    <span class="pr-used-no">{{ $p->no_opname_carton }}</span>
                                    <span>{{ date('d M Y', strtotime($p->tgl_awal)) }} &ndash; {{ date('d M Y', strtotime($p->tgl_akhir)) }}</span>
                                    <span class="badge {{ $p->status === 'CLOSED' ? 'badge-status-closed' : 'badge-status-open' }}">{{ $p->status }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div class="form-group mt-3 mb-0">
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
                            <th>Periode Opname</th>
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

        const ADA_ACUAN = {{ $refOpname ? 'true' : 'false' }};

        // Tanggal lokal (bukan UTC) dalam format YYYY-MM-DD
        function ymd(d) {
            return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
        }

        function tglIndo(s) {
            return new Date(s + 'T00:00:00').toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
        }

        $('#modalNew').on('show.bs.modal', function() {
            let hariIni = ymd(new Date());
            $('#new_tgl_awal, #new_tgl_akhir').val(hariIni);
            $('#new_ket').val('');
            cekPeriode();
        });

        $('.pr-presets [data-preset]').on('click', function() {
            let awal = $('#new_tgl_awal').val() ? new Date($('#new_tgl_awal').val() + 'T00:00:00') : new Date();
            let akhir = new Date(awal);

            if (this.dataset.preset === 'hari') {
                awal = new Date();
                akhir = new Date();
            } else if (this.dataset.preset === 'minggu') {
                akhir.setDate(akhir.getDate() + 6);
            } else {
                akhir = new Date(awal.getFullYear(), awal.getMonth() + 1, 0);
            }

            $('#new_tgl_awal').val(ymd(awal));
            $('#new_tgl_akhir').val(ymd(akhir));
            cekPeriode();
        });

        $('#new_tgl_awal').on('change', function() {
            // Tgl akhir ikut maju kalau jadi lebih kecil dari tgl awal
            if ($('#new_tgl_akhir').val() < this.value) $('#new_tgl_akhir').val(this.value);
            cekPeriode();
        });

        $('#new_tgl_akhir').on('change', cekPeriode);

        // Peringatan langsung di modal; pengecekan sebenarnya tetap di server
        function cekPeriode() {
            let awal = $('#new_tgl_awal').val();
            let akhir = $('#new_tgl_akhir').val();
            let ok = !!(awal && akhir);
            let pesan = '';

            $('.pr-used-item').removeClass('bentrok');

            if (ok && akhir < awal) {
                ok = false;
                pesan = 'Tanggal akhir tidak boleh sebelum tanggal awal.';
                $('#new_durasi').text('');
            } else if (ok) {
                let hari = Math.round((new Date(akhir) - new Date(awal)) / 86400000) + 1;
                $('#new_durasi').text(hari + ' hari');

                $('.pr-used-item').each(function() {
                    if (this.dataset.awal <= akhir && this.dataset.akhir >= awal) {
                        $(this).addClass('bentrok');
                        if (ok) {
                            pesan = `<i class="fas fa-exclamation-triangle"></i> Bentrok dengan <b>${this.dataset.no}</b> ` +
                                `(${tglIndo(this.dataset.awal)} &ndash; ${tglIndo(this.dataset.akhir)}). Pilih tanggal lain.`;
                        }
                        ok = false;
                    }
                });
            } else {
                $('#new_durasi').text('');
            }

            $('#new_bentrok').toggleClass('d-none', !pesan).html(pesan);
            $('#btnLanjutkan').prop('disabled', !ok || !ADA_ACUAN);
            return ok;
        }

        function lanjutkanNew() {
            let tglAwal = $('#new_tgl_awal').val();
            let tglAkhir = $('#new_tgl_akhir').val();

            if (!tglAwal || !tglAkhir) {
                Swal.fire({ title: 'Isi Tgl Awal dan Tgl Akhir!', icon: 'warning' });
                return;
            }

            if (!cekPeriode()) return;

            let $btn = $('#btnLanjutkan').prop('disabled', true);

            $.ajax({
                type: 'POST',
                url: '{{ route('store-header-opname-carton-fg-stock') }}',
                data: {
                    _token: '{{ csrf_token() }}',
                    tgl_awal: tglAwal,
                    tgl_akhir: tglAkhir,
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
                    {
                        data: 'tgl_awal_fix',
                        render: (data, type, row) => {
                            let hari = Math.round((new Date(row.tgl_akhir) - new Date(row.tgl_awal)) / 86400000) + 1;
                            let hariIni = ymd(new Date());
                            let berjalan = row.tgl_awal <= hariIni && row.tgl_akhir >= hariIni;
                            let rentang = row.tgl_awal === row.tgl_akhir ? row.tgl_awal_fix :
                                `${row.tgl_awal_fix} &ndash; ${row.tgl_akhir_fix}`;
                            return `<div class="pr-cell">${rentang}
                                <small>${hari} hari ${berjalan ? '<span class="badge pr-now">Berjalan</span>' : ''}</small></div>`;
                        }
                    },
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
