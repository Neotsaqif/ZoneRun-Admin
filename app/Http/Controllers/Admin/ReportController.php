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

        $reports = Report::with('reporter:id,name', 'reportedUser:id,name,role,banned_at')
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
                'reported_admin' => $r->reportedUser?->role === 'admin',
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

        $message = 'Report '.$data['status'].'.';

        if ($data['status'] === 'actioned' && ($data['ban_user'] ?? false)) {
            // Say so when a ban is skipped, so the admin is not told the ban happened.
            if (! $report->reportedUser) {
                $message .= ' The reported account no longer exists, so no ban was applied.';
            } elseif ($report->reportedUser->role === 'admin') {
                $message .= ' Admin accounts cannot be banned, so no ban was applied.';
            } elseif ($report->reportedUser->banned_at) {
                $message .= ' The user was already banned.';
            } else {
                $report->reportedUser->update(['banned_at' => now()]);
                $message .= ' The user has been banned.';
            }
        }

        return back()->with('success', $message);
    }
}
