<?php

namespace App\Http\Controllers;

use PDF;

class PanduanWarehouseController extends Controller
{
    public function index()
    {
        return view('panduan.index', ['page' => '', 'brandRoute' => 'all-tools', 'containerFluid' => true, 'nama' => 'Warehouse', 'groups' => $this->groups()]);
    }

    public function exportPdf()
    {
        $pdf = PDF::loadView('panduan.pdf', ['nama' => 'Warehouse', 'groups' => $this->groups()])->setPaper('a4', 'portrait');

        return $pdf->download('panduan-warehouse.pdf');
    }

    /**
     * Isi panduan per menu navbar warehouse (fabric). Tampilannya memakai view panduan bersama (views/panduan),
     * susunan datanya dijelaskan di PanduanSewingController::groups()
     */
    private function groups()
    {
        return [
            ['id' => 'master', 'nama' => 'Master', 'menus' => $this->menuMaster()],
            ['id' => 'penerimaan', 'nama' => 'Penerimaan', 'menus' => $this->menuPenerimaan()],
            ['id' => 'pengeluaran', 'nama' => 'Pengeluaran', 'menus' => $this->menuPengeluaran()],
            ['id' => 'qc', 'nama' => 'QC', 'menus' => $this->menuQc()],
            ['id' => 'laporan', 'nama' => 'Laporan', 'menus' => $this->menuLaporan()],
            ['id' => 'konfirmasi', 'nama' => 'Konfirmasi', 'menus' => $this->menuKonfirmasi()],
            ['id' => 'manage-bpb', 'nama' => 'Manage BPB', 'menus' => $this->menuManageBpb()],
        ];
    }

    private function menuMaster()
    {
        return [
            [
                'id' => 'master-lokasi',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'Master Lokasi',
                'icon' => 'fa-solid fa-location-dot',
                'route' => 'master-lokasi',
                'fungsi' => 'Mengatur daftar rak fabric: kode, area, dan kapasitasnya.',
                'sumber' => [
                    ['Daftar lokasi', 'Rak yang dibuat di menu ini', ['whs_master_lokasi']],
                    ['Unit', 'Jenis kemasan yang bisa disimpan di rak tersebut', ['whs_unit_lokasi']],
                    ['Pilihan area', 'Area gudang yang masih aktif', ['whs_master_area']],
                ],
                'simpan' => 'Klik tombol tambah, isi kode lokasi, area, inisial, dan kapasitas, lalu simpan. Label rak bisa dicetak dari tombol PDF.',
                'tabel_simpan' => ['whs_master_lokasi'],
                'dipakai' => 'Pilihan rak di penerimaan, retur, dan mutasi lokasi.',
                'catatan' => [
                    'Kode lokasi baru tidak boleh sama dengan yang sudah ada.',
                    'Rak yang dinonaktifkan tidak muncul di mutasi lokasi, tetapi masih muncul saat mengisi lokasi penerimaan.',
                    'Kapasitas hanya informasi. Rak yang sudah penuh tetap bisa dipilih.',
                ],
            ],
            [
                'id' => 'master-group-inspect',
                'warna' => '#7c3aed',
                'latar' => '#f5f3ff',
                'nama' => 'Master Group Inspect',
                'icon' => 'fa-solid fa-layer-group',
                'route' => 'qc-inspect-master-group-inspect',
                'fungsi' => 'Mengatur kelompok fabric beserta batas poin inspeksinya.',
                'sumber' => [
                    ['Daftar group', 'Group yang dibuat di menu ini', ['qc_inspect_master_group_inspect']],
                ],
                'simpan' => 'Klik tombol tambah, isi nomor group, nama fabric, batas Individu (per roll), dan batas Shipment, lalu simpan.',
                'tabel_simpan' => ['qc_inspect_master_group_inspect'],
                'dipakai' => 'Form inspeksi dan laporan di modul QC Inspect.',
                'catatan' => [
                    'Nomor group tidak boleh sama.',
                    'Mengubah batas poin bisa ikut mengubah hasil inspeksi yang memakai group tersebut.',
                ],
            ],
            [
                'id' => 'master-satuan',
                'warna' => '#059669',
                'latar' => '#ecfdf5',
                'nama' => 'Master Satuan',
                'icon' => 'fa-solid fa-ruler',
                'route' => 'qc-inspect-master-satuan',
                'fungsi' => 'Mengatur daftar satuan untuk inspeksi fabric.',
                'sumber' => [
                    ['Daftar satuan', 'Satuan yang dibuat di menu ini', ['qc_inspect_master_satuan']],
                ],
                'simpan' => 'Klik tombol tambah, isi nama satuan, lalu simpan.',
                'tabel_simpan' => ['qc_inspect_master_satuan'],
                'catatan' => [
                    'Nama satuan tidak boleh sama, maksimal 50 huruf.',
                    'Daftar ini belum dipakai di menu lain, jadi perubahannya belum berpengaruh ke form inspeksi.',
                ],
            ],
            [
                'id' => 'master-lenght',
                'warna' => '#c2410c',
                'latar' => '#fff7ed',
                'nama' => 'Master Lenght',
                'icon' => 'fa-solid fa-ruler-horizontal',
                'route' => 'qc-inspect-master-lenght',
                'fungsi' => 'Mengatur rentang panjang fabric yang diperiksa, misalnya 0 sampai 10.',
                'sumber' => [
                    ['Daftar rentang', 'Rentang yang dibuat di menu ini', ['qc_inspect_master_lenght']],
                ],
                'simpan' => 'Klik tombol tambah, isi From dan To, lalu simpan.',
                'tabel_simpan' => ['qc_inspect_master_lenght'],
                'dipakai' => 'Pilihan panjang di form inspeksi modul QC Inspect.',
                'catatan' => [
                    'Nilai To harus lebih besar dari From.',
                    'Rentang yang sama atau bertumpuk tidak ditolak, jadi periksa dulu daftarnya.',
                ],
            ],
            [
                'id' => 'master-defect',
                'warna' => '#dc2626',
                'latar' => '#fef2f2',
                'nama' => 'Master Defect',
                'icon' => 'fa-solid fa-triangle-exclamation',
                'route' => 'qc-inspect-master-defect',
                'fungsi' => 'Mengatur daftar jenis cacat fabric beserta poinnya.',
                'sumber' => [
                    ['Daftar defect', 'Defect yang dibuat di menu ini dan di master modul QC Inspect', ['qc_inspect_master_defect']],
                ],
                'simpan' => 'Klik tombol tambah, isi Critical Defect dan Point Defect, lalu simpan.',
                'tabel_simpan' => ['qc_inspect_master_defect'],
                'dipakai' => 'Form inspeksi dan laporan di modul QC Inspect.',
                'catatan' => [
                    'Defect yang sama tidak ditolak di menu ini, jadi cari dulu sebelum menambah.',
                    'Menu QC Inspect di Warehouse memakai daftar defect yang berbeda.',
                ],
            ],
            [
                'id' => 'master-result',
                'warna' => '#0891b2',
                'latar' => '#ecfeff',
                'nama' => 'Master Result',
                'icon' => 'fa-solid fa-clipboard-check',
                'route' => 'qc-inspect-master-result',
                'fungsi' => 'Mengatur daftar pilihan hasil inspeksi.',
                'sumber' => [
                    ['Daftar result', 'Result yang dibuat di menu ini', ['qc_inspect_master_result']],
                ],
                'simpan' => 'Klik tombol tambah, isi nama result, lalu simpan.',
                'tabel_simpan' => ['qc_inspect_master_result'],
                'catatan' => [
                    'Nama result tidak boleh sama.',
                    'Daftar ini belum dipakai di menu lain, jadi perubahannya belum berpengaruh ke hasil inspeksi.',
                ],
            ],
        ];
    }

