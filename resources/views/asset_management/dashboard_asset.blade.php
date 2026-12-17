@extends('layouts.index')

@section('custom-link')
    <!-- DataTables -->
    <link rel="stylesheet" href="{{ asset('plugins/datatables-bs4/css/dataTables.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('plugins/datatables-responsive/css/responsive.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('plugins/datatables-buttons/css/buttons.bootstrap4.min.css') }}">

    <!-- Select2 -->
    <link rel="stylesheet" href="{{ asset('plugins/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css') }}">

    <style>
        .dashboard-asset .small-box {
            border-radius: .5rem;
        }

        .dashboard-asset .small-box .icon>i {
            font-size: 60px;
        }

        .dashboard-asset .card {
            border-radius: .5rem;
        }

        .dashboard-asset .card-title {
            font-weight: 600;
        }

        .dashboard-asset .table td,
        .dashboard-asset .table th {
            vertical-align: middle;
        }

        /* Kartu ringkasan bisa diklik untuk membuka daftar unitnya (footer tetap jadi link ke halaman) */
        .dashboard-asset .card-klik .inner,
        .dashboard-asset .card-klik .icon {
            cursor: pointer;
        }

        .dashboard-asset .card-klik {
            transition: transform .15s ease, box-shadow .15s ease;
        }

        .dashboard-asset .card-klik:hover {
            transform: translateY(-2px);
            box-shadow: 0 .5rem 1rem rgba(0, 0, 0, .15);
        }

        /* ==== Modal daftar unit ==== */
        #modalUnitKartu .modal-dialog {
            max-width: min(1400px, 95vw);
        }

        #modalUnitKartu .modal-body {
            padding: 1rem 1.25rem;
        }

        /* Tabel ringkas: font & padding lebih kecil supaya semua kolom muat tanpa banyak geser */
        #modalUnitKartu table.dataTable {
            font-size: 12.5px;
            margin-top: 0 !important;
            margin-bottom: 0 !important;
        }

        #modalUnitKartu table.dataTable th,
        #modalUnitKartu table.dataTable td {
            padding: 6px 10px;
            vertical-align: middle;
        }

        #modalUnitKartu table.dataTable thead th {
            background: #f4f6f9;
            font-weight: 600;
            white-space: nowrap;
            /* Ruang untuk ikon urut supaya tidak menimpa judul kolom */
            padding-right: 22px !important;
        }

        #modalUnitKartu table.dataTable tbody tr:nth-of-type(odd) > td {
            background-color: #fbfcfd;
        }

        #modalUnitKartu table.dataTable tbody tr:hover > td {
            background-color: #eef4ff;
        }

        #modalUnitKartu .badge {
            font-size: 10.5px;
            font-weight: 600;
            padding: 3px 7px;
        }

        /* Kontrol DataTables (Tampilkan, Cari, info, pagination) disamakan ukurannya */
        #modalUnitKartu .dataTables_length,
        #modalUnitKartu .dataTables_filter,
        #modalUnitKartu .dataTables_info {
            font-size: 13px;
        }

        #modalUnitKartu .dataTables_length select,
        #modalUnitKartu .dataTables_filter input {
            height: 30px;
            font-size: 13px;
            border-radius: 6px;
        }

        #modalUnitKartu .dataTables_filter input {
            width: 240px;
        }

        #modalUnitKartu .dataTables_paginate .pagination {
            margin: 0;
        }

        #modalUnitKartu .dataTables_paginate .page-link {
            padding: 4px 10px;
            font-size: 13px;
        }

        #modalUnitKartu .dataTables_scrollBody {
            border-bottom: 1px solid #dee2e6;
        }

        /* Keterangan (khusus Tanpa Status) boleh turun baris, kolom lain tetap satu baris */
        #tableUnitKartu td.kolom-keterangan {
            white-space: normal;
            min-width: 320px;
            color: #495057;
        }
    </style>
@endsection

