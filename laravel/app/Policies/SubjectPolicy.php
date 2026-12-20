<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class SubjectPolicy
{
    public function view(User $user, object $subject): bool
    {
        if ($user->role === 'admin') {
            return true;
        }
        if ($user->role === 'teacher') {
            return DB::table('teaching_assignments')->where('teacher_id', $user->id)->where('subject_id', $subject->id)->exists();
        }
        if ($user->role === 'student') {
            return DB::table('assignments')->where('subject_id', $subject->id)->where('class_id', $user->class_id)->exists();
        }
        return false;
    }

    public function manage(User $user): bool
    {
        return $user->role === 'admin';
    }
}
