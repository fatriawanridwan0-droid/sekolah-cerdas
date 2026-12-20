<?php

namespace App\Policies;

use App\Models\User;

class AssignmentPolicy
{
    public function view(User $user, object $assignment): bool
    {
        if ($user->role === 'admin') {
            return true;
        }
        if ($user->role === 'teacher') {
            return (int) ($assignment->teacher_id ?? 0) === (int) $user->id;
        }
        if ($user->role === 'student') {
            return (int) ($assignment->class_id ?? 0) === (int) $user->class_id;
        }
        return false;
    }

    public function manage(User $user, object $assignment): bool
    {
        if ($user->role === 'admin') {
            return true;
        }
        return $user->role === 'teacher' && (int) ($assignment->teacher_id ?? 0) === (int) $user->id;
    }
}
