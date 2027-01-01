<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

echo "=== professions ===\n";
foreach (DB::table('professions')->get() as $p) echo '  ' . json_encode((array)$p, JSON_UNESCAPED_UNICODE) . "\n";

echo "\n=== levels ===\n";
if (Schema::hasTable('levels')) {
    foreach (DB::table('levels')->get() as $l) echo '  ' . json_encode((array)$l, JSON_UNESCAPED_UNICODE) . "\n";
}

echo "\n=== classes sample ===\n";
foreach (DB::table('classes')->limit(8)->get() as $c) echo '  ' . json_encode((array)$c, JSON_UNESCAPED_UNICODE) . "\n";

echo "\n=== users.role values ===\n";
foreach (DB::table('users')->select('role', DB::raw('count(*) as n'))->groupBy('role')->get() as $r) echo "  {$r->role}: {$r->n}\n";

echo "\n=== user_roles codes used ===\n";
foreach (DB::table('user_roles as ur')->join('roles as r','r.id','=','ur.role_id')->select('r.code', DB::raw('count(*) as n'))->groupBy('r.code')->get() as $r) echo "  {$r->code}: {$r->n}\n";

echo "\n=== users kolom ===\n" . implode(', ', Schema::getColumnListing('users')) . "\n";
echo "\n=== person_profiles kolom ===\n" . implode(', ', Schema::getColumnListing('person_profiles')) . "\n";
