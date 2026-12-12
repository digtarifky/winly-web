<?php

namespace App\Http\Middleware;

use App\Support\SecurityLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Middleware peran yang menerima lebih dari satu role.
 * Contoh pemakaian di route: ->middleware('role:peserta,penyelenggara')
 */
class EnsureHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = Auth::user();

        if (!$user || !in_array($user->role, $roles, true)) {
            SecurityLog::forbidden($request, implode('|', $roles));
            abort(403, 'Akses tidak diizinkan untuk peran Anda.');
        }

        return $next($request);
    }
}