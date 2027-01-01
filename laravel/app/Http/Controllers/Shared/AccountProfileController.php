<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use App\Support\DocSign;
use App\Support\UploadImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class AccountProfileController extends Controller
{
    public function details(Request $request)
    {
        $user = $request->user();
        $person = DB::table('person_profiles')->where('user_id', $user->id)->first();
        $class = $user->class_id
            ? DB::table('classes as c')
                ->leftJoin('levels as l', 'l.id', '=', 'c.level_id')
                ->leftJoin('academic_years as ay', 'ay.id', '=', 'c.academic_year_id')
                ->where('c.id', $user->class_id)
                ->first(['c.name', 'l.code as level_code', 'ay.name as year_name'])
            : null;
        $staff = DB::table('staff_profiles')->where('user_id', $user->id)->first();
        $student = DB::table('student_profiles')->where('user_id', $user->id)->first();
        $families = DB::table('family_members as fm')
            ->join('families as f', 'f.id', '=', 'fm.family_id')
            ->where('fm.user_id', $user->id)
            ->orderBy('f.id')
            ->get([
                'fm.relation',
                'fm.is_active',
                'f.no_kk',
                'f.alamat',
                'f.rt',
                'f.rw',
                'f.kelurahan',
                'f.kecamatan',
                'f.kabupaten_kota',
                'f.provinsi',
                'f.postal_code',
            ]);
        $roles = DB::table('user_roles as ur')
            ->join('roles as r', 'r.id', '=', 'ur.role_id')
            ->where('ur.user_id', $user->id)
            ->orderBy('r.name')
            ->get(['r.name', 'r.code', 'r.data_scope', 'ur.expires_at']);
        $professions = DB::table('user_professions as up')
            ->join('professions as p', 'p.id', '=', 'up.profession_id')
            ->where('up.user_id', $user->id)
            ->orderBy('p.name')
            ->get(['p.name', 'p.code', 'up.is_active', 'up.started_at', 'up.ended_at']);
        $accountTypes = DB::table('user_account_types as uat')
            ->join('account_types as at', 'at.id', '=', 'uat.account_type_id')
            ->where('uat.user_id', $user->id)
            ->orderByDesc('uat.is_primary')
            ->orderBy('at.name')
            ->get(['at.name', 'at.code', 'uat.is_primary']);
        $groups = DB::table('group_user as gu')
            ->join('groups as g', 'g.id', '=', 'gu.group_id')
            ->where('gu.user_id', $user->id)
            ->orderBy('g.nama')
            ->get(['g.nama', 'g.code', 'g.group_level']);
        $classRoles = DB::table('class_student_roles as csr')
            ->join('classes as c', 'c.id', '=', 'csr.class_id')
            ->leftJoin('levels as l', 'l.id', '=', 'c.level_id')
            ->where('csr.student_user_id', $user->id)
            ->orderBy('c.name')
            ->get(['csr.role_type', 'csr.status', 'c.name as class_name', 'l.code as level_code']);
        $isStudent = $user->role === 'student' || $professions->contains(
            fn ($profession) => $profession->code === 'siswa'
        );
        $isTeacher = $user->role === 'teacher' || $professions->contains(
            fn ($profession) => $profession->code === 'guru'
        );
        $registry = $isStudent
            ? DB::table('student_registry as sr')
                ->leftJoin('classes as c', 'c.id', '=', 'sr.class_id')
                ->leftJoin('levels as l', 'l.id', '=', 'c.level_id')
                ->where('sr.claimed_user_id', $user->id)
                ->first(['sr.student_number', 'sr.full_name', 'sr.email', 'sr.is_claimed', 'sr.created_at', 'c.name as class_name', 'l.code as level_code'])
            : null;

        $field = static fn (string $label, $value): array => [
            'label' => $label,
            'value' => filled($value) ? (string) $value : '-',
        ];
        $systemRoles = [
            'admin' => 'Admin',
            'teacher' => 'Guru',
            'student' => 'Siswa',
            'parent' => 'Orang Tua',
        ];
        $classLabel = $class
            ? collect([$class->level_code, $class->name, $class->year_name])->filter()->implode(' - ')
            : 'Belum ditentukan';

        $sections = [
            [
                'title' => 'Data akun',
                'fields' => [
                    $field('ID akun', $user->id),
                    $field('Nomor induk', $user->identifier),
                    $field('Nama lengkap', $user->full_name),
                    $field('Username', $user->username),
                    $field('Email', $user->email),
                    $field('Telepon akun', $user->phone),
                    $field('Role sistem', $systemRoles[$user->role] ?? $user->role),
                    $field('ID kelas', $user->class_id),
                    $field('Kelas', $classLabel),
                    $field('Status akun', $user->is_active ? 'Aktif' : 'Nonaktif'),
                    $field('Wajib mengganti kata sandi', $user->must_change_password ? 'Ya' : 'Tidak'),
                    $field('Login terakhir', $user->last_login_at),
                    $field('Akun dibuat', $user->created_at),
                    $field('Terakhir diperbarui', $user->updated_at),
                    $field('Foto profil', $user->avatar_path ? 'Sudah diunggah' : 'Belum diunggah'),
                    $field('Tanda tangan', DocSign::signatureFile((int) $user->id) ? 'Sudah diatur' : 'Belum diatur'),
                ],
            ],
            [
                'title' => 'Data pribadi',
                'fields' => [
                    $field('NIK', $person->nik ?? null),
                    $field('Jenis kelamin', match ($person->gender ?? null) {
                        'L' => 'Laki-laki',
                        'P' => 'Perempuan',
                        default => null,
                    }),
                    $field('Tempat lahir', $person->birth_place ?? null),
                    $field('Tanggal lahir', $person->birth_date ?? null),
                    $field('Agama', $person->religion ?? null),
                    $field('Kewarganegaraan', $person->citizenship ?? null),
                    $field('Suku', $person->ethnicity ?? null),
                    $field('Alamat', $person->address ?? null),
                    $field('RT', $person->rt ?? null),
                    $field('RW', $person->rw ?? null),
                    $field('Kelurahan/Desa', $person->kelurahan ?? null),
                    $field('Kecamatan', $person->kecamatan ?? null),
                    $field('Kabupaten/Kota', $person->kabupaten_kota ?? null),
                    $field('Provinsi', $person->provinsi ?? null),
                    $field('Kode pos', $person->postal_code ?? null),
                    $field('Telepon profil pribadi', $person->phone ?? null),
                    $field('Catatan profil pribadi', $person->notes ?? null),
                ],
            ],
        ];

        if ($staff || $isTeacher) {
            $sections[] = [
                'title' => 'Data guru/pegawai',
                'fields' => [
                    $field('NIP', $staff->nip ?? null),
                    $field('NUPTK', $staff->nuptk ?? null),
                    $field('Status kepegawaian', $staff->staff_category ?? null),
                    $field('Jenis kontrak', $staff->contract_type ?? null),
                    $field('TMT', $staff->tmt ?? null),
                    $field('Mulai kontrak', $staff->contract_start ?? null),
                    $field('Akhir kontrak', $staff->contract_end ?? null),
                    $field('Nomor SK', $staff->sk_number ?? null),
                    $field('Mata pelajaran utama', $staff->main_subject ?? null),
                    $field('Catatan data guru/pegawai', $staff->notes ?? null),
                ],
            ];
        }

        if ($student || $isStudent) {
            $sections[] = [
                'title' => 'Data siswa',
                'fields' => [
                    $field('NISN', $student->nisn ?? null),
                    $field('NIS/NISN alternatif', $student->nis_nisn ?? null),
                    $field('Tahun masuk', $student->entry_year ?? null),
                    $field('Status siswa', $student->status ?? null),
                    $field('Asal sekolah', $student->origin_school ?? null),
                    $field('Catatan data siswa', $student->notes ?? null),
                ],
            ];
        }

        $familyFields = [];
        foreach ($families as $index => $family) {
            $address = collect([
                $family->alamat,
                $family->rt ? 'RT ' . $family->rt : null,
                $family->rw ? 'RW ' . $family->rw : null,
                $family->kelurahan,
                $family->kecamatan,
                $family->kabupaten_kota,
                $family->provinsi,
                $family->postal_code,
            ])->filter()->implode(', ');
            $familyFields[] = $field(
                'Kartu keluarga ' . ($index + 1),
                collect([
                    'No. KK: ' . ($family->no_kk ?: '-'),
                    'Hubungan: ' . ($family->relation ?: '-'),
                    'Status: ' . ($family->is_active ? 'Aktif' : 'Nonaktif'),
                    $address ? 'Alamat: ' . $address : null,
                ])->filter()->implode(' | ')
            );
        }
        if ($familyFields !== []) {
            $sections[] = ['title' => 'Keluarga / kartu keluarga', 'fields' => $familyFields];
        } else {
            $sections[] = [
                'title' => 'Keluarga / kartu keluarga',
                'fields' => [$field('Data keluarga', 'Belum ada data kartu keluarga')],
            ];
        }

        $sections[] = [
            'title' => 'Profesi dan akses',
            'fields' => [
                $field('Profesi', $professions->map(fn ($profession) => implode(' ', array_filter([
                    $profession->name . ' (' . $profession->code . ')',
                    $profession->is_active ? '[Aktif]' : '[Nonaktif]',
                    $profession->started_at ? 'mulai ' . $profession->started_at : null,
                    $profession->ended_at ? 'selesai ' . $profession->ended_at : null,
                ])))->implode('; ')),
                $field('Role tambahan', $roles->map(fn ($role) => implode(' ', array_filter([
                    $role->name . ' (' . $role->code . ')',
                    $role->data_scope ? 'cakupan ' . $role->data_scope : null,
                    $role->expires_at ? 'berlaku sampai ' . $role->expires_at : null,
                ])))->implode('; ')),
                $field('Jenis akun', $accountTypes->map(fn ($type) => $type->name . ' (' . $type->code . ')' . ($type->is_primary ? ' [Utama]' : ''))->implode('; ')),
                $field('Kelompok', $groups->map(fn ($group) => $group->nama . ($group->code ? ' (' . $group->code . ')' : '') . ($group->group_level ? ' - ' . $group->group_level : ''))->implode('; ')),
                $field('Peran kelas', $classRoles->map(fn ($classRole) => $classRole->role_type . ' - ' . trim(($classRole->level_code ? $classRole->level_code . ' ' : '') . $classRole->class_name) . ' (' . $classRole->status . ')')->implode('; ')),
            ],
        ];

        if ($isStudent) {
            $sections[] = [
                'title' => 'Daftar induk siswa',
                'fields' => [
                    $field('Nomor registrasi', $registry->student_number ?? null),
                    $field('Nama pada registrasi', $registry->full_name ?? null),
                    $field('Email registrasi', $registry->email ?? null),
                    $field('Kelas registrasi', $registry ? trim(($registry->level_code ? $registry->level_code . ' ' : '') . ($registry->class_name ?? '')) : null),
                    $field('Status klaim', $registry ? ($registry->is_claimed ? 'Sudah diklaim' : 'Belum diklaim') : null),
                    $field('Registrasi dibuat', $registry->created_at ?? null),
                ],
            ];
        }

        return response()->json(['sections' => $sections]);
    }

    /** Pilih level sekolah yang ingin dilihat user (guru/staf/siswa), disimpan di sesi. */
    public function setViewLevel(Request $request)
    {
        $validated = $request->validate([
            'view_level' => ['required', 'in:PAUD,TK,SD,SMP,SMA,SMK'],
        ]);
        $request->session()->put('view_level', $validated['view_level']);
        return back()->with('success', 'Level tampilan diubah ke ' . $validated['view_level'] . '.');
    }

    public function avatar(Request $request)
    {
        $user = $request->user();
        $filename = basename((string) $user->avatar_path);
        $pattern = '/^avatar_' . (int) $user->id . '_[A-Za-z0-9]{8}\.webp$/';

        if (! preg_match($pattern, $filename)) {
            abort(404);
        }

        $path = storage_path('app/user_avatars/' . $filename);
        if (! is_file($path)) {
            abort(404);
        }

        return response()->file($path, [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    public function signature(Request $request)
    {
        $path = DocSign::signatureFile((int) $request->user()->id);
        abort_if(! $path, 404);

        return response()->file($path, [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $validator = Validator::make($request->all(), [
            'identifier' => ['nullable', 'string', 'max:100', 'unique:users,identifier,' . $user->id],
            'full_name' => ['required', 'string', 'min:3', 'max:150'],
            'username' => ['required', 'string', 'min:3', 'max:100', 'unique:users,username,' . $user->id],
            'email' => ['nullable', 'email', 'max:190', 'unique:users,email,' . $user->id],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'nik' => ['nullable', 'string', 'max:30'],
            'gender' => ['nullable', 'in:L,P'],
            'birth_place' => ['nullable', 'string', 'max:100'],
            'birth_date' => ['nullable', 'date', 'before_or_equal:today'],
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
            'person_phone' => ['nullable', 'string', 'max:30'],
            'person_notes' => ['nullable', 'string', 'max:255'],
            'nip' => ['nullable', 'string', 'max:30'],
            'nuptk' => ['nullable', 'string', 'max:30'],
            'staff_category' => ['nullable', 'in:pns,pppk,non_asn'],
            'contract_type' => ['nullable', 'in:pppk_penuh,pppk_paruh,honorer,gtt,gty,kontrak_sekolah,magang,relawan,lainnya'],
            'tmt' => ['nullable', 'date'],
            'contract_start' => ['nullable', 'date'],
            'contract_end' => ['nullable', 'date'],
            'sk_number' => ['nullable', 'string', 'max:100'],
            'main_subject' => ['nullable', 'string', 'max:100'],
            'staff_notes' => ['nullable', 'string', 'max:255'],
            'nisn' => ['nullable', 'string', 'max:30'],
            'nis_nisn' => ['nullable', 'string', 'max:30'],
            'entry_year' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'student_status' => ['nullable', 'string', 'max:30'],
            'origin_school' => ['nullable', 'string', 'max:150'],
            'student_notes' => ['nullable', 'string', 'max:255'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp,bmp', 'max:5120'],
            'signature_data' => ['nullable', 'string', 'regex:/^data:image\\/webp;base64,[A-Za-z0-9+\\/=]+$/', 'max:500000'],
            'signature_delete' => ['nullable', 'boolean'],
        ], [], [
            'full_name' => 'nama lengkap',
            'username' => 'username',
            'email' => 'email',
            'phone' => 'telepon',
            'address' => 'alamat',
            'nik' => 'NIK',
            'gender' => 'jenis kelamin',
            'birth_place' => 'tempat lahir',
            'birth_date' => 'tanggal lahir',
            'religion' => 'agama',
            'citizenship' => 'kewarganegaraan',
            'ethnicity' => 'suku',
            'rt' => 'RT',
            'rw' => 'RW',
            'kelurahan' => 'kelurahan/desa',
            'kecamatan' => 'kecamatan',
            'kabupaten_kota' => 'kabupaten/kota',
            'provinsi' => 'provinsi',
            'postal_code' => 'kode pos',
            'identifier' => 'nomor induk',
            'person_phone' => 'telepon profil pribadi',
            'person_notes' => 'catatan profil pribadi',
            'nip' => 'NIP',
            'nuptk' => 'NUPTK',
            'staff_category' => 'status kepegawaian',
            'contract_type' => 'jenis kontrak',
            'tmt' => 'TMT',
            'contract_start' => 'mulai kontrak',
            'contract_end' => 'akhir kontrak',
            'sk_number' => 'nomor SK',
            'main_subject' => 'mata pelajaran utama',
            'staff_notes' => 'catatan data guru/pegawai',
            'nisn' => 'NISN',
            'nis_nisn' => 'NIS/NISN alternatif',
            'entry_year' => 'tahun masuk',
            'student_status' => 'status siswa',
            'origin_school' => 'asal sekolah',
            'student_notes' => 'catatan data siswa',
            'avatar' => 'foto profil',
            'signature_data' => 'tanda tangan',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator, 'profile')->withInput();
        }

        $data = $validator->validated();
        $email = filled($data['email'] ?? null) ? mb_strtolower(trim($data['email'])) : null;
        $username = trim($data['username']);
        $phone = filled($data['phone'] ?? null) ? trim($data['phone']) : null;
        $nullableString = static fn (string $key): ?string => filled($data[$key] ?? null)
            ? trim((string) $data[$key])
            : null;
        $personData = [
            'nik' => $nullableString('nik'),
            'gender' => $data['gender'] ?? null,
            'birth_place' => $nullableString('birth_place'),
            'birth_date' => $data['birth_date'] ?? null,
            'religion' => $nullableString('religion'),
            'citizenship' => $data['citizenship'] ?? 'WNI',
            'ethnicity' => $nullableString('ethnicity'),
            'address' => $nullableString('address'),
            'rt' => $nullableString('rt'),
            'rw' => $nullableString('rw'),
            'kelurahan' => $nullableString('kelurahan'),
            'kecamatan' => $nullableString('kecamatan'),
            'kabupaten_kota' => $nullableString('kabupaten_kota'),
            'provinsi' => $nullableString('provinsi'),
            'postal_code' => $nullableString('postal_code'),
            'phone' => $nullableString('person_phone') ?? $phone,
            'notes' => $nullableString('person_notes'),
        ];

        foreach (['email' => $email, 'username' => mb_strtolower($username)] as $field => $value) {
            if ($value !== null && DB::table('users')
                ->whereRaw('LOWER(' . $field . ') = ?', [$value])
                ->where('id', '<>', $user->id)
                ->exists()) {
                return back()->withErrors([
                    $field => 'Email atau username tersebut sudah digunakan akun lain.',
                ], 'profile')->withInput();
            }
        }

        $oldAvatarPath = $user->avatar_path;
        $newAvatarPath = null;
        if ($request->hasFile('avatar')) {
            $newAvatarPath = UploadImage::store(
                $request->file('avatar'),
                'avatar_' . (int) $user->id,
                'user_avatars',
                512
            );
            if ($newAvatarPath === null) {
                return back()->withErrors([
                    'avatar' => 'Foto tidak dapat diproses. Silakan pilih gambar lain.',
                ], 'profile')->withInput();
            }
        }

        if ($request->boolean('signature_delete')) {
            DocSign::delete((int) $user->id);
        } elseif (filled($data['signature_data'] ?? null)) {
            if (! DocSign::storeDataUri((int) $user->id, (string) $data['signature_data'])) {
                return back()->withErrors([
                    'signature_data' => 'Tanda tangan tidak dapat diproses. Silakan buat ulang.',
                ], 'profile')->withInput();
            }
        }

        $now = now();
        $updates = [
            'full_name' => trim($data['full_name']),
            'username' => $username,
            'email' => $email,
            'phone' => $phone,
            'updated_at' => $now,
        ];
        if (filled($data['identifier'] ?? null)) {
            $updates['identifier'] = trim($data['identifier']);
        }

        $staffData = [
            'nip' => $nullableString('nip'),
            'nuptk' => $nullableString('nuptk'),
            'staff_category' => $data['staff_category'] ?? null,
            'contract_type' => $data['contract_type'] ?? null,
            'tmt' => $data['tmt'] ?? null,
            'contract_start' => $data['contract_start'] ?? null,
            'contract_end' => $data['contract_end'] ?? null,
            'sk_number' => $nullableString('sk_number'),
            'main_subject' => $nullableString('main_subject'),
            'notes' => $nullableString('staff_notes'),
        ];
        $studentData = [
            'nisn' => $nullableString('nisn'),
            'nis_nisn' => $nullableString('nis_nisn'),
            'entry_year' => $data['entry_year'] ?? null,
            'status' => $nullableString('student_status'),
            'origin_school' => $nullableString('origin_school'),
            'notes' => $nullableString('student_notes'),
        ];
        if ($newAvatarPath !== null) {
            $updates['avatar_path'] = $newAvatarPath;
        }

        DB::transaction(function () use ($user, $updates, $personData, $staffData, $studentData, $now) {
            DB::table('users')->where('id', $user->id)->update($updates);

            $personProfile = DB::table('person_profiles')->where('user_id', $user->id)->exists();
            $profileData = $personData + ['updated_at' => $now];
            if ($personProfile) {
                DB::table('person_profiles')->where('user_id', $user->id)->update($profileData);
            } else {
                DB::table('person_profiles')->insert($profileData + [
                    'user_id' => $user->id,
                    'created_at' => $now,
                ]);
            }

            // Data guru/pegawai & siswa: simpan bila sesuai role atau ada field yang diisi
            $targets = [];
            if ($user->role === 'teacher' || array_filter($staffData)) {
                $targets['staff_profiles'] = $staffData;
            }
            if ($user->role === 'student' || array_filter($studentData)) {
                $targets['student_profiles'] = $studentData;
            }
            foreach ($targets as $table => $payload) {
                $row = $payload + ['updated_at' => $now];
                if (DB::table($table)->where('user_id', $user->id)->exists()) {
                    DB::table($table)->where('user_id', $user->id)->update($row);
                } else {
                    DB::table($table)->insert($row + ['user_id' => $user->id, 'created_at' => $now]);
                }
            }
        });

        if ($newAvatarPath !== null && $oldAvatarPath) {
            $oldFilename = basename($oldAvatarPath);
            $oldPattern = '/^avatar_' . (int) $user->id . '_[A-Za-z0-9]{8}\.webp$/';
            $oldPath = storage_path('app/user_avatars/' . $oldFilename);
            if (preg_match($oldPattern, $oldFilename) && is_file($oldPath) && ! File::delete($oldPath)) {
                Log::warning('Unable to remove previous user avatar.', [
                    'user_id' => $user->id,
                    'filename' => $oldFilename,
                ]);
            }
        }

        Audit::log($request, 'account.profile_updated', 'user', $user->id, [
            'fields' => array_values(array_filter([
                'full_name',
                'username',
                'email',
                'phone',
                'nik',
                'gender',
                'birth_place',
                'birth_date',
                'religion',
                'citizenship',
                'ethnicity',
                'address',
                'rt',
                'rw',
                'kelurahan',
                'kecamatan',
                'kabupaten_kota',
                'provinsi',
                'postal_code',
                $newAvatarPath !== null ? 'avatar' : null,
                $request->boolean('signature_delete') || filled($data['signature_data'] ?? null) ? 'signature' : null,
            ])),
        ]);

        return back()->with('success', 'Profil berhasil diperbarui.');
    }
}
