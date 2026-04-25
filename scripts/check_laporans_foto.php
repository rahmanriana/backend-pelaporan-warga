<?php

// Lightweight sanity check: apakah kolom `foto` di tabel `laporans` terisi?
// Jalankan: php scripts/check_laporans_foto.php

use Illuminate\Support\Facades\DB;

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$rows = DB::table('laporans')
    ->select(['id', 'foto', 'created_at'])
    ->orderByDesc('id')
    ->limit(10)
    ->get();

echo json_encode([
    'count' => DB::table('laporans')->count(),
    'latest_10' => $rows,
], JSON_PRETTY_PRINT), PHP_EOL;

