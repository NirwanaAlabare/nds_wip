@extends('layouts.index')

@section('custom-link')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('plugins/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css') }}">
@verbatim
<style>
    /* Dashboard efficiency (dari mockup_report_dashboard_efficiency.html).
    Semua style di-scope ke .effd agar tidak bentrok dengan AdminLTE/Bootstrap.
    Class mockup yang bentrok di-rename: card -> ed-card, btn -> ed-btn, modal -> ed-modal, row -> ed-row */
    .effd{--bg:#eef3f8;--ink:#17283b;--muted:#5f6f82;--navy:#1f3f63;--navy2:#2c5a85;--gold:#d8b98a;--cream:#fffcf6;--line:#e2e8ef;--green:#0d7f5f;--amber:#b7791f;--red:#c62d3a;--blue2:#a9c4de}.effd *{box-sizing:border-box}.effd{margin:0;background:var(--bg) radial-gradient(#dde5ee 1px,transparent 1px) 0 0/14px 14px;font-family:Lexend,"Segoe UI",Arial,sans-serif;color:var(--ink);font-weight:400;line-height:1.4}.effd button,.effd input,.effd select{font:inherit}
    /* header */
    .effd .hero{background:linear-gradient(100deg,#183553,#24476d 45%,#3f6c97);border-bottom:5px solid var(--gold);position:relative}.effd .hero:before{content:"";position:absolute;inset:0;background:repeating-linear-gradient(0deg,rgba(255,255,255,.035) 0 1px,transparent 1px 3px),repeating-linear-gradient(90deg,rgba(255,255,255,.03) 0 1px,transparent 1px 3px)}.effd .hero-in{position:relative;padding:16px 26px;display:flex;justify-content:space-between;align-items:center;gap:16px}.effd .brand{display:flex;gap:16px;align-items:center}.effd .logo{width:52px;height:52px;background:#fff;border-radius:10px;display:grid;place-items:center}.effd .logo span{width:42px;height:42px;border-radius:7px;background:var(--navy);color:#fff;display:grid;place-items:center;font-weight:700}.effd .eyebrow{font-size:.72rem;letter-spacing:.12em;color:#e3ebf4;font-weight:500}.effd .hero h1{margin:2px 0;color:#fff;font-size:1.75rem;font-weight:600}.effd .meta{color:#f3e7d3;font-size:.8rem}.effd .app{padding:16px 22px 28px}
    /* filter */
    .effd .inp{background:#fffaf1;border:1px solid #e1d2b8;border-radius:7px;padding:8px 11px;font-size:.92rem;color:var(--ink);min-width:150px}.effd .ed-btn{background:var(--navy2);color:#fff;border:0;border-radius:7px;padding:9px 14px;cursor:pointer;font-size:.9rem}.effd .ed-btn:hover{background:var(--navy)}
    /* bento */
    .effd .ic{width:30px;height:30px;border-radius:8px;background:var(--navy);display:grid;place-items:center;flex:none}.effd .ic svg{width:17px;height:17px;stroke:#fff;fill:none;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round}.effd .sub{font-size:.85rem;color:var(--muted)}.effd .sub b{color:var(--ink);font-weight:600}.effd .click{cursor:pointer}.effd .click:hover{box-shadow:0 6px 16px rgba(31,63,99,.15)}.effd .hint{font-size:.75rem;color:var(--navy2);font-weight:600;margin-top:4px}.effd .good{color:var(--green)}.effd .warn{color:var(--amber)}.effd .bad{color:var(--red)}.effd .lg{display:inline-flex;align-items:center;gap:5px;margin-right:10px}.effd .sw{width:10px;height:10px;border-radius:3px;display:inline-block}.effd .kgrid{display:grid;grid-template-columns:repeat(5,1fr);gap:12px;margin-bottom:14px}.effd .kc{background:#fff;border:1px solid var(--line);border-top:4px solid var(--navy2);border-radius:12px;padding:6px;box-shadow:0 1px 3px rgba(31,63,99,.06)}.effd .kc .kin{border:1.5px dashed var(--gold);border-radius:8px;padding:12px 12px 10px;height:100%;background:linear-gradient(180deg,#fff,#f7f9fc)}.effd .kc .lab{display:flex;align-items:center;gap:9px;font-size:.76rem;font-weight:600;letter-spacing:.05em;text-transform:uppercase;color:#46586d}.effd .kv{font-size:1.75rem;font-weight:600;margin:12px 0 4px;font-variant-numeric:tabular-nums}.effd .kc .hint{display:inline;margin:0}@media(max-width:1200px){.effd .kgrid{grid-template-columns:repeat(3,1fr)}}@media(max-width:700px){.effd .kgrid{grid-template-columns:1fr 1fr}}
    /* footer-anchor */
    .effd .wbar{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap}.effd .chip{padding:4px 12px!important}.effd .chip b{font-size:1rem!important}.effd #wsBody td{padding:6px 8px;font-size:.84rem}.effd #wsHead th{padding:7px 8px;font-size:.7rem}.effd #wsBody td:nth-child(1){max-width:210px}.effd #wsBody td,.effd #wsHead th{padding-left:6px!important;padding-right:6px!important}.effd #wsBody td:nth-child(2){max-width:200px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.effd #wsBody .s2{font-size:.72rem;max-width:220px}.effd #wsBody .tag{padding:2px 8px;font-size:.72rem}.effd .tw{margin-top:8px!important}
    /* cards */
    .effd .ed-card{background:#fff;border:1px solid var(--line);border-top:3px solid var(--navy2);border-radius:12px;padding:14px 16px;margin-bottom:14px;box-shadow:0 1px 3px rgba(31,63,99,.06)}.effd .head{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:8px;flex-wrap:wrap}.effd .head h3{margin:0;font-size:1.15rem;font-weight:600;color:var(--navy)}.effd .head p{margin:3px 0 0;font-size:.82rem;color:var(--muted)}.effd .legend{font-size:.8rem;color:var(--muted);display:flex;flex-wrap:wrap;align-items:center}.effd #combo svg text{font-family:inherit;font-size:12px;fill:#5f6f82}.effd #combo svg .v{fill:#17283b;font-weight:600}.effd #combo svg .pane{font-size:11px;font-weight:600;fill:#46586d;letter-spacing:.04em}
    /* ticker */
    .effd .ticker{display:flex;align-items:stretch;background:#fffaf0;border:1px solid #efd9b3;border-left:5px solid #d08a2e;border-radius:12px;margin-bottom:14px;overflow:hidden}.effd .tk-l{display:flex;flex-direction:column;justify-content:center;padding:10px 16px;background:#fdf0da;min-width:230px}.effd .tk-l b{font-size:.95rem;color:#8a5a12}.effd .tk-l span{font-size:.75rem;color:#8a6a3a}.effd .tk-m{flex:1;overflow:hidden;position:relative;display:flex;align-items:center;mask-image:linear-gradient(90deg,transparent,#000 3%,#000 97%,transparent)}.effd .tk-track{display:inline-flex;white-space:nowrap;animation:tick 40s linear infinite}.effd .tk-track>span{display:inline-flex;gap:40px;padding-right:40px}.effd .ticker:hover .tk-track{animation-play-state:paused}@keyframes tick{from{transform:translateX(0)}to{transform:translateX(-50%)}}.effd .tki{font-size:.92rem}.effd .tki .ws{font-weight:600;color:var(--navy)}.effd .tki .old{color:#8a99ad;text-decoration:line-through}.effd .tki .up{color:var(--green);font-weight:600}.effd .tki .dn{color:var(--red);font-weight:600}.effd .tki .d{color:var(--muted);font-size:.8rem}.effd .tk-r{display:flex;align-items:center;padding:0 14px}.effd .tk-empty{padding:12px 16px;font-size:.9rem;color:#46586d}
    /* ws table */
    .effd .chips{display:flex;gap:8px;flex-wrap:wrap;align-items:center}.effd .chip{border:1px solid #d6dfe8;background:#fff;border-radius:9px;padding:6px 14px;cursor:pointer;color:#46586d;font-size:.86rem;display:flex;gap:7px;align-items:baseline}.effd .chip b{font-size:1.15rem;color:var(--ink)}.effd .chip.on{border-color:var(--navy2);background:#eef4fa;box-shadow:inset 0 -3px 0 var(--navy2)}.effd .chip.op b{color:var(--navy2)}.effd .chip.cl b{color:var(--green)}.effd .tot{font-size:.85rem;color:var(--muted);display:flex;gap:16px;flex-wrap:wrap}.effd .tot b{color:var(--ink)}.effd .tw{overflow:auto;max-height:620px;margin-top:10px;border:1px solid #edf1f5;border-radius:10px}.effd table{width:100%;border-collapse:collapse;font-size:.88rem}.effd th{position:sticky;top:0;background:#f6f8fb;text-align:left;font-size:.75rem;text-transform:uppercase;letter-spacing:.05em;color:#46586d;padding:10px;border-bottom:1px solid var(--line);white-space:nowrap;cursor:pointer;user-select:none;z-index:1}.effd th.r,.effd td.r{text-align:right}.effd th .ar{color:#b9c4d0;margin-left:3px;font-size:.7rem}.effd th.act{color:var(--navy)}.effd th.act .ar{color:var(--navy)}.effd td{padding:10px;border-bottom:1px solid #eef2f6;vertical-align:middle}.effd tr.ed-row{cursor:pointer}.effd tr.ed-row:hover td{background:#f7fafd}.effd .wsn{font-weight:600;color:var(--navy2)}.effd .s2{font-size:.78rem;color:var(--muted);white-space:nowrap;max-width:280px;overflow:hidden;text-overflow:ellipsis}.effd .tag{display:inline-block;padding:3px 10px;border-radius:99px;font-size:.78rem;font-weight:600;white-space:nowrap}.effd .t-open{background:#e6eef7;color:var(--navy2)}.effd .t-close{background:#e3f4ef;color:var(--green)}.effd .t-good{background:#e3f4ef;color:var(--green)}.effd .t-warn{background:#fbf1e1;color:#8a5a12}.effd .t-bad{background:#fbe6e8;color:var(--red)}.effd .t-info{background:#eef2f6;color:#46586d}.effd tr.det td{background:#fafcfe;padding:6px 10px 12px 28px}.effd tr.det table{font-size:.82rem}.effd tr.det th{position:static;background:none;cursor:default}.effd .dummy{display:inline-block;font-size:.7rem;font-weight:600;background:#fbf1e1;color:#8a5a12;border-radius:99px;padding:2px 8px;vertical-align:2px;margin-left:6px}
    /* modal */
    .effd .ed-modal{position:fixed;inset:0;background:rgba(15,30,50,.45);display:none;align-items:center;justify-content:center;z-index:1060;padding:20px}.effd .ed-modal.open{display:flex}.effd .mbox{background:#fff;border-radius:14px;border-top:4px solid var(--navy2);width:min(1000px,100%);max-height:90vh;overflow:auto;padding:18px 20px;box-shadow:0 20px 50px rgba(0,0,0,.3)}.effd .mhead{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:12px}.effd .mhead h3{margin:2px 0 0;font-size:1.25rem;font-weight:600;color:var(--navy)}.effd .mx{border:0;background:#eef3f8;border-radius:8px;width:36px;height:36px;font-size:1.3rem;cursor:pointer;color:var(--navy)}.effd .cmi{display:grid;grid-template-columns:minmax(220px,1fr) 3fr auto;gap:14px;align-items:center;padding:12px 14px;border:1px solid #efe2c8;border-left:4px solid #d08a2e;border-radius:9px;background:#fffdf8;margin-bottom:8px}.effd .cmw{display:flex;flex-direction:column;gap:2px;font-size:.86rem;min-width:0}.effd .cmt{display:flex;align-items:center;flex-wrap:wrap;gap:6px 4px}.effd .cmp{display:inline-flex;flex-direction:column;align-items:center;padding:5px 12px;border:1px solid #e1e7ee;border-radius:8px;background:#fff;width:132px;box-sizing:border-box;flex:0 0 auto}.effd .cmp b{white-space:nowrap}.effd .cmp b{font-size:.98rem;color:#8a99ad;text-decoration:line-through}.effd .cmp small{font-size:.72rem;color:var(--muted)}.effd .cmp.now{border-color:var(--navy2);background:#eef4fa}.effd .cmp.now b{color:var(--navy);text-decoration:none;font-size:1.05rem}.effd .cma{font-size:.8rem;font-weight:600;white-space:nowrap;width:78px;flex:0 0 auto;text-align:center}.effd .cma:before{content:"→ ";color:#9aa8b8}.effd .cma.up{color:var(--green)}.effd .cma.dn{color:var(--red)}.effd .cms{display:flex;flex-direction:column;align-items:flex-end;gap:3px}.effd .cms small{font-size:.75rem;color:var(--muted)}.effd .footer{font-size:.78rem;color:var(--muted);border-top:1px dashed var(--gold);padding-top:10px;display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap}.effd #tip{position:fixed;pointer-events:none;background:#17283b;color:#fff;font-size:.82rem;padding:9px 11px;border-radius:9px;line-height:1.5;display:none;z-index:1070;max-width:360px}@media(max-width:1100px){.effd .cmi{grid-template-columns:1fr}.effd .cms{align-items:flex-start}}@media(max-width:700px){.effd .tk-l{min-width:0}}@media print{.effd .ed-btn,.effd .tk-r{display:none}.effd .tk-track{animation:none;padding-left:0;flex-wrap:wrap;white-space:normal}.effd .tw{max-height:none}}.effd .sumrow{display:grid;grid-template-columns:repeat(5,1fr);gap:8px;margin:10px 0}.effd .sumrow>div{background:#f6f8fb;border:1px solid #e6ecf2;border-radius:10px;padding:8px 12px;display:flex;flex-direction:column}.effd .sumrow>div>span{font-size:.72rem;color:var(--muted);text-transform:uppercase;letter-spacing:.04em}.effd .sumrow b{font-size:1.15rem;color:var(--ink)}.effd .sumrow small{font-size:.74rem;color:var(--muted)}.effd .mbar{height:4px;background:#e8edf3;border-radius:3px;margin:3px 0 1px auto;width:90px;overflow:hidden}.effd .mbar i{display:block;height:100%;border-radius:3px}.effd .mut{color:#8a99aa}.effd #wsFoot td{position:sticky;bottom:0;background:#eef3f8;font-weight:700;padding:7px 8px;font-size:.82rem;border-top:2px solid var(--navy2)}.effd tr.dt td{font-weight:700;border-top:1px solid var(--line)}@media(max-width:900px){.effd .sumrow{grid-template-columns:repeat(2,1fr)}}.effd .lns{display:flex;flex-wrap:wrap;gap:4px}.effd .lns span{background:#eef3f8;border:1px solid #dbe4ee;border-radius:6px;padding:1px 7px;font-size:.75rem;color:#2c4a6b;white-space:nowrap}.effd #mWsBody td{padding:6px 8px;font-size:.84rem}.effd .mins{font-size:.76rem;color:var(--muted);margin-bottom:4px}.effd .mins b{color:var(--ink)}.effd .hmwrap{display:flex;gap:56px;flex-wrap:wrap;margin-top:6px}.effd .hmt{border-collapse:separate;border-spacing:3px;width:auto;flex:0 0 auto}.effd .hmt td.c{width:58px}.effd .hmt td.r{padding-left:14px;min-width:120px}.effd .hmt th{position:static;background:none;padding:2px 4px;font-size:.7rem;cursor:default;border:0}.effd .hmt th small{display:block;font-weight:400;font-size:.62rem;color:var(--muted);text-transform:none}.effd .hmt th[data-hk]{cursor:pointer!important;user-select:none;white-space:nowrap}.effd .hmt th[data-hk]:hover{color:var(--navy)}.effd .hmt td{padding:0 4px;border:0;font-size:.8rem;white-space:nowrap}.effd .hmt td.ln{font-weight:600;color:var(--ink);padding-right:10px}.effd .hmt .c{text-align:center}.effd .hc{display:block;height:22px;min-width:34px;border-radius:5px;cursor:pointer;transition:transform .1s}.effd .hc:hover{transform:scale(1.12);box-shadow:0 0 0 2px var(--navy2)}.effd .hc.e{background:repeating-linear-gradient(45deg,#f3f5f8 0 4px,#fff 4px 8px);cursor:default}.effd .hc.e:hover{transform:none;box-shadow:none}.effd .hmleg{display:flex;align-items:center;gap:8px;font-size:.75rem;color:var(--muted)}.effd .hmleg i{width:140px;height:10px;border-radius:5px;background:linear-gradient(90deg,rgba(206,72,82,.9),#eef1f4,rgba(46,142,90,.9))}.effd .lk{display:grid;grid-template-columns:repeat(5,1fr);gap:8px;margin-bottom:12px}.effd .lk>div{background:#f6f8fb;border:1px solid #e6ecf2;border-radius:10px;padding:8px 12px;display:flex;flex-direction:column}.effd .lk>div>span{font-size:.7rem;color:var(--muted);text-transform:uppercase;letter-spacing:.04em}.effd .lk b{font-size:1.15rem}.effd .lk small{font-size:.74rem;color:var(--muted)}.effd #mLineBody td{padding:6px 8px;font-size:.84rem}.effd #mLineBody tr.sub2 td{border-top:0}.effd .dsw{display:inline-flex;gap:4px;flex-wrap:wrap}.effd .dsw button{border:1px solid #d6dfe8;background:#fff;border-radius:6px;padding:2px 8px;font:inherit;font-size:.75rem;cursor:pointer;color:#46586d}.effd .dsw button.on{background:var(--navy2);color:#fff;border-color:var(--navy2)}.effd .hmt.many{flex:1 1 100%}.effd .hmt.many td.c{width:auto}.effd .hmt.many .hc{min-width:22px;height:18px}.effd .hmt td.wk,.effd .hmt th.wk{padding-left:10px}.effd .hmtool{display:flex;flex-direction:column;align-items:flex-end;gap:6px}.effd #bXls{white-space:nowrap}.effd .hmt td.ern{position:relative;font-size:.78rem;color:var(--ink);min-width:90px;padding-bottom:3px}.effd .hmt td.ern i{position:absolute;right:4px;bottom:0;height:2px;background:#9fb3c8;border-radius:2px}.effd #mEarnBody td{padding:6px 8px;font-size:.85rem}.effd .ebw{display:flex;align-items:center;gap:8px}.effd .eb{flex:0 0 80px;height:5px;background:#edf1f5;border-radius:3px;overflow:hidden}.effd .ebw .s2{min-width:34px}.effd .eb i{display:block;height:100%;background:var(--navy2);border-radius:4px}.effd #mEarnFoot td{position:sticky;bottom:0;background:#eef3f8;font-weight:700;padding:7px 8px;border-top:2px solid var(--navy2)}.effd .kchart{margin:-4px 0 12px}.effd .kleg{display:flex;gap:16px;font-size:.75rem;color:var(--muted);justify-content:flex-end}.effd .kleg i{display:inline-block;width:16px;margin-right:6px;vertical-align:middle;border-top:2px solid #1f3f63}.effd .kleg i.av{border-top:2px dashed #b9c6d3}


    /* ===== TEMA MASTER SO PPIC (hanya warna, font, garis; layout & fitur tetap) ===== */
    .effd{--bg:#f3f6fa;--ink:#18212f;--muted:#667085;--navy:#0b1f3f;--navy2:#1d4ed8;--gold:#dbe5f3;--cream:#eef2f9;--line:#e4e9f0;--green:#15803d;--amber:#b45309;--red:#e11d48;--blue2:#bfdbfe;--grad:linear-gradient(135deg,#0b1f3f,#1d4ed8)}.effd{background:radial-gradient(1200px 500px at 100% -10%,#e0f7f5 0,transparent 60%),radial-gradient(900px 400px at -10% 10%,#ece8ff 0,transparent 55%),var(--bg);font-family:"Plus Jakarta Sans","Segoe UI",Arial,sans-serif;font-weight:500}.effd b,.effd .kv,.effd h1,.effd h3{font-weight:700}
    /* header */
    .effd .hero{background:linear-gradient(120deg,#0b1f3f 0%,#1d4ed8 55%,#0ea5a4 100%) border-box;border-bottom-color:transparent;box-shadow:0 12px 30px -16px #1d4ed888}.effd .hero:before{bottom:-5px;background:radial-gradient(circle 140px at calc(100% - 80px) 10px,#ffffff14 99%,transparent),radial-gradient(circle 110px at calc(100% - 300px) 110%,#2dd4bf26 99%,transparent)}.effd .hero h1{font-weight:800;letter-spacing:-.3px}.effd .eyebrow{color:#bfd3f0;font-weight:600}.effd .meta{color:#d7e5f7}.effd .logo{background:#ffffff1f;border:1px solid #ffffff40}.effd .logo span{background:linear-gradient(135deg,#2dd4bf,#60a5fa);color:#0b1f3f;font-weight:800}
    /* filter */
    .effd .inp{background:#fff;border-color:#dfe5ee;border-radius:10px;font-weight:500}.effd .inp:focus{outline:none;border-color:#0ea5a4;box-shadow:0 0 0 3px #0ea5a422}.effd .ed-btn{background:var(--grad);border-radius:10px;font-weight:700}.effd .ed-btn:hover{background:linear-gradient(135deg,#13305e,#2563eb)}
    /* kartu KPI */
    .effd .kc{--c:#0b1f3f;border-color:color-mix(in srgb,var(--c) 22%,#fff);border-top-color:var(--c);border-radius:14px;background:linear-gradient(150deg,color-mix(in srgb,var(--c) 13%,#fff) 0%,#fff 70%)}.effd .kc:nth-child(2){--c:#0e7f9c}.effd .kc:nth-child(3){--c:#7c3aed}.effd .kc:nth-child(4){--c:#0284c7}.effd .kc:nth-child(5){--c:#15803d}.effd .kc:nth-child(6){--c:#4f46e5}.effd .kc:nth-child(7){--c:#c2620a}.effd .kc:nth-child(8){--c:#0f857d}.effd .kc:nth-child(9){--c:#2563eb}.effd .kc:nth-child(10){--c:#a21caf}.effd .kc .kin{border-color:transparent;background:none}.effd .kc .lab{text-transform:none;letter-spacing:0;font-size:.86rem;color:color-mix(in srgb,var(--c) 70%,#475467)}.effd .kc .ic{background:color-mix(in srgb,var(--c) 14%,#fff)}.effd .kc .ic svg{stroke:var(--c);stroke-width:2}.effd .kv{font-weight:800;letter-spacing:-.5px}.effd .kv:not(.good):not(.warn):not(.bad){color:var(--c)}.effd .kc .hint{color:var(--c);font-weight:700}.effd .sub b{font-weight:700}.effd .click:hover{box-shadow:0 6px 18px -8px #10182855}
    /* kartu besar */
    .effd .ed-card{border-color:var(--line);border-top-color:#1d4ed8;border-radius:16px;box-shadow:0 1px 2px #1018280a}.effd .head h3{font-weight:700;color:var(--ink)}.effd #combo svg text{fill:#667085;font-weight:500}.effd #combo svg .v{fill:#18212f;font-weight:700}.effd #combo svg .pane{fill:#475467;font-weight:700}
    /* ticker: gaya notifikasi pink */
    .effd .ticker{background:#fff1f2;border-color:#fecdd3;border-left-color:#e11d48;border-radius:14px;box-shadow:0 4px 14px -8px #e11d4840}.effd .tk-l{background:#ffe4e8}.effd .tk-l b{color:#be123c;font-weight:800}.effd .tk-l span{color:#8a3a4a}.effd .tki .ws{color:#9f1239;font-weight:700}.effd .tki .old{color:#94737a}.effd .tki .up,.effd .tki .dn{font-weight:700}.effd .tk-r .ed-btn{background:#e11d48;border-radius:99px}.effd .tk-r .ed-btn:hover{background:#be123c}.effd .dummy{background:#fff4e0;color:#92500a;font-weight:700}.effd .tk-l .dummy{background:#fff;color:#be123c}
    /* tabel */
    .effd .chip{border-color:#dfe5ee;border-radius:99px}.effd .chip.on{background:#e0f2fe;border-color:#7cc4ef;box-shadow:none;color:#0369a1}.effd .chip.op b{color:#1d4ed8}.effd .sumrow>div,.effd .lk>div{background:linear-gradient(150deg,#eef4ff,#fff 75%);border-color:#dfe7f5;border-radius:12px}.effd .sumrow b,.effd .lk b{font-weight:800}.effd .tw{border-color:var(--line);border-radius:12px}.effd th{background:#f1f5fb;color:#475467;font-weight:700}.effd #wsHead th{background:linear-gradient(#eaf0fb,#eaf0fb)}.effd th.act,.effd th.act .ar{color:#1d4ed8}.effd .hmt th{background:none}.effd tr.ed-row:nth-child(even) td{background:#fbfcff}.effd tr.ed-row:hover td{background:#f0f7ff}.effd .wsn{color:#1d4ed8;font-weight:700}.effd .tag{font-weight:700}.effd .t-open{background:#eaf1ff;color:#1d4ed8}.effd .t-close,.effd .t-good{background:#e8f7ee}.effd .t-warn{background:#fff4e0;color:#92500a}.effd .t-bad{background:#ffecf0;color:#be123c}.effd .lns span{background:#e0f2fe;border-color:#cbe8fb;color:#0369a1}.effd #wsFoot td,.effd #mEarnFoot td{background:#0f2a52;color:#fff;border-top-color:#0f2a52}.effd #wsFoot td *,.effd #mEarnFoot td *{color:#fff!important}
    /* peta line */
    .effd .hmleg i{background:linear-gradient(90deg,rgba(225,29,72,.85),rgba(225,29,72,.3) 33%,rgba(245,158,11,.7) 34%,rgba(245,158,11,.3) 66%,rgba(22,163,74,.25) 67%,rgba(22,163,74,.85))}.effd .hc:hover{box-shadow:0 0 0 2px #1d4ed8}.effd .dsw button.on{background:#1d4ed8;border-color:#1d4ed8}
    /* modal */
    .effd .ed-modal{background:#0b1f3f66;backdrop-filter:blur(2px)}.effd .mbox{border-radius:18px;border-top-color:#1d4ed8}.effd .mhead h3{font-weight:700}.effd .mx{background:#eef2f9;border-radius:10px}.effd .cmi{background:#fff7f8;border-color:#fde2e4;border-left-color:#e11d48;border-radius:12px}.effd .cmp.now{background:#eaf1ff}.effd .cmp{border-radius:10px}.effd .kleg i{border-top-color:#1d4ed8}.effd .footer{border-top-color:#cfd9e8}.effd #tip{background:#0b1f3f;border-radius:10px}

    .effd{background:transparent}
    /* hero ada di dalam area konten NDS: beri sudut membulat & tanpa padding samping .app */
    .effd .hero{border-radius:14px;overflow:hidden;margin:0 22px}
    .effd .hero h1{line-height:1.2}
    /* filter: gaya disamakan dengan Monitoring Order (ppic/monitoring_order_new) */
    .effd .fcard{background:#fff;border:1px solid #e8ecf2;border-radius:14px;box-shadow:0 1px 2px rgba(31,42,68,.04),0 8px 24px -16px rgba(31,42,68,.18);padding:16px 18px;margin-bottom:14px}
    .effd .ffilters{display:grid;grid-template-columns:.8fr .8fr 1.4fr 1.4fr 1fr auto;gap:12px;align-items:end}
    .effd .fsel{position:relative;min-width:0}
    .effd .fsel label{display:block;font-size:12px;font-weight:700;color:#4a5672;margin-bottom:5px}
    .effd .finp{width:100%;height:40px;border:1px solid #dfe4ec;border-radius:10px;background:#fff;padding:0 12px;font-size:13.5px;font-weight:600;color:var(--ink);transition:background .2s,border-color .2s}
    .effd .finp:focus{outline:none;border-color:#4f6bdc;box-shadow:0 0 0 3px #4f6bdc1f}
    .effd .fsel .select2-container--bootstrap4 .select2-selection{height:40px;border:1px solid #dfe4ec;border-radius:10px;font-weight:600;font-size:13.5px;transition:background .2s,border-color .2s}
    .effd .fsel .select2-container--bootstrap4 .select2-selection--single{position:relative;padding:0;height:40px!important;display:flex;align-items:center}
    .effd .fsel .select2-container--bootstrap4 .select2-selection--single .select2-selection__rendered{flex:1;min-width:0;line-height:1.2!important;padding:0 30px 0 12px!important;margin:0;color:var(--ink)}
    .effd .fsel .select2-container--bootstrap4 .select2-selection--single .select2-selection__arrow{position:absolute;top:0;bottom:0;right:8px;height:auto;width:20px}
    .effd .fsel .select2-container--bootstrap4 .select2-selection--single .select2-selection__arrow b{top:50%;margin-top:-2px}
    .effd .fsel .select2-container--bootstrap4.select2-container--focus .select2-selection{border-color:#4f6bdc;box-shadow:0 0 0 3px #4f6bdc1f}
    .effd .fbtns{display:flex;gap:8px}
    .effd .mbtn{height:40px;border-radius:10px;border:0;padding:0 16px;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;gap:7px;font-size:13.5px;white-space:nowrap}
    .effd .mbtn-grey{background:#f1f3f7;color:#4a5672}.effd .mbtn-grey:hover{background:#e2e8f0}
    .effd .mbtn-blue{background:#4f6bdc;color:#fff}.effd .mbtn-blue:hover{background:#4460cf}
    /* loading: tampilan tetap ada, angka diganti spinner (pola Master SO PPIC) */
    .effd .mini-spin{display:inline-block;width:16px;height:16px;border:2px solid #fecdd3;border-top-color:#e11d48;border-radius:50%;animation:effspin .8s linear infinite;vertical-align:-2px}
    @keyframes effspin{to{transform:rotate(360deg)}}
    .effd .kv .mini-spin{width:28px;height:28px;border-width:3px;vertical-align:-5px;border-color:color-mix(in srgb,var(--c) 18%,#fff);border-top-color:var(--c)}
    .effd .ld{display:flex;align-items:center;justify-content:center;gap:10px;padding:48px 12px;color:var(--muted);font-weight:600;font-size:.9rem}
    .effd .ld .mini-spin{width:22px;height:22px;border-width:3px;border-color:#dbe5f3;border-top-color:#1d4ed8}
    .effd .tk-empty .mini-spin{margin-right:6px}
    .effd .is-loading .click{pointer-events:none;cursor:progress}
    .effd .mbtn:disabled,.effd #bXls:disabled{opacity:.6;cursor:wait}
    .effd .fmsg{font-size:12.5px;font-weight:700;margin-top:8px;color:#4a5672}.effd .fmsg:empty{display:none}.effd .fmsg.err{color:#d9534f}
    @media(max-width:1100px){.effd .ffilters{grid-template-columns:repeat(3,1fr)}}
    @media(max-width:700px){.effd .ffilters{grid-template-columns:1fr 1fr}}
    /* baris TOTAL tabel (Earning per line & Rekap WS): angka tidak turun baris */
    .effd #wsFoot td,.effd #mEarnFoot td{white-space:nowrap}
    /* kartu KPI: "klik untuk …" sebaris dengan keterangan bila muat, kalau tidak pindah utuh ke baris kedua.
       Titik pemisah (·) yang jatuh di awal baris tersembunyi (terpotong overflow). */
    .effd .kc .sub{overflow:hidden}
    .effd .kc .sl{display:block;margin-left:-14px}
    .effd .kc .sl .sx,.effd .kc .sl .hint{display:inline-block;margin-left:14px;position:relative}
    .effd .kc .sl .hint{white-space:nowrap}
    .effd .kc .sl .hint::before{content:"·";position:absolute;left:-9px;color:var(--muted);font-weight:400}
    .effd .kc.h2 .sl .hint{display:block}
    /* tinggi baris "klik untuk …" = tinggi baris keterangan, supaya sejajar dengan baris ke-2 kartu sebelah */
    .effd .kc .sl .hint{line-height:calc(.85rem * 1.4)}
    .effd .kc.h2 .sl .hint::before{display:none}
    /* ticker CM: pesan "tidak ada perubahan" / loading di tengah area kanan */
    .effd .tk-empty{flex:1;display:flex;align-items:center;justify-content:center;text-align:center}
    /* loading di Peta Efisiensi Line: selebar area peta supaya spinner di tengah */
    .effd .hmwrap>.ld{flex:1 1 100%}
    /* kotak data kosong */
    .effd .effd-empty{margin:0 0 14px;padding:48px 20px;text-align:center;display:flex;flex-direction:column;align-items:center;gap:6px}
    .effd .effd-empty[hidden]{display:none}
    .effd .ee-ic{width:56px;height:56px;border-radius:50%;background:#eef2f9;color:#64748b;display:flex;align-items:center;justify-content:center;font-size:1.5rem;margin-bottom:6px}
    .effd .effd-empty h4{margin:0;font-size:1.05rem;font-weight:700;color:var(--ink)}
    .effd .effd-empty p{margin:0;font-size:.88rem;color:var(--muted);max-width:520px}
    /* peta: kalau tanggal banyak, geser ke samping di dalam card (tidak keluar card); kolom Line tetap terlihat */
    .effd .hmwrap{overflow-x:auto;padding:3px 3px 6px 0}
    .effd .hmwrap{column-gap:28px}
    .effd .hmwrap.stk{row-gap:0}
    .effd .hmwrap.stk .hmt+.hmt thead{display:none}
    /* peta dibagi 2 tabel: lebar kolom Line / Eff / Earning dibuat tetap supaya tabel kedua sejajar bila turun ke bawah */
    .effd .hmt td.ln,.effd .hmt thead th:first-child{width:max(60px,var(--lnw,0px));min-width:max(60px,var(--lnw,0px))}
    .effd .hmt td.ef,.effd .hmt th.ef{width:72px;min-width:72px;padding-left:8px}
    .effd .hmt td.ern,.effd .hmt th.ern{width:96px;min-width:96px}
    .effd .hmt td.ln,.effd .hmt thead th:first-child{position:sticky;left:0;z-index:1;background:#fff;box-shadow:-3px 0 0 3px #fff}
    /* tombol Export Excel: hijau (sama seperti Export Excel di Master SO PPIC) */
    .effd #bXls{background:#16a34a}
    .effd #bXls:hover{background:#15803d}
    /* kartu KPI: angka lebih dekat ke judul */
    .effd .kc .kv{margin:6px 0 4px;line-height:1.15}
    /* pagination tabel Rekap output per WS */
    .effd .wpg{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-top:10px;font-size:.84rem;color:var(--muted)}
    .effd .wpg:empty{display:none}
    .effd .wpg b{color:var(--ink)}
    .effd .wpg .pg{display:flex;gap:4px;align-items:center}
    .effd .wpg button{min-width:32px;height:32px;padding:0 9px;border:1px solid #dfe5ee;background:#fff;border-radius:8px;color:#475467;font-weight:700;font-size:.84rem;cursor:pointer}
    .effd .wpg button:hover:not(:disabled):not(.on){background:#f0f7ff;border-color:#bcd0f5;color:#1d4ed8}
    .effd .wpg button.on{background:#1d4ed8;border-color:#1d4ed8;color:#fff;cursor:default}
    .effd .wpg button:disabled{opacity:.4;cursor:default}
    .effd .wpg .gap{padding:0 2px;color:#98a2b3}
    /* judul kartu: teks keterangan yang turun baris, tombol/legend tetap di kanan */
    .effd .head>div:first-child{flex:1 1 320px;min-width:0}
    .effd .head>.legend,.effd .head>.hmtool{flex:none}
    /* tombol tutup modal (×): simbol pas di tengah */
    .effd .mx{position:relative;padding:0;flex:none;font-size:0;line-height:0}
    .effd .mx::before,.effd .mx::after{content:"";position:absolute;left:50%;top:50%;width:14px;height:2px;border-radius:2px;background:currentColor;transform:translate(-50%,-50%) rotate(45deg)}
    .effd .mx::after{transform:translate(-50%,-50%) rotate(-45deg)}
    /* ===== "Data diperbarui" di hero (sama seperti Monitoring Order) ===== */
    .effd .hero-act{display:flex;align-items:center;gap:10px;flex-wrap:wrap;justify-content:flex-end}
    /* coba: susun atas-bawah (Panduan di atas, Data diperbarui di bawah) */
    .effd .hero-act{flex-direction:column-reverse;align-items:flex-end;gap:8px}
    .effd .upd{font-size:13px;font-weight:600;display:flex;align-items:center;gap:8px;color:rgba(255,255,255,.75);background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.12);padding:6px 12px;border-radius:999px;white-space:nowrap}
    .effd .upd span{color:#fff}
    .effd .upd i{width:9px;height:9px;border-radius:50%;background:#4ade80;box-shadow:0 0 0 3px rgba(74,222,128,.2);animation:effBlink 1.4s infinite}
    @keyframes effBlink{50%{opacity:.25}}

    /* ===== Tombol Panduan di hero ===== */
    .effd .ph-guide{border:1px solid #ffffff55;background:#ffffff1f;color:#fff;border-radius:10px;padding:8px 14px;font-weight:600;font-size:13.5px;cursor:pointer;display:inline-flex;align-items:center;gap:7px;white-space:nowrap}
    .effd .ph-guide:hover,.effd .ph-guide:focus-visible{background:#ffffff38;outline:none}

    /* ===== Panduan (pola sama seperti Master SO PPIC) ===== */
    #effGuide,.sg-spot-l{--g-ink:#18212f;--g-muted:#667085;--g-line:#e4e9f0;--g-soft:#f5f8fc;--g-pri:#1d4ed8;--g-acc:#0ea5a4}
    #effGuide .modal-content{border:0;border-radius:18px;overflow:hidden;font-family:"Plus Jakarta Sans",Arial,sans-serif}
    #effGuide .sg-head{background:linear-gradient(120deg,#0b1f3f 0%,#1d4ed8 55%,#0ea5a4 100%);color:#fff;border:0}
    .sg{padding:0 20px 20px;color:var(--g-ink);font-size:13.5px}
    .sg-nav{position:sticky;top:0;z-index:2;display:flex;flex-wrap:wrap;gap:6px;padding:12px 0;background:#fff;border-bottom:1px solid var(--g-line);margin-bottom:4px}
    .sg-nav a{font-size:12px;font-weight:600;padding:4px 10px;border-radius:20px;background:var(--g-soft);color:var(--g-pri);text-decoration:none;border:1px solid var(--g-line)}
    .sg-nav a:hover{background:var(--g-pri);color:#fff}
    .sg section{padding-top:16px;scroll-margin-top:56px}
    .sg h6{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;font-weight:700;color:var(--g-pri);border-left:4px solid var(--g-acc);padding-left:8px;margin-bottom:10px}
    .sg ul{padding-left:18px;margin-bottom:0}
    .sg li{margin-bottom:6px;line-height:1.5}
    .sg-t{margin-bottom:0}
    .sg-t td{vertical-align:top!important;padding:7px 8px;line-height:1.5;font-size:13px!important}
    .sg-t td:first-child{width:210px;white-space:nowrap;color:var(--g-pri)}
    .sg-flow{display:flex;align-items:stretch;gap:8px;margin-bottom:12px;flex-wrap:wrap}
    .sg-flow>div{flex:1;min-width:130px;background:var(--g-soft);border:1px solid var(--g-line);border-radius:.5rem;padding:8px 12px}
    .sg-flow>div.ok{background:#e8f7ee;border-color:#b9e8cf}
    .sg-flow b{display:block;color:var(--g-pri)} .sg-flow span{font-size:12px;color:var(--g-muted)}
    .sg-flow>i{align-self:center;font-style:normal;font-weight:700;color:var(--g-acc)}
    .sg-faq dt{color:var(--g-pri);margin-top:8px} .sg-faq dd{margin:2px 0 0}
    .sg-show{border:1px solid var(--g-pri);background:#fff;color:var(--g-pri);font-size:11.5px;font-weight:600;border-radius:20px;padding:2px 10px}
    .sg-show:hover,.sg-show.pri{background:var(--g-pri);color:#fff}
    .sg-show.pri:hover{filter:brightness(.92)}
    .sg-note{font-size:12.5px;color:var(--g-muted);margin-bottom:10px}
    .sg-dot{display:inline-block;width:9px;height:9px;border-radius:50%;margin-right:6px;vertical-align:0}

    /* Panduan: peta halaman */
    .sg-map{background:var(--g-soft);border:1px solid var(--g-line);border-radius:.6rem;padding:14px;max-width:760px}
    .sg-map-z{position:relative;cursor:pointer;transition:box-shadow .15s;border-radius:.35rem}
    .sg-map-z:hover{box-shadow:0 0 0 2px var(--g-acc);z-index:6}
    .sg-map-n{position:absolute;top:-9px;left:-9px;z-index:2;width:20px;height:20px;border-radius:50%;background:var(--g-acc);color:#fff!important;font-size:11px;font-weight:700;display:grid;place-items:center;text-decoration:none;box-shadow:0 0 0 2px #fff}
    .sg-map-n:hover,.sg-map-n:focus-visible{background:var(--g-pri);z-index:5}
    .sg-map-tip{position:absolute;top:calc(100% + 8px);left:-4px;width:230px;padding:8px 10px;border-radius:.45rem;background:#18212f;color:#fff;font-size:12px;font-weight:400;line-height:1.45;text-align:left;box-shadow:0 6px 18px rgba(0,0,0,.25);opacity:0;visibility:hidden;transform:translateY(-4px);transition:opacity .15s,transform .15s,visibility .15s;pointer-events:none}
    .sg-map-tip:before{content:"";position:absolute;top:-5px;left:10px;width:10px;height:10px;background:#18212f;transform:rotate(45deg)}
    .sg-map-n.tip-l .sg-map-tip{left:auto;right:-4px}
    .sg-map-n.tip-l .sg-map-tip:before{left:auto;right:10px}
    .sg-map-tip b{display:block;font-size:12.5px;margin-bottom:2px;color:#99f6e4}
    .sg-map-tip small{display:block;margin-top:5px;font-size:10.5px;color:rgba(255,255,255,.65)}
    .sg-map-n:hover .sg-map-tip,.sg-map-n:focus-visible .sg-map-tip{opacity:1;visibility:visible;transform:none}
    .sg-map-head{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:8px 10px;border-radius:.45rem;background:linear-gradient(120deg,#0b1f3f,#1d4ed8 60%,#0ea5a4)}
    .sg-map-head b{font-size:12px;color:#fff}
    .sg-map-head .sg-map-z i{display:block;width:54px;height:14px;border-radius:4px;background:#ffffff44}
    .sg-map-body{display:flex;flex-direction:column;gap:10px;margin-top:10px}
    .sg-map-card{background:#fff;border:1px solid var(--g-line);border-radius:.45rem;padding:10px;display:flex;flex-direction:column;gap:10px}
    .sg-map-frow{display:flex;gap:8px;align-items:center}
    .sg-map-fl{display:flex;gap:5px;flex:1;padding:2px}
    .sg-map-fl i{flex:1;height:14px;border-radius:.25rem;border:1px solid #c5ccd6}
    .sg-map-ac{display:flex;gap:4px;padding:2px}
    .sg-map-ac i{width:26px;height:14px;border-radius:.25rem}
    .sg-map-kp{display:grid;grid-template-columns:repeat(5,1fr);gap:5px;padding:2px}
    .sg-map-kp i{height:22px;border-radius:.3rem;background:#fff;border:1px solid var(--g-line);border-top:3px solid var(--c)}
    .sg-map-ch{background:#fff;border:1px solid var(--g-line);padding:6px 10px}
    .sg-map-ch svg{display:block;width:100%;height:22px}
    .sg-map-ch .bars{display:flex;align-items:flex-end;gap:3px;height:22px;margin-top:2px}
    .sg-map-ch .bars i{flex:1;height:70%;border-radius:2px 2px 0 0;background:#bfdbfe}
    .sg-map-ch .bars i.o{height:90%;background:#2563eb}
    .sg-map-tk{height:18px;background:#ffe4e8;border:1px solid #fecdd3;border-left:4px solid #e11d48}
    .sg-map-hmw{flex-direction:row;align-items:flex-start}
    .sg-map-hm{flex:1;display:grid;grid-template-columns:repeat(8,1fr);gap:3px;padding:2px}
    .sg-map-hm i{height:10px;border-radius:2px}
    .sg-map-hm i.g{background:rgba(22,163,74,.6)}
    .sg-map-hm i.r{background:rgba(225,29,72,.55)}
    .sg-map-xl{padding:2px}
    .sg-map-xl i{display:block;width:44px;height:14px;border-radius:.25rem;background:#1d4ed8}
    .sg-map-tb{display:grid;grid-template-columns:repeat(10,1fr);gap:3px;padding:6px;background:#fff;border:1px solid var(--g-line)}
    .sg-map-tb i{height:10px;border-radius:.15rem;background:var(--g-soft);border:1px solid var(--g-line)}
    .sg-map-tb i.th{background:#dbe5ff;border-color:#c3d3fb}
    .sg-map-tb i.ft{background:#0f2a52;border-color:#0f2a52}

    /* Panduan: sorot elemen & tur */
    .sg-spot{position:fixed;z-index:2000;border-radius:.6rem;box-shadow:0 0 0 9999px rgba(11,31,63,.6);outline:3px solid #0ea5a4;outline-offset:3px;pointer-events:none;animation:sgSpot 1.2s ease-in-out infinite}
    @keyframes sgSpot{50%{outline-offset:8px;outline-color:rgba(14,165,164,.6)}}
    .sg-spot-cv{position:fixed;inset:0;z-index:1999;cursor:pointer}
    .sg-spot-l{position:fixed;z-index:2001;background:#fff;color:var(--g-ink);font-family:"Plus Jakarta Sans",Arial,sans-serif;font-size:13px;padding:10px 12px;border-radius:.6rem;box-shadow:0 6px 18px rgba(0,0,0,.25);width:340px;max-width:calc(100vw - 16px)}
    .sg-spot-l .st{display:flex;justify-content:space-between;align-items:center;font-size:10.5px;font-weight:700;letter-spacing:.6px;text-transform:uppercase;color:var(--g-pri);margin-bottom:4px}
    .sg-spot-l .dots{display:flex;gap:4px}
    .sg-spot-l .dots i{width:7px;height:7px;border-radius:50%;background:#e2e6ec}
    .sg-spot-l .dots i.done{background:#a5c0f7}
    .sg-spot-l .dots i.on{background:var(--g-acc);width:16px;border-radius:4px}
    .sg-spot-l>b{display:block;font-weight:700}
    .sg-spot-l>span.d{display:block;color:#3d4450;font-size:12.5px;line-height:1.5;margin-top:3px}
    .sg-spot-l>span.d b{color:var(--g-ink)}
    .sg-spot-l .nav{display:flex;justify-content:space-between;gap:8px;margin-top:10px}
    .sg-spot-l .nav button{border:1px solid #c5ccd6;background:#fff;color:var(--g-ink);font-size:12.5px;font-weight:600;border-radius:.4rem;padding:4px 12px}
    .sg-spot-l .nav button:disabled{opacity:.4}
    .sg-spot-l .nav button.pri{background:var(--g-pri);border-color:var(--g-pri);color:#fff}
    .sg-spot-l .nav button:not(:disabled):hover{filter:brightness(.95)}
    .sg-spot-l small{display:block;color:var(--g-muted);font-size:11.5px;margin-top:6px;padding-top:5px;border-top:1px solid #e2e6ec}
    .sg-spot-l kbd{font-size:10px;padding:0 4px}
    @media(max-width:576px){.sg-t td:first-child{width:auto;white-space:normal}.sg-flow>i{display:none}}
</style>
@endverbatim
@endsection

@section('content')
@verbatim
<div class="effd">

    <!-- HEADER -->
    <div class="hero">
        <div class="hero-in">
            <div class="brand">
                <div>
                    <h1>Efficiency Dashboard Produksi</h1>
                    <div class="meta" id="period"></div>
                </div>
            </div>
            <div class="hero-act">
                <div class="upd"><i></i> Data diperbarui: <span id="updTime">–</span></div>
                <button type="button" class="ph-guide" id="effGuideBtn"><i class="fas fa-book-open"></i> Panduan</button>
            </div>
        </div>
    </div>

    <div class="app">

        <!-- 1. FILTER -->
        <div class="fcard" id="effFilter">
            <div class="ffilters">
                <div class="fsel">
                    <label for="fFrom">Mulai</label>
                    <input type="date" class="finp" id="fFrom">
                </div>
                <div class="fsel">
                    <label for="fTo">Sampai</label>
                    <input type="date" class="finp" id="fTo">
                </div>
                <div class="fsel">
                    <label>Buyer</label>
                    <select class="finp" id="fBuyer" style="width:100%">
                        <option value="all">Semua Buyer</option>
                        @endverbatim
                            @foreach ($data_buyer as $databuyer)
                                <option value="{{ $databuyer->isi }}">{{ $databuyer->tampil }}</option>
                            @endforeach
                        @verbatim
                    </select>
                </div>
                <div class="fsel">
                    <label>WS / Style / Color</label>
                    <select class="finp" id="gq" style="width:100%">
                        <option value="">Semua WS / Style / Color</option>
                    </select>
                </div>
                <div class="fsel">
                    <label>Sewing Line</label>
                    <select class="finp" id="fLine" style="width:100%">
                        <option value="all">Semua Line</option>
                        @endverbatim
                            @foreach ($data_line as $dataline)
                                <option value="{{ $dataline->isi }}">{{ $dataline->tampil }}</option>
                            @endforeach
                        @verbatim
                    </select>
                </div>
                <div class="fbtns" id="effBtns">
                    <button type="button" class="mbtn mbtn-blue" id="bShow">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>Tampilkan
                    </button>
                    <button type="button" class="mbtn mbtn-grey" id="bReset" title="Kosongkan filter">↺ Reset</button>
                </div>
            </div>
            <div class="fmsg" id="fmsg"></div>
        </div>

        <!-- kotak "data kosong": tampil bila filter tidak menghasilkan data -->
        <div class="ed-card effd-empty" id="dashEmpty" hidden>
            <div class="ee-ic"><i class="fas fa-inbox"></i></div>
            <h4 id="eeTitle">Tidak ada data untuk filter ini</h4>
            <p id="eeDesc"></p>
        </div>

        <div id="dashBody" hidden>

            <!-- 2. KARTU KPI -->
            <div class="kgrid" id="effKpi">
                <div class="kc">
                    <div class="kin">
                        <div class="lab"><span class="ic"><svg viewBox="0 0 24 24"><path d="M4 18a8 8 0 1 1 16 0"/><path d="M12 18l4-5"/></svg></span>Efisiensi</div>
                        <div class="kv" id="kEff"></div>
                        <div class="sub" id="kEffSub"></div>
                    </div>
                </div>
                <div class="kc">
                    <div class="kin">
                        <div class="lab"><span class="ic"><svg viewBox="0 0 24 24"><path d="M8 4l-4 3 2 3 2-1v11h8V9l2 1 2-3-4-3c-1 1.5-2.2 2-4 2s-3-.5-4-2z"/></svg></span>Output vs Target</div>
                        <div class="kv" id="kOut"></div>
                        <div class="sub" id="kOutSub"></div>
                    </div>
                </div>
                <div class="kc click" id="earnTile">
                    <div class="kin">
                        <div class="lab"><span class="ic"><svg viewBox="0 0 24 24"><rect x="3" y="6" width="18" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/></svg></span>Earning (Rp)</div>
                        <div class="kv" id="kEarn"></div>
                        <div class="sub" id="kEarnSub"></div>
                    </div>
                </div>
                <div class="kc">
                    <div class="kin">
                        <div class="lab"><span class="ic"><svg viewBox="0 0 24 24"><path d="M4 12l5 5L20 6"/></svg></span>RFT</div>
                        <div class="kv" id="kRft"></div>
                        <div class="sub" id="kRftSub"></div>
                    </div>
                </div>
                <div class="kc">
                    <div class="kin">
                        <div class="lab"><span class="ic"><svg viewBox="0 0 24 24"><rect x="3" y="12" width="18" height="6" rx="1"/><path d="M6 12V7h7v5M13 9h5"/></svg></span>Line Aktif</div>
                        <div class="kv" id="kLine"></div>
                        <div class="sub" id="kLineSub"></div>
                    </div>
                </div>
                <div class="kc click" id="mpTile">
                    <div class="kin">
                        <div class="lab"><span class="ic"><svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="3"/><path d="M3 20c0-3.3 2.7-6 6-6s6 2.7 6 6"/><circle cx="17" cy="9" r="2.3"/></svg></span>Manpower / Hari</div>
                        <div class="kv" id="kMp"></div>
                        <div class="sub" id="kMpSub"></div>
                    </div>
                </div>
                <div class="kc click" id="wsTile">
                    <div class="kin">
                        <div class="lab"><span class="ic"><svg viewBox="0 0 24 24"><rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 3v3h6V3M8 11h8M8 15h6"/></svg></span>WS Berjalan</div>
                        <div class="kv" id="kWs"></div>
                        <div class="sub" id="kWsSub"></div>
                    </div>
                </div>
                <div class="kc">
                    <div class="kin">
                        <div class="lab"><span class="ic"><svg viewBox="0 0 24 24"><path d="M4 18l5-6 4 3 7-9"/><path d="M15 6h5v5"/></svg></span>Earning / MP / Hari</div>
                        <div class="kv" id="kEpm"></div>
                        <div class="sub" id="kEpmSub"></div>
                    </div>
                </div>
                <div class="kc click" id="kursTile">
                    <div class="kin">
                        <div class="lab"><span class="ic"><svg viewBox="0 0 24 24"><path d="M7 7h11l-3-3M17 17H6l3 3"/></svg></span>Kurs Tengah BI</div>
                        <div class="kv" id="kKurs"></div>
                        <div class="sub" id="kKursSub"></div>
                    </div>
                </div>
                <div class="kc">
                    <div class="kin">
                        <div class="lab"><span class="ic"><svg viewBox="0 0 24 24"><circle cx="9" cy="7" r="3"/><path d="M3 20c0-3.3 2.7-6 6-6s6 2.7 6 6"/><path d="M16 11l2 2 4-4"/></svg></span>Output / MP / Hari</div>
                        <div class="kv" id="kUsd"></div>
                        <div class="sub" id="kUsdSub"></div>
                    </div>
                </div>
            </div>

            <!-- 3. GRAFIK OUTPUT, TARGET & EFISIENSI -->
            <div class="ed-card" id="effCombo">
                <div class="head">
                    <div>
                        <h3>Output, Target &amp; Efisiensi Harian</h3>
                        <p>Atas: efisiensi per hari (garis putus-putus = 100%). Bawah: target vs output. Arahkan mouse ke tanggal untuk detail.</p>
                    </div>
                    <div class="legend">
                        <span class="lg"><i class="sw" style="background:#0b1f3f;border-radius:50%"></i>Efisiensi</span>
                        <span class="lg"><i class="sw" style="background:var(--blue2)"></i>Target</span>
                        <span class="lg"><i class="sw" style="background:#2563eb"></i>Output</span>
                    </div>
                </div>
                <div id="combo"></div>
            </div>

            <!-- 4. TICKER PERUBAHAN CM PRICE -->
            <div class="ticker" id="ticker"></div>

            <!-- 5. PETA EFISIENSI LINE -->
            <div class="ed-card" id="effHm">
                <div class="head">
                    <div>
                        <h3>Peta Efisiensi Line</h3>
                        <p>Warna = efisiensi line per hari · <span style="color:var(--green)">hijau</span> ≥ 85%, <span style="color:var(--amber)">kuning</span> 75–84%, <span style="color:var(--red)">merah</span> &lt; 75% · arahkan mouse untuk angka, klik kotak untuk detail · klik judul <b>Line / Eff / Earning</b> untuk urutkan besar↔kecil</p>
                    </div>
                    <div class="hmtool">
                        <button class="ed-btn" id="bXls" style="padding:6px 14px;font-size:.82rem">⬇ Export Excel</button>
                        <div class="hmleg"><span>eff rendah</span><i class="g"></i><span>eff tinggi</span></div>
                    </div>
                </div>
                <div class="hmwrap" id="hm"></div>
            </div>

            <!-- modal detail line (klik kotak peta) -->
            <div class="ed-modal" id="mLine">
                <div class="mbox" style="width:min(1040px,100%)">
                    <div class="mhead">
                        <div>
                            <div class="sub" id="mLineSub"></div>
                            <h3 id="mLineTitle"></h3>
                        </div>
                        <button class="mx" data-close>×</button>
                    </div>
                    <div class="lk" id="mLineK"></div>
                    <div id="mLineBody"></div>
                </div>
            </div>

            <!-- 6. REKAP OUTPUT PER WS -->
            <div class="ed-card" id="effWs">
                <div class="head">
                    <div>
                        <h3>Rekap Output per WS</h3>
                        <p>Format seperti Daily Production Report · Balance = output lalu + output periode − qty order · klik baris untuk output per line</p>
                    </div>
                </div>
                <div class="sumrow" id="tot"></div>
                <div class="wbar">
                    <div class="chips" id="chips"></div>
                    <input class="inp" id="search" placeholder="Cari WS, buyer, style…" style="min-width:240px;padding:6px 10px">
                </div>
                <div class="tw">
                    <table>
                        <thead><tr id="wsHead"></tr></thead>
                        <tbody id="wsBody"></tbody>
                        <tfoot id="wsFoot"></tfoot>
                    </table>
                </div>
                <div class="wpg" id="wsPg"></div>
            </div>

        </div><!-- /#dashBody -->

        <div class="footer">
            <span id="src"></span>
            <span>Earning USD dikonversi dengan Kurs Tengah BI sesuai laporan. Qty order = qty SO ERP; output lalu = output sewing sebelum periode.</span>
        </div>

    </div><!-- /.app -->

    <!-- ===== MODAL ===== -->
    <!-- detail perubahan CM price -->
    <div class="ed-modal" id="mCm">
        <div class="mbox">
            <div class="mhead">
                <div>
                    <div class="sub">Perubahan CM price</div>
                    <h3 id="mCmTitle"></h3>
                </div>
                <button class="mx" data-close>×</button>
            </div>
            <div id="mCmBody"></div>
        </div>
    </div>

    <!-- WS berjalan -->
    <div class="ed-modal" id="mWs">
        <div class="mbox" style="width:min(1000px,100%)">
            <div class="mhead">
                <div>
                    <div class="sub" id="mWsSub"></div>
                    <h3>WS berjalan</h3>
                </div>
                <button class="mx" data-close>×</button>
            </div>
            <div class="wbar" style="margin-bottom:8px">
                <div class="chips" id="mWsChips"></div>
                <input class="inp" id="mWsQ" placeholder="Cari WS, style, line…" style="min-width:220px;padding:6px 10px">
            </div>
            <div class="tw" style="max-height:60vh">
                <table>
                    <thead><tr><th>WS / Style</th><th class="r">Qty order</th><th class="r">Total output</th><th>Status</th><th>Line</th></tr></thead>
                    <tbody id="mWsBody"></tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- earning per line -->
    <div class="ed-modal" id="mEarn">
        <div class="mbox" style="width:min(780px,100%)">
            <div class="mhead">
                <div>
                    <div class="sub" id="mEarnSub"></div>
                    <h3>Earning per line</h3>
                </div>
                <button class="mx" data-close>×</button>
            </div>
            <div class="tw" style="max-height:65vh">
                <table>
                    <thead><tr id="mEarnHead"></tr></thead>
                    <tbody id="mEarnBody"></tbody>
                    <tfoot id="mEarnFoot"></tfoot>
                </table>
            </div>
        </div>
    </div>

    <!-- manpower per hari -->
    <div class="ed-modal" id="mMp">
        <div class="mbox" style="width:min(820px,100%)">
            <div class="mhead">
                <div>
                    <div class="sub" id="mMpSub"></div>
                    <h3>Manpower per hari</h3>
                </div>
                <button class="mx" data-close>×</button>
            </div>
            <div id="mMpBody"></div>
        </div>
    </div>

    <!-- kurs tengah BI -->
    <div class="ed-modal" id="mKurs">
        <div class="mbox" style="width:min(820px,100%)">
            <div class="mhead">
                <div>
                    <div class="sub">Kurs Tengah BI · USD → Rp</div>
                    <h3>Kurs tengah per tanggal</h3>
                </div>
                <button class="mx" data-close>×</button>
            </div>
            <div id="mKursBody"></div>
        </div>
    </div>

    <div id="tip"></div>

</div><!-- /.effd -->

<!-- ===== PANDUAN HALAMAN (pola sama seperti Master SO PPIC) ===== -->
<div class="modal fade" id="effGuide" tabindex="-1" aria-labelledby="effGuideTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header sg-head">
                <div>
                    <small class="text-uppercase fw-bold" style="letter-spacing:.6px;opacity:.75">Panduan</small>
                    <h5 class="modal-title fw-bold" id="effGuideTitle">Efficiency Dashboard Produksi</h5>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body sg">
                <nav class="sg-nav">
                    <a href="#sg-peta">Peta halaman</a><a href="#sg-alur">Alur singkat</a><a href="#sg-filter">Filter</a><a href="#sg-kpi">Kartu KPI</a>
                    <a href="#sg-grafik">Grafik harian</a><a href="#sg-cm">Perubahan CM price</a><a href="#sg-hm">Peta Efisiensi Line</a><a href="#sg-ws">Rekap per WS</a><a href="#sg-tips">Tips &amp; FAQ</a>
                </nav>

                <section id="sg-peta">
                    <h6><span>Peta halaman</span> <button type="button" class="sg-show pri" data-tour="0"><i class="fa fa-play"></i> Mulai tur</button></h6>
                    <p class="sg-note">Klik <b>nomor</b> untuk membaca penjelasannya, atau klik <b>kotaknya</b> untuk melihat langsung di halaman.</p>
                    <div class="sg-map">
                        <div class="sg-map-head">
                            <b>Efficiency Dashboard Produksi</b>
                            <div class="sg-map-z" data-spot="#effGuideBtn"><a href="#sg-peta" class="sg-map-n tip-l" aria-label="Tombol Panduan">1<span class="sg-map-tip" role="tooltip"><b>Panduan</b>Membuka halaman bantuan ini kapan saja.<small>Klik kotak untuk melihat di halaman</small></span></a><i></i></div>
                        </div>
                        <div class="sg-map-body">
                            <div class="sg-map-card">
                                <div class="sg-map-frow">
                                    <div class="sg-map-z sg-map-fl" data-spot="#effFilter"><a href="#sg-filter" class="sg-map-n" aria-label="Filter">2<span class="sg-map-tip" role="tooltip"><b>Filter</b>Periode tanggal, Buyer, WS / Style / Color, dan Sewing line.<small>Klik nomor untuk penjelasan lengkap</small></span></a><i></i><i></i><i></i><i></i><i></i></div>
                                    <div class="sg-map-z sg-map-ac" data-spot="#effBtns"><a href="#sg-filter" class="sg-map-n tip-l" aria-label="Tampilkan & Reset">3<span class="sg-map-tip" role="tooltip"><b>Tampilkan &amp; Reset</b>Terapkan filter, atau kembalikan semua filter ke awal.<small>Klik nomor untuk penjelasan lengkap</small></span></a><i style="background:#4f6bdc"></i><i style="background:#c5ccd6"></i></div>
                                </div>
                            </div>
                            <div class="sg-map-z sg-map-kp" data-spot="#effKpi"><a href="#sg-kpi" class="sg-map-n" aria-label="Kartu KPI">4<span class="sg-map-tip" role="tooltip"><b>Kartu KPI</b>Ringkasan efisiensi, output, earning, RFT, line, manpower, WS, dan kurs.<small>Klik nomor untuk penjelasan lengkap</small></span></a>
                                <i style="--c:#0b1f3f"></i><i style="--c:#0e7f9c"></i><i style="--c:#7c3aed"></i><i style="--c:#0284c7"></i><i style="--c:#15803d"></i>
                                <i style="--c:#4f46e5"></i><i style="--c:#c2620a"></i><i style="--c:#0f857d"></i><i style="--c:#2563eb"></i><i style="--c:#a21caf"></i>
                            </div>
                            <div class="sg-map-z sg-map-ch" data-spot="#effCombo"><a href="#sg-grafik" class="sg-map-n" aria-label="Grafik harian">5<span class="sg-map-tip" role="tooltip"><b>Output, Target &amp; Efisiensi Harian</b>Garis efisiensi per hari dan batang target vs output.<small>Klik nomor untuk penjelasan lengkap</small></span></a>
                                <svg viewBox="0 0 300 40" preserveAspectRatio="none"><polyline points="10,14 70,8 130,16 190,6 250,12 290,9" fill="none" stroke="#0b1f3f" stroke-width="2"/></svg>
                                <div class="bars"><i></i><i class="o"></i><i></i><i class="o"></i><i></i><i class="o"></i><i></i><i class="o"></i><i></i><i class="o"></i></div>
                            </div>
                            <div class="sg-map-z sg-map-tk" data-spot="#ticker"><a href="#sg-cm" class="sg-map-n" aria-label="Perubahan CM price">6<span class="sg-map-tip" role="tooltip"><b>Perubahan CM price</b>WS yang CM price-nya berubah 7 hari terakhir. Tidak ikut filter.<small>Klik nomor untuk penjelasan lengkap</small></span></a></div>
                            <div class="sg-map-card sg-map-hmw">
                                <div class="sg-map-z sg-map-hm" data-spot="#effHm"><a href="#sg-hm" class="sg-map-n" aria-label="Peta Efisiensi Line">7<span class="sg-map-tip" role="tooltip"><b>Peta Efisiensi Line</b>Efisiensi tiap line per hari dalam warna. Klik kotak untuk detail.<small>Klik nomor untuk penjelasan lengkap</small></span></a>
                                    <i class="g"></i><i class="g"></i><i class="r"></i><i class="g"></i><i class="g"></i><i class="r"></i><i class="g"></i><i class="g"></i><i class="r"></i><i class="r"></i><i class="g"></i><i class="g"></i><i class="g"></i><i class="r"></i><i class="g"></i><i class="g"></i>
                                </div>
                                <div class="sg-map-z sg-map-xl" data-spot="#bXls"><a href="#sg-hm" class="sg-map-n tip-l" aria-label="Export Excel">8<span class="sg-map-tip" role="tooltip"><b>Export report efisiensi</b>Unduh Excel Report Efficiency sesuai periode tanggal.<small>Klik nomor untuk penjelasan lengkap</small></span></a><i></i></div>
                            </div>
                            <div class="sg-map-z sg-map-tb" data-spot="#effWs"><a href="#sg-ws" class="sg-map-n" aria-label="Rekap per WS">9<span class="sg-map-tip" role="tooltip"><b>Rekap output per WS</b>Qty order, output, balance, earning, dan status per WS.<small>Klik nomor untuk penjelasan lengkap</small></span></a>
                                <i class="th"></i><i class="th"></i><i class="th"></i><i class="th"></i><i class="th"></i><i class="th"></i><i class="th"></i><i class="th"></i><i class="th"></i><i class="th"></i>
                                <i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i>
                                <i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i>
                                <i class="ft"></i><i class="ft"></i><i class="ft"></i><i class="ft"></i><i class="ft"></i><i class="ft"></i><i class="ft"></i><i class="ft"></i><i class="ft"></i><i class="ft"></i>
                            </div>
                        </div>
                    </div>
                </section>

                <section id="sg-alur">
                    <h6>Alur singkat</h6>
                    <div class="sg-flow">
                        <div><b>Pilih periode</b><span>Mulai &amp; Sampai (awalnya hari ini)</span></div><i>→</i>
                        <div><b>Pilih Buyer / Line</b><span>opsional</span></div><i>→</i>
                        <div><b>Klik Tampilkan</b><span>data dimuat &amp; dihitung</span></div><i>→</i>
                        <div class="ok"><b>Analisa</b><span>klik kartu / kotak untuk detail</span></div>
                    </div>
                    <ul>
                        <li>Sumber data sama dengan menu <b>Report Efficiency</b>, jadi angka efisiensi, output, dan earning sama dengan laporan tersebut.</li>
                        <li>Semua bagian ikut filter, <b>kecuali</b> kotak <b>Perubahan CM price</b> yang selalu menampilkan 7 hari terakhir.</li>
                    </ul>
                </section>

                <section id="sg-filter">
                    <h6><span>Filter, Tampilkan &amp; Reset</span> <button type="button" class="sg-show" data-spot="#effFilter"><i class="fa fa-crosshairs"></i> Tunjukkan di halaman</button></h6>
                    <table class="table table-sm sg-t">
                        <tr><td><b>Mulai / Sampai</b></td><td>Periode tanggal transaksi output sewing. Awalnya terisi hari ini.</td></tr>
                        <tr><td><b>Buyer</b></td><td>Daftar buyer sama dengan Laporan PPIC Monitoring Order.</td></tr>
                        <tr><td><b>WS / Style / Color</b></td><td>Pilih satu kombinasi <b>WS · Style · Color</b>. Pilihannya mengikuti Buyer yang dipilih. Berlaku setelah klik <b>Tampilkan</b>.</td></tr>
                        <tr><td><b>Sewing line</b></td><td>Daftar line sewing (username berawalan <b>line_</b>).</td></tr>
                        <tr><td><b style="color:#4f6bdc">Tampilkan</b></td><td>Menerapkan tanggal, Buyer, WS / Style / Color, dan Sewing line. Perubahan filter <b>belum berlaku</b> sebelum tombol ini diklik. Data baru diambil dari server hanya kalau periode tanggal berubah, dan saat itu jam di <b>Data diperbarui</b> (kanan atas) ikut berubah.</td></tr>
                        <tr><td><b>Reset</b></td><td>Mengembalikan tanggal ke hari ini, semua Buyer / Style / Line, mengosongkan pencarian Rekap WS, lalu langsung menampilkan data.</td></tr>
                    </table>
                </section>

                <section id="sg-kpi">
                    <h6><span>Kartu KPI</span> <button type="button" class="sg-show" data-spot="#effKpi"><i class="fa fa-crosshairs"></i> Tunjukkan di halaman</button></h6>
                    <table class="table table-sm sg-t">
                        <tr><td><b>Efisiensi</b></td><td>Mins prod ÷ mins avail × 100%. Hijau ≥ 90%, kuning ≥ 60%, merah di bawahnya.</td></tr>
                        <tr><td><b>Output vs target</b></td><td>Total output sewing dibanding target, dengan persentase pencapaian.</td></tr>
                        <tr><td><b>Earning (Rp)</b></td><td>Output × CM price. CM dalam USD dikali <b>kurs tengah per tanggal transaksi</b>. Klik untuk earning per line.</td></tr>
                        <tr><td><b>RFT</b></td><td>Persentase output lolos tanpa reject (right first time), rata-rata tertimbang output.</td></tr>
                        <tr><td><b>Line aktif</b></td><td>Jumlah line yang ada di data periode, dan berapa yang efisiensinya di bawah 60%.</td></tr>
                        <tr><td><b>Manpower / hari</b></td><td>Rata-rata manpower per hari transaksi. Klik untuk grafik manpower per hari.</td></tr>
                        <tr><td><b>WS berjalan</b></td><td>Jumlah WS di periode, dibagi Open / Close (lihat Rekap per WS). Klik untuk daftar WS dan line-nya.</td></tr>
                        <tr><td><b>Earning / MP / hari</b></td><td>Earning ÷ total manpower-hari.</td></tr>
                        <tr><td><b>Kurs tengah BI</b></td><td>Rata-rata kurs yang dipakai di periode. Klik untuk kurs per tanggal.</td></tr>
                        <tr><td><b>Output / MP / hari</b></td><td>Output per operator per hari, dan rata-rata jam kerja line.</td></tr>
                    </table>
                </section>

                <section id="sg-grafik">
                    <h6><span>Output, Target &amp; Efisiensi Harian</span> <button type="button" class="sg-show" data-spot="#effCombo"><i class="fa fa-crosshairs"></i> Tunjukkan di halaman</button></h6>
                    <ul>
                        <li><b>Atas</b>: garis efisiensi per hari. Garis putus-putus = 100%.</li>
                        <li><b>Bawah</b>: batang <span class="sg-dot" style="background:#bfdbfe"></span>target dan <span class="sg-dot" style="background:#2563eb"></span>output per hari, dengan teks <b>capai %</b> di bawah tanggal.</li>
                        <li>Arahkan mouse ke satu tanggal untuk melihat efisiensi, output, target, pencapaian, dan earning hari itu.</li>
                    </ul>
                </section>

                <section id="sg-cm">
                    <h6><span>Perubahan CM price</span> <button type="button" class="sg-show" data-spot="#ticker"><i class="fa fa-crosshairs"></i> Tunjukkan di halaman</button></h6>
                    <ul>
                        <li>Menampilkan WS (yang ada di Master Plan) yang CM price-nya berubah dalam <b>7 hari terakhir sampai hari ini</b>. <b>Tidak ikut filter</b>.</li>
                        <li>Dibaca: <span style="color:#94737a;text-decoration:line-through">harga lama</span> → <b>harga baru</b>, lalu persen naik / turun dan tanggal mulai berlaku.</li>
                        <li>Klik <b>Detail</b> untuk riwayat lengkap per WS, termasuk perubahan sebelum 7 hari terakhir.</li>
                        <li>Sumber data sama dengan laporan IE <b>Recap CM Price</b>.</li>
                    </ul>
                </section>

                <section id="sg-hm">
                    <h6><span>Peta Efisiensi Line &amp; Export</span> <button type="button" class="sg-show" data-spot="#effHm"><i class="fa fa-crosshairs"></i> Tunjukkan di halaman</button></h6>
                    <ul>
                        <li>Satu baris per line, satu kotak per tanggal. Warna <span class="sg-dot" style="background:#16a34a"></span>hijau = efisiensi ≥ 85%, <span class="sg-dot" style="background:#f59e0b"></span>kuning = 75–84%, <span class="sg-dot" style="background:#e11d48"></span>merah = di bawah 75%; makin pekat makin jauh dari batasnya. Kotak bergaris = tidak ada data.</li>
                        <li>Arahkan mouse ke kotak untuk melihat eff, RFT, output / target, dan earning.</li>
                        <li><b>Klik kotak</b> untuk detail line hari itu: ringkasan, lalu output per WS dengan rincian <b>color &amp; size</b>. Tombol tanggal di atas untuk pindah hari.</li>
                        <li>Klik judul kolom <b>Line</b>, <b>Eff</b>, atau <b>Earning</b> untuk mengurutkan (klik lagi untuk membalik urutan).</li>
                        <li><b>⬇ Export report efisiensi</b> mengunduh Excel Report Efficiency untuk <b>periode tanggal</b> yang ditampilkan (tidak ikut filter Buyer / Style / Line).</li>
                    </ul>
                </section>

                <section id="sg-ws">
                    <h6><span>Rekap output per WS</span> <button type="button" class="sg-show" data-spot="#effWs"><i class="fa fa-crosshairs"></i> Tunjukkan di halaman</button></h6>
                    <table class="table table-sm sg-t">
                        <tr><td><b>CM price</b></td><td>CM terakhir di periode. Tanda <b style="color:#b45309">● berubah</b> kalau CM berbeda di dalam periode.</td></tr>
                        <tr><td><b>SMV</b></td><td>SMV WS; tampil rentang kalau berbeda. Baris TOTAL = rata-rata tertimbang output.</td></tr>
                        <tr><td><b>Qty order</b></td><td>Qty SO di ERP (so_det yang tidak cancel).</td></tr>
                        <tr><td><b>Output lalu</b></td><td>Output sewing WS tersebut <b>sebelum</b> tanggal Mulai.</td></tr>
                        <tr><td><b>Output periode / Total</b></td><td>Output di periode, dan total = output lalu + output periode.</td></tr>
                        <tr><td><b>Balance</b></td><td>Total output − qty order. Minus = masih kurang, plus = lebih.</td></tr>
                        <tr><td><b>Earning</b></td><td>Earning periode, dan earning total (termasuk perkiraan untuk output lalu).</td></tr>
                        <tr><td><b>Pertama → terakhir</b></td><td>Tanggal output pertama dan terakhir; ada keterangan kalau WS sudah berhenti.</td></tr>
                        <tr><td><b>Status</b></td><td><b>Close</b> kalau balance ≥ 0, selain itu <b>Open</b>.</td></tr>
                    </table>
                    <ul class="mt-2">
                        <li>Tombol <b>Semua / Open / Close</b> menyaring tabel; kotak cari mencari WS, buyer, atau style.</li>
                        <li>Klik judul kolom untuk mengurutkan. <b>Klik baris</b> untuk melihat output per line per hari, earning, SMV, eff, dan color.</li>
                        <li>Tabel menampilkan <b>10 WS per halaman</b>; pindah halaman dengan tombol nomor di bawah tabel. Ringkasan di atas tabel dan baris <b>TOTAL</b> tetap menghitung semua WS.</li>
                    </ul>
                </section>

                <section id="sg-tips">
                    <h6>Tips &amp; FAQ</h6>
                    <dl class="sg-faq mb-0">
                        <dt>Filter sudah diubah tapi data tidak berubah?</dt>
                        <dd>Klik <b>Tampilkan</b>. Semua filter baru berlaku setelah tombol itu diklik.</dd>
                        <dt>Muncul kotak "Tidak ada data untuk filter ini"?</dt>
                        <dd>Tidak ada output untuk kombinasi Buyer / Style / Line di periode itu. Ubah filter atau klik <b>Reset</b>.</dd>
                        <dt>Kotak CM price menulis "0 WS ganti CM price"?</dt>
                        <dd>Memang tidak ada perubahan CM price dalam 7 hari terakhir untuk WS yang ada di Master Plan.</dd>
                        <dt>Angka hari-hari sebelumnya berbeda dengan kemarin?</dt>
                        <dd>Data 3 hari terakhir dihitung langsung dari output, sedangkan hari sebelumnya dari rekap harian Report Efficiency. Koreksi kurs / CM yang terlambat baru terlihat setelah rekap diperbarui.</dd>
                        <dt>Earning total di Rekap WS tidak sama persis dengan laporan?</dt>
                        <dd>Earning untuk output lalu dihitung dengan CM dan kurs terakhir di periode, jadi angkanya perkiraan. Earning periode sudah memakai kurs per tanggal.</dd>
                    </dl>
                </section>
            </div>
        </div>
    </div>
</div>
@endverbatim
@endsection

@section('custom-script')
    <script src="{{ asset('plugins/select2/js/select2.full.min.js') }}"></script>
    <script>window.EFFD_URL = "{{ route('reportDashboardEfficiencyData') }}";
        window.EFFD_CM_URL = "{{ route('reportDashboardEfficiencyCm') }}";
        window.EFFD_LINE_URL = "{{ route('reportDashboardEfficiencyLine') }}";
        window.EFFD_TOUR_KEY = "eff_dash_tour_seen_{{ Auth::id() }}";
        window.EFFD_XLS_URL = "{{ route('export_excel_rep_eff_new') }}";</script>
@verbatim
<script>
// Select2 Autofocus (sama seperti Monitoring Order)
jQuery(document).on('select2:open', () => {
    const sf = document.querySelector('.select2-container--open .select2-search__field');
    if (sf) sf.focus();
});

// Dibungkus IIFE: mockup memakai const $ = getElementById, jangan sampai menimpa jQuery global.
(function () {
    // sinkronkan tampilan Select2 setelah value diubah lewat JS (Reset / pilih dari hasil cari)
    const syncS2 = () => jQuery('#fBuyer,#fLine,#gq').trigger('change.select2');

    const COLS = [
        'plan',
        'trans',
        'line',
        'ws',
        'buyer',
        'style',
        'smv',
        'mp',
        'avail',
        'target',
        'output',
        'cur',
        'cm',
        'earn',
        'prod',
        'rft',
        'jam',
        'kurs',
        'color'
    ];
    const R = []; // data diambil dari server (loadData)
    const $ = id => document.getElementById(id);
    const fmt = (n, d = 0) =>
        Number(n || 0).toLocaleString('id-ID', { minimumFractionDigits: d, maximumFractionDigits: d });
    const MON = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    const dl = s => {
            const [y, m, d] = s.split('-');
            return +d + ' ' + MON[m - 1] + ' ' + y;
        },
        ds = s => {
            const [y, m, d] = s.split('-');
            return +d + ' ' + MON[m - 1];
        };
    const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'],
        dh = s => HARI[new Date(s + 'T00:00:00Z').getUTCDay()] + ', ' + dl(s);
    const addD = (s, n) => {
        const d = new Date(s + 'T00:00:00Z');
        d.setUTCDate(d.getUTCDate() + n);
        return d.toISOString().slice(0, 10);
    };
    const dayDiff = (a, b) => Math.round((new Date(b) - new Date(a)) / 864e5);
    const esc = s => String(s).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');
    // nama line = username apa adanya (bartack, embro, line_01, ...); urut alfabet dengan angka natural
    const lineSort = (a, b) => String(a).localeCompare(String(b), 'en', { numeric: true }),
        lineName = l => l;
    const stat = e => (e >= 90 ? 'good' : e >= 60 ? 'warn' : 'bad');
    const sum = (a, k) => a.reduce((s, x) => s + (+x[k] || 0), 0);
    const jt = v => fmt(v / 1e6, v >= 1e8 ? 0 : 1) + ' jt';
    const cmFmt = (v, c) => (c === 'USD' ? '$ ' + fmt(v, 3) : 'Rp ' + fmt(v));
    function agg(rows) {
        const avail = sum(rows, 'avail'),
            prod = sum(rows, 'prod'),
            out = sum(rows, 'output'),
            tgt = sum(rows, 'target'),
            rw = rows.reduce((s, x) => s + x.rft * x.output, 0);
        return {
            avail,
            prod,
            out,
            tgt,
            earn: sum(rows, 'earn'),
            eff: avail ? (prod / avail) * 100 : 0,
            ach: tgt ? (out / tgt) * 100 : 0,
            rft: out ? rw / out : 0
        };
    }
    let DATES = [],
        FIRST = '',
        LAST = '';
    // pilihan Buyer & Sewing line sudah dari server (lihat controller dashboard)
    // default: hari ini
    // tanggal hari ini dari jam komputer (dihitung ulang tiap dipanggil, jadi tetap benar walau halaman dibuka sejak kemarin)
    const todayStr = (t = new Date()) =>
        t.getFullYear() + '-' + String(t.getMonth() + 1).padStart(2, '0') + '-' + String(t.getDate()).padStart(2, '0');
    const TODAY = todayStr();
    $('fFrom').value = TODAY;
    $('fTo').value = TODAY;
    // tanggal akhir ticker CM price: 7 hari terakhir s/d hari ini (ganti ke 'YYYY-MM-DD' bila ingin melihat periode lain)
    const CM_END = TODAY;
    function setInfo() {
        $('period').textContent = FIRST ? 'Periode Laporan ' + dl(FIRST) + ' – ' + dl(LAST) : '';
        $('src').textContent = FIRST
            ? 'Sumber: Report Efficiency ' + dl(FIRST) + ' – ' + dl(LAST) + ' · ' + fmt(R.length) + ' baris transaksi'
            : '';
    }
    const tip = $('tip');
    document.addEventListener('mousemove', e => {
        const t = e.target.closest('[data-tip]');
        if (!t) {
            tip.style.display = 'none';
            return;
        }
        tip.innerHTML = t.dataset.tip;
        tip.style.display = 'block';
        tip.style.left = Math.min(e.clientX + 14, innerWidth - 370) + 'px';
        tip.style.top = e.clientY + 14 + 'px';
    });
    // filter yang sedang berlaku: hanya berubah saat Tampilkan / Reset diklik (bukan saat input diubah)
    let AF = { a: '', b: '', buyer: 'all', line: 'all', sel: '' };
    const applyFilter = () => {
        AF = {
            a: $('fFrom').value,
            b: $('fTo').value,
            buyer: $('fBuyer').value,
            line: $('fLine').value,
            sel: $('gq').value
        };
    };
    function rng() {
        let a = AF.a || FIRST,
            b = AF.b || LAST;
        if (a > b) [a, b] = [b, a];
        return [a, b];
    }
    const inR = d => {
        const [a, b] = rng();
        return d >= a && d <= b;
    };
    // kunci pilihan Cari WS / style / color
    const selKey = r => r.style + '||' + (r.color || '') + '||' + r.ws;
    function base() {
        const b = AF.buyer,
            l = AF.line,
            k = AF.sel;
        return R.filter(
            r => (b === 'all' || r.buyer === b) && (l === 'all' || r.line === l) && (!k || selKey(r) === k)
        );
    }
    const cur = () => base().filter(r => inR(r.trans));
    const mpSum = rows => {
        const m = new Map();
        rows.forEach(r => m.set(r.trans + '|' + r.line, r.mp));
        return [...m.values()].reduce((a, b) => a + b, 0);
    };
    /* info per WS dari server: order = qty SO ERP, prev = output sewing sebelum periode */
    let WSI = {};
    const ORD = {};
    function orderOf(ws) {
        if (ORD[ws]) return ORD[ws];
        const i = WSI[ws] || { order: 0, prev: 0 },
            order = +i.order || 0,
            prev = +i.prev || 0,
            out = sum(
                R.filter(r => r.ws === ws),
                'output'
            ),
            done = prev + out;
        return (ORD[ws] = {
            order,
            prev,
            done,
            first: i.first || '',
            last: i.last || '',
            pct: order ? (done / order) * 100 : 0,
            sisa: order - done,
            ost: done >= order ? 'Close' : 'Open'
        });
    }
    /* ===== KPI ===== */
    function renderKpi(rows) {
        const A = agg(rows),
            nD = new Set(rows.map(r => r.trans)).size || 1,
            mpT = mpSum(rows),
            set = (id, v, s) => {
                $(id).innerHTML = v;
                const h = s.indexOf('<span class="hint">');
                $(id + 'Sub').innerHTML =
                    h < 0
                        ? s
                        : '<span class="sl"><span class="sx">' + s.slice(0, h) + '</span>' + s.slice(h) + '</span>';
            };
        set(
            'kEff',
            `<span class="${stat(A.eff)}">${fmt(A.eff, 1)}%</span>`,
            `<div class="mins">Mins Prod <b>${fmt(A.prod)}</b> / Avail <b>${fmt(A.avail)}</b></div>`
        );
        const ac = A.ach >= 100 ? 'good' : A.ach >= 80 ? 'warn' : 'bad';
        set('kOut', fmt(A.out) + ' pcs', `Target ${fmt(A.tgt)} · <b class="${ac}">${fmt(A.ach, 1)}%</b>`);
        set(
            'kEarn',
            'Rp ' + jt(A.earn),
            'Rp ' + jt(A.earn / nD) + ' / Hari<span class="hint">klik untuk per line ›</span>'
        );
        set(
            'kRft',
            fmt(A.rft, 1) + '%',
            `<b>${fmt(Math.round((A.rft * A.out) / 100))}</b> pcs RFT dari <b>${fmt(A.out)}</b> output`
        );
        const lines = [...new Set(rows.map(r => r.line))],
            lo = lines.filter(l => agg(rows.filter(r => r.line === l)).eff < 60).length;
        set('kLine', lines.length, `<b class="${lo ? 'bad' : 'good'}">${lo}</b> line eff &lt; 60%`);
        set('kMp', fmt(mpT / nD), nD + ' hari transaksi<span class="hint">klik untuk grafik ›</span>');
        const WL = wsList(),
            op = WL.filter(w => w.ost === 'Open').length;
        set(
            'kWs',
            WL.length,
            `<b>${op}</b> open · <b class="good">${WL.length - op}</b> close<span class="hint">klik untuk detail ›</span>`
        );
        set('kEpm', 'Rp ' + fmt(mpT ? A.earn / mpT : 0), 'Earning ÷ MP-hari');
        const ks = [...new Map(rows.map(r => [r.trans, r.kurs]))].sort((a, b) => (a[0] < b[0] ? -1 : 1)),
            kv = ks.map(x => x[1]).filter(v => v > 0);
        set(
            'kKurs',
            kv.length ? 'Rp ' + fmt(kv.reduce((a, b) => a + b, 0) / kv.length) : '–',
            'Rata-rata<span class="hint">klik untuk detail ›</span>'
        );
        {
            const lm = new Map();
            rows.forEach(r => {
                const k = r.trans + '|' + r.line;
                lm.set(k, (lm.get(k) || 0) + (+r.jam || 0));
            });
            const jh = lm.size ? [...lm.values()].reduce((x, y) => x + y, 0) / lm.size : 0;
            set(
                'kUsd',
                fmt(mpT ? A.out / mpT : 0, 1) + ' pcs',
                `Per operator · rata² jam kerja <b>${fmt(jh, 1)} jam</b>`
            );
        }
        kpiLayout();
    }
    /* "klik untuk …" per baris kartu: kalau ada kartu di baris itu yang keterangannya 2 baris,
   semua "klik untuk …" di baris tsb pindah ke bawah; kalau tidak ada, tetap sebaris */
    function kpiLayout() {
        const cs = [...document.querySelectorAll('.effd .kc')],
            rows = new Map();
        cs.forEach(c => c.classList.remove('h2'));
        cs.forEach(c => {
            const t = c.offsetTop;
            if (!rows.has(t)) rows.set(t, []);
            rows.get(t).push(c);
        });
        rows.forEach(rc => {
            if (
                rc.some(c => {
                    const sb = c.querySelector('.sub'),
                        lh = parseFloat(getComputedStyle(sb).lineHeight) || 16;
                    return sb.offsetHeight > lh * 1.5;
                })
            )
                rc.forEach(c => c.classList.add('h2'));
        });
    }
    /* ===== Combined chart ===== */
    function renderCombo() {
        const br = base(),
            days = DATES.filter(inR).map(d => ({ d, ...agg(br.filter(r => r.trans === d)) })),
            box = $('combo');
        const W = Math.max(520, box.clientWidth || 1200),
            H = 380,
            l = 64,
            r = 20,
            top = 26,
            effH = 110,
            gap = 34,
            barTop = top + effH + gap,
            b = 56,
            n = days.length,
            bw = (W - l - r) / n,
            lab = n <= 14,
            /* banyak tanggal: label tanggal tiap 'step' hari (angka hari, bulan ditulis saat ganti bulan), capai % disingkat / disembunyikan bila sempit */
            step = lab ? 1 : Math.max(1, Math.ceil(30 / bw)),
            showAch = lab || bw >= 30;
        let lastM = '';
        const ev = days.map(x => x.eff).concat(100),
            eLo = Math.max(0, Math.floor((Math.min(...ev) - 8) / 10) * 10),
            eHi = Math.ceil((Math.max(...ev) + 6) / 10) * 10;
        const Ye = v => top + ((eHi - v) / (eHi - eLo)) * effH,
            mx = Math.max(...days.map(x => Math.max(x.out, x.tgt)), 1) * 1.12,
            Yb = v => barTop + (1 - v / mx) * (H - barTop - b);
        const X = i => l + bw * i + bw / 2;
        let g = '';
        g += `<text class="pane" x="${l}" y="${top - 10}">EFISIENSI</text><text class="pane" x="${l}" y="${barTop - 10}">OUTPUT vs TARGET (pcs)</text>`;
        [eLo, (eLo + eHi) / 2, eHi].forEach(
            v =>
                (g += `<line x1="${l}" x2="${W - r}" y1="${Ye(v)}" y2="${Ye(v)}" stroke="#eef2f6"/><text x="${l - 8}" y="${Ye(v) + 4}" text-anchor="end">${fmt(v)}%</text>`)
        );
        if (100 >= eLo && 100 <= eHi)
            g += `<line x1="${l}" x2="${W - r}" y1="${Ye(100)}" y2="${Ye(100)}" stroke="#8a99ad" stroke-dasharray="5 4"/>`;
        for (let k = 0; k <= 4; k++) {
            const v = ((mx / 1.12) * k) / 4;
            g += `<line x1="${l}" x2="${W - r}" y1="${Yb(v)}" y2="${Yb(v)}" stroke="#eef2f6"/><text x="${l - 8}" y="${Yb(v) + 4}" text-anchor="end">${v >= 1000 ? fmt(v / 1000, 0) + 'rb' : fmt(v)}</text>`;
        }
        days.forEach((x, i) => {
            const o = inR(x.d) ? 1 : 0.3,
                w = Math.min(46, bw * 0.32),
                cx = X(i);
            g += `<g opacity="${o}"><rect x="${cx - w - 1}" y="${Yb(x.tgt)}" width="${w}" height="${Yb(0) - Yb(x.tgt)}" rx="4" fill="#bfdbfe"/><rect x="${cx + 1}" y="${Yb(x.out)}" width="${w}" height="${Yb(0) - Yb(x.out)}" rx="4" fill="#2563eb"/>`;
            if (lab)
                g += `<text class="v" x="${cx + 1 + w / 2}" y="${Yb(x.out) - 6}" text-anchor="middle">${fmt(x.out)}</text><text x="${cx - 1 - w / 2}" y="${Yb(x.tgt) - 6}" text-anchor="middle">${fmt(x.tgt)}</text>`;
            if (i % step === 0) {
                const m = x.d.slice(0, 7),
                    t = lab ? dl(x.d) : m !== lastM ? ds(x.d) : String(+x.d.slice(8));
                lastM = m;
                g += `<text x="${cx}" y="${H - b + 20}" text-anchor="middle" style="font-weight:600;fill:#18212f">${t}</text>`;
            }
            if (showAch)
                g += `<text x="${cx}" y="${H - b + 38}" text-anchor="middle" style="fill:${x.ach >= 100 ? '#15803d' : x.ach >= 80 ? '#b45309' : '#e11d48'};font-weight:600">${lab ? 'capai ' : ''}${fmt(x.ach, 0)}%</text>`;
            g += '</g>';
        });
        const pts = days.map((x, i) => [X(i), Ye(x.eff), x]);
        g += `<polyline fill="none" stroke="#0b1f3f" stroke-width="2.5" stroke-linejoin="round" points="${pts.map(p => p[0] + ',' + p[1]).join(' ')}"/>`;
        pts.forEach(([px, py, x]) => {
            g += `<g opacity="${inR(x.d) ? 1 : 0.3}"><circle cx="${px}" cy="${py}" r="6" fill="#0b1f3f" stroke="#fff" stroke-width="2"/>${lab ? `<text class="v" x="${px}" y="${py - 12}" text-anchor="middle">${fmt(x.eff, 1)}%</text>` : ''}</g>`;
        });
        days.forEach(
            (x, i) =>
                (g += `<rect x="${l + bw * i}" y="0" width="${bw}" height="${H}" fill="transparent" data-tip="<b>${dh(x.d)}</b><br>Efisiensi: ${fmt(x.eff, 1)}%<br>Output: ${fmt(x.out)} pcs<br>Target: ${fmt(x.tgt)} pcs<br>Pencapaian: ${fmt(x.ach, 1)}%<br>Earning: Rp ${jt(x.earn)}"/>`)
        );
        g += `<line x1="${l}" x2="${W - r}" y1="${Yb(0)}" y2="${Yb(0)}" stroke="#cfd8e2"/>`;
        box.innerHTML = `<svg width="${W}" height="${H}" style="display:block">${g}</svg>`;
    }
    /* ===== CM ticker (7 hari) ===== */
    /* data perubahan CM price dari server (act_costing_mfg_log, sama dengan laporan IE Recap CM Price) */
    let CMD = [];
    // tidak ikut filter: semua WS yang CM price-nya berubah 7 hari terakhir (s/d hari ini)
    function cmSteps() {
        return CMD.map(w => ({
            ...w,
            lines: [...new Set(R.filter(r => r.ws === w.ws).map(r => r.line))].sort(lineSort)
        }));
    }
    function cmWindow() {
        return [addD(CM_END, -6), CM_END];
    }
    let cmLoading = true;
    function renderTicker() {
        if (cmLoading) {
            $('ticker').innerHTML =
                `<div class="tk-l"><b>⚠ Perubahan CM price</b><span>7 hari terakhir · ${ds(addD(CM_END, -6))} – ${dl(CM_END)}</span></div><div class="tk-empty">${SPIN}Memuat data perubahan CM price...</div>`;
            return;
        }
        const [s, e] = cmWindow(),
            W = cmSteps()
                .map(w => ({
                    ...w,
                    ch: w.steps
                        .map((x, i) =>
                            i
                                ? {
                                      ...x,
                                      from: w.steps[i - 1].cm,
                                      pct: ((x.cm - w.steps[i - 1].cm) / w.steps[i - 1].cm) * 100
                                  }
                                : null
                        )
                        .filter(c => c && c.d >= s && c.d <= e)
                }))
                .filter(w => w.ch.length);
        const items = W.flatMap(w => w.ch.map(c => ({ w, c }))).sort((a, b) => (a.c.d < b.c.d ? 1 : -1));
        const left = `<div class="tk-l"><b>⚠ ${W.length} WS ganti CM price</b><span>7 hari terakhir · ${ds(s)} – ${dl(e)} </span></div>`;
        if (!items.length) {
            $('ticker').innerHTML =
                left + `<div class="tk-empty">Tidak ada perubahan CM price dalam 7 hari terakhir.</div>`;
            return;
        }
        const one = items
            .map(
                ({ w, c }) =>
                    `<span class="tki"><span class="ws">${esc(w.ws)}</span> · ${esc(w.style)} · <span class="old">${cmFmt(c.from, c.cur)}</span> → <b>${cmFmt(c.cm, c.cur)}</b> <span class="${c.pct >= 0 ? 'up' : 'dn'}">${c.pct >= 0 ? '▲ +' : '▼ '}${fmt(c.pct, 1)}%</span> <span class="d">mulai ${ds(c.d)}</span></span>`
            )
            .join('');
        $('ticker').innerHTML =
            left +
            `<div class="tk-m"><div class="tk-track" style="animation-duration:${Math.max(25, items.length * 9)}s"><span>${one}</span><span aria-hidden="true">${one}</span></div></div><div class="tk-r"><button class="ed-btn" id="bCm">Detail</button></div>`;
        $('bCm').onclick = () => openCm(W, s, e);
    }
    function openCm(W, s, e) {
        $('mCmTitle').textContent = `${W.length} WS berubah harga · ${ds(s)} – ${dl(e)}`;
        $('mCmBody').innerHTML =
            `<p class="sub" style="margin:0 0 10px">Dibaca dari kiri ke kanan: harga awal → harga baru. Riwayat lengkap ditampilkan, termasuk perubahan sebelum 7 hari terakhir.</p>` +
            W.map(w => {
                const f = w.steps[0].cm,
                    l = w.steps[w.steps.length - 1].cm,
                    tp = ((l - f) / f) * 100;
                return `<div class="cmi"><div class="cmw"><b class="wsn">${esc(w.ws)}</b><span>${esc(w.style)}</span><span class="sub">${esc(w.buyer)}</span></div><div class="cmt">${w.steps
                    .map((x, i) => {
                        const p = i ? ((x.cm - w.steps[i - 1].cm) / w.steps[i - 1].cm) * 100 : 0;
                        return (
                            (i
                                ? `<span class="cma ${p >= 0 ? 'up' : 'dn'}">${p >= 0 ? '▲ +' : '▼ '}${fmt(p, 1)}%</span>`
                                : '') +
                            `<span class="cmp ${i === w.steps.length - 1 ? 'now' : ''}"><b>${cmFmt(x.cm, x.cur)}</b><small>${i ? 'mulai ' + ds(x.d) : 'harga awal'}</small></span>`
                        );
                    })
                    .join(
                        ''
                    )}</div><div class="cms"><span class="tag ${tp >= 0 ? 't-good' : 't-bad'}">${tp >= 0 ? 'Naik' : 'Turun'} ${fmt(Math.abs(tp), 1)}%</span><small>${w.steps.length - 1}× berubah</small></div></div>`;
            }).join('');
        $('mCm').classList.add('open');
    }
    /* ===== Peta line × tanggal ===== */
    const rateOf = r => (r.output ? r.earn / r.output : r.cm * (r.cur === 'USD' ? r.kurs : 1));
    const gapOf = rows => rows.reduce((s, r) => s + (r.output - r.target) * rateOf(r), 0);
    /* warna peta: >= 85 hijau, 75–84 kuning, < 75 merah; makin pekat makin jauh dari batas */
    function hmColor(e) {
        if (e >= 85) return `rgba(22,163,74,${0.25 + Math.min(1, (e - 85) / 30) * 0.6})`;
        if (e >= 75) return `rgba(245,158,11,${0.3 + ((85 - e) / 10) * 0.4})`;
        return `rgba(225,29,72,${0.3 + Math.min(1, (75 - e) / 50) * 0.55})`;
    }
    let HK = 'l',
        HD = 1;
    const hmAr = k => `<span class="ar">${k === HK ? (HD > 0 ? ' ▲' : ' ▼') : ' ⇅'}</span>`,
        hmTh = (k, t, c) =>
            `<th data-hk="${k}" class="${c}${k === HK ? ' act' : ''}" style="cursor:pointer" title="Klik untuk urutkan">${t}${hmAr(k)}</th>`;
    function renderHm() {
        const rows = cur(),
            L = [...new Set(rows.map(r => r.line))].sort(lineSort),
            D = DATES.filter(inR),
            M = new Map(),
            cell = new Map();
        rows.forEach(r => {
            const k = r.line + '|' + r.trans;
            if (!M.has(k)) M.set(k, []);
            M.get(k).push(r);
        });
        M.forEach((v, k) => cell.set(k, agg(v).eff));
        const ern = l =>
                sum(
                    rows.filter(r => r.line === l),
                    'earn'
                ),
            tot = l => agg(rows.filter(r => r.line === l)).eff;
        if (HK !== 'l') {
            const SV = new Map(L.map(l => [l, HK === 'eff' ? tot(l) : ern(l)]));
            L.sort((a, b) => (SV.get(a) - SV.get(b)) * HD || lineSort(a, b));
        } else if (HD < 0) L.reverse();
        const wk = d => (new Date(d + 'T00:00:00Z').getUTCDay() === 1 && d !== D[0] ? ' wk' : '');
        const parts =
            D.length <= 12 && L.length > 12
                ? [L.slice(0, Math.ceil(L.length / 2)), L.slice(Math.ceil(L.length / 2))]
                : [L];
        $('hm').innerHTML = parts
            .map(
                P =>
                    `<table class="hmt${D.length > 12 ? ' many' : ''}"><thead><tr>${hmTh('l', 'Line', '')}${D.map(d => `<th class="c${wk(d)}">${d.slice(8)}<small>${HARI[new Date(d + 'T00:00:00Z').getUTCDay()].slice(0, 3)}</small></th>`).join('')}${hmTh('eff', 'Eff', 'r ef')}${hmTh('earn', 'Earning', 'r ern')}</tr></thead><tbody>${P.map(
                        l => {
                            const t = tot(l);
                            return `<tr><td class="ln" title="${esc(lineName(l))}">${lineName(l)}</td>${D.map(d => {
                                const k = l + '|' + d,
                                    v = cell.get(k);
                                if (v == null) return `<td class="c${wk(d)}"><span class="hc e"></span></td>`;
                                const a = agg(M.get(k));
                                return `<td class="c${wk(d)}"><span class="hc" data-l="${esc(l)}" data-d="${d}" style="background:${hmColor(v)}" data-tip="<b>${lineName(l)} · ${dh(d)}</b><br>Eff ${fmt(a.eff, 1)}% · RFT ${fmt(a.rft, 1)}%<br>Output ${fmt(a.out)} / target ${fmt(a.tgt)}<br>Earning Rp ${jt(a.earn)}"></span></td>`;
                            }).join(
                                ''
                            )}<td class="r ef"><b class="${t >= 85 ? 'good' : t >= 75 ? 'warn' : 'bad'}">${fmt(t, 1)}%</b></td><td class="r ern">Rp ${jt(ern(l))}</td></tr>`;
                        }
                    ).join('')}</tbody></table>`
            )
            .join('');
        hmStack();
    }
    function hmStack() {
        const w = $('hm'),
            t = w.querySelectorAll('.hmt');
        w.style.setProperty('--lnw', '0px');
        const lw = Math.max(0, ...[...w.querySelectorAll('.hmt td.ln,.hmt thead th:first-child')].map(e => e.scrollWidth));
        w.style.setProperty('--lnw', lw + 'px');
        w.classList.remove('stk');
        if (t.length > 1 && t[1].offsetTop > t[0].offsetTop + 5) w.classList.add('stk');
    }

    $('hm').onclick = e => {
        const h = e.target.closest('th[data-hk]');
        if (h) {
            const k = h.dataset.hk;
            if (k === HK) HD *= -1;
            else {
                HK = k;
                HD = k === 'l' ? 1 : -1;
            }
            renderHm();
            return;
        }
        const c = e.target.closest('.hc[data-l]');
        if (c) openLine(c.dataset.l, c.dataset.d);
    };
    /* rincian output per WS · color · size (output_rfts + so_det) untuk popup line, di-cache per line|tanggal */
    const LDC = {};
    function lineDetail(l, d) {
        const k = l + '|' + d;
        if (LDC[k]) return Promise.resolve(LDC[k]);
        return fetch(window.EFFD_LINE_URL + '?' + new URLSearchParams({ line: l, tgl: d }), {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
            .then(r => {
                if (!r.ok) throw new Error('HTTP ' + r.status);
                return r.json();
            })
            .then(j => (LDC[k] = j.data || []));
    }
    function lineTable(rows, det) {
        const W = new Map(),
            up = v =>
                String(v || '')
                    .trim()
                    .toUpperCase();
        det.forEach(x => {
            if (!W.has(x.ws)) W.set(x.ws, new Map());
            const m = W.get(x.ws);
            if (!m.has(x.color)) m.set(x.color, []);
            m.get(x.color).push([x.size, x.qty]);
        });
        rows = [...rows].sort((x, y) => y.output - x.output);
        // color dibagi ke baris WS yang color-nya sama; kalau tidak ada yang cocok masuk ke baris pertama WS tsb
        const CL = new Map(rows.map(r => [r, []]));
        W.forEach((m, ws) => {
            const rr = rows.filter(r => r.ws === ws);
            if (!rr.length) return;
            m.forEach((sz, c) => {
                const t = rr.find(r => up(r.color) === up(c)) || rr[0];
                CL.get(t).push([c, sz]);
            });
        });
        const body = rows
            .map(r => {
                const e = r.avail ? (r.prod / r.avail) * 100 : 0,
                    L = CL.get(r),
                    ws = `<td><span class="wsn">${esc(r.ws)}</span><div class="s2">${esc(r.style)} · ${esc(r.buyer)}</div></td>`;
                if (!L.length)
                    return `<tr>${ws}<td colspan="2" class="mut">belum ada output</td><td class="r">${fSmv(r.smv)}</td><td class="r">0</td><td class="r">${fmt(r.target)}</td><td class="r">–</td><td class="r">–</td><td class="r">${fmt(+r.jam || 0, 1)}</td></tr>`;
                return L.map(([c, sz], i) => {
                    const q = sz.reduce((s, x) => s + x[1], 0);
                    return `<tr${i ? ' class="sub2"' : ''}>${i ? '<td></td>' : ws}<td><b>${esc(c || '–')}</b></td><td><div class="lns">${sz.map(([z, v]) => `<span>${esc(z || '–')} <b>${fmt(v)}</b></span>`).join('')}</div></td><td class="r">${i ? '' : fSmv(r.smv)}</td><td class="r"><b>${fmt(q)}</b></td>${i ? '<td></td><td></td><td></td><td></td>' : `<td class="r">${fmt(r.target)}</td><td class="r"><span class="tag t-${stat(e)}">${fmt(e, 1)}%</span></td><td class="r">${fmt(r.rft, 1)}%</td><td class="r">${fmt(+r.jam || 0, 1)}</td>`}</tr>`;
                }).join('');
            })
            .join('');
        return `<div class="tw" style="max-height:min(420px,50vh)"><table><thead><tr><th>WS / Style</th><th>Color</th><th>Size</th><th class="r">SMV</th><th class="r">Output</th><th class="r">Target</th><th class="r">Eff</th><th class="r">RFT</th><th class="r">Jam</th></tr></thead><tbody>${body}</tbody></table></div>`;
    }
    function openLine(l, d) {
        const rows = cur().filter(r => r.line === l && r.trans === d),
            a = agg(rows),
            mp = mpSum(rows),
            jam = sum(rows, 'jam'),
            gap = gapOf(rows);
        const LD = [
            ...new Set(
                cur()
                    .filter(r => r.line === l)
                    .map(r => r.trans)
            )
        ].sort();
        $('mLineSub').innerHTML =
            `<span class="dsw">${LD.map(x => `<button class="${x === d ? 'on' : ''}" data-l="${esc(l)}" data-d="${x}">${dh(x).replace(/ \d{4}$/, '')}</button>`).join('')}</span>`;
        $('mLineTitle').textContent = lineName(l) + ' · ' + rows.length + ' WS';
        const k = [
            [
                'Efisiensi',
                `<span class="${stat(a.eff)}">${fmt(a.eff, 1)}%</span>`,
                `Prod ${fmt(a.prod)} / Avail ${fmt(a.avail)} mnt`
            ],
            ['RFT', `${fmt(a.rft, 1)}%`, 'Right First Time'],
            ['Output', fmt(a.out) + ' pcs', `Target ${fmt(a.tgt)} · ${fmt(a.ach, 0)}%`],
            ['Jam kerja', fmt(jam, 1) + ' jam', `${mp} MP`],
            [
                'Earning',
                'Rp ' + jt(a.earn),
                `<span class="${gap < 0 ? 'bad' : 'good'}">${gap > 0 ? '+' : ''}Rp ${jt(Math.abs(gap))} vs Target</span>`
            ]
        ];
        $('mLineK').innerHTML = k
            .map(([t, v, s]) => `<div><span>${t}</span><b>${v}</b><small>${s}</small></div>`)
            .join('');
        const tok = l + '|' + d;
        openLine.tok = tok;
        $('mLineBody').innerHTML = '<div class="ld">' + SPIN + 'Memuat rincian color &amp; size...</div>';
        lineDetail(l, d)
            .then(det => {
                if (openLine.tok === tok) $('mLineBody').innerHTML = lineTable(rows, det);
            })
            .catch(e => {
                if (openLine.tok === tok)
                    $('mLineBody').innerHTML =
                        '<p class="sub bad">Gagal memuat rincian color &amp; size: ' + esc(e.message) + '</p>';
            });
        $('mLine').classList.add('open');
    }
    $('mLineSub').onclick = e => {
        const b = e.target.closest('button[data-d]');
        if (b) openLine(b.dataset.l, b.dataset.d);
    };
    /* ===== Export excel: pakai export_excel_rep_eff_new (sama dengan menu Report Efficiency) =====
   periode = tanggal yang sedang ditampilkan; isinya semua buyer & line sesuai report tsb */
    function exportXls() {
        const [A, B] = rng(),
            bt = $('bXls'),
            bh = bt.innerHTML;
        if (bt.disabled) return;
        bt.disabled = true;
        bt.innerHTML = 'Mengekspor…';
        fetch(window.EFFD_XLS_URL + '?' + new URLSearchParams({ tgl_awal: A, tgl_akhir: B }), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
            .then(r => {
                if (!r.ok) throw new Error('HTTP ' + r.status);
                return r.blob();
            })
            .then(bl => {
                const a = document.createElement('a');
                a.href = URL.createObjectURL(bl);
                a.download = 'Laporan Eff ' + A + ' - ' + B + '.xlsx';
                document.body.appendChild(a);
                a.click();
                a.remove();
                setTimeout(() => URL.revokeObjectURL(a.href), 1e4);
            })
            .catch(e => alert('Gagal export: ' + e.message))
            .finally(() => {
                bt.disabled = false;
                bt.innerHTML = bh;
            });
    }
    $('bXls').onclick = exportXls;
    /* ===== WS berjalan modal ===== */
    let MOF = 'all';
    function renderWsModal() {
        const [A, B] = rng(),
            q = $('mWsQ').value.toLowerCase(),
            WL = wsList()
                .sort((a, b) => (a.ws < b.ws ? -1 : 1))
                .map(w => ({ ...w, lns: [...new Set(w.ri.map(r => r.line))].sort(lineSort) }));
        const nO = WL.filter(w => w.ost === 'Open').length;
        $('mWsSub').textContent = (A === B ? dh(A) : dl(A) + ' – ' + dl(B)) + ' · ' + WL.length + ' WS';
        $('mWsChips').innerHTML = [
            ['all', 'Semua', WL.length, ''],
            ['Open', 'Open', nO, 'op'],
            ['Close', 'Close', WL.length - nO, 'cl']
        ]
            .map(
                ([k, t, v, c]) =>
                    `<button class="chip ${c} ${MOF === k ? 'on' : ''}" data-of="${k}"><b>${v}</b>${t}</button>`
            )
            .join('');
        const L = WL.filter(
            w =>
                (MOF === 'all' || w.ost === MOF) &&
                (w.ws + ' ' + w.style + ' ' + w.buyer + ' ' + w.lns.map(lineName).join(' ')).toLowerCase().includes(q)
        );
        $('mWsBody').innerHTML =
            L.map(
                w =>
                    `<tr><td><span class="wsn">${esc(w.ws)}</span><div class="s2">${esc(w.style)} · ${esc(w.buyer)}</div></td><td class="r">${fmt(w.order)}</td><td class="r"><b>${fmt(w.tot)}</b><div class="s2">${fmt(w.pct, 0)}% dari order</div></td><td><span class="tag ${w.ost === 'Close' ? 't-close' : 't-open'}">${w.ost === 'Close' ? '✓ Close' : '● Open'}</span></td><td><div class="lns">${w.lns.map(l => `<span>${lineName(l)}</span>`).join('')}</div></td></tr>`
            ).join('') || '<tr><td colspan="5" class="sub">Tidak ada WS yang cocok.</td></tr>';
    }
    $('wsTile').onclick = () => {
        MOF = 'all';
        $('mWsQ').value = '';
        renderWsModal();
        $('mWs').classList.add('open');
    };
    $('mWsChips').onclick = e => {
        const b = e.target.closest('.chip');
        if (b) {
            MOF = b.dataset.of;
            renderWsModal();
        }
    };
    $('mWsQ').addEventListener('input', renderWsModal);
    /* ===== Earning per line modal ===== */
    let EK = 'earn',
        ED = -1;
    const EC = [
        ['l', 'Line', ''],
        ['out', 'Output', 'r'],
        ['earn', 'Earning', 'r'],
        ['pct', 'Porsi', ''],
        ['epm', 'Earning / MP / hari', 'r'],
        ['eff', 'Eff', 'r']
    ];
    $('mEarnHead').onclick = e => {
        const th = e.target.closest('th');
        if (!th) return;
        const k = th.dataset.k;
        if (k === EK) ED *= -1;
        else {
            EK = k;
            ED = k === 'l' ? 1 : -1;
        }
        renderEarn();
    };
    $('earnTile').onclick = () => {
        EK = 'earn';
        ED = -1;
        renderEarn();
        $('mEarn').classList.add('open');
    };
    function renderEarn() {
        const rows = cur(),
            [A, B] = rng(),
            T = sum(rows, 'earn'),
            L = [...new Set(rows.map(r => r.line))].map(l => {
                const rr = rows.filter(r => r.line === l),
                    a = agg(rr),
                    mp = mpSum(rr);
                return { l, out: a.out, earn: a.earn, eff: a.eff, epm: mp ? a.earn / mp : 0 };
            }),
            mx = Math.max(...L.map(x => x.earn), 1);
        L.forEach(x => (x.pct = x.earn));
        L.sort((x, y) => (EK === 'l' ? lineSort(x.l, y.l) : x[EK] - y[EK]) * ED);
        $('mEarnHead').innerHTML = EC.map(
            ([k, t, c]) =>
                `<th data-k="${k}" class="${c}${k === EK ? ' act' : ''}" style="cursor:pointer;${k === 'pct' ? 'width:150px;padding-left:32px' : ''}">${t}<span class="ar">${k === EK ? (ED > 0 ? ' ▲' : ' ▼') : ' ⇅'}</span></th>`
        ).join('');
        $('mEarnSub').textContent =
            (A === B ? dh(A) : dl(A) + ' – ' + dl(B)) + ' · ' + L.length + ' line · klik judul kolom untuk mengurutkan';
        $('mEarnBody').innerHTML = L.map(
            x =>
                `<tr><td><b>${lineName(x.l)}</b></td><td class="r">${fmt(x.out)}</td><td class="r"><b>Rp&nbsp;${fmt(x.earn)}</b></td><td style="padding-left:32px"><div class="ebw"><div class="eb"><i style="width:${(x.earn / mx) * 100}%"></i></div><span class="s2">${fmt(T ? (x.earn / T) * 100 : 0, 1)}%</span></div></td><td class="r">Rp&nbsp;${fmt(x.epm)}</td><td class="r"><span class="tag t-${stat(x.eff)}">${fmt(x.eff, 1)}%</span></td></tr>`
        ).join('');
        const mpT = mpSum(rows);
        $('mEarnFoot').innerHTML =
            `<tr><td>TOTAL</td><td class="r">${fmt(sum(rows, 'output'))}</td><td class="r">Rp&nbsp;${fmt(T)}</td><td style="padding-left:32px">100%</td><td class="r">Rp&nbsp;${fmt(mpT ? T / mpT : 0)}</td><td class="r">${fmt(agg(rows).eff, 1)}%</td></tr>`;
    }
    function kursChart(K) {
        if (!K.length) return '';
        const W = 760,
            H = 190,
            l = 58,
            r = 24,
            t = 26,
            b = 34,
            v = K.map(x => x.k),
            lo = Math.min(...v),
            hi = Math.max(...v),
            pad = Math.max(20, (hi - lo) * 0.35),
            y0 = lo - pad,
            y1 = hi + pad,
            n = K.length;
        const X = i => (n < 2 ? (l + W - r) / 2 : l + (i * (W - l - r)) / (n - 1)),
            Y = k => t + ((y1 - k) / (y1 - y0)) * (H - t - b),
            lab = n <= 12,
            avg = v.reduce((a, c) => a + c, 0) / n;
        let g = '';
        [y0 + pad * 0.3, (y0 + y1) / 2, y1 - pad * 0.3].forEach(
            k =>
                (g += `<line x1="${l}" x2="${W - r}" y1="${Y(k)}" y2="${Y(k)}" stroke="#eef2f6"/><text x="${l - 8}" y="${Y(k) + 4}" text-anchor="end" font-size="11" fill="#667085">${fmt(k)}</text>`)
        );
        g += `<line x1="${l}" x2="${W - r}" y1="${Y(avg)}" y2="${Y(avg)}" stroke="#b9c6d3" stroke-dasharray="4 4"/>`;
        if (n > 1)
            g += `<polyline fill="none" stroke="#0b1f3f" stroke-width="2" points="${K.map((x, i) => X(i) + ',' + Y(x.k)).join(' ')}"/>`;
        K.forEach((x, i) => {
            g += `<circle cx="${X(i)}" cy="${Y(x.k)}" r="${lab ? 5 : 3}" fill="#0b1f3f" stroke="#fff" stroke-width="2" data-tip="<b>${dh(x.d)}</b><br>Rp ${fmt(x.k)}"/>`;
            if (lab)
                g += `<text x="${X(i)}" y="${Y(x.k) - 11}" text-anchor="middle" font-size="12" font-weight="600" fill="#18212f">${fmt(x.k)}</text>`;
            if (lab || i % Math.ceil(n / 12) === 0)
                g += `<text x="${X(i)}" y="${H - 12}" text-anchor="middle" font-size="11" fill="#475467">${ds(x.d)}</text>`;
        });
        return `<div class="kchart"><svg viewBox="0 0 ${W} ${H}" width="100%">${g}</svg><div class="kleg"><span><i class="ln"></i>Kurs tengah</span><span><i class="av"></i>Rata-rata Rp ${fmt(avg)}</span></div></div>`;
    }
    /* ===== Manpower modal ===== */
    $('mpTile').onclick = () => {
        const rows = cur(),
            [A, B] = rng(),
            K = DATES.filter(inR).map(d => {
                const rr = rows.filter(r => r.trans === d);
                return { d, mp: mpSum(rr), ln: new Set(rr.map(r => r.line)).size, out: sum(rr, 'output') };
            }),
            n = K.length,
            avg = n ? K.reduce((a, x) => a + x.mp, 0) / n : 0;
        const W = 760,
            H = 200,
            l = 52,
            r = 20,
            t = 26,
            b = 34,
            mx = Math.max(...K.map(x => x.mp), 1) * 1.15,
            bw = (W - l - r) / Math.max(n, 1),
            Y = v => t + (1 - v / mx) * (H - t - b),
            lab = n <= 14;
        let g = '';
        for (let k = 0; k <= 3; k++) {
            const v = ((mx / 1.15) * k) / 3;
            g += `<line x1="${l}" x2="${W - r}" y1="${Y(v)}" y2="${Y(v)}" stroke="#eef2f6"/><text x="${l - 8}" y="${Y(v) + 4}" text-anchor="end" font-size="11" fill="#667085">${fmt(v)}</text>`;
        }
        K.forEach((x, i) => {
            const w = Math.min(56, bw * 0.6),
                cx = l + bw * i + bw / 2;
            g += `<rect x="${cx - w / 2}" y="${Y(x.mp)}" width="${w}" height="${Y(0) - Y(x.mp)}" rx="4" fill="#2563eb" data-tip="<b>${dh(x.d)}</b><br>${fmt(x.mp)} MP · ${x.ln} line<br>Output ${fmt(x.out)} pcs"/>`;
            if (lab)
                g += `<text x="${cx}" y="${Y(x.mp) - 6}" text-anchor="middle" font-size="12" font-weight="600" fill="#18212f">${fmt(x.mp)}</text>`;
            if (lab || i % Math.ceil(n / 12) === 0)
                g += `<text x="${cx}" y="${H - 12}" text-anchor="middle" font-size="11" fill="#475467">${ds(x.d)}</text>`;
        });
        g += `<line x1="${l}" x2="${W - r}" y1="${Y(avg)}" y2="${Y(avg)}" stroke="#d97706" stroke-dasharray="5 4"/>`;
        $('mMpSub').textContent = (A === B ? dh(A) : dl(A) + ' – ' + dl(B)) + ' · rata-rata ' + fmt(avg) + ' MP/hari';
        $('mMpBody').innerHTML =
            `<svg viewBox="0 0 ${W} ${H}" width="100%">${g}</svg><div class="kleg"><span><i style="border-top:8px solid #2563eb;width:12px"></i>MP hadir</span><span><i style="border-top:2px dashed #d97706"></i>Rata-rata ${fmt(avg)}</span></div>
 <div class="tw" style="max-height:min(420px,50vh)"><table><thead><tr><th>Tanggal</th><th class="r">Manpower</th><th class="r">Line aktif</th><th class="r">Output / MP</th></tr></thead><tbody>${K.map(
     (x, i) => {
         const dv = i ? x.mp - K[i - 1].mp : null;
         return `<tr><td><b>${dh(x.d)}</b></td><td class="r">${fmt(x.mp)}${dv != null && dv ? ` <span class="s2 ${dv > 0 ? 'good' : 'bad'}">(${dv > 0 ? '+' : ''}${fmt(dv)})</span>` : ''}</td><td class="r">${x.ln}</td><td class="r">${fmt(x.mp ? x.out / x.mp : 0, 1)} pcs</td></tr>`;
     }
 ).join('')}</tbody></table></div>`;
        $('mMp').classList.add('open');
    };
    /* ===== Kurs modal ===== */
    $('kursTile').onclick = () => {
        const rows = cur(),
            K = DATES.map(d => {
                const r = R.find(x => x.trans === d),
                    us = rows.filter(x => x.trans === d && x.cur === 'USD');
                return { d, k: r.kurs, usd: us.reduce((s, x) => s + x.earn / x.kurs, 0) };
            });
        $('mKursBody').innerHTML =
            kursChart(K.filter(x => inR(x.d))) +
            /* tabel di kotak gulir sendiri: header sticky menempel rapat, baris tidak terlihat di atas header */
            `<div class="tw" style="max-height:min(420px,50vh)"><table><thead><tr><th>Tanggal</th><th class="r">Kurs tengah</th><th class="r">Perubahan</th></tr></thead><tbody>${K.map(
                (x, i) => {
                    if (!inR(x.d)) return '';
                    const p = i ? K[i - 1].k : 0,
                        dv = x.k - p;
                    return `<tr><td><b>${dh(x.d)}</b></td><td class="r">Rp&nbsp;${fmt(x.k)}</td><td class="r">${i ? `<span class="tag ${dv > 0 ? 't-good' : dv < 0 ? 't-bad' : 't-info'}">${dv > 0 ? '▲ +' : dv < 0 ? '▼ ' : ''}${fmt(dv)} (${fmt((dv / p) * 100, 2)}%)</span>` : '–'}</td></tr>`;
                }
            ).join('')}</tbody></table></div>`;
        $('mKurs').classList.add('open');
    };
    document.addEventListener('click', e => {
        if (e.target.matches('[data-close]') || e.target.classList.contains('ed-modal'))
            e.target.closest('.ed-modal').classList.remove('open');
    });
    addEventListener('keydown', e => {
        if (e.key === 'Escape') document.querySelectorAll('.ed-modal.open').forEach(m => m.classList.remove('open'));
    });
    /* ===== WS monitoring (rekap) ===== */
    const COLSW = [
        ['ws', 'WS / Style'],
        ['cmv', 'CM price', 'r'],
        ['smv', 'SMV', 'r'],
        ['order', 'Qty order', 'r'],
        ['prevR', 'Output lalu', 'r'],
        ['per', 'Output periode', 'r'],
        ['tot', 'Total output', 'r'],
        ['bal', 'Balance', 'r'],
        ['earnU', 'Earning periode', 'r'],
        ['eTR', 'Earning total', 'r'],
        ['avg', 'Rata² /hari', 'r'],
        ['first', 'Pertama → terakhir'],
        ['ost', 'Status']
    ];
    let sK = 'bal',
        sD = 1,
        OF = 'all';
    // pagination rekap WS: 10 baris per halaman; kembali ke halaman 1 bila filter / cari / urutan / data berubah
    const WPS = 10;
    let WPG = 1,
        wsSig = '';
    $('wsHead').innerHTML = COLSW.map(
        ([k, t, c]) => `<th data-k="${k}" class="${c || ''}">${t}<span class="ar" id="a_${k}">⇅</span></th>`
    ).join('');
    $('wsHead').onclick = e => {
        const th = e.target.closest('th');
        if (!th) return;
        const k = th.dataset.k;
        if (k === sK) sD *= -1;
        else {
            sK = k;
            sD = ['ws', 'ost', 'first'].includes(k) ? 1 : -1;
        }
        renderWs();
    };
    const usd = v => '$ ' + fmt(v, 1);
    // SMV (sama dengan mockup v4): format 2-3 desimal, rata-rata tertimbang output, teks rentang bila SMV berbeda
    const fSmv = v =>
        v ? Number(v).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 3 }) : '–';
    const smvAvg = rows => {
        const o = rows.reduce((s, x) => s + x.output, 0);
        return o
            ? rows.reduce((s, x) => s + x.smv * x.output, 0) / o
            : rows.length
              ? rows.reduce((s, x) => s + x.smv, 0) / rows.length
              : 0;
    };
    const smvTxt = rows => {
        const v = [...new Set(rows.map(x => x.smv))].sort((a, b) => a - b);
        return v.length > 1 ? fSmv(v[0]) + ' – ' + fSmv(v[v.length - 1]) : fSmv(v[0]);
    };
    function wsList() {
        const m = new Map(),
            [A, B] = rng();
        base().forEach(r => {
            if (!m.has(r.ws)) m.set(r.ws, []);
            m.get(r.ws).push(r);
        });
        return [...m]
            .filter(([ws, rr]) => rr.some(r => inR(r.trans)))
            .map(([ws, rr]) => {
                const ri = rr.filter(r => inR(r.trans)),
                    o = orderOf(ws),
                    tr = rr
                        .filter(r => r.output > 0)
                        .map(r => r.trans)
                        .sort(),
                    /* pertama/terakhir: tanggal output WS sepanjang waktu dari server, bukan dari filter */
                    first = o.first || tr[0] || rr[0].trans,
                    last = o.last || tr[tr.length - 1] || first;
                const prevR =
                        o.prev +
                        sum(
                            rr.filter(r => r.trans < A),
                            'output'
                        ),
                    per = sum(ri, 'output'),
                    rt = ri.filter(r => r.trans === B),
                    today = sum(rt, 'output'),
                    days = new Set(ri.filter(r => r.output > 0).map(r => r.trans)).size,
                    avg = days ? per / days : 0,
                    bal = prevR + per - o.order;
                const isU = rr[0].cur === 'USD',
                    eU = x => x.reduce((s, r) => s + (isU ? r.output * r.cm : r.earn), 0),
                    lr = [...ri].sort((x, y) => (x.trans < y.trans ? 1 : -1))[0],
                    cms = new Set(ri.map(r => r.cm)).size;
                const ost = bal >= 0 ? 'Close' : 'Open',
                    eta = bal >= 0 ? -1 : avg ? Math.ceil(-bal / avg) : 9999;
                return {
                    ws,
                    rr,
                    ri,
                    buyer: rr[0].buyer,
                    style: rr[0].style,
                    isU,
                    cmv: lr.cm,
                    smv: smvAvg(ri),
                    smvT: smvTxt(ri),
                    cmChg: cms > 1,
                    order: o.order,
                    prevR,
                    per,
                    today,
                    nLP: new Set(ri.filter(r => r.output > 0).map(r => r.line)).size,
                    bal,
                    tot: prevR + per,
                    pct: ((prevR + per) / o.order) * 100,
                    first,
                    earnU: eU(ri),
                    eTU: eU(ri) + prevR * lr.cm,
                    eTR: sum(ri, 'earn') + prevR * lr.cm * (isU ? lr.kurs : 1),
                    earnR: sum(ri, 'earn'),
                    earnTd: eU(rt),
                    avg,
                    days,
                    eta,
                    ost,
                    last,
                    stop: last < LAST
                };
            });
    }
    function renderWs() {
        const q = $('search').value.toLowerCase(),
            [A, B] = rng();
        let W = wsList().filter(w => (w.ws + ' ' + w.buyer + ' ' + w.style).toLowerCase().includes(q));
        const nO = W.filter(w => w.ost === 'Open').length,
            nC = W.length - nO;
        $('chips').innerHTML = [
            ['all', 'Semua WS', W.length, ''],
            ['Open', 'Open', nO, 'op'],
            ['Close', 'Close', nC, 'cl']
        ]
            .map(
                ([k, t, v, c]) =>
                    `<button class="chip ${c} ${OF === k ? 'on' : ''}" data-of="${k}"><b>${v}</b>${t}</button>`
            )
            .join('');
        if (OF !== 'all') W = W.filter(w => w.ost === OF);
        const T = k => W.reduce((s, w) => s + w[k], 0),
            tO = T('order'),
            tPv = T('prevR'),
            tPe = T('per'),
            tTd = T('today'),
            tR = T('earnR'),
            tRp = W.filter(w => !w.isU).reduce((s, w) => s + w.earnU, 0),
            tUs = W.filter(w => w.isU).reduce((s, w) => s + w.earnU, 0),
            tB = tPv + tPe - tO;
        $('tot').innerHTML = [
            ['Qty order', fmt(tO) + ' pcs', 'dari ' + fmt(W.length) + ' WS · ' + fmt(W.filter(w => w.ost === 'Open').length) + ' open · ' + fmt(W.filter(w => w.ost === 'Close').length) + ' close'],
            ['Total output', fmt(tPv + tPe) + ' pcs', fmt(tO ? ((tPv + tPe) / tO) * 100 : 0, 1) + '% dari order'],
            [
                'Rata-rata output',
                fmt(tPe / Math.max(1, new Set(W.flatMap(w => w.ri.map(r => r.trans))).size)) + ' pcs/hari',
                W.length + ' WS di periode ini'
            ],
            [
                'Balance',
                `<span class="${tB < 0 ? 'bad' : 'good'}">${tB > 0 ? '+' : ''}${fmt(tB)}</span>`,
                tB < 0 ? 'masih kurang' : 'sudah lebih'
            ],
            ['Earning total', 'Rp ' + jt(T('eTR')), `periode ini Rp ${jt(tR)}`]
        ]
            .map(([l, v, s]) => `<div><span>${l}</span><b>${v}</b><small>${s}</small></div>`)
            .join('');
        W.sort((a, b) => {
            let x = a[sK],
                y = b[sK];
            return (x < y ? -1 : x > y ? 1 : 0) * sD || (a.ws < b.ws ? -1 : 1);
        });
        const sig = [q, OF, sK, sD, AF.a, AF.b, AF.buyer, AF.line, AF.sel, loaded, R.length].join('|');
        if (sig !== wsSig) {
            wsSig = sig;
            WPG = 1;
        }
        const nP = Math.max(1, Math.ceil(W.length / WPS));
        if (WPG > nP) WPG = nP;
        const p0 = (WPG - 1) * WPS;
        COLSW.forEach(([k]) => {
            $('a_' + k).textContent = k === sK ? (sD > 0 ? '▲' : '▼') : '⇅';
            $('a_' + k).parentNode.classList.toggle('act', k === sK);
        });
        $('wsBody').innerHTML =
            W.slice(p0, p0 + WPS)
                .map((w, j) => {
                    const i = p0 + j,
                        pc = Math.min(100, w.pct),
                        bc = w.ost === 'Close' ? 'var(--green)' : w.pct >= 90 ? 'var(--amber)' : 'var(--navy2)';
                    return `<tr class="ed-row" data-i="${i}"><td><span class="wsn">${esc(w.ws)}</span><div class="s2" title="${esc(w.buyer)}">${esc(w.style)} · ${esc(w.buyer)}</div></td>
  <td class="r">${cmFmt(w.cmv, w.isU ? 'USD' : 'IDR')}${w.cmChg ? '<div class="s2" style="color:var(--amber)">● berubah</div>' : ''}</td>
  <td class="r">${w.smvT}</td>
  <td class="r">${fmt(w.order)}</td><td class="r mut">${fmt(w.prevR)}</td>
  <td class="r"><b>${fmt(w.per)}</b><div class="s2">${w.nLP} line · ${w.days} hari kerja</div></td>
  <td class="r"><b>${fmt(w.tot)}</b><div class="mbar"><i style="width:${pc}%;background:${bc}"></i></div><div class="s2">${fmt(w.pct, 0)}% dari order</div></td>
  <td class="r"><b class="${w.bal < 0 ? 'bad' : 'good'}">${w.bal > 0 ? '+' : ''}${fmt(w.bal)}</b><div class="s2">${w.bal < 0 ? 'kurang' : w.bal > 0 ? 'lebih' : 'pas'}</div></td>
  <td class="r"><b>${w.isU ? usd(w.earnU) : 'Rp ' + jt(w.earnU)}</b>${w.isU ? `<div class="s2">≈ Rp ${jt(w.earnR)}</div>` : ''}</td>
  <td class="r"><b>${w.isU ? usd(w.eTU) : 'Rp ' + jt(w.eTU)}</b>${w.isU ? `<div class="s2">≈ Rp ${jt(w.eTR)}</div>` : ''}</td>
  <td class="r">${fmt(w.avg)}</td>
  <td><b>${ds(w.first)}</b> <span class="mut">→</span> <b>${ds(w.last)}</b><div class="s2">${dayDiff(w.first, w.last) + 1} hari${w.stop ? '' : ' · masih jalan'}</div></td>
  <td><span class="tag ${w.ost === 'Close' ? 't-close' : 't-open'}">${w.ost === 'Close' ? '✓ Close' : '● Open'}</span>${w.stop ? `<div class="s2" style="color:var(--amber)">berhenti sejak ${ds(w.last)}</div>` : ''}</td></tr>`;
                })
                .join('') || '<tr><td colspan="13" class="sub">Tidak ada WS yang cocok.</td></tr>';
        $('wsFoot').innerHTML = W.length
            ? `<tr><td>TOTAL · ${W.length} WS</td><td></td><td class="r" title="Rata-rata SMV tertimbang output">rata² ${fSmv(Math.round(smvAvg(W.flatMap(w => w.ri)) * 100) / 100)}</td><td class="r">${fmt(tO)}</td><td class="r">${fmt(tPv)}</td><td class="r">${fmt(tPe)}</td><td class="r">${fmt(tPv + tPe)}</td><td class="r ${tB < 0 ? 'bad' : 'good'}">${tB > 0 ? '+' : ''}${fmt(tB)}</td><td class="r">Rp ${jt(tR)}</td><td class="r">Rp ${jt(T('eTR'))}</td><td class="r">${fmt(W.reduce((s, w) => s + w.avg, 0))}</td><td></td><td></td></tr>`
            : '';
        renderWsPg(W.length, nP, p0);
        $('wsBody').onclick = e => {
            const tr = e.target.closest('tr.ed-row');
            if (!tr) return;
            const nx = tr.nextElementSibling;
            if (nx && nx.classList.contains('det')) {
                nx.remove();
                return;
            }
            const w = W[+tr.dataset.i],
                D = [...new Set(w.ri.map(r => r.trans))].sort(),
                L = [...new Set(w.ri.map(r => r.line))].sort(lineSort),
                g = (l, d) =>
                    sum(
                        w.ri.filter(r => r.line === l && r.trans === d),
                        'output'
                    ),
                d = document.createElement('tr');
            d.className = 'det';
            d.innerHTML = `<td colspan="13"><table><thead><tr><th>Line</th>${D.map(x => `<th class="r">${dh(x).replace(/ \d{4}$/, '')}</th>`).join('')}<th class="r">Total output</th><th class="r">Earning</th><th class="r">SMV</th><th class="r">Eff</th><th>Color</th></tr></thead><tbody>${L.map(
                l => {
                    const rl = w.ri.filter(r => r.line === l),
                        a = agg(rl);
                    return `<tr><td><b>${lineName(l)}</b></td>${D.map(x => {
                        const v = g(l, x);
                        return `<td class="r">${v ? fmt(v) : '<span class="mut">–</span>'}</td>`;
                    }).join(
                        ''
                    )}<td class="r"><b>${fmt(a.out)}</b></td><td class="r">Rp&nbsp;${fmt(a.earn)}</td><td class="r">${smvTxt(rl)}</td><td class="r"><span class="tag t-${stat(a.eff)}">${fmt(a.eff, 1)}%</span></td><td>${[...new Set(rl.map(r => r.color).filter(Boolean))].map(esc).join(', ') || '–'}</td></tr>`;
                }
            ).join('')}
  <tr class="dt"><td>Total</td>${D.map(
      x =>
          `<td class="r">${fmt(
              sum(
                  w.ri.filter(r => r.trans === x),
                  'output'
              )
          )}</td>`
  ).join(
      ''
  )}<td class="r">${fmt(w.per)}</td><td class="r">Rp&nbsp;${fmt(sum(w.ri, 'earn'))}</td><td></td><td></td><td></td></tr></tbody></table></td>`;
            tr.after(d);
        };
    }
    function renderWsPg(n, nP, p0) {
        if (n <= WPS) {
            $('wsPg').innerHTML = '';
            return;
        }
        const P = [...new Set([1, WPG - 1, WPG, WPG + 1, nP].filter(p => p >= 1 && p <= nP))].sort((a, b) => a - b);
        let h = '',
            prev = 0;
        P.forEach(p => {
            if (p - prev > 1) h += '<span class="gap">…</span>';
            h += `<button type="button" data-p="${p}" class="${p === WPG ? 'on' : ''}">${p}</button>`;
            prev = p;
        });
        $('wsPg').innerHTML =
            `<span>Menampilkan <b>${fmt(p0 + 1)}–${fmt(Math.min(n, p0 + WPS))}</b> dari <b>${fmt(n)}</b> WS</span><div class="pg"><button type="button" data-p="${WPG - 1}" ${WPG <= 1 ? 'disabled' : ''} title="Sebelumnya">‹</button>${h}<button type="button" data-p="${WPG + 1}" ${WPG >= nP ? 'disabled' : ''} title="Berikutnya">›</button></div>`;
    }
    $('wsPg').onclick = e => {
        const b = e.target.closest('button[data-p]');
        if (!b || b.disabled || b.classList.contains('on')) return;
        WPG = +b.dataset.p;
        renderWs();
        const tw = $('wsBody').closest('.tw');
        if (tw) tw.scrollTop = 0;
    };
    $('chips').onclick = e => {
        const b = e.target.closest('.chip');
        if (b) {
            OF = b.dataset.of;
            renderWs();
        }
    };
    /* ===== WS / Style / Color: select option "WS · Style · Color", diterapkan saat klik Tampilkan (sama seperti filter lain) ===== */
    // pilihan mengikuti Buyer yang dipilih di dropdown
    function fillSel() {
        const el = $('gq'),
            old = el.value,
            b = $('fBuyer').value,
            m = new Map();
        R.filter(r => b === 'all' || r.buyer === b).forEach(r => {
            const k = selKey(r);
            if (!m.has(k)) m.set(k, r.ws + ' · ' + r.style + ' · ' + (r.color || '–'));
        });
        const L = [...m].sort((a, b) => a[1].localeCompare(b[1], 'en', { numeric: true }));
        el.innerHTML = '';
        el.add(new Option('Semua WS / Style / Color', ''));
        L.forEach(([k, t]) => el.add(new Option(t, k)));
        el.value = m.has(old) ? old : '';
    }
    // ganti Buyer -> daftar WS / style / color ikut disesuaikan
    jQuery('#fBuyer').on('change', () => {
        fillSel();
        jQuery('#gq').trigger('change.select2');
    });
    /* ===== misc ===== */
    // Reset: semua filter kembali ke default (tanggal hari ini, semua buyer / style / line) lalu langsung ditampilkan
    $('bReset').onclick = () => {
        if (busy) return;
        const td = todayStr(); // hari ini saat Reset diklik, bukan saat halaman dibuka
        $('fFrom').value = td;
        $('fTo').value = td;
        $('fBuyer').value = 'all';
        $('fLine').value = 'all';
        fillSel();
        $('gq').value = '';
        $('search').value = '';
        OF = 'all';
        syncS2();
        loadData();
    };

    function render() {
        const rows = cur();
        if (!rows.length) {
            msg('');
            showEmpty(
                'Tidak ada data untuk filter ini',
                filterTxt() + ' belum ada output sewing.<br>Coba ubah tanggal, buyer, style / WS, atau sewing line.'
            );
            return;
        }
        showEmpty('');
        $('dashBody').hidden = false;
        msg('');
        renderKpi(rows);
        renderCombo();
        renderTicker();
        renderHm();
        renderWs();
    }
    /* ===== ambil data dari report-efficiency-new =====
   tanggal -> query ke server (hanya bila periode berubah); buyer & line difilter di browser */
    let loaded = '',
        busy = false;
    // jam data terakhir berhasil dimuat dari server (sama seperti Monitoring Order)
    const stampTime = () => {
        $('updTime').textContent = new Date().toLocaleString('id-ID', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    };
    const msg = (t, c) => {
        const m = $('fmsg');
        m.textContent = t || '';
        m.className = 'fmsg' + (c ? ' ' + c : '');
    };
    // kotak data kosong: t = judul (kosong = sembunyikan), d = keterangan
    const showEmpty = (t, d) => {
        $('dashEmpty').hidden = !t;
        if (!t) return;
        $('eeTitle').textContent = t;
        $('eeDesc').innerHTML = d || '';
        $('dashBody').hidden = true;
    };
    // ringkasan filter aktif untuk kalimat kotak kosong
    const filterTxt = () => {
        const [a, b] = rng(),
            p = [a === b ? dl(a) : dl(a) + ' – ' + dl(b)];
        if (AF.line !== 'all') p.unshift(lineName(AF.line));
        if (AF.buyer !== 'all') p.unshift(AF.buyer);
        if (AF.sel) {
            const [st, co, ws] = AF.sel.split('||');
            p.unshift([ws, st, co].filter(Boolean).join(' · '));
        }
        return p.map(x => '<b>' + esc(x) + '</b>').join(' · ');
    };
    const SPIN = '<span class="mini-spin"></span>',
        LD = '<div class="ld">' + SPIN + 'Memuat data...</div>';
    function showLoading() {
        ['kEff', 'kOut', 'kEarn', 'kRft', 'kLine', 'kMp', 'kWs', 'kEpm', 'kKurs', 'kUsd'].forEach(id => {
            $(id).innerHTML = SPIN;
            $(id + 'Sub').textContent = 'Memuat data...';
        });
        $('combo').innerHTML = LD;
        $('hm').innerHTML = LD;
        $('tot').innerHTML = '';
        $('chips').innerHTML = '';
        $('wsBody').innerHTML = '<tr><td colspan="13">' + LD + '</td></tr>';
        $('wsFoot').innerHTML = '';
        $('wsPg').innerHTML = '';
        renderTicker();
        showEmpty('');
        $('dashBody').hidden = false;
        $('dashBody').classList.add('is-loading');
    }
    function loadData() {
        if (busy) return;
        let a = $('fFrom').value,
            b = $('fTo').value;
        if (!a || !b) {
            msg('Isi tanggal Mulai dan Sampai.', 'err');
            return;
        }
        if (a > b) {
            [a, b] = [b, a];
            $('fFrom').value = a;
            $('fTo').value = b;
        }
        // Tampilkan / Reset selalu ambil data baru dari server (walau periode sama), supaya data & jam 'Data diperbarui' terbaru
        busy = true;
        const bt = $('bShow'),
            bh = bt.innerHTML;
        bt.disabled = true;
        bt.innerHTML = 'Memuat…';
        msg('');
        showLoading();
        $('period').textContent = 'Periode Laporan ' + dl(a) + ' – ' + dl(b);
        fetch(window.EFFD_URL + '?' + new URLSearchParams({ tgl_awal: a, tgl_akhir: b }), {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
            .then(r =>
                r.ok
                    ? r.json()
                    : r
                          .json()
                          .catch(() => ({}))
                          .then(j => {
                              throw new Error(j.message || 'HTTP ' + r.status);
                          })
            )
            .then(j => {
                R.length = 0;
                WSI = j.ws || {};
                (j.data || []).forEach(x => R.push(Object.fromEntries(COLS.map((c, i) => [c, x[i]]))));
                for (const k in ORD) delete ORD[k];
                for (const k in LDC) delete LDC[k];
                DATES = [...new Set(R.map(r => r.trans))].sort();
                FIRST = a;
                LAST = b;
                loaded = a + '|' + b;
                stampTime();
                fillSel();
                syncS2();
                setInfo();
                applyFilter();
                if (!R.length) {
                    msg('');
                    showEmpty(
                        'Tidak ada data efficiency',
                        '<b>' + (a === b ? dl(a) : dl(a) + ' – ' + dl(b)) + '</b> belum ada output sewing.<br>Coba pilih tanggal lain.'
                    );
                    return;
                }
                $('dashBody').hidden = false;
                msg('');
                render();
            })
            .catch(e => {
                msg('Gagal memuat data: ' + e.message, 'err');
                setInfo();
                if (R.length) render();
                else showEmpty('Gagal memuat data', esc(e.message) + '<br>Coba klik Tampilkan lagi.');
            })
            .finally(() => {
                busy = false;
                bt.disabled = false;
                bt.innerHTML = bh;
                $('dashBody').classList.remove('is-loading');
                autoTour();
            });
    }
    $('bShow').onclick = loadData;
    // Buyer & Sewing line pakai Select2 (gaya Monitoring Order)
    jQuery('#fBuyer,#fLine,#gq').select2({ theme: 'bootstrap4', width: '100%' });
    $('search').addEventListener('input', renderWs);
    let _rz;
    addEventListener('resize', () => {
        clearTimeout(_rz);
        _rz = setTimeout(() => {
            if (R.length) {
                renderCombo();
                kpiLayout();
                hmStack();
            }
        }, 150);
    });
    loadData();
    // ticker CM: diambil sekali (7 hari terakhir s/d hari ini), tidak tergantung filter
    fetch(window.EFFD_CM_URL + '?' + new URLSearchParams({ tgl_akhir: CM_END }), {
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    })
        .then(r => (r.ok ? r.json() : { data: [] }))
        .catch(() => ({ data: [] }))
        .then(c => {
            CMD = c.data || [];
            cmLoading = false;
            renderTicker();
        });

    /* ===== Panduan: sorot elemen asli + tur langkah demi langkah (pola sama seperti Master SO PPIC) ===== */
    const gEl = document.getElementById('effGuide'),
        gBs = bootstrap.Modal.getOrCreateInstance(gEl);
    const TOUR_KEY = window.EFFD_TOUR_KEY || 'eff_dash_tour_seen';
    const STEPS = [
        {
            sel: '#effGuideBtn',
            sec: 'sg-peta',
            lbl: 'Panduan',
            d: 'Tombol <b>Panduan</b> membuka halaman bantuan ini kapan saja.'
        },
        {
            sel: '#effFilter',
            sec: 'sg-filter',
            lbl: 'Filter',
            d: 'Pilih periode <b>Mulai / Sampai</b>, <b>Buyer</b>, <b>WS / Style / Color</b>, dan <b>Sewing line</b>. Filter berlaku setelah klik <b>Tampilkan</b>.'
        },
        {
            sel: '#effBtns',
            sec: 'sg-filter',
            lbl: 'Tampilkan & Reset',
            d: '<b>Tampilkan</b> menerapkan filter (belum berlaku sebelum diklik) · <b>Reset</b> kembali ke hari ini dan semua data.'
        },
        {
            sel: '#effKpi',
            sec: 'sg-kpi',
            lbl: 'Kartu KPI',
            d: 'Ringkasan periode. Kartu dengan tulisan <b>klik untuk …</b> membuka rincian.'
        },
        {
            sel: '#effCombo',
            sec: 'sg-grafik',
            lbl: 'Output, Target & Efisiensi Harian',
            d: 'Garis efisiensi per hari di atas, target vs output di bawah. Arahkan mouse ke tanggal untuk detail.'
        },
        {
            sel: '#ticker',
            sec: 'sg-cm',
            lbl: 'Perubahan CM price',
            d: 'WS yang CM price-nya berubah <b>7 hari terakhir</b>, tidak ikut filter. Klik <b>Detail</b> untuk riwayat lengkap.'
        },
        {
            sel: '#effHm',
            sec: 'sg-hm',
            lbl: 'Peta Efisiensi Line',
            d: 'Efisiensi tiap line per hari: <b>hijau</b> ≥ 85%, <b>kuning</b> 75–84%, <b>merah</b> &lt; 75%. Klik kotak untuk detail output per WS, color &amp; size.'
        },
        {
            sel: '#bXls',
            sec: 'sg-hm',
            lbl: 'Export report efisiensi',
            d: 'Unduh Excel Report Efficiency untuk periode tanggal yang ditampilkan.'
        },
        {
            sel: '#effWs',
            sec: 'sg-ws',
            lbl: 'Rekap output per WS',
            d: 'Qty order, output lalu &amp; periode, balance, earning, dan status Open / Close. Klik baris untuk output per line.'
        }
    ];
    let spotTok = 0,
        spotIdx = -1,
        tourFirst = false;
    function gGo(id, smooth) {
        const t = gEl.querySelector(id);
        if (t) t.scrollIntoView({ behavior: smooth ? 'smooth' : 'auto', block: 'start' });
    }
    function spotClear() {
        spotTok++;
        document.querySelectorAll('.sg-spot,.sg-spot-l,.sg-spot-cv').forEach(x => x.remove());
        removeEventListener('scroll', spotOff, true);
        removeEventListener('resize', spotOff);
    }
    // tutup tur & kembali ke panduan di bagian langkah terakhir yang dilihat
    function spotOff() {
        const s = STEPS[spotIdx],
            first = tourFirst;
        spotClear();
        spotIdx = -1;
        if (first) {
            tourFirst = false;
            try {
                localStorage.setItem(TOUR_KEY, '1');
            } catch (e) {}
        }
        gEl.addEventListener('shown.bs.modal', () => gGo(first || !s ? '#sg-peta' : '#' + s.sec), { once: true });
        gBs.show();
    }
    const visibleEl = sel => (sel ? [...document.querySelectorAll(sel)].find(x => x.offsetParent !== null) : null);
    function spotGo(i, dir) {
        dir = dir || 1;
        if (i < 0 || i >= STEPS.length) return;
        const s = STEPS[i],
            n = STEPS.length,
            target = visibleEl(s.sel);
        // elemen tidak tampil (mis. data belum ditampilkan): lewati ke langkah berikut / sebelumnya
        if (!target) {
            const j = i + dir;
            if (j >= 0 && j < n) {
                spotGo(j, dir);
                return;
            }
            if (spotIdx < 0) spotIdx = i;
            spotOff();
            return;
        }
        spotClear();
        spotIdx = i;
        const tok = spotTok;
        if (document.activeElement) document.activeElement.blur();
        {
            const r0 = target.getBoundingClientRect();
            window.scrollTo({
                top: Math.max(0, scrollY + r0.top - Math.max(16, (innerHeight - r0.height) / 2)),
                behavior: 'smooth'
            });
        }
        // tunggu scroll berhenti baru pasang sorotan
        let last = null,
            still = 0;
        const t0 = performance.now();
        (function wait() {
            if (tok !== spotTok) return;
            const top = target.getBoundingClientRect().top;
            still = last !== null && Math.abs(top - last) < 0.5 ? still + 1 : 0;
            last = top;
            if (still >= 6 || performance.now() - t0 > 2000) draw();
            else requestAnimationFrame(wait);
        })();
        function draw() {
            const r = target.getBoundingClientRect(),
                pad = 6;
            const cv = document.createElement('div');
            cv.className = 'sg-spot-cv';
            cv.onclick = spotOff;
            const box = document.createElement('div');
            box.className = 'sg-spot';
            Object.assign(box.style, {
                left: r.left - pad + 'px',
                top: r.top - pad + 'px',
                width: r.width + pad * 2 + 'px',
                height: r.height + pad * 2 + 'px'
            });
            const l = document.createElement('div');
            l.className = 'sg-spot-l';
            l.innerHTML = `<div class="st"><span>Langkah ${i + 1} dari ${n}</span><span class="dots">${STEPS.map((_, k) => `<i class="${k === i ? 'on' : k < i ? 'done' : ''}"></i>`).join('')}</span></div>
   <b>${esc(s.lbl)}</b><span class="d">${s.d}</span>
   <div class="nav"><button type="button" data-nav="prev" ${i ? '' : 'disabled'}>‹ Sebelumnya</button><button type="button" data-nav="next" class="pri">${i === n - 1 ? 'Selesai ✓' : 'Berikutnya ›'}</button></div>
   <small><kbd>←</kbd><kbd>→</kbd> pindah langkah · <kbd>Esc</kbd>, scroll, atau klik area gelap untuk kembali ke panduan</small>`;
            l.onclick = e => {
                const b = e.target.closest('[data-nav]');
                if (!b) return;
                if (b.dataset.nav === 'prev') spotGo(i - 1, -1);
                else if (i === n - 1) spotOff();
                else spotGo(i + 1, 1);
            };
            document.body.append(cv, box, l);
            const lh = l.offsetHeight,
                below = r.bottom + 16 + lh < innerHeight;
            l.style.left = Math.max(8, Math.min(innerWidth - l.offsetWidth - 8, r.left)) + 'px';
            l.style.top = (below ? r.bottom + 16 : Math.max(8, r.top - lh - 16)) + 'px';
            const nx = l.querySelector('[data-nav="next"]');
            if (nx) nx.focus({ preventScroll: true });
            // mulai dengarkan scroll user setelah sorotan tampil
            setTimeout(() => {
                if (tok !== spotTok || !document.querySelector('.sg-spot')) return;
                addEventListener('scroll', spotOff, true);
                addEventListener('resize', spotOff);
            }, 250);
        }
    }
    $('effGuideBtn').addEventListener('click', e => {
        e.stopPropagation();
        gBs.show();
    });
    // klik di dalam panduan: nomor/nav -> lompat ke bagian; kotak/tombol "Tunjukkan" -> sorot di halaman
    gEl.addEventListener('click', e => {
        const a = e.target.closest('.sg-map-n,.sg-nav a');
        if (a) {
            e.preventDefault();
            e.stopPropagation();
            gGo(a.getAttribute('href'), true);
            return;
        }
        const b = e.target.closest('[data-spot],[data-tour]');
        if (!b) return;
        const idx =
            b.dataset.tour !== undefined
                ? 0
                : Math.max(
                      0,
                      STEPS.findIndex(x => x.sel === b.dataset.spot)
                  );
        gEl.addEventListener('hidden.bs.modal', () => spotGo(idx), { once: true });
        gBs.hide();
    });
    document.addEventListener(
        'keydown',
        e => {
            if (spotIdx < 0) return;
            if (e.key === 'Escape') {
                e.preventDefault();
                e.stopPropagation();
                spotOff();
                return;
            }
            if (!document.querySelector('.sg-spot')) return;
            if (e.key === 'ArrowRight') {
                e.preventDefault();
                spotIdx === STEPS.length - 1 ? spotOff() : spotGo(spotIdx + 1, 1);
            } else if (e.key === 'ArrowLeft') {
                e.preventDefault();
                spotGo(spotIdx - 1, -1);
            }
        },
        true
    );
    // tur otomatis saat halaman pertama kali dibuka user ini (per user per browser), setelah data pertama dimuat
    let tourChecked = false;
    function autoTour() {
        if (tourChecked) return;
        tourChecked = true;
        let seen = false;
        try {
            seen = localStorage.getItem(TOUR_KEY) === '1';
        } catch (e) {
            seen = true;
        }
        if (seen) return;
        setTimeout(() => {
            if (spotIdx < 0 && !document.querySelector('.modal.show,.ed-modal.open')) ((tourFirst = true), spotGo(0));
        }, 600);
    }
})();
</script>
@endverbatim
@endsection
