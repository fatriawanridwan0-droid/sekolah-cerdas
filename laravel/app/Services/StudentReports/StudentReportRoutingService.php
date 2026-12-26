<?php

namespace App\Services\StudentReports;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class StudentReportRoutingService
{
    private const STAGE_LABELS = [
        'class_chair' => 'Ketua Kelas',
        'homeroom' => 'Wali Kelas',
        'counselor' => 'Guru BK',
        'vice_principal' => 'Wakil Kepala Sekolah',
        'principal' => 'Kepala Sekolah',
        'organization_chair' => 'Ketua Organisasi',
        'organization_vice_chair' => 'Wakil Ketua Organisasi',
        'organization_advisor' => 'Guru Pembimbing Organisasi',
    ];

    public function optionsFor(User $student, string $category): array
    {
        $classId = (int) ($student->class_id ?? 0);
        $options = [];

        if ($category === 'emergency') {
            foreach (['class_chair', 'homeroom', 'counselor'] as $stage) {
                $this->appendOption($options, 'emergency', $stage, null, $classId, null, (int) $student->id);
            }
            return $options;
        }

        $classRoles = $this->classRoleCodes((int) $student->id, $classId);
        if (in_array('ketua_kelas', $classRoles, true)) {
            $this->appendOption($options, 'class_leader', 'homeroom', null, $classId, null, (int) $student->id);
        } else {
            $this->appendOption($options, 'class_member', 'class_chair', null, $classId, null, (int) $student->id);
        }
        if (array_intersect(['sekretaris', 'bendahara'], $classRoles)) {
            $this->appendOption($options, 'class_officer', 'class_chair', null, $classId, null, (int) $student->id);
            $this->appendOption($options, 'class_officer', 'homeroom', null, $classId, null, (int) $student->id);
        }

        foreach ($this->activeOrganizations((int) $student->id) as $organization) {
            $orgId = (int) $organization->organization_id;
            if ((bool) $organization->is_osis && $organization->position_code === 'chair') {
                $this->appendOption($options, 'osis_chair', 'counselor', $orgId, $classId, $organization->name, (int) $student->id);
                continue;
            }

            if ((bool) $organization->is_osis) {
                foreach (['organization_chair', 'organization_vice_chair', 'organization_advisor', 'class_chair', 'homeroom'] as $stage) {
                    $this->appendOption($options, 'osis_member', $stage, $orgId, $classId, $organization->name, (int) $student->id);
                }
                continue;
            }

            if ($organization->position_code === 'chair') {
                foreach (['organization_advisor', 'class_chair', 'homeroom'] as $stage) {
                    $this->appendOption($options, 'organization_chair', $stage, $orgId, $classId, $organization->name, (int) $student->id);
                }
                continue;
            }

            foreach (['organization_chair', 'organization_advisor', 'class_chair'] as $stage) {
                $this->appendOption($options, 'organization_member', $stage, $orgId, $classId, $organization->name, (int) $student->id);
            }
        }

        return $options;
    }

    public function findOption(User $student, string $category, string $key): ?array
    {
        foreach ($this->optionsFor($student, $category) as $option) {
            if (hash_equals($option['key'], $key)) {
                return $option;
            }
        }
        return null;
    }

    public function recipientIds(string $stage, ?int $classId, ?int $organizationId): array
    {
        $ids = match ($stage) {
            'class_chair' => $this->classChairIds((int) $classId),
            'homeroom' => $this->homeroomTeacherIds((int) $classId),
            'counselor' => $this->usersForRoleCodes(['guru_bk']),
            'vice_principal' => $this->usersForRoleCodes(['wakil_kepala_sekolah']),
            'principal' => $this->usersForRoleCodes(['kepala_sekolah']),
            'organization_chair' => $this->organizationMemberIds((int) $organizationId, 'chair'),
            'organization_vice_chair' => $this->organizationMemberIds((int) $organizationId, 'vice_chair'),
            'organization_advisor' => $this->organizationAdvisorIds((int) $organizationId),
            'unassigned' => $this->adminIds(),
            default => [],
        };

        return array_values(array_unique(array_filter(array_map('intval', $ids))));
    }

    public function contextLabel(string $context, ?string $organizationName = null): string
    {
        $contextLabel = match ($context) {
            'emergency' => 'Jalur darurat',
            'class_leader' => 'Jalur Ketua Kelas',
            'class_officer' => 'Jalur jabatan kelas',
            'osis_chair' => 'Jalur Ketua OSIS',
            'osis_member' => 'Jalur anggota OSIS',
            'organization_chair' => 'Jalur ketua organisasi',
            'organization_member' => 'Jalur anggota organisasi',
            default => 'Jalur siswa',
        };

        return $organizationName ? "{$contextLabel} · {$organizationName}" : $contextLabel;
    }

    public function stageLabel(string $stage): string
    {
        return self::STAGE_LABELS[$stage] ?? 'Administrasi sekolah';
    }

