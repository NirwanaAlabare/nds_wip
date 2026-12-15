@extends('layouts.index')

@section('custom-link')
    <link rel="stylesheet" href="{{ asset('plugins/datatables-bs4/css/dataTables.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('plugins/datatables-responsive/css/responsive.bootstrap4.min.css') }}">
@endsection

@section('content')
    <div class="d-flex justify-content-between mb-3">
        <h5 class="fw-bold text-sb"><i class="fa-solid fa-scale-balanced"></i> Koreksi Selisih Roll</h5>
        <a href="{{ route('cutting-tools') }}" class="btn btn-primary btn-sm px-1 py-1"><i class="fas fa-reply"></i> Kembali ke Tools</a>
    </div>

    @if (!$adaTabel)
        <div class="alert alert-warning">
            Tabel <b>koreksi_selisih_roll</b> belum dibuat di database. Buat dulu tabelnya sebelum memakai menu ini.
        </div>
    @endif

    {{-- 1. Cari roll yang beda --}}
    <div class="card card-sb">
        <div class="card-header">
            <div class="d-flex justify-content-between align-items-center">
                <h5 class="card-title fw-bold mb-0">1. Roll yang Beda dengan Report</h5>
                <div class="d-flex gap-1">
                    <button class="btn btn-sb-secondary btn-sm" onclick="cariRoll()" {{ $adaTabel ? '' : 'disabled' }}>
                        <i class="fa-solid fa-magnifying-glass"></i> Cari Roll
                    </button>
                    <button class="btn btn-danger btn-sm" onclick="prosesSemua()" {{ $adaTabel ? '' : 'disabled' }}>
                        <i class="fa-solid fa-scale-balanced"></i> Proses Semua (<span id="jumlah_kandidat">0</span>)
                    </button>
                </div>
            </div>
        </div>
        <div class="card-body">
            <small class="text-muted d-block mb-2" id="info_cari">
                Belum dicari. Hanya roll yang <b>sedang tidak aktif</b> (tidak ada form cutting / piece yang belum selesai) yang ikut dicek.
                Setiap roll di-sync dulu, sisa selisihnya baru dicatat sebagai koreksi yang ikut ke alur qty roll.
            </small>
            <div class="table-responsive">
                <table class="table table-bordered table-hover table-sm w-100" id="tabel_kandidat">
                    <thead>
                        <tr class="text-center">
                            <th>ID Roll</th>
                            <th>Item</th>
                            <th>Qty Scanned Item</th>
                            <th>Saldo Mutasi</th>
                            <th>Selisih</th>
                            <th>Hasil</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- 2. Riwayat koreksi --}}
    <div class="card card-sb">
        <div class="card-header">
            <div class="d-flex justify-content-between align-items-center">
                <h5 class="card-title fw-bold mb-0">2. Riwayat Koreksi</h5>
                <select class="form-select form-select-sm w-auto" id="filter_status" onchange="tabelKoreksi.ajax.reload()">
                    <option value="aktif" selected>Aktif</option>
                    <option value="batal">Batal</option>
                    <option value="">Semua</option>
                </select>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover table-sm w-100" id="tabel_koreksi">
                    <thead>
                        <tr class="text-center">
                            <th>ID Roll</th>
                            <th>Item</th>
                            <th>Qty Setelah Sync</th>
                            <th>Saldo Mutasi</th>
                            <th>Koreksi</th>
                            <th>Qty Sekarang</th>
                            <th>Waktu Koreksi</th>
                            <th>Oleh</th>
                            <th>Status</th>
                            <th>Keterangan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
@endsection

