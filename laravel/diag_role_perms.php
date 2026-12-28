<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;

foreach ([13 => 'siswa', 1 => 'super_admin', 2 => 'admin_sekolah', 5 => 'guru'] as $id => $code) {
    $perms = DB::table('role_permissions as rp')
        ->join('permissions as p', 'p.id', '=', 'rp.permission_id')
        ->where('rp.role_id', $id)->pluck('p.code')->sort()->values();
    echo "role {$code} ({$id}): " . $perms->count() . " permission\n  " . $perms->implode(', ') . "\n\n";
}

echo "Ability group.*/menu.* terdaftar?\n";
foreach (['group.view','group.manage','group.members.manage','menu.view','menu.manage'] as $c) {
    echo "  {$c}: " . (DB::table('permissions')->where('code', $c)->exists() ? 'ADA' : 'MISSING') . "\n";
}

echo "\nRoute named admin.sekolah.* yang ada:\n";
