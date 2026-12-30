{{-- Daftar menu dan penjelasannya untuk satu grup. Isinya ada di controller Panduan tiap modul --}}
<div class="pds-layout">
    <div class="nav pds-menus" role="tablist" aria-label="Menu {{ $group['nama'] }}">
        @foreach ($group['menus'] as $menu)
            <button type="button" class="nav-link {{ $loop->first ? 'active' : '' }}" style="--pds-warna: {{ $menu['warna'] }};" id="menu-{{ $menu['id'] }}" data-bs-toggle="pill" data-bs-target="#panduan-{{ $menu['id'] }}" role="tab" aria-controls="panduan-{{ $menu['id'] }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">
                <span class="pds-icon"><i class="{{ $menu['icon'] }}"></i></span>
                <span>{{ $menu['nama'] }}</span>
            </button>
        @endforeach
    </div>

    <div class="tab-content">
        @foreach ($group['menus'] as $menu)
            <div class="tab-pane fade {{ $loop->first ? 'show active' : '' }}" id="panduan-{{ $menu['id'] }}" role="tabpanel" aria-labelledby="menu-{{ $menu['id'] }}">
                <div class="pds-card" style="--pds-warna: {{ $menu['warna'] }};">
                    <div class="pds-hero">
                        <i class="{{ $menu['icon'] }} pds-hero-hias" aria-hidden="true"></i>
                        <span class="pds-icon"><i class="{{ $menu['icon'] }}"></i></span>
                        <div>
                            <h2>{{ $menu['nama'] }}</h2>
                            <p>{{ $menu['fungsi'] }}</p>
                        </div>
                        <a href="{{ route($menu['route'], $menu['param'] ?? []) }}" class="btn pds-btn-open">Buka menu <i class="fas fa-arrow-right"></i></a>
                    </div>

                    <div class="pds-body">
                        <div class="pds-kolom">
                            <section class="pds-bagian">
                                <h3 class="pds-judul"><span class="pds-icon"><i class="fas fa-hand-pointer"></i></span> {{ isset($menu['tabel_simpan']) ? 'Cara mengisi' : 'Cara pakai' }}</h3>
                                <p>{{ $menu['simpan'] }}</p>
                                @isset($menu['tabel_simpan'])
                                    <div class="pds-tabel">
                                        Tersimpan di
                                        @foreach ($menu['tabel_simpan'] as $namaTabel)
                                            <span>{{ $namaTabel }}</span>
                                        @endforeach
                                    </div>
                                @endisset
                            </section>

                            <section class="pds-bagian">
                                <h3 class="pds-judul"><span class="pds-icon"><i class="fas fa-database"></i></span> Datanya diambil dari mana?</h3>
                                @foreach ($menu['sumber'] as [$data, $asal, $tabel])
                                    <div class="pds-sumber-item">
                                        <h4>{{ $data }}</h4>
                                        <div>
                                            <p>{{ $asal }}</p>
                                            <div class="pds-tabel">
                                                @foreach ($tabel as $namaTabel)
                                                    <span>{{ $namaTabel }}</span>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </section>
                        </div>

                        <div class="pds-kolom">
                            @isset($menu['hitung'])
                                <section class="pds-bagian">
                                    <h3 class="pds-judul"><span class="pds-icon"><i class="fas fa-calculator"></i></span> Cara hitung</h3>
                                    <ul class="pds-list">
                                        @foreach ($menu['hitung'] as $hitung)
                                            <li>{{ $hitung }}</li>
                                        @endforeach
                                    </ul>
                                </section>
                            @endisset
                            @isset($menu['dipakai'])
                                <section class="pds-bagian">
                                    <h3 class="pds-judul"><span class="pds-icon"><i class="fas fa-share-nodes"></i></span> Dipakai di</h3>
                                    <p>{{ $menu['dipakai'] }}</p>
                                </section>
                            @endisset
                            <section class="pds-bagian pds-catatan">
                                <h3 class="pds-judul"><span class="pds-icon"><i class="fas fa-lightbulb"></i></span> Perlu diperhatikan</h3>
                                <ul class="pds-list">
                                    @foreach ($menu['catatan'] as $catatan)
                                        <li>{{ $catatan }}</li>
                                    @endforeach
                                </ul>
                            </section>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>
