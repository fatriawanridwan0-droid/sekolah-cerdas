<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Services\Access\MenuVisibilityService;
use App\Services\Access\PermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SystemFlowController extends Controller
{
    /** Flowchart sistem sesuai menu yang bisa diakses user (atau role yang dipilih super/admin). */
    public function index(Request $request)
    {
        $viewer = $request->user();
        $permissions = app(PermissionService::class);
        $viewerIsSuper = $permissions->isSuperAdmin($viewer);
        $viewerIsAdmin = $viewerIsSuper || $permissions->isAdminSekolah($viewer) || $viewer->role === 'admin';
        abort_unless($viewerIsAdmin, 403, 'Hanya admin / super admin yang dapat membuka flowchart sistem.');

        $target = trim((string) $request->query('role', 'own'));
        $allowedTargets = ['own', 'admin', 'teacher', 'student'];
        if ($viewerIsSuper) {
            $allowedTargets[] = 'super_admin';
        }
        if (! in_array($target, $allowedTargets, true)) {
            abort(403, 'Role tersebut tidak boleh dilihat.');
        }

        // User contoh untuk menghitung menu per role
        $sample = $viewer;
        if ($target !== 'own') {
            $codeMap = [
                'admin' => ['super_admin', 'admin_sekolah'],
                'super_admin' => ['super_admin'],
                'teacher' => ['guru'],
                'student' => ['siswa'],
            ];
            $codes = $codeMap[$target];
            $candidateId = DB::table('user_roles as ur')
                ->join('roles as r', 'r.id', '=', 'ur.role_id')
                ->whereIn('r.code', $codes)
                ->orderBy('ur.user_id')
                ->value('ur.user_id');
            $sample = $candidateId ? \App\Models\User::find($candidateId) : $viewer;
        }

        $visibleKeys = app(MenuVisibilityService::class)->visibleMenuKeysForUser($sample);
        if (! $viewerIsSuper) {
            // Admin tidak boleh melihat menu khusus super_admin
            $superOnly = DB::table('menus')->where('required_level', 'super_admin')->pluck('key_code')->all();
            $visibleKeys = array_values(array_diff($visibleKeys, $superOnly));
        }

        $allMenus = DB::table('menus')->where('is_active', 1)->orderBy('sort_order')->orderBy('id')->get();
        $groups = [
            'MENU UTAMA' => ['admin.dashboard', 'teacher.dashboard', 'student.dashboard'],
            'USER & AKSES' => ['admin.users', 'admin.group', 'admin.roles', 'admin.menu'],
            'MASTER & AKADEMIK' => [
                'admin.sekolah', 'admin.roster', 'admin.classes', 'admin.class_roles',
                'admin.organization', 'admin.subjects', 'admin.teaching_assignments',
                'admin.academic_years', 'admin.promotion', 'admin.timetable',
                'admin.reports', 'admin.announcements', 'admin.audit_logs', 'admin.queue-settings',
            ],
            'GURU / STAF' => [
                'teacher.organization', 'teacher.academic-year', 'teacher.class-promotion',
                'teacher.lesson-schedule', 'teacher.attendance', 'teacher.attendance_approvals',
                'teacher.assignments', 'teacher.gradebook', 'teacher.submissions',
            ],
            'SISWA' => [
                'student.assignments', 'student.organization', 'student.grades', 'student.report',
            ],
        ];
        $keyToMenu = $allMenus->keyBy('key_code');
        $flowGroups = [];
        foreach ($groups as $title => $keys) {
            $items = [];
            foreach ($keys as $key) {
                $menu = $keyToMenu->get($key);
                if ($menu && in_array($key, $visibleKeys, true)) {
                    $items[] = ['label' => $menu->label, 'key' => $key, 'path' => $menu->route_path];
                }
            }
            if ($items) {
                $flowGroups[] = ['title' => $title, 'items' => $items];
            }
        }

        $targetLabels = [
            'own' => 'Menu Saya',
            'super_admin' => 'Super Admin',
            'admin' => 'Admin Sekolah',
            'teacher' => 'Staf / Guru',
            'student' => 'Siswa',
        ];

        return view('shared.system-flow', [
            'flowGroups' => $flowGroups,
            'target' => $target,
            'targetLabel' => $targetLabels[$target],
            'allowedTargets' => $allowedTargets,
            'targetLabels' => $targetLabels,
            'viewerIsSuper' => $viewerIsSuper,
            'menuCount' => count($visibleKeys),
        ]);
    }
}
