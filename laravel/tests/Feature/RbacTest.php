<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\PermissionService;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

/**
 * Berjalan di database uji (sekolah_cerdas_test), bukan database utama.
 */
class RbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    private function userWithRole(string $roleCode, ?string $scopeType = null, ?int $scopeId = null): User
    {
        $user = User::factory()->create();
        app(PermissionService::class)->assign($user, $roleCode, $scopeType, $scopeId);

        return $user;
    }

    /** @return array{0:int,1:int,2:int} [classA, classB, subject] */
    private function makeClassesAndSubject(): array
    {
        $levelId = DB::table('levels')->insertGetId(['code' => 'SMA', 'name' => 'SMA']);
        $yearId = DB::table('academic_years')->insertGetId([
            'name' => '2026/2027', 'starts_on' => '2026-07-01', 'ends_on' => '2027-06-30', 'is_active' => 1,
        ]);
        $classA = DB::table('classes')->insertGetId([
            'level_id' => $levelId, 'academic_year_id' => $yearId, 'grade_number' => 10, 'section' => 'A', 'name' => 'X A',
        ]);
        $classB = DB::table('classes')->insertGetId([
            'level_id' => $levelId, 'academic_year_id' => $yearId, 'grade_number' => 10, 'section' => 'B', 'name' => 'X B',
        ]);
        $subject = DB::table('subjects')->insertGetId(['code' => 'MTK', 'name' => 'Matematika']);

        return [$classA, $classB, $subject];
    }

    public function test_super_admin_allows_everything(): void
    {
        $user = $this->userWithRole('super_admin');
        $this->assertTrue(Gate::forUser($user)->allows('system.roles.manage'));
        $this->assertTrue(Gate::forUser($user)->allows('admin.users.manage'));
    }

    public function test_school_admin_allows_all_except_super_only_and_new_modules_are_open(): void
    {
        $user = $this->userWithRole('admin_sekolah');
        $this->assertTrue(Gate::forUser($user)->allows('admin.users.manage'));
        $this->assertTrue(Gate::forUser($user)->allows('modul.baru.belum.terdaftar'));
        $this->assertFalse(Gate::forUser($user)->allows('system.roles.manage'));
        $this->assertFalse(Gate::forUser($user)->allows('system.impersonate'));
    }

    public function test_teacher_gets_only_teacher_permissions(): void
    {
        $user = $this->userWithRole('guru');
        $this->assertTrue(Gate::forUser($user)->allows('teacher.attendance.manage'));
        $this->assertFalse(Gate::forUser($user)->allows('admin.users.manage'));
        $this->assertFalse(Gate::forUser($user)->allows('student.grades.view'));
    }

    public function test_student_cannot_manage_attendance(): void
    {
        $user = $this->userWithRole('siswa');
        $this->assertFalse(Gate::forUser($user)->allows('teacher.attendance.manage'));
        $this->assertTrue(Gate::forUser($user)->allows('student.grades.view'));
    }

    public function test_attendance_is_limited_to_assigned_classes(): void
    {
        [$classA, $classB, $subject] = $this->makeClassesAndSubject();
        $teacher = $this->userWithRole('guru');
        DB::table('teaching_assignments')->insert(['teacher_id' => $teacher->id, 'class_id' => $classA, 'subject_id' => $subject]);

        $this->assertTrue(Gate::forUser($teacher)->allows('class.attendance.manage', [$classA, $subject]));
        $this->assertFalse(Gate::forUser($teacher)->allows('class.attendance.manage', [$classB, $subject]));
    }

    public function test_homeroom_role_scoped_to_class_can_view_only_that_class(): void
    {
        [$classA, $classB] = $this->makeClassesAndSubject();
        $teacher = $this->userWithRole('wali_kelas', 'class', $classA);

        $this->assertTrue(Gate::forUser($teacher)->allows('class.view', [$classA]));
        $this->assertFalse(Gate::forUser($teacher)->allows('class.view', [$classB]));
    }

    public function test_new_accounts_get_default_role_without_waiting_for_admin(): void
    {
        $student = User::factory()->create();
        app(PermissionService::class)->syncLegacyRole($student->id);
        $this->assertTrue(Gate::forUser($student)->allows('student.grades.view'));

        $admin = User::factory()->role('admin')->create();
        app(PermissionService::class)->syncLegacyRole($admin->id);
        $this->assertTrue($admin->hasRole('admin_sekolah'));
        $this->assertFalse(Gate::forUser($admin)->allows('system.impersonate'));
    }

    public function test_existing_admins_become_super_admin_once_then_new_admins_do_not(): void
    {
        $existing = User::factory()->role('admin')->create();
        $this->seed(RbacSeeder::class);
        $this->assertTrue($existing->hasRole('super_admin'));
        $this->assertTrue(Gate::forUser($existing)->allows('system.impersonate'));

        $later = User::factory()->role('admin')->create();
        $this->seed(RbacSeeder::class);
        $this->assertTrue($later->hasRole('admin_sekolah'));
        $this->assertFalse($later->hasRole('super_admin'));
    }

    private function customRole(string $code, array $permissionCodes): void
    {
        $roleId = DB::table('roles')->insertGetId([
            'code' => $code, 'name' => ucfirst($code), 'level' => 60, 'data_scope' => 'school',
            'is_system' => 0, 'is_active' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);
        foreach ($permissionCodes as $pc) {
            DB::table('role_permissions')->insert([
                'role_id' => $roleId, 'permission_id' => DB::table('permissions')->where('code', $pc)->value('id'),
            ]);
        }
    }

    public function test_custom_role_opens_only_its_admin_module(): void
    {
        $this->customRole('operator_mapel', ['admin.subjects.manage']);
        $user = User::factory()->role('teacher')->create();
        app(PermissionService::class)->assign($user, 'operator_mapel');

        $this->actingAs($user)->get('/admin/subjects')->assertOk();
        $this->actingAs($user)->get('/admin/classes')->assertForbidden();
    }

    public function test_user_special_permission_opens_module_and_expiry_closes_it(): void
    {
        $service = app(PermissionService::class);
        $user = $this->userWithRole('guru');
        $permissionId = DB::table('permissions')->where('code', 'admin.announcements.manage')->value('id');

        $this->assertFalse($service->allows($user, 'admin.announcements.manage'));

        DB::table('user_permissions')->insert(['user_id' => $user->id, 'permission_id' => $permissionId, 'expires_at' => now()->addDay()]);
        $service->forget($user);
        $this->assertTrue($service->allows($user, 'admin.announcements.manage'));

        DB::table('user_permissions')->where('user_id', $user->id)->update(['expires_at' => now()->subMinute()]);
        $service->forget($user);
        $this->assertFalse($service->allows($user, 'admin.announcements.manage'));
    }

    public function test_super_only_permissions_can_never_be_granted_to_users_or_roles(): void
    {
        $service = app(PermissionService::class);
        $user = $this->userWithRole('guru');
        $superOnlyId = DB::table('permissions')->where('code', 'system.roles.manage')->value('id');
        DB::table('user_permissions')->insert(['user_id' => $user->id, 'permission_id' => $superOnlyId]);
        $service->forget($user);

        $this->assertFalse($service->allows($user, 'system.roles.manage'));
    }

    public function test_roles_page_is_super_admin_only(): void
    {
        $this->actingAs($this->userWithRole('admin_sekolah'))->get('/admin/roles')->assertForbidden();
        $this->actingAs($this->userWithRole('super_admin'))->get('/admin/roles')->assertOk();
    }

    public function test_school_admin_cannot_grant_super_admin_nor_take_over_super_admin_account(): void
    {
        $admin = $this->userWithRole('admin_sekolah');
        $target = $this->userWithRole('guru');
        $super = $this->userWithRole('super_admin');
        $superRoleId = DB::table('roles')->where('code', 'super_admin')->value('id');

        $this->actingAs($admin)->post("/admin/users/{$target->id}/access/roles", ['role_id' => $superRoleId]);
        $this->assertFalse(app(PermissionService::class)->hasRole($target, 'super_admin'));

        $before = DB::table('users')->where('id', $super->id)->value('password_hash');
        $this->actingAs($admin)->post("/admin/users/{$super->id}/reset-password", [
            'password' => 'PasswordBaru123', 'password_confirm' => 'PasswordBaru123',
        ]);
        $this->assertSame($before, DB::table('users')->where('id', $super->id)->value('password_hash'));
    }

    public function test_last_active_super_admin_is_counted(): void
    {
        $service = app(PermissionService::class);
        $this->assertSame(0, $service->activeSuperAdminCount());
        $this->userWithRole('super_admin');
        $this->assertSame(1, $service->activeSuperAdminCount());
    }

    public function test_legacy_admin_without_rbac_rows_still_reaches_admin_modules(): void
    {
        $legacyAdmin = User::factory()->role('admin')->create(); // belum dipetakan: tidak ada baris user_roles
        $this->actingAs($legacyAdmin)->get('/admin/subjects')->assertOk();
        $this->actingAs($legacyAdmin)->get('/admin/roles')->assertForbidden();
    }

    public function test_expired_or_inactive_roles_grant_nothing(): void
    {
        $expired = User::factory()->create();
        app(PermissionService::class)->assign($expired, 'guru', null, null, null, now()->subDay()->toDateTimeString());
        $this->assertFalse(Gate::forUser($expired)->allows('teacher.attendance.manage'));

        $inactive = $this->userWithRole('guru');
        $inactive->forceFill(['is_active' => 0]);
        $this->assertFalse(Gate::forUser($inactive)->allows('teacher.attendance.manage'));
    }

    public function test_teacher_area_follows_permissions(): void
    {
        $guru = $this->userWithRole('guru');
        $this->actingAs($guru)->get('/teacher')->assertOk();

        $siswa = $this->userWithRole('siswa');
        $this->actingAs($siswa)->get('/teacher')->assertForbidden();
    }

    public function test_student_area_follows_permissions(): void
    {
        $siswa = $this->userWithRole('siswa');
        $this->actingAs($siswa)->get('/student')->assertOk();

        $guru = $this->userWithRole('guru');
        $this->actingAs($guru)->get('/student')->assertForbidden();
    }
}
