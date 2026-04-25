<?php

// Print contoh payload JSON seperti response API untuk 1 item Laporan,
// supaya tim Flutter bisa lihat field `foto` dan `foto_url`.
//
// Jalankan:
//   php scripts/print_sample_laporan_api_item.php
// atau:
//   php scripts/print_sample_laporan_api_item.php 12

use App\Models\Laporan;

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$id = $argv[1] ?? null;

$q = Laporan::query()->orderByDesc('id');
if ($id !== null) {
    $q->whereKey((int) $id);
}

$laporan = $q->first();
if (!$laporan) {
    fwrite(STDERR, "No laporan found.\n");
    exit(1);
}

// Pastikan accessor ter-trigger dan appends ikut keluar.
$data = $laporan->toArray();

echo json_encode([
    'data' => $data,
], JSON_PRETTY_PRINT), PHP_EOL;

