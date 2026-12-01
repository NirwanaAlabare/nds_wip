@if ($part === 'table')
    <table class="main" repeat_header="1" border="1" cellspacing="0" width="100%"
        style="border-collapse: collapse; width:100%; font-size:10pt;">
        <thead>
            <tr class="head">
                <td align="center" height="20">No.</td>
                <td align="center">WS #</td>
                <td align="center">Style #</td>
                <td align="center">Nama Barang</td>
                <td align="center">PO #</td>
                <td align="center">Dest</td>
                <td align="center">Color</td>
                <td align="center">Size</td>
                <td align="center">Jumlah</td>
                <td align="center">Satuan</td>
                <td align="center">No. SO</td>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $i => $r)
                <tr>
                    <td align="center">{{ $start + $i + 1 }}</td>
                    <td>{{ $r->ws }}</td>
                    <td>{{ $r->styleno }}</td>
                    <td>{{ $r->nama_barang }}</td>
                    <td>{{ $r->po }}</td>
                    <td>{{ $r->dest }}</td>
                    <td>{{ $r->color }}</td>
                    <td>{{ $r->size }}</td>
                    <td align="right">{{ round($r->qty, 2) }}</td>
                    <td>{{ $r->unit }}</td>
                    <td>{{ $r->so_no }}</td>
                </tr>
            @endforeach
            @if ($showTotal)
                <tr>
                    <td colspan="8" align="right">Total </td>
                    <td align="right">{{ round($total, 2) }}</td>
                </tr>
            @endif
        </tbody>
    </table>
@else
    <table style="font-size:12px; page-break-inside:avoid;" width="100%">
        <tr>
            <td width="200px" style="border:none;" align="left">Created By.</td>
            <td width="200px" style="border:none;" align="left">Approved By.</td>
            <td style="border:none;" align="left">Received By.</td>
        </tr>
        <tr>
            <td width="200px" style="border:none; vertical-align:top;" align="left">
                <br><br><br>{{ ucwords(strtolower($trans->username ?? '')) }}
                <br>{{ $trans->dateinput ?? '' }}
                @if ($notes !== '')
                    <br><br><span style="font-size:10pt;">Notes: {{ $notes }}</span>
                @endif
            </td>
            <td width="200px" style="border:none; vertical-align:top;" align="left">
                <br><br><br>{{ ucwords(strtolower($trans->confirm_by ?? '')) }}
                <br>{{ $trans->confirm_by ? $trans->confirm_date : '' }}
            </td>
            <td style="border:none;" align="right" height="80px"></td>
        </tr>
    </table>
@endif
