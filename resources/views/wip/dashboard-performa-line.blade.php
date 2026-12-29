@extends('layouts.index', ["containerFluid" => true])

@section('custom-link')
    <!-- Select2 -->
    <link rel="stylesheet" href="{{ asset('plugins/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css') }}">

    <style>
        .performa-line,
        .performa-line-modal,
        .performa-line-report {
            --pl-navy: #12224a;
            --pl-ink: #14213d;
            --pl-mute: #56657d;
            --pl-line: #e2e8f2;
            --pl-blue: #1d4ed8;
            --pl-primary: #4361d8;
            --pl-shadow: 0 1px 3px #1e3a6b14, 0 4px 14px #1e3a6b0d;

            /* warna status: kuat (judul), lembut (kotak & batang), latar + teks (label) */
            --pl-optimal: #16914f;
            --pl-optimal-soft: #3db07d;
            --pl-optimal-bg: #ddf3e6;
            --pl-optimal-text: #157341;
            --pl-cukup-soft: #f4cd78;
            --pl-cukup-bg: #fef0d2;
            --pl-cukup-text: #92400e;
            --pl-belum: #e0395a;
            --pl-belum-soft: #f2959f;
            --pl-belum-bg: #fde4e9;
            --pl-belum-text: #be1f41;

            color: var(--pl-ink);
            font-size: 14px;
            line-height: 1.5;
            font-variant-numeric: tabular-nums;
        }

        .performa-line h1,
        .performa-line h2,
        .performa-line h3,
        .performa-line p,
        .performa-line-modal h2,
        .performa-line-modal p {
            margin: 0;
        }

        /* ===== Header ===== */
        .pl-header {
            position: relative;
            overflow: hidden;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 16px 18px;
            border-radius: 12px;
            color: #fff;
            background: linear-gradient(100deg, #0f1f3d 0%, #1a3a94 32%, #1d4ed8 56%, #1577b4 78%, #16a39a 100%);
            box-shadow: 0 6px 18px #1d4ed830;
        }

        .pl-header::before,
        .pl-header::after {
            content: "";
            position: absolute;
            border-radius: 50%;
            background: #ffffff12;
            pointer-events: none;
        }

        .pl-header::before {
            width: 170px;
            height: 170px;
            right: 100px;
            top: 14px;
        }

        .pl-header::after {
            width: 210px;
            height: 210px;
            right: -50px;
            top: -110px;
        }

        .pl-header h1 {
            font-size: 21px;
            font-weight: 800;
            line-height: 1.25;
        }

        .pl-header p {
            font-size: 12.5px;
            color: #dbe6fb;
        }

        .pl-header-action {
            position: relative;
            z-index: 1;
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        /* ===== Tombol ===== */
        .pl-btn {
            height: 34px;
            padding: 0 16px;
            border: 1px solid #d3dceb;
            border-radius: 8px;
            background: #fff;
            color: var(--pl-ink);
            font-size: 13.5px;
            font-weight: 600;
        }

        .pl-btn-guide {
            background: #ffffff26;
            border-color: #ffffff66;
            color: #fff;
        }

        .pl-btn-guide:hover {
            background: #ffffff40;
        }

        .pl-btn-pdf {
            background: #cf2849;
            border-color: #f2959f;
            color: #fff;
        }

        .pl-btn-pdf:hover {
            background: #b01f3c;
        }

        .pl-btn-excel {
            background: #15803d;
            border-color: #6fd39a;
            color: #fff;
        }

        .pl-btn-toggle {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            height: 30px;
            padding: 0 12px;
            font-size: 13px;
            color: #1e3f9e;
            border-color: #b9c9ef;
            background: #eef3ff;
        }

        .pl-btn-toggle:hover {
            background: #dfe8ff;
        }

        .pl-segment {
            display: flex;
            flex-wrap: wrap;
            border: 1px solid #d3dceb;
            border-radius: 8px;
            overflow: hidden;
        }

        .pl-segment button {
            height: 30px;
            padding: 0 14px;
            border: 0;
            background: #fff;
            color: var(--pl-ink);
            font-size: 13px;
            font-weight: 500;
            white-space: nowrap;
        }

        .pl-segment button.active {
            background: var(--pl-primary);
            color: #fff;
        }

        /* ===== Filter standar penilaian ===== */
        .pl-filter {
            margin: 10px 0;
            border: 1px solid #c3d2f3;
            border-radius: 12px;
            overflow: hidden;
            background: #fff;
            box-shadow: var(--pl-shadow);
        }

        .pl-filter-header {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
            padding: 9px 14px;
            border-bottom: 1px solid #d3dff6;
            background: linear-gradient(90deg, #dfe9ff, #eef4ff 60%, #e3f6f5);
        }

        .pl-filter-header > div {
            flex: 1 1 220px;
        }

        .pl-filter-header h2 {
            font-size: 15px;
            font-weight: 700;
            line-height: 1.3;
        }

        .pl-filter-header p {
            font-size: 12.5px;
            color: #43526c;
        }

        .pl-filter-icon {
            display: grid;
            place-items: center;
            width: 32px;
            height: 32px;
            border-radius: 9px;
            background: var(--pl-primary);
            color: #fff;
        }

        .pl-filter-status {
            padding: 4px 12px;
            border-radius: 99px;
            font-size: 12.5px;
            font-weight: 700;
        }

        .pl-filter-status.is-applied {
            background: var(--pl-optimal-bg);
            color: var(--pl-optimal-text);
        }

        .pl-filter-status.is-changed {
            background: #ffe3a8;
            color: #7a3e00;
        }

        .pl-filter-status.is-invalid {
            background: var(--pl-belum-bg);
            color: var(--pl-belum-text);
        }

        .pl-filter-body {
            display: flex;
            flex-wrap: wrap;
            align-items: stretch;
            gap: 10px;
            padding: 12px 14px;
        }

        .pl-step {
            --pl-accent: #1d4ed8;
            flex: 1 1 auto;
            display: flex;
            flex-direction: column;
            gap: 8px;
            padding: 9px 12px 11px;
            border: 1.5px solid color-mix(in srgb, var(--pl-accent) 34%, #fff);
            border-radius: 11px;
            background: color-mix(in srgb, var(--pl-accent) 6%, #fff);
        }

        .pl-step-buyer {
            --pl-accent: #0f766e;
            flex: 1 1 180px;
        }

        .pl-step-days {
            --pl-accent: #7c3aed;
        }

        .pl-step-optimal {
            --pl-accent: #157341;
        }

        .pl-step-belum {
            --pl-accent: #cf2849;
        }

        .pl-step-title {
            display: flex;
            align-items: center;
            gap: 7px;
            font-size: 13.5px;
            font-weight: 700;
            color: color-mix(in srgb, var(--pl-accent) 85%, #14213d);
        }

        .pl-step-title span {
            display: grid;
            place-items: center;
            width: 22px;
            height: 22px;
            border-radius: 50%;
            background: var(--pl-accent);
            color: #fff;
            font-size: 12px;
        }

        .pl-step-input {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
            font-size: 13.5px;
            font-weight: 600;
        }

        .pl-step-input label {
            display: flex;
            align-items: center;
            gap: 7px;
            margin: 0;
            font-weight: 600;
        }

        .pl-step-input input[type=date],
        .pl-stepper {
            height: 38px;
            border: 1.5px solid color-mix(in srgb, var(--pl-accent) 50%, #fff);
            border-radius: 9px;
            background: #fff;
            color: var(--pl-ink);
        }

        .pl-step-input input[type=date] {
            width: 130px;
            padding: 0 6px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
        }

        /* Select2 buyer disamakan dengan isian lain di filter */
        .pl-step-input .select2-container {
            min-width: 150px;
        }

        .pl-step-input .select2-container .select2-selection--single {
            height: 38px !important;
            border: 1.5px solid color-mix(in srgb, var(--pl-accent) 50%, #fff);
            border-radius: 9px;
        }

        .pl-step-input .select2-container .select2-selection--single .select2-selection__rendered {
            color: var(--pl-ink);
            font-size: 14px;
            font-weight: 700;
            line-height: 35px;
        }

        .pl-step-input input[type=date]:hover,
        .pl-step-input .select2-container .select2-selection--single:hover,
        .pl-stepper:hover {
            border-color: var(--pl-accent);
        }

        .pl-step-input input[type=date]:focus,
        .pl-step-input .select2-container--focus .select2-selection--single,
        .pl-step-input .select2-container--open .select2-selection--single,
        .pl-stepper:focus-within {
            border-color: var(--pl-accent);
            outline: 0;
            box-shadow: 0 0 0 3px color-mix(in srgb, var(--pl-accent) 22%, transparent);
        }

        .pl-step-note {
            font-size: 12px;
            color: #43526c;
        }

        .pl-step-note b {
            color: #7a4a06;
        }

        .pl-standard {
            display: flex;
            align-items: center;
            gap: 8px;
            white-space: nowrap;
        }

        .pl-stepper {
            display: flex;
            overflow: hidden;
        }

        .pl-stepper button {
            width: 25px;
            padding: 0;
            border: 0;
            background: none;
            color: var(--pl-accent);
            font-size: 18px;
            font-weight: 600;
        }

        .pl-stepper button:hover {
            background: color-mix(in srgb, var(--pl-accent) 13%, #fff);
        }

        .pl-stepper .pl-operator {
            width: 33px;
            background: var(--pl-accent);
            color: #fff;
            font-weight: 700;
        }

        .pl-stepper .pl-operator:hover {
            background: color-mix(in srgb, var(--pl-accent) 82%, #000);
        }

        .pl-stepper input {
            width: 40px;
            padding: 0;
            border: 0;
            outline: 0;
            color: var(--pl-ink);
            font-size: 16px;
            font-weight: 800;
            text-align: center;
            appearance: textfield;
            -moz-appearance: textfield;
        }

        .pl-stepper input::-webkit-inner-spin-button {
            display: none;
        }

        .pl-stepper.is-invalid {
            border-color: var(--pl-belum);
            box-shadow: 0 0 0 3px #e0395a40;
        }

        .pl-stepper.is-invalid .pl-operator {
            background: var(--pl-belum);
        }

        .pl-btn-apply {
            flex: 1 1 130px;
            min-height: 46px;
            border: 0;
            border-radius: 11px;
            background: linear-gradient(120deg, #4361d8, #1d4ed8);
            color: #fff;
            font-size: 15.5px;
            font-weight: 700;
            animation: pl-pulse 1.6s ease-in-out infinite;
        }

        .pl-btn-apply:disabled {
            background: #e3e9f3;
            color: #5a6980;
            animation: none;
        }

        @keyframes pl-pulse {
            0%, 100% {
                box-shadow: 0 0 0 0 #4361d866;
            }

            50% {
                box-shadow: 0 0 0 7px #4361d800, 0 6px 16px #1d4ed855;
            }
        }

        .pl-filter-warning {
            margin: 0 14px 12px;
            padding: 8px 12px;
            border: 1px solid #f5b9c5;
            border-left: 4px solid var(--pl-belum);
            border-radius: 8px;
            background: #fff1f3;
            color: #7d1830;
            font-size: 13px;
        }

        .pl-filter-warning ul {
            margin: 2px 0 0;
            padding-left: 18px;
        }

        /* ===== Kartu ringkasan ===== */
        .pl-kpi {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
        }

        .pl-kpi-label {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .pl-kpi-value {
            font-weight: 800;
            line-height: 1.2;
        }

        .pl-kpi-value small {
            font-size: 13px;
            font-weight: 500;
            color: var(--pl-mute);
        }

        .pl-kpi-item.is-optimal {
            --pl-accent: #157341;
        }

        .pl-kpi-item.is-belum {
            --pl-accent: #cf2849;
        }

        .pl-kpi-item.is-eff {
            --pl-accent: #12224a;
        }

        .pl-kpi-item.is-rft {
            --pl-accent: #0369a1;
        }

        .pl-kpi-item .pl-kpi-value {
            color: var(--pl-accent);
        }

        .performa-line .pl-kpi {
            gap: 10px;
        }

        .performa-line .pl-kpi-item {
            padding: 11px 14px 12px;
            border: 1px solid color-mix(in srgb, var(--pl-accent) 22%, #fff);
            border-top: 2px solid var(--pl-accent);
            border-radius: 12px;
            background: linear-gradient(110deg, color-mix(in srgb, var(--pl-accent) 13%, #fff), #fff 72%);
            box-shadow: var(--pl-shadow);
        }

        .performa-line .pl-kpi-label {
            margin-bottom: 3px;
            color: color-mix(in srgb, var(--pl-accent) 80%, #14213d);
            font-size: 12.5px;
            font-weight: 600;
        }

        .performa-line .pl-kpi-value {
            font-size: 25px;
        }

        .pl-kpi-icon {
            display: grid;
            place-items: center;
            width: 24px;
            height: 24px;
            border-radius: 7px;
            background: color-mix(in srgb, var(--pl-accent) 12%, #fff);
            color: var(--pl-accent);
            font-size: 12px;
        }

        .pl-summary {
            margin: 10px 0 !important;
            padding: 9px 14px;
            border-left: 4px solid var(--pl-blue);
            border-radius: 10px;
            background: #fff;
            box-shadow: var(--pl-shadow);
            font-weight: 600;
        }

        /* ===== Kartu isi ===== */
        .pl-card {
            margin-bottom: 10px;
            padding: 12px 16px;
            border-top: 2px solid var(--pl-blue);
            border-radius: 12px;
            background: #fff;
            box-shadow: var(--pl-shadow);
        }

        .pl-card-header {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-end;
            gap: 10px 18px;
            margin-bottom: 6px;
        }

        .pl-card-header > div:first-child {
            flex: 1 1 300px;
        }

        .pl-card-header h2 {
            font-size: 15px;
            font-weight: 700;
            line-height: 1.5;
        }

        .pl-card-header p {
            font-size: 12px;
            color: var(--pl-mute);
        }

        .pl-card.is-collapsed .pl-card-header {
            align-items: center;
            margin-bottom: 0;
        }

        .pl-card.is-collapsed .pl-card-header p,
        .pl-card.is-collapsed .pl-legend,
        .pl-card.is-collapsed .pl-segment,
        .pl-card.is-collapsed .pl-card-body {
            display: none;
        }

        .pl-card.is-collapsed .pl-btn-toggle {
            background: var(--pl-primary);
            border-color: var(--pl-primary);
            color: #fff;
        }

        .pl-card.is-collapsed .pl-btn-toggle i {
            transform: rotate(180deg);
        }

        .pl-chart-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0 10px;
        }

        .pl-chart-row > *,
        .pl-line-grid > * {
            min-width: 0;
        }

        .pl-chart-row .pl-card-header {
            margin-bottom: 2px;
        }

        .pl-chart-row .pl-card-header > div:first-child {
            flex: 1 1 auto;
        }

        .performa-line svg,
        .performa-line-report svg {
            display: block;
            width: 100%;
        }

        .pl-note {
            margin: 10px 0 18px !important;
            font-size: 12px;
            color: var(--pl-mute);
        }

        .pl-empty {
            padding: 18px 0;
            color: var(--pl-mute);
        }

        /* ===== Label status & legenda ===== */
        .pl-tag {
            display: inline-block;
            padding: 1px 8px;
            border-radius: 6px;
            background: var(--pl-cukup-bg);
            color: var(--pl-cukup-text);
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
        }

        .pl-tag.is-optimal {
            background: var(--pl-optimal-bg);
            color: var(--pl-optimal-text);
        }

        .pl-tag.is-belum {
            background: var(--pl-belum-bg);
            color: var(--pl-belum-text);
        }

        .pl-legend {
            display: flex;
            flex-wrap: wrap;
            gap: 4px 16px;
            font-size: 12.5px;
            color: var(--pl-mute);
        }

        .pl-legend span {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .pl-legend i {
            width: 18px;
            height: 12px;
            border-radius: 3px;
        }

        .pl-legend i.is-line {
            width: 16px;
            height: 3px;
        }

        .pl-legend i.is-eff {
            background: #12224a;
        }

        .pl-legend i.is-rft {
            background: #0284c7;
        }

        .pl-legend i.is-optimal,
        .pl-rank-bar .is-optimal,
        .pl-map-cell.is-optimal {
            background: var(--pl-optimal-soft);
        }

        .pl-legend i.is-cukup,
        .pl-map-cell.is-cukup {
            background: var(--pl-cukup-soft);
        }

        .pl-legend i.is-belum,
        .pl-rank-bar .is-belum,
        .pl-map-cell.is-belum {
            background: var(--pl-belum-soft);
        }

        .pl-legend i.is-off {
            background: linear-gradient(#b3bfd1, #b3bfd1) center / 8px 2px no-repeat;
        }

        /* ===== Ranking ===== */
        .pl-ranking {
            display: grid;
            align-items: end;
            gap: 18px;
        }

        .pl-ranking.is-wide {
            grid-template-columns: minmax(270px, 23%) minmax(0, 1fr);
        }

        .pl-podium {
            display: grid;
            grid-template-columns: 1fr 1.12fr 1fr;
            align-items: end;
            gap: 8px;
        }

        .pl-ranking:not(.is-wide) .pl-podium {
            width: 100%;
            max-width: 560px;
            margin: auto;
        }

        .pl-podium-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 0;
            border: 0;
            background: none;
            color: inherit;
            font-size: 12.5px;
            line-height: 1.3;
        }

        .pl-podium-item > b {
            font-size: 15px;
        }

        .pl-podium-item > small {
            min-height: 32px;
            font-size: 12px;
            color: #4d5c70;
        }

        .pl-podium-avatar {
            display: grid;
            place-items: center;
            width: 50px;
            height: 50px;
            margin-bottom: 5px;
            border: 4px solid var(--pl-medal);
            border-radius: 50%;
            background: #fff;
            color: var(--pl-navy);
            font-size: 16px;
            font-weight: 700;
        }

        .pl-podium-stand {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            width: 100%;
            height: var(--pl-stand);
            padding: 8px 4px 10px;
            border-radius: 10px 10px 4px 4px;
            background: linear-gradient(180deg, var(--pl-medal), var(--pl-medal-soft));
            color: var(--pl-navy);
            font-size: 13px;
            font-weight: 700;
        }

        .pl-podium-stand strong {
            font-size: 34px;
            font-weight: 800;
            line-height: 1;
        }

        .pl-podium-stand small {
            display: block;
            font-size: 12px;
            font-weight: 500;
        }

        .pl-podium-1 {
            --pl-medal: #f3c23c;
            --pl-medal-soft: #fbe08d;
            --pl-stand: 150px;
        }

        .pl-podium-2 {
            --pl-medal: #b4c2d3;
            --pl-medal-soft: #dfe6ee;
            --pl-stand: 118px;
        }

        .pl-podium-3 {
            --pl-medal: #dd9a66;
            --pl-medal-soft: #f3cdb0;
            --pl-stand: 98px;
        }

        .pl-podium-1 .pl-podium-avatar {
            width: 64px;
            height: 64px;
            font-size: 20px;
        }

        .pl-rank-groups {
            display: grid;
            gap: 12px;
        }

        .pl-ranking.is-wide .pl-rank-groups {
            display: flex;
            align-items: stretch;
            gap: 10px;
        }

        .pl-rank-group {
            min-width: 0;
            padding: 0 12px 9px;
            border-radius: 10px;
        }

        .pl-rank-group.is-optimal {
            --pl-group: var(--pl-optimal);
            background: #effaf3;
        }

        .pl-rank-group.is-belum {
            --pl-group: var(--pl-belum);
            background: #fff1f4;
        }

        .pl-rank-group h3 {
            display: flex;
            justify-content: space-between;
            margin: 0 -12px 8px;
            padding: 6px 12px;
            border-radius: 10px 10px 0 0;
            background: var(--pl-group);
            color: #fff;
            font-size: 14px;
            font-weight: 700;
            line-height: 1.5;
        }

        .pl-rank-group h3 span {
            font-weight: 500;
        }

        .pl-rank-list {
            display: grid;
            grid-auto-flow: column;
            grid-template-columns: repeat(var(--pl-cols), minmax(0, 1fr));
            grid-template-rows: repeat(var(--pl-rows), auto);
            gap: 3px 22px;
        }

        .pl-rank-row {
            display: grid;
            grid-template-columns: 26px 50px minmax(0, 1fr) auto;
            align-items: center;
            gap: 7px;
            height: 23px;
            padding: 0;
            border: 0;
            border-radius: 6px;
            background: none;
            color: inherit;
            font-size: 12.5px;
            text-align: left;
        }

        .pl-rank-row:hover {
            background: #fff;
        }

        .pl-rank-row > b {
            white-space: nowrap;
        }

        .pl-rank-number {
            border-radius: 6px;
            background: var(--pl-group);
            color: #fff;
            font-size: 11.5px;
            font-weight: 700;
            line-height: 19px;
            text-align: center;
        }

        .pl-rank-bar {
            display: flex;
            gap: 1px;
            height: 15px;
            border-radius: 4px;
            overflow: hidden;
            background: #e4eaf4;
        }

        .pl-rank-value {
            min-width: 124px;
            font-weight: 600;
            text-align: right;
            white-space: nowrap;
        }

        .pl-rank-value small {
            font-size: 12px;
            font-weight: 500;
            color: #4d5c70;
        }

        /* ===== Grafik per line ===== */
        .pl-line-grid {
            display: grid;
            grid-template-columns: repeat(var(--pl-cols), minmax(0, 1fr));
            gap: 10px;
            margin-top: 8px;
        }

        .pl-line-card {
            border: 1px solid #d5dfef;
            border-radius: 12px;
            overflow: hidden;
            background: #fff;
            box-shadow: var(--pl-shadow);
            cursor: pointer;
        }

        .pl-line-card:hover {
            border-color: #7f9de6;
            box-shadow: 0 4px 16px #1d4ed826;
        }

        .pl-line-title {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 7px 12px;
            background: linear-gradient(100deg, #12224a, #1d47b8);
        }

        .pl-line-title.is-optimal {
            background: linear-gradient(100deg, #0d4f2b, #15803d);
        }

        .pl-line-title.is-belum {
            background: linear-gradient(100deg, #8f1530, #cf2849);
        }

        .pl-line-title button {
            padding: 0;
            border: 0;
            background: none;
            color: #fff;
            font-size: 14px;
            font-weight: 700;
        }

        .pl-line-body {
            display: grid;
            grid-template-columns: 92px minmax(0, 1fr);
            align-items: center;
            padding: 8px 10px 8px 6px;
        }

        .pl-leader {
            padding: 0 4px;
            font-size: 12.5px;
            font-weight: 600;
            line-height: 1.3;
            text-align: center;
            overflow-wrap: anywhere;
        }

        .pl-avatar {
            display: grid;
            place-items: center;
            width: 56px;
            height: 56px;
            border: 1px solid #c4d5f7;
            border-radius: 50%;
            background: #e5edfd;
            color: #1e40af;
            font-size: 18px;
            font-weight: 700;
        }

        /* Foto menutupi inisial, kalau fotonya tidak ada inisialnya yang tampil */
        .pl-avatar,
        .pl-podium-avatar {
            position: relative;
            overflow: hidden;
        }

        .pl-avatar img,
        .pl-podium-avatar img {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            background: #fff;
            object-fit: cover;
            opacity: 0;
        }

        .pl-avatar img.is-loaded,
        .pl-podium-avatar img.is-loaded {
            opacity: 1;
        }

        .pl-avatar img.is-loaded,
        .pl-podium-avatar img.is-loaded {
            cursor: zoom-in;
        }

        .pl-leader .pl-avatar {
            margin: 0 auto 6px;
        }

        /* ===== Preview foto leader ===== */
        .pl-photo-preview {
            position: fixed;
            inset: 0;
            z-index: 2100;
            display: none;
            place-content: center;
            justify-items: center;
            gap: 12px;
            padding: 16px;
            background: rgba(15, 23, 42, .8);
            color: #fff;
            text-align: center;
            cursor: zoom-out;
        }

        .pl-photo-preview.is-open {
            display: grid;
        }

        .pl-photo-preview img {
            width: min(380px, 85vw);
            max-height: 75vh;
            border-radius: 14px;
            background: #fff;
            object-fit: contain;
        }

        .pl-photo-preview b {
            font-size: 18px;
        }

        /* ===== Peta harian ===== */
        .pl-map {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px 36px;
        }

        .pl-map-row {
            display: grid;
            grid-template-columns: 52px 1fr 84px;
            align-items: center;
            gap: 8px;
            height: 25px;
            border-radius: 6px;
        }

        .pl-map-row:nth-child(5n+7) {
            margin-top: 8px;
        }

        .pl-map-row:not(.is-header):hover {
            background: #f1f5fc;
        }

        .pl-map-row button {
            padding: 0;
            border: 0;
            background: none;
            color: inherit;
            font-size: 13px;
            font-weight: 600;
            text-align: left;
            white-space: nowrap;
        }

        .pl-map-row button:hover {
            text-decoration: underline;
        }

        .pl-map-days {
            display: grid;
            grid-auto-flow: column;
            grid-auto-columns: 1fr;
        }

        .pl-map-date {
            font-size: 11px;
            color: var(--pl-mute);
            text-align: center;
        }

        .pl-map-total {
            font-size: 12px;
            color: #43526c;
            text-align: right;
            white-space: nowrap;
        }

        .pl-map-cell {
            height: 18px;
            margin: 0 1.5px;
            border-radius: 6px;
        }

        .pl-map-cell[data-day] {
            cursor: pointer;
        }

        .pl-map-cell[data-day]:hover {
            filter: brightness(.9);
        }

        /* hari berurutan dengan status sama disambung jadi satu batang */
        .pl-map-cell.join-prev {
            margin-left: 0;
            border-top-left-radius: 0;
            border-bottom-left-radius: 0;
            box-shadow: inset 1px 0 #ffffff8c;
        }

        .pl-map-cell.join-next {
            margin-right: 0;
            border-top-right-radius: 0;
            border-bottom-right-radius: 0;
        }

        /* hari tanpa output: strip pendek, atau garis tipis kalau diapit status yang sama */
        .pl-map-cell.is-off {
            background: linear-gradient(#cfd8e6, #cfd8e6) center / 6px 2px no-repeat;
        }

        .pl-map-cell[class*="through-"] {
            margin: 0;
            border-radius: 0;
            background: linear-gradient(var(--pl-through), var(--pl-through)) center / 100% 4px no-repeat;
        }

        .pl-map-cell.through-optimal {
            --pl-through: var(--pl-optimal-soft);
        }

        .pl-map-cell.through-cukup {
            --pl-through: var(--pl-cukup-soft);
        }

        .pl-map-cell.through-belum {
            --pl-through: var(--pl-belum-soft);
        }

        /* ===== Modal detail line ===== */
        .performa-line-modal .modal-dialog {
            max-width: 860px;
        }

        .performa-line-modal .modal-content {
            border: 0;
            border-top: 4px solid var(--pl-blue);
            border-radius: 16px;
        }

        .performa-line-modal .modal-body {
            padding: 24px;
        }

        .pl-detail-header {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 14px;
        }

        .pl-detail-header > div:nth-child(2) {
            flex: 1 1 220px;
        }

        .pl-detail-header h2 {
            font-size: 20px;
            font-weight: 700;
            line-height: 1.5;
        }

        .pl-detail-header p {
            font-size: 13px;
            color: var(--pl-mute);
        }

        .pl-detail-days {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin: 14px 0;
        }

        .pl-detail-days button {
            min-width: 31px;
            height: 30px;
            padding: 0 7px;
            border: 0;
            border-radius: 6px;
            background: #e6edf8;
            color: var(--pl-navy);
            font-size: 12.5px;
            font-weight: 600;
        }

        .pl-detail-days button.is-optimal {
            background: var(--pl-optimal-soft);
            color: #062e19;
        }

        .pl-detail-days button.is-cukup {
            background: var(--pl-cukup-soft);
            color: #4f3405;
        }

        .pl-detail-days button.is-belum {
            background: var(--pl-belum-soft);
            color: #5c0f20;
        }

        .pl-detail-days button.active {
            outline: 2px solid var(--pl-navy);
            outline-offset: 1px;
        }

        .pl-detail-total {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 8px;
            margin-bottom: 14px;
        }

        .pl-detail-total div {
            padding: 8px 12px;
            border-radius: 10px;
            background: #eef3fc;
            font-size: 12px;
            color: var(--pl-mute);
        }

        .pl-detail-total b {
            display: block;
            font-size: 21px;
            line-height: 1.25;
            color: var(--pl-ink);
        }

        .pl-style-row {
            display: grid;
            grid-template-columns: minmax(0, 1.5fr) minmax(0, 1.2fr) 74px 74px;
            align-items: center;
            gap: 5px 14px;
            padding: 8px 0;
            border-top: 1px solid var(--pl-line);
        }

        .pl-style-row.is-header {
            padding: 0 0 4px;
            border: 0;
            font-size: 12px;
            font-weight: 600;
            color: var(--pl-mute);
        }

        .pl-style-row.is-header span:nth-child(n+3) {
            text-align: center;
        }

        .pl-style-row .pl-tag {
            padding: 2px 9px;
            font-size: 13px;
            text-align: center;
        }

        .pl-style-name b {
            display: block;
            overflow-wrap: anywhere;
        }

        .pl-style-name small {
            font-size: 12px;
            color: var(--pl-mute);
        }

        .pl-style-output {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 52px;
            align-items: center;
            gap: 8px;
        }

        .pl-style-output b {
            text-align: right;
        }

        .pl-style-bar {
            height: 12px;
            border-radius: 4px;
            overflow: hidden;
            background: #edf1f6;
        }

        .pl-style-bar div {
            height: 100%;
            border-radius: 4px;
            background: #2563eb;
        }

        /* ===== Tooltip ===== */
        .pl-tooltip {
            position: fixed;
            z-index: 2000;
            display: none;
            padding: 8px 11px;
            border-radius: 8px;
            background: #14213d;
            color: #fff;
            font-size: 12.5px;
            white-space: pre-line;
            pointer-events: none;
        }

        /* ===== Layar kecil ===== */
        @media screen and (max-width: 900px) {
            .pl-chart-row,
            .pl-map {
                grid-template-columns: 1fr;
            }

            .performa-line .pl-kpi {
                grid-template-columns: 1fr 1fr;
            }
        }

        @media screen and (max-width: 600px) {
            .pl-step,
            .pl-btn-apply {
                flex-basis: 100%;
            }

            .pl-line-body {
                grid-template-columns: minmax(0, 1fr);
                padding: 8px 10px;
            }

            .pl-leader {
                display: flex;
                align-items: center;
                gap: 8px;
                margin-bottom: 6px;
            }

            .pl-leader .pl-avatar {
                width: 34px;
                height: 34px;
                margin: 0;
                font-size: 13px;
            }

            .pl-detail-total,
            .pl-style-row {
                grid-template-columns: 1fr 1fr;
            }

            .pl-style-row.is-header {
                display: none;
            }

            .pl-style-name,
            .pl-style-output {
                grid-column: 1 / -1;
            }

            .pl-style-row .pl-tag::before {
                content: attr(data-name) ' ';
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .pl-btn-apply {
                animation: none;
            }
        }

        /* ===== Report (Export PDF) ===== */
        @media screen {
            .performa-line-report {
                display: none;
            }
        }

        @page {
            size: A4 portrait;
            margin: 13mm 12mm;
        }

        @media print {
            * {
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }

            body {
                min-width: 0 !important;
                background: #fff !important;
            }

            .main-header,
            .main-footer,
            .offcanvas,
            .performa-line,
            .performa-line-modal,
            .pl-photo-preview,
            .pl-tooltip,
            .iziToast-wrapper {
                display: none !important;
            }

            .wrapper,
            .content-wrapper {
                min-height: 0 !important;
                padding: 0 !important;
                background: #fff !important;
            }

            .content,
            .content > .container-fluid {
                padding: 0 !important;
            }

            .pl-page + .pl-page {
                break-before: page;
            }

            .pl-page-header {
                display: flex;
                justify-content: space-between;
                gap: 20px;
                margin-bottom: 12px;
                padding-bottom: 8px;
                border-bottom: 2px solid var(--pl-navy);
            }

            .pl-page-header b {
                font-size: 22px;
                line-height: 1.2;
            }

            .pl-page-header div:last-child {
                font-size: 12.5px;
                color: var(--pl-mute);
                text-align: right;
            }

            .performa-line-report h2 {
                margin: 14px 0 4px;
                font-size: 15px;
                font-weight: 700;
            }

            .performa-line-report p {
                margin: 0 0 12px;
                font-size: 11.5px;
                color: var(--pl-mute);
            }

            .performa-line-report ul {
                margin: 0 0 12px;
                padding-left: 18px;
                font-size: 12.5px;
            }

            .pl-report-standard {
                display: grid;
                grid-template-columns: 1.15fr 1.15fr .8fr;
                gap: 3px 10px;
                margin-bottom: 14px;
                font-size: 12px;
                font-weight: 600;
            }

            .pl-report-standard > b {
                grid-column: 1 / -1;
                font-size: 13px;
            }

            .pl-report-standard div {
                padding: 5px 10px;
                border: 1px solid #d3dceb;
                border-left: 4px solid #7c3aed;
                border-radius: 6px;
            }

            .pl-report-standard div.is-optimal {
                border-left-color: var(--pl-optimal);
            }

            .pl-report-standard div.is-belum {
                border-left-color: var(--pl-belum);
            }

            .pl-report-standard span {
                display: block;
                font-size: 10.5px;
                font-weight: 500;
                color: var(--pl-mute);
            }

            .performa-line-report .pl-kpi-item {
                padding: 2px 12px;
                border-left: 1px solid var(--pl-line);
            }

            .performa-line-report .pl-kpi-item:first-child {
                padding-left: 0;
                border: 0;
            }

            .performa-line-report .pl-kpi-icon {
                display: none;
            }

            .performa-line-report .pl-kpi-label {
                font-size: 10.5px;
                white-space: nowrap;
                color: var(--pl-mute);
            }

            .performa-line-report .pl-kpi-value {
                font-size: 23px;
            }

            .performa-line-report .pl-ranking {
                gap: 14px;
            }

            .performa-line-report .pl-podium {
                width: 70%;
            }

            .performa-line-report .pl-podium-item > small {
                min-height: 0;
            }

            .performa-line-report .pl-podium-stand {
                padding: 5px 4px 6px;
            }

            .performa-line-report .pl-podium-stand strong {
                font-size: 24px;
            }

            .performa-line-report .pl-podium-1 {
                --pl-stand: 84px;
            }

            .performa-line-report .pl-podium-2 {
                --pl-stand: 70px;
            }

            .performa-line-report .pl-podium-3 {
                --pl-stand: 62px;
            }

            .performa-line-report .pl-rank-groups {
                gap: 6px;
            }

            .performa-line-report .pl-rank-group {
                padding-bottom: 4px;
            }

            .performa-line-report .pl-rank-group h3 {
                margin-bottom: 5px;
                padding: 4px 12px;
                font-size: 11.5px;
            }

            .performa-line-report .pl-rank-row {
                grid-template-columns: 22px 42px minmax(0, 1fr) 60px;
                height: 18px;
                font-size: 10.5px;
            }

            .performa-line-report .pl-rank-number {
                font-size: 9.5px;
                line-height: 15px;
            }

            .performa-line-report .pl-rank-bar {
                height: 11px;
            }

            .performa-line-report .pl-rank-value {
                min-width: 0;
            }

            .performa-line-report .pl-rank-value small {
                display: none;
            }

            .performa-line-report .pl-empty {
                margin: 0;
                padding: 0 0 4px;
                font-size: 11px;
            }

            .pl-report-charts {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 24px;
                margin-bottom: 10px;
            }

            .performa-line-report .pl-report-charts h2 {
                margin: 0 0 2px;
                font-size: 13px;
            }

            .performa-line-report .pl-legend {
                gap: 4px 12px;
                margin-bottom: 6px;
                font-size: 11px;
            }

            .performa-line-report .pl-map {
                grid-template-columns: 1fr;
                gap: 12px;
                margin-bottom: 18px;
            }

            .performa-line-report .pl-map-row {
                grid-template-columns: 50px 1fr 88px;
                height: 15.4px;
            }

            .performa-line-report .pl-map-row:nth-child(5n+7) {
                margin-top: 3px;
            }

            .performa-line-report .pl-map-row button {
                font-size: 11.5px;
                line-height: 1;
            }

            .performa-line-report .pl-map-cell {
                height: 13px;
            }

            /* AdminLTE menghapus semua box-shadow saat cetak, garis pemisah hari dikembalikan */
            .performa-line-report .pl-map-cell.join-prev {
                box-shadow: inset 1px 0 #ffffff8c !important;
            }

            .performa-line-report .pl-map-date {
                font-size: 8.5px;
            }

            .performa-line-report .pl-map-total {
                font-size: 11px;
            }
        }
    </style>
@endsection

@section('content')
    <div class="performa-line">
        <!-- Header -->
        <div class="pl-header">
            <div>
                <h1>Performa Line Sewing</h1>
                <p id="period-label"></p>
            </div>
            <div class="pl-header-action">
                <button type="button" class="pl-btn pl-btn-guide" id="btn-guide"><i class="fa fa-book-open"></i> Panduan</button>
                <button type="button" class="pl-btn pl-btn-pdf" id="btn-export-pdf"><i class="fa fa-file-pdf"></i> Export PDF</button>
                <button type="button" class="pl-btn pl-btn-excel" id="btn-export-excel"><i class="fa fa-file-excel"></i> Export Excel</button>
            </div>
        </div>

        <!-- Filter -->
        <div class="pl-filter">
            <div class="pl-filter-header">
                <span class="pl-filter-icon"><i class="fa fa-sliders"></i></span>
                <div>
                    <h2>Atur standar penilaian</h2>
                    <p>Isi 5 langkah ini, lalu klik Terapkan.</p>
                </div>
                <span class="pl-filter-status" id="filter-status" role="status"></span>
            </div>
            <div class="pl-filter-body">
                <div class="pl-step">
                    <div class="pl-step-title"><span>1</span> Pilih Periode</div>
                    <div class="pl-step-input">
                        <label>Dari <input type="date" id="date-from" value="{{ $from }}" max="{{ $to }}"></label>
                        <label>Sampai <input type="date" id="date-to" value="{{ $to }}" max="{{ $to }}"></label>
                    </div>
                </div>
                <div class="pl-step pl-step-buyer">
                    <div class="pl-step-title"><span>2</span> Pilih Buyer</div>
                    <div class="pl-step-input">
                        <select class="form-select select2bs4" id="buyer" aria-label="Buyer">
                            <option value="">Semua Buyer</option>
                            @foreach ($buyers as $buyer)
                                <option value="{{ $buyer->name }}">{{ $buyer->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="pl-step pl-step-days">
                    <div class="pl-step-title"><span>3</span> Minimal Berturut-turut</div>
                    <div class="pl-step-input">
                        <div class="pl-stepper">
                            <button type="button" data-target="min-days" data-step="-1" aria-label="Kurangi hari">&minus;</button>
                            <input type="number" id="min-days" min="1" step="1" value="5" aria-label="Minimal hari berturut-turut">
                            <button type="button" data-target="min-days" data-step="1" aria-label="Tambah hari">+</button>
                        </div>
                        hari
                    </div>
                </div>
                <div class="pl-step pl-step-optimal">
                    <div class="pl-step-title"><span>4</span> Standar Optimal</div>
                    <div class="pl-step-input">
                        <div class="pl-standard">
                            Eff
                            <div class="pl-stepper">
                                <button type="button" class="pl-operator" data-operator="optimal-eff" title="Klik untuk ganti tanda">&ge;</button>
                                <button type="button" data-target="optimal-eff" data-step="-5" aria-label="Kurangi Eff">&minus;</button>
                                <input type="number" id="optimal-eff" value="90" data-max="300" aria-label="Batas Eff Optimal (%)">
                                <button type="button" data-target="optimal-eff" data-step="5" aria-label="Tambah Eff">+</button>
                            </div>
                        </div>
                        <div class="pl-standard">
                            dan RFT
                            <div class="pl-stepper">
                                <button type="button" class="pl-operator" data-operator="optimal-rft" title="Klik untuk ganti tanda">&ge;</button>
                                <button type="button" data-target="optimal-rft" data-step="-1" aria-label="Kurangi RFT">&minus;</button>
                                <input type="number" id="optimal-rft" value="95" data-max="100" aria-label="Batas RFT Optimal (%)">
                                <button type="button" data-target="optimal-rft" data-step="1" aria-label="Tambah RFT">+</button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="pl-step pl-step-belum">
                    <div class="pl-step-title"><span>5</span> Standar Belum Optimal</div>
                    <div class="pl-step-input">
                        <div class="pl-standard">
                            Eff
                            <div class="pl-stepper">
                                <button type="button" class="pl-operator" data-operator="belum-eff" title="Klik untuk ganti tanda">&lt;</button>
                                <button type="button" data-target="belum-eff" data-step="-5" aria-label="Kurangi Eff">&minus;</button>
                                <input type="number" id="belum-eff" value="60" data-max="300" aria-label="Batas Eff Belum Optimal (%)">
                                <button type="button" data-target="belum-eff" data-step="5" aria-label="Tambah Eff">+</button>
                            </div>
                        </div>
                        <div class="pl-standard">
                            dan RFT
                            <div class="pl-stepper">
                                <button type="button" class="pl-operator" data-operator="belum-rft" title="Klik untuk ganti tanda">&lt;</button>
                                <button type="button" data-target="belum-rft" data-step="-1" aria-label="Kurangi RFT">&minus;</button>
                                <input type="number" id="belum-rft" value="90" data-max="100" aria-label="Batas RFT Belum Optimal (%)">
                                <button type="button" data-target="belum-rft" data-step="1" aria-label="Tambah RFT">+</button>
                            </div>
                        </div>
                        <p class="pl-step-note">Di antara dua standar ini otomatis <b>Cukup</b></p>
                    </div>
                </div>
                <button type="button" class="pl-btn-apply" id="btn-apply" disabled>Terapkan</button>
            </div>
            <div class="pl-filter-warning d-none" id="filter-warning" role="alert"></div>
        </div>

        <!-- Ringkasan -->
        <div class="pl-kpi" id="kpi"></div>
        <p class="pl-summary" id="summary"></p>

        <!-- Grafik harian -->
        <div class="pl-chart-row">
            <div class="pl-card">
                <div class="pl-card-header">
                    <div>
                        <h2>Tren Eff dan RFT Harian</h2>
                    </div>
                    <div class="pl-legend">
                        <span><i class="is-line is-eff"></i> Eff</span>
                        <span><i class="is-line is-rft"></i> RFT</span>
                    </div>
                </div>
                <div id="trend-chart"></div>
            </div>
            <div class="pl-card">
                <div class="pl-card-header">
                    <div>
                        <h2>Jumlah Line per Hari</h2>
                    </div>
                    <div class="pl-legend">
                        <span><i class="is-optimal"></i> Optimal</span>
                        <span><i class="is-belum"></i> Belum Optimal</span>
                    </div>
                </div>
                <div id="count-chart"></div>
            </div>
        </div>

        <!-- Ranking -->
        <div class="pl-card" id="ranking-card">
            <div class="pl-card-header">
                <div>
                    <h2>Ranking Perfoma Line</h2>
                    <p id="ranking-label"></p>
                </div>
                <div class="pl-legend">
                    <span><i class="is-optimal"></i> Optimal</span>
                    <span><i class="is-belum"></i> Belum Optimal</span>
                </div>
                <div class="pl-segment" id="ranking-mode">
                    <button type="button" class="active" data-mode="days">Hari Optimal</button>
                    <button type="button" data-mode="eff">Eff</button>
                    <button type="button" data-mode="rft">RFT</button>
                </div>
            </div>
            <div id="ranking"></div>
        </div>

        <!-- Grafik per line -->
        <div class="pl-card" id="line-card">
            <div class="pl-card-header">
                <div>
                    <h2>Grafik per Line</h2>
                    <p>Klik kartu untuk detail style, atau klik tanggalnya untuk detail hari itu. Garis putus-putus = hari terakhir leader sebelumnya. Angka merah = di bawah batas.</p>
                </div>
                <div class="pl-legend">
                    <span><i class="is-line is-eff"></i> Eff</span>
                    <span><i class="is-line is-rft"></i> RFT</span>
                </div>
                <div class="pl-segment" id="line-group"></div>
                <button type="button" class="pl-btn pl-btn-toggle" data-card="line-card"><i class="fa fa-chevron-up"></i> <span>Sembunyikan</span></button>
            </div>
            <div class="pl-card-body" id="line-charts"></div>
        </div>

        <!-- Peta harian -->
        <div class="pl-card" id="map-card">
            <div class="pl-card-header">
                <div>
                    <h2>Peta Harian Semua Line</h2>
                    <p>Klik kotak untuk detail style hari itu. Kolom kanan: Eff / RFT periode.</p>
                </div>
                <div class="pl-legend" id="map-legend"></div>
                <button type="button" class="pl-btn pl-btn-toggle" data-card="map-card"><i class="fa fa-chevron-up"></i> <span>Sembunyikan</span></button>
            </div>
            <div class="pl-card-body pl-map" id="daily-map"></div>
        </div>

        <p class="pl-note" id="note"></p>
    </div>

    <!-- Report, hanya tampil saat dicetak -->
    <div class="performa-line-report" id="report"></div>

    <!-- Detail Line Modal -->
    <div class="modal fade performa-line-modal" id="lineDetailModal" tabindex="-1" aria-label="Detail line" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-body" id="line-detail"></div>
            </div>
        </div>
    </div>

    <!-- Preview foto leader -->
    <div class="pl-photo-preview" id="photo-preview"></div>

    <div class="pl-tooltip" id="chart-tooltip"></div>

    <!-- Panduan -->
    @include('wip.partials.performa-line-guide')
@endsection

@section('custom-script')
    <!-- Select2 -->
    <script src="{{ asset('plugins/select2/js/select2.full.min.js') }}"></script>

    <script>
        $(document).ready(function () {
            /*
                Isi dashboardData (route dashboard-performa-line-data) :
                days    : ['2026-12-01', ...] hari yang ada output
                lines   : ['Line 01', ...]
                styles  : [[style, buyer], ...]
                leaders : per line, [[index hari mulai, nama leader, nik leader], ...]
                rows    : [index hari, index line, index style, output, menit produksi, menit tersedia, RFT (%) x output]
            */
            let dashboardData = null;

            const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            const WEEKDAYS = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
            const STATUS_LABEL = { optimal: 'Optimal', cukup: 'Cukup', belum: 'Belum Optimal' };
            const STATUS_ORDER = ['optimal', 'cukup', 'belum'];
            const EFF_COLOR = '#12224a';
            const RFT_COLOR = '#0284c7';

            const RANKING_MODE = {
                days: { label: 'porsi hari optimal terbanyak, lalu Eff periode', value: (line) => line.optimalDays / line.days.length },
                eff: { label: 'Eff periode tertinggi', value: (line) => line.total.eff },
                rft: { label: 'RFT periode tertinggi', value: (line) => line.total.rft },
            };

            // Klik tanda untuk bertukar : Optimal hanya ≥ / >, Belum Optimal hanya < / ≤
            const OPERATOR_SWAP = { '≥': '>', '>': '≥', '<': '≤', '≤': '<' };
            const STANDARD_KEYS = ['optimal-eff', 'optimal-rft', 'belum-eff', 'belum-rft'];
            const FILTER_KEYS = ['date-from', 'date-to', 'buyer', 'min-days', ...STANDARD_KEYS];

            // Tanda di layar (belum tentu dipakai), sedangkan "applied" = filter yang sudah diterapkan
            const operators = { 'optimal-eff': '≥', 'optimal-rft': '≥', 'belum-eff': '<', 'belum-rft': '<' };
            const applied = { operators: { ...operators } };

            let result = null;
            let rankingMode = 'days';
            let lineGroup = '';
            let lastChangedDate = 'date-to';

            // ===== Format =====
            function escapeHtml(text) {
                const entities = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' };

                return String(text).replace(/[&<>"]/g, (char) => entities[char]);
            }

            function formatNumber(value, decimal = 0) {
                return value.toLocaleString('id-ID', { minimumFractionDigits: decimal, maximumFractionDigits: decimal });
            }

            function formatPercent(value) {
                return formatNumber(value, 1) + '%';
            }

            function formatLimit(value) {
                return formatNumber(value, value % 1 ? 1 : 0) + '%';
            }

            function formatName(name) {
                return name.toLowerCase().replace(/(^|\s)\S/g, (char) => char.toUpperCase());
            }

            function formatNow() {
                const now = new Date();
                const pad = (number) => String(number).padStart(2, '0');

                return `${now.getDate()} ${MONTHS[now.getMonth()]} ${now.getFullYear()}, ${pad(now.getHours())}.${pad(now.getMinutes())}`;
            }

            function initials(name) {
                return escapeHtml(formatName(name).split(' ').filter(Boolean).map((word) => word[0]).slice(0, 2).join('')) || '-';
            }

            // Foto diambil dari tempat yang sama dengan Leader Sewing : "NIK NAMA.png"
            function leaderAvatar([, name, nik]) {
                const photo = `{{ env('EMPLOYEE_PHOTO_URL') ?: asset('../storage/employee_profile') }}/${encodeURIComponent(`${nik} ${name}`)}.png`;

                return initials(name) + (nik ? `<img src="${photo}" alt="" data-name="${escapeHtml(formatName(name))}" title="Klik untuk memperbesar" onload="this.classList.add('is-loaded')" onerror="this.remove()">` : '');
            }

            function joinList(items) {
                return items.length < 2 ? items.join('') : items.slice(0, -1).join(', ') + ' dan ' + items[items.length - 1];
            }

            function dayDate(day) {
                return new Date(dashboardData.days[day] + 'T00:00:00');
            }

            function dayLabel(day) {
                return dayDate(day).getDate() + ' ' + MONTHS[dayDate(day).getMonth()];
            }

            function dayFullLabel(day) {
                return WEEKDAYS[dayDate(day).getDay()] + ', ' + dayLabel(day);
            }

            function lineLabel(line) {
                return dashboardData.lines[line];
            }

            function periodLabel(separator = '–') {
                return `${dayLabel(result.from)} ${separator} ${dayLabel(result.to)} ${dayDate(result.to).getFullYear()}`;
            }

            function buyerLabel() {
                return applied.buyer ? 'Buyer ' + applied.buyer : 'Semua buyer';
            }

            function standardLabel(status) {
                const rule = (name, key) => `${name} ${applied.operators[key]} ${applied[key]}%`;

                return rule('Eff', status + '-eff') + ' dan ' + rule('RFT', status + '-rft');
            }

            // ===== Filter =====
            function readFilter(key) {
                const value = $('#' + key).val();

                return ['date-from', 'date-to', 'buyer'].includes(key) ? value : Number(value);
            }

            function isBuyerRow(row, buyer) {
                return !buyer || dashboardData.styles[row[2]][1] === buyer;
            }

            function normalizeDates() {
                let from = readFilter('date-from') || applied['date-from'] || @json($from);
                let to = readFilter('date-to') || applied['date-to'] || @json($to);

                if (from > to) {
                    if (lastChangedDate === 'date-from') {
                        to = from;
                    } else {
                        from = to;
                    }
                }

                $('#date-from').val(from);
                $('#date-to').val(to);
            }

            // Bilangan bulat, 1 sampai jumlah hari di periode. Kosong kembali ke 3
            function normalizeMinDays() {
                const periodDays = Math.round((new Date(readFilter('date-to')) - new Date(readFilter('date-from'))) / 86400000) + 1;
                const value = $('#min-days').val() === '' ? 3 : Math.round(readFilter('min-days'));

                $('#min-days').val(Math.min(periodDays || 1, Math.max(1, value)));
            }

            // Standar bentrok : satu nilai bisa masuk Optimal dan Belum Optimal sekaligus
            function standardConflicts() {
                return [['Eff', 'optimal-eff', 'belum-eff'], ['RFT', 'optimal-rft', 'belum-rft']].map(([name, optimalKey, belumKey]) => {
                    const optimal = readFilter(optimalKey);
                    const belum = readFilter(belumKey);
                    const inclusive = operators[optimalKey] === '≥' && operators[belumKey] === '≤';
                    const conflict = belum > optimal || (belum === optimal && inclusive);

                    $('#' + optimalKey + ', #' + belumKey).closest('.pl-stepper').toggleClass('is-invalid', conflict);

                    if (!conflict) {
                        return '';
                    }

                    const range = optimal === belum ? `tepat ${formatLimit(optimal)}` : `antara ${formatLimit(optimal)} dan ${formatLimit(belum)}`;
                    const suggestion = `${operators[optimalKey] === '≥' ? '<' : '≤'} ${formatLimit(optimal)}`;

                    return `<li><b>${name} ${range}</b> masuk Optimal dan juga Belum Optimal. Batas ${name} Belum Optimal seharusnya ${suggestion} atau lebih rendah.</li>`;
                }).join('');
            }

            // Mengembalikan true kalau isian filter boleh diterapkan
            function checkFilter() {
                const warnings = standardConflicts();
                const title = 'Standar bentrok';
                const changed = FILTER_KEYS.some((key) => readFilter(key) !== applied[key])
                    || STANDARD_KEYS.some((key) => operators[key] !== applied.operators[key]);

                $('#filter-warning')
                    .html(warnings ? `<b>${title}, belum bisa diterapkan</b><ul>${warnings}</ul>` : '')
                    .toggleClass('d-none', !warnings);

                $('#btn-apply').prop('disabled', Boolean(warnings) || !changed);

                $('#filter-status')
                    .toggleClass('is-invalid', Boolean(warnings))
                    .toggleClass('is-changed', !warnings && changed)
                    .toggleClass('is-applied', !warnings && !changed)
                    .text(warnings ? title : (changed ? 'Ada perubahan, klik Terapkan' : '✓ Sudah diterapkan'));

                return !warnings;
            }

            // Buyer tanpa output di periode ini dikembalikan ke Semua Buyer
            function checkBuyer() {
                const selected = readFilter('buyer');

                if (dashboardData.rows.some((row) => isBuyerRow(row, selected))) {
                    return;
                }

                $('#buyer').val('').trigger('change.select2');

                iziToast.info({
                    title: 'Info',
                    message: escapeHtml(selected) + ' tidak punya output di periode ini, ditampilkan semua buyer.',
                    position: 'topCenter'
                });
            }

            function commitFilter() {
                checkBuyer();

                $('#min-days').val(Math.min(readFilter('min-days'), dashboardData.days.length));

                FILTER_KEYS.forEach((key) => applied[key] = readFilter(key));
                Object.assign(applied.operators, operators);

                checkFilter();
                calculate();
                render();
            }

            function loadData() {
                const period = { from: readFilter('date-from'), to: readFilter('date-to') };

                $('#loading').removeClass('d-none');

                $.ajax({
                    url: "{{ route('dashboard-performa-line-data') }}",
                    type: "get",
                    data: period,
                    dataType: "json",
                    success: function (response) {
                        if (!response.rows.length) {
                            iziToast.warning({
                                title: 'Data kosong',
                                message: 'Tidak ada output di periode ini.',
                                position: 'topCenter'
                            });

                            return;
                        }

                        dashboardData = response;
                        dashboardData.period = period;

                        // Periode mengikuti hari pertama dan terakhir yang ada output, sama seperti Leader Sewing
                        $('#date-from').val(response.days[0]);
                        $('#date-to').val(response.days[response.days.length - 1]);

                        commitFilter();

                        $(document).trigger('performa-line:loaded');
                    },
                    error: function (jqXHR) {
                        console.error(jqXHR);

                        iziToast.error({
                            title: 'Error',
                            message: 'Data gagal dimuat, coba klik Terapkan lagi.',
                            position: 'topCenter'
                        });
                    },
                    complete: function () {
                        $('#loading').addClass('d-none');
                    }
                });
            }

            function applyFilter() {
                normalizeDates();
                normalizeMinDays();

                if (!checkFilter()) {
                    return;
                }

                // Data hanya diambil ulang kalau periodenya berubah
                if (!dashboardData || ['date-from', 'date-to'].some((key) => readFilter(key) !== applied[key])) {
                    loadData();
                } else {
                    commitFilter();
                }
            }

            // ===== Perhitungan =====
            function emptyTotal() {
                return { output: 0, minutesProduced: 0, minutesAvailable: 0, rftWeight: 0 };
            }

            function addRow(total, row) {
                total.output += row[3];
                total.minutesProduced += row[4];
                total.minutesAvailable += row[5];
                total.rftWeight += row[6];

                return total;
            }

            function withRate(total) {
                total.eff = total.minutesAvailable ? total.minutesProduced / total.minutesAvailable * 100 : 0;
                total.rft = total.output ? total.rftWeight / total.output : 0;

                return total;
            }

            function sumTotals(totals) {
                const sum = emptyTotal();

                totals.forEach((total) => Object.keys(emptyTotal()).forEach((key) => sum[key] += total[key]));

                return withRate(sum);
            }

            function meetsStandard(value, key) {
                switch (applied.operators[key]) {
                    case '≥': return value >= applied[key];
                    case '>': return value > applied[key];
                    case '≤': return value <= applied[key];
                    default: return value < applied[key];
                }
            }

            // Optimal dicek lebih dulu kalau dua standar tumpang tindih
            function statusOf(total) {
                if (meetsStandard(total.eff, 'optimal-eff') && meetsStandard(total.rft, 'optimal-rft')) {
                    return 'optimal';
                }

                if (meetsStandard(total.eff, 'belum-eff') && meetsStandard(total.rft, 'belum-rft')) {
                    return 'belum';
                }

                return 'cukup';
            }

            function countStatus(days, status) {
                return days.filter((day) => day.status === status).length;
            }

            // Hari dengan status sama di ujung daftar. Yang dihitung hari kerja line itu, jadi hari libur line tidak memutus
            function trailingDays(days, matches) {
                let count = 0;

                while (count < days.length && matches(days[days.length - 1 - count])) {
                    count++;
                }

                return count;
            }

            function buildLine(line, byDay) {
                const days = Object.values(byDay).sort((a, b) => a.day - b.day).map(withRate);

                days.forEach((day) => day.status = statusOf(day));

                const lastStatus = days[days.length - 1].status;
                const streak = trailingDays(days, (day) => day.status === lastStatus);
                const leaders = dashboardData.leaders[line];
                const leader = leaders[leaders.length - 1];

                return {
                    line,
                    byDay,
                    days,
                    streak,
                    leader: formatName(leader[1]),
                    avatar: leaderAvatar(leader),
                    total: sumTotals(days),
                    optimalDays: countStatus(days, 'optimal'),
                    // Optimal / Belum Optimal hanya kalau sudah berturut-turut sesuai minimal hari
                    group: lastStatus !== 'cukup' && streak >= applied['min-days'] ? lastStatus : 'cukup',
                    lastStatus,
                };
            }

            // Deret Optimal yang baru putus dalam 3 hari kerja terakhir line itu
            function findDroppedLines(lines) {
                return lines
                    .filter((line) => line.lastStatus !== 'optimal' && line.group !== 'belum')
                    .map((line) => {
                        const gap = trailingDays(line.days, (day) => day.status !== 'optimal');
                        const streak = trailingDays(line.days.slice(0, line.days.length - gap), (day) => day.status === 'optimal');

                        return { line, gap, streak };
                    })
                    .filter((item) => item.gap <= 3 && item.streak >= applied['min-days'])
                    .sort((a, b) => b.streak - a.streak);
            }

            function calculate() {
                const from = 0;
                const to = dashboardData.days.length - 1;
                const rows = dashboardData.rows.filter((row) => isBuyerRow(row, applied.buyer));
                const byLine = dashboardData.lines.map(() => ({}));

                rows.forEach((row) => {
                    const [day, line] = row;

                    byLine[line][day] = addRow(byLine[line][day] || { ...emptyTotal(), day }, row);
                });

                const lines = byLine
                    .map((byDay, line) => Object.keys(byDay).length ? buildLine(line, byDay) : null)
                    .filter(Boolean);

                result = {
                    from,
                    to,
                    rows,
                    lines,
                    total: sumTotals(lines.map((line) => line.total)),
                    optimal: lines.filter((line) => line.group === 'optimal'),
                    belum: lines.filter((line) => line.group === 'belum'),
                    dropped: findDroppedLines(lines),
                    daily: [],
                };

                for (let day = from; day <= to; day++) {
                    const lineDays = lines.map((line) => line.byDay[day]).filter(Boolean);

                    if (lineDays.length) {
                        result.daily.push({
                            day,
                            ...sumTotals(lineDays),
                            lineCount: lineDays.length,
                            optimal: countStatus(lineDays, 'optimal'),
                            belum: countStatus(lineDays, 'belum'),
                        });
                    }
                }
            }

            function rankLines(mode) {
                const value = RANKING_MODE[mode].value;

                return [...result.lines].sort((a, b) =>
                    STATUS_ORDER.indexOf(a.group) - STATUS_ORDER.indexOf(b.group)
                    || value(b) - value(a)
                    || b.total.eff - a.total.eff
                    || a.line - b.line
                );
            }

            // ===== Ringkasan =====
            function longestStreak(lines) {
                const streak = Math.max(...lines.map((line) => line.streak));
                const names = lines.filter((line) => line.streak === streak).map((line) => lineLabel(line.line));

                return `terlama ${joinList(names)} (${streak} hari)`;
            }

            function summarySentences() {
                const { optimal, belum, lines, to } = result;
                const minDays = applied['min-days'];

                return [
                    optimal.length
                        ? `${optimal.length} dari ${lines.length} line optimal minimal ${minDays} hari berturut-turut sampai ${dayLabel(to)}, ${longestStreak(optimal)}.`
                        : `Belum ada line yang optimal ${minDays} hari berturut-turut.`,
                    belum.length
                        ? `${belum.length} line belum optimal berturut-turut, ${longestStreak(belum)}.`
                        : `Tidak ada line yang belum optimal ${minDays} hari berturut-turut.`,
                ];
            }

            function kpiHtml() {
                const { optimal, belum, lines, total } = result;
                const lineCount = `<small>dari ${lines.length}</small>`;

                return [
                    { type: 'optimal', icon: 'fa-check', label: `Optimal ≥ ${applied['min-days']} hari`, value: `${optimal.length} ${lineCount}` },
                    { type: 'belum', icon: 'fa-exclamation', label: `Belum Optimal ≥ ${applied['min-days']} hari`, value: `${belum.length} ${lineCount}` },
                    { type: 'eff', icon: 'fa-gauge-high', label: 'Eff Periode', value: formatPercent(total.eff) },
                    { type: 'rft', icon: 'fa-shield-halved', label: 'RFT Periode', value: formatPercent(total.rft) },
                ].map((item) => `
                    <div class="pl-kpi-item is-${item.type}">
                        <div class="pl-kpi-label"><span class="pl-kpi-icon"><i class="fa ${item.icon}"></i></span> ${item.label}</div>
                        <div class="pl-kpi-value">${item.value}</div>
                    </div>
                `).join('');
            }

            function noteText() {
                const buyerNote = applied.buyer
                    ? ` Semua angka hanya menghitung output ${buyerLabel()}. Hari berturut-turut dihitung sampai hari terakhir line mengerjakan buyer ini.`
                    : '';

                return `Sumber: data Dashboard Leader Sewing. Line sample tidak dinilai. Hari berturut-turut dihitung per hari kerja line, jadi hari libur line tidak memutus deret. Eff = menit produksi ÷ menit tersedia; RFT dibobot dengan output.${buyerNote}`;
            }

            // ===== Grafik harian =====
            function polyline(points, color) {
                return `<polyline points="${points.map((point) => point.join(',')).join(' ')}" fill="none" stroke="${color}" stroke-width="2" stroke-linejoin="round"/>`;
            }

            function trendChart(width, height) {
                const daily = result.daily;
                const last = daily[daily.length - 1];
                const pad = { top: 10, right: 52, bottom: 20, left: 30 };
                const values = daily.flatMap((day) => [day.eff, day.rft]);
                const min = Math.floor((Math.min(...values) - 2) / 10) * 10;
                const max = Math.ceil((Math.max(...values) + 1) / 10) * 10;
                const step = max - min > 40 ? 20 : 10;
                const plotWidth = width - pad.left - pad.right - 8;
                const x = (index) => pad.left + 8 + plotWidth * (daily.length < 2 ? .5 : index / (daily.length - 1));
                const y = (value) => pad.top + (height - pad.top - pad.bottom) * (1 - (value - min) / (max - min));
                const lastX = x(daily.length - 1);
                const hoverWidth = daily.length < 2 ? width : x(1) - x(0);

                let grid = '';

                for (let value = min; value <= max; value += step) {
                    grid += `
                        <line x1="${pad.left}" x2="${width - pad.right + 8}" y1="${y(value)}" y2="${y(value)}" stroke="#e3e8ef"/>
                        <text x="${pad.left - 6}" y="${y(value) + 4}" text-anchor="end" font-size="11" fill="#5b6a7f">${value}</text>
                    `;
                }

                // Angka terakhir Eff dan RFT direnggangkan kalau terlalu berdekatan
                let effY = y(last.eff);
                let rftY = y(last.rft);

                if (Math.abs(effY - rftY) < 14) {
                    const middle = (effY + rftY) / 2;
                    const offset = last.eff >= last.rft ? -7 : 7;

                    effY = middle + offset;
                    rftY = middle - offset;
                }

                const series = (key, color) => polyline(daily.map((day, index) => [x(index), y(day[key])]), color)
                    + `<circle cx="${lastX}" cy="${y(last[key])}" r="4" fill="${color}" stroke="#fff" stroke-width="2"/>`;
                const lastValue = (value, valueY) => `<text x="${lastX + 9}" y="${valueY + 4}" font-size="12" font-weight="700" fill="#14233a">${formatPercent(value)}</text>`;

                return `
                    <svg viewBox="0 0 ${width} ${height}" role="img" aria-label="Tren Eff dan RFT Harian">
                        ${grid}
                        ${series('rft', RFT_COLOR)}
                        ${series('eff', EFF_COLOR)}
                        ${lastValue(last.eff, effY)}
                        ${lastValue(last.rft, rftY)}
                        ${daily.map((day, index) => `
                            <text x="${x(index)}" y="${height - 4}" text-anchor="middle" font-size="11" fill="#5b6a7f">${dayDate(day.day).getDate()}</text>
                            <rect x="${x(index) - hoverWidth / 2}" y="0" width="${hoverWidth}" height="${height}" fill="transparent" data-tooltip="${dayFullLabel(day.day)}\nEff ${formatPercent(day.eff)}\nRFT ${formatPercent(day.rft)}"/>
                        `).join('')}
                    </svg>
                `;
            }

            function countChart(width, height) {
                const daily = result.daily;
                const bottom = 20;
                const slot = width / daily.length;
                const barWidth = Math.min(30, slot - 6);
                const max = Math.max(1, ...daily.map((day) => day.optimal + day.belum));
                const unit = (height - 6 - bottom) / max;
                const fontSize = barWidth < 17 ? 9 : 11;
                const stacks = [
                    { key: 'belum', color: '#f2959f', text: '#5c0f20' },
                    { key: 'optimal', color: '#3db07d', text: '#062e19' },
                ];

                const bars = daily.map((day, index) => {
                    const x = index * slot + (slot - barWidth) / 2;
                    const center = x + barWidth / 2;
                    let y = height - bottom;
                    let html = '';

                    stacks.forEach((stack) => {
                        const barHeight = day[stack.key] * unit;

                        if (!barHeight) {
                            return;
                        }

                        y -= barHeight;
                        html += `<rect x="${x}" y="${y}" width="${barWidth}" height="${Math.max(1, barHeight - 2)}" rx="2" fill="${stack.color}"/>`;

                        if (barHeight > 10) {
                            html += `<text x="${center}" y="${y + barHeight / 2 + 3}" text-anchor="middle" font-size="${fontSize}" font-weight="600" fill="${stack.text}">${day[stack.key]}</text>`;
                        }
                    });

                    return html + `
                        <text x="${center}" y="${height - 4}" text-anchor="middle" font-size="11" fill="#5b6a7f">${dayDate(day.day).getDate()}</text>
                        <rect x="${index * slot}" y="0" width="${slot}" height="${height}" fill="transparent" data-tooltip="${dayFullLabel(day.day)} · ${day.lineCount} line jalan\nOptimal ${day.optimal}\nBelum Optimal ${day.belum}"/>
                    `;
                });

                return `<svg viewBox="0 0 ${width} ${height}" role="img" aria-label="Jumlah line optimal dan belum optimal per hari">${bars.join('')}</svg>`;
            }

            // ===== Ranking =====
            function rankingLabel() {
                const others = result.lines.length - result.optimal.length - result.belum.length;

                return `Optimal dan Belum Optimal: minimal ${applied['min-days']} hari berturut-turut sampai ${dayLabel(result.to)}. Urutan di tiap kategori: ${RANKING_MODE[rankingMode].label}.`
                    + (others ? ` ${others} line lainnya ada di peta harian.` : '');
            }

            function rankingValue(line) {
                return rankingMode === 'days' ? `${line.optimalDays}/${line.days.length} hari` : formatPercent(line.total[rankingMode]);
            }

            function podiumHtml(line, position) {
                if (!line) {
                    return '<span></span>';
                }

                return `
                    <button type="button" class="pl-podium-item pl-podium-${position}" data-line="${line.line}">
                        <span class="pl-podium-avatar">${line.avatar}</span>
                        <b>${lineLabel(line.line)}</b>
                        <small>${escapeHtml(line.leader)}</small>
                        <span class="pl-podium-stand">
                            <strong>${position}</strong>
                            <span>${rankingValue(line)}${rankingMode === 'days' ? `<small>Eff ${formatPercent(line.total.eff)}</small>` : ''}</span>
                        </span>
                    </button>
                `;
            }

            function rankingBar(line, max) {
                if (rankingMode !== 'days') {
                    return `<span class="is-${line.group}" style="width: ${line.total[rankingMode] / max * 100}%"></span>`;
                }

                return STATUS_ORDER.map((status) => {
                    const count = countStatus(line.days, status);

                    return count ? `<span class="is-${status}" style="flex: ${count}"></span>` : '';
                }).join('');
            }

            function rankingRow(line, position, max) {
                const tooltip = [
                    `${lineLabel(line.line)} · ${escapeHtml(line.leader)}`,
                    `Optimal ${countStatus(line.days, 'optimal')}, Belum Optimal ${countStatus(line.days, 'belum')} dari ${line.days.length} hari`,
                    `Eff ${formatPercent(line.total.eff)}`,
                    `RFT ${formatPercent(line.total.rft)}`,
                ].join('\n');

                return `
                    <button type="button" class="pl-rank-row" data-line="${line.line}" data-tooltip="${tooltip}">
                        <span class="pl-rank-number">${position}</span>
                        <b>${lineLabel(line.line)}</b>
                        <span class="pl-rank-bar">${rankingBar(line, max)}</span>
                        <span class="pl-rank-value">${rankingValue(line)}${rankingMode === 'days' ? `<small> · Eff ${Math.round(line.total.eff)}%</small>` : ''}</span>
                    </button>
                `;
            }

            // Line Cukup tidak ditampilkan, tapi nomor peringkat tetap dari semua line. wide = podium dan kategori berdampingan
            function rankingHtml(columns, wide = false) {
                const ranked = rankLines(rankingMode);
                const max = Math.max(...ranked.map((line) => line.total[rankingMode] || 0)) || 1;
                const groups = ['optimal', 'belum'].map((status) => ({ status, lines: ranked.filter((line) => line.group === status) }));
                const top = groups[0].lines;
                const columnsFor = (lines, rows) => Math.max(1, Math.ceil(lines.length / rows));

                let rows = 1;

                if (wide) {
                    while (groups.reduce((total, group) => total + columnsFor(group.lines, rows), 0) > columns) {
                        rows++;
                    }
                }

                const groupHtml = groups.map(({ status, lines }) => {
                    const groupColumns = wide ? columnsFor(lines, rows) : columns;
                    const list = lines.map((line) => rankingRow(line, ranked.indexOf(line) + 1, max)).join('');

                    return `
                        <div class="pl-rank-group is-${status}" style="flex: ${groupColumns}">
                            <h3>${STATUS_LABEL[status]} <span>${lines.length} line</span></h3>
                            ${lines.length
                                ? `<div class="pl-rank-list" style="--pl-cols: ${groupColumns}; --pl-rows: ${Math.ceil(lines.length / groupColumns)}">${list}</div>`
                                : '<p class="pl-empty">Tidak ada line.</p>'}
                        </div>
                    `;
                }).join('');

                return `
                    <div class="pl-ranking ${wide ? 'is-wide' : ''}">
                        <div class="pl-podium">
                            ${top.length
                                ? podiumHtml(top[1], 2) + podiumHtml(top[0], 1) + podiumHtml(top[2], 3)
                                : '<span></span><p class="pl-empty">Belum ada line Optimal.</p><span></span>'}
                        </div>
                        <div class="pl-rank-groups">${groupHtml}</div>
                    </div>
                `;
            }

            function renderRanking() {
                const width = $('#ranking').width() || 1100;

                if (width >= 1560) {
                    $('#ranking').html(rankingHtml(3, true));
                } else {
                    $('#ranking').html(rankingHtml(width >= 900 ? 3 : (width >= 560 ? 2 : 1)));
                }

                $('#ranking-label').text(rankingLabel());
            }

            // ===== Grafik per line =====
            function groupTag(line) {
                return `<span class="pl-tag is-${line.group}">${line.group === 'cukup' ? 'Cukup' : `${STATUS_LABEL[line.group]} ${line.streak} Hari`}</span>`;
            }

            // Pergantian leader : nama leader lama di hari terakhirnya, ditaruh di tempat paling jauh dari kedua garis
            function leaderMarks(line, x, y, top) {
                const leaders = dashboardData.leaders[line.line];
                const bottom = y(0);

                return leaders.slice(1).map(([startDay], index) => {
                    const position = line.days.filter((day) => day.day < startDay).length - 1;

                    if (position < 0 || startDay > result.to) {
                        return '';
                    }

                    const name = leaders[index][1].split(' ')[0];
                    const height = name.length * 6.4 + 8;
                    const obstacles = line.days.slice(Math.max(0, position - 1), position + 2).flatMap((day) => [y(day.eff), y(day.rft)]);

                    let center = bottom - height / 2 - 4;
                    let farthest = -1;

                    for (let candidate = bottom - height / 2 - 3; candidate >= top + height / 2; candidate -= 3) {
                        const distance = Math.min(...obstacles.map((obstacle) => Math.abs(obstacle - candidate)));

                        if (distance > farthest + 2) {
                            farthest = distance;
                            center = candidate;
                        }
                    }

                    return `
                        <line x1="${x(position)}" x2="${x(position)}" y1="${top}" y2="${bottom}" stroke="#7c3aed" stroke-dasharray="3 3"/>
                        <rect x="${x(position) - 7}" y="${center - height / 2}" width="14" height="${height}" rx="3" fill="#fff" stroke="#7c3aed"/>
                        <text transform="translate(${x(position) + 3.4},${center}) rotate(-90)" text-anchor="middle" font-size="9.5" font-weight="600" fill="#14233a">${escapeHtml(name)}</text>
                    `;
                }).join('');
            }

            function lineChart(line, width) {
                const days = line.days;
                const chartHeight = 132;
                const pad = { top: 8, right: 10, left: 34 };
                const max = Math.max(120, Math.ceil(Math.max(...days.flatMap((day) => [day.eff, day.rft])) / 40) * 40);
                const slot = (width - pad.left - pad.right) / days.length;
                const fontSize = slot < 17 ? 8 : (slot < 22 ? 9 : 10.5);
                const showNumbers = slot >= 15;
                const height = chartHeight + (showNumbers ? 48 : 18);
                const x = (index) => pad.left + slot * (index + .5);
                const y = (value) => pad.top + (chartHeight - pad.top - 4) * (1 - value / max);

                let grid = '';

                for (let value = 0; value <= max; value += 40) {
                    grid += `
                        <line x1="${pad.left}" x2="${width - pad.right}" y1="${y(value)}" y2="${y(value)}" stroke="#e3e8ef"/>
                        <text x="${pad.left - 6}" y="${y(value) + 3.5}" text-anchor="end" font-size="10" fill="#5b6a7f">${value}</text>
                    `;
                }

                const series = (key, color) => polyline(days.map((day, index) => [x(index), y(day[key])]), color)
                    + days.map((day, index) => `<circle cx="${x(index)}" cy="${y(day[key])}" r="2.6" fill="${color}"/>`).join('');

                // Angka merah = masuk batas Belum Optimal
                const numbers = (key, label, color, textY) => `
                    <text x="${pad.left - 6}" y="${textY}" text-anchor="end" font-size="10" font-weight="700" fill="${color}">${label}</text>
                    ${days.map((day, index) => {
                        const isBelow = meetsStandard(day[key], 'belum-' + key);

                        return `<text x="${x(index)}" y="${textY}" text-anchor="middle" font-size="${fontSize}" font-weight="${isBelow ? 700 : 400}" fill="${isBelow ? '#d11f45' : '#14233a'}">${formatNumber(day[key])}</text>`;
                    }).join('')}
                `;

                return `
                    <svg viewBox="0 0 ${width} ${height}" role="img" aria-label="Eff dan RFT harian ${lineLabel(line.line)}">
                        ${grid}
                        ${leaderMarks(line, x, y, pad.top)}
                        ${series('rft', RFT_COLOR)}
                        ${series('eff', EFF_COLOR)}
                        ${days.map((day, index) => `<text x="${x(index)}" y="${chartHeight + 13}" text-anchor="middle" font-size="${fontSize}" fill="#5b6a7f">${showNumbers || index % 2 === 0 ? dayDate(day.day).getDate() : ''}</text>`).join('')}
                        ${showNumbers ? numbers('eff', 'Eff', EFF_COLOR, chartHeight + 28) + numbers('rft', 'RFT', '#0369a1', chartHeight + 43) : ''}
                        ${days.map((day, index) => `<rect x="${x(index) - slot / 2}" y="0" width="${slot}" height="${height}" fill="transparent" data-day="${day.day}" data-tooltip="${lineLabel(line.line)} · ${dayFullLabel(day.day)}\nEff ${formatPercent(day.eff)}\nRFT ${formatPercent(day.rft)}\n${STATUS_LABEL[day.status]}"/>`).join('')}
                    </svg>
                `;
            }

            function renderLineCharts() {
                const width = $('#line-charts').width() || 1100;
                const columns = width >= 1380 ? 3 : (width >= 760 ? 2 : 1);
                const chartWidth = Math.floor((width - (columns - 1) * 10) / columns - (width < 560 ? 22 : 110));
                const ranked = rankLines(rankingMode);
                const lines = result.lines.filter((line) => !lineGroup || line.group === lineGroup);

                $('#line-group').html(['', ...STATUS_ORDER].map((status) => {
                    const count = result.lines.filter((line) => !status || line.group === status).length;

                    return `<button type="button" class="${status === lineGroup ? 'active' : ''}" data-group="${status}">${STATUS_LABEL[status] || 'Semua'} ${count}</button>`;
                }).join(''));

                if (!lines.length) {
                    $('#line-charts').html('<p class="pl-empty">Tidak ada line.</p>');

                    return;
                }

                const cards = lines.map((line) => `
                    <div class="pl-line-card" data-line="${line.line}">
                        <div class="pl-line-title is-${line.group}">
                            <button type="button">${lineLabel(line.line)} · Peringkat ${ranked.indexOf(line) + 1}</button>
                            ${groupTag(line)}
                        </div>
                        <div class="pl-line-body">
                            <div class="pl-leader"><span class="pl-avatar">${line.avatar}</span> ${escapeHtml(line.leader) || '-'}</div>
                            ${lineChart(line, chartWidth)}
                        </div>
                    </div>
                `);

                $('#line-charts').html(`<div class="pl-line-grid" style="--pl-cols: ${columns}">${cards.join('')}</div>`);
            }

            // ===== Peta harian =====
            function mapLegendHtml() {
                return `
                    <span><i class="is-optimal"></i> Optimal: ${escapeHtml(standardLabel('optimal'))}</span>
                    <span><i class="is-cukup"></i> Cukup</span>
                    <span><i class="is-belum"></i> Belum Optimal: ${escapeHtml(standardLabel('belum'))}</span>
                    <span><i class="is-off"></i> Tidak ada output</span>
                `;
            }

            // Status hari kerja terdekat sebelum (-1) atau sesudah (1) suatu hari
            function nearestStatus(line, day, direction) {
                for (let near = day + direction; near >= result.from && near <= result.to; near += direction) {
                    if (line.byDay[near]) {
                        return line.byDay[near].status;
                    }
                }

                return null;
            }

            function mapCell(line, day) {
                const total = line.byDay[day];
                const previous = nearestStatus(line, day, -1);
                const next = nearestStatus(line, day, 1);
                const title = `${lineLabel(line.line)} · ${dayFullLabel(day)}`;

                if (!total) {
                    const through = previous && previous === next ? `through-${previous}` : '';

                    return `<div class="pl-map-cell is-off ${through}" data-tooltip="${title}\nTidak ada output"></div>`;
                }

                const join = (previous === total.status ? 'join-prev ' : '') + (next === total.status ? 'join-next' : '');

                return `<div class="pl-map-cell is-${total.status} ${join}" data-line="${line.line}" data-day="${day}" data-tooltip="${title}\nEff ${formatPercent(total.eff)} · RFT ${formatPercent(total.rft)}\nOutput ${formatNumber(total.output)} pcs"></div>`;
            }

            function mapHtml() {
                const half = Math.ceil(result.lines.length / 2);
                const days = [];

                for (let day = result.from; day <= result.to; day++) {
                    days.push(day);
                }

                const header = `
                    <div class="pl-map-row is-header">
                        <span></span>
                        <div class="pl-map-days">${days.map((day) => `<div class="pl-map-date">${dayDate(day).getDate()}</div>`).join('')}</div>
                        <span class="pl-map-total">Eff / RFT</span>
                    </div>
                `;

                return [result.lines.slice(0, half), result.lines.slice(half)].map((lines) => `
                    <div>
                        ${header}
                        ${lines.map((line) => `
                            <div class="pl-map-row">
                                <button type="button" data-line="${line.line}">${lineLabel(line.line)}</button>
                                <div class="pl-map-days">${days.map((day) => mapCell(line, day)).join('')}</div>
                                <span class="pl-map-total">${formatNumber(line.total.eff)}% / ${formatNumber(line.total.rft)}%</span>
                            </div>
                        `).join('')}
                    </div>
                `).join('');
            }

            // ===== Report (Export PDF) =====
            function reportHeader(title) {
                return `
                    <div class="pl-page-header">
                        <div><b>${title}</b></div>
                        <div>
                            Nirwana Alabare Garment · ${escapeHtml(buyerLabel())}<br>
                            Periode ${periodLabel()}<br>
                            Ditarik <span class="report-time">${formatNow()}</span>
                        </div>
                    </div>
                `;
            }

            function reportHtml() {
                const sentences = summarySentences();

                if (result.dropped.length) {
                    const names = result.dropped.map(({ line, streak }) => `${lineLabel(line.line)} (setelah ${streak} hari optimal)`);

                    sentences.push(`Baru turun dari Optimal ke Cukup: ${joinList(names)}.`);
                }

                return `
                    <div class="pl-page">
                        ${reportHeader('Report Performa Line Sewing')}
                        <div class="pl-report-standard">
                            <b>Standar yang dipilih</b>
                            <div class="is-optimal"><span>Optimal</span>${escapeHtml(standardLabel('optimal'))}</div>
                            <div class="is-belum"><span>Belum Optimal</span>${escapeHtml(standardLabel('belum'))}</div>
                            <div><span>Minimal berturut-turut</span>${applied['min-days']} hari</div>
                        </div>
                        <ul>${sentences.map((sentence) => `<li>${sentence}</li>`).join('')}</ul>
                        <div class="pl-kpi">${kpiHtml()}</div>
                        <h2>Ranking performa line</h2>
                        <p>${rankingLabel()}</p>
                        ${rankingHtml(3)}
                    </div>
                    <div class="pl-page">
                        ${reportHeader('Tren dan peta harian')}
                        <div class="pl-report-charts">
                            <div>
                                <h2>Eff dan RFT Harian</h2>
                                <div class="pl-legend">
                                    <span><i class="is-line is-eff"></i> Eff</span>
                                    <span><i class="is-line is-rft"></i> RFT</span>
                                </div>
                                ${trendChart(370, 125)}
                            </div>
                            <div>
                                <h2>Jumlah Line per Hari</h2>
                                <div class="pl-legend">
                                    <span><i class="is-optimal"></i> Optimal</span>
                                    <span><i class="is-belum"></i> Belum Optimal</span>
                                </div>
                                ${countChart(370, 125)}
                            </div>
                        </div>
                        <div class="pl-legend">${mapLegendHtml()}</div>
                        <div class="pl-map">${mapHtml()}</div>
                        <p>${escapeHtml(noteText())}</p>
                    </div>
                `;
            }

            // Dicetak lewat dialog browser, judul halaman jadi nama file PDF
            function exportPdf() {
                if (!result) {
                    return;
                }

                const title = document.title;
                const buyer = applied.buyer ? ' ' + applied.buyer.replace(/[^\w ]+/g, ' ').trim() : '';

                document.title = `Report Performa Line ${periodLabel('-')}${buyer}`;
                window.print();
                document.title = title;
            }

            // Format Reward Proposal
            function exportExcel() {
                if (!result) {
                    return;
                }

                $('#loading').removeClass('d-none');

                $.ajax({
                    url: "{{ route('dashboard-performa-line-export') }}",
                    type: "get",
                    data: {
                        // Periode yang diminta saat memuat halaman, supaya angkanya sama persis
                        ...dashboardData.period,
                        buyer: applied.buyer,
                        min_days: applied['min-days'],
                        optimal_eff: applied['optimal-eff'],
                        optimal_eff_operator: applied.operators['optimal-eff'],
                        optimal_rft: applied['optimal-rft'],
                        optimal_rft_operator: applied.operators['optimal-rft'],
                    },
                    xhrFields: { responseType: 'blob' },
                    success: function (response) {
                        const buyer = applied.buyer ? ' ' + applied.buyer.replace(/[^\w ]+/g, ' ').trim() : '';
                        const link = document.createElement('a');

                        link.href = URL.createObjectURL(response);
                        link.download = `Reward Proposal ${periodLabel('-')}${buyer}.xlsx`;
                        link.click();

                        setTimeout(() => URL.revokeObjectURL(link.href), 5000);
                    },
                    error: function (jqXHR) {
                        console.error(jqXHR);

                        iziToast.error({
                            title: 'Error',
                            message: 'Export Excel gagal, coba lagi.',
                            position: 'topCenter'
                        });
                    },
                    complete: function () {
                        $('#loading').addClass('d-none');
                    }
                });
            }

            // ===== Modal detail line =====
            function leaderText(line, day) {
                const leaders = dashboardData.leaders[line.line];
                const periods = leaders.map((leader, index) => ({
                    name: formatName(leader[1]),
                    avatar: leaderAvatar(leader),
                    from: Math.max(leader[0], result.from),
                    to: Math.min(index + 1 < leaders.length ? leaders[index + 1][0] - 1 : result.to, result.to),
                })).filter((period) => period.from <= period.to && (day === null || (day >= period.from && day <= period.to)));

                if (periods.length < 2) {
                    const name = periods.length ? periods[0].name : line.leader;
                    const avatar = periods.length ? periods[0].avatar : line.avatar;

                    return { avatar, text: escapeHtml(name) || '-' };
                }

                return {
                    avatar: periods[periods.length - 1].avatar,
                    text: periods.map((period) => {
                        const range = period.from === period.to ? dayLabel(period.from) : `${dayLabel(period.from)} – ${dayLabel(period.to)}`;

                        return `${escapeHtml(period.name)} (${range})`;
                    }).join(', '),
                };
            }

            function rateTag(value, key, label) {
                let status = 'cukup';

                if (meetsStandard(value, 'optimal-' + key)) {
                    status = 'optimal';
                } else if (meetsStandard(value, 'belum-' + key)) {
                    status = 'belum';
                }

                return `<span class="pl-tag is-${status}" data-name="${label}">${formatPercent(value)}</span>`;
            }

            // Output per style (semua WS digabung)
            function styleTotals(lineIndex, day) {
                const styles = {};

                result.rows
                    .filter((row) => row[1] === lineIndex && (day === null || row[0] === day))
                    .forEach((row) => {
                        const style = row[2];

                        styles[style] = addRow(styles[style] || { ...emptyTotal(), style, days: new Set() }, row);
                        styles[style].days.add(row[0]);
                    });

                return Object.values(styles).map(withRate).sort((a, b) => b.output - a.output);
            }

            // day = null untuk seluruh periode
            function showLineDetail(lineIndex, day = null) {
                const line = result.lines.find((item) => item.line === lineIndex);
                const total = day === null ? line.total : line.byDay[day];
                const styles = styleTotals(lineIndex, day);
                const maxOutput = Math.max(1, ...styles.map((style) => style.output));
                const leader = leaderText(line, day);
                const position = rankLines(rankingMode).indexOf(line) + 1;

                $('#line-detail').html(`
                    <div class="pl-detail-header">
                        <span class="pl-avatar">${leader.avatar}</span>
                        <div>
                            <h2>${lineLabel(lineIndex)} · Peringkat ${position}</h2>
                            <p>Leader: <b>${leader.text}</b></p>
                        </div>
                        ${day === null ? groupTag(line) : `<span class="pl-tag is-${total.status}">${STATUS_LABEL[total.status]}</span>`}
                        <button type="button" class="pl-btn" data-bs-dismiss="modal">Tutup</button>
                    </div>
                    <div class="pl-detail-days">
                        <button type="button" class="${day === null ? 'active' : ''}" data-detail-line="${lineIndex}" data-detail-day="">Semua tanggal</button>
                        ${line.days.map((item) => `<button type="button" class="is-${item.status} ${item.day === day ? 'active' : ''}" data-detail-line="${lineIndex}" data-detail-day="${item.day}" title="${dayFullLabel(item.day)}: ${STATUS_LABEL[item.status]}">${dayDate(item.day).getDate()}</button>`).join('')}
                    </div>
                    <div class="pl-detail-total">
                        <div>${day === null ? 'Periode' : 'Tanggal'}<b>${day === null ? `${dayLabel(result.from)} – ${dayLabel(result.to)}` : dayLabel(day)}</b></div>
                        <div>Output<b>${formatNumber(total.output)} pcs</b></div>
                        <div>Eff<b>${formatPercent(total.eff)}</b></div>
                        <div>RFT<b>${formatPercent(total.rft)}</b></div>
                    </div>
                    <div class="pl-style-row is-header">
                        <span>Style (${styles.length})</span>
                        <span>Output (pcs)</span>
                        <span>Eff</span>
                        <span>RFT</span>
                    </div>
                    ${styles.map((item) => {
                        const [style, buyer] = dashboardData.styles[item.style];

                        return `
                            <div class="pl-style-row">
                                <div class="pl-style-name">
                                    <b>${escapeHtml(style)}</b>
                                    <small>${escapeHtml(buyer)}${day === null ? ` · ${item.days.size} hari` : ''}</small>
                                </div>
                                <div class="pl-style-output">
                                    <div class="pl-style-bar"><div style="width: ${item.output / maxOutput * 100}%"></div></div>
                                    <b>${formatNumber(item.output)}</b>
                                </div>
                                ${rateTag(item.eff, 'eff', 'Eff')}
                                ${rateTag(item.rft, 'rft', 'RFT')}
                            </div>
                        `;
                    }).join('')}
                `);

                $('#lineDetailModal').modal('show');
            }

            // ===== Render =====
            // Bagian yang ukurannya ikut lebar layar
            function renderCharts() {
                if (!result) {
                    return;
                }

                renderRanking();
                renderLineCharts();

                $('#trend-chart').html(trendChart($('#trend-chart').width() || 600, 150));
                $('#count-chart').html(countChart($('#count-chart').width() || 600, 150));
            }

            function render() {
                $('#period-label').text(`Periode ${periodLabel()} · ${result.to - result.from + 1} hari kerja · ${buyerLabel()}`);
                $('#kpi').html(kpiHtml());
                $('#summary').text(summarySentences().join(' '));
                $('#map-legend').html(mapLegendHtml());
                $('#daily-map').html(mapHtml());
                $('#note').text(noteText());
                $('#report').html(reportHtml());

                renderCharts();
            }

            // Sembunyikan / tampilkan kartu, pilihan diingat di browser ini
            function toggleCard(cardId, collapsed) {
                $('#' + cardId).toggleClass('is-collapsed', collapsed);
                $(`[data-card="${cardId}"] span`).text(collapsed ? 'Tampilkan' : 'Sembunyikan');
            }

            // ===== Event =====
            $('#date-from, #date-to')
                .on('change', function () {
                    lastChangedDate = this.id;
                })
                .on('blur', function () {
                    normalizeDates();
                    normalizeMinDays();
                    checkFilter();
                });

            $('#min-days').on('change', normalizeMinDays);

            $('.pl-filter').on('input change', 'input, select', checkFilter);

            $('.pl-filter').on('keydown', 'input', function (event) {
                if (event.key === 'Enter') {
                    applyFilter();
                }
            });

            $('.pl-filter').on('click', '[data-operator]', function () {
                const key = $(this).data('operator');

                operators[key] = OPERATOR_SWAP[operators[key]];
                $(this).text(operators[key]);
                checkFilter();
            });

            $('.pl-filter').on('click', '[data-step]', function () {
                const input = $('#' + $(this).data('target'));
                const value = Number(input.val()) + Number($(this).data('step'));

                input.val(Math.min(input.data('max') || value, Math.max(0, value)));
                normalizeMinDays();
                checkFilter();
            });

            $('#btn-apply').on('click', applyFilter);
            $('#btn-export-pdf').on('click', exportPdf);
            $('#btn-export-excel').on('click', exportExcel);

            $('#ranking-mode').on('click', 'button', function () {
                rankingMode = $(this).data('mode');
                $(this).addClass('active').siblings().removeClass('active');

                if (result) {
                    render();
                }
            });

            $('#line-group').on('click', 'button', function () {
                lineGroup = $(this).data('group');
                renderLineCharts();
            });

            $('.pl-btn-toggle').on('click', function () {
                const cardId = $(this).data('card');
                const collapsed = !$('#' + cardId).hasClass('is-collapsed');

                toggleCard(cardId, collapsed);
                localStorage.setItem('performa-line-' + cardId, collapsed ? '1' : '0');

                if (!collapsed) {
                    renderCharts();
                }
            });

            $('.performa-line').on('click', '[data-line]', function (event) {
                const day = $(event.target).closest('[data-day]');

                showLineDetail($(this).data('line'), day.length ? day.data('day') : null);
            });

            // Klik foto hanya membuka preview, tidak ikut membuka detail line
            $('.performa-line, #line-detail').on('click', 'img.is-loaded', function (event) {
                event.stopPropagation();

                $('#photo-preview').html(`<img src="${this.src}" alt=""><b>${escapeHtml(this.dataset.name)}</b>`).addClass('is-open');
            });

            $('#photo-preview').on('click', function () {
                $(this).removeClass('is-open');
            });

            // Esc menutup preview dulu, popup detail di belakangnya tetap terbuka
            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && $('#photo-preview').hasClass('is-open')) {
                    event.stopPropagation();
                    $('#photo-preview').removeClass('is-open');
                }
            }, true);

            $('#line-detail').on('click', '[data-detail-line]', function () {
                const day = $(this).data('detail-day');

                showLineDetail($(this).data('detail-line'), day === '' ? null : day);
            });

            $(document).on('mousemove', function (event) {
                const target = $(event.target).closest('[data-tooltip]');
                const tooltip = $('#chart-tooltip');

                if (!target.length) {
                    tooltip.hide();

                    return;
                }

                tooltip.text(target.attr('data-tooltip')).show().css({
                    left: Math.min(event.clientX + 14, window.innerWidth - tooltip.outerWidth() - 8),
                    top: Math.min(event.clientY + 14, window.innerHeight - tooltip.outerHeight() - 8),
                });
            });

            $(window).on('resize', renderCharts);

            // Waktu tarik = jam perangkat saat dicetak
            $(window).on('beforeprint', function () {
                $('.report-time').text(formatNow());
            });

            // ===== Inisialisasi =====
            $('.select2bs4').select2({
                theme: 'bootstrap4',
                width: '100%'
            });

            $('.pl-btn-toggle').each(function () {
                const cardId = $(this).data('card');

                if (localStorage.getItem('performa-line-' + cardId) === '1') {
                    toggleCard(cardId, true);
                }
            });

            applyFilter();
        });
    </script>
@endsection
