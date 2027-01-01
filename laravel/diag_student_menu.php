<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;

$u = \App\Models\User::find(6);
$svc = app(\App\Services\Access\MenuVisibilityService::class);
$perm = app(\App\Services\Access\PermissionService::class);
$acc = app(\App\Services\Access\AccountAccessService::class);
echo "user 6: " . $u->full_name . " role=" . $u->role . "\n";
echo "roleCodes: " . implode(', ', $acc->roleCodes($u)) . "\n";
echo "isSuper: " . var_export($perm->isSuperAdmin($u), true) . "\n";
echo "hasGroupAssignments: " . var_export($svc->hasGroupAssignments($u), true) . "\n";
echo "group_user: " . json_encode(DB::table('group_user')->where('user_id',6)->pluck('group_id')->all()) . "\n";
echo "visibleMenuKeys: " . implode(', ', $svc->visibleMenuKeysForUser($u)) . "\n";
foreach (['student.organization','student.grades','student.report'] as $k) {
    echo "  shouldShow('{$k}'): " . var_export($svc->shouldShowMenu($u, $k, true), true) . "\n";
}
echo "\n=== group_menu untuk group 4 (siswa) ===\n";
foreach (DB::table('group_menu')->where('group_id',4)->get() as $gm) {
    $label = DB::table('menus')->where('id',$gm->menu_id)->value('key_code');
    echo "  {$label} can_view={$gm->can_view}\n";
}
