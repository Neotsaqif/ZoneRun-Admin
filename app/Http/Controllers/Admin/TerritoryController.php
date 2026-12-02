<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Territory;
use Inertia\Inertia;

class TerritoryController extends Controller
{
    public function index()
    {
        $territories = Territory::with('user:id,name,color')->latest('claimed_at')->limit(500)->get()
            ->map(fn ($t) => [
                'id' => $t->id, 'owner' => $t->user?->name, 'owner_id' => $t->user_id,
                'color' => $t->user?->color, 'area' => $t->area, 'claimed_at' => $t->claimed_at,
                'activity_id' => $t->activity_id, 'geometry' => $t->polygon,
            ]);

        return Inertia::render('Territories/Index', ['territories' => $territories]);
    }

    public function destroy(Territory $territory)
    {
        $territory->delete();

        return back()->with('success', 'Territory removed from the map.');
    }
}
