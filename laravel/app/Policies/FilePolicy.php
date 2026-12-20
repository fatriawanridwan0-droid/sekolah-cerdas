<?php

namespace App\Policies;

use App\Models\User;
use App\Services\Access\PermissionService;
use App\Support\FileOwner;

class FilePolicy
{
    public function __construct(private readonly PermissionService $permissions)
    {
    }

    public function download(User $user, FileOwner $file): bool
    {
        // Super Admin: seluruh data. Admin Sekolah: seluruh modul operasional sekolah.
        if ($this->permissions->isSuperAdmin($user) || $this->permissions->isAdminSekolah($user)) {
            return true;
        }
        if ($user->role === 'student') {
            return $file->studentId !== null && $file->studentId === (int) $user->id;
        }
        if ($user->role === 'teacher') {
            return $file->teacherId !== null && $file->teacherId === (int) $user->id;
        }
        return false;
    }
}
