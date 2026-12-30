@extends('layouts.index')

@section('custom-link')
    <style>
        .at-hero {
            background: linear-gradient(135deg, var(--sb-color, #082149) 0%, #1e4f9c 100%);
            border-radius: 18px;
            color: #fff;
            padding: 1.5rem;
            margin-bottom: 1rem;
            position: relative;
            overflow: hidden;
        }
        .at-hero::after {
            content: '';
            position: absolute;
            width: 240px; height: 240px;
            right: -60px; top: -90px;
            border-radius: 50%;
            background: rgba(255,255,255,.08);
            pointer-events: none;
        }
        .at-hero h4 { font-weight: 800; margin-bottom: .15rem; }
        .at-hero p { opacity: .8; margin-bottom: 1rem; font-size: .9rem; }

        .at-search { position: relative; z-index: 1; }
        .at-search .form-control {
            border-radius: 14px;
            padding: .85rem 6rem .85rem 2.9rem;
            font-size: 1.05rem;
            border: 0;
            box-shadow: 0 8px 24px rgba(0,0,0,.18);
        }
        .at-search .form-control:focus { box-shadow: 0 0 0 4px rgba(255,255,255,.35), 0 8px 24px rgba(0,0,0,.18); }
        /* Ikon & hint dipusatkan setinggi input (flex), di atas input (z-index) */
        .at-search .at-search-icon,
        .at-search .at-search-hint {
            position: absolute; top: 0; bottom: 0; z-index: 2;
            display: flex; align-items: center;
            line-height: 1; pointer-events: none;
        }
        .at-search .at-search-icon { left: 1.1rem; color: #64748b; font-size: 1rem; }
        .at-search .at-search-hint { right: .75rem; }
        .at-search .at-search-hint span {
            font-size: .72rem; color: #64748b; background: #f1f5f9; border-radius: 6px; padding: .2rem .45rem;
        }
        .at-search .form-control { margin: 0; }

        .at-understood { position: relative; z-index: 1; min-height: 1.6rem; margin-top: .6rem; font-size: .8rem; }
        .at-understood .at-term { display: inline-block; background: rgba(255,255,255,.16); border-radius: 20px; padding: .1rem .55rem; margin: 0 .2rem .25rem 0; }
        .at-understood .at-term small { opacity: .75; }

        .at-suggest { position: relative; z-index: 1; margin-top: .25rem; }
        .at-suggest button {
            border: 1px solid rgba(255,255,255,.35); background: transparent; color: #fff;
            border-radius: 20px; font-size: .78rem; padding: .2rem .7rem; margin: 0 .25rem .35rem 0;
        }
        .at-suggest button:hover { background: rgba(255,255,255,.15); }

        /* Alur modul */
        .at-flow { display: flex; align-items: stretch; gap: .4rem; overflow-x: auto; padding-bottom: .35rem; margin-bottom: .75rem; }
        .at-flow-step {
            flex: 1 0 128px; min-width: 128px;
            border: 1px solid #dbe4f3; background: #fff; border-radius: 14px;
            padding: .65rem .75rem; text-align: left; cursor: pointer;
            transition: all .15s ease;
        }
        .at-flow-step:hover { border-color: var(--sb-color, #082149); transform: translateY(-1px); }
        .at-flow-step.active { background: var(--sb-color, #082149); border-color: var(--sb-color, #082149); color: #fff; }
        .at-flow-step .at-step-no { font-size: .68rem; opacity: .65; font-weight: 700; letter-spacing: .04em; }
        .at-flow-step .at-step-label { font-weight: 700; display: block; }
        .at-flow-step .at-step-count { font-size: .72rem; opacity: .7; }
        .at-flow-arrow { display: flex; align-items: center; color: #94a3b8; flex: 0 0 auto; }

        /* Kategori */
        .at-cats { display: flex; flex-wrap: wrap; gap: .35rem; margin-bottom: 1rem; }
        .at-cat {
            border: 1px solid #dbe4f3; background: #fff; border-radius: 20px;
            font-size: .8rem; padding: .25rem .75rem; color: #334155;
        }
        .at-cat i { color: var(--cat-color); }
        .at-cat.active { background: var(--cat-color); border-color: var(--cat-color); color: #fff; }
        .at-cat.active i { color: #fff; }

        /* Seksi modul */
        .at-section { margin-bottom: 1.5rem; }
        .at-section-head { display: flex; align-items: center; justify-content: space-between; gap: .5rem; margin-bottom: .6rem; }
        .at-section-head h5 { margin: 0; font-weight: 800; color: var(--sb-color, #082149); }
        .at-section-head small { color: #64748b; }
        .at-section-head .at-step-badge {
            display: inline-flex; align-items: center; justify-content: center;
            width: 26px; height: 26px; border-radius: 8px; margin-right: .4rem;
            background: var(--sb-color, #082149); color: #fff; font-size: .8rem; font-weight: 700;
        }

        /* Card tool */
        .at-card {
            display: flex; gap: .75rem; align-items: flex-start; height: 100%;
            background: #fff; border: 1px solid #e2e8f0; border-radius: 14px;
            padding: .8rem .9rem; color: inherit; text-decoration: none;
            transition: all .15s ease; position: relative;
        }
        .at-card:hover, .at-card.selected { border-color: var(--sb-color, #082149); box-shadow: 0 6px 18px rgba(8,33,73,.1); transform: translateY(-1px); color: inherit; }
        .at-card.selected { outline: 2px solid var(--sb-color, #082149); outline-offset: 1px; }
        .at-card-icon {
            flex: 0 0 38px; height: 38px; border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            background: color-mix(in srgb, var(--cat-color) 12%, #fff); color: var(--cat-color);
        }
        .at-card-body { min-width: 0; flex: 1; }
        .at-card-title { font-weight: 700; color: #0f172a; margin-bottom: .1rem; line-height: 1.25; }
        .at-card-desc { font-size: .8rem; color: #64748b; margin-bottom: .35rem; }
        .at-card-meta { display: flex; flex-wrap: wrap; gap: .25rem; }
        .at-badge { font-size: .68rem; border-radius: 6px; padding: .05rem .4rem; background: #f1f5f9; color: #475569; }
        .at-card-go { color: #94a3b8; font-size: .8rem; margin-top: .2rem; }
        .at-card mark { background: #fde68a; padding: 0 .1rem; border-radius: 3px; }

        .at-empty { text-align: center; padding: 2.5rem 1rem; color: #64748b; }
        .at-empty i { font-size: 2rem; margin-bottom: .5rem; color: #cbd5e1; }

        .at-result-info { font-size: .85rem; color: #64748b; margin-bottom: .6rem; }
    </style>
@endsection

@section('content')
    {{-- Header + Search --}}
    <div class="at-hero">
        <h4><i class="fa-solid fa-toolbox"></i> All Tools</h4>
        <p>Semua tools dalam satu tempat, diurutkan sesuai alur produksi. Ketik apa yang mau dikerjakan, misalnya <i>"hapus stocker dobel"</i> atau <i>"ratio form salah"</i>.</p>

        <div class="at-search">
            <input type="search" class="form-control" id="at-search" placeholder="Mau mengerjakan apa?" autocomplete="off">
            <span class="at-search-icon"><i class="fa-solid fa-magnifying-glass"></i></span>
            <span class="at-search-hint d-none d-md-flex"><span>tekan /</span></span>
        </div>
        <div class="at-understood" id="at-understood"></div>
        <div class="at-suggest" id="at-suggest">
            <button type="button" data-q="hapus stocker dobel">hapus stocker dobel</button>
            <button type="button" data-q="ratio form salah">ratio form salah</button>
            <button type="button" data-q="qty roll tidak sesuai">qty roll tidak sesuai</button>
            <button type="button" data-q="balikin data dari log">balikin data dari log</button>
            <button type="button" data-q="pindah output line">pindah output line</button>
            <button type="button" data-q="import excel">import excel</button>
        </div>
    </div>

    {{-- Panduan semua modul --}}
    <a href="{{ route('panduan-modul') }}" class="at-card mb-3" style="--cat-color: #2563eb; height: auto;">
        <span class="at-card-icon"><i class="fa-solid fa-book-open"></i></span>
        <span class="at-card-body">
            <span class="at-card-title d-block">Panduan Modul</span>
            <span class="at-card-desc d-block mb-0">Fungsi, asal data, dan cara pakai menu di semua modul.</span>
        </span>
        <span class="at-card-go"><i class="fa-solid fa-chevron-right"></i></span>
    </a>

    @if ($modules->count() < 1)
        <div class="at-empty card">
            <i class="fa-solid fa-lock"></i>
            <div>Belum ada tools yang bisa diakses akun ini.</div>
        </div>
    @else
        {{-- Alur modul --}}
        <div class="at-flow" id="at-flow">
            <button type="button" class="at-flow-step active" data-module="">
                <span class="at-step-no">SEMUA</span>
                <span class="at-step-label"><i class="fa-solid fa-layer-group"></i> Semua</span>
                <span class="at-step-count">{{ $tools->count() }} tools</span>
            </button>
            @foreach ($modules as $i => $module)
                <span class="at-flow-arrow"><i class="fa-solid fa-chevron-right"></i></span>
                <button type="button" class="at-flow-step" data-module="{{ $module['key'] }}" title="{{ $module['desc'] }}">
                    <span class="at-step-no">LANGKAH {{ $i + 1 }}</span>
                    <span class="at-step-label"><i class="{{ $module['icon'] }}"></i> {{ $module['label'] }}</span>
                    <span class="at-step-count">{{ $tools->where('module', $module['key'])->count() }} tools</span>
                </button>
            @endforeach
        </div>

        {{-- Kategori --}}
        <div class="at-cats" id="at-cats">
            @foreach ($categories as $key => $category)
                <button type="button" class="at-cat" data-category="{{ $key }}" style="--cat-color: {{ $category['color'] }};">
                    <i class="{{ $category['icon'] }}"></i> {{ $category['label'] }}
                </button>
            @endforeach
        </div>

        <div id="at-results"></div>
    @endif
@endsection

@section('custom-script')
    <script>
        (function () {
            const TOOLS = @json($tools);
            const MODULES = @json($modules);
            const CATEGORIES = @json($categories);
            const RECENT_KEY = 'all-tools-recent';

            const searchInput = document.getElementById('at-search');
            const resultsEl = document.getElementById('at-results');
            const understoodEl = document.getElementById('at-understood');

            if (!resultsEl) {
                return;
            }

            const moduleMap = {};
            MODULES.forEach((module, index) => moduleMap[module.key] = Object.assign({ step: index + 1 }, module));

            let activeModule = '';
            let activeCategory = '';
            let selectedIndex = -1;
            let visibleCards = [];

            // ============================================================
            // Pencarian "semantik" sederhana (tanpa server) :
            // - stopword & imbuhan Indonesia dibuang (menghapus -> hapus, dipindahkan -> pindah)
            // - sinonim / konsep ID-EN (hapus = delete = reset = undo, salah = fix / ubah, dobel = redundant, ...)
            // - toleran salah ketik (jarak edit 1-2) & awalan kata
            // - skor per field (judul > keyword > deskripsi) + cakupan kata query
            // ============================================================
            const STOPWORDS = new Set(('yang di ke dari untuk dan atau mau ingin pengen saya aku kita cara bagaimana gimana tolong bisa ' +
                'dong deh nih ya apa ada adalah itu ini dengan pada jadi buat bikin the a an to how of for in on is it my please').split(' '));

            // Konsep : kata-kata yang dianggap satu makna
            const CONCEPTS = {
                hapus: 'hapus delete remove buang reset undo batal batalkan cancel rollback kosongkan clear bersihkan drop',
                ubah: 'ubah edit modify ganti update rubah koreksi revisi atur set change',
                perbaiki: 'fix perbaiki benerin betulkan repair sync sinkron synchronize synchronise refresh regenerate recalculate hitung generate rapikan',
                cek: 'cek check periksa lihat validasi track lacak telusuri monitor pantau',
                mismatch: 'mismatch missmatch mismatched selisih beda berbeda invalid anomali',
                dobel: 'double dobel duplikat duplicate redundant ganda kembar',
                kosong: 'kosong empty hilang missing incomplete orphan null yatim',
                tambah: 'tambah inject insert input isi masukkan add populate saldo',
                import: 'import upload excel xlsx unggah',
                pindah: 'pindah transfer switch switching tukar swap migrasi migration move mutasi',
                log: 'log logs riwayat history histori jejak aktivitas activity audit',
                restore: 'restore kembalikan balikin pulihkan recover',
                kunci: 'lock kunci gembok unlock',
                cetak: 'print cetak label pdf',
                rekap: 'rekap laporan report export summary ringkasan',
                urutan: 'urutan sequence numbering nomor penomoran urut rearrange',
                qty: 'qty jumlah kuantitas quantity pcs',
                ukuran: 'size ukuran',
                warna: 'color colour warna',
                kain: 'kain fabric roll gulungan bahan',
                pecah: 'split pecah pisah separate bagi',
                order: 'ws worksheet order',
                stocker: 'stocker bundle tiket ticket',
                cutting: 'cutting potong cut gelar spreading',
                sewing: 'sewing jahit',
                dc: 'dc loading trolley',
                marker: 'marker',
                plan: 'plan rencana',
                defect: 'defect cacat rework reject spotcleaning mending',
                range: 'range rentang',
            };
            // Frasa dua kata
            const PHRASES = {
                'tidak lengkap': 'kosong', 'tidak cocok': 'mismatch', 'tidak sesuai': 'mismatch', 'tidak valid': 'mismatch',
                'gak sesuai': 'mismatch', 'nggak sesuai': 'mismatch', 'tidak ada': 'kosong', 'hitung ulang': 'perbaiki',
                'atur ulang': 'urutan', 'master plan': 'plan', 'form cut': 'cutting',
            };
            // Kata "keluhan" : dipahami sebagai beberapa konsep sekaligus
            const INTENTS = {
                salah: ['ubah', 'perbaiki', 'mismatch'], keliru: ['ubah', 'perbaiki', 'mismatch'], error: ['perbaiki', 'mismatch'],
                eror: ['perbaiki', 'mismatch'], bermasalah: ['perbaiki', 'mismatch'], rusak: ['perbaiki'], aneh: ['mismatch', 'cek'],
                lebih: ['mismatch', 'dobel'], kurang: ['mismatch', 'kosong'], nyangkut: ['perbaiki'], lupa: ['restore', 'tambah'],
            };
            // Konsep yang juga berarti nama modul
            const MODULE_CONCEPTS = { cutting: 'cutting', stocker: 'stocker', sewing: 'sewing', dc: 'dc', marker: 'marker' };

            const conceptOf = {};
            Object.entries(CONCEPTS).forEach(([concept, words]) => {
                words.split(' ').forEach((word) => (conceptOf[word] = conceptOf[word] || []).push(concept));
            });

            function normalize(text) {
                return (text || '').toString().toLowerCase().replace(/[^a-z0-9\s]/g, ' ').replace(/\s+/g, ' ').trim();
            }

            // Kosakata (semua kata di tools + kamus) untuk stemming
            const VOCAB = new Set(Object.keys(conceptOf).concat(Object.keys(INTENTS)));
            TOOLS.forEach((tool) => normalize(tool.title + ' ' + tool.keywords + ' ' + tool.desc + ' ' + tool.section).split(' ').forEach((w) => VOCAB.add(w)));

            // Stemming ringan : buang imbuhan hanya kalau hasilnya kata yang dikenal
            function stem(word) {
                if (VOCAB.has(word)) return word;

                const prefixes = ['memper', 'meng', 'meny', 'mem', 'men', 'me', 'di', 'ter', 'ber', 'pe', 'ke'];
                const suffixes = ['kannya', 'nya', 'kan', 'an', 'i', 'lah', 'in'];

                for (const suffix of [''].concat(suffixes)) {
                    const base = suffix && word.endsWith(suffix) ? word.slice(0, -suffix.length) : (suffix ? null : word);
                    if (!base) continue;
                    if (VOCAB.has(base)) return base;

                    for (const prefix of prefixes) {
                        if (base.startsWith(prefix) && base.length - prefix.length >= 3) {
                            const root = base.slice(prefix.length);
                            if (VOCAB.has(root)) return root;
                            // meny-apu -> sapu, mem-otong -> potong, men-ambah -> tambah, meng-hapus
                            const restored = { meny: 's', mem: 'p', men: 't', meng: 'k' }[prefix];
                            if (restored && VOCAB.has(restored + root)) return restored + root;
                        }
                    }
                }

                return word;
            }

            function levenshtein(a, b) {
                if (Math.abs(a.length - b.length) > 2) return 99;
                const dp = Array.from({ length: b.length + 1 }, (_, i) => i);
                for (let i = 1; i <= a.length; i++) {
                    let prev = dp[0];
                    dp[0] = i;
                    for (let j = 1; j <= b.length; j++) {
                        const tmp = dp[j];
                        dp[j] = Math.min(dp[j] + 1, dp[j - 1] + 1, prev + (a[i - 1] === b[j - 1] ? 0 : 1));
                        prev = tmp;
                    }
                }
                return dp[b.length];
            }

            // Query -> daftar term { word, concepts }
            function parseQuery(query) {
                let text = ' ' + normalize(query) + ' ';
                const terms = [];

                Object.entries(PHRASES).forEach(([phrase, concept]) => {
                    if (text.includes(' ' + phrase + ' ')) {
                        terms.push({ word: phrase, concepts: [concept], phrase: true });
                        text = text.replace(' ' + phrase + ' ', ' ');
                    }
                });

                text.trim().split(' ').filter((w) => w && !STOPWORDS.has(w)).forEach((raw) => {
                    const word = stem(raw);
                    const concepts = (conceptOf[word] || []).concat(INTENTS[word] || []);
                    terms.push({ word: word, raw: raw, concepts: concepts });
                });

                return terms;
            }

            // Index tiap tool : kata per field + konsep
            const INDEX = TOOLS.map((tool) => {
                const module = moduleMap[tool.module] || {};
                const category = CATEGORIES[tool.category] || {};
                const fields = {
                    title: normalize(tool.title).split(' '),
                    keywords: normalize(tool.keywords + ' ' + tool.section).split(' '),
                    desc: normalize(tool.desc + ' ' + (category.label || '')).split(' '),
                };
                const concepts = new Set();
                Object.values(fields).forEach((words) => words.forEach((w) => (conceptOf[w] || []).forEach((c) => concepts.add(c))));
                (conceptOf[tool.category] || []).forEach((c) => concepts.add(c));

                return { tool: tool, fields: fields, concepts: concepts, moduleLabel: normalize(module.label) };
            });

            const FIELD_WEIGHT = { title: 3, keywords: 2, desc: 1.2 };

            function scoreTool(entry, terms) {
                let total = 0;
                let matched = 0;
                const hits = new Set();

                terms.forEach((term) => {
                    let best = 0;

                    // Nama modul (mis. "stocker", "potong") : fokus ke modul tersebut
                    const moduleConcept = term.concepts.map((c) => MODULE_CONCEPTS[c]).find(Boolean);
                    if (moduleConcept && entry.tool.module === moduleConcept) {
                        best = Math.max(best, 2.5);
                    }

                    Object.entries(entry.fields).forEach(([field, words]) => {
                        const weight = FIELD_WEIGHT[field];
                        words.forEach((w) => {
                            if (!w) return;
                            let s = 0;
                            if (w === term.word) {
                                s = 1;
                            } else if (term.word.length >= 3 && w.startsWith(term.word)) {
                                s = 0.8;
                            } else if (term.word.length >= 4 && w.length >= 4 && levenshtein(term.word, w) <= (term.word.length >= 8 ? 2 : 1)) {
                                s = 0.7;
                            }
                            if (s > 0) {
                                hits.add(w);
                                best = Math.max(best, s * weight);
                            }
                        });
                    });

                    // Sinonim / konsep
                    if (term.concepts.some((c) => entry.concepts.has(c))) {
                        best = Math.max(best, 1.6);
                        Object.values(entry.fields).forEach((words) => words.forEach((w) => {
                            if ((conceptOf[w] || []).some((c) => term.concepts.includes(c))) hits.add(w);
                        }));
                    }

                    if (best > 0) matched++;
                    total += best;
                });

                if (matched === 0) return null;

                // Semua kata query sebaiknya terpenuhi
                const coverage = matched / terms.length;
                let score = total * Math.pow(coverage, 1.5);

                // Bonus kalau judul memuat seluruh query
                const fullQuery = terms.map((t) => t.word).join(' ');
                if (fullQuery.length > 2 && normalize(entry.tool.title).includes(fullQuery)) score += 3;

                return { score: score, coverage: coverage, hits: hits };
            }

            // ============================================================
            // Render
            // ============================================================
            function escapeHtml(text) {
                return $('<div>').text(text == null ? '' : text).html();
            }

            function highlight(text, hits) {
                let html = escapeHtml(text);
                if (!hits || hits.size < 1) return html;

                const words = Array.from(hits).filter((w) => w.length >= 2).sort((a, b) => b.length - a.length)
                    .map((w) => w.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'));
                if (words.length < 1) return html;

                return html.replace(new RegExp('\\b(' + words.join('|') + ')', 'gi'), '<mark>$1</mark>');
            }

            function cardHtml(tool, hits, showModule) {
                const category = CATEGORIES[tool.category] || CATEGORIES.other;
                const module = moduleMap[tool.module];

                return `
                    <div class="col-md-6 col-xl-4">
                        <a href="${escapeHtml(tool.url)}" class="at-card" data-id="${tool.id}" style="--cat-color: ${category.color};">
                            <span class="at-card-icon"><i class="${category.icon}"></i></span>
                            <span class="at-card-body">
                                <div class="at-card-title">${highlight(tool.title, hits)}</div>
                                <div class="at-card-desc">${highlight(tool.desc, hits)}</div>
                                <div class="at-card-meta">
                                    ${showModule && module ? `<span class="at-badge"><i class="${module.icon}"></i> ${escapeHtml(module.label)}</span>` : ''}
                                    <span class="at-badge">${escapeHtml(category.label)}</span>
                                    <span class="at-badge">${escapeHtml(tool.section)}</span>
                                </div>
                            </span>
                            <span class="at-card-go"><i class="fa-solid ${tool.direct ? 'fa-arrow-up-right-from-square' : 'fa-chevron-right'}"></i></span>
                        </a>
                    </div>
                `;
            }

            function getRecent() {
                try {
                    return JSON.parse(localStorage.getItem(RECENT_KEY) || '[]');
                } catch (e) {
                    return [];
                }
            }

            function pushRecent(tool) {
                const key = tool.module + '|' + tool.title;
                const recent = getRecent().filter((k) => k !== key);
                recent.unshift(key);
                localStorage.setItem(RECENT_KEY, JSON.stringify(recent.slice(0, 6)));
            }

            function filterBase(tool) {
                return (!activeModule || tool.module === activeModule) && (!activeCategory || tool.category === activeCategory);
            }

            function renderUnderstood(terms) {
                if (terms.length < 1) {
                    understoodEl.innerHTML = '';
                    return;
                }

                understoodEl.innerHTML = '<span class="me-1">Dipahami sebagai :</span>' + terms.map((term) => {
                    const concepts = term.concepts.length > 0 ? ' <small>(' + escapeHtml(term.concepts.join(', ')) + ')</small>' : '';
                    return '<span class="at-term">' + escapeHtml(term.word) + concepts + '</span>';
                }).join('');
            }

            function render() {
                const query = searchInput.value.trim();
                const terms = query ? parseQuery(query) : [];
                let html = '';

                renderUnderstood(terms);

                if (terms.length > 0) {
                    // Mode cari : hasil diurutkan berdasarkan skor
                    const results = INDEX.filter((entry) => filterBase(entry.tool))
                        .map((entry) => Object.assign({ entry: entry }, scoreTool(entry, terms) || { score: 0 }))
                        .filter((result) => result.score >= 1)
                        .sort((a, b) => b.score - a.score);

                    if (results.length < 1) {
                        html = `
                            <div class="at-empty">
                                <div><i class="fa-regular fa-face-frown-open"></i></div>
                                <div class="fw-bold">Tidak ada tools yang cocok dengan "${escapeHtml(query)}"</div>
                                <div class="small">Coba kata lain, misalnya : hapus, ubah, cek, import, log, pindah.</div>
                            </div>
                        `;
                    } else {
                        html = `<div class="at-result-info">${results.length} tools ditemukan, paling cocok di atas. Tekan <kbd>Enter</kbd> untuk membuka yang dipilih.</div>`;
                        html += '<div class="row g-2">' + results.map((result) => cardHtml(result.entry.tool, result.hits, true)).join('') + '</div>';
                    }
                } else {
                    // Mode jelajah : terakhir dipakai, lalu per modul sesuai alur
                    const recentTools = getRecent()
                        .map((key) => TOOLS.find((tool) => tool.module + '|' + tool.title === key))
                        .filter((tool) => tool && filterBase(tool));

                    if (recentTools.length > 0 && !activeModule && !activeCategory) {
                        html += `
                            <div class="at-section">
                                <div class="at-section-head">
                                    <h5><i class="fa-solid fa-clock-rotate-left"></i> Terakhir dipakai</h5>
                                </div>
                                <div class="row g-2">${recentTools.map((tool) => cardHtml(tool, null, true)).join('')}</div>
                            </div>
                        `;
                    }

                    MODULES.forEach((module) => {
                        const moduleTools = TOOLS.filter((tool) => tool.module === module.key && filterBase(tool));
                        if (moduleTools.length < 1) return;

                        html += `
                            <div class="at-section">
                                <div class="at-section-head">
                                    <div>
                                        <h5><span class="at-step-badge">${moduleMap[module.key].step}</span><i class="${module.icon}"></i> ${escapeHtml(module.label)}</h5>
                                        <small>${escapeHtml(module.desc)}</small>
                                    </div>
                                    <a href="${escapeHtml(module.url)}" class="btn btn-sm btn-outline-primary text-nowrap">Buka halaman <i class="fa-solid fa-arrow-right"></i></a>
                                </div>
                                <div class="row g-2">${moduleTools.map((tool) => cardHtml(tool, null, false)).join('')}</div>
                            </div>
                        `;
                    });

                    if (!html) {
                        html = '<div class="at-empty"><div><i class="fa-solid fa-filter-circle-xmark"></i></div><div>Tidak ada tools untuk filter ini.</div></div>';
                    }
                }

                resultsEl.innerHTML = html;
                visibleCards = Array.from(resultsEl.querySelectorAll('.at-card'));
                setSelected(terms.length > 0 && visibleCards.length > 0 ? 0 : -1);
            }

            function setSelected(index) {
                visibleCards.forEach((card) => card.classList.remove('selected'));
                selectedIndex = index;

                if (index >= 0 && visibleCards[index]) {
                    visibleCards[index].classList.add('selected');
                }
            }

            // ============================================================
            // Event
            // ============================================================
            let renderTimer = null;
            searchInput.addEventListener('input', () => {
                clearTimeout(renderTimer);
                renderTimer = setTimeout(render, 120);
            });

            searchInput.addEventListener('keydown', (e) => {
                if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                    e.preventDefault();
                    if (visibleCards.length < 1) return;

                    let next = selectedIndex + (e.key === 'ArrowDown' ? 1 : -1);
                    next = Math.max(0, Math.min(visibleCards.length - 1, next));
                    setSelected(next);
                    visibleCards[next].scrollIntoView({ block: 'nearest', behavior: 'smooth' });
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    if (visibleCards[selectedIndex]) visibleCards[selectedIndex].click();
                } else if (e.key === 'Escape') {
                    searchInput.value = '';
                    render();
                }
            });

            // "/" untuk fokus ke pencarian
            document.addEventListener('keydown', (e) => {
                if (e.key === '/' && document.activeElement !== searchInput && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement.tagName)) {
                    e.preventDefault();
                    searchInput.focus();
                }
            });

            document.getElementById('at-suggest').addEventListener('click', (e) => {
                const button = e.target.closest('button[data-q]');
                if (!button) return;

                searchInput.value = button.dataset.q;
                searchInput.focus();
                render();
            });

            document.getElementById('at-flow').addEventListener('click', (e) => {
                const step = e.target.closest('.at-flow-step');
                if (!step) return;

                activeModule = step.dataset.module;
                document.querySelectorAll('.at-flow-step').forEach((el) => el.classList.toggle('active', el === step));
                render();
            });

            document.getElementById('at-cats').addEventListener('click', (e) => {
                const button = e.target.closest('.at-cat');
                if (!button) return;

                activeCategory = activeCategory === button.dataset.category ? '' : button.dataset.category;
                document.querySelectorAll('.at-cat').forEach((el) => el.classList.toggle('active', el.dataset.category === activeCategory));
                render();
            });

            // Catat tool yang dibuka (Terakhir dipakai)
            resultsEl.addEventListener('click', (e) => {
                const card = e.target.closest('.at-card');
                if (!card) return;

                const tool = TOOLS.find((item) => String(item.id) === card.dataset.id);
                if (tool) pushRecent(tool);
            });

            render();
            searchInput.focus();
        })();
    </script>
@endsection
