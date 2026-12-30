<?php

namespace App\Http\Controllers;

use PDF;

class PanduanHelpdeskController extends Controller
{
    public function index()
    {
        return view('panduan.index', ['page' => '', 'brandRoute' => 'all-tools', 'containerFluid' => true, 'nama' => 'Helpdesk', 'groups' => $this->groups()]);
    }

    public function exportPdf()
    {
        $pdf = PDF::loadView('panduan.pdf', ['nama' => 'Helpdesk', 'groups' => $this->groups()])->setPaper('a4', 'portrait');

        return $pdf->download('panduan-helpdesk.pdf');
    }

    /**
     * Isi panduan per menu navbar Helpdesk. Tampilannya memakai view panduan bersama (views/panduan),
     * susunan datanya dijelaskan di PanduanSewingController::groups()
     */
    private function groups()
    {
        return [
            ['id' => 'form-bap', 'nama' => 'Form BAP', 'menus' => $this->menuBap()],
            ['id' => 'maintenance-ac', 'nama' => 'Maintenance AC', 'menus' => $this->menuAc()],
        ];
    }

    private function menuBap()
    {
        return [
            [
                'id' => 'buat-form-bap',
                'warna' => '#2563eb',
                'latar' => '#eff6ff',
                'nama' => 'Buat Form BAP',
                'icon' => 'fa-solid fa-file-lines',
                'route' => 'form-bap',
                'fungsi' => 'Membuat berita acara permintaan koreksi data ke IT, lalu memantau statusnya sampai selesai.',
                'sumber' => [
                    ['Isi form BAP', 'Diisi manual di menu ini', ['bap_form']],
                    ['Nama department', 'Data HRIS, yang masih aktif di NAG', ['department_all']],
                    ['Hak akses department', 'Access Role di menu ini', ['user_department']],
                ],
                'simpan' => 'Klik New, pilih Department, isi Modul, No. Dokumen, Tgl. Masalah, Masalah, Penyebab, Usulan, dan Keterangan, lalu klik Simpan. Klik ikon printer untuk mencetak berita acaranya. Untuk melihat data lama, atur tanggal dan Status, lalu klik Cari.',
                'tabel_simpan' => ['bap_form', 'user_department'],
                'dipakai' => 'Dashboard Helpdesk, pilihan Form BAP.',
                'hitung' => [
                    'Total Form = Proses + Selesai + Cancel.',
                    'Proses = form yang belum ditandai selesai dan tidak dicancel.',
                ],
                'catatan' => [
                    'Hanya Department yang wajib diisi. No. Form dibuat otomatis, contohnya BAP-311226-01.',
                    'Tabel dan pilihan Department hanya berisi department yang diberikan ke user lewat Access Role. Kalau kosong, minta IT menambahkan aksesnya.',
                    'Tombol Access Role dan tanda selesai hanya muncul untuk user IT tertentu.',
                    'Form yang sudah selesai tidak bisa diedit atau dicancel, tetapi masih bisa dicetak.',
                    'Form yang dicancel bisa dikembalikan oleh pembuatnya atau user IT tertentu.',
                    'Keterangan tercetak di bagian Note.',
                    'Angka ringkasan mengikuti tanggal, tidak mengikuti filter Status.',
                ],
            ],
        ];
    }

    private function menuAc()
    {
        return [
            [
                'id' => 'buat-form-maintenance-ac',
                'warna' => '#0891b2',
                'latar' => '#ecfeff',
                'nama' => 'Buat Form Maintenance AC',
                'icon' => 'fa-solid fa-snowflake',
                'route' => 'dashboard-mt-ac',
                'fungsi' => 'Mengajukan perbaikan atau perawatan AC, lalu memantau pengerjaannya oleh teknisi.',
                'sumber' => [
                    ['Isi form dan status', 'Diisi manual di menu ini', ['maintenance_ac_form']],
                    ['Nama department', 'Data HRIS, yang masih aktif di NAG', ['department_all']],
                ],
                'simpan' => 'Klik Buat Form, pilih Department, isi Tgl. Form dan Keterangan, lalu klik Simpan. Teknisi klik Mulai Pengerjaan, mengisi Usulan lewat tombol Ubah, lalu klik Pekerjaan Selesai. Setelah itu teknisi mengisi Penyelesaian lewat tombol Ubah.',
                'tabel_simpan' => ['maintenance_ac_form'],
                'dipakai' => 'Dashboard Helpdesk, pilihan Form Maintenance AC.',
                'hitung' => [
                    'Durasi = waktu selesai – waktu mulai pengerjaan.',
                    'Kalau belum selesai, durasi dihitung sampai sekarang dan diberi tanda (berjalan).',
                    'Total Form = Draft + On Progress + Done + Cancel.',
                ],
                'catatan' => [
                    'Urutan status: DRAFT, ON PROGRESS, DONE. Form baru selalu DRAFT.',
                    'No. Form dibuat otomatis mengikuti Tgl. Form, contohnya MAC-311226-01.',
                    'Tgl. Form tidak boleh sebelum hari ini. Aturan ini juga berlaku saat mengubah DRAFT, jadi DRAFT lama harus diganti tanggalnya dulu.',
                    'DRAFT hanya bisa diubah atau dicancel oleh pembuatnya atau user IT tertentu.',
                    'Usulan hanya bisa diisi saat ON PROGRESS, dan Penyelesaian hanya setelah DONE.',
                    'Form yang dicancel kembali menjadi DRAFT kalau dikembalikan.',
                    'Semua user yang membuka menu ini melihat form dari semua department.',
                    'Angka ringkasan mengikuti tanggal, tidak mengikuti filter Status.',
                ],
            ],
        ];
    }
}
