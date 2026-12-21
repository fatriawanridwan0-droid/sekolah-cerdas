<?php

namespace Tests\Feature\Access;

use App\Models\User;
use App\Services\Access\PermissionService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\TestCase;

class AdminPermissionTest extends TestCase
{
    use DatabaseTransactions;

    private int $userId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->userId = DB::table('users')->insertGetId([
            'identifier' => 'UJI-PERM-'.uniqid(),
            'full_name' => 'Uji Permission',
            'password_hash' => '$2y$10$abcdefghijklmnopqrstuv',
            'role' => 'admin', 'is_active' => 1, 'must_change_password' => 0,
        ]);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    private function bindPermission(bool $adminAccess, bool $superOnlyAccess): void
    {
        $mock = Mockery::mock(PermissionService::class);
        $mock->shouldReceive('isRegistered')->andReturnUsing(fn (string $a) => in_array($a, ['admin.access', 'system.roles.manage'], true));
        $mock->shouldReceive('allows')->andReturnUsing(function (User $u, string $a) use ($adminAccess, $superOnlyAccess) {
            return match ($a) {
                'admin.access' => $adminAccess,
                'system.roles.manage' => $superOnlyAccess,
                default => false,
            };
        });
        $mock->shouldReceive('isSuperAdmin')->andReturn($superOnlyAccess);
        $mock->shouldReceive('isAdminSekolah')->andReturn(true);
        $mock->shouldReceive('isSuperOnly')->andReturnUsing(fn (string $a) => $a === 'system.roles.manage');
        $this->app->instance(PermissionService::class, $mock);
    }

    public function test_akses_admin_ditolak_bila_permission_tidak_dimiliki(): void
    {
        $this->bindPermission(false, false);
        $this->actingAs(User::find($this->userId))->get('/admin')->assertStatus(403);
    }

    public function test_akses_admin_diizinkan_bila_permission_dimiliki(): void
    {
        $this->bindPermission(true, false);
        $this->actingAs(User::find($this->userId))->get('/admin')->assertOk();
    }

    public function test_kelola_role_hanya_untuk_super_admin(): void
    {
        $this->bindPermission(true, false);
        $this->actingAs(User::find($this->userId))->get('/admin/roles')->assertStatus(403);

        $this->bindPermission(true, true);
        $this->actingAs(User::find($this->userId))->get('/admin/roles')->assertOk();
    }
}
