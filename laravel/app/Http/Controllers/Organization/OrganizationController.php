<?php

namespace App\Http\Controllers\Organization;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use App\Support\Notify;
use App\Support\OrgException;
use App\Support\OrgService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;

class OrganizationController extends Controller
{
    // ---------- Helpers ----------

    protected function classAllowed(int $classId): bool
    {
        $user = auth()->user();
        if (!$user) {
            return false;
        }
        if ($user->role === 'admin') {
            return true;
        }
        return OrgService::isHomeroom((int) $user->id, $classId);
    }

    protected function authorizeClass(int $classId): void
    {
        $user = auth()->user();
        if (!$user) {
            abort(403, 'Akses ditolak.');
        }
        if ($user->role === 'admin') {
            return;
        }
        if (!OrgService::isHomeroom((int) $user->id, $classId)) {
            abort(403, 'Akses ditolak: hanya wali kelas atau admin yang dapat mengakses kelas ini.');
        }
    }

    protected function authorizeClassManager(int $classId): void
    {
        $this->authorizeClass($classId);
        if (!$this->canManage()) {
            abort(403, 'Akses ditolak.');
        }
    }

    /** Menghasilkan true jika pengguna memiliki hak mengelola organisasi */
    protected function canManage(): bool
    {
        $user = auth()->user();
        if (!$user) {
            return false;
        }
        if ($user->role === 'admin') {
            return true;
        }
        // Teacher bisa mengelola jika adalah wali kelas (homeroom) untuk setidaknya satu kelas
        // Cek of user memiliki kelas sebagai homeroom teacher
        $homeroomClasses = OrgService::homeroomClasses((int) $user->id);
        return $homeroomClasses->isNotEmpty();
    }

    public function substitutePosition(Request $request, int $classId, int $positionId)
    {
        $this->authorizeClassManager($classId);
        $data = $request->validate([
            'original_membership_id' => ['required', 'integer'],
            'substitute_student_id' => ['nullable', 'integer', 'exists:users,id'],
            'duration_type' => ['required', 'in:day,week,month'],
            'duration_value' => ['required', 'integer', 'min:1', 'max:365'],
        ]);

        try {
            if (empty($data['substitute_student_id'])) {
                $suspensionId = OrgService::suspendPosition(
                    $classId,
                    $positionId,
                    (int) $data['original_membership_id'],
                    $data['duration_type'],
                    (int) $data['duration_value'],
                    (int) $request->user()->id
                );
                $suspension = DB::table('org_membership_suspensions')->where('id', $suspensionId)->first();
                $original = DB::table('org_memberships as m')
                    ->join('users as u', 'u.id', '=', 'm.student_id')
                    ->where('m.id', $suspension->membership_id)
                    ->first(['m.student_id', 'u.full_name']);
                $expiresAt = \Illuminate\Support\Carbon::parse($suspension->expires_at)->timezone(config('app.timezone'));

                Notify::send(
                    (int) $original->student_id,
                    'Jabatan dinonaktifkan sementara',
                    "Akses jabatan kelas Anda dinonaktifkan sementara hingga {$expiresAt->format('d/m/Y H:i')}.",
                    '/student/organization',
                    'role_assignment',
                    ['position_id' => $positionId, 'class_id' => $classId, 'suspension_id' => $suspensionId]
                );
                Audit::log($request, 'organization.position_suspended', 'org_membership_suspension', $suspensionId, [
                    'class_id' => $classId,
                    'position_id' => $positionId,
                    'student_id' => $original->student_id,
                    'expires_at' => $expiresAt->toDateTimeString(),
                ]);

                return back()->with('flash', ['type' => 'success', 'message' => "Jabatan dinonaktifkan sementara hingga {$expiresAt->format('d/m/Y H:i')}."]);
            }

            $substitutionId = OrgService::substitutePosition(
                $classId,
                $positionId,
                (int) $data['original_membership_id'],
                (int) $data['substitute_student_id'],
                $data['duration_type'],
                (int) $data['duration_value'],
                (int) $request->user()->id
            );
        } catch (OrgException $exception) {
            return back()->withInput()->with('flash', ['type' => 'danger', 'message' => $exception->getMessage()]);
        }

        $substitution = DB::table('org_membership_substitutions')->where('id', $substitutionId)->first();
        $substitute = DB::table('org_memberships as m')
            ->join('users as u', 'u.id', '=', 'm.student_id')
            ->where('m.id', $substitution->substitute_membership_id)
            ->first(['m.student_id', 'u.full_name']);
        $original = DB::table('org_memberships as m')
            ->join('users as u', 'u.id', '=', 'm.student_id')
            ->where('m.id', $substitution->original_membership_id)
            ->first(['m.student_id', 'u.full_name']);
        $expiresAt = \Illuminate\Support\Carbon::parse($substitution->expires_at)->timezone(config('app.timezone'));

        Notify::send(
            (int) $substitute->student_id,
            'Jabatan sementara ditetapkan',
            "Anda menggantikan {$original->full_name} hingga {$expiresAt->format('d/m/Y H:i')}.",
            '/student/organization',
            'role_assignment',
            ['position_id' => $positionId, 'class_id' => $classId, 'substitution_id' => $substitutionId]
        );
        Notify::send(
            (int) $original->student_id,
            'Pengganti sementara ditetapkan',
            "{$substitute->full_name} akan menggantikan Anda hingga {$expiresAt->format('d/m/Y H:i')}.",
            '/student/organization',
            'role_assignment',
            ['position_id' => $positionId, 'class_id' => $classId, 'substitution_id' => $substitutionId]
        );
        Audit::log($request, 'organization.position_substituted', 'org_membership_substitution', $substitutionId, [
            'class_id' => $classId,
            'position_id' => $positionId,
            'original_student_id' => $original->student_id,
            'substitute_student_id' => $substitute->student_id,
            'expires_at' => $expiresAt->toDateTimeString(),
        ]);

        return back()->with('flash', ['type' => 'success', 'message' => "Pengganti jabatan aktif hingga {$expiresAt->format('d/m/Y H:i')}."]);
    }

    // ---------- Index organisasi (kelola) ----------

