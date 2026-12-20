<?php

namespace App\Policies;

use App\Models\User;

class AttendancePolicy
{
    public function view(User $user, object $session): bool
    {
        return $user->role === 'admin' || (int) ($session->teacher_id ?? 0) === (int) $user->id;
    }

    public function manage(User $user, object $session): bool
    {
        return $this->view($user, $session);
    }
}
