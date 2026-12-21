<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermission
{
    /**
     * Contoh: permission:attendance.view (wajib izin itu)
     *         permission:attendance.create,attendance.update (cukup salah satu)
     */
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();
        if (! $user) {
            abort(403);
        }
        $gate = Gate::forUser($user);
        foreach ($permissions as $permission) {
            if ($gate->allows(trim($permission))) {
                return $next($request);
            }
        }
        abort(403);
    }
}
