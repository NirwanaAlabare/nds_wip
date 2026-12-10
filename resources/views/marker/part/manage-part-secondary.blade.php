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
        .list-group-item {
            padding: 5px !important;
        }

        /* Urutan proses: tabel kecil bernomor (No | Proses), bisa di-drag */
        [id$="urutan_show"] {
            counter-reset: urutan;
            font-size: 12.5px;
        }

        [id$="urutan_show"] > li {
            display: flex;
            align-items: center;
            gap: .6rem;
            padding: 0 .75rem 0 0 !important; /* menimpa .list-group-item padding 5px di atas */
            min-height: 2rem;
        }

        [id$="urutan_show"] > li::before {
            counter-increment: urutan;
            content: counter(urutan);
            flex: 0 0 2.25rem;
            align-self: stretch;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f1f5fb;
            border-right: 1px solid var(--bs-list-group-border-color, rgba(0, 0, 0, .125));
            color: #6c757d;
            font-weight: 600;
        }

        [id$="urutan_show"] > li[data-value] {
            cursor: grab;
            user-select: none;
        }

        [id$="urutan_show"] > li.dragging {
            opacity: .5;
            background: #e9ecef;
        }

        /* Placeholder "-" (tanpa data-value) tidak diberi nomor */
        [id$="urutan_show"] > li:not([data-value])::before {
            counter-increment: none;
            content: "";
        }
    </style>
@endsection

