<?php
/**
 * Smoke test tahap 4: TTD guru, cetak/PDF/Excel absensi, dan halaman sekolah.
 * Read-only (hanya GET). Signature TTD tidak disimpan (tidak POST).
 */
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

$http = $app->make(HttpKernel::class);

$sessionId = DB::table('attendance_sessions')->where('teacher_id', 1044)->orderByDesc('id')->value('id')
    ?: DB::table('attendance_sessions')->orderByDesc('id')->value('id');

$checks = [
    'GURU (1044)' => [1044, [
        '/teacher/attendance-approvals',
        '/teacher/attendance-approvals/' . $sessionId,
        '/teacher/attendance-approvals/' . $sessionId . '/print',
        '/teacher/attendance-approvals/' . $sessionId . '/export',
        '/teacher/attendance-approvals/' . $sessionId . '/pdf',
        '/teacher/signature',
        '/teacher/duty-schedules',
    ]],
    'ADMIN (15)' => [15, [
        '/admin/sekolah',
        '/admin/sekolah/create',
    ]],
];

$fail = 0;
echo "sessionId uji: {$sessionId}\n";
foreach ($checks as $label => [$uid, $urls]) {
    echo "\n=== {$label} ===\n";
    $user = \App\Models\User::find($uid);
    foreach ($urls as $url) {
        Auth::setUser($user);
        $req = Request::create($url, 'GET');
        try {
            $resp = $http->handle($req);
            $code = $resp->getStatusCode();
            $content = method_exists($resp, 'getContent') ? $resp->getContent() : '';
            $len = strlen($content);
            $flag = ($code < 400 || ($code === 404 && str_contains($url, '/signature'))) ? 'OK  ' : 'GAGAL';
            if ($flag === 'GAGAL') $fail++;
            echo "  [{$flag}] {$code} {$url} ({$len} bytes)";
            if ($code >= 500 && preg_match('/(Exception|Error)[^<]{0,180}/', strip_tags($content), $m)) {
                echo ' | ' . trim($m[0]);
            } elseif ($code === 404 && str_contains($url, '/signature')) {
                echo ' | TTD belum diatur (wajar)';
            }
            echo "\n";

            // Cek konten kunci
            if ($code < 400 && str_contains($url, '/print')) {
                foreach (['Laporan Absensi', 'Tanda tangan', 'NIP', 'Daftar Siswa'] as $needle) {
                    if (! str_contains($content, $needle)) { echo "      [!] hilang: {$needle}\n"; $fail++; }
                }
                if (str_contains($content, 'Tanda tangan belum diatur')) echo "      (TTD kosong sesuai kondisi belum diatur)\n";
            }
            if ($code < 400 && str_contains($url, '/export')) {
                foreach (['LAPORAN ABSENSI', 'NIP'] as $needle) {
                    if (! str_contains($content, $needle)) { echo "      [!] hilang: {$needle}\n"; $fail++; }
                }
            }
            if ($code < 400 && $url === '/admin/sekolah/create') {
                if (str_contains($content, 'Tambah Sekolah')) echo "      (form create tampil)\n";
                else { echo "      [!] tombol/form tidak tampil\n"; $fail++; }
            }
            if ($code < 400 && $url === '/teacher/duty-schedules') {
                foreach (['duty-day-filter', 'duty-name-filter', 'Cari nama siswa', 'duty-matrix-form', 'duty-cell-check', 'duty-col-check', 'Jumlah tercentang', 'duty-random-btn', 'duty-random-perday', 'duty-random-once', 'Auto random jadwal piket'] as $needle) {
                    if (! str_contains($content, $needle)) { echo "      [!] filter hilang: {$needle}\n"; $fail++; }
                }
                $cellCount = substr_count($content, 'class="duty-cell-check"');
                $activeClassId = \Illuminate\Support\Facades\DB::table('classes')->orderBy('id')->value('id');
                $studentCount = \Illuminate\Support\Facades\DB::table('users')->where('role', 'student')->where('class_id', $activeClassId)->where('is_active', 1)->count();
                echo "      checkbox siswa: {$cellCount} (5 hari x {$studentCount} siswa = " . (5 * $studentCount) . ")\n";
                if ($studentCount > 0 && $cellCount !== 5 * $studentCount) { echo "      [!] jumlah checkbox tidak cocok\n"; $fail++; }

                // Jumlah pilihan kelas pada dropdown = hanya kelas wali kelas guru tsb
                if (preg_match('/<select name="class_id" required>(.*?)<\/select>/s', $content, $m)) {
                    $optionCount = substr_count($m[1], '<option');
                    $homeroomCount = \Illuminate\Support\Facades\DB::table('classes')->where('homeroom_teacher_id', $uid)->count();
                    echo "      dropdown kelas: {$optionCount} pilihan (wali kelas: {$homeroomCount})\n";
                    if ($optionCount !== $homeroomCount) { echo "      [!] dropdown tidak terbatas kelas wali\n"; $fail++; }
                } else { echo "      [!] dropdown kelas tidak ditemukan\n"; $fail++; }
            }
        } catch (\Throwable $e) {
            $fail++;
            echo "  [EXC  ] {$url} | " . get_class($e) . ': ' . substr($e->getMessage(), 0, 220) . "\n";
        }
        $http->terminate($req, $resp ?? null);
    }
}

echo "\n=== RINGKASAN: " . ($fail === 0 ? 'SEMUA OK' : "{$fail} masalah") . " ===\n";
