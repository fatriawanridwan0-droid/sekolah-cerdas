<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

$http = $app->make(HttpKernel::class);
Auth::setUser(\App\Models\User::find(15));
$req = Request::create('/admin/sekolah/1/edit', 'GET');
$resp = $http->handle($req);
$c = $resp->getContent();
$pos = strpos($c, 'Preview Kop Surat Besar');
if ($pos !== false) {
    echo "HTML: " . substr($c, max(0,$pos-250), 500) . "\n";
} else {
    echo "tidak ditemukan 'Preview Kop Surat Besar'\n";
}
