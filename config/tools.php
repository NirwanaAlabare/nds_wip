<?php

/*
|--------------------------------------------------------------------------
| Daftar semua tools (dipakai halaman All Tools)
|--------------------------------------------------------------------------
| modules : urut sesuai alur produksi (Marker -> Cutting -> Stocker -> DC -> Sewing -> Umum).
|   route : halaman tools modul, role : role yang boleh akses (sama dengan middleware route-nya).
| tools   : module, section (judul seksi di halaman modul), category (lihat categories),
|   title (HARUS sama dengan judul card di halaman modul, dipakai untuk membuka tool lewat ?tool=),
|   desc, keywords, route (opsional : kalau tool punya halaman sendiri, langsung buka route ini).
|
| Tambah tool baru di halaman tools modul? Tambahkan juga di sini supaya muncul di All Tools.
*/

return [
    'categories' => [
        'modify' => ['label' => 'Ubah Data', 'icon' => 'fa-solid fa-pen-to-square', 'color' => '#2563eb'],
        'reset' => ['label' => 'Reset / Hapus', 'icon' => 'fa-solid fa-rotate-left', 'color' => '#dc2626'],
        'populate' => ['label' => 'Isi / Import', 'icon' => 'fa-solid fa-file-import', 'color' => '#16a34a'],
        'sync' => ['label' => 'Sinkron / Perbaiki', 'icon' => 'fa-solid fa-arrows-rotate', 'color' => '#d97706'],
        'check' => ['label' => 'Cek / Mismatch', 'icon' => 'fa-solid fa-magnifying-glass-chart', 'color' => '#7c3aed'],
        'log' => ['label' => 'Log / Riwayat', 'icon' => 'fa-solid fa-clock-rotate-left', 'color' => '#0891b2'],
        'other' => ['label' => 'Lainnya', 'icon' => 'fa-solid fa-toolbox', 'color' => '#475569'],
    ],

    'modules' => [
        'marker' => ['label' => 'Marker', 'desc' => 'Log aktivitas marker & split size', 'icon' => 'fa-solid fa-marker', 'route' => 'marker-tools', 'role' => 'marker'],
        'cutting' => ['label' => 'Cutting', 'desc' => 'Form cut, roll, saldo cutting & logs', 'icon' => 'fa-solid fa-scissors', 'route' => 'cutting-tools', 'role' => 'superadmin'],
        'stocker' => ['label' => 'Stocker', 'desc' => 'Reset, import & cek stocker', 'icon' => 'fa-solid fa-ticket', 'route' => 'stocker-tools', 'role' => 'superadmin'],
        'dc' => ['label' => 'DC', 'desc' => 'DC IN, loading line & numbering', 'icon' => 'fa-solid fa-boxes-stacked', 'route' => 'dc-tools', 'role' => 'superadmin'],
        'sewing' => ['label' => 'Sewing', 'desc' => 'Output, defect, reject & master plan', 'icon' => 'fa-solid fa-shirt', 'route' => 'sewing-tools', 'role' => 'superadmin'],
        'general' => ['label' => 'Umum', 'desc' => 'Master SB, order, lock & adjustment', 'icon' => 'fa-solid fa-screwdriver-wrench', 'route' => 'general-tools', 'role' => 'superadmin'],
    ],

    'tools' => [
        // ===== MARKER =====
        ['module' => 'marker', 'section' => 'Marker Tools', 'category' => 'log', 'title' => 'Activity Log Marker', 'desc' => 'Lihat & export riwayat aktivitas marker.', 'keywords' => 'log riwayat history aktivitas marker export'],
        ['module' => 'marker', 'section' => 'Marker Tools', 'category' => 'modify', 'title' => 'Split Size', 'desc' => 'Pecah size marker menjadi sub size (import / manual).', 'keywords' => 'split pecah size sub size marker import'],

        // ===== CUTTING =====
        ['module' => 'cutting', 'section' => 'Modify Data', 'category' => 'modify', 'title' => 'Modify Form Ratio', 'desc' => 'Ubah ratio per size pada form cutting.', 'keywords' => 'ubah edit form ratio rasio size ukuran'],
        ['module' => 'cutting', 'section' => 'Modify Data', 'category' => 'modify', 'title' => 'Modify Form Marker', 'desc' => 'Ganti marker yang dipakai form cutting.', 'keywords' => 'ubah edit ganti form marker'],
        ['module' => 'cutting', 'section' => 'Modify Data', 'category' => 'modify', 'title' => 'Modify Form Group', 'desc' => 'Ubah group / shade roll pada form cutting.', 'keywords' => 'ubah edit form group shade'],
        ['module' => 'cutting', 'section' => 'Synchronize Data', 'category' => 'sync', 'title' => 'Fix Roll Qty', 'desc' => 'Perbaiki qty & sisa kain roll yang tidak sesuai.', 'keywords' => 'fix perbaiki roll qty sisa kain fabric sync'],
        ['module' => 'cutting', 'section' => 'Synchronize Data', 'category' => 'sync', 'title' => 'Sync Roll Qty', 'desc' => 'Hitung ulang qty roll dari urutan pemakaiannya lalu sesuaikan scanned item.', 'keywords' => 'sync sinkron roll qty chain rantai fix chained barcode hitung ulang'],
        ['module' => 'cutting', 'section' => 'Synchronize Data', 'category' => 'reset', 'title' => 'Delete Redundant', 'desc' => 'Hapus data roll yang tercatat dobel.', 'keywords' => 'hapus delete roll double duplikat redundant'],
        ['module' => 'cutting', 'section' => 'Populate Data', 'category' => 'populate', 'title' => 'Import Cutting Manual', 'desc' => 'Import data cutting dari file Excel.', 'keywords' => 'import upload excel cutting manual'],
        ['module' => 'cutting', 'section' => 'Populate Data', 'category' => 'populate', 'title' => 'Inject Saldo Awal Cutting', 'desc' => 'Isi saldo awal stok cutting (pcs).', 'keywords' => 'inject import saldo awal cutting stok'],
        ['module' => 'cutting', 'section' => 'Populate Data', 'category' => 'populate', 'title' => 'Inject Saldo Awal Cutting Detail', 'desc' => 'Isi saldo awal stok cutting per detail.', 'keywords' => 'inject import saldo awal cutting detail stok'],
        ['module' => 'cutting', 'section' => 'Populate Data', 'category' => 'sync', 'title' => 'Regenerate Form Cut Output', 'desc' => 'Generate ulang output per group / size / part form cutting.', 'keywords' => 'regenerate generate ulang form cut output'],
        ['module' => 'cutting', 'section' => 'Populate Data', 'category' => 'other', 'title' => 'Rekap Fabric Barcode', 'desc' => 'Buat rekap barcode roll kain.', 'keywords' => 'rekap laporan fabric barcode roll kain'],
        ['module' => 'cutting', 'section' => 'Mismatch', 'category' => 'check', 'title' => 'Form Cut Piece Empty Size', 'desc' => 'Cek form cut piece yang size-nya kosong.', 'keywords' => 'cek check form cut piece size kosong empty', 'route' => 'check-empty-piece-detail'],
        ['module' => 'cutting', 'section' => 'Logs', 'category' => 'log', 'title' => 'Logs Cutting', 'desc' => 'Riwayat perubahan form cutting, cut piece, scanned item & form reject (bisa restore).', 'keywords' => 'logs log history riwayat cutting piece scanned item roll barcode reject restore', 'route' => 'logs-cutting'],
        ['module' => 'cutting', 'section' => 'Logs', 'category' => 'reset', 'title' => 'Restore from Log', 'desc' => 'Kembalikan data cutting dari log.', 'keywords' => 'restore kembalikan undo logs log'],
        ['module' => 'cutting', 'section' => 'Logs', 'category' => 'log', 'title' => 'Logs Method', 'desc' => 'Riwayat metode pilih barang.', 'keywords' => 'logs log history riwayat method metode'],

        // ===== STOCKER =====
        ['module' => 'stocker', 'section' => 'Reset Stocker', 'category' => 'reset', 'title' => 'Reset Stocker Form', 'desc' => 'Hapus semua stocker dari satu form.', 'keywords' => 'reset hapus stocker form'],
        ['module' => 'stocker', 'section' => 'Reset Stocker', 'category' => 'reset', 'title' => 'Reset Stocker by ID', 'desc' => 'Hapus stocker tertentu berdasarkan ID.', 'keywords' => 'reset hapus stocker id'],
        ['module' => 'stocker', 'section' => 'Reset Stocker', 'category' => 'reset', 'title' => 'Reset Redundant Stocker', 'desc' => 'Hapus stocker yang dobel.', 'keywords' => 'reset hapus stocker double duplikat redundant'],
        ['module' => 'stocker', 'section' => 'Reset Stocker', 'category' => 'reset', 'title' => 'Reset Stocker Additional', 'desc' => 'Batalkan stocker tambahan (additional).', 'keywords' => 'reset undo hapus stocker additional tambahan'],
        ['module' => 'stocker', 'section' => 'Reset Stocker', 'category' => 'reset', 'title' => 'Reset Modify Size Qty', 'desc' => 'Batalkan modify size qty pada form.', 'keywords' => 'reset undo modify size qty'],
        ['module' => 'stocker', 'section' => 'Reset Stocker', 'category' => 'reset', 'title' => 'Reset Separate Stocker', 'desc' => 'Batalkan pemisahan (separate) stocker.', 'keywords' => 'reset undo separate pisah stocker'],
        ['module' => 'stocker', 'section' => 'Reset Stocker', 'category' => 'log', 'title' => 'Log Reset Stocker', 'desc' => 'Lihat log reset stocker form & restore baris yang terhapus.', 'keywords' => 'log riwayat history reset hapus stocker form restore kembalikan', 'route' => 'reset-stocker-form-log'],
        ['module' => 'stocker', 'section' => 'Restore Data', 'category' => 'log', 'title' => 'Log Aktivitas Stocker', 'desc' => 'Riwayat perubahan data stocker (kolom, nilai lama & baru, user) dari activity log.', 'keywords' => 'log riwayat history activity aktivitas perubahan stocker', 'route' => 'stocker-activity-log'],
        ['module' => 'stocker', 'section' => 'Restore Data', 'category' => 'reset', 'title' => 'Restore Stocker Log', 'desc' => 'Kembalikan data stocker dari log.', 'keywords' => 'restore kembalikan undo stocker logs log'],
        ['module' => 'stocker', 'section' => 'Modify Data', 'category' => 'modify', 'title' => 'Modify Part Split', 'desc' => 'Atur part split (sekuen baru mulai dari form tertentu).', 'keywords' => 'ubah edit part split pisah'],
        ['module' => 'stocker', 'section' => 'Populate Data', 'category' => 'populate', 'title' => 'Import Stocker Manual', 'desc' => 'Import stocker beserta transaksinya dari Excel.', 'keywords' => 'import upload excel stocker manual'],
        ['module' => 'stocker', 'section' => 'Populate Data', 'category' => 'reset', 'title' => 'Check & Undo Import Stocker Manual', 'desc' => 'Cek & batalkan hasil import stocker manual.', 'keywords' => 'check undo batal hapus import stocker manual'],
        ['module' => 'stocker', 'section' => 'Populate Data', 'category' => 'populate', 'title' => 'Inject Stocker Range', 'desc' => 'Tambah range stocker manual (part, size, ratio, qty ply, range).', 'keywords' => 'inject stocker range awal akhir qty ply'],
        ['module' => 'stocker', 'section' => 'Populate Data', 'category' => 'modify', 'title' => 'Rearrange Stocker Group', 'desc' => 'Atur ulang urutan group stocker.', 'keywords' => 'atur ulang urutan stocker group rearrange'],
        ['module' => 'stocker', 'section' => 'Populate Data', 'category' => 'sync', 'title' => 'Recalculate Stocker', 'desc' => 'Hitung ulang qty transaksi stocker.', 'keywords' => 'recalculate hitung ulang stocker transaksi qty'],
        ['module' => 'stocker', 'section' => 'Mismatch Data', 'category' => 'check', 'title' => 'Check Cancel Stocker', 'desc' => 'Cek stocker yang ter-cancel.', 'keywords' => 'cek check stocker cancel batal', 'route' => 'check-cancel-stocker'],
        ['module' => 'stocker', 'section' => 'Mismatch Data', 'category' => 'check', 'title' => 'Check Mismatch Part Stocker', 'desc' => 'Cek stocker yang part-nya tidak sesuai.', 'keywords' => 'cek check mismatch selisih part stocker', 'route' => 'check-mismatch-part-stocker'],
        ['module' => 'stocker', 'section' => 'Mismatch Data', 'category' => 'check', 'title' => 'Check Mismatch Order Stocker', 'desc' => 'Cek stocker yang order / WS-nya tidak sesuai.', 'keywords' => 'cek check mismatch selisih order ws stocker', 'route' => 'check-missmatched-order-stocker'],
        ['module' => 'stocker', 'section' => 'Mismatch Data', 'category' => 'check', 'title' => 'Check Stocker Without Form', 'desc' => 'Cek stocker yang tidak punya form.', 'keywords' => 'cek check stocker tanpa form tidak valid', 'route' => 'check-stocker-tidak-valid'],
        ['module' => 'stocker', 'section' => 'Mismatch Data', 'category' => 'check', 'title' => 'Check Stocker Sequence', 'desc' => 'Cek urutan / year sequence stocker.', 'keywords' => 'cek check stocker sequence urutan year numbering', 'route' => 'check-stocker-by-filter'],

        // ===== DC =====
        ['module' => 'dc', 'section' => 'Modify Data', 'category' => 'modify', 'title' => 'Modify DC Qty', 'desc' => 'Ubah qty DC stocker.', 'keywords' => 'ubah edit dc qty', 'route' => 'modify-dc-qty'],
        ['module' => 'dc', 'section' => 'Modify Data', 'category' => 'modify', 'title' => 'Modify Loading Line', 'desc' => 'Ubah data loading line.', 'keywords' => 'ubah edit loading line', 'route' => 'modify-loading-line'],
        ['module' => 'dc', 'section' => 'Modify Data', 'category' => 'modify', 'title' => 'Modify Year Sequence', 'desc' => 'Ubah year sequence / numbering.', 'keywords' => 'ubah edit year sequence urutan numbering', 'route' => 'modify-year-sequence'],
        ['module' => 'dc', 'section' => 'Modify Data', 'category' => 'reset', 'title' => 'Modify DC IN', 'desc' => 'Ubah / batalkan DC IN stocker.', 'keywords' => 'ubah edit undo dc in'],
        ['module' => 'dc', 'section' => 'Synchronize Data', 'category' => 'sync', 'title' => 'Fix Empty Order Loading', 'desc' => 'Perbaiki loading yang order-nya kosong.', 'keywords' => 'fix perbaiki loading order kosong empty'],
        ['module' => 'dc', 'section' => 'Synchronize Data', 'category' => 'sync', 'title' => 'Fix Redundant Loading Plan', 'desc' => 'Perbaiki loading plan yang dobel.', 'keywords' => 'fix perbaiki loading plan double duplikat redundant'],
        ['module' => 'dc', 'section' => 'Synchronize Data', 'category' => 'check', 'title' => 'Check Incomplete Transaction', 'desc' => 'Cek transaksi DC yang tidak lengkap.', 'keywords' => 'cek check transaksi tidak lengkap orphan incomplete', 'route' => 'check-orphan-transaction'],
        ['module' => 'dc', 'section' => 'Synchronize Data', 'category' => 'other', 'title' => 'Mulai Rekap DC', 'desc' => 'Jalankan rekap data DC.', 'keywords' => 'rekap laporan dc'],

        // ===== SEWING =====
        ['module' => 'sewing', 'section' => 'Modify Data', 'category' => 'modify', 'title' => 'Modify Output', 'desc' => 'Ubah / undo output RFT, defect, reject.', 'keywords' => 'ubah edit output rft defect reject qr undo'],
        ['module' => 'sewing', 'section' => 'Modify Data', 'category' => 'modify', 'title' => 'Modify Defect In Out', 'desc' => 'Ubah / undo defect in out (spotcleaning, mending).', 'keywords' => 'ubah edit defect spotcleaning mending in out qr'],
        ['module' => 'sewing', 'section' => 'Modify Data', 'category' => 'modify', 'title' => 'Modify Reject In Out', 'desc' => 'Ubah / undo reject in out.', 'keywords' => 'ubah edit reject in out qr qcreject'],
        ['module' => 'sewing', 'section' => 'Modify Data', 'category' => 'modify', 'title' => 'Modify Secondary', 'desc' => 'Ubah output secondary / proses tambahan.', 'keywords' => 'ubah edit secondary proses finishing proses tambahan qr'],
        ['module' => 'sewing', 'section' => 'Modify Data', 'category' => 'modify', 'title' => 'Modify Packing PO', 'desc' => 'Ubah PO output packing.', 'keywords' => 'ubah edit output packing po', 'route' => 'modify-packing-po'],
        ['module' => 'sewing', 'section' => 'Modify Data', 'category' => 'populate', 'title' => 'Inject Mutasi Sewing', 'desc' => 'Tambah saldo mutasi WIP sewing.', 'keywords' => 'inject tambah mutasi saldo wip sewing', 'route' => 'inject-mutasi-sewing'],
        ['module' => 'sewing', 'section' => 'Transfer Data', 'category' => 'modify', 'title' => 'Transfer Output', 'desc' => 'Pindahkan output ke line lain.', 'keywords' => 'transfer pindah output line', 'route' => 'sewing-transfer-output'],
        ['module' => 'sewing', 'section' => 'Transfer Data', 'category' => 'modify', 'title' => 'Line Migration', 'desc' => 'Pindahkan master plan antar line.', 'keywords' => 'migrasi pindah line master plan', 'route' => 'line-migration'],
        ['module' => 'sewing', 'section' => 'Incomplete Data', 'category' => 'sync', 'title' => 'Fix Gambar Master Plan', 'desc' => 'Perbaiki gambar master plan.', 'keywords' => 'fix gambar foto image master plan'],
        ['module' => 'sewing', 'section' => 'Refresh Rekap', 'category' => 'sync', 'title' => 'Refresh Mutasi WIP', 'desc' => 'Refresh rekap mutasi WIP.', 'keywords' => 'refresh update rekap mutasi wip'],
        ['module' => 'sewing', 'section' => 'Refresh Rekap', 'category' => 'sync', 'title' => 'Refresh Rekap Reject Out', 'desc' => 'Refresh rekap QC reject out.', 'keywords' => 'refresh update rekap qc reject out qcreject'],
        ['module' => 'sewing', 'section' => 'Check Data', 'category' => 'check', 'title' => 'Check Mismatched Master Plan', 'desc' => 'Cek output yang master plan-nya tidak sesuai.', 'keywords' => 'cek check mismatch master plan output selisih', 'route' => 'check-output-master-plan'],
        ['module' => 'sewing', 'section' => 'History', 'category' => 'log', 'title' => 'List Output Undo', 'desc' => 'Riwayat undo output.', 'keywords' => 'history riwayat undo output log', 'route' => 'undo-output-list'],
        ['module' => 'sewing', 'section' => 'History', 'category' => 'log', 'title' => 'List Undo Packing PO', 'desc' => 'Riwayat undo packing PO.', 'keywords' => 'history riwayat undo packing po log', 'route' => 'undo-packing-po-list'],
        ['module' => 'sewing', 'section' => 'Misc', 'category' => 'other', 'title' => 'Print Line Label', 'desc' => 'Cetak label line (PDF).', 'keywords' => 'print cetak label line pdf'],

        // ===== GENERAL =====
        ['module' => 'general', 'section' => 'General', 'category' => 'sync', 'title' => 'Update Master SB', 'desc' => 'Sinkron master worksheet dari Signalbit.', 'keywords' => 'update sync master sb ws worksheet'],
        ['module' => 'general', 'section' => 'General', 'category' => 'modify', 'title' => 'Update General Order Info', 'desc' => 'Ubah info order (WS) secara umum.', 'keywords' => 'update ubah edit general order info ws'],
        ['module' => 'general', 'section' => 'General', 'category' => 'modify', 'title' => 'Update General Order Color', 'desc' => 'Ubah warna order secara umum.', 'keywords' => 'update ubah edit general order color warna'],
        ['module' => 'general', 'section' => 'General', 'category' => 'check', 'title' => 'Track Worksheet', 'desc' => 'Lacak alur worksheet dari marker sampai output.', 'keywords' => 'track lacak worksheet ws', 'route' => 'track-ws'],
        ['module' => 'general', 'section' => 'General', 'category' => 'populate', 'title' => 'Inject Adjustment', 'desc' => 'Tambah adjustment / penyesuaian qty.', 'keywords' => 'inject tambah adjustment penyesuaian', 'route' => 'inject-adjustment'],
        ['module' => 'general', 'section' => 'General', 'category' => 'modify', 'title' => 'Switching Adjustment', 'desc' => 'Pindah / tukar qty antar order.', 'keywords' => 'switch pindah tukar adjustment', 'route' => 'switching'],
        ['module' => 'general', 'section' => 'General', 'category' => 'modify', 'title' => 'Switch Transaction SO Det', 'desc' => 'Pindah transaksi ke SO det / size lain.', 'keywords' => 'switch pindah tukar transaksi so det size', 'route' => 'switch-so-det'],
        ['module' => 'general', 'section' => 'General', 'category' => 'other', 'title' => 'Lock', 'desc' => 'Kunci modul / periode.', 'keywords' => 'lock kunci', 'route' => 'lock'],
        ['module' => 'general', 'section' => 'General', 'category' => 'other', 'title' => 'Lock Transaction', 'desc' => 'Kunci transaksi.', 'keywords' => 'lock kunci transaksi', 'route' => 'lock-transaction'],
        ['module' => 'general', 'section' => 'General', 'category' => 'other', 'title' => 'ERD Designer', 'desc' => 'Desain & lihat diagram tabel database.', 'keywords' => 'erd designer diagram database tabel', 'route' => 'erd'],
        ['module' => 'general', 'section' => 'General', 'category' => 'other', 'title' => 'Work Tracker', 'desc' => 'Catat & pantau pekerjaan.', 'keywords' => 'work tracker pekerjaan task', 'route' => 'work-tracker'],
        ['module' => 'general', 'section' => 'General', 'category' => 'other', 'title' => 'Action Points', 'desc' => 'Daftar poin tindakan / task.', 'keywords' => 'action points poin tindakan task', 'route' => 'action-points'],
    ],
];
