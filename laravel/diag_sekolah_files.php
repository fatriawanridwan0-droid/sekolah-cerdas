<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;

foreach (DB::table('sekolah')->get() as $s) {
    foreach (['icon', 'kop_surat_besar', 'kop_surat_kecil', 'vancion'] as $f) {
        if ($s->{$f}) {
            $full = base_path() . '/' . $s->{$f};
            $exists = file_exists($full);
            echo "sekolah {$s->id} {$f} = {$s->{$f}} | file exists: " . var_export($exists, true) . "\n";
        }
    }
}
echo "daftar file di storage/app/sekolah_media:\n";
$dir = storage_path('app/sekolah_media');
foreach (glob($dir . '/*') ?: [] as $f) echo "  " . basename($f) . "\n";
if (! is_dir($dir)) echo "  dir kosong/tidak ada\n";
