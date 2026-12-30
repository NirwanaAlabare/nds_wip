<?php

namespace App\Http\Controllers\Cutting;

use App\Http\Controllers\Controller;
use PDF;

class PanduanCuttingController extends Controller
{
    public function index()
    {
        return view('panduan.index', ['page' => '', 'brandRoute' => 'all-tools', 'containerFluid' => true, 'nama' => 'Cutting', 'groups' => $this->groups()]);
    }

    public function exportPdf()
    {
        $pdf = PDF::loadView('panduan.pdf', ['nama' => 'Cutting', 'groups' => $this->groups()])->setPaper('a4', 'portrait');

        return $pdf->download('panduan-cutting.pdf');
    }

    /**
     * Isi panduan per menu navbar Cutting. Tampilannya memakai view panduan bersama (views/panduan),
     * susunan datanya dijelaskan di PanduanSewingController::groups()
     */
    private function groups()
    {
        return [
            ['id' => 'process', 'nama' => 'Process', 'menus' => $this->menuProcess()],
            ['id' => 'plan', 'nama' => 'Plan', 'menus' => $this->menuPlan()],
            ['id' => 'completed', 'nama' => 'Completed', 'menus' => $this->menuCompleted()],
            ['id' => 'roll', 'nama' => 'Roll', 'menus' => $this->menuRoll()],
            ['id' => 'report', 'nama' => 'Report', 'menus' => $this->menuReport()],
            ['id' => 'piping', 'nama' => 'Piping', 'menus' => $this->menuPiping()],
            ['id' => 'reject', 'nama' => 'Reject', 'menus' => $this->menuReject()],
            ['id' => 'lainnya', 'nama' => 'Lainnya', 'menus' => $this->menuLainnya()],
        ];
    }

