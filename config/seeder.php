<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Kata Sandi Awal Akun Produksi
    |--------------------------------------------------------------------------
    |
    | Dibaca oleh ProductionAccountSeeder. Kunci array dipakai sebagai username
    | sekaligus role. Isi hanya di file .env yang tidak ikut Git.
    |
    */

    'passwords' => [
        'admin' => env('SEED_ADMIN_PASSWORD'),
        'hr' => env('SEED_HR_PASSWORD'),
        'warehouse' => env('SEED_WAREHOUSE_PASSWORD'),
        'warehouse_head' => env('SEED_WAREHOUSE_HEAD_PASSWORD'),
        'leadership' => env('SEED_LEADERSHIP_PASSWORD'),
    ],

];
