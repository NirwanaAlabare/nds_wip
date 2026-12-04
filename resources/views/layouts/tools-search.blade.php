{{-- Search sederhana untuk halaman tools: filter card .home-item berdasarkan teks.
     Keyword tambahan: <a class="home-item" data-keywords="kata1 kata2"> --}}
<div class="row mb-2">
    <div class="col-md-12">
        <div class="input-group">
            <span class="input-group-text"><i class="fa-solid fa-magnifying-glass"></i></span>
            <input type="search" class="form-control tools-search-input" placeholder="Cari tools..." autocomplete="off">
            @if (Route::has('all-tools'))
                <a href="{{ route('all-tools') }}" class="btn btn-outline-primary text-nowrap" title="Cari di semua tools (semua modul)"><i class="fa-solid fa-toolbox"></i> Semua Tools</a>
            @endif
        </div>
    </div>
</div>

<script>
    (function () {
        const script = document.currentScript;

        // Grid tools (.row setelah script ini) belum ter-parse saat script jalan, tunggu DOM siap
        document.addEventListener('DOMContentLoaded', function () {
        const input = script.previousElementSibling.querySelector('.tools-search-input');
        const grid = script.nextElementSibling;
        if (!input || !grid) return;

        input.addEventListener('input', function () {
            const keyword = this.value.trim().toLowerCase();
            let currentHeader = null;
            let headerHasMatch = false;

            const flushHeader = () => {
                if (currentHeader) currentHeader.style.display = headerHasMatch ? '' : 'none';
            };

            Array.from(grid.children).forEach(col => {
                const item = col.querySelector(':scope > .home-item');

                if (!item) {
                    // Judul seksi (mis. "Modify Data")
                    flushHeader();
                    currentHeader = col;
                    headerHasMatch = keyword === '';
                    return;
                }

                // Teks card + keyword tambahan dari atribut data-keywords="..."
                const haystack = (item.textContent + ' ' + (item.dataset.keywords || '')).toLowerCase();
                const match = keyword === '' || haystack.includes(keyword);
                col.style.display = match ? '' : 'none';
                if (match) headerHasMatch = true;
            });

            flushHeader();
        });

        // Dibuka dari All Tools (?tool=Judul Tool) : sorot card-nya lalu buka otomatis
        const params = new URLSearchParams(window.location.search);
        const toolTitle = (params.get('tool') || '').trim().toLowerCase();
        if (toolTitle) {
            const target = Array.from(grid.querySelectorAll('.home-item')).find(item => {
                const title = item.querySelector('h5');
                return title && title.textContent.trim().toLowerCase() === toolTitle;
            });

            // Hapus ?tool dari URL supaya refresh tidak membuka ulang
            params.delete('tool');
            window.history.replaceState(null, '', window.location.pathname + (params.toString() ? '?' + params.toString() : '') + window.location.hash);

            if (target) {
                const card = target.querySelector('.card') || target;
                target.scrollIntoView({ block: 'center', behavior: 'smooth' });
                card.style.transition = 'box-shadow .3s ease';
                card.style.boxShadow = '0 0 0 3px var(--sb-color, #082149)';
                setTimeout(() => { card.style.boxShadow = ''; }, 2500);

                // Tunggu script halaman (fungsi onclick / modal) siap
                window.addEventListener('load', () => setTimeout(() => target.click(), 300));
            }
        }
        });
    })();
</script>
