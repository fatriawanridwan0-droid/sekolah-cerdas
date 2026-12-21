<?php

namespace Tests\Feature\Access;

use App\Models\User;
use App\Services\Access\PermissionService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\TestCase;

class TeacherPolicyWiringTest extends TestCase
{
    use DatabaseTransactions;

    private int $teacher1Id;
    private int $teacher2Id;
    private int $classId;
    private int $subjectId;
    private int $sessionId;

    protected function setUp(): void
    {
        parent::setUp();
        $levelId = DB::table('levels')->insertGetId(['code' => 'SD', 'name' => 'SD']);
        $yearId = DB::table('academic_years')->insertGetId([
            'name' => 'UJI-'.uniqid(), 'starts_on' => '2030-07-01', 'ends_on' => '2031-06-30', 'is_active' => 0,
        ]);
        $this->classId = DB::table('classes')->insertGetId([
            'level_id' => $levelId, 'academic_year_id' => $yearId, 'grade_number' => 5, 'section' => 'X', 'name' => '5X',
        ]);
        $this->subjectId = DB::table('subjects')->insertGetId([
            'code' => 'UJI-'.substr(uniqid(), -5), 'name' => 'Uji', 'is_active' => 1,
        ]);
        $hash = '$2y$10$abcdefghijklmnopqrstuv';
        $make = fn (string $id) => DB::table('users')->insertGetId([
            'identifier' => $id, 'full_name' => 'Uji '.$id, 'password_hash' => $hash,
            'role' => 'teacher', 'is_active' => 1, 'must_change_password' => 0,
        ]);
        $this->teacher1Id = $make('UJI-POL-T1');
        $this->teacher2Id = $make('UJI-POL-T2');
        foreach ([$this->teacher1Id, $this->teacher2Id] as $teacherId) {
            DB::table('teaching_assignments')->insert([
                'teacher_id' => $teacherId, 'class_id' => $this->classId, 'subject_id' => $this->subjectId,
            ]);
        }
        $this->sessionId = DB::table('attendance_sessions')->insertGetId([
            'class_id' => $this->classId, 'subject_id' => $this->subjectId, 'teacher_id' => $this->teacher1Id,
            'attendance_date' => '2026-12-20', 'notes' => 'Uji policy',
        ]);

        $mock = Mockery::mock(PermissionService::class);
        $allowed = ['teacher.access', 'attendance.view', 'attendance.create', 'attendance.update', 'attendance.delete'];
        $mock->shouldReceive('isRegistered')->andReturnUsing(fn (string $a) => in_array($a, $allowed, true));
        $mock->shouldReceive('allows')->andReturnUsing(fn (User $u, string $a) => in_array($a, $allowed, true));
        $mock->shouldReceive('isSuperAdmin')->andReturn(false);
        $mock->shouldReceive('isSuperOnly')->andReturn(false);
        $this->app->instance(PermissionService::class, $mock);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_guru_lain_tidak_dapat_menghapus_absensi(): void
    {
        $this->actingAs(User::find($this->teacher2Id))
            ->post("/teacher/attendance/{$this->classId}/delete", ['subject_id' => $this->subjectId, 'attendance_date' => '2026-12-20'])
            ->assertStatus(403);
        $this->assertTrue(DB::table('attendance_sessions')->where('id', $this->sessionId)->exists());
    }

    public function test_guru_pemilik_dapat_menghapus_absensi(): void
    {
        $this->actingAs(User::find($this->teacher1Id))
            ->post("/teacher/attendance/{$this->classId}/delete", ['subject_id' => $this->subjectId, 'attendance_date' => '2026-12-20'])
            ->assertRedirect();
        $this->assertFalse(DB::table('attendance_sessions')->where('id', $this->sessionId)->exists());
    }
}
