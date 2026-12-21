<?php

namespace Tests\Feature\Access;

use App\Models\User;
use App\Policies\AssignmentPolicy;
use App\Policies\AttendancePolicy;
use App\Policies\ClassPolicy;
use App\Policies\FilePolicy;
use App\Policies\GradePolicy;
use App\Policies\SchoolPolicy;
use App\Policies\UserPolicy;
use App\Services\Access\PermissionService;
use App\Support\FileOwner;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\TestCase;

class PolicyTest extends TestCase
{
    use DatabaseTransactions;

    private int $adminId;
    private int $teacher1Id;
    private int $teacher2Id;
    private int $student1Id;
    private int $student2Id;
    private int $class1Id;
    private int $class2Id;

    protected function setUp(): void
    {
        parent::setUp();
        $levelId = DB::table('levels')->insertGetId(['code' => 'SD', 'name' => 'SD']);
        $yearId = DB::table('academic_years')->insertGetId([
            'name' => 'UJI-'.uniqid(), 'starts_on' => '2030-07-01', 'ends_on' => '2031-06-30', 'is_active' => 0,
        ]);
        $this->class1Id = DB::table('classes')->insertGetId([
            'level_id' => $levelId, 'academic_year_id' => $yearId, 'grade_number' => 5, 'section' => 'U', 'name' => '5U',
        ]);
        $this->class2Id = DB::table('classes')->insertGetId([
            'level_id' => $levelId, 'academic_year_id' => $yearId, 'grade_number' => 5, 'section' => 'V', 'name' => '5V',
        ]);
        $hash = '$2y$10$abcdefghijklmnopqrstuv';
        $makeUser = fn (string $identifier, string $role, ?int $classId) => DB::table('users')->insertGetId([
            'identifier' => $identifier, 'full_name' => 'Uji '.$identifier, 'password_hash' => $hash,
            'role' => $role, 'class_id' => $classId, 'is_active' => 1, 'must_change_password' => 0,
        ]);
        $this->adminId = $makeUser('UJI-POL-ADMIN', 'admin', null);
        $this->teacher1Id = $makeUser('UJI-POL-G1', 'teacher', null);
        $this->teacher2Id = $makeUser('UJI-POL-G2', 'teacher', null);
        $this->student1Id = $makeUser('UJI-POL-S1', 'student', $this->class1Id);
        $this->student2Id = $makeUser('UJI-POL-S2', 'student', $this->class2Id);
        $subjectId = DB::table('subjects')->insertGetId(['code' => 'UJI-'.substr(uniqid(), -5), 'name' => 'Uji Subjek', 'is_active' => 1]);
        DB::table('teaching_assignments')->insert([
            'teacher_id' => $this->teacher1Id, 'class_id' => $this->class1Id, 'subject_id' => $subjectId,
        ]);
    }

    private function user(int $id): User
    {
        return User::findOrFail($id);
    }

    private function userPolicy(bool $isSuperAdmin = false): UserPolicy
    {
        $mock = Mockery::mock(PermissionService::class);
        $mock->shouldReceive('isSuperAdmin')->andReturn($isSuperAdmin);
        $mock->shouldReceive('rbacReadable')->andReturn(true);
        return new UserPolicy($mock);
    }

    private function filePolicy(int $adminId): FilePolicy
    {
        $mock = Mockery::mock(PermissionService::class);
        $mock->shouldReceive('isSuperAdmin')->andReturnUsing(fn (User $u) => (int) $u->id === $adminId);
        $mock->shouldReceive('isAdminSekolah')->andReturn(false);
        return new FilePolicy($mock);
    }

    public function test_guru_tidak_dapat_mengakses_kelas_yang_tidak_ditugaskan(): void
    {
        $policy = new ClassPolicy();
        $class1 = (object) ['id' => $this->class1Id];
        $class2 = (object) ['id' => $this->class2Id];
        $this->assertTrue($policy->view($this->user($this->teacher1Id), $class1));
        $this->assertFalse($policy->view($this->user($this->teacher1Id), $class2));
        $this->assertFalse($policy->view($this->user($this->teacher2Id), $class1));
    }

