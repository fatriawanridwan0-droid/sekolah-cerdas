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
        if (! $this->classAllowed($classId)) {
            abort(403, 'Akses ditolak.');
        }
    }

    protected function canManage(): bool
    {
        $user = auth()->user();
        if (!$user) {
            return false;
        }
        return Gate::forUser($user)->allows('organization.manage');
    }

    protected function canManageForClass(int $classId): bool
    {
        return $this->canManage() && $this->classAllowed($classId);
    }

    protected function basePath(): string
    {
        return request()->is('teacher/*') ? '/teacher' : '/admin';
    }

    // ---------- Index ----------

    public function index(Request $request)
    {
        $periods = collect();
        return $this->renderIndex($request, $periods);
    }

    public function classDetail(Request $request, $classId)
    {
        $classId = (int) $classId;
        $this->authorizeClass($classId);

        return $this->renderIndex($request, collect(), $classId);
    }

    public function periodsIndex(Request $request)
    {
        $periods = DB::table('org_periods as p')
            ->join('classes as c', 'c.id', '=', 'p.class_id')
            ->orderBy('p.id')
            ->select('p.id', 'p.class_id', 'c.name as class_name', 'p.name', 'p.status', 'p.start_date', 'p.end_date')
            ->get();

        return $this->renderIndex($request, $periods);
    }

    protected function renderIndex(Request $request, $periods, ?int $selectedClassId = null)
    {
        $positions = OrgService::positionCatalog();
        $classes = DB::table('classes')->orderBy('id')->get(['id', 'name']);
        $classId = $selectedClassId ?: (int) ($request->query('class_id') ?: ($classes->first()?->id ?: 0));

        if ($classId) {
            $this->authorizeClass($classId);
            $data = $this->classData($classId);
        } else {
            $data = [
                'class' => null, 'positionRows' => collect(), 'members' => collect(),
                'students' => collect(), 'periods' => collect(), 'classId' => 0,
            ];
        }

        $data['positions'] = $positions;
        $data['classes'] = $classes;
        $data['basePath'] = $this->basePath();
        $data['canManage'] = $this->canManage();
        $data['classAllowed'] = $classId ? $this->classAllowed($classId) : false;
        $data['periods'] = $periods->isNotEmpty() ? $periods : ($data['periods'] ?? collect());

        return view('organization.index', $data);
    }

    // ---------- Kelas ----------

    protected function classData(int $classId): array
    {
        $class = DB::table('classes')->where('id', $classId)->first();
        if (!$class) {
            abort(404);
        }

        $positionRows = OrgService::classPositionRows($classId);

        $members = DB::table('org_memberships as m')
            ->join('org_positions as p', 'p.id', '=', 'm.position_id')
            ->join('users as u', 'u.id', '=', 'm.student_id')
            ->where('m.class_id', $classId)
            ->where('m.status', 'active')
            ->select('m.id', 'm.position_id', 'm.student_id', 'p.code', 'p.name', 'u.full_name', 'u.identifier')
            ->orderBy('p.sort_order')
            ->get();

        $students = DB::table('users')
            ->where('role', 'student')
            ->where('class_id', $classId)
            ->where('is_active', 1)
            ->orderBy('full_name')
            ->get(['id', 'identifier', 'full_name']);

        $periods = DB::table('org_periods')->where('class_id', $classId)->orderBy('id')->get();

        return compact('class', 'positionRows', 'members', 'students', 'periods', 'classId');
    }

    // ---------- Perubahan posisi per kelas ----------

    public function togglePosition(Request $request, $classId, $positionId)
    {
        $classId = (int) $classId;
        $positionId = (int) $positionId;
        $this->authorizeClass($classId);
        if (! $this->canManage()) {
            abort(403, 'Akses ditolak.');
        }

        $active = OrgService::positionActiveForClass($classId, $positionId);
        try {
            OrgService::setPositionActive($classId, $positionId, !$active, $request->user()->id);
        } catch (OrgException $e) {
            return back()->with('flash', ['type' => 'danger', 'message' => $e->getMessage()]);
        }

        Audit::log($request, 'organization.position_toggled', 'org_class_position', $positionId, ['class_id' => $classId, 'is_active' => !$ $active]);

        return back()->with('flash', ['type' => 'success', 'message' => 'Status posisi diperbarui.']);
    }

    public function assignPosition(Request $request, $classId, $positionId)
    {
        $classId = (int) $classId;
        $positionId = (int) $positionId;
        $this->authorizeClass($classId);
        if (! $this->canManage()) {
            abort(403, 'Akses ditolak.');
        }

        $data = $request->validate([
            'student_user_id' => ['required', 'integer', 'exists:users,id'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $class = DB::table('classes')->where('id', $classId)->first();
        $position = DB::table('org_positions')->where('id', $positionId)->first();

        try {
            $membershipId = OrgService::assignPosition($classId, $positionId, (int) $data['student_user_id'], $request->user()->id, $data['reason'] ?? null);
        } catch (OrgException $e) {
            return back()->with('flash', ['type' => 'danger', 'message' => $e->getMessage()]);
        }

        Notify::send((int) $data['student_user_id'], 'Penetapan Jabatan', "Anda ditetapkan sebagai {$position->name} untuk kelas {$class->name}.", '/student', 'role_assignment', ['position_id' => $positionId, 'class_id' => $classId]);

        Audit::log($request, 'organization.position_assigned', 'org_membership', $membershipId, ['class_id' => $classId, 'position_id' => $positionId, 'student_id' => $data['student_user_id']]);

        return back()->with('flash', ['type' => 'success', 'message' => "Posisi {$position->code} berhasil ditetapkan."]);
    }

    public function revokePosition(Request $request, $classId, $positionId)
    {
        $classId = (int) $classId;
        $positionId = (int) $positionId;
        $this->authorizeClass($classId);
        if (! $this->canManage()) {
            abort(403, 'Akses ditolak.');
        }

        $data = $request->validate([
            'student_user_id' => ['required', 'integer', 'exists:users,id'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $class = DB::table('classes')->where('id', $classId)->first();

        try {
            OrgService::revokePosition($classId, $positionId, (int) $data['student_user_id'], $request->user()->id, $data['reason'] ?? null);
        } catch (OrgException $e) {
            return back()->with('flash', ['type' => 'danger', 'message' => $e->getMessage()]);
        }

        Notify::send((int) $data['student_user_id'], 'Peran Dibatalkan', "Peran {$positionId} untuk kelas {$class->name} telah diakhiri.", '/student', 'role_assignment', ['position_id' => $positionId, 'class_id' => $classId]);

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

        try {
            OrgService::createPeriod((int) $data['class_id'], $data['name'] ?? null, $data['start_date'] ?? null, $data['end_date'] ?? null);
        } catch (OrgException $e) {
            return back()->with('flash', ['type' => 'danger', 'message' => $e->getMessage()]);
        }

        Audit::log($request, 'organization.period_created', 'org_period', null, ['class_id' => $data['class_id'], 'name' => $data['name'] ?? null]);

        return back()->with('flash', ['type' => 'success', 'message' => 'Periode kegiatan dibuat (draft).']);
    }

    public function periodActivate(Request $request, $id)
    {
        $id = (int) $id;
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
        try {
            OrgService::endPeriod($id);
        } catch (OrgException $e) {
            return back()->with('flash', ['type' => 'danger', 'message' => $e->getMessage()]);
        }

        Audit::log($request, 'organization.period_ended', 'org_period', $id, []);

        return back()->with('flash', ['type' => 'success', 'message' => 'Periode diakhiri.']);
    }
}
