@extends('layouts.index', ['containerFluid' => true])

@section('custom-link')
<!-- DataTables -->
<link rel="stylesheet" href="{{ asset('plugins/datatables-bs4/css/dataTables.bootstrap4.min.css') }}">
<link rel="stylesheet" href="{{ asset('plugins/datatables-responsive/css/responsive.bootstrap4.min.css') }}">
<link rel="stylesheet" href="{{ asset('plugins/datatables-buttons/css/buttons.bootstrap4.min.css') }}">
<!-- Select2 -->
<link rel="stylesheet" href="{{ asset('plugins/select2/css/select2.min.css') }}">
<link rel="stylesheet" href="{{ asset('plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css') }}">
<style type="text/css">
    .marginnya{
        margin-left: 350px;
        margin-right: 350px;
        margin-top: 10px;
    }

    /* ---- Modal Edit Barcode ---- */
    .petunjuk-det-bppb { font-size: 0.8rem; color: #1e3a5f; background: #eef3f9; border: 1px solid #d6e2f0;
                         border-radius: 6px; padding: 6px 10px; }
    .ringkas-det-bppb { font-size: 0.85rem; }
    .ringkas-det-bppb .item { display: inline-block; margin-left: 14px; }
    .ringkas-det-bppb .item b { font-size: 0.95rem; }
    .tabel-det-bppb { max-height: 58vh; overflow-y: auto; border: 1px solid #dee2e6; border-radius: 6px; }
    #tableshow { font-size: 0.85rem; }
    #tableshow thead th { position: sticky; top: 0; z-index: 2; background: #f1f4f8; font-size: 0.75rem; vertical-align: middle; }
    #tableshow td { vertical-align: middle; padding: 6px 10px; }
    #tableshow .kol-cancel { width: 64px; cursor: pointer; }
    #tableshow .kol-cancel input { width: 18px; height: 18px; cursor: pointer; vertical-align: middle; }
    #tableshow td.qty-out-cell.editable { background: #fffdf2; cursor: text; min-width: 90px; font-weight: 600; }
    #tableshow td.qty-out-cell.editable:focus { outline: 2px solid #1e3a5f; background: #fff; }
    #tableshow td.qty-out-cell.qty-ubah { background: #fff3cd; }
    #tableshow td.qty-out-cell.qty-salah { background: #f8d7da; }
    #tableshow tr.row-cancel td { background: #fdecea !important; color: #a94442; }
    #tableshow tr.row-cancel td:not(.kol-cancel) { text-decoration: line-through; }
    #tableshow tr.row-locked td { color: #888; }
    #tableshow td.drag-highlight { background: #cfe2ff !important; }
</style>
@endsection

@section('content')
<div class="marginnya">
<form action="{{ route('update-outmaterial-fabric') }}" method="post" id="store-outmaterial-fabric" onsubmit="validateAndSubmitEditOutForm(this, event)">
    @method('GET')
    @csrf
    <div class="card card-sb">
        <div class="card-header">
            <h5 class="card-title fw-bold">
                Data Header
            </h5>
            <div class="card-tools">
              <button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button>
          </div>
      </div>
      <div class="card-body">
        <div class="form-group row">
            <div class="col-md-4">
                <div class="row">
                    <div class="col-md-12">
                        <div class="mb-1">
                            <div class="form-group">
                                <label><small>No BPPB</small></label>
                                <input type="text" class="form-control " id="txt_nobppb" name="txt_nobppb" value="{{ $data_out->no_bppb }}" readonly>
                                <input type="hidden" class="form-control " id="txt_idbppb" name="txt_idbppb" value="{{ $data_out->id }}" readonly>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-12">
                        <div class="mb-1">
                            <div class="form-group">
                                <label><small>Tgl BPPB</small></label>
                                <div class="input-group">
                                    <input type="text" class="form-control" id="txt_tgl_bppb" name="txt_tgl_bppb" autocomplete="off" readonly
                                            value="{{ $data_out->tgl_bppb }}">
                                    <span class="input-group-text" id="txt_tgl_bppb_icon" style="cursor: pointer;"><i class="fas fa-calendar-alt"></i></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-12">
                        <div class="mb-1">
                            <div class="form-group">
                                <label><small>No Request</small></label>
                                <input type="text" class="form-control form-control" id="txt_noreq" name="txt_noreq"
                                value="{{ $data_out->no_req }}" readonly>
                                <input type="hidden" id="txt_tgl_req" name="txt_tgl_req" value="{{ $tgl_req }}">
                                <input type="hidden" id="txt_ubah_tgl_req" name="txt_ubah_tgl_req" value="0">
                                @if ($tgl_req)
                                <small class="text-muted">Tgl Request: {{ $tgl_req }}</small>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="col-md-12">
                        <div class="mb-1">
                            <div class="form-group">
                                <label><small>Jenis Pengeluaran</small></label>
                                <select class="form-control select2bs4" id="txt_jns_klr" name="txt_jns_klr" style="width: 100%;">
                                    @foreach ($jns_klr as $jnsklr)
                                    <option value="{{ trim($jnsklr->isi) }}"
                                        {{ trim($jnsklr->isi) == trim($data_out->jenis_pengeluaran) ? 'selected' : '' }}>
                                        {{ $jnsklr->tampil }}
                                    </option>
                                    @endforeach
                                </select>
                            </div>

                        </div>
                    </div>

                    <div class="col-md-12">
                        <div class="mb-1">
                            <div class="form-group">
                                <label><small>No JO</small></label>
                                <input type="text" class="form-control " id="txt_nojo" name="txt_nojo" value="{{ $data_out->no_jo }}" readonly>
                                <input type="hidden" class="form-control " id="txt_id_jo" name="txt_id_jo" value="" readonly>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="row">

                    <div class="col-md-12">
                        <div class="mb-1">
                            <div class="form-group">
                                <label><small>Dikirim Ke</small></label>
                                <select class="form-control select2bs4" id="txt_dikirim" name="txt_dikirim" style="width: 100%;">
                                    <option selected="selected" value="">Pilih Tujuan</option>
                                    @foreach ($msupplier as $supp)
                                    <option value="{{ trim($supp->Supplier) }}"
                                        {{ trim($supp->Supplier) == trim($data_out->tujuan) ? 'selected' : '' }}>
                                        {{ $supp->Supplier }}
                                    </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-12">
                        <div class="mb-1">
                            <div class="form-group">
                                <label><small>Buyer</small></label>
                                <input type="text" class="form-control " id="txt_buyer" name="txt_buyer" value="{{ $data_out->buyer }}" readonly>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-12">
                        <div class="mb-1">
                            <div class="form-group">
                                <label><small>Worksheet</small></label>
                                <input type="text" class="form-control " id="txt_nows" name="txt_nows" value="{{ $data_out->no_ws }}" readonly>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-12">
                        <div class="mb-1">
                            <div class="form-group">
                                <label><small>Worksheet Actual</small></label>
                                <input type="text" class="form-control " id="txt_nows_act" name="txt_nows_act" value="{{ $data_out->no_ws_aktual }}" readonly>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="col-md-12">
                    <div class="mb-1">
                        <div class="form-group">
                            <label><small>Style Actual</small></label>
                            <input type="text" class="form-control " id="txt_style_act" name="txt_style_act" value="{{ $data_out->style_aktual }}" readonly>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="row">

                <div class="col-md-12">
                    <div class="mb-1">
                        <div class="form-group">
                            <label><small>Dokumen BC</small></label>
                            <select class="form-control select2bs4" id="txt_dok_bc" name="txt_dok_bc" style="width: 100%;">
                                <option selected="selected" value="">Pilih Dokumen</option>
                                @foreach ($mtypebc as $bc)
                                <option value="{{ trim($bc->nama_pilihan) }}"
                                    {{ trim($bc->nama_pilihan) == trim($data_out->dok_bc) ? 'selected' : '' }}>
                                    {{ $bc->nama_pilihan }}
                                </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

            <!-- <div class="col-md-7">
            <div class="mb-1">
                <div class="form-group">
                <label><small>No Aju</small></label>
                <input type="text" class="form-control " id="txt_no_aju" name="txt_no_aju" value="" >
                </div>
            </div>
            </div>

            <div class="col-md-5">
            <div class="mb-1">
                <div class="form-group">
                <label><small>Tgl Aju</small></label>
                <input type="date" class="form-control form-control" id="txt_tgl_aju" name="txt_tgl_aju"
                        value="{{ date('Y-m-d') }}">
                </div>
            </div>
            </div>

            <div class="col-md-7">
            <div class="mb-1">
                <div class="form-group">
                <label><small>No Daftar</small></label>
                <input type="text" class="form-control " id="txt_no_daftar" name="txt_no_daftar" value="" >
                </div>
            </div>
            </div>

            <div class="col-md-5">
            <div class="mb-1">
                <div class="form-group">
                <label><small>Tgl Daftar</small></label>
                <input type="date" class="form-control form-control" id="txt_tgl_daftar" name="txt_tgl_daftar"
                        value="{{ date('Y-m-d') }}">
                </div>
            </div>
        </div> -->

        <input type="hidden" class="form-control " id="txt_no_aju" name="txt_no_aju" value="" >
        <input type="hidden" class="form-control form-control" id="txt_tgl_aju" name="txt_tgl_aju"
        value="{{ date('Y-m-d') }}">
        <input type="hidden" class="form-control " id="txt_no_daftar" name="txt_no_daftar" value="" >
        <input type="hidden" class="form-control form-control" id="txt_tgl_daftar" name="txt_tgl_daftar"
        value="{{ date('Y-m-d') }}">

        <div class="col-md-6">
            <div class="mb-1">
                <div class="form-group">
                    <label><small>No Kontrak</small></label>
                    <input type="text" class="form-control " id="txt_kontrak" name="txt_kontrak" value="{{ $data_out->no_kontrak }}" >
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="mb-1">
                <div class="form-group">
                    <label><small>No Invoice</small></label>
                    <input type="text" class="form-control " id="txt_invoice" name="txt_invoice" value="{{ $data_out->no_invoice }}">
                </div>
            </div>
        </div>

        <div class="col-md-12">
            <div class="mb-1">
                <div class="form-group">
                    <label><small>PO Subcont</small></label>
                    <select class="form-control select2bs4" id="txt_po_sub" name="txt_po_sub" style="width: 100%;">
                        <option selected="selected" value="">Pilih PO Subcont</option>
                        @foreach ($no_po as $po)
                        <option value="{{ $po->pono }}">
                            {{ $po->pono }}
                        </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="col-md-12">
            <div class="mb-1">
                <div class="form-group">
                    <label><small>Catatan</small></label>
                    <textarea type="text" rows="5" class="form-control " id="txt_notes" name="txt_notes" value="" >{{ $data_out->catatan }}</textarea>
                    <input type="hidden" class="form-control" id="jumlah_data" name="jumlah_data" readonly>
                    <input type="hidden" class="form-control" id="jumlah_qty" name="jumlah_qty" readonly>
                </div>
            </div>
        </div>
    </div>
</div>
</div>
</div>
</div>

<div class="card card-sb">
    <div class="card-header">
        <h5 class="card-title fw-bold">
            Data Detail
        </h5>
    </div>
    <div class="card-body">
        <div class="form-group row">
        <!-- <div class="d-flex justify-content-between">
            <div class="ml-auto">
                <span class="input-group-text"><i class="fas fa-search"></i></span>
            </div>
                <input type="text"  id="cari_item" name="cari_item" autocomplete="off" placeholder="Search Item..." onkeyup="cariitem()">
            </div> -->
            <div>
                <table id="datatable" class="table table-bordered table-striped table-head-fixed table w-100" style="table-layout: fixed;">
                    <thead>
                        <tr>
                            <th class="text-center" style="font-size: 0.6rem;width: 9%;">Style</th>
                            <th class="text-center" style="font-size: 0.6rem;width: 8%;">ID Item</th>
                            <th class="text-center" style="font-size: 0.6rem;width: 27%;">Deskripsi</th>
                            <th class="text-center" style="font-size: 0.6rem;width: 8%;">Stok</th>
                            <th class="text-center" style="font-size: 0.6rem;width: 9%;">Qty Request</th>
                            <th class="text-center" style="font-size: 0.6rem;width: 8%;">Qty Out</th>
                            <th class="text-center" style="font-size: 0.6rem;width: 9%;">Sisa Qty Request</th>
                            <th class="text-center" style="font-size: 0.6rem;width: 6%;">Satuan</th>
                            <th class="text-center" style="font-size: 0.6rem;width: 16%;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $i=1; ?>
                        @foreach ($det_data as $detdata)
                        <tr>
                            <td value="{{$detdata->styleno}}">{{$detdata->styleno}}</td>
                            <td value="{{$detdata->id_item}}">{{$detdata->id_item}}</td>
                            <td value="{{$detdata->item_desc}}">{{$detdata->item_desc}}</td>
                            <td value="{{$detdata->stok}}">{{$detdata->stok}}</td>
                            <td value="{{$detdata->qty_req}}">{{$detdata->qty_req}}</td>
                            <td value="{{$detdata->qty_out}}">{{$detdata->qty_out}}</td>
                            <td value="{{$detdata->qty_sisa_req}}">{{ number_format($detdata->qty_sisa_req, 2) }}</td>
                            <td value="{{$detdata->satuan}}">{{$detdata->satuan}}</td>
                            <td value="-">
                                <div class='d-flex gap-1 justify-content-center'>
                                    <button 
                                    type="button" 
                                    class="btn btn-sm btn-success"
                                    onclick='
                                    showlocation(
                                        @json($detdata->no_bppb),
                                        @json($detdata->kpno),
                                        @json($detdata->styleno),
                                        @json($detdata->id_item),
                                        @json($detdata->id_jo),
                                        @json($detdata->qty_out),
                                        @json($detdata->item_desc)
                                        );
                                    getlist_bppbdet(
                                        @json($detdata->no_bppb),
                                        @json($detdata->id_jo),
                                        @json($detdata->id_item)
                                        );
                                        '
                                        >
                                        <i class="fa-solid fa-file-pen"></i>
                                    </button>

                                    @if ($detdata->qty_out != 0)
                                    <button type='button' class='btn btn-sm btn-danger' onclick='deleteData("{{$detdata->no_bppb}}","{{$detdata->id_jo}}","{{$detdata->id_item}}")'>
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                    @endif
                                    @if (number_format($detdata->qty_sisa_req, 2) != 0)
                                    <button type='button' class='btn btn-sm btn-info' href='javascript:void(0)' onclick='out_manual("{{$detdata->id_item}}","{{$detdata->id_jo}}","{{$detdata->qty_sisa_req}}","{{$detdata->satuan}}")'><i class="fa-solid fa-table-list"></i></i></button>
                                    <button type='button' class='btn btn-sm btn-info' href='javascript:void(0)' onclick='out_scan("{{$detdata->id_item}}","{{$detdata->id_jo}}","{{$detdata->qty_sisa_req}}","{{$detdata->satuan}}","{{$detdata->no_req}}")'><i class="fa-solid fa-barcode"></i></i></button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        <?php $i++; ?>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div class="mb-1">
            <div class="form-group">
                <button class="btn btn-sb float-end mt-2 ml-2"><i class="fa-solid fa-floppy-disk"></i> Simpan</button>
                <a href="{{ route('out-material') }}" class="btn btn-danger float-end mt-2" onclick="delete_all_temp()">
                    <i class="fas fa-arrow-circle-left"></i> Kembali</a>
                </div>
            </div>
        </div>
    </div>
</div>
</form>

<div class="modal fade" id="modal-out-manual">
    <form action="{{ route('save-out-manual-edit') }}" method="post" onsubmit="submitFormScan(this, event)">
       @method('POST')
       <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-sb text-light">
                <h4 class="modal-title">List Item</h4>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="form-group row">

                    <div class="col-md-12">
                        <input type="hidden" class="form-control " id="m_no_bppb" name="m_no_bppb" value="" readonly>
                        <input type="hidden" class="form-control " id="m_tgl_bppb" name="m_tgl_bppb" value="" readonly>
                        <input type="hidden" class="form-control " id="t_roll" name="t_roll" value="" readonly>
                        <div class="row">
                            <div class="col-4 col-md-4">
                                <div class="mb-1">
                                    <div class="form-group">
                                        <label><small>Qty Request</small></label>
                                        <input type="text" class="form-control " id="m_qty_req" name="m_qty_req" value="" readonly>
                                        <input type="hidden" class="form-control " id="m_qty_req_h" name="m_qty_req_h" value="" readonly>
                                    </div>
                                </div>
                            </div>
                            <div class="col-4 col-md-4">
                                <div class="mb-1">
                                    <div class="form-group">
                                        <label><small>Qty Out</small></label>
                                        <input type="text" class="form-control " id="m_qty_out" name="m_qty_out" value="" readonly>
                                        <input type="hidden" class="form-control " id="m_qty_out_h" name="m_qty_out_h" value="" readonly>
                                    </div>
                                </div>
                            </div>
                            <div class="col-4 col-md-4">
                                <div class="mb-1">
                                    <div class="form-group">
                                        <label><small>Qty Balance</small></label>
                                        <input type="text" class="form-control " id="m_qty_bal" name="m_qty_bal" value="" readonly>
                                        <input type="hidden" class="form-control " id="m_qty_bal_h" name="m_qty_bal_h" value="" readonly>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-12">
                        <div class="row">
                            <div class="col-md-12" id="detail_showitem">
                            </div>
                        </div>
                    </div>

                </div>
            </div>

            <div class="modal-footer justify-content-between">
                <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="fa fa-window-close" aria-hidden="true"></i> Tutup</button>
                <button type="submit" class="btn btn-primary toastsDefaultDanger"><i class="fa fa-thumbs-up" aria-hidden="true"></i> Simpan</button>
            </div>

        </div>
    </div>
</form>
</div>


<div class="modal fade" id="modal-out-barcode">
    <form action="{{ route('save-out-scan-edit') }}" method="post" onsubmit="submitFormScan(this, event)">
       @method('POST')
       <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-sb text-light">
                <h4 class="modal-title">List Item</h4>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="form-group row">
                    <div class="row">
                        <div class="col-4 col-md-4">
                            <div class="mb-1">
                                <div class="form-group">
                                    <label><small>Qty Request</small></label>
                                    <input type="text" class="form-control " id="m_qty_req2" name="m_qty_req2" value="" readonly>
                                    <input type="hidden" class="form-control " id="m_qty_req_h2" name="m_qty_req_h2" value="" readonly>
                                </div>
                            </div>
                        </div>
                        <div class="col-4 col-md-4">
                            <div class="mb-1">
                                <div class="form-group">
                                    <label><small>Qty Out</small></label>
                                    <input type="text" class="form-control " id="m_qty_out2" name="m_qty_out2" value="" readonly>
                                    <input type="hidden" class="form-control " id="m_qty_out_h2" name="m_qty_out_h2" value="" readonly>
                                </div>
                            </div>
                        </div>
                        <div class="col-4 col-md-4">
                            <div class="mb-1">
                                <div class="form-group">
                                    <label><small>Qty Balance</small></label>
                                    <input type="text" class="form-control " id="m_qty_bal2" name="m_qty_bal2" value="" readonly>
                                    <input type="hidden" class="form-control " id="m_qty_bal_h2" name="m_qty_bal_h2" value="" readonly>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <input type="hidden" class="form-control " id="m_no_bppb2" name="m_no_bppb2" value="" readonly>
                            <input type="hidden" class="form-control " id="m_tgl_bppb2" name="m_tgl_bppb2" value="" readonly>
                            <input type="hidden" class="form-control " id="t_roll2" name="t_roll2" value="" readonly>
                            <div class="mb-1">
                                <div class="form-group">
                                    <label><small>Scan Barcode</small></label>
                                    <select class='form-control select2barcode' multiple='multiple' style='width: 100%;height: 20px;' name='txt_barcode' id='txt_barcode' onchange='getdatabarcode(this.value)' >
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-12">
                        <div class="row">
                            <div class="col-md-12" id="detail_showbarcode">
                            </div>
                        </div>
                    </div>

                </div>
            </div>

            <div class="modal-footer justify-content-between">
                <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="fa fa-window-close" aria-hidden="true"></i> Tutup</button>
                <button type="submit" class="btn btn-primary toastsDefaultDanger"><i class="fa fa-thumbs-up" aria-hidden="true"></i> Simpan</button>
            </div>

        </div>
    </div>
</form>
</div>


<div class="modal fade" id="modal-det-bppb">
    <form method="post" onsubmit="submitForm(this, event)">
     @method('POST')
     <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-sb text-light">
                <h4 class="modal-title">Edit Barcode</h4>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="form-group row">

                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-1">
                                <div class="form-group">
                                    <label><small>No BPPB</small></label>
                                    <input type="text" class="form-control " id="mdl_no_bppb" name="mdl_no_bppb" value="" readonly>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-1">
                                <div class="form-group">
                                    <label><small>No WS</small></label>
                                    <input type="text" class="form-control " id="mdl_no_ws" name="mdl_no_ws" value="" readonly>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-1">
                                <div class="form-group">
                                    <label><small>Style</small></label>
                                    <input type="text" class="form-control " id="mdl_style" name="mdl_style" value="" readonly>
                                    <input type="hidden" class="form-control " id="mdl_id_item" name="mdl_id_item" value="" readonly>
                                    <input type="hidden" class="form-control " id="mdl_id_jo" name="mdl_id_jo" value="" readonly>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-1">
                                <div class="form-group">
                                    <label><small>Quantity</small></label>
                                    <input type="text" class="form-control" id="mdl_qty_out" name="mdl_qty_out" value="" readonly>
                                    <input type="hidden" class="form-control" id="mdl_qty_out_h" name="mdl_qty_out_h" value="" readonly>
                                    <input type="hidden" id="mdl_qty_out_orig" value="">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-8">
                            <div class="mb-1">
                                <div class="form-group">
                                    <label><small>Deskripsi</small></label>
                                    <input type="text" class="form-control " id="mdl_catatan" name="mdl_catatan" value="" readonly>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-12">
                            <div class="petunjuk-det-bppb mb-2">
                                <i class="fa fa-info-circle"></i>
                                Tick <b>Cancel</b> to remove a barcode from this BPPB, or click a <b>Qty Out</b> cell to change its quantity.
                                Nothing is saved until you click <b>Update</b>.
                            </div>
                            <div class="d-flex flex-wrap align-items-center mb-2" style="gap: 8px;">
                                <input type="text" id="cari_det_bppb" class="form-control form-control-sm" style="max-width: 320px;"
                                       placeholder="Search barcode / roll / roll buyer / lot / location..." autocomplete="off">
                                <button type="button" class="btn btn-outline-secondary btn-sm" id="btn_reset_det_bppb" title="Undo all changes in this list">
                                    <i class="fa fa-undo"></i> Reset
                                </button>
                                <div class="ringkas-det-bppb" id="ringkas_det_bppb" style="margin-left: auto;"></div>
                            </div>
                            <div id="loading_detail_lok" class="text-center text-muted mb-2" style="display:none;">
                                <i class="fa fa-spinner fa-spin"></i> Loading...
                            </div>
                            <div class="row">
                                <div class="col-md-12" id="detail_showlok">
                                </div>
                            </div>

                            <div class="mt-3 d-flex justify-content-between">
                                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">
                                    <i class="fa fa-times"></i> Close
                                </button>
                                <button type="button" class="btn btn-success btn-sm" onclick="saveEditedBppbDet()">
                                    <i class="fa fa-save"></i> Update
                                </button>
                            </div>
                        </div>

                    </div>
                </div>

            </div>
        </div>
    </form>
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

// ─── Tgl BPPB datepicker (batasi periode closed) ─────────────────────────
let minTglRo = @json($min_tgl_ro ?? '');
let closedPeriods = {!! json_encode($closed_periods ?? []) !!};

function formatDateYmd(date) {
    let m = date.getMonth() + 1;
    let d = date.getDate();
    return date.getFullYear() + '-' + (m < 10 ? '0' : '') + m + '-' + (d < 10 ? '0' : '') + d;
}

let tglBppbAwal = @json($data_out->tgl_bppb);

// Tgl BPPB paling awal: tanggal request, kecuali periode closed lebih akhir
function minTglBppb() {
    let tglReq = $('#txt_tgl_req').val();
    return (tglReq && (!minTglRo || tglReq > minTglRo)) ? tglReq : (minTglRo || null);
}

function validateAndSubmitEditOutForm(e, evt) {
    let tglBppb = $('#txt_tgl_bppb').val();
    // Tanggal request hanya dicek kalau Tgl BPPB diubah; data lama dibiarkan
    let tglReq = tglBppb != tglBppbAwal ? $('#txt_tgl_req').val() : '';

    if (tglReq && tglBppb < tglReq) {
        evt.preventDefault();
        Swal.fire({ icon: 'warning', title: 'Peringatan', text: 'Tgl BPPB tidak boleh sebelum tanggal request ' + $('#txt_noreq').val() + ' (' + tglReq + ').' });
        return;
    }

    if (minTglRo && tglBppb < minTglRo) {
        evt.preventDefault();
        Swal.fire({ icon: 'warning', title: 'Peringatan', text: 'Tgl BPPB tidak boleh sebelum ' + minTglRo + ' (periode sudah closed).' });
        return;
    }

    for (let p of closedPeriods) {
        if (tglBppb >= p.tgl_awal && tglBppb <= p.tgl_akhir) {
            evt.preventDefault();
            Swal.fire({ icon: 'warning', title: 'Peringatan', text: 'Tgl BPPB tidak boleh pada periode ' + p.tgl_awal + ' s/d ' + p.tgl_akhir + ' (sudah closed).' });
            return;
        }
    }

    let missing = [];
    if (!$('#txt_jns_klr').val()) missing.push('Jenis Pengeluaran');
    if (!$('#txt_dok_bc').val()) missing.push('Dokumen BC');

    if (missing.length > 0) {
        evt.preventDefault();
        Swal.fire({
            icon: 'warning',
            title: 'Data Belum Lengkap',
            html: '<div style="text-align:left;">Mohon lengkapi data berikut:' +
                '<ul style="margin-top:10px;">' +
                missing.map(m => '<li>' + m + '</li>').join('') +
                '</ul></div>'
        });
        return;
    }

    // Tgl BPPB beda dengan tanggal request: tanya apakah tanggal request ikut diubah
    $('#txt_ubah_tgl_req').val('0');
    if (tglReq && tglReq != tglBppb) {
        evt.preventDefault();
        Swal.fire({
            icon: 'question',
            title: 'Tanggal Berbeda',
            html: 'Tgl BPPB <b>' + tglBppb + '</b> berbeda dengan tanggal request <b>' + $('#txt_noreq').val() + '</b> (<b>' + tglReq + '</b>).' +
                '<br><br>Ubah tanggal request menjadi <b>' + tglBppb + '</b>?',
            showDenyButton: true,
            showCancelButton: true,
            confirmButtonText: 'Ya, ubah tanggal request',
            denyButtonText: 'Tidak, simpan saja',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#28a745',
            denyButtonColor: '#3085d6',
            cancelButtonColor: '#6c757d',
        }).then((result) => {
            if (result.isDismissed) return;
            $('#txt_ubah_tgl_req').val(result.isConfirmed ? '1' : '0');
            submitForm(e, evt);
        });
        return;
    }

    submitForm(e, evt);
}

 $(document).ready(function() {

    // Fokus otomatis ke kolom search saat Select2 dibuka
    $(document).on('select2:open', function() {
        setTimeout(() => {
            let searchField = document.querySelector('.select2-container--open .select2-search__field');
            if (searchField) searchField.focus();
        }, 0);
    });

    // Initialize Select2
    $('.select2').select2();
    $('.select2bs4').select2({
        theme: 'bootstrap4'
    });
    $('.select2barcode').select2({
        theme: 'bootstrap4'
    });
    $('.select2req').select2({
        theme: 'bootstrap4'
    });

    $('#txt_tgl_bppb').datepicker({
        dateFormat: 'yy-mm-dd',
        minDate: minTglBppb(),
        beforeShowDay: function (date) {
            let ymd = formatDateYmd(date);
            for (let p of closedPeriods) {
                if (ymd >= p.tgl_awal && ymd <= p.tgl_akhir) {
                    return [false, '', 'Periode sudah closed'];
                }
            }
            return [true, ''];
        }
    });

    $('#txt_tgl_bppb_icon').on('click', function () {
        $('#txt_tgl_bppb').datepicker('show');
    });

});


        // $('#ws_id').on('change', async function(e) {
        //     await updateColorList();
        //     await updateOrderInfo();
        // });

        // $('#color').on('change', async function(e) {
        //     await updatePanelList();
        //     await updateSizeList();
        // });

        // $('#panel').on('change', async function(e) {
        //     await getMarkerCount();
        //     await getNumber();
        //     await updateSizeList();
        // });

        // $('#p_unit').on('change', async function(e) {
        //     let unit = $('#p_unit').val();
        //     if (unit == 'yard') {
        //         $('#comma_unit').val('INCH');
        //         $('#l_unit').val('inch').trigger("change");
        //     } else if (unit == 'meter') {
        //         $('#comma_unit').val('CM');
        //         $('#l_unit').val('cm').trigger("change");
        //     }
        // });

        // Form Submit
        function submitFormScan(e, evt) {
            $("input[type=submit][clicked=true]").attr('disabled', true);

            evt.preventDefault();

            clearModified();

            $.ajax({
                url: e.getAttribute('action'),
                type: e.getAttribute('method'),
                data: new FormData(e),
                processData: false,
                contentType: false,
                success: function(res) {
                    $("input[type=submit][clicked=true]").removeAttr('disabled');

                    if (res.status == 200) {
                        $('.modal').modal('hide');

                        Swal.fire({
                            icon: 'success',
                            title: res.message,
                            html: res.qty_req_changed ? '<small class="text-danger">Qty Request ikut terupdate.</small>' : undefined,
                            showCancelButton: false,
                            showConfirmButton: true,
                            confirmButtonText: 'Oke',
                            timer: 5000,
                            timerProgressBar: true
                        }).then(() => {
                            location.reload();
                        });

                        e.reset();

                        if (res.callback != '') {
                            eval(res.callback);
                        }

                        if (document.getElementsByClassName('select2')) {
                            $(".select2").val('').trigger('change');
                        }
                    }
                    else if (res.status == 300) {
                        $('.modal').modal('hide');

                        iziToast.success({
                            title: 'success',
                            message: res.message,
                            position: 'topCenter'
                        });

                        e.reset();

                        if (document.getElementsByClassName('select2')) {
                            $(".select2").val('').trigger('change');
                        }
                    } else {
                        for(let i = 0;i < res.errors; i++) {
                            document.getElementById(res.errors[i]).classList.add('is-invalid');
                            modified.push([res.errors[i], 'classList', 'remove(', "'is-invalid')"])
                        }

                        iziToast.error({
                            title: 'Error',
                            message: res.message,
                            position: 'topCenter'
                        });
                    }

                    if (res.table != '') {
                        $('#'+res.table).DataTable().ajax.reload();
                    }

                    if (Object.keys(res.additional).length > 0 ) {
                        for (let key in res.additional) {
                            if (document.getElementById(key)) {
                                document.getElementById(key).classList.add('is-invalid');

                                if (res.additional[key].hasOwnProperty('message')) {
                                    document.getElementById(key+'_error').classList.remove('d-none');
                                    document.getElementById(key+'_error').innerHTML = res.additional[key]['message'];
                                }

                                if (res.additional[key].hasOwnProperty('value')) {
                                    document.getElementById(key).value = res.additional[key]['value'];
                                }

                                modified.push(
                                    [key, '.classList', '.remove(', "'is-invalid')"],
                                    [key+'_error', '.classList', '.add(', "'d-none')"],
                                    [key+'_error', '.innerHTML = ', "''"],
                                    )
                            }
                        }
                    }
                }, error: function (jqXHR) {
                    $("input[type=submit][clicked=true]").removeAttr('disabled');

                    let res = jqXHR.responseJSON;
                    let message = '';

                    for (let key in res.errors) {
                        message = res.errors[key];
                        document.getElementById(key).classList.add('is-invalid');
                        document.getElementById(key+'_error').classList.remove('d-none');
                        document.getElementById(key+'_error').innerHTML = res.errors[key];

                        modified.push(
                            [key, '.classList', '.remove(', "'is-invalid')"],
                            [key+'_error', '.classList', '.add(', "'d-none')"],
                            [key+'_error', '.innerHTML = ', "''"],
                            )
                    };

                    iziToast.error({
                        title: 'Error',
                        message: 'Terjadi kesalahan.',
                        position: 'topCenter'
                    });
                }
            });
}

function updateOrderInfo() {
    return $.ajax({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        },
        url: '{{ route("get-marker-order") }}',
        type: 'get',
        data: {
            act_costing_id: $('#ws_id').val(),
            color: $('#color').val(),
        },
        dataType: 'json',
        success: function (res) {
            if (res) {
                document.getElementById('ws').value = res.kpno;
                document.getElementById('buyer').value = res.buyer;
                document.getElementById('style').value = res.styleno;
            }
        },
    });
}

        // enableinput
        function enableinput() {
            var table = document.getElementById("tableshow");
            var t_roll = 0;

            for (let i = 1; i < table.rows.length; i++) {
                var cek = document.getElementById("pil_item" + i);
                var qtyStokInput = document.getElementById("qty_stok" + i);
                var qtyOutInput = document.getElementById("qty_out" + i);
                var qtySisaInput = document.getElementById("qty_sisa" + i);

        // Cek jika elemen checkbox dan qty stok ada
        if (!cek || !qtyStokInput || !qtyOutInput || !qtySisaInput) {
            continue;
        }

        var qtyroll = parseFloat(qtyStokInput.value) || 0;

        if (cek.checked === true) {
            t_roll += qtyroll;

            qtyOutInput.disabled = false;
            qtyOutInput.value = qtyroll;
            qtySisaInput.value = 0;
        } else {
            qtyOutInput.value = '';
            qtySisaInput.value = '';
            qtyOutInput.disabled = true;
        }
    }

    document.getElementById('t_roll').value = t_roll;

    // Hanya panggil sekali setelah selesai loop
    sum_qty_item('1');
}


