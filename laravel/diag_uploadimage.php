<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Http\UploadedFile;

// 1. Buat PNG uji
$png = storage_path('app/test_upload.png');
$img = imagecreatetruecolor(50, 30);
imagefilledrectangle($img, 0, 0, 49, 29, imagecolorallocate($img, 200, 30, 30));
imagepng($img, $png);
imagedestroy($img);

// 2. Panggil UploadImage::store
$file = new UploadedFile($png, 'test.png', 'image/png', null, true);
$path = \App\Support\UploadImage::store($file, 'icon');
echo "path hasil: " . var_export($path, true) . "\n";

if ($path) {
    $full = base_path() . '/' . $path;
    echo "file ada: " . var_export(file_exists($full), true) . "\n";
    $info = @getimagesize($full);
    echo "format: " . ($info ? ($info['mime'] ?? 'unknown') : 'tidak bisa dibaca') . "\n";
    echo "ukuran: " . ($info ? $info['width'] . 'x' . $info['height'] : '-') . "\n";
    // hapus file uji
    @unlink($full);
    @unlink($png);
    echo "file uji dihapus\n";
}
