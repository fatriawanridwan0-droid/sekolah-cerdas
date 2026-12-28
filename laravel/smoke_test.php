<?php
/**
 * Smoke test: render halaman-halaman kunci sebagai admin / guru / siswa.
 * Read-only (hanya GET). Melaporkan status HTTP + pesan error bila ada.
 */
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

$http = $app->make(HttpKernel::class);

$groups = [
    'ADMIN (user 15, super_admin)' => [15, [
        '/admin', '/admin/users', '/admin/group', '/admin/roles', '/admin/menu',
        '/admin/audit-logs', '/admin/organization', '/admin/academic-years',
        '/admin/promotion', '/admin/timetable', '/admin/classes', '/admin/class-roles',
        '/admin/roster', '/admin/subjects', '/admin/teaching-assignments',
        '/admin/reports', '/admin/announcements', '/admin/sekolah',
    ]],
    'GURU (user 1044, role guru)' => [1044, [
        '/teacher', '/teacher/organization', '/teacher/academic-year',
        '/teacher/class-promotion', '/teacher/lesson-schedule', '/teacher/duty-schedules',
        '/teacher/attendance', '/teacher/attendance-approvals', '/teacher/assignments',
        '/teacher/gradebook', '/teacher/submissions', '/teacher/student-reports',
        '/teacher/cash-approvals',
    ]],
    'SISWA (user 6)' => [6, [
        '/student', '/student/assignments', '/student/organization', '/student/grades',
        '/student/report', '/student/cash', '/student/duty-schedule', '/student/reports',
    ]],
];

$fail = 0;
foreach ($groups as $label => [$userId, $urls]) {
    echo "\n=== {$label} ===\n";
    $user = \App\Models\User::find($userId);
    if (! $user) { echo "  user tidak ditemukan!\n"; continue; }
    foreach ($urls as $url) {
        Auth::setUser($user);
        $req = Request::create($url, 'GET');
        try {
            $resp = $http->handle($req);
            $code = $resp->getStatusCode();
            $flag = $code < 400 ? 'OK  ' : 'GAGAL';
            if ($code >= 400) $fail++;
            echo "  [{$flag}] {$code} {$url}";
            if ($code >= 500) {
                $content = method_exists($resp, 'getContent') ? $resp->getContent() : '';
                if (preg_match('/<title>([^<]*)<\/title>/i', $content, $m)) echo ' | ' . trim($m[1]);
                if (preg_match('/(Exception|Error)[^<]{0,200}/', strip_tags($content), $m)) echo ' | ' . trim(substr($m[0], 0, 200));
            } elseif ($code >= 400) {
                echo ' | (403/404 - kemungkinan akses ditolak)';
            }
            echo "\n";
        } catch (\Throwable $e) {
            $fail++;
            echo "  [EXC  ] {$url} | " . get_class($e) . ': ' . substr($e->getMessage(), 0, 220) . "\n";
        }
        $http->terminate($req, $resp ?? null);
    }
}

echo "\n=== RINGKASAN: " . ($fail === 0 ? 'SEMUA HALAMAN OK' : "{$fail} halaman bermasalah") . " ===\n";
