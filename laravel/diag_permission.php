<?php
// Diagnostic permission & group_user untuk menu teacher
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

$targets = ['teacher.academic-year', 'teacher.class-promotion', 'teacher.lesson-schedule', 'organization.view'];

echo "=== 1. Permission target ada di tabel permissions? ===\n";
try {
    $perms = DB::table('permissions')->whereIn('code', $targets)->get(['id', 'code', 'is_super_only']);
    foreach ($perms as $p) {
        echo "  ID {$p->id} | {$p->code} | super_only: {$p->is_super_only}\n";
    }
    $missing = array_diff($targets, $perms->pluck('code')->all());
    foreach ($missing as $m) {
        echo "  MISSING: {$m}\n";
    }
} catch (\Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}

echo "\n=== 2. Role guru & permission yang dimilikinya ===\n";
try {
    $guruRole = DB::table('roles')->where('code', 'guru')->first();
    if ($guruRole) {
        echo "Role guru ID: {$guruRole->id} | code: {$guruRole->code} | active: {$guruRole->is_active}\n";
        $rolePerms = DB::table('role_permissions as rp')
            ->join('permissions as p', 'p.id', '=', 'rp.permission_id')
            ->where('rp.role_id', $guruRole->id)
            ->pluck('p.code');
        echo "Jumlah permission role guru: " . $rolePerms->count() . "\n";
        foreach ($targets as $t) {
            echo "  {$t}: " . ($rolePerms->contains($t) ? "ADA ✓" : "TIDAK ADA ✗") . "\n";
        }
    } else {
        echo "Role guru TIDAK ditemukan. Semua roles:\n";
        foreach (DB::table('roles')->get(['id', 'code']) as $r) {
            echo "  ID {$r->id} | {$r->code}\n";
        }
    }
} catch (\Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}

echo "\n=== 3. Cek group_user (pemicu MenuVisibilityService) ===\n";
try {
    $gu = DB::table('group_user')->count();
    echo "Jumlah baris group_user: {$gu}\n";
    if ($gu > 0) {
        echo ">>> PERHATIAN: group_user ADA data, tapi tabel group_menu tidak ada!\n";
        echo ">>> Akibatnya shouldShowMenu() akan return FALSE (menu HILANG).\n";
        echo ">>> Solusi: kosongkan group_user ATAU buat tabel group_menu.\n";
        $sample = DB::table('group_user')->limit(5)->get();
        foreach ($sample as $s) {
            echo "  " . json_encode((array) $s) . "\n";
        }
    } else {
        echo "group_user KOSONG -> shouldShowMenu() return fallback TRUE (menu tampil) ✓\n";
    }
} catch (\Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
