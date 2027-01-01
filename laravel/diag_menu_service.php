<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;

echo "=== roles ===";
foreach (DB::table('roles')->get() as $r) echo '  ' . json_encode((array)$r, JSON_UNESCAPED_UNICODE) . "\n";

echo "\n=== simulasi MenuVisibilityService untuk user 15 ===\n";
$user = \App\Models\User::find(15);
$svc = app(\App\Services\Access\MenuVisibilityService::class);
$perm = app(\App\Services\Access\PermissionService::class);
$acc = app(\App\Services\Access\AccountAccessService::class);
echo "isSuperAdmin: " . var_export($perm->isSuperAdmin($user), true) . "\n";
echo "isAdminSekolah: " . var_export($perm->isAdminSekolah($user), true) . "\n";
echo "roleCodes: " . implode(', ', $acc->roleCodes($user)) . "\n";
echo "hasGroupAssignments: " . var_export($svc->hasGroupAssignments($user), true) . "\n";
$keys = $svc->visibleMenuKeysForUser($user);
echo "visibleMenuKeys (" . count($keys) . "): " . implode(', ', $keys) . "\n";
foreach (['admin.dashboard','admin.users','admin.group','admin.roles','admin.sekolah','admin.subjects','admin.organization'] as $k) {
    echo "  shouldShow('{$k}'): " . var_export($svc->shouldShowMenu($user, $k, true), true) . " | canView: " . var_export($svc->canViewMenu($user, $k), true) . "\n";
}
echo "\n=== permission check via Gate ===\n";
foreach (['users.view','group.view','system.roles.manage','sekolah.view','subjects.view'] as $a) {
    echo "  can('{$a}'): " . var_export($user->can($a), true) . "\n";
}
