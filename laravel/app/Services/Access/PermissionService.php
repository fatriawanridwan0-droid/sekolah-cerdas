<?php

namespace App\Services\Access;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PermissionService
{
    private ?array $permissionCodes = null;

    public function __construct(private readonly AccountAccessService $accounts)
    {
    }

    public function isSuperAdmin(User $user): bool
    {
        return $this->accounts->hasRoleCode($user, 'super_admin');
    }

    public function isAdminSekolah(User $user): bool
    {
        return $this->accounts->hasRoleCode($user, 'admin_sekolah');
    }

    public function rbacReadable(User $user): bool
    {
        return $this->accounts->rbacReadable($user);
    }

    public function roleCodes(User $user): array
    {
        return $this->accounts->roleCodes($user);
    }

    /**
     * Registri permission (tabel permissions), di-memo per instance/request.
     * Modul baru cukup menambah baris permission; tidak perlu mengubah logika Gate.
     */
    public function permissionCodes(): array
    {
        if ($this->permissionCodes === null) {
            $this->permissionCodes = DB::table('permissions')->pluck('code')->all();
        }
        return $this->permissionCodes;
    }

    public function isRegistered(string $ability): bool
    {
        try {
            return in_array($ability, $this->permissionCodes(), true);
        } catch (\Throwable $e) {
            Log::warning('Registri permission gagal dibaca: '.$e->getMessage());
            return false;
        }
    }

    /**
     * Permission yang benar-benar dimiliki lewat role (tanpa aturan otomatis admin).
     */
    public function grantedPermissions(User $user): array
    {
        try {
            $roleIds = DB::table('roles')->whereIn('code', $this->roleCodes($user))->pluck('id');
            if ($roleIds->isEmpty()) {
                return [];
            }
            return DB::table('role_permissions as rp')
                ->join('permissions as p', 'p.id', '=', 'rp.permission_id')
                ->whereIn('rp.role_id', $roleIds)
                ->pluck('p.code')->unique()->values()->all();
        } catch (\Throwable $e) {
            Log::warning('Gagal membaca permission pengguna; akses ditolak: '.$e->getMessage());
            return [];
        }
    }

    public function allows(User $user, string $ability): bool
    {
        return $this->decide(
            $this->roleCodes($user),
            $this->grantedPermissions($user),
            $ability,
            $this->isSuperOnly($ability),
            $this->isRegistered($ability)
        );
    }

    /**
     * Inti keputusan akses (murni, mudah diuji):
     * - ability tidak terdaftar: DENY.
     * - super_admin: ALLOW untuk ability terdaftar.
     * - admin_sekolah: ALLOW untuk ability terdaftar non-super-only.
     * - role lain: hanya bila permission diberikan.
     * - tanpa role/permission: DENY.
     */
    public function decide(array $roleCodes, array $grantedPermissions, string $ability, bool $abilityIsSuperOnly, bool $abilityIsRegistered = true): bool
    {
        if (! $abilityIsRegistered) {
            return false;
        }
        if (in_array('super_admin', $roleCodes, true)) {
            return true;
        }
        if (in_array('admin_sekolah', $roleCodes, true)) {
            return ! $abilityIsSuperOnly;
        }
        return in_array($ability, $grantedPermissions, true);
    }

    public function isSuperOnly(string $ability): bool
    {
        if (str_starts_with($ability, 'system.')) {
            return true;
        }
        if (! $this->isRegistered($ability)) {
            return true;
        }
        try {
            return DB::table('permissions')->where('code', $ability)->where('is_super_only', 1)->exists();
        } catch (\Throwable $e) {
            Log::warning('Gagal memeriksa status super-only; dianggap tertutup: '.$e->getMessage());
            return true;
        }
    }

    /**
     * Daftar data scope yang dimiliki (belum menegakkan query apa pun).
     *
     * @return string[]
     */
    public function dataScopes(User $user): array
    {
        try {
            $scopes = DB::table('roles')->whereIn('code', $this->roleCodes($user))->pluck('data_scope')->unique()->values()->all();
        } catch (\Throwable $e) {
            Log::warning('Gagal membaca data scope; akses ditolak: '.$e->getMessage());
            return [];
        }
        if (! $scopes) {
            $scopes = match ($user->role) {
                'admin' => ['school'],
                'teacher' => ['assigned'],
                'student' => ['own'],
                default => [],
            };
        }
        return $scopes;
    }

    /**
     * Scope yang sudah punya sumber data dan boleh ditegakkan.
     *
     * @return string[]
     */
    public function enforceableScopes(User $user): array
    {
        return array_values(array_filter(
            $this->dataScopes($user),
            fn (string $scope) => (\App\Support\DataScope::tryFrom($scope)?->isEnforceable() ?? false)
        ));
    }
}
