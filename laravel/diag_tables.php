<?php
// Diagnostic: list tabel di DB sekolah_cerdas
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

$tables = DB::select('SHOW TABLES');
echo "Jumlah tabel: " . count($tables) . "\n\n";
$names = [];
foreach ($tables as $t) {
    $row = (array) $t;
    $names[] = reset($row);
}
sort($names);
foreach ($names as $n) {
    echo $n . "\n";
}
