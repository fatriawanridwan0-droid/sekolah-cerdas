<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$dir = storage_path('app/sekolah_media');
$files = glob($dir . '/*');
echo "=== SEMUA FILE di storage/app/sekolah_media ===\n";
if ($files) {
    foreach ($files as $f) {
        $name = basename($f);
        // cek valid WebP pakai cara header + getimagesize
        $isWebp = false;
        $size = null;
        $fh = @fopen($f, 'rb');
        if ($fh) {
            $header = '';
            if ($fh) {
                $header = fread($fh, 12);
                fclose($fh);
            }
            $isWebp = str_contains($header, 'WEBP');
            $res = @getimagesize($f);
            if ($res !== false) {
                $size = $res;
            }
        }
        $valid = ($isWebp && $size !== false);
        echo "  $name\n";
        echo "    valid WebP: " . ($isWebp ? 'YA' : 'TIDAK') . "\n";
        echo "    ukuran: " . ($size !== false ? $size['width'] . 'x' . $size['height'] : 'gagal') . "\n";
    }
}

// 2. Cek DB
echo "\n=== CEK DB (field + nilai) ===\n";
foreach (DB::table('sekolah')->get() as $s) {
    echo "sekolah {$s->id} ({$s->nama_sekolah}):\n";
    foreach (['icon', 'kop_surat_besar', 'kop_surat_kecil', 'vancion'] as $field) {
        $v = $s->{$field};
        $dName = $v ? basename($v) : 'NULL';
        echo "  $field: $dName\n";
    }
}

// 3. Cek file apaaja yang "remaining" (ada di disk tapi tidak tercatat di DB)
echo "\n=== FILE YANG ADA TAPI TIDAK TERCATAT di DB ===\n";
$dbNames = [];
foreach (DB::table('sekolah')->get() as $s) {
    foreach (['icon', 'kop_surat_besar', 'kop_surat_kecil', 'vancion'] as $f2) {
        if ($s->{$f2}) { $dbNames[] = basename($s->{$f2}); }
}
if ($files) {
    foreach ($files as $f) {
        $name = basename($f);
        $inDB = in_array($name, $dbNames);
        echo "  $name: " . ($inDB ? 'ada di DB' : 'TIDAK ada di DB (remaining)') . "\n";
    }
}
