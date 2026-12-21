<?php

namespace Tests\Unit\Access;

use App\Services\Access\AccountAccessService;
use App\Services\Access\PermissionService;
use PHPUnit\Framework\TestCase;

class PermissionDecisionTest extends TestCase
{
    private PermissionService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new PermissionService(new AccountAccessService());
    }

    public function test_super_admin_selalu_diizinkan_termasuk_ability_baru(): void
    {
        $this->assertTrue($this->service->decide(['super_admin'], [], 'modul.baru.apa.saja', true));
        $this->assertTrue($this->service->decide(['super_admin'], [], 'system.roles.manage', true));
        $this->assertTrue($this->service->decide(['super_admin'], [], 'admin.users.view', false));
    }

    public function test_admin_sekolah_ditolak_untuk_ability_super_only(): void
    {
        $this->assertFalse($this->service->decide(['admin_sekolah'], [], 'system.roles.manage', true));
        $this->assertFalse($this->service->decide(['admin_sekolah'], [], 'system.settings.manage', true));
    }

    public function test_admin_sekolah_diizinkan_untuk_modul_biasa_termasuk_modul_baru(): void
    {
        $this->assertTrue($this->service->decide(['admin_sekolah'], [], 'admin.users.view', false));
        $this->assertTrue($this->service->decide(['admin_sekolah'], [], 'modul.baru.apa.saja', false));
    }

    public function test_role_lain_hanya_mendapat_permission_yang_diberikan(): void
    {
        $this->assertTrue($this->service->decide(['guru'], ['teacher.access'], 'teacher.access', false));
        $this->assertFalse($this->service->decide(['guru'], ['teacher.access'], 'admin.users.view', false));
        $this->assertFalse($this->service->decide(['siswa'], ['student.access'], 'teacher.access', false));
    }

    public function test_default_deny_tanpa_role_atau_permission(): void
    {
        $this->assertFalse($this->service->decide([], [], 'admin.users.view', false));
        $this->assertFalse($this->service->decide([], ['teacher.access'], 'admin.users.view', false));
    }

    public function test_super_admin_menang_bahkan_jika_ability_super_only(): void
    {
        $this->assertTrue($this->service->decide(['admin_sekolah', 'super_admin'], [], 'system.schools.manage', true));
    }

    public function test_ability_tidak_terdaftar_selalu_ditolak(): void
    {
        $this->assertFalse($this->service->decide(['super_admin'], [], 'modul.tidak.ada', false, false));
        $this->assertFalse($this->service->decide(['admin_sekolah'], [], 'modul.tidak.ada', false, false));
        $this->assertFalse($this->service->decide(['guru'], ['teacher.access'], 'modul.tidak.ada', false, false));
    }
}
