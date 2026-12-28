<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    public function reports(Request $request)
    {
        $status = $request->query('status', 'open');

        $reports = Report::with(['reporter', 'reportedUser'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.reports.index', [
            'reports' => $reports,
            'status' => $status,
            'openCount' => Report::where('status', 'open')->count(),
        ]);
    }

    public function showReport(Report $report)
    {
        $report->load(['reporter', 'reportedUser', 'listing.images', 'handler']);

        $otherReports = Report::where('reported_user_id', $report->reported_user_id)
            ->where('id', '!=', $report->id)
            ->count();

        return view('admin.reports.show', [
            'report' => $report,
            'otherReports' => $otherReports,
        ]);
    }

    public function updateReport(Request $request, Report $report)
    {
        $data = $request->validate([
            'status' => ['required', 'in:resolved,dismissed'],
            'admin_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $report->update([
            'status' => $data['status'],
            'admin_note' => $data['admin_note'] ?? null,
            'handled_by' => $request->user()->id,
            'handled_at' => now(),
        ]);

        return redirect()->route('admin.reports')->with('status', 'Report updated.');
    }

    public function removeListing(Listing $listing)
    {
        $listing->update(['status' => 'removed']);

        return back()->with('status', 'Listing removed from the marketplace.');
    }

    public function restoreListing(Listing $listing)
    {
        $listing->update(['status' => $listing->quantity > 0 ? 'active' : 'sold']);

        return back()->with('status', 'Listing restored.');
    }

    public function users(Request $request)
    {
        $users = User::query()
            ->withCount([
                'listings',
                'reportsAgainst as open_reports_count' => fn ($q) => $q->where('status', 'open'),
            ])
            ->when($request->q, function ($query, $term) {
                $query->where(function ($w) use ($term) {
                    $w->where('name', 'like', "%{$term}%")
                      ->orWhere('email', 'like', "%{$term}%")
                      ->orWhere('business_name', 'like', "%{$term}%");
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.users', ['users' => $users]);
    }

    public function suspendUser(Request $request, User $user)
    {
        abort_if($user->is_admin || $user->id === $request->user()->id, 403);

        DB::transaction(function () use ($user) {
            $user->forceFill(['suspended_at' => now()])->save();

            Listing::where('seller_id', $user->id)
                ->whereIn('status', ['active', 'sold', 'hidden'])
                ->update(['status' => 'removed']);
        });

        return back()->with('status', $user->display_name . ' was suspended and their listings were removed.');
    }

    public function unsuspendUser(User $user)
    {
        DB::transaction(function () use ($user) {
            $user->forceFill(['suspended_at' => null])->save();

            // The owner can review these and re-activate them
            Listing::where('seller_id', $user->id)
                ->where('status', 'removed')
                ->update(['status' => 'hidden']);
        });

        return back()->with('status', $user->display_name . ' was unsuspended. Their listings are hidden until they re-activate them.');
    }
}