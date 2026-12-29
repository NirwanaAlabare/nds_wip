{{-- Daftar kartu menu modul, dipakai di halaman home & modal pengaturan (layouts.offcanvas).
     #modal-pilih-gudang ada di layouts.warehouse-modal, #logout-form di layouts.offcanvas. --}}
@role('admin')
<a href="{{ route('dashboard-marketing') }}" class="menu-card">
    <div class="menu-img-wrap"><img loading="lazy" src="{{ asset('dist/img/marketing.png') }}" alt="marketing"></div>
    <span class="menu-label">Marketing</span>
</a>
@endrole

@role('purchasing')
<a href="{{ route('dashboard-purchasing') }}" class="menu-card">
    <div class="menu-img-wrap"><img loading="lazy" src="{{ asset('dist/img/purchasing_img.png') }}" alt="purchasing"></div>
    <span class="menu-label">Purchasing</span>
</a>
@endrole

@role('warehouse')
<a href="#" class="menu-card" data-bs-toggle="modal" data-bs-target="#modal-pilih-gudang">
    <div class="menu-img-wrap"><img loading="lazy" src="{{ asset('dist/img/warehouse.png') }}" alt="warehouse"></div>
    <span class="menu-label">Warehouse</span>
</a>
@endrole

@role('warehouse')
<a href="{{ route('dashboard-qc-inspect') }}" class="menu-card">
    <div class="menu-img-wrap"><img loading="lazy" src="{{ asset('dist/img/inspect.png') }}" alt="inspect"></div>
    <span class="menu-label">Fabric Inspection</span>
</a>
@endrole

@role('marker')
<a href="{{ route('dashboard-marker') }}" class="menu-card">
    <div class="menu-img-wrap"><img loading="lazy" src="{{ asset('dist/img/marker.png') }}" alt="marker"></div>
    <span class="menu-label">Marker</span>
</a>
@endrole

@role('cutting')
<a href="{{ route('dashboard-cutting') }}" class="menu-card">
    <div class="menu-img-wrap"><img loading="lazy" src="{{ asset('dist/img/cutting.png') }}" alt="cutting"></div>
    <span class="menu-label">Cutting</span>
</a>
@endrole

@role('stocker')
<a href="{{ route('dashboard-stocker') }}" class="menu-card">
    <div class="menu-img-wrap"><img loading="lazy" src="{{ asset('dist/img/stocker.png') }}" alt="stocker"></div>
    <span class="menu-label">Stocker</span>
</a>
@endrole

@role('dc')
<a href="{{ route('dashboard-dc') }}" class="menu-card">
    <div class="menu-img-wrap"><img loading="lazy" src="{{ asset('dist/img/distribution.png') }}" alt="dc"></div>
    <span class="menu-label">DC</span>
</a>
@endrole

@role('sewing')
<a href="{{ route('dashboard-sewing-eff') }}" class="menu-card">
    <div class="menu-img-wrap"><img loading="lazy" src="{{ asset('dist/img/sewingline.png') }}" alt="sewing"></div>
    <span class="menu-label">Sewing Line</span>
</a>
@endrole

@role('packing')
<a href="{{ route('dashboard-packing') }}" class="menu-card">
    <div class="menu-img-wrap"><img loading="lazy" src="{{ asset('dist/img/packing.png') }}" alt="packing"></div>
    <span class="menu-label">Packing</span>
</a>
<a href="{{ route('dashboard_finish_good') }}" class="menu-card">
    <div class="menu-img-wrap"><img loading="lazy" src="{{ asset('dist/img/finish_good.png') }}" alt="finish good"></div>
    <span class="menu-label">Finish Good Ekspedisi</span>
</a>
@endrole

@role('export_import')
<a href="{{ route('dashboard-export-import') }}" class="menu-card">
    <div class="menu-img-wrap"><img loading="lazy" src="{{ asset('dist/img/export_import.png') }}" alt="export import"></div>
    <span class="menu-label">Export Import</span>
</a>
@endrole

@role('master_data')
<a href="{{ route('dashboard-master-data') }}" class="menu-card">
    <div class="menu-img-wrap"><img loading="lazy" src="{{ asset('dist/img/master_data.jpg') }}" alt="master data"></div>
    <span class="menu-label">Master Data</span>
</a>
@endrole

@role('ppic')
<a href="{{ route('dashboard-ppic') }}" class="menu-card">
    <div class="menu-img-wrap"><img loading="lazy" src="{{ asset('dist/img/ppic.png') }}" alt="ppic"></div>
    <span class="menu-label">PPIC</span>
</a>
@endrole

@role('ie')
<a href="{{ route('dashboard-IE') }}" class="menu-card">
    <div class="menu-img-wrap"><img loading="lazy" src="{{ asset('dist/img/IE.png') }}" alt="IE"></div>
    <span class="menu-label">Industrial Engineering</span>
</a>
@endrole

@role('accounting')
<a href="{{ route('accounting') }}" class="menu-card">
    <div class="menu-img-wrap"><img loading="lazy" src="{{ asset('dist/img/accounting.png') }}" alt="accounting"></div>
    <span class="menu-label">Accounting</span>
</a>
@endrole

@role('ga')
<a href="{{ route('dashboard-ga') }}" class="menu-card">
    <div class="menu-img-wrap"><img loading="lazy" src="{{ asset('dist/img/general_affair.png') }}" alt="ga"></div>
    <span class="menu-label">G.A.I.S</span>
</a>
@endrole

@role('machine')
<a href="{{ route('mutasi_mesin') }}" class="menu-card">
    <div class="menu-img-wrap"><img loading="lazy" src="{{ asset('dist/img/mut_mesin.png') }}" alt="machine"></div>
    <span class="menu-label">Mutasi Mesin</span>
</a>
@endrole

@role('management')
<a href="{{ route('dashboard-mgt-report') }}" class="menu-card">
    <div class="menu-img-wrap"><img loading="lazy" src="{{ asset('dist/img/management_report.png') }}" alt="mgt report"></div>
    <span class="menu-label">Management Report</span>
</a>
@endrole

@role('asset')
<a href="{{ route('dashboard-asset') }}" class="menu-card">
    <div class="menu-img-wrap"><img loading="lazy" src="{{ asset('dist/img/asset.png') }}" alt="asset"></div>
    <span class="menu-label">Asset Management</span>
</a>
@endrole

@role('helpdesk')
<a href="{{ route('dashboard-helpdesk') }}" class="menu-card">
    <div class="menu-img-wrap"><img loading="lazy" src="{{ asset('dist/img/helpdesk.png') }}" alt="helpdesk"></div>
    <span class="menu-label">Helpdesk</span>
</a>
@endrole

@if(auth()->user()->username == 'acc')
    <a href="{{ route('stock_opname') }}" class="menu-card">
        <div class="menu-img-wrap">
            <img loading="lazy" src="{{ asset('dist/img/stock_opname.png') }}" alt="stock opname">
        </div>
        <span class="menu-label">Stock Opname</span>
    </a>
@else
    @role('warehouse')
        <a href="{{ route('stock_opname') }}" class="menu-card">
            <div class="menu-img-wrap">
                <img loading="lazy" src="{{ asset('dist/img/stock_opname.png') }}" alt="stock opname">
            </div>
            <span class="menu-label">Stock Opname</span>
        </a>
    @endrole
@endif

@role('admin')
<a href="{{ route('dashboard-report-doc') }}" class="menu-card">
    <div class="menu-img-wrap"><img loading="lazy" src="{{ asset('dist/img/doc_report.png') }}" alt="doc report"></div>
    <span class="menu-label">Document Report</span>
</a>
@endrole

@role(['export_import', 'accounting'])
    <a href="{{ route('index-report-bc') }}" class="menu-card">
        <div class="menu-img-wrap"><img loading="lazy" src="{{ asset('dist/img/doc_report.png') }}" alt="report BC"></div>
        <span class="menu-label">Report BC</span>
    </a>
@endrole

{{-- @role('superadmin')
<a href="{{ route('general-tools') }}" class="menu-card">
    <div class="menu-img-wrap"><img loading="lazy" src="{{ asset('dist/img/general_tools.png') }}" alt="tools"></div>
    <span class="menu-label">General Tools</span>
</a>
@endrole --}}

@role(['superadmin', 'marker'])
<a href="{{ route('all-tools') }}" class="menu-card">
    <div class="menu-img-wrap"><img loading="lazy" src="{{ asset('dist/img/general_tools.png') }}" alt="all tools"></div>
    <span class="menu-label">Tools</span>
</a>
@endrole

@role('superadmin')
<a href="{{ route('manage-user') }}" class="menu-card">
    <div class="menu-img-wrap"><img loading="lazy" src="{{ asset('dist/img/manage_user.png') }}" alt="manage users"></div>
    <span class="menu-label">Manage User</span>
</a>
@endrole

@role('superadmin')
<a href="{{ route('track-ws') }}" class="menu-card">
    <div class="menu-img-wrap"><img loading="lazy" src="{{ asset('dist/img/master_data.jpg') }}" alt="Worksheet"></div>
    <span class="menu-label">Worksheet</span>
</a>
@endrole

<a href="{{ route('logout') }}"
   onclick="event.preventDefault(); document.getElementById('logout-form').submit();"
   class="menu-card logout-card">
    <div class="menu-img-wrap"><img loading="lazy" src="{{ asset('dist/img/signout.png') }}" alt="logout"></div>
    <span class="menu-label">Logout</span>
</a>
