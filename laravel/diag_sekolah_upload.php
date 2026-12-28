<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

// buat PNG uji
$png = storage_path('app/test_icon.png');
$img = imagecreatetruecolor(40, 20);
imagefilledrectangle($img, 0, 0, 39, 19, imagecolorallocate($img, 10, 120, 220));
imagepng($img, $png);
imagedestroy($img);

$file = new UploadedFile($png, 'icon.png', 'image/png', null, true);

Auth::setUser(\App\Models\User::find(15));

DB::beginTransaction();
try {
    $params = [
        'nama_sekolah' => 'Sekolah Uji',
        'nomor_induk' => 'ZZZ-TEST-001',
        'lokasi' => 'Bandar Lampung',
        'tipe_sekolah' => 'Swasta',
    ];
    $files = ['icon' => $file];
    $request = Request::create('/admin/sekolah', 'POST', $params, [], $files);
    $controller = new \App\Http\Controllers\Admin\SekolahController();
    $resp = $controller->store($request);
    // setelah store, cek DB
    $row = DB::table('sekolah')->where('nomor_induk', 'ZZZ-TEST-001')->first();
    if ($row) {
        echo "terinsert: id={$row->id}\n";
        echo "icon = " . var_export($row->icon, true) . "\n";
        $full = base_path() . '/' . $row->icon;
        echo "icon file ada: " . var_export(file_exists($full), true) . "\n";
        if (file_exists($full)) {
            $info = getimagesize($full);
            echo "format file: " . ($info ? 'webp' : 'bukan webp?') . "\n";
        }
    } else {
        echo "row tidak ditemukan\n";
    }
} catch (\Throwable $e) {
    echo "EXC: " . get_class($e) . ': ' . substr($e->getMessage(), 0, 300) . "\n";
} finally {
    try { DB::rollBack(); } catch (\Throwable $e) {}
    @unlink($png);
    echo "transaksi di-rollback\n";
}
