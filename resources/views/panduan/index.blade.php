@extends('layouts.index')

@section('custom-link')
    {{-- Gaya mengikuti dashboard Performa Line (wip.dashboard-performa-line) --}}
    <style>
        .pds {
            --pds-ink: #14213d;
            --pds-mute: #56657d;
            --pds-shadow: 0 1px 3px #1e3a6b14, 0 4px 14px #1e3a6b0d;
            color: var(--pds-ink);
            font-size: 14px;
            line-height: 1.5;
            padding-bottom: 24px;
        }

        .pds h1,
        .pds h2,
        .pds h3,
        .pds p {
            margin: 0;
        }

        /* ===== Header ===== */
        .pds-header {
            position: relative;
            z-index: 5;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 12px;
            padding: 18px 20px;
            border-radius: 12px;
            color: #fff;
            background:
                radial-gradient(circle 85px at calc(100% - 185px) 99px, #ffffff12 99%, transparent),
                radial-gradient(circle 105px at calc(100% - 55px) -5px, #ffffff12 99%, transparent),
                linear-gradient(100deg, #0f1f3d 0%, #1a3a94 32%, #1d4ed8 56%, #1577b4 78%, #16a39a 100%);
            box-shadow: 0 6px 18px #1d4ed830;
        }

        .pds-header h1 {
            font-size: 21px;
            font-weight: 800;
            line-height: 1.25;
        }

        .pds-header p {
            font-size: 12.5px;
            color: #dbe6fb;
        }

        .pds-kembali {
            display: inline-block;
            margin-bottom: 4px;
            color: #dbe6fb;
            font-size: 12.5px;
        }

        .pds-kembali:hover {
            color: #fff;
        }

        .pds-btn-pdf {
            padding: 6px 16px;
            border: 1px solid #f2959f;
            border-radius: 8px;
            background: #cf2849;
            color: #fff;
            font-size: 13.5px;
            font-weight: 600;
        }

        .pds-btn-pdf[aria-disabled="true"] {
            opacity: .8;
            cursor: progress;
        }

        .pds-btn-pdf:hover {
            background: #b01f3c;
            color: #fff;
        }

        /* ===== Pencarian menu ===== */
        .pds-aksi {
            display: flex;
            flex: 0 1 430px;
            align-items: center;
            gap: 10px;
        }

        .pds-aksi .pds-btn-pdf {
            flex: none;
        }

        .pds-cari {
            position: relative;
            flex: 1 1 auto;
            min-width: 0;
        }

        .pds-cari > i {
            position: absolute;
            left: 13px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 13px;
            pointer-events: none;
        }

        .pds-cari input {
            width: 100%;
            height: 35px;
            padding: 0 12px 0 36px;
            border: 1px solid #ffffff59;
            border-radius: 8px;
            background: #ffffff26;
            color: #fff;
            font-size: 13.5px;
        }

        .pds-cari input::placeholder {
            color: #e6eeff;
            opacity: 1;
        }

        .pds-cari input:focus {
            border-color: #fff;
            background: #ffffff33;
            outline: 2px solid #ffffff66;
        }

        .pds-hasil {
            position: absolute;
            top: calc(100% + 6px);
            left: 0;
            right: 0;
            max-height: 340px;
            overflow-y: auto;
            padding: 6px;
            border-radius: 12px;
            background: #fff;
            color: var(--pds-ink);
            box-shadow: 0 10px 30px #0f1f3d40;
        }

        .pds-hasil-item {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 7px 9px;
            border-radius: 9px;
            font-size: 14px;
            font-weight: 600;
            line-height: 1.3;
            cursor: pointer;
        }

        .pds-hasil-item[aria-selected="true"] {
            background: color-mix(in srgb, var(--pds-warna) 12%, #fff);
        }

        .pds-hasil-item small {
            display: block;
            color: var(--pds-mute);
            font-size: 12px;
            font-weight: 400;
        }

        .pds-hasil-kosong {
            padding: 10px;
            color: var(--pds-mute);
            font-size: 13.5px;
        }

        /* ===== Pilihan grup (Master, Output, ...) di dalam header ===== */
        .pds-tabs {
            flex: 0 0 100%;
            flex-wrap: nowrap;
            gap: 6px;
            overflow-x: auto;
            scrollbar-width: none;
        }

        .pds-tabs::-webkit-scrollbar {
            display: none;
        }

        .pds-tabs .nav-link {
            display: flex;
            flex: none;
            align-items: center;
            gap: 9px;
            padding: 8px 12px 8px 18px;
            border: 0;
            border-radius: 10px;
            background: #ffffff1f;
            color: #fff;
            font-size: 14.5px;
            font-weight: 600;
            transition: background .15s;
        }

        .pds-tabs .nav-link:hover {
            background: #ffffff38;
        }

        .pds-tabs .nav-link:focus-visible {
            outline: 2px solid #fff;
            outline-offset: -2px;
        }

        .pds-tabs .nav-link span {
            min-width: 24px;
            padding: 1px 7px;
            border-radius: 999px;
            background: #ffffff2e;
            font-size: 12px;
            text-align: center;
        }

        .pds-tabs .nav-link.active {
            background: #fff;
            color: #1a3a94;
        }

        .pds-tabs .nav-link.active span {
            background: #e3ebff;
        }

        /* ===== Tata letak: daftar menu di kiri, isi di kanan ===== */
        .pds-layout {
            display: grid;
            grid-template-columns: 250px minmax(0, 1fr);
            align-items: start;
            gap: 12px;
        }

        /* Daftar panjang digulir sendiri, supaya isi panduan tetap terlihat */
        .pds-menus {
            position: sticky;
            top: 12px;
            display: flex;
            flex-direction: column;
            flex-wrap: nowrap;
            max-height: max(420px, calc(100vh - 240px));
            overflow-y: auto;
            scrollbar-width: thin;
            gap: 4px;
            padding: 8px;
            border-radius: 14px;
            background: #fff;
            box-shadow: var(--pds-shadow);
        }

        .pds-menus .nav-link {
            display: flex;
            align-items: center;
            gap: 11px;
            width: 100%;
            padding: 9px 10px;
            border: 0;
            border-radius: 10px;
            background: none;
            color: var(--pds-ink);
            font-size: 14px;
            font-weight: 600;
            line-height: 1.3;
            text-align: left;
            transition: background .15s;
        }

        .pds-menus .nav-link:hover {
            background: color-mix(in srgb, var(--pds-warna) 8%, #fff);
            color: var(--pds-ink);
        }

        .pds-menus .nav-link.active {
            background: color-mix(in srgb, var(--pds-warna) 14%, #fff);
            color: color-mix(in srgb, var(--pds-warna) 85%, #14213d);
            font-weight: 700;
        }

        .pds .nav-link:focus-visible {
            outline: 3px solid #4361d866;
            outline-offset: 1px;
        }

        .pds-icon {
            display: grid;
            place-items: center;
            flex: none;
            width: 34px;
            height: 34px;
            border-radius: 10px;
            background: color-mix(in srgb, var(--pds-warna) 13%, #fff);
            color: var(--pds-warna);
            font-size: 14px;
        }

        .pds-menus .nav-link.active .pds-icon {
            background: var(--pds-warna);
            color: #fff;
        }

        /* ===== Isi panduan ===== */
        .pds-card {
            overflow: hidden;
            border-radius: 14px;
            background: #fff;
            box-shadow: var(--pds-shadow);
        }

        /* Judul menu seperti sampul: berjarak dari tepi, icon besar samar di kanan */
        .pds-hero {
            position: relative;
            overflow: hidden;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 16px;
            margin: 12px 12px 0;
            padding: 22px;
            border-radius: 12px;
            background: linear-gradient(110deg, var(--pds-warna) 20%, color-mix(in oklch, var(--pds-warna) 76%, #4c1d95));
            color: #fff;
        }

        .pds-hero > div {
            flex: 1 1 260px;
        }

        .pds-hero h2 {
            font-size: 22px;
            font-weight: 800;
            line-height: 1.3;
        }

        .pds-hero p {
            max-width: 70ch;
            font-size: 14px;
        }

        .pds-hero .pds-icon {
            width: 52px;
            height: 52px;
            border-radius: 14px;
            background: #fff;
            color: var(--pds-warna);
            font-size: 22px;
        }

        .pds-hero-hias {
            position: absolute;
            right: 170px;
            top: 50%;
            margin-top: -65px;
            rotate: -12deg;
            font-size: 130px;
            opacity: .13;
            pointer-events: none;
        }

        .pds-btn-open,
        .pds-btn-open:hover {
            padding: 8px 18px;
            position: relative;
            border-radius: 9px;
            background: #fff;
            color: color-mix(in srgb, var(--pds-warna) 85%, #14213d);
            font-size: 14px;
            font-weight: 700;
        }

        .pds-btn-open:hover {
            box-shadow: 0 4px 12px #0f1f3d40;
        }

        /* Isi: kartu bergaris tipis di atas latar putih. Kiri cara pakai dan asal data, kanan ringkasan */
        .pds-body {
            display: grid;
            grid-template-columns: minmax(0, 1.65fr) minmax(0, 1fr);
            align-items: start;
            gap: 12px;
            padding: 12px;
        }

        .pds-kolom {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .pds-bagian {
            padding: 18px 20px;
            border: 1px solid #dfe6f1;
            border-radius: 12px;
            background: #fff;
            box-shadow: 0 2px 8px #1e3a6b0f;
        }

        .pds-judul {
            display: flex;
            align-items: center;
            gap: 11px;
            margin-bottom: 12px !important;
            font-size: 16px;
            font-weight: 700;
            line-height: 1.3;
            color: var(--pds-ink);
        }

        .pds-judul .pds-icon {
            background: var(--pds-warna);
            color: #fff;
        }

        /* Asal data: satu baris per data */
        .pds-sumber-item {
            display: grid;
            grid-template-columns: minmax(0, 175px) minmax(0, 1fr);
            gap: 4px 18px;
            padding: 12px 14px;
            border-radius: 10px;
            background: color-mix(in srgb, var(--pds-warna) 7%, #fff);
        }

        .pds-sumber-item + .pds-sumber-item {
            margin-top: 8px;
        }

        .pds-sumber-item h4 {
            margin: 0;
            color: color-mix(in srgb, var(--pds-warna) 65%, #14213d);
            font-size: 14px;
            font-weight: 700;
            line-height: 1.5;
        }

        /* Nama tabel database dibuat kecil, karena hanya rujukan */
        .pds-tabel {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 4px;
            margin-top: 6px;
        }

        .pds-bagian > .pds-tabel {
            margin-top: 12px;
            color: var(--pds-mute);
            font-size: 13px;
        }

        .pds-tabel span {
            padding: 1px 7px;
            border: 1px solid color-mix(in srgb, var(--pds-warna) 22%, #fff);
            border-radius: 6px;
            background: #fff;
            color: #43526c;
            font-family: Consolas, Menlo, monospace;
            font-size: 12px;
            overflow-wrap: anywhere;
        }

        .pds-list {
            margin: 0;
            padding: 0;
            list-style: none;
        }

        .pds-list li {
            position: relative;
            padding-left: 18px;
        }

        .pds-list li + li {
            margin-top: 8px;
        }

        .pds-list li::before {
            content: "";
            position: absolute;
            left: 2px;
            top: .55em;
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: var(--pds-warna);
        }

        .pds-catatan {
            --pds-warna: #d97706;
            border-color: #f6dfa9;
            background: #fff7e6;
        }

        @media (max-width: 1199.98px) {
            .pds-body {
                grid-template-columns: minmax(0, 1fr);
            }
        }

        @media (max-width: 991.98px) {
            .pds-layout {
                grid-template-columns: minmax(0, 1fr);
            }

            .pds-menus {
                position: static;
                max-height: none;
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
            }
        }

        @media (max-width: 767.98px) {
            .pds-hero-hias {
                right: -10px;
            }

            .pds-aksi {
                flex: 1 1 100%;
            }

            .pds-sumber-item {
                grid-template-columns: minmax(0, 1fr);
            }

            .pds-bagian {
                padding: 16px;
            }

            .pds-hero {
                padding: 16px;
            }
        }
    </style>
@endsection

@section('content')
    <div class="pds">
        <div class="pds-header">
            <div>
                <a href="{{ route('panduan-modul') }}" class="pds-kembali"><i class="fas fa-arrow-left"></i> Panduan Modul</a>
                <h1><i class="fas fa-book-open"></i> Panduan {{ $nama }}</h1>
                <p>Fungsi, asal data, dan cara pakai tiap menu {{ in_array($nama, ['FG Stock', 'Whs Soljer', 'DC', 'PPIC', 'G.A.I.S', 'Report BC']) ? $nama : strtolower($nama) }}</p>
            </div>
            <div class="pds-aksi">
                <div class="pds-cari">
                    <i class="fas fa-magnifying-glass"></i>
                    <input type="text" id="pds_cari" placeholder="Cari menu panduan..." autocomplete="off" role="combobox" aria-label="Cari menu panduan" aria-autocomplete="list" aria-expanded="false" aria-controls="pds_hasil">
                    <div class="pds-hasil" id="pds_hasil" role="listbox" aria-label="Hasil pencarian" hidden></div>
                </div>
                <a href="{{ route('export-panduan-' . Str::slug($nama)) }}" class="btn pds-btn-pdf" id="pds_pdf"><i class="fas fa-file-pdf"></i> <span>Export PDF</span></a>
            </div>

            <div class="nav pds-tabs" role="tablist" aria-label="Grup menu">
                @foreach ($groups as $group)
                    <button type="button" class="nav-link {{ $loop->first ? 'active' : '' }}" id="tab-{{ $group['id'] }}" data-bs-toggle="pill" data-bs-target="#isi-{{ $group['id'] }}" role="tab" aria-controls="isi-{{ $group['id'] }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">{{ $group['nama'] }} <span title="Jumlah menu">{{ count($group['menus']) }}</span></button>
                @endforeach
            </div>
        </div>

        <div class="tab-content">
            @foreach ($groups as $group)
                <div class="tab-pane fade {{ $loop->first ? 'show active' : '' }}" id="isi-{{ $group['id'] }}" role="tabpanel" aria-labelledby="tab-{{ $group['id'] }}">
                    @include('panduan.menu', ['group' => $group])
                </div>
            @endforeach
        </div>
    </div>
@endsection

@section('custom-script')
    <script>
        // Pencarian menu panduan: cocokkan nama menu, grup, dan fungsinya
        (function () {
            const input = document.getElementById('pds_cari');
            const hasil = document.getElementById('pds_hasil');
            let cocok = [];
            let pilih = 0;

            const daftar = [...document.querySelectorAll('.pds-menus .nav-link')].map((tombol) => {
                const tab = document.getElementById(tombol.closest('.tab-pane').getAttribute('aria-labelledby'));
                const panel = document.querySelector(tombol.dataset.bsTarget);
                const nama = tombol.textContent.trim();
                const grup = tab.firstChild.textContent.trim();

                return {
                    tombol, tab, nama, grup,
                    kunciNama: nama.toLowerCase(),
                    kunci: [nama, grup, panel.querySelector('.pds-hero p').textContent].join(' ').toLowerCase(),
                };
            });

            function tutup() {
                hasil.hidden = true;
                input.setAttribute('aria-expanded', 'false');
                input.removeAttribute('aria-activedescendant');
            }

            function tandai(index) {
                pilih = index;
                [...hasil.children].forEach((item, i) => item.setAttribute('aria-selected', i === index));
                input.setAttribute('aria-activedescendant', 'pds_hasil_' + index);
            }

            function cari() {
                const teks = input.value.trim().toLowerCase();
                if (!teks) {
                    return tutup();
                }

                const kata = teks.split(/\s+/);
                const urutan = (menu) => menu.kunciNama.startsWith(teks) ? 0 : (kata.every((k) => menu.kunciNama.includes(k)) ? 1 : 2);
                cocok = daftar.filter((menu) => kata.every((k) => menu.kunci.includes(k))).sort((a, b) => urutan(a) - urutan(b));

                hasil.replaceChildren(...cocok.map((menu, i) => {
                    const item = document.createElement('div');
                    const label = document.createElement('span');
                    const grup = document.createElement('small');
                    item.id = 'pds_hasil_' + i;
                    item.className = 'pds-hasil-item';
                    item.setAttribute('role', 'option');
                    item.style.cssText = menu.tombol.style.cssText;
                    grup.textContent = menu.grup;
                    label.append(menu.nama, grup);
                    item.append(menu.tombol.querySelector('.pds-icon').cloneNode(true), label);
                    item.addEventListener('mousemove', () => tandai(i));
                    item.addEventListener('click', () => buka(menu));
                    return item;
                }));

                hasil.hidden = false;
                hasil.scrollTop = 0;
                input.setAttribute('aria-expanded', 'true');

                if (cocok.length) {
                    tandai(0);
                } else {
                    input.removeAttribute('aria-activedescendant');
                    const kosong = document.createElement('div');
                    kosong.className = 'pds-hasil-kosong';
                    kosong.textContent = 'Menu tidak ditemukan';
                    hasil.append(kosong);
                }
            }

            function buka(menu) {
                const gulir = () => menu.tombol.scrollIntoView({ block: 'nearest' });

                if (menu.tab.classList.contains('active')) {
                    gulir();
                } else {
                    menu.tab.addEventListener('shown.bs.tab', gulir, { once: true });
                    menu.tab.click();
                }
                menu.tombol.click();

                input.value = '';
                input.blur();
                tutup();
            }

            input.addEventListener('input', cari);
            input.addEventListener('focus', cari);
            input.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    input.value = '';
                    return tutup();
                }
                if (hasil.hidden || !cocok.length) {
                    return;
                }
                if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                    e.preventDefault();
                    tandai((pilih + (e.key === 'ArrowDown' ? 1 : -1) + cocok.length) % cocok.length);
                    hasil.children[pilih].scrollIntoView({ block: 'nearest' });
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    buka(cocok[pilih]);
                }
            });
            document.addEventListener('click', (e) => {
                if (!e.target.closest('.pds-cari')) {
                    tutup();
                }
            });
        })();

        // Export PDF: tombol loading sampai file selesai dibuat
        document.getElementById('pds_pdf').addEventListener('click', async function (e) {
            e.preventDefault();
            if (this.getAttribute('aria-disabled') === 'true') {
                return;
            }

            const icon = this.querySelector('i');
            const label = this.querySelector('span');
            this.setAttribute('aria-disabled', 'true');
            icon.className = 'fas fa-spinner fa-spin';
            label.textContent = 'Memproses...';

            try {
                const response = await fetch(this.href);
                if (!response.ok || !(response.headers.get('content-type') || '').includes('pdf')) {
                    throw new Error('PDF gagal dibuat');
                }

                const url = URL.createObjectURL(await response.blob());
                const link = document.createElement('a');
                link.href = url;
                link.download = 'panduan-{{ Str::slug($nama) }}.pdf';
                document.body.append(link);
                link.click();
                link.remove();
                setTimeout(() => URL.revokeObjectURL(url), 10000);
            } catch (error) {
                // Misalnya sesi login habis: buka langsung supaya pesan dari server terlihat
                window.location.href = this.href;
            } finally {
                this.removeAttribute('aria-disabled');
                icon.className = 'fas fa-file-pdf';
                label.textContent = 'Export PDF';
            }
        });
    </script>
@endsection
