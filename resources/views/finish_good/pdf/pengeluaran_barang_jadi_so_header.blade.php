<table cellpadding="0" cellspacing="0" style="border:none;">
    <tr>
        <td style="border:none; font-size:7pt; padding-right:6px;">Halaman: {PAGENO} / {nb}</td>
        <td style="border:none; font-size:10pt;">Dicetak : {{ date('Y-m-d H:i') }}</td>
    </tr>
</table>
<table width="100%" cellpadding="0" cellspacing="0" style="border:none; margin-top:4px;">
    <tr>
        <td width="70%" valign="top" style="border:none; vertical-align:top; padding:0;">
            <table cellpadding="0" cellspacing="0" style="border:none;">
                <tr><td style="border:none; font-size:10pt; font-weight:bold; padding:0 0 4px 0;">{{ $company->company ?? '' }}</td></tr>
                <tr><td style="border:none; font-size:7pt; padding:2px 0; line-height:1.4;">{{ $company->alamat1 ?? '' }}</td></tr>
                <tr><td style="border:none; font-size:7pt; padding:2px 0; line-height:1.4;">{{ $company->alamat2 ?? '' }}</td></tr>
                <tr><td style="border:none; font-size:7pt; padding:2px 0; line-height:1.4;">{{ 'Kec. ' . ($company->kec ?? '') . ' ' . ($company->kota ?? '') . ' ' . ($company->propinsi ?? '') . ' ' . ($company->kodepos ?? '') }}</td></tr>
                <tr><td style="border:none; font-size:7pt; padding:2px 0; line-height:1.4;">{{ 'Telp. ' . ($company->telp ?? '') }}</td></tr>
            </table>
        </td>
        <td width="30%" valign="top" style="border:none; vertical-align:top; padding:0;">
            <table width="100%" cellpadding="0" cellspacing="0" style="border:none;">
                <tr><td style="border:none; font-size:7pt; padding:2px 0; line-height:1.4;">{{ ($company->kota ?? '') . ', ' . $tgl($trans->trans_date ?? null) }}</td></tr>
                <tr><td style="border:none; font-size:7pt; padding:2px 0; line-height:1.4;">{{ $trans->supplier ?? '' }}</td></tr>
                <tr><td style="border:none; font-size:7pt; padding:2px 0; line-height:1.4;">{{ $trans->alamat ?? '' }}</td></tr>
                <tr><td style="border:none; font-size:7pt; padding:2px 0; line-height:1.4;">{{ $trans->alamat2 ?? '' }}</td></tr>
            </table>
        </td>
    </tr>
</table>
<table width="100%" cellpadding="0" cellspacing="0" style="border:none; margin-top:6px;">
    <tr>
        <td align="center" style="border:none; font-size:14pt; font-weight:bold;">Surat Jalan</td>
    </tr>
    <tr>
        <td align="center" style="border:none; font-size:14pt; padding-top:4px;">{{ $trans->trans_no ?? '' }}</td>
    </tr>
</table>
<table width="100%" cellpadding="2" cellspacing="0" style="border:none; font-size:10pt; margin-top:6px;">
    <tr>
        <td width="13%" style="border:none;">SJ # / Inv #</td>
        <td width="33%" style="border:none;"> : {{ $head->invno }}</td>
        <td width="13%" style="border:none;">Tgl. BPPB</td>
        <td width="27%" style="border:none;"> : {{ $tgl($head->bppbdate) }}</td>
        <td width="14%" rowspan="{{ $bcIn ? 3 : 2 }}" style="border:none; text-align:right; padding-right:8px;">
            <img src="data:image/svg+xml;base64,{{ $qr }}" height="70" width="70">
        </td>
    </tr>
    <tr>
        <td style="border:none;">Dok. BC</td>
        <td style="border:none;"> : {{ $head->jenis_dok . ' ' . $head->bcno }}</td>
        <td style="border:none;">Tgl. Dok BC</td>
        <td style="border:none;"> : {{ $tgl($head->bcdate) }}</td>
    </tr>
    @if ($bcIn)
        {{-- BPPB retur: BC dari bpb asal --}}
        <tr>
            <td style="border:none;">BC In</td>
            <td style="border:none;"> : {{ $bcIn->jenis_dok . ' ' . $bcIn->bcno }}</td>
            <td style="border:none;">Tgl. BC In</td>
            <td style="border:none;"> : {{ $tgl($bcIn->bcdate) }}</td>
        </tr>
    @endif
</table>
