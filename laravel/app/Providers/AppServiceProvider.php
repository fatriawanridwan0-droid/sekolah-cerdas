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

        // Ability resmi (registri permission): Super Admin selalu, Admin Sekolah bila operasional.
        // Ability non-registri (method Policy): hanya Super Admin, dan hanya bila method Policy benar-benar ada.
        Gate::before(function (User $user, string $ability, array $arguments = []) {
            $permissions = app(PermissionService::class);
            try {
                if ($permissions->isRegistered($ability)) {
                    if ($permissions->isSuperAdmin($user)) {
                        return true;
                    }
                    if ($permissions->isAdminSekolah($user) && ! $permissions->isSuperOnly($ability)) {
                        return true;
                    }
                    return null;
                }
                if ($permissions->isSuperAdmin($user) && $this->policyMethodExists($ability, $arguments)) {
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

    private function policyMethodExists(string $ability, array $arguments): bool
    {
        if (! $arguments) {
            return Gate::has($ability);
        }
        try {
            $policy = Gate::getPolicyFor($arguments[0]);
        } catch (\Throwable) {
            return false;
        }
        return $policy !== null && method_exists($policy, $ability);
    }
}
