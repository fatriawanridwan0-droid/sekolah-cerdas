<?php
// Diagnostic + auto-insert menu sidebar guru
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== DIAGNOSTIC: Semua Groups ===\n";
try {
    $groups = DB::table('groups')->get();
    foreach ($groups as $g) {
        echo json_encode((array) $g) . "\n";
    }
    if ($groups->isEmpty()) echo "(tabel groups kosong)\n";
} catch (\Throwable $e) {
    echo "ERROR groups: " . $e->getMessage() . "\n";
}

echo "\n=== DIAGNOSTIC: Semua Menus ===\n";
try {
    $menus = DB::table('menus')->get();
    foreach ($menus as $m) {
        echo json_encode((array) $m) . "\n";
    }
    if ($menus->isEmpty()) echo "(tabel menus kosong)\n";
} catch (\Throwable $e) {
    echo "ERROR menus: " . $e->getMessage() . "\n";
}

echo "\n=== DIAGNOSTIC: group_menu yang sudah ada ===\n";
$gm = DB::table('group_menu')
    ->leftJoin('groups', 'groups.id', '=', 'group_menu.group_id')
    ->leftJoin('menus', 'menus.id', '=', 'group_menu.menu_id')
    ->select('group_menu.group_id', 'groups.code as group_code', 'group_menu.menu_id', 'menus.key_code', 'group_menu.can_view')
    ->get();
foreach ($gm as $r) {
    echo "group_id: {$r->group_id} ({$r->group_code}) + menu_id: {$r->menu_id} ({$r->key_code}) can_view: {$r->can_view}\n";
}
if ($gm->isEmpty()) echo "(tabel group_menu kosong)\n";

// Cari teacher group: coba code 'teacher', 'guru', atau yang namanya mengandung guru/teacher
echo "\n=== MENCARI TEACHER GROUP ===\n";
try {
    $teacherGroup = DB::table('groups')
        ->where(function ($q) {
            $q->where('code', 'teacher')->orWhere('code', 'guru')
              ->orWhere('code', 'like', '%guru%')->orWhere('code', 'like', '%teacher%');
        })
        ->first();
} catch (\Throwable $e) {
    echo "ERROR cari group: " . $e->getMessage() . "\n";
    $teacherGroup = null;
}

if (!$teacherGroup) {
    echo "TIDAK DITEMUKAN group guru/teacher. Tidak ada yang di-insert.\n";
    echo "Silakan kirim output diagnostic di atas ke asisten untuk langkah selanjutnya.\n";
    exit(0);
}

$groupId = (int) $teacherGroup->id;
echo "Ditemukan: ID {$groupId} | code: {$teacherGroup->code}\n";

// Menu target
$targets = ['teacher.academic-year', 'teacher.class-promotion', 'teacher.lesson-schedule'];
$targetMenus = DB::table('menus')->whereIn('key_code', $targets)->get();

echo "\n=== MENU TARGET ===\n";
if ($targetMenus->isEmpty()) {
    echo "Menu dengan key_code berikut TIDAK ada di tabel menus:\n";
    foreach ($targets as $t) echo "  - {$t}\n";
    echo "Silakan kirim output diagnostic menu di atas ke asisten.\n";
    exit(0);
}
foreach ($targetMenus as $m) {
    echo "ID: {$m->id} | {$m->key_code}\n";
}

echo "\n=== INSERT KE group_menu ===\n";
$inserted = 0;
foreach ($targetMenus as $m) {
    $exists = DB::table('group_menu')
        ->where('group_id', $groupId)
        ->where('menu_id', $m->id)
        ->exists();
    if (!$exists) {
        DB::table('group_menu')->insert([
            'group_id' => $groupId,
            'menu_id' => $m->id,
            'can_view' => 1,
        ]);
        echo "INSERTED: group {$groupId} + menu {$m->id} ({$m->key_code})\n";
        $inserted++;
    } else {
        echo "SUDAH ADA: group {$groupId} + menu {$m->id} ({$m->key_code})\n";
    }
}

echo "\n=== VERIFIKASI AKHIR ===\n";
$result = DB::table('group_menu')
    ->join('groups', 'groups.id', '=', 'group_menu.group_id')
    ->join('menus', 'menus.id', '=', 'group_menu.menu_id')
    ->where('group_menu.group_id', $groupId)
    ->select('menus.key_code', 'group_menu.can_view')
    ->get();
foreach ($result as $r) {
    echo "  {$r->key_code} | can_view: {$r->can_view}\n";
}

echo "\n=== SELESAI: {$inserted} baris baru ditambahkan ===\n";
echo "Refresh browser (Ctrl+F5) lalu cek sidebar guru.\n";
