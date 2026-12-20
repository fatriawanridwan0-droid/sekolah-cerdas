<?php

namespace App\Services\Access;

use App\Models\User;
use App\Support\DataScope;
use Illuminate\Support\Facades\DB;

class PermissionService
{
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

    public function roleCodes(User $user): array
    {
        return $this->accounts->roleCodes($user);
    }

    /**
     * Permission yang benar-benar dimiliki lewat role (tanpa aturan otomatis admin).
     */
    public function grantedPermissions(User $user): array
    {
        $roleIds = DB::table('roles')->whereIn('code', $this->roleCodes($user))->pluck('id');
        if ($roleIds->isEmpty()) {
            return [];
        }
        return DB::table('role_permissions as rp')
            ->join('permissions as p', 'p.id', '=', 'rp.permission_id')
            ->whereIn('rp.role_id', $roleIds)
            ->pluck('p.code')->unique()->values()->all();
    }

    public function allows(User $user, string $ability): bool
    {
        return $this->decide(
            $this->roleCodes($user),
            $this->grantedPermissions($user),
            $ability,
            $this->isSuperOnly($ability)
        );
    }

    /**
     * Inti keputusan akses (murni, mudah diuji):
     * - super_admin selalu diizinkan, termasuk ability baru.
     * - admin_sekolah diizinkan kecuali ability super-only.
     * - role lain hanya bila permission diberikan.
     * - tanpa role/permission: ditolak (default deny).
     */
    public function decide(array $roleCodes, array $grantedPermissions, string $ability, bool $abilityIsSuperOnly): bool
    {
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
        return DB::table('permissions')->where('code', $ability)->where('is_super_only', 1)->exists();
    }

    /**
     * Daftar data scope yang dimiliki (belum menegakkan query apa pun).
     *
     * @return string[]
     */
    public function dataScopes(User $user): array
    {
        $scopes = DB::table('roles')->whereIn('code', $this->roleCodes($user))->pluck('data_scope')->unique()->values()->all();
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
            fn (string $scope) => (DataScope::tryFrom($scope)?->isEnforceable() ?? false)
        ));
    }
}
