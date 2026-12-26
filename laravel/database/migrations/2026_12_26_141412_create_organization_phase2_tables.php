<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // --- Katalog jabatan (global per sekolah/tenant) ---
        if (!Schema::hasTable('org_positions')) {
            Schema::create('org_positions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->default(1);
                $table->string('code', 60)->unique();
                $table->string('name', 100);
                $table->text('description')->nullable();
                $table->boolean('is_core')->default(false);
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });
        }

        // --- Aktivasi jabatan per kelas ---
        if (!Schema::hasTable('org_class_positions')) {
            Schema::create('org_class_positions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->default(1);
                $table->unsignedBigInteger('class_id');
                $table->unsignedBigInteger('position_id');
                $table->boolean('is_active')->default(true);
                $table->unsignedBigInteger('activated_by')->nullable();
                $table->timestamps();
                $table->unique(['class_id', 'position_id']);
                $table->index(['class_id', 'is_active']);
            });
        }

        // --- Periode kepengurusan per kelas ---
        if (!Schema::hasTable('org_periods')) {
            Schema::create('org_periods', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->default(1);
                $table->unsignedBigInteger('class_id');
                $table->unsignedBigInteger('academic_year_id')->nullable();
                $table->string('name', 120)->nullable();
                $table->date('start_date')->nullable();
                $table->date('end_date')->nullable();
                $table->string('status', 20)->default('draft'); // draft|active|ended
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->timestamps();
                $table->index(['class_id', 'status']);
            });
        }

        // --- Keanggotaan jabatan (formal, berperiode) ---
        if (!Schema::hasTable('org_memberships')) {
            Schema::create('org_memberships', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->default(1);
                $table->unsignedBigInteger('period_id')->nullable();
                $table->unsignedBigInteger('class_id');
                $table->unsignedBigInteger('position_id');
                $table->unsignedBigInteger('student_id');
                $table->date('start_date')->nullable();
                $table->date('end_date')->nullable();
                $table->string('status', 20)->default('active'); // active|ended|revoked|resigned
                $table->unsignedBigInteger('appointed_by')->nullable();
                $table->text('appointment_reason')->nullable();
                $table->timestamps();
                $table->index(['class_id', 'status']);
                $table->index(['student_id', 'status']);
            });
        }

        // --- Pemilihan pengurus ---
        if (!Schema::hasTable('org_elections')) {
            Schema::create('org_elections', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->default(1);
                $table->unsignedBigInteger('class_id');
                $table->unsignedBigInteger('period_id')->nullable();
                $table->string('title', 180);
                $table->string('status', 20)->default('draft'); // draft|scheduled|active|closed|cancelled
                $table->dateTime('nomination_start')->nullable();
                $table->dateTime('nomination_end')->nullable();
                $table->dateTime('voting_start')->nullable();
                $table->dateTime('voting_end')->nullable();
                $table->dateTime('closed_at')->nullable();
                $table->text('cancel_reason')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
                $table->index(['class_id', 'status']);
            });
        }

        if (!Schema::hasTable('org_nominations')) {
            Schema::create('org_nominations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->default(1);
                $table->unsignedBigInteger('election_id');
                $table->unsignedBigInteger('position_id');
                $table->unsignedBigInteger('student_id');
                $table->text('reason')->nullable();
                $table->text('vision')->nullable();
                $table->text('mission')->nullable();
                $table->text('work_program')->nullable();
                $table->boolean('consent')->default(false);
                $table->string('approval_status', 20)->default('pending'); // pending|approved|rejected
                $table->unsignedBigInteger('reviewed_by')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->text('review_reason')->nullable();
                $table->timestamps();
                $table->unique(['election_id', 'position_id', 'student_id']);
                $table->index(['election_id', 'approval_status']);
            });
        }

        // Secret ballot: voter_key = HMAC; identitas pemilih TIDAK disimpan.
        if (!Schema::hasTable('org_votes')) {
            Schema::create('org_votes', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->default(1);
                $table->unsignedBigInteger('election_id');
                $table->unsignedBigInteger('position_id');
                $table->string('voter_key', 64);
                $table->unsignedBigInteger('candidate_nomination_id')->nullable(); // null = suara kosong
                $table->timestamp('submitted_at')->useCurrent();
                $table->unique(['election_id', 'position_id', 'voter_key']);
                $table->index(['election_id', 'position_id', 'candidate_nomination_id']);
            });
        }

        if (!Schema::hasTable('org_appointments')) {
            Schema::create('org_appointments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->default(1);
                $table->unsignedBigInteger('period_id')->nullable();
                $table->unsignedBigInteger('class_id');
                $table->unsignedBigInteger('position_id');
                $table->unsignedBigInteger('student_id');
                $table->unsignedBigInteger('election_id')->nullable();
                $table->string('decision_type', 30); // poll_winner|override|appointed|temporary|resigned|dismissed|handover
                $table->text('decision_reason')->nullable();
                $table->unsignedBigInteger('appointed_by')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->date('start_date')->nullable();
                $table->date('end_date')->nullable();
                $table->string('status', 20)->default('active');
                $table->timestamps();
                $table->index(['class_id', 'status']);
            });
        }

        $this->seedPositionsAndBackfill();
        $this->seedPermissions();
    }

    private function seedPositionsAndBackfill(): void
    {
        $positions = [
            ['ketua_kelas', 'Ketua Kelas', 1, 1],
            ['sekretaris', 'Sekretaris Kelas', 1, 2],
            ['bendahara', 'Bendahara Kelas', 1, 3],
            ['wakil_ketua', 'Wakil Ketua', 0, 4],
            ['seksi_kebersihan', 'Seksi Kebersihan', 0, 5],
            ['seksi_keamanan', 'Seksi Keamanan', 0, 6],
            ['seksi_perlengkapan', 'Seksi Perlengkapan', 0, 7],
            ['seksi_kegiatan', 'Seksi Kegiatan', 0, 8],
            ['seksi_kedisiplinan', 'Seksi Kedisiplinan', 0, 9],
            ['seksi_dokumentasi', 'Seksi Dokumentasi', 0, 10],
        ];
        $ids = [];
        foreach ($positions as [$code, $name, $core, $sort]) {
            $id = DB::table('org_positions')->where('code', $code)->value('id');
            if (!$id) {
                $id = DB::table('org_positions')->insertGetId([
                    'tenant_id' => 1, 'code' => $code, 'name' => $name,
                    'is_core' => $core, 'sort_order' => $sort,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            $ids[$code] = $id;
        }

        // Aktivasi jabatan inti untuk semua kelas yang ada.
        if (Schema::hasTable('classes')) {
            $coreIds = [$ids['ketua_kelas'], $ids['sekretaris'], $ids['bendahara']];
            foreach (DB::table('classes')->pluck('id') as $classId) {
                foreach ($coreIds as $pid) {
                    DB::table('org_class_positions')->insertOrIgnore([
                        'tenant_id' => 1, 'class_id' => $classId, 'position_id' => $pid,
                        'is_active' => 1, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
        }

        // Backfill memberships dari class_student_roles yang masih aktif.
        if (Schema::hasTable('class_student_roles')) {
            $map = ['ketua_kelas' => 'ketua_kelas', 'bendahara' => 'bendahara', 'sekretaris' => 'sekretaris'];
            $activeYearId = Schema::hasTable('academic_years')
                ? DB::table('academic_years')->where('is_active', 1)->value('id') : null;
            foreach (DB::table('class_student_roles')->where('status', 'active')->get() as $row) {
                $code = $map[$row->role_type] ?? null;
                if (!$code || !isset($ids[$code])) {
                    continue;
                }
                // satu periode aktif per kelas untuk backfill
                $periodId = DB::table('org_periods')
                    ->where('class_id', $row->class_id)->where('status', 'active')->value('id');
                if (!$periodId) {
                    $periodId = DB::table('org_periods')->insertGetId([
                        'tenant_id' => 1, 'class_id' => $row->class_id, 'academic_year_id' => $activeYearId,
                        'name' => 'Periode Awal (migrasi class_student_roles)', 'status' => 'active',
                        'approved_by' => $row->approved_by ?? $row->assigned_by,
                        'approved_at' => $row->approved_at ?? now(),
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
                $exists = DB::table('org_memberships')
                    ->where('class_id', $row->class_id)->where('position_id', $ids[$code])
                    ->where('student_id', $row->student_user_id)->exists();
                if (!$exists) {
                    DB::table('org_memberships')->insert([
                        'tenant_id' => 1, 'period_id' => $periodId, 'class_id' => $row->class_id,
                        'position_id' => $ids[$code], 'student_id' => $row->student_user_id,
                        'status' => 'active', 'appointed_by' => $row->assigned_by,
                        'appointment_reason' => 'Backfill dari class_student_roles',
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    private function seedPermissions(): void
    {
        if (!Schema::hasTable('permissions')) {
            return;
        }
        $perms = [
            ['organization.view', 'Lihat Organisasi Kelas'],
            ['organization.manage', 'Kelola Organisasi Kelas'],
            ['organization.position.assign', 'Tetapkan Jabatan'],
            ['organization.position.revoke', 'Cabut Jabatan'],
            ['organization.nomination.submit', 'Ajukan Pencalonan'],
            ['organization.poll.vote', 'Ikut Polling Pemilihan'],
            ['organization.poll.manage', 'Kelola Pemilihan'],
            ['organization.poll.approve', 'Sahkan Hasil Pemilihan'],
            ['organization.report.create', 'Buat Laporan Kelas'],
            ['organization.report.view_own', 'Lihat Laporan Sendiri'],
            ['organization.report.handle', 'Tangani Laporan'],
            ['organization.report.escalate', 'Eskalasi Laporan'],
            ['organization.report.view_sensitive', 'Lihat Catatan Sensitif'],
            ['organization.meeting.request', 'Minta Pertemuan'],
            ['organization.secretary.manage', 'Kelola Administrasi Sekretaris'],
            ['organization.cash.view_summary', 'Lihat Ringkasan Kas'],
            ['organization.cash.view_own_payment', 'Lihat Pembayaran Sendiri'],
            ['organization.cash.view_member_payment', 'Lihat Pembayaran Anggota'],
            ['organization.cash.record_payment', 'Catat Pembayaran Kas'],
            ['organization.cash.submit_expense', 'Ajukan Pengeluaran Kas'],
            ['organization.cash.approve_expense', 'Setujui Pengeluaran Kas'],
            ['organization.cash.realize_expense', 'Realisasikan Pengeluaran Kas'],
            ['organization.cash.reconcile', 'Rekonsiliasi Kas'],
            ['organization.audit.view', 'Lihat Audit Organisasi'],
        ];
        $permIds = [];
        foreach ($perms as [$code, $name]) {
            $id = DB::table('permissions')->where('code', $code)->value('id');
            if (!$id) {
                $id = DB::table('permissions')->insertGetId([
                    'code' => $code, 'name' => $name, 'module' => 'organization',
                    'is_super_only' => 0, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            $permIds[$code] = $id;
        }

        if (Schema::hasTable('role_permissions') && Schema::hasTable('roles')) {
            $grants = [
                'wali_kelas' => ['organization.view', 'organization.manage', 'organization.position.assign', 'organization.position.revoke', 'organization.poll.manage', 'organization.poll.approve', 'organization.report.handle', 'organization.report.escalate', 'organization.cash.view_summary', 'organization.cash.view_member_payment', 'organization.cash.approve_expense', 'organization.cash.reconcile', 'organization.audit.view'],
                'guru_bk' => ['organization.view', 'organization.report.handle', 'organization.report.escalate', 'organization.report.view_sensitive', 'organization.meeting.request', 'organization.cash.view_summary'],
                'wakil_kepala_sekolah' => ['organization.view', 'organization.report.handle', 'organization.report.escalate', 'organization.cash.view_summary', 'organization.audit.view'],
                'kepala_sekolah' => ['organization.view', 'organization.report.handle', 'organization.report.escalate', 'organization.cash.view_summary', 'organization.audit.view'],
                'guru' => ['organization.view'],
            ];
            foreach ($grants as $roleCode => $codes) {
                $roleId = DB::table('roles')->where('code', $roleCode)->value('id');
                if (!$roleId) {
                    continue;
                }
                foreach ($codes as $code) {
                    if (!isset($permIds[$code])) {
                        continue;
                    }
                    $exists = DB::table('role_permissions')
                        ->where('role_id', $roleId)->where('permission_id', $permIds[$code])->exists();
                    if (!$exists) {
                        DB::table('role_permissions')->insert([
                            'role_id' => $roleId, 'permission_id' => $permIds[$code],
                            'created_at' => now(), 'updated_at' => now(),
                        ]);
                    }
                }
            }
        }
    }

    public function down(): void
    {
        foreach (['org_appointments', 'org_votes', 'org_nominations', 'org_elections', 'org_memberships', 'org_periods', 'org_class_positions', 'org_positions'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
