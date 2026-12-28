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
$req = Request::create('/admin/sekolah/media/kop_surat_besar_D8Y31IlU.webp', 'GET', [], [], [], $server);
$resp = $http->handle($req);
$c = $resp->getContent();
echo "status: " . $resp->getStatusCode() . "\n";
echo "content-type: " . ($resp->headers->get('Content-Type') ?: 'none') . "\n";
echo "first bytes: " . bin2hex(substr($c, 0, 4)) . " (RIFF=YA)\n";
echo "ukuran: " . strlen($c) . " bytes\n";
