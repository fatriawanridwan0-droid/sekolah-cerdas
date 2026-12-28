<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;

foreach (['class_teacher_access','class_duty_schedules','library_upload_jobs','class_duty_assignments'] as $t) {
    $n = DB::table($t)->count();
    echo "$t: $n baris\n";
}
echo "\nIndex class_teacher_access:\n";
foreach (DB::select("SHOW INDEX FROM class_teacher_access") as $i) { echo "  {$i->Key_name} col:{$i->Column_name} uniq:{$i->Non_unique}\n"; }
echo "\nIndex class_duty_schedules:\n";
foreach (DB::select("SHOW INDEX FROM class_duty_schedules") as $i) { echo "  {$i->Key_name} col:{$i->Column_name} uniq:{$i->Non_unique}\n"; }
