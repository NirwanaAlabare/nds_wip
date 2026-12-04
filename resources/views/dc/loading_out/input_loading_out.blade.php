@extends('layouts.index')

@section('custom-link')
    <!-- DataTables CSS -->
    <link rel="stylesheet" href="{{ asset('plugins/datatables 2.0/jquery.dataTables.min.css') }}">
    <link rel="stylesheet" href="{{ asset('plugins/datatables 2.0/dataTables.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('plugins/datatables 2.0/fixedColumns.bootstrap4.min.css') }}">
    <!-- jQuery -->
    <script src="{{ asset('plugins/datatables 2.0/jquery-3.3.1.js') }}"></script>


    <!-- Select2 -->
    <link rel="stylesheet" href="{{ asset('plugins/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css') }}">

    <style>
        .select2-container--bootstrap4 .select2-selection--single {
            height: 31px !important;
            padding: 0.25rem 0.5rem !important;
            font-size: 0.875rem !important;
        }

        .select2-container--bootstrap4 .select2-selection__rendered {
            line-height: 1.5 !important;
        }

        /* Khusus input stocker */
        #txtno_stocker {
            height: 50px;
            /* sesuaikan tinggi */
            font-size: 1.2rem;
            /* buat teks lebih besar */
            padding: 0.5rem 0.75rem;
        }

        /* Jika ingin tombol SCAN ikut menyesuaikan tinggi */
        #btn_scan {
            height: 50px;
            font-size: 1.1rem;
            line-height: 1;
        }
    </style>
@endsection

