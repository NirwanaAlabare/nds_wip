@role('export_import')
    <li class="nav-item dropdown">
        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false"

            class="nav-link dropdown-toggle {{ (isset($subPageGroup) && $subPageGroup == 'export-import') ? 'active' : '' }}">
            Proses
        </a>
        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
            <li>
                <a href="{{ route('dokumen-pabean-index') }}"
                    class="dropdown-item {{ (isset($subPage) && $subPage == 'dokumen-pabean-list') ? 'active' : '' }}">
                    Dokumen Pabean <i class="fa-solid fa-file-signature fa-sm"></i>
                </a>
            </li>
            <li>
                <a href="{{ route('master-ceisa.index') }}"
                    class="dropdown-item {{ request()->routeIs('master-ceisa.*') ? 'active' : '' }}">
                    Master CEISA Kredensial <i class="fa-solid fa-users-cog fa-sm"></i>
                </a>
            </li>
            <li>
                <a href="{{ route('master_kantor') }}"
                    class="dropdown-item {{ (isset($subPage) && $subPage == 'master-kantor') ? 'active' : '' }}">
                    Master Kantor <i class="fa-solid fa-building fa-sm"></i>
                </a>
            </li>
            <li>
                <a href="{{ route('update-data-ceisa') }}"
                    class="dropdown-item {{ (isset($subPage) && $subPage == 'update-data-ceisa') ? 'active' : '' }}">
                    Update Data Ceisa <i class="fa-solid fa-pen-to-square fa-sm"></i>
                </a>
            </li>
        </ul>
    </li>
    <li class="nav-item dropdown">
        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
            class="nav-link dropdown-toggle {{ (isset($subPageGroup) && $subPageGroup == 'invoice-export-import') ? 'active' : '' }}">
            Invoice
        </a>
        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
            <li>
                <a href="{{ route('invoice-exim-local') }}"
                    class="dropdown-item {{ (isset($subPage) && $subPage == 'invoice-local') ? 'active' : '' }}">
                    Invoice Local <i class="fa-solid fa-file-invoice fa-sm"></i>
                </a>
            </li>
            <li>
                <a href="{{ route('invoice-exim-export') }}"
                    class="dropdown-item {{ (isset($subPage) && $subPage == 'invoice-export') ? 'active' : '' }}">
                    Invoice Export <i class="fa-solid fa-file-export fa-sm"></i>
                </a>
            </li>
        </ul>
    </li>
    <li class="nav-item dropdown">

        <a href="#" data-bs-toggle="dropdown" aria-haspopup="true"aria-expanded="false"
            class="nav-link dropdown-toggle {{ $subPageGroup == 'laporan-export-import' ? 'active' : '' }}">Laporan</a>
        <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
            <li>
                <a href="{{ route('report-rekonsiliasi-ceisa') }}"
                    class="dropdown-item {{ $routeName == 'report-rekonsiliasi-ceisa' ? 'active' : '' }}">
                    Rekonsiliasi Ceisa
                </a>
            </li>
            <li>
                <a href="{{ route('report-ceisa-detail') }}"
                    class="appeared dropdown-item {{ $routeName == 'report-ceisa-detail' ? 'active' : '' }}">
                    Ceisa Detail
                </a>
            </li>
            <li>
                <a href="{{ route('report-signalbit-bc') }}"
                    class="appeared dropdown-item {{ $routeName == 'report-signalbit-bc' ? 'active' : '' }}">
                    Data BC Signalbit
                </a>
            </li>
            <li>
                <a href="{{ route('dashboard-report-bc-v2') }}"
                    class="appeared dropdown-item {{ $routeName == 'dashboard-report-bc-v2' ? 'active' : '' }}">
                    Dashboard BC v2
                </a>
            </li>
        </ul>
    </li>
@endrole
