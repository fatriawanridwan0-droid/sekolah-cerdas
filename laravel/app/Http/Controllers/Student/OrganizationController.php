<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use App\Support\Notify;
use App\Support\OrgService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OrganizationController extends Controller
{
    // ---------- Halaman utama: daftar pemilihan untuk kelas saya ----------

    public function index(Request $request)
    {
        $user = $request->user();
        if (!$user || $user->role !== 'student') {
            abort(403);
        }
        $classId = (int) ($user->class_id ?? 0);

        $elections = DB::table('org_elections')
            ->where('class_id', $classId)
            ->where('status', '!=', 'cancelled')
            ->orderBy('id')
            ->get();

        $data = [];
        foreach ($elections as $e) {
            $positions = $this->electionPositionData((int) $e->id, $classId);
            $myNominations = DB::table('org_nominations')
                ->where('election_id', (int) $e->id)
                ->where('student_id', $user->id)
                ->get()
                ->pluck('position_id')
                ->all();
            $data[] = [
                'election' => $e,
                'positions' => $positions,
                'my_nominations' => $myNominations,
            ];
        }

        $schoolOrganizations = DB::table('school_organizations as o')
            ->leftJoin('school_organization_memberships as m', function ($join) use ($user) {
                $join->on('m.organization_id', '=', 'o.id')->where('m.student_id', '=', $user->id);
            })
            ->where('o.is_active', 1)
            ->select('o.id', 'o.name', 'o.description', 'm.status as membership_status')
            ->orderBy('o.name')
            ->get();

        return view('student.organization', ['elections' => $data, 'schoolOrganizations' => $schoolOrganizations]);
    }

    public function requestSchoolOrganization(Request $request)
    {
        $user = $request->user();
        if (!$user || $user->role !== 'student') {
            abort(403);
        }
        $data = $request->validate([
            'organization_id' => ['required', 'integer', 'exists:school_organizations,id'],
            'join_reason' => ['nullable', 'string', 'max:1000'],
        ]);
        $organization = DB::table('school_organizations')
            ->where('id', (int) $data['organization_id'])
            ->where('is_active', 1)
            ->first();
        if (!$organization) {
            abort(404);
        }

        DB::transaction(function () use ($organization, $user) {
            $membership = DB::table('school_organization_memberships')
                ->where('organization_id', $organization->id)
                ->where('student_id', $user->id)
                ->lockForUpdate()
                ->first();
            if ($membership && in_array($membership->status, ['active', 'pending'], true)) {
                return;
            }
            if ($membership) {
                DB::table('school_organization_memberships')->where('id', $membership->id)->update([
                    'status' => 'pending',
                    'join_reason' => $data['join_reason'] ?? null,
                    'reviewed_by' => null,
                    'reviewed_at' => null,
                    'updated_at' => now(),
                ]);
                DB::table('school_organization_membership_history')->insert([
                    'membership_id' => $membership->id,
                    'organization_id' => $organization->id,
                    'student_id' => $user->id,
                    'from_status' => $membership->status,
                    'to_status' => 'pending',
                    'note' => $data['join_reason'] ?? null,
                    'changed_by' => $user->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                return;
            }
            $membershipId = DB::table('school_organization_memberships')->insertGetId([
                'organization_id' => $organization->id,
                'student_id' => $user->id,
                'status' => 'pending',
                'join_reason' => $data['join_reason'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('school_organization_membership_history')->insert([
                'membership_id' => $membershipId,
                'organization_id' => $organization->id,
                'student_id' => $user->id,
                'from_status' => null,
                'to_status' => 'pending',
                'note' => $data['join_reason'] ?? null,
                'changed_by' => $user->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        $membershipStatus = DB::table('school_organization_memberships')
            ->where('organization_id', $organization->id)
            ->where('student_id', $user->id)
            ->value('status');
        if ($membershipStatus !== 'pending') {
            return back()->with('flash', ['type' => 'warning', 'message' => 'Pendaftaran organisasi Anda sudah aktif atau sedang menunggu.']);
        }

        Audit::log($request, 'school_organization.enrollment_requested', 'school_organization', $organization->id, ['student_id' => $user->id]);

        return back()->with('flash', ['type' => 'success', 'message' => 'Pendaftaran dikirim dan menunggu persetujuan admin.']);
    }

    // ---------- Submit pencalonan ----------

    public function storeNomination(Request $request)
    {
        $user = $request->user();
        if (!$user || $user->role !== 'student') {
            abort(403);
        }
        $classId = (int) ($user->class_id ?? 0);

        $data = $request->validate([
            'election_id' => ['required', 'integer', 'exists:org_elections,id'],
            'position_id' => ['required', 'integer', 'exists:org_positions,id'],
            'reason' => ['nullable', 'string', 'max:255'],
            'vision' => ['nullable', 'string', 'max:1000'],
            'mission' => ['nullable', 'string', 'max:1000'],
            'work_program' => ['nullable', 'string', 'max:1000'],
            'consent' => ['required', 'boolean'],
        ]);

        if ((bool) $data['consent'] !== true) {
            return back()->with('flash', ['type' => 'danger', 'message' => 'Persetujuan siswa wajib dicentang.']);
        }

        $election = DB::table('org_elections')->where('id', $data['election_id'])->first();
        if (!$election || (int) $election->class_id !== $classId) {
            return back()->with('flash', ['type' => 'danger', 'message' => 'Pemilihan tidak ditemukan untuk kelas ini.']);
        }
        if (!in_array($election->status, ['scheduled', 'active'], true)) {
            return back()->with('flash', ['type' => 'danger', 'message' => 'Pemilihan tidak membuka pencalonan.']);
        }
        $now = now();
        if ($election->nomination_start && $now < $election->nomination_start) {
            return back()->with('flash', ['type' => 'danger', 'message' => 'Masa pencalonan belum dimulai.']);
        }
        if ($election->nomination_end && $now > $election->nomination_end) {
            return back()->with('flash', ['type' => 'danger', 'message' => 'Masa pencalonan sudah berakhir.']);
        }

        if (!OrgService::positionActiveForClass($classId, (int) $data['position_id'])) {
            return back()->with('flash', ['type' => 'danger', 'message' => 'Posisi tidak aktif untuk kelas ini.']);
        }

        $exists = DB::table('org_nominations')
            ->where('election_id', $data['election_id'])
            ->where('position_id', $data['position_id'])
            ->where('student_id', $user->id)
            ->exists();
        if ($exists) {
            return back()->with('flash', ['type' => 'danger', 'message' => 'Anda sudah mencalonkan posisi ini.']);
        }

        DB::table('org_nominations')->insert([
            'tenant_id' => 1,
            'election_id' => $data['election_id'],
            'position_id' => $data['position_id'],
            'student_id' => $user->id,
            'reason' => $data['reason'] ?? null,
            'vision' => $data['vision'] ?? null,
            'mission' => $data['mission'] ?? null,
            'work_program' => $data['work_program'] ?? null,
            'consent' => 1,
            'approval_status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Audit::log($request, 'organization.nomination_submitted', 'org_nomination', null, ['election_id' => $data['election_id'], 'position_id' => $data['position_id'], 'student_id' => $user->id]);

        return redirect('/student/organization')->with('flash', ['type' => 'success', 'message' => 'Pencalonan tersimpan (menunggu persetujuan).']);
    }

    // ---------- Voting rahasia ----------

    public function vote(Request $request, $electionId)
    {
        $user = $request->user();
        if (!$user || $user->role !== 'student') {
            abort(403);
        }
        $classId = (int) ($user->class_id ?? 0);

        $data = $request->validate([
            'position_id' => ['required', 'integer', 'exists:org_positions,id'],
            'candidate_nomination_id' => ['nullable', 'integer'],
        ]);

        $election = DB::table('org_elections')->where('id', $electionId)->first();
        if (!$election || (int) $election->class_id !== $classId) {
            abort(404);
        }
        if ($election->status !== 'active') {
            return back()->with('flash', ['type' => 'danger', 'message' => 'Pemilihan bukan dalam masa voting aktif.']);
        }
        $now = now();
        if ($election->voting_start && $now < $election->voting_start) {
            return back()->with('flash', ['type' => 'danger', 'message' => 'Masa voting belum dimulai.']);
        }
        if ($election->voting_end && $now > $election->voting_end) {
            return back()->with('flash', ['type' => 'danger', 'message' => 'Masa voting sudah berakhir.']);
        }

        $positionId = (int) $data['position_id'];
        if (!OrgService::positionActiveForClass($classId, $positionId)) {
            return back()->with('flash', ['type' => 'danger', 'message' => 'Posisi tidak aktif untuk kelas ini.']);
        }

        $candidateId = $data['candidate_nomination_id'] !== null ? (int) $data['candidate_nomination_id'] : null;
        if ($candidateId !== null) {
            $cand = DB::table('org_nominations')->where('id', $candidateId)->first();
            if (!$cand || (int) $cand->election_id !== (int) $electionId || (int) $cand->position_id !== $positionId || $cand->approval_status !== 'approved') {
                return back()->with('flash', ['type' => 'danger', 'message' => 'Kandidat tidak valid (harus nominasi yang sudah disetujui).']);
            }
        }

        $voterKey = OrgService::voterKey((int) $electionId, $positionId, $user->id);
        $exists = DB::table('org_votes')->where('election_id', $electionId)->where('position_id', $positionId)->where('voter_key', $voterKey)->exists();
        if ($exists) {
            return back()->with('flash', ['type' => 'danger', 'message' => 'Anda sudah memberikan suara untuk posisi ini.']);
        }

        try {
            DB::table('org_votes')->insert([
                'tenant_id' => 1,
                'election_id' => $electionId,
                'position_id' => $positionId,
                'voter_key' => $voterKey,
                'candidate_nomination_id' => $candidateId,
                'submitted_at' => now(),
            ]);
        } catch (\Illuminate\Database\QueryException $e) {
            return back()->with('flash', ['type' => 'danger', 'message' => 'Suara sudah tercatat (satu suara per pemilih per posisi).']);
        }

        Audit::log($request, 'organization.vote_cast', 'org_vote', null, ['election_id' => $electionId, 'position_id' => $positionId, 'student_id' => $user->id]);

        return redirect('/student/organization')->with('flash', ['type' => 'success', 'message' => 'Suara tercatat.']);
    }

    // ---------- Helper: data posisi & suara per pemilihan ----------

    protected function electionPositionData(int $electionId, int $classId)
    {
        $posIds = DB::table('org_nominations')
            ->where('election_id', $electionId)
            ->pluck('position_id')
            ->unique()
            ->values();

        $out = [];
        foreach ($posIds as $pid) {
            $pos = DB::table('org_positions as p')
                ->leftJoin('org_class_positions as cp', function ($join) use ($classId) {
                    $join->on('cp.position_id', '=', 'p.id')
                        ->where('cp.class_id', '=', $classId);
                })
                ->where('p.id', $pid)
                ->select('p.code', DB::raw('COALESCE(cp.name_override, p.name) as name'))
                ->first();
            if (!$pos) {
                continue;
            }
            $approved = DB::table('org_nominations')
                ->where('election_id', $electionId)
                ->where('position_id', $pid)
                ->where('approval_status', 'approved')
                ->get();
            $candidates = [];
            foreach ($approved as $n) {
                $u = DB::table('users')->where('id', $n->student_id)->first();
                if ($u) {
                    $candidates[] = ['id' => $n->id, 'name' => $u->full_name];
                }
            }
            $out[] = [
                'position_id' => $pid,
                'code' => $pos->code,
                'name' => $pos->name,
                'nominations' => DB::table('org_nominations')->where('election_id', $electionId)->where('position_id', $pid)->count(),
                'votes' => DB::table('org_votes')->where('election_id', $electionId)->where('position_id', $pid)->count(),
                'candidates' => $candidates,
            ];
        }
        return $out;
    }
}
