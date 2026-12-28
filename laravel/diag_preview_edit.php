<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

$http = $app->make(HttpKernel::class);

// 1. Buat file webp uji
$dir = storage_path('app/sekolah_media');
if (! is_dir($dir)) mkdir($dir, 0755, true);
$webpPath = $dir . '/test_icon.webp';
$im = imagecreatetruecolor(20, 10);
imagefilledrectangle($im, 0, 0, 19, 9, imagecolorallocate($im, 200, 100, 50));
imagewebp($im, $webpPath, 85);
imagedestroy($im);

// 2. Transaksi: set icon pada sekolah id 1
DB::beginTransaction();
try {
    DB::table('sekolah')->where('id', 1)->update(['icon' => 'storage/app/sekolah_media/test_icon.webp']);

    // 3. GET /admin/sekolah/1/edit sebagai admin
    $admin = \App\Models\User::find(15);
    Auth::setUser($admin);
    $req = Request::create('/admin/sekolah/1/edit', 'GET');
    $resp = $http->handle($req);
    $code = $resp->getStatusCode();
    $c = $resp->getContent();
    echo "status: {$code}\n";
    foreach (['admin.sekolah.media', 'test_icon.webp', 'File saat ini', 'sekolah/media'] as $n) {
        echo (str_contains($c, $n) ? "  [ok] " : "  [!] belum: ") . $n . "\n";
    }
    // cetak potongan HTML sekitar "File saat ini"
    $pos = strpos($c, 'File saat ini');
    if ($pos !== false) {
        echo "  HTML sekitar: " . substr(strip_tags(substr($c, max(0, $pos - 400), 500)), 0, 450) . "\n";
    }
} finally {
    try { DB::rollBack(); } catch (\Throwable $e) {}
    if (file_exists($webpPath)) @unlink($webpPath);
    echo "transaksi di-rollback, file uji dihapus\n";
}