@section('custom-script')
    <script src="{{ asset('plugins/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables-responsive/js/dataTables.responsive.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables-responsive/js/responsive.bootstrap4.min.js') }}"></script>

    <script>
        // Hasil pencarian terakhir (disimpan sementara di server)
        let kandidat = @json($hasilCari['daftar'] ?? []);
        let infoCari = @json($hasilCari ? \Illuminate\Support\Arr::except($hasilCari, ['daftar']) : null);
        let hasilProses = {};

        function angka(nilai) {
            return nilai === null || nilai === undefined || nilai === '' ? '-' : parseFloat(nilai).toLocaleString('id-ID', { maximumFractionDigits: 2 });
        }

        function teksSelisih(nilai) {
            const n = parseFloat(nilai);
            return '<span class="' + (Math.abs(n) > 0.01 ? 'text-danger' : 'text-success') + ' fw-bold">' + (n > 0 ? '+' : '') + angka(n) + '</span>';
        }

        function tampilkanInfoCari() {
            if (!infoCari) return;

            const r = infoCari.rekap;
            $('#info_cari').html(
                'Dicari <b>' + infoCari.waktu + '</b> oleh <b>' + infoCari.oleh + '</b> (' + infoCari.lama + ' detik). ' +
                'Roll dicek : <b>' + r.dicek + '</b>, beda : <b>' + kandidat.length + '</b>. ' +
                'Dilewati : form belum selesai <b>' + r.roll_aktif + '</b>, sudah dikoreksi <b>' + r.sudah_dikoreksi + '</b>, ' +
                'qty 0 <b>' + r.qty_nol + '</b>, PCS <b>' + r.pcs + '</b>.'
            );
        }

        function tampilkanKandidat() {
            const isi = kandidat.map(function (roll) {
                const hasil = hasilProses[roll.id_roll];
                return '<tr>' +
                    '<td class="fw-bold">' + roll.id_roll + '</td>' +
                    '<td><small>' + (roll.detail_item ?? '-') + '</small></td>' +
                    '<td class="text-end">' + angka(roll.qty_scanned_item) + ' <small class="text-muted">' + (roll.unit ?? '') + '</small></td>' +
                    '<td class="text-end">' + angka(roll.saldo_mutasi) + '</td>' +
                    '<td class="text-end">' + teksSelisih(roll.selisih) + '</td>' +
                    '<td><small>' + (hasil ?? '') + '</small></td>' +
                '</tr>';
            });

            $('#tabel_kandidat tbody').html(isi.length ? isi.join('') : '<tr><td colspan="6" class="text-center text-muted">Tidak ada roll yang beda.</td></tr>');
            $('#jumlah_kandidat').text(kandidat.filter(roll => !hasilProses[roll.id_roll]).length);
        }

        function cariRoll() {
            Swal.fire({
                title: 'Cari roll yang beda?',
                html: 'Report mutasi untuk semua roll akan dihitung, bisa makan waktu beberapa menit.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Cari',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#082149',
            }).then((result) => {
                if (!result.isConfirmed) return;

                Swal.fire({
                    title: 'Menghitung report mutasi...',
                    html: '<b>0</b> detik',
                    didOpen: () => {
                        Swal.showLoading();
                        let detik = 0;
                        const el = Swal.getPopup().querySelector('b');
                        setInterval(() => { detik++; el.textContent = detik; }, 1000);
                    },
                    allowOutsideClick: false,
                });

                $.ajax({
                    type: 'POST',
                    url: '{{ route('koreksi-selisih-roll-cari') }}',
                    data: { _token: '{{ csrf_token() }}' },
                    dataType: 'json',
                    success: function (response) {
                        if (response.status != 200) {
                            Swal.fire({ icon: 'error', html: response.message });
                            return;
                        }

                        kandidat = response.hasil.daftar;
                        infoCari = response.hasil;
                        hasilProses = {};
                        tampilkanInfoCari();
                        tampilkanKandidat();
                        Swal.fire({ icon: 'success', html: 'Ketemu <b>' + kandidat.length + '</b> roll yang beda.', confirmButtonColor: '#082149' });
                    },
                    error: function (jqXHR) {
                        Swal.fire({ icon: 'error', title: 'Error', html: jqXHR.responseText });
                    }
                });
            });
        }

        // Dikirim satu per satu supaya tidak timeout dan progresnya kelihatan
        async function prosesSemua() {
            const daftar = kandidat.filter(roll => !hasilProses[roll.id_roll]);
            if (daftar.length < 1) {
                Swal.fire({ icon: 'info', html: 'Tidak ada roll yang perlu diproses. Cari roll dulu.' });
                return;
            }

            const konfirmasi = await Swal.fire({
                title: 'Proses ' + daftar.length + ' roll?',
                html: 'Setiap roll di-sync dulu. Kalau masih beda dengan report, sisanya dicatat sebagai koreksi ' +
                    'dan qty scanned item disamakan dengan saldo report.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Proses',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#dc3545',
            });
            if (!konfirmasi.isConfirmed) return;

            Swal.fire({
                title: 'Proses roll...',
                html: '<span id="progres">0</span> / ' + daftar.length,
                didOpen: () => Swal.showLoading(),
                allowOutsideClick: false,
            });

            let rekap = { sync: 0, koreksi: 0, gagal: 0 };
            for (let i = 0; i < daftar.length; i++) {
                const idRoll = daftar[i].id_roll;
                try {
                    const response = await $.ajax({
                        type: 'POST',
                        url: '{{ route('koreksi-selisih-roll-proses') }}',
                        data: { _token: '{{ csrf_token() }}', id_roll: idRoll },
                        dataType: 'json',
                    });

                    if (response.status == 200) {
                        rekap[response.hasil]++;
                        hasilProses[idRoll] = '<span class="text-success">' + response.message + '</span>';
                    } else {
                        rekap.gagal++;
                        hasilProses[idRoll] = '<span class="text-danger">' + response.message + '</span>';
                    }
                } catch (e) {
                    rekap.gagal++;
                    hasilProses[idRoll] = '<span class="text-danger">Error server</span>';
                }
                $('#progres').text(i + 1);
            }

            tampilkanKandidat();
            tabelKoreksi.ajax.reload();

            Swal.fire({
                icon: rekap.gagal ? 'warning' : 'success',
                html: 'Sesuai setelah sync : <b>' + rekap.sync + '</b><br>' +
                    'Dikoreksi : <b>' + rekap.koreksi + '</b><br>' +
                    'Gagal / dilewati : <b>' + rekap.gagal + '</b> (lihat kolom Hasil)',
                confirmButtonColor: '#082149',
            });
        }

        function batalKoreksi(id, idRoll) {
            Swal.fire({
                title: 'Batalkan koreksi roll ' + idRoll + '?',
                html: 'Qty roll dihitung ulang tanpa koreksi ini.',
                input: 'text',
                inputPlaceholder: 'Alasannya apa?',
                inputValidator: (nilai) => !nilai ? 'Alasan wajib diisi' : null,
                showCancelButton: true,
                confirmButtonText: 'Batalkan Koreksi',
                cancelButtonText: 'Tutup',
                confirmButtonColor: '#6c757d',
            }).then((result) => {
                if (!result.isConfirmed) return;

                $.ajax({
                    type: 'POST',
                    url: '{{ route('koreksi-selisih-roll-batal') }}',
                    data: { _token: '{{ csrf_token() }}', id: id, alasan: result.value },
                    dataType: 'json',
                    success: function (response) {
                        Swal.fire({ icon: response.status == 200 ? 'success' : 'error', html: response.message, confirmButtonColor: '#082149' });
                        tabelKoreksi.ajax.reload(null, false);
                    },
                    error: function (jqXHR) {
                        Swal.fire({ icon: 'error', title: 'Error', html: jqXHR.responseText });
                    }
                });
            });
        }

        var tabelKoreksi;
        $(document).ready(function () {
            tampilkanInfoCari();
            tampilkanKandidat();

            tabelKoreksi = $('#tabel_koreksi').DataTable({
                processing: true,
                serverSide: true,
                ordering: false,
                ajax: {
                    url: '{{ route('koreksi-selisih-roll-list') }}',
                    data: function (d) {
                        d.status = $('#filter_status').val();
                    },
                },
                columns: [
                    { data: 'id_roll', name: 'k.id_roll', className: 'fw-bold' },
                    { data: 'detail_item', name: 'si.detail_item', defaultContent: '-', render: (d) => '<small>' + (d ?? '-') + '</small>' },
                    { data: 'qty_scanned_item', searchable: false, className: 'text-end', render: (d, t, row) => angka(d) + ' <small class="text-muted">' + (row.unit ?? '') + '</small>' },
                    { data: 'saldo_mutasi', searchable: false, className: 'text-end', render: angka },
                    { data: 'qty_koreksi', searchable: false, className: 'text-end', render: teksSelisih },
                    { data: 'qty_sekarang', searchable: false, className: 'text-end', render: angka },
                    { data: 'koreksi_at', searchable: false, className: 'text-nowrap' },
                    { data: 'created_by_username', name: 'k.created_by_username', defaultContent: '-' },
                    { data: 'status', searchable: false, className: 'text-center', render: (d) => d == 'aktif' ? '<span class="badge bg-success">Aktif</span>' : '<span class="badge bg-secondary">Batal</span>' },
                    { data: 'keterangan', searchable: false, defaultContent: '', render: (d) => d ? '<small>' + d.replace(/\n/g, '<br>') + '</small>' : '' },
                    { data: 'id', searchable: false, className: 'text-center', render: function (id, t, row) {
                        if (row.status != 'aktif') return '';
                        return '<button class="btn btn-secondary btn-sm" onclick="batalKoreksi(' + id + ', \'' + row.id_roll + '\')" title="Batalkan"><i class="fa-solid fa-rotate-left"></i></button>';
                    }},
                ],
                pageLength: 25,
                language: { processing: '<i class="fa fa-spinner fa-spin"></i> Memuat data...' },
            });
        });
    </script>
@endsection
