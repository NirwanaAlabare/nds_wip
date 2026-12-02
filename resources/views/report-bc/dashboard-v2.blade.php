@extends('layouts.index')

{{-- =============================================================================
     Dashboard BC v2
     Tampilan mengikuti desain "IT Inventory Kawasan Berikat" yang dikirim user
     (slate + biru, gaya Tailwind) - ditulis ulang sebagai CSS biasa yang di-scope
     ke .dbv2 supaya tidak bentrok dengan Bootstrap dan tidak butuh CDN.
     Data per bulan dari Report BC lewat DashboardReportBcController@dataV2
     (App\Services\ReportBc\DashboardBcV2Service), export Excel lewat @exportV2.
     Bagian yang sengaja tidak dipasang: respon/status CEISA, CCTV, kuota
     penjualan lokal, saldo persediaan, akurasi stock opname, posisi WIP,
     audit trail, tombol simulasi input, penangguhan bea BC 2.3.
     ============================================================================= --}}

@section('custom-link')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('plugins/apexcharts/apexcharts.css') }}">
<style>
/* ---------- Bingkai halaman (lepas padding layout supaya header full-width) ---------- */
.content-wrapper { background: #f8fafc !important; padding-top: 0 !important; }
.content-wrapper > .content { padding: 0 !important; }
.content-wrapper > .content > .container-fluid { padding: 0 !important; max-width: none; }

.dbv2 {
    font-family: 'Inter', system-ui, -apple-system, "Segoe UI", sans-serif;
    color: #1e293b; background: #f8fafc;
    -webkit-font-smoothing: antialiased; -moz-osx-font-smoothing: grayscale;
    font-size: 14px; line-height: 1.5;
}
.dbv2 *, .dbv2 *::before, .dbv2 *::after { box-sizing: border-box; }
.dbv2 h1, .dbv2 h2, .dbv2 h3, .dbv2 h4, .dbv2 p { margin: 0; }
.dbv2 button { font-family: inherit; cursor: pointer; }
.dbv2 .wrap { max-width: 1600px; margin: 0 auto; padding: 0 16px; }
@media (min-width: 640px) { .dbv2 .wrap { padding: 0 24px; } }
@media (min-width: 1024px) { .dbv2 .wrap { padding: 0 32px; } }

/* ---------- Header ---------- */
.dbv2 .hd {
    background: #0f172a; color: #fff; border-bottom: 1px solid #1e293b;
    box-shadow: 0 10px 15px -3px rgba(0, 0, 0, .1), 0 4px 6px -4px rgba(0, 0, 0, .1);
    position: sticky; top: 0; z-index: 30;
}
.dbv2 .hd-main { display: flex; flex-direction: column; gap: 12px; padding: 14px 0; }
@media (min-width: 1024px) { .dbv2 .hd-main { flex-direction: row; align-items: center; justify-content: space-between; } }
.dbv2 .hd-id { display: flex; align-items: flex-start; gap: 14px; }
@media (min-width: 640px) { .dbv2 .hd-id { align-items: center; } }
.dbv2 .hd-logo {
    width: 44px; height: 44px; flex-shrink: 0; border-radius: 12px;
    display: flex; align-items: center; justify-content: center;
    background: linear-gradient(to bottom right, #2563eb, #4338ca);
    border: 1px solid rgba(96, 165, 250, .3);
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, .1), 0 2px 4px -2px rgba(0, 0, 0, .1);
}
.dbv2 .hd-logo i { font-size: 20px; color: #fff; }
.dbv2 .hd-titlerow { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
.dbv2 .hd-title { font-size: 16px; line-height: 24px; font-weight: 700; letter-spacing: -.025em; color: #fff; }
@media (min-width: 640px) { .dbv2 .hd-title { font-size: 18px; line-height: 28px; } }
.dbv2 .hd-meta { display: flex; flex-wrap: wrap; align-items: center; gap: 4px 12px; font-size: 12px; line-height: 16px; color: #cbd5e1; margin-top: 2px; }
.dbv2 .hd-meta .co { font-weight: 500; color: #fbbf24; }
.dbv2 .hd-meta .co i { margin-right: 4px; }
.dbv2 .hd-meta .sep { display: none; color: #475569; }
@media (min-width: 640px) { .dbv2 .hd-meta .sep { display: inline; } }
.dbv2 .hd-right { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; font-size: 12px; }
@media (min-width: 640px) { .dbv2 .hd-right { gap: 12px; } }
.dbv2 .hd-pill {
    display: none; align-items: center; gap: 8px; padding: 6px 12px; border-radius: 8px;
    background: rgba(30, 41, 59, .9); border: 1px solid #334155;
}
@media (min-width: 1280px) { .dbv2 .hd-pill { display: flex; } }
.dbv2 .hd-avatar { width: 24px; height: 24px; border-radius: 9999px; background: #4f46e5; display: flex; align-items: center; justify-content: center; font-size: 11px; font-weight: 700; }
.dbv2 .hd-pill .k { font-size: 10px; color: #94a3b8; line-height: 1; }
.dbv2 .hd-pill .v { font-weight: 500; color: #e2e8f0; line-height: 1.25; margin-top: 2px; }

/* filter bar */
.dbv2 .hd-filter { display: flex; flex-direction: column; justify-content: space-between; gap: 12px; padding: 10px 0; border-top: 1px solid #1e293b; }
@media (min-width: 768px) { .dbv2 .hd-filter { flex-direction: row; align-items: center; } }
.dbv2 .hd-filter .grp { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
.dbv2 .date-box { display: flex; align-items: center; background: #1e293b; border: 1px solid #334155; border-radius: 8px; padding: 6px 10px; font-size: 12px; }
.dbv2 .date-box i { color: #94a3b8; margin-right: 8px; }
.dbv2 .date-box { flex-wrap: wrap; row-gap: 4px; }
.dbv2 .date-box .k { color: #94a3b8; margin-right: 6px; }
.dbv2 .date-box .s { color: #64748b; margin: 0 8px; }
.dbv2 .date-box select { background: transparent; border: 0; color: #fff; font-size: 12px; font-weight: 500; outline: none; color-scheme: dark; font-family: inherit; cursor: pointer; padding: 0 2px; }
.dbv2 .date-box select + select { margin-left: 4px; }
.dbv2 .date-box select option { background: #1e293b; color: #fff; }
.dbv2 .search { position: relative; flex: 1 1 auto; }
@media (min-width: 640px) { .dbv2 .search { flex: 0 0 288px; width: 288px; } }
.dbv2 .search i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 12px; }
.dbv2 .search input {
    width: 100%; background: #1e293b; border: 1px solid #334155; color: #fff; font-size: 12px;
    border-radius: 8px; padding: 6px 12px 6px 32px; outline: none; transition: border-color .15s; font-family: inherit;
}
.dbv2 .search input::placeholder { color: #94a3b8; }
.dbv2 .search input:focus { border-color: #3b82f6; }
.dbv2 .btn-blue, .dbv2 .btn-dark {
    display: inline-flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 500;
    padding: 6px 12px; border-radius: 8px; transition: background-color .15s; border: 0; line-height: 16px;
}
.dbv2 .btn-blue { background: #2563eb; color: #fff; box-shadow: 0 1px 2px 0 rgba(0, 0, 0, .05); }
.dbv2 .btn-blue:hover { background: #3b82f6; }
.dbv2 .btn-dark { background: #1e293b; color: #e2e8f0; border: 1px solid #334155; }
.dbv2 .btn-dark:hover { background: #334155; }
.dbv2 .btn-blue:disabled, .dbv2 .btn-dark:disabled { opacity: .65; cursor: wait; }

/* ---------- Main ---------- */
.dbv2 main.wrap { padding-top: 24px; padding-bottom: 24px; display: flex; flex-direction: column; gap: 24px; }

/* KPI */
.dbv2 .kpis { display: grid; grid-template-columns: minmax(0, 1fr); gap: 16px; }
@media (min-width: 640px) { .dbv2 .kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } .dbv2 .kpis .kpi:last-child { grid-column: span 2 / span 2; } }
@media (min-width: 1024px) { .dbv2 .kpis { grid-template-columns: repeat(3, minmax(0, 1fr)); } .dbv2 .kpis .kpi:last-child { grid-column: auto; } }
.dbv2 .kpi {
    background: #fff; border-radius: 12px; padding: 20px; border: 1px solid #e2e8f0;
    box-shadow: 0 1px 2px 0 rgba(0, 0, 0, .05); transition: box-shadow .15s;
}
.dbv2 .kpi:hover { box-shadow: 0 4px 6px -1px rgba(0, 0, 0, .1), 0 2px 4px -2px rgba(0, 0, 0, .1); }
.dbv2 .kpi-top { display: flex; align-items: flex-start; justify-content: space-between; }
.dbv2 .kpi-lbl { font-size: 12px; line-height: 16px; font-weight: 600; text-transform: uppercase; letter-spacing: .05em; color: #64748b; }
.dbv2 .kpi-val { font-size: 24px; line-height: 32px; font-weight: 700; color: #0f172a; margin-top: 4px; font-variant-numeric: tabular-nums; }
.dbv2 .kpi-ico { width: 40px; height: 40px; flex-shrink: 0; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 18px; }
.dbv2 .kpi-ico.blue { background: #eff6ff; color: #2563eb; }
.dbv2 .kpi-ico.indigo { background: #eef2ff; color: #4f46e5; }
.dbv2 .kpi-ico.amber { background: #fffbeb; color: #d97706; }
.dbv2 .kpi-foot { margin-top: 12px; padding-top: 12px; border-top: 1px solid #f1f5f9; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 6px; font-size: 12px; line-height: 16px; }
.dbv2 .kpi-foot .docs { font-weight: 500; color: #334155; }
.dbv2 .kpi-foot .muted { color: #475569; }
.dbv2 .kpi-foot .ok { color: #059669; font-weight: 600; }
.dbv2 .kpi-foot .chips { display: flex; flex-wrap: wrap; gap: 4px; }
.dbv2 .tag { padding: 2px 6px; border-radius: 4px; font-weight: 500; font-size: 10px; line-height: 14px; }

/* warna per jenis BC (sama dengan getDocBadge di desain) */
.dbv2 .c-bc23 { background: #dbeafe; color: #1e40af; border-color: #bfdbfe; }
.dbv2 .c-bc40 { background: #e0e7ff; color: #3730a3; border-color: #c7d2fe; }
.dbv2 .c-bc27 { background: #e0f2fe; color: #075985; border-color: #bae6fd; }
.dbv2 .c-bc262 { background: #ccfbf1; color: #115e59; border-color: #99f6e4; }
.dbv2 .c-bc30 { background: #d1fae5; color: #065f46; border-color: #a7f3d0; }
.dbv2 .c-bc33 { background: #cffafe; color: #155e75; border-color: #a5f3fc; }
.dbv2 .c-bc25 { background: #fef3c7; color: #92400e; border-color: #fde68a; }
.dbv2 .c-bc41 { background: #f3e8ff; color: #6b21a8; border-color: #e9d5ff; }
.dbv2 .c-bc261 { background: #ffedd5; color: #9a3412; border-color: #fed7aa; }
.dbv2 .c-def { background: #f1f5f9; color: #1e293b; border-color: #e2e8f0; }
.dbv2 .doc-badge { padding: 2px 8px; border-radius: 4px; font-weight: 700; font-size: 11px; line-height: 16px; border: 1px solid; white-space: nowrap; }

/* ---------- Kartu laporan & tab ---------- */
.dbv2 .card-x { background: #fff; border-radius: 12px; border: 1px solid #e2e8f0; box-shadow: 0 1px 2px 0 rgba(0, 0, 0, .05); overflow: hidden; }
.dbv2 .tabbar { border-bottom: 1px solid #e2e8f0; background: rgba(248, 250, 252, .7); overflow-x: auto; }
.dbv2 .tabbar nav { display: flex; white-space: nowrap; padding: 0 8px; }
.dbv2 .tab-btn {
    display: flex; align-items: center; gap: 8px; padding: 14px 16px; border: 0; background: transparent;
    font-size: 12px; line-height: 16px; color: #475569; transition: color .15s, background-color .15s;
}
@media (min-width: 640px) { .dbv2 .tab-btn { font-size: 14px; line-height: 20px; } }
.dbv2 .tab-btn:hover { color: #2563eb; }
.dbv2 .tab-btn.tab-active { border-bottom: 3px solid #2563eb; color: #1d4ed8; font-weight: 600; background-color: #eff6ff; }
.dbv2 .tab-body { padding: 16px; }
@media (min-width: 640px) { .dbv2 .tab-body { padding: 24px; } }
.dbv2 .tab-pane { display: flex; flex-direction: column; gap: 16px; }
.dbv2 .tab-pane.lg-gap { gap: 24px; }
.dbv2 .tab-pane.hidden { display: none; }

.dbv2 .pane-hd { display: flex; flex-direction: column; justify-content: space-between; gap: 12px; }
@media (min-width: 768px) { .dbv2 .pane-hd { flex-direction: row; align-items: center; } }
.dbv2 .pane-hd.line { padding-bottom: 12px; border-bottom: 1px solid #f1f5f9; gap: 8px; }
.dbv2 .pane-hd h2 { font-size: 16px; line-height: 24px; font-weight: 700; color: #0f172a; }
@media (min-width: 640px) { .dbv2 .pane-hd h2 { font-size: 18px; line-height: 28px; } }
.dbv2 .pane-hd p { font-size: 12px; line-height: 16px; color: #64748b; }
.dbv2 .pane-tools { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
.dbv2 .pane-tools label { font-size: 12px; font-weight: 500; color: #475569; margin: 0; }
.dbv2 .sel {
    background: #fff; border: 1px solid #cbd5e1; color: #334155; font-size: 12px; border-radius: 8px;
    padding: 6px 12px; outline: none; font-family: inherit;
}
.dbv2 .sel:focus { border-color: #3b82f6; }
.dbv2 .pill-blue { display: inline-flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 500; background: #eff6ff; color: #1d4ed8; padding: 4px 12px; border-radius: 9999px; border: 1px solid #bfdbfe; white-space: nowrap; }
.dbv2 .rumus { font-size: 12px; color: #475569; background: #f1f5f9; padding: 6px 12px; border-radius: 8px; }
.dbv2 .sub-btn { padding: 6px 12px; border-radius: 8px; font-size: 12px; font-weight: 500; background: #f1f5f9; color: #334155; border: 0; transition: background-color .15s; line-height: 16px; }
.dbv2 .sub-btn:hover { background: #e2e8f0; }
.dbv2 .sub-btn.on { background: #2563eb; color: #fff; font-weight: 600; }

/* ringkasan */
.dbv2 .grid-3 { display: grid; grid-template-columns: minmax(0, 1fr); gap: 24px; }
@media (min-width: 1024px) { .dbv2 .grid-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); } .dbv2 .span-2 { grid-column: span 2 / span 2; } }
.dbv2 .grid-2 { display: grid; grid-template-columns: minmax(0, 1fr); gap: 24px; }
@media (min-width: 1024px) { .dbv2 .grid-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
.dbv2 .chart-box { background: rgba(248, 250, 252, .6); border: 1px solid rgba(226, 232, 240, .8); border-radius: 12px; padding: 16px; min-width: 0; }
.dbv2 .chart-hd { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 12px; }
.dbv2 .chart-hd h3 { font-size: 14px; line-height: 20px; font-weight: 700; color: #1e293b; }
.dbv2 .chart-hd span { font-size: 12px; color: #64748b; white-space: nowrap; }
.dbv2 .chart-area { position: relative; height: 256px; width: 100%; }
.dbv2 .chart-msg { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; gap: 8px; padding: 16px; text-align: center; font-size: 12px; color: #94a3b8; }
.dbv2 .chart-msg i { color: #2563eb; }

.dbv2 .box { border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden; background: #fff; }
.dbv2 .box-hd { background: #f8fafc; padding: 12px 16px; border-bottom: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between; gap: 8px; }
.dbv2 .box-hd h4, .dbv2 .box-pad h4 { font-size: 14px; line-height: 20px; font-weight: 700; color: #1e293b; }
.dbv2 .box-hd h4 i, .dbv2 .box-pad h4 i { margin-right: 6px; }
.dbv2 .tag-sync { font-size: 11px; font-weight: 600; color: #047857; background: #d1fae5; padding: 2px 8px; border-radius: 4px; white-space: nowrap; }
.dbv2 .doc-list { font-size: 12px; line-height: 16px; }
.dbv2 .doc-row { padding: 14px; display: flex; align-items: center; justify-content: space-between; gap: 12px; border-top: 1px solid #f1f5f9; cursor: pointer; }
.dbv2 .doc-row:first-child { border-top: 0; }
.dbv2 .doc-row:hover { background: #f8fafc; }
.dbv2 .doc-row .t { font-weight: 600; color: #1e293b; }
.dbv2 .doc-row .s { color: #64748b; margin-top: 2px; }
.dbv2 .doc-row .p { padding: 4px 10px; border-radius: 9999px; font-weight: 600; white-space: nowrap; }
.dbv2 .p-in { background: #dbeafe; color: #1e40af; }
.dbv2 .p-out { background: #d1fae5; color: #065f46; }
.dbv2 .box-pad { padding: 16px; display: flex; flex-direction: column; gap: 16px; }
.dbv2 .bar-grp { font-size: 11px; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; color: #94a3b8; margin-bottom: -8px; }
.dbv2 .bar-item .lbl { display: flex; justify-content: space-between; gap: 8px; font-size: 12px; line-height: 16px; margin-bottom: 4px; }
.dbv2 .bar-item .lbl span:first-child { font-weight: 500; color: #334155; }
.dbv2 .bar-item .lbl span:last-child { font-weight: 700; color: #0f172a; white-space: nowrap; font-variant-numeric: tabular-nums; }
.dbv2 .bar-track { width: 100%; background: #e2e8f0; border-radius: 9999px; height: 8px; }
.dbv2 .bar-fill { height: 8px; border-radius: 9999px; }
.dbv2 .bar-item .lbl .note { font-size: 11px; font-weight: 400; color: #64748b; }
.dbv2 .v2-info { background: rgba(239, 246, 255, .8); border: 1px solid #bfdbfe; border-radius: 8px; padding: 12px; font-size: 12px; color: #1e3a8a; display: flex; align-items: flex-start; gap: 10px; }
.dbv2 .v2-info i { color: #2563eb; margin-top: 2px; }

/* tabel */
.dbv2 .tbl-wrap { overflow-x: auto; border: 1px solid #e2e8f0; border-radius: 12px; }
.dbv2 table.t { width: 100%; text-align: left; border-collapse: collapse; font-size: 12px; line-height: 16px; }
.dbv2 table.t thead tr { background: #0f172a; color: #fff; text-transform: uppercase; letter-spacing: .05em; font-size: 11px; }
.dbv2 table.t th { padding: 12px; border-right: 1px solid #334155; font-weight: 700; white-space: nowrap; }
.dbv2 table.t.mut th { padding: 12px 10px; }
.dbv2 table.t th:last-child { border-right: 0; }
/* style.css global memaksa td, th { font-size: 13.5px !important } dan th { vertical-align: bottom !important } */
.dbv2 table.t td { font-size: 12px !important; }
.dbv2 table.t thead th { font-size: 11px !important; vertical-align: middle !important; }
.dbv2 table.t td .dt { font-size: 11px; }
.dbv2 table.t td .kat-sm { font-size: 10px; }
.dbv2 table.t th.c { text-align: center; }
.dbv2 table.t th.r { text-align: right; }
.dbv2 table.t th.in { color: #6ee7b7; }
.dbv2 table.t th.out { color: #fcd34d; }
.dbv2 table.t th.akhir { background: #1e293b; }
.dbv2 table.t tbody { background: #fff; }
.dbv2 table.t tbody tr { border-top: 1px solid #e2e8f0; transition: background-color .15s; }
.dbv2 table.t tbody tr:first-child { border-top: 0; }
.dbv2 table.t tbody tr:hover { background: #f8fafc; }
.dbv2 table.t tbody tr.click { cursor: pointer; }
.dbv2 table.t tbody tr.click:hover { background: rgba(239, 246, 255, .7); }
.dbv2 table.t td { padding: 10px 12px; border-right: 1px solid #f1f5f9; vertical-align: middle; }
.dbv2 table.t.mut td { padding: 10px; }
.dbv2 table.t td:last-child { border-right: 0; }
.dbv2 .no { text-align: center; color: #64748b; }
.dbv2 .nopen { font-weight: 600; color: #0f172a; }
.dbv2 .dt { font-size: 11px; color: #64748b; }
.dbv2 .bukti { font-weight: 500; color: #1e293b; }
.dbv2 .kode { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-weight: 600; color: #1d4ed8; white-space: nowrap; }
.dbv2 .kode.out { color: #4338ca; }
.dbv2 .nama { font-weight: 500; color: #1e293b; }
.dbv2 .kat-sm { font-size: 10px; letter-spacing: .04em; text-transform: uppercase; color: #64748b; margin-top: 2px; }
.dbv2 .sat { text-align: center; color: #475569; }
.dbv2 .jml { text-align: right; font-weight: 600; color: #0f172a; font-variant-numeric: tabular-nums; }
.dbv2 .nilai { text-align: right; font-weight: 500; color: #1e293b; white-space: nowrap; font-variant-numeric: tabular-nums; }
.dbv2 .pihak { color: #475569; }
.dbv2 .m-awal { text-align: right; color: #334155; font-variant-numeric: tabular-nums; }
.dbv2 .m-in { text-align: right; font-weight: 500; color: #047857; font-variant-numeric: tabular-nums; }
.dbv2 .m-out { text-align: right; font-weight: 500; color: #b45309; font-variant-numeric: tabular-nums; }
.dbv2 .m-adj { text-align: right; color: #475569; font-variant-numeric: tabular-nums; }
.dbv2 .m-akhir { text-align: right; font-weight: 700; color: #0f172a; background: rgba(248, 250, 252, .8); font-variant-numeric: tabular-nums; }
.dbv2 .m-na { text-align: right; color: #94a3b8; }
.dbv2 .m-ket { color: #475569; }
.dbv2 .cat-badge { padding: 2px 8px; border-radius: 4px; font-size: 10px; font-weight: 700; white-space: nowrap; }
.dbv2 .cat-scrap { background: #fef3c7; color: #92400e; }
.dbv2 .cat-spare { background: #e0f2fe; color: #075985; }
.dbv2 .cat-mesin { background: #e0e7ff; color: #3730a3; }
.dbv2 .cat-kantor { background: #f3e8ff; color: #6b21a8; }
.dbv2 .empty { padding: 32px 12px !important; text-align: center; color: #94a3b8; }
.dbv2 .empty.load { color: #64748b; }
.dbv2 .empty.load i { color: #2563eb; margin-right: 8px; }
.dbv2 .empty.err { color: #b91c1c; }
.dbv2 .doc-list .empty, .dbv2 .box-pad .empty { padding: 28px 12px; text-align: center; color: #94a3b8; font-size: 12px; }

/* footer tabel: info baris & paginasi */
.dbv2 .tbl-foot { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px 16px; font-size: 12px; color: #64748b; }
.dbv2 .tbl-foot:empty { display: none; }
.dbv2 .tbl-foot strong { color: #0f172a; font-weight: 600; font-variant-numeric: tabular-nums; }
.dbv2 .pager { display: flex; align-items: center; gap: 6px; }
.dbv2 .pager .sel { padding: 5px 8px; }
.dbv2 .pg-btn { width: 30px; height: 30px; display: inline-flex; align-items: center; justify-content: center; border-radius: 8px; border: 1px solid #cbd5e1; background: #fff; color: #334155; font-size: 12px; padding: 0; transition: all .15s; }
.dbv2 .pg-btn:hover:not(:disabled) { background: #eff6ff; border-color: #93c5fd; color: #1d4ed8; }
.dbv2 .pg-btn:disabled { opacity: .4; cursor: default; }
.dbv2 .pg-info { min-width: 88px; text-align: center; color: #334155; font-variant-numeric: tabular-nums; }

/* ---------- Modal detail ---------- */
.dbv2-modal { position: fixed; inset: 0; background: rgba(15, 23, 42, .6); backdrop-filter: blur(2px); z-index: 1050; display: none; align-items: center; justify-content: center; padding: 16px; font-family: 'Inter', system-ui, -apple-system, "Segoe UI", sans-serif; color: #1e293b; }
.dbv2-modal.open { display: flex; }
.dbv2-modal .dlg { background: #fff; border-radius: 16px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, .25); max-width: 672px; width: 100%; overflow: hidden; border: 1px solid #e2e8f0; max-height: calc(100vh - 32px); display: flex; flex-direction: column; }
.dbv2-modal .dlg-hd { background: #0f172a; color: #fff; padding: 16px 24px; display: flex; align-items: center; justify-content: space-between; }
.dbv2-modal .dlg-hd .l { display: flex; align-items: center; gap: 10px; }
.dbv2-modal .dlg-hd .l > i { color: #60a5fa; font-size: 18px; }
.dbv2-modal .dlg-hd h3 { font-size: 14px; line-height: 20px; font-weight: 700; margin: 0; }
@media (min-width: 640px) { .dbv2-modal .dlg-hd h3 { font-size: 16px; line-height: 24px; } }
.dbv2-modal .dlg-hd p { font-size: 11px; color: #94a3b8; margin: 0; }
.dbv2-modal .x { color: #94a3b8; background: transparent; border: 0; padding: 4px; font-size: 18px; transition: color .15s; }
.dbv2-modal .x:hover { color: #fff; }
.dbv2-modal .dlg-body { padding: 24px; display: flex; flex-direction: column; gap: 16px; font-size: 12px; line-height: 16px; overflow-y: auto; }
.dbv2-modal .dlg-ft { background: #f8fafc; padding: 14px 24px; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; gap: 8px; }
.dbv2-modal .btn-close-x { padding: 8px 16px; background: #1e293b; color: #fff; border: 0; border-radius: 8px; font-weight: 500; font-size: 14px; transition: background-color .15s; }
.dbv2-modal .btn-close-x:hover { background: #334155; }
.dbv2-modal .aju { background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 12px; padding: 14px; display: flex; flex-direction: column; justify-content: space-between; gap: 8px; }
@media (min-width: 640px) { .dbv2-modal .aju { flex-direction: row; align-items: center; } }
.dbv2-modal .aju .k { font-size: 11px; color: #1d4ed8; font-weight: 600; text-transform: uppercase; }
.dbv2-modal .aju .v { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 14px; font-weight: 700; color: #0f172a; margin-top: 2px; }
.dbv2-modal .aju .st { padding: 4px 12px; border-radius: 9999px; background: #059669; color: #fff; font-weight: 600; font-size: 11px; align-self: flex-start; white-space: nowrap; }
@media (min-width: 640px) { .dbv2-modal .aju .st { align-self: center; } }
.dbv2-modal .meta { display: grid; grid-template-columns: minmax(0, 1fr); gap: 12px; background: #f8fafc; padding: 16px; border-radius: 12px; border: 1px solid #e2e8f0; }
@media (min-width: 640px) { .dbv2-modal .meta { grid-template-columns: repeat(2, minmax(0, 1fr)); } .dbv2-modal .meta .full { grid-column: span 2 / span 2; } }
.dbv2-modal .meta .k { color: #64748b; display: block; }
.dbv2-modal .meta .v { font-weight: 700; color: #0f172a; }
.dbv2-modal .meta .v2 { font-weight: 600; color: #1e293b; }
.dbv2-modal h4 { font-size: 12px; font-weight: 700; color: #1e293b; margin: 0 0 8px; }
.dbv2-modal .items { border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; }
.dbv2-modal .items table { width: 100%; text-align: left; font-size: 12px; border-collapse: collapse; }
.dbv2-modal .items thead { background: #f1f5f9; color: #334155; }
.dbv2-modal .items th { padding: 8px 12px; font-weight: 700; font-size: 12px !important; vertical-align: middle !important; white-space: nowrap; }
.dbv2-modal .items td { padding: 10px 12px; border-top: 1px solid #e2e8f0; font-size: 12px !important; }
.dbv2-modal .items .r { text-align: right; }
.dbv2-modal .items .kd { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-weight: 700; color: #1d4ed8; }
.dbv2-modal .items tfoot td { background: #f8fafc; font-weight: 700; }

/* ---------- Toast ---------- */
.dbv2-toasts { position: fixed; bottom: 20px; right: 20px; z-index: 1060; display: flex; flex-direction: column; gap: 8px; pointer-events: none; font-family: 'Inter', system-ui, -apple-system, "Segoe UI", sans-serif; }
.dbv2-toast { pointer-events: auto; display: flex; align-items: center; gap: 12px; padding: 12px 16px; border-radius: 12px; border-left: 4px solid; font-size: 12px; font-weight: 500; color: #fff; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, .1), 0 8px 10px -6px rgba(0, 0, 0, .1); transition: all .3s; transform: translateY(8px); opacity: 0; }
.dbv2-toast.show { transform: none; opacity: 1; }
.dbv2-toast.success { background: #0f172a; border-color: #10b981; }
.dbv2-toast.success i { color: #34d399; }
.dbv2-toast.info { background: #1e3a8a; border-color: #60a5fa; }
.dbv2-toast.info i { color: #93c5fd; }
.dbv2-toast.error { background: #7f1d1d; border-color: #f87171; }
.dbv2-toast.error i { color: #fca5a5; }
.dbv2-toast i { font-size: 16px; }

/* ApexCharts: samakan font legend/tooltip */
.dbv2 .apexcharts-legend-text { font-family: 'Inter', system-ui, sans-serif !important; font-size: 11px !important; color: #475569 !important; }
.dbv2 .apexcharts-tooltip { font-family: 'Inter', system-ui, sans-serif; }

/* ---------- Print ---------- */
@media print {
    .no-print, .main-header, .main-footer { display: none !important; }
    .dbv2, .content-wrapper { background: #fff !important; }
    .dbv2 .hd { position: static; }
    .dbv2 .kpi, .dbv2 .card-x { box-shadow: none !important; border: 1px solid #e2e8f0 !important; }
}
</style>
@endsection

@section('content')
@php
    $v2User = auth()->user()->username ?? '-';
    $v2Inisial = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $v2User) ?: 'BC', 0, 2));
@endphp
<div class="dbv2">

    {{-- ===================== HEADER: identitas perusahaan & filter ===================== --}}
    <header class="hd">
        <div class="wrap">
            <div class="hd-main">
                <div class="hd-id">
                    <div class="hd-logo"><i class="fa-solid fa-boxes-stacked"></i></div>
                    <div>
                        <div class="hd-titlerow">
                            <h1 class="hd-title">SISTEM INFORMASI IT INVENTORY KAWASAN BERIKAT</h1>
                        </div>
                        <div class="hd-meta">
                            <span class="co"><i class="fa-solid fa-industry"></i> PT NIRWANA ALABARE GARMENT</span>
                            <span class="sep">|</span>
                            <span>NPWP: 0745406926444000</span>
                        </div>
                    </div>
                </div>

                <div class="hd-right">
                    <div class="hd-pill">
                        <div class="hd-avatar">{{ $v2Inisial }}</div>
                        <div>
                            <div class="k">Akses Sesi</div>
                            <div class="v">{{ $v2User }}</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="hd-filter no-print">
                <div class="grp">
                    <div class="date-box">
                        <i class="fa-regular fa-calendar"></i>
                        <span class="k">Periode:</span>
                        @foreach (['dari' => 'Dari', 'sampai' => 'Sampai'] as $ujung => $teksUjung)
                            @if ($ujung === 'sampai')
                                <span class="s">s/d</span>
                            @endif
                            <select id="{{ $ujung }}Bulan" aria-label="{{ $teksUjung }} bulan">
                                @foreach (\App\Services\ReportBc\DashboardBcV2Service::NAMA_BULAN as $noBulan => $namaBulan)
                                    <option value="{{ sprintf('%02d', $noBulan) }}">{{ $namaBulan }}</option>
                                @endforeach
                            </select>
                            <select id="{{ $ujung }}Tahun" aria-label="{{ $teksUjung }} tahun">
                                @for ($thn = (int) now()->year; $thn >= 2023; $thn--)
                                    <option value="{{ $thn }}">{{ $thn }}</option>
                                @endfor
                            </select>
                        @endforeach
                    </div>
                    <div class="search">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="text" id="globalSearchInput" placeholder="Cari Nopen / No. Bukti / Kode / Barang...">
                    </div>
                    <button type="button" class="btn-blue" id="btnApply" title="Muat data periode terpilih (sekaligus memuat ulang data terbaru)"><i class="fa-solid fa-filter"></i> Terapkan</button>
                </div>
                <div class="grp">
                    <button type="button" class="btn-dark" id="btnExcel"><i class="fa-solid fa-file-excel" style="color:#34d399"></i> <span>Export Excel</span></button>
                    <button type="button" class="btn-dark" onclick="window.print()"><i class="fa-solid fa-print" style="color:#38bdf8"></i> Cetak Laporan</button>
                </div>
            </div>
        </div>
    </header>

    <main class="wrap">

        {{-- ===================== KPI ===================== --}}
        <section class="kpis">
            <div class="kpi">
                <div class="kpi-top">
                    <div>
                        <p class="kpi-lbl">Total Pemasukan Pabean</p>
                        <h3 class="kpi-val" id="kpiInValue">-</h3>
                    </div>
                    <div class="kpi-ico blue"><i class="fa-solid fa-download"></i></div>
                </div>
                <div class="kpi-foot">
                    <span class="docs" id="kpiInDocs">-</span>
                    <div class="chips" id="kpiInChips"></div>
                </div>
            </div>

            <div class="kpi">
                <div class="kpi-top">
                    <div>
                        <p class="kpi-lbl">Total Pengeluaran Pabean</p>
                        <h3 class="kpi-val" id="kpiOutValue">-</h3>
                    </div>
                    <div class="kpi-ico indigo"><i class="fa-solid fa-arrow-up-from-bracket"></i></div>
                </div>
                <div class="kpi-foot">
                    <span class="docs" id="kpiOutDocs">-</span>
                    <div class="chips" id="kpiOutChips"></div>
                </div>
            </div>

            <div class="kpi">
                <div class="kpi-top">
                    <div>
                        <p class="kpi-lbl">Nilai Ekspor (BC 3.0 + 3.3)</p>
                        <h3 class="kpi-val" id="kpiExpValue">-</h3>
                    </div>
                    <div class="kpi-ico amber"><i class="fa-solid fa-ship"></i></div>
                </div>
                <div class="kpi-foot">
                    <span class="muted" id="kpiExpDocs">-</span>
                    <span class="ok" id="kpiExpShare">-</span>
                </div>
            </div>
        </section>

        {{-- ===================== TAB LAPORAN ===================== --}}
        <section class="card-x">
            <div class="tabbar no-print">
                <nav id="reportTabs">
                    <button type="button" class="tab-btn tab-active" data-tab="tab-dashboard"><i class="fa-solid fa-chart-pie"></i><span>1. Ringkasan &amp; Analitik</span></button>
                    <button type="button" class="tab-btn" data-tab="tab-pemasukan"><i class="fa-solid fa-file-import"></i><span>2. Lap. Pemasukan Barang</span></button>
                    <button type="button" class="tab-btn" data-tab="tab-pengeluaran"><i class="fa-solid fa-file-export"></i><span>3. Lap. Pengeluaran Barang</span></button>
                    <button type="button" class="tab-btn" data-tab="tab-mutasi-bb"><i class="fa-solid fa-cubes"></i><span>4. Mutasi Bahan Baku</span></button>
                    <button type="button" class="tab-btn" data-tab="tab-mutasi-bj"><i class="fa-solid fa-box-open"></i><span>5. Mutasi Barang Jadi</span></button>
                    <button type="button" class="tab-btn" data-tab="tab-mutasi-scrap"><i class="fa-solid fa-recycle"></i><span>6. Mutasi Scrap &amp; Mesin</span></button>
                </nav>
            </div>

            <div class="tab-body">

                {{-- ---------- TAB 1: RINGKASAN ---------- --}}
                <div id="tab-dashboard" class="tab-pane lg-gap">
                    <div class="pane-hd line">
                        <div>
                            <h2>Ikhtisar Arus Barang Kawasan Berikat</h2>
                            <p>Monitoring pemasukan, pengeluaran, dan mutasi barang berdasarkan data Report BC</p>
                        </div>
                        <span class="pill-blue"><i class="fa-regular fa-calendar-check"></i> <span id="periodPill">-</span></span>
                    </div>

                    <div class="grid-3">
                        <div class="chart-box span-2">
                            <div class="chart-hd">
                                <h3>Tren Nilai Pemasukan vs Pengeluaran Pabean (Rp Miliar)</h3>
                                <span id="trendYear">-</span>
                            </div>
                            <div class="chart-area" id="trendChart"></div>
                        </div>
                        <div class="chart-box">
                            <div class="chart-hd">
                                <h3>Komposisi Dokumen Pabean</h3>
                                <span id="docTypePeriod">-</span>
                            </div>
                            <div class="chart-area" id="docTypeChart"></div>
                        </div>
                    </div>

                    <div class="grid-2">
                        <div class="box">
                            <div class="box-hd">
                                <h4><i class="fa-solid fa-truck-ramp-box" style="color:#2563eb"></i> Dokumen Pabean Terbaru</h4>
                                <span class="tag-sync">Report BC</span>
                            </div>
                            <div class="doc-list" id="docLatest"></div>
                        </div>

                        <div class="box">
                            <div class="box-pad">
                                <h4><i class="fa-solid fa-clipboard-check" style="color:#059669"></i> Nilai Barang per Jenis Dokumen Pabean</h4>
                                <div id="rekapBars" style="display:flex;flex-direction:column;gap:13px"></div>
                                <div class="v2-info"><i class="fa-solid fa-circle-info"></i><div><strong>Informasi:</strong> Nilai dan jumlah dokumen dihitung dari Rekap Pemasukan &amp; Pengeluaran Report BC untuk periode yang dipilih. Jumlah dokumen = nomor pendaftaran unik per jenis.</div></div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ---------- TAB 2: PEMASUKAN ---------- --}}
                <div id="tab-pemasukan" class="tab-pane hidden">
                    <div class="pane-hd">
                        <div>
                            <h2>Laporan Pemasukan Barang per Dokumen Pabean</h2>
                            <p>Sumber: Rekap Pemasukan Report BC &bull; Klik pada baris transaksi untuk melihat detail dokumen</p>
                        </div>
                        <div class="pane-tools no-print">
                            <label for="filterJenisIn">Filter Jenis Dokumen:</label>
                            <select id="filterJenisIn" class="sel"><option value="PABEAN">Semua Dokumen Pabean</option></select>
                            <label for="filterKatIn">Kategori:</label>
                            <select id="filterKatIn" class="sel kat-select"></select>
                        </div>
                    </div>
                    <div class="tbl-wrap">
                        <table class="t">
                            <thead>
                                <tr>
                                    <th class="c" style="width:40px">No</th>
                                    <th>Jenis Dok</th>
                                    <th>No. &amp; Tgl Pendaftaran (Nopen)</th>
                                    <th>No. &amp; Tgl Bukti Penerimaan (BPB)</th>
                                    <th>Kode Barang</th>
                                    <th>Nama Barang</th>
                                    <th class="c">Sat</th>
                                    <th class="r">Jumlah</th>
                                    <th class="r">Nilai Barang (IDR)</th>
                                    <th>Pemasok / Pengirim</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyPemasukan"></tbody>
                        </table>
                    </div>
                    <div class="tbl-foot no-print" id="footPemasukan"></div>
                </div>

                {{-- ---------- TAB 3: PENGELUARAN ---------- --}}
                <div id="tab-pengeluaran" class="tab-pane hidden">
                    <div class="pane-hd">
                        <div>
                            <h2>Laporan Pengeluaran Barang per Dokumen Pabean</h2>
                            <p>Sumber: Rekap Pengeluaran Report BC &bull; Klik pada baris transaksi untuk melihat detail dokumen pengeluaran</p>
                        </div>
                        <div class="pane-tools no-print">
                            <label for="filterJenisOut">Filter Jenis Dokumen:</label>
                            <select id="filterJenisOut" class="sel"><option value="PABEAN">Semua Dokumen Pabean</option></select>
                            <label for="filterKatOut">Kategori:</label>
                            <select id="filterKatOut" class="sel kat-select"></select>
                        </div>
                    </div>
                    <div class="tbl-wrap">
                        <table class="t">
                            <thead>
                                <tr>
                                    <th class="c" style="width:40px">No</th>
                                    <th>Jenis Dok</th>
                                    <th>No. &amp; Tgl Pendaftaran (Nopen)</th>
                                    <th>No. &amp; Tgl Bukti Pengeluaran (BPPB)</th>
                                    <th>Kode Barang</th>
                                    <th>Nama Barang</th>
                                    <th class="c">Sat</th>
                                    <th class="r">Jumlah</th>
                                    <th class="r">Nilai Barang (IDR)</th>
                                    <th>Pembeli / Penerima</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyPengeluaran"></tbody>
                        </table>
                    </div>
                    <div class="tbl-foot no-print" id="footPengeluaran"></div>
                </div>

                {{-- ---------- TAB 4: MUTASI BAHAN BAKU ---------- --}}
                <div id="tab-mutasi-bb" class="tab-pane hidden">
                    <div class="pane-hd">
                        <div>
                            <h2>Laporan Pertanggungjawaban Mutasi Bahan Baku &amp; Bahan Penolong</h2>
                            <p>Mutasi bahan baku (fabric) dan bahan penolong (accessories) sesuai Report BC</p>
                        </div>
                        <div class="pane-tools">
                            <span class="no-print" style="display:flex;gap:8px">
                                <button type="button" class="sub-btn on" data-sub="bb" data-val="ALL">Semua</button>
                                <button type="button" class="sub-btn" data-sub="bb" data-val="fabric">Fabric</button>
                                <button type="button" class="sub-btn" data-sub="bb" data-val="accesories">Accessories</button>
                            </span>
                            <div class="rumus">Rumus: <strong>Saldo Akhir = Saldo Awal + Pemasukan - Pengeluaran &plusmn; Penyesuaian</strong></div>
                        </div>
                    </div>
                    <div class="tbl-wrap">
                        <table class="t mut">
                            <thead>
                                <tr>
                                    <th class="c" style="width:40px">No</th>
                                    <th>Kode Barang</th>
                                    <th>Nama Barang</th>
                                    <th class="c">Sat</th>
                                    <th class="r">Saldo Awal</th>
                                    <th class="r in">Pemasukan</th>
                                    <th class="r out">Pengeluaran</th>
                                    <th class="r">Penyesuaian</th>
                                    <th class="r akhir">Saldo Akhir</th>
                                    <th class="r">Stock Opname</th>
                                    <th class="r">Selisih</th>
                                    <th>Keterangan</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyMutasiBB"></tbody>
                        </table>
                    </div>
                    <div class="tbl-foot no-print" id="footMutasiBB"></div>
                </div>

                {{-- ---------- TAB 5: MUTASI BARANG JADI ---------- --}}
                <div id="tab-mutasi-bj" class="tab-pane hidden">
                    <div class="pane-hd">
                        <div>
                            <h2>Laporan Pertanggungjawaban Mutasi Barang Jadi (Finished Goods)</h2>
                            <p>Per nomor WS, gabungan data ERP &amp; NDS sesuai Laporan Mutasi Barang Jadi Merge di Report BC</p>
                        </div>
                    </div>
                    <div class="tbl-wrap">
                        <table class="t mut">
                            <thead>
                                <tr>
                                    <th class="c" style="width:40px">No</th>
                                    <th>Kode Barang</th>
                                    <th>Nama Barang</th>
                                    <th class="c">Sat</th>
                                    <th class="r">Saldo Awal</th>
                                    <th class="r in">Pemasukan</th>
                                    <th class="r out">Pengeluaran</th>
                                    <th class="r">Penyesuaian</th>
                                    <th class="r akhir">Saldo Akhir</th>
                                    <th class="r">Stock Opname</th>
                                    <th class="r">Selisih</th>
                                    <th>Keterangan</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyMutasiBJ"></tbody>
                        </table>
                    </div>
                    <div class="tbl-foot no-print" id="footMutasiBJ"></div>
                </div>

                {{-- ---------- TAB 6: MUTASI SCRAP & MESIN ---------- --}}
                <div id="tab-mutasi-scrap" class="tab-pane hidden">
                    <div class="pane-hd">
                        <div>
                            <h2>Laporan Pertanggungjawaban Mutasi Barang Sisa (Scrap) &amp; Mesin/Peralatan</h2>
                            <p>Mencakup Barang Sisa/Scrap, Sparepart, serta Mesin &amp; Peralatan sesuai Report BC</p>
                        </div>
                        <div class="pane-tools no-print">
                            <button type="button" class="sub-btn on" data-sub="sm" data-val="ALL">Semua Kategori</button>
                            <button type="button" class="sub-btn" data-sub="sm" data-val="SCRAP">Barang Sisa / Scrap</button>
                            <button type="button" class="sub-btn" data-sub="sm" data-val="SPAREPART">Sparepart</button>
                            <button type="button" class="sub-btn" data-sub="sm" data-val="MESIN">Mesin &amp; Peralatan</button>
                        </div>
                    </div>
                    <div class="tbl-wrap">
                        <table class="t mut">
                            <thead>
                                <tr>
                                    <th class="c" style="width:40px">No</th>
                                    <th>Kategori</th>
                                    <th>Kode Barang</th>
                                    <th>Nama Barang</th>
                                    <th class="c">Sat</th>
                                    <th class="r">Saldo Awal</th>
                                    <th class="r in">Pemasukan</th>
                                    <th class="r out">Pengeluaran</th>
                                    <th class="r">Penyesuaian</th>
                                    <th class="r akhir">Saldo Akhir</th>
                                    <th class="r">Stock Opname</th>
                                    <th class="r">Selisih</th>
                                    <th>Keterangan</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyMutasiScrap"></tbody>
                        </table>
                    </div>
                    <div class="tbl-foot no-print" id="footMutasiScrap"></div>
                </div>

            </div>
        </section>
    </main>

</div>

{{-- Modal detail dokumen pabean --}}
<div class="dbv2-modal" id="detailModal">
    <div class="dlg" role="dialog" aria-modal="true" aria-labelledby="modalDocTitle">
        <div class="dlg-hd">
            <div class="l">
                <i class="fa-solid fa-file-shield"></i>
                <div>
                    <h3 id="modalDocTitle">Detail Dokumen Pabean</h3>
                    <p>Verifikasi Data Header &amp; Rincian Barang</p>
                </div>
            </div>
            <button type="button" class="x" data-close aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="dlg-body" id="modalDocBody"></div>
        <div class="dlg-ft">
            <button type="button" class="btn-close-x" data-close>Tutup Detail</button>
        </div>
    </div>
</div>

<div class="dbv2-toasts" id="toastContainer"></div>
@endsection

@section('custom-script')
<script src="{{ asset('plugins/apexcharts/apexcharts.min.js') }}"></script>
<script>
(function () {
    'use strict';

    // =====================================================================
    // 1. KONFIGURASI (dari server)
    // =====================================================================
    const URL_DATA = @json(route('dashboard-report-bc-v2.data'));
    const URL_EXPORT = @json(route('dashboard-report-bc-v2.export'));
    const PERIODE_AWAL = @json($periodeAwal);
    const MAKS_BULAN = @json($maksBulan);
    const KET_JENIS = @json($keteranganJenis);
    const URUTAN = { IN: @json($urutanMasuk), OUT: @json($urutanKeluar) };
    const KATEGORI = @json($kategori);
    const BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    const NAMA_BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    // =====================================================================
    // 2. UTILITAS
    // =====================================================================
    const $ = id => document.getElementById(id);
    const formatNumber = num => new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(num || 0);
    const formatCurrency = num => 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(num || 0);
    const formatMiliar = num => 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format((num || 0) / 1e9) + ' M';
    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const sum = (arr, k) => arr.reduce((t, r) => t + Number(r[k] || 0), 0);
    const tgl = s => { if (!s) return '-'; const [y, m, d] = s.split('-'); return d + '-' + m + '-' + y; };
    const tglPanjang = s => { if (!s) return '-'; const [y, m, d] = s.split('-'); return Number(d) + ' ' + BULAN[Number(m) - 1] + ' ' + y; };
    const namaBulan = kode => { const [y, m] = kode.split('-'); return NAMA_BULAN[Number(m) - 1] + ' ' + y; };
    const labelPeriode = p => p.dari === p.sampai ? namaBulan(p.dari) : namaBulan(p.dari) + ' s/d ' + namaBulan(p.sampai);
    const jumlahBulan = (dari, sampai) => (Number(sampai.slice(0, 4)) - Number(dari.slice(0, 4))) * 12 + Number(sampai.slice(5, 7)) - Number(dari.slice(5, 7)) + 1;
    const bulanIni = () => { const d = new Date(); return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0'); };

    const BC_CLASS = {
        'BC 2.3': 'c-bc23', 'BC 4.0': 'c-bc40', 'BC 2.7': 'c-bc27', 'BC 2.6.2': 'c-bc262',
        'BC 3.0': 'c-bc30', 'BC 3.3': 'c-bc33', 'BC 2.5': 'c-bc25', 'BC 4.1': 'c-bc41', 'BC 2.6.1': 'c-bc261',
    };
    const getDocBadge = jenis => '<span class="doc-badge ' + (BC_CLASS[jenis] || 'c-def') + '">' + esc(jenis) + '</span>';
    const getTag = jenis => '<span class="tag ' + (BC_CLASS[jenis] || 'c-def') + '">' + esc(jenis) + '</span>';
    const barisInfo = (cols, teks, kelas) => '<tr><td colspan="' + cols + '" class="empty ' + (kelas || '') + '">' + teks + '</td></tr>';
    const MEMUAT = '<i class="fa-solid fa-spinner fa-spin"></i>Memuat data dari Report BC...';
    const GAGAL = 'Gagal memuat data. Klik <strong>Terapkan</strong> untuk mencoba lagi.';

    function showToast(message, type = 'success') {
        const ikon = { success: 'fa-circle-check', info: 'fa-circle-info', error: 'fa-triangle-exclamation' }[type];
        const toast = document.createElement('div');
        toast.className = 'dbv2-toast ' + type;
        toast.innerHTML = '<i class="fa-solid ' + ikon + '"></i><div>' + esc(message) + '</div>';
        $('toastContainer').appendChild(toast);
        requestAnimationFrame(() => toast.classList.add('show'));
        setTimeout(() => { toast.classList.remove('show'); setTimeout(() => toast.remove(), 300); }, type === 'error' ? 6000 : 3500);
    }

    // =====================================================================
    // 3. AMBIL DATA (per rentang bulan; tiap bagian dimuat sekali per periode)
    // =====================================================================
    let periode = { dari: PERIODE_AWAL, sampai: PERIODE_AWAL };
    const kodePeriode = p => p.dari + '_' + p.sampai;
    const muatan = {};              // bagian -> { kode, data }
    const sedangMuat = {};          // bagian -> { kode, promise }
    const segarBerikut = new Set(); // bagian yang harus dihitung ulang tanpa cache server

    const dataBagian = bagian => (muatan[bagian] && muatan[bagian].kode === kodePeriode(periode)) ? muatan[bagian].data : null;

    // Baris dokumen dikirim sebagai array (urutan data.kolom) supaya ringan -> ubah ke objek
    function olah(bagian, data) {
        if (bagian !== 'dokumen') return data;
        const keObjek = rows => rows.map(a => { const o = {}; data.kolom.forEach((k, i) => o[k] = a[i]); return o; });
        return { ringkasan: data.ringkasan, pemasukan: keObjek(data.pemasukan), pengeluaran: keObjek(data.pengeluaran) };
    }

    function ambil(bagian) {
        const kode = kodePeriode(periode);
        if (dataBagian(bagian)) return Promise.resolve(dataBagian(bagian));
        if (sedangMuat[bagian] && sedangMuat[bagian].kode === kode) return sedangMuat[bagian].promise;

        const params = new URLSearchParams({ dari: periode.dari, sampai: periode.sampai, bagian });
        if (segarBerikut.has(bagian)) params.set('segar', '1');

        const promise = fetch(URL_DATA + '?' + params, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(res => { if (!res.ok) throw new Error('HTTP ' + res.status); return res.json(); })
            .then(json => {
                if (kode !== kodePeriode(periode)) return null; // periode sudah diganti, hasil lama diabaikan
                segarBerikut.delete(bagian);
                muatan[bagian] = { kode, data: olah(bagian, json.data) };
                return muatan[bagian].data;
            })
            .finally(() => { if (sedangMuat[bagian] && sedangMuat[bagian].kode === kode) delete sedangMuat[bagian]; });

        sedangMuat[bagian] = { kode, promise };
        return promise;
    }

    // =====================================================================
    // 4. TAB & PENCARIAN
    // =====================================================================
    let currentActiveTab = 'tab-dashboard';
    const subFilter = { bb: 'ALL', sm: 'ALL' };
    const pager = {};
    ['IN', 'OUT', 'bb', 'bj', 'sm'].forEach(k => pager[k] = { page: 1, size: 10 });
    const resetHalaman = () => Object.values(pager).forEach(p => p.page = 1);

    function switchTab(tabId) {
        currentActiveTab = tabId;
        document.querySelectorAll('#reportTabs .tab-btn').forEach(b => b.classList.toggle('tab-active', b.dataset.tab === tabId));
        document.querySelectorAll('.dbv2 .tab-pane').forEach(p => p.classList.toggle('hidden', p.id !== tabId));
        if (tabId === 'tab-dashboard') window.dispatchEvent(new Event('resize'));
        if (MUTASI[tabId]) muatMutasi(tabId);
    }

    function cocokCari(fields) {
        const keyword = $('globalSearchInput').value.trim().toLowerCase();
        return !keyword || fields.some(f => String(f ?? '').toLowerCase().includes(keyword));
    }

    // =====================================================================
    // 5. KPI & RINGKASAN
    // =====================================================================
    function chips(list) {
        if (!list.length) return '<span class="tag c-def">Tidak ada dokumen</span>';
        return list.slice(0, 4).map(getTag).join('') + (list.length > 4 ? '<span class="tag c-def">+' + (list.length - 4) + '</span>' : '');
    }

    function updateKPIs(k) {
        $('kpiInValue').textContent = formatCurrency(k.masuk.nilai);
        $('kpiInDocs').textContent = formatNumber(k.masuk.dok) + ' Dokumen Pabean';
        $('kpiInChips').innerHTML = chips(k.masuk.jenis);
        $('kpiOutValue').textContent = formatCurrency(k.keluar.nilai);
        $('kpiOutDocs').textContent = formatNumber(k.keluar.dok) + ' Dokumen Pabean';
        $('kpiOutChips').innerHTML = chips(k.keluar.jenis);
        $('kpiExpValue').textContent = formatCurrency(k.ekspor.nilai);
        $('kpiExpDocs').innerHTML = '<strong style="color:#1e293b">' + formatNumber(k.ekspor.dok) + '</strong> Dokumen Ekspor';
        $('kpiExpShare').textContent = formatNumber(k.ekspor.persen) + '% dari pengeluaran';
    }

    function kpiMemuat() {
        ['kpiInValue', 'kpiOutValue', 'kpiExpValue'].forEach(id => $(id).innerHTML = '<span style="color:#cbd5e1">Memuat...</span>');
        ['kpiInDocs', 'kpiOutDocs', 'kpiExpDocs', 'kpiExpShare'].forEach(id => $(id).textContent = '');
        ['kpiInChips', 'kpiOutChips'].forEach(id => $(id).innerHTML = '');
    }

    function renderDocLatest(list) {
        if (!list.length) {
            $('docLatest').innerHTML = '<div class="empty">Belum ada dokumen pabean pada periode ini.</div>';
            return;
        }
        $('docLatest').innerHTML = list.map(d =>
            '<div class="doc-row" data-arah="' + d.arah + '" data-bukti="' + esc(d.bukti) + '">' +
                '<div>' +
                    '<div class="t">' + esc(d.jenis) + ' - Nopen: ' + esc(d.nopen) + ' (' + tglPanjang(d.tgl_nopen || d.tgl_bukti) + ')</div>' +
                    '<div class="s">' + esc(d.bukti) + ' &bull; ' + esc(d.pihak) + ' &bull; ' + formatCurrency(d.total) + '</div>' +
                '</div>' +
                '<span class="p ' + (d.arah === 'IN' ? 'p-in' : 'p-out') + '">' + (d.arah === 'IN' ? 'Pemasukan' : 'Pengeluaran') + '</span>' +
            '</div>'
        ).join('');
        document.querySelectorAll('#docLatest .doc-row').forEach(el =>
            el.addEventListener('click', () => openDocDetail(el.dataset.arah, el.dataset.bukti)));
    }

    function renderRekapBars(perJenis, kpi) {
        const semua = perJenis.masuk.concat(perJenis.keluar);
        if (!semua.length) {
            $('rekapBars').innerHTML = '<div class="empty">Belum ada dokumen pabean pada periode ini.</div>';
            return;
        }
        const max = Math.max(...semua.map(r => r.nilai), 1);
        const item = (r, tot, warna) =>
            '<div class="bar-item">' +
                '<div class="lbl"><span>' + esc(r.jenis) + ' &mdash; ' + esc(r.ket) + ' <span class="note">&middot; ' + formatNumber(r.dok) + ' dok</span></span>' +
                '<span>' + formatMiliar(r.nilai) + ' / ' + formatNumber(tot > 0 ? r.nilai / tot * 100 : 0) + '%</span></div>' +
                '<div class="bar-track"><div class="bar-fill" style="width:' + Math.max(r.nilai / max * 100, 1).toFixed(2) + '%;background:' + warna + '"></div></div>' +
            '</div>';
        const grup = (judul, list, tot, warna) => list.length
            ? '<div class="bar-grp">' + judul + ' &middot; ' + formatMiliar(tot) + '</div>' + list.map(r => item(r, tot, warna)).join('')
            : '';
        $('rekapBars').innerHTML =
            grup('Pemasukan', perJenis.masuk, kpi.masuk.nilai, '#2563eb') +
            grup('Pengeluaran', perJenis.keluar, kpi.keluar.nilai, '#10b981');
    }

    // =====================================================================
    // 6. GRAFIK (ApexCharts lokal)
    // =====================================================================
    const FONT = "'Inter', system-ui, sans-serif";
    const chart = {};

    function pesanChart(id, html) {
        if (chart[id]) { chart[id].destroy(); delete chart[id]; }
        $(id).innerHTML = '<div class="chart-msg">' + html + '</div>';
    }

    function gambar(id, opsi) {
        if (chart[id]) chart[id].destroy();
        $(id).innerHTML = '';
        chart[id] = new ApexCharts($(id), opsi);
        chart[id].render();
    }

    // Rentang > 1 bulan: tiap bulan dalam rentang. Satu bulan: Januari s/d bulan itu.
    function renderTren(t) {
        $('trendYear').textContent = t.judul;
        const label = t.bulan.slice();
        if (t.kode.length && t.kode[t.kode.length - 1] === bulanIni()) label[label.length - 1] += ' (MTD)';
        const miliar = v => Math.round(v / 1e7) / 100;

        gambar('trendChart', {
            chart: { type: 'bar', height: 256, fontFamily: FONT, toolbar: { show: false }, zoom: { enabled: false }, foreColor: '#64748b' },
            series: [
                { name: 'Pemasukan (BC 2.3 / 4.0 / 2.7 / 2.6.2)', data: t.masuk.map(miliar) },
                { name: 'Pengeluaran (BC 3.0 / 3.3 / 2.5 / 4.1 / 2.7 / 2.6.1)', data: t.keluar.map(miliar) },
            ],
            colors: ['#2563eb', '#10b981'],
            plotOptions: { bar: { columnWidth: '72%', borderRadius: 6, borderRadiusApplication: 'end' } },
            stroke: { show: true, width: 2, colors: ['transparent'] },
            dataLabels: { enabled: false },
            legend: { position: 'bottom', fontSize: '11px', markers: { width: 12, height: 12, radius: 2 }, itemMargin: { horizontal: 10, vertical: 2 } },
            grid: { borderColor: '#e2e8f0', xaxis: { lines: { show: false } }, yaxis: { lines: { show: true } } },
            xaxis: { categories: label, labels: { style: { fontSize: '11px' } }, axisBorder: { show: false }, axisTicks: { show: false } },
            yaxis: { min: 0, forceNiceScale: true, tickAmount: 5, labels: { style: { fontSize: '11px' }, formatter: v => formatNumber(v) } },
            tooltip: { shared: true, intersect: false, y: { formatter: v => 'Rp ' + formatNumber(v) + ' M' } },
        });
    }

    // Komposisi jumlah dokumen. Warna per jenis sama dengan desain; urutan potongan disusun
    // supaya biru BC 2.3 tidak bersebelahan dengan indigo BC 4.0 (lolos cek beda warna).
    function renderDonut(perJenis) {
        const semua = perJenis.masuk.concat(perJenis.keluar);
        const total = sum(semua, 'dok');
        $('docTypePeriod').textContent = labelPeriode(periode);
        if (!total) {
            pesanChart('docTypeChart', 'Belum ada dokumen pabean pada periode ini.');
            return;
        }
        const dok = j => sum(semua.filter(r => r.jenis === j), 'dok');
        const utama = ['BC 2.3', 'BC 3.0', 'BC 4.0', 'BC 2.5'];
        gambar('docTypeChart', {
            chart: { type: 'donut', height: 256, fontFamily: FONT, foreColor: '#475569' },
            series: utama.map(dok).concat([total - utama.reduce((x, j) => x + dok(j), 0)]),
            labels: ['BC 2.3 (Impor)', 'BC 3.0 (Ekspor)', 'BC 4.0 (Lokal)', 'BC 2.5 (Jual Lokal)', 'BC 2.7 & Lainnya'],
            colors: ['#1d4ed8', '#10b981', '#6366f1', '#f59e0b', '#0ea5e9'],
            stroke: { width: 2, colors: ['#ffffff'] },
            dataLabels: { enabled: false },
            plotOptions: { pie: { donut: { size: '62%' } } },
            legend: { position: 'bottom', fontSize: '11px', markers: { width: 12, height: 12, radius: 2 }, itemMargin: { horizontal: 6, vertical: 2 } },
            tooltip: { y: { formatter: v => formatNumber(v) + ' dokumen' } },
        });
    }

    // =====================================================================
    // 7. PAGINASI
    // =====================================================================
    function potong(rows, pg) {
        const maxPage = Math.max(1, Math.ceil(rows.length / pg.size));
        if (pg.page > maxPage) pg.page = maxPage;
        if (pg.page < 1) pg.page = 1;
        const start = (pg.page - 1) * pg.size;
        return { start, list: rows.slice(start, start + pg.size), maxPage };
    }

    function renderFoot(id, total, pg, hal, onChange, ekstra) {
        const el = $(id);
        if (!total) { el.innerHTML = ''; return; }
        const akhir = hal.start + hal.list.length;
        el.innerHTML =
            '<div>Menampilkan <strong>' + formatNumber(hal.start + 1) + '&ndash;' + formatNumber(akhir) + '</strong> dari <strong>' + formatNumber(total) + '</strong> baris' + (ekstra ? ' &bull; ' + ekstra : '') + '</div>' +
            '<div class="pager">' +
                '<select class="sel" data-pg="size" aria-label="Baris per halaman">' + [10, 25, 50, 100].map(n => '<option value="' + n + '"' + (n === pg.size ? ' selected' : '') + '>' + n + ' / halaman</option>').join('') + '</select>' +
                '<button type="button" class="pg-btn" data-pg="first" title="Halaman pertama"' + (pg.page <= 1 ? ' disabled' : '') + '><i class="fa-solid fa-angles-left"></i></button>' +
                '<button type="button" class="pg-btn" data-pg="prev" title="Sebelumnya"' + (pg.page <= 1 ? ' disabled' : '') + '><i class="fa-solid fa-angle-left"></i></button>' +
                '<span class="pg-info">Hal ' + formatNumber(pg.page) + ' / ' + formatNumber(hal.maxPage) + '</span>' +
                '<button type="button" class="pg-btn" data-pg="next" title="Berikutnya"' + (pg.page >= hal.maxPage ? ' disabled' : '') + '><i class="fa-solid fa-angle-right"></i></button>' +
                '<button type="button" class="pg-btn" data-pg="last" title="Halaman terakhir"' + (pg.page >= hal.maxPage ? ' disabled' : '') + '><i class="fa-solid fa-angles-right"></i></button>' +
            '</div>';
        el.querySelector('[data-pg="size"]').addEventListener('change', e => { pg.size = Number(e.target.value); pg.page = 1; onChange(); });
        el.querySelectorAll('.pg-btn').forEach(b => b.addEventListener('click', () => {
            const a = b.dataset.pg;
            pg.page = a === 'first' ? 1 : a === 'prev' ? pg.page - 1 : a === 'next' ? pg.page + 1 : hal.maxPage;
            onChange();
        }));
    }

    // =====================================================================
    // 8. TABEL PEMASUKAN / PENGELUARAN
    // =====================================================================
    const DOK = {
        IN:  { kunci: 'pemasukan',   tbody: 'tbodyPemasukan',   foot: 'footPemasukan',   jenis: 'filterJenisIn',  kat: 'filterKatIn' },
        OUT: { kunci: 'pengeluaran', tbody: 'tbodyPengeluaran', foot: 'footPengeluaran', jenis: 'filterJenisOut', kat: 'filterKatOut' },
    };
    const barisDok = arah => (dataBagian('dokumen') || {})[DOK[arah].kunci] || [];

    // Opsi jenis dokumen mengikuti data periode ini: pabean sesuai urutan, lalu INHOUSE & semua data
    function isiOpsiJenis(arah) {
        const sel = $(DOK[arah].jenis), lama = sel.value;
        const rows = barisDok(arah), urutan = URUTAN[arah];
        const ada = [...new Set(rows.filter(r => r.pabean).map(r => r.jenis))].sort((a, b) => {
            const ia = urutan.indexOf(a) < 0 ? 99 : urutan.indexOf(a), ib = urutan.indexOf(b) < 0 ? 99 : urutan.indexOf(b);
            return ia === ib ? a.localeCompare(b) : ia - ib;
        });
        let html = '<option value="PABEAN">Semua Dokumen Pabean' + (ada.length ? ' (' + ada.map(j => j.replace('BC ', '')).join(', ') + ')' : '') + '</option>';
        html += ada.map(j => '<option value="' + esc(j) + '">' + esc(j) + (KET_JENIS[j] ? ' (' + esc(KET_JENIS[j]) + ')' : '') + '</option>').join('');
        if (rows.some(r => r.jenis === 'INHOUSE')) html += '<option value="INHOUSE">INHOUSE (Non Pabean)</option>';
        html += '<option value="SEMUA">Semua Data (termasuk INHOUSE)</option>';
        sel.innerHTML = html;
        sel.value = [...sel.options].some(o => o.value === lama) ? lama : 'PABEAN';
    }

    function filterDokumen(arah) {
        const c = DOK[arah];
        const jenis = $(c.jenis).value, namaKat = (KATEGORI[$(c.kat).value] || {}).nama;
        return barisDok(arah).filter(r =>
            (jenis === 'SEMUA' || (jenis === 'PABEAN' ? r.pabean : r.jenis === jenis)) &&
            (!namaKat || namaKat.includes(r.kategori)) &&
            cocokCari([r.nopen, r.bukti, r.kode, r.nama, r.pihak, r.jenis]));
    }

    function renderDocTable(arah) {
        const c = DOK[arah], isIn = arah === 'IN';
        if (!dataBagian('dokumen')) return;
        const rows = filterDokumen(arah);
        if (!rows.length) {
            $(c.tbody).innerHTML = barisInfo(10, 'Tidak ada data ' + (isIn ? 'pemasukan' : 'pengeluaran') + ' yang sesuai dengan kriteria filter.');
            $(c.foot).innerHTML = '';
            return;
        }
        const hal = potong(rows, pager[arah]);
        $(c.tbody).innerHTML = hal.list.map((row, idx) =>
            '<tr class="click" data-bukti="' + esc(row.bukti) + '">' +
                '<td class="no">' + formatNumber(hal.start + idx + 1) + '</td>' +
                '<td>' + getDocBadge(row.jenis) + '</td>' +
                '<td><div class="nopen">' + (row.nopen !== '-' ? 'Nopen: ' + esc(row.nopen) : '-') + '</div><div class="dt">' + tgl(row.tgl_nopen) + '</div></td>' +
                '<td><div class="bukti">' + esc(row.bukti) + '</div><div class="dt">' + tgl(row.tgl_bukti) + '</div></td>' +
                '<td class="kode' + (isIn ? '' : ' out') + '">' + esc(row.kode) + '</td>' +
                '<td><div class="nama">' + esc(row.nama) + '</div><div class="kat-sm">' + esc(row.kategori) + '</div></td>' +
                '<td class="sat">' + esc(row.satuan) + '</td>' +
                '<td class="jml">' + formatNumber(row.jumlah) + '</td>' +
                '<td class="nilai">' + formatCurrency(row.nilai) + '</td>' +
                '<td class="pihak">' + esc(row.pihak) + '</td>' +
            '</tr>'
        ).join('');
        $(c.tbody).querySelectorAll('tr.click').forEach(tr => tr.addEventListener('click', () => openDocDetail(arah, tr.dataset.bukti)));
        renderFoot(c.foot, rows.length, pager[arah], hal, () => renderDocTable(arah), 'Total nilai <strong>' + formatCurrency(sum(rows, 'nilai')) + '</strong>');
    }

    // =====================================================================
    // 9. TABEL MUTASI (dimuat saat tab dibuka)
    // =====================================================================
    const CAT_BADGE = {
        SCRAP:     '<span class="cat-badge cat-scrap">SCRAP / SISA</span>',
        SPAREPART: '<span class="cat-badge cat-spare">SPAREPART</span>',
        MESIN:     '<span class="cat-badge cat-mesin">MESIN &amp; PERALATAN</span>',
    };
    const MUTASI = {
        'tab-mutasi-bb':    { bagian: 'mutasi_bb', tbody: 'tbodyMutasiBB',    foot: 'footMutasiBB',    pg: 'bb', kat: false, filter: r => subFilter.bb === 'ALL' || r.kat === subFilter.bb },
        'tab-mutasi-bj':    { bagian: 'mutasi_bj', tbody: 'tbodyMutasiBJ',    foot: 'footMutasiBJ',    pg: 'bj', kat: false },
        'tab-mutasi-scrap': { bagian: 'mutasi_sm', tbody: 'tbodyMutasiScrap', foot: 'footMutasiScrap', pg: 'sm', kat: true,  filter: r => subFilter.sm === 'ALL' || r.kat === subFilter.sm },
    };

    // Stock opname & penyesuaian belum ada di Report BC: penyesuaian 0, opname & selisih "-"
    function mutasiRow(row, no, withKategori) {
        return '<tr>' +
            '<td class="no">' + formatNumber(no) + '</td>' +
            (withKategori ? '<td>' + (CAT_BADGE[row.kat] || esc(row.kat)) + '</td>' : '') +
            '<td class="kode">' + esc(row.kode) + '</td>' +
            '<td class="nama">' + esc(row.nama) + '</td>' +
            '<td class="sat">' + esc(row.satuan) + '</td>' +
            '<td class="m-awal">' + formatNumber(row.awal) + '</td>' +
            '<td class="m-in">' + (row.masuk ? '+' : '') + formatNumber(row.masuk) + '</td>' +
            '<td class="m-out">' + (row.keluar ? '-' : '') + formatNumber(row.keluar) + '</td>' +
            '<td class="m-adj">0</td>' +
            '<td class="m-akhir">' + formatNumber(row.akhir) + '</td>' +
            '<td class="m-na">-</td>' +
            '<td class="m-na">-</td>' +
            '<td class="m-ket">' + esc(row.ket) + '</td>' +
        '</tr>';
    }

    function renderMutasi(tabId) {
        const m = MUTASI[tabId], data = dataBagian(m.bagian);
        if (!data) return;
        const cols = m.kat ? 13 : 12;
        const rows = data.rows.filter(r => (!m.filter || m.filter(r)) && cocokCari([r.kode, r.nama, r.ket]));
        if (!rows.length) {
            $(m.tbody).innerHTML = barisInfo(cols, 'Tidak ada data yang sesuai dengan kriteria filter.');
            $(m.foot).innerHTML = '';
            return;
        }
        const hal = potong(rows, pager[m.pg]);
        $(m.tbody).innerHTML = hal.list.map((r, i) => mutasiRow(r, hal.start + i + 1, m.kat)).join('');
        renderFoot(m.foot, rows.length, pager[m.pg], hal, () => renderMutasi(tabId));
    }

    function muatMutasi(tabId) {
        const m = MUTASI[tabId];
        if (dataBagian(m.bagian)) { renderMutasi(tabId); return; }
        $(m.tbody).innerHTML = barisInfo(m.kat ? 13 : 12, MEMUAT, 'load');
        $(m.foot).innerHTML = '';
        const kode = kodePeriode(periode);
        ambil(m.bagian)
            .then(d => { if (d) renderMutasi(tabId); })
            .catch(() => {
                if (kode !== kodePeriode(periode)) return;
                $(m.tbody).innerHTML = barisInfo(m.kat ? 13 : 12, GAGAL, 'err');
                showToast('Gagal memuat data mutasi. Coba klik Terapkan lagi.', 'error');
            });
    }

    function renderSemuaTabel() {
        renderDocTable('IN');
        renderDocTable('OUT');
        Object.keys(MUTASI).forEach(renderMutasi);
    }

    // =====================================================================
    // 10. MODAL DETAIL DOKUMEN
    // =====================================================================
    function openDocDetail(arah, bukti) {
        const isIn = arah === 'IN';
        const items = barisDok(arah).filter(r => r.bukti === bukti);
        if (!items.length) return;
        const doc = items[0];

        $('modalDocTitle').textContent = 'Rincian Dokumen ' + doc.jenis + (doc.nopen !== '-' ? ' — Nopen ' + doc.nopen : '');
        $('modalDocBody').innerHTML =
            '<div class="aju">' +
                '<div><div class="k">' + (isIn ? 'Nomor Bukti Penerimaan Barang (BPB)' : 'Nomor Bukti Pengeluaran Barang (BPPB)') + '</div>' +
                '<div class="v">' + esc(doc.bukti) + '</div></div>' +
                '<span class="st"><i class="fa-solid fa-layer-group" style="margin-right:4px"></i> ' + formatNumber(items.length) + ' Item Barang</span>' +
            '</div>' +
            '<div class="meta">' +
                '<div><span class="k">Jenis Dokumen Pabean</span><span class="v">' + esc(doc.jenis) + (KET_JENIS[doc.jenis] ? ' <span style="font-weight:500;color:#64748b">(' + esc(KET_JENIS[doc.jenis]) + ')</span>' : '') + '</span></div>' +
                '<div><span class="k">Nomor &amp; Tanggal Pendaftaran</span><span class="v">' + esc(doc.nopen) + ' / ' + tgl(doc.tgl_nopen) + '</span></div>' +
                '<div><span class="k">' + (isIn ? 'No. &amp; Tgl Bukti Penerimaan (BPB)' : 'No. &amp; Tgl Bukti Pengeluaran (BPPB)') + '</span><span class="v2">' + esc(doc.bukti) + ' (' + tgl(doc.tgl_bukti) + ')</span></div>' +
                '<div><span class="k">Valuta Transaksi</span><span class="v2">' + esc([...new Set(items.map(r => r.valuta))].join(', ')) + '</span></div>' +
                '<div class="full"><span class="k">' + (isIn ? 'Pemasok / Pengirim' : 'Pembeli / Penerima') + '</span><span class="v">' + esc(doc.pihak) + '</span></div>' +
            '</div>' +
            '<div>' +
                '<h4>Rincian Item Barang:</h4>' +
                '<div class="items"><table>' +
                    '<thead><tr><th>Kode Barang</th><th>Uraian Barang</th><th class="r">Jumlah</th><th class="r">Nilai Pabean (IDR)</th></tr></thead>' +
                    '<tbody>' + items.map(r =>
                        '<tr><td class="kd">' + esc(r.kode) + '</td><td style="font-weight:500">' + esc(r.nama) + '</td>' +
                        '<td class="r" style="font-weight:700;white-space:nowrap">' + formatNumber(r.jumlah) + ' ' + esc(r.satuan) + '</td>' +
                        '<td class="r" style="font-weight:700;color:#0f172a;white-space:nowrap">' + formatCurrency(r.nilai) + '</td></tr>'
                    ).join('') + '</tbody>' +
                    (items.length > 1 ? '<tfoot><tr><td colspan="3">Total</td><td class="r">' + formatCurrency(sum(items, 'nilai')) + '</td></tr></tfoot>' : '') +
                '</table></div>' +
            '</div>';

        $('detailModal').classList.add('open');
    }
    function closeDetailModal() { $('detailModal').classList.remove('open'); }

    // =====================================================================
    // 11. MUAT PERIODE
    // =====================================================================
    const SPIN = '<i class="fa-solid fa-spinner fa-spin" style="color:#2563eb;margin-right:8px"></i>';

    function muatPeriode(pesan) {
        const kode = kodePeriode(periode), label = labelPeriode(periode);
        $('periodPill').textContent = 'Periode: ' + label;
        $('docTypePeriod').textContent = label;

        // dokumen: KPI, ringkasan, tabel pemasukan & pengeluaran
        kpiMemuat();
        $('docLatest').innerHTML = '<div class="empty">' + SPIN + 'Memuat...</div>';
        $('rekapBars').innerHTML = '<div class="empty">' + SPIN + 'Memuat...</div>';
        pesanChart('docTypeChart', '<i class="fa-solid fa-spinner fa-spin"></i> Memuat...');
        ['IN', 'OUT'].forEach(a => { $(DOK[a].tbody).innerHTML = barisInfo(10, MEMUAT, 'load'); $(DOK[a].foot).innerHTML = ''; });

        ambil('dokumen').then(d => {
            if (!d) return;
            const r = d.ringkasan;
            updateKPIs(r.kpi);
            renderDocLatest(r.terbaru);
            renderRekapBars(r.per_jenis, r.kpi);
            renderDonut(r.per_jenis);
            isiOpsiJenis('IN');
            isiOpsiJenis('OUT');
            renderDocTable('IN');
            renderDocTable('OUT');
            if (pesan) showToast('Data periode ' + label + ' berhasil dimuat.', 'success');
        }).catch(() => {
            if (kode !== kodePeriode(periode)) return;
            ['kpiInValue', 'kpiOutValue', 'kpiExpValue'].forEach(id => $(id).textContent = '-');
            $('docLatest').innerHTML = '<div class="empty">' + GAGAL + '</div>';
            $('rekapBars').innerHTML = '<div class="empty">' + GAGAL + '</div>';
            pesanChart('docTypeChart', 'Gagal memuat data.');
            ['IN', 'OUT'].forEach(a => $(DOK[a].tbody).innerHTML = barisInfo(10, GAGAL, 'err'));
            showToast('Gagal memuat data periode ' + label + '. Coba klik Terapkan lagi.', 'error');
        });

        // tren bulanan dimuat terpisah (rentang 1 bulan perlu hitung Januari s/d bulan itu)
        $('trendYear').textContent = '-';
        pesanChart('trendChart', '<i class="fa-solid fa-spinner fa-spin"></i> Menghitung tren bulanan...');
        ambil('tren').then(t => { if (t) renderTren(t); }).catch(() => {
            if (kode === kodePeriode(periode)) pesanChart('trendChart', 'Gagal memuat grafik tren.');
        });

        // tab mutasi yang sedang terbuka; tab mutasi lain dimuat saat dibuka
        Object.values(MUTASI).forEach(m => { $(m.tbody).innerHTML = ''; $(m.foot).innerHTML = ''; });
        if (MUTASI[currentActiveTab]) muatMutasi(currentActiveTab);
    }

    function applyPeriode() {
        const baru = {
            dari: $('dariTahun').value + '-' + $('dariBulan').value,
            sampai: $('sampaiTahun').value + '-' + $('sampaiBulan').value,
        };
        if (baru.dari > baru.sampai) {
            showToast('Periode awal (' + namaBulan(baru.dari) + ') tidak boleh setelah periode akhir (' + namaBulan(baru.sampai) + ').', 'error');
            return;
        }
        if (jumlahBulan(baru.dari, baru.sampai) > MAKS_BULAN) {
            showToast('Rentang periode maksimal ' + MAKS_BULAN + ' bulan.', 'error');
            return;
        }
        if (kodePeriode(baru) === kodePeriode(periode)) {
            // periode sama: muat ulang data terbaru (lewati cache server)
            ['dokumen', 'tren', 'mutasi_bb', 'mutasi_bj', 'mutasi_sm'].forEach(b => { segarBerikut.add(b); delete muatan[b]; });
        } else {
            Object.keys(muatan).forEach(b => delete muatan[b]);
        }
        periode = baru;
        resetHalaman();
        muatPeriode(true);
    }

    // =====================================================================
    // 12. EXPORT EXCEL (tab aktif + filter yang sedang dipakai)
    // =====================================================================
    const TAB_EXPORT = {
        'tab-dashboard': 'ringkasan', 'tab-pemasukan': 'pemasukan', 'tab-pengeluaran': 'pengeluaran',
        'tab-mutasi-bb': 'mutasi_bb', 'tab-mutasi-bj': 'mutasi_bj', 'tab-mutasi-scrap': 'mutasi_sm',
    };

    async function exportExcel() {
        const btn = $('btnExcel'), tab = TAB_EXPORT[currentActiveTab];
        const params = new URLSearchParams({ dari: periode.dari, sampai: periode.sampai, tab, q: $('globalSearchInput').value.trim() });
        if (tab === 'pemasukan' || tab === 'pengeluaran') {
            const c = DOK[tab === 'pemasukan' ? 'IN' : 'OUT'];
            params.set('jenis', $(c.jenis).value);
            params.set('kategori', $(c.kat).value);
        }
        if (tab === 'mutasi_bb') params.set('sub', subFilter.bb);
        if (tab === 'mutasi_sm') params.set('sub', subFilter.sm);

        const isiLama = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin" style="color:#34d399"></i> Menyiapkan Excel...';
        try {
            const res = await fetch(URL_EXPORT + '?' + params);
            if (!res.ok || !(res.headers.get('Content-Type') || '').includes('spreadsheetml')) throw new Error('HTTP ' + res.status);
            const blob = await res.blob();
            const cocok = /filename="?([^"]+)"?/.exec(res.headers.get('Content-Disposition') || '');
            const nama = cocok ? cocok[1] : 'Dashboard BC.xlsx';
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url; a.download = nama;
            document.body.appendChild(a); a.click(); a.remove();
            setTimeout(() => URL.revokeObjectURL(url), 1000);
            showToast('File "' + nama + '" berhasil diunduh.', 'success');
        } catch (e) {
            showToast('Gagal membuat file Excel. Coba lagi beberapa saat.', 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = isiLama;
        }
    }

    // =====================================================================
    // 13. EVENT & INIT
    // =====================================================================
    document.querySelectorAll('#reportTabs .tab-btn').forEach(b => b.addEventListener('click', () => switchTab(b.dataset.tab)));

    document.querySelectorAll('.dbv2 .sub-btn').forEach(b => b.addEventListener('click', () => {
        document.querySelectorAll('.dbv2 .sub-btn[data-sub="' + b.dataset.sub + '"]').forEach(x => x.classList.toggle('on', x === b));
        subFilter[b.dataset.sub] = b.dataset.val;
        pager[b.dataset.sub].page = 1;
        renderMutasi(b.dataset.sub === 'bb' ? 'tab-mutasi-bb' : 'tab-mutasi-scrap');
    }));

    document.querySelectorAll('.kat-select').forEach(sel => {
        sel.innerHTML = '<option value="ALL">Semua Kategori</option>' +
            Object.entries(KATEGORI).map(([id, k]) => '<option value="' + id + '">' + esc(k.label) + '</option>').join('');
    });
    [['filterJenisIn', 'IN'], ['filterKatIn', 'IN'], ['filterJenisOut', 'OUT'], ['filterKatOut', 'OUT']].forEach(([id, arah]) =>
        $(id).addEventListener('change', () => { pager[arah].page = 1; renderDocTable(arah); }));

    let tundaCari = null;
    $('globalSearchInput').addEventListener('input', () => {
        clearTimeout(tundaCari);
        tundaCari = setTimeout(() => { resetHalaman(); renderSemuaTabel(); }, 250);
    });
    $('btnApply').addEventListener('click', applyPeriode);
    $('btnExcel').addEventListener('click', exportExcel);

    document.querySelectorAll('#detailModal [data-close]').forEach(b => b.addEventListener('click', closeDetailModal));
    $('detailModal').addEventListener('click', e => { if (e.target.id === 'detailModal') closeDetailModal(); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') closeDetailModal(); });

    ['dari', 'sampai'].forEach(u => {
        $(u + 'Tahun').value = PERIODE_AWAL.slice(0, 4);
        $(u + 'Bulan').value = PERIODE_AWAL.slice(5, 7);
    });
    muatPeriode(false);
})();
</script>
@endsection
