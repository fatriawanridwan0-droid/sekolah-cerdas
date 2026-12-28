<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;

echo "Schedules:\n";
foreach (DB::table('class_duty_schedules')->get() as $s) echo json_encode((array)$s) . "\n";
echo "Assignments sample:\n";
foreach (DB::table('class_duty_assignments')->limit(8)->get() as $a) echo json_encode((array)$a) . "\n";
echo "Users like Sekolah:\n";
foreach (DB::table('users')->where('full_name','like','%Sekolah%')->get() as $u) echo json_encode((array)$u) . "\n";
echo "person_profiles provinsi:\n";
foreach (DB::table('person_profiles')->get() as $p) echo 'user ' . $p->user_id . ' provinsi=' . ($p->provinsi ?? '-') . ' gender=' . ($p->gender ?? '-') . "\n";
