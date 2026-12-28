<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;

foreach (['class_teacher_access','class_duty_schedules','cash_expenditures','library_upload_jobs'] as $t) {
    echo "=== $t ===\n";
    foreach (DB::select("SHOW COLUMNS FROM `$t`") as $c) {
        echo "  {$c->Field} | {$c->Type} | null:{$c->Null} | default:".var_export($c->Default, true)." | {$c->Key}\n";
    }
}
