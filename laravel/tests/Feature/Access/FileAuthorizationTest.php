<?php

namespace Tests\Feature\Access;

use App\Models\User;
use App\Services\Access\PermissionService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Mockery;
use Tests\TestCase;

class FileAuthorizationTest extends TestCase
{
    use DatabaseTransactions;

    private string $fileName;
    private string $signedFileName;
    private int $superId;
    private int $adminSchoolId;
    private int $teacherOwnerId;
    private int $teacherOtherId;
    private int $studentOwnerId;
    private int $studentOtherId;
    private int $assignmentId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fileName = 'uji-file-'.uniqid().'.pdf';
        $this->signedFileName = 'uji-signed-'.uniqid().'.txt';
        Storage::disk('uploads')->put($this->fileName, '%PDF-1.4 uji');

        $levelId = DB::table('levels')->insertGetId(['code' => 'SD', 'name' => 'SD']);
        $yearId = DB::table('academic_years')->insertGetId([
            'name' => 'UJI-'.uniqid(), 'starts_on' => '2030-07-01', 'ends_on' => '2031-06-30', 'is_active' => 0,
        ]);
        $classId = DB::table('classes')->insertGetId([
            'level_id' => $levelId, 'academic_year_id' => $yearId, 'grade_number' => 5, 'section' => 'W', 'name' => '5W',
        ]);
        $hash = '$2y$10$abcdefghijklmnopqrstuv';
        $make = fn (string $id, string $role, ?int $class = null) => DB::table('users')->insertGetId([
            'identifier' => $id, 'full_name' => 'Uji '.$id, 'password_hash' => $hash,
            'role' => $role, 'class_id' => $class, 'is_active' => 1, 'must_change_password' => 0,
        ]);
        $this->superId = $make('UJI-FILE-SUPER', 'admin');
        $this->adminSchoolId = $make('UJI-FILE-ADM', 'admin');
        $this->teacherOwnerId = $make('UJI-FILE-G1', 'teacher');
        $this->teacherOtherId = $make('UJI-FILE-G2', 'teacher');
        $this->studentOwnerId = $make('UJI-FILE-S1', 'student', $classId);
        $this->studentOtherId = $make('UJI-FILE-S2', 'student', $classId);

        $subjectId = DB::table('subjects')->insertGetId(['code' => 'UJI-'.substr(uniqid(), -5), 'name' => 'Uji Mapel', 'is_active' => 1]);
        $this->assignmentId = DB::table('assignments')->insertGetId([
            'class_id' => $classId, 'subject_id' => $subjectId, 'teacher_id' => $this->teacherOwnerId,
            'title' => '[UJI-FILE] Tugas', 'due_at' => '2030-01-01 00:00:00', 'max_score' => 100, 'is_published' => 1,
        ]);
        DB::table('assignment_submissions')->insert([
            'assignment_id' => $this->assignmentId, 'student_id' => $this->studentOwnerId,
            'stored_file_name' => $this->fileName, 'original_file_name' => 'uji.pdf', 'submitted_at' => now(),
        ]);

        $superId = $this->superId;
        $adminSchoolId = $this->adminSchoolId;
        $mock = Mockery::mock(PermissionService::class);
        $mock->shouldReceive('isSuperAdmin')->andReturnUsing(fn (User $u) => (int) $u->id === $superId);
        $mock->shouldReceive('isAdminSekolah')->andReturnUsing(fn (User $u) => (int) $u->id === $adminSchoolId);
        $mock->shouldReceive('isRegistered')->andReturn(false);
        $mock->shouldReceive('isSuperOnly')->andReturn(false);
        $mock->shouldReceive('allows')->andReturn(false);
        $this->app->instance(PermissionService::class, $mock);
    }

    protected function tearDown(): void
    {
        Storage::disk('uploads')->delete($this->fileName);
        Storage::disk('local')->delete($this->signedFileName);
        Mockery::close();
        parent::tearDown();
    }

    private function user(int $id): User
    {
        return User::findOrFail($id);
    }

    public function test_pengguna_tanpa_login_ditolak(): void
    {
        $this->get('/files/'.$this->fileName)->assertRedirect('/login');
    }

    public function test_super_admin_dan_admin_sekolah_dapat_mengakses_file(): void
    {
        $this->actingAs($this->user($this->superId))->get('/files/'.$this->fileName)->assertOk();
        $this->actingAs($this->user($this->adminSchoolId))->get('/files/'.$this->fileName)->assertOk();
    }

    public function test_guru_pemilik_dapat_mengakses_dan_guru_lain_ditolak(): void
    {
        $this->actingAs($this->user($this->teacherOwnerId))->get('/files/'.$this->fileName)->assertOk();
        $this->actingAs($this->user($this->teacherOtherId))->get('/files/'.$this->fileName)->assertStatus(403);
    }

    public function test_siswa_pemilik_dapat_mengakses_dan_siswa_lain_ditolak(): void
    {
        $this->actingAs($this->user($this->studentOwnerId))->get('/files/'.$this->fileName)->assertOk();
        $this->actingAs($this->user($this->studentOtherId))->get('/files/'.$this->fileName)->assertStatus(403);
    }

    public function test_url_langsung_tidak_dapat_melewati_otorisasi(): void
    {
        // Request langsung ke URL file, bukan lewat tautan UI.
        $this->actingAs($this->user($this->studentOtherId))->get('/files/'.$this->fileName)->assertStatus(403);
        $this->actingAs($this->user($this->teacherOtherId))->get('/files/'.$this->fileName)->assertStatus(403);
    }

    public function test_file_tidak_ditemukan_memberi_404(): void
    {
        $this->actingAs($this->user($this->superId))->get('/files/tidak-ada.pdf')->assertStatus(404);

        DB::table('assignment_submissions')->insert([
            'assignment_id' => $this->assignmentId, 'student_id' => $this->studentOtherId,
            'stored_file_name' => 'tidak-ada-di-disk.pdf', 'submitted_at' => now(),
        ]);
        $this->actingAs($this->user($this->studentOtherId))->get('/files/tidak-ada-di-disk.pdf')->assertStatus(404);
    }

    public function test_konflik_nama_file_tidak_memberi_akses_salah(): void
    {
        // Nama file sama dirujuk dua pemilik berbeda: harus ditolak, bukan menebak salah satu.
        DB::table('assignment_submissions')->insert([
            'assignment_id' => $this->assignmentId, 'student_id' => $this->studentOtherId,
            'stored_file_name' => $this->fileName, 'submitted_at' => now(),
        ]);
        $this->actingAs($this->user($this->studentOwnerId))->get('/files/'.$this->fileName)->assertStatus(403);
        $this->actingAs($this->user($this->superId))->get('/files/'.$this->fileName)->assertStatus(403);
    }

    public function test_signed_url_storage_tetap_berjalan(): void
    {
        Storage::disk('local')->put($this->signedFileName, 'isi uji signed url');
        // Route storage memakai signed URL relatif (perilaku bawaan ServeFile Laravel).
        $signed = URL::temporarySignedRoute('storage.local', now()->addMinutes(5), ['path' => $this->signedFileName], false);
        $this->get($signed)->assertOk();
        $this->get('/storage/'.$this->signedFileName)->assertStatus(403);
    }
}
