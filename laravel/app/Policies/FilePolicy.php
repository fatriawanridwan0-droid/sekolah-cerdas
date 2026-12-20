<?php

namespace App\Policies;

use App\Models\User;

class FilePolicy
{
    public function download(User $user, object $file): bool
    {
        if ($user->role === 'admin') {
            return true;
        }
        if ($user->role === 'student') {
            return (int) ($file->student_id ?? 0) === (int) $user->id;
        }
        if ($user->role === 'teacher') {
            return (int) ($file->teacher_id ?? 0) === (int) $user->id;
        }
        return false;
    }
}
