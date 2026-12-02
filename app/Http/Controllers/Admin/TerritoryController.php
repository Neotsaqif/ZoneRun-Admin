<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Territory;
use App\Models\TerritoryClaim;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class TerritoryController extends Controller
{
    // The map and list show at most this many territories. The page shows a notice when there are more.
    private const MAP_LIMIT = 500;

    public function index()
    {
        $territories = Territory::with('user:id,name,color')->latest('claimed_at')->limit(self::MAP_LIMIT)->get()
            ->map(fn($t) => [
                'id' => $t->id,
                'owner' => $t->user?->name,
                'owner_id' => $t->user_id,
                'color' => $t->user?->color,
                'area' => $t->area,
                'claimed_at' => $t->claimed_at,
                'activity_id' => $t->activity_id,
                'geometry' => $t->polygon,
            ]);

        return Inertia::render('Territories/Index', [
            'territories' => $territories,
            'totalCount' => Territory::count(),
        ]);
    }

    public function destroy(Request $request, Territory $territory)
    {
        DB::transaction(function () use ($territory, $request) {
            // Keep a record of who removed the territory and when, so the claim history stays accurate.
            TerritoryClaim::where('territory_id', $territory->id)->update([
                'territory_id' => null,
                'status' => 'rejected',
                'reject_reason' => 'Territory removed by admin.',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);

            $territory->delete();
        });

        return back()->with('success', 'Territory removed from the map.');
    }
}
