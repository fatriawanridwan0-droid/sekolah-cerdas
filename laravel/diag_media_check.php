<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

$http = $app->make(HttpKernel::class);
Auth::setUser(\App\Models\User::find(15));

// 1. GET /admin/sekolah/media/kop_surat_besar_D8Y31IlU.webp
$req = Request::create('/admin/sekolah/media/kop_surat_besar_D8Y31IlU.webp', 'GET');
$resp = $http->handle($req);
echo "media endpoint status: " . $resp->getStatusCode() . "\n";
echo "media content-type: " . ($resp->headers->get('Content-Type') ?: 'none') . "\n";
$c = $resp->getContent();
echo "is webp? " . (str_contains($c, 'data:image/webp') || str_contains($c, 'RIFF') ? 'RIFF/webp' : 'bukan binary webp') . "\n";

// 2. Edit page: cari tag img
$req2 = Request::create('/admin/sekolah/1/edit', 'GET');
$resp2 = $http->handle($req2);
$c2 = $resp2->getContent();
$pos = strpos($c2, 'kop_surat_besar_D8Y31IlU.webp');
if ($pos !== false) {
    echo "potongan HTML: " . substr(strip_tags(substr($c2, max(0,$pos-300), 450)), 0, 450) . "\n";
}
