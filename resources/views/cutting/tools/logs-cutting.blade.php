@extends('layouts.index')

@section('custom-link')
    <!-- DataTables -->
    <link rel="stylesheet" href="{{ asset('plugins/datatables-bs4/css/dataTables.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('plugins/datatables-responsive/css/responsive.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('plugins/datatables-buttons/css/buttons.bootstrap4.min.css') }}">

    <!-- Select2 -->
    <link rel="stylesheet" href="{{ asset('plugins/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css') }}">
@endsection

@section('content')
    <div class="d-flex justify-content-between mb-3">
        <h5 class="fw-bold text-sb"><i class="fa-solid fa-gears"></i> Logs Cutting</h5>
        <a href="{{ route('cutting-tools') }}" class="btn btn-primary btn-sm px-1 py-1"><i class="fas fa-reply"></i> Kembali ke Tools</a>
    </div>

    <div class="card card-sb">
        <div class="card-header">
            <h5 class="card-title fw-bold mb-0">Logs Cutting</h5>
        </div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-3">
                    <label>Tanggal Awal</label>
                    <input type="date" class="form-control" name="logs_cutting_tanggal_awal" id="logs_cutting_tanggal_awal" value="{{ date('Y-m-d') }}">
                </div>

                <div class="col-md-3">
                    <label>Tanggal Akhir</label>
                    <input type="date" class="form-control" name="logs_cutting_tanggal_akhir" id="logs_cutting_tanggal_akhir" value="{{ date('Y-m-d') }}">
                </div>

                <div class="col-md-3">
                    <label>Type</label>
                    <select class="form-control select2bs4" name="logs_cutting_subject_type" id="logs_cutting_subject_type">
                        <option value="form_cut_input">Form Cutting</option>
                        <option value="form_cut_piece">Form Cut Piece</option>
                        <option value="scanned_item">Scanned Item</option>
                        <option value="form_reject">Form Reject</option>
                    </select>
                </div>

                <div class="col-md-3">
                    <label>Activity</label>
                    <select class="form-control select2bs4" name="logs_cutting_activity" id="logs_cutting_activity">
                        <option value="">Semua</option>
                    </select>
                </div>
            </div>

            <div class="row justify-content-end mb-3">
                <div class="col-md-auto">
                    <a onclick="exportExcelLogsCutting()" class="btn btn-outline-success">
                        <i class="fas fa-file-excel fa-sm"></i> Export Excel
                    </a>
                    <button type="button" class="btn btn-primary" id="btn-restore-selected" onclick="restoreSelectedLogs()" disabled>
                        <i class="fa fa-undo"></i> Restore Terpilih (<span id="selected-log-count">0</span>)
                    </button>
                </div>
            </div>

            <div class="row">
                <div class="col-md-12 table-responsive">
                    <table class="table table-bordered w-100" id="datatable-logs-cutting">
                        <thead>
                            <tr>
                                <th class="text-center"><input type="checkbox" id="check-all-logs" title="Pilih semua di halaman ini"></th>
                                <th>Action</th>
                                <th>ID</th>
                                <th>Tanggal</th>
                                <th>Subject ID</th>
                                <th>Activity</th>
                                <th>Type</th>
                                <th>Route</th>
                                <th>Properties</th>
                                <th>User</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('custom-script')
    <script src="{{ asset('plugins/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables-responsive/js/dataTables.responsive.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables-responsive/js/responsive.bootstrap4.min.js') }}"></script>

    <!-- Select2 -->
    <script src="{{ asset('plugins/select2/js/select2.full.min.js') }}"></script>

    <script>
        $('.select2bs4').select2({
            theme: 'bootstrap4'
        });

        $(document).ready(function () {
            loadActivity();
            logsCuttingReload();
        });

        // Toggle tampilan properties panjang
        $(document).on('click', '.btn-toggle-properties-cutting', function (e) {
            e.preventDefault();
            let $wrap = $(this).prev('.properties-cutting-wrap');
            let expanded = $wrap.data('expanded');
            if (expanded) {
                $wrap.css('max-height', '42px').data('expanded', false);
                $(this).html('<i class="fas fa-chevron-down fa-xs"></i> Lihat');
            } else {
                $wrap.css('max-height', $wrap[0].scrollHeight + 'px').data('expanded', true);
                $(this).html('<i class="fas fa-chevron-up fa-xs"></i> Sembunyikan');
            }
        });

        // Satu view untuk Form Cutting, Form Cut Piece & Scanned Item (dipilih lewat Type)
        $('#logs_cutting_subject_type').on('change', function() {
            // Reset activity dulu, karena daftar activity tiap type berbeda
            $('#logs_cutting_activity').html('<option value="">Semua</option>');
            loadActivity();
            logsCuttingReload();
        });

        $('#logs_cutting_tanggal_awal, #logs_cutting_tanggal_akhir, #logs_cutting_activity').on('change', function () {
            logsCuttingReload();
        });

        let logsCuttingTable = null;

        // ID log yang dicentang (tetap tersimpan saat pindah halaman tabel)
        let selectedLogIds = new Set();

        function updateSelectedLogs() {
            $('#selected-log-count').text(selectedLogIds.size);
            $('#btn-restore-selected').prop('disabled', selectedLogIds.size < 1);

            const $checks = $('#datatable-logs-cutting tbody .check-log');
            $('#check-all-logs').prop('checked', $checks.length > 0 && $checks.length == $checks.filter(':checked').length);
        }

        $(document).on('change', '#datatable-logs-cutting .check-log', function () {
            const id = parseInt(this.value);
            this.checked ? selectedLogIds.add(id) : selectedLogIds.delete(id);
            updateSelectedLogs();
        });

        $(document).on('click', '#check-all-logs', function (e) {
            // Jangan ikut memicu sorting header
            e.stopPropagation();

            const checked = this.checked;
            $('#datatable-logs-cutting tbody .check-log').each(function () {
                this.checked = checked;
                const id = parseInt(this.value);
                checked ? selectedLogIds.add(id) : selectedLogIds.delete(id);
            });
            updateSelectedLogs();
        });

        function logsCuttingReload() {
            // Filter berubah / setelah restore: kosongkan pilihan
            selectedLogIds.clear();
            updateSelectedLogs();

            if ($.fn.DataTable.isDataTable('#datatable-logs-cutting')) {
                $('#datatable-logs-cutting').DataTable().ajax.reload();
                return;
            }

            logsCuttingTable = $('#datatable-logs-cutting').DataTable({
                processing: true,
                serverSide: true,
                destroy: true,
                order: [[3, 'desc']],
                pageLength: 25,
                ajax: {
                    url: "{{ route('get-logs-cutting') }}",
                    type: "GET",
                    data: function(d) {
                        d.tanggal_awal = $('#logs_cutting_tanggal_awal').val();
                        d.tanggal_akhir = $('#logs_cutting_tanggal_akhir').val();
                        d.subject_type = $('#logs_cutting_subject_type').val();
                        d.activity = $('#logs_cutting_activity').val();
                    }
                },
                columns: [
                    {
                        // Checkbox mass restore, hanya untuk log yang bisa di-restore
                        data: 'can_restore',
                        orderable: false,
                        searchable: false,
                        className: 'text-center',
                        render: (data, type, row) => {
                            if (!data || !row.id) return '';
                            const checked = selectedLogIds.has(parseInt(row.id)) ? 'checked' : '';
                            return `<input type="checkbox" class="check-log" value="${row.id}" ${checked}>`;
                        },
                    },
                    {
                        data: 'can_restore',
                        orderable: false,
                        searchable: false,
                        className: 'text-center',
                        render: (data, type, row) => {
                            // Hanya log activity_log (punya ID) dengan event yang didukung restoreActivityLog
                            if (!data || !row.id) return '-';
                            return `<button type="button" class="btn btn-sm btn-primary" onclick="restoreLog(${row.id})" title="Restore dari log #${row.id}">
                                        <i class="fa fa-undo"></i>
                                    </button>`;
                        },
                    },
                    {
                        data: 'id'
                    },
                    {
                        data: 'created_at'
                    },
                    {
                        data: 'subject_id'
                    },
                    {
                        data: 'activity'
                    },
                    {
                        data: 'subject_type'
                    },
                    {
                        // Hanya terisi untuk Form Cut Piece (activity_log_history)
                        data: 'route_name',
                    },
                    {
                        data: 'properties_formatted',
                        orderable: false,
                    },
                    {
                        data: 'user_name'
                    }
                ],
                columnDefs: [
                    {
                        targets: [8],
                        render: (data) => {
                            if (!data || data === '-') return '-';
                            return `
                                <div class="properties-cutting-wrap" style="max-height:45px;overflow:hidden;transition:max-height .3s ease;">
                                    <small>${data}</small>
                                </div>
                                <a href="#" class="btn-toggle-properties-cutting text-primary" style="font-size:11px;cursor:pointer;">
                                    <i class="fas fa-chevron-down fa-xs"></i> Lihat
                                </a>`;
                        },
                    },
                    {
                        targets: '_all',
                        defaultContent: '-',
                    },
                ],
                drawCallback: function () {
                    updateSelectedLogs();
                },
                initComplete: function() {
                    var api = this.api();
                    // Baris filter : clone tanpa event & kelas sorting supaya klik / ketik di input tidak ikut mengurutkan
                    $('#datatable-logs-cutting thead tr:first').clone().appendTo('#datatable-logs-cutting thead');
                    $('#datatable-logs-cutting thead tr:eq(1) th').each(function(i) {
                        $(this).removeClass('sorting sorting_asc sorting_desc').removeAttr('aria-sort aria-label tabindex');

                        // Kolom yang tidak bisa difilter (Action, Route) dikosongkan
                        if (!api.settings()[0].aoColumns[i].bSearchable) {
                            $(this).html('');
                            return;
                        }

                        $(this).html('<input type="text" class="form-control form-control-sm" placeholder="Filter..." />');

                        let timer = null;
                        $('input', this).on('click', function(e) {
                            e.stopPropagation();
                        }).on('keyup change', function() {
                            const value = this.value;
                            clearTimeout(timer);
                            timer = setTimeout(function() {
                                if (api.column(i).search() !== value) {
                                    api.column(i).search(value).draw();
                                }
                            }, 400);
                        });
                    });
                },
            });
        }

        function loadActivity() {
            $.ajax({
                url: "{{ route('get-logs-cutting-activity') }}",
                type: "GET",
                data: {
                    subject_type: $('#logs_cutting_subject_type').val()
                },
                success: function(res) {
                    let html = '<option value="">Semua</option>';

                    $.each(res, function(i, item) {
                        html += `<option value="${item}">${item}</option>`;
                    });

                    $('#logs_cutting_activity').html(html);
                }
            });
        }

        function restoreLog(logId) {
            Swal.fire({
                title: 'Anda Yakin?',
                text: `Akan memulihkan data dari log ID #${logId}. Tindakan ini tidak dapat diurungkan.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Ya, Lanjutkan!',
                cancelButtonText: 'Batal',
            }).then((result) => {
                if (!result.isConfirmed) return;

                Swal.fire({ title: 'Please Wait...', html: 'Restoring Data...', didOpen: () => { Swal.showLoading(); }, allowOutsideClick: false });

                $.ajax({
                    url: '{{ route('restore-activity-log') }}',
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        log_id: logId
                    },
                    success: function(res) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            text: res.message,
                            showConfirmButton: true,
                        });

                        // Restore menulis log baru, jadi muat ulang tabel
                        logsCuttingReload();
                    },
                    error: function(jqXHR) {
                        let res = jqXHR.responseJSON;
                        let message = (res && res.message ? res.message : 'Terjadi kesalahan.');
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: message,
                            showConfirmButton: true,
                        });
                    }
                });
            });
        }

        function restoreSelectedLogs() {
            const logIds = Array.from(selectedLogIds);

            if (logIds.length < 1) {
                Swal.fire({ icon: 'warning', title: 'Gagal', text: 'Belum ada log yang dipilih.' });
                return;
            }

            Swal.fire({
                title: 'Anda Yakin?',
                html: `Akan memulihkan data dari <b>${logIds.length}</b> log terpilih (diproses dari log terbaru ke terlama).<br>Tindakan ini tidak dapat diurungkan.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Ya, Lanjutkan!',
                cancelButtonText: 'Batal',
            }).then((result) => {
                if (!result.isConfirmed) return;

                Swal.fire({ title: 'Please Wait...', html: `Restoring ${logIds.length} log...`, didOpen: () => { Swal.showLoading(); }, allowOutsideClick: false });

                $.ajax({
                    url: '{{ route('restore-activity-log-mass') }}',
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        log_ids: logIds
                    },
                    complete: function(jqXHR) {
                        const res = jqXHR.responseJSON || {};
                        const failed = res.failed || [];

                        let html = res.message || 'Terjadi kesalahan.';
                        if (failed.length) {
                            html += '<div class="text-start mt-2" style="max-height:200px;overflow:auto;font-size:12px;">'
                                + failed.map(f => `<b>#${f.log_id}</b>: ${$('<div>').text(f.message).html()}`).join('<br>')
                                + '</div>';
                        }

                        const ok = res.success && res.success.length;
                        Swal.fire({
                            icon: !ok ? 'error' : (failed.length ? 'warning' : 'success'),
                            title: !ok ? 'Gagal' : (failed.length ? 'Sebagian Berhasil' : 'Berhasil'),
                            html: html,
                            showConfirmButton: true,
                        });

                        if (ok) {
                            logsCuttingReload();
                        }
                    }
                });
            });
        }

        function exportExcelLogsCutting() {
            Swal.fire({ title: 'Please Wait...', html: 'Exporting Data...', didOpen: () => { Swal.showLoading(); }, allowOutsideClick: false });
            $.ajax({
                type: 'GET',
                url: "{{ route('export-logs-cutting') }}",
                data: {
                    tanggal_awal  : $('#logs_cutting_tanggal_awal').val(),
                    tanggal_akhir : $('#logs_cutting_tanggal_akhir').val(),
                    subject_type  : $('#logs_cutting_subject_type').val(),
                    activity      : $('#logs_cutting_activity').val(),
                },
                xhrFields: { responseType: 'blob' },
                success: function(response) {
                    Swal.close();
                    let link = document.createElement('a');
                    link.href = window.URL.createObjectURL(new Blob([response]));
                    const prefix = {
                        form_cut_input: 'Logs_Cutting_',
                        form_cut_piece: 'Logs_Cutting_Piece_',
                        scanned_item: 'Logs_Scanned_Item_',
                        form_reject: 'Logs_Form_Reject_',
                    }[$('#logs_cutting_subject_type').val()] || 'Logs_Cutting_';
                    link.download = prefix + $('#logs_cutting_tanggal_awal').val() + '_' + $('#logs_cutting_tanggal_akhir').val() + '.xlsx';
                    link.click();
                },
                error: function() { Swal.fire({ title: 'Gagal Export', icon: 'error' }); }
            });
        }
    </script>
@endsection
