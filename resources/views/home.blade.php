@extends('layouts.index', ['navbar' => false, 'footer' => false])

@section('custom-link')
<style>
    body { background: #f0f4fc; margin: 0; }

    /* Hero / Topbar - dynamic background */
    .home-hero {
        background: var(--hero-gradient, linear-gradient(135deg, var(--sb-color, #3a7bd5) 0%, #5b9cf6 100%));
        padding: .8rem 1rem 2.2rem;
        position: sticky;
        top: 0;
        z-index: 10;
        overflow: hidden;
        border-radius: 0 0 26px 26px;
        transition: background .8s ease;
    }

    /* decorative blobs */
    .home-hero::before {
        content: '';
        position: absolute;
        width: 260px; height: 260px;
        border-radius: 50%;
        background: rgba(255,255,255,.07);
        top: -60px; right: -40px;
    }
    .home-hero::after {
        content: '';
        position: absolute;
        width: 150px; height: 150px;
        border-radius: 50%;
        background: rgba(255,255,255,.05);
        bottom: 10px; left: 5%;
    }

    .hero-inner {
        max-width: 1140px;
        margin: 0 auto;
        display: flex;
        align-items: center;
        justify-content: space-between;
        position: relative;
        z-index: 2;
        flex-wrap: wrap;
        gap: .75rem;
    }

    /* left: avatar + greeting */
    .hero-left { display: flex; align-items: center; gap: .65rem; }

    .home-avatar {
        width: 40px; height: 40px;
        border-radius: 50%;
        background: rgba(255,255,255,.22);
        backdrop-filter: blur(6px);
        border: 2px solid rgba(255,255,255,.35);
        color: #fff;
        font-weight: 700;
        font-size: 1rem;
        display: flex; align-items: center; justify-content: center;
        flex-shrink: 0;
    }

    .hero-greeting .sub {
        font-size: .65rem;
        color: rgba(255,255,255,.72);
        letter-spacing: .05em;
        text-transform: uppercase;
        display: block;
    }
    .hero-greeting .name {
        font-size: 1rem;
        font-weight: 700;
        color: #fff;
        line-height: 1.15;
    }

    /* center: logo */
    .hero-logo {
        position: absolute;
        left: 50%; transform: translateX(-50%);
        height: 42px; width: auto;
        object-fit: contain;
        filter: brightness(0) invert(1);
        opacity: .92;
        pointer-events: none;
    }

    /* right: date/time pill */
    .hero-time {
        position: relative;
        z-index: 3;
        background: rgba(255,255,255,.16);
        backdrop-filter: blur(8px);
        border: 1px solid rgba(255,255,255,.28);
        border-radius: 26px;
        padding: .35rem .9rem;
        font-size: .72rem;
        color: rgba(255,255,255,.9);
        white-space: nowrap;
    }
    .hero-time .clock {
        font-weight: 700;
        color: #fff;
        margin-left: .3rem;
    }

    .hero-right {
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        gap: .5rem;
        position: relative;
        z-index: 2;
    }

    /* ══════════════════════════════════════
       MAIN CONTENT (overlaps hero)
    ══════════════════════════════════════ */
    .home-content {
        max-width: 1140px;
        margin: 0 auto;
        padding: 1rem 1rem 2.25rem;
        position: relative;
        z-index: 2;
    }

    /* ── Search bar ── */
    .search-wrap {
        position: sticky;
        top: 0;
        z-index: 9;
        margin-bottom: 1rem;
        /* background: #f0f4fc; */
        padding-top: .5rem;
        padding-bottom: .5rem;
        /* box-shadow: 0 8px 20px rgba(15,23,42,.06); */
    }

    .search-wrap .search-icon {
        position: absolute;
        left: 1.1rem; top: 50%;
        transform: translateY(-50%);
        color: #aaa; font-size: .9rem;
        pointer-events: none;
        transition: color .2s;
    }

    #menu-search {
        width: 100%;
        padding: .85rem 1rem .85rem 2.8rem;
        border: 2px solid transparent;
        border-radius: 16px;
        background: #fff;
        font-size: .88rem;
        color: #333;
        box-shadow: 0 4px 20px rgba(0,0,0,.1);
        transition: border-color .2s, box-shadow .2s;
        outline: none;
    }

    #menu-search:focus {
        border-color: var(--sb-color, #3a7bd5);
        box-shadow: 0 4px 20px rgba(58,123,213,.18);
    }

    #menu-search:focus ~ .search-icon { color: var(--sb-color, #3a7bd5); }

    .search-clear {
        position: absolute;
        right: 1rem; top: 50%;
        transform: translateY(-50%);
        background: #e8eaf0;
        border: none; border-radius: 50%;
        width: 24px; height: 24px;
        font-size: .65rem; color: #666;
        display: none; align-items: center; justify-content: center;
        cursor: pointer;
        transition: background .2s;
    }
    .search-clear:hover { background: #d0d3dc; }
    .search-clear.visible { display: flex; }

    .search-empty {
        display: none;
        text-align: center;
        padding: 3rem 0;
        color: #aaa; font-size: .9rem;
    }
    .search-empty i { font-size: 2.5rem; margin-bottom: .75rem; display: block; }

    /* ── Keyframes ── */
    @keyframes fadeUp {
        from { opacity: 0; transform: translateY(10px); }
        to   { opacity: 1; transform: translateY(0); }
    }

    .hero-left   { animation: fadeUp .4s ease both; }
    .hero-time   { animation: fadeUp .4s .1s ease both; }

    /* ── Responsive ── */
    @media (max-width: 768px) {
        .hero-logo { display: none; }
    }
    @media (max-width: 576px) {
        .home-hero { padding: 1.2rem 1rem 4.5rem; border-radius: 0 0 20px 20px; }
        .hero-time { display: none; }
    }
</style>
@endsection

@section('content')

{{-- Hero / Topbar --}}
<div class="home-hero">
    <div class="hero-inner">
        <a data-bs-toggle="offcanvas" href="#user-offcanvas" role="button" aria-controls="user-offcanvas">
            <div class="hero-left">
                <!-- USER OFFCANVAS -->
                <div class="home-avatar">
                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                </div>
                <div class="hero-greeting">
                    <span class="sub" id="home-greeting-sub">Selamat datang,</span>
                    <span class="name">{{ strtoupper(auth()->user()->name) }}</span>
                </div>
            </div>
        </a>

        <img src="{{ asset('dist/img/logo-icon.png') }}" alt="Logo" class="hero-logo"
             onerror="this.style.display='none'">

        <div class="hero-right">
            <div class="hero-time">
                <span id="home-date-text"></span>
                <span class="clock" id="home-clock"></span>
            </div>
        </div>
    </div>
</div>

{{-- Main content --}}
<div class="home-content home-menu">

    {{-- Search --}}
    <div class="search-wrap">
        <i class="fas fa-search search-icon"></i>
        <input type="text" id="menu-search" placeholder="Cari modul..." autocomplete="off">
        <button class="search-clear" id="search-clear"><i class="fas fa-times"></i></button>
    </div>

    <div class="search-empty" id="search-empty">
        <i class="fas fa-search-minus"></i>
        Modul "<span id="search-keyword"></span>" tidak ditemukan.
    </div>

    {{-- Menu Grid --}}
    <div class="menu-grid" id="menu-grid">

        @include('layouts.home-menu')
    </div>
</div>
@endsection

@section('custom-script')
<script>
    /* ── Clock ── */
    const _days   = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
    const _months = ['Januari','Februari','Maret','April','Mei','Juni','Juli',
                     'Agustus','September','Oktober','November','Desember'];

    function pad(n) { return String(n).padStart(2, '0'); }

    function updateClock() {
        const now = new Date();
        document.getElementById('home-date-text').textContent =
            _days[now.getDay()] + ', ' + now.getDate() + ' ' + _months[now.getMonth()] + ' ' + now.getFullYear();
        document.getElementById('home-clock').textContent =
            pad(now.getHours()) + ':' + pad(now.getMinutes()) + ':' + pad(now.getSeconds());
    }
    updateClock();
    setInterval(updateClock, 1000);

    /* ── Greeting ── */
    const _h = new Date().getHours();
    document.getElementById('home-greeting-sub').textContent =
        _h < 11 ? 'Selamat pagi,' : _h < 15 ? 'Selamat siang,' : _h < 18 ? 'Selamat sore,' : 'Selamat malam,';

    /* ── Staggered entrance ── */
    document.querySelectorAll('#menu-grid .menu-card').forEach((c, i) => {
        c.style.animationDelay = (i * 0.04) + 's';
    });

    /* ── Ripple ── */
    document.querySelectorAll('.menu-card').forEach(card => {
        card.addEventListener('mousedown', e => {
            const r    = card.getBoundingClientRect();
            const size = Math.max(r.width, r.height);
            const el   = document.createElement('span');
            el.className = 'ripple';
            el.style.cssText = `width:${size}px;height:${size}px;left:${e.clientX-r.left-size/2}px;top:${e.clientY-r.top-size/2}px`;
            card.appendChild(el);
            el.addEventListener('animationend', () => el.remove());
        });
    });

    /* ── Search ── */
    const inp   = document.getElementById('menu-search');
    const clr   = document.getElementById('search-clear');
    const empty = document.getElementById('search-empty');
    const kw    = document.getElementById('search-keyword');
    const cards = document.querySelectorAll('#menu-grid .menu-card');
    const hero  = document.querySelector('.home-hero');
    const searchWrap = document.querySelector('.search-wrap');

    function updateSearchStickyTop() {
        if (!hero || !searchWrap) return;
        searchWrap.style.top = `${Math.ceil(hero.getBoundingClientRect().height)}px`;
    }
    updateSearchStickyTop();
    window.addEventListener('resize', updateSearchStickyTop);

    function filterMenu(q) {
        q = q.trim().toLowerCase();
        let vis = 0;
        cards.forEach(c => {
            const match = !q || (c.querySelector('.menu-label')?.textContent.toLowerCase().includes(q));
            c.classList.toggle('filtered-out', !match);
            if (match && !c.classList.contains('d-none')) vis++; // d-none = disembunyikan lewat Pengaturan
        });
        clr.classList.toggle('visible', q.length > 0);
        empty.style.display = (!vis && q) ? 'block' : 'none';
        kw.textContent = q;
    }

    let currentActualState = null;

    function applyHeroVisual(state) {
        const heroEl = document.querySelector('.home-hero');
        let gradient;
        if (state === 'morning') {
            gradient = 'linear-gradient(135deg, #ff6b6b 0%, #ffa500 50%, #87ceeb 100%)';
        } else if (state === 'day') {
            gradient = 'linear-gradient(135deg, #2196F3 0%, #00b4db 100%)';
        } else if (state === 'afternoon') {
            gradient = 'linear-gradient(135deg, #ff7043 0%, #d946a6 100%)';
        } else {
            gradient = 'linear-gradient(135deg, #1a237e 0%, #283593 100%)';
        }
        document.documentElement.style.setProperty('--hero-gradient', gradient);
        if (heroEl) {
            heroEl.classList.remove('morning', 'day', 'afternoon', 'night');
            heroEl.classList.add(state);
        }
    }

    function getStateForHour(hour) {
        if (hour >= 5 && hour < 10) return 'morning';
        if (hour >= 10 && hour < 12) return 'day';
        if (hour >= 12 && hour < 15) return 'afternoon';
        return 'night';
    }

    inp.addEventListener('input', () => filterMenu(inp.value));
    clr.addEventListener('click', () => { inp.value = ''; filterMenu(''); inp.focus(); });
    document.addEventListener('keydown', e => {
        if (e.key === '/' && !e.target.matches('input, textarea, select')) { e.preventDefault(); inp.focus(); }
        if (e.key === 'Escape') { inp.value = ''; filterMenu(''); inp.blur(); }
    });

    /* ── Dynamic background by time ── */
    function setHeroGradient() {
        const hour = new Date().getHours();
        const state = getStateForHour(hour);
        currentActualState = state;
        applyHeroVisual(state);
    }
    setHeroGradient();
    setInterval(setHeroGradient, 60000); // update setiap 1 menit
</script>
@endsection
