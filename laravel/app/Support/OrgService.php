<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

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
        self::expireDueSuspensions($classId);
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

    /**
     * Sinkronisasi periode berdasarkan waktu server (00.00–23.59 inklusif):
     * - draft yang sudah memasuki rentang tanggal -> aktif otomatis (siswa kembali aktif)
     * - active yang sudah melewati tanggal akhir -> diakhiri otomatis (siswa dinonaktifkan dari jabatan)
     */
    public static function syncPeriodsByServerTime(): void
    {
        $today = now('Asia/Jakarta')->toDateString();
        $periods = DB::table('org_periods')
            ->whereNotNull('start_date')->whereNotNull('end_date')
            ->whereIn('status', ['draft', 'active'])
            ->get(['id', 'class_id', 'start_date', 'end_date', 'status']);

        foreach ($periods as $p) {
            if ($p->status === 'active' && $today > (string) $p->end_date) {
                try {
                    self::endPeriod((int) $p->id);
                } catch (\Throwable $e) {
                    // abaikan bila sudah diproses konkuren
                }
            } elseif ($p->status === 'draft' && $today >= (string) $p->start_date && $today <= (string) $p->end_date) {
                $hasActive = DB::table('org_periods')->where('class_id', $p->class_id)->where('status', 'active')->exists();
                if (! $hasActive) {
                    try {
                        self::activatePeriod((int) $p->id, 0);
                    } catch (\Throwable $e) {
                        // abaikan bila sudah diproses konkuren
                    }
                }
            }
        }
    }

    public static function currentMembershipsForClasses(array $classIds)
    {
        self::syncPeriodsByServerTime();
        self::expireDueSubstitutions(null, $classIds);
        self::expireDueSuspensions(null, $classIds);
        $today = now()->toDateString();

        return DB::table('org_memberships as m')
            ->whereIn('m.class_id', $classIds)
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

    public static function classPositionRowsForClasses(array $classIds)
    {
        $positions = DB::table('org_positions')->orderBy('sort_order')->get();
        $overrides = DB::table('org_class_positions')
            ->whereIn('class_id', $classIds)
            ->get()
            ->keyBy(fn ($row) => $row->class_id . ':' . $row->position_id);

        return collect($classIds)->mapWithKeys(function ($classId) use ($positions, $overrides) {
            $rows = $positions->map(function ($position) use ($classId, $overrides) {
                $override = $overrides->get($classId . ':' . $position->id);
                return (object) [
                    'position_id' => $position->id,
                    'code' => $position->code,
                    'name' => $override && $override->name_override ? $override->name_override : $position->name,
                    'is_core' => $position->is_core,
                    'is_active' => $override ? (bool) $override->is_active : (bool) $position->is_core,
                ];
            });

            return [(int) $classId => $rows];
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
            if (Schema::hasTable('org_membership_suspensions')
                && DB::table('org_membership_suspensions')
                ->where('membership_id', $originalMembershipId)
                ->where('status', 'active')
                ->exists()) {
                throw new OrgException('Jabatan ini sedang dinonaktifkan sementara.');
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

    public static function suspendPosition(
        int $classId,
        int $positionId,
        int $membershipId,
        string $durationType,
        int $durationValue,
        int $actorId
    ): int {
        if (!in_array($durationType, ['day', 'week', 'month'], true) || $durationValue < 1 || $durationValue > 365) {
            throw new OrgException('Durasi penonaktifan tidak valid.');
        }
        if (!Schema::hasTable('org_membership_suspensions')) {
            throw new OrgException('Fitur nonaktif sementara belum tersedia karena migrasi database belum dijalankan.');
        }

        return DB::transaction(function () use ($classId, $positionId, $membershipId, $durationType, $durationValue, $actorId) {
            $membership = self::currentMemberships($classId)
                ->where('m.id', $membershipId)
                ->where('m.position_id', $positionId)
                ->lockForUpdate()
                ->first();

            if (!$membership) {
                throw new OrgException('Pemegang jabatan aktif tidak ditemukan.');
            }
            if (self::currentMemberships($classId)->where('m.position_id', $positionId)->where('m.id', '!=', $membershipId)->exists()) {
                throw new OrgException('Posisi memiliki lebih dari satu pemegang aktif. Periksa data keanggotaan.');
            }
            if (!self::positionActiveForClass($classId, $positionId)) {
                throw new OrgException('Posisi tidak aktif untuk kelas ini.');
            }
            if (DB::table('org_membership_suspensions')->where('membership_id', $membershipId)->where('status', 'active')->exists()) {
                throw new OrgException('Jabatan ini sudah dinonaktifkan sementara.');
            }
            if (DB::table('org_membership_substitutions')->where('substitute_membership_id', $membershipId)->where('status', 'active')->exists()) {
                throw new OrgException('Jabatan ini sedang dijalankan oleh pengganti sementara.');
            }

            $expiresAt = match ($durationType) {
                'day' => now()->addDays($durationValue),
                'week' => now()->addWeeks($durationValue),
                'month' => now()->addMonths($durationValue),
            };

            DB::table('org_memberships')->where('id', $membershipId)
                ->update(['status' => 'suspended', 'updated_at' => now()]);

            $code = DB::table('org_positions')->where('id', $positionId)->value('code');
            $legacyType = self::LEGACY_MAP[$code] ?? null;
            if ($legacyType) {
                DB::table('class_student_roles')
                    ->where('class_id', $classId)
                    ->where('student_user_id', $membership->student_id)
                    ->where('role_type', $legacyType)
                    ->where('status', 'active')
                    ->update(['status' => 'suspended', 'updated_at' => now()]);
            }

            return DB::table('org_membership_suspensions')->insertGetId([
                'tenant_id' => $membership->tenant_id,
                'class_id' => $classId,
                'position_id' => $positionId,
                'membership_id' => $membershipId,
                'expires_at' => $expiresAt,
                'status' => 'active',
                'created_by' => $actorId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }

    public static function expireDueSubstitutions(?int $classId = null, ?array $classIds = null): int
    {
        $query = DB::table('org_membership_substitutions')
            ->where('status', 'active')
            ->where('expires_at', '<=', now())
            ->orderBy('id')
            ->limit(500);

        if ($classId !== null) {
            $query->where('class_id', $classId);
        } elseif ($classIds !== null) {
            $query->whereIn('class_id', $classIds);
        }

        $expiredCount = 0;
        foreach ($query->pluck('id') as $substitutionId) {
            if (self::completeSubstitution((int) $substitutionId)) {
                $expiredCount++;
            }
        }

        return $expiredCount;
    }

    public static function expireDueSuspensions(?int $classId = null, ?array $classIds = null): int
    {
        if (!Schema::hasTable('org_membership_suspensions')) {
            return 0;
        }

        $query = DB::table('org_membership_suspensions')
            ->where('status', 'active')
            ->where('expires_at', '<=', now())
            ->orderBy('id')
            ->limit(500);

        if ($classId !== null) {
            $query->where('class_id', $classId);
        } elseif ($classIds !== null) {
            $query->whereIn('class_id', $classIds);
        }

        $expiredCount = 0;
        foreach ($query->pluck('id') as $suspensionId) {
            if (self::completeSuspension((int) $suspensionId)) {
                $expiredCount++;
            }
        }

        return $expiredCount;
    }

    private static function completeSuspension(int $suspensionId): bool
    {
        $result = DB::transaction(function () use ($suspensionId) {
            $suspension = DB::table('org_membership_suspensions')
                ->where('id', $suspensionId)
                ->lockForUpdate()
                ->first();

            if (!$suspension || $suspension->status !== 'active' || $suspension->expires_at > now()->toDateTimeString()) {
                return false;
            }

            $membership = DB::table('org_memberships')->where('id', $suspension->membership_id)->first();
            $today = now()->toDateString();
            $periodActive = !$membership || !$membership->period_id
                || DB::table('org_periods')->where('id', $membership->period_id)->where('status', 'active')->exists();
            $restoreMembership = $membership
                && $membership->status === 'suspended'
                && $periodActive
                && (!$membership->end_date || $membership->end_date >= $today)
                && self::positionActiveForClass((int) $suspension->class_id, (int) $suspension->position_id);

            if ($membership && $membership->status === 'suspended') {
                DB::table('org_memberships')->where('id', $membership->id)
                    ->update([
                        'status' => $restoreMembership ? 'active' : 'ended',
                        'end_date' => $restoreMembership ? $membership->end_date : ($membership->end_date ?: $today),
                        'updated_at' => now(),
                    ]);
            }

            DB::table('org_membership_suspensions')->where('id', $suspensionId)
                ->update(['status' => 'completed', 'updated_at' => now()]);

            $studentId = (int) ($membership->student_id ?? 0);
            $code = DB::table('org_positions')->where('id', $suspension->position_id)->value('code');
            $legacyType = self::LEGACY_MAP[$code] ?? null;
            if ($legacyType && $membership) {
                if ($restoreMembership) {
                    DB::table('class_student_roles')->updateOrInsert(
                        ['class_id' => $suspension->class_id, 'student_user_id' => $studentId, 'role_type' => $legacyType],
                        ['status' => 'active', 'assigned_by' => $membership->appointed_by, 'approved_by' => $membership->appointed_by, 'approved_at' => now(), 'updated_at' => now(), 'created_at' => now()]
                    );
                } else {
                    DB::table('class_student_roles')
                        ->where('class_id', $suspension->class_id)
                        ->where('student_user_id', $studentId)
                        ->where('role_type', $legacyType)
                        ->where('status', 'suspended')
                        ->update(['status' => 'ended', 'updated_at' => now()]);
                }
            }

            return [
                'student_id' => $studentId,
                'class_id' => (int) $suspension->class_id,
                'position_id' => (int) $suspension->position_id,
                'restored' => (bool) $restoreMembership,
                'started_at' => (string) $suspension->created_at,
                'ended_at' => now()->toDateTimeString(),
            ];
        });

        if ($result === false) {
            return false;
        }

        if ($result['student_id'] > 0) {
            $summary = self::handoverSummary(
                $result['student_id'],
                $result['class_id'],
                $result['started_at'],
                $result['ended_at']
            );
            Notify::send(
                $result['student_id'],
                $result['restored'] ? 'Jabatan aktif kembali' : 'Masa nonaktif berakhir',
                ($result['restored']
                    ? 'Masa penonaktifan sementara berakhir. Jabatan dan akses khusus kelas Anda telah aktif kembali.'
                    : 'Masa penonaktifan berakhir, tetapi jabatan tidak diaktifkan kembali karena periode atau posisi kelas sudah berakhir.')
                    . "\n\n" . $summary,
                '/student/organization',
                'role_assignment',
                ['class_id' => $result['class_id'], 'position_id' => $result['position_id']]
            );
        }

        return true;
    }

    public static function suspensionHandoverSummary(int $classId, int $suspensionId): string
    {
        $suspension = DB::table('org_membership_suspensions as s')
            ->join('org_memberships as m', 'm.id', '=', 's.membership_id')
            ->where('s.class_id', $classId)
            ->where('s.id', $suspensionId)
            ->first(['m.student_id', 's.created_at']);

        if (!$suspension) {
            return 'Ringkasan serah-terima tidak tersedia karena data penonaktifan tidak ditemukan.';
        }

        return self::handoverSummary(
            (int) $suspension->student_id,
            $classId,
            (string) $suspension->created_at,
            now()->toDateTimeString()
        );
    }

    private static function completeSubstitution(int $substitutionId): bool
    {
        $result = DB::transaction(function () use ($substitutionId) {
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

            return [
                'class_id' => (int) $substitution->class_id,
                'position_id' => (int) $substitution->position_id,
                'started_at' => (string) $substitution->created_at,
                'ended_at' => (string) $substitution->expires_at,
                'original_student_id' => (int) ($original->student_id ?? 0),
                'replacement_student_id' => (int) ($replacement->student_id ?? 0),
                'restored' => (bool) $restoreOriginal,
            ];
        });

        if ($result === false) {
            return false;
        }

        $summary = self::handoverSummary(
            $result['replacement_student_id'],
            $result['class_id'],
            $result['started_at'],
            $result['ended_at']
        );
        if ($result['original_student_id'] > 0) {
            Notify::send(
                $result['original_student_id'],
                $result['restored'] ? 'Jabatan aktif kembali' : 'Masa jabatan pengganti berakhir',
                ($result['restored']
                    ? 'Jabatan dan akses khusus kelas Anda telah aktif kembali.'
                    : 'Masa pengganti berakhir, tetapi jabatan tidak diaktifkan kembali karena periode atau jabatan kelas sudah berakhir.')
                    . "\n\n" . $summary,
                '/student/organization',
                'role_assignment',
                ['class_id' => $result['class_id'], 'position_id' => $result['position_id']]
            );
        }
        if ($result['replacement_student_id'] > 0) {
            Notify::send(
                $result['replacement_student_id'],
                'Masa jabatan pengganti berakhir',
                'Masa jabatan sementara telah berakhir dan akses khusus kelas Anda telah diperbarui.',
                '/student/organization',
                'role_assignment',
                ['class_id' => $result['class_id'], 'position_id' => $result['position_id']]
            );
        }

        return true;
    }

    private static function handoverSummary(int $studentId, int $classId, string $startedAt, string $endedAt): string
    {
        if ($studentId < 1) {
            return 'Ringkasan serah-terima tidak tersedia karena data siswa pengganti tidak ditemukan.';
        }

        $notifications = DB::table('notifications')
            ->where('user_id', $studentId)
            ->whereNotNull('data')
            ->whereBetween('created_at', [$startedAt, $endedAt])
            ->orderBy('created_at')
            ->get(['title', 'data', 'created_at'])
            ->filter(function ($notification) use ($classId) {
                $data = json_decode((string) $notification->data, true);
                return is_array($data)
                    && (int) ($data['class_id'] ?? $data['classId'] ?? 0) === $classId;
            })
            ->values();

        $hasAuditLogs = Schema::hasTable('audit_logs');
        $actions = $hasAuditLogs
            ? DB::table('audit_logs')
                ->where('actor_id', $studentId)
                ->where('event_type', 'not like', 'http.%')
                ->whereBetween('created_at', [$startedAt, $endedAt])
                ->orderBy('created_at')
                ->get(['event_type', 'details', 'created_at'])
                ->filter(function ($log) use ($classId) {
                    $details = json_decode((string) $log->details, true);
                    return is_array($details)
                        && (int) ($details['class_id'] ?? $details['classId'] ?? 0) === $classId;
                })
                ->values()
            : collect();

        $notificationTitles = $notifications->take(5)
            ->pluck('title')
            ->filter()
            ->unique()
            ->implode(', ');
        $actionLabels = $actions->take(5)
            ->pluck('event_type')
            ->filter()
            ->unique()
            ->map(fn ($event) => str_replace(['.', '_'], ' ', $event))
            ->implode(', ');

        return 'Ringkasan serah-terima berdasarkan catatan sistem untuk kelas ini: '
            . $notifications->count() . ' notifikasi terkait'
            . ($notificationTitles !== '' ? " ({$notificationTitles})" : '')
            . '; ' . ($hasAuditLogs ? $actions->count() . ' aksi tercatat' : 'catatan aksi tidak tersedia')
            . ($hasAuditLogs && $actionLabels !== '' ? " ({$actionLabels})" : '')
            . '. Isi notifikasi atau balasan tidak disertakan jika tidak dicatat sebagai data kelas yang dapat diverifikasi.';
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
            if (Schema::hasTable('org_membership_suspensions')) {
                DB::table('org_membership_suspensions')
                    ->where('class_id', $classId)->where('position_id', $positionId)->where('status', 'active')
                    ->update(['status' => 'cancelled', 'updated_at' => now()]);
            }
            DB::table('org_appointments')
                ->where('class_id', $classId)->where('position_id', $positionId)->where('status', 'active')
                ->update(['status' => 'ended', 'end_date' => $today, 'updated_at' => now()]);

            $legacyType = self::LEGACY_MAP[$code] ?? null;
            if ($legacyType) {
                DB::table('class_student_roles')
                    ->where('class_id', $classId)->where('role_type', $legacyType)->whereIn('status', ['active', 'suspended'])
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
            if (Schema::hasTable('org_membership_suspensions')) {
                DB::table('org_membership_suspensions')
                    ->where('class_id', $classId)->where('position_id', $positionId)->where('status', 'active')
                    ->update(['status' => 'cancelled', 'updated_at' => now()]);
            }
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
                    ->where('role_type', $legacyType)->whereIn('status', ['active', 'suspended'])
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
        if (Schema::hasTable('org_membership_suspensions')
            && DB::table('org_membership_suspensions')->where('class_id', $classId)->where('position_id', $positionId)->where('status', 'active')->exists()) {
            throw new OrgException("Posisi sedang dinonaktifkan sementara.");
        }
        return self::appoint($classId, $positionId, $studentId, $actorId ?? 0, 'appointed', $reason, null);
    }

    public static function replacePosition(int $classId, int $positionId, int $oldMembershipId, int $studentId, int $actorId, ?string $reason = null): int
    {
        return DB::transaction(function () use ($classId, $positionId, $oldMembershipId, $studentId, $actorId, $reason) {
            $current = self::currentMemberships($classId)
                ->where('m.position_id', $positionId)
                ->where('m.id', $oldMembershipId)
                ->lockForUpdate()
                ->first();
            if (!$current) {
                throw new OrgException('Pemegang jabatan aktif tidak ditemukan.');
            }

            $student = DB::table('users')
                ->where('id', $studentId)
                ->where('role', 'student')
                ->where('class_id', $classId)
                ->where('is_active', 1)
                ->first();
            if (!$student || $studentId === (int) $current->student_id) {
                throw new OrgException('Siswa pengganti harus siswa aktif lain di kelas ini.');
            }
            if (!self::positionActiveForClass($classId, $positionId)) {
                throw new OrgException('Posisi tidak aktif untuk kelas ini.');
            }

            $substitution = DB::table('org_membership_substitutions')
                ->where('substitute_membership_id', $oldMembershipId)
                ->where('status', 'active')
                ->first();
            $original = $substitution
                ? DB::table('org_memberships')->where('id', $substitution->original_membership_id)->first()
                : null;
            $summary = $substitution
                ? self::handoverSummary((int) $current->student_id, $classId, (string) $substitution->created_at, now()->toDateTimeString())
                : null;

            $newMembershipId = self::appoint($classId, $positionId, $studentId, $actorId, 'replaced', $reason);
            if ($original) {
                Notify::send(
                    (int) $original->student_id,
                    'Jabatan kelas dialihkan',
                    'Jabatan tidak kembali ke pemegang semula karena wali kelas menetapkan pemegang jabatan baru.'
                        . "\n\n" . $summary,
                    '/student/organization',
                    'role_assignment',
                    ['class_id' => $classId, 'position_id' => $positionId]
                );
            }

            return $newMembershipId;
        });
    }

    public static function reactivateSuspension(int $classId, int $suspensionId): bool
    {
        if (!Schema::hasTable('org_membership_suspensions')) {
            throw new OrgException('Fitur nonaktif sementara belum tersedia karena migrasi database belum dijalankan.');
        }

        return DB::transaction(function () use ($classId, $suspensionId) {
            $suspension = DB::table('org_membership_suspensions')
                ->where('id', $suspensionId)
                ->where('class_id', $classId)
                ->where('status', 'active')
                ->lockForUpdate()
                ->first();
            if (!$suspension) {
                throw new OrgException('Penonaktifan sementara tidak ditemukan.');
            }

            $membership = DB::table('org_memberships')->where('id', $suspension->membership_id)->first();
            if (!$membership || $membership->status !== 'suspended') {
                throw new OrgException('Jabatan ini tidak dapat diaktifkan kembali.');
            }

            $today = now()->toDateString();
            $periodActive = !$membership->period_id
                || DB::table('org_periods')->where('id', $membership->period_id)->where('status', 'active')->exists();
            $canRestore = $periodActive
                && (!$membership->end_date || $membership->end_date >= $today)
                && self::positionActiveForClass($classId, (int) $suspension->position_id);

            DB::table('org_memberships')->where('id', $membership->id)->update([
                'status' => $canRestore ? 'active' : 'ended',
                'end_date' => $canRestore ? $membership->end_date : ($membership->end_date ?: $today),
                'updated_at' => now(),
            ]);
            DB::table('org_membership_suspensions')->where('id', $suspensionId)
                ->update(['status' => 'cancelled', 'updated_at' => now()]);

            $code = DB::table('org_positions')->where('id', $suspension->position_id)->value('code');
            $legacyType = self::LEGACY_MAP[$code] ?? null;
            if ($legacyType) {
                if ($canRestore) {
                    DB::table('class_student_roles')->updateOrInsert(
                        ['class_id' => $classId, 'student_user_id' => $membership->student_id, 'role_type' => $legacyType],
                        ['status' => 'active', 'assigned_by' => $membership->appointed_by, 'approved_by' => $membership->appointed_by, 'approved_at' => now(), 'updated_at' => now(), 'created_at' => now()]
                    );
                } else {
                    DB::table('class_student_roles')
                        ->where('class_id', $classId)
                        ->where('student_user_id', $membership->student_id)
                        ->where('role_type', $legacyType)
                        ->where('status', 'suspended')
                        ->update(['status' => 'ended', 'updated_at' => now()]);
                }
            }

            return $canRestore;
        });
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

            $suspensions = Schema::hasTable('org_membership_suspensions')
                ? DB::table('org_membership_suspensions as s')
                    ->join('org_memberships as m', 'm.id', '=', 's.membership_id')
                    ->where('s.class_id', $p->class_id)
                    ->where('s.status', 'active')
                    ->where('m.period_id', $periodId)
                    ->select('s.*', 'm.student_id')
                    ->lockForUpdate()
                    ->get()
                : collect();

            foreach ($suspensions as $suspension) {
                DB::table('org_membership_suspensions')->where('id', $suspension->id)
                    ->update(['status' => 'cancelled', 'updated_at' => now()]);
                DB::table('org_memberships')->where('id', $suspension->membership_id)
                    ->where('status', 'suspended')
                    ->update(['status' => 'ended', 'end_date' => now()->toDateString(), 'updated_at' => now()]);

                $code = DB::table('org_positions')->where('id', $suspension->position_id)->value('code');
                $legacyType = self::LEGACY_MAP[$code] ?? null;
                if ($legacyType) {
                    DB::table('class_student_roles')
                        ->where('class_id', $suspension->class_id)
                        ->where('student_user_id', $suspension->student_id)
                        ->where('role_type', $legacyType)
                        ->where('status', 'suspended')
                        ->update(['status' => 'ended', 'updated_at' => now()]);
                }

                Notify::send(
                    (int) $suspension->student_id,
                    'Periode organisasi berakhir',
                    'Periode organisasi berakhir sebelum masa nonaktif selesai; jabatan kelas tidak akan diaktifkan kembali.',
                    '/student/organization',
                    'role_assignment',
                    ['class_id' => $suspension->class_id, 'position_id' => $suspension->position_id]
                );
            }

            DB::table('org_periods')->where('id', $periodId)
                ->update(['status' => 'ended', 'updated_at' => now()]);
        });
    }
}
