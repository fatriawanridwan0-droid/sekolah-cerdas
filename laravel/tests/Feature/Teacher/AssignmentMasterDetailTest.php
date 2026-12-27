<?php

namespace Tests\Feature\Teacher;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AssignmentMasterDetailTest extends TestCase
{
    use DatabaseTransactions;

    private int $classId;
    private int $subjectId;

    protected function setUp(): void
    {
        parent::setUp();

        $levelId = DB::table('levels')->insertGetId(['code' => 'SD', 'name' => 'Master Detail']);
        $yearId = DB::table('academic_years')->insertGetId([
            'name' => 'MASTER-DETAIL-'.uniqid(), 'starts_on' => '2030-07-01', 'ends_on' => '2031-06-30', 'is_active' => 0,
        ]);
        $this->classId = DB::table('classes')->insertGetId([
            'level_id' => $levelId, 'academic_year_id' => $yearId, 'grade_number' => 5, 'section' => 'M', 'name' => '5M',
        ]);
        $this->subjectId = DB::table('subjects')->insertGetId([
            'code' => 'MD-'.substr(uniqid(), -5), 'name' => 'Mapel Master Detail', 'is_active' => 1,
        ]);
    }

    private function makeUser(string $role, ?int $classId = null): int
    {
        return (int) DB::table('users')->insertGetId([
            'identifier' => 'MD-'.strtoupper($role).'-'.substr(uniqid(), -5),
            'full_name' => 'Siswa Uji '.uniqid(),
            'password_hash' => '$2y$10$abcdefghijklmnopqrstuv',
            'role' => $role, 'is_active' => 1, 'must_change_password' => 0, 'class_id' => $classId,
        ]);
    }

    private function addTeacherPermissions(int $teacherId): void
    {
        $roleId = DB::table('roles')->insertGetId([
            'code' => 'md_teacher_'.uniqid(), 'name' => 'Teacher Master Detail', 'level' => 50,
            'data_scope' => 'assigned', 'is_system' => 0, 'is_active' => 1, 'is_super' => 0,
        ]);
        foreach (['teacher.access', 'assignments.view', 'assignments.create'] as $code) {
            $permissionId = DB::table('permissions')->where('code', $code)->value('id');
            if (!$permissionId) {
                $permissionId = DB::table('permissions')->insertGetId([
                    'code' => $code, 'name' => $code, 'module' => explode('.', $code)[0], 'is_super_only' => 0,
                ]);
            }
            DB::table('role_permissions')->insertOrIgnore(['role_id' => $roleId, 'permission_id' => $permissionId]);
        }
        DB::table('user_roles')->insert(['user_id' => $teacherId, 'role_id' => $roleId]);
        DB::table('teaching_assignments')->insert([
            'teacher_id' => $teacherId, 'class_id' => $this->classId, 'subject_id' => $this->subjectId,
        ]);
    }

    private function addStudentPermissions(int $studentId): void
    {
        $roleId = DB::table('roles')->insertGetId([
            'code' => 'md_student_'.uniqid(), 'name' => 'Student Master Detail', 'level' => 10,
            'data_scope' => 'own', 'is_system' => 0, 'is_active' => 1, 'is_super' => 0,
        ]);
        foreach (['student.access', 'assignments.view', 'assignments.submit'] as $code) {
            $permissionId = DB::table('permissions')->where('code', $code)->value('id');
            if (!$permissionId) {
                $permissionId = DB::table('permissions')->insertGetId([
                    'code' => $code, 'name' => $code, 'module' => explode('.', $code)[0], 'is_super_only' => 0,
                ]);
            }
            DB::table('role_permissions')->insertOrIgnore(['role_id' => $roleId, 'permission_id' => $permissionId]);
        }
        DB::table('user_roles')->insert(['user_id' => $studentId, 'role_id' => $roleId]);
    }

    private function makeAssignment(int $teacherId, string $title): int
    {
        return (int) DB::table('assignments')->insertGetId([
            'class_id' => $this->classId, 'subject_id' => $this->subjectId, 'teacher_id' => $teacherId,
            'title' => $title, 'due_at' => '2031-01-30 15:00:00', 'max_score' => 100,
            'is_published' => 1, 'status' => 'published', 'created_at' => '2030-12-01 10:00:00',
        ]);
    }

