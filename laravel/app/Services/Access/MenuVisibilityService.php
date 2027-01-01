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

            // Super-admin selalu melihat seluruh menu aktif sesuai levelnya.
            // User tanpa assignment group_user mendapat fallback menu sesuai level
            // (mencegah sidebar kosong sebelum group di-setup).
            // User lain tetap mengikuti group_menu (Lapis 3).
            $keys = ($isSuper || $groupIds->isEmpty())
                ? $allowedByLevel->pluck('key_code')->values()->all()
                : DB::table('group_menu')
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
                // Override individual berlaku juga untuk menu terlindungi (required_level),
                // sehingga admin bisa memberi akses ke user tertentu lewat multi-select.
                $menu = $allowedByLevel->get($menuId)
                    ?: DB::table('menus')->where('id', $menuId)->where('is_active', 1)->first(['id', 'key_code']);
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

    /**
     * Daftar user aktif yang memiliki akses ke menu tertentu beserta sumber aksesnya.
     * Mengikuti aturan yang sama dengan visibleMenuKeysForUser() (level / grup / override).
     *
     * @return array<int, array{user: object, source: string}>
     */
    public function usersWithAccessTo(string $menuKey): array
    {
        $menu = DB::table('menus')->where('key_code', $menuKey)->where('is_active', 1)->first(['id', 'key_code', 'required_level']);
        if (! $menu) {
            return [];
        }

        $accounts = app(AccountAccessService::class);
        $users = DB::table('users')->where('is_active', 1)->orderBy('full_name')->get(['id', 'identifier', 'full_name', 'role', 'class_id']);

        $roleMap = [];
        foreach (DB::table('user_roles as ur')->join('roles as r', 'r.id', '=', 'ur.role_id')->where('r.is_active', 1)->get(['ur.user_id', 'r.code']) as $row) {
            $roleMap[(int) $row->user_id][] = $row->code;
        }
        $groupIdsByUser = [];
        foreach (DB::table('group_user as gu')->join('groups as g', 'g.id', '=', 'gu.group_id')->where('g.is_active', 1)->get(['gu.user_id', 'gu.group_id']) as $row) {
            $groupIdsByUser[(int) $row->user_id][] = (int) $row->group_id;
        }
        $allowedGroupIds = DB::table('group_menu')->where('menu_id', $menu->id)->where('can_view', 1)->pluck('group_id')->map(fn ($v) => (int) $v)->all();
        $overrides = DB::table('user_menu')->where('menu_id', $menu->id)->get(['user_id', 'can_view'])
            ->mapWithKeys(fn ($row) => [(int) $row->user_id => (bool) $row->can_view]);

        // Pemetaan kelas & jenjang untuk filter "by kelas dan turunannya"
        $classRows = DB::table('classes')->get(['id', 'level_id', 'homeroom_teacher_id']);
        $classLevel = [];
        $classByUser = [];
        foreach ($classRows as $c) {
            $classLevel[(int) $c->id] = (int) $c->level_id;
            if ($c->homeroom_teacher_id) {
                $classByUser[(int) $c->homeroom_teacher_id][] = (int) $c->id;
            }
        }
        if (Schema::hasTable('class_teacher_access')) {
            foreach (DB::table('class_teacher_access')->where('status', 'accepted')->get(['teacher_id', 'class_id']) as $r) {
                $classByUser[(int) $r->teacher_id][] = (int) $r->class_id;
            }
        }

        $result = [];
        foreach ($users as $user) {
            $id = (int) $user->id;
            $codes = $roleMap[$id] ?? $accounts->mergeRoleCodes([], $user->role);
            $isSuper = in_array('super_admin', $codes, true);
            $isAdmin = $isSuper || in_array('admin_sekolah', $codes, true);
            $isTeacher = in_array('guru', $codes, true) || $user->role === 'teacher';
            $isStudent = in_array('siswa', $codes, true) || $user->role === 'student';

            $levelOk = match ($menu->required_level) {
                'super_admin' => $isSuper,
                'admin' => $isSuper || $isAdmin,
                'teacher' => $isTeacher,
                'student' => $isStudent,
                default => true,
            };
            $userGroups = $groupIdsByUser[$id] ?? [];
            $groupOk = $levelOk && ! empty(array_intersect($userGroups, $allowedGroupIds));
            $hasGroups = ! empty($userGroups);
            $override = $overrides->get($id);

            $can = $override !== null
                ? $override
                : (($isSuper || ! $hasGroups) ? $levelOk : $groupOk);

            if ($can) {
                $source = $override === true ? 'Individual' : ($hasGroups && $groupOk ? 'Grup' : 'Level / Role');
                $classIds = $classByUser[$id] ?? [];
                if ($user->class_id) {
                    $classIds[] = (int) $user->class_id;
                }
                $classIds = array_values(array_unique($classIds));
                $levelIds = array_values(array_unique(array_map(
                    fn ($cid) => $classLevel[$cid] ?? null,
                    $classIds
                )));
                $levelIds = array_values(array_filter($levelIds, fn ($v) => $v !== null));
                $profesi = $codes[0] ?? $user->role;

                $result[] = [
                    'user' => $user,
                    'source' => $source,
                    'profesi' => $profesi,
                    'class_ids' => $classIds,
                    'level_ids' => $levelIds,
                ];
            }
        }

        return $result;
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
