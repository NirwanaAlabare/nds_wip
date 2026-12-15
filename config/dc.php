<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Cek saldo WIP Cutting saat simpan DC In
    |--------------------------------------------------------------------------
    | Sebelum DC In disimpan, qty stocker baru dibandingkan dengan saldo akhir
    | WIP Cutting (stock checker) per ws / color / size / panel / part.
    |
    | off   : tidak dicek
    | warn  : tetap disimpan, kekurangan saldo ditampilkan sebagai peringatan & dicatat di log DC In
    | block : tidak disimpan kalau ada saldo yang kurang
    |
    | Kalau pengecekan sendiri gagal (error / query bermasalah), DC In tetap disimpan
    | dan errornya dicatat di laravel.log, supaya scan DC tidak berhenti karena checker.
    */
    'wip_cutting_check' => env('DC_IN_WIP_CUTTING_CHECK', 'off'),
];
