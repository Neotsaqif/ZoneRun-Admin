<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureAdmin
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (! $user || $user->role !== 'admin' || $user->banned_at) {
            abort(403, 'Admins only.');
        }

        return $next($request);
    }
}