function sum_qty_item(val){
    var table = document.getElementById("tableshow");
    var qty_stok = 0;
    var satuan = '';
    var qty_out = 0;
    var qty = 0;
    var sisa_qty = 0;
    var nol = 0;
    var qty_req = $('#m_qty_req_h').val();
    var h_qty_out = '';
    var h_sum_bal = '';
    var sum_bal = 0;
    var sum_out = 0;

    for (let i = 1; i < (table.rows.length); i++) {
        var cek =  document.getElementById("pil_item"+i);
        satuan = document.getElementById("unit"+i).value;
        qty_stok = document.getElementById("qty_stok"+i).value || 0;
        qty_out = document.getElementById("qty_out"+i).value || 0;
        sisa_qty = parseFloat(qty_stok) - parseFloat(qty_out) ;

        if (cek.checked == true && qty_out > 0) {
            if (parseFloat(qty_out) > parseFloat(qty_stok)) {
                $('#qty_out'+i).val(qty_stok);
                $('#qty_sisa'+i).val(nol);
            }else{
                $('#qty_out'+i).val(qty_out);
                $('#qty_sisa'+i).val(sisa_qty.round(2) || 0);
            }
            sum_out += parseFloat(qty_out);
        }
    }
    h_qty_out = sum_out.round(2) + ' ' + satuan;
    sum_bal = parseFloat(qty_req) - parseFloat(sum_out);
    h_sum_bal = sum_bal.round(2) + ' ' + satuan;
    $('#m_qty_out').val(h_qty_out);
    $('#m_qty_out_h').val(sum_out.round(2));
    $('#m_qty_bal').val(h_sum_bal || 0);
    $('#m_qty_bal_h').val(sum_bal.round(2) || 0);

}

