<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;

$orig = (int) DB::table('sekolah')->where('id', 1)->value('debug_mode');
$php = PHP_BINARY;
$probe = __DIR__ . '/diag_debug_probe.php';
try {
    DB::table('sekolah')->where('id', 1)->update(['debug_mode' => 1]);
    echo "debug_mode=1 -> config app.debug: " . trim((string) shell_exec('"' . $php . '" "' . $probe . '"')) . "\n";
    DB::table('sekolah')->where('id', 1)->update(['debug_mode' => 0]);
    echo "debug_mode=0 -> config app.debug: " . trim((string) shell_exec('"' . $php . '" "' . $probe . '"')) . "\n";
} finally {
    DB::table('sekolah')->where('id', 1)->update(['debug_mode' => $orig]);
    echo "dikembalikan ke nilai awal: {$orig}\n";
}