    private function menuPenerimaan()
    {
        return [
            [
                'id' => 'penerimaan-bahan-baku',
                'warna' => '#059669',
                'latar' => '#ecfdf5',
                'nama' => 'Penerimaan Bahan Baku',
                'icon' => 'fa-solid fa-truck-ramp-box',
                'route' => 'in-material',
                'fungsi' => 'Mencatat fabric yang datang dari supplier (BPB), lalu membagi qty-nya per roll dan rak.',
                'sumber' => [
                    ['Daftar BPB', 'Penerimaan sesuai tanggal dan filter, ditambah saldo awal', ['whs_inmaterial_fabric', 'whs_inmaterial_fabric_det', 'whs_sa_fabric']],
                    ['Pilihan PO', 'PO material yang sudah di-approve dari supplier tersebut', ['po_header', 'po_item']],
                    ['Pilihan WS', 'BOM global untuk supplier tersebut, dipakai jika tanpa PO', ['bom_jo_global_item', 'act_costing']],
                    ['Tipe BC, pembelian, dan BPB', 'Data master', ['masterpilihan', 'whs_master_pilihan']],
                    ['Pilihan rak', 'Daftar di Master Lokasi, beserta jumlah roll di rak itu', ['whs_master_lokasi']],
                ],
                'simpan' => 'Klik Add Data, pilih supplier serta PO atau WS, isi Qty Good dan Qty Reject, lalu simpan. Setelah itu klik ikon lokasi untuk mengisi roll, lot, dan rak, atau upload dari Excel.',
                'tabel_simpan' => ['whs_inmaterial_fabric', 'whs_inmaterial_fabric_det', 'whs_lokasi_inmaterial', 'bpb'],
                'dipakai' => 'Konfirmasi Pemasukan, stok fabric, QC, dan laporan.',
                'hitung' => [
                    'Sisa PO = Qty PO – Qty yang sudah diterima.',
                    'Balance = Qty Good – Qty yang sudah diberi lokasi.',
                    'Nomor barcode dibuat otomatis per roll: F, tahun-bulan, lalu nomor urut.',
                ],
                'catatan' => [
                    'Warna ikon lokasi: merah belum diisi, kuning sebagian, hijau sudah lengkap.',
                    'Qty item yang sudah diberi lokasi tidak ikut berubah saat BPB diedit.',
                    'BPB tidak bisa di-cancel jika ada barcode yang sudah keluar.',
                    'Tanggal di periode yang sudah closing ditolak.',
                    'PO yang ordernya sudah Close Order tidak bisa dipilih.',
                ],
            ],
            [
                'id' => 'penerimaan-retur',
                'warna' => '#c2410c',
                'latar' => '#fff7ed',
                'nama' => 'Penerimaan Retur Bahan Baku',
                'icon' => 'fa-solid fa-rotate-left',
                'route' => 'retur-inmaterial',
                'fungsi' => 'Mencatat fabric yang kembali ke gudang (RI), baik dari supplier maupun dari Cutting.',
                'sumber' => [
                    ['Daftar retur', 'Dokumen RI sesuai tanggal, supplier, tipe BC, dan status', ['whs_inmaterial_fabric', 'whs_inmaterial_fabric_det']],
                    ['No SJ asal (dari supplier)', 'Pengeluaran fabric yang qty-nya belum kembali semua', ['bppb']],
                    ['Barcode (dari Cutting)', 'Roll yang pernah dikeluarkan gudang', ['whs_bppb_det']],
                    ['Qty retur dari Cutting', 'Sisa roll di Cutting, atau qty yang diterima jika belum dipakai', ['scanned_item', 'penerimaan_cutting']],
                ],
                'simpan' => 'Klik Add New, lalu pilih tab Retur from Supplier atau Retur from Cutting. Dari supplier: pilih SJ asal, simpan, lalu isi lokasinya. Dari Cutting: scan atau upload barcode, isi qty dan rak, lalu simpan.',
                'tabel_simpan' => ['whs_inmaterial_fabric', 'whs_inmaterial_fabric_det', 'whs_lokasi_inmaterial', 'bpb'],
                'dipakai' => 'Konfirmasi Pemasukan, stok fabric, dan laporan.',
                'hitung' => [
                    'Sisa SJ = Qty keluar – Qty yang sudah diretur.',
                    'Sisa roll dalam METER diubah ke YARD dengan dikali 1,09361.',
                ],
                'catatan' => [
                    'Retur dari Cutting memakai barcode lama, tidak dibuatkan barcode baru.',
                    'Semua barcode retur dari Cutting wajib punya rak sebelum disimpan.',
                    'Satu dokumen retur dari Cutting hanya untuk satu tujuan pengeluaran.',
                    'Cancel retur tidak memeriksa apakah roll-nya sudah keluar lagi, jadi cek dulu.',
                ],
            ],
            [
                'id' => 'mutasi-lokasi',
                'warna' => '#7c3aed',
                'latar' => '#f5f3ff',
                'nama' => 'Mutasi Lokasi',
                'icon' => 'fa-solid fa-right-left',
                'route' => 'mutasi-lokasi',
                'fungsi' => 'Memindahkan roll fabric dari satu rak ke rak lain.',
                'sumber' => [
                    ['Daftar mutasi', 'Mutasi sesuai tanggal yang dipilih', ['whs_mut_lokasi_h']],
                    ['Data barcode', 'Roll yang masih punya stok', ['data_stock_fabric']],
                    ['Pilihan rak tujuan', 'Rak yang masih aktif', ['whs_master_lokasi']],
                ],
                'simpan' => 'Klik Add Data, pilih rak tujuan, scan barcode roll satu per satu, lalu simpan. Rak tujuan bisa diubah per roll.',
                'tabel_simpan' => ['whs_mut_lokasi_h', 'whs_mut_lokasi', 'whs_lokasi_inmaterial', 'whs_bppb_det'],
                'dipakai' => 'Stok per rak dan semua laporan.',
                'hitung' => [
                    'Qty mutasi = seluruh stok roll tersebut. Tidak bisa dipindah sebagian.',
                ],
                'catatan' => [
                    'Mutasi langsung berlaku setelah disimpan. Statusnya tetap Pending karena tidak ada approval.',
                    'Barcode yang masih ada di draft user lain tidak bisa di-scan.',
                    'Jika roll sudah dimutasi lagi, batalkan mutasi yang terbaru lebih dulu.',
                    'Mutasi tercatat sebagai keluar dari rak asal dan masuk ke rak tujuan, jadi muncul di laporan pemasukan dan pengeluaran.',
                ],
            ],
        ];
    }

