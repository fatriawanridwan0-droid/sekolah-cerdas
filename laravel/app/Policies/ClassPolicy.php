<?php

namespace App\Policies;

use App\Models\User;
use App\Support\OrgService;
use Illuminate\Support\Facades\DB;

class ClassPolicy
{
    public function view(User $user, object $class): bool
    {
        if ($user->role === 'admin') {
            return true;
        }
        if ($user->role === 'student') {
            return (int) $user->class_id === (int) $class->id;
        }
        if ($user->role === 'teacher') {
            return DB::table('teaching_assignments')->where('teacher_id', $user->id)->where('class_id', $class->id)->exists()
                || OrgService::isHomeroom((int) $user->id, (int) $class->id);
        }
        return false;
    }

    public function manage(User $user, object $class): bool
    {
        return $user->role === 'admin';
    }
}