@section('content')
    <!-- Modal -->
    <div class="modal fade" id="DetailModal" tabindex="-1" aria-labelledby="DetailModalLabel" aria-hidden="true"
        data-bs-backdrop="static">
        <div class="modal-dialog modal-xl"> <!-- ubah modal-lg ke modal-sm/md sesuai kebutuhan -->
            <div class="modal-content">
                <div class="modal-header bg-sb text-white">
                    <h5 class="modal-title" id="DetailModalLabel">Detail Summary Transaksi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <!-- Isi form di sini -->

                    <div class="table-responsive">
                        <table id="datatable_det" class="table table-bordered table-hover align-middle w-100">
                            <thead class="bg-sb">
                                <tr>
                                    <th class="text-center">No. Karung</th>
                                    <th class="text-center">Item</th>
                                    <th class="text-center">Worksheet</th>
                                    <th class="text-center">Style</th>
                                    <th class="text-center">Color</th>
                                    <th class="text-center">Size</th>
                                    <th class="text-center">Qty (Pcs)</th>
                                </tr>
                            </thead>
                            <tfoot>
                                <tr>
                                    <th colspan="6" class="text-end">Total:</th>
                                    <th></th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                </div>
            </div>
        </div>
    </div>



    <div class="card card-sb">
        <div class="card-header">
            <h5 class="card-title fw-bold mb-0"><i class="fas fa-list"></i> Header Loading Out / WIP Out</h5>
        </div>
        <div class="card-body pb-0">
            <div class="row mb-3 gy-3">
                <div class="col-12 col-sm-6 col-lg-3">
                    <label for="cbo_sup"><small><b>Supplier :</b></small></label>
                    <select class="form-control form-control-sm select2bs4 select-border-primary visual-input"
                        id="cbo_sup" name="cbo_sup" style="width: 100%;" onchange="getno_po();">
                        <option selected="selected" value="" disabled="true">Pilih Supplier
                        </option>
                        @foreach ($data_supplier as $ds)
                            <option value="{{ $ds->isi }}">
                                {{ $ds->tampil }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <label for="cbo_po"><small><b>PO :</b></small></label>
                    <select class='form-control select2bs4 select-border-primary visual-input' style='width: 100%;'
                        name='cbo_po' id='cbo_po' onchange="dataTablePOReload();dataTableScanReload();"></select>
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <label for="cbo_dok"><small><b>Jenis Dokumen :</b></small></label>
                    <select class="form-control form-control-sm select2bs4 select-border-primary visual-input"
                        id="cbo_dok" name="cbo_dok" style="width: 100%;">
                        <option selected="selected" value="" disabled="true">Pilih Dokumen
                        </option>
                        @foreach ($data_dok as $dd)
                            <option value="{{ $dd->isi }}">
                                {{ $dd->tampil }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <label for="cbo_jns"><small><b>Jenis Pengeluaran :</b></small></label>
                    <select class="form-control form-control-sm select2bs4 select-border-primary visual-input"
                        id="cbo_jns" name="cbo_jns" style="width: 100%;">
                        <option selected="selected" value="" disabled="true">Pilih Jenis
                        </option>
                        @foreach ($data_jns as $dj)
                            <option value="{{ $dj->isi }}">
                                {{ $dj->tampil }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="row mb-3 gy-3">
                <div class="col-12 col-sm-6 col-lg-3">
                    <label for="txt_ket"><small><b>Tgl. Transaksi :</b></small></label>
                    <input type="date" class="form-control form-control-sm " id="tgl_trans" name="tgl_trans"
                        value="{{ date('Y-m-d') }}">
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <label for="txt_ket"><small><b>Keterangan :</b></small></label>
                    <input type="text" id="txt_ket" name="txt_ket"
                        class="form-control form-control-sm border-primary">
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <label for="txt_berat_panel"><small><b>Berat Set Panel:</b></small></label>
                    <div class="input-group input-group-sm">
                        <input type="text" id="txt_berat_panel" name="txt_berat_panel"
                            class="form-control form-control-sm border-primary">
                        <span class="input-group-text border-primary text-primary">KG</span>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <label for="txt_berat_karung"><small><b>Berat Karung:</b></small></label>
                    <div class="input-group input-group-sm">
                        <input type="text" id="txt_berat_karung" name="txt_berat_karung"
                            class="form-control form-control-sm border-primary">
                        <span class="input-group-text border-primary text-primary">KG</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="card-footer d-flex align-items-center px-3">
            <!-- Tombol kiri -->
            <button type="button" id="btndet_input" name="btndet_input" class="btn btn-primary btn-sm"
                data-bs-toggle="modal" data-bs-target="#DetailModal">
                <i class="fas fa-info"></i> Detail Input
            </button>

            <!-- Tombol kanan -->
            <button type="button" id="btnsave" name="btnsave" class="btn btn-success btn-sm ms-auto"
                onclick="saveLoadingOut()">
                <i class="fas fa-save me-1"></i> Save
            </button>
        </div>

    </div>

    <div class="card card-sb">
        <div class="card-header">
            <h5 class="card-title fw-bold mb-0"><i class="fas fa-list"></i> Detail PO </h5>
        </div>
        <div class="card-body pb-0">
            <div class="row mb-3">
                <div class="table-responsive">
                    <table id="datatable_po" class="table table-bordered table-hover align-middle w-100">
                        <thead class="bg-sb">
                            <tr>
                                <th class="text-center">Job Order</th>
                                <th class="text-center">WS</th>
                                <th class="text-center">ID Item</th>
                                <th class="text-center">Item</th>
                                <th class="text-center">Qty PO</th>
                                <th class="text-center">Unit</th>
                                <th class="text-center">Qty Outstanding</th>
                                <th class="text-center">Qty Out</th>
                                <th class="text-center">Balance</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>



    <div class="card card-sb">
        <div class="card-header">
            <h5 class="card-title fw-bold mb-0">
                <i class="fas fa-list"></i> Scan Stocker
            </h5>
        </div>

        <div class="card-body">

            <div class="row">
                <!-- ================= LEFT SIDE : INPUT ================= -->
                <div class="col-md-4 col-12 mb-3 mb-md-0 d-flex flex-column" id="scan-input-col">
                    <div class="border rounded p-3 flex-grow-1">

                    <!-- No Karung -->
                    <div class="mb-3">
                        <label for="txtno_karung" class="form-label">
                            <small><b>No. Karung</b></small>
                        </label>
                        <input type="text" id="txtno_karung" name="txtno_karung"
                            class="form-control form-control-sm border-primary" placeholder="Masukkan No. Karung">
                    </div>

                    <!-- No Stocker -->
                    <div>
                        <label class="form-label">
                            <small><b>No. Stocker</b></small>
                        </label>
                        <div class="input-group">
                            <input type="text" id="txtno_stocker" class="form-control border-primary"
                                placeholder="Scan stocker" autocomplete="off" style="height:50px; font-size:1.2rem;">
                            <button type="button" onclick="scan_stocker();"
                                class="btn btn-outline-primary border-primary">
                                SCAN
                            </button>
                        </div>
                    </div>

                    </div>
                </div>

                <!-- ================= RIGHT SIDE : DATATABLE ================= -->
                <div class="col-md-8 col-12" id="scan-table-col">

                    <div class="table-responsive">
                        <table id="datatable_scan" class="table table-bordered table-hover align-middle w-100">
                            <thead class="bg-sb">
                                <tr>
                                    <th class="text-center">ACT</th>
                                    <th class="text-center">No. Karung</th>
                                    <th class="text-center">No. Stocker</th>
                                    <th class="text-center">No. Cut</th>
                                    <th class="text-center">Panel</th>
                                    <th class="text-center">Group</th>
                                    <th class="text-center">WS</th>
                                    <th class="text-center">Style</th>
                                    <th class="text-center">Color</th>
                                    <th class="text-center">Size</th>
                                    <th class="text-center">Qty</th>
                                    <th class="text-center">Range</th>
                                </tr>
                            </thead>
                        </table>
                    </div>

                </div>
            </div>

        </div>
    </div>
@endsection

@section('custom-script')
    <!-- DataTables & Plugins -->
    <script src="{{ asset('plugins/select2/js/select2.full.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables 2.0/dataTables.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables 2.0/dataTables.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables 2.0/dataTables.fixedColumns.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables-rowsgroup/dataTables.rowsGroup.js') }}"></script>
    <script>
        // Select2 Autofocus
        $(document).on('select2:open', () => {
            document.querySelector('.select2-search__field').focus();
        });

        // Initialize Select2 Elements
        $('.select2').select2();

        // Initialize Select2BS4 Elements
        $('.select2bs4').select2({
            theme: 'bootstrap4',
        });

        function notif() {
            alert("Maaf, Fitur belum tersedia!");
        }
    </script>
    <script>
        $(document).ready(function() {
            $('#cbo_sup').val('').trigger('change');
            $('#cbo_dok').val('').trigger('change');
            $('#cbo_jns').val('').trigger('change');
            $('#txt_ket').val('');
            $('#txt_berat_panel').val('0');
            $('#txt_berat_karung').val('0');
            $('#txtno_karung').val('');

            $('#DetailModal').on('show.bs.modal', function() {

                datatable_det.ajax.reload();
            });
        });


        $(document).on('keydown', '#txtno_stocker', function(e) {

            if (e.key === 'Enter' || e.keyCode === 13 || e.keyCode === 9) {

                e.preventDefault();
                e.stopImmediatePropagation();

                const val = $(this).val();

                if (val !== '') {
                    scan_stocker();
                } else {
                    iziToast.warning({
                        title: 'KOSONG',
                        message: 'Input stocker masih kosong',
                        position: 'topCenter',
                        timeout: 1500,
                        close: false,
                        pauseOnHover: false
                    });
                }
                return false;
            }
        });


        function getno_po() {
            let cbo_sup = $('#cbo_sup').val();

            $.ajax({
                type: "GET",
                url: '{{ route('getpo_loading_out') }}',
                data: {
                    cbo_sup: cbo_sup
                },
                success: function(html) {
                    if (html !== "") {
                        $("#cbo_po").html(html);
                    }
                },
                error: function(xhr) {
                    console.error(xhr.responseText);
                }
            });
        }


        let datatable_po = $('#datatable_po').DataTable({
            ordering: false,
            processing: true,
            serverSide: false,
            paging: false,
            searching: true,
            scrollCollapse: true,
            autoWidth: false,
            responsive: false,
            scrollX: true,

            ajax: {
                url: '{{ route('get_list_po_loading_out') }}',
                type: "GET",
                data: function(d) {
                    d.id_po = $('#cbo_po').val();
                    console.log(d.id_po);
                }
            },

            columns: [{
                    data: 'jo_no'
                },
                {
                    data: 'ws'
                },
                {
                    data: 'id_item'
                },
                {
                    data: 'itemdesc'
                },
                {
                    data: 'qty_po'
                },
                {
                    data: 'unit'
                },
                {
                    data: 'qty_outstanding'
                },
                {
                    data: 'qty_input'
                },
                {
                    data: 'blc'
                }
            ],
            initComplete: function() {
                this.api().columns.adjust();
            }

        });

        function dataTablePOReload() {
            datatable_po.ajax.reload(null, false);

            datatable_po.off('draw.dt.adjust').on('draw.dt.adjust', function() {
                requestAnimationFrame(() => {
                    datatable_po.columns.adjust();
                });
            });
        }

        function scan_stocker() {

            let no_karung = $('#txtno_karung').val();
            let no_stocker = $('#txtno_stocker').val();
            let id_po = $('#cbo_po').val();

            console.log(id_po, no_stocker);

            // Validasi PO
            if (!id_po) {
                Swal.fire({
                    icon: 'warning',
                    title: 'PO Belum Dipilih',
                    text: 'Silakan pilih PO terlebih dahulu',
                    timer: 500,
                    showConfirmButton: false
                }).then(() => {
                    $('#cbo_po').focus();
                    $('#txtno_stocker').val('');
                });
                return;
            }

            // Validasi No Karung
            if (!no_karung) {
                Swal.fire({
                    icon: 'warning',
                    title: 'No Karung Kosong',
                    text: 'Silakan isi No Karung',
                    timer: 500,
                    showConfirmButton: false
                }).then(() => {
                    $('#txtno_karung').focus();
                    $('#txtno_stocker').val('');
                });
                return;
            }

            // Validasi No Stocker
            if (!no_stocker) {
                Swal.fire({
                    icon: 'warning',
                    title: 'No Stocker Kosong',
                    text: 'Silakan scan No Stocker',
                    timer: 500,
                    showConfirmButton: false
                }).then(() => {
                    $('#txtno_stocker').val('').focus();
                });
                return;
            }

            Swal.fire({
                title: 'Menyimpan...',
                text: 'Mohon tunggu, stocker sedang diproses',
                allowOutsideClick: false,
                allowEscapeKey: false,
                showConfirmButton: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            $.ajax({
                type: "POST",
                url: '{{ route('get_loading_out_stocker_info') }}',
                data: {
                    _token: "{{ csrf_token() }}",
                    no_karung: no_karung,
                    no_stocker: no_stocker,
                    id_po: id_po
                },
                dataType: "json",
                success: function(res) {

                    if (res.result === 'N') {

                        Swal.close();

                        iziToast.error({
                            title: 'Stocker Tidak Valid',
                            message: res.message || 'Stocker Tidak Valid',
                            position: 'topCenter',
                            timeout: 1500,
                            close: false,
                            focus: false,
                            pauseOnHover: false
                        });

                        $('#txtno_stocker').val('').focus();
                    } else {
                        saveTmpStocker();
                    }
                },
                error: function() {
                    Swal.close();

                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Gagal koneksi ke server'
                    });

                    $('#txtno_stocker').val('').focus();
                }
            });
        }


        function saveTmpStocker() {
            $.ajax({
                type: "POST",
                url: '{{ route('save_tmp_stocker_loading_out') }}',
                data: {
                    _token: "{{ csrf_token() }}",
                    id_po: $('#cbo_po').val(),
                    no_karung: $('#txtno_karung').val().trim(),
                    no_stocker: $('#txtno_stocker').val()
                },
                dataType: "json",
                success: function(res) {

                    Swal.close();

                    if (res.status === 'success') {
                        iziToast.success({
                            title: 'Berhasil',
                            message: res.message || 'Stocker berhasil disimpan',
                            position: 'topCenter',
                            timeout: 1500,
                            close: false,
                            progressBar: true
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: res.message || 'Gagal simpan stocker'
                        });
                    }
                },
                error: function() {
                    Swal.close();

                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Gagal koneksi ke server'
                    });
                },
                complete: function() {
                    dataTableScanReload();
                    dataTablePOReload();

                    $('#txtno_stocker').val('').focus();
                }
            });
        }

        // Sejajarkan panel input (kiri) dengan tabel scan (kanan):
        // panel kiri diberi jarak atas setinggi baris "Search" DataTables,
        // sehingga atas panel = atas header tabel. Di HP (kolom bertumpuk) tidak perlu.
        function alignScanInputPanel() {
            const inputCol = document.getElementById('scan-input-col');
            const tableCol = document.getElementById('scan-table-col');
            const tableBox = tableCol ? tableCol.querySelector('.dt-scroll, table') : null;

            if (!inputCol || !tableBox) {
                return;
            }

            if (window.innerWidth < 768) {
                inputCol.style.paddingTop = '';
                return;
            }

            const offset = tableBox.getBoundingClientRect().top - tableCol.getBoundingClientRect().top;
            inputCol.style.paddingTop = Math.max(offset, 0) + 'px';
        }

        $(window).on('resize', alignScanInputPanel);
        $('#datatable_scan').on('init.dt draw.dt', function () {
            setTimeout(alignScanInputPanel, 0);
        });

        let datatable_scan = $('#datatable_scan').DataTable({
            ordering: false,
            processing: true,
            serverSide: false,
            paging: false,
            searching: true,
            scrollCollapse: true,
            autoWidth: true,
            scrollX: true, // horizontal scroll
            scrollY: '400px', // tinggi tetap, bisa disesuaikan

            ajax: {
                url: '{{ route('get_list_tmp_scan_loading_out') }}',
                type: "GET",
                data: function(d) {
                    d.id_po = $('#cbo_po').val();
                }
            },

            columns: [{
                    data: null,
                    orderable: false,
                    searchable: false,
                    render: function(data, type, row) {
                        return `
            <div class="text-center align-middle visual-input">
                <button class="btn btn-outline-danger btn-sm btnDelete"
                        onclick="deleteTmp(${data.id}, '${data.id_qr_stocker}')">
                    Delete
                </button>
            </div>
                `;
                    }
                },
                {
                    data: 'no_karung'
                },
                {
                    data: 'id_qr_stocker'
                },
                {
                    data: 'no_cut'
                },
                {
                    data: 'itemdesc'
                },
                {
                    data: 'shell'
                },
                {
                    data: 'kpno'
                },
                {
                    data: 'styleno'
                },
                {
                    data: 'color'
                },
                {
                    data: 'size'
                },
                {
                    data: 'qty'
                },
                {
                    data: 'range_stocker'
                }
            ],
            initComplete: function() {
                this.api().columns.adjust();
            }

        });

        function dataTableScanReload() {
            datatable_scan.ajax.reload(null, false);

            datatable_scan.off('draw.dt.adjust').on('draw.dt.adjust', function() {
                requestAnimationFrame(() => {
                    datatable_scan.columns.adjust();
                });
            });
        }

        function deleteTmp(id, id_qr_stocker) {
            Swal.fire({
                title: 'Yakin ingin menghapus?',
                html: `<b>QR Stocker:</b> ${id_qr_stocker}`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Hapus',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        type: 'POST',
                        url: '{{ route('loading_out_delete_tmp') }}', // Your delete route
                        data: {
                            _token: '{{ csrf_token() }}',
                            id: id
                        },
                        success: function(response) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil',
                                text: response.message,
                                timer: 500,
                                showConfirmButton: false
                            });
                            dataTableScanReload();
                            dataTablePOReload();
                        },
                        error: function() {
                            Swal.fire('Gagal', 'Data tidak dapat dihapus', 'error');
                        }
                    });
                }
            });
        }

        function saveLoadingOut() {

            let cbo_sup = $('#cbo_sup').val();
            let id_po = $('#cbo_po').val();
            let cbo_dok = $('#cbo_dok').val();
            let cbo_jns = $('#cbo_jns').val();
            let tgl_trans = $('#tgl_trans').val();
            let txt_ket = $('#txt_ket').val();
            let txt_berat_panel = $('#txt_berat_panel').val();
            let txt_berat_karung = $('#txt_berat_karung').val();

            if (!cbo_sup || !id_po || !cbo_dok || !cbo_jns) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Data belum lengkap',
                    text: 'Mohon lengkapi data terlebih dahulu.'
                });
                return;
            }

            Swal.fire({
                title: 'Simpan data Loading Out?',
                text: 'Pastikan data sudah benar.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Simpan',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (!result.isConfirmed) return;

                $('#btnsave').prop('disabled', true);

                $.ajax({
                    type: "POST",
                    url: '{{ route('save_loading_out') }}',
                    data: {
                        _token: '{{ csrf_token() }}',
                        cbo_sup,
                        id_po,
                        cbo_dok,
                        cbo_jns,
                        tgl_trans,
                        txt_ket,
                        txt_berat_panel,
                        txt_berat_karung
                    },
                    success: function(response) {
                        if (response.status === 'success') {
                            Swal.fire({
                                title: 'Berhasil Disimpan!',
                                html: `No Form: <b>${response.no_form}</b>`,
                                icon: 'success',
                                confirmButtonText: 'OK'
                            }).then(() => {
                                location.reload(); // reload setelah user klik OK
                            });
                        } else {
                            Swal.fire('Gagal', response.message, 'error');
                        }

                    },
                    error: function(xhr) {
                        let message = 'Gagal menyimpan data.';

                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            message = xhr.responseJSON.message;
                        }

                        Swal.fire({
                            icon: 'warning',
                            title: 'Tidak bisa disimpan',
                            text: message
                        });
                    },

                    complete: function() {
                        $('#btnsave').prop('disabled', false);
                    }
                });

            });
        }


        let datatable_det = $('#datatable_det').DataTable({
            ordering: false,
            processing: true,
            serverSide: false,
            paging: false,
            searching: true,
            scrollCollapse: true,
            autoWidth: false,
            responsive: false,
            scrollX: true,

            ajax: {
                url: '{{ route('get_det_summary_loading_out') }}',
                type: "GET",
                data: function(d) {
                    d.id_po = $('#cbo_po').val();
                }
            },

            columns: [{
                    data: 'no_karung',
                    className: 'text-center align-middle'
                },
                {
                    data: 'itemdesc',
                    className: 'text-center align-middle'
                },
                {
                    data: 'kpno',
                    className: 'text-center align-middle'
                },
                {
                    data: 'styleno',
                    className: 'text-center align-middle'
                },
                {
                    data: 'color',
                    className: 'text-center align-middle'
                },
                {
                    data: 'size',
                    className: 'text-center align-middle'
                },
                {
                    data: 'qty',
                    className: 'text-center align-middle'
                }
            ],

            footerCallback: function(row, data, start, end, display) {
                var api = this.api();

                // Menghitung total qty di kolom terakhir (index 6)
                var total = api
                    .column(6, {
                        page: 'current'
                    })
                    .data()
                    .reduce(function(a, b) {
                        return parseFloat(a) + parseFloat(b);
                    }, 0);

                // Menampilkan total di footer
                $(api.column(6).footer()).html(total.toLocaleString());
            },

            initComplete: function() {
                this.api().columns.adjust();
            }

        });
    </script>
@endsection
