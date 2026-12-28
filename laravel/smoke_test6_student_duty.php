<?php
/**
 * Smoke test: jadwal siswa (tabel rapih, modal notif, cetak/PDF/Excel).
 * Read-only (hanya GET).
 */
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

$http = $app->make(HttpKernel::class);
$fail = 0;

function hit($http, $user, $url, &$fail) {
    Auth::setUser($user);
    $req = Request::create($url, 'GET');
    try {
        $resp = $http->handle($req);
        $code = $resp->getStatusCode();
        $content = method_exists($resp, 'getContent') ? $resp->getContent() : '';
        $ok = $code < 400;
        if (!$ok) $fail++;
        echo "  [".($ok ? 'OK  ' : 'GAGIL')."] {$code} {$url} (".strlen($content)." bytes)\n";
        return [$resp, $content];
    } catch (\Throwable $e) {
        $fail++;
        echo "  [EXC  ] {$url} | " . get_class($e) . ': ' . substr($e->getMessage(), 0, 220) . "\n";
        return [null, ''];
    } finally {
        try { $http->terminate($req, $resp ?? null); } catch (\Throwable $e) {}
    }
}

// --- Siswa dengan jadwal (class 1, user id 6) ---
$userA = \App\Models\User::find(6);
echo "=== SISWA DENGAN JADWAL (6) ===\n";
list($resp, $content) = hit($http, $userA, '/student/duty-schedule', $fail);
foreach (['Jadwal aktif', 'Siswa piket', 'duty-student', 'window.print()', '/student/duty-schedule/pdf', '/student/duty-schedule/export'] as $n) {
    if (!str_contains($content, $n)) { echo "      [!] hilang: {$n}\n"; $fail++; } else { echo "      [ok] ada: {$n}\n"; }
}
list($resp, $content) = hit($http, $userA, '/student/duty-schedule/print', $fail);
foreach (['Laporan Jadwal Piket', 'Daftar Jadwal', 'sign-city-date', 'sign-img', 'sign-name', 'NIP :'] as $n) {
    if (!str_contains($content, $n)) { echo "      [!] print hilang: {$n}\n"; $fail++; } else { echo "      [ok] print ada: {$n}\n"; }
}
list($resp, $content) = hit($http, $userA, '/student/duty-schedule/export', $fail);
foreach (['LAPORAN JADWAL PIKET', 'sign-img', 'NIP :'] as $n) {
    if (!str_contains($content, $n)) { echo "      [!] export hilang: {$n}\n"; $fail++; } else { echo "      [ok] export ada: {$n}\n"; }
}
list($resp, $content) = hit($http, $userA, '/student/duty-schedule/pdf', $fail);
$ct = $resp ? $resp->headers->get('Content-Type') : '';
if (!$ct || !str_contains($ct, 'pdf')) { echo "      [!] content-type bukan pdf: {$ct}\n"; $fail++; } else { echo "      [ok] pdf content-type\n"; }

// --- Siswa tanpa jadwal (class 2, user id 9) ---
$userB = \App\Models\User::find(9);
echo "\n=== SISWA TANPA JADWAL (9) ===\n";
list($resp, $content) = hit($http, $userB, '/student/duty-schedule', $fail);
foreach (['Jadwal Piket Belum Ada Pada Menu Ini', 'Silahkan Hubungi', 'modal-overlay'] as $n) {
    if (!str_contains($content, $n)) { echo "      [!] modal hilang: {$n}\n"; $fail++; } else { echo "      [ok] modal ada: {$n}\n"; }
}
if (str_contains($content, 'Silahkan Hubungi Ibu Dewi Anggraini')) { echo "      [ok] format Hubungi Ibu + nama wali\n"; } else { echo "      [!] format Hubungi salah\n"; $fail++; }

echo "\n=== RINGKASAN: " . ($fail === 0 ? 'SEMUA OK' : "{$fail} masalah") . " ===\n";
