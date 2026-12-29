@extends('layouts.index')

@section('custom-link')
    <!-- DataTables -->
    <link rel="stylesheet" href="{{ asset('plugins/datatables-bs4/css/dataTables.bootstrap4.min.css') }}">

    @include('sewing.aql.partials.style')

    <style>
        /* Satu baris DataTable = satu kartu master */
        .aql-page table.aql-masters {
            display: block;
            width: 100% !important;
            margin: 0 !important;
            border: 0;
            color: var(--aql-ink);
        }

        .aql-masters > thead {
            display: none;
        }

        .aql-masters > tbody {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(min(330px, 100%), 1fr));
            align-items: start;
            gap: 14px;
        }

        .aql-masters > tbody > tr,
        .aql-masters > tbody > tr > td {
            display: block;
            padding: 0;
            border: 0;
            background: none;
        }

        .aql-masters > tbody > tr:has(> .dataTables_empty) {
            grid-column: 1 / -1;
        }

        .aql-master {
            overflow: hidden;
            border: 1px solid var(--aql-border);
            border-radius: 12px;
            background: #fff;
        }

        .aql-master-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 10px 14px;
            background: var(--aql-main);
            color: #fff;
        }

        .aql-master-head small {
            display: block;
            font-size: 12px;
        }

        .aql-master.is-active .aql-master-head {
            background: var(--aql-accent);
        }

        .aql-master.is-ended .aql-master-head,
        .aql-master.is-off .aql-master-head {
            background: var(--aql-line);
            color: var(--aql-label);
        }

        .aql-master.is-off .aql-master-tier {
            color: var(--aql-mute);
        }

        .aql-master-status {
            padding: 3px 11px;
            border-radius: 99px;
            background: #fff;
            color: var(--aql-ink);
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
        }

        .aql-master-tier {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 64px 104px;
            gap: 8px;
            padding: 9px 14px;
            border-bottom: 1px solid var(--aql-line);
        }

        .aql-master-tier b {
            text-align: right;
        }

        .aql-master-foot {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 11px 14px 6px;
        }

        .aql-master-made {
            font-size: 12.5px;
        }

        .aql-switch {
            display: flex;
            align-items: center;
            gap: 9px;
            padding: 0;
            border: 0;
            background: none;
            color: inherit;
            font-weight: 700;
        }

        .aql-switch i {
            position: relative;
            width: 42px;
            height: 24px;
            border-radius: 99px;
            background: var(--aql-field);
            transition: background .15s;
        }

        .aql-switch i::after {
            content: "";
            position: absolute;
            top: 3px;
            left: 3px;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            background: #fff;
            transition: transform .15s;
        }

        .aql-switch[aria-checked=true] i {
            background: var(--aql-accent);
        }

        .aql-switch[aria-checked=true] i::after {
            transform: translateX(18px);
        }

        .aql-switch:focus-visible {
            outline: 2px solid var(--aql-accent);
            outline-offset: 3px;
            border-radius: 8px;
        }

        /* Form tingkat tarif */
        .aql-tiers {
            margin: 14px 0 10px;
        }

        .aql-tier {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-end;
            gap: 14px;
            margin-bottom: 8px;
            padding: 10px 14px;
            border: 1px solid var(--aql-border);
            border-radius: 10px;
        }

        .aql-standard {
            margin: 14px 0 0;
            background: var(--aql-soft);
        }

        .aql-tier-label {
            flex: 1 1 150px;
            font-weight: 700;
            line-height: 38px;
        }

        .aql-tier .aql-unit .tier-amount {
            width: 112px;
        }
    </style>
@endsection

