<?php

namespace Tests\Feature\Organization;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Models\Class as ClassModel;
use App\Models\Organization\Election;
use App\Models\Organization\OrganizationMembership;
use App\Support\OrgService;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class OrganizationFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Create test users using factory
        $this->admin = User::factory()->role('admin')->create();
        $this->teacher = User::factory()->role('teacher')->create();
        $this->bendahara = User::factory()->role('bendahara')->create();
        $this->siswa = User::factory()->role('student')->create();
        // Create a class for testing
        $this->classRoom = ClassModel::factory()->create(['name' => 'X IPA', 'year_name' => '2023/2024']);
        // Assign roles
        $this->teacher->classRoom()->attach($this->classRoom->id, ['role_type' => 'guru', 'status' => 'active']);
        $this->bendahara->classRoom()->attach($this->classRoom->id, ['role_type' => 'bendahara', 'status' => 'active']);
        $this->siswa->classRoom()->attach($this->classRoom->id, ['role_type' => 'siswa', 'status' => 'active']);
    }

    /** Tes: Admin dapat melihat daftar organisasi */
    public function test_admin_can_view_organization_index()
    {
        $this->actingAs($this->admin)
            ->get('/admin/organization')
            ->assertStatus(200)
            ->assertSee('Organisasi Kelas');
    }

    public function test_admin_can_create_school_organization_with_supporting_document()
    {
        Storage::fake('local');

        $this->actingAs($this->admin)
            ->post('/admin/school-organizations', [
                'name' => 'Klub Literasi',
                'organization_type' => 'Organisasi sekolah',
                'organization_field' => 'Literasi',
                'description' => 'Kegiatan membaca dan menulis.',
                'founded_on' => '2025-01-15',
                'activity_location' => 'Perpustakaan sekolah',
                'responsible_person' => 'Ayu Pratama',
                'responsible_phone' => '081234567890',
                'contact_email' => 'literasi@example.test',
                'estimated_members' => 24,
                'documents' => [UploadedFile::fake()->createWithContent('pedoman.txt', 'Panduan organisasi')],
            ])
            ->assertRedirect()
            ->assertSessionHas('flash.type', 'success');

        $organization = DB::table('school_organizations')->where('name', 'Klub Literasi')->first();
        $document = DB::table('school_organization_documents')->where('organization_id', $organization->id)->first();

        $this->assertSame('Ayu Pratama', $organization->responsible_person);
        $this->assertSame(24, (int) $organization->estimated_members);
        Storage::disk('local')->assertExists($document->storage_path);

        $this->actingAs($this->admin)
            ->get("/admin/school-organizations/{$organization->id}/documents/{$document->id}")
            ->assertDownload('pedoman.txt');
    }

    public function test_school_organization_requires_type_and_responsible_contact()
    {
        $this->actingAs($this->admin)
            ->post('/admin/school-organizations', ['name' => 'Klub Debat'])
            ->assertSessionHasErrors(['organization_type', 'responsible_person', 'responsible_phone']);
    }

    public function test_school_organization_creation_form_is_collapsed_by_default()
    {
        $this->actingAs($this->admin)
            ->get('/admin/school-organizations')
            ->assertOk()
            ->assertSee('<details class="organization-create-disclosure"', false)
            ->assertDontSee('<details class="organization-create-disclosure" open', false);
    }

    /** Tes: Teacher dapat melihat daftar organisasi */
    public function test_teacher_can_view_organization_index()
    {
        DB::table('classes')->where('id', $this->classRoom->id)
            ->update(['homeroom_teacher_id' => $this->teacher->id]);

        $this->actingAs($this->teacher)
            ->get('/teacher/organization')
            ->assertStatus(200)
            ->assertSee('Organisasi Kelas')
            ->assertSee('X IPA');
    }

    public function test_teacher_can_invite_a_collaborator_who_must_accept_for_class_access()
    {
        DB::table('classes')->where('id', $this->classRoom->id)
            ->update(['homeroom_teacher_id' => $this->teacher->id]);
        $collaborator = User::factory()->role('teacher')->create();

        $this->actingAs($this->teacher)
            ->post("/teacher/organization/classes/{$this->classRoom->id}/collaborators", ['teacher_id' => $collaborator->id])
            ->assertRedirect();
        $invitationId = DB::table('class_teacher_access')
            ->where('class_id', $this->classRoom->id)
            ->where('teacher_id', $collaborator->id)
            ->value('id');

        $this->assertFalse(OrgService::isHomeroom((int) $collaborator->id, (int) $this->classRoom->id));
        $this->actingAs($collaborator)
            ->post("/teacher/organization/invitations/{$invitationId}", ['decision' => 'accept'])
            ->assertRedirect('/teacher/organization');
        $this->assertTrue(OrgService::isHomeroom((int) $collaborator->id, (int) $this->classRoom->id));
    }

    public function test_position_name_override_is_limited_to_one_class()
    {
        DB::table('classes')->where('id', $this->classRoom->id)
            ->update(['homeroom_teacher_id' => $this->teacher->id]);
        $position = DB::table('org_positions')->where('code', 'seksi_kebersihan')->first();

        $this->actingAs($this->teacher)
            ->post("/teacher/organization/classes/{$this->classRoom->id}/positions/{$position->id}", [
                'name' => 'Tim Kebersihan',
                'is_active' => 1,
            ])
            ->assertRedirect();

        $this->assertSame(
            'Tim Kebersihan',
            DB::table('org_class_positions')
                ->where('class_id', $this->classRoom->id)
                ->where('position_id', $position->id)
                ->value('name_override')
        );
        $this->assertSame('Seksi Kebersihan', DB::table('org_positions')->where('id', $position->id)->value('name'));
    }

    public function test_student_enrollment_requires_admin_approval()
    {
        $organizationId = DB::table('school_organizations')->insertGetId([
            'tenant_id' => 1,
            'name' => 'Klub Sains',
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($this->siswa)
            ->post('/student/organization/enrollments', ['organization_id' => $organizationId])
            ->assertRedirect();
        $membership = DB::table('school_organization_memberships')
            ->where('organization_id', $organizationId)
            ->where('student_id', $this->siswa->id)
            ->first();
        $this->assertSame('pending', $membership->status);

        $this->actingAs($this->admin)
            ->post("/admin/school-organizations/enrollments/{$membership->id}", ['decision' => 'approve'])
            ->assertRedirect();
        $this->assertSame('active', DB::table('school_organization_memberships')->where('id', $membership->id)->value('status'));
    }

    public function test_teacher_can_publish_a_weekly_duty_schedule_for_class_students()
    {
        DB::table('classes')->where('id', $this->classRoom->id)
            ->update(['homeroom_teacher_id' => $this->teacher->id]);
        DB::table('users')->where('id', $this->siswa->id)
            ->update(['class_id' => $this->classRoom->id]);

        $this->actingAs($this->teacher)
            ->post('/teacher/duty-schedules', [
                'class_id' => $this->classRoom->id,
                'assignments' => [
                    1 => [$this->siswa->id],
                    2 => [$this->siswa->id],
                    3 => [$this->siswa->id],
                    4 => [$this->siswa->id],
                    5 => [$this->siswa->id],
                ],
            ])
            ->assertRedirect();

        $schedule = DB::table('class_duty_schedules')
            ->where('class_id', $this->classRoom->id)
            ->where('status', 'published')
            ->first();
        $this->assertNotNull($schedule);
        $this->assertDatabaseHas('class_duty_assignments', [
            'schedule_id' => $schedule->id,
            'day_of_week' => 1,
            'student_id' => $this->siswa->id,
        ]);
    }

    public function test_secretary_duty_schedule_requires_teacher_approval()
    {
        DB::table('classes')->where('id', $this->classRoom->id)
            ->update(['homeroom_teacher_id' => $this->teacher->id]);
        DB::table('users')->where('id', $this->siswa->id)
            ->update(['class_id' => $this->classRoom->id]);
        $secretaryPositionId = DB::table('org_positions')->where('code', 'sekretaris')->value('id');
        DB::table('org_memberships')->insert([
            'tenant_id' => 1,
            'class_id' => $this->classRoom->id,
            'position_id' => $secretaryPositionId,
            'student_id' => $this->siswa->id,
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($this->siswa)
            ->post('/student/duty-schedule', [
                'assignments' => [
                    1 => [$this->siswa->id],
                    2 => [$this->siswa->id],
                    3 => [$this->siswa->id],
                    4 => [$this->siswa->id],
                    5 => [$this->siswa->id],
                ],
            ])
            ->assertRedirect();
        $schedule = DB::table('class_duty_schedules')->where('class_id', $this->classRoom->id)->first();
        $this->assertSame('pending', $schedule->status);

        $this->actingAs($this->teacher)
            ->post("/teacher/duty-schedules/{$schedule->id}/approve")
            ->assertRedirect();
        $this->assertSame('published', DB::table('class_duty_schedules')->where('id', $schedule->id)->value('status'));
    }

    /** Tes: Student dapat melihat halaman organisasi */
    public function test_student_can_view_organization_index()
    {
        $this->actingAs($this->siswa)
            ->get('/student/organization')
            ->assertStatus(200);
    }

    /** Tes: Student dapat submit pencalonan dengan consent */
    public function test_student_can_submit_nomination_with_consent()
    {
        // Create election first
        $election = \App\Models\Organization\Election::factory()->create([
            'class_id' => $this->classRoom->id,
            'title' => 'Pemilihan Ketua Kelas',
            'status' => 'scheduled',
            'nomination_start' => now(),
            'nomination_end' => now()->addDay(),
        ]);

        $this->actingAs($this->siswa)
            ->post("/student/organization/nominations", [
                'election_id' => $election->id,
                'position_id' => 1,
                'consent' => true,
                'reason' => 'Membangun kelas yang lebih baik',
            ])
            ->assertRedirect()
            ->assertSessionHas('flash.type', 'success');
    }

    /** Tes: Student gagal submit pencalonan tanpa consent */
    public function test_student_cannot_submit_nomination_without_consent()
    {
        // Create election first
        $election = \App\Models\Organization\Election::factory()->create([
            'class_id' => $this->classRoom->id,
            'title' => 'Pemilihan Ketua Kelas',
            'status' => 'scheduled',
            'nomination_start' => now(),
            'nomination_end' => now()->addDay(),
        ]);

        $this->actingAs($this->siswa)
            ->post("/student/organization/nominations", [
                'election_id' => $election->id,
                'position_id' => 1,
                'consent' => false,
            ])
            ->assertStatus(302)
            ->assertSessionHas('flash.type', 'danger');
    }

    /** Tes: Student voting rahasia */
    public function test_student_can_vote_secret_ballot()
    {
        // Create election first
        $election = \App\Models\Organization\Election::factory()->create([
            'class_id' => $this->classRoom->id,
            'title' => 'Pemilihan Ketua Kelas',
            'status' => 'active',
            'voting_start' => now(),
            'voting_end' => now()->addHour(),
        ]);

        // Create nomination first
        $nomination = \App\Models\Organization\OrganizationNomination::factory()->create([
            'election_id' => $election->id,
            'position_id' => 1,
            'student_id' => $this->siswa->id,
            'approval_status' => 'approved',
        ]);

        $this->actingAs($this->siswa)
            ->post("/student/organization/elections/{$election->id}/vote", [
                'position_id' => 1,
                'candidate_nomination_id' => $nomination->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('flash.type', 'success');
    }

    /** Tes: Admin dapat membuat pemilihan */
    public function test_admin_can_create_election()
    {
        $this->actingAs($this->admin)
            ->post('/admin/organization/elections', [
                'class_id' => $this->classRoom->id,
                'title' => 'Pemilihan Ketua Kelas',
                'nomination_start' => now(),
                'nomination_end' => now()->addDay(),
            ])
            ->assertRedirect()
            ->assertSessionHas('flash.type', 'success');
    }

    /** Tes: Admin dapat pengesahan pemilihan (top) */
    public function test_admin_can_approve_election_top()
    {
        // Create election first
        $election = \App\Models\Organization\Election::factory()->create([
            'class_id' => $this->classRoom->id,
            'title' => 'Pemilihan Ketua Kelas',
            'status' => 'closed',
        ]);

        // Create nomination first
        $nomination = \App\Models\Organization\OrganizationNomination::factory()->create([
            'election_id' => $election->id,
            'position_id' => 1,
            'student_id' => $this->siswa->id,
            'approval_status' => 'approved',
        ]);

        $this->actingAs($this->admin)
            ->post("/admin/organization/elections/{$election->id}/approve", [
                'position_id' => 1,
                'decision' => 'top',
            ])
            ->assertRedirect()
            ->assertSessionHas('flash.type', 'success');
    }

    /** Tes: Admin dapat pengesahan pemilihan (override) */
    public function test_admin_can_approve_election_override()
    {
        // Create election first
        $election = \App\Models\Organization\Election::factory()->create([
            'class_id' => $this->classRoom->id,
            'title' => 'Pemilihan Ketua Kelas',
            'status' => 'closed',
        ]);

        // Create nomination first
        $nomination = \App\Models\Organization\OrganizationNomination::factory()->create([
            'election_id' => $election->id,
            'position_id' => 1,
            'student_id' => $this->siswa->id,
            'approval_status' => 'approved',
        ]);

        $this->actingAs($this->admin)
            ->post("/admin/organization/elections/{$election->id}/approve", [
                'position_id' => 1,
                'decision' => 'override',
                'override_student_id' => $this->siswa->id,
                'override_reason' => 'Alasan override wajib',
            ])
            ->assertRedirect()
            ->assertSessionHas('flash.type', 'success');
    }

    /** Tes: Laporan organisasi per kelas */
    public function test_admin_can_view_organization_report()
    {
        $this->actingAs($this->admin)
            ->get('/admin/organization/report/' . $this->classRoom->id)
            ->assertStatus(200);
    }

    /** Tes: Sekretaris assign/revoke */
    public function test_bendahara_can_assign_sekretaris()
    {
        // Create election first
        $election = \App\Models\Organization\Election::factory()->create([
            'class_id' => $this->classRoom->id,
            'title' => 'Pemilihan Sekretaris',
            'status' => 'closed',
        ]);

        // Create nomination first
        $nomination = \App\Models\Organization\OrganizationNomination::factory()->create([
            'election_id' => $election->id,
            'position_id' => 2, // posisi sekretaris
            'student_id' => $this->siswa->id,
            'approval_status' => 'approved',
        ]);

        $this->actingAs($this->bendahara)
            ->post("/organization/sekretaris/{$this->classRoom->id}/assign", [
                'student_user_id' => $this->siswa->id,
                'reason' => 'Terpilih sebagai sekretaris',
            ])
            ->assertRedirect()
            ->assertSessionHas('flash.type', 'success');
    }

    /** Tes: Kas digital - store expenditure */
    public function test_bendahara_can_store_expenditure()
    {
        $this->actingAs($this->bendahara)
            ->post('/cash/expenditures', [
                'title' => 'Buku pelajaran',
                'description' => 'Buku matematika kelas 1',
                'amount' => 50000,
                'expenditure_date' => now(),
                'student_id' => null,
                'teacher_id' => null,
            ])
            ->assertRedirect()
            ->assertSessionHas('flash.type', 'success');
    }

    /** Tes: Kas digital - approve expenditure */
    public function test_bendahara_can_approve_expenditure()
    {
        $expenditureId = \App\Models\CashExpenditure::factory()->create()->id;

        $this->actingAs($this->bendahara)
            ->post("/cash/expenditures/{$expenditureId}/approve")
            ->assertRedirect()
            ->assertSessionHas('flash.type', 'success');
    }

    /** Tes: Integritas data - sinkron org_memberships + class_student_roles */
    public function test_organization_appoint_synchronizes_memberships()
    {
        // Create election first
        $election = \App\Models\Organization\Election::factory()->create([
            'class_id' => $this->classRoom->id,
            'title' => 'Test Election',
            'status' => 'closed',
        ]);

        // Create nomination first
        $nomination = \App\Models\Organization\OrganizationNomination::factory()->create([
            'election_id' => $election->id,
            'position_id' => 1,
            'student_id' => $this->siswa->id,
            'approval_status' => 'approved',
        ]);

        // Approve should sync org_memberships and class_student_roles
        $this->actingAs($this->admin)
            ->post("/admin/organization/elections/{$election->id}/approve", [
                'position_id' => 1,
                'decision' => 'top',
                'override_student_id' => null,
                'override_reason' => null,
            ])
            ->assertRedirect();

        // Verify memberships were created
        $this->assertGreaterThan(0, OrganizationMembership::count());
    }

    public function test_membership_from_ended_period_is_not_current_or_blocking_a_new_appointment()
    {
        DB::table('users')->where('id', $this->siswa->id)
            ->update(['class_id' => $this->classRoom->id]);
        $positionId = DB::table('org_positions')->where('code', 'ketua_kelas')->value('id');
        $endedPeriodId = DB::table('org_periods')->insertGetId([
            'tenant_id' => 1,
            'class_id' => $this->classRoom->id,
            'name' => 'Periode lama',
            'status' => 'ended',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $oldMembershipId = DB::table('org_memberships')->insertGetId([
            'tenant_id' => 1,
            'period_id' => $endedPeriodId,
            'class_id' => $this->classRoom->id,
            'position_id' => $positionId,
            'student_id' => $this->siswa->id,
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertFalse(
            OrgService::currentMemberships($this->classRoom->id)
                ->where('m.id', $oldMembershipId)
                ->exists()
        );
        DB::table('classes')->where('id', $this->classRoom->id)
            ->update(['homeroom_teacher_id' => $this->teacher->id]);
        $this->actingAs($this->teacher)
            ->get('/teacher/organization?class_id=' . $this->classRoom->id)
            ->assertOk()
            ->assertViewHas('members', function ($members) use ($oldMembershipId) {
                return $members->doesntContain(fn ($member) => (int) $member->id === $oldMembershipId);
            });

        $newMembershipId = OrgService::assignPosition(
            $this->classRoom->id,
            (int) $positionId,
            (int) $this->siswa->id,
            (int) $this->teacher->id
        );

        $this->assertNotSame($oldMembershipId, $newMembershipId);
        $this->assertSame('ended', DB::table('org_memberships')->where('id', $oldMembershipId)->value('status'));
        $this->assertSame('active', DB::table('org_memberships')->where('id', $newMembershipId)->value('status'));
    }

    public function test_temporary_substitute_expires_and_restores_original_membership()
    {
        DB::table('users')->where('id', $this->siswa->id)
            ->update(['class_id' => $this->classRoom->id]);
        $substitute = User::factory()->role('student')->create(['class_id' => $this->classRoom->id]);
        $positionId = (int) DB::table('org_positions')->where('code', 'sekretaris')->value('id');
        $originalMembershipId = OrgService::assignPosition(
            $this->classRoom->id,
            $positionId,
            (int) $this->siswa->id,
            (int) $this->teacher->id
        );
        DB::table('classes')->where('id', $this->classRoom->id)
            ->update(['homeroom_teacher_id' => $this->teacher->id]);
        $this->actingAs($this->teacher)
            ->post("/teacher/organization/classes/{$this->classRoom->id}/positions/{$positionId}/substitute", [
                'original_membership_id' => $originalMembershipId,
                'substitute_student_id' => $substitute->id,
                'duration_type' => 'day',
                'duration_value' => 1,
            ])
            ->assertRedirect()
            ->assertSessionHas('flash.type', 'success');
        $substitutionId = (int) DB::table('org_membership_substitutions')
            ->where('original_membership_id', $originalMembershipId)
            ->value('id');

        $this->assertSame(
            (int) $substitute->id,
            (int) OrgService::currentMemberships($this->classRoom->id)->where('m.position_id', $positionId)->value('m.student_id')
        );
        $this->assertSame('suspended', DB::table('org_memberships')->where('id', $originalMembershipId)->value('status'));
        $this->assertDatabaseHas('org_membership_substitutions', [
            'id' => $substitutionId,
            'status' => 'active',
        ]);
        $this->actingAs($this->teacher)
            ->get('/teacher/organization?class_id=' . $this->classRoom->id)
            ->assertOk()
            ->assertSee('Pengganti sementara hingga');
        $this->assertDatabaseHas('class_student_roles', [
            'class_id' => $this->classRoom->id,
            'student_user_id' => $substitute->id,
            'role_type' => 'sekretaris',
            'status' => 'active',
        ]);

        $this->travel(2)->days();
        $currentMembership = OrgService::currentMemberships($this->classRoom->id)
            ->where('m.position_id', $positionId)
            ->first();

        $this->assertSame($originalMembershipId, (int) $currentMembership->id);
        $this->assertSame('active', DB::table('org_memberships')->where('id', $originalMembershipId)->value('status'));
        $this->assertSame('ended', DB::table('org_memberships')->where('student_id', $substitute->id)->where('position_id', $positionId)->value('status'));
        $this->assertDatabaseHas('org_membership_substitutions', [
            'id' => $substitutionId,
            'status' => 'completed',
        ]);
        $this->assertDatabaseHas('class_student_roles', [
            'class_id' => $this->classRoom->id,
            'student_user_id' => $this->siswa->id,
            'role_type' => 'sekretaris',
            'status' => 'active',
        ]);
        $this->assertDatabaseHas('class_student_roles', [
            'class_id' => $this->classRoom->id,
            'student_user_id' => $substitute->id,
            'role_type' => 'sekretaris',
            'status' => 'ended',
        ]);
    }

    public function test_substitute_must_be_an_active_student_in_the_same_class()
    {
        DB::table('users')->where('id', $this->siswa->id)
            ->update(['class_id' => $this->classRoom->id]);
        $positionId = (int) DB::table('org_positions')->where('code', 'sekretaris')->value('id');
        $originalMembershipId = OrgService::assignPosition(
            $this->classRoom->id,
            $positionId,
            (int) $this->siswa->id,
            (int) $this->teacher->id
        );
        $outsideStudent = User::factory()->role('student')->create();

        try {
            OrgService::substitutePosition(
                $this->classRoom->id,
                $positionId,
                $originalMembershipId,
                (int) $outsideStudent->id,
                'day',
                1,
                (int) $this->teacher->id
            );
            $this->fail('An out-of-class student must not be assigned as a substitute.');
        } catch (\App\Support\OrgException $exception) {
            $this->assertSame('Siswa pengganti harus siswa aktif lain di kelas ini.', $exception->getMessage());
        }

        $this->assertSame('active', DB::table('org_memberships')->where('id', $originalMembershipId)->value('status'));
        $this->assertDatabaseMissing('org_membership_substitutions', [
            'original_membership_id' => $originalMembershipId,
        ]);
    }

    public function test_teacher_can_select_multiple_homeroom_classes_on_the_organization_page()
    {
        $secondClass = ClassModel::factory()->create(['name' => 'IX IPA']);
        DB::table('classes')->whereIn('id', [$this->classRoom->id, $secondClass->id])
            ->update(['homeroom_teacher_id' => $this->teacher->id]);

        $this->actingAs($this->teacher)
            ->get('/teacher/organization?class_ids[]=' . $this->classRoom->id . '&class_ids[]=' . $secondClass->id)
            ->assertOk()
            ->assertViewHas('classPanels', function ($panels) use ($secondClass) {
                return count($panels) === 2
                    && collect($panels)->pluck('class.id')->contains((int) $secondClass->id);
            })
            ->assertViewHas('selectedClassIds', function ($ids) use ($secondClass) {
                return in_array((int) $secondClass->id, $ids, true);
            });
    }

    public function test_teacher_cannot_select_an_unassigned_class_on_organization_page()
    {
        $otherClass = ClassModel::factory()->create(['name' => 'XI IPA']);
        DB::table('classes')->where('id', $otherClass->id)
            ->update(['homeroom_teacher_id' => $this->admin->id]);

        $this->actingAs($this->teacher)
            ->get('/teacher/organization?class_ids[]=' . $otherClass->id)
            ->assertForbidden();
    }

    public function test_position_toggle_only_changes_the_selected_class()
    {
        $secondClass = ClassModel::factory()->create(['name' => 'IX IPA']);
        DB::table('classes')->whereIn('id', [$this->classRoom->id, $secondClass->id])
            ->update(['homeroom_teacher_id' => $this->teacher->id]);
        DB::table('users')->where('id', $this->siswa->id)
            ->update(['class_id' => $this->classRoom->id]);
        $positionId = (int) DB::table('org_positions')->where('code', 'ketua_kelas')->value('id');
        OrgService::assignPosition(
            $this->classRoom->id,
            $positionId,
            (int) $this->siswa->id,
            (int) $this->teacher->id
        );

        $this->actingAs($this->teacher)
            ->post("/teacher/organization/classes/{$this->classRoom->id}/positions/{$positionId}", [
                'name' => 'Ketua Kelas',
                'is_active' => 0,
            ])
            ->assertRedirect();

        $this->assertFalse(OrgService::positionActiveForClass($this->classRoom->id, $positionId));
        $this->assertTrue(OrgService::positionActiveForClass($secondClass->id, $positionId));
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->siswa->id,
            'title' => 'Jabatan kelas dinonaktifkan',
        ]);
    }

    public function test_temporary_suspension_restores_class_role_without_disabling_student_account()
    {
        DB::table('users')->where('id', $this->siswa->id)
            ->update(['class_id' => $this->classRoom->id]);
        DB::table('classes')->where('id', $this->classRoom->id)
            ->update(['homeroom_teacher_id' => $this->teacher->id]);
        $positionId = (int) DB::table('org_positions')->where('code', 'sekretaris')->value('id');
        $membershipId = OrgService::assignPosition(
            $this->classRoom->id,
            $positionId,
            (int) $this->siswa->id,
            (int) $this->teacher->id
        );

        $this->actingAs($this->teacher)
            ->post("/teacher/organization/classes/{$this->classRoom->id}/positions/{$positionId}/substitute", [
                'original_membership_id' => $membershipId,
                'substitute_student_id' => '',
                'duration_type' => 'day',
                'duration_value' => 1,
            ])
            ->assertRedirect()
            ->assertSessionHas('flash.type', 'success');

        $this->assertSame('suspended', DB::table('org_memberships')->where('id', $membershipId)->value('status'));
        $this->assertSame('suspended', DB::table('class_student_roles')
            ->where('class_id', $this->classRoom->id)
            ->where('student_user_id', $this->siswa->id)
            ->where('role_type', 'sekretaris')
            ->value('status'));
        $this->assertSame(1, (int) DB::table('users')->where('id', $this->siswa->id)->value('is_active'));
        \App\Support\Notify::send(
            (int) $this->siswa->id,
            'Notifikasi selama penonaktifan',
            'Aksi yang perlu ditinjau.',
            '/student/organization',
            'role_assignment',
            ['class_id' => $this->classRoom->id]
        );

        $this->travel(2)->days();
        $this->assertSame(1, OrgService::expireDueSuspensions());
        $this->assertSame('active', DB::table('org_memberships')->where('id', $membershipId)->value('status'));
        $this->assertSame('active', DB::table('class_student_roles')
            ->where('class_id', $this->classRoom->id)
            ->where('student_user_id', $this->siswa->id)
            ->where('role_type', 'sekretaris')
            ->value('status'));
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->siswa->id,
            'title' => 'Jabatan aktif kembali',
        ]);
        $this->assertStringContainsString(
            'Notifikasi selama penonaktifan',
            (string) DB::table('notifications')
                ->where('user_id', $this->siswa->id)
                ->where('title', 'Jabatan aktif kembali')
                ->value('body')
        );
    }

    public function test_teacher_can_replace_class_position_holder_and_preserve_membership_history()
    {
        DB::table('users')->where('id', $this->siswa->id)
            ->update(['class_id' => $this->classRoom->id]);
        DB::table('classes')->where('id', $this->classRoom->id)
            ->update(['homeroom_teacher_id' => $this->teacher->id]);
        $replacement = User::factory()->role('student')->create(['class_id' => $this->classRoom->id]);
        $positionId = (int) DB::table('org_positions')->where('code', 'sekretaris')->value('id');
        $oldMembershipId = OrgService::assignPosition(
            $this->classRoom->id,
            $positionId,
            (int) $this->siswa->id,
            (int) $this->teacher->id
        );

        $this->actingAs($this->teacher)
            ->post("/teacher/organization/classes/{$this->classRoom->id}/positions/{$positionId}/replace", [
                'old_membership_id' => $oldMembershipId,
                'student_user_id' => $replacement->id,
                'reason' => 'Pergantian pemegang',
            ])
            ->assertRedirect()
            ->assertSessionHas('flash.type', 'success');

        $this->assertSame('ended', DB::table('org_memberships')->where('id', $oldMembershipId)->value('status'));
        $this->assertSame(
            (int) $replacement->id,
            (int) OrgService::currentMemberships($this->classRoom->id)->where('m.position_id', $positionId)->value('m.student_id')
        );
        $this->assertDatabaseHas('class_student_roles', [
            'class_id' => $this->classRoom->id,
            'student_user_id' => $this->siswa->id,
            'role_type' => 'sekretaris',
            'status' => 'ended',
        ]);
    }
}