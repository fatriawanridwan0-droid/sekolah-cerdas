<?php

namespace App\Services\Access;

use App\Models\User;
use Illuminate\Support\Facades\Log;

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
     * Role baru (user_roles) menang. Role lama hanya fallback bila pivot kosong,
     * agar konflik data lama/baru tidak menambah akses (no privilege escalation).
     */
    public function mergeRoleCodes(array $pivotCodes, ?string $legacyRole): array
    {
        if ($pivotCodes !== []) {
            return array_values(array_unique($pivotCodes));
        }
        return $this->legacyRoleToRoleCodes($legacyRole);
    }

    public function roleCodes(User $user): array
    {
        try {
            $pivot = $user->roles()->pluck('code')->all();
        } catch (\Throwable $e) {
            Log::warning('Gagal membaca role pengguna, memakai role lama: '.$e->getMessage());
            $pivot = [];
        }
        return $this->mergeRoleCodes($pivot, $user->role);
    }

    public function hasRoleCode(User $user, string $code): bool
    {
        return in_array($code, $this->roleCodes($user), true);
    }
}
