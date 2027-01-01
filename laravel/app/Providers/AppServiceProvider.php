<?php

namespace App\Providers;

use App\Models\LibraryAccessHistory;
use App\Models\LibraryBook;
use App\Models\LibraryBudgetProposal;
use App\Models\LibraryBudgetTransaction;
use App\Models\LibraryCopy;
use App\Models\LibraryFine;
use App\Models\LibraryLoan;
use App\Models\LibrarySetting;
use App\Models\User;
use App\Policies\FilePolicy;
use App\Policies\LibraryPolicy;
use App\Services\Access\PermissionService;
use App\Support\FileOwner;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Debug on/off dikendalikan dari Pengaturan Sekolah (sekolah.debug_mode).
        try {
            if (Schema::hasTable('sekolah') && Schema::hasColumn('sekolah', 'debug_mode')) {
                $debug = (bool) DB::table('sekolah')->where('is_active', 1)->orderByDesc('id')->value('debug_mode');
                config(['app.debug' => $debug]);
                if ($debug) {
                    @ini_set('display_errors', '1');
                    error_reporting(E_ALL);
                } else {
                    @ini_set('display_errors', '0');
                    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
                }
            }
        } catch (\Throwable $e) {
            // DB belum tersedia saat boot: biarkan nilai default .env
        }

        // Batas percobaan autentikasi. Disimpan di cache database agar berlaku
        // antar-proses (multi-instance), bukan hanya di memori satu proses.
        RateLimiter::for('auth', function (Request $request) {
            $limit = (int) config('app.auth_rate_limit', 20);
            return Limit::perMinutes(15, $limit > 0 ? $limit : 20)->by($request->ip());
        });

        // Ability resmi (registri permission): keputusan sepenuhnya dari PermissionService
        // (Super Admin selalu, Admin Sekolah operasional, role lain sesuai permission).
        // Ability non-registri (method Policy): hanya Super Admin, dan hanya bila method Policy ada.
        Gate::before(function (User $user, string $ability, array $arguments = []) {
            $permissions = app(PermissionService::class);
            try {
                if ($permissions->isRegistered($ability)) {
                    return $permissions->allows($user, $ability);
                }
                if ($permissions->isSuperAdmin($user) && $this->policyMethodExists($ability, $arguments)) {
                    return true;
                }
            } catch (\Throwable $e) {
                Log::warning('Gate::before gagal: '.$e->getMessage());
            }
            return null;
        });

        // Resource otorisasi non-model: didaftarkan eksplisit.
        Gate::policy(FileOwner::class, FilePolicy::class);

        // Kebijakan modul Perpustakaan (semua memakai LibraryPolicy).
        foreach ([
            LibraryBook::class,
            LibraryCopy::class,
            LibraryLoan::class,
            LibraryFine::class,
            LibrarySetting::class,
            LibraryBudgetProposal::class,
            LibraryBudgetTransaction::class,
            LibraryAccessHistory::class,
        ] as $libraryModel) {
            Gate::policy($libraryModel, LibraryPolicy::class);
        }

        // Helper LibraryService tersedia di seluruh view modul perpustakaan.
        View::composer('library.*', function ($view) {
            if (! array_key_exists('library', $view->getData())) {
                $view->with('library', app(\App\Support\LibraryService::class));
            }
        });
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