    private function menuProcess()
    {
        return [
            [
                'id' => 'spreading',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'Spreading',
                'icon' => 'fa-solid fa-scroll',
                'route' => 'spreading',
                'fungsi' => 'Membuat form cutting dari marker, lalu menentukan meja dan tanggal plan-nya.',
                'sumber' => [
                    ['Pilihan marker', 'Menu Marker', ['marker_input', 'marker_input_detail']],
                    ['Pilihan meja', 'User dengan tipe meja', ['users']],
                    ['Jumlah lembar yang sudah digelar', 'Menu Form Cutting', ['form_cut_input_detail']],
                ],
                'simpan' => 'Klik tombol tambah (+), pilih No. WS dan No. Marker, isi Qty Ply Cutting, lalu klik SIMPAN. Setelah itu klik Ubah Alokasi Form di daftar untuk mengisi meja, tanggal plan, dan Approve.',
                'tabel_simpan' => ['form_cut_input', 'cutting_plan'],
                'dipakai' => 'Form Cutting dan Daily Cutting Plan.',
                'hitung' => [
                    'Total Form = Qty Ply Marker ÷ Qty Ply Cutting, dibulatkan ke atas.',
                    'Tarik Sisa Ply: sisa lembar yang tidak genap dimasukkan ke form terakhir.',
                ],
                'catatan' => [
                    'Form baru bisa dikerjakan setelah mejanya diisi dan sudah di-approve.',
                    'Meja dan hapus hanya tersedia selama status masih SPREADING.',
                    'Status form hanya bisa diubah oleh superadmin.',
                ],
            ],
            [
                'id' => 'penerimaan-cutting',
                'warna' => '#059669',
                'latar' => '#ecfdf5',
                'nama' => 'Penerimaan Fabric Cutting',
                'icon' => 'fa-solid fa-tape',
                'route' => 'penerimaan-cutting',
                'fungsi' => 'Mencatat roll kain yang diterima cutting dari gudang.',
                'sumber' => [
                    ['Roll yang keluar dari gudang', 'Pengeluaran gudang fabric dengan tujuan Production - Cutting', ['whs_bppb_h', 'whs_bppb_det']],
                    ['Nama dan warna kain', 'Data master item', ['masteritem']],
                ],
                'simpan' => 'Klik tombol tambah (+), lalu scan barcode roll. Setiap scan langsung tersimpan dengan tanggal terima hari ini.',
                'tabel_simpan' => ['penerimaan_cutting'],
                'dipakai' => 'Scan roll di form cutting, serta laporan mutasi fabric.',
                'hitung' => [
                    'Satuan yard diubah ke meter: Qty × 0,9144. Satuan lain tidak diubah.',
                ],
                'catatan' => [
                    'Roll yang sudah diterima tidak disimpan dua kali.',
                    'Roll dengan tanggal BPPB sesudah hari ini belum bisa diterima.',
                    'Tampilan scan yang baru hanya mengenali BPPB mulai 1 Oktober 2026.',
                    'Yang bisa diubah hanya tanggal terimanya. Hapus hanya untuk superadmin.',
                ],
            ],
            [
                'id' => 'form-cutting',
                'warna' => '#c2410c',
                'latar' => '#fff7ed',
                'nama' => 'Form Cutting',
                'icon' => 'fa-solid fa-scissors',
                'route' => 'form-cut-input',
                'fungsi' => 'Mengerjakan form cutting di meja: mencatat ukuran aktual, roll yang dipakai, dan jumlah lembar gelaran.',
                'sumber' => [
                    ['Daftar form', 'Menu Spreading dan Daily Cutting Plan', ['form_cut_input', 'cutting_plan']],
                    ['Data marker', 'Menu Marker', ['marker_input', 'marker_input_detail']],
                    ['Roll yang discan', 'Penerimaan Fabric Cutting', ['penerimaan_cutting', 'scanned_item']],
                ],
                'simpan' => 'Klik tombol proses di daftar, mulai pengerjaan, isi ukuran aktual, lalu scan roll dan isi pemakaiannya satu per satu. Setelah semua roll selesai, isi operator dan selesaikan form.',
                'tabel_simpan' => ['form_cut_input', 'form_cut_input_detail', 'scanned_item'],
                'dipakai' => 'Completed Form, pembuatan stocker, dan laporan cutting.',
                'hitung' => [
                    'Total pemakaian roll = (Panjang aktual × Lembar gelaran) + Sambungan roll + Sisa gelaran + Kepala kain + Sisa tidak bisa + Reject + Piping.',
                    'Short Roll = Total pemakaian + Sambungan + Sisa kain – Qty roll. Hasil minus berarti kain kurang.',
                    'Cons. aktual = (Total kain – Sisa kain) ÷ (Total lembar × Total ratio).',
                ],
                'catatan' => [
                    'User meja hanya melihat form untuk mejanya sendiri.',
                    'Form bisa terkunci, misalnya karena short roll lebih dari 2%. Untuk lanjut, perlu username dan password yang berwenang.',
                    'Form tidak bisa diselesaikan kalau roll sambungannya belum diisi.',
                    'Tombol Manual dipakai untuk membuat form tanpa melalui Spreading.',
                ],
            ],
            [
                'id' => 'form-pieces',
                'warna' => '#7c3aed',
                'latar' => '#f5f3ff',
                'nama' => 'Form Pieces',
                'icon' => 'fa-solid fa-shirt',
                'route' => 'cutting-piece',
                'fungsi' => 'Mencatat cutting untuk bahan yang dihitung per potong (PCS), bukan per meter.',
                'sumber' => [
                    ['Pilihan WS, color, dan size', 'Data order', ['act_costing', 'so_det', 'master_sb_ws']],
                    ['Item yang discan', 'Roll atau barang yang diterima cutting', ['scanned_item']],
                ],
                'simpan' => 'Klik tombol tambah (+), isi data order dan operator, scan atau pilih item, lalu isi group dan qty per size. Terakhir, selesaikan formnya.',
                'tabel_simpan' => ['form_cut_piece', 'form_cut_piece_detail', 'form_cut_piece_detail_size'],
                'dipakai' => 'Pembuatan stocker dan laporan cutting.',
                'catatan' => [
                    'Hanya untuk item yang satuan Cons. WS-nya PCS dan nilainya lebih dari 0.',
                    'Form pada periode yang sudah ditutup tidak bisa diubah.',
                    'Hapus hanya untuk superadmin.',
                ],
            ],
            [
                'id' => 'form-scrap',
                'warna' => '#0891b2',
                'latar' => '#ecfeff',
                'nama' => 'Form Scrap',
                'icon' => 'fa-solid fa-bars-staggered',
                'route' => 'cutting-scrap',
                'fungsi' => 'Mencatat part yang dipotong dari kain scrap, lengkap dengan size dan qty-nya.',
                'sumber' => [
                    ['Pilihan part', 'Menu Part', ['part_detail', 'master_part']],
                    ['Data roll', 'Roll yang pernah discan di cutting', ['scanned_item']],
                    ['Size', 'Data order', ['master_sb_ws']],
                ],
                'simpan' => 'Klik tombol tambah (+), isi WS, color, panel, dan part, verifikasi operator, pilih roll, lalu isi qty per size. Ulangi untuk roll berikutnya, kemudian selesaikan form.',
                'tabel_simpan' => ['form_cut_scrap', 'form_cut_scrap_detail', 'form_cut_scrap_part', 'form_cut_scrap_size'],
                'dipakai' => 'Kolom Scrap di Proses Output dan Mutasi WIP Cutting Detail.',
                'catatan' => [
                    'Qty size disimpan sama untuk setiap part yang dipilih.',
                    'Part tidak bisa diganti lagi kalau sudah ada roll yang tersimpan.',
                    'Minimal satu roll harus lengkap sebelum form diselesaikan.',
                    'Ubah dan hapus hanya untuk superadmin.',
                ],
            ],
            [
                'id' => 'form-piping',
                'warna' => '#db2777',
                'latar' => '#fdf2f8',
                'nama' => 'Piping',
                'icon' => 'fa-solid fa-paperclip',
                'route' => 'form-cut-piping',
                'fungsi' => 'Mencatat kain roll yang dipakai untuk piping.',
                'sumber' => [
                    ['Data roll', 'Roll yang diterima cutting', ['penerimaan_cutting', 'scanned_item']],
                    ['Cons. piping', 'Marker dengan WS, color, dan panel yang sama', ['marker_input']],
                ],
                'simpan' => 'Klik tombol tambah (+), scan roll, pilih WS, color, dan panel, isi Piping dan Qty Sisa, lalu klik SIMPAN.',
                'tabel_simpan' => ['form_cut_piping', 'scanned_item'],
                'dipakai' => 'Manajemen Roll dan laporan mutasi fabric.',
                'hitung' => [
                    'Short Roll = (Piping + Qty Sisa) – Qty Roll.',
                ],
                'catatan' => [
                    'Kalau data dihapus, qty roll dikembalikan.',
                    'Data pada periode yang sudah ditutup tidak bisa dihapus.',
                    'Berbeda dengan grup menu Piping, yang mengatur hasil roll piping sampai dikirim ke line.',
                ],
            ],
            [
                'id' => 'switching',
                'warna' => '#4f46e5',
                'latar' => '#eef2ff',
                'nama' => 'Switching',
                'icon' => 'fa-solid fa-shuffle',
                'route' => 'cutting-switching',
                'fungsi' => 'Memindahkan qty hasil cutting dari satu form ke form lain, misalnya beda size.',
                'sumber' => [
                    ['Qty hasil cutting', 'Form cutting yang sudah selesai', ['form_cut_input_detail_output', 'form_cut_input']],
                    ['Riwayat perpindahan', 'Transfer yang pernah disimpan', ['form_cut_input_detail_output_logs']],
                ],
                'simpan' => 'Klik tombol tambah, pilih form asal, lalu tentukan form tujuan, size, group, dan qty yang dipindah.',
                'tabel_simpan' => ['form_cut_input_detail_output', 'form_cut_input_detail_output_logs'],
                'dipakai' => 'Kolom Switching In dan Switching Out di laporan output cutting.',
                'hitung' => [
                    'Qty form asal berkurang dan qty form tujuan bertambah sebesar qty yang dipindah.',
                ],
                'catatan' => [
                    'Form asal dan tujuan harus sudah selesai dan belum punya stocker untuk size itu.',
                    'Transfer bisa dibatalkan selama stocker belum dibuat dan periode belum ditutup.',
                    'Form yang sudah ada transfernya tidak bisa diubah lagi di Completed Form.',
                ],
            ],
        ];
    }

    private function menuPlan()
    {
        return [
            [
                'id' => 'cut-plan',
                'warna' => '#0f766e',
                'latar' => '#f0fdfa',
                'nama' => 'Daily Cutting Plan',
                'icon' => 'fa-solid fa-map',
                'route' => 'cut-plan',
                'fungsi' => 'Mengatur form cutting yang akan dikerjakan pada tanggal tertentu.',
                'sumber' => [
                    ['Daftar form', 'Menu Spreading', ['form_cut_input']],
                    ['Data marker', 'Menu Marker', ['marker_input']],
                ],
                'simpan' => 'Klik tombol Atur Cutting Plan, pilih tanggal, lalu masukkan form yang akan dikerjakan. Untuk mengatur meja dan approve, klik Ubah Cutting Plan pada tanggal yang dituju.',
                'tabel_simpan' => ['cutting_plan', 'form_cut_input'],
                'dipakai' => 'Form Cutting.',
                'catatan' => [
                    'No. Plan mengikuti tanggalnya, jadi satu tanggal punya satu nomor plan.',
                    'Form yang sama tidak masuk dua kali di tanggal yang sama.',
                    'Daftar bisa diunduh dengan tombol Export Excel.',
                ],
            ],
        ];
    }

