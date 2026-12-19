<?php

return [
    'kategori' => [
        'Makanan Utama',
        'Lauk dan Sayur',
        'Jajanan dan Kue',
        'Minuman Tradisional',
        'Sambal dan Bumbu',
    ],

    'daerah' => [
        'Jawa Timur',
        'Jawa Tengah',
        'DI Yogyakarta',
        'Jawa Barat',
        'Sumatera Barat',
        'Sumatera Selatan',
        'Sulawesi Selatan',
        'Bali',
        'Maluku dan Papua',
        'Lainnya',
    ],

    'daerah_coords' => [
        'Sumatera Barat'   => ['lat' => -0.9471, 'lng' => 100.4172, 'zoom' => 7, 'wilayah' => 'Sumatera'],
        'Sumatera Selatan' => ['lat' => -2.9761, 'lng' => 104.7754, 'zoom' => 7, 'wilayah' => 'Sumatera'],
        'Jawa Barat'       => ['lat' => -6.9175, 'lng' => 107.6191, 'zoom' => 8, 'wilayah' => 'Jawa'],
        'Jawa Tengah'      => ['lat' => -7.1510, 'lng' => 110.1403, 'zoom' => 8, 'wilayah' => 'Jawa'],
        'DI Yogyakarta'    => ['lat' => -7.8754, 'lng' => 110.4262, 'zoom' => 9, 'wilayah' => 'Jawa'],
        'Jawa Timur'       => ['lat' => -7.5361, 'lng' => 112.2384, 'zoom' => 8, 'wilayah' => 'Jawa'],
        'Bali'             => ['lat' => -8.4095, 'lng' => 115.1889, 'zoom' => 9, 'wilayah' => 'Bali & Nusa Tenggara'],
        'Sulawesi Selatan' => ['lat' => -5.1477, 'lng' => 119.4327, 'zoom' => 7, 'wilayah' => 'Sulawesi'],
        'Maluku dan Papua' => ['lat' => -3.3500, 'lng' => 132.7000, 'zoom' => 6, 'wilayah' => 'Indonesia Timur'],
    ],

    'kesulitan' => [
        'mudah'  => 'Mudah',
        'sedang' => 'Sedang',
        'sulit'  => 'Sulit',
    ],

    'moderasi_artikel'   => filter_var(env('MODERASI_ARTIKEL', false), FILTER_VALIDATE_BOOLEAN),
    'session_timeout'    => 30 * 60,
    'login_max_attempts' => 5,
    'login_lock_minutes' => 15,
    'max_upload_bytes'   => 2 * 1024 * 1024,
];
