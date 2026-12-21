<?php

namespace App\Providers;

use App\Models\User;
use App\Policies\ClassAccessPolicy;
use App\Services\PermissionService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Satu instance per request agar memo peran/izin dipakai bersama.
        $this->app->singleton(PermissionService::class);
    }

    public function boot(): void
    {
        // RBAC: super_admin selalu lolos, admin_sekolah lolos kecuali izin super-only,
        // peran lain lolos bila izinnya terdaftar. Selain itu (null) diteruskan ke Policy/Gate lain.
        // Jika tabel RBAC belum dimigrasi, jatuh ke perilaku lama: admin (users.role) tetap lolos agar tidak
        // terkunci dari panel untuk menjalankan migrasi; akun lain tidak mendapat izin tambahan.
        Gate::before(function (User $user, string $ability) {
            // Izin yang dibatasi data scope kelas (ClassAccessPolicy) harus diputuskan Policy
            // dengan argumen kelasnya; jangan diloloskan di sini hanya karena izinnya terdaftar.
            if (in_array($ability, ['class.view', 'class.attendance.manage'], true)) {
                return null;
            }
            try {
                return app(PermissionService::class)->allows($user, $ability) ? true : null;
            } catch (QueryException $e) {
                Log::warning('RBAC belum siap (jalankan php artisan migrate): '.$e->getMessage());
                // Perilaku lama sebelum RBAC: admin dan modul admin.*, guru/teacher.*, siswa/student.*.
                $module = explode('.', $ability)[0];
                $legacyRole = ['admin' => 'admin', 'teacher' => 'teacher', 'student' => 'student'][$module] ?? null;

                return $user->role === 'admin' || ($legacyRole !== null && $user->role === $legacyRole) ? true : null;
            }
        });
        Gate::define('class.attendance.manage', ClassAccessPolicy::class.'@manageAttendance');
        Gate::define('class.view', ClassAccessPolicy::class.'@viewClass');

        // Batas percobaan autentikasi. Disimpan di cache database agar berlaku
        // antar-proses (multi-instance), bukan hanya di memori satu proses.
        RateLimiter::for('auth', function (Request $request) {
            $limit = (int) config('app.auth_rate_limit', 20);
            return Limit::perMinutes(15, $limit > 0 ? $limit : 20)->by($request->ip());
        });
    }
}