    private function menuPengeluaran()
    {
        return [
            [
                'id' => 'permintaan-bahan-baku',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'Permintaan Bahan Baku',
                'icon' => 'fa-solid fa-clipboard-list',
                'route' => 'req-material',
                'fungsi' => 'Meminta fabric dari gudang untuk satu WS, misalnya untuk Cutting.',
                'sumber' => [
                    ['Daftar request', 'Request fabric sesuai tanggal', ['bppb_req']],
                    ['Qty Out dan No Bppb', 'Pengeluaran yang dibuat dari request tersebut', ['bppb']],
                    ['Pilihan WS dan Job Order', 'WS sesuai tipe yang dipilih', ['act_costing', 'so', 'jo', 'jo_det']],
                    ['Stok item', 'Stok fabric untuk WS tersebut', ['data_stock_fabric']],
                    ['Tujuan', 'Master supplier selain line', ['mastersupplier']],
                ],
                'simpan' => 'Klik Add Data, pilih tujuan dan job order, isi qty per item, lalu simpan. Request bisa dicetak untuk dibawa ke gudang.',
                'tabel_simpan' => ['bppb_req'],
                'dipakai' => 'Pengeluaran Bahan Baku.',
                'hitung' => [
                    'Qty Sisa = Stok – Request lain yang belum dikeluarkan.',
                ],
                'catatan' => [
                    'Qty request tidak boleh melebihi Qty Sisa.',
                    'WS Actual wajib diisi jika tujuannya Production Cutting.',
                    'Request yang sudah punya No Bppb tidak bisa diedit atau di-cancel dari menu ini.',
                    'Tanggal di periode yang sudah closing ditolak.',
                ],
            ],
            [
                'id' => 'pengeluaran-bahan-baku',
                'warna' => '#dc2626',
                'latar' => '#fef2f2',
                'nama' => 'Pengeluaran Bahan Baku',
                'icon' => 'fa-solid fa-dolly',
                'route' => 'out-material',
                'fungsi' => 'Mengeluarkan roll fabric berdasarkan request (BPPB).',
                'sumber' => [
                    ['Daftar BPPB', 'Pengeluaran sesuai tanggal dan filter', ['whs_bppb_h']],
                    ['Pilihan No Request', 'Request fabric yang belum dikeluarkan', ['bppb_req']],
                    ['Pilihan roll', 'Roll item tersebut yang masih punya stok', ['data_stock_fabric']],
                    ['Jenis pengeluaran dan BC', 'Data master', ['mastertransaksi', 'masterpilihan']],
                ],
                'simpan' => 'Klik Add Data, pilih No Request, lalu ambil roll per item secara manual atau dengan scan barcode. Setelah qty sesuai, klik Simpan.',
                'tabel_simpan' => ['whs_bppb_h', 'whs_bppb_det', 'bppb', 'bppb_req'],
                'dipakai' => 'Konfirmasi Pengeluaran, penerimaan di Cutting, dan laporan.',
                'hitung' => [
                    'Stok roll = Saldo awal bulan + Masuk – Keluar, termasuk mutasi lokasi.',
                    'Qty Request ikut diubah menjadi sama dengan total qty yang dikeluarkan.',
                ],
                'catatan' => [
                    'Karena Qty Request ikut berubah, sisa yang belum dikeluarkan harus dibuatkan request baru.',
                    'Qty keluar tidak boleh melebihi stok roll.',
                    'PO Sub wajib diisi untuk pengeluaran ke subkontraktor.',
                    'Tanggal BPPB tidak boleh sebelum tanggal request atau di periode yang sudah closing.',
                    'BPPB hanya bisa diedit atau di-cancel selama Pending. Saat cancel, request-nya bisa ikut dibatalkan.',
                ],
            ],
            [
                'id' => 'retur-bahan-baku',
                'warna' => '#db2777',
                'latar' => '#fdf2f8',
                'nama' => 'Retur Bahan Baku',
                'icon' => 'fa-solid fa-truck-arrow-right',
                'route' => 'retur-material',
                'fungsi' => 'Mengembalikan roll fabric ke supplier (RO).',
                'sumber' => [
                    ['Daftar retur', 'Dokumen RO sesuai tanggal, jenis BC, dan status', ['whs_bppb_h', 'whs_bppb_ro']],
                    ['Data barcode', 'Stok roll di gudang', ['data_stock_fabric']],
                    ['Supplier dan No PO', 'Diambil otomatis dari penerimaan barcode tersebut', ['whs_barcode_in', 'mastersupplier']],
                    ['Harga', 'Harga item di PO', ['po_header', 'po_item']],
                    ['Jenis defect', 'Master defect fabric', ['master_defect']],
                ],
                'simpan' => 'Klik tombol tambah, scan atau upload barcode, sesuaikan qty retur, lengkapi data dokumennya, lalu simpan.',
                'tabel_simpan' => ['whs_bppb_h', 'whs_bppb_ro', 'whs_bppb_det', 'bppb'],
                'dipakai' => 'Konfirmasi Pengeluaran dan laporan.',
                'catatan' => [
                    'Satu RO hanya untuk satu supplier dan satu No PO. Barcode yang berbeda tidak ditambahkan.',
                    'RO hanya bisa diedit atau di-cancel selama Pending.',
                    'Jika item tidak ditemukan di PO, harganya tersimpan 0.',
                    'Tanggal di periode yang sudah closing ditolak.',
                ],
            ],
        ];
    }

