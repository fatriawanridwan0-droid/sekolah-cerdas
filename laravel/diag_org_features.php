<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

$http = $app->make(HttpKernel::class);
Auth::setUser(\App\Models\User::find(15));
$server = ['HTTP_HOST' => '127.0.0.1:8010', 'SERVER_NAME' => '127.0.0.1', 'SERVER_PORT' => '8010'];
$get = fn($u) => $http->handle(Request::create($u, 'GET', [], [], [], $server));

$r = $get('/admin/organization');
$c = $r->getContent();
echo "GET /admin/organization: " . $r->getStatusCode() . "\n";
echo "  org-class-search: " . (str_contains($c, 'id="org-class-search"') ? 'YA' : 'TIDAK') . "\n";
echo "  org-class-select multiple: " . (str_contains($c, 'name="class_ids[]" id="org-class-select" multiple') ? 'YA' : 'TIDAK') . "\n";
echo "  level filter 6: " . (substr_count($c, 'value="PAUD"') >= 1 && substr_count($c, 'value="SMK"') >= 1 ? 'YA' : 'TIDAK') . "\n";
echo "  level toggle form: " . (str_contains($c, 'positions/level-toggle') ? 'YA' : 'TIDAK') . "\n";
echo "  periode 00.00-23.59 note: " . (str_contains($c, '00.00–23.59') ? 'YA' : 'TIDAK') . "\n";
echo "  opsi dengan level: " . (str_contains($c, 'SD · 5A') ? 'YA' : 'TIDAK') . "\n";

$r2 = $get('/admin/organization?level=SD');
echo "GET ?level=SD: " . $r2->getStatusCode() . " | panel kelas=" . substr_count($r2->getContent(), '<h2>Kelas: ') . "\n";
$r3 = $get('/admin/organization/periods');
echo "GET /periods: " . $r3->getStatusCode() . "\n";

// uji level-toggle + auto period (transaksi, rollback)
DB::beginTransaction();
try {
    $posId = DB::table('org_positions')->orderBy('sort_order')->value('id');
    $req = Request::create('/admin/organization/positions/level-toggle', 'POST', [
        'level_code' => 'SD', 'position_id' => $posId, 'is_active' => '0',
    ]);
    $req->setUserResolver(fn() => \App\Models\User::find(15));
    $ctrl = new \App\Http\Controllers\Organization\OrganizationController();
    $ctrl->togglePositionLevel($req);
    $n = DB::table('org_class_positions as cp')
        ->join('classes as c', 'c.id', '=', 'cp.class_id')
        ->join('levels as l', 'l.id', '=', 'c.level_id')
        ->where('l.code', 'SD')->where('cp.position_id', $posId)->where('cp.is_active', 0)->count();
    echo "level-toggle SD pos {$posId} OFF -> kelas terdampak: {$n}\n";

    // auto periode: buat draft dengan tanggal hari ini, lalu panggil sync
    $cls = DB::table('classes')->orderBy('id')->value('id');
    $today = now('Asia/Jakarta')->toDateString();
    $pid = DB::table('org_periods')->insertGetId([
        'tenant_id' => 1, 'class_id' => $cls, 'name' => 'Uji Auto', 'start_date' => $today, 'end_date' => $today,
        'status' => 'draft', 'created_at' => now(), 'updated_at' => now(),
    ]);
    \App\Support\OrgService::syncPeriodsByServerTime();
    $st = DB::table('org_periods')->where('id', $pid)->value('status');
    echo "periode hari ini auto: {$st} (harus active)\n";
    DB::table('org_periods')->where('id', $pid)->update(['end_date' => now('Asia/Jakarta')->subDay()->toDateString(), 'status' => 'active']);
    \App\Support\OrgService::syncPeriodsByServerTime();
    $st2 = DB::table('org_periods')->where('id', $pid)->value('status');
    echo "periode kemarin auto: {$st2} (harus completed)\n";
} catch (\Throwable $e) {
    echo "EXC: " . get_class($e) . ': ' . substr($e->getMessage(), 0, 250) . "\n";
} finally {
    DB::rollBack();
    echo "transaksi di-rollback\n";
}
