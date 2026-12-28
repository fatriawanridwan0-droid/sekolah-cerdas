<?php
/**
 * Sinkronkan tabel legacy (dibuat manual/SQL lama) dengan skema migration terbaru.
 * Idempoten: hanya menambah kolom/index yang belum ada. Tidak menghapus apa pun.
 */
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

function addColumnIfMissing(string $table, string $column, callable $definition): void
{
    if (Schema::hasColumn($table, $column)) {
        echo "  [skip] {$table}.{$column} sudah ada\n";
        return;
    }
    Schema::table($table, fn (Blueprint $t) => $definition($t));
    echo "  [+] {$table}.{$column} ditambahkan\n";
}

echo "=== 1. class_teacher_access ===\n";
addColumnIfMissing('class_teacher_access', 'invited_by', fn (Blueprint $t) => $t->unsignedBigInteger('invited_by')->nullable());
addColumnIfMissing('class_teacher_access', 'access_type', fn (Blueprint $t) => $t->string('access_type', 20)->default('collaborator')->after('teacher_id'));
addColumnIfMissing('class_teacher_access', 'accepted_at', fn (Blueprint $t) => $t->timestamp('accepted_at')->nullable());
if (! Schema::hasIndex('class_teacher_access', 'class_teacher_access_class_id_teacher_id_unique')) {
    Schema::table('class_teacher_access', fn (Blueprint $t) => $t->unique(['class_id', 'teacher_id']));
    echo "  [+] unique(class_id, teacher_id) ditambahkan\n";
} else {
    echo "  [skip] unique sudah ada\n";
}
if (! Schema::hasIndex('class_teacher_access', 'class_teacher_access_teacher_id_status_index')) {
    Schema::table('class_teacher_access', fn (Blueprint $t) => $t->index(['teacher_id', 'status']));
    echo "  [+] index(teacher_id, status) ditambahkan\n";
} else {
    echo "  [skip] index sudah ada\n";
}

echo "\n=== 2. class_duty_schedules ===\n";
addColumnIfMissing('class_duty_schedules', 'created_by', fn (Blueprint $t) => $t->unsignedBigInteger('created_by')->nullable());
addColumnIfMissing('class_duty_schedules', 'reviewed_by', fn (Blueprint $t) => $t->unsignedBigInteger('reviewed_by')->nullable());
addColumnIfMissing('class_duty_schedules', 'reviewed_at', fn (Blueprint $t) => $t->timestamp('reviewed_at')->nullable());

// status lama: enum('draft','published','archived') -> varchar agar mendukung 'pending'/'superseded'
$col = collect(DB::select("SHOW COLUMNS FROM class_duty_schedules WHERE Field = 'status'"))->first();
if ($col && str_starts_with(strtolower((string) $col->Type), 'enum')) {
    DB::statement("ALTER TABLE class_duty_schedules MODIFY status VARCHAR(20) NOT NULL DEFAULT 'pending'");
    echo "  [+] status diubah enum -> varchar(20) default 'pending'\n";
} else {
    echo "  [skip] status sudah varchar (".($col->Type ?? '?').")\n";
}

echo "\n=== 3. library_upload_jobs ===\n";
addColumnIfMissing('library_upload_jobs', 'temp_path', fn (Blueprint $t) => $t->string('temp_path')->nullable());
addColumnIfMissing('library_upload_jobs', 'book_type', fn (Blueprint $t) => $t->string('book_type', 20)->default('digital'));
addColumnIfMissing('library_upload_jobs', 'metadata', fn (Blueprint $t) => $t->json('metadata')->nullable());
addColumnIfMissing('library_upload_jobs', 'error', fn (Blueprint $t) => $t->text('error')->nullable());
addColumnIfMissing('library_upload_jobs', 'book_id', fn (Blueprint $t) => $t->unsignedBigInteger('book_id')->nullable());

echo "\nSELESAI.\n";
