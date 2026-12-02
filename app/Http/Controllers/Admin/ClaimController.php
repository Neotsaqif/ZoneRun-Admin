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
                'id' => $c->id, 'user' => $c->user?->name, 'color' => $c->user?->color,
                'area' => $c->area, 'activity_id' => $c->activity_id, 'flag_reason' => $c->flag_reason,
                'reject_reason' => $c->reject_reason, 'created_at' => $c->created_at,
                'geometry' => $c->polygon,
            ]);

        return Inertia::render('Claims/Index', ['claims' => $claims, 'status' => $status]);
    }

    public function approve(Request $request, TerritoryClaim $claim)
    {
        $approved = DB::transaction(function () use ($claim, $request) {
            $locked = TerritoryClaim::lockForUpdate()->findOrFail($claim->id);

            if ($locked->status !== 'pending') {
                return false;
            }

            // TODO: the overlap / capture rule is still an open decision in the PRD.
            // For now an approved claim is stored as-is, even where it overlaps another territory.
            $territory = Territory::create([
                'user_id' => $locked->user_id,
                'activity_id' => $locked->activity_id,
                'area' => $locked->area,
                'polygon' => $locked->polygon,
                'claimed_at' => now(),
            ]);

            $locked->update([
                'status' => 'accepted',
                'territory_id' => $territory->id,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);

            $locked->activity?->update(['validation_status' => 'valid', 'flag_reason' => null]);

            return true;
        });

        if (! $approved) {
            return back()->with('error', 'This claim was already reviewed.');
        }

        return back()->with('success', 'Claim approved. The territory is now on the map.');
    }

    public function reject(Request $request, TerritoryClaim $claim)
    {
        $data = $request->validate(['reject_reason' => ['required', 'string', 'max:255']]);

        $rejected = DB::transaction(function () use ($claim, $request, $data) {
            $locked = TerritoryClaim::lockForUpdate()->findOrFail($claim->id);

            if ($locked->status !== 'pending') {
                return false;
            }

            $locked->update([
                'status' => 'rejected',
                'reject_reason' => $data['reject_reason'],
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);

            return true;
        });

        if (! $rejected) {
            return back()->with('error', 'This claim was already reviewed.');
        }

        return back()->with('success', 'Claim rejected.');
    }
}