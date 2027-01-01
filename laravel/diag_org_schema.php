<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
echo "org_periods cols: " . implode(', ', DB::select('SHOW COLUMNS FROM org_periods') ? array_map(fn($r)=>$r->Field.'('.$r->Type.')', DB::select('SHOW COLUMNS FROM org_periods')) : []) . "\n";
echo "org_memberships status: ";
foreach (DB::select("SHOW COLUMNS FROM org_memberships LIKE 'status'") as $r) echo $r->Type . "\n";
echo "org_class_positions cols: " . implode(', ', array_map(fn($r)=>$r->Field, DB::select('SHOW COLUMNS FROM org_class_positions'))) . "\n";