@section('content')
    <div class="aql-page">
        @include('sewing.aql.partials.header', ['active' => 'master'])

        <section class="aql-card">
            <div class="aql-card-head">
                <div>
                    <h2>Master AQL</h2>
                    <p class="aql-sub">Tarif pembayaran menurut % defect. Hanya satu master yang boleh aktif untuk tanggal yang sama.</p>
                </div>
                <button type="button" class="aql-btn is-primary" onclick="openMasterForm()">+ Buat master baru</button>
            </div>
            <table id="datatable-master-aql" class="aql-masters">
                <thead>
                    <tr>
                        <th>Master AQL</th>
                    </tr>
                </thead>
                <tbody>
                </tbody>
            </table>
        </section>
    </div>

    {{-- Create / Edit Master AQL --}}
    <div class="modal fade aql-modal" id="masterAqlModal" tabindex="-1" aria-labelledby="masterAqlModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
        <div class="modal-dialog modal-dialog-scrollable">
            <form class="modal-content" action="{{ route('store-master-aql') }}" method="post" id="master-aql-form" onsubmit="submitForm(this, event)" autocomplete="off">
                <input type="hidden" name="_method" id="master_method" value="PUT" disabled>
                <input type="hidden" name="id" id="master_id">
                <input type="hidden" name="user">
                <div class="modal-header">
                    <div>
                        <h2 id="masterAqlModalLabel"></h2>
                        <p class="aql-sub" id="masterAqlModalInfo"></p>
                    </div>
                    <button type="button" class="aql-btn" onclick="closeMasterForm()">Tutup</button>
                </div>
                <div class="modal-body">
                    <div class="aql-info">
                        <label class="aql-label">Aktif dari
                            <input type="date" class="aql-field" name="tanggal_awal" id="tanggal_awal">
                        </label>
                        <label class="aql-label">Aktif sampai
                            <input type="date" class="aql-field" name="tanggal_akhir" id="tanggal_akhir">
                            <small>Kosongkan jika berlaku seterusnya</small>
                        </label>
                        <div class="aql-label">User
                            <span class="aql-info-user"></span>
                        </div>
                    </div>
                    <div class="aql-tier aql-standard">
                        <span class="aql-tier-label">Standar defect</span>
                        <label class="aql-label">Batas Defect
                            <span class="aql-unit"><input type="text" inputmode="decimal" class="aql-field tier-rate" name="defect_standard" id="defect_standard" value="2.5">%</span>
                        </label>
                        <label class="aql-label">Charge
                            <span class="aql-unit">Rp<input type="text" inputmode="numeric" class="aql-field tier-amount" name="defect_amount" id="defect_amount" value="100.000"></span>
                        </label>
                    </div>
                    <div class="aql-tiers" id="tier-rows"></div>
                    <button type="button" class="aql-btn" onclick="masterChanged = true; addTier()">+ Tambah tingkat</button>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="aql-btn is-primary">Simpan master</button>
                    <button type="button" class="aql-btn" onclick="closeMasterForm()">Batal</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@section('custom-script')
    <!-- DataTables & Plugins -->
    <script src="{{ asset('plugins/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables-bs4/js/dataTables.bootstrap4.min.js') }}"></script>

    @include('sewing.aql.partials.script')

    <script>

        function masaAktif(row) {
            return shortDate(row.tanggal_awal) + ' – ' + (row.tanggal_akhir ? shortDate(row.tanggal_akhir) : 'seterusnya');
        }

        // Batas atas tidak ikut tingkatnya, kecuali tingkat terakhir
        function tierLabel(from, to, isFirst, isLast) {
            if (isFirst) {
                return isLast ? '0% – ' + percent(to) : 'Kurang dari ' + percent(to);
            }

            return percent(from) + ' – ' + (isLast ? '' : 'di bawah ') + percent(to);
        }

        function masterStatus(row) {
            let today = getCurrentDate();

            // if (!row.is_active) {
            //     return ['is-off', 'Nonaktif'];
            // }

            if (row.tanggal_awal > today) {
                return ['is-next', 'Akan datang'];
            }

            return row.tanggal_akhir && row.tanggal_akhir < today ? ['is-ended', 'Berakhir'] : ['is-active', 'Aktif'];
        }

        function masterCard(row) {
            let [statusClass, statusLabel] = masterStatus(row);
            let made = row.histories[row.histories.length - 1];

            return `
                <article class="aql-master ${statusClass}">
                    <div class="aql-master-head">
                        <div><small>Masa aktif</small><b>${masaAktif(row)}</b></div>
                        <span class="aql-master-status">${statusLabel}</span>
                    </div>
                    <div class="aql-master-tier">
                        <span class="text-secondary">Batas defect</span>
                        <b class="text-secondary">${percent(row.defect_standard)}</b>
                        <b class="text-secondary">${rupiah(row.defect_amount)}</b>
                    </div>
                    ${row.details.map((tier, i) => `
                        <div class="aql-master-tier">
                            <span>${tierLabel(tier.rate_from, tier.rate_to, i === 0, i === row.details.length - 1)}</span>
                            <b>${percent(tier.pay_rate)}</b>
                            <b>${rupiah(tier.pay_amount)}</b>
                        </div>
                    `).join('')}
                    <div class="aql-master-foot justify-content-between align-items-end">
                        <div>
                            <p class="aql-sub aql-master-made mb-0">Dibuat ${historyBy(made)}</p>
                        </div>
                        <!-- <button type="button" class="aql-switch" role="switch" aria-checked="${row.is_active}" onclick="toggleMaster(${row.id})"><i></i>${row.is_active ? 'Aktif' : 'Nonaktif'}</button> -->
                        <button type="button" class="aql-btn is-small" onclick="openMasterForm(${row.id})">Ubah</button>
                    </div>
                    <details class="aql-history">
                        <summary>Riwayat (${row.histories.length})</summary>
                        <ol>
                            ${historyItems(row.histories)}
                        </ol>
                    </details>
                </article>
            `;
        }

        // Daftar master
        let datatableMasterAql = $("#datatable-master-aql").DataTable({
            ordering: false,
            paging: false,
            autoWidth: false,
            dom: 't',
            language: {
                loadingRecords: 'Memuat data...',
                emptyTable: 'Belum ada master.',
            },
            ajax: {
                url: '{{ route('master-aql') }}',
                dataType: 'json',
                dataSrc: 'data',
            },
            columns: [
                {
                    data: 'id',
                    render: (data, type, row) => masterCard(row),
                },
            ],
        });

        // Aktif / nonaktif
        function toggleMaster(id) {
            let user = requireAqlUser();

            if (!user) {
                return;
            }

            showLoading();

            $.ajax({
                url: '{{ route('toggle-master-aql') }}/' + id,
                type: 'POST',
                data: {
                    _method: 'PUT',
                    user: user,
                },
                success: function (res) {
                    if (res.status == 200) {
                        showNotification('success', res.message);
                        datatableMasterAql.ajax.reload();
                    } else {
                        Swal.fire({ icon: 'error', title: 'Gagal', text: res.message });
                    }
                },
                error: function () {
                    showNotification('error', 'Terjadi kesalahan');
                },
                complete: hideLoading,
            });
        }

        // Form master
        let masterChanged = false;

        async function closeMasterForm() {
            if (!masterChanged || await confirmAql('Master ini belum disimpan', 'Tutup tanpa menyimpan?', 'Tutup')) {
                $('#masterAqlModal').modal('hide');
            }
        }

        function openMasterForm(id = null) {
            let masters = datatableMasterAql.rows().data().toArray();
            let master = masters.find((row) => row.id == id);
            let latest = [...masters].sort((a, b) => b.tanggal_awal.localeCompare(a.tanggal_awal))[0];
            let source = master ?? latest;
            let start = getCurrentDate();

            // Master baru mulai setelah master terakhir kalau master itu belum lewat
            if (latest && latest.is_active && latest.tanggal_awal >= start) {
                let next = new Date(latest.tanggal_awal + 'T00:00:00');
                next.setDate(next.getDate() + 1);
                start = formatDate(next);
            }

            let form = document.getElementById('master-aql-form');

            form.reset();

            if (!applyAqlUser(form)) {
                return;
            }

            form.action = master ? '{{ route('update-master-aql') }}' : '{{ route('store-master-aql') }}';
            document.getElementById('master_method').disabled = !master;
            document.getElementById('master_id').value = master ? master.id : '';
            document.getElementById('masterAqlModalLabel').textContent = master ? 'Ubah Master AQL' : 'Master AQL Baru';
            document.getElementById('masterAqlModalInfo').textContent = master ? 'Perubahan berlaku untuk semua AQL di masa aktif ini dan tercatat di riwayat.' : 'Isi masa aktif dan tarifnya. Tarif awal disalin dari master terakhir.';
            document.getElementById('tanggal_awal').value = master ? master.tanggal_awal : start;
            document.getElementById('tanggal_akhir').value = master ? (master.tanggal_akhir ?? '') : '';
            document.getElementById('defect_standard').value = master ? (master.defect_standard ?? '2.5') : '2.5';
            document.getElementById('defect_amount').value = master ? (formatNumber(master.defect_amount) ?? '100.000') : '100.000';

            // Tarif awal master baru disalin dari master terakhir
            document.getElementById('tier-rows').innerHTML = '';
            if (source && source.details.length > 0) {
                source.details.forEach((tier) => addTier(tier));
            } else {
                addTier();
            }

            masterChanged = false;
            $('#masterAqlModal').modal('show');
        }

        function addTier(tier = null) {
            document.getElementById('tier-rows').insertAdjacentHTML('beforeend', `
                <div class="aql-tier">
                    <span class="aql-tier-label"></span>
                    <label class="aql-label">Sampai
                        <span class="aql-unit"><input type="text" inputmode="decimal" class="aql-field tier-to" name="rate_to[]" value="${tier ? tier.rate_to : ''}">%</span>
                    </label>
                    <label class="aql-label">Pembayaran
                        <span class="aql-unit"><input type="text" inputmode="decimal" class="aql-field" name="pay_rate[]" value="${tier ? tier.pay_rate : ''}">%</span>
                    </label>
                    <label class="aql-label">Amount
                        <span class="aql-unit">Rp<input type="text" inputmode="numeric" class="aql-field tier-amount" name="pay_amount[]" value="${tier ? formatNumber(tier.pay_amount) : ''}"></span>
                    </label>
                    <button type="button" class="aql-btn" aria-label="Hapus tingkat" onclick="removeTier(this)">Hapus</button>
                </div>
            `);

            labelTiers();
        }

        function removeTier(button) {
            if (document.querySelectorAll('#tier-rows .aql-tier').length > 1) {
                button.closest('.aql-tier').remove();
                masterChanged = true;
                labelTiers();
            }
        }

        function labelTiers() {
            let rows = [...document.querySelectorAll('#tier-rows .aql-tier')];
            let from = null;

            rows.forEach((row, i) => {
                let value = row.querySelector('.tier-to').value.trim().replace(',', '.');
                let valid = /^\d+(\.\d+)?$/.test(value);

                row.querySelector('.aql-tier-label').textContent = valid && (i === 0 || from !== null) ? tierLabel(from, value, i === 0, i === rows.length - 1) : 'Isi batas AQL';
                from = valid ? value : null;
            });
        }

        $('#master-aql-form').on('input', () => masterChanged = true);

        $('#tier-rows').on('input', '.tier-to', labelTiers);

        $('#master-aql-form').on('input', '[inputmode=decimal]', function () {
            commaToDot(this);
        });

        $('#master-aql-form').on('input', '.tier-amount', function () {
            let digits = this.value.replace(/\D/g, '');

            this.value = digits ? formatNumber(Number(digits)) : '';
        });
    </script>
@endsection
