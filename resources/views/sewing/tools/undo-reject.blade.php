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
                <i class="fa fa-solid fa-rotate fa-sm"></i> Undo Reject
            </h5>
        </div>
        <div class="card-body">
            <div class="form-group mt-3">
                <label class='form-label'>Department</label>
                <select class="form-select" name="department" id="department">
                    <option value="qc">QC</option>
                    <option value="packing">FINISHING</option>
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
                            <th>Tanggal</th>
                            <th>Grade</th>
                            <th>Defect Type</th>
                            <th>Defect Area</th>
                            <th>Alokasi</th>
                        </tr>
                    </thead>
                    <tbody>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer border-1">
            <button type="button" class="btn btn-sb-secondary btn-block" onclick="undoRejectSubmit()"><i class="fa fa-rotate"></i> UNDO</button>
            <button type="button" class="btn btn-success btn-block" onclick="restoreUndoRejectSubmit()"><i class="fa fa-circle"></i> RESTORE</button>
            <div class="form-text">Restore mengembalikan reject in / reject out yang di-undo berdasarkan kode numbering &amp; department di atas.</div>
        </div>
    </div>

    <div class="card card-primary">
        <div class="card-header">
            <h5 class="card-title">
                <i class="fa fa-edit fa-sm"></i> Update Reject In
            </h5>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Tanggal</label>
                    <input type="date" class="form-control" id="update_tanggal" min="{{ periodeClosingMinDate() }}" max="{{ date('Y-m-d') }}">
                    <div class="form-text">Tidak boleh sebelum tanggal reject dan tidak boleh setelah tanggal reject out.</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Grade</label>
                    <select class="form-select select2bs4" id="update_grade" style="width: 100%;">
                        <option value="">Tidak Diubah</option>
                        @foreach ($grades as $grade)
                            <option value="{{ $grade }}">{{ $grade }}</option>
                        @endforeach
                        <option value="-">Tanpa Grade</option>
                    </select>
                </div>
            </div>
            <small class="text-danger">* Jam tetap, hanya tanggal yang diubah. Kosongkan yang tidak ingin diubah.</small>
        </div>
        <div class="card-footer border-1">
            <button type="button" class="btn btn-primary btn-block" onclick="updateRejectIn()"><i class="fa fa-save"></i> UPDATE</button>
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
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                url: '{{ route('get-reject-in') }}',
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
                { data: "output_type" },
                { data: "ws" },
                { data: "style" },
                { data: "color" },
                { data: "size" },
                { data: "status" },
                { data: "sewing_line" },
                { data: "time_out" },
                { data: "time_in" },
                { data: "grade" },
                { data: "defect_type" },
                { data: "defect_area" },
                { data: "allocation" }
            ],
            columnDefs: [
                {
                    targets: "_all",
                    className: "text-nowrap",
                    render: (data, type, row, meta) => data
                },
                {
                    // Tanggal
                    targets: [9],
                    className: "text-nowrap",
                    render: (data, type, row, meta) => data ? formatDateTime(data) : "-"
                },
                {
                    // Grade
                    targets: [10],
                    className: "text-nowrap",
                    render: (data, type, row, meta) => data ? data : "-"
                },
            ]
        });

        function listTableReload() {
            listTable.ajax.reload();
        }

        function updateRejectIn() {
            let tanggal = $("#update_tanggal").val();
            let grade = $("#update_grade").val();

            if (!$("#kode_numbering").val() || (!tanggal && !grade)) {
                Swal.fire({
                    icon: "warning",
                    html: "Harap isi kode numbering dan tanggal / grade.",
                });

                return;
            }

            Swal.fire({
                title: 'Update Reject In',
                html: (tanggal ? "Tanggal ke <b>"+tanggal+"</b><br>" : "")+(grade ? "Grade ke <b>"+$("#update_grade option:selected").text()+"</b>" : ""),
                icon: 'info',
                showCancelButton: true,
                confirmButtonText: 'UPDATE',
                cancelButtonText: 'BATAL',
                confirmButtonColor: "#082149"
            }).then((result) => {
                if (!result.isConfirmed) {
                    return;
                }

                document.getElementById("loading").classList.remove("d-none");

                $.ajax({
                    url: "{{ route('update-reject-in') }}",
                    type: "post",
                    data: {
                        kode_numbering: $("#kode_numbering").val(),
                        department: $("#department").val(),
                        tanggal: tanggal,
                        grade: grade,
                    },
                    dataType: "json",
                    success: function (res) {
                        document.getElementById("loading").classList.add("d-none");

                        Swal.fire({
                            icon: res.status == 200 ? "success" : "error",
                            html: res.message,
                        });

                        if (res.status == 200) {
                            listTableReload();
                        }
                    },
                    error: function (jqXHR) {
                        document.getElementById("loading").classList.add("d-none");

                        console.error(jqXHR);

                        Swal.fire({
                            icon: "error",
                            html: "Terjadi kesalahan.",
                        });
                    }
                });
            });
        }

        function undoRejectSubmit() {
            Swal.fire({
                title: 'UNDO REJECT',
                html: '<span class="text-danger"><b>Critical</b></span> <br> Yakin akan UNDO REJECT ini?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'UNDO',
                cancelButtonText: 'BATAL',
                confirmButtonColor: "#dc3545"
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById("loading").classList.remove("d-none");

                    $.ajax({
                        url: "{{ route('undo-reject-submit') }}",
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
                                let message = res.join("");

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

        function restoreUndoRejectSubmit() {
            if (!$("#kode_numbering").val()) {
                Swal.fire({
                    icon: "warning",
                    html: "Harap isi kode numbering.",
                });

                return;
            }

            Swal.fire({
                title: 'RESTORE UNDO REJECT',
                html: 'Yakin akan RESTORE reject yang sudah di-UNDO?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'RESTORE',
                cancelButtonText: 'BATAL',
                confirmButtonColor: "#28a745"
            }).then((result) => {
                if (!result.isConfirmed) {
                    return;
                }

                document.getElementById("loading").classList.remove("d-none");

                $.ajax({
                    url: "{{ route('restore-undo-reject-submit') }}",
                    type: "post",
                    data: {
                        kode_numbering: $("#kode_numbering").val(),
                        department: $("#department").val()
                    },
                    dataType: "json",
                    success: function (res) {
                        document.getElementById("loading").classList.add("d-none");

                        Swal.fire({
                            icon: 'info',
                            title: 'Info',
                            html: Array.isArray(res) ? res.join("") : (res.message ?? "-"),
                            showConfirmButton: true,
                            confirmButtonText: 'Oke',
                            confirmButtonColor: "#082149",
                        });

                        listTableReload();
                    },
                    error: function (jqXHR) {
                        document.getElementById("loading").classList.add("d-none");

                        console.error(jqXHR);

                        Swal.fire({
                            icon: "error",
                            html: "Terjadi kesalahan.",
                        });
                    }
                });
            });
        }
    </script>
@endsection
