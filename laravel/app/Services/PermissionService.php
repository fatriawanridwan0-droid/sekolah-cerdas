<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

/**
 * Pemeriksaan izin RBAC untuk satu sekolah per instalasi.
 *
 * Aturan:
 * - super_admin       : semua izin.
 * - admin_sekolah     : semua izin kecuali yang ditandai is_super_only (modul baru otomatis terbuka).
 * - peran lain        : hanya izin yang terdaftar di role_permissions untuk peran aktifnya.
 * - akun nonaktif / peran nonaktif / peran kedaluwarsa tidak memberi izin.
 *
 * Data scope (siapa/kelas mana) diperiksa terpisah lewat Policy, mis. ClassAccessPolicy.
 */
class PermissionService
{
    /** Urutan scope dari terluas ke tersempit. */
    private const SCOPE_RANK = ['all' => 4, 'school' => 3, 'assigned' => 2, 'own' => 1, 'children' => 0];

    /** @var array<int, Collection> peran aktif per user (memo per request) */
    private array $roleMemo = [];

    /** @var array<int, array<string, true>> kode izin per user (memo per request) */
    private array $permissionMemo = [];

    /** @var array<string, true>|null */
    private ?array $superOnly = null;

    /** Peran aktif (belum kedaluwarsa) milik user. */
    public function activeRoles(User $user): Collection
    {
        if (isset($this->roleMemo[$user->id])) {
            return $this->roleMemo[$user->id];
        }
        $roles = DB::table('user_roles as ur')
            ->join('roles as r', 'r.id', '=', 'ur.role_id')
            ->where('ur.user_id', $user->id)
            ->where('ur.is_active', 1)
            ->where('r.is_active', 1)
            ->where(function ($q) {
                $q->whereNull('ur.expires_at')->orWhere('ur.expires_at', '>', now());
            })
            ->get(['r.id as role_id', 'r.code', 'r.data_scope', 'ur.scope_type', 'ur.scope_id']);

        return $this->roleMemo[$user->id] = $roles->isEmpty() ? $this->legacyFallbackRoles($user) : $roles;
    }

    /**
     * Akun yang belum pernah punya baris user_roles sama sekali (belum dipetakan) mengikuti kolom lama users.role,
     * sehingga tidak terkunci sebelum seeder dijalankan. Akun yang perannya sengaja dicabut (baris ada, nonaktif)
     * tidak mendapat fallback.
     */
    private function legacyFallbackRoles(User $user): Collection
    {
        $roleCode = self::LEGACY_ROLE_MAP[$user->role] ?? null;
        if (! $roleCode || DB::table('user_roles')->where('user_id', $user->id)->exists()) {
            return collect();
        }

        return DB::table('roles')->where('code', $roleCode)->where('is_active', 1)
            ->get([DB::raw('id as role_id'), 'code', 'data_scope', DB::raw('NULL as scope_type'), DB::raw('NULL as scope_id')]);
    }

    /** Jumlah akun aktif yang memegang super_admin aktif (untuk melindungi super admin terakhir). */
    public function activeSuperAdminCount(): int
    {
        return (int) DB::table('user_roles as ur')
            ->join('roles as r', 'r.id', '=', 'ur.role_id')
            ->join('users as u', 'u.id', '=', 'ur.user_id')
            ->where('r.code', 'super_admin')->where('r.is_active', 1)
            ->where('ur.is_active', 1)->where('u.is_active', 1)
            ->where(function ($q) {
                $q->whereNull('ur.expires_at')->orWhere('ur.expires_at', '>', now());
            })
            ->distinct()->count('ur.user_id');
    }

    /**
     * Apakah $actor boleh mengelola akun $targetId (ubah data, reset password, atur akses).
     * Akun super_admin hanya oleh super_admin; akun admin_sekolah hanya oleh super_admin/admin_sekolah.
     * Mencegah pemegang role/hak khusus biasa mengambil alih akun berhak lebih tinggi.
     */
    public function canManageUser(User $actor, int $targetId): bool
    {
        $codes = DB::table('user_roles as ur')->join('roles as r', 'r.id', '=', 'ur.role_id')
            ->where('ur.user_id', $targetId)->where('ur.is_active', 1)->pluck('r.code')->all();
        if ($codes === [] && DB::table('users')->where('id', $targetId)->value('role') === 'admin') {
            $codes = ['admin_sekolah']; // admin lama yang belum dipetakan
        }
        if (in_array('super_admin', $codes, true)) {
            return $this->isSuperAdmin($actor);
        }
        if (in_array('admin_sekolah', $codes, true)) {
            return $this->isSuperAdmin($actor) || $this->isSchoolAdmin($actor);
        }

        return true;
    }

    public function hasRole(User $user, string $roleCode): bool
    {
        return $this->activeRoles($user)->contains('code', $roleCode);
    }

    public function isSuperAdmin(User $user): bool
    {
        return $this->hasRole($user, 'super_admin');
    }

    public function isSchoolAdmin(User $user): bool
    {
        return $this->hasRole($user, 'admin_sekolah');
    }

