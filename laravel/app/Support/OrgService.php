<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class OrgService
{
    /** Map kode jabatan baru -> role_type lama di class_student_roles (kompatibilitas). */
    public const LEGACY_MAP = [
        'ketua_kelas' => 'ketua_kelas',
        'sekretaris' => 'sekretaris',
        'bendahara' => 'bendahara',
    ];

    public static function isHomeroom(int $teacherId, int $classId): bool
    {
        return DB::table('classes as c')
            ->where('c.id', $classId)
            ->where(function ($query) use ($teacherId) {
                $query->where('c.homeroom_teacher_id', $teacherId)
                    ->orWhereExists(function ($assignment) use ($teacherId) {
                        $assignment->selectRaw('1')
                            ->from('class_teacher_access as cta')
                            ->whereColumn('cta.class_id', 'c.id')
                            ->where('cta.teacher_id', $teacherId)
                            ->where('cta.status', 'accepted');
                    });
            })
            ->exists();
    }

    public static function homeroomClasses(int $teacherId)
    {
        $linkedClassIds = DB::table('class_teacher_access')
            ->where('teacher_id', $teacherId)
            ->where('status', 'accepted')
            ->pluck('class_id');

        return DB::table('classes')
            ->where(function ($query) use ($teacherId, $linkedClassIds) {
                $query->where('homeroom_teacher_id', $teacherId)
                    ->orWhereIn('id', $linkedClassIds);
            })
            ->orderBy('name')
            ->get();
    }

    public static function activePeriodId(int $classId): ?int
    {
        $id = DB::table('org_periods')->where('class_id', $classId)->where('status', 'active')->value('id');
        return $id ? (int) $id : null;
    }

    public static function currentMemberships(int $classId)
    {
        self::expireDueSubstitutions($classId);
        $today = now()->toDateString();

        return DB::table('org_memberships as m')
            ->where('m.class_id', $classId)
            ->where('m.status', 'active')
            ->where(fn ($query) => $query->whereNull('m.start_date')->orWhereDate('m.start_date', '<=', $today))
            ->where(fn ($query) => $query->whereNull('m.end_date')->orWhereDate('m.end_date', '>=', $today))
            ->where(function ($query) {
                $query->whereNull('m.period_id')->orWhereExists(function ($period) {
                    $period->selectRaw('1')
                        ->from('org_periods as p')
                        ->whereColumn('p.id', 'm.period_id')
                        ->where('p.status', 'active');
                });
            });
    }

    public static function substitutePosition(
        int $classId,
        int $positionId,
        int $originalMembershipId,
        int $substituteStudentId,
        string $durationType,
        int $durationValue,
        int $actorId
    ): int {
        if (!in_array($durationType, ['day', 'week', 'month'], true) || $durationValue < 1 || $durationValue > 365) {
            throw new OrgException('Durasi pengganti tidak valid.');
        }

        return DB::transaction(function () use ($classId, $positionId, $originalMembershipId, $substituteStudentId, $durationType, $durationValue, $actorId) {
            $original = self::currentMemberships($classId)
                ->where('m.id', $originalMembershipId)
                ->where('m.position_id', $positionId)
                ->lockForUpdate()
                ->first();

            if (!$original) {
                throw new OrgException('Pemegang jabatan aktif tidak ditemukan.');
            }

            if (self::currentMemberships($classId)
                ->where('m.position_id', $positionId)
                ->where('m.id', '!=', $originalMembershipId)
                ->exists()) {
                throw new OrgException('Posisi memiliki lebih dari satu pemegang aktif. Periksa data keanggotaan sebelum menetapkan pengganti.');
            }

            if (DB::table('org_membership_substitutions')
                ->where('original_membership_id', $originalMembershipId)
                ->where('status', 'active')
                ->exists()) {
                throw new OrgException('Jabatan ini sudah memiliki pengganti aktif.');
            }

            $student = DB::table('users')
                ->where('id', $substituteStudentId)
                ->where('role', 'student')
                ->where('class_id', $classId)
                ->where('is_active', 1)
                ->first();

            if (!$student || $substituteStudentId === (int) $original->student_id) {
                throw new OrgException('Siswa pengganti harus siswa aktif lain di kelas ini.');
            }

            if (!self::positionActiveForClass($classId, $positionId)) {
                throw new OrgException('Posisi tidak aktif untuk kelas ini.');
            }

            $expiresAt = match ($durationType) {
                'day' => now()->addDays($durationValue),
                'week' => now()->addWeeks($durationValue),
                'month' => now()->addMonths($durationValue),
            };
            $today = now()->toDateString();
            $code = DB::table('org_positions')->where('id', $positionId)->value('code');

            DB::table('org_memberships')->where('id', $originalMembershipId)
                // Keep the original history row but suspend its active role until expiry.
                ->update(['status' => 'suspended', 'updated_at' => now()]);

            $substituteMembershipId = DB::table('org_memberships')->insertGetId([
                'tenant_id' => $original->tenant_id,
                'period_id' => $original->period_id,
                'class_id' => $classId,
                'position_id' => $positionId,
                'student_id' => $substituteStudentId,
                'start_date' => $today,
                'status' => 'active',
                'appointed_by' => $actorId,
                'appointment_reason' => "Pengganti sementara hingga {$expiresAt->toDateTimeString()}",
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $substitutionId = DB::table('org_membership_substitutions')->insertGetId([
                'tenant_id' => $original->tenant_id,
                'class_id' => $classId,
                'position_id' => $positionId,
                'original_membership_id' => $originalMembershipId,
                'substitute_membership_id' => $substituteMembershipId,
                'expires_at' => $expiresAt,
                'status' => 'active',
                'created_by' => $actorId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $legacyType = self::LEGACY_MAP[$code] ?? null;
            if ($legacyType) {
                DB::table('class_student_roles')
                    ->where('class_id', $classId)
                    ->where('student_user_id', $original->student_id)
                    ->where('role_type', $legacyType)
                    ->where('status', 'active')
                    ->update(['status' => 'ended', 'updated_at' => now()]);

                DB::table('class_student_roles')->updateOrInsert(
                    ['class_id' => $classId, 'student_user_id' => $substituteStudentId, 'role_type' => $legacyType],
                    ['status' => 'active', 'assigned_by' => $actorId, 'approved_by' => $actorId, 'approved_at' => now(), 'updated_at' => now(), 'created_at' => now()]
                );
            }

            DB::table('org_appointments')->insert([
                'tenant_id' => $original->tenant_id,
                'period_id' => $original->period_id,
                'class_id' => $classId,
                'position_id' => $positionId,
                'student_id' => $substituteStudentId,
                'decision_type' => 'temporary',
                'decision_reason' => "Menggantikan membership #{$originalMembershipId}",
                'appointed_by' => $actorId,
                'approved_at' => now(),
                'start_date' => $today,
                'end_date' => $expiresAt->toDateString(),
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $substitutionId;
        });
    }

    public static function expireDueSubstitutions(?int $classId = null): int
    {
        $query = DB::table('org_membership_substitutions')
            ->where('status', 'active')
            ->where('expires_at', '<=', now())
            ->orderBy('id')
            ->limit(500);

        if ($classId !== null) {
            $query->where('class_id', $classId);
        }

        $expiredCount = 0;
        foreach ($query->pluck('id') as $substitutionId) {
            if (self::completeSubstitution((int) $substitutionId)) {
                $expiredCount++;
            }
        }

        return $expiredCount;
    }

    private static function completeSubstitution(int $substitutionId): bool
    {
        return DB::transaction(function () use ($substitutionId) {
            $substitution = DB::table('org_membership_substitutions')
                ->where('id', $substitutionId)
                ->lockForUpdate()
                ->first();

            if (!$substitution || $substitution->status !== 'active' || $substitution->expires_at > now()->toDateTimeString()) {
                return false;
            }

            $original = DB::table('org_memberships')->where('id', $substitution->original_membership_id)->first();
            $replacement = DB::table('org_memberships')->where('id', $substitution->substitute_membership_id)->first();
            $today = now()->toDateString();
            $periodActive = !$original || !$original->period_id
                || DB::table('org_periods')->where('id', $original->period_id)->where('status', 'active')->exists();
            $originalInDateRange = $original
                && (!$original->end_date || $original->end_date >= $today);
            $restoreOriginal = $original
                && $original->status === 'suspended'
                && $periodActive
                && $originalInDateRange;

            if ($replacement && $replacement->status === 'active') {
                DB::table('org_memberships')->where('id', $replacement->id)
                    ->update(['status' => 'ended', 'end_date' => $today, 'updated_at' => now()]);
            }

            if ($original && $original->status === 'suspended') {
                DB::table('org_memberships')->where('id', $original->id)
                    ->update([
                        'status' => $restoreOriginal ? 'active' : 'ended',
                        'end_date' => $restoreOriginal ? $original->end_date : ($original->end_date ?: $today),
                        'updated_at' => now(),
                    ]);
            }

            DB::table('org_membership_substitutions')->where('id', $substitutionId)
                ->update(['status' => 'completed', 'updated_at' => now()]);

            $code = DB::table('org_positions')->where('id', $substitution->position_id)->value('code');
            $legacyType = self::LEGACY_MAP[$code] ?? null;
            if ($legacyType && $replacement) {
                DB::table('class_student_roles')
                    ->where('class_id', $substitution->class_id)
                    ->where('student_user_id', $replacement->student_id)
                    ->where('role_type', $legacyType)
                    ->where('status', 'active')
                    ->update(['status' => 'ended', 'updated_at' => now()]);
            }
            if ($legacyType && $restoreOriginal) {
                DB::table('class_student_roles')->updateOrInsert(
                    ['class_id' => $substitution->class_id, 'student_user_id' => $original->student_id, 'role_type' => $legacyType],
                    ['status' => 'active', 'assigned_by' => $original->appointed_by, 'approved_by' => $original->appointed_by, 'approved_at' => now(), 'updated_at' => now(), 'created_at' => now()]
                );
            }

            if ($replacement) {
                DB::table('org_appointments')
                    ->where('class_id', $substitution->class_id)
                    ->where('position_id', $substitution->position_id)
                    ->where('student_id', $replacement->student_id)
                    ->where('decision_type', 'temporary')
                    ->where('status', 'active')
                    ->update(['status' => 'ended', 'end_date' => $today, 'updated_at' => now()]);
            }

            Notify::sendMany(
                array_filter([$original->student_id ?? null, $replacement->student_id ?? null]),
                'Masa jabatan pengganti berakhir',
                'Masa jabatan sementara telah berakhir dan perubahan peran kelas telah diperbarui.',
                '/student/organization',
                'role_assignment',
                ['class_id' => $substitution->class_id, 'position_id' => $substitution->position_id]
            );

            return true;
        });
    }

    public static function hasActiveMembership(int $studentId, int $classId, string $positionCode): bool
    {
        $pid = self::positionIdByCode($positionCode);
        if (!$pid) {
            return false;
        }
        return self::currentMemberships($classId)
            ->where('m.student_id', $studentId)
            ->where('m.position_id', $pid)
            ->exists();
    }

    public static function positionIdByCode(string $positionCode): ?int
    {
        $id = DB::table('org_positions')->where('code', $positionCode)->value('id');
        return $id ? (int) $id : null;
    }

    /**
     * Tetapkan jabatan: akhiri pemegang lama posisi yang sama, tulis membership
     * formal + appointment, dan sinkronkan class_student_roles — satu transaksi.
     */
    public static function appoint(int $classId, int $positionId, int $studentId, int $actorId, string $decisionType, ?string $reason = null, ?int $electionId = null): int
    {
        return DB::transaction(function () use ($classId, $positionId, $studentId, $actorId, $decisionType, $reason, $electionId) {
            $periodId = self::activePeriodId($classId);
            $today = now()->toDateString();
            $code = DB::table('org_positions')->where('id', $positionId)->value('code');

            DB::table('org_memberships')
                ->where('class_id', $classId)->where('position_id', $positionId)->whereIn('status', ['active', 'suspended'])
                ->update(['status' => 'ended', 'end_date' => $today, 'updated_at' => now()]);
            DB::table('org_membership_substitutions')
                ->where('class_id', $classId)->where('position_id', $positionId)->where('status', 'active')
                ->update(['status' => 'completed', 'updated_at' => now()]);
            DB::table('org_appointments')
                ->where('class_id', $classId)->where('position_id', $positionId)->where('status', 'active')
                ->update(['status' => 'ended', 'end_date' => $today, 'updated_at' => now()]);

            $legacyType = self::LEGACY_MAP[$code] ?? null;
            if ($legacyType) {
                DB::table('class_student_roles')
                    ->where('class_id', $classId)->where('role_type', $legacyType)->where('status', 'active')
                    ->update(['status' => 'ended', 'updated_at' => now()]);
            }

            $membershipId = DB::table('org_memberships')->insertGetId([
                'tenant_id' => 1, 'period_id' => $periodId, 'class_id' => $classId,
                'position_id' => $positionId, 'student_id' => $studentId,
                'start_date' => $today, 'status' => 'active',
                'appointed_by' => $actorId, 'appointment_reason' => $reason,
                'created_at' => now(), 'updated_at' => now(),
            ]);

            if ($legacyType) {
                DB::table('class_student_roles')->updateOrInsert(
                    ['class_id' => $classId, 'student_user_id' => $studentId, 'role_type' => $legacyType],
                    ['status' => 'active', 'assigned_by' => $actorId, 'approved_by' => $actorId, 'approved_at' => now(), 'updated_at' => now(), 'created_at' => now()]
                );
            }

            DB::table('org_appointments')->insert([
                'tenant_id' => 1, 'period_id' => $periodId, 'class_id' => $classId,
                'position_id' => $positionId, 'student_id' => $studentId, 'election_id' => $electionId,
                'decision_type' => $decisionType, 'decision_reason' => $reason,
                'appointed_by' => $actorId, 'approved_at' => now(),
                'start_date' => $today, 'status' => 'active',
                'created_at' => now(), 'updated_at' => now(),
            ]);

            return $membershipId;
        });
    }

    public static function revokeMembership(int $membershipId, int $actorId, string $decisionType, ?string $reason = null): void
    {
        DB::transaction(function () use ($membershipId, $actorId, $decisionType, $reason) {
            $m = DB::table('org_memberships')->where('id', $membershipId)->first();
            if (!$m) {
                return;
            }
            $today = now()->toDateString();

            $substitution = DB::table('org_membership_substitutions')
                ->where('substitute_membership_id', $membershipId)
                ->where('status', 'active')
                ->lockForUpdate()
                ->first();

            if ($substitution) {
                $original = DB::table('org_memberships')->where('id', $substitution->original_membership_id)->first();
                $periodActive = !$original || !$original->period_id
                    || DB::table('org_periods')->where('id', $original->period_id)->where('status', 'active')->exists();
                $restoreOriginal = $original
                    && $original->status === 'suspended'
                    && $periodActive
                    && (!$original->end_date || $original->end_date >= $today);

                DB::table('org_membership_substitutions')->where('id', $substitution->id)
                    ->update(['status' => 'cancelled', 'updated_at' => now()]);
                if ($original && $original->status === 'suspended') {
                    DB::table('org_memberships')->where('id', $original->id)
                        ->update([
                            'status' => $restoreOriginal ? 'active' : 'ended',
                            'end_date' => $restoreOriginal ? $original->end_date : ($original->end_date ?: $today),
                            'updated_at' => now(),
                        ]);
                }

                $originalCode = DB::table('org_positions')->where('id', $m->position_id)->value('code');
                $originalLegacyType = self::LEGACY_MAP[$originalCode] ?? null;
                if ($originalLegacyType && $restoreOriginal) {
                    DB::table('class_student_roles')->updateOrInsert(
                        ['class_id' => $m->class_id, 'student_user_id' => $original->student_id, 'role_type' => $originalLegacyType],
                        ['status' => 'active', 'assigned_by' => $original->appointed_by, 'approved_by' => $original->appointed_by, 'approved_at' => now(), 'updated_at' => now(), 'created_at' => now()]
                    );
                }

                DB::table('org_appointments')
                    ->where('class_id', $m->class_id)
                    ->where('position_id', $m->position_id)
                    ->where('student_id', $m->student_id)
                    ->where('decision_type', 'temporary')
                    ->where('status', 'active')
                    ->update(['status' => 'ended', 'end_date' => $today, 'updated_at' => now()]);
            }

            DB::table('org_memberships')->where('id', $membershipId)
                ->update(['status' => $decisionType === 'resigned' ? 'resigned' : 'revoked', 'end_date' => $today, 'updated_at' => now()]);

            $code = DB::table('org_positions')->where('id', $m->position_id)->value('code');
            $legacyType = self::LEGACY_MAP[$code] ?? null;
            if ($legacyType) {
                DB::table('class_student_roles')
                    ->where('class_id', $m->class_id)->where('student_user_id', $m->student_id)
                    ->where('role_type', $legacyType)->where('status', 'active')
                    ->update(['status' => 'ended', 'updated_at' => now()]);
            }

            DB::table('org_appointments')->insert([
                'tenant_id' => 1, 'period_id' => $m->period_id, 'class_id' => $m->class_id,
                'position_id' => $m->position_id, 'student_id' => $m->student_id,
                'decision_type' => $decisionType, 'decision_reason' => $reason,
                'appointed_by' => $actorId, 'approved_at' => now(),
                'end_date' => $today, 'status' => 'ended',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        });
    }

    public static function voterKey(int $electionId, int $positionId, int $studentId): string
    {
        $secret = (string) config('app.key');
        return hash_hmac('sha256', $electionId . '|' . $positionId . '|' . $studentId, $secret);
    }

    // ================= Fase 4: layanan kelola posisi & periode =================

    public static function positionCatalog()
    {
        return DB::table('org_positions')->orderBy('sort_order')->get();
    }

    public static function classPositionRows(int $classId)
    {
        return DB::table('org_positions as p')
            ->leftJoin('org_class_positions as ocp', function ($join) use ($classId) {
                $join->on('ocp.position_id', '=', 'p.id')->where('ocp.class_id', '=', $classId);
            })
            ->orderBy('p.sort_order')
            ->select(
                'p.id as position_id',
                'p.code',
                DB::raw('COALESCE(ocp.name_override, p.name) as name'),
                'p.is_core',
                DB::raw('COALESCE(ocp.is_active, p.is_core) as is_active')
            )
            ->get();
    }

    public static function positionActiveForClass(int $classId, int $positionId): bool
    {
        $row = DB::table('org_class_positions')->where('class_id', $classId)->where('position_id', $positionId)->first();
        if ($row) {
            return (bool) $row->is_active;
        }

        return (bool) DB::table('org_positions')->where('id', $positionId)->value('is_core');
    }

    public static function setPositionActive(int $classId, int $positionId, bool $isActive, ?int $actorId = null): void
    {
        $exists = DB::table('org_class_positions')->where('class_id', $classId)->where('position_id', $positionId)->exists();
        if (!$exists) {
            DB::table('org_class_positions')->insert([
                'tenant_id' => 1, 'class_id' => $classId, 'position_id' => $positionId,
                'is_active' => $isActive ? 1 : 0, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        DB::table('org_class_positions')->where('class_id', $classId)->where('position_id', $positionId)
            ->update(['is_active' => $isActive ? 1 : 0, 'updated_at' => now()]);

        if (!$isActive) {
            foreach (DB::table('org_memberships')->where('class_id', $classId)->where('position_id', $positionId)->where('status', 'active')->pluck('id') as $mid) {
                self::revokeMembership((int) $mid, $actorId ?? 0, 'revoked', 'Posisi tidak aktif');
            }
            DB::table('org_membership_substitutions')
                ->where('class_id', $classId)->where('position_id', $positionId)->where('status', 'active')
                ->update(['status' => 'cancelled', 'updated_at' => now()]);
            DB::table('org_memberships')
                ->where('class_id', $classId)
                ->where('position_id', $positionId)
                ->whereIn('status', ['active', 'suspended'])
                ->update(['status' => 'revoked', 'end_date' => now()->toDateString(), 'updated_at' => now()]);
            DB::table('org_appointments')
                ->where('class_id', $classId)
                ->where('position_id', $positionId)
                ->where('status', 'active')
                ->update(['status' => 'ended', 'end_date' => now()->toDateString(), 'updated_at' => now()]);
            $legacyType = self::LEGACY_MAP[DB::table('org_positions')->where('id', $positionId)->value('code')] ?? null;
            if ($legacyType) {
                DB::table('class_student_roles')->where('class_id', $classId)
                    ->where('role_type', $legacyType)->where('status', 'active')
                    ->update(['status' => 'ended', 'updated_at' => now()]);
            }
        }
    }

    public static function assignPosition(int $classId, int $positionId, int $studentId, ?int $actorId = null, ?string $reason = null): int
    {
        $position = DB::table('org_positions')->where('id', $positionId)->first();
        if (!$position) { throw new OrgException("Posisi tidak ditemukan."); }
        if (!self::positionActiveForClass($classId, $positionId)) { throw new OrgException("Posisi tidak aktif untuk kelas ini."); }
        $student = DB::table('users')->where('id', $studentId)->first();
        if (!$student || $student->role !== 'student' || (int) $student->class_id !== (int) $classId) { throw new OrgException("Siswa tidak anggota kelas ini."); }
        if (self::hasActiveMembership($studentId, $classId, $position->code)) { throw new OrgException("Siswa sudah memegang posisi ini."); }
        if (self::currentMemberships($classId)->where('m.position_id', $positionId)->exists()) { throw new OrgException("Posisi sudah dipenuhi oleh siswa lain."); }
        return self::appoint($classId, $positionId, $studentId, $actorId ?? 0, 'appointed', $reason, null);
    }

    public static function findPositionMembership(int $classId, int $positionId, int $studentId)
    {
        return DB::table('org_memberships')->where('class_id', $classId)->where('position_id', $positionId)->where('student_id', $studentId)->first();
    }

    public static function revokePosition(int $classId, int $positionId, int $studentId, ?int $actorId = null, ?string $reason = null): void
    {
        $m = self::currentMemberships($classId)
            ->where('m.position_id', $positionId)
            ->where('m.student_id', $studentId)
            ->first();
        if (!$m) { throw new OrgException("Tidak ditemukan keanggotaan aktif untuk posisi ini."); }
        self::revokeMembership((int) $m->id, $actorId ?? 0, 'revoked', $reason);
    }

    public static function createPeriod(int $classId, ?string $name, ?string $start, ?string $end): int
    {
        if (self::activePeriodId($classId)) { throw new OrgException("Kelas sudah memiliki periode aktif."); }
        if ($start && $end && $end < $start) { throw new OrgException("Tanggal akhir harus >= tanggal awal."); }
        return DB::table('org_periods')->insertGetId([
            'tenant_id' => 1, 'class_id' => $classId, 'name' => $name ?: 'Periode Kelas',
            'start_date' => $start, 'end_date' => $end, 'status' => 'draft',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public static function activatePeriod(int $periodId, ?int $actorId = null): void
    {
        $p = DB::table('org_periods')->where('id', $periodId)->first();
        if (!$p) { throw new OrgException("Periode tidak ditemukan."); }
        if ($p->status !== 'draft') { throw new OrgException("Hanya periode draft yang dapat diaktifkan."); }
        DB::transaction(function () use ($periodId, $p) {
            $conflict = DB::table('org_periods')->where('class_id', $p->class_id)->where('id', '!=', $periodId)->where('status', 'active')->exists();
            if ($conflict) { throw new OrgException("Kelas sudah memiliki periode aktif."); }
            DB::table('org_periods')->where('id', $periodId)->update(['status' => 'active', 'approved_by' => $actorId ?? 0, 'approved_at' => now(), 'updated_at' => now()]);
        });
    }

    public static function endPeriod(int $periodId): void
    {
        $p = DB::table('org_periods')->where('id', $periodId)->first();
        if (!$p) { throw new OrgException("Periode tidak ditemukan."); }
        if ($p->status !== 'active') { throw new OrgException("Hanya periode aktif yang dapat diakhiri."); }
        DB::transaction(function () use ($periodId, $p) {
            $substitutions = DB::table('org_membership_substitutions as s')
                ->join('org_memberships as original', 'original.id', '=', 's.original_membership_id')
                ->join('org_memberships as replacement', 'replacement.id', '=', 's.substitute_membership_id')
                ->where('s.class_id', $p->class_id)
                ->where('s.status', 'active')
                ->where('original.period_id', $periodId)
                ->select('s.*', 'original.student_id as original_student_id', 'replacement.student_id as substitute_student_id')
                ->lockForUpdate()
                ->get();

            foreach ($substitutions as $substitution) {
                DB::table('org_membership_substitutions')->where('id', $substitution->id)
                    ->update(['status' => 'cancelled', 'updated_at' => now()]);
                DB::table('org_memberships')
                    ->whereIn('id', [$substitution->original_membership_id, $substitution->substitute_membership_id])
                    ->whereIn('status', ['active', 'suspended'])
                    ->update(['status' => 'ended', 'end_date' => now()->toDateString(), 'updated_at' => now()]);

                $code = DB::table('org_positions')->where('id', $substitution->position_id)->value('code');
                $legacyType = self::LEGACY_MAP[$code] ?? null;
                if ($legacyType) {
                    DB::table('class_student_roles')
                        ->where('class_id', $substitution->class_id)
                        ->whereIn('student_user_id', [
                            $substitution->original_student_id,
                            $substitution->substitute_student_id,
                        ])
                        ->where('role_type', $legacyType)
                        ->where('status', 'active')
                        ->update(['status' => 'ended', 'updated_at' => now()]);
                }

                DB::table('org_appointments')
                    ->where('class_id', $substitution->class_id)
                    ->where('position_id', $substitution->position_id)
                    ->whereIn('student_id', [$substitution->original_student_id, $substitution->substitute_student_id])
                    ->where('status', 'active')
                    ->update(['status' => 'ended', 'end_date' => now()->toDateString(), 'updated_at' => now()]);

                Notify::sendMany(
                    [(int) $substitution->original_student_id, (int) $substitution->substitute_student_id],
                    'Periode organisasi berakhir',
                    'Periode organisasi berakhir sebelum masa pengganti selesai; penugasan sementara telah ditutup.',
                    '/student/organization',
                    'role_assignment',
                    ['class_id' => $substitution->class_id, 'position_id' => $substitution->position_id]
                );
            }

            DB::table('org_periods')->where('id', $periodId)
                ->update(['status' => 'ended', 'updated_at' => now()]);
        });
    }
}
