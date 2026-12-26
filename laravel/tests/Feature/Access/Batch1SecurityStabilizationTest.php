<?php

namespace Tests\Feature\Access;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Batch1SecurityStabilizationTest extends TestCase
{
    use DatabaseTransactions;

    private function seedCoreAuth(): void
    {
        $now = now();
        $perms = [
            ['admin.access', 'admin', 0],
            ['teacher.access', 'teacher', 0],
            ['student.access', 'student', 0],
            ['users.view', 'users', 0],
            ['users.create', 'users', 0],
            ['users.update', 'users', 0],
            ['users.reset_password', 'users', 0],
            ['classes.view', 'classes', 0],
            ['classes.create', 'classes', 0],
            ['classes.update', 'classes', 0],
            ['assignments.submit', 'assignments', 0],
            ['report_cards.view', 'report_cards', 0],
            ['system.roles.manage', 'system', 1],
            ['system.schools.manage', 'system', 1],
            ['system.professions.manage', 'system', 1],
        ];
        foreach ($perms as [$code, $module, $superOnly]) {
            if (! DB::table('permissions')->where('code', $code)->exists()) {
                DB::table('permissions')->insert([
                    'code' => $code, 'name' => $code, 'module' => $module,
                    'is_super_only' => $superOnly, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }
        $roles = [
            'super_admin' => [100, 1],
            'admin_sekolah' => [90, 0],
            'guru' => [50, 0],
            'siswa' => [10, 0],
            'orang_tua' => [10, 0],
        ];
        foreach ($roles as $code => [$level, $isSuper]) {
            if (! DB::table('roles')->where('code', $code)->exists()) {
                DB::table('roles')->insert([
                    'code' => $code, 'name' => $code, 'level' => $level, 'data_scope' => 'all',
                    'is_system' => 1, 'is_active' => 1, 'is_super' => $isSuper,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }
        foreach (['pegawai', 'siswa', 'orang_tua'] as $at) {
            if (! DB::table('account_types')->where('code', $at)->exists()) {
                DB::table('account_types')->insert([
                    'code' => $at, 'name' => ucfirst($at), 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }
        $siswaPermIds = DB::table('permissions')->whereIn('code', ['student.access', 'assignments.submit'])->pluck('id');
        $siswaRoleId = DB::table('roles')->where('code', 'siswa')->value('id');
        foreach ($siswaPermIds as $pid) {
            DB::table('role_permissions')->updateOrInsert(
                ['role_id' => $siswaRoleId, 'permission_id' => $pid],
                ['created_at' => $now, 'updated_at' => $now]
            );
        }
    }

    private function makeUserWithRole(string $legacyRole, string $roleCode): User
    {
        $this->seedCoreAuth();
        $user = User::create([
            'identifier' => 'B1-'.strtoupper(uniqid()),
            'full_name' => 'Batch1 '.$roleCode,
            'email' => 'b1-'.uniqid().'@example.local',
            'password_hash' => Hash::make('Password!2026'),
            'role' => $legacyRole,
            'is_active' => 1,
            'must_change_password' => 0,
        ]);
        $roleId = DB::table('roles')->where('code', $roleCode)->value('id');
        DB::table('user_roles')->insert([
            'user_id' => $user->id, 'role_id' => $roleId, 'assigned_at' => now(),
        ]);
        return $user;
    }

    private function ensureClassId(): int
    {
        $classId = DB::table('classes')->value('id');
        if ($classId) {
            return (int) $classId;
        }
        $levelId = DB::table('levels')->value('id')
            ?: DB::table('levels')->insertGetId(['code' => 'SD', 'name' => 'SD']);
        $ayId = DB::table('academic_years')->value('id');
        if (! $ayId) {
            $ayCols = collect(DB::getSchemaBuilder()->getColumnListing('academic_years'));
            $ay = ['name' => '2026/2027'];
            if ($ayCols->contains('start_date')) {
                $ay['start_date'] = '2026-07-01';
            }
            if ($ayCols->contains('end_date')) {
                $ay['end_date'] = '2027-06-30';
            }
            if ($ayCols->contains('starts_on')) {
                $ay['starts_on'] = '2026-07-01';
            }
            if ($ayCols->contains('ends_on')) {
                $ay['ends_on'] = '2027-06-30';
            }
            if ($ayCols->contains('is_active')) {
                $ay['is_active'] = 1;
            }
            $ayId = DB::table('academic_years')->insertGetId($ay);
        }
        $cols = collect(DB::getSchemaBuilder()->getColumnListing('classes'));
        $row = ['name' => 'Kelas Uji', 'level_id' => $levelId, 'academic_year_id' => $ayId];
        if ($cols->contains('grade_number')) {
            $row['grade_number'] = 1;
        }
        if ($cols->contains('section')) {
            $row['section'] = 'A';
        }
        return (int) DB::table('classes')->insertGetId($row);
    }

    private function makeProfession(string $code, string $kind, string $prefix): int
    {
        $existing = DB::table('professions')->where('code', $code)->value('id');
        if ($existing) {
            return (int) $existing;
        }
        return (int) DB::table('professions')->insertGetId([
            'code' => $code, 'name' => ucfirst($code), 'is_active' => 1,
            'form_kind' => $kind, 'id_prefix' => $prefix, 'id_digits' => 3,
            'id_next' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function baseUserPayload(int $professionId): array
    {
        return [
            'profession_id' => $professionId,
            'full_name' => 'Pengguna Uji B1',
            'password' => 'Password!2026',
            'gender' => 'L',
            'religion' => 'Islam',
            'citizenship' => 'WNI',
            'address' => 'Jl. Aman No. 1',
            'is_active' => 1,
        ];
    }

    public function test_users_modal_does_not_use_unsafe_inner_html_for_kk_lookup(): void
    {
        $sa = $this->makeUserWithRole('admin', 'super_admin');
        $resp = $this->actingAs($sa)->get('/admin/users')->assertOk();
        $resp->assertDontSee('box.innerHTML', false);
        $resp->assertSee('titleEl.textContent', false);
    }

    public function test_admin_sekolah_cannot_assign_super_or_extra_roles_on_user_create(): void
    {
        $admin = $this->makeUserWithRole('admin', 'admin_sekolah');
        $guruProf = $this->makeProfession('guru', 'pegawai', 'GB1');
        $admProf = $this->makeProfession('administrator_sistem', 'pegawai', 'AB1');

        DB::table('roles')->insert([
            'code' => 'custom_super_b1', 'name' => 'Custom Super', 'level' => 100,
            'data_scope' => 'all', 'is_system' => 0, 'is_active' => 1, 'is_super' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        // Attempt to grant custom is_super role via role_codes
        $this->actingAs($admin)->post('/admin/users', $this->baseUserPayload($guruProf) + [
            'identifier' => 'ESC-B1-001',
            'role_codes' => ['custom_super_b1'],
        ])->assertStatus(403);
        $this->assertDatabaseMissing('users', ['identifier' => 'ESC-B1-001']);

        // Attempt to create administrator_sistem (grants admin_sekolah)
        $this->actingAs($admin)->post('/admin/users', $this->baseUserPayload($admProf) + [
            'identifier' => 'ESC-B1-002',
        ])->assertStatus(403);
        $this->assertDatabaseMissing('users', ['identifier' => 'ESC-B1-002']);
    }

    public function test_super_admin_creates_administrator_sistem_with_admin_legacy_role(): void
    {
        $sa = $this->makeUserWithRole('admin', 'super_admin');
        $admProf = $this->makeProfession('administrator_sistem', 'pegawai', 'ASB');

        $this->actingAs($sa)->post('/admin/users', $this->baseUserPayload($admProf) + [
            'identifier' => 'ASB-B1-001',
        ])->assertRedirect('/admin/users');

        $this->assertDatabaseHas('users', [
            'identifier' => 'ASB-B1-001',
            'role' => 'admin',
        ]);
    }

    public function test_custom_non_pegawai_profession_does_not_default_to_admin(): void
    {
        $sa = $this->makeUserWithRole('admin', 'super_admin');
        $customProf = $this->makeProfession('wali_tamu_b1', 'orang_tua', 'WTB');

        $this->actingAs($sa)->post('/admin/users', $this->baseUserPayload($customProf) + [
            'identifier' => 'WTB-B1-001',
            'no_kk' => '1122334455667788',
            'guardian_relation' => 'ayah',
        ])->assertRedirect('/admin/users');

        $user = DB::table('users')->where('identifier', 'WTB-B1-001')->first();
        $this->assertNotNull($user);
        $this->assertSame('parent', $user->role);

        $member = DB::table('family_members')->where('user_id', $user->id)->first();
        $this->assertNotNull($member);
        $this->assertSame('kepala_keluarga', $member->relation);

        $audit = DB::table('audit_logs')->where('entity_type', 'user')->where('entity_id', $user->id)->latest('id')->first();
        $this->assertNotNull($audit);
        $this->assertStringNotContainsString('1122334455667788', (string) ($audit->meta_json ?? $audit->metadata ?? ''));
    }

    public function test_orang_tua_ibu_maps_to_valid_family_member_enum(): void
    {
        $sa = $this->makeUserWithRole('admin', 'super_admin');
        $ortuProf = $this->makeProfession('orang_tua', 'orang_tua', 'OTB');

        $this->actingAs($sa)->post('/admin/users', $this->baseUserPayload($ortuProf) + [
            'identifier' => 'OTB-B1-001',
            'no_kk' => '8877665544332211',
            'guardian_relation' => 'ibu',
        ])->assertRedirect('/admin/users');

        $user = DB::table('users')->where('identifier', 'OTB-B1-001')->first();
        $this->assertNotNull($user);
        $this->assertSame('parent', $user->role);
        $this->assertDatabaseHas('family_members', [
            'user_id' => $user->id,
            'relation' => 'istri',
        ]);
    }

    public function test_roster_edit_does_not_leak_password_hash_and_blocks_claimed_update(): void
    {
        $sa = $this->makeUserWithRole('admin', 'super_admin');
        $classId = $this->ensureClassId();

        $unclaimedId = DB::table('student_registry')->insertGetId([
            'student_number' => 'NIS-B1-001',
            'full_name' => 'Calon Siswa B1',
            'class_id' => $classId,
            'email' => 'calon-b1@example.local',
            'is_claimed' => 0,
            'created_by' => $sa->id,
        ]);
        $claimedId = DB::table('student_registry')->insertGetId([
            'student_number' => 'NIS-B1-002',
            'full_name' => 'Sudah Aktif B1',
            'class_id' => $classId,
            'email' => 'aktif-b1@example.local',
            'is_claimed' => 1,
            'created_by' => $sa->id,
        ]);

        $resp = $this->actingAs($sa)->get("/admin/roster/{$unclaimedId}/edit")->assertOk();
        $rosterObj = $resp->viewData('roster');
        $this->assertSame($unclaimedId, (int) $rosterObj->id);
        $this->assertSame('Calon Siswa B1', $rosterObj->full_name);
        $this->assertFalse(property_exists($rosterObj, 'password_hash'));
        $resp->assertDontSee('{{ $roster->full_name }}', false);

        // Named route POST update works on unclaimed row
        $this->actingAs($sa)->post(route('admin.roster.update', $unclaimedId), [
            'student_number' => 'NIS-B1-001',
            'full_name' => 'Calon Siswa Diubah',
            'class_id' => $classId,
            'email' => 'CALON-B1@EXAMPLE.LOCAL',
        ])->assertRedirect('/admin/roster');
        $this->assertDatabaseHas('student_registry', [
            'id' => $unclaimedId,
            'full_name' => 'Calon Siswa Diubah',
            'email' => 'calon-b1@example.local',
        ]);

        // Claimed row update is blocked
        $this->actingAs($sa)->post(route('admin.roster.update', $claimedId), [
            'student_number' => 'NIS-B1-002',
            'full_name' => 'Diubah Ilegal',
            'class_id' => $classId,
            'email' => 'ilegal@example.local',
        ])->assertRedirect('/admin/roster')->assertSessionHas('flash.type', 'warning');
        $this->assertDatabaseHas('student_registry', [
            'id' => $claimedId,
            'full_name' => 'Sudah Aktif B1',
        ]);
    }

    public function test_student_upload_ignores_client_php_extension_for_pdf(): void
    {
        Storage::fake('uploads');
        $classId = $this->ensureClassId();
        $teacher = $this->makeUserWithRole('teacher', 'guru');
        $student = $this->makeUserWithRole('student', 'siswa');
        DB::table('users')->where('id', $student->id)->update(['class_id' => $classId]);
        $student->class_id = $classId;

        $subjectId = DB::table('subjects')->value('id')
            ?: DB::table('subjects')->insertGetId(['code' => 'SBJ-B1', 'name' => 'Matematika Uji']);
        $assignmentId = DB::table('assignments')->insertGetId([
            'class_id' => $classId,
            'subject_id' => $subjectId,
            'teacher_id' => $teacher->id,
            'title' => 'Tugas Upload Uji',
            'due_at' => now()->addDay(),
            'max_score' => 100,
            'is_published' => 1,
        ]);

        $pdfBytes = "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n";
        $tmpPath = tempnam(sys_get_temp_dir(), 'sc_pdf_');
        file_put_contents($tmpPath, $pdfBytes);
        try {
            $upload = new UploadedFile($tmpPath, 'shell.php', 'application/pdf', null, true);

            $resp = $this->actingAs($student)->post("/student/assignments/{$assignmentId}/submit", [
                'answer_text' => 'Jawaban uji',
                'attachment' => $upload,
            ]);
            $resp->assertRedirect('/student/assignments');
            $flash = session('flash');
            $this->assertSame('success', $flash['type'] ?? null, 'Flash: '.json_encode($flash));

            $stored = (string) DB::table('assignment_submissions')
                ->where('assignment_id', $assignmentId)
                ->where('student_id', $student->id)
                ->value('stored_file_name');

            $this->assertStringEndsWith('.pdf', $stored);
            $this->assertStringNotContainsString('.php', $stored);
            Storage::disk('uploads')->assertExists($stored);
        } finally {
            @unlink($tmpPath);
        }
    }

    public function test_legacy_duplicate_controllers_do_not_corrupt_users(): void
    {
        $sa = $this->makeUserWithRole('admin', 'super_admin');
        $userCountBefore = DB::table('users')->count();

        // Route legacy /admin/data-kelas & /admin/data-user sengaja dihapus (Fase 0/1, kanonik: /admin/classes & /admin/users).
        $this->actingAs($sa)->post('/admin/data-kelas', [
            'nama' => 'Kelas Palsu',
        ])->assertStatus(404);
        $this->actingAs($sa)->put("/admin/data-kelas/{$sa->id}", [
            'nama' => 'Hijack SA',
        ])->assertStatus(404);
        $this->actingAs($sa)->post('/admin/data-user', [
            'nama' => 'User Palsu',
            'nip_nis_nik_kk' => '123456',
        ])->assertStatus(404);

        $this->assertSame($userCountBefore, DB::table('users')->count());
        $this->assertSame('admin', DB::table('users')->where('id', $sa->id)->value('role'));
        $this->assertNotSame('Hijack SA', DB::table('users')->where('id', $sa->id)->value('full_name'));
    }

    public function test_admin_sekolah_is_blocked_from_system_admin_routes(): void
    {
        $admin = $this->makeUserWithRole('admin', 'admin_sekolah');
        $this->actingAs($admin)->get('/admin/sekolah')->assertStatus(403);
        $this->actingAs($admin)->get('/admin/roles')->assertStatus(403);
        $this->actingAs($admin)->get('/admin/group')->assertStatus(403);
        $this->actingAs($admin)->get('/admin/menu')->assertStatus(403);
    }
}
