<?php

namespace Tests\Feature\Access;

use App\Models\User;
use App\Services\Access\PermissionService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\TestCase;

class ImpersonationSecurityTest extends TestCase
{
    use DatabaseTransactions;

    private int $super1Id;
    private int $super2Id;
    private int $adminSchoolId;
    private int $teacherId;
    private array $superIds;

    protected function setUp(): void
    {
        parent::setUp();
        $hash = '$2y$10$abcdefghijklmnopqrstuv';
        $make = fn (string $id, string $role) => DB::table('users')->insertGetId([
            'identifier' => $id, 'full_name' => 'Uji '.$id, 'password_hash' => $hash,
            'role' => $role, 'is_active' => 1, 'must_change_password' => 0,
        ]);
        $this->super1Id = $make('UJI-IMP-SUPER1', 'admin');
        $this->super2Id = $make('UJI-IMP-SUPER2', 'admin');
        $this->adminSchoolId = $make('UJI-IMP-ADM', 'admin');
        $this->teacherId = $make('UJI-IMP-GURU', 'teacher');
        $this->superIds = [$this->super1Id, $this->super2Id];

        $superIds = $this->superIds;
        $adminSchoolId = $this->adminSchoolId;
        $mock = Mockery::mock(PermissionService::class);
        $mock->shouldReceive('isSuperAdmin')->andReturnUsing(fn (User $u) => in_array((int) $u->id, $superIds, true));
        $mock->shouldReceive('isAdminSekolah')->andReturnUsing(fn (User $u) => (int) $u->id === $adminSchoolId);
        $mock->shouldReceive('isRegistered')->andReturn(false);
        $mock->shouldReceive('rbacReadable')->andReturn(true);
        $mock->shouldReceive('isSuperOnly')->andReturn(false);
        $mock->shouldReceive('allows')->andReturn(false);
        $this->app->instance(PermissionService::class, $mock);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_admin_sekolah_tidak_boleh_impersonation(): void
    {
        $admin = User::findOrFail($this->adminSchoolId);
        $this->actingAs($admin)->post('/impersonate/'.$this->teacherId)->assertStatus(403);
        $this->assertNull(session('impersonator_id'));
    }

    public function test_admin_sekolah_tidak_boleh_impersonation_admin_lain(): void
    {
        $admin = User::findOrFail($this->adminSchoolId);
        $this->actingAs($admin)->post('/impersonate/'.$this->super1Id)->assertStatus(403);
        $this->assertNull(session('impersonator_id'));
    }

    public function test_super_admin_tidak_dapat_menjadi_target_impersonation(): void
    {
        $super = User::findOrFail($this->super1Id);
        $response = $this->actingAs($super)->post('/impersonate/'.$this->super2Id);
        $response->assertRedirect('/admin/users');
        $response->assertSessionHas('flash');
        $this->assertNull(session('impersonator_id'));
        $this->assertAuthenticatedAs($super);
    }

    public function test_super_admin_dapat_impersonation_akun_biasa_dan_kembali(): void
    {
        $super = User::findOrFail($this->super1Id);
        $this->actingAs($super)->post('/impersonate/'.$this->teacherId)->assertRedirect('/');
        $this->assertSame($this->super1Id, (int) session('impersonator_id'));
        $this->assertAuthenticatedAs(User::findOrFail($this->teacherId));

        $this->post('/impersonate/stop')->assertRedirect('/admin');
        $this->assertNull(session('impersonator_id'));
        $this->assertAuthenticatedAs($super);
    }

    public function test_impersonation_tercatat_di_audit_log(): void
    {
        $super = User::findOrFail($this->super1Id);
        $this->actingAs($super)->post('/impersonate/'.$this->teacherId);
        $row = DB::table('audit_logs')->where('event_type', 'admin.impersonation_started')->orderByDesc('id')->first();
        $this->assertNotNull($row);
        $details = json_decode($row->details, true);
        $this->assertSame($this->super1Id, (int) $details['adminId']);
        $this->assertSame($this->teacherId, (int) $details['targetId']);
    }
}
