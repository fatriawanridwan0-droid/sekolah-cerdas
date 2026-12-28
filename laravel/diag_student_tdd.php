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

// 1. Buat PNG uji TTD untuk wali kelas (user 1044)
$dir = storage_path('app/signatures');
if (! is_dir($dir)) mkdir($dir, 0755, true);
$w = 200; $h = 60;
$img = imagecreatetruecolor($w, $h);
$white = imagecolorallocate($img, 255, 255, 255);
$ink = imagecolorallocate($img, 17, 24, 39);
imagefilledrectangle($img, 0, 0, $w, $h, $white);
for ($x = 10; $x < $w - 10; $x += 8) {
    imageline($img, $x, $h / 2 + (sin($x / 7) * 20), $x, $h / 2 - (cos($x / 9) * 15), $ink);
}
$target = $dir . '/user_1044.png';
imagepng($img, $target);
imagedestroy($img);
echo "PNG uji: " . basename($target) . " (" . filesize($target) . " bytes)\n";

// 2. GET print (harus memuat data:image/png;base64)
$req = Request::create('/student/duty-schedule/print', 'GET');
$resp = $http->handle($req);
$c = $resp->getContent();
echo (str_contains($c, 'data:image/png;base64') ? "  [ok] print memuat TTD sebagai data URI\n" : "  [!] print: TTD data URI tidak ada\n");

// 3. GET export (harus memuat file:///)
$req2 = Request::create('/student/duty-schedule/export', 'GET');
$resp2 = $http->handle($req2);
$c2 = $resp2->getContent();
echo (str_contains($c2, 'file:///') ? "  [ok] export memuat TTD sebagai file:///\n" : "  [!] export: file:/// tidak ada\n");
echo (str_contains($c2, 'Sinta Staf Guru') ? "  [ok] nama wali ada\n" : "  [!] nama wali hilang\n");

// Bersihkan file uji
@unlink($target);
echo "file uji dihapus: " . (!file_exists($target) ? "ya" : "tidak") . "\n";
