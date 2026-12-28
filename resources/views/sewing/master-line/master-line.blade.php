@extends('layouts.index')

@section('custom-link')
    <!-- DataTables -->
    <link rel="stylesheet" href="{{ asset('plugins/datatables-bs4/css/dataTables.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('plugins/datatables-responsive/css/responsive.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('plugins/datatables-buttons/css/buttons.bootstrap4.min.css') }}">

    <!-- Select2 -->
    <link rel="stylesheet" href="{{ asset('plugins/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css') }}">
    <style>
        input[type=file]::file-selector-button {
        margin-right: 20px;
        border: none;
        background: #084cdf;
        padding: 10px 20px;
        border-radius: 10px;
        color: #fff;
        cursor: pointer;
        transition: background .2s ease-in-out;
        }

        input[type=file]::file-selector-button:hover {
        background: #0d45a5;
        }

        .drop-container {
        position: relative;
        display: flex;
        gap: 10px;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        height: 200px;
        padding: 20px;
        border-radius: 10px;
        border: 2px dashed #555;
        color: #444;
        cursor: pointer;
        transition: background .2s ease-in-out, border .2s ease-in-out;
        }

        .drop-container:hover {
        background: #eee;
        border-color: #111;
        }

        .drop-container:hover .drop-title {
        color: #222;
        }

        .drop-title {
        color: #444;
        font-size: 20px;
        font-weight: bold;
        text-align: center;
        transition: color .2s ease-in-out;
        }
    </style>
@endsection

