<?php

namespace Tests\Feature\Access;

use App\Models\User;
use App\Services\Access\PermissionService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\TestCase;

class UserAccessAssignmentTest extends TestCase
{
    use DatabaseTransactions;

    private int $actorId;
    private int $targetId;
    private int $superRoleId;
    private int $guruRoleId;
    private int $siswaRoleId;
    private int $guruProfessionId;

    protected function setUp(): void
    {
        parent::setUp();
        $hash = '$2y$10$abcdefghijklmnopqrstuv';
        $this->actorId = DB::table('users')->insertGetId([
            'identifier' => 'UJI-ASSIGN-ACTOR', 'full_name' => 'Uji Actor', 'password_hash' => $hash,
            'role' => 'admin', 'is_active' => 1, 'must_change_password' => 0,
        ]);
        $this->targetId = DB::table('users')->insertGetId([
            'identifier' => 'UJI-ASSIGN-TARGET', 'full_name' => 'Uji Target', 'password_hash' => $hash,
            'role' => 'student', 'is_active' => 1, 'must_change_password' => 0,
        ]);
        $this->superRoleId = DB::table('roles')->insertGetId(['code' => 'super_admin', 'name' => 'Super Admin', 'data_scope' => 'all', 'level' => 100, 'is_system' => 1]);
        $this->guruRoleId = DB::table('roles')->insertGetId(['code' => 'guru', 'name' => 'Guru', 'data_scope' => 'assigned', 'level' => 50, 'is_system' => 1]);
        $this->siswaRoleId = DB::table('roles')->insertGetId(['code' => 'siswa', 'name' => 'Siswa', 'data_scope' => 'own', 'level' => 10, 'is_system' => 1]);
        $this->guruProfessionId = DB::table('professions')->insertGetId(['code' => 'guru', 'name' => 'Guru', 'is_active' => 1]);
        DB::table('user_roles')->insert(['user_id' => $this->targetId, 'role_id' => $this->guruRoleId]);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    private function bindPermission(bool $canManageRoles, array $superIds): void
    {
        $mock = Mockery::mock(PermissionService::class);
        $mock->shouldReceive('isRegistered')->andReturnUsing(fn (string $a) => in_array($a, ['admin.access', 'system.roles.manage'], true));
        $mock->shouldReceive('allows')->andReturnUsing(fn (User $u, string $a) => match ($a) {
            'admin.access' => true,
            'system.roles.manage' => $canManageRoles,
            default => false,
        });
        $mock->shouldReceive('isSuperAdmin')->andReturnUsing(fn (User $u) => in_array((int) $u->id, $superIds, true));
        $mock->shouldReceive('isAdminSekolah')->andReturn(false);
        $mock->shouldReceive('isSuperOnly')->andReturnUsing(fn (string $a) => $a === 'system.roles.manage');
        $mock->shouldReceive('rbacReadable')->andReturn(true);
        $this->app->instance(PermissionService::class, $mock);
    }

    public function test_admin_tanpa_kewenangan_tidak_dapat_mengubah_role(): void
    {
        $this->bindPermission(false, []);
        $response = $this->actingAs(User::find($this->actorId))->post("/admin/users/{$this->targetId}/edit", [
            'full_name' => 'Uji Target', 'email' => '', 'roles_present' => '1', 'role_ids' => [$this->siswaRoleId],
        ]);
        $response->assertStatus(403);
        $this->assertSame(1, DB::table('user_roles')->where('user_id', $this->targetId)->count());
        $this->assertTrue(DB::table('user_roles')->where('user_id', $this->targetId)->where('role_id', $this->guruRoleId)->exists());
    }

    public function test_super_admin_dapat_mengubah_role_dan_profesi(): void
    {
        $this->bindPermission(true, [$this->actorId]);
        $response = $this->actingAs(User::find($this->actorId))->post("/admin/users/{$this->targetId}/edit", [
            'full_name' => 'Uji Target', 'email' => '', 'roles_present' => '1', 'professions_present' => '1',
            'role_ids' => [$this->guruRoleId, $this->siswaRoleId], 'profession_ids' => [$this->guruProfessionId],
        ]);
        $response->assertRedirect('/admin/users');
        $this->assertSame(2, DB::table('user_roles')->where('user_id', $this->targetId)->count());
        $this->assertSame(1, DB::table('user_professions')->where('user_id', $this->targetId)->count());
        $this->assertTrue(DB::table('audit_logs')->where('event_type', 'admin.user_access_updated')->where('entity_id', $this->targetId)->exists());
    }

    public function test_super_admin_terakhir_tidak_dapat_dicabut(): void
    {
        $this->bindPermission(true, [$this->actorId]);
        DB::table('user_roles')->where('user_id', $this->actorId)->delete();
        DB::table('user_roles')->insert(['user_id' => $this->actorId, 'role_id' => $this->superRoleId]);
        $response = $this->actingAs(User::find($this->actorId))->post("/admin/users/{$this->actorId}/edit", [
            'full_name' => 'Uji Actor', 'email' => '', 'roles_present' => '1', 'role_ids' => [$this->guruRoleId],
        ]);
        $response->assertRedirect("/admin/users/{$this->actorId}/edit");
        $response->assertSessionHas('flash');
        $this->assertTrue(DB::table('user_roles')->where('user_id', $this->actorId)->where('role_id', $this->superRoleId)->exists());
    }
}
