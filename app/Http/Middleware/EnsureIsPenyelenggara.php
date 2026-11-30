<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureIsPenyelenggara
{
    public function handle(Request $request, Closure $next)
    {
        if (!Auth::check() || !Auth::user()->isPenyelenggara()) {
            abort(403, 'Akses hanya untuk penyelenggara.');
        }

        return $next($request);
    }
}
