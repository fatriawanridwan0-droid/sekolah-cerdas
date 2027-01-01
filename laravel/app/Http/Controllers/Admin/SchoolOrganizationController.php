<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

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
            ->selectSub(
                DB::table('school_organization_documents as d')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('d.organization_id', 'o.id'),
                'document_count'
            )
            ->groupBy('o.id')
            ->orderBy('o.name')
            ->get();
        $documentsByOrganization = DB::table('school_organization_documents')
            ->whereIn('organization_id', $organizations->pluck('id'))
            ->orderByDesc('created_at')
            ->get()
            ->groupBy('organization_id');
        $pending = DB::table('school_organization_memberships as m')
            ->join('school_organizations as o', 'o.id', '=', 'm.organization_id')
            ->join('users as u', 'u.id', '=', 'm.student_id')
            ->where('m.status', 'pending')
            ->select('m.id', 'o.name as organization_name', 'u.identifier', 'u.full_name', 'm.created_at')
            ->orderBy('m.created_at')
            ->get();

        return view('admin.school-organizations', compact('organizations', 'documentsByOrganization', 'pending'));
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
        $nullableTextFields = ['organization_field', 'description', 'activity_location', 'contact_email'];
        foreach (['name', 'organization_type', 'organization_field', 'description', 'activity_location', 'responsible_person', 'responsible_phone', 'contact_email'] as $field) {
            $value = $request->input($field);
            if (is_string($value)) {
                $value = trim($value);
                $request->merge([$field => $value === '' && in_array($field, $nullableTextFields, true) ? null : $value]);
            }
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:school_organizations,name'],
            'organization_type' => ['required', 'string', 'max:100'],
            'organization_field' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'founded_on' => ['nullable', 'date', 'before_or_equal:today'],
            'activity_location' => ['nullable', 'string', 'max:1000'],
            'responsible_person' => ['required', 'string', 'max:150'],
            'responsible_phone' => ['required', 'string', 'max:30'],
            'contact_email' => ['nullable', 'email', 'max:190'],
            'estimated_members' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'level_codes' => ['nullable', 'array'],
            'level_codes.*' => ['string', 'in:PAUD,TK,SD,SMP,SMA,SMK'],
            'documents' => ['nullable', 'array', 'max:5'],
            'documents.*' => ['file', 'max:10240', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png,odt,ods,odp,csv,txt'],
        ]);

        $uploadedFiles = $request->file('documents', []);
        $storedPaths = [];
        $levelCodes = implode(',', array_values(array_intersect(
            ['PAUD', 'TK', 'SD', 'SMP', 'SMA', 'SMK'],
            array_map('strtoupper', (array) $request->input('level_codes', []))
        )));
        try {
            $id = DB::transaction(function () use ($data, $request, $uploadedFiles, $levelCodes, &$storedPaths) {
                $organizationId = DB::table('school_organizations')->insertGetId([
                    'tenant_id' => 1,
                    'name' => $data['name'],
                    'organization_type' => $data['organization_type'],
                    'organization_field' => $data['organization_field'] ?? null,
                    'description' => $data['description'] ?? null,
                    'founded_on' => $data['founded_on'] ?? null,
                    'activity_location' => $data['activity_location'] ?? null,
                    'responsible_person' => $data['responsible_person'],
                    'responsible_phone' => $data['responsible_phone'],
                    'contact_email' => $data['contact_email'] ?? null,
                    'estimated_members' => $data['estimated_members'] ?? null,
                    'level_codes' => $levelCodes ?: null,
                    'is_active' => true,
                    'created_by' => $request->user()->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                foreach ($uploadedFiles as $file) {
                    $storedPath = $file->storeAs(
                        'school-organization-documents/'.$organizationId,
                        Str::uuid().'.'.$file->extension(),
                        'local'
                    );
                    if (! is_string($storedPath) || $storedPath === '') {
                        throw new RuntimeException('Dokumen organisasi gagal disimpan.');
                    }
                    $storedPaths[] = $storedPath;

                    $originalName = basename(str_replace('\\', '/', $file->getClientOriginalName()));
                    $originalName = preg_replace('/[\x00-\x1F\x7F]/', '_', $originalName) ?: 'dokumen';
                    $originalName = mb_substr($originalName, 0, 255, 'UTF-8');
                    DB::table('school_organization_documents')->insert([
                        'organization_id' => $organizationId,
                        'uploaded_by' => $request->user()->id,
                        'original_name' => $originalName,
                        'storage_path' => $storedPath,
                        'mime_type' => $file->getMimeType(),
                        'size_bytes' => $file->getSize(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                return $organizationId;
            });
        } catch (Throwable $exception) {
            foreach ($storedPaths as $storedPath) {
                if (! Storage::disk('local')->delete($storedPath)) {
                    Log::warning('Gagal membersihkan dokumen organisasi setelah penyimpanan dibatalkan.', [
                        'storage_path' => $storedPath,
                    ]);
                }
            }
            throw $exception;
        }

        Audit::log($request, 'school_organization.created', 'school_organization', $id, [
            'name' => $data['name'],
            'document_count' => count($uploadedFiles),
        ]);

        return back()->with('flash', ['type' => 'success', 'message' => 'Organisasi sekolah berhasil ditambahkan.']);
    }

    public function downloadDocument($id, $documentId)
    {
        $document = DB::table('school_organization_documents')
            ->where('id', (int) $documentId)
            ->where('organization_id', (int) $id)
            ->first();
        if (! $document) {
            abort(404);
        }
        if (! Storage::disk('local')->exists($document->storage_path)) {
            abort(404);
        }

        return Storage::disk('local')->download($document->storage_path, $document->original_name);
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
            'review_note' => ['nullable', 'string', 'max:1000'],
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
            'review_note' => $data['review_note'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('school_organization_membership_history')->insert([
            'membership_id' => $membership->id,
            'organization_id' => $membership->organization_id,
            'student_id' => $membership->student_id,
            'from_status' => $membership->status,
            'to_status' => $status,
            'note' => $data['review_note'] ?? null,
            'changed_by' => $request->user()->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        Audit::log($request, 'school_organization.enrollment_reviewed', 'school_organization_membership', $membership->id, ['status' => $status]);

        return back()->with('flash', ['type' => 'success', 'message' => $status === 'active' ? 'Pendaftaran siswa disetujui.' : 'Pendaftaran siswa ditolak.']);
    }
}
