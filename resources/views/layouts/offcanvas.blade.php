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
        <div class="mt-3">
            <a class="btn btn-no w-100 rounded-0" href="{{ route('logout') }}" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                <i class="fa-solid fa-arrow-right-from-bracket"></i>
                Logout
            </a>

            <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none" onsubmit="logout(this, event)">
                @csrf
            </form>
        </div>
    </div>
    @if (Auth::user()->username == "nirwana_it")
        <div class="border-top p-3 d-flex justify-content-end gap-2 bg-body">
            <a class="text-decoration-underline" target="_blank" href="http://10.10.5.62:8000/nds-docs/docs/category/memulai">docs</a>
        </div>
    @endif
</div>
