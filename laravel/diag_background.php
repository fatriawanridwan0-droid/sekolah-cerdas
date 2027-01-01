<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

$http = $app->make(HttpKernel::class);
$user = \App\Models\User::find(6); // siswa kelas 5A => level SD
Auth::setUser($user);

DB::beginTransaction();
try {
    // buat file background uji
    $dir = storage_path('app/sekolah_media');
    $f = $dir . '/background_test.webp';
    $im = imagecreatetruecolor(40, 20);
    imagefilledrectangle($im, 0, 0, 39, 19, imagecolorallocate($im, 30, 80, 160));
    imagewebp($im, $f, 85);
    imagedestroy($im);

    DB::table('sekolah')->where('id', 1)->update([
        'background_path' => 'storage/app/sekolah_media/background_test.webp',
        'background_levels' => 'SD',
    ]);
    $req = Request::create('/student', 'GET');
    $resp = $http->handle($req);
    $c = $resp->getContent();
    echo "level SD aktif: status=" . $resp->getStatusCode()
        . " | body class: " . (str_contains($c, 'student-bg-enabled') ? 'YA' : 'TIDAK')
        . " | /school-background: " . (str_contains($c, '/school-background') ? 'YA' : 'TIDAK') . "\n";

    // nonaktifkan SD -> aktifkan SMA
    DB::table('sekolah')->where('id', 1)->update(['background_levels' => 'SMA']);
    $req2 = Request::create('/student', 'GET');
    $resp2 = $http->handle($req2);
    $c2 = $resp2->getContent();
    echo "level SMA aktif (SD nonaktif): status=" . $resp2->getStatusCode()
        . " | body class: " . (str_contains($c2, 'student-bg-enabled') ? 'YA' : 'TIDAK') . "\n";

    // endpoint background
    $req3 = Request::create('/school-background', 'GET');
    $resp3 = $http->handle($req3);
    echo "endpoint /school-background: " . $resp3->getStatusCode() . " " . $resp3->headers->get('Content-Type') . "\n";
} finally {
    DB::rollBack();
    if (file_exists($f)) @unlink($f);
    echo "transaksi di-rollback, file uji dihapus\n";
}
