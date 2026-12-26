<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ResetUserPasswordRequest;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use App\Services\Access\PermissionService;
use App\Support\Audit;
use App\Support\Csv;
use App\Support\ProfessionNumberService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    private const PROFILE_ROLE_MAP = [
        'guru' => 'guru', 'guru_bk' => 'guru_bk', 'kepala_sekolah' => 'kepala_sekolah',
        'wakil_kepala_sekolah' => 'wakil_kepala_sekolah', 'tenaga_kependidikan' => 'tenaga_kependidikan',
        'operator' => 'operator', 'bendahara' => 'bendahara', 'pustakawan' => 'pustakawan',
        'laboran' => 'laboran', 'administrator_sistem' => 'admin_sekolah',
        'siswa' => 'siswa', 'orang_tua' => 'orang_tua',
    ];

    private const LEGACY_ROLE_MAP = [
        'siswa' => 'student', 'orang_tua' => 'parent',
    ];

    private function filtered(Request $request): array
    {
        $q = trim((string) $request->query('q', ''));
        $role = in_array($request->query('role'), ['admin', 'teacher', 'student', 'parent'], true) ? $request->query('role') : 'all';
        $status = in_array($request->query('status'), ['active', 'inactive'], true) ? $request->query('status') : 'all';
        $query = DB::table('users as u')->leftJoin('classes as c', 'c.id', '=', 'u.class_id');
        if ($q !== '') {
            $like = '%'.$q.'%';
            $query->where(function ($w) use ($like) {
                $w->where('u.identifier', 'like', $like)
                    ->orWhere('u.full_name', 'like', $like)
                    ->orWhere('u.email', 'like', $like);
            });
        }
        if ($role !== 'all') {
            $query->where('u.role', $role);
        }
        if ($status === 'active') {
            $query->where('u.is_active', 1);
        }
        if ($status === 'inactive') {
            $query->where('u.is_active', 0);
        }
        return [$query, $q, $role, $status];
    }

    public function index(Request $request)
    {
        [$query, $q, $role, $status] = $this->filtered($request);
        $users = $query->select('u.id', 'u.identifier', 'u.full_name', 'u.email', 'u.role', 'u.is_active', 'c.name as class_name')
            ->orderBy('u.role')->orderBy('u.full_name')->orderBy('u.id')
            ->paginate(50)->withQueryString();
        $permissions = app(PermissionService::class);
        $canImpersonate = $permissions->isSuperAdmin($request->user());
        $superAdminIds = DB::table('user_roles')->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('roles.code', 'super_admin')->pluck('user_roles.user_id')->map(fn ($v) => (int) $v)->all();
        $userIds = $users->getCollection()->pluck('id')->map(fn ($v) => (int) $v)->all();
        $userGroups = empty($userIds)
            ? collect()
            : DB::table('group_user as gu')
                ->join('groups as g', 'g.id', '=', 'gu.group_id')
                ->whereIn('gu.user_id', $userIds)
                ->orderBy('g.nama')
                ->get(['gu.user_id', 'g.id', 'g.nama', 'g.code'])
                ->groupBy('user_id');
        $professions = DB::table('professions')->where('is_active', 1)->orderBy('name')->get();
        $classes = DB::table('classes as c')->join('levels as l', 'l.id', '=', 'c.level_id')
            ->join('academic_years as ay', 'ay.id', '=', 'c.academic_year_id')
            ->where('ay.is_active', 1)
            ->select('c.id', 'c.name', 'l.code as level_code', 'ay.name as year_name')
            ->orderBy('l.id')->orderBy('c.name')->get();
        $accountTypes = DB::table('account_types')->orderBy('id')->get();
        $roleCodes = DB::table('roles')->where('is_active', 1)->orderBy('level', 'desc')->pluck('code')->all();
        return view('admin.users.index', compact(
            'users', 'q', 'role', 'status', 'canImpersonate', 'superAdminIds',
            'professions', 'classes', 'accountTypes', 'roleCodes', 'userGroups'
        ));
    }

    public function export(Request $request)
    {
        [$query] = $this->filtered($request);
        $rows = $query->select('u.identifier', 'u.full_name', 'u.email', 'u.role', 'c.name as class_name', 'u.is_active')
            ->orderBy('u.role')->orderBy('u.full_name')->orderBy('u.id')->get()
            ->map(fn ($r) => [$r->identifier, $r->full_name, $r->email ?? '', $r->role, $r->class_name ?? '', $r->is_active ? 'Aktif' : 'Nonaktif'])
            ->all();
        return Csv::response('pengguna.csv', ['Nomor Induk', 'Nama', 'Email', 'Role', 'Kelas', 'Status'], $rows);
    }

    public function store(Request $request, ProfessionNumberService $numbers)
    {
        // Form lama (tanpa profession_id): tetap kompatibel untuk tes existing.
        if (! $request->filled('profession_id')) {
            return $this->storeLegacy($request);
        }

        $data = $request->validate([
            'profession_id' => ['required', 'integer', 'exists:professions,id'],
            'full_name' => ['required', 'string', 'min:3', 'max:150'],
            'identifier' => ['nullable', 'string', 'min:3', 'max:40'],
            'email' => ['nullable', 'email', 'max:190'],
            'password' => ['required', 'string', 'min:10', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
            'nik' => ['nullable', 'string', 'max:30'],
            'gender' => ['required', 'in:L,P'],
            'birth_place' => ['nullable', 'string', 'max:100'],
            'birth_date' => ['nullable', 'date'],
            'religion' => ['required', 'string', 'max:50'],
            'citizenship' => ['required', 'in:WNI,WNA'],
            'ethnicity' => ['nullable', 'string', 'max:50'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['required', 'string', 'max:255'],
            'rt' => ['nullable', 'string', 'max:10'],
            'rw' => ['nullable', 'string', 'max:10'],
            'kelurahan' => ['nullable', 'string', 'max:100'],
            'kecamatan' => ['nullable', 'string', 'max:100'],
            'kabupaten_kota' => ['nullable', 'string', 'max:100'],
            'provinsi' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'no_kk' => ['nullable', 'string', 'max:20'],
            'kk_kepala' => ['nullable', 'string', 'max:150'],
            'kk_alamat' => ['nullable', 'string', 'max:255'],
            'staff_category' => ['nullable', 'in:pns,pppk,non_asn'],
            'contract_type' => ['nullable', 'in:pppk_penuh,pppk_paruh,honorer,gtt,gty,kontrak_sekolah,magang,relawan,lainnya'],
            'nip' => ['nullable', 'string', 'max:30'],
            'nuptk' => ['nullable', 'string', 'max:30'],
            'tmt' => ['nullable', 'date'],
            'contract_start' => ['nullable', 'date'],
            'contract_end' => ['nullable', 'date'],
            'sk_number' => ['nullable', 'string', 'max:100'],
            'main_subject' => ['nullable', 'string', 'max:100'],
            'class_id' => ['nullable', 'integer', 'exists:classes,id'],
            'nisn' => ['nullable', 'string', 'max:30'],
            'entry_year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'origin_school' => ['nullable', 'string', 'max:150'],
            'guardian_relation' => ['nullable', 'in:ayah,ibu,wali'],
            'guardian_occupation' => ['nullable', 'string', 'max:100'],
            'guardian_student_id' => ['nullable', 'integer', 'exists:users,id'],
            'role_codes' => ['array'],
            'role_codes.*' => ['string', 'exists:roles,code'],
        ]);

        $p = DB::table('professions')->where('id', (int) $data['profession_id'])->first();
        $kind = $p->form_kind ?? 'pegawai';

        // Validasi KK wajib untuk siswa & orang tua
        $noKk = trim((string) ($data['no_kk'] ?? ''));
        if (in_array($kind, ['siswa', 'orang_tua'], true) && ! preg_match('/^[0-9]{16}$/', $noKk)) {
            return back()->withErrors(['no_kk' => 'No. KK wajib 16 digit angka untuk Siswa dan Orang Tua.'])->withInput();
        }
        if ($noKk !== '' && ! preg_match('/^[0-9]{16}$/', $noKk)) {
            return back()->withErrors(['no_kk' => 'No. KK harus 16 digit angka.'])->withInput();
        }

        // Validasi kategori & jenis kontrak pegawai (pilihan manual, bukan otomatis)
        if ($kind === 'pegawai' && ! empty($data['staff_category'])) {
            $cat = $data['staff_category'];
            $con = $data['contract_type'] ?? null;
            if ($cat === 'pns' && $con) {
                return back()->withErrors(['contract_type' => 'PNS tidak boleh mengisi jenis kontrak.'])->withInput();
            }
            if ($cat === 'pppk' && ! in_array($con, ['pppk_penuh', 'pppk_paruh'], true)) {
                return back()->withErrors(['contract_type' => 'PPPK wajib memilih PPPK Penuh atau PPPK Paruh.'])->withInput();
            }
            if ($cat === 'non_asn' && ! in_array($con, ['honorer', 'gtt', 'gty', 'kontrak_sekolah', 'magang', 'relawan', 'lainnya'], true)) {
                return back()->withErrors(['contract_type' => 'Non-ASN wajib memilih jenis kontrak.'])->withInput();
            }
        }
        if ($kind === 'siswa' && empty($data['class_id'])) {
            return back()->withErrors(['class_id' => 'Kelas wajib dipilih untuk siswa.'])->withInput();
        }

        $email = ! empty($data['email']) ? mb_strtolower($data['email']) : null;
        if ($email && DB::table('users')->whereRaw('LOWER(email) = ?', [$email])->exists()) {
            return back()->withErrors(['email' => 'Email tersebut sudah dipakai akun lain.'])->withInput();
        }

        try {
            $id = DB::transaction(function () use ($request, $data, $p, $kind, $noKk, $email, $numbers) {
                $identifier = trim((string) ($data['identifier'] ?? ''));
                if ($identifier === '') {
                    $identifier = $numbers->nextIdentifier((int) $p->id);
                } elseif (DB::table('users')->where('identifier', $identifier)->exists()) {
                    throw new \RuntimeException('IDENTIFIER_USED');
                }

                // Hitung role & validasi hak penugasan SEBELUM insert user
                $defaultCode = self::PROFILE_ROLE_MAP[$p->code] ?? null;
                $extraRoleCodes = array_values(array_unique(array_filter((array) ($data['role_codes'] ?? []))));
                $permissions = app(PermissionService::class);
                $isSuperActor = $permissions->isSuperAdmin($request->user());
                $canManageRoles = $isSuperActor || Gate::forUser($request->user())->allows('system.roles.manage');

                if ($extraRoleCodes !== [] && ! $canManageRoles) {
                    throw new \RuntimeException('ROLE_ASSIGN_FORBIDDEN');
                }

                $roleCodes = array_values(array_unique(array_filter(array_merge(
                    $defaultCode ? [$defaultCode] : [],
                    $extraRoleCodes
                ))));
                $roleRows = $roleCodes !== []
                    ? DB::table('roles')->whereIn('code', $roleCodes)->select('id', 'code', 'is_super')->get()
                    : collect();

                $grantsSuperOrAdminRole = $roleRows->contains(
                    fn ($r) => (int) ($r->is_super ?? 0) === 1 || in_array($r->code, ['super_admin', 'admin_sekolah'], true)
                );
                if ($grantsSuperOrAdminRole && ! $isSuperActor) {
                    throw new \RuntimeException('SUPER_ADMIN_FORBIDDEN');
                }

                $legacyRole = match (true) {
                    $p->code === 'administrator_sistem' || $grantsSuperOrAdminRole => 'admin',
                    $kind === 'siswa' || $p->code === 'siswa' => 'student',
                    $kind === 'orang_tua' || $p->code === 'orang_tua' => 'parent',
                    default => 'teacher',
                };
                $userId = DB::table('users')->insertGetId([
                    'identifier' => $identifier,
                    'full_name' => $data['full_name'],
                    'email' => $email,
                    'password_hash' => Hash::make($data['password']),
                    'role' => $legacyRole,
                    'class_id' => $kind === 'siswa' ? (int) $data['class_id'] : null,
                    'is_active' => $request->boolean('is_active', true) ? 1 : 0,
                    'must_change_password' => 1,
                    'created_by' => $request->user()->id,
                    'created_at' => now(), 'updated_at' => now(),
                ]);

                // Bagian C: data pribadi
                DB::table('person_profiles')->insert([
                    'user_id' => $userId,
                    'nik' => $data['nik'] ?? null,
                    'gender' => $data['gender'],
                    'birth_place' => $data['birth_place'] ?? null,
                    'birth_date' => $data['birth_date'] ?? null,
                    'religion' => $data['religion'],
                    'citizenship' => $data['citizenship'],
                    'ethnicity' => $data['ethnicity'] ?? null,
                    'address' => $data['address'],
                    'rt' => $data['rt'] ?? null,
                    'rw' => $data['rw'] ?? null,
                    'kelurahan' => $data['kelurahan'] ?? null,
                    'kecamatan' => $data['kecamatan'] ?? null,
                    'kabupaten_kota' => $data['kabupaten_kota'] ?? null,
                    'provinsi' => $data['provinsi'] ?? null,
                    'postal_code' => $data['postal_code'] ?? null,
                    'phone' => $data['phone'] ?? null,
                    'created_at' => now(), 'updated_at' => now(),
                ]);

                // Bagian D: KK (ketemu -> taut; tidak ketemu -> keluarga baru)
                if ($noKk !== '') {
                    $family = DB::table('families')->where('no_kk', $noKk)->first();
                    $familyRelation = match ($kind) {
                        'orang_tua' => match ($data['guardian_relation'] ?? '') {
                            'ayah' => 'kepala_keluarga',
                            'ibu' => 'istri',
                            'wali' => 'wali',
                            default => 'kepala_keluarga',
                        },
                        'siswa' => 'anak',
                        default => 'lainnya',
                    };
                    if (! $family) {
                        $familyId = DB::table('families')->insertGetId([
                            'no_kk' => $noKk,
                            'alamat' => ! empty($data['kk_alamat']) ? $data['kk_alamat'] : $data['address'],
                            'created_by' => $request->user()->id,
                            'created_at' => now(), 'updated_at' => now(),
                        ]);
                        DB::table('family_members')->insert([
                            'family_id' => $familyId, 'user_id' => $userId, 'relation' => $familyRelation,
                            'is_active' => 1, 'created_at' => now(), 'updated_at' => now(),
                        ]);
                    } else {
                        $existing = DB::table('family_members')->where('family_id', $family->id)->where('user_id', $userId)->exists();
                        if (! $existing) {
                            DB::table('family_members')->insert([
                                'family_id' => $family->id, 'user_id' => $userId,
                                'relation' => $familyRelation,
                                'is_active' => 1, 'created_at' => now(), 'updated_at' => now(),
                            ]);
                        }
                        // Siswa yang kakak/adiknya ada di KK yang sama otomatis satu keluarga (sudah terpenuhi)
                    }
                }

                // Mapping profesi & account type
                DB::table('user_professions')->insert([
                    'user_id' => $userId, 'profession_id' => (int) $p->id,
                    'is_active' => 1, 'created_at' => now(), 'updated_at' => now(),
                ]);
                $accountTypeId = $p->account_type_id ?: DB::table('account_types')->where('code', $kind === 'siswa' ? 'siswa' : 'pegawai')->value('id');
                if ($accountTypeId) {
                    DB::table('user_account_types')->insert([
                        'user_id' => $userId, 'account_type_id' => (int) $accountTypeId, 'is_primary' => 1,
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }

                // Bagian E: data khusus profesi
                if ($kind === 'pegawai') {
                    DB::table('staff_profiles')->insert([
                        'user_id' => $userId,
                        'nip' => $data['nip'] ?? null, 'nuptk' => $data['nuptk'] ?? null,
                        'staff_category' => $data['staff_category'] ?? null,
                        'contract_type' => $data['contract_type'] ?? null,
                        'tmt' => $data['tmt'] ?? null,
                        'contract_start' => $data['contract_start'] ?? null,
                        'contract_end' => $data['contract_end'] ?? null,
                        'sk_number' => $data['sk_number'] ?? null,
                        'main_subject' => $data['main_subject'] ?? null,
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                } elseif ($kind === 'siswa') {
                    DB::table('student_profiles')->insert([
                        'user_id' => $userId, 'nisn' => $data['nisn'] ?? null,
                        'entry_year' => $data['entry_year'] ?? null, 'status' => 'Aktif',
                        'origin_school' => $data['origin_school'] ?? null,
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                } elseif ($kind === 'orang_tua' && ! empty($data['guardian_student_id'])) {
                    DB::table('student_guardians')->insert([
                        'student_id' => (int) $data['guardian_student_id'],
                        'guardian_user_id' => $userId,
                        'relation' => $data['guardian_relation'] ?? 'wali',
                        'is_primary' => 1,
                        'phone' => $data['phone'] ?? null,
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }

                // Bagian F: simpan role default dari profesi + role tambahan (sudah divalidasi di atas)
                foreach ($roleRows as $roleRow) {
                    DB::table('user_roles')->insert([
                        'user_id' => $userId, 'role_id' => (int) $roleRow->id,
                        'assigned_by' => $request->user()->id, 'assigned_at' => now(),
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }

                Audit::log($request, 'admin.user_created', 'user', $userId, [
                    'identifier' => $identifier, 'profession' => $p->code, 'roles' => $roleCodes, 'has_no_kk' => $noKk !== '',
                ]);
                return $userId;
            });
        } catch (\RuntimeException $e) {
            if (in_array($e->getMessage(), ['SUPER_ADMIN_FORBIDDEN', 'ROLE_ASSIGN_FORBIDDEN'], true)) {
                abort(403, $e->getMessage() === 'SUPER_ADMIN_FORBIDDEN'
                    ? 'Hanya Super Admin yang dapat memberi role Super Admin atau Admin Sekolah.'
                    : 'Hanya Super Admin yang dapat menetapkan role tambahan.');
            }
            $msg = match ($e->getMessage()) {
                'IDENTIFIER_USED' => 'Nomor induk sudah digunakan.',
                default => $e->getMessage(),
            };
            return back()->withErrors(['identifier' => $msg])->withInput();
        } catch (QueryException $e) {
            if ($e->getCode() === '23000') {
                return back()->withErrors(['identifier' => 'Data bentrok dengan akun/keluarga yang sudah ada.'])->withInput();
            }
            throw $e;
        }

        return redirect('/admin/users')->with('flash', ['type' => 'success', 'message' => 'Pengguna berhasil dibuat. Berikan password sementara secara aman kepada pengguna.']);
    }

    // Kompatibilitas dengan form lama / tes existing
    private function storeLegacy(Request $request)
    {
        $data = app(StoreUserRequest::class);
        $validated = $request->validate($data->rules());
        $email = $validated['email'] ? mb_strtolower($validated['email']) : null;
        if ($email && DB::table('users')->whereRaw('LOWER(email) = ?', [$email])->exists()) {
            return redirect('/admin/users')->with('flash', ['type' => 'warning', 'message' => 'Email tersebut sudah dipakai akun lain.']);
        }
        try {
            $id = DB::table('users')->insertGetId([
                'identifier' => $validated['identifier'],
                'full_name' => $validated['full_name'],
                'email' => $email,
                'password_hash' => Hash::make($validated['password']),
                'role' => $validated['role'],
                'created_by' => $request->user()->id,
                'must_change_password' => 1,
            ]);
        } catch (QueryException $e) {
            if ($e->getCode() === '23000') {
                return redirect('/admin/users')->with('flash', ['type' => 'warning', 'message' => 'Nomor induk sudah digunakan.']);
            }
            throw $e;
        }
        Audit::log($request, 'admin.user_created', 'user', $id, ['role' => $validated['role']]);
        return redirect('/admin/users')->with('flash', ['type' => 'success', 'message' => "Akun {$validated['role']} berhasil dibuat. Berikan password sementara secara aman kepada pengguna."]);
    }

    public function show(Request $request, $id)
    {
        $user = DB::table('users as u')
            ->leftJoin('classes as c', 'c.id', '=', 'u.class_id')
            ->leftJoin('levels as l', 'l.id', '=', 'c.level_id')
            ->leftJoin('academic_years as ay', 'ay.id', '=', 'c.academic_year_id')
            ->where('u.id', (int) $id)
            ->select('u.*', 'c.name as class_name', 'l.code as level_code', 'ay.name as year_name')
            ->first();
        if (! $user) {
            if ($request->expectsJson()) return response()->json(['message' => 'Pengguna tidak ditemukan.'], 404);
            return redirect('/admin/users')->with('flash', ['type' => 'danger', 'message' => 'Pengguna tidak ditemukan.']);
        }
        $person = DB::table('person_profiles')->where('user_id', $user->id)->first();
        $studentProfile = DB::table('student_profiles')->where('user_id', $user->id)->first();
        $staffProfile = DB::table('staff_profiles')->where('user_id', $user->id)->first();
        $families = DB::table('family_members as fm')
            ->join('families as f', 'f.id', '=', 'fm.family_id')
            ->where('fm.user_id', $user->id)
            ->select('fm.relation', 'f.no_kk', 'f.alamat', 'f.rt', 'f.rw', 'f.kelurahan', 'f.kecamatan', 'f.kabupaten_kota', 'f.provinsi')
            ->get();
        $roles = DB::table('user_roles as ur')->join('roles as r','r.id','=','ur.role_id')->where('ur.user_id',$user->id)->orderBy('r.name')->get(['r.code','r.name','r.data_scope']);
        $professions = DB::table('user_professions as up')->join('professions as p','p.id','=','up.profession_id')->where('up.user_id',$user->id)->orderBy('p.name')->get(['p.code','p.name','p.form_kind','up.is_active']);
        $groups = DB::table('group_user as gu')->join('groups as g','g.id','=','gu.group_id')->where('gu.user_id',$user->id)->orderBy('g.nama')->get(['g.code','g.nama','g.group_level']);
        $classRoles = DB::table('class_student_roles as csr')->join('classes as c','c.id','=','csr.class_id')->leftJoin('levels as l','l.id','=','c.level_id')->where('csr.student_user_id',$user->id)->select('csr.role_type','csr.status','c.name as class_name','l.code as level_code')->get();
        $registry = DB::table('student_registry')->where('user_id', $user->id)->first();

        if ($request->expectsJson()) {
            return response()->json([
                'user' => $user,
                'person' => $person,
                'student_profile' => $studentProfile,
                'staff_profile' => $staffProfile,
                'families' => $families,
                'roles' => $roles,
                'professions' => $professions,
                'groups' => $groups,
                'class_roles' => $classRoles,
                'registry' => $registry,
            ]);
        }

        return view('admin.users.detail', compact('user','person','studentProfile','staffProfile','families','roles','professions','groups','classRoles','registry'));
    }

    public function edit($id)
    {
        $user = User::find((int) $id);
        if (! $user) {
            return redirect('/admin/users')->with('flash', ['type' => 'danger', 'message' => 'Pengguna tidak ditemukan.']);
        }
        $this->authorize('update', $user);
        $classes = DB::table('classes as c')->join('levels as l', 'l.id', '=', 'c.level_id')
            ->join('academic_years as ay', 'ay.id', '=', 'c.academic_year_id')
            ->where('ay.is_active', 1)->select('c.id', 'c.name', 'l.code as level_code')
            ->orderBy('l.id')->orderBy('c.grade_number')->orderBy('c.section')->get();
        $canManageRoles = Gate::allows('system.roles.manage');
        $roles = $canManageRoles ? DB::table('roles')->orderByDesc('level')->orderBy('name')->get() : collect();
        $professions = $canManageRoles ? DB::table('professions')->where('is_active', 1)->orderBy('name')->get() : collect();
        $groups = $canManageRoles ? DB::table('groups')->orderBy('nama')->get(['id', 'code', 'nama', 'group_level']) : collect();
        $assignedRoleIds = DB::table('user_roles')->where('user_id', $user->id)->pluck('role_id')->map(fn ($v) => (int) $v)->all();
        $assignedProfessionIds = DB::table('user_professions')->where('user_id', $user->id)->pluck('profession_id')->map(fn ($v) => (int) $v)->all();
        $assignedGroupIds = DB::table('group_user')->where('user_id', $user->id)->pluck('group_id')->map(fn ($v) => (int) $v)->all();
        return view('admin.users.edit', compact('user', 'classes', 'canManageRoles', 'roles', 'professions', 'groups', 'assignedRoleIds', 'assignedProfessionIds', 'assignedGroupIds'));
    }

    public function update(UpdateUserRequest $request, $id)
    {
        $id = (int) $id;
        $user = User::find($id);
        if (! $user) {
            return redirect('/admin/users')->with('flash', ['type' => 'danger', 'message' => 'Pengguna tidak ditemukan.']);
        }
        $this->authorize('update', $user);
        $canManageRoles = Gate::allows('system.roles.manage');
        if (! $canManageRoles && ($request->has('roles_present') || $request->has('professions_present') || $request->has('groups_present'))) {
            abort(403, 'Hanya Super Admin yang dapat mengubah role, profesi, atau group.');
        }
        $data = $request->validated();
        $email = $data['email'] ? mb_strtolower($data['email']) : null;
        if ($email && $email !== mb_strtolower((string) $user->email)) {
            $dup = DB::table('users')->whereRaw('LOWER(email) = ?', [$email])->where('id', '<>', $id)->exists();
            if ($dup) {
                return redirect("/admin/users/{$id}/edit")->with('flash', ['type' => 'warning', 'message' => 'Email tersebut sudah dipakai akun lain.']);
            }
        }
        $classId = $user->role === 'student' ? ($data['class_id'] ?? null) : null;
        $classChanged = (int) ($user->class_id ?? 0) !== (int) ($classId ?? 0);
        if ($canManageRoles && ($request->has('roles_present') || $request->has('professions_present') || $request->has('groups_present'))) {
            $roleIds = DB::table('roles')->whereIn('id', (array) $request->input('role_ids', []))->pluck('id')->all();
            $professionIds = DB::table('professions')->where('is_active', 1)->whereIn('id', (array) $request->input('profession_ids', []))->pluck('id')->all();
            $groupIds = DB::table('groups')->whereIn('id', (array) $request->input('group_ids', []))->pluck('id')->all();
            try {
                DB::transaction(function () use ($id, $roleIds, $professionIds, $groupIds, $request) {
                    $superRoleId = DB::table('roles')->where('code', 'super_admin')->value('id');
                    $willHaveSuper = $superRoleId && in_array((int) $superRoleId, array_map('intval', $roleIds), true);
                    $currentlySuper = $superRoleId && DB::table('user_roles')->where('user_id', $id)->where('role_id', $superRoleId)->exists();
                    if ($currentlySuper && ! $willHaveSuper) {
                        $otherSupers = DB::table('user_roles')->where('role_id', $superRoleId)->where('user_id', '<>', $id)->count();
                        if ($otherSupers === 0) {
                            throw new \RuntimeException('LAST_SUPER');
                        }
                    }
                    DB::table('user_roles')->where('user_id', $id)->delete();
                    foreach ($roleIds as $roleId) {
                        DB::table('user_roles')->insert([
                            'user_id' => $id, 'role_id' => $roleId, 'assigned_by' => $request->user()->id,
                            'assigned_at' => now(), 'created_at' => now(), 'updated_at' => now(),
                        ]);
                    }
                    DB::table('user_professions')->where('user_id', $id)->delete();
                    foreach ($professionIds as $professionId) {
                        DB::table('user_professions')->insert([
                            'user_id' => $id, 'profession_id' => $professionId, 'is_active' => 1,
                            'created_at' => now(), 'updated_at' => now(),
                        ]);
                    }
                    DB::table('group_user')->where('user_id', $id)->delete();
                    foreach ($groupIds as $groupId) {
                        DB::table('group_user')->insert([
                            'user_id' => $id, 'group_id' => $groupId,
                            'created_at' => now(), 'updated_at' => now(),
                        ]);
                    }
                    Audit::log($request, 'admin.user_access_updated', 'user', $id, ['roles' => count($roleIds), 'professions' => count($professionIds), 'groups' => count($groupIds)]);
                });
            } catch (\RuntimeException $e) {
                if ($e->getMessage() === 'LAST_SUPER') {
                    return redirect("/admin/users/{$id}/edit")->with('flash', ['type' => 'warning', 'message' => 'Super Admin terakhir tidak dapat dicabut. Tambahkan Super Admin lain terlebih dahulu.']);
                }
                throw $e;
            }
        }
        try {
            DB::table('users')->where('id', $id)->update([
                'full_name' => $data['full_name'], 'email' => $email, 'class_id' => $classId,
            ]);
        } catch (QueryException $e) {
            if ($e->getCode() === '23000') {
                return redirect("/admin/users/{$id}/edit")->with('flash', ['type' => 'warning', 'message' => 'Email tersebut sudah dipakai akun lain.']);
            }
            throw $e;
        }
        if ($classChanged) {
            DB::table('sessions')->where('user_id', $id)->delete();
        }
        Audit::log($request, 'admin.user_updated', 'user', $id, ['classChanged' => $classChanged]);
        return redirect('/admin/users')->with('flash', ['type' => 'success', 'message' => $classChanged ? 'Data pengguna diperbarui. Sesi lama dihentikan karena kelas berubah.' : 'Data pengguna berhasil diperbarui.']);
    }

    public function toggle(Request $request, $id)
    {
        $id = (int) $id;
        if ($id === $request->user()->id) {
            return redirect('/admin/users')->with('flash', ['type' => 'warning', 'message' => 'Akun sendiri tidak dapat dinonaktifkan dari menu ini.']);
        }
        $user = User::find($id);
        if (! $user) {
            return redirect('/admin/users')->with('flash', ['type' => 'danger', 'message' => 'Pengguna tidak ditemukan.']);
        }
        $this->authorize('toggle', $user);
        $next = $user->is_active ? 0 : 1;
        DB::table('users')->where('id', $id)->update(['is_active' => $next]);
        if (! $next) {
            DB::table('sessions')->where('user_id', $id)->delete();
        }
        Audit::log($request, 'admin.user_status_changed', 'user', $id, ['is_active' => $next]);
        return redirect('/admin/users')->with('flash', ['type' => 'success', 'message' => $next ? 'Pengguna diaktifkan kembali.' : 'Pengguna dinonaktifkan dan semua sesinya dihentikan.']);
    }

    public function resetPassword(ResetUserPasswordRequest $request, $id)
    {
        $id = (int) $id;
        $target = User::find($id);
        if (! $target) {
            return redirect('/admin/users')->with('flash', ['type' => 'danger', 'message' => 'Pengguna tidak ditemukan.']);
        }
        if ($target->id === $request->user()->id) {
            return redirect('/admin/users')->with('flash', ['type' => 'warning', 'message' => 'Untuk akun sendiri gunakan menu Ubah Password, bukan reset dari panel admin.']);
        }
        $this->authorize('resetPassword', $target);
        $data = $request->validated();
        if ($data['password'] !== $data['password_confirm']) {
            return redirect('/admin/users')->with('flash', ['type' => 'danger', 'message' => 'Password sementara minimal 10 karakter dan kedua kolom harus sama.']);
        }
        $updated = DB::table('users')->where('id', $id)->update([
            'password_hash' => Hash::make($data['password']), 'must_change_password' => 1,
        ]);
        if (! $updated) {
            return redirect('/admin/users')->with('flash', ['type' => 'danger', 'message' => 'Pengguna tidak ditemukan.']);
        }
        DB::table('sessions')->where('user_id', $id)->delete();
        Audit::log($request, 'admin.password_reset', 'user', $id, ['sessions_revoked' => true]);
        return redirect('/admin/users')->with('flash', ['type' => 'success', 'message' => 'Password sementara berhasil diperbarui. Sampaikan melalui kanal aman; pengguna wajib mengganti password saat login pertama.']);
    }
}
