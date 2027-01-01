<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

Auth::setUser(\App\Models\User::find(15));
$controller = new \App\Http\Controllers\Admin\GroupController();
$targetUserId = 6; // Alya Putri (siswa) - belum punya akses teacher.organization
$menuId = 20;

DB::beginTransaction();
try {
    echo "awal: " . var_export(app(\App\Services\Access\MenuVisibilityService::class)->canViewMenu(\App\Models\User::find($targetUserId), 'teacher.organization'), true) . "\n";
    $controller->syncMenuUsers(Request::create('/admin/group/menu-users/20','POST',['user_ids'=>[$targetUserId]]), $menuId);
    echo "sesudah sync: " . var_export(app(\App\Services\Access\MenuVisibilityService::class)->canViewMenu(\App\Models\User::find($targetUserId), 'teacher.organization'), true) . "\n";
    $controller->revokeMenuUsers(Request::create('/admin/group/menu-users/20/revoke','POST',['revoke_user_ids'=>[2,3,$targetUserId]]), $menuId);
    echo "sesudah revoke (user 6): " . var_export(app(\App\Services\Access\MenuVisibilityService::class)->canViewMenu(\App\Models\User::find($targetUserId), 'teacher.organization'), true) . "\n";
    echo "baris user_menu: " . json_encode(DB::table('user_menu')->where('menu_id',20)->whereIn('user_id',[2,3,6])->get(['user_id','can_view'])->toArray()) . "\n";
} finally {
    DB::rollBack();
    echo "transaksi di-rollback\n";
}
