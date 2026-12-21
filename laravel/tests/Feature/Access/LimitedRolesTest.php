<?php

namespace Tests\Feature\Access;

use App\Models\User;
use Database\Seeders\Fase3LimitedRolesSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Role terbatas: role baru yang izinnya diatur manual per pengguna.
 * Seeder hanya membuat role sekali; perubahan manual lewat /admin/roles tidak ditimpa.
 */
class LimitedRolesTest extends TestCase
{
    use DatabaseTransactions;

    private int $classId;
    private int $subjectId;

    private const PERMISSIONS = [
        'admin.access', 'teacher.access', 'student.access',
        'attendance.view', 'attendance.create', 'attendance.update', 'attendance.delete',
        'assignments.view', 'assignments.create', 'assignments.update', 'assignments.delete', 'assignments.submit',
        'submissions.grade', 'grades.view', 'grades.create', 'grades.update',
        'report_cards.view', 'report_cards.export_pdf', 'system.roles.manage',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $levelId = DB::table('levels')->insertGetId(['code' => 'SD', 'name' => 'SD']);
        $yearId = DB::table('academic_years')->insertGetId([
            'name' => 'UJI-LIM-'.uniqid(), 'starts_on' => '2030-07-01', 'ends_on' => '2031-06-30', 'is_active' => 0,
        ]);
        $this->classId = DB::table('classes')->insertGetId([
            'level_id' => $levelId, 'academic_year_id' => $yearId, 'grade_number' => 5, 'section' => 'L', 'name' => '5L',
        ]);
        $this->subjectId = DB::table('subjects')->insertGetId([
            'code' => 'UJI-'.substr(uniqid(), -5), 'name' => 'Uji Limit', 'is_active' => 1,
        ]);
    }

    private function seedPermissions(): void
    {
        foreach (self::PERMISSIONS as $code) {
            DB::table('permissions')->insertOrIgnore([
                'code' => $code, 'name' => $code, 'module' => explode('.', $code)[0],
                'is_super_only' => $code === 'system.roles.manage' ? 1 : 0,
            ]);
        }
    }

    private function makeUser(string $role, ?int $classId = null): int
    {
        $id = DB::table('users')->insertGetId([
            'identifier' => 'UJI-LIM-'.strtoupper($role).'-'.substr(uniqid(), -5),
            'full_name' => 'Uji '.$role,
            'password_hash' => '$2y$10$abcdefghijklmnopqrstuv',
            'role' => $role, 'is_active' => 1, 'must_change_password' => 0, 'class_id' => $classId,
        ]);
        if ($role === 'teacher') {
            DB::table('teaching_assignments')->insert([
                'teacher_id' => $id, 'class_id' => $this->classId, 'subject_id' => $this->subjectId,
            ]);
        }

        return $id;
    }

    private function roleId(string $code): int
    {
        return (int) DB::table('roles')->where('code', $code)->value('id');
    }

    private function assignRole(int $userId, string $roleCode): void
    {
        DB::table('user_roles')->insert(['user_id' => $userId, 'role_id' => $this->roleId($roleCode)]);
    }

    private function grantedCodes(string $roleCode): array
    {
        return DB::table('role_permissions as rp')
            ->join('permissions as p', 'p.id', '=', 'rp.permission_id')
            ->join('roles as r', 'r.id', '=', 'rp.role_id')
            ->where('r.code', $roleCode)->orderBy('p.code')->pluck('p.code')->all();
    }

    public function test_seeder_membuat_role_terbatas_dan_tidak_menambah_izin_ke_role_bawaan(): void
    {
        $this->seedPermissions();
        $guruId = DB::table('roles')->insertGetId([
            'code' => 'guru', 'name' => 'Guru', 'level' => 50, 'data_scope' => 'assigned', 'is_system' => 1,
        ]);
        DB::table('role_permissions')->insert([
            'role_id' => $guruId, 'permission_id' => DB::table('permissions')->where('code', 'teacher.access')->value('id'),
        ]);

        $this->seed(Fase3LimitedRolesSeeder::class);

        $this->assertSame(
            ['guru_absensi', 'guru_nilai', 'guru_tugas', 'siswa_rapor', 'siswa_tugas'],
            DB::table('roles')->whereIn('code', array_keys(Fase3LimitedRolesSeeder::ROLES))->orderBy('code')->pluck('code')->all()
        );
        $this->assertSame(['teacher.access'], $this->grantedCodes('guru'), 'Role bawaan tidak boleh ditambah izin otomatis.');
        $this->assertSame(['attendance.create', 'attendance.update', 'attendance.view', 'teacher.access'], $this->grantedCodes('guru_absensi'));
        $this->assertSame(['assignments.submit', 'assignments.view', 'student.access'], $this->grantedCodes('siswa_tugas'));

        // Dijalankan ulang: tetap sama, tidak menggandakan.
        $before = DB::table('role_permissions')->count();
        $this->seed(Fase3LimitedRolesSeeder::class);
        $this->assertSame($before, DB::table('role_permissions')->count());
        $this->assertSame(5, DB::table('roles')->whereIn('code', array_keys(Fase3LimitedRolesSeeder::ROLES))->count());
    }

