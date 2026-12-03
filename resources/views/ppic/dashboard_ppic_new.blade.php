@extends('layouts.index')

@section('custom-link')
    <!-- Select2 -->
    <link rel="stylesheet" href="{{ asset('plugins/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css') }}">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        #dpp{
            --navy:#0b1f3f; --navy-2:#13305e; --teal:#0ea5a4;
            --bg:#f3f6fa; --card:#ffffff; --ink:#18212f; --muted:#667085; --line:#e4e9f0; --line-2:#eef2f7;
            --blue:#2563eb; --blue-lt:#eaf1ff;
            --green:#16a34a; --green-lt:#e8f7ee;
            --amber:#d97706; --amber-lt:#fff4e0;
            --violet:#7c3aed; --violet-lt:#f2ecff;
            background:var(--bg);font-family:"Plus Jakarta Sans",Arial,sans-serif;color:var(--ink);font-size:14px;
        }
        #dpp *{box-sizing:border-box}
        #dpp .wrap{padding:4px 20px 40px}
        #dpp .num{font-variant-numeric:tabular-nums}

        /* HEADER */
        #dpp .ph{display:flex;align-items:flex-end;justify-content:space-between;gap:16px;flex-wrap:wrap;margin-bottom:14px}
        #dpp .crumb{font-size:12.5px;color:var(--muted);margin-bottom:4px}
        #dpp .ph h1{margin:0;font-size:24px;font-weight:800;letter-spacing:-.3px}
        #dpp .ph p{margin:4px 0 0;color:var(--muted)}
        #dpp .ph .acts{display:flex;align-items:center;gap:8px}
        #dpp .ph .acts .sel{min-width:170px}
        #dpp .mbtn{border:1px solid var(--line);background:#fff;border-radius:10px;height:38px;padding:0 14px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:7px;white-space:nowrap}
        #dpp .mbtn:hover{border-color:#cdd5df;background:#fafbfc}

        /* KPI */
        #dpp .kpis{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:18px}
        #dpp .kpi{border-radius:16px;padding:18px 18px;display:flex;gap:14px;align-items:flex-start;color:#fff;position:relative;overflow:hidden;box-shadow:0 8px 22px rgba(30,41,59,.14)}
        #dpp .kpi::after{content:"";position:absolute;right:-30px;top:-30px;width:110px;height:110px;border-radius:50%;background:rgba(255,255,255,.12)}
        #dpp .kpi.k-blue{background:linear-gradient(135deg,#3b82f6,#1d4ed8)}
        #dpp .kpi.k-amber{background:linear-gradient(135deg,#f59e0b,#ea580c)}
        #dpp .kpi.k-violet{background:linear-gradient(135deg,#a855f7,#6d28d9)}
        #dpp .kpi .ico{width:44px;height:44px;border-radius:12px;display:grid;place-items:center;font-size:18px;flex:0 0 auto;background:rgba(255,255,255,.22);color:#fff}
        #dpp .kpi .lbl{font-size:12.5px;color:rgba(255,255,255,.88);font-weight:600}
        #dpp .kpi .val{font-size:26px;font-weight:800;margin-top:2px;letter-spacing:-.5px;line-height:1.2}
        #dpp .kpi .sub{font-size:12px;color:rgba(255,255,255,.85);margin-top:2px}
        #dpp .kpi .body{flex:1;min-width:0;position:relative;z-index:1}
        /* loading angka */
        #dpp .mini-spin{display:inline-block;width:24px;height:24px;border:3px solid rgba(255,255,255,.35);border-top-color:#fff;border-radius:50%;animation:dpp-spin .8s linear infinite;vertical-align:-4px}
        @keyframes dpp-spin{to{transform:rotate(360deg)}}
        #dpp .val.muncul{animation:dpp-fade .35s ease}
        @keyframes dpp-fade{from{opacity:0;transform:translateY(4px)}to{opacity:1;transform:none}}

        /* CARD */
        #dpp .mcard{background:var(--card);border:1px solid var(--line);border-radius:16px;box-shadow:0 6px 24px rgba(63,95,143,.06);margin-bottom:18px}
        #dpp .mcard .hd{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:14px 18px;border-bottom:1px solid var(--line-2);flex-wrap:wrap}
        #dpp .mcard .hd b{font-size:15px}
        #dpp .mcard .hd span{font-size:12.5px;color:var(--muted)}
        #dpp .mcard .bd{padding:14px 18px}

        @media (max-width:768px){#dpp .kpis{grid-template-columns:1fr}}
    </style>
@endsection

@section('content')
<div id="dpp">
    <div class="wrap">
        {{-- HEADER --}}
        <div class="ph">
            <div>
                <div class="crumb">PPIC / Dashboard</div>
                <h1>Dashboard PPIC</h1>
                <p>Ringkasan order tahun {{ $thn }}</p>
            </div>
            <div class="acts">
                <div class="sel">
                    <select class="form-control select2bs4 form-control-sm" id="cbobln" name="cbobln" style="width:100%;">
                        @foreach ($data_bulan as $databulan)
                            <option value="{{ $databulan->isi }}">{{ $databulan->tampil }} {{ $thn }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="button" class="mbtn" onclick="reloadAll()"><i class="fas fa-sync-alt"></i> Refresh</button>
            </div>
        </div>

        {{-- KPI --}}
        <div class="kpis">
            <div class="kpi k-blue">
                <div class="ico"><i class="fas fa-shopping-cart"></i></div>
                <div class="body">
                    <div class="lbl">Total Qty Order</div>
                    <div class="val num" id="qty_order">0</div>
                    <div class="sub">Pcs, Shipment <span class="lbl-bln"></span></div>
                </div>
            </div>
            <div class="kpi k-amber">
                <div class="ico"><i class="fas fa-list"></i></div>
                <div class="body">
                    <div class="lbl">Total PO</div>
                    <div class="val num" id="tot_po">0</div>
                    <div class="sub">PO</div>
                </div>
            </div>
            <div class="kpi k-violet">
                <div class="ico"><i class="fas fa-user-tag"></i></div>
                <div class="body">
                    <div class="lbl">Total Buyer</div>
                    <div class="val num" id="tot_buyer">0</div>
                    <div class="sub">Buyer</div>
                </div>
            </div>
        </div>

        {{-- CHART --}}
        <div class="mcard">
            <div class="hd">
                <div>
                    <b>Summary Order {{ $thn }}</b><br>
                    <span>Berdasarkan tanggal shipment {{ $thn }} &middot; klik batang untuk memilih bulan</span>
                </div>
            </div>
            <div class="bd">
                <div id="chart"></div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('custom-script')
    <script src="{{ asset('plugins/select2/js/select2.full.min.js') }}"></script>
    <script src="{{ asset('plugins/apexcharts/apexcharts.min.js') }}"></script>
    <script>
        const fmt = (v) => (Number(v) || 0).toLocaleString('id-ID');

        // ===== CHART =====
        let bulanKeys = [];
        const chart = new ApexCharts(document.querySelector("#chart"), {
            series: [{ name: 'Qty Order', data: [] }],
            chart: {
                type: 'bar',
                height: 300,
                fontFamily: 'Plus Jakarta Sans, Arial, sans-serif',
                toolbar: { show: false },
                events: {
                    dataPointSelection: function(e, ctx, cfg) {
                        const bln = bulanKeys[cfg.dataPointIndex];
                        if (bln) $('#cbobln').val(bln).trigger('change');
                    }
                }
            },
            colors: ['#3b82f6', '#06b6d4', '#10b981', '#84cc16', '#eab308', '#f59e0b',
                     '#f97316', '#ef4444', '#ec4899', '#d946ef', '#8b5cf6', '#6366f1'],
            fill: { type: 'gradient', gradient: { shade: 'light', type: 'vertical', shadeIntensity: 0.3, opacityFrom: 1, opacityTo: 0.75, stops: [0, 100] } },
            plotOptions: { bar: { columnWidth: '55%', borderRadius: 6, distributed: true, dataLabels: { position: 'top' } } },
            dataLabels: {
                enabled: true,
                offsetY: -20,
                formatter: (v) => v ? fmt(v) : '',
                style: { fontSize: '11px', fontWeight: 600, colors: ['#475467'] }
            },
            grid: { borderColor: '#eef2f7', strokeDashArray: 4 },
            xaxis: { categories: [], axisBorder: { show: false }, axisTicks: { show: false }, labels: { style: { colors: '#667085' } } },
            yaxis: { labels: { formatter: (v) => fmt(v), style: { colors: '#667085' } } },
            tooltip: { y: { formatter: (v) => fmt(v) + ' pcs' } },
            states: { active: { filter: { type: 'darken', value: 0.75 } } },
            legend: { show: false },
            noData: { text: 'Memuat data...', style: { color: '#667085', fontSize: '13px' } }
        });
        chart.render();

        function loadChart() {
            $.ajax({
                url: '{{ route('get_data_dash_ppic') }}',
                type: 'get',
                dataType: 'json',
                success: function(res) {
                    chart.updateOptions({ xaxis: { categories: res.map(r => r.x) } });
                    chart.updateSeries([{ name: 'Qty Order', data: res.map(r => Number(r.y) || 0) }]);
                }
            });
        }

        // ===== KPI =====
        let totReq = 0;
        function gettot() {
            const reqId = ++totReq; // abaikan respon lama kalau bulan diganti cepat
            const $vals = $('#qty_order, #tot_po, #tot_buyer');
            $vals.removeClass('muncul').html('<span class="mini-spin"></span>');
            $.ajax({
                url: '{{ route('show_tot_dash_ppic') }}',
                method: 'get',
                data: { blnFilter: $('#cbobln').val() },
                dataType: 'json',
                success: function(r) {
                    if (reqId !== totReq) return;
                    r = r || {};
                    $('#qty_order').text(fmt(r.qty_order));
                    $('#tot_po').text(fmt(r.tot_po));
                    $('#tot_buyer').text(fmt(r.tot_buyer));
                },
                error: function() {
                    if (reqId !== totReq) return;
                    $vals.text('-');
                },
                complete: function() {
                    if (reqId !== totReq) return;
                    $vals.addClass('muncul');
                }
            });
        }

        function setLabelBulan() {
            $('.lbl-bln').text($('#cbobln option:selected').text().trim());
        }

        function reloadAll() {
            setLabelBulan();
            gettot();
        }

        $(document).ready(() => {
            bulanKeys = $('#cbobln option').map((i, o) => o.value).get();
            $('#cbobln').select2({ theme: 'bootstrap4', minimumResultsForSearch: Infinity });
            $('#cbobln').val(new Date().getMonth() + 1);
            $('#cbobln').on('change', reloadAll).trigger('change');
            loadChart();
        });
    </script>
@endsection
