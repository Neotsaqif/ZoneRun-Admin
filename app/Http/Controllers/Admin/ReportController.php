<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $status = in_array($request->status, ['open', 'actioned', 'dismissed']) ? $request->status : 'open';

        $reports = Report::with('reporter:id,name', 'reportedUser:id,name,banned_at')
            ->where('status', $status)
            ->latest()
            ->paginate(8)
            ->withQueryString()
            ->through(fn ($r) => [
                'id' => $r->id, 'type' => $r->type, 'details' => $r->details,
                'reporter' => $r->reporter?->name ?? 'Deleted user',
                'reported' => $r->reportedUser?->name ?? 'Deleted user',
                'reported_id' => $r->reported_user_id,
                'reported_banned' => (bool) $r->reportedUser?->banned_at,
                'activity_id' => $r->activity_id, 'admin_note' => $r->admin_note,
                'created_at' => $r->created_at,
            ]);

        return Inertia::render('Reports/Index', ['reports' => $reports, 'status' => $status]);
    }

    public function update(Request $request, Report $report)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['actioned', 'dismissed'])],
            'admin_note' => ['nullable', 'string', 'max:1000'],
            'ban_user' => ['boolean'],
        ]);

        $report->update([
            'status' => $data['status'],
            'admin_note' => $data['admin_note'] ?? null,
            'resolved_by' => $request->user()->id,
            'resolved_at' => now(),
        ]);

        if ($data['status'] === 'actioned' && ($data['ban_user'] ?? false) && $report->reportedUser
            && $report->reportedUser->role !== 'admin') {
            $report->reportedUser->update(['banned_at' => now()]);
        }

        return back()->with('success', 'Report '.$data['status'].'.');
    }
}
