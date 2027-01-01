<?php

namespace App\Http\Controllers;

use App\Services\Access\PermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AlpRegistrationController extends Controller
{
    private const TYPES = [
        'siswa' => 'Pendaftaran Siswa',
        'staff_guru' => 'Pendaftaran Staff/Guru',
        'admin' => 'Pendaftaran Akun Admin',
        'orang_tua' => 'Pendaftaran Akun Orang Tua',
    ];

    public function create()
    {
        $classes = DB::table('classes as c')
            ->join('levels as l', 'l.id', '=', 'c.level_id')
            ->join('academic_years as ay', 'ay.id', '=', 'c.academic_year_id')
            ->where('ay.is_active', 1)
            ->select('c.id', 'c.name', 'l.code as level_code', 'ay.name as year_name')
            ->orderBy('l.id')->orderBy('c.grade_number')->orderBy('c.section')->get();

        return view('auth.alp-registration', [
            'types' => self::TYPES,
            'classes' => $classes,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'account_type' => ['required', 'in:siswa,staff_guru,admin,orang_tua'],
            'full_name' => ['required', 'string', 'max:150'],
            'identifier' => ['required', 'string', 'max:40'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:10', 'max:100'],
            'password_confirmation' => ['required', 'same:password'],
            'class_id' => ['nullable', 'integer', 'exists:classes,id'],
            'nip' => ['nullable', 'string', 'max:30'],
            'nisn' => ['nullable', 'string', 'max:30'],
            'nik' => ['nullable', 'string', 'max:30'],
            'gender' => ['nullable', 'in:L,P'],
            'birth_place' => ['nullable', 'string', 'max:100'],
            'birth_date' => ['nullable', 'date'],
            'religion' => ['nullable', 'string', 'max:50'],
            'citizenship' => ['nullable', 'in:WNI,WNA'],
            'ethnicity' => ['nullable', 'string', 'max:50'],
            'rt' => ['nullable', 'string', 'max:10'],
            'rw' => ['nullable', 'string', 'max:10'],
            'kelurahan' => ['nullable', 'string', 'max:100'],
            'kecamatan' => ['nullable', 'string', 'max:100'],
            'kabupaten_kota' => ['nullable', 'string', 'max:100'],
            'provinsi' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'no_kk' => ['nullable', 'string', 'max:20'],
            'nuptk' => ['nullable', 'string', 'max:30'],
            'staff_category' => ['nullable', 'in:pns,pppk,non_asn'],
            'contract_type' => ['nullable', 'in:pppk_penuh,pppk_paruh,honorer,gtt,gty,kontrak_sekolah,magang,relawan,lainnya'],
            'tmt' => ['nullable', 'date'],
            'contract_start' => ['nullable', 'date'],
            'contract_end' => ['nullable', 'date'],
            'sk_number' => ['nullable', 'string', 'max:100'],
            'main_subject' => ['nullable', 'string', 'max:100'],
            'entry_year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'origin_school' => ['nullable', 'string', 'max:150'],
            'guardian_occupation' => ['nullable', 'string', 'max:100'],
            'guardian_relation' => ['nullable', 'in:ayah,ibu,wali'],
            'guardian_student_identifier' => ['nullable', 'string', 'max:40'],
            'address' => ['required', 'string', 'max:255'],
        ]);

        if ($data['account_type'] === 'siswa' && empty($data['class_id'])) {
            return back()->withErrors(['class_id' => 'Kelas wajib dipilih untuk pendaftaran siswa.'])->withInput();
        }

        if (in_array($data['account_type'], ['staff_guru', 'admin'], true) && empty($data['identifier'])) {
            return back()->withErrors(['identifier' => 'Nomor induk wajib diisi.'])->withInput();
        }

        if (DB::table('users')->where('identifier', $data['identifier'])->exists()
            || DB::table('users')->whereRaw('LOWER(email) = ?', [mb_strtolower($data['email'])])->exists()) {
            return back()->withErrors(['identifier' => 'Nomor induk atau email sudah digunakan.'])->withInput();
        }

        $payload = $data;
        unset($payload['password_confirmation']);
        $payload['password_hash'] = Hash::make($data['password']);
        unset($payload['password']);

        DB::table('alp_registration_requests')->insert([
            'account_type' => $data['account_type'],
            'full_name' => $data['full_name'],
            'identifier' => $data['identifier'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'payload' => json_encode($payload, JSON_THROW_ON_ERROR),
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect('/login')->with('flash', [
            'type' => 'success',
            'message' => 'Permohonan pendaftaran terkirim. Akun akan aktif setelah disetujui petugas penerimaan.',
        ]);
    }

    public function index(Request $request)
    {
        $accountType = (string) $request->query('account_type', '');
        $query = DB::table('alp_registration_requests')->where('status', 'pending')->orderByDesc('created_at');
        if (array_key_exists($accountType, self::TYPES)) {
            $query->where('account_type', $accountType);
        }

        $requests = $query->paginate(20)->withQueryString();
        return view('admin.alp-registration-requests', [
            'requests' => $requests,
            'types' => self::TYPES,
        ]);
    }

    public function approve(Request $request, int $id)
    {
        $registration = DB::table('alp_registration_requests')->where('id', $id)->where('status', 'pending')->first();
        abort_if(! $registration, 404);
        $this->authorizeType($request, $registration->account_type);

        $payload = json_decode((string) $registration->payload, true, 512, JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($registration, $payload, $request) {
            $role = match ($registration->account_type) {
                'siswa' => 'student',
                'staff_guru' => 'teacher',
                'admin' => 'admin',
                'orang_tua' => 'parent',
            };
            $userId = DB::table('users')->insertGetId([
                'identifier' => $registration->identifier,
                'full_name' => $registration->full_name,
                'email' => $registration->email,
                'password_hash' => $payload['password_hash'],
                'role' => $role,
                'class_id' => $payload['class_id'] ?? null,
                'is_active' => 1,
                'must_change_password' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('person_profiles')->insertOrIgnore([
                'user_id' => $userId,
                'nik' => $payload['nik'] ?? null,
                'gender' => $payload['gender'] ?? null,
                'birth_place' => $payload['birth_place'] ?? null,
                'birth_date' => $payload['birth_date'] ?? null,
                'religion' => $payload['religion'] ?? null,
                'citizenship' => $payload['citizenship'] ?? 'WNI',
                'ethnicity' => $payload['ethnicity'] ?? null,
                'address' => $payload['address'] ?? null,
                'rt' => $payload['rt'] ?? null,
                'rw' => $payload['rw'] ?? null,
                'kelurahan' => $payload['kelurahan'] ?? null,
                'kecamatan' => $payload['kecamatan'] ?? null,
                'kabupaten_kota' => $payload['kabupaten_kota'] ?? null,
                'provinsi' => $payload['provinsi'] ?? null,
                'postal_code' => $payload['postal_code'] ?? null,
                'phone' => $payload['phone'] ?? null,
            ]);

            if ($registration->account_type === 'siswa') {
                DB::table('student_profiles')->insert([
                    'user_id' => $userId,
                    'nis_nisn' => $payload['nisn'] ?: $registration->identifier,
                    'entry_year' => $payload['entry_year'] ?? null,
                    'origin_school' => $payload['origin_school'] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            if (in_array($registration->account_type, ['staff_guru', 'admin'], true)) {
                DB::table('staff_profiles')->insert([
                    'user_id' => $userId,
                    'nip' => $payload['nip'] ?: $registration->identifier,
                    'nuptk' => $payload['nuptk'] ?? null,
                    'staff_category' => $payload['staff_category'] ?? null,
                    'contract_type' => $payload['contract_type'] ?? null,
                    'tmt' => $payload['tmt'] ?? null,
                    'contract_start' => $payload['contract_start'] ?? null,
                    'contract_end' => $payload['contract_end'] ?? null,
                    'sk_number' => $payload['sk_number'] ?? null,
                    'main_subject' => $payload['main_subject'] ?? null,
                    'phone' => $payload['phone'] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            if (! empty($payload['no_kk']) && in_array($registration->account_type, ['siswa', 'orang_tua'], true)) {
                $familyId = DB::table('families')->insertGetId([
                    'no_kk' => $payload['no_kk'],
                    'alamat' => $payload['address'] ?? null,
                    'rt' => $payload['rt'] ?? null,
                    'rw' => $payload['rw'] ?? null,
                    'kelurahan' => $payload['kelurahan'] ?? null,
                    'kecamatan' => $payload['kecamatan'] ?? null,
                    'kabupaten_kota' => $payload['kabupaten_kota'] ?? null,
                    'provinsi' => $payload['provinsi'] ?? null,
                    'postal_code' => $payload['postal_code'] ?? null,
                    'created_by' => $request->user()->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                DB::table('family_members')->insert([
                    'family_id' => $familyId,
                    'user_id' => $userId,
                    'relation' => $registration->account_type === 'siswa'
                        ? 'anak'
                        : ($payload['guardian_relation'] ?? 'wali'),
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('alp_registration_requests')->where('id', $registration->id)->update([
                'status' => 'approved',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return back()->with('flash', ['type' => 'success', 'message' => 'Permohonan disetujui dan akun dibuat.']);
    }

    public function reject(Request $request, int $id)
    {
        $registration = DB::table('alp_registration_requests')->where('id', $id)->where('status', 'pending')->first();
        abort_if(! $registration, 404);
        $this->authorizeType($request, $registration->account_type);

        DB::table('alp_registration_requests')->where('id', $id)->update([
            'status' => 'rejected',
            'review_note' => trim((string) $request->input('review_note', '')),
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('flash', ['type' => 'success', 'message' => 'Permohonan ditolak.']);
    }

    private function authorizeType(Request $request, string $accountType): void
    {
        if (app(PermissionService::class)->isSuperAdmin($request->user())) {
            return;
        }
        $permission = match ($accountType) {
            'siswa' => 'alp.registration.siswa.approve',
            'staff_guru' => 'alp.registration.staff_guru.approve',
            'admin' => 'alp.registration.admin.approve',
            'orang_tua' => 'alp.registration.orang_tua.approve',
        };
        abort_unless(app(PermissionService::class)->allows($request->user(), $permission), 403);
    }
}
