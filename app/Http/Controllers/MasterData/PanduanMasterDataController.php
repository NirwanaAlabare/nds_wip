<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use PDF;

class PanduanMasterDataController extends Controller
{
    public function index()
    {
        return view('panduan.index', ['page' => '', 'brandRoute' => 'all-tools', 'containerFluid' => true, 'nama' => 'Master Data', 'groups' => $this->groups()]);
    }

    public function exportPdf()
    {
        $pdf = PDF::loadView('panduan.pdf', ['nama' => 'Master Data', 'groups' => $this->groups()])->setPaper('a4', 'portrait');

        return $pdf->download('panduan-master-data.pdf');
    }

    /**
     * Isi panduan per menu navbar Master Data. Tampilannya memakai view panduan bersama (views/panduan),
     * susunan datanya dijelaskan di PanduanSewingController::groups()
     */
    private function groups()
    {
        return [
            ['id' => 'master-data', 'nama' => 'Master Data', 'menus' => $this->menuMasterData()],
            ['id' => 'master-general', 'nama' => 'Master General', 'menus' => $this->menuMasterGeneral()],
        ];
    }

    private function menuMasterData()
    {
        return [
            [
                'id' => 'dashboard-master',
                'warna' => '#4f46e5',
                'latar' => '#eef2ff',
                'nama' => 'Dashboard',
                'icon' => 'fa-solid fa-gauge',
                'route' => 'dashboard-master-data',
                'fungsi' => 'Melihat jumlah data master yang aktif dan tidak aktif, serta mencari data dengan cepat.',
                'sumber' => [
                    ['Customer dan supplier', 'Master Signalbit', ['mastersupplier']],
                    ['Item General Old', 'Master Signalbit', ['masteritem']],
                    ['Item General New', 'Database NDS', ['master_item_generals']],
                    ['Group dan Sub Group', 'Database NDS', ['master_general_groups', 'master_general_subgroups']],
                ],
                'simpan' => 'Klik kartu untuk membuka daftarnya, atau klik Active dan Inactive untuk daftar dengan status itu. Untuk mencari, pilih jenis datanya di Quick search, ketik kata kuncinya, lalu klik Search.',
                'hitung' => [
                    'Persen active = Jumlah active ÷ Total data × 100.',
                ],
                'catatan' => [
                    'Tombol New di kartu langsung membuka form tambah data.',
                    'Status Blocked hanya ada di supplier.',
                    'Kalau kartu di bagian General tidak muncul, berarti database NDS sedang tidak terbaca.',
                ],
            ],
            [
                'id' => 'master-customer',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'Master Customer',
                'icon' => 'fa-solid fa-user-tie',
                'route' => 'master-data-customer',
                'fungsi' => 'Mengatur data customer atau buyer.',
                'sumber' => [
                    ['Data customer', 'Diisi di menu ini', ['mastersupplier']],
                    ['Pilihan Category', 'Master Signalbit', ['masterpilihan']],
                    ['Term of Payment', 'Master Signalbit', ['masterpterms']],
                    ['Akun CoA', 'Master Signalbit', ['mastercoa']],
                ],
                'simpan' => 'Klik Create, isi Code, Customer Name, NPWP, Area, dan Category, lalu klik Save. Untuk memperbaiki, klik Edit di kolom Action.',
                'tabel_simpan' => ['mastersupplier'],
                'dipakai' => 'Transaksi di Signalbit dan NDS yang memilih customer, misalnya costing dan pengeluaran barang.',
                'catatan' => [
                    'Customer dan supplier tersimpan di tabel yang sama, dibedakan oleh tipenya.',
                    'Nama customer tidak boleh sama dengan customer lain.',
                    'Facility wajib diisi kalau Area-nya Local.',
                    'Isi tanda - kalau tidak ada NPWP.',
                    'Code tidak bisa diganti kalau customer sudah dipakai transaksi.',
                    'Tidak ada tombol hapus. Customer yang tidak dipakai lagi cukup diubah menjadi Inactive.',
                    'Riwayat perubahan ada di tab History pada tombol Show.',
                ],
            ],
            [
                'id' => 'master-supplier',
                'warna' => '#059669',
                'latar' => '#ecfdf5',
                'nama' => 'Master Supplier',
                'icon' => 'fa-solid fa-truck-field',
                'route' => 'master-data-supplier',
                'fungsi' => 'Mengatur data supplier, termasuk status blokir dan penilaian pembayarannya.',
                'sumber' => [
                    ['Data supplier', 'Diisi di menu ini', ['mastersupplier']],
                    ['Pilihan Category', 'Master Signalbit', ['masterpilihan']],
                    ['Term of Payment', 'Master Signalbit', ['masterpterms']],
                    ['Akun CoA', 'Master Signalbit', ['mastercoa']],
                    ['Rekening bank', 'Master rekening supplier', ['master_supplier_bank']],
                ],
                'simpan' => 'Klik Create, isi Code, Supplier Name, NPWP, Type, dan Category, lalu klik Save. Untuk memperbaiki, klik Edit di kolom Action.',
                'tabel_simpan' => ['mastersupplier'],
                'dipakai' => 'Transaksi di Signalbit dan NDS yang memilih supplier, misalnya penerimaan barang.',
                'catatan' => [
                    'Nama supplier tidak boleh sama dengan supplier lain.',
                    'Customs Classification wajib diisi kalau Type-nya Local.',
                    'NIB boleh kosong. Kalau diisi, harus 13 angka.',
                    'Status Blocked wajib disertai alasan.',
                    'Code tidak bisa diganti kalau supplier sudah dipakai transaksi.',
                    'Rekening bank hanya bisa dilihat lewat tombol Show, tidak bisa diisi di menu ini.',
                    'Tidak ada tombol hapus. Supplier yang tidak dipakai lagi cukup diubah menjadi Inactive.',
                ],
            ],
        ];
    }

