{{-- Pilihan gudang, dibuka dari kartu Warehouse di layouts.home-menu (halaman home & modal Pindah Halaman) --}}
<div class="modal fade" id="modal-pilih-gudang">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold text-sb">Pilih Warehouse</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body home-menu">
                <div class="whs-menu-grid">
                    <a href="{{ route('dashboard-warehouse') }}" class="menu-card">
                        <div class="menu-img-wrap"><img loading="lazy" src="{{ asset('dist/img/whs_fabric.png') }}" alt="fabric"></div>
                        <span class="menu-label">Fabric</span>
                    </a>
                    <a href="#" class="menu-card">
                        <div class="menu-img-wrap"><img loading="lazy" src="{{ asset('dist/img/whs_accs.png') }}" alt="accessories"></div>
                        <span class="menu-label">Accessories</span>
                    </a>
                    <a href="{{ route('dashboard-fg-stock') }}" class="menu-card">
                        <div class="menu-img-wrap"><img loading="lazy" src="{{ asset('dist/img/whs_fg_stock.png') }}" alt="fg stock"></div>
                        <span class="menu-label">FG Stock</span>
                    </a>
                    <a href="{{ route('dashboard-whs-soljer') }}" class="menu-card">
                        <div class="menu-img-wrap"><img loading="lazy" src="{{ asset('dist/img/whs-soljer.png') }}" alt="soljer"></div>
                        <span class="menu-label">Whs Soljer</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
