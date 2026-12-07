<?php

namespace App\Http\Controllers\General;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;

// Halaman All Tools : semua tools dari tiap modul (config/tools.php), hanya modul yang boleh diakses user
class AllToolsController extends Controller
{
    public function index()
    {
        $categories = config('tools.categories', []);

        // Modul yang boleh diakses (role sama dengan middleware route tools modul)
        $modules = collect(config('tools.modules', []))->filter(function ($module) {
            return Route::has($module['route']) && Blade::check('role', $module['role']);
        })->map(function ($module, $key) {
            return array_merge($module, [
                'key' => $key,
                'url' => route($module['route']),
            ]);
        });

        $tools = collect(config('tools.tools', []))->filter(function ($tool) use ($modules) {
            return $modules->has($tool['module']);
        })->map(function ($tool, $index) use ($modules) {
            $module = $modules->get($tool['module']);

            // Tool dengan halaman sendiri langsung ke route-nya,
            // selain itu buka halaman tools modul lalu card tool-nya dibuka otomatis (?tool=judul)
            $url = (isset($tool['route']) && Route::has($tool['route']))
                ? route($tool['route'])
                : $module['url'].'?tool='.urlencode($tool['title']);

            return [
                'id' => $index,
                'module' => $tool['module'],
                'section' => $tool['section'],
                'category' => $tool['category'],
                'title' => $tool['title'],
                'desc' => $tool['desc'] ?? '',
                'keywords' => $tool['keywords'] ?? '',
                'url' => $url,
                'direct' => isset($tool['route']),
            ];
        })->values();

        return view('general.tools.all-tools', [
            'categories' => $categories,
            'modules' => $modules->values(),
            'tools' => $tools,
        ]);
    }
}
