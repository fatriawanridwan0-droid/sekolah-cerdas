<?php

namespace Tests\Feature\Access;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Route guru dan siswa memakai izin per fitur:
 * guru perlu izin attendance.view / assignments.create / grades.view dst.,
 * siswa perlu assignments.view / assignments.submit / report_cards.view dst.
 */
class TeacherStudentRoutePermissionTest extends TestCase
{
    use DatabaseTransactions;

    private int $classId;
    private int $subjectId;

    protected function setUp(): void
    {
        parent::setUp();
        $levelId = DB::table('levels')->insertGetId(['code' => 'SD', 'name' => 'SD']);
        $yearId = DB::table('academic_years')->insertGetId([
            'name' => 'UJI-RUTE-'.uniqid(), 'starts_on' => '2030-07-01', 'ends_on' => '2031-06-30', 'is_active' => 0,
        ]);
        $this->classId = DB::table('classes')->insertGetId([
            'level_id' => $levelId, 'academic_year_id' => $yearId, 'grade_number' => 5, 'section' => 'R', 'name' => '5R',
        ]);
        $this->subjectId = DB::table('subjects')->insertGetId([
            'code' => 'UJI-'.substr(uniqid(), -5), 'name' => 'Uji Rute', 'is_active' => 1,
        ]);
    }