    private function menuQc()
    {
        return [
            [
                'id' => 'qc-inspect',
                'warna' => '#4f46e5',
                'latar' => '#eef2ff',
                'nama' => 'QC Inspect',
                'icon' => 'fa-solid fa-magnifying-glass',
                'route' => 'qc-pass',
                'fungsi' => 'Mencatat hasil pemeriksaan fabric per roll dengan sistem 4 poin.',
                'sumber' => [
                    ['Daftar inspeksi', 'Inspeksi sesuai tanggal', ['whs_qc_insp']],
                    ['Item, style, lot, dan supplier', 'Terisi otomatis dari barcode penerimaan', ['whs_lokasi_inmaterial', 'masteritem', 'act_costing']],
                    ['Pilihan defect', 'Master defect yang masih aktif', ['whs_master_defect']],
                    ['Pilihan panjang dan status', 'Data master', ['whs_master_pilihan']],
                ],
                'simpan' => 'Klik New Data, scan barcode, lalu simpan. Di halaman form, isi temuan defect per rentang panjang dan klik Add. Isi panjang aktual, Save per roll, lalu Calculate dan Finish.',
                'tabel_simpan' => ['whs_qc_insp', 'whs_qc_insp_det', 'whs_qc_insp_def', 'whs_qc_insp_sum'],
                'hitung' => [
                    'Total poin = (Up to 3 × 1) + (3–6 × 2) + (6–9 × 3) + (Over 9 × 4).',
                    'Poin per roll = Total poin × 36 × 100 ÷ (Lebar rata-rata × Panjang aktual).',
                    'Roll PASS jika poinnya maksimal 20, di atas itu REJECT.',
                    'Rata-rata semua roll PASS jika maksimal 15.',
                ],
                'catatan' => [
                    'Menu ini memakai akses QC. User Warehouse tanpa akses tersebut akan kembali ke Home.',
                    'Jika rata-rata di atas 15, statusnya dipilih sendiri saat Finish.',
                    'Hasilnya tidak menahan pengeluaran fabric.',
                ],
            ],
            [
                'id' => 'data-penerimaan',
                'warna' => '#059669',
                'latar' => '#ecfdf5',
                'nama' => 'Data Penerimaan',
                'icon' => 'fa-solid fa-boxes-stacked',
                'route' => 'qc-inspect-inmaterial',
                'fungsi' => 'Melihat fabric yang diterima per packing list, item, dan lot, lalu memilih mana yang akan diinspeksi.',
                'sumber' => [
                    ['Packing list, supplier, dan lot', 'Penerimaan yang sudah punya data roll', ['whs_inmaterial_fabric', 'whs_lokasi_inmaterial']],
                    ['Buyer dan style', 'Data costing dari WS roll tersebut', ['act_costing', 'mastersupplier']],
                    ['Color', 'Master item', ['masteritem']],
                    ['Sudah diinspeksi atau belum', 'Dicocokkan dari No PL, lot, dan color', ['qc_inspect_list_inspect']],
                ],
                'simpan' => 'Atur tanggal penerimaan, klik Search, lalu klik tombol inspeksi di baris yang dipilih.',
                'tabel_simpan' => ['qc_inspect_list_inspect'],
                'dipakai' => 'QC Inspect 2.',
                'hitung' => [
                    'Jumlah Roll = banyaknya roll untuk No PL, item, dan lot yang sama.',
                ],
                'catatan' => [
                    'Tanggal awalnya 30 hari terakhir.',
                    'No PL diambil dari No Invoice di penerimaan.',
                    'Penerimaan dari Production Cutting dan Sample tidak ditampilkan.',
                    'Tombol inspeksi tidak aktif jika datanya sudah pernah dibuatkan inspeksi.',
                ],
            ],
            [
                'id' => 'qc-inspect-2',
                'warna' => '#0891b2',
                'latar' => '#ecfeff',
                'nama' => 'QC Inspect 2',
                'icon' => 'fa-solid fa-list-check',
                'route' => 'qc-inspect-inmaterial-header',
                'fungsi' => 'Daftar inspeksi yang dibuat dari Data Penerimaan, beserta roll di dalamnya.',
                'sumber' => [
                    ['Daftar inspeksi', 'Data yang dipilih di menu Data Penerimaan', ['qc_inspect_list_inspect']],
                    ['Daftar roll', 'Roll dengan No PL, lot, dan item yang sama', ['whs_lokasi_inmaterial', 'whs_inmaterial_fabric', 'masteritem']],
                ],
                'simpan' => 'Atur tanggal packing list, klik Search, lalu klik tombol plus untuk membuka daftar roll. Klik Generate untuk menampilkan roll-nya.',
                'catatan' => [
                    'Menu ini belum selesai. Hasil inspeksi per roll belum bisa diisi dari sini.',
                    'Untuk mencatat hasil inspeksi, pakai menu QC Inspect atau modul QC Inspect.',
                ],
            ],
        ];
    }

