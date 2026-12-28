<style>
    .plg-modal,
    .plg-label {
        --plg-ink: #18212f;
        --plg-muted: #667085;
        --plg-line: #e4e9f0;
        --plg-soft: #f5f8fc;
        --plg-primary: #1d4ed8;
        --plg-accent: #0ea5a4;
    }

    .plg-modal .modal-content {
        border: 0;
        border-radius: 18px;
        overflow: hidden;
    }

    .plg-modal .modal-header {
        border: 0;
        color: #fff;
        background: linear-gradient(120deg, #0b1f3f 0%, #1d4ed8 55%, #0ea5a4 100%);
    }

    .plg-modal .modal-header small {
        font-weight: 700;
        letter-spacing: .6px;
        text-transform: uppercase;
        opacity: .75;
    }

    .plg-modal .modal-body {
        padding: 0 20px 20px;
        color: var(--plg-ink);
        font-size: 13.5px;
    }

    .plg-nav {
        position: sticky;
        top: 0;
        z-index: 7;
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-bottom: 4px;
        padding: 12px 0;
        border-bottom: 1px solid var(--plg-line);
        background: #fff;
    }

    .plg-nav a {
        padding: 4px 10px;
        border: 1px solid var(--plg-line);
        border-radius: 20px;
        background: var(--plg-soft);
        color: var(--plg-primary);
        font-size: 12px;
        font-weight: 600;
        text-decoration: none;
    }

    .plg-nav a:hover {
        background: var(--plg-primary);
        color: #fff;
    }

    .plg-modal section {
        padding-top: 16px;
        scroll-margin-top: 56px;
    }

    .plg-modal h6 {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 10px;
        padding-left: 8px;
        border-left: 4px solid var(--plg-accent);
        color: var(--plg-primary);
        font-weight: 700;
    }

    .plg-modal ul {
        margin-bottom: 0;
        padding-left: 18px;
    }

    .plg-modal li {
        margin-bottom: 6px;
        line-height: 1.5;
    }

    .plg-modal table {
        margin-bottom: 8px;
    }

    .plg-modal td {
        padding: 7px 8px;
        font-size: 13px;
        line-height: 1.5;
        vertical-align: top;
    }

    .plg-modal td:first-child {
        width: 210px;
        color: var(--plg-primary);
        font-weight: 700;
    }

    .plg-modal dt {
        margin-top: 8px;
        color: var(--plg-primary);
    }

    .plg-modal dd {
        margin: 2px 0 0;
    }

    .plg-note {
        margin-bottom: 10px;
        color: var(--plg-muted);
        font-size: 12.5px;
    }

    .plg-show {
        padding: 2px 10px;
        border: 1px solid var(--plg-primary);
        border-radius: 20px;
        background: #fff;
        color: var(--plg-primary);
        font-size: 11.5px;
        font-weight: 600;
    }

    .plg-show:hover,
    .plg-show.is-primary {
        background: var(--plg-primary);
        color: #fff;
    }

    .plg-dot {
        display: inline-block;
        width: 9px;
        height: 9px;
        margin-right: 6px;
        border-radius: 50%;
    }

    .plg-flow {
        display: flex;
        flex-wrap: wrap;
        align-items: stretch;
        gap: 8px;
        margin-bottom: 12px;
    }

    .plg-flow > div {
        flex: 1;
        min-width: 130px;
        padding: 8px 12px;
        border: 1px solid var(--plg-line);
        border-radius: 8px;
        background: var(--plg-soft);
    }

    .plg-flow > div:last-child {
        border-color: #b9e8cf;
        background: #e8f7ee;
    }

    .plg-flow b {
        display: block;
        color: var(--plg-primary);
    }

    .plg-flow span {
        color: var(--plg-muted);
        font-size: 12px;
    }

    .plg-flow > i {
        align-self: center;
        color: var(--plg-accent);
        font-style: normal;
        font-weight: 700;
    }

    /* Peta halaman */
    .plg-map {
        display: flex;
        flex-direction: column;
        gap: 12px;
        max-width: 760px;
        padding: 14px;
        border: 1px solid var(--plg-line);
        border-radius: 10px;
        background: var(--plg-soft);
    }

    .plg-map-header {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 9px 12px;
        border-radius: 7px;
        background: linear-gradient(100deg, #0f1f3d, #1d4ed8 56%, #16a39a);
    }

    .plg-map-header b {
        flex: 1;
        color: #fff;
        font-size: 12px;
    }

    .plg-map-header .plg-zone {
        width: 60px;
        height: 16px;
        background: #ffffff44;
    }

    .plg-zone {
        position: relative;
        display: grid;
        gap: 5px;
        padding: 6px;
        border: 1px solid var(--plg-line);
        border-radius: 6px;
        background: #fff;
        cursor: pointer;
    }

    .plg-zone:hover {
        z-index: 6;
        box-shadow: 0 0 0 2px var(--plg-accent);
    }

    .plg-zone > i {
        height: 16px;
        border-radius: 4px;
        background: var(--plg-color, #dbe5ff);
    }

    .plg-number {
        position: absolute;
        top: -9px;
        left: -9px;
        z-index: 2;
        display: grid;
        place-items: center;
        width: 20px;
        height: 20px;
        border-radius: 50%;
        background: var(--plg-accent);
        box-shadow: 0 0 0 2px #fff;
        color: #fff;
        font-size: 11px;
        font-weight: 700;
        text-decoration: none;
    }

    .plg-number:hover,
    .plg-number:focus-visible {
        z-index: 5;
        background: var(--plg-primary);
        color: #fff;
    }

    .plg-tip {
        position: absolute;
        top: calc(100% + 8px);
        left: -4px;
        width: 230px;
        padding: 8px 10px;
        border-radius: 7px;
        background: #18212f;
        box-shadow: 0 6px 18px #00000040;
        font-size: 12px;
        font-weight: 400;
        line-height: 1.45;
        text-align: left;
        visibility: hidden;
        pointer-events: none;
    }

    .plg-tip.is-right {
        right: -4px;
        left: auto;
    }

    .plg-tip b {
        display: block;
        color: #99f6e4;
    }

    .plg-map-header .plg-tip b {
        font-size: 12px;
    }

    .plg-number:hover .plg-tip,
    .plg-number:focus-visible .plg-tip {
        visibility: visible;
    }

    /* Sorotan & tur */
    .plg-cover {
        position: fixed;
        inset: 0;
        z-index: 1999;
        cursor: pointer;
    }

    .plg-spot {
        position: fixed;
        z-index: 2000;
        border-radius: 10px;
        outline: 3px solid #0ea5a4;
        outline-offset: 3px;
        box-shadow: 0 0 0 9999px #0b1f3f99;
        pointer-events: none;
    }

    .plg-label {
        position: fixed;
        z-index: 2001;
        width: 340px;
        max-width: calc(100vw - 16px);
        padding: 10px 12px;
        border-radius: 10px;
        background: #fff;
        box-shadow: 0 6px 18px #00000040;
        color: var(--plg-ink);
        font-size: 13px;
    }

    .plg-label-step {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 4px;
        color: var(--plg-primary);
        font-size: 10.5px;
        font-weight: 700;
        letter-spacing: .6px;
        text-transform: uppercase;
    }

    .plg-label-dots {
        display: flex;
        gap: 4px;
    }

    .plg-label-dots i {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: #e2e6ec;
    }

    .plg-label-dots i.is-done {
        background: #a5c0f7;
    }

    .plg-label-dots i.is-active {
        width: 16px;
        border-radius: 4px;
        background: var(--plg-accent);
    }

    .plg-label p {
        margin: 3px 0 0;
        font-size: 12.5px;
        line-height: 1.5;
    }

    .plg-label-nav {
        display: flex;
        justify-content: space-between;
        margin-top: 10px;
    }

    .plg-label-nav button {
        padding: 4px 12px;
        border: 1px solid #c5ccd6;
        border-radius: 6px;
        background: #fff;
        color: var(--plg-ink);
        font-size: 12.5px;
        font-weight: 600;
    }

    .plg-label-nav button:disabled {
        opacity: .4;
    }

    .plg-label-nav button.is-primary {
        border-color: var(--plg-primary);
        background: var(--plg-primary);
        color: #fff;
    }

    .plg-label small {
        display: block;
        margin-top: 6px;
        padding-top: 5px;
        border-top: 1px solid #e2e6ec;
        color: var(--plg-muted);
        font-size: 11.5px;
    }

    @media (max-width: 576px) {
        .plg-modal td:first-child {
            width: auto;
        }

        .plg-flow > i {
            display: none;
        }
    }

    @media print {
        .plg-modal,
        .plg-cover,
        .plg-spot,
        .plg-label {
            display: none !important;
        }
    }
</style>

<div class="modal fade plg-modal" id="performaLineGuide" tabindex="-1" aria-labelledby="performaLineGuideTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <small>Panduan</small>
                    <h5 class="modal-title fw-bold" id="performaLineGuideTitle">Performa Line Sewing</h5>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <nav class="plg-nav">
                    <a href="#plg-peta">Peta halaman</a>
                    <a href="#plg-alur">Alur singkat</a>
                    <a href="#plg-filter">Standar penilaian</a>
                    <a href="#plg-status">Arti status</a>
                    <a href="#plg-ringkasan">Ringkasan</a>
                    <a href="#plg-harian">Grafik harian</a>
                    <a href="#plg-ranking">Ranking</a>
                    <a href="#plg-line">Grafik per line</a>
                    <a href="#plg-harimap">Peta harian</a>
                    <a href="#plg-export">Export</a>
                    <a href="#plg-tips">Tips &amp; FAQ</a>
                </nav>

                <section id="plg-peta">
                    <h6>
                        <span>Peta halaman</span>
                        <button type="button" class="plg-show is-primary" data-spot="guide"><i class="fa fa-play"></i> Mulai tur</button>
                    </h6>
                    <p class="plg-note">Klik <b>nomor</b> untuk membaca penjelasannya, atau klik <b>kotaknya</b> untuk melihat langsung di halaman.</p>
                    <div class="plg-map">
                        <div class="plg-map-header">
                            <b>Performa Line Sewing</b>
                            <div class="plg-zone" data-spot="guide">
                                <a href="#plg-peta" class="plg-number">1<span class="plg-tip is-right"><b>Panduan</b>Membuka halaman bantuan ini kapan saja.</span></a>
                            </div>
                            <div class="plg-zone" data-spot="export">
                                <a href="#plg-export" class="plg-number">8<span class="plg-tip is-right"><b>Export PDF</b>Laporan 2 halaman A4 sesuai filter.</span></a>
                            </div>
                        </div>
                        <div class="plg-zone" data-spot="filter" style="grid-template-columns: repeat(6, 1fr)">
                            <a href="#plg-filter" class="plg-number">2<span class="plg-tip"><b>Standar penilaian</b>Periode, buyer, minimal hari, dan batas Eff / RFT.</span></a>
                            <i style="--plg-color: #c7d6fb"></i><i style="--plg-color: #b9dedb"></i><i style="--plg-color: #dccbfa"></i><i style="--plg-color: #bfe3cc"></i><i style="--plg-color: #f5c6d0"></i><i style="--plg-color: #4361d8"></i>
                        </div>
                        <div class="plg-zone" data-spot="kpi" style="grid-template-columns: repeat(4, 1fr)">
                            <a href="#plg-ringkasan" class="plg-number">3<span class="plg-tip"><b>Ringkasan</b>Jumlah line Optimal / Belum Optimal, Eff, dan RFT periode.</span></a>
                            <i style="--plg-color: #bfe3cc"></i><i style="--plg-color: #f5c6d0"></i><i></i><i style="--plg-color: #bfe0f3"></i>
                        </div>
                        <div class="plg-zone" data-spot="daily" style="grid-template-columns: 1fr 1fr">
                            <a href="#plg-harian" class="plg-number">4<span class="plg-tip"><b>Grafik harian</b>Tren Eff dan RFT, serta jumlah line per status tiap hari.</span></a>
                            <i style="height: 30px"></i><i style="height: 30px"></i>
                        </div>
                        <div class="plg-zone" data-spot="ranking">
                            <a href="#plg-ranking" class="plg-number">5<span class="plg-tip"><b>Ranking</b>Urutan line Optimal dan Belum Optimal.</span></a>
                            <i style="--plg-color: #f3c23c; width: 30%; margin: auto"></i><i style="--plg-color: #3db07d"></i><i style="--plg-color: #f2959f"></i>
                        </div>
                        <div class="plg-zone" data-spot="line" style="grid-template-columns: repeat(3, 1fr)">
                            <a href="#plg-line" class="plg-number">6<span class="plg-tip"><b>Grafik per line</b>Eff dan RFT harian tiap line. Klik kartu untuk detail style.</span></a>
                            <i style="--plg-color: #15803d"></i><i style="--plg-color: #1d47b8"></i><i style="--plg-color: #cf2849"></i>
                        </div>
                        <div class="plg-zone" data-spot="map" style="grid-template-columns: 1fr 1fr">
                            <a href="#plg-harimap" class="plg-number">7<span class="plg-tip"><b>Peta harian</b>Status tiap line per hari dalam satu tampilan.</span></a>
                            <i style="--plg-color: #3db07d"></i><i style="--plg-color: #f4cd78"></i><i style="--plg-color: #f4cd78"></i><i style="--plg-color: #f2959f"></i>
                        </div>
                    </div>
                </section>

                <section id="plg-alur">
                    <h6>Alur singkat</h6>
                    <div class="plg-flow">
                        <div><b>Pilih periode &amp; buyer</b><span>awalnya 7 hari terakhir, semua buyer</span></div><i>→</i>
                        <div><b>Atur standar</b><span>batas Eff, RFT, dan minimal hari</span></div><i>→</i>
                        <div><b>Terapkan</b><span>semua angka dihitung ulang</span></div><i>→</i>
                        <div><b>Baca hasil / Export PDF</b><span>ranking, grafik, dan peta harian</span></div>
                    </div>
                </section>

                <section id="plg-filter">
                    <h6>
                        <span>Standar penilaian</span>
                        <button type="button" class="plg-show" data-spot="filter"><i class="fa fa-crosshairs"></i> Tunjukkan di halaman</button>
                    </h6>
                    <table class="table table-sm">
                        <tr><td>1. Pilih periode</td><td>Setelah diterapkan, tanggal menyesuaikan ke hari pertama dan terakhir yang ada output.</td></tr>
                        <tr><td>2. Pilih buyer</td><td>Bisa diketik untuk mencari. Semua angka hanya menghitung output buyer itu. Kalau buyer tidak punya output di periode itu, pilihan kembali ke Semua Buyer.</td></tr>
                        <tr><td>3. Minimal berturut-turut</td><td>Berapa hari kerja berturut-turut sampai hari terakhir line supaya masuk Optimal atau Belum Optimal.</td></tr>
                        <tr><td>4. Standar Optimal</td><td>Batas Eff <b>dan</b> RFT, keduanya harus terpenuhi. Klik tandanya untuk mengganti <b>≥</b> atau <b>&gt;</b>.</td></tr>
                        <tr><td>5. Standar Belum Optimal</td><td>Batas Eff <b>dan</b> RFT, keduanya harus di bawah batas. Klik tandanya untuk mengganti <b>&lt;</b> atau <b>≤</b>.</td></tr>
                        <tr><td>Terapkan</td><td>Aktif kalau ada perubahan. Tidak bisa diklik selama standar bentrok, yaitu satu nilai masuk Optimal dan Belum Optimal sekaligus.</td></tr>
                    </table>
                </section>

                <section id="plg-status">
                    <h6>Arti status</h6>
                    <table class="table table-sm">
                        <tr><td><span class="plg-dot" style="background: #16914f"></span>Optimal</td><td>Memenuhi Standar Optimal. Line masuk kelompok ini kalau Optimal berturut-turut minimal sesuai langkah 3.</td></tr>
                        <tr><td><span class="plg-dot" style="background: #f4cd78"></span>Cukup</td><td>Di antara kedua standar, atau hari berturut-turutnya belum cukup.</td></tr>
                        <tr><td><span class="plg-dot" style="background: #e0395a"></span>Belum Optimal</td><td>Masuk Standar Belum Optimal, berturut-turut minimal sesuai langkah 3.</td></tr>
                    </table>
                    <ul>
                        <li><b>Eff</b> = menit produksi ÷ menit tersedia. <b>RFT</b> = output tanpa defect ÷ total output.</li>
                        <li>Hari berturut-turut dihitung dari hari kerja line itu, jadi hari libur line tidak memutus hitungan.</li>
                    </ul>
                </section>

                <section id="plg-ringkasan">
                    <h6>
                        <span>Ringkasan</span>
                        <button type="button" class="plg-show" data-spot="kpi"><i class="fa fa-crosshairs"></i> Tunjukkan di halaman</button>
                    </h6>
                    <ul>
                        <li>Dua kartu pertama: jumlah line Optimal dan Belum Optimal dari semua line yang ada output.</li>
                        <li><b>Eff periode</b> dan <b>RFT periode</b>: gabungan semua line selama periode.</li>
                        <li>Kalimat di bawahnya menyebut line dengan hari berturut-turut terlama.</li>
                    </ul>
                </section>

                <section id="plg-harian">
                    <h6>
                        <span>Grafik harian</span>
                        <button type="button" class="plg-show" data-spot="daily"><i class="fa fa-crosshairs"></i> Tunjukkan di halaman</button>
                    </h6>
                    <ul>
                        <li><b>Tren Eff dan RFT harian</b>: gabungan semua line per hari.</li>
                        <li><b>Jumlah line per hari</b>: line yang hari itu memenuhi standar, tanpa melihat hari berturut-turut. Line Cukup tidak digambar.</li>
                        <li>Arahkan mouse ke grafik untuk melihat angkanya.</li>
                    </ul>
                </section>

                <section id="plg-ranking">
                    <h6>
                        <span>Ranking performa line</span>
                        <button type="button" class="plg-show" data-spot="ranking"><i class="fa fa-crosshairs"></i> Tunjukkan di halaman</button>
                    </h6>
                    <ul>
                        <li>Podium berisi tiga line Optimal teratas. Line Cukup tidak ditampilkan, tapi tetap dihitung di nomor peringkat.</li>
                        <li>Urutan bisa diganti: <b>Hari Optimal</b> (porsi hari Optimal terbanyak), <b>Eff</b>, atau <b>RFT</b>.</li>
                        <li>Klik satu line untuk membuka detailnya.</li>
                    </ul>
                </section>

                <section id="plg-line">
                    <h6>
                        <span>Grafik per line</span>
                        <button type="button" class="plg-show" data-spot="line"><i class="fa fa-crosshairs"></i> Tunjukkan di halaman</button>
                    </h6>
                    <table class="table table-sm">
                        <tr><td>Warna header</td><td><span class="plg-dot" style="background: #15803d"></span>Optimal &nbsp; <span class="plg-dot" style="background: #1d47b8"></span>Cukup &nbsp; <span class="plg-dot" style="background: #cf2849"></span>Belum Optimal</td></tr>
                        <tr><td>Garis putus-putus</td><td>Hari terakhir leader sebelumnya, saat leader line berganti.</td></tr>
                        <tr><td>Angka merah</td><td>Eff atau RFT hari itu masuk batas Belum Optimal.</td></tr>
                        <tr><td>Klik kartu / tanggal</td><td>Klik kartu untuk detail style seluruh periode, atau klik tanggal di grafik untuk detail hari itu.</td></tr>
                    </table>
                    <ul>
                        <li>Tombol <b>Semua / Optimal / Cukup / Belum Optimal</b> menyaring kartu yang ditampilkan.</li>
                        <li><b>Sembunyikan</b> menutup bagian ini. Pilihannya diingat di browser Anda.</li>
                    </ul>
                </section>

                <section id="plg-harimap">
                    <h6>
                        <span>Peta harian semua line</span>
                        <button type="button" class="plg-show" data-spot="map"><i class="fa fa-crosshairs"></i> Tunjukkan di halaman</button>
                    </h6>
                    <ul>
                        <li>Satu baris per line, satu kotak per hari. Hari dengan status sama disambung jadi satu batang.</li>
                        <li>Strip abu-abu atau garis tipis berarti tidak ada output hari itu.</li>
                        <li>Klik kotak untuk detail hari itu, atau klik nama line untuk detail seluruh periode. Kolom kanan: Eff / RFT periode.</li>
                    </ul>
                </section>

                <section id="plg-export">
                    <h6>
                        <span>Export</span>
                        <button type="button" class="plg-show" data-spot="export"><i class="fa fa-crosshairs"></i> Tunjukkan di halaman</button>
                    </h6>
                    <ul>
                        <li><b>Export PDF</b> membuka dialog cetak browser. Pilih <b>Save as PDF</b> / <b>Simpan sebagai PDF</b>. Isinya mengikuti filter yang sudah diterapkan.</li>
                        <li><b>Export Excel</b> mengunduh format Reward Proposal: line yang Optimal berturut-turut sesuai langkah 3, payment, dan potongannya. Kalau langkah 3 diisi 3, tiap 3 hari berturut-turut dihitung 1 pencapaian. Payment dan amount baru muncul setelah AQL di semua tanggal pencapaiannya diisi.</li>
                    </ul>
                </section>

                <section id="plg-tips">
                    <h6>Tips &amp; FAQ</h6>
                    <dl class="mb-0">
                        <dt>Sudah ganti filter, kenapa angkanya belum berubah?</dt>
                        <dd>Klik <b>Terapkan</b>. Selama label di kanan atas filter bertuliskan "Ada perubahan", angka masih memakai filter sebelumnya.</dd>
                        <dt>Eff line tinggi, kenapa statusnya Cukup?</dt>
                        <dd>RFT-nya mungkin belum memenuhi standar, atau hari Optimal berturut-turutnya belum mencapai minimal.</dd>
                        <dt>Kenapa Eff per buyer beda dengan Leader Sewing?</dt>
                        <dd>Di sini menit tersedia line dibagi sesuai porsi output buyer itu. Untuk Semua Buyer, perhitungannya sama.</dd>
                        <dt>Line sample tidak ada?</dt>
                        <dd>Line sample memang tidak dinilai.</dd>
                        <dt>Data lama dimuat?</dt>
                        <dd>Periode yang panjang butuh waktu lebih lama. Mengganti buyer atau standar tidak memuat ulang data.</dd>
                    </dl>
                </section>
            </div>
        </div>
    </div>
</div>

@push('scripts')
    <script>
        $(document).ready(function () {
            const TOUR_KEY = 'performa_line_tour_seen_{{ Auth::id() }}';
            const guide = $('#performaLineGuide');

            // target = elemen yang disorot, fallback dipakai kalau target sedang disembunyikan
            const STEPS = [
                { key: 'guide', section: 'plg-peta', target: '#btn-guide', title: 'Panduan', text: 'Tombol <b>Panduan</b> membuka halaman bantuan ini kapan saja.' },
                { key: 'filter', section: 'plg-filter', target: '.pl-filter', title: 'Atur standar penilaian', text: 'Pilih periode, buyer, minimal hari, dan batas Eff / RFT, lalu klik <b>Terapkan</b>.' },
                { key: 'kpi', section: 'plg-ringkasan', target: '#kpi', title: 'Ringkasan', text: 'Jumlah line <b>Optimal</b> dan <b>Belum Optimal</b>, serta Eff dan RFT gabungan selama periode.' },
                { key: 'daily', section: 'plg-harian', target: '.pl-chart-row', title: 'Grafik harian', text: 'Tren Eff dan RFT, serta jumlah line per status tiap hari. Arahkan mouse untuk melihat angkanya.' },
                { key: 'ranking', section: 'plg-ranking', target: '#ranking-card', title: 'Ranking performa line', text: 'Urutkan menurut <b>Hari Optimal</b>, <b>Eff</b>, atau <b>RFT</b>. Klik line untuk detailnya.' },
                { key: 'line', section: 'plg-line', target: '#line-charts .pl-line-card', fallback: '#line-card', title: 'Grafik per line', text: 'Warna header: hijau <b>Optimal</b>, biru <b>Cukup</b>, merah <b>Belum Optimal</b>. Klik kartu untuk detail style, atau klik tanggalnya untuk detail hari itu.' },
                { key: 'map', section: 'plg-harimap', target: '#map-card', title: 'Peta harian semua line', text: 'Status tiap line per hari. Klik kotak untuk detail style hari itu.' },
                { key: 'export', section: 'plg-export', target: '#btn-export-pdf', title: 'Export PDF', text: 'Laporan 2 halaman A4 sesuai filter yang sudah diterapkan.' },
            ];

            let activeStep = -1;
            let spotId = 0;
            let isFirstTour = false;
            let tourChecked = false;

            function scrollToSection(id, behavior) {
                document.getElementById(id).scrollIntoView({ behavior: behavior, block: 'start' });
            }

            function clearSpot() {
                spotId++;
                $('.plg-cover, .plg-spot, .plg-label').remove();
                $(window).off('.performaGuide');
            }

            // Tutup sorotan, kembali ke panduan di bagian langkah terakhir
            function closeSpot() {
                const section = isFirstTour ? 'plg-peta' : STEPS[activeStep].section;

                clearSpot();
                activeStep = -1;

                if (isFirstTour) {
                    isFirstTour = false;
                    localStorage.setItem(TOUR_KEY, '1');
                }

                guide.one('shown.bs.modal', () => scrollToSection(section, 'auto')).modal('show');
            }

            function drawSpot(index, target) {
                const step = STEPS[index];
                const isLast = index === STEPS.length - 1;
                const rect = target.getBoundingClientRect();
                const padding = 6;
                const currentSpot = spotId;

                const label = $(`
                    <div class="plg-label">
                        <div class="plg-label-step">
                            <span>Langkah ${index + 1} dari ${STEPS.length}</span>
                            <span class="plg-label-dots">${STEPS.map((item, i) => `<i class="${i === index ? 'is-active' : (i < index ? 'is-done' : '')}"></i>`).join('')}</span>
                        </div>
                        <b>${step.title}</b>
                        <p>${step.text}</p>
                        <div class="plg-label-nav">
                            <button type="button" data-move="-1" ${index ? '' : 'disabled'}>‹ Sebelumnya</button>
                            <button type="button" data-move="1" class="is-primary">${isLast ? 'Selesai ✓' : 'Berikutnya ›'}</button>
                        </div>
                        <small><kbd>←</kbd> <kbd>→</kbd> pindah langkah · <kbd>Esc</kbd>, scroll, atau klik area gelap untuk kembali ke panduan</small>
                    </div>
                `);

                const spot = $('<div class="plg-spot"></div>').css({
                    left: rect.left - padding,
                    top: rect.top - padding,
                    width: rect.width + padding * 2,
                    height: rect.height + padding * 2,
                });

                $('body').append($('<div class="plg-cover"></div>').on('click', closeSpot), spot, label);
                label.on('click', '[data-move]', (event) => moveSpot($(event.currentTarget).data('move')));

                // Di bawah elemen, lalu di atasnya. Kalau dua-duanya tidak muat, di dasar layar
                const height = label.outerHeight();
                let top = window.innerHeight - height - 8;

                if (rect.bottom + 16 + height < window.innerHeight) {
                    top = rect.bottom + 16;
                } else if (rect.top - height - 16 > 8) {
                    top = rect.top - height - 16;
                }

                label.css({
                    left: Math.max(8, Math.min(window.innerWidth - label.outerWidth() - 8, rect.left)),
                    top: top,
                });

                label.find('.is-primary')[0].focus({ preventScroll: true });

                // Scroll dari user baru didengarkan setelah sorotan tampil
                setTimeout(() => {
                    if (currentSpot === spotId) {
                        $(window).on('scroll.performaGuide resize.performaGuide', closeSpot);
                    }
                }, 250);
            }

            function showSpot(index) {
                const step = STEPS[index];
                const target = $(step.target).filter(':visible')[0] || $(step.fallback).filter(':visible')[0];

                clearSpot();
                activeStep = index;

                if (!target) {
                    closeSpot();

                    return;
                }

                const currentSpot = spotId;
                const startTime = performance.now();
                const rect = target.getBoundingClientRect();
                const navbarHeight = $('.main-header').outerHeight() || 0;
                const offset = Math.max(navbarHeight + 16, (window.innerHeight - rect.height) / 2);
                let lastTop = null;
                let stillFrames = 0;

                window.scrollTo({ top: Math.max(0, window.scrollY + rect.top - offset), behavior: 'smooth' });

                // Tunggu scroll berhenti baru pasang sorotan
                (function waitScroll() {
                    if (currentSpot !== spotId) {
                        return;
                    }

                    const top = target.getBoundingClientRect().top;

                    stillFrames = lastTop !== null && Math.abs(top - lastTop) < .5 ? stillFrames + 1 : 0;
                    lastTop = top;

                    if (stillFrames >= 6 || performance.now() - startTime > 2000) {
                        drawSpot(index, target);
                    } else {
                        requestAnimationFrame(waitScroll);
                    }
                })();
            }

            function moveSpot(direction) {
                const next = activeStep + direction;

                if (next >= STEPS.length) {
                    closeSpot();
                } else if (next >= 0) {
                    showSpot(next);
                }
            }

            $('#btn-guide').on('click', () => guide.modal('show'));

            // Nomor / navigasi lompat ke bagiannya, kotak / tombol "Tunjukkan" menyorot di halaman
            guide.on('click', '.plg-number, .plg-nav a', function (event) {
                event.preventDefault();
                event.stopPropagation();
                scrollToSection($(this).attr('href').slice(1), 'smooth');
            });

            guide.on('click', '[data-spot]', function () {
                const index = STEPS.findIndex((step) => step.key === $(this).data('spot'));

                guide.one('hidden.bs.modal', () => showSpot(index)).modal('hide');
            });

            $(document).on('keydown', function (event) {
                if (activeStep < 0 || !$('.plg-spot').length) {
                    return;
                }

                if (event.key === 'Escape') {
                    event.preventDefault();
                    closeSpot();
                } else if (event.key === 'ArrowRight' || event.key === 'ArrowLeft') {
                    event.preventDefault();
                    moveSpot(event.key === 'ArrowRight' ? 1 : -1);
                }
            });

            // Tur otomatis saat pertama kali dibuka user ini (per browser), setelah data pertama tampil
            $(document).on('performa-line:loaded', function () {
                if (tourChecked || localStorage.getItem(TOUR_KEY) === '1') {
                    return;
                }

                tourChecked = true;

                setTimeout(() => {
                    if (activeStep < 0 && !$('.modal.show').length) {
                        isFirstTour = true;
                        showSpot(0);
                    }
                }, 600);
            });
        });
    </script>
@endpush