    private function makeUser(string $role, ?int $classId = null): int
    {
        $id = DB::table('users')->insertGetId([
            'identifier' => 'UJI-RUTE-'.strtoupper($role).'-'.substr(uniqid(), -5),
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

    private function permissionId(string $code): int
    {
        $id = DB::table('permissions')->where('code', $code)->value('id');
        if ($id) {
            return (int) $id;
        }

        return (int) DB::table('permissions')->insertGetId([
            'code' => $code, 'name' => $code, 'module' => explode('.', $code)[0], 'is_super_only' => 0,
        ]);
    }

    /** Buat role RBAC berisi daftar izin lalu pasang ke pengguna. */
    private function grant(int $userId, string $roleCode, array $permissionCodes, bool $isSuper = false): int
    {
        $roleId = (int) DB::table('roles')->insertGetId([
            'code' => $roleCode, 'name' => $roleCode, 'level' => 50, 'data_scope' => 'assigned',
            'is_system' => 0, 'is_active' => 1, 'is_super' => $isSuper ? 1 : 0,
        ]);
        foreach ($permissionCodes as $code) {
            DB::table('role_permissions')->insertOrIgnore([
                'role_id' => $roleId, 'permission_id' => $this->permissionId($code),
            ]);
        }
        DB::table('user_roles')->insert(['user_id' => $userId, 'role_id' => $roleId]);

        return $roleId;
    }

    private function addPermissionToRole(int $roleId, string $code): void
    {
        DB::table('role_permissions')->insertOrIgnore([
            'role_id' => $roleId, 'permission_id' => $this->permissionId($code),
        ]);
    }

    public function test_guru_dengan_izin_absensi_saja_tidak_bisa_buka_fitur_lain(): void
    {
        $id = $this->makeUser('teacher');
        $this->grant($id, 'guru_absensi', [
            'teacher.access', 'attendance.view', 'attendance.create', 'attendance.update',
        ]);
        $guru = User::find($id);

        $this->actingAs($guru)->get("/teacher/attendance/{$this->classId}?subject_id={$this->subjectId}")->assertOk();
        $this->actingAs($guru)->get('/teacher/assignments')->assertForbidden();
        $this->actingAs($guru)->get('/teacher/gradebook')->assertForbidden();
        $this->actingAs($guru)->get('/teacher/submissions')->assertForbidden();
        $this->actingAs($guru)->post("/teacher/attendance/{$this->classId}/delete", [
            'subject_id' => $this->subjectId, 'attendance_date' => '2026-12-20',
        ])->assertForbidden();
    }

    public function test_guru_izin_lihat_tugas_saja_tidak_bisa_menyimpan_absen_atau_menambah_tugas(): void
    {
        $id = $this->makeUser('teacher');
        $this->grant($id, 'guru_lihat_tugas', ['teacher.access', 'assignments.view']);
        $guru = User::find($id);

        $this->actingAs($guru)->get('/teacher/assignments')->assertOk();
        $this->actingAs($guru)->get("/teacher/attendance/{$this->classId}?subject_id={$this->subjectId}")->assertForbidden();
        $this->actingAs($guru)->post("/teacher/attendance/{$this->classId}", [
            'subject_id' => $this->subjectId, 'attendance_date' => '2026-12-20',
        ])->assertForbidden();
        $this->actingAs($guru)->post('/teacher/assignments', [
            'class_id' => $this->classId, 'subject_id' => $this->subjectId, 'title' => 'Uji', 'due_at' => '2027-01-01T10:00',
        ])->assertForbidden();
    }

    public function test_simpan_absen_diterima_bila_hanya_punya_izin_update(): void
    {
        $id = $this->makeUser('teacher');
        $this->grant($id, 'guru_update_absen', ['teacher.access', 'attendance.update']);
        $guru = User::find($id);

        $this->actingAs($guru)->post("/teacher/attendance/{$this->classId}", [
            'subject_id' => $this->subjectId, 'attendance_date' => '2026-12-20',
        ])->assertRedirect();

        $this->assertDatabaseHas('attendance_sessions', [
            'class_id' => $this->classId, 'subject_id' => $this->subjectId, 'teacher_id' => $id,
            'attendance_date' => '2026-12-20',
        ]);
    }

    public function test_tanpa_izin_gerbang_modul_guru_tetap_ditolak(): void
    {
        $id = $this->makeUser('teacher');
        $this->grant($id, 'guru_tanpa_gerbang', ['attendance.view']);

        $this->actingAs(User::find($id))
            ->get("/teacher/attendance/{$this->classId}?subject_id={$this->subjectId}")
            ->assertForbidden();
    }

    public function test_siswa_perlu_izin_per_fitur_untuk_tugas_dan_rapor(): void
    {
        $id = $this->makeUser('student', $this->classId);
        $roleId = $this->grant($id, 'siswa_dasar', ['student.access', 'assignments.view']);
        $siswa = User::find($id);

        $this->actingAs($siswa)->get('/student/assignments')->assertOk();
        $this->actingAs($siswa)->get('/student/grades')->assertForbidden();
        $this->actingAs($siswa)->get('/student/report')->assertForbidden();
        $this->actingAs($siswa)->get('/student/report/pdf')->assertForbidden();
        $this->actingAs($siswa)->post('/student/assignments/999/submit')->assertForbidden();

        $this->addPermissionToRole($roleId, 'report_cards.view');
        $this->actingAs($siswa)->get('/student/report')->assertOk();
        $this->actingAs($siswa)->get('/student/report/print')->assertOk();
        $this->actingAs($siswa)->get('/student/report/pdf')->assertForbidden();

        $this->addPermissionToRole($roleId, 'report_cards.export_pdf');
        $this->actingAs($siswa)->get('/student/report/pdf')->assertOk();
    }

    public function test_role_super_admin_diloloskan_di_route_guru_tanpa_daftar_izin(): void
    {
        $id = $this->makeUser('teacher');
        // Kode izin terdaftar di registri, tetapi tidak satu pun diberikan ke role super_admin.
        foreach (['teacher.access', 'assignments.view', 'submissions.grade', 'grades.view'] as $code) {
            $this->permissionId($code);
        }
        $this->grant($id, 'super_admin', [], true);
        $guru = User::find($id);

        $this->actingAs($guru)->get('/teacher/assignments')->assertOk();
        $this->actingAs($guru)->get('/teacher/submissions')->assertOk();
        $this->actingAs($guru)->get('/teacher/gradebook')->assertOk();
    }
}
