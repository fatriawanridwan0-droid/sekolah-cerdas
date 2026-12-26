<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SchoolOrganizationController extends Controller
{
    public function index()
    {
        $organizations = DB::table('school_organizations as o')
            ->leftJoin('school_organization_memberships as m', function ($join) {
                $join->on('m.organization_id', '=', 'o.id')->where('m.status', '=', 'active');
            })
            ->select('o.*')
            ->selectRaw('COUNT(m.id) as member_count')
            ->groupBy('o.id')
            ->orderBy('o.name')
            ->get();
        $pending = DB::table('school_organization_memberships as m')
            ->join('school_organizations as o', 'o.id', '=', 'm.organization_id')
            ->join('users as u', 'u.id', '=', 'm.student_id')
            ->where('m.status', 'pending')
            ->select('m.id', 'o.name as organization_name', 'u.identifier', 'u.full_name', 'm.created_at')
            ->orderBy('m.created_at')
            ->get();

        return view('admin.school-organizations', compact('organizations', 'pending'));
    }

    public function roster()
    {
        $students = DB::table('users')
            ->where('role', 'student')
            ->orderBy('full_name')
            ->get(['id', 'identifier', 'full_name']);
        $memberships = DB::table('school_organization_memberships as m')
            ->join('school_organizations as o', 'o.id', '=', 'm.organization_id')
            ->where('m.status', 'active')
            ->orderBy('o.name')
            ->get(['m.student_id', 'o.name']);
        $organizationsByStudent = $memberships->groupBy('student_id');

        return view('admin.school-organization-roster', compact('students', 'organizationsByStudent'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:school_organizations,name'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);
        $id = DB::table('school_organizations')->insertGetId([
            'tenant_id' => 1,
            'name' => trim($data['name']),
            'description' => $data['description'] ?? null,
            'is_active' => true,
            'created_by' => $request->user()->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Audit::log($request, 'school_organization.created', 'school_organization', $id, ['name' => $data['name']]);

        return back()->with('flash', ['type' => 'success', 'message' => 'Organisasi sekolah berhasil ditambahkan.']);
    }

    public function toggle(Request $request, $id)
    {
        $organization = DB::table('school_organizations')->where('id', (int) $id)->first();
        if (!$organization) {
            abort(404);
        }
        $isActive = !(bool) $organization->is_active;
        DB::table('school_organizations')->where('id', $organization->id)->update([
            'is_active' => $isActive,
            'updated_at' => now(),
        ]);

        Audit::log($request, 'school_organization.status_changed', 'school_organization', $organization->id, ['is_active' => $isActive]);

        return back()->with('flash', ['type' => 'success', 'message' => $isActive ? 'Organisasi diaktifkan.' : 'Organisasi dinonaktifkan.']);
    }

    public function reviewEnrollment(Request $request, $id)
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
        ]);
        $membership = DB::table('school_organization_memberships')
            ->where('id', (int) $id)
            ->where('status', 'pending')
            ->first();
        if (!$membership) {
            abort(404);
        }

        $status = $data['decision'] === 'approve' ? 'active' : 'rejected';
        DB::table('school_organization_memberships')->where('id', $membership->id)->update([
            'status' => $status,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'updated_at' => now(),
        ]);
        Audit::log($request, 'school_organization.enrollment_reviewed', 'school_organization_membership', $membership->id, ['status' => $status]);

        return back()->with('flash', ['type' => 'success', 'message' => $status === 'active' ? 'Pendaftaran siswa disetujui.' : 'Pendaftaran siswa ditolak.']);
    }
}
