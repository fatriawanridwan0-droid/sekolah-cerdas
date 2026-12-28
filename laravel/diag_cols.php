<?php
// Diagnostic: cek kolom/tabel yang dibutuhkan migration pending
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

function cols($t) {
    return Schema::hasTable($t) ? array_column(DB::select("SHOW COLUMNS FROM `$t`"), 'Field') : null;
}

$checks = [
    'users' => ['username', 'phone'],
    'student_profiles' => ['nis', 'nisn'],
    'staff_profiles' => ['nip'],
    'library_books' => ['target_classes', 'synopsis', 'cover_path'],
    'cash_expenditures' => ['id', 'cash_fee_plan_id', 'student_id', 'teacher_id', 'title', 'description', 'amount', 'expenditure_date', 'status', 'approved_by'],
];
foreach ($checks as $t => $want) {
    $c = cols($t);
    if ($c === null) { echo "TABEL {$t}: TIDAK ADA\n"; continue; }
    $missing = array_diff($want, $c);
    echo "TABEL {$t}: ".(empty($missing) ? "LENGKAP (kolom target ada)" : "KURANG: ".implode(', ', $missing))."\n";
}

foreach (['cash_journal','cash_payment_methods','library_upload_jobs','menus','group_menu',
          'org_positions','org_memberships','org_elections','org_periods','org_nominations','org_votes',
          'org_appointments','org_class_positions','org_membership_substitutions','org_membership_suspensions',
          'school_organizations','school_organization_memberships','class_duty_assignments',
          'student_reports','school_organization_advisors'] as $t) {
    echo (Schema::hasTable($t) ? "[ADA]   " : "[KURANG] ") . $t . "\n";
}

echo "\n=== roles user (STAF001 / id 1044) ===\n";
foreach (DB::table('role_user')->get() as $ru) {
    $role = DB::table('roles')->where('id', $ru->role_id)->value('code');
    echo "  user {$ru->user_id} -> role {$role}\n";
}