function sum_qty_barcode(val){
    var table = document.getElementById("tableshow");
    var qty_stok = 0;
    var satuan = '';
    var qty_out = 0;
    var qty = 0;
    var sisa_qty = 0;
    var nol = 0;
    var qty_req = $('#m_qty_req_h2').val();
    var h_qty_out = '';
    var h_sum_bal = '';
    var sum_bal = 0;
    var sum_out = 0;

    for (let i = 1; i < (table.rows.length); i++) {
        satuan = document.getElementById("unit"+i).value;
        qty_stok = document.getElementById("qty_stok"+i).value || 0;
        qty_out = document.getElementById("qty_out"+i).value || 0;
        sisa_qty = parseFloat(qty_stok) - parseFloat(qty_out) ;
                // alert(sisa_qty);

                if ( qty_out > 0) {
                    if (parseFloat(qty_out) > parseFloat(qty_stok)) {
                        $('#qty_out'+i).val(qty_stok);
                        $('#qty_sisa'+i).val(nol);
                    }else{
                        $('#qty_out'+i).val(qty_out);
                        $('#qty_sisa'+i).val(sisa_qty.round(2) || 0);
                    }
                    sum_out += parseFloat(qty_out);
                }
            }

            h_qty_out = sum_out.round(2) + ' ' + satuan;
            sum_bal = parseFloat(qty_req) - parseFloat(sum_out);
            h_sum_bal = sum_bal.round(2) + ' ' + satuan;
            $('#m_qty_out2').val(h_qty_out);
            $('#m_qty_out_h2').val(sum_out.round(2));
            $('#m_qty_bal2').val(h_sum_bal);
            $('#m_qty_bal_h2').val(sum_bal.round(2));

        }


        function updatePanelList() {
            document.getElementById('panel').value = null;
            return $.ajax({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                url: '{{ route("get-general-panels") }}',
                type: 'get',
                data: {
                    act_costing_id: $('#ws_id').val(),
                    color: $('#color').val(),
                },
                success: function (res) {
                    if (res) {
                        document.getElementById('panel').innerHTML = res;
                        $("#panel").prop("disabled", false);

                        // input text
                        document.getElementById('no_urut_marker').value = null;
                        document.getElementById('cons_ws').value = null;
                        document.getElementById('order_qty').value = null;
                    }
                },
            });
        }

        function det_request(val){
            return $.ajax({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                url: '{{ route("get-detail_req") }}',
                type: 'get',
                data: {
                    no_req: val,
                },
                success: function (res) {
                    if (res && res.length) {
                        $('#txt_id_jo').val(res[0].id_jo);
                        $('#txt_nojo').val(res[0].jo_no);
                        $('#txt_dikirim').val(res[0].supplier);
                        $('#txt_idsupp').val(res[0].id_supplier);
                        $('#txt_nows').val(res[0].idws);
                        $('#txt_buyer').val(res[0].buyer);
                        $('#txt_nows_act').val(res[0].idws_act);
                        $('#txt_style_act').val(res[0].style_act);
                        getlistdata();
                    }
                },
            });
        }

        async function getlistdata() {
            return datatable.ajax.reload(() => {
                document.getElementById('jumlah_data').value = datatable.data().count();
            });
        }

        $(document).ready(function () {
            $("#datatable").DataTable({
                ordering: false,
                processing: true,
                serverSide: false,
                paging: true,
                pageLength: 10,
                searching: true,
                autoWidth: false,
                dom: "lfrtip"
            });
        });

        function getdatabarcode(val){
            let id_barcode = $('#txt_barcode').val();
            let text1 = "'";
            let kodenya = text1.concat(id_barcode, "'");
            let kodebarcode = kodenya.toString();
            let barcode = kodebarcode.replace(/,/g,"','");
            return $.ajax({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                url: '{{ route("get-data-barcode") }}',
                type: 'get',
                data: {
                    id_barcode: barcode,
                },
                success: function (res) {
                    if (res) {
                        document.getElementById('detail_showbarcode').innerHTML = res;
                        sum_qty_barcode('1');
                    }
                }
            });

        }

        function delete_scan($id_item,$id_jo){
            let id_item = $id_item;
            let id_jo = $id_jo;
            return $.ajax({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                url: '{{ route("delete-scan-temp") }}',
                type: 'get',
                data: {
                    id_item: id_item,
                    id_jo: id_jo,
                },
                success: function (res) {
                    getlistdata();
                }
            });

        }

        function delete_all_temp(){
            let no_bppb = $('#txt_nobppb').val();
            return $.ajax({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                url: '{{ route("delete-all-temp") }}',
                type: 'get',
                data: {
                    no_bppb: no_bppb,
                },
                success: function (res) {
                    // getlistdata();
                }
            });

        }

        function out_scan($id_item,$id_jo,$qty_req,$unit,$noreq){
            let id_item = $id_item;
            let id_jo = $id_jo;
            let qty_req = $qty_req;
            let unit = $unit;
            let no_bppb = $('#txt_nobppb').val();
            let tgl_bppb = $('#txt_tgl_bppb').val();
            let noreq = $noreq;

            getlist_barcode(id_item,id_jo,noreq);

        // $('#m_qty_req').val(qty_req + ' ' + unit);
        document.getElementById('txt_barcode').innerHTML = '';
        document.getElementById('detail_showbarcode').innerHTML = '';
        $('#m_qty_req2').val(qty_req + ' ' + unit);
        $('#m_qty_req_h2').val(qty_req);
        $('#m_no_bppb2').val(no_bppb);
        $('#m_tgl_bppb2').val(tgl_bppb);
        $('#m_qty_out2').val('');
        $('#m_qty_out_h2').val('');
        $('#m_qty_bal2').val('');
        $('#m_qty_bal_h2').val('');
        $('#modal-out-barcode').modal('show');
    }

    function getlist_barcode($id_item,$id_jo,$noreq){
        let iditem = $id_item;
        let idjo = $id_jo;
        let noreq = $noreq;
        return $.ajax({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            url: '{{ route("get-list-barcode") }}',
            type: 'get',
            data: {
                id_item: iditem,
                id_jo: idjo,
                noreq: noreq,
            },
            success: function (res) {
                if (res) {
                    document.getElementById('txt_barcode').innerHTML = res;
                    $("#txt_barcode").focus();
                }
            }
        });
    }

    function out_manual($id_item,$id_jo,$qty_req,$unit){
        let id_item = $id_item;
        let id_jo = $id_jo;
        let qty_req = $qty_req;
        let unit = $unit;
        let no_bppb = $('#txt_nobppb').val();
        let tgl_bppb = $('#txt_tgl_bppb').val();

        getlist_showitem(id_item,id_jo);

        $('#m_qty_req').val(qty_req + ' ' + unit);
        $('#m_qty_req_h').val(qty_req);
        $('#m_no_bppb').val(no_bppb);
        $('#m_tgl_bppb').val(tgl_bppb);
        $('#m_qty_out').val('');
        $('#m_qty_out_h').val('');
        $('#m_qty_bal').val('');
        $('#m_qty_bal_h').val('');
        $('#modal-out-manual').modal('show');
    }

    function getlist_showitem($id_item,$id_jo){
        let iditem = $id_item;
        let idjo = $id_jo;
        return $.ajax({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            url: '{{ route("get-detail-showitem") }}',
            type: 'get',
            data: {
                id_item: iditem,
                id_jo: idjo,
            },
            success: function (res) {
                if (res) {
                    document.getElementById('detail_showitem').innerHTML = res;
                        // $('#tableshow').dataTable({
                        //     "bFilter": false,
                        // });
                    }
                }
            });
    }

    function tambahqty($val){
        var table = document.getElementById("datatable");
        var qty = 0;
        var jml_qty = 0;

        for (var i = 1; i < (table.rows.length); i++) {
            qty = document.getElementById("datatable").rows[i].cells[9].children[0].value || 0;
            jml_qty += parseFloat(qty) ;
        }

        $('#jumlah_qty').val(jml_qty);

    }

        // function calculateRatio(id) {
        //     let ratio = document.getElementById('ratio-'+id).value;
        //     let gelarQty = document.getElementById('gelar_marker_qty').value;
        //     document.getElementById('cut-qty-'+id).value = ratio * gelarQty;
        // }

        // function calculateAllRatio(element) {
        //     let gelarQty = element.value;

        //     for (let i = 0; i < datatable.data().count(); i++) {
        //         let ratio = document.getElementById('ratio-'+i).value;
        //         document.getElementById('cut-qty-'+i).value = ratio * gelarQty;
        //     }
        // }

        // document.getElementById("store-marker").onkeypress = function(e) {
        //     var key = e.charCode || e.keyCode || 0;
        //     if (key == 13) {
        //         e.preventDefault();
        //     }
        // }

        function submitLokasiForm(e, evt) {
            evt.preventDefault();

            clearModified();

            $.ajax({
                url: e.getAttribute('action'),
                type: e.getAttribute('method'),
                data: new FormData(e),
                processData: false,
                contentType: false,
                success: async function(res) {
                    if (res.status == 200) {
                        console.log(res);

                        e.reset();

                        // $('#cbows').val("").trigger("change");
                        // $("#cbomarker").prop("disabled", true);

                        Swal.fire({
                            icon: 'success',
                            title: 'Data Spreading berhasil disimpan',
                            html: "No. Form Cut : <br>" + res.message,
                            showCancelButton: false,
                            showConfirmButton: true,
                            confirmButtonText: 'Oke',
                            timer: 5000,
                            timerProgressBar: true
                        })

                        datatable.ajax.reload();
                    }
                },

            });
        }

        function cariitem() {
        // Declare variables
        var input, filter, table, tr, td, i, txtValue;
        input = document.getElementById("cari_item");
        filter = input.value.toUpperCase();
        table = document.getElementById("datatable");
        tr = table.getElementsByTagName("tr");

        // Loop through all table rows, and hide those who don't match the search query
        for (i = 0; i < tr.length; i++) {
            td = tr[i].getElementsByTagName("td")[5]; //kolom ke berapa
            if (td) {
                txtValue = td.textContent || td.innerText;
                if (txtValue.toUpperCase().indexOf(filter) > -1) {
                    tr[i].style.display = "";
                } else {
                    tr[i].style.display = "none";
                }
            }
        }
    }


    function showlocation($no_bppb, $no_ws, $styleno, $id_item, $id_jo, $qty_out, $item_desc){
        let no_bppb = $no_bppb;
        let no_ws = $no_ws;
        let styleno = $styleno;
        let id_item = $id_item;
        let id_jo = $id_jo;
        let qty_out = $qty_out;
        let item_desc = $item_desc;
        // alert(id_item);
        $('#mdl_no_bppb').val(no_bppb);
        $('#mdl_no_ws').val(no_ws);
        $('#mdl_style').val(styleno);
        $('#mdl_id_item').val(id_item);
        $('#mdl_id_jo').val(id_jo);
        $('#mdl_qty_out').val(Number(qty_out).toLocaleString('en-US'));
        $('#mdl_qty_out_h').val(qty_out);
        $('#mdl_qty_out_orig').val(qty_out);
        $('#mdl_catatan').val(item_desc);
        $('#modal-det-bppb').modal('show');
    }

    function getlist_bppbdet($no_bppb ,$id_jo, $id_item){
        let no_bppb = $no_bppb;
        let id_jo = $id_jo;
        let id_item = $id_item;

        $('#detail_showlok').empty();
        $('#ringkas_det_bppb').empty();
        $('#cari_det_bppb').val('');
        $('#loading_detail_lok').show();

        return $.ajax({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            url: '{{ route("get-detail-bppb") }}',
            type: 'get',
            data: {
                no_bppb: no_bppb,
                id_jo: id_jo,
                id_item: id_item
            },
            success: function (res) {
                if (res) {
                    document.getElementById('detail_showlok').innerHTML = res;
                    updateQtyTotal();
                }
            },
            complete: function () {
                $('#loading_detail_lok').hide();
            }
        });
    }

    // ─── Modal Edit Barcode ─────────────────────────────────────────────
    // Cancel barcode = centang kolom Cancel (tidak perlu mengosongkan qty lagi).
    // Qty Out tetap bisa diubah langsung di selnya. Tidak ada yang tersimpan
    // sebelum tombol Update diklik.

    // Angka dari teks sel; null kalau kosong / bukan angka.
    function angkaDet(teks) {
        teks = String(teks).trim();
        if (teks === '' || isNaN(teks)) return null;
        return parseFloat(teks);
    }

    function fmtQty(n) {
        return Number(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    // Tandai / batalkan tanda cancel satu baris. Baris yang sudah diterima Cutting dikunci.
    function tandaiCancel($tr, cancel) {
        if ($tr.attr('data-locked') == '1') return;
        const $q = $tr.find('td.qty-out-cell');
        $tr.toggleClass('row-cancel', cancel);
        $tr.find('.cek-cancel').prop('checked', cancel);
        if (cancel) {
            // Qty dikembalikan ke qty asal supaya yang dicoret jelas qty yang mana.
            $q.text($tr.attr('data-qty')).removeClass('qty-ubah qty-salah');
        }
        $q.attr('contenteditable', cancel ? 'false' : 'true').toggleClass('editable', !cancel);
    }

    // Baris yang tidak tersaring Search (tidak bergantung modal sudah tampil atau belum).
    function barisTampil() {
        return $('#tableshow tbody tr').filter(function () { return this.style.display !== 'none'; });
    }

    // Checkbox Cancel di judul kolom mengikuti baris yang sedang tampil.
    function sinkronCekSemua() {
        const $bisa = barisTampil().filter(function () { return $(this).attr('data-locked') != '1'; });
        const jml = $bisa.length;
        const cancel = $bisa.filter('.row-cancel').length;
        const $cek = $('#cek_cancel_semua');
        $cek.prop('checked', jml > 0 && cancel === jml);
        $cek.prop('indeterminate', cancel > 0 && cancel < jml);
    }

    function qtyAwalDet() {
        let total = 0;
        $('#tableshow tbody tr').each(function () { total += parseFloat($(this).attr('data-qty')) || 0; });
        return total;
    }

    // Hitung ulang total Qty Out (barcode yang dicancel tidak dihitung) + ringkasan.
    function updateQtyTotal() {
        let total = 0, roll = 0, batal = 0, ubah = 0;
        $('#tableshow tbody tr').each(function () {
            const $tr = $(this);
            roll++;
            if ($tr.hasClass('row-cancel')) { batal++; return; }
            const $q = $tr.find('td.qty-out-cell');
            const val = angkaDet($q.text());
            const berubah = val !== null && Math.abs(val - (parseFloat($tr.attr('data-qty')) || 0)) > 0.001;
            $q.toggleClass('qty-ubah', berubah);
            if (berubah) ubah++;
            total += val || 0;
        });
        $('#mdl_qty_out').val(fmtQty(total));
        $('#mdl_qty_out_h').val(total.toFixed(2));

        if (!roll) { $('#ringkas_det_bppb').empty(); return; }
        const awal = qtyAwalDet();
        const beda = Math.abs(total - awal) > 0.001;
        // Saat Search aktif, barcode yang tersembunyi tetap ikut dihitung (status Cancel-nya tidak hilang).
        const tampil = barisTampil().length;
        $('#ringkas_det_bppb').html(
            '<span class="item">Rolls: <b>' + roll + '</b>' + (tampil < roll ? ' <small class="text-muted">(showing ' + tampil + ')</small>' : '') + '</span>' +
            '<span class="item">To cancel: <b' + (batal ? ' class="text-danger"' : '') + '>' + batal + '</b></span>' +
            '<span class="item">Qty changed: <b' + (ubah ? ' style="color:#b26a00"' : '') + '>' + ubah + '</b></span>' +
            '<span class="item">Qty Out: <b>' + fmtQty(awal) + '</b>' +
                (beda ? ' &rarr; <b class="text-primary">' + fmtQty(total) + '</b>' : '') + '</span>'
        );
        sinkronCekSemua();
    }

    $(document).ready(function(){
        let isDragging = false;
        let isNumbering = false; // mode numbering (ALT + klik kanan)
        let startCell = null;
        let startText = '';
        let startRowIndex = null;
        let startColIndex = null;
        let lastRowIndex = null;
        let lastColIndex = null;

        // === CANCEL BARCODE ===
        // Klik di mana saja dalam sel Cancel ikut mencentang.
        $(document).on('click', '#tableshow .kol-cancel', function (e) {
            if ($(e.target).is('input')) return;
            $(this).find('input').trigger('click');
        });

        $(document).on('change', '#tableshow .cek-cancel', function () {
            tandaiCancel($(this).closest('tr'), this.checked);
            updateQtyTotal();
        });

        // Centang semua = semua barcode yang sedang tampil (bisa dipersempit lewat Search).
        $(document).on('change', '#cek_cancel_semua', function () {
            const on = this.checked;
            barisTampil().each(function () { tandaiCancel($(this), on); });
            updateQtyTotal();
        });

        // === SEARCH ===
        $(document).on('input', '#cari_det_bppb', function () {
            const q = this.value.toLowerCase().trim();
            $('#tableshow tbody tr').each(function () {
                $(this).toggle(q === '' || $(this).text().toLowerCase().indexOf(q) >= 0);
            });
            updateQtyTotal();
        });
        $(document).on('keydown', '#cari_det_bppb', function (e) {
            if (e.key === 'Enter') e.preventDefault();
        });

        // === RESET ===
        $(document).on('click', '#btn_reset_det_bppb', function () {
            $('#tableshow tbody tr').each(function () {
                const $tr = $(this);
                tandaiCancel($tr, false);
                $tr.find('td.qty-out-cell').text($tr.attr('data-qty')).removeClass('qty-ubah qty-salah');
            });
            updateQtyTotal();
        });

        // === EDIT QTY ===
        // Saat sel diklik, isinya langsung terpilih supaya tinggal ketik angka baru.
        $(document).on('focus', '#tableshow td.qty-out-cell.editable', function () {
            const el = this;
            setTimeout(function () {
                const range = document.createRange();
                range.selectNodeContents(el);
                const sel = window.getSelection();
                sel.removeAllRanges();
                sel.addRange(range);
            }, 0);
        });

        // Enter = pindah ke qty barcode berikutnya, bukan baris baru di dalam sel.
        $(document).on('keydown', '#tableshow td.qty-out-cell', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                const $next = $(this).closest('tr').nextAll('tr').filter(function () { return this.style.display !== 'none'; }).find('td.qty-out-cell.editable').first();
                if ($next.length) { $next.focus(); } else { $(this).blur(); }
            }
        });

        $(document).on('input', '#tableshow td.qty-out-cell', function () {
            const teks = $(this).text().trim();
            $(this).toggleClass('qty-salah', teks !== '' && angkaDet(teks) === null);
            updateQtyTotal();
        });

        $(document).on('blur', '#tableshow td.qty-out-cell', function () {
            const $td = $(this);
            const $tr = $td.closest('tr');
            if ($tr.hasClass('row-cancel') || $tr.attr('data-locked') == '1') return;
            const teks = $td.text().trim();
            const val = angkaDet(teks);
            if (teks === '' || val === 0) {
                // Cara lama tetap jalan: qty dikosongkan / 0 = barcode dicancel.
                tandaiCancel($tr, true);
            } else if (val === null || val < 0) {
                $td.text($tr.attr('data-qty'));
                Swal.fire({
                    icon: 'warning',
                    title: 'Invalid quantity',
                    text: 'Qty Out must be a number. The previous value has been restored.',
                    timer: 2500,
                    showConfirmButton: false
                });
            }
            $td.removeClass('qty-salah');
            updateQtyTotal();
        });

        function getCellPosition(cell){
            const row = $(cell).closest('tr').index();
            const col = $(cell).index();
            return { row, col };
        }

        // === MULAI DRAG (ALT + klik kiri = copy text | ALT + klik kanan = numbering) ===
        $(document).on('mousedown', '#tableshow td.editable', function(e){
            if(e.altKey && (e.which === 1 || e.which === 3)){
                e.preventDefault();

                isDragging = true;
                isNumbering = (e.which === 3);
                startCell = this;
                startText = $(this).text();

                const pos = getCellPosition(this);
                startRowIndex = pos.row;
                startColIndex = pos.col;
                lastRowIndex = startRowIndex;
                lastColIndex = startColIndex;

                $('#tableshow td.editable').removeClass('drag-highlight');
                $(this).addClass('drag-highlight');
            }
        });

        // === HIGHLIGHT AREA ===
        $(document).on('mouseenter', '#tableshow td.editable', function(){
            if(isDragging && startCell){
                const pos = getCellPosition(this);
                lastRowIndex = pos.row;
                lastColIndex = pos.col;

                const minRow = Math.min(startRowIndex, lastRowIndex);
                const maxRow = Math.max(startRowIndex, lastRowIndex);
                const minCol = Math.min(startColIndex, lastColIndex);
                const maxCol = Math.max(startColIndex, lastColIndex);

                $('#tableshow td.editable').removeClass('drag-highlight');
                // Index baris dihitung dalam tbody, jadi yang dicari juga baris tbody
                // (bukan semua tr - baris judul membuat sorotannya bergeser satu baris).
                const $rows = $('#tableshow tbody tr');
                for(let r = minRow; r <= maxRow; r++){
                    const $tr = $rows.eq(r);
                    if (!$tr.length || $tr[0].style.display === 'none') continue;
                    for(let c = minCol; c <= maxCol; c++){
                        $tr.find('td').eq(c).filter('.editable').addClass('drag-highlight');
                    }
                }
            }
        });

        // === AUTO SCROLL SAAT DRAG ===
        $(document).on('mousemove', function(e){
            if(!isDragging) return;
            const $container = $('#modal-det-bppb .tabel-det-bppb');
            if (!$container.length) return;
            const offset = $container.offset();
            const scrollTop = $container.scrollTop();
            const height = $container.height();
            const scrollSpeed = 25;

            if(e.pageY < offset.top + 30){
                $container.scrollTop(scrollTop - scrollSpeed);
            } else if(e.pageY > offset.top + height - 30){
                $container.scrollTop(scrollTop + scrollSpeed);
            }
        });

        // === LEPAS DRAG ===
        $(document).on('mouseup', function(){
            if(isDragging && startCell){
                const selectedCells = $('#tableshow td.drag-highlight.editable');

                if(isNumbering){
                    // 🔢 MODE NUMBERING
                    let num = 1;
                    selectedCells.each(function(){
                        $(this).text(num++);
                    });
                } else {
                    // 📝 MODE COPY TEXT
                    selectedCells.each(function(){
                        $(this).text(startText);
                    });
                }

                $('#tableshow td').removeClass('drag-highlight');

                // Update total setelah drag selesai
                updateQtyTotal();
            }

            isDragging = false;
            isNumbering = false;
            startCell = null;
        });
    });