    public function index(Request $request)
    {
        $user = $request->user();
        if (!$user) {
            abort(403);
        }
        if ($user->role !== 'admin') {
            $classIds = OrgService::homeroomClasses((int) $user->id)->pluck('id');
            $query = DB::table('org_elections')->whereIn('class_id', $classIds);
        } else {
            $query = DB::table('org_elections');
        }
        $elections = $query->orderBy('id')->get();

        $data = [];
        foreach ($elections as $e) {
            $positions = [];
            $posIds = DB::table('org_nominations')
                ->where('election_id', $e->id)
                ->pluck('position_id')
                ->unique()
                ->values();
            foreach ($posIds as $pid) {
                $pos = DB::table('org_positions as p')
                    ->leftJoin('org_class_positions as cp', function ($join) use ($e) {
                        $join->on('cp.position_id', '=', 'p.id')
                            ->where('cp.class_id', '=', $e->class_id);
                    })
                    ->where('p.id', $pid)
                    ->select('p.code', DB::raw('COALESCE(cp.name_override, p.name) as name'))
                    ->first();
                if (!$pos) {
                    continue;
                }
                $approvedRows = DB::table('org_nominations')
                    ->where('election_id', $e->id)
                    ->where('position_id', $pid)
                    ->where('approval_status', 'approved')
                    ->get();
                $approved = [];
                foreach ($approvedRows as $n) {
                    $u = DB::table('users')->where('id', $n->student_id)->first();
                    if ($u) {
                        $approved[] = ['id' => $n->id, 'student_id' => $n->student_id, 'name' => $u->full_name];
                    }
                }
                $positions[] = [
                    'id' => $pid,
                    'code' => $pos->code,
                    'name' => $pos->name,
                    'nominations' => DB::table('org_nominations')->where('election_id', $e->id)->where('position_id', $pid)->count(),
                    'votes' => DB::table('org_votes')->where('election_id', $e->id)->where('position_id', $pid)->count(),
                    'approved' => $approved,
                ];
            }
            $data[] = ['election' => $e, 'positions' => $positions];
        }

        $schoolLevels = ['PAUD', 'TK', 'SD', 'SMP', 'SMA', 'SMK'];
        $levelCodeByGrade = fn (int $grade): string => $grade <= 6 ? 'SD' : ($grade <= 9 ? 'SMP' : 'SMA');
        $levelRows = DB::table('levels')->get()->keyBy('id');
        $classes = $user->role === 'admin'
            ? DB::table('classes')->orderBy('name')->get()
            : OrgService::homeroomClasses((int) $user->id);
        $classes = $classes->map(function ($class) use ($user, $levelRows, $levelCodeByGrade) {
            $class->is_homeroom = $user->role === 'teacher'
                && (int) ($class->homeroom_teacher_id ?? 0) === (int) $user->id;
            $lvl = $levelRows->get((int) ($class->level_id ?? 0));
            $class->level_code = (string) ($lvl->code ?? $levelCodeByGrade((int) ($class->grade_number ?? 1)));
            return $class;
        });

        $request->validate([
            'class_ids' => ['sometimes', 'array', 'max:50'],
            'class_ids.*' => ['required', 'integer', 'distinct'],
            'class_id' => ['sometimes', 'integer'],
            'level' => ['sometimes', 'string', 'max:10'],
        ]);
        $levelFilter = strtoupper(trim((string) $request->query('level', '')));
        if ($request->has('class_ids')) {
            $selectedClassIds = array_values(array_unique(array_map('intval', $request->input('class_ids', []))));
        } elseif ($request->filled('class_id')) {
            $selectedClassIds = [(int) $request->query('class_id')];
        } elseif (in_array($levelFilter, $schoolLevels, true) && $classes->where('level_code', $levelFilter)->isNotEmpty()) {
            $selectedClassIds = $classes->where('level_code', $levelFilter)->pluck('id')->map(fn ($id) => (int) $id)->all();
        } elseif ($user->role === 'teacher') {
            $selectedClassIds = $classes->where('is_homeroom', true)->pluck('id')->map(fn ($id) => (int) $id)->all();
        } else {
            $selectedClassIds = $classes->isNotEmpty() ? [(int) $classes->first()->id] : [];
        }

        $classesById = $classes->keyBy('id');
        foreach ($selectedClassIds as $selectedClassId) {
            if (!$classesById->has($selectedClassId)) {
                abort(DB::table('classes')->where('id', $selectedClassId)->exists() ? 403 : 404);
            }
        }

        $positionRowsByClass = $selectedClassIds
            ? OrgService::classPositionRowsForClasses($selectedClassIds)
            : collect();
        $membersByClass = $selectedClassIds
            ? OrgService::currentMembershipsForClasses($selectedClassIds)
                ->join('org_positions as p', 'p.id', '=', 'm.position_id')
                ->join('users as u', 'u.id', '=', 'm.student_id')
                ->leftJoin('org_membership_substitutions as os', function ($join) {
                    $join->on('os.substitute_membership_id', '=', 'm.id')
                        ->where('os.status', '=', 'active');
                })
                ->leftJoin('org_memberships as original_m', 'original_m.id', '=', 'os.original_membership_id')
                ->leftJoin('users as original_u', 'original_u.id', '=', 'original_m.student_id')
                ->leftJoin('org_class_positions as ocp', function ($join) {
                    $join->on('ocp.position_id', '=', 'm.position_id')->on('ocp.class_id', '=', 'm.class_id');
                })
                ->select(
                    'm.class_id', 'm.id', 'm.position_id', 'm.student_id', 'p.code',
                    'os.id as substitution_id', 'os.expires_at as substitute_expires_at',
                    'original_u.full_name as original_full_name',
                    DB::raw('COALESCE(ocp.name_override, p.name) as name'),
                    'u.full_name', 'u.identifier'
                )
                ->orderBy('p.sort_order')
                ->get()
                ->groupBy('class_id')
            : collect();
        $suspendedByClass = $selectedClassIds && Schema::hasTable('org_membership_suspensions')
            ? DB::table('org_membership_suspensions as s')
                ->join('org_memberships as m', 'm.id', '=', 's.membership_id')
                ->join('org_positions as p', 'p.id', '=', 'm.position_id')
                ->join('users as u', 'u.id', '=', 'm.student_id')
                ->leftJoin('org_class_positions as ocp', function ($join) {
                    $join->on('ocp.position_id', '=', 'm.position_id')->on('ocp.class_id', '=', 'm.class_id');
                })
                ->whereIn('s.class_id', $selectedClassIds)
                ->where('s.status', 'active')
                ->where('s.expires_at', '>', now())
                ->where('m.status', 'suspended')
                ->select(
                    's.class_id', 's.id as suspension_id', 's.expires_at', 'm.id as membership_id',
                    'm.student_id', 'm.position_id', 'p.code', 'u.full_name', 'u.identifier',
                    DB::raw('COALESCE(ocp.name_override, p.name) as name')
                )
                ->orderBy('p.sort_order')
                ->get()
                ->groupBy('class_id')
            : collect();
        $studentsByClass = $selectedClassIds
            ? DB::table('users')
                ->where('role', 'student')
                ->whereIn('class_id', $selectedClassIds)
                ->where('is_active', 1)
                ->orderBy('full_name')
                ->get(['id', 'identifier', 'full_name', 'class_id'])
                ->groupBy('class_id')
            : collect();
        $periodsByClass = $selectedClassIds
            ? DB::table('org_periods')->whereIn('class_id', $selectedClassIds)->orderBy('id')->get()->groupBy('class_id')
            : collect();
        $collaboratorsByClass = $selectedClassIds
            ? DB::table('class_teacher_access as cta')
                ->join('users as u', 'u.id', '=', 'cta.teacher_id')
                ->whereIn('cta.class_id', $selectedClassIds)
                ->where('cta.access_type', 'collaborator')
                ->select('cta.class_id', 'cta.id', 'cta.status', 'u.full_name', 'u.identifier')
                ->orderBy('u.full_name')
                ->get()
                ->groupBy('class_id')
            : collect();
        $linkedTeachersByClass = $selectedClassIds
            ? DB::table('class_teacher_access')->whereIn('class_id', $selectedClassIds)->get(['class_id', 'teacher_id'])->groupBy('class_id')
            : collect();
        $availableTeachers = DB::table('users')
            ->where('role', 'teacher')
            ->where('is_active', 1)
            ->where('id', '!=', $user->id)
            ->orderBy('full_name')
            ->get(['id', 'identifier', 'full_name']);

        $classPanels = [];
        foreach ($selectedClassIds as $selectedClassId) {
            $class = $classesById->get($selectedClassId);
            $linkedTeacherIds = ($linkedTeachersByClass->get($selectedClassId) ?? collect())->pluck('teacher_id')->map(fn ($id) => (int) $id)->all();
            $classPanels[] = [
                'class' => $class,
                'classAllowed' => true,
                'positionRows' => $positionRowsByClass->get($selectedClassId, collect()),
                'members' => $membersByClass->get($selectedClassId, collect()),
                'suspendedMembers' => $suspendedByClass->get($selectedClassId, collect()),
                'students' => $studentsByClass->get($selectedClassId, collect()),
                'periods' => $periodsByClass->get($selectedClassId, collect()),
                'collaborators' => $collaboratorsByClass->get($selectedClassId, collect()),
                'availableTeachers' => $availableTeachers
                    ->reject(fn ($teacher) => in_array((int) $teacher->id, array_merge($linkedTeacherIds, [(int) ($class->homeroom_teacher_id ?? 0)]), true))
                    ->values(),
            ];
        }
        $firstPanel = $classPanels[0] ?? null;

        $pendingInvitations = $user->role === 'teacher'
            ? DB::table('class_teacher_access as cta')
                ->join('classes as c', 'c.id', '=', 'cta.class_id')
                ->join('users as inviter', 'inviter.id', '=', 'cta.invited_by')
                ->where('cta.teacher_id', $user->id)
                ->where('cta.access_type', 'collaborator')
                ->where('cta.status', 'pending')
                ->select('cta.id', 'c.name as class_name', 'inviter.full_name as inviter_name')
                ->orderBy('cta.created_at')
                ->get()
            : collect();

        return view('organization.index', [
            'elections' => $data,
            'canManage' => $this->canManage(),
            'classPanels' => $classPanels,
            'pendingInvitations' => $pendingInvitations,
            'positions' => OrgService::positionCatalog(),
            'classes' => $classes,
            'selectedClassIds' => $selectedClassIds,
            'class' => $firstPanel['class'] ?? null,
            'classId' => (int) ($firstPanel['class']->id ?? 0),
            'classAllowed' => (bool) ($firstPanel['classAllowed'] ?? false),
            'positionRows' => $firstPanel['positionRows'] ?? collect(),
            'members' => $firstPanel['members'] ?? collect(),
            'students' => $firstPanel['students'] ?? collect(),
            'periods' => $firstPanel['periods'] ?? collect(),
            'schoolLevels' => $schoolLevels,
            'levelFilter' => $levelFilter,
        ]);
    }

