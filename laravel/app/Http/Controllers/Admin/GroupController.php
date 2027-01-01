<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Access\MenuVisibilityService;
use App\Services\Access\PermissionService;
use App\Services\Access\LevelAccessService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Support\Audit;

class GroupController extends Controller
{
    public function index(Request $request)
    {
        $groups = DB::table('groups')->orderBy('id', 'desc')->paginate(10);
        $isSuperAdmin = app(PermissionService::class)->isSuperAdmin($request->user());
        $groupCodes = DB::table('groups')->where('is_active', 1)->orderBy('id')->get(['code', 'nama']);
        $groupCode = trim((string) $request->query('group_code', ''));

        $userQuery = DB::table('users')->where('is_active', 1);
        if ($isSuperAdmin && $groupCode) {
            $userQuery->whereExists(function ($query) use ($groupCode) {
                $query->selectRaw('1')
                    ->from('group_user as gu')
                    ->join('groups as g', 'g.id', '=', 'gu.group_id')
                    ->whereColumn('gu.user_id', 'users.id')
                    ->where('g.code', $groupCode);
            });
        }
        $accessUsers = $userQuery->orderBy('full_name')->paginate(10)->withQueryString();

        // Menu Individual tampil di awal saat membuka Grup
        $menus = DB::table('menus')->where('is_active', 1)->orderBy('sort_order')->orderBy('id')->get();
        $selectedMenuId = (int) $request->query('menu_id', 0);
        $selectedMenu = $selectedMenuId ? $menus->firstWhere('id', $selectedMenuId) : null;
        $menuUsers = [];
        $candidateUsers = collect();
        if ($selectedMenu) {
            $menuUsers = app(MenuVisibilityService::class)->usersWithAccessTo($selectedMenu->key_code);
            $allowedIds = array_map(fn ($row) => $row['user']->id, $menuUsers);
            $candidateUsers = DB::table('users')
                ->where('is_active', 1)
                ->whereNotIn('id', $allowedIds ?: [0])
                ->orderBy('full_name')
                ->get(['id', 'identifier', 'full_name', 'role']);
        }

        $levels = DB::table('levels')->orderBy('id')->get(['id', 'code', 'name']);
        $classes = DB::table('classes')->orderBy('level_id')->orderBy('name')->get(['id', 'level_id', 'name']);
        $professions = DB::table('roles')->where('is_active', 1)->orderBy('level', 'desc')->get(['code', 'name']);
        $levelAccess = DB::table('user_level_access as ula')
            ->join('levels as l', 'l.id', '=', 'ula.level_id')
            ->where('ula.is_active', 1)
            ->get(['ula.user_id', 'ula.level_id', 'ula.all_levels', 'ula.access_type', 'l.code'])
            ->groupBy('user_id');

        return view('admin.group.index', compact('groups', 'accessUsers', 'menus', 'selectedMenu', 'menuUsers', 'candidateUsers', 'levels', 'classes', 'professions', 'isSuperAdmin', 'groupCodes', 'groupCode', 'levelAccess'));
    }

