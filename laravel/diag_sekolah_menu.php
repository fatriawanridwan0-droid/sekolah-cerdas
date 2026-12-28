<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

foreach (['sekolah.view', 'sekolah.manage', 'system.schools.manage'] as $c) {
    $p = DB::table('permissions')->where('code', $c)->first();
    echo $c . ': ' . ($p ? 'exists id=' . $p->id : 'MISSING') . PHP_EOL;
    if ($p) {
        $g = DB::table('role_permissions')->where('permission_id', $p->id)->pluck('role_id')->implode(',');
        echo '   granted to roles: ' . ($g ?: 'NONE') . PHP_EOL;
    }
}

// Cek label menu sidebar admin.sekolah di HTML
$http = $app->make(HttpKernel::class);
$user = \App\Models\User::find(15);
Auth::setUser($user);
$resp = $http->handle(Request::create('/admin', 'GET'));
$html = method_exists($resp, 'getContent') ? $resp->getContent() : '';
echo "\n--- Cuplikan link menu sekolah di sidebar ---\n";
if (preg_match_all('/<a[^>]*href="[^"]*sekolah[^"]*"[^>]*>.*?<\/a>/s', $html, $m)) {
    foreach ($m[0] as $link) echo '  ' . trim(preg_replace('/\s+/', ' ', strip_tags($link))) . '  [href]' . PHP_EOL;
} else {
    echo "  TIDAK ADA link sekolah di sidebar\n";
}
echo PHP_EOL . 'Label "Pengaturan Sekolah" ada di HTML? ' . (mb_strpos($html, 'Pengaturan Sekolah') !== false ? 'YA' : 'TIDAK') . PHP_EOL;
echo 'Label "Sekolah" ada di sidebar? ' . (mb_strpos($html, 'href="/admin/sekolah"') !== false ? 'YA (link sekolah tampil)' : 'TIDAK') . PHP_EOL;