    private function menuMasterGeneral()
    {
        return [
            [
                'id' => 'group-general',
                'warna' => '#7c3aed',
                'latar' => '#f5f3ff',
                'nama' => 'Group General',
                'icon' => 'fa-solid fa-layer-group',
                'route' => 'master-data-group-general',
                'fungsi' => 'Mengatur group dan sub group untuk barang umum (non-produksi).',
                'sumber' => [
                    ['Daftar group', 'Diisi di menu ini', ['master_general_groups']],
                    ['Daftar sub group', 'Diisi di menu ini', ['master_general_subgroups']],
                    ['Item yang memakai kode sub group', 'Item General New', ['master_item_generals']],
                ],
                'simpan' => 'Klik Create, pilih atau ketik Group, isi Sub Group Code, Sub Group, Accounting, dan Customs, lalu klik Save.',
                'tabel_simpan' => ['master_general_groups', 'master_general_subgroups'],
                'dipakai' => 'Item General New.',
                'catatan' => [
                    'Kalau nama Group belum ada, group baru dibuat otomatis saat disimpan. Periksa ejaannya dulu.',
                    'Sub Group Code berisi 2 sampai 10 huruf atau angka tanpa spasi, dan tidak boleh sama dengan yang lain.',
                    'Sub Group Code menjadi awalan Item Code, misalnya ATK menjadi ATK-1, ATK-2.',
                    'Sub Group Code tidak bisa diganti kalau sudah dipakai item.',
                    'Accounting hanya EXPENSE atau ASSET.',
                    'Sub group tidak bisa dihapus, hanya diubah menjadi Inactive. Group hanya bisa dihapus kalau tidak punya sub group.',
                ],
            ],
            [
                'id' => 'item-general',
                'warna' => '#c2410c',
                'latar' => '#fff7ed',
                'nama' => 'Item General',
                'icon' => 'fa-solid fa-boxes-stacked',
                'route' => 'master-data-item',
                'fungsi' => 'Mengatur daftar barang umum (non-produksi). Ada dua tab dengan data terpisah: New dan Old.',
                'sumber' => [
                    ['Item tab New', 'Database NDS', ['master_item_generals']],
                    ['Group, sub group, dan unit', 'Database NDS', ['master_general_groups', 'master_general_subgroups', 'master_units']],
                    ['Item tab Old', 'Master Signalbit', ['masteritem']],
                    ['Inventory Mapping', 'Master Signalbit', ['mapping_category']],
                    ['Akun CoA tab Old', 'Master Signalbit', ['mastercoa_v2']],
                ],
                'simpan' => 'Pilih tab New atau Old, lalu klik Create. Di New, pilih Group, Sub Group, dan Facility, lalu isi Description, Color, Size, dan Unit. Di Old, isi Item Code, Description, Color, Size, dan Inventory Mapping. Setelah itu klik Save.',
                'tabel_simpan' => ['master_item_generals', 'masteritem'],
                'dipakai' => 'Input Request di Purchasing (item tab New).',
                'hitung' => [
                    'Item Code New = Sub Group Code + nomor terakhir ditambah 1, misalnya ATK-3.',
                ],
                'catatan' => [
                    'Menu ini terbuka di tab Old. Klik Item General New untuk pindah.',
                    'Data di New tidak otomatis masuk ke Old, begitu juga sebaliknya.',
                    'Di New, Item Code, Group, dan Sub Group tidak bisa diganti setelah disimpan. Sub group yang Inactive tidak bisa dipilih.',
                    'Di Old, empat akun CoA wajib diisi kalau Inventory Mapping-nya persediaan ATK atau UMUM.',
                    'Isi tanda - kalau tidak ada Color atau Size.',
                    'Gambar boleh kosong. Formatnya JPG, PNG, atau WEBP.',
                    'Tidak ada tombol hapus. Item yang tidak dipakai lagi cukup diubah menjadi Inactive.',
                ],
            ],
        ];
    }
}
