<?php
/**
 * Uji alur TTD: buat PNG tanda tangan uji -> verifikasi endpoint signature,
 * cetak, export Excel, dan PDF memakainya. File uji dihapus di akhir.
 */
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

$userId = 1044;
$dir = storage_path('app/signatures');
if (! is_dir($dir)) mkdir($dir, 0755, true);

// Bersihkan berkas uji sebelumnya (buatan script ini)
foreach (glob($dir . '/user_' . $userId . '.*') ?: [] as $f) @unlink($f);

// --- Buat PNG "tanda tangan" sederhana via GD ---
if (! function_exists('imagecreatetruecolor')) {
    echo "GD tidak tersedia - lewati pembuatan gambar uji.\n";
    exit(0);
}
$w = 420; $h = 140;
$img = imagecreatetruecolor($w, $h);
$white = imagecolorallocate($img, 255, 255, 255);
$ink = imagecolorallocate($img, 17, 24, 39);
imagefilledrectangle($img, 0, 0, $w, $h, $white);
// beberapa goresan menyerupai tanda tangan
imageantialias($img, true);
for ($i = 0; $i < 5; $i++) {
    $pts = [];
    for ($x = 30; $x <= $w - 30; $x += 12) {
        $pts[] = [$x, (int) ($h / 2 + sin(($x + $i * 40) / 28) * (26 + $i * 4) + ($i - 2) * 9)];
    }
    for ($p = 0; $p < count($pts) - 1; $p++) {
        imageline($img, $pts[$p][0], $pts[$p][1], $pts[$p + 1][0], $pts[$p + 1][1], $ink);
    }
}
$target = $dir . '/user_' . $userId . '.png';
imagepng($img, $target);
imagedestroy($img);
echo "1. PNG uji dibuat: {$target} (" . filesize($target) . " bytes)\n";

// --- Uji endpoint ---
$http = $app->make(HttpKernel::class);
$user = \App\Models\User::find($userId);
Auth::setUser($user);
$sessionId = DB::table('attendance_sessions')->where('teacher_id', $userId)->orderByDesc('id')->value('id');
$fail = 0;

function hit($http, $url, $label, array $mustContain = [], array $mustNot = []) {
    global $fail, $user;
    Auth::setUser($user);
    $req = Request::create($url, 'GET');
    try {
        $resp = $http->handle($req);
        $code = $resp->getStatusCode();
        $content = method_exists($resp, 'getContent') ? $resp->getContent() : '';
        $ok = $code < 400;
        if (! $ok) $fail++;
        echo "  [{$label}] {$code} " . strlen($content) . " bytes";
        $mime = $resp->headers->get('Content-Type') ?: '';
        if ($mime) echo " | {$mime}";
        echo "\n";
        foreach ($mustContain as $n) {
            $found = str_contains($content, $n) || str_contains($mime, $n);
            if (! $found) { echo "      [!] hilang: {$n}\n"; $fail++; }
            else echo "      [ok] ada: {$n}\n";
        }
        foreach ($mustNot as $n) {
            if (str_contains($content, $n)) { echo "      [!] seharusnya tidak ada: {$n}\n"; $fail++; }
        }
        return $content;
    } catch (\Throwable $e) {
        $fail++;
        echo "  [{$label}] EXC " . get_class($e) . ': ' . substr($e->getMessage(), 0, 200) . "\n";
        return '';
    } finally {
        $http->terminate($req, $resp ?? null);
    }
}

echo "\n2. GET /teacher/signature\n";
hit($http, '/teacher/signature', 'sig', ['image/png']);

echo "\n3. GET print (harus memakai TTD base64)\n";
hit($http, "/teacher/attendance-approvals/{$sessionId}/print", 'print', ['data:image/png;base64', 'NIP :', 'Laporan Absensi'], ['Tanda tangan belum diatur']);

echo "\n4. GET export Excel (harus memakai path file:///)\n";
hit($http, "/teacher/attendance-approvals/{$sessionId}/export", 'xls', ['file:///', 'LAPORAN ABSENSI', 'NIP'], ['Tanda tangan belum diatur']);

echo "\n5. GET PDF\n";
hit($http, "/teacher/attendance-approvals/{$sessionId}/pdf", 'pdf', ['%PDF']);

// --- Bersihkan file uji ---
foreach (glob($dir . '/user_' . $userId . '.*') ?: [] as $f) @unlink($f);
echo "\n6. File uji dihapus kembali: " . (file_exists($target) ? 'MASIH ADA' : 'bersih') . "\n";

echo "\n=== RINGKASAN: " . ($fail === 0 ? 'SEMUA OK' : "{$fail} masalah") . " ===\n";
