{{-- Nav Configuration --}}
@if (!isset($page))
    @php
        $page = '';
    @endphp
@endif

@if (!isset($subPageGroup))
    @php
        $subPageGroup = '';
    @endphp
@endif

@if (!isset($subPage))
    @php
        $subPage = '';
    @endphp
@endif
{{-- Nav Configuration --}}

<style>
    .dropdown-submenu {
        position: relative;
    }

    .dropdown-submenu .dropdown-menu {
        top: 0;
        left: 100%;
        margin-top: -1px;
    }

    .dropdown-submenu:hover .dropdown-menu {
        display: block;
    }

    /* Mega dropdown (Asset Management) */
    .mega-dropdown {
        width: max-content;
        padding: 16px 20px;
    }

    .mega-dropdown-body {
        display: flex;
        flex-wrap: wrap;
        gap: 30px;
    }

    .mega-dropdown-col {
        flex: 0 0 auto;
    }

    .mega-dropdown-col-title {
        color: #6c757d;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: .5px;
        text-transform: uppercase;
        margin-bottom: 8px;
        padding-bottom: 6px;
        border-bottom: 1px solid #e9ecef;
    }

    .mega-dropdown-col-title.mt-3 {
        margin-top: 16px;
    }

    .mega-dropdown-item {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 8px 10px;
        margin-bottom: 2px;
    }

    .mega-dropdown-item i {
        width: 16px;
        text-align: center;
        color: #6c757d;
    }

    #bellNotifMesinSewa {
        font-size: 1.6rem;
        transition: color .2s ease-in-out;
    }

    #bellNotifMesinSewa.notif-blink {
        animation: notif-bell-blink 1s ease-in-out infinite;
        color: #ffc107;
    }

    @keyframes notif-bell-blink {

        0%,
        100% {
            opacity: 1;
        }

        50% {
            opacity: .25;
        }
    }
</style>

