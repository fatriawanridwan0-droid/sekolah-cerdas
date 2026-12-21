<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\PermissionService;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Profesi, role, dan hak khusus per pengguna (izin: admin.users.access.manage).
 *
 * Pengaman:
 * - tidak dapat mengubah peran/hak akses akun sendiri;
 * - akun super_admin hanya dapat diubah super_admin, akun admin_sekolah hanya oleh super_admin/admin_sekolah;
 * - role super_admin dan admin_sekolah hanya dapat diberikan super_admin;
 * - hak khusus hanya untuk izin yang dimiliki pemberi dan bukan izin super-only;
 * - super_admin aktif terakhir tidak dapat dicabut.
 */
class UserAccessController extends Controller
{
    private const PRIVILEGED = ['super_admin', 'admin_sekolah'];

    public function show(Request $request, $id)
    {
        $target = DB::table('users')->where('id', (int) $id)->first();
        if (! $target) {
            return redirect('/admin/users')->with('flash', ['type' => 'danger', 'message' => 'Pengguna tidak ditemukan.']);
        }
        $actor = $request->user();
        $perms = app(PermissionService::class);
        $isSuper = $perms->isSuperAdmin($actor);
        $canEdit = $perms->canManageUser($actor, $target->id) && $target->id !== $actor->id;

        $professions = DB::table('user_professions as up')->join('professions as p', 'p.id', '=', 'up.profession_id')
            ->where('up.user_id', $target->id)
            ->select('up.*', 'p.name', 'p.code')
            ->orderByDesc('up.is_active')->orderBy('p.name')->get();
        $activeProfessionIds = $professions->where('is_active', 1)->pluck('profession_id')->all();
        $availableProfessions = DB::table('professions')->where('is_active', 1)
            ->whereNotIn('id', $activeProfessionIds ?: [0])->orderBy('name')->get();

        $userRoles = DB::table('user_roles as ur')->join('roles as r', 'r.id', '=', 'ur.role_id')
            ->leftJoin('classes as c', function ($j) {
                $j->on('c.id', '=', 'ur.scope_id')->where('ur.scope_type', 'class');
            })
            ->where('ur.user_id', $target->id)
            ->select('ur.id', 'ur.is_active', 'ur.expires_at', 'ur.assigned_at', 'r.name', 'r.code', 'c.name as class_name')
            ->orderByDesc('ur.is_active')->orderBy('r.level')->get();
        $assignableRoles = DB::table('roles')->where('is_active', 1)
            ->when(! $isSuper, fn ($q) => $q->whereNotIn('code', self::PRIVILEGED))
            ->orderBy('level')->orderBy('name')->get();
        $classes = DB::table('classes as c')->join('levels as l', 'l.id', '=', 'c.level_id')
            ->join('academic_years as ay', 'ay.id', '=', 'c.academic_year_id')
            ->where('ay.is_active', 1)->select('c.id', 'c.name', 'l.code as level_code')
            ->orderBy('l.id')->orderBy('c.grade_number')->orderBy('c.section')->get();

        $directPermissions = DB::table('user_permissions as up')->join('permissions as p', 'p.id', '=', 'up.permission_id')
            ->where('up.user_id', $target->id)
            ->select('up.id', 'up.expires_at', 'up.note', 'up.granted_at', 'p.code', 'p.name', 'p.module')
            ->orderBy('p.module')->orderBy('p.code')->get();
        $grantedIds = DB::table('user_permissions')->where('user_id', $target->id)->pluck('permission_id')->all();
        $grantable = DB::table('permissions')->where('is_super_only', 0)
            ->whereNotIn('id', $grantedIds ?: [0])->orderBy('module')->orderBy('code')->get()
            ->filter(fn ($p) => $perms->allows($actor, $p->code))
            ->groupBy('module');

        return view('admin.users.access', compact(
            'target', 'canEdit', 'professions', 'availableProfessions', 'userRoles',
            'assignableRoles', 'classes', 'directPermissions', 'grantable'
        ));
    }

