<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SettingController extends Controller
{
    public function index()
    {
        return Inertia::render('Settings/Index', ['settings' => Setting::all_keyed()]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'min_claim_area' => ['required', 'numeric', 'min:0'],
            'auto_close_distance' => ['required', 'numeric', 'min:0', 'max:500'],
            'max_speed_kmh' => ['required', 'numeric', 'min:1', 'max:100'],
            'max_jump_m' => ['required', 'numeric', 'min:1'],
            'min_gps_accuracy' => ['required', 'numeric', 'min:1'],
            'route_delay_minutes' => ['required', 'numeric', 'min:0'],
            'territory_decay_days' => ['required', 'numeric', 'min:0'],
        ]);

        foreach ($data as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => (string) $value]);
        }

        return back()->with('success', 'Settings saved.');
    }
}