    public function test_list_and_detail_count_only_active_assigned_students_once_and_filters_work(): void
    {
        $teacherId = $this->makeUser('teacher');
        $this->addTeacherPermissions($teacherId);
        $assignmentId = $this->makeAssignment($teacherId, 'Tugas Filter Matematika');
        DB::table('assignment_recipients')->insert([
            'assignment_id' => $assignmentId, 'class_id' => $this->classId, 'student_id' => null,
        ]);

        $submittedStudent = $this->makeUser('student', $this->classId);
        $missingStudent = $this->makeUser('student', $this->classId);
        $excludedStudent = $this->makeUser('student', $this->classId);
        DB::table('assignment_exclusions')->insert([
            'assignment_id' => $assignmentId, 'student_id' => $excludedStudent, 'created_by' => $teacherId,
        ]);
        $outsideClassStudent = $this->makeUser('student', null);

        foreach ([$submittedStudent, $excludedStudent, $outsideClassStudent] as $studentId) {
            DB::table('assignment_submissions')->insert([
                'assignment_id' => $assignmentId, 'student_id' => $studentId,
                'answer_text' => 'Jawaban', 'submitted_at' => '2031-01-31 10:00:00', 'status' => 'submitted',
            ]);
        }
        $submissionId = (int) DB::table('assignment_submissions')
            ->where('assignment_id', $assignmentId)->where('student_id', $submittedStudent)->value('id');
        DB::table('assignment_submission_versions')->insert([
            'submission_id' => $submissionId, 'assignment_id' => $assignmentId, 'student_id' => $submittedStudent,
            'answer_text' => 'Versi sebelumnya', 'submitted_at' => '2031-01-29 10:00:00',
        ]);

        $teacher = User::findOrFail($teacherId);
        $this->actingAs($teacher)->get('/teacher/assignments')
            ->assertOk()
            ->assertViewHas('createMode', false)
            ->assertViewHas('assignments', function ($assignments) use ($assignmentId) {
                $assignment = $assignments->firstWhere('id', $assignmentId);
                return $assignment && (int) $assignment->target_count === 2 && (int) $assignment->submission_count === 1;
            });

        $this->actingAs($teacher)->get('/teacher/assignments?search=Filter&class_id='.$this->classId.'&subject_id='.$this->subjectId)
            ->assertOk()
            ->assertViewHas('assignments', function ($assignments) use ($assignmentId) {
                return $assignments->total() === 1 && (int) $assignments->first()->id === $assignmentId;
            });
        $this->actingAs($teacher)->get('/teacher/assignments?created_from=2030-12-01&due_to=2031-01-30')
            ->assertOk()
            ->assertViewHas('assignments', function ($assignments) use ($assignmentId) {
                return $assignments->total() === 1 && (int) $assignments->first()->id === $assignmentId;
            });

        $this->actingAs($teacher)->get('/teacher/assignments/'.$assignmentId)
            ->assertOk()
            ->assertViewHas('targetCount', 2)
            ->assertViewHas('submissionCount', 1)
            ->assertViewHas('studentRows', function ($students) use ($submittedStudent, $missingStudent) {
                return $students->total() === 2
                    && $students->pluck('student_id')->contains($submittedStudent)
                    && $students->pluck('student_id')->contains($missingStudent);
            });

        $this->actingAs($teacher)->get('/teacher/assignments/'.$assignmentId.'?submission_status=missing')
            ->assertOk()
            ->assertViewHas('studentRows', function ($students) use ($missingStudent) {
                return $students->total() === 1 && (int) $students->first()->student_id === $missingStudent;
            });
        $this->actingAs($teacher)->get('/teacher/assignments/'.$assignmentId.'?submission_status=late')
            ->assertOk()
            ->assertViewHas('studentRows', function ($students) use ($submittedStudent) {
                return $students->total() === 1 && (int) $students->first()->student_id === $submittedStudent;
            });

        for ($index = 0; $index < 21; $index++) {
            $this->makeAssignment($teacherId, 'Tugas Halaman '.$index);
        }
        $this->actingAs($teacher)->get('/teacher/assignments?page=2')
            ->assertOk()
            ->assertViewHas('assignments', function ($assignments) {
                return $assignments->total() === 22 && $assignments->count() === 2;
            });
    }

    public function test_form_is_separate_and_teacher_cannot_open_another_teachers_assignment(): void
    {
        $teacherId = $this->makeUser('teacher');
        $this->addTeacherPermissions($teacherId);
        $ownAssignment = $this->makeAssignment($teacherId, 'Tugas Milik Guru');
        $otherTeacherId = $this->makeUser('teacher');
        $otherAssignment = $this->makeAssignment($otherTeacherId, 'Tugas Guru Lain');

        $this->actingAs(User::findOrFail($teacherId))->get('/teacher/assignments')
            ->assertOk()
            ->assertDontSee('Isi data tugas, tujuan, lalu tambahkan soal bila memakai mode digital.')
            ->assertSee('+ Buat Tugas')
            ->assertViewHas('assignments', function ($assignments) use ($ownAssignment) {
                return $assignments->total() === 1 && (int) $assignments->first()->id === $ownAssignment;
            });
        $this->actingAs(User::findOrFail($teacherId))->get('/teacher/assignments/create')
            ->assertOk()
            ->assertSee('Buat tugas baru')
            ->assertSee('name="title"', false);
        $this->actingAs(User::findOrFail($teacherId))->get('/teacher/assignments/'.$ownAssignment)->assertOk();
        $this->actingAs(User::findOrFail($teacherId))->get('/teacher/assignments/'.$otherAssignment)
            ->assertRedirect('/teacher/assignments');
    }

    public function test_student_outside_individual_recipient_list_cannot_submit(): void
    {
        $teacherId = $this->makeUser('teacher');
        $this->addTeacherPermissions($teacherId);
        $assignmentId = $this->makeAssignment($teacherId, 'Tugas Perorangan');
        $recipientId = $this->makeUser('student', $this->classId);
        $nonRecipientId = $this->makeUser('student', $this->classId);
        DB::table('assignment_recipients')->insert([
            'assignment_id' => $assignmentId, 'class_id' => $this->classId, 'student_id' => $recipientId,
        ]);
        $this->addStudentPermissions($nonRecipientId);

        $this->actingAs(User::findOrFail($nonRecipientId))
            ->post('/student/assignments/'.$assignmentId.'/submit', ['answer_text' => 'Tidak berhak'])
            ->assertRedirect('/student/assignments')
            ->assertSessionHas('flash.type', 'warning');
        $this->assertDatabaseMissing('assignment_submissions', [
            'assignment_id' => $assignmentId, 'student_id' => $nonRecipientId,
        ]);
    }
}
