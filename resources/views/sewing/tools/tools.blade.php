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
                <i class="fa-solid fa-screwdriver-wrench"></i> Sewing Tools
            </h5>
        </div>
        <div class="card-body">
            @include('layouts.tools-search')
            <div class="row">
                <div class="col-md-12">
                    <h5 class="text-sb-secondary fw-bold mt-3">Modify Data</h5>
                </div>
                <div class="col-md-4">
                    <a type="button" onclick="chooseModify('Modify Output', '{{ route('modify-output') }}', '{{ route('undo-output') }}')" class="home-item" data-keywords="ubah edit output rft defect reject qr undo">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-shirt"></i> Modify Output</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a type="button" onclick="chooseModify('Modify Defect In Out', '{{ route('modify-defect-in-out') }}', '{{ route('undo-defect-in-out') }}')" class="home-item" data-keywords="ubah edit defect spotcleaning mending in out qr">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-rotate"></i> Modify Defect In Out</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a type="button" onclick="chooseModify('Modify Reject In Out', '{{ route('modify-reject-in-out') }}', '{{ route('undo-reject') }}')" class="home-item" data-keywords="ubah edit reject in out qr qcreject">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-ban"></i> Modify Reject In Out</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a type="button" onclick="chooseModifySecondary()" class="home-item" data-keywords="ubah edit secondary proses finishing proses tambahan qr">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-diagram-project"></i> Modify Secondary</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a href="{{ route('modify-packing-po') }}" class="home-item" data-keywords="ubah edit output packing po">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-box"></i> Modify Packing PO</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a href="{{ route('inject-mutasi-sewing') }}" class="home-item" data-keywords="inject tambah mutasi saldo wip sewing">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-edit"></i> Inject Mutasi Sewing</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-12">
                    <h5 class="text-sb-secondary fw-bold mt-3">Transfer Data</h5>
                </div>
                <div class="col-md-4">
                    <a href="{{ route('sewing-transfer-output') }}" type="button" class="home-item" data-keywords="transfer pindah output line">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"> <i class="fa-solid fa-arrow-right-arrow-left"></i> Transfer Output
                                </h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a href="{{ route('line-migration') }}" class="home-item" data-keywords="migrasi pindah line master plan">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-shuffle"></i> Line Migration</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-12">
                    <h5 class="text-sb-secondary fw-bold mt-3">Incomplete Data</h5>
                </div>
                {{-- <div class="col-md-4">
                    <a type="button" class="home-item" onclick="missUser()">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-users-line"></i> Fix Output User Line</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a type="button" class="home-item" onclick="missMasterPlan()">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-gears"></i> Fix Output Master Plan</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a type="button" class="home-item" onclick="missRework()">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-circle-exclamation"></i> Fix Defect-Rework-RFT</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a type="button" class="home-item" onclick="missReject()">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-circle-exclamation"></i> Fix Defect-Reject</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a type="button" class="home-item" onclick="missPackingPo()">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-circle-exclamation"></i> Fix Packing-PO</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a type="button" class="home-item" onclick="fixRejectOutDetail()">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-circle-exclamation"></i> Fix Reject Out Detail</h5>
                            </div>
                        </div>
                    </a>
                </div> --}}
                <div class="col-md-4">
                    <a type="button" class="home-item" data-keywords="fix gambar foto image master plan" onclick="fixMasterPlanGambar()">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-image"></i> Fix Gambar Master Plan</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-12">
                    <h5 class="text-sb-secondary fw-bold mt-3">Refresh Rekap</h5>
                </div>
                <div class="col-md-4">
                    <a type="button" class="home-item" data-keywords="refresh update rekap mutasi wip" onclick="refreshRekap('mut_wip', 'Mutasi WIP')">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-rotate"></i> Refresh Mutasi WIP</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a type="button" class="home-item" data-keywords="refresh update rekap qc reject out qcreject" onclick="refreshRekap('reject_out_rekap', 'Rekap Reject Out')">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-rotate"></i> Refresh Rekap Reject Out</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-12">
                    <h5 class="text-sb-secondary fw-bold mt-3">Check Data</h5>
                </div>
                {{-- <div class="col-md-4">
                    <a href="{{ route('check-output-detail') }}" class="home-item">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-circle-info"></i> Check Output Detail</h5>
                            </div>
                        </div>
                    </a>
                </div> --}}
                <div class="col-md-4">
                    <a href="{{ route('check-output-master-plan') }}" class="home-item" data-keywords="cek check mismatch master plan output selisih">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-triangle-exclamation"></i> Check Mismatched Master Plan</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-12">
                    <h5 class="text-sb-secondary fw-bold mt-3">History</h5>
                </div>
                <div class="col-md-4">
                    <a href="{{ route('undo-history') }}" class="home-item" data-keywords="history riwayat undo restore semua log batal">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-clock-rotate-left"></i> Riwayat Undo</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a href="{{ route('undo-output-list') }}" class="home-item" data-keywords="history riwayat undo output log">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-clock-rotate-left"></i> List Output Undo</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a href="{{ route('undo-packing-po-list') }}" class="home-item" data-keywords="history riwayat undo packing po log">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-clock-rotate-left"></i> List Undo Packing PO</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-12">
                    <h5 class="text-sb-secondary fw-bold mt-3">Misc</h5>
                </div>
                <div class="col-md-4">
                    <a type="button" onclick="printLineLabel()" class="home-item" data-keywords="print cetak label line pdf">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="text-sb mb-0"><i class="fa-solid fa-print"></i> Print Line Label</h5>
                            </div>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('custom-script')
    <!-- DataTables & Plugins -->
    <script src="{{ asset('plugins/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables-responsive/js/dataTables.responsive.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables-responsive/js/responsive.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables-rowsgroup/dataTables.rowsGroup.js') }}"></script>

    <!-- Select2 -->
    <script src="{{ asset('plugins/select2/js/select2.full.min.js') }}"></script>
    <script>
        $('.select2').select2({
            theme: 'bootstrap4'
        });
        $('.select2bs4').select2({
            theme: 'bootstrap4'
        });
        $('.select2bs4merge').select2({
            theme: 'bootstrap4',
            dropdownParent: $('#mergeDefectTypeModal')
        });

        function chooseModifySecondary() {
            chooseModify('Modify Secondary', "{{ route('modify-secondary-in-out') }}", "{{ route('modify-secondary-type') }}");
        }

        // Pilih Manual (tanpa QR) / QR (kode numbering)
        function chooseModify(title, manualUrl, qrUrl) {
            Swal.fire({
                title: title,
                html: 'Pilih jenis modify :<br><small><b>Manual</b> : data tanpa QR (kode numbering)<br><b>QR</b> : data berdasarkan kode numbering</small>',
                icon: 'question',
                showDenyButton: true,
                showCancelButton: true,
                confirmButtonText: '<i class="fa-solid fa-keyboard"></i> Manual',
                confirmButtonColor: "#082149",
                denyButtonText: '<i class="fa-solid fa-qrcode"></i> QR',
                denyButtonColor: "#238380",
                cancelButtonText: 'Batal',
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = manualUrl;
                } else if (result.isDenied) {
                    window.location.href = qrUrl;
                }
            });
        }

        function missUser() {
            Swal.fire({
                title: 'Fix Miss User Output',
                html: '<span class="text-danger"><b>Critical</b></span> <br> Yakin akan mengubah data output user line?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'UBAH',
                cancelButtonText: 'BATAL',
                confirmButtonColor: "#dc3545"
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Please Wait...',
                        html: 'Fixing Miss User Output Data...  <br><br> <b>0</b>s elapsed...',
                        didOpen: () => {
                            Swal.showLoading();

                            let estimatedTime = 0;
                            const estimatedTimeElement = Swal.getPopup().querySelector("b");
                            estimatedTimeInterval = setInterval(() => {
                                estimatedTime++;
                                estimatedTimeElement.textContent = estimatedTime;
                            }, 1000);
                        },
                        allowOutsideClick: false,
                    });

                    $.ajax({
                        type: "post",
                        url: "{{ route('sewing-miss-user') }}",
                        dataType: "json",
                        success: function(response) {
                            if (response.status == 200) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Berhasil',
                                    html: response.message,
                                    showCancelButton: false,
                                    showConfirmButton: true,
                                    confirmButtonText: 'Oke',
                                    confirmButtonColor: "#082149",
                                });
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Gagal',
                                    html: response && response.message ? response.message :
                                        "Terjadi Kesalahan",
                                    showCancelButton: false,
                                    showConfirmButton: true,
                                    confirmButtonText: 'Oke',
                                    confirmButtonColor: "#082149",
                                });
                            }
                        }
                    });
                } else {
                    Swal.fire({
                        icon: 'info',
                        title: 'Info',
                        html: "Proses dibatalkan",
                        showCancelButton: false,
                        showConfirmButton: true,
                        confirmButtonText: 'Oke',
                        confirmButtonColor: "#082149",
                    });
                }
            });
        }

        function missMasterPlan() {
            Swal.fire({
                title: 'Fix Miss Master Plan Output',
                html: '<span class="text-danger"><b>Critical</b></span> <br> Yakin akan mengubah data output master plan?',
                icon: 'warning',
                showDenyButton: true,
                showCancelButton: true,
                confirmButtonText: 'Update Origin',
                confirmButtonColor: "#082149",
                denyButtonText: 'Update Master Plan',
                denyButtonColor: "#238380",
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed || result.isDenied) {
                    Swal.fire({
                        title: 'Please Wait...',
                        html: 'Fixing Miss Master Plan Output Data...  <br><br> <b>0</b>s elapsed...',
                        didOpen: () => {
                            Swal.showLoading();

                            let estimatedTime = 0;
                            const estimatedTimeElement = Swal.getPopup().querySelector("b");
                            estimatedTimeInterval = setInterval(() => {
                                estimatedTime++;
                                estimatedTimeElement.textContent = estimatedTime;
                            }, 1000);
                        },
                        allowOutsideClick: false,
                    });

                    $.ajax({
                        type: "post",
                        url: "{{ route('sewing-miss-masterplan') }}",
                        data: {
                            update_origin: (result.isConfirmed ? true : (result.isDenied ? false : false))
                        },
                        dataType: "json",
                        success: function(response) {
                            console.log(response);

                            if (response.status == 200) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Berhasil',
                                    html: response.message,
                                    showCancelButton: false,
                                    showConfirmButton: true,
                                    confirmButtonText: 'Oke',
                                    confirmButtonColor: "#082149",
                                });
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Gagal',
                                    html: response && response.message ? response.message :
                                        "Terjadi Kesalahan",
                                    showCancelButton: false,
                                    showConfirmButton: true,
                                    confirmButtonText: 'Oke',
                                    confirmButtonColor: "#082149",
                                });
                            }
                        },
                        error: function(jqXHR) {
                            console.error(jqXHR);
                        }
                    });
                } else {
                    Swal.fire({
                        icon: 'info',
                        title: 'Info',
                        html: "Proses dibatalkan",
                        showCancelButton: false,
                        showConfirmButton: true,
                        confirmButtonText: 'Oke',
                        confirmButtonColor: "#082149",
                    });
                }
            })
        }

        function missRework() {
            Swal.fire({
                title: 'Fix Miss Rework Output',
                html: '<span class="text-danger"><span class="text-danger"><b>Critical</b></span></span> <br> Yakin akan mengubah data output rework?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'UBAH',
                cancelButtonText: 'BATAL',
                confirmButtonColor: "#dc3545"
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Please Wait...',
                        html: 'Fixing Rework Output Data...  <br><br> <b>0</b>s elapsed...',
                        didOpen: () => {
                            Swal.showLoading();

                            let estimatedTime = 0;
                            const estimatedTimeElement = Swal.getPopup().querySelector("b");
                            estimatedTimeInterval = setInterval(() => {
                                estimatedTime++;
                                estimatedTimeElement.textContent = estimatedTime;
                            }, 1000);
                        },
                        allowOutsideClick: false,
                    });

                    $.ajax({
                        type: "post",
                        url: "{{ route('sewing-miss-rework') }}",
                        dataType: "json",
                        success: function(response) {
                            if (response.status == 200) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Berhasil',
                                    html: response.message,
                                    showCancelButton: false,
                                    showConfirmButton: true,
                                    confirmButtonText: 'Oke',
                                    confirmButtonColor: "#082149",
                                });
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Gagal',
                                    html: response && response.message ? response.message :
                                        "Terjadi Kesalahan",
                                    showCancelButton: false,
                                    showConfirmButton: true,
                                    confirmButtonText: 'Oke',
                                    confirmButtonColor: "#082149",
                                });
                            }
                        }
                    });
                } else {
                    Swal.fire({
                        icon: 'info',
                        title: 'Info',
                        html: "Proses dibatalkan",
                        showCancelButton: false,
                        showConfirmButton: true,
                        confirmButtonText: 'Oke',
                        confirmButtonColor: "#082149",
                    });
                }
            });
        }

        function missReject() {
            Swal.fire({
                title: 'Fix Miss Reject Output',
                html: '<span class="text-danger"><span class="text-danger"><b>Critical</b></span></span> <br> Yakin akan mengubah data output reject?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'UBAH',
                cancelButtonText: 'BATAL',
                confirmButtonColor: "#dc3545"
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Please Wait...',
                        html: 'Fixing Reject Output Data...  <br><br> <b>0</b>s elapsed...',
                        didOpen: () => {
                            Swal.showLoading();

                            let estimatedTime = 0;
                            const estimatedTimeElement = Swal.getPopup().querySelector("b");
                            estimatedTimeInterval = setInterval(() => {
                                estimatedTime++;
                                estimatedTimeElement.textContent = estimatedTime;
                            }, 1000);
                        },
                        allowOutsideClick: false,
                    });

                    $.ajax({
                        type: "post",
                        url: "{{ route('sewing-miss-reject') }}",
                        dataType: "json",
                        success: function(response) {
                            if (response.status == 200) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Berhasil',
                                    html: response.message,
                                    showCancelButton: false,
                                    showConfirmButton: true,
                                    confirmButtonText: 'Oke',
                                    confirmButtonColor: "#082149",
                                });
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Gagal',
                                    html: response && response.message ? response.message :
                                        "Terjadi Kesalahan",
                                    showCancelButton: false,
                                    showConfirmButton: true,
                                    confirmButtonText: 'Oke',
                                    confirmButtonColor: "#082149",
                                });
                            }
                        }
                    });
                } else {
                    Swal.fire({
                        icon: 'info',
                        title: 'Info',
                        html: "Proses dibatalkan",
                        showCancelButton: false,
                        showConfirmButton: true,
                        confirmButtonText: 'Oke',
                        confirmButtonColor: "#082149",
                    });
                }
            });
        }

        function refreshRekap(procedure, label) {
            Swal.fire({
                title: 'Refresh ' + label,
                html: 'Proses ini memakan waktu cukup lama. <br> Lanjutkan?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'PROSES',
                cancelButtonText: 'BATAL',
                confirmButtonColor: "#082149"
            }).then((result) => {
                if (!result.isConfirmed) {
                    return;
                }

                let refreshInterval = null;

                Swal.fire({
                    title: 'Please Wait...',
                    html: 'Refresh ' + label + '... <br><br> <b>0</b>s elapsed...',
                    didOpen: () => {
                        Swal.showLoading();

                        let elapsed = 0;
                        const elapsedElement = Swal.getPopup().querySelector("b");
                        refreshInterval = setInterval(() => {
                            elapsed++;
                            elapsedElement.textContent = elapsed;
                        }, 1000);
                    },
                    willClose: () => {
                        clearInterval(refreshInterval);
                    },
                    allowOutsideClick: false,
                });

                $.ajax({
                    type: "post",
                    url: "{{ route('sewing-refresh-rekap') }}",
                    data: {
                        procedure: procedure
                    },
                    dataType: "json",
                    success: function(response) {
                        Swal.fire({
                            icon: response.status == 200 ? 'success' : 'error',
                            title: response.status == 200 ? 'Berhasil' : 'Gagal',
                            html: response.message ? response.message : "Terjadi Kesalahan",
                            showConfirmButton: true,
                            confirmButtonText: 'Oke',
                            confirmButtonColor: "#082149",
                        });
                    },
                    error: function(jqXHR) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            html: jqXHR.responseJSON && jqXHR.responseJSON.message ? jqXHR.responseJSON.message : "Terjadi Kesalahan",
                            showConfirmButton: true,
                            confirmButtonText: 'Oke',
                            confirmButtonColor: "#082149",
                        });
                    }
                });
            });
        }

        function fixRejectOutDetail() {
            Swal.fire({
                title: 'Fix Reject Out Detail',
                html: '<span class="text-danger"><b>Critical</b></span> <br> Melengkapi Reject Out Detail yang tidak memiliki Reject Out. <br> Yakin?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'PROSES',
                cancelButtonText: 'BATAL',
                confirmButtonColor: "#dc3545"
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Please Wait...',
                        html: 'Fixing Reject Out Detail... <br><br> <b>0</b>s elapsed...',
                        didOpen: () => {
                            Swal.showLoading();
                            let t = 0;
                            const el = Swal.getPopup().querySelector("b");
                            setInterval(() => { t++; el.textContent = t; }, 1000);
                        },
                        allowOutsideClick: false,
                    });

                    $.ajax({
                        type: "post",
                        url: "{{ route('fix-reject-out-detail') }}",
                        dataType: "json",
                        success: function(response) {
                            if (response.status == 200) {
                                Swal.fire({ icon: 'success', title: 'Berhasil', html: response.message });
                            } else {
                                Swal.fire({ icon: 'error', title: 'Gagal', html: response.message });
                            }
                        },
                        error: function() {
                            Swal.fire({ icon: 'error', title: 'Terjadi Kesalahan' });
                        }
                    });
                }
            });
        }

        function missPackingPo() {
            Swal.fire({
                title: 'Fix Miss Packing Po',
                html: '<span class="text-danger"><span class="text-danger"><b>Critical</b></span></span> <br> Yakin akan mengubah data output packing po?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'UBAH',
                cancelButtonText: 'BATAL',
                confirmButtonColor: "#dc3545"
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Please Wait...',
                        html: 'Fixing Po Output Packing Data...  <br><br> <b>0</b>s elapsed...',
                        didOpen: () => {
                            Swal.showLoading();

                            let estimatedTime = 0;
                            const estimatedTimeElement = Swal.getPopup().querySelector("b");
                            estimatedTimeInterval = setInterval(() => {
                                estimatedTime++;
                                estimatedTimeElement.textContent = estimatedTime;
                            }, 1000);
                        },
                        allowOutsideClick: false,
                    });

                    $.ajax({
                        type: "post",
                        url: "{{ route('sewing-miss-packing-po') }}",
                        dataType: "json",
                        success: function(response) {
                            if (response.status == 200) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Berhasil',
                                    html: response.message,
                                    showCancelButton: false,
                                    showConfirmButton: true,
                                    confirmButtonText: 'Oke',
                                    confirmButtonColor: "#082149",
                                });
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Gagal',
                                    html: response && response.message ? response.message :
                                        "Terjadi Kesalahan",
                                    showCancelButton: false,
                                    showConfirmButton: true,
                                    confirmButtonText: 'Oke',
                                    confirmButtonColor: "#082149",
                                });
                            }
                        }
                    });
                } else {
                    Swal.fire({
                        icon: 'info',
                        title: 'Info',
                        html: "Proses dibatalkan",
                        showCancelButton: false,
                        showConfirmButton: true,
                        confirmButtonText: 'Oke',
                        confirmButtonColor: "#082149",
                    });
                }
            });
        }

        function fixMasterPlanGambar() {
            Swal.fire({
                title: 'Please Wait...',
                html: 'Mengecek data master plan...',
                didOpen: () => { Swal.showLoading(); },
                allowOutsideClick: false,
            });

            $.ajax({
                type: "get",
                url: "{{ route('master-plan-null-gambar') }}",
                dataType: "json",
                success: function(response) {
                    Swal.fire({
                        title: 'Fix Gambar Master Plan',
                        html: 'Ditemukan <b>' + response.total + '</b> master plan tanpa gambar.<br>Yakin akan mengupdate gambar dari WS yang sama?',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'UPDATE',
                        cancelButtonText: 'BATAL',
                        confirmButtonColor: "#082149"
                    }).then((result) => {
                        if (result.isConfirmed) {
                            Swal.fire({
                                title: 'Please Wait...',
                                html: 'Updating gambar master plan...  <br><br> <b>0</b>s elapsed...',
                                didOpen: () => {
                                    Swal.showLoading();
                                    let elapsed = 0;
                                    const el = Swal.getPopup().querySelector("b");
                                    setInterval(() => { el.textContent = ++elapsed; }, 1000);
                                },
                                allowOutsideClick: false,
                            });

                            $.ajax({
                                type: "post",
                                url: "{{ route('update-master-plan-gambar') }}",
                                dataType: "json",
                                success: function(res) {
                                    if (res.status == 200) {
                                        Swal.fire({
                                            icon: 'success',
                                            title: 'Berhasil',
                                            html: res.message,
                                            showConfirmButton: true,
                                            confirmButtonText: 'Oke',
                                            confirmButtonColor: "#082149",
                                        });
                                    } else {
                                        Swal.fire({
                                            icon: 'error',
                                            title: 'Gagal',
                                            html: res && res.message ? res.message : "Terjadi Kesalahan",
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
            });
        }

        function printLineLabel() {
            Swal.fire({
                title: 'Please Wait...',
                html: 'Exporting Data...  <br><br> <b>0</b>s elapsed...',
                didOpen: () => {
                    Swal.showLoading();

                    let estimatedTime = 0;
                    const estimatedTimeElement = Swal.getPopup().querySelector("b");
                    estimatedTimeInterval = setInterval(() => {
                        estimatedTime++;
                        estimatedTimeElement.textContent = estimatedTime;
                    }, 1000);
                },
                allowOutsideClick: false,
            });

            $.ajax({
                url: '{{ route('print-line-label') }}',
                type: 'post',
                xhrFields:
                {
                    responseType: 'blob'
                },
                success: function(res) {
                    if (res) {
                        console.log(res);

                        var blob = new Blob([res], {type: 'application/pdf'});
                        var link = document.createElement('a');
                        link.href = window.URL.createObjectURL(blob);
                        link.download = "Line Label.pdf";
                        link.click();
                    }

                    Swal.close();
                },
                error: function(jqXHR) {
                    console.error(jqXHR)

                    Swal.close();
                }
            });
        }
    </script>
@endsection
