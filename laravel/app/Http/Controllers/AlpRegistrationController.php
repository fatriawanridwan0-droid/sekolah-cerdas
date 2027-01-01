<?php

namespace App\Http\Controllers;

use App\Services\Access\PermissionService;
use App\Support\DocSign;
use App\Support\UploadImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AlpRegistrationController extends Controller
{
    private const TYPES = [
        'siswa' => 'Pendaftaran Siswa',
        'staff_guru' => 'Pendaftaran Staff/Guru',
        'admin' => 'Pendaftaran Akun Admin',
        'orang_tua' => 'Pendaftaran Akun Orang Tua',
    ];

    private const LEVELS = ['PAUD', 'TK', 'SD', 'SMP', 'SMA', 'SMK'];

    private const MAJORS = ['IPA', 'IPS', 'Akuntansi', 'Pemasaran', 'TKJ', 'Otodidak', 'Bahasa', 'Matematika', 'Seni', 'Kesenian'];

    public function create()
    {
        $smkMajors = DB::table('subjects')
            ->whereNotNull('jurusan')
            ->where('jurusan', '!=', '')
            ->distinct()
            ->orderBy('jurusan')
            ->pluck('jurusan')
            ->filter()
            ->values()
            ->all();
        if ($smkMajors === []) {
            $smkMajors = self::MAJORS;
        }

        return view('auth.alp-registration', [
            'types' => self::TYPES,
            'levels' => self::LEVELS,
            'smaMajors' => ['IPA', 'IPS'],
            'smkMajors' => $smkMajors,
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
            'school_level' => ['nullable', 'in:PAUD,TK,SD,SMP,SMA,SMK'],
            'class_type' => ['nullable', 'in:umum,vip'],
            'major' => ['nullable', 'string', 'max:100'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp,bmp', 'max:5120'],
            'avatar_crop_x' => ['nullable', 'numeric', 'between:0,1'],
            'avatar_crop_y' => ['nullable', 'numeric', 'between:0,1'],
            'signature_data' => ['required', 'string', 'regex:/^data:image\\/webp;base64,[A-Za-z0-9+\\/=]+$/', 'max:500000'],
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

        if ($data['account_type'] === 'siswa') {
            if (empty($data['school_level']) || empty($data['class_type'])) {
                return back()->withErrors([
                    'school_level' => 'Jenjang sekolah dan tipe kelas wajib dipilih untuk pendaftaran siswa.',
                ])->withInput();
            }
            if (in_array($data['school_level'], ['SMA', 'SMK'], true) && empty($data['major'])) {
                return back()->withErrors([
                    'major' => 'Jurusan wajib dipilih untuk siswa SMA atau SMK.',
                ])->withInput();
            }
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
        unset($payload['avatar']);

        if ($request->hasFile('avatar')) {
            $avatarPath = UploadImage::store(
                $request->file('avatar'),
                'pending_avatar',
                'alp_registration_avatars',
                512,
                (float) ($data['avatar_crop_x'] ?? 0.5),
                (float) ($data['avatar_crop_y'] ?? 0.5),
                true
            );
            if ($avatarPath === null) {
                return back()->withErrors([
                    'avatar' => 'Foto profil tidak dapat diproses. Silakan pilih gambar lain.',
                ])->withInput();
            }
            $payload['avatar_path'] = $avatarPath;
        }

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
        $classes = DB::table('classes as c')
            ->join('levels as l', 'l.id', '=', 'c.level_id')
            ->join('academic_years as ay', 'ay.id', '=', 'c.academic_year_id')
            ->where('ay.is_active', 1)
            ->select('c.id', 'c.name', 'l.code as level_code', 'ay.name as year_name')
            ->orderBy('l.id')->orderBy('c.grade_number')->orderBy('c.section')->get();

        return view('admin.alp-registration-requests', [
            'requests' => $requests,
            'types' => self::TYPES,
            'classes' => $classes,
        ]);
    }

    public function approve(Request $request, int $id)
    {
        $registration = DB::table('alp_registration_requests')->where('id', $id)->where('status', 'pending')->first();
        abort_if(! $registration, 404);
        $this->authorizeType($request, $registration->account_type);

        $payload = json_decode((string) $registration->payload, true, 512, JSON_THROW_ON_ERROR);
        $validated = $request->validate([
            'class_id' => $registration->account_type === 'siswa'
                ? ['required', 'integer', 'exists:classes,id']
                : ['nullable', 'integer', 'exists:classes,id'],
        ]);
        if ($registration->account_type === 'siswa') {
            $payload['class_id'] = (int) $validated['class_id'];
        }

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

            if (! empty($payload['avatar_path'])) {
                $source = base_path($payload['avatar_path']);
                $targetName = 'avatar_' . (int) $userId . '_' . Str::random(8) . '.webp';
                $target = storage_path('app/user_avatars/' . $targetName);
                if (is_file($source)) {
                    if (! is_dir(dirname($target))) {
                        mkdir(dirname($target), 0755, true);
                    }
                    if (File::move($source, $target)) {
                        DB::table('users')->where('id', $userId)->update([
                            'avatar_path' => 'storage/app/user_avatars/' . $targetName,
                        ]);
                    }
                }
            }
            if (! empty($payload['signature_data'])) {
                DocSign::storeDataUri($userId, (string) $payload['signature_data']);
            }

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

        $payload = json_decode((string) $registration->payload, true, 512, JSON_THROW_ON_ERROR);
        if (! empty($payload['avatar_path'])) {
            $path = base_path($payload['avatar_path']);
            if (is_file($path)) {
                File::delete($path);
            }
        }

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
