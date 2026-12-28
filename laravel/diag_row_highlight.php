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
$req = Request::create('/student/duty-schedule', 'GET');
$resp = $http->handle($req);
$c = $resp->getContent();
echo (str_contains($c, 'duty-row-mine') ? "  [ok] class duty-row-mine ada\n" : "  [!] duty-row-mine tidak ada\n");
echo (str_contains($c, '★') ? "  [ok] penanda ★ ada\n" : "  [!] penanda ★ tidak ada\n");
echo (str_contains($c, 'hari Anda memiliki jadwal piket') ? "  [ok] catatan penjelasan ada\n" : "  [!] catatan penjelasan hilang\n");
// cari baris Selasa yang berisi duty-row-mine
if (preg_match('/<tr class="duty-row-mine">\s*<th scope="row">([^<]*)<\/th>/', $c, $m)) echo "  [ok] baris ter-highlight: {$m[1]}\n"; else echo "  [!] baris ter-highlight tidak ditemukan\n";
