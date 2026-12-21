<?php

namespace Tests\Feature\Access;

use App\Models\User;
use App\Services\Access\PermissionService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RoleFlagsTest extends TestCase
{
    use DatabaseTransactions;

    private function makeUser(string $identifier, string $role = 'admin'): User
    {
        $id = DB::table('users')->insertGetId([
            'identifier' => $identifier, 'full_name' => 'Uji '.$identifier,
            'password_hash' => '$2y$10$abcdefghijklmnopqrstuv',
            'role' => $role, 'is_active' => 1, 'must_change_password' => 0,
        ]);
        return User::find($id);
    }

    private function makeRole(string $code, bool $active, bool $super): int
    {
        return DB::table('roles')->insertGetId([
            'code' => $code, 'name' => $code, 'data_scope' => 'own', 'level' => 0,
            'is_system' => 0, 'is_active' => $active, 'is_super' => $super,
        ]);
    }

    public function test_flag_is_super_menentukan_super_admin_tanpa_hardcode_nama_role(): void
    {
        $user = $this->makeUser('UJI-FLAG-SUPER');
        $roleId = $this->makeRole('kepala_it', true, true);
        DB::table('user_roles')->insert(['user_id' => $user->id, 'role_id' => $roleId]);
        $this->assertTrue(app(PermissionService::class)->isSuperAdmin($user));
    }

    public function test_role_nonaktif_tidak_memberi_akses_super(): void
    {
        $user = $this->makeUser('UJI-FLAG-INACTIVE');
        $roleId = $this->makeRole('super_admin', false, true);
        DB::table('user_roles')->insert(['user_id' => $user->id, 'role_id' => $roleId]);
        $this->assertFalse(app(PermissionService::class)->isSuperAdmin($user));
        $this->assertNotContains('super_admin', app(PermissionService::class)->roleCodes($user));
    }

    public function test_fallback_legacy_hanya_untuk_akun_tanpa_role_rbac(): void
    {
        $user = $this->makeUser('UJI-FLAG-LEGACY');
        config(['access.legacy_fallback' => true]);
        $this->assertContains('admin_sekolah', app(PermissionService::class)->roleCodes($user));
        config(['access.legacy_fallback' => false]);
        $this->assertSame([], app(PermissionService::class)->roleCodes($user));
    }

    public function test_akun_dengan_role_rbac_tidak_ditambah_role_lama(): void
    {
        $user = $this->makeUser('UJI-FLAG-CONFLICT');
        $roleId = $this->makeRole('guru', true, false);
        DB::table('user_roles')->insert(['user_id' => $user->id, 'role_id' => $roleId]);
        $this->assertSame(['guru'], app(PermissionService::class)->roleCodes($user));
    }
}
