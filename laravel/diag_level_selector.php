<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

$http = $app->make(HttpKernel::class);
$s = \App\Models\User::find(6);
Auth::setUser($s);
$req = Request::create('/student', 'GET');
$resp = $http->handle($req);
$c = $resp->getContent();
echo "status: " . $resp->getStatusCode() . "\n";
echo "pemilih level: " . (str_contains($c, 'name="view_level"') ? 'YA' : 'TIDAK') . "\n";
echo "opsi 6 level: " . (substr_count($c, '<option value="PAUD"') === 1 && substr_count($c, 'value="SMK"') >= 1 ? 'YA' : 'TIDAK') . "\n";
echo "sidebar super-admin menu (User/Grup/Roll User) untuk siswa: " . (str_contains($c, 'Roll User') ? 'YA (salah)' : 'TIDAK (benar)') . "\n";

// admin (super) lihat semua menu
$admin = \App\Models\User::find(15);
Auth::setUser($admin);
$r2 = $http->handle(Request::create('/admin', 'GET'));
$c2 = $r2->getContent();
echo "\nsuper admin sidebar: ";
foreach (['Dashboard','User','Grup','Roll User','Sekolah','Mata Pelajaran','Kelas &amp; Jenjang','Daftar Induk Siswa','Log Aktivitas','Menu'] as $m) {
    echo $m . '=' . (str_contains($c2, '>' . $m . '<') ? 'YA' : 'TIDAK') . '; ';
}
echo "\n";
