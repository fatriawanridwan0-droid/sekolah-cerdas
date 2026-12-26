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
        $user = auth()->user();
        if (!$user) {
            abort(403, 'Akses ditolak.');
        }
        if ($user->role === 'admin') {
            return;
        }
        $classIds = OrgService::homeroomClasses((int) $user->id)->pluck('id');
        if (!in_array($classId, $classIds)) {
            abort(403, 'Akses ditolak: hanya wali kelas atau admin yang dapat mengakses kelas ini.');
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

        // Ambil daftar student_id dari org_memberships yang aktif
$user = auth()->user();
$memberIds = collect();
if ($user->role === 'admin') {
    $memberIds = DB::table('org_memberships as m')
        ->where('m.status', 'active')
        ->select('m.student_id')
        ->get()
        ->pluck('student_id')
        ->all();
} else {
    // untuk teacher, ambil member dari kelas homeroom-nya
    $homeroomClasses = OrgService::homeroomClasses((int) $user->id);
    if ($homeroomClasses->isNotEmpty()) {
        $classIds = $homeroomClasses->pluck('id');
        $memberIds = DB::table('org_memberships as m')
            ->whereIn('m.class_id', $classIds)
            ->where('m.status', 'active')
            ->select('m.student_id')
            ->get()
            ->pluck('student_id')
            ->all();
    }
}

// Extract positions from data for top-level view display
        $allPositions = collect();
        foreach ($data as $electionData) {
            $allPositions = $allPositions->merge($electionData['positions']);
        }
        $allPositions = $allPositions->unique('code')->values();

        // Dapatkan kelas-kelas yang menjadi tanggung jawab user
        $user = auth()->user();
        $classes = collect();
        if ($user->role === 'admin') {
            $classes = DB::table('classes')->orderBy('name')->get();
        } else {
            // Untuk teacher, ambil kelas yang jadi tanggung jawab (homeroom)
            $homeroomClasses = OrgService::homeroomClasses((int) $user->id);
            if ($homeroomClasses->isNotEmpty()) {
                $classIds = $homeroomClasses->pluck('id');
                $classes = DB::table('classes')->whereIn('id', $classIds)->orderBy('name')->get();
            }
        }

        return view('organization.index', ['elections' => $data, 'canManage' => $this->canManage(), 'members' => $memberIds, 'positions' => $allPositions, 'classes' => $classes]);
    }

    // ---------- Detail kelas ----------

    public function classDetail(Request $request, $classId)
    {
        $user = $request->user();
        if (!$user) {
            abort(403);
        }
        $classId = (int) $classId;
        if ($user->role !== 'admin' && ! OrgService::isHomeroom((int) $user->id, $classId)) {
            abort(403, 'Akses ditolak: hanya admin atau wali kelas yang dapat melihat detail kelas.');
        }

        $class = DB::table('classes')->where('id', $classId)->first();
        $positions = OrgService::classPositionRows($classId);

        $memberships = DB::table('org_memberships as m')
            ->where('m.class_id', $classId)
            ->where('m.status', 'active')
            ->leftJoin('users as u', 'm.student_id', 'u.id')
            ->select('m.position_id', DB::raw('GROUP_CONCAT(u.full_name) as holder_names'))
            ->groupBy('m.position_id')
            ->get();

        $positionDetails = [];
        foreach ($positions as $p) {
            $holderNames = [];
            foreach ($memberships as $m) {
                if ((int) $m->position_id === $p['id']) {
                    if ($m->holder_names) {
                        foreach (explode(',', $m->holder_names) as $name) {
                            if ($name && !in_array(trim($name), $holderNames)) {
                                $holderNames[] = trim($name);
                            }
                        }
                    }
                }
            }
            $positionDetails[] = [
                'id' => $p['id'],
                'code' => $p['code'],
                'name' => $p['name'],
                'holders' => $holderNames,
                'isActive' => $p['is_active'],
            ];
        }

        return view('organization.class-detail', [
            'class' => $class,
            'positionDetails' => $positionDetails,
            'canManage' => $this->canManage(),
        ]);
    }

    // ---------- Toggle posisi aktif ----------

    public function togglePosition(Request $request, $classId, $positionId)
    {
        $this->authorizeClass($classId);
        $classId = (int) $classId;
        $positionId = (int) $positionId;

        try {
            OrgService::setPositionActive($classId, $positionId, false);
        } catch (OrgException $e) {
            return back()->with('flash', ['type' => 'danger', 'message' => $e->getMessage()]);
        }

        return back()->with('flash', ['type' => 'success', 'message' => 'Posisi non-aktifkan.']);
    }

    public function setPositionActive(Request $request, $classId, $positionId)
    {
        $this->authorizeClass($classId);
        $classId = (int) $classId;
        $positionId = (int) $positionId;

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
        $this->authorizeClass($classId);
        $classId = (int) $classId;
        $positionId = (int) $positionId;

        $data = $request->validate([
            'student_user_id' => ['required', 'integer', 'exists:users,id'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            OrgService::revokePosition($classId, $positionId, (int) $data['student_user_id'], $request->user()->id, $data['reason'] ?? null);
            Notify::send((int) $data['student_user_id'], 'Peran Dibatalkan', "Peran {$positionId} untuk kelas {$classId} telah diakhiri.", '/student', 'role_assignment', ['position_id' => $positionId, 'class_id' => $classId]);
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

        // Jumlah ketuaaktif per kelas
        $ketuaCount = DB::table('org_memberships')
            ->where('class_id', $classId)
            ->where('position_id', OrgService::positionCatalog()['ketua_kelas'])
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

    public function sekretarisIndex(Request $request, $classId)
    {
        $user = $request->user();
        if (!$user) {
            abort(403);
        }
        if ($user->role !== 'admin' && ! OrgService::isHomeroom((int) $user->id, (int) $classId)) {
            abort(403, 'Akses ditolak: hanya admin atau wali kelas yang dapat melihat sekretaris.');
        }

        $classId = (int) $classId;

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
                'name' => $sekretarisPosition->name,
                'holders' => $holders,
            ];
        }

        return view('organization.sekretaris', [
            'classId' => $classId,
            'positionData' => $positionData,
            'canManage' => $this->canManage(),
        ]);
    }

    public function assignSekretaris(Request $request, $classId)
    {
        $this->authorizeClass($classId);
        $classId = (int) $classId;

        $data = $request->validate([
            'student_user_id' => ['required', 'integer', 'exists:users,id'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $membershipId = OrgService::assignPosition($classId, OrgService::positionCatalog()['sekretaris'], (int) $data['student_user_id'], $request->user()->id, $data['reason'] ?? null);
            Notify::send((int) $data['student_user_id'], 'Penetapan Sekretaris', "Anda ditetapkan sebagai Sekretaris untuk kelas {$classId}.", '/organization/sekretaris/{$classId}', 'role_assignment', ['position_id' => OrgService::positionCatalog()['sekretaris'], 'class_id' => $classId]);
        } catch (OrgException $e) {
            return back()->with('flash', ['type' => 'danger', 'message' => $e->getMessage()]);
        }

        $class = DB::table('classes')->where('id', $classId)->first();
        $position = DB::table('org_positions')->where('code', 'sekretaris')->first();

        Audit::log($request, 'organization.sekretaris_assigned', 'org_membership', $membershipId, ['class_id' => $classId, 'position_id' => OrgService::positionCatalog()['sekretaris'], 'student_id' => $data['student_user_id']]);

        return back()->with('flash', ['type' => 'success', 'message' => "Posisi Sekretaris {$position->code} berhasil ditetapkan."]);
    }

    public function revokeSekretaris(Request $request, $classId)
    {
        $this->authorizeClass($classId);
        $classId = (int) $classId;

        $data = $request->validate([
            'student_user_id' => ['required', 'integer', 'exists:users,id'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            OrgService::revokePosition($classId, OrgService::positionCatalog()['sekretaris'], (int) $data['student_user_id'], $request->user()->id, $data['reason'] ?? null);
            Notify::send((int) $data['student_user_id'], 'Sekretaris Dibatalkan', "Peran Sekretaris untuk kelas {$classId} telah diakhiri.", '/student', 'role_assignment', ['position_id' => OrgService::positionCatalog()['sekretaris'], 'class_id' => $classId]);
        } catch (OrgException $e) {
            return back()->with('flash', ['type' => 'danger', 'message' => $e->getMessage()]);
        }

        Audit::log($request, 'organization.sekretaris_revoked', 'org_membership', null, ['class_id' => $classId, 'position_id' => OrgService::positionCatalog()['sekretaris'], 'student_id' => $data['student_user_id']]);

        return back()->with('flash', ['type' => 'success', 'message' => 'Jabatan Sekretaris siswa diakhiri.']);
    }
}