<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Support\Audit;

class GroupController extends Controller
{git 
    public function index()
    {
        $groups = DB::table('groups')->orderBy('id', 'desc')->paginate(10);
        $accessUsers = DB::table('users')
            ->where('is_active', 1)
            ->orderBy('full_name')
            ->limit(500)
            ->get(['id', 'identifier', 'full_name', 'role']);

        return view('admin.group.index', compact('groups', 'accessUsers'));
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
