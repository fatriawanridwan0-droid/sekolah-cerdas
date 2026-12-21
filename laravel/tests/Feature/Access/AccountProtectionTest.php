<?php

namespace Tests\Feature\Access;

use App\Models\User;
use App\Services\Access\PermissionService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Mockery;
use Tests\TestCase;

class AccountProtectionTest extends TestCase
{
    use DatabaseTransactions;

    private int $super1Id;
    private int $super2Id;
    private int $adminSchoolId;
    private int $teacherId;

    protected function setUp(): void
    {
        parent::setUp();
        $hash = Hash::make('PasswordLama!123');
        $make = fn (string $id, string $role) => DB::table('users')->insertGetId([
            'identifier' => $id, 'full_name' => 'Uji '.$id, 'password_hash' => $hash,
            'role' => $role, 'is_active' => 1, 'must_change_password' => 0,
        ]);
        $this->super1Id = $make('UJI-F2-SUPER1', 'admin');
        $this->super2Id = $make('UJI-F2-SUPER2', 'admin');
        $this->adminSchoolId = $make('UJI-F2-ADM', 'admin');
        $this->teacherId = $make('UJI-F2-GURU', 'teacher');

        $superIds = [$this->super1Id, $this->super2Id];
        $adminSchoolId = $this->adminSchoolId;
        $mock = Mockery::mock(PermissionService::class);
        $mock->shouldReceive('isSuperAdmin')->andReturnUsing(fn (User $u) => in_array((int) $u->id, $superIds, true));
        $mock->shouldReceive('isAdminSekolah')->andReturnUsing(fn (User $u) => (int) $u->id === $adminSchoolId);
        $mock->shouldReceive('isRegistered')->andReturnUsing(fn (string $ability) => $ability === 'admin.access');
        $mock->shouldReceive('rbacReadable')->andReturn(true);
        $mock->shouldReceive('isSuperOnly')->andReturn(false);
        $mock->shouldReceive('allows')->andReturnUsing(fn (User $user, string $ability) => $ability === 'admin.access');
        $this->app->instance(PermissionService::class, $mock);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_admin_sekolah_tidak_boleh_mengelola_super_admin(): void
    {
        $admin = User::findOrFail($this->adminSchoolId);
        $super = User::findOrFail($this->super1Id);
        $hashBefore = DB::table('users')->where('id', $this->super1Id)->value('password_hash');

        $this->actingAs($admin)->get("/admin/users/{$super->id}/edit")->assertStatus(403);
        $this->actingAs($admin)->post("/admin/users/{$super->id}/edit", ['full_name' => 'Diubah Paksa', 'email' => ''])->assertStatus(403);
        $this->actingAs($admin)->post("/admin/users/{$super->id}/toggle")->assertStatus(403);
        $this->actingAs($admin)->post("/admin/users/{$super->id}/reset-password", ['password' => 'PasswordBaru!123', 'password_confirm' => 'PasswordBaru!123'])->assertStatus(403);

        $row = DB::table('users')->where('id', $this->super1Id)->first();
        $this->assertSame(1, (int) $row->is_active);
        $this->assertNotSame('Diubah Paksa', $row->full_name);
        $this->assertSame($hashBefore, $row->password_hash);
    }

    public function test_admin_sekolah_dapat_mengelola_guru_biasa(): void
    {
        $admin = User::findOrFail($this->adminSchoolId);
        $teacher = User::findOrFail($this->teacherId);
        $this->actingAs($admin)->get("/admin/users/{$teacher->id}/edit")->assertStatus(200);
        $this->actingAs($admin)->post("/admin/users/{$teacher->id}/reset-password", ['password' => 'PasswordBaru!123', 'password_confirm' => 'PasswordBaru!123'])->assertRedirect('/admin/users');
        $this->assertTrue(Hash::check('PasswordBaru!123', DB::table('users')->where('id', $this->teacherId)->value('password_hash')));
    }

    public function test_super_admin_dapat_mengelola_super_admin_lain(): void
    {
        $super = User::findOrFail($this->super1Id);
        $this->actingAs($super)->post("/admin/users/{$this->super2Id}/reset-password", ['password' => 'PasswordBaru!123', 'password_confirm' => 'PasswordBaru!123'])->assertRedirect('/admin/users');
        $this->assertTrue(Hash::check('PasswordBaru!123', DB::table('users')->where('id', $this->super2Id)->value('password_hash')));
    }

    public function test_reset_password_akun_sendiri_lewat_panel_admin_ditolak(): void
    {
        $super = User::findOrFail($this->super1Id);
        $hashBefore = DB::table('users')->where('id', $this->super1Id)->value('password_hash');
        $response = $this->actingAs($super)->post("/admin/users/{$super->id}/reset-password", ['password' => 'PasswordBaru!123', 'password_confirm' => 'PasswordBaru!123']);
        $response->assertRedirect('/admin/users');
        $response->assertSessionHas('flash');
        $this->assertSame($hashBefore, DB::table('users')->where('id', $this->super1Id)->value('password_hash'));
    }

    public function test_pengguna_tetap_dapat_mengganti_password_sendiri(): void
    {
        $user = User::findOrFail($this->teacherId);
        $response = $this->actingAs($user)->post('/account/change-password', [
            'current_password' => 'PasswordLama!123',
            'password' => 'PasswordBaru!456',
            'password_confirmation' => 'PasswordBaru!456',
        ]);
        $response->assertRedirect('/');
        $this->assertTrue(Hash::check('PasswordBaru!456', DB::table('users')->where('id', $this->teacherId)->value('password_hash')));
    }
}