@section('content')
    <form action="{{ route('update-part') }}/{{ $part->id }}" method="post" onsubmit="submitForm(this, event)" id="form-part">
        @method("PUT")
        <div class="card card-sb">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="card-title fw-bold">
                        <i class="fa fa-circle-plus fa-sm"></i> Atur Part Detail
                    </h5>
                    <a href="{{ route('part') }}" class="btn btn-sm btn-primary">
                        <i class="fa fa-reply"></i> Kembali ke Part
                    </a>
                </div>
            </div>
            <div class="card-body">
                <div class="row align-items-start">
                    <input type="hidden" class="form-control form-control-sm" name="id" id="id" value="{{ $part->id }}" readonly>
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label><small><b>Kode Part</b></small></label>
                            <input type="text" class="form-control form-control-sm" name="kode" id="kode" value="{{ $part->kode }}" readonly>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label><small><b>No. WS</b></small></label>
                            <input type="text" class="form-control form-control-sm" name="ws" id="ws" value="{{ $part->act_costing_ws }}" readonly>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label><small><b>Buyer</b></small></label>
                            <input type="text" class="form-control form-control-sm" name="buyer" id="buyer" value="{{ $part->buyer }}" readonly>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label><small><b>Style</b></small></label>
                            <input type="text" class="form-control form-control-sm" name="style" id="style" value="{{ $part->style }}" readonly>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label><small><b>Color</b></small></label>
                            <input type="text" class="form-control form-control-sm" name="color" id="color" value="{{ $part->color }}" readonly>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label><small><b>Panel</b></small></label>
                            <input type="text" class="form-control form-control-sm" name="panel" id="panel" value="{{ $part->panel }}" readonly>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label><small><b>Panel Status</b></small></label>
                            {{-- <input type="text" class="form-control form-control-sm" name="panel_status" id="panel_status" value="{{ strtoupper($part->panel_status) }}" readonly> --}}
                            <select class="form-select select2bs4sm" name="panel_status" id="panel_status">
                                <option value=""></option>
                                <option value="main" {{ $part->panel_status == "main" ? "selected" : "" }}>MAIN</option>
                                <option value="complement" {{ $part->panel_status == "complement" ? "selected" : "" }}>COMPLEMENT</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label><small><b>Parts</b></small></label>
                            @php
                                $partDetails = explode(", ", $part->part_details);
                            @endphp
                            <ul class="list-group">
                                @if ($partDetails)
                                    @for ($i = 0; $i < count($partDetails); $i++)
                                        <li class="list-group-item">{{ $partDetails[$i] }}</li>
                                    @endfor
                                @endif
                            </ul>
                            {{-- <input type="text" class="form-control form-control-sm" name="part_details" id="part_details" value="{{ $part->part_details }}" readonly> --}}
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-footer border-1">
                <div class="d-flex justify-content-end">
                    <button class="btn btn-success btn-sm fw-bold" type="submit"><i class="fa fa-save"></i> SIMPAN</button>
                </div>
            </div>
        </div>
    </form>

    {{-- SECONDARY --}}
    <div class="row mb-3">
        <div class="col-12">
            <div class="card h-100">
                <div class="card-header bg-sb-secondary">
                    <h5 class="card-title fw-bold">
                        <i class="fa fa-list fa-sm"></i> Tambah Part Secondary
                    </h5>
                    <div class='card-tools'>
                        <button type='button' class='btn btn-tool' data-card-widget='collapse'><i class='fas fa-plus'></i></button>
                    </div>
                </div>
                <div class="card-body">
                    <form method="post" id="store-secondary" name='form'>
                        <div class="row mb-3 align-items-start">
                            <div class="col-3">
                                <label><small><b>Part</b></small></label>
                                <select class="form-control select2bs4" id="txtpart" name="txtpart" style="width: 100%;">
                                    <option selected="selected" value="">Pilih Part</option>
                                    @foreach ($data_part as $datapart)
                                        <option value="{{ $datapart->id }}">
                                            {{ $datapart->nama_part . ' - ' . $datapart->bag }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-2">
                                <label><small><b>Cons</b></small></label>
                                <div class="input-group">
                                    <input type="text" class="form-control" name="txtcons" id="txtcons">
                                    <div class="input-group-prepend">
                                        <select class="form-select" style="border-radius: 0 3px 3px 0;" name="txtconsunit" id="txtconsunit">
                                            <option value="meter">METER</option>
                                            <option value="yard">YARD</option>
                                            <option value="kgm">KGM</option>
                                            <option value="pcs">PCS</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="col-2" id="parent-detail">
                                <label class="form-label"><small><b>Item</b></small></label>
                                <select class="form-control select2bs4 part-item-list" style="border-radius: 0 3px 3px 0;" name="item[]" id="item" multiple>
                                    @foreach ($partItemList as $partItem)
                                        <option value="{{ $partItem->id }}">{{ $partItem->itemdesc }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-3">
                                <label class="form-label"><small><b>Tujuan</b></small></label>
                                <select class="form-control select2bs4" style="border-radius: 0 3px 3px 0;" name="tujuan" id="tujuan" onchange="switchTujuan(this)">
                                    <option value="">Pilih Tujuan</option>
                                    <option value="NON SECONDARY">NON SECONDARY</option>
                                    <option value="SECONDARY">SECONDARY</option>
                                </select>
                            </div>
                            <div class="col-2">
                                <label class="form-label"><small><b>Notes</b></small></label>
                                <input type="text" class="form-control" name="notes" id="notes">
                            </div>
                            <div class="col-6 d-none" id="non_secondary_container">
                                <label class="form-label"><small><b>Proses</b></small></label>
                                <select class="form-control select2bs4" style="border-radius: 0 3px 3px 0;" name="proses" id="proses" onchange="orderNonSecondary(this)">
                                    <option value="">Pilih Proses</option>
                                    @foreach ($data_secondary->where("tujuan", "NON SECONDARY") as $secondary)
                                        <option value="{{ $secondary->id }}" data-tujuan="{{ $secondary->id_tujuan }}">{{ $secondary->proses." / ".$secondary->tujuan }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6 d-none" id="secondary_container">
                                <label class="form-label"><small><b>Proses</b></small></label>
                                <div class="d-flex gap-1 align-items-stretch">
                                    <div class="flex-grow-1" style="min-width: 0;">
                                        <select class="form-control select2bs4" id="secondaries" name="secondaries[]" data-width="100%" multiple onchange="orderSecondary(this)">
                                            @foreach ($data_secondary->where("tujuan", "!=", "NON SECONDARY") as $secondary)
                                                <option value="{{ $secondary->id }}" data-tujuan="{{ $secondary->id_tujuan }}">{{ $secondary->proses." / ".$secondary->tujuan }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-dark" onclick="clearSelectOptions(this)">
                                        <i class="fa fa-rotate-left"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="col-6 d-none" id="urutan_container">
                                <label class="form-label"><small><b>Urutan</b></small></label>
                                <ul class="list-group" id="urutan_show">
                                </ul>
                                <input type="text" class="form-control d-none" id="urutan" name="urutan[]" readonly>
                            </div>
                            <div class="col-12 col-md-12 mt-3">
                                <button type="button" class="btn btn-block btn-sb-secondary btn-sm" name="simpan" id="simpan" onclick="simpan_data();">SIMPAN <i class="fa fa-save"></i></button>
                            </div>
                            {{-- <div class="col-6 col-md-3">
                                <div class="mb-4">
                                    <label><small><b>Tujuan</b></small></label>
                                    <select class="form-control select2bs4" id="cbotuj" name="cbotuj" style="width: 100%;" onchange="getproses();">
                                        <option selected="selected" value="">Pilih Tujuan</option>
                                        @foreach ($data_tujuan as $datatujuan)
                                            <option value="{{ $datatujuan->isi }}">
                                                {{ $datatujuan->tampil }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div> --}}
                            {{-- <div class="col-6 col-md-3">
                                <div class="row align-items-end">
                                    <div class="col-9">
                                        <div class="mb-4">
                                            <label><small><b>Proses</b></small></label>
                                            <select class="form-control select2bs4 w-100" id="cboproses" name="cboproses" style="width: 100%;">
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div> --}}
                        </div>
                    </form>
                    <div class="table-responsive">
                        <table id="datatable_list_part" class="table table-bordered table w-100">
                            <thead>
                                <tr>
                                    <th>Action</th>
                                    <th>Part</th>
                                    <th>Cons.</th>
                                    <th>Satuan</th>
                                    <th>Tujuan</th>
                                    <th>Proses</th>
                                    <th>Status</th>
                                    <th>Item</th>
                                    <th>Notes</th>
                                    <th>Active</th>
                                </tr>
                            </thead>
                            <tbody>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Tambah Part Secondary Complement --}}
    <div class="row mb-3 {{ $part->panel_status != 'main' ? 'd-none' : '' }}">
        <div class="col-12">
            <div class="card h-100">
                <div class="card-header bg-sb">
                    <h5 class="card-title fw-bold">
                        <i class="fa fa-list fa-sm"></i> Tambah Complement Part Secondary
                    </h5>
                    <div class='card-tools'>
                        <button type='button' class='btn btn-tool' data-card-widget='collapse'><i class='fas fa-plus'></i></button>
                    </div>
                </div>
                <div class="card-body">
                    <form method="post" id="store-complement-secondary" name='form'>
                        <div class="row mb-3">
                            <div class="col">
                                <label><small><b>Part</b></small></label>
                                <select class="form-control select2bs4" id="com_txtpart" name="com_txtpart" style="width: 100%;">
                                    <option selected="selected" value="">Pilih Part</option>
                                    @foreach ($data_part as $datapart)
                                        <option value="{{ $datapart->id }}">
                                            {{ $datapart->nama_part . ' - ' . $datapart->bag }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col d-none">
                                <label><small><b>Cons</b></small></label>
                                <div class="input-group mb-3">
                                    <input type="text" class="form-control" name="com_txtcons" id="com_txtcons">
                                    <div class="input-group-prepend">
                                        <select class="form-select" style="border-radius: 0 3px 3px 0;" name="com_txtconsunit" id="com_txtconsunit">
                                            <option value="meter">METER</option>
                                            <option value="yard">YARD</option>
                                            <option value="kgm">KGM</option>
                                            <option value="pcs">PCS</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="col">
                                <label class="form-label"><small><b>From Panel</b></small></label>
                                <select class="form-control select2bs4 com_from_panel_id" name="com_from_panel_id" id="com_from_panel_id" onchange="updateComplementPanelPartList()">
                                    <option value="">Pilih Panel</option>
                                    @foreach ($complementPanels as $panels)
                                        <option value="{{ $panels->id }}">{{ $panels->panel }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col">
                                <label class="form-label"><small><b>From Part</b></small></label>
                                <select class="form-control select2bs4" name="com_from_part_id" id="com_from_part_id">
                                    <option value="">Pilih Part</option>
                                </select>
                            </div>
                            <div class="col">
                                <label class="form-label"><small><b>Item</b></small></label>
                                <select class="form-control select2bs4" name="com_item" id="com_item">
                                    <option value="">Pilih Part</option>
                                </select>
                            </div>
                            <div class="col-12 col-md-12 mt-3">
                                <button type="button" class="btn btn-block btn-sb btn-sm" name="com_simpan" id="com_simpan" onclick="simpan_data_com();">SIMPAN <i class="fa fa-save"></i></button>
                                {{-- <input type="button" class="btn bg-primary w-100" name="simpan" id="simpan" value="Simpan" onclick="simpan_data();"> --}}
                            </div>
                            {{-- <div class="col-6 col-md-3">
                                <div class="mb-4">
                                    <label><small><b>Tujuan</b></small></label>
                                    <select class="form-control select2bs4" id="cbotuj" name="cbotuj" style="width: 100%;" onchange="getproses();">
                                        <option selected="selected" value="">Pilih Tujuan</option>
                                        @foreach ($data_tujuan as $datatujuan)
                                            <option value="{{ $datatujuan->isi }}">
                                                {{ $datatujuan->tampil }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div> --}}
                            {{-- <div class="col-6 col-md-3">
                                <div class="row align-items-end">
                                    <div class="col-9">
                                        <div class="mb-4">
                                            <label><small><b>Proses</b></small></label>
                                            <select class="form-control select2bs4 w-100" id="cboproses" name="cboproses" style="width: 100%;">
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div> --}}
                        </div>
                    </form>
                    <div class="table-responsive">
                        <table id="datatable_list_part_complement" class="table table-bordered table w-100">
                            <thead>
                                <tr>
                                    <th>Action</th>
                                    <th>Part</th>
                                    <th>Cons.</th>
                                    <th>Satuan</th>
                                    <th>Tujuan</th>
                                    <th>Proses</th>
                                    <th>Status</th>
                                    <th>From Panel</th>
                                    <th>From Part</th>
                                    <th>Item</th>
                                    <th>Active</th>
                                </tr>
                            </thead>
                            <tbody>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Modal -->
    <form action="{{ route('update-part-secondary') }}" method="post" id="update_part_secondary_form" onsubmit="submitForm(this, event)">
        @method("PUT")
        <div class="modal fade" id="editPartSecondaryModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="editPartSecondaryModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-scrollable modal-xl">
                <div class="modal-content">
                    <div class="modal-header bg-sb">
                        <h1 class="modal-title fs-5" id="editPartSecondaryModalLabel"><i class="fa fa-edit"></i> Edit Part Detail</h1>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <input type="hidden" class="form-control" readonly id="edit_id" name="edit_id">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Nama Part</label>
                            <input type="text" class="form-control" id="edit_nama_part" name="edit_nama_part" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Ubah Part</label>
                            <select class="form-select select2bs4edit" name="edit_master_part_id" id="edit_master_part_id">
                                <option selected="selected" value="">Pilih Part</option>
                                @foreach ($data_part as $datapart)
                                    <option value="{{ $datapart->id }}">
                                        {{ $datapart->nama_part . ' - ' . $datapart->bag }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Cons</label>
                            <div class="input-group">
                                <input type="number" class="form-control" id="edit_cons" name="edit_cons" step="0.001">
                                <input type="text" class="form-control" id="edit_unit" name="edit_unit" readonly>
                            </div>
                        </div>
                        <div class="mb-3" id="edit_part_status_container">
                            <label class="form-label">Status</label>
                            <div class="input-group">
                                <select class="form-select select2bs4" id="edit_part_status" name="edit_part_status">
                                    <option value="main">MAIN</option>
                                    <option value="regular">REGULAR</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Tujuan</label>
                            <select class="form-control select2bs4" style="border-radius: 0 3px 3px 0;" name="edit_tujuan" id="edit_tujuan" onchange="switchTujuan(this, 'edit_')">
                                <option value="">Pilih Tujuan</option>
                                <option value="NON SECONDARY">NON SECONDARY</option>
                                <option value="SECONDARY">SECONDARY</option>
                            </select>
                        </div>
                        <div class="mb-3 d-none" id="edit_non_secondary_container">
                            <label class="form-label">Proses</label>
                            <select class="form-control select2bs4" style="border-radius: 0 3px 3px 0;" name="edit_proses" id="edit_proses" onchange="orderNonSecondary(this, 'edit_')">
                                <option value="">Pilih Proses</option>
                                @foreach ($data_secondary->where("tujuan", "NON SECONDARY") as $secondary)
                                    <option value="{{ $secondary->id }}" data-tujuan="{{ $secondary->id_tujuan }}">{{ $secondary->proses." / ".$secondary->tujuan }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3 d-none" id="edit_secondary_container">
                            <label class="form-label">Proses</label>
                            <div class="d-flex gap-1 align-items-stretch">
                                <div class="flex-grow-1" style="min-width: 0;">
                                    <select class="form-control select2bs4" id="edit_secondaries" name="edit_secondaries[]" data-width="100%" multiple onchange="orderSecondary(this, 'edit_')">
                                        @foreach ($data_secondary->where("tujuan", "!=", "NON SECONDARY") as $secondary)
                                            <option value="{{ $secondary->id }}" data-tujuan="{{ $secondary->id_tujuan }}">{{ $secondary->proses." / ".$secondary->tujuan }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <button type="button" class="btn btn-sm btn-dark" onclick="clearSelectOptions(this,'edit_')">
                                    <i class="fa fa-rotate-left"></i>
                                </button>
                            </div>
                        </div>
                        <div class="mb-3 d-none" id="edit_urutan_container">
                            <label class="form-label">Urutan</label>
                            <ul class="list-group" id="edit_urutan_show">
                            </ul>
                            <input type="text" class="form-control d-none" id="edit_urutan" name="edit_urutan" readonly>
                        </div>
                        <div class="mb-3" id="edit-parent-detail">
                            <label class="form-label">Add Item</label>
                            <select class="form-control select2bs4edit part-item-list" style="border-radius: 0 3px 3px 0;" name="edit_item[]" id="edit_item" multiple>
                                @foreach ($partItemList as $partItem)
                                    <option value="{{ $partItem->id }}">{{ $partItem->itemdesc }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">List Item</label>
                            <div class="table-responsive">
                                <table id="datatable_part_detail_item" class="table table-bordered table-sm w-100">
                                    <thead>
                                        <tr>
                                            <th>Action</th>
                                            <th>ID Item</th>
                                            <th>Item</th>
                                            <th>Created At</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Notes</label>
                            <input class="form-control" id="edit_notes" name="edit_notes"></input>
                        </div>
                        {{-- <div class="mb-3">
                            <label class="form-label">Tujuan</label>
                            <select class="form-select select2bs4" name="edit_tujuan" id="edit_tujuan" onchange="getproses(document.getElementById('edit_proses'), this);">
                                @foreach ($data_tujuan as $datatujuan)
                                    <option value="{{ $datatujuan->isi }}">
                                        {{ $datatujuan->tampil }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Proses</label>
                            <select class="form-select select2bs4" name="edit_proses" id="edit_proses"></select>
                        </div> --}}
                    </div>
                    <div class="modal-footer">
                        <div class="d-flex gap-1">
                            <button type="button" class="btn btn-sb-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-sb">Simpan</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <!-- Edit Modal -->
    <form action="{{ route('update-part-secondary-complement') }}" method="post" id="update_part_secondary_form" onsubmit="submitForm(this, event)">
        @method("PUT")
        <div class="modal fade" id="editPartSecondaryComplementModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="editPartSecondaryComplementModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header bg-sb">
                        <h1 class="modal-title fs-5" id="editPartSecondaryComplementModalLabel"><i class="fa fa-edit"></i> Edit Part Detail Complement</h1>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <input type="hidden" class="form-control" readonly id="edit_com_id" name="edit_com_id">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Nama Part</label>
                            <input type="text" class="form-control" id="edit_com_nama_part" name="edit_com_nama_part" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Ubah Part</label>
                            <select class="form-select select2bs4editcom" name="edit_com_master_part_id" id="edit_com_master_part_id">
                                <option selected="selected" value="">Pilih Part</option>
                                @foreach ($data_part as $datapart)
                                    <option value="{{ $datapart->id }}">
                                        {{ $datapart->nama_part . ' - ' . $datapart->bag }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label"><small>From Panel</small></label>
                            <select class="form-control select2bs4editcom edit_com_from_panel_id" name="edit_com_from_panel_id" id="edit_com_from_panel_id" onchange="updateComplementPanelPartList('edit_')">
                                <option value="">Pilih Panel</option>
                                @foreach ($complementPanels as $panels)
                                    <option value="{{ $panels->id }}">{{ $panels->panel }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label"><small>From Part</small></label>
                            <select class="form-control select2bs4editcom" name="edit_com_from_part_id" id="edit_com_from_part_id">
                                <option value="">Pilih Part</option>
                            </select>
                        </div>
                        <div class="mb-3" id="edit-com-parent-detail">
                            <label class="form-label"><small>Item</small></label>
                            <select class="form-control select2bs4editcom part-item-list" style="border-radius: 0 3px 3px 0;" name="edit_com_item[]" id="edit_com_item" multiple>
                                @foreach ($partItemList as $partItem)
                                    <option value="{{ $partItem->id }}">{{ $partItem->itemdesc }}</option>
                                @endforeach
                            </select>
                        </div>
                        {{-- <div class="mb-3">
                            <label class="form-label">Cons</label>
                            <div class="input-group">
                                <input type="number" class="form-control" id="edit_com_cons" name="edit_com_cons" step="0.001">
                                <input type="text" class="form-control" id="edit_com_unit" name="edit_com_unit" readonly>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Tujuan</label>
                            <select class="form-control select2bs4" style="border-radius: 0 3px 3px 0;" name="edit_com_tujuan" id="edit_com_tujuan" onchange="switchTujuan(this, 'edit_')">
                                <option value="">Pilih Tujuan</option>
                                <option value="NON SECONDARY">NON SECONDARY</option>
                                <option value="SECONDARY">SECONDARY</option>
                            </select>
                        </div>
                        <div class="mb-3 d-none" id="edit_non_secondary_container">
                            <label class="form-label">Proses</label>
                            <select class="form-control select2bs4" style="border-radius: 0 3px 3px 0;" name="edit_proses" id="edit_proses" onchange="orderNonSecondary(this, 'edit_')">
                                <option value="">Pilih Proses</option>
                                @foreach ($data_secondary->where("tujuan", "NON SECONDARY") as $secondary)
                                    <option value="{{ $secondary->id }}" data-tujuan="{{ $secondary->id_tujuan }}">{{ $secondary->proses." / ".$secondary->tujuan }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3 d-none" id="edit_secondary_container">
                            <label class="form-label">Proses</label>
                            <div class="d-flex gap-1 align-items-stretch">
                                <div class="flex-grow-1" style="min-width: 0;">
                                    <select class="form-control select2bs4" id="edit_secondaries" name="edit_secondaries[]" data-width="100%" multiple onchange="orderSecondary(this, 'edit_')">
                                        @foreach ($data_secondary->where("tujuan", "!=", "NON SECONDARY") as $secondary)
                                            <option value="{{ $secondary->id }}" data-tujuan="{{ $secondary->id_tujuan }}">{{ $secondary->proses." / ".$secondary->tujuan }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <button type="button" class="btn btn-sm btn-dark" onclick="clearSelectOptions(this,'edit_')">
                                    <i class="fa fa-rotate-left"></i>
                                </button>
                            </div>
                        </div>
                        <div class="mb-3 d-none" id="edit_urutan_container">
                            <label class="form-label">Urutan</label>
                            <ul class="list-group" id="edit_urutan_show">
                            </ul>
                            <input type="text" class="form-control d-none" id="edit_urutan" name="edit_urutan" readonly>
                        </div> --}}
                        {{-- <div class="mb-3">
                            <label class="form-label">Tujuan</label>
                            <select class="form-select select2bs4" name="edit_tujuan" id="edit_tujuan" onchange="getproses(document.getElementById('edit_proses'), this);">
                                @foreach ($data_tujuan as $datatujuan)
                                    <option value="{{ $datatujuan->isi }}">
                                        {{ $datatujuan->tampil }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Proses</label>
                            <select class="form-select select2bs4" name="edit_proses" id="edit_proses"></select>
                        </div> --}}
                    </div>
                    <div class="modal-footer">
                        <div class="d-flex gap-1">
                            <button type="button" class="btn btn-sb-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-sb">Simpan</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>

    @role("superadmin")
        {{-- Custom  --}}
        <div class="row mb-3">
            <div class="col-md-12">
                <div class="card collapsed-card card-sb h-100">
                    <div class="card-header">
                        <h5 class="card-title fw-bold">
                            <i class="fa fa-cog"></i> Custom Part
                        </h5>
                        <div class='card-tools d-flex align-items-center gap-2'>
                            <button type='button' class='btn btn-sb-secondary btn-xs' data-bs-toggle='modal' data-bs-target='#importPartCustomModal'>
                                <i class='fas fa-file-excel me-1'></i> Import
                            </button>
                            <button type='button' class='btn btn-tool' data-card-widget='collapse'>
                                <i class='fas fa-plus'></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <form action={{ route("store-part-custom") }} method="POST" class="mb-3" onsubmit="submitForm(this, event)">
                            <input type="hidden" class="form-control" name="part_custom_id" id="part_custom_id" value="{{ $part->id }}">
                            <div class="row">
                                <div class="col-12 col-md-3 mb-3">
                                    <label class="form-label"><small><b>Tanggal berlaku</b></small></label>
                                    <input type="date" class="form-control" name="part_custom_tanggal" id="part_custom_tanggal">
                                    <div id="part_custom_tanggal_text" class="form-text"><small>*Kosongkan jika berlaku untuk semua periode.</small></div>
                                </div>
                                <div class="col-12 col-md-3 mb-3">
                                    <label class="form-label"><small><b>Colors</b></small></label>
                                    @php
                                        $colors = explode(",", $part->color);
                                    @endphp
                                    <select class="form-select select2bs4" name="part_custom_color" id="part_custom_color">
                                        <option selected="selected" value="">Pilih Color</option>
                                        @if ($colors)
                                            @for ($i = 0; $i < count($colors); $i++)
                                                <option value="{{ $colors[$i] }}">{{ $colors[$i] }}</li>
                                            @endfor
                                        @endif
                                    </select>
                                </div>
                                <div class="col-12 col-md-3 mb-3">
                                    <label class="form-label"><small><b>Part</b></small></label>
                                    <select class="form-select select2bs4" name="part_custom_part_detail_id" id="part_custom_part_detail_id">
                                        <option selected="selected" value="">Pilih Part</option>
                                        @foreach ($currentPartDetails as $partDetail)
                                            <option value="{{ $partDetail->id }}">
                                                {{ $partDetail->nama_part . ' - ' . $partDetail->bag . ' - ' . $partDetail->part_status }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12 col-md-3 mb-3">
                                    <label class="form-label"><small><b>Part Status</b></small></label>
                                    <select class="form-select select2bs4" id="part_custom_status" name="part_custom_status">
                                        <option value="">Pilih Status</option>
                                        <option value="main">MAIN</option>
                                        <option value="regular">REGULAR</option>
                                        <option value="complement">COMPLEMENT</option>
                                    </select>
                                </div>
                                <div class="col-12 col-md-12 mb-3">
                                    <label class="form-label"><small><b>Notes</b></small></label>
                                    <textarea class="form-control" id="part_custom_notes" name="part_custom_notes" rows="2"></textarea>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-block btn-sb-secondary btn-sm" name="part_custom_submit" id="part_custom_submit">SIMPAN <i class="fa fa-save"></i></button>
                        </form>
                        <div class="table-responsive">
                            <table id="datatable-part-custom" class="table table-bordered table w-100">
                                <thead>
                                    <tr>
                                        <th>Action</th>
                                        <th>Tanggal Berlaku</th>
                                        <th>Part Detail</th>
                                        <th>Color</th>
                                        <th>Original Status</th>
                                        <th>Custom Status</th>
                                        <th>Notes</th>
                                        <th>Created By</th>
                                        <th>Last Update</th>
                                    </tr>
                                </thead>
                                <tbody>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <form action="{{ route('update-part-custom') }}" method="post" onsubmit="submitForm(this, event)" id="form-part-custom">
            @method("PUT")
            <div class="modal fade" id="editPartCustomModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="editPartCustomModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-dialog-scrollable modal-xl">
                    <div class="modal-content">
                        <div class="modal-header bg-sb">
                            <h1 class="modal-title fs-5" id="editPartCustomModalLabel"><i class="fa fa-edit"></i> Edit Part Custom</h1>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <input type="hidden" class="form-control" readonly id="edit_part_custom_id" name="edit_part_custom_id">
                            </div>
                            <div class="mb-3">
                                <label class="form-label"><small><b>Tanggal berlaku</b></small></label>
                                <input type="date" class="form-control" name="edit_part_custom_tanggal" id="edit_part_custom_tanggal">
                                <div id="edit_part_custom_tanggal" class="form-text"><small>*Kosongkan jika berlaku untuk semua periode.</small></div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Color</label>
                                <select class="form-select select2bs4editpartcustom" name="edit_part_custom_color" id="edit_part_custom_color">
                                    <option selected="selected" value="">Pilih Color</option>
                                    @if ($colors)
                                        @for ($i = 0; $i < count($colors); $i++)
                                            <option value="{{ $colors[$i] }}">{{ $colors[$i] }}</li>
                                        @endfor
                                    @endif
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Part</label>
                                <select class="form-select select2bs4editpartcustom" name="edit_part_custom_part_detail_id" id="edit_part_custom_part_detail_id">
                                    <option selected="selected" value="">Pilih Part</option>
                                    @foreach ($currentPartDetails as $partDetail)
                                        <option value="{{ $partDetail->id }}">
                                            {{ $partDetail->nama_part . ' - ' . $partDetail->bag }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Status</label>
                                <div class="input-group">
                                    <select class="form-select select2bs4" id="edit_part_custom_status" name="edit_part_custom_status">
                                        <option value="main">MAIN</option>
                                        <option value="regular">REGULAR</option>
                                        <option value="complement">COMPLEMENT</option>
                                    </select>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Notes</label>
                                <input class="form-control" id="edit_part_custom_notes" name="edit_part_custom_notes"></input>
                            </div>
                            {{-- <div class="mb-3">
                                <label class="form-label">Tujuan</label>
                                <select class="form-select select2bs4" name="edit_tujuan" id="edit_tujuan" onchange="getproses(document.getElementById('edit_proses'), this);">
                                    @foreach ($data_tujuan as $datatujuan)
                                        <option value="{{ $datatujuan->isi }}">
                                            {{ $datatujuan->tampil }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Proses</label>
                                <select class="form-select select2bs4" name="edit_proses" id="edit_proses"></select>
                            </div> --}}
                        </div>
                        <div class="modal-footer">
                            <div class="d-flex gap-1">
                                <button type="button" class="btn btn-dark" data-bs-dismiss="modal">Batal</button>
                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-sb-secondary btn-sm flex-fill" name="part_custom_submit" id="part_custom_submit">
                                        SIMPAN <i class="fa fa-save"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>

        <!-- Modal Import Part Custom -->
        <div class="modal fade" id="importPartCustomModal" tabindex="-1" aria-labelledby="importPartCustomModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-scrollable">
                <div class="modal-content border-0 shadow-lg rounded-3 overflow-hidden">
                    <form id="importPartCustomForm" enctype="multipart/form-data" class="d-flex flex-column h-100 mb-0">
                        @csrf
                        <input type="hidden" name="part_id" value="{{ $part->id ?? '' }}">

                        <!-- Header (Navy / Dark Blue) -->
                        <div class="modal-header text-white py-3" style="background-color: #0d2342;">
                            <h5 class="modal-title fw-bold fs-5" id="importPartCustomModalLabel">
                                <i class="fa fa-file-excel me-2"></i>Import Part Custom
                            </h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>

                        <!-- Body -->
                        <div class="modal-body p-4">
                            <!-- Drop Zone / File Input Box -->
                            <div class="drop-zone mb-3 p-4 border border-2 border-dashed rounded-3 text-center bg-light" id="drop-zone-part-custom">
                                <p class="fs-5 fw-bold text-dark mb-1">Pilih File Excel untuk Diimport</p>
                                <p class="text-muted small mb-3">Format file yang didukung: .xlsx, .xls, .csv (Maksimal 2MB)</p>
                                <div class="d-flex align-items-center justify-content-center gap-3">
                                    <label for="import-part-custom-file" class="btn btn-primary px-4 py-2 rounded-3 mb-0 style-btn-browse cursor-pointer">
                                        <i class="fa fa-folder-open me-1"></i> Browse File...
                                    </label>
                                    <input type="file" id="import-part-custom-file" name="file" accept=".xlsx,.xls,.csv" class="d-none">
                                    <span id="part-custom-file-name-display" class="text-secondary fw-medium">Tidak ada file dipilih.</span>
                                </div>
                            </div>

                            <!-- Action Buttons -->
                            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
                                <a href="{{ asset('example/contoh-import-part-custom.xlsx') }}"
                                id="btn-download-template-custom"
                                class="btn btn-outline-success btn-sm px-3 flex-shrink-0"
                                download="Contoh_Import_Part_Custom.xlsx">
                                    <i class="fa fa-download me-1"></i> Download Template Excel
                                </a>
                                <button type="button" id="btn-empty-preview-custom" class="btn btn-outline-danger btn-sm px-3 flex-shrink-0">
                                    <i class="fa fa-trash me-1"></i> Kosongkan Preview
                                </button>
                            </div>

                            <!-- Alert & Summary -->
                            <div id="import-part-custom-error" class="alert alert-danger d-none shadow-sm rounded-3 small" role="alert"></div>
                            <div id="import-part-custom-summary" class="fw-bold text-secondary mb-2 px-1 small"></div>

                            <!-- Table Preview Data -->
                            <div class="table-responsive rounded-3 border shadow-sm style-table-container">
                                <table class="table table-bordered table-striped table-hover align-middle mb-0" style="font-size: 0.85rem;">
                                    <thead class="table-dark sticky-top">
                                        <tr class="text-center align-middle">
                                            <th>No</th>
                                            <th>Tgl Berlaku</th>
                                            <th>No. WS</th>
                                            <th>Buyer</th>
                                            <th>Style</th>
                                            <th>Color</th>
                                            <th>Panel</th>
                                            <th>Part</th>
                                            <th>Original Status</th>
                                            <th>Custom Status</th>
                                        </tr>
                                    </thead>
                                    <tbody id="import-part-custom-preview" class="bg-white">
                                        <tr>
                                            <td colspan="10" class="text-center text-muted py-4">
                                                Silakan pilih file Excel di atas untuk menampilkan preview data.
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Footer (Batal & Simpan) -->
                        <div class="modal-footer bg-light border-top py-3 px-4">
                            <div class="d-flex w-100 justify-content-end align-items-center gap-2">
                                <button type="button" class="btn btn-secondary px-4 fw-medium btn-sm" data-bs-dismiss="modal" id="btn-batal-custom">
                                    <i class="fa fa-times me-1"></i> Batal
                                </button>
                                <button type="submit" class="btn btn-success px-4 fw-medium btn-sm" id="btn-simpan-custom" disabled>
                                    <i class="fa fa-save me-1"></i> Simpan Data (<span id="count-simpan-custom">0</span>)
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endrole

    {{-- FORM --}}
    <div class="row mb-3">
        <div class="col-12 mb-3">
            <div class="card collapsed-card card-primary h-100">
                <div class="card-header">
                    <h5 class="card-title fw-bold">
                        <i class="fa-regular fa-hourglass-half"></i> Form Cut Pending :
                    </h5>
                    <div class='card-tools'>
                        <button type='button' class='btn btn-tool' data-card-widget='collapse'><i class='fas fa-plus'></i></button>
                    </div>
                </div>
                <div class="card-body">
                    {{-- <div class="alert alert-info alert-dismissible fade show" role="alert">
                        <h5 class="mb-1">Harap cek kembali data <strong>Form</strong> jika <strong>Form</strong> tidak muncul.</h5>
                        <hr>
                        <p>Mungkin <a href="{{ route('marker-panel') }}"><strong>Panel Marker</strong></a> dari <strong>Form</strong> yang tidak muncul tersebut tidak sesuai dengan <strong>Panel</strong> dari <strong>Part</strong> yang telah dibuat. Jika kesulitan bisa hubungi IT.</p>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close" onclick="updatePartFormInfoReaded()"></button>
                    </div> --}}
                    {{-- <div class="d-flex gap-3">
                        <div class="mb-3">
                            <label><small><b>Tgl Awal</b></small></label>
                            <input type="date" class="form-control form-control-sm w-auto" id="tgl_awal" name="tgl_awal" value="{{ date('Y-m-d') }}">
                        </div>
                        <div class="mb-3">
                            <label><small><b>Tgl Akhir</b></small></label>
                            <input type="date" class="form-control form-control-sm w-auto" id="tgl_akhir" name="tgl_akhir" value="{{ date('Y-m-d') }}">
                        </div>
                    </div> --}}
                    <div class="row justify-content-between mb-3 align-items-center">
                        <div class="col-6">
                            <p class="mb-0">Form yang dipilih : <span class="fw-bold" id="selected-row-count-2">0</span></p>
                        </div>
                        <div class="col-6">
                            <button class="btn btn-success btn-sm float-end fw-bold" onclick="addToPartForm(this)">
                                <i class="fa fa-arrow-right fa-sm"></i> FORM IN
                            </button>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table id="datatable-select" class="table table-bordered table w-100">
                            <thead>
                                <tr>
                                    <th>Tgl Spreading</th>
                                    <th>No. Form</th>
                                    <th>No. Meja</th>
                                    <th>No. Cut</th>
                                    <th>Style</th>
                                    <th>Color</th>
                                    <th>Panel</th>
                                    <th>Qty Ply</th>
                                    <th>Size Ratio</th>
                                    <th>Marker</th>
                                    <th>WS</th>
                                    <th>Type</th>
                                </tr>
                            </thead>
                            <tbody>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 mb-3">
            <div class="card collapsed-card card-success h-100">
                <div class="card-header">
                    <h5 class="card-title mb-0 fw-bold" style="padding-bottom: 2px">
                        <i class="fa fa-check"></i> Form Cut In :
                    </h5>
                    <div class='card-tools'>
                        <button type='button' class='btn btn-tool' data-card-widget='collapse'><i class='fas fa-plus'></i></button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row justify-content-between align-items-center mb-3">
                        <div class="col-6">
                            <p class="mb-0">Form yang dipilih : <span class="fw-bold" id="selected-row-count-1">0</span></p>
                        </div>
                        <div class="col-6">
                            <button class="btn btn-primary btn-sm float-end fw-bold" onclick="removePartForm()">
                                <i class="fa fa-arrow-left fa-sm"></i> FORM OUT
                            </button>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table id="datatable-selected" class="table table-bordered table w-100">
                            <thead>
                                <tr>
                                    <th>Tgl Spreading</th>
                                    <th>No. Form</th>
                                    <th>No. Meja</th>
                                    <th>No. Cut</th>
                                    <th>Style</th>
                                    <th>Color</th>
                                    <th>Panel</th>
                                    <th>Qty Ply</th>
                                    <th>Size Ratio</th>
                                    <th>Marker</th>
                                    <th>WS</th>
                                    <th>Type</th>
                                </tr>
                            </thead>
                            <tbody>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('custom-script')
    <!-- DataTables  & Plugins -->
    <script src="{{ asset('plugins/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables-responsive/js/dataTables.responsive.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables-responsive/js/responsive.bootstrap4.min.js') }}"></script>
    <!-- Select2 -->
    <script src="{{ asset('plugins/select2/js/select2.full.min.js') }}"></script>
    <!-- Page specific script -->
    <script>
        // Render kolom Proses di datatable: string "A // B // C" jadi list bernomor sesuai urutan.
        // Untuk sorting/pencarian (type selain 'display') tetap pakai string aslinya.
        function renderProsesList(data, type) {
            if (type !== 'display' || !data) {
                return data ?? '';
            }

            const items = String(data).split('//').map(function (text) {
                return text.trim();
            }).filter(function (text) {
                return text !== '';
            });

            // Hanya satu proses: tampilkan apa adanya tanpa list
            if (items.length <= 1) {
                return $('<div>').text(items[0] ?? '').html();
            }

            let html = '<ol class="mb-0 ps-3">';
            items.forEach(function (text) {
                html += '<li>' + $('<div>').text(text).html() + '</li>'; // escape teks
            });
            html += '</ol>';

            return html;
        }

        $(document).ready(function() {
            // Variable global penyimpan data preview
            let previewDataImport = [];

            // Elemen DOM & Drop Zone
            const $fileInput =$('#import-part-custom-file');
            const $fileNameDisplay =$('#part-custom-file-name-display');
            const dropZone = document.getElementById('drop-zone-part-custom');

            // 1. Event Browse File Input
            $fileInput.on('change', function () {
                if (this.files && this.files.length > 0) {
                    let file = this.files[0];
                    $fileNameDisplay.text(file.name).addClass('text-dark fw-semibold');
                    uploadAndPreviewFile(file);
                }
            });

            // 2. Event Drag and Drop Zone
            if (dropZone) {
                ['dragenter', 'dragover'].forEach(eventName => {
                    dropZone.addEventListener(eventName, (e) => {
                        e.preventDefault();
                        e.stopPropagation();
                        $(dropZone).addClass('drag-over');
                    }, false);
                });

                ['dragleave', 'drop'].forEach(eventName => {
                    dropZone.addEventListener(eventName, (e) => {
                        e.preventDefault();
                        e.stopPropagation();
                        $(dropZone).removeClass('drag-over');
                    }, false);
                });

                dropZone.addEventListener('drop', (e) => {
                    let dt = e.dataTransfer;
                    let files = dt.files;

                    if (files.length > 0) {
                        $fileInput[0].files = files;
                        $fileNameDisplay.text(files[0].name).addClass('text-dark fw-semibold');
                        uploadAndPreviewFile(files[0]);
                    }
                });
            }

            // 3. Fungsi Upload & Read Preview Excel via AJAX
            function uploadAndPreviewFile(file) {
                let formData = new FormData();
                formData.append('file', file);
                formData.append('_token', '{{ csrf_token() }}');

                let tbody = $('#import-part-custom-preview');
                let errorBox = $('#import-part-custom-error');
                let summaryBox = $('#import-part-custom-summary');
                let btnSimpan = $('#btn-simpan-custom');

                // Loading state
                errorBox.addClass('d-none').html('');
                summaryBox.html('<i class="fa fa-spinner fa-spin me-1"></i> Membaca file Excel...');
                btnSimpan.prop('disabled', true);
                $('#count-simpan-custom').text('0');

                tbody.html(`
                    <tr>
                        <td colspan="10" class="text-center text-muted py-4">
                            <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                            Memproses & Membaca Data...
                        </td>
                    </tr>
                `);

                $.ajax({
                    url: "{{ route('preview-import-part-custom') }}",
                    type: "POST",
                    data: formData,
                    contentType: false,
                    processData: false,
                    success: function (response) {
                        let html = '';
                        previewDataImport = response.data || [];

                        if (previewDataImport.length > 0) {
                            $.each(previewDataImport, function (index, item) {
                                html += `
                                    <tr>
                                        <td class="text-center fw-bold">${item.row}</td>
                                        <td class="text-center text-nowrap">${item.tanggal_berlaku ?? '-'}</td>
                                        <td class="text-center">${item.ws}</td>
                                        <td>${item.buyer}</td>
                                        <td>${item.style}</td>
                                        <td class="text-center">${item.color}</td>
                                        <td class="text-center">${item.panel}</td>
                                        <td>${item.part}</td>
                                        <td class="text-center">
                                            <span class="badge bg-secondary">${item.part_status || '-'}</span>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-primary">${item.set_part_status}</span>
                                        </td>
                                    </tr>
                                `;
                            });

                            tbody.html(html);
                            summaryBox.html(`<i class="fa fa-check-circle text-success me-1"></i> Total data valid siap diimport: <b>${response.total_data}</b> baris.`);
                            btnSimpan.prop('disabled', false);
                            $('#count-simpan-custom').text(response.total_data);
                        } else {
                            tbody.html(`
                                <tr>
                                    <td colspan="10" class="text-center text-warning py-4">
                                        Tidak ada data valid yang dapat ditampilkan.
                                    </td>
                                </tr>
                            `);
                            summaryBox.html('');
                            btnSimpan.prop('disabled', true);
                            $('#count-simpan-custom').text('0');
                        }

                        // Tampilkan catatan/peringatan per baris jika ada
                        if (response.errors && response.errors.length > 0) {
                            let errHtml = '<b>Peringatan / Catatan Baris Excel:</b><ul class="mb-0 mt-1 ps-3">';
                            $.each(response.errors, function (i, err) {
                                errHtml += `<li>${err}</li>`;
                            });
                            errHtml += '</ul>';
                            errorBox.removeClass('d-none').html(errHtml);
                        }
                    },
                    error: function (xhr) {
                        let res = xhr.responseJSON;
                        let message = res && res.message ? res.message : 'Gagal memproses file Excel.';

                        tbody.html(`
                            <tr>
                                <td colspan="10" class="text-center text-danger py-4">
                                    Gagal memuat preview data.
                                </td>
                            </tr>
                        `);
                        summaryBox.html('');
                        errorBox.removeClass('d-none').html(message);
                        btnSimpan.prop('disabled', true);
                        $('#count-simpan-custom').text('0');
                    }
                });
            }

            // 4. Tombol Kosongkan Preview
            $('#btn-empty-preview-custom').on('click', function () {
                $fileInput.val('');
                $fileNameDisplay.text('Tidak ada file dipilih.').removeClass('text-dark fw-semibold');$('#import-part-custom-error').addClass('d-none').html('');
                $('#import-part-custom-summary').html('');
                $('#btn-simpan-custom').prop('disabled', true);
                $('#count-simpan-custom').text('0');
                previewDataImport = [];

                $('#import-part-custom-preview').html(`
                    <tr>
                        <td colspan="10" class="text-center text-muted py-4">
                            Silakan pilih file Excel di atas untuk menampilkan preview data.
                        </td>
                    </tr>
                `);
            });

            // 5. Submit Form Simpan Data ke Database
            $('#importPartCustomForm').on('submit', function (e) {
                e.preventDefault();

                if (previewDataImport.length === 0) {
                    Swal.fire('Peringatan', 'Tidak ada data preview yang siap disimpan.', 'warning');
                    return;
                }

                let submitBtn = $('#btn-simpan-custom');
                submitBtn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin me-1"></i> Menyimpan...');

                $.ajax({
                    url: "{{ route('store-part-custom-import') }}",
                    type: "POST",
                    data: {
                        _token: '{{ csrf_token() }}',
                        data: previewDataImport
                    },
                    success: function (response) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil!',
                            text: response.message || 'Data Custom Part berhasil disimpan.',
                            timer: 2000,
                            showConfirmButton: false
                        });

                        $('#importPartCustomModal').modal('hide');
                        $('#btn-empty-preview-custom').click();

                        if (typeof $('#datatable-part-custom').DataTable === 'function') {
                            $('#datatable-part-custom').DataTable().ajax.reload();
                        }
                    },
                    error: function (xhr) {
                        let res = xhr.responseJSON;
                        Swal.fire('Gagal!', res && res.message ? res.message : 'Terjadi kesalahan saat menyimpan data.', 'error');
                    },
                    complete: function () {
                        submitBtn.prop('disabled', false).html('<i class="fa fa-save me-1"></i> Simpan Data (' + previewDataImport.length + ')');
                    }
                });
            });

        });

        //Initialize Select2 Elements
        $('.select2').select2()

        //Initialize Select2 Elements
        $('.select2bs4').select2({
            theme: 'bootstrap4'
        })

        $('.select2bs4sm').select2({
            theme: 'bootstrap4',
            containerCssClass: 'form-control-sm'
        })

        //Initialize Select2 Edit Elements
        $('.select2bs4edit').select2({
            theme: 'bootstrap4',
            dropdownParent: $('#editPartSecondaryModal')
        })

        $('.select2bs4editcom').select2({
            theme: 'bootstrap4',
            dropdownParent: $('#editPartSecondaryComplementModal')
        })

        $('.select2bs4editpartcustom').select2({
            theme: 'bootstrap4',
            dropdownParent: $('#editPartCustomModal')
        })

        cleardata();
        dataTableReload();
        dataTableComplementReload();

        function cleardata() {
            $("#cboproses").val('').trigger('change');
            $("#cbotuj").val('').trigger('change');
            $("#txtpart").val('').trigger('change');
            $("#txtcons").val('').trigger('change');
            $("#txtconsunit").val('METER').trigger('change');
        }

        async function getproses(element, basedOn) {
            let cbotuj = basedOn ? basedOn.value : document.form.cbotuj.value;
            let html = $.ajax({
                type: "GET",
                url: '{{ route('get_proses') }}',
                data: {
                    cbotuj: cbotuj
                },
                async: false
            }).responseText;

            if (html != "") {
                if (element) {
                    element.innerHTML = html;
                    console.log(element.innerHTML, html);
                } else {
                    $("#cboproses").html(html);
                }
            }
        };

        function dataTableReload() {
            let datatable = $("#datatable_list_part").DataTable({
                ordering: false,
                processing: true,
                serverSide: true,
                paging: false,
                destroy: true,
                ajax: {
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    url: '{{ route('datatable_list_part') }}',
                    dataType: 'json',
                    dataSrc: 'data',
                    data: function(d) {
                        d.id = $('#id').val();
                    },
                },
                columns: [
                    {
                        data: 'id',
                    },
                    {
                        data: 'nama_part',
                    },
                    {
                        data: 'cons',
                    },
                    {
                        data: 'unit',
                    },
                    {
                        data: 'tujuan',
                    },
                    {
                        data: 'proses',
                        render: renderProsesList,
                    },
                    {
                        data: 'part_status',
                    },
                    {
                        data: 'item',
                    },
                    {
                        data: 'notes',
                    },
                    {
                        data: 'status',
                    },
                ],
                columnDefs: [
                    {
                        targets: [0],
                        className: "text-center",
                        render: (data, type, row, meta) => {
                            let disableDelete = (row.total_stocker > 0 ? 'disabled' : '');
                            return `
                                <button class='btn btn-primary btn-sm mb-1' onclick='editData(`+JSON.stringify(row)+`, "editPartSecondaryModal")'>
                                    <i class='fa fa-edit'></i>
                                </button>
                                <button class='btn btn-danger btn-sm mb-1' data='`+JSON.stringify(row)+`' data-url='{{ route('destroy-part-detail') }}/`+row['id']+`' onclick='deleteData(this, "delete", "Menghapus Part Detail ini akan <br> <b>menghapus stocker terkait beserta transaksinya</b>")' {{ Auth::user()->roles->whereIn("nama_role", ["admin", "superadmin"])->count() > 0 ? '' : '`+(disableDelete)+`'}}>
                                    <i class='fa fa-trash'></i>
                                </button>
                                `+ (
                                    row['status'] == 'inactive' ?
                                    `
                                        <button class='btn btn-info btn-sm mb-1' data='`+JSON.stringify(row)+`' data-url='{{ route('uncancel-part-detail') }}/`+row['id']+`' onclick='restoreData(this, "cancel", "Part ini akan muncul lagi")' {{ Auth::user()->roles->whereIn("nama_role", ["admin", "superadmin"])->count() > 0 ? '' : '`+(disableDelete)+`'}}>
                                            <i class='fa fa-check'></i>
                                        </button>
                                    `
                                    :
                                    `
                                        <button class='btn btn-warning btn-sm mb-1' data='`+JSON.stringify(row)+`' data-url='{{ route('cancel-part-detail') }}/`+row['id']+`' onclick='cancelPartDetail(this)' {{ Auth::user()->roles->whereIn("nama_role", ["admin", "superadmin"])->count() > 0 ? '' : '`+(disableDelete)+`'}}>
                                            <i class='fa fa-ban'></i>
                                        </button>
                                    `
                                ) +`
                            `;
                        }
                    },
                    {
                        targets: [6],
                        render: (data, type, row, meta) => {
                            return data ? data.toUpperCase() : '-';
                        }
                    }
                ]
            });
        }

        function simpan_data() {
            let id = document.getElementById("id").value;
            // let cbotuj = document.getElementById('cbotuj') ? document.getElementById('cbotuj').value : '';
            // let cboproses = document.getElementById('cboproses') ? document.getElementById('cboproses').value : '';
            let txtpart = document.getElementById('txtpart') ? document.getElementById('txtpart').value : '';
            let txtcons = document.getElementById('txtcons') ? document.getElementById('txtcons').value : '';
            let txtconsunit = document.getElementById('txtconsunit') ? document.getElementById('txtconsunit').value : '';
            // New
            let tujuan = document.getElementById('tujuan') ? document.getElementById('tujuan').value : '';
            let urutan = document.getElementById('urutan') ? document.getElementById('urutan').value : '';
            let notes = document.getElementById('notes') ? document.getElementById('notes').value : '';

            // Loading
            document.getElementById("loading").classList.remove("d-none");

            $.ajax({
                type: "post",
                url: '{{ route('store_part_secondary') }}',
                data: {
                    id: id,
                    txtpart: txtpart,
                    txtcons: txtcons,
                    txtconsunit: txtconsunit,
                    tujuan: tujuan,
                    urutan: urutan,
                    notes: notes
                },
                success: function(response) {
                    console.log(response);
                    document.getElementById("loading").classList.add("d-none");

                    if(response.status == 400){
                        iziToast.warning({
                            message: response.message,
                            position: 'topCenter'
                        });
                    }else{
                        if (response.icon == 'salah') {
                            iziToast.warning({
                                message: response.msg,
                                position: 'topCenter'
                            });
                        } else {
                            iziToast.success({
                                message: response.msg,
                                position: 'topCenter'
                            });

                            dataTableReload();
                            dataTableComplementReload();
                            cleardata();
                        }
                    }
                },
                error: function(request, status, error) {
                    document.getElementById("loading").classList.add("d-none");

                    alert(request.responseText);
                },
            });
        };

        function simpan_data_com() {
            let id = document.getElementById("id").value;
            let txtpart = document.getElementById('com_txtpart') ? document.getElementById('com_txtpart').value : '';
            let txtcons = document.getElementById('com_txtcons') ? document.getElementById('com_txtcons').value : '';
            let txtconsunit = document.getElementById('com_txtpart') ? document.getElementById('com_txtpart').value : '';
            // New
            let partSource = document.getElementById('com_from_part_id') ? document.getElementById('com_from_part_id').value : '';
            // let cboproses = document.getElementById('cboproses') ? document.getElementById('cboproses').value : '';

            // Loading
            document.getElementById("loading").classList.remove("d-none");

            $.ajax({
                type: "post",
                url: '{{ route('store_part_secondary') }}',
                data: {
                    id: id,
                    txtpart: txtpart,
                    txtcons: txtcons,
                    txtconsunit: txtconsunit,
                    partSource: partSource,
                    is_complement: 1
                },
                success: function(response) {
                    document.getElementById("loading").classList.add("d-none");

                    if(response.status == 400){
                        iziToast.warning({
                            message: response.message,
                            position: 'topCenter'
                        });
                    }else{
                        if (response.icon == 'salah') {
                            iziToast.warning({
                                message: response.msg,
                                position: 'topCenter'
                            });
                        } else {
                            iziToast.success({
                                message: response.msg,
                                position: 'topCenter'
                            });

                            dataTableReload();
                            dataTableComplementReload();
                            cleardata();
                        }
                    }
                },
                error: function(request, status, error) {
                    document.getElementById("loading").classList.add("d-none");

                    alert(request.responseText);
                },
            });
        };

        function update_data() {
            let id = document.getElementById("id").value;
            let cbotuj = document.getElementById('cbotuj') ? document.getElementById('cbotuj').value : '';
            let txtpart = document.getElementById('txtpart') ? document.getElementById('txtpart').value : '';
            let txtcons = document.getElementById('txtcons') ? document.getElementById('txtcons').value : '';
            let txtconsunit = document.getElementById('txtconsunit') ? document.getElementById('txtconsunit').value : '';
            // New
            let tujuan = document.getElementById('tujuan') ? document.getElementById('tujuan').value : '';
            let urutan = document.getElementById('urutan') ? document.getElementById('urutan').value : '';
            // let cboproses = document.getElementById('cboproses') ? document.getElementById('cboproses').value : '';

            // Loading
            document.getElementById("loading").classList.remove("d-none");

            $.ajax({
                type: "post",
                url: '{{ route('store_part_secondary') }}',
                data: {
                    id: id,
                    cbotuj: cbotuj,
                    txtpart: txtpart,
                    txtcons: txtcons,
                    txtconsunit: txtconsunit,
                    tujuan: tujuan,
                    urutan: urutan
                },
                success: function(response) {
                    document.getElementById("loading").classList.add("d-none");

                    if (response.icon == 'salah') {
                        iziToast.warning({
                            message: response.msg,
                            position: 'topCenter'
                        });
                    } else {
                        iziToast.success({
                            message: response.msg,
                            position: 'topCenter'
                        });
                    }
                    dataTableReload();
                    dataTableComplementReload();
                    cleardata();
                },
                error: function(request, status, error) {
                    document.getElementById("loading").classList.add("d-none");

                    alert(request.responseText);
                },
            });
        };

        function dataTableComplementReload() {
            let datatable = $("#datatable_list_part_complement").DataTable({
                ordering: false,
                processing: true,
                serverSide: true,
                paging: false,
                destroy: true,
                ajax: {
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    url: '{{ route('datatable_list_part_complement') }}',
                    dataType: 'json',
                    dataSrc: 'data',
                    data: function(d) {
                        d.id = $('#id').val();
                    },
                },
                columns: [
                    {
                        data: 'com_id',
                    },
                    {
                        data: 'com_nama_part',
                    },
                    {
                        data: 'com_cons',
                    },
                    {
                        data: 'com_unit',
                    },
                    {
                        data: 'com_tujuan',
                    },
                    {
                        data: 'com_proses',
                        render: renderProsesList,
                    },
                    {
                        data: 'com_part_status',
                    },
                    {
                        data: 'com_from_panel',
                    },
                    {
                        data: 'com_from_part',
                    },
                    {
                        data: 'com_item',
                    },
                    {
                        data: 'status',
                    },
                ],
                columnDefs: [
                    {
                        targets: [0],
                        className: "text-center",
                        render: (data, type, row, meta) => {
                            let disableDelete = (row.total_stocker > 0 ? 'disabled' : '');
                            return `
                                <button class='btn btn-primary btn-sm mb-1' onclick='editData(`+JSON.stringify(row)+`, "editPartSecondaryComplementModal")'>
                                    <i class='fa fa-edit'></i>
                                </button>
                                <button class='btn btn-danger btn-sm mb-1' id="delete-complement" data='`+JSON.stringify(row)+`' data-url='{{ route('destroy-part-detail') }}/`+row['com_id']+`' onclick='deleteData(this, "delete", "Menghapus Part Detail ini akan <br> <b>menghapus stocker terkait beserta transaksinya</b>")' {{ Auth::user()->roles->whereIn("nama_role", ["admin", "superadmin"])->count() > 0 ? '' : '`+(disableDelete)+`'}}>
                                    <i class='fa fa-trash'></i>
                                </button>
                                `+ (
                                    row['status'] == 'inactive' ?
                                    `
                                        <button class='btn btn-info btn-sm mb-1' data='`+JSON.stringify(row)+`' data-url='{{ route('uncancel-part-detail') }}/`+row['com_id']+`' onclick='restoreData(this, "cancel", "Kedepannya part ini akan muncul lagi")' {{ Auth::user()->roles->whereIn("nama_role", ["admin", "superadmin"])->count() > 0 ? '' : '`+(disableDelete)+`'}}>
                                            <i class='fa fa-check'></i>
                                        </button>
                                    `
                                    :
                                    `
                                        <button class='btn btn-warning btn-sm mb-1' data='`+JSON.stringify(row)+`' data-url='{{ route('cancel-part-detail') }}/`+row['com_id']+`' onclick='cancelPartDetail(this)' {{ Auth::user()->roles->whereIn("nama_role", ["admin", "superadmin"])->count() > 0 ? '' : '`+(disableDelete)+`'}}>
                                            <i class='fa fa-ban'></i>
                                        </button>
                                    `
                                ) +`
                            `;
                        }
                    },
                    {
                        targets: [4, 6],
                        render: (data, type, row, meta) => {
                            return data ? data.toUpperCase() : '-';
                        }
                    },
                    {
                        targets: [7],
                        render: (data, type, row, meta) => {
                            return `<a href='{{ route('manage-part-secondary') }}/`+row.com_from_part_id+`' target='_blank' class='text-decoration-underline'>`+data+`</a>`;
                        }
                    }
                ]
            });
        }

        function simpan_data_complement() {
            let id = document.getElementById("id").value;
            let cbotuj = document.getElementById('cbotuj') ? document.getElementById('cbotuj').value : '';
            let txtpart = document.getElementById('txtpart') ? document.getElementById('txtpart').value : '';
            let txtcons = document.getElementById('txtcons') ? document.getElementById('txtcons').value : '';
            let txtconsunit = document.getElementById('txtconsunit') ? document.getElementById('txtconsunit').value : '';
            // New
            let tujuan = document.getElementById('tujuan') ? document.getElementById('tujuan').value : '';
            let urutan = document.getElementById('urutan') ? document.getElementById('urutan').value : '';
            // let cboproses = document.getElementById('cboproses') ? document.getElementById('cboproses').value : '';

            // Loading
            document.getElementById("loading").classList.remove("d-none");

            $.ajax({
                type: "post",
                url: '{{ route('store_part_secondary') }}',
                data: {
                    id: id,
                    cbotuj: cbotuj,
                    txtpart: txtpart,
                    txtcons: txtcons,
                    txtconsunit: txtconsunit,
                    tujuan: tujuan,
                    urutan: urutan
                },
                success: function(response) {
                    document.getElementById("loading").classList.add("d-none");


                    if (response.icon == 'salah') {
                        iziToast.warning({
                            message: response.msg,
                            position: 'topCenter'
                        });
                    } else {
                        iziToast.success({
                            message: response.msg,
                            position: 'topCenter'
                        });
                    }
                    dataTableReload();
                    cleardata();
                },
                error: function(request, status, error) {
                    document.getElementById("loading").classList.add("d-none");

                    alert(request.responseText);
                },
            });
        };
    </script>

    {{-- FORM --}}
    <script>
        var id = document.getElementById("id").value;
        var ws = document.getElementById("ws").value;
        var panel = document.getElementById("panel").value;

        //Form Part Datatable
        let datatableSelected = $("#datatable-selected").DataTable({
            ordering: false,
            processing: true,
            serverSide: true,
            paging: false,
            ajax: {
                url: '{{ route('manage-part-form') }}/'+id,
                data: function(d) {
                    d.act_costing_ws = $('#ws').val();
                    d.panel = $('#panel').val();
                },
            },
            columns: [
                {
                    data: 'tgl_mulai_form'
                },
                {
                    data: 'no_form'
                },
                {
                    data: 'nama_meja'
                },
                {
                    data: 'no_cut'
                },
                {
                    data: 'style'
                },
                {
                    data: 'color'
                },
                {
                    data: 'panel'
                },
                {
                    data: 'qty_ply'
                },
                {
                    data: 'marker_details',
                    searchable: false
                },
                {
                    data: 'id_marker'
                },
                {
                    data: 'act_costing_ws'
                },
                {
                    data: 'type'
                },
            ],
            columnDefs: [
                {
                    targets: [2],
                    render: (data, type, row, meta) => {
                        if (data) {
                            if (row.type == 'PIECE') {
                                return `
                                    <a href='{{ route('process-cutting-piece') }}/ `+row.id+`' target='_blank'>`+data+`</a>
                                `;
                            }
                        }

                        return data ? data : '-';
                    }
                },
                {
                    targets: [2],
                    render: (data, type, row, meta) => {
                        let color = "";

                        if (row.status == 'SELESAI PENGERJAAN') {
                            color = '#087521';
                        } else if (row.status == 'PENGERJAAN FORM CUTTING') {
                            color = '#2243d6';
                        } else if (row.status == 'PENGERJAAN FORM CUTTING DETAIL') {
                            color = '#2243d6';
                        } else if (row.status == 'PENGERJAAN FORM CUTTING SPREAD') {
                            color = '#2243d6';
                        }

                        return data ? "<span style='color: " + color + "' >" + data.toUpperCase() + "</span>" : "<span style=' color: " + color + "'>-</span>"
                    }
                },
                {
                    targets: [9],
                    render: (data, type, row, meta) => {
                        if (data) {
                            return `
                                <a href='{{ route('edit-marker') }}/ `+row.marker_id+`' target='_blank'>`+data+`</a>
                            `;
                        }

                        return data ? data : '-';
                    }
                },
                {
                    targets: '_all',
                    className: 'text-nowrap',
                    render: (data, type, row, meta) => {
                        let color = "";

                        if (row.status == 'SELESAI PENGERJAAN') {
                            color = '#087521';
                        } else if (row.status == 'PENGERJAAN FORM CUTTING') {
                            color = '#2243d6';
                        } else if (row.status == 'PENGERJAAN FORM CUTTING DETAIL') {
                            color = '#2243d6';
                        } else if (row.status == 'PENGERJAAN FORM CUTTING SPREAD') {
                            color = '#2243d6';
                        }

                        return data ? "<span style='color: " + color + "' >" + data + "</span>" : "<span style=' color: " + color + "'>-</span>"
                    }
                }
            ]
        });

        // Datatable row selection
        datatableSelected.on('click', 'tbody tr', function(e) {
            e.currentTarget.classList.toggle('selected');
            document.getElementById('selected-row-count-1').innerText = $('#datatable-selected').DataTable().rows('.selected').data().length;
        });

        $('#datatable-selected thead tr').clone(true).appendTo('#datatable-selected thead');
        $('#datatable-selected thead tr:eq(1) th').each(function(i) {
            if (i == 0 || i == 1 || i == 2 || i == 3 || i == 4 || i == 5 || i == 6 || i == 7 || i == 9 || i == 10) {
                var title = $(this).text();
                $(this).html('<input type="text" class="form-control form-control-sm" />');

                $('input', this).on('keyup change', function() {
                    if (datatableSelected.column(i).search() !== this.value) {
                        datatableSelected
                            .column(i)
                            .search(this.value)
                            .draw();
                    }
                });
            } else {
                $(this).empty();
            }
        });

        function addToPartForm(element) {
            element.setAttribute('disabled', true);

            let selectedForm = $('#datatable-select').DataTable().rows('.selected').data();
            let partForms = [];
            for (let key in selectedForm) {
                if (!isNaN(key)) {
                    partForms.push({
                        form_id: selectedForm[key]['id'],
                        no_form: selectedForm[key]['no_form'],
                        type: selectedForm[key]['type']
                    });
                }
            }

            if (partForms.length > 0) {
                $.ajax({
                    type: "POST",
                    url: '{!! route('store-part-form') !!}',
                    data: {
                        part_id: id,
                        partForms: partForms
                    },
                    success: function(res) {
                        element.removeAttribute('disabled');

                        if (res.status == 200) {
                            iziToast.success({
                                title: 'Success',
                                message: res.message,
                                position: 'topCenter'
                            });
                        } else {
                            iziToast.error({
                                title: 'Error',
                                message: res.message,
                                position: 'topCenter'
                            });
                        }

                        if (res.table != '') {
                            $('#' + res.table).DataTable().ajax.reload(() => {
                                document.getElementById('selected-row-count-2').innerText = $('#' + res.table).DataTable().rows('.selected').data().length;
                            });

                            $('#datatable-select').DataTable().ajax.reload(() => {
                                document.getElementById('selected-row-count-1').innerText = $('#datatable-select').DataTable().rows('.selected').data().length;
                            });
                        }

                        if (res.additional) {
                            let message = "";

                            if (res.additional['success'].length > 0) {
                                res.additional['success'].forEach(element => {
                                    message += element['no_form'] + " - Berhasil <br>";
                                });
                            }

                            if (res.additional['fail'].length > 0) {
                                res.additional['fail'].forEach(element => {
                                    message += element['no_form'] + " - Gagal <br>";
                                });
                            }

                            if (res.additional['exist'].length > 0) {
                                res.additional['exist'].forEach(element => {
                                    message += element['no_form'] + " - Sudah Ada <br>";
                                });
                            }

                            if ((res.additional['success'].length + res.additional['fail'].length + res.additional['exist'].length) > 0) {
                                Swal.fire({
                                    icon: 'info',
                                    title: 'Hasil Transfer',
                                    html: message,
                                    showCancelButton: false,
                                    showConfirmButton: true,
                                    confirmButtonText: 'Oke',
                                });
                            }
                        }
                    },
                    error: function(jqXHR) {
                        element.removeAttribute('disabled');

                        let res = jqXHR.responseJSON;
                        let message = '';

                        for (let key in res.errors) {
                            message = res.errors[key];
                        }

                        iziToast.error({
                            title: 'Error',
                            message: 'Terjadi kesalahan. ' + message,
                            position: 'topCenter'
                        });
                    }
                })
            } else {
                element.removeAttribute('disabled');

                Swal.fire({
                    icon: 'error',
                    title: 'Gagal',
                    html: "Harap pilih form cut yang ingin ditambahkan",
                    showCancelButton: false,
                    showConfirmButton: true,
                    confirmButtonText: 'Oke',
                });
            }
        }

        //Form Cut Datatable
        let datatableSelect = $("#datatable-select").DataTable({
            ordering: false,
            processing: true,
            serverSide: true,
            paging: false,
            ajax: {
                url: '{{ route('get-part-form-cut') }}/',
                data: function(d) {
                    d.act_costing_ws = $('#ws').val();
                    d.panel = $('#panel').val();
                },
            },
            columns: [
                {
                    data: 'tgl_mulai_form'
                },
                {
                    data: 'no_form'
                },
                {
                    data: 'nama_meja'
                },
                {
                    data: 'no_cut'
                },
                {
                    data: 'style'
                },
                {
                    data: 'color'
                },
                {
                    data: 'panel'
                },
                {
                    data: 'qty_ply',
                },
                {
                    data: 'marker_details',
                    searchable: false
                },
                {
                    data: 'id_marker'
                },
                {
                    data: 'ws'
                },
                {
                    data: 'type'
                },
            ],
            columnDefs: [
                {
                    targets: "_all",
                    className: "text-nowrap"
                },
                {
                    targets: [1],
                    className: "text-nowrap",
                    render: (data, type, row, meta) => {
                        if (data) {
                            if (row.type == 'PIECE') {
                                return `
                                    <a href='{{ route('process-cutting-piece') }}/ `+row.id+`' target='_blank'>`+data+`</a>
                                `;
                            }
                        }

                        return data ? data : '-';
                    }
                },
                {
                    targets: [2],
                    className: "text-nowrap",
                    render: (data, type, row, meta) => {
                        return data ? data.toUpperCase() : "-";
                    }
                },
                {
                    targets: [9],
                    className: "text-nowrap",
                    render: (data, type, row, meta) => {
                        if (data) {
                            return `
                                <a href='{{ route('edit-marker') }}/ `+row.marker_id+`' target='_blank'>`+data+`</a>
                            `;
                        }

                        return data ? data : '-';
                    }
                },
            ]
        });

        // Datatable row selection
        datatableSelect.on('click', 'tbody tr', function(e) {
            e.currentTarget.classList.toggle('selected');
            document.getElementById('selected-row-count-2').innerText = $('#datatable-select').DataTable().rows('.selected').data().length;
        });

        $('#datatable-select thead tr').clone(true).appendTo('#datatable-select thead');
        $('#datatable-select thead tr:eq(1) th').each(function(i) {
            if (i == 0 || i == 1 || i == 2 || i == 3 || i == 4 || i == 5 || i == 6 || i == 7 || i == 9 || i == 10) {
                var title = $(this).text();
                $(this).html('<input type="text" class="form-control form-control-sm" />');

                $('input', this).on('keyup change', function() {
                    if (datatableSelect.column(i).search() !== this.value) {
                        datatableSelect
                            .column(i)
                            .search(this.value)
                            .draw();
                    }
                });
            } else {
                $(this).empty();
            }
        });

        function removePartForm() {
            let tglPlan = $("#tgl_plan").val();
            let selectedForm = $('#datatable-selected').DataTable().rows('.selected').data();
            let partForms = [];
            for (let key in selectedForm) {
                if (!isNaN(key)) {
                    partForms.push({
                        form_id: selectedForm[key]['id'],
                        no_form: selectedForm[key]['no_form'],
                        type: selectedForm[key]['type']
                    });
                }
            }

            if (partForms.length > 0) {
                Swal.fire({
                    icon: 'info',
                    title: 'Singkirkan Form yang dipilih?',
                    text: 'Yakin akan menyingkirkan form?',
                    showCancelButton: true,
                    showConfirmButton: true,
                    confirmButtonText: 'Singkirkan',
                    confirmButtonColor: "#d33141",
                }).then(async (result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            type: "DELETE",
                            url: '{!! route('destroy-part-form') !!}',
                            data: {
                                part_id: id,
                                partForms: partForms
                            },
                            success: function(res) {
                                if (res.status == 200) {
                                    iziToast.success({
                                        title: 'Success',
                                        message: res.message,
                                        position: 'topCenter'
                                    });
                                } else {
                                    iziToast.error({
                                        title: 'Error',
                                        message: res.message,
                                        position: 'topCenter'
                                    });
                                }

                                if (res.table != '') {
                                    $('#' + res.table).DataTable().ajax.reload(() => {document.getElementById('selected-row-count-2').innerText = $('#' + res.table).DataTable().rows('.selected').data().length;
                                    });

                                    $('#datatable-select').DataTable().ajax.reload(() => {
                                        document.getElementById('selected-row-count-1').innerText = $('#datatable-select').DataTable().rows('.selected').data().length;
                                    });
                                }

                                if (res.additional) {
                                    let message = "";

                                    if (res.additional['success'].length > 0) {
                                        res.additional['success'].forEach(element => {
                                            message += element['no_form'] +
                                                " - Berhasil <br>";
                                        });
                                    }

                                    if (res.additional['fail'].length > 0) {
                                        res.additional['fail'].forEach(element => {
                                            message += element['no_form'] + " - Gagal <br>";
                                        });
                                    }

                                    if (res.additional['success'].length + res.additional['fail'].length > 1) {
                                        Swal.fire({
                                            icon: 'info',
                                            title: 'Form berhasil disingkirkan',
                                            html: message,
                                            showCancelButton: false,
                                            showConfirmButton: true,
                                            confirmButtonText: 'Oke',
                                        });
                                    }
                                }
                            },
                            error: function(jqXHR) {
                                let res = jqXHR.responseJSON;
                                let message = '';

                                for (let key in res.errors) {
                                    message = res.errors[key];
                                }

                                iziToast.error({
                                    title: 'Error',
                                    message: 'Terjadi kesalahan. ' + message,
                                    position: 'topCenter'
                                });
                            }
                        })
                    }
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal',
                    html: "Harap pilih form cut yang akan disingkirkan",
                    showCancelButton: false,
                    showConfirmButton: true,
                    confirmButtonText: 'Oke',
                });
            }
        }

        function orderSecondary(element, prefix = '') {
            console.log(element, prefix, document.getElementById(`${prefix}urutan_show`), `${prefix}urutan_show`);
            const orderShow = document.getElementById(`${prefix}urutan_show`);
            const order = document.getElementById(`${prefix}urutan`);

            if (orderShow && order) {

                // Take list-group-items
                let listGroupItems = orderShow.getElementsByClassName("list-group-item");

                // Remove list-group-items with empty content
                Array.from(listGroupItems).forEach(item => {
                    if (!item.innerHTML.trim()) {
                        item.remove();
                    }
                });

                // remove the default placeholder if it exists
                const placeholder = orderShow.querySelector('li');
                if (placeholder && placeholder.textContent.trim() === '-') {
                    placeholder.remove();
                }

                let currentValues = order.value ? order.value.split(',') : [];

                const selectedValues = Array.from(element.selectedOptions).map(opt => opt.value);
                const selectedTexts = Array.from(element.selectedOptions).map(opt => opt.textContent);

                const newlySelected = selectedValues.filter(v => !currentValues.includes(v));
                const deselected = currentValues.filter(v => !selectedValues.includes(v));

                // Add new selections
                newlySelected.forEach(value => {
                    const optionText = selectedTexts[selectedValues.indexOf(value)];
                    const li = document.createElement('li');
                    li.className = 'list-group-item';
                    li.dataset.value = value;
                    li.textContent = optionText;
                    li.draggable = true;
                    orderShow.appendChild(li);
                    currentValues.push(value);
                });

                // Remove deselected items
                deselected.forEach(value => {
                    currentValues = currentValues.filter(v => v !== value);
                    const liToRemove = orderShow.querySelector(`li[data-value="${value}"]`);
                    if (liToRemove) liToRemove.remove();
                });

                order.value = currentValues.join(',');
                console.log(`Select ${prefix} current values:`, currentValues);
            }
        }

        function orderNonSecondary(element, prefix='') {
            const orderShow = document.getElementById(`${prefix}urutan_show`);
            const order = document.getElementById(`${prefix}urutan`);

            if (order && orderShow) {
                orderShow.innerHTML = '';

                const selectedValue = element.value;

                // Add to list
                const li = document.createElement('li');
                li.className = 'list-group-item';

                if (selectedValue) {
                    // Tampilkan nama proses, value (ID) tetap disimpan di data-value & input urutan
                    li.dataset.value = selectedValue;
                    li.textContent = element.options[element.selectedIndex].textContent.trim();
                    li.draggable = true;
                } else {
                    // Belum pilih proses: placeholder "-" (tidak bernomor, tidak bisa di-drag)
                    li.textContent = '-';
                }

                orderShow.appendChild(li);

                order.value = selectedValue;
                console.log(`Select current values:`, selectedValue);
            }
        }

        function clearSelectOptions(button, prefix = '') {
            // get select, list, hidden input based on index
            const select = document.getElementById(`${prefix}secondaries`);
            const list = document.getElementById(`${prefix}urutan_show`);
            const hidden = document.getElementById(`${prefix}urutan`);

            if (!select || !list || !hidden) return;

            // Deselect all options
            Array.from(select.options).forEach(option => option.selected = false);

            // Clear the list
            list.innerHTML = '';

            // Reset hidden input
            hidden.value = '';

            // Restore placeholder
            const li = document.createElement('li');
            li.className = 'list-group-item';
            li.textContent = '-';
            list.appendChild(li);

            $(`#${prefix}secondaries`).val(null).trigger("change");

            console.log(`Cleared select and list for ${prefix} index`);
        }

        // ============================================================
        // Drag & Drop Urutan Proses
        // ------------------------------------------------------------
        // List urutan: <ul id="urutan_show"> (form tambah) dan <ul id="edit_urutan_show"> (modal edit),
        // berisi <li data-value="...">. Di sebelahnya ada input tersembunyi (urutan / edit_urutan)
        // berisi urutan value dipisah koma -> inilah yang dikirim ke server.
        //
        // Catatan: halaman ini punya ID ganda di modal edit, jadi input & select dicari
        // relatif terhadap list-nya (bukan lewat getElementById) agar tidak salah ambil elemen.
        // ============================================================

        // Baris (li) yang sedang di-drag
        let draggedUrutanItem = null;

        // 1. Mulai drag: catat baris yang di-drag
        document.addEventListener('dragstart', function (event) {
            const item = event.target.closest('[id$="urutan_show"] > li[data-value]');

            if (!item) {
                return;
            }

            draggedUrutanItem = item;
            item.classList.add('dragging');

            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', item.dataset.value); // Firefox butuh ini agar drag jalan
        });

        // 2. Saat melewati baris lain: pindahkan baris yang di-drag ke atas/bawah baris itu
        document.addEventListener('dragover', function (event) {
            if (!draggedUrutanItem) {
                return;
            }

            // Hanya boleh dipindah di dalam list yang sama
            const list = event.target.closest('[id$="urutan_show"]');
            if (!list || list !== draggedUrutanItem.parentElement) {
                return;
            }

            event.preventDefault(); // Tanda bahwa area ini boleh jadi tempat drop

            const targetItem = event.target.closest('li');
            if (!targetItem || targetItem === draggedUrutanItem) {
                return;
            }

            // Kursor di setengah bawah baris target -> taruh sesudahnya, kalau di setengah atas -> sebelumnya
            const box = targetItem.getBoundingClientRect();
            const isBelowMiddle = event.clientY > box.top + (box.height / 2);

            if (isBelowMiddle) {
                targetItem.after(draggedUrutanItem);
            } else {
                targetItem.before(draggedUrutanItem);
            }
        });

        // 3. Drop: cegah browser membuka teks yang di-drop sebagai link/pencarian
        document.addEventListener('drop', function (event) {
            if (draggedUrutanItem) {
                event.preventDefault();
            }
        });

        // 4. Selesai drag: hapus efek visual lalu simpan urutan baru
        document.addEventListener('dragend', function () {
            if (!draggedUrutanItem) {
                return;
            }

            const list = draggedUrutanItem.parentElement;

            draggedUrutanItem.classList.remove('dragging');
            draggedUrutanItem = null;

            saveUrutan(list);
        });

        // Tulis urutan value dari list ke input tersembunyi di sebelahnya
        function saveUrutan(list) {
            const input = list.parentElement.querySelector('input[id$="urutan"]');

            if (!input) {
                return;
            }

            const values = [];
            list.querySelectorAll('li[data-value]').forEach(function (li) {
                values.push(li.dataset.value);
            });

            input.value = values.join(',');

            console.log(input.id + ' sekarang:', input.value);

            syncSecondaryOptionOrder(list, values);
        }

        // Samakan urutan pilihan (chip) di select Proses dengan urutan baru.
        // Select2 menampilkan chip sesuai urutan <option> di dalam <select>,
        // jadi option yang terpilih dipindah ke atas sesuai urutan.
        function syncSecondaryOptionOrder(list, values) {
            const scope = list.closest('form, .modal') || document;
            const select = scope.querySelector('select[id$="secondaries"]');

            if (!select) {
                return;
            }

            // Sisipkan dari value terakhir ke pertama di posisi paling atas,
            // hasil akhirnya option tersusun sama persis dengan urutan values
            for (let i = values.length - 1; i >= 0; i--) {
                const option = select.querySelector('option[value="' + values[i] + '"]');

                if (option) {
                    select.insertBefore(option, select.firstChild);
                }
            }

            // Render ulang chip Select2 saja, tanpa memicu onchange (orderSecondary)
            $(select).trigger('change.select2');
        }

        function switchTujuan(element, prefix='') {
            let nonSecondaryContainer = document.getElementById(prefix+"non_secondary_container");
            let secondaryContainer = document.getElementById(prefix+"secondary_container");
            let urutanContainer = document.getElementById(prefix+"urutan_container");
            let prosesElement = null;

            if (nonSecondaryContainer && secondaryContainer && urutanContainer) {
                if (element.value == "NON SECONDARY") {
                    nonSecondaryContainer.classList.remove("d-none");
                    secondaryContainer.classList.add("d-none");
                    urutanContainer.classList.add("d-none");

                    // Clear Non Secondary
                    prosesElement = document.getElementById(prefix+"proses");
                    orderNonSecondary(prosesElement, prefix);
                } else if (element.value == "SECONDARY") {
                    nonSecondaryContainer.classList.add("d-none");
                    secondaryContainer.classList.remove("d-none");
                    urutanContainer.classList.remove("d-none");

                    // Clear Secondary
                    // (parameter pertama clearSelectOptions adalah button, prefix di parameter kedua)
                    prosesElement = document.getElementById(prefix+"secondaries");
                    clearSelectOptions(null, prefix);
                    orderSecondary(prosesElement, prefix);
                } else {
                    nonSecondaryContainer.classList.remove("d-none");
                    secondaryContainer.classList.remove("d-none");
                    urutanContainer.classList.remove("d-none");

                    nonSecondaryContainer.classList.add("d-none");
                    secondaryContainer.classList.add("d-none");
                    urutanContainer.classList.add("d-none");

                    clearSelectOptions(null, prefix);
                }
            }
        }

        function updateComplementPanelPartList(prefix='') {
            document.getElementById("loading").classList.remove("d-none");

            document.getElementById(prefix+'com_from_part_id').innerHTML = null;
            return $.ajax({
                url: '{{ route("get-part-complement-panel-parts") }}',
                type: 'get',
                data: {
                    part_id: $('#'+prefix+'com_from_panel_id').val(),
                },
                success: function (res) {
                    document.getElementById("loading").classList.add("d-none");

                    if (res) {
                        // Update this step
                        let complementPanelParts = document.getElementById(prefix+'com_from_part_id');

                        complementPanelParts.innerHTML = res;

                        complementPanelParts.disabled = false;
                    }
                },
                error: function (jqXHR) {
                    console.error(jqXHR);

                    document.getElementById("loading").classList.add("d-none");
                }
            });
        }

        $('#editPartSecondaryModal').on('shown.bs.modal', function () {
            let editPartStatusContainer = document.getElementById("edit_part_status_container");
            let editPartStatus = document.getElementById("edit_part_status");

            if (editPartStatus.value == "main") {
                editPartStatusContainer.classList.add("d-none");
            } else {
                editPartStatusContainer.classList.remove("d-none");
            }

            // "Add Item" hanya untuk menambah item baru, item yang sudah ada tampil di tabel
            $('#edit_item').val(null).trigger('change.select2');

            partDetailItemTableReload();
        });

        $('#editPartSecondaryModal').on('hidden.bs.modal', function () {
            $('#edit_item').val(null).trigger('change.select2');
        });

        // Item yang sudah terdaftar tidak bisa dipilih lagi di "Add Item"
        function syncEditItemOptions(items) {
            let existingItems = items.map(item => String(item.bom_jo_item_id));
            let editItem = $('#edit_item');

            editItem.find('option').each(function () {
                let isExisting = existingItems.includes(String(this.value));

                this.disabled = isExisting;
                if (isExisting) {
                    this.selected = false;
                }
            });

            editItem.trigger('change.select2');
        }

        // Part Detail Item List
        function partDetailItemTableReload() {
            $("#datatable_part_detail_item").DataTable({
                ordering: false,
                processing: true,
                serverSide: true,
                paging: false,
                searching: false,
                info: false,
                destroy: true,
                ajax: {
                    url: '{{ route('part-detail-item-list') }}',
                    dataType: 'json',
                    dataSrc: function(json) {
                        syncEditItemOptions(json.data ?? []);

                        return json.data ?? [];
                    },
                    data: function(d) {
                        d.part_detail_id = $('#edit_id').val();
                    },
                },
                columns: [
                    { data: 'id' },
                    { data: 'id_item' },
                    { data: 'itemdesc' },
                    { data: 'created_at' },
                ],
                columnDefs: [
                    {
                        targets: [0],
                        className: "text-center",
                        render: (data, type, row, meta) => {
                            let hasStocker = row.total_stocker > 0;
                            return `
                                <button type='button' class='btn btn-danger btn-sm' data='`+JSON.stringify({id: row.id})+`' data-url='{{ route('destroy-part-detail-item') }}/`+row.id+`' data-message='Hapus item <b>`+(row.itemdesc ?? '-')+`</b> dari part detail ini?' onclick='deleteData(this)' `+(hasStocker ? `disabled title='Part Detail sudah memiliki stocker'` : ``)+`>
                                    <i class='fa fa-trash'></i>
                                </button>
                            `;
                        }
                    },
                    {
                        targets: [1, 2, 3],
                        render: (data) => data ?? '-'
                    },
                ]
            });
        }

        //Form Part Datatable
        let datatablePartCustom = $("#datatable-part-custom").DataTable({
            ordering: false,
            processing: true,
            serverSide: true,
            paging: false,
            ajax: {
                url: '{{ route('get-part-custom') }}/'+id,
                data: function(d) {
                    d.part_id =  $('#id').val();
                },
            },
            columns: [
                {data: "part_custom_id"},
                {data: "part_custom_tanggal"},
                {data: "nama_part"},
                {data: "part_custom_color"},
                {data: "part_status"},
                {data: "part_custom_status"},
                {data: "part_custom_notes"},
                {data: "created_by_username"},
                {data: "updated_at"},
            ],
            columnDefs: [
                {
                    targets: [0],
                    render: (data, type, row, meta) => {
                        return `
                            <button class='btn btn-primary btn-sm mb-1' onclick='editData(`+JSON.stringify(row)+`, "editPartCustomModal")'>
                                <i class='fa fa-edit'></i>
                            </button>
                            <button class='btn btn-danger btn-sm mb-1' data='`+JSON.stringify(row)+`' data-message='Hapus custom part `+row.nama_part+`' data-url='{{ route('destroy-part-custom') }}/`+row['part_custom_id']+`' onclick='deleteData(this)' {{ Auth::user()->roles->whereIn("nama_role", ["admin", "superadmin"])->count() > 0 ? '' : '`+(disableDelete)+`'}} id='delete-part-custom'>
                                <i class='fa fa-trash'></i>
                            </button>
                        `;
                    }
                },
                {
                    targets: "_all",
                    className: "text-nowrap"
                }
            ]
        });

        $('#datatable-part-custom thead tr').clone(true).appendTo('#datatable-part-custom thead');
        $('#datatable-part-custom thead tr:eq(1) th').each(function(i) {
            if (i != 0) {
                var title = $(this).text();
                $(this).html('<input type="text" class="form-control form-control-sm" />');

                $('input', this).on('keyup change', function() {
                    if (datatablePartCustom.column(i).search() !== this.value) {
                        datatablePartCustom
                            .column(i)
                            .search(this.value)
                            .draw();
                    }
                });
            } else {
                $(this).empty();
            }
        });
        // Cancel part detail, dengan pilihan ikut cancel stocker yang sudah di-print atau tidak
        function cancelPartDetail(e) {
            let data = parseData(e.getAttribute('data'));

            if (!data.hasOwnProperty('id')) {
                return;
            }

            Swal.fire({
                icon: 'warning',
                title: 'Batalkan part detail?',
                html: "Kedepannya part ini tidak akan muncul jika di-cancel.<br>" + (data.total_stocker > 0 ? "<b>Part ini sudah memiliki " + data.total_stocker + " stocker.</b>" : ""),
                input: 'radio',
                inputOptions: {
                    'cancel_stocker': 'Cancel stocker yang sudah di-print',
                    'keep_stocker': 'Jangan cancel stocker yang sudah di-print',
                },
                inputValue: 'keep_stocker',
                inputValidator: (value) => {
                    if (!value) {
                        return 'Pilih salah satu opsi';
                    }
                },
                showCancelButton: true,
                showConfirmButton: true,
                confirmButtonText: 'Batalkan',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#fa4456',
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById("loading").classList.remove("d-none");

                    $.ajax({
                        url: e.getAttribute('data-url'),
                        type: 'POST',
                        data: {
                            _method: 'DELETE',
                            cancel_stocker: result.value == 'cancel_stocker' ? 1 : 0,
                        },
                        success: function (res) {
                            document.getElementById("loading").classList.add("d-none");

                            if (res.status == 200) {
                                iziToast.success({
                                    title: 'Success',
                                    message: res.message,
                                    position: 'topCenter'
                                });
                            } else {
                                iziToast.error({
                                    title: 'Error',
                                    message: res.message,
                                    position: 'topCenter'
                                });
                            }

                            if (res.table) {
                                $('#' + res.table).DataTable().ajax.reload();
                            }
                        },
                        error: function (jqXHR) {
                            showAjaxError(jqXHR, 'Terjadi kesalahan.');
                        }
                    });
                }
            });
        }
    </script>
@endsection
