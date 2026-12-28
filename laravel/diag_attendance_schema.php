<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

foreach (['attendance_sessions', 'attendance_records', 'class_duty_schedules'] as $t) {
    echo "=== {$t} ===\n";
    if (! Schema::hasTable($t)) { echo "  TABEL TIDAK ADA\n\n"; continue; }
    foreach (Schema::getColumnListing($t) as $c) {
        $type = Schema::getColumnType($t, $c);
        echo "  {$c} ({$type})\n";
    }
    echo "  rows: " . DB::table($t)->count() . "\n\n";
}

echo "=== attendance_sessions: sample (3 terbaru) ===\n";
$rows = DB::table('attendance_sessions')->orderByDesc('id')->limit(3)->get();
foreach ($rows as $r) echo '  ' . json_encode($r) . "\n";
