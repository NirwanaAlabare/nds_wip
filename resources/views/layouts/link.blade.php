<!-- Bootstrap -->
<link rel="stylesheet" href="{{ asset('plugins/bootstrap/css/bootstrap.min.css') }}">
<!-- jQuery UI -->
<link rel="stylesheet" href="{{ asset('plugins/jquery-ui/jquery-ui.min.css') }}">
<link rel="stylesheet" href="{{ asset('plugins/jquery-ui/jquery-ui-timepicker-addon.css') }}">
<!-- Font Awesome -->
<link rel="stylesheet" href="{{ asset('plugins/fontawesome-free/css/all.min.css') }}">
<link rel="stylesheet" href="{{ asset('plugins/fontawesome-free-6.4.2/css/all.min.css') }}">
<!-- Theme Style -->
<link rel="stylesheet" href="{{ asset('dist/css/adminlte.min.css') }}">
<!-- Izi Toast CSS -->
<link rel="stylesheet" href="{{ asset('plugins/izitoast/dist/css/iziToast.min.css') }}">
<!-- Sweet Alert CSS -->
<link rel="stylesheet" href="{{ asset('plugins/sweetalert/dist/sweetalert2.min.css') }}">
<!-- Custom Style -->
<link rel="stylesheet" href="{{ asset('dist/css/style.css') }}">
<!-- Livewire Styles -->
@livewireStyles
<style>
    .drop-zone {
        border: 2px dashed #7a7a7a;
        border-radius: 16px;
        padding: 20px;
        background-color: #ffffff;
        transition: all 0.2s ease-in-out;
    }

    .drop-zone.drag-over {
        background-color: #f0f4ff;
        border-color: #0d6efd;
    }

    .navbar-nav .dropdown-menu {
        max-height: 80vh !important;
        overflow-y: auto !important;
    }

    /*
        Default semua modal = scrollable (setara .modal-dialog-scrollable Bootstrap 5.3) :
        tinggi modal terkunci ke layar, header & footer tetap, hanya .modal-body yang di-scroll.
        Pengecualian : tambahkan class .modal-dialog-unscrollable pada .modal-dialog.
        Modal fullscreen tidak disentuh (bawaan Bootstrap sudah scroll di body).
    */
    .modal-dialog:not(.modal-dialog-unscrollable):not([class*="modal-fullscreen"]) {
        height: calc(100% - var(--bs-modal-margin) * 2);
    }

    /*
        overflow-y: auto (bukan hidden) sebagai cadangan untuk konten dinamis : kalau .modal-body
        dibungkus elemen lain (hasil render ajax / wrapper div) sehingga tidak bisa menyusut,
        isi modal tetap bisa di-scroll dari .modal-content, bukan terpotong.
    */
    .modal-dialog:not(.modal-dialog-unscrollable):not([class*="modal-fullscreen"]) .modal-content {
        max-height: 100%;
        overflow-y: auto;
    }

    .modal-dialog:not(.modal-dialog-unscrollable):not([class*="modal-fullscreen"]) .modal-body {
        overflow-y: auto;
        min-height: 0;
    }

    /*
        Form yang membungkus .modal-content tidak ikut jadi kotak layout, supaya tinggi tetap terkunci.
        Form yang dirinya sendiri .modal-content (<form class="modal-content">) dikecualikan,
        kalau tidak latar/border-nya hilang dan header-body-footer berjejer ke samping.
    */
    .modal-dialog:not(.modal-dialog-unscrollable):not([class*="modal-fullscreen"]) > form:not(.modal-content) {
        display: contents;
    }

    @media (max-width: 767.98px) {
        /* 1. Izinkan kontainer navbar di HP agar memiliki scroll jika menu melebihi layar */
        .navbar-collapse {
            max-height: 75vh !important;
            overflow-y: auto !important;
        }

        /* 2. Ubah dropdown dari posisi melayang (absolute) menjadi menyatu (static) */
        .navbar-nav .dropdown-menu {
            position: static !important;
            float: none !important;
            box-shadow: none !important;
            border: none !important;
            background-color: transparent !important;
            transform: none !important; /* Mencegah style bawaan Bootstrap Popper.js */
        }
    }
</style>

{{-- Setting "Tampilan Lebar" (layouts.setting-modal) : diterapkan di <head> supaya navbar & isi
     halaman langsung tampil dengan lebar yang benar.
     Isi localStorage : auto (ikut $containerFluid tiap halaman) / container / container-fluid.
     Selain auto, pilihan user menimpa $containerFluid. --}}
<style>
    /* Lebar penuh : halaman .container dilebarkan */
    html[data-page-width="container-fluid"] .main-header > .container,
    html[data-page-width="container-fluid"] .content-wrapper > .content > .container,
    html[data-page-width="container-fluid"] .content-wrapper > .content-header > .container,
    html[data-page-width="container-fluid"] .home-content,
    html[data-page-width="container-fluid"] .hero-inner { max-width: 100%; }

    /* Standar : halaman .container-fluid dipersempit */
    html[data-page-width="container"] .main-header > .container-fluid,
    html[data-page-width="container"] .content-wrapper > .content > .container-fluid { max-width: 1140px; }
</style>
<script>
    try {
        document.documentElement.dataset.pageWidth = localStorage.getItem('nds.pageWidth.{{ auth()->id() }}') || 'auto';
    } catch (e) {}
</script>

@yield('custom-link')