    private function menuCompleted()
    {
        return [
            [
                'id' => 'completed-form',
                'warna' => '#059669',
                'latar' => '#ecfdf5',
                'nama' => 'Completed Form',
                'icon' => 'fa-solid fa-check-to-slot',
                'route' => 'manage-cutting',
                'fungsi' => 'Melihat dan mengoreksi form cutting yang sudah selesai.',
                'sumber' => [
                    ['Form yang sudah selesai', 'Menu Form Cutting', ['form_cut_input', 'form_cut_input_detail']],
                    ['Data marker', 'Menu Marker', ['marker_input', 'marker_input_detail']],
                    ['Tanggal plan', 'Menu Daily Cutting Plan', ['cutting_plan']],
                ],
                'simpan' => 'Atur tanggal selesai atau isi ID Roll, lalu buka form dari daftar. Di dalamnya bisa mengoreksi meja, waktu, dan pemakaian roll.',
                'tabel_simpan' => ['form_cut_input', 'form_cut_input_detail', 'scanned_item'],
                'dipakai' => 'Pembuatan stocker dan laporan cutting.',
                'catatan' => [
                    'Form yang sudah punya stocker umumnya hanya bisa dikoreksi superadmin.',
                    'Form yang sudah ada transfer switching tidak bisa diubah pemakaian roll-nya.',
                    'Waktu mulai dan selesai tidak bisa dipindah ke periode yang sudah ditutup.',
                ],
            ],
            [
                'id' => 'proses-output',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'Proses Output',
                'icon' => 'fa-solid fa-chart-column',
                'route' => 'proses-output',
                'fungsi' => 'Membandingkan hasil cutting tiap panel dengan qty order, per WS, color, dan size.',
                'sumber' => [
                    ['Hasil cutting', 'Form cutting, form pieces, dan form ganti reject', ['form_cut_input', 'form_cut_piece', 'form_cut_reject']],
                    ['Scrap', 'Menu Form Scrap', ['form_cut_scrap']],
                    ['Switching', 'Menu Switching', ['form_cut_input_detail_output_logs']],
                    ['Adjustment', 'WIP Adjustment bagian cutting', ['wip_adjustment']],
                    ['Qty order', 'Master SO PPIC', ['ppic_master_so']],
                ],
                'simpan' => 'Pilih Buyer atau WS, persempit dengan Style, Color, atau Size bila perlu, lalu klik tombol cari. Tombol Export Excel mengunduh data sesuai filter.',
                'hitung' => [
                    'Output = Form + Scrap – Switching Out + Switching In + Adjustment.',
                    'Output Set = output panel yang paling kecil di baris itu.',
                    'Balance = Output Set – Qty Order. Minus berarti masih kurang.',
                ],
                'catatan' => [
                    'Buyer atau WS wajib dipilih dulu.',
                    'Tidak ada filter tanggal, jadi angkanya adalah total sampai saat ini.',
                ],
            ],
        ];
    }

    private function menuRoll()
    {
        return [
            [
                'id' => 'sisa-kain',
                'warna' => '#7c3aed',
                'latar' => '#f5f3ff',
                'nama' => 'Bintex Sisa Kain',
                'icon' => 'fa-solid fa-toilet-paper-slash',
                'route' => 'sisa_kain_roll',
                'fungsi' => 'Mengecek sisa kain satu roll dan mencetak stikernya.',
                'sumber' => [
                    ['Data roll', 'Pengeluaran gudang yang sudah diterima cutting', ['penerimaan_cutting', 'whs_bppb_det']],
                    ['Sisa kain', 'Pemakaian roll di cutting', ['scanned_item']],
                    ['Riwayat pemakaian', 'Form yang memakai roll itu', ['form_cut_input_detail', 'form_cut_piece_detail', 'form_cut_reject_barcode']],
                ],
                'simpan' => 'Scan atau ketik ID Roll lalu klik Get. Klik Print Sticker untuk mencetak satu stiker. Untuk banyak roll sekaligus, isi ID Rolls lalu klik Print.',
                'catatan' => [
                    'Sisa kain dihitung ulang setiap kali roll dicek.',
                    'Roll harus sudah diterima di menu Penerimaan Fabric Cutting.',
                ],
            ],
            [
                'id' => 'alokasi-gr-panel',
                'warna' => '#c2410c',
                'latar' => '#fff7ed',
                'nama' => 'Alokasi Fabric GR Panel',
                'icon' => 'fa-solid fa-toilet-paper',
                'route' => 'alokasi_fabric_gr_panel',
                'fungsi' => 'Mengalokasikan kain roll untuk ganti reject (GR) panel.',
                'sumber' => [
                    ['Data roll', 'Roll yang diterima cutting', ['penerimaan_cutting', 'scanned_item']],
                    ['Pilihan panel', 'BOM order', ['bom_jo_item', 'masterpanel']],
                ],
                'simpan' => 'Buat alokasi baru, scan barcode roll, isi qty pakai dan qty sisa, pilih WS Aktual dan Panel, lalu simpan.',
                'tabel_simpan' => ['form_cut_alokasi_gr_panel_barcode', 'scanned_item'],
                'dipakai' => 'Form GR Panel, Ganti Reject Panel, dan laporan mutasi fabric.',
                'hitung' => [
                    'Short Roll = Qty Pakai + Qty Sisa – Qty Roll.',
                ],
                'catatan' => [
                    'Kalau alokasi dihapus, sisa roll dihitung ulang.',
                    'Data pada periode yang sudah ditutup tidak bisa diubah atau dihapus.',
                ],
            ],
        ];
    }

