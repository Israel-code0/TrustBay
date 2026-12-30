<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\Report;
use App\Models\User;
use App\Models\Order;
use Illuminate\Support\Facades\Log;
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

    public function orders(Request $request)
    {
        $filters = $request->validate([
            'status' => ['nullable', 'in:all,awaiting_payment,pending,confirmed,shipped,completed,declined,cancelled,expired,overdue'],
            'q' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $status = $filters['status'] ?? 'all';
        $today = now()->toDateString();

        $query = Order::with(['buyer', 'seller'])
            ->when($status !== 'all', function ($q) use ($status, $today) {
                match ($status) {
                    'declined' => $q->where('status', 'cancelled')->where('cancelled_by', 'seller'),
                    'cancelled' => $q->where('status', 'cancelled')->where('cancelled_by', 'buyer'),
                    'expired' => $q->where('status', 'cancelled')->where('cancelled_by', 'system'),
                    'overdue' => $q->whereIn('status', ['pending', 'confirmed', 'shipped'])
                        ->whereDate('ready_to', '<', $today),
                    default => $q->where('status', $status),
                };
            })
            ->when($filters['q'] ?? null, function ($q, $term) {
                $q->where(function ($w) use ($term) {
                    $w->where('order_number', 'like', "%{$term}%")
                    ->orWhere('listing_title', 'like', "%{$term}%")
                    ->orWhere('recipient_name', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%")
                    ->orWhereHas('buyer', fn ($u) => $u->where('name', 'like', "%{$term}%")
                        ->orWhere('email', 'like', "%{$term}%")
                        ->orWhere('business_name', 'like', "%{$term}%"))
                    ->orWhereHas('seller', fn ($u) => $u->where('name', 'like', "%{$term}%")
                        ->orWhere('email', 'like', "%{$term}%")
                        ->orWhere('business_name', 'like', "%{$term}%"))
                    ->orWhereHas('payments', fn ($p) => $p->where('reference', 'like', "%{$term}%"));
                });
            })
            ->when($filters['from'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '>=', $date))
            ->when($filters['to'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '<=', $date));

        $value = (clone $query)->whereNotIn('status', ['cancelled', 'awaiting_payment'])->sum('total');

        $orders = $query->latest()->paginate(20)->withQueryString();

        $counts = Order::selectRaw("
            count(*) as all_count,
            coalesce(sum(status = 'awaiting_payment'), 0) as awaiting_payment,
            coalesce(sum(status = 'pending'), 0) as pending,
            coalesce(sum(status = 'confirmed'), 0) as confirmed,
            coalesce(sum(status = 'shipped'), 0) as shipped,
            coalesce(sum(status = 'completed'), 0) as completed,
            coalesce(sum(status = 'cancelled' and cancelled_by = 'seller'), 0) as declined,
            coalesce(sum(status = 'cancelled' and cancelled_by = 'buyer'), 0) as cancelled,
            coalesce(sum(status = 'cancelled' and cancelled_by = 'system'), 0) as expired,
            coalesce(sum(status in ('pending', 'confirmed', 'shipped') and ready_to < ?), 0) as overdue
        ", [$today])->first();

        return view('admin.orders.index', [
            'orders' => $orders,
            'status' => $status,
            'counts' => $counts,
            'value' => $value,
        ]);
    }

public function showOrder(Request $request, Order $order)
{
    $order->load(['buyer', 'seller', 'listing.images', 'payments']);

    // Orders contain phone numbers and addresses, so keep a record of who looked
    Log::info('Admin viewed order', [
        'admin_id' => $request->user()->id,
        'order_id' => $order->id,
    ]);

    return view('admin.orders.show', [
        'order' => $order,
        'buyerOpenReports' => Report::where('reported_user_id', $order->buyer_id)->where('status', 'open')->count(),
        'sellerOpenReports' => Report::where('reported_user_id', $order->seller_id)->where('status', 'open')->count(),
    ]);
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