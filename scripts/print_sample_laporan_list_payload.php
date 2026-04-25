<?php

// Print contoh payload JSON seperti response endpoint list/paginate (index/feed),
// untuk memastikan item di list juga membawa `foto_url`.
//
// Jalankan:
//   php scripts/print_sample_laporan_list_payload.php

use App\Models\Laporan;

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$paginator = Laporan::query()
    ->orderByDesc('id')
    ->paginate(3);

echo json_encode([
    'data' => $paginator,
], JSON_PRETTY_PRINT), PHP_EOL;

