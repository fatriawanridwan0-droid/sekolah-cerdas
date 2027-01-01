<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

$svc = app(\App\Services\Access\MenuVisibilityService::class);
$student = \App\Models\User::find(6);
echo "sebelum: siswa 6 canView('teacher.organization') = " . var_export($svc->canViewMenu($student, 'teacher.organization'), true) . "\n";

Auth::setUser(\App\Models\User::find(15));
DB::beginTransaction();
try {
    $req = Request::create('/admin/group/menu-users/20', 'POST', ['user_ids' => [6, 15]]);
    $controller = new \App\Http\Controllers\Admin\GroupController();
    $resp = $controller->syncMenuUsers($req, 20);
    echo "status redirect: " . $resp->getStatusCode() . "\n";
    $rows = DB::table('user_menu')->where('menu_id', 20)->whereIn('user_id', [6, 15])->get();
    echo "baris user_menu: " . json_encode(array_map(fn($r)=>(array)$r, $rows->all())) . "\n";
    // service instance baru karena yang lama sudah memoized
    $svc2 = app(\App\Services\Access\MenuVisibilityService::class);
    echo "sesudah: siswa 6 canView('teacher.organization') = " . var_export($svc2->canViewMenu($student, 'teacher.organization'), true) . "\n";
} finally {
    DB::rollBack();
    echo "transaksi di-rollback\n";
}
