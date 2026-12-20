<?php

namespace App\Policies;

use App\Models\User;

class GradePolicy
{
    public function view(User $user, object $grade): bool
    {
        if ($user->role === 'admin') {
            return true;
        }
        return (int) ($grade->student_id ?? 0) === (int) $user->id
            || (int) ($grade->teacher_id ?? 0) === (int) $user->id;
    }

    public function manage(User $user, object $grade): bool
    {
        if ($user->role === 'admin') {
            return true;
        }
        return $user->role === 'teacher' && (int) ($grade->teacher_id ?? 0) === (int) $user->id;
    }
}