function saveEditedBppbDet() {
    const rows = [];
    const batal = [];
    let ubah = 0;
    let salah = null;

    $("#tableshow tbody tr").each(function() {
        const $tr = $(this);
        const cancel = $tr.hasClass('row-cancel');
        const teks = $tr.find('td.qty-out-cell').text().trim();
        const qtyAsal = parseFloat($tr.attr('data-qty')) || 0;

        if (cancel) {
            batal.push($tr.attr('data-id_roll'));
        } else {
            if (angkaDet(teks) === null) {
                if (!salah) salah = $tr.attr('data-id_roll');
                return;
            }
            if (Math.abs(parseFloat(teks) - qtyAsal) <= 0.001) {
                return; // tidak berubah, tidak perlu dikirim
            }
            ubah++;
        }

        rows.push({
            id_roll: $tr.attr('data-id_roll'),
            id_bppbdet: $tr.attr('data-id'),
            qty_out: cancel ? qtyAsal : teks,
            cancel: cancel ? 1 : 0,
            no_bppb: $('#mdl_no_bppb').val(),
            id_item: $('#mdl_id_item').val(),
            id_jo: $('#mdl_id_jo').val(),
            qty_out_h: $('#mdl_qty_out_h').val(),
        });
    });

    if (salah) {
        Swal.fire('Invalid quantity', 'Qty Out for barcode ' + salah + ' is not a valid number.', 'warning');
        return;
    }
    if (!rows.length) {
        Swal.fire('No changes', 'Nothing to save yet. Tick Cancel on a barcode or change its Qty Out first.', 'info');
        return;
    }

    const qtyAwal = qtyAwalDet();
    const qtyBaru = parseFloat($('#mdl_qty_out_h').val()) || 0;
    const semua = batal.length === $("#tableshow tbody tr").length;

    let html = '<div style="text-align: left;">';
    if (batal.length) {
        const daftar = batal.slice(0, 15).join(', ') + (batal.length > 15 ? ' and ' + (batal.length - 15) + ' more' : '');
        html += '<p class="mb-2"><b class="text-danger">' + batal.length + ' barcode(s) will be cancelled</b>'
             + (semua ? ' <small>(all barcodes of this item)</small>' : '') + ':<br><small>' + daftar + '</small></p>';
    }
    if (ubah) {
        html += '<p class="mb-2"><b>' + ubah + ' barcode(s)</b> will have their Qty Out changed.</p>';
    }
    html += '<p class="mb-1">Qty Out: <b>' + fmtQty(qtyAwal) + '</b> &rarr; <b>' + fmtQty(qtyBaru) + '</b></p>';
    if (Math.abs(qtyBaru - qtyAwal) > 0.001) {
        html += '<small class="text-danger">Qty Request will be updated to follow the new Qty Out.</small>';
    }
    html += '</div>';

    Swal.fire({
        title: 'Save changes?',
        html: html,
        icon: batal.length ? 'warning' : 'question',
        showCancelButton: true,
        confirmButtonText: 'Yes, save',
        cancelButtonText: 'Back',
        confirmButtonColor: batal.length ? '#d33' : '#28a745',
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                type: 'POST',
                url: '{{ route("update-detail-barcode-bppb") }}',
                data: { data: rows },
                success: function(res) {
                    if (res.success) {
                        let info = [];
                        if (res.cancelled) info.push(res.cancelled + ' barcode(s) cancelled');
                        if (res.updated) info.push(res.updated + ' barcode(s) updated');
                        Swal.fire({
                            title: 'Saved',
                            html: (info.length ? info.join('<br>') : 'Data saved.')
                                + (res.qty_req_changed ? '<br><small class="text-danger">Qty Request has been updated.</small>' : ''),
                            icon: 'success',
                            confirmButtonText: 'OK'
                        }).then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire('Failed', res.message || 'An error occurred while saving.', 'error');
                    }
                },
                error: function(xhr) {
                    let msg = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'Cannot connect to the server.';
                    Swal.fire('Failed', msg, 'error');
                }
            });
        }
    });
}

function deleteData(no_bppb, id_jo, id_item) {
    Swal.fire({
        title: 'Hapus Data?',
        text: "Data ini akan dihapus secara permanen.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Ya, hapus!',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: '{{ route("delete-detail-barcode-bppb") }}',
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    no_bppb: no_bppb,
                    id_jo: id_jo,
                    id_item: id_item
                },
                success: function(response) {
                    if (response.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil!',
                            text: 'Data berhasil dihapus.',
                            timer: 1500,
                            timerProgressBar: true,
                            showConfirmButton: false
                        }).then(() => {
                            if ($('#datatable').length) {
                                location.reload();
                            } else {
                                location.reload();
                            }
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal!',
                            timer: 1500,
                            timerProgressBar: true,
                            text: response.message ?? 'Data gagal dihapus.'
                        });
                    }
                },
                error: function(xhr, status, error) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        timer: 1500,
                        timerProgressBar: true,
                        text: 'Terjadi kesalahan saat menghapus data.'
                    });
                    console.error(error);
                }
            });
        }
    });
}

</script>
@endsection
