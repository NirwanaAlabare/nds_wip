@extends('layouts.index')

@section('custom-link')
    <link rel="stylesheet" href="{{ asset('plugins/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css') }}">
    <style type="text/css">
        /* ================= Hero & langkah ================= */
        .oc-hero {
            background: linear-gradient(135deg, var(--sb-color) 0%, #12407a 60%, var(--sb-secondary-color) 140%);
            color: #fff;
            border-radius: var(--radius-xl, 16px);
            padding: 1.1rem 1.25rem 1rem;
            margin-bottom: 1rem;
            box-shadow: 0 8px 24px rgba(8, 33, 73, .18);
            position: relative;
            overflow: hidden;
        }

        .oc-hero::after {
            content: '';
            position: absolute;
            right: -40px;
            top: -40px;
            width: 180px;
            height: 180px;
            border-radius: 50%;
            background: rgba(255, 255, 255, .06);
        }

        .oc-hero h4 {
            font-weight: 700;
            margin: 0;
        }

        .oc-hero .oc-meta {
            font-size: 13px;
            opacity: .85;
        }

        .oc-chip {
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

        .oc-chip.open {
            background: rgba(18, 190, 96, .22);
            border-color: rgba(18, 190, 96, .5);
        }

        .oc-chip.closed {
            background: rgba(250, 68, 86, .22);
            border-color: rgba(250, 68, 86, .5);
        }

        .oc-hero .btn-light {
            background: rgba(255, 255, 255, .15);
            border-color: rgba(255, 255, 255, .3);
            color: #fff;
        }

        .oc-hero .btn-light:hover {
            background: rgba(255, 255, 255, .28);
        }

        .oc-steps {
            display: flex;
            align-items: center;
            margin-top: 1rem;
            position: relative;
            z-index: 1;
        }

        .oc-step {
            display: flex;
            align-items: center;
            gap: .5rem;
            font-size: 13px;
            font-weight: 600;
            opacity: .55;
            transition: opacity .3s;
            white-space: nowrap;
        }

        .oc-step .oc-dot {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid rgba(255, 255, 255, .6);
            font-size: 13px;
            transition: all .3s;
        }

        .oc-step.active {
            opacity: 1;
        }

        .oc-step.active .oc-dot {
            background: #fff;
            color: var(--sb-color);
            border-color: #fff;
            box-shadow: 0 0 0 5px rgba(255, 255, 255, .18);
            animation: oc-pulse 1.6s infinite;
        }

        .oc-step.done {
            opacity: 1;
        }

        .oc-step.done .oc-dot {
            background: var(--rft-color);
            border-color: var(--rft-color);
            color: #fff;
        }

        .oc-line {
            flex: 1;
            height: 2px;
            margin: 0 .6rem;
            background: rgba(255, 255, 255, .25);
            border-radius: 2px;
            position: relative;
            overflow: hidden;
        }

        .oc-line::after {
            content: '';
            position: absolute;
            inset: 0;
            width: 0;
            background: var(--rft-color);
            transition: width .4s;
        }

        .oc-line.done::after {
            width: 100%;
        }

        /* ================= Ringkasan ================= */
        .oc-stat {
            background: #fff;
            border-radius: var(--radius-lg, 12px);
            padding: .85rem 1rem;
            display: flex;
            align-items: center;
            gap: .8rem;
            height: 100%;
            box-shadow: 0 2px 10px rgba(8, 33, 73, .06);
        }

        .oc-stat-icon {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            flex: 0 0 auto;
        }

        .oc-stat small {
            color: #6c757d;
            display: block;
            font-size: 12px;
        }

        .oc-stat b {
            font-size: 22px;
            line-height: 1.1;
            display: inline-block;
        }

        .oc-stat b.bump {
            animation: oc-bump .45s ease;
        }

        .ic-blue { background: #e8f1ff; color: #2c6cdf; }
        .ic-teal { background: #e3f4f3; color: var(--sb-secondary-color); }
        .ic-green { background: #e7f6ec; color: #1f8f4d; }
        .ic-red { background: #fdeaea; color: #d33141; }

        /* ================= Panel scan ================= */
        .oc-card {
            background: #fff;
            border-radius: var(--radius-lg, 12px);
            box-shadow: 0 2px 12px rgba(8, 33, 73, .07);
            margin-bottom: 1rem;
            overflow: hidden;
        }

        .oc-card-head {
            flex-wrap: wrap;
            padding: .75rem 1rem;
            border-bottom: 1px solid #eef1f6;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: .5rem;
            font-weight: 700;
            color: var(--sb-color);
        }

        .oc-card-body {
            padding: 1rem;
        }

        .oc-mode .btn {
            padding: .35rem .7rem;
        }

        .oc-carton-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: .5rem;
            margin-bottom: .5rem;
        }

        .oc-scan-label {
            font-size: 13px;
            font-weight: 700;
            color: var(--sb-color);
            margin-bottom: .35rem;
            display: flex;
            align-items: center;
            gap: .4rem;
        }

        .oc-scan-box {
            display: flex;
            align-items: center;
            border: 2px dashed #b9c7dd;
            border-radius: 14px;
            padding: .35rem .35rem .35rem .9rem;
            background: #f7faff;
            transition: border-color .25s, background .25s, box-shadow .25s;
        }

        .oc-scan-box:focus-within {
            border-style: solid;
            border-color: #2c6cdf;
            background: #fff;
            box-shadow: 0 0 0 4px rgba(44, 108, 223, .12);
        }

        .oc-scan-box i.lead-icon {
            color: #7d8fb0;
            font-size: 20px;
        }

        .oc-scan-box input {
            border: 0 !important;
            box-shadow: none !important;
            background: transparent;
            font-size: 18px;
            font-weight: 700;
            letter-spacing: .5px;
            flex: 1;
            min-width: 0;
            padding: .5rem .6rem;
            outline: none;
        }

        .oc-scan-box .btn {
            border-radius: 10px;
            padding: .5rem 1rem;
            font-weight: 600;
        }

        .oc-scan-box.ok {
            animation: oc-flash-ok .7s ease;
        }

        .oc-scan-box.err {
            animation: oc-shake .45s ease, oc-flash-err .7s ease;
        }

        .oc-pallet {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .75rem;
            background: linear-gradient(90deg, #e7f6ec, #f4fbf6);
            border: 1px solid #c7ecd3;
            border-radius: 14px;
            padding: .6rem .8rem;
            margin-bottom: 1rem;
            animation: oc-in .35s ease;
        }

        .oc-pallet .oc-pallet-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: #1f8f4d;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
        }

        .oc-pallet b {
            font-size: 20px;
            color: #1f6f3f;
        }

        /* Kartu scan boleh meluap supaya daftar rekomendasi pallet tidak terpotong */
        .oc-card.oc-card-scan {
            overflow: visible;
            position: relative;
            z-index: 5;
        }

        /* Rekomendasi No. Pallet */
        .oc-suggest {
            position: absolute;
            left: 0;
            right: 0;
            top: calc(100% + 6px);
            z-index: 30;
            background: #fff;
            border: 1px solid #dfe6f1;
            border-radius: 12px;
            box-shadow: 0 10px 28px rgba(8, 33, 73, .14);
            max-height: 280px;
            overflow-y: auto;
            padding: .35rem;
            animation: oc-in .18s ease;
        }

        .oc-suggest-item {
            display: flex;
            align-items: center;
            gap: .6rem;
            padding: .5rem .65rem;
            border-radius: 8px;
            cursor: pointer;
            font-size: 15px;
            color: #35405a;
        }

        .oc-suggest-item i {
            color: #9aa7bd;
        }

        .oc-suggest-item b {
            color: var(--sb-color);
            background: #fff3c4;
            border-radius: 3px;
            padding: 0 1px;
        }

        .oc-suggest-item:hover,
        .oc-suggest-item.active {
            background: #eef4ff;
        }

        .oc-suggest-item.active {
            box-shadow: inset 3px 0 0 #2c6cdf;
        }

        .oc-suggest-item .oc-suggest-zone {
            margin-left: auto;
            font-size: 11px;
            color: #98a2b3;
        }

        .oc-suggest-empty {
            padding: .6rem .7rem;
            font-size: 13px;
            color: #98a2b3;
        }

        .oc-hint {
            font-size: 12px;
            color: #7d8597;
            margin-top: .4rem;
        }

        .oc-hint kbd {
            background: #eef1f6;
            color: #35405a;
            border: 1px solid #d6dce8;
            font-size: 11px;
            padding: .05rem .35rem;
        }

        #reader {
            width: 100%;
            max-width: 420px;
            border-radius: 12px;
            overflow: hidden;
        }

        /* ================= Isi carton ================= */
        #cardHasil {
            animation: oc-in .35s ease;
            border: 2px solid #cfe0ff;
        }

        .oc-carton-no {
            font-size: 20px;
            font-weight: 800;
            color: var(--sb-color);
        }

        .oc-mini {
            background: #f7f9fc;
            border-radius: 10px;
            padding: .5rem .7rem;
            height: 100%;
        }

        .oc-mini small {
            color: #6c757d;
            display: block;
            font-size: 11px;
        }

        .oc-mini b {
            font-size: 16px;
        }

        /* Tabel isi carton: ringkas, header tetap, scroll di dalam tabel saja */
        .oc-tbl-wrap {
            max-height: 52vh;
            overflow: auto;
            border: 1px solid #e6ebf3;
            border-radius: 10px;
        }

        .oc-tbl {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            font-size: 13px;
        }

        .oc-tbl thead th {
            position: sticky;
            top: 0;
            z-index: 2;
            background: var(--sb-color);
            color: #fff;
            font-weight: 600;
            font-size: 12px;
            padding: .45rem .5rem;
            white-space: nowrap;
        }

        .oc-tbl tbody td {
            padding: .3rem .5rem;
            border-bottom: 1px solid #eef1f6;
            vertical-align: middle;
        }

        .oc-tbl tbody tr:nth-child(even) td {
            background: #fafbfd;
        }

        .oc-tbl tbody tr:hover td {
            background: #f1f6ff;
        }

        .oc-tbl tbody tr.row-selisih td {
            background: #fff1f1;
        }

        .oc-clip {
            max-width: 160px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .oc-size {
            display: inline-block;
            min-width: 30px;
            padding: .1rem .35rem;
            border-radius: 6px;
            background: #eef3fb;
            color: var(--sb-color);
            font-weight: 800;
            font-size: 12px;
        }

        .oc-badge-buyer {
            background: #e3f4f3;
            color: var(--sb-secondary-color);
        }

        /* Qty fisik: tombol − angka + (seperti Sewing In) */
        .oc-stepper {
            display: inline-flex;
            align-items: stretch;
            border: 1.5px solid #ced4da;
            border-radius: 8px;
            background: #fff;
            overflow: hidden;
            vertical-align: middle;
            transition: border-color .2s, box-shadow .2s;
        }

        .oc-stepper:focus-within {
            border-color: #2c6cdf;
            box-shadow: 0 0 0 .15rem rgba(44, 108, 223, .2);
        }

        .oc-qbtn {
            width: 34px;
            border: none;
            background: transparent;
            color: var(--sb-color);
            font-size: 12px;
            touch-action: manipulation;
            -webkit-tap-highlight-color: transparent;
        }

        .oc-qbtn:hover {
            background: #f1f5fb;
        }

        .oc-qbtn:active {
            background: #e3eaf5;
        }

        .oc-qbtn:disabled {
            color: #cbd5e1;
            background: transparent;
        }

        .qty-fisik {
            width: 58px;
            height: 34px;
            text-align: center;
            font-weight: 700;
            font-size: 15px;
            border: none;
            border-left: 1px solid #e6ebf3;
            border-right: 1px solid #e6ebf3;
            border-radius: 0;
            padding: 0 .25rem;
            background: #fff;
            font-variant-numeric: tabular-nums;
            -moz-appearance: textfield;
        }

        .qty-fisik::-webkit-outer-spin-button,
        .qty-fisik::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }

        .qty-fisik:focus {
            outline: none;
            background: #f4f8ff;
        }

        /* Di tablet angka hanya bisa diketuk (buka numpad), keyboard tablet tidak muncul */
        .qty-fisik[readonly] {
            cursor: pointer;
            caret-color: transparent;
        }

        .row-selisih .oc-stepper {
            border-color: #e57373;
        }

        .row-selisih .qty-fisik {
            color: #c0392b;
            background: #fff5f5;
        }

        .oc-bump {
            animation: oc-bump .3s ease;
        }

        @keyframes oc-bump {
            40% {
                transform: scale(1.18);
            }
        }

        /* Layar sentuh (termasuk tablet yang melapor sebagai mouse): tombol seukuran jari */
        @media (any-pointer: coarse) {
            .oc-qbtn {
                width: 42px;
                font-size: 14px;
            }

            .qty-fisik {
                height: 42px;
                font-size: 17px;
            }
        }

        /* Numpad (layar sentuh) */
        .oc-numpad-backdrop {
            position: fixed;
            inset: 0;
            z-index: 1060;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
            background: rgba(8, 33, 73, .45);
        }

        .oc-numpad {
            width: 100%;
            max-width: 340px;
            padding: 1rem;
            border-radius: 16px;
            background: #fff;
            box-shadow: 0 20px 40px rgba(8, 33, 73, .25);
            animation: oc-numpad-in .18s ease-out;
        }

        @keyframes oc-numpad-in {
            from {
                transform: translateY(12px) scale(.97);
                opacity: 0;
            }
        }

        .oc-numpad-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: .5rem;
            font-size: 12px;
            color: #6c7a91;
        }

        .oc-numpad-head small {
            display: block;
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #9aa8bd;
        }

        .oc-numpad-head b {
            color: var(--sb-color);
        }

        .oc-numpad-display {
            margin-top: .75rem;
            padding: .45rem .75rem;
            border: 2px solid var(--rft-color, #0aac23);
            border-radius: 12px;
            text-align: right;
            font-size: 2rem;
            font-weight: 800;
            color: #1f2937;
            font-variant-numeric: tabular-nums;
        }

        .oc-numpad-display.is-selisih {
            border-color: #e57373;
            color: #c0392b;
        }

        .oc-numpad-hint {
            min-height: 1.2rem;
            margin: .3rem 0 .6rem;
            font-size: 12px;
            font-weight: 600;
            text-align: right;
            color: #1f8f4d;
        }

        .oc-numpad-hint.is-selisih {
            color: #c0392b;
        }

        .oc-numpad-keys {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: .5rem;
        }

        .oc-numpad-keys button {
            height: 56px;
            border: 1px solid #e3e8f0;
            border-radius: 12px;
            background: #fff;
            font-size: 1.35rem;
            font-weight: 600;
            color: #1f2937;
            touch-action: manipulation;
            -webkit-tap-highlight-color: transparent;
        }

        .oc-numpad-keys button:active {
            background: #eef3fb;
        }

        .oc-numpad-keys button.is-muted {
            background: #f7f9fc;
            font-size: .9rem;
            color: #6c7a91;
        }

        .oc-numpad-actions {
            display: flex;
            gap: .5rem;
            margin-top: .75rem;
        }

        .oc-numpad-actions .btn {
            height: 48px;
            border-radius: 12px;
            font-weight: 700;
        }

        .oc-diff {
            font-size: 12px;
            font-weight: 700;
            color: #c0392b;
        }

        /* Item tambahan manual (tidak ada di sistem) */
        .oc-badge-tambah {
            background: #e8efff;
            color: #2a5ec9;
            font-size: 10px;
            vertical-align: middle;
            margin-left: .25rem;
        }

        .oc-tbl tbody tr.oc-item-tambah td {
            background: #f5f8ff;
        }

        .oc-row-baru td {
            animation: oc-row-baru 1.4s ease;
        }

        @keyframes oc-row-baru {
            0%, 30% {
                background: #d9f2df;
            }
        }

        .oc-btn-tambah {
            border-style: dashed;
            font-weight: 600;
        }

        .oc-tambah-preview {
            padding: .6rem .75rem;
            border-radius: 10px;
            font-size: 13px;
            background: #eef6ff;
            color: #1e3a8a;
            border: 1px solid #d6e6ff;
        }

        .oc-tambah-preview.ada {
            background: #fff7e6;
            color: #8a5a00;
            border-color: #ffe2a8;
        }

        /* ================= Sudah diopname ================= */
        .oc-done-list {
            position: relative;
            max-height: 68vh;
            overflow-y: auto;
            padding: .75rem;
        }

        .oc-done {
            position: relative;
            background: #fff;
            border-radius: 14px;
            border: 1px solid #e9eef5;
            margin-bottom: .6rem;
            overflow: hidden;
            cursor: pointer;
            transition: background .2s, box-shadow .2s, transform .15s;
        }

        /* Garis status di kiri */
        .oc-done::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 4px;
            background: var(--rft-color);
        }

        .oc-done.beda::before {
            background: var(--reject-color);
        }

        .oc-done:hover {
            box-shadow: 0 6px 18px rgba(8, 33, 73, .09);
            transform: translateY(-1px);
        }

        .oc-done:active {
            transform: none;
        }

        .oc-done.baru {
            animation: oc-new 1.6s ease;
        }

        .oc-done-top {
            display: flex;
            align-items: center;
            gap: .7rem;
            padding: .65rem .75rem .55rem 1rem;
        }

        .oc-done-icon {
            width: 38px;
            height: 38px;
            flex-shrink: 0;
            border-radius: 10px;
            display: grid;
            place-items: center;
            background: #e7f6ec;
            color: #1f8f4d;
            font-size: 16px;
        }

        .oc-done.beda .oc-done-icon {
            background: #fdeaea;
            color: #c0392b;
        }

        .oc-done-main {
            flex: 1;
            min-width: 0;
        }

        .oc-done-main .no {
            font-size: 17px;
            font-weight: 800;
            color: var(--sb-color);
            line-height: 1.15;
            letter-spacing: .01em;
        }

        .oc-done-tags {
            display: flex;
            flex-wrap: wrap;
            gap: .3rem;
            margin-top: .3rem;
        }

        .oc-tag {
            display: inline-flex;
            align-items: center;
            gap: .3rem;
            padding: .1rem .5rem;
            border-radius: 999px;
            background: #f1f4f9;
            color: #4b5770;
            font-size: 11px;
            font-weight: 600;
            white-space: nowrap;
        }

        .oc-tag.pindah {
            background: #fff4dd;
            color: #a86500;
        }

        .oc-done-qty {
            text-align: right;
            white-space: nowrap;
        }

        .oc-done-qty .angka {
            font-size: 18px;
            font-weight: 800;
            color: #1f2937;
            line-height: 1.1;
        }

        .oc-done-qty .angka span {
            font-size: 12px;
            font-weight: 600;
            color: #98a2b3;
        }

        .oc-done-qty .badge {
            margin-top: .2rem;
            font-size: 11px;
        }

        /* Siapa yang menginput: dibuat jelas */
        .oc-done-foot {
            display: flex;
            align-items: center;
            gap: .55rem;
            padding: .45rem .5rem .45rem 1rem;
            background: #f8fafd;
            border-top: 1px dashed #e3e9f2;
        }

        .oc-avatar {
            width: 28px;
            height: 28px;
            flex-shrink: 0;
            border-radius: 50%;
            display: grid;
            place-items: center;
            color: #fff;
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            box-shadow: 0 0 0 2px #fff, 0 1px 4px rgba(8, 33, 73, .2);
        }

        .oc-user {
            flex: 1;
            min-width: 0;
            line-height: 1.15;
        }

        .oc-user small {
            display: block;
            font-size: 10px;
            color: #98a2b3;
        }

        .oc-user b {
            display: block;
            font-size: 13px;
            color: var(--sb-color);
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .oc-when {
            text-align: right;
            font-size: 11px;
            color: #7d8597;
            line-height: 1.15;
            white-space: nowrap;
        }

        .oc-when b {
            display: block;
            font-size: 12.5px;
            color: #344054;
        }

        .oc-done .btn-hapus {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            display: grid;
            place-items: center;
            padding: 0;
            color: #c0392b;
            text-decoration: none;
        }

        .oc-done .btn-hapus:hover {
            background: #fdeaea;
        }

        /* Modal detail carton */
        .oc-det-sum {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: .5rem;
            margin-bottom: .75rem;
        }

        .oc-det-sum>div {
            background: #f6f8fc;
            border-radius: 10px;
            padding: .45rem .6rem;
        }

        .oc-det-sum small {
            display: block;
            font-size: 11px;
            color: #6c7a91;
        }

        .oc-det-sum b {
            font-size: 16px;
        }

        .oc-det-who {
            display: flex;
            align-items: center;
            gap: .6rem;
            padding: .55rem .7rem;
            border-radius: 12px;
            background: #f8fafd;
            border: 1px solid #eef1f6;
            margin-bottom: .75rem;
        }

        @media (max-width: 575.98px) {
            .oc-det-sum {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        .oc-badge-ok {
            background: #e7f6ec;
            color: #1f8f4d;
        }

        .oc-badge-diff {
            background: #fdeaea;
            color: #c0392b;
        }

        .oc-filter .btn {
            font-size: 12px;
            padding: .2rem .6rem;
        }

        .oc-empty {
            text-align: center;
            color: #98a2b3;
            padding: 2rem 1rem;
        }

        .oc-empty i {
            font-size: 34px;
            display: block;
            margin-bottom: .5rem;
            opacity: .6;
        }

        /* ================= Animasi =================
           Sengaja tidak dibungkus prefers-reduced-motion: PC kantor animation effects-nya mati */
        @keyframes oc-pulse {
            0%, 100% { box-shadow: 0 0 0 4px rgba(255, 255, 255, .18); }
            50% { box-shadow: 0 0 0 9px rgba(255, 255, 255, .05); }
        }

        @keyframes oc-bump {
            0% { transform: scale(1); }
            40% { transform: scale(1.18); color: #2c6cdf; }
            100% { transform: scale(1); }
        }

        /* ================= Tur panduan ================= */
        .oc-tour-block {
            position: fixed;
            inset: 0;
            z-index: 1079;
        }

        .oc-tour-spot {
            position: fixed;
            z-index: 1080;
            border-radius: 12px;
            box-shadow: 0 0 0 3px rgba(52, 211, 153, .95), 0 0 0 9999px rgba(8, 20, 45, .62);
            pointer-events: none;
            transition: top .35s ease, left .35s ease, width .35s ease, height .35s ease;
        }

        .oc-tour-spot::after {
            content: "";
            position: absolute;
            inset: -3px;
            border-radius: 14px;
            animation: oc-tour-ring 1.6s ease-out infinite;
        }

        .oc-tour-pop {
            position: fixed;
            z-index: 1081;
            width: min(370px, calc(100vw - 24px));
            padding: 1rem 1rem .85rem;
            border-radius: 14px;
            background: #fff;
            box-shadow: 0 20px 45px rgba(8, 20, 45, .35);
            transition: top .35s ease, left .35s ease;
        }

        .oc-tour-pop.is-anim .oc-tour-body {
            animation: oc-in .3s ease both;
        }

        .oc-tour-head {
            display: flex;
            align-items: flex-start;
            gap: .7rem;
        }

        .oc-tour-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: linear-gradient(140deg, var(--sb-color), #12407a);
            color: #fff;
        }

        .oc-tour-head small {
            font-size: .66rem;
            font-weight: 600;
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #98a2b3;
        }

        .oc-tour-head h6 {
            margin: 0;
            font-weight: 700;
            color: var(--sb-color);
        }

        .oc-tour-close {
            margin-left: auto;
            width: 30px;
            height: 30px;
            border: none;
            border-radius: 8px;
            background: transparent;
            color: #98a2b3;
        }

        .oc-tour-close:hover {
            background: #eef1f6;
            color: #35405a;
        }

        .oc-tour-text {
            margin-top: .65rem;
            font-size: .86rem;
            line-height: 1.55;
            color: #35405a;
        }

        .oc-tour-text kbd {
            background: #eef1f6;
            color: #35405a;
            border: 1px solid #d6dce8;
            font-size: .72rem;
            padding: .05rem .35rem;
        }

        .oc-tour-demo {
            display: inline-block;
            margin-top: .5rem;
            padding: .1rem .5rem;
            border-radius: 6px;
            background: #fff4dd;
            color: #a36200;
            font-size: .7rem;
            font-weight: 600;
        }

        .oc-tour-foot {
            display: flex;
            align-items: center;
            gap: .4rem;
            margin-top: .9rem;
        }

        .oc-tour-dots {
            display: flex;
            gap: 4px;
            margin-right: auto;
            flex-wrap: wrap;
        }

        .oc-tour-dots span {
            width: 6px;
            height: 6px;
            border-radius: 99px;
            background: #d6dce8;
            transition: all .3s ease;
        }

        .oc-tour-dots span.is-active {
            width: 18px;
            background: var(--rft-color);
        }

        .oc-tour-foot .btn {
            height: 36px;
            padding: 0 .9rem;
            font-weight: 600;
            font-size: .85rem;
        }

        @keyframes oc-tour-ring {
            0% { box-shadow: 0 0 0 0 rgba(52, 211, 153, .7); }
            100% { box-shadow: 0 0 0 12px rgba(52, 211, 153, 0); }
        }

        @keyframes oc-in {
            from { opacity: 0; transform: translateY(8px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes oc-new {
            0% { background: #dff5e7; transform: scale(.98); }
            100% { background: transparent; transform: scale(1); }
        }

        @keyframes oc-flash-ok {
            0% { border-color: var(--rft-color); background: #e7f6ec; }
            100% { }
        }

        @keyframes oc-flash-err {
            0% { border-color: var(--reject-color); background: #fdeaea; }
            100% { }
        }

        @keyframes oc-shake {
            0%, 100% { transform: translateX(0); }
            20% { transform: translateX(-6px); }
            40% { transform: translateX(6px); }
            60% { transform: translateX(-4px); }
            80% { transform: translateX(4px); }
        }

        .oc-sub {
            font-size: 11px;
            color: #6c757d;
            line-height: 1.25;
            word-break: break-word;
        }

        .oc-tbl td:nth-child(2) .oc-sub {
            max-width: 160px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* Tablet: kolom teks dipersempit supaya tabel muat tanpa geser ke samping */
        @media (max-width: 1199.98px) {
            .oc-clip {
                max-width: 120px;
            }
        }

        @media (max-width: 991.98px) {

            .oc-done-list {
                max-height: none;
            }
        }

        /* HP */
        @media (max-width: 767.98px) {
            .oc-hero {
                padding: .9rem 1rem;
                border-radius: 12px;
            }

            .oc-hero h4 {
                font-size: 18px;
            }

            .oc-card-body {
                padding: .75rem;
            }

            .oc-tbl-wrap {
                max-height: 58vh;
            }

            .oc-tbl tbody td {
                padding: .4rem .4rem;
            }

            .oc-tbl thead th {
                padding: .45rem .4rem;
            }

            /* 16px menahan iOS me-zoom halaman saat input di-tap */
            .qty-fisik,
            #cariDone {
                font-size: 16px;
            }

            .oc-tbl td:nth-child(2) .oc-sub {
                max-width: 150px;
            }

            .oc-actions .btn {
                flex: 1;
                padding-top: .6rem;
                padding-bottom: .6rem;
            }

            .oc-carton-no {
                font-size: 18px;
            }
        }

        @media (max-width: 575.98px) {
            .oc-step .oc-label {
                display: none;
            }

            .oc-stat {
                padding: .65rem .7rem;
                gap: .55rem;
            }

            .oc-stat-icon {
                width: 34px;
                height: 34px;
                font-size: 15px;
                border-radius: 10px;
            }

            .oc-stat b {
                font-size: 18px;
            }

            .oc-scan-box input {
                font-size: 16px;
            }

            .oc-scan-box .btn {
                padding: .5rem .75rem;
            }

            .oc-done-qty {
                font-size: 11px;
            }

            /* HP kecil: stepper dipersempit supaya tabel tidak geser ke samping */
            .oc-qbtn {
                width: 34px;
            }

            .qty-fisik {
                width: 46px;
            }

            .oc-tbl td:nth-child(2) .oc-sub {
                max-width: 110px;
            }
        }
    </style>
@endsection

@section('content')
    @php $isOpen = $header->status === 'OPEN'; @endphp

    <!-- Hero: identitas sesi + penunjuk langkah -->
    <div class="oc-hero">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 position-relative" style="z-index:1">
            <div>
                <h4><i class="fas fa-boxes"></i> Opname per Carton</h4>
                <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                    <span class="oc-chip"><i class="fas fa-hashtag"></i> {{ $header->no_opname_carton }}</span>
                    @php
                    $tglAwalTs = strtotime($header->tgl_awal);
                    $tglAkhirTs = strtotime($header->tgl_akhir);
                    $jmlHari = intdiv($tglAkhirTs - $tglAwalTs, 86400) + 1;
                    $hariKe = intdiv(strtotime(date('Y-m-d')) - $tglAwalTs, 86400) + 1;
                @endphp
                <span class="oc-chip" title="Periode opname">
                    <i class="far fa-calendar"></i>
                    {{ date('d-m-Y', $tglAwalTs) }}@if ($tglAkhirTs !== $tglAwalTs) &ndash; {{ date('d-m-Y', $tglAkhirTs) }}@endif
                    &middot; {{ $jmlHari }} hari
                </span>
                @if ($hariKe >= 1 && $hariKe <= $jmlHari)
                    <span class="oc-chip"><i class="far fa-clock"></i> Hari ke-{{ $hariKe }} dari {{ $jmlHari }}</span>
                @endif
                    <span class="oc-chip"><i class="fas fa-link"></i> Acuan {{ $header->ref_no_opname }}</span>
                    <span class="oc-chip {{ $isOpen ? 'open' : 'closed' }}">
                        <i class="fas fa-circle" style="font-size:7px"></i> {{ $header->status }}
                    </span>
                </div>
                @if ($header->ket)
                    <div class="oc-meta mt-2">{{ $header->ket }}</div>
                @endif
            </div>
            <div class="d-flex flex-wrap gap-2" id="heroActions">
                @if ($isOpen)
                    <button type="button" class="btn btn-light btn-sm" id="btnPanduan" onclick="startTour()" title="Panduan">
                        <i class="fas fa-question-circle fa-sm"></i> Panduan
                    </button>
                @endif
                <a href="{{ route('opname-carton-fg-stock') }}" class="btn btn-light btn-sm">
                    <i class="fas fa-arrow-left fa-sm"></i> Kembali
                </a>
                <a href="{{ route('dashboard-opname-carton-fg-stock') }}?no_opname_carton={{ urlencode($header->no_opname_carton) }}"
                    target="_blank" class="btn btn-light btn-sm">
                    <i class="fas fa-chart-pie fa-sm"></i> Dashboard
                </a>
                @if ($isOpen)
                    <button type="button" class="btn btn-success btn-sm" onclick="selesaiOpname()">
                        <i class="fas fa-flag-checkered fa-sm"></i> Selesai
                    </button>
                @endif
            </div>
        </div>

        @if ($isOpen)
            <div class="oc-steps">
                <div class="oc-step active" id="step1">
                    <span class="oc-dot"><i class="fas fa-pallet"></i></span><span class="oc-label">Scan Pallet</span>
                </div>
                <div class="oc-line" id="line1"></div>
                <div class="oc-step" id="step2">
                    <span class="oc-dot"><i class="fas fa-box"></i></span><span class="oc-label">Scan Carton</span>
                </div>
                <div class="oc-line" id="line2"></div>
                <div class="oc-step" id="step3">
                    <span class="oc-dot"><i class="fas fa-save"></i></span><span class="oc-label">Cek & Simpan</span>
                </div>
            </div>
        @endif
    </div>

    <!-- Ringkasan sesi -->
    <div class="row g-3 mb-3" id="statRow">
        <div class="col-6 col-lg-3">
            <div class="oc-stat">
                <div class="oc-stat-icon ic-blue"><i class="fas fa-box"></i></div>
                <div><small>Carton Diopname</small><b id="statCarton">0</b></div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="oc-stat">
                <div class="oc-stat-icon ic-teal"><i class="fas fa-database"></i></div>
                <div><small>Qty Sistem</small><b id="statSistem">0</b></div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="oc-stat">
                <div class="oc-stat-icon ic-green"><i class="fas fa-hand-holding"></i></div>
                <div><small>Qty Fisik</small><b id="statFisik">0</b></div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="oc-stat">
                <div class="oc-stat-icon ic-red"><i class="fas fa-exclamation-triangle"></i></div>
                <div><small>Carton Selisih</small><b id="statSelisih">0</b></div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        @if ($isOpen)
            <div class="col-lg-7">
                <!-- Panel scan -->
                <div class="oc-card oc-card-scan">
                    <div class="oc-card-head">
                        <span><i class="fas fa-barcode"></i> Scan</span>
                    </div>
                    <div class="oc-card-body">
                        <!-- Pallet yang sedang aktif -->
                        <div id="palletAktifWrap" class="oc-pallet d-none">
                            <div class="d-flex align-items-center gap-2">
                                <div class="oc-pallet-icon"><i class="fas fa-pallet"></i></div>
                                <div>
                                    <small class="text-muted d-block" style="font-size:11px">Pallet aktif</small>
                                    <b id="palletAktif">-</b>
                                </div>
                            </div>
                            <button type="button" class="btn btn-outline-success btn-sm" onclick="gantiPallet()">
                                <i class="fas fa-exchange-alt fa-sm"></i> Ganti
                            </button>
                        </div>

                        <!-- Langkah 1 -->
                        <div id="stepPallet">
                            <div class="oc-scan-label"><i class="fas fa-pallet"></i> No. Pallet</div>
                            <div class="position-relative">
                                <div class="oc-scan-box" id="boxPallet">
                                    <i class="fas fa-qrcode lead-icon"></i>
                                    <input type="text" id="txtPallet" autocomplete="off" enterkeyhint="go"
                                        placeholder="Scan / ketik No. Pallet..." autofocus role="combobox"
                                        aria-autocomplete="list" aria-controls="sugPallet" aria-expanded="false">
                                    <button class="btn btn-primary" type="button" id="btnPallet">
                                        <i class="fas fa-arrow-right"></i>
                                    </button>
                                </div>
                                <div class="oc-suggest d-none" id="sugPallet" role="listbox"></div>
                            </div>
                            <div class="oc-hint">Ketik sebagian nomor untuk melihat rekomendasi. Scan pallet sekali, semua carton berikutnya masuk ke pallet ini.</div>
                        </div>

                        <!-- Langkah 2 -->
                        <div id="stepCarton" class="d-none">
                            <div class="oc-carton-head">
                                <div class="oc-scan-label mb-0"><i class="fas fa-box"></i> Scan No. Carton</div>
                                <div class="btn-group btn-group-sm oc-mode" role="group">
                                    <input type="radio" class="btn-check" name="modeInput" id="modeManual" value="manual"
                                        autocomplete="off" checked>
                                    <label class="btn btn-outline-primary" for="modeManual">
                                        <i class="fas fa-keyboard"></i> Scanner
                                    </label>
                                    <input type="radio" class="btn-check" name="modeInput" id="modeKamera" value="kamera"
                                        autocomplete="off">
                                    <label class="btn btn-outline-primary" for="modeKamera">
                                        <i class="fas fa-camera"></i> Kamera
                                    </label>
                                </div>
                            </div>

                            <div id="panelManual">
                                <div class="oc-scan-box" id="boxCarton">
                                    <i class="fas fa-qrcode lead-icon"></i>
                                    <input type="text" id="txtCarton" autocomplete="off" enterkeyhint="go"
                                        placeholder="Scan No. Carton...">
                                    <button class="btn btn-primary" type="button" id="btnCarton">
                                        <i class="fas fa-search"></i> Cek
                                    </button>
                                </div>
                                <div class="oc-hint">
                                    Isi carton muncul &rarr; ubah qty yang beda &rarr; tekan <kbd>Enter</kbd> (input kosong) untuk simpan.
                                </div>
                            </div>

                            <div id="panelKamera" class="d-none">
                                <div id="cameraWarning" class="alert alert-warning py-2 d-none">
                                    <small></small>
                                </div>
                                <div id="reader" class="mx-auto"></div>
                                <div class="text-center mt-2">
                                    <small class="text-muted" id="cameraStatus">Mengaktifkan kamera...</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Isi carton hasil scan -->
                <div class="oc-card d-none" id="cardHasil">
                    <div class="oc-card-head">
                        <span><i class="fas fa-box-open"></i> Isi Carton <span class="oc-carton-no ms-1" id="hasilNoCarton"></span></span>
                        <span class="d-flex gap-1 flex-wrap justify-content-end">
                            <span class="badge oc-badge-buyer d-none" id="hasilBuyer"></span>
                            <span class="badge bg-light text-dark" id="hasilJmlItem"></span>
                        </span>
                    </div>
                    <div class="oc-card-body">
                        <div class="row g-2 mb-3">
                            <div class="col-6 col-md-3">
                                <div class="oc-mini"><small>Pallet Sistem</small><b id="infoPalletSistem">-</b></div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="oc-mini"><small>Pallet Scan</small><b id="infoPalletScan">-</b></div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="oc-mini"><small>Qty Sistem</small><b id="infoQtySistem">0</b></div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="oc-mini"><small>Qty Fisik</small><b id="infoQtyFisik" class="text-primary">0</b></div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                            <small class="text-muted"><i class="fas fa-info-circle"></i> Ada barang di carton yang tidak tercatat di sistem? Tambahkan manual.</small>
                            <button type="button" class="btn btn-outline-primary btn-sm oc-btn-tambah" id="btnTambahItem" onclick="bukaTambahItem()">
                                <i class="fas fa-plus"></i> Tambah Item
                            </button>
                        </div>

                        <div class="oc-tbl-wrap">
                            <table class="oc-tbl" id="tabelIsi">
                                <thead>
                                    <tr>
                                        <th class="d-none d-xl-table-cell" style="width:36px">#</th>
                                        <th>WS</th>
                                        <th class="d-none d-xl-table-cell">Style</th>
                                        <th class="d-none d-md-table-cell">Color</th>
                                        <th class="text-center">Size</th>
                                        <th class="text-center d-none d-md-table-cell">Grade</th>
                                        <th class="d-none d-xl-table-cell">Dest</th>
                                        <th class="d-none d-xl-table-cell">Product</th>
                                        <th class="text-end">Sistem</th>
                                        <th class="text-center" style="width:84px">Fisik</th>
                                        <th class="text-end d-none d-sm-table-cell" style="width:44px">&plusmn;</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>

                        <div class="d-flex justify-content-end gap-2 mt-3 oc-actions">
                            <button type="button" class="btn btn-light" onclick="batalCarton()">
                                <i class="fas fa-times fa-sm"></i> Batal
                            </button>
                            <button type="button" class="btn btn-primary px-4" id="btnSimpan" onclick="simpanCarton()">
                                <i class="fas fa-save fa-sm"></i> Simpan
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <!-- Carton yang sudah diopname -->
        <div class="{{ $isOpen ? 'col-lg-5' : 'col-12' }}">
            <div class="oc-card" id="cardDone">
                <div class="oc-card-head">
                    <span><i class="fas fa-clipboard-check"></i> Sudah Diopname</span>
                    <div class="btn-group btn-group-sm oc-filter" role="group">
                        <input type="radio" class="btn-check" name="filterDone" id="fSemua" value="semua" checked>
                        <label class="btn btn-outline-secondary" for="fSemua">Semua</label>
                        <input type="radio" class="btn-check" name="filterDone" id="fSelisih" value="selisih">
                        <label class="btn btn-outline-danger" for="fSelisih">Selisih</label>
                    </div>
                </div>
                <div class="px-3 pt-3">
                    <input type="text" class="form-control form-control-sm" id="cariDone"
                        placeholder="Cari no. carton / pallet..." autocomplete="off">
                </div>
                <div class="oc-done-list" id="doneList">
                    <div class="oc-empty"><i class="fas fa-spinner fa-spin"></i> Memuat...</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Detail hasil opname satu carton --}}
    <div class="modal fade" id="modalDetail" tabindex="-1" aria-labelledby="detJudul" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
            <div class="modal-content" style="border-radius: 16px; overflow: hidden; border: none;">
                <div class="modal-header bg-sb text-light">
                    <h3 class="modal-title fs-5 mb-0">
                        <i class="fas fa-box-open"></i> Detail Carton <span id="detJudul" class="fw-bold">-</span>
                    </h3>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body" id="detIsi"></div>
            </div>
        </div>
    </div>

    @if ($isOpen)
        {{-- Tur panduan --}}
        <div class="d-none" id="tour">
            <div class="oc-tour-block"></div>
            <div class="oc-tour-spot" id="tourSpot"></div>
            <div class="oc-tour-pop" id="tourPop" role="dialog" aria-live="polite">
                <div class="oc-tour-body">
                    <div class="oc-tour-head">
                        <span class="oc-tour-icon" id="tourIcon"></span>
                        <div>
                            <small id="tourCount"></small>
                            <h6 id="tourTitle"></h6>
                        </div>
                        <button type="button" class="oc-tour-close" onclick="endTour()" aria-label="Tutup panduan">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <div class="oc-tour-text" id="tourText"></div>
                </div>
                <div class="oc-tour-foot">
                    <div class="oc-tour-dots" id="tourDots"></div>
                    <button type="button" class="btn btn-light" id="tourPrev" onclick="tourGo(tourIndex - 1)">Kembali</button>
                    <button type="button" class="btn btn-primary" id="tourNext" onclick="tourGo(tourIndex + 1)">Lanjut</button>
                </div>
            </div>
        </div>

        {{-- Tambah item manual ke carton yang sedang dicek --}}
        <div class="modal fade" id="modalTambahItem" tabindex="-1" aria-labelledby="tambahJudul" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-fullscreen-sm-down">
                <div class="modal-content" style="border-radius: 16px; overflow: hidden; border: none;">
                    <div class="modal-header bg-sb text-light">
                        <div>
                            <h3 class="modal-title fs-5 mb-0" id="tambahJudul">
                                <i class="fas fa-plus-circle"></i> Tambah Item ke Carton <span id="tambahNoCarton" class="fw-bold"></span>
                            </h3>
                            <small style="opacity:.8">Untuk barang yang ada di carton tapi tidak tercatat di sistem (qty sistem 0).</small>
                        </div>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-2">
                            <div class="col-12">
                                <label class="form-label mb-1"><small><b>Buyer / WS / Style</b></small></label>
                                <select class="form-control form-control-sm" id="tmbBuyerWs" style="width:100%"></select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label mb-1"><small><b>Dest</b></small></label>
                                <select class="form-control form-control-sm select2bs4-tambah" id="tmbDest" style="width:100%" disabled>
                                    <option value="" selected disabled>- Pilih Dest -</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label mb-1"><small><b>Color</b></small></label>
                                <select class="form-control form-control-sm select2bs4-tambah" id="tmbColor" style="width:100%" disabled>
                                    <option value="" selected disabled>- Pilih Color -</option>
                                </select>
                            </div>
                            <div class="col-6 col-md-4">
                                <label class="form-label mb-1"><small><b>Size</b></small></label>
                                <select class="form-control form-control-sm select2bs4-tambah" id="tmbSize" style="width:100%" disabled>
                                    <option value="" selected disabled>- Pilih Size -</option>
                                </select>
                            </div>
                            <div class="col-6 col-md-4">
                                <label class="form-label mb-1"><small><b>Grade</b></small></label>
                                <select class="form-control form-control-sm select2bs4-tambah" id="tmbGrade" style="width:100%">
                                    <option value="" selected disabled>- Pilih Grade -</option>
                                </select>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label mb-1 d-block"><small><b>Qty Fisik</b></small></label>
                                <div class="oc-stepper">
                                    <button type="button" class="oc-qbtn" onclick="stepTambahQty(-1)" tabindex="-1"><i class="fas fa-minus"></i></button>
                                    <input type="number" min="1" step="1" inputmode="numeric" class="qty-fisik" id="tmbQty" value="1">
                                    <button type="button" class="oc-qbtn" onclick="stepTambahQty(1)" tabindex="-1"><i class="fas fa-plus"></i></button>
                                </div>
                            </div>
                        </div>
                        <div class="oc-tambah-preview d-none mt-3" id="tmbPreview"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                        <button type="button" class="btn btn-primary" id="btnTambahOk" onclick="simpanTambahItem()" disabled>
                            <i class="fas fa-plus"></i> Tambahkan ke Carton
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Numpad qty fisik (layar sentuh) --}}
        <div class="oc-numpad-backdrop d-none" id="numpad" onclick="if (event.target === this) tutupNumpad()">
            <div class="oc-numpad" role="dialog" aria-modal="true" aria-labelledby="numpadJudul">
                <div class="oc-numpad-head">
                    <div>
                        <small>Qty Fisik</small>
                        <b id="numpadJudul">-</b>
                    </div>
                    <span class="text-end">Sistem <b id="numpadSistem">-</b></span>
                </div>
                <div class="oc-numpad-display" id="numpadDisplay">0</div>
                <div class="oc-numpad-hint" id="numpadHint"></div>
                <div class="oc-numpad-keys">
                    @foreach (['1', '2', '3', '4', '5', '6', '7', '8', '9'] as $key)
                        <button type="button" onclick="numpadTekan('{{ $key }}')">{{ $key }}</button>
                    @endforeach
                    <button type="button" class="is-muted" onclick="numpadTekan('sistem')">= Sistem</button>
                    <button type="button" onclick="numpadTekan('0')">0</button>
                    <button type="button" class="is-muted" onclick="numpadTekan('hapus')" aria-label="Hapus">
                        <i class="fas fa-backspace"></i>
                    </button>
                </div>
                <div class="oc-numpad-actions">
                    <button type="button" class="btn btn-light w-50" onclick="tutupNumpad()">Batal</button>
                    <button type="button" class="btn btn-primary w-100" id="numpadOk" onclick="numpadOk()">OK</button>
                </div>
            </div>
        </div>
    @endif
@endsection

@section('custom-script')
    <script src="{{ asset('plugins/select2/js/select2.full.min.js') }}"></script>
    <script>
        const NO_OPNAME_CARTON = @json($header->no_opname_carton);
        const IS_OPEN = @json($isOpen);
        const TOKEN = '{{ csrf_token() }}';

        let palletAktif = null; // pallet hasil scan, dipakai untuk semua carton berikutnya
        let cartonAktif = null; // hasil scan carton yang belum disimpan
        let doneData = []; // daftar carton tersimpan
        let cartonBaru = null; // carton yang baru disimpan, disorot di daftar

        function escapeHtml(text) {
            return $('<div>').text(text ?? '-').html();
        }

        function angka(n) {
            return Number(n ?? 0).toLocaleString('id-ID');
        }

        // Tablet / HP: qty fisik diisi lewat tombol − / + dan numpad, bukan keyboard layar
        const LAYAR_SENTUH = window.matchMedia('(pointer: coarse)').matches;

        function modeAktif() {
            return $('input[name="modeInput"]:checked').val();
        }

        function fokusInput() {
            if (tourActive) return;
            // Pallet selalu lewat ketik / scanner; kamera hanya untuk carton
            if (!palletAktif) $('#txtPallet').focus();
            else if (modeAktif() === 'manual') $('#txtCarton').focus();
        }

        function animasi($el, cls) {
            $el.removeClass('ok err bump oc-bump');
            void $el[0]?.offsetWidth; // restart animasi kalau kelas yang sama dipasang lagi
            $el.addClass(cls);
        }

        // Penunjuk langkah di hero
        function updateSteps() {
            if (!IS_OPEN) return;
            let langkah = !palletAktif ? 1 : (!cartonAktif ? 2 : 3);

            [1, 2, 3].forEach(function(n) {
                $('#step' + n).toggleClass('active', n === langkah).toggleClass('done', n < langkah);
            });
            $('#line1').toggleClass('done', langkah > 1);
            $('#line2').toggleClass('done', langkah > 2);
        }

        // ---------------- Pallet ----------------
        function cekPallet(noPallet, onDone) {
            let done = typeof onDone === 'function' ? onDone : function() {};
            noPallet = (noPallet ?? '').trim();
            if (!noPallet || tourActive) return done();

            $.ajax({
                type: 'GET',
                url: '{{ route('cek-pallet-opname-carton-fg-stock') }}',
                data: { no_pallet: noPallet },
                success: function(res) {
                    pasangPallet(res.no_pallet);
                    done();
                },
                error: function(xhr) {
                    animasi($('#boxPallet'), 'err');
                    Swal.fire({
                        icon: 'warning',
                        title: 'Pallet Tidak Valid',
                        text: xhr.responseJSON?.message ?? 'Gagal mengecek pallet.',
                    }).then(fokusInput);
                    $('#txtPallet').val('');
                    done();
                }
            });
        }

        function pasangPallet(noPallet) {
            palletAktif = noPallet;
            $('#palletAktif').text(palletAktif);
            $('#infoPalletScan').text(palletAktif);
            $('#stepPallet').addClass('d-none');
            $('#palletAktifWrap, #stepCarton').removeClass('d-none');
            $('#txtPallet').val('');
            updateSteps();
            // Mode kamera tetap diingat: setelah pallet terpasang kamera langsung menyala lagi
            if (modeAktif() === 'kamera' && !tourActive && !cameraOn) startCamera();
            fokusInput();
        }

        function gantiPallet() {
            palletAktif = null;
            $('#palletAktifWrap, #stepCarton').addClass('d-none');
            $('#stepPallet').removeClass('d-none');
            if (cameraOn) stopCamera();
            updateSteps();
            fokusInput();
        }

        // ---------------- Carton ----------------
        function cekCarton(noCarton, onDone) {
            let done = typeof onDone === 'function' ? onDone : function() {};
            noCarton = (noCarton ?? '').trim();
            if (!noCarton) return done(true);

            $('#btnCarton').prop('disabled', true);

            $.ajax({
                type: 'GET',
                url: '{{ route('get-carton-opname-carton-fg-stock') }}',
                data: { no_opname_carton: NO_OPNAME_CARTON, no_carton: noCarton },
                success: function(res) {
                    $('#txtCarton').val('');
                    $('#btnCarton').prop('disabled', false);

                    if (!res.items || res.items.length === 0) {
                        animasi($('#boxCarton'), 'err');
                        Swal.fire({
                            icon: 'warning',
                            title: 'Carton Kosong',
                            text: 'Carton ' + res.no_carton + ' tidak punya item di opname acuan.',
                        }).then(fokusInput);
                        done(true);
                        return;
                    }

                    animasi($('#boxCarton'), 'ok');
                    tampilkanCarton(res);
                    done(false);
                },
                error: function(xhr) {
                    $('#txtCarton').val('');
                    $('#btnCarton').prop('disabled', false);
                    animasi($('#boxCarton'), 'err');
                    let sudah = xhr.responseJSON?.sudah_diopname;
                    Swal.fire({
                        icon: sudah || xhr.status === 404 ? 'warning' : 'error',
                        title: sudah ? 'Sudah Diopname' : (xhr.status === 404 ? 'Tidak Ditemukan' : 'Error'),
                        text: xhr.responseJSON?.message ?? 'Gagal mengambil data carton.',
                    }).then(fokusInput);
                    if (sudah) sorotDone(noCarton);
                    done(true);
                }
            });
        }

        function tampilkanCarton(res) {
            cartonAktif = res;
            updateSteps();

            $('#hasilNoCarton').text(res.no_carton);
            $('#infoPalletSistem').text(res.no_pallet_sistem ?? '-');
            $('#infoPalletScan').text(palletAktif);

            // Buyer biasanya sama untuk satu carton: cukup ditampilkan sekali di judul
            let buyers = [...new Set(res.items.map(i => i.buyer).filter(Boolean))];
            $('#hasilBuyer').text(buyers.join(', ')).toggleClass('d-none', buyers.length === 0);

            renderIsi();
            $('#cardHasil').removeClass('d-none');

            if (!tourActive) {
                $('html, body').animate({ scrollTop: $('#cardHasil').offset().top - 80 }, 250);
            }

            // Fokus tetap di input carton: Enter (kosong) = Simpan, scan carton lain = konfirmasi dulu
            fokusInput();
        }

        // Simpan angka yang sudah diubah di tabel ke data, supaya tidak hilang saat tabel digambar ulang
        function simpanAngkaTabel() {
            if (!cartonAktif) return;
            cartonAktif.items.forEach(function(item, idx) {
                let nilai = nilaiFisik(idx);
                if (nilai !== null && !isNaN(nilai)) item.qty_fisik = nilai;
            });
        }

        function renderIsi() {
            let items = cartonAktif.items;
            let jmlTambah = items.filter(i => i.tambahan).length;
            $('#hasilJmlItem').text(items.length + ' item' + (jmlTambah ? ' (' + jmlTambah + ' tambahan)' : ''));

            let body = $('#tabelIsi tbody').empty();

            items.forEach(function(item, idx) {
                // Default qty fisik = qty sistem, user cukup mengubah yang beda
                let qtyFisik = item.qty_fisik ?? item.qty_sistem;

                body.append(`<tr class="oc-item ${item.tambahan ? 'oc-item-tambah' : ''}" data-idx="${idx}">
                    <td class="text-muted d-none d-xl-table-cell">${idx + 1}</td>
                    <td>
                        <div class="fw-bold text-nowrap">${escapeHtml(item.ws)}
                            ${item.tambahan ? `<span class="badge oc-badge-tambah">Tambahan</span>
                                <button type="button" class="btn btn-link btn-sm p-0 ms-1 text-danger oc-hapus-tambah" data-idx="${idx}"
                                    title="Hapus item tambahan"><i class="fas fa-times-circle"></i></button>` : ''}
                        </div>
                        <div class="oc-sub d-md-none" title="${escapeHtml(item.color)} · ${escapeHtml(item.styleno)}">${escapeHtml(item.color)} &middot; ${escapeHtml(item.styleno)}</div>
                        <div class="oc-sub d-none d-md-block d-xl-none" title="${escapeHtml(item.styleno)}">${escapeHtml(item.styleno)}</div>
                    </td>
                    <td class="oc-clip d-none d-xl-table-cell" title="${escapeHtml(item.styleno)}">${escapeHtml(item.styleno)}</td>
                    <td class="oc-clip d-none d-md-table-cell" title="${escapeHtml(item.color)}">${escapeHtml(item.color)}</td>
                    <td class="text-center">
                        <span class="oc-size">${escapeHtml(item.size)}</span>
                        <div class="oc-sub d-md-none">Gr ${escapeHtml(item.grade)}</div>
                    </td>
                    <td class="text-center d-none d-md-table-cell">${escapeHtml(item.grade)}</td>
                    <td class="d-none d-xl-table-cell oc-clip">${escapeHtml(item.dest)}</td>
                    <td class="d-none d-xl-table-cell oc-clip">${escapeHtml(item.product_item)}</td>
                    <td class="text-end fw-bold">${item.tambahan ? '<span class="text-muted fw-normal">0</span>' : angka(item.qty_sistem)}</td>
                    <td class="text-center">
                        <div class="oc-stepper">
                            <button type="button" class="oc-qbtn" data-step="-1" data-idx="${idx}" tabindex="-1"
                                title="Kurangi 1"><i class="fas fa-minus"></i></button>
                            <input type="number" min="0" step="1" inputmode="numeric" class="qty-fisik"
                                data-idx="${idx}" value="${qtyFisik}" ${LAYAR_SENTUH ? 'readonly' : ''}
                                aria-label="Qty fisik size ${escapeHtml(item.size)}">
                            <button type="button" class="oc-qbtn" data-step="1" data-idx="${idx}" tabindex="-1"
                                title="Tambah 1"><i class="fas fa-plus"></i></button>
                        </div>
                        <div class="oc-diff d-sm-none" data-diff="${idx}"></div>
                    </td>
                    <td class="text-end oc-diff d-none d-sm-table-cell" data-diff="${idx}"></td>
                </tr>`);
            });

            hitungTotal();
        }

        $(document).on('input', '.qty-fisik[data-idx]', hitungTotal);

        // PC: ketik angka langsung, Tab pindah ke size berikutnya, Enter = Simpan
        $(document).on('keydown', '.qty-fisik[data-idx]', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                simpanCarton();
                return;
            }
            // Qty hanya bilangan bulat ≥ 0
            if (['e', 'E', '-', '+', '.', ','].includes(e.key)) e.preventDefault();
        });

        // Klik qty langsung terpilih semua, supaya mengetik angka baru tidak perlu hapus dulu
        $(document).on('focus', '.qty-fisik', function() {
            if (!LAYAR_SENTUH) $(this).select();
        });

        // Diketuk jari / stylus -> numpad, diklik mouse -> ketik langsung.
        // Ditentukan per sentuhan (bukan jenis perangkat) karena sebagian tablet & laptop layar sentuh
        // melapor sebagai "mouse". preventDefault di touchend menahan input ter-fokus, jadi keyboard layar tidak muncul.
        var sentuhAwal = null;

        $(document).on('touchstart', '.qty-fisik[data-idx]', function(e) {
            let t = e.originalEvent.touches[0];
            sentuhAwal = { x: t.clientX, y: t.clientY };
        });

        $(document).on('touchend', '.qty-fisik[data-idx]', function(e) {
            let t = e.originalEvent.changedTouches[0];
            // Jari bergeser = sedang scroll tabel, bukan mengetuk angka
            if (!sentuhAwal || Math.abs(t.clientX - sentuhAwal.x) > 10 || Math.abs(t.clientY - sentuhAwal.y) > 10) return;
            sentuhAwal = null;
            e.preventDefault();
            this.blur();
            bukaNumpad(Number(this.dataset.idx));
        });

        $(document).on('click', '.qty-fisik[data-idx][readonly]', function() {
            this.blur();
            bukaNumpad(Number(this.dataset.idx));
        });

        // Tombol − / + tidak mengambil fokus, jadi scanner tetap mengetik ke kolom carton
        $(document).on('mousedown', '.oc-qbtn', function(e) {
            e.preventDefault();
        });

        $(document).on('click', '.oc-qbtn', function() {
            let idx = Number(this.dataset.idx);
            setFisik(idx, (nilaiFisik(idx) ?? 0) + Number(this.dataset.step));
        });

        function setFisik(idx, nilai) {
            let $input = $(`.qty-fisik[data-idx="${idx}"]`);
            $input.val(Math.max(0, Math.round(Number(nilai) || 0)));
            animasi($input, 'oc-bump');
            hitungTotal();
        }

        // ---------------- Numpad (layar sentuh, seperti Sewing In) ----------------
        var numpadIdx = null;
        var numpadNilai = '';
        var numpadBaru = true; // angka pertama yang ditekan mengganti nilai lama

        function bukaNumpad(idx) {
            if (!cartonAktif || !cartonAktif.items[idx]) return;
            let item = cartonAktif.items[idx];

            numpadIdx = idx;
            numpadNilai = String(nilaiFisik(idx) ?? 0);
            numpadBaru = true;

            $('#numpadJudul').text('Size ' + (item.size ?? '-') + ' · ' + (item.color ?? '-'));
            $('#numpadSistem').text(angka(item.qty_sistem));
            renderNumpad();
            $('#numpad').removeClass('d-none');
            document.activeElement?.blur();
        }

        function tutupNumpad() {
            numpadIdx = null;
            $('#numpad').addClass('d-none');
        }

        function renderNumpad() {
            let sistem = Number(cartonAktif.items[numpadIdx].qty_sistem);
            let nilai = Number(numpadNilai || 0);
            let selisih = nilai - sistem;
            let hint = numpadNilai === '' ? 'Ketik qty fisik' :
                selisih === 0 ? 'Sesuai sistem' :
                selisih < 0 ? 'Kurang ' + angka(-selisih) : 'Lebih ' + angka(selisih);

            $('#numpadDisplay').text(numpadNilai === '' ? '0' : angka(nilai))
                .toggleClass('is-selisih', numpadNilai !== '' && selisih !== 0);
            $('#numpadHint').text(hint).toggleClass('is-selisih', numpadNilai !== '' && selisih !== 0);
            $('#numpadOk').prop('disabled', numpadNilai === '');
        }

        function numpadTekan(key) {
            if (numpadIdx === null) return;

            if (key === 'hapus') {
                numpadNilai = numpadBaru ? '' : numpadNilai.slice(0, -1);
            } else if (key === 'sistem') {
                numpadNilai = String(Number(cartonAktif.items[numpadIdx].qty_sistem));
            } else {
                numpadNilai = String(Number((numpadBaru ? '' : numpadNilai) + key)).slice(0, 6);
            }

            numpadBaru = false;
            renderNumpad();
        }

        function numpadOk() {
            if (numpadIdx === null || numpadNilai === '') return;
            let idx = numpadIdx;
            tutupNumpad();
            setFisik(idx, Number(numpadNilai));
        }

        // Keyboard fisik juga bisa dipakai saat numpad terbuka. Fase capture: Enter tidak sampai
        // ke kolom carton (yang artinya Simpan) selama numpad masih terbuka.
        document.addEventListener('keydown', function(e) {
            if (numpadIdx === null) return;
            if (/^[0-9]$/.test(e.key)) numpadTekan(e.key);
            else if (e.key === 'Backspace') numpadTekan('hapus');
            else if (e.key === 'Enter') numpadOk();
            else if (e.key === 'Escape') tutupNumpad();
            else return;
            e.preventDefault();
            e.stopPropagation();
        }, true);

        function nilaiFisik(idx) {
            let val = $(`.qty-fisik[data-idx="${idx}"]`).val();
            return val === '' ? null : Number(val);
        }

        function hitungTotal() {
            if (!cartonAktif) return;
            let totalSistem = 0;
            let totalFisik = 0;

            cartonAktif.items.forEach(function(item, idx) {
                let fisik = nilaiFisik(idx) ?? 0;
                let selisih = fisik - Number(item.qty_sistem);
                totalSistem += Number(item.qty_sistem);
                totalFisik += fisik;
                $(`.oc-item[data-idx="${idx}"]`).toggleClass('row-selisih', selisih !== 0);
                $(`[data-diff="${idx}"]`).text(selisih === 0 ? '' : (selisih > 0 ? '+' : '') + angka(selisih));
                $(`.oc-qbtn[data-step="-1"][data-idx="${idx}"]`).prop('disabled', fisik <= 0);
            });

            $('#infoQtySistem').text(angka(totalSistem));
            $('#infoQtyFisik').text(angka(totalFisik))
                .toggleClass('text-danger', totalFisik !== totalSistem)
                .toggleClass('text-primary', totalFisik === totalSistem);
        }

        function tutupCarton() {
            tutupNumpad();
            cartonAktif = null;
            $('#cardHasil').addClass('d-none');
            updateSteps();
            resumeCamera();
            fokusInput();
        }

        function batalCarton() {
            tutupCarton();
        }

        function simpanCarton() {
            if (!cartonAktif || tourActive) return;

            if (!palletAktif) {
                Swal.fire({ icon: 'warning', title: 'Scan No. Pallet dulu.' });
                return;
            }

            let items = [];
            for (let idx = 0; idx < cartonAktif.items.length; idx++) {
                let fisik = nilaiFisik(idx);
                if (fisik === null || isNaN(fisik) || fisik < 0) {
                    Swal.fire({ icon: 'warning', title: 'Qty fisik semua item harus diisi (minimal 0).' });
                    return;
                }
                if (cartonAktif.items[idx].tambahan && fisik <= 0) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Qty item tambahan minimal 1.',
                        text: 'Kalau ternyata tidak ada, hapus item tambahannya (tombol ✕ merah).',
                    });
                    return;
                }
                items.push({
                    id_so_det: cartonAktif.items[idx].id_so_det,
                    grade: cartonAktif.items[idx].grade,
                    qty_fisik: fisik,
                    tambahan: cartonAktif.items[idx].tambahan ? 1 : 0,
                });
            }

            let $btn = $('#btnSimpan').prop('disabled', true);
            let noCarton = cartonAktif.no_carton;

            $.ajax({
                type: 'POST',
                url: '{{ route('store-opname-carton-fg-stock') }}',
                data: {
                    _token: TOKEN,
                    no_opname_carton: NO_OPNAME_CARTON,
                    no_pallet: palletAktif,
                    no_carton: noCarton,
                    items: items,
                },
                success: function() {
                    iziToast.success({
                        title: 'Tersimpan',
                        message: 'Carton ' + noCarton,
                        position: 'topCenter',
                        timeout: 1200,
                    });
                    cartonBaru = noCarton;
                    tutupCarton();
                    loadDone();
                },
                error: function(xhr) {
                    // Carton keburu disimpan operator lain: hasil ini dibuang, carton disorot di daftar
                    if (xhr.responseJSON?.sudah_diopname) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Sudah Diopname',
                            text: xhr.responseJSON.message,
                        }).then(fokusInput);
                        tutupCarton();
                        loadDone(() => sorotDone(noCarton));
                        return;
                    }

                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal Simpan',
                        text: xhr.responseJSON?.message ?? 'Gagal menyimpan carton.',
                    });
                },
                complete: function() {
                    $btn.prop('disabled', false);
                }
            });
        }

        // Kode yang masuk (scanner / kamera) diarahkan ke pallet atau carton sesuai langkahnya
        function prosesKode(kode, onDone) {
            if (tourActive) return onDone && onDone(true);

            if (!palletAktif) {
                cekPallet(kode, () => onDone && onDone(true));
                return;
            }

            if (cartonAktif) {
                Swal.fire({
                    icon: 'question',
                    title: 'Carton ' + cartonAktif.no_carton + ' belum disimpan',
                    text: 'Abaikan dan lanjut ke carton berikutnya?',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, lanjut',
                    cancelButtonText: 'Tidak',
                }).then(function(r) {
                    if (r.isConfirmed) {
                        cartonAktif = null;
                        $('#cardHasil').addClass('d-none');
                        cekCarton(kode, onDone);
                    } else {
                        $('#txtCarton').val('');
                        fokusInput();
                    }
                });
                return;
            }

            cekCarton(kode, onDone);
        }

        // ---------------- Rekomendasi No. Pallet ----------------
        // Master pallet sedikit, jadi dimuat sekali lalu disaring di browser
        let masterPallet = [];
        let sugAktif = -1; // baris yang dipilih lewat panah; -1 = belum memilih
        let sugRows = [];

        $.get('{{ route('get-master-pallet-opname-fg-stock') }}').done(function(res) {
            masterPallet = (res ?? []).map(r => String(r.no_pallet))
                // urut alami: A.2.1 sebelum A.10.1
                .sort((a, b) => a.localeCompare(b, undefined, { numeric: true, sensitivity: 'base' }));
        });

        function cariPallet(kata) {
            kata = kata.trim().toLowerCase();
            if (!kata) return masterPallet.slice();

            // Yang diawali kata dulu, lalu yang salah satu bagiannya (zona/baris/kolom) diawali kata, baru yang memuat kata
            let skor = (p) => {
                let x = p.toLowerCase();
                if (x.startsWith(kata)) return 0;
                if (x.split('.').some(bagian => bagian.startsWith(kata))) return 1;
                if (x.includes(kata)) return 2;
                return -1;
            };

            return masterPallet
                .map(p => ({ p, s: skor(p) }))
                .filter(r => r.s >= 0)
                .sort((a, b) => a.s - b.s)
                .map(r => r.p);
        }

        function tandaiKata(teks, kata) {
            let i = teks.toLowerCase().indexOf(kata.trim().toLowerCase());
            if (!kata.trim() || i < 0) return escapeHtml(teks);
            return escapeHtml(teks.slice(0, i)) + '<b>' + escapeHtml(teks.slice(i, i + kata.trim().length)) + '</b>' +
                escapeHtml(teks.slice(i + kata.trim().length));
        }

        function tampilSaran() {
            let kata = $('#txtPallet').val();
            let $sug = $('#sugPallet');

            if (!masterPallet.length) {
                tutupSaran();
                return;
            }

            sugRows = cariPallet(kata);
            sugAktif = -1;

            if (!sugRows.length) {
                $sug.html('<div class="oc-suggest-empty"><i class="fas fa-search"></i> Tidak ada pallet yang cocok</div>');
            } else {
                $sug.html(sugRows.map((p, i) => `
                    <div class="oc-suggest-item" role="option" data-i="${i}">
                        <i class="fas fa-pallet"></i>
                        <span>${tandaiKata(p, kata)}</span>
                        <span class="oc-suggest-zone">Zona ${escapeHtml(p.split('.')[0])}</span>
                    </div>`).join(''));
            }

            $sug.removeClass('d-none');
            $('#txtPallet').attr('aria-expanded', 'true');
        }

        function tutupSaran() {
            $('#sugPallet').addClass('d-none').empty();
            $('#txtPallet').attr('aria-expanded', 'false');
            sugAktif = -1;
        }

        function geserSaran(arah) {
            if ($('#sugPallet').hasClass('d-none')) tampilSaran();
            if (!sugRows.length) return;

            sugAktif = (sugAktif + arah + sugRows.length) % sugRows.length;
            let $items = $('#sugPallet .oc-suggest-item').removeClass('active');
            let $el = $items.eq(sugAktif).addClass('active');
            $el[0]?.scrollIntoView({ block: 'nearest' });
        }

        function pilihPallet(noPallet) {
            tutupSaran();
            $('#txtPallet').val(noPallet);
            cekPallet(noPallet);
        }

        $('#txtPallet')
            .on('input focus', tampilSaran)
            .on('keydown', function(e) {
                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    geserSaran(1);
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    geserSaran(-1);
                } else if (e.key === 'Escape') {
                    tutupSaran();
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    // Scanner gun mengetik kode lengkap + Enter: yang diketik itulah yang dipakai.
                    // Rekomendasi hanya dipakai kalau user sengaja memilihnya dengan panah.
                    let pilihan = sugAktif >= 0 ? sugRows[sugAktif] : $(this).val();
                    pilihPallet(pilihan);
                }
            })
            .on('blur', function() {
                // ditunda sedikit supaya klik pada rekomendasi sempat terbaca
                setTimeout(tutupSaran, 150);
            });

        // mousedown (bukan click) supaya input tidak keburu blur sebelum pilihan terbaca
        $(document).on('mousedown', '#sugPallet .oc-suggest-item', function(e) {
            e.preventDefault();
            pilihPallet(sugRows[$(this).data('i')]);
        });

        $('#btnPallet').on('click', () => pilihPallet($('#txtPallet').val()));

        $('#btnCarton').on('click', () => prosesKode($('#txtCarton').val()));
        $('#txtCarton').on('keyup', function(e) {
            if (e.keyCode !== 13) return;

            if ($(this).val().trim() === '' && cartonAktif) {
                simpanCarton();
                return;
            }

            prosesKode($(this).val());
        });

        function selesaiOpname() {
            Swal.fire({
                icon: 'question',
                title: 'Selesaikan opname ' + NO_OPNAME_CARTON + '?',
                html: `Total <b>${angka(doneData.length)}</b> carton sudah diopname.<br>Setelah selesai, carton tidak bisa di-scan lagi.`,
                showCancelButton: true,
                confirmButtonText: 'Ya, selesai',
                cancelButtonText: 'Batal',
            }).then(function(r) {
                if (!r.isConfirmed) return;

                $.ajax({
                    type: 'POST',
                    url: '{{ route('finish-opname-carton-fg-stock') }}',
                    data: { _token: TOKEN, no_opname_carton: NO_OPNAME_CARTON },
                    success: function(res) {
                        Swal.fire({ icon: 'success', title: res.message }).then(() => location.reload());
                    },
                    error: function(xhr) {
                        Swal.fire({ icon: 'error', title: xhr.responseJSON?.message ?? 'Gagal menyelesaikan opname.' });
                    }
                });
            });
        }

        // ---------------- Tambah item manual (sama seperti Stock Opname biasa) ----------------
        var tmbPilihan = null; // buyer / ws / style terpilih
        var tmbSizeMap = {};   // size -> id_so_det
        var tmbGradeDimuat = false;

        const OPSI_KOSONG = (teks) => `<option value="" selected disabled>- Pilih ${teks} -</option>`;

        if (IS_OPEN) {
            // dropdownParent ke modal: kalau tidak, kolom cari select2 kerebut fokus oleh modal bootstrap
            $('#modalTambahItem .select2bs4-tambah').select2({
                theme: 'bootstrap4',
                containerCssClass: 'form-control-sm',
                dropdownParent: $('#modalTambahItem'),
                width: '100%',
            });

            $('#tmbBuyerWs').select2({
                theme: 'bootstrap4',
                containerCssClass: 'form-control-sm',
                dropdownParent: $('#modalTambahItem'),
                width: '100%',
                placeholder: '- Ketik min. 2 huruf Product Item / Buyer / WS / Style -',
                allowClear: true,
                minimumInputLength: 2,
                ajax: {
                    url: '{{ route('get-buyer-ws-opname-fg-stock') }}',
                    dataType: 'json',
                    delay: 300,
                    data: (params) => ({ q: params.term }),
                    processResults: (data) => ({
                        results: data.map((row) => ({
                            id: row.buyer + '||' + row.ws + '||' + row.styleno,
                            text: row.product_item + ' - ' + row.buyer + ' - ' + row.ws + ' - ' + row.styleno,
                            buyer: row.buyer,
                            ws: row.ws,
                            styleno: row.styleno,
                            product_item: row.product_item,
                        })),
                    }),
                },
                language: {
                    inputTooShort: () => 'Ketik minimal 2 huruf...',
                    searching: () => 'Mencari...',
                    noResults: () => 'Tidak ditemukan',
                },
            });

            $('#tmbBuyerWs').on('select2:select', function(e) {
                tmbPilihan = e.params.data;
                muatDest();
            }).on('select2:clear', function() {
                tmbPilihan = null;
                resetSelect('#tmbDest', 'Dest');
                resetSelect('#tmbColor', 'Color');
                resetSelect('#tmbSize', 'Size');
                cekTambahItem();
            });

            $('#tmbDest').on('change', muatColor);
            $('#tmbColor').on('change', muatSize);
            $('#tmbSize, #tmbGrade').on('change', cekTambahItem);
            $('#tmbQty').on('input', cekTambahItem).on('keydown', function(e) {
                if (['e', 'E', '-', '+', '.', ','].includes(e.key)) e.preventDefault();
                if (e.key === 'Enter') {
                    e.preventDefault();
                    simpanTambahItem();
                }
            });

            // Fokus otomatis ke Buyer/WS saat modal terbuka (PC)
            $('#modalTambahItem').on('shown.bs.modal', function() {
                if (!LAYAR_SENTUH) $('#tmbBuyerWs').select2('open');
            }).on('hidden.bs.modal', fokusInput);
        }

        function resetSelect(sel, label) {
            $(sel).empty().append(OPSI_KOSONG(label)).prop('disabled', true).trigger('change.select2');
        }

        function isiSelect(sel, label, rows, nilai, teks) {
            let $cbo = $(sel).empty().append(OPSI_KOSONG(label));
            rows.forEach((row) => $cbo.append(new Option(teks(row), nilai(row))));
            $cbo.prop('disabled', false);
            // Kalau pilihannya cuma satu, langsung dipilihkan
            if (rows.length === 1) $cbo.val(nilai(rows[0]));
            $cbo.trigger('change');
        }

        function muatDest() {
            resetSelect('#tmbDest', 'Dest');
            resetSelect('#tmbColor', 'Color');
            resetSelect('#tmbSize', 'Size');
            cekTambahItem();
            if (!tmbPilihan) return;

            $.get('{{ route('get-dest-opname-fg-stock') }}', {
                buyer: tmbPilihan.buyer, ws: tmbPilihan.ws, styleno: tmbPilihan.styleno,
            }, function(data) {
                isiSelect('#tmbDest', 'Dest', data, (r) => r.dest ? r.dest : '__EMPTY__', (r) => r.dest ? r.dest : '(Tanpa Dest)');
            });
        }

        function muatColor() {
            resetSelect('#tmbColor', 'Color');
            resetSelect('#tmbSize', 'Size');
            cekTambahItem();
            let dest = $('#tmbDest').val();
            if (!tmbPilihan || !dest) return;

            $.get('{{ route('get-color-opname-fg-stock') }}', {
                buyer: tmbPilihan.buyer, ws: tmbPilihan.ws, styleno: tmbPilihan.styleno,
                dest: dest === '__EMPTY__' ? '' : dest,
            }, function(data) {
                isiSelect('#tmbColor', 'Color', data, (r) => r.color, (r) => r.color);
            });
        }

        function muatSize() {
            resetSelect('#tmbSize', 'Size');
            cekTambahItem();
            let dest = $('#tmbDest').val();
            let color = $('#tmbColor').val();
            if (!tmbPilihan || !color) return;

            $.get('{{ route('get-size-opname-fg-stock') }}', {
                ws: tmbPilihan.ws, styleno: tmbPilihan.styleno,
                dest: dest === '__EMPTY__' ? '' : dest, color: color,
            }, function(data) {
                tmbSizeMap = {};
                data.forEach((r) => tmbSizeMap[r.size] = r.id_so_det);
                // Size tidak dipilihkan otomatis walau cuma satu, supaya operator sadar memilih
                let $cbo = $('#tmbSize').empty().append(OPSI_KOSONG('Size'));
                data.forEach((r) => $cbo.append(new Option(r.size, r.size)));
                $cbo.prop('disabled', false).trigger('change');
            });
        }

        function bukaTambahItem() {
            if (!cartonAktif || tourActive) return;
            simpanAngkaTabel();

            $('#tambahNoCarton').text(cartonAktif.no_carton);
            tmbPilihan = null;
            $('#tmbBuyerWs').val(null).trigger('change.select2');
            resetSelect('#tmbDest', 'Dest');
            resetSelect('#tmbColor', 'Color');
            resetSelect('#tmbSize', 'Size');
            $('#tmbQty').val(1);

            if (!tmbGradeDimuat) {
                $.get('{{ route('get-grade-opname-fg-stock') }}', function(data) {
                    tmbGradeDimuat = true;
                    let $cbo = $('#tmbGrade').empty().append(OPSI_KOSONG('Grade'));
                    data.forEach((r) => $cbo.append(new Option(r.grade, r.grade)));
                    // Grade paling umum dipakai di carton ini jadi pilihan awal
                    let gradeUmum = cartonAktif?.items[0]?.grade;
                    if (gradeUmum && data.some((r) => r.grade === gradeUmum)) $cbo.val(gradeUmum);
                    $cbo.trigger('change');
                });
            } else if (cartonAktif.items[0]?.grade) {
                $('#tmbGrade').val(cartonAktif.items[0].grade).trigger('change');
            }

            cekTambahItem();
            bootstrap.Modal.getOrCreateInstance(document.getElementById('modalTambahItem')).show();
        }

        function stepTambahQty(step) {
            $('#tmbQty').val(Math.max(1, (Number($('#tmbQty').val()) || 0) + step));
            cekTambahItem();
        }

        // Tombol Tambahkan aktif kalau semua terisi; tampilkan juga ringkasan item yang akan masuk
        function cekTambahItem() {
            let size = $('#tmbSize').val();
            let grade = $('#tmbGrade').val();
            let qty = Number($('#tmbQty').val());
            let lengkap = !!(tmbPilihan && size && grade && qty >= 1);

            $('#btnTambahOk').prop('disabled', !lengkap);

            if (!lengkap) {
                $('#tmbPreview').addClass('d-none');
                return lengkap;
            }

            let idSoDet = tmbSizeMap[size];
            let sudahAda = cartonAktif?.items.some((i) => String(i.id_so_det) === String(idSoDet) && i.grade === grade);

            $('#tmbPreview').removeClass('d-none').toggleClass('ada', !!sudahAda).html(sudahAda ?
                `<i class="fas fa-exclamation-triangle"></i> Item ini <b>sudah ada</b> di carton. Ubah saja qty fisiknya di tabel.` :
                `<i class="fas fa-plus-circle"></i> <b>${escapeHtml(tmbPilihan.ws)}</b> &middot; ${escapeHtml($('#tmbColor').val())} &middot;
                    Size <b>${escapeHtml(size)}</b> &middot; Grade ${escapeHtml(grade)} &rarr; <b>${angka(qty)} pcs</b>`);
            $('#btnTambahOk').prop('disabled', !!sudahAda);
            return !sudahAda;
        }

        function simpanTambahItem() {
            if (!cekTambahItem()) return;

            let dest = $('#tmbDest').val();
            let size = $('#tmbSize').val();

            simpanAngkaTabel();
            cartonAktif.items.push({
                id_so_det: tmbSizeMap[size],
                grade: $('#tmbGrade').val(),
                buyer: tmbPilihan.buyer,
                ws: tmbPilihan.ws,
                styleno: tmbPilihan.styleno,
                product_item: tmbPilihan.product_item,
                dest: dest === '__EMPTY__' ? '' : dest,
                color: $('#tmbColor').val(),
                size: size,
                qty_sistem: 0,
                qty_fisik: Number($('#tmbQty').val()),
                tambahan: true,
            });

            renderIsi();
            bootstrap.Modal.getInstance(document.getElementById('modalTambahItem')).hide();

            // Sorot baris baru di bawah tabel
            let $baru = $('#tabelIsi tbody tr').last();
            $('#cardHasil .oc-tbl-wrap').animate({ scrollTop: $('#tabelIsi').height() }, 200);
            $baru.addClass('oc-row-baru');
            iziToast.success({ title: 'Item ditambahkan. Jangan lupa Simpan carton.', position: 'topCenter', timeout: 1600 });
        }

        $(document).on('click', '.oc-hapus-tambah', function() {
            let idx = Number(this.dataset.idx);
            let item = cartonAktif?.items[idx];
            if (!item?.tambahan) return;

            simpanAngkaTabel();
            cartonAktif.items.splice(idx, 1);
            renderIsi();
            fokusInput();
        });

        // ---------------- Daftar carton tersimpan + ringkasan ----------------
        function setStat(id, nilai) {
            let $el = $('#' + id);
            let teks = angka(nilai);
            if ($el.text() !== teks) {
                $el.text(teks);
                animasi($el, 'bump');
            }
        }

        // Avatar inisial; warnanya tetap per nama supaya orang yang sama selalu berwarna sama
        const WARNA_AVATAR = ['#2a5ec9', '#238380', '#8a4fd6', '#c2410c', '#0f766e', '#be185d', '#4d7c0f', '#1e3a8a'];

        function avatarUser(nama) {
            nama = String(nama ?? '-').trim() || '-';
            let hash = 0;
            for (let i = 0; i < nama.length; i++) hash = (hash * 31 + nama.charCodeAt(i)) >>> 0;
            let kata = nama.split(/[\s._-]+/).filter(Boolean);
            let inisial = (kata.length > 1 ? kata[0][0] + kata[1][0] : nama.slice(0, 2));
            return `<span class="oc-avatar" style="background:${WARNA_AVATAR[hash % WARNA_AVATAR.length]}"
                title="${escapeHtml(nama)}">${escapeHtml(inisial)}</span>`;
        }

        function jamSaja(iso) {
            if (!iso) return '-';
            let d = new Date(iso);
            let jam = d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
            // Tanggal hanya ditampilkan kalau bukan hari ini
            return d.toDateString() === new Date().toDateString() ? jam :
                d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short' }) + ' ' + jam;
        }

        function waktuLalu(iso) {
            if (!iso) return '';
            let menit = Math.floor((Date.now() - new Date(iso).getTime()) / 60000);
            if (menit < 1) return 'baru saja';
            if (menit < 60) return menit + ' mnt lalu';
            if (menit < 1440) return Math.floor(menit / 60) + ' jam lalu';
            return Math.floor(menit / 1440) + ' hari lalu';
        }

        // ---------------- Modal detail carton ----------------
        $(document).on('click', '.oc-done', function(e) {
            if ($(e.target).closest('.btn-hapus').length) return;
            bukaDetailCarton(String($(this).data('carton')));
        });

        function bukaDetailCarton(noCarton) {
            let ringkas = doneData.find(r => String(r.no_carton) === noCarton) ?? {};

            $('#detJudul').text(noCarton);
            $('#detIsi').html('<div class="oc-empty"><i class="fas fa-spinner fa-spin"></i>Memuat detail...</div>');
            bootstrap.Modal.getOrCreateInstance(document.getElementById('modalDetail')).show();

            $.get('{{ route('detail-carton-opname-carton-fg-stock') }}', {
                no_opname_carton: NO_OPNAME_CARTON,
                no_carton: noCarton,
            }).done(function(res) {
                let items = res.items ?? [];
                let sistem = items.reduce((s, i) => s + Number(i.qty_sistem), 0);
                let fisik = items.reduce((s, i) => s + Number(i.qty_fisik), 0);
                let jmlBeda = items.filter(i => Number(i.selisih) !== 0).length;
                let pertama = items[0] ?? {};
                let pindah = pertama.no_pallet_sistem && pertama.no_pallet_sistem !== pertama.no_pallet;
                let selisih = fisik - sistem;

                let baris = items.map(function(i) {
                    let s = Number(i.selisih);
                    return `<tr class="${s !== 0 ? 'row-selisih' : ''}">
                        <td>
                            <div class="fw-bold text-nowrap">${escapeHtml(i.ws)}${Number(i.qty_sistem) === 0 ? '<span class="badge oc-badge-tambah">Tambahan</span>' : ''}</div>
                            <div class="oc-sub">${escapeHtml(i.color)} &middot; ${escapeHtml(i.styleno)}</div>
                        </td>
                        <td class="text-center"><span class="oc-size">${escapeHtml(i.size)}</span></td>
                        <td class="text-center d-none d-sm-table-cell">${escapeHtml(i.grade)}</td>
                        <td class="text-end">${angka(i.qty_sistem)}</td>
                        <td class="text-end fw-bold">${angka(i.qty_fisik)}</td>
                        <td class="text-end ${s !== 0 ? 'oc-diff' : 'text-muted'}">${s === 0 ? '<i class="fas fa-check text-success"></i>' : (s > 0 ? '+' : '') + angka(s)}</td>
                    </tr>`;
                }).join('');

                $('#detIsi').html(`
                    <div class="oc-det-who">
                        ${avatarUser(ringkas.created_by ?? pertama.created_by)}
                        <div class="oc-user">
                            <small>Diinput oleh</small>
                            <b>${escapeHtml(ringkas.created_by ?? pertama.created_by ?? '-')}</b>
                        </div>
                        <div class="oc-when"><b>${escapeHtml(ringkas.waktu ?? pertama.waktu ?? '-')}</b>${waktuLalu(ringkas.waktu_iso)}</div>
                    </div>
                    <div class="oc-det-sum">
                        <div><small>Pallet Scan</small><b>${escapeHtml(pertama.no_pallet ?? '-')}</b></div>
                        <div><small>Pallet Sistem</small><b class="${pindah ? 'text-warning' : ''}">${escapeHtml(pertama.no_pallet_sistem ?? '-')}</b></div>
                        <div><small>Qty Fisik / Sistem</small><b>${angka(fisik)}</b> <span class="text-muted">/ ${angka(sistem)}</span></div>
                        <div><small>Hasil</small><b class="${selisih === 0 && jmlBeda === 0 ? 'text-success' : 'text-danger'}">
                            ${jmlBeda === 0 ? '<i class="fas fa-check"></i> Sesuai' : jmlBeda + ' item selisih'}</b></div>
                    </div>
                    ${pindah ? `<div class="alert alert-warning py-2 small mb-2"><i class="fas fa-random"></i>
                        Carton ini di sistem tercatat di pallet <b>${escapeHtml(pertama.no_pallet_sistem)}</b>, ditemukan di <b>${escapeHtml(pertama.no_pallet)}</b>.</div>` : ''}
                    <div class="oc-tbl-wrap" style="max-height:50vh">
                        <table class="oc-tbl">
                            <thead><tr>
                                <th>WS / Color</th><th class="text-center">Size</th>
                                <th class="text-center d-none d-sm-table-cell">Grade</th>
                                <th class="text-end">Sistem</th><th class="text-end">Fisik</th><th class="text-end">&plusmn;</th>
                            </tr></thead>
                            <tbody>${baris}</tbody>
                        </table>
                    </div>
                    ${jmlBeda > 0 ? '<div class="small text-muted mt-2"><i class="fas fa-info-circle"></i> Item yang selisih ditaruh paling atas.</div>' : ''}
                `);
            }).fail(function(xhr) {
                $('#detIsi').html(`<div class="oc-empty"><i class="fas fa-exclamation-circle"></i>${escapeHtml(xhr.responseJSON?.message ?? 'Gagal memuat detail.')}</div>`);
            });
        }

        function loadDone(onLoaded) {
            $.get('{{ route('scanned-list-opname-carton-fg-stock') }}', { no_opname_carton: NO_OPNAME_CARTON })
                .done(function(res) {
                    doneData = res.data ?? [];

                    setStat('statCarton', doneData.length);
                    setStat('statSistem', doneData.reduce((s, r) => s + Number(r.qty_sistem), 0));
                    setStat('statFisik', doneData.reduce((s, r) => s + Number(r.qty_fisik), 0));
                    setStat('statSelisih', doneData.filter(r => Number(r.selisih) !== 0).length);

                    renderDone();
                    if (typeof onLoaded === 'function') onLoaded();
                })
                .fail(function() {
                    $('#doneList').html('<div class="oc-empty"><i class="fas fa-exclamation-circle"></i> Gagal memuat daftar.</div>');
                });
        }

        function renderDone() {
            let cari = $('#cariDone').val().trim().toLowerCase();
            let hanyaSelisih = $('input[name="filterDone"]:checked').val() === 'selisih';

            let rows = doneData.filter(function(r) {
                if (hanyaSelisih && Number(r.selisih) === 0) return false;
                if (!cari) return true;
                return String(r.no_carton).toLowerCase().includes(cari) ||
                    String(r.no_pallet ?? '').toLowerCase().includes(cari);
            });

            let $list = $('#doneList').empty();

            if (rows.length === 0) {
                $list.html(doneData.length === 0 ?
                    '<div class="oc-empty"><i class="fas fa-box-open"></i>Belum ada carton yang diopname.</div>' :
                    '<div class="oc-empty"><i class="fas fa-search"></i>Tidak ada yang cocok.</div>');
                return;
            }

            rows.forEach(function(r) {
                let selisih = Number(r.selisih);
                let badge = selisih === 0 ?
                    '<span class="badge oc-badge-ok"><i class="fas fa-check"></i> Sesuai</span>' :
                    `<span class="badge oc-badge-diff"><i class="fas fa-exclamation"></i> ${selisih > 0 ? '+' : ''}${angka(selisih)}</span>`;
                let pindah = r.no_pallet_sistem && r.no_pallet_sistem !== r.no_pallet ?
                    `<span class="oc-tag pindah" title="Di sistem tercatat di pallet ${escapeHtml(r.no_pallet_sistem)}">
                        <i class="fas fa-random"></i> dari ${escapeHtml(r.no_pallet_sistem)}</span>` : '';

                $list.append(`<div class="oc-done ${selisih === 0 ? '' : 'beda'} ${r.no_carton === cartonBaru ? 'baru' : ''}"
                        data-carton="${escapeHtml(r.no_carton)}" title="Klik untuk lihat detail">
                    <div class="oc-done-top">
                        <div class="oc-done-icon"><i class="fas ${selisih === 0 ? 'fa-box' : 'fa-box-open'}"></i></div>
                        <div class="oc-done-main">
                            <div class="no">${escapeHtml(r.no_carton)}</div>
                            <div class="oc-done-tags">
                                <span class="oc-tag"><i class="fas fa-pallet"></i> ${escapeHtml(r.no_pallet)}</span>
                                ${pindah}
                                <span class="oc-tag"><i class="fas fa-tshirt"></i> ${escapeHtml(r.jml_item)} item</span>
                            </div>
                        </div>
                        <div class="oc-done-qty">
                            <div class="angka">${angka(r.qty_fisik)} <span>/ ${angka(r.qty_sistem)}</span></div>
                            ${badge}
                        </div>
                    </div>
                    <div class="oc-done-foot">
                        ${avatarUser(r.created_by)}
                        <div class="oc-user">
                            <small>Diinput oleh</small>
                            <b>${escapeHtml(r.created_by ?? '-')}</b>
                        </div>
                        <div class="oc-when" title="${escapeHtml(r.waktu)}">
                            <b>${jamSaja(r.waktu_iso)}</b>${waktuLalu(r.waktu_iso)}
                        </div>
                        ${IS_OPEN ? `<button type="button" class="btn btn-link btn-sm btn-hapus" title="Batalkan carton (untuk koreksi)">
                            <i class="fas fa-trash-alt"></i></button>` : ''}
                    </div>
                </div>`);
            });

            cartonBaru = null;
        }

        $('#cariDone').on('input', renderDone);
        $('input[name="filterDone"]').on('change', renderDone);

        // Carton yang ditolak karena sudah diopname disorot di daftar, supaya mudah dihapus kalau mau dikoreksi
        function sorotDone(noCarton) {
            $('#cariDone').val('');
            $('#fSemua').prop('checked', true);
            cartonBaru = noCarton;
            renderDone();

            let $kartu = $('.oc-done').filter(function() {
                return String($(this).data('carton')) === String(noCarton);
            });
            if ($kartu.length) {
                let $list = $('#doneList');
                $list.animate({ scrollTop: $list.scrollTop() + $kartu.position().top - 12 }, 250);
            }
        }

        $(document).on('click', '.btn-hapus', function(e) {
            e.stopPropagation();
            let noCarton = $(this).closest('.oc-done').data('carton').toString();

            Swal.fire({
                icon: 'warning',
                title: 'Batalkan carton ' + noCarton + '?',
                showCancelButton: true,
                confirmButtonText: 'Ya, batalkan',
                cancelButtonText: 'Tidak',
            }).then(function(r) {
                if (!r.isConfirmed) return;

                $.ajax({
                    type: 'POST',
                    url: '{{ route('cancel-carton-opname-carton-fg-stock') }}',
                    data: { _token: TOKEN, no_opname_carton: NO_OPNAME_CARTON, no_carton: noCarton },
                    success: function(res) {
                        iziToast.success({ title: res.message, position: 'topCenter', timeout: 1200 });
                        loadDone();
                    },
                    error: function(xhr) {
                        Swal.fire({ icon: 'error', title: xhr.responseJSON?.message ?? 'Gagal membatalkan carton.' });
                    }
                });
            });
        });

        loadDone();

        // ---------------- Mode Kamera ----------------
        let html5Qrcode = null;
        let cameraOn = false;

        function setCameraStatus() {
            if (!cameraOn) return;
            $('#cameraStatus').html('<i class="fas fa-box"></i> Arahkan kamera ke QR <b>carton</b>.');
        }

        function resumeCamera() {
            if (cameraOn && html5Qrcode) {
                try {
                    html5Qrcode.resume();
                } catch (e) {}
            }
        }

        function showCameraWarning(msg) {
            $('#cameraWarning').removeClass('d-none').find('small').html(msg);
            $('#cameraStatus').text('');
        }

        async function startCamera() {
            $('#cameraWarning').addClass('d-none');
            $('#cameraStatus').text('Mengaktifkan kamera...');

            if (typeof Html5Qrcode === 'undefined') {
                showCameraWarning('Library scanner QR gagal dimuat. Muat ulang halaman ini (Ctrl+Shift+R).');
                return;
            }

            // Browser hanya memberi akses kamera di https atau localhost
            if (!(window.isSecureContext && navigator.mediaDevices && navigator.mediaDevices.getUserMedia)) {
                // Arahkan ke alamat https resmi, halaman yang sama (path setelah base aplikasi)
                let httpsUrl = 'https://nag.ddns.net/nds_wip' + @json(request()->getPathInfo()) + location.search;
                showCameraWarning(`Kamera diblokir browser karena halaman dibuka lewat <b>${location.protocol}//${location.host}</b>. ` +
                    `<a href="${httpsUrl}" class="alert-link">Buka lewat https</a> untuk memakai kamera.`);
                return;
            }

            html5Qrcode = new Html5Qrcode('reader');

            try {
                await html5Qrcode.start({ facingMode: 'environment' }, {
                    fps: 10,
                    qrbox: (w, h) => {
                        let sisi = Math.floor(Math.min(w, h) * 0.7);
                        return { width: sisi, height: sisi };
                    }
                }, function(decodedText) {
                    html5Qrcode.pause(true);
                    // Kamera lanjut membaca kalau tidak ada carton yang menunggu disimpan;
                    // kalau ada, kamera baru lanjut setelah Simpan / Batal
                    prosesKode(decodedText, function(lanjut) {
                        if (lanjut && cameraOn && !cartonAktif) resumeCamera();
                    });
                });

                cameraOn = true;
                setCameraStatus();
            } catch (err) {
                let sebab = {
                    NotAllowedError: 'Izin kamera ditolak. Buka ikon gembok di address bar lalu izinkan Kamera.',
                    NotFoundError: 'Tidak ada kamera yang terdeteksi di perangkat ini.',
                    NotReadableError: 'Kamera sedang dipakai aplikasi lain.',
                    OverconstrainedError: 'Kamera belakang tidak tersedia di perangkat ini.',
                }[err?.name] ?? (err?.message ?? err);

                showCameraWarning('Gagal membuka kamera: ' + sebab);
            }
        }

        async function stopCamera() {
            if (html5Qrcode) {
                try {
                    await html5Qrcode.stop();
                    await html5Qrcode.clear();
                } catch (err) {}
            }
            html5Qrcode = null;
            cameraOn = false;
        }

        $('input[name="modeInput"]').on('change', function() {
            // Tombol ini hanya ada di langkah carton, jadi pallet sudah pasti aktif
            if (modeAktif() === 'kamera') {
                $('#panelManual').addClass('d-none');
                $('#panelKamera').removeClass('d-none');
                if (palletAktif && !tourActive) startCamera();
            } else {
                $('#panelKamera').addClass('d-none');
                $('#panelManual').removeClass('d-none');
                stopCamera();
                fokusInput();
            }
        });

        $(window).on('beforeunload', function() {
            if (cameraOn) stopCamera();
        });

        // Di HP keyboard tidak perlu langsung muncul
        if (window.matchMedia('(pointer: coarse)').matches) {
            $('#txtPallet').removeAttr('autofocus').trigger('blur');
        }

        // ---------------- Tur panduan ----------------
        var tourActive = false;
        var tourIndex = 0;
        var tourDemo = { aktif: false, pallet: false };

        var tourSteps = [
            {
                icon: 'fa-boxes',
                title: 'Selamat datang di Opname per Carton',
                text: 'Halaman ini untuk mencocokkan isi carton di gudang dengan data sistem. Cukup <b>scan pallet</b>, <b>scan carton</b>, cek qty, lalu <b>simpan</b>. Ikuti panduan singkat ini (± 1 menit).',
            },
            {
                target: '.oc-steps',
                icon: 'fa-shoe-prints',
                title: 'Alur kerja',
                text: 'Penunjuk ini menunjukkan langkah yang sedang aktif: <b>Scan Pallet → Scan Carton → Cek &amp; Simpan</b>. Langkah yang selesai berubah hijau.',
            },
            {
                target: '#stepPallet',
                icon: 'fa-pallet',
                title: '1. Scan No. Pallet',
                text: 'Scan QR pallet tempat carton berada. Bisa juga ketik sebagian nomornya, misal <kbd>1</kbd>, lalu pilih dari <b>rekomendasi</b> yang muncul (klik, atau panah ↑↓ lalu <kbd>Enter</kbd>).',
            },
            {
                target: '#palletAktifWrap',
                demo: true,
                icon: 'fa-check-circle',
                title: 'Pallet aktif',
                text: 'Pallet cukup di-scan <b>sekali</b>. Semua carton yang di-scan berikutnya tercatat di pallet ini. Pindah ke pallet lain? Tekan <b>Ganti</b>.',
            },
            {
                target: '#stepCarton',
                demo: true,
                icon: 'fa-box',
                title: '2. Scan No. Carton',
                text: 'Scan QR carton, isinya langsung muncul dari data opname acuan. Pilih <b>Scanner</b> (scanner gun / ketik) atau <b>Kamera</b> (kamera HP / tablet, halaman harus dibuka lewat https).<br><i class="fas fa-ban text-danger"></i> Carton yang <b>sudah diopname</b> di sesi ini akan <b>ditolak</b>.',
            },
            {
                target: ['#cardHasil .oc-tbl-wrap', '#cardHasil'],
                demo: true,
                icon: 'fa-box-open',
                title: '3. Cek isi carton',
                text: 'Hitung fisiknya. Kolom <b>Fisik</b> otomatis sama dengan <b>Sistem</b>, jadi cukup ubah yang beda: tekan <b>−</b> / <b>+</b>, ' +
                    '<b>ketuk angkanya</b> untuk membuka numpad (tablet / HP), atau ketik langsung di PC (<kbd>Tab</kbd> pindah ke size berikutnya).' +
                    ' Baris yang beda berwarna <span class="text-danger fw-bold">merah</span> dan selisihnya tampil di kolom ±.',
            },
            {
                target: '#btnSimpan',
                demo: true,
                icon: 'fa-save',
                title: '4. Simpan',
                text: 'Tekan <b>Simpan</b>. Pakai scanner? Cukup tekan <kbd>Enter</kbd> sekali lagi di kolom carton yang kosong. Lalu lanjut scan carton berikutnya.',
            },
            {
                target: ['#cardDone .oc-done:first', '#cardDone .oc-card-head'],
                icon: 'fa-clipboard-check',
                title: 'Sudah Diopname',
                text: 'Daftar carton yang sudah disimpan. Garis <span style="color:var(--rft-color)" class="fw-bold">hijau</span> = sesuai, <span class="text-danger fw-bold">merah</span> = selisih. Bisa dicari dan difilter <b>Selisih</b>.<br><b>Ada koreksi?</b> Tekan <i class="fas fa-trash-alt text-danger"></i> untuk menghapus carton itu, lalu scan ulang.',
            },
            {
                target: '#statRow',
                icon: 'fa-chart-bar',
                title: 'Ringkasan',
                text: 'Jumlah carton yang sudah diopname, total qty sistem &amp; fisik, dan berapa carton yang selisih. Angkanya ikut bertambah setiap kali menyimpan.',
            },
            {
                target: '#heroActions',
                icon: 'fa-flag-checkered',
                title: 'Dashboard & Selesai',
                text: '<b>Dashboard</b> menampilkan chart selisih, carton pindah pallet, dan carton yang belum di-scan. Kalau semua sudah beres, tekan <b>Selesai</b>; setelah itu sesi tidak bisa di-scan lagi.',
            },
            {
                target: '#btnPanduan',
                icon: 'fa-question-circle',
                title: 'Selesai!',
                text: 'Panduan ini bisa dibuka lagi kapan saja lewat tombol <b>Panduan</b>. Selamat bekerja!',
            },
        ];

        function startTour() {
            if (tourActive) return;

            tourActive = true;
            tutupSaran();
            document.activeElement?.blur();

            $('#tourDots').html(tourSteps.map(() => '<span></span>').join(''));
            $('#tour').removeClass('d-none');

            tourGo(0);
        }

        function endTour() {
            if (!tourActive) return;

            tourActive = false;
            $('#tour').addClass('d-none');
            pasangDemo(false);
            fokusInput();
        }

        // Data contoh supaya bagian isi carton bisa ditunjukkan sebelum ada scan (tidak disimpan)
        function pasangDemo(on) {
            if (on && !tourDemo.aktif && !cartonAktif) {
                tourDemo.aktif = true;
                tourDemo.pallet = !palletAktif;

                if (tourDemo.pallet) pasangPallet('A.1.1');

                tampilkanCarton({
                    no_carton: 'CONTOH-01',
                    no_pallet_sistem: 'A.1.1',
                    items: [
                        { id_so_det: 'd1', grade: 'A', buyer: 'CONTOH BUYER', ws: 'WS/CONTOH/01', styleno: 'STYLE-01', dest: 'EU', color: 'NAVY', size: 'S', product_item: 'TSHIRT', qty_sistem: 10 },
                        { id_so_det: 'd2', grade: 'A', buyer: 'CONTOH BUYER', ws: 'WS/CONTOH/01', styleno: 'STYLE-01', dest: 'EU', color: 'NAVY', size: 'M', product_item: 'TSHIRT', qty_sistem: 12 },
                        { id_so_det: 'd3', grade: 'A', buyer: 'CONTOH BUYER', ws: 'WS/CONTOH/01', styleno: 'STYLE-01', dest: 'EU', color: 'NAVY', size: 'L', product_item: 'TSHIRT', qty_sistem: 8 },
                    ],
                });

                // Contoh satu baris selisih
                $('.qty-fisik[data-idx="1"]').val(11);
                hitungTotal();
            } else if (!on && tourDemo.aktif) {
                tourDemo.aktif = false;
                cartonAktif = null;
                $('#cardHasil').addClass('d-none');

                if (tourDemo.pallet) {
                    tourDemo.pallet = false;
                    gantiPallet();
                }

                updateSteps();
            }
        }

        function tourGo(index) {
            if (index < 0) return;

            if (index >= tourSteps.length) {
                endTour();
                return;
            }

            tourIndex = index;

            let step = tourSteps[index];
            let last = index === tourSteps.length - 1;

            pasangDemo(!!step.demo);

            $('#tourIcon').html(`<i class="fas ${step.icon}"></i>`);
            $('#tourCount').text(`Panduan ${index + 1} / ${tourSteps.length}`);
            $('#tourTitle').text(step.title);
            $('#tourText').html(step.text + (step.demo && tourDemo.aktif ?
                '<br><span class="oc-tour-demo"><i class="fas fa-flask"></i> Data contoh, tidak disimpan</span>' : ''));
            $('#tourDots span').removeClass('is-active').eq(index).addClass('is-active');
            $('#tourPrev').toggleClass('invisible', index === 0);
            $('#tourNext').html(last ? 'Mulai <i class="fas fa-check"></i>' :
                index === 0 ? 'Mulai panduan <i class="fas fa-arrow-right"></i>' : 'Lanjut <i class="fas fa-arrow-right"></i>');

            let pop = document.getElementById('tourPop');
            pop.classList.remove('is-anim');
            void pop.offsetWidth;
            pop.classList.add('is-anim');

            // Target yang lebih tinggi dari setengah layar digulir ke atas, supaya kotak penjelasan muat di bawahnya
            let target = tourTarget();
            if (target) {
                let tinggi = target.getBoundingClientRect().height;
                target.scrollIntoView({ block: tinggi > window.innerHeight * .5 ? 'start' : 'center', behavior: 'smooth' });
            }

            tourPlace();
            setTimeout(tourPlace, 400);
        }

        // target boleh berupa daftar selector: dipakai yang pertama kali terlihat
        function tourTarget() {
            let step = tourSteps[tourIndex];
            if (!step || !step.target) return null;

            for (let sel of [].concat(step.target)) {
                let el = $(sel).filter(':visible')[0];
                if (el) return el;
            }
            return null;
        }

        // Posisikan sorotan di target & kotak penjelasan di bawah / atasnya
        function tourPlace() {
            if (!tourActive) return;

            let spot = $('#tourSpot');
            let pop = $('#tourPop');
            let vw = window.innerWidth;
            let vh = window.innerHeight;
            let pw = pop.outerWidth();
            let ph = pop.outerHeight();
            let target = tourTarget();

            if (!target) {
                spot.css({ top: vh / 2, left: vw / 2, width: 0, height: 0 });
                pop.css({ top: Math.max(12, (vh - ph) / 2), left: (vw - pw) / 2 });
                return;
            }

            let rect = target.getBoundingClientRect();
            let pad = 6;
            let gap = 14;
            let top = Math.max(4, rect.top - pad);
            let bottom = Math.min(vh - 4, rect.bottom + pad);

            spot.css({ top: top, left: rect.left - pad, width: rect.width + pad * 2, height: bottom - top });

            let popTop = bottom + gap + ph <= vh - 12 ? bottom + gap :
                top - gap - ph >= 12 ? top - gap - ph :
                vh - ph - 12;
            let popLeft = Math.min(Math.max(12, rect.left + rect.width / 2 - pw / 2), vw - pw - 12);

            pop.css({ top: popTop, left: popLeft });
        }

        $(window).on('resize scroll', tourPlace);

        // Selama tur: panah / Enter untuk pindah langkah, Esc untuk tutup; ketikan scanner diabaikan.
        // Dipasang di fase capture supaya jalan lebih dulu dari handler kolom scan.
        document.addEventListener('keydown', function(e) {
            if (!tourActive) return;

            if (e.key === 'ArrowRight' || e.key === 'Enter') tourGo(tourIndex + 1);
            else if (e.key === 'ArrowLeft') tourGo(tourIndex - 1);
            else if (e.key === 'Escape') endTour();

            e.preventDefault();
            e.stopPropagation();
        }, true);

        updateSteps();
    </script>
@endsection
