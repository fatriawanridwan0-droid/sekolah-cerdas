<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;

// Cek semua school secara detail
foreach (DB::table('sekolah')->get() as $s) {
    echo "--- sekolah {$s->id} ({$s->nama_sekolah}) ---\n";
    foreach (['icon', 'kop_surat_besar', 'kop_surat_kecil', 'vancion'] as $f) {
        $v = $s->{$f};
        $exists = $v ? file_exists(base_path() . '/' . $v) : false;
        echo "  {$f}: " . ($v ?: 'NULL') . " | file_exists: " . var_export($exists, true) . "\n";
    }
    // cek file fisik
    $dir = storage_path('app/sekolah_media');
    $files = glob($dir . '/*');
    $myFiles = [];
    foreach ($files as $f) { 
        $basename = basename($f);
        // cek apakah ada di school ini
        $sVals = [];
        foreach (['icon', 'kop_surat_besar', 'kop_surat_kecil', 'vancion'] as $f2) {
            if ($s->{$f2}) { $sVals[] = basename($s->{$f2}); }
        }
        if (in_array($basename, $sVals)) { $myFiles[] = $basename; }
    }
    echo "  file di media: " . implode(', ', $myFiles ?: ['(kosong)']) . "\n";
}
