<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// TKT-20261224-001: struktur rancangan turunan profesi (revisi 4).
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('families')) {
            Schema::create('families', function (Blueprint $table) {
                $table->id();
                $table->string('no_kk', 20)->unique();
                $table->string('alamat', 255)->nullable();
                $table->string('rt', 10)->nullable();
                $table->string('rw', 10)->nullable();
                $table->string('kelurahan', 100)->nullable();
                $table->string('kecamatan', 100)->nullable();
                $table->string('kabupaten_kota', 100)->nullable();
                $table->string('provinsi', 100)->nullable();
                $table->string('postal_code', 10)->nullable();
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('family_members')) {
            Schema::create('family_members', function (Blueprint $table) {
                $table->id();
                $table->foreignId('family_id')->constrained('families')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->enum('relation', ['kepala_keluarga', 'suami', 'istri', 'anak', 'wali', 'lainnya']);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->unique(['family_id', 'user_id']);
            });
        }

        if (! Schema::hasTable('person_profiles')) {
            Schema::create('person_profiles', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
                $table->string('nik', 30)->nullable();
                $table->enum('gender', ['L', 'P'])->nullable();
                $table->string('birth_place', 100)->nullable();
                $table->date('birth_date')->nullable();
                $table->string('religion', 50)->nullable();
                $table->enum('citizenship', ['WNI', 'WNA'])->default('WNI');
                $table->string('ethnicity', 50)->nullable();
                $table->string('address', 255)->nullable();
                $table->string('rt', 10)->nullable();
                $table->string('rw', 10)->nullable();
                $table->string('kelurahan', 100)->nullable();
                $table->string('kecamatan', 100)->nullable();
                $table->string('kabupaten_kota', 100)->nullable();
                $table->string('provinsi', 100)->nullable();
                $table->string('postal_code', 10)->nullable();
                $table->string('phone', 30)->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('staff_profiles')) {
            Schema::create('staff_profiles', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
                $table->string('nip', 30)->nullable();
                $table->string('nuptk', 30)->nullable();
                $table->enum('staff_category', ['pns', 'pppk', 'non_asn'])->nullable();
                $table->enum('contract_type', ['pppk_penuh', 'pppk_paruh', 'honorer', 'gtt', 'gty', 'kontrak_sekolah', 'magang', 'relawan', 'lainnya'])->nullable();
                $table->date('tmt')->nullable();
                $table->date('contract_start')->nullable();
                $table->date('contract_end')->nullable();
                $table->string('sk_number', 100)->nullable();
                $table->string('main_subject', 100)->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('student_profiles')) {
            Schema::create('student_profiles', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
                $table->string('nisn', 30)->nullable();
                $table->year('entry_year')->nullable();
                $table->string('status', 30)->nullable();
                $table->string('origin_school', 150)->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('student_guardians')) {
            Schema::create('student_guardians', function (Blueprint $table) {
                $table->id();
                $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('guardian_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->enum('relation', ['ayah', 'ibu', 'wali']);
                $table->boolean('is_primary')->default(false);
                $table->string('phone', 30)->nullable();
                $table->timestamps();
                $table->unique(['student_id', 'relation']);
            });
        }

        // Kolom baru pada profesi (nomor identitas turunan profesi)
        $profCols = collect(Schema::getColumnListing('professions'));
        if (! $profCols->contains('account_type_id')) {
            Schema::table('professions', function (Blueprint $table) {
                $table->unsignedBigInteger('account_type_id')->nullable()->after('name');
                $table->enum('form_kind', ['pegawai', 'siswa', 'orang_tua'])->default('pegawai')->after('account_type_id');
                $table->string('id_prefix', 20)->nullable()->after('form_kind');
                $table->unsignedSmallInteger('id_digits')->default(3)->after('id_prefix');
                $table->unsignedBigInteger('id_next')->default(1)->after('id_digits');
                $table->boolean('id_reset_yearly')->default(false)->after('id_next');
                $table->unsignedSmallInteger('id_year')->nullable()->after('id_reset_yearly');
            });
            // Isi default kolom baru untuk profesi yang sudah ada agar konsisten
            DB::table('professions')->whereNull('id_prefix')->update([
                'id_prefix' => DB::raw('UPPER(LEFT(code, 3))'),
                'id_digits' => 3,
                'id_next' => 1,
                'form_kind' => DB::raw("CASE WHEN code IN ('siswa') THEN 'siswa' WHEN code IN ('orang_tua') THEN 'orang_tua' ELSE 'pegawai' END"),
            ]);
            DB::table('professions')->where('code', 'siswa')->update(['id_prefix' => 'SD', 'id_digits' => 3]);
            DB::table('professions')->where('code', 'orang_tua')->update(['id_prefix' => 'OT', 'id_digits' => 3]);
        }

        // users.role agar mendukung orang tua
        DB::statement("ALTER TABLE users MODIFY role ENUM('admin','teacher','student','parent') NOT NULL");
    }

    public function down(): void
    {
        Schema::dropIfExists('student_guardians');
        Schema::dropIfExists('student_profiles');
        Schema::dropIfExists('staff_profiles');
        Schema::dropIfExists('person_profiles');
        Schema::dropIfExists('family_members');
        Schema::dropIfExists('families');
        if (collect(Schema::getColumnListing('professions'))->contains('id_year')) {
            Schema::table('professions', function (Blueprint $table) {
                $table->dropColumn(['account_type_id', 'form_kind', 'id_prefix', 'id_digits', 'id_next', 'id_reset_yearly', 'id_year']);
            });
        }
        DB::statement("ALTER TABLE users MODIFY role ENUM('admin','teacher','student') NOT NULL");
    }
};
