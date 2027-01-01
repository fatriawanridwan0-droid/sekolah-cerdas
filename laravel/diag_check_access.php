<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
echo "user_menu menu20: " . json_encode(DB::table('user_menu')->where('menu_id',20)->get(['user_id','can_view'])->toArray()) . "\n";
echo "usersWithAccessTo('teacher.organization'): " . count(app(\App\Services\Access\MenuVisibilityService::class)->usersWithAccessTo('teacher.organization')) . "\n";
