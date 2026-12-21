<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data awal RBAC. Idempoten: aman dijalankan berulang kali, termasuk di database produksi.
 *
 *   php artisan db:seed --class=RbacSeeder
 *
 * Juga memetakan akun lama (users.role) yang BELUM punya peran RBAC:
 *   teacher -> guru, student -> siswa,
 *   admin   -> super_admin pada pemetaan awal (selama belum ada super_admin), selanjutnya admin_sekolah,
 *   wali kelas tahun ajaran aktif -> wali_kelas (berscope kelas).
 * Admin lama (pusat kontrol) menjadi super_admin; admin baru yang dibuat kemudian menjadi admin_sekolah.
 * Peran tambahan diberikan manual: php artisan rbac:assign <identifier> <peran>
 */
class RbacSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        // code => [nama, level, data_scope, aktif]
        $roles = [
            'super_admin' => ['Super Admin', 0, 'all', true],
            'admin_sekolah' => ['Admin Sekolah', 10, 'school', true],
            'kepala_sekolah' => ['Kepala Sekolah', 20, 'school', true],
            'wakil_kepala_sekolah' => ['Wakil Kepala Sekolah', 30, 'school', true],
            'wali_kelas' => ['Wali Kelas', 45, 'assigned', true],
            'guru' => ['Guru', 50, 'assigned', true],
            'siswa' => ['Siswa', 90, 'own', true],
            // Nonaktif sampai ada relasi orang tua-anak yang terverifikasi (FASE 4).
            'orang_tua' => ['Orang Tua / Wali', 95, 'children', false],
        ];
        // Hanya MENAMBAH yang belum ada. Role/izin yang sudah ada (dan sudah diubah super admin lewat
        // halaman Role & Izin) tidak ditimpa saat seeder dijalankan ulang.
        $newRoles = [];
        foreach ($roles as $code => [$name, $level, $scope, $active]) {
            if (DB::table('roles')->where('code', $code)->exists()) {
                continue;
            }
            DB::table('roles')->insert([
                'code' => $code, 'name' => $name, 'level' => $level, 'data_scope' => $scope,
                'is_system' => 1, 'is_active' => $active ? 1 : 0,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $newRoles[$code] = true;
        }

        // code => [nama, modul, super_only]
        $permissions = [
            'system.roles.manage' => ['Kelola peran dan izin', 'system', true],
            'system.settings.manage' => ['Kelola konfigurasi inti sistem', 'system', true],
            'system.impersonate' => ['Masuk sebagai akun lain', 'system', true],
            'system.audit.view' => ['Lihat audit log', 'system', false],

            'admin.dashboard.view' => ['Dashboard admin', 'admin', false],
            'admin.users.view' => ['Lihat pengguna', 'admin', false],
            'admin.users.manage' => ['Kelola pengguna', 'admin', false],
            'admin.roster.manage' => ['Kelola daftar induk siswa', 'admin', false],
            'admin.classes.manage' => ['Kelola kelas', 'admin', false],
            'admin.subjects.manage' => ['Kelola mata pelajaran', 'admin', false],
            'admin.teaching_assignments.manage' => ['Kelola penugasan guru', 'admin', false],
            'admin.academic_years.manage' => ['Kelola tahun ajaran', 'admin', false],
            'admin.timetable.manage' => ['Kelola jadwal', 'admin', false],
            'admin.announcements.manage' => ['Kelola pengumuman', 'admin', false],
            'admin.reports.view' => ['Lihat laporan sekolah', 'admin', false],
            'admin.promotion.manage' => ['Kenaikan kelas', 'admin', false],
            'admin.professions.manage' => ['Kelola profesi', 'admin', false],
            'admin.users.access.manage' => ['Atur profesi, role, dan hak khusus pengguna', 'admin', false],

            'class.view' => ['Lihat data kelas (dibatasi scope)', 'class', false],

            'teacher.dashboard.view' => ['Dashboard guru', 'teacher', false],
            'teacher.attendance.manage' => ['Kelola absensi', 'teacher', false],
            'teacher.assignments.manage' => ['Kelola tugas', 'teacher', false],
            'teacher.gradebook.manage' => ['Kelola buku nilai', 'teacher', false],
            'teacher.submissions.grade' => ['Menilai pengumpulan tugas', 'teacher', false],

            'student.dashboard.view' => ['Dashboard siswa', 'student', false],
            'student.assignments.submit' => ['Mengumpulkan tugas', 'student', false],
            'student.grades.view' => ['Lihat nilai sendiri', 'student', false],
            'student.report.view' => ['Lihat rapor sendiri', 'student', false],
        ];
        foreach ($permissions as $code => [$name, $module, $superOnly]) {
            DB::table('permissions')->insertOrIgnore([
                'code' => $code, 'name' => $name, 'module' => $module, 'is_super_only' => $superOnly ? 1 : 0,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        // super_admin dan admin_sekolah dihitung di PermissionService (semua izin / semua kecuali super-only),
        // jadi tidak perlu baris role_permissions dan modul baru otomatis terbuka untuk mereka.
        $teacher = ['class.view', 'teacher.dashboard.view', 'teacher.attendance.manage',
            'teacher.assignments.manage', 'teacher.gradebook.manage', 'teacher.submissions.grade'];
        $leadership = ['admin.dashboard.view', 'admin.users.view', 'admin.reports.view', 'class.view'];
        $map = [
            'guru' => $teacher,
            'wali_kelas' => $teacher,
            'kepala_sekolah' => $leadership,
            'wakil_kepala_sekolah' => $leadership,
            'siswa' => ['student.dashboard.view', 'student.assignments.submit', 'student.grades.view', 'student.report.view'],
        ];
        foreach ($map as $roleCode => $codes) {
            if (! isset($newRoles[$roleCode])) {
                continue; // izin role yang sudah ada diatur lewat halaman Role & Izin
            }
            $roleId = DB::table('roles')->where('code', $roleCode)->value('id');
            foreach ($codes as $code) {
                $permissionId = DB::table('permissions')->where('code', $code)->value('id');
                DB::table('role_permissions')->insertOrIgnore(['role_id' => $roleId, 'permission_id' => $permissionId]);
            }
        }

        DB::table('school_profile')->insertOrIgnore([
            'id' => 1, 'name' => config('app.name', 'Sekolah Cerdas'), 'created_at' => $now, 'updated_at' => $now,
        ]);

        // Profesi bawaan (bisa ditambah/diubah/dinonaktifkan dari halaman Profesi). Hanya menambah yang belum ada.
        $professions = [
            'guru' => 'Guru', 'guru_bk' => 'Guru BK', 'tenaga_kependidikan' => 'Tenaga Kependidikan',
            'operator' => 'Operator', 'bendahara' => 'Bendahara', 'pustakawan' => 'Pustakawan',
            'laboran' => 'Laboran', 'administrator_sistem' => 'Administrator Sistem', 'siswa' => 'Siswa',
        ];
        foreach ($professions as $code => $name) {
            DB::table('professions')->insertOrIgnore([
                'code' => $code, 'name' => $name, 'is_system' => 1, 'is_active' => 1,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        $this->backfillFromLegacyRoles();
        $this->backfillProfessions();
    }

    /** Catat profesi awal untuk akun yang belum punya profesi: teacher -> Guru, student -> Siswa, admin -> Administrator Sistem. */
    private function backfillProfessions(): void
    {
        DB::statement("
            INSERT IGNORE INTO user_professions (user_id, profession_id, started_at, is_active, created_at, updated_at)
            SELECT u.id, p.id, CURDATE(), 1, NOW(), NOW()
            FROM users u
            JOIN professions p ON p.code = CASE u.role
                WHEN 'admin' THEN 'administrator_sistem'
                WHEN 'teacher' THEN 'guru'
                WHEN 'student' THEN 'siswa'
            END
            WHERE NOT EXISTS (SELECT 1 FROM user_professions x WHERE x.user_id = u.id)
        ");
    }

    /** Petakan akun yang sudah ada (users.role) ke tabel user_roles. */
    private function backfillFromLegacyRoles(): void
    {
        // Pemetaan awal: admin lama = pusat kontrol (super_admin). Bila super_admin sudah ada,
        // menjalankan ulang seeder tidak menaikkan admin baru menjadi super_admin.
        $superExists = DB::table('user_roles as ur')
            ->join('roles as r', 'r.id', '=', 'ur.role_id')
            ->where('r.code', 'super_admin')
            ->exists();
        $adminRole = $superExists ? 'admin_sekolah' : 'super_admin';

        DB::statement("
            INSERT IGNORE INTO user_roles (user_id, role_id, scope_key, assigned_at)
            SELECT u.id, r.id, '', NOW()
            FROM users u
            JOIN roles r ON r.code = CASE u.role
                WHEN 'admin' THEN ?
                WHEN 'teacher' THEN 'guru'
                WHEN 'student' THEN 'siswa'
            END
            WHERE NOT EXISTS (SELECT 1 FROM user_roles x WHERE x.user_id = u.id)
        ", [$adminRole]);

        DB::statement("
            INSERT IGNORE INTO user_roles (user_id, role_id, scope_type, scope_id, scope_key, assigned_at)
            SELECT c.homeroom_teacher_id, r.id, 'class', c.id, CONCAT('class:', c.id), NOW()
            FROM classes c
            JOIN academic_years ay ON ay.id = c.academic_year_id AND ay.is_active = 1
            JOIN roles r ON r.code = 'wali_kelas'
            WHERE c.homeroom_teacher_id IS NOT NULL
        ");
    }
}