    /**
     * Halaman Periode Kegiatan (route GET /organization/periods).
     * Tampilan periode sudah menjadi bagian dari index organisasi,
     * sehingga method ini mendelegasikan ke index() agar data & view sama.
     */
    public function periodsIndex(Request $request)
    {
        return $this->index($request);
    }

    // ---------- Detail kelas ----------

    public function classDetail(Request $request, $classId)
    {
        $user = $request->user();
        if (!$user) {
            abort(403);
        }
        $classId = (int) $classId;
        if ($user->role !== 'admin') {
            $this->authorizeClass($classId);
        }

        $prefix = $user->role === 'admin' ? '/admin' : '/teacher';
        return redirect($prefix . '/organization?class_id=' . $classId);
    }

    public function studentDetail(Request $request, int $classId, int $studentId)
    {
        $this->authorizeClass($classId);

        $student = DB::table('users as u')
            ->join('classes as c', 'c.id', '=', 'u.class_id')
            ->leftJoin('student_profiles as sp', 'sp.user_id', '=', 'u.id')
            ->where('u.id', $studentId)
            ->where('u.role', 'student')
            ->where('u.class_id', $classId)
            ->whereExists(function ($query) use ($classId, $studentId) {
                $query->selectRaw('1')
                    ->from('org_memberships as m')
                    ->where('m.class_id', $classId)
                    ->where('m.student_id', $studentId)
                    ->whereIn('m.status', ['active', 'suspended']);
            })
            ->first([
                'u.id', 'u.full_name', 'u.identifier', 'u.is_active',
                'c.name as class_name', 'sp.nisn', 'sp.entry_year',
                'sp.status as profile_status', 'sp.origin_school',
            ]);

        if (!$student) {
            abort(404, 'Siswa atau keanggotaan jabatan tidak ditemukan.');
        }

        $positions = DB::table('org_memberships as m')
            ->join('org_positions as p', 'p.id', '=', 'm.position_id')
            ->leftJoin('org_class_positions as cp', function ($join) use ($classId) {
                $join->on('cp.position_id', '=', 'm.position_id')->where('cp.class_id', '=', $classId);
            })
            ->where('m.class_id', $classId)
            ->where('m.student_id', $studentId)
            ->whereIn('m.status', ['active', 'suspended'])
            ->orderBy('p.sort_order')
            ->get([
                DB::raw('COALESCE(cp.name_override, p.name) as name'),
                'm.status',
            ]);

        return response()->json(['student' => $student, 'positions' => $positions]);
    }

