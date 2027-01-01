<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

echo "=== kolom groups ===\n" . implode(', ', Schema::getColumnListing('groups')) . "\n";
echo "=== isi groups ===\n";
foreach (DB::table('groups')->get() as $g) echo '  ' . json_encode((array)$g, JSON_UNESCAPED_UNICODE) . "\n";

echo "\n=== kolom menus ===\n" . implode(', ', Schema::getColumnListing('menus')) . "\n";
echo "=== isi menus ===\n";
foreach (DB::table('menus')->orderBy('id')->get() as $m) echo '  ' . json_encode((array)$m, JSON_UNESCAPED_UNICODE) . "\n";

echo "\n=== kolom group_menu ===\n" . implode(', ', Schema::getColumnListing('group_menu')) . "\n";
echo "=== group_menu (group_id=1) ===\n";
foreach (DB::table('group_menu')->where('group_id',1)->get() as $gm) echo '  ' . json_encode((array)$gm) . "\n";
echo "total group_menu: " . DB::table('group_menu')->count() . "\n";