    private function menuLaporan()
    {
        $menus = [
            [
                'id' => 'pemasukan-detail-item',
                'warna' => '#059669',
                'latar' => '#ecfdf5',
                'nama' => 'Pemasukan Detail Item',
                'icon' => 'fa-solid fa-file-import',
                'route' => 'lap-det-pemasukan',
                'fungsi' => 'Laporan fabric masuk per dokumen dan item, lengkap dengan data BC, PO, dan harga.',
                'sumber' => [
                    ['Penerimaan dan retur masuk', 'BPB dan RI yang tidak di-cancel', ['whs_inmaterial_fabric', 'whs_inmaterial_fabric_det']],
                    ['Mutasi lokasi', 'Mutasi yang masuk ke rak tujuan', ['whs_mut_lokasi_h', 'whs_mut_lokasi']],
                    ['No Aju dan No Daftar', 'Data BPB, atau data penerimaan jika di BPB kosong', ['bpb']],
                    ['No Rak', 'Semua rak item tersebut', ['whs_lokasi_inmaterial']],
                    ['WS Aktual', 'Request fabric, untuk retur yang berasal dari request', ['bppb_req']],
                    ['Panel dan Color Garment', 'BOM item tersebut', ['bom_jo_item', 'masterpanel']],
                ],
                'simpan' => 'Atur tanggal From dan To. Hasilnya bisa di-export ke Excel.',
                'hitung' => [
                    'Qty BPB = Qty Good + Qty Reject.',
                    'Harga dari PO FOC ditampilkan 0.',
                ],
                'catatan' => [
                    'Dokumen yang masih Pending sudah ikut dihitung.',
                    'Mutasi lokasi ikut tampil, jadi totalnya lebih besar dari penerimaan supplier.',
                ],
            ],
            [
                'id' => 'pemasukan-detail-roll',
                'warna' => '#0891b2',
                'latar' => '#ecfeff',
                'nama' => 'Pemasukan Detail Roll',
                'icon' => 'fa-solid fa-barcode',
                'route' => 'lap-det-pemasukanroll',
                'fungsi' => 'Laporan fabric masuk per barcode, lengkap dengan rak, roll, lot, dan harga.',
                'sumber' => [
                    ['Barcode, roll, lot, dan qty', 'Roll yang sudah diberi lokasi', ['whs_lokasi_inmaterial']],
                    ['Dokumen dan supplier', 'Penerimaan, retur, dan mutasi lokasi', ['whs_inmaterial_fabric', 'whs_mut_lokasi_h']],
                    ['Harga', 'Harga item di penerimaan', ['whs_inmaterial_fabric_det']],
                    ['Rate', 'Kurs pajak di tanggal dokumen', ['masterrate']],
                ],
                'simpan' => 'Atur tanggal From dan To. Hasilnya bisa di-export ke Excel.',
                'hitung' => [
                    'Price IDR = Price × Rate. Jika kurs tidak ditemukan, rate dianggap 1.',
                ],
                'catatan' => [
                    'Barang yang belum diberi lokasi belum muncul, jadi totalnya bisa lebih kecil dari Detail Item.',
                    'Harga kosong bisa terjadi jika barcode-nya pertama kali diterima di luar rentang tanggal, misalnya pada mutasi.',
                ],
            ],
            [
                'id' => 'pengeluaran-detail-item',
                'warna' => '#dc2626',
                'latar' => '#fef2f2',
                'nama' => 'Pengeluaran Detail Item',
                'icon' => 'fa-solid fa-file-export',
                'route' => 'lap-det-pengeluaran',
                'fungsi' => 'Laporan fabric keluar per dokumen dan item, lengkap dengan tujuan dan data BC.',
                'sumber' => [
                    ['Pengeluaran dan retur supplier', 'BPPB dan RO yang tidak di-cancel', ['whs_bppb_h', 'whs_bppb_det', 'whs_bppb_ro']],
                    ['Mutasi lokasi', 'Mutasi yang keluar dari rak asal', ['whs_mut_lokasi_h', 'whs_mut_lokasi']],
                    ['WS dan Style', 'Data costing dari WS roll', ['act_costing']],
                    ['WS Aktual', 'Request fabric', ['bppb_req']],
                    ['Panel dan Color Garment', 'BOM item tersebut', ['bom_jo_item', 'masterpanel']],
                ],
                'simpan' => 'Atur tanggal From dan To. Hasilnya bisa di-export ke Excel.',
                'hitung' => [
                    'Qty = jumlah qty semua roll untuk dokumen, WS, item, dan satuan yang sama.',
                ],
                'catatan' => [
                    'Dokumen yang masih Pending sudah ikut dihitung.',
                    'Mutasi lokasi ikut tampil dengan tujuan Mutasi Lokasi.',
                ],
            ],
            [
                'id' => 'pengeluaran-detail-roll',
                'warna' => '#c2410c',
                'latar' => '#fff7ed',
                'nama' => 'Pengeluaran Detail Roll',
                'icon' => 'fa-solid fa-scroll',
                'route' => 'lap-det-pengeluaranroll',
                'fungsi' => 'Laporan fabric keluar per barcode, lengkap dengan rak, roll, dan lot.',
                'sumber' => [
                    ['Pengeluaran dan retur supplier', 'Roll di BPPB dan RO yang tidak di-cancel', ['whs_bppb_h', 'whs_bppb_det', 'whs_bppb_ro']],
                    ['Mutasi lokasi', 'Roll yang dipindah dari rak asal', ['whs_mut_lokasi_h', 'whs_mut_lokasi']],
                    ['No Roll Buyer', 'Data pengeluaran, atau penerimaan jika kosong', ['whs_lokasi_inmaterial']],
                    ['WS Aktual', 'Request fabric', ['bppb_req']],
                ],
                'simpan' => 'Atur tanggal From dan To. Hasilnya bisa di-export ke Excel.',
                'catatan' => [
                    'Dokumen yang masih Pending sudah ikut dihitung.',
                    'Baris yang isinya sama persis digabung, jadi totalnya bisa sedikit berbeda dari Detail Item.',
                ],
            ],
            [
                'id' => 'mutasi-global',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'Mutasi Global',
                'icon' => 'fa-solid fa-globe',
                'route' => 'lap-mutasi-global',
                'fungsi' => 'Saldo awal, masuk, keluar, dan saldo akhir fabric per item, tanpa melihat rak dan WS.',
                'sumber' => [
                    ['Saldo Awal', 'Saldo awal sistem ditambah semua transaksi sebelum tanggal From', ['whs_sa_fabric']],
                    ['Pemasukan', 'Qty Good penerimaan dan retur, ditambah mutasi lokasi', ['whs_inmaterial_fabric_det', 'whs_mut_lokasi']],
                    ['Pengeluaran', 'Pengeluaran dan retur supplier, ditambah mutasi lokasi', ['whs_bppb_h', 'whs_bppb_det', 'whs_mut_lokasi']],
                    ['Nama barang', 'Master item', ['masteritem']],
                ],
                'simpan' => 'Atur tanggal From dan To. Hasilnya bisa di-export ke Excel.',
                'hitung' => [
                    'Saldo Akhir = Saldo Awal + Pemasukan – Pengeluaran.',
                ],
                'catatan' => [
                    'Qty Reject tidak dihitung.',
                    'Mutasi lokasi dihitung di masuk dan keluar, jadi tidak mengubah saldo akhir.',
                    'Item dengan satuan berbeda ditampilkan di baris terpisah.',
                ],
            ],
            [
                'id' => 'mutasi-detail',
                'warna' => '#7c3aed',
                'latar' => '#f5f3ff',
                'nama' => 'Mutasi Detail',
                'icon' => 'fa-solid fa-table-list',
                'route' => 'lap-mutasi-detail',
                'fungsi' => 'Saldo awal, masuk, keluar, dan saldo akhir fabric per rak, WS, dan item.',
                'sumber' => [
                    ['Saldo Awal', 'Saldo bulanan terakhir sebelum tanggal From, ditambah pemasukan setelahnya', ['whs_sa_fabric_copy']],
                    ['Pemasukan', 'Roll yang masuk ke rak, termasuk mutasi', ['whs_lokasi_inmaterial', 'whs_inmaterial_fabric', 'whs_mut_lokasi_h']],
                    ['Pengeluaran', 'Roll yang keluar dari rak, termasuk mutasi', ['whs_bppb_det', 'whs_bppb_h', 'whs_mut_lokasi_h']],
                    ['WS, Style, dan Buyer', 'Data costing', ['act_costing', 'mastersupplier']],
                ],
                'simpan' => 'Atur tanggal From dan To. Hasilnya bisa di-export ke Excel.',
                'hitung' => [
                    'Saldo Akhir = Saldo Awal + Pemasukan – Pengeluaran.',
                    'Saldo Akhir juga dikurangi pengeluaran sebelum tanggal From di bulan itu.',
                ],
                'catatan' => [
                    'Pilih From tanggal 1. Jika di tengah bulan, Saldo Awal belum dikurangi pengeluaran sebelum tanggal itu.',
                    'Saldo bulanan berasal dari Copy Saldo di Mutasi Barcode.',
                    'Periode sebelum 1 November 2025 memakai perhitungan lama.',
                ],
            ],
            [
                'id' => 'mutasi-barcode',
                'warna' => '#db2777',
                'latar' => '#fdf2f8',
                'nama' => 'Mutasi Barcode',
                'icon' => 'fa-solid fa-qrcode',
                'route' => 'lap-mutasi-barcode',
                'fungsi' => 'Saldo awal, masuk, keluar, dan saldo akhir fabric per barcode dan rak.',
                'sumber' => [
                    ['Saldo Awal', 'Saldo bulanan terakhir sebelum tanggal From, ditambah pemasukan setelahnya', ['whs_sa_fabric_copy']],
                    ['Pemasukan', 'Roll yang masuk ke rak, termasuk mutasi', ['whs_lokasi_inmaterial', 'whs_inmaterial_fabric', 'whs_mut_lokasi_h']],
                    ['Pengeluaran', 'Roll yang keluar dari rak, termasuk mutasi', ['whs_bppb_det', 'whs_bppb_h', 'whs_mut_lokasi_h']],
                    ['WS, Style, dan Buyer', 'Data costing', ['act_costing', 'mastersupplier']],
                ],
                'simpan' => 'Atur tanggal From dan To. Hasilnya bisa di-export ke Excel. Di akhir bulan, pilih satu bulan penuh lalu klik Copy Saldo untuk membuat saldo awal bulan berikutnya.',
                'tabel_simpan' => ['whs_sa_fabric_copy'],
                'dipakai' => 'Saldo awal di Mutasi Detail dan Mutasi Barcode, serta cek stok saat pengeluaran.',
                'hitung' => [
                    'Saldo Akhir = Saldo Awal + Pemasukan – Pengeluaran.',
                    'Saldo Akhir juga dikurangi pengeluaran sebelum tanggal From di bulan itu.',
                ],
                'catatan' => [
                    'Pilih From tanggal 1. Jika di tengah bulan, Saldo Awal belum dikurangi pengeluaran sebelum tanggal itu.',
                    'Copy Saldo harus dari tanggal 1 sampai akhir bulan yang sama, dan menimpa saldo bulan berikutnya yang sudah ada.',
                    'Ulangi Copy Saldo jika ada transaksi bulan itu yang berubah.',
                    'Periode sebelum 1 November 2025 memakai perhitungan lama.',
                ],
            ],
            [
                'id' => 'rekonsiliasi-mutasi',
                'warna' => '#4f46e5',
                'latar' => '#eef2ff',
                'nama' => 'Rekonsiliasi Mutasi',
                'icon' => 'fa-solid fa-scale-balanced',
                'route' => 'rekonsiliasi-mutasi',
                'fungsi' => 'Membandingkan total masuk dan keluar di tujuh laporan fabric, lalu mencari dari mana selisihnya.',
                'sumber' => [
                    ['Pemasukan', 'Angka Export Excel Pemasukan Detail Item dan Detail Roll', ['whs_inmaterial_fabric_det', 'whs_lokasi_inmaterial']],
                    ['Pengeluaran', 'Angka Export Excel Pengeluaran Detail Item dan Detail Roll', ['whs_bppb_det', 'whs_mut_lokasi']],
                    ['Mutasi', 'Angka Export Excel Mutasi Global, Detail, dan Barcode', ['whs_sa_fabric', 'whs_sa_fabric_copy']],
                ],
                'simpan' => 'Pilih bulan atau rentang tanggal, lalu klik Proses. Setelah semua laporan selesai dihitung, buka tab selisih untuk melihat rinciannya.',
                'hitung' => [
                    'Selisih = Angka laporan – Angka acuan. Acuannya Pemasukan dan Pengeluaran Detail Item.',
                ],
                'catatan' => [
                    'Hasil disimpan 6 jam. Klik Hitung Ulang setelah ada perbaikan data.',
                    'Rentang tanggal yang panjang butuh waktu lebih lama.',
                    'Menu ini hanya tampil untuk user tertentu.',
                ],
            ],
            [
                'id' => 'barcode-per-rak',
                'warna' => '#0f766e',
                'latar' => '#f0fdfa',
                'nama' => 'Barcode per Rak',
                'icon' => 'fa-solid fa-print',
                'route' => 'barcode-rak',
                'fungsi' => 'Mencetak ulang label roll fabric per rak, dengan qty dan nama rak sesuai stok terakhir.',
                'sumber' => [
                    ['Daftar rak dan roll', 'Stok fabric saat ini', ['data_stock_fabric']],
                    ['Area', 'Master lokasi', ['whs_master_lokasi']],
                    ['No BPB, SJ, dan PO di label', 'Penerimaan pertama barcode tersebut', ['whs_lokasi_inmaterial', 'whs_inmaterial_fabric']],
                    ['Nama barang', 'Master item', ['masteritem']],
                ],
                'simpan' => 'Cari raknya, lalu klik Print untuk mencetak semua roll, atau Detail untuk memilih roll tertentu. Beberapa rak bisa dipilih sekaligus lewat Print Terpilih.',
                'hitung' => [
                    'Roll 1 Of 20 berarti roll nomor 1 dari 20 roll dengan BPB dan lot yang sama.',
                ],
                'catatan' => [
                    'Maksimal 1.000 label sekali cetak.',
                    'Ukuran label 100 × 80 mm.',
                    'Izinkan popup di browser supaya PDF-nya bisa terbuka.',
                ],
            ],
        ];

        // Sama seperti navbar: Rekonsiliasi Mutasi hanya untuk user yang punya akses
        if (!in_array(optional(auth()->user())->username, RekonsiliasiMutasiController::ALLOWED_USERNAMES, true)) {
            $menus = array_values(array_filter($menus, fn($menu) => $menu['id'] != 'rekonsiliasi-mutasi'));
        }

        return $menus;
    }

