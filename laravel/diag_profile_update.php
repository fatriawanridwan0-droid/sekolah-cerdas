<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

$user = \App\Models\User::find(15); // admin -> has staff_profiles? check
Auth::setUser($user);
$before = DB::table('person_profiles')->where('user_id', 15)->first();
echo "sebelum person_notes: " . var_export($before->notes ?? null, true) . "\n";

DB::beginTransaction();
try {
    $payload = [
        'identifier' => $user->identifier,
        'full_name' => $user->full_name,
        'username' => $user->username,
        'email' => $user->email,
        'phone' => '08123456789',
        'nik' => '1234567890123456',
        'gender' => 'L',
        'birth_place' => 'Bandar Lampung',
        'birth_date' => '1990-01-01',
        'religion' => 'Islam',
        'citizenship' => 'WNI',
        'ethnicity' => 'Jawa',
        'address' => 'Jl. Contoh No. 1',
        'rt' => '01', 'rw' => '02',
        'kelurahan' => 'Kelurahan', 'kecamatan' => 'Kecamatan',
        'kabupaten_kota' => 'Bandar Lampung', 'provinsi' => 'Lampung', 'postal_code' => '35100',
        'person_phone' => '08199999999',
        'person_notes' => 'Catatan uji profil',
        'nip' => '198901012020011001',
        'staff_notes' => 'Catatan uji pegawai',
    ];
    $req = Request::create('/account/profile', 'POST', $payload);
    $req->setUserResolver(function () use ($user) { return $user; });
    $controller = new \App\Http\Controllers\Shared\AccountProfileController();
    $resp = $controller->update($req);
    echo "status: " . $resp->getStatusCode() . "\n";
    $after = DB::table('person_profiles')->where('user_id', 15)->first();
    echo "sesudah person_notes: " . var_export($after->notes ?? null, true) . "\n";
    echo "sesudah person_phone: " . var_export($after->phone ?? null, true) . "\n";
    $staff = DB::table('staff_profiles')->where('user_id', 15)->first();
    echo "staff_profiles ada: " . var_export((bool) $staff, true) . " nip=" . ($staff->nip ?? '-') . "\n";
} catch (\Throwable $e) {
    echo "EXC: " . get_class($e) . ': ' . substr($e->getMessage(), 0, 250) . "\n";
} finally {
    DB::rollBack();
    echo "transaksi di-rollback\n";
}
