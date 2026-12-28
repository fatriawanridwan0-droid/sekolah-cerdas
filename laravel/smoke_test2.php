<?php
/**
 * Smoke test tahap 2: sub-halaman organisasi, perpustakaan, laporan, pengaturan
 * + verifikasi konten menu sidebar di HTML (apakah benar-benar tampil).
 */
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

$http = $app->make(HttpKernel::class);
$classId = DB::table('classes')->orderBy('id')->value('id') ?: 1;
$electionId = SchemaHas('org_elections') ? DB::table('org_elections')->orderBy('id')->value('id') : null;
$periodId = SchemaHas('org_periods') ? DB::table('org_periods')->orderBy('id')->value('id') : null;

function SchemaHas(string $t): bool
{
    return Illuminate\Support\Facades\Schema::hasTable($t);
}

$groups = [
    'ADMIN (user 15)' => [15, [
        '/admin',
        "/admin/organization/classes/{$classId}",
        "/admin/organization/periods",
        "/admin/organization/elections",
        "/admin/organization/sekretaris",
        "/admin/organization/report/{$classId}",
        '/admin/school-organizations',
        '/admin/school-organizations/roster',
        '/admin/student-reports',
        '/admin/student-reports/settings',
        '/admin/queue-settings',
        '/library',
        '/library/books',
        '/library/loans',
        '/library/fines',
        '/library/budget',
        '/library/reports',
        '/library/access',
        '/library/settings',
    ]],
    'GURU (user 1044)' => [1044, [
        '/teacher',
        "/teacher/organization/classes/{$classId}",
        '/teacher/organization/periods',
        '/teacher/organization/elections',
    ]],
    'SISWA (user 6)' => [6, [
        '/student',
        '/student/organization',
    ]],
];

$fail = 0;
$html = [];
foreach ($groups as $label => [$userId, $urls]) {
    echo "\n=== {$label} ===\n";
    $user = \App\Models\User::find($userId);
    foreach ($urls as $url) {
        Auth::setUser($user);
        $req = Request::create($url, 'GET');
        try {
            $resp = $http->handle($req);
            $code = $resp->getStatusCode();
            $content = method_exists($resp, 'getContent') ? $resp->getContent() : '';
            if ($code < 400) $html[$url] = $content;
            $flag = $code < 400 ? 'OK  ' : 'GAGAL';
            if ($code >= 400) $fail++;
            echo "  [{$flag}] {$code} {$url}";
            if ($code >= 500 && preg_match('/(Exception|Error)[^<]{0,160}/', strip_tags($content), $m)) echo ' | ' . trim($m[0]);
            if ($code == 403) echo ' | 403 akses ditolak';
            echo "\n";
        } catch (\Throwable $e) {
            $fail++;
            echo "  [EXC  ] {$url} | " . get_class($e) . ': ' . substr($e->getMessage(), 0, 200) . "\n";
        }
        $http->terminate($req, $resp ?? null);
    }
}

/* ---- Verifikasi menu sidebar tampil ---- */
echo "\n=== VERIFIKASI MENU SIDEBAR (dari HTML) ===\n";
$checks = [
    '/teacher' => ['Tahun Ajaran', 'Kenaikan Kelas', 'Jadwal Pelajaran', 'Organisasi Kelas', 'Jadwal Piket', 'Absensi', 'Buku Nilai'],
    '/admin' => ['Log Aktivitas', 'Grup', 'Menu', 'Tahun Ajaran', 'Sekolah', 'Pengumuman'],
    '/student' => ['Organisasi', 'Nilai Saya', 'Laporan Perkembangan', 'Kas Kelas'],
];
foreach ($checks as $url => $needles) {
    if (! isset($html[$url])) { echo "  [!] {$url} tidak di-fetch\n"; continue; }
    foreach ($needles as $n) {
        $ok = mb_strpos($html[$url], $n) !== false;
        echo "  [" . ($ok ? 'OK  ' : 'HILANG') . "] {$url} => \"{$n}\"\n";
        if (! $ok) $fail++;
    }
}

echo "\n=== RINGKASAN: " . ($fail === 0 ? 'SEMUA OK' : "{$fail} masalah") . " ===\n";
