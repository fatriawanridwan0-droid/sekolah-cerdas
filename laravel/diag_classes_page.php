<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

$http = $app->make(HttpKernel::class);
Auth::setUser(\App\Models\User::find(15));
$server = ['HTTP_HOST' => '127.0.0.1:8010', 'SERVER_NAME' => '127.0.0.1', 'SERVER_PORT' => '8010'];
$get = function ($url) use ($http, $server) {
    return $http->handle(Request::create($url, 'GET', [], [], [], $server));
};

$r = $get('/admin/classes');
$c = $r->getContent();
echo "GET /admin/classes: " . $r->getStatusCode() . "\n";
echo "  table rows: " . substr_count($c, '<tr><td><span class="pill pill-blue">') . "\n";
echo "  multi academic_year_ids: " . (str_contains($c, 'name="academic_year_ids[]"') ? 'YA' : 'TIDAK') . "\n";
echo "  multi class_options: " . (str_contains($c, 'name="class_options[]"') ? 'YA' : 'TIDAK') . "\n";
echo "  teacher search input: " . (str_contains($c, 'id="teacher-search"') ? 'YA' : 'TIDAK') . "\n";
echo "  tampilkan semua: " . (str_contains($c, '?all=1') ? 'YA' : 'TIDAK') . "\n";
echo "  cetak PDF / Excel: " . (str_contains($c, '/classes/print') && str_contains($c, '/classes/export') ? 'YA' : 'TIDAK') . "\n";

$rAll = $get('/admin/classes?all=1');
echo "GET ?all=1 rows: " . substr_count($rAll->getContent(), '<tr><td><span class="pill pill-blue">') . "\n";

$rSearch2 = $get('/admin/classes/teacher-search?q=De');
$rSearch3 = $get('/admin/classes/teacher-search?q=Dewi');
echo "teacher-search 2 huruf: " . $rSearch2->getContent() . "\n";
echo "teacher-search 3 huruf: " . substr($rSearch3->getContent(), 0, 220) . "\n";

$rPdf = $get('/admin/classes/print');
echo "print PDF: " . $rPdf->getStatusCode() . " " . $rPdf->headers->get('Content-Type') . "\n";
$rXls = $get('/admin/classes/export');
echo "export XLS: " . $rXls->getStatusCode() . " " . $rXls->headers->get('Content-Type') . "\n";
