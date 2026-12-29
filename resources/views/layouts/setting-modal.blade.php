{{-- Modal Pengaturan :
     1. Tampilan Lebar (container / container-fluid), diterapkan di layouts.link
     2. Tampilan Modul : tampil/sembunyi & urutan kartu modul di halaman home & modal Pindah Halaman
     Pilihan disimpan di localStorage (per user, per browser), hanya mengatur tampilan, bukan hak akses. --}}
<style>
    /* Daftar pengaturan : klik untuk buka/tutup */
    .setting-item { border: 1.5px solid #eaecf4; border-radius: 16px; overflow: hidden; }
    .setting-item + .setting-item { margin-top: .75rem; }
    .setting-item-toggle { display: flex; align-items: center; gap: .9rem; width: 100%; padding: .9rem 1rem; border: 0; background: #fff; text-align: left; }
    .setting-item-toggle:hover, .setting-item-toggle:not(.collapsed) { background: #f0f4ff; }
    .setting-item-icon { width: 40px; line-height: 40px; border-radius: 12px; background: #e8f0fe; color: #0d6efd; text-align: center; }
    .setting-item-arrow { color: #8a94a6; transition: transform .2s; }
    .setting-item-toggle:not(.collapsed) .setting-item-arrow { transform: rotate(180deg); }

    /* Pilihan lebar halaman */
    .width-options { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: .85rem; max-width: 840px; }
    .width-option { position: relative; cursor: pointer; margin: 0; padding: .75rem; border: 2px solid #eaecf4; border-radius: 16px; text-align: center; font-weight: 400; }
    .width-option input { position: absolute; opacity: 0; }
    .width-option:has(input:checked) { border-color: #0d6efd; background: #f0f4ff; }
    .width-option:has(input:focus-visible) { outline: 3px solid rgba(13,110,253,.35); }
    .width-option .check { position: absolute; top: -.6rem; right: -.4rem; color: #0d6efd; background: #fff; border-radius: 50%; font-size: 1.25rem; line-height: 1; display: none; }
    .width-option:has(input:checked) .check { display: block; }

    /* Gambar mini halaman : navbar + isi */
    .width-preview { display: block; height: 100px; margin-bottom: .6rem; border: 1px solid #cfd6e4; border-radius: 8px; background: #e4e8f0; overflow: hidden; }
    .width-preview .bar { display: block; height: 14px; background: #082149; }
    .width-preview .page { display: flex; flex-direction: column; gap: 6px; width: 56%; height: 86px; margin: 0 auto; padding: 8px; background: #fff; }
    .width-preview .page i { display: block; height: 8px; border-radius: 3px; background: #b9cdf5; }
    .width-preview .page i:first-child { width: 45%; background: #0d6efd; }
    .width-preview.full .page { width: 96%; }
    .width-preview-pair { display: grid; grid-template-columns: 1fr 1fr; gap: 6px; }
</style>

<style>
    #settingModal .menu-card { cursor: pointer; margin-bottom: 0; animation: none; }
    #settingModal .menu-card .form-switch { position: absolute; top: .15rem; right: .15rem; margin: 0; }

    /* Pegangan untuk menggeser kartu. touch-action: none supaya di HP tidak ikut men-scroll modal */
    #settingModal .drag-handle { position: absolute; top: 0; left: 0; width: 40px; height: 40px; padding: 0; border: 0; background: none; color: #a3acbd; cursor: grab; touch-action: none; }
    #settingModal .drag-handle:hover { color: #0d6efd; }
    #settingModal .menu-card.dragging { border: 2px dashed #0d6efd; background: #f0f4ff; opacity: .75; }
    #home-menu-switches.is-dragging, #home-menu-switches.is-dragging * { cursor: grabbing !important; user-select: none; }

    /* Modul yang dimatikan : redup */
    #settingModal .menu-card.menu-off { background: #f4f5f8; box-shadow: none; }
    #settingModal .menu-card.menu-off .menu-img-wrap { filter: grayscale(1); opacity: .4; }
    #settingModal .menu-card.menu-off .menu-label { color: #aaa; }
</style>

<div class="modal" id="settingModal" tabindex="-1" aria-labelledby="settingModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header bg-sb">
                <h5 class="modal-title" id="settingModalLabel">Pengaturan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body home-menu">
                <div id="setting-list">
                    <div class="setting-item">
                        <button type="button" class="setting-item-toggle collapsed" data-bs-toggle="collapse" data-bs-target="#setting-width" aria-expanded="false" aria-controls="setting-width">
                            <i class="fas fa-arrows-alt-h setting-item-icon"></i>
                            <span class="flex-grow-1">
                                <span class="fw-bold d-block">Tampilan Lebar</span>
                                <small class="text-muted">Atur lebar isi halaman</small>
                            </span>
                            <i class="fas fa-chevron-down setting-item-arrow"></i>
                        </button>
                        <div class="collapse" id="setting-width" data-bs-parent="#setting-list">
                            <div class="p-3 border-top">
                                <small class="text-muted d-block mb-3">Berlaku untuk semua halaman. Perbedaannya terlihat di layar besar.</small>
                                <div class="width-options">
                                    <label class="width-option">
                                        <input type="radio" name="page_width" value="auto">
                                        <i class="fas fa-check-circle check"></i>
                                        <span class="width-preview-pair">
                                            <span class="width-preview"><span class="bar"></span><span class="page"><i></i><i></i><i></i><i></i></span></span>
                                            <span class="width-preview full"><span class="bar"></span><span class="page"><i></i><i></i><i></i><i></i></span></span>
                                        </span>
                                        <span class="fw-bold d-block">Otomatis</span>
                                        <small class="text-muted">Mengikuti bawaan tiap halaman</small>
                                    </label>
                                    <label class="width-option">
                                        <input type="radio" name="page_width" value="container">
                                        <i class="fas fa-check-circle check"></i>
                                        <span class="width-preview"><span class="bar"></span><span class="page"><i></i><i></i><i></i><i></i></span></span>
                                        <span class="fw-bold d-block">Standar</span>
                                        <small class="text-muted">Isi di tengah, ada jarak kiri-kanan</small>
                                    </label>
                                    <label class="width-option">
                                        <input type="radio" name="page_width" value="container-fluid">
                                        <i class="fas fa-check-circle check"></i>
                                        <span class="width-preview full"><span class="bar"></span><span class="page"><i></i><i></i><i></i><i></i></span></span>
                                        <span class="fw-bold d-block">Lebar penuh</span>
                                        <small class="text-muted">Isi memenuhi layar, cocok untuk tabel lebar</small>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="setting-item">
                        <button type="button" class="setting-item-toggle collapsed" data-bs-toggle="collapse" data-bs-target="#setting-module" aria-expanded="false" aria-controls="setting-module">
                            <i class="fas fa-th-large setting-item-icon"></i>
                            <span class="flex-grow-1">
                                <span class="fw-bold d-block">Tampilan Modul</span>
                                <small class="text-muted">Pilih dan urutkan modul yang ditampilkan</small>
                            </span>
                            <i class="fas fa-chevron-down setting-item-arrow"></i>
                        </button>
                        <div class="collapse" id="setting-module" data-bs-parent="#setting-list">
                            <div class="p-3 border-top">
                                <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                                    <small class="text-muted">
                                        Modul yang dimatikan tidak tampil di home dan Pindah Halaman.<br>
                                        Tahan dan geser ikon <i class="fas fa-grip-vertical"></i> untuk mengubah urutan.
                                    </small>
                                    <button type="button" class="btn btn-sm btn-outline-secondary text-nowrap" id="reset-menu-order">Reset urutan</button>
                                </div>
                                <div class="menu-grid" id="home-menu-switches"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
    <script>
        /* ── Modal ditutup : kembali ke daftar awal ── */
        document.getElementById('settingModal').addEventListener('hidden.bs.modal', () => {
            document.querySelectorAll('#setting-list .collapse.show').forEach(el => {
                bootstrap.Collapse.getOrCreateInstance(el, { toggle: false }).hide();
            });
        });

        /* ── Tampilan Lebar ── */
        (function () {
            const html = document.documentElement;
            const current = html.dataset.pageWidth || 'auto';

            document.querySelectorAll('#settingModal input[name="page_width"]').forEach(radio => {
                radio.checked = radio.value === current;

                radio.addEventListener('change', () => {
                    html.dataset.pageWidth = radio.value;

                    try {
                        localStorage.setItem('nds.pageWidth.{{ auth()->id() }}', radio.value);
                    } catch (e) {}

                    // Tabel & chart perlu menghitung ulang lebarnya
                    window.dispatchEvent(new Event('resize'));
                    if ($.fn.dataTable) {
                        $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
                    }
                });
            });
        })();

        /* ── Tampilan Modul ── */
        (function () {
            const STORAGE_KEY = 'nds.hiddenHomeMenu.{{ auth()->id() }}';
            const switchList = document.getElementById('home-menu-switches');

            // Isi localStorage : daftar nama modul yang disembunyikan, contoh ["Marketing","Cutting"]
            let hiddenMenu = [];
            try {
                hiddenMenu = JSON.parse(localStorage.getItem(STORAGE_KEY)) || [];
            } catch (e) {}

            function getMenuName(card) {
                return card.querySelector('.menu-label').textContent.trim();
            }

            // Sembunyikan kartu di halaman home & modal Pindah Halaman sesuai daftar
            function applyHiddenMenu() {
                document.querySelectorAll('#menu-grid .menu-card, #gotoModal .menu-card').forEach(card => {
                    card.classList.toggle('d-none', hiddenMenu.includes(getMenuName(card)));
                });
            }

            function setMenuVisible(name, visible) {
                hiddenMenu = hiddenMenu.filter(item => item !== name);
                if (!visible) hiddenMenu.push(name);

                try {
                    localStorage.setItem(STORAGE_KEY, JSON.stringify(hiddenMenu));
                } catch (e) {}

                applyHiddenMenu();
            }

            // Salin tiap kartu di modal Pindah Halaman (kecuali Logout) lalu tambahkan switch.
            // Memakai <label> supaya klik di mana saja pada kartu menggeser switch-nya.
            // Switch harus sebelum tombol geser, karena <label> mengaktifkan kontrol pertama di dalamnya.
            document.querySelectorAll('#gotoModal .menu-card:not(.logout-card)').forEach(card => {
                const name = getMenuName(card);
                const item = document.createElement('label');
                item.className = 'menu-card';
                item.innerHTML = card.innerHTML + `
                    <span class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch">
                    </span>
                    <button type="button" class="drag-handle" title="Geser untuk mengubah urutan" aria-label="Geser untuk mengubah urutan">
                        <i class="fas fa-grip-vertical"></i>
                    </button>
                `;

                const input = item.querySelector('input');
                input.checked = !hiddenMenu.includes(name);
                item.classList.toggle('menu-off', !input.checked);

                input.addEventListener('change', () => {
                    item.classList.toggle('menu-off', !input.checked);
                    setMenuVisible(name, input.checked);
                });

                switchList.appendChild(item);
            });

            applyHiddenMenu();

            /* ── Urutan modul (drag & drop) ── */
            const ORDER_KEY = 'nds.homeMenuOrder.{{ auth()->id() }}';

            function getMenuOrder() {
                return [...switchList.children].map(getMenuName);
            }

            // Susun ulang kartu di home, Pindah Halaman & Pengaturan sesuai urutan nama modul.
            // Modul baru yang belum ada di urutan ditaruh di belakang, Logout tetap paling akhir.
            function applyMenuOrder(order) {
                const position = card => {
                    const index = order.indexOf(getMenuName(card));
                    return index === -1 ? order.length : index;
                };

                document.querySelectorAll('#menu-grid, #gotoModal .menu-grid, #home-menu-switches').forEach(grid => {
                    const cards = [...grid.querySelectorAll('.menu-card:not(.logout-card)')];
                    grid.prepend(...cards.sort((a, b) => position(a) - position(b)));
                });
            }

            const defaultOrder = getMenuOrder();
            try {
                const savedOrder = JSON.parse(localStorage.getItem(ORDER_KEY));
                if (savedOrder) applyMenuOrder(savedOrder);
            } catch (e) {}

            document.getElementById('reset-menu-order').addEventListener('click', () => {
                applyMenuOrder(defaultOrder);

                try {
                    localStorage.removeItem(ORDER_KEY);
                } catch (e) {}
            });

            // Pointer event berlaku untuk mouse dan layar sentuh
            const scrollArea = switchList.closest('.modal-body');
            let draggedCard = null;

            switchList.addEventListener('pointerdown', e => {
                const handle = e.target.closest('.drag-handle');
                if (!handle || e.button !== 0) return;

                draggedCard = handle.closest('.menu-card');
                draggedCard.classList.add('dragging');
                switchList.classList.add('is-dragging');
                switchList.setPointerCapture(e.pointerId);
            });

            switchList.addEventListener('pointermove', e => {
                if (!draggedCard) return;

                // Pindahkan kartu ke posisi kartu yang sedang dilewati
                const target = document.elementFromPoint(e.clientX, e.clientY)?.closest('#home-menu-switches .menu-card');
                if (target && target !== draggedCard) {
                    const cards = [...switchList.children];
                    const moveForward = cards.indexOf(draggedCard) < cards.indexOf(target);
                    moveForward ? target.after(draggedCard) : target.before(draggedCard);
                }

                // Scroll otomatis saat mendekati tepi atas/bawah modal
                const area = scrollArea.getBoundingClientRect();
                if (e.clientY < area.top + 50) scrollArea.scrollBy(0, -15);
                if (e.clientY > area.bottom - 50) scrollArea.scrollBy(0, 15);
            });

            function stopDragging() {
                if (!draggedCard) return;

                draggedCard.classList.remove('dragging');
                switchList.classList.remove('is-dragging');
                draggedCard = null;

                const order = getMenuOrder();
                applyMenuOrder(order);

                try {
                    localStorage.setItem(ORDER_KEY, JSON.stringify(order));
                } catch (e) {}
            }

            switchList.addEventListener('pointerup', stopDragging);
            switchList.addEventListener('pointercancel', stopDragging);
        })();
    </script>
@endpush