    public function addProfession(Request $request, $id)
    {
        [$target, $redirect] = $this->guard($request, (int) $id, blockSelf: false);
        if ($redirect) {
            return $redirect;
        }
        $data = $request->validate([
            'profession_id' => ['required', 'integer'],
            'started_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);
        $profession = DB::table('professions')->where('id', $data['profession_id'])->where('is_active', 1)->first();
        if (! $profession) {
            return $this->back($target->id, 'warning', 'Profesi tidak ditemukan atau nonaktif.');
        }
        DB::table('user_professions')->updateOrInsert(
            ['user_id' => $target->id, 'profession_id' => $profession->id],
            [
                'started_at' => $data['started_at'] ?? now()->toDateString(),
                'ended_at' => null,
                'is_active' => 1,
                'notes' => $data['notes'] ?? null,
                'assigned_by' => $request->user()->id,
                'updated_at' => now(),
            ]
        );
        Audit::log($request, 'admin.user_profession_added', 'user', $target->id, ['profession' => $profession->code]);

        return $this->back($target->id, 'success', 'Profesi ditambahkan.');
    }

    public function endProfession(Request $request, $id, $rowId)
    {
        [$target, $redirect] = $this->guard($request, (int) $id, blockSelf: false);
        if ($redirect) {
            return $redirect;
        }
        $row = DB::table('user_professions as up')->join('professions as p', 'p.id', '=', 'up.profession_id')
            ->where('up.id', (int) $rowId)->where('up.user_id', $target->id)->select('up.id', 'p.code')->first();
        if (! $row) {
            return $this->back($target->id, 'warning', 'Data profesi tidak ditemukan.');
        }
        DB::table('user_professions')->where('id', $row->id)->update([
            'is_active' => 0, 'ended_at' => now()->toDateString(), 'updated_at' => now(),
        ]);
        Audit::log($request, 'admin.user_profession_ended', 'user', $target->id, ['profession' => $row->code]);

        return $this->back($target->id, 'success', 'Profesi diakhiri. Riwayatnya tetap tersimpan.');
    }

    public function assignRole(Request $request, $id)
    {
        [$target, $redirect] = $this->guard($request, (int) $id);
        if ($redirect) {
            return $redirect;
        }
        $data = $request->validate([
            'role_id' => ['required', 'integer'],
            'class_id' => ['nullable', 'integer', 'min:1'],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ]);
        $perms = app(PermissionService::class);
        $role = DB::table('roles')->where('id', $data['role_id'])->first();
        if (! $role || ! $role->is_active) {
            return $this->back($target->id, 'warning', 'Role tidak ditemukan atau nonaktif.');
        }
        if (in_array($role->code, self::PRIVILEGED, true) && ! $perms->isSuperAdmin($request->user())) {
            return $this->back($target->id, 'danger', 'Hanya super admin yang dapat memberikan role ini.');
        }
        $scopeType = null;
        $scopeId = null;
        if (! empty($data['class_id'])) {
            if (! DB::table('classes')->where('id', $data['class_id'])->exists()) {
                return $this->back($target->id, 'warning', 'Kelas tidak ditemukan.');
            }
            $scopeType = 'class';
            $scopeId = (int) $data['class_id'];
        }
        if ($role->code === 'wali_kelas' && $scopeId === null) {
            return $this->back($target->id, 'warning', 'Role wali kelas harus ditentukan kelasnya.');
        }
        $perms->assign(User::find($target->id), $role->code, $scopeType, $scopeId, $request->user()->id, $data['expires_at'] ?? null);
        Audit::log($request, 'admin.user_role_assigned', 'user', $target->id, [
            'role' => $role->code, 'class_id' => $scopeId, 'expires_at' => $data['expires_at'] ?? null,
        ]);

        return $this->back($target->id, 'success', 'Role diberikan.');
    }

    public function revokeRole(Request $request, $id, $rowId)
    {
        [$target, $redirect] = $this->guard($request, (int) $id);
        if ($redirect) {
            return $redirect;
        }
        $perms = app(PermissionService::class);
        $row = DB::table('user_roles as ur')->join('roles as r', 'r.id', '=', 'ur.role_id')
            ->where('ur.id', (int) $rowId)->where('ur.user_id', $target->id)
            ->select('ur.id', 'r.code')->first();
        if (! $row) {
            return $this->back($target->id, 'warning', 'Data role tidak ditemukan.');
        }
        if (in_array($row->code, self::PRIVILEGED, true) && ! $perms->isSuperAdmin($request->user())) {
            return $this->back($target->id, 'danger', 'Hanya super admin yang dapat mencabut role ini.');
        }
        if ($row->code === 'super_admin' && $perms->activeSuperAdminCount() <= 1) {
            return $this->back($target->id, 'warning', 'Super admin aktif terakhir tidak dapat dicabut.');
        }
        DB::table('user_roles')->where('id', $row->id)->update(['is_active' => 0]);
        $perms->forget(User::find($target->id));
        Audit::log($request, 'admin.user_role_revoked', 'user', $target->id, ['role' => $row->code]);

        return $this->back($target->id, 'success', 'Role dicabut.');
    }

    public function grantPermission(Request $request, $id)
    {
        [$target, $redirect] = $this->guard($request, (int) $id);
        if ($redirect) {
            return $redirect;
        }
        $data = $request->validate([
            'permission_id' => ['required', 'integer'],
            'expires_at' => ['nullable', 'date', 'after:now'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
        $perms = app(PermissionService::class);
        $permission = DB::table('permissions')->where('id', $data['permission_id'])->first();
        if (! $permission) {
            return $this->back($target->id, 'warning', 'Izin tidak ditemukan.');
        }
        if ($permission->is_super_only) {
            return $this->back($target->id, 'danger', 'Izin ini khusus super admin dan tidak dapat diberikan sebagai hak khusus.');
        }
        if (! $perms->allows($request->user(), $permission->code)) {
            return $this->back($target->id, 'danger', 'Anda tidak dapat memberikan izin yang tidak Anda miliki.');
        }
        DB::table('user_permissions')->updateOrInsert(
            ['user_id' => $target->id, 'permission_id' => $permission->id],
            [
                'granted_by' => $request->user()->id,
                'granted_at' => now(),
                'expires_at' => $data['expires_at'] ?? null,
                'note' => $data['note'] ?? null,
            ]
        );
        $perms->forget(User::find($target->id));
        Audit::log($request, 'admin.user_permission_granted', 'user', $target->id, [
            'permission' => $permission->code, 'expires_at' => $data['expires_at'] ?? null,
        ]);

        return $this->back($target->id, 'success', 'Hak khusus diberikan.');
    }

    public function revokePermission(Request $request, $id, $rowId)
    {
        [$target, $redirect] = $this->guard($request, (int) $id);
        if ($redirect) {
            return $redirect;
        }
        $row = DB::table('user_permissions as up')->join('permissions as p', 'p.id', '=', 'up.permission_id')
            ->where('up.id', (int) $rowId)->where('up.user_id', $target->id)->select('up.id', 'p.code')->first();
        if (! $row) {
            return $this->back($target->id, 'warning', 'Hak khusus tidak ditemukan.');
        }
        DB::table('user_permissions')->where('id', $row->id)->delete();
        app(PermissionService::class)->forget(User::find($target->id));
        Audit::log($request, 'admin.user_permission_revoked', 'user', $target->id, ['permission' => $row->code]);

        return $this->back($target->id, 'success', 'Hak khusus dicabut.');
    }

    /** @return array{0: ?object, 1: ?\Illuminate\Http\RedirectResponse} */
    private function guard(Request $request, int $id, bool $blockSelf = true): array
    {
        $target = DB::table('users')->where('id', $id)->first();
        if (! $target) {
            return [null, redirect('/admin/users')->with('flash', ['type' => 'danger', 'message' => 'Pengguna tidak ditemukan.'])];
        }
        if (! app(PermissionService::class)->canManageUser($request->user(), $id)) {
            return [null, $this->back($id, 'danger', 'Anda tidak berwenang mengubah akses akun ini.')];
        }
        if ($blockSelf && $id === $request->user()->id) {
            return [null, $this->back($id, 'warning', 'Role dan hak akses akun sendiri tidak dapat diubah dari sini.')];
        }

        return [$target, null];
    }

    private function back(int $id, string $type, string $message)
    {
        return redirect("/admin/users/{$id}/access")->with('flash', ['type' => $type, 'message' => $message]);
    }
}