    private function menuKonfirmasi()
    {
        return [
            [
                'id' => 'konfirmasi-pemasukan',
                'warna' => '#059669',
                'latar' => '#ecfdf5',
                'nama' => 'Konfirmasi Pemasukan',
                'icon' => 'fa-solid fa-circle-check',
                'route' => 'konfirmasi-pemasukan',
                'fungsi' => 'Menyetujui penerimaan dan retur masuk yang masih Pending.',
                'sumber' => [
                    ['Daftar dokumen', 'BPB dan RI berstatus Pending sejak 1 Januari 2026', ['whs_inmaterial_fabric', 'whs_inmaterial_fabric_det']],
                    ['Qty lokasi', 'Roll yang sudah diberi lokasi', ['whs_lokasi_inmaterial']],
                    ['Status No Daftar', 'Data BC di BPB', ['bpb']],
                ],
                'simpan' => 'Periksa detail dokumennya, centang yang sudah sesuai, lalu klik Approve.',
                'tabel_simpan' => ['whs_inmaterial_fabric', 'bpb', 'tbl_list_journal'],
                'dipakai' => 'Transfer BPB, Reverse BPB, dan jurnal accounting.',
                'hitung' => [
                    'Balance = Qty dokumen – Qty yang sudah diberi lokasi.',
                ],
                'catatan' => [
                    'Dokumen tanpa No Daftar tidak bisa di-approve, kecuali jenis INHOUSE.',
                    'Balance yang belum 0 tidak otomatis ditolak, jadi periksa dulu lokasinya.',
                    'Setelah di-approve, dokumen tidak bisa diedit atau di-cancel dari menu penerimaan.',
                    'Jika ada yang gagal, dokumen lain yang dicentang tetap diproses.',
                ],
            ],
            [
                'id' => 'konfirmasi-pengeluaran',
                'warna' => '#dc2626',
                'latar' => '#fef2f2',
                'nama' => 'Konfirmasi Pengeluaran',
                'icon' => 'fa-solid fa-clipboard-check',
                'route' => 'konfirmasi-pengeluaran',
                'fungsi' => 'Menyetujui pengeluaran dan retur ke supplier yang masih Pending.',
                'sumber' => [
                    ['Daftar dokumen', 'BPPB dan RO berstatus Pending sejak 1 Januari 2026', ['whs_bppb_h']],
                    ['Qty dan detail item', 'Roll di dokumen tersebut', ['whs_bppb_det', 'masteritem']],
                ],
                'simpan' => 'Periksa detail dokumennya, centang yang sudah sesuai, lalu klik Approve.',
                'tabel_simpan' => ['whs_bppb_h', 'bppb', 'tbl_list_journal'],
                'dipakai' => 'Transfer BPB, Reverse BPB, dan jurnal accounting.',
                'catatan' => [
                    'Dokumen tanpa No Daftar tetap bisa di-approve, jadi periksa data BC-nya dulu.',
                    'Setelah di-approve, dokumen tidak bisa diedit atau di-cancel dari menu pengeluaran.',
                    'Stok sudah berkurang sejak dokumen disimpan, bukan sejak di-approve.',
                ],
            ],
        ];
    }

