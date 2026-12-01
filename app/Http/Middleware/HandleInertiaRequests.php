<?php

namespace App\Http\Middleware;

use App\Models\Report;
use App\Models\TerritoryClaim;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        $isAdmin = $request->user()?->role === 'admin';

        return array_merge(parent::share($request), [
            'auth' => fn () => $request->user()
                ? $request->user()->only('id', 'name', 'email')
                : null,
            'flash' => fn () => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
            ],
            'badges' => fn () => $isAdmin ? [
                'claims' => TerritoryClaim::where('status', 'pending')->count(),
                'reports' => Report::where('status', 'open')->count(),
            ] : [],
        ]);
    }
}
