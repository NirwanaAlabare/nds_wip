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
    <div class="card card-sb">
        <div class="card-header">
            <h5 class="card-title">
                <i class="fa fa-solid fa-rotate fa-sm"></i> Undo Output
            </h5>
        </div>
        <div class="card-body">
            <div class="form-group mt-3">
                <label class='form-label'>Department</label>
                <select class="form-select" name="department" id="department">
                    <option value="qc">QC</option>
                    <option value="packing">FINISHING</option>
                    {{-- <option value="packing_po">PACKING</option> --}}
                    <option value="qc_fns_pck_return">QC FNS PCK RETUR</option>
                </select>
            </div>
            <label class="form-label">Kode Numbering :</label>
            <textarea class="form-control" name="kode_numbering" id="kode_numbering" cols="30" rows="10"></textarea>
            <div class="form-text">Contoh : <br>&nbsp;&nbsp;&nbsp;<b> {{ date("Y") }}_1_1</b><br>&nbsp;&nbsp;&nbsp;<b> {{ date("Y") }}_1_2</b><br>&nbsp;&nbsp;&nbsp;<b> {{ date("Y") }}_1_3</b></div>
        </div>

        <div class="card-footer border-1">
            <button class="btn btn-sb btn-block" onclick="listTableReload()"><i class="fa fa-solid fa-search"></i> Search</button>
        </div>
    </div>
    <div class="card">
        <div class="card-header bg-sb-secondary">
            <h5 class="card-title">
                <i class="fas fa-list fa-sm"></i> List Data
            </h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-sm" id="list-table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Type</th>
                            <th>WS</th>
                            <th>Style</th>
                            <th>Color</th>
                            <th>Size</th>
                            <th>Status</th>
                            <th>Line</th>
                            <th>Waktu</th>
                            <th>Defect</th>
                            <th>Alokasi</th>
                        </tr>
                    </thead>
                    <tbody>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer border-1">
            <button type="button" class="btn btn-sb-secondary btn-block" onclick="undoOutputSubmit()"><i class="fa fa-rotate"></i> UNDO</button>
            <button type="button" class="btn btn-success btn-block" onclick="restoreUndoOutputSubmit()"><i class="fa fa-circle"></i> RESTORE</button>
        </div>
    </div>
    <div class="card">
        <div class="card-header bg-sb">
            <h5 class="card-title text-light">
                <i class="fa fa-calendar fa-sm"></i> Update Tanggal Output
            </h5>
        </div>
        <div class="card-body">
            <label class="form-label">Ubah Tanggal Output Ke :</label>
            <input type="date" class="form-control" name="tanggal_baru" id="tanggal_baru" value="{{ date('Y-m-d') }}">
            <div class="form-text">Hanya tanggal yang diubah, jam output tetap. Berlaku untuk kode numbering &amp; department di atas.</div>
        </div>
        <div class="card-footer border-1">
            <button type="button" class="btn btn-primary btn-block" onclick="changeOutputDateSubmit()"><i class="fa fa-calendar"></i> UBAH TANGGAL</button>
        </div>
    </div>
@endsection

