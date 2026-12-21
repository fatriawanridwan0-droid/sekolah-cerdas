<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ResetUserPasswordRequest;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use App\Services\Access\PermissionService;
use App\Support\Audit;
use App\Support\Csv;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    private function filtered(Request $request): array
    {
        $q = trim((string) $request->query('q', ''));
        $role = in_array($request->query('role'), ['admin', 'teacher', 'student'], true) ? $request->query('role') : 'all';
        $status = in_array($request->query('status'), ['active', 'inactive'], true) ? $request->query('status') : 'all';
        $query = DB::table('users as u')->leftJoin('classes as c', 'c.id', '=', 'u.class_id');
        if ($q !== '') {
            $like = '%'.$q.'%';
            $query->where(function ($w) use ($like) {
                $w->where('u.identifier', 'like', $like)
                    ->orWhere('u.full_name', 'like', $like)
                    ->orWhere('u.email', 'like', $like);
            });
        }
        if ($role !== 'all') {
            $query->where('u.role', $role);
        }
        if ($status === 'active') {
            $query->where('u.is_active', 1);
        }
        if ($status === 'inactive') {
            $query->where('u.is_active', 0);
        }
        return [$query, $q, $role, $status];
    }

    public function index(Request $request)
    {
        [$query, $q, $role, $status] = $this->filtered($request);
        $users = $query->select('u.id', 'u.identifier', 'u.full_name', 'u.email', 'u.role', 'u.is_active', 'c.name as class_name')
            ->orderBy('u.role')->orderBy('u.full_name')->orderBy('u.id')
            ->paginate(50)->withQueryString();
        $permissions = app(PermissionService::class);
        $canImpersonate = $permissions->isSuperAdmin($request->user());
        $superAdminIds = DB::table('user_roles')->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('roles.code', 'super_admin')->pluck('user_roles.user_id')->map(fn ($v) => (int) $v)->all();
        return view('admin.users.index', compact('users', 'q', 'role', 'status', 'canImpersonate', 'superAdminIds'));
    }

    public function export(Request $request)
    {
        [$query] = $this->filtered($request);
        $rows = $query->select('u.identifier', 'u.full_name', 'u.email', 'u.role', 'c.name as class_name', 'u.is_active')
            ->orderBy('u.role')->orderBy('u.full_name')->orderBy('u.id')->get()
            ->map(fn ($r) => [$r->identifier, $r->full_name, $r->email ?? '', $r->role, $r->class_name ?? '', $r->is_active ? 'Aktif' : 'Nonaktif'])
            ->all();
        return Csv::response('pengguna.csv', ['Nomor Induk', 'Nama', 'Email', 'Role', 'Kelas', 'Status'], $rows);
    }

    public function store(StoreUserRequest $request)
    {
        $data = $request->validated();
        $email = $data['email'] ? mb_strtolower($data['email']) : null;
        if ($email && DB::table('users')->whereRaw('LOWER(email) = ?', [$email])->exists()) {
            return redirect('/admin/users')->with('flash', ['type' => 'warning', 'message' => 'Email tersebut sudah dipakai akun lain.']);
        }
        try {
            $id = DB::table('users')->insertGetId([
                'identifier' => $data['identifier'],
                'full_name' => $data['full_name'],
                'email' => $email,
                'password_hash' => Hash::make($data['password']),
                'role' => $data['role'],
                'created_by' => $request->user()->id,
                'must_change_password' => 1,
            ]);
        } catch (QueryException $e) {
            if ($e->getCode() === '23000') {
                return redirect('/admin/users')->with('flash', ['type' => 'warning', 'message' => 'Nomor induk sudah digunakan.']);
            }
            throw $e;
        }
        Audit::log($request, 'admin.user_created', 'user', $id, ['role' => $data['role']]);
        return redirect('/admin/users')->with('flash', ['type' => 'success', 'message' => "Akun {$data['role']} berhasil dibuat. Berikan password sementara secara aman kepada pengguna."]);
    }

    public function edit($id)
    {
        $user = User::find((int) $id);
        if (! $user) {
            return redirect('/admin/users')->with('flash', ['type' => 'danger', 'message' => 'Pengguna tidak ditemukan.']);
        }
        $this->authorize('update', $user);
        $classes = DB::table('classes as c')->join('levels as l', 'l.id', '=', 'c.level_id')
            ->join('academic_years as ay', 'ay.id', '=', 'c.academic_year_id')
            ->where('ay.is_active', 1)->select('c.id', 'c.name', 'l.code as level_code')
            ->orderBy('l.id')->orderBy('c.grade_number')->orderBy('c.section')->get();
        $canManageRoles = Gate::allows('system.roles.manage');
        $roles = $canManageRoles ? DB::table('roles')->orderByDesc('level')->orderBy('name')->get() : collect();
        $professions = $canManageRoles ? DB::table('professions')->where('is_active', 1)->orderBy('name')->get() : collect();
        $assignedRoleIds = DB::table('user_roles')->where('user_id', $user->id)->pluck('role_id')->map(fn ($v) => (int) $v)->all();
        $assignedProfessionIds = DB::table('user_professions')->where('user_id', $user->id)->pluck('profession_id')->map(fn ($v) => (int) $v)->all();
        return view('admin.users.edit', compact('user', 'classes', 'canManageRoles', 'roles', 'professions', 'assignedRoleIds', 'assignedProfessionIds'));
    }

    public function update(UpdateUserRequest $request, $id)
    {
        $id = (int) $id;
        $user = User::find($id);
        if (! $user) {
            return redirect('/admin/users')->with('flash', ['type' => 'danger', 'message' => 'Pengguna tidak ditemukan.']);
        }
        $this->authorize('update', $user);
        $canManageRoles = Gate::allows('system.roles.manage');
        if (! $canManageRoles && ($request->has('roles_present') || $request->has('professions_present'))) {
            abort(403, 'Hanya Super Admin yang dapat mengubah role atau profesi.');
        }
        $data = $request->validated();
        $email = $data['email'] ? mb_strtolower($data['email']) : null;
        if ($email && $email !== mb_strtolower((string) $user->email)) {
            $dup = DB::table('users')->whereRaw('LOWER(email) = ?', [$email])->where('id', '<>', $id)->exists();
            if ($dup) {
                return redirect("/admin/users/{$id}/edit")->with('flash', ['type' => 'warning', 'message' => 'Email tersebut sudah dipakai akun lain.']);
            }
        }
        $classId = $user->role === 'student' ? ($data['class_id'] ?? null) : null;
        $classChanged = (int) ($user->class_id ?? 0) !== (int) ($classId ?? 0);
        if ($canManageRoles && ($request->has('roles_present') || $request->has('professions_present'))) {
            $roleIds = DB::table('roles')->whereIn('id', (array) $request->input('role_ids', []))->pluck('id')->all();
            $professionIds = DB::table('professions')->where('is_active', 1)->whereIn('id', (array) $request->input('profession_ids', []))->pluck('id')->all();
            try {
                DB::transaction(function () use ($id, $roleIds, $professionIds, $request) {
                    $superRoleId = DB::table('roles')->where('code', 'super_admin')->value('id');
                    $willHaveSuper = $superRoleId && in_array((int) $superRoleId, array_map('intval', $roleIds), true);
                    $currentlySuper = $superRoleId && DB::table('user_roles')->where('user_id', $id)->where('role_id', $superRoleId)->exists();
                    if ($currentlySuper && ! $willHaveSuper) {
                        $otherSupers = DB::table('user_roles')->where('role_id', $superRoleId)->where('user_id', '<>', $id)->count();
                        if ($otherSupers === 0) {
                            throw new \RuntimeException('LAST_SUPER');
                        }
                    }
                    DB::table('user_roles')->where('user_id', $id)->delete();
                    foreach ($roleIds as $roleId) {
                        DB::table('user_roles')->insert([
                            'user_id' => $id, 'role_id' => $roleId, 'assigned_by' => $request->user()->id,
                            'assigned_at' => now(), 'created_at' => now(), 'updated_at' => now(),
                        ]);
                    }
                    DB::table('user_professions')->where('user_id', $id)->delete();
                    foreach ($professionIds as $professionId) {
                        DB::table('user_professions')->insert([
                            'user_id' => $id, 'profession_id' => $professionId, 'is_active' => 1,
                            'created_at' => now(), 'updated_at' => now(),
                        ]);
                    }
                    Audit::log($request, 'admin.user_access_updated', 'user', $id, ['roles' => count($roleIds), 'professions' => count($professionIds)]);
                });
            } catch (\RuntimeException $e) {
                if ($e->getMessage() === 'LAST_SUPER') {
                    return redirect("/admin/users/{$id}/edit")->with('flash', ['type' => 'warning', 'message' => 'Super Admin terakhir tidak dapat dicabut. Tambahkan Super Admin lain terlebih dahulu.']);
                }
                throw $e;
            }
        }
        try {
            DB::table('users')->where('id', $id)->update([
                'full_name' => $data['full_name'], 'email' => $email, 'class_id' => $classId,
            ]);
        } catch (QueryException $e) {
            if ($e->getCode() === '23000') {
                return redirect("/admin/users/{$id}/edit")->with('flash', ['type' => 'warning', 'message' => 'Email tersebut sudah dipakai akun lain.']);
            }
            throw $e;
        }
        if ($classChanged) {
            DB::table('sessions')->where('user_id', $id)->delete();
        }
        Audit::log($request, 'admin.user_updated', 'user', $id, ['classChanged' => $classChanged]);
        return redirect('/admin/users')->with('flash', ['type' => 'success', 'message' => $classChanged ? 'Data pengguna diperbarui. Sesi lama dihentikan karena kelas berubah.' : 'Data pengguna berhasil diperbarui.']);
    }

    public function toggle(Request $request, $id)
    {
        $id = (int) $id;
        if ($id === $request->user()->id) {
            return redirect('/admin/users')->with('flash', ['type' => 'warning', 'message' => 'Akun sendiri tidak dapat dinonaktifkan dari menu ini.']);
        }
        $user = User::find($id);
        if (! $user) {
            return redirect('/admin/users')->with('flash', ['type' => 'danger', 'message' => 'Pengguna tidak ditemukan.']);
        }
        $this->authorize('toggle', $user);
        $next = $user->is_active ? 0 : 1;
        DB::table('users')->where('id', $id)->update(['is_active' => $next]);
        if (! $next) {
            DB::table('sessions')->where('user_id', $id)->delete();
        }
        Audit::log($request, 'admin.user_status_changed', 'user', $id, ['is_active' => $next]);
        return redirect('/admin/users')->with('flash', ['type' => 'success', 'message' => $next ? 'Pengguna diaktifkan kembali.' : 'Pengguna dinonaktifkan dan semua sesinya dihentikan.']);
    }

    public function resetPassword(ResetUserPasswordRequest $request, $id)
    {
        $id = (int) $id;
        $target = User::find($id);
        if (! $target) {
            return redirect('/admin/users')->with('flash', ['type' => 'danger', 'message' => 'Pengguna tidak ditemukan.']);
        }
        if ($target->id === $request->user()->id) {
            return redirect('/admin/users')->with('flash', ['type' => 'warning', 'message' => 'Untuk akun sendiri gunakan menu Ubah Password, bukan reset dari panel admin.']);
        }
        $this->authorize('resetPassword', $target);
        $data = $request->validated();
        if ($data['password'] !== $data['password_confirm']) {
            return redirect('/admin/users')->with('flash', ['type' => 'danger', 'message' => 'Password sementara minimal 10 karakter dan kedua kolom harus sama.']);
        }
        $updated = DB::table('users')->where('id', $id)->update([
            'password_hash' => Hash::make($data['password']), 'must_change_password' => 1,
        ]);
        if (! $updated) {
            return redirect('/admin/users')->with('flash', ['type' => 'danger', 'message' => 'Pengguna tidak ditemukan.']);
        }
        DB::table('sessions')->where('user_id', $id)->delete();
        Audit::log($request, 'admin.password_reset', 'user', $id, ['sessions_revoked' => true]);
        return redirect('/admin/users')->with('flash', ['type' => 'success', 'message' => 'Password sementara berhasil diperbarui. Sampaikan melalui kanal aman; pengguna wajib mengganti password saat login pertama.']);
    }
}