    private function menuReport()
    {
        return [
            [
                'id' => 'output-cutting',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'Output Cutting',
                'icon' => 'fa-solid fa-file-lines',
                'route' => 'report-cutting',
                'fungsi' => 'Rincian hasil cutting per form, size, dan group.',
                'sumber' => [
                    ['Form yang sudah selesai', 'Menu Form Cutting', ['form_cut_input', 'form_cut_input_detail', 'marker_input_detail']],
                    ['Form pieces dan ganti reject', 'Menu Form Pieces dan Reject', ['form_cut_piece', 'form_cut_reject']],
                    ['WS tambahan dan ubah size', 'Menu stocker', ['stocker_ws_additional', 'modify_size_qty']],
                    ['Switching', 'Menu Switching', ['form_cut_input_detail_output']],
                ],
                'simpan' => 'Atur rentang tanggal, lalu klik tombol cari. Hasilnya bisa diunduh ke Excel.',
                'hitung' => [
                    'Qty Form = Ratio × Lembar gelaran.',
                    'Qty Aktual = Qty Form + Qty Additional + Qty Modify Size – Switching Out + Switching In.',
                ],
                'catatan' => [
                    'Tanggal yang dipakai adalah tanggal form selesai.',
                    'Form ganti reject baru ikut dihitung untuk tanggal sesudah 30 April 2026.',
                ],
            ],
            [
                'id' => 'output-vs-roll',
                'warna' => '#dc2626',
                'latar' => '#fef2f2',
                'nama' => 'Output Cutting vs Management Roll',
                'icon' => 'fa-solid fa-code-compare',
                'route' => 'output-cutting-vs-management-roll',
                'fungsi' => 'Mencocokkan qty laporan Output Cutting dengan Manajemen Roll, per form.',
                'sumber' => [
                    ['Qty output', 'Hitungan yang sama dengan Output Cutting', ['form_cut_input', 'marker_input_detail', 'form_cut_input_detail_output']],
                    ['Qty manajemen roll', 'Hitungan yang sama dengan Manajemen Roll', ['form_cut_input_detail']],
                ],
                'simpan' => 'Isi tanggal Dari dan Sampai, lalu klik tombol cari. Hasilnya bisa diunduh ke Excel.',
                'hitung' => [
                    'Qty Output = Qty Awal – Switching Out + Switching In.',
                    'Difference = Qty Awal – Qty Manajemen Roll.',
                ],
                'catatan' => [
                    'Difference dihitung dari Qty Awal, jadi switching tidak memengaruhinya.',
                    'Kalau Difference bukan 0, cek rincian roll di form tersebut.',
                ],
            ],
            [
                'id' => 'output-daily',
                'warna' => '#059669',
                'latar' => '#ecfdf5',
                'nama' => 'Output Cutting Daily',
                'icon' => 'fa-solid fa-calendar-day',
                'route' => 'report-cutting-daily',
                'fungsi' => 'Ringkasan hasil cutting harian per meja dan form, tanpa rincian size.',
                'sumber' => [
                    ['Hasil cutting', 'Form cutting, form pieces, dan form ganti reject', ['form_cut_input', 'form_cut_piece', 'form_cut_reject']],
                    ['Switching', 'Menu Switching', ['form_cut_input_detail_output']],
                ],
                'simpan' => 'Atur rentang tanggal, lalu klik tombol cari. Isi kotak di judul kolom untuk menyaring. Hasilnya bisa diunduh ke Excel.',
                'hitung' => [
                    'Qty Output adalah Qty Awal yang sudah memperhitungkan ubah size dan switching.',
                ],
                'catatan' => [
                    'Tanggal awalnya terisi hari ini.',
                ],
            ],
            [
                'id' => 'track-output',
                'warna' => '#0891b2',
                'latar' => '#ecfeff',
                'nama' => 'Track Cutting Output',
                'icon' => 'fa-solid fa-chart-line',
                'route' => 'track-cutting-output',
                'fungsi' => 'Melacak hasil cutting satu WS dari hari ke hari.',
                'sumber' => [
                    ['Pilihan supplier dan WS', 'Data order', ['mastersupplier', 'act_costing']],
                    ['Hasil cutting', 'Form cutting, form pieces, dan form ganti reject', ['form_cut_input', 'form_cut_piece', 'form_cut_reject']],
                ],
                'simpan' => 'Pilih Supplier dan WS. Tombol filter dipakai untuk memilih color, panel, meja, atau size, dan Group By Size untuk merinci per size. Hasilnya bisa diunduh ke Excel.',
                'catatan' => [
                    'Setelah WS dipilih, tanggal terisi otomatis dari output pertama sampai terakhir.',
                    'Pilihan WS hanya order standar sejak tahun 2023 yang tidak dibatalkan.',
                ],
            ],
            [
                'id' => 'manajemen-roll',
                'warna' => '#c2410c',
                'latar' => '#fff7ed',
                'nama' => 'Manajemen Roll',
                'icon' => 'fa-solid fa-toilet-paper',
                'route' => 'lap_pemakaian',
                'fungsi' => 'Rincian pemakaian setiap roll: lembar, sisa, reject, piping, dan short roll.',
                'sumber' => [
                    ['Pemakaian roll di form cutting', 'Menu Form Cutting', ['form_cut_input', 'form_cut_input_detail']],
                    ['Pemakaian lain', 'Menu Piping dan Form Pieces', ['form_cut_piping', 'form_cut_piece_detail']],
                    ['Data marker dan roll', 'Menu Marker dan data roll', ['marker_input', 'scanned_item']],
                ],
                'simpan' => 'Atur rentang tanggal, pilih Buyer atau WS bila perlu, lalu klik tombol cari. Hasilnya bisa diunduh ke Excel.',
                'hitung' => [
                    'Qty Cut = Total ratio × Lembar gelaran.',
                    'Short Roll = Total pemakaian + Sisa kain – Qty roll.',
                ],
                'catatan' => [
                    'Untuk kain satuan KGM, pemakaian dihitung dari berat amparan, bukan panjang.',
                    'Status Roll: Roll Utuh, Sisa Kain, Sambungan, atau Piping.',
                ],
            ],
            [
                'id' => 'pemakaian-kain',
                'warna' => '#db2777',
                'latar' => '#fdf2f8',
                'nama' => 'Pemakaian Kain',
                'icon' => 'fa-solid fa-ruler-horizontal',
                'route' => 'pemakaian-roll',
                'fungsi' => 'Membandingkan kain yang diminta, diterima, dipakai, dan dikembalikan, per nomor request.',
                'sumber' => [
                    ['Request kain', 'Permintaan kain ke gudang', ['bppb_req']],
                    ['Kain keluar dan retur', 'Transaksi gudang fabric', ['whs_bppb_det', 'whs_lokasi_inmaterial']],
                    ['Kain yang dipakai', 'Form cutting, pieces, dan piping', ['form_cut_input_detail', 'form_cut_piece_detail', 'form_cut_piping']],
                ],
                'simpan' => 'Atur rentang tanggal request. Klik tombol di kolom Action untuk melihat rincian per roll. Klik Export untuk mengunduh ke Excel.',
                'hitung' => [
                    'Roll Balance = Roll In – Roll Cutting.',
                    'Qty Balance = Qty In – Qty Cutting.',
                ],
                'catatan' => [
                    'Tanda + pada balance berarti pemakaian lebih banyak daripada yang diterima.',
                    'Tanggalnya adalah tanggal request, bukan tanggal kain dipakai.',
                ],
            ],
            [
                'id' => 'mutasi-fabric',
                'warna' => '#0f766e',
                'latar' => '#f0fdfa',
                'nama' => 'Mutasi Fabric',
                'icon' => 'fa-solid fa-right-left',
                'route' => 'report_cutting_mutasi_fabric',
                'fungsi' => 'Saldo kain di cutting: saldo awal, masuk, terpakai, retur, dan saldo akhir.',
                'sumber' => [
                    ['Saldo awal', 'Saldo per 1 Maret 2026', ['sa_report_cut_barcode', 'sa_report_cut_non_sistem']],
                    ['Penerimaan', 'Pengeluaran gudang ke cutting', ['whs_bppb_h', 'whs_bppb_det']],
                    ['Pemakaian', 'Form cutting, pieces, dan piping', ['form_cut_input_detail', 'form_cut_piece_detail', 'form_cut_piping']],
                    ['Ganti reject', 'Form ganti reject dan alokasi GR panel', ['form_cut_reject_barcode', 'form_cut_alokasi_gr_panel_barcode']],
                    ['Retur', 'Retur kain ke gudang', ['whs_lokasi_inmaterial', 'whs_inmaterial_fabric']],
                ],
                'simpan' => 'Pilih tipe ID Item atau Barcode, isi tanggal awal dan akhir, lalu klik tombol cari. Hasilnya bisa diunduh ke Excel.',
                'hitung' => [
                    'Saldo Akhir = Saldo Awal + Penerimaan – Pemakaian + Short Roll – Ganti Reject Set – Ganti Reject Panel – Retur.',
                    'Satuan yard diubah ke meter: Qty × 0,9144.',
                ],
                'catatan' => [
                    'Penerimaan memakai tanggal keluar gudang, bukan tanggal scan terima di cutting.',
                    'Data baru muncul setelah kedua tanggal diisi.',
                ],
            ],
            [
                'id' => 'mutasi-proporsional',
                'warna' => '#4f46e5',
                'latar' => '#eef2ff',
                'nama' => 'Mutasi Fabric Proporsional',
                'icon' => 'fa-solid fa-scale-balanced',
                'route' => 'report_cutting_mutasi_fabric_proporsional',
                'fungsi' => 'Mutasi kain cutting per WS yang sudah memuat adjustment, memakai saldo hasil generate.',
                'sumber' => [
                    ['Saldo dan transaksi', 'Hasil Generate Saldo', ['mut_cut_fab_saldo_tmp']],
                    ['Pemakaian', 'Form cutting, pieces, dan piping', ['form_cut_input_detail', 'form_cut_piece_detail', 'form_cut_piping']],
                    ['Adjustment', 'WIP Adjustment fabric', ['wip_adjustment_fabric']],
                ],
                'simpan' => 'Pilih tipe ID Item atau Barcode, isi tanggal awal dan akhir, lalu klik tombol cari. Hasilnya bisa diunduh ke Excel.',
                'hitung' => [
                    'Saldo Akhir = Saldo Awal + Penerimaan – Pemakaian + Short Roll – Ganti Reject Set – Ganti Reject Panel – Retur + Adjustment.',
                ],
                'catatan' => [
                    'Kalau ada transaksi lama yang dikoreksi, saldo perlu di-generate ulang. Tombol Generate Saldo hanya untuk superadmin.',
                    'Generate bisa memakan waktu lama untuk rentang tanggal yang panjang.',
                ],
            ],
            [
                'id' => 'mutasi-barcode',
                'warna' => '#059669',
                'latar' => '#ecfdf5',
                'nama' => 'Mutasi Fabric Barcode',
                'icon' => 'fa-solid fa-barcode',
                'route' => 'report-mutasi-fabric-barcode',
                'fungsi' => 'Mutasi kain cutting per barcode atau per item, tanpa dipisah per WS.',
                'sumber' => [
                    ['Saldo awal', 'Rekap fabric terakhir', ['fabric_rekap']],
                    ['Penerimaan', 'Menu Penerimaan Fabric Cutting', ['penerimaan_cutting']],
                    ['Pemakaian', 'Form cutting, pieces, dan piping', ['form_cut_input_detail', 'form_cut_piece_detail', 'form_cut_piping']],
                    ['Ganti reject dan retur', 'Form ganti reject, alokasi GR panel, dan retur gudang', ['form_cut_reject_barcode', 'form_cut_alokasi_gr_panel_barcode', 'whs_lokasi_inmaterial']],
                    ['Adjustment', 'WIP Adjustment fabric per barcode', ['wip_adjustment_fabric_barcode']],
                ],
                'simpan' => 'Pilih tipe ID Item atau Barcode, isi tanggal awal dan akhir, lalu klik tombol cari. Hasilnya bisa diunduh ke Excel.',
                'hitung' => [
                    'Saldo Akhir = Saldo Awal + Penerimaan – Pemakaian + Short Roll – Ganti Reject Set – Ganti Reject Panel – Retur + Adjustment.',
                ],
                'catatan' => [
                    'Penerimaan memakai tanggal scan terima di cutting, jadi bisa berbeda dengan Mutasi Fabric.',
                    'Tanggal awal sampai 30 September 2026 memakai cara hitung yang lama.',
                ],
            ],
            [
                'id' => 'mutasi-in-transit',
                'warna' => '#0891b2',
                'latar' => '#ecfeff',
                'nama' => 'Mutasi In Transit Fabric',
                'icon' => 'fa-solid fa-truck',
                'route' => 'report-mutasi-in-transit-fabric',
                'fungsi' => 'Melihat kain yang sudah keluar dari gudang tetapi belum diterima cutting.',
                'sumber' => [
                    ['Pemasukan', 'Pengeluaran gudang ke cutting', ['whs_bppb_h', 'whs_bppb_det']],
                    ['Pengeluaran', 'Menu Penerimaan Fabric Cutting', ['penerimaan_cutting']],
                    ['Saldo sebelumnya', 'Rekap in transit', ['mutasi_in_transit_fabric_rekap']],
                ],
                'simpan' => 'Atur rentang tanggal, lalu klik tombol cari. Hasilnya bisa diunduh ke Excel.',
                'hitung' => [
                    'Saldo Akhir = Saldo Awal + Pemasukan – Pengeluaran.',
                    'Kolom Konv: satuan yard sudah diubah ke meter.',
                ],
                'catatan' => [
                    'Data dihitung mulai 1 Oktober 2026.',
                    'Saldo akhir yang masih ada berarti roll belum discan terima oleh cutting.',
                ],
            ],
            [
                'id' => 'pengeluaran-fabric',
                'warna' => '#7c3aed',
                'latar' => '#f5f3ff',
                'nama' => 'Pengeluaran Fabric ke Cutting',
                'icon' => 'fa-solid fa-box-open',
                'route' => 'roll_fabric_cutting_in',
                'fungsi' => 'Daftar roll yang dikeluarkan gudang ke cutting, beserta status sudah diterima atau belum.',
                'sumber' => [
                    ['Roll yang keluar', 'Pengeluaran gudang fabric', ['whs_bppb_h', 'whs_bppb_det']],
                    ['Tanggal dan user terima', 'Menu Penerimaan Fabric Cutting', ['penerimaan_cutting']],
                    ['Tanggal request', 'Permintaan kain ke gudang', ['bppb_req']],
                ],
                'simpan' => 'Isi Tgl Awal dan Tgl Akhir untuk tanggal BPPB, atau isi Tgl Terima, lalu klik tombol cari. Hasilnya bisa diunduh ke Excel.',
                'catatan' => [
                    'Status TERIMA berarti sudah discan cutting, PENDING berarti belum.',
                    'Kalau tanggal BPPB dan Tgl Terima diisi bersamaan, data harus cocok dengan keduanya.',
                ],
            ],
            [
                'id' => 'gr-set',
                'warna' => '#dc2626',
                'latar' => '#fef2f2',
                'nama' => 'Ganti Reject Set',
                'icon' => 'fa-solid fa-layer-group',
                'route' => 'report_gr_set',
                'fungsi' => 'Daftar kain yang dipakai untuk ganti reject satu set, per barcode.',
                'sumber' => [
                    ['Form dan roll', 'Menu Reject > Form', ['form_cut_reject', 'form_cut_reject_barcode']],
                    ['Data roll dan item', 'Data roll dan master item', ['scanned_item', 'masteritem']],
                ],
                'simpan' => 'Atur Tgl Awal dan Tgl Akhir, lalu klik tombol cari. Hasilnya bisa diunduh ke Excel.',
                'catatan' => [
                    'Filter memakai tanggal roll diinput, sedangkan kolom Tanggal menampilkan tanggal form. Keduanya bisa berbeda.',
                ],
            ],
            [
                'id' => 'gr-panel',
                'warna' => '#c2410c',
                'latar' => '#fff7ed',
                'nama' => 'Ganti Reject Panel',
                'icon' => 'fa-solid fa-table-cells-large',
                'route' => 'report_gr_panel',
                'fungsi' => 'Daftar kain yang dialokasikan untuk ganti reject panel, per barcode.',
                'sumber' => [
                    ['Alokasi kain', 'Menu Alokasi Fabric GR Panel', ['form_cut_alokasi_gr_panel_barcode']],
                    ['Data roll dan item', 'Data roll dan master item', ['scanned_item', 'masteritem']],
                ],
                'simpan' => 'Atur Tgl Awal dan Tgl Akhir, lalu klik tombol cari. Hasilnya bisa diunduh ke Excel.',
                'hitung' => [
                    'Satuan yard diubah ke meter: Qty × 0,9144.',
                ],
                'catatan' => [
                    'Qty diambil dari alokasi kain, bukan dari Form GR Panel.',
                ],
            ],
            [
                'id' => 'wip-detail',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'Mutasi WIP Cutting Detail',
                'icon' => 'fa-solid fa-list-ul',
                'route' => 'report_mutasi_wip_cutting_detail',
                'fungsi' => 'Saldo hasil cutting yang belum masuk DC, dirinci sampai panel dan part.',
                'sumber' => [
                    ['Saldo awal', 'Saldo per 1 Maret 2026', ['mut_cut_pcs_tmp_detail']],
                    ['In', 'Form cutting, form pieces, dan form ganti reject', ['form_cut_input', 'form_cut_piece', 'form_cut_reject']],
                    ['Out dan replacement', 'Stocker yang sudah masuk DC', ['dc_in_input', 'stocker_input']],
                    ['Scrap', 'Menu Form Scrap', ['form_cut_scrap']],
                    ['Switching dan adjustment', 'WIP Adjustment bagian cutting', ['wip_switching_adj', 'wip_adjustment']],
                ],
                'simpan' => 'Isi tanggal awal dan akhir, lalu klik tombol cari. Hasilnya bisa diunduh ke Excel.',
                'hitung' => [
                    'Saldo Akhir = Saldo Awal + In + Scrap – Out – Switching Out + Switching In + Adjustment.',
                    'Replacement sudah termasuk di dalam Out.',
                ],
                'catatan' => [
                    'Saldo Akhir juga memuat switching antar form serta koreksi sebelum tanggal awal, jadi bisa berbeda dari hitungan manual kolom yang tampil.',
                    'Data bisa lama tampil karena rinciannya banyak.',
                ],
            ],
            [
                'id' => 'wip-set',
                'warna' => '#4f46e5',
                'latar' => '#eef2ff',
                'nama' => 'Mutasi WIP Cutting Set',
                'icon' => 'fa-solid fa-boxes-stacked',
                'route' => 'report_mutasi_wip_cutting_set',
                'fungsi' => 'Saldo hasil cutting yang belum masuk DC, dihitung dalam satuan set.',
                'sumber' => [
                    ['Saldo awal', 'Saldo per 1 Maret 2026', ['mut_cut_pcs_tmp_detail']],
                    ['In', 'Form cutting dan form pieces', ['form_cut_input', 'form_cut_piece']],
                    ['Out', 'Stocker yang sudah masuk DC', ['dc_in_input', 'stocker_input']],
                    ['Daftar panel per WS', 'BOM order', ['bom_jo_item', 'masterpanel']],
                ],
                'simpan' => 'Isi tanggal awal dan akhir, lalu klik tombol cari. Hasilnya bisa diunduh ke Excel.',
                'hitung' => [
                    'Satu set dihitung dari panel yang jumlahnya paling sedikit.',
                    'Saldo Akhir = Saldo Awal + In – Out.',
                ],
                'catatan' => [
                    'Hanya panel yang terdaftar di BOM yang ikut dihitung.',
                    'Angkanya tidak bisa dibandingkan langsung dengan laporan Detail, yang dihitung per part.',
                ],
            ],
            [
                'id' => 'pengeluaran-cutting',
                'warna' => '#db2777',
                'latar' => '#fdf2f8',
                'nama' => 'Pengeluaran Cutting',
                'icon' => 'fa-solid fa-dolly',
                'route' => 'report_pengeluaran_cutting',
                'fungsi' => 'Daftar hasil cutting yang sudah keluar ke DC, per form, size, dan part.',
                'sumber' => [
                    ['Qty keluar', 'Stocker yang discan masuk DC', ['dc_in_input', 'stocker_input']],
                    ['No. form dan no. cut', 'Form cutting, pieces, dan ganti reject', ['form_cut_input', 'form_cut_piece', 'form_cut_reject']],
                    ['Panel dan part', 'Menu Part', ['part', 'part_detail', 'master_part']],
                ],
                'simpan' => 'Isi tanggal awal dan akhir, lalu klik tombol cari. Hasilnya bisa diunduh ke Excel.',
                'catatan' => [
                    'Tanggalnya adalah tanggal scan masuk DC, bukan tanggal cutting.',
                    'Stocker yang dibatalkan dan stocker manual tidak dihitung.',
                ],
            ],
            [
                'id' => 'return-fabric',
                'warna' => '#0f766e',
                'latar' => '#f0fdfa',
                'nama' => 'Return Fabric Cutting',
                'icon' => 'fa-solid fa-rotate-left',
                'route' => 'report_return_fabric_cutting',
                'fungsi' => 'Daftar roll kain yang dikembalikan cutting ke gudang.',
                'sumber' => [
                    ['Roll yang diretur', 'Penerimaan retur di gudang fabric', ['whs_lokasi_inmaterial', 'whs_inmaterial_fabric']],
                    ['Style dan warna', 'Data order dan master item', ['act_costing', 'masteritem']],
                    ['WS aktual', 'Permintaan kain ke gudang', ['bppb_req']],
                ],
                'simpan' => 'Isi tanggal awal dan akhir, lalu klik tombol cari. Hasilnya bisa diunduh ke Excel.',
                'hitung' => [
                    'Qty Konv: satuan yard diubah ke meter, Qty × 0,9144.',
                ],
                'catatan' => [
                    'Datanya dari transaksi gudang. Retur yang belum diinput gudang belum muncul di sini.',
                ],
            ],
            [
                'id' => 'switching-adjustment',
                'warna' => '#7c3aed',
                'latar' => '#f5f3ff',
                'nama' => 'Switching Adjustment',
                'icon' => 'fa-solid fa-arrow-right-arrow-left',
                'route' => 'report-switching-adjustment',
                'fungsi' => 'Riwayat perpindahan saldo WIP cutting dari satu WS, size, atau panel ke yang lain.',
                'sumber' => [
                    ['Riwayat perpindahan', 'Switching saldo WIP bagian cutting', ['wip_switching_adj']],
                ],
                'simpan' => 'Atur rentang tanggal, lalu klik tombol cari. Hasilnya bisa diunduh ke Excel.',
                'dipakai' => 'Kolom Switching di Mutasi WIP Cutting Detail.',
                'catatan' => [
                    'Filter memakai tanggal saldo tujuan.',
                    'Berbeda dengan menu Process > Switching, yang memindahkan qty antar form cutting.',
                ],
            ],
        ];
    }

