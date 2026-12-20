<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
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
    }
}
