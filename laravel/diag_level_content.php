<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

$http = $app->make(HttpKernel::class);
$admin = \App\Models\User::find(15);

// buat PNG uji
$png = storage_path('app/level_test.png');
$im = imagecreatetruecolor(60, 30);
imagefilledrectangle($im, 0, 0, 59, 29, imagecolorallocate($im, 60, 160, 60));
imagepng($im, $png);
imagedestroy($im);

Auth::setUser($admin);
DB::beginTransaction();
try {
    $file = new UploadedFile($png, 'level.png', 'image/png', null, true);
    $req = Request::create('/admin/sekolah/1/level-contents', 'POST', [
        'level_code' => 'SD',
        'display_target' => 'siswa',
        'level_title' => 'Banner Level SD',
        'level_body' => 'Konten khusus siswa SD',
    ], [], ['level_image' => $file]);
    $req->setUserResolver(fn () => $admin);
    $ctrl = new \App\Http\Controllers\Admin\SekolahController();
    $resp = $ctrl->storeLevelContent($req, 1);
    $row = DB::table('school_level_contents')->latest('id')->first();
    echo "tersimpan: level={$row->level_code} target={$row->display_target} title={$row->title} img={$row->image_path}\n";

    // render /student sebagai siswa 6 (kelas 5A = SD)
    $student = \App\Models\User::find(6);
    Auth::setUser($student);
    $r1 = $http->handle(Request::create('/student', 'GET'));
    $c1 = $r1->getContent();
    echo "siswa SD melihat banner: " . (str_contains($c1, 'Banner Level SD') ? 'YA' : 'TIDAK') . " | status=" . $r1->getStatusCode() . "\n";

    // render /student sebagai siswa 9 (kelas 8A = SMP)
    $studentSMP = \App\Models\User::find(9);
    Auth::setUser($studentSMP);
    $r2 = $http->handle(Request::create('/student', 'GET'));
    echo "siswa SMP melihat banner SD: " . (str_contains($r2->getContent(), 'Banner Level SD') ? 'YA (salah)' : 'TIDAK (benar)') . "\n";

    // render /teacher sebagai guru 1044 (wali 5A = SD) dengan target siswa -> tidak tampil
    $teacher = \App\Models\User::find(1044);
    Auth::setUser($teacher);
    $r3 = $http->handle(Request::create('/teacher', 'GET'));
    echo "guru melihat banner target siswa: " . (str_contains($r3->getContent(), 'Banner Level SD') ? 'YA (salah)' : 'TIDAK (benar)') . " | status=" . $r3->getStatusCode() . "\n";

    // ubah target ke semua -> guru SD melihatnya
    DB::table('school_level_contents')->where('id', $row->id)->update(['display_target' => 'semua']);
    Auth::setUser($teacher);
    $r4 = $http->handle(Request::create('/teacher', 'GET'));
    echo "guru SD dengan target semua: " . (str_contains($r4->getContent(), 'Banner Level SD') ? 'YA' : 'TIDAK') . "\n";
} catch (\Throwable $e) {
    echo "EXC: " . get_class($e) . ': ' . substr($e->getMessage(), 0, 250) . "\n";
} finally {
    DB::rollBack();
    @unlink($png);
    echo "transaksi di-rollback\n";
}
