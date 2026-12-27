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
        DB::table('org_periods')->where('id', $periodId)->update(['status' => 'ended', 'updated_at' => now()]);
    }
}
