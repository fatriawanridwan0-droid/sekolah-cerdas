<?php

namespace Tests\Feature\Organization;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Models\Class as ClassModel;
use App\Models\Organization\Election;
use App\Models\Organization\OrganizationMembership;
use Illuminate\Support\Facades\DB;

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

    /** Tes: Teacher dapat melihat daftar organisasi */
    public function test_teacher_can_view_organization_index()
    {
        $this->actingAs($this->teacher)
            ->get('/teacher/organization')
            ->assertStatus(200)
            ->assertSee('Organisasi Kelas');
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
}