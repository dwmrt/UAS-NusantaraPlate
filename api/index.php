<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

define('LARAVEL_START', microtime(true));

// Siapkan direktori writable sementara di /tmp (filesystem Vercel bersifat read-only)
foreach ([
    '/tmp/views',
    '/tmp/storage/framework/cache/data',
    '/tmp/storage/framework/sessions',
    '/tmp/storage/framework/views',
    '/tmp/storage/logs',
] as $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
}

require __DIR__ . '/../vendor/autoload.php';

/** @var Application $app */
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->useStoragePath('/tmp/storage');

// Otomatis jalankan migrasi & seeder demo 1x saat database cloud (TiDB) masih kosong
$app->booted(function () {
    if (is_file('/tmp/.np_migrated')) {
        return;
    }
    $dbHost = $_ENV['DB_HOST'] ?? $_SERVER['DB_HOST'] ?? getenv('DB_HOST');
    if (!$dbHost || $dbHost === '127.0.0.1') {
        return;
    }
    try {
        $exists = DB::select("SHOW TABLES LIKE 'users'");
        if (empty($exists)) {
            Artisan::call('migrate', ['--seed' => true, '--force' => true]);
        }
        @file_put_contents('/tmp/.np_migrated', '1');
    } catch (\Throwable $e) {
        error_log('[NusantaraPlate Vercel DB Init] ' . $e->getMessage());
    }
});

$app->handleRequest(Request::capture());
