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

function getContent($http, $user, $url) {
    Auth::setUser($user);
    $req = Request::create($url, 'GET');
    $resp = $http->handle($req);
    $content = $resp->getContent();
    return [$resp, $content];
}

echo "=== PDF /student/duty-schedule/pdf (user 6) ===\n";
list($resp, $content) = getContent($http, $user, '/student/duty-schedule/pdf');
echo "content-type: " . $resp->headers->get('Content-Type') . "\n";
echo "first bytes: " . substr($content, 0, 8) . "\n";
echo (str_contains($content, '%PDF') ? "  [ok] %PDF ada\n" : "  [!] %PDF TIDAK ada\n");

echo "\n=== EXPORT /student/duty-schedule/export (user 6) ===\n";
list($resp, $content) = getContent($http, $user, '/student/duty-schedule/export');
foreach (['LAPORAN JADWAL PIKET', 'sign-city-date' ] as $n) {
    echo (str_contains($content, $n) ? "  [ok] " : "  [!] belum: ") . $n . "\n";
}
echo (str_contains($content, 'Bandar Lampung') ? "  [ok] lokasi sekolah ada (Bandar Lampung)\n" : "  [!] lokasi sekolah hilang\n");
echo (str_contains($content, 'NIP :') ? "  [ok] NIP ada\n" : "  [!] NIP hilang\n");
echo (str_contains($content, 'Siti Rahmawati') ? "  [ok] ada nama wali kelas\n" : "  [!] nama wali hilang (cek data)\n");

echo "\n=== PAGE /student/duty-schedule (user 6) ===\n";
list($resp, $content) = getContent($http, $user, '/student/duty-schedule');
foreach (['Jadwal aktif', 'Ajukan jadwal', 'Keputusan', 'modal-overlay'] as $n) {
    echo (str_contains($content, $n) ? "  [ada] " : "  [tidak] ") . $n . "\n";
}
// cek nama siswa bold (duty-student class)
$cnt = substr_count($content, 'class="pill pill-blue duty-student"');
echo "  $cnt pill siswa\n";
// cek tidak ada form edit
echo (str_contains($content, 'Kirim untuk persetujuan') ? "  [!] form ajukan masih ada\n" : "  [ok] form ajukan sudah hilang\n");
