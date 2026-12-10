@extends('layouts.index', ['containerFluid' => true, 'navbar' => false, 'footer' => false])

@section('custom-link')
    <!-- DataTables -->
    <link rel="stylesheet" href="{{ asset('plugins/datatables-bs4/css/dataTables.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('plugins/datatables-responsive/css/responsive.bootstrap4.min.css') }}">

    <style>
        /* Peran warna chart (palet tervalidasi): status untuk sesuai/selisih,
           pasangan diverging merah<->biru untuk kurang/lebih */
        .ocd-root {
            --good: #0aac23;
            --critical: #dc3c3d;
            --muted-mark: #c4cad4;
            --kurang: #ec4647;
            --lebih: #257de0;
            --text-primary: #191919;
            --text-secondary: #666666;
        }

        body {
            background-color: #f4f6fb;
        }

        .content-wrapper {
            padding: 20px 24px !important;
        }

        .ocd-hero {
            background: linear-gradient(135deg, var(--sb-color) 0%, #12407a 60%, var(--sb-secondary-color) 140%);
            color: #fff;
            border-radius: 16px;
            padding: 1.1rem 1.25rem;
            margin-bottom: 1rem;
            box-shadow: 0 8px 24px rgba(8, 33, 73, .18);
        }

        .ocd-hero h4 {
            font-weight: 700;
            margin: 0;
        }

        .ocd-chip {
            display: inline-flex;
            align-items: center;
            gap: .35rem;
            background: rgba(255, 255, 255, .14);
            border: 1px solid rgba(255, 255, 255, .22);
            border-radius: 999px;
            padding: .15rem .65rem;
            font-size: 12px;
            font-weight: 600;
        }

        .ocd-hero .btn-light {
            background: rgba(255, 255, 255, .15);
            border-color: rgba(255, 255, 255, .3);
            color: #fff;
        }

        .ocd-hero .btn-light:hover {
            background: rgba(255, 255, 255, .28);
        }

        .ocd-panel {
            background: #fff;
            border-radius: 12px;
            padding: 1rem 1.1rem;
            box-shadow: 0 2px 10px rgba(8, 33, 73, .06);
            margin-bottom: 1rem;
        }

        /* Di dalam grid, jarak antar panel sudah diatur gutter */
        .row>[class*="col"]>.ocd-panel {
            margin-bottom: 0;
            height: 100%;
        }

        .ocd-panel h6 {
            font-weight: 700;
            color: var(--sb-color);
            margin-bottom: .15rem;
        }

        .ocd-panel .ocd-sub {
            font-size: 12px;
            color: var(--text-secondary);
            margin-bottom: .5rem;
        }

        .ocd-stat {
            background: #fff;
            border-radius: 12px;
            padding: .85rem 1rem;
            box-shadow: 0 2px 10px rgba(8, 33, 73, .06);
            height: 100%;
        }

        .ocd-stat small {
            font-size: 12px;
            color: var(--text-secondary);
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: .35rem;
        }

        .ocd-stat .val {
            font-size: 24px;
            font-weight: 800;
            color: var(--text-primary);
            line-height: 1.2;
            margin-top: .2rem;
        }

        .ocd-stat .foot {
            font-size: 12px;
            color: var(--text-secondary);
        }

        .ocd-dot {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            display: inline-block;
        }

        .ocd-progress {
            height: 6px;
            background: #eef1f6;
            border-radius: 999px;
            overflow: hidden;
            margin-top: .4rem;
        }

        .ocd-progress>div {
            height: 100%;
            background: var(--sb-secondary-color);
            border-radius: 999px;
            width: 0;
            transition: width .8s ease;
        }

        .ocd-tabs .nav-link {
            font-weight: 600;
            font-size: 13px;
            color: var(--text-secondary);
        }

        .ocd-tabs .nav-link.active {
            color: var(--sb-color);
        }

        .ocd-tabs .badge {
            font-size: 11px;
        }

        .txt-kurang {
            color: #c0392b;
            font-weight: 700;
        }

        .txt-lebih {
            color: #1b64be;
            font-weight: 700;
        }

        .ocd-loading {
            position: fixed;
            inset: 0;
            background: rgba(244, 246, 251, .7);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 2000;
            font-weight: 600;
            color: var(--sb-color);
        }

        @media (max-width: 767.98px) {
            .content-wrapper {
                padding: 12px !important;
            }

            .ocd-stat .val {
                font-size: 20px;
            }
        }
    </style>
@endsection

@section('content')
    <div class="ocd-root">
        <div class="ocd-loading" id="ocdLoading"><i class="fas fa-spinner fa-spin me-2"></i> Memuat dashboard...</div>

        <div class="ocd-hero">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                <div>
                    <h4><i class="fas fa-chart-pie"></i> Dashboard Opname per Carton</h4>
                    <div class="d-flex flex-wrap gap-2 mt-2">
                        <span class="ocd-chip"><i class="fas fa-hashtag"></i> {{ $header->no_opname_carton }}</span>
                        @php
                    $tglAwalTs = strtotime($header->tgl_awal);
                    $tglAkhirTs = strtotime($header->tgl_akhir);
                    $jmlHari = intdiv($tglAkhirTs - $tglAwalTs, 86400) + 1;
                    $hariKe = intdiv(strtotime(date('Y-m-d')) - $tglAwalTs, 86400) + 1;
                @endphp
                <span class="ocd-chip" title="Periode opname">
                    <i class="far fa-calendar"></i>
                    {{ date('d-m-Y', $tglAwalTs) }}@if ($tglAkhirTs !== $tglAwalTs) &ndash; {{ date('d-m-Y', $tglAkhirTs) }}@endif
                    &middot; {{ $jmlHari }} hari
                </span>
                @if ($hariKe >= 1 && $hariKe <= $jmlHari)
                    <span class="ocd-chip"><i class="far fa-clock"></i> Hari ke-{{ $hariKe }} dari {{ $jmlHari }}</span>
                @endif
                        <span class="ocd-chip"><i class="fas fa-link"></i> Acuan {{ $header->ref_no_opname }}</span>
                        <span class="ocd-chip"><i class="fas fa-circle" style="font-size:7px"></i> {{ $header->status }}</span>
                    </div>
                    @if ($header->ket)
                        <div class="mt-2" style="font-size:13px;opacity:.85">{{ $header->ket }}</div>
                    @endif
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('opname-carton-fg-stock') }}" class="btn btn-light btn-sm">
                        <i class="fas fa-arrow-left fa-sm"></i> List
                    </a>
                    <a href="{{ route('create-opname-carton-fg-stock') }}?no_opname_carton={{ urlencode($header->no_opname_carton) }}"
                        class="btn btn-light btn-sm">
                        <i class="fas fa-folder-open fa-sm"></i> Buka Scan
                    </a>
                    <button type="button" class="btn btn-light btn-sm" onclick="loadData()" title="Muat ulang">
                        <i class="fas fa-sync-alt fa-sm"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- Angka utama -->
        <div class="row g-3 mb-3">
            <div class="col-6 col-lg">
                <div class="ocd-stat">
                    <small><i class="fas fa-box"></i> Carton Diopname</small>
                    <div class="val" id="sCarton">0</div>
                    <div class="foot">dari <span id="sCartonAcuan">0</span> carton acuan (<span id="sCakupan">0</span>%)</div>
                    <div class="ocd-progress"><div id="sCakupanBar"></div></div>
                </div>
            </div>
            <div class="col-6 col-lg">
                <div class="ocd-stat">
                    <small><i class="fas fa-database"></i> Qty Sistem</small>
                    <div class="val" id="sSistem">0</div>
                    <div class="foot">pcs, dari carton yang diopname</div>
                </div>
            </div>
            <div class="col-6 col-lg">
                <div class="ocd-stat">
                    <small><i class="fas fa-hand-holding"></i> Qty Fisik</small>
                    <div class="val" id="sFisik">0</div>
                    <div class="foot">Selisih bersih <b id="sNet">0</b> pcs</div>
                </div>
            </div>
            <div class="col-6 col-lg">
                <div class="ocd-stat">
                    <small><span class="ocd-dot" style="background:var(--kurang)"></span> Qty Kurang</small>
                    <div class="val txt-kurang" id="sKurang">0</div>
                    <div class="foot">pcs fisik lebih sedikit dari sistem</div>
                </div>
            </div>
            <div class="col-6 col-lg">
                <div class="ocd-stat">
                    <small><span class="ocd-dot" style="background:var(--lebih)"></span> Qty Lebih</small>
                    <div class="val txt-lebih" id="sLebih">0</div>
                    <div class="foot">pcs fisik lebih banyak dari sistem</div>
                </div>
            </div>
            <div class="col-6 col-lg">
                <div class="ocd-stat">
                    <small><i class="fas fa-random"></i> Pindah Pallet</small>
                    <div class="val" id="sPindah">0</div>
                    <div class="foot">carton, pallet scan &ne; sistem</div>
                </div>
            </div>
        </div>

        <!-- Chart -->
        <div class="row g-3">
            <div class="col-lg-4">
                <div class="ocd-panel">
                    <h6><i class="fas fa-chart-pie"></i> Status Carton</h6>
                    <div class="ocd-sub">Semua carton di opname acuan</div>
                    <div id="chartStatus"></div>
                </div>
            </div>
            <div class="col-lg-8">
                <div class="ocd-panel">
                    <h6><i class="fas fa-chart-bar"></i> Selisih per WS</h6>
                    <div class="ocd-sub">10 WS dengan selisih terbesar &middot; kiri = kurang, kanan = lebih (pcs)</div>
                    <div id="chartWs"></div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="ocd-panel">
                    <h6><i class="fas fa-ruler"></i> Selisih per Size</h6>
                    <div class="ocd-sub">Bawah = kurang, atas = lebih (pcs)</div>
                    <div id="chartSize"></div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="ocd-panel">
                    <h6><i class="fas fa-clock"></i> Progres Scan per Jam</h6>
                    <div class="ocd-sub">Jumlah carton yang disimpan tiap jam</div>
                    <div id="chartJam"></div>
                </div>
            </div>
        </div>

        <!-- Tabel detail -->
        <div class="ocd-panel mt-3">
            <ul class="nav nav-tabs ocd-tabs mb-3" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabSelisih" type="button" role="tab">
                        Item Selisih <span class="badge bg-danger" id="bSelisih">0</span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabPindah" type="button" role="tab">
                        Pindah Pallet <span class="badge bg-warning text-dark" id="bPindah">0</span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabBelum" type="button" role="tab">
                        Belum Di-scan <span class="badge bg-secondary" id="bBelum">0</span>
                    </button>
                </li>
            </ul>
            <div class="tab-content">
                <div class="tab-pane fade show active" id="tabSelisih" role="tabpanel">
                    <table class="table table-bordered table-hover nowrap w-100" id="tblSelisih">
                        <thead class="table-primary">
                            <tr class="text-center">
                                <th>No. Carton</th>
                                <th>Pallet</th>
                                <th>Buyer</th>
                                <th>WS</th>
                                <th>Style</th>
                                <th>Color</th>
                                <th>Size</th>
                                <th>Grade</th>
                                <th>Sistem</th>
                                <th>Fisik</th>
                                <th>Selisih</th>
                            </tr>
                        </thead>
                    </table>
                </div>
                <div class="tab-pane fade" id="tabPindah" role="tabpanel">
                    <table class="table table-bordered table-hover nowrap w-100" id="tblPindah">
                        <thead class="table-primary">
                            <tr class="text-center">
                                <th>No. Carton</th>
                                <th>Pallet Sistem</th>
                                <th>Pallet Scan</th>
                                <th>Jml Item</th>
                                <th>Qty Fisik</th>
                                <th>Oleh</th>
                                <th>Waktu</th>
                            </tr>
                        </thead>
                    </table>
                </div>
                <div class="tab-pane fade" id="tabBelum" role="tabpanel">
                    <table class="table table-bordered table-hover nowrap w-100" id="tblBelum">
                        <thead class="table-primary">
                            <tr class="text-center">
                                <th>No. Carton</th>
                                <th>Pallet Sistem</th>
                                <th>Jml Item</th>
                                <th>Qty Sistem</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('custom-script')
    <script src="{{ asset('plugins/apexcharts/apexcharts.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables-responsive/js/dataTables.responsive.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables-responsive/js/responsive.bootstrap4.min.js') }}"></script>

    <script>
        const NO_OPNAME_CARTON = @json($header->no_opname_carton);

        const css = getComputedStyle(document.querySelector('.ocd-root'));
        const C = {
            good: css.getPropertyValue('--good').trim(),
            critical: css.getPropertyValue('--critical').trim(),
            muted: css.getPropertyValue('--muted-mark').trim(),
            kurang: css.getPropertyValue('--kurang').trim(),
            lebih: css.getPropertyValue('--lebih').trim(),
            text: css.getPropertyValue('--text-secondary').trim(),
        };

        function angka(n) {
            return Number(n ?? 0).toLocaleString('id-ID');
        }

        function tanda(n) {
            n = Number(n);
            return (n > 0 ? '+' : '') + angka(n);
        }

        // Gaya dasar semua chart: grid samar, sumbu tenang, tanpa toolbar
        const base = {
            chart: {
                fontFamily: 'inherit',
                toolbar: { show: false },
                animations: { enabled: true, speed: 500 },
            },
            grid: { borderColor: '#eef1f6', strokeDashArray: 3 },
            dataLabels: { enabled: false },
            noData: { text: 'Belum ada data', style: { color: C.text } },
            legend: { position: 'top', horizontalAlign: 'left', labels: { colors: C.text } },
        };

        let chartStatus, chartWs, chartSize, chartJam;

        function initCharts() {
            chartStatus = new ApexCharts(document.querySelector('#chartStatus'), {
                ...base,
                chart: { ...base.chart, type: 'donut', height: 300 },
                series: [],
                labels: ['Sesuai', 'Selisih', 'Belum di-scan'],
                colors: [C.good, C.critical, C.muted],
                stroke: { width: 2, colors: ['#fff'] },
                legend: {
                    position: 'bottom',
                    labels: { colors: C.text },
                    formatter: (name, opts) => `${name}: <b>${angka(opts.w.globals.series[opts.seriesIndex])}</b>`,
                },
                plotOptions: {
                    pie: {
                        donut: {
                            size: '68%',
                            labels: {
                                show: true,
                                total: {
                                    show: true,
                                    label: 'Diopname',
                                    color: C.text,
                                    formatter: (w) => angka(w.globals.series[0] + w.globals.series[1]),
                                },
                            },
                        },
                    },
                },
                tooltip: { y: { formatter: (v) => angka(v) + ' carton' } },
            });

            // Diverging: kurang ditampilkan negatif (kiri), lebih positif (kanan), satu sumbu
            chartWs = new ApexCharts(document.querySelector('#chartWs'), {
                ...base,
                chart: { ...base.chart, type: 'bar', height: 320, stacked: true },
                series: [],
                colors: [C.kurang, C.lebih],
                plotOptions: { bar: { horizontal: true, barHeight: '55%', borderRadius: 4, borderRadiusApplication: 'end' } },
                stroke: { width: 2, colors: ['#fff'] },
                xaxis: { labels: { formatter: (v) => angka(Math.abs(v)), style: { colors: C.text } } },
                yaxis: { labels: { style: { colors: C.text }, maxWidth: 160 } },
                tooltip: { shared: false, y: { formatter: (v) => angka(Math.abs(v)) + ' pcs' } },
            });

            chartSize = new ApexCharts(document.querySelector('#chartSize'), {
                ...base,
                chart: { ...base.chart, type: 'bar', height: 280, stacked: true },
                series: [],
                colors: [C.kurang, C.lebih],
                plotOptions: { bar: { columnWidth: '45%', borderRadius: 4, borderRadiusApplication: 'end' } },
                stroke: { width: 2, colors: ['#fff'] },
                yaxis: { labels: { formatter: (v) => angka(Math.abs(v)), style: { colors: C.text } } },
                xaxis: { labels: { style: { colors: C.text } } },
                tooltip: { shared: false, y: { formatter: (v) => angka(Math.abs(v)) + ' pcs' } },
            });

            chartJam = new ApexCharts(document.querySelector('#chartJam'), {
                ...base,
                chart: { ...base.chart, type: 'bar', height: 280 },
                series: [],
                colors: [C.lebih],
                legend: { show: false },
                plotOptions: { bar: { columnWidth: '45%', borderRadius: 4, borderRadiusApplication: 'end' } },
                yaxis: { labels: { formatter: (v) => angka(v), style: { colors: C.text } }, forceNiceScale: true },
                xaxis: { labels: { style: { colors: C.text }, rotate: -45 } },
                tooltip: { y: { formatter: (v) => angka(v) + ' carton' } },
            });

            chartStatus.render();
            chartWs.render();
            chartSize.render();
            chartJam.render();
        }

        let tblSelisih, tblPindah, tblBelum;

        function initTables() {
            let opsi = { ordering: true, scrollX: true, pageLength: 10, data: [], columnDefs: [{ className: 'dt-center', targets: '_all' }] };

            tblSelisih = $('#tblSelisih').DataTable({
                ...opsi,
                order: [[0, 'asc']],
                columns: [
                    { data: 'no_carton' },
                    { data: 'no_pallet' },
                    { data: 'buyer', defaultContent: '-' },
                    { data: 'ws', defaultContent: '-' },
                    { data: 'styleno', defaultContent: '-' },
                    { data: 'color', defaultContent: '-' },
                    { data: 'size', defaultContent: '-' },
                    { data: 'grade', defaultContent: '-' },
                    { data: 'qty_sistem', render: (v, t) => t === 'display' ? angka(v) : Number(v) },
                    { data: 'qty_fisik', render: (v, t) => t === 'display' ? angka(v) : Number(v) },
                    {
                        data: 'selisih',
                        render: (v, t) => t === 'display' ?
                            `<span class="${Number(v) < 0 ? 'txt-kurang' : 'txt-lebih'}">${tanda(v)}</span>` : Number(v)
                    },
                ],
            });

            tblPindah = $('#tblPindah').DataTable({
                ...opsi,
                columns: [
                    { data: 'no_carton' },
                    { data: 'no_pallet_sistem' },
                    { data: 'no_pallet' },
                    { data: 'jml_item' },
                    { data: 'qty_fisik', render: (v, t) => t === 'display' ? angka(v) : Number(v) },
                    { data: 'created_by', defaultContent: '-' },
                    { data: 'waktu', defaultContent: '-' },
                ],
            });

            tblBelum = $('#tblBelum').DataTable({
                ...opsi,
                columns: [
                    { data: 'no_carton' },
                    { data: 'no_pallet', defaultContent: '-' },
                    { data: 'jml_item' },
                    { data: 'qty_sistem', render: (v, t) => t === 'display' ? angka(v) : Number(v) },
                ],
            });

            // Tabel di tab tersembunyi perlu dihitung ulang lebarnya saat tab dibuka
            $('button[data-bs-toggle="tab"]').on('shown.bs.tab', function() {
                $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
            });
        }

        function isiTabel(tbl, rows) {
            tbl.clear().rows.add(rows).draw();
        }

        function loadData() {
            $('#ocdLoading').removeClass('d-none').addClass('d-flex');

            $.get('{{ route('dashboard-data-opname-carton-fg-stock') }}', { no_opname_carton: NO_OPNAME_CARTON })
                .done(function(res) {
                    let s = res.summary;
                    let cakupan = s.carton_acuan > 0 ? (s.carton_scan / s.carton_acuan * 100) : 0;
                    let net = s.qty_fisik - s.qty_sistem;

                    $('#sCarton').text(angka(s.carton_scan));
                    $('#sCartonAcuan').text(angka(s.carton_acuan));
                    $('#sCakupan').text(cakupan.toLocaleString('id-ID', { maximumFractionDigits: 1 }));
                    $('#sCakupanBar').css('width', Math.min(cakupan, 100) + '%');
                    $('#sSistem').text(angka(s.qty_sistem));
                    $('#sFisik').text(angka(s.qty_fisik));
                    $('#sNet').text(tanda(net)).attr('class', net < 0 ? 'txt-kurang' : (net > 0 ? 'txt-lebih' : ''));
                    $('#sKurang').text(angka(s.qty_kurang));
                    $('#sLebih').text(angka(s.qty_lebih));
                    $('#sPindah').text(angka(s.carton_pindah));

                    let belum = Math.max(s.carton_acuan - s.carton_scan, 0);
                    chartStatus.updateSeries([s.carton_sesuai, s.carton_selisih, belum]);

                    chartWs.updateOptions({
                        xaxis: { categories: res.per_ws.map(r => r.ws ?? '-') },
                    });
                    chartWs.updateSeries([
                        { name: 'Kurang', data: res.per_ws.map(r => -Number(r.qty_kurang)) },
                        { name: 'Lebih', data: res.per_ws.map(r => Number(r.qty_lebih)) },
                    ]);

                    chartSize.updateOptions({
                        xaxis: { categories: res.per_size.map(r => r.size ?? '-') },
                    });
                    chartSize.updateSeries([
                        { name: 'Kurang', data: res.per_size.map(r => -Number(r.qty_kurang)) },
                        { name: 'Lebih', data: res.per_size.map(r => Number(r.qty_lebih)) },
                    ]);

                    chartJam.updateOptions({
                        xaxis: { categories: res.per_jam.map(r => r.jam) },
                    });
                    chartJam.updateSeries([{ name: 'Carton', data: res.per_jam.map(r => Number(r.jml_carton)) }]);

                    isiTabel(tblSelisih, res.item_selisih);
                    isiTabel(tblPindah, res.carton_pindah);
                    isiTabel(tblBelum, res.belum_scan);

                    $('#bSelisih').text(angka(res.item_selisih.length));
                    $('#bPindah').text(angka(res.carton_pindah.length));
                    $('#bBelum').text(angka(res.belum_scan.length));
                })
                .fail(function(xhr) {
                    Swal.fire({ icon: 'error', title: xhr.responseJSON?.message ?? 'Gagal memuat dashboard.' });
                })
                .always(function() {
                    $('#ocdLoading').removeClass('d-flex').addClass('d-none');
                });
        }

        $(function() {
            initCharts();
            initTables();
            loadData();
        });
    </script>
@endsection
