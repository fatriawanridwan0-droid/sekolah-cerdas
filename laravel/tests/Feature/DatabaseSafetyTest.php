<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DatabaseSafetyTest extends TestCase
{
    /**
     * Test hanya boleh berjalan di database uji terpisah, tidak pernah di database utama.
     */
    public function test_tests_run_on_the_dedicated_test_database(): void
    {
        $database = DB::connection()->getDatabaseName();
        $this->assertSame('sekolah_cerdas_test', $database);
        $this->assertNotSame(env('DB_NAME', 'sekolah_cerdas'), $database);
    }
}
