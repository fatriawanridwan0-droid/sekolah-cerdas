<?php
/** Smoke test endpoint JSON detail siswa organisasi. */
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

$http = $app->make(HttpKernel::class);
$classId = DB::table('classes')->orderBy('id')->value('id') ?: 1;
$studentId = DB::table('org_memberships')->whereIn('status', ['active', 'suspended'])->orderBy('id')->value('student_id')
    ?: DB::table('users')->where('role', 'student')->where('class_id', $classId)->orderBy('id')->value('id');
$classId = DB::table('org_memberships')->where('student_id', $studentId)->value('class_id') ?: $classId;

echo "class={$classId} student={$studentId}\n";
foreach ([['admin', 15], ['guru', 1044]] as [$label, $uid]) {
    $user = \App\Models\User::find($uid);
    Auth::setUser($user);
    $url = "/admin/organization/classes/{$classId}/students/{$studentId}/detail";
    if ($label === 'guru') $url = "/teacher/organization/classes/{$classId}/students/{$studentId}/detail";
    $req = Request::create($url, 'GET');
    $req->headers->set('Accept', 'application/json');
    try {
        $resp = $http->handle($req);
        $code = $resp->getStatusCode();
        $content = method_exists($resp, 'getContent') ? $resp->getContent() : '';
        $json = json_decode($content, true);
        echo "[{$label}] {$code} {$url}\n";
        if ($json !== null) {
            echo "   JSON OK. student keys: " . implode(',', array_keys($json['student'] ?? [])) . "\n";
            echo "   nama: " . ($json['student']['full_name'] ?? '-') . " | posisi: " . count($json['positions'] ?? []) . "\n";
        } else {
            echo "   BUKAN JSON: " . substr(strip_tags($content), 0, 200) . "\n";
        }
    } catch (\Throwable $e) {
        echo "[{$label}] EXC " . get_class($e) . ': ' . substr($e->getMessage(), 0, 200) . "\n";
    }
    $http->terminate($req, $resp ?? null);
}
