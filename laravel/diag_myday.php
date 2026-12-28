<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;

echo "Hari kerja siswa 6 (Alya Putri):\n";
$rows = DB::table('class_duty_assignments as a')
    ->where('a.student_id', 6)
    ->join('class_duty_schedules as s', 's.id', '=', 'a.schedule_id')
    ->where('s.status', 'published')
    ->pluck('a.day_of_week');
echo '  ' . implode(',', $rows->all()) . "\n";
echo "Semua siswa per hari (untuk cross-check):\n";
foreach (range(1,5) as $d) {
    $names = DB::table('class_duty_assignments as a')
        ->join('users as u', 'u.id', '=', 'a.student_id')
        ->where('a.schedule_id', 1)
        ->where('a.day_of_week', $d)
        ->pluck('u.full_name');
    echo "  Hari " . $d . ": " . $names->implode(', ') . "\n";
}
