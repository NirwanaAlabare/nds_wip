@extends('layouts.index')

@section('custom-link')
    <link rel="stylesheet" href="{{ asset('plugins/datatables-bs4/css/dataTables.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('plugins/datatables-responsive/css/responsive.bootstrap4.min.css') }}">

    <style>
        .proses-badge { font-size: 11px; padding: 4px 8px; border-radius: 4px; font-weight: 700; white-space: nowrap; }
        .proses-0 { background-color: #eceff1; color: #455a64; }
        .proses-1 { background-color: #e3f2fd; color: #0d47a1; }
        .proses-2 { background-color: #f3e5f5; color: #4a148c; }
        .proses-3 { background-color: #fff3e0; color: #e65100; }
        .proses-4 { background-color: #e8f5e9; color: #1b5e20; }
        .proses-5 { background-color: #fff8e1; color: #8d6e00; }
        .proses-6 { background-color: #ffebee; color: #b71c1c; }

        .summary-proses-card { border-left: 4px solid #082149; border-radius: 6px; }
        .summary-proses-card .label { font-size: 11px; font-weight: 700; text-transform: uppercase; color: #6c757d; }
        .summary-proses-card .value { font-size: 20px; font-weight: 700; color: #082149; }
    </style>
@endsection

@section('content')
    <div class="d-flex justify-content-between mb-3">
        <h5 class="fw-bold text-sb"><i class="fa-solid fa-location-dot"></i> Check Posisi Stocker</h5>
        <a href="{{ route('dc-tools') }}" class="btn btn-primary btn-sm px-1 py-1"><i class="fas fa-reply"></i> Kembali ke Tools</a>
    </div>

    <!-- Input -->
    <div class="card card-sb mb-3">
        <div class="card-header">
            <h5 class="card-title fw-bold mb-0">List Stocker</h5>
        </div>
        <div class="card-body">
            <div class="row justify-content-between align-items-start g-3">
                <div class="col-md-12">
                    <label class="form-label">ID QR Stocker</label>
                    <textarea class="form-control" id="stocker_ids" rows="6" spellcheck="false" placeholder="Ketik / scan / tempel ID QR Stocker, 1 ID per baris"></textarea>
                </div>
                <div class="col-md-6">
                    <div class="form-text">
                        Contoh : <br>&nbsp;&nbsp;&nbsp;<b> STK-2605284</b><br>&nbsp;&nbsp;&nbsp;<b> STK-2605285</b><br>&nbsp;&nbsp;&nbsp;<b> STK-2605286</b>
                        <br>Boleh juga dipisah koma / spasi, atau tempel langsung format <b>'STK-1', 'STK-2'</b>. Maksimal <b>{{ number_format($maxIds) }}</b> stocker. Ctrl + Enter untuk cek.
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="d-flex" style="gap: 8px;">
                        <button class="btn btn-sb flex-fill" type="button" onclick="loadData()"><i class="fa fa-search"></i> Cek</button>
                        <button class="btn btn-secondary" type="button" onclick="resetData()"><i class="fa fa-undo"></i> Reset</button>
                        <button class="btn btn-success" type="button" id="btn-export" onclick="exportExcel()" disabled><i class="fa fa-file-excel"></i> Export Excel</button>
                    </div>
                    <div class="form-text text-end" id="input-count">0 stocker</div>
                </div>
            </div>
        </div>
    </div>

    <div id="result-container" class="d-none">
        <!-- Info -->
        <div class="alert alert-info py-2" id="result-info"></div>

        <!-- Ringkasan per proses -->
        <div class="row g-2 mb-3" id="summary-proses"></div>

        <!-- Statistik -->
        <div class="card card-sb mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title fw-bold mb-0">Statistik per WS / Color / Size / Proses</h5>
                <span class="badge bg-sb" id="summary-badge">0 baris</span>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-sm w-100" id="summary-table">
                        <thead>
                            <tr class="text-center">
                                <th>WS</th>
                                <th>Color</th>
                                <th>Size</th>
                                <th>Proses</th>
                                <th>Troli / Line</th>
                                <th>Jumlah Stocker</th>
                                <th>Total Qty Stocker</th>
                                <th>Total Qty Terakhir</th>
                                <th>Transaksi Terakhir Paling Awal</th>
                                <th>Transaksi Terakhir Paling Akhir</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Detail per stocker -->
        <div class="card card-sb mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title fw-bold mb-0">Detail per Stocker</h5>
                <span class="badge bg-sb" id="detail-badge">0 stocker</span>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-sm w-100" id="detail-table">
                        <thead>
                            <tr class="text-center">
                                <th>ID QR Stocker</th>
                                <th>WS</th>
                                <th>Color</th>
                                <th>Size</th>
                                <th>Panel</th>
                                <th>Part</th>
                                <th>Proses</th>
                                <th>Troli / Line</th>
                                <th>Waktu Transaksi Terakhir</th>
                                <th>Qty Stocker</th>
                                <th>Qty Terakhir</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Form export (POST supaya list stocker panjang tetap muat) -->
    <form id="export-form" action="{{ route('export-stocker-position') }}" method="POST" class="d-none">
        @csrf
        <textarea name="stocker_ids" id="export_stocker_ids"></textarea>
    </form>
@endsection

@section('custom-script')
    <script src="{{ asset('plugins/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables-responsive/js/dataTables.responsive.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables-responsive/js/responsive.bootstrap4.min.js') }}"></script>

    <script>
        var summaryTable;
        var detailTable;
        var lastCheckedIds = '';

        $(document).ready(function () {
            summaryTable = $('#summary-table').DataTable({
                data: [],
                columns: [
                    { data: 'ws', defaultContent: '-' },
                    { data: 'color', defaultContent: '-' },
                    { data: 'size', defaultContent: '-', className: 'text-center' },
                    { data: 'proses', render: renderProses },
                    { data: 'lokasi', defaultContent: '-', render: (d) => escapeHtml(d || '-') },
                    { data: 'jumlah_stocker', className: 'text-end fw-bold', render: renderNumber },
                    { data: 'total_qty_stocker', className: 'text-end', render: renderNumber },
                    { data: 'total_qty_terakhir', className: 'text-end', render: renderNumber },
                    { data: 'waktu_awal', defaultContent: '-', className: 'text-center text-nowrap' },
                    { data: 'waktu_akhir', defaultContent: '-', className: 'text-center text-nowrap' },
                ],
                order: [],
                pageLength: 25,
            });

            detailTable = $('#detail-table').DataTable({
                data: [],
                columns: [
                    { data: 'id_qr_stocker', className: 'fw-bold text-nowrap' },
                    { data: 'ws', defaultContent: '-' },
                    { data: 'color', defaultContent: '-' },
                    { data: 'size', defaultContent: '-', className: 'text-center' },
                    { data: 'panel', defaultContent: '-' },
                    { data: 'part', defaultContent: '-' },
                    { data: 'proses', render: renderProses },
                    { data: 'lokasi', defaultContent: '-', render: (d) => escapeHtml(d || '-') },
                    { data: 'waktu', defaultContent: '-', className: 'text-center text-nowrap' },
                    { data: 'qty_stocker', className: 'text-end', render: renderNumber },
                    { data: 'qty_terakhir', className: 'text-end fw-bold', render: renderNumber },
                ],
                order: [],
                pageLength: 25,
            });

            $('#stocker_ids').on('input', updateInputCount);

            $('#stocker_ids').on('keydown', function (e) {
                if ((e.key === 'Enter' || e.keyCode === 13) && (e.ctrlKey || e.metaKey)) {
                    e.preventDefault();
                    loadData();
                }
            });
        });

        function parseIds(text) {
            return [...new Set((text || '').split(/[\s,;'"]+/).filter(Boolean))];
        }

        function updateInputCount() {
            $('#input-count').text(parseIds($('#stocker_ids').val()).length.toLocaleString('id-ID') + ' stocker');
        }

        function loadData() {
            const stockerIds = $('#stocker_ids').val().trim();

            if (!stockerIds) {
                Swal.fire({ icon: 'info', title: 'List kosong', html: 'Masukkan ID QR Stocker terlebih dahulu.' });
                return;
            }

            Swal.fire({
                title: 'Please Wait...',
                html: 'Mengecek posisi stocker...',
                didOpen: () => { Swal.showLoading(); },
                allowOutsideClick: false,
            });

            $.ajax({
                type: 'POST',
                url: '{{ route('check-stocker-position-data') }}',
                data: {
                    _token: '{{ csrf_token() }}',
                    stocker_ids: stockerIds,
                },
                dataType: 'json',
                success: function (response) {
                    Swal.close();
                    lastCheckedIds = stockerIds;
                    renderResult(response);
                },
                error: function (jqXHR) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        html: (jqXHR.responseJSON && jqXHR.responseJSON.message) ? jqXHR.responseJSON.message : 'Gagal memuat data.',
                    });
                }
            });
        }

        function renderResult(response) {
            const detail = response.detail || [];
            const summary = response.summary || [];
            const notFound = response.not_found || [];

            // Info
            let info = `<i class="fa fa-info-circle"></i> Input <b>${formatNumber(response.total_input)}</b> stocker, ditemukan <b>${formatNumber(detail.length)}</b> stocker.`;
            if (notFound.length) {
                info += `<br><i class="fa fa-exclamation-triangle text-danger"></i> Tidak ditemukan (${formatNumber(notFound.length)}) : <b>${notFound.map(escapeHtml).join(', ')}</b>`;
            }
            $('#result-info')
                .toggleClass('alert-info', notFound.length === 0)
                .toggleClass('alert-warning', notFound.length > 0)
                .html(info);

            // Ringkasan per proses
            let summaryHtml = '';
            (response.summary_proses || []).forEach((item) => {
                summaryHtml += `
                    <div class="col-lg-2 col-md-4 col-6">
                        <div class="card summary-proses-card h-100 mb-0">
                            <div class="card-body py-2 px-3">
                                <div class="label"><span class="proses-badge proses-${item.tahap}">${escapeHtml(item.proses)}</span></div>
                                <div class="value">${formatNumber(item.jumlah_stocker)} <small class="text-muted" style="font-size: 12px;">stocker</small></div>
                                <div class="text-muted" style="font-size: 12px;">Qty terakhir : <b>${formatNumber(item.total_qty_terakhir)}</b></div>
                            </div>
                        </div>
                    </div>
                `;
            });
            $('#summary-proses').html(summaryHtml);

            summaryTable.clear().rows.add(summary).draw();
            detailTable.clear().rows.add(detail).draw();

            $('#summary-badge').text(formatNumber(summary.length) + ' baris');
            $('#detail-badge').text(formatNumber(detail.length) + ' stocker');
            $('#btn-export').prop('disabled', detail.length === 0);
            $('#result-container').removeClass('d-none');

            // DataTables perlu hitung ulang lebar kolom setelah container ditampilkan
            summaryTable.columns.adjust();
            detailTable.columns.adjust();
        }

        function exportExcel() {
            if (!lastCheckedIds) {
                return;
            }

            // Export sesuai list yang terakhir dicek
            $('#export_stocker_ids').val(lastCheckedIds);
            $('#export-form').trigger('submit');
        }

        function resetData() {
            $('#stocker_ids').val('');
            lastCheckedIds = '';
            updateInputCount();
            summaryTable.clear().draw();
            detailTable.clear().draw();
            $('#summary-proses').html('');
            $('#btn-export').prop('disabled', true);
            $('#result-container').addClass('d-none');
        }

        // Tahap proses untuk warna badge
        const PROSES_TAHAP = {
            'BELUM ADA TRANSAKSI': 0,
            'DC': 1,
            'SECONDARY DALAM MASUK': 2,
            'SECONDARY DALAM KELUAR': 3,
            'SECONDARY MASUK': 4,
            'TROLI': 5,
            'LINE': 6,
        };

        function renderProses(data, type) {
            if (type !== 'display') {
                return data;
            }

            return `<span class="proses-badge proses-${PROSES_TAHAP[data] ?? 0}">${escapeHtml(data)}</span>`;
        }

        // Tampilan diformat, sorting / search pakai angka asli
        function renderNumber(data, type) {
            return type === 'display' ? formatNumber(data) : Number(data || 0);
        }

        function formatNumber(value) {
            return Number(value || 0).toLocaleString('id-ID');
        }

        function escapeHtml(text) {
            return $('<div>').text(text ?? '').html();
        }
    </script>
@endsection
