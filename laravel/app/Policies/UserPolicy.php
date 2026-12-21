<?php

namespace App\Policies;

use App\Models\User;
use App\Services\Access\PermissionService;

class UserPolicy
{
    public function __construct(private readonly PermissionService $permissions)
    {
    }

    public function viewAny(User $auth): bool
    {
        return $auth->role === 'admin';
    }

    public function view(User $auth, User $target): bool
    {
        return $auth->id === $target->id || $auth->role === 'admin';
    }

    public function update(User $auth, User $target): bool
    {
        if ($auth->id === $target->id) {
            return true;
        }
        if ($auth->role !== 'admin' || ! $this->canManageAccounts($auth, $target)) {
            return false;
        }
        return ! $this->isProtected($target) || $this->permissions->isSuperAdmin($auth);
    }

    public function toggle(User $auth, User $target): bool
    {
        if ($auth->role !== 'admin' || $auth->id === $target->id || ! $this->canManageAccounts($auth, $target)) {
            return false;
        }
        return ! $this->isProtected($target) || $this->permissions->isSuperAdmin($auth);
    }

    public function resetPassword(User $auth, User $target): bool
    {
        // F2b: reset dari panel admin hanya untuk akun lain; akun sendiri memakai Ubah Password.
        if ($auth->id === $target->id) {
            return false;
        }
        if ($auth->role !== 'admin' || ! $this->canManageAccounts($auth, $target)) {
            return false;
        }
        return ! $this->isProtected($target) || $this->permissions->isSuperAdmin($auth);
    }

    /**
     * Jika data RBAC tidak dapat dibaca, jangan mengambil keputusan yang dapat
     * memperlemah perlindungan akun. Fail-closed.
     */
    private function canManageAccounts(User $auth, User $target): bool
    {
        return $this->permissions->rbacReadable($auth) && $this->permissions->rbacReadable($target);
    }

    private function isProtected(User $target): bool
    {
        return $this->permissions->isSuperAdmin($target);
    }
}
