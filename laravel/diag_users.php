<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;

echo "=== Users ===\n";
foreach (DB::table('users')->orderBy('id')->get() as $u) {
    $props = array_keys((array) $u);
    echo "  {$u->id} | " . ($u->username ?? '-') . " | " . ($u->full_name ?? $u->name ?? '-') . " | role:" . ($u->role ?? '-') . "\n";
}
echo "\nuser_roles (pivot role baru):\n";
try {
    foreach (DB::table('user_roles')->get() as $ur) { echo "  " . json_encode((array) $ur) . "\n"; }
} catch (\Throwable $e) { echo "  " . $e->getMessage() . "\n"; }
echo "\nrole_user (pivot lama): " . DB::table('role_user')->count() . " baris\n";
foreach (DB::table('role_user')->get() as $ru) {
    $code = DB::table('roles')->where('id', $ru->role_id ?? 0)->value('code');
    echo "  user {$ru->user_id} -> {$code}\n";
}
