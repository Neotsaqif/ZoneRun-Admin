<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Territory;
use App\Models\TerritoryClaim;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class ClaimController extends Controller
{
    public function index(Request $request)
    {
        $status = in_array($request->status, ['pending', 'accepted', 'rejected']) ? $request->status : 'pending';

        $claims = TerritoryClaim::with('user:id,name,color')
            ->where('status', $status)
            ->latest()
            ->paginate(8)
            ->withQueryString()
            ->through(fn ($c) => [
                'id' => $c->id, 'user' => $c->user->name, 'color' => $c->user->color,
                'area' => $c->area, 'activity_id' => $c->activity_id, 'flag_reason' => $c->flag_reason,
                'reject_reason' => $c->reject_reason, 'created_at' => $c->created_at,
                'geometry' => $c->polygon,
            ]);

        return Inertia::render('Claims/Index', ['claims' => $claims, 'status' => $status]);
    }

    public function approve(Request $request, TerritoryClaim $claim)
    {
        if ($claim->status !== 'pending') {
            return back()->with('error', 'This claim was already reviewed.');
        }

        DB::transaction(function () use ($claim, $request) {
            // TODO: the overlap / capture rule is still an open decision in the PRD.
            // For now an approved claim is stored as-is, even where it overlaps another territory.
            $territory = Territory::create([
                'user_id' => $claim->user_id,
                'activity_id' => $claim->activity_id,
                'area' => $claim->area,
                'polygon' => $claim->polygon,
                'claimed_at' => now(),
            ]);

            $claim->update([
                'status' => 'accepted',
                'territory_id' => $territory->id,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);

            $claim->activity?->update(['validation_status' => 'valid', 'flag_reason' => null]);
        });

        return back()->with('success', 'Claim approved. The territory is now on the map.');
    }

    public function reject(Request $request, TerritoryClaim $claim)
    {
        $data = $request->validate(['reject_reason' => ['required', 'string', 'max:255']]);

        if ($claim->status !== 'pending') {
            return back()->with('error', 'This claim was already reviewed.');
        }

        $claim->update([
            'status' => 'rejected',
            'reject_reason' => $data['reject_reason'],
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        return back()->with('success', 'Claim rejected.');
    }
}
