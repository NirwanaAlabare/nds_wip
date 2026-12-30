<?php

namespace App\Http\Controllers\General;

use App\Http\Controllers\Controller;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Halaman Panduan Modul (dibuka dari All Tools) : daftar panduan semua modul yang boleh dibuka user
class PanduanModulController extends Controller
{
    // Tipe user yang diloloskan middleware lama (Is...), dipakai untuk menyaring daftar panduan
    private const TIPE = [
        'warehouse' => ['warehouse'],
        'fg-stock' => ['Fgstock'],
        'packing' => ['ppic', 'packing'],
        'finishgood' => ['ppic', 'packing', 'finishgood'],
        'bc' => ['ppic', 'packing', 'finishgood', 'bc'],
        'ga' => ['ga'],
        'marketing' => ['ppic', 'marketing', 'packing'],
    ];

    public function index()
    {
        $groups = collect($this->groups())->map(function ($group) {
            $group['moduls'] = array_filter($group['moduls'], function ($modul) {
                return $this->bolehDibuka($modul['route']);
            });

            return $group;
        })->filter(function ($group) {
            return count($group['moduls']) > 0;
        });

        return view('panduan.modul', ['page' => '', 'brandRoute' => 'all-tools', 'containerFluid' => true, 'groups' => $groups]);
    }

    // Mengikuti middleware route panduannya, supaya yang tampil pasti bisa dibuka
    private function bolehDibuka($routeName)
    {
        $user = auth()->user();

        foreach (Route::getRoutes()->getByName($routeName)->gatherMiddleware() as $middleware) {
            [$nama, $roles] = array_pad(explode(':', $middleware, 2), 2, '');

            if ($nama == 'role') {
                // Request ajax: kalau ditolak hanya mengembalikan json, tidak menulis pesan error ke session
                $request = Request::create('/', 'GET', [], [], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
                $lolos = (new RoleMiddleware)->handle($request, function () {
                    return true;
                }, ...explode(',', $roles)) === true;
            } else {
                $lolos = !isset(self::TIPE[$nama]) || in_array($user->type, array_merge(['admin', 'superadmin'], self::TIPE[$nama]));
            }

            if (!$lolos) {
                return false;
            }
        }

        return true;
    }

    private function groups()
    {
        return [
            [
                'nama' => 'Order & Perencanaan',
                'icon' => 'fa-solid fa-clipboard-list',
                'warna' => '#1d4ed8',
                'latar' => '#eaf1ff',
                'moduls' => [
                    ['nama' => 'Marketing', 'route' => 'panduan-marketing', 'icon' => 'fa-solid fa-bullhorn'],
                    ['nama' => 'PPIC', 'route' => 'panduan-ppic', 'icon' => 'fa-solid fa-calendar-days'],
                    ['nama' => 'Purchasing', 'route' => 'panduan-purchasing', 'icon' => 'fa-solid fa-cart-shopping'],
                    ['nama' => 'Worksheet', 'route' => 'panduan-worksheet', 'icon' => 'fa-solid fa-file-lines'],
                ],
            ],
            [
                'nama' => 'Gudang',
                'icon' => 'fa-solid fa-warehouse',
                'warna' => '#0f766e',
                'latar' => '#e6f7f4',
                'moduls' => [
                    ['nama' => 'Warehouse Fabric', 'route' => 'panduan-warehouse', 'icon' => 'fa-solid fa-warehouse'],
                    ['nama' => 'Fabric Inspection', 'route' => 'panduan-fabric-inspection', 'icon' => 'fa-solid fa-magnifying-glass'],
                    ['nama' => 'FG Stock', 'route' => 'panduan-fg-stock', 'icon' => 'fa-solid fa-boxes-stacked'],
                    ['nama' => 'Whs Soljer', 'route' => 'panduan-whs-soljer', 'icon' => 'fa-solid fa-pallet'],
                    ['nama' => 'Stock Opname', 'route' => 'panduan-stock-opname', 'icon' => 'fa-solid fa-clipboard-check'],
                ],
            ],
            [
                'nama' => 'Produksi',
                'icon' => 'fa-solid fa-industry',
                'warna' => '#c2410c',
                'latar' => '#fff1e7',
                'moduls' => [
                    ['nama' => 'Marker', 'route' => 'panduan-marker', 'icon' => 'fa-solid fa-marker'],
                    ['nama' => 'Cutting', 'route' => 'panduan-cutting', 'icon' => 'fa-solid fa-scissors'],
                    ['nama' => 'Stocker', 'route' => 'panduan-stocker', 'icon' => 'fa-solid fa-ticket'],
                    ['nama' => 'DC', 'route' => 'panduan-dc', 'icon' => 'fa-solid fa-diagram-project'],
                    ['nama' => 'Sewing', 'route' => 'panduan-sewing', 'icon' => 'fa-solid fa-shirt'],
                    ['nama' => 'Packing', 'route' => 'panduan-packing', 'icon' => 'fa-solid fa-box'],
                    ['nama' => 'Finish Good', 'route' => 'panduan-finish-good', 'icon' => 'fa-solid fa-truck'],
                    ['nama' => 'Industrial Engineering', 'route' => 'panduan-industrial-engineering', 'icon' => 'fa-solid fa-stopwatch'],
                ],
            ],
            [
                'nama' => 'Keuangan & Laporan',
                'icon' => 'fa-solid fa-chart-pie',
                'warna' => '#6d28d9',
                'latar' => '#f3eeff',
                'moduls' => [
                    ['nama' => 'Accounting', 'route' => 'panduan-accounting', 'icon' => 'fa-solid fa-calculator'],
                    ['nama' => 'Export Import', 'route' => 'panduan-export-import', 'icon' => 'fa-solid fa-ship'],
                    ['nama' => 'Report BC', 'route' => 'panduan-report-bc', 'icon' => 'fa-solid fa-file-invoice'],
                    ['nama' => 'Document Report', 'route' => 'panduan-document-report', 'icon' => 'fa-solid fa-folder-open'],
                    ['nama' => 'Management Report', 'route' => 'panduan-management-report', 'icon' => 'fa-solid fa-chart-line'],
                ],
            ],
            [
                'nama' => 'Umum',
                'icon' => 'fa-solid fa-layer-group',
                'warna' => '#be185d',
                'latar' => '#fdeef6',
                'moduls' => [
                    ['nama' => 'Master Data', 'route' => 'panduan-master-data', 'icon' => 'fa-solid fa-database'],
                    ['nama' => 'G.A.I.S', 'route' => 'panduan-gais', 'icon' => 'fa-solid fa-building'],
                    ['nama' => 'Asset Management', 'route' => 'panduan-asset-management', 'icon' => 'fa-solid fa-laptop'],
                    ['nama' => 'Mutasi Mesin', 'route' => 'panduan-mutasi-mesin', 'icon' => 'fa-solid fa-gears'],
                    ['nama' => 'Helpdesk', 'route' => 'panduan-helpdesk', 'icon' => 'fa-solid fa-headset'],
                    ['nama' => 'Manage User', 'route' => 'panduan-manage-user', 'icon' => 'fa-solid fa-users-gear'],
                    ['nama' => 'Tools', 'route' => 'panduan-tools', 'icon' => 'fa-solid fa-toolbox'],
                ],
            ],
        ];
    }
}
