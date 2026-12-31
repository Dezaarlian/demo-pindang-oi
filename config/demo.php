<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Mode Demo (Read-Only / Amati Tiru)
    |--------------------------------------------------------------------------
    |
    | Jika diaktifkan, siapapun dapat mengakses dan menjelajahi aplikasi
    | tanpa login manual, namun seluruh operasi tulis (CRUD) diblokir.
    |
    */
    'enabled' => (bool) env('DEMO_MODE', false),

    // Otomatis masuk sebagai akun demo saat pengunjung membuka aplikasi
    'auto_login' => (bool) env('DEMO_AUTO_LOGIN', true),

    // Role awal saat pengunjung pertama kali membuka demo
    'default_role' => env('DEMO_DEFAULT_ROLE', 'Pimpinan'),

    // Username default yang diprioritaskan jika tersedia & aktif
    'default_username' => env('DEMO_USERNAME', 'sukendrosuryowiguno'),

    // Izinkan pengunjung berganti role preview (Pimpinan, Admin, Ketua Tim, Anggota Tim) di session
    'allow_role_switch' => (bool) env('DEMO_ALLOW_ROLE_SWITCH', true),

    // Izinkan unduh/export Excel & PDF (read-only) tanpa mencatat log ke database
    'allow_exports' => (bool) env('DEMO_ALLOW_EXPORTS', true),

    // Tampilkan banner Mode Demo & switcher role di bagian atas halaman
    'show_banner' => (bool) env('DEMO_SHOW_BANNER', true),

    // Sembunyikan halaman Panduan Developer internal saat mode demo aktif
    'block_developer_guide' => (bool) env('DEMO_BLOCK_DEVELOPER_GUIDE', true),

    // Daftar role yang bisa dipreview pengunjung di mode demo
    'roles' => [
        'Pimpinan',
        'Admin',
        'Ketua Tim',
        'Anggota Tim',
    ],
];
