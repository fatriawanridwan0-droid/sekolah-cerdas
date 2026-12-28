<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

echo "=== sekolah ===\n";
foreach (DB::table('sekolah')->get() as $r) echo '  ' . json_encode((array) $r, JSON_UNESCAPED_UNICODE) . "\n";

echo "\n=== person_profiles gender (user 1044 & 6) ===\n";
foreach (DB::table('person_profiles')->whereIn('user_id', [1044, 6])->get() as $r) echo '  ' . json_encode((array) $r, JSON_UNESCAPED_UNICODE) . "\n";

echo "\n=== staff_profiles (user 1044) ===\n";
foreach (DB::table('staff_profiles')->where('user_id', 1044)->get() as $r) echo '  ' . json_encode((array) $r, JSON_UNESCAPED_UNICODE) . "\n";

echo "\n=== class 1 (5A) ===\n";
foreach (DB::table('classes')->where('id', 1)->get() as $r) echo '  ' . json_encode((array) $r, JSON_UNESCAPED_UNICODE) . "\n";

echo "\n=== user 1044 + gender + class ===\n";
foreach (DB::table('users')->where('id', 1044)->get() as $r) echo '  ' . json_encode((array) $r, JSON_UNESCAPED_UNICODE) . "\n";

echo "\n=== signatures dir ===\n";
$dir = storage_path('app/signatures');
foreach (glob($dir . '/*') ?: [] as $f) echo '  ' . basename($f) . ' (' . filesize($f) . " bytes)\n";
if (! is_dir($dir)) echo "  dir kosong/tidak ada\n";

echo "\n=== class_duty_schedules & assignments counts ===\n";
echo "  schedules: " . DB::table('class_duty_schedules')->count() . "\n";
echo "  assignments: " . DB::table('class_duty_assignments')->count() . "\n";

echo "\n=== person_profiles provinsi kolom? ===\n";
print_r(Schema::hasColumn('person_profiles', 'provinsi') ? Schema::getColumnListing('person_profiles') : 'NO KOLON');