@section('custom-script')
    <!-- DataTables & Plugins -->
    <script src="{{ asset('plugins/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables-responsive/js/dataTables.responsive.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables-responsive/js/responsive.bootstrap4.min.js') }}"></script>

    <!-- Select2 -->
    <script src="{{ asset('plugins/select2/js/select2.full.min.js') }}"></script>
    <script>
        $('.select2').select2()
        $('.select2bs4').select2({
            theme: 'bootstrap4'
        })

        let listTable = $("#list-table").DataTable({
            ordering: false,
            processing: true,
            serverSide: true,
            ajax: {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                url: '{{ route('get-output-post') }}',
                dataType: 'json',
                dataSrc: 'data',
                scrollY: '400px',
                data: function(d) {
                    d.kode_numbering = $('#kode_numbering').val();
                    d.department = $('#department').val();
                },
            },
            columns: [
                { data: "kode_numbering" },
                { data: "type" },
                { data: "ws" },
                { data: "style" },
                { data: "color" },
                { data: "size" },
                { data: "status" },
                { data: "sewing_line" },
                { data: "updated_at" },
                { data: "defect" },
                { data: "allocation" }
            ],
            columnDefs: [
                {
                    targets: "_all",
                    className: "text-nowrap",
                    render: (data, type, row, meta) => data
                },
            ]
        });

        function listTableReload() {
            listTable.ajax.reload();
        }

        function undoOutputSubmit() {
            Swal.fire({
                title: 'UNDO Output',
                html: '<span class="text-danger"><b>Critical</b></span> <br> Yakin akan UNDO OUTPUT ini?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'UNDO',
                cancelButtonText: 'BATAL',
                confirmButtonColor: "#dc3545"
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById("loading").classList.remove("d-none");

                    $.ajax({
                        url: "{{ route('undo-output-submit') }}",
                        type: "post",
                        data: {
                            kode_numbering: $("#kode_numbering").val(),
                            department: $("#department").val()
                        },
                        dataType: "json",
                        success: function (res) {
                            document.getElementById("loading").classList.add("d-none");

                            console.log(res);

                            if (res.length > 0) {
                                let message = res.join("<br>");

                                Swal.fire({
                                    icon: 'info',
                                    title: 'Info',
                                    html: message,
                                    showCancelButton: false,
                                    showConfirmButton: true,
                                    confirmButtonText: 'Oke',
                                    confirmButtonColor: "#082149",
                                });

                                listTableReload();
                            }else{
                                Swal.fire({
                                    icon: 'info',
                                    title: 'Info',
                                    html: res.message,
                                    showCancelButton: false,
                                    showConfirmButton: true,
                                    confirmButtonText: 'Oke',
                                    confirmButtonColor: "#082149",
                                });
                            }
                        }
                    });
                }
            });
        }

        function restoreUndoOutputSubmit() {
            Swal.fire({
                title: 'Restore UNDO Output',
                html: '<span class="text-danger"><b>Critical</b></span> <br> Yakin akan Restore UNDO OUTPUT ini?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'RESTORE',
                cancelButtonText: 'BATAL',
                confirmButtonColor: "#dc3545"
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById("loading").classList.remove("d-none");

                    $.ajax({
                        url: "{{ route('restore-undo-submit') }}",
                        type: "post",
                        data: {
                            kode_numbering: $("#kode_numbering").val(),
                            department: $("#department").val()
                        },
                        dataType: "json",
                        success: function (res) {
                            document.getElementById("loading").classList.add("d-none");

                            if (res) {

                                if(res.status == 400){
                                    Swal.fire({
                                        icon: 'info',
                                        title: 'Info',
                                        html: res.message,
                                        showCancelButton: false,
                                        showConfirmButton: true,
                                        confirmButtonText: 'Oke',
                                        confirmButtonColor: "#082149",
                                    });
                                }else{

                                    let messageRft = (res.rft.length)+" RFT <br>";
                                    let messageDefect = (res.defect.length)+" Defect <br>";
                                    let messageRework = (res.rework.length)+" Rework <br>";
                                    let messageReject = (res.reject.length)+" Reject <br>";
                                    let message = messageRft + messageDefect + messageRework + messageReject + (res.message ? "<br>" + res.message : "");
    
                                    Swal.fire({
                                        icon: 'info',
                                        title: 'Info',
                                        html: message,
                                        showCancelButton: false,
                                        showConfirmButton: true,
                                        confirmButtonText: 'Oke',
                                        confirmButtonColor: "#082149",
                                    });
                                }
                            }

                            listTableReload();
                        },
                        error: function(jqXHR) {
                            document.getElementById("loading").classList.add("d-none");

                            console.log(jqXHR);

                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: 'Terjadi kesalahan saat memproses permintaan.',
                                showCancelButton: false,
                                showConfirmButton: true,
                                confirmButtonText: 'Oke',
                                confirmButtonColor: "#082149",
                            });
                        }
                    });
                }
            });
        }

        function changeOutputDateSubmit() {
            let tanggalBaru = $("#tanggal_baru").val();

            if (!$("#kode_numbering").val().trim() || !tanggalBaru) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Peringatan',
                    html: 'Kode Numbering dan Tanggal harus diisi.',
                    confirmButtonText: 'Oke',
                    confirmButtonColor: "#082149",
                });

                return;
            }

            Swal.fire({
                title: 'Ubah Tanggal Output',
                html: '<span class="text-danger"><b>Critical</b></span> <br> Yakin akan mengubah tanggal output ini ke <b>' + tanggalBaru + '</b>?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'UBAH',
                cancelButtonText: 'BATAL',
                confirmButtonColor: "#dc3545"
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById("loading").classList.remove("d-none");

                    $.ajax({
                        url: "{{ route('change-output-date-submit') }}",
                        type: "post",
                        data: {
                            kode_numbering: $("#kode_numbering").val(),
                            department: $("#department").val(),
                            tanggal: tanggalBaru
                        },
                        dataType: "json",
                        success: function (res) {
                            document.getElementById("loading").classList.add("d-none");

                            Swal.fire({
                                icon: res.status == 200 ? 'success' : 'info',
                                title: 'Info',
                                html: res.message,
                                showCancelButton: false,
                                showConfirmButton: true,
                                confirmButtonText: 'Oke',
                                confirmButtonColor: "#082149",
                            });

                            listTableReload();
                        },
                        error: function(jqXHR) {
                            document.getElementById("loading").classList.add("d-none");

                            console.log(jqXHR);

                            let message = 'Terjadi kesalahan saat memproses permintaan.';
                            if (jqXHR.responseJSON && jqXHR.responseJSON.errors) {
                                message = Object.values(jqXHR.responseJSON.errors).flat().join('<br>');
                            }

                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                html: message,
                                showCancelButton: false,
                                showConfirmButton: true,
                                confirmButtonText: 'Oke',
                                confirmButtonColor: "#082149",
                            });
                        }
                    });
                }
            });
        }
    </script>
@endsection
