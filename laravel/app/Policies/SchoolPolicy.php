<?php

namespace App\Policies;

use App\Models\User;
use App\Services\Access\PermissionService;

class SchoolPolicy
{
    public function __construct(private readonly PermissionService $permissions)
    {
    }

    public function view(User $user): bool
    {
        return $user->role === 'admin';
    }

    // Konfigurasi inti sekolah hanya untuk Super Admin.
    public function manage(User $user): bool
    {
        return $this->permissions->isSuperAdmin($user);
    }
}
