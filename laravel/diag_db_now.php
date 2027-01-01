<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
echo 'DB: ' . DB::getDatabaseName() . ' @' . config('database.connections.mysql.port') . "\n";
echo 'tables: ' . count(Schema::getTables()) . "\n";
foreach (['users','sekolah','sessions','classes','levels','menus','group_menu','group_user','user_roles','org_positions','org_class_positions','school_level_contents'] as $t) {
    echo "  {$t}: " . (Schema::hasTable($t) ? DB::table($t)->count() . ' rows' : 'TIDAK ADA') . "\n";
}
