<?php

// Hanya aktif saat berjalan di environment Vercel (serverless read-only filesystem)
if (isset($_ENV['VERCEL']) || getenv('VERCEL')) {
    $writableDirs = [
        '/tmp/storage/framework/views',
        '/tmp/storage/framework/cache/data',
        '/tmp/storage/framework/sessions',
        '/tmp/storage/logs',
        '/tmp/bootstrap/cache',
    ];

    foreach ($writableDirs as $dir) {
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
    }
}

// Teruskan eksekusi ke entry point standar Laravel
require __DIR__ . '/../public/index.php';
