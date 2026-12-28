<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;

$dir = storage_path('app/sekolah_media');
$files = glob($dir . '/*');
echo "=== DAFTAR FILE di storage/app/sekolah_media ===\n";
if ($files) {
    foreach ($files as $f) {
        $name = basename($f);
        $info = @getimagesize($f);
        $mime = $info ? $info['mime'] : 'bisa dibaca tapi ukuran tidak diketahui';
        $ok = $info ? true : false;
        echo "  $name\n";
        echo "    ukuran: " . ($info ? $info['width'] . 'x' . $info['height'] : 'tidak diketahui') . "\n";
        echo "    mime: $mime\n";
        echo "    valid: " . ($ok ? 'YA' : 'TIDAK') . "\n";
        // cek header WebP
        $fh = fopen($f, 'rb');
        $header = '';
        if ($fh) {
            $header = fread($fh, 12);
            fclose($fh);
        }
        $isWebp = str_contains($header, 'WEBP');
        echo "    header WebP: " . ($isWebp ? 'YA' : 'TIDAK') . "\n";
    }
} else {
    echo "  (tidak ada file)\n";
}

// 2. Cek konsistensi dengan DB
echo "\n=== KONSISTENSI dengan DB ===\n";
foreach (DB::table('sekolah')->get() as $s) {
    echo "--- sekolah {$s->id} ({$s->nama_sekolah}) ---\n";
    foreach (['icon', 'kop_surat_besar', 'kop_surat_kecil', 'vancion'] as $f) {
        $dbVal = $s->{$f};
        $dbName = $dbName = $dbVal ? basename($dbVal) : 'NULL';
        // cari file dengan nama itu
        $fileExists = false;
        $fileInfo = null;
        if ($files) {
            foreach ($files as $file) {
                if (basename($file) === $dbName) {
                    $fileExists = true;
                    $fileInfo = @getimagesize($file);
                    break;
                }
            }
        }
        echo "  {$f}: DB={$dbName} | file ada: " . ($fileExists ? 'YA' : 'TIDAK') . "\n";
        if ($fileInfo) {
            echo "    ukuran: {$fileInfo['width']}x{$fileInfo['height']} | mime: {$fileInfo['mime']}\n";
        }
    }
}

// 3. Cek file apaaja yang upload tadi (yang tidak tercatat di DB)
echo "\n=== FILE YANG ADA TAPI TIDAK TERCATAT di DB ===\n";
$dtNames = [];
foreach (DB::table('sekolah')->get() as $s) {
    foreach (['icon', 'kop_surat_besar', 'kop_surat_kecil', 'vancion'] as $f) {
        if ($s->{$f}) { $dtNames[] = basename($s->{$f}); }
    }
}
if ($files) {
    foreach ($files as $f) {
        $name = basename($f);
        $isInDB = in_array($name, $dtNames);
        echo "  $name: " . ($isInDB ? 'sudah tercatat di DB' : 'TIDAK tercatat (remaining)') . "\n";
    }
}