<nav class="main-header navbar navbar-expand-md navbar-light navbar-white sticky-top">
    <div class="{{ $containerFluid ? "container-fluid" : "container" }}">
        <!-- LEFT SECTION -->
        <a href="{{ isset($brandRoute) ? route($brandRoute) : ($page != '' ? route($page) : '#') }}" class="navbar-brand">
            <img src="{{ asset('dist/img/logo-icon.png') }}" alt="nds Logo" class="brand-image">
        </a>

        <button class="navbar-toggler order-1" type="button" data-bs-toggle="collapse" data-bs-target="#navbarCollapse"
            aria-controls="navbarCollapse" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse order-3" id="navbarCollapse">
            <ul class="navbar-nav">
                @if ($page == 'dashboard-track')
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                            class="nav-link dropdown-toggle {{ preg_match('/track-ws|track-stocker/', $routeName) ? 'active' : '' }}">Track</a>
                        <ul class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('track-ws') }}"
                                    class="dropdown-item {{ $routeName == 'track-ws' ? 'active' : '' }}">
                                    Worksheet <i class="fa-solid fa-file-invoice"></i>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('track-stocker') }}"
                                    class="dropdown-item {{ $routeName == 'track-stocker' ? 'active' : '' }}">
                                    Stocker <i class="fa-solid fa-receipt"></i>
                                </a>
                            </li>
                        </ul>
                    </li>
                @endif

                @if ($page == 'dashboard-marker')
                    @include('marker.marker-nav')
                @endif

                @if ($page == 'dashboard-cutting')
                    @include('cutting.cutting-nav')
                @endif

                @if ($page == 'dashboard-stocker')
                    @include('stocker.stocker-nav')
                @endif

                @if ($page == 'dashboard-dc')
                    @include('dc.dc-nav')
                @endif

                @if ($page == 'dashboard-sewing-eff')
                    @include('sewing.sewing-nav')
                @endif

                @if ($page == 'dashboard-export-import')
                    @include('export-import.exim-nav')
                @endif

                @if ($page == 'dashboard-master-data')
                    @include('master-data.master-data-nav')
                @endif

                @if ($page == 'dashboard-whs-soljer')
                    @include('whs-soljer.soljer-nav')
                @endif

                @if ($page == 'dashboard-warehouse')
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                            class="nav-link dropdown-toggle">Master</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('master-lokasi') }}" class="dropdown-item">
                                    Master Lokasi
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('qc-inspect-master-group-inspect') }}" class="dropdown-item">
                                    Master Group Inspect
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('qc-inspect-master-satuan') }}" class="dropdown-item">
                                    Master Satuan
                                </a>
                            </li>

                            <li>
                                <a href="{{ route('qc-inspect-master-lenght') }}" class="dropdown-item">
                                    Master Lenght
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('qc-inspect-master-defect') }}" class="dropdown-item">
                                    Master Defect
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('qc-inspect-master-result') }}" class="dropdown-item">
                                    Master Result
                                </a>
                            </li>
                        </ul>
                    </li>
                @endif

                @if ($page == 'dashboard-warehouse')
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                            class="nav-link dropdown-toggle">Penerimaan</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('in-material') }}" class="dropdown-item">
                                    Penerimaan Bahan Baku
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('retur-inmaterial') }}" class="dropdown-item">
                                    Penerimaan Retur Bahan Baku
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('mutasi-lokasi') }}" class="dropdown-item">
                                    Mutasi Lokasi
                                </a>
                            </li>
                        </ul>
                    </li>
                @endif

                @if ($page == 'dashboard-warehouse')
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                            class="nav-link dropdown-toggle">Pengeluaran</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('req-material') }}" class="dropdown-item">
                                    Permintaan Bahan Baku
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('out-material') }}" class="dropdown-item">
                                    Pengeluaran Bahan Baku
                                </a>
                            </li>

                            <li>
                                <a href="{{ route('retur-material') }}" class="dropdown-item">
                                    Retur Bahan Baku
                                </a>
                            </li>
                        </ul>
                    </li>
                @endif

                @if ($page == 'dashboard-warehouse')
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                            class="nav-link dropdown-toggle">QC</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('qc-pass') }}" class="dropdown-item">
                                    QC Inspect
                                </a>
                                <a href="{{ route('qc-inspect-inmaterial') }}" class="dropdown-item">
                                    Data Penerimaan
                                </a>
                                <a href="{{ route('qc-inspect-inmaterial-header') }}" class="dropdown-item">
                                    QC Inspect 2
                                </a>
                            </li>
                        </ul>
                    </li>
                @endif

                @if ($page == 'dashboard-warehouse')
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                            class="nav-link dropdown-toggle">Laporan</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('lap-det-pemasukan') }}" class="dropdown-item">
                                    Pemasukan Detail Item
                                </a>
                                <a href="{{ route('lap-det-pemasukanroll') }}" class="dropdown-item">
                                    Pemasukan Detail Roll
                                </a>
                                <a href="{{ route('lap-det-pengeluaran') }}" class="dropdown-item">
                                    Pengeluaran Detail Item
                                </a>
                                <a href="{{ route('lap-det-pengeluaranroll') }}" class="dropdown-item">
                                    Pengeluaran Detail Roll
                                </a>
                                <a href="{{ route('lap-mutasi-global') }}" class="dropdown-item">
                                    Mutasi Global
                                </a>
                                <a href="{{ route('lap-mutasi-detail') }}" class="dropdown-item">
                                    Mutasi Detail
                                </a>
                                <a href="{{ route('lap-mutasi-barcode') }}" class="dropdown-item">
                                    Mutasi Barcode
                                </a>
                                <div class="dropdown-divider"></div>
                                @if (auth()->check() && in_array(auth()->user()->username, \App\Http\Controllers\RekonsiliasiMutasiController::ALLOWED_USERNAMES, true))
                                    <a href="{{ route('rekonsiliasi-mutasi') }}" class="dropdown-item">
                                        <i class="fas fa-balance-scale fa-sm"></i> Rekonsiliasi Mutasi
                                    </a>
                                @endif
                                <a href="{{ route('barcode-rak') }}" class="dropdown-item">
                                    <i class="fas fa-barcode fa-sm"></i> Barcode per Rak
                                </a>
                            </li>
                        </ul>
                    </li>
                @endif

                @if ($page == 'dashboard-warehouse')
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                            class="nav-link dropdown-toggle">Konfirmasi</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('konfirmasi-pemasukan') }}" class="dropdown-item">
                                    Konfirmasi Pemasukan
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('konfirmasi-pengeluaran') }}" class="dropdown-item">
                                    Konfirmasi Pengeluaran
                                </a>
                            </li>

                        </ul>
                    </li>
                @endif

                @if ($page == 'dashboard-warehouse')
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                            class="nav-link dropdown-toggle">Manage BPB</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('transfer-bpb') }}" class="dropdown-item">
                                    Transfer BPB
                                </a>
                            </li>

                            <li>
                                <a href="{{ route('maintain-bpb') }}" class="dropdown-item">
                                    Reverse BPB
                                </a>
                            </li>

                        </ul>
                    </li>
                @endif

                @if ($page == 'procurement')
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                            class="nav-link dropdown-toggle">Proses</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('detail-return-sb') }}" class="dropdown-item">
                                    List Return
                                </a>
                            </li>
                        </ul>
                    </li>
                @endif

                @if ($page == 'stock_opname')
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                            class="nav-link dropdown-toggle">Proses</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('list-data-stok') }}" class="dropdown-item">
                                    List Item
                                </a>
                            </li>
                            <!-- <li>
                                <a href="{{ route('data-rak') }}" class="dropdown-item">
                                    Data Item
                                </a>
                            </li> -->
                            <li>
                                <a href="{{ route('list-stok-opname') }}" class="dropdown-item">
                                    Stock Opname
                                </a>
                            </li>
                        </ul>
                    </li>

                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                            class="nav-link dropdown-toggle">Report</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <?php if(auth()->user()->username != 'acc'){ ?>
                            <li>
                                <a href="{{ route('detail-stok-opname') }}" class="dropdown-item">
                                    List Stock Opname
                                </a>
                            </li>

                            <li>
                                <a href="{{ route('laporan-stok-opname') }}" class="dropdown-item">
                                    Report Stock Opname
                                </a>
                            </li>
                            <?php }else{ ?>
                            <li>
                                <a href="{{ route('laporan-stok-opname') }}" class="dropdown-item">
                                    Report Stock Opname
                                </a>
                            </li>
                            <?php } ?>
                        </ul>
                    </li>
                @endif

                @if ($page == 'dashboard-fg-stock')
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true"aria-expanded="false"
                            class="nav-link dropdown-toggle {{ $subPageGroup == 'fgstock-masterlokasi' ? 'active' : '' }}">Master</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('master-lokasi-fg-stock') }}"
                                    class="dropdown-item {{ $subPage == 'fg-stock' ? 'active' : '' }}">
                                    Master Lokasi <i class="fas fa-search-location fa-sm"></i>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('master-sumber-penerimaan') }}"
                                    class="dropdown-item {{ $subPage == 'master-sumber-penerimaan' ? 'active' : '' }}">
                                    Master Sumber Penerimaan <i class="fas fa-indent fa-sm"></i>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('master-tujuan-pengeluaran') }}"
                                    class="dropdown-item {{ $subPage == 'master-tujuan-pengeluaran' ? 'active' : '' }}">
                                    Master Tujuan Pengeluaran <i class="fas fa-outdent fa-sm"></i>
                                </a>
                            </li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true"aria-expanded="false"
                            class="nav-link dropdown-toggle {{ $subPageGroup == 'fgstock-bpb' ? 'active' : '' }}">Penerimaan</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('bpb-fg-stock') }}"
                                    class="dropdown-item {{ $subPage == 'bpb-fg-stock' ? 'active' : '' }}">
                                    Penerimaan Barang Jadi Stok <i class="fas fa-box fa-sm"></i>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('bpb-fg-stock-scan') }}"
                                    class="dropdown-item {{ $subPage == 'bpb-fg-stock-scan' ? 'active' : '' }}">
                                    Penerimaan Barang Jadi Stok Scan <i class="fas fa-box fa-sm"></i>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('bpb-fg-stock-lokasi-scan') }}"
                                    class="dropdown-item {{ $subPage == 'bpb-fg-stock-lokasi-scan' ? 'active' : '' }}">
                                    Penerimaan Lokasi Barang Jadi Stok Scan <i class="fas fa-box fa-sm"></i>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('bpb-fg-stok-penerimaan-packing') }}"
                                    class="dropdown-item {{ $subPage == 'bpb-fg-stok-penerimaan-packing' ? 'active' : '' }}">
                                    Penerimaan Barang Jadi Packing <i class="fas fa-box fa-sm"></i>
                                </a>
                            </li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true"aria-expanded="false"
                            class="nav-link dropdown-toggle {{ $subPageGroup == 'fgstock-bppb' ? 'active' : '' }}">Pengeluaran</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('bppb-fg-stock') }}"
                                    class="dropdown-item {{ $subPage == 'bppb-fg-stock' ? 'active' : '' }}">
                                    Pengeluaran Barang Jadi Stok <i class="fas fa-box-open fa-sm"></i>
                                </a>
                            </li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true"aria-expanded="false"
                            class="nav-link dropdown-toggle {{ $subPageGroup == 'fgstock-mutasi' ? 'active' : '' }}">Mutasi</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('mutasi-fg-stock') }}"
                                    class="dropdown-item {{ $subPage == 'mutasi-fg-stock' ? 'active' : '' }}">
                                    Mutasi Internal <i class="fas fa-exchange-alt"></i>
                                </a>
                            </li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true"aria-expanded="false"
                            class="nav-link dropdown-toggle {{ $subPageGroup == 'fgstock-laporan' ? 'active' : '' }}">Laporan</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('laporan-fg-stock') }}"
                                    class="dropdown-item {{ $subPage == 'laporan-fg-stock' ? 'active' : '' }}">
                                    List Laporan <i class="fas fa-list fa-sm"></i>
                                </a>
                            </li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true"aria-expanded="false"
                            class="nav-link dropdown-toggle {{ $subPageGroup == 'fgstock-opname' ? 'active' : '' }}">Tools</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('opname-fg-stock') }}"
                                    class="dropdown-item {{ $subPage == 'opname-fg-stock' ? 'active' : '' }}">
                                    Stock Opname <i class="fas fa-list fa-sm"></i>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('opname-carton-fg-stock') }}"
                                    class="dropdown-item {{ $subPage == 'opname-carton-fg-stock' ? 'active' : '' }}">
                                    Stock Opname per Carton <i class="fas fa-box fa-sm"></i>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('cek-qr-carton-opname-fg-stock') }}"
                                    class="dropdown-item {{ $subPage == 'cek-qr-carton-fg-stock' ? 'active' : '' }}">
                                    Check QR Carton <i class="fas fa-qrcode fa-sm"></i>
                                </a>
                            </li>
                        </ul>
                    </li>
                @endif

                @if ($page == 'dashboard-packing')
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true"aria-expanded="false"
                            class="nav-link dropdown-toggle {{ $subPageGroup == 'packing-transfer-garment' ? 'active' : '' }}">Transfer
                            Garment</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('transfer-garment') }}"
                                    class="dropdown-item {{ $subPage == 'transfer-garment' ? 'active' : '' }}">
                                    Transfer Garment <i class="fa-solid fa-right-left fa-sm"></i>
                                </a>
                            </li>
                            {{-- <li>
                                <a href="{{ route('transfer-garment') }}" class="dropdown-item {{ $subPage == 'transfer-garment' ? 'active' : '' }}">
                                    Stok <i class="fa-solid fa-warehouse fa-sm"></i>
                                </a>
                            </li> --}}
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true"aria-expanded="false"
                            class="nav-link dropdown-toggle {{ $subPageGroup == 'packing-packing-in' ? 'active' : '' }}">Packing
                            In</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('packing-in') }}"
                                    class="dropdown-item {{ $subPage == 'packing-in' ? 'active' : '' }}">
                                    Packing In <i class="fa-solid fa-people-carry fa-sm"></i>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('packing_central_switching') }}"
                                    class="dropdown-item {{ $subPage == 'packing_central_switching' ? 'active' : '' }}">
                                    Packing Central Switching <i class="fa-solid fa-list fa-sm"></i>
                                </a>
                            </li>
                            <!-- packing subcont -->
                            {{-- <li>
                                <a href="{{ route('packing-in-subcont') }}"
                                    class="dropdown-item {{ $subPage == 'packing-in-subcont' ? 'active' : '' }}">
                                    Packing In Subcont <i class="fas fa-truck-loading"></i>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('approve-packing-in-subcont') }}"
                                    class="dropdown-item {{ $subPage == 'approve-packing-in-subcont' ? 'active' : '' }}">
                                    Approval Packing In Subcont <i class="fas fa-thumbs-up"></i>
                                </a>
                            </li> --}}

                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true"aria-expanded="false"
                            class="nav-link dropdown-toggle {{ $subPageGroup == 'packing-packing-out' ? 'active' : '' }}">Packing
                            Out</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('needle-check') }}"
                                    class="dropdown-item {{ $subPage == 'packing-needle-check' ? 'active' : '' }}">
                                    Needle Checking Scan (Optional)<i class="fa-solid fa-check-double fa-sm"></i>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('packing-out') }}"
                                    class="dropdown-item {{ $subPage == 'packing-out' ? 'active' : '' }}">
                                    Packing Out <i class="fa-solid fa-compress fa-sm"></i>
                                </a>
                            </li>
                            <!-- packing subcont -->
                            {{-- <li>
                                <a href="{{ route('packing-out-subcont') }}"
                                    class="dropdown-item {{ $subPage == 'packing-out-subcont' ? 'active' : '' }}">
                                    Packing Out Subcont <i class="fas fa-shipping-fast"></i>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('approve-packing-out-subcont') }}"
                                    class="dropdown-item {{ $subPage == 'approve-packing-out-subcont' ? 'active' : '' }}">
                                    Approval Packing Out Subcont <i class="fas fa-thumbs-up"></i>
                                </a>
                            </li> --}}

                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true"aria-expanded="false"
                            class="nav-link dropdown-toggle {{ $subPageGroup == 'packing-master-karton' ? 'active' : '' }}">Master</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            {{-- <li>
                                <a href="{{ route('master-karton') }}" class="dropdown-item {{ $subPage == 'master-karton' ? 'active' : '' }}">
                                    Master Karton <i class="fa-solid fa-boxes fa-sm"></i>
                                </a>
                            </li> --}}
                            <li>
                                <a href="{{ route('packing-list-karton') }}"
                                    class="dropdown-item {{ $subPage == 'packing-list-karton' ? 'active' : '' }}">
                                    Packing List <i class="fas fa-box fa-sm"></i>
                                </a>
                            </li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true"aria-expanded="false"
                            class="nav-link dropdown-toggle {{ $subPageGroup == 'packing-report' ? 'active' : '' }}">Report</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('packing_rep_packing_line_sum') }}"
                                    class="dropdown-item {{ $subPage == 'packing_rep_packing_line_sum' ? 'active' : '' }}">
                                    <i class="fas fa-file-upload fa-sm"></i> Summary Packing Line
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('packing_rep_packing_mutasi') }}"
                                    class="dropdown-item {{ $subPage == 'packing_rep_packing_mutasi' ? 'active' : '' }}">
                                    <i class="fas fa-file-upload fa-sm"></i> Mutasi Packing List
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('packing_rep_packing_mutasi_wip') }}"
                                    class="dropdown-item {{ $subPage == 'packing_rep_packing_mutasi_wip' ? 'active' : '' }}">
                                    <i class="fas fa-file-upload fa-sm"></i> Report Mutasi Packing (WIP)
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('report-output-packing-line') }}"
                                    class="dropdown-item {{ $subPage == 'report-output-packing-line' ? 'active' : '' }}">
                                    <i class="fas fa-file-upload fa-sm"></i> Output Packing Line
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('report-packing-line-return') }}"
                                    class="dropdown-item {{ $subPage == 'report-packing-line-return' ? 'active' : '' }}">
                                    <i class="fas fa-file-upload fa-sm"></i> Packing Line Return
                                </a>
                            </li>

                            <!-- packing subcont -->
                            {{-- <li>
                                <a href="{{ route('report-packing-out-subcont') }}"
                                    class="dropdown-item {{ $subPage == 'report-packing-out-subcont' ? 'active' : '' }}">
                                    <i class="fas fa-file-excel"></i> Packing Out Subcont
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('report-packing-in-subcont') }}"
                                    class="dropdown-item {{ $subPage == 'report-packing-in-subcont' ? 'active' : '' }}">
                                    <i class="fas fa-file-excel"></i> Packing In Subcont
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('report-packing-monitoring-subcont') }}"
                                    class="dropdown-item {{ $subPage == 'report-packing-monitoring-subcont' ? 'active' : '' }}">
                                    <i class="fas fa-file-excel"></i> Monitoring Packing Subcont
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('report-packing-mutasi-subcont') }}"
                                    class="dropdown-item {{ $subPage == 'report-packing-mutasi-subcont' ? 'active' : '' }}">
                                    <i class="fas fa-file-excel"></i> Mutasi Packing Subcont
                                </a>
                            </li> --}}

                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true"aria-expanded="false"
                            class="nav-link dropdown-toggle {{ $subPageGroup == 'packing-line' ? 'active' : '' }}">Packing
                            Line</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('track-packing-output') }}"
                                    class="dropdown-item {{ $subPage == 'track-packing-output' ? 'active' : '' }}">
                                    <i class="fa-solid fa-shuffle"></i> Track Packing Output
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('wip_packing_line') }}"
                                    class="dropdown-item {{ $subPage == 'wip_packing_line' ? 'active' : '' }}">
                                    <i class="fa-solid fa-shuffle"></i> WIP Packing Line
                                </a>
                            </li>
                        </ul>
                    </li>
                @endif

                @if ($page == 'dashboard_finish_good')
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true"aria-expanded="false"
                            class="nav-link dropdown-toggle {{ $subPageGroup == 'finish_good_master_lokasi' ? 'active' : '' }}">Master
                        </a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('finish_good_master_lokasi') }}"
                                    class="dropdown-item {{ $subPage == 'finish_good_master_lokasi' ? 'active' : '' }}">
                                    <i class="fas fa-map-marker fa-sm"></i> Master Lokasi
                                </a>
                            </li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true"aria-expanded="false"
                            class="nav-link dropdown-toggle {{ in_array($subPageGroup, ['finish_good_penerimaan', 'pemasukan_barang_jadi_so']) ? 'active' : '' }}">Penerimaan</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('pemasukan_barang_jadi_so') }}"
                                    class="dropdown-item {{ $subPage == 'pemasukan_barang_jadi_so' ? 'active' : '' }}">
                                    <i class="fas fa-arrow-circle-left fa-sm" style="color: green;"></i>
                                    Penerimaan Finish Good
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('finish_good_alokasi_karton') }}"
                                    class="dropdown-item {{ $subPage == 'finish_good_alokasi_karton' ? 'active' : '' }}">
                                    <i class="fas fa-boxes-packing fa-sm"></i> Alokasi Karton
                                </a>
                            </li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true"aria-expanded="false"
                            class="nav-link dropdown-toggle {{ $subPageGroup == 'finish_good_pengeluaran' ? 'active' : '' }}">Pengeluaran</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('pengeluaran_barang_jadi_so') }}"
                                    class="dropdown-item {{ $subPage == 'finish_good_pengeluaran' ? 'active' : '' }}">
                                    <i class="fas fa-arrow-circle-right fa-sm" style="color: blue;"></i>
                                    Pengeluaran Finish Good
                                </a>
                            </li>
                        </ul>
                    </li>
                @endif

                {{-- Document Report --}}
                @if ($page == 'dashboard-report-doc')
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true"aria-expanded="false"
                            class="nav-link dropdown-toggle {{ $subPageGroup == 'report-doc-laporan' ? 'active' : '' }}">Laporan</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('report-doc-laporan-wip') }}"
                                    class="dropdown-item {{ $subPage == 'report-doc-laporan-wip' ? 'active' : '' }}">
                                    Laporan Saldo WIP
                                </a>
                            </li>
                        </ul>
                    </li>
                @endif


                {{-- QC Inspect Kain --}}
                @if ($page == 'dashboard-qc-inspect')
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true"aria-expanded="false"
                            class="nav-link dropdown-toggle {{ $subPageGroup == 'qc-inspect-master' ? 'active' : '' }}">Master</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('qc_inspect_master_critical_defect_show') }}"
                                    class="dropdown-item {{ $subPage == 'qc-inspect-master-critical-defect' ? 'active' : '' }}">
                                    <i class="fa-solid fa-list-ul fa-sm"></i> Critical Defect
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('qc_inspect_master_founding_issue_show') }}"
                                    class="dropdown-item {{ $subPage == 'qc-inspect-master-founding-issue' ? 'active' : '' }}">
                                    <i class="fa-solid fa-list-ul fa-sm"></i> Founding Issue
                                </a>
                            </li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true"aria-expanded="false"
                            class="nav-link dropdown-toggle {{ $subPageGroup == 'qc-inspect-proses' ? 'active' : '' }}">Proses</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('qc_inspect_proses_packing_list') }}"
                                    class="dropdown-item {{ $subPage == 'qc-inspect-proses-packing-list' ? 'active' : '' }}">
                                    <i class="fa-solid fa-list-ul fa-sm"></i> Packing List
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('qc_inspect_proses_form_inspect') }}"
                                    class="dropdown-item {{ $subPage == 'qc-inspect-proses-form-inspect' ? 'active' : '' }}">
                                    <i class="fa-solid fa-list-ul fa-sm"></i> Form Inspect
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('qc_inspect_proses_fabric_relaxation') }}"
                                    class="dropdown-item {{ $subPage == 'qc-inspect-proses-fabric-relaxation' ? 'active' : '' }}">
                                    <i class="fa-solid fa-list-ul fa-sm"></i> Fabric Relaxation
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('qc_inspect_print_bintex_shade_band') }}"
                                    class="dropdown-item {{ $subPage == 'qc-inspect-proses-print-bintex-shade-band' ? 'active' : '' }}">
                                    <i class="fas fa-print fa-sm"></i> Print Bintex Shade Band
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('qc_inspect_shade_band') }}"
                                    class="dropdown-item {{ $subPage == 'qc-inspect-proses-shade-band' ? 'active' : '' }}">
                                    <i class="fa-solid fa-list-ul fa-sm"></i> Shade Band
                                </a>
                            </li>
                        </ul>
                    </li>

                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true"aria-expanded="false"
                            class="nav-link dropdown-toggle {{ $subPageGroup == 'qc-inspect-laporan' ? 'active' : '' }}">Laporan</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('qc_inspect_laporan_roll') }}"
                                    class="dropdown-item {{ $subPage == 'qc-inspect-laporan-roll' ? 'active' : '' }}">
                                    <i class="fa-solid fa-list-ul fa-sm"></i> Report Inspection Roll
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('qc_inspect_laporan_lot') }}"
                                    class="dropdown-item {{ $subPage == 'qc-inspect-laporan-lot' ? 'active' : '' }}">
                                    <i class="fa-solid fa-list-ul fa-sm"></i> Report Inspection Lot
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('qc_inspect_report_shade_band') }}"
                                    class="dropdown-item {{ $subPage == 'qc-inspect-report-shade-band' ? 'active' : '' }}">
                                    <i class="fa-solid fa-list-ul fa-sm"></i> Report Shade Band
                                </a>
                            </li>
                        </ul>
                    </li>
                @endif


                {{-- PPIC --}}
                @if ($page == 'dashboard-ppic')
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true"aria-expanded="false"
                            class="nav-link dropdown-toggle {{ $subPageGroup == 'ppic-master' ? 'active' : '' }}">Master</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('master-so-new') }}"
                                    class="dropdown-item {{ $subPage == 'ppic-master-master-so-new' ? 'active' : '' }}">
                                    Master Sales Order <i class="fa-solid fa-list-ul fa-sm"></i>
                                </a>
                            </li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true"aria-expanded="false"
                            class="nav-link dropdown-toggle {{ $subPageGroup == 'ppic-laporan' ? 'active' : '' }}">Laporan</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('ppic-laporan-tracking') }}"
                                    class="dropdown-item {{ $subPage == 'ppic-laporan-tracking' ? 'active' : '' }}">
                                    Laporan Tracking <i class="fa-solid fa-list-ul fa-sm"></i>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('ppic_monitoring_order') }}"
                                    class="dropdown-item {{ $subPage == 'ppic_monitoring_order' ? 'active' : '' }}">
                                    Monitoring Order <i class="fa-solid fa-list-ul fa-sm"></i>
                                </a>
                            </li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true"aria-expanded="false"
                            class="nav-link dropdown-toggle {{ $subPageGroup == 'ppic-monitoring' ? 'active' : '' }}">Monitoring</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('ppic_monitoring_material') }}"
                                    class="dropdown-item {{ $subPage == 'ppic_monitoring_material' ? 'active' : '' }}">
                                    Monitoring Material <i class="fa-solid fa-list-ul fa-sm"></i>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('ppic_monitoring_material_det') }}"
                                    class="dropdown-item {{ $subPage == 'ppic_monitoring_material_det' ? 'active' : '' }}">
                                    Monitoring Material Detail <i class="fa-solid fa-list-ul fa-sm"></i>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('ppic_monitoring_material_sum') }}"
                                    class="dropdown-item {{ $subPage == 'ppic_monitoring_material_sum' ? 'active' : '' }}">
                                    Monitoring Material Summary <i class="fa-solid fa-list-ul fa-sm"></i>
                                </a>
                            </li>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('barcode-packing') }}"
                            class="nav-link {{ $routeName == 'barcode-packing' ? 'active' : '' }}" target="_blank">
                            Barcode Packing
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('ppic_line_map') }}"
                            class="nav-link {{ $routeName == 'ppic_line_map' ? 'active' : '' }}" target="_blank">
                            Line MAP
                        </a>
                    </li>
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true"aria-expanded="false"
                            class="nav-link dropdown-toggle {{ $subPageGroup == 'ppic_tools' ? 'active' : '' }}">Tools</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('wip-adjustment') }}"
                                    class="dropdown-item {{ $subPage == 'wip-adjustment' ? 'active' : '' }}">
                                    WIP Adjustment <i class="fa-solid fa-list-ul fa-sm"></i>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('part-detail-list') }}?page=dashboard-ppic&subPageGroup=ppic_tools&subPage=part-detail-list"
                                    class="dropdown-item {{ $subPage == 'part-detail-list' ? 'active' : '' }}">
                                    Part Detail List <i class="fa-solid fa-list-ul fa-sm"></i>
                                </a>
                            </li>
                        </ul>
                    </li>
                @endif

                {{-- Machine --}}
                @if ($page == 'dashboard-mut-mesin')
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true"aria-expanded="false"
                            class="nav-link dropdown-toggle {{ $subPageGroup == 'proses-mut-mesin' ? 'active' : '' }}">Process</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('mut-mesin') }}"
                                    class="dropdown-item {{ $subPage == 'mut-mesin' ? 'active' : '' }}">
                                    <i class="fas fa-tools fa-sm"></i> Mutasi Mesin
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('so_mesin') }}"
                                    class="dropdown-item {{ $subPage == 'create_so_mesin' ? 'active' : '' }}">
                                    <i class="fas fa-list fa-sm"></i> SO Mesin
                                </a>
                            </li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                            class="nav-link dropdown-toggle {{ $subPageGroup == 'master-mut-mesin' ? 'active' : '' }}">Master</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('master-mut-mesin') }}"
                                    class="dropdown-item {{ $subPage == 'master-mut-mesin' ? 'active' : '' }}">
                                    <i class="fas fa-cogs fa-sm"></i> Master Mesin
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('master_mesin_lokasi') }}"
                                    class="dropdown-item {{ $subPage == 'master_mesin_lokasi' ? 'active' : '' }}">
                                    <i class="fas fa-location-arrow fa-sm"></i> Master Lokasi Mesin
                                </a>
                            </li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                            class="nav-link dropdown-toggle {{ $subPageGroup == 'lap-mut-mesin' ? 'active' : '' }}">Laporan</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('lap_stok_mesin') }}"
                                    class="dropdown-item {{ $subPage == 'lap_stok_mesin' ? 'active' : '' }}">
                                    <i class="fas fa-list fa-sm"></i> List Stok Mesin
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('lap_stok_detail_mesin') }}"
                                    class="dropdown-item {{ $subPage == 'lap_stok_detail_mesin' ? 'active' : '' }}">
                                    <i class="fas fa-list fa-sm"></i> List Detail Stok Mesin
                                </a>
                            </li>
                        </ul>
                    </li>
                @endif

                {{-- G.A.I.S --}}
                @if ($page == 'dashboard-ga')
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true"aria-expanded="false"
                            class="nav-link dropdown-toggle {{ $subPageGroup == 'ga-pengajuan' ? 'active' : '' }}">Pengajuan</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('pengajuan-bahan-bakar') }}"
                                    class="dropdown-item {{ $subPage == 'ga-pengajuan-bahan-bakar' ? 'active' : '' }}">
                                    Bahan Bakar <i class="fa-solid fa-gas-pump fa-sm"></i>
                                </a>
                            </li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true"aria-expanded="false"
                            class="nav-link dropdown-toggle {{ $subPageGroup == 'ga-approval' ? 'active' : '' }}">Approval</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('approval-bahan-bakar') }}"
                                    class="dropdown-item {{ $subPage == 'ga-approval-bahan-bakar' ? 'active' : '' }}">
                                    Bahan Bakar <i class="fa-solid fa-gas-pump fa-sm"></i>
                                </a>
                            </li>
                        </ul>
                    </li>
                @endif

                @if ($page == 'dashboard-manage-user')
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true"aria-expanded="false"
                            class="nav-link dropdown-toggle {{ $subPageGroup == 'manage-user' ? 'active' : '' }}">Manage</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('manage-user') }}"
                                    class="dropdown-item {{ $subPage == 'manage-user' ? 'active' : '' }}">
                                    User <i class="fa-solid fa-user-group"></i>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('manage-role') }}"
                                    class="dropdown-item {{ $subPage == 'manage-role' ? 'active' : '' }}">
                                    Role <i class="fa-solid fa-user-gear"></i>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('manage-access') }}"
                                    class="dropdown-item {{ $subPage == 'manage-access' ? 'active' : '' }}">
                                    Access <i class="fa-solid fa-user-gear"></i>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('manage-user-line') }}"
                                    class="dropdown-item {{ $subPage == 'manage-user-line' ? 'active' : '' }}">
                                    Line <i class="fa-solid fa-users-line"></i>
                                </a>
                            </li>
                        </ul>
                    </li>
                @endif


                {{-- Marketing --}}
                @if ($page == 'dashboard-marketing')
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true"aria-expanded="false"
                            class="nav-link dropdown-toggle {{ $subPageGroup == 'marketing-master' && !in_array($subPage, ['marketing-master-costing-approval', 'marketing-master-bom-approval']) ? 'active' : '' }}">Master</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('master-costing') }}"
                                    class="dropdown-item {{ $subPage == 'marketing-master-costing' ? 'active' : '' }}">
                                    Costing <i class="fa-solid fa-dollar-sign fa-sm"></i>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('master-bom') }}"
                                    class="dropdown-item {{ $subPage == 'marketing-master-bom' ? 'active' : '' }}">
                                    Bill of Material (BOM) <i class="fa-solid fa-receipt fa-sm"></i>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('master-marketing-so') }}"
                                    class="dropdown-item {{ $subPage == 'marketing-master-so' ? 'active' : '' }}">
                                    Sales Order <i class="fa-solid fa-file-invoice-dollar fa-sm"></i>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('master-marketing-catalog') }}"
                                    class="dropdown-item {{ $subPage == 'marketing-master-catalog' ? 'active' : '' }}">
                                    Katalog Style <i class="fa-solid fa-images fa-sm"></i>
                                </a>
                            </li>
                            {{-- <li>
                                <a href="{{ route('master-bom-additional') }}"
                                    class="dropdown-item {{ $subPage == 'marketing-master-bom-additional' ? 'active' : '' }}">
                                    BOM Additional &nbsp;<i class="fa-solid fa-plus-circle fa-sm"></i>
                                </a>
                            </li> --}}
                            {{-- <li>
                                <a href="{{ route('so-barcode-input-page') }}"
                                    class="dropdown-item {{ $subPage == 'marketing-so-barcode' ? 'active' : '' }}">
                                    Input Barcode SO &nbsp;<i class="fa-solid fa-barcode fa-sm"></i>
                                </a>
                            </li> --}}
                        </ul>
                    </li>

                    <li class="nav-item">
                        <a href="{{ route('marketing-approval-center') }}"
                            class="nav-link {{ $subPageGroup == 'marketing-approval' || in_array($subPage, ['marketing-approval-center', 'marketing-master-costing-approval', 'marketing-master-bom-approval']) ? 'active' : '' }}">Approval</a>
                    </li>
                @endif

                @if ($page == 'dashboard-marketing')
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                            class="nav-link dropdown-toggle">Document Handover</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('approve-transfer-memo') }}" class="dropdown-item">
                                    Approve Transfer MEMO <i class="fa-solid fa-check-double"></i>
                                </a>
                            </li>

                            <li>
                                <a href="{{ route('transfer-memo-to-exim') }}" class="dropdown-item">
                                    Transfer MEMO <i class="fas fa-paper-plane"></i>
                                </a>
                            </li>

                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true"aria-expanded="false"
                            class="nav-link dropdown-toggle {{ $subPageGroup == 'marketing-report' ? 'active' : '' }}">Laporan</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('marketing_report_cvs_detail') }}"
                                    class="dropdown-item {{ $subPage == 'marketing-report-cvs-detail' ? 'active' : '' }}">
                                    <i class="fa-solid fa-list-ul fa-sm"></i> Costing vs Sales Order Detail (SB)
                                </a>
                            </li>
                        </ul>
                    </li>
                @endif

                @if ($page == 'accounting')
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                            class="nav-link dropdown-toggle">Proses</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('lock') }}" target="_blank" class="dropdown-item">
                                    Master Data Closing
                                </a>
                            </li>
                        </ul>
                    </li>

                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                            class="nav-link dropdown-toggle">Penerimaan</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('roll_fabric_cutting_in') }}" target="_blank"
                                    rel="noopener noreferrer"
                                    class="dropdown-item {{ $routeName == 'roll_fabric_cutting_in' ? 'active' : '' }}">
                                    Cutting - Penerimaan Fabric
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('report_gr_panel') }}" target="_blank" rel="noopener noreferrer"
                                    class="dropdown-item {{ $routeName == 'report_gr_panel' ? 'active' : '' }}">
                                    Cutting - Ganti Reject Panel
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('report-cutting') }}" target="_blank" rel="noopener noreferrer"
                                    class="dropdown-item {{ $routeName == 'report-cutting' ? 'active' : '' }}">
                                    Cutting - Output Cutting
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('dc-in') }}" target="_blank" rel="noopener noreferrer"
                                    class="dropdown-item {{ $routeName == 'dc-in' ? 'active' : '' }}">
                                    DC - DC IN
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('secondary-inhouse-in') }}" target="_blank"
                                    rel="noopener noreferrer"
                                    class="dropdown-item {{ $routeName == 'secondary-inhouse-in' ? 'active' : '' }}">
                                    DC - IN Secondary Dalam
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('secondary-in') }}" target="_blank" rel="noopener noreferrer"
                                    class="dropdown-item {{ $routeName == 'secondary-in' ? 'active' : '' }}">
                                    DC - Secondary IN
                                </a>
                            </li>
                        </ul>
                    </li>

                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                            class="nav-link dropdown-toggle">Pengeluaran</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('lap_pemakaian') }}" target="_blank" rel="noopener noreferrer"
                                    class="dropdown-item {{ $routeName == 'lap_pemakaian' ? 'active' : '' }}">
                                    Cutting - Manajemen Roll
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('report_return_fabric_cutting') }}" target="_blank"
                                    rel="noopener noreferrer"
                                    class="dropdown-item {{ $routeName == 'report_return_fabric_cutting' ? 'active' : '' }}">
                                    Cutting - Return Fabric Cutting
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('report_return_fabric_cutting') }}" target="_blank"
                                    rel="noopener noreferrer"
                                    class="dropdown-item {{ $routeName == 'report_return_fabric_cutting' ? 'active' : '' }}">
                                    Cutting - Return Fabric Cutting
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('lap-det-pemasukanroll') }}" target="_blank"
                                    rel="noopener noreferrer"
                                    class="dropdown-item {{ $routeName == 'lap-det-pemasukanroll' ? 'active' : '' }}">
                                    Warehouse Fabric - Pemasukan Detail Roll
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('secondary-inhouse') }}" target="_blank"
                                    rel="noopener noreferrer"
                                    class="dropdown-item {{ $routeName == 'secondary-inhouse' ? 'active' : '' }}">
                                    DC - OUT Secondary Dalam
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('loading_out') }}" target="_blank" rel="noopener noreferrer"
                                    class="dropdown-item {{ $routeName == 'loading_out' ? 'active' : '' }}">
                                    DC - Loading Out / WIP Out
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('loading-line') }}" target="_blank" rel="noopener noreferrer"
                                    class="dropdown-item {{ $routeName == 'loading-line' ? 'active' : '' }}">
                                    DC - Loading Line
                                </a>
                            </li>
                        </ul>
                    </li>

                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                            class="nav-link dropdown-toggle">Laporan</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            {{-- <li>
                                <a href="{{ route('report-rekonsiliasi-ceisa') }}" class="dropdown-item">
                                    Rekonsiliasi Ceisa
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('report-ceisa-detail') }}" class="dropdown-item">
                                    Ceisa Detail
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('report-signalbit-bc') }}" class="dropdown-item">
                                    Data BC Signalbit
                                </a>
                            </li> --}}
                            <li>
                                <a href="{{ route('report_cutting_mutasi_fabric') }}" target="_blank"
                                    rel="noopener noreferrer"
                                    class="dropdown-item {{ $routeName == 'report_cutting_mutasi_fabric' ? 'active' : '' }}">
                                    Cutting - Mutasi Fabric
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('report_cutting_mutasi_fabric_proporsional') }}" target="_blank"
                                    rel="noopener noreferrer"
                                    class="dropdown-item {{ $routeName == 'report_cutting_mutasi_fabric_proporsional' ? 'active' : '' }}">
                                    Cutting - Mutasi Fabric Proporsional
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('report_mutasi_wip_cutting_detail') }}" target="_blank"
                                    rel="noopener noreferrer"
                                    class="dropdown-item {{ $routeName == 'report_mutasi_wip_cutting_detail' ? 'active' : '' }}">
                                    Cutting - Mutasi WIP Cutting Detail
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('dc-report') }}" target="_blank" rel="noopener noreferrer"
                                    class="dropdown-item {{ $routeName == 'dc-report' ? 'active' : '' }}">
                                    DC - Report WIP DC
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('report_mut_output') }}" target="_blank"
                                    rel="noopener noreferrer"
                                    class="dropdown-item {{ $subPage == 'report_mut_output' ? 'active' : '' }}">
                                    Sewing - Report Mutasi Output
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('report-sewing-mutasi-subcont') }}" target="_blank"
                                    rel="noopener noreferrer"
                                    class="dropdown-item {{ $subPage == 'report-sewing-mutasi-subcont' ? 'active' : '' }}">
                                    Sewing - Mutasi Sewing Subcont
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('packing_rep_packing_mutasi_wip') }}" target="_blank"
                                    rel="noopener noreferrer"
                                    class="dropdown-item {{ $subPage == 'packing_rep_packing_mutasi_wip' ? 'active' : '' }}">
                                    Packing - Mutasi Packing (WIP)
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('part-detail-list') }}?page=accounting&subPage=part-detail-list"
                                    target="_blank" rel="noopener noreferrer"
                                    class="dropdown-item {{ $subPage == 'part-detail-list' ? 'active' : '' }}">
                                    Part Detail Status
                                </a>
                            </li>
                        </ul>
                    </li>
                @endif

                {{-- Purchasing --}}
                @if ($page == 'dashboard-purchasing')
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true"aria-expanded="false"
                            class="nav-link dropdown-toggle {{ $subPageGroup == 'purchasing' ? 'active' : '' }}">Proses</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('purchasing') }}"
                                    class="dropdown-item {{ $subPage == 'purchasing' ? 'active' : '' }}">
                                    Purchase Order <i class="fa-solid fa-list-ul fa-sm"></i>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('approval-purchase-order') }}"
                                    class="dropdown-item {{ $subPage == 'approval-purchase-order' ? 'active' : '' }}">
                                    Approval PO <i class="fa-solid fa-list-ul fa-sm"></i>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('booking-stock') }}"
                                    class="dropdown-item {{ $subPage == 'booking-stock' ? 'active' : '' }}">
                                    Booking Stock <i class="fa-solid fa-list-ul fa-sm"></i>
                                </a>
                            </li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true"aria-expanded="false"
                            class="nav-link dropdown-toggle {{ $subPageGroup == 'purchasing' ? 'active' : '' }}">Laporan</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('item-report-purchasing') }}"
                                    class="dropdown-item {{ $subPage == 'item-report-purchasing' ? 'active' : '' }}">
                                    List Item Purchase Order <i class="fa-solid fa-list-ul fa-sm"></i>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('history-item-purchasing') }}"
                                    class="dropdown-item {{ $subPage == 'history-item-purchasing' ? 'active' : '' }}">
                                    History Pembelian <i class="fa-solid fa-list-ul fa-sm"></i>
                                </a>
                            </li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true"aria-expanded="false"
                            class="nav-link dropdown-toggle {{ $subPageGroup == 'general-request' ? 'active' : '' }}">General Request</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('general-request') }}"
                                    class="dropdown-item {{ $subPage == 'general-request' ? 'active' : '' }}">
                                    Input Request <i class="fa-solid fa-list-ul fa-sm"></i>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('general-request-approval') }}"
                                    class="dropdown-item {{ $subPage == 'general-request-approval' ? 'active' : '' }}">
                                    Approval Request <i class="fa-solid fa-user-check fa-sm"></i>
                                </a>
                            </li>
                        </ul>
                    </li>
                @endif


                {{-- Management Report --}}
                @if ($page == 'dashboard-mgt-report')
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true"aria-expanded="false"
                            class="nav-link dropdown-toggle {{ $subPageGroup == 'mgt-report-proses' ? 'active' : '' }}">Proses</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('mgt_report_proses_daily_cost') }}"
                                    class="dropdown-item {{ $subPage == 'mgt-report-proses-daily-cost' ? 'active' : '' }}">
                                    <i class="fa-solid fa-list-ul fa-sm"></i> Daily Cost
                                </a>
                            </li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true"aria-expanded="false"
                            class="nav-link dropdown-toggle {{ $subPageGroup == 'mgt-report-laporan' ? 'active' : '' }}">Laporan</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('mgt_report_daily_cost') }}"
                                    class="dropdown-item {{ $subPage == 'mgt-report-laporan-daily-cost' ? 'active' : '' }}">
                                    <i class="fa-solid fa-list-ul fa-sm"></i> Daily Cost
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('mgt_report_earning') }}"
                                    class="dropdown-item {{ $subPage == 'mgt-report-laporan-earning' ? 'active' : '' }}">
                                    <i class="fa-solid fa-list-ul fa-sm"></i> Earning
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('mgt_report_sum_prod_earn') }}"
                                    class="dropdown-item {{ $subPage == 'mgt-report-laporan-sum-prod-earn' ? 'active' : '' }}">
                                    <i class="fa-solid fa-list-ul fa-sm"></i> Summary Production Earning
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('mgt_report_sum_full_earn') }}"
                                    class="dropdown-item {{ $subPage == 'mgt-report-laporan-sum-full-earn' ? 'active' : '' }}">
                                    <i class="fa-solid fa-list-ul fa-sm"></i> Summary Production Full Earning
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('mgt_report_sum_buyer') }}"
                                    class="dropdown-item {{ $subPage == 'mgt-report-laporan-sum-buyer' ? 'active' : '' }}">
                                    <i class="fa-solid fa-list-ul fa-sm"></i> Summary Buyer
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('mgt_report_daily_earn_buyer') }}"
                                    class="dropdown-item {{ $subPage == 'mgt-report-laporan-daily-earn-buyer' ? 'active' : '' }}">
                                    <i class="fa-solid fa-list-ul fa-sm"></i> Daily Earn Per Buyer
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('mgt_report_profit_line') }}"
                                    class="dropdown-item {{ $subPage == 'mgt-report-laporan-profit-line' ? 'active' : '' }}">
                                    <i class="fa-solid fa-list-ul fa-sm"></i> Profit Line
                                </a>
                            </li>
                        </ul>
                    </li>
                @endif

                {{-- Industrial Engineering --}}
                @if ($page == 'dashboard-IE')
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true"aria-expanded="false"
                            class="nav-link dropdown-toggle {{ $subPageGroup == 'IE-master' ? 'active' : '' }}">Master</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('IE_master_process') }}"
                                    class="dropdown-item {{ $subPage == 'IE-master-process' ? 'active' : '' }}">
                                    <i class="fa-solid fa-list-ul fa-sm"></i> Master Process
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('IE_master_part_process') }}"
                                    class="dropdown-item {{ $subPage == 'IE-master-part-process' ? 'active' : '' }}">
                                    <i class="fa-solid fa-list-ul fa-sm"></i> Master Part Process
                                </a>
                            </li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true"aria-expanded="false"
                            class="nav-link dropdown-toggle {{ $subPageGroup == 'IE-proses' ? 'active' : '' }}">Proses</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('IE_proses_op_breakdown') }}"
                                    class="dropdown-item {{ $subPage == 'IE-proses-op-breakdown' ? 'active' : '' }}">
                                    <i class="fa-solid fa-list-ul fa-sm"></i> Operational Breakdown
                                </a>
                            </li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true"aria-expanded="false"
                            class="nav-link dropdown-toggle {{ $subPageGroup == 'IE-laporan' ? 'active' : '' }}">Laporan</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('IE_lap_recap_smv') }}"
                                    class="dropdown-item {{ $subPage == 'IE-laporan-recap-smv' ? 'active' : '' }}">
                                    <i class="fa-solid fa-list-ul fa-sm"></i> Recap SMV
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('IE_lap_recap_cm_price') }}"
                                    class="dropdown-item {{ $subPage == 'IE-laporan-recap-cm-price' ? 'active' : '' }}">
                                    <i class="fa-solid fa-list-ul fa-sm"></i> Recap CM Price
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('IE_output_performance') }}"
                                    class="dropdown-item {{ $subPage == 'IE-laporan-output-performance' ? 'active' : '' }}">
                                    <i class="fa-solid fa-list-ul fa-sm"></i> Output Perfomance Analyze
                                </a>
                            </li>
                        </ul>
                    </li>
                @endif

                {{-- Asset Management --}}
                @if ($page == 'dashboard-asset')
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                            class="nav-link dropdown-toggle {{ $subPageGroup == 'asset-master' ? 'active' : '' }}">Master
                            Data</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow mega-dropdown">
                            <li>
                                <div class="mega-dropdown-body">
                                    <div class="mega-dropdown-col">
                                        <div class="mega-dropdown-col-title">Referensi</div>
                                        <a href="{{ route('asset_master_lokasi') }}"
                                            class="dropdown-item mega-dropdown-item {{ $subPage == 'asset_master_lokasi' ? 'active' : '' }}"><i
                                                class="fa-solid fa-location-dot"></i>Master lokasi</a>

                                        <div class="mega-dropdown-col-title">Spareparts</div>
                                        <a href="{{ route('asset_master_rak_sparepart') }}"
                                            class="dropdown-item mega-dropdown-item {{ $subPage == 'asset_master_rak_sparepart' ? 'active' : '' }}"><i
                                                class="fa-solid fa-list"></i>Master Rak</a>
                                    </div>
                                    <div class="mega-dropdown-col">
                                        <div class="mega-dropdown-col-title">Mesin</div>
                                        <a href="{{ route('asset_master_jenis_mesin') }}"
                                            class="dropdown-item mega-dropdown-item {{ $subPage == 'asset_master_jenis_mesin' ? 'active' : '' }}"><i
                                                class="fa-solid fa-list"></i>Master Jenis</a>
                                    </div>
                                    <div class="mega-dropdown-col">
                                        <div class="mega-dropdown-col-title">Tab</div>
                                        <a href="{{ route('asset_master_tab') }}"
                                            class="dropdown-item mega-dropdown-item {{ $subPage == 'asset_master_tab' ? 'active' : '' }}"><i
                                                class="fa-solid fa-list"></i>Master Tab</a>
                                    </div>
                                </div>
                            </li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                            class="nav-link dropdown-toggle {{ $subPageGroup == 'asset-mesin' ? 'active' : '' }}">Mesin</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow mega-dropdown">
                            <li>
                                <div class="mega-dropdown-body">
                                    <div class="mega-dropdown-col">
                                        <div class="mega-dropdown-col-title">Penerimaan</div>
                                        <a href="{{ route('asset_mesin_tambah') }}"
                                            class="dropdown-item mega-dropdown-item {{ $subPage == 'asset_mesin_tambah' ? 'active' : '' }}"><i
                                                class="fa-solid fa-plus"></i>Tambah Mesin (Pembelian)</a>
                                        <a href="{{ route('asset_mesin_sewa') }}"
                                            class="dropdown-item mega-dropdown-item {{ $subPage == 'asset_mesin_sewa' ? 'active' : '' }}"><i
                                                class="fa-solid fa-plus"></i>Tambah Mesin (Sewa)</a>

                                        <div class="mega-dropdown-col-title">Pengeluaran</div>
                                        <a href="{{ route('asset_mesin_pengeluaran') }}"
                                            class="dropdown-item mega-dropdown-item {{ $subPage == 'asset_mesin_pengeluaran' ? 'active' : '' }}"><i
                                                class="fa-solid fa-minus"></i>Pengeluaran Mesin (Pembelian)</a>
                                        <a href="{{ route('asset_mesin_sewa_pengeluaran') }}"
                                            class="dropdown-item mega-dropdown-item {{ $subPage == 'asset_mesin_sewa_pengeluaran' ? 'active' : '' }}"><i
                                                class="fa-solid fa-minus"></i>Pengeluaran Mesin Cutt Off (Sewa)</a>

                                        <div class="mega-dropdown-col-title">Report</div>
                                        <a href="{{ route('asset_mesin_report_stok_jenis_area') }}"
                                            class="dropdown-item mega-dropdown-item {{ $subPage == 'asset_mesin_pengeluaran' ? 'active' : '' }}"><i
                                                class="fa-solid fa-warehouse"></i>Stok Mesin Per Area, Jenis dan
                                            Status</a>
                                    </div>
                                    <div class="mega-dropdown-col">
                                        <div class="mega-dropdown-col-title">Data Aset</div>
                                        <a href="{{ route('asset_mesin_master') }}"
                                            class="dropdown-item mega-dropdown-item {{ $subPage == 'asset_mesin_master' ? 'active' : '' }}"><i
                                                class="fa-solid fa-list"></i>Master Mesin</a>
                                        <a href="{{ route('asset_mesin_opname') }}"
                                            class="dropdown-item mega-dropdown-item {{ $subPage == 'asset_mesin_opname' ? 'active' : '' }}"><i
                                                class="fa-solid fa-clipboard-check"></i>Opname Mesin</a>

                                        <div class="mega-dropdown-col-title">Mutasi</div>
                                        <a href="{{ route('asset_mesin_mutasi') }}"
                                            class="dropdown-item mega-dropdown-item {{ $subPage == 'asset_mesin_mutasi' ? 'active' : '' }}"><i
                                                class="fa-solid fa-right-left"></i>Mutasi Mesin</a>
                                        <a href="{{ route('asset_mesin_requirement') }}"
                                            class="dropdown-item mega-dropdown-item {{ $subPage == 'asset_mesin_requirement' ? 'active' : '' }}"><i
                                                class="fa-solid fa-list-check"></i>Machine Requirement</a>
                                    </div>

                                    <div class="mega-dropdown-col">
                                        <div class="mega-dropdown-col-title">Spareparts</div>
                                        <a href="{{ route('asset_mesin_spareparts_tambah') }}"
                                            class="dropdown-item mega-dropdown-item {{ $subPage == 'asset_mesin_spareparts_tambah' ? 'active' : '' }}"><i
                                                class="fa-solid fa-plus"></i>Tambah Spareparts (Pembelian)</a>
                                        <a href="{{ route('asset_mesin_spareparts_pengeluaran') }}"
                                            class="dropdown-item mega-dropdown-item {{ $subPage == 'asset_mesin_spareparts_pengeluaran' ? 'active' : '' }}"><i
                                                class="fa-solid fa-minus"></i>Pengeluaran Spareparts (Pembelian)</a>
                                    </div>
                                </div>
                            </li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                            class="nav-link dropdown-toggle {{ $subPageGroup == 'asset-master' ? 'active' : '' }}">IT</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow mega-dropdown">
                            <li>
                                <div class="mega-dropdown-body">
                                    <div class="mega-dropdown-col">
                                        <div class="mega-dropdown-col-title">Tab</div>
                                        <a href="{{ route('asset_trans_tab') }}"
                                            class="dropdown-item mega-dropdown-item {{ $subPage == 'asset_trans_tab' ? 'active' : '' }}"><i
                                                class="fa-solid fa-list"></i>Trans Tab</a>
                                        <a href="{{ route('asset_monitoring_tab') }}"
                                            class="dropdown-item mega-dropdown-item {{ $subPage == 'asset_monitoring_tab' ? 'active' : '' }}"><i
                                                class="fa-solid fa-display"></i>Monitoring Tab</a>
                                        <a href="{{ route('asset_opname_tab') }}"
                                            class="dropdown-item mega-dropdown-item {{ $subPage == 'asset_opname_tab' ? 'active' : '' }}"><i
                                                class="fa-solid fa-clipboard-check"></i>Opname Tab</a>
                                    </div>
                                </div>
                            </li>
                        </ul>
                    </li>
                @endif

                {{-- BAP --}}
                @if (in_array($page, ['dashboard-helpdesk', 'dashboard-mt-ac']))
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                            class="nav-link dropdown-toggle {{ $subPageGroup == 'bap-form' ? 'active' : '' }}">Form
                            BAP</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('form-bap') }}"
                                    class="dropdown-item {{ $subPage == 'form-bap' ? 'active' : '' }}">
                                    <i class="fa-solid fa-file-alt fa-sm fa-fw"></i> Buat Form BAP
                                </a>
                            </li>
                        </ul>
                    </li>
                @endif

                {{-- Maintenance AC --}}
                @if (in_array($page, ['dashboard-helpdesk', 'dashboard-mt-ac']))
                    <li class="nav-item dropdown">
                        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                            class="nav-link dropdown-toggle {{ $subPageGroup == 'mt-ac-form' ? 'active' : '' }}">Maintenance
                            AC</a>
                        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a href="{{ route('dashboard-mt-ac') }}"
                                    class="dropdown-item {{ $subPage == 'form-maintenance-ac' ? 'active' : '' }}">
                                    <i class="fa-solid fa-snowflake fa-sm fa-fw"></i> Buat Form Maintenance AC
                                </a>
                            </li>
                        </ul>
                    </li>
                @endif


                @if (in_array($page, ['index-dashboard-report-bc', 'dashboard-bc', 'dashboard-report-bc']))
                    @if (in_array(auth()->user()->username, ['admin_01', 'nirwana_it', 'willy', 'alex', 'adi', 'bayu']))
                        <li class="nav-item dropdown">
                            <a href="#" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                                class="nav-link dropdown-toggle {{ $subPageGroup == 'bap-form' ? 'active' : '' }}">Report</a>
                            <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
                                <li>
                                    <a href="{{ route('index-report-bc') }}"
                                        class="dropdown-item {{ $subPage == 'form-bap' ? 'active' : '' }}">
                                        Report BC <i class="fa-solid fa-file-alt fa-sm"></i>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('dashboard-report-bc') }}"
                                        class="dropdown-item {{ $subPage == 'form-bap' ? 'active' : '' }}">
                                        Dashboard BC <i class="fa-solid fa-chart-line"></i>
                                    </a>
                                </li>
                            </ul>
                        </li>
                    @endif
                @endif


                {{-- DIVIDER EXAMPLE --}}
                {{-- <li class="dropdown-divider"></li> --}}

                {{-- TWO LEVER DROPDOWN EXAMPLE --}}
                {{--
                        <li class="dropdown-submenu dropdown-hover">
                            <a href="#" role="button" data-bs-toggle="dropdown"
                                aria-haspopup="true" aria-expanded="false" class="dropdown-item dropdown-toggle">Hover
                                for action</a>
                            <ul aria-labelledby="dropdownSubMenu2" class="dropdown-menu border-0 shadow">
                                <li>
                                    <a tabindex="-1" href="#" class="dropdown-item">level 2</a>
                                </li>

                                <!-- Level three dropdown-->
                                <li class="dropdown-submenu">
                                    <a id="dropdownSubMenu3" href="#" role="button" data-bs-toggle="dropdown"
                                        aria-haspopup="true" aria-expanded="false" class="dropdown-item dropdown-toggle">level 2</a>
                                    <ul aria-labelledby="dropdownSubMenu3" class="dropdown-menu border-0 shadow">
                                        <li><a href="#" class="dropdown-item">3rd level</a></li>
                                        <li><a href="#" class="dropdown-item">3rd level</a></li>
                                    </ul>
                                </li>
                                <!-- End Level three -->

                                <li><a href="#" class="dropdown-item">level 2</a></li>
                                <li><a href="#" class="dropdown-item">level 2</a></li>
                            </ul>
                        </li>
                    --}}

                <li class="nav-item">
                    <a href="{{ route('home') }}/" class="nav-link">
                        <i class="fas fa-home"></i>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="#" class="nav-link" data-bs-toggle="modal" data-bs-target="#gotoModal">
                        <i class="fas fa-globe"></i>
                    </a>
                </li>
            </ul>

            <!-- SEARCH FORM -->
            {{--
                <form class="form-inline ml-0 ml-md-3">
                    <div class="input-group input-group-sm">
                        <input class="form-control form-control-navbar" type="search" placeholder="Search" aria-label="Search">
                        <div class="input-group-append">
                        <button class="btn btn-navbar" type="submit">
                            <i class="fas fa-search"></i>
                        </button>
                        </div>
                    </div>
                </form>
            --}}
        </div>

        <!-- RIGHT SECTION -->
        <ul class="order-1 order-md-3 navbar-nav navbar-no-expand ml-auto">
            <!-- MESSAGES EXAMPLE -->
            {{--
                <li class="nav-item dropdown">
                    <a class="nav-link" data-bs-toggle="dropdown" href="#">
                        <i class="fas fa-comments"></i>
                        <span class="badge badge-danger navbar-badge">3</span>
                    </a>
                    <div class="dropdown-menu dropdown-menu-lg dropdown-menu-end">
                        <a href="#" class="dropdown-item">
                            <!-- Message Start -->
                            <div class="media">
                                <img src="{{ asset('dist/img/user1-128x128.jpg') }}" alt="User Avatar" class="img-size-50 mr-3 img-circle">
                                <div class="media-body">
                                    <h3 class="dropdown-item-title">
                                        Brad Diesel
                                        <span class="float-end text-sm text-danger"><i class="fas fa-star"></i></span>
                                    </h3>
                                    <p class="text-sm">Call me whenever you can...</p>
                                    <p class="text-sm text-muted"><i class="far fa-clock mr-1"></i> 4 Hours Ago</p>
                                </div>
                            </div>
                            <!-- Message End -->
                        </a>
                        <div class="dropdown-divider"></div>
                        <a href="#" class="dropdown-item">
                            <!-- Message Start -->
                            <div class="media">
                                <img src="{{ asset('dist/img/user8-128x128.jpg') }}" alt="User Avatar" class="img-size-50 img-circle mr-3">
                                <div class="media-body">
                                    <h3 class="dropdown-item-title">
                                        John Pierce
                                        <span class="float-end text-sm text-muted"><i class="fas fa-star"></i></span>
                                    </h3>
                                    <p class="text-sm">I got your message bro</p>
                                    <p class="text-sm text-muted"><i class="far fa-clock mr-1"></i> 4 Hours Ago</p>
                                </div>
                            </div>
                            <!-- Message End -->
                        </a>
                        <div class="dropdown-divider"></div>
                        <a href="#" class="dropdown-item">
                            <!-- Message Start -->
                            <div class="media">
                                <img src="{{ asset('dist/img/user3-128x128.jpg') }}" alt="User Avatar" class="img-size-50 img-circle mr-3">
                                <div class="media-body">
                                    <h3 class="dropdown-item-title">
                                        Nora Silvester
                                        <span class="float-end text-sm text-warning"><i class="fas fa-star"></i></span>
                                    </h3>
                                    <p class="text-sm">The subject goes here</p>
                                    <p class="text-sm text-muted"><i class="far fa-clock mr-1"></i> 4 Hours Ago</p>
                                </div>
                            </div>
                            <!-- Message End -->
                        </a>
                        <div class="dropdown-divider"></div>
                        <a href="#" class="dropdown-item dropdown-footer">See All Messages</a>
                    </div>
                </li>
            --}}

            <!-- NOTIFICATION EXAMPLE -->
            {{--
                <li class="nav-item dropdown">
                    <a class="nav-link" data-bs-toggle="dropdown" href="#">
                        <i class="far fa-bell"></i>
                        <span class="badge badge-warning navbar-badge">15</span>
                    </a>
                    <div class="dropdown-menu dropdown-menu-lg dropdown-menu-end">
                        <span class="dropdown-header">15 Notifications</span>
                        <div class="dropdown-divider"></div>
                        <a href="#" class="dropdown-item">
                            <i class="fas fa-envelope mr-2"></i> 4 new messages
                            <span class="float-end text-muted text-sm">3 mins</span>
                        </a>
                        <div class="dropdown-divider"></div>
                        <a href="#" class="dropdown-item">
                            <i class="fas fa-users mr-2"></i> 8 friend requests
                            <span class="float-end text-muted text-sm">12 hours</span>
                        </a>
                        <div class="dropdown-divider"></div>
                        <a href="#" class="dropdown-item">
                            <i class="fas fa-file mr-2"></i> 3 new reports
                            <span class="float-end text-muted text-sm">2 days</span>
                        </a>
                        <div class="dropdown-divider"></div>
                        <a href="#" class="dropdown-item dropdown-footer">See All Notifications</a>
                    </div>
                </li>
            --}}

            <!-- NOTIFICATION: Kontrak Mesin Sewa Akan Berakhir (H-2) - khusus modul Asset -->
            @if ($page == 'dashboard-asset')
                <li class="nav-item dropdown">
                    <a class="nav-link" data-bs-toggle="dropdown" href="#">
                        <i class="far fa-bell" id="bellNotifMesinSewa"></i>
                        <span class="badge badge-warning navbar-badge d-none" id="badgeNotifMesinSewa">0</span>
                    </a>
                    <div class="dropdown-menu dropdown-menu-lg dropdown-menu-end"
                        style="width: 340px; max-width: 90vw; white-space: normal;">
                        <span class="dropdown-header" id="headerNotifMesinSewa">Kontrak Sewa Mesin</span>
                        <div class="dropdown-divider"></div>
                        <div id="listNotifMesinSewa">
                            <span class="dropdown-item text-muted">Memuat...</span>
                        </div>
                        <div class="dropdown-divider"></div>
                        <a href="{{ route('asset_mesin_sewa') }}" class="dropdown-item dropdown-footer">Lihat Semua
                            Mesin Sewa</a>
                    </div>
                </li>
            @endif

            <!-- Modal Detail Notifikasi Kontrak Mesin Sewa -->
            @if ($page == 'dashboard-asset')
                <div class="modal fade" id="DetailNotifMesinSewaModal" tabindex="-1"
                    aria-labelledby="DetailNotifMesinSewaModalLabel" aria-hidden="true" data-bs-backdrop="false">
                    <div class="modal-dialog modal-md">
                        <div class="modal-content">
                            <div class="modal-header bg-warning">
                                <h5 class="modal-title" id="DetailNotifMesinSewaModalLabel">Detail Kontrak Sewa
                                </h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"
                                    aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <table class="table table-sm table-borderless mb-0">
                                    <tr>
                                        <th width="40%">No BPB</th>
                                        <td id="detailNotifBpbno">-</td>
                                    </tr>
                                    <tr>
                                        <th>Jenis</th>
                                        <td id="detailNotifJenis">-</td>
                                    </tr>
                                    <tr>
                                        <th>Merk</th>
                                        <td id="detailNotifMerk">-</td>
                                    </tr>
                                    <tr>
                                        <th>Tipe</th>
                                        <td id="detailNotifTipe">-</td>
                                    </tr>
                                    <tr>
                                        <th>Serial Number</th>
                                        <td id="detailNotifSerial">-</td>
                                    </tr>
                                    <tr>
                                        <th>Lokasi</th>
                                        <td id="detailNotifLokasi">-</td>
                                    </tr>
                                    <tr>
                                        <th>Masa Kontrak</th>
                                        <td id="detailNotifMasaKontrak">-</td>
                                    </tr>
                                    <tr>
                                        <th>Tgl Awal Kontrak</th>
                                        <td id="detailNotifTglAwal">-</td>
                                    </tr>
                                    <tr>
                                        <th>Tgl Akhir Kontrak</th>
                                        <td id="detailNotifTglAkhir">-</td>
                                    </tr>
                                    <tr>
                                        <th>Sisa Hari</th>
                                        <td id="detailNotifSisaHari">-</td>
                                    </tr>
                                </table>
                            </div>
                            <div class="modal-footer">
                                <a href="{{ route('asset_mesin_sewa') }}" class="btn btn-primary btn-sm">Lihat di
                                    Mesin Sewa</a>
                                <button type="button" class="btn btn-secondary btn-sm"
                                    data-bs-dismiss="modal">Tutup</button>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <!-- NOTIFICATION: Log Activity - khusus modul Warehouse/Fabric -->
            @if ($page == 'dashboard-warehouse')
                <li class="nav-item dropdown">
                    <a class="nav-link" data-bs-toggle="dropdown" href="#">
                        <i class="far fa-bell" id="bellNotifLogActivity"></i>
                        <span class="badge badge-warning navbar-badge d-none" id="badgeNotifLogActivity">0</span>
                    </a>
                    <div class="dropdown-menu dropdown-menu-lg dropdown-menu-end"
                        style="width: 380px; max-width: 90vw; white-space: normal;">
                        <span class="dropdown-header" id="headerNotifLogActivity">Log Activity</span>
                        <div class="px-3 py-1" onclick="event.stopPropagation()">
                            <input type="text" class="form-control form-control-sm" id="searchNotifLogActivity"
                                placeholder="Search Document No, Activity, or User..." autocomplete="off"
                                onclick="event.stopPropagation()">
                        </div>
                        <div class="dropdown-divider"></div>
                        <div id="listNotifLogActivity" style="max-height: 320px; overflow-y: auto;">
                            <span class="dropdown-item text-muted">Memuat...</span>
                        </div>
                    </div>
                </li>
            @endif

            <!-- USER OFFCANVAS -->
            <li class="nav-item">
                <a class="nav-link" data-bs-toggle="offcanvas" href="#user-offcanvas" role="button"
                    aria-controls="user-offcanvas">
                    <i class="fas fa-user ps-1"></i>
                    {{ strlen(Auth::user()->username) > 10 ? substr(Auth::user()->username, 0, 10) . '...' : Auth::user()->username }}
                </a>
            </li>
        </ul>
    </div>
