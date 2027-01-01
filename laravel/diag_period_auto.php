<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;

DB::beginTransaction();
try {
    // cari kelas tanpa periode active
    $cls = null;
    foreach (DB::table('classes')->pluck('id') as $cid) {
        if (! DB::table('org_periods')->where('class_id', $cid)->where('status', 'active')->exists()) { $cls = $cid; break; }
    }
    echo "kelas uji: {$cls}\n";
    $today = now('Asia/Jakarta')->toDateString();
    $pid = DB::table('org_periods')->insertGetId([
        'tenant_id' => 1, 'class_id' => $cls, 'name' => 'Uji Auto 2', 'start_date' => $today, 'end_date' => $today,
        'status' => 'draft', 'created_at' => now(), 'updated_at' => now(),
    ]);
    \App\Support\OrgService::syncPeriodsByServerTime();
    echo "hari ini -> " . DB::table('org_periods')->where('id', $pid)->value('status') . " (harus active)\n";
    DB::table('org_periods')->where('id', $pid)->update(['end_date' => now('Asia/Jakarta')->subDay()->toDateString()]);
    \App\Support\OrgService::syncPeriodsByServerTime();
    echo "lewat akhir -> " . DB::table('org_periods')->where('id', $pid)->value('status') . " (harus ended)\n";
} finally {
    DB::rollBack();
    echo "rollback\n";
}