    private function appendOption(array &$options, string $context, string $stage, ?int $organizationId, int $classId, ?string $organizationName = null, ?int $excludedUserId = null): void
    {
        $recipients = $this->recipientIds($stage, $classId ?: null, $organizationId);
        if ($excludedUserId !== null) {
            $recipients = array_values(array_diff($recipients, [$excludedUserId]));
        }
        $contextLabel = $this->contextLabel($context, $organizationName);
        $label = $contextLabel . ' → ' . $this->stageLabel($stage);
        if (!$recipients) {
            $label .= ' (petugas belum ditugaskan; admin akan menerima laporan)';
        }

        $key = implode('|', [$context, $stage, $organizationId ?? 0]);
        $options[$key] = [
            'key' => $key,
            'context' => $context,
            'stage' => $stage,
            'organization_id' => $organizationId,
            'organization_name' => $organizationName,
            'context_label' => $contextLabel,
            'label' => $label,
            'has_recipients' => (bool) $recipients,
        ];
    }

    private function classRoleCodes(int $studentId, int $classId): array
    {
        if (!$classId) {
            return [];
        }

        $legacy = DB::table('class_student_roles')
            ->where('student_user_id', $studentId)
            ->where('class_id', $classId)
            ->where('status', 'active')
            ->pluck('role_type')
            ->all();
        $formal = DB::table('org_memberships as m')
            ->join('org_positions as p', 'p.id', '=', 'm.position_id')
            ->where('m.student_id', $studentId)
            ->where('m.class_id', $classId)
            ->where('m.status', 'active')
            ->where(fn ($query) => $query->whereNull('m.start_date')->orWhereDate('m.start_date', '<=', now()->toDateString()))
            ->where(fn ($query) => $query->whereNull('m.end_date')->orWhereDate('m.end_date', '>=', now()->toDateString()))
            ->pluck('p.code')
            ->all();

        return array_values(array_unique(array_merge($legacy, $formal)));
    }

    private function activeOrganizations(int $studentId)
    {
        return DB::table('school_organization_memberships as m')
            ->join('school_organizations as o', 'o.id', '=', 'm.organization_id')
            ->where('m.student_id', $studentId)
            ->where('m.status', 'active')
            ->where('o.is_active', 1)
            ->orderBy('o.name')
            ->get(['m.organization_id', 'm.position_code', 'o.name', 'o.is_osis']);
    }

    private function classChairIds(int $classId): array
    {
        if (!$classId) {
            return [];
        }

        $legacyIds = DB::table('class_student_roles')
            ->where('class_id', $classId)
            ->where('role_type', 'ketua_kelas')
            ->where('status', 'active')
            ->pluck('student_user_id');
        $positionId = DB::table('org_positions')->where('code', 'ketua_kelas')->value('id');
        $formalIds = $positionId
            ? DB::table('org_memberships')
                ->where('class_id', $classId)
                ->where('position_id', $positionId)
                ->where('status', 'active')
                ->where(fn ($query) => $query->whereNull('start_date')->orWhereDate('start_date', '<=', now()->toDateString()))
                ->where(fn ($query) => $query->whereNull('end_date')->orWhereDate('end_date', '>=', now()->toDateString()))
                ->pluck('student_id')
            : collect();

        return DB::table('users')
            ->where('role', 'student')
            ->where('is_active', 1)
            ->where('class_id', $classId)
            ->whereIn('id', $legacyIds->merge($formalIds)->unique())
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    private function homeroomTeacherIds(int $classId): array
    {
        if (!$classId) {
            return [];
        }
        $primary = DB::table('classes')->where('id', $classId)->value('homeroom_teacher_id');
        $additional = DB::table('class_teacher_access')
            ->where('class_id', $classId)
            ->where('access_type', 'homeroom')
            ->where('status', 'accepted')
            ->pluck('teacher_id');
        $ids = collect([$primary])->merge($additional)->filter()->unique();

        return DB::table('users')
            ->whereIn('id', $ids)
            ->where('role', 'teacher')
            ->where('is_active', 1)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    private function organizationMemberIds(int $organizationId, string $positionCode): array
    {
        if (!$organizationId) {
            return [];
        }

        return DB::table('school_organization_memberships as m')
            ->join('users as u', 'u.id', '=', 'm.student_id')
            ->where('m.organization_id', $organizationId)
            ->where('m.position_code', $positionCode)
            ->where('m.status', 'active')
            ->where('u.is_active', 1)
            ->pluck('m.student_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    private function organizationAdvisorIds(int $organizationId): array
    {
        if (!$organizationId) {
            return [];
        }

        return DB::table('school_organization_advisors as a')
            ->join('users as u', 'u.id', '=', 'a.teacher_id')
            ->where('a.organization_id', $organizationId)
            ->where('u.role', 'teacher')
            ->where('u.is_active', 1)
            ->pluck('a.teacher_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    private function usersForRoleCodes(array $codes): array
    {
        $roleIds = DB::table('user_roles as ur')
            ->join('roles as r', 'r.id', '=', 'ur.role_id')
            ->whereIn('r.code', $codes)
            ->where('r.is_active', 1)
            ->pluck('ur.user_id');
        $professionIds = DB::table('user_professions as up')
            ->join('professions as p', 'p.id', '=', 'up.profession_id')
            ->whereIn('p.code', $codes)
            ->where('p.is_active', 1)
            ->where('up.is_active', 1)
            ->pluck('up.user_id');

        return DB::table('users')
            ->whereIn('id', $roleIds->merge($professionIds)->unique())
            ->whereIn('role', ['teacher', 'admin'])
            ->where('is_active', 1)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    private function adminIds(): array
    {
        return DB::table('users')
            ->where('role', 'admin')
            ->where('is_active', 1)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }
}
