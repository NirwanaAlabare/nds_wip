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
                <td align="center">Keterangan</td>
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
                    <td align="right">{{ round($r->qty, 3) }}</td>
                    <td>{{ $r->unit }}</td>
                    <td>{{ $r->remark }}</td>
                </tr>
            @endforeach
            @if ($showTotal)
                <tr>
                    <td colspan="8" align="right">Total </td>
                    <td align="right">{{ round($total, 3) }}</td>
                </tr>
            @endif
        </tbody>
    </table>
@else
    <table style="font-size:12px; page-break-inside:avoid;" width="100%">
        <tr>
            <td width="300px" style="border:none;" align="left">Created By.</td>
        </tr>
        <tr>
            <td width="200px" style="border:none;" align="left">{{ ucwords(strtolower($trans->username ?? '')) }}<br>{{ $trans->dateinput ?? '' }}</td>
            <td style="border:none;" align="right" height="80px"></td>
        </tr>
    </table>
@endif