    public function replacePosition(Request $request, int $classId, int $positionId)
    {
        $this->authorizeClassManager($classId);
        $data = $request->validate([
            'old_membership_id' => ['required', 'integer'],
            'student_user_id' => ['required', 'integer', 'exists:users,id'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);
        $oldMembership = DB::table('org_memberships')
            ->where('id', (int) $data['old_membership_id'])
            ->where('class_id', $classId)
            ->where('position_id', $positionId)
            ->where('status', 'active')
            ->first();

        try {
            $membershipId = OrgService::replacePosition(
                $classId,
                $positionId,
                (int) $data['old_membership_id'],
                (int) $data['student_user_id'],
                (int) $request->user()->id,
                $data['reason'] ?? null
            );
        } catch (OrgException $exception) {
            return back()->withInput()->with('flash', ['type' => 'danger', 'message' => $exception->getMessage()]);
        }

        $position = DB::table('org_positions as p')
            ->leftJoin('org_class_positions as cp', function ($join) use ($classId) {
                $join->on('cp.position_id', '=', 'p.id')->where('cp.class_id', '=', $classId);
            })
            ->where('p.id', $positionId)
            ->selectRaw('COALESCE(cp.name_override, p.name) as position_name')
            ->value('position_name');
        $className = DB::table('classes')->where('id', $classId)->value('name');

        if ($oldMembership) {
            Notify::send(
                (int) $oldMembership->student_id,
                'Jabatan kelas diperbarui',
                "Jabatan {$position} di kelas {$className} telah dialihkan kepada siswa lain.",
                '/student/organization',
                'role_assignment',
                ['class_id' => $classId, 'position_id' => $positionId]
            );
        }
        Notify::send(
            (int) $data['student_user_id'],
            'Jabatan kelas ditetapkan',
            "Anda ditetapkan sebagai {$position} di kelas {$className}.",
            '/student/organization',
            'role_assignment',
            ['class_id' => $classId, 'position_id' => $positionId]
        );
        Audit::log($request, 'organization.position_replaced', 'org_membership', $membershipId, [
            'class_id' => $classId,
            'position_id' => $positionId,
            'old_student_id' => $oldMembership->student_id ?? null,
            'new_student_id' => $data['student_user_id'],
        ]);

        return back()->with('flash', ['type' => 'success', 'message' => 'Pemegang jabatan berhasil diganti.']);
    }

    public function reactivateSuspension(Request $request, int $classId, int $suspensionId)
    {
        $this->authorizeClassManager($classId);
        $suspension = DB::table('org_membership_suspensions as s')
            ->join('org_memberships as m', 'm.id', '=', 's.membership_id')
            ->where('s.id', $suspensionId)
            ->where('s.class_id', $classId)
            ->where('s.status', 'active')
            ->first(['s.position_id', 'm.student_id']);
        if (!$suspension) {
            abort(404);
        }

        try {
            $restored = OrgService::reactivateSuspension($classId, $suspensionId);
        } catch (OrgException $exception) {
            return back()->with('flash', ['type' => 'danger', 'message' => $exception->getMessage()]);
        }

        Notify::send(
            (int) $suspension->student_id,
            $restored ? 'Jabatan aktif kembali' : 'Penonaktifan berakhir',
            ($restored
                ? 'Wali kelas mengaktifkan kembali jabatan dan akses khusus kelas Anda.'
                : 'Penonaktifan berakhir, tetapi jabatan tidak dapat dipulihkan karena posisi atau periode kelas sudah berakhir.')
                . "\n\n" . OrgService::suspensionHandoverSummary($classId, $suspensionId),
            '/student/organization',
            'role_assignment',
            ['class_id' => $classId, 'position_id' => $suspension->position_id]
        );
        Audit::log($request, 'organization.position_reactivated', 'org_membership_suspension', $suspensionId, [
            'class_id' => $classId,
            'position_id' => $suspension->position_id,
            'student_id' => $suspension->student_id,
            'restored' => $restored,
        ]);

        return back()->with('flash', [
            'type' => $restored ? 'success' : 'warning',
            'message' => $restored ? 'Jabatan siswa aktif kembali.' : 'Jabatan tidak dapat dipulihkan karena posisi atau periode kelas sudah berakhir.',
        ]);
    }

    public function updatePosition(Request $request, $classId, $positionId)
    {
        $classId = (int) $classId;
        $positionId = (int) $positionId;
        $this->authorizeClassManager($classId);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'is_active' => ['required', 'boolean'],
        ]);
        $position = DB::table('org_positions')->where('id', $positionId)->first();
        if (!$position) {
            abort(404);
        }
        $wasActive = OrgService::positionActiveForClass($classId, $positionId);
        $affectedStudents = !$data['is_active'] && $wasActive
            ? DB::table('org_memberships')
                ->where('class_id', $classId)
                ->where('position_id', $positionId)
                ->whereIn('status', ['active', 'suspended'])
                ->pluck('student_id')
                ->unique()
                ->map(fn ($id) => (int) $id)
                ->all()
            : [];

        try {
            OrgService::setPositionActive($classId, $positionId, (bool) $data['is_active'], $request->user()->id);
        } catch (OrgException $e) {
            return back()->with('flash', ['type' => 'danger', 'message' => $e->getMessage()]);
        }

        DB::table('org_class_positions')
            ->where('class_id', $classId)
            ->where('position_id', $positionId)
            ->update([
                'name_override' => trim($data['name']) === $position->name ? null : trim($data['name']),
                'updated_at' => now(),
            ]);

        if ($affectedStudents) {
            $className = DB::table('classes')->where('id', $classId)->value('name');
            foreach ($affectedStudents as $studentId) {
                Notify::send(
                    $studentId,
                    'Jabatan kelas dinonaktifkan',
                    "Jabatan {$data['name']} di kelas {$className} dinonaktifkan. Akses khusus jabatan tersebut telah dihentikan.",
                    '/student/organization',
                    'role_assignment',
                    ['class_id' => $classId, 'position_id' => $positionId]
                );
            }
        }

        Audit::log($request, 'organization.position_updated', 'org_class_position', $positionId, [
            'class_id' => $classId,
            'name' => trim($data['name']),
            'is_active' => (bool) $data['is_active'],
        ]);

        return back()->with('flash', ['type' => 'success', 'message' => 'Jabatan kelas berhasil diperbarui.']);
    }

    public function inviteCollaborator(Request $request, $classId)
    {
        $classId = (int) $classId;
        $this->authorizeClassManager($classId);
        $data = $request->validate([
            'teacher_id' => ['required', 'integer', 'exists:users,id'],
        ]);
        $teacherId = (int) $data['teacher_id'];
        $teacher = DB::table('users')
            ->where('id', $teacherId)
            ->where('role', 'teacher')
            ->where('is_active', 1)
            ->first();
        if (!$teacher) {
            return back()->with('flash', ['type' => 'danger', 'message' => 'Pilih akun guru aktif.']);
        }

        $class = DB::table('classes')->where('id', $classId)->first();
        if ((int) ($class->homeroom_teacher_id ?? 0) === $teacherId) {
            return back()->with('flash', ['type' => 'warning', 'message' => 'Guru tersebut sudah menjadi wali kelas.']);
        }

        $existing = DB::table('class_teacher_access')
            ->where('class_id', $classId)
            ->where('teacher_id', $teacherId)
            ->first();
        if ($existing && $existing->status === 'accepted') {
            return back()->with('flash', ['type' => 'warning', 'message' => 'Guru tersebut sudah memiliki akses ke kelas ini.']);
        }
        if ($existing && $existing->status === 'pending') {
            return back()->with('flash', ['type' => 'warning', 'message' => 'Undangan untuk guru tersebut masih menunggu jawaban.']);
        }

        DB::table('class_teacher_access')->updateOrInsert(
            ['class_id' => $classId, 'teacher_id' => $teacherId],
            [
                'invited_by' => $request->user()->id,
                'access_type' => 'collaborator',
                'status' => 'pending',
                'accepted_at' => null,
                'updated_at' => now(),
                'created_at' => $existing->created_at ?? now(),
            ]
        );
        Notify::send(
            $teacherId,
            'Undangan kolaborator kelas',
            $request->user()->full_name . ' mengundang Anda untuk berkolaborasi di kelas ' . $class->name . '.',
            '/teacher/organization',
            'class_collaboration_invitation',
            ['class_id' => $classId]
        );
        Audit::log($request, 'organization.collaborator_invited', 'class_teacher_access', null, [
            'class_id' => $classId,
            'teacher_id' => $teacherId,
        ]);

        return back()->with('flash', ['type' => 'success', 'message' => 'Undangan kolaborator dikirim. Guru tersebut harus menerima undangan untuk mendapat akses.']);
    }

