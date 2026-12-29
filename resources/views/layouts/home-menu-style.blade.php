{{-- Style kartu menu modul, dipakai di halaman home & modal pengaturan (layouts.offcanvas).
     Di-scope ke .home-menu karena class .menu-card juga dipakai halaman lain (mis. dashboard-wip). --}}
<style>
    /* ── Grid ── */
    .home-menu .menu-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(145px, 1fr));
        gap: .85rem;
    }

    /* ── Card ── */
    .home-menu .menu-card {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: .65rem;
        padding: 1.75rem .75rem 1.4rem;
        background: #fff;
        border-radius: 20px;
        text-decoration: none;
        border: 1.5px solid #eaecf4;
        box-shadow: 0 2px 10px rgba(0,0,0,.06);
        transition: transform .22s cubic-bezier(.34,1.56,.64,1),
                    box-shadow .22s ease,
                    border-color .22s ease;
        position: relative;
        overflow: hidden;
        animation: cardIn .4s ease both;
    }

    .home-menu .menu-card.filtered-out { display: none !important; }

    /* shimmer line top */
    .home-menu .menu-card::before {
        content: '';
        position: absolute;
        top: 0; left: 0; right: 0;
        height: 3px;
        background: linear-gradient(90deg, var(--sb-color, #3a7bd5), #7cb0ff);
        transform: scaleX(0);
        transform-origin: left;
        transition: transform .3s ease;
    }

    .home-menu .menu-card:hover {
        transform: translateY(-6px) scale(1.01);
        box-shadow: 0 16px 36px rgba(58,123,213,.14);
        border-color: rgba(58,123,213,.2);
    }
    .home-menu .menu-card:hover::before { transform: scaleX(1); }

    .home-menu .menu-card:active {
        transform: translateY(-2px) scale(.97) !important;
        transition-duration: .08s !important;
    }

    /* ── Image wrap ── */
    .home-menu .menu-img-wrap {
        width: 90px; height: 90px;
        border-radius: 18px;
        background: linear-gradient(135deg, #f0f4ff 0%, #e8f0fe 100%);
        display: flex; align-items: center; justify-content: center;
        transition: background .25s ease, transform .25s cubic-bezier(.34,1.56,.64,1);
        flex-shrink: 0;
    }

    .home-menu .menu-card:hover .menu-img-wrap {
        background: linear-gradient(135deg, #dce8ff 0%, #c8daff 100%);
        transform: scale(1.1) rotate(-2deg);
    }

    .home-menu .menu-img-wrap img {
        width: 84px; height: 84px;
        object-fit: contain;
        transition: filter .25s ease;
    }

    /* ── Label ── */
    .home-menu .menu-label {
        font-size: .72rem;
        font-weight: 700;
        letter-spacing: .04em;
        text-transform: uppercase;
        color: #555;
        text-align: center;
        line-height: 1.35;
        transition: color .2s;
    }
    .home-menu .menu-card:hover .menu-label { color: var(--sb-color, #3a7bd5); }

    /* Logout variant */
    .home-menu .menu-card.logout-card .menu-img-wrap {
        background: linear-gradient(135deg, #fff0f1 0%, #ffe4e6 100%);
    }
    .home-menu .menu-card.logout-card:hover {
        box-shadow: 0 16px 36px rgba(220,53,69,.14);
        border-color: rgba(220,53,69,.2);
    }
    .home-menu .menu-card.logout-card::before { background: linear-gradient(90deg, #dc3545, #ff7b86); }
    .home-menu .menu-card.logout-card:hover .menu-label { color: #dc3545; }
    .home-menu .menu-card.logout-card .ripple { background: rgba(220,53,69,.12); }

    /* ── Ripple ── */
    .home-menu .ripple {
        position: absolute; border-radius: 50%;
        background: rgba(58,123,213,.13);
        transform: scale(0);
        animation: rippleAnim .6s ease-out forwards;
        pointer-events: none;
    }

    /* ── Warehouse Modal ── */
    #modal-pilih-gudang .modal-content {
        border: none; border-radius: 22px;
        box-shadow: 0 24px 64px rgba(0,0,0,.16);
    }
    #modal-pilih-gudang .modal-header { border-bottom: none; padding-bottom: 0; }
    .home-menu .whs-menu-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: .85rem; padding: .5rem 0;
    }

    @keyframes cardIn {
        from { opacity: 0; transform: translateY(22px) scale(.96); }
        to   { opacity: 1; transform: translateY(0) scale(1); }
    }
    @keyframes rippleAnim { to { transform: scale(5); opacity: 0; } }

    @media (max-width: 576px) {
        .home-menu .menu-grid { grid-template-columns: repeat(3, 1fr); gap: .75rem; }
        .home-menu .menu-card { padding: 1.2rem .5rem 1rem; }
        .home-menu .menu-img-wrap { width: 72px; height: 72px; border-radius: 14px; }
        .home-menu .menu-img-wrap img { width: 68px; height: 68px; }
        .home-menu .whs-menu-grid { grid-template-columns: repeat(2, 1fr); }
    }
</style>
