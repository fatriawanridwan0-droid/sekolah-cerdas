<?php

namespace App\Services\Access;

use App\Models\User;

class AccountAccessService
{
    // Pemetaan role lama selama masa transisi. `users.role` tetap dipertahankan.
    private const LEGACY_ROLE_MAP = [
        'admin' => ['admin_sekolah'],
        'teacher' => ['guru'],
        'student' => ['siswa'],
    ];

    public function legacyRoleToRoleCodes(?string $role): array
    {
        return self::LEGACY_ROLE_MAP[$role] ?? [];
    }

    /**
     * Gabungan role dari tabel user_roles dan role lama (dual-read).
     */
    public function roleCodes(User $user): array
    {
        $pivot = $user->roles()->pluck('code')->all();
        $legacy = $this->legacyRoleToRoleCodes($user->role);
        return array_values(array_unique(array_merge($pivot, $legacy)));
    }

    public function hasRoleCode(User $user, string $code): bool
    {
        return in_array($code, $this->roleCodes($user), true);
    }
}
