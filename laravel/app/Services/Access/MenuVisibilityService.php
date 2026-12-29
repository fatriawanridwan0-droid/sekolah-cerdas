<?php

namespace App\Services\Access;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class MenuVisibilityService
{
    /**
     * Ambil menu yang boleh ditampilkan untuk user (Lapis 3).
     * Aturan: menu tampil jika user punya group aktif yang punya can_view=1 ke menu aktif.
     * Super-admin (level/role super) tetap boleh ditangani terpisah oleh caller.
     *
     * Hasil di-cache per user per request (memoization) untuk menghindari N+1 query.
     */
    private array $userMenuCache = [];

    public function visibleMenuKeysForUser(User $user): array
    {
        $id = (int) $user->id;
        if (array_key_exists($id, $this->userMenuCache)) {
            return $this->userMenuCache[$id];
        }

        try {
            $isSuper = app(PermissionService::class)->isSuperAdmin($user);
            $isAdmin = $isSuper || app(PermissionService::class)->isAdminSekolah($user);
            $roleCodes = app(AccountAccessService::class)->roleCodes($user);
            $isTeacher = in_array('guru', $roleCodes, true) || $user->role === 'teacher';
            $isStudent = in_array('siswa', $roleCodes, true) || $user->role === 'student';

            $menuRows = DB::table('menus')
                ->where('is_active', 1)
                ->get(['id', 'key_code'])
                ->map(function ($menu) {
                    $menu->required_level = Schema::hasColumn('menus', 'required_level')
                        ? DB::table('menus')->where('id', $menu->id)->value('required_level')
                        : null;
                    return $menu;
                });
            $allowedByLevel = $menuRows->filter(function ($menu) use ($isSuper, $isAdmin, $isTeacher, $isStudent) {
                return match ($menu->required_level) {
                    'super_admin' => $isSuper,
                    'admin' => $isSuper || $isAdmin,
                    'teacher' => $isTeacher,
                    'student' => $isStudent,
                    default => true,
                };
            })->keyBy('id');

            $userOverrides = Schema::hasTable('user_menu')
                ? DB::table('user_menu')
                    ->where('user_id', $user->id)
                    ->get(['menu_id', 'can_view'])
                    ->mapWithKeys(fn ($row) => [(int) $row->menu_id => (bool) $row->can_view])
                : collect();

            $groupIds = DB::table('group_user')
                ->join('groups', 'groups.id', '=', 'group_user.group_id')
                ->where('group_user.user_id', $user->id)
                ->where('groups.is_active', 1)
                ->pluck('groups.id');

            $keys = DB::table('group_menu')
                ->join('menus', 'menus.id', '=', 'group_menu.menu_id')
                ->whereIn('group_menu.group_id', $groupIds)
                ->where('group_menu.can_view', 1)
                ->where('menus.is_active', 1)
                ->orderBy('menus.sort_order')
                ->pluck('menus.key_code')
                ->unique()
                ->values()
                ->all();

            $keys = collect($keys)
                ->filter(fn ($key) => $allowedByLevel->contains(fn ($menu) => $menu->key_code === $key));

            foreach ($userOverrides as $menuId => $canView) {
                $menu = $allowedByLevel->get($menuId);
                if (! $menu) {
                    continue;
                }
                if ($canView) {
                    $keys->push($menu->key_code);
                } else {
                    $keys = $keys->reject(fn ($key) => $key === $menu->key_code);
                }
            }

            return $this->userMenuCache[$id] = $keys->unique()->values()->all();
        } catch (\Throwable $e) {
            Log::warning('Gagal membaca visibilitas menu: ' . $e->getMessage());
            return $this->userMenuCache[$id] = [];
        }
    }

    public function canViewMenu(User $user, string $menuKey): bool
    {
        return in_array($menuKey, $this->visibleMenuKeysForUser($user), true);
    }

    /**
     * Lapis 3 aktif hanya bila user sudah punya assignment group.
     * Ini mencegah menu hilang tiba-tiba sebelum data group di-setup.
     */
    public function hasGroupAssignments(User $user): bool
    {
        try {
            return DB::table('group_user')->where('user_id', $user->id)->exists();
        } catch (\Throwable $e) {
            Log::warning('Gagal membaca assignment group: ' . $e->getMessage());
            return false;
        }
    }

    public function shouldShowMenu(User $user, string $menuKey, bool $fallback = true): bool
    {
        if (! $this->hasGroupAssignments($user)) {
            $menuAccessLevel = Schema::hasColumn('menus', 'required_level')
                ? DB::table('menus')->where('key_code', $menuKey)->value('required_level')
                : null;
            $hasExplicitOverride = Schema::hasTable('user_menu')
                ? DB::table('user_menu')->where('user_id', $user->id)
                    ->whereExists(function ($query) use ($menuKey) {
                        $query->selectRaw('1')
                            ->from('menus')
                            ->whereColumn('menus.id', 'user_menu.menu_id')
                            ->where('menus.key_code', $menuKey);
                    })->exists()
                : false;
            if ($menuAccessLevel === null && ! $hasExplicitOverride) {
                return $fallback;
            }
        }
        return $this->canViewMenu($user, $menuKey);
    }
}
