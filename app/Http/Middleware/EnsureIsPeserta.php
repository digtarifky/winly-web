<?php

namespace App\Http\Middleware;

use App\Support\SecurityLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureIsPeserta
{
    public function handle(Request $request, Closure $next)
    {
        if (!Auth::check() || !Auth::user()->isPeserta()) {
            SecurityLog::forbidden($request, 'peserta');
            abort(403, 'Akses hanya untuk peserta.');
        }

        return $next($request);
    }
}