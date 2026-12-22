@extends('layouts.index')

@section('custom-link')
    <!-- Select2 -->
    <link rel="stylesheet" href="{{ asset('plugins/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css') }}">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@500;600;700;800;900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        #mo{
            --card:#fff; --ink:#1f2a44; --ink2:#4a5672; --muted:#8a94a8; --line:#e8ecf2; --soft:#f5f7fb;
            --blue:#4f6bdc; --green:#2f9e6e; --amber:#cf8f2e; --red:#d9534f;
            --green-lt:#e8f6ef; --amber-lt:#fdf4e4; --red-lt:#fcecec; --blue-lt:#eef1fd; --grey-lt:#f1f3f7;
            --shadow:0 1px 2px rgba(31,42,68,.04),0 8px 24px -16px rgba(31,42,68,.18);
            color:var(--ink);font-family:"DM Sans",system-ui,Arial,sans-serif;font-size:14px;-webkit-font-smoothing:antialiased;
        }
        #mo *{box-sizing:border-box}
        #mo button,#mo select,#mo input{font-family:inherit;color:inherit}
        #mo .num{font-variant-numeric:tabular-nums}
        #mo .wrap{padding:4px 0 30px}
        #mo .mcard{background:var(--card);border:1px solid var(--line);border-radius:14px;box-shadow:var(--shadow);padding:16px 18px;margin-bottom:14px}
        #mo h2{margin:0;font-size:18px;font-weight:800;letter-spacing:-.2px;display:flex;align-items:center;gap:10px;color:var(--ink)}
        #mo h2 .sub{font-size:13px;font-weight:700;color:var(--muted)}
        #mo .sec-head{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:12px;flex-wrap:wrap}

        /* title bar */
        #mo .titlebar{background:linear-gradient(100deg,#0a2147 0%,#0f2d5e 60%,#163a75 100%);color:#fff;border-radius:14px;padding:12px 18px;display:flex;align-items:center;gap:14px;margin-bottom:14px;box-shadow:0 8px 24px -14px rgba(10,33,71,.55);position:relative;overflow:hidden}
        #mo .titlebar::after{content:"";position:absolute;right:-60px;top:-80px;width:260px;height:260px;border-radius:50%;background:radial-gradient(circle,rgba(255,255,255,.08),transparent 70%);pointer-events:none}
        #mo .titlebar>svg{width:42px;height:42px;padding:9px;border-radius:11px;background:rgba(255,255,255,.12);color:#fff;border:1px solid rgba(255,255,255,.18);flex:none}
        #mo .titlebar h1{margin:0;font-size:20px;font-weight:800;letter-spacing:-.2px;color:#fff}
        #mo .titlebar .upd{margin-left:auto;font-size:13px;font-weight:600;display:flex;align-items:center;gap:8px;color:rgba(255,255,255,.75);background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.12);padding:6px 12px;border-radius:999px}
        #mo .titlebar .upd i{width:9px;height:9px;border-radius:50%;background:#4ade80;box-shadow:0 0 0 3px rgba(74,222,128,.2);animation:moBlink 1.4s infinite}
        @keyframes moBlink{50%{opacity:.25}}

        /* ===== NOTIF PO MENDEKATI SHIPMENT (sama dengan Master SO PPIC) ===== */
        #mo .alert2{--rose:#e11d48;font-family:"Plus Jakarta Sans",Arial,sans-serif;width:100%;display:flex;align-items:center;gap:14px;flex-wrap:wrap;text-align:left;color:#18212f;background:#fff1f2;border:1px solid #fecdd3;border-radius:14px;padding:12px 16px;margin-bottom:14px;cursor:pointer;transition:.15s;text-decoration:none;position:relative;overflow:hidden}
        #mo .alert2:hover{border-color:#fda4af;box-shadow:0 14px 28px -12px #e11d48cc;transform:translateY(-1px);text-decoration:none}
        #mo .alert2>*{position:relative;z-index:1}
        #mo .alert2 .ai{width:34px;height:34px;border-radius:10px;background:#fff;color:#e11d48;display:grid;place-items:center;flex:none;position:relative}
        #mo .alert2 .ai::before{content:"";position:absolute;inset:0;border-radius:10px;border:2px solid #fff;animation:moPing 1.6s cubic-bezier(0,0,.2,1) infinite}
        #mo .alert2 .ai svg{width:18px;height:18px;animation:moWig 2.4s ease-in-out infinite}
        #mo .alert2 .at{font-size:15px;font-weight:600}
        #mo .alert2 .at b{font-size:22px;font-weight:800;color:var(--rose)}
        #mo .alert2 #aN{margin-right:6px} #mo .alert2 #aQ{margin:0 6px}
        #mo .alert2 .asep{width:1px;height:24px;background:#fecdd3}
        #mo .alert2 .ago{font-weight:700;font-size:13.5px;white-space:nowrap;padding:6px 12px;border-radius:99px}
        #mo .alert2 .ticker{flex:1;min-width:200px;overflow:hidden;white-space:nowrap;-webkit-mask-image:linear-gradient(90deg,transparent,#000 6%,#000 94%,transparent);mask-image:linear-gradient(90deg,transparent,#000 6%,#000 94%,transparent)}
        #mo .alert2 .ticker .tk{display:inline-flex;gap:28px;padding-left:100%;animation:moTick 22s linear infinite}
        #mo .alert2:hover .ticker .tk{animation-play-state:paused}
        #mo .alert2 .ticker .ti{font-size:13px;font-weight:600}
        #mo .alert2 .ticker .ti em{font-style:normal;border-radius:99px;padding:1px 8px;margin-right:6px;font-weight:800}
        #mo .mini-spin{display:inline-block;width:16px;height:16px;border:2px solid #fecdd3;border-top-color:#e11d48;border-radius:50%;animation:moSpin .8s linear infinite;vertical-align:-2px}
        #mo .alert2 .at b .mini-spin{width:22px;height:22px;border-width:3px;vertical-align:-4px}
        #mo .alert2 .aload{display:none;flex:1;min-width:200px;font-size:13px;font-weight:600;color:#9f1239;text-align:center}
        #mo .alert2.mepet-loading .aload{display:block}
        #mo .alert2.mepet-loading .ticker{display:none}
        #mo .alert2.mepet-loading{cursor:progress}
        /* Soft Glow */
        #mo .alert2.opt-a{animation:moGlow 2.6s ease-in-out infinite;background:#fff1f2;border:1px solid #fecdd3}
        #mo .alert2.opt-a .ai{background:#fff;color:#e11d48;box-shadow:0 1px 3px #e11d4822}
        #mo .alert2.opt-a .ai::before{border-color:#fb7185;animation:moPing 2.2s cubic-bezier(0,0,.2,1) infinite}
        #mo .alert2.opt-a .at{color:#4b1d24} #mo .alert2.opt-a .at b{color:#e11d48}
        #mo .alert2.opt-a .asep{background:#fecdd3}
        #mo .alert2.opt-a .ticker .ti{color:#9f1239} #mo .alert2.opt-a .ticker .ti em{background:#fff;color:#e11d48}
        #mo .alert2.opt-a .ago{background:#e11d48;color:#fff}
        @keyframes moPing{0%{transform:scale(1);opacity:.9}100%{transform:scale(1.8);opacity:0}}
        @keyframes moWig{0%,80%,100%{transform:rotate(0)}84%{transform:rotate(-14deg)}88%{transform:rotate(12deg)}92%{transform:rotate(-8deg)}96%{transform:rotate(5deg)}}
        @keyframes moTick{to{transform:translateX(-100%)}}
        @keyframes moSpin{to{transform:rotate(360deg)}}
        @keyframes moGlow{0%,100%{box-shadow:0 0 0 0 #fb718500,0 4px 14px -8px #e11d4840;background:#fff1f2}50%{box-shadow:0 0 0 6px #fb718522,0 4px 14px -8px #e11d4840;background:#ffe4e8}}
        @media (prefers-reduced-motion:reduce){#mo .alert2.opt-a,#mo .alert2 .ai::before,#mo .alert2 .ai svg,#mo .alert2 .ticker .tk{animation:none}}

        /* filter */
        #mo .filters{display:grid;grid-template-columns:1.4fr 1.4fr 1fr 1fr .7fr auto;gap:12px;align-items:end}
        #mo .filters label{display:block;font-size:12px;font-weight:700;color:var(--ink2);margin-bottom:5px}
        #mo .filters label .req{color:var(--red)}
        #mo .fsel .select2-container--bootstrap4 .select2-selection{height:40px;border:1px solid #dfe4ec;border-radius:10px;font-weight:600;font-size:13.5px;transition:background .2s,border-color .2s}
        #mo .fsel .select2-container--bootstrap4 .select2-selection--single{position:relative;padding:0;height:40px!important;display:flex;align-items:center}
        #mo .fsel .select2-container--bootstrap4 .select2-selection--single .select2-selection__rendered{flex:1;min-width:0;line-height:1.2!important;padding:0 30px 0 12px!important;margin:0;color:var(--ink)}
        /* panah dropdown di tengah kotak (tema bootstrap4 menaruhnya di bawah) */
        #mo .fsel .select2-container--bootstrap4 .select2-selection--single .select2-selection__arrow{position:absolute;top:0;bottom:0;right:8px;height:auto;width:20px}
        #mo .fsel .select2-container--bootstrap4 .select2-selection--single .select2-selection__arrow b{top:50%;margin-top:-2px}
        #mo .fsel .select2-container--bootstrap4.select2-container--focus .select2-selection{border-color:var(--blue);box-shadow:0 0 0 3px #4f6bdc1f}
        #mo .fsel-stage{width:190px}
        #mo .fsel.fsel-stage .select2-container--bootstrap4 .select2-selection--single{height:38px!important}
        #mo .fsel.has .select2-selection{background:#f6f8ff;border-color:#d5dcf7}
        #mo .btns{display:flex;gap:8px}
        #mo .mbtn{height:40px;border-radius:10px;border:0;padding:0 16px;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;gap:7px;font-size:13.5px;white-space:nowrap}
        #mo .mbtn-blue{background:var(--blue);color:#fff} #mo .mbtn-blue:hover{background:#4460cf}
        #mo .mbtn-green{background:#fff;color:var(--green);border:1px solid #bfe3cf} #mo .mbtn-green:hover{background:var(--green-lt)}
        #mo .mbtn-grey{background:#f1f3f7;color:var(--ink2)} #mo .mbtn-grey:hover{background:#e2e8f0}
        #mo .mbtn:disabled{opacity:.45;cursor:not-allowed}
        #mo .fmsg{font-size:12.5px;font-weight:800;margin-top:8px}
        #mo .fmsg:empty{display:none}
        #mo .fmsg.err{color:var(--red)} #mo .fmsg.ok{color:var(--green)}

        /* empty */
        #mo .empty-box{border:1.5px dashed #d9dfe9;background:#fbfcfe;border-radius:12px;padding:30px 20px;display:flex;flex-direction:column;align-items:center;gap:6px;text-align:center}
        #mo .empty-box .eb-t{font-size:15px;font-weight:900;color:#4b5563;margin-top:4px}
        #mo .empty-box .eb-s{font-size:12.5px;font-weight:600;color:#6b7280}
        #mo .empty-box .eb-s b{color:#374151}

        /* KPI */
        #mo .kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr)) minmax(max-content,1fr);gap:14px;margin-bottom:14px}
        #mo .kpi{background:#fff;border:1px solid var(--line);border-radius:14px;padding:14px 14px 14px 18px;display:flex;align-items:center;gap:12px;box-shadow:var(--shadow);position:relative;overflow:hidden}
        #mo .kpi::before{content:"";position:absolute;left:0;top:0;bottom:0;width:4px;background:var(--kc)}
        #mo .kpi .icn{width:40px;height:40px;border-radius:12px;background:var(--kt);color:var(--kc);display:grid;place-items:center;flex:none}
        #mo .kpi>div:last-child{min-width:0}
        #mo .kpi .k{font-size:11.5px;font-weight:800;letter-spacing:1.1px;text-transform:uppercase;color:var(--muted)}
        #mo .kpi .v{font-size:30px;font-weight:800;line-height:1.05;color:var(--ink);letter-spacing:-.4px}
        #mo .kpi .v small{font-size:14px;font-weight:700;margin-left:4px;color:var(--muted)}
        #mo .kpi .s{font-size:12.5px;font-weight:600;color:var(--ink2);white-space:nowrap}
        #mo .k1{--kc:#4f6bdc;--kt:#eef1fd} #mo .k5{--kc:#2a9d8f;--kt:#e6f5f3} #mo .k2{--kc:#8b6fd6;--kt:#f2eefc} #mo .k3{--kc:#cf8f2e;--kt:#fdf4e4} #mo .k4{--kc:#d9534f;--kt:#fcecec}
        #mo .rjr{display:inline-flex;white-space:nowrap;font-size:11.5px}
        #mo .rjr>span{padding:0 5px;border-left:1.5px solid var(--line)}
        #mo .rjr>span:first-child{padding-left:0;border-left:0}
        #mo .rjr b{font-weight:800;color:var(--ink)}

        /* charts */
        #mo .charts{display:grid;grid-template-columns:1.35fr 1fr;gap:14px;margin-bottom:14px}
        #mo .charts .mcard{margin:0;display:flex;flex-direction:column}
        #mo .charts .sec-head{margin-bottom:8px}
        #mo .hbar{display:flex;flex-direction:column;gap:6px;margin-top:2px;flex:1;justify-content:space-between}
        #mo .hb{display:grid;grid-template-columns:120px 1fr 190px;align-items:center;gap:12px}
        #mo .hb .n{font-weight:700;text-align:right;font-size:13.5px;color:var(--ink2)}
        #mo .hb .track{position:relative;height:26px;background:repeating-linear-gradient(90deg,#f3f5f9 0 calc(10% - 1px),#e8ecf2 calc(10% - 1px) 10%);border-radius:8px}
        #mo .hb .fill{position:absolute;left:0;top:0;bottom:0;border-radius:8px;display:flex;align-items:center;justify-content:flex-end;padding-right:8px;font-weight:800;font-size:12.5px;color:#1f2a44;transition:width .8s cubic-bezier(.2,.8,.2,1)}
        #mo .hb .fill span{white-space:nowrap}
        #mo .hb .fill.out span{position:absolute;left:calc(100% + 8px)}
        #mo .hb .target{position:absolute;right:0;top:-4px;bottom:-4px;width:3px;background:#9c8be0;border-radius:2px}
        #mo .hb .r{font-size:12.5px;font-weight:700;line-height:1.25}
        #mo .hb .r .kurang{color:var(--red)} #mo .hb .r .done{color:var(--green)}
        #mo .axis{display:grid;grid-template-columns:120px 1fr 190px;gap:12px;margin-top:6px}
        #mo .axis div:nth-child(2){display:flex;justify-content:space-between;font-size:11px;color:var(--muted);font-weight:800}
        #mo .tgt-leg{display:inline-flex;align-items:center;gap:6px;font-size:12.5px;font-weight:800;color:var(--ink2)}
        #mo .tgt-leg i{width:3px;height:16px;background:#9c8be0;border-radius:2px}

        /* heatmap */
        #mo .heat{width:100%;border-collapse:separate;border-spacing:3px;font-size:12px}
        #mo .heat th{font-size:11px;font-weight:800;color:var(--ink2);padding:4px 2px;text-align:center}
        #mo .heat td{text-align:center;border-radius:5px;padding:3px 2px;font-weight:800;font-variant-numeric:tabular-nums}
        #mo .heat td.sz,#mo .heat th.sz{background:transparent;text-align:left;padding-left:6px;color:var(--ink);width:1%;white-space:nowrap;padding-right:10px}
        #mo .heat td.po,#mo .heat th.po{width:1%;white-space:nowrap;padding:0 10px;text-align:right}
        #mo .heat-wrap{max-height:360px;overflow:auto}
        /* header peta (Size, PO, CUT, ...) tetap terlihat saat scroll ke bawah */
        #mo .heat th,#mo .heat th.sz,#mo .heat th.po{position:sticky;top:0;z-index:2;background:#fff;box-shadow:0 3px 0 #fff,0 -3px 0 #fff,3px 0 0 #fff,-3px 0 0 #fff}
        /* semua judul peta (Size, PO, CUT, ...) sejajar: padding & tinggi teks sama, rata bawah */
        #mo .heat th,#mo .heat th.sz,#mo .heat th.po{padding-top:4px;padding-bottom:4px;vertical-align:bottom;font-size:11px;line-height:16px;color:var(--ink2)}
        #mo .heat th span{display:inline-block;line-height:16px}
        #mo .scale{display:flex;gap:4px;align-items:center;font-size:11.5px;font-weight:800;color:var(--muted)}
        #mo .scale i{font-style:normal;font-size:11px;font-weight:800;padding:2px 7px;border-radius:5px;display:inline-block;white-space:nowrap}

        /* table */
        #mo .tbar{display:flex;gap:10px;align-items:center;flex-wrap:wrap}
        #mo .seg{display:inline-flex;background:#f1f3f7;border-radius:10px;padding:3px}
        #mo .seg button{border:0;background:transparent;padding:7px 14px;border-radius:8px;font-weight:700;cursor:pointer;font-size:13px;color:var(--ink2)}
        #mo .seg button.on{background:#fff;color:var(--ink);box-shadow:0 1px 4px rgba(0,0,0,.1)}
        #mo .seg em{font-style:normal;font-size:11px;font-weight:900;background:#e2e8f0;border-radius:999px;padding:1px 7px;margin-left:4px}
        #mo .seg em.cd{background:var(--red-lt);color:var(--red)} #mo .seg em.co{background:var(--green-lt);color:var(--green)}
        #mo .search{height:38px;border:1px solid #dfe4ec;border-radius:10px;padding:0 12px;font-weight:600;width:220px;background:#fff;outline:none}
        #mo .search:focus{border-color:var(--blue);box-shadow:0 0 0 3px #4f6bdc1f}
        #mo .twrap{overflow:auto;max-height:620px;border:1px solid var(--line);border-radius:12px}
        #mo table.dt{border-collapse:separate;border-spacing:0;width:max-content;min-width:100%;font-size:13px}
        #mo .dt th,#mo .dt td{padding:8px 12px;white-space:nowrap;border-bottom:1px solid var(--line)}
        #mo .dt thead th{position:sticky;background:#f7f9fc;color:var(--ink2);font-weight:800;font-size:12px;text-align:center;z-index:2;vertical-align:middle}
        #mo .dt thead tr:first-child th{top:0;height:36px}
        #mo .dt thead tr:nth-child(2) th{top:36px;font-size:11.5px}
        #mo .dt td{text-align:right;font-weight:600;color:var(--ink);background:#fff}
        #mo .dt tbody tr:nth-child(even) td{background:#fafbfd}
        #mo .dt tbody tr:hover td{background:#f3f6ff}
        #mo .dt td.l{text-align:left}
        #mo .dt .st{position:sticky;z-index:1}
        #mo .dt td.st{box-shadow:inset -1px 0 0 var(--line)}
        #mo .dt .stl{box-shadow:inset -1px 0 0 #d6dce7,6px 0 10px -6px rgba(31,42,68,.18)!important}
        #mo .dt thead .st{z-index:4}
        #mo .dt tfoot td{position:sticky;bottom:0;background:#f1f4fa!important;color:var(--ink);border:0;border-top:1.5px solid #dde3ee!important;font-weight:900;z-index:2}
        #mo .dt tfoot td.st{z-index:4}
        #mo .dt .neg{color:var(--red)} #mo .dt .zero{color:var(--green)}
        #mo .dt .rej{color:#b45309}
        #mo .dt .grp{border-left:2px solid #fff}
        #mo .dt td.grp{border-left:2px solid #e3e8f1}
        #mo .dt td.hl{background:#fff3c4!important}
        #mo .cell{display:flex;flex-direction:column;align-items:flex-end;gap:3px;min-width:92px}
        #mo .cell .mb{width:100%;height:5px;border-radius:3px;background:#e7ecf4;overflow:hidden}
        #mo .cell .mb i{display:block;height:100%;border-radius:3px}
        #mo .cell .k{font-size:11px;font-weight:800}
        #mo .size-tag{display:inline-block;background:var(--blue-lt);color:var(--blue);border-radius:6px;padding:2px 8px;font-weight:800;font-size:12px}
        #mo .so-tag{display:inline-block;border-radius:999px;padding:2px 9px;font-weight:800;font-size:11.5px;white-space:nowrap}
        #mo .so-tag.so-open{background:var(--green-lt);color:var(--green)}
        #mo .so-tag.so-close{background:#fde2e2;color:#dc2626}
        #mo .sortable{cursor:pointer;user-select:none}
        #mo .sortable:hover{filter:brightness(.94)}
        #mo .sarr{font-size:10px;opacity:.45;margin-left:3px}
        #mo .sarr.on{opacity:1;color:#0f1b3d}
        #mo th.sorted{box-shadow:inset 0 -3px 0 #0f1b3d!important}
        #mo .help{display:grid;grid-template-columns:repeat(6,1fr);gap:10px;margin-top:12px}
        #mo .dt .dfc{display:flex;flex-direction:column;align-items:flex-end;gap:1px}
        #mo .dt .dfc b{font-weight:800;color:#c2611a}
        #mo .dt .dfc small{font-size:11px;font-weight:700;color:var(--muted)}
        #mo .dt .dfz{color:var(--green)}
        #mo .dt td.dft{background:#fff6ef!important;font-weight:800;color:#c2611a}
        #mo .help div{background:var(--soft);border:1px solid var(--line);border-radius:10px;padding:10px 12px;font-size:12.5px;font-weight:600;color:var(--ink2)}
        #mo .help b{color:var(--ink);display:block;font-size:13px;margin-bottom:2px;font-weight:800}
        /* tanda info Sewing In (baru tercatat di sebagian line) */
        #mo .nfo{display:inline-grid;place-items:center;width:15px;height:15px;border-radius:50%;background:#e0f2f8;color:#2a7f9e;font-size:10.5px;font-weight:900;font-style:normal;vertical-align:middle;cursor:help;margin-left:3px;line-height:1}
        #mo .help b .nfo{display:inline-grid}
        #mo .sin-note{display:flex;gap:8px;align-items:center;margin-top:10px;background:#f0f9fc;border:1px solid #cfe9f2;border-radius:10px;padding:7px 12px;font-size:12.5px;font-weight:600;color:#2c5b6b}
        #mo .sin-note .nfo{margin:0;flex:none}

        /* ===== DEFECT PER BAGIAN ===== */
        #mo .defect{border-left:4px solid #e0782f}
        #mo .defect .sec-head{margin-bottom:10px}
        #mo .df-upd{display:inline-flex;align-items:center;gap:6px;font-size:12.5px;font-weight:700;color:var(--ink2)}
        #mo .df-upd b{color:var(--ink)}
        #mo .df-proc{display:flex;align-items:center;gap:10px;margin:-2px 0 12px;flex-wrap:wrap}
        #mo .df-proc .pl{font-size:12.5px;font-weight:800;color:var(--ink2)}
        #mo .df-proc .seg button{display:inline-flex;align-items:center;gap:6px}
        #mo .df-proc .seg button i{width:9px;height:9px;border-radius:3px;display:inline-block}
        #mo .df-proc .seg button:disabled{opacity:.45;cursor:default}
        #mo .df-grid{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:10px;align-items:stretch}
        #mo .df-load{grid-column:1/-1;text-align:center;padding:24px;font-size:13px;font-weight:700;color:var(--muted)}
        #mo .df-sum,#mo .df-t{cursor:pointer;transition:transform .12s,box-shadow .12s}
        #mo .df-sum:hover,#mo .df-t:hover{transform:translateY(-2px);box-shadow:var(--shadow)}
        #mo .df-more{font-size:11.5px;font-weight:800;color:var(--blue);margin-top:4px}
        #mo .df-sum{border-radius:12px;padding:10px 12px;background:#fff6ef;border:1px solid #f6d6bb;display:flex;flex-direction:column}
        #mo .df-sum .k{font-size:13px;font-weight:800;color:#b4601f}
        #mo .df-sum .v{font-size:26px;font-weight:800;line-height:1.05;letter-spacing:-.4px;margin-top:4px}
        #mo .df-sum .v small{font-size:14px;font-weight:700;color:var(--muted);margin-left:4px}
        #mo .df-sum .s{margin-top:5px;font-size:12px;font-weight:700;color:var(--ink2)}
        #mo .df-sum.clean{background:var(--green-lt);border-color:#cbe9d8;cursor:default}
        #mo .df-sum.clean:hover{transform:none;box-shadow:none}
        #mo .df-sum.clean .k,#mo .df-sum.clean .v{color:var(--green)}
        #mo .df-t{background:var(--soft);border:1px solid var(--line);border-radius:12px;padding:10px 12px;position:relative}
        #mo .df-t .n{font-weight:800;font-size:13px;display:flex;align-items:center;gap:7px;color:var(--ink2)}
        #mo .df-t .n i{width:11px;height:11px;border-radius:3px;flex:none}
        #mo .df-t .q{font-size:26px;font-weight:800;line-height:1.1;margin-top:4px}
        #mo .df-t .q small{font-size:12px;color:var(--muted);font-weight:700;margin-left:3px}
        #mo .df-t .mb{height:7px;border-radius:4px;background:#e7ecf4;overflow:hidden;margin-top:6px}
        #mo .df-t .mb i{display:block;height:100%;border-radius:4px}
        #mo .df-t .p{font-size:12px;font-weight:700;color:var(--ink2);margin-top:5px}
        #mo .df-t.zero{cursor:default}
        #mo .df-t.zero:hover{transform:none;box-shadow:none}
        #mo .df-t.zero .q,#mo .df-t.zero .p{color:var(--green)}
        #mo .df-t.zero .df-more{display:none}
        #mo .df-t.top{background:#fff6ef;border-color:#f3c9a5}
        #mo .df-t .tag{position:absolute;top:8px;right:8px;font-size:10.5px;font-weight:800;background:#e0782f;color:#fff;border-radius:999px;padding:2px 8px}

        /* ===== SWITCHING PACKING CENTRAL ===== */
        #mo .swt{border-left:4px solid #6366f1}
        #mo .swt .sec-head{margin-bottom:10px}
        #mo .sw-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px}
        #mo .sw-t{border-radius:12px;padding:10px 12px;border:1px solid var(--line);background:var(--soft);cursor:pointer;transition:transform .12s,box-shadow .12s;position:relative}
        #mo .sw-t:hover{transform:translateY(-2px);box-shadow:var(--shadow)}
        #mo .sw-t .n{font-weight:800;font-size:13px;color:var(--ink2);display:flex;align-items:center;gap:7px}
        #mo .sw-t .n .ar{width:22px;height:22px;border-radius:7px;display:grid;place-items:center;font-size:13px;font-weight:900;flex:none}
        #mo .sw-t .q{font-size:26px;font-weight:800;line-height:1.1;margin-top:4px}
        #mo .sw-t .q small{font-size:12px;color:var(--muted);font-weight:700;margin-left:3px}
        #mo .sw-t .p{font-size:12px;font-weight:700;color:var(--ink2);margin-top:4px}
        #mo .sw-t.zero{cursor:default;opacity:.65} #mo .sw-t.zero:hover{transform:none;box-shadow:none}
        #mo .sw-t.zero .df-more{display:none}
        #mo .sw-t.in .ar{background:var(--green-lt);color:var(--green)} #mo .sw-t.in .q{color:var(--green)}
        #mo .sw-t.out .ar{background:var(--red-lt);color:var(--red)} #mo .sw-t.out .q{color:var(--red)}
        #mo .sw-t.mv .ar{background:var(--blue-lt);color:var(--blue)}
        #mo .sw-t.net{background:#f4f3ff;border-color:#dcd9fb;cursor:default} #mo .sw-t.net:hover{transform:none;box-shadow:none}
        #mo .sw-t.net .ar{background:#fff;color:#6366f1}
        #mo .sb{display:inline-block;font-size:11.5px;font-weight:800;border-radius:999px;padding:1px 8px;margin-right:3px}
        #mo .sb.up{background:var(--green-lt);color:var(--green)} #mo .sb.dn{background:var(--red-lt);color:var(--red)} #mo .sb.eq{background:var(--grey-lt);color:var(--ink2)}
        #mo .sw-flow{display:flex;gap:8px;flex-wrap:wrap;margin-top:10px;align-items:center;font-size:12.5px;font-weight:700;color:var(--ink2)}
        #mo .sw-flow:empty{display:none}
        #mo .sw-flow .fl{display:inline-flex;align-items:center;gap:6px;background:#fff;border:1px solid var(--line);border-radius:999px;padding:4px 11px;cursor:pointer;transition:border-color .12s,box-shadow .12s}
        #mo .sw-flow .fl:hover{border-color:#c7cdf5;box-shadow:0 2px 8px -4px rgba(31,42,68,.3)}
        #mo .sw-flow .fl b{color:var(--ink)} #mo .sw-flow .fl .qq{font-weight:800}
        #mo .sw-flow .fl.in .qq{color:var(--green)} #mo .sw-flow .fl.out .qq{color:var(--red)} #mo .sw-flow .fl.mv .qq{color:var(--blue)}
        #mo .sw-flow a{color:var(--blue);font-weight:800;text-decoration:none}
        /* modal detail switching (pakai modal yang sama dengan defect) */
        #dfModal .mdl.wide{width:min(1340px,100%)}
        #dfModal .arah{display:inline-block;font-size:11.5px;font-weight:800;border-radius:999px;padding:2px 9px;white-space:nowrap}
        #dfModal .arah.in{background:#e8f6ef;color:#2f9e6e} #dfModal .arah.out{background:#fcecec;color:#d9534f} #dfModal .arah.mv{background:#eef1fd;color:#4f6bdc}
        #dfModal table.swtab{table-layout:auto;font-size:12.5px}
        #dfModal .swtab th,#dfModal .swtab td{white-space:nowrap}
        #dfModal .swtab td.ell{white-space:normal;overflow-wrap:break-word;line-height:1.45}
        #dfModal .swtab td.one{white-space:normal;overflow-wrap:break-word;line-height:1.45}
        #dfModal .swtab td.one.nw{white-space:nowrap;overflow-wrap:normal}
        #dfModal .swtab td.b{font-weight:800}
        #dfModal .swtab td.wrap{white-space:normal;line-height:1.5}
        #dfModal .swtab .hl{background:#fff1c2;border-radius:4px;padding:1px 3px;color:#8a5a12;font-weight:800}
        #dfModal .swtab tr.grp th{top:0;height:26px;font-size:10.5px;letter-spacing:1px;text-transform:uppercase;text-align:center;padding:4px 8px;cursor:default}
        #dfModal .swtab thead tr:nth-child(2) th{top:26px}
        #dfModal .swtab th.gA{background:#fdeeee} #dfModal .swtab th.gT{background:#e8f6ef} #dfModal .swtab th.gB{background:#f5f7fb}

        /* modal detail defect */
        #dfModal{--ink:#1f2a44;--ink2:#4a5672;--muted:#8a94a8;--line:#e8ecf2;--soft:#f5f7fb;--blue:#4f6bdc;--blue-lt:#eef1fd;--red:#d9534f;--red-lt:#fcecec;
            position:fixed;inset:0;background:rgba(15,27,61,.45);display:none;align-items:center;justify-content:center;z-index:1060;padding:20px;
            font-family:"DM Sans",system-ui,Arial,sans-serif;color:var(--ink);font-size:14px}
        #dfModal.on{display:flex}
        #dfModal .mdl{background:#fff;border-radius:16px;width:min(1080px,100%);max-height:86vh;display:flex;flex-direction:column;box-shadow:0 24px 60px -20px rgba(15,27,61,.5);overflow:hidden}
        #dfModal .mdl-h{display:flex;align-items:center;gap:12px;padding:14px 18px;border-bottom:1px solid var(--line)}
        #dfModal .mdl-h>i{width:14px;height:14px;border-radius:4px;flex:none}
        #dfModal .mdl-h h3{margin:0;font-size:17px;font-weight:800}
        #dfModal .mdl-h .sub{font-size:12.5px;font-weight:600;color:var(--muted)}
        #dfModal .mdl-h .x{margin-left:auto;border:0;background:var(--soft);width:32px;height:32px;border-radius:8px;font-size:20px;cursor:pointer;color:var(--ink2)}
        #dfModal .mdl-h .x:hover{background:var(--red-lt);color:var(--red)}
        #dfModal .mdl-s{display:flex;gap:10px;padding:12px 18px 0;flex-wrap:wrap;align-items:center}
        #dfModal .mdl-s>span{background:var(--soft);border:1px solid var(--line);border-radius:10px;padding:7px 12px;font-size:12.5px;font-weight:700;color:var(--ink2)}
        #dfModal .mdl-s b{font-size:16px;color:var(--ink);margin-right:3px}
        #dfModal .mdl-b{padding:0 18px 18px;margin-top:12px;overflow:auto}
        #dfModal table{width:100%;border-collapse:separate;border-spacing:0;font-size:13px}
        #dfModal th{position:sticky;top:0;z-index:2;background:#f7f9fc;box-shadow:0 1px 0 var(--line);font-size:12px;font-weight:800;color:var(--ink2);padding:8px;text-align:left;white-space:nowrap;cursor:pointer;user-select:none}
        #dfModal th:hover{background:#eef2f8}
        #dfModal th.sorted{box-shadow:inset 0 -3px 0 #1f2a44}
        #dfModal td{white-space:nowrap;padding:7px 8px;border-bottom:1px solid var(--line);font-weight:600}
        #dfModal .r{text-align:right}
        #dfModal td.wc{white-space:normal;line-height:1.25}
        #dfModal td.wc small{display:block;font-size:11px;font-weight:700;color:var(--muted)}
        #dfModal td.q{font-weight:800;color:#c2611a;font-size:14px}
        #dfModal td.z{color:#c3cad6}
        #dfModal tfoot td{font-weight:800;background:#fff6ef;border-top:1.5px solid #f3c9a5}
        #dfModal .bar{display:inline-block;height:6px;border-radius:3px;vertical-align:middle;margin-left:8px}
        #dfModal .new{font-size:10.5px;font-weight:800;background:var(--blue-lt);color:var(--blue);border-radius:999px;padding:1px 7px;margin-left:6px}
        #dfModal .sarr{font-size:10px;opacity:.45;margin-left:3px}
        #dfModal .sarr.on{opacity:1;color:#0f1b3d}
        #dfModal .size-tag{display:inline-block;background:var(--blue-lt);color:var(--blue);border-radius:6px;padding:2px 8px;font-weight:800;font-size:12px}
        #dfModal .ppill,#mo .ppill{display:inline-flex;align-items:center;gap:6px;font-size:12px;font-weight:700;color:var(--ink2)}
        #dfModal .ppill i{width:9px;height:9px;border-radius:3px;display:inline-block}
        #dfModal .pager{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-top:12px;font-size:12.5px;font-weight:600;color:var(--ink2);flex-wrap:wrap}
        #dfModal .pager .pg{display:flex;gap:4px;align-items:center}
        #dfModal .pager button{min-width:34px;height:32px;padding:0 10px;border:1px solid var(--line);background:#fff;border-radius:8px;font-weight:700;font-size:12.5px;cursor:pointer;color:var(--ink2)}
        #dfModal .pager button:hover:not(:disabled){background:var(--blue-lt);border-color:#d5dcf7}
        #dfModal .pager button.on{background:var(--blue);border-color:var(--blue);color:#fff}
        #dfModal .pager button:disabled{opacity:.4;cursor:default}
        #dfModal .pager .dots{padding:0 4px;color:var(--muted)}

        @media(max-width:1300px){
            #mo .df-grid{grid-template-columns:repeat(3,minmax(0,1fr))}
            #mo .sw-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
            #mo .charts{grid-template-columns:1fr}
            #mo .kpis{grid-template-columns:repeat(3,1fr)}
            #mo .kpi.k4{grid-column:span 2}
            #mo .filters{grid-template-columns:1fr 1fr 1fr}
            #mo .help{grid-template-columns:1fr 1fr}
        }
        @media(max-width:767.98px){
            #mo .kpis,#mo .filters,#mo .help{grid-template-columns:1fr}
            #mo .kpi.k4{grid-column:auto}
            #mo .hb,#mo .axis{grid-template-columns:90px 1fr}
            #mo .hb .r,#mo .axis div:nth-child(3){display:none}
        }
        /* ===== Panduan (pola sama seperti Packing List) ===== */
        #moGuide,.sg-spot-l{--g-ink:#18212f;--g-muted:#667085;--g-line:#e4e9f0;--g-soft:#f5f8fc;--g-pri:#1d4ed8;--g-acc:#0ea5a4}
        #moGuide .modal-content{border:0;border-radius:18px;overflow:hidden;font-family:"Plus Jakarta Sans",Arial,sans-serif}
        #moGuide .sg-head{background:linear-gradient(120deg,#0b1f3f 0%,#1d4ed8 55%,#0ea5a4 100%);color:#fff;border:0}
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
        .sg-map-head .sg-map-wip{display:flex;gap:4px;padding:2px;margin-left:auto}
        .sg-map-head .sg-map-wip i{width:30px;height:14px}
        .sg-map-body{display:flex;flex-direction:column;gap:10px;margin-top:10px}
        .sg-map-up{height:20px;background:#fff;border:1px solid var(--g-line)}
        .sg-map-al{height:18px;background:#ffe4e8;border:1px solid #fecdd3}
        .sg-map-kp{display:grid;grid-template-columns:repeat(5,1fr);gap:5px;padding:2px}
        .sg-map-kp i{height:26px;border-radius:.3rem;background:#fff;border:1px solid var(--g-line);border-top:3px solid var(--c)}
        .sg-map-card{background:#fff;border:1px solid var(--g-line);border-radius:.45rem;padding:10px;display:flex;flex-direction:column;gap:10px}
        .sg-map-frow{display:flex;gap:8px;align-items:center}
        .sg-map-fl{display:flex;gap:5px;flex:1;padding:2px}
        .sg-map-fl i{flex:1;height:14px;border-radius:.25rem;border:1px solid #c5ccd6}
        .sg-map-ac{display:flex;gap:4px;padding:2px}
        .sg-map-ac i{width:18px;height:14px;border-radius:.25rem}
        .sg-map-tbw{position:relative}
        .sg-map-tb{display:grid;grid-template-columns:repeat(12,1fr) 22px;gap:3px;padding:2px}
        .sg-map-tb i{height:11px;border-radius:.15rem;background:var(--g-soft);border:1px solid var(--g-line)}
        .sg-map-tb i.th{background:#dbe5ff;border-color:#c3d3fb}
        .sg-map-tb i.q{background:#efe7ff;border-color:#ddd0fb}
        .sg-map-tb i.ab{background:#fff4e0;border-color:#f5d39b}
        .sg-map-abz{position:absolute;right:0;top:16px;bottom:0;width:26px}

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

        /* Panduan Monitoring Order: tombol di title bar + bagian peta khusus halaman ini */
        #mo .ph-guide{border:1px solid #ffffff55;background:#ffffff1f;color:#fff;border-radius:10px;padding:7px 14px;font-weight:600;font-size:13px;cursor:pointer;display:inline-flex;align-items:center;gap:7px;white-space:nowrap;position:relative;z-index:1}
        #mo .ph-guide:hover,#mo .ph-guide:focus-visible{background:#ffffff38;outline:none}
        .sg-map-head .sg-map-upd{display:flex;padding:2px;margin-left:auto}
        .sg-map-head .sg-map-upd i{width:80px;height:14px;border-radius:7px;background:#ffffff33}
        .sg-map-fr{display:flex;gap:8px;align-items:center}
        .sg-map-ch{display:grid;grid-template-columns:1.35fr 1fr;gap:8px}
        .sg-map-ch>div{background:#fff;border:1px solid var(--g-line);padding:8px;display:flex;flex-direction:column;gap:4px}
        .sg-map-ch .hb i{display:block;height:7px;border-radius:3px;background:#e8ecf2}
        .sg-map-ch .hb i b{display:block;height:100%;border-radius:3px}
        .sg-map-ch .hm{display:grid;grid-template-columns:repeat(8,1fr);gap:3px}
        .sg-map-ch .hm i{height:8px;border-radius:2px}
        .sg-map-tbar{display:flex;gap:5px;padding:2px;justify-content:flex-end}
        .sg-map-tbar i{width:44px;height:12px;border-radius:6px;background:var(--g-soft);border:1px solid var(--g-line)}
        .sg-heat-leg i{font-style:normal;font-size:11px;font-weight:700;padding:1px 7px;border-radius:5px;margin-right:4px}
    </style>
@endsection

@section('content')
<div id="mo">
    <div class="wrap">

        <div class="titlebar">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>
            <h1>Monitoring Order</h1>
            <div class="upd"><i></i> Data diperbarui: <span id="updTime"></span></div>
            <button type="button" class="ph-guide" id="moGuideBtn"><i class="fas fa-book-open"></i> Panduan</button>
        </div>

        {{-- NOTIF PO MENDEKATI SHIPMENT (data & tampilan sama dengan Master SO PPIC) --}}
        <a class="alert2 opt-a" id="alertBox" href="{{ route('master-so-new') }}" title="Buka Master Sales Order PPIC">
            <span class="ai"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9L1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/></svg></span>
            <span class="at"><b id="aN">0</b> PO mendekati tanggal shipment</span>
            <span class="asep"></span>
            <span class="at">Kurang <b id="aQ">0</b> pcs</span>
            <span class="aload">Memuat data PO mendekati tanggal shipment...</span>
            <span class="ticker"><span class="tk" id="aTk"></span></span>
            <span class="ago">Lihat detail ›</span>
        </a>

        {{-- FILTER --}}
        <div class="mcard">
            <div class="filters">
                <div class="fsel">
                    <label>Buyer</label>
                    <select class="select2bs4" id="buyer_filter" name="buyer_filter" style="width:100%"
                        onchange="get_monitoring_reff();get_monitoring_ws();get_monitoring_color();get_monitoring_size();">
                        <option value="">Pilih Buyer</option>
                        @foreach ($data_buyer as $databuyer)
                            <option value="{{ $databuyer->isi }}">{{ $databuyer->tampil }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="fsel">
                    <label>Reff / Style <span class="req">*</span></label>
                    <select class="select2bs4" id="reff_filter" name="reff_filter" style="width:100%"
                        onchange="get_monitoring_ws();get_monitoring_color();get_monitoring_size();"></select>
                </div>
                <div class="fsel">
                    <label>WS</label>
                    <select class="select2bs4" id="ws_filter" name="ws_filter" style="width:100%"
                        onchange="get_monitoring_color();get_monitoring_size();"></select>
                </div>
                <div class="fsel">
                    <label>Color</label>
                    <select class="select2bs4" id="color_filter" name="color_filter" style="width:100%"
                        onchange="get_monitoring_size();"></select>
                </div>
                <div class="fsel">
                    <label>Size</label>
                    <select class="select2bs4" id="size_filter" name="size_filter" style="width:100%"></select>
                </div>
                <div class="btns">
                    <button type="button" class="mbtn mbtn-blue" onclick="dataTableReload()">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>Tampilkan
                    </button>
                    <button type="button" class="mbtn mbtn-grey" onclick="doReset()" title="Kosongkan filter">↺ Reset</button>
                    <button type="button" class="mbtn mbtn-green" id="btnExport" onclick="export_excel()" disabled>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 3v12m0 0-4-4m4 4 4-4M4 21h16"/></svg>Export Excel
                    </button>
                </div>
            </div>
            <div class="fmsg" id="fmsg"></div>
        </div>

        {{-- TAMPILAN AWAL --}}
        <div class="mcard" id="emptyState">
            <div class="empty-box">
                <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#6b7280" stroke-width="2.4" stroke-linecap="round"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m20 20-4.5-4.5"/></svg>
                <div class="eb-t">Belum ada data ditampilkan</div>
                <div class="eb-s">Pilih <b>Buyer</b> dan <b>Reff / Style</b>, lalu klik <b>Tampilkan</b>.</div>
            </div>
        </div>

        <div id="result" hidden>
            {{-- KPI --}}
            <div class="kpis" id="kpis"></div>

            {{-- CHARTS --}}
            <div class="charts">
                <div class="mcard" id="chartBar">
                    <div class="sec-head">
                        <h2>Output vs Qty PO per Proses</h2>
                        <span class="tgt-leg"><i></i> Garis ungu = target Qty PO</span>
                    </div>
                    <div class="hbar" id="hbar"></div>
                    <div class="axis"><div></div><div id="axis"></div><div></div></div>
                    <div class="sin-note"><span class="nfo">i</span> <span><b>Sewing In</b> baru tercatat di <b>Line 1–6</b>. Line lain belum pakai sistem ini, jadi angkanya bisa lebih kecil dari Sewing.</span></div>
                </div>
                <div class="mcard" id="chartHeat">
                    <div class="sec-head">
                        <h2>Peta Progres per Size</h2>
                        <div class="scale" title="Persentase output terhadap Qty PO">
                            <i style="background:#fde3e3;color:#9b2c2c">&lt; 40%</i>
                            <i style="background:#fdf1cc;color:#8a5a12">40–79%</i>
                            <i style="background:#e0ebfd;color:#2f4f8f">80–99%</i>
                            <i style="background:#d4f3df;color:#1f6b3d">100%</i>
                        </div>
                    </div>
                    <div class="heat-wrap"><table class="heat" id="heat"></table></div>
                </div>
            </div>

            {{-- DEFECT PER BAGIAN --}}
            <div class="mcard defect" id="dfCard">
                <div class="sec-head">
                    <h2>Defect per Bagian <span class="sub">pcs defect yang masih ada &amp; perlu diperbaiki · klik kotak untuk lihat detail</span></h2>
                    <span class="df-upd" id="dfUpd"></span>
                </div>
                <div class="df-proc"><span class="pl">Ditemukan di proses:</span><div class="seg" id="dfProcSeg"></div></div>
                <div class="df-grid" id="dfGrid"></div>
            </div>

            {{-- SWITCHING PACKING CENTRAL --}}
            <div class="mcard swt" id="swtCard">
                <div class="sec-head">
                    <h2>Switching Packing Central <span class="sub">barang jadi yang dipindah antar PO / WS · klik kotak untuk lihat detail</span></h2>
                    <span class="tgt-leg" id="swtUpd"></span>
                </div>
                <div class="sw-grid" id="swtTiles"></div>
                <div class="sw-flow" id="swtFlow"></div>
            </div>

            {{-- TABLE --}}
            <div class="mcard">
                <div class="sec-head">
                    <h2>Detail per Color &amp; Size <span class="sub" id="rowCount"></span></h2>
                    <div class="tbar" id="tblBar">
                        <div class="seg" id="mode">
                            <button type="button" class="on" data-m="ringkas">Tampilan Ringkas</button>
                            <button type="button" data-m="lengkap">Tampilan Lengkap (Qty · Blc · Reject)</button>
                        </div>
                        <div class="seg" id="balF">
                            <button type="button" class="on" data-f="all">Semua <em id="cntAll"></em></button>
                            <button type="button" data-f="diff">⚠ Ada selisih <em id="cntDiff" class="cd"></em></button>
                            <button type="button" data-f="ok">✔ Sudah pas PO <em id="cntOk" class="co"></em></button>
                        </div>
                        <div class="fsel fsel-stage"><select id="balStage" style="width:100%"></select></div>
                        <input class="search" id="q" placeholder="🔍 Cari size / color / WS…">
                    </div>
                </div>
                <div class="twrap"><table class="dt" id="dt"></table></div>
                <div class="help">
                    <div><b>Qty</b>Jumlah pcs yang sudah selesai di proses tersebut.</div>
                    <div><b>Blc (Balance)</b>Qty − Qty PO. <span style="color:var(--red)">Minus = masih kurang</span>, <span style="color:var(--green)">0 = sudah pas PO</span>.</div>
                    <div><b>Reject</b>Jumlah pcs reject di Sewing, Finishing Proses dan QC Finishing.</div>
                    <div><b>Bar kecil di sel</b>Progres size tersebut terhadap Qty PO-nya (warna mengikuti status).</div>
                    <div><b>Sewing In <span class="nfo">i</span></b>Qty set yang masuk ke line sewing. Baru tercatat di <b>Line 1–6</b>, line lain menyusul.</div>
                    <div><b>Defect</b>Pcs yang masih perlu diperbaiki di bagian Sewing, Mending, Spot Cleaning atau Painting, dari semua proses tempat defect ditemukan. <span style="color:var(--green)">0 = bersih</span>.</div>
                </div>
            </div>
        </div>

    </div>
</div>

{{-- Modal detail defect --}}
<div id="dfModal" onclick="if(event.target===this)closeDf()">
    <div class="mdl" role="dialog" aria-modal="true">
        <div class="mdl-h"><i id="mdIc"></i><div><h3 id="mdT"></h3><div class="sub" id="mdSub"></div></div><button type="button" class="x" onclick="closeDf()" title="Tutup">×</button></div>
        <div class="mdl-s" id="mdS"></div>
        <div class="mdl-b" id="mdB"></div>
    </div>
</div>

{{-- Panduan halaman (pola sama seperti Master SO PPIC) --}}
<div class="modal fade" id="moGuide" tabindex="-1" aria-labelledby="moGuideTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header sg-head">
                <div>
                    <small class="text-uppercase fw-bold" style="letter-spacing:.6px;opacity:.75">Panduan</small>
                    <h5 class="modal-title fw-bold" id="moGuideTitle">Monitoring Order</h5>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body sg">
                <nav class="sg-nav">
                    <a href="#sg-peta">Peta halaman</a><a href="#sg-alur">Alur singkat</a><a href="#sg-notif">PO mendekati shipment</a>
                    <a href="#sg-filter">Filter</a><a href="#sg-tombol">Tampilkan, Reset &amp; Export</a><a href="#sg-kpi">Kartu ringkasan</a>
                    <a href="#sg-bar">Output vs Qty PO</a><a href="#sg-heat">Peta progres per size</a><a href="#sg-tabel">Tabel detail</a><a href="#sg-tips">Tips &amp; FAQ</a>
                </nav>

                <section id="sg-peta">
                    <h6><span>Peta halaman</span> <button type="button" class="sg-show pri" data-tour="0"><i class="fa fa-play"></i> Mulai tur</button></h6>
                    <p class="sg-note">Klik <b>nomor</b> untuk membaca penjelasannya, atau klik <b>kotaknya</b> untuk melihat langsung di halaman. Bagian 6–9 baru muncul setelah klik <b>Tampilkan</b>.</p>
                    <div class="sg-map">
                        <div class="sg-map-head">
                            <b>Monitoring Order</b>
                            <div class="sg-map-upd"><i></i></div>
                            <div class="sg-map-z" data-spot="#moGuideBtn"><a href="#sg-peta" class="sg-map-n tip-l" aria-label="Tombol Panduan">1<span class="sg-map-tip" role="tooltip"><b>Panduan</b>Membuka halaman bantuan ini kapan saja.<small>Klik kotak untuk melihat di halaman</small></span></a><i></i></div>
                        </div>
                        <div class="sg-map-body">
                            <div class="sg-map-z sg-map-al" data-spot="#alertBox"><a href="#sg-notif" class="sg-map-n" aria-label="PO mendekati shipment">2<span class="sg-map-tip" role="tooltip"><b>PO mendekati tanggal shipment</b>Sama dengan di Master SO PPIC. Klik untuk membuka Master SO PPIC.<small>Klik nomor untuk penjelasan lengkap</small></span></a></div>
                            <div class="sg-map-card">
                                <div class="sg-map-fr">
                                    <div class="sg-map-z sg-map-fl" data-spot="#mo .filters"><a href="#sg-filter" class="sg-map-n" aria-label="Filter">3<span class="sg-map-tip" role="tooltip"><b>Filter</b>Buyer, Reff / Style (wajib), WS, Color, Size.<small>Klik nomor untuk penjelasan lengkap</small></span></a><i></i><i></i><i></i><i></i><i></i></div>
                                    <div class="sg-map-z sg-map-ac" data-spot="#mo .btns"><a href="#sg-tombol" class="sg-map-n tip-l" aria-label="Tombol">4<span class="sg-map-tip" role="tooltip"><b>Tampilkan, Reset &amp; Export</b>Tampilkan data, kosongkan filter, atau unduh Excel.<small>Klik nomor untuk penjelasan lengkap</small></span></a><i style="background:#4f6bdc"></i><i style="background:#e2e8f0"></i><i style="background:#2f9e6e"></i></div>
                                </div>
                            </div>
                            <div class="sg-map-z sg-map-kp" data-spot="#kpis"><a href="#sg-kpi" class="sg-map-n" aria-label="Kartu ringkasan">5<span class="sg-map-tip" role="tooltip"><b>Kartu ringkasan</b>Qty PO, Sudah Packing, Sudah Shipment, Belum Dikirim, Total Reject.<small>Klik nomor untuk penjelasan lengkap</small></span></a>
                                <i style="--c:#4f6bdc"></i><i style="--c:#2a9d8f"></i><i style="--c:#8b6fd6"></i><i style="--c:#cf8f2e"></i><i style="--c:#d9534f"></i>
                            </div>
                            <div class="sg-map-ch">
                                <div class="sg-map-z hb" data-spot="#chartBar"><a href="#sg-bar" class="sg-map-n" aria-label="Output vs Qty PO">6<span class="sg-map-tip" role="tooltip"><b>Output vs Qty PO per Proses</b>Total output tiap proses dibanding Qty PO.<small>Klik nomor untuk penjelasan lengkap</small></span></a>
                                    <i><b style="width:100%;background:#f2a96f"></b></i><i><b style="width:90%;background:#94a4ef"></b></i><i><b style="width:85%;background:#e8c766"></b></i><i><b style="width:70%;background:#76cbbd"></b></i><i><b style="width:45%;background:#b5a0e4"></b></i>
                                </div>
                                <div class="sg-map-z" data-spot="#chartHeat"><a href="#sg-heat" class="sg-map-n tip-l" aria-label="Peta progres per size">7<span class="sg-map-tip" role="tooltip"><b>Peta Progres per Size</b>Persen output tiap size per proses, berwarna sesuai progres.<small>Klik nomor untuk penjelasan lengkap</small></span></a>
                                    <div class="hm"><i style="background:#d4f3df"></i><i style="background:#d4f3df"></i><i style="background:#e0ebfd"></i><i style="background:#e0ebfd"></i><i style="background:#e0ebfd"></i><i style="background:#fdf1cc"></i><i style="background:#fdf1cc"></i><i style="background:#fde3e3"></i>
                                        <i style="background:#d4f3df"></i><i style="background:#e0ebfd"></i><i style="background:#e0ebfd"></i><i style="background:#fdf1cc"></i><i style="background:#fdf1cc"></i><i style="background:#fde3e3"></i><i style="background:#fde3e3"></i><i style="background:#fde3e3"></i></div>
                                </div>
                            </div>
                            <div class="sg-map-card">
                                <div class="sg-map-z sg-map-tbar" data-spot="#tblBar"><a href="#sg-tabel" class="sg-map-n" aria-label="Pilihan tabel">8<span class="sg-map-tip" role="tooltip"><b>Pilihan tabel</b>Ringkas / Lengkap, saring selisih, pilih proses, cari.<small>Klik nomor untuk penjelasan lengkap</small></span></a><i></i><i></i><i></i><i></i></div>
                                <div class="sg-map-z sg-map-tb" data-spot="#mo .twrap"><a href="#sg-tabel" class="sg-map-n" aria-label="Tabel">9<span class="sg-map-tip" role="tooltip"><b>Tabel detail</b>Satu baris per WS, color, size, dan tgl shipment.<small>Klik nomor untuk penjelasan lengkap</small></span></a>
                                    <i class="th"></i><i class="th"></i><i class="th"></i><i class="th"></i><i class="th"></i><i class="th q"></i><i class="th q"></i><i class="th q"></i><i class="th q"></i><i class="th q"></i><i class="th q"></i><i class="th"></i><i class="th"></i>
                                    <i></i><i></i><i></i><i></i><i></i><i class="q"></i><i class="q"></i><i class="q"></i><i class="q"></i><i class="q"></i><i class="q"></i><i></i><i></i>
                                    <i></i><i></i><i></i><i></i><i></i><i class="q"></i><i class="q"></i><i class="q"></i><i class="q"></i><i class="q"></i><i class="q"></i><i></i><i></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <section id="sg-alur">
                    <h6>Alur singkat</h6>
                    <div class="sg-flow">
                        <div><b>Pilih Buyer</b><span>pilihan Reff ikut menyesuaikan</span></div><i>→</i>
                        <div><b>Pilih Reff / Style</b><span>wajib; WS, Color, Size opsional</span></div><i>→</i>
                        <div><b>Tampilkan</b><span>ringkasan, grafik, dan tabel</span></div><i>→</i>
                        <div class="ok"><b>Cek selisih</b><span>proses mana yang masih kurang</span></div>
                    </div>
                    <ul>
                        <li>Urutan proses: Cutting → Loading → Sewing In → Sewing → (Finishing Proses) → QC Finishing → Packing → Packing Scan → Shipment.</li>
                        <li><b>Finishing Proses</b> hanya muncul kalau order tersebut memang punya data finishing proses.</li>
                    </ul>
                </section>

                <section id="sg-notif">
                    <h6><span>PO mendekati tanggal shipment</span> <button type="button" class="sg-show" data-spot="#alertBox"><i class="fa fa-crosshairs"></i> Tunjukkan di halaman</button></h6>
                    <ul>
                        <li>Data dan aturannya <b>sama dengan Master SO PPIC</b>: PO <b>Open</b> dengan tgl shipment <b>7 hari lagi atau kurang</b> (termasuk yang sudah lewat) dan <b>Packing Out</b> masih kurang dari Qty PO.</li>
                        <li>Tidak ikut filter halaman ini, selalu dari semua data.</li>
                        <li>Klik kotaknya atau <b>Lihat detail</b> untuk membuka <b>Master SO PPIC</b>.</li>
                        <li>Kotak ini tidak muncul kalau tidak ada PO yang memenuhi syarat.</li>
                    </ul>
                </section>

                <section id="sg-filter">
                    <h6><span>Filter</span> <button type="button" class="sg-show" data-spot="#mo .filters"><i class="fa fa-crosshairs"></i> Tunjukkan di halaman</button></h6>
                    <table class="table table-sm sg-t">
                        <tr><td><b>Buyer</b></td><td>Pilih buyer dulu; pilihan Reff / Style akan diisi sesuai buyer.</td></tr>
                        <tr><td><b>Reff / Style</b> <span style="color:#e11d48">*</span></td><td>Wajib diisi sebelum klik Tampilkan.</td></tr>
                        <tr><td><b>WS / Color / Size</b></td><td>Opsional untuk mempersempit data. Pilihannya ikut menyesuaikan filter di sebelah kirinya. Kosongkan untuk melihat semua.</td></tr>
                        <tr><td><b>Kotak biru muda</b></td><td>Menandakan filter tersebut sudah terisi.</td></tr>
                    </table>
                </section>

                <section id="sg-tombol">
                    <h6><span>Tampilkan, Reset &amp; Export</span> <button type="button" class="sg-show" data-spot="#mo .btns"><i class="fa fa-crosshairs"></i> Tunjukkan di halaman</button></h6>
                    <table class="table table-sm sg-t">
                        <tr><td><b style="color:#4f6bdc">Tampilkan</b></td><td>Memuat data sesuai filter. Jam di <b>Data diperbarui</b> ikut berubah.</td></tr>
                        <tr><td><b>↺ Reset</b></td><td>Mengosongkan semua filter dan menyembunyikan hasil.</td></tr>
                        <tr><td><b style="color:#2f9e6e">Export Excel</b></td><td>Aktif setelah Tampilkan. Mengunduh data sesuai filter terakhir yang ditampilkan, lengkap dengan Blc dan Reject per proses.</td></tr>
                    </table>
                </section>

                <section id="sg-kpi">
                    <h6><span>Kartu ringkasan</span> <button type="button" class="sg-show" data-spot="#kpis"><i class="fa fa-crosshairs"></i> Tunjukkan di halaman</button></h6>
                    <table class="table table-sm sg-t">
                        <tr><td><span class="sg-dot" style="background:#4f6bdc"></span><b>Qty PO</b></td><td>Total Qty PO, beserta jumlah WS, color, dan size.</td></tr>
                        <tr><td><span class="sg-dot" style="background:#2a9d8f"></span><b>Sudah Packing</b></td><td>Total output Packing dan persennya dari Qty PO.</td></tr>
                        <tr><td><span class="sg-dot" style="background:#8b6fd6"></span><b>Sudah Shipment</b></td><td>Total yang sudah dikirim dan persennya dari Qty PO.</td></tr>
                        <tr><td><span class="sg-dot" style="background:#cf8f2e"></span><b>Belum Dikirim</b></td><td>Qty PO dikurangi Sudah Shipment.</td></tr>
                        <tr><td><span class="sg-dot" style="background:#d9534f"></span><b>Total Reject</b></td><td>Jumlah reject Sewing, Finishing Proses, dan QC Finishing.</td></tr>
                    </table>
                    <ul class="mt-2"><li>Kartu menghitung semua data hasil Tampilkan, tidak ikut pencarian / saringan di tabel.</li></ul>
                </section>

                <section id="sg-bar">
                    <h6><span>Output vs Qty PO per Proses</span> <button type="button" class="sg-show" data-spot="#chartBar"><i class="fa fa-crosshairs"></i> Tunjukkan di halaman</button></h6>
                    <ul>
                        <li>Satu batang per proses: panjang batang = output proses dibanding Qty PO.</li>
                        <li><b>Garis ungu</b> di ujung kanan = target Qty PO (100%).</li>
                        <li>Kolom kanan: <span style="color:#d9534f;font-weight:700">▼ -angka</span> = masih kurang dari Qty PO, <span style="color:#2f9e6e;font-weight:700">✔ sesuai PO</span> = sudah memenuhi.</li>
                    </ul>
                </section>

                <section id="sg-heat">
                    <h6><span>Peta Progres per Size</span> <button type="button" class="sg-show" data-spot="#chartHeat"><i class="fa fa-crosshairs"></i> Tunjukkan di halaman</button></h6>
                    <ul>
                        <li>Satu baris per size (dan color / WS / tgl shipment kalau lebih dari satu). Angka di sel = persen output proses itu terhadap Qty PO size tersebut.</li>
                        <li>Arahkan kursor ke sel untuk melihat qty aslinya. Tanda <b>–</b> berarti belum ada output.</li>
                        <li class="sg-heat-leg">Warna: <i style="background:#fde3e3;color:#9b2c2c">&lt; 40%</i><i style="background:#fdf1cc;color:#8a5a12">40–79%</i><i style="background:#e0ebfd;color:#2f4f8f">80–99%</i><i style="background:#d4f3df;color:#1f6b3d">100%</i></li>
                        <li>Judul kolom tetap terlihat saat peta di-scroll ke bawah.</li>
                    </ul>
                </section>

                <section id="sg-tabel">
                    <h6><span>Tabel detail</span> <button type="button" class="sg-show" data-spot="#mo .twrap"><i class="fa fa-crosshairs"></i> Tunjukkan di halaman</button></h6>
                    <table class="table table-sm sg-t">
                        <tr><td><b>Status</b></td><td><span class="so-tag so-open" style="font-size:11px;padding:1px 8px;border-radius:99px;background:#e8f6ef;color:#2f9e6e;font-weight:800">Open Order</span> / <span style="font-size:11px;padding:1px 8px;border-radius:99px;background:#fde2e2;color:#dc2626;font-weight:800">Close Order</span>, dari status order WS di costing (sama dengan Proses Output).</td></tr>
                        <tr><td><b>Tampilan Ringkas</b></td><td>Satu kolom per proses: qty, bar kecil progres, dan selisih (<span style="color:#d9534f">minus</span> = kurang, <span style="color:#2f9e6e">✔ pas</span> = sudah memenuhi).</td></tr>
                        <tr><td><b>Tampilan Lengkap</b></td><td>Per proses dipecah jadi <b>Qty</b>, <b>Blc</b>, dan <b>Reject</b> (Sewing, Finishing Proses, QC Finishing). Ada kolom Buyer.</td></tr>
                        <tr><td><b>Blc (Balance)</b></td><td>Qty − Qty PO. Minus = masih kurang, 0 / plus = sudah memenuhi.</td></tr>
                        <tr><td><b>Semua / Ada selisih / Sudah pas PO</b></td><td>Menyaring baris. Angka di tombol = jumlah barisnya.</td></tr>
                        <tr><td><b>di semua proses / di proses …</b></td><td>Selisih dicek di semua proses, atau hanya di satu proses yang dipilih.</td></tr>
                        <tr><td><b>Cari</b></td><td>Mencari size, color, WS, atau style.</td></tr>
                        <tr><td><b>Urutkan</b></td><td>Klik judul kolom: terbesar → terkecil, klik lagi terkecil → terbesar, klik ketiga kembali ke urutan awal.</td></tr>
                        <tr><td><b>Kolom kiri tetap</b></td><td>Status sampai Qty PO tetap terlihat saat tabel digeser ke kanan; baris TOTAL tetap di bawah.</td></tr>
                    </table>
                </section>

                <section id="sg-tips">
                    <h6>Tips &amp; FAQ</h6>
                    <dl class="sg-faq mb-0">
                        <dt>Pilihan Reff / Style kosong?</dt>
                        <dd>Pilih Buyer dulu. Hanya order dengan SO mulai Mei 2024 yang berstatus CONFIRM yang muncul.</dd>
                        <dt>Pilihan WS / Color / Size tidak berubah?</dt>
                        <dd>Pilihannya mengikuti filter di sebelah kirinya. Ubah Reff / WS / Color dulu, pilihan berikutnya akan dimuat ulang.</dd>
                        <dt>Kolom Finishing Proses tidak ada?</dt>
                        <dd>Order tersebut tidak punya data finishing proses, jadi kolomnya disembunyikan.</dd>
                        <dt>Total di tabel beda dengan kartu ringkasan?</dt>
                        <dd>Total tabel mengikuti pencarian dan saringan di tabel, sedangkan kartu selalu dari semua data hasil Tampilkan.</dd>
                    </dl>
                </section>
            </div>
        </div>
    </div>
</div>
@endsection

@section('custom-script')
    <script src="{{ asset('plugins/select2/js/select2.full.min.js') }}"></script>
    <script src="{{ asset('plugins/export_excel_js/exceljs.min.js') }}"></script>
    <script>
        // Select2 Autofocus
        $(document).on('select2:open', () => {
            const sf = document.querySelector('.select2-container--open .select2-search__field');
            if (sf) sf.focus();
        });

        $('.select2bs4').select2({
            theme: 'bootstrap4'
        });

        // filter "di proses" (tabel detail), tanpa kotak cari
        $('#balStage').select2({
            theme: 'bootstrap4',
            minimumResultsForSearch: Infinity,
            width: '100%'
        });

        /* =========================================================
         * Konfigurasi proses (urutan = alur produksi)
         * hex = warna tampilan, xl = warna header Excel (sama dgn sistem lama)
         * ========================================================= */
        const STAGES_ALL = [
            {k:'cut',  n:'Cutting',          short:'CUT',  hex:'#f2a96f', xl:'FF9130', q:'final_cut',                 b:'blc_cut'},
            {k:'load', n:'Loading',          short:'LOAD', hex:'#94a4ef', xl:'87A2FF', q:'final_loading',             b:'blc_loading'},
            {k:'sin',  n:'Sewing In',        short:'SEW.IN', hex:'#7cc6de', xl:'7CC6DE', q:'final_sewing_in',         b:'blc_sewing_in',
                note:'Sistem Sewing In baru jalan di Line 1–6. Order yang dijahit di line lain belum tercatat, jadi angkanya bisa lebih kecil dari Sewing.'},
            {k:'sew',  n:'Sewing',           short:'SEW',  hex:'#e8c766', xl:'FFF574', q:'final_output_rfts',         b:'blc_output_rfts',         rj:'rsew', rjf:'qty_reject_sewing'},
            {k:'fin',  n:'Finishing Proses', short:'FIN',  hex:'#ee9f92', xl:'FFB4A2', q:'final_output_fns_proses',   b:'blc_output_fns_proses',   rj:'rfin', rjf:'qty_reject_fns_proses', optional:true},
            {k:'qc',   n:'QC Finishing',     short:'QCF',  hex:'#76cbbd', xl:'96E5D1', q:'final_output_finishing',    b:'blc_output_finishing',    rj:'rqc',  rjf:'qty_reject_qc_finishing'},
            {k:'pack', n:'Packing',          short:'PACK', hex:'#84cf9f', xl:'7CF7BA', q:'final_output_rfts_packing', b:'blc_output_rfts_packing'},
            {k:'scan', n:'Packing Scan',     short:'SCAN', hex:'#acca76', xl:'77B254', q:'final_qty_scan',            b:'blc_qty_scan'},
            {k:'ship', n:'Shipment',         short:'SHIP', hex:'#b5a0e4', xl:'A19AD3', q:'final_qty_fg',              b:'blc_qty_fg'},
        ];

        /* ---------- helper ---------- */
        const num = v => Number(v) || 0;
        const NB = s => s.note ? ` <span class="nfo" title="${s.note}">i</span>` : ''; // tanda info kecil (Sewing In)
        const fmt = v => num(v).toLocaleString('id-ID');
        const pct = (a, b) => b ? a / b * 100 : 0;
        const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
        const tint = (hex, a) => {
            const n = parseInt(hex.slice(1), 16), r = n >> 16, g = (n >> 8) & 255, b = n & 255, m = c => Math.round(c * a + 255 * (1 - a));
            return `rgb(${m(r)},${m(g)},${m(b)})`;
        };
        const APP = ['XS', 'S', 'M', 'L', 'XL', 'XXL', '3XL'];
        const sizeKey = s => {
            s = String(s || '');
            if (APP.includes(s)) return ['~', APP.indexOf(s)];
            const m = s.match(/^([A-Z]+)(\d+)$/);
            return m ? [m[1], +m[2]] : [s, 0];
        };
        const MON = {jan:1,feb:2,mar:3,apr:4,may:5,mei:5,jun:6,jul:7,aug:8,agu:8,agt:8,sep:9,oct:10,okt:10,nov:11,dec:12,des:12};
        // tanggal (dd-mm-yyyy / dd-Mon-yyyy / yyyy-mm-dd) -> yyyy-mm-dd untuk sorting
        function toIso(s) {
            s = String(s || '').trim();
            let m = s.match(/^(\d{4})-(\d{2})-(\d{2})/);
            if (m) return m[1] + '-' + m[2] + '-' + m[3];
            m = s.match(/^(\d{1,2})[-\/ ]([A-Za-z]{3,})[-\/ ](\d{4})$/);
            if (m && MON[m[2].slice(0, 3).toLowerCase()]) return m[3] + '-' + String(MON[m[2].slice(0, 3).toLowerCase()]).padStart(2, '0') + '-' + m[1].padStart(2, '0');
            m = s.match(/^(\d{1,2})[-\/](\d{1,2})[-\/](\d{4})$/);
            if (m) return m[3] + '-' + m[2].padStart(2, '0') + '-' + m[1].padStart(2, '0');
            return s;
        }

        function status(p, q) {
            if (!q) return {col: '#94a3b8'};
            if (p >= 100) return {col: '#4cc27a'};
            if (p >= 80) return {col: '#6b93e8'};
            if (p >= 40) return {col: '#efb054'};
            return {col: '#ee8080'};
        }

        let RAW = [], DATA = [], STAGES = STAGES_ALL.filter(s => !s.optional), applied = null;
        let mode = 'ringkas', balF = 'all', balStage = '', sortKey = null, sortDir = null;

        function setMsg(cls, html) {
            const m = document.getElementById('fmsg');
            m.className = 'fmsg ' + cls;
            m.innerHTML = html;
        }

        function stampTime() {
            document.getElementById('updTime').textContent = new Date().toLocaleString('id-ID', {day:'2-digit', month:'short', year:'numeric', hour:'2-digit', minute:'2-digit'});
        }

        function markFilled() {
            $('#mo .fsel select').each(function() {
                $(this).closest('.fsel').toggleClass('has', !!$(this).val());
            });
        }
        $('#mo .fsel select').on('change', markFilled);

        /* ---------- filter berantai (sama seperti sebelumnya) ---------- */
        function get_monitoring_reff() {
            $.ajax({
                type: "GET",
                url: '{{ route('get_ppic_monitoring_order_reff') }}',
                data: {buyer: $("#buyer_filter").val()},
                success: function(html) {
                    if (html != "") $("#reff_filter").html(html);
                    markFilled();
                },
                error: function(xhr, status, error) {
                    console.error("AJAX Error: ", status, error);
                }
            });
        }

        function get_monitoring_ws() {
            $.ajax({
                type: "GET",
                url: '{{ route('get_ppic_monitoring_order_ws') }}',
                data: {buyer: $("#buyer_filter").val(), reff: $("#reff_filter").val()},
                success: function(html) {
                    if (html != "") $("#ws_filter").html(html);
                    markFilled();
                },
                error: function(xhr, status, error) {
                    console.error("AJAX Error: ", status, error);
                }
            });
        }

        function get_monitoring_color() {
            $.ajax({
                type: "GET",
                url: '{{ route('get_ppic_monitoring_order_color') }}',
                data: {buyer: $("#buyer_filter").val(), reff: $("#reff_filter").val(), ws: $("#ws_filter").val()},
                success: function(html) {
                    if (html != "") $("#color_filter").html(html);
                    markFilled();
                },
                error: function(xhr, status, error) {
                    console.error("AJAX Error: ", status, error);
                }
            });
        }

        function get_monitoring_size() {
            $.ajax({
                type: "GET",
                url: '{{ route('get_ppic_monitoring_order_size') }}',
                data: {buyer: $("#buyer_filter").val(), reff: $("#reff_filter").val(), ws: $("#ws_filter").val(), color: $("#color_filter").val()},
                success: function(html) {
                    if (html != "") $("#size_filter").html(html);
                    markFilled();
                },
                error: function(xhr, status, error) {
                    console.error("AJAX Error: ", status, error);
                }
            });
        }

        function getFilters() {
            return {
                buyer_filter: $('#buyer_filter').val() || '',
                reff_filter: $('#reff_filter').val() || '',
                ws_filter: $('#ws_filter').val() || '',
                color_filter: $('#color_filter').val() || '',
                size_filter: $('#size_filter').val() || ''
            };
        }

        /* =========================================================
         * TAMPILKAN
         * ========================================================= */
        function dataTableReload() {
            const f = getFilters();
            if (!f.reff_filter) {
                setMsg('err', '⚠ Pilih <b>Buyer</b> dan <b>Reff / Style</b> terlebih dahulu.');
                return;
            }
            setMsg('', '');

            Swal.fire({
                title: 'Memuat data...',
                didOpen: () => Swal.showLoading(),
                allowOutsideClick: false
            });

            $.ajax({
                type: "GET",
                url: '{{ route('show_lap_monitoring_order') }}',
                data: f,
                success: function(res) {
                    Swal.close();
                    RAW = Array.isArray(res) ? res : (res.data || []);
                    applied = f;
                    showResult();
                },
                error: function(xhr, status, error) {
                    Swal.fire({icon: 'error', title: 'Gagal memuat data', text: error || status});
                }
            });
        }

        function mapRow(d) {
            const r = {
                buyer: esc(d.buyer), ws: esc(d.ws), reff: esc(d.reff_no), color: esc(d.color), size: esc(d.size),
                status: d.status_order === 'Close Order' ? 'Close Order' : 'Open Order', tgl: esc(d.tgl_shipment_fix), tglIso: toIso(d.tgl_shipment_fix), po: num(d.qty_po), b: {}
            };
            STAGES_ALL.forEach(s => {
                r[s.k] = num(d[s.q]);
                r.b[s.k] = (d[s.b] === undefined || d[s.b] === null) ? r[s.k] - r.po : num(d[s.b]);
                if (s.rj) r[s.rj] = num(d[s.rjf]);
            });
            r.rjAll = STAGES.reduce((a, s) => a + (s.rj ? r[s.rj] : 0), 0);
            DF_PARTS.forEach(p => r[p.k] = 0);
            r.dfAll = 0;
            return r;
        }

        function showResult() {
            // Finishing Proses hanya tampil jika ada data finishing proses
            const showFns = RAW.reduce((a, d) => a + num(d.final_output_fns_proses_trigger), 0) > 0;
            STAGES = STAGES_ALL.filter(s => !s.optional || showFns);
            DATA = RAW.map(mapRow);

            // reset kontrol tabel
            mode = 'ringkas'; balF = 'all'; balStage = ''; sortKey = null; sortDir = null;
            document.getElementById('q').value = '';
            document.querySelectorAll('#mode button').forEach(x => x.classList.toggle('on', x.dataset.m === 'ringkas'));
            document.querySelectorAll('#balF button').forEach(x => x.classList.toggle('on', x.dataset.f === 'all'));
            document.getElementById('balStage').innerHTML = '<option value="">di semua proses</option>' +
                STAGES.map(s => `<option value="${s.k}">di proses ${s.n}${s.note ? ' (Line 1–6)' : ''}</option>`).join('');
            $('#balStage').val('').trigger('change.select2');
            markFilled();

            document.getElementById('emptyState').hidden = true;
            document.getElementById('result').hidden = false;
            document.getElementById('btnExport').disabled = false;
            stampTime();

            const t = totals(DATA);
            renderKpi(t, DATA);
            renderBars(t);
            renderHeat(DATA);
            renderTable();
            loadDefect(applied);
            loadSwitch(applied);
            autoTour();
        }

        function doReset() {
            applied = null;
            RAW = []; DATA = [];
            $('#ws_filter,#color_filter,#size_filter,#reff_filter').html('');
            $('#buyer_filter').val('').trigger('change');
            document.getElementById('emptyState').hidden = false;
            document.getElementById('result').hidden = true;
            document.getElementById('btnExport').disabled = true;
            setMsg('', '');
        }

        function totals(rs) {
            const t = {po: 0, rjAll: 0, dfAll: 0, b: {}};
            STAGES_ALL.forEach(s => { t[s.k] = 0; t.b[s.k] = 0; if (s.rj) t[s.rj] = 0; });
            DF_PARTS.forEach(p => t[p.k] = 0);
            rs.forEach(r => {
                t.po += r.po; t.rjAll += r.rjAll; t.dfAll += r.dfAll;
                DF_PARTS.forEach(p => t[p.k] += r[p.k]);
                STAGES_ALL.forEach(s => { t[s.k] += r[s.k]; t.b[s.k] += r.b[s.k]; if (s.rj) t[s.rj] += r[s.rj]; });
            });
            return t;
        }

        /* ---------- KPI ---------- */
        function renderKpi(t, rs) {
            const ico = p => `<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">${p}</svg>`;
            const pc = v => pct(v, t.po).toFixed(1).replace('.', ',') + '% dari PO';
            const nw = new Set(rs.map(r => r.ws)).size, nc = new Set(rs.map(r => r.color)).size, ns = new Set(rs.map(r => r.size)).size;
            const rjParts = STAGES.filter(s => s.rj).map(s => `<span>${s.n} <b>${fmt(t[s.rj])}</b></span>`).join('');
            document.getElementById('kpis').innerHTML = [
                {c:'k1', k:'Qty PO', v:fmt(t.po), s:(nw > 1 ? nw + ' WS · ' : '') + nc + ' color · ' + ns + ' size', i:ico('<path d="M9 5h10M9 12h10M9 19h10M5 5h.01M5 12h.01M5 19h.01"/>')},
                {c:'k5', k:'Sudah Packing', v:fmt(t.pack), s:pc(t.pack), i:ico('<path d="M3 7l9-4 9 4-9 4-9-4z"/><path d="M3 7v10l9 4 9-4V7"/>')},
                {c:'k2', k:'Sudah Shipment', v:fmt(t.ship), s:pc(t.ship), i:ico('<path d="M3 7h11v9H3zM14 10h4l3 3v3h-7"/><circle cx="7" cy="18" r="2"/><circle cx="17" cy="18" r="2"/>')},
                {c:'k3', k:'Belum Dikirim', v:fmt(Math.max(t.po - t.ship, 0)), s:pc(Math.max(t.po - t.ship, 0)), i:ico('<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>')},
                {c:'k4', k:'Total Reject', v:fmt(t.rjAll), s:`<span class="rjr">${rjParts}</span>`, i:ico('<path d="M12 3l9 16H3z"/><path d="M12 10v4M12 17h.01"/>')},
            ].map(x => `<div class="kpi ${x.c}"><div class="icn">${x.i}</div><div><div class="k">${x.k}</div><div class="v num">${x.v}<small>pcs</small></div><div class="s">${x.s}</div></div></div>`).join('');
        }

        /* ---------- Bar Output vs Qty PO ---------- */
        function renderBars(t) {
            document.getElementById('hbar').innerHTML = STAGES.map(s => {
                const v = t[s.k], p = pct(v, t.po), kurang = t.po - v;
                return `<div class="hb"><div class="n">${s.n}${NB(s)}</div>
                    <div class="track"><div class="fill ${p < 28 ? 'out' : ''}" style="width:0;background:${s.hex}" data-w="${Math.min(p, 100)}"><span class="num">${fmt(v)} · ${(Math.floor(p * 100) / 100).toLocaleString('id-ID', {maximumFractionDigits: 2})}%</span></div><div class="target"></div></div>
                    <div class="r num">${kurang > 0 ? `<span class="kurang">▼ -${fmt(kurang)}</span>` : `<span class="done">✔ sesuai PO</span>`} <span style="color:var(--muted)">/ ${fmt(t.po)}</span></div></div>`;
            }).join('');
            setTimeout(() => document.querySelectorAll('#mo .hb .fill').forEach(f => f.style.width = f.dataset.w + '%'), 60);
            document.getElementById('axis').innerHTML = [0, .25, .5, .75, 1].map(x => `<span>${fmt(Math.round(t.po * x))}</span>`).join('');
        }

        /* ---------- Heatmap per size ---------- */
        function heatColor(p, q) {
            if (!q) return ['#f1f5f9', '#94a3b8'];
            if (p >= 100) return ['#d4f3df', '#1f6b3d'];
            if (p >= 80) return ['#e0ebfd', '#2f4f8f'];
            if (p >= 40) return ['#fdf1cc', '#8a5a12'];
            return ['#fde3e3', '#9b2c2c'];
        }

        function renderHeat(rs) {
            const multiWs = new Set(rs.map(r => r.ws)).size > 1;
            const multiColor = new Set(rs.map(r => r.ws + '|' + r.color)).size > 1;
            const multiTgl = new Set(rs.map(r => r.tgl)).size > 1;
            let h = `<tr><th class="sz"><span style="border-bottom:3px solid transparent">Size</span></th><th class="po"><span style="border-bottom:3px solid transparent">PO</span></th>${STAGES.map(s => `<th title="${s.note ? s.n + ' — ' + s.note : s.n}" style="width:${(100 / STAGES.length).toFixed(2)}%"><span style="border-bottom:3px solid ${s.hex}">${s.short}${s.note ? '*' : ''}</span></th>`).join('')}</tr>`;
            h += rs.map(r => {
                const sub = [multiWs ? r.ws : '', multiColor ? r.color : '', multiTgl ? r.tgl : ''].filter(Boolean).join(' · ');
                return `<tr><td class="sz">${sub ? `<small style="color:var(--muted);font-weight:800">${sub}</small><br>` : ''}${r.size}</td><td class="po" style="color:var(--ink2)">${fmt(r.po)}</td>${STAGES.map(s => {
                    const p = pct(r[s.k], r.po), [bg, fg] = heatColor(p, r[s.k]);
                    return `<td style="background:${bg};color:${fg}" title="${s.n} ${r.size}: ${fmt(r[s.k])} / ${fmt(r.po)}">${r[s.k] ? Math.floor(p) : '–'}</td>`;
                }).join('')}</tr>`;
            }).join('');
            document.getElementById('heat').innerHTML = h;
        }

        /* ---------- Tabel detail ---------- */
        document.querySelectorAll('#mode button').forEach(b => b.onclick = () => {
            document.querySelectorAll('#mode button').forEach(x => x.classList.remove('on'));
            b.classList.add('on'); mode = b.dataset.m; renderTable();
        });
        document.querySelectorAll('#balF button').forEach(b => b.onclick = () => {
            document.querySelectorAll('#balF button').forEach(x => x.classList.remove('on'));
            b.classList.add('on'); balF = b.dataset.f; renderTable();
        });
        $('#balStage').on('change', function() { balStage = $(this).val() || ''; renderTable(); });
        document.getElementById('q').oninput = () => renderTable();

        function sval(r, k) {
            if (k === 'tgl') return r.tglIso;
            if (k === 'size') { const x = sizeKey(r.size); return x[0] + String(x[1]).padStart(4, '0'); }
            if (k.startsWith('blc_')) return r.b[k.slice(4)];
            return r[k];
        }

        function isPas(r) {
            const ks = balStage ? [balStage] : STAGES.map(s => s.k);
            return ks.every(k => r.b[k] >= 0);
        }

        function setSort(k) {
            if (sortKey !== k) { sortKey = k; sortDir = 'desc'; }
            else if (sortDir === 'desc') sortDir = 'asc';
            else { sortKey = null; sortDir = null; }
            renderTable();
        }

        // Kolom beku (WS, Style, dst.) lebarnya mengikuti isi; posisi left = jumlah lebar kolom sebelumnya
        function fixStickyLeft(dt, n) {
            let off = 0;
            for (let i = 0; i < n; i++) {
                const cells = dt.querySelectorAll(`.st[data-si="${i}"]`);
                if (!cells.length) break;
                const w = Math.max(...[...cells].map(c => c.getBoundingClientRect().width));
                cells.forEach(c => c.style.left = off + 'px');
                off += w;
            }
        }

        function renderTable() {
            const q = document.getElementById('q').value.trim().toLowerCase();
            const base = DATA.filter(r => !q || (r.size + ' ' + r.color + ' ' + r.ws + ' ' + r.reff).toLowerCase().includes(q));
            const nPas = base.filter(isPas).length;
            document.getElementById('cntAll').textContent = base.length;
            document.getElementById('cntDiff').textContent = base.length - nPas;
            document.getElementById('cntOk').textContent = nPas;

            let rs = balF === 'diff' ? base.filter(r => !isPas(r)) : balF === 'ok' ? base.filter(isPas) : base;
            if (sortKey) {
                rs = [...rs].sort((a, b) => {
                    const x = sval(a, sortKey), y = sval(b, sortKey);
                    const c = typeof x === 'string' ? x.localeCompare(y) : x - y;
                    return sortDir === 'desc' ? -c : c;
                });
            }
            const t = totals(rs);
            const blc = v => `<span class="${v < 0 ? 'neg' : 'zero'}">${v < 0 ? fmt(v) : (v === 0 ? '0' : '+' + fmt(v))}</span>`;
            const arrow = k => `<span class="sarr ${sortKey === k ? 'on' : ''}">${sortKey === k ? (sortDir === 'desc' ? '▼' : '▲') : '⇅'}</span>`;
            const th = (k, label, a = {}) => `<th data-sort="${k}" class="sortable ${sortKey === k ? 'sorted' : ''} ${a.cls || ''}" ${a.rs ? `rowspan="${a.rs}"` : ''} style="${a.st || ''}" title="Klik untuk urutkan (terbesar → terkecil, lalu terkecil → terbesar)">${label} ${arrow(k)}</th>`;

            const idCols = mode === 'ringkas'
                ? [['status', 'Status'], ['ws', 'WS'], ['reff', 'Style'], ['color', 'Color'], ['size', 'Size'], ['tgl', 'Tgl. Shipment'], ['po', 'Qty PO']]
                : [['status', 'Status'], ['buyer', 'Buyer'], ['ws', 'WS'], ['reff', 'Style'], ['color', 'Color'], ['size', 'Size'], ['tgl', 'Tgl. Shipment'], ['po', 'Qty PO']];
            // lebar kolom beku mengikuti isi; posisi "left" dihitung setelah tabel dirender (lihat fixStickyLeft)
            const last = idCols[idCols.length - 1][0];
            const IDX = {}; idCols.forEach(([k], i) => { IDX[k] = i; });
            const fz = k => '';
            const fc = k => 'st' + (k === last ? ' stl' : '') + '" data-si="' + IDX[k];
            const idCells = r => idCols.map(([k]) => {
                const v = k === 'status' ? `<span class="so-tag ${r.status === 'Close Order' ? 'so-close' : 'so-open'}">${r.status}</span>` : k === 'size' ? `<span class="size-tag">${r.size}</span>` : k === 'po' ? fmt(r.po) : r[k];
                const ttl = ['buyer', 'reff', 'color'].includes(k) ? ` title="${r[k]}"` : '';
                return `<td class="${k === 'po' ? '' : 'l '}${fc(k)}" style="${fz(k)}"${ttl}>${v}</td>`;
            }).join('');
            const idFoot = idCols.map(([k], i) => `<td class="${k === 'po' ? '' : 'l '}${fc(k)}" style="${fz(k)}">${i === 0 ? 'TOTAL' : k === 'po' ? fmt(t.po) : ''}</td>`).join('');
            const empty = n => `<tr><td colspan="${n}" class="l" style="text-align:center;padding:28px;color:var(--muted)">Tidak ada baris yang cocok dengan filter ini.${balF === 'ok' && !balStage ? ' Coba pilih satu proses di filter "di proses" — misalnya Sewing atau Packing.' : ''}</td></tr>`;
            const hasRj = STAGES.some(s => s.rj);
            // kolom Defect: total + rincian bagian (Ringkas) / per bagian + total (Lengkap)
            const dfCell = (r, foot) => {
                if (dfLoading) return `<td style="color:var(--muted)">…</td>`;
                if (!r.dfAll) return `<td class="dfz" title="Tidak ada defect">0</td>`;
                const det = DF_PARTS.filter(p => r[p.k]).map(p => `${p.n} ${fmt(r[p.k])}`).join(' · ');
                return `<td title="${det}"><div class="dfc"><b class="num">${fmt(r.dfAll)}</b>${foot ? '' : `<small>${det}</small>`}</div></td>`;
            };
            const dfCols = r => dfLoading
                ? DF_PARTS.map((p, i) => `<td class="${i ? '' : 'grp'}" style="color:var(--muted)">…</td>`).join('') + `<td style="color:var(--muted)">…</td>`
                : DF_PARTS.map((p, i) => `<td class="${i ? '' : 'grp '}${r[p.k] ? 'rej' : 'zero'}">${fmt(r[p.k])}</td>`).join('') + `<td class="${r.dfAll ? 'dft' : 'zero'}">${fmt(r.dfAll)}</td>`;
            let html;

            if (mode === 'ringkas') {
                html = `<thead><tr>${idCols.map(([k, l]) => th(k, l, {cls: fc(k), st: fz(k)})).join('')}${STAGES.map(s => th(s.k, s.n + NB(s), {cls: 'grp', st: `background:${tint(s.hex, .22)};box-shadow:inset 0 -3px 0 ${s.hex}`})).join('')}${hasRj ? th('rjAll', 'Reject', {st: 'background:#fcecec;box-shadow:inset 0 -3px 0 #d9534f'}) : ''}${th('dfAll', 'Defect', {st: 'background:#fde9d9;box-shadow:inset 0 -3px 0 #e0782f'})}</tr></thead><tbody>`;
                html += rs.length ? rs.map(r => `<tr>${idCells(r)}
                    ${STAGES.map(s => {
                        const p = pct(r[s.k], r.po), st = status(p, r[s.k]), k = r.b[s.k];
                        return `<td class="grp"><div class="cell"><span class="num">${fmt(r[s.k])}</span><div class="mb"><i style="width:${Math.min(p, 100)}%;background:${st.col}"></i></div><span class="k ${k < 0 ? 'neg' : 'zero'}">${k < 0 ? fmt(k) : '✔ pas'}</span></div></td>`;
                    }).join('')}
                    ${hasRj ? `<td class="${r.rjAll ? 'rej' : 'zero'}">${fmt(r.rjAll)}</td>` : ''}${dfCell(r)}</tr>`).join('') : empty(idCols.length + STAGES.length + (hasRj ? 1 : 0) + 1);
                html += `</tbody><tfoot><tr>${idFoot}
                    ${STAGES.map(s => { const k = t.b[s.k]; return `<td class="grp"><div class="cell"><span>${fmt(t[s.k])} <small style="opacity:.7">(${pct(t[s.k], t.po).toFixed(0)}%)</small></span><span class="k ${k < 0 ? 'neg' : 'zero'}">${k < 0 ? fmt(k) : '✔ pas'}</span></div></td>`; }).join('')}
                    ${hasRj ? `<td class="${t.rjAll ? 'rej' : 'zero'}">${fmt(t.rjAll)}</td>` : ''}${dfCell(t, true)}</tr></tfoot>`;
            } else {
                html = `<thead><tr>${idCols.map(([k, l]) => th(k, l, {rs: 2, cls: fc(k), st: fz(k)})).join('')}
                    ${STAGES.map(s => `<th colspan="${s.rj ? 3 : 2}" class="grp" style="background:${tint(s.hex, .22)};box-shadow:inset 0 -3px 0 ${s.hex}">${s.n}${NB(s)}</th>`).join('')}<th colspan="${DF_PARTS.length + 1}" class="grp" style="background:#fde9d9;box-shadow:inset 0 -3px 0 #e0782f">Defect per Bagian</th></tr>
                    <tr>${STAGES.map(s => th(s.k, 'Qty', {cls: 'grp', st: `background:${tint(s.hex, .13)}`}) + th('blc_' + s.k, 'Blc', {st: `background:${tint(s.hex, .09)}`}) + (s.rj ? th(s.rj, 'Reject', {st: `background:${tint(s.hex, .06)}`}) : '')).join('')}${DF_PARTS.map((p, i) => th(p.k, p.n, {cls: i ? '' : 'grp', st: `background:${tint(p.hex, .18)}`})).join('')}${th('dfAll', 'Total', {st: 'background:#fde9d9'})}</tr></thead><tbody>`;
                const ncol = idCols.length + STAGES.reduce((a, s) => a + (s.rj ? 3 : 2), 0) + DF_PARTS.length + 1;
                html += rs.length ? rs.map(r => `<tr>${idCells(r)}
                    ${STAGES.map(s => `<td class="grp">${fmt(r[s.k])}</td><td>${blc(r.b[s.k])}</td>${s.rj ? `<td class="${r[s.rj] ? 'rej' : 'zero'}">${fmt(r[s.rj])}</td>` : ''}`).join('')}${dfCols(r)}</tr>`).join('') : empty(ncol);
                html += `</tbody><tfoot><tr>${idFoot}
                    ${STAGES.map(s => `<td class="grp">${fmt(t[s.k])}</td><td>${blc(t.b[s.k])}</td>${s.rj ? `<td class="${t[s.rj] ? 'rej' : 'zero'}">${fmt(t[s.rj])}</td>` : ''}`).join('')}${dfCols(t)}</tr></tfoot>`;
            }

            const dt = document.getElementById('dt');
            dt.innerHTML = html;
            fixStickyLeft(dt, idCols.length);
            dt.querySelectorAll('th[data-sort]').forEach(h => h.onclick = () => setSort(h.dataset.sort));
            document.getElementById('rowCount').textContent = `— ${rs.length} baris` + (sortKey ? ` · diurutkan ${sortDir === 'desc' ? 'terbesar → terkecil' : 'terkecil → terbesar'}` : '');
        }

        /* =========================================================
         * DEFECT PER BAGIAN
         * 1 baris data = WS + color + size + proses tempat ditemukan + line,
         * angka = pcs defect per bagian alokasi (Sewing / Mending / Spot Cleaning / Painting)
         * ========================================================= */
        const DF_PARTS = [
            {k: 'sewing',       n: 'Sewing',        hex: '#e8c766'},
            {k: 'mending',      n: 'Mending',       hex: '#8fb4ec'},
            {k: 'spotcleaning', n: 'Spot Cleaning', hex: '#6cc4c9'},
            {k: 'painting',     n: 'Painting',      hex: '#d98ac4'},
        ];
        const DF_PROCS = [
            {k: 'QC ENDLINE',       n: 'QC Endline',       hex: '#e8c766'},
            {k: 'FINISHING PROSES', n: 'Finishing Proses', hex: '#ee9f92'},
            {k: 'QC FINISHING',     n: 'QC Finishing',     hex: '#76cbbd'},
        ];
        const procOf = k => DF_PROCS.find(p => p.k === k) || {k, n: k, hex: '#cbd5e1'};
        const sizeCmp = (a, b) => { const x = sizeKey(a), y = sizeKey(b); return x[0] === y[0] ? x[1] - y[1] : String(x[0]).localeCompare(String(y[0])); };
        const dfKey = r => r.ws + '|' + r.color + '|' + r.size;
        const dfTot = r => DF_PARTS.reduce((a, p) => a + num(r[p.k]), 0);
        const dfDate = s => s ? new Date(String(s).replace(' ', 'T')) : null;
        let DEFECT = [], dfProc = '', dfLoading = false, dfReq = 0, dfXhr = null;

        function loadDefect(f) {
            const id = ++dfReq;
            DEFECT = []; dfProc = ''; dfLoading = true;
            attachDefect();
            renderDefect(); renderTable();
            dfXhr = $.ajax({
                type: "GET",
                url: '{{ route('show_lap_monitoring_order_defect') }}',
                data: f,
                dataType: 'json',
                success: res => {
                    if (id !== dfReq) return;
                    DEFECT = (res.data || []).map(d => {
                        const r = {ws: esc(d.ws), style: esc(d.style), color: esc(d.color), size: esc(d.size), proc: String(d.bagian || ''), line: esc(d.line), upd: d.last_update || ''};
                        DF_PARTS.forEach(p => r[p.k] = num(d[p.k]));
                        return r;
                    });
                    dfLoading = false; attachDefect();
                    renderDefect(); renderTable();
                },
                error: () => { if (id !== dfReq) return; DEFECT = []; dfLoading = false; attachDefect(); renderDefect(true); renderTable(); }
            });
        }

        // Pasang defect ke baris tabel (kunci WS + color + size). Kalau 1 size punya beberapa tgl shipment,
        // dialokasikan berurutan per tgl shipment seperti Reject: baris paling awal diisi maksimal Qty PO-nya,
        // sisanya ke baris berikutnya (sama seperti Cutting, Reject, dll.: tiap baris maksimal Qty PO, termasuk baris terakhir).
        function attachDefect() { allocDefect(DATA); }

        // rows: objek dengan ws, color, size (sudah di-escape), po, tglIso; diisi field DF_PARTS + dfAll
        function allocDefect(list) {
            const grp = {}, sum = {};
            list.forEach(r => {
                DF_PARTS.forEach(p => r[p.k] = 0);
                r.dfAll = 0;
                (grp[dfKey(r)] = grp[dfKey(r)] || []).push(r);
            });
            DEFECT.forEach(d => {
                if (!grp[dfKey(d)]) return;
                const s = sum[dfKey(d)] = sum[dfKey(d)] || {};
                DF_PARTS.forEach(p => s[p.k] = (s[p.k] || 0) + d[p.k]);
            });
            Object.keys(sum).forEach(k => {
                const rows = [...grp[k]].sort((a, b) => String(a.tglIso).localeCompare(String(b.tglIso)));
                DF_PARTS.forEach(p => {
                    let sisa = sum[k][p.k];
                    rows.forEach(r => {
                        const v = Math.max(0, Math.min(sisa, r.po));
                        r[p.k] = v; sisa -= v;
                    });
                });
                rows.forEach(r => r.dfAll = DF_PARTS.reduce((a, p) => a + r[p.k], 0));
            });
        }

        function dfRaw(proc) {
            const inSel = new Set(DATA.map(dfKey));
            return DEFECT.filter(d => inSel.has(dfKey(d)) && (!proc || d.proc === proc));
        }
        function setDfProc(p) { dfProc = p; renderDefect(); }

        function renderDefect(err) {
            const grid = document.getElementById('dfGrid'), seg = document.getElementById('dfProcSeg'), upd = document.getElementById('dfUpd');
            if (dfLoading || err) {
                seg.innerHTML = ''; upd.innerHTML = '';
                grid.innerHTML = `<div class="df-load">${err ? '⚠ Gagal memuat data defect.' : '<span class="mini-spin"></span> Memuat data defect...'}</div>`;
                return;
            }
            const all = dfRaw(''), pc = {};
            all.forEach(d => pc[d.proc] = (pc[d.proc] || 0) + dfTot(d));
            if (dfProc && !pc[dfProc]) dfProc = '';
            const raw = dfRaw(dfProc);
            seg.innerHTML = `<button type="button" class="${dfProc ? '' : 'on'}" onclick="setDfProc('')">Semua <em>${fmt(all.reduce((a, d) => a + dfTot(d), 0))}</em></button>` +
                DF_PROCS.map(p => `<button type="button" class="${dfProc === p.k ? 'on' : ''}" ${pc[p.k] ? '' : 'disabled'} onclick="setDfProc('${p.k}')"><i style="background:${p.hex}"></i>${p.n} <em>${fmt(pc[p.k] || 0)}</em></button>`).join('');

            const t = {}; DF_PARTS.forEach(p => t[p.k] = raw.reduce((a, d) => a + d[p.k], 0));
            const last = raw.reduce((a, d) => d.upd > a ? d.upd : a, '');
            const tot = dfTot(t);
            upd.innerHTML = last ? `🕒 Update defect terakhir: <b>${dfDate(last).toLocaleString('id-ID', {day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit'})}</b>` : '';

            const pn = dfProc ? procOf(dfProc).n : '';
            let sum;
            if (!tot) {
                sum = `<div class="df-sum clean"><div class="k">Total Defect</div><div class="v num">0<small>pcs</small></div><div class="s">✔ Tidak ada defect di order ini</div></div>`;
            } else {
                const multiC = new Set(DATA.map(r => r.ws + '|' + r.color)).size > 1;
                const nAll = new Set(DATA.map(dfKey)).size, nSz = new Set(raw.filter(d => dfTot(d) > 0).map(dfKey)).size;
                sum = `<div class="df-sum" onclick="openDf(null)"><div class="k">Total Defect${pn ? ' · ' + pn : ''}</div><div class="v num">${fmt(tot)}<small>pcs</small></div>
                    <div class="s">Ada di <b>${nSz}</b> dari ${nAll} ${multiC ? 'color/size' : 'size'}</div><div class="df-more">Lihat semua detail ›</div></div>`;
            }
            const mx = Math.max(...DF_PARTS.map(p => t[p.k]));
            grid.innerHTML = sum + DF_PARTS.map(p => {
                const v = t[p.k], sh = tot ? v / tot * 100 : 0, top = v > 0 && v === mx;
                return `<div class="df-t ${v ? '' : 'zero'} ${top ? 'top' : ''}" ${v ? `onclick="openDf('${p.k}')"` : ''}>${top ? '<span class="tag">Terbanyak</span>' : ''}
                    <div class="n"><i style="background:${p.hex}"></i>${p.n}</div>
                    <div class="q num">${fmt(v)}<small>pcs</small></div>
                    <div class="mb"><i style="width:${sh}%;background:${p.hex}"></i></div>
                    <div class="p">${v ? sh.toFixed(0) + '% dari total defect' : '✔ Bersih, tidak ada defect'}</div><div class="df-more">Lihat detail ›</div></div>`;
            }).join('');
        }

        // ===== modal detail defect (k = bagian; null = semua bagian) =====
        let DFM = null, dfSort = {k: null, dir: null}, dfPage = 1;
        const DF_PER = 10;
        function pageDf(p) { dfPage = p; drawDf(); document.getElementById('mdB').scrollTop = 0; }

        function openDf(k) {
            const part = DF_PARTS.find(p => p.k === k);
            const key = d => d.ws + '|' + d.color + '|' + d.size + '|' + d.proc + '|' + d.line;
            const g = {};
            dfRaw(dfProc).forEach(d => {
                const x = g[key(d)] = g[key(d)] || {ws: d.ws, style: d.style, color: d.color, size: d.size, proc: d.proc, line: d.line, upd: ''};
                DF_PARTS.forEach(p => x[p.k] = (x[p.k] || 0) + d[p.k]);
                if (d.upd > x.upd) x.upd = d.upd;
            });
            const list = Object.values(g).map(x => ({...x, v: part ? x[k] : dfTot(x)})).filter(x => x.v > 0);
            if (!list.length) return;
            const tot = list.reduce((a, x) => a + x.v, 0);
            DFM = {part, list, tot, multiW: new Set(list.map(x => x.ws)).size > 1, col: part ? part.hex : '#e0782f', mx: Math.max(1, ...list.map(x => x.v))};
            dfSort = {k: null, dir: null}; dfPage = 1;
            MDL = 'df'; document.querySelector('#dfModal .mdl').classList.remove('wide');
            document.getElementById('mdIc').style.background = DFM.col;
            document.getElementById('mdT').textContent = (part ? `Detail Defect ${part.n}` : 'Detail Semua Defect') + (dfProc ? ` · ditemukan di ${procOf(dfProc).n}` : '');
            const wsSet = [...new Set(DATA.map(r => r.ws))];
            document.getElementById('mdSub').innerHTML = wsSet.length === 1 ? `${wsSet[0]} · ${DATA[0].reff}` : `${wsSet.length} WS`;
            const bySize = {}; list.forEach(x => bySize[x.size] = (bySize[x.size] || 0) + x.v);
            const ws = Object.entries(bySize).sort((a, b) => b[1] - a[1])[0];
            document.getElementById('mdS').innerHTML = `<span><b>${fmt(tot)}</b>pcs defect</span><span><b>${new Set(list.map(dfKey)).size}</b>color/size kena</span>` +
                (dfProc ? '' : DF_PROCS.map(p => { const v = list.filter(x => x.proc === p.k).reduce((a, x) => a + x.v, 0); return v ? `<span class="ppill"><i style="background:${p.hex}"></i>${p.n} <b style="font-size:14px;margin-left:2px">${fmt(v)}</b></span>` : ''; }).join('')) +
                (ws ? `<span>Size terbanyak: <b style="font-size:14px">${ws[0]}</b> (${fmt(ws[1])} pcs)</span>` : '');
            drawDf();
            document.getElementById('dfModal').classList.add('on');
        }

        function sortDf(k) {
            if (dfSort.k !== k) dfSort = {k, dir: 'desc'};
            else if (dfSort.dir === 'desc') dfSort.dir = 'asc';
            else dfSort = {k: null, dir: null};
            dfPage = 1; drawDf();
        }

        function dfPager(n) {
            const pages = Math.ceil(n / DF_PER);
            if (pages <= 1) return '';
            const a = (dfPage - 1) * DF_PER + 1, b = Math.min(n, dfPage * DF_PER);
            const nums = [];
            for (let i = 1; i <= pages; i++) {
                if (i === 1 || i === pages || Math.abs(i - dfPage) <= 1) nums.push(i);
                else if (nums[nums.length - 1] !== '…') nums.push('…');
            }
            return `<div class="pager"><span>Menampilkan <b>${a}–${b}</b> dari <b>${n}</b> baris</span><div class="pg">
                <button type="button" ${dfPage === 1 ? 'disabled' : ''} onclick="pageDf(${dfPage - 1})">‹ Sebelumnya</button>
                ${nums.map(i => i === '…' ? '<span class="dots">…</span>' : `<button type="button" class="${i === dfPage ? 'on' : ''}" onclick="pageDf(${i})">${i}</button>`).join('')}
                <button type="button" ${dfPage === pages ? 'disabled' : ''} onclick="pageDf(${dfPage + 1})">Berikutnya ›</button></div></div>`;
        }

        function drawDf() {
            if (MDL === 'swt') return drawSwt();
            const {part, tot, multiW, col, mx} = DFM;
            const list = [...DFM.list];
            const sv = (x, k) => k === 'ws' ? x.ws + '|' + x.color : k === 'size' ? (() => { const s = sizeKey(x.size); return s[0] + String(s[1]).padStart(4, '0'); })() : x[k];
            if (dfSort.k) list.sort((a, b) => { const x = sv(a, dfSort.k), y = sv(b, dfSort.k); const c = typeof x === 'string' ? x.localeCompare(y) : x - y; return dfSort.dir === 'desc' ? -c : c; });
            else list.sort((a, b) => b.v - a.v || sizeCmp(a.size, b.size)); // default: terbanyak dulu
            const jam = s => s ? dfDate(s).toLocaleString('id-ID', {day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit'}) : '–';
            const today = new Date().toDateString();
            const th = (k, l, r) => `<th class="${r ? 'r' : ''} ${dfSort.k === k ? 'sorted' : ''}" onclick="sortDf('${k}')" title="Klik untuk urutkan">${l} <span class="sarr ${dfSort.k === k ? 'on' : ''}">${dfSort.k === k ? (dfSort.dir === 'desc' ? '▼' : '▲') : '⇅'}</span></th>`;
            const pc = part ? '' : DF_PARTS.map(p => th(p.k, p.n, 1)).join('');
            document.getElementById('mdB').innerHTML = `<table><thead><tr>${multiW ? th('ws', 'WS · Color') : th('color', 'Color')}${th('size', 'Size')}${th('proc', 'Ditemukan di')}${th('line', 'Line')}${pc}${th('v', part ? 'Qty Defect' : 'Total', 1)}${th('upd', 'Update terakhir')}</tr></thead><tbody>` +
                list.slice((dfPage - 1) * DF_PER, dfPage * DF_PER).map(x => `<tr><td class="wc">${multiW ? `<small>${x.ws}</small>` : ''}${x.color}</td><td><span class="size-tag">${x.size}</span></td>
                    <td><span class="ppill"><i style="background:${procOf(x.proc).hex}"></i>${procOf(x.proc).n}</span></td><td>${x.line || '–'}</td>
                    ${part ? '' : DF_PARTS.map(p => `<td class="r ${x[p.k] ? '' : 'z'}">${x[p.k] ? fmt(x[p.k]) : '–'}</td>`).join('')}
                    <td class="r q">${fmt(x.v)}${part ? `<span class="bar" style="width:${Math.round(x.v / mx * 80)}px;background:${col}"></span>` : ''}</td>
                    <td>${jam(x.upd)}${x.upd && dfDate(x.upd).toDateString() === today ? '<span class="new">hari ini</span>' : ''}</td></tr>`).join('') +
                `</tbody><tfoot><tr><td colspan="4">TOTAL</td>${part ? '' : DF_PARTS.map(p => `<td class="r">${fmt(list.reduce((a, x) => a + x[p.k], 0))}</td>`).join('')}<td class="r">${fmt(tot)}</td><td></td></tr></tfoot></table>` + dfPager(list.length);
        }

        function closeDf() { document.getElementById('dfModal').classList.remove('on'); }

        /* =========================================================
         * SWITCHING PACKING CENTRAL
         * 1 baris data = 1 transaksi switching: asal (a) -> tujuan (t).
         * Arah (transaksi yang asal / tujuannya ada di order yang ditampilkan, kunci WS + color + size):
         *   mv  = WS asal & tujuan sama -> pindah PO (PO-nya pasti beda)
         *   WS asal & tujuan beda (PO boleh sama / beda):
         *   in  = tujuan ada di order ini (diterima dari WS lain)
         *   out = asal ada di order ini (dipindah ke WS lain)
         *   asal & tujuan sama-sama di order ini (filter hanya Reff, beda WS) -> dihitung Keluar DAN Masuk
         *   (efek ke saldo = 0; total switching & jumlah transaksi tetap dihitung 1 kali)
         * ========================================================= */
        const SW_DIR = {
            in:  {n: 'Masuk',            ic: '↓', d: 'diterima dari WS lain'},
            out: {n: 'Keluar',           ic: '↑', d: 'dipindah ke WS lain'},
            mv:  {n: 'Pindah PO / Dest', ic: '⇄', d: 'WS sama, pindah ke PO lain'},
        };
        let SWT = [], SWM = null, MDL = 'df', swLoading = false, swReq = 0;
        const swDate = s => new Date(String(s).replace(' ', 'T'));
        const swPeriode = L => {
            if (!L.length) return '';
            const ds = L.map(s => String(s.at).slice(0, 10)).sort(), f = d => swDate(d).toLocaleDateString('id-ID', {day: '2-digit', month: 'short', year: 'numeric'});
            return ds[0] === ds[ds.length - 1] ? f(ds[0]) : f(ds[0]) + ' – ' + f(ds[ds.length - 1]);
        };

        // Riwayat switching dari Packing Central Switching (asal / tujuan termasuk order yang difilter)
        function loadSwitch(f) {
            const id = ++swReq;
            SWT = []; swLoading = true;
            renderSwitch();
            const side = (d, t) => ({
                po: esc(d[t ? 'po_tujuan' : 'po'] || '-'), ws: esc(d[t ? 'ws_tujuan' : 'ws']), buyer: esc(d[t ? 'buyer_tujuan' : 'buyer']),
                reff: esc(d[t ? 'styleno_tujuan' : 'styleno']), color: esc(d[t ? 'color_tujuan' : 'color']),
                size: esc(d[t ? 'size_tujuan' : 'size']), dest: esc(d[t ? 'dest_tujuan' : 'dest'] || '-')
            });
            $.ajax({
                type: "GET",
                url: '{{ route('show_lap_monitoring_order_switching') }}',
                data: f,
                dataType: 'json',
                success: res => {
                    if (id !== swReq) return;
                    SWT = (res.data || []).map((d, i) => ({i, no: esc(d.no_trans), at: String(d.created_at || ''), a: side(d, 0), t: side(d, 1), qty: num(d.qty_switch), user: esc(d.created_by_username)}));
                    swLoading = false; renderSwitch();
                },
                error: () => { if (id !== swReq) return; SWT = []; swLoading = false; renderSwitch(true); }
            });
        }

        function swOf() {
            const S = new Set(DATA.map(dfKey)), k = x => x.ws + '|' + x.color + '|' + x.size;
            return SWT.flatMap(s => {
                const a = S.has(k(s.a)), t = S.has(k(s.t));
                if (!a && !t) return [];
                if (s.a.ws === s.t.ws) return [{...s, dir: 'mv'}];
                const both = a && t, r = [];
                if (a) r.push({...s, dir: 'out', both});
                if (t) r.push({...s, dir: 'in', both});
                return r;
            });
        }
        // kunci alur: per arah + WS lawan (masuk / keluar) atau pasangan PO (pindah PO)
        const swFlowKey = s => s.dir + '|' + (s.dir === 'mv' ? (s.a.po + '→' + s.t.po) : (s.dir === 'in' ? s.a : s.t).ws);
        let SW_FLOWS = [];
        // 1 transaksi bisa muncul 2x (Keluar & Masuk); untuk total / jumlah transaksi dihitung 1x
        const swUniq = L => [...new Map(L.map(s => [s.i, s])).values()];

        function renderSwitch(err) {
            const card = document.getElementById('swtCard');
            if (swLoading || err) {
                card.hidden = false;
                document.getElementById('swtUpd').innerHTML = '';
                document.getElementById('swtFlow').innerHTML = '';
                document.getElementById('swtTiles').innerHTML = `<div class="df-load">${err ? '⚠ Gagal memuat data switching.' : '<span class="mini-spin"></span> Memuat data switching...'}</div>`;
                return;
            }
            const L = swOf();
            // kartu selalu tampil; kalau tidak ada switching semua kotak 0 / "Tidak ada" (tidak bisa diklik)
            card.hidden = false;
            const sum = d => L.filter(s => s.dir === d).reduce((a, s) => a + s.qty, 0), cnt = d => L.filter(s => s.dir === d).length;
            const net = sum('in') - sum('out');
            const last = L.reduce((a, s) => s.at > a ? s.at : a, '');
            const allQ = swUniq(L).reduce((a, s) => a + s.qty, 0);
            document.getElementById('swtUpd').innerHTML = `Total switching <b style="margin:0 10px 0 4px">${fmt(allQ)} pcs</b>` +
                (last ? ` · 🕒 Periode ${swPeriode(L)} · transaksi terakhir: <b style="margin-left:3px">${swDate(last).toLocaleString('id-ID', {day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit'})}</b>` : '');
            document.getElementById('swtTiles').innerHTML = ['in', 'out', 'mv'].map(d => {
                const v = sum(d), c = cnt(d);
                return `<div class="sw-t ${d} ${v ? '' : 'zero'}" ${v ? `onclick="openSwt('${d}')"` : ''}><div class="n"><span class="ar">${SW_DIR[d].ic}</span>${SW_DIR[d].n}</div>
                    <div class="q num">${d === 'in' && v ? '+' : d === 'out' && v ? '−' : ''}${fmt(v)}<small>pcs</small></div>
                    <div class="p">${v ? `${c} transaksi · ${SW_DIR[d].d}` : 'Tidak ada'}</div><div class="df-more">Lihat detail ›</div></div>`;
            }).join('') +
                `<div class="sw-t net"><div class="n"><span class="ar">Σ</span>Efek ke Saldo Packing Scan</div>
                    <div class="q num" style="color:${net > 0 ? 'var(--green)' : net < 0 ? 'var(--red)' : 'var(--ink)'}">${net > 0 ? '+' : net < 0 ? '−' : ''}${fmt(Math.abs(net))}<small>pcs</small></div>
                    <div class="p">${net > 0 ? '<span class="sb up">▲ Menambah saldo</span> Packing Scan order ini' : net < 0 ? '<span class="sb dn">▼ Mengurangi saldo</span> Packing Scan order ini' : '<span class="sb eq">= Saldo tetap</span> Packing Scan tidak berubah'}</div></div>`;

            // alur terbesar (gabung per order lawan / per pasangan PO)
            const g = {};
            L.forEach(s => {
                const key = swFlowKey(s);
                g[key] = g[key] || {key, dir: s.dir, lbl: s.dir === 'mv' ? `${s.a.po} → ${s.t.po}` : (s.dir === 'in' ? s.a : s.t).ws, q: 0};
                g[key].q += s.qty;
            });
            const top = Object.values(g).sort((a, b) => b.q - a.q), show = top.slice(0, 4);
            SW_FLOWS = show;
            document.getElementById('swtFlow').innerHTML = !top.length ? '' : `<span>Alur terbesar:</span>` +
                show.map((f, i) => `<span class="fl ${f.dir}" onclick="openSwt(null, ${i})" title="Klik untuk lihat transaksinya">${f.dir === 'in' ? 'dari' : f.dir === 'out' ? 'ke' : 'PO'} <b>${f.lbl}</b> <span class="qq">${f.dir === 'in' ? '+' : f.dir === 'out' ? '−' : ''}${fmt(f.q)} pcs</span></span>`).join('') +
                `<a href="javascript:void(0)" onclick="openSwt(null)">${top.length > 4 ? `+${top.length - 4} alur lainnya ›` : 'Lihat semua transaksi ›'}</a>`;
        }

        // flow = index alur di "Alur terbesar" (SW_FLOWS): modal hanya berisi transaksi alur itu
        function openSwt(d, flow) {
            const fl = flow === undefined ? null : SW_FLOWS[flow];
            if (fl) d = fl.dir;
            // "semua": transaksi yang Keluar sekaligus Masuk tampil 1 baris (arah 'xw')
            const all = swOf(), list = fl ? all.filter(s => swFlowKey(s) === fl.key)
                : d ? all.filter(s => s.dir === d) : swUniq(all).map(s => s.both ? {...s, dir: 'xw'} : s);
            if (!list.length) return;
            MDL = 'swt'; SWM = {d, list}; dfSort = {k: null, dir: null}; dfPage = 1;
            document.querySelector('#dfModal .mdl').classList.add('wide');
            document.getElementById('mdIc').style.background = d === 'in' ? '#2f9e6e' : d === 'out' ? '#d9534f' : d === 'mv' ? '#4f6bdc' : '#6366f1';
            document.getElementById('mdT').innerHTML = 'Detail Switching' + (fl ? ` · ${fl.dir === 'in' ? 'dari' : fl.dir === 'out' ? 'ke' : 'PO'} ${fl.lbl}` : d ? ' · ' + SW_DIR[d].n : '');
            const wsSet = [...new Set(DATA.map(r => r.ws))];
            document.getElementById('mdSub').innerHTML = (wsSet.length === 1 ? `${wsSet[0]} · ${DATA[0].reff}` : `${wsSet.length} WS`) + ` · periode ${swPeriode(all)}`;
            const q = x => (d ? list : all).filter(s => s.dir === x).reduce((a, s) => a + s.qty, 0);
            document.getElementById('mdS').innerHTML = `<span style="background:#f4f3ff;border-color:#dcd9fb">Total Qty <b style="margin-left:4px">${fmt(list.reduce((a, s) => a + s.qty, 0))}</b>pcs</span><span><b>${list.length}</b>transaksi</span>` +
                (d ? '' : ['in', 'out', 'mv'].map(x => q(x) ? `<span><span class="arah ${x}">${SW_DIR[x].n}</span> <b style="font-size:14px;margin-left:4px">${fmt(q(x))}</b></span>` : '').join(''));
            drawDf();
            document.getElementById('dfModal').classList.add('on');
        }

        function drawSwt() {
            let list = [...SWM.list];
            const sv = (s, k) => k === 'at' ? s.at : k === 'qty' ? s.qty : k === 'dir' ? s.dir : k === 'user' ? s.user
                : k.startsWith('a.') ? String(s.a[k.slice(2)]) : k.startsWith('t.') ? String(s.t[k.slice(2)]) : String(s.a[k]);
            if (dfSort.k) list.sort((a, b) => { const x = sv(a, dfSort.k), y = sv(b, dfSort.k); const c = typeof x === 'string' ? x.localeCompare(y) : x - y; return dfSort.dir === 'desc' ? -c : c; });
            else list.sort((a, b) => String(b.at).localeCompare(String(a.at))); // default: terbaru dulu
            const th = (k, l, c = '') => `<th class="${c} ${dfSort.k === k ? 'sorted' : ''}" onclick="sortDf('${k}')" title="Klik untuk urutkan">${l} <span class="sarr ${dfSort.k === k ? 'on' : ''}">${dfSort.k === k ? (dfSort.dir === 'desc' ? '▼' : '▲') : '⇅'}</span></th>`;
            // kolom barang: kuning kalau asal & tujuan beda. Style & Color panjang -> nilai tujuan + ↺ (asal di tooltip); Size & Dest -> asal → tujuan
            const ab = (s, f) => {
                const x = s.a[f], y = s.t[f];
                if (f === 'size') return x === y ? `<td title="${x}">${x}</td>` : `<td title="${x} → ${y}"><span class="hl">${x}</span> → <span class="hl">${y}</span></td>`; // size pendek: selalu 1 baris
                if (x === y) return `<td class="ell" title="${x}">${x}</td>`;
                if (f === 'dest') return `<td class="wrap" title="${x} → ${y}"><span class="hl">${x}</span> → <span class="hl">${y}</span></td>`;
                return (f === 'reff' || f === 'color') ? `<td class="ell" title="Asal: ${x}\nTujuan: ${y}"><span class="hl">↺ ${y}</span></td>` : `<td class="ell" title="${x} → ${y}"><span class="hl">${x}</span> → <span class="hl">${y}</span></td>`;
            };
            // WS / PO: satu baris kalau muat; yang panjang turun baris, dipecah di "/" lebih dulu
            const one = (s, f, side) => {
                const v = s[side][f], d = s.a[f] !== s.t[f], pendek = String(v).length <= 14;
                const w = pendek ? v : String(v).replace(/\//g, '/<wbr>');
                return `<td class="one${pendek ? ' nw' : ''}${f === 'ws' ? ' b' : ''}" title="${v}">${d ? `<span class="hl">${w}</span>` : w}</td>`;
            };
            const jam = s => swDate(s).toLocaleString('id-ID', {day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit'});
            const tot = list.reduce((a, s) => a + s.qty, 0);
            document.getElementById('mdB').innerHTML = `<table class="swtab"><colgroup><col style="width:90px"><col style="width:92px"><col><col><col><col><col style="width:170px"><col style="width:120px"><col><col style="width:110px"><col style="width:56px"><col style="width:76px"></colgroup>
                <thead><tr class="grp"><th colspan="2"></th><th colspan="2" class="gA">ASAL</th><th colspan="2" class="gT">TUJUAN</th><th colspan="4" class="gB">BARANG <span style="font-weight:600;text-transform:none;letter-spacing:0">(kuning = berubah · ↺ = diganti, arahkan kursor untuk lihat asal)</span></th><th colspan="2"></th></tr>
                <tr>${th('at', 'Waktu')}${th('dir', 'Arah')}${th('a.ws', 'WS', 'gA')}${th('a.po', 'PO', 'gA')}${th('t.ws', 'WS', 'gT')}${th('t.po', 'PO', 'gT')}${th('reff', 'Style')}${th('color', 'Color')}${th('size', 'Size')}${th('dest', 'Dest')}${th('qty', 'Qty', 'r')}${th('user', 'User')}</tr></thead><tbody>` +
                list.slice((dfPage - 1) * DF_PER, dfPage * DF_PER).map(s => `<tr><td title="${s.no}">${jam(s.at)}</td>
                    <td>${s.dir === 'xw' ? `<span class="arah out">↑ Keluar</span><br><span class="arah in" style="margin-top:3px">↓ Masuk</span>` : `<span class="arah ${s.dir}">${SW_DIR[s.dir].ic} ${s.dir === 'mv' ? 'Pindah PO' : SW_DIR[s.dir].n}</span>`}</td>
                    ${one(s, 'ws', 'a')}${one(s, 'po', 'a')}${one(s, 'ws', 't')}${one(s, 'po', 't')}${ab(s, 'reff')}${ab(s, 'color')}${ab(s, 'size')}${ab(s, 'dest')}
                    <td class="r q">${fmt(s.qty)}</td><td class="ell">${s.user}</td></tr>`).join('') +
                `</tbody><tfoot><tr><td colspan="10">TOTAL QTY · ${list.length} transaksi</td><td class="r">${fmt(tot)}</td><td>pcs</td></tr></tfoot></table>` + dfPager(list.length);
        }
        document.addEventListener('keydown', e => { if (e.key === 'Escape' && document.getElementById('dfModal').classList.contains('on')) closeDf(); });

        /* =========================================================
         * NOTIF PO MENDEKATI SHIPMENT
         * Data & aturan sama dengan Master SO PPIC (route master-so-new-mepet):
         * PO Open, tgl shipment 7 hari lagi atau kurang, Packing Out belum lengkap.
         * ========================================================= */
        const TODAY = new Date(); TODAY.setHours(0, 0, 0, 0);
        let MEPET_LIST = [], MEPET_LOADING = true;

        function hlabel(d) { return d < 0 ? 'Lewat ' + (-d) + ' hari' : d === 0 ? 'Hari ini' : 'H-' + d; }

        function groupMepet(rows) {
            const m = {};
            rows.forEach(r => {
                const raw = String(r.tgl_shipment || '').slice(0, 10);
                const iso = /^\d{4}-\d{2}-\d{2}$/.test(raw) && raw !== '0000-00-00' ? raw : toIso(r.tgl_shipment_fix);
                const days = /^\d{4}-\d{2}-\d{2}$/.test(iso) ? Math.round((new Date(iso + 'T00:00:00') - TODAY) / 864e5) : 9999;
                const po = esc(r.po);
                const g = m[po] || (m[po] = {po, style: esc(r.styleno), color: esc(r.color), days, status: r.close_order === 'Y' ? 'close' : 'open', qpo: 0, pout: 0});
                g.qpo += num(r.qty_po);
                g.pout += num(r.qty_packing_out);
            });
            return Object.values(m).sort((a, b) => a.days - b.days)
                .filter(g => g.status === 'open' && g.days <= 7 && g.pout < g.qpo);
        }

        function drawAlert() {
            const box = document.getElementById('alertBox');
            box.classList.toggle('mepet-loading', MEPET_LOADING);
            if (MEPET_LOADING) {
                box.style.display = '';
                const sp = '<span class="mini-spin"></span>';
                document.getElementById('aN').innerHTML = sp;
                document.getElementById('aQ').innerHTML = sp;
                return;
            }
            const m = MEPET_LIST;
            box.style.display = m.length ? '' : 'none';
            if (!m.length) return;
            document.getElementById('aN').textContent = fmt(m.length);
            document.getElementById('aQ').textContent = fmt(m.reduce((x, g) => x + g.qpo - g.pout, 0));
            const tk = document.getElementById('aTk');
            tk.innerHTML = m.map(g => `<span class="ti"><em>${hlabel(g.days)}</em>PO ${g.po} · ${g.style} ${g.color} · kurang ${fmt(g.qpo - g.pout)} pcs</span>`).join('');
            const TICK_SPEED = 100;
            tk.style.animationDuration = Math.max(15, tk.scrollWidth / TICK_SPEED) + 's';
        }

        function loadMepet() {
            MEPET_LOADING = true;
            drawAlert();
            $.ajax({
                url: "{{ route('master-so-new-mepet') }}",
                type: "GET",
                dataType: "json",
                success: res => { MEPET_LIST = groupMepet(res.data || []); MEPET_LOADING = false; drawAlert(); },
                error: () => { MEPET_LIST = []; MEPET_LOADING = false; drawAlert(); }
            });
        }

        $(document).ready(() => {
            $('#buyer_filter').val('').trigger('change');
            stampTime();
            loadMepet();
        });

        /* =========================================================
         * PANDUAN: sorot elemen asli + tur langkah demi langkah (pola sama seperti Master SO PPIC)
         * ========================================================= */
        const gEl = document.getElementById("moGuide"), gBs = bootstrap.Modal.getOrCreateInstance(gEl);
        const TOUR_KEY = "mo_new_tour_seen_{{ Auth::id() }}";
        const STEPS = [
            {sel: "#moGuideBtn", sec: "sg-peta", lbl: "Panduan", d: "Tombol <b>Panduan</b> membuka halaman bantuan ini kapan saja."},
            {sel: "#alertBox", sec: "sg-notif", lbl: "PO mendekati tanggal shipment", d: "Sama dengan di Master SO PPIC: PO <b>Open</b> dengan shipment 7 hari lagi atau kurang dan Packing Out belum lengkap. Klik untuk membuka Master SO PPIC."},
            {sel: "#mo .filters", sec: "sg-filter", lbl: "Filter", d: "Pilih <b>Buyer</b> lalu <b>Reff / Style</b> (wajib). WS, Color, dan Size opsional."},
            {sel: "#mo .btns", sec: "sg-tombol", lbl: "Tampilkan, Reset & Export", d: "<b>Tampilkan</b> memuat data · <b>Reset</b> mengosongkan filter · <b>Export Excel</b> mengunduh data yang ditampilkan."},
            {sel: "#kpis", sec: "sg-kpi", lbl: "Kartu ringkasan", d: "Total Qty PO, Sudah Packing, Sudah Shipment, Belum Dikirim, dan Total Reject."},
            {sel: "#chartBar", sec: "sg-bar", lbl: "Output vs Qty PO per Proses", d: "Panjang batang = output proses dibanding Qty PO. <b>Garis ungu</b> = target Qty PO."},
            {sel: "#chartHeat", sec: "sg-heat", lbl: "Peta Progres per Size", d: "Persen output tiap size per proses. Merah &lt; 40%, kuning 40–79%, biru 80–99%, hijau 100%."},
            {sel: "#tblBar", sec: "sg-tabel", lbl: "Pilihan tabel", d: "Ganti <b>Ringkas / Lengkap</b>, saring baris yang <b>ada selisih</b> atau <b>sudah pas PO</b>, pilih proses, dan cari."},
            {sel: "#mo .twrap", sec: "sg-tabel", lbl: "Tabel detail", d: "Satu baris per WS, color, size, dan tgl shipment. Klik judul kolom untuk mengurutkan."},
        ];
        let spotTok = 0, spotIdx = -1, tourFirst = false;

        function gGo(id, smooth) {
            const t = gEl.querySelector(id);
            if (t) t.scrollIntoView({behavior: smooth ? "smooth" : "auto", block: "start"});
        }

        function spotClear() {
            spotTok++;
            document.querySelectorAll(".sg-spot,.sg-spot-l,.sg-spot-cv").forEach(x => x.remove());
            removeEventListener("scroll", spotOff, true);
            removeEventListener("resize", spotOff);
        }

        // Tutup tur & kembali ke panduan di bagian langkah terakhir yang dilihat
        function spotOff() {
            const s = STEPS[spotIdx], first = tourFirst;
            spotClear();
            spotIdx = -1;
            if (first) {
                tourFirst = false;
                try { localStorage.setItem(TOUR_KEY, "1"); } catch (e) {}
            }
            gEl.addEventListener("shown.bs.modal", () => gGo(first || !s ? "#sg-peta" : "#" + s.sec), {once: true});
            gBs.show();
        }

        const visibleEl = sel => sel ? [...document.querySelectorAll(sel)].find(x => x.offsetParent !== null) : null;

        function spotGo(i, dir) {
            dir = dir || 1;
            if (i < 0 || i >= STEPS.length) return;
            const s = STEPS[i], n = STEPS.length;
            const target = visibleEl(s.sel) || visibleEl(s.fb);
            // elemen tidak tampil (mis. hasil belum ditampilkan / notif tidak ada): lewati ke langkah berikut / sebelumnya
            if (!target) {
                const j = i + dir;
                if (j >= 0 && j < n) { spotGo(j, dir); return; }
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
                window.scrollTo({top: Math.max(0, scrollY + r0.top - Math.max(16, (innerHeight - r0.height) / 2)), behavior: "smooth"});
            }
            // tunggu scroll berhenti baru pasang sorotan
            let last = null, still = 0;
            const t0 = performance.now();
            (function wait() {
                if (tok !== spotTok) return;
                const top = target.getBoundingClientRect().top;
                still = last !== null && Math.abs(top - last) < 0.5 ? still + 1 : 0;
                last = top;
                if (still >= 6 || performance.now() - t0 > 2000) draw(); else requestAnimationFrame(wait);
            })();

            function draw() {
                const r = target.getBoundingClientRect(), pad = 6;
                const cv = document.createElement("div"); cv.className = "sg-spot-cv"; cv.onclick = spotOff;
                const box = document.createElement("div"); box.className = "sg-spot";
                Object.assign(box.style, {left: r.left - pad + "px", top: r.top - pad + "px", width: r.width + pad * 2 + "px", height: r.height + pad * 2 + "px"});
                const l = document.createElement("div"); l.className = "sg-spot-l";
                l.innerHTML = `<div class="st"><span>Langkah ${i + 1} dari ${n}</span><span class="dots">${STEPS.map((_, k) => `<i class="${k === i ? "on" : k < i ? "done" : ""}"></i>`).join("")}</span></div>
                    <b>${esc(s.lbl)}</b><span class="d">${s.d}</span>
                    <div class="nav"><button type="button" data-nav="prev" ${i ? "" : "disabled"}>‹ Sebelumnya</button>
                        <button type="button" data-nav="next" class="pri">${i === n - 1 ? "Selesai ✓" : "Berikutnya ›"}</button></div>
                    <small><kbd>←</kbd><kbd>→</kbd> pindah langkah · <kbd>Esc</kbd>, scroll, atau klik area gelap untuk kembali ke panduan</small>`;
                l.onclick = e => {
                    const b = e.target.closest("[data-nav]");
                    if (!b) return;
                    if (b.dataset.nav === "prev") spotGo(i - 1, -1);
                    else if (i === n - 1) spotOff();
                    else spotGo(i + 1, 1);
                };
                document.body.append(cv, box, l);
                const lh = l.offsetHeight, below = r.bottom + 16 + lh < innerHeight;
                l.style.left = Math.max(8, Math.min(innerWidth - l.offsetWidth - 8, r.left)) + "px";
                l.style.top = (below ? r.bottom + 16 : Math.max(8, r.top - lh - 16)) + "px";
                const nx = l.querySelector('[data-nav="next"]');
                if (nx) nx.focus({preventScroll: true});
                // mulai dengarkan scroll user setelah sorotan tampil
                setTimeout(() => {
                    if (tok !== spotTok || !document.querySelector(".sg-spot")) return;
                    addEventListener("scroll", spotOff, true);
                    addEventListener("resize", spotOff);
                }, 250);
            }
        }

        document.getElementById("moGuideBtn").addEventListener("click", e => { e.stopPropagation(); gBs.show(); });
        // Klik di dalam panduan: nomor/nav -> lompat ke bagian; kotak/tombol "Tunjukkan" -> sorot di halaman
        gEl.addEventListener("click", e => {
            const a = e.target.closest(".sg-map-n,.sg-nav a");
            if (a) { e.preventDefault(); e.stopPropagation(); gGo(a.getAttribute("href"), true); return; }
            const b = e.target.closest("[data-spot],[data-tour]");
            if (!b) return;
            const idx = b.dataset.tour !== undefined ? 0 : Math.max(0, STEPS.findIndex(x => x.sel === b.dataset.spot));
            gEl.addEventListener("hidden.bs.modal", () => spotGo(idx), {once: true});
            gBs.hide();
        });
        document.addEventListener("keydown", e => {
            if (spotIdx < 0) return;
            if (e.key === "Escape") { e.preventDefault(); e.stopPropagation(); spotOff(); return; }
            if (!document.querySelector(".sg-spot")) return;
            if (e.key === "ArrowRight") { e.preventDefault(); spotIdx === STEPS.length - 1 ? spotOff() : spotGo(spotIdx + 1, 1); }
            else if (e.key === "ArrowLeft") { e.preventDefault(); spotGo(spotIdx - 1, -1); }
        }, true);

        // Tur otomatis saat user ini pertama kali menampilkan data (per user per browser), supaya semua bagian sudah terlihat
        let tourChecked = false;
        function autoTour() {
            if (tourChecked) return;
            tourChecked = true;
            let seen = false;
            try { seen = localStorage.getItem(TOUR_KEY) === "1"; } catch (e) { seen = true; }
            if (seen) return;
            setTimeout(() => {
                if (spotIdx < 0 && !document.querySelector(".modal.show") && !Swal.isVisible()) { tourFirst = true; spotGo(0); }
            }, 600);
        }

        /* =========================================================
         * EXPORT EXCEL (isi & warna sama dengan sebelumnya)
         * ========================================================= */
        function export_excel() {
            const f = applied || getFilters();
            if (!f.reff_filter) {
                setMsg('err', '⚠ Pilih <b>Buyer</b> dan <b>Reff / Style</b> terlebih dahulu.');
                return;
            }
            const startTime = new Date().getTime();

            Swal.fire({
                title: 'Please Wait...',
                html: 'Exporting Data...',
                didOpen: () => Swal.showLoading(),
                allowOutsideClick: false,
            });

            $.ajax({
                type: "POST",
                url: '{{ route('export_excel_monitoring_order') }}',
                headers: {'X-CSRF-TOKEN': '{{ csrf_token() }}'},
                data: f,
                success: function(data) {
                    // tunggu data defect selesai dimuat (kalau masih loading) baru buat Excel
                    if (dfLoading && dfXhr) dfXhr.always(() => buildExcel(data));
                    else buildExcel(data);
                },
                error: function(xhr, status, error) {
                    Swal.fire({icon: 'error', title: 'Export gagal', text: error || status});
                }
            });

            function buildExcel(data) {
                    // Defect per bagian: dialokasikan per tgl shipment sama seperti di tabel
                    const dfRows = data.map(d => ({ws: esc(d.ws), color: esc(d.color), size: esc(d.size), po: num(d.qty_po), tglIso: toIso(d.tgl_shipment_fix || d.tgl_shipment)}));
                    allocDefect(dfRows);
                    data.forEach((d, i) => {
                        DF_PARTS.forEach(p => d['df_' + p.k] = dfRows[i][p.k]);
                        d.df_total = dfRows[i].dfAll;
                    });

                    const workbook = new ExcelJS.Workbook();
                    const worksheet = workbook.addWorksheet("Monitoring Order");
                    const showFns = data.reduce((a, d) => a + num(d.final_output_fns_proses_trigger), 0) > 0;
                    const proses = STAGES_ALL.filter(s => !s.optional || showFns);
                    const sumOf = (rows, key) => rows.reduce((a, r) => a + num(r[key]), 0);

                    const cols = [
                        {h: 'Status', k: 'status_order', st: true},
                        {h: 'Buyer', k: 'buyer'}, {h: 'WS', k: 'ws'}, {h: 'Reff', k: 'reff_no'},
                        {h: 'Color', k: 'color'}, {h: 'Size', k: 'size'}, {h: 'Tgl. Shipment', k: 'tgl_shipment', d: true},
                        {h: 'Qty PO', k: 'qty_po', n: true, color: 'CFE2FF'}
                    ];
                    // Warna header sama dengan tabel Tampilan Lengkap (tint dari warna proses)
                    const xtint = (hex, a) => {
                        const n = parseInt(hex.slice(1), 16), m = c => Math.round(c * a + 255 * (1 - a)).toString(16).padStart(2, '0');
                        return (m(n >> 16) + m((n >> 8) & 255) + m(n & 255)).toUpperCase();
                    };
                    const ID_BG = 'CFE2FF', DF_BG = 'FDE9D9', DF_LINE = 'E0782F';
                    // g = judul grup (header baris 1), h = sub judul (header baris 2), gc/gl = warna & garis grup, color = warna sub judul
                    proses.forEach(p => {
                        const gc = xtint(p.hex, .22), gl = p.hex.slice(1).toUpperCase();
                        cols.push({g: p.n, gc, gl, h: 'Qty', k: p.q, n: true, color: xtint(p.hex, .13)});
                        cols.push({g: p.n, gc, gl, h: 'Blc', k: p.b, n: true, color: xtint(p.hex, .09), blc: true});
                        if (p.rj) cols.push({g: p.n, gc, gl, h: 'Reject', k: p.rjf, n: true, color: xtint(p.hex, .06), reject: true});
                    });
                    DF_PARTS.forEach(p => cols.push({g: 'Defect per Bagian', gc: DF_BG, gl: DF_LINE, h: p.n, k: 'df_' + p.k, n: true, color: xtint(p.hex, .18), reject: true}));
                    cols.push({g: 'Defect per Bagian', gc: DF_BG, gl: DF_LINE, h: 'Total', k: 'df_total', n: true, color: DF_BG, reject: true});

                    const borderStyle = {top: {style: 'thin'}, left: {style: 'thin'}, bottom: {style: 'thin'}, right: {style: 'thin'}};
                    const red = {argb: 'FFFF0000'};
                    const orange = {argb: 'FFC2611A'};

                    function styleValue(cell, col, bold) {
                        cell.border = borderStyle;
                        const v = num(cell.value);
                        // reject / defect > 0 = oranye (seperti di layar); Blc minus tetap merah
                        const color = col.st ? null : col.reject ? (v > 0 ? orange : null) : (col.n && v < 0 ? red : null);
                        cell.font = {bold: !!bold, ...(color ? {color} : {})};
                        if (col.d && cell.value instanceof Date) cell.numFmt = 'dd-mm-yyyy';
                    }

                    // Tgl shipment sebagai tanggal Excel (bukan teks)
                    const toDate = v => {
                        const m = String(v || '').match(/^(\d{4})-(\d{2})-(\d{2})/);
                        return m ? new Date(Date.UTC(+m[1], +m[2] - 1, +m[3])) : (v || '');
                    };
                    const cellVal = (c, row) => c.n ? num(row[c.k]) : c.d ? toDate(row[c.k]) : row[c.k];

                    // Baris 1-2: judul & tanggal export, baris 3 kosong, header baris 4
                    const now = new Date();
                    const p2 = n => String(n).padStart(2, '0');
                    const tglExport = `${p2(now.getDate())}-${p2(now.getMonth() + 1)}-${now.getFullYear()} ${p2(now.getHours())}:${p2(now.getMinutes())}`;
                    worksheet.addRow(['MONITORING ORDER']).getCell(1).font = {bold: true, size: 14};
                    worksheet.addRow(['Tanggal Export : ' + tglExport]).getCell(1).font = {italic: true};
                    worksheet.addRow([]); // baris 3 kosong, header di baris 4

                    // Header 2 baris (seperti tabel Tampilan Lengkap): baris 4 = grup proses, baris 5 = Qty / Blc / Reject
                    const headRow1 = worksheet.addRow(cols.map(c => c.g || c.h));
                    const headRow2 = worksheet.addRow(cols.map(c => c.g ? c.h : ''));
                    [headRow1, headRow2].forEach((hr, ri) => {
                        for (let i = 1; i <= cols.length; i++) {
                            const c = cols[i - 1], cell = hr.getCell(i);
                            // judul grup & sub judul (Qty / Blc / Reject): background warna tegas proses
                            const bg = !c.g ? ID_BG : c.gl;
                            cell.font = {bold: true, color: {argb: 'FF000000'}};
                            cell.border = borderStyle;
                            cell.alignment = {horizontal: 'center', vertical: 'middle'};
                            cell.fill = {type: 'pattern', pattern: 'solid', fgColor: {argb: 'FF' + bg}};
                        }
                    });
                    for (let i = 0; i < cols.length;) {
                        if (!cols[i].g) {
                            // kolom identitas: gabung ke bawah (2 baris)
                            worksheet.mergeCells(headRow1.number, i + 1, headRow2.number, i + 1);
                            i++;
                            continue;
                        }
                        let j = i;
                        while (j + 1 < cols.length && cols[j + 1].g === cols[i].g) j++;
                        if (j > i) worksheet.mergeCells(headRow1.number, i + 1, headRow1.number, j + 1);
                        i = j + 1;
                    }

                    data.forEach(row => {
                        const r = worksheet.addRow(cols.map(c => cellVal(c, row)));
                        r.eachCell({includeEmpty: true}, (cell, i) => styleValue(cell, cols[i - 1], false));
                    });

                    // Lebar kolom dari sub header & data (judul baris 1-3 dan judul grup baris 4 tidak ikut dihitung,
                    // kecuali kolom identitas yang judulnya ada di baris 4)
                    worksheet.columns.forEach((column, ci) => {
                        let maxLength = 0;
                        column.eachCell({includeEmpty: true}, cell => {
                            if (cell.row <= 3 || !cell.value) return;
                            if (cell.row === headRow1.number && cols[ci] && cols[ci].g) return;
                            const len = cell.value instanceof Date ? 10 : cell.value.toString().length;
                            maxLength = Math.max(maxLength, len);
                        });
                        // kolom proses (Cutting s/d Defect per Bagian): minimal selebar kolom "Reject", lebih lebar kalau isinya panjang (mis. Spot Cleaning)
                        column.width = cols[ci] && cols[ci].g ? Math.max(maxLength, 'Reject'.length) + 2 : maxLength + 2;
                    });
                    // judul grup harus muat di gabungan kolomnya
                    [...new Set(cols.filter(c => c.g).map(c => c.g))].forEach(g => {
                        const idx = cols.map((c, i) => c.g === g ? i : -1).filter(i => i >= 0);
                        const total = idx.reduce((a, i) => a + worksheet.getColumn(i + 1).width, 0);
                        const need = g.length + 4;
                        if (total < need) idx.forEach(i => worksheet.getColumn(i + 1).width += Math.ceil((need - total) / idx.length));
                    });

                    const footer = worksheet.addRow(cols.map(c => c.n ? sumOf(data, c.k) : ''));
                    footer.eachCell({includeEmpty: true}, (cell, i) => styleValue(cell, cols[i - 1], true));
                    // Total: gabung kolom Status sampai Tgl. Shipment
                    const lastIdCol = cols.findIndex(c => c.d) + 1;
                    footer.getCell(1).value = 'Total';
                    worksheet.mergeCells(footer.number, 1, footer.number, lastIdCol);
                    footer.getCell(1).alignment = {horizontal: 'center', vertical: 'middle'};
                    footer.getCell(1).font = {bold: true};

                    workbook.xlsx.writeBuffer().then(function(buffer) {
                        const s = v => (v || '').replace(/[^a-zA-Z0-9]/g, '_');
                        const blob = new Blob([buffer], {type: "application/octet-stream"});
                        const link = document.createElement('a');
                        link.href = window.URL.createObjectURL(blob);
                        link.download = `Monitoring Order ${s(f.buyer_filter)} ${s(f.reff_filter)} ${s(f.ws_filter)} ${s(f.color_filter)} ${s(f.size_filter)}.xlsx`;
                        link.click();

                        const elapsedTime = Math.round((new Date().getTime() - startTime) / 1000);
                        Swal.close();
                        Swal.fire({
                            title: 'Success!',
                            text: `Data has been successfully exported in ${elapsedTime} seconds.`,
                            icon: 'success',
                            confirmButtonText: 'Okay'
                        });
                    });
            }
        }
    </script>
@endsection
