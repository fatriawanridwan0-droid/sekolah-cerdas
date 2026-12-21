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

    /** @var array<int, array|null> */
    private array $roleCache = [];

    public function legacyRoleToRoleCodes(?string $role): array
    {
        return self::LEGACY_ROLE_MAP[$role] ?? [];
    }

    /**
     * Role baru (user_roles) menang. Role lama hanya fallback bila pivot kosong
     * dan fallback transisi diizinkan, agar konflik tidak menambah akses.
     */
    public function mergeRoleCodes(array $pivotCodes, ?string $legacyRole, ?bool $legacyFallback = null): array
    {
        if ($pivotCodes !== []) {
            return array_values(array_unique($pivotCodes));
        }
        $fallback = $legacyFallback ?? (bool) config('access.legacy_fallback', true);
        return $fallback ? $this->legacyRoleToRoleCodes($legacyRole) : [];
    }

    /**
     * null = gagal membaca RBAC (harus DENY), array = berhasil (boleh kosong).
     */
    public function roleCodesOrNull(User $user): ?array
    {
        $id = (int) $user->id;
        if (array_key_exists($id, $this->roleCache)) {
            return $this->roleCache[$id];
        }
        try {
            $pivot = $user->roles()->where('roles.is_active', 1)->pluck('code')->all();
        } catch (\Throwable $e) {
            // Kegagalan teknis bukan berarti akun belum dimigrasikan: tolak akses.
            Log::warning('Gagal membaca role RBAC pengguna; akses ditolak: '.$e->getMessage());
            return $this->roleCache[$id] = null;
        }
        return $this->roleCache[$id] = $this->mergeRoleCodes($pivot, $user->role);
    }

    public function roleCodes(User $user): array
    {
        return $this->roleCodesOrNull($user) ?? [];
    }

    public function hasRoleCode(User $user, string $code): bool
    {
        return in_array($code, $this->roleCodes($user), true);
    }

    /**
     * Super ditentukan oleh flag roles.is_super (bukan hardcode nama role).
     */
    public function hasSuperRole(User $user): bool
    {
        try {
            return $user->roles()->where('roles.is_active', 1)->where('roles.is_super', 1)->exists();
        } catch (\Throwable $e) {
            Log::warning('Gagal membaca role super; akses ditolak: '.$e->getMessage());
            return false;
        }
    }

    public function rbacReadable(User $user): bool
    {
        return $this->roleCodesOrNull($user) !== null;
    }
}
