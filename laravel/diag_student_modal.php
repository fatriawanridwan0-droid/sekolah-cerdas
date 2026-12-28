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
echo (str_contains($c, 'Jadwal Piket Belum Ada') ? "  [!] modal menampilkan padahal ada jadwal\n" : "  [ok] modal tidak menampilkan (ada jadwal)\n");
echo (str_contains($c, 'Silahkan Hubungi') ? "  [!] notif muncul\n" : "  [ok] tidak ada notif\n");

// export: cek nama wali & nip
Auth::setUser($user);
$req2 = Request::create('/student/duty-schedule/export', 'GET');
$resp2 = $http->handle($req2);
$c2 = $resp2->getContent();
echo (str_contains($c2, 'Sinta Staf Guru') ? "  [ok] nama wali (Sinta Staf Guru) ada di export\n" : "  [!] nama wali hilang di export\n");
echo (str_contains($c2, '198901092024012046') ? "  [ok] NIP staff_profiles ada\n" : "  [!] NIP staff_profiles hilang\n");
echo (str_contains($c2, 'Bandar Lampung, ') ? "  [ok] blok lokasi ada\n" : "  [!] blok lokasi hilang\n");
