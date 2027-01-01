<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

echo "=== group_user user 15 ===\n";
foreach (DB::table('group_user')->where('user_id',15)->get() as $r) echo '  ' . json_encode((array)$r) . "\n";
echo "total group_user: " . DB::table('group_user')->count() . "\n";
echo "contoh user yang punya group_user:\n";
foreach (DB::table('group_user')->limit(10)->get() as $r) echo '  ' . json_encode((array)$r) . "\n";

echo "\n=== user_menu user 15 ===\n";
if (Schema::hasTable('user_menu')) {
    foreach (DB::table('user_menu')->where('user_id',15)->get() as $r) echo '  ' . json_encode((array)$r) . "\n";
}

echo "\n=== user_roles user 15 ===\n";
foreach (DB::table('user_roles')->where('user_id',15)->get() as $r) echo '  ' . json_encode((array)$r) . "\n";

echo "\n=== role_user / user_role tables ===\n";
foreach (Schema::getTables() as $t) {
    if (stripos($t['name'], 'role') !== false || stripos($t['name'], 'group') !== false) echo '  ' . $t['name'] . "\n";
}
