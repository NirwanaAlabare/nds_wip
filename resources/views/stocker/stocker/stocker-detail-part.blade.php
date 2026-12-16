<div class="accordion mb-3" id="accordionPanelsStayOpenExample">
    @php
        $index;
        $partIndex;
    @endphp

    @foreach ($dataPartDetail as $partDetail)
        @php
            $generatable = true;
            $currentIndex = $index;
        @endphp
        <div class="accordion-item">
            <div class="d-flex justify-content-between align-items-center">
                <h2 class="accordion-header w-75">
                    <button class="accordion-button accordion-sb collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#panelsStayOpen-{{ $index }}" aria-expanded="false" aria-controls="panelsStayOpen-collapseTwo">
                        <div class="d-flex w-75 justify-content-between align-items-center">
                            <p class="w-25 mb-0">
                                {{ $partDetail->id ? $partDetail->nama_part." - ".$partDetail->bag : 'Belum ada Part' }}
                                @if ($partDetail->part_status == 'complement')
                                    <br><small class="text-muted">complement {{ $partDetail->panel_com }}</small>
                                @endif
                            </p>
                            <p class="w-50 mb-0">{{ $partDetail->id ? $partDetail->proses_tujuan : 'Belum ada Proses Part' }}</p>
                        </div>
                    </button>
                </h2>
                <div class="accordion-header-side col-3">
                    <div class="form-check ms-3">
                        <input class="form-check-input generate-stocker-check generate-{{ $partDetail->id }}" type="checkbox" id="generate_{{ $partIndex }}" name="generate_stocker[{{ $partIndex }}]" data-group="generate-{{ $partDetail->id }}" value="{{ $partDetail->id }}" onchange="massChange(this)" disabled>
                        <label class="form-check-label fw-bold text-sb">
                            Generate Stocker
                        </label>
                    </div>
                </div>
            </div>
            <div id="panelsStayOpen-{{ $index }}" class="accordion-collapse collapse">
                <div class="accordion-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table" id="table-ratio-{{ $index }}">
                            <thead>
                                <th>Size</th>
                                <th>Ratio</th>
                                <th>Qty Cut</th>
                                <th>Range Awal</th>
                                <th>Range Akhir</th>
                                <th>Generated</th>
                                @if ($partDetail->part_status == 'complement')
                                    <th>Stock</th>
                                @endif
                                <th>Print Stocker</th>
                                {{-- <th>Print Numbering</th> --}}
                            </thead>
                            <tbody>
                                @foreach ($dataRatio as $ratio)
                                    @php
                                        $partDetailId = $partDetail->id;

                                        // Get Ratio Output List Array
                                        $checkRatioOutputList = array_filter($ratioOutputList->getArrayCopy(), function ($ratioOutput) use ($currentGroup, $ratio, $partDetailId) { return  $ratioOutput['currentGroupRoll'] === $currentGroup && $ratioOutput['currentMarkerDetailId'] === $ratio->marker_detail_id && ($ratioOutput['currentPartDetailId'] ?? null) === $partDetailId; });

                                        // When Ratio Output List Exist
                                        if (isset($checkRatioOutputList) && count($checkRatioOutputList) > 0) {
                                            // When Found Ratio Output Qty is greater than current qty
                                            $foundIndex = array_key_first($checkRatioOutputList);
                                            if ($checkRatioOutputList[$foundIndex]['qty'] > (intval($ratio->ratio) * intval($currentTotal))) {
                                                $currentOutputQty = intval($ratio->ratio) * intval($currentTotal);
                                                $checkRatioOutputList[$foundIndex]['qty'] = intval($checkRatioOutputList[$foundIndex]['qty']) - $currentOutputQty;
                                            }
                                            // When less
                                            else {
                                                $currentOutputQty = $checkRatioOutputList[$foundIndex]['qty'];
                                                $checkRatioOutputList[$foundIndex]['qty'] = 0;
                                            }

                                            // Next Group Stocker
                                            $checkNextGroupStocker = $dataSpreading->formCutInputDetails->where('status', '!=', 'not complete')->where('group_roll',  $currentGroup)->where('group_stocker', '<', $currentGroupStocker)->first();
                                            if (!$checkNextGroupStocker) {
                                                $currentOutputQty += $checkRatioOutputList[$foundIndex]['qty'];
                                                $checkRatioOutputList[$foundIndex]['qty'] = 0;
                                            }

                                            // array_filter mengembalikan salinan, sisa qty-nya
                                            // ditulis balik supaya group berikutnya ikut terbaca
                                            $ratioOutputList[$foundIndex] = $checkRatioOutputList[$foundIndex];
                                        }
                                        // When Ratio Output List not Exist
                                        else {

                                            // Get Ratio Output Data
                                            // Output per part detail, fallback ke output tanpa part (form lama / belum terhubung ke part)
                                            $currentOutput = $dataRatioOutput ? $dataRatioOutput->where("marker_detail_id", $ratio->marker_detail_id)->where("group_roll", $currentGroup)->whereIn("part_detail_id", [$partDetail->id, null])->sortByDesc("part_detail_id")->first() : null;

                                            if ($currentOutput) {
                                                $currentOutputStock = $currentOutput['qty_output_aktual'];
                                                // When Found Ratio Output Qty is greater than current qty
                                                if ($currentOutput['qty_output_aktual'] > (intval($ratio->ratio) * intval($currentTotal))) {
                                                    $currentOutputQty = intval($ratio->ratio) * intval($currentTotal);
                                                    $currentOutputStock = $currentOutputStock - $currentOutputQty;
                                                }
                                                // When less
                                                else {
                                                    $currentOutputQty = $currentOutputStock;
                                                    $currentOutputStock = 0;
                                                }

                                                // Next Group Stocker
                                                $checkNextGroupStocker = $dataSpreading->formCutInputDetails->where('status', '!=', 'not complete')->where('group_roll',  $currentGroup)->where('group_stocker', '<', $currentGroupStocker)->first();
                                                if (!$checkNextGroupStocker) {
                                                    $currentOutputQty += $currentOutputStock;
                                                    $currentOutputStock = 0;
                                                }

                                                $ratioOutputList[] = [
                                                    "currentGroupRoll" => $currentGroup,
                                                    "currentMarkerDetailId" => $currentOutput["marker_detail_id"],
                                                    "currentPartDetailId" => $partDetailId,
                                                    "qty" => $currentOutputStock
                                                ];
                                            }
                                        }

                                        $currentModify = $currentModifySize ? $currentModifySize->where("group_stocker", "!=", $currentGroupStocker)->where("so_det_id", $ratio->so_det_id)->first() : null;

                                        $qty = intval($ratio->ratio) * intval($currentTotal);
                                        $qtyBefore = (intval($ratio->ratio) * intval($currentBefore)) + ($currentModify ? $currentModify['difference_qty'] : 0);

                                        // Qty sebelum group ini per part + size (qty aktual group-group sebelumnya)
                                        $partQtyBeforeKey = $partDetail->id."-".$ratio->so_det_id;
                                        if (isset($partQtyBefore) && isset($partQtyBefore[$partQtyBeforeKey])) {
                                            $qtyBefore = $partQtyBefore[$partQtyBeforeKey];
                                        }
                                    @endphp

                                    @php
                                        if (isset($currentOutputQty) && $currentOutputQty !== null) {
                                            $qty = $currentOutputQty;
                                        }

                                        if (isset($modifySizeQtyStocker) && $modifySizeQtyStocker) {
                                            $modifyThisStocker = null;
                                            if ($currentModifySizeQty > 0) {
                                                $modifyThisStocker = $modifySizeQtyStocker->where("group_stocker", $currentGroupStocker)->where("so_det_id", $ratio->so_det_id)->first();
                                            } else {
                                                $modifyThisStocker = $modifySizeQtyStocker->where("so_det_id", $ratio->so_det_id)->first();
                                            }

                                            if ($modifyThisStocker) {
                                                $qty = $qty + $modifyThisStocker->difference_qty;

                                                $currentModifySize->push(["so_det_id" => $ratio->so_det_id, "group_stocker" => $currentGroupStocker, "difference_qty" => $modifyThisStocker->difference_qty]);
                                            }
                                        }

                                        if ($qty > 0) :
                                            $stockerThis = $dataStocker ? $dataStocker->where("so_det_id", $ratio->so_det_id)->whereIn("part_detail_id", [$partDetail->id, null])->where("no_cut", $dataSpreading->no_cut)->where('ratio', '>', '0')->first() : null;
                                            $stockerBefore = $dataStocker ? $dataStocker->where("so_det_id", $ratio->so_det_id)->whereIn("part_detail_id", [$partDetail->id, null])->where("no_cut", "<", $dataSpreading->no_cut)->sortBy([['no_cut', 'desc'],['range_akhir', 'desc']])->filter(function ($item) { return ($item->ratio > 0 && ($item->difference_qty > 0 || $item->difference_qty == null)) || ($item->difference_qty > 0); })->first() : null;

                                            $rangeAwal = ($dataSpreading->no_cut > 1 || $dataSpreading->part_id == '3383' || $dataSpreading->part_id == '3401' ? ($stockerBefore ? ($stockerBefore->stocker_id !== null ? $stockerBefore->range_akhir + 1 + ($qtyBefore) : "-") : 1 + ($qtyBefore)) : 1 + ($qtyBefore));
                                            if (isset($partQtyBefore)) {
                                                $partQtyBefore[$partQtyBeforeKey] = $qtyBefore + $qty;
                                            }

                                            $rangeAkhir = ($dataSpreading->no_cut > 1 || $dataSpreading->part_id == '3383' || $dataSpreading->part_id == '3401' ? ($stockerBefore ? ($stockerBefore->stocker_id !== null ? $stockerBefore->range_akhir + $qty + ($qtyBefore) : "-") : $qty + ($qtyBefore)) : $qty + ($qtyBefore));
                                    @endphp
                                    <tr>
                                        <input type="hidden" name="part_detail_id[{{ $index }}]" id="part_detail_id_{{ $index }}" value="{{ $partDetail->id }}">
                                        <input type="hidden" name="ratio[{{ $index }}]" id="ratio_{{ $index }}" value="{{ $ratio->ratio }}">
                                        <input type="hidden" name="so_det_id[{{ $index }}]" id="so_det_id_{{ $index }}" value="{{ $ratio->so_det_id }}">
                                        <input type="hidden" name="size[{{ $index }}]" id="size_{{ $index }}" value="{{ $ratio->size }}">
                                        <input type="hidden" name="group[{{ $index }}]" id="group_{{ $index }}" value="{{ $currentGroup }}">
                                        <input type="hidden" name="group_stocker[{{ $index }}]" id="group_stocker_{{ $index }}" value="{{ $currentGroupStocker }}">
                                        <input type="hidden" name="qty_ply_group[{{ $index }}]" id="qty_ply_group_{{ $index }}" value="{{ $currentTotal }}">
                                        <input type="hidden" name="qty_cut[{{ $index }}]" id="qty_cut_{{ $index }}" value="{{ $qty }}">
                                        <input type="hidden" name="range_awal[{{ $index }}]" id="range_awal_{{ $index }}" value="{{ $rangeAwal }}">
                                        <input type="hidden" name="range_akhir[{{ $index }}]" id="range_akhir_{{ $index }}" value="{{ $rangeAkhir }}">

                                        <td>{{ $ratio->size_dest }}</td>
                                        <td>{{ $ratio->ratio }}</td>
                                        <td>{{ (intval($ratio->ratio) * intval($currentTotal)) != $qty ? $qty." (".(intval($ratio->ratio) * intval($currentTotal))."".(($qty - (intval($ratio->ratio) * intval($currentTotal))) > 0 ? "+".($qty - (intval($ratio->ratio) * intval($currentTotal))) : ($qty - (intval($ratio->ratio) * intval($currentTotal)))).")" : $qty }}</td>
                                        <td>{{ $rangeAwal }}</td>
                                        <td>{{ $rangeAkhir }}</td>
                                        <td>
                                            @if ($dataSpreading->no_cut > 1 || $dataSpreading->part_id == '3383')
                                                @if ($stockerBefore)
                                                    @if ($stockerBefore->stocker_id !== null)
                                                        @if ($stockerThis && $stockerThis->stocker_id !== null)
                                                            <i class="fa fa-check"></i>
                                                        @else
                                                            <i class="fa fa-times"></i>
                                                        @endif
                                                    @else
                                                        @php $generatable = false; @endphp
                                                        <i class="fa fa-minus"></i>
                                                    @endif
                                                @else
                                                    @if ($stockerThis && $stockerThis->stocker_id !== null)
                                                        <i class="fa fa-check"></i>
                                                    @else
                                                        <i class="fa fa-times"></i>
                                                    @endif
                                                @endif
                                            @else
                                                @if ($stockerThis && $stockerThis->stocker_id !== null)
                                                    <i class="fa fa-check"></i>
                                                @else
                                                    <i class="fa fa-times"></i>
                                                @endif
                                            @endif
                                        </td>
                                        @if ($partDetail->part_status == 'complement')
                                            @php
                                                // Stock part complement : total stocker vs cutting part sumber (semua form)
                                                $complementStock = isset($dataComplementStock) ? $dataComplementStock->get($partDetail->id."-".$ratio->so_det_id) : null;
                                            @endphp
                                            <td class="align-middle" style="min-width: 90px; cursor: pointer;" title="Lihat overview cutting vs stocker" onclick="showComplementStock('{{ $partDetail->id }}', '{{ $ratio->so_det_id }}', '{{ $ratio->size_dest }}', '{{ $partDetail->nama_part }}')">
                                                @if ($complementStock)
                                                    @php
                                                        // Stock = cutting part sumber - stocker complement yang sudah dicetak
                                                        $stockCutting = $complementStock['cutting_qty'];
                                                        $stockStocker = $complementStock['stocker_qty'];
                                                        $stockQty = $stockCutting - $stockStocker;
                                                        $stockPrinted = $stockerThis && $stockerThis->stocker_id !== null;

                                                        if ($stockPrinted) {
                                                            // Sudah diprint : sisa stock sebenarnya (termasuk stocker baris ini), bar = persentase terpakai
                                                            $stockOver = $stockQty < 0;
                                                            $stockPercent = $stockCutting > 0 ? min(100, round($stockStocker / $stockCutting * 100)) : ($stockStocker > 0 ? 100 : 0);
                                                        } else {
                                                            // Belum diprint : stock tersedia vs qty yang akan diprint
                                                            $stockOver = $stockQty < $qty;
                                                            $stockPercent = $qty > 0 ? max(0, min(100, round($stockQty / $qty * 100))) : 100;
                                                        }
                                                    @endphp
                                                    {{-- Data untuk cek stock sebelum print (bypass kalau stock kurang) --}}
                                                    <span class="d-none complement-stock-info" data-index="{{ $index }}" data-part-detail-id="{{ $partDetail->id }}" data-so-det-id="{{ $ratio->so_det_id }}" data-size="{{ $ratio->size_dest }}" data-qty="{{ $qty }}" data-cutting="{{ $stockCutting }}" data-stocker="{{ $stockStocker }}" data-printed="{{ $stockPrinted ? 1 : 0 }}"></span>
                                                    <div class="d-flex justify-content-between text-xs mb-1">
                                                        @if ($stockPrinted)
                                                            <span class="fw-bold {{ $stockOver ? 'text-danger' : '' }}">{{ $stockQty }}</span>
                                                            <span class="text-muted">sisa</span>
                                                        @else
                                                            <span class="fw-bold {{ $stockOver ? 'text-danger' : '' }}">{{ $stockQty }}/{{ $qty }}</span>
                                                            <span class="text-muted">{{ $stockPercent }}%</span>
                                                        @endif
                                                    </div>
                                                    <div class="progress" style="height: 4px;">
                                                        <div class="progress-bar {{ $stockOver ? 'bg-danger' : 'bg-success' }}" style="width: {{ $stockPercent }}%;"></div>
                                                    </div>
                                                @else
                                                    -
                                                @endif
                                            </td>
                                        @endif
                                        <td>
                                            <button type="button" class="btn btn-sm btn-danger" onclick="printStocker({{ $index }});" {{ ($dataSpreading->no_cut > 1 || $dataSpreading->part_id == '3383' || $dataSpreading->part_id == '3401' ? ($stockerBefore ? ($stockerBefore->stocker_id !== null ? "" : "disabled") : "") : "") }}>
                                                <i class="fa fa-print fa-s"></i>
                                            </button>
                                        </td>
                                        {{-- <td>
                                            <button type="button" class="btn btn-sm btn-danger" onclick="printNumbering({{ $index }});" {{ ($dataSpreading->no_cut > 1 || $dataSpreading->part_id == '3383' ? ($stockerBefore ? ($stockerBefore->stocker_id !== null ? "" : "disabled") : "") : "") }}>
                                                <i class="fa fa-print fa-s"></i>
                                            </button>
                                        </td> --}}
                                    </tr>
                                    @php
                                            $index++;
                                        endif;
                                    @endphp
                                @endforeach
                                @php
                                    // Part tanpa baris (size kosong / semua qty 0) : index tetap dinaikkan, supaya id accordion part berikutnya tidak dobel
                                    if ($index == $currentIndex) {
                                        $index++;
                                    }
                                @endphp
                            </tbody>
                        </table>
                        <button type="button" class="btn btn-sm btn-danger fw-bold float-end mb-3" onclick="printStockerAllSize('{{ $partDetail->id }}', '{{ $currentGroup }}', '{{ $currentTotal }}');" {{ $generatable ? '' : 'disabled' }}>Generate All Size <i class="fas fa-print"></i></button>
                        <input type="hidden" class="generatable" name="generatable[{{ $partIndex }}]" id="generatable_{{ $partIndex }}" data-group="{{ $partDetail->id }}" value="{{ $generatable }}">
                    </div>
                </div>
            </div>
        </div>

        @php
            $partIndex++;
        @endphp
    @endforeach
</div>
