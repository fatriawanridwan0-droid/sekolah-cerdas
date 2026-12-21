<?php

namespace Tests\Feature\Access;

use App\Models\User;
use App\Services\Access\PermissionService;
use Illuminate\Support\Facades\Gate;
use Mockery;
use Tests\TestCase;

class GateTest extends TestCase
{
    private function user(string $role = 'admin', int $id = 1): User
    {
        $user = new User();
        $user->forceFill(['id' => $id, 'role' => $role, 'identifier' => 'UJI-GATE-'.$id, 'full_name' => 'Uji Gate', 'password_hash' => 'x']);
        return $user;
    }

    private function bindPermissionService(bool $super, bool $admin, array $superOnly = [], array $registered = [], array $allowed = []): void
    {
        $mock = Mockery::mock(PermissionService::class);
        $mock->shouldReceive('isSuperAdmin')->andReturn($super);
        $mock->shouldReceive('isAdminSekolah')->andReturn($admin);
        $mock->shouldReceive('isRegistered')->andReturnUsing(fn (string $ability) => in_array($ability, $registered, true));
        $mock->shouldReceive('isSuperOnly')->andReturnUsing(fn (string $ability) => in_array($ability, $superOnly, true));
        $mock->shouldReceive('allows')->andReturnUsing(function (User $user, string $ability) use ($super, $admin, $superOnly, $allowed) {
            if ($super) {
                return true;
            }
            if ($admin) {
                return ! in_array($ability, $superOnly, true);
            }
            return in_array($ability, $allowed, true);
        });
        $this->app->instance(PermissionService::class, $mock);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_super_admin_diizinkan_untuk_ability_resmi(): void
    {
        $this->bindPermissionService(true, false, ['system.roles.manage'], ['admin.users.view', 'system.roles.manage', 'modul.baru.apa.saja']);
        $user = $this->user();
        $this->assertTrue(Gate::forUser($user)->allows('admin.users.view'));
        $this->assertTrue(Gate::forUser($user)->allows('system.roles.manage'));
        $this->assertTrue(Gate::forUser($user)->allows('modul.baru.apa.saja'));
    }

    public function test_super_admin_ditolak_untuk_ability_tidak_dikenal(): void
    {
        $this->bindPermissionService(true, false, [], ['admin.users.view']);
        $this->assertFalse(Gate::forUser($this->user())->allows('modul.tidak.ada'));
    }

    public function test_super_admin_ditolak_untuk_method_policy_yang_tidak_ada(): void
    {
        $this->bindPermissionService(true, false);
        $this->assertFalse(Gate::forUser($this->user())->allows('updat3', $this->user()));
    }

    public function test_super_admin_diizinkan_untuk_method_policy_yang_ada(): void
    {
        $this->bindPermissionService(true, false);
        $this->assertTrue(Gate::forUser($this->user())->allows('update', $this->user('student', 2)));
    }

    public function test_admin_sekolah_ditolak_super_only_tetapi_diizinkan_modul_lain(): void
    {
        $this->bindPermissionService(false, true, ['system.roles.manage'], ['admin.users.view', 'system.roles.manage', 'modul.baru.apa.saja']);
        $user = $this->user();
        $this->assertTrue(Gate::forUser($user)->allows('admin.users.view'));
        $this->assertTrue(Gate::forUser($user)->allows('modul.baru.apa.saja'));
        $this->assertFalse(Gate::forUser($user)->allows('system.roles.manage'));
    }

    public function test_admin_sekolah_ditolak_untuk_ability_tidak_dikenal(): void
    {
        $this->bindPermissionService(false, true, [], ['admin.users.view']);
        $this->assertFalse(Gate::forUser($this->user())->allows('modul.tidak.ada'));
    }

    public function test_guru_hanya_mengakses_ability_yang_dimiliki(): void
    {
        $this->bindPermissionService(false, false, [], ['teacher.access'], ['teacher.access']);
        $user = $this->user('teacher', 2);
        $this->assertTrue(Gate::forUser($user)->allows('teacher.access'));
        $this->assertFalse(Gate::forUser($user)->allows('admin.access'));
        $this->assertFalse(Gate::forUser($user)->allows('system.roles.manage'));
    }

    public function test_tanpa_role_ditolak(): void
    {
        $this->bindPermissionService(false, false, [], ['admin.access']);
        $user = $this->user('student', 3);
        $this->assertFalse(Gate::forUser($user)->allows('admin.access'));
        $this->assertFalse(Gate::forUser($user)->allows('system.roles.manage'));
        $this->assertFalse(Gate::forUser($user)->allows('modul.baru.apa.saja'));
    }

    public function test_ability_non_bertitik_tidak_otomatis_diizinkan_admin(): void
    {
        $this->bindPermissionService(false, true);
        $user = $this->user();
        $this->assertFalse(Gate::forUser($user)->allows('update'));
        $this->assertFalse(Gate::forUser($user)->allows('delete'));
    }
}
