<?php

namespace App\Providers;

use App\Models\User;
use App\Policies\FilePolicy;
use App\Services\Access\PermissionService;
use App\Support\FileOwner;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Batas percobaan autentikasi. Disimpan di cache database agar berlaku
        // antar-proses (multi-instance), bukan hanya di memori satu proses.
        RateLimiter::for('auth', function (Request $request) {
            $limit = (int) config('app.auth_rate_limit', 20);
            return Limit::perMinutes(15, $limit > 0 ? $limit : 20)->by($request->ip());
        });

        // Super Admin selalu diizinkan; Admin Sekolah diizinkan untuk ability modul
        // (bertitik) kecuali yang ditandai super-only. Ability non-berttitik (method Policy)
        // diserahkan ke Policy masing-masing.
        Gate::before(function (User $user, string $ability) {
            $permissions = app(PermissionService::class);
            try {
                if ($permissions->isSuperAdmin($user)) {
                    return true;
                }
                if (str_contains($ability, '.') && $permissions->isAdminSekolah($user) && ! $permissions->isSuperOnly($ability)) {
                    return true;
                }
            } catch (\Throwable $e) {
                Log::warning('Gate::before gagal: '.$e->getMessage());
            }
            return null;
        });

        foreach (['admin.access', 'teacher.access', 'student.access'] as $ability) {
            Gate::define($ability, fn (User $user) => app(PermissionService::class)->allows($user, $ability));
        }

        // Resource otorisasi non-model: didaftarkan eksplisit.
        Gate::policy(FileOwner::class, FilePolicy::class);
    }
}
