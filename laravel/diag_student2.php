<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;

echo "User 6:\n";
foreach (DB::table('users')->where('id', 6)->get() as $u) echo json_encode((array)$u) . "\n";

echo "\nSiswa di kelas lain (class_id != 1):\n";
foreach (DB::table('users')->where('role','student')->where('class_id','!=',1)->where('is_active',1)->limit(5)->get() as $u) echo json_encode((array)$u) . "\n";

echo "\nKelas user6:\n";
$u6 = DB::table('users')->where('id',6)->first();
echo json_encode((array)$u6) . "\n";
if ($u6->class_id) {
  $c = DB::table('classes')->where('id',$u6->class_id)->first();
  echo "class: " . json_encode((array)$c) . "\n";
}