@section('content')
    <div class="dashboard-asset">
        <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
            <div>
                <h5 class="mb-0 font-weight-bold">Dashboard Asset Management</h5>
                <span class="text-muted text-sm">Ringkasan mesin, kontrak sewa, dan penerimaan asset</span>
            </div>
            <span class="text-muted text-sm">{{ \Carbon\Carbon::now()->translatedFormat('l, d F Y') }}</span>
        </div>

        <!-- RINGKASAN -->
        <div class="row">
            <div class="col-xl col-md-4 col-6">
                <div class="small-box bg-info card-klik" data-kategori="MILIK" data-judul="Mesin Milik">
                    <div class="inner">
                        <h3>{{ number_format($totalMesinMilik, 0, ',', '.') }}</h3>
                        <p class="mb-0">Mesin Milik</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-cogs"></i>
                    </div>
                    <a href="{{ route('asset_mesin_master') }}" class="small-box-footer">
                        Lihat Master Mesin <i class="fas fa-arrow-circle-right"></i>
                    </a>
                </div>
            </div>
            <div class="col-xl col-md-4 col-6">
                <div class="small-box bg-success card-klik" data-kategori="SEWA" data-judul="Mesin Sewa">
                    <div class="inner">
                        <h3>{{ number_format($totalMesinSewa, 0, ',', '.') }}</h3>
                        <p class="mb-0">Mesin Sewa</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-handshake"></i>
                    </div>
                    <a href="{{ route('asset_mesin_sewa') }}" class="small-box-footer">
                        Lihat Mesin Sewa <i class="fas fa-arrow-circle-right"></i>
                    </a>
                </div>
            </div>
            {{-- Unit yang statusnya kosong: tidak masuk Mesin Milik / Sewa tapi ikut dihitung di donut --}}
            <div class="col-xl col-md-4 col-6">
                <div class="small-box bg-secondary card-klik" data-kategori="TANPA_STATUS" data-judul="Mesin Tanpa Status">
                    <div class="inner">
                        <h3>{{ number_format($totalMesinTanpaStatus, 0, ',', '.') }}</h3>
                        <p class="mb-0">Tanpa Status</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-question-circle"></i>
                    </div>
                    <a href="{{ route('asset_mesin_master') }}" class="small-box-footer">
                        Lihat Master Mesin <i class="fas fa-arrow-circle-right"></i>
                    </a>
                </div>
            </div>
            <div class="col-xl col-md-4 col-6">
                <div class="small-box bg-danger card-klik" data-kategori="BREAKDOWN" data-judul="Mesin Breakdown / Service">
                    <div class="inner">
                        <h3>{{ number_format($totalMesinBreakdown, 0, ',', '.') }}</h3>
                        <p class="mb-0">Breakdown / Service</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-tools"></i>
                    </div>
                    <a href="{{ route('asset_mesin_report_stok_jenis_area') }}" class="small-box-footer">
                        Lihat Report Mesin <i class="fas fa-arrow-circle-right"></i>
                    </a>
                </div>
            </div>
            <div class="col-xl col-md-4 col-6">
                <div class="small-box bg-warning card-klik" data-kategori="KONTRAK" data-judul="Kontrak Sewa Segera Berakhir">
                    <div class="inner">
                        <h3>{{ number_format($totalKontrakSegeraBerakhir, 0, ',', '.') }}</h3>
                        <p class="mb-0">Kontrak Segera Berakhir</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-calendar-times"></i>
                    </div>
                    <a href="{{ route('asset_mesin_sewa') }}" class="small-box-footer">
                        Lihat Semua Mesin Sewa <i class="fas fa-arrow-circle-right"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- NOTIFIKASI KONTRAK MESIN SEWA -->
        <div class="card card-outline card-warning d-none" id="cardNotifMesinSewa">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center flex-wrap">
                    <h3 class="card-title mb-0">
                        <i class="fas fa-exclamation-triangle text-warning mr-2"></i>
                        <span id="cardNotifMesinSewaTitle">Kontrak Sewa Mesin Akan Berakhir</span>
                    </h3>
                    <a href="{{ route('asset_mesin_sewa') }}" class="btn btn-sm btn-warning">
                        <i class="fas fa-list mr-1"></i> Lihat Semua Mesin Sewa
                    </a>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm table-hover table-bordered w-100" id="tableNotifMesinSewa">
                        <thead class="thead-light">
                            <tr>
                                <th style="width: 40px;">#</th>
                                <th>No. BPB</th>
                                <th>Mesin</th>
                                <th>Tipe</th>
                                <th>Serial Number</th>
                                <th>Lokasi</th>
                                <th>Akhir Kontrak</th>
                                <th class="text-center" style="width: 130px;">Sisa</th>
                                <th class="text-center" style="width: 80px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- CHART -->
        <div class="row">
            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-header">
                        <h3 class="card-title mb-0">Komposisi Status Mesin</h3>
                    </div>
                    <div class="card-body">
                        @if (count($mesinPerStatus) > 0)
                            <div id="chartStatusMesin"></div>
                        @else
                            <p class="text-muted text-center mb-0 py-5">Belum ada data mesin</p>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-lg-8">
                <div class="card h-100">
                    <div class="card-header">
                        <div class="d-flex justify-content-between align-items-center flex-wrap">
                            <h3 class="card-title mb-0">Top 10 Jenis Mesin</h3>
                            <span class="text-muted text-sm">Mesin milik + sewa</span>
                        </div>
                    </div>
                    <div class="card-body">
                        @if (count($mesinPerJenis) > 0)
                            <div id="chartJenisMesin"></div>
                        @else
                            <p class="text-muted text-center mb-0 py-5">Belum ada data jenis mesin</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <div class="d-flex justify-content-between align-items-center flex-wrap">
                            <h3 class="card-title mb-0">Penerimaan Mesin 6 Bulan Terakhir</h3>
                            <span class="text-muted text-sm">Berdasarkan tanggal transaksi penerimaan</span>
                        </div>
                    </div>
                    <div class="card-body">
                        @if (count($penerimaanPerBulan) > 0)
                            <div id="chartPenerimaanMesin"></div>
                        @else
                            <p class="text-muted text-center mb-0 py-5">Belum ada data penerimaan</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal daftar unit di balik kartu ringkasan -->
    <div class="modal fade" id="modalUnitKartu" tabindex="-1" aria-labelledby="modalUnitKartuLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-sb text-white">
                    <h5 class="modal-title mb-0" id="modalUnitKartuLabel">Daftar Unit</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    {{-- Penjelasan umum, hanya tampil untuk kartu Tanpa Status --}}
                    <div class="alert alert-secondary py-2 small d-none" id="infoTanpaStatus">
                        <i class="fas fa-info-circle mr-1"></i>
                        Unit di bawah ini tidak masuk hitungan <b>Mesin Milik</b> maupun <b>Mesin Sewa</b> karena statusnya
                        masih kosong. Mesin pembelian dibuat tanpa status saat penerimaan, dan statusnya baru menjadi
                        <b>IDLE</b> setelah Serial Number / Foto disimpan di menu Penerimaan Mesin.
                        Penyebab per unit ada di kolom <b>Keterangan</b>.
                    </div>
                    <table class="table table-sm table-hover table-bordered text-nowrap w-100" id="tableUnitKartu">
                        <thead class="thead-light">
                            <tr>
                                <th style="width: 40px;">#</th>
                                <th>Sumber</th>
                                <th>Kode QR</th>
                                <th>Jenis</th>
                                <th>Merk</th>
                                <th>Tipe</th>
                                <th>Serial Number</th>
                                <th>Lokasi</th>
                                <th>No. BPB</th>
                                <th>Tgl Terima</th>
                                <th>Akhir Kontrak</th>
                                <th class="text-center">Status</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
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
    <script src="{{ asset('plugins/apexcharts/apexcharts.min.js') }}"></script>
    <script>
        function notif() {
            alert("Maaf, Fitur belum tersedia!");
        }
    </script>
    <script>
        const statusMesinData = @json($mesinPerStatus);
        const jenisMesinData = @json($mesinPerJenis);
        const penerimaanMesinData = @json($penerimaanPerBulan);

        const statusColorMap = {
            'ACTIVE': '#28a745',
            'IDLE': '#17a2b8',
            'BREAKDOWN': '#dc3545',
            'SERVICE': '#fd7e14',
            'TANPA STATUS': '#adb5bd'
        };

        // ==== DataTable Notifikasi Kontrak Mesin Sewa ====
        let dtNotifMesinSewa = null;

        function initDtNotifMesinSewa() {
            dtNotifMesinSewa = $('#tableNotifMesinSewa').DataTable({
                data: [],
                pageLength: 10,
                lengthMenu: [
                    [10, 25, 50, -1],
                    [10, 25, 50, 'Semua']
                ],
                order: [
                    [7, 'asc']
                ],
                responsive: true,
                autoWidth: false,
                language: {
                    emptyTable: 'Tidak ada kontrak yang akan berakhir',
                    zeroRecords: 'Data tidak ditemukan',
                    search: 'Cari:',
                    lengthMenu: 'Tampilkan _MENU_ data',
                    info: 'Menampilkan _START_ - _END_ dari _TOTAL_ kontrak',
                    infoEmpty: 'Tidak ada data',
                    infoFiltered: '(difilter dari _MAX_ kontrak)',
                    paginate: {
                        first: 'Awal',
                        last: 'Akhir',
                        next: 'Selanjutnya',
                        previous: 'Sebelumnya'
                    }
                },
                columns: [{
                        data: null,
                        orderable: false,
                        searchable: false,
                        className: 'text-center',
                        render: (data, type, row, meta) => meta.row + meta.settings._iDisplayStart + 1
                    },
                    {
                        data: 'bpbno_int',
                        defaultContent: '-'
                    },
                    {
                        data: null,
                        render: row => ((row.nm_jenis || '-') + ' ' + (row.nm_merk || '')).trim()
                    },
                    {
                        data: 'tipe',
                        defaultContent: '-'
                    },
                    {
                        data: 'serial_number',
                        defaultContent: '-'
                    },
                    {
                        data: 'lokasi',
                        defaultContent: '-'
                    },
                    {
                        data: 'tgl_akhir_kontrak',
                        defaultContent: '-'
                    },
                    {
                        data: 'sisa_hari',
                        className: 'text-center',
                        render: (data, type, row) => {
                            if (type !== 'display') {
                                return data;
                            }
                            let badgeClass = data <= 0 ? 'badge-danger' : 'badge-warning';
                            let label = data <= 0 ? 'Berakhir hari ini' : ('H-' + data);
                            return '<span class="badge ' + badgeClass + '">' + label + '</span>';
                        }
                    },
                    {
                        data: 'idx',
                        orderable: false,
                        searchable: false,
                        className: 'text-center',
                        render: idx => '<button type="button" class="btn btn-xs btn-outline-secondary" ' +
                            'onclick="showDetailNotifMesinSewa(' + idx + ')">' +
                            '<i class="fas fa-eye"></i> Detail</button>'
                    }
                ]
            });
        }

        window.renderNotifMesinSewaTable = function(items, total) {
            let $card = $('#cardNotifMesinSewa');
            if (!$card.length) {
                return;
            }

            if (!total || !items || items.length === 0) {
                $card.addClass('d-none');
                if (dtNotifMesinSewa) {
                    dtNotifMesinSewa.clear().draw();
                }
                return;
            }

            $('#cardNotifMesinSewaTitle').text('Kontrak Sewa Mesin Akan Berakhir (' + total + ')');
            $card.removeClass('d-none');

            if (!dtNotifMesinSewa) {
                initDtNotifMesinSewa();
            }

            let rows = items.map((item, idx) => $.extend({}, item, {
                idx: idx
            }));

            dtNotifMesinSewa.clear().rows.add(rows).draw();
            dtNotifMesinSewa.columns.adjust();
        };

        // ==== Modal daftar unit per kartu ringkasan ====
        let dtUnitKartu = null;

        // Index kolom di #tableUnitKartu yang tampil/tidak tergantung kartu
        const KOLOM_AKHIR_KONTRAK = 10;
        const KOLOM_KETERANGAN = 12;

        function teksUnit(data, type) {
            if (type !== 'display') return data;
            if (data === null || data === undefined || String(data).trim() === '') {
                return '<span class="text-muted">-</span>';
            }
            return $('<div>').text(data).html();
        }

        function badgeStatusUnit(status, type) {
            if (type !== 'display') return status;
            const warna = {
                ACTIVE: 'badge-success',
                IDLE: 'badge-info',
                BREAKDOWN: 'badge-danger',
                SERVICE: 'badge-warning',
            }[status] || 'badge-secondary';
            return '<span class="badge ' + warna + '">' + (status ? $('<div>').text(status).html() : 'TANPA STATUS') + '</span>';
        }

        function initDtUnitKartu() {
            dtUnitKartu = $('#tableUnitKartu').DataTable({
                data: [],
                pageLength: 25,
                lengthMenu: [
                    [10, 25, 50, 100, -1],
                    [10, 25, 50, 100, 'Semua']
                ],
                scrollX: true,
                // Tinggi tetap: header tabel diam saat body di-scroll, modal tidak memanjang mengikuti jumlah baris
                scrollY: '55vh',
                scrollCollapse: true,
                autoWidth: true,
                order: [],
                // Tampilkan & Cari sebaris di atas, info & pagination sebaris di bawah
                dom: '<"d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2"lf>rt' +
                    '<"d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2"ip>',
                language: {
                    emptyTable: 'Tidak ada unit',
                    zeroRecords: 'Data tidak ditemukan',
                    search: 'Cari:',
                    lengthMenu: 'Tampilkan _MENU_ data',
                    info: 'Menampilkan _START_ - _END_ dari _TOTAL_ unit',
                    infoEmpty: 'Tidak ada data',
                    infoFiltered: '(difilter dari _MAX_ unit)',
                    paginate: {
                        first: 'Awal',
                        last: 'Akhir',
                        next: 'Selanjutnya',
                        previous: 'Sebelumnya'
                    }
                },
                columns: [{
                        data: null,
                        orderable: false,
                        searchable: false,
                        className: 'text-center',
                        render: (data, type, row, meta) => meta.row + meta.settings._iDisplayStart + 1
                    },
                    {
                        data: 'sumber',
                        render: (d, type) => type !== 'display' ? d :
                            '<span class="badge ' + (d === 'SEWA' ? 'badge-warning' : 'badge-primary') + '">' + d + '</span>'
                    },
                    { data: 'kode_qr', render: teksUnit },
                    { data: 'nm_jenis', render: teksUnit },
                    { data: 'nm_merk', render: teksUnit },
                    { data: 'tipe', render: teksUnit },
                    { data: 'serial_number', render: teksUnit },
                    { data: 'lokasi', render: teksUnit },
                    { data: 'bpbno_int', render: teksUnit },
                    { data: 'tgl_terima', render: teksUnit },
                    { data: 'tgl_akhir_kontrak', render: teksUnit },
                    { data: 'status', className: 'text-center', render: badgeStatusUnit },
                    { data: 'keterangan', className: 'kolom-keterangan', render: teksUnit }
                ]
            });
        }

        function bukaModalUnitKartu(kategori, judul) {
            $('#modalUnitKartuLabel').text(judul);
            $('#infoTanpaStatus').toggleClass('d-none', kategori !== 'TANPA_STATUS');

            Swal.fire({
                title: 'Memuat data...',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            $.ajax({
                type: 'GET',
                url: '{{ route('dashboard-asset-unit') }}',
                data: { kategori: kategori },
                success: function(units) {
                    Swal.close();

                    if (!dtUnitKartu) {
                        initDtUnitKartu();
                    }

                    // Akhir Kontrak cuma relevan untuk mesin sewa, Keterangan cuma untuk Tanpa Status
                    dtUnitKartu.column(KOLOM_AKHIR_KONTRAK).visible(['SEWA', 'KONTRAK'].includes(kategori), false);
                    dtUnitKartu.column(KOLOM_KETERANGAN).visible(kategori === 'TANPA_STATUS', false);

                    dtUnitKartu.search('').clear().rows.add(units).draw();
                    $('#modalUnitKartuLabel').text(judul + ' (' + units.length.toLocaleString('id-ID') + ' unit)');
                    $('#modalUnitKartu').modal('show');
                },
                error: function(xhr) {
                    console.error(xhr.responseText);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Gagal memuat daftar unit.',
                    });
                }
            });
        }

        // Klik isi kartu (bukan footer-nya, yang tetap link ke halaman terkait) untuk membuka modal
        $(document).on('click', '.card-klik .inner, .card-klik .icon', function() {
            const $kartu = $(this).closest('.card-klik');
            bukaModalUnitKartu($kartu.data('kategori'), $kartu.data('judul'));
        });

        // scrollX menghitung lebar kolom saat tabel tersembunyi, jadi disesuaikan ulang setelah modal tampil
        $('#modalUnitKartu').on('shown.bs.modal', function() {
            if (dtUnitKartu) {
                dtUnitKartu.columns.adjust();
            }
        });

        function formatPeriode(periode) {
            const bulanList = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            const parts = (periode || '').split('-');
            if (parts.length !== 2) return periode;
            return bulanList[parseInt(parts[1], 10) - 1] + ' ' + parts[0];
        }

        $(document).ready(() => {
            if (statusMesinData.length > 0) {
                new ApexCharts(document.querySelector('#chartStatusMesin'), {
                    chart: {
                        type: 'donut',
                        height: 320
                    },
                    labels: statusMesinData.map(d => d.status),
                    series: statusMesinData.map(d => parseInt(d.total)),
                    colors: statusMesinData.map(d => statusColorMap[d.status] || '#6c757d'),
                    legend: {
                        position: 'bottom'
                    },
                    dataLabels: {
                        formatter: (val, opt) => opt.w.config.series[opt.seriesIndex]
                    },
                    plotOptions: {
                        pie: {
                            donut: {
                                labels: {
                                    show: true,
                                    total: {
                                        show: true,
                                        label: 'Total Mesin'
                                    }
                                }
                            }
                        }
                    }
                }).render();
            }

            if (jenisMesinData.length > 0) {
                new ApexCharts(document.querySelector('#chartJenisMesin'), {
                    chart: {
                        type: 'bar',
                        height: 320,
                        toolbar: {
                            show: false
                        }
                    },
                    series: [{
                        name: 'Jumlah Mesin',
                        data: jenisMesinData.map(d => parseInt(d.total))
                    }],
                    xaxis: {
                        categories: jenisMesinData.map(d => d.nm_jenis)
                    },
                    colors: ['#007bff'],
                    plotOptions: {
                        bar: {
                            horizontal: true,
                            borderRadius: 4,
                            barHeight: '65%'
                        }
                    },
                    dataLabels: {
                        enabled: true
                    },
                    grid: {
                        borderColor: '#f1f1f1'
                    }
                }).render();
            }

            if (penerimaanMesinData.length > 0) {
                new ApexCharts(document.querySelector('#chartPenerimaanMesin'), {
                    chart: {
                        type: 'bar',
                        height: 300,
                        stacked: false,
                        toolbar: {
                            show: false
                        }
                    },
                    series: [{
                            name: 'Mesin Milik',
                            data: penerimaanMesinData.map(d => parseInt(d.milik))
                        },
                        {
                            name: 'Mesin Sewa',
                            data: penerimaanMesinData.map(d => parseInt(d.sewa))
                        }
                    ],
                    xaxis: {
                        categories: penerimaanMesinData.map(d => formatPeriode(d.periode))
                    },
                    colors: ['#17a2b8', '#28a745'],
                    plotOptions: {
                        bar: {
                            borderRadius: 4,
                            columnWidth: '45%'
                        }
                    },
                    dataLabels: {
                        enabled: false
                    },
                    legend: {
                        position: 'top',
                        horizontalAlign: 'right'
                    },
                    grid: {
                        borderColor: '#f1f1f1'
                    }
                }).render();
            }
        });
    </script>
@endsection