</nav>

@if ($page == 'dashboard-asset')
    @push('scripts')
        <script>
            let notifMesinSewaItems = [];
            const NOTIF_MESIN_SEWA_LIMIT = 5;

            function labelSisaHariNotifMesinSewa(sisaHari) {
                return sisaHari <= 0 ? 'Berakhir hari ini' : ('H-' + sisaHari);
            }

            function renderDropdownNotifMesinSewa(items, total) {
                let $list = $('#listNotifMesinSewa');

                $list.empty();
                if (items.length === 0) {
                    $list.append(
                        '<span class="dropdown-item text-muted">Tidak ada kontrak yang akan berakhir</span>'
                    );
                    return;
                }

                items.slice(0, NOTIF_MESIN_SEWA_LIMIT).forEach(function(item, idx) {
                    $list.append(
                        '<a href="javascript:void(0)" class="dropdown-item d-flex justify-content-between align-items-start" onclick="showDetailNotifMesinSewa(' +
                        idx + ')" style="white-space: normal;">' +
                        '<span class="pe-2"><i class="fas fa-exclamation-triangle text-warning mr-2"></i>' +
                        item.nm_jenis + ' ' + item.nm_merk + ' - ' + item.serial_number +
                        '</span>' +
                        '<span class="text-muted text-sm flex-shrink-0">' +
                        labelSisaHariNotifMesinSewa(item.sisa_hari) +
                        '</span>' +
                        '</a><div class="dropdown-divider"></div>'
                    );
                });

                let sisa = total - Math.min(items.length, NOTIF_MESIN_SEWA_LIMIT);
                if (sisa > 0) {
                    $list.append(
                        '<span class="dropdown-item text-muted text-sm">dan ' + sisa + ' kontrak lainnya</span>'
                    );
                }
            }

            function renderCardNotifMesinSewa(items, total) {
                // Rendering card di halaman dashboard asset (DataTable) ditangani oleh view dashboard
                if (typeof window.renderNotifMesinSewaTable === 'function') {
                    window.renderNotifMesinSewaTable(items, total);
                }
            }

            function loadNotifMesinSewa() {
                $.ajax({
                    url: '{{ route('asset_mesin_sewa_notifikasi') }}',
                    method: 'GET',
                    dataType: 'json',
                    success: function(res) {
                        let $badge = $('#badgeNotifMesinSewa');

                        notifMesinSewaItems = res.items;

                        if (res.count > 0) {
                            $badge.text(res.count).removeClass('d-none');
                            $('#bellNotifMesinSewa').addClass('notif-blink');
                        } else {
                            $badge.addClass('d-none');
                            $('#bellNotifMesinSewa').removeClass('notif-blink');
                        }

                        $('#headerNotifMesinSewa').text('Kontrak Sewa Akan Berakhir (' + res.count + ')');

                        renderDropdownNotifMesinSewa(res.items, res.count);
                        renderCardNotifMesinSewa(res.items, res.count);
                    },
                    error: function(xhr) {
                        console.error(xhr.responseText);
                    }
                });
            }

            function showDetailNotifMesinSewa(idx) {
                let item = notifMesinSewaItems[idx];
                if (!item) {
                    return;
                }

                let sisaHariLabel = item.sisa_hari <= 0 ? 'Berakhir hari ini' : ('H-' + item.sisa_hari);

                $('#detailNotifBpbno').text(item.bpbno_int || '-');
                $('#detailNotifJenis').text(item.nm_jenis || '-');
                $('#detailNotifMerk').text(item.nm_merk || '-');
                $('#detailNotifTipe').text(item.tipe || '-');
                $('#detailNotifSerial').text(item.serial_number || '-');
                $('#detailNotifLokasi').text(item.lokasi || '-');
                $('#detailNotifMasaKontrak').text(item.masa_kontrak || '-');
                $('#detailNotifTglAwal').text(item.tgl_awal_kontrak || '-');
                $('#detailNotifTglAkhir').text(item.tgl_akhir_kontrak || '-');
                $('#detailNotifSisaHari').text(sisaHariLabel);

                $('#DetailNotifMesinSewaModal').modal('show');
            }

            $(document).ready(function() {
                loadNotifMesinSewa();
                setInterval(loadNotifMesinSewa, 5 * 60 * 1000);
            });
        </script>
    @endpush