    public function test_perubahan_manual_role_tidak_ditimpa_saat_seeder_dijalankan_ulang(): void
    {
        $this->seedPermissions();
        $this->seed(Fase3LimitedRolesSeeder::class);

        // Admin mengubah manual: cabut izin absensi, tambah izin lihat tugas.
        $roleId = $this->roleId('guru_absensi');
        DB::table('role_permissions')->where('role_id', $roleId)->delete();
        foreach (['teacher.access', 'assignments.view'] as $code) {
            DB::table('role_permissions')->insert([
                'role_id' => $roleId, 'permission_id' => DB::table('permissions')->where('code', $code)->value('id'),
            ]);
        }

        $this->seed(Fase3LimitedRolesSeeder::class);

        $this->assertSame(['assignments.view', 'teacher.access'], $this->grantedCodes('guru_absensi'));
    }

    public function test_guru_absensi_hanya_dapat_absensi(): void
    {
        $this->seedPermissions();
        $this->seed(Fase3LimitedRolesSeeder::class);
        $id = $this->makeUser('teacher');
        $this->assignRole($id, 'guru_absensi');
        $guru = User::find($id);

        $this->actingAs($guru)->get("/teacher/attendance/{$this->classId}?subject_id={$this->subjectId}")->assertOk();
        $this->actingAs($guru)->post("/teacher/attendance/{$this->classId}", [
            'subject_id' => $this->subjectId, 'attendance_date' => '2026-12-20',
        ])->assertRedirect();

        $this->actingAs($guru)->get('/teacher/assignments')->assertForbidden();
        $this->actingAs($guru)->get('/teacher/gradebook')->assertForbidden();
        $this->actingAs($guru)->get('/teacher/submissions')->assertForbidden();
        $this->actingAs($guru)->post("/teacher/attendance/{$this->classId}/delete", [
            'subject_id' => $this->subjectId, 'attendance_date' => '2026-12-20',
        ])->assertForbidden();
    }

    public function test_guru_tugas_dan_guru_nilai_terpisah_sesuai_izin(): void
    {
        $this->seedPermissions();
        $this->seed(Fase3LimitedRolesSeeder::class);

        $tugasId = $this->makeUser('teacher');
        $this->assignRole($tugasId, 'guru_tugas');
        $tugas = User::find($tugasId);
        $this->actingAs($tugas)->get('/teacher/assignments')->assertOk();
        $this->actingAs($tugas)->get('/teacher/submissions')->assertOk();
        $this->actingAs($tugas)->get("/teacher/attendance/{$this->classId}?subject_id={$this->subjectId}")->assertForbidden();
        $this->actingAs($tugas)->get('/teacher/gradebook')->assertForbidden();

        $nilaiId = $this->makeUser('teacher');
        $this->assignRole($nilaiId, 'guru_nilai');
        $nilai = User::find($nilaiId);
        $this->actingAs($nilai)->get('/teacher/gradebook')->assertOk();
        $this->actingAs($nilai)->get('/teacher/assignments')->assertForbidden();
        $this->actingAs($nilai)->get('/teacher/submissions')->assertForbidden();
        $this->actingAs($nilai)->get("/teacher/attendance/{$this->classId}?subject_id={$this->subjectId}")->assertForbidden();
    }

    public function test_siswa_tugas_dan_siswa_rapor_terpisah_sesuai_izin(): void
    {
        $this->seedPermissions();
        $this->seed(Fase3LimitedRolesSeeder::class);

        $tugasId = $this->makeUser('student', $this->classId);
        $this->assignRole($tugasId, 'siswa_tugas');
        $tugas = User::find($tugasId);
        $this->actingAs($tugas)->get('/student/assignments')->assertOk();
        $this->actingAs($tugas)->get('/student/grades')->assertForbidden();
        $this->actingAs($tugas)->get('/student/report')->assertForbidden();
        $this->actingAs($tugas)->get('/student/report/pdf')->assertForbidden();

        $raporId = $this->makeUser('student', $this->classId);
        $this->assignRole($raporId, 'siswa_rapor');
        $rapor = User::find($raporId);
        $this->actingAs($rapor)->get('/student/report')->assertOk();
        $this->actingAs($rapor)->get('/student/grades')->assertOk();
        $this->actingAs($rapor)->get('/student/report/pdf')->assertOk();
        $this->actingAs($rapor)->get('/student/assignments')->assertForbidden();
    }

    public function test_super_admin_dapat_mengatur_izin_role_terbatas_secara_manual(): void
    {
        $this->seedPermissions();
        $this->seed(Fase3LimitedRolesSeeder::class);

        $superId = DB::table('roles')->insertGetId([
            'code' => 'super_admin', 'name' => 'Super Admin', 'level' => 100, 'data_scope' => 'all',
            'is_system' => 1, 'is_active' => 1, 'is_super' => 1,
        ]);
        $adminId = $this->makeUser('admin');
        DB::table('user_roles')->insert(['user_id' => $adminId, 'role_id' => $superId]);

        $roleId = $this->roleId('guru_absensi');
        $picked = DB::table('permissions')->whereIn('code', ['teacher.access', 'attendance.view', 'grades.view'])->pluck('id')->all();

        $this->actingAs(User::find($adminId))
            ->post("/admin/roles/{$roleId}/edit", ['permission_ids' => $picked])
            ->assertRedirect('/admin/roles');

        $this->assertSame(['attendance.view', 'grades.view', 'teacher.access'], $this->grantedCodes('guru_absensi'));

        // Seeder dijalankan ulang setelah perubahan manual: setelan admin tetap.
        $this->seed(Fase3LimitedRolesSeeder::class);
        $this->assertSame(['attendance.view', 'grades.view', 'teacher.access'], $this->grantedCodes('guru_absensi'));
    }
}
