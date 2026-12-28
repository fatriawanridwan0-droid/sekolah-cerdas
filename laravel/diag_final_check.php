<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;

// 1. Cek semua field untuk SEMUA sekolah
echo "=== SEMUA sekolah: nilai 4 field ===\n";
foreach (DB::table('sekolah')->get() as $s) {
    $vals = [];
    foreach (['icon', 'kop_surat_besar', 'kop_surat_kecil', 'vancion'] as $f) {
        $v = $s->{$f};
        $vals[$f] = $v ? 'ada (' . basename($v) . ')' : 'NULL';
    }
    echo "  id={$s->id} {$s->nama_sekolah}: " . json_encode($vals) . "\n";
}

// 2. Cek file fisik
echo "\n=== File di storage/app/sekolah_media ===\n";
$dir = storage_path('app/sekolah_media');
if (is_dir($dir)) {
    $files = glob($dir . '/*');
    if ($files) {
        foreach ($files as $f) { echo "  " . basename($f) . "\n"; }
    } else { echo "  (kosong)\n"; }
} else { echo "  dir tidak ada\n"; }

// 3. Cek form edit: field mana yang sudah diisi (nilai dari old())
echo "\n=== Contoh HTML form edit (lihat source) ===\n";
$row = DB::table('sekolah')->where('id', 1)->first();
$html = file_get_contents('resources/views/admin/sekolah/form.blade.php');
// cek ada tidaknya value lama di input
foreach (['kop_surat_besar', 'kop_surat_kecil', 'icon', 'vancion'] as $f) {
    $hasOld = strpos($html, "name=\"{$f}\"") !== false;
    $hasValue = strpos($html, "value=\"" . $f . "\"") !== false || strpos($html, "old\('{$f}'") !== false;
    echo "  field {$f}: ada di form = " . ($hasOld ? "iya" : "tidak") . "\n";
}

// 4. Cek apakah ada link media di halaman edit terbaru
Auth::shouldUse(false); // skip auth untuk cek_render
$app->make(\Illuminate\Contracts\Http\Kernel::class)->bootstrap();
$req = \Illuminate\Http\Request::create('/admin/sekolah/1/edit', 'GET');
$resp = $app->make(\Illuminate\Contracts\Http\Kernel::class)->handle($req);
$c = $resp->getContent();
$count = 0;
foreach (['Preview Kop Surat Besar', 'Preview Kop Surat Kecil', 'Preview Icon', 'Preview Vancion'] as $n) {
    if (str_contains($c, $n)) { $count++; }
}
echo "\n=== Preview di halaman edit: $count dari 4 field muncul ===\n";