@endif

@if ($page == 'dashboard-warehouse')
    @push('scripts')
        <script>
            function formatDateTimeNotifLog(dateStr) {
                if (!dateStr) return '-';
                let d = new Date(dateStr.replace(' ', 'T'));
                if (isNaN(d.getTime())) return dateStr;
                let hariList = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
                let bulanList = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                let pad = (n) => n.toString().padStart(2, '0');
                return hariList[d.getDay()] + ', ' + d.getDate() + ' ' + bulanList[d.getMonth()] + ' ' +
                    d.getFullYear() + ' ' + pad(d.getHours()) + ':' + pad(d.getMinutes()) + ':' + pad(d.getSeconds());
            }

            let notifLogSearchTimer = null;
            let notifCurrentCount = 0;
            let notifLastSeenCount = parseInt(localStorage.getItem('notifLastSeenCount') || '0');

            function loadNotifLogActivity() {
                let search = $('#searchNotifLogActivity').val() || '';

                $.ajax({
                    url: '{{ route('warehouse_log_notifikasi') }}',
                    method: 'GET',
                    dataType: 'json',
                    data: {
                        search: search
                    },
                    success: function(res) {
                        let $badge = $('#badgeNotifLogActivity');
                        let $list = $('#listNotifLogActivity');

                        notifCurrentCount = res.count;
                        let unseen = Math.max(0, res.count - notifLastSeenCount);
                        if (unseen > 0) {
                            $badge.text(unseen).removeClass('d-none');
                        } else {
                            $badge.addClass('d-none');
                        }

                        $('#headerNotifLogActivity').text(
                            search ?
                            ('Search Result "' + search + '" (' + res.items.length + ')') :
                            ('Log Activity Hari Ini (' + res.count + ')')
                        );

                        $list.empty();
                        if (!res.items || res.items.length === 0) {
                            $list.append(
                                '<span class="dropdown-item text-muted">' +
                                (search ? 'Tidak ditemukan' : 'Belum ada aktivitas') +
                                '</span>'
                            );
                        } else {
                            res.items.forEach(function(item) {
                                $list.append(
                                    '<div class="dropdown-item-text px-3 py-2" style="white-space: normal; user-select: text; cursor: default;" onclick="event.stopPropagation()">' +
                                    '<div class="d-flex justify-content-between">' +
                                    '<span><i class="fas fa-file-alt text-info mr-2"></i>' + item
                                    .activity + '</span>' +
                                    '</div>' +
                                    '<div class="text-muted text-sm">' + (item.no_dok || '-') +
                                    ' &middot; ' + (item.user || '-') + '</div>' +
                                    '<div class="text-muted text-sm">' + formatDateTimeNotifLog(item
                                        .created_at) + '</div>' +
                                    '</div><div class="dropdown-divider"></div>'
                                );
                            });
                        }
                    },
                    error: function(xhr) {
                        console.error(xhr.responseText);
                    }
                });
            }

            $(document).ready(function() {
                loadNotifLogActivity();
                setInterval(loadNotifLogActivity, 2 * 60 * 1000);

                $(document).on('keyup', '#searchNotifLogActivity', function() {
                    clearTimeout(notifLogSearchTimer);
                    notifLogSearchTimer = setTimeout(function() {
                        loadNotifLogActivity();
                    }, 350);
                });

                $('#bellNotifLogActivity').closest('.nav-link').on('click', function() {
                    notifLastSeenCount = notifCurrentCount;
                    localStorage.setItem('notifLastSeenCount', notifLastSeenCount);
                    $('#badgeNotifLogActivity').addClass('d-none');
                });
            });
        </script>
    @endpush
@endif
