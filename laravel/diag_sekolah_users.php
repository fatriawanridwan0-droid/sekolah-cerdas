<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

echo "=== kolom sekolah ===\n";
if (Schema::hasTable('sekolah')) {
    foreach (Schema::getColumnListing('sekolah') as $c) echo "  {$c}\n";
    echo "-- isi --\n";
    foreach (DB::table('sekolah')->limit(3)->get() as $r) echo '  ' . json_encode($r, JSON_UNESCAPED_UNICODE) . "\n";
}

echo "\n=== kolom users (cari nip/alamat) ===\n";
foreach (Schema::getColumnListing('users') as $c) echo "  {$c}\n";

echo "\n=== sample user approval (1044 & 15) ===\n";
foreach (DB::table('users')->whereIn('id', [1044, 15, 1042])->get() as $u) {
    echo '  ' . json_encode(['id'=>$u->id,'identifier'=>$u->identifier,'full_name'=>$u->full_name,'nip'=>$u->nip ?? 'N/A'], JSON_UNESCAPED_UNICODE) . "\n";
}

echo "\n=== library excel di vendor ===\n";
foreach (['phpoffice/phpspreadsheet', 'maatwebsite/excel', 'openspout/spout', 'box/spout'] as $p) {
    echo "  {$p}: " . (is_dir(__DIR__ . '/vendor/' . $p) ? 'ADA' : 'tidak') . "\n";
}