    public function test_siswa_hanya_mengakses_kelas_dan_data_sendiri(): void
    {
        $classPolicy = new ClassPolicy();
        $this->assertTrue($classPolicy->view($this->user($this->student1Id), (object) ['id' => $this->class1Id]));
        $this->assertFalse($classPolicy->view($this->user($this->student1Id), (object) ['id' => $this->class2Id]));

        $userPolicy = $this->userPolicy();
        $this->assertTrue($userPolicy->view($this->user($this->student1Id), $this->user($this->student1Id)));
        $this->assertFalse($userPolicy->view($this->user($this->student1Id), $this->user($this->student2Id)));
    }

    public function test_admin_mengakses_semua_kelas_dan_tidak_bisa_toggle_dirinya(): void
    {
        $classPolicy = new ClassPolicy();
        $admin = $this->user($this->adminId);
        $this->assertTrue($classPolicy->view($admin, (object) ['id' => $this->class2Id]));

        $userPolicy = $this->userPolicy();
        $this->assertFalse($userPolicy->toggle($admin, $admin));
        $this->assertTrue($userPolicy->toggle($admin, $this->user($this->teacher2Id)));
    }

    public function test_nilai_dan_file_dibatasi_pemilik(): void
    {
        $student1 = $this->user($this->student1Id);
        $student2 = $this->user($this->student2Id);
        $teacher1 = $this->user($this->teacher1Id);
        $teacher2 = $this->user($this->teacher2Id);
        $admin = $this->user($this->adminId);

        $gradeOwn = (object) ['student_id' => $this->student1Id, 'teacher_id' => $this->teacher1Id];
        $gradeOther = (object) ['student_id' => $this->student2Id, 'teacher_id' => $this->teacher2Id];
        $gradePolicy = new GradePolicy();
        $this->assertTrue($gradePolicy->view($student1, $gradeOwn));
        $this->assertFalse($gradePolicy->view($student1, $gradeOther));
        $this->assertTrue($gradePolicy->manage($teacher1, $gradeOwn));
        $this->assertFalse($gradePolicy->manage($teacher1, $gradeOther));
        $this->assertTrue($gradePolicy->manage($admin, $gradeOther));

        $filePolicy = $this->filePolicy($this->adminId);
        $file = new FileOwner($this->student1Id, $this->teacher1Id);
        $this->assertTrue($filePolicy->download($student1, $file));
        $this->assertFalse($filePolicy->download($student2, $file));
        $this->assertTrue($filePolicy->download($teacher1, $file));
        $this->assertFalse($filePolicy->download($teacher2, $file));
        $this->assertTrue($filePolicy->download($admin, $file));
    }

    public function test_tugas_dan_absensi_dibatasi_penugasan(): void
    {
        $assignment = (object) ['teacher_id' => $this->teacher1Id, 'class_id' => $this->class1Id];
        $assignmentPolicy = new AssignmentPolicy();
        $this->assertTrue($assignmentPolicy->view($this->user($this->teacher1Id), $assignment));
        $this->assertFalse($assignmentPolicy->view($this->user($this->teacher2Id), $assignment));
        $this->assertTrue($assignmentPolicy->view($this->user($this->student1Id), $assignment));
        $this->assertFalse($assignmentPolicy->view($this->user($this->student2Id), $assignment));

        $session = (object) ['teacher_id' => $this->teacher1Id];
        $attendancePolicy = new AttendancePolicy();
        $this->assertTrue($attendancePolicy->manage($this->user($this->teacher1Id), $session));
        $this->assertFalse($attendancePolicy->manage($this->user($this->teacher2Id), $session));
        $this->assertTrue($attendancePolicy->manage($this->user($this->adminId), $session));
    }

    public function test_hanya_super_admin_yang_boleh_mengelola_sekolah(): void
    {
        $mock = Mockery::mock(PermissionService::class);
        $mock->shouldReceive('isSuperAdmin')->andReturnUsing(fn (User $u) => $u->id === $this->adminId);
        $policy = new SchoolPolicy($mock);
        $this->assertTrue($policy->manage($this->user($this->adminId)));
        $this->assertFalse($policy->manage($this->user($this->teacher1Id)));
        Mockery::close();
    }
}
