<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;

echo "=== kelas + wali kelas ===\n";
$rows = DB::table('classes')->orderBy('id')->limit(12)
    ->get(['id', 'name', 'homeroom_teacher_id']);
foreach ($rows as $r) {
    $teacher = $r->homeroom_teacher_id ? DB::table('users')->where('id', $r->homeroom_teacher_id)->value('full_name') : null;
    $n = DB::table('users')->where('role', 'student')->where('class_id', $r->id)->where('is_active', 1)->count();
    echo "  class {$r->id} {$r->name} | wali: " . ($teacher ?: 'KOSONG') . " (id {$r->homeroom_teacher_id}) | siswa aktif: {$n}\n";
}
echo "total kelas: " . DB::table('classes')->count() . "\n";

echo "\n=== guru 1044: wali kelas mana? ===\n";
$own = DB::table('classes')->where('homeroom_teacher_id', 1044)->pluck('name', 'id');
echo "  " . ($own->isEmpty() ? 'TIDAK ADA (akan kosong di halaman)' : $own->toJson()) . "\n";

echo "\n=== semua user role teacher & kelas wali ===\n";
foreach (DB::table('users')->where('role', 'teacher')->orderBy('id')->get(['id', 'identifier', 'full_name']) as $t) {
    $own = DB::table('classes')->where('homeroom_teacher_id', $t->id)->pluck('name')->implode(', ');
    echo "  {$t->id} {$t->identifier} {$t->full_name} => " . ($own ?: '-') . "\n";
}
