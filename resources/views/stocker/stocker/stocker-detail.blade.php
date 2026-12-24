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
            <div class="d-flex justify-content-between align-items-center">
                <h5 class="card-title fw-bold mb-0"><i class="fas fa-receipt fa-sm"></i> Detail Stocker</h5>
                <div>
                    <a href="{{ route('stocker') }}" class="btn btn-primary btn-sm">
                        <i class="fa fa-reply"></i> Kembali ke Stocker
                    </a>
                </div>
            </div>
        </div>
        <div class="card-body">
            @php
                $dataPartFormPrevious = $dataPartForm->where("waktu_selesai", "<", $dataSpreading->waktu_selesai)->sortByDesc("waktu_selesai")->first();
                $dataPartFormNext = $dataPartForm->where("waktu_selesai", ">", $dataSpreading->waktu_selesai)->sortBy("waktu_selesai")->first();
            @endphp
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    @if ($dataPartFormPrevious)
                        <a href="{{ route('show-stocker')."/".$dataPartFormPrevious->form_id }}" class="text-sb"><u><< Prev</u></a>
                    @endif
                </div>
                <div>
                    <select class="form-select form-select-sm" name="gotocut" id="gotocut" onchange="redirectToCut(this)">
                        @foreach ($dataPartForm->sortBy("waktu_selesai") as $dpf)
                            <option value="{{ route("show-stocker")."/".$dpf->form_id }}" {{ $dpf->form_id == $dataSpreading->form_cut_id ? "selected='true'" : "" }}>{{ $dpf->no_cut }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    @if ($dataPartFormNext)
                        <a href="{{ route('show-stocker')."/".$dataPartFormNext->form_id }}" class="text-sb"><u>Next >></u></a>
                    @endif
                </div>
            </div>
            <div class="d-flex justify-content-end gap-3 mb-3">
                <button type="button" class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#separate-qty-modal">
                    <i class="fa-solid fa-screwdriver-wrench fa-sm"></i> Separate Qty
                </button>
                <button type="button" class="btn btn-success btn-sm" onclick="countStockerUpdate()">
                    <i class="fa-solid fa-screwdriver-wrench fa-sm"></i> Range
                </button>
                <button type="button" class="btn btn-info btn-sm" onclick="rearrangeGroup('{{ $dataSpreading->id }}', '{{ $dataSpreading->no_form }}')">
                    <i class="fa-solid fa-screwdriver-wrench fa-sm"></i> Grouping
                </button>
                {{-- <button type="button" class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#size-qty-modal">
                    <i class="fa-solid fa-screwdriver-wrench fa-sm"></i> Size Qty
                </button> --}}
            </div>
            <form action="#" method="post" id="stocker-form">
                {{-- Stocker --}}
                <div class="row mb-3">
                    <div class="col-6 col-md-3">
                        <div class="mb-1">
                            <label class="form-label"><small>WS Number</small></label>
                            <input type="text" class="form-control form-control-sm" id="no_ws" name="no_ws" value="{{ $dataSpreading->ws }}" readonly>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="mb-1">
                            <label class="form-label"><small>Buyer</small></label>
                            <input type="text" class="form-control form-control-sm" id="buyer" name="buyer" value="{{ $dataSpreading->buyer }}" readonly>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="mb-1">
                            <label class="form-label"><small>Style</small></label>
                            <input type="text" class="form-control form-control-sm" id="style" name="style" value="{{ $dataSpreading->style }}" readonly>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="mb-1">
                            <label class="form-label"><small>Color</small></label>
                            <input type="text" class="form-control form-control-sm" id="color" name="color" value="{{ $dataSpreading->color }}" readonly>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="mb-1">
                            <label class="form-label"><small>Size</small></label>
                            <input type="text" class="form-control form-control-sm" id="size" name="size" value="{{ $dataSpreading->sizes }}" readonly>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="mb-1">
                            <label class="form-label"><small>Panel</small></label>
                            <input type="text" class="form-control form-control-sm" id="panel" name="panel" value="{{ $dataSpreading->panel }}" readonly>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="row">
                            <div class="col-12 col-md-12">
                                <div class="mb-1">
                                    <label class="form-label"><small>Part</small></label>
                                    <input type="text" class="form-control form-control-sm" id="part" name="part" value="{{ $dataSpreading->part }}" readonly>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="row">
                            <div class="col-12 col-md-12">
                                <div class="mb-1">
                                    <label class="form-label"><small>Status</small></label>
                                    <input type="text" class="form-control form-control-sm" id="part" name="part" value="{{ $dataSpreading->panel_status ? strtoupper($dataSpreading->panel_status)." PANEL" : "-"  }}" readonly>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-6">
                        <div class="row">
                            <div class="col-4 col-md-4">
                                <div class="mb-1">
                                    <label class="form-label"><small>Form Cut</small></label>
                                    <input type="hidden" id="form_cut_id" name="form_cut_id" value="{{ $dataSpreading->id }}" readonly>
                                    <input type="text" class="form-control form-control-sm" id="no_form_cut" name="no_form_cut" value="{{ $dataSpreading->no_form }}" readonly>
                                </div>
                            </div>
                            <div class="col-4 col-md-4">
                                <div class="mb-1">
                                    <label class="form-label"><small>Total Lembar</small></label>
                                    <input type="text" class="form-control form-control-sm" id="qty_ply_total" name="qty_ply_total" value="{{ $dataSpreading->total_lembar }}" readonly>
                                </div>
                            </div>
                            <div class="col-4 col-md-4">
                                <div class="mb-1">
                                    <label class="form-label"><small>No. Cut</small></label>
                                    <input type="text" class="form-control form-control-sm" id="no_cut" name="no_cut" value="{{ $dataSpreading->no_cut }}" readonly>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="mb-1">
                            <label class="form-label"><small>Tanggal Cutting</small></label>
                            <input type="date" class="form-control form-control-sm" id="tgl_form_cut" name="tgl_form_cut" value="{{ $dataSpreading->tgl_form_cut }}" readonly>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="mb-1">
                            <label class="form-label"><small>Catatan</small></label>
                            <textarea class="form-control form-control-sm" id="note" name="note" rows="2"></textarea>
                        </div>
                    </div>
                </div>
                <div class="mb-5">
                    <h5 class="fw-bold text-sb mb-3 ps-1">Print Stocker</h5>
                    <div class="card">
                        <div class="card-body">
                            @php
                                $index = 0;
                                $partIndex = 0;

                                $currentGroup = "";
                                $currentGroupStocker = 0;
                                $currentTotal = 0;
                                $currentBefore = 0;
                                $currentModifySize = collect(["so_det_id" => null, "group_stocker" => null, "difference_qty" => null]);

                                $currentModifySizeQty = $modifySizeQty->filter(function ($item) {
                                    return !is_null($item->group_stocker);
                                })->count();

                                $groupStockerList = [];

                                // ArrayObject, bukan array biasa : @include melewatkan variabel
                                // by value, jadi array biasa tidak akan membawa hasil push dari
                                // partial kembali ke sini.
                                $ratioOutputList = new \ArrayObject();

                                // Akumulasi qty aktual per part + size di form ini, dipakai sebagai qty sebelum
                                // group berikutnya (range tiap part bisa berbeda karena output per part).
                                // ArrayObject supaya hasil dari partial ikut terbawa ke sini.
                                $partQtyBefore = new \ArrayObject();
                            @endphp
                            @foreach ($dataSpreading->formCutInputDetails->where('status', '!=', 'not complete')->sortByDesc('group_roll')->sortByDesc('group_stocker') as $detail)
                                @if (!$detail->group_stocker)
                                {{-- Without group stocker condition --}}

                                    @if ($loop->first)
                                    {{-- Initial group --}}
                                        @php
                                            $currentGroup = $detail->group_roll;
                                            $currentGroupStocker = $detail->group_stocker;
                                            $currentNote = $dataGroupNotes->where("group_stocker", $currentGroupStocker)->where("type", "NORMAL")->first() ? $dataGroupNotes->where("group_stocker", $currentGroupStocker)->where("type", "NORMAL")->first()->notes : "";
                                        @endphp
                                    @endif

                                    @if ($detail->group_roll != $currentGroup)
                                        {{-- Create element when switching group --}}
                                        <div class="d-flex gap-3">
                                            <div class="mb-3">
                                                <label><small>Group</small></label>
                                                <input type="text" class="form-control form-control-sm" value="{{ preg_replace('/}/', '', $currentGroup) }}" readonly>
                                            </div>
                                            <div class="mb-3">
                                                <label><small>Qty</small></label>
                                                <input type="text" class="form-control form-control-sm" value="{{ $currentTotal }}" readonly>
                                            </div>
                                            <div class="mb-3">
                                                <label><small>Catatan</small></label>
                                                <input type="text" id="note_{{ $currentGroupStocker }}" name="note_{{ $currentGroupStocker }}" class="form-control form-control-sm" value="{{ $currentNote }}">
                                            </div>
                                        </div>
                                        @php
                                            array_push($groupStockerList, ["group_stocker" => $currentGroupStocker, "group_roll" => $currentGroup, "qty" => $currentTotal]);
                                        @endphp

                                        @if ($currentModifySizeQty > 0)
                                            @include('stocker.stocker.stocker-detail-part', ["modifySizeQtyStocker" => $modifySizeQty, "ratioOutputList" => $ratioOutputList])
                                        @else
                                            @include('stocker.stocker.stocker-detail-part', ["ratioOutputList" => $ratioOutputList])
                                        @endif
                                        @php
                                            $index += $dataRatio->count() * $dataPartDetail->count();
                                            $partIndex += $dataPartDetail->count();
                                        @endphp

                                        {{-- Change initial group --}}
                                        @php
                                            $currentBefore += $currentTotal;

                                            $currentGroup = $detail->group_roll;
                                            $currentGroupStocker = $detail->group_stocker;
                                            $currentNote = $dataGroupNotes->where("group_stocker", $currentGroupStocker)->where("type", "NORMAL")->first() ? $dataGroupNotes->where("group_stocker", $currentGroupStocker)->where("type", "NORMAL")->first()->notes : "";
                                            $currentTotal = $detail->lembar_gelaran;


                                            $currentModifySize = $modifySizeQty->where("group_stocker", $currentGroupStocker)->first() ? $modifySizeQty->where("group_stocker", $currentGroupStocker)->first()->difference_qty : 0;
                                        @endphp

                                        @if ($loop->last)
                                            {{-- Create last element when it comes to an end of this loop --}}
                                            <div class="d-flex gap-3">
                                                <div class="mb-3">
                                                    <label><small>Group</small></label>
                                                    <input type="text" class="form-control form-control-sm" value="{{ preg_replace('/}/', '', $currentGroup) }}" readonly>
                                                </div>
                                                <div class="mb-3">
                                                    <label><small>Qty</small></label>
                                                    <input type="text" class="form-control form-control-sm" value="{{ $currentTotal }}" readonly>
                                                </div>
                                                <div class="mb-3">
                                                    <label><small>Catatan</small></label>
                                                    <input type="text" id="note_{{ $currentGroupStocker }}" name="note_{{ $currentGroupStocker }}" class="form-control form-control-sm" value="{{ $currentNote }}">
                                                </div>
                                            </div>
                                            @php
                                                array_push($groupStockerList, ["group_stocker" => $currentGroupStocker, "group_roll" => $currentGroup, "qty" => $currentTotal]);
                                            @endphp

                                            @include('stocker.stocker.stocker-detail-part', ["modifySizeQtyStocker" => $modifySizeQty, "ratioOutputList" => $ratioOutputList])
                                            @php
                                                $index += $dataRatio->count() * $dataPartDetail->count();
                                                $partIndex += $dataPartDetail->count();
                                            @endphp
                                        @endif
                                    @else
                                        {{-- Accumulate when it still in the same group --}}
                                        @php
                                            $currentTotal += $detail->lembar_gelaran;
                                        @endphp

                                        {{-- Create last element when it comes to an end of this loop --}}
                                        @if ($loop->last)
                                            <div class="d-flex gap-3">
                                                <div class="mb-3">
                                                    <label><small>Group</small></label>
                                                    <input type="text" class="form-control form-control-sm" value="{{ preg_replace('/}/', '', $currentGroup) }}" readonly>
                                                </div>
                                                <div class="mb-3">
                                                    <label><small>Qty</small></label>
                                                    <input type="text" class="form-control form-control-sm" value="{{ $currentTotal }}" readonly>
                                                </div>
                                                <div class="mb-3">
                                                    <label><small>Catatan</small></label>
                                                    <input type="text" id="note_{{ $currentGroupStocker }}" name="note_{{ $currentGroupStocker }}" class="form-control form-control-sm" value="{{ $currentNote }}">
                                                </div>
                                            </div>
                                            @php
                                                array_push($groupStockerList, ["group_stocker" => $currentGroupStocker, "group_roll" => $currentGroup, "qty" => $currentTotal]);
                                            @endphp

                                            @include('stocker.stocker.stocker-detail-part', ["modifySizeQtyStocker" => $modifySizeQty, "ratioOutputList" => $ratioOutputList])
                                            @php
                                                $index += $dataRatio->count() * $dataPartDetail->count();
                                                $partIndex += $dataPartDetail->count();
                                            @endphp
                                        @endif
                                    @endif
                                @else
                                {{-- With group stocker condition --}}

                                    @if ($loop->first)
                                    {{-- Initial Group --}}
                                        @php
                                            $currentGroup = $detail->group_roll;
                                            $currentGroupStocker = $detail->group_stocker;
                                            $currentNote = $dataGroupNotes->where("group_stocker", $currentGroupStocker)->where("type", "NORMAL")->first() ? $dataGroupNotes->where("group_stocker", $currentGroupStocker)->where("type", "NORMAL")->first()->notes : "";
                                        @endphp
                                    @endif

                                    @if ($detail->group_stocker != $currentGroupStocker)
                                        {{-- Create element when switching group --}}
                                        <div class="d-flex gap-3">
                                            <div class="mb-3">
                                                <label><small>Group</small></label>
                                                <input type="text" class="form-control form-control-sm" value="{{ preg_replace('/}/', '', $currentGroup) }}" readonly>
                                            </div>
                                            <div class="mb-3">
                                                <label><small>Qty</small></label>
                                                <input type="text" class="form-control form-control-sm" value="{{ $currentTotal }}" readonly>
                                            </div>
                                            <div class="mb-3">
                                                <label><small>Catatan</small></label>
                                                <input type="text" id="note_{{ $currentGroupStocker }}" name="note_{{ $currentGroupStocker }}" class="form-control form-control-sm" value="{{ $currentNote }}">
                                            </div>
                                        </div>
                                        @php
                                            array_push($groupStockerList, ["group_stocker" => $currentGroupStocker, "group_roll" => $currentGroup, "qty" => $currentTotal]);
                                        @endphp

                                        @if ($currentModifySizeQty > 0)
                                            @include('stocker.stocker.stocker-detail-part', ["modifySizeQtyStocker" => $modifySizeQty, "ratioOutputList" => $ratioOutputList])
                                        @else
                                            @include('stocker.stocker.stocker-detail-part', ["ratioOutputList" => $ratioOutputList])
                                        @endif
                                        @php
                                            $index += $dataRatio->count() * $dataPartDetail->count();
                                            $partIndex += $dataPartDetail->count();
                                        @endphp

                                        {{-- Change initial group --}}
                                        @php
                                            $currentBefore += $currentTotal;

                                            $currentGroup = $detail->group_roll;
                                            $currentGroupStocker = $detail->group_stocker;
                                            $currentNote = $dataGroupNotes->where("group_stocker", $currentGroupStocker)->where("type", "NORMAL")->first() ? $dataGroupNotes->where("group_stocker", $currentGroupStocker)->where("type", "NORMAL")->first()->notes : "";
                                            $currentTotal = $detail->lembar_gelaran;
                                        @endphp

                                        {{-- Create last element when it comes to an end of this loop --}}
                                        @if ($loop->last)
                                            <div class="d-flex gap-3">
                                                <div class="mb-3">
                                                    <label><small>Group</small></label>
                                                    <input type="text" class="form-control form-control-sm" value="{{ preg_replace('/}/', '', $currentGroup) }}" readonly>
                                                </div>
                                                <div class="mb-3">
                                                    <label><small>Qty</small></label>
                                                    <input type="text" class="form-control form-control-sm" value="{{ $currentTotal }}" readonly>
                                                </div>
                                                <div class="mb-3">
                                                    <label><small>Catatan</small></label>
                                                    <input type="text" id="note_{{ $currentGroupStocker }}" name="note_{{ $currentGroupStocker }}" class="form-control form-control-sm" value="{{ $currentNote }}">
                                                </div>
                                            </div>
                                            @php
                                                array_push($groupStockerList, ["group_stocker" => $currentGroupStocker, "group_roll" => $currentGroup, "qty" => $currentTotal]);
                                            @endphp

                                            @include('stocker.stocker.stocker-detail-part', ["modifySizeQtyStocker" => $modifySizeQty, "ratioOutputList" => $ratioOutputList])
                                            @php
                                                $index += $dataRatio->count() * $dataPartDetail->count();
                                                $partIndex += $dataPartDetail->count();
                                            @endphp
                                        @endif
                                    @else
                                        {{-- Accumulate when it still in the group --}}
                                        @php
                                            $currentTotal += $detail->lembar_gelaran;
                                        @endphp

                                        @if ($loop->last)
                                        {{-- Create last element when it comes to an end of this loop --}}
                                            <div class="d-flex gap-3">
                                                <div class="mb-3">
                                                    <label><small>Group</small></label>
                                                    <input type="text" class="form-control form-control-sm" value="{{ preg_replace('/}/', '', $currentGroup) }}" readonly>
                                                </div>
                                                <div class="mb-3">
                                                    <label><small>Qty</small></label>
                                                    <input type="text" class="form-control form-control-sm" value="{{ $currentTotal }}" readonly>
                                                </div>
                                                <div class="mb-3">
                                                    <label><small>Catatan</small></label>
                                                    <input type="text" id="note_{{ $currentGroupStocker }}" name="note_{{ $currentGroupStocker }}" class="form-control form-control-sm" value="{{ $currentNote }}">
                                                </div>
                                            </div>
                                            @php
                                                array_push($groupStockerList, ["group_stocker" => $currentGroupStocker, "group_roll" => $currentGroup, "qty" => $currentTotal]);
                                            @endphp

                                            @include('stocker.stocker.stocker-detail-part', ["modifySizeQtyStocker" => $modifySizeQty, "ratioOutputList" => $ratioOutputList])
                                            @php
                                                $index += $dataRatio->count() * $dataPartDetail->count();
                                                $partIndex += $dataPartDetail->count();
                                            @endphp
                                        @endif
                                    @endif
                                @endif
                            @endforeach
                            @php
                                $groupRollList = array_column($groupStockerList, 'group_roll');
                            @endphp
                            @if (isset($dataRatioOutput) && $dataRatioOutput->count() > 0)
                                @php
                                    $orphanOutputs = $dataRatioOutput->where('qty_output_aktual', '>', 0)->whereNotIn('group_roll', $groupRollList)->groupBy('group_roll');
                                @endphp

                                @foreach ($orphanOutputs as $groupRoll => $outputs)
                                    @php
                                        // Set variabel untuk partial view
                                        $currentGroup = $groupRoll;
                                        $currentGroupStocker = $outputs->first()->group_stocker;
                                        $currentTotal = 0; // Qty tidak relevan karena diambil dari output
                                        $currentBefore = 0;
                                        $currentModifySize = collect();
                                    @endphp
                                    <div class="d-flex gap-3">
                                        <div class="mb-3">
                                            <label><small>Group (Tambahan)</small></label>
                                            <input type="text" class="form-control form-control-sm" value="{{ preg_replace('/}/', '', $currentGroup) }}" readonly>
                                        </div>
                                    </div>

                                    @include('stocker.stocker.stocker-detail-part-switching', ["modifySizeQtyStocker" => $modifySizeQty, "ratioOutputList" => $ratioOutputList, "orphanOutputs" => $outputs])
                                    @php
                                        $index += $dataRatio->count() * $dataPartDetail->count();
                                        $partIndex += $dataPartDetail->count();
                                    @endphp
                                @endforeach
                            @endif
                        </div>
                        <div class="d-flex justify-content-end p-3">
                            <button type="button" class="btn btn-danger btn-sm mb-3 w-auto" onclick="generateCheckedStocker()"><i class="fa fa-print"></i> Generate Checked Stocker</button>
                        </div>
                    </div>
                </div>
                {{-- Additional Stocker --}}
                <div class="mb-5">
                    <h5 class="text-sb-secondary fw-bold mb-3 ps-1">Additional Stocker</h5>
                    <div class="card">
                        <div class="card-body">
                            @if (!$dataAdditional)
                                <div class="d-flex justify-content-end">
                                    <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#additional-modal">
                                        <i class="fa-solid fa-plus fa-sm"></i> Add Additional Stocker
                                    </button>
                                </div>
                            @endif
                            @if ($dataAdditional)
                                <input type="hidden" value="{{ $dataAdditional->act_costing_ws }}" id="id_ws_add" readonly>
                                <div class="row my-3">
                                    <div class="col-md-3">
                                        <label><small>No. WS</small></label>
                                        <input type="text" class="form-control form-control-sm" value="{{ $dataAdditional->act_costing_ws }}" id="no_ws_add" name="no_ws_add" readonly>
                                    </div>
                                    <div class="col-md-3">
                                        <label><small>Style</small></label>
                                        <input type="text" class="form-control form-control-sm" value="{{ $dataAdditional->style }}" id="style_add" name="style_add" readonly>
                                    </div>
                                    <div class="col-md-3">
                                        <label><small>Color</small></label>
                                        <input type="text" class="form-control form-control-sm" value="{{ $dataAdditional->color }}" id="color_add" name="color_add" readonly>
                                    </div>
                                    <div class="col-md-3">
                                        <label><small>Panel</small></label>
                                        <input type="text" class="form-control form-control-sm" value="{{ $dataAdditional->panel }}" id="panel_add" name="panel_add" readonly>
                                    </div>
                                </div>
                                <hr style="margin-top: 1rem; margin-bottom: 1rem; border: 1px; border-top-width: 1px; border-top-style: none; border-top-color: currentcolor; border-top: 1px solid rgb(149, 149, 149);">
                                @php
                                    $indexAdditional = 0;
                                    $partIndexAdditional = 0;

                                    $currentGroupAdditional = "";
                                    $currentGroupStockerAdditional = 0;
                                    $currentTotalAdditional = 0;
                                    $currentBeforeAdditional = 0;

                                    $currentModifySizeAdditional = collect(["so_det_id" => null, "group_stocker" => null, "difference_qty" => null]);

                                    $currentModifySizeQtyAdditional = $modifySizeQty->filter(function ($item) {
                                        return !is_null($item->group_stocker);
                                    })->count();
                                @endphp
                                @foreach ($dataSpreading->formCutInputDetails->where('status', '!=', 'not complete')->sortByDesc('group_roll')->sortByDesc('group_stocker') as $detail)
                                    @if (!$detail->group_stocker)
                                    {{-- Without group stocker condition --}}

                                        @if ($loop->first)
                                        {{-- Initial group --}}
                                            @php
                                                $currentGroupAdditional = $detail->group_roll;
                                                $currentGroupStockerAdditional = $detail->group_stocker;
                                                $currentNoteAdditional = $dataGroupNotes->where("group_stocker", $currentGroupStockerAdditional)->where("type", "ADDITIONAL")->where("type", "ADDITIONAL")->first() ? $dataGroupNotes->where("group_stocker", $currentGroupStockerAdditional)->where("type", "ADDITIONAL")->where("type", "ADDITIONAL")->first()->notes : "";
                                            @endphp
                                        @endif

                                        @if ($detail->group_roll != $currentGroupAdditional)
                                            {{-- Create element when switching group --}}
                                            <div class="d-flex gap-3">
                                                <div class="mb-3">
                                                    <label><small>Group</small></label>
                                                    <input type="text" class="form-control form-control-sm" value="{{ $currentGroupAdditional }}" readonly>
                                                </div>
                                                <div class="mb-3">
                                                    <label><small>Qty</small></label>
                                                    <input type="text" class="form-control form-control-sm" value="{{ $currentTotalAdditional }}" readonly>
                                                </div>
                                                <div class="mb-3">
                                                    <label><small>Catatan</small></label>
                                                    <input type="text" id="note_add_{{ $currentGroupStockerAdditional }}" name="note_add_{{ $currentGroupStockerAdditional }}" class="form-control form-control-sm" value="{{ $currentNoteAdditional }}">
                                                </div>
                                            </div>

                                            @if ($currentModifySizeQtyAdditional > 0)
                                                @include('stocker.stocker.stocker-detail-part-additional', ["modifySizeQtyStocker" => $modifySizeQty, "ratioOutputList" => $ratioOutputList])
                                            @else
                                                @include('stocker.stocker.stocker-detail-part-additional', ["ratioOutputList" => $ratioOutputList])
                                            @endif
                                            @php
                                                $indexAdditional += $dataRatioAdditional->count() * $dataPartDetailAdditional->count();
                                                $partIndexAdditional += $dataPartDetailAdditional->count();
                                            @endphp

                                            {{-- Change initial group --}}
                                            @php
                                                $currentBeforeAdditional += $currentTotal;

                                                $currentGroupAdditional = $detail->group_roll;
                                                $currentGroupStockerAdditional = $detail->group_stocker;
                                                $currentNoteAdditional = $dataGroupNotes->where("group_stocker", $currentGroupStockerAdditional)->where("type", "ADDITIONAL")->first() ? $dataGroupNotes->where("group_stocker", $currentGroupStockerAdditional)->where("type", "ADDITIONAL")->first()->notes : "";
                                                $currentTotalAdditional = $detail->lembar_gelaran;
                                            @endphp

                                            @if ($loop->last)
                                                {{-- Create last element when it comes to an end of this loop --}}
                                                <div class="d-flex gap-3">
                                                    <div class="mb-3">
                                                        <label><small>Group</small></label>
                                                        <input type="text" class="form-control form-control-sm" value="{{ $currentGroupAdditional }}" readonly>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label><small>Qty</small></label>
                                                        <input type="text" class="form-control form-control-sm" value="{{ $currentTotalAdditional }}" readonly>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label><small>Catatan</small></label>
                                                        <input type="text" id="note_add_{{ $currentGroupStockerAdditional }}" name="note_add_{{ $currentGroupStockerAdditional }}" class="form-control form-control-sm" value="{{ $currentNoteAdditional }}">
                                                    </div>
                                                </div>

                                                @include('stocker.stocker.stocker-detail-part-additional', ["modifySizeQtyStocker" => $modifySizeQty, "ratioOutputList" => $ratioOutputList])
                                                @php
                                                    $indexAdditional += $dataRatioAdditional->count() * $dataPartDetailAdditional->count();
                                                    $partIndexAdditional += $dataPartDetailAdditional->count();
                                                @endphp
                                            @endif
                                        @else
                                            {{-- Accumulate when it still in the same group --}}
                                            @php
                                                $currentTotalAdditional += $detail->lembar_gelaran;
                                            @endphp

                                            {{-- Create last element when it comes to an end of this loop --}}
                                            @if ($loop->last)
                                                <div class="d-flex gap-3">
                                                    <div class="mb-3">
                                                        <label><small>Group</small></label>
                                                        <input type="text" class="form-control form-control-sm" value="{{ $currentGroupAdditional }}" readonly>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label><small>Qty</small></label>
                                                        <input type="text" class="form-control form-control-sm" value="{{ $currentTotalAdditional }}" readonly>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label><small>Catatan</small></label>
                                                        <input type="text" id="note_add_{{ $currentGroupStockerAdditional }}" name="note_add_{{ $currentGroupStockerAdditional }}" class="form-control form-control-sm" value="{{ $currentNoteAdditional }}">
                                                    </div>
                                                </div>

                                                @include('stocker.stocker.stocker-detail-part-additional', ["modifySizeQtyStocker" => $modifySizeQty, "ratioOutputList" => $ratioOutputList])
                                                @php
                                                    $indexAdditional += $dataRatioAdditional->count() * $dataPartDetailAdditional->count();
                                                    $partIndexAdditional += $dataPartDetailAdditional->count();
                                                @endphp
                                            @endif
                                        @endif
                                    @else
                                    {{-- With group stocker condition --}}

                                        @if ($loop->first)
                                        {{-- Initial Group --}}
                                            @php
                                                $currentGroupAdditional = $detail->group_roll;
                                                $currentGroupStockerAdditional = $detail->group_stocker;
                                                $currentNoteAdditional = $dataGroupNotes->where("group_stocker", $currentGroupStockerAdditional)->where("type", "ADDITIONAL")->first() ? $dataGroupNotes->where("group_stocker", $currentGroupStockerAdditional)->where("type", "ADDITIONAL")->first()->notes : "";
                                            @endphp
                                        @endif

                                        @if ($detail->group_stocker != $currentGroupStockerAdditional)
                                            {{-- Create element when switching group --}}
                                            <div class="d-flex gap-3">
                                                <div class="mb-3">
                                                    <label><small>Group</small></label>
                                                    <input type="text" class="form-control form-control-sm" value="{{ $currentGroupAdditional }}" readonly>
                                                </div>
                                                <div class="mb-3">
                                                    <label><small>Qty</small></label>
                                                    <input type="text" class="form-control form-control-sm" value="{{ $currentTotalAdditional }}" readonly>
                                                </div>
                                                <div class="mb-3">
                                                    <label><small>Catatan</small></label>
                                                    <input type="text" id="note_add_{{ $currentGroupStockerAdditional }}" name="note_add_{{ $currentGroupStockerAdditional }}" class="form-control form-control-sm" value="{{ $currentNoteAdditional }}">
                                                </div>
                                            </div>

                                            @if ($currentModifySizeQtyAdditional > 0)
                                                @include('stocker.stocker.stocker-detail-part-additional', ["modifySizeQtyStocker" => $modifySizeQty, "ratioOutputList" => $ratioOutputList])
                                            @else
                                                @include('stocker.stocker.stocker-detail-part-additional', ["ratioOutputList" => $ratioOutputList])
                                            @endif
                                            @php
                                                $indexAdditional += $dataRatioAdditional->count() * $dataPartDetailAdditional->count();
                                                $partIndexAdditional += $dataPartDetailAdditional->count();
                                            @endphp

                                            {{-- Change initial group --}}
                                            @php
                                                $currentBeforeAdditional += $currentTotalAdditional;

                                                $currentGroupAdditional = $detail->group_roll;
                                                $currentGroupStockerAdditional = $detail->group_stocker;
                                                $currentNoteAdditional = $dataGroupNotes->where("group_stocker", $currentGroupStockerAdditional)->where("type", "ADDITIONAL")->first() ? $dataGroupNotes->where("group_stocker", $currentGroupStockerAdditional)->where("type", "ADDITIONAL")->first()->notes : "";
                                                $currentTotalAdditional = $detail->lembar_gelaran;
                                            @endphp

                                            {{-- Create last element when it comes to an end of this loop --}}
                                            @if ($loop->last)
                                                <div class="d-flex gap-3">
                                                    <div class="mb-3">
                                                        <label><small>Group</small></label>
                                                        <input type="text" class="form-control form-control-sm" value="{{ $currentGroupAdditional }}" readonly>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label><small>Qty</small></label>
                                                        <input type="text" class="form-control form-control-sm" value="{{ $currentTotalAdditional }}" readonly>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label><small>Catatan</small></label>
                                                        <input type="text" id="note_add_{{ $currentGroupStockerAdditional }}" name="note_add_{{ $currentGroupStockerAdditional }}" class="form-control form-control-sm" value="{{ $currentNoteAdditional }}">
                                                    </div>
                                                </div>

                                                @include('stocker.stocker.stocker-detail-part-additional', ["modifySizeQtyStocker" => $modifySizeQty, "ratioOutputList" => $ratioOutputList])
                                                @php
                                                    $indexAdditional += $dataRatioAdditional->count() * $dataPartDetailAdditional->count();
                                                    $partIndexAdditional += $dataPartDetailAdditional->count();
                                                @endphp
                                            @endif
                                        @else
                                            {{-- Accumulate when it still in the group --}}
                                            @php
                                                $currentTotalAdditional += $detail->lembar_gelaran;
                                            @endphp

                                            @if ($loop->last)
                                            {{-- Create last element when it comes to an end of this loop --}}
                                                <div class="d-flex gap-3">
                                                    <div class="mb-3">
                                                        <label><small>Group</small></label>
                                                        <input type="text" class="form-control form-control-sm" value="{{ $currentGroupAdditional }}" readonly>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label><small>Qty</small></label>
                                                        <input type="text" class="form-control form-control-sm" value="{{ $currentTotalAdditional }}" readonly>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label><small>Catatan</small></label>
                                                        <input type="text" id="note_add_{{ $currentGroupStockerAdditional }}" name="note_add_{{ $currentGroupStockerAdditional }}" class="form-control form-control-sm" value="{{ $currentNoteAdditional }}">
                                                    </div>
                                                </div>

                                                @include('stocker.stocker.stocker-detail-part-additional', ["modifySizeQtyStocker" => $modifySizeQty, "ratioOutputList" => $ratioOutputList])
                                                @php
                                                    $indexAdditional += $dataRatio->count() * $dataPartDetailAdditional->count();
                                                    $partIndexAdditional += $dataPartDetailAdditional->count();
                                                @endphp
                                            @endif
                                        @endif
                                    @endif
                                @endforeach
                            @endif
                        </div>
                        <div class="d-flex justify-content-end p-3">
                            <button type="button" class="btn btn-no btn-sm mb-3 w-auto" onclick="generateCheckedStockerAdd()"><i class="fa fa-print"></i> Generate Checked Stocker Additional</button>
                        </div>
                    </div>
                </div>

                {{-- Numbering --}}
                <div class="mb-5">
                    <h5 class="fw-bold mb-3 ps-1">Print Numbering</h5>
                    <div class="table-responsive">
                        <table class="table table-bordered table" id="table-ratio-numbering">
                            <thead>
                                <th>Size</th>
                                <th>Ratio</th>
                                <th>Qty Cut</th>
                                <th>Range Awal</th>
                                <th>Range Akhir</th>
                                <th>Generated</th>
                                <th>Print Numbering</th>
                            </thead>
                            <tbody>
                                @foreach ($dataRatio as $ratio)
                                    @php
                                        $qty = intval($ratio->ratio) * intval($dataSpreading->total_lembar);

                                        if (isset($modifySizeQty) && $modifySizeQty) {
                                            $modifyThis = $modifySizeQty->where("so_det_id", $ratio->so_det_id)->first();

                                            if ($modifyThis) {
                                                $qty=$modifyThis->modified_qty;
                                            }
                                        }

                                        if ($qty > 0) :
                                            $numberingThis = $dataNumbering ? $dataNumbering->where("so_det_id", $ratio->so_det_id)->where("no_cut", $dataSpreading->no_cut)->where("color", $dataSpreading->color)->filter(function ($item) { return $item->ratio > 0 || $item->difference_qty > 0; })->first() : null;
                                            $numberingBefore = $dataNumbering ? $dataNumbering->where("so_det_id", $ratio->so_det_id)->where("no_cut", "<", $dataSpreading->no_cut)->where("color", $dataSpreading->color)->sortByDesc('no_cut')->filter(function ($item) { return $item->ratio > 0 || $item->difference_qty > 0; })->first() : null;

                                            $rangeAwal = ($dataSpreading->no_cut > 1 ? ($numberingBefore ? ($numberingBefore->numbering_id != null ? $numberingBefore->range_akhir + 1 : "-") : 1) : 1);
                                            $rangeAkhir = ($dataSpreading->no_cut > 1 ? ($numberingBefore ? ($numberingBefore->numbering_id != null ? $numberingBefore->range_akhir + $qty : "-") : $qty) : $qty);

                                            $numGeneratable = true;
                                    @endphp
                                            <tr>
                                                <input type="hidden" name="ratio[{{ $index }}]" id="ratio_{{ $index }}" value="{{ $ratio->ratio }}">
                                                <input type="hidden" name="so_det_id[{{ $index }}]" id="so_det_id_{{ $index }}" value="{{ $ratio->so_det_id }}">
                                                <input type="hidden" name="size[{{ $index }}]" id="size_{{ $index }}" value="{{ $ratio->size }}">
                                                <input type="hidden" name="qty_cut[{{ $index }}]" id="qty_cut_{{ $index }}" value="{{ $qty }}">
                                                <input type="hidden" name="range_awal[{{ $index }}]" id="range_awal_{{ $index }}" value="{{ $rangeAwal }}">
                                                <input type="hidden" name="range_akhir[{{ $index }}]" id="range_akhir_{{ $index }}" value="{{ $rangeAkhir }}">

                                                <td>{{ $ratio->size_dest}}</td>
                                                <td>{{ $ratio->ratio }}</td>
                                                <td>{{ (intval($ratio->ratio) * intval($dataSpreading->total_lembar)) != $qty ? $qty." (".(intval($ratio->ratio) * intval($dataSpreading->total_lembar))."".(($qty - (intval($ratio->ratio) * intval($dataSpreading->total_lembar))) > 0 ? "+".($qty - (intval($ratio->ratio) * intval($dataSpreading->total_lembar))) : ($qty - (intval($ratio->ratio) * intval($dataSpreading->total_lembar)))).")" : $qty }}</td>
                                                <td>{{ $rangeAwal }}</td>
                                                <td>{{ $rangeAkhir }}</td>
                                                <td>
                                                    @if ($dataSpreading->no_cut > 1)
                                                        @if ($numberingBefore)
                                                            @if ($numberingBefore->numbering_id != null)
                                                                @if ($numberingThis && $numberingThis->numbering_id != null)
                                                                    <i class="fa fa-check"></i>
                                                                @else
                                                                    <i class="fa fa-times"></i>
                                                                @endif
                                                            @else
                                                                @php $numGeneratable = false; @endphp
                                                                <i class="fa fa-minus"></i>
                                                            @endif
                                                        @else
                                                            @if ($numberingThis && $numberingThis->numbering_id != null)
                                                                <i class="fa fa-check"></i>
                                                            @else
                                                                <i class="fa fa-times"></i>
                                                            @endif
                                                        @endif
                                                    @else
                                                        @if ($numberingThis && $numberingThis->numbering_id != null)
                                                            <i class="fa fa-check"></i>
                                                        @else
                                                            <i class="fa fa-times"></i>
                                                        @endif
                                                    @endif
                                                <td>
                                                    <div class="d-flex gap-3">
                                                        <button type="button" class="btn btn-sm btn-danger" onclick="printNumbering({{ $index }});" {{ $numGeneratable ? '' : 'disabled' }}>
                                                            <i class="fa fa-print fa-s"></i> {{-- Numbering --}}
                                                        </button>
                                                        {{-- <button type="button" class="btn btn-sm btn-primary" onclick="printNumbering({{ $index }}, 'month_count');" {{ $numGeneratable ? '' : 'disabled' }}>
                                                            <i class="fa fa-print fa-s"></i> Month Count
                                                        </button> --}}
                                                        <div class="form-check mt-1 mb-0">
                                                            <input class="form-check-input generate-num-check" type="checkbox" name="generate_num[{{ $index }}]" id="generate_num_{{ $index }}" value="{{ $ratio->so_det_id }}" {{ $numGeneratable ? '' : 'disabled' }}>
                                                            <label class="form-check-label" for="flexCheckDefault">
                                                                Select
                                                            </label>
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                    @php
                                            $index++;
                                        endif;
                                    @endphp
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="d-flex justify-content-end gap-3 p-3">
                        <button type="button" class="btn btn-danger btn-sm w-auto" onclick="generateCheckedNumbering()"><i class="fa fa-print"></i> Generate Numbering</button>
                        {{-- <button type="button" class="btn btn-primary btn-sm w-auto" onclick="generateCheckedNumbering('month_count')"><i class="fa fa-print"></i> Generate Month Count</button>
                        <button type="button" class="btn btn-sb btn-sm w-auto" onclick="generateCheckedNumbering('both')"><i class="fa fa-print"></i> Generate All</button> --}}
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Modify Size Qty --}}
    {{-- Overview stock part complement : form cutting part sumber vs stocker part complement --}}
    <div class="modal fade" tabindex="-1" id="complement-stock-modal">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-sb">
                    <h5 class="modal-title"><i class="fa-solid fa-layer-group"></i> Stock Complement <span id="complement-stock-title" class="fw-normal"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="complement-stock-summary" class="mb-3"></div>
                    <div class="row g-3">
                        <div class="col-md-5">
                            <h6 class="fw-bold text-sb mb-2">Cutting <span id="complement-stock-source" class="text-muted fw-normal"></span></h6>
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered text-nowrap mb-0">
                                    <thead>
                                        <tr>
                                            <th>No. Form</th>
                                            <th>No. Cut</th>
                                            <th>Tanggal</th>
                                            <th class="text-end">Qty</th>
                                        </tr>
                                    </thead>
                                    <tbody id="complement-stock-cutting"></tbody>
                                </table>
                            </div>
                        </div>
                        <div class="col-md-7">
                            <h6 class="fw-bold text-sb mb-2">Stocker</h6>
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered text-nowrap mb-0">
                                    <thead>
                                        <tr>
                                            <th>Stocker</th>
                                            <th>No. Form</th>
                                            <th>No. Cut</th>
                                            <th>Panel / Part</th>
                                            <th>Range</th>
                                            <th class="text-end">Qty</th>
                                        </tr>
                                    </thead>
                                    <tbody id="complement-stock-stocker"></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-danger btn-sm" data-bs-dismiss="modal"><i class="fa-solid fa-times fa-sm"></i> Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal" tabindex="-1" id="size-qty-modal">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-sb">
                    <h5 class="modal-title"><i class="fa-solid fa-expand"></i> Modify Size Qty</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form action="#" method="post" id="mod-size-qty-form">
                        <div id="mod-size-table-container">
                            <div class="table-responsive">
                                <table class="table table-bordered table" id="table-ratio-numbering-mod">
                                    <thead>
                                        <th>Size</th>
                                        <th>Ratio</th>
                                        <th>Qty Cut</th>
                                        <th>Range Awal</th>
                                        <th>Range Akhir</th>
                                        <th>Catatan</th>
                                        <th>Group</th>
                                    </thead>
                                    <tbody>
                                        @foreach ($dataRatio as $ratio)
                                            @php
                                                $qty = intval($ratio->ratio) * intval($dataSpreading->total_lembar);

                                                $numberingThis = $dataNumbering ? $dataNumbering->where("so_det_id", $ratio->so_det_id)->where("no_cut", $dataSpreading->no_cut)->where("color", $dataSpreading->color)->where("ratio", ">", "0")->first() : null;
                                                $numberingBefore = $dataNumbering ? $dataNumbering->where("so_det_id", $ratio->so_det_id)->where("no_cut", "<", $dataSpreading->no_cut)->where("color", $dataSpreading->color)->where("ratio", ">", "0")->sortByDesc('no_cut')->first() : null;

                                                $rangeAwal = ($dataSpreading->no_cut > 1 ? ($numberingBefore ? ($numberingBefore->numbering_id != null ? $numberingBefore->range_akhir + 1 : "-") : ($qty > 0 ? 1 : '-')) : ($qty > 0 ? 1 : '-'));
                                                $rangeAkhir = ($dataSpreading->no_cut > 1 ? ($numberingBefore ? ($numberingBefore->numbering_id != null ? $numberingBefore->range_akhir + $qty : "-") : ($qty > 0 ? $qty : '-')) : ($qty > 0 ? $qty : '-'));

                                                $numGeneratable = true;
                                            @endphp
                                            <tr>
                                                <td>{{ $ratio->size_dest}}</td>
                                                <td>{{ $ratio->ratio }}</td>
                                                <td>
                                                    <input class="form-control form-control-sm" type="number" name="mod_qty_cut[{{ $index }}]" id="mod_qty_cut_{{ $index }}" data-original-value="{{ $ratio->ratio * (count($groupStockerList) > 0 && count($groupStockerList) && $groupStockerList[count($groupStockerList)-1] ? $groupStockerList[count($groupStockerList)-1]['qty'] : 0) }}" value="{{ $ratio->ratio * (count($groupStockerList) > 0 && count($groupStockerList) && $groupStockerList[count($groupStockerList)-1] ? $groupStockerList[count($groupStockerList)-1]['qty'] : 0) }}" onchange="modifyQty(this, {{ $index }});">
                                                </td>
                                                <td id="mod_range_awal_view_{{ $index }}">{{ $rangeAwal }}</td>
                                                <td id="mod_range_akhir_view_{{ $index }}">{{ ($rangeAkhir >= $rangeAwal ? $rangeAkhir : $rangeAwal) }}</td>
                                                <td>
                                                    <input class="form-control form-control-sm" type="text" name="mod_note[{{ $index }}]" id="mod_note_{{ $index }}" value="">
                                                </td>
                                                <td>
                                                    <select class="form-select form-select-sm" name="mod_group_stocker[{{ $index }}]" id="mod_group_stocker_{{ $index }}" onchange="modifyGroupStocker(this, {{ $index }});">
                                                        @foreach ($groupStockerList as $groupStocker)
                                                            @if ($loop->index == (count($groupStockerList)-1))
                                                                <option value="{{ $groupStocker['group_stocker'] }}" data-qty="{{ $groupStocker['qty'] }}" selected>{{ $groupStocker['group_stocker'] }}</option>
                                                            @else
                                                                <option value="{{ $groupStocker['group_stocker'] }}" data-qty="{{ $groupStocker['qty'] }}">{{ $groupStocker['group_stocker'] }}</option>
                                                            @endif
                                                        @endforeach
                                                    </select>
                                                </td>
                                            </tr>

                                            <input type="hidden" name="mod_original_qty[{{ $index }}]" id="mod_original_qty_{{ $index }}" data-original-value="{{ $ratio->ratio * (count($groupStockerList) && $groupStockerList[count($groupStockerList)-1] ? $groupStockerList[count($groupStockerList)-1]['qty'] : 0) }}" value="{{ $ratio->ratio * (count($groupStockerList) && $groupStockerList[count($groupStockerList)-1] ? $groupStockerList[count($groupStockerList)-1]['qty'] : 0) }}" value="{{ $ratio->ratio * (count($groupStockerList) && $groupStockerList[count($groupStockerList)-1] ? $groupStockerList[count($groupStockerList)-1]['qty'] : 0) }}">
                                            <input type="hidden" name="mod_difference_qty[{{ $index }}]" id="mod_difference_qty_{{ $index }}" value="{{ 0 }}">
                                            <input type="hidden" name="mod_ratio[{{ $index }}]" id="mod_ratio_{{ $index }}" value="{{ $ratio->ratio }}">
                                            <input type="hidden" name="mod_so_det_id[{{ $index }}]" id="mod_so_det_id_{{ $index }}" value="{{ $ratio->so_det_id }}">
                                            <input type="hidden" name="mod_size[{{ $index }}]" id="mod_size_{{ $index }}" value="{{ $ratio->size }}">
                                            <input type="hidden" name=" [{{ $index }}]" id="mod_range_awal_{{ $index }}" value="{{ $rangeAwal }}">
                                            <input type="hidden" name="mod_range_akhir[{{ $index }}]" id="mod_range_akhir_{{ $index }}" value="{{ $rangeAkhir }}">
                                            @php
                                                $index++;
                                            @endphp
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <button type="button" class="btn btn-sb mb-3" id="add-mod-button"><i class="fa fa-plus"></i> Add Mod</button>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="fa-solid fa-times fa-sm"></i> Tutup</button>
                    <button type="button" class="btn btn-success" onclick="submitModifyQty()"><i class="fa-solid fa-save fa-sm"></i> Simpan</button>
                </div>
            </div>
        </div>
    </div>

    {{-- Additional Modal --}}
    <div class="modal" id="additional-modal">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-sb">
                    <h5 class="modal-title"><i class="fa-solid fa-plus"></i> Add Additional Stocker</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form method="post" action="{{ route('submit-stocker-add') }}" id="add-additional-stocker-form">
                        <input type="hidden" id="add_form_cut_id" name="add_form_cut_id" value="{{ $dataSpreading->id }}">
                        <input type="hidden" id="add_no_form" name="add_no_form" value="{{ $dataSpreading->no_form }}">
                        <input type="hidden" class="form-control" id="add_ws_ws" name="add_ws_ws" readonly>
                        <div class="row">
                            <div class="col-6 col-md-3">
                                <div class="mb-1">
                                    <div class="form-group">
                                        <label><small>No. WS</small></label>
                                        <select class="form-control select2bs4" id="add_ws" name="add_ws" style="width: 100%;">
                                            <option selected="selected" value="">Pilih WS</option>
                                            @foreach ($orders as $order)
                                                <option value="{{ $order->id }}">
                                                    {{ $order->kpno }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="mb-1">
                                    <label class="form-label"><small>Buyer</small></label>
                                    <input type="text" class="form-control" id="add_buyer" name="add_buyer" readonly>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="mb-1">
                                    <label class="form-label"><small>Style</small></label>
                                    <input type="text" class="form-control" id="add_style" name="add_style" readonly>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="mb-1">
                                    <div class="form-group">
                                        <label><small>Color</small></label>
                                        <select class="form-control select2bs4" id="add_color" name="add_color" style="width: 100%;">
                                            <option selected="selected" value="">Pilih Color</option>
                                            {{-- select 2 option --}}
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="mb-1">
                                    <div class="form-group">
                                        <label><small>Panel</small></label>
                                        <select class="form-control select2bs4" id="add_panel_id" name="add_panel_id" style="width: 100%;" >
                                            <option selected="selected" value="">Pilih Panel</option>
                                            {{-- select 2 option --}}
                                        </select>
                                        <input type="hidden" class="form-control readonly d-none" id="add_panel" name="add_panel">
                                    </div>
                                </div>
                            </div>
                            <div class="col-12 mt-2">
                                <div id="additional-size-alert" class="alert alert-warning d-none py-2 px-3 mb-2 small">
                                    <i class="fa-solid fa-triangle-exclamation"></i>
                                    <span id="additional-size-alert-text"></span>
                                </div>
                            </div>
                            <div class="table-responsive">
                                <table id="orderQtyDatatable" class="table table-sm table-bordered table-hover align-middle w-100">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="text-center">WS</th>
                                            <th class="text-center">Color</th>
                                            <th class="text-center">Size</th>
                                            <th>Size Input</th>
                                            <th>So Det Id</th>
                                            <th class="text-center" style="width: 120px;">Ratio</th>
                                            <th class="text-center" style="width: 140px;">Cut Qty</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    </tbody>
                                    <tfoot class="table-light">
                                        <tr>
                                            <th></th>
                                            <th></th>
                                            <th class="text-end">Total</th>
                                            <th class="d-none"></th>
                                            <th class="d-none"></th>
                                            <th id="total_ratio" class="text-center fw-bold"></th>
                                            <th id="total_cut_qty" class="text-center fw-bold"></th>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                            <input type="hidden" class="form-control" id="jumlah_so_det" name="jumlah_so_det" readonly>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="fa-solid fa-times fa-sm"></i> Tutup</button>
                    <button type="button" class="btn btn-success" onclick="submitAdditionalStocker()"><i class="fa-solid fa-save fa-sm"></i> Simpan</button>
                </div>
            </div>
        </div>
    </div>

    {{-- Separate Stocker Qty --}}
    <div class="modal" tabindex="-1" id="separate-qty-modal">
        <div class="modal-dialog modal-dialog-scrollable modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-sb">
                    <h5 class="modal-title"><i class="fa-solid fa-expand"></i> Separate Qty</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form action="#" method="post" id="separate-qty-form">
                        @php
                            $indexSeparate = 0;

                            // Ratio output untuk modal separate dihitung terpisah, karena
                            // $ratioOutputList sudah dihabiskan oleh tabel stocker utama
                            $ratioOutputListSeparate = new \ArrayObject();

                            $currentGroupSeparate = "";
                            $currentGroupStockerSeparate = 0;
                            $currentTotalSeparate = 0;
                            $currentBeforeSeparate = 0;
                        @endphp
                        @foreach ($dataSpreading->formCutInputDetails->where('status', '!=', 'not complete')->sortByDesc('group_roll')->sortByDesc('group_stocker') as $detail)
                            @if (!$detail->group_stocker)
                            {{-- Without group stocker condition --}}

                                @if ($loop->first)
                                {{-- Initial group --}}
                                    @php
                                        $currentGroupSeparate = $detail->group_roll;
                                        $currentGroupStockerSeparate = $detail->group_stocker;
                                    @endphp
                                @endif

                                @if ($detail->group_roll != $currentGroupSeparate)
                                    {{-- Create element when switching group --}}
                                    <div class="d-flex gap-3">
                                        <div class="mb-3">
                                            <label><small>Group</small></label>
                                            <input type="text" class="form-control form-control-sm" value="{{ $currentGroupSeparate }}" readonly>
                                        </div>
                                        <div class="mb-3">
                                            <label><small>Qty</small></label>
                                            <input type="text" class="form-control form-control-sm" value="{{ $currentTotalSeparate }}" readonly>
                                        </div>
                                    </div>

                                    @include('stocker.stocker.stocker-detail-separate', ["modifySizeQtyStocker" => $modifySizeQty, "ratioOutputList" => $ratioOutputListSeparate])
                                    @php
                                        $indexSeparate += $dataRatio->count();
                                    @endphp

                                    {{-- Change initial group --}}
                                    @php
                                        $currentBeforeSeparate += $currentTotalSeparate;

                                        $currentGroupSeparate = $detail->group_roll;
                                        $currentGroupStockerSeparate = $detail->group_stocker;
                                        $currentTotalSeparate = $detail->lembar_gelaran;
                                    @endphp

                                    @if ($loop->last)
                                        {{-- Create last element when it comes to an end of this loop --}}
                                        <div class="d-flex gap-3">
                                            <div class="mb-3">
                                                <label><small>Group</small></label>
                                                <input type="text" class="form-control form-control-sm" value="{{ $currentGroupSeparate }}" readonly>
                                            </div>
                                            <div class="mb-3">
                                                <label><small>Qty</small></label>
                                                <input type="text" class="form-control form-control-sm" value="{{ $currentTotalSeparate }}" readonly>
                                            </div>
                                        </div>

                                        @include('stocker.stocker.stocker-detail-separate', ["modifySizeQtyStocker" => $modifySizeQty, "ratioOutputList" => $ratioOutputListSeparate])
                                        @php
                                            $indexSeparate += $dataRatio->count();
                                        @endphp
                                    @endif
                                @else
                                    {{-- Accumulate when it still in the same group --}}
                                    @php
                                        $currentTotalSeparate += $detail->lembar_gelaran;
                                    @endphp

                                    {{-- Create last element when it comes to an end of this loop --}}
                                    @if ($loop->last)
                                        <div class="d-flex gap-3">
                                            <div class="mb-3">
                                                <label><small>Group</small></label>
                                                <input type="text" class="form-control form-control-sm" value="{{ $currentGroupSeparate }}" readonly>
                                            </div>
                                            <div class="mb-3">
                                                <label><small>Qty</small></label>
                                                <input type="text" class="form-control form-control-sm" value="{{ $currentTotalSeparate }}" readonly>
                                            </div>
                                        </div>

                                        @include('stocker.stocker.stocker-detail-separate', ["modifySizeQtyStocker" => $modifySizeQty, "ratioOutputList" => $ratioOutputListSeparate])
                                        @php
                                            $indexSeparate += $dataRatio->count();
                                        @endphp
                                    @endif
                                @endif
                            @else
                            {{-- With group stocker condition --}}

                                @if ($loop->first)
                                {{-- Initial Group --}}
                                    @php
                                        $currentGroupSeparate = $detail->group_roll;
                                        $currentGroupStockerSeparate = $detail->group_stocker;
                                    @endphp
                                @endif

                                @if ($detail->group_stocker != $currentGroupStockerSeparate)
                                    {{-- Create element when switching group --}}
                                    <div class="d-flex gap-3">
                                        <div class="mb-3">
                                            <label><small>Group</small></label>
                                            <input type="text" class="form-control form-control-sm" value="{{ $currentGroupSeparate }}" readonly>
                                        </div>
                                        <div class="mb-3">
                                            <label><small>Qty</small></label>
                                            <input type="text" class="form-control form-control-sm" value="{{ $currentTotalSeparate }}" readonly>
                                        </div>
                                    </div>

                                    @include('stocker.stocker.stocker-detail-separate', ["modifySizeQtyStocker" => $modifySizeQty, "ratioOutputList" => $ratioOutputListSeparate])
                                    @php
                                        $indexSeparate += $dataRatio->count();
                                    @endphp

                                    {{-- Change initial group --}}
                                    @php
                                        $currentBeforeSeparate += $currentTotalSeparate;

                                        $currentGroupSeparate = $detail->group_roll;
                                        $currentGroupStockerSeparate = $detail->group_stocker;
                                        $currentTotalSeparate = $detail->lembar_gelaran;
                                    @endphp

                                    {{-- Create last element when it comes to an end of this loop --}}
                                    @if ($loop->last)
                                        <div class="d-flex gap-3">
                                            <div class="mb-3">
                                                <label><small>Group</small></label>
                                                <input type="text" class="form-control form-control-sm" value="{{ $currentGroupSeparate }}" readonly>
                                            </div>
                                            <div class="mb-3">
                                                <label><small>Qty</small></label>
                                                <input type="text" class="form-control form-control-sm" value="{{ $currentTotalSeparate }}" readonly>
                                            </div>
                                        </div>

                                        @include('stocker.stocker.stocker-detail-separate', ["modifySizeQtyStocker" => $modifySizeQty, "ratioOutputList" => $ratioOutputListSeparate])
                                        @php
                                            $indexSeparate += $dataRatio->count();
                                        @endphp
                                    @endif
                                @else
                                    {{-- Accumulate when it still in the group --}}
                                    @php
                                        $currentTotalSeparate += $detail->lembar_gelaran;
                                    @endphp

                                    @if ($loop->last)
                                    {{-- Create last element when it comes to an end of this loop --}}
                                        <div class="d-flex gap-3">
                                            <div class="mb-3">
                                                <label><small>Group</small></label>
                                                <input type="text" class="form-control form-control-sm" value="{{ $currentGroupSeparate }}" readonly>
                                            </div>
                                            <div class="mb-3">
                                                <label><small>Qty</small></label>
                                                <input type="text" class="form-control form-control-sm" value="{{ $currentTotalSeparate }}" readonly>
                                            </div>
                                        </div>

                                        @include('stocker.stocker.stocker-detail-separate', ["modifySizeQtyStocker" => $modifySizeQty, "ratioOutputList" => $ratioOutputListSeparate])
                                        @php
                                            $indexSeparate += $dataRatio->count();
                                        @endphp
                                    @endif
                                @endif
                            @endif
                        @endforeach
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="fa-solid fa-times fa-sm"></i> Tutup</button>
                    <button type="button" class="btn btn-success" onclick="submitSeparate()"><i class="fa-solid fa-save fa-sm"></i> Simpan</button>
                </div>
            </div>
        </div>
    </div>

    {{-- Complement Section --}}

    <hr>

    @php
        $i = 0;
    @endphp
    @if ($dataStockerCom && $dataStockerCom->count() > 0)
        @foreach ($dataStockerCom as $stockerCom)
            @if ($stockerCom && $stockerCom['dataSpreading'])
                @php
                    $currentDataSpreading = $stockerCom['dataSpreading'];
                    $currentDataPartForm = $stockerCom['dataPartForm'];
                    $currentDataPartDetail = $stockerCom['dataPartDetail'];
                    $currentDataRatio = $stockerCom['dataRatio'];
                    $currentDataStocker = $stockerCom['dataStocker'];
                    $currentDataNumbering = $stockerCom['dataNumbering'];
                    $currentDataAdditional = $stockerCom['dataAdditional'];
                    $currentDataPartDetailAdditional = $stockerCom['dataPartDetailAdditional'];
                    $currentDataRatioAdditional = $stockerCom['dataRatioAdditional'];
                    $currentDataStockerAdditional = $stockerCom['dataStockerAdditional'];
                @endphp
                <form action="#" method="post" id="stocker-form-com-{{ $i }}">
                    <div class="card card-sb">
                        <div class="card-header">
                            <h5 class="card-title">{{ $currentDataSpreading->panel }}</h5>
                        </div>
                        <div class="card-body">
                            {{-- Stocker --}}
                            <div class="row mb-3">
                                <div class="col-6 col-md-3">
                                    <div class="mb-1">
                                        <label class="form-label"><small>WS Number</small></label>
                                        <input type="text" class="form-control form-control-sm" id="no_ws_com_{{ $i }}" name="no_ws" value="{{ $currentDataSpreading->ws }}" readonly>
                                    </div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="mb-1">
                                        <label class="form-label"><small>Buyer</small></label>
                                        <input type="text" class="form-control form-control-sm" id="buyer_com_{{ $i }}" name="buyer" value="{{ $currentDataSpreading->buyer }}" readonly>
                                    </div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="mb-1">
                                        <label class="form-label"><small>Style</small></label>
                                        <input type="text" class="form-control form-control-sm" id="style_com_{{ $i }}" name="style" value="{{ $currentDataSpreading->style }}" readonly>
                                    </div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="mb-1">
                                        <label class="form-label"><small>Color</small></label>
                                        <input type="text" class="form-control form-control-sm" id="color_com_{{ $i }}" name="color" value="{{ $currentDataSpreading->color }}" readonly>
                                    </div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="mb-1">
                                        <label class="form-label"><small>Size</small></label>
                                        <input type="text" class="form-control form-control-sm" id="size_com_{{ $i }}" name="size" value="{{ $currentDataSpreading->sizes }}" readonly>
                                    </div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="mb-1">
                                        <label class="form-label"><small>Panel</small></label>
                                        <input type="text" class="form-control form-control-sm" id="panel_com_{{ $i }}" name="panel" value="{{ $currentDataSpreading->panel }}" readonly>
                                    </div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="row">
                                        <div class="col-12 col-md-12">
                                            <div class="mb-1">
                                                <label class="form-label"><small>Part</small></label>
                                                <input type="text" class="form-control form-control-sm" id="part_com_{{ $i }}" name="part" value="{{ $currentDataSpreading->part }}" readonly>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="row">
                                        <div class="col-12 col-md-12">
                                            <div class="mb-1">
                                                <label class="form-label"><small>Status</small></label>
                                                <input type="text" class="form-control form-control-sm" id="part_com_{{ $i }}" name="part" value="{{ $currentDataSpreading->panel_status ? strtoupper($currentDataSpreading->panel_status)." PANEL" : "-"  }}" readonly>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-6 col-md-6">
                                    <div class="row">
                                        <div class="col-4 col-md-4">
                                            <div class="mb-1">
                                                <label class="form-label"><small>Form Cut</small></label>
                                                <input type="hidden" id="form_cut_id_com_{{ $i }}" name="form_cut_id" value="{{ $currentDataSpreading->id }}" readonly>
                                                <input type="text" class="form-control form-control-sm" id="no_form_cut_com_{{ $i }}" name="no_form_cut" value="{{ $currentDataSpreading->no_form }}" readonly>
                                            </div>
                                        </div>
                                        <div class="col-4 col-md-4">
                                            <div class="mb-1">
                                                <label class="form-label"><small>Total Lembar</small></label>
                                                <input type="text" class="form-control form-control-sm" id="qty_ply_total_com_{{ $i }}" name="qty_ply_total" value="{{ $currentDataSpreading->total_lembar }}" readonly>
                                            </div>
                                        </div>
                                        <div class="col-4 col-md-4">
                                            <div class="mb-1">
                                                <label class="form-label"><small>No. Cut</small></label>
                                                <input type="text" class="form-control form-control-sm" id="no_cut_com_{{ $i }}" name="no_cut" value="{{ $currentDataSpreading->no_cut }}" readonly>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="mb-1">
                                        <label class="form-label"><small>Tanggal Cutting</small></label>
                                        <input type="date" class="form-control form-control-sm" id="tgl_form_cut_com_{{ $i }}" name="tgl_form_cut" value="{{ $currentDataSpreading->tgl_form_cut }}" readonly>
                                    </div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="mb-1">
                                        <label class="form-label"><small>Catatan</small></label>
                                        <textarea class="form-control form-control-sm" id="note_com_{{ $i }}" name="note" rows="2"></textarea>
                                    </div>
                                </div>
                            </div>
                            <div class="mb-5">
                                <h5 class="fw-bold text-sb mb-3 ps-1">Print Stocker</h5>
                                <div class="card">
                                    <div class="card-body">
                                        @php
                                            $index = 0;
                                            $partIndex = 0;

                                            $currentGroup = "";
                                            $currentGroupStocker = 0;
                                            $currentTotal = 0;
                                            $currentBefore = 0;
                                            $currentModifySize = collect(["so_det_id" => null, "group_stocker" => null, "difference_qty" => null]);

                                            $currentModifySizeQty = $modifySizeQty->filter(function ($item) {
                                                return !is_null($item->group_stocker);
                                            })->count();

                                            $groupStockerList = [];
                                        @endphp
                                        @foreach ($currentDataSpreading->formCutInputDetails->where('status', '!=', 'not complete')->sortByDesc('group_roll')->sortByDesc('group_stocker') as $detail)
                                            @if (!$detail->group_stocker)
                                            {{-- Without group stocker condition --}}

                                                @if ($loop->first)
                                                {{-- Initial group --}}
                                                    @php
                                                        $currentGroup = $detail->group_roll;
                                                        $currentGroupStocker = $detail->group_stocker;
                                                        $currentNote = $dataGroupNotes->where("group_stocker", $currentGroupStocker)->where("type", "NORMAL")->first() ? $dataGroupNotes->where("group_stocker", $currentGroupStocker)->where("type", "NORMAL")->first()->notes : "";
                                                    @endphp
                                                @endif

                                                @if ($detail->group_roll != $currentGroup)
                                                    {{-- Create element when switching group --}}
                                                    <div class="d-flex gap-3">
                                                        <div class="mb-3">
                                                            <label><small>Group</small></label>
                                                            <input type="text" class="form-control form-control-sm" value="{{ preg_replace('/}/', '', $currentGroup) }}" readonly>
                                                        </div>
                                                        <div class="mb-3">
                                                            <label><small>Qty</small></label>
                                                            <input type="text" class="form-control form-control-sm" value="{{ $currentTotal }}" readonly>
                                                        </div>
                                                        <div class="mb-3">
                                                            <label><small>Catatan</small></label>
                                                            <input type="text" id="note_{{ $currentGroupStocker }}" name="note_{{ $currentGroupStocker }}" class="form-control form-control-sm" value="{{ $currentNote }}">
                                                        </div>
                                                    </div>
                                                    @php
                                                        array_push($groupStockerList, ["group_stocker" => $currentGroupStocker, "group_roll" => $currentGroup, "qty" => $currentTotal]);
                                                    @endphp

                                                    @if ($currentModifySizeQty > 0)
                                                        @include('stocker.stocker.stocker-detail-part-complement', ["modifySizeQtyStocker" => $modifySizeQty, "ratioOutputList" => $ratioOutputList])
                                                    @else
                                                        @include('stocker.stocker.stocker-detail-part-complement', ["ratioOutputList" => $ratioOutputList])
                                                    @endif
                                                    @php
                                                        $index += $currentDataRatio->count() * $currentDataPartDetail->count();
                                                        $partIndex += $currentDataPartDetail->count();
                                                    @endphp

                                                    {{-- Change initial group --}}
                                                    @php
                                                        $currentBefore += $currentTotal;

                                                        $currentGroup = $detail->group_roll;
                                                        $currentGroupStocker = $detail->group_stocker;
                                                        $currentNote = $dataGroupNotes->where("group_stocker", $currentGroupStocker)->where("type", "NORMAL")->first() ? $dataGroupNotes->where("group_stocker", $currentGroupStocker)->where("type", "NORMAL")->first()->notes : "";
                                                        $currentTotal = $detail->lembar_gelaran;

                                                        $currentModifySize = $modifySizeQty->where("group_stocker", $currentGroupStocker)->first() ? $modifySizeQty->where("group_stocker", $currentGroupStocker)->first()->difference_qty : 0;
                                                    @endphp

                                                    @if ($loop->last)
                                                        {{-- Create last element when it comes to an end of this loop --}}
                                                        <div class="d-flex gap-3">
                                                            <div class="mb-3">
                                                                <label><small>Group</small></label>
                                                                <input type="text" class="form-control form-control-sm" value="{{ preg_replace('/}/', '', $currentGroup) }}" readonly>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label><small>Qty</small></label>
                                                                <input type="text" class="form-control form-control-sm" value="{{ $currentTotal }}" readonly>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label><small>Catatan</small></label>
                                                                <input type="text" id="note_{{ $currentGroupStocker }}" name="note_{{ $currentGroupStocker }}" class="form-control form-control-sm" value="{{ $currentNote }}">
                                                            </div>
                                                        </div>
                                                        @php
                                                            array_push($groupStockerList, ["group_stocker" => $currentGroupStocker, "group_roll" => $currentGroup, "qty" => $currentTotal]);
                                                        @endphp

                                                        @include('stocker.stocker.stocker-detail-part-complement', ["modifySizeQtyStocker" => $modifySizeQty, "ratioOutputList" => $ratioOutputList])
                                                        @php
                                                            $index += $currentDataRatio->count() * $currentDataPartDetail->count();
                                                            $partIndex += $currentDataPartDetail->count();
                                                        @endphp
                                                    @endif
                                                @else
                                                    {{-- Accumulate when it still in the same group --}}
                                                    @php
                                                        $currentTotal += $detail->lembar_gelaran;
                                                    @endphp

                                                    {{-- Create last element when it comes to an end of this loop --}}
                                                    @if ($loop->last)
                                                        <div class="d-flex gap-3">
                                                            <div class="mb-3">
                                                                <label><small>Group</small></label>
                                                                <input type="text" class="form-control form-control-sm" value="{{ preg_replace('/}/', '', $currentGroup) }}" readonly>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label><small>Qty</small></label>
                                                                <input type="text" class="form-control form-control-sm" value="{{ $currentTotal }}" readonly>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label><small>Catatan</small></label>
                                                                <input type="text" id="note_{{ $currentGroupStocker }}" name="note_{{ $currentGroupStocker }}" class="form-control form-control-sm" value="{{ $currentNote }}">
                                                            </div>
                                                        </div>
                                                        @php
                                                            array_push($groupStockerList, ["group_stocker" => $currentGroupStocker, "group_roll" => $currentGroup, "qty" => $currentTotal]);
                                                        @endphp

                                                        @include('stocker.stocker.stocker-detail-part-complement', ["modifySizeQtyStocker" => $modifySizeQty, "ratioOutputList" => $ratioOutputList])
                                                        @php
                                                            $index += $currentDataRatio->count() * $currentDataPartDetail->count();
                                                            $partIndex += $currentDataPartDetail->count();
                                                        @endphp
                                                    @endif
                                                @endif
                                            @else
                                            {{-- With group stocker condition --}}

                                                @if ($loop->first)
                                                {{-- Initial Group --}}
                                                    @php
                                                        $currentGroup = $detail->group_roll;
                                                        $currentGroupStocker = $detail->group_stocker;
                                                        $currentNote = $dataGroupNotes->where("group_stocker", $currentGroupStocker)->where("type", "NORMAL")->first() ? $dataGroupNotes->where("group_stocker", $currentGroupStocker)->where("type", "NORMAL")->first()->notes : "";
                                                    @endphp
                                                @endif

                                                @if ($detail->group_stocker != $currentGroupStocker)
                                                    {{-- Create element when switching group --}}
                                                    <div class="d-flex gap-3">
                                                        <div class="mb-3">
                                                            <label><small>Group</small></label>
                                                            <input type="text" class="form-control form-control-sm" value="{{ preg_replace('/}/', '', $currentGroup) }}" readonly>
                                                        </div>
                                                        <div class="mb-3">
                                                            <label><small>Qty</small></label>
                                                            <input type="text" class="form-control form-control-sm" value="{{ $currentTotal }}" readonly>
                                                        </div>
                                                        <div class="mb-3">
                                                            <label><small>Catatan</small></label>
                                                            <input type="text" id="note_{{ $currentGroupStocker }}" name="note_{{ $currentGroupStocker }}" class="form-control form-control-sm" value="{{ $currentNote }}">
                                                        </div>
                                                    </div>
                                                    @php
                                                        array_push($groupStockerList, ["group_stocker" => $currentGroupStocker, "group_roll" => $currentGroup, "qty" => $currentTotal]);
                                                    @endphp

                                                    @if ($currentModifySizeQty > 0)
                                                        @include('stocker.stocker.stocker-detail-part-complement', ["modifySizeQtyStocker" => $modifySizeQty, "ratioOutputList" => $ratioOutputList])
                                                    @else
                                                        @include('stocker.stocker.stocker-detail-part-complement', ["ratioOutputList" => $ratioOutputList])
                                                    @endif
                                                    @php
                                                        $index += $currentDataRatio->count() * $currentDataPartDetail->count();
                                                        $partIndex += $currentDataPartDetail->count();
                                                    @endphp

                                                    {{-- Change initial group --}}
                                                    @php
                                                        $currentBefore += $currentTotal;

                                                        $currentGroup = $detail->group_roll;
                                                        $currentGroupStocker = $detail->group_stocker;
                                                        $currentNote = $dataGroupNotes->where("group_stocker", $currentGroupStocker)->where("type", "NORMAL")->first() ? $dataGroupNotes->where("group_stocker", $currentGroupStocker)->where("type", "NORMAL")->first()->notes : "";
                                                        $currentTotal = $detail->lembar_gelaran;
                                                    @endphp

                                                    {{-- Create last element when it comes to an end of this loop --}}
                                                    @if ($loop->last)
                                                        <div class="d-flex gap-3">
                                                            <div class="mb-3">
                                                                <label><small>Group</small></label>
                                                                <input type="text" class="form-control form-control-sm" value="{{ preg_replace('/}/', '', $currentGroup) }}" readonly>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label><small>Qty</small></label>
                                                                <input type="text" class="form-control form-control-sm" value="{{ $currentTotal }}" readonly>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label><small>Catatan</small></label>
                                                                <input type="text" id="note_{{ $currentGroupStocker }}" name="note_{{ $currentGroupStocker }}" class="form-control form-control-sm" value="{{ $currentNote }}">
                                                            </div>
                                                        </div>
                                                        @php
                                                            array_push($groupStockerList, ["group_stocker" => $currentGroupStocker, "group_roll" => $currentGroup, "qty" => $currentTotal]);
                                                        @endphp

                                                        @include('stocker.stocker.stocker-detail-part-complement', ["modifySizeQtyStocker" => $modifySizeQty, "ratioOutputList" => $ratioOutputList])
                                                        @php
                                                            $index += $currentDataRatio->count() * $currentDataPartDetail->count();
                                                            $partIndex += $currentDataPartDetail->count();
                                                        @endphp
                                                    @endif
                                                @else
                                                    {{-- Accumulate when it still in the group --}}
                                                    @php
                                                        $currentTotal += $detail->lembar_gelaran;
                                                    @endphp

                                                    @if ($loop->last)
                                                    {{-- Create last element when it comes to an end of this loop --}}
                                                        <div class="d-flex gap-3">
                                                            <div class="mb-3">
                                                                <label><small>Group</small></label>
                                                                <input type="text" class="form-control form-control-sm" value="{{ preg_replace('/}/', '', $currentGroup) }}" readonly>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label><small>Qty</small></label>
                                                                <input type="text" class="form-control form-control-sm" value="{{ $currentTotal }}" readonly>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label><small>Catatan</small></label>
                                                                <input type="text" id="note_{{ $currentGroupStocker }}" name="note_{{ $currentGroupStocker }}" class="form-control form-control-sm" value="{{ $currentNote }}">
                                                            </div>
                                                        </div>
                                                        @php
                                                            array_push($groupStockerList, ["group_stocker" => $currentGroupStocker, "group_roll" => $currentGroup, "qty" => $currentTotal]);
                                                        @endphp

                                                        @include('stocker.stocker.stocker-detail-part-complement', ["modifySizeQtyStocker" => $modifySizeQty, "ratioOutputList" => $ratioOutputList])
                                                        @php
                                                            $index += $currentDataRatio->count() * $currentDataPartDetail->count();
                                                            $partIndex += $currentDataPartDetail->count();
                                                        @endphp
                                                    @endif
                                                @endif
                                            @endif
                                        @endforeach
                                    </div>
                                    <div class="d-flex justify-content-end p-3">
                                        <button type="button" class="btn btn-danger btn-sm mb-3 w-auto" onclick="generateCheckedStockerCom({{ $i }})"><i class="fa fa-print"></i> Generate Checked Stocker</button>
                                    </div>
                                </div>
                            </div>
                            {{-- Additional Stocker --}}
                            <div class="mb-5">
                                <h5 class="text-sb-secondary fw-bold mb-3 ps-1">Additional Stocker</h5>
                                <div class="card">
                                    <div class="card-body">
                                        @if (!$currentDataAdditional)
                                            <div class="d-flex justify-content-end">
                                                <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#additional-modal">
                                                    <i class="fa-solid fa-plus fa-sm"></i> Add Additional Stocker
                                                </button>
                                            </div>
                                        @endif
                                        @if ($currentDataAdditional)
                                            <input type="hidden" value="{{ $currentDataAdditional->act_costing_ws }}" id="id_ws_add_com_{{ $i }}" readonly>
                                            <div class="row my-3">
                                                <div class="col-md-3">
                                                    <label><small>No. WS</small></label>
                                                    <input type="text" class="form-control form-control-sm" value="{{ $currentDataAdditional->act_costing_ws }}" id="no_ws_add_com_{{ $i }}" name="no_ws_add" readonly>
                                                </div>
                                                <div class="col-md-3">
                                                    <label><small>Style</small></label>
                                                    <input type="text" class="form-control form-control-sm" value="{{ $currentDataAdditional->style }}" id="style_add_com_{{ $i }}" name="style_add" readonly>
                                                </div>
                                                <div class="col-md-3">
                                                    <label><small>Color</small></label>
                                                    <input type="text" class="form-control form-control-sm" value="{{ $currentDataAdditional->color }}" id="color_add_com_{{ $i }}" name="color_add" readonly>
                                                </div>
                                                <div class="col-md-3">
                                                    <label><small>Panel</small></label>
                                                    <input type="text" class="form-control form-control-sm" value="{{ $currentDataAdditional->panel }}" id="panel_add_com_{{ $i }}" name="panel_add" readonly>
                                                </div>
                                            </div>
                                            <hr style="margin-top: 1rem; margin-bottom: 1rem; border: 1px; border-top-width: 1px; border-top-style: none; border-top-color: currentcolor; border-top: 1px solid rgb(149, 149, 149);">
                                            @php
                                                $indexAdditional = 0;
                                                $partIndexAdditional = 0;

                                                $currentGroupAdditional = "";
                                                $currentGroupStockerAdditional = 0;
                                                $currentTotalAdditional = 0;
                                                $currentBeforeAdditional = 0;

                                                $currentModifySizeAdditional = collect(["so_det_id" => null, "group_stocker" => null, "difference_qty" => null]);

                                                $currentModifySizeQtyAdditional = $modifySizeQty->filter(function ($item) {
                                                    return !is_null($item->group_stocker);
                                                })->count();
                                            @endphp
                                            @foreach ($currentDataSpreading->formCutInputDetails->where('status', '!=', 'not complete')->sortByDesc('group_roll')->sortByDesc('group_stocker') as $detail)
                                                @if (!$detail->group_stocker)
                                                {{-- Without group stocker condition --}}

                                                    @if ($loop->first)
                                                    {{-- Initial group --}}
                                                        @php
                                                            $currentGroupAdditional = $detail->group_roll;
                                                            $currentGroupStockerAdditional = $detail->group_stocker;
                                                            $currentNoteAdditional = $dataGroupNotes->where("group_stocker", $currentGroupStocker)->where("type", "NORMAL")->first() ? $dataGroupNotes->where("group_stocker", $currentGroupStocker)->where("type", "NORMAL")->first()->notes : "";

                                                        @endphp
                                                    @endif

                                                    @if ($detail->group_roll != $currentGroupAdditional)
                                                        {{-- Create element when switching group --}}
                                                        <div class="d-flex gap-3">
                                                            <div class="mb-3">
                                                                <label><small>Group</small></label>
                                                                <input type="text" class="form-control form-control-sm" value="{{ $currentGroupAdditional }}" readonly>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label><small>Qty</small></label>
                                                                <input type="text" class="form-control form-control-sm" value="{{ $currentTotalAdditional }}" readonly>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label><small>Catatan</small></label>
                                                                <input type="text" id="note_add_{{ $currentGroupStocker }}" name="note_add_{{ $currentGroupStocker }}" class="form-control form-control-sm" value="{{ $currentNoteAdditional }}">
                                                            </div>
                                                        </div>

                                                        @if ($currentModifySizeQtyAdditional > 0)
                                                            @include('stocker.stocker.stocker-detail-part-additional-complement', ["modifySizeQtyStocker" => $modifySizeQty, "ratioOutputList" => $ratioOutputList])
                                                        @else
                                                            @include('stocker.stocker.stocker-detail-part-additional-complement', ["ratioOutputList" => $ratioOutputList])
                                                        @endif
                                                        @php
                                                            $indexAdditional += $currentDataRatioAdditional->count() * $currentDataPartDetailAdditional->count();
                                                            $partIndexAdditional += $currentDataPartDetailAdditional->count();
                                                        @endphp

                                                        {{-- Change initial group --}}
                                                        @php
                                                            $currentBeforeAdditional += $currentTotal;

                                                            $currentGroupAdditional = $detail->group_roll;
                                                            $currentGroupStockerAdditional = $detail->group_stocker;
                                                            $currentNoteAdditional = $dataGroupNotes->where("group_stocker", $currentGroupStocker)->where("type", "NORMAL")->first() ? $dataGroupNotes->where("group_stocker", $currentGroupStocker)->where("type", "NORMAL")->first()->notes : "";
                                                            $currentTotalAdditional = $detail->lembar_gelaran;
                                                        @endphp

                                                        @if ($loop->last)
                                                            {{-- Create last element when it comes to an end of this loop --}}
                                                            <div class="d-flex gap-3">
                                                                <div class="mb-3">
                                                                    <label><small>Group</small></label>
                                                                    <input type="text" class="form-control form-control-sm" value="{{ $currentGroupAdditional }}" readonly>
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label><small>Qty</small></label>
                                                                    <input type="text" class="form-control form-control-sm" value="{{ $currentTotalAdditional }}" readonly>
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label><small>Catatan</small></label>
                                                                    <input type="text" id="note_add_{{ $currentGroupStocker }}" name="note_add_{{ $currentGroupStocker }}" class="form-control form-control-sm" value="{{ $currentNoteAdditional }}">
                                                                </div>
                                                            </div>

                                                            @include('stocker.stocker.stocker-detail-part-additional-complement', ["modifySizeQtyStocker" => $modifySizeQty, "ratioOutputList" => $ratioOutputList])
                                                            @php
                                                                $indexAdditional += $currentDataRatioAdditional->count() * $currentDataPartDetailAdditional->count();
                                                                $partIndexAdditional += $currentDataPartDetailAdditional->count();
                                                            @endphp
                                                        @endif
                                                    @else
                                                        {{-- Accumulate when it still in the same group --}}
                                                        @php
                                                            $currentTotalAdditional += $detail->lembar_gelaran;
                                                        @endphp

                                                        {{-- Create last element when it comes to an end of this loop --}}
                                                        @if ($loop->last)
                                                            <div class="d-flex gap-3">
                                                                <div class="mb-3">
                                                                    <label><small>Group</small></label>
                                                                    <input type="text" class="form-control form-control-sm" value="{{ $currentGroupAdditional }}" readonly>
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label><small>Qty</small></label>
                                                                    <input type="text" class="form-control form-control-sm" value="{{ $currentTotalAdditional }}" readonly>
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label><small>Catatan</small></label>
                                                                    <input type="text" id="note_add_{{ $currentGroupStocker }}" name="note_add_{{ $currentGroupStocker }}" class="form-control form-control-sm" value="{{ $currentNoteAdditional }}">
                                                                </div>
                                                            </div>

                                                            @include('stocker.stocker.stocker-detail-part-additional-complement', ["modifySizeQtyStocker" => $modifySizeQty, "ratioOutputList" => $ratioOutputList])
                                                            @php
                                                                $indexAdditional += $currentDataRatioAdditional->count() * $currentDataPartDetailAdditional->count();
                                                                $partIndexAdditional += $currentDataPartDetailAdditional->count();
                                                            @endphp
                                                        @endif
                                                    @endif
                                                @else
                                                {{-- With group stocker condition --}}

                                                    @if ($loop->first)
                                                    {{-- Initial Group --}}
                                                        @php
                                                            $currentGroupAdditional = $detail->group_roll;
                                                            $currentGroupStockerAdditional = $detail->group_stocker;
                                                            $currentNoteAdditional = $dataGroupNotes->where("group_stocker", $currentGroupStocker)->where("type", "NORMAL")->first() ? $dataGroupNotes->where("group_stocker", $currentGroupStocker)->where("type", "NORMAL")->first()->notes : "";
                                                        @endphp
                                                    @endif

                                                    @if ($detail->group_stocker != $currentGroupStockerAdditional)
                                                        {{-- Create element when switching group --}}
                                                        <div class="d-flex gap-3">
                                                            <div class="mb-3">
                                                                <label><small>Group</small></label>
                                                                <input type="text" class="form-control form-control-sm" value="{{ $currentGroupAdditional }}" readonly>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label><small>Qty</small></label>
                                                                <input type="text" class="form-control form-control-sm" value="{{ $currentTotalAdditional }}" readonly>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label><small>Catatan</small></label>
                                                                <input type="text" id="note_add_{{ $currentGroupStocker }}" name="note_add_{{ $currentGroupStocker }}" class="form-control form-control-sm" value="{{ $currentNoteAdditional }}">
                                                            </div>
                                                        </div>

                                                        @if ($currentModifySizeQtyAdditional > 0)
                                                            @include('stocker.stocker.stocker-detail-part-additional-complement', ["modifySizeQtyStocker" => $modifySizeQty, "ratioOutputList" => $ratioOutputList])
                                                        @else
                                                            @include('stocker.stocker.stocker-detail-part-additional-complement', ["ratioOutputList" => $ratioOutputList])
                                                        @endif
                                                        @php
                                                            $indexAdditional += $currentDataRatioAdditional->count() * $currentDataPartDetailAdditional->count();
                                                            $partIndexAdditional += $currentDataPartDetailAdditional->count();
                                                        @endphp

                                                        {{-- Change initial group --}}
                                                        @php
                                                            $currentBeforeAdditional += $currentTotalAdditional;

                                                            $currentGroupAdditional = $detail->group_roll;
                                                            $currentGroupStockerAdditional = $detail->group_stocker;
                                                            $currentNoteAdditional = $dataGroupNotes->where("group_stocker", $currentGroupStocker)->where("type", "NORMAL")->first() ? $dataGroupNotes->where("group_stocker", $currentGroupStocker)->where("type", "NORMAL")->first()->notes : "";
                                                            $currentTotalAdditional = $detail->lembar_gelaran;
                                                        @endphp

                                                        {{-- Create last element when it comes to an end of this loop --}}
                                                        @if ($loop->last)
                                                            <div class="d-flex gap-3">
                                                                <div class="mb-3">
                                                                    <label><small>Group</small></label>
                                                                    <input type="text" class="form-control form-control-sm" value="{{ $currentGroupAdditional }}" readonly>
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label><small>Qty</small></label>
                                                                    <input type="text" class="form-control form-control-sm" value="{{ $currentTotalAdditional }}" readonly>
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label><small>Catatan</small></label>
                                                                    <input type="text" id="note_add_{{ $currentGroupStocker }}" name="note_add_{{ $currentGroupStocker }}" class="form-control form-control-sm" value="{{ $currentNoteAdditional }}">
                                                                </div>
                                                            </div>

                                                            @include('stocker.stocker.stocker-detail-part-additional-complement', ["modifySizeQtyStocker" => $modifySizeQty, "ratioOutputList" => $ratioOutputList])
                                                            @php
                                                                $indexAdditional += $currentDataRatioAdditional->count() * $currentDataPartDetailAdditional->count();
                                                                $partIndexAdditional += $currentDataPartDetailAdditional->count();
                                                            @endphp
                                                        @endif
                                                    @else
                                                        {{-- Accumulate when it still in the group --}}
                                                        @php
                                                            $currentTotalAdditional += $detail->lembar_gelaran;
                                                        @endphp

                                                        @if ($loop->last)
                                                        {{-- Create last element when it comes to an end of this loop --}}
                                                            <div class="d-flex gap-3">
                                                                <div class="mb-3">
                                                                    <label><small>Group</small></label>
                                                                    <input type="text" class="form-control form-control-sm" value="{{ $currentGroupAdditional }}" readonly>
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label><small>Qty</small></label>
                                                                    <input type="text" class="form-control form-control-sm" value="{{ $currentTotalAdditional }}" readonly>
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label><small>Catatan</small></label>
                                                                    <input type="text" id="note_add_{{ $currentGroupStocker }}" name="note_add_{{ $currentGroupStocker }}" class="form-control form-control-sm" value="{{ $currentNoteAdditional }}">
                                                                </div>
                                                            </div>

                                                            @include('stocker.stocker.stocker-detail-part-additional-complement', ["modifySizeQtyStocker" => $modifySizeQty, "ratioOutputList" => $ratioOutputList])
                                                            @php
                                                                $indexAdditional += $currentDataRatio->count() * $currentDataPartDetailAdditional->count();
                                                                $partIndexAdditional += $currentDataPartDetailAdditional->count();
                                                            @endphp
                                                        @endif
                                                    @endif
                                                @endif
                                            @endforeach
                                        @endif
                                    </div>
                                    <div class="d-flex justify-content-end p-3">
                                        <button type="button" class="btn btn-no btn-sm mb-3 w-auto" onclick="generateCheckedStockerAddCom($i)"><i class="fa fa-print"></i> Generate Checked Stocker Additional</button>
                                    </div>
                                </div>
                            </div>

                            {{-- Numbering --}}
                            <div class="mb-5">
                                <h5 class="fw-bold mb-3 ps-1">Print Numbering</h5>
                                <div class="table-responsive">
                                    <table class="table table-bordered table" id="table-ratio-numbering-com-{{ $i }}">
                                        <thead>
                                            <th>Size</th>
                                            <th>Ratio</th>
                                            <th>Qty Cut</th>
                                            <th>Range Awal</th>
                                            <th>Range Akhir</th>
                                            <th>Generated</th>
                                            <th>Print Numbering</th>
                                        </thead>
                                        <tbody>
                                            @foreach ($currentDataRatio as $ratio)
                                                @php
                                                    $qty = intval($ratio->ratio) * intval($currentDataSpreading->total_lembar);

                                                    if (isset($modifySizeQty) && $modifySizeQty) {
                                                        $modifyThis = $modifySizeQty->where("so_det_id", $ratio->so_det_id)->first();

                                                        if ($modifyThis) {
                                                            $qty=$modifyThis->modified_qty;
                                                        }
                                                    }

                                                    if ($qty > 0) :
                                                        $numberingThis = $currentDataNumbering ? $currentDataNumbering->where("so_det_id", $ratio->so_det_id)->where("no_cut", $currentDataSpreading->no_cut)->where("color", $currentDataSpreading->color)->filter(function ($item) { return $item->ratio > 0 || $item->difference_qty > 0; })->first() : null;
                                                        $numberingBefore = $currentDataNumbering ? $currentDataNumbering->where("so_det_id", $ratio->so_det_id)->where("no_cut", "<", $currentDataSpreading->no_cut)->where("color", $currentDataSpreading->color)->sortByDesc('no_cut')->filter(function ($item) { return $item->ratio > 0 || $item->difference_qty > 0; })->first() : null;

                                                        $rangeAwal = ($currentDataSpreading->no_cut > 1 ? ($numberingBefore ? ($numberingBefore->numbering_id != null ? $numberingBefore->range_akhir + 1 : "-") : 1) : 1);
                                                        $rangeAkhir = ($currentDataSpreading->no_cut > 1 ? ($numberingBefore ? ($numberingBefore->numbering_id != null ? $numberingBefore->range_akhir + $qty : "-") : $qty) : $qty);

                                                        $numGeneratable = true;
                                                @endphp
                                                        <tr>
                                                            <input type="hidden" name="ratio[{{ $index }}]" id="ratio_com_{{ $i }}_{{ $index }}" value="{{ $ratio->ratio }}">
                                                            <input type="hidden" name="so_det_id[{{ $index }}]" id="so_det_id_com_{{ $i }}_{{ $index }}" value="{{ $ratio->so_det_id }}">
                                                            <input type="hidden" name="size[{{ $index }}]" id="size_com_{{ $i }}_{{ $index }}" value="{{ $ratio->size }}">
                                                            <input type="hidden" name="qty_cut[{{ $index }}]" id="qty_cut_com_{{ $i }}_{{ $index }}" value="{{ $qty }}">
                                                            <input type="hidden" name="range_awal[{{ $index }}]" id="range_awal_com_{{ $i }}_{{ $index }}" value="{{ $rangeAwal }}">
                                                            <input type="hidden" name="range_akhir[{{ $index }}]" id="range_akhir_com_{{ $i }}_{{ $index }}" value="{{ $rangeAkhir }}">

                                                            <td>{{ $ratio->size_dest}}</td>
                                                            <td>{{ $ratio->ratio }}</td>
                                                            <td>{{ (intval($ratio->ratio) * intval($currentDataSpreading->total_lembar)) != $qty ? $qty." (".(intval($ratio->ratio) * intval($currentDataSpreading->total_lembar))."".(($qty - (intval($ratio->ratio) * intval($currentDataSpreading->total_lembar))) > 0 ? "+".($qty - (intval($ratio->ratio) * intval($currentDataSpreading->total_lembar))) : ($qty - (intval($ratio->ratio) * intval($currentDataSpreading->total_lembar)))).")" : $qty }}</td>
                                                            <td>{{ $rangeAwal }}</td>
                                                            <td>{{ $rangeAkhir }}</td>
                                                            <td>
                                                                @if ($currentDataSpreading->no_cut > 1)
                                                                    @if ($numberingBefore)
                                                                        @if ($numberingBefore->numbering_id != null)
                                                                            @if ($numberingThis && $numberingThis->numbering_id != null)
                                                                                <i class="fa fa-check"></i>
                                                                            @else
                                                                                <i class="fa fa-times"></i>
                                                                            @endif
                                                                        @else
                                                                            @php $numGeneratable = false; @endphp
                                                                            <i class="fa fa-minus"></i>
                                                                        @endif
                                                                    @else
                                                                        @if ($numberingThis && $numberingThis->numbering_id != null)
                                                                            <i class="fa fa-check"></i>
                                                                        @else
                                                                            <i class="fa fa-times"></i>
                                                                        @endif
                                                                    @endif
                                                                @else
                                                                    @if ($numberingThis && $numberingThis->numbering_id != null)
                                                                        <i class="fa fa-check"></i>
                                                                    @else
                                                                        <i class="fa fa-times"></i>
                                                                    @endif
                                                                @endif
                                                            <td>
                                                                <div class="d-flex gap-3">
                                                                    <button type="button" class="btn btn-sm btn-danger" onclick="printNumbering({{ $index }});" {{ $numGeneratable ? '' : 'disabled' }}>
                                                                        <i class="fa fa-print fa-s"></i> {{-- Numbering --}}
                                                                    </button>
                                                                    {{-- <button type="button" class="btn btn-sm btn-primary" onclick="printNumbering({{ $index }}, 'month_count');" {{ $numGeneratable ? '' : 'disabled' }}>
                                                                        <i class="fa fa-print fa-s"></i> Month Count
                                                                    </button> --}}
                                                                    <div class="form-check mt-1 mb-0">
                                                                        <input class="form-check-input generate-num-check" type="checkbox" name="generate_num[{{ $index }}]" id="generate_num_com_{{ $i }}{{ $index }}" value="{{ $ratio->so_det_id }}" {{ $numGeneratable ? '' : 'disabled' }}>
                                                                        <label class="form-check-label" for="flexCheckDefault">
                                                                            Select
                                                                        </label>
                                                                    </div>
                                                                </div>
                                                            </td>
                                                        </tr>
                                                @php
                                                        $index++;
                                                    endif;
                                                @endphp
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                                <div class="d-flex justify-content-end gap-3 p-3">
                                    <button type="button" class="btn btn-danger btn-sm w-auto" onclick="generateCheckedNumberingCom()"><i class="fa fa-print"></i> Generate Numbering</button>
                                    {{-- <button type="button" class="btn btn-primary btn-sm w-auto" onclick="generateCheckedNumbering('month_count')"><i class="fa fa-print"></i> Generate Month Count</button>
                                    <button type="button" class="btn btn-sb btn-sm w-auto" onclick="generateCheckedNumbering('both')"><i class="fa fa-print"></i> Generate All</button> --}}
                                </div>
                            </div>
                        </div>
                    </div>
                </form>

                @php
                    $i++;
                @endphp
            @endif
        @endforeach
    @endif
@endsection

@section('custom-script')
    <!-- DataTables  & Plugins -->
    <script src="{{ asset('plugins/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables-responsive/js/dataTables.responsive.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables-responsive/js/responsive.bootstrap4.min.js') }}"></script>

    <!-- Select2 -->
    <script src="{{ asset('plugins/select2/js/select2.full.min.js') }}"></script>
    <script>
        // Cek stock part complement untuk baris yang akan diprint.
        // filter : function(info) -> true kalau baris ikut diprint.
        // Hasil : daftar size yang stock-nya kurang (qty belum diprint per size > cutting - stocker).
        function getComplementShortage(filter) {
            let needs = {};

            $('.complement-stock-info').each(function () {
                let info = $(this).data();

                if (!filter(info)) return;

                let key = info.partDetailId + '-' + info.soDetId;
                if (!needs[key]) {
                    needs[key] = {
                        part_detail_id: info.partDetailId,
                        so_det_id: info.soDetId,
                        size: info.size,
                        cutting: Number(info.cutting) || 0,
                        stocker: Number(info.stocker) || 0,
                        qty: 0,
                        indexes: [],
                    };
                }

                // Baris yang sudah diprint tidak menambah kebutuhan stock
                if (Number(info.printed) !== 1) {
                    needs[key].qty += Number(info.qty) || 0;
                    needs[key].indexes.push(info.index);
                }
            });

            return Object.values(needs)
                .map(need => ({ ...need, stock: need.cutting - need.stocker }))
                .filter(need => need.qty > 0 && need.qty > need.stock);
        }

        // Kalau stock complement cukup langsung print, kalau kurang minta konfirmasi bypass + notes (opsional).
        // onPrint(bypass) : bypass = null kalau stock cukup, atau { notes, rows } kalau di-bypass.
        function confirmComplementStock(shortages, onPrint) {
            if (shortages.length < 1) {
                onPrint(null);
                return;
            }

            let list = shortages.map(row =>
                '<tr><td>' + row.size + '</td><td class="text-end">' + row.qty + '</td><td class="text-end text-danger fw-bold">' + row.stock + '</td></tr>'
            ).join('');

            Swal.fire({
                icon: 'warning',
                title: 'Stock Complement Kurang',
                html:
                    '<p class="mb-2">Stock part complement tidak mencukupi untuk size berikut :</p>' +
                    '<table class="table table-sm table-bordered mb-2">' +
                        '<thead><tr><th>Size</th><th class="text-end">Qty Print</th><th class="text-end">Stock</th></tr></thead>' +
                        '<tbody>' + list + '</tbody>' +
                    '</table>' +
                    '<p class="mb-0">Tetap print stocker (bypass)?</p>',
                input: 'textarea',
                inputLabel: 'Notes bypass (opsional)',
                inputPlaceholder: 'Alasan bypass stock...',
                showCancelButton: true,
                confirmButtonText: 'Bypass & Print',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#dc3545',
            }).then(result => {
                if (result.isConfirmed) {
                    onPrint({ notes: result.value ?? '', rows: shortages });
                }
            });
        }

        // Tambahkan data bypass ke form print (disimpan ke stocker_input_bypass_log per baris stocker)
        function appendComplementBypass(formData, bypass) {
            if (!bypass) return;

            formData.append('complement_bypass', 1);
            formData.append('complement_bypass_notes', bypass.notes);
            formData.append('complement_bypass_indexes', JSON.stringify(bypass.rows.flatMap(row => row.indexes)));
        }

        // Overview stock part complement per size (dibuka dari kolom Stock)
        function showComplementStock(partDetailId, soDetId, size, partName) {
            let emptyRow = (colspan) => '<tr><td colspan="' + colspan + '" class="text-center text-muted">Tidak ada data</td></tr>';

            $('#complement-stock-title').text('- ' + partName + ' / ' + size);
            $('#complement-stock-source').text('');
            $('#complement-stock-summary').html('');
            $('#complement-stock-cutting').html(emptyRow(4));
            $('#complement-stock-stocker').html(emptyRow(6));

            showLoading();
            $.ajax({
                type: "get",
                url: "{{ route('complement-stock-overview') }}",
                data: { part_detail_id: partDetailId, so_det_id: soDetId },
                success: function (response) {
                    let cuttingQty = Number(response.cutting_qty) || 0;
                    let stockerQty = Number(response.stocker_qty) || 0;
                    let stockQty = cuttingQty - stockerQty;
                    let percent = cuttingQty > 0 ? Math.min(100, Math.round(stockerQty / cuttingQty * 100)) : (stockerQty > 0 ? 100 : 0);
                    let over = stockerQty > cuttingQty;

                    if (response.source) {
                        $('#complement-stock-source').text('(' + (response.source.panel ?? '-') + ' - ' + (response.source.nama_part ?? '-') + ')');
                    }

                    // Ringkasan : cutting, stocker, sisa stock + progress terpakai
                    $('#complement-stock-summary').html(
                        '<div class="d-flex gap-4 mb-1">' +
                            '<div>Cutting <span class="fw-bold">' + cuttingQty + '</span></div>' +
                            '<div>Stocker <span class="fw-bold">' + stockerQty + '</span></div>' +
                            '<div>Stock <span class="fw-bold ' + (over ? 'text-danger' : 'text-success') + '">' + stockQty + '</span></div>' +
                            '<div class="ms-auto text-muted">' + percent + '% terpakai</div>' +
                        '</div>' +
                        '<div class="progress" style="height: 6px;">' +
                            '<div class="progress-bar ' + (over ? 'bg-danger' : 'bg-success') + '" style="width: ' + percent + '%;"></div>' +
                        '</div>'
                    );

                    if (response.cutting && response.cutting.length > 0) {
                        $('#complement-stock-cutting').html(response.cutting.map(row =>
                            '<tr>' +
                                '<td>' + (row.no_form ?? '-') + '</td>' +
                                '<td>' + (row.no_cut ?? '-') + '</td>' +
                                '<td>' + (row.tanggal ?? '-') + '</td>' +
                                '<td class="text-end fw-bold">' + (Number(row.qty) || 0) + '</td>' +
                            '</tr>'
                        ).join(''));
                    }

                    if (response.stocker && response.stocker.length > 0) {
                        $('#complement-stock-stocker').html(response.stocker.map(row =>
                            '<tr>' +
                                '<td>' + (row.id_qr_stocker ?? '-') + '</td>' +
                                '<td>' + (row.no_form ?? '-') + '</td>' +
                                '<td>' + (row.no_cut ?? '-') + '</td>' +
                                '<td>' + (row.panel ?? '-') + ' / ' + (row.nama_part ?? '-') + '</td>' +
                                '<td>' + (row.range_awal ?? '-') + ' - ' + (row.range_akhir ?? '-') + '</td>' +
                                '<td class="text-end fw-bold">' + (Number(row.qty) || 0) + '</td>' +
                            '</tr>'
                        ).join(''));
                    }

                    $('#complement-stock-modal').modal('show');
                },
                error: function (xhr) {
                    Swal.fire({ icon: 'error', title: 'Gagal', text: xhr.responseJSON?.message ?? 'Gagal mengambil data stock complement' });
                },
                complete: function () {
                    hideLoading();
                }
            });
        }

        $('.select2').select2()
        $('.select2bs4').select2({
            theme: 'bootstrap4',
            dropdownParent: $("#additional-modal")
        })

        $("#datatable").DataTable({
            ordering: false,
            paging: false,
        });

        var generating = false;

        $(document).ready(function () {
            let generatableElements = document.getElementsByClassName('generatable');

            for (let i = 0; i < generatableElements.length; i++) {
                let generatableValue = generatableElements[i].value;
                let generatableIndex = generatableElements[i].getAttribute('data-group');

                let generateStocker = document.getElementsByClassName('generate-'+generatableIndex);

                let generateStockerAdd = document.getElementsByClassName('generate-add-'+generatableIndex);

                for (let j = 0; j < generateStocker.length; j++) {
                    if (generatableValue) {
                        generateStocker[j].removeAttribute('disabled');
                    } else {
                        generateStocker[j].setAttribute('disabled', true);
                    }
                }

                for (let k = 0; k < generateStockerAdd.length; k++) {
                    if (generatableValue) {
                        generateStockerAdd[k].removeAttribute('disabled');
                    } else {
                        generateStockerAdd[k].setAttribute('disabled', true);
                    }
                }
            }

            $("#add_ws").val(null).trigger("change");
            $("#add_color").prop("disabled", true);
            $("#add_panel_id").prop("disabled", true);

            addModSize();

            // window.onfocus = function() {
            //     console.log(generating);

            //     if (!generating) {
            //         window.location.reload();
            //     }
            // }
        });

        function addModSize() {
            const addModBtn = document.getElementById('add-mod-button');
            const tableContainer = document.getElementById('mod-size-table-container');

            addModBtn.addEventListener('click', function(e) {
                e.preventDefault(); // prevent form submission

                const originalTable = document.getElementById('table-ratio-numbering-mod');
                const clonedTable = originalTable.cloneNode(true);

                // Determine the last index from existing mod_qty_cut inputs
                let lastInputs = tableContainer.querySelectorAll('input[name^="mod_qty_cut"]');
                let lastIndex = lastInputs.length > 0
                    ? parseInt(lastInputs[lastInputs.length - 1].name.match(/\d+/)[0])
                    : -1;

                let currentIndex = lastIndex + 1;

                // Loop through each row
                clonedTable.querySelectorAll('tbody tr').forEach(function(tr) {
                    // Update visible inputs and selects in this row
                    tr.querySelectorAll('[id]').forEach(function(el) {
                        const oldId = el.id;
                        el.id = oldId.replace(/\d+/, currentIndex);

                        if (el.name) {
                            el.name = el.name.replace(/\[\d+\]/, `[${currentIndex}]`);
                        }

                        if (el.hasAttribute('onchange')) {
                            let onchangeStr = el.getAttribute('onchange');
                            // Replace the old index number with currentIndex
                            onchangeStr = onchangeStr.replace(/\d+/, currentIndex);
                            el.setAttribute('onchange', onchangeStr);
                        }

                        // Reset visible values
                        if (el.tagName === 'INPUT') {
                            if (el.type === 'number') el.value = el.dataset.originalValue || 0;
                            else if (el.type === 'text') el.value = '';
                        }

                        if (el.tagName === 'SELECT') {
                            el.selectedIndex = el.options.length - 1;
                        };
                    });

                    // Update all hidden inputs that belong to this row (inside tbody)
                    // Assuming hidden inputs are directly after the row
                    let next = tr.nextElementSibling;
                    while (next && next.tagName === 'INPUT' && next.type === 'hidden') {
                        const hidden = next;
                        const oldId = hidden.id;
                        hidden.id = oldId.replace(/\d+/, currentIndex);

                        if (hidden.name) hidden.name = hidden.name.replace(/\[\d+\]/, `[${currentIndex}]`);

                        // Reset hidden values
                        if (hidden.name.includes('mod_difference_qty')) hidden.value = 0;
                        if (hidden.name.includes('mod_original_qty')) hidden.value = hidden.dataset.originalValue;

                        next = next.nextElementSibling;
                    }

                    currentIndex++; // increment index once per row
                });

                // Append cloned table
                const wrapper = document.createElement('div');
                wrapper.classList.add('table-responsive', 'mt-3');
                wrapper.appendChild(clonedTable);
                tableContainer.appendChild(wrapper);
            });
        }

        function openAdditionalModal() {
            $("#additional-modal").modal("show");
        }

        // Step One (WS) on change event
        $('#add_ws').on('change', function(e) {
            if (this.value) {
                updateColorList();
                updateOrderInfo();
            }

            updateSizeList();
        });

        // Step Two (Color) on change event
        $('#add_color').on('change', function(e) {
            if (this.value) {
                updatePanelList();
            }

            updateSizeList();
        });

        // Step Three (Panel) on change event
        $('#add_panel_id').on('change', function(e) {
            if (this.value) {
                $('#add_panel').val($('#add_panel_id option:selected').text());
            }
        });

        $('#add_panel').on('change', function(e) {
            updateSizeList();
        });

        function updateOrderInfo() {
            return $.ajax({
                url: '{{ route("get-marker-order") }}',
                type: 'get',
                data: {
                    act_costing_id: $('#add_ws').val(),
                    color: $('#add_color').val(),
                },
                dataType: 'json',
                success: function (res) {
                    if (res) {
                        document.getElementById('add_ws_ws').value = res.kpno;
                        document.getElementById('add_buyer').value = res.buyer;
                        document.getElementById('add_style').value = res.styleno;
                    }
                },
            });
        }

        // Update Color Select Option Based on Order WS
        function updateColorList() {
            document.getElementById('add_color').value = null;

            return $.ajax({
                url: '{{ route("get-marker-colors") }}',
                type: 'get',
                data: {
                    act_costing_id: $('#add_ws').val(),
                },
                success: function (res) {
                    if (res) {
                        // Update this step
                        document.getElementById('add_color').innerHTML = res;

                        // Reset next step
                        document.getElementById('add_panel_id').innerHTML = null;
                        document.getElementById('add_panel_id').value = null;

                        // Open this step
                        $("#add_color").prop("disabled", false);

                        // Close next step
                        $("#add_panel_id").prop("disabled", true);
                    }
                },
            });
        }

        // Update Panel Select Option Based on Order WS and Color WS
        function updatePanelList() {
            document.getElementById('add_panel_id').value = null;
            return $.ajax({
                url: '{{ route("get-marker-panels") }}',
                type: 'get',
                data: {
                    act_costing_id: $('#add_ws').val(),
                    color: $('#add_color').val(),
                },
                success: function (res) {
                    if (res) {
                        // Update this step
                        document.getElementById('add_panel_id').innerHTML = res;

                        // Open this step
                        $("#add_panel_id").prop("disabled", false);
                    }
                },
            });
        }

        // Size yang ada di ratio form (dataRatio), additional hanya boleh untuk size ini
        // Ratio additional mengikuti ratio form (per so det & size)
        const dataRatioList = {!! json_encode($dataRatio->where('ratio', '>', 0)->map(fn ($ratio) => ['so_det_id' => (string) $ratio->so_det_id, 'size' => strtoupper(trim($ratio->size)), 'ratio' => $ratio->ratio])->values()) !!};
        const dataRatioSizes = [...new Set(dataRatioList.map(ratio => ratio.size))];

        function normalizeSize(size) {
            return String(size ?? '').trim().toUpperCase();
        }

        function isSizeInDataRatio(size) {
            return dataRatioSizes.includes(normalizeSize(size));
        }

        // Size yang sama (beda dest) hanya diambil satu baris :
        // prioritas so det yang sama dengan ratio form, jika tidak ada ambil baris pertama
        function assignFormRatio(rows) {
            rows.forEach(row => {
                row.form_ratio = 0;
                row.form_ratio_status = isSizeInDataRatio(row.size) ? 'duplicate' : 'not_in_ratio';
            });

            dataRatioSizes.forEach(size => {
                let sizeRatios = dataRatioList.filter(ratio => ratio.size == size);
                let sizeRows = rows.filter(row => normalizeSize(row.size) == size);

                let selectedRatio = null;
                let selectedRow = sizeRows.find(row => {
                    selectedRatio = sizeRatios.find(ratio => ratio.so_det_id == String(row.so_det_id));

                    return selectedRatio;
                });

                if (!selectedRow) {
                    selectedRow = sizeRows[0];
                    selectedRatio = sizeRatios[0];
                }

                if (selectedRow && selectedRatio) {
                    selectedRow.form_ratio = Number(selectedRatio.ratio);
                    selectedRow.form_ratio_status = 'selected';
                }
            });

            return rows;
        }

        // Ratio form untuk baris tertentu (so det sama, jika tidak ada ratio size tersebut)
        function getFormRatioForRow(row) {
            let size = normalizeSize(row.size);
            let sizeRatio = dataRatioList.find(ratio => ratio.size == size && ratio.so_det_id == String(row.so_det_id)) ?? dataRatioList.find(ratio => ratio.size == size);

            return sizeRatio ? Number(sizeRatio.ratio) : 0;
        }

        function sizeCellHtml(row, rowIndex) {
            if (row.form_ratio_status == 'not_in_ratio') {
                return row.size_dest + ' <span class="badge bg-secondary ms-1">Tidak ada di ratio</span>';
            }

            let isSelected = row.form_ratio_status == 'selected';
            let radio = '<input type="radio" class="form-check-input me-1" name="pick-size-' + dataRatioSizes.indexOf(normalizeSize(row.size)) + '" onchange="selectSizeRow(' + rowIndex + ')" ' + (isSelected ? 'checked' : '') + ' title="Pilih baris yang dipakai untuk size ini" />';

            if (isSelected) {
                return '<label class="mb-0 fw-bold" style="cursor: pointer;">' + radio + row.size_dest + '</label>';
            }

            return '<label class="mb-0" style="cursor: pointer;">' + radio + row.size_dest + ' <span class="badge bg-warning text-dark ms-1">Tidak dipakai</span></label>';
        }

        function ratioInputHtml(row, rowIndex) {
            // Size tidak ada di ratio form / tidak dipakai, ratio dikunci 0
            if (row.form_ratio_status != 'selected') {
                return '<input type="number" class="form-control form-control-sm text-center text-muted" id="add-ratio-' + rowIndex + '" name="add_ratio[' + rowIndex + ']" value="0" title="' + (row.form_ratio_status == 'duplicate' ? 'Size ini memakai baris lain' : 'Size tidak ada di ratio form') + '" readonly />';
            }

            // Ratio Input (mengikuti ratio form)
            return '<input type="number" class="form-control form-control-sm text-center fw-bold" id="add-ratio-' + rowIndex + '" name="add_ratio[' + rowIndex + ']" value="' + row.form_ratio + '" title="Ratio mengikuti ratio form" readonly />';
        }

        function cutQtyInputHtml(row, rowIndex) {
            return '<input type="number" class="form-control form-control-sm text-center' + (row.form_ratio_status == 'selected' ? ' fw-bold' : ' text-muted') + '" id="add-cut-qty-' + rowIndex + '" name="add_cut_qty[' + rowIndex + ']" readonly />';
        }

        // Pilih baris yang dipakai untuk size tersebut (size sama beda dest)
        function selectSizeRow(rowIndex) {
            let selectedData = orderQtyDatatable.row(rowIndex).data();
            let size = normalizeSize(selectedData.size);

            orderQtyDatatable.rows().every(function (index) {
                let row = this.data();

                if (normalizeSize(row.size) != size) {
                    return;
                }

                row.form_ratio = index == rowIndex ? getFormRatioForRow(row) : 0;
                row.form_ratio_status = index == rowIndex ? 'selected' : 'duplicate';

                // Update tampilan tanpa reload (serverSide)
                $(this.node()).toggleClass('table-secondary text-muted', row.form_ratio_status != 'selected');
                $(orderQtyDatatable.cell(index, 2).node()).html(sizeCellHtml(row, index));
                $(orderQtyDatatable.cell(index, 5).node()).html(ratioInputHtml(row, index));
                $(orderQtyDatatable.cell(index, 6).node()).html(cutQtyInputHtml(row, index));
            });

            calculateAllRatio(document.getElementById('qty_ply_total'));
        }

        // Size ratio form yang tidak ada di size list additional
        function getMissingDataRatioSizes() {
            let additionalSizes = orderQtyDatatable.data().toArray().map(row => normalizeSize(row.size));

            return dataRatioSizes.filter(size => !additionalSizes.includes(size));
        }

        function updateAdditionalSizeAlert() {
            let alertElement = document.getElementById('additional-size-alert');
            let missingSizes = orderQtyDatatable.data().count() > 0 ? getMissingDataRatioSizes() : [];

            if (missingSizes.length > 0) {
                document.getElementById('additional-size-alert-text').innerText = "Size tidak lengkap. Size " + missingSizes.join(", ") + " dari ratio form tidak ada di WS/Color ini.";
                alertElement.classList.remove('d-none');
            } else {
                alertElement.classList.add('d-none');
            }
        }

        // Order Qty Datatable (Size|Ratio|Cut Qty)
        let orderQtyDatatable = $("#orderQtyDatatable").DataTable({
            createdRow: function (row, data) {
                // Size di luar ratio form / size duplikat ditampilkan redup
                if (data.form_ratio_status != 'selected') {
                    $(row).addClass('table-secondary text-muted');
                }
            },
            ordering: false,
            processing: true,
            serverSide: true,
            paging: false,
            ajax: function (data, callback, settings) {
                // WS / Color belum lengkap, size list dikosongkan
                if (!$('#add_ws').val() || !$('#add_color').val()) {
                    callback({
                        draw: data.draw,
                        recordsTotal: 0,
                        recordsFiltered: 0,
                        data: [],
                    });

                    return;
                }

                data.act_costing_id = $('#add_ws').val();
                data.color = $('#add_color').val();

                $.ajax({
                    url: '{{ route("get-general-sizes") }}',
                    type: 'get',
                    dataType: 'json',
                    data: data,
                    success: function (res) {
                        res.data = assignFormRatio(res.data ?? []);

                        callback(res);
                    },
                    error: function (jqXHR) {
                        console.log(jqXHR);

                        callback({
                            draw: data.draw,
                            recordsTotal: 0,
                            recordsFiltered: 0,
                            data: [],
                        });
                    },
                });
            },
            columns: [
                {
                    data: 'no_ws'
                },
                {
                    data: 'color'
                },
                {
                    data: 'size_dest',
                    className: "text-center",
                    render: (data, type, row, meta) => {
                        return sizeCellHtml(row, meta.row);
                    }
                },
                {
                    data: 'size' // size input
                },
                {
                    data: 'so_det_id' // detail so input
                },
                {
                    data: 'so_det_id' // ratio input
                },
                {
                    data: 'so_det_id' // cut qty input
                }
            ],
            columnDefs: [
                {
                    // Size Input
                    targets: [3],
                    className: "d-none",
                    render: (data, type, row, meta) => {
                        // Hidden Size Input
                        return '<input type="hidden" class="form-control" id="add-size-' + meta.row + '" name="add_size['+meta.row+']" value="' + data + '" readonly />'
                    }
                },
                {
                    // SO Detail Input
                    targets: [4],
                    className: "d-none",
                    render: (data, type, row, meta) => {
                        // Hidden Detail SO Input
                        return '<input type="hidden" id="add-so-det-id-' + meta.row + '" name="add_so_det_id['+meta.row+']" value="' + data + '" readonly />'
                    }
                },
                {
                    // Ratio Input
                    targets: [5],
                    render: (data, type, row, meta) => {
                        return ratioInputHtml(row, meta.row);
                    }
                },
                {
                    // Cut Qty Input
                    targets: [6],
                    render: (data, type, row, meta) => {
                        // Cut Qty Input
                        return cutQtyInputHtml(row, meta.row);
                    }
                }
            ],
        });

        // Update Order Qty Datatable
        async function updateSizeList() {
            await orderQtyDatatable.ajax.reload(() => {
                // Get Sizes Count ( for looping over sizes input )
                document.getElementById('jumlah_so_det').value = orderQtyDatatable.data().count();

                // Hitung cut qty dari ratio form
                calculateAllRatio(document.getElementById('qty_ply_total'));

                // Notif size tidak lengkap
                updateAdditionalSizeAlert();
            });
        }

        // Calculate Cut Qty Based on Ratio and Spread Qty ( Ratio * Spread Qty )
        function calculateRatio(id) {
            let ratio = document.getElementById('add-ratio-'+id).value;
            let gelarQty = $("#qty_ply_total").val();

            // Cut Qty Formula
            document.getElementById('add-cut-qty-'+id).value = ratio * gelarQty;

            // Call Calculate Total Ratio Function ( for order qty datatable summary )
            calculateTotalRatio();
        }

        // Calculate Total Ratio
        function calculateTotalRatio() {
            // Get Sizes Count
            let totalSize = document.getElementById('jumlah_so_det').value;

            let totalRatio = 0;
            let totalCutQty = 0;

            // Looping Over Sizes Input
            for (let i = 0; i < totalSize; i++) {
                // Sum Ratio and Cut Qty
                totalRatio += Number(document.getElementById('add-ratio-'+i).value);
                totalCutQty += Number(document.getElementById('add-cut-qty-'+i).value);
            }

            // Set Ratio and Cut Qty ( order qty datatable summary )
            document.getElementById("total_ratio").innerText = totalRatio;
            document.getElementById("total_cut_qty").innerText = totalCutQty;
        }

        // Calculate All Cut Qty at Once Based on Spread Qty
        function calculateAllRatio(element) {
            // Get Sizes Count
            let totalSize = document.getElementById('jumlah_so_det').value;

            let gelarQty = element.value;

            // Looping Over Sizes Input
            for (let i = 0; i < totalSize; i++) {
                // Calculate Cut Qty
                let ratio = document.getElementById('add-ratio-'+i).value;

                // Cut Qty Formula
                document.getElementById('add-cut-qty-'+i).value = ratio * gelarQty;
            }

            // Call Calculate Total Ratio Function ( for order qty datatable summary )
            calculateTotalRatio();
        }

        document.getElementById('additional-modal').addEventListener('shown.bs.modal', event => {
            generating = 'true';
        });

        document.getElementById('additional-modal').addEventListener('hidden.bs.modal', event => {
            generating = 'false';
        });

        // Validasi size additional harus ada di ratio form (dataRatio)
        function validateAdditionalStockerSizes() {
            let totalSize = document.getElementById('jumlah_so_det').value;
            let invalidSizes = [];
            let totalRatio = 0;

            for (let i = 0; i < totalSize; i++) {
                let ratio = Number(document.getElementById('add-ratio-'+i).value);
                let size = document.getElementById('add-size-'+i).value;
                let rowData = orderQtyDatatable.row(i).data();

                if (!rowData || ratio != Number(rowData.form_ratio)) {
                    invalidSizes.push(size);
                }

                totalRatio += ratio;
            }

            let missingSizes = getMissingDataRatioSizes();
            if (missingSizes.length > 0) {
                return "Size tidak lengkap. Size " + missingSizes.join(", ") + " dari ratio form tidak ada di WS/Color ini.";
            }

            if (invalidSizes.length > 0) {
                return "Ratio size " + invalidSizes.join(", ") + " tidak sama dengan ratio form";
            }

            if (totalRatio < 1) {
                return "Ratio belum diisi";
            }

            return null;
        }

        function submitAdditionalStocker() {
            let e = document.getElementById("add-additional-stocker-form");

            let invalidMessage = validateAdditionalStockerSizes();
            if (invalidMessage) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Peringatan',
                    text: invalidMessage,
                });

                return;
            }

            document.getElementById("loading").classList.remove("d-none");

            clearModified();

            $.ajax({
                url: e.getAttribute('action'),
                type: e.getAttribute('method'),
                data: new FormData(e),
                processData: false,
                contentType: false,
                success: async function(res) {
                    document.getElementById("loading").classList.add("d-none");

                    // Success Response
                    if (res.status == 200) {
                        // When Actually Success :

                        // Reset This Form
                        e.reset();

                        // Success Alert
                        Swal.fire({
                            icon: 'success',
                            title: 'Data Additional berhasil disimpan',
                            text: res.message,
                            showCancelButton: false,
                            showConfirmButton: true,
                            confirmButtonText: 'Oke',
                            timer: 5000,
                            timerProgressBar: true
                        }).then(() => {
                            // Reset Step ( back to step one )
                            resetStep();

                            window.location.reload();
                        });
                    } else {
                        // When Actually Error :

                        // Error Alert
                        iziToast.error({
                            title: 'Error',
                            message: res.message,
                            position: 'topCenter'
                        });
                    }

                    // Reload Order Qty Datatable
                    orderQtyDatatable.ajax.reload();

                    // If There Are Some Additional Error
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
                    document.getElementById("loading").classList.add("d-none");

                    // Error Response

                    let res = jqXHR.responseJSON;
                    let message = '';
                    let i = 0;

                    for (let key in res.errors) {
                        message = res.errors[key];
                        document.getElementById(key).classList.add('is-invalid');
                        modified.push(
                            [key, '.classList', '.remove(', "'is-invalid')"],
                        )

                        if (i == 0) {
                            document.getElementById(key).focus();
                            i++;
                        }
                    };
                }
            });
        }

        // Reset Step
        async function resetStep() {
            await $("#add_ws").val(null).trigger("change");
            await $("#add_color").val(null).trigger("change");
            await $("#add_panel_id").val(null).trigger("change");
            await $("#add_color").prop("disabled", true);
            await $("#add_panel_id").prop("disabled", true);
        }

        // MAIN
        function printStocker(index, bypass) {
            // Cek stock complement dulu (sekali, sebelum print)
            if (bypass === undefined) {
                confirmComplementStock(getComplementShortage(info => info.index == index), (result) => printStocker(index, result));
                return;
            }

            generating = true;

            let stockerForm = new FormData(document.getElementById("stocker-form"));
            appendComplementBypass(stockerForm, bypass);

            let no_ws = document.getElementById("no_ws").value;
            let style = document.getElementById("style").value;
            let color = document.getElementById("color").value;
            let panel = document.getElementById("panel").value;
            let no_form_cut = document.getElementById("no_form_cut").value;
            let current_size = document.getElementById("size_"+index).value;

            let fileName = [
                no_ws,
                style,
                color,
                panel,
                no_form_cut,
                current_size,
            ].join('-');

            Swal.fire({
                title: 'Please Wait...',
                html: 'Exporting Data...',
                didOpen: () => {
                    Swal.showLoading()
                },
                allowOutsideClick: false,
            });

            $.ajax({
                url: '{{ route('print-stocker') }}/'+index,
                type: 'post',
                processData: false,
                contentType: false,
                data: stockerForm,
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
                        link.download = fileName+".pdf";
                        link.click();

                        swal.close();

                        window.location.reload();
                    }

                    generating = false;
                },
                error: async function(jqXHR) {
                    console.log(jqXHR);

                    generating = false;

                    // 422 : ditolak validasi (mis. form sebelumnya belum print), tidak perlu coba lagi
                    if (jqXHR.status == 422) {
                        showPrintRejected(await readBlobErrorMessage(jqXHR));
                        return;
                    }

                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Terjadi kesalahan',
                        confirmButtonText: 'Coba Lagi',
                        showCancelButton: true,
                        cancelButtonText: 'Batalkan',
                    }).then(result => {
                        if (result.isConfirmed) {
                            printStocker(index, bypass); // Retry the request
                        }
                    });
                }
            });
        }

        function printStockerAllSize(part, group, total, bypass) {
            // Cek stock complement dulu (sekali, sebelum print)
            if (bypass === undefined) {
                confirmComplementStock(getComplementShortage(info => info.partDetailId == part), (result) => printStockerAllSize(part, group, total, result));
                return;
            }

            generating = true;

            let stockerForm = new FormData(document.getElementById("stocker-form"));
            appendComplementBypass(stockerForm, bypass);

            let no_ws = document.getElementById("no_ws").value;
            let style = document.getElementById("style").value;
            let color = document.getElementById("color").value;
            let panel = document.getElementById("panel").value;
            let no_form_cut = document.getElementById("no_form_cut").value;

            let fileName = [
                no_ws,
                style,
                color,
                panel,
                part,
                no_form_cut
            ].join('-');

            Swal.fire({
                title: 'Please Wait...',
                html: 'Exporting Data...',
                didOpen: () => {
                    Swal.showLoading()
                },
                allowOutsideClick: false,
            });

            $.ajax({
                url: '{{ route('print-stocker-all-size') }}/'+part,
                type: 'post',
                processData: false,
                contentType: false,
                data: stockerForm,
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
                        link.download = fileName+".pdf";
                        link.click();

                        swal.close();

                        window.location.reload();
                    }
                    generating = false;
                },
                error: async function(jqXHR) {
                    console.log(jqXHR);

                    generating = false;

                    // 422 : ditolak validasi (mis. form sebelumnya belum print), tidak perlu coba lagi
                    if (jqXHR.status == 422) {
                        showPrintRejected(await readBlobErrorMessage(jqXHR));
                        return;
                    }

                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Terjadi kesalahan',
                        confirmButtonText: 'Coba Lagi',
                        showCancelButton: true,
                        cancelButtonText: 'Batalkan',
                    }).then(result => {
                        if (result.isConfirmed) {
                            printStockerAllSize(part, group, total, bypass); // Retry the request
                        }
                    });
                }
            });
        }

        function massChange(element) {
            let dataGroup = element.getAttribute('data-group');
            let dataChecked = element.checked;

            let similarElements = document.getElementsByClassName(dataGroup);

            for (let i = 0; i < similarElements.length; i++) {
                similarElements[i].checked = dataChecked;
            };
        }

        // MAIN
        function generateCheckedStocker(bypass) {
            let generateStockerCheck = document.getElementsByClassName('generate-stocker-check');

            // Cek stock complement dulu untuk part yang diceklis (sekali, sebelum print)
            if (bypass === undefined) {
                let checkedParts = $('.generate-stocker-check:checked').map(function () { return String(this.value); }).get();

                if (checkedParts.length > 0) {
                    confirmComplementStock(getComplementShortage(info => checkedParts.includes(String(info.partDetailId))), (result) => generateCheckedStocker(result));
                    return;
                }
            }

            let checkedCount = 0;
            for (let i = 0; i < generateStockerCheck.length; i++) {
                if (generateStockerCheck[i].checked) {
                    checkedCount++;
                }
            }

            if (checkedCount > 0) {
                generating = true;

                let stockerForm = new FormData(document.getElementById("stocker-form"));
                appendComplementBypass(stockerForm, bypass);

                let no_ws = document.getElementById("no_ws").value;
                let style = document.getElementById("style").value;
                let color = document.getElementById("color").value;
                let panel = document.getElementById("panel").value;
                let no_form_cut = document.getElementById("no_form_cut").value;

                let fileName = [
                    no_ws,
                    style,
                    color,
                    panel,
                    no_form_cut
                ].join('-');

                Swal.fire({
                    title: 'Please Wait...',
                    html: 'Exporting Data...',
                    didOpen: () => {
                        Swal.showLoading()
                    },
                    allowOutsideClick: false,
                });

                $.ajax({
                    url: '{{ route('print-stocker-checked') }}',
                    type: 'post',
                    processData: false,
                    contentType: false,
                    data: stockerForm,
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
                            link.download = fileName+".pdf";
                            link.click();

                            swal.close();

                            window.location.reload();
                        }

                        generating = false;
                    },
                    error: async function(jqXHR) {
                        console.log(jqXHR);

                        generating = false;

                        // 422 : ditolak validasi (mis. form sebelumnya belum print), tidak perlu coba lagi
                        if (jqXHR.status == 422) {
                            showPrintRejected(await readBlobErrorMessage(jqXHR));
                            return;
                        }

                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Terjadi kesalahan',
                            confirmButtonText: 'Coba Lagi',
                            showCancelButton: true,
                            cancelButtonText: 'Batalkan',
                        }).then(result => {
                            if (result.isConfirmed) {
                                generateCheckedStocker(bypass); // Retry the request
                            }
                        });
                    }
                });
            } else {
                Swal.fire({
                    icon:'warning',
                    title: 'Warning',
                    html: 'Harap ceklis stocker yang akan di print',
                });
            }
        }

        // Print ditolak server (422) : tampilkan pesan, lalu reload supaya status & range ter-update
        function showPrintRejected(message) {
            Swal.fire({
                icon: 'warning',
                title: 'Tidak Bisa Print',
                html: '<div class="text-start" style="white-space: pre-line;">' + $('<div>').text(message).html() + '</div>',
                confirmButtonText: 'Refresh Halaman',
                showCancelButton: true,
                cancelButtonText: 'Tutup',
            }).then(result => {
                if (result.isConfirmed) {
                    window.location.reload();
                }
            });
        }

        // Baca pesan error dari response blob (request print memakai responseType blob)
        async function readBlobErrorMessage(jqXHR) {
            try {
                if (jqXHR.response instanceof Blob) {
                    let json = JSON.parse(await jqXHR.response.text());

                    if (json && json.message) {
                        return json.message;
                    }
                }
            } catch (e) {
                console.log(e);
            }

            return 'Terjadi kesalahan';
        }

        function generateCheckedStockerAdd() {
            let generateStockerCheck = document.getElementsByClassName('generate-stocker-check-add');

            let checkedCount = 0;
            for (let i = 0; i < generateStockerCheck.length; i++) {
                if (generateStockerCheck[i].checked) {
                    checkedCount++;
                }
            }

            if (checkedCount > 0) {
                generating = true;

                let stockerForm = new FormData(document.getElementById("stocker-form"));

                let no_ws = document.getElementById("no_ws_add").value;
                let style = document.getElementById("style_add").value;
                let color = document.getElementById("color_add").value;
                let panel = document.getElementById("panel_add").value;
                let no_form_cut = document.getElementById("no_form_cut").value;

                let fileName = [
                    no_ws,
                    style,
                    color,
                    panel,
                    no_form_cut
                ].join('-');

                Swal.fire({
                    title: 'Please Wait...',
                    html: 'Exporting Data...',
                    didOpen: () => {
                        Swal.showLoading()
                    },
                    allowOutsideClick: false,
                });

                $.ajax({
                    url: '{{ route('print-stocker-checked-add') }}',
                    type: 'post',
                    processData: false,
                    contentType: false,
                    data: stockerForm,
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
                            link.download = fileName+".pdf";
                            link.click();

                            swal.close();

                            window.location.reload();
                        }

                        generating = false;
                    },
                    error: async function(jqXHR) {
                        console.log(jqXHR);

                        generating = false;

                        let message = await readBlobErrorMessage(jqXHR);

                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: message,
                            confirmButtonText: 'Coba Lagi',
                            showCancelButton: true,
                            cancelButtonText: 'Batalkan',
                        }).then(result => {
                            if (result.isConfirmed) {
                                generateCheckedStockerAdd(); // Retry the request
                            }
                        });
                    }
                });
            } else {
                Swal.fire({
                    icon:'warning',
                    title: 'Warning',
                    html: 'Harap ceklis stocker yang akan di print',
                });
            }
        }

        function printNumbering(index, type=null) {
            generating = true;

            let stockerForm = new FormData(document.getElementById("stocker-form"));

            stockerForm.append("type", type);

            let no_ws = document.getElementById("no_ws").value;
            let style = document.getElementById("style").value;
            let color = document.getElementById("color").value;
            let panel = document.getElementById("panel").value;
            let no_form_cut = document.getElementById("no_form_cut").value;
            let current_size = document.getElementById("size_"+index).value;

            let fileName = [
                no_ws,
                style,
                color,
                panel,
                no_form_cut,
                current_size,
            ].join('-');

            Swal.fire({
                title: 'Please Wait...',
                html: 'Exporting Data...',
                didOpen: () => {
                    Swal.showLoading()
                },
                allowOutsideClick: false,
            });

            $.ajax({
                url: '{{ route('print-numbering') }}/'+index,
                type: 'post',
                processData: false,
                contentType: false,
                data: stockerForm,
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
                        link.download = fileName+".pdf";
                        link.click();
                    }

                    window.location.reload();

                    generating = false;
                },
                error: function(jqXHR) {
                    console.log(jqXHR);

                    generating = false;

                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Terjadi kesalahan',
                        confirmButtonText: 'Coba Lagi',
                        showCancelButton: true,
                        cancelButtonText: 'Batalkan',
                    }).then(result => {
                        if (result.isConfirmed) {
                            printNumbering(); // Retry the request
                        }
                    });
                }
            });
        }

        function generateCheckedNumbering(type = null) {
            type ? type = type : type = 'numbering';

            generating = true;

            let generateNumberingCheck = document.getElementsByClassName('generate-num-check');

            let checkedCount = 0;
            for (let i = 0; i < generateNumberingCheck.length; i++) {
                if (generateNumberingCheck[i].checked) {
                    checkedCount++;
                }
            }

            if (checkedCount > 0) {
                let stockerForm = new FormData(document.getElementById("stocker-form"));

                stockerForm.append('type', type);

                let no_ws = document.getElementById("no_ws").value;
                let style = document.getElementById("style").value;
                let color = document.getElementById("color").value;
                let panel = document.getElementById("panel").value;
                let no_form_cut = document.getElementById("no_form_cut").value;

                let fileName = [
                    no_ws,
                    style,
                    color,
                    panel,
                    no_form_cut,
                ].join('-');

                Swal.fire({
                    title: 'Please Wait...',
                    html: 'Exporting Data...',
                    didOpen: () => {
                        Swal.showLoading()
                    },
                    allowOutsideClick: false,
                });

                $.ajax({
                    url: '{{ route('print-numbering-checked') }}',
                    type: 'post',
                    processData: false,
                    contentType: false,
                    data: stockerForm,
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
                            link.download = fileName+".pdf";
                            link.click();
                        }

                        window.location.reload();

                        generating = false;
                    },
                    error: function(jqXHR) {
                        console.log(jqXHR);

                        generating = false;

                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Terjadi kesalahan',
                            confirmButtonText: 'Coba Lagi',
                            showCancelButton: true,
                            cancelButtonText: 'Batalkan',
                        }).then(result => {
                            if (result.isConfirmed) {
                                generateCheckedNumbering(); // Retry the request
                            }
                        });
                    }
                });
            } else {
                Swal.fire({
                    icon:'warning',
                    title: 'Warning',
                    html: 'Harap ceklis numbering yang akan di print',
                });
            }
        }

        // COMPLEMENT
        function generateCheckedStockerCom(idx) {
            let generateStockerCheck = document.getElementsByClassName('generate-stocker-check-com-'+idx);

            let checkedCount = 0;
            for (let i = 0; i < generateStockerCheck.length; i++) {
                if (generateStockerCheck[i].checked) {
                    checkedCount++;
                }
            }

            console.log()

            if (checkedCount > 0) {
                generating = true;

                let stockerForm = new FormData(document.getElementById("stocker-form-com-"+idx));

                let no_ws = document.getElementById("no_ws_com_"+idx).value;
                let style = document.getElementById("style_com_"+idx).value;
                let color = document.getElementById("color_com_"+idx).value;
                let panel = document.getElementById("panel_com_"+idx).value;
                let no_form_cut = document.getElementById("no_form_cut_com_"+idx).value;

                let fileName = [
                    no_ws,
                    style,
                    color,
                    panel,
                    no_form_cut
                ].join('-');

                Swal.fire({
                    title: 'Please Wait...',
                    html: 'Exporting Data...',
                    didOpen: () => {
                        Swal.showLoading()
                    },
                    allowOutsideClick: false,
                });

                $.ajax({
                    url: '{{ route('print-stocker-checked') }}',
                    type: 'post',
                    processData: false,
                    contentType: false,
                    data: stockerForm,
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
                            link.download = fileName+".pdf";
                            link.click();

                            swal.close();

                            window.location.reload();
                        }

                        generating = false;
                    },
                    error: function(jqXHR) {
                        console.log(jqXHR);

                        generating = false;

                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Terjadi kesalahan',
                            confirmButtonText: 'Coba Lagi',
                            showCancelButton: true,
                            cancelButtonText: 'Batalkan',
                        }).then(result => {
                            if (result.isConfirmed) {
                                generateCheckedStocker(); // Retry the request
                            }
                        });
                    }
                });
            } else {
                Swal.fire({
                    icon:'warning',
                    title: 'Warning',
                    html: 'Harap ceklis stocker yang akan di print',
                });
            }
        }

        function generateCheckedStockerAddCom(idx) {
            let generateStockerCheck = document.getElementsByClassName('generate-stocker-check-add-com-'+idx);

            let checkedCount = 0;
            for (let i = 0; i < generateStockerCheck.length; i++) {
                if (generateStockerCheck[i].checked) {
                    checkedCount++;
                }
            }

            if (checkedCount > 0) {
                generating = true;

                let stockerForm = new FormData(document.getElementById("stocker-form="+idx));

                let no_ws = document.getElementById("no_ws_add_com_"+idx).value;
                let style = document.getElementById("style_add_com_"+idx).value;
                let color = document.getElementById("color_add_com_"+idx).value;
                let panel = document.getElementById("panel_add_com_"+idx).value;
                let no_form_cut = document.getElementById("no_form_cut_com_"+idx).value;

                let fileName = [
                    no_ws,
                    style,
                    color,
                    panel,
                    no_form_cut
                ].join('-');

                Swal.fire({
                    title: 'Please Wait...',
                    html: 'Exporting Data...',
                    didOpen: () => {
                        Swal.showLoading()
                    },
                    allowOutsideClick: false,
                });

                $.ajax({
                    url: '{{ route('print-stocker-checked-add') }}',
                    type: 'post',
                    processData: false,
                    contentType: false,
                    data: stockerForm,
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
                            link.download = fileName+".pdf";
                            link.click();

                            swal.close();

                            window.location.reload();
                        }

                        generating = false;
                    },
                    error: async function(jqXHR) {
                        console.log(jqXHR);

                        generating = false;

                        let message = await readBlobErrorMessage(jqXHR);

                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: message,
                            confirmButtonText: 'Coba Lagi',
                            showCancelButton: true,
                            cancelButtonText: 'Batalkan',
                        }).then(result => {
                            if (result.isConfirmed) {
                                generateCheckedStockerAddCom(idx); // Retry the request
                            }
                        });
                    }
                });
            } else {
                Swal.fire({
                    icon:'warning',
                    title: 'Warning',
                    html: 'Harap ceklis stocker yang akan di print',
                });
            }
        }

        function printNumberingCom(index, type=null) {
            generating = true;

            let stockerForm = new FormData(document.getElementById("stocker-form"));

            stockerForm.append("type", type);

            let no_ws = document.getElementById("no_ws").value;
            let style = document.getElementById("style").value;
            let color = document.getElementById("color").value;
            let panel = document.getElementById("panel").value;
            let no_form_cut = document.getElementById("no_form_cut").value;
            let current_size = document.getElementById("size_"+index).value;

            let fileName = [
                no_ws,
                style,
                color,
                panel,
                no_form_cut,
                current_size,
            ].join('-');

            Swal.fire({
                title: 'Please Wait...',
                html: 'Exporting Data...',
                didOpen: () => {
                    Swal.showLoading()
                },
                allowOutsideClick: false,
            });

            $.ajax({
                url: '{{ route('print-numbering') }}/'+index,
                type: 'post',
                processData: false,
                contentType: false,
                data: stockerForm,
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
                        link.download = fileName+".pdf";
                        link.click();
                    }

                    window.location.reload();

                    generating = false;
                },
                error: function(jqXHR) {
                    console.log(jqXHR);

                    generating = false;

                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Terjadi kesalahan',
                        confirmButtonText: 'Coba Lagi',
                        showCancelButton: true,
                        cancelButtonText: 'Batalkan',
                    }).then(result => {
                        if (result.isConfirmed) {
                            printNumbering(index, type); // Retry the request
                        }
                    });
                }
            });
        }

        function generateCheckedNumberingCom(type = null) {
            type ? type = type : type = 'numbering';

            generating = true;

            let generateNumberingCheck = document.getElementsByClassName('generate-num-check');

            let checkedCount = 0;
            for (let i = 0; i < generateNumberingCheck.length; i++) {
                if (generateNumberingCheck[i].checked) {
                    checkedCount++;
                }
            }

            if (checkedCount > 0) {
                let stockerForm = new FormData(document.getElementById("stocker-form"));

                stockerForm.append('type', type);

                let no_ws = document.getElementById("no_ws").value;
                let style = document.getElementById("style").value;
                let color = document.getElementById("color").value;
                let panel = document.getElementById("panel").value;
                let no_form_cut = document.getElementById("no_form_cut").value;

                let fileName = [
                    no_ws,
                    style,
                    color,
                    panel,
                    no_form_cut,
                ].join('-');

                Swal.fire({
                    title: 'Please Wait...',
                    html: 'Exporting Data...',
                    didOpen: () => {
                        Swal.showLoading()
                    },
                    allowOutsideClick: false,
                });

                $.ajax({
                    url: '{{ route('print-numbering-checked') }}',
                    type: 'post',
                    processData: false,
                    contentType: false,
                    data: stockerForm,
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
                            link.download = fileName+".pdf";
                            link.click();
                        }

                        window.location.reload();

                        generating = false;
                    },
                    error: function(jqXHR) {
                        console.log(jqXHR);

                        generating = false;

                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Terjadi kesalahan',
                            confirmButtonText: 'Coba Lagi',
                            showCancelButton: true,
                            cancelButtonText: 'Batalkan',
                        }).then(result => {
                            if (result.isConfirmed) {
                                generateCheckedNumberingCom(); // Retry the request
                            }
                        });
                    }
                });
            } else {
                Swal.fire({
                    icon:'warning',
                    title: 'Warning',
                    html: 'Harap ceklis numbering yang akan di print',
                });
            }
        }

        // COMPLEMENT
        function printStockerCom(i, index) {
            generating = true;

            let stockerForm = new FormData(document.getElementById("stocker-form-com-"+i));

            let no_ws = document.getElementById("no_ws_com_"+i).value;
            let style = document.getElementById("style_com_"+i).value;
            let color = document.getElementById("color_com_"+i).value;
            let panel = document.getElementById("panel_com_"+i).value;
            let no_form_cut = document.getElementById("no_form_cut_com_"+i).value;
            let current_size = document.getElementById("size_com_"+i).value;

            let fileName = [
                no_ws,
                style,
                color,
                panel,
                no_form_cut,
                current_size,
            ].join('-');

            Swal.fire({
                title: 'Please Wait...',
                html: 'Exporting Data...',
                didOpen: () => {
                    Swal.showLoading()
                },
                allowOutsideClick: false,
            });

            $.ajax({
                url: '{{ route('print-stocker') }}/'+index,
                type: 'post',
                processData: false,
                contentType: false,
                data: stockerForm,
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
                        link.download = fileName+".pdf";
                        link.click();

                        swal.close();

                        window.location.reload();
                    }

                    generating = false;
                },
                error: function(jqXHR) {
                    console.log(jqXHR);

                    generating = false;

                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Terjadi kesalahan',
                        confirmButtonText: 'Coba Lagi',
                        showCancelButton: true,
                        cancelButtonText: 'Batalkan',
                    }).then(result => {
                        if (result.isConfirmed) {
                            printStockerCom(i, index); // Retry the request
                        }
                    });
                }
            });
        }

        function printStockerAllSizeCom(i, part) {
            generating = true;

            let stockerForm = new FormData(document.getElementById("stocker-form-com-"+i));

            let no_ws = document.getElementById("no_ws_com_"+i).value;
            let style = document.getElementById("style_com_"+i).value;
            let color = document.getElementById("color_com_"+i).value;
            let panel = document.getElementById("panel_com_"+i).value;
            let no_form_cut = document.getElementById("no_form_cut_com_"+i).value;

            let fileName = [
                no_ws,
                style,
                color,
                panel,
                part,
                no_form_cut
            ].join('-');

            Swal.fire({
                title: 'Please Wait...',
                html: 'Exporting Data...',
                didOpen: () => {
                    Swal.showLoading()
                },
                allowOutsideClick: false,
            });

            $.ajax({
                url: '{{ route('print-stocker-all-size') }}/'+part,
                type: 'post',
                processData: false,
                contentType: false,
                data: stockerForm,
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
                        link.download = fileName+".pdf";
                        link.click();

                        swal.close();

                        window.location.reload();
                    }
                    generating = false;
                },
                error: function(jqXHR) {
                    console.log(jqXHR);

                    generating = false;

                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Terjadi kesalahan',
                        confirmButtonText: 'Coba Lagi',
                        showCancelButton: true,
                        cancelButtonText: 'Batalkan',
                    }).then(result => {
                        if (result.isConfirmed) {
                            printStockerAllSize(part); // Retry the request
                        }
                    });
                }
            });
        }

        function rearrangeGroup(id, no_form) {
            Swal.fire({
                title: 'Rearrange Group',
                html: '<span class="text-danger"><b>Perhatian</b></span><br>Yakin akan merapikan ulang group data ini?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, Rapikan',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#dc3545',
            }).then((result) => {
                if (!result.isConfirmed) return;

                Swal.fire({
                    title: 'Please Wait...',
                    html: 'Rearranging Data...',
                    didOpen: () => {
                        Swal.showLoading()
                    },
                    allowOutsideClick: false,
                });

                $.ajax({
                    url: '{{ route('rearrange-group') }}',
                    type: 'post',
                    data: {
                        form_cut_id : id,
                        no_form : no_form
                    },
                    success: function(res) {
                        console.log("successs", res);

                        location.reload();
                    },
                    error: function(jqXHR) {
                        console.log("error", jqXHR);
                    }
                });
            });
        }

        function countStockerUpdate() {
            return Swal.fire({
                title: 'Recalculate range stocker?',
                html: '<span class="text-danger"><b>Perhatian</b></span><br>Yakin akan mengupdate data stocker ini?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, Update',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#dc3545',
            }).then((result) => {
                if (!result.isConfirmed) return;

                generating = true;

                Swal.fire({
                    title: 'Please Wait...',
                    html: 'Fixing Data...',
                    didOpen: () => {
                        Swal.showLoading()
                    },
                    allowOutsideClick: false,
                });

                let stockerForm = new FormData(document.getElementById("stocker-form"));

                console.log("count stocker update", stockerForm);

                return $.ajax({
                    url: '{{ route('count-stocker-update') }}',
                    type: 'post',
                    processData: false,
                    contentType: false,
                    data: stockerForm,
                    success: function(res) {
                        console.log("successs", res);

                        swal.close();

                        generating = false;
                    },
                    error: function(jqXHR) {
                        console.log("error", jqXHR);

                        swal.close();

                        generating = false;
                    }
                });
            });
        }

        document.getElementById('size-qty-modal').addEventListener('shown.bs.modal', event => {
            generating = true;
        });

        document.getElementById('size-qty-modal').addEventListener('hidden.bs.modal', event => {
            generating = false;
        });

        function modifyQty(element, index) {
            let currentVal = element.value;
            let originalElement = document.getElementById('mod_original_qty_'+index);
            let differenceElement = document.getElementById('mod_difference_qty_'+index);
            let rangeAwalElement = document.getElementById("mod_range_awal_"+index);
            let rangeAwalElementView = document.getElementById("mod_range_awal_view_"+index);
            let rangeAkhirElement = document.getElementById("mod_range_akhir_"+index);
            let rangeAkhirElementView = document.getElementById("mod_range_akhir_view_"+index);
            let noteElement = document.getElementById("mod_note_"+index);

            console.log(currentVal, originalElement.value);

            let difference = currentVal - originalElement.value;

            if (originalElement.value != currentVal) {
                rangeAkhirElement.value = Number(rangeAwalElement.value) ? Number(rangeAwalElement.value) + (currentVal - 1) : "-";
                rangeAkhirElementView.innerText = Number(rangeAwalElement.value) ? Number(rangeAwalElement.value) + (currentVal - 1) : "-";

                noteElement.value = difference > 0 ? "+"+difference : difference;
            } else {
                rangeAkhirElement.value = Number(rangeAwalElement.value) ? Number(rangeAwalElement.value) + (currentVal - 1) : "-";
                rangeAkhirElementView.innerText = Number(rangeAwalElement.value) ? Number(rangeAwalElement.value) + (currentVal - 1) : "-";

                noteElement.value = "";
            }

            differenceElement.value = difference;
        }

        function modifyGroupStocker(element, index) {
            let currentVal = element.value;
            let currentQty = element.options[element.selectedIndex].getAttribute('data-qty');
            let qtyCutElement = document.getElementById('mod_qty_cut_'+index);
            let originalElement = document.getElementById('mod_original_qty_'+index);
            let differenceElement = document.getElementById('mod_difference_qty_'+index);
            let ratioElement = document.getElementById('mod_ratio_'+index);
            let rangeAwalElement = document.getElementById("mod_range_awal_"+index);
            let rangeAwalElementView = document.getElementById("mod_range_awal_view_"+index);
            let rangeAkhirElement = document.getElementById("mod_range_akhir_"+index);
            let rangeAkhirElementView = document.getElementById("mod_range_akhir_view_"+index);
            let noteElement = document.getElementById("mod_note_"+index);

            let currentQtyRatio = Number(ratioElement.value) * Number(currentQty);
            originalElement.value = currentQtyRatio;
            qtyCutElement.value = currentQtyRatio;

            modifyQty(qtyCutElement, index);
        }

        function submitModifyQty() {
            Swal.fire({
                title: 'Please Wait...',
                html: 'Modifying Data...',
                didOpen: () => {
                    Swal.showLoading()
                },
                allowOutsideClick: false,
            });

            let modSizeQtyForm = new FormData(document.getElementById("mod-size-qty-form"));
            modSizeQtyForm.append("form_cut_id", document.getElementById("form_cut_id").value);
            modSizeQtyForm.append("no_form", document.getElementById("no_form_cut").value);

            return $.ajax({
                url: '{{ route('modify-size-qty') }}',
                type: 'post',
                data: modSizeQtyForm,
                processData: false,
                contentType: false,
                success: function(res) {
                    if (res) {
                        if (res.status == 200) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Perubahan qty size berhasil disimpan',
                                html: res.message,
                                showCancelButton: false,
                                showConfirmButton: true,
                                confirmButtonText: 'Oke',
                                timer: (res.status == 200 ? 5000 : 3000),
                                timerProgressBar: true
                            }).then(() => {
                                if (isNotNull(res.redirect)) {
                                    if (res.redirect != 'reload') {
                                        location.href = res.redirect;
                                    } else {
                                        location.reload();
                                    }
                                } else {
                                    location.reload();
                                }
                            });
                        } else {
                            iziToast.error({
                                title: 'error',
                                message: res.message,
                                position: 'topCenter'
                            });
                        }
                    }

                    swal.close();
                },
                error: function(jqXHR) {
                    iziToast.error({
                        title: 'error',
                        message: jqXHR.responseText,
                        position: 'topCenter'
                    });

                    swal.close();
                }
            });
        }

        function redirectToCut(select) {
            const url = select.value;
            if (url) {
                window.location.href = url;
            }
        }

        function addSeparatePart(index) {
            let wrapper = document.getElementById(`separate_qty_wrapper_${index}`);
            let targetQty = parseInt(wrapper.dataset.qty);

            // Create new input
            let input = document.createElement("input");
            input.type = "number";
            input.className = "form-control form-control-sm separate-part";
            input.name = `separate_qty[${index}][]`;
            input.onkeyup = () => validateAndAdjust(index, input);
            input.onchange = () => validateAndAdjust(index, input);
            input.oninput = () => validateAndAdjust(index, input);
            input.setAttribute("min", 0);

            wrapper.appendChild(input);
            redistributeEvenly(wrapper, targetQty);
        }

        function removeSeparatePart(index) {
            let wrapper = document.getElementById(`separate_qty_wrapper_${index}`);
            let targetQty = parseInt(wrapper.dataset.qty);

            let lastInput = Array.from(wrapper.querySelectorAll('input')).pop();
            if (lastInput) {
                wrapper.removeChild(lastInput);
                redistributeEvenly(wrapper, targetQty);
            }
        }

        function redistributeEvenly(wrapper, targetQty) {
            let parts = wrapper.querySelectorAll(".separate-part");
            let count = parts.length;
            let base = Math.floor(targetQty / count);
            let remainder = targetQty % count;

            parts.forEach((input, i) => {
                input.value = base + (i < remainder ? 1 : 0);
            });

            validateSeparateSum(wrapper.id.replace("separate_qty_wrapper_", ""));
        }

        function validateSeparateSum(index) {
            let wrapper = document.getElementById(`separate_qty_wrapper_${index}`);
            let targetQty = parseInt(wrapper.dataset.qty);
            let sum = 0;

            wrapper.querySelectorAll(".separate-part").forEach(input => {
                sum += parseInt(input.value) || 0;
            });

            let note = document.getElementById(`separate_qty_note_${index}`);
            if (sum === targetQty) {
                note.textContent = `✔ Total OK (${sum})`;
                note.style.color = "green";
            } else {
                note.textContent = `✘ Total ${sum} (qty awal : ${targetQty})`;
                note.style.color = "red";
            }
        }

        function validateAndAdjust(index, changedInput) {
            if (changedInput.value < 0) {
                changedInput.value = 0;
            }

            let wrapper = document.getElementById(`separate_qty_wrapper_${index}`);
            let targetQty = parseInt(wrapper.dataset.qty);
            let inputs = Array.from(wrapper.querySelectorAll(".separate-part"));

            // current sum vs target
            let sum = inputs.reduce((acc, inp) => acc + (parseInt(inp.value) || 0), 0);
            let diff = targetQty - sum;

            // start adjusting from the *next* input
            let i = (inputs.indexOf(changedInput) + 1) % inputs.length;

            // loop around until diff is eaten up
            while (diff !== 0) {
                let inp = inputs[i];
                let current = parseInt(inp.value) || 0;
                let newVal = current + diff;

                if (newVal < 0) {
                    inp.value = 0;
                    diff = newVal; // leftover negative still to fix
                } else {
                    inp.value = newVal;
                    diff = 0; // all good
                }

                i = (i + 1) % inputs.length;
            }

            validateSeparateSum(index);
        }

        function validateAllSeparates() {
            let allValid = true;

            document.querySelectorAll("[id^='separate_qty_wrapper_']").forEach(wrapper => {
                let index = wrapper.id.replace("separate_qty_wrapper_", "");
                validateSeparateSum(index);

                let targetQty = parseInt(wrapper.dataset.qty);
                let sum = 0;

                wrapper.querySelectorAll(".separate-part").forEach(input => {
                    sum += parseInt(input.value) || 0;
                });

                if (sum !== targetQty) {
                    allValid = false;
                }
            });

            return allValid;
        }

        function submitSeparate() {
            if (!validateAllSeparates()) {
                Swal.fire({
                    icon: 'error',
                    title: 'Validasi Gagal',
                    text: 'Pastikan semua total jumlah sesuai dengan qty awal sebelum melanjutkan.',
                });
                return;
            }

            Swal.fire({
                icon: 'question',
                title: 'Konfirmasi',
                text: 'Apakah Anda yakin ingin memisahkan stocker ini?',
                showCancelButton: true,
                confirmButtonText: 'Ya, Pisahkan',
                cancelButtonText: 'Tidak',
            }).then(result => {
                if (result.isConfirmed) {
                    separateStocker();
                }
            });
        }

        function separateStocker() {
            Swal.fire({
                title: 'Please Wait...',
                html: 'Modifying Data...',
                didOpen: () => {
                    Swal.showLoading()
                },
                allowOutsideClick: false,
            });

            let separateQtyForm = new FormData(document.getElementById("separate-qty-form"));
            separateQtyForm.append("form_cut_id", document.getElementById("form_cut_id").value);
            separateQtyForm.append("no_form", document.getElementById("no_form_cut").value);

            return $.ajax({
                url: '{{ route('separate-stocker') }}',
                type: 'post',
                data: separateQtyForm,
                processData: false,
                contentType: false,
                success: function(res) {
                    if (res) {
                        if (res.status == 200) {
                            Swal.fire({
                                icon: 'success',
                                title: res.message,
                                html: res.data ? res.data.join(" Berhasil dipisahkan. <br> ") : "",
                                showCancelButton: false,
                                showConfirmButton: true,
                                confirmButtonText: 'Oke',
                                timer: (res.status == 200 ? 5000 : 3000),
                                timerProgressBar: true
                            }).then(() => {
                                if (isNotNull(res.redirect)) {
                                    if (res.redirect != 'reload') {
                                        location.href = res.redirect;
                                    } else {
                                        location.reload();
                                    }
                                } else {
                                    location.reload();
                                }
                            });
                        } else {
                            iziToast.error({
                                title: 'error',
                                message: res.message,
                                position: 'topCenter'
                            });
                        }
                    }

                    swal.close();
                },
                error: function(jqXHR) {
                    iziToast.error({
                        title: 'error',
                        message: jqXHR.responseText,
                        position: 'topCenter'
                    });

                    swal.close();
                }
            });
        }
    </script>
@endsection