    public function syncLevelAccess(Request $request, $userId)
    {
        abort_unless(app(PermissionService::class)->isSuperAdmin($request->user())
            || app(PermissionService::class)->isAdminSekolah($request->user()), 403);

        $data = $request->validate([
            'level_ids' => ['nullable', 'array'],
            'level_ids.*' => ['integer', 'distinct'],
            'all_levels' => ['nullable', 'boolean'],
            'access_type' => ['required', 'in:staff,unit_admin,teacher'],
        ]);

        $user = DB::table('users')->where('id', (int) $userId)->where('is_active', 1)->first();
        abort_if(! $user, 404, 'User tidak ditemukan.');

        $levelIds = DB::table('levels')
            ->whereIn('id', array_values(array_unique(array_map('intval', (array) ($data['level_ids'] ?? [])))))
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        DB::transaction(function () use ($user, $levelIds, $data) {
            DB::table('user_level_access')->where('user_id', $user->id)->delete();

            $allLevels = (bool) ($data['all_levels'] ?? false);
            if ($allLevels) {
                DB::table('user_level_access')->insert([
                    'user_id' => $user->id,
                    'level_id' => null,
                    'access_type' => $data['access_type'],
                    'all_levels' => true,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                return;
            }

            foreach ($levelIds as $levelId) {
                DB::table('user_level_access')->insert([
                    'user_id' => $user->id,
                    'level_id' => $levelId,
                    'access_type' => $data['access_type'],
                    'all_levels' => false,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        app(LevelAccessService::class)->clearCache($user);
        Audit::log($request, 'admin.level_access_updated', 'user', $user->id, [
            'level_count' => count($levelIds),
            'all_levels' => (bool) ($data['all_levels'] ?? false),
            'access_type' => $data['access_type'],
        ]);

        return back()->with('flash', ['type' => 'success', 'message' => 'Akses jenjang user berhasil diperbarui.']);
    }

    /** Cari kandidat user (belum punya akses) untuk multi-select; minimal 3 huruf. */
    public function searchMenuUsers(Request $request, $menuId)
    {
        $menu = DB::table('menus')->where('id', (int) $menuId)->where('is_active', 1)->first();
        abort_if(! $menu, 404, 'Menu tidak ditemukan.');

        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 3) {
            return response()->json(['items' => [], 'message' => 'Ketik minimal 3 huruf.']);
        }

        $allowedIds = app(MenuVisibilityService::class)->usersWithAccessTo($menu->key_code);
        $allowedIds = array_map(fn ($row) => $row['user']->id, $allowedIds);

        $like = '%' . $q . '%';
        $items = DB::table('users')
            ->where('is_active', 1)
            ->whereNotIn('id', $allowedIds ?: [0])
            ->where(function ($query) use ($like) {
                $query->where('full_name', 'like', $like)
                    ->orWhere('identifier', 'like', $like);
            })
            ->orderBy('full_name')
            ->limit(30)
            ->get(['id', 'identifier', 'full_name', 'role']);

        return response()->json(['items' => $items, 'count' => $items->count()]);
    }

    /** Cabut akses menu untuk beberapa user sekaligus (override can_view = 0). */
    public function revokeMenuUsers(Request $request, $menuId)
    {
        $menu = DB::table('menus')->where('id', (int) $menuId)->where('is_active', 1)->first();
        abort_if(! $menu, 404, 'Menu tidak ditemukan.');

        $userIds = array_values(array_unique(array_map('intval', (array) $request->input('revoke_user_ids', []))));
        $validIds = DB::table('users')->where('is_active', 1)->whereIn('id', $userIds)->pluck('id')->all();

        DB::transaction(function () use ($menu, $validIds) {
            foreach ($validIds as $userId) {
                DB::table('user_menu')->updateOrInsert(
                    ['user_id' => $userId, 'menu_id' => $menu->id],
                    ['can_view' => 0, 'updated_at' => now(), 'created_at' => now()]
                );
            }
        });

        Audit::log($request, 'admin.menu_users_revoked', 'menu', $menu->id, ['user_count' => count($validIds)]);

        return redirect()->route('admin.group', ['menu_id' => $menu->id])
            ->with('flash', ['type' => 'success', 'message' => count($validIds) . ' user dicabut aksesnya dari menu "' . $menu->label . '".']);
    }

    /** Tambah user (multi-select) ke akses menu individual, termasuk menu terlindungi. */
    public function syncMenuUsers(Request $request, $menuId)
    {
        $menu = DB::table('menus')->where('id', (int) $menuId)->where('is_active', 1)->first();
        abort_if(! $menu, 404, 'Menu tidak ditemukan.');

        $userIds = array_values(array_unique(array_map('intval', (array) $request->input('user_ids', []))));
        $validIds = DB::table('users')->where('is_active', 1)->whereIn('id', $userIds)->pluck('id')->all();

        DB::transaction(function () use ($menu, $validIds) {
            foreach ($validIds as $userId) {
                DB::table('user_menu')->updateOrInsert(
                    ['user_id' => $userId, 'menu_id' => $menu->id],
                    ['can_view' => 1, 'updated_at' => now(), 'created_at' => now()]
                );
            }
        });

        Audit::log($request, 'admin.menu_users_added', 'menu', $menu->id, ['user_count' => count($validIds)]);

        return redirect()->route('admin.group', ['menu_id' => $menu->id])
            ->with('flash', ['type' => 'success', 'message' => count($validIds) . ' user ditambahkan ke akses menu "' . $menu->label . '".']);
    }

    public function create()
    {
        $group = null;
        return view('admin.group.form', compact('group'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:groups,code',
            'nama' => 'required|string|max:255',
            'group_level' => 'required|in:admin,user_biasa',
            'deskripsi' => 'nullable|string',
            'is_active' => 'nullable|boolean',
        ]);

        $id = DB::table('groups')->insertGetId([
            'code' => $validated['code'],
            'nama' => $validated['nama'],
            'group_level' => $validated['group_level'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'is_active' => $request->boolean('is_active', true),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Audit::log($request, 'admin.group_created', 'group', $id, ['code' => $validated['code']]);

        return redirect()->route('admin.group')->with('flash', ['type' => 'success', 'message' => 'Group berhasil ditambahkan.']);
    }

    public function edit($id)
    {
        $group = DB::table('groups')->find((int) $id);
        if (! $group) {
            abort(404, 'Group tidak ditemukan.');
        }
        return view('admin.group.form', compact('group'));
    }

    public function update(Request $request, $id)
    {
        $id = (int) $id;
        if (! DB::table('groups')->where('id', $id)->exists()) {
            abort(404, 'Group tidak ditemukan.');
        }

        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:groups,code,' . $id,
            'nama' => 'required|string|max:255',
            'group_level' => 'required|in:admin,user_biasa',
            'deskripsi' => 'nullable|string',
            'is_active' => 'nullable|boolean',
        ]);

        DB::table('groups')->where('id', $id)->update([
            'code' => $validated['code'],
            'nama' => $validated['nama'],
            'group_level' => $validated['group_level'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'is_active' => $request->boolean('is_active', false),
            'updated_at' => now(),
        ]);

        Audit::log($request, 'admin.group_updated', 'group', $id, ['code' => $validated['code']]);

        return redirect()->route('admin.group')->with('flash', ['type' => 'success', 'message' => 'Group berhasil diupdate.']);
    }

    public function destroy(Request $request, $id)
    {
        $id = (int) $id;
        $deleted = DB::table('groups')->where('id', $id)->delete();
        if (! $deleted) {
            abort(404, 'Group tidak ditemukan.');
        }

        Audit::log($request, 'admin.group_deleted', 'group', $id, []);

        return redirect()->route('admin.group')->with('flash', ['type' => 'success', 'message' => 'Group berhasil dihapus.']);
    }

    public function menus($id)
    {
        $group = DB::table('groups')->find((int) $id);
        abort_if(! $group, 404, 'Group tidak ditemukan.');
        $menus = DB::table('menus')->orderBy('sort_order')->orderBy('id')->get();
        $assigned = DB::table('group_menu')->where('group_id', $id)->pluck('menu_id')->map(fn ($v) => (int) $v)->all();
        return view('admin.group.menus', compact('group', 'menus', 'assigned'));
    }

    public function syncMenus(Request $request, $id)
    {
        $group = DB::table('groups')->find((int) $id);
        abort_if(! $group, 404, 'Group tidak ditemukan.');
        $menuIds = array_map('intval', (array) $request->input('menu_ids', []));
        $validIds = DB::table('menus')
            ->whereIn('id', $menuIds)
            ->whereNull('required_level')
            ->pluck('id')
            ->map(fn ($v) => (int) $v)
            ->all();

        DB::transaction(function () use ($id, $validIds) {
            DB::table('group_menu')->where('group_id', $id)->delete();
            foreach ($validIds as $menuId) {
                DB::table('group_menu')->insertOrIgnore([
                    'group_id' => $id,
                    'menu_id' => $menuId,
                    'can_view' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        Audit::log($request, 'admin.group_menus_synced', 'group', $id, ['menu_count' => count($validIds)]);

        return redirect()->route('admin.group.menus', $id)->with('flash', ['type' => 'success', 'message' => 'Menu group berhasil diperbarui.']);
    }

    public function userMenus($id)
    {
        $user = DB::table('users')->where('id', (int) $id)->first();
        abort_if(! $user, 404, 'User tidak ditemukan.');
        $menus = DB::table('menus')
            ->where('is_active', 1)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
        $assigned = DB::table('user_menu')
            ->where('user_id', $id)
            ->get(['menu_id', 'can_view'])
            ->mapWithKeys(fn ($row) => [(int) $row->menu_id => (bool) $row->can_view]);

        return view('admin.group.user-menus', compact('user', 'menus', 'assigned'));
    }

    public function syncUserMenus(Request $request, $id)
    {
        $user = DB::table('users')->where('id', (int) $id)->first();
        abort_if(! $user, 404, 'User tidak ditemukan.');
        $allowedIds = DB::table('menus')->where('is_active', 1)->whereNull('required_level')->pluck('id')->all();
        $menuIds = array_map('intval', (array) $request->input('menu_ids', []));
        $menuIds = array_values(array_unique(array_intersect($allowedIds, $menuIds)));

        DB::transaction(function () use ($id, $menuIds) {
            DB::table('user_menu')->where('user_id', $id)->delete();
            foreach ($menuIds as $menuId) {
                DB::table('user_menu')->insert([
                    'user_id' => $id,
                    'menu_id' => $menuId,
                    'can_view' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        Audit::log($request, 'admin.user_menus_synced', 'user', $id, ['menu_count' => count($menuIds)]);

        return redirect()->route('admin.group.user.menus', $id)->with('flash', ['type' => 'success', 'message' => 'Akses menu user berhasil diperbarui.']);
    }

    public function users($id)
    {
        $group = DB::table('groups')->find((int) $id);
        abort_if(! $group, 404, 'Group tidak ditemukan.');
        $users = DB::table('users')
            ->where('is_active', 1)
            ->orderBy('full_name')
            ->limit(500)
            ->get(['id', 'identifier', 'full_name', 'role', 'is_active']);
        $assigned = DB::table('group_user')->where('group_id', $id)->pluck('user_id')->map(fn ($v) => (int) $v)->all();
        return view('admin.group.users', compact('group', 'users', 'assigned'));
    }

    public function syncUsers(Request $request, $id)
    {
        $group = DB::table('groups')->find((int) $id);
        abort_if(! $group, 404, 'Group tidak ditemukan.');
        $userIds = array_map('intval', (array) $request->input('user_ids', []));
        $validIds = DB::table('users')->whereIn('id', $userIds)->pluck('id')->map(fn ($v) => (int) $v)->all();

        DB::transaction(function () use ($id, $validIds) {
            DB::table('group_user')->where('group_id', $id)->delete();
            foreach ($validIds as $userId) {
                DB::table('group_user')->insertOrIgnore([
                    'group_id' => $id,
                    'user_id' => $userId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        Audit::log($request, 'admin.group_users_synced', 'group', $id, ['user_count' => count($validIds)]);

        return redirect()->route('admin.group.users', $id)->with('flash', ['type' => 'success', 'message' => 'Anggota group berhasil diperbarui.']);
    }
}
