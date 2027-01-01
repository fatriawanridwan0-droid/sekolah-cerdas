<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

$http = $app->make(HttpKernel::class);
$server = ['HTTP_HOST' => '127.0.0.1:8010', 'SERVER_NAME' => '127.0.0.1', 'SERVER_PORT' => '8010'];

// Super admin (15) -> semua role, flowchart tampil
Auth::setUser(\App\Models\User::find(15));
foreach (['own','super_admin','admin','teacher','student'] as $role) {
    $r = $http->handle(Request::create('/guide/flowchart?role='.$role, 'GET', [], [], [], $server));
    $c = $r->getContent();
    echo "super role={$role}: " . $r->getStatusCode() . " | flow-items=" . substr_count($c, 'class="flow-item"') . "\n";
}
// Admin non-super: cari user dengan role admin_sekolah tapi bukan super
$adminNonSuper = \Illuminate\Support\Facades\DB::table('user_roles as ur')
    ->join('roles as r','r.id','=','ur.role_id')->where('r.code','admin_sekolah')
    ->whereNotExists(function($q){ $q->selectRaw('1')->from('user_roles as ur2')->join('roles as r2','r2.id','=','ur2.role_id')->whereColumn('ur2.user_id','ur.user_id')->where('r2.is_super',1); })
    ->value('ur.user_id');
if ($adminNonSuper) {
    Auth::setUser(\App\Models\User::find($adminNonSuper));
    $r = $http->handle(Request::create('/guide/flowchart?role=super_admin','GET',[],[],[],$server));
    echo "admin non-super akses role=super_admin: " . $r->getStatusCode() . " (harus 403)\n";
    $r2 = $http->handle(Request::create('/guide/flowchart?role=teacher','GET',[],[],[],$server));
    echo "admin non-super akses role=teacher: " . $r2->getStatusCode() . "\n";
} else { echo "tidak ada admin non-super untuk uji\n"; }
