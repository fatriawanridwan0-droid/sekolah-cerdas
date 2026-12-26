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
                $pos = DB::table('org_positions')->where('id', $pid)->first();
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
        $position = DB::table('org_positions')->where('id', $positionId)->first();
        if ($winnerStudent) {
            Notify::send((int) $winnerId, 'Pengesahan Pemilihan', "Anda terpilih sebagai {$position->name} untuk kelas " . ($e->class_id ?: '-') . '.', '/student/organization', 'role_assignment', ['election_id' => $id, 'position_id' => $positionId]);
        }

        Audit::log($request, 'organization.poll_approved', 'org_election', $id, ['position_id' => $positionId, 'decision' => $data['decision']]);

        return back()->with('flash', ['type' => 'success', 'message' => 'Hasil pemilihan disahkan dan penunjukan final dibuat.']);
    }
}
