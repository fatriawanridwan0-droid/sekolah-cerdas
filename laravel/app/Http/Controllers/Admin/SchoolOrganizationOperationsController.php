<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SchoolOrganizationOperationsController extends Controller
{
    public function index(Request $request)
    {
        $organizations = DB::table('school_organizations')->where('is_active', 1)->orderBy('name')->get();
        $organizationId = (int) $request->query('organization_id', $organizations->first()->id ?? 0);
        abort_if($organizationId && ! $organizations->contains('id', $organizationId), 404);

        $programs = $organizationId
            ? DB::table('school_organization_programs as p')
                ->leftJoin('users as u', 'u.id', '=', 'p.pic_user_id')
                ->where('p.organization_id', $organizationId)
                ->orderByDesc('p.created_at')
                ->get(['p.*', 'u.full_name as pic_name'])
            : collect();
        $meetings = $organizationId
            ? DB::table('school_organization_meetings')->where('organization_id', $organizationId)->orderByDesc('starts_at')->get()
            : collect();
        $finance = $organizationId
            ? DB::table('school_organization_finance')->where('organization_id', $organizationId)->orderByDesc('transaction_date')->get()
            : collect();
        $members = $organizationId
            ? DB::table('school_organization_memberships as m')
                ->join('users as u', 'u.id', '=', 'm.student_id')
                ->where('m.organization_id', $organizationId)
                ->where('m.status', 'active')
                ->orderBy('u.full_name')
                ->get(['m.id', 'm.student_id', 'u.full_name', 'u.identifier'])
            : collect();
        $balance = $finance->sum(fn ($row) => $row->status === 'approved'
            ? ($row->transaction_type === 'income' ? (float) $row->amount : -(float) $row->amount)
            : 0);

        return view('admin.school-organization-operations', compact(
            'organizations',
            'organizationId',
            'programs',
            'meetings',
            'finance',
            'members',
            'balance'
        ));
    }

    public function storeProgram(Request $request)
    {
        $data = $request->validate([
            'organization_id' => ['required', 'integer', 'exists:school_organizations,id'],
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:3000'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'pic_user_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);
        DB::table('school_organization_programs')->insert($data + [
            'status' => 'planned',
            'progress' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        Audit::log($request, 'school_organization.program_created', 'school_organization_program', null, ['organization_id' => $data['organization_id']]);
        return back()->with('flash', ['type' => 'success', 'message' => 'Program kerja berhasil ditambahkan.']);
    }

    public function updateProgram(Request $request, int $id)
    {
        $data = $request->validate([
            'progress' => ['required', 'integer', 'min:0', 'max:100'],
            'status' => ['required', 'in:planned,in_progress,completed,cancelled'],
        ]);
        DB::table('school_organization_programs')->where('id', $id)->update($data + ['updated_at' => now()]);
        return back()->with('flash', ['type' => 'success', 'message' => 'Progres program kerja diperbarui.']);
    }

    public function storeProgramTask(Request $request)
    {
        $data = $request->validate([
            'program_id' => ['required', 'integer', 'exists:school_organization_programs,id'],
            'title' => ['required', 'string', 'max:180'],
            'assignee_id' => ['nullable', 'integer', 'exists:users,id'],
            'due_date' => ['nullable', 'date'],
        ]);
        DB::table('school_organization_program_tasks')->insert($data + [
            'status' => 'todo',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        return back()->with('flash', ['type' => 'success', 'message' => 'Tugas program kerja ditambahkan.']);
    }

    public function storeMeeting(Request $request)
    {
        $data = $request->validate([
            'organization_id' => ['required', 'integer', 'exists:school_organizations,id'],
            'title' => ['required', 'string', 'max:180'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'location' => ['nullable', 'string', 'max:255'],
            'agenda' => ['nullable', 'string', 'max:5000'],
        ]);
        $meetingId = DB::table('school_organization_meetings')->insertGetId($data + [
            'status' => 'planned',
            'created_by' => $request->user()->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        Audit::log($request, 'school_organization.meeting_created', 'school_organization_meeting', $meetingId, ['organization_id' => $data['organization_id']]);
        return back()->with('flash', ['type' => 'success', 'message' => 'Rapat berhasil dijadwalkan.']);
    }

    public function updateMeeting(Request $request, int $id)
    {
        $data = $request->validate([
            'minutes' => ['nullable', 'string', 'max:10000'],
            'status' => ['required', 'in:planned,completed,cancelled'],
        ]);
        DB::table('school_organization_meetings')->where('id', $id)->update($data + ['updated_at' => now()]);
        Audit::log($request, 'school_organization.meeting_updated', 'school_organization_meeting', $id, $data);
        return back()->with('flash', ['type' => 'success', 'message' => 'Notulen rapat diperbarui.']);
    }

    public function storeFinance(Request $request)
    {
        $data = $request->validate([
            'organization_id' => ['required', 'integer', 'exists:school_organizations,id'],
            'transaction_type' => ['required', 'in:income,expense'],
            'category' => ['required', 'string', 'max:80'],
            'title' => ['required', 'string', 'max:180'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'transaction_date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:3000'],
            'proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);
        $proofPath = null;
        if ($request->hasFile('proof')) {
            $proofPath = $request->file('proof')->store('school-organization-finance', 'local');
        }
        DB::table('school_organization_finance')->insert([
            'organization_id' => $data['organization_id'],
            'transaction_type' => $data['transaction_type'],
            'category' => $data['category'],
            'title' => $data['title'],
            'amount' => $data['amount'],
            'transaction_date' => $data['transaction_date'],
            'description' => $data['description'] ?? null,
            'proof_path' => $proofPath,
            'status' => 'draft',
            'created_by' => $request->user()->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        Audit::log($request, 'school_organization.finance_created', 'school_organization_finance', null, ['organization_id' => $data['organization_id']]);
        return back()->with('flash', ['type' => 'success', 'message' => 'Transaksi keuangan disimpan sebagai draft.']);
    }

    public function approveFinance(Request $request, int $id)
    {
        $transaction = DB::table('school_organization_finance')->where('id', $id)->first();
        abort_if(! $transaction, 404);
        DB::table('school_organization_finance')->where('id', $id)->update([
            'status' => 'approved',
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
            'updated_at' => now(),
        ]);
        Audit::log($request, 'school_organization.finance_approved', 'school_organization_finance', $id, []);
        return back()->with('flash', ['type' => 'success', 'message' => 'Transaksi keuangan disetujui.']);
    }
}
