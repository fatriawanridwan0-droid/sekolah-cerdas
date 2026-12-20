<?php

namespace Tests\Unit\Access;

use App\Services\Access\AccountAccessService;
use PHPUnit\Framework\TestCase;

class AccountAccessServiceTest extends TestCase
{
    public function test_pemetaan_role_lama_ke_role_baru(): void
    {
        $service = new AccountAccessService();
        $this->assertSame(['admin_sekolah'], $service->legacyRoleToRoleCodes('admin'));
        $this->assertSame(['guru'], $service->legacyRoleToRoleCodes('teacher'));
        $this->assertSame(['siswa'], $service->legacyRoleToRoleCodes('student'));
    }

    public function test_role_tidak_dikenal_menghasilkan_kosong(): void
    {
        $service = new AccountAccessService();
        $this->assertSame([], $service->legacyRoleToRoleCodes('unknown'));
        $this->assertSame([], $service->legacyRoleToRoleCodes(null));
    }

    public function test_role_baru_menang_atas_role_lama(): void
    {
        $service = new AccountAccessService();
        // Pivot berisi siswa, legacy admin: tidak boleh menjadi admin.
        $this->assertSame(['siswa'], $service->mergeRoleCodes(['siswa'], 'admin'));
        $this->assertSame(['super_admin'], $service->mergeRoleCodes(['super_admin'], 'admin'));
    }

    public function test_role_lama_dipakai_bila_pivot_kosong(): void
    {
        $service = new AccountAccessService();
        $this->assertSame(['admin_sekolah'], $service->mergeRoleCodes([], 'admin'));
        $this->assertSame([], $service->mergeRoleCodes([], 'unknown'));
    }

    public function test_pivot_duplikat_dibersihkan(): void
    {
        $service = new AccountAccessService();
        $this->assertSame(['guru', 'wali_kelas'], $service->mergeRoleCodes(['guru', 'wali_kelas', 'guru'], null));
    }
}
