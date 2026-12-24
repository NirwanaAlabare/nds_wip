@extends('layouts.index')

@section('custom-link')
    <style>
        /* Semua style di-scope ke .rt supaya tidak bentrok dengan style bawaan (Bootstrap / AdminLTE) */
        .rt {
            --ink: #18181b; --ink2: #3f3f46; --muted: #71717a; --faint: #a1a1aa;
            --line: #e4e4e0; --soft: #f6f6f4;
            --ok: #15803d; --warn: #c2410c; --err: #b91c1c; --err-lt: #fef2f2;
            color: var(--ink); font-size: 14px;
        }
        .rt .mono { font-family: ui-monospace, "Cascadia Mono", Consolas, monospace; }
        .rt .muted { color: var(--muted); }
        .rt .lbl { font-size: 11px; font-weight: 600; letter-spacing: 1.2px; text-transform: uppercase; color: var(--muted); }
        .rt button { font-family: inherit; }

        /* Judul */
        .rt .hero { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 10px; }
        .rt .hico { width: 36px; height: 36px; border-radius: 10px; background: linear-gradient(135deg, #2a78d6, #6250d6); display: grid; place-items: center; box-shadow: 0 6px 16px #2a78d640; }
        .rt .hico svg { width: 28px; height: 28px; }
        .rt .hero h5 { margin: 0; font-weight: 700; }
        .rt .hero p { margin: 1px 0 0; font-size: 12.5px; color: var(--muted); }
        .rt .flow { margin-left: auto; display: flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 700; }
        .rt .flow span { padding: 4px 10px; border-radius: 20px; }
        .rt .flow .a { background: #fdf0ea; color: #b84a1c; border: 1px solid #f8d6c7; }
        .rt .flow .b { background: #e8f7f1; color: #12855c; border: 1px solid #c4ebdc; }
        .rt .flow .ar { padding: 0; color: var(--faint); }

        /* Kartu dasar */
        .rt .rt-card { background: #fff; border: 1px solid #e6e3ee; border-radius: 12px; box-shadow: 0 1px 2px #18181b08, 0 8px 24px #3b3a8f0d; }
        .rt .grid { display: grid; grid-template-columns: minmax(0, 1fr) 260px; gap: 12px; align-items: start; }

        /* Area scan */
        .rt .scan { padding: 12px 14px; position: relative; overflow: hidden; display: grid; grid-template-columns: minmax(280px, 460px) minmax(0, 1fr); column-gap: 14px; align-items: center; }
        .rt .scan:before { content: ""; position: absolute; left: 0; top: 0; right: 0; height: 4px; background: linear-gradient(90deg, #2a78d6, #6250d6); }
        .rt .inp { position: relative; }
        .rt .inp svg { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); width: 20px; height: 20px; color: var(--faint); }
        .rt #scan { width: 100%; height: 44px; border-radius: 10px; border: 2px solid #d6e3f6; background: #f4f7fd; padding: 0 14px 0 48px; font-size: 18px; letter-spacing: 1px; outline: none; font-family: ui-monospace, Consolas, monospace; }
        .rt #scan:focus { background: #fff; border-color: #2a78d6; box-shadow: 0 0 0 4px #2a78d61f; }
        .rt #scan::placeholder { font-family: inherit; font-size: 15px; letter-spacing: 0; color: var(--faint); }
        .rt .under { display: flex; align-items: center; gap: 8px; font-size: 12.5px; color: var(--muted); }
        .rt .dot { width: 8px; height: 8px; border-radius: 50%; background: var(--ok); }
        .rt .res { grid-column: 1 / -1; margin-top: 10px; border-top: 1px solid var(--line); padding-top: 10px; min-height: 70px; }
        .rt .idle { display: flex; align-items: center; gap: 12px; color: var(--muted); height: 62px; border: 2px dashed #d6e3f6; border-radius: 10px; padding: 0 16px; background: #f8fbff; }
        .rt .rh { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
        .rt .rh .bc { font-size: 17px; font-weight: 600; }
        .rt .rt-badge { display: inline-flex; font-size: 11px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; padding: 4px 8px; border-radius: 4px; color: #fff; background: var(--ink); }
        .rt .err .rt-badge { background: #d03b3b; }
        .rt .nm { margin-top: 6px; font-size: 14px; font-weight: 600; line-height: 1.4; }
        .rt .warn-msg { margin: 6px 0 0; padding: 6px 10px; border-radius: 6px; font-size: 12.5px; border-left: 3px solid #d88202; background: #fff5e6; color: #7a4a00; }
        .rt .src { margin-left: auto; font-size: 12px; color: var(--muted); }
        .rt .msg { margin: 10px 0 0; padding: 10px 12px; border-radius: 6px; font-size: 13.5px; border-left: 3px solid #d03b3b; background: #fdeeee; }
        .rt .xbtn { margin-left: auto; border: 1px solid #fbcaca; background: #fef4f4; color: #b91c1c; border-radius: 20px; padding: 3px 9px; font-size: 12px; font-weight: 600; cursor: pointer; }
        .rt .xbtn kbd { font-size: 10.5px; border: 1px solid #fbcaca; border-radius: 4px; padding: 0 4px; background: #fff; color: #b91c1c; }

        /* Hasil scan: gambar roll | info | input qty */
        .rt .found { display: grid; grid-template-columns: 190px minmax(0, 1fr) 300px; gap: 12px; align-items: stretch; }
        .rt .rv { background: linear-gradient(160deg, #fff, color-mix(in srgb, var(--c) 14%, #fff)); border: 1px solid color-mix(in srgb, var(--c) 30%, #fff); border-radius: 10px; padding: 4px 6px 6px; position: relative; }
        .rt .rv svg { display: block; width: 100%; height: auto; max-height: 120px; }
        .rt .rv svg .an { transition: r .3s ease, height .3s ease, y .3s ease; }
        .rt .rv .ul { position: absolute; left: 10px; top: 8px; font-size: 11px; font-weight: 700; letter-spacing: 1px; color: #fff; background: var(--c); padding: 3px 8px; border-radius: 20px; }
        .rt .rleg div { display: flex; align-items: center; justify-content: space-between; gap: 6px; background: #fff; border: 1px solid var(--line); border-radius: 8px; padding: 4px 8px; margin-top: 4px; }
        .rt .rleg small { display: flex; align-items: center; gap: 6px; font-size: 11px; color: var(--muted); font-weight: 600; white-space: nowrap; }
        .rt .rleg small i { width: 10px; height: 10px; border-radius: 3px; }
        .rt .rleg b { font-size: 13px; white-space: nowrap; font-family: ui-monospace, Consolas, monospace; }
        .rt .rleg .go i { background: repeating-linear-gradient(135deg, var(--c) 0 2px, #fff 2px 4px); border: 1px solid var(--c); }
        .rt .rleg .stay i { background: var(--c); }
        .rt .rleg .go.on { border-color: var(--c); }
        .rt .rleg .go.bad { border-color: var(--err); background: var(--err-lt); }
        .rt .rleg .go.bad b { color: var(--err); }
        .rt .info { min-width: 0; }
        .rt .facts { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); border: 1px solid color-mix(in srgb, var(--c) 25%, #fff); background: color-mix(in srgb, var(--c) 5%, #fff); border-radius: 6px; margin-top: 8px; }
        .rt .facts div { padding: 7px 10px; min-width: 0; border-left: 1px solid color-mix(in srgb, var(--c) 20%, #fff); }
        .rt .facts div:first-child { border-left: 0; }
        .rt .facts small { display: block; font-size: 11px; color: color-mix(in srgb, var(--c) 70%, #3f3f46); text-transform: uppercase; letter-spacing: .8px; margin-bottom: 3px; }
        .rt .facts b { display: block; font-size: 14px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .rt .facts .qty b { font-size: 16px; color: var(--ok); }
        .rt .qcol { background: color-mix(in srgb, var(--c) 6%, #fff); border: 1px solid color-mix(in srgb, var(--c) 22%, #fff); border-radius: 10px; padding: 10px 12px; }
        .rt .qa { display: grid; grid-template-columns: 1fr auto; gap: 6px; }
        .rt .qa label { grid-column: 1 / -1; font-size: 12px; font-weight: 600; color: var(--ink2); margin: 0; }
        .rt .qbox { grid-column: 1 / -1; position: relative; }
        .rt #qty { width: 100%; height: 42px; border: 2px solid var(--line); border-radius: 6px; padding: 0 56px 0 14px; font-size: 19px; font-weight: 600; outline: none; font-family: ui-monospace, Consolas, monospace; }
        .rt #qty:focus { border-color: var(--c); box-shadow: 0 0 0 4px color-mix(in srgb, var(--c) 15%, transparent); }
        .rt #qty.bad { border-color: var(--err); background: var(--err-lt); }
        .rt .qbox .u { position: absolute; right: 14px; top: 50%; transform: translateY(-50%); font-weight: 600; color: var(--muted); }
        .rt .seg { display: flex; border: 1px solid var(--line); border-radius: 6px; overflow: hidden; height: 36px; }
        .rt .seg button { flex: 1; border: 0; background: #fff; padding: 0 14px; font-weight: 600; cursor: pointer; color: var(--muted); font-size: 13px; }
        .rt .seg button + button { border-left: 1px solid var(--line); }
        .rt .seg button.on { background: var(--c); color: #fff; }
        .rt .ghost { height: 36px; border: 1px solid var(--line); background: #fff; border-radius: 6px; padding: 0 14px; cursor: pointer; font-weight: 600; font-size: 13px; color: var(--ink2); }
        .rt .qa.no-seg .ghost { grid-column: 1 / -1; }
        .rt .send { grid-column: 1 / -1; height: 40px; border: 0; border-radius: 6px; font-weight: 600; cursor: pointer; color: #fff; background: linear-gradient(135deg, var(--c), color-mix(in srgb, var(--c) 70%, #18181b)); box-shadow: 0 6px 16px color-mix(in srgb, var(--c) 35%, transparent); }
        .rt .send:disabled { background: #d4d4d8; box-shadow: none; cursor: not-allowed; }
        .rt .qhint { margin-top: 6px; font-size: 12px; color: var(--muted); }
        .rt .qhint b { color: var(--c); }
        .rt .qhint.bad, .rt .qhint.bad b { color: var(--err); }

        /* Ringkasan (kanan atas) */
        .rt .sum { display: flex; flex-direction: column; gap: 8px; }
        .rt .tile { border-radius: 10px; padding: 10px 14px; color: #fff; position: relative; overflow: hidden; box-shadow: 0 8px 20px #18181b1a; cursor: pointer; }
        .rt .tile:hover { filter: brightness(1.06); }
        .rt .tile .lbl { color: #ffffffc0; }
        .rt .tile b { display: block; font-size: 20px; font-weight: 700; font-family: ui-monospace, Consolas, monospace; }
        .rt .tile b em { font-style: normal; font-family: inherit; font-size: 13px; font-weight: 500; color: #ffffffb0; margin-left: 4px; }
        .rt .tile small { font-size: 12.5px; color: #ffffffd0; }
        .rt .t1 { background: linear-gradient(135deg, #2a78d6, #6250d6); }
        .rt .t2 { background: linear-gradient(135deg, #1baf7a, #12855c); }
        .rt .t3 { background: linear-gradient(135deg, #f59e0b, #eb6834); }
        .rt .ti { position: absolute; right: 10px; top: 9px; width: 28px; height: 28px; border-radius: 8px; background: #ffffff26; display: grid; place-items: center; font-size: 13px; }
        .rt .umx { display: flex; gap: 2px; height: 6px; border-radius: 4px; overflow: hidden; margin: 5px 0 4px; background: #ffffff40; }

        /* Tab */
        .rt .rt-main { margin-top: 12px; }
        .rt .tabh { display: flex; gap: 4px; padding: 0 12px; border-bottom: 1px solid var(--line); background: linear-gradient(90deg, #f4f7fd, #faf5ff); border-radius: 12px 12px 0 0; }
        .rt .tabh > button { border: 0; background: none; padding: 10px; font-weight: 600; color: var(--muted); cursor: pointer; border-bottom: 2px solid transparent; margin-bottom: -1px; }
        .rt .tabh > button.on { color: #3b3a8f; border-color: #6250d6; }
        .rt .tabh > button span { font-family: ui-monospace, Consolas, monospace; font-size: 12px; margin-left: 4px; background: #ffffffb0; border-radius: 10px; padding: 1px 7px; color: var(--faint); }
        .rt .tabh > button.on span { background: #6250d6; color: #fff; }
        .rt .tool { display: flex; gap: 6px; align-items: center; padding: 8px 14px; border-bottom: 1px solid var(--line); flex-wrap: wrap; }
        .rt .tool input[type=text] { flex: 1; min-width: 220px; max-width: 380px; border: 1px solid var(--line); border-radius: 6px; padding: 6px 10px; outline: none; }
        .rt .tool input:focus { border-color: #6250d6; }
        .rt .chips { display: flex; gap: 4px; }
        .rt .chips button { border: 1px solid var(--line); background: #fff; border-radius: 20px; padding: 4px 10px; cursor: pointer; font-size: 12.5px; font-weight: 600; color: var(--ink2); }
        .rt .chips button.on { background: #3b3a8f; border-color: #3b3a8f; color: #fff; }
        .rt .udot { display: inline-block; width: 8px; height: 8px; border-radius: 50%; background: var(--c); margin-right: 5px; }
        .rt .vt { display: flex; border: 1px solid var(--line); border-radius: 6px; overflow: hidden; }
        .rt .vt button { border: 0; background: #fff; padding: 6px 10px; cursor: pointer; color: var(--muted); font-size: 12.5px; font-weight: 600; }
        .rt .vt button.on { background: #3b3a8f; color: #fff; }
        .rt .exp { display: inline-flex; align-items: center; gap: 6px; border: 0; border-radius: 6px; padding: 6px 12px; font-weight: 600; font-size: 13px; cursor: pointer; color: #fff; background: linear-gradient(135deg, #1baf7a, #15803d); box-shadow: 0 4px 12px #15803d33; }
        .rt .exp:disabled { background: #d4d4d8; box-shadow: none; cursor: not-allowed; }
        .rt .empty { padding: 36px; text-align: center; color: var(--muted); }

        /* Info jumlah roll */
        .rt .rinfo { display: flex; align-items: center; gap: 8px; padding: 8px 14px; border-bottom: 1px solid var(--line); background: linear-gradient(90deg, #f4f7fd, #fdf8f4); flex-wrap: wrap; }
        .rt .rinfo .box { background: #fff; border: 1px solid #ebe9f2; border-left: 4px solid var(--c); border-radius: 8px; padding: 5px 12px; display: flex; align-items: center; gap: 8px; }
        .rt .rinfo .box.tot { flex-direction: column; align-items: flex-start; gap: 0; background: linear-gradient(135deg, #3b3a8f, #6250d6); border: 0; color: #fff; }
        .rt .rinfo .box.tot .lbl { color: #ffffffb0; }
        .rt .rinfo .lbl { font-size: 10.5px; display: block; }
        .rt .rinfo b { display: block; font-size: 16px; font-weight: 700; font-family: ui-monospace, Consolas, monospace; }
        .rt .rinfo b em { font-style: normal; font-size: 12px; margin-left: 3px; opacity: .7; }

        /* Kartu roll */
        .rt .rgrid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 8px; padding: 10px 14px; }
        .rt .rcard { border: 1px solid color-mix(in srgb, var(--c) 22%, #fff); border-left: 4px solid var(--c); border-radius: 8px; padding: 8px 10px; display: flex; gap: 10px; cursor: pointer; text-align: left; align-items: center; background: linear-gradient(150deg, #fff 40%, color-mix(in srgb, var(--c) 10%, #fff)); transition: .15s; }
        .rt .rcard:hover { box-shadow: 0 4px 14px #18181b14; transform: translateY(-1px); }
        .rt .rcard.sel { box-shadow: inset 0 0 0 1px var(--c); }
        .rt .rcard .tx { min-width: 0; flex: 1; }
        .rt .rcard .b { font-family: ui-monospace, Consolas, monospace; font-size: 12.5px; font-weight: 600; }
        .rt .rcard .n { font-size: 11px; color: var(--muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .rt .rcard .s { font-family: ui-monospace, Consolas, monospace; font-weight: 700; font-size: 15px; color: color-mix(in srgb, var(--c) 75%, #18181b); }
        .rt .rcard .s em, .rt .hq em { font-style: normal; font-size: 11.5px; color: var(--muted); font-weight: 600; margin-left: 3px; }

        /* Tabel */
        .rt .tw { overflow: auto; }
        .rt table { border-collapse: collapse; width: 100%; font-size: 13px; }
        .rt th { background: #f4f3fa; color: #5b5a8a; text-align: left; font-weight: 600; font-size: 11px; letter-spacing: .8px; text-transform: uppercase; padding: 7px 12px; border-bottom: 1px solid var(--line); white-space: nowrap; }
        .rt td { padding: 7px 12px; border-bottom: 1px solid #efefec; white-space: nowrap; vertical-align: middle; }
        .rt td.nm2 { white-space: normal; min-width: 260px; }
        .rt .r { text-align: right; }
        .rt .bcc { display: flex; align-items: center; gap: 8px; }
        .rt .rbtn { border: 1px solid var(--line); background: #fff; border-radius: 6px; padding: 3px 10px; font-size: 12.5px; font-weight: 600; cursor: pointer; }
        .rt .st { font-size: 12px; font-weight: 600; border-radius: 20px; padding: 2px 9px; }
        .rt .st.ok { color: var(--ok); background: #f0fdf4; border: 1px solid #bbf7d0; }
        .rt .st.pd { color: var(--warn); background: #fff7ed; border: 1px solid #fed7aa; }
        .rt .undo { border: 1px solid #fbcaca; background: #fff; color: #b91c1c; border-radius: 6px; padding: 3px 9px; font-size: 11.5px; font-weight: 600; cursor: pointer; }
        .rt .edq { border: 1px solid #c7d2fe; background: #fff; color: #3b3a8f; border-radius: 6px; padding: 3px 9px; font-size: 11.5px; font-weight: 600; cursor: pointer; margin-right: 4px; }
        .rt .apv { font-size: 11.5px; font-weight: 600; color: #3b3a8f; }

        /* Pager */
        .rt .pager { display: flex; align-items: center; gap: 10px; padding: 8px 14px; border-top: 1px solid var(--line); font-size: 12.5px; flex-wrap: wrap; }
        .rt .pager select { border: 1px solid var(--line); border-radius: 6px; padding: 3px 6px; }
        .rt .pg { display: flex; gap: 4px; margin: 0 auto; align-items: center; }
        .rt .pg button { min-width: 30px; height: 30px; border: 1px solid var(--line); background: #fff; border-radius: 8px; cursor: pointer; font-weight: 600; color: var(--ink2); }
        .rt .pg button.on { background: linear-gradient(135deg, #3b3a8f, #6250d6); color: #fff; border-color: transparent; }
        .rt .pg button:disabled { opacity: .35; cursor: not-allowed; }

        /* Histori */
        .rt .dr { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
        .rt .dr input[type=date] { border: 1px solid var(--line); border-radius: 6px; padding: 5px 8px; font-size: 13px; }
        .rt .pre { display: flex; border: 1px solid var(--line); border-radius: 6px; overflow: hidden; }
        .rt .pre button { border: 0; background: #fff; padding: 6px 10px; font-size: 12.5px; font-weight: 600; color: var(--muted); cursor: pointer; }
        .rt .pre button + button { border-left: 1px solid var(--line); }
        .rt .pre button.on { background: #eef0ff; color: #3b3a8f; box-shadow: inset 0 -2px 0 #6250d6; }
        .rt .dsearch { border: 0; border-radius: 6px; padding: 6px 14px; font-weight: 600; font-size: 13px; cursor: pointer; color: #fff; background: linear-gradient(135deg, #3b3a8f, #6250d6); }
        .rt .hsum { display: flex; gap: 12px; padding: 6px 14px; border-bottom: 1px solid var(--line); font-size: 12.5px; color: var(--muted); flex-wrap: wrap; background: linear-gradient(90deg, #f4f7fd, #fdf8f4); }
        .rt .hsum b { color: var(--ink); }
        .rt .hgrid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 10px; padding: 12px 14px; }
        .rt .hcard { border: 1px solid color-mix(in srgb, var(--c) 22%, #fff); border-left: 4px solid var(--c); border-radius: 10px; background: linear-gradient(150deg, #fff 45%, color-mix(in srgb, var(--c) 8%, #fff)); cursor: pointer; overflow: hidden; }
        .rt .hcard:hover { box-shadow: 0 6px 16px #18181b14; }
        .rt .hst { padding: 6px 12px; font-size: 12px; font-weight: 700; }
        .rt .hcard.ok .hst { background: #dcfce7; color: #15803d; }
        .rt .hcard.pd .hst { background: #ffedd5; color: #c2410c; }
        .rt .hb { display: flex; align-items: center; gap: 10px; padding: 10px 12px 6px; }
        .rt .hx { min-width: 0; flex: 1; }
        .rt .hx .b { font-family: ui-monospace, Consolas, monospace; font-weight: 600; font-size: 13px; }
        .rt .hx .n { font-size: 11.5px; color: var(--muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .rt .hq { font-family: ui-monospace, Consolas, monospace; font-weight: 700; font-size: 19px; color: color-mix(in srgb, var(--c) 80%, #18181b); white-space: nowrap; }
        .rt .hm { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; padding: 8px 12px 10px; font-size: 12px; border-top: 1px dashed var(--line); }
        .rt .hm small { display: block; font-size: 10px; font-weight: 700; letter-spacing: .8px; text-transform: uppercase; color: var(--faint); }

        /* Modal detail roll */
        .rt-mo { position: fixed; inset: 0; background: #18181b70; display: none; align-items: center; justify-content: center; z-index: 1060; padding: 20px; }
        .rt-mo.on { display: flex; }
        .rt-mo .mbox { background: #fff; border-radius: 14px; width: 100%; max-width: 640px; max-height: 90vh; overflow: auto; box-shadow: 0 24px 60px #0004; }
        .rt-mo .mhd { display: flex; gap: 14px; align-items: flex-start; padding: 16px 18px; color: #fff; border-radius: 14px 14px 0 0; background: linear-gradient(135deg, var(--c), color-mix(in srgb, var(--c) 65%, #18181b)); }
        .rt-mo .mhd h3 { margin: 6px 0 2px; font-family: ui-monospace, Consolas, monospace; font-size: 20px; }
        .rt-mo .mhd p { margin: 0; font-size: 13px; opacity: .92; }
        .rt-mo .mhd .ub { font-size: 11px; font-weight: 700; letter-spacing: 1px; background: #ffffff30; border-radius: 20px; padding: 3px 9px; }
        .rt-mo .mx { margin-left: auto; border: 0; background: #ffffff26; color: #fff; width: 32px; height: 32px; border-radius: 8px; cursor: pointer; }
        .rt-mo .kvs { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; padding: 16px 18px; }
        .rt-mo .kvs div { border: 1px solid #e4e4e0; border-radius: 10px; padding: 8px 12px; min-width: 0; }
        .rt-mo .kvs small { display: block; font-size: 10.5px; font-weight: 600; letter-spacing: .8px; text-transform: uppercase; color: #71717a; }
        .rt-mo .kvs b { display: block; font-size: 15px; margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .rt-mo .kvs .wide { grid-column: 1 / -1; }
        .rt-mo .kvs .main { border-color: var(--c); background: color-mix(in srgb, var(--c) 7%, #fff); }
        .rt-mo .mhs { padding: 0 18px 14px; }
        .rt-mo .mhs table { width: 100%; font-size: 12.5px; }
        .rt-mo .mhs td, .rt-mo .mhs th { padding: 6px 10px; border-bottom: 1px solid #efefec; }
        .rt-mo .mft { display: flex; padding: 12px 18px; border-top: 1px solid #e4e4e0; font-size: 12.5px; color: #71717a; background: #fafaf9; border-radius: 0 0 14px 14px; }
        .rt-mo .mft button { margin-left: auto; border: 1px solid #e4e4e0; background: #fff; border-radius: 8px; padding: 6px 16px; font-weight: 600; }
        .rt-mo .mft button + button { margin-left: 8px; }
        .rt-mo .mft .msave { border: 0; color: #fff; background: linear-gradient(135deg, var(--c), color-mix(in srgb, var(--c) 70%, #18181b)); }
        .rt-mo .mft .msave:disabled { background: #d4d4d8; cursor: not-allowed; }

        /* Modal edit qty retur */
        .rt-mo .eq { padding: 0 18px 16px; }
        .rt-mo .eq label { display: block; font-size: 12px; font-weight: 600; color: #3f3f46; margin-bottom: 4px; }
        .rt-mo .eq .qbox { position: relative; }
        .rt-mo .eq input { width: 100%; height: 42px; border: 2px solid #e4e4e0; border-radius: 6px; padding: 0 56px 0 14px; font-size: 19px; font-weight: 600; outline: none; font-family: ui-monospace, Consolas, monospace; }
        .rt-mo .eq input:focus { border-color: var(--c); box-shadow: 0 0 0 4px color-mix(in srgb, var(--c) 15%, transparent); }
        .rt-mo .eq input.bad { border-color: #b91c1c; background: #fef2f2; }
        .rt-mo .eq .u { position: absolute; right: 14px; top: 50%; transform: translateY(-50%); font-weight: 600; color: #71717a; }
        .rt-mo .eq .qhint { margin-top: 6px; font-size: 12px; color: #71717a; }
        .rt-mo .eq .qhint b { color: var(--c); }
        .rt-mo .eq .qhint.bad, .rt-mo .eq .qhint.bad b { color: #b91c1c; }

        /* Loading: spinner kecil + area tab yang sedang memuat */
        .rt .spin { display: inline-block; width: 18px; height: 18px; border: 3px solid #d6e3f6; border-top-color: #2a78d6; border-radius: 50%; animation: rt-spin .7s linear infinite; vertical-align: middle; }
        @keyframes rt-spin { to { transform: rotate(360deg); } }
        .rt .loading-box { display: flex; align-items: center; justify-content: center; gap: 10px; padding: 36px; color: var(--muted); }
        .rt #pane { position: relative; min-height: 120px; }
        .rt #pane.is-loading > *:not(.tool) { opacity: .45; pointer-events: none; }
        .rt #pane.is-loading:after { content: ""; position: absolute; left: 50%; top: 60px; width: 32px; height: 32px; margin-left: -16px; border: 4px solid #e0dcf5; border-top-color: #6250d6; border-radius: 50%; animation: rt-spin .7s linear infinite; }
        .rt .send .spin { width: 14px; height: 14px; border-width: 2px; border-color: #ffffff66; border-top-color: #fff; margin-right: 6px; }

        /* Notifikasi kecil di bawah */
        .rt-toast { position: fixed; left: 50%; bottom: 24px; transform: translate(-50%, 120px); opacity: 0; z-index: 1070; display: flex; align-items: center; gap: 14px; padding: 10px 10px 10px 16px; border-radius: 6px; color: #fff; background: linear-gradient(135deg, #18181b, #3b3a8f); transition: transform .2s, opacity .2s; white-space: nowrap; }
        .rt-toast.on { transform: translate(-50%, 0); opacity: 1; }
        .rt-toast .ub { border: 0; background: #fff; color: #3b3a8f; font-weight: 700; border-radius: 6px; padding: 5px 12px; cursor: pointer; }

        @media (max-width: 1200px) { .rt .found { grid-template-columns: 170px minmax(0, 1fr); } .rt .qcol { grid-column: 1 / -1; } }
        @media (max-width: 1000px) { .rt .grid { grid-template-columns: 1fr; } .rt .sum { flex-direction: row; } .rt .tile { flex: 1; } }
        @media (max-width: 700px) { .rt .scan, .rt .found { grid-template-columns: 1fr; } .rt .facts { grid-template-columns: repeat(2, 1fr); } }
    </style>
@endsection

@section('content')
    <div class="rt mb-3">
        <div class="hero">
            <div class="hico">
                <svg viewBox="0 0 40 40"><rect x="14" y="9" width="20" height="22" rx="2" fill="#ffffff55"/><circle cx="14" cy="20" r="11" fill="#fff"/><circle cx="14" cy="20" r="7" fill="none" stroke="#2a78d6" stroke-width="2"/><circle cx="14" cy="20" r="3" fill="#eb6834"/></svg>
            </div>
            <div>
                <h5 class="text-sb">Retur Fabric ke Warehouse</h5>
                <p>Scan roll, isi qty, kirim ke Warehouse.</p>
            </div>
            <div class="flow"><span class="a">✂ Cutting</span><span class="ar">→</span><span class="b">▤ Warehouse</span></div>
        </div>

        <div class="grid">
            {{-- Area scan --}}
            <section class="rt-card scan">
                <div class="inp">
                    <input id="scan" autocomplete="off" placeholder="Scan barcode roll di sini" autofocus>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2M7 8v8M10 8v8M13 8v8M17 8v8"/></svg>
                </div>
                <div class="under"><span class="dot"></span>Siap scan. Tekan Enter setelah barcode terisi.</div>
                <div class="res" id="res"></div>
            </section>

            {{-- Ringkasan --}}
            <aside class="sum" id="sum"></aside>
        </div>

        {{-- Tab: Roll di Cutting / Histori --}}
        <section class="rt-card rt-main" id="main">
            <div class="tabh" id="tabh">
                <button data-t="roll" class="on">Roll di Cutting<span id="cRoll">0</span></button>
                <button data-t="hist">Histori Pengeluaran<span id="cHist">0</span></button>
            </div>
            <div id="pane"><div class="loading-box"><span class="spin"></span> Memuat data…</div></div>
        </section>
    </div>

    <div class="rt-toast" id="toast"></div>
    <div class="rt-mo" id="mo"><div class="mbox" id="mbox"></div></div>
@endsection

@section('custom-script')
    <script>
        /* =========================================================
         * URL dan data dasar
         * ========================================================= */
        const URL_SUMMARY = '{{ route('summary-cutting-return') }}';
        const URL_ROLLS   = '{{ route('rolls-cutting-return') }}';
        const URL_SCAN    = '{{ route('scan-cutting-return') }}';
        const URL_HISTORY = '{{ route('history-cutting-return') }}';
        const URL_STORE   = '{{ route('store-cutting-return') }}';
        const URL_DESTROY = '{{ route('destroy-cutting-return') }}';
        const URL_UPDATE  = '{{ route('update-cutting-return') }}';
        const CSRF        = '{{ csrf_token() }}';

        // Satuan: Y = yard, M = meter, K = kg, O = lainnya
        const UNIT = {
            Y: { name: 'YARD',  short: 'yd', color: '#2a78d6', dark: '#1d5ba6', light: '#d6e6f8', max: 120 },
            M: { name: 'METER', short: 'm',  color: '#eb6834', dark: '#b84a1c', light: '#fbdccf', max: 100 },
            K: { name: 'KG',    short: 'kg', color: '#1baf7a', dark: '#12855c', light: '#cdeee1', max: 25 },
            O: { name: '-',     short: '',   color: '#71717a', dark: '#3f3f46', light: '#e4e4e7', max: 100 },
        };
        const YARD_TO_METER = 0.9144;

        /* =========================================================
         * Fungsi bantu kecil
         * ========================================================= */
        function el(id) { return document.getElementById(id); }
        function round2(v) { return Math.round(v * 100) / 100; }
        function fmt(v, digit = 2) { return Number(v).toLocaleString('id-ID', { maximumFractionDigits: digit }); }
        function esc(s) { return String(s ?? '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c])); }
        function pad(n) { return String(n).padStart(2, '0'); }
        function toDate(s) { return new Date(String(s).replace(' ', 'T')); }        // "2026-12-10 08:00:00" -> Date
        function dateKey(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
        function timeText(d) { return pad(d.getHours()) + ':' + pad(d.getMinutes()); }
        function dateText(d) { return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short' }); }

        // Loading layar penuh bawaan layout (#loading), untuk proses yang harus ditunggu
        function loading(show) { el('loading').classList.toggle('d-none', !show); }

        // Loading di area tab (daftar roll / histori), tombol cari tetap bisa diketik
        function paneLoading(show) { el('pane').classList.toggle('is-loading', show); }

        // Ubah unit dari database (YARD, YRD, METER, KGM) ke kode Y / M / K
        function unitCode(unit) {
            unit = String(unit || '').toUpperCase();
            if (unit == 'YARD' || unit == 'YRD') return 'Y';
            if (unit == 'METER') return 'M';
            if (unit == 'KGM' || unit == 'KG') return 'K';
            return 'O';
        }

        // Konversi yard <-> meter. u = satuan asal
        function convert(v, u) { return u == 'Y' ? round2(v * YARD_TO_METER) : round2(v / YARD_TO_METER); }

        // Teks qty + satuan, contoh "12,5 yd"
        function qtyText(v, u) { return fmt(v) + ' ' + UNIT[u].short; }

        // Angka dari input (boleh pakai koma)
        function parseQty(s) {
            s = String(s).trim().replace(/\s/g, '');
            if (!s) return NaN;
            if (s.includes(',')) s = s.replace(/\./g, '').replace(',', '.');
            return Number(s);
        }

        // Data roll dari server -> bentuk yang dipakai di tampilan
        function toRoll(row) {
            return {
                bc: row.id_roll,
                id: row.id_item,
                name: row.detail_item || '-',
                color: row.color || '-',
                saldo: round2(Number(row.qty) || 0),
                u: unitCode(row.unit),
                unit: row.unit,
                // Pembanding: saldo Mutasi Fabric Barcode (hanya ada saat scan / detail 1 roll)
                saldoSistem: row.saldo_sistem,
                unitSistem: row.unit_sistem,
                selisih: row.selisih,
                toleransi: row.toleransi,
            };
        }

        // Pesan kalau saldo scanned_item beda dengan saldo mutasi melebihi toleransi
        function selisihText(r) {
            if (r.selisih == null || Math.abs(r.selisih) <= r.toleransi) return '';
            return `⚠ Saldo roll (scanned_item) <b>${qtyText(r.saldo, r.u)}</b> berbeda dengan saldo Mutasi Fabric Barcode <b>${fmt(r.saldoSistem)} ${esc(String(r.unitSistem || '').toLowerCase())}</b>, selisih ${fmt(r.selisih)} ${UNIT[r.u].short}. Retur mengikuti saldo roll (scanned_item).`;
        }

        /* =========================================================
         * Gambar roll (SVG)
         * ========================================================= */
        // Jari-jari roll mengikuti saldo (makin banyak saldo, makin besar)
        function radius(saldo, u, min, max) {
            const ratio = Math.min(1, Math.max(0, saldo) / UNIT[u].max);
            return min + (max - min) * Math.sqrt(ratio);
        }

        // Roll kecil tampak depan (untuk kartu & tabel)
        function miniRoll(u, saldo, size = 44) {
            const c = UNIT[u], h = size / 2, R = radius(saldo, u, size * 0.24, h - 1), r0 = size * 0.12;
            let rings = '';
            for (let k = 1; k <= 3; k++) {
                rings += `<circle cx="${h}" cy="${h}" r="${r0 + (R - r0) * k / 4}" fill="none" stroke="#ffffff55"/>`;
            }
            return `<svg width="${size}" height="${size}" viewBox="0 0 ${size} ${size}" style="flex:none">
                <circle cx="${h}" cy="${h}" r="${h - 1}" fill="none" stroke="#e4e4e0" stroke-dasharray="2 3"/>
                <circle cx="${h}" cy="${h}" r="${R}" fill="${c.color}"/>${rings}
                <circle cx="${h}" cy="${h}" r="${r0}" fill="#fff" stroke="${c.dark}" stroke-width="1.5"/></svg>`;
        }

        // Roll besar 3D sederhana (hasil scan). Bagian arsir = yang akan dikirim
        function bigRoll(u) {
            const c = UNIT[u];
            return `<svg viewBox="0 0 230 160">
                <defs>
                    <pattern id="hp" width="6" height="6" patternUnits="userSpaceOnUse" patternTransform="rotate(45)"><rect width="6" height="6" fill="${c.light}"/><rect width="2.5" height="6" fill="${c.color}"/></pattern>
                    <pattern id="hpb" width="6" height="6" patternUnits="userSpaceOnUse" patternTransform="rotate(45)"><rect width="6" height="6" fill="#fde2e2"/><rect width="2.5" height="6" fill="#d03b3b"/></pattern>
                    <linearGradient id="bg" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="${c.color}"/><stop offset=".55" stop-color="${c.dark}"/><stop offset="1" stop-color="${c.color}"/></linearGradient>
                </defs>
                <ellipse cx="135" cy="148" rx="80" ry="6" fill="#18181b14"/>
                <rect id="bOut" class="an" x="80" y="20" width="110" height="120" fill="url(#hp)"/>
                <ellipse id="eOut" cx="190" cy="80" rx="18" ry="60" fill="url(#hp)"/>
                <rect id="bIn" class="an" x="80" y="20" width="110" height="120" fill="url(#bg)"/>
                <ellipse id="eIn" cx="190" cy="80" rx="18" ry="60" fill="${c.dark}"/>
                <circle id="fOut" class="an" cx="80" cy="80" r="60" fill="url(#hp)" stroke="#fff" stroke-width="1.5"/>
                <circle id="fIn" class="an" cx="80" cy="80" r="60" fill="${c.color}"/>
                <circle cx="80" cy="80" r="13" fill="#fff" stroke="${c.dark}" stroke-width="3"/>
                <circle cx="80" cy="80" r="5" fill="${c.light}"/></svg>`;
        }

        // Perbarui gambar roll besar sesuai qty retur
        function drawRoll(saldo, retur, over) {
            if (!el('fIn')) return;
            const R = radius(saldo, cur.u, 36, 62), r0 = 13;
            const sisa = Math.max(0, saldo - Math.min(retur, saldo));
            const rr = r0 + (R - r0) * Math.sqrt(saldo > 0 ? sisa / saldo : 0);

            el('fOut').style.r = R + 'px';
            el('fIn').style.r = rr + 'px';
            el('bOut').style.y = (80 - R) + 'px'; el('bOut').style.height = (2 * R) + 'px';
            el('bIn').style.y = (80 - rr) + 'px'; el('bIn').style.height = (2 * rr) + 'px';
            el('eOut').setAttribute('ry', R);
            el('eIn').setAttribute('ry', rr);

            const pattern = over ? 'url(#hpb)' : 'url(#hp)';
            ['fOut', 'bOut', 'eOut'].forEach(id => el(id).setAttribute('fill', pattern));
        }

        /* =========================================================
         * State halaman
         * ========================================================= */
        let cur = null;          // roll yang sedang di-scan
        let inputUnit = null;    // satuan input qty (Y / M / K)
        let sending = false;

        let TAB = 'roll';
        // Tab roll
        let ROLL_VIEW = 'grid', ROLL_PAGE = 1, ROLL_PER = 40, ROLL_UNIT = '', ROLL_SEARCH = '';
        let rollData = null;     // hasil terakhir dari server
        // Tab histori
        let HIST_VIEW = 'grid', HIST_PAGE = 1, HIST_PER = 20, HIST_STATUS = 'all', HIST_SEARCH = '';
        let DATE_FROM = dateKey(new Date(Date.now() - 6 * 864e5)), DATE_TO = dateKey(new Date()), DATE_PRESET = '7';

        const scan = el('scan'), res = el('res');

        /* =========================================================
         * Ringkasan (kanan atas)
         * ========================================================= */
        function loadSummary() {
            $.get(URL_SUMMARY, function (data) {
                const count = { Y: 0, M: 0, K: 0, O: 0 };
                Object.keys(data.roll_per_unit).forEach(unit => count[unitCode(unit)] += Number(data.roll_per_unit[unit]));
                const total = count.Y + count.M + count.K + count.O;

                el('sum').innerHTML = `
                    <div class="tile t1" id="sRoll"><span class="ti">▦</span><span class="lbl">Roll di Cutting</span><b>${fmt(total, 0)}<em>roll</em></b>
                        <div class="umx">${['Y', 'M', 'K'].map(u => `<i style="flex:${count[u]};background:${UNIT[u].color}"></i>`).join('')}</div>
                        <small>${['Y', 'M', 'K'].filter(u => count[u]).map(u => fmt(count[u], 0) + ' ' + UNIT[u].name.toLowerCase()).join(' · ') || 'Tidak ada roll'} →</small></div>
                    <div class="tile t2" id="sToday"><span class="ti">↗</span><span class="lbl">Retur hari ini</span><b>${data.retur_today}<em>roll</em></b><small>Lihat histori hari ini →</small></div>
                    <div class="tile t3" id="sPend"><span class="ti">⏳</span><span class="lbl">Pending</span><b>${data.retur_pending}<em>roll</em></b><small>Lihat histori →</small></div>`;
                el('cRoll').textContent = fmt(total, 0);

                el('sRoll').onclick = function () { openTab('roll'); };
                el('sToday').onclick = function () {
                    DATE_FROM = DATE_TO = dateKey(new Date()); DATE_PRESET = 'today'; HIST_STATUS = 'all';
                    openTab('hist');
                };
                el('sPend').onclick = function () {
                    DATE_FROM = data.oldest_pending || dateKey(new Date()); DATE_TO = dateKey(new Date()); DATE_PRESET = ''; HIST_STATUS = 'pd';
                    openTab('hist');
                };
            });
        }

        /* =========================================================
         * Scan barcode
         * ========================================================= */
        function showIdle() {
            res.innerHTML = `<div class="idle"><div><b style="color:var(--ink)">Belum ada scan</b><br>Detail roll muncul di sini setelah barcode di-scan.</div></div>`;
        }

        function showError(title, bc, message, name) {
            cur = null;
            res.innerHTML = `<div class="err">
                <div class="rh"><span class="rt-badge">${title}</span><span class="bc mono">${esc(bc)}</span></div>
                ${name ? `<div class="nm">${esc(name)}</div>` : ''}
                <div class="msg">${message}</div></div>`;
        }

        function lookup(raw) {
            const bc = String(raw).trim().toUpperCase();
            if (!bc) return;

            res.innerHTML = `<div class="loading-box"><span class="spin"></span> Mencari roll <b class="mono">${esc(bc)}</b>…</div>`;

            $.get(URL_SCAN + '/' + encodeURIComponent(bc))
                .done(function (data) {
                    const roll = toRoll(data.roll);
                    if (roll.saldo <= 0) {
                        showError('Saldo habis', bc, 'Saldo roll ini sudah 0, tidak bisa diretur.', roll.name);
                        return;
                    }
                    showFound(roll);
                })
                .fail(function (xhr) {
                    showError('Tidak dikenal', bc, (xhr.responseJSON && xhr.responseJSON.message) || 'Barcode tidak ditemukan.');
                });
        }

        // Tampilkan roll yang ditemukan + form qty
        function showFound(r) {
            cur = r;
            inputUnit = r.u;
            const c = UNIT[r.u];
            const canConvert = r.u == 'Y' || r.u == 'M';

            res.innerHTML = `<div class="found" style="--c:${c.color}">
                <div class="rv"><span class="ul">${c.name}</span>${bigRoll(r.u)}
                    <div class="rleg">
                        <div class="go" id="lgGo"><small><i></i>Ke Warehouse</small><b id="vGo">0 ${c.short}</b></div>
                        <div class="stay"><small><i></i>Tetap di Cutting</small><b id="vStay">${qtyText(r.saldo, r.u)}</b></div>
                    </div>
                </div>
                <div class="info">
                    <div class="rh"><span class="rt-badge" style="background:${c.color}">Roll ditemukan</span><span class="bc mono">${esc(r.bc)}</span>
                        <button class="xbtn" id="xscan">✕ Batal scan <kbd>Esc</kbd></button></div>
                    <div class="nm">${esc(r.name)}</div>
                    ${selisihText(r) ? `<div class="warn-msg">${selisihText(r)}</div>` : ''}
                    <div class="facts">
                        <div><small>ID Item</small><b class="mono">${esc(r.id)}</b></div>
                        <div><small>Warna</small><b title="${esc(r.color)}">${esc(r.color)}</b></div>
                        <div class="qty"><small>Saldo sekarang</small><b>${qtyText(r.saldo, r.u)}</b></div>
                        <div><small>Konversi</small><b>${canConvert ? '≈ ' + qtyText(convert(r.saldo, r.u), r.u == 'Y' ? 'M' : 'Y') : '—'}</b></div>
                    </div>
                </div>
                <div class="qcol">
                    <div class="qa ${canConvert ? '' : 'no-seg'}">
                        <label for="qty">Qty retur</label>
                        <div class="qbox"><input id="qty" inputmode="decimal" autocomplete="off" placeholder="0"><span class="u" id="qu"></span></div>
                        ${canConvert ? `<div class="seg" id="seg"><button data-u="Y">YD</button><button data-u="M">M</button></div>` : ''}
                        <button class="ghost" id="btnAll">Semua</button>
                        <button class="send" id="btnSend" disabled>Kirim ke Warehouse</button>
                    </div>
                    <div class="qhint" id="qh"></div>
                </div></div>`;

            if (el('seg')) {
                el('seg').querySelectorAll('button').forEach(b => b.onclick = () => setUnit(b.dataset.u));
            }
            setUnit(r.u, true);

            el('btnAll').onclick = function () {
                const all = inputUnit == cur.u ? cur.saldo : convert(cur.saldo, cur.u);
                el('qty').value = String(all).replace('.', ',');
                validate();
                el('qty').focus();
            };
            el('qty').oninput = validate;
            el('qty').onkeydown = function (e) {
                if (e.key == 'Enter') { e.preventDefault(); send(); }
                if (e.key == 'Escape') { cancelScan(); }
            };
            el('btnSend').onclick = send;
            el('xscan').onclick = cancelScan;

            document.querySelectorAll('.rcard').forEach(card => card.classList.toggle('sel', card.dataset.bc == r.bc));
            setTimeout(() => el('qty') && el('qty').focus(), 30);
        }

        // Ganti satuan input (YD <-> M). Angka yang sudah diisi ikut dikonversi
        function setUnit(u, silent) {
            const input = el('qty'), v = parseQty(input.value);
            if (!silent && u != inputUnit && v > 0) {
                const inRollUnit = inputUnit == cur.u ? v : convert(v, inputUnit);
                input.value = String(u == cur.u ? inRollUnit : convert(inRollUnit, cur.u)).replace('.', ',');
            }
            inputUnit = u;
            el('qu').textContent = UNIT[u].short;
            if (el('seg')) el('seg').querySelectorAll('button').forEach(b => b.classList.toggle('on', b.dataset.u == u));
            validate();
            if (!silent) input.focus();
        }

        // Qty yang diisi, dikonversi ke satuan asli roll
        function qtyInRollUnit() {
            const v = parseQty(el('qty').value);
            if (isNaN(v)) return NaN;
            return inputUnit == cur.u ? round2(v) : convert(v, inputUnit);
        }

        // Cek qty + update gambar dan pesan
        function validate() {
            if (!cur) return false;

            const raw = el('qty').value.trim();
            const v = parseQty(raw);
            const qty = qtyInRollUnit();
            const maxInInput = inputUnit == cur.u ? cur.saldo : convert(cur.saldo, cur.u);
            const over = !isNaN(qty) && qty > cur.saldo + 0.005;

            let ok = false, msg = '';
            if (raw == '') msg = `Maksimal <b>${qtyText(maxInInput, inputUnit)}</b>`;
            else if (isNaN(v)) msg = 'Isi angka yang benar';
            else if (v <= 0) msg = 'Qty harus lebih dari 0';
            else if (over) msg = `Melebihi saldo roll. Maksimal <b>${qtyText(maxInInput, inputUnit)}</b>`;
            else {
                ok = true;
                msg = `Sisa saldo di Cutting: <b>${qtyText(round2(Math.max(0, cur.saldo - qty)), cur.u)}</b>`;
                if (inputUnit != cur.u) msg += ` · tercatat <b>${qtyText(qty, cur.u)}</b>`;
            }

            const bad = raw != '' && !ok;
            el('qty').classList.toggle('bad', bad);
            el('qh').classList.toggle('bad', bad);
            el('qh').innerHTML = msg;
            el('btnSend').disabled = !ok || sending;

            const retur = isNaN(qty) || qty <= 0 ? 0 : qty;
            drawRoll(cur.saldo, retur, over);
            el('vGo').textContent = qtyText(retur, cur.u);
            el('vStay').textContent = qtyText(round2(Math.max(0, cur.saldo - retur)), cur.u);
            el('lgGo').classList.toggle('on', ok);
            el('lgGo').classList.toggle('bad', over);
            return ok;
        }

        // Simpan retur ke server
        function send() {
            if (!cur || sending || !validate()) return;

            let qty = qtyInRollUnit();
            if (qty > cur.saldo) qty = cur.saldo;

            sending = true;
            el('btnSend').disabled = true;
            el('btnSend').innerHTML = '<span class="spin"></span>Menyimpan...';
            loading(true);

            $.ajax({
                url: URL_STORE,
                type: 'post',
                data: { _token: CSRF, id_roll: cur.bc, qty: qty },
            }).done(function (data) {
                const retur = data.data;
                toast(`${retur.id_roll} · ${qtyText(qty, cur.u)} terkirim ke Warehouse`, function () { undoRetur(retur.id, retur.id_roll); });
                resetScan();
                refreshAll();
            }).fail(function (xhr) {
                toast((xhr.responseJSON && xhr.responseJSON.message) || 'Gagal menyimpan retur.');
                lookup(cur.bc); // ambil ulang saldo terbaru
            }).always(function () {
                sending = false;
                loading(false);
            });
        }

        // Batalkan retur (selama masih PENDING)
        function undoRetur(id, bc) {
            loading(true);
            $.ajax({
                url: URL_DESTROY + '/' + id,
                type: 'delete',
                headers: { 'X-CSRF-TOKEN': CSRF },
            }).done(function (data) {
                toast(`Dibatalkan · saldo ${bc} kembali ${fmt(data.saldo)} ${UNIT[unitCode(data.unit)].short}`);
                if (cur && cur.bc == bc) lookup(bc);
                refreshAll();
            }).fail(function (xhr) {
                toast((xhr.responseJSON && xhr.responseJSON.message) || 'Gagal membatalkan retur.');
            }).always(function () {
                loading(false);
            });
        }

        function cancelScan() {
            if (cur) toast(`Scan ${cur.bc} dibatalkan`);
            resetScan();
        }

        function resetScan() {
            cur = null;
            showIdle();
            scan.value = '';
            scan.focus();
            document.querySelectorAll('.rcard.sel').forEach(card => card.classList.remove('sel'));
        }

        function refreshAll() {
            loadSummary();
            loadRolls();
            loadHistory();
        }

        /* =========================================================
         * Tab
         * ========================================================= */
        function openTab(tab) {
            TAB = tab;
            el('tabh').querySelectorAll('button').forEach(b => b.classList.toggle('on', b.dataset.t == TAB));
            if (TAB == 'roll') loadRolls(); else loadHistory();
            el('main').scrollIntoView({ behavior: 'smooth' });
        }
        el('tabh').querySelectorAll('button').forEach(b => b.onclick = () => openTab(b.dataset.t));

        // Tombol nomor halaman
        function pagerHtml(page, lastPage, perOptions, per, from, to, total, label) {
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
         * Tab 1: Roll di Cutting (data per halaman dari server)
         * ========================================================= */
        function loadRolls() {
            if (TAB != 'roll') return;
            paneLoading(true);
            $.get(URL_ROLLS, { search: ROLL_SEARCH, unit: ROLL_UNIT, page: ROLL_PAGE, per_page: ROLL_PER }, function (data) {
                rollData = data;
                renderRolls();
            }).fail(function () {
                toast('Gagal memuat daftar roll.');
            }).always(function () {
                paneLoading(false);
            });
        }

        function renderRolls() {
            const data = rollData;
            const rows = data.data.map(toRoll);

            // Jumlah per satuan untuk chip & info
            const count = { Y: 0, M: 0, K: 0, O: 0 }, total = { Y: 0, M: 0, K: 0, O: 0 };
            data.per_unit.forEach(p => { count[unitCode(p.unit)] += Number(p.total_roll); total[unitCode(p.unit)] += Number(p.total_qty); });
            const countAll = count.Y + count.M + count.K + count.O;
            const from = data.total ? (data.page - 1) * ROLL_PER + 1 : 0;
            const to = Math.min(data.total, data.page * ROLL_PER);

            const chip = (code, label, n) => `<button data-u="${code}" class="${ROLL_UNIT == code ? 'on' : ''}">${code ? `<i class="udot" style="--c:${UNIT[code].color}"></i>` : ''}${label} ${fmt(n, 0)}</button>`;

            let body = '';
            if (!rows.length) {
                body = '<div class="empty">Tidak ada roll.</div>';
            } else if (ROLL_VIEW == 'grid') {
                body = `<div class="rgrid">${rows.map(r => `
                    <button class="rcard${cur && cur.bc == r.bc ? ' sel' : ''}" data-bc="${esc(r.bc)}" style="--c:${UNIT[r.u].color}" title="Klik untuk lihat detail roll">
                        ${miniRoll(r.u, r.saldo, 36)}
                        <div class="tx"><div class="b">${esc(r.bc)}</div><div class="n">${esc(r.name)}</div><div class="s">${fmt(r.saldo)}<em>${UNIT[r.u].short || esc(r.unit)}</em></div></div>
                    </button>`).join('')}</div>`;
            } else {
                body = `<div class="tw"><table><thead><tr><th>Barcode</th><th>ID Item</th><th>Item</th><th>Warna</th><th class="r">Saldo</th><th>Satuan</th><th></th></tr></thead><tbody>
                    ${rows.map(r => `<tr>
                        <td class="mono"><span class="bcc">${miniRoll(r.u, r.saldo, 22)}${esc(r.bc)}</span></td>
                        <td class="mono">${esc(r.id)}</td><td class="nm2">${esc(r.name)}</td><td>${esc(r.color)}</td>
                        <td class="r mono"><b>${fmt(r.saldo)}</b></td>
                        <td><i class="udot" style="--c:${UNIT[r.u].color}"></i>${esc(r.unit)}</td>
                        <td class="r"><button class="rbtn" data-bc="${esc(r.bc)}">Detail</button></td></tr>`).join('')}
                    </tbody></table></div>`;
            }

            el('pane').innerHTML = `
                <div class="tool">
                    <input type="text" id="rq" placeholder="Cari barcode, ID item, nama item…" value="${esc(ROLL_SEARCH)}">
                    <div class="chips">${chip('', 'Semua', countAll)}${[['Y', 'Yard'], ['M', 'Meter'], ['K', 'Kg']].filter(([u]) => count[u] || ROLL_UNIT == u).map(([u, l]) => chip(u, l, count[u])).join('')}</div>
                    <button class="exp" id="expR">⭳ Export</button>
                    <div class="vt" style="margin-left:auto"><button data-v="grid" class="${ROLL_VIEW == 'grid' ? 'on' : ''}">▦ Kartu</button><button data-v="list" class="${ROLL_VIEW == 'list' ? 'on' : ''}">☰ Tabel</button></div>
                </div>
                <div class="rinfo">
                    <div class="box tot"><span class="lbl">Jumlah roll</span><b>${fmt(data.total, 0)}<em>roll</em></b></div>
                    ${['Y', 'M', 'K'].filter(u => count[u] && (!ROLL_UNIT || ROLL_UNIT == u)).map(u => `
                        <div class="box" style="--c:${UNIT[u].color}">${miniRoll(u, UNIT[u].max * .8, 24)}
                            <div><span class="lbl">${UNIT[u].name} · ${fmt(count[u], 0)} roll</span><b>${fmt(round2(total[u]), u == 'K' ? 1 : 0)}<em>${UNIT[u].short}</em></b></div></div>`).join('')}
                    <span class="src" title="Daftar roll diambil dari Mutasi Fabric Barcode (dihitung ulang tiap 10 menit), qty dari scanned_item. Retur yang baru disimpan langsung mengurangi saldo.">Saldo dari scanned_item · daftar roll jam ${timeText(toDate(data.generated_at))}</span>
                </div>
                ${body}
                ${pagerHtml(data.page, data.last_page, [20, 40, 100], ROLL_PER, from, to, data.total, 'roll')}`;

            // Event
            let timer = null;
            el('rq').oninput = function () {
                clearTimeout(timer);
                timer = setTimeout(() => { ROLL_SEARCH = el('rq').value; ROLL_PAGE = 1; loadRolls(); }, 400);
            };
            el('pane').querySelectorAll('.chips button').forEach(b => b.onclick = () => { ROLL_UNIT = b.dataset.u; ROLL_PAGE = 1; loadRolls(); });
            el('pane').querySelectorAll('.vt button').forEach(b => b.onclick = () => { ROLL_VIEW = b.dataset.v; renderRolls(); });
            el('pane').querySelectorAll('.rcard, .rbtn').forEach(b => b.onclick = () => openRoll(b.dataset.bc));
            el('pane').querySelectorAll('.pg button[data-p]').forEach(b => b.onclick = () => { ROLL_PAGE = +b.dataset.p; loadRolls(); });
            el('pane').querySelector('.per').onchange = function () { ROLL_PER = +this.value; ROLL_PAGE = 1; loadRolls(); };
            el('expR').onclick = exportRolls;

            // Kursor tetap di kotak cari setelah tampilan di-render ulang
            if (ROLL_SEARCH) { const n = el('rq'); n.focus(); n.setSelectionRange(n.value.length, n.value.length); }
        }

        // Export Excel (.xlsx): file dibuat di server, filter cari & satuan ikut
        function exportRolls() {
            const params = $.param({ search: ROLL_SEARCH, unit: ROLL_UNIT });
            window.location = '{{ route('export-rolls-cutting-return') }}?' + params;
            toast('Menyiapkan file Excel…');
        }

        /* =========================================================
         * Tab 2: Histori pengeluaran (server-side: tanggal, cari,
         *        status, dan halaman semuanya diproses di server)
         * ========================================================= */
        let histData = null;     // hasil terakhir dari server

        // Parameter filter histori yang dikirim ke server
        function historyParams() {
            return { date_from: DATE_FROM, date_to: DATE_TO, search: HIST_SEARCH, status: HIST_STATUS };
        }

        function loadHistory() {
            const params = historyParams();
            params.page = HIST_PAGE;
            params.per_page = HIST_PER;

            if (TAB == 'hist') paneLoading(true);
            $.get(URL_HISTORY, params, function (data) {
                histData = data;
                el('cHist').textContent = data.count.all;
                if (TAB == 'hist') renderHistory();
            }).fail(function () {
                toast('Gagal memuat histori.');
            }).always(function () {
                paneLoading(false);
            });
        }

        // Pending = belum diterima Warehouse (kolom received belum 1)
        function isPending(h) { return h.received != 1; }

        // Qty retur hanya bisa diubah selama belum di-approve dan belum diterima Warehouse
        function isApproved(h) { return h.approved == 1; }
        function canEditQty(h) { return isPending(h) && !isApproved(h); }

        // Tombol untuk retur yang belum diterima Warehouse: Edit qty (kalau belum approve) + Batalkan
        function pendingActions(h) {
            return (
                    canEditQty(h)
                    ? `<button class="edq" data-id="${h.id}">✎ Edit qty</button><button class="undo" data-id="${h.id}" data-bc="${esc(h.id_roll)}">Batalkan</button>`
                    : `<span class="apv" title="Sudah di-approve, qty tidak bisa diubah">✓ Approved</span> `);
        }

        function renderHistory() {
            const data = histData;
            const rows = data.data;
            const from = data.total ? (data.page - 1) * HIST_PER + 1 : 0;
            const to = Math.min(data.total, data.page * HIST_PER);

            // Total qty per satuan (dari server)
            const total = { Y: 0, M: 0, K: 0 };
            data.per_unit.forEach(p => { const u = unitCode(p.unit); if (total[u] != null) total[u] += Number(p.total_qty); });

            el('pane').innerHTML = `
                <div class="tool">
                    <input type="text" id="hq" placeholder="Cari barcode, ID item, nama item, user…" value="${esc(HIST_SEARCH)}">
                    <div class="dr">
                        <div class="pre">${[['today', 'Hari ini'], ['7', '7 hari'], ['month', 'Bulan ini']].map(([k, l]) => `<button data-p="${k}" class="${DATE_PRESET == k ? 'on' : ''}">${l}</button>`).join('')}</div>
                        <input type="date" id="dFrom" value="${DATE_FROM}"><span class="muted">–</span><input type="date" id="dTo" value="${DATE_TO}">
                        <button class="dsearch" id="dSearch">🔍 Search</button>
                    </div>
                    <div class="chips">${[['all', 'Semua'], ['pd', 'Pending'], ['ok', 'Terima']].map(([k, l]) => `<button data-f="${k}" class="${HIST_STATUS == k ? 'on' : ''}">${l} ${data.count[k]}</button>`).join('')}</div>
                    <button class="exp" id="expH" ${data.total ? '' : 'disabled'}>⭳ Export Excel</button>
                    <div class="vt"><button data-v="grid" class="${HIST_VIEW == 'grid' ? 'on' : ''}">▦ Kartu</button><button data-v="list" class="${HIST_VIEW == 'list' ? 'on' : ''}">☰ Tabel</button></div>
                </div>
                <div class="hsum"><span><b>${fmt(data.total, 0)}</b> transaksi</span>
                    ${['Y', 'M', 'K'].filter(u => total[u]).map(u => `<span><i class="udot" style="--c:${UNIT[u].color}"></i>Total ${UNIT[u].name.toLowerCase()} <b>${qtyText(round2(total[u]), u)}</b></span>`).join('')}
                    <span style="margin-left:auto">${dateText(toDate(DATE_FROM + ' 00:00'))} – ${dateText(toDate(DATE_TO + ' 00:00'))}</span></div>
                ${HIST_VIEW == 'grid' ? historyCards(rows) : historyTable(rows)}
                ${pagerHtml(data.page, data.last_page, [20, 50, 100], HIST_PER, from, to, data.total, 'transaksi')}`;

            // Event
            let timer = null;
            el('hq').oninput = function () {
                clearTimeout(timer);
                timer = setTimeout(() => { HIST_SEARCH = el('hq').value; HIST_PAGE = 1; loadHistory(); }, 400);
            };
            el('pane').querySelectorAll('.pre button').forEach(b => b.onclick = () => setPreset(b.dataset.p));
            el('dSearch').onclick = applyDate;
            ['dFrom', 'dTo'].forEach(id => el(id).onkeydown = e => { if (e.key == 'Enter') applyDate(); });
            el('pane').querySelectorAll('.chips button').forEach(b => b.onclick = () => { HIST_STATUS = b.dataset.f; HIST_PAGE = 1; loadHistory(); });
            el('pane').querySelectorAll('.vt button').forEach(b => b.onclick = () => { HIST_VIEW = b.dataset.v; renderHistory(); });
            el('pane').querySelectorAll('.pg button[data-p]').forEach(b => b.onclick = () => { HIST_PAGE = +b.dataset.p; loadHistory(); });
            el('pane').querySelector('.per').onchange = function () { HIST_PER = +this.value; HIST_PAGE = 1; loadHistory(); };
            el('pane').querySelectorAll('.hcard').forEach(card => card.onclick = e => { if (!e.target.closest('.undo, .edq')) openRoll(card.dataset.bc); });
            el('pane').querySelectorAll('.undo').forEach(b => b.onclick = () => {
                if (confirm('Batalkan retur ' + b.dataset.bc + '? Saldo roll akan dikembalikan.')) undoRetur(b.dataset.id, b.dataset.bc);
            });
            el('pane').querySelectorAll('.edq').forEach(b => b.onclick = () => openEditQty(rows.find(h => h.id == b.dataset.id)));
            el('expH').onclick = exportHistory;

            // Kursor tetap di kotak cari setelah tampilan di-render ulang
            if (HIST_SEARCH) { const n = el('hq'); n.focus(); n.setSelectionRange(n.value.length, n.value.length); }
        }

        function historyCards(list) {
            if (!list.length) return '<div class="empty">Tidak ada transaksi di rentang tanggal ini.</div>';
            return `<div class="hgrid">${list.map(h => {
                const u = unitCode(h.unit), ok = !isPending(h), at = toDate(h.created_at);
                return `<div class="hcard ${ok ? 'ok' : 'pd'}" data-bc="${esc(h.id_roll)}" style="--c:${UNIT[u].color}" title="Klik untuk lihat detail roll">
                    <div class="hst">${ok ? '✓ Terima' : '● Pending'}</div>
                    <div class="hb">${miniRoll(u, Number(h.saldo) || 0, 40)}
                        <div class="hx"><div class="b">${esc(h.id_roll)}</div><div class="n" title="${esc(h.detail_item)}">${esc(h.detail_item)}</div></div>
                        <div class="hq">${fmt(h.qty)}<em>${UNIT[u].short || esc(h.unit)}</em></div></div>
                    <div class="hm">
                        <div><small>Dikirim</small>${dateText(at)} · ${timeText(at)}<br><span class="muted">${esc(h.created_by_username)}</span></div>
                        <div class="r">${ok
                            ? `<small>Diterima</small>${h.received_at ? dateText(toDate(h.received_at)) + ' · ' + timeText(toDate(h.received_at)) : '-'}<br><span class="muted">${esc(h.received_by_username)}</span>`
                            : `<small>Diterima</small><span class="muted">menunggu Warehouse…</span><br>${pendingActions(h)}`}</div>
                    </div></div>`;
            }).join('')}</div>`;
        }

        function historyTable(list) {
            return `<div class="tw"><table><thead><tr><th>Tanggal</th><th>Barcode</th><th>Item</th><th class="r">Qty retur</th><th>Dikirim oleh</th><th>Status Warehouse</th><th>Diterima</th></tr></thead><tbody>
                ${list.map(h => {
                    const u = unitCode(h.unit), ok = !isPending(h), at = toDate(h.created_at);
                    return `<tr>
                        <td>${dateText(at)} <span class="muted">${timeText(at)}</span></td>
                        <td class="mono">${esc(h.id_roll)}</td><td class="nm2">${esc(h.detail_item)}</td>
                        <td class="r mono"><b>${fmt(h.qty)}</b> ${UNIT[u].short || esc(h.unit)}</td>
                        <td>${esc(h.created_by_username)}</td>
                        <td>${ok ? '<span class="st ok">✓ Terima</span>' : '<span class="st pd">● Pending</span>'}</td>
                        <td>${ok
                            ? `${esc(h.received_by_username)} <span class="muted">${h.received_at ? dateText(toDate(h.received_at)) + ' ' + timeText(toDate(h.received_at)) : ''}</span>`
                            : pendingActions(h)}</td></tr>`;
                }).join('') || '<tr><td colspan="7" class="empty">Tidak ada transaksi di rentang tanggal ini.</td></tr>'}
                </tbody></table></div>`;
        }

        // Tombol cepat tanggal: langsung diterapkan
        function setPreset(preset) {
            const today = new Date();
            DATE_TO = dateKey(today);
            if (preset == 'today') DATE_FROM = dateKey(today);
            if (preset == '7') DATE_FROM = dateKey(new Date(today.getTime() - 6 * 864e5));
            if (preset == 'month') DATE_FROM = dateKey(new Date(today.getFullYear(), today.getMonth(), 1));
            DATE_PRESET = preset;
            HIST_PAGE = 1;
            loadHistory();
        }

        // Tanggal manual: diterapkan saat klik Search / Enter
        function applyDate() {
            const from = el('dFrom').value, to = el('dTo').value;
            if (!from || !to) { toast('Isi tanggal dari dan sampai dulu'); return; }
            if (from > to) { toast('Tanggal "dari" tidak boleh lebih besar dari "sampai"'); return; }
            DATE_FROM = from; DATE_TO = to; DATE_PRESET = ''; HIST_PAGE = 1;
            loadHistory();
        }

        // Export: ambil semua data sesuai filter (tanpa halaman) dari server
        function exportHistory() {
            window.location = '{{ route('export-history-cutting-return') }}?' + $.param(historyParams());
            toast('Menyiapkan file Excel…');
        }

        /* =========================================================
         * Modal detail roll (hanya lihat)
         * ========================================================= */
        function openRoll(bc) {
            loading(true);
            $.get(URL_SCAN + '/' + encodeURIComponent(bc), function (data) {
                const r = toRoll(data.roll), c = UNIT[r.u];
                const history = data.history;
                const totalRetur = round2(history.reduce((sum, h) => sum + Number(h.qty), 0));

                el('mbox').style.setProperty('--c', c.color);
                el('mbox').innerHTML = `
                    <div class="mhd"><div><span class="ub">ROLL ${esc(r.unit)}</span><h3>${esc(r.bc)}</h3><p>${esc(r.name)}</p></div>
                        <button class="mx" id="mx">✕</button></div>
                    <div class="kvs">
                        <div><small>ID Item</small><b class="mono">${esc(r.id)}</b></div>
                        <div><small>Warna</small><b>${esc(r.color)}</b></div>
                        <div class="main"><small>Saldo roll (${esc(r.unit)})</small><b class="mono">${qtyText(r.saldo, r.u)}</b></div>
                        <div><small>Konversi</small><b class="mono">${r.u == 'Y' || r.u == 'M' ? '≈ ' + qtyText(convert(r.saldo, r.u), r.u == 'Y' ? 'M' : 'Y') : '—'}</b></div>
                        <div><small>Status</small><b style="color:${r.saldo > 0 ? 'var(--ok)' : 'var(--err)'}">${r.saldo > 0 ? '● Ada di Cutting' : '● Saldo habis'}</b></div>
                        <div><small>Sudah diretur</small><b>${history.length ? history.length + 'x · ' + qtyText(totalRetur, r.u) : 'Belum pernah'}</b></div>
                        <div class="wide"><small>Saldo scan roll (scanned_item)</small><b class="mono">${r.saldoSistem != null ? fmt(r.saldoSistem) + ' ' + esc(String(r.unitSistem || '').toLowerCase()) : '-'}</b></div>
                    </div>
                    ${selisihText(r) ? `<div class="rt" style="padding:0 18px 12px"><div class="warn-msg">${selisihText(r)}</div></div>` : ''}
                    <div class="mhs"><h6>Riwayat retur roll ini <small class="muted">${history.length} transaksi</small></h6>
                        ${history.length ? `<table><thead><tr><th>Tanggal</th><th class="r">Qty</th><th>Dikirim oleh</th><th>Status Warehouse</th></tr></thead><tbody>
                            ${history.map(h => {
                                const at = toDate(h.created_at);
                                return `<tr><td>${dateText(at)} <span class="muted">${timeText(at)}</span></td>
                                    <td class="r mono">${qtyText(h.qty, unitCode(h.unit))}</td><td>${esc(h.created_by_username)}</td>
                                    <td>${isPending(h) ? '<span class="st pd">● Pending</span>' : '<span class="st ok">✓ Terima</span> <span class="muted">' + esc(h.received_by_username) + '</span>'}</td></tr>`;
                            }).join('')}</tbody></table>`
                        : '<div class="empty" style="padding:14px">Roll ini belum pernah diretur ke Warehouse.</div>'}</div>
                    <div class="mft">${r.u == 'Y' || r.u == 'M' ? 'Konversi: 1 yd = 0,9144 m' : ''}<button id="mclose">Tutup</button></div>`;

                el('mo').classList.add('on');
                el('mx').onclick = closeRoll;
                el('mclose').onclick = closeRoll;
            }).fail(function () {
                toast('Gagal memuat detail roll.');
            }).always(function () {
                loading(false);
            });
        }

        function closeRoll() { el('mo').classList.remove('on'); }
        el('mo').onclick = function (e) { if (e.target.id == 'mo') closeRoll(); };

        /* =========================================================
         * Modal edit qty retur (hanya selama belum di-approve & belum diterima Warehouse)
         * Maksimal qty baru = saldo roll sekarang + qty retur lama.
         * ========================================================= */
        function openEditQty(h) {
            if (!h || !canEditQty(h)) { toast('Retur ini sudah di-approve / diterima, qty tidak bisa diubah.'); return; }

            loading(true);
            $.get(URL_SCAN + '/' + encodeURIComponent(h.id_roll), function (data) {
                const r = toRoll(data.roll), u = unitCode(h.unit), c = UNIT[u];
                const qtyLama = round2(Number(h.qty));
                // Saldo roll dalam satuan retur (biasanya sama; yard <-> meter dikonversi)
                const saldo = r.u != u && ['Y', 'M'].includes(r.u) && ['Y', 'M'].includes(u) ? convert(r.saldo, r.u) : r.saldo;
                const maks = round2(saldo + qtyLama);
                let saving = false;

                el('mbox').style.setProperty('--c', c.color);
                el('mbox').innerHTML = `
                    <div class="mhd"><div><span class="ub">EDIT QTY RETUR</span><h3>${esc(h.id_roll)}</h3><p>${esc(h.detail_item || r.name)}</p></div>
                        <button class="mx" id="mx">✕</button></div>
                    <div class="kvs">
                        <div><small>Qty retur sekarang</small><b class="mono">${qtyText(qtyLama, u)}</b></div>
                        <div><small>Saldo roll di Cutting</small><b class="mono">${qtyText(saldo, u)}</b></div>
                        <div class="wide main"><small>Qty retur maksimal (saldo + qty retur sekarang)</small><b class="mono">${qtyText(maks, u)}</b></div>
                    </div>
                    <div class="eq">
                        <label for="eqQty">Qty retur baru</label>
                        <div class="qbox"><input id="eqQty" inputmode="decimal" autocomplete="off" value="${String(qtyLama).replace('.', ',')}"><span class="u">${c.short || esc(h.unit)}</span></div>
                        <div class="qhint" id="eqHint"></div>
                    </div>
                    <div class="mft"><span>Dikirim ${dateText(toDate(h.created_at))} · ${timeText(toDate(h.created_at))} oleh ${esc(h.created_by_username)}</span>
                        <button id="mclose">Batal</button><button class="msave" id="eqSave">Simpan</button></div>`;

                const input = el('eqQty');

                function check() {
                    const raw = input.value.trim(), v = parseQty(raw);
                    let ok = false, msg = '';
                    if (raw == '' || isNaN(v)) msg = 'Isi angka yang benar';
                    else if (v <= 0) msg = 'Qty harus lebih dari 0';
                    else if (round2(v) > maks + 0.005) msg = `Melebihi saldo roll. Maksimal <b>${qtyText(maks, u)}</b>`;
                    else if (round2(v) == qtyLama) msg = `Qty belum diubah. Maksimal <b>${qtyText(maks, u)}</b>`;
                    else {
                        ok = true;
                        msg = `Sisa saldo di Cutting jadi: <b>${qtyText(round2(Math.max(0, maks - v)), u)}</b>`;
                    }
                    const bad = !ok && round2(v) != qtyLama;
                    input.classList.toggle('bad', bad);
                    el('eqHint').classList.toggle('bad', bad);
                    el('eqHint').innerHTML = msg;
                    el('eqSave').disabled = !ok || saving;
                    return ok;
                }

                function save() {
                    if (saving || !check()) return;
                    const qty = round2(parseQty(input.value));

                    saving = true;
                    el('eqSave').disabled = true;
                    el('eqSave').textContent = 'Menyimpan...';
                    loading(true);

                    $.ajax({
                        url: URL_UPDATE + '/' + h.id,
                        type: 'put',
                        headers: { 'X-CSRF-TOKEN': CSRF },
                        data: { qty: qty },
                    }).done(function (res) {
                        toast(`${h.id_roll} · qty retur ${qtyText(qtyLama, u)} → ${qtyText(qty, u)}`);
                        closeRoll();
                        if (cur && cur.bc == h.id_roll) lookup(h.id_roll);
                        refreshAll();
                    }).fail(function (xhr) {
                        toast((xhr.responseJSON && xhr.responseJSON.message) || 'Gagal mengubah qty retur.');
                        saving = false;
                        el('eqSave').textContent = 'Simpan';
                        check();
                    }).always(function () {
                        loading(false);
                    });
                }

                input.oninput = check;
                input.onkeydown = function (e) { if (e.key == 'Enter') { e.preventDefault(); save(); } };
                el('eqSave').onclick = save;
                el('mx').onclick = closeRoll;
                el('mclose').onclick = closeRoll;

                check();
                el('mo').classList.add('on');
                input.focus();
                input.select();
            }).fail(function (xhr) {
                toast((xhr.responseJSON && xhr.responseJSON.message) || 'Gagal memuat saldo roll.');
            }).always(function () {
                loading(false);
            });
        }

        /* =========================================================
         * Toast (notifikasi kecil). Kalau ada fungsi undo, muncul tombol Undo
         * ========================================================= */
        let toastTimer = null;
        function toast(message, undo) {
            const t = el('toast');
            t.innerHTML = '<span>' + esc(message) + '</span>' + (undo ? '<button class="ub" id="ub">↶ Undo</button>' : '');
            t.classList.add('on');
            clearTimeout(toastTimer);
            toastTimer = setTimeout(() => t.classList.remove('on'), undo ? 8000 : 2400);
            if (undo) {
                el('ub').onclick = function () { clearTimeout(toastTimer); t.classList.remove('on'); undo(); };
            }
        }

        /* =========================================================
         * Keyboard + mulai halaman
         * ========================================================= */
        scan.addEventListener('keydown', function (e) {
            if (e.key == 'Enter') { e.preventDefault(); lookup(scan.value); }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key == 'Escape' && el('mo').classList.contains('on')) { closeRoll(); return; }
            // Ctrl+Z = Undo kiriman terakhir (selama toast masih tampil)
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() == 'z' && el('ub') && el('toast').classList.contains('on')) {
                e.preventDefault();
                el('ub').click();
            }
        });

        showIdle();
        loadSummary();
        loadRolls();
        loadHistory();
    </script>
@endsection
