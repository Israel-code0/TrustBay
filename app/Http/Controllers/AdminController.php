<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\Report;
use App\Models\User;
use App\Models\Order;
use App\Models\Payment;
use App\Services\OrderPaymentService;
use App\Models\LedgerEntry;
use App\Models\LedgerTransaction;
use App\Models\WalletEntry;
use App\Services\LedgerService;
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

        $query = Order::with(['buyer', 'seller', 'payments'])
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

    public function refundToWallet(Request $request, Payment $payment, OrderPaymentService $payments)
    {
        $done = $payments->convertFailedRefundToWallet($payment);

        Log::info('Admin credited wallet after failed card refund', [
            'admin_id' => $request->user()->id,
            'payment_id' => $payment->id,
            'done' => $done,
        ]);

        return back()->with('status', $done
            ? "The buyer's wallet was credited."
            : 'Nothing to convert. The refund is not in a failed state, or it was already handled.');
    }

    public function refunds(Request $request)
    {
        $filters = ['all', 'progress', 'success', 'failed', 'attention', 'waiting', 'wallet'];
        $status = in_array($request->query('status'), $filters, true) ? $request->query('status') : 'all';

        $orders = $this->applyRefundFilter(Order::with(['buyer', 'seller', 'payments']), $status)
            ->latest('updated_at')
            ->paginate(20)
            ->withQueryString();

        $counts = collect($filters)->mapWithKeys(
            fn ($filter) => [$filter => $this->applyRefundFilter(Order::query(), $filter)->count()]
        );

        return view('admin.refunds', [
            'orders' => $orders,
            'status' => $status,
            'counts' => $counts,
        ]);
    }

    private function applyRefundFilter($query, string $filter)
    {
        return match ($filter) {
            'progress' => $query->whereHas('payments', fn ($p) => $p->whereIn('refund_status', ['pending', 'processing'])),
            'success' => $query->where(fn ($q) => $q->where('refund_method', 'wallet')
                ->orWhereHas('payments', fn ($p) => $p->where('refund_status', 'processed'))),
            'failed' => $query->whereHas('payments', fn ($p) => $p->where('refund_status', 'failed')),
            'attention' => $query->whereHas('payments', fn ($p) => $p->where('refund_status', 'needs_attention')),
            'wallet' => $query->where('refund_method', 'wallet'),
            'waiting' => $query->where('status', 'cancelled')
                ->whereNotNull('paid_at')
                ->where('payment_method', 'paystack')
                ->whereNull('refund_method')
                ->whereHas('payments', fn ($p) => $p->where('status', 'success')),
            default => $query->where(function ($q) {
                $q->whereNotNull('refund_method')
                ->orWhereHas('payments', fn ($p) => $p->whereNotNull('refund_status'))
                ->orWhere(function ($w) {
                    $w->where('status', 'cancelled')
                        ->whereNotNull('paid_at')
                        ->where('payment_method', 'paystack')
                        ->whereNull('refund_method')
                        ->whereHas('payments', fn ($p) => $p->where('status', 'success'));
                });
            }),
        };
    }

    public function syncRefund(Request $request, Payment $payment, OrderPaymentService $payments)
    {
        if (! $payment->refund_reference) {
            return back()->with('status', 'This refund was created before tracking was added. Check it in the Paystack dashboard.');
        }

        $status = $payments->syncRefund($payment);

        Log::info('Admin checked refund status', ['admin_id' => $request->user()->id, 'payment_id' => $payment->id]);

        return back()->with('status', 'Paystack says this refund is: ' . str_replace('_', ' ', (string) $status) . '.');
    }

    public function retryRefund(Request $request, Payment $payment, OrderPaymentService $payments)
    {
        if ($payment->refund_status !== 'failed') {
            return back()->with('status', 'Only failed refunds can be retried.');
        }

        $payments->refund($payment->fresh(), 'Retried by admin');

        Log::info('Admin retried refund', ['admin_id' => $request->user()->id, 'payment_id' => $payment->id]);

        return back()->with('status', 'The refund was sent to Paystack again. Check its status in a moment.');
    }

    public function finance(LedgerService $ledger)
    {
        $cash = -$ledger->balance(LedgerService::EXTERNAL);
        $escrow = $ledger->balance(LedgerService::ESCROW);
        $sellers = $ledger->balance(LedgerService::SELLER);
        $commission = $ledger->balance(LedgerService::COMMISSION);
        $wallets = $ledger->balance(LedgerService::WALLETS);
        $owed = $ledger->balance(LedgerService::REFUNDS_OWED);
        $promo = -$ledger->balance(LedgerService::PROMOTIONS);

        $toKobo = fn ($decimal) => (int) round(((float) $decimal) * 100);

        $movedToWallets = (int) WalletEntry::where('type', 'earnings_transfer')->sum('amount');
        $promoCredits = (int) WalletEntry::where('type', 'promo_credit')->sum('amount');

        // What escrow should hold according to the orders themselves
        $expectedEscrow = $toKobo(
            Order::whereNotNull('paid_at')->whereIn('status', ['pending', 'confirmed', 'shipped'])->sum('total')
        ) + $toKobo(
            Order::where('status', 'cancelled')->whereNotNull('paid_at')
                ->where('payment_method', 'paystack')->whereNull('refund_method')
                ->whereHas('payments', fn ($p) => $p->where('status', 'success'))
                ->sum('total')
        );

        $checks = [
            [
                'Every ledger transaction balances',
                (int) LedgerEntry::sum('amount'),
                0,
                'All ledger entries together must add up to exactly zero.',
            ],
            [
                'Escrow matches open orders',
                $escrow,
                $expectedEscrow,
                'Paid orders that are not yet delivered, plus cancelled orders waiting for the buyer to choose a refund.',
            ],
            [
                'Seller balances match earnings',
                $sellers,
                (int) Order::whereNotNull('released_at')->sum('seller_earning_kobo') - $movedToWallets,
                'Earnings from completed orders, less what sellers moved to their wallets. Withdrawals will be subtracted here later.',
            ],
            [
                'Commission matches released orders',
                $commission,
                (int) Order::whereNotNull('released_at')->sum('commission_kobo'),
                'Fees taken from completed orders.',
            ],
            [
                'Buyer wallets match wallet history',
                $wallets,
                (int) WalletEntry::where('currency', 'NGN')->sum('amount'),
                'The ledger total for wallets must equal the sum of every wallet entry.',
            ],
            [
                'Promotions match admin credits',
                $promo,
                $promoCredits,
                'Credit given away by admins must equal the credit in users\' wallets marked as promotions.',
            ],
        ];

        $cards = [
            ['Cash at Paystack (ledger)', $cash, 'Gross, before Paystack\'s own fees.'],
            ['Held in escrow', $escrow, 'Paid, not yet delivered.'],
            ['Owed to sellers', $sellers, 'Released earnings.'],
            ['Your commission', $commission, 'Earned from completed orders.'],
            ['Owed to buyers (wallets)', $wallets, 'Wallet credit.'],
            ['Failed refunds owed', $owed, 'Card refunds that failed.'],
            ['Promotional credit given', $promo, 'A cost to you, given by admins.'],
        ];

        $transactions = LedgerTransaction::with(['entries.user', 'order'])->latest()->limit(30)->get();

        return view('admin.finance', [
            'cards' => $cards,
            'checks' => $checks,
            'transactions' => $transactions,
        ]);
    }
}