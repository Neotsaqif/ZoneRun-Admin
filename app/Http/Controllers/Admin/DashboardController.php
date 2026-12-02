<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Report;
use App\Models\Territory;
use App\Models\TerritoryClaim;
use App\Models\User;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index()
    {
        $from = now()->subDays(13)->startOfDay();

        $perDay = Activity::where('started_at', '>=', $from)->get(['started_at'])
            ->groupBy(fn ($a) => $a->started_at->format('Y-m-d'))
            ->map->count();

        $chart = collect(range(0, 13))->map(function ($i) use ($from, $perDay) {
            $d = $from->copy()->addDays($i);

            return ['label' => $d->format('j M'), 'count' => $perDay[$d->format('Y-m-d')] ?? 0];
        })->values();

        return Inertia::render('Dashboard', [
            'stats' => [
                'runners' => User::where('role', 'user')->count(),
                'new_runners' => User::where('role', 'user')->where('created_at', '>=', now()->subDays(7))->count(),
                'runs_today' => Activity::whereDate('started_at', today())->count(),
                'distance_week' => (float) Activity::where('started_at', '>=', now()->subDays(7))->sum('distance'),
                'total_area' => (float) Territory::sum('area'),
                'territories' => Territory::count(),
            ],
            'chart' => $chart,
            'top' => User::where('role', 'user')->withSum('territories', 'area')
                ->orderByDesc('territories_sum_area')->limit(5)->get()
                ->map(fn ($u) => [
                    'id' => $u->id, 'name' => $u->name, 'color' => $u->color,
                    'area' => (float) $u->territories_sum_area,
                ]),
            'queue' => [
                'claims' => TerritoryClaim::with('user:id,name,color')->where('status', 'pending')
                    ->latest()->limit(5)->get()->map(fn ($c) => [
                        'id' => $c->id, 'user' => $c->user?->name, 'color' => $c->user?->color,
                        'area' => $c->area, 'reason' => $c->flag_reason, 'created_at' => $c->created_at,
                    ]),
                'reports' => Report::with('reportedUser:id,name')->where('status', 'open')
                    ->latest()->limit(5)->get()->map(fn ($r) => [
                        'id' => $r->id, 'type' => $r->type,
                        'reported' => $r->reportedUser?->name ?? 'Unknown user',
                        'created_at' => $r->created_at,
                    ]),
            ],
        ]);
    }
}