    public function respondToCollaboratorInvitation(Request $request, $invitationId)
    {
        $data = $request->validate([
            'decision' => ['required', 'in:accept,decline'],
        ]);
        $invitation = DB::table('class_teacher_access')
            ->where('id', (int) $invitationId)
            ->where('teacher_id', $request->user()->id)
            ->where('access_type', 'collaborator')
            ->where('status', 'pending')
            ->first();
        if (!$invitation) {
            abort(404);
        }

        $accepted = $data['decision'] === 'accept';
        DB::table('class_teacher_access')->where('id', $invitation->id)->update([
            'status' => $accepted ? 'accepted' : 'declined',
            'accepted_at' => $accepted ? now() : null,
            'updated_at' => now(),
        ]);

        return redirect('/teacher/organization')->with('flash', [
            'type' => 'success',
            'message' => $accepted ? 'Undangan diterima. Akses ke kelas telah diberikan.' : 'Undangan ditolak.',
        ]);
    }

    /** @e26: aktifkan/nonaktifkan satu jabatan untuk seluruh kelas pada level tertentu (admin). */
    public function togglePositionLevel(Request $request)
    {
        abort_unless($request->user()->role === 'admin', 403);
        $data = $request->validate([
            'level_code' => ['required', 'in:PAUD,TK,SD,SMP,SMA,SMK'],
            'position_id' => ['required', 'integer', 'exists:org_positions,id'],
            'is_active' => ['required', 'boolean'],
        ]);
        $levelCode = strtoupper($data['level_code']);
        $level = DB::table('levels')->where('code', $levelCode)->first();
        $classIds = $level
            ? DB::table('classes')->where('level_id', $level->id)->pluck('id')->map(fn ($v) => (int) $v)->all()
            : DB::table('classes')->get()->filter(fn ($c) => ($c->grade_number <= 6 ? 'SD' : ($c->grade_number <= 9 ? 'SMP' : 'SMA')) === $levelCode)
                ->pluck('id')->map(fn ($v) => (int) $v)->all();
        $now = now();
        foreach ($classIds as $classId) {
            DB::table('org_class_positions')->updateOrInsert(
                ['class_id' => $classId, 'position_id' => (int) $data['position_id']],
                ['is_active' => (int) $data['is_active'], 'activated_by' => $request->user()->id,
                 'created_at' => $now, 'updated_at' => $now]
            );
        }
        Audit::log($request, 'organization.position_level_toggled', 'org_position', (int) $data['position_id'], [
            'level_code' => $levelCode, 'is_active' => (bool) $data['is_active'], 'class_count' => count($classIds),
        ]);
        return back()->with('flash', ['type' => 'success', 'message' => 'Jabatan ' . ($data['is_active'] ? 'diaktifkan' : 'dinonaktifkan') . ' untuk ' . count($classIds) . ' kelas level ' . $levelCode . '.']);
    }

    // ---------- Toggle posisi aktif ----------

    public function togglePosition(Request $request, $classId, $positionId)
    {
        $classId = (int) $classId;
        $positionId = (int) $positionId;
        $this->authorizeClassManager($classId);
        $position = DB::table('org_positions as p')
            ->leftJoin('org_class_positions as cp', function ($join) use ($classId) {
                $join->on('cp.position_id', '=', 'p.id')->where('cp.class_id', '=', $classId);
            })
            ->where('p.id', $positionId)
            ->select('p.id', DB::raw('COALESCE(cp.name_override, p.name) as name'))
            ->first();
        if (!$position) {
            abort(404);
        }

        $data = $request->validate(['is_active' => ['sometimes', 'boolean']]);
        $request->merge([
            'name' => $position->name,
            'is_active' => array_key_exists('is_active', $data)
                ? (bool) $data['is_active']
                : !OrgService::positionActiveForClass($classId, $positionId),
        ]);

        return $this->updatePosition($request, $classId, $positionId);
    }

