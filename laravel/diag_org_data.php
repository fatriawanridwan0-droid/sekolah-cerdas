<?php
require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;

echo "org_memberships total: " . DB::table('org_memberships')->count() . "\n";
$rows = DB::table('org_memberships')->whereIn('status', ['active', 'suspended'])
    ->orderBy('class_id')->limit(10)->get(['id', 'class_id', 'student_id', 'position_id', 'status']);
foreach ($rows as $r) echo "  mid={$r->id} class={$r->class_id} student={$r->student_id} pos={$r->position_id} status={$r->status}\n";
if ($rows->isEmpty()) echo "  (tidak ada membership aktif sama sekali)\n";

echo "\norg_positions: " . DB::table('org_positions')->count() . "\n";
echo "org_class_positions: " . DB::table('org_class_positions')->count() . "\n";
echo "org_elections: " . DB::table('org_elections')->count() . "\n";
echo "org_nominations: " . DB::table('org_nominations')->count() . "\n";
echo "org_periods: " . DB::table('org_periods')->count() . "\n";
