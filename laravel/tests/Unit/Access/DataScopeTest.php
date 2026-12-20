<?php

namespace Tests\Unit\Access;

use App\Support\DataScope;
use PHPUnit\Framework\TestCase;

class DataScopeTest extends TestCase
{
    public function test_enam_scope_sesuai_rancangan(): void
    {
        $this->assertSame(['all', 'school', 'assigned', 'own', 'children', 'position'], DataScope::values());
    }

    public function test_children_dan_position_belum_dapat_ditegakkan(): void
    {
        $this->assertFalse(DataScope::Children->isEnforceable());
        $this->assertFalse(DataScope::Position->isEnforceable());
    }

    public function test_scope_yang_sumber_datanya_sudah_ada_dapat_ditegakkan(): void
    {
        foreach ([DataScope::All, DataScope::School, DataScope::Assigned, DataScope::Own] as $scope) {
            $this->assertTrue($scope->isEnforceable(), $scope->value);
        }
    }

    public function test_setiap_scope_punya_label(): void
    {
        foreach (DataScope::cases() as $scope) {
            $this->assertNotSame('', $scope->label());
        }
    }
}