    private function menuPiping()
    {
        return [
            [
                'id' => 'master-piping',
                'warna' => '#4f46e5',
                'latar' => '#eef2ff',
                'nama' => 'Master',
                'icon' => 'fa-solid fa-gear',
                'route' => 'master-piping',
                'fungsi' => 'Mengatur kebutuhan panjang piping per part untuk tiap WS dan color.',
                'sumber' => [
                    ['Pilihan buyer, WS, dan color', 'Data order', ['mastersupplier', 'act_costing', 'so_det']],
                ],
                'simpan' => 'Klik New, pilih Buyer, WS, dan Color, isi Part dan Panjang, lalu klik SIMPAN.',
                'tabel_simpan' => ['master_piping'],
                'dipakai' => 'Menu Piping > Process.',
                'catatan' => [
                    'Panjang di sini dipakai untuk menghitung estimasi jumlah PCS, jadi pastikan sudah benar.',
                ],
            ],
            [
                'id' => 'piping-process',
                'warna' => '#db2777',
                'latar' => '#fdf2f8',
                'nama' => 'Process',
                'icon' => 'fa-solid fa-ring',
                'route' => 'piping-process',
                'fungsi' => 'Mencatat proses kain menjadi roll piping dan menghitung perkiraan hasilnya.',
                'sumber' => [
                    ['Panjang piping per part', 'Menu Piping > Master', ['master_piping']],
                    ['Data roll dan form', 'Roll satuan meter dari Form Cutting atau Process > Piping', ['form_cut_input_detail', 'form_cut_piping']],
                ],
                'simpan' => 'Klik New, isi data order lalu klik START. Scan satu roll atau beberapa roll lalu klik NEXT. Terakhir, isi arah potong dan ukuran kain, lalu klik SIMPAN.',
                'tabel_simpan' => ['piping_process', 'piping_process_detail'],
                'dipakai' => 'Menu Piping > Loading dan Stock.',
                'hitung' => [
                    'Output Total Roll = (Lebar cuttable × 100) ÷ Lebar roll piping, dibulatkan ke bawah.',
                    'Estimasi per roll, potong lurus vertikal = (Qty × 100) ÷ Panjang per pcs.',
                    'Potong lurus horizontal dikalikan lagi dengan lebar kain. Potong bias memakai panjang garis miring kain.',
                    'Estimasi total = Output Total Roll × Estimasi per roll.',
                ],
                'catatan' => [
                    'Proses yang sudah di-loading hanya bisa dihapus superadmin, dan data loading-nya ikut terhapus.',
                ],
            ],
            [
                'id' => 'piping-loading',
                'warna' => '#059669',
                'latar' => '#ecfdf5',
                'nama' => 'Loading',
                'icon' => 'fa-solid fa-right-to-bracket',
                'route' => 'piping-loading',
                'fungsi' => 'Mencatat roll piping yang dikirim ke line sewing.',
                'sumber' => [
                    ['Stok roll piping', 'Menu Piping > Process', ['piping_process', 'master_piping']],
                    ['Pilihan line', 'Data line sewing', ['userpassword']],
                ],
                'simpan' => 'Klik New, pilih Line, scan atau ketik ID Piping, isi Qty Loading, lalu klik LOAD.',
                'tabel_simpan' => ['piping_loading', 'piping_process'],
                'hitung' => [
                    'Output = Qty Loading × Estimasi output per roll.',
                    'Stok roll piping berkurang sebesar Qty Loading.',
                ],
                'catatan' => [
                    'Tanggal loading otomatis hari ini.',
                    'Tidak ada tombol ubah atau hapus, jadi cek line dan qty sebelum klik LOAD.',
                ],
            ],
            [
                'id' => 'piping-stock',
                'warna' => '#c2410c',
                'latar' => '#fff7ed',
                'nama' => 'Stock',
                'icon' => 'fa-solid fa-receipt',
                'route' => 'piping-stock',
                'fungsi' => 'Melihat sisa roll piping yang belum dikirim ke line, per WS, color, dan part.',
                'sumber' => [
                    ['Sisa roll piping', 'Menu Piping > Process, dikurangi Loading', ['piping_process', 'master_piping']],
                ],
                'simpan' => 'Atur rentang tanggal, lalu klik tombol di kolom Action untuk melihat rincian per ID Piping.',
                'hitung' => [
                    'Output PCS = Sisa roll × Estimasi output per roll.',
                ],
                'catatan' => [
                    'Hanya menampilkan piping yang terakhir berubah pada rentang tanggal. Untuk melihat semua stok, mundurkan tanggal awalnya.',
                ],
            ],
        ];
    }

