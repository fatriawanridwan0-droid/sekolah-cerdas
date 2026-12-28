<?php
/**
 * Langkah B: tambah permission teacher.academic-year / class-promotion / lesson-schedule
 *            + grant ke role yang sudah punya organization.view.
 * Langkah C: seed tabel menus (33 key sidebar) + group_menu per group.
 * Idempoten: aman dijalankan berulang. Tidak menghapus/mengubah data lama.
 */
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

/* ---------------- Langkah B: permissions ---------------- */
echo "=== B. PERMISSION BARU ===\n";
$newPerms = [
    'teacher.academic-year' => 'Akses menu Tahun Ajaran (Guru)',
    'teacher.class-promotion' => 'Akses menu Kenaikan Kelas (Guru)',
    'teacher.lesson-schedule' => 'Akses menu Jadwal Pelajaran (Guru)',
];
$permIds = [];
foreach ($newPerms as $code => $name) {
    $id = DB::table('permissions')->where('code', $code)->value('id');
    if (! $id) {
        $id = DB::table('permissions')->insertGetId([
            'code' => $code,
            'name' => $name,
            'module' => 'teacher',
            'is_super_only' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        echo "  [+] permission {$code} (id {$id})\n";
    } else {
        echo "  [skip] permission {$code} sudah ada (id {$id})\n";
    }
    $permIds[$code] = $id;
}

// Grant ke role yang sudah punya organization.view (konsisten: bisa akses halaman => bisa lihat menu)
$roleIds = DB::table('role_permissions as rp')
    ->join('permissions as p', 'p.id', '=', 'rp.permission_id')
    ->where('p.code', 'organization.view')
    ->distinct()
    ->pluck('rp.role_id');
$granted = 0;
foreach ($roleIds as $roleId) {
    $roleCode = DB::table('roles')->where('id', $roleId)->value('code');
    foreach ($permIds as $code => $permId) {
        $exists = DB::table('role_permissions')
            ->where('role_id', $roleId)->where('permission_id', $permId)->exists();
        if (! $exists) {
            DB::table('role_permissions')->insert([
                'role_id' => $roleId,
                'permission_id' => $permId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $granted++;
            echo "  [+] grant {$code} -> role {$roleCode}\n";
        }
    }
}
echo "  total grant baru: {$granted}\n";

/* ---------------- Langkah C: menus + group_menu ---------------- */
echo "\n=== C. SEED MENUS ===\n";
$menus = [
    ['admin.dashboard', 'Dashboard', '/admin', 10],
    ['admin.users', 'User', '/admin/users', 20],
    ['admin.group', 'Grup', '/admin/group', 30],
    ['admin.roles', 'Roll User', '/admin/roles', 40],
    ['admin.sekolah', 'Sekolah', '/admin/sekolah', 50],
    ['admin.roster', 'Daftar Induk Siswa', '/admin/roster', 60],
    ['admin.classes', 'Kelas & Jenjang', '/admin/classes', 70],
    ['admin.class_roles', 'Peran Siswa Kelas', '/admin/class-roles', 80],
    ['admin.organization', 'Organisasi Kelas', '/admin/organization', 90],
    ['admin.subjects', 'Mata Pelajaran', '/admin/subjects', 100],
    ['admin.teaching_assignments', 'Penugasan Guru', '/admin/teaching-assignments', 110],
    ['admin.academic_years', 'Tahun Ajaran', '/admin/academic-years', 120],
    ['admin.promotion', 'Kenaikan Kelas', '/admin/promotion', 130],
    ['admin.timetable', 'Jadwal Pelajaran', '/admin/timetable', 140],
    ['admin.reports', 'Laporan', '/admin/reports', 150],
    ['admin.announcements', 'Pengumuman', '/admin/announcements', 160],
    ['admin.audit_logs', 'Log Aktivitas', '/admin/audit-logs', 170],
    ['admin.menu', 'Menu', '/admin/menu', 180],
    ['teacher.dashboard', 'Dashboard', '/teacher', 10],
    ['teacher.organization', 'Organisasi Kelas', '/teacher/organization', 20],
    ['teacher.academic-year', 'Tahun Ajaran', '/teacher/academic-year', 30],
    ['teacher.class-promotion', 'Kenaikan Kelas', '/teacher/class-promotion', 40],
    ['teacher.lesson-schedule', 'Jadwal Pelajaran', '/teacher/lesson-schedule', 50],
    ['teacher.attendance', 'Absensi', '/teacher/attendance', 60],
    ['teacher.attendance_approvals', 'Persetujuan Absensi', '/teacher/attendance-approvals', 70],
    ['teacher.assignments', 'Tugas & PR', '/teacher/assignments', 80],
    ['teacher.gradebook', 'Buku Nilai', '/teacher/gradebook', 90],
    ['teacher.submissions', 'Pengumpulan Tugas', '/teacher/submissions', 100],
    ['student.dashboard', 'Dashboard', '/student', 10],
    ['student.assignments', 'Tugas & PR', '/student/assignments', 20],
    ['student.organization', 'Organisasi', '/student/organization', 30],
    ['student.grades', 'Nilai Saya', '/student/grades', 40],
    ['student.report', 'Laporan Perkembangan', '/student/report', 50],
];

$menuIds = [];
$added = 0;
foreach ($menus as [$key, $label, $path, $sort]) {
    $id = DB::table('menus')->where('key_code', $key)->value('id');
    if (! $id) {
        $id = DB::table('menus')->insertGetId([
            'key_code' => $key,
            'label' => $label,
            'route_path' => $path,
            'parent_id' => null,
            'sort_order' => $sort,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $added++;
    }
    $menuIds[$key] = (int) $id;
}
echo "  menus: " . count($menuIds) . " total, {$added} baru ditambahkan\n";

echo "\n=== C. SEED group_menu ===\n";
$groups = DB::table('groups')->get(['id', 'code']);
$plans = [];
foreach ($groups as $g) {
    $plans[$g->id] = match ($g->code) {
        'super_admin' => array_keys($menuIds),                    // semua menu
        'admin' => array_values(array_filter(array_keys($menuIds), fn ($k) => str_starts_with($k, 'admin.'))),
        'staf' => array_values(array_filter(array_keys($menuIds), fn ($k) => str_starts_with($k, 'teacher.'))),
        'siswa', 'ortu' => array_values(array_filter(array_keys($menuIds), fn ($k) => str_starts_with($k, 'student.'))),
        default => [],
    };
    echo "  group {$g->id} ({$g->code}): " . count($plans[$g->id]) . " menu\n";
}

$gmAdded = 0;
foreach ($plans as $groupId => $keys) {
    foreach ($keys as $key) {
        $menuId = $menuIds[$key];
        $exists = DB::table('group_menu')
            ->where('group_id', $groupId)->where('menu_id', $menuId)->exists();
        if (! $exists) {
            DB::table('group_menu')->insert([
                'group_id' => $groupId,
                'menu_id' => $menuId,
                'can_view' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $gmAdded++;
        }
    }
}
echo "  group_menu baru: {$gmAdded}\n";

/* ---------------- Verifikasi ---------------- */
echo "\n=== VERIFIKASI ===\n";
echo "permissions target: ";
foreach (array_keys($newPerms) as $code) {
    echo $code . "=" . (DB::table('permissions')->where('code', $code)->exists() ? 'ADA' : 'HILANG') . " ";
}
echo "\nmenus: " . DB::table('menus')->count() . " baris\n";
echo "group_menu: " . DB::table('group_menu')->count() . " baris\n";
echo "migrations tercatat: " . DB::table('migrations')->count() . " baris\n";

echo "\nSELESAI. Refresh browser (Ctrl+F5).\n";
