<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\StudentRegistry;
use App\Models\StaffProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class RegisterController extends Controller
{
    /**
     * Show the registration form.
     *
     * @return \Illuminate\View\View
     */
    public function showRegistrationForm()
    {
        $classes = DB::table('classes as c')
            ->join('levels as l', 'l.id', '=', 'c.level_id')
            ->join('academic_years as ay', 'ay.id', '=', 'c.academic_year_id')
            ->where('ay.is_active', 1)
            ->select('c.id', 'c.name', 'l.code as level_code', 'ay.name as year_name')
            ->orderBy('l.id')
            ->orderBy('c.grade_number')
            ->orderBy('c.section')
            ->get();

        return view('auth.register', compact('classes'));
    }

    /**
     * Handle the registration request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function register(Request $request)
    {
        // Validate common fields
        $validator = Validator::make($request->all(), [
            'full_name' => 'required|string|min:3|max:150',
            'email' => 'required|email|max:190',
            'password' => 'required|string|min:6|max:100',
            'password_confirm' => 'required|string|min:6|max:100',
            'role' => 'required|in:siswa,guru,ortu',
        ]);

        if ($validator->fails()) {
            return back()
                ->withErrors($validator)
                ->withInput()
                ->with('flash', ['type' => 'danger', 'message' => 'Data registrasi tidak valid.']);
        }

        $role = $request->role;
        $password = $request->password;

        try {
            $userId = DB::transaction(function () use ($request, $role, $password) {
                switch ($role) {
                    case 'siswa':
                        return $this->registerSiswa($request, $password);
                    case 'guru':
                        return $this->registerGuru($request, $password);
                    case 'ortu':
                        return $this->registerOrtu($request, $password);
                    default:
                        throw new \RuntimeException('ROLE_NOT_FOUND');
                }
            });
            return redirect('/login')->with('flash', ['type' => 'success', 'message' => 'Akun berhasil dibuat. Silakan masuk.']);
        } catch (\RuntimeException $e) {
            return back()
                ->withInput()
                ->with('flash', ['type' => 'danger', 'message' => $e->getMessage()]);
        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->with('flash', ['type' => 'danger', 'message' => 'Terjadi kesalahan: ' . $e->getMessage()]);
        }
    }

    /**
     * Register a new student (siswa).
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  string  $password
     * @return int
     */
    protected function registerSiswa(Request $request, string $password)
    {
        $identifier = $request->identifier; // NIS/NISN
        $classId = $request->class_id;

        // Validate NIS/NISN uniqueness
        $existingStudent = DB::table('student_profiles')
            ->where('nis_nisn', $identifier)
            ->whereNotNull('nis_nisn')
            ->first();

        if ($existingStudent) {
            throw new \RuntimeException('NIS/NISN sudah terdaftar di student_profiles. Gunakan nomor induk lain atau hubungi admin.');
        }

        // Check if username already exists
        if (User::where('username', $identifier)->exists()) {
            throw new \RuntimeException('Username (NIS/NISN) sudah digunakan. Gunakan nomor induk lain.');
        }

        // Check student registry for validation
        $registry = StudentRegistry::where('student_number', $identifier)
            ->where('is_claimed', 0)
            ->where('class_id', $classId)
            ->first();

        if (!$registry) {
            // If not in registry, still allow registration but mark as unverified
            // Or throw error - for now, allow with warning
            // Actually, let's check if identifier is unique and proceed
            // We'll allow registration without registry claim for now
        }

        // Create user
        $userId = DB::table('users')->insertGetId([
            'identifier' => $identifier,
            'full_name' => $request->full_name,
            'email' => $request->email,
            'password_hash' => Hash::make($password),
            'role' => 'student',
            'class_id' => $classId,
            'is_active' => 1,
            'must_change_password' => 0,
            'username' => $identifier, // Use NIS/NISN as username
        ]);

        // Create student profile with NIS/NISN
        DB::table('student_profiles')->insertGetId([
            'user_id' => $userId,
            'nis_nisn' => $identifier,
            'phone' => $request->phone ?? null,
        ]);

        // Create person profile (if not exists)
        DB::table('person_profiles')->insertOrIgnore([
            'user_id' => $userId,
            'full_name' => $request->full_name,
        ]);

        return $userId;
    }

    /**
     * Register a new teacher (guru).
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  string  $password
     * @return int
     */
    protected function registerGuru(Request $request, string $password)
    {
        $nip = $request->nip; // NIP from form

        // Validate NIP uniqueness
        $existingNip = DB::table('staff_profiles')
            ->where('nip', $nip)
            ->whereNotNull('nip')
            ->first();

        if ($existingNip) {
            throw new \RuntimeException('NIP sudah terdaftar di staff_profiles. Gunakan NIP lain.');
        }

        // Check if username (NIP) already exists
        if (User::where('username', $nip)->exists()) {
            throw new \RuntimeException('NIP sudah digunakan sebagai username. Gunakan NIP lain.');
        }

        // Create user
        $userId = DB::table('users')->insertGetId([
            'identifier' => $nip,
            'full_name' => $request->full_name,
            'email' => $request->email,
            'password_hash' => Hash::make($password),
            'role' => 'teacher',
            'class_id' => $request->class_id, // optional, for homeroom teacher
            'is_active' => 1,
            'must_change_password' => 0,
            'username' => $nip, // Use NIP as username
        ]);

        // Create staff profile with NIP
        DB::table('staff_profiles')->insertGetId([
            'user_id' => $userId,
            'nip' => $nip,
            'phone' => $request->phone ?? null,
        ]);

        // Create person profile (if not exists)
        DB::table('person_profiles')->insertOrIgnore([
            'user_id' => $userId,
            'full_name' => $request->full_name,
        ]);

        return $userId;
    }

    /**
     * Register a new guardian/parent (ortu).
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  string  $password
     * @return int
     */
    protected function registerOrtu(Request $request, string $password)
    {
        $phone = $request->phone; // Phone number from form

        // Validate phone uniqueness (optional - allow multiple users with same phone?)
        // For now, just ensure phone is provided and format it
        if (!$phone) {
            throw new \RuntimeException('Nomor telepon wajib diisi untuk akun orang tua.');
        }

        // Create user
        $userId = DB::table('users')->insertGetId([
            'identifier' => $phone,
            'full_name' => $request->full_name,
            'email' => $request->email,
            'password_hash' => Hash::make($password),
            'role' => 'parent', // or 'ortu'
            'class_id' => null,
            'is_active' => 1,
            'must_change_password' => 0,
            'username' => $phone, // Use phone as username
        ]);

        // Create person profile (if not exists)
        DB::table('person_profiles')->insertOrIgnore([
            'user_id' => $userId,
            'full_name' => $request->full_name,
        ]);

        // Note: No separate profile table for parents in current schema
        // Phone is stored directly in users table

        return $userId;
    }
}