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
$resp = $http->handle(Request::create('/admin/sekolah/1/edit', 'GET', [], [], [], $server));
$c = $resp->getContent();
echo "status: " . $resp->getStatusCode() . "\n";
echo "panel pertama: " . (str_contains($c, 'id="school-level-content-card"') && strpos($c, 'id="school-level-content-card"') < strpos($c, 'Edit Sekolah') ? 'Konten Level di ATAS' : 'CEK URUTAN') . "\n";
echo "tabel konten level: " . (str_contains($c, 'Daftar Konten Level') ? 'YA' : 'TIDAK') . "\n";
echo "favicon type webp + vancion: " . (str_contains($c, 'rel="icon" type="image/webp"') && str_contains($c, 'school-favicon?v=vancion_') ? 'YA' : 'TIDAK') . "\n";
