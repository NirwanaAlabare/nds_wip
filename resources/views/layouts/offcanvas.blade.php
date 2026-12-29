<div class="offcanvas offcanvas-end" tabindex="-1" id="user-offcanvas" data-bs-scroll="true">
    <div class="offcanvas-header">
        <h5 class="offcanvas-title text-sb fw-bold" id="offcanvasExampleLabel">
            <i class="fa-solid fa-circle-user mt-1"></i>
            {{ strtoupper((auth() && auth()->user() ? auth()->user()->name : null)) }}
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body">
        <div>
            <div class="card bg-light">
                <div class="card-body">
                    <form action="{{ route('update-user', ["id" => (auth() && auth()->user() ? auth()->user()->id : null)]) }}" method="post" onsubmit="submitForm(this, event);">
                        @csrf
                        <input type="hidden" name="_method" value="PUT">

                        <div class="mb-3">
                            <label><small>Name</small></label>
                            <input type="text" class="form-control form-control-sm" name="name" value="{{ (auth() && auth()->user() ? auth()->user()->name : null) }}" readonly>
                        </div>
                        <div class="mb-3">
                            <label><small>Username</small></label>
                            <input type="text" class="form-control form-control-sm" name="username" value="{{ (auth() && auth()->user() ? auth()->user()->username : null) }}" readonly>
                        </div>
                        @if ((auth() && auth()->user() ? auth()->user()->type : null) == 'admin')
                            <div class="mb-3 d-none">
                                <label><small>Unlock Token</small></label>
                                <div class="input-group input-group-sm">
                                    <input type="text" class="form-control" name="unlock_token" id="unlock_token" value="{{ (auth() && auth()->user() ? auth()->user()->unlock_token : null) }}" readonly>
                                    <button type="button" class="btn btn-sb" onclick="generateToken('{{ (auth() && auth()->user() ? auth()->user()->id : null) }}', '{{ route('generate-unlock-token') }}')">Generate</button>
                                </div>
                            </div>
                        @endif
                        <div>
                            <label><small>New Password</small></label>
                            <input type="password" class="form-control form-control-sm" name="password">
                        </div>
                        <button class="btn btn-sm btn-sb mt-3" type="submit">Update</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="card bg-light mt-3 mb-0">
            <div class="card-body py-2">
                <div class="form-check form-switch ms-3 mb-0">
                    <input class="form-check-input" type="checkbox" role="switch" id="dt-mobile-cards-switch">
                    <label class="form-check-label" for="dt-mobile-cards-switch">
                        <small class="fw-semibold">Tabel mode kartu di Mobile/HP</small>
                    </label>
                </div>
                <small class="text-muted d-block mt-1" style="font-size: 11.5px;">
                    Di layar kecil, tiap baris tabel tampil sebagai kartu yang bisa dibuka-tutup.
                </small>
            </div>
        </div>
        <div class="card bg-light mt-3 mb-0">
            <a href="#" class="setting-button" data-bs-toggle="modal" data-bs-target="#settingModal">
                <div class="card-body py-2">
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">
                            <small>Pengaturan</small>
                        </span>
                        <span class="text-muted">
                            <small><i class="fa fa-cog"></i></small>
                        </span>
                    </div>
                </div>
            </a>
        </div>
        <div class="card bg-light mt-3 mb-0">
            <a href="#" class="setting-button" data-bs-toggle="modal" data-bs-target="#gotoModal">
                <div class="card-body py-2">
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">
                            <small>Pindah Halaman</small>
                        </span>
                        <span class="text-muted">
                            <small><i class="fa fa-globe"></i></small>
                        </span>
                    </div>
                </div>
            </a>
        </div>
        <div class="mt-3">
            <a class="btn btn-no w-100" href="{{ route('logout') }}" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                <i class="fa-solid fa-arrow-right-from-bracket"></i>
                Logout
            </a>

            <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none" onsubmit="logout(this, event)">
                @csrf
            </form>
        </div>
    </div>
    @if (Auth::user()->username == "nirwana_it")
        <div class="border-top p-3 d-flex justify-content-start gap-2 bg-body">
            <small><a class="text-muted" target="_blank" href="http://10.10.5.62:8000/nds-docs/docs/category/memulai"><i class="fa fa-book"></i> docs</a></small>
        </div>
    @endif
</div>

@include('layouts.home-menu-style')

{{-- Pindah Halaman Modal --}}
<div class="modal" id="gotoModal" tabindex="-1" aria-labelledby="gotoModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header bg-sb">
                <h5 class="modal-title" id="gotoModalLabel">Pindah Halaman</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body home-menu">
                <input type="search" class="form-control mb-3" id="setting-menu-search" placeholder="Cari modul..." aria-label="Cari modul" autocomplete="off">
                <div class="text-center text-muted py-5 d-none" id="setting-menu-empty">Modul tidak ditemukan.</div>
                <div class="menu-grid" id="setting-menu-grid">
                    @include('layouts.home-menu')
                </div>
            </div>
        </div>
    </div>
</div>

@include('layouts.setting-modal')

{{-- Warehouse Modal --}}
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

@push('scripts')
    <script>
        (function () {
            const gotoModal = document.getElementById('gotoModal');
            const search = document.getElementById('setting-menu-search');
            const empty = document.getElementById('setting-menu-empty');
            const cards = document.querySelectorAll('#setting-menu-grid .menu-card');

            function filterSettingMenu() {
                const keyword = search.value.trim().toLowerCase();
                let visible = 0;

                cards.forEach(card => {
                    const match = card.querySelector('.menu-label').textContent.toLowerCase().includes(keyword);
                    card.classList.toggle('filtered-out', !match);
                    if (match && !card.classList.contains('d-none')) visible++; // d-none = disembunyikan lewat Pengaturan
                });

                empty.classList.toggle('d-none', visible > 0);
            }

            search.addEventListener('input', filterSettingMenu);

            // Reset pencarian setiap modal dibuka
            gotoModal.addEventListener('show.bs.modal', () => {
                search.value = '';
                filterSettingMenu();
            });
        })();
    </script>
@endpush
