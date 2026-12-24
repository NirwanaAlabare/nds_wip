@extends('layouts.index')

@section('custom-link')
<style>
    /* Semua style di-scope ke .wr supaya tidak bentrok dengan Bootstrap / AdminLTE */
    .wr {
        --ink: #18181b; --ink2: #3f3f46; --muted: #71717a; --faint: #a1a1aa;
        --line: #e4e4e0; --soft: #f6f6f4;
        --in: #5b5bd6; --in-d: #3f3d9e; --in-l: #ecebfd;
        --te: #12a594; --te-d: #0b7a6e; --te-l: #e1f5f2;
        --co: #ef6f5e; --co-d: #c24a3b; --co-l: #fdecea;
        --am: #f2a541; --am-d: #9a6412; --am-l: #fdf1df;
        --g0: #fde9c8; --g1: #f8c77e; --g2: #ee9b3b; --g3: #c8661c;
        color: var(--ink); font-size: 14px;
    }
    .wr .mono { font-family: ui-monospace, "Cascadia Mono", Consolas, monospace; }
    .wr .muted { color: var(--muted); }
    .wr .lbl { font-size: 11px; font-weight: 700; letter-spacing: .9px; text-transform: uppercase; color: var(--muted); }
    .wr button { font-family: inherit; }
    .wr .ml { margin-left: auto; }

    /* Judul */
    .wr .hero { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 10px; }
    .wr .hico { width: 34px; height: 34px; border-radius: 10px; background: linear-gradient(135deg, var(--te), var(--in)); display: grid; place-items: center; box-shadow: 0 6px 16px #5b5bd640; }
    .wr .hico svg { width: 26px; height: 26px; }
    .wr .hero h5 { margin: 0; font-weight: 700; }
    .wr .hero p { margin: 1px 0 0; font-size: 12.5px; color: var(--muted); }
    .wr .nbtn { margin-left: auto; border: 0; border-radius: 10px; padding: 8px 16px; font-size: 14px; font-weight: 700; color: #fff; cursor: pointer; background: linear-gradient(135deg, var(--in), #8a6cf0); box-shadow: 0 8px 20px #5b5bd644; }
    .wr .nbtn:hover { filter: brightness(1.08); }

    .wr .wr-card { background: #fff; border: 1px solid #e8e6f3; border-radius: 12px; box-shadow: 0 1px 2px #27264f08, 0 10px 30px #3f3d9e10; }

    /* Ringkasan */
    .wr .kpi { display: grid; grid-template-columns: minmax(0, 1.9fr) minmax(0, .8fr) minmax(0, .8fr) 240px; gap: 10px; margin-bottom: 10px; }
    .wr .tile { position: relative; overflow: hidden; border-radius: 10px; padding: 9px 14px; cursor: pointer; background: #fff; border: 1px solid var(--tb); box-shadow: 0 10px 24px var(--ts); transition: transform .15s; }
    .wr .tile:hover { transform: translateY(-2px); }
    .wr .tile:after { content: ""; position: absolute; left: 0; top: 0; bottom: 0; width: 4px; background: linear-gradient(180deg, var(--ta), var(--tc)); }
    .wr .tile .lbl { color: var(--tk); }
    .wr .tile .th { display: flex; align-items: center; gap: 8px; }
    .wr .tile .go { margin-left: auto; font-size: 11.5px; font-weight: 600; color: var(--tk); }
    .wr .tile b.big { display: block; font-size: 24px; line-height: 1.15; margin-top: 2px; font-family: ui-monospace, Consolas, monospace; color: var(--tk2); }
    .wr .tile b.big em { font-style: normal; font-family: inherit; font-size: 12.5px; font-weight: 500; color: var(--ink2); margin-left: 4px; }
    .wr .tile .sb { font-size: 12px; color: var(--ink2); }
    .wr .tile .old { margin-left: 8px; background: var(--co-l); color: var(--co-d); border-radius: 6px; padding: 2px 8px; font-size: 11.5px; white-space: nowrap; }
    .wr .t1 { --ta: var(--co); --tc: var(--am); --tb: #f6dcd6; --ts: #ef6f5e1a; --tk: var(--co-d); --tk2: #8f3326; background: linear-gradient(160deg, #fff7f4, #fff 60%); }
    .wr .t2 { --ta: var(--am); --tc: #f7c46c; --tb: #f5e3c6; --ts: #f2a5411a; --tk: var(--am-d); --tk2: #7a4e0c; background: linear-gradient(160deg, #fffaf1, #fff 60%); }
    .wr .t3 { --ta: var(--te); --tc: #4cc7b6; --tb: #cfece6; --ts: #12a5941a; --tk: var(--te-d); --tk2: #075a51; background: linear-gradient(160deg, #f2fbf9, #fff 60%); }
    .wr .tr1 { display: flex; align-items: baseline; gap: 8px; flex-wrap: wrap; }
    .wr .uin { margin-left: auto; display: flex; gap: 12px; font-size: 12.5px; font-weight: 600; }
    .wr .udot { display: inline-block; width: 9px; height: 9px; border-radius: 50%; background: var(--c); margin-right: 5px; }
    .wr .agb { display: flex; gap: 2px; height: 9px; margin: 6px 0 5px; }
    .wr .agb i { display: block; height: 100%; min-width: 3px; }
    .wr .agb i:first-child { border-radius: 4px 0 0 4px; } .wr .agb i:last-child { border-radius: 0 4px 4px 0; }
    .wr .agl { display: flex; gap: 12px; flex-wrap: wrap; align-items: center; font-size: 12px; color: var(--ink2); }
    .wr .agl span[data-ag] { cursor: pointer; border-radius: 6px; padding: 0 3px; }
    .wr .agl span[data-ag]:hover { background: var(--am-l); }
    .wr .agl b { font-size: 13px; color: var(--ink); }
    .wr .agl b:before { content: ""; display: inline-block; width: 10px; height: 10px; border-radius: 2px; background: var(--g); margin-right: 4px; vertical-align: -1px; }
    .wr .dchart { padding: 8px 12px; }
    .wr .dchart .mh { display: flex; align-items: baseline; gap: 6px; }
    .wr .dchart .mh b { margin-left: auto; font-family: ui-monospace, Consolas, monospace; font-size: 13px; }
    .wr .ch { display: flex; align-items: flex-end; gap: 2px; height: 44px; margin-top: 6px; border-bottom: 1px solid #e4e2ee; }
    .wr .ch .bk { flex: 1; height: 100%; display: flex; align-items: flex-end; justify-content: center; cursor: pointer; border-radius: 3px 3px 0 0; }
    .wr .ch .bk:hover { background: #f4f3fe; }
    .wr .ch .bk i { display: block; width: 70%; max-width: 12px; min-height: 2px; border-radius: 3px 3px 0 0; background: #a9a8ee; }
    .wr .ch .bk.td i { background: var(--in); }
    .wr .ch .bk.z i { background: #e4e2ee; }
    .wr .ch .bk.on i { background: var(--in-d); }
    .wr .mx2 { display: flex; justify-content: space-between; font-size: 10px; color: var(--faint); margin-top: 2px; }

    /* Tab */
    .wr .tabh { display: flex; gap: 4px; padding: 0 12px; border-bottom: 1px solid var(--line); background: linear-gradient(90deg, #f5f4ff, #fff7f4 60%, #f1faf8); border-radius: 12px 12px 0 0; }
    .wr .tabh > button { border: 0; background: none; padding: 10px; font-weight: 600; color: var(--muted); cursor: pointer; border-bottom: 2px solid transparent; margin-bottom: -1px; }
    .wr .tabh > button.on { color: var(--in-d); border-color: var(--in); }
    .wr .tabh > button span { font-family: ui-monospace, Consolas, monospace; font-size: 12px; margin-left: 4px; background: #ffffffb0; border-radius: 10px; padding: 1px 7px; color: var(--faint); }
    .wr .tabh > button.on span { background: var(--in); color: #fff; }
    .wr .tabh > button span.hot { background: var(--co); color: #fff; }
    .wr .tool { display: flex; gap: 6px; align-items: center; padding: 8px 14px; border-bottom: 1px solid var(--line); flex-wrap: wrap; }
    .wr .hsrch { flex: 1; min-width: 220px; max-width: 360px; border: 1px solid var(--line); border-radius: 6px; padding: 6px 10px; outline: none; }
    .wr .hsrch:focus, .wr .wsf:focus { border-color: var(--in); box-shadow: 0 0 0 3px #5b5bd61f; }
    .wr .wsf { border: 1px solid var(--line); border-radius: 6px; padding: 6px 8px; font-size: 12.5px; background: #fff; }
    .wr .chips { display: flex; gap: 4px; flex-wrap: wrap; }
    .wr .chips button { border: 1px solid var(--line); background: #fff; border-radius: 20px; padding: 4px 10px; cursor: pointer; font-size: 12.5px; font-weight: 600; color: var(--ink2); }
    .wr .chips button.on { background: var(--in-d); color: #fff; border-color: var(--in-d); }
    .wr .chips button[data-f="Pending"] { color: var(--am-d); border-color: #f5ddb4; background: var(--am-l); }
    .wr .chips button[data-f="Pending"].on { background: var(--am); border-color: var(--am); color: #3d2604; }
    .wr .chips button[data-f="Approved"] { color: var(--te-d); border-color: #bfe8e1; background: var(--te-l); }
    .wr .chips button[data-f="Approved"].on { background: var(--te); border-color: var(--te); color: #fff; }
    .wr .agf { display: flex; border: 1px solid var(--line); border-radius: 20px; overflow: hidden; background: #fff; }
    .wr .agf button { border: 0; background: none; padding: 5px 10px; font-size: 12px; font-weight: 600; color: var(--muted); cursor: pointer; }
    .wr .agf button + button { border-left: 1px solid var(--line); }
    .wr .agf button.on { background: var(--am-l); color: #7a4e0c; box-shadow: inset 0 -2px 0 var(--g2); }
    .wr .vt { display: flex; border: 1px solid var(--line); border-radius: 6px; overflow: hidden; }
    .wr .vt button { border: 0; background: #fff; padding: 6px 10px; cursor: pointer; color: var(--muted); font-size: 12.5px; font-weight: 600; }
    .wr .vt button.on { background: var(--in-d); color: #fff; }
    .wr .dr { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
    .wr .dr input[type=date] { border: 1px solid var(--line); border-radius: 6px; padding: 5px 8px; font-size: 13px; }
    .wr .pre { display: flex; border: 1px solid var(--line); border-radius: 6px; overflow: hidden; }
    .wr .pre button { border: 0; background: #fff; padding: 6px 10px; font-size: 12.5px; font-weight: 600; color: var(--muted); cursor: pointer; }
    .wr .pre button + button { border-left: 1px solid var(--line); }
    .wr .pre button.on { background: var(--in-l); color: var(--in-d); box-shadow: inset 0 -2px 0 var(--in); }
    .wr .dsearch { border: 0; border-radius: 6px; padding: 6px 14px; font-weight: 600; font-size: 13px; cursor: pointer; color: #fff; background: linear-gradient(135deg, var(--in-d), var(--in)); }
    .wr .exp { border: 0; border-radius: 6px; padding: 6px 12px; font-weight: 600; font-size: 13px; cursor: pointer; color: #fff; background: linear-gradient(135deg, var(--te), var(--te-d)); box-shadow: 0 4px 12px #12a59433; }
    .wr .exp.qgo { background: linear-gradient(135deg, var(--in), #8a6cf0); box-shadow: 0 4px 12px #5b5bd633; }
    .wr .exp:disabled { background: #d4d4d8; box-shadow: none; cursor: not-allowed; }
    .wr .hsum { display: flex; gap: 14px; padding: 6px 14px; border-bottom: 1px solid var(--line); font-size: 12.5px; color: var(--muted); flex-wrap: wrap; align-items: center; background: linear-gradient(90deg, #f7f6ff, #fff8f5 55%, #f3fbf9); }
    .wr .hsum b { color: var(--ink); font-family: ui-monospace, Consolas, monospace; }
    .wr .hsum .pill { background: #fff; border: 1px solid #ebe9f2; border-radius: 20px; padding: 2px 10px; }
    .wr .empty { padding: 36px; text-align: center; color: var(--muted); }

    /* Tabel */
    .wr .tw { overflow: auto; }
    .wr table { border-collapse: collapse; width: 100%; font-size: 13px; }
    .wr th { position: sticky; top: 0; z-index: 1; background: #f4f3fb; color: #5a589a; text-align: left; font-weight: 600; font-size: 11px; letter-spacing: .8px; text-transform: uppercase; padding: 7px 10px; border-bottom: 1px solid var(--line); white-space: nowrap; }
    .wr td { padding: 6px 10px; border-bottom: 1px solid #efefec; white-space: nowrap; vertical-align: middle; }
    .wr td.wrap2 { white-space: normal; min-width: 180px; }
    .wr .r { text-align: right; } .wr .c { text-align: center; }
    .wr tbody tr:hover td { background: #f7f6fe; }
    .wr .ri tbody tr.Pending td:first-child { box-shadow: inset 4px 0 0 var(--am); }
    .wr .ri tbody tr.Approved td:first-child { box-shadow: inset 4px 0 0 var(--te); }
    .wr .nori { font-family: ui-monospace, Consolas, monospace; font-weight: 600; color: var(--in-d); }
    .wr .sub { display: block; font-size: 11.5px; color: var(--muted); margin-top: 1px; }
    .wr .rnote { display: block; max-width: 220px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 11.5px; color: var(--am-d); }
    .wr .more { font-size: 11px; font-weight: 700; color: var(--in); background: #f0eeff; border-radius: 10px; padding: 1px 6px; }
    .wr .bct { font-size: 11.5px; font-weight: 700; border-radius: 4px; padding: 2px 7px; background: #f4f4f5; color: #52525b; }
    .wr .stt { display: inline-flex; align-items: center; gap: 5px; font-size: 12px; font-weight: 700; border-radius: 20px; padding: 3px 10px; }
    .wr .stt.Approved { background: var(--te-l); color: var(--te-d); }
    .wr .stt.Pending { background: var(--am-l); color: var(--am-d); }
    .wr .pin { border: 1px solid #ddd8fb; background: #f6f5ff; color: var(--in-d); border-radius: 6px; padding: 2px 8px; font-size: 12px; font-weight: 600; cursor: pointer; }
    .wr .acts { display: flex; gap: 5px; justify-content: center; }
    .wr .ab { width: 30px; height: 28px; border: 0; border-radius: 8px; display: grid; place-items: center; cursor: pointer; color: #fff; box-shadow: 0 2px 6px #27264f18; }
    .wr .ab:hover { filter: brightness(1.07); transform: translateY(-1px); }
    .wr .ab.ed { background: var(--in); } .wr .ab.pr { background: var(--am); color: #3d2604; } .wr .ab.bc { background: var(--te); } .wr .ab.dl { background: var(--co); }
    .wr .ab.off { visibility: hidden; }
    .wr .rchip { font-family: ui-monospace, Consolas, monospace; font-size: 11px; font-weight: 600; border-radius: 4px; padding: 1px 6px; background: #f6f5ff; border: 1px solid #ddd8fb; color: var(--in-d); }
    .wr .rchip.no { background: #fff7ed; border-color: #fed7aa; color: #c2410c; }

    /* Antrian */
    .wr .qrg { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 8px; padding: 10px 14px; }
    .wr .qrc { display: flex; gap: 10px; align-items: center; border: 1px solid color-mix(in srgb, var(--c) 22%, #fff); border-left: 4px solid var(--c); border-radius: 10px; padding: 8px 10px; background: linear-gradient(150deg, #fff 45%, color-mix(in srgb, var(--c) 8%, #fff)); cursor: pointer; transition: transform .15s; text-align: left; }
    .wr .qrc:hover { transform: translateY(-2px); box-shadow: 0 10px 20px color-mix(in srgb, var(--c) 20%, transparent); }
    .wr .qrc .tx { min-width: 0; flex: 1; }
    .wr .qrc .b { font-family: ui-monospace, Consolas, monospace; font-weight: 600; font-size: 12.5px; }
    .wr .qrc .w { font-family: ui-monospace, Consolas, monospace; font-size: 11.5px; font-weight: 600; color: var(--in-d); }
    .wr .qrc .n { font-size: 11px; color: var(--muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .wr .qrc .m { font-size: 10.5px; color: var(--faint); margin-top: 1px; white-space: nowrap; }
    .wr .qrc .s { font-family: ui-monospace, Consolas, monospace; font-weight: 700; font-size: 15px; color: color-mix(in srgb, var(--c) 80%, #18181b); white-space: nowrap; align-self: flex-start; }
    .wr .qrc .s em { font-style: normal; font-size: 11px; color: var(--muted); margin-left: 2px; }
    .wr .age { font-size: 10.5px; font-weight: 700; border-radius: 10px; padding: 0 6px; white-space: nowrap; }
    .wr .age.a0 { background: var(--g0); color: #7a4e0c; } .wr .age.a1 { background: var(--g1); color: #5c3a06; } .wr .age.a2 { background: var(--g2); color: #3d2604; } .wr .age.a3 { background: var(--g3); color: #fff; }
    .wr .qrow { cursor: pointer; }
    .wr .bcc { display: flex; align-items: center; gap: 8px; }

    /* Pager */
    .wr .pager { display: flex; align-items: center; gap: 10px; padding: 8px 14px; border-top: 1px solid var(--line); font-size: 12.5px; flex-wrap: wrap; }
    .wr .pager select { border: 1px solid var(--line); border-radius: 6px; padding: 3px 6px; }
    .wr .pg { display: flex; gap: 4px; margin: 0 auto; align-items: center; }
    .wr .pg button { min-width: 30px; height: 30px; border: 1px solid var(--line); background: #fff; border-radius: 8px; cursor: pointer; font-weight: 600; color: var(--ink2); }
    .wr .pg button.on { background: linear-gradient(135deg, var(--in-d), var(--in)); color: #fff; border-color: transparent; }
    .wr .pg button:disabled { opacity: .35; cursor: not-allowed; }

    /* Halaman transaksi */
    .wr .crumb { display: flex; align-items: center; gap: 10px; margin: 2px 0 10px; flex-wrap: wrap; }
    .wr .crumb button { border: 1px solid #dcdaf5; background: #fff; color: var(--in-d); border-radius: 20px; padding: 5px 14px; font-weight: 600; cursor: pointer; }
    .wr .crumb h5 { margin: 0; font-weight: 700; }
    .wr #trxNo:not(:empty) { font-family: ui-monospace, Consolas, monospace; font-size: 13px; color: var(--in-d); background: var(--in-l); border-radius: 6px; padding: 3px 9px; }
    .wr .ws { padding: 12px 14px; position: relative; overflow: hidden; }
    .wr .ws:before { content: ""; position: absolute; left: 0; top: 0; right: 0; height: 3px; background: linear-gradient(90deg, var(--co), var(--am), var(--te), var(--in)); }
    .wr .srow { display: grid; grid-template-columns: minmax(260px, 420px) minmax(0, 1fr); gap: 14px; align-items: center; margin-bottom: 10px; }
    .wr .inp { position: relative; }
    .wr .inp svg { position: absolute; left: 13px; top: 50%; transform: translateY(-50%); width: 18px; height: 18px; color: var(--faint); }
    .wr #scan { width: 100%; height: 38px; border-radius: 10px; border: 1px solid #d6e3f6; background: #f4f7fd; padding: 0 14px 0 40px; font-size: 15px; letter-spacing: 1px; outline: none; font-family: ui-monospace, Consolas, monospace; }
    .wr #scan:focus { background: #fff; border-color: var(--in); box-shadow: 0 0 0 4px #5b5bd61f; }
    .wr #scan::placeholder { font-family: inherit; font-size: 13.5px; letter-spacing: 0; color: var(--faint); }
    .wr .fx2 { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; justify-content: flex-end; }
    .wr .fx { font-size: 12px; color: var(--muted); background: #fafafe; border: 1px solid #ece9f5; border-radius: 8px; padding: 4px 10px; display: inline-flex; align-items: center; gap: 6px; }
    .wr .fx b { color: var(--ink); font-size: 13px; }
    .wr .fx input[type=date] { border: 1px solid var(--line); border-radius: 6px; padding: 2px 6px; font-size: 13px; }
    .wr .lmsg { display: flex; align-items: center; gap: 10px; border-radius: 8px; padding: 7px 10px; font-size: 13px; margin-bottom: 8px; border-left: 4px solid var(--faint); background: #fafaf9; }
    .wr .lmsg.ok { border-color: #15803d; background: #effbf3; }
    .wr .lmsg.warn { border-color: #ea580c; background: #fff6ee; }
    .wr .lmsg.err { border-color: #d03b3b; background: #fdeeee; }
    .wr .lmsg.info { border-color: var(--in); background: #f6f5ff; }
    .wr .lmsg button { margin-left: auto; border: 1px solid var(--line); background: #fff; border-radius: 6px; padding: 3px 10px; font-size: 12px; font-weight: 600; cursor: pointer; }
    .wr .ptool { display: flex; align-items: center; gap: 8px; margin-bottom: 6px; flex-wrap: wrap; }
    .wr .tg { display: flex; gap: 5px; align-items: center; font-size: 12.5px; color: var(--ink2); cursor: pointer; margin: 0; }
    .wr .bulk { display: flex; align-items: center; gap: 8px; padding: 6px 10px; border-radius: 10px 10px 0 0; background: #f4f4f5; color: var(--muted); font-size: 12.5px; flex-wrap: wrap; border: 1px solid #e6e3ee; border-bottom: 0; }
    .wr .bulk.on { background: linear-gradient(90deg, var(--in-d), var(--in)); color: #fff; border-color: var(--in); }
    .wr .bulk b { font-family: ui-monospace, Consolas, monospace; font-size: 15px; }
    .wr .bulk .nr { background: #fff7ed; color: #c2410c; border-radius: 10px; padding: 1px 8px; font-size: 11.5px; font-weight: 700; }
    .wr .bulk button { border: 0; border-radius: 8px; padding: 6px 14px; font-size: 13px; font-weight: 700; cursor: pointer; background: var(--am); color: #3d2604; box-shadow: 0 3px 10px #0002; }
    .wr .bulk button:disabled { opacity: .5; cursor: not-allowed; }
    .wr .pick { max-height: 430px; overflow: auto; border: 1px solid #e8e6f3; border-top: 0; border-radius: 0 0 10px 10px; }
    .wr .pick input[type=checkbox] { accent-color: var(--in); width: 16px; height: 16px; cursor: pointer; }
    .wr .pick tr.rw { cursor: pointer; }
    .wr .pick tr.rw.sel td { background: #f5f4ff; }
    .wr .pick tr.rw.sel td:first-child { box-shadow: inset 4px 0 0 var(--in); }
    .wr .pick tr.rw:not(.sel) td { color: #71717a; }
    .wr .pick tr.rw.last td { background: #eef6ff; }
    .wr .pick tr.rw.nogd td { background: #fef4f4; }
    .wr .pick tr.rw.napr td { background: #fffaf0; }
    .wr .pick tr.rw.napr { cursor: not-allowed; }
    .wr .nap, .wr-mo .nap { display: inline-block; font-size: 10.5px; font-weight: 700; border-radius: 10px; padding: 0 7px; margin-left: 6px; white-space: nowrap; background: #fef2f2; color: #b91c1c; border: 1px solid #fbcaca; font-family: inherit; }
    .wr .clamp { max-width: 300px; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; font-size: 12px; }
    .wr .qin { width: 84px; border: 1px solid var(--line); border-radius: 6px; padding: 3px 6px; text-align: right; font-family: ui-monospace, Consolas, monospace; font-weight: 600; outline: none; }
    .wr .qin.df { border-color: #f59e0b; background: #fff8eb; color: #b45309; }
    .wr .rkb { min-width: 110px; border: 1px solid var(--line); background: #fff; border-radius: 6px; padding: 4px 8px; font-family: ui-monospace, Consolas, monospace; font-size: 12px; font-weight: 700; cursor: pointer; color: var(--faint); text-align: left; }
    .wr .rkb.set { border-color: #c4b5fd; background: #f6f5ff; color: var(--in-d); }
    .wr .rkb.miss { border: 1.5px dashed #f59e0b; background: #fff8eb; color: #b45309; }
    .wr .rkb:not(:disabled):hover { border-color: var(--in); color: var(--in-d); }
    .wr .rkb:disabled { cursor: default; }
    .wr .qin:disabled { background: #f6f6f8; border-color: #efeef4; }

    /* Pemilih rak (popup) */
    .wr-mo .rpq { display: flex; gap: 6px; align-items: center; flex-wrap: wrap; margin-bottom: 10px; font-size: 12.5px; color: #71717a; }
    .wr-mo .rpq input { flex: 1; min-width: 220px; border: 2px solid #d9d6fb; border-radius: 8px; padding: 8px 10px; font-family: ui-monospace, Consolas, monospace; font-size: 14px; outline: none; }
    .wr-mo .rpq input:focus { border-color: #5b5bd6; }
    .wr-mo .rpc { border: 1px solid #c4b5fd; background: #f6f5ff; color: #3f3d9e; border-radius: 20px; padding: 4px 11px; font-family: ui-monospace, Consolas, monospace; font-weight: 700; font-size: 12px; cursor: pointer; }
    .wr-mo .rpg { display: grid; grid-template-columns: repeat(auto-fill, minmax(118px, 1fr)); gap: 6px; max-height: 50vh; overflow: auto; padding: 2px; }
    .wr-mo .rpb { border: 1.5px solid #d1fae5; background: #f0fdf6; border-radius: 8px; padding: 8px 6px; cursor: pointer; font-family: ui-monospace, Consolas, monospace; font-size: 12.5px; font-weight: 700; color: #18181b; }
    .wr-mo .rpb:hover, .wr-mo .rpb.first { border-color: #5b5bd6; background: #f6f5ff; color: #3f3d9e; }
    .wr-mo .rpb.cur { box-shadow: 0 0 0 2px #5b5bd6; }
    .wr-mo .rpn { font-size: 12px; color: #71717a; margin-top: 8px; }
    .wr .un { font-size: 11.5px; font-weight: 700; margin-left: 3px; }
    .wr .cv { display: block; font-size: 10.5px; color: var(--muted); }
    .wr .notebox { margin-top: 10px; border: 1px solid #e8e6f3; border-radius: 10px; padding: 8px 12px 10px; background: #fbfaff; }
    .wr .notebox label { display: block; font-size: 11px; font-weight: 700; letter-spacing: .9px; text-transform: uppercase; color: #6c6a9c; margin-bottom: 5px; }
    .wr .notebox textarea { width: 100%; resize: vertical; border: 1px solid var(--line); border-radius: 8px; padding: 8px 10px; font-size: 13px; outline: none; min-height: 60px; }
    .wr .wact { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin: 10px -14px -12px; padding: 10px 14px; border-top: 1px solid var(--line); }
    .wr .wact .tot { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; font-size: 12.5px; color: var(--muted); }
    .wr .wact .tot > b { font-family: ui-monospace, Consolas, monospace; font-size: 20px; color: var(--ink); }
    .wr .qsum { display: flex; gap: 6px; flex-wrap: wrap; }
    .wr .qsum span { border: 1px solid color-mix(in srgb, var(--c) 30%, #fff); border-left: 4px solid var(--c); border-radius: 8px; padding: 3px 8px; font-size: 12px; background: color-mix(in srgb, var(--c) 6%, #fff); }
    .wr .ghost { border: 1px solid var(--line); background: #fff; border-radius: 8px; padding: 8px 14px; cursor: pointer; font-weight: 600; font-size: 13px; color: var(--ink2); }
    .wr .btn-save { border: 0; border-radius: 8px; padding: 9px 20px; font-weight: 700; cursor: pointer; background: linear-gradient(135deg, var(--te), var(--te-d)); color: #fff; box-shadow: 0 6px 16px #12a59433; font-size: 13.5px; }
    .wr .btn-save:disabled { background: #d4d4d8; box-shadow: none; cursor: not-allowed; }

    /* Halaman: dashboard / transaksi */
    .wr:not(.mode-trx) #pgTrx { display: none; }
    .wr.mode-trx #pgDash { display: none; }

    /* Loading area tab */
    .wr .spin { display: inline-block; width: 18px; height: 18px; border: 3px solid #e0dcf5; border-top-color: var(--in); border-radius: 50%; animation: wr-spin .7s linear infinite; vertical-align: middle; }
    @keyframes wr-spin { to { transform: rotate(360deg); } }
    .wr .loading-box { display: flex; align-items: center; justify-content: center; gap: 10px; padding: 36px; color: var(--muted); }
    .wr #pane { position: relative; min-height: 120px; }
    .wr #pane.is-loading > *:not(.tool) { opacity: .45; pointer-events: none; }

    /* Modal */
    .wr-mo { position: fixed; inset: 0; background: #18181b70; display: none; align-items: center; justify-content: center; z-index: 1060; padding: 20px; }
    .wr-mo.on { display: flex; }
    .wr-mo .mbox { background: #fff; border-radius: 14px; width: 100%; max-width: 620px; max-height: 90vh; overflow: auto; box-shadow: 0 24px 60px #0004; color: #18181b; font-size: 14px; }
    .wr-mo .mbox.sm { max-width: 460px; }
    .wr-mo .mhd { display: flex; gap: 14px; align-items: flex-start; padding: 14px 18px; color: #fff; border-radius: 14px 14px 0 0; background: linear-gradient(135deg, var(--c, #3f3d9e), color-mix(in srgb, var(--c, #3f3d9e) 65%, #18181b)); }
    .wr-mo .mhd h3 { margin: 6px 0 2px; font-family: ui-monospace, Consolas, monospace; font-size: 20px; }
    .wr-mo .mhd p { margin: 0; font-size: 13px; opacity: .92; }
    .wr-mo .mhd .ub { font-size: 11px; font-weight: 700; letter-spacing: 1px; background: #ffffff30; border-radius: 20px; padding: 3px 9px; }
    .wr-mo .mx { margin-left: auto; border: 0; background: #ffffff26; color: #fff; width: 32px; height: 32px; border-radius: 8px; cursor: pointer; flex: none; }
    .wr-mo .mbd { padding: 14px 18px; line-height: 1.5; }
    .wr-mo .kvs { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
    .wr-mo .kvs div { border: 1px solid #e4e4e0; border-radius: 10px; padding: 7px 11px; min-width: 0; }
    .wr-mo .kvs small { display: block; font-size: 10.5px; font-weight: 600; letter-spacing: .8px; text-transform: uppercase; color: #71717a; }
    .wr-mo .kvs b { display: block; font-size: 14px; margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .wr-mo .kvs .main { border-color: var(--c); background: color-mix(in srgb, var(--c) 7%, #fff); }
    .wr-mo .rchip { display: inline-block; font-family: ui-monospace, Consolas, monospace; font-size: 11.5px; font-weight: 600; border-radius: 4px; padding: 1px 6px; margin: 2px; background: #f6f5ff; border: 1px solid #ddd8fb; color: #3f3d9e; }
    .wr-mo .mft { display: flex; align-items: center; gap: 8px; padding: 10px 18px; border-top: 1px solid #e4e4e0; font-size: 12.5px; color: #71717a; background: #fafaf9; border-radius: 0 0 14px 14px; }
    .wr-mo .mft .sp { margin-left: auto; }
    .wr-mo .mft button { border: 1px solid #e4e4e0; background: #fff; border-radius: 8px; padding: 7px 14px; font-weight: 600; cursor: pointer; font-size: 13px; }
    .wr-mo .mft button.g { background: #12a594; border-color: #12a594; color: #fff; }
    .wr-mo .mft button.b { background: #5b5bd6; border-color: #5b5bd6; color: #fff; }
    .wr-mo .mft button.d { background: #ef6f5e; border-color: #ef6f5e; color: #fff; }
    .wr-mo .mft button.y { background: #f2a541; border-color: #f2a541; }
    .wr-mo .okh { text-align: center; padding: 22px 20px 12px; background: linear-gradient(160deg, #e1f5f2, #f4f3ff 60%, #fff6f3); border-radius: 14px 14px 0 0; }
    .wr-mo .okh .ck { width: 56px; height: 56px; border-radius: 50%; margin: 0 auto 10px; background: linear-gradient(135deg, #12a594, #4cc7b6); color: #fff; display: grid; place-items: center; font-size: 26px; box-shadow: 0 0 0 8px #12a59422; }
    .wr-mo .okh .no { font-family: ui-monospace, Consolas, monospace; font-size: 24px; font-weight: 700; margin: 4px 0; }

    /* Toast */
    .wr-toast { position: fixed; left: 50%; bottom: 24px; transform: translate(-50%, 120px); opacity: 0; z-index: 1070; padding: 10px 16px; border-radius: 8px; color: #fff; background: linear-gradient(135deg, #18181b, #3f3d9e); transition: transform .2s, opacity .2s; white-space: nowrap; }
    .wr-toast.on { transform: translate(-50%, 0); opacity: 1; }

    @media (max-width: 1250px) { .wr .kpi { grid-template-columns: 1fr 1fr; } .wr .kpi .t1 { grid-column: 1 / -1; } }
    @media (max-width: 800px) { .wr .srow { grid-template-columns: 1fr; } .wr .fx2 { justify-content: flex-start; } }
</style>
@endsection

@section('content')
    <div class="wr mb-3" id="wr">
        {{-- ================= Halaman 1: Dashboard ================= --}}
        <div id="pgDash">
            <div class="hero">
                <div class="hico">
                    <svg viewBox="0 0 40 40"><rect x="6" y="6" width="28" height="28" rx="3" fill="none" stroke="#fff" stroke-width="2"/><path d="M6 20h28M6 13h28M6 27h28" stroke="#ffffff88" stroke-width="1.5"/><circle cx="16" cy="16.5" r="3.2" fill="#fff"/><circle cx="24" cy="23.5" r="3.2" fill="#fde68a"/></svg>
                </div>
                <div>
                    <h5 class="text-sb">Penerimaan Retur Fabric dari Cutting</h5>
                    <p>Terima roll retur dari Cutting, tentukan rak, simpan jadi GK/RI</p>
                </div>
                <button class="nbtn" id="btnNew">＋ Penerimaan Baru</button>
            </div>

            <div class="kpi">
                <div id="sum" style="display:contents"><div class="loading-box"><span class="spin"></span> Memuat…</div></div>
                <section class="wr-card dchart" id="dchart"></section>
            </div>

            <section class="wr-card" id="main">
                <div class="tabh" id="tabh">
                    <button data-t="ri" class="on">Daftar RI<span id="cRI">0</span></button>
                    <button data-t="q">Antrian dari Cutting<span id="cQ">0</span></button>
                </div>
                <div id="pane"><div class="loading-box"><span class="spin"></span> Memuat data…</div></div>
            </section>
        </div>

        {{-- ================= Halaman 2: Form penerimaan ================= --}}
        <div id="pgTrx">
            <div class="crumb">
                <button id="btnBack">‹ Dashboard</button><span class="muted">/</span>
                <h5 id="trxT">Penerimaan Baru</h5><span id="trxNo"></span>
            </div>
            <section class="wr-card ws">
                <div class="srow">
                    <div class="inp">
                        <input id="scan" autocomplete="off" placeholder="Scan barcode roll / kode rak (opsional)">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2M7 8v8M10 8v8M13 8v8M17 8v8"/></svg>
                    </div>
                    <div class="fx2" id="trxF"></div>
                </div>
                <div id="res"></div>
            </section>
        </div>

    </div>

    <div class="wr-toast" id="toast"></div>
    <div class="wr-mo" id="mo"><div class="mbox" id="mbox"></div></div>
@endsection

@section('custom-script')
    <script>
        /* =========================================================
         * URL dan data dasar
         * ========================================================= */
        const URL_SUMMARY = '{{ route('summary-terima-retur-cutting') }}';
        const URL_QUEUE   = '{{ route('queue-terima-retur-cutting') }}';
        const URL_RI      = '{{ route('ri-list-terima-retur-cutting') }}';
        const URL_FORM    = '{{ route('form-terima-retur-cutting') }}';
        const URL_CEK     = '{{ route('cek-terima-retur-cutting') }}';
        const URL_STORE   = '{{ route('store-terima-retur-cutting') }}';
        const URL_UPDATE  = '{{ route('update-terima-retur-cutting') }}';
        const URL_DESTROY = '{{ route('destroy-terima-retur-cutting') }}';
        const URL_PRINT   = '{{ route('pdfbpb-inmaterial') }}';
        const URL_LABEL   = 'http://10.10.5.62:8080/erp/pages/forms/pdfBarcode_whs.php';
        const CSRF        = '{{ csrf_token() }}';
        const ME          = @json(Auth::user()->name);
        const MIN_TGL     = @json($minTgl);
        const LOKASI      = new Set(@json($lokasi));
        const TIPE_BC = 'INHOUSE', SUPPLIER = 'Production - Cutting';

        // Satuan: Y = yard, M = meter, K = kg, O = lainnya
        const UNIT = {
            Y: { name: 'YARD',  short: 'yd', color: '#2a78d6', dark: '#1d5ba6', max: 120 },
            M: { name: 'METER', short: 'm',  color: '#eb6834', dark: '#b84a1c', max: 100 },
            K: { name: 'KG',    short: 'kg', color: '#1baf7a', dark: '#12855c', max: 25 },
            O: { name: '-',     short: '',   color: '#71717a', dark: '#3f3f46', max: 100 },
        };
        const YARD_TO_METER = 0.9144;
        const UMUR = ['Hari ini', '1 hari', '2 hari', '≥3 hari'];

        /* =========================================================
         * Fungsi bantu kecil
         * ========================================================= */
        function el(id) { return document.getElementById(id); }
        function round2(v) { return Math.round(v * 100) / 100; }
        function fmt(v, digit = 2) { return Number(v || 0).toLocaleString('id-ID', { maximumFractionDigits: digit }); }
        function esc(s) { return String(s ?? '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c])); }
        function pad(n) { return String(n).padStart(2, '0'); }
        function toDate(s) { return new Date(String(s).replace(' ', 'T')); }
        function dateKey(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
        function timeText(d) { return pad(d.getHours()) + ':' + pad(d.getMinutes()); }
        function dateText(d) { return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short' }); }
        function today() { return dateKey(new Date()); }

        function loading(show) { el('loading').classList.toggle('d-none', !show); }
        function paneLoading(show) { el('pane').classList.toggle('is-loading', show); }

        // Pesan error dari server (validasi Laravel / abort)
        function errMsg(xhr, def) { return (xhr.responseJSON && xhr.responseJSON.message) || def; }

        function unitCode(unit) {
            unit = String(unit || '').toUpperCase();
            if (unit == 'YARD' || unit == 'YRD') return 'Y';
            if (unit == 'METER') return 'M';
            if (unit == 'KGM' || unit == 'KG') return 'K';
            return 'O';
        }
        function qtyText(v, unit) { const u = unitCode(unit); return fmt(v) + ' ' + (UNIT[u].short || String(unit || '').toLowerCase()); }

        // Teks konversi kecil di bawah qty (yard -> meter, meter -> yard)
        function convText(v, unit) {
            const u = unitCode(unit);
            if (u == 'Y') return '≈ ' + fmt(round2(v * YARD_TO_METER)) + ' m';
            if (u == 'M') return '≈ ' + fmt(round2(v / YARD_TO_METER)) + ' yd';
            return '';
        }

        function parseQty(s) {
            s = String(s).trim().replace(/\s/g, '');
            if (!s) return NaN;
            if (s.includes(',')) s = s.replace(/\./g, '').replace(',', '.');
            return Number(s);
        }

        // Retur baru bisa diterima setelah di-approve (roll yang sudah ada di RI yang diedit tetap boleh)
        function isApproved(r) { return !!r.approved || !!r.sudah_di_ri; }
        function canReceive(r) { return r.ada_data_gudang && isApproved(r); }
        function napTag() { return '<span class="nap" title="Retur belum di-approve, belum bisa diterima">Belum approve</span>'; }

        function ageTag(n) { return `<span class="age a${Math.min(3, n)}">${n == 0 ? 'Hari ini' : n + ' hari'}</span>`; }

        // Roll kecil (gambar SVG), besar kecilnya mengikuti qty
        function miniRoll(unit, qty, size = 40) {
            const c = UNIT[unitCode(unit)], h = size / 2, r0 = size * 0.12;
            const R = size * 0.24 + (h - 1 - size * 0.24) * Math.sqrt(Math.min(1, Math.max(0, qty) / c.max));
            let rings = '';
            for (let k = 1; k <= 3; k++) rings += `<circle cx="${h}" cy="${h}" r="${r0 + (R - r0) * k / 4}" fill="none" stroke="#ffffff55"/>`;
            return `<svg width="${size}" height="${size}" viewBox="0 0 ${size} ${size}" style="flex:none">
                <circle cx="${h}" cy="${h}" r="${h - 1}" fill="none" stroke="#e4e4e0" stroke-dasharray="2 3"/>
                <circle cx="${h}" cy="${h}" r="${R}" fill="${c.color}"/>${rings}
                <circle cx="${h}" cy="${h}" r="${r0}" fill="#fff" stroke="${c.dark}" stroke-width="1.5"/></svg>`;
        }

        // Total qty per satuan, contoh [{satuan:'YRD', n:3, qty:120}]
        function totalPerSatuan(list, qtyField) {
            const map = {};
            list.forEach(r => {
                const s = r.satuan || '-';
                map[s] = map[s] || { satuan: s, n: 0, qty: 0 };
                map[s].n++;
                map[s].qty = round2(map[s].qty + Number(r[qtyField] || 0));
            });
            return Object.values(map);
        }
        function qsumHtml(list) {
            return list.map(t => `<span style="--c:${UNIT[unitCode(t.satuan)].color}">${t.n} · <b>${fmt(t.qty)}</b> ${esc(t.satuan)}</span>`).join('');
        }

        /* =========================================================
         * State halaman
         * ========================================================= */
        let TAB = 'ri';
        // Daftar RI
        let RI_PAGE = 1, RI_PER = 20, RI_STATUS = 'all', RI_SEARCH = '', riData = null;
        let DATE_FROM = dateKey(new Date(Date.now() - 6 * 864e5)), DATE_TO = today(), DATE_PRESET = '7';
        // Antrian
        let Q_PAGE = 1, Q_PER = 40, Q_SEARCH = '', Q_WS = '', Q_UMUR = -1, Q_VIEW = 'grid', qData = null;
        // Isi form penerimaan (null = sedang di dashboard). Lihat penjelasan di bagian "Form penerimaan".
        let FORM = null;
        let saving = false;

        const scan = el('scan'), res = el('res');

        /* =========================================================
         * Pindah halaman: dashboard <-> form
         * ========================================================= */
        function showPage(page) {
            el('wr').classList.toggle('mode-trx', page == 'trx');
            window.scrollTo({ top: 0 });
        }

        /* =========================================================
         * Ringkasan + grafik 14 hari
         * ========================================================= */
        function loadSummary() {
            $.get(URL_SUMMARY, function (d) {
                const perSatuan = Object.entries(d.antrian_per_satuan);
                const umurAll = d.antrian_umur.reduce((a, b) => a + b, 0);
                const terlama = d.antrian_terlama ? Math.round((toDate(today() + ' 00:00') - toDate(d.antrian_terlama + ' 00:00')) / 864e5) : 0;

                el('sum').innerHTML = `
                    <div class="tile t1" id="s1">
                        <div class="th"><span class="lbl">Antrian dari Cutting</span>
                            ${d.antrian_roll ? `<span class="old">⏱ Terlama <b>${terlama == 0 ? 'hari ini' : terlama + ' hari'}</b> (sejak ${dateText(toDate(d.antrian_terlama + ' 00:00'))})</span>` : ''}
                            <span class="go">Lihat antrian →</span></div>
                        <div class="tr1"><b class="big">${fmt(d.antrian_roll, 0)}<em>roll menunggu diterima · ${d.antrian_ws} WS</em></b>
                            <span class="uin">${perSatuan.map(([s, n]) => `<span><i class="udot" style="--c:${UNIT[unitCode(s)].color}"></i>${n} ${esc(s.toLowerCase())}</span>`).join('')}</span></div>
                        <div class="agb">${d.antrian_umur.map((n, i) => n ? `<i style="flex:${n};background:var(--g${i})" title="${n} roll menunggu ${UMUR[i].toLowerCase()}"></i>` : '').join('') || (umurAll ? '' : '<i style="flex:1;background:#f1eff6"></i>')}</div>
                        <div class="agl"><span class="muted">Lama menunggu:</span>${d.antrian_umur.map((n, i) => `<span data-ag="${i}" style="--g:var(--g${i})"><b>${n}</b> ${UMUR[i]}</span>`).join('')}</div>
                    </div>
                    <div class="tile t2" id="s2"><div class="th"><span class="lbl">RI Pending</span><span class="go">Lihat →</span></div>
                        <b class="big">${fmt(d.ri_pending, 0)}<em>RI</em></b><div class="sb">${fmt(d.ri_pending_roll, 0)} roll · menunggu approve</div></div>
                    <div class="tile t3" id="s3"><div class="th"><span class="lbl">Diterima hari ini</span><span class="go">Lihat →</span></div>
                        <b class="big">${fmt(d.ri_today, 0)}<em>RI</em></b><div class="sb">${fmt(d.ri_today_roll, 0)} roll masuk rak</div></div>`;

                el('cQ').textContent = d.antrian_roll;
                el('cQ').classList.toggle('hot', d.antrian_roll > 0);

                el('s1').onclick = function (e) {
                    const ag = e.target.closest('[data-ag]');
                    Q_UMUR = ag ? +ag.dataset.ag : -1; Q_PAGE = 1;
                    openTab('q');
                };
                el('s2').onclick = function () {
                    RI_STATUS = 'Pending'; DATE_FROM = d.ri_pending_terlama || today(); DATE_TO = today(); DATE_PRESET = ''; RI_PAGE = 1;
                    openTab('ri');
                };
                el('s3').onclick = function () {
                    RI_STATUS = 'all'; DATE_FROM = DATE_TO = today(); DATE_PRESET = 'today'; RI_PAGE = 1;
                    openTab('ri');
                };

                renderChart(d.chart);
            });
        }

        function renderChart(chart) {
            const map = {};
            chart.forEach(c => map[c.tanggal] = c);
            const days = [];
            for (let i = 13; i >= 0; i--) {
                const d = new Date(Date.now() - i * 864e5), k = dateKey(d);
                days.push({ d, k, roll: map[k] ? +map[k].roll : 0, ri: map[k] ? +map[k].ri : 0 });
            }
            const max = Math.max(1, ...days.map(x => x.roll));
            const total = days.reduce((a, x) => a + x.roll, 0);
            const sel = DATE_FROM == DATE_TO ? DATE_FROM : '';

            el('dchart').innerHTML = `<div class="mh"><span class="lbl">Roll diterima · 14 hari</span><b>${total} <span class="muted" style="font-size:11px">roll</span></b></div>
                <div class="ch">${days.map(x => `<div class="bk ${x.k == today() ? 'td' : ''} ${x.roll ? '' : 'z'} ${x.k == sel ? 'on' : ''}" data-d="${x.k}"
                    title="${dateText(x.d)} · ${x.roll} roll · ${x.ri} RI (klik untuk lihat RI tanggal ini)"><i style="height:${Math.max(4, x.roll / max * 100)}%"></i></div>`).join('')}</div>
                <div class="mx2"><span>${dateText(days[0].d)}</span><span>Hari ini</span></div>`;

            el('dchart').querySelectorAll('.bk').forEach(b => b.onclick = function () {
                RI_STATUS = 'all'; DATE_FROM = DATE_TO = b.dataset.d; DATE_PRESET = b.dataset.d == today() ? 'today' : ''; RI_PAGE = 1;
                openTab('ri');
            });
        }

        /* =========================================================
         * Tab
         * ========================================================= */
        function openTab(tab) {
            TAB = tab;
            el('tabh').querySelectorAll('button').forEach(b => b.classList.toggle('on', b.dataset.t == TAB));
            if (TAB == 'ri') loadRI(); else loadQueue();
        }
        el('tabh').querySelectorAll('button').forEach(b => b.onclick = () => openTab(b.dataset.t));

        function pagerHtml(page, lastPage, perOptions, per, total, label) {
            const from = total ? (page - 1) * per + 1 : 0, to = Math.min(total, page * per);
            const nums = [];
            for (let i = 1; i <= lastPage; i++) {
                if (i == 1 || i == lastPage || Math.abs(i - page) <= 2) nums.push(i);
                else if (nums[nums.length - 1] != '…') nums.push('…');
            }
            return `<div class="pager"><span class="muted">Per halaman</span>
                <select class="per">${perOptions.map(n => `<option ${n == per ? 'selected' : ''}>${n}</option>`).join('')}</select>
                <div class="pg">
                    <button data-p="${page - 1}" ${page == 1 ? 'disabled' : ''}>‹</button>
                    ${nums.map(p => p == '…' ? '<span>…</span>' : `<button data-p="${p}" class="${p == page ? 'on' : ''}">${p}</button>`).join('')}
                    <button data-p="${page + 1}" ${page == lastPage ? 'disabled' : ''}>›</button>
                </div>
                <span class="muted">Menampilkan <b style="color:var(--ink)">${fmt(from, 0)}–${fmt(to, 0)}</b> dari ${fmt(total, 0)} ${label}</span></div>`;
        }

        /* =========================================================
         * Tab 1: Daftar RI (server-side)
         * ========================================================= */
        function riParams() {
            return { date_from: DATE_FROM, date_to: DATE_TO, search: RI_SEARCH, status: RI_STATUS };
        }

        function loadRI() {
            const params = riParams();
            params.page = RI_PAGE;
            params.per_page = RI_PER;

            if (TAB == 'ri') paneLoading(true);
            $.get(URL_RI, params, function (data) {
                riData = data;
                el('cRI').textContent = data.count.all;
                if (TAB == 'ri') renderRI();
            }).fail(function () {
                toast('Gagal memuat daftar RI.');
            }).always(function () {
                paneLoading(false);
            });
        }

        // Ringkasan isi 1 RI: daftar WS, qty per satuan, rak
        function riInfo(ri) {
            const ws = [...new Set(ri.lines.map(l => l.no_ws))];
            const rak = {};
            ri.lines.forEach(l => rak[l.kode_lok] = (rak[l.kode_lok] || 0) + 1);
            const qty = totalPerSatuan(ri.lines, 'qty_aktual');
            return { ws, rak, qty, qtyText: qty.map(t => fmt(t.qty) + ' ' + (UNIT[unitCode(t.satuan)].short || t.satuan)).join(' · ') };
        }

        function renderRI() {
            const data = riData;
            const totalRoll = data.per_satuan.reduce((a, p) => a + Number(p.total_roll), 0);

            const body = `<div class="tw"><table class="ri"><thead><tr><th>No RI</th><th>Tgl RI</th><th>WS</th><th>Tipe BC</th><th>Supplier</th><th>User</th><th class="c">Lokasi</th><th>Status</th><th class="c">Action</th></tr></thead><tbody>
                ${data.data.map(ri => {
                    const info = riInfo(ri), pending = ri.status == 'Pending';
                    return `<tr class="${ri.status}" data-id="${ri.id}">
                        <td><span class="nori">${esc(ri.no_dok)}</span>${ri.deskripsi ? `<span class="rnote" title="${esc(ri.deskripsi)}">📝 ${esc(ri.deskripsi)}</span>` : ''}</td>
                        <td class="mono">${esc(ri.tgl_dok)}</td>
                        <td><span class="mono" style="font-weight:600">${esc(info.ws[0] || '-')}</span>${info.ws.length > 1 ? ` <span class="more" title="${esc(info.ws.join('\n'))}">+${info.ws.length - 1} WS</span>` : ''}
                            <span class="sub">${ri.lines.length} roll · ${info.qtyText}</span></td>
                        <td><span class="bct">${TIPE_BC}</span></td><td>${SUPPLIER}</td>
                        <td><b style="font-weight:600">${esc(ri.created_by)}</b><span class="sub mono">${esc(ri.created_at || '')}</span></td>
                        <td class="c"><button class="pin" data-a="lok" title="${esc(Object.entries(info.rak).map(([k, v]) => k + ': ' + v + ' roll').join('\n'))}">📍 ${Object.keys(info.rak).length} rak</button></td>
                        <td><span class="stt ${ri.status}">${pending ? '● ' : '✓ '}${ri.status}</span></td>
                        <td><div class="acts">
                            <button class="ab ed ${pending ? '' : 'off'}" data-a="ed" title="Edit"><i class="fa-solid fa-pen-to-square"></i></button>
                            <button class="ab pr" data-a="pr" title="Print bukti RI"><i class="fa-solid fa-print"></i></button>
                            <button class="ab bc" data-a="bc" title="Cetak label barcode roll"><i class="fa-solid fa-barcode"></i></button>
                            <button class="ab dl ${pending ? '' : 'off'}" data-a="dl" title="Hapus RI"><i class="fa-solid fa-trash"></i></button>
                        </div></td></tr>`;
                }).join('') || '<tr><td colspan="9" class="empty">Tidak ada RI di rentang tanggal ini.</td></tr>'}
                </tbody></table></div>`;

            el('pane').innerHTML = `
                <div class="tool">
                    <input type="text" class="hsrch" id="lq" placeholder="Cari No RI, WS, user, barcode, rak…" value="${esc(RI_SEARCH)}">
                    <div class="dr">
                        <div class="pre">${[['today', 'Hari ini'], ['7', '7 hari'], ['month', 'Bulan ini']].map(([k, l]) => `<button data-p="${k}" class="${DATE_PRESET == k ? 'on' : ''}">${l}</button>`).join('')}</div>
                        <input type="date" id="dFrom" value="${DATE_FROM}"><span class="muted">–</span><input type="date" id="dTo" value="${DATE_TO}">
                        <button class="dsearch" id="dSearch">🔍 Search</button>
                    </div>
                    <div class="chips">${[['all', 'Semua'], ['Pending', 'Pending'], ['Approved', 'Approved']].map(([k, l]) => `<button data-f="${k}" class="${RI_STATUS == k ? 'on' : ''}">${l} ${data.count[k]}</button>`).join('')}</div>
                    <button class="exp ml" id="expRI" ${data.total ? '' : 'disabled'}>⭳ Export</button>
                </div>
                <div class="hsum"><span><b>${fmt(data.total, 0)}</b> RI</span><span><b>${fmt(totalRoll, 0)}</b> roll</span>
                    ${data.per_satuan.map(p => `<span class="pill"><i class="udot" style="--c:${UNIT[unitCode(p.satuan)].color}"></i>${esc(p.satuan)} <b>${fmt(p.total_qty)}</b></span>`).join('')}
                    <span class="ml">${dateText(toDate(DATE_FROM + ' 00:00'))} – ${dateText(toDate(DATE_TO + ' 00:00'))}</span></div>
                ${body}
                ${pagerHtml(data.page, data.last_page, [10, 20, 50], RI_PER, data.total, 'RI')}`;

            // Event
            let timer = null;
            el('lq').oninput = function () {
                clearTimeout(timer);
                timer = setTimeout(() => { RI_SEARCH = el('lq').value; RI_PAGE = 1; loadRI(); }, 400);
            };
            el('pane').querySelectorAll('.pre button').forEach(b => b.onclick = () => setPreset(b.dataset.p));
            el('dSearch').onclick = applyDate;
            ['dFrom', 'dTo'].forEach(id => el(id).onkeydown = e => { if (e.key == 'Enter') applyDate(); });
            el('pane').querySelectorAll('.chips button').forEach(b => b.onclick = () => { RI_STATUS = b.dataset.f; RI_PAGE = 1; loadRI(); });
            el('pane').querySelectorAll('.pg button[data-p]').forEach(b => b.onclick = () => { RI_PAGE = +b.dataset.p; loadRI(); });
            el('pane').querySelector('.per').onchange = function () { RI_PER = +this.value; RI_PAGE = 1; loadRI(); };
            el('expRI').onclick = exportRI;
            el('pane').querySelectorAll('tr[data-id] [data-a]').forEach(b => b.onclick = function () {
                const ri = data.data.find(x => x.id == b.closest('tr').dataset.id);
                riAction(b.dataset.a, ri);
            });

            if (RI_SEARCH) { const n = el('lq'); n.focus(); n.setSelectionRange(n.value.length, n.value.length); }
            renderChartSelection();
        }

        function riAction(action, ri) {
            if (action == 'ed') openForm(ri.id);
            if (action == 'pr') window.open(URL_PRINT + '/' + ri.id, '_blank');
            if (action == 'bc') window.open(URL_LABEL + '?id=' + ri.id + "&mode='barcode'", '_blank');
            if (action == 'dl') openDelete(ri);
            if (action == 'lok') openLokasi(ri);
        }

        // Tandai batang grafik yang sedang difilter
        function renderChartSelection() {
            el('dchart').querySelectorAll('.bk').forEach(b => b.classList.toggle('on', DATE_FROM == DATE_TO && b.dataset.d == DATE_FROM));
        }

        function setPreset(preset) {
            const t = new Date();
            DATE_TO = dateKey(t);
            if (preset == 'today') DATE_FROM = dateKey(t);
            if (preset == '7') DATE_FROM = dateKey(new Date(t.getTime() - 6 * 864e5));
            if (preset == 'month') DATE_FROM = dateKey(new Date(t.getFullYear(), t.getMonth(), 1));
            DATE_PRESET = preset; RI_PAGE = 1;
            loadRI();
        }

        function applyDate() {
            const from = el('dFrom').value, to = el('dTo').value;
            if (!from || !to) { toast('Isi tanggal dari dan sampai dulu'); return; }
            if (from > to) { toast('Tanggal "dari" tidak boleh lebih besar dari "sampai"'); return; }
            DATE_FROM = from; DATE_TO = to; DATE_PRESET = ''; RI_PAGE = 1;
            loadRI();
        }

        // Export Excel: file dibuat di server (filter sama dengan yang tampil)
        function exportRI() {
            window.location = '{{ route('export-terima-retur-cutting') }}?' + $.param(riParams());
            toast('Menyiapkan file Excel…');
        }

        /* =========================================================
         * Tab 2: Antrian dari Cutting
         * ========================================================= */
        function loadQueue() {
            if (TAB == 'q') paneLoading(true);
            $.get(URL_QUEUE, { search: Q_SEARCH, ws: Q_WS, umur: Q_UMUR, page: Q_PAGE, per_page: Q_PER }, function (data) {
                qData = data;
                if (TAB == 'q') renderQueue();
            }).fail(function () {
                toast('Gagal memuat antrian.');
            }).always(function () {
                paneLoading(false);
            });
        }

        function renderQueue() {
            const data = qData, rows = data.data;

            let body;
            if (!rows.length) {
                body = '<div class="empty">Antrian kosong. Semua retur dari Cutting sudah diterima. 🎉</div>';
            } else if (Q_VIEW == 'grid') {
                body = `<div class="qrg">${rows.map(r => `
                    <div class="qrc" data-id="${r.id}" style="--c:${UNIT[unitCode(r.satuan)].color}" title="Klik untuk lihat detail roll">
                        ${miniRoll(r.satuan, r.qty_kirim, 40)}
                        <div class="tx"><div class="b">${esc(r.id_roll)}${isApproved(r) ? '' : napTag()}</div><div class="w">${esc(r.no_ws)}</div><div class="n" title="${esc(r.item)}">${esc(r.item)}</div>
                            <div class="m">${esc(r.created_by_username)} · ${r.created_at ? dateText(toDate(r.created_at)) + ' ' + timeText(toDate(r.created_at)) : ''} ${ageTag(r.umur)}</div></div>
                        <div class="s">${fmt(r.qty_kirim)}<em>${esc(UNIT[unitCode(r.satuan)].short || r.satuan)}</em></div></div>`).join('')}</div>`;
            } else {
                body = `<div class="tw"><table><thead><tr><th>Barcode</th><th>WS</th><th>Item</th><th class="r">Qty</th><th>Satuan</th><th>Dikirim</th><th>Umur</th></tr></thead><tbody>
                    ${rows.map(r => `<tr class="qrow" data-id="${r.id}">
                        <td class="mono"><span class="bcc">${miniRoll(r.satuan, r.qty_kirim, 22)}${esc(r.id_roll)}${isApproved(r) ? '' : napTag()}</span></td>
                        <td class="mono">${esc(r.no_ws)}</td><td class="wrap2" style="font-size:12px">${esc(r.item)}</td>
                        <td class="r mono"><b>${fmt(r.qty_kirim)}</b></td>
                        <td><i class="udot" style="--c:${UNIT[unitCode(r.satuan)].color}"></i>${esc(r.satuan)}</td>
                        <td>${esc(r.created_by_username)} <span class="muted">${r.created_at ? dateText(toDate(r.created_at)) + ' ' + timeText(toDate(r.created_at)) : ''}</span></td>
                        <td>${ageTag(r.umur)}</td></tr>`).join('')}
                    </tbody></table></div>`;
            }

            el('pane').innerHTML = `
                <div class="tool">
                    <input type="text" class="hsrch" id="qq" placeholder="Cari barcode, WS, item, pengirim…" value="${esc(Q_SEARCH)}">
                    <select id="qws" class="wsf"><option value="">Semua WS (${data.ws_list.length})</option>${data.ws_list.map(w => `<option ${w == Q_WS ? 'selected' : ''}>${esc(w)}</option>`).join('')}</select>
                    <div class="agf">${[[-1, 'Semua umur'], [0, 'Hari ini'], [1, '1 hari'], [2, '2 hari'], [3, '≥3 hari']].map(([k, l]) => `<button data-g="${k}" class="${Q_UMUR == k ? 'on' : ''}">${l}</button>`).join('')}</div>
                    <button class="exp qgo ml" id="qGo">＋ Penerimaan Baru</button>
                    <div class="vt"><button data-v="grid" class="${Q_VIEW == 'grid' ? 'on' : ''}">▦ Kartu</button><button data-v="list" class="${Q_VIEW == 'list' ? 'on' : ''}">☰ Tabel</button></div>
                </div>
                <div class="hsum"><span><b>${fmt(data.total, 0)}</b> roll</span><span><b>${data.jumlah_ws}</b> WS</span>
                    ${data.per_satuan.map(p => `<span class="pill"><i class="udot" style="--c:${UNIT[unitCode(p.satuan)].color}"></i>${esc(p.satuan)} <b>${fmt(p.total_qty)}</b></span>`).join('')}
                    <span class="ml">Sudah dikirim Cutting, belum diterima Warehouse</span></div>
                ${body}
                ${pagerHtml(data.page, data.last_page, [20, 40, 100], Q_PER, data.total, 'roll')}`;

            // Event
            let timer = null;
            el('qq').oninput = function () {
                clearTimeout(timer);
                timer = setTimeout(() => { Q_SEARCH = el('qq').value; Q_PAGE = 1; loadQueue(); }, 400);
            };
            el('qws').onchange = function () { Q_WS = this.value; Q_PAGE = 1; loadQueue(); };
            el('pane').querySelectorAll('.agf button').forEach(b => b.onclick = () => { Q_UMUR = +b.dataset.g; Q_PAGE = 1; loadQueue(); });
            el('pane').querySelectorAll('.vt button').forEach(b => b.onclick = () => { Q_VIEW = b.dataset.v; renderQueue(); });
            el('pane').querySelectorAll('.qrc, .qrow').forEach(c => c.onclick = () => openQueueRoll(rows.find(r => r.id == c.dataset.id)));
            el('pane').querySelectorAll('.pg button[data-p]').forEach(b => b.onclick = () => { Q_PAGE = +b.dataset.p; loadQueue(); });
            el('pane').querySelector('.per').onchange = function () { Q_PER = +this.value; Q_PAGE = 1; loadQueue(); };
            el('qGo').onclick = () => openForm();

            if (Q_SEARCH) { const n = el('qq'); n.focus(); n.setSelectionRange(n.value.length, n.value.length); }
        }

        /* =========================================================
         * Form penerimaan (baru / edit)
         *
         * Semua isi form disimpan di variabel FORM:
         *   FORM.riId        -> id RI (null = penerimaan baru)
         *   FORM.noRi        -> nomor RI (perkiraan kalau baru)
         *   FORM.rolls       -> daftar roll (array). Tiap roll punya:
         *                       checked (dicentang?), qty_terima, kode_lok (rak)
         *   FORM.tanggal     -> tanggal RI
         *   FORM.notes       -> catatan
         *   FORM.search      -> kata pencarian
         *   FORM.filterWs    -> filter WS
         *   FORM.onlyChecked -> hanya tampilkan yang dicentang
         *   FORM.lastRoll    -> roll terakhir yang diklik / discan (diberi highlight)
         *   FORM.message     -> pesan di atas tabel { type: 'ok' | 'info' | 'warn' | 'err', html: '...' }
         *   FORM.isChanged   -> ada perubahan yang belum disimpan
         * ========================================================= */

        // riId = id RI untuk edit, rollIdsFromQueue = id retur yang langsung dicentang
        function openForm(riId, rollIdsFromQueue) {
            if (FORM && FORM.isChanged && !confirm('Form penerimaan belum disimpan. Tinggalkan?')) return;

            loading(true);
            $.get(URL_FORM + (riId ? '/' + riId : ''), function (response) {
                // Daftar roll di form (urutan sesuai dari server)
                const rolls = response.rows.map(function (roll) {
                    return {
                        ...roll,
                        checked: !!roll.dipilih,
                        qty_terima: Number(roll.qty_terima),
                        kode_lok: roll.kode_lok || '',
                    };
                });

                // Roll yang dipilih dari antrian langsung dicentang
                const idsFromQueue = rollIdsFromQueue || [];
                rolls.forEach(function (roll) {
                    if (idsFromQueue.includes(roll.id) && canReceive(roll)) roll.checked = true;
                });

                FORM = {
                    riId: riId || null,
                    noRi: response.no_preview,
                    rolls: rolls,
                    tanggal: response.header ? response.header.tgl_dok : today(),
                    notes: response.header ? (response.header.deskripsi || '') : '',
                    search: '',
                    filterWs: '',
                    onlyChecked: false,
                    lastRoll: null,
                    message: null,
                    isChanged: false,
                };

                if (idsFromQueue.length) {
                    const checkedFromQueue = rolls.filter(roll => idsFromQueue.includes(roll.id) && roll.checked).length;
                    FORM.isChanged = checkedFromQueue > 0;
                    FORM.message = checkedFromQueue
                        ? { type: 'info', html: `${checkedFromQueue} roll dari antrian sudah dicentang. Tinggal pilih raknya.` }
                        : { type: 'err', html: 'Roll yang dipilih belum bisa diterima (belum di-approve / data gudang tidak ditemukan).' };
                }

                el('trxT').textContent = riId ? 'Edit Penerimaan' : 'Penerimaan Baru';
                el('trxNo').textContent = riId ? response.no_preview : '';
                renderForm();
                showPage('trx');
                setTimeout(() => scan.focus(), 50);
            }).fail(function (xhr) {
                toast(errMsg(xhr, 'Gagal membuka form.'));
            }).always(function () {
                loading(false);
            });
        }

        // Muat ulang daftar roll di form (mis. setelah ada retur yang baru di-approve).
        // Isian yang sudah ada (centang, qty terima, rak, tanggal, notes, filter) tetap dipakai.
        function refreshForm() {
            if (!FORM || saving) return;

            const riId = FORM.riId;
            const oldRolls = {};
            FORM.rolls.forEach(roll => oldRolls[roll.id] = roll);
            const lastRollId = FORM.lastRoll ? FORM.lastRoll.id : null;

            loading(true);
            $.get(URL_FORM + (riId ? '/' + riId : ''), function (response) {
                // Form sudah ditutup / ganti selama menunggu
                if (!FORM || FORM.riId != riId) return;

                let newlyApproved = 0, added = 0;
                const rolls = response.rows.map(function (row) {
                    const roll = { ...row, checked: !!row.dipilih, qty_terima: Number(row.qty_terima), kode_lok: row.kode_lok || '' };
                    const old = oldRolls[roll.id];

                    if (!old) {
                        added++;
                        return roll;
                    }

                    if (!isApproved(old) && isApproved(roll)) newlyApproved++;

                    // Pakai isian lama, qty terima tidak boleh melebihi qty kirim terbaru
                    roll.checked = old.checked && canReceive(roll);
                    roll.qty_terima = Math.min(old.qty_terima, roll.qty_kirim);
                    roll.kode_lok = old.kode_lok;
                    return roll;
                });

                // Roll dicentang yang sudah tidak ada (dibatalkan Cutting / diterima di RI lain)
                const newIds = rolls.map(roll => roll.id);
                const removed = Object.values(oldRolls).filter(roll => roll.checked && !newIds.includes(roll.id));

                FORM.rolls = rolls;
                FORM.noRi = response.no_preview;
                FORM.lastRoll = rolls.find(roll => roll.id == lastRollId) || null;

                const info = [];
                if (newlyApproved) info.push(`<b>${newlyApproved}</b> roll baru di-approve`);
                if (added) info.push(`<b>${added}</b> roll baru masuk antrian`);
                if (removed.length) info.push(`<b>${removed.length}</b> roll yang dicentang sudah tidak ada di antrian: <span class="mono">${removed.map(roll => esc(roll.id_roll)).join(', ')}</span>`);
                FORM.message = { type: removed.length ? 'warn' : 'ok', html: '⟳ Data diperbarui' + (info.length ? ' · ' + info.join(' · ') : ', tidak ada perubahan.') };

                renderForm();
            }).fail(function (xhr) {
                toast(errMsg(xhr, 'Gagal memuat ulang data.'));
            }).always(function () {
                loading(false);
            });
        }

        function closeForm() {
            if (FORM && FORM.isChanged && !confirm('Perubahan belum disimpan. Tutup form?')) return;
            FORM = null;
            showPage('dash');
            if (location.search) history.replaceState(null, '', location.pathname);
        }

        // Roll yang dicentang
        function getCheckedRolls() {
            return FORM.rolls.filter(roll => roll.checked);
        }

        // Roll yang tampil sesuai filter cari / WS / hanya dicentang
        function getVisibleRolls() {
            const keyword = FORM.search.trim().toLowerCase();

            return FORM.rolls.filter(function (roll) {
                if (FORM.onlyChecked && !roll.checked) return false;
                if (FORM.hideNotApproved && !isApproved(roll)) return false;
                if (FORM.filterWs && roll.no_ws != FORM.filterWs) return false;
                if (!keyword) return true;

                const searchableTexts = [roll.id_roll, roll.no_ws, String(roll.id_item || ''), roll.item, roll.kode_lok];
                return searchableTexts.some(text => String(text || '').toLowerCase().includes(keyword));
            });
        }

        // Centang / lepas centang 1 roll
        function setRollChecked(roll, isChecked) {
            if (isChecked && !roll.ada_data_gudang) {
                FORM.message = { type: 'err', html: `<b class="mono">${esc(roll.id_roll)}</b> tidak bisa diterima: data pengeluaran gudang roll ini tidak ditemukan.` };
                return;
            }
            if (isChecked && !isApproved(roll)) {
                FORM.message = { type: 'err', html: `<b class="mono">${esc(roll.id_roll)}</b> tidak bisa diterima: retur belum di-approve.` };
                return;
            }
            roll.checked = isChecked;
            FORM.isChanged = true;
        }

        function renderForm() {
            const checkedRolls = getCheckedRolls();
            const rollsWithoutRak = checkedRolls.filter(roll => !roll.kode_lok);
            const visibleRolls = getVisibleRolls();
            const notApprovedRolls = FORM.rolls.filter(roll => !isApproved(roll));
            const allVisibleChecked = visibleRolls.length && visibleRolls.every(roll => roll.checked);
            const wsList = [...new Set(FORM.rolls.map(roll => roll.no_ws))].sort();
            const canSave = checkedRolls.length && !rollsWithoutRak.length && !saving;

            // Jumlah roll per rak, mis. { 'A.1.1.00': 2, '': 1 }  ('' = belum ada rak)
            const rollCountPerRak = {};
            checkedRolls.forEach(function (roll) {
                const rak = roll.kode_lok || '';
                rollCountPerRak[rak] = (rollCountPerRak[rak] || 0) + 1;
            });

            // ===== Info header (tanggal, no RI, dll) =====
            el('trxF').innerHTML = `
                <span class="fx">Tgl <input type="date" id="fTgl" value="${FORM.tanggal}" max="${today()}" ${MIN_TGL ? `min="${MIN_TGL}"` : ''}></span>
                <span class="fx">No RI <b class="mono">${esc(FORM.noRi)}${FORM.riId ? '' : ' <span class="muted" style="font-weight:400">(perkiraan)</span>'}</b></span>
                <span class="fx">Tipe BC <b>${TIPE_BC}</b></span><span class="fx">Supplier <b>${SUPPLIER}</b></span><span class="fx">User <b>${esc(ME)}</b></span>`;

            // ===== Baris tabel roll =====
            const tableRowsHtml = visibleRolls.map(function (roll) {
                const rollIndex = FORM.rolls.indexOf(roll);   // posisi roll di FORM.rolls
                const qtyIsDifferent = Math.abs(roll.qty_terima - roll.qty_kirim) > 0.004;
                const sentAt = roll.created_at ? toDate(roll.created_at) : null;

                let rakButtonText = '—';
                if (roll.kode_lok) rakButtonText = esc(roll.kode_lok);
                else if (roll.checked) rakButtonText = 'pilih rak ▾';
                else if (roll.ada_data_gudang && !isApproved(roll)) rakButtonText = 'belum approve';

                // Baris yang tidak bisa diterima: nogd = data gudang tidak ada, napr = belum di-approve
                const blockedClass = !roll.ada_data_gudang ? 'nogd' : !isApproved(roll) ? 'napr' : '';

                return `<tr class="rw ${roll.checked ? 'sel' : ''} ${roll == FORM.lastRoll ? 'last' : ''} ${blockedClass}" data-index="${rollIndex}" ${isApproved(roll) ? '' : 'title="Retur belum di-approve, belum bisa diterima"'}>
                    <td><input type="checkbox" class="cR" ${roll.checked ? 'checked' : ''} ${canReceive(roll) ? '' : 'disabled'}></td>
                    <td class="mono"><span class="bcc">${miniRoll(roll.satuan, roll.qty_kirim, 22)}${esc(roll.id_roll)}</span>${isApproved(roll) ? '' : napTag()}</td>
                    <td class="mono" style="font-size:12.5px;font-weight:600">${esc(roll.no_ws)}</td>
                    <td class="mono" style="font-size:12.5px">${esc(roll.id_item || '-')}</td>
                    <td class="wrap2"><div class="clamp" title="${esc(roll.item)}">${roll.ada_data_gudang ? esc(roll.item) : '<span style="color:var(--co-d)">Data gudang tidak ditemukan</span>'}</div></td>
                    <td class="muted" style="font-size:12px">${esc(roll.created_by_username)}<span class="sub">${sentAt ? dateText(sentAt) + ' ' + timeText(sentAt) : ''}</span></td>
                    <td class="r mono">${fmt(roll.qty_kirim)}<span class="un">${esc(roll.satuan)}</span><span class="cv">${convText(roll.qty_kirim, roll.satuan)}</span></td>
                    <td class="r"><input class="qin ${qtyIsDifferent ? 'df' : ''}" value="${String(roll.qty_terima).replace('.', ',')}" ${roll.checked ? '' : 'disabled'}><span class="un">${esc(roll.satuan)}</span><span class="cv">${convText(roll.qty_terima, roll.satuan)}</span></td>
                    <td><button class="rkb ${roll.kode_lok ? 'set' : roll.checked ? 'miss' : ''}" ${roll.checked ? '' : 'disabled'}>${rakButtonText}</button></td></tr>`;
            }).join('') || '<tr><td colspan="9" class="empty">Tidak ada roll.</td></tr>';

            // ===== Ringkasan di bawah (status siap simpan) =====
            let statusText = 'Siap disimpan.';
            if (!checkedRolls.length) statusText = 'Centang atau scan roll yang diterima.';
            else if (rollsWithoutRak.length) statusText = `<b style="color:var(--co-d)">${rollsWithoutRak.length} roll belum ada rak.</b>`;

            const rakChipsHtml = Object.entries(rollCountPerRak).sort().map(function ([rak, jumlah]) {
                return `<span class="rchip ${rak ? '' : 'no'}">${rak ? esc(rak) : 'belum ada rak'} · ${jumlah}</span>`;
            }).join(' ');

            res.innerHTML = `
                ${FORM.message ? `<div class="lmsg ${FORM.message.type}"><span>${FORM.message.html}</span></div>` : ''}
                ${notApprovedRolls.length ? `<div class="lmsg warn"><span>⚠ <b>${notApprovedRolls.length} roll</b> di antrian belum di-approve, belum bisa diterima. Roll tsb ditandai ${napTag()} dan tidak bisa dicentang sampai di-approve di menu Approve Retur Cutting.</span>
                    <label class="tg" style="margin-left:auto"><input type="checkbox" id="fHideNap" ${FORM.hideNotApproved ? 'checked' : ''}> Sembunyikan</label></div>` : ''}
                <div class="ptool">
                    <input id="fq" class="hsrch" placeholder="Cari barcode, WS, ID item, item, rak…" value="${esc(FORM.search)}">
                    <select id="fWs" class="wsf"><option value="">Semua WS (${wsList.length})</option>${wsList.map(ws => `<option ${ws == FORM.filterWs ? 'selected' : ''}>${esc(ws)}</option>`).join('')}</select>
                    <label class="tg"><input type="checkbox" id="fOnly" ${FORM.onlyChecked ? 'checked' : ''}> Hanya yang dicentang</label>
                    <span class="muted ml" style="font-size:12px">${visibleRolls.length} roll tampil</span>
                    <button class="ghost" id="fRefresh" style="padding:5px 12px" title="Muat ulang daftar roll (mis. setelah retur di-approve). Isian yang sudah ada tidak hilang.">⟳ Refresh</button>
                </div>
                <div class="bulk ${checkedRolls.length ? 'on' : ''}">
                    <b>${checkedRolls.length}</b> roll dicentang ${rollsWithoutRak.length ? `<span class="nr">${rollsWithoutRak.length} belum ada rak</span>` : ''}
                    <span class="ml">Rak untuk semua yang dicentang</span>
                    <button id="bRak" class="bg-dark text-light" ${checkedRolls.length ? '' : 'disabled'}>Pilih rak</button>
                </div>
                <div class="pick"><table><thead><tr>
                    <th style="width:34px"><input type="checkbox" id="cAll" ${allVisibleChecked ? 'checked' : ''} title="Centang semua yang tampil"></th>
                    <th>Barcode</th><th>WS</th><th>ID Item</th><th>Item</th><th>Dikirim</th><th class="r">Qty kirim</th><th class="r">Qty terima</th><th>Rak</th></tr></thead><tbody>
                    ${tableRowsHtml}
                </tbody></table></div>
                <div class="notebox"><label for="fNote">Notes</label>
                    <textarea id="fNote" rows="2" maxlength="255" placeholder="Tulis notes penerimaan (opsional), mis. kondisi roll, selisih qty, catatan dari Cutting…">${esc(FORM.notes)}</textarea></div>
                <div class="wact">
                    <div class="tot"><b>${checkedRolls.length}</b> roll
                        <div class="qsum">${qsumHtml(totalPerSatuan(checkedRolls, 'qty_terima'))}</div>
                        ${checkedRolls.length ? `<span>${new Set(checkedRolls.map(roll => roll.no_ws)).size} WS</span>` : ''}
                        ${rakChipsHtml}
                        <span>${statusText}</span></div>
                    <span class="ml"></span>
                    <button class="ghost" id="fCancel">Batal</button>
                    <button class="btn-save" id="fSave" ${canSave ? '' : 'disabled'}>💾 Simpan${checkedRolls.length ? ' ' + checkedRolls.length + ' roll' : ''}</button>
                </div>`;

            // ===== Event input di atas tabel =====
            el('fTgl').onchange = function () { FORM.tanggal = this.value || today(); FORM.isChanged = true; };
            el('fNote').oninput = function () { FORM.notes = this.value; FORM.isChanged = true; };
            el('fq').oninput = function () {
                FORM.search = this.value;
                renderForm();
                // Kembalikan kursor ke kotak cari setelah tabel digambar ulang
                const searchInput = el('fq');
                searchInput.focus();
                searchInput.setSelectionRange(searchInput.value.length, searchInput.value.length);
            };
            el('fWs').onchange = function () { FORM.filterWs = this.value; renderForm(); };
            el('fOnly').onchange = function () { FORM.onlyChecked = this.checked; renderForm(); };
            el('fRefresh').onclick = refreshForm;
            if (el('fHideNap')) el('fHideNap').onchange = function () { FORM.hideNotApproved = this.checked; renderForm(); };
            el('cAll').onchange = function () {
                const isChecked = this.checked;
                FORM.message = null;
                visibleRolls.forEach(function (roll) {
                    if (canReceive(roll)) setRollChecked(roll, isChecked);
                });
                renderForm();
            };
            el('bRak').onclick = function () { openRakPicker(getCheckedRolls()); };
            el('fCancel').onclick = closeForm;
            el('fSave').onclick = save;

            // ===== Event per baris roll =====
            res.querySelectorAll('tr.rw').forEach(function (tableRow) {
                const roll = FORM.rolls[tableRow.dataset.index];

                // Klik baris = centang / lepas
                tableRow.onclick = function (event) {
                    if (event.target.closest('input, button')) return;
                    FORM.message = null;
                    FORM.lastRoll = roll;
                    setRollChecked(roll, !roll.checked);
                    renderForm();
                };

                // Checkbox
                tableRow.querySelector('.cR').onchange = function () {
                    FORM.message = null;
                    FORM.lastRoll = roll;
                    setRollChecked(roll, this.checked);
                    renderForm();
                };

                // Qty terima (harus > 0 dan tidak boleh lebih dari qty kirim)
                tableRow.querySelector('.qin').onchange = function () {
                    let qty = parseQty(this.value);
                    if (!(qty > 0)) {
                        toast('Qty harus lebih dari 0');
                        qty = roll.qty_kirim;
                    }
                    if (qty > roll.qty_kirim + 0.004) {
                        toast('Qty terima tidak boleh melebihi qty kirim (' + fmt(roll.qty_kirim) + ')');
                        qty = roll.qty_kirim;
                    }
                    roll.qty_terima = round2(qty);
                    FORM.isChanged = true;
                    renderForm();
                };

                // Tombol rak per roll
                tableRow.querySelector('.rkb').onclick = function () { openRakPicker([roll]); };
            });
        }

        // Popup pilih rak: cari (mis. "a11" -> A.1.1.00), lalu klik rak / tekan Enter
        let RECENT_RAK = [];   // 4 rak terakhir yang dipakai
        function openRakPicker(rolls) {
            if (!rolls.length) return;

            const currentRak = rolls.length == 1 ? rolls[0].kode_lok : '';
            // Kode rak tanpa titik / spasi, supaya "a11" cocok dengan "A.1.1.00"
            const simplifyRak = text => String(text).toUpperCase().replace(/[^A-Z0-9]/g, '');

            const recentRakHtml = RECENT_RAK.length
                ? '<span>Terakhir:</span>' + RECENT_RAK.map(rak => `<button class="rpc" data-rak="${esc(rak)}">${esc(rak)}</button>`).join('')
                : '';
            const clearRakHtml = currentRak
                ? `<button class="rpc" data-rak="" style="border-color:#fbcaca;background:#fef4f4;color:#b91c1c">✕ Kosongkan</button>`
                : '';

            openMo(`
                <div class="mhd"><div><span class="ub">PILIH RAK</span><h3>${rolls.length == 1 ? esc(rolls[0].id_roll) : rolls.length + ' roll'}</h3>
                    <p>Ketik / scan kode rak, lalu klik rak atau tekan Enter.</p></div><button class="mx" id="mx">✕</button></div>
                <div class="mbd">
                    <div class="rpq"><input id="rpIn" placeholder="Cari rak, mis. A.1.1 atau a11" autocomplete="off">
                        ${recentRakHtml}
                        ${clearRakHtml}</div>
                    <div class="rpg" id="rpList"></div>
                    <div class="rpn" id="rpInfo"></div>
                </div>`);

            const searchInput = el('rpIn');
            let matchingRaks = [];

            function drawRakList() {
                const keyword = simplifyRak(searchInput.value);
                const allRaks = [...LOKASI];

                if (keyword) {
                    // Yang awalannya cocok ditaruh di depan, lalu yang mengandung kata kunci
                    const startsWithKeyword = allRaks.filter(rak => simplifyRak(rak).startsWith(keyword));
                    const containsKeyword = allRaks.filter(rak => !simplifyRak(rak).startsWith(keyword) && simplifyRak(rak).includes(keyword));
                    matchingRaks = startsWithKeyword.concat(containsKeyword);
                } else {
                    matchingRaks = allRaks;
                }

                const shownRaks = matchingRaks.slice(0, 120);   // maksimal 120 tombol supaya tidak berat

                el('rpList').innerHTML = shownRaks.map(function (rak, index) {
                    const isFirst = index == 0 && keyword;
                    return `<button class="rpb ${isFirst ? 'first' : ''} ${rak == currentRak ? 'cur' : ''}" data-rak="${esc(rak)}">${esc(rak)}</button>`;
                }).join('') || '<div class="muted" style="grid-column:1/-1;padding:12px;text-align:center">Rak tidak ditemukan.</div>';

                el('rpInfo').textContent = matchingRaks.length > shownRaks.length
                    ? `Menampilkan ${shownRaks.length} dari ${matchingRaks.length} rak. Ketik lebih spesifik untuk mempersempit.`
                    : matchingRaks.length + ' rak';

                el('rpList').querySelectorAll('[data-rak]').forEach(button => button.onclick = () => pickRak(button.dataset.rak));
            }

            function pickRak(rak) {
                closeMo();

                // Rak kosong = hapus rak dari roll
                if (!rak) {
                    rolls.forEach(roll => roll.kode_lok = '');
                    FORM.isChanged = true;
                    FORM.message = null;
                    renderForm();
                    return;
                }

                RECENT_RAK = [rak, ...RECENT_RAK.filter(recent => recent != rak)].slice(0, 4);
                setRakForRolls(rolls, rak);
            }

            searchInput.oninput = drawRakList;
            searchInput.onkeydown = function (event) {
                if (event.key != 'Enter') return;
                event.preventDefault();
                // Enter: pilih rak yang persis sama, kalau tidak ada pilih yang paling atas
                const exactRak = matchingRaks.find(rak => rak.toUpperCase() == searchInput.value.trim().toUpperCase());
                const rakToPick = exactRak || matchingRaks[0];
                if (rakToPick) pickRak(rakToPick);
            };
            el('mbox').querySelectorAll('.rpq [data-rak]').forEach(button => button.onclick = () => pickRak(button.dataset.rak));
            drawRakList();
            setTimeout(() => searchInput.focus(), 30);
        }

        // Isi rak ke beberapa roll sekaligus
        function setRakForRolls(rolls, rakCode) {
            const typedRak = String(rakCode || '').trim().toUpperCase();
            const rak = [...LOKASI].find(kode => kode.toUpperCase() == typedRak);   // kode rak sesuai master

            if (!rolls.length) {
                FORM.message = { type: 'warn', html: 'Centang / scan roll dulu, baru pilih rak.' };
                renderForm();
                return;
            }
            if (!rak) {
                toast('Rak "' + typedRak + '" tidak ada di master lokasi');
                renderForm();
                return;
            }

            rolls.forEach(roll => roll.kode_lok = rak);
            FORM.isChanged = true;
            FORM.message = { type: 'ok', html: `✓ ${rolls.length} roll ditaruh di rak <b class="mono">${esc(rak)}</b>.` };
            renderForm();
        }

        // Scan di form: barcode roll -> centang, kode rak -> isi rak roll yang dicentang
        function doScan(scannedText) {
            const code = String(scannedText).trim().toUpperCase();
            scan.value = '';
            if (!code || !FORM) return;

            // 1. Kode rak: isi rak ke roll dicentang yang belum ada rak (kalau semua sudah ada, timpa semua)
            const isRakCode = [...LOKASI].some(rak => rak.toUpperCase() == code);
            if (isRakCode) {
                const checkedRolls = getCheckedRolls();
                const rollsWithoutRak = checkedRolls.filter(roll => !roll.kode_lok);
                setRakForRolls(rollsWithoutRak.length ? rollsWithoutRak : checkedRolls, code);
                return;
            }

            // 2. Barcode roll yang ada di form: centang
            const roll = FORM.rolls.find(item => item.id_roll.toUpperCase() == code);
            if (roll) {
                FORM.lastRoll = roll;
                // Reset filter supaya roll yang discan pasti kelihatan
                FORM.onlyChecked = false;
                FORM.search = '';
                FORM.filterWs = '';

                if (roll.checked) {
                    FORM.message = { type: 'info', html: `<b class="mono">${esc(roll.id_roll)}</b> sudah dicentang${roll.kode_lok ? ' · rak ' + esc(roll.kode_lok) : ''}.` };
                } else {
                    setRollChecked(roll, true);
                    if (roll.checked) {
                        FORM.message = { type: 'ok', html: `✓ <b class="mono">${esc(roll.id_roll)}</b> · ${qtyText(roll.qty_kirim, roll.satuan)} · WS ${esc(roll.no_ws)} · <b>${roll.kode_lok ? 'rak ' + esc(roll.kode_lok) : 'belum ada rak'}</b> <span class="muted">(${getCheckedRolls().length} roll dicentang)</span>` };
                    }
                }
                renderForm();

                const highlightedRow = res.querySelector('tr.last');
                if (highlightedRow) highlightedRow.scrollIntoView({ block: 'nearest' });
                return;
            }

            // 3. Tidak ada di form: tanya server kenapa
            $.get(URL_CEK + '/' + encodeURIComponent(code)).done(function (response) {
                FORM.message = { type: 'info', html: esc(response.message) };
            }).fail(function (xhr) {
                FORM.message = { type: xhr.status == 404 ? 'err' : 'warn', html: esc(errMsg(xhr, code + ' tidak dikenal.')) };
            }).always(function () {
                renderForm();
            });
        }

        function save() {
            const checkedRolls = getCheckedRolls();
            if (!checkedRolls.length || saving) return;
            if (checkedRolls.some(roll => !roll.kode_lok)) {
                toast('Semua roll yang dicentang wajib diisi rak');
                return;
            }

            const payload = {
                _token: CSRF,
                tgl: FORM.tanggal,
                note: FORM.notes,
                lines: checkedRolls.map(roll => ({ id: roll.id, qty: roll.qty_terima, kode_lok: roll.kode_lok })),
            };
            if (FORM.riId) payload._method = 'PUT';

            saving = true;
            loading(true);
            $.ajax({
                url: FORM.riId ? URL_UPDATE + '/' + FORM.riId : URL_STORE,
                type: 'post',
                data: payload,
            }).done(function (response) {
                const wasEdit = !!FORM.riId;

                // Jumlah roll per rak untuk ditampilkan di popup sukses
                const rollCountPerRak = {};
                checkedRolls.forEach(roll => rollCountPerRak[roll.kode_lok] = (rollCountPerRak[roll.kode_lok] || 0) + 1);

                const summary = {
                    ri: response.data,
                    rolls: checkedRolls.length,
                    qty: totalPerSatuan(checkedRolls, 'qty_terima'),
                    ws: [...new Set(checkedRolls.map(roll => roll.no_ws))],
                    rak: rollCountPerRak,
                };

                FORM = null;
                showPage('dash');
                if (location.search) history.replaceState(null, '', location.pathname);
                RI_STATUS = 'all';
                if (summary.ri.tgl_dok < DATE_FROM) { DATE_FROM = summary.ri.tgl_dok; DATE_PRESET = ''; }
                refreshAll('ri');
                openSaved(summary, wasEdit);
            }).fail(function (xhr) {
                toast(errMsg(xhr, 'Gagal menyimpan penerimaan.'));
            }).always(function () {
                saving = false;
                loading(false);
            });
        }

        function refreshAll(tab) {
            loadSummary();
            if (tab) TAB = tab;
            el('tabh').querySelectorAll('button').forEach(b => b.classList.toggle('on', b.dataset.t == TAB));
            loadRI();
            loadQueue();
            refreshForm();
        }

        /* =========================================================
         * Modal
         * ========================================================= */
        function openMo(html, cls, color) {
            el('mbox').className = 'mbox ' + (cls || '');
            el('mbox').style.setProperty('--c', color || '#3f3d9e');
            el('mbox').innerHTML = html;
            el('mo').classList.add('on');
            const x = el('mx');
            if (x) x.onclick = closeMo;
        }
        function closeMo() { el('mo').classList.remove('on'); if (FORM) scan.focus(); }
        el('mo').onclick = function (e) { if (e.target.id == 'mo') closeMo(); };

        // Detail roll di antrian
        function openQueueRoll(r) {
            if (!r) return;
            const c = UNIT[unitCode(r.satuan)];
            const at = r.created_at ? toDate(r.created_at) : null;
            openMo(`
                <div class="mhd"><div><span class="ub">ROLL ${esc(r.satuan)} · MENUNGGU DITERIMA</span><h3>${esc(r.id_roll)}</h3><p>${esc(r.item)}</p></div><button class="mx" id="mx">✕</button></div>
                <div class="mbd" style="display:grid;grid-template-columns:110px 1fr;gap:16px;align-items:start">
                    <div style="display:grid;place-items:center">${miniRoll(r.satuan, r.qty_kirim, 96)}</div>
                    <div class="kvs">
                        <div class="main"><small>Qty retur</small><b class="mono">${fmt(r.qty_kirim)} ${esc(r.satuan)}</b></div>
                        <div><small>Konversi</small><b class="mono">${convText(r.qty_kirim, r.satuan) || '—'}</b></div>
                        <div><small>ID Item</small><b class="mono">${esc(r.id_item || '-')}</b></div>
                        <div><small>No WS</small><b class="mono">${esc(r.no_ws)}</b></div>
                        <div><small>Dikirim Cutting</small><b>${esc(r.created_by_username)}</b></div>
                        <div><small>Tgl kirim</small><b>${at ? dateText(at) + ' ' + timeText(at) : '-'} ${ageTag(r.umur)}</b></div>
                    </div>
                </div>
                <div class="mft">${!r.ada_data_gudang
                        ? '<span style="color:#c24a3b">Data pengeluaran gudang tidak ditemukan</span>'
                        : !isApproved(r) ? '<span style="color:#c24a3b">Retur belum di-approve, belum bisa diterima</span>' : 'Belum diterima Warehouse'}<span class="sp"></span>
                    <button id="mClose">Tutup</button>${canReceive(r) ? '<button class="b" id="mTake">＋ Terima roll ini</button>' : ''}</div>`, 'sm', c.color);
            el('mClose').onclick = closeMo;
            if (el('mTake')) el('mTake').onclick = function () { closeMo(); openForm(null, [r.id]); };
        }

        // Lokasi rak per roll di 1 RI
        function openLokasi(ri) {
            const group = {};
            ri.lines.forEach(l => (group[l.kode_lok] = group[l.kode_lok] || []).push(l));
            openMo(`
                <div class="mhd"><div><span class="ub">LOKASI ROLL</span><h3>${esc(ri.no_dok)}</h3><p>${ri.lines.length} roll di ${Object.keys(group).length} rak</p></div><button class="mx" id="mx">✕</button></div>
                <div class="mbd">${Object.entries(group).sort().map(([rak, list]) => `
                    <div style="margin-bottom:10px"><span class="rchip" style="font-size:13px">${esc(rak)}</span> <span style="font-size:12.5px;color:#71717a">${list.length} roll</span>
                        <div>${list.map(l => `<span class="rchip" style="background:#fff;color:#3f3f46">${esc(l.no_barcode)} · ${qtyText(l.qty_aktual, l.satuan)}</span>`).join('')}</div></div>`).join('')}</div>
                <div class="mft"><span class="sp"></span><button id="mClose">Tutup</button></div>`);
            el('mClose').onclick = closeMo;
        }

        // Konfirmasi hapus RI
        function openDelete(ri) {
            openMo(`
                <div class="mhd"><div><span class="ub">HAPUS RI</span><h3>${esc(ri.no_dok)}</h3><p>${ri.lines.length} roll</p></div><button class="mx" id="mx">✕</button></div>
                <div class="mbd">RI ini akan di-cancel. <b>${ri.lines.length} roll</b> kembali ke <b>Antrian dari Cutting</b> dan alokasi rak dilepas.</div>
                <div class="mft"><span class="sp"></span><button id="mClose">Batal</button><button class="d" id="mOk">Ya, hapus</button></div>`, 'sm', '#c24a3b');
            el('mClose').onclick = closeMo;
            el('mOk').onclick = function () {
                loading(true);
                $.ajax({
                    url: URL_DESTROY + '/' + ri.id,
                    type: 'delete',
                    headers: { 'X-CSRF-TOKEN': CSRF },
                }).done(function (d) {
                    closeMo();
                    toast(d.message);
                    refreshAll();
                }).fail(function (xhr) {
                    toast(errMsg(xhr, 'Gagal menghapus RI.'));
                }).always(function () {
                    loading(false);
                });
            };
        }

        // Notifikasi setelah simpan
        function openSaved(s, wasEdit) {
            openMo(`
                <div class="okh"><div class="ck">✓</div><span class="lbl" style="font-size:11px;font-weight:700;letter-spacing:.9px;color:#71717a">${wasEdit ? 'PENERIMAAN DIPERBARUI' : 'PENERIMAAN TERSIMPAN · NOMOR TRANSAKSI DIBUAT'}</span>
                    <div class="no">${esc(s.ri.no_dok)}</div><span style="font-size:12px;font-weight:700;border-radius:20px;padding:3px 10px;background:#fdf1df;color:#9a6412">● ${esc(s.ri.status)}</span></div>
                <div class="mbd">
                    <div class="kvs" style="margin-bottom:10px">
                        <div><small>Jumlah roll</small><b>${s.rolls} roll</b></div>
                        <div><small>Qty</small><b>${s.qty.map(t => fmt(t.qty) + ' ' + esc(t.satuan)).join(' · ')}</b></div>
                        <div><small>WS (${s.ws.length})</small><b title="${esc(s.ws.join(', '))}">${esc(s.ws.join(', '))}</b></div>
                        <div><small>Tgl RI</small><b class="mono">${esc(s.ri.tgl_dok)}</b></div>
                    </div>
                    <div style="border:1px solid #e4e4e0;border-radius:10px;padding:8px 12px"><small style="font-size:10.5px;font-weight:600;letter-spacing:.8px;color:#71717a">LOKASI RAK</small>
                        <div>${Object.entries(s.rak).map(([r, n]) => `<span class="rchip">${esc(r)} · ${n} roll</span>`).join('')}</div></div>
                </div>
                <div class="mft"><button id="mPrint">Print</button><button id="mLabel">Label barcode</button><span class="sp"></span>
                    <button class="b" id="mNew">＋ Penerimaan baru lagi</button><button class="g" id="mOk">OK</button></div>`);
            el('mPrint').onclick = () => window.open(URL_PRINT + '/' + s.ri.id, '_blank');
            el('mLabel').onclick = () => window.open(URL_LABEL + '?id=' + s.ri.id + "&mode='barcode'", '_blank');
            el('mNew').onclick = function () { closeMo(); openForm(); };
            el('mOk').onclick = closeMo;
        }

        let toastTimer = null;
        function toast(message) {
            const t = el('toast');
            t.textContent = message;
            t.classList.add('on');
            clearTimeout(toastTimer);
            toastTimer = setTimeout(() => t.classList.remove('on'), 2800);
        }

        /* =========================================================
         * Keyboard + mulai halaman
         * ========================================================= */
        scan.addEventListener('keydown', function (e) {
            if (e.key == 'Enter') { e.preventDefault(); doScan(scan.value); }
        });
        document.addEventListener('keydown', function (e) {
            if (e.key == 'Escape' && el('mo').classList.contains('on')) closeMo();
        });
        el('btnNew').onclick = () => openForm();
        el('btnBack').onclick = closeForm;
        window.addEventListener('beforeunload', function (e) {
            if (FORM && FORM.isChanged) { e.preventDefault(); e.returnValue = ''; }
        });

        loadSummary();
        loadRI();
        loadQueue();

        // Dibuka dari tombol Edit di halaman Retur In: ?edit=<id RI>
        const editId = new URLSearchParams(location.search).get('edit');
        if (editId) openForm(editId);
    </script>
@endsection
