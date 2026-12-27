<?php

namespace Tests\Feature\Student;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ClassAttendanceTest extends TestCase
{
    use DatabaseTransactions;

    private function makeUser(string $role, array $extra = []): User
    {
        $id = DB::table('users')->insertGetId(array_merge([
            'identifier' => 'UJI-'.uniqid(),
            'full_name' => 'User Uji '.uniqid(),
            'password_hash' => '$2y$10$abcdefghijklmnopqrstuv',
            'role' => $role,
            'is_active' => 1,
            'must_change_password' => 0,
        ], $extra));

        return User::findOrFail($id);
    }

    private function setupStudentRole(): int
    {
        $roleId = DB::table('roles')->where('code', 'siswa')->value('id');
        if (! $roleId) {
            $roleId = DB::table('roles')->insertGetId([
                'code' => 'siswa', 'name' => 'Siswa', 'level' => 10, 'data_scope' => 'own',
                'is_system' => 1, 'is_active' => 1, 'is_super' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        $permId = DB::table('permissions')->where('code', 'student.access')->value('id');
        if (! $permId) {
            $permId = DB::table('permissions')->insertGetId([
                'code' => 'student.access', 'name' => 'Akses modul siswa', 'module' => 'student',
                'is_super_only' => 0, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        DB::table('role_permissions')->updateOrInsert(
            ['role_id' => $roleId, 'permission_id' => $permId],
            ['created_at' => now(), 'updated_at' => now()]
        );

        return $roleId;
    }

    private function assignRole(int $userId, int $roleId): void
    {
        DB::table('user_roles')->insert([
            'user_id' => $userId, 'role_id' => $roleId, 'assigned_at' => now(),
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_ketua_kelas_dapat_melihat_dan_mengirim_absensi_kelas(): void
    {
        $roleId = $this->setupStudentRole();
        DB::table('levels')->insert(['id' => 1, 'code' => 'SD', 'name' => 'SD']);
        DB::table('academic_years')->insert([
            'id' => 1, 'name' => '2026/2027', 'starts_on' => '2026-07-01', 'ends_on' => '2027-06-30', 'is_active' => 1,
        ]);

        $classId = DB::table('classes')->insertGetId([
            'level_id' => 1, 'academic_year_id' => 1, 'grade_number' => 5, 'section' => 'Z',
            'name' => '5Z Uji', 'created_at' => now(),
        ]);
        $teacher = $this->makeUser('teacher', ['full_name' => 'Guru Uji']);
        $ketua = $this->makeUser('student', ['class_id' => $classId, 'full_name' => 'Ketua Uji']);
        $siswa = $this->makeUser('student', ['class_id' => $classId, 'full_name' => 'Siswa Uji']);
        $this->assignRole($ketua->id, $roleId);
        $this->assignRole($siswa->id, $roleId);

        DB::table('class_student_roles')->insert([
            'class_id' => $classId, 'student_user_id' => $ketua->id, 'role_type' => 'ketua_kelas',
            'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $subjectId = DB::table('subjects')->insertGetId([
            'code' => 'UJI-'.uniqid(), 'name' => 'Matematika Uji', 'is_active' => 1,
        ]);
        DB::table('teaching_assignments')->insert([
            'teacher_id' => $teacher->id, 'class_id' => $classId, 'subject_id' => $subjectId,
            'created_at' => now(),
        ]);

        // Ketua kelas membuka halaman absensi (dulu error "Please provide a valid cache path").
        $this->actingAs($ketua)->get('/student/class-attendance')
            ->assertOk()
            ->assertSee('Absensi Kelas')
            ->assertSee('Siswa Uji');

        $date = now()->toDateString();
        $this->actingAs($ketua)->post('/student/class-attendance', [
            'subject_id' => $subjectId,
            'attendance_date' => $date,
            'starts_at' => '07:30',
            'notes' => 'Uji kirim',
            'status' => [
                'id_'.$ketua->id => 'present',
                'id_'.$siswa->id => 'sick',
            ],
            'checked_in_at' => ['id_'.$ketua->id => '07:25'],
            'note' => ['id_'.$siswa->id => 'Surat dokter'],
        ])->assertRedirect('/student/class-attendance?subject_id='.$subjectId.'&date='.$date);

        $this->assertDatabaseHas('attendance_sessions', [
            'class_id' => $classId, 'subject_id' => $subjectId, 'attendance_date' => $date,
            'source_role' => 'ketua_kelas', 'confirmation_status' => 'pending', 'submitted_by' => $ketua->id,
        ]);
        $sessionId = DB::table('attendance_sessions')->where('class_id', $classId)->value('id');
        $this->assertDatabaseHas('attendance_records', [
            'session_id' => $sessionId, 'student_id' => $siswa->id, 'status' => 'sick', 'note' => 'Surat dokter',
        ]);

        // Bukan ketua kelas: 403.
        $this->actingAs($siswa)->get('/student/class-attendance')->assertForbidden();
    }
}
