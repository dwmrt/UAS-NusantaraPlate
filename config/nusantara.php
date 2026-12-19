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
