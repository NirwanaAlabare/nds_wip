<?php

namespace App\Http\Controllers;

use PDF;

class PanduanManageUserController extends Controller
{
    public function index()
    {
        return view('panduan.index', ['page' => '', 'brandRoute' => 'all-tools', 'containerFluid' => true, 'nama' => 'Manage User', 'groups' => $this->groups()]);
    }

    public function exportPdf()
    {
        $pdf = PDF::loadView('panduan.pdf', ['nama' => 'Manage User', 'groups' => $this->groups()])->setPaper('a4', 'portrait');

        return $pdf->download('panduan-manage-user.pdf');
    }

    /**
     * Isi panduan per menu navbar Manage User. Tampilannya memakai view panduan bersama (views/panduan),
     * susunan datanya dijelaskan di PanduanSewingController::groups()
     */
    private function groups()
    {
        return [
            ['id' => 'manage', 'nama' => 'Manage', 'menus' => $this->menuManage()],
        ];
    }

    private function menuManage()
    {
        return [
            [
                'id' => 'user',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'User',
                'icon' => 'fa-solid fa-user-group',
                'route' => 'manage-user',
                'fungsi' => 'Membuat dan mengatur akun login NDS, termasuk role yang menentukan modul apa saja yang bisa dibuka.',
                'sumber' => [
                    ['Akun', 'User yang dibuat di menu ini', ['users']],
                    ['Role user', 'Menu Role', ['user_role', 'roles']],
                    ['Access', 'Menu Access, lewat role yang dimiliki user', ['role_access', 'access']],
                ],
                'simpan' => 'Klik Baru, isi Name, Username, Password, dan Type, pilih Roles, lalu klik Simpan. Untuk mengubah, klik tombol edit. Role baru ditambah lewat Add Roles, dan role lama dihapus dari tabel Roles di bawahnya.',
                'tabel_simpan' => ['users', 'user_role'],
                'dipakai' => 'Login NDS dan hak akses di semua modul.',
                'catatan' => [
                    'Role dan Type sama-sama dipakai. Sebagian besar modul memeriksa access dari role, tetapi beberapa modul memeriksa Type, misalnya Document Report.',
                    'Role bernama admin dan superadmin membuka hampir semua modul. Menu Manage User hanya untuk role superadmin.',
                    'Cutting Unlocker hanya berlaku kalau Type-nya admin atau superadmin. User ini bisa membuka form cutting yang terkunci.',
                    'Type PACKINGLINE wajib memilih peran: Operator, Leader, atau Manager.',
                    'Saat edit, kosongkan New Password kalau password tidak diganti.',
                    'Di Add Roles, jangan pilih role yang sudah dimiliki, karena akan tersimpan dua kali.',
                    'Tanggal Awal dan Tanggal Akhir belum menyaring data. Semua user selalu tampil.',
                ],
            ],
            [
                'id' => 'role',
                'warna' => '#7c3aed',
                'latar' => '#f5f3ff',
                'nama' => 'Role',
                'icon' => 'fa-solid fa-user-gear',
                'route' => 'manage-role',
                'fungsi' => 'Mengelompokkan beberapa access menjadi satu role, supaya bisa langsung dipasang ke user.',
                'sumber' => [
                    ['Role', 'Role yang dibuat di menu ini', ['roles']],
                    ['Access di tiap role', 'Menu Access', ['role_access', 'access']],
                ],
                'simpan' => 'Klik Baru, isi Role Name, pilih Accesses, lalu klik Simpan. Untuk mengubah, klik tombol edit. Access baru ditambah lewat Add Accesses, dan access lama dihapus dari tabel Accesses di bawahnya.',
                'tabel_simpan' => ['roles', 'role_access'],
                'dipakai' => 'Pilihan Roles di menu User.',
                'catatan' => [
                    'Perubahan access di satu role berlaku untuk semua user yang memakai role itu.',
                    'Jangan ganti nama role superadmin, admin, management, dan meja, karena sistem mengenalinya dari namanya.',
                    'Role yang masih dipakai user tetap bisa dihapus. User tersebut langsung kehilangan access dari role itu.',
                    'Di Add Accesses, jangan pilih access yang sudah ada, karena akan tersimpan dua kali.',
                    'Tanggal Awal dan Tanggal Akhir belum menyaring data.',
                ],
            ],
            [
                'id' => 'access',
                'warna' => '#059669',
                'latar' => '#ecfdf5',
                'nama' => 'Access',
                'icon' => 'fa-solid fa-user-gear',
                'route' => 'manage-access',
                'fungsi' => 'Daftar nama access. Tiap access membuka modul tertentu, misalnya sewing atau warehouse.',
                'sumber' => [
                    ['Access', 'Access yang dibuat di menu ini', ['access']],
                ],
                'simpan' => 'Klik Baru, isi Access Name, lalu klik Simpan. Setelah itu, pasang access-nya ke role di menu Role.',
                'tabel_simpan' => ['access'],
                'dipakai' => 'Pilihan Accesses di menu Role.',
                'catatan' => [
                    'Access baru belum membuka apa-apa sampai namanya dipasang di program oleh tim IT.',
                    'Jangan ganti nama access yang sudah dipakai. Kalau namanya berubah, user tidak bisa lagi membuka modulnya.',
                    'Access "all" membuka semua modul yang memakai access, kecuali accounting dan management.',
                    'Access yang masih dipakai role tidak bisa dihapus.',
                    'Tanggal Awal dan Tanggal Akhir belum menyaring data.',
                ],
            ],
            [
                'id' => 'line',
                'warna' => '#c2410c',
                'latar' => '#fff7ed',
                'nama' => 'Line',
                'icon' => 'fa-solid fa-users-line',
                'route' => 'manage-user-line',
                'fungsi' => 'Membuat dan mengatur akun line untuk input output produksi, beserta sub user-nya.',
                'sumber' => [
                    ['Akun line', 'User line Signalbit', ['userpassword']],
                    ['Sub user', 'Dibuat otomatis saat line disimpan', ['user_sb_wip']],
                    ['Pengecekan sebelum hapus', 'Output sewing dan packing', ['output_rfts', 'output_defects', 'output_rejects', 'output_rfts_packing', 'output_defects_packing', 'output_rejects_packing']],
                ],
                'simpan' => 'Klik Baru, isi Name, Username, Password, dan Group. Isi jumlah Sub User, lalu klik Simpan. Untuk menambah sub user, klik tombol edit lalu isi Add Sub User.',
                'tabel_simpan' => ['userpassword', 'user_sb_wip'],
                'dipakai' => 'Pilihan line di modul lain, misalnya Loading Line di DC, dan pencatatan output per line.',
                'hitung' => [
                    'Jumlah akun yang dibuat = 1 akun utama + jumlah Sub User. Isian awalnya 5, jadi terbentuk 6 akun.',
                    'Nama sub user = username line ditambah nomor urut, misalnya line_01_1.',
                ],
                'catatan' => [
                    'Hanya group sewing, mending, spot cleaning, shading, QC reject, dan secondary sewing yang tampil.',
                    'Line yang di-Lock tidak muncul lagi di pilihan line. Lock saat membuat line baru tidak tersimpan, jadi atur lewat edit.',
                    'Saat edit, biarkan password yang sudah terisi kalau tidak diganti. Kalau dikosongkan, perubahan gagal disimpan.',
                    'Username dan password baru hanya berlaku untuk akun utama. Sub user yang lama tetap memakai yang lama.',
                    'Setiap kali line diedit, tanda Sample di akun utamanya hilang, walaupun tetap dicentang.',
                    'Line atau sub user yang sudah punya output tidak bisa dihapus. Pakai Lock saja.',
                    'Password line terlihat di tabel, jadi jangan bagikan tampilan menu ini.',
                    'Tanggal Awal dan Tanggal Akhir belum menyaring data.',
                ],
            ],
        ];
    }
}
