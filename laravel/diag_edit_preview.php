<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

$http = $app->make(HttpKernel::class);
Auth::setUser(\App\Models\User::find(15));
$server = ['HTTP_HOST' => '127.0.0.1:8010', 'SERVER_NAME' => '127.0.0.1', 'SERVER_PORT' => '8010'];
$req = Request::create('/admin/sekolah/1/edit', 'GET', [], [], [], $server);
$resp = $http->handle($req);
$c = $resp->getContent();
echo "status: " . $resp->getStatusCode() . "\n";
foreach (['Preview Kop Surat Besar', 'Preview Kop Surat Kecil', 'Preview Icon', 'Preview Vancion', 'admin/sekolah/media/'] as $n) {
    echo (str_contains($c, $n) ? "  [ok] " : "  [!] belum: ") . $n . "\n";
}
$pos = strpos($c, 'Preview Kop Surat Besar');
if ($pos !== false) {
    echo "HTML: " . substr($c, max(0,$pos-50), 350) . "\n";
}
