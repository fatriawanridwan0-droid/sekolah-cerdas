<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

$http = $app->make(HttpKernel::class);
Auth::setUser(\App\Models\User::find(15));

// ambil path icon dari DB
$icon = \Illuminate\Support\Facades\DB::table('sekolah')->where('id', 1)->value('kop_surat_besar');
echo "icon = " . var_export($icon, true) . "\n";
$filename = basename($icon);
$server = ['HTTP_HOST' => '127.0.0.1:8010', 'SERVER_NAME' => '127.0.0.1', 'SERVER_PORT' => '8010'];
$req = Request::create('/admin/sekolah/media/' . $filename, 'GET', [], [], [], $server);
$resp = $http->handle($req);
echo "status: " . $resp->getStatusCode() . "\n";
echo "content-type: " . ($resp->headers->get('Content-Type') ?: 'none') . "\n";
$c = $resp->getContent();
echo "bytes: " . strlen($c) . "\n";
echo "first bytes: " . bin2hex(substr($c, 0, 4)) . "\n";
