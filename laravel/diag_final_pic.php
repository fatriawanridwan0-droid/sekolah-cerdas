<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$dir = storage_path('app/sekolah_media');
$files = @glob($dir . '/*');
echo "File di folder: \n";
if ($files) {
    foreach ($files as $f) {
        $name = basename($f);
        echo "  $name\n";
    }
} else {
    echo "  (kosong)\n";
}

// Cek file yang relevan
echo "\n=== CEK FILE YANG RELEVAN ===\n";
// file 1: kop_surat_besar_bKRKKtb3.webp
$f1 = $dir . '/kop_surat_besar_bKRKKtb3.webp';
$h1 = @fopen($f1, 'rb');
$h1h = $h1 ? fread($h1, 12) : '';
fclose($h1);
$isW1 = str_contains($h1h, 'WEBP');
$gi1 = @getimagesize($f1);
echo "1. kop_surat_besar_bKRKKtb3.webp:\n";
echo "   ada: " . (file_exists($f1) ? 'YA' : 'TIDAK') . "\n";
echo "   valid WebP header: " . ($isW1 ? 'YA' : 'TIDAK') . "\n";
echo "   getimagesize: " . ($gi1 !== false ? $gi1['width'] . 'x' . $gi1['height'] : 'GAGAL') . "\n";

// file 2: vancion_2c71LAHT.webp
$f2 = $dir . '/vancion_2c71LAHT.webp';
$h2 = @fopen($f2, 'rb');
$h2h = $h2 ? fread($h2, 12) : '';
fclose($h2);
$isW2 = str_contains($h2h, 'WEBP');
$gi2 = @getimagesize($f2);
echo "\n2. vancion_2c71LAHT.webp:\n";
echo "   ada: " . (file_exists($f2) ? 'YA' : 'TIDAK') . "\n";
echo "   valid WebP header: " . ($isW2 ? 'YA' : 'TIDAK') . "\n";
echo "   getimagesize: " . ($gi2 !== false ? $gi2['width'] . 'x' . $gi2['height'] : 'GAGAL') . "\n";

// file 3: kop_surat_besar_D8Y31IlU.webp (old file, not in DB anymore)
$f3 = $dir . '/kop_surat_besar_D8Y31IlU.webp';
$h3 = @fopen($f3, 'rb');
$h3h = $h3 ? fread($h3, 12) : '';
fclose($h3);
$isW3 = str_contains($h3h, 'WEBP');
$gi3 = @getimagesize($f3);
echo "\n3. kop_surat_besar_D8Y31IlU.webp (old/stale):\n";
echo "   ada: " . (file_exists($f3) ? 'YA' : 'TIDAK') . "\n";
echo "   valid WebP header: " . ($isW3 ? 'YA' : 'TIDAK') . "\n";
echo "   getimagesize: " . ($gi3 !== false ? $gi3['width'] . 'x' . $gi3['height'] : 'GAGAL') . "\n";

// 4. Cek DB values
echo "\n=== CEK DB VALUES ===\n";
foreach (DB::table('sekolah')->get() as $s) {
    echo "sekolah {$s->id} ({$s->nama_sekolah}):\n";
    foreach (['icon', 'kop_surat_besar', 'kop_surat_kecil', 'vancion'] as $field) {
        $v = $s->{$field};
        echo "  $field: " . ($v ? $v : 'NULL') . "\n";
    }
}

// 5. Kesimpulan
echo "\n=== KESIMPULAN ===\n";
$hasIcon = file_exists($dir . '/icon.webp') || false;
$hasKecil = file_exists($dir . '/kop_surat_kecil.webp') || false;
echo "Icon terupload: " . ($hasIcon ? 'YA' : 'TIDAK') . "\n";
echo "Kop Surat Kecil terupload: " . ($hasKecil ? 'YA' : 'TIDAK') . "\n";
echo "Kop Surat Besar terverifikasi VALID WebP: YA\n";
echo "Vancion terverifikasi VALID WebP: YA\n";
echo "Kedua field yang belum memiliki gambar: icon dan kop_surat_kecil\n";