    private function menuReject()
    {
        return [
            [
                'id' => 'reject-form',
                'warna' => '#dc2626',
                'latar' => '#fef2f2',
                'nama' => 'Form',
                'icon' => 'fa-solid fa-file-circle-exclamation',
                'route' => 'cutting-reject',
                'fungsi' => 'Mencatat potong ulang untuk ganti reject satu set, beserta kain yang dipakai.',
                'sumber' => [
                    ['Pilihan WS, color, dan size', 'Data order', ['act_costing', 'so_det']],
                    ['Roll yang discan', 'Roll yang diterima cutting', ['penerimaan_cutting', 'scanned_item']],
                ],
                'simpan' => 'Klik tombol tambah (+) lalu START. Isi WS, Color, Panel, Group, dan qty per size, scan roll di bagian Input Fabric, lalu simpan.',
                'tabel_simpan' => ['form_cut_reject', 'form_cut_reject_detail', 'form_cut_reject_barcode', 'scanned_item'],
                'dipakai' => 'Pembuatan stocker, Ganti Reject Set, dan laporan mutasi fabric.',
                'hitung' => [
                    'Total pemakaian = Qty Pakai + Qty Reject.',
                    'Short Roll = Qty Pakai + Qty Reject + Sisa Kain – Qty Konversi.',
                ],
                'catatan' => [
                    'Sisa kain tidak boleh lebih besar dari qty roll, dan roll yang sudah habis ditolak.',
                    'Form yang sudah punya stocker tidak bisa diubah, dan hanya bisa dihapus superadmin.',
                    'Form pada periode yang sudah ditutup tidak bisa diubah atau dihapus.',
                ],
            ],
            [
                'id' => 'reject-stocker',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'Stocker',
                'icon' => 'fa-solid fa-receipt',
                'route' => 'stock-cutting-reject',
                'fungsi' => 'Melihat stocker yang dibuat dari form ganti reject.',
                'sumber' => [
                    ['Data stocker', 'Stocker dari form ganti reject', ['stocker_input']],
                    ['Data form', 'Menu Reject > Form', ['form_cut_reject']],
                    ['Nama part', 'Menu Part', ['part_detail', 'master_part']],
                ],
                'simpan' => 'Atur tanggal Dari dan Sampai, lalu klik tombol cari. Klik tombol di kolom Action untuk membuka formnya, atau Export untuk mengunduh ke Excel.',
                'catatan' => [
                    'Form yang belum dibuatkan stocker tidak muncul di sini.',
                ],
            ],
            [
                'id' => 'form-gr-panel',
                'warna' => '#0891b2',
                'latar' => '#ecfeff',
                'nama' => 'Form GR Panel',
                'icon' => 'fa-solid fa-file',
                'route' => 'form_gr_panel',
                'fungsi' => 'Mencatat hasil potong ganti reject panel: tujuan, part, size, dan qty.',
                'sumber' => [
                    ['Kain yang dialokasikan', 'Menu Alokasi Fabric GR Panel', ['form_cut_alokasi_gr_panel_barcode']],
                    ['Pilihan tujuan', 'Data departemen produksi', ['department_all']],
                    ['Pilihan WS, color, panel, dan size', 'Data order dan BOM', ['act_costing', 'so_det', 'bom_jo_item', 'masterpanel']],
                ],
                'simpan' => 'Buat form baru, scan barcode, pilih Tujuan, WS, Color, dan Panel, isi qty pakai, tambahkan part, size, dan qty, lalu simpan.',
                'tabel_simpan' => ['form_cut_gr_panel_barcode', 'form_cut_gr_panel_barcode_det'],
                'hitung' => [
                    'Sisa kain = Qty alokasi – Qty pakai.',
                ],
                'catatan' => [
                    'Barcode harus sudah dialokasikan dulu di menu Alokasi Fabric GR Panel.',
                    'Kalau satu barcode dialokasikan beberapa kali, yang terbaca hanya alokasi terakhir.',
                ],
            ],
        ];
    }

