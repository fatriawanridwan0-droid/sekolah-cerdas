<?php
/**
 * Grant permission organisasi untuk siswa (modul Organisasi & Pemilihan kelas).
 * Idempoten, additive.
 */
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

$codes = ['organization.view', 'organization.nomination.submit', 'organization.poll.vote',
    'organization.report.create', 'organization.report.view_own', 'organization.cash.view_own_payment'];

$roleId = DB::table('roles')->where('code', 'siswa')->value('id');
if (! $roleId) { echo "role siswa tidak ditemukan\n"; exit(1); }

$added = 0;
foreach ($codes as $code) {
    $permId = DB::table('permissions')->where('code', $code)->value('id');
    if (! $permId) { echo "  [!] permission {$code} tidak ada di registry - dilewati\n"; continue; }
    $exists = DB::table('role_permissions')->where('role_id', $roleId)->where('permission_id', $permId)->exists();
    if ($exists) { echo "  [skip] {$code}\n"; continue; }
    DB::table('role_permissions')->insert([
        'role_id' => $roleId, 'permission_id' => $permId,
        'created_at' => now(), 'updated_at' => now(),
    ]);
    echo "  [+] grant {$code} -> role siswa\n";
    $added++;
}

echo "total baru: {$added}\n";
