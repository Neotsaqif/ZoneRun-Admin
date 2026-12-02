<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ActivityController extends Controller
{
    public function index(Request $request)
    {
        $activities = Activity::with('user:id,name,color')
            ->when($request->search, fn ($q, $s) => $q->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$s}%")))
            ->when($request->validation, fn ($q, $v) => $q->where('validation_status', $v))
            ->latest('started_at')
            ->paginate(12)
            ->withQueryString()
            ->through(fn ($a) => [
                'id' => $a->id, 'user' => $a->user?->name, 'color' => $a->user?->color,
                'started_at' => $a->started_at, 'distance' => $a->distance, 'duration' => $a->duration,
                'pace' => $a->pace, 'validation_status' => $a->validation_status,
            ]);

        return Inertia::render('Activities/Index', [
            'activities' => $activities,
            'filters' => $request->only('search', 'validation'),
        ]);
    }

    public function show(Activity $activity)
    {
        $activity->load('user:id,name,color', 'claims');
        $points = $activity->routePoints()->orderBy('sequence')->get();
        $settings = Setting::all_keyed();

        // Anti-cheat checks shown to the admin. The thresholds come from Settings.
        $maxSpeed = round(($points->max('speed') ?? 0) * 3.6, 1);
        $maxJump = 0;
        for ($i = 1; $i < $points->count(); $i++) {
            $maxJump = max($maxJump, $this->metres($points[$i - 1], $points[$i]));
        }
        $lowAccuracy = $points->filter(fn ($p) => $p->accuracy !== null && $p->accuracy > $settings['min_gps_accuracy'])->count();

        return Inertia::render('Activities/Show', [
            'activity' => [
                'id' => $activity->id, 'user' => $activity->user?->only('id', 'name', 'color'),
                'started_at' => $activity->started_at, 'ended_at' => $activity->ended_at,
                'distance' => $activity->distance, 'duration' => $activity->duration, 'pace' => $activity->pace,
                'steps' => $activity->steps, 'calories' => $activity->calories,
                'validation_status' => $activity->validation_status, 'flag_reason' => $activity->flag_reason,
            ],
            'route' => $points->map(fn ($p) => [$p->latitude, $p->longitude])->values(),
            'checks' => [
                ['label' => 'Top speed', 'value' => $maxSpeed.' km/h', 'limit' => '≤ '.$settings['max_speed_kmh'].' km/h', 'ok' => $maxSpeed <= $settings['max_speed_kmh']],
                ['label' => 'Largest gap between points', 'value' => round($maxJump).' m', 'limit' => '≤ '.$settings['max_jump_m'].' m', 'ok' => $maxJump <= $settings['max_jump_m']],
                ['label' => 'Low-accuracy points', 'value' => $lowAccuracy.' of '.$points->count(), 'limit' => 'accuracy ≤ '.$settings['min_gps_accuracy'].' m', 'ok' => $points->count() === 0 || $lowAccuracy / max($points->count(), 1) < 0.2],
            ],
            'claims' => $activity->claims->map(fn ($c) => ['id' => $c->id, 'area' => $c->area, 'status' => $c->status]),
        ]);
    }

    public function validateRun(Request $request, Activity $activity)
    {
        $data = $request->validate([
            'validation_status' => ['required', Rule::in(['valid', 'flagged', 'rejected'])],
            'flag_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $activity->update([
            'validation_status' => $data['validation_status'],
            'flag_reason' => $data['validation_status'] === 'valid' ? null : ($data['flag_reason'] ?? null),
        ]);

        return back()->with('success', 'Run marked as '.$data['validation_status'].'.');
    }

    private function metres($a, $b): float
    {
        $r = 6371000;
        $dLat = deg2rad($b->latitude - $a->latitude);
        $dLng = deg2rad($b->longitude - $a->longitude);
        $h = sin($dLat / 2) ** 2 + cos(deg2rad($a->latitude)) * cos(deg2rad($b->latitude)) * sin($dLng / 2) ** 2;

        return 2 * $r * asin(min(1, sqrt($h)));
    }
}
