<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;

use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class AuthController extends Controller
{
    private function normalizeName(string $value): string
    {
        return mb_strtolower(preg_replace('/\s+/u', ' ', trim($value)));
    }

    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'identifier' => ['required', 'string', 'max:40'],
            'password' => ['required', 'string'],
        ]);

        $user = \App\Models\User::where('identifier', $credentials['identifier'])->where('is_active', 1)->first();
        if (! $user || ! \App\Support\LegacyPassword::check($credentials['password'], $user->password_hash)) {
            Audit::log($request, 'auth.login_failed', 'user', $user?->id, ['identifier' => $credentials['identifier']]);
            return back()
                ->withErrors(['identifier' => 'Nomor induk atau password salah, atau akun tidak aktif.'])
                ->onlyInput('identifier');
        }

        Auth::login($user);
        $request->session()->regenerate();
        $user->last_login_at = now();
        $user->saveQuietly();
        Audit::log($request, 'auth.login', 'user', $user->id, ['role' => $user->role]);

        if ($user->must_change_password) {
            return redirect('/account/change-password');
        }
        return redirect('/');
    }

    public function logout(Request $request)
    {
        $userId = $request->user()?->id;
        if ($userId) {
            Audit::log($request, 'auth.logout', 'user', $userId);
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/login');
    }

    public function showRegister()
    {
        $classes = DB::table('classes as c')->join('levels as l', 'l.id', '=', 'c.level_id')
            ->join('academic_years as ay', 'ay.id', '=', 'c.academic_year_id')
            ->where('ay.is_active', 1)->select('c.id', 'c.name', 'l.code as level_code', 'ay.name as year_name')
            ->orderBy('l.id')->orderBy('c.grade_number')->orderBy('c.section')->get();
        return view('auth.register', compact('classes'));
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'identifier' => ['required', 'string', 'min:3', 'max:40'],
            'full_name' => ['required', 'string', 'min:3', 'max:150'],
            'class_id' => ['required', 'integer', 'min:1'],
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required', 'string', 'min:10', 'max:100'],
            'password_confirm' => ['required', 'string', 'min:10', 'max:100'],
        ]);
        if ($data['password'] !== $data['password_confirm']) {
            return redirect('/register')->with('flash', ['type' => 'danger', 'message' => 'Data belum valid. Password minimal 10 karakter dan kedua password harus sama.']);
        }
        try {
            $userId = DB::transaction(function () use ($request, $data) {
                $registry = DB::table('student_registry')->where('student_number', $data['identifier'])->lockForUpdate()->first();
                $matched = $registry && ! $registry->is_claimed
                    && $this->normalizeName((string) $registry->full_name) === $this->normalizeName($data['full_name'])
                    && (int) $registry->class_id === (int) $data['class_id']
                    && mb_strtolower((string) $registry->email) === mb_strtolower($data['email']);
                if (! $matched) {
                    throw new \RuntimeException('NO_MATCH');
                }
                if (DB::table('users')->whereRaw('LOWER(email) = ?', [mb_strtolower($data['email'])])->exists()) {
                    throw new \RuntimeException('EMAIL_USED');
                }
                $id = DB::table('users')->insertGetId([
                    'identifier' => $registry->student_number, 'full_name' => $registry->full_name,
                    'email' => $data['email'], 'password_hash' => Hash::make($data['password']),
                    'role' => 'student', 'class_id' => $registry->class_id, 'is_active' => 1, 'must_change_password' => 0,
                ]);
                DB::table('student_registry')->where('id', $registry->id)->update(['is_claimed' => 1, 'claimed_user_id' => $id]);
                Audit::log($request, 'student.self_registered', 'user', $id, ['classId' => (int) $registry->class_id]);
                return $id;
            });
        } catch (\RuntimeException $e) {
            if ($e->getMessage() === 'EMAIL_USED') {
                return redirect('/register')->with('flash', ['type' => 'danger', 'message' => 'Email tersebut sudah dipakai akun lain. Gunakan email lain atau hubungi admin sekolah.']);
            }
            return redirect('/register')->with('flash', ['type' => 'danger', 'message' => 'Data tidak cocok dengan daftar siswa yang didaftarkan sekolah. Hubungi admin sekolah.']);
        } catch (\Illuminate\Database\QueryException $e) {
            if ($e->getCode() === '23000') {
                return redirect('/register')->with('flash', ['type' => 'danger', 'message' => 'Nomor induk sudah digunakan atau aktivasi tidak dapat diproses.']);
            }
            throw $e;
        }
        // Peran siswa diberikan otomatis saat aktivasi mandiri; tidak menunggu admin.
        app(\App\Services\PermissionService::class)->syncLegacyRole((int) $userId);
        return redirect('/login')->with('flash', ['type' => 'success', 'message' => 'Akun berhasil dibuat. Silakan masuk menggunakan nomor induk dan password.']);
    }

    public function showForgot()
    {
        $classes = DB::table('classes as c')->join('levels as l', 'l.id', '=', 'c.level_id')
            ->join('academic_years as ay', 'ay.id', '=', 'c.academic_year_id')
            ->where('ay.is_active', 1)->select('c.id', 'c.name', 'l.code as level_code')
            ->orderBy('l.id')->orderBy('c.grade_number')->orderBy('c.section')->get();
        return view('auth.forgot', compact('classes'));
    }

    public function forgot(Request $request)
    {
        $data = $request->validate([
            'identifier' => ['required', 'string', 'max:40'],
            'full_name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190'],
            'class_id' => ['nullable', 'integer'],
        ]);
        $user = DB::table('users')->where('identifier', $data['identifier'])
            ->where('email', mb_strtolower($data['email']))->where('is_active', 1)->first();
        $match = $user
            && $this->normalizeName($user->full_name) === $this->normalizeName($data['full_name'])
            && ($user->role !== 'student' || (int) $user->class_id === (int) ($data['class_id'] ?? 0));
        if ($match) {
            $token = bin2hex(random_bytes(32));
            DB::table('password_reset_tokens')->insert([
                'user_id' => $user->id, 'token_hash' => hash('sha256', $token),
                'expires_at' => now()->addMinutes(30),
            ]);
            $url = rtrim((string) config('app.url'), '/').'/reset-password/'.$token;
            $sent = $this->sendResetMail($user, $url);
            if (! $sent) {
                Log::info("[DEV ONLY] Permintaan reset password dibuat untuk {$user->identifier}; email tidak terkirim karena SMTP belum dikonfigurasi.");
            }
            if (! $sent) {
                $request->session()->flash('flash', ['type' => 'info', 'message' => 'Jika data cocok, instruksi reset akan dikirim ke email terdaftar. Bila email belum aktif, hubungi admin sekolah.']);
            }
        }
        if (! $request->session()->has('flash')) {
            $request->session()->flash('flash', ['type' => 'success', 'message' => 'Jika data cocok, instruksi reset akan dikirim ke email terdaftar.']);
        }
        return redirect('/forgot-password');
    }

    private function sendResetMail(object $user, string $url): bool
    {
        $host = env('SMTP_HOST');
        if (! $host) {
            return false;
        }
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => $host,
            'mail.mailers.smtp.port' => env('SMTP_PORT', 587),
            'mail.mailers.smtp.username' => env('SMTP_USER'),
            'mail.mailers.smtp.password' => env('SMTP_PASSWORD'),
            'mail.mailers.smtp.encryption' => env('SMTP_SECURE') === 'true' ? 'ssl' : 'tls',
            'mail.from.address' => env('SMTP_FROM', 'noreply@sekolah.local'),
        ]);
        try {
            Mail::raw("Halo {$user->full_name},\n\nGunakan tautan berikut untuk membuat password baru. Tautan berlaku 30 menit dan hanya dapat digunakan sekali:\n{$url}\n\nJika Anda tidak meminta reset, abaikan email ini.",
                fn ($m) => $m->to($user->email)->subject('Tautan reset password - Sekolah Cerdas'));
            return true;
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim email reset password: '.$e->getMessage());
            return false;
        }
    }

    public function showReset(string $token)
    {
        $row = DB::table('password_reset_tokens')->where('token_hash', hash('sha256', $token))
            ->whereNull('used_at')->where('expires_at', '>', now())->first();
        if (! $row) {
            return redirect('/forgot-password')->with('flash', ['type' => 'danger', 'message' => 'Tautan reset tidak valid atau sudah kedaluwarsa.']);
        }
        return view('auth.reset', compact('token'));
    }

    public function reset(Request $request, string $token)
    {
        $data = $request->validate([
            'password' => ['required', 'string', 'min:10', 'max:100'],
            'password_confirm' => ['required', 'string', 'min:10', 'max:100'],
        ]);
        if ($data['password'] !== $data['password_confirm']) {
            return redirect("/reset-password/{$token}")->with('flash', ['type' => 'danger', 'message' => 'Password minimal 10 karakter dan harus sama.']);
        }
        try {
            DB::transaction(function () use ($token, $data) {
                $row = DB::table('password_reset_tokens')->where('token_hash', hash('sha256', $token))
                    ->whereNull('used_at')->where('expires_at', '>', now())->lockForUpdate()->first();
                if (! $row) {
                    throw new \RuntimeException('INVALID_TOKEN');
                }
                DB::table('users')->where('id', $row->user_id)->update([
                    'password_hash' => Hash::make($data['password']), 'must_change_password' => 0,
                ]);
                DB::table('password_reset_tokens')->where('user_id', $row->user_id)->whereNull('used_at')->update(['used_at' => now()]);
                DB::table('sessions')->where('user_id', $row->user_id)->delete();
            });
        } catch (\RuntimeException $e) {
            return redirect('/forgot-password')->with('flash', ['type' => 'danger', 'message' => 'Tautan reset tidak valid atau sudah kedaluwarsa.']);
        }
        return redirect('/login')->with('flash', ['type' => 'success', 'message' => 'Password berhasil diperbarui. Silakan masuk kembali.']);
    }
}


