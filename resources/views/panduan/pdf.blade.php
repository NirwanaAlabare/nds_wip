{{-- Desain mengikuti halaman panduan. Dompdf tidak mendukung flex, grid, dan gradasi, jadi susunannya memakai tabel --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Panduan {{ $nama }}</title>
    <style>
        @page { margin: 30px 34px 46px; }
        body { margin: 0; font-family: Helvetica, sans-serif; font-size: 11px; line-height: 1.4; color: #14213d; }
        p { margin: 0; }
        table { width: 100%; border-collapse: separate; border-spacing: 0; }
        td { padding: 0; vertical-align: top; text-align: left; }

        .footer { position: fixed; left: 0; right: 0; bottom: -28px; height: 14px; font-size: 9px; color: #56657d; }
        .footer .halaman { text-align: right; }
        .footer .halaman:after { content: "Halaman " counter(page); }

        .kop { margin-bottom: 12px; padding: 13px 20px; border-radius: 10px; background: #1a3a94; color: #fff; }
        .kop .judul { font-size: 21px; font-weight: bold; line-height: 1.2; }
        .kop .ket { color: #dbe6fb; }
        .kop .tanggal { text-align: right; vertical-align: middle; color: #dbe6fb; }

        .grup { margin-bottom: 10px; font-size: 16px; font-weight: bold; }
        .menu { margin-bottom: 10px; page-break-inside: avoid; }

        .hero { padding: 12px 16px; border-radius: 10px; color: #fff; }
        .hero .nomor { width: 46px; vertical-align: middle; }
        .hero .nomor div { width: 32px; height: 26px; padding-top: 6px; border-radius: 8px; background: #fff; font-size: 14px; font-weight: bold; line-height: 1.3; text-align: center; }
        .hero .nama { font-size: 16px; font-weight: bold; line-height: 1.25; }

        /* Kiri cara pakai dan asal data, kanan ringkasan, sama seperti di halaman */
        .badan { margin-top: 8px; table-layout: fixed; }
        .badan .kiri { width: 61%; }
        .badan .jarak { width: 1.5%; }

        .bagian { margin-bottom: 8px; padding: 10px 12px; border: 1px solid #dfe6f1; border-radius: 9px; background: #fff; }
        .sub { margin-bottom: 6px; font-size: 12.5px; font-weight: bold; }

        .sumber { margin-top: 5px; padding: 7px 9px; border-radius: 7px; }
        .sumber table { table-layout: fixed; }
        .sumber .data { width: 33%; padding-right: 8px; font-weight: bold; }

        .tabel { margin-top: 4px; font-family: Courier, monospace; font-size: 9px; line-height: 1.5; }
        .tabel span { display: inline-block; margin: 0 2px 2px 0; padding: 0 5px; border: 1px solid #dbe3ef; border-radius: 4px; background: #fff; color: #56657d; font-family: Courier, monospace; font-size: 9px; white-space: nowrap; }

        ul { margin: 0; padding-left: 13px; }
        li { margin-bottom: 3px; }

        .catatan { border-color: #f6dfa9; background: #fff7e6; }
        .catatan .sub { color: #b45309; }
    </style>
</head>
<body>
    <div class="footer">
        <table>
            <tr>
                <td>Panduan {{ $nama }}</td>
                <td class="halaman"></td>
            </tr>
        </table>
    </div>

    <div class="kop">
        <table>
            <tr>
                <td>
                    <div class="judul">Panduan {{ $nama }}</div>
                    <div class="ket">Fungsi, asal data, dan cara pakai tiap menu {{ in_array($nama, ['FG Stock', 'Whs Soljer', 'DC', 'PPIC', 'G.A.I.S', 'Report BC']) ? $nama : strtolower($nama) }}</div>
                </td>
                <td class="tanggal">Menu {{ implode(', ', array_column($groups, 'nama')) }}<br>Dicetak {{ date('d-m-Y') }}</td>
            </tr>
        </table>
    </div>

    @foreach ($groups as $group)
        @foreach ($group['menus'] as $menu)
            <div class="menu" @if ($loop->first && !$loop->parent->first) style="page-break-before: always;" @endif>
                {{-- Nama grup ikut di menu pertama supaya tidak tertinggal sendirian di akhir halaman --}}
                @if ($loop->first)
                    <div class="grup">Menu {{ $group['nama'] }}</div>
                @endif

                <div class="hero" style="background: {{ $menu['warna'] }};">
                    <table>
                        <tr>
                            <td class="nomor"><div style="color: {{ $menu['warna'] }};">{{ $loop->iteration }}</div></td>
                            <td>
                                <div class="nama">{{ $menu['nama'] }}</div>
                                <p>{{ $menu['fungsi'] }}</p>
                            </td>
                        </tr>
                    </table>
                </div>

                <table class="badan">
                    <tr>
                        <td class="kiri">
                            <div class="bagian">
                                <div class="sub" style="color: {{ $menu['warna'] }};">{{ isset($menu['tabel_simpan']) ? 'Cara mengisi' : 'Cara pakai' }}</div>
                                <p>{{ $menu['simpan'] }}</p>
                                @isset($menu['tabel_simpan'])
                                    <p style="margin-top: 5px; color: #56657d;">Tersimpan di:</p>
                                    <div class="tabel" style="margin-top: 2px;">
                                        @foreach ($menu['tabel_simpan'] as $namaTabel)
                                            <span>{{ $namaTabel }}</span>
                                        @endforeach
                                    </div>
                                @endisset
                            </div>

                            <div class="bagian">
                                <div class="sub" style="color: {{ $menu['warna'] }};">Datanya diambil dari mana?</div>
                                @foreach ($menu['sumber'] as [$data, $asal, $tabel])
                                    <div class="sumber" style="background: {{ $menu['latar'] }};">
                                        <table>
                                            <tr>
                                                <td class="data">{{ $data }}</td>
                                                <td>
                                                    <p>{{ $asal }}</p>
                                                    <div class="tabel">
                                                        @foreach ($tabel as $namaTabel)
                                                            <span>{{ $namaTabel }}</span>
                                                        @endforeach
                                                    </div>
                                                </td>
                                            </tr>
                                        </table>
                                    </div>
                                @endforeach
                            </div>
                        </td>
                        <td class="jarak"></td>
                        <td>
                            @isset($menu['hitung'])
                                <div class="bagian">
                                    <div class="sub" style="color: {{ $menu['warna'] }};">Cara hitung</div>
                                    <ul>
                                        @foreach ($menu['hitung'] as $hitung)
                                            <li>{{ $hitung }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endisset
                            @isset($menu['dipakai'])
                                <div class="bagian">
                                    <div class="sub" style="color: {{ $menu['warna'] }};">Dipakai di</div>
                                    <p>{{ $menu['dipakai'] }}</p>
                                </div>
                            @endisset
                            <div class="bagian catatan">
                                <div class="sub">Perlu diperhatikan</div>
                                <ul>
                                    @foreach ($menu['catatan'] as $catatan)
                                        <li>{{ $catatan }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </td>
                    </tr>
                </table>
            </div>
        @endforeach
    @endforeach
</body>
</html>