    private function menuManageBpb()
    {
        return [
            [
                'id' => 'transfer-bpb',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'Transfer BPB',
                'icon' => 'fa-solid fa-share-from-square',
                'route' => 'transfer-bpb',
                'fungsi' => 'Membuat daftar serah terima dokumen BPB yang sudah di-approve ke accounting.',
                'sumber' => [
                    ['Daftar transfer', 'Transfer sesuai tanggal dan supplier', ['ir_trans_bpb']],
                    ['Pilihan penerimaan', 'BPB fabric yang sudah di-approve dan belum ditransfer', ['bpb', 'po_header']],
                    ['Pilihan pengeluaran', 'BPPB fabric yang sudah di-approve', ['bppb']],
                    ['Supplier', 'Master supplier', ['mastersupplier']],
                ],
                'simpan' => 'Klik tombol tambah, cari BPB sesuai supplier dan tanggal, centang yang akan ditransfer, lalu klik Transfer. Daftarnya bisa dicetak.',
                'tabel_simpan' => ['ir_trans_bpb', 'ir_log_trans', 'bpb'],
                'hitung' => [
                    'Total BPB = (Qty – Qty Reject) × Price, ditambah pajak PO.',
                    'Total BPPB = Qty × Price, tanpa pajak.',
                ],
                'catatan' => [
                    'BPB yang sudah ditransfer hilang dari pilihan. Jika transfernya di-cancel, BPB muncul lagi.',
                    'BPPB tidak ditandai setelah ditransfer, jadi tetap muncul. Periksa dulu supaya tidak dobel.',
                    'Filter supplier hanya berlaku untuk BPB. BPPB dari semua supplier tetap tampil.',
                ],
            ],
            [
                'id' => 'reverse-bpb',
                'warna' => '#c2410c',
                'latar' => '#fff7ed',
                'nama' => 'Reverse BPB',
                'icon' => 'fa-solid fa-arrow-rotate-left',
                'route' => 'maintain-bpb',
                'fungsi' => 'Mengajukan BPB atau BPPB yang sudah di-approve untuk diperbaiki, beserta alasannya.',
                'sumber' => [
                    ['Daftar reverse', 'Pengajuan sesuai tanggal dan status', ['maintain_bpb_h', 'maintain_bpb_det']],
                    ['Pilihan dokumen', 'BPB dan BPPB fabric yang sudah di-approve dan belum diajukan', ['bpb', 'bppb']],
                    ['Status closing', 'Periode closing gudang fabric', ['tbl_closing_periode_fabric_wh']],
                    ['Tanda Verif', 'Dokumen yang sudah ada di data accounting', ['bpb_new', 'bppb_new']],
                ],
                'simpan' => 'Klik tombol tambah, isi keterangan, cari dokumennya, centang dan isi alasan di tiap baris, lalu simpan. Pengajuan bisa dicetak.',
                'tabel_simpan' => ['maintain_bpb_h', 'maintain_bpb_det', 'bpb', 'bppb'],
                'hitung' => [
                    'Total BPB = (Qty – Qty Reject) × Price, ditambah pajak PO.',
                ],
                'catatan' => [
                    'Menu ini hanya mencatat pengajuan. Qty dan status approve dokumennya tidak berubah.',
                    'Keterangan utama dan alasan per dokumen wajib diisi.',
                    'Jika pengajuan di-cancel, BPB bisa diajukan lagi, tetapi BPPB belum muncul kembali di pilihan.',
                ],
            ],
        ];
    }
}