    /** Apakah user boleh memakai izin/ability ini (tanpa pemeriksaan data scope). */
    public function allows(User $user, string $ability): bool
    {
        if (! $user->is_active) {
            return false;
        }
        $roles = $this->activeRoles($user);
        if ($roles->isEmpty()) {
            return false;
        }
        if ($roles->contains('code', 'super_admin')) {
            return true;
        }
        if ($roles->contains('code', 'admin_sekolah') && ! isset($this->superOnlyCodes()[$ability])) {
            return true;
        }

        return isset($this->permissionCodes($user)[$ability]);
    }

    /** Scope data terluas dari peran aktif: all > school > assigned > own > children, atau 'none'. */
    public function dataScope(User $user): string
    {
        $best = 'none';
        $bestRank = -1;
        foreach ($this->activeRoles($user) as $role) {
            $rank = self::SCOPE_RANK[$role->data_scope] ?? -1;
            if ($rank > $bestRank) {
                $best = $role->data_scope;
                $bestRank = $rank;
            }
        }

        return $best;
    }

    /** ID kelas yang diberi peran berscope kelas (mis. wali_kelas) untuk user ini. */
    public function scopedClassIds(User $user): array
    {
        return $this->activeRoles($user)
            ->where('scope_type', 'class')
            ->pluck('scope_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * Berikan peran ke user. Idempoten: memanggil ulang untuk kombinasi yang sama hanya mengaktifkannya kembali.
     */
    public function assign(User $user, string $roleCode, ?string $scopeType = null, ?int $scopeId = null, ?int $assignedBy = null, ?string $expiresAt = null): void
    {
        $roleId = DB::table('roles')->where('code', $roleCode)->value('id');
        if (! $roleId) {
            throw new InvalidArgumentException("Peran '{$roleCode}' tidak ditemukan.");
        }
        if (($scopeType === null) !== ($scopeId === null)) {
            throw new InvalidArgumentException('scope_type dan scope_id harus diisi bersamaan atau dikosongkan bersamaan.');
        }
        $scopeKey = $scopeType === null ? '' : $scopeType.':'.$scopeId;

        DB::table('user_roles')->updateOrInsert(
            ['user_id' => $user->id, 'role_id' => $roleId, 'scope_key' => $scopeKey],
            [
                'scope_type' => $scopeType,
                'scope_id' => $scopeId,
                'assigned_by' => $assignedBy,
                'assigned_at' => now(),
                'expires_at' => $expiresAt,
                'is_active' => 1,
            ]
        );
        $this->forget($user);
    }

    /** Peran bawaan untuk akun baru berdasarkan kolom lama users.role. super_admin selalu diberikan manual. */
    public const LEGACY_ROLE_MAP = ['admin' => 'admin_sekolah', 'teacher' => 'guru', 'student' => 'siswa'];

    /**
     * Beri peran RBAC bawaan ke akun yang baru dibuat (lewat panel admin atau aktivasi mandiri siswa),
     * sehingga akun langsung berfungsi tanpa menunggu langkah admin tambahan.
     * Tidak pernah menggagalkan pembuatan akun: bila tabel RBAC belum siap, hanya dicatat di log.
     */
    public function syncLegacyRole(int $userId, ?int $assignedBy = null): void
    {
        try {
            $user = User::find($userId);
            $roleCode = $user ? (self::LEGACY_ROLE_MAP[$user->role] ?? null) : null;
            if ($roleCode) {
                $this->assign($user, $roleCode, null, null, $assignedBy);
            }
        } catch (QueryException $e) {
            Log::warning('Sinkron peran RBAC gagal (jalankan php artisan migrate): '.$e->getMessage());
        }
    }

    /** Buang memo setelah peran diubah dalam request yang sama. */
    public function forget(User $user): void
    {
        unset($this->roleMemo[$user->id], $this->permissionMemo[$user->id]);
    }

    /** @return array<string, true> */
    private function permissionCodes(User $user): array
    {
        if (isset($this->permissionMemo[$user->id])) {
            return $this->permissionMemo[$user->id];
        }
        $roleIds = $this->activeRoles($user)->pluck('role_id')->unique()->all();
        $codes = $roleIds === [] ? [] : DB::table('role_permissions as rp')
            ->join('permissions as p', 'p.id', '=', 'rp.permission_id')
            ->whereIn('rp.role_id', $roleIds)
            ->where('p.is_super_only', 0)
            ->pluck('p.code')
            ->all();

        // Hak khusus per pengguna (di luar role), belum kedaluwarsa; izin super-only tidak pernah berlaku.
        $direct = DB::table('user_permissions as up')
            ->join('permissions as p', 'p.id', '=', 'up.permission_id')
            ->where('up.user_id', $user->id)
            ->where('p.is_super_only', 0)
            ->where(function ($q) {
                $q->whereNull('up.expires_at')->orWhere('up.expires_at', '>', now());
            })
            ->pluck('p.code')
            ->all();

        return $this->permissionMemo[$user->id] = array_fill_keys(array_merge($codes, $direct), true);
    }

    /** @return array<string, true> */
    private function superOnlyCodes(): array
    {
        return $this->superOnly ??= array_fill_keys(
            DB::table('permissions')->where('is_super_only', 1)->pluck('code')->all(),
            true
        );
    }
}
