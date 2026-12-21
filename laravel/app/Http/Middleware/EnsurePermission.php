<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pemakaian di route: ->middleware(['auth', 'permission:admin.users.manage'])
 * Beberapa izin dipisah koma dan SEMUANYA harus terpenuhi.
 * Berdampingan dengan middleware `role:` lama; route lama tidak perlu diubah sekaligus.
 */
class EnsurePermission
{
    public function handle(Request $request, Closure $next, string ...$abilities): Response
    {
        $user = $request->user();
        if (! $user) {
            abort(403);
        }
        foreach ($abilities as $ability) {
            if (! Gate::forUser($user)->allows($ability)) {
                abort(403);
            }
        }

        return $next($request);
    }
}
