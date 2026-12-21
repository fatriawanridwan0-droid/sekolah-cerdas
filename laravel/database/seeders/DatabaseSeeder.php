<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Data awal instalasi satu sekolah: peran, izin, dan profil sekolah.
     * Akun admin pertama dibuat lewat script seed Node (scripts/seed.js) atau manual,
     * lalu diberi peran dengan: php artisan rbac:assign <identifier> super_admin
     */
    public function run(): void
    {
        $this->call(RbacSeeder::class);
    }
}
