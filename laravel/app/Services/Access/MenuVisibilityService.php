<?php

namespace App\Services\Access;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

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
            $groupIds = DB::table('group_user')
                ->join('groups', 'groups.id', '=', 'group_user.group_id')
                ->where('group_user.user_id', $user->id)
                ->where('groups.is_active', 1)
                ->pluck('groups.id');

            if ($groupIds->isEmpty()) {
                return $this->userMenuCache[$id] = [];
            }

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

            return $this->userMenuCache[$id] = $keys;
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
            return $fallback; // fallback ke perilaku lama (Lapis 2/role)
        }
        return $this->canViewMenu($user, $menuKey);
    }
}