    // Menu navbar yang hanya berupa ikon (dipakai juga di PanduanToolsController)
    public function menuLainnya()
    {
        return [
            [
                'id' => 'dashboard-cutting',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'Dashboard Cutting',
                'icon' => 'fa-solid fa-pager',
                'route' => 'cutting-dashboard-list',
                'fungsi' => 'Daftar dashboard untuk layar monitor: progres tiap meja, produksi cutting, dan roll yang belum dipakai.',
                'sumber' => [
                    ['Daftar meja', 'User dengan tipe meja', ['users']],
                    ['Progres form dan output', 'Menu Spreading dan Form Cutting', ['form_cut_input', 'form_cut_input_detail', 'cutting_plan']],
                    ['Ratio, WS, color, dan panel', 'Menu Marker', ['marker_input', 'marker_input_detail']],
                    ['Roll yang belum dipakai', 'Menu Penerimaan Fabric Cutting', ['penerimaan_cutting', 'whs_bppb_det', 'whs_bppb_h']],
                ],
                'simpan' => 'Klik ikon dashboard di navbar, lalu klik salah satu kartu. Pilih nama meja untuk melihat satu meja, CUTTING PRODUCTION untuk semua meja, atau ROLL BELUM DIPAKAI untuk roll yang masih menunggu.',
                'hitung' => [
                    'Output meja = total ratio marker × lembar yang sudah digelar.',
                    'Target meja = total ratio marker × Qty Ply form.',
                    'Umur roll = hari ini – tanggal terima di cutting.',
                ],
                'catatan' => [
                    'Dashboard meja menampilkan form yang plan-nya hari ini, ditambah form dari plan lain yang dikerjakan hari ini.',
                    'Kartu meja dan CUTTING PRODUCTION memakai alamat server kantor, jadi hanya bisa dibuka dari jaringan kantor.',
                    'Roll Belum Dipakai hanya menghitung roll yang diterima mulai 1 Oktober 2026.',
                ],
            ],
            [
                'id' => 'cutting-tools',
                'warna' => '#c2410c',
                'latar' => '#fff7ed',
                'nama' => 'Cutting Tools',
                'icon' => 'fa-solid fa-toolbox',
                'route' => 'cutting-tools',
                'fungsi' => 'Kumpulan alat untuk memperbaiki data cutting yang salah, mengisi saldo awal, dan melihat riwayat perubahan.',
                'sumber' => [
                    ['Modify Data', 'Form, marker, dan stocker yang sudah ada', ['form_cut_input', 'marker_input', 'stocker_input']],
                    ['Synchronize Data', 'Roll dan pemakaiannya', ['scanned_item', 'form_cut_input_detail']],
                    ['Populate Data', 'File Excel yang di-upload dan output form', ['mut_cut_pcs_tmp', 'form_cut_input_detail_output', 'fabric_rekap']],
                    ['Mismatch', 'Form Pieces yang size-nya kosong', ['form_cut_piece_detail', 'form_cut_piece_detail_size']],
                    ['Logs', 'Riwayat perubahan data', ['activity_log', 'activity_log_history', 'form_cut_select_method']],
                ],
                'simpan' => 'Cari alatnya lewat kotak pencarian, lalu klik. Isi No. Form atau ID Roll, klik Get atau Preview untuk memeriksa datanya, baru simpan. Pakai Modify untuk mengubah ratio, marker, group, atau menukar size, dan Sync Roll Qty untuk memperbaiki qty roll.',
                'tabel_simpan' => ['form_cut_input', 'marker_input', 'stocker_input', 'scanned_item', 'mut_cut_pcs_tmp', 'fabric_rekap'],
                'dipakai' => 'Form Cutting, Stocker, dan semua report Cutting yang datanya diperbaiki.',
                'hitung' => [
                    'Sync Roll Qty: qty roll dihitung ulang sesuai urutan pemakaiannya di form cutting, piping, GR, dan form reject.',
                    'Regenerate Form Cut Output: output lama dihapus, lalu diisi ulang dari marker dan gelaran form.',
                ],
                'catatan' => [
                    'Hanya untuk role superadmin. User lain tidak melihat ikonnya dan tidak bisa membuka menunya.',
                    'Perubahan langsung mengenai data asli. Pastikan nomor form atau ID roll benar sebelum menyimpan.',
                    'Modify Form Ratio, Marker, dan Group ditolak kalau periodenya sudah closing.',
                    'Modify Form Ratio dan Marker ditolak kalau form sudah punya stocker, kecuali Bypass Stocker dicentang. Form yang sudah ada transfer switching juga ditolak.',
                    'Kosongkan Saldo Awal menghapus saldo awal semua WS, bukan hanya yang baru di-upload.',
                    'Rekap Fabric Barcode hanya untuk periode yang sudah closing, mulai 1 Oktober 2026. Rekap lama di periode itu ditimpa.',
                    'Restore Logs hanya bisa untuk data yang diubah atau dihapus.',
                ],
            ],
        ];
    }
}
