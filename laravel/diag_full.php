<?php
// Diagnostic lengkap: permissions, roles, group_user, users
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== 1. Semua permission codes (".DB::table('permissions')->count().") ===\n";
foreach (DB::table('permissions')->orderBy('code')->get(['id','code','module','is_super_only']) as $p) {
    echo "  {$p->id} | {$p->code} | {$p->module} | super_only:{$p->is_super_only}\n";
}

echo "\n=== 2. Roles ===\n";
foreach (DB::table('roles')->get(['id','code','data_scope','is_active']) as $r) {
    $cnt = DB::table('role_permissions')->where('role_id', $r->id)->count();
    echo "  {$r->id} | {$r->code} | scope:{$r->data_scope} | active:{$r->is_active} | perms:{$cnt}\n";
}

echo "\n=== 3. group_user (".DB::table('group_user')->count().") ===\n";
foreach (DB::table('group_user')->get() as $gu) {
    echo "  ".json_encode((array)$gu)."\n";
}

echo "\n=== 4. Users (id, name, username, role) ===\n";
foreach (DB::table('users')->orderBy('id')->get() as $u) {
    echo "  {$u->id} | {$u->name} | ".($u->username ?? '-')." | role:{$u->role}\n";
}

echo "\n=== 5. Ability sidebar yang terdaftar di permissions? ===\n";
$abilities = ['admin.dashboard','admin.users','admin.group','admin.roles','admin.sekolah','admin.roster','admin.classes',
 'admin.class_roles','admin.organization','admin.subjects','admin.teaching_assignments','admin.academic_years',
 'admin.promotion','admin.timetable','admin.reports','admin.announcements','admin.audit_logs','admin.menu',
 'teacher.dashboard','teacher.organization','teacher.academic-year','teacher.class-promotion','teacher.lesson-schedule',
 'teacher.attendance','teacher.attendance_approvals','teacher.assignments','teacher.gradebook','teacher.submissions',
 'student.dashboard','student.assignments','student.organization','student.grades','student.report',
 'organization.view','library.view'];
$codes = DB::table('permissions')->pluck('code')->all();
foreach ($abilities as $a) {
    echo "  ".(in_array($a, $codes, true) ? "ADA    " : "MISSING")." {$a}\n";
}
