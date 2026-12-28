<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;

echo "Version: " . DB::select('SELECT VERSION() v')[0]->v . "\n";

$tries = [
    "CREATE TABLE IF NOT EXISTS _t1 (d DATE NOT NULL DEFAULT CURRENT_DATE)",
    "CREATE TABLE IF NOT EXISTS _t2 (d DATE NOT NULL DEFAULT CURRENT_DATE())",
    "CREATE TABLE IF NOT EXISTS _t3 (d DATE NOT NULL DEFAULT (CURRENT_DATE))",
    "CREATE TABLE IF NOT EXISTS _t4 (d DATE NOT NULL DEFAULT (CURDATE()))",
];
foreach ($tries as $sql) {
    try {
        DB::statement($sql);
        echo "OK   : $sql\n";
    } catch (\Throwable $e) {
        echo "FAIL : $sql\n       " . substr($e->getMessage(), 0, 160) . "\n";
    }
}
foreach (['_t1','_t2','_t3','_t4'] as $t) { DB::statement("DROP TABLE IF EXISTS `$t`"); }
