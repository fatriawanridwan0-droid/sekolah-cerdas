<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RoleController extends Controller
{
    public function index()
    {
        $roles = DB::table('roles as r')
            ->select('r.*')
            ->selectSub(fn ($q) => $q->from('user_roles as ur')->whereColumn('ur.role_id', 'r.id')->selectRaw('COUNT(*)'), 'user_count')
            ->selectSub(fn ($q) => $q->from('role_permissions as rp')->whereColumn('rp.role_id', 'r.id')->selectRaw('COUNT(*)'), 'permission_count')
            ->orderByDesc('r.level')->orderBy('r.code')->get();
        return view('admin.roles.index', compact('roles'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-z0-9_]+$/'],
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'data_scope' => ['required', 'in:school,assigned,own,children,position'],
        ]);
        try {
            $id = DB::table('roles')->insertGetId([
                'code' => $data['code'], 'name' => $data['name'], 'description' => null, 'level' => 0,
                'data_scope' => $data['data_scope'], 'is_system' => 0,
            ]);
        } catch (QueryException $e) {
            if ($e->getCode() === '23000') {
                return redirect('/admin/roles')->with('flash', ['type' => 'warning', 'message' => 'Kode role sudah digunakan.']);
            }
            throw $e;
        }
        Audit::log($request, 'admin.role_created', 'role', $id, ['code' => $data['code'], 'dataScope' => $data['data_scope']]);
        return redirect('/admin/roles')->with('flash', ['type' => 'success', 'message' => 'Role berhasil dibuat. Atur permission-nya lewat tombol Edit.']);
    }

    public function edit($id)
    {
        $role = DB::table('roles')->where('id', (int) $id)->first();
        if (! $role) {
            return redirect('/admin/roles')->with('flash', ['type' => 'danger', 'message' => 'Role tidak ditemukan.']);
        }
        $permissions = DB::table('permissions')->orderBy('module')->orderBy('code')->get()->groupBy('module');
        $assigned = DB::table('role_permissions')->where('role_id', $role->id)->pluck('permission_id')->map(fn ($v) => (int) $v)->all();
        $users = DB::table('user_roles as ur')->join('users as u', 'u.id', '=', 'ur.user_id')
            ->where('ur.role_id', $role->id)->select('u.id', 'u.identifier', 'u.full_name')
            ->orderBy('u.full_name')->limit(100)->get();
        return view('admin.roles.edit', compact('role', 'permissions', 'assigned', 'users'));
    }

    public function update(Request $request, $id)
    {
        $role = DB::table('roles')->where('id', (int) $id)->first();
        if (! $role) {
            return redirect('/admin/roles')->with('flash', ['type' => 'danger', 'message' => 'Role tidak ditemukan.']);
        }
        $data = $request->validate([
            'permission_ids' => ['array'],
            'permission_ids.*' => ['integer', 'min:1'],
        ]);
        $ids = DB::table('permissions')->whereIn('id', $data['permission_ids'] ?? [])->pluck('id')->all();
        DB::transaction(function () use ($role, $ids) {
            DB::table('role_permissions')->where('role_id', $role->id)->delete();
            foreach ($ids as $permissionId) {
                DB::table('role_permissions')->insert(['role_id' => $role->id, 'permission_id' => $permissionId]);
            }
        });
        Audit::log($request, 'admin.role_permissions_updated', 'role', $role->id, ['permissions' => count($ids)]);
        return redirect('/admin/roles')->with('flash', ['type' => 'success', 'message' => "Permission role {$role->name} diperbarui (".count($ids).' permission).']);
    }

    public function destroy(Request $request, $id)
    {
        $role = DB::table('roles')->where('id', (int) $id)->first();
        if (! $role) {
            return redirect('/admin/roles')->with('flash', ['type' => 'danger', 'message' => 'Role tidak ditemukan.']);
        }
        if ($role->is_system) {
            return redirect('/admin/roles')->with('flash', ['type' => 'warning', 'message' => 'Role sistem tidak dapat dihapus.']);
        }
        if (DB::table('user_roles')->where('role_id', $role->id)->exists()) {
            return redirect('/admin/roles')->with('flash', ['type' => 'warning', 'message' => 'Role masih dipakai pengguna. Cabut dari pengguna terlebih dahulu.']);
        }
        DB::transaction(function () use ($role) {
            DB::table('role_permissions')->where('role_id', $role->id)->delete();
            DB::table('roles')->where('id', $role->id)->delete();
        });
        Audit::log($request, 'admin.role_deleted', 'role', $role->id, ['code' => $role->code]);
        return redirect('/admin/roles')->with('flash', ['type' => 'success', 'message' => 'Role berhasil dihapus.']);
    }
}