    public function assignPosition(Request $request, $classId, $positionId)
    {
        $classId = (int) $classId;
        $positionId = (int) $positionId;
        $this->authorizeClassManager($classId);

        $data = $request->validate([
            'student_user_id' => ['required', 'integer', 'exists:users,id'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $membershipId = OrgService::assignPosition($classId, $positionId, (int) $data['student_user_id'], $request->user()->id, $data['reason'] ?? null);
            Notify::send((int) $data['student_user_id'], 'Penetapan Jabatan', "Anda ditetapkan sebagai jabatan untuk kelas {$classId}.", '/student', 'role_assignment', ['position_id' => $positionId, 'class_id' => $classId]);
        } catch (OrgException $e) {
            return back()->with('flash', ['type' => 'danger', 'message' => $e->getMessage()]);
        }

        $class = DB::table('classes')->where('id', $classId)->first();
        $position = DB::table('org_positions')->where('id', $positionId)->first();

        Audit::log($request, 'organization.position_assigned', 'org_membership', $membershipId, ['class_id' => $classId, 'position_id' => $positionId, 'student_id' => $data['student_user_id']]);

        return back()->with('flash', ['type' => 'success', 'message' => "Posisi {$position->code} berhasil ditetapkan."]);
    }

    // ---------- Revoke posisi ----------

    public function revokePosition(Request $request, $classId, $positionId)
    {
        $classId = (int) $classId;
        $positionId = (int) $positionId;
        $this->authorizeClassManager($classId);

        $data = $request->validate([
            'student_user_id' => ['required', 'integer', 'exists:users,id'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);
        $currentMembership = OrgService::currentMemberships($classId)
            ->where('m.position_id', $positionId)
            ->where('m.student_id', (int) $data['student_user_id'])
            ->first(['m.id']);
        $substitution = $currentMembership
            ? DB::table('org_membership_substitutions')
                ->where('substitute_membership_id', $currentMembership->id)
                ->where('status', 'active')
                ->first()
            : null;

        try {
            OrgService::revokePosition($classId, $positionId, (int) $data['student_user_id'], $request->user()->id, $data['reason'] ?? null);
            Notify::send((int) $data['student_user_id'], 'Peran Dibatalkan', "Peran {$positionId} untuk kelas {$classId} telah diakhiri.", '/student', 'role_assignment', ['position_id' => $positionId, 'class_id' => $classId]);
            if ($substitution) {
                $original = DB::table('org_memberships')->where('id', $substitution->original_membership_id)->first();
                if ($original) {
                    $restored = OrgService::currentMemberships($classId)->where('m.id', $original->id)->exists();
                    Notify::send(
                        (int) $original->student_id,
                        $restored ? 'Jabatan aktif kembali' : 'Jabatan pengganti dihentikan',
                        $restored
                            ? 'Pengganti sementara berakhir lebih awal. Jabatan dan akses khusus kelas Anda aktif kembali.'
                            : 'Pengganti sementara dihentikan, tetapi jabatan Anda tidak dapat dipulihkan karena periode atau posisi kelas sudah berakhir.',
                        '/student/organization',
                        'role_assignment',
                        ['class_id' => $classId, 'position_id' => $positionId]
                    );
                }
            }
        } catch (OrgException $e) {
            return back()->with('flash', ['type' => 'danger', 'message' => $e->getMessage()]);
        }

        Audit::log($request, 'organization.position_revoked', 'org_membership', null, ['class_id' => $classId, 'position_id' => $positionId, 'student_id' => $data['student_user_id']]);

        return back()->with('flash', ['type' => 'success', 'message' => 'Jabatan siswa diakhiri.']);
    }

    // ---------- Periode ----------

    public function periodStore(Request $request)
    {
        $data = $request->validate([
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'name' => ['nullable', 'string', 'max:120'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
        ]);
        $classId = (int) $data['class_id'];
        $this->authorizeClassManager($classId);

        try {
            OrgService::createPeriod($classId, $data['name'] ?? null, $data['start_date'] ?? null, $data['end_date'] ?? null);
        } catch (OrgException $e) {
            return back()->with('flash', ['type' => 'danger', 'message' => $e->getMessage()]);
        }

        Audit::log($request, 'organization.period_created', 'org_period', null, ['class_id' => $data['class_id'], 'name' => $data['name'] ?? null]);

        return back()->with('flash', ['type' => 'success', 'message' => 'Periode kegiatan dibuat (draft).']);
    }

    public function periodActivate(Request $request, $id)
    {
        $id = (int) $id;
        $period = DB::table('org_periods')->where('id', $id)->first();
        if (!$period) {
            abort(404);
        }
        $this->authorizeClassManager((int) $period->class_id);

        try {
            OrgService::activatePeriod($id, $request->user()->id);
        } catch (OrgException $e) {
            return back()->with('flash', ['type' => 'danger', 'message' => $e->getMessage()]);
        }

        Audit::log($request, 'organization.period_activated', 'org_period', $id, []);

        return back()->with('flash', ['type' => 'success', 'message' => 'Periode aktif.']);
    }

    public function periodEnd(Request $request, $id)
    {
        $id = (int) $id;
        $period = DB::table('org_periods')->where('id', $id)->first();
        if (!$period) {
            abort(404);
        }
        $this->authorizeClassManager((int) $period->class_id);

        try {
            OrgService::endPeriod($id);
        } catch (OrgException $e) {
            return back()->with('flash', ['type' => 'danger', 'message' => $e->getMessage()]);
        }

        Audit::log($request, 'organization.period_ended', 'org_period', $id, []);

        return back()->with('flash', ['type' => 'success', 'message' => 'Periode diakhiri.']);
    }

    // ================= Fase 5: pemilihan (elections, approve) =================

    public function electionsIndex(Request $request)
    {
        $user = $request->user();
        if (!$user) {
            abort(403);
        }
        if ($user->role !== 'admin') {
            $classIds = OrgService::homeroomClasses((int) $user->id)->pluck('id');
            $query = DB::table('org_elections')->whereIn('class_id', $classIds);
        } else {
            $query = DB::table('org_elections');
        }
        $elections = $query->orderBy('id')->get();

        $data = [];
        foreach ($elections as $e) {
            $positions = [];
            $posIds = DB::table('org_nominations')
                ->where('election_id', $e->id)
                ->pluck('position_id')
                ->unique()
                ->values();
            foreach ($posIds as $pid) {
                $pos = DB::table('org_positions as p')
                    ->leftJoin('org_class_positions as cp', function ($join) use ($e) {
                        $join->on('cp.position_id', '=', 'p.id')
                            ->where('cp.class_id', '=', $e->class_id);
                    })
                    ->where('p.id', $pid)
                    ->select('p.code', DB::raw('COALESCE(cp.name_override, p.name) as name'))
                    ->first();
                if (!$pos) {
                    continue;
                }
                $approvedRows = DB::table('org_nominations')
                    ->where('election_id', $e->id)
                    ->where('position_id', $pid)
                    ->where('approval_status', 'approved')
                    ->get();
                $approved = [];
                foreach ($approvedRows as $n) {
                    $u = DB::table('users')->where('id', $n->student_id)->first();
                    if ($u) {
                        $approved[] = ['id' => $n->id, 'student_id' => $n->student_id, 'name' => $u->full_name];
                    }
                }
                $positions[] = [
                    'id' => $pid,
                    'code' => $pos->code,
                    'name' => $pos->name,
                    'nominations' => DB::table('org_nominations')->where('election_id', $e->id)->where('position_id', $pid)->count(),
                    'votes' => DB::table('org_votes')->where('election_id', $e->id)->where('position_id', $pid)->count(),
                    'approved' => $approved,
                ];
            }
            $data[] = ['election' => $e, 'positions' => $positions];
        }

        return view('organization.elections', ['elections' => $data, 'canManage' => $this->canManage()]);
    }

    public function createElection(Request $request)
    {
        $data = $request->validate([
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'title' => ['required', 'string', 'max:180'],
            'nomination_start' => ['nullable', 'datetime'],
            'nomination_end' => ['nullable', 'datetime'],
            'voting_start' => ['nullable', 'datetime'],
            'voting_end' => ['nullable', 'datetime'],
        ]);

        if (! empty($data['nomination_start']) && ! empty($data['nomination_end'])
            && $data['nomination_end'] < $data['nomination_start']) {
            return back()->withInput()->withErrors(['nomination_end' => 'Akhir pencalonan harus setelah mulai pencalonan.']);
        }
        if (! empty($data['voting_start']) && ! empty($data['voting_end'])
            && $data['voting_end'] < $data['voting_start']) {
            return back()->withInput()->withErrors(['voting_end' => 'Akhir voting harus setelah mulai voting.']);
        }
        if (! empty($data['nomination_end']) && ! empty($data['voting_start'])
            && $data['voting_start'] < $data['nomination_end']) {
            return back()->withInput()->withErrors(['voting_start' => 'Voting harus dimulai setelah pencalonan berakhir.']);
        }

        $classId = (int) $data['class_id'];
        $this->authorizeClass($classId);
        if (! $this->canManage()) {
            abort(403, 'Akses ditolak.');
        }

        $status = 'draft';
        if (!empty($data['voting_start']) || !empty($data['voting_end'])) {
            $status = 'active';
        } elseif (!empty($data['nomination_start']) || !empty($data['nomination_end'])) {
            $status = 'scheduled';
        }

        $id = DB::table('org_elections')->insertGetId([
            'tenant_id' => 1,
            'class_id' => $classId,
            'title' => $data['title'],
            'status' => $status,
            'nomination_start' => $data['nomination_start'] ?? null,
            'nomination_end' => $data['nomination_end'] ?? null,
            'voting_start' => $data['voting_start'] ?? null,
            'voting_end' => $data['voting_end'] ?? null,
            'created_by' => $request->user()->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Audit::log($request, 'organization.election_created', 'org_election', $id, ['class_id' => $classId, 'title' => $data['title']]);

        return back()->with('flash', ['type' => 'success', 'message' => 'Pemilihan dibuat (status: ' . $status . ').']);
    }

    public function closeElection(Request $request, $id)
    {
        $id = (int) $id;
        $e = DB::table('org_elections')->where('id', $id)->first();
        if (!$e) {
            abort(404);
        }
        $this->authorizeClassManager((int) $e->class_id);
        if (!in_array($e->status, ['active', 'scheduled'], true)) {
            return back()->with('flash', ['type' => 'danger', 'message' => 'Hanya pemilihan aktif/scheduled yang dapat ditutup.']);
        }
        DB::table('org_elections')->where('id', $id)->update(['status' => 'closed', 'closed_at' => now(), 'updated_at' => now()]);
        Audit::log($request, 'organization.election_closed', 'org_election', $id, []);

        return back()->with('flash', ['type' => 'success', 'message' => 'Pemilihan ditutup.']);
    }

    public function cancelElection(Request $request, $id)
    {
        $id = (int) $id;
        $data = $request->validate(['cancel_reason' => ['required', 'string', 'max:255']]);
        $e = DB::table('org_elections')->where('id', $id)->first();
        if (!$e) {
            abort(404);
        }
        $this->authorizeClassManager((int) $e->class_id);
        DB::table('org_elections')->where('id', $id)->update(['status' => 'cancelled', 'cancel_reason' => $data['cancel_reason'], 'updated_at' => now()]);
        Audit::log($request, 'organization.election_cancelled', 'org_election', $id, ['cancel_reason' => $data['cancel_reason']]);

        return back()->with('flash', ['type' => 'success', 'message' => 'Pemilihan dibatalkan.']);
    }

    public function approve(Request $request, $id)
    {
        $id = (int) $id;
        $data = $request->validate([
            'position_id' => ['required', 'integer', 'exists:org_positions,id'],
            'decision' => ['required', 'in:top,override'],
            'override_student_id' => ['nullable', 'integer'],
            'override_reason' => ['required_if:decision,override', 'string', 'max:255'],
        ]);

        $e = DB::table('org_elections')->where('id', $id)->first();
        if (!$e) {
            abort(404);
        }
        $this->authorizeClassManager((int) $e->class_id);
        if ($e->status !== 'closed') {
            return back()->with('flash', ['type' => 'danger', 'message' => 'Pemilihan harus ditutup sebelum pengesahan.']);
        }

        $positionId = (int) $data['position_id'];
        $nominations = DB::table('org_nominations')
            ->where('election_id', $id)
            ->where('position_id', $positionId)
            ->where('approval_status', 'approved')
            ->get();

        if ($data['decision'] === 'override') {
            if (empty($data['override_student_id']) || empty($data['override_reason'])) {
                return back()->with('flash', ['type' => 'danger', 'message' => 'Alasan override wajib untuk keputusan override.']);
            }
            $winnerId = (int) $data['override_student_id'];
            if (! $nominations->contains('student_id', $winnerId)) {
                return back()->with('flash', ['type' => 'danger', 'message' => 'Siswa override bukan nominasi yang disetujui untuk posisi ini.']);
            }
            $decisionType = 'override';
            $reason = (string) $data['override_reason'];
        } else {
            // top: nominasi dengan suara terbanyak (tie -> id nominasi terkecil)
            $counts = DB::table('org_votes')
                ->where('election_id', $id)
                ->where('position_id', $positionId)
                ->whereNotNull('candidate_nomination_id')
                ->selectRaw('candidate_nomination_id, COUNT(*) as total')
                ->groupBy('candidate_nomination_id')
                ->get();

            $bestTotal = null;
            $bestId = null;
            foreach ($counts as $c) {
                $candId = (int) $c->candidate_nomination_id;
                $total = (int) $c->total;
                if ($bestId === null || $total > $bestTotal || ($total === $bestTotal && $candId < $bestId)) {
                    $bestTotal = $total;
                    $bestId = $candId;
                }
            }
            if ($bestId === null) {
                return back()->with('flash', ['type' => 'danger', 'message' => 'Tidak ada suara untuk posisi ini.']);
            }
            $winnerNomination = $nominations->firstWhere('id', $bestId);
            if (!$winnerNomination) {
                return back()->with('flash', ['type' => 'danger', 'message' => 'Kandidat terpilih bukan nominasi yang disetujui.']);
            }
            $decisionType = 'poll_winner';
            $reason = null;
            $winnerId = (int) $winnerNomination->student_id;
        }

        $classId = (int) $e->class_id;
        try {
            OrgService::appoint($classId, $positionId, $winnerId, $request->user()->id, $decisionType, $reason, $id);
        } catch (OrgException $ex) {
            return back()->with('flash', ['type' => 'danger', 'message' => $ex->getMessage()]);
        }

        // semua nominasi pada pemilihan ini otomatis disetujui
        DB::table('org_nominations')
            ->where('election_id', $id)
            ->where('approval_status', 'pending')
            ->update(['approval_status' => 'approved', 'reviewed_by' => $request->user()->id, 'reviewed_at' => now()]);

        $winnerStudent = DB::table('users')->where('id', $winnerId)->first();
        $position = DB::table('org_positions as p')
            ->leftJoin('org_class_positions as cp', function ($join) use ($e) {
                $join->on('cp.position_id', '=', 'p.id')
                    ->where('cp.class_id', '=', $e->class_id);
            })
            ->where('p.id', $positionId)
            ->select('p.name', DB::raw('COALESCE(cp.name_override, p.name) as display_name'))
            ->first();
        if ($winnerStudent) {
            Notify::send((int) $winnerId, 'Pengesahan Pemilihan', "Anda terpilih sebagai {$position->display_name} untuk kelas " . ($e->class_id ?: '-') . '.', '/student/organization', 'role_assignment', ['election_id' => $id, 'position_id' => $positionId]);
        }

        Audit::log($request, 'organization.poll_approved', 'org_election', $id, ['position_id' => $positionId, 'decision' => $data['decision']]);

        return back()->with('flash', ['type' => 'success', 'message' => 'Hasil pemilihan disahkan dan penunjukan final dibuat.']);
    }

    // ================= Fase 6: Ketua & pelaporan =================

    public function report(Request $request, $classId)
    {
        $user = $request->user();
        if (!$user) {
            abort(403);
        }
        if ($user->role !== 'admin' && ! OrgService::isHomeroom((int) $user->id, (int) $classId)) {
            abort(403, 'Akses ditolak: hanya admin atau wali kelas yang dapat melihat laporan.');
        }

        $classId = (int) $classId;

        // Ambil semua posisi yang aktif untuk kelas ini
        $classPositions = DB::table('org_class_positions')
            ->where('class_id', $classId)
            ->where('is_active', true)
            ->pluck('position_id')
            ->unique()
            ->values();

        // Ambil keanggotaan aktif (org_memberships) per posisi
        $memberships = DB::table('org_memberships as m')
            ->where('m.class_id', $classId)
            ->where('m.status', 'active')
            ->leftJoin('users as u', 'm.student_id', 'u.id')
            ->select('m.position_id', DB::raw('GROUP_CONCAT(u.full_name) as holders'))
            ->groupBy('m.position_id')
            ->get();

        // Bangun data posisi beserta pemegangnya
        $positionData = [];
        foreach ($classPositions as $pid) {
            $pos = DB::table('org_positions')->where('id', $pid)->first();
            if (!$pos) {
                continue;
            }
            $holderNames = [];
            foreach ($memberships as $m) {
                if ((int) $m->position_id === $pid) {
                    if ($m->holders) {
                        foreach (explode(',', $m->holders) as $name) {
                            if ($name && !in_array($name, $holderNames)) {
                                $holderNames[] = $name;
                            }
                        }
                    }
                }
            }
            $positionData[] = [
                'id' => $pid,
                'code' => $pos->code,
                'name' => $pos->name,
                'holders' => $holderNames,
            ];
        }

        $ketuaPositionId = OrgService::positionIdByCode('ketua_kelas');
        if (!$ketuaPositionId) {
            abort(500, 'Posisi Ketua Kelas belum dikonfigurasi.');
        }

        $ketuaCount = DB::table('org_memberships')
            ->where('class_id', $classId)
            ->where('position_id', $ketuaPositionId)
            ->where('status', 'active')
            ->count();

        return view('organization.report', [
            'classId' => $classId,
            'positionData' => $positionData,
            'ketuaCount' => $ketuaCount,
            'canManage' => $this->canManage(),
        ]);
    }

    // ================= Fase 8: Sekretaris =================

    public function sekretarisIndex(Request $request, $classId = null)
    {
        $user = $request->user();
        if (!$user) {
            abort(403);
        }

        // Route /organization/sekretaris tidak membawa {classId}; ambil dari query atau kelas wali kelas.
        if ($classId === null) {
            $classId = $request->query('class_id');
        }
        if ($classId === null) {
            $classId = $user->role === 'admin'
                ? DB::table('classes')->orderBy('id')->value('id')
                : OrgService::homeroomClasses((int) $user->id)->pluck('id')->first();
        }
        if ($classId === null) {
            abort(404, 'Belum ada kelas yang dapat ditampilkan.');
        }

        if ($user->role !== 'admin' && ! OrgService::isHomeroom((int) $user->id, (int) $classId)) {
            abort(403, 'Akses ditolak: hanya admin atau wali kelas yang dapat melihat sekretaris.');
        }

        $classId = (int) $classId;

        // Daftar siswa aktif kelas untuk form penetapan sekretaris.
        $users = DB::table('users')
            ->where('role', 'student')
            ->where('class_id', $classId)
            ->where('is_active', 1)
            ->orderBy('full_name')
            ->get(['id', 'full_name']);

        // Cek posisi sekretaris dalam org_positions
        $sekretarisPosition = DB::table('org_positions')->where('code', 'sekretaris')->first();

        $positionData = [];
        if ($sekretarisPosition) {
            // Ambil keanggotaan aktif untuk posisi sekretaris
            $memberships = DB::table('org_memberships as m')
                ->where('m.class_id', $classId)
                ->where('m.position_id', $sekretarisPosition->id)
                ->where('m.status', 'active')
                ->leftJoin('users as u', 'm.student_id', 'u.id')
                ->select('m.student_id', DB::raw('GROUP_CONCAT(u.full_name) as holder_names'))
                ->groupBy('m.student_id')
                ->get();

            $holders = [];
            foreach ($memberships as $m) {
                $holderNames = [];
                if ($m->holder_names) {
                    foreach (explode(',', $m->holder_names) as $name) {
                        if ($name && !in_array(trim($name), $holderNames)) {
                            $holderNames[] = trim($name);
                        }
                    }
                }
                $holders[$m->student_id] = $holderNames;
            }

            $positionData = [
                'position_id' => $sekretarisPosition->id,
                'code' => $sekretarisPosition->code,
                'name' => OrgService::classPositionRows($classId)->firstWhere('code', 'sekretaris')->name ?? $sekretarisPosition->name,
                'holders' => $holders,
            ];
        }

        return view('organization.sekretaris', [
            'classId' => $classId,
            'positionData' => $positionData,
            'users' => $users,
            'canManage' => $this->canManage(),
        ]);
    }

    public function assignSekretaris(Request $request, $classId)
    {
        $classId = (int) $classId;
        $this->authorizeClassManager($classId);
        $positionId = OrgService::positionIdByCode('sekretaris');
        if (!$positionId) {
            abort(500, 'Posisi Sekretaris belum dikonfigurasi.');
        }

        $data = $request->validate([
            'student_user_id' => ['required', 'integer', 'exists:users,id'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $membershipId = OrgService::assignPosition($classId, $positionId, (int) $data['student_user_id'], $request->user()->id, $data['reason'] ?? null);
            Notify::send((int) $data['student_user_id'], 'Penetapan Sekretaris', "Anda ditetapkan sebagai Sekretaris untuk kelas {$classId}.", '/student/organization', 'role_assignment', ['position_id' => $positionId, 'class_id' => $classId]);
        } catch (OrgException $e) {
            return back()->with('flash', ['type' => 'danger', 'message' => $e->getMessage()]);
        }

        $class = DB::table('classes')->where('id', $classId)->first();
        $position = DB::table('org_positions')->where('code', 'sekretaris')->first();

        Audit::log($request, 'organization.sekretaris_assigned', 'org_membership', $membershipId, ['class_id' => $classId, 'position_id' => $positionId, 'student_id' => $data['student_user_id']]);

        return back()->with('flash', ['type' => 'success', 'message' => "Posisi Sekretaris {$position->code} berhasil ditetapkan."]);
    }

    public function revokeSekretaris(Request $request, $classId)
    {
        $classId = (int) $classId;
        $this->authorizeClassManager($classId);
        $positionId = OrgService::positionIdByCode('sekretaris');
        if (!$positionId) {
            abort(500, 'Posisi Sekretaris belum dikonfigurasi.');
        }

        $data = $request->validate([
            'student_user_id' => ['required', 'integer', 'exists:users,id'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            OrgService::revokePosition($classId, $positionId, (int) $data['student_user_id'], $request->user()->id, $data['reason'] ?? null);
            Notify::send((int) $data['student_user_id'], 'Sekretaris Dibatalkan', "Peran Sekretaris untuk kelas {$classId} telah diakhiri.", '/student', 'role_assignment', ['position_id' => $positionId, 'class_id' => $classId]);
        } catch (OrgException $e) {
            return back()->with('flash', ['type' => 'danger', 'message' => $e->getMessage()]);
        }

        Audit::log($request, 'organization.sekretaris_revoked', 'org_membership', null, ['class_id' => $classId, 'position_id' => $positionId, 'student_id' => $data['student_user_id']]);

        return back()->with('flash', ['type' => 'success', 'message' => 'Jabatan Sekretaris siswa diakhiri.']);
    }

    // Fitur baru untuk Guru
    public function academicYearIndex()
    {
        return view('teacher.organization.academic_year');
    }

    public function classPromotionIndex()
    {
        return view('teacher.organization.class_promotion');
    }

    public function lessonScheduleIndex()
    {
        return view('teacher.organization.lesson_schedule');
    }
}