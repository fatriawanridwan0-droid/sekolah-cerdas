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
}
