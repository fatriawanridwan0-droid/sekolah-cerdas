<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

$http = $app->make(HttpKernel::class);
$user = \App\Models\User::find(6);
Auth::setUser($user);
$req = Request::create('/student/duty-schedule/print', 'GET');
$resp = $http->handle($req);
$content = $resp->getContent();
// cari potongan error
if (preg_match('/<title>(.*?)<\/title>/s', $content, $m)) echo "TITLE: " . $m[1] . "\n";
if (preg_match('/(Exception[^<]{0,300}|class="exception_title"[^>]*>.*?)/s', $content, $m)) echo "EXC: " . substr($m[0], 0, 300) . "\n";
// cari teks error umum
foreach (['Whoops','Exception','Target class','Undefined','Call to','attempted to read'] as $n) {
    $pos = strpos($content, $n);
    if ($pos !== false) { echo "ketemu {$n} di pos {$pos}: " . substr(strip_tags(substr($content, max(0,$pos-100), 300)), 0, 250) . "\n"; break; }
}
echo "status: " . $resp->getStatusCode() . "\n";
