<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

// 1. Buat PNG uji
$png = storage_path('app/test_icon.png');
$img = imagecreatetruecolor(60, 30);
imagefilledrectangle($img, 0, 0, 59, 29, imagecolorallocate($img, 10, 120, 220));
imagepng($img, $png);
imagedestroy($img);

$file = new UploadedFile($png, 'icon.png', 'image/png', null, true);

Auth::setUser(\App\Models\User::find(15));

DB::beginTransaction();
$createdFiles = [];
try {
    $params = [
        'nama_sekolah' => 'Sekolah Uji Upload',
        'nomor_induk' => 'ZZZ-TEST-UPLOAD',
        'lokasi' => 'Bandar Lampung',
        'tipe_sekolah' => 'Swasta',
    ];
    $files = ['icon' => $file];
    $request = Request::create('/admin/sekolah', 'POST', $params, [], $files);
    $controller = new \App\Http\Controllers\Admin\SekolahController();
    $resp = $controller->store($request);

    // 2. Cek baris sekolah
    $row = DB::table('sekolah')->where('nomor_induk', 'ZZZ-TEST-UPLOAD')->first();
    if (! $row) {
        echo "HASIL: insert gagal / baris tidak ditemukan\n";
    } else {
        echo "HASIL: sekolah baru tersimpan (id={$row->id})\n";
        echo "icon = " . var_export($row->icon, true) . "\n";
        $full = base_path() . '/' . $row->icon;
        echo "file ada: " . var_export(file_exists($full), true) . "\n";
        if (file_exists($full)) {
            $info = getimagesize($full);
            echo "format file: " . ($info ? 'image/webp' : 'bukan webp?') . "\n";
            echo "path file: {$full}\n";
            $createdFiles[] = $full;
        }
    }
} catch (\Throwable $e) {
    echo "EXC: " . get_class($e) . ': ' . substr($e->getMessage(), 0, 300) . "\n";
} finally {
    try { DB::rollBack(); } catch (\Throwable $e) {}
    @unlink($png);
    // hapus file webp uji yang dibuat (hanya yang ada di daftar)
    foreach ($createdFiles as $f) if (file_exists($f)) @unlink($f);
    echo "transaksi di-rollback\n";
}

// 3. Cek log untuk error baru
echo "\n=== Entri ERROR terbaru di log (10 terakhir) ===\n";
$lines = file('D:\\sekolah-cerdas\\laravel\\storage\\logs\\laravel.log', FILE_IGNORE_NEW_LINES);
$errs = [];
foreach ($lines as $l) { if (strpos($l, 'local.ERROR') !== false) $errs[] = $l; }
$n = count($errs);
$show = array_slice($errs, max(0, $n - 5));
foreach ($show as $l) echo $l . "\n";
if ($n === 0) echo "(tidak ada entri ERROR)\n";
