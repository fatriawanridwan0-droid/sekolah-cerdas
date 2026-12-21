<?php

namespace App\Policies;

use App\Models\User;
use App\Services\PermissionService;
use Illuminate\Support\Facades\DB;

/**
 * Data scope berbasis kelas. Izin (boleh melakukan apa) diperiksa lewat PermissionService,
 * lalu dibatasi ke kelas yang memang menjadi tanggung jawab user.
 *
 * Pemakaian:
 *   Gate::authorize('class.attendance.manage', [$classId, $subjectId]);
 *   Gate::authorize('class.view', [$classId]);
 *
 * super_admin dan admin_sekolah sudah diloloskan lebih dulu oleh Gate::before (AppServiceProvider).
 */
class ClassAccessPolicy
{
    public function __construct(private PermissionService $permissions)
    {
    }

    /** Kelola absensi: guru harus ditugaskan pada kelas (dan mapel, bila disebut) tersebut. */
    public function manageAttendance(User $user, int $classId, ?int $subjectId = null): bool
    {
        if (! $this->permissions->allows($user, 'teacher.attendance.manage')) {
            return false;
        }

        return match ($this->permissions->dataScope($user)) {
            'all', 'school' => true,
            'assigned' => $this->isAssigned($user, $classId, $subjectId),
            default => false,
        };
    }

    /** Lihat data kelas: penugasan mengajar, wali kelas (peran berscope kelas atau classes.homeroom_teacher_id). */
    public function viewClass(User $user, int $classId): bool
    {
        if (! $this->permissions->allows($user, 'class.view')) {
            return false;
        }

        return match ($this->permissions->dataScope($user)) {
            'all', 'school' => true,
            'assigned' => $this->isAssigned($user, $classId)
                || $this->isHomeroom($user, $classId),
            default => false,
        };
    }

    private function isAssigned(User $user, int $classId, ?int $subjectId = null): bool
    {
        $query = DB::table('teaching_assignments')
            ->where('teacher_id', $user->id)
            ->where('class_id', $classId);
        if ($subjectId) {
            $query->where('subject_id', $subjectId);
        }

        return $query->exists();
    }

    private function isHomeroom(User $user, int $classId): bool
    {
        if (in_array($classId, $this->permissions->scopedClassIds($user), true)) {
            return true;
        }

        return DB::table('classes')->where('id', $classId)->where('homeroom_teacher_id', $user->id)->exists();
    }
}
