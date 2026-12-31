@extends('layouts.index')

@section('custom-link')
    <!-- DataTables -->
    <link rel="stylesheet" href="{{ asset('plugins/datatables-bs4/css/dataTables.bootstrap4.min.css') }}">

    @include('sewing.aql.partials.style')

    <style>
        .aql-filter {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-end;
            gap: 10px;
        }

        /* Tabel */
        .aql-table-wrap {
            overflow: auto;
            border: 1px solid var(--aql-line);
            border-radius: 10px;
        }

        .aql-page table.aql-table {
            width: 100% !important;
            margin: 0 !important;
            border-collapse: separate !important;
            border-spacing: 0;
            color: var(--aql-ink);
        }

        .aql-page table.aql-table > thead > tr > th {
            padding: 10px 16px;
            border: 0;
            background: var(--aql-main);
            color: var(--light-color);
            font-size: 13px;
            font-weight: 600;
            white-space: nowrap;
        }

        .aql-page table.aql-table > tbody > tr > td {
            padding: 7px 16px;
            border: 0;
            border-bottom: 1px solid var(--aql-line);
            background: #fff;
            font-size: 14px;
            vertical-align: middle;
            white-space: nowrap;
        }

        .aql-page table.aql-table > tbody > tr:last-child > td {
            border-bottom: 0;
        }

        .aql-page table.aql-table > tbody > tr:hover > td {
            background: var(--aql-soft);
        }

        /* Halaman */
        .aql-paging {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px 18px;
            margin-top: 12px;
            color: var(--aql-label);
        }

        .aql-paging .dataTables_info,
        .aql-paging .dataTables_length,
        .aql-paging .dataTables_paginate {
            margin: 0 !important;
            padding: 0 !important;
        }

        .aql-paging .dataTables_length label {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 0;
            font-weight: 400;
        }

        .aql-paging .dataTables_length select {
            width: auto;
            height: 36px;
            padding: 0 28px 0 10px;
            border: 1px solid var(--aql-field);
            border-radius: 8px;
            font-size: 14px;
        }

        .aql-paging .dataTables_paginate {
            margin-left: auto !important;
        }

        .aql-paging .pagination {
            flex-wrap: wrap;
            gap: 6px;
            margin: 0;
        }

        .aql-paging .page-item .page-link {
            min-width: 38px;
            height: 36px;
            margin: 0;
            padding: 0 11px;
            border: 1px solid var(--aql-border);
            border-radius: 8px !important;
            background: #fff;
            color: var(--aql-ink) !important;
            font-size: 14px;
            font-weight: 600;
            line-height: 34px;
            text-align: center;
        }

        .aql-paging .page-item.active .page-link {
            border-color: var(--aql-main) !important;
            background: var(--aql-main) !important;
            color: #fff !important;
        }

        .aql-paging .page-item.disabled .page-link {
            opacity: .45;
        }

        /* Isian per line */
        .aql-count {
            min-height: 21px;
            margin: 8px 0;
            color: var(--aql-accent);
            font-size: 13.5px;
            font-weight: 600;
        }

        .aql-lines {
            display: grid;
            grid-auto-flow: column;
            grid-template-columns: repeat(var(--aql-cols, 3), minmax(0, 1fr));
            grid-template-rows: repeat(var(--aql-rows, 1), auto);
            gap: 0 22px;
            width: 100%;
        }

        .aql-line {
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            gap: 10px;
            padding: 4px 8px;
            border-bottom: 1px solid var(--aql-line);
        }

        .aql-line.is-changed {
            background: color-mix(in srgb, var(--defect-color) 14%, #fff);
        }

        /* Status isian: aktif, diketik, dipilih, disalin, tidak valid */
        .aql-lines .aql-line {
            cursor: cell;
            user-select: none;
        }

        .aql-lines .aql-line.is-changed:has(.is-bad) {
            background: transparent;
        }

        /* Warna pilihan hanya kalau lebih dari satu line dipilih */
        .aql-lines:has(.aql-line.is-selected ~ .aql-line.is-selected) .aql-line.is-selected {
            background: color-mix(in srgb, var(--aql-accent) 18%, #fff);
        }

        .aql-lines .aql-input.is-bad {
            border-color: var(--aql-bad);
            box-shadow: none;
            color: var(--aql-bad);
        }

        .aql-lines .aql-input:focus {
            border-color: var(--aql-accent);
            box-shadow: 0 0 0 3px color-mix(in srgb, var(--aql-accent) 25%, transparent);
        }

        .aql-lines .is-editing .aql-input:focus {
            box-shadow: 0 0 0 3px color-mix(in srgb, var(--aql-accent) 45%, transparent);
        }

        .aql-lines .aql-input.is-copying {
            outline: 2px dashed var(--aql-accent);
            outline-offset: 2px;
        }

        .aql-modal:has(.aql-lines .is-bad) .aql-count {
            color: var(--aql-bad);
        }

        .aql-foot-msg {
            display: none;
            color: var(--aql-bad);
            font-size: 13px;
        }

        .aql-modal:has(.aql-lines .is-bad) .aql-foot-msg {
            display: inline;
        }

        .aql-tip {
            margin: 10px 0 2px;
            color: var(--aql-mute);
            font-size: 12.5px;
        }

        .aql-tip kbd {
            padding: 0 5px;
            border: 1px solid var(--aql-field);
            border-bottom-width: 2px;
            border-radius: 4px;
            background: #fff;
            color: var(--aql-label);
            font-family: inherit;
            font-size: 11.5px;
        }

        .aql-toast {
            position: fixed;
            bottom: 28px;
            left: 50%;
            z-index: 1;
            padding: 10px 18px;
            border-radius: 10px;
            background: var(--aql-main);
            color: #fff;
            font-size: 13.5px;
            opacity: 0;
            pointer-events: none;
            transform: translate(-50%, 20px);
            transition: .2s;
        }

        .aql-toast.is-shown {
            opacity: 1;
            transform: translateX(-50%);
        }

        /* Header kolom, klik untuk urutkan */
        #aqlModal .modal-body {
            scroll-padding: 56px 0 12px;
        }

        .aql-heads {
            position: sticky;
            top: -16px; /* padding atas .modal-body */
            z-index: 2;
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 0 22px;
            background: #fff;
        }

        .aql-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 0 8px;
            border-bottom: 1px solid var(--aql-border);
            border-radius: 8px 8px 0 0;
            background: var(--aql-soft);
        }

        .aql-sort {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 0;
            border: 0;
            background: transparent;
            color: var(--aql-label);
            font-size: 12.5px;
            font-weight: 700;
            white-space: nowrap;
        }

        .aql-sort .fa {
            opacity: .45;
        }

        .aql-sort:hover,
        .aql-sort.is-active {
            color: var(--aql-accent);
        }

        .aql-sort.is-active .fa {
            opacity: 1;
        }

        /* Tampilan "Ke bawah" */
        @media (min-width: 768px) {
            .aql-modal.is-list .modal-dialog {
                max-width: 600px;
            }

            .is-list .aql-heads {
                grid-template-columns: minmax(0, 1fr);
            }

            .is-list .aql-head + .aql-head {
                display: none;
            }
        }

        .aql-toolbar {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 12px;
        }

        .aql-toolbar-label {
            display: block;
            font-size: 13px;
            margin-bottom: 4px;
            color: #334155;
        }

        .aql-col-switch {
            display: inline-flex;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            overflow: hidden;
            background: #fff;
        }

        .aql-col-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border: 0;
            background: transparent;
            color: #334155;
            font-size: 13px;
            cursor: pointer;
        }

        .aql-col-btn + .aql-col-btn {
            border-left: 1px solid #cbd5e1;
        }

        .aql-col-btn.is-active {
            background: var(--aql-accent);
            color: #fff;
            font-weight: 600;
        }

        .aql-unit {
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        @media (max-width: 767.98px) {
            .aql-lines {
                grid-auto-flow: row;
                grid-template-columns: 1fr 1fr;
                grid-template-rows: none;
                gap: 0 12px;
            }

            /* Di layar kecil selalu 2 kolom */
            .aql-heads {
                grid-template-columns: 1fr 1fr;
                gap: 0 12px;
            }

            .aql-head {
                padding: 0 2px;
            }

            .aql-head:nth-child(3),
            .aql-toolbar-label,
            .aql-col-switch {
                display: none;
            }

            .aql-line {
                padding: 4px 2px;
            }

            .aql-line .aql-field {
                width: 58px;
            }

            .aql-tip {
                display: none;
            }

            .aql-paging .dataTables_paginate {
                margin-left: 0 !important;
            }
        }
    </style>
@endsection

@section('content')
    <div class="aql-page">
        @include('sewing.aql.partials.header', ['active' => 'aql'])

        <section class="aql-card">
            <div class="aql-card-head">
                <div>
                    <h2>Daftar AQL</h2>
                    <p class="aql-sub" id="aql-total">&nbsp;</p>
                </div>
                <div class="aql-filter">
                    <label class="aql-label">Dari
                        <input type="date" class="aql-field" id="from" onchange="datatableAqlReload()">
                    </label>
                    <label class="aql-label">Sampai
                        <input type="date" class="aql-field" id="to" onchange="datatableAqlReload()">
                    </label>
                    <label class="aql-label">Line
                        <select class="aql-field" id="filter_line" onchange="datatableAqlReload()">
                            <option value="">Semua line</option>
                            @foreach ($lines as $line)
                                <option value="{{ $line->line_id }}">{{ ucwords(str_replace('_', ' ', strtolower($line->username))) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <button type="button" class="aql-btn" onclick="resetFilter()">Reset</button>
                </div>
                <button type="button" class="aql-btn is-primary" onclick="openAqlForm()">+ Input baru</button>
            </div>
            <table id="datatable-aql" class="aql-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Line</th>
                        <th>% Defect</th>
                        <th>% Payment</th>
                        <th>Amount</th>
                        <th>Nama user</th>
                        <th>Tanggal input</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                </tbody>
            </table>
        </section>
    </div>

    {{-- Input AQL --}}
    <div class="modal fade aql-modal" id="aqlModal" tabindex="-1" aria-labelledby="aqlModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
        <div class="modal-dialog modal-dialog-scrollable">
            <form class="modal-content" action="{{ route('store-sewing-aql') }}" method="post" id="aql-form" onsubmit="submitAql(this, event)" autocomplete="off">
                <input type="hidden" name="user">
                <div class="modal-header">
                    <div>
                        <h2 id="aqlModalLabel">Input AQL baru</h2>
                        <p class="aql-sub">Isi % defect tiap line. Tekan Enter untuk pindah ke line berikutnya, atau tempel satu kolom dari Excel. Kosongkan isian untuk menghapus AQL line itu.</p>
                    </div>
                    <button type="button" class="aql-btn" onclick="closeAqlForm()">Tutup</button>
                </div>
                <div class="modal-body">
                    <div class="aql-info">
                        <label class="aql-label">Tanggal
                            <input type="date" class="aql-field" name="tanggal" id="tanggal" value="{{ date('Y-m-d') }}" max="{{ date('Y-m-d') }}" onchange="changeTanggal()">
                        </label>
                        <div class="aql-label">User
                            <span class="aql-info-user"></span>
                        </div>
                    </div>
                    <div class="aql-toolbar mt-3">
                        <div class="aql-toolbar-left">
                            <span class="aql-toolbar-label">Tampilan</span>
                            <div class="aql-col-switch" role="group" aria-label="Tampilan kolom">
                                <button type="button" class="aql-col-btn" data-cols="1" aria-pressed="false">
                                    <!-- menu/rows icon -->
                                    <i class="fa fa-bars"></i>
                                    Ke bawah
                                </button>
                                <button type="button" class="aql-col-btn is-active" data-cols="3" aria-pressed="true">
                                    <!-- 3-columns icon -->
                                    <i class="fa fa-bars rotate-90"></i>
                                    3 kolom
                                </button>
                            </div>
                            <button type="button" class="btn btn-sm btn-no d-none" id="clear-btn" onclick="clearInputs()"><i class="fa fa-broom"></i> Bersihkan</button>
                        </div>
                        <div id="aql-count" class="aql-count">0 dari 39 line terisi</div>
                    </div>
                    {{-- <p class="aql-count" id="aql-count" role="status"></p> --}}
                    <div class="aql-heads" id="aql-heads">
                        @for ($i = 0; $i < 3; $i++)
                            <div class="aql-head">
                                <button type="button" class="aql-sort is-active" data-sort="line" title="Klik untuk urutkan">Line <i class="fa fa-sort-up"></i></button>
                                <button type="button" class="aql-sort" data-sort="rate" title="Klik untuk urutkan">% Defect <i class="fa fa-sort"></i></button>
                            </div>
                        @endfor
                    </div>
                    <div class="aql-lines" id="aql-lines"></div>
                    <p class="aql-tip"><kbd>Ctrl</kbd>+<kbd>V</kbd> tempel kolom dari Excel mulai line aktif · seret atau <kbd>Shift</kbd>+klik untuk pilih · <kbd>Delete</kbd> hapus · <kbd>Ctrl</kbd>+<kbd>Z</kbd> urungkan</p>
                    <details class="aql-history mt-3" id="aql-form-history" hidden>
                        <summary></summary>
                        <ol></ol>
                    </details>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="aql-btn is-primary" id="aql-submit">Simpan</button>
                    <button type="button" class="aql-btn" onclick="closeAqlForm()">Batal</button>
                    <span class="aql-foot-msg">Perbaiki isian merah (harus 0–100) sebelum menyimpan.</span>
                </div>
            </form>
        </div>
        <div class="aql-toast" id="aql-toast" role="status"></div>
    </div>

    {{-- Riwayat AQL --}}
    <div class="modal fade aql-modal" id="aqlHistoryModal" tabindex="-1" aria-labelledby="aqlHistoryModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h2 id="aqlHistoryModalLabel"></h2>
                        <p class="aql-sub" id="aqlHistoryModalInfo"></p>
                    </div>
                    <button type="button" class="aql-btn" data-bs-dismiss="modal">Tutup</button>
                </div>
                <div class="modal-body">
                    <div class="aql-history border-0">
                        <ol class="px-0" id="aql-history-list"></ol>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('custom-script')
    <!-- DataTables & Plugins -->
    <script src="{{ asset('plugins/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables-bs4/js/dataTables.bootstrap4.min.js') }}"></script>

    @include('sewing.aql.partials.script')

    <script>
        $(document).ready(function () {
            let currentDate = new Date();

            $("#from").val(formatDate(currentDate)).trigger("change");
            $("#to").val(formatDate(currentDate)).trigger("change");
        });

        const aqlContainer = document.getElementById('aql-lines');
        const aqlExcel = attachExcelBehavior(aqlContainer, {
            selector: '.aql-input',
            rowSelector: '.aql-line',
            cssPrefix: '--aql',
            cols: 3,
            flow: 'column', // sama dengan grid-auto-flow .aql-lines
            sanitize: toNumericOrEmpty,
            onUpdate: () => {
                if (typeof countInputs === 'function') countInputs();
            },
            onCopy: (total) => aqlToast(total + ' line disalin'),
            onPaste: (total, ignored) => aqlToast(total + ' line ditempel' + (ignored ? ' · ' + ignored + ' isian kelebihan diabaikan' : '')),
        });
        const aqlSwitch = attachColumnSwitch({
            container: '.aql-col-switch',
            buttonSelector: '.aql-col-btn',
            storageKey: 'aql_grid_cols',
            defaultCols: 3,
            allowedCols: [1, 3], // Matches your "Ke bawah" / "3 kolom" toggle
            excelApi: aqlExcel,
            onChange: (cols) => document.getElementById('aqlModal').classList.toggle('is-list', cols === 1),
        });

        function lineLabel(name) {
            return name ? name.replace(/_/g, ' ').toLowerCase().replace(/\b\w/g, (letter) => letter.toUpperCase()) : '-';
        }

        // Daftar AQL
        let datatableAql = $("#datatable-aql").DataTable({
            ordering: false,
            processing: false,
            serverSide: true,
            autoWidth: false,
            pageLength: 15,
            lengthMenu: [15, 30, 50, 100],
            dom: '<"aql-table-wrap"t><"aql-paging"ilp>',
            language: {
                info: '_START_ – _END_ dari _TOTAL_ data',
                infoEmpty: '0 data',
                infoFiltered: '',
                lengthMenu: 'Baris per halaman _MENU_',
                thousands: '.',
                loadingRecords: 'Memuat data...',
                emptyTable: 'Belum ada data AQL yang cocok. Klik <b>+ Input baru</b> untuk mulai.',
                zeroRecords: 'Belum ada data AQL yang cocok. Klik <b>+ Input baru</b> untuk mulai.',
                paginate: { previous: 'Sebelumnya', next: 'Berikutnya' },
            },
            ajax: {
                url: '{{ route('sewing-aql') }}',
                dataType: 'json',
                dataSrc: 'data',
                data: function (d) {
                    d.from = $('#from').val();
                    d.to = $('#to').val();
                    d.line_id = $('#filter_line').val();
                },
            },
            columns: [
                {
                    data: 'tanggal',
                    render: (data) => shortDate(data),
                },
                {
                    data: 'line_name',
                    className: 'fw-bold',
                    render: (data) => lineLabel(data),
                },
                {
                    data: 'defect_rate',
                    className: 'text-end fw-bold',
                    render: (data) => percent(data),
                },
                {
                    data: 'tarif',
                    className: 'text-end d-none',
                    render: (data) => {
                        if (!data.master) {
                            return '<span class="text-muted">Belum ada master</span>';
                        }

                        return data.pay_rate === null ? '<span class="text-danger">Tidak ada tarif</span>' : percent(data.pay_rate);
                    },
                },
                {
                    data: 'tarif',
                    className: 'text-end d-none',
                    render: (data) => data.pay_amount === null ? '-' : rupiah(data.pay_amount),
                },
                { data: 'user' },
                {
                    data: 'updated_at',
                    render: (data) => data ? shortDateTime(data) : '-',
                },
                {
                    data: 'id',
                    className: 'text-end',
                    render: (data, type, row) => `
                        <button type="button" class="aql-btn is-small" onclick="openHistory('${row.tanggal}', ${row.line_id}, '${lineLabel(row.line_name)}')">Riwayat</button>
                        <button type="button" class="aql-btn is-small is-danger" data='{"id": ${row.id}}' data-message="AQL ${lineLabel(row.line_name)} tanggal ${shortDate(row.tanggal)}" onclick="deleteAql(this, ${row.id})">Hapus</button>
                    `,
                },
            ],
            drawCallback: function () {
                let total = this.api().page.info().recordsDisplay;

                document.getElementById('aql-total').textContent = formatNumber(total) + ' data';
                $('.aql-paging').toggleClass('d-none', total < 1);
            },
        });

        $('#datatable-aql thead tr').clone(true).appendTo('#datatable-aql thead');
        $('#datatable-aql thead tr:eq(1) th').each(function(i) {
            var title = $(this).text();
            $(this).html('<input type="text" class="form-control form-control-sm"/>');

            $('input', this).on('keyup change', function() {
                if (datatableAql.column(i).search() !== this.value) {
                    datatableAql
                        .column(i)
                        .search(this.value)
                        .draw();
                }
            });
        });

        function datatableAqlReload() {
            datatableAql.ajax.reload();
        }

        function resetFilter() {
            $('#from, #to, #filter_line').val('');
            datatableAqlReload();
        }

        function deleteAql(button, id) {
            let user = requireAqlUser();

            if (user) {
                button.setAttribute('data-url', '{{ route('destroy-sewing-aql') }}/' + id + '?user=' + encodeURIComponent(user));
                deleteData(button);
            }
        }

        // Riwayat satu line di satu tanggal
        function openHistory(tanggal, lineId, line) {
            showLoading();

            $.ajax({
                url: '{{ route('sewing-aql-history') }}',
                type: 'get',
                data: { tanggal: tanggal, line_id: lineId },
                success: function (res) {
                    document.getElementById('aqlHistoryModalLabel').textContent = 'Riwayat AQL ' + line;
                    document.getElementById('aqlHistoryModalInfo').textContent = 'Tanggal ' + shortDate(tanggal);
                    document.getElementById('aql-history-list').innerHTML = historyItems(res.data.map((history) => ({ ...history, line: null })));
                    $('#aqlHistoryModal').modal('show');
                },
                error: function () {
                    showNotification('error', 'Riwayat gagal dimuat');
                },
                complete: hideLoading,
            });
        }

        // Riwayat semua line di tanggal yang dipilih, termasuk yang sudah dihapus
        function showFormHistory(histories) {
            let details = document.getElementById('aql-form-history');

            details.hidden = histories.length < 1;
            details.open = false;
            details.querySelector('summary').textContent = 'Riwayat (' + histories.length + ')';
            details.querySelector('ol').innerHTML = historyItems(histories);
        }

        // Form input
        let loadedTanggal = '';
        let aqlRequest = null;

        const aqlInputs = () => [...document.querySelectorAll('#aql-lines .aql-input')];
        const isChanged = (input) => input.value.trim() !== input.dataset.original;
        const changedInputs = () => aqlInputs().filter(isChanged);

        function isInvalidRate(value) {
            value = value.trim().replace('%', '').trim().replace(',', '.');

            return value !== '' && (!/^\d+(\.\d+)?$/.test(value) || Number(value) > 100);
        }

        let aqlToastTimer = null;

        function aqlToast(message) {
            let toast = document.getElementById('aql-toast');

            toast.textContent = message;
            toast.classList.add('is-shown');
            clearTimeout(aqlToastTimer);
            aqlToastTimer = setTimeout(() => toast.classList.remove('is-shown'), 2200);
        }

        function paintInput(input) {
            let bad = isInvalidRate(input.value);

            input.classList.toggle('is-bad', bad);
            input.title = bad ? 'Harus angka 0 – 100' : '';
            input.closest('.aql-line').classList.toggle('is-changed', isChanged(input));
        }

        function countInputs() {
            let inputs = aqlInputs();
            let filled = inputs.filter((input) => input.value.trim() !== '').length;
            let bad = inputs.filter((input) => isInvalidRate(input.value)).length;

            document.getElementById('aql-count').textContent = (filled - bad) + ' dari ' + inputs.length + ' line terisi' + (bad ? ' · ' + bad + ' tidak valid' : '');

            toggleClearInputs(filled);
        }

        // Urutan line: dihitung sekali saat header diklik, tidak berpindah-pindah saat mengetik
        let aqlSort = { key: 'line', dir: 1 };

        function setAqlSort(key, dir) {
            aqlSort = { key: key, dir: dir };

            document.querySelectorAll('#aql-heads .aql-sort').forEach((button) => {
                let active = button.dataset.sort === key;

                button.classList.toggle('is-active', active);
                button.querySelector('i').className = 'fa ' + (active ? (dir > 0 ? 'fa-sort-up' : 'fa-sort-down') : 'fa-sort');
            });
        }

        function sortLines(key) {
            // Klik pertama di % Defect: terbesar dulu
            setAqlSort(key, aqlSort.key === key ? -aqlSort.dir : (key === 'rate' ? -1 : 1));

            let lines = [...aqlContainer.querySelectorAll('.aql-line')].map((element) => {
                let value = element.querySelector('.aql-input').value;

                return {
                    element: element,
                    order: Number(element.dataset.order),
                    rate: value.trim() === '' || isInvalidRate(value) ? null : Number(toNumericOrEmpty(value)),
                };
            });

            lines.sort((a, b) => {
                if (key === 'line') {
                    return (a.order - b.order) * aqlSort.dir;
                }

                // Yang kosong atau tidak valid selalu di bawah
                if (a.rate === null || b.rate === null) {
                    return (a.rate === null) - (b.rate === null) || a.order - b.order;
                }

                return (a.rate - b.rate) * aqlSort.dir || a.order - b.order;
            });

            aqlExcel.resetSelection();
            aqlContainer.append(...lines.map((line) => line.element));
        }

        $('#aql-heads').on('click', '.aql-sort', function () {
            sortLines(this.dataset.sort);
        });

        function toggleClearInputs(inputsLength) {
            let clearBtn = document.getElementById("clear-btn")

            clearBtn.classList.toggle("d-none", inputsLength < 1);
        }

        async function clearInputs() {
            if (await confirmDiscard('Bersihkan input?', 'Bersihkan')) {
                loadLines();
            }
        }

        function confirmDiscard(action, button) {
            let total = changedInputs().length;

            return total < 1 ? Promise.resolve(true) : confirmAql(total + ' isian belum disimpan', action, button);
        }

        function openAqlForm() {
            let form = document.getElementById('aql-form');

            form.reset();

            if (applyAqlUser(form)) {
                loadLines();
                $('#aqlModal').modal('show');
            }
        }

        async function closeAqlForm() {
            if (await confirmDiscard('Tutup tanpa menyimpan?', 'Tutup')) {
                $('#aqlModal').modal('hide');
            }
        }

        async function changeTanggal() {
            let input = document.getElementById('tanggal');

            if (!input.value || input.value > input.max || !await confirmDiscard('Ganti tanggal tanpa menyimpan?', 'Ganti Tanggal')) {
                input.value = loadedTanggal;
                return;
            }

            loadLines();
        }

        function loadLines() {
            let tanggal = document.getElementById('tanggal').value;
            let container = document.getElementById('aql-lines');

            loadedTanggal = tanggal;
            container.innerHTML = '';
            showFormHistory([]);
            document.getElementById('aql-count').textContent = 'Memuat line...';
            document.getElementById('aql-submit').disabled = true;

            // Tanggal diganti sebelum data sebelumnya selesai dimuat
            if (aqlRequest) {
                aqlRequest.abort();
            }

            aqlRequest = $.ajax({
                url: '{{ route('sewing-aql-lines') }}',
                type: 'get',
                data: { tanggal: tanggal },
                success: function (res) {
                    setAqlSort('line', 1);
                    container.innerHTML = res.data.map((line, index) => {
                        let value = line.defect_rate ?? '';

                        return `
                            <div class="aql-line" data-order="${index}">
                                <b>${lineLabel(line.line_name)}</b>
                                <label class="aql-unit">
                                    <input type="text" inputmode="decimal" class="aql-field aql-input" name="defect_rate[${line.line_id}]" value="${value}" data-original="${value}" aria-label="AQL ${lineLabel(line.line_name)} (persen)">%
                                </label>
                            </div>
                        `;
                    }).join('');

                    showFormHistory(res.histories);
                    document.getElementById('aql-submit').disabled = false;
                    countInputs();

                    aqlExcel.resetSelection();
                    aqlExcel.resetHistory();
                },
                error: function (jqXHR, status) {
                    if (status !== 'abort') {
                        document.getElementById('aql-count').textContent = 'Line gagal dimuat. Tutup lalu buka lagi form ini.';
                    }
                }
            });
        }

        function submitAql(form, event) {
            event.preventDefault();

            let changed = changedInputs();
            let invalid = changed.find((input) => isInvalidRate(input.value));

            if (changed.length < 1) {
                return showNotification('warning', 'Belum ada yang diisi atau diubah');
            }

            if (invalid) {
                invalid.focus();
                return showNotification('error', 'Belum disimpan. Isi angka 0 sampai 100');
            }

            // Hanya line yang berubah yang dikirim, supaya tidak menimpa isian user lain
            let unchanged = aqlInputs().filter((input) => !isChanged(input));

            unchanged.forEach((input) => input.disabled = true);
            submitForm(form, event);
            unchanged.forEach((input) => input.disabled = false);
        }

        $('#aql-lines').on('input', '.aql-input', function () {
            commaToDot(this);
            paintInput(this);
            countInputs();
        });

        // Enter pindah ke line berikutnya
        $('#aql-lines').on('keydown', '.aql-input', function (e) {
            if (e.key !== 'Enter') {
                return;
            }

            e.preventDefault();

            let inputs = aqlInputs();
            let next = inputs[inputs.indexOf(this) + 1];

            if (next) {
                next.focus();
                next.select();
            } else {
                document.getElementById('aql-submit').focus();
            }
        });
    </script>
@endsection