@section('content')
    <div class="card card-sb">
        <div class="card-header">
            <h5 class="card-title"><i class="fa-solid fa-people-group"></i> Master Line</h5>
        </div>
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-end mb-3">
                <div class="d-flex align-items-end gap-3">
                    <div>
                        <label class="form-label">Dari</label>
                        <input type="date" class="form-control" name="from" id="from" value="{{ date('Y-m-d') }}" onchange="datatableReload()">
                    </div>
                    <span class="mb-2">
                        -
                    </span>
                    <div>
                        <label class="form-label">Sampai</label>
                        <input type="date" class="form-control" name="to" id="to" value="{{ date('Y-m-d') }}" onchange="datatableReload()">
                    </div>
                    <button class="btn btn-primary" onclick="datatableReload()">
                        <i class="fa fa-search"></i>
                    </button>
                </div>
                <div class="d-flex gap-1">
                    <button class="btn btn-sb fw-bold" onclick="updateImage()"><i class="fa-solid fa-images"></i> UPDATE</a>
                    <button class="btn btn-success fw-bold" data-bs-toggle="modal" data-bs-target="#storeMasterLineModal"><i class="fa fa-plus"></i> NEW</a>
                    <button class="btn btn-rft fw-bold" onclick="exportExcel()"><i class="fa fa-file-excel"></i></a>
                    <button class="btn btn-outline-primary fw-bold" data-bs-toggle="modal" data-bs-target="#importExcel"><i class="fa fa-upload"></i></a>
                </div>
            </div>
            <table id="datatable" class="table table-bordered w-100">
                <thead>
                    <tr>
                        <th>Action</th>
                        <th>Tanggal</th>
                        <th>Line</th>
                        <th>Chief</th>
                        <th>Leader</th>
                        <th>IE</th>
                        <th>Leader QC</th>
                        <th>Mechanic</th>
                        <th>Technical</th>
                        <th>Created By</th>
                        <th>Created At</th>
                        <th>Updated At</th>
                    </tr>
                </thead>
                <tbody>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Create Modal -->
    <form method="post" action="{{ route("store-master-line") }}" id="store-master-line" onsubmit="submitForm(this, event)">
        <div class="modal fade" id="storeMasterLineModal" tabindex="-1" aria-labelledby="storeMasterLineModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-scrollable modal-lg">
                <div class="modal-content">
                    <div class="modal-header bg-sb">
                        <h1 class="modal-title fs-5" id="storeMasterLineModalLabel"><i class="fa fa-plus"></i> New Master Line</h1>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3 mb-3">
                            <div class="col-md-12">
                                <label class="form-label">Tanggal</label>
                                <input type="date" class="form-control" name="tanggal" id="tanggal" value="{{ date("Y-m-d") }}">
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Line</label>
                                <select class="form-select select2bs4-create-modal" name="line_id" id="line_id">
                                    <option value="">Pilih Line</option>
                                    @foreach ($lines as $line)
                                        <option value="{{ $line->line_id }}">{{ strtoupper(str_replace("_", " ", $line->username)) }}</option>
                                    @endforeach
                                </select>
                                <input type="hidden" class="form-control" name="line_name" id="line_name" readonly>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Chief</label>
                                <select class="form-select select2bs4-create-modal select-employee no-manual" name="chief_id" id="chief_id">
                                    <option value="">Pilih Chief</option>
                                    @foreach ($employeesChief as $employeeChief)
                                        <option value="{{ $employeeChief->enroll_id }}" data-nik="{{ $employeeChief->nik ? $employeeChief->nik : '' }}" data-name="{{ $employeeChief->employee_name ? $employeeChief->employee_name : '' }}">{{ $employeeChief->nik." - ".$employeeChief->employee_name }}</option>
                                    @endforeach
                                    @foreach ($manualEmployees['chief'] as $manualName)
                                        <option value="manual:{{ $manualName }}" data-nik="" data-name="{{ $manualName }}">{{ $manualName }} (tidak terdaftar)</option>
                                    @endforeach
                                </select>
                                <input type="hidden" class="form-control" name="chief_nik" id="chief_nik" readonly>
                                <input type="hidden" class="form-control" name="chief_name" id="chief_name" readonly>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Leader <span class="text-danger">*</span><small class="text-muted ps-3"><br>(Jika karyawan belum terdaftar, ketik namanya di kotak pencarian, lalu pilih <b>NAMA (tidak terdaftar)</b>)</small></label>
                                <select class="form-select select2bs4-create-modal select-employee" name="leader_id" id="leader_id" required>
                                    <option value="">Pilih Leader</option>
                                    @foreach ($employeesLeader as $employeeLeader)
                                        <option value="{{ $employeeLeader->enroll_id }}" data-nik="{{ $employeeLeader->nik ? $employeeLeader->nik : '' }}" data-name="{{ $employeeLeader->employee_name ? $employeeLeader->employee_name : '' }}">{{ $employeeLeader->nik." - ".$employeeLeader->employee_name }}</option>
                                    @endforeach
                                    @foreach ($manualEmployees['leader'] as $manualName)
                                        <option value="manual:{{ $manualName }}" data-nik="" data-name="{{ $manualName }}">{{ $manualName }} (tidak terdaftar)</option>
                                    @endforeach
                                </select>
                                <input type="hidden" class="form-control" name="leader_nik" id="leader_nik" readonly>
                                <input type="hidden" class="form-control" name="leader_name" id="leader_name" readonly>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">IE</label>
                                <select class="form-select select2bs4-create-modal select-employee no-manual" name="ie_id" id="ie_id">
                                    <option value="">Pilih IE</option>
                                    @foreach ($employeesIe as $employeeIe)
                                        <option value="{{ $employeeIe->enroll_id }}" data-nik="{{ $employeeIe->nik ? $employeeIe->nik : '' }}" data-name="{{ $employeeIe->employee_name ? $employeeIe->employee_name : '' }}">{{ $employeeIe->nik." - ".$employeeIe->employee_name }}</option>
                                    @endforeach
                                    @foreach ($manualEmployees['ie'] as $manualName)
                                        <option value="manual:{{ $manualName }}" data-nik="" data-name="{{ $manualName }}">{{ $manualName }} (tidak terdaftar)</option>
                                    @endforeach
                                </select>
                                <input type="hidden" class="form-control" name="ie_nik" id="ie_nik" readonly>
                                <input type="hidden" class="form-control" name="ie_name" id="ie_name" readonly>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Leader QC</label>
                                <select class="form-select select2bs4-create-modal select-employee no-manual" name="leaderqc_id" id="leaderqc_id">
                                    <option value="">Pilih Leader QC</option>
                                    @foreach ($employeesLeaderQc as $employeeQc)
                                        <option value="{{ $employeeQc->enroll_id }}" data-nik="{{ $employeeQc->nik ? $employeeQc->nik : '' }}" data-name="{{ $employeeQc->employee_name ? $employeeQc->employee_name : '' }}">{{ $employeeQc->nik." - ".$employeeQc->employee_name }}</option>
                                    @endforeach
                                    @foreach ($manualEmployees['leaderqc'] as $manualName)
                                        <option value="manual:{{ $manualName }}" data-nik="" data-name="{{ $manualName }}">{{ $manualName }} (tidak terdaftar)</option>
                                    @endforeach
                                </select>
                                <input type="hidden" class="form-control" name="leaderqc_nik" id="leaderqc_nik" readonly>
                                <input type="hidden" class="form-control" name="leaderqc_name" id="leaderqc_name" readonly>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Mechanic</label>
                                <select class="form-select select2bs4-create-modal select-employee no-manual" name="mechanic_id" id="mechanic_id">
                                    <option value="">Pilih Mechanic</option>
                                    @foreach ($employeesMechanic as $employeeMech)
                                        <option value="{{ $employeeMech->enroll_id }}" data-nik="{{ $employeeMech->nik ? $employeeMech->nik : '' }}" data-name="{{ $employeeMech->employee_name ? $employeeMech->employee_name : '' }}">{{ $employeeMech->nik." - ".$employeeMech->employee_name }}</option>
                                    @endforeach
                                    @foreach ($manualEmployees['mechanic'] as $manualName)
                                        <option value="manual:{{ $manualName }}" data-nik="" data-name="{{ $manualName }}">{{ $manualName }} (tidak terdaftar)</option>
                                    @endforeach
                                </select>
                                <input type="hidden" class="form-control" name="mechanic_nik" id="mechanic_nik" readonly>
                                <input type="hidden" class="form-control" name="mechanic_name" id="mechanic_name" readonly>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Technical</label>
                                <select class="form-select select2bs4-create-modal select-employee no-manual" name="technical_id" id="technical_id">
                                    <option value="">Pilih Technical</option>
                                    @foreach ($employeesTechnical as $employeeTech)
                                        <option value="{{ $employeeTech->enroll_id }}" data-nik="{{ $employeeTech->nik ? $employeeTech->nik : '' }}" data-name="{{ $employeeTech->employee_name ? $employeeTech->employee_name : '' }}">{{ $employeeTech->nik." - ".$employeeTech->employee_name }}</option>
                                    @endforeach
                                    @foreach ($manualEmployees['technical'] as $manualName)
                                        <option value="manual:{{ $manualName }}" data-nik="" data-name="{{ $manualName }}">{{ $manualName }} (tidak terdaftar)</option>
                                    @endforeach
                                </select>
                                <input type="hidden" class="form-control" name="technical_nik" id="technical_nik" readonly>
                                <input type="hidden" class="form-control" name="technical_name" id="technical_name" readonly>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="fa fa-times"></i> BATAL</button>
                        <button type="submit" class="btn btn-success"><i class="fa fa-check"></i> SIMPAN</button>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <!-- Edit Modal -->
    <form method="post" action="{{ route("update-master-line") }}" id="update-master-line" onsubmit="submitForm(this, event)">
        @method("PUT")
        <div class="modal fade" id="updateMasterLineModal" tabindex="-1" aria-labelledby="updateMasterLineModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-scrollable modal-lg">
                <div class="modal-content">
                    <div class="modal-header bg-sb">
                        <h1 class="modal-title fs-5" id="updateMasterLineModalLabel"><i class="fa fa-edit"></i> Edit Master Line</h1>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3 mb-3">
                            <div class="col-md-12 d-none">
                                <label class="form-label">ID</label>
                                <input type="tex" class="form-control" name="edit_id" id="edit_id" value="" readonly>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Tanggal</label>
                                <input type="date" class="form-control" name="edit_tanggal" id="edit_tanggal">
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Line</label>
                                <select class="form-select select2bs4-edit-modal" name="edit_line_id" id="edit_line_id">
                                    <option value="">Pilih Line</option>
                                    @foreach ($lines as $line)
                                        <option value="{{ $line->line_id }}">{{ strtoupper(str_replace("_", " ", $line->username)) }}</option>
                                    @endforeach
                                </select>
                                <input type="hidden" class="form-control" name="edit_line_name" id="edit_line_name" readonly>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Chief</label>
                                <select class="form-select select2bs4-edit-modal select-employee no-manual" name="edit_chief_id" id="edit_chief_id">
                                    <option value="">Pilih Chief</option>
                                    @foreach ($employeesChief as $employee)
                                        <option value="{{ $employee->enroll_id }}" data-nik="{{ $employee->nik }}" data-name="{{ $employee->employee_name }}">{{ $employee->nik." - ".$employee->employee_name }}</option>
                                    @endforeach
                                    @foreach ($manualEmployees['chief'] as $manualName)
                                        <option value="manual:{{ $manualName }}" data-nik="" data-name="{{ $manualName }}">{{ $manualName }} (tidak terdaftar)</option>
                                    @endforeach
                                </select>
                                <input type="hidden" class="form-control" name="edit_chief_nik" id="edit_chief_nik" readonly>
                                <input type="hidden" class="form-control" name="edit_chief_name" id="edit_chief_name" readonly>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Leader <span class="text-danger">*</span><small class="text-muted ps-3"><br>(Jika karyawan belum terdaftar, ketik namanya di kotak pencarian, lalu pilih <b>NAMA (tidak terdaftar)</b>)</small></label>
                                <select class="form-select select2bs4-edit-modal select-employee" name="edit_leader_id" id="edit_leader_id" required>
                                    <option value="">Pilih Leader</option>
                                    @foreach ($employeesLeader as $employee)
                                        <option value="{{ $employee->enroll_id }}" data-nik="{{ $employee->nik }}" data-name="{{ $employee->employee_name }}">{{ $employee->nik." - ".$employee->employee_name }}</option>
                                    @endforeach
                                    @foreach ($manualEmployees['leader'] as $manualName)
                                        <option value="manual:{{ $manualName }}" data-nik="" data-name="{{ $manualName }}">{{ $manualName }} (tidak terdaftar)</option>
                                    @endforeach
                                </select>
                                <input type="hidden" class="form-control" name="edit_leader_nik" id="edit_leader_nik" readonly>
                                <input type="hidden" class="form-control" name="edit_leader_name" id="edit_leader_name" readonly>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">IE</label>
                                <select class="form-select select2bs4-edit-modal select-employee no-manual" name="edit_ie_id" id="edit_ie_id">
                                    <option value="">Pilih IE</option>
                                    @foreach ($employeesIe as $employee)
                                        <option value="{{ $employee->enroll_id }}" data-nik="{{ $employee->nik }}" data-name="{{ $employee->employee_name }}">{{ $employee->nik." - ".$employee->employee_name }}</option>
                                    @endforeach
                                    @foreach ($manualEmployees['ie'] as $manualName)
                                        <option value="manual:{{ $manualName }}" data-nik="" data-name="{{ $manualName }}">{{ $manualName }} (tidak terdaftar)</option>
                                    @endforeach
                                </select>
                                <input type="hidden" class="form-control" name="edit_ie_nik" id="edit_ie_nik" readonly>
                                <input type="hidden" class="form-control" name="edit_ie_name" id="edit_ie_name" readonly>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Leader QC</label>
                                <select class="form-select select2bs4-edit-modal select-employee no-manual" name="edit_leaderqc_id" id="edit_leaderqc_id">
                                    <option value="">Pilih Leader QC</option>
                                    @foreach ($employeesLeaderQc as $employee)
                                        <option value="{{ $employee->enroll_id }}" data-nik="{{ $employee->nik }}" data-name="{{ $employee->employee_name }}">{{ $employee->nik." - ".$employee->employee_name }}</option>
                                    @endforeach
                                    @foreach ($manualEmployees['leaderqc'] as $manualName)
                                        <option value="manual:{{ $manualName }}" data-nik="" data-name="{{ $manualName }}">{{ $manualName }} (tidak terdaftar)</option>
                                    @endforeach
                                </select>
                                <input type="hidden" class="form-control" name="edit_leaderqc_nik" id="edit_leaderqc_nik" readonly>
                                <input type="hidden" class="form-control" name="edit_leaderqc_name" id="edit_leaderqc_name" readonly>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Mechanic</label>
                                <select class="form-select select2bs4-edit-modal select-employee no-manual" name="edit_mechanic_id" id="edit_mechanic_id">
                                    <option value="">Pilih Mechanic</option>
                                    @foreach ($employeesMechanic as $employee)
                                        <option value="{{ $employee->enroll_id }}" data-nik="{{ $employee->nik }}" data-name="{{ $employee->employee_name }}">{{ $employee->nik." - ".$employee->employee_name }}</option>
                                    @endforeach
                                    @foreach ($manualEmployees['mechanic'] as $manualName)
                                        <option value="manual:{{ $manualName }}" data-nik="" data-name="{{ $manualName }}">{{ $manualName }} (tidak terdaftar)</option>
                                    @endforeach
                                </select>
                                <input type="hidden" class="form-control" name="edit_mechanic_nik" id="edit_mechanic_nik" readonly>
                                <input type="hidden" class="form-control" name="edit_mechanic_name" id="edit_mechanic_name" readonly>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Technical</label>
                                <select class="form-select select2bs4-edit-modal select-employee no-manual" name="edit_technical_id" id="edit_technical_id">
                                    <option value="">Pilih Technical</option>
                                    @foreach ($employeesTechnical as $employee)
                                        <option value="{{ $employee->enroll_id }}" data-nik="{{ $employee->nik }}" data-name="{{ $employee->employee_name }}">{{ $employee->nik." - ".$employee->employee_name }}</option>
                                    @endforeach
                                    @foreach ($manualEmployees['technical'] as $manualName)
                                        <option value="manual:{{ $manualName }}" data-nik="" data-name="{{ $manualName }}">{{ $manualName }} (tidak terdaftar)</option>
                                    @endforeach
                                </select>
                                <input type="hidden" class="form-control" name="edit_technical_nik" id="edit_technical_nik" readonly>
                                <input type="hidden" class="form-control" name="edit_technical_name" id="edit_technical_name" readonly>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="fa fa-times"></i> BATAL</button>
                        <button type="submit" class="btn btn-primary"><i class="fa fa-edit"></i> UBAH</button>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <div class="modal fade" id="importExcel" tabindex="-1" role="dialog" aria-labelledby="importExcelLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl" role="document">
            <form method="post" action="{{ route('import-master-line') }}" enctype="multipart/form-data" id="form-import-master-line">
                <div class="modal-content">
                    <div class="modal-header bg-sb text-light">
                        <h5 class="modal-title" id="importExcelLabel">Upload Master Line</h5>
                        <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        {{ csrf_field() }}
                        <label class="drop-container mx-3 my-3" id="dropcontainer">
                            <input type="file" name="file" required="required" id="file-input" onchange="submitImportTmp()">
                        </label>
                        <a href="{{ asset('example/contoh-import-master-line.xlsx') }}" download class="btn btn-sb-secondary btn-sm"><i class="fa fa-solid fa-download"></i> Contoh Excel</a>
                        <div class="table-responsive">
                        <table class="table table-bordered w-100" id="datatable-tmp">
                            <thead>
                                <th>Tanggal Plan</th>
                                <th>Sewing Line</th>
                                <th>WS</th>
                                <th>Color</th>
                                <th>Jam Kerja</th>
                                <th>Man Power</th>
                                <th>Plan Target</th>
                                <th>Target Efficiency</th>
                                <th>Tanggal Input</th>
                                <th>Jam Kerja Awal</th>
                                <th>Chief</th>
                                <th>Leader</th>
                                <th>IE</th>
                                <th>Leader QC</th>
                                <th>Mechanic</th>
                                <th>Technical</th>
                            </thead>
                            <tbody>
                            </tbody>
                        </table>
                    </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="fa fa-window-close" aria-hidden="true"></i> Close</button>
                        <button type="button" class="btn btn-sb toastsDefaultDanger" onclick="submitImportedMasterLine()"><i class="fa fa-thumbs-up" aria-hidden="true"></i> Import</button>
                    </div>
                </div>
            </form>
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
        $('.select2bs4').select2({
            theme: 'bootstrap4'
        })
        $('.select2bs4-create-modal:not(.select-employee)').select2({
            theme: 'bootstrap4',
            dropdownParent: $('#storeMasterLineModal')
        })
        $('.select2bs4-edit-modal:not(.select-employee)').select2({
            theme: 'bootstrap4',
            dropdownParent: $('#updateMasterLineModal')
        })

        // Karyawan : bisa memilih dari daftar atau mengetik nama yang tidak terdaftar.
        // Nama tidak terdaftar memakai value "manual:NAMA" (di controller disimpan tanpa id & nik).
        //
        // Untuk mematikan nama tidak terdaftar, tambahkan class "no-manual" pada :
        // - <select> karyawan : hanya jabatan itu
        // - <form>            : semua jabatan di form itu
        // Untuk import excel diatur di MasterLineController::IMPORT_MANUAL_ROLES
        const manualPrefix = "manual:";
        const employeeRoles = ["chief", "leader", "ie", "leaderqc", "mechanic", "technical"];

        function normalizeEmployeeName(name) {
            return String(name ?? "").replace(/["<>\\]/g, "").replace(/\s+/g, " ").trim().toUpperCase();
        }

        function isManualAllowed(select) {
            return $(select).closest(".no-manual").length === 0;
        }

        function initEmployeeSelect(selector, modal) {
            $(modal).find(".manual-hint").toggle($(selector).toArray().some(isManualAllowed));

            $(selector).each(function () {
                let select = $(this);
                let allowManual = isManualAllowed(select);

                if (!allowManual) {
                    select.find(`option[value^="${manualPrefix}"]`).remove();
                }

                select.select2({
                    theme: 'bootstrap4',
                    dropdownParent: $(modal),
                    tags: allowManual,
                    createTag: function (params) {
                        let name = normalizeEmployeeName(params.term);

                        // nama yang sudah ada di daftar harus dipilih dari daftar
                        let exist = select.find("option").not("[data-select2-tag]").toArray().some((option) => normalizeEmployeeName(option.getAttribute("data-name")) === name);
                        if (!name || exist) {
                            return null;
                        }

                        return { id: manualPrefix + name, text: name + " (tidak terdaftar)" };
                    },
                    insertTag: function (data, tag) {
                        // paling bawah, supaya karyawan terdaftar tampil lebih dulu
                        data.push(tag);
                    }
                });
            });
        }

        initEmployeeSelect('.select2bs4-create-modal.select-employee', '#storeMasterLineModal');
        initEmployeeSelect('.select2bs4-edit-modal.select-employee', '#updateMasterLineModal');
    </script>

    {{-- General --}}
    <script>
        let datatable = $("#datatable").DataTable({
            ordering: false,
            processing: true,
            serverSide: true,
            paging: false,
            scrollX: true,
            scrollY: "500px",
            ajax: {
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                url: '{{ route('master-line') }}',
                dataType: 'json',
                dataSrc: 'data',
                data: function(d) {
                    d.from = $('#from').val();
                    d.to = $('#to').val();
                },
            },
            columns: [
                {
                    data: 'id'
                },
                {
                    data: 'tanggal'
                },
                {
                    data: 'line_name'
                },
                {
                    data: 'chief_name'
                },
                {
                    data: 'leader_name'
                },
                {
                    data: 'ie_name'
                },
                {
                    data: 'leaderqc_name'
                },
                {
                    data: 'mechanic_name'
                },
                {
                    data: 'technical_name'
                },
                {
                    data: 'created_by_username'
                },
                {
                    data: 'created_at'
                },
                {
                    data: 'updated_at'
                },
            ],
            columnDefs: [
                {
                    targets: [0],
                    className: 'align-middle',
                    render: (data, type, row, meta) => {
                        return `
                            <div class='d-flex gap-1 justify-content-center'>
                                <a class='btn btn-primary btn-sm' data-bs-toggle="modal" data-bs-target="#updateMasterLineModal" onclick='editMasterLine(` + JSON.stringify(row) + `);'>
                                    <i class='fa fa-edit'></i>
                                </a>
                                <a class='btn btn-danger btn-sm' data='`+JSON.stringify(row)+`' data-url='{{ route('destroy-master-line') }}/`+row['id']+`' onclick='deleteData(this)'>
                                    <i class='fa fa-trash'></i>
                                </a>
                            </div>
                        `;
                    }
                },
                {
                    targets: [10, 11],
                    className: 'align-middle',
                    render: (data, type, row, meta) => {
                        return formatDateTime(data);
                    }
                },
                {
                    targets: "_all",
                    className: "text-nowrap"
                }
            ]
        });

        function datatableReload() {
            datatable.ajax.reload();
        }

        // CREATE SELECT2
        $("#line_id").on("change", function () {
            $("#line_name").val($("#line_id").find(":selected").text());
        })

        // Isi nik & nama (create & edit) sesuai karyawan yang dipilih
        const employeePrefixes = ["", "edit_"];
        employeePrefixes.forEach((prefix) => {
            employeeRoles.forEach((role) => {
                let select = $("#" + prefix + role + "_id");

                select.on("change", function () {
                    let value = select.val() ?? "";
                    let selected = select.find(":selected");
                    let isManual = value.startsWith(manualPrefix);

                    $("#" + prefix + role + "_nik").val(selected.attr("data-nik") ?? "");
                    $("#" + prefix + role + "_name").val(isManual ? value.slice(manualPrefix.length) : (selected.attr("data-name") ?? ""));
                });
            });
        });

        // Setelah disimpan form di-reset : line dikosongkan, karyawan tetap memakai pilihan terakhir (id, nik & nama ikut sama)
        document.getElementById("store-master-line").addEventListener("reset", function () {
            let lastEmployees = employeeRoles.map((role) => $("#" + role + "_id").val());

            setTimeout(() => {
                employeeRoles.forEach((role, i) => $("#" + role + "_id").val(lastEmployees[i]).trigger("change"));
                $("#line_id").val("").trigger("change");
            }, 0);
        });
        // EDIT SELECT2
        $("#edit_line_id").on("change", function () {
            $("#edit_line_name").val($("#edit_line_id").find(":selected").text());
        })

        // Pastikan karyawan pada data yang diedit ada di pilihan (nama tidak terdaftar / karyawan yang sudah keluar dari daftar)
        function editMasterLine(row) {
            let data = { ...row };

            // buang pilihan tambahan dari data yang diedit sebelumnya
            $("#updateMasterLineModal option[data-from-row]").remove();

            employeeRoles.forEach((role) => {
                let id = data[role + "_id"];
                let nik = data[role + "_nik"] ?? "";
                let name = data[role + "_name"] ?? "";
                let select = $("#edit_" + role + "_id");
                let options = select.find("option").toArray();

                // data lama : nik terisi tapi id kosong
                if (!id && nik) {
                    id = options.find((option) => option.getAttribute("data-nik") === nik)?.value;
                }

                if (!id) {
                    id = name ? manualPrefix + name : "";
                }

                id = String(id);

                if (id && !options.some((option) => option.value === id)) {
                    let label = nik ? nik + " - " + name : name + " (tidak terdaftar)";
                    $(new Option(label, id)).attr({ "data-nik": nik, "data-name": name, "data-from-row": "1" }).appendTo(select);
                }

                data[role + "_id"] = id;
            });

            editData(data, "updateMasterLineModal");
        }
        function updateImage() {
            Swal.fire({
                icon: 'info',
                title: 'Konfirmasi',
                html: 'Update Gambar Karyawan?',
                confirmButtonText: "Update",
                showCancelButton: true,
            }).
            then((result) => {
                if (result.isConfirmed) {
                    document.getElementById("loading").classList.remove("d-none");

                    $.ajax({
                        url: "{{ route("update-master-line-image") }}",
                        type: "post",
                        dataType: "json",
                        success: function (response) {
                            if (response.status == 200) {
                                Swal.fire({
                                    icon: "success",
                                    title: "Berhasil",
                                    html: response.message
                                });
                            } else {
                                Swal.fire({
                                    icon: "error",
                                    title: "Gagal",
                                    html: response.message
                                });
                            }

                            document.getElementById("loading").classList.add("d-none");
                        },
                        error: function(jqXHR) {
                            console.error(jqXHR);

                            document.getElementById("loading").classList.add("d-none");
                        }
                    });
                }
            });
        }

        async function exportExcel() {
            Swal.fire({
                title: "Exporting",
                html: "Please Wait...",
                timerProgressBar: true,
                didOpen: () => {
                    Swal.showLoading();
                },
            });

            await $.ajax({
                url: "{{ route("export-master-line") }}",
                type: "post",
                data: {
                    from : $("#from").val(),
                    to : $("#to").val()
                },
                xhrFields: { responseType : 'blob' },
                success: function (res) {
                    Swal.close();

                    iziToast.success({
                        title: 'Success',
                        message: 'Success',
                        position: 'topCenter'
                    });

                    var blob = new Blob([res]);
                    var link = document.createElement('a');
                    link.href = window.URL.createObjectURL(blob);
                    link.download = "Production Team List "+$("#from").val()+" - "+$("#to").val()+".xlsx";
                    link.click();
                },
                error: function (jqXHR) {
                    console.error(jqXHR);
                }
            });

            Swal.close();
        }

        let datatableTmp = $("#datatable-tmp").DataTable({
            ordering: false,
            processing: true,
            serverSide: true,
            paging: false,
            scrollX: true,
            scrollY: "500px",
            ajax: {
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                url: '{{ route('tmp-master-line') }}',
                dataType: 'json',
                dataSrc: 'data',
                data: function(d) {
                    d.from = $('#from').val();
                    d.to = $('#to').val();
                },
            },
            columns: [
                {
                    data: "tanggal",
                },
                {
                    data: "sewing_line",
                },
                {
                    data: "ws",
                },
                {
                    data: "color",
                },
                {
                    data: "jam_kerja",
                },
                {
                    data: "man_power",
                },
                {
                    data: "plan_target",
                },
                {
                    data: "target_effy",
                },
                {
                    data: "created_at",
                },
                {
                    data: "jam_kerja_awal",
                },
                {
                    data: "chief_name",
                },
                {
                    data: "leader_name",
                },
                {
                    data: "ie_name",
                },
                {
                    data: "leaderqc_name",
                },
                {
                    data: "mechanic_name",
                },
                {
                    data: "technical_name",
                },
            ],
            columnDefs: [
                {
                    targets: [0],
                    className: 'align-middle',
                    render: (data, type, row, meta) => {
                        return `
                            <div class='d-flex gap-1 justify-content-center'>
                                <a class='btn btn-danger btn-sm' data='`+JSON.stringify(row)+`' data-url='{{ route('destroy-tmp-master-line') }}/`+row['id']+`' onclick='deleteData(this)'>
                                    <i class='fa fa-trash'></i>
                                </a>
                            </div>
                        `;
                    }
                },
                {
                    targets: [8],
                    className: 'align-middle',
                    render: (data, type, row, meta) => {
                        return formatDateTime(data);
                    }
                },
                {
                    targets: "_all",
                    className: "text-nowrap"
                }
            ]
        });

        function datatableTmpReload() {
            datatableTmp.ajax.reload();
        }

        function submitImportTmp() {
            document.getElementById("loading").classList.remove("d-none");

            var formImportMasterLine = document.getElementById("form-import-master-line");

            $.ajax({
                url: formImportMasterLine.getAttribute('action'),
                type: formImportMasterLine.getAttribute('method'),
                data: new FormData(formImportMasterLine),
                processData: false,
                contentType: false,
                success: async function(res) {
                    document.getElementById("loading").classList.add("d-none");

                    if (res.status == 200) {
                        console.log(res);

                        formImportMasterLine.reset();

                        datatableTmpReload();
                    }
                },
                error: function (jqXHR) {
                    document.getElementById("loading").classList.add("d-none");

                    console.error(jqXHR);
                }
            });
        }

        $('#importExcel').on('shown.bs.modal', function () {
            datatableTmp.columns.adjust().draw();
        });

        function submitImportedMasterLine() {
            document.getElementById("loading").classList.remove("d-none");

            var formImportMasterLine = document.getElementById("form-import-master-line");

            $.ajax({
                url: "{{ route('submit-imported-master-line') }}",
                type: "post",
                dataType: "json",
                success: function (response) {
                    document.getElementById("loading").classList.add("d-none");

                    if (response.status == 200) {
                        Swal.fire({
                            icon: "success",
                            title: "Berhasil",
                            html: response.message
                        });
                    } else {
                        Swal.fire({
                            icon: "error",
                            title: "Gagal",
                            html: response.message
                        });
                    }

                    datatableReload();
                    datatableTmpReload();
                },
                error: function (jqXHR) {
                    document.getElementById("loading").classList.add("d-none");

                    console.error(jqXHR);

                    Swal.fire({
                        icon: "error",
                        title: "Gagal",
                        html: "Terjadi Kesalahan"
                    });

                    datatableReload();
                    datatableTmpReload();
                }
            });
        }
    </script>
@endsection
