<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use App\Support\UniqueCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Kelola role (khusus super admin, izin system.roles.manage).
 * - Role buatan sendiri (is_system = 0): nama, scope, level, status, izin, dan dapat dihapus bila belum dipakai.
 * - Role bawaan: hanya izin dan keterangan yang dapat diubah.
 * - super_admin dan admin_sekolah dihitung otomatis dan dikunci.
 * - Izin khusus super admin (is_super_only) tidak pernah dapat diberikan ke role lain.
 */
class RoleController extends Controller
{
    private const LOCKED = ['super_admin', 'admin_sekolah'];

    public function index()
    {
        $roles = DB::table('roles as r')
            ->leftJoin('user_roles as ur', function ($j) {
                $j->on('ur.role_id', '=', 'r.id')->where('ur.is_active', 1);
            })
            ->groupBy('r.id')
            ->select(
                'r.*',
                DB::raw('COUNT(DISTINCT ur.user_id) as user_count'),
                DB::raw('(SELECT COUNT(*) FROM role_permissions rp WHERE rp.role_id = r.id) as permission_count')
            )
            ->orderBy('r.level')->orderBy('r.name')->get();

        return view('admin.roles.index', ['roles' => $roles, 'locked' => self::LOCKED]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'data_scope' => ['required', 'in:school,assigned,own'],
            'level' => ['required', 'integer', 'between:11,89'],
        ]);
        if (DB::table('roles')->whereRaw('LOWER(name) = ?', [mb_strtolower($data['name'])])->exists()) {
            return redirect('/admin/roles')->with('flash', ['type' => 'warning', 'message' => 'Nama role sudah ada.']);
        }
        $id = DB::table('roles')->insertGetId([
            'code' => UniqueCode::make('roles', $data['name'], 'peran'),
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'level' => (int) $data['level'],
            'data_scope' => $data['data_scope'],
            'is_system' => 0,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        Audit::log($request, 'admin.role_created', 'role', $id, ['name' => $data['name'], 'data_scope' => $data['data_scope']]);

        return redirect("/admin/roles/{$id}/edit")->with('flash', ['type' => 'success', 'message' => 'Role dibuat. Pilih izin untuk role ini di bawah, lalu simpan.']);
    }

    public function edit($id)
    {
        $role = DB::table('roles')->where('id', (int) $id)->first();
        if (! $role) {
            return redirect('/admin/roles')->with('flash', ['type' => 'danger', 'message' => 'Role tidak ditemukan.']);
        }
        $locked = in_array($role->code, self::LOCKED, true);
        $permissionsByModule = DB::table('permissions')->where('is_super_only', 0)
            ->orderBy('module')->orderBy('code')->get()->groupBy('module');
        $granted = DB::table('role_permissions')->where('role_id', $role->id)->pluck('permission_id')->map(fn ($v) => (int) $v)->all();

        return view('admin.roles.edit', compact('role', 'locked', 'permissionsByModule', 'granted'));
    }

    public function update(Request $request, $id)
    {
        $id = (int) $id;
        $role = DB::table('roles')->where('id', $id)->first();
        if (! $role) {
            return redirect('/admin/roles')->with('flash', ['type' => 'danger', 'message' => 'Role tidak ditemukan.']);
        }
        if (in_array($role->code, self::LOCKED, true)) {
            return redirect('/admin/roles')->with('flash', ['type' => 'warning', 'message' => 'Role ini dihitung otomatis dan tidak dapat diubah.']);
        }

        $rules = [
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['integer'],
        ];
        if (! $role->is_system) {
            $rules += [
                'name' => ['required', 'string', 'min:3', 'max:100'],
                'data_scope' => ['required', 'in:school,assigned,own'],
                'level' => ['required', 'integer', 'between:11,89'],
            ];
        }
        $data = $request->validate($rules);

        $update = ['description' => $data['description'] ?? null, 'updated_at' => now()];
        if (! $role->is_system) {
            $dup = DB::table('roles')->whereRaw('LOWER(name) = ?', [mb_strtolower($data['name'])])->where('id', '<>', $id)->exists();
            if ($dup) {
                return redirect("/admin/roles/{$id}/edit")->with('flash', ['type' => 'warning', 'message' => 'Nama role sudah dipakai role lain.']);
            }
            $update += [
                'name' => $data['name'],
                'data_scope' => $data['data_scope'],
                'level' => (int) $data['level'],
                'is_active' => $request->boolean('is_active') ? 1 : 0,
            ];
        }

        // Hanya izin biasa yang boleh dipilih; izin super-only dibuang di sisi server.
        $permissionIds = DB::table('permissions')
            ->whereIn('id', array_map('intval', $data['permissions'] ?? []))
            ->where('is_super_only', 0)
            ->pluck('id')->all();

        $before = DB::table('role_permissions as rp')->join('permissions as p', 'p.id', '=', 'rp.permission_id')
            ->where('rp.role_id', $id)->pluck('p.code')->all();

        DB::transaction(function () use ($id, $update, $permissionIds) {
            DB::table('roles')->where('id', $id)->update($update);
            DB::table('role_permissions')->where('role_id', $id)->delete();
            foreach ($permissionIds as $pid) {
                DB::table('role_permissions')->insert(['role_id' => $id, 'permission_id' => $pid]);
            }
        });

        $after = DB::table('permissions')->whereIn('id', $permissionIds)->pluck('code')->all();
        Audit::log($request, 'admin.role_updated', 'role', $id, [
            'code' => $role->code,
            'added' => array_values(array_diff($after, $before)),
            'removed' => array_values(array_diff($before, $after)),
        ]);

        return redirect('/admin/roles')->with('flash', ['type' => 'success', 'message' => 'Role berhasil diperbarui. Perubahan izin berlaku pada request berikutnya.']);
    }

    public function destroy(Request $request, $id)
    {
        $id = (int) $id;
        $role = DB::table('roles')->where('id', $id)->first();
        if (! $role) {
            return redirect('/admin/roles')->with('flash', ['type' => 'danger', 'message' => 'Role tidak ditemukan.']);
        }
        if ($role->is_system) {
            return redirect('/admin/roles')->with('flash', ['type' => 'warning', 'message' => 'Role bawaan tidak dapat dihapus.']);
        }
        if (DB::table('user_roles')->where('role_id', $id)->exists()) {
            return redirect('/admin/roles')->with('flash', ['type' => 'warning', 'message' => 'Role masih dipakai pengguna. Cabut dari pengguna atau nonaktifkan role-nya.']);
        }
        DB::table('roles')->where('id', $id)->delete();
        Audit::log($request, 'admin.role_deleted', 'role', $id, ['code' => $role->code]);

        return redirect('/admin/roles')->with('flash', ['type' => 'success', 'message' => 'Role berhasil dihapus.']);
    }
}
