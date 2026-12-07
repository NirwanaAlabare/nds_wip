@extends('layouts.index')

@section('custom-link')
    <!-- Select2 -->
    <link rel="stylesheet" href="{{ asset('plugins/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css') }}">

    <style>
        /* Tema sama dengan Pemasukan Barang Jadi SO. Semua style di-scope ke #pbj supaya tidak bentrok dengan AdminLTE / Bootstrap.
           Kelas yang namanya sama dengan Bootstrap (card, btn, btn-sm, modal, toast, row) diberi prefix pbj-. */
        #pbj {
            --green: var(--sb-color, #082149);
            --green-dk: color-mix(in srgb, var(--green) 80%, #000);
            --green-lt: color-mix(in srgb, var(--green) 9%, #fff);
            --green-bd: color-mix(in srgb, var(--green) 30%, #fff);
            --bg: #eef1f4; --card: #fff; --ink: #1f2933; --muted: #6b7785; --line: #dde2e8;
            --input: #fff; --input-ro: #f3f5f7; --focus: color-mix(in srgb, var(--green) 20%, transparent); --err: #d93848; --err-lt: #fdecee;
            --amber: #b7791f; --amber-lt: #fdf3e1; --blue: #2f80c9; --blue-lt: #eaf3fb;
            color: var(--ink); font-size: 15px;
        }
        #pbj button, #pbj input, #pbj select { font-family: inherit; font-size: 15px; }

        /* ===== PAGE ===== */
        #pbj .doc-id { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 12px; }
        #pbj .doc-id .pill { padding: 7px 10px; min-width: 0; }
        #pbj .doc-id .pill b { display: block; font-size: 14px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        #pbj .pill { background: var(--card); border: 1px solid var(--line); border-radius: 10px; padding: 7px 14px; line-height: 1.2; margin: 0; }
        #pbj .pill small { display: block; font-size: 11.5px; color: var(--muted); text-transform: uppercase; letter-spacing: .4px; font-weight: 400; }
        #pbj .pill b { font-size: 15px; }
        #pbj .pill.auto b { color: var(--muted); font-weight: 500; font-style: italic; }        /* BPPB Date bisa diganti langsung di pill */
        #pbj .pill.date { cursor: pointer; }
        #pbj .pill.date:focus-within { border-color: var(--green); box-shadow: 0 0 0 3px var(--focus); }
        #pbj .pill.date input { display: block; width: 100%; border: 0; padding: 0; font-weight: 700; font-size: 14px; color: var(--ink); background: transparent; outline: none; height: 18px; }

        #pbj .grid { display: grid; grid-template-columns: minmax(0, 1fr) 300px; gap: 18px; align-items: start; }

        /* ===== FORM CARD ===== */
        #pbj .pbj-card { background: var(--card); border: 1px solid var(--line); border-radius: 12px; padding: 6px 20px 20px; min-width: 0; }
        #pbj .sec-h { display: flex; align-items: center; gap: 8px; margin: 16px 0 10px; }
        #pbj .sec-h h2 { font-size: 13px; margin: 0; font-weight: 700; text-transform: uppercase; letter-spacing: .5px; color: var(--muted); }
        #pbj .sec-h i { flex: 1; height: 1px; background: var(--line); }
        #pbj .num { width: 20px; height: 20px; border-radius: 50%; background: #e6eaee; color: var(--muted); font-weight: 700; display: grid; place-items: center; font-size: 11.5px; flex: none; transition: .2s; }
        #pbj .sec.done .num { background: var(--green); color: #fff; }
        #pbj .sec.done .num span { display: none; }
        #pbj .sec.done .num:before { content: "✓"; }
        #pbj .sec.done .sec-h h2 { color: var(--green-dk); }
        #pbj .cnt { font-size: 12px; color: var(--muted); white-space: nowrap; }
        #pbj .sec-b { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px 14px; }
        #pbj .s2 { grid-column: span 2; }
        #pbj .s3 { grid-column: span 3; }
        #pbj .s4 { grid-column: 1/-1; }
        #pbj .hide { display: none !important; }

        /* ===== FIELDS ===== */
        #pbj .f { min-width: 0; }
        #pbj .f label { display: block; font-weight: 600; font-size: 13px; margin-bottom: 4px; }
        #pbj .f label .req { color: var(--err); margin-left: 2px; }
        #pbj .f input, #pbj .f select { width: 100%; height: 38px; border: 1px solid #cfd6de; border-radius: 7px; padding: 0 11px; background: var(--input); color: var(--ink); outline: none; transition: border .15s, box-shadow .15s; }
        #pbj .f select { appearance: none; -webkit-appearance: none; background-image: linear-gradient(45deg, transparent 50%, #6b7785 50%), linear-gradient(135deg, #6b7785 50%, transparent 50%); background-position: calc(100% - 17px) 16px, calc(100% - 12px) 16px; background-size: 5px 5px; background-repeat: no-repeat; padding-right: 30px; }
        #pbj .f select.ph { color: #a3adb8; }
        #pbj .f select:disabled { background-color: var(--input-ro); cursor: not-allowed; }
        #pbj .f input:focus, #pbj .f select:focus { border-color: var(--green); box-shadow: 0 0 0 3px var(--focus); }
        #pbj .f input::placeholder { color: #a3adb8; }
        #pbj .f .hint { font-size: 12px; color: var(--muted); margin-top: 3px; }
        #pbj .f .hint:empty { display: none; }
        #pbj .f.err input, #pbj .f.err select, #pbj .f.err .seg, #pbj .fd.err .tbl-wrap { border-color: var(--err); box-shadow: 0 0 0 3px #d9384822; }
        #pbj .f.ok > input, #pbj .f.ok > select { border-color: var(--green-bd); }
        /* Select2 single: tinggi & sudut disamakan dengan input lain, ikut tanda error */
        #pbj .select2-container--bootstrap4 .select2-selection--single { height: 38px; border-radius: 7px; }
        #pbj .select2-container--bootstrap4.select2-container--disabled .select2-selection--single { background: var(--input-ro); cursor: not-allowed; }
        #pbj .f.err .select2-selection { border-color: var(--err); box-shadow: 0 0 0 3px #d9384822; }
        #pbj .opt2 { display: flex; justify-content: space-between; gap: 10px; }
        #pbj .opt2 small { color: var(--muted); }
        #pbj .select2-results__option--highlighted .opt2 small { color: inherit; opacity: .8; }

        /* Select2 WS & PO (multiple): tag tema + list ber-checkbox */
        #pbj :is(#wsF, #poF) .select2-selection--multiple { min-height: 38px; border: 1px solid #cfd6de; border-radius: 7px; padding: 2px 6px; background: #fff; transition: border .15s, box-shadow .15s; }
        #pbj :is(#wsF, #poF) .select2-container--focus .select2-selection--multiple,
        #pbj :is(#wsF, #poF) .select2-container--open .select2-selection--multiple { border-color: var(--green); box-shadow: 0 0 0 3px var(--focus); }
        #pbj :is(#wsF, #poF) .select2-container--disabled .select2-selection--multiple { background: var(--input-ro); cursor: not-allowed; }
        #pbj :is(#wsF, #poF) .select2-selection__rendered { display: flex; flex-wrap: wrap; gap: 5px; align-items: center; padding: 0; margin: 0; overflow: visible; white-space: normal; }
        #pbj :is(#wsF, #poF) .select2-selection__choice { display: inline-flex; flex-direction: row-reverse; align-items: center; gap: 4px; margin: 0; background: var(--green-lt); color: var(--green-dk); border: 1px solid var(--green-bd); border-radius: 6px; padding: 2px 4px 2px 8px; font-size: 13.5px; font-weight: 600; line-height: 1.4; max-width: 100%; white-space: normal; overflow-wrap: anywhere; }
        #pbj :is(#wsF, #poF) .select2-container--disabled .select2-selection__choice { padding-right: 8px; }
        #pbj :is(#wsF, #poF) .select2-selection__choice__remove { float: none; margin: 0; padding: 0 3px; border: 0; border-radius: 4px; color: var(--green-dk); font-size: 15px; line-height: 1; }
        #pbj :is(#wsF, #poF) .select2-selection__choice__remove:hover { background: var(--focus); color: var(--green-dk); }
        #pbj :is(#wsF, #poF) .select2-search--inline { flex: 1; min-width: 0; }
        #pbj :is(#wsF, #poF) .select2-search--inline .select2-search__field,
        #pbj :is(#wsF, #poF) .select2-search--inline .select2-search__field:focus { margin: 0; height: 28px !important; min-width: 80px; width: 100% !important; box-sizing: border-box; font-size: 15px; padding: 0 4px !important; border: 0 !important; box-shadow: none !important; background: transparent !important; border-radius: 0; outline: none; }
        #pbj :is(#wsF, #poF) .select2-selection__clear { margin-right: 4px; }
        #pbj :is(#wsF, #poF) .select2-dropdown { border: 1px solid var(--line); border-radius: 8px; box-shadow: 0 8px 24px #0002; overflow: hidden; margin-top: 4px; }
        #pbj :is(#wsF, #poF) .select2-results__options { max-height: 260px; }
        #pbj :is(#wsF, #poF) .select2-results__option { padding: 0; background: #fff; color: var(--ink); }
        #pbj :is(#wsF, #poF) .select2-results__option--highlighted { background: var(--green-lt); color: var(--ink); }
        #pbj :is(#wsF, #poF) .select2-results__message { padding: 10px 12px; color: var(--muted); font-size: 14px; }
        #pbj .ws-opt { padding: 8px 12px; display: flex; align-items: center; gap: 10px; cursor: pointer; }
        #pbj .ws-opt .t { flex: none; }
        #pbj .ws-opt small { color: var(--muted); margin-left: auto; text-align: right; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        #pbj .ws-opt .ck { width: 18px; height: 18px; border: 1.5px solid #b5bec8; border-radius: 4px; flex: none; display: grid; place-items: center; font-size: 12px; color: #fff; }
        #pbj :is(#wsF, #poF) .select2-results__option[aria-selected=true] .ck { background: var(--green); border-color: var(--green); }
        #pbj :is(#wsF, #poF) .select2-results__option[aria-selected=true] .ck:before { content: "✓"; }

        /* segmented (grade, PO/WS) */
        #pbj .seg { display: flex; height: 38px; border: 1px solid #cfd6de; border-radius: 7px; overflow: hidden; }
        #pbj .seg .chip { flex: 1; border: 0; border-right: 1px solid #cfd6de; background: #fff; cursor: pointer; font-size: 14px; color: var(--ink); padding: 0 4px; }
        #pbj .seg .chip:last-child { border-right: 0; }
        #pbj .seg .chip:hover { background: var(--green-lt); }
        #pbj .seg .chip.on { background: var(--green); color: #fff; font-weight: 600; }
        #pbj .seg .chip:disabled { background: #f1f3f5; color: var(--muted); cursor: not-allowed; }

        /* ===== DETAIL TABLE ===== */
        #pbj .tb { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; margin-bottom: 10px; }
        #pbj .tb .grow { flex: 1; }
        #pbj .tb .srch { height: 34px; border: 1px solid #cfd6de; border-radius: 7px; padding: 0 10px; width: 220px; outline: none; font-size: 14px; }
        #pbj .tb .srch:focus { border-color: var(--green); box-shadow: 0 0 0 3px var(--focus); }
        #pbj .pbj-btn-sm { height: 34px; border: 1px solid #cfd6de; background: #fff; border-radius: 7px; padding: 0 12px; cursor: pointer; font-size: 13.5px; font-weight: 600; color: var(--ink); white-space: nowrap; }
        #pbj .pbj-btn-sm:hover { border-color: var(--green); color: var(--green-dk); }
        #pbj .pbj-btn-sm.pri { background: var(--green); border-color: var(--green); color: #fff; }
        #pbj .pbj-btn-sm.pri:hover { background: var(--green-dk); color: #fff; }
        #pbj .tgl { display: inline-flex; align-items: center; gap: 6px; font-size: 13.5px; color: #46525e; cursor: pointer; user-select: none; white-space: nowrap; margin: 0; font-weight: 400; }
        #pbj .tgl input { width: 16px; height: 16px; accent-color: var(--green); }
        #pbj .tbl-wrap { border: 1px solid var(--line); border-radius: 10px; overflow: auto; max-height: 540px; }
        #pbj table { border-collapse: separate; border-spacing: 0; width: 100%; font-size: 13.5px; }
        #pbj th { position: sticky; top: 0; z-index: 2; background: #f7f9fa; text-align: left; font-weight: 600; padding: 9px 10px; border-bottom: 1px solid var(--line); white-space: nowrap; font-size: 12.5px; color: #46525e; }
        #pbj td { padding: 7px 10px; border-bottom: 1px solid #eef1f4; white-space: nowrap; }
        #pbj th.r, #pbj td.r { text-align: right; }
        #pbj th.c, #pbj td.c { text-align: center; }
        #pbj tbody tr:hover td { background: #fafbfc; }
        #pbj tr.grp td { background: color-mix(in srgb, var(--green) 6%, #fff); font-size: 13px; color: #2d3b48; border-bottom: 1px solid var(--green-bd); }
        #pbj tr.grp td b { color: var(--green-dk); }
        #pbj tr.grp .meta { color: var(--muted); margin-left: 6px; }
        #pbj tr.grp .pbj-btn-sm { height: 26px; font-size: 12.5px; padding: 0 9px; }
        #pbj .qin { width: 84px; height: 32px; border: 1px solid #cfd6de; border-radius: 6px; text-align: right; padding: 0 8px; outline: none; font-size: 14px; }
        #pbj .qin:focus { border-color: var(--green); box-shadow: 0 0 0 3px var(--focus); }
        #pbj .qin.has { border-color: var(--green-bd); background: color-mix(in srgb, var(--green) 4%, #fff); font-weight: 600; }
        #pbj .qin.over { border-color: var(--err); background: var(--err-lt); color: var(--err); }
        #pbj .qin:disabled { background: var(--input-ro); border-color: #e6eaee; }
        #pbj .qin[readonly] { background: var(--input-ro); cursor: default; }
        /* Retur ke Produksi: pilih carton per baris */
        #pbj .ctn-btn { height: 32px; min-width: 110px; padding: 0 10px; border: 1px dashed #cfd6de; border-radius: 6px; background: #fff; font-size: 13px; color: var(--muted); cursor: pointer; white-space: nowrap; }
        #pbj .ctn-btn.has { border-style: solid; border-color: var(--green-bd); color: var(--green-dk); font-weight: 600; }
        #pbj .ctn-btn:disabled { background: var(--input-ro); cursor: not-allowed; }
        #ctnPop { position: fixed; z-index: 1060; width: 260px; max-height: 300px; overflow: auto; background: #fff; border: 1px solid #dfe4ea; border-radius: 8px; box-shadow: 0 8px 24px rgba(0,0,0,.12); padding: 8px; font-size: 13px; }
        #ctnPop .h { display: flex; justify-content: space-between; padding: 2px 4px 8px; border-bottom: 1px solid #eef1f4; margin-bottom: 4px; color: var(--muted); }
        #ctnPop .h b { color: inherit; font-weight: 600; }
        #ctnPop label { display: flex; align-items: center; gap: 8px; padding: 6px 4px; margin: 0; border-radius: 6px; font-weight: 400; cursor: pointer; }
        #ctnPop label:hover { background: #f5f7f9; }
        #ctnPop label.off { color: #aab2bb; cursor: not-allowed; }
        #ctnPop label .q { margin-left: auto; font-weight: 600; }
        #ctnPop label small { display: block; color: var(--err); font-size: 11px; }
        #pbj tfoot td { position: sticky; bottom: 0; background: #fff; border-top: 1px solid var(--line); border-bottom: 0; font-weight: 700; padding: 10px; }
        #pbj .empty-d { border: 1.5px dashed #cfd6de; border-radius: 10px; padding: 28px 16px; text-align: center; color: var(--muted); font-size: 14px; }
        #pbj .empty-d b { display: block; color: var(--ink); font-size: 15px; margin-bottom: 2px; }

        /* ===== SIDEBAR ===== */
        #pbj .side { position: sticky; top: 16px; }
        #pbj .panel { background: var(--card); border: 1px solid var(--line); border-radius: 12px; padding: 16px; }
        #pbj .panel h3 { margin: 0 0 10px; font-size: 15px; font-weight: 700; }
        #pbj .bar { height: 8px; background: #e6eaee; border-radius: 99px; overflow: hidden; }
        #pbj .bar i { display: block; height: 100%; width: 0; background: var(--green); transition: width .25s; }
        #pbj .prog { display: flex; justify-content: space-between; font-size: 13px; color: var(--muted); margin: 6px 0 14px; }
        #pbj .req-note { margin: 14px 0 -2px; padding: 7px 12px; border-radius: 8px; background: var(--green-lt); color: var(--green); font-size: 13px; }
        #pbj .req-note i { margin-right: 4px; }
        #pbj .req-note span { color: var(--err); font-weight: 700; }
        #pbj .sum { list-style: none; margin: 0; padding: 0; font-size: 13.5px; }
        #pbj .sum li { display: flex; justify-content: space-between; gap: 10px; padding: 6px 0; border-bottom: 1px dashed var(--line); }
        #pbj .sum li:last-child { border: 0; }
        #pbj .sum span { color: var(--muted); white-space: nowrap; }
        #pbj .sum b { text-align: right; font-weight: 600; overflow-wrap: anywhere; }
        #pbj .sum b.empty { color: #b5bec8; font-weight: 400; flex: none; padding: 0; font-size: inherit; }
        #pbj .tot { margin-top: 10px; background: var(--green-lt); border-radius: 9px; padding: 10px 12px; display: flex; justify-content: space-between; align-items: center; }
        #pbj .tot span { font-size: 13px; color: var(--green-dk); }
        #pbj .tot b { font-size: 18px; color: var(--green-dk); }
        #pbj .tot small { display: block; font-size: 12px; font-weight: 500; text-align: right; }
        #pbj .pbj-btn { height: 44px; border: 0; border-radius: 9px; cursor: pointer; font-weight: 600; padding: 0 18px; }
        #pbj .btn-save { width: 100%; background: var(--green); color: #fff; font-size: 16px; margin-top: 14px; }
        #pbj .btn-save:hover { background: var(--green-dk); }
        #pbj .btn-ghost { width: 100%; background: transparent; color: var(--muted); border: 1px solid var(--line); margin-top: 8px; height: 38px; font-size: 14px; }
        #pbj .btn-ghost:hover { color: var(--ink); border-color: #bcc4cd; }

        #pbj .mbar { display: none; }

        /* modal */
        #pbj .pbj-modal { position: fixed; inset: 0; background: #0007; display: none; align-items: center; justify-content: center; z-index: 1060; padding: 16px; }
        #pbj .pbj-modal.show { display: flex; }
        #pbj .mbox { background: #fff; border-radius: 14px; max-width: 440px; width: 100%; padding: 24px; text-align: center; }
        #pbj .mbox .ic { width: 56px; height: 56px; border-radius: 50%; background: var(--green); color: #fff; font-size: 28px; display: grid; place-items: center; margin: 0 auto 10px; }
        #pbj .mbox h3 { margin: 0 0 4px; font-size: 19px; font-weight: 700; }
        #pbj .mbox p { margin: 0 0 14px; color: var(--muted); font-size: 14px; }
        #pbj .mbox .bpb { font-size: 22px; font-weight: 700; color: var(--green-dk); background: var(--green-lt); border-radius: 8px; padding: 8px; margin-bottom: 8px; }
        #pbj .mbox .pbj-row { display: flex; gap: 10px; }
        #pbj .mbox .pbj-row .pbj-btn { flex: 1; }
        #pbj .btn-sec { background: #eef1f4; color: var(--ink); }

        @media (max-width:1100px) and (min-width:901px) {
            #pbj .sec-b { grid-template-columns: 1fr 1fr; }
            #pbj .s3 { grid-column: 1/-1; }
        }
        @media (max-width:900px) {
            #pbj { padding-bottom: 70px; }
            #pbj .grid { grid-template-columns: minmax(0, 1fr); }
            #pbj .side { position: static; }
            #pbj .side .btn-save { display: none; }
            #pbj .mbar { display: flex; position: fixed; left: 0; right: 0; bottom: 0; background: #fff; border-top: 1px solid var(--line); padding: 10px 16px; gap: 12px; align-items: center; z-index: 1030; }
            #pbj .mbar .t { flex: 1; font-size: 13px; color: var(--muted); }
            #pbj .mbar .t b { color: var(--ink); font-size: 15px; }
            #pbj .mbar .pbj-btn { background: var(--green); color: #fff; }
        }
        @media (max-width:600px) {
            #pbj .s2, #pbj .s3, #pbj .sec-b > .f { grid-column: 1/-1; }
            #pbj .sec-b { grid-template-columns: 1fr 1fr; }
            #pbj .pbj-card { padding: 4px 14px 16px; }
            #pbj .tb .srch { width: 100%; }
            #pbj .tb .grow { display: none; }
            #pbj .hm { display: none; }
        }

        /* Tombol header (Panduan & Kembali): hover tetap terang, bukan hitam (timpa style.css global) */
        .pbj-head-r .btn-light:hover,
        .pbj-head-r .btn-light:focus-visible {
            background-color: #e2e6ea !important;
            border-color: #e2e6ea !important;
            color: #1f2933 !important;
        }

        /* ===== Panduan (sama dengan Pemasukan Barang Jadi SO) ===== */
        #gdGuide, .gd-spot-l {
            --g-ink: #1f2933; --g-muted: #6b7785; --g-line: #dde2e8; --g-soft: #f3f5f7;
            --g-pri: var(--sb-color, #082149); --g-ok: #1a9d63; --g-err: #d93848; --g-acc: #ff971f;
        }
        .gd { padding: 0 20px 20px; color: var(--g-ink); font-size: 13.5px; }
        .gd-nav { position: sticky; top: 0; z-index: 2; display: flex; flex-wrap: wrap; gap: 6px; padding: 12px 0; background: #fff; border-bottom: 1px solid var(--g-line); margin-bottom: 4px; }
        .gd-nav a { font-size: 12px; font-weight: 600; padding: 4px 10px; border-radius: 20px; background: var(--g-soft); color: var(--g-pri); text-decoration: none; border: 1px solid var(--g-line); }
        .gd-nav a:hover { background: var(--g-pri); color: #fff; }
        .gd section { padding-top: 16px; scroll-margin-top: 56px; }
        .gd h6 { display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap; font-weight: 700; color: var(--g-pri); border-left: 4px solid var(--g-acc); padding-left: 8px; margin-bottom: 10px; }
        .gd ul { padding-left: 18px; margin-bottom: 0; }
        .gd li { margin-bottom: 6px; line-height: 1.5; }
        .gd-t { margin-bottom: 0; }
        .gd-t td { vertical-align: top; padding: 7px 8px; line-height: 1.5; }
        .gd-t td:first-child { width: 200px; white-space: nowrap; color: var(--g-pri); }
        .gd-btn { display: inline-block; font-size: 12px; padding: 2px 8px; border: 1px solid #c5ccd6; border-radius: .3rem; background: #fff; }
        .gd-flow { display: flex; align-items: stretch; gap: 8px; margin-bottom: 12px; flex-wrap: wrap; }
        .gd-flow > div { flex: 1; min-width: 130px; background: var(--g-soft); border: 1px solid var(--g-line); border-radius: .5rem; padding: 8px 12px; }
        .gd-flow > div.ok { background: #e7f7ee; border-color: #b9e8cf; }
        .gd-flow b { display: block; color: var(--g-pri); } .gd-flow span { font-size: 12px; color: var(--g-muted); }
        .gd-flow > i { align-self: center; font-style: normal; font-weight: 700; color: var(--g-acc); }
        .gd-faq dt { color: var(--g-pri); margin-top: 8px; } .gd-faq dd { margin: 2px 0 0; }
        .gd kbd { font-size: 11px; padding: 1px 5px; }
        .gd-show { border: 1px solid var(--g-pri); background: #fff; color: var(--g-pri); font-size: 11.5px; font-weight: 600; border-radius: 20px; padding: 2px 10px; }
        .gd-show:hover, .gd-show.pri { background: var(--g-pri); color: #fff; }
        .gd-show.pri:hover { filter: brightness(.92); }
        .gd-note { font-size: 12.5px; color: var(--g-muted); margin-bottom: 10px; }
        .gd-box { border-radius: .5rem; padding: 8px 12px; margin-bottom: 8px; font-size: 13px; line-height: 1.5; border: 1px solid var(--g-line); background: var(--g-soft); }

        /* Panduan: peta halaman */
        .gd-map { background: var(--g-soft); border: 1px solid var(--g-line); border-radius: .6rem; padding: 14px; max-width: 760px; }
        .gd-map-z { position: relative; cursor: pointer; transition: box-shadow .15s; }
        .gd-map-z:hover { box-shadow: 0 0 0 2px var(--g-acc); z-index: 6; }
        .gd-map-n { position: absolute; top: -9px; left: -9px; z-index: 2; width: 22px; height: 22px; border-radius: 50%; background: var(--g-acc); color: #fff !important; font-size: 12px; font-weight: 700; display: grid; place-items: center; text-decoration: none; box-shadow: 0 0 0 2px #fff; }
        .gd-map-n:hover, .gd-map-n:focus-visible { background: var(--g-pri); z-index: 5; }
        .gd-map-tip { position: absolute; top: calc(100% + 8px); left: -4px; width: 230px; padding: 8px 10px; border-radius: .45rem; background: #1f2933; color: #fff; font-size: 12px; font-weight: 400; line-height: 1.45; text-align: left; box-shadow: 0 6px 18px rgba(0,0,0,.25); opacity: 0; visibility: hidden; transform: translateY(-4px); transition: opacity .15s, transform .15s, visibility .15s; pointer-events: none; }
        .gd-map-tip:before { content: ""; position: absolute; top: -5px; left: 10px; width: 10px; height: 10px; background: #1f2933; transform: rotate(45deg); }
        .gd-map-n.tip-l .gd-map-tip { left: auto; right: -4px; }
        .gd-map-n.tip-l .gd-map-tip:before { left: auto; right: 10px; }
        .gd-map-tip b { display: block; font-size: 12.5px; margin-bottom: 2px; color: #ffc98a; }
        .gd-map-tip small { display: block; margin-top: 5px; font-size: 10.5px; color: rgba(255,255,255,.65); }
        .gd-map-n:hover .gd-map-tip, .gd-map-n:focus-visible .gd-map-tip { opacity: 1; visibility: visible; transform: none; }
        .gd-map-head { display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 12px; padding: 6px 8px 6px 10px; border-radius: .4rem; background: var(--g-pri); }
        .gd-map-head b { font-size: 12px; color: #fff; }
        .gd-map-head .r { display: flex; gap: 4px; padding: 3px; border-radius: .35rem; }
        .gd-map-head .r i { width: 40px; height: 14px; border-radius: 3px; background: #fff; }
        .gd-map-grid { display: grid; grid-template-columns: 1.8fr 1fr; gap: 12px; align-items: start; }
        .gd-map-col { display: flex; flex-direction: column; gap: 10px; }
        .gd-map-card { background: #fff; border: 1px solid var(--g-line); border-radius: .45rem; padding: 8px; }
        .gd-map-card .h { display: flex; align-items: center; gap: 6px; font-size: 10px; font-weight: 700; letter-spacing: .4px; text-transform: uppercase; color: var(--g-ink); margin: 0 0 6px 10px; }
        .gd-map-card .h em { font-style: normal; width: 15px; height: 15px; border-radius: 50%; background: var(--g-pri); color: #fff; font-size: 9px; display: grid; place-items: center; }
        .gd-map-card .fs { display: grid; grid-template-columns: repeat(2, 1fr); gap: 5px; }
        .gd-map-card .fs i { height: 16px; border-radius: .25rem; border: 1px solid #c5ccd6; background: #fff; }
        .gd-map-card .tbl i { display: block; height: 8px; border-radius: 3px; background: #e8ecf1; margin-top: 4px; }
        .gd-map-card .tbl i.g { background: color-mix(in srgb, var(--g-pri) 15%, #fff); }
        .gd-map-card .pl { display: flex; gap: 5px; }
        .gd-map-card .pl i { flex: 1; height: 22px; border-radius: .3rem; background: var(--g-soft); border: 1px solid var(--g-line); }
        .gd-map-card .bar { height: 6px; border-radius: 3px; background: #e8ecf1; overflow: hidden; margin-bottom: 6px; }
        .gd-map-card .bar b { display: block; height: 100%; width: 60%; background: var(--g-pri); }
        .gd-map-card .ln { height: 6px; border-radius: 3px; background: #e8ecf1; margin-top: 5px; width: 85%; }
        .gd-map-card .sv { height: 18px; border-radius: .3rem; background: var(--g-pri); margin-top: 8px; }

        /* Panduan: sorot elemen & tur */
        .gd-spot { position: fixed; z-index: 2000; border-radius: .6rem; box-shadow: 0 0 0 9999px rgba(17,24,39,.6); outline: 3px solid #ff971f; outline-offset: 3px; pointer-events: none; animation: gdSpot 1.2s ease-in-out infinite; }
        @keyframes gdSpot { 50% { outline-offset: 8px; outline-color: rgba(255,151,31,.6); } }
        .gd-spot-cv { position: fixed; inset: 0; z-index: 1999; cursor: pointer; }
        .gd-spot-l { position: fixed; z-index: 2001; background: #fff; color: var(--g-ink); font-size: 13px; padding: 10px 12px; border-radius: .5rem; box-shadow: 0 6px 18px rgba(0,0,0,.25); width: 340px; max-width: calc(100vw - 16px); }
        .gd-spot-l .st { display: flex; justify-content: space-between; align-items: center; font-size: 10.5px; font-weight: 700; letter-spacing: .6px; text-transform: uppercase; color: var(--g-pri); margin-bottom: 4px; }
        .gd-spot-l .dots { display: flex; gap: 4px; }
        .gd-spot-l .dots i { width: 7px; height: 7px; border-radius: 50%; background: #e2e6ec; }
        .gd-spot-l .dots i.done { background: #9fb3d1; }
        .gd-spot-l .dots i.on { background: var(--g-acc); width: 16px; border-radius: 4px; }
        .gd-spot-l > b { display: block; font-weight: 700; }
        .gd-spot-l > span.d { display: block; color: #3d4450; font-size: 12.5px; line-height: 1.5; margin-top: 3px; }
        .gd-spot-l > span.d b { color: var(--g-ink); }
        .gd-spot-l .nav { display: flex; justify-content: space-between; gap: 8px; margin-top: 10px; }
        .gd-spot-l .nav button { border: 1px solid #c5ccd6; background: #fff; color: var(--g-ink); font-size: 12.5px; font-weight: 600; border-radius: .35rem; padding: 4px 12px; }
        .gd-spot-l .nav button:disabled { opacity: .4; }
        .gd-spot-l .nav button.pri { background: var(--g-pri); border-color: var(--g-pri); color: #fff; }
        .gd-spot-l .nav button:not(:disabled):hover { filter: brightness(.95); }
        .gd-spot-l small { display: block; color: var(--g-muted); font-size: 11.5px; margin-top: 6px; padding-top: 5px; border-top: 1px solid #e2e6ec; }
        .gd-spot-l kbd { font-size: 10px; padding: 0 4px; }

        @media (max-width: 576px) {
            .gd-t td:first-child { width: auto; white-space: normal; }
            .gd-flow > i { display: none; }
            .gd-map-grid { grid-template-columns: 1fr; }
        }
    </style>
@endsection

@section('content')
    <div class="card card-primary">
        <div class="card-header bg-sb d-flex align-items-center">
            <h5 class="card-title fw-bold mb-0"><i class="fas fa-truck"></i> Pengeluaran Barang Jadi SO</h5>
            <div class="pbj-head-r d-flex gap-2 ms-auto" style="margin-block: -.5rem;">
                <button type="button" class="btn btn-light btn-sm" id="gdBtn">
                    <i class="fas fa-book-open"></i> Panduan
                </button>
                <a class="btn btn-light btn-sm" href="{{ route('pengeluaran_barang_jadi_so') }}">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
            </div>
        </div>
        <div class="card-body">
            <div id="pbj">

                <div class="grid">
                    <form id="frm" class="pbj-card" autocomplete="off" onsubmit="return false">
                        <div class="req-note"><i class="fas fa-info-circle"></i> Kolom bertanda <span>*</span> wajib diisi.</div>

                        <!-- 1. TUJUAN PENGIRIMAN -->
                        <div class="sec" data-sec="1">
                            <div class="sec-h"><span class="num"><span>1</span></span>
                                <h2>Tujuan Pengiriman</h2><i></i><span class="cnt" data-cnt></span>
                            </div>
                            <div class="sec-b">
                                <div class="f s2" data-req="jenis">
                                    <label>Jenis Pengeluaran<span class="req">*</span></label>
                                    <select id="jenis" class="form-control select2bs4" style="width: 100%;">
                                        <option value="">Pilih Jenis Pengeluaran</option>
                                        @foreach ($jenisPengeluaran as $j)
                                            <option value="{{ $j->nama_trans }}">{{ $j->nama_trans }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="f s2" data-req="typeDoc">
                                    <label>Type Document<span class="req">*</span></label>
                                    <select id="typeDoc" class="form-control select2bs4" style="width: 100%;">
                                        <option value="">Pilih Type Document</option>
                                        @foreach ($jenisDokumen as $d)
                                            <option value="{{ $d->nama_pilihan }}">{{ $d->nama_pilihan }}</option>
                                        @endforeach
                                    </select>
                                    <div class="hint" id="docHint"></div>
                                </div>
                                <div class="f s2" data-req="buyer">
                                    <label>Buyer<span class="req">*</span></label>
                                    <select id="buyer" class="form-control select2bs4" style="width: 100%;">
                                        <option value="">Pilih Buyer</option>
                                        @foreach ($buyers as $b)
                                            <option value="{{ $b->id_supplier }}" data-sm="{{ (int) $b->ws_sm }}" data-nonsm="{{ (int) $b->ws_non_sm }}" data-po="{{ (int) $b->ada_po }}">{{ $b->supplier }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="f s2" data-req="sentTo">
                                    <label>Sent To<span class="req">*</span></label>
                                    <select id="sentTo" class="form-control select2bs4" style="width: 100%;"></select>
                                    <div class="hint" id="sentHint"></div>
                                </div>
                            </div>
                        </div>

                        <!-- 2. REFERENSI ORDER -->
                        <div class="sec" data-sec="2">
                            <div class="sec-h"><span class="num"><span>2</span></span>
                                <h2>Referensi Order</h2><i></i><span class="cnt" data-cnt></span>
                            </div>
                            <div class="sec-b">
                                <div class="f" id="refF">
                                    <label>Pilih Berdasarkan</label>
                                    <div class="seg" id="refBy">
                                        <button type="button" class="chip" data-v="po">PO</button><button type="button" class="chip" data-v="ws">WS</button>
                                    </div>
                                    <div class="hint" id="refHint"></div>
                                </div>
                                <div class="f" data-req="po" id="poF">
                                    <label>PO<span class="req">*</span> <span style="font-weight:400;color:var(--muted)">(bisa pilih lebih dari satu)</span></label>
                                    <select id="po" class="form-control select2bs4" multiple style="width: 100%;"></select>
                                    <div class="hint" id="poHint"></div>
                                </div>
                                <div class="f s2" data-req="ws" id="wsF">
                                    <label>WS<span class="req">*</span> <span id="wsMulti" style="font-weight:400;color:var(--muted)">(bisa pilih lebih dari satu)</span></label>
                                    <select id="ws" class="form-control select2bs4" multiple style="width: 100%;"></select>
                                </div>
                                <div class="f s2" data-req="invoice">
                                    <label>Invoice<span class="req">*</span></label>
                                    <input id="invoice" placeholder="INV/NAG/2611/0087">
                                </div>
                                <div class="f s2" data-req="grade">
                                    <label>Grade<span class="req">*</span></label>
                                    <div class="seg" id="grade">
                                        <button type="button" class="chip" data-v="A">A</button><button type="button" class="chip" data-v="B">B</button><button type="button" class="chip" data-v="C">C</button>
                                    </div>
                                    <div class="hint">Stok di tabel detail mengikuti grade yang dipilih</div>
                                </div>
                                <div class="f s4">
                                    <label>Remark / Description <span style="font-weight:400;color:var(--muted)">(opsional)</span></label>
                                    <input id="remark" placeholder="Mis. kirim via forwarder, kontainer 40ft">
                                </div>
                            </div>
                        </div>

                        <!-- 3. DETAIL -->
                        <div class="sec" data-sec="3">
                            <div class="sec-h"><span class="num"><span>3</span></span>
                                <h2>Detail Barang Keluar</h2><i></i><span class="cnt" data-cnt></span>
                            </div>
                            <div class="fd" data-req="detail" id="detail"></div>
                        </div>
                    </form>

                    <aside class="side">
                        <div class="doc-id">
                            <div class="pill auto"><small>BPPB #</small><b id="bppbNo">Otomatis</b></div>
                            <label class="pill date"><small>BPPB Date</small><input type="date" id="bppbDate" value="{{ date('Y-m-d') }}" min="{{ periodeClosingMinDate() }}"></label>
                        </div>
                        <div class="panel">
                            <h3>Ringkasan</h3>
                            <div class="bar"><i id="barFill"></i></div>
                            <div class="prog"><span id="progTxt"></span><span id="progPct">0%</span></div>
                            <ul class="sum" id="sum"></ul>
                            <div class="tot" id="tot"></div>
                            <button class="pbj-btn btn-save" id="btnSave" type="button">Simpan</button>
                            <button class="pbj-btn btn-ghost" id="btnReset" type="button">Kosongkan form</button>
                        </div>
                    </aside>
                </div>

                <div class="mbar">
                    <div class="t"><b id="mProg">0/0</b> wajib terisi</div>
                    <button class="pbj-btn" id="btnSaveM" type="button">Simpan</button>
                </div>

                <div class="pbj-modal" id="modal">
                    <div class="mbox">
                        <div class="ic">✓</div>
                        <h3>Data berhasil disimpan</h3>
                        <p>Pengeluaran barang jadi tercatat dengan nomor:</p>
                        <div class="bpb" id="mNo"></div>
                        <p id="mInfo" style="margin-bottom:16px"></p>
                        <div class="pbj-row">
                            <button class="pbj-btn btn-sec" id="mClose" type="button">Lihat data</button>
                            <button class="pbj-btn btn-save" style="margin:0" id="mNew" type="button">Input baru</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Panduan halaman --}}
    <div class="modal fade" id="gdGuide" tabindex="-1" aria-labelledby="gdGuideTitle" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-sb text-light">
                    <div>
                        <small class="text-uppercase fw-bold" style="letter-spacing: .6px; opacity: .75;">Panduan</small>
                        <h5 class="modal-title fw-bold" id="gdGuideTitle">Pengeluaran Barang Jadi SO</h5>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body gd">
                    <nav class="gd-nav">
                        <a href="#gd-peta">Peta halaman</a><a href="#gd-alur">Alur singkat</a><a href="#gd-atas">Tombol atas</a><a href="#gd-tujuan">Tujuan pengiriman</a><a href="#gd-ref">Referensi order</a>
                        <a href="#gd-detail">Detail</a><a href="#gd-bppb">No. BPPB</a><a href="#gd-sum">Ringkasan &amp; simpan</a><a href="#gd-tips">Tips &amp; FAQ</a>
                    </nav>

                    <section id="gd-peta">
                        <h6><span>Peta halaman</span> <button type="button" class="gd-show pri" data-tour="0"><i class="fa fa-play"></i> Mulai tur</button></h6>
                        <p class="gd-note">Klik <b>nomor</b> untuk membaca penjelasannya, atau klik <b>kotaknya</b> untuk melihat langsung di halaman.</p>
                        <div class="gd-map">
                            <div class="gd-map-head">
                                <b>Pengeluaran Barang Jadi SO</b>
                                <div class="gd-map-z r" data-spot=".pbj-head-r"><a href="#gd-atas" class="gd-map-n tip-l" aria-label="Tombol di kanan atas">2<span class="gd-map-tip" role="tooltip"><b>Tombol di kanan atas</b>Panduan dan Kembali ke halaman sebelumnya.<small>Klik nomor untuk penjelasan lengkap</small></span></a><i></i><i></i></div>
                            </div>
                            <div class="gd-map-grid">
                                <div class="gd-map-col">
                                    <div class="gd-map-z gd-map-card" data-spot='#pbj .sec[data-sec="1"]'>
                                        <a href="#gd-tujuan" class="gd-map-n" aria-label="Tujuan pengiriman">3<span class="gd-map-tip" role="tooltip"><b>1. Tujuan Pengiriman</b>Jenis Pengeluaran, Type Document, Buyer, dan Sent To.<small>Klik nomor untuk penjelasan lengkap</small></span></a>
                                        <div class="h"><em>1</em> Tujuan Pengiriman</div>
                                        <div class="fs"><i></i><i></i><i></i><i></i></div>
                                    </div>
                                    <div class="gd-map-z gd-map-card" data-spot='#pbj .sec[data-sec="2"]'>
                                        <a href="#gd-ref" class="gd-map-n" aria-label="Referensi order">4<span class="gd-map-tip" role="tooltip"><b>2. Referensi Order</b>Pilih PO atau WS, lalu isi Invoice, Grade, dan Remark.<small>Klik nomor untuk penjelasan lengkap</small></span></a>
                                        <div class="h"><em>2</em> Referensi Order</div>
                                        <div class="fs"><i></i><i></i><i></i><i></i><i></i><i></i></div>
                                    </div>
                                    <div class="gd-map-z gd-map-card" data-spot='#pbj .sec[data-sec="3"]'>
                                        <a href="#gd-detail" class="gd-map-n" aria-label="Detail">5<span class="gd-map-tip" role="tooltip"><b>3. Detail Barang Keluar</b>Tabel stok per size. Isi kolom Qty BPPB (Retur: pilih carton).<small>Klik nomor untuk penjelasan lengkap</small></span></a>
                                        <div class="h"><em>3</em> Detail Barang Keluar</div>
                                        <div class="tbl"><i class="g"></i><i></i><i></i><i class="g"></i><i></i></div>
                                    </div>
                                </div>
                                <div class="gd-map-col">
                                    <div class="gd-map-z gd-map-card" data-spot="#pbj .doc-id">
                                        <a href="#gd-bppb" class="gd-map-n tip-l" aria-label="No. BPPB">6<span class="gd-map-tip" role="tooltip"><b>BPPB # &amp; BPPB Date</b>Nomor BPPB dibuat otomatis saat simpan. Tanggal bisa diganti.<small>Klik nomor untuk penjelasan lengkap</small></span></a>
                                        <div class="pl"><i></i><i></i></div>
                                    </div>
                                    <div class="gd-map-z gd-map-card" data-spot="#pbj .side .panel">
                                        <a href="#gd-sum" class="gd-map-n tip-l" aria-label="Ringkasan">7<span class="gd-map-tip" role="tooltip"><b>Ringkasan &amp; Simpan</b>Progres kolom wajib, isi form, total qty, tombol Simpan dan Kosongkan form.<small>Klik nomor untuk penjelasan lengkap</small></span></a>
                                        <div class="h">Ringkasan</div>
                                        <div class="bar"><b></b></div>
                                        <div class="ln"></div><div class="ln"></div><div class="ln"></div>
                                        <div class="sv"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section id="gd-alur">
                        <h6>1. Alur singkat</h6>
                        <div class="gd-flow">
                            <div><b>Tujuan pengiriman</b><span>jenis, dokumen, buyer &amp; sent to</span></div><i>→</i>
                            <div><b>Referensi order</b><span>PO / WS, invoice, grade</span></div><i>→</i>
                            <div><b>Isi Qty BPPB</b><span>per size, maksimal stok grade</span></div><i>→</i>
                            <div class="ok"><b>Simpan</b><span>nomor BPPB dibuat otomatis</span></div>
                        </div>
                        <ul>
                            <li>Kolom bertanda <b style="color:var(--g-err)">*</b> wajib diisi. Judul tiap bagian menampilkan jumlah kolom wajib yang sudah terisi, misalnya <i>2/4 wajib</i>.</li>
                            <li>Mulai dari <b>Jenis Pengeluaran</b>. Buyer, PO, dan WS baru bisa dipilih setelah jenis terisi.</li>
                        </ul>
                        <div class="gd-box mt-2"><b>Penjualan Lokal / Ekspor</b> — referensi awal <b>PO</b> (bisa diganti ke WS). Detail per PO + size.</div>
                        <div class="gd-box"><b>Retur ke Produksi</b> — buyer otomatis <b>SEWING</b>, detail per PO. Qty BPPB diambil dari <b>carton</b> yang dipilih (carton utuh).</div>
                        <div class="gd-box"><b>Pengiriman ke Gudang Barang Jadi</b> — buyer otomatis <b>BARANG JADI STOCK</b>, referensi WS.</div>
                        <div class="gd-box"><b>Jenis lain</b> (Sample, Subkontraktor, dll.) — referensi <b>WS</b> saja. Pengiriman Sample hanya WS berawalan <i>SM/</i>.</div>
                    </section>

                    <section id="gd-atas">
                        <h6><span>2. Tombol di kanan atas</span> <button type="button" class="gd-show" data-spot=".pbj-head-r"><i class="fa fa-crosshairs"></i> Tunjukkan di halaman</button></h6>
                        <table class="table table-sm gd-t">
                            <tr><td><span class="gd-btn">Panduan</span></td><td>Membuka halaman ini.</td></tr>
                            <tr><td><span class="gd-btn">Kembali</span></td><td>Kembali ke halaman sebelumnya. Isian yang belum disimpan akan hilang.</td></tr>
                        </table>
                    </section>

                    <section id="gd-tujuan">
                        <h6><span>3. Tujuan Pengiriman</span> <button type="button" class="gd-show" data-spot='#pbj .sec[data-sec="1"]'><i class="fa fa-crosshairs"></i> Tunjukkan di halaman</button></h6>
                        <table class="table table-sm gd-t">
                            <tr><td><b>Jenis Pengeluaran</b></td><td>Pilih jenis transaksi lebih dulu. <b>Ganti jenis</b> mengosongkan semua isian lain (buyer, dokumen, referensi, invoice, grade, remark, detail).</td></tr>
                            <tr><td><b>Type Document</b></td><td>Otomatis disarankan dari jenis pengeluaran, tetap bisa diganti manual:
                                <br>• Penjualan Ekspor → <b>BC 3.0</b>
                                <br>• Penjualan Lokal → <b>BC 2.5</b>
                                <br>• Pengiriman Subkontraktor Jasa → <b>BC 2.6.1</b>
                                <br>• Pengiriman Sample / Penyesuaian Stock Opname → <b>INHOUSE</b></td></tr>
                            <tr><td><b>Buyer</b></td><td>Daftar buyer disaring sesuai jenis (hanya buyer yang punya PO/WS yang bisa dipilih). Untuk <b>Retur ke Produksi</b> dan <b>Pengiriman ke Gudang Barang Jadi</b>, buyer terisi otomatis dan <b>terkunci</b>. Ganti buyer mengosongkan PO, WS, dan qty.</td></tr>
                            <tr><td><b>Sent To</b></td><td>Otomatis sama dengan Buyer, bisa diganti. Grup atas berisi buyer &amp; agent-nya, grup bawah customer lain.</td></tr>
                        </table>
                    </section>

                    <section id="gd-ref">
                        <h6><span>4. Referensi Order</span> <button type="button" class="gd-show" data-spot='#pbj .sec[data-sec="2"]'><i class="fa fa-crosshairs"></i> Tunjukkan di halaman</button></h6>
                        <table class="table table-sm gd-t">
                            <tr><td><b>Pilih Berdasarkan</b></td><td><span class="gd-btn">PO</span> atau <span class="gd-btn">WS</span>. PO hanya aktif untuk Penjualan Lokal, Penjualan Ekspor, dan Retur ke Produksi. Mengganti pilihan ini mengosongkan detail.</td></tr>
                            <tr><td><b>PO</b></td><td>Daftar PO milik buyer, <b>bisa pilih lebih dari satu</b>. Setelah PO dipilih, <b>WS di dalamnya otomatis terisi</b> (terkunci). Color/size yang sama tidak bisa diisi di dua PO dalam satu BPPB.</td></tr>
                            <tr><td><b>WS</b></td><td>Mode WS: bisa pilih lebih dari satu. Detail dimuat ulang setiap WS berubah.</td></tr>
                            <tr><td><b>Invoice</b></td><td>Nomor invoice, contoh <i>INV/NAG/2611/0087</i>.</td></tr>
                            <tr><td><b>Grade</b></td><td>Klik <span class="gd-btn">A</span> <span class="gd-btn">B</span> atau <span class="gd-btn">C</span>. Kolom stok di tabel detail mengikuti grade ini; tabel baru tampil setelah grade dipilih.</td></tr>
                            <tr><td><b>Remark</b></td><td>Opsional, catatan tambahan (mis. forwarder, kontainer).</td></tr>
                        </table>
                    </section>

                    <section id="gd-detail">
                        <h6><span>5. Detail Barang Keluar</span> <button type="button" class="gd-show" data-spot='#pbj .sec[data-sec="3"]'><i class="fa fa-crosshairs"></i> Tunjukkan di halaman</button></h6>
                        <ul>
                            <li>Baris dikelompokkan per <b>WS + color</b>. Baris judul kelompok menampilkan style, product, color, dan jumlah yang bisa keluar.</li>
                            <li>Kolom: PO/SO, WS, Style, Dest, Color, Size, Qty PO/SO, Sudah Keluar, Retur (khusus per PO), <b>Stok Grade</b>, Qty BPPB.</li>
                            <li><b>Stok Grade</b> = pemasukan grade itu − sudah keluar − retur. Qty BPPB <b>tidak boleh melebihi</b> stok grade; isian yang melebihi langsung dihapus dengan peringatan. Baris tanpa stok terkunci (<i>Kosong</i>).</li>
                            <li>Qty hanya bilangan bulat (tanpa desimal / minus).</li>
                        </ul>
                        <table class="table table-sm gd-t mt-2">
                            <tr><td><b>Kolom cari</b></td><td>Saring baris berdasarkan PO/SO, WS, style, color, size.</td></tr>
                            <tr><td><b>Hanya yang ada stok</b></td><td>Menyembunyikan baris yang stok grade-nya 0 (jumlah yang disembunyikan ditampilkan).</td></tr>
                            <tr><td><span class="gd-btn">Isi semua = Maks</span></td><td>Mengisi Qty BPPB semua baris dengan stok grade-nya.</td></tr>
                            <tr><td><span class="gd-btn">Isi = Maks</span></td><td>Tombol di baris judul kelompok: mengisi hanya kelompok itu.</td></tr>
                            <tr><td><span class="gd-btn">Kosongkan qty</span></td><td>Menghapus semua Qty BPPB yang sudah diisi.</td></tr>
                            <tr><td><b>Pindah baris</b></td><td>Di kolom Qty BPPB, tekan <kbd>Enter</kbd> / <kbd>↓</kbd> atau <kbd>↑</kbd> untuk pindah baris.</td></tr>
                        </table>
                        <div class="gd-box mt-2"><b>Retur ke Produksi</b> — muncul kolom <b>Carton</b>. Klik <span class="gd-btn">Pilih carton</span> lalu centang carton yang dikembalikan; Qty BPPB terisi otomatis dari total carton (tidak bisa diketik). Carton yang qty-nya melebihi sisa stok tidak bisa dipilih. Ganti grade mengosongkan pilihan carton.</div>
                    </section>

                    <section id="gd-bppb">
                        <h6><span>6. BPPB # &amp; BPPB Date</span> <button type="button" class="gd-show" data-spot="#pbj .doc-id"><i class="fa fa-crosshairs"></i> Tunjukkan di halaman</button></h6>
                        <ul>
                            <li><b>BPPB #</b> dibuat otomatis oleh sistem saat data disimpan, tidak perlu diisi.</li>
                            <li><b>BPPB Date</b> awalnya tanggal hari ini; klik kotaknya untuk mengganti tanggal.</li>
                        </ul>
                    </section>

                    <section id="gd-sum">
                        <h6><span>7. Ringkasan &amp; Simpan</span> <button type="button" class="gd-show" data-spot="#pbj .side .panel"><i class="fa fa-crosshairs"></i> Tunjukkan di halaman</button></h6>
                        <ul>
                            <li><b>Bar progres</b>: berapa kolom wajib yang sudah terisi (Detail dihitung terisi bila total qty &gt; 0 dan tidak ada yang melebihi stok).</li>
                            <li><b>Daftar ringkasan</b>: isian form saat ini; yang masih kosong tampil <i>—</i>.</li>
                            <li><b>Total Qty BPPB</b>: jumlah pcs yang akan dikeluarkan dan jumlah barisnya.</li>
                            <li><span class="gd-btn">Simpan</span> (atau <kbd>Ctrl</kbd>+<kbd>S</kbd>): bila masih ada yang kurang, muncul peringatan <i>Belum lengkap</i>, kolomnya ditandai merah dan halaman bergulir ke kolom pertama yang kurang. Bila berhasil, muncul nomor BPPB dengan dua pilihan:
                                <br>• <b>Lihat data</b> — tutup jendela; detail dimuat ulang supaya <i>Sudah Keluar</i> &amp; stok terbaru.
                                <br>• <b>Input baru</b> — form dikosongkan untuk input berikutnya.</li>
                            <li><span class="gd-btn">Kosongkan form</span>: mengosongkan seluruh isian <b>tanpa konfirmasi</b>.</li>
                            <li>Di layar kecil (HP/tablet), tombol <b>Simpan</b> ada di bar bawah layar beserta jumlah kolom wajib yang terisi.</li>
                        </ul>
                    </section>

                    <section id="gd-tips">
                        <h6>8. Tips &amp; FAQ</h6>
                        <dl class="gd-faq">
                            <dt>Buyer / PO / WS tidak bisa dipilih?</dt>
                            <dd>Pilih Jenis Pengeluaran dulu, lalu Buyer. PO/WS baru aktif setelah keduanya terisi.</dd>
                            <dt>Tombol PO tidak aktif?</dt>
                            <dd>Referensi PO hanya untuk Penjualan Lokal, Penjualan Ekspor, dan Retur ke Produksi. Jenis lain memakai WS.</dd>
                            <dt>Tabel detail tidak muncul?</dt>
                            <dd>Pastikan PO/WS dan <b>Grade</b> sudah dipilih.</dd>
                            <dt>Kolom Qty BPPB terkunci "Kosong"?</dt>
                            <dd>Stok grade terpilih untuk baris itu sudah habis. Coba grade lain atau lakukan pemasukan dulu.</dd>
                            <dt>Qty yang sudah diisi tiba-tiba hilang?</dt>
                            <dd>Mengganti Jenis, Buyer, PO, WS, atau pilihan PO/WS akan memuat ulang detail dan mengosongkan qty. Untuk Retur, ganti grade juga mengosongkan carton.</dd>
                        </dl>
                    </section>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('custom-script')
    <script src="{{ asset('plugins/select2/js/select2.full.min.js') }}"></script>
    <script>
        // Dibungkus IIFE supaya $ / $$ lokal di sini tidak menimpa jQuery milik layout
        (function() {
            const $ = s => document.querySelector(s);
            const $$ = s => [...document.querySelectorAll(s)];
            const fmt = n => (+n || 0).toLocaleString("id-ID");
            const esc = s => String(s ?? "").replace(/[&<>"]/g, c => ({"&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;"}[c]));

            /* =========================================================
               DATA REFERENSI (sumber sama dengan ERP bppb_so_new.php mod=321)
               ========================================================= */
            // Jenis pengeluaran yang referensinya default PO
            const PO_JENIS = ["Penjualan Lokal", "Penjualan Ekspor", "Retur ke Produksi"];
            // Buyer otomatis (dikunci) per jenis pengeluaran, nama dicocokkan tanpa beda huruf besar/kecil:
            // - Retur ke Produksi -> SEWING: PO & WS semua buyer (sumber detailPerPo, tanpa filter buyer)
            // - Pengiriman ke Gudang Barang Jadi -> BARANG JADI STOCK: WS semua buyer, tanpa PO (detailPerSo)
            const RETUR = "Retur ke Produksi", RETUR_BUYER = "SEWING", BJ_BUYER = "BARANG JADI STOCK";
            const AUTO_BUYER = {"RETUR KE PRODUKSI": RETUR_BUYER, "PENGIRIMAN KE GUDANG BARANG JADI": BJ_BUYER};
            const isRetur = () => state.jenis === RETUR;
            const isSample = () => state.jenis.trim().toUpperCase() === "PENGIRIMAN SAMPLE";
            const autoBuyer = () => AUTO_BUYER[state.jenis.trim().toUpperCase()] || "";
            const isAll = () => state.buyerName.toUpperCase() === RETUR_BUYER;
            const isAllWs = () => state.buyerName.toUpperCase() === BJ_BUYER;
            // Detail per PO (detailPerPo): referensi PO, atau Retur ke Produksi (retur selalu per PO).
            // Penjualan Lokal / Ekspor dengan referensi WS -> detailPerSo
            const perPo = () => PO_JENIS.includes(state.jenis) && (state.refBy === "po" || isRetur());
            const DOC_SUGGEST = {"Penjualan Ekspor": "BC 3.0", "Penjualan Lokal": "BC 2.5", "Pengiriman Subkontraktor Jasa": "BC 2.6.1", "Pengiriman Sample": "INHOUSE", "Penyesuaian Stock Opname": "INHOUSE"};
            // Milik buyer terpilih, dari route pbj_out_get_ref:
            // WSN = {id act_costing: {kpno, styleno}}, PO = {buyerno: [id act_costing, ...]}
            let WSN = {}, PO = {}, refLoading = false;
            // Detail dari route pbj_out_get_detail (query ERP view_list_jo_new), satu baris per so_det
            let ROWS = [], detLoading = false;
            const wsName = id => WSN[id]?.kpno || id;
            // Batas input Qty BPPB = Stok Grade terpilih (qty bpb grade tsb)
            const maxOut = r => Math.max(0, r.stok[state.grade] || 0);

            /* =========================================================
               STATE
               ========================================================= */
            // buyer & sentTo = id_supplier / id_agent, nama untuk tampilan di buyerName & sentToName. ws = id act_costing
            const state = {buyer: "", buyerName: "", sentTo: "", sentToName: "", jenis: "", typeDoc: "", refBy: "po", po: [], ws: [], invoice: "", grade: "", remark: "",
                qty: {}, ctn: {}, q: "", onlyStock: true}; // ctn = {id baris: [no carton terpilih]} khusus Retur ke Produksi
            const LABEL = {buyer: "Buyer", sentTo: "Sent To", jenis: "Jenis Pengeluaran", typeDoc: "Type Document", po: "PO", ws: "WS", invoice: "Invoice", grade: "Grade", detail: "Detail"};
            const reqKeys = () => ["buyer", "sentTo", "jenis", "typeDoc", ...(state.refBy === "po" ? ["po"] : []), "ws", "invoice", "grade", "detail"];
            function totals() {
                let q = 0, over = 0, rows = 0;
                for (const r of ROWS) { const v = state.qty[r.id] || 0; if (v) { q += v; rows++; } if (v > maxOut(r)) over++; }
                return {q, over, rows};
            }
            function filled(k) {
                if (k === "ws" || k === "po") return state[k].length > 0;
                if (k === "detail") { const t = totals(); return t.q > 0 && !t.over; }
                return !!state[k];
            }
            function clearDetail() { state.qty = {}; state.ctn = {}; CTN = {}; state.q = ""; ROWS = []; ++detReq; detLoading = false; }

            /* ---------- Carton (Retur ke Produksi) ----------
               Qty BPPB retur tidak diketik, tapi dari carton yang dipilih (carton utuh, tidak bisa dipecah).
               Carton yang qty-nya melebihi sisa stok grade -> nonaktif.
               Sumber dari route pbj_out_get_carton: carton full (packing_master_packing_list vs packing_packing_out_scan)
               per id_ppic + id_so_det + carton. no = id carton "id_ppic|dest|no_carton", label = no_carton. */
            let CTN = {}, ctnLoading = false, ctnReq = 0;
            const ctnList = r => CTN[r.id] || [];
            function loadCarton(seq) {
                CTN = {};
                if (!isRetur() || !ROWS.length) { ctnLoading = false; return; }
                const my = ++ctnReq; ctnLoading = true;
                jQuery.get("{{ route('pbj_out_get_carton') }}", {keys: ROWS.map(r => r.soDet + "|" + r.po)}).done(res => {
                    if (my !== ctnReq || seq !== detReq) return;
                    ROWS.forEach(r => CTN[r.id] = (res[r.soDet + "|" + r.po] || []).map(c => ({no: c.id, label: c.no_carton, dest: c.dest, qty: +c.qty || 0})));
                }).fail(() => {
                    if (my === ctnReq) iziToast.error({title: "Gagal", message: "Gagal memuat carton", position: "topCenter"});
                }).always(() => {
                    if (my !== ctnReq || seq !== detReq) return;
                    ctnLoading = false; renderDetail(); update();
                });
            }
            const ctnSum = r => ctnList(r).filter(c => (state.ctn[r.id] || []).includes(c.no)).reduce((a, c) => a + c.qty, 0);

            /* =========================================================
               SELECT2 & HELPER
               ========================================================= */
            jQuery(document).on("select2:open", () => document.querySelector(".select2-container--open .select2-search__field")?.focus());
            // Isi ulang opsi Select2 tanpa memicu handler change
            function fillSelect($el, items, selected) {
                // Opsi sama -> cukup set pilihan. Option jangan dibuat ulang selagi dropdown terbuka
                // (multi-select closeOnSelect:false), karena centang berikutnya akan menunjuk option lama yang sudah dihapus.
                // Dibandingkan per value saja (option.text dirapikan browser, spasi bisa beda)
                const cur = [...$el[0].options].filter(o => o.value).map(o => o.value);
                if (items.length && cur.length === items.length && items.every((it, i) => cur[i] === String(it.id))) {
                    $el.val($el.prop("multiple") ? (selected || []) : ((selected || [])[0] || "")).trigger("change.select2");
                    return;
                }
                $el.empty();
                if (!$el.prop("multiple")) $el.append(new Option("", "", false, false));
                items.forEach(it => { const sel = (selected || []).includes(it.id); $el.append(new Option(it.text, it.id, sel, sel)); });
                $el.trigger("change.select2");
            }
            function setSel(key, v) {
                const el = $("#" + key); el.value = v; state[key] = v;
                if (el.classList.contains("select2-hidden-accessible")) jQuery(el).trigger("change.select2");
            }
            function setChip(key, v) { $$("#" + key + " .chip").forEach(x => x.classList.toggle("on", x.dataset.v === v)); state[key] = v; }
            const selText = $el => $el.val() ? $el.find("option:selected").text().trim() : "";

            /* ---------- Buyer & Sent To (ERP bppb_so_new.php) ----------
               Sent To = semua customer (mastersupplier tipe C). Setelah Buyer dipilih, otomatis terpilih buyer itu;
               grup atas berisi buyer + agent-nya (master_agent), customer lain tetap muncul di grup bawah.
               Value diberi awalan supaya id agent & id customer tidak bentrok: "C|id_supplier" / "A|id_agent". */
            const $buyer = jQuery("#buyer"), $sent = jQuery("#sentTo");
            $buyer.select2({theme: "bootstrap4", placeholder: "Pilih Buyer", allowClear: true});
            $sent.select2({theme: "bootstrap4", placeholder: "Pilih Sent To", allowClear: true});
            // Semua customer (Sent To); dropdown Buyer hanya customer yang punya WS / PO
            const CUSTOMERS = @json($customers).map(c => ({id: String(c.id_supplier), text: String(c.supplier || "").trim()}));
            // Semua pilihan Buyer + penanda WS SM/, WS selain SM/, punya PO (dari create())
            const BUYERS = [...$buyer[0].options].filter(o => o.value).map(o => ({id: o.value, text: o.text.trim(),
                sm: +o.dataset.sm || 0, nonSm: +o.dataset.nonsm || 0, po: +o.dataset.po || 0}));
            // Buyer yang muncul mengikuti jenis, supaya buyer terpilih pasti punya WS / PO yang bisa dipilih
            // (aturan sama dengan saringan WS di setupRef). Buyer otomatis (SEWING / BARANG JADI STOCK) selalu ada.
            function buyerOk(b) {
                const name = b.text.toUpperCase();
                if (name === RETUR_BUYER || name === BJ_BUYER) return true;
                if (!state.jenis) return true;
                if (isSample()) return b.sm > 0;                                  // WS SM/
                if (PO_JENIS.includes(state.jenis)) return b.po > 0 || b.nonSm > 0; // PO, atau WS selain SM/
                return b.nonSm > 0;                                               // WS selain SM/
            }
            function fillBuyers() {
                $buyer.empty().append(new Option("", "", false, false));
                BUYERS.filter(buyerOk).forEach(b => $buyer.append(new Option(b.text, b.id, false, false)));
                $buyer.val(state.buyer || "").trigger("change.select2");
            }
            function fillSent(agents) {
                $sent.empty().append(new Option("", "", false, false));
                const b = CUSTOMERS.find(c => c.id === state.buyer);
                const grp = (label, items) => {
                    if (!items.length) return;
                    const g = jQuery("<optgroup>").attr("label", label);
                    items.forEach(it => g.append(new Option(it.text, it.key, false, false)));
                    $sent.append(g);
                };
                if (b) grp("Buyer & agent", [{key: "C|" + b.id, text: b.text}, ...agents.map(a => ({key: "A|" + a.id, text: a.text}))]);
                grp(b ? "Customer lain" : "Customer", CUSTOMERS.filter(c => !b || c.id !== b.id).map(c => ({key: "C|" + c.id, text: c.text})));
                $sent.trigger("change.select2");
            }
            function setSent(key) {
                $sent.val(key).trigger("change.select2");
                state.sentTo = $sent.val() || ""; state.sentToName = selText($sent);
                const own = state.sentTo === "C|" + state.buyer, agent = state.sentTo.startsWith("A|");
                $("#sentHint").textContent = !state.sentTo ? "" : own ? "Otomatis sama dengan Buyer, bisa diganti" : agent ? "Agent dari Buyer" : state.buyer ? "Berbeda dari Buyer" : "";
            }

            $buyer.on("change", () => setBuyer($buyer.val() || ""));
            let sentReq = 0;
            function setBuyer(b) {
                if (state.buyer === b) return;
                state.buyer = b; state.buyerName = selText($buyer); state.po = []; state.ws = []; clearDetail();
                const seq = ++sentReq;
                // Ganti buyer -> Sent To otomatis jadi buyer itu, lalu agent-nya ditambahkan ke grup atas
                fillSent([]); setSent(b ? "C|" + b : "");
                if (b) {
                    jQuery.get("{{ route('pbj_out_get_sent_to') }}", {id_buyer: b}).done(rows => {
                        if (seq !== sentReq || !rows.length) return;
                        const cur = state.sentTo; // pilihan user selama menunggu tetap dipertahankan
                        fillSent(rows.map(r => ({id: String(r.id), text: r.text}))); setSent(cur); update();
                    }).fail(() => { if (seq === sentReq) iziToast.error({title: "Gagal", message: "Gagal memuat agent buyer", position: "topCenter"}); });
                }
                loadRef(b);
                setupRef(); renderDetail(); update();
            }
            $sent.on("change", () => { setSent($sent.val() || ""); update(); });

            // PO & WS milik buyer dari server; seq menjaga supaya respon buyer sebelumnya diabaikan
            let refReq = 0;
            function loadRef(b) {
                const seq = ++refReq;
                WSN = {}; PO = {}; refLoading = !!b;
                if (!b) return;
                jQuery.get("{{ route('pbj_out_get_ref') }}", {id_buyer: b, all: isAll() ? 1 : 0, all_ws: isAllWs() ? 1 : 0}).done(res => {
                    if (seq !== refReq) return;
                    (res.ws || []).forEach(w => WSN[String(w.id)] = {kpno: w.kpno, styleno: w.styleno});
                    (res.po || []).forEach(p => PO[p.po] = String(p.ws_ids || "").split(",").filter(Boolean));
                }).fail(() => {
                    if (seq === refReq) iziToast.error({title: "Gagal", message: "Gagal memuat PO / WS buyer", position: "topCenter"});
                }).always(() => {
                    if (seq !== refReq) return;
                    refLoading = false; setupRef(); update();
                });
            }

            /* ---------- Jenis Pengeluaran & Type Document ---------- */
            jQuery("#jenis").select2({theme: "bootstrap4", placeholder: "Pilih Jenis Pengeluaran", allowClear: true});
            jQuery("#typeDoc").select2({theme: "bootstrap4", placeholder: "Pilih Type Document", allowClear: true});
            jQuery("#jenis").on("change", e => {
                state.jenis = e.target.value;
                // Ganti jenis -> isian lain dikosongkan lagi (buyer, sent to, dokumen, referensi, invoice, grade, remark, detail)
                clearForm();
                // Penjualan Lokal / Ekspor / Retur -> referensi order default PO (Lokal / Ekspor masih bisa diganti ke WS),
                // jenis lain -> WS saja (PO dinonaktifkan di setupRef)
                state.refBy = !state.jenis || PO_JENIS.includes(state.jenis) ? "po" : "ws";
                // Jenis dengan buyer otomatis -> buyer dipilihkan (daftar PO & WS dimuat lewat setBuyer)
                const ab = autoBuyer();
                if (ab) {
                    const sw = BUYERS.find(c => c.text.toUpperCase() === ab);
                    if (sw) { $buyer.val(sw.id).trigger("change.select2"); setBuyer(sw.id); }
                    else iziToast.warning({title: "Buyer", message: `Buyer ${ab} tidak ditemukan`, position: "topCenter"});
                }
                const s = DOC_SUGGEST[state.jenis];
                if (s && [...$("#typeDoc").options].some(o => o.value === s)) { setSel("typeDoc", s); $("#docHint").textContent = "Disarankan otomatis dari jenis pengeluaran, bisa diganti"; }
                else $("#docHint").textContent = "";
                setupRef(); renderDetail(); update();
            });
            jQuery("#typeDoc").on("change", e => { state.typeDoc = e.target.value; $("#docHint").textContent = ""; update(); });

            /* ---------- Grade, Invoice, Remark, Tanggal ---------- */
            $("#grade").addEventListener("click", e => {
                const c = e.target.closest(".chip"); if (!c) return;
                setChip("grade", c.dataset.v);
                // Retur: batas carton ikut stok grade -> pilihan carton & qty dikosongkan saat grade diganti
                if (isRetur()) { state.ctn = {}; state.qty = {}; }
                renderDetail(); update();
            });
            ["invoice", "remark"].forEach(id => $("#" + id).addEventListener("input", e => { state[id] = e.target.value.trim(); update(); }));
            const dateEl = $("#bppbDate");
            const dateTxt = () => { const d = new Date(dateEl.value + "T00:00"); return isNaN(d) ? "" : d.toLocaleDateString("id-ID", {day: "2-digit", month: "short", year: "numeric"}); };
            // Tanggal di bawah batas closing (min) diketik manual -> kembalikan ke batas minimal
            dateEl.addEventListener("change", () => {
                if (dateEl.min && dateEl.value && dateEl.value < dateEl.min) {
                    iziToast.warning({title: "BPPB Date", message: "Tanggal minimal " + dateEl.min + " (periode sebelumnya sudah closing).", position: "topCenter"});
                    dateEl.value = dateEl.min;
                }
                update();
            });
            document.addEventListener("keydown", e => { if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === "s") { e.preventDefault(); save(); } });

            /* =========================================================
               REFERENSI: PO atau WS
               ========================================================= */
            const $po = jQuery("#po"), $ws = jQuery("#ws");
            // Opsi forceBelow: dropdown selalu di bawah kotak. Bawaan Select2 pindah ke atas kalau ruang bawah kurang
            // (kotak PO/WS makin tinggi tiap tag ditambah, jadi dropdown sering loncat ke atas).
            // require(string) = sinkron; require([..], cb) di almond asinkron -> patch telat, Select2 keburu init
            (AttachBody => {
                const orig = AttachBody.prototype._positionDropdown;
                AttachBody.prototype._positionDropdown = function () {
                    orig.call(this);
                    if (!this.options.get("forceBelow") || !this.$dropdown.hasClass("select2-dropdown--above")) return;
                    let $p = this.$dropdownParent;
                    if ($p.css("position") === "static") $p = $p.offsetParent();
                    const top = this.$container.offset().top + this.$container.outerHeight(false) - $p.offset().top;
                    this.$dropdown.removeClass("select2-dropdown--above").addClass("select2-dropdown--below");
                    this.$container.removeClass("select2-container--above").addClass("select2-container--below");
                    this.$dropdownContainer.css("top", top);
                };
            })(jQuery.fn.select2.amd.require("select2/dropdown/attachBody"));
            // PO bisa lebih dari satu (tampilan sama dengan WS)
            $po.select2({
                theme: "bootstrap4", placeholder: "Cari & pilih PO", allowClear: true, forceBelow: true,
                closeOnSelect: false, dropdownParent: jQuery("#poF"),
                templateResult: d => {
                    if (!d.id) return d.text;
                    return jQuery(`<div class="ws-opt"><span class="ck"></span><span class="t">${esc(d.text)}</span><small>${esc((PO[d.id] || []).map(wsName).join(", "))}</small></div>`);
                },
            });
            $ws.select2({
                theme: "bootstrap4", placeholder: "Cari & pilih WS", allowClear: true, forceBelow: true,
                closeOnSelect: false, dropdownParent: jQuery("#wsF"),
                templateResult: d => {
                    if (!d.id) return d.text;
                    return jQuery(`<div class="ws-opt"><span class="ck"></span><span class="t">${esc(wsName(d.id))}</span><small>${esc(WSN[d.id]?.styleno || "")}</small></div>`);
                },
            });

            $("#refBy").addEventListener("click", e => {
                const c = e.target.closest(".chip"); if (!c || c.dataset.v === state.refBy) return;
                state.refBy = c.dataset.v; state.po = []; state.ws = []; clearDetail();
                setupRef(); renderDetail(); update();
            });
            // keepPo = true -> daftar PO tidak diisi ulang (dipanggil dari change PO, dropdown masih terbuka)
            function setupRef(keepPo = false) {
                const isPo = state.refBy === "po", ready = !!(state.buyer && state.jenis); // PO/WS baru bisa dipilih setelah Buyer & Jenis
                setChip("refBy", state.refBy);
                // Buyer baru bisa dipilih setelah Jenis Pengeluaran.
                // Jenis dengan buyer otomatis (SEWING / BARANG JADI STOCK) -> buyer dikunci (tidak bisa diganti)
                $buyer.prop("disabled", !state.jenis || (!!autoBuyer() && state.buyerName.toUpperCase() === autoBuyer()));
                $('#refBy .chip[data-v="po"]').disabled = !!state.jenis && !PO_JENIS.includes(state.jenis);
                $("#refHint").textContent = !ready ? `Pilih ${[!state.jenis && "Jenis Pengeluaran", !state.buyer && "Buyer"].filter(Boolean).join(" & ")} dulu` : isPo ? "WS terisi otomatis dari PO" : "Pilih satu atau beberapa WS";
                $("#poF").classList.toggle("hide", !isPo);
                $("#wsF").className = "f " + (isPo ? "s2" : "s3");
                $("#wsMulti").textContent = isPo ? "(otomatis dari PO)" : "(bisa pilih lebih dari satu)";
                // PO = ppic_master_so.po milik buyer
                const pos = ready ? Object.keys(PO) : [];
                if (!keepPo) {
                    fillSelect($po, pos.map(p => ({id: p, text: p})), state.po);
                    $po.prop("disabled", !ready || refLoading);
                }
                $("#poHint").textContent = refLoading ? "Memuat PO…" : state.po.length ? `${state.po.length} PO, berisi ${state.ws.map(wsName).join(", ")}` : (ready && !pos.length ? "Tidak ada PO untuk buyer ini" : "");
                // WS: mode PO -> terkunci (isi dari PO), mode WS -> pilih bebas dari WS milik buyer
                // Jenis berbasis PO -> hanya WS yang punya PO di ppic_master_so (ws_ids dari daftar PO)
                // Per SO (tanpa PO): Pengiriman Sample -> hanya WS berawalan SM/, jenis lain -> WS selain SM/
                const wsPpic = new Set(Object.values(PO).flat());
                const isSm = w => String(WSN[w]?.kpno || "").trim().toUpperCase().startsWith("SM/");
                const wsIds = isPo ? state.ws : ready ? Object.keys(WSN).filter(w => perPo() ? wsPpic.has(w) : isSm(w) === isSample()) : [];
                fillSelect($ws, wsIds.map(w => ({id: w, text: wsName(w)})), state.ws);
                $ws.prop("disabled", !ready || isPo || refLoading);
            }
            $po.on("change", () => {
                state.po = $po.val() || []; clearDetail();
                // WS = gabungan WS dari semua PO terpilih
                state.ws = [...new Set(state.po.flatMap(p => PO[p] || []))];
                setupRef(true); loadDetail(); update();
            });
            $ws.on("change", () => {
                state.ws = $ws.val() || [];
                loadDetail(); update();
            });

            // Detail dari server: PO -> filter Buyer PO, WS -> id act_costing. Qty baris yang sudah tidak ada ikut dibuang.
            let detReq = 0;
            // Parameter detail, dipakai juga saat simpan supaya server menghitung stok dengan referensi yang sama.
            // Penjualan Lokal / Ekspor di mode WS -> tetap per PO (satu baris per so_det + PO)
            function detailParams() {
                const po = state.refBy === "po" ? state.po : [];
                return po.length ? {po, id_buyer: state.buyer, all: isAll() ? 1 : 0} : {ws_ids: state.ws, per_po: perPo() ? 1 : 0};
            }
            function loadDetail() {
                const seq = ++detReq;
                if (!state.ws.length) { ROWS = []; state.qty = {}; detLoading = false; renderDetail(); return; }
                detLoading = true; renderDetail();
                jQuery.get("{{ route('pbj_out_get_detail') }}", detailParams()).done(rows => {
                    if (seq !== detReq) return;
                    ROWS = rows.map(r => {
                        const sa = +r.qtysa || 0, inn = +r.qtyprev || 0, out = +r.qtyout || 0;
                        // id = kunci baris (so_det, atau so_det|PO kalau per PO); soDet = id so_det asli
                        return {id: r.po_ppic && perPo() ? `${r.id}|${r.po_ppic}` : String(r.id), soDet: String(r.id), idCost: String(r.id_cost), ws: r.kpno, style: r.styleno || "-", product: r.product_item || "-",
                            so: r.so_no || "-", po: r.po_ppic || "-", dest: r.dest || "-", color: r.color || "-", size: r.size || "-",
                            qtySo: +r.qty || 0, qtyPo: +r.qty_po || 0, sa, inn, out, bal: sa + inn - out,
                            // Sudah keluar, retur & stok per grade: stok = bpb grade - bppb grade (keluar + retur)
                            outG: {A: +r.qty_out_a || 0, B: +r.qty_out_b || 0, C: +r.qty_out_c || 0},
                            retG: {A: +r.qty_ret_a || 0, B: +r.qty_ret_b || 0, C: +r.qty_ret_c || 0},
                            stok: {A: Math.max(0, (+r.qty_in_a || 0) - (+r.qty_out_a || 0) - (+r.qty_ret_a || 0)),
                                   B: Math.max(0, (+r.qty_in_b || 0) - (+r.qty_out_b || 0) - (+r.qty_ret_b || 0)),
                                   C: Math.max(0, (+r.qty_in_c || 0) - (+r.qty_out_c || 0) - (+r.qty_ret_c || 0))}};
                    });
                    const ids = new Set(ROWS.map(r => r.id));
                    Object.keys(state.qty).forEach(k => { if (!ids.has(k)) delete state.qty[k]; });
                    // Retur: carton dimuat ulang, pilihan carton & qty lama dikosongkan (data carton bisa berubah)
                    if (isRetur()) { state.ctn = {}; state.qty = {}; }
                    loadCarton(seq);
                }).fail(() => {
                    if (seq === detReq) { ROWS = []; iziToast.error({title: "Gagal", message: "Gagal memuat detail barang", position: "topCenter"}); }
                }).always(() => {
                    if (seq !== detReq) return;
                    detLoading = false; renderDetail(); update();
                });
            }

            /* =========================================================
               DETAIL: qty per size (kolom sama dengan ERP)
               ========================================================= */
            const det = $("#detail");
            function match(o) { const q = state.q.toLowerCase(); return !q || Object.values(o).join(" ").toLowerCase().includes(q); }
            function renderDetail() {
                closeCtn();
                if (detLoading) {
                    det.innerHTML = `<div class="empty-d"><b>Memuat detail…</b>Menghitung saldo barang jadi per WS.</div>`;
                } else if (!state.ws.length) {
                    const ref = state.refBy === "po" ? "PO" : "WS", pre = [!state.jenis && "Jenis Pengeluaran", !state.buyer && "Buyer"].filter(Boolean).join(" & ");
                    const need = pre ? `Pilih ${pre} lalu ${ref}` : `Pilih ${ref}`;
                    det.innerHTML = `<div class="empty-d"><b>Belum ada data</b>${need} untuk menampilkan barang yang bisa dikeluarkan.</div>`;
                } else if (!state.grade) {
                    det.innerHTML = `<div class="empty-d"><b>Pilih Grade dulu</b>Stok gudang dihitung per grade (A, B, atau C).</div>`;
                } else renderLines();
            }
            // Kolom sama dengan mockup: PO/SO, WS, Dest, Color, Size, Qty PO/SO, Sudah Keluar (bppb), Stok Grade (bpb grade tsb), Qty BPPB
            function renderLines() {
                // Hanya Penjualan Lokal / Ekspor -> kolom PO # & Qty PO (ppic_master_so). Jenis lain tetap SO # & Qty SO.
                // Kolom Retur juga khusus jenis per PO (retur selalu per PO), jadi ncol +1
                // Retur ke Produksi -> kolom Carton sebelum Qty BPPB, qty dari carton (tidak diketik)
                const rt = isRetur();
                const g = state.grade, ncol = (perPo() ? 11 : 10) + (rt ? 1 : 0), isPo = perPo(), qL = isPo ? "Qty PO" : "Qty SO";
                let body = "", hidden = 0;
                // Kelompok per WS + color, urutan mengikuti server
                const groups = [];
                ROWS.forEach(r => {
                    const k = r.idCost + "|" + r.color;
                    let g = groups.find(x => x.k === k);
                    if (!g) groups.push(g = {k, ws: r.ws, style: r.style, product: r.product, color: r.color, rows: []});
                    g.rows.push(r);
                });
                groups.forEach(g => {
                    let rows = g.rows.filter(r => match({ws: r.ws, so: r.so, po: r.po, style: r.style, color: r.color, size: r.size}));
                    if (state.onlyStock) { const n = rows.length; rows = rows.filter(r => maxOut(r) > 0 || state.qty[r.id]); hidden += n - rows.length; }
                    if (!rows.length) return;
                    const sisa = rows.reduce((a, r) => a + maxOut(r), 0);
                    body += `<tr class="grp"><td colspan="${ncol - 1}"><b>${esc(g.ws)}</b><span class="meta">${esc(g.style)} · ${esc(g.product)} · ${esc(g.color)} · bisa keluar ${fmt(sisa)} pcs</span></td>
                        <td class="r">${sisa && !rt ? `<button type="button" class="pbj-btn-sm" data-fill="${esc(g.k)}">Isi = Maks</button>` : ""}</td></tr>`;
                    body += rows.map(r => {
                        const v = state.qty[r.id] ?? "", mx = maxOut(r), st = r.stok[state.grade]; // jangan r.stok[g]: g di sini objek grup, bukan grade
                        return `<tr><td class="hm">${esc(isPo ? r.po : r.so)}</td><td class="hm">${esc(r.ws)}</td><td class="hm">${esc(r.style)}</td><td class="hm">${esc(r.dest)}</td><td>${esc(r.color)}</td><td><b style="font-weight:600">${esc(r.size)}</b></td>
                            <td class="r">${fmt(isPo ? r.qtyPo : r.qtySo)}</td><td class="r">${fmt(r.outG[state.grade])}</td>${isPo ? `<td class="r">${fmt(r.retG[state.grade])}</td>` : ""}
                            <td class="r">${st ? `<b style="font-weight:600;color:var(--green-dk)">${fmt(st)}</b>` : '<span style="color:var(--muted)">0</span>'}</td>
                            ${rt ? `<td>${ctnBtn(r)}</td>` : ""}
                            <td class="r"><input class="qin${v ? ' has' : ''}${v > mx ? ' over' : ''}" type="number" min="0" max="${mx}" step="1" inputmode="numeric" data-q="${esc(r.id)}" data-max="${mx}" value="${v}" ${mx ? (rt ? "readonly title='Terisi dari carton yang dipilih'" : "") : "disabled placeholder='Kosong'"}></td></tr>`;
                    }).join("");
                });
                if (!body) body = `<tr><td colspan="${ncol}" style="color:var(--muted)">${ROWS.length ? `Tidak ada stok grade ${g} untuk WS terpilih` : "Tidak ada data SO untuk pilihan ini"}</td></tr>`;
                const t = totals(), sum = f => fmt(ROWS.reduce((a, r) => a + f(r), 0));
                det.innerHTML = `
                    <div class="tb">
                        <input class="srch" id="dq" placeholder="Cari color, size, ${isPo ? "PO" : "SO"}…" value="${esc(state.q)}">
                        <label class="tgl"><input type="checkbox" id="onlyStock" ${state.onlyStock ? "checked" : ""}> Hanya yang ada stok${hidden ? ` <small style="color:var(--muted)">(${hidden} disembunyikan)</small>` : ""}</label>
                        <span class="grow"></span>
                        ${rt ? "" : '<button type="button" class="pbj-btn-sm pri" id="fillAll">Isi semua = Maks</button>'}
                        <button type="button" class="pbj-btn-sm" id="clrAll">${rt ? "Kosongkan carton" : "Kosongkan qty"}</button>
                    </div>
                    <div class="tbl-wrap"><table>
                        <thead><tr><th class="hm">${isPo ? "PO #" : "SO #"}</th><th class="hm">WS #</th><th class="hm">Style</th><th class="hm">Dest</th><th>Color</th><th>Size</th><th class="r">${qL}</th><th class="r">Sudah Keluar</th>${isPo ? '<th class="r">Retur</th>' : ""}<th class="r">Stok Grade ${g}</th>${rt ? "<th>Carton</th>" : ""}<th class="r">Qty BPPB</th></tr></thead>
                        <tbody>${body}</tbody>
                        <tfoot><tr><td colspan="6" id="ftL">${t.over ? `<span style="color:var(--err)">${t.over} baris melebihi stok</span>` : "Total"}</td>
                            <td class="r">${sum(r => isPo ? r.qtyPo : r.qtySo)}</td><td class="r">${sum(r => r.outG[g])}</td>${isPo ? `<td class="r">${sum(r => r.retG[g])}</td>` : ""}<td class="r">${sum(r => r.stok[g])}</td>${rt ? `<td id="ftC">${ctnTotal()}</td>` : ""}<td class="r" id="ftQ">${fmt(t.q)}</td></tr></tfoot>
                    </table></div>`;
                bindSearch();
                $("#onlyStock").onchange = e => { state.onlyStock = e.target.checked; renderDetail(); };
                if ($("#fillAll")) $("#fillAll").onclick = () => { ROWS.forEach(r => { const m = maxOut(r); if (m) state.qty[r.id] = m; }); renderDetail(); update(); };
                $("#clrAll").onclick = () => { state.qty = {}; state.ctn = {}; closeCtn(); renderDetail(); update(); };
                det.querySelectorAll("[data-ctn]").forEach(b => b.onclick = e => { e.stopPropagation(); openCtn(b); });
                det.querySelectorAll("[data-fill]").forEach(b => b.onclick = () => {
                    const k = b.dataset.fill;
                    ROWS.filter(r => r.idCost + "|" + r.color === k && maxOut(r)).forEach(r => state.qty[r.id] = maxOut(r));
                    renderDetail(); update();
                });
                // Input qty: hitung ulang total, tandai yang melebihi bal, Enter/↑/↓ pindah baris
                const ins = [...det.querySelectorAll(".qin:not(:disabled):not([readonly])")];
                ins.forEach((inp, i) => {
                    inp.oninput = () => {
                        // Qty harus bilangan bulat: desimal / tanda selain angka dibuang (mis. tempel "1.5" -> 1)
                        if (inp.value !== "" && !/^\d+$/.test(inp.value)) inp.value = String(parseInt(inp.value, 10) || "");
                        let v = parseInt(inp.value, 10); const mx = +inp.dataset.max;
                        // Qty BPPB tidak boleh lebih dari Stok Grade: isian langsung dihapus
                        if (v > mx) {
                            v = NaN; inp.value = "";
                            iziToast.warning({title: "Melebihi stok", message: `Qty BPPB maksimal ${fmt(mx)} (Stok Grade ${state.grade})`, position: "topCenter", timeout: 2000});
                        }
                        if (isNaN(v) || v <= 0) delete state.qty[inp.dataset.q]; else state.qty[inp.dataset.q] = v;
                        inp.classList.toggle("has", v > 0); inp.classList.toggle("over", v > mx);
                        inp.title = v > mx ? `Maksimal ${mx}` : "";
                        const t = totals(); $("#ftQ").textContent = fmt(t.q);
                        $("#ftL").innerHTML = t.over ? `<span style="color:var(--err)">${t.over} baris melebihi stok</span>` : "Total";
                        update();
                    };
                    inp.onkeydown = e => {
                        // Tidak bisa ketik desimal / minus / eksponen
                        if ([".", ",", "e", "E", "-", "+"].includes(e.key)) { e.preventDefault(); return; }
                        if (e.key === "Enter" || e.key === "ArrowDown") { e.preventDefault(); ins[i + 1]?.focus(); ins[i + 1]?.select(); }
                        if (e.key === "ArrowUp") { e.preventDefault(); ins[i - 1]?.focus(); ins[i - 1]?.select(); }
                    };
                });
            }
            /* ---------- Popover pilih carton (Retur ke Produksi) ---------- */
            function ctnBtn(r) {
                const n = (state.ctn[r.id] || []).length, ada = !ctnLoading && maxOut(r) > 0 && ctnList(r).length > 0;
                return `<button type="button" class="ctn-btn${n ? " has" : ""}" data-ctn="${esc(r.id)}" ${ada ? "" : "disabled"}>${ctnLoading ? "Memuat…" : n ? `${n} carton` : ada ? "Pilih carton" : "Tidak ada"}</button>`;
            }
            function ctnTotal() { const n = Object.values(state.ctn).reduce((a, x) => a + x.length, 0); return n ? `${n} carton` : ""; }
            const pop = document.createElement("div"); pop.id = "ctnPop"; pop.hidden = true; document.body.appendChild(pop);
            let popId = "";
            function closeCtn() { pop.hidden = true; popId = ""; }
            function openCtn(b) {
                if (!pop.hidden && popId === b.dataset.ctn) { closeCtn(); return; }
                popId = b.dataset.ctn; renderCtn(); pop.hidden = false;
                // Tepat di bawah tombol; kalau tidak muat, di atasnya
                const rc = b.getBoundingClientRect(), h = pop.offsetHeight;
                let top = rc.bottom + 4; if (top + h > innerHeight - 8) top = Math.max(8, rc.top - h - 4);
                pop.style.top = top + "px"; pop.style.left = Math.max(8, Math.min(rc.right - 260, innerWidth - 268)) + "px";
            }
            function renderCtn() {
                const r = ROWS.find(x => x.id === popId); if (!r) { closeCtn(); return; }
                const sel = state.ctn[r.id] || [], sisa = maxOut(r) - ctnSum(r);
                // Color / size sudah terlihat di baris; dest hanya ditampilkan kalau carton baris ini beda-beda dest
                const multiDest = new Set(ctnList(r).map(c => c.dest)).size > 1;
                pop.innerHTML = `<div class="h"><span>Pilih carton</span><span>Sisa stok <b>${fmt(sisa)}</b></span></div>` +
                    ctnList(r).map(c => {
                        const on = sel.includes(c.no), off = !on && c.qty > sisa; // carton utuh: lebih dari sisa stok -> nonaktif
                        return `<label class="${off ? "off" : ""}"><input type="checkbox" data-no="${esc(c.no)}" ${on ? "checked" : ""} ${off ? "disabled" : ""}>
                            <span>CTN ${esc(c.label)}${multiDest ? ` <span style="color:var(--muted)">· ${esc(c.dest)}</span>` : ""}${off ? "<small>melebihi sisa stok</small>" : ""}</span><span class="q">${fmt(c.qty)}</span></label>`;
                    }).join("");
                pop.querySelectorAll("input").forEach(i => i.onchange = () => {
                    const s = new Set(state.ctn[r.id] || []);
                    if (i.checked) s.add(i.dataset.no); else s.delete(i.dataset.no);
                    if (s.size) state.ctn[r.id] = [...s]; else delete state.ctn[r.id];
                    // Qty BPPB = total qty carton terpilih
                    const q = ctnSum(r); if (q) state.qty[r.id] = q; else delete state.qty[r.id];
                    renderCtn(); syncCtnRow(r);
                });
            }
            // Perbarui tombol carton, qty baris & total tanpa render ulang tabel (popover tetap terbuka)
            function syncCtnRow(r) {
                const b = det.querySelector(`[data-ctn="${CSS.escape(r.id)}"]`), n = (state.ctn[r.id] || []).length;
                if (b) { b.textContent = n ? `${n} carton` : "Pilih carton"; b.classList.toggle("has", !!n); }
                const inp = det.querySelector(`.qin[data-q="${CSS.escape(r.id)}"]`), v = state.qty[r.id] || "";
                if (inp) { inp.value = v; inp.classList.toggle("has", !!v); }
                if ($("#ftC")) $("#ftC").textContent = ctnTotal();
                $("#ftQ").textContent = fmt(totals().q); update();
            }
            document.addEventListener("mousedown", e => { if (!pop.hidden && !pop.contains(e.target) && !e.target.closest("[data-ctn]")) closeCtn(); });
            document.addEventListener("keydown", e => { if (e.key === "Escape") closeCtn(); });
            window.addEventListener("scroll", e => { if (e.target !== pop) closeCtn(); }, true); // scroll di dalam popover tidak menutup

            function bindSearch() {
                const dq = $("#dq");
                dq.oninput = () => { state.q = dq.value; const pos = dq.selectionStart; renderDetail(); const n = $("#dq"); n.focus(); n.setSelectionRange(pos, pos); };
            }

            /* =========================================================
               RINGKASAN & PROGRES
               ========================================================= */
            function update() {
                const R = reqKeys(), done = R.filter(filled).length, pct = Math.round(done / R.length * 100);
                $("#barFill").style.width = pct + "%"; $("#progPct").textContent = pct + "%";
                $("#progTxt").textContent = `${done} dari ${R.length} wajib terisi`; $("#mProg").textContent = `${done}/${R.length}`;
                const rows = [["Tanggal", dateTxt()], ["Jenis", state.jenis], ["Dokumen", state.typeDoc], ["Buyer", state.buyerName], ["Sent To", state.sentToName]];
                if (state.refBy === "po") rows.push(["PO", state.po.join(", ")]);
                rows.push(["WS", state.ws.map(wsName).join(", ")], ["Invoice", state.invoice], ["Grade", state.grade]);
                $("#sum").innerHTML = rows.map(([l, v]) => `<li><span>${l}</span><b class="${v ? '' : 'empty'}">${v ? esc(v) : '—'}</b></li>`).join("");
                const t = totals();
                $("#tot").innerHTML = `<span>Total Qty BPPB</span><div><b>${fmt(t.q)} pcs</b>${t.over ? `<small style="color:var(--err)">${t.over} baris melebihi stok</small>` : `<small>${t.rows} baris</small>`}</div>`;
                $$("#pbj .sec").forEach(sec => {
                    const reqs = [...sec.querySelectorAll("[data-req]")].map(f => f.dataset.req).filter(k => R.includes(k));
                    const n = reqs.filter(filled).length, cnt = sec.querySelector("[data-cnt]");
                    cnt.textContent = sec.dataset.sec === "3" ? `${fmt(t.q)} pcs` : `${n}/${reqs.length} wajib`;
                    sec.classList.toggle("done", n === reqs.length);
                });
                $$("#pbj [data-req]").forEach(f => { const ok = filled(f.dataset.req); if (ok) f.classList.remove("err"); f.classList.toggle("ok", ok); });
            }

            /* =========================================================
               SIMPAN -> route pbj_out_store (ERP s_bppb_so_new.php)
               ========================================================= */
            function save() {
                const miss = reqKeys().filter(k => !filled(k));
                $$("#pbj [data-req]").forEach(f => f.classList.toggle("err", miss.includes(f.dataset.req)));
                if (miss.length) {
                    const first = document.querySelector(`#pbj [data-req="${miss[0]}"]`);
                    first.scrollIntoView({behavior: "smooth", block: "center"});
                    const inp = first.querySelector("input:not(:disabled),select:not(:disabled),.chip"); if (inp && miss[0] !== "detail") setTimeout(() => inp.focus(), 300);
                    const t = totals();
                    const lbl = miss.map(k => k === "detail" ? (t.over ? "Qty BPPB melebihi stok" : "isi Qty BPPB") : LABEL[k]);
                    iziToast.warning({title: "Belum lengkap", message: esc(lbl.join(", ")), position: "topCenter"}); return;
                }
                // Qty per baris: so_det (+ PO kalau per PO), server cek ulang stok grade & insert bppb
                const isPerPo = perPo(), lines = [];
                for (const r of ROWS) {
                    const q = state.qty[r.id] || 0;
                    // Retur: id carton ikut dikirim -> fg_fg_out per carton + scan carton dihapus (lihat store)
                    if (q > 0) lines.push({id_so_det: r.soDet, po: isPerPo && r.po !== "-" ? r.po : "", qty: q, ...(isRetur() ? {cartons: state.ctn[r.id] || []} : {})});
                }
                const t = totals(), btns = [$("#btnSave"), $("#btnSaveM")];
                btns.forEach(b => { b.disabled = true; b.textContent = "Menyimpan…"; });
                // Loading selama proses simpan (tidak bisa ditutup sampai selesai)
                Swal.fire({
                    title: "Menyimpan data...",
                    html: `${fmt(t.q)} pcs dari ${state.ws.length} WS`,
                    allowOutsideClick: false, allowEscapeKey: false,
                    didOpen: () => Swal.showLoading(),
                });
                jQuery.ajax({
                    url: "{{ route('pbj_out_store') }}", type: "POST",
                    data: {_token: "{{ csrf_token() }}", ...detailParams(), id_buyer: state.buyer, sent_to: state.sentTo,
                        jenis_pengeluaran: state.jenis, jenis_dokumen: state.typeDoc, invoice: state.invoice, remark: state.remark,
                        grade: state.grade, bppb_date: dateEl.value, lines},
                }).done(res => {
                    Swal.close();
                    const no = res.bppbno_int;
                    $("#bppbNo").textContent = no; $("#bppbNo").parentElement.classList.remove("auto");
                    $("#mNo").textContent = no;
                    $("#mInfo").textContent = `${fmt(Number(res.qty) || t.q)} pcs grade ${state.grade} dari ${state.ws.length} WS · dikirim ke ${state.sentToName}`;
                    $("#modal").classList.add("show");
                }).fail(xhr => {
                    Swal.close();
                    const j = xhr.responseJSON || {};
                    const msg = j.errors ? Object.values(j.errors).flat().join("<br>") : (j.message || "Gagal menyimpan data");
                    iziToast.error({title: "Gagal simpan", message: msg, position: "topCenter"});
                }).always(() => btns.forEach(b => { b.disabled = false; b.textContent = "Simpan"; }));
            }
            $("#btnSave").onclick = save; $("#btnSaveM").onclick = save;
            // Tutup modal -> detail dimuat ulang supaya Sudah Keluar & Stok Grade terbaru
            $("#mClose").onclick = () => { $("#modal").classList.remove("show"); state.qty = {}; loadDetail(); update(); };
            $("#mNew").onclick = () => { $("#modal").classList.remove("show"); reset(); };

            /* =========================================================
               RESET
               ========================================================= */
            // Kosongkan semua isian kecuali Jenis Pengeluaran & tanggal (dipakai saat ganti jenis & reset)
            function clearForm() {
                Object.assign(state, {buyer: "", buyerName: "", typeDoc: "", refBy: "po", po: [], ws: [], invoice: "", grade: "", remark: ""}); clearDetail();
                ["invoice", "remark"].forEach(id => $("#" + id).value = "");
                setSel("typeDoc", "");
                fillBuyers(); // pilihan Buyer disaring ulang sesuai jenis (buyer sudah dikosongkan)
                ++sentReq; fillSent([]); setSent(""); loadRef("");
                $$("#grade .chip.on").forEach(x => x.classList.remove("on"));
                $("#sentHint").textContent = ""; $("#docHint").textContent = "";
                $$("#pbj [data-req]").forEach(f => f.classList.remove("err"));
            }
            function reset() {
                setSel("jenis", ""); clearForm(); // jenis dikosongkan dulu supaya semua buyer muncul lagi
                $("#bppbNo").textContent = "Otomatis saat simpan"; $("#bppbNo").parentElement.classList.add("auto");
                setupRef(); renderDetail(); update(); window.scrollTo({top: 0, behavior: "smooth"});
            }
            $("#btnReset").onclick = reset;

            reset();
        })();

        // ===== Panduan: sorot elemen asli + tur langkah demi langkah (sama dengan Pemasukan Barang Jadi SO) =====
        (function() {
            const gEl = document.getElementById("gdGuide"), gBs = bootstrap.Modal.getOrCreateInstance(gEl);
            const TOUR_KEY = "pbj_out_tour_seen_{{ Auth::id() }}";
            const escH = s => String(s).replace(/[&<>"]/g, c => ({"&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;"}[c]));
            const STEPS = [
                {sel: ".pbj-head-r", sec: "gd-atas", lbl: "Tombol di kanan atas",
                    d: "<b>Panduan</b> membuka halaman bantuan ini · <b>Kembali</b> ke halaman sebelumnya."},
                {sel: '#pbj .sec[data-sec="1"]', sec: "gd-tujuan", lbl: "1. Tujuan Pengiriman",
                    d: "Mulai dari <b>Jenis Pengeluaran</b>, lalu <b>Type Document</b> (otomatis disarankan), <b>Buyer</b>, dan <b>Sent To</b>."},
                {sel: '#pbj .sec[data-sec="2"]', sec: "gd-ref", lbl: "2. Referensi Order",
                    d: "Pilih berdasarkan <b>PO</b> atau <b>WS</b>, lalu isi <b>Invoice</b> dan <b>Grade</b>. Remark opsional."},
                {sel: '#pbj .sec[data-sec="3"]', sec: "gd-detail", lbl: "3. Detail Barang Keluar",
                    d: "Isi <b>Qty BPPB</b> per baris, maksimal <b>Stok Grade</b>. Gunakan <b>Isi semua</b> / <b>Isi = Maks</b> untuk mengisi cepat. Retur ke Produksi: pilih <b>carton</b>."},
                {sel: "#pbj .doc-id", sec: "gd-bppb", lbl: "BPPB # & BPPB Date",
                    d: "Nomor BPPB dibuat otomatis saat simpan. Tanggal bisa diganti dengan klik kotaknya."},
                {sel: "#pbj .side .panel", sec: "gd-sum", lbl: "Ringkasan & Simpan",
                    d: "Pantau kolom wajib yang sudah terisi dan total qty, lalu tekan <b>Simpan</b> (<kbd>Ctrl</kbd>+<kbd>S</kbd>)."},
            ];
            let spotTok = 0, spotIdx = -1, tourFirst = false;

            function gGo(id, smooth) {
                const t = gEl.querySelector(id);
                if (t) t.scrollIntoView({behavior: smooth ? "smooth" : "auto", block: "start"});
            }

            function spotClear() {
                spotTok++;
                document.querySelectorAll(".gd-spot, .gd-spot-l, .gd-spot-cv").forEach(x => x.remove());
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
                gEl.addEventListener("shown.bs.modal", () => gGo(first || !s ? "#gd-peta" : "#" + s.sec), {once: true});
                gBs.show();
            }

            function spotGo(i) {
                if (i < 0 || i >= STEPS.length) return;
                spotClear();
                spotIdx = i;

                const s = STEPS[i], n = STEPS.length;
                const target = [...document.querySelectorAll(s.sel)].find(x => x.offsetParent !== null);
                if (!target) { spotOff(); return; }

                const tok = spotTok;
                if (document.activeElement) document.activeElement.blur();
                target.scrollIntoView({behavior: "smooth", block: "center"});

                // Tunggu scroll berhenti (posisi elemen stabil beberapa frame), baru pasang sorotan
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

                    const cv = document.createElement("div");
                    cv.className = "gd-spot-cv";
                    cv.onclick = spotOff;

                    const box = document.createElement("div");
                    box.className = "gd-spot";
                    // Elemen lebih tinggi dari layar: sorotan dibatasi ke area yang terlihat
                    const top = Math.max(8, r.top - pad), bottom = Math.min(innerHeight - 8, r.bottom + pad);
                    Object.assign(box.style, {left: r.left - pad + "px", top: top + "px", width: r.width + pad * 2 + "px", height: Math.max(0, bottom - top) + "px"});

                    const l = document.createElement("div");
                    l.className = "gd-spot-l";
                    l.innerHTML = `<div class="st"><span>Langkah ${i + 1} dari ${n}</span><span class="dots">${STEPS.map((_, k) => `<i class="${k === i ? "on" : k < i ? "done" : ""}"></i>`).join("")}</span></div>
                        <b>${escH(s.lbl)}</b><span class="d">${s.d}</span>
                        <div class="nav"><button type="button" data-nav="prev" ${i ? "" : "disabled"}>‹ Sebelumnya</button>
                            <button type="button" data-nav="next" class="pri">${i === n - 1 ? "Selesai ✓" : "Berikutnya ›"}</button></div>
                        <small><kbd>←</kbd><kbd>→</kbd> pindah langkah · <kbd>Esc</kbd>, scroll, atau klik area gelap untuk kembali ke panduan</small>`;
                    l.onclick = e => {
                        const b = e.target.closest("[data-nav]");
                        if (!b) return;
                        if (b.dataset.nav === "prev") spotGo(i - 1);
                        else if (i === n - 1) spotOff();
                        else spotGo(i + 1);
                    };

                    document.body.append(cv, box, l);

                    // Label di bawah sorotan bila muat, kalau tidak di atas, kalau tetap tidak muat di dalam bagian bawah layar
                    const lh = l.offsetHeight;
                    let ly = bottom + 16 + lh < innerHeight ? bottom + 16 : top - lh - 16;
                    if (ly < 8) ly = innerHeight - lh - 12;
                    l.style.left = Math.max(8, Math.min(innerWidth - l.offsetWidth - 8, r.left)) + "px";
                    l.style.top = ly + "px";

                    const nx = l.querySelector('[data-nav="next"]');
                    if (nx) nx.focus({preventScroll: true});

                    // Mulai dengarkan scroll user setelah sorotan tampil
                    setTimeout(() => {
                        if (tok !== spotTok || !document.querySelector(".gd-spot")) return;
                        addEventListener("scroll", spotOff, true);
                        addEventListener("resize", spotOff);
                    }, 250);
                }
            }

            document.getElementById("gdBtn").addEventListener("click", () => gBs.show());

            // Klik di dalam panduan: nomor/nav → lompat ke bagian; kotak/tombol "Tunjukkan" → sorot di halaman
            gEl.addEventListener("click", e => {
                const a = e.target.closest(".gd-map-n, .gd-nav a");
                if (a) {
                    e.preventDefault();
                    e.stopPropagation();
                    gGo(a.getAttribute("href"), true);
                    return;
                }

                const b = e.target.closest("[data-spot], [data-tour]");
                if (!b) return;

                const idx = b.dataset.tour !== undefined ? 0 : Math.max(0, STEPS.findIndex(x => x.sel === b.dataset.spot));
                gEl.addEventListener("hidden.bs.modal", () => spotGo(idx), {once: true});
                gBs.hide();
            });

            document.addEventListener("keydown", e => {
                if (spotIdx < 0) return;
                if (e.key === "Escape") { e.preventDefault(); spotOff(); return; }
                if (!document.querySelector(".gd-spot")) return;
                if (e.key === "ArrowRight") { e.preventDefault(); spotIdx === STEPS.length - 1 ? spotOff() : spotGo(spotIdx + 1); }
                else if (e.key === "ArrowLeft") { e.preventDefault(); spotGo(spotIdx - 1); }
            }, true);

            // Tur otomatis saat halaman pertama kali dibuka oleh user ini (per user per browser)
            let seen = false;
            try { seen = localStorage.getItem(TOUR_KEY) === "1"; } catch (e) { seen = true; }
            if (!seen) {
                setTimeout(() => {
                    if (spotIdx < 0 && !document.querySelector(".modal.show")) {
                        tourFirst = true;
                        spotGo(0);
                    }
                }, 600);
            }
        })();
    </script>
@endsection
