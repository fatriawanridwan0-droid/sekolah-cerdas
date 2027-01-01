<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;

$uid = 1042;
echo "=== user {$uid} ===\n";
$u = \App\Models\User::find($uid);
echo json_encode(['id'=>$u->id,'identifier'=>$u->identifier,'full_name'=>$u->full_name,'role'=>$u->role], JSON_UNESCAPED_UNICODE) . "\n";

echo "\n=== group_user {$uid} ===\n";
foreach (DB::table('group_user')->where('user_id',$uid)->get() as $r) echo '  ' . json_encode((array)$r) . "\n";
echo "\n=== user_roles {$uid} ===\n";
foreach (DB::table('user_roles')->where('user_id',$uid)->get() as $r) echo '  ' . json_encode((array)$r) . "\n";
echo "\n=== role_user {$uid} ===\n";
if (\Illuminate\Support\Facades\Schema::hasTable('role_user')) {
    foreach (DB::table('role_user')->where('user_id',$uid)->get() as $r) echo '  ' . json_encode((array)$r) . "\n";
}
echo "\n=== user_menu {$uid} ===\n";
if (\Illuminate\Support\Facades\Schema::hasTable('user_menu')) {
    foreach (DB::table('user_menu')->where('user_id',$uid)->get() as $r) echo '  ' . json_encode((array)$r) . "\n";
}

$svc = app(\App\Services\Access\MenuVisibilityService::class);
$perm = app(\App\Services\Access\PermissionService::class);
$acc = app(\App\Services\Access\AccountAccessService::class);
echo "\n=== service untuk user {$uid} ===\n";
echo "isSuperAdmin: " . var_export($perm->isSuperAdmin($u), true) . "\n";
echo "isAdminSekolah: " . var_export($perm->isAdminSekolah($u), true) . "\n";
echo "roleCodes: " . implode(', ', $acc->roleCodes($u)) . "\n";
echo "hasGroupAssignments: " . var_export($svc->hasGroupAssignments($u), true) . "\n";
$keys = $svc->visibleMenuKeysForUser($u);
echo "visibleMenuKeys (" . count($keys) . "): " . implode(', ', $keys) . "\n";
foreach (['admin.dashboard','admin.users','admin.group','admin.roles','admin.sekolah','admin.subjects'] as $k) {
    echo "  shouldShow('{$k}'): " . var_export($svc->shouldShowMenu($u, $k, true), true) . "\n";
}
foreach (['users.view','group.view','system.roles.manage','sekolah.view','subjects.view'] as $a) {
    echo "  can('{$a}'): " . var_export($u->can($a), true) . "\n";
}
