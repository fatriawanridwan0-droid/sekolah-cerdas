<?php

namespace App\Services\Access;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class LevelAccessService
{
    private array $cache = [];

    public function clearCache(User $user): void
    {
        unset($this->cache[(int) $user->id]);
    }

    public function levelIds(User $user): array
    {
        $id = (int) $user->id;
        if (array_key_exists($id, $this->cache)) {
            return $this->cache[$id];
        }

        if (! Schema::hasTable('user_level_access')) {
            return $this->cache[$id] = [];
        }

        $rows = DB::table('user_level_access')
            ->where('user_id', $id)
            ->where('is_active', 1)
            ->get(['level_id', 'all_levels']);

        if ($rows->contains(fn ($row) => (bool) $row->all_levels)) {
            return $this->cache[$id] = DB::table('levels')->pluck('id')->map(fn ($levelId) => (int) $levelId)->all();
        }

        return $this->cache[$id] = $rows->pluck('level_id')->map(fn ($levelId) => (int) $levelId)->unique()->values()->all();
    }

    public function canAccessLevel(User $user, int $levelId): bool
    {
        if (app(PermissionService::class)->isSuperAdmin($user)) {
            return true;
        }

        return in_array($levelId, $this->levelIds($user), true);
    }

    public function allLevelUser(User $user): bool
    {
        if (app(PermissionService::class)->isSuperAdmin($user)) {
            return true;
        }

        if (! Schema::hasTable('user_level_access')) {
            return false;
        }

        return DB::table('user_level_access')
            ->where('user_id', $user->id)
            ->where('is_active', 1)
            ->where('all_levels', 1)
            ->exists();
    }

    public function effectiveLevelCode(User $user): ?string
    {
        $levelCode = strtoupper((string) session('view_level', ''));
        $levels = DB::table('levels')->get(['id', 'code']);
        $level = $levels->first(fn ($row) => strtoupper((string) $row->code) === $levelCode);

        if ($level && $this->canAccessLevel($user, (int) $level->id)) {
            return strtoupper((string) $level->code);
        }

        $userLevelIds = $this->levelIds($user);
        $first = $levels->first(fn ($row) => in_array((int) $row->id, $userLevelIds, true));
        return $first ? strtoupper((string) $first->code) : null;
    }
}
