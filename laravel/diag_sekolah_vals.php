<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;

foreach (DB::table('sekolah')->get() as $s) {
    $vals = [];
    foreach (['icon', 'kop_surat_besar', 'kop_surat_kecil', 'vancion'] as $f) {
        $vals[$f] = $s->{$f} ?: '(null)';
    }
    echo "sekolah {$s->id} ({$s->nama_sekolah}): " . json_encode($vals) . "\n";
}
