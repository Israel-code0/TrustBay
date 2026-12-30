<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderPaymentService;
use App\Services\WalletService;
use App\Services\LedgerService;
use App\Services\OrderSettlementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class OrderController extends Controller
{
        public function __construct(
        private OrderPaymentService $payments,
        private WalletService $wallet,
        private LedgerService $ledger,
        private OrderSettlementService $settlement,
    ) {
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $tab = $request->query('tab') === 'selling' ? 'selling' : 'buying';

        $orders = Order::with(['buyer', 'seller', 'listing.images', 'payments'])
            ->where($tab === 'buying' ? 'buyer_id' : 'seller_id', $user->id)
            // Sellers only see orders that have been paid
            ->when($tab === 'selling', fn ($q) => $q->whereNotNull('paid_at'))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('orders.index', [
            'orders' => $orders,
            'tab' => $tab,
            'pendingSales' => $user->pendingSalesCount(),
            'refundChoices' => $user->refundChoicesCount(),
        ]);
    }

    public function create(Request $request, Listing $listing)
    {
        $user = $request->user();

        abort_if(in_array($listing->status, ['hidden', 'removed'], true), 404);

        $this->payments->expireDueForListing($listing);
        $listing->refresh();

        if ($reason = $this->unavailableReason($listing, $user)) {
            return redirect()->route('listings.show', $listing)->with('status', $reason);
        }

        $quantity = max(1, min((int) $request->query('quantity', 1), $listing->quantity));

        $listing->load('images');

        return view('orders.create', [
            'listing' => $listing,
            'quantity' => $quantity,
            'walletBalance' => $this->wallet->balance($user) / 100,
        ]);
    }

    public function store(Request $request, Listing $listing)
    {
        $user = $request->user();

        abort_if(in_array($listing->status, ['hidden', 'removed'], true), 404);

        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:1000'],
            'payment_method' => ['nullable', 'in:paystack,wallet'],
            'delivery_method' => ['required', 'in:pickup,delivery'],
            'recipient_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'address' => ['required_if:delivery_method,delivery', 'nullable', 'string', 'max:255'],
            'city' => ['required_if:delivery_method,delivery', 'nullable', 'string', 'max:80'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $useWallet = ($data['payment_method'] ?? 'paystack') === 'wallet';

        // Free up stock held by buyers who never paid
        $this->payments->expireDueForListing($listing);

        $order = DB::transaction(function () use ($listing, $user, $data, $useWallet) {
            // Lock the listing so two buyers can't take the last item at once
            $locked = Listing::whereKey($listing->id)->lockForUpdate()->firstOrFail();

            if ($reason = $this->unavailableReason($locked, $user)) {
                throw ValidationException::withMessages(['quantity' => $reason]);
            }

            if ($locked->quantity < $data['quantity']) {
                throw ValidationException::withMessages([
                    'quantity' => "Only {$locked->quantity} left in stock.",
                ]);
            }

            // The items are reserved until the buyer pays or the time runs out
            $locked->quantity -= $data['quantity'];
            if ($locked->quantity < 1) {
                $locked->status = 'sold';
            }
            $locked->save();

            // Work in whole kobo to avoid rounding errors
            $unitKobo = (int) round(((float) $locked->price) * 100);
            $totalKobo = $unitKobo * $data['quantity'];
            $isDelivery = $data['delivery_method'] === 'delivery';
            [$readyFrom, $readyTo] = $locked->readyWindow();

            $order = Order::create([
                'listing_id' => $locked->id,
                'buyer_id' => $user->id,
                'seller_id' => $locked->seller_id,
                'listing_title' => $locked->title,
                'quantity' => $data['quantity'],
                'unit_price' => $unitKobo / 100,
                'total' => $totalKobo / 100,
                'currency' => $locked->currency,
                'delivery_method' => $data['delivery_method'],
                'recipient_name' => trim($data['recipient_name']),
                'phone' => trim($data['phone']),
                'address' => $isDelivery ? trim($data['address']) : null,
                'city' => $isDelivery ? trim($data['city']) : null,
                'note' => $data['note'] ?? null,
                'ready_min_days' => $locked->ready_min_days,
                'ready_max_days' => $locked->ready_max_days,
                'ready_from' => $readyFrom->toDateString(),
                'ready_to' => $readyTo->toDateString(),
                'payment_method' => $useWallet ? 'wallet' : 'paystack',
                'status' => $useWallet ? 'pending' : 'awaiting_payment',
                'paid_at' => $useWallet ? now() : null,
                'payment_expires_at' => $useWallet ? null : now()->addMinutes(OrderPaymentService::PAYMENT_WINDOW_MINUTES),
            ]);

            if ($useWallet) {
                // If the balance is too low this throws, and the whole order is undone
                $this->wallet->debit(
                    $user,
                    $totalKobo,
                    'purchase:order:' . $order->id,
                    'Payment for ' . $order->order_number,
                    $order
                );
            }

            return $order;
        });

                if ($useWallet) {
                // If the balance is too low this throws, and the whole order is undone
                $this->wallet->debit(
                    $user,
                    $totalKobo,
                    'purchase:order:' . $order->id,
                    'Payment for ' . $order->order_number,
                    $order
                );

                $this->ledger->walletPaidOrder($order, $totalKobo);
            }

        try {
            return redirect()->away($this->payments->start($order));
        } catch (Throwable $e) {
            Log::error('Could not open Paystack checkout', ['order' => $order->id, 'error' => $e->getMessage()]);

            return redirect()->route('orders.show', $order)
                ->withErrors(['order' => 'We could not open the payment page. Tap "Pay now" to try again.']);
        }
    }

    public function pay(Request $request, Order $order)
    {
        abort_unless($order->buyer_id === $request->user()->id, 403);

        if ($order->status !== 'awaiting_payment') {
            return redirect()->route('orders.show', $order)
                ->withErrors(['order' => 'This order is not waiting for payment.']);
        }

        if ($order->payment_expires_at && $order->payment_expires_at->isPast()) {
            $this->payments->expire($order);

            return redirect()->route('orders.show', $order->fresh())
                ->withErrors(['order' => 'The payment time ran out, so the order was cancelled.']);
        }

        try {
            return redirect()->away($this->payments->start($order));
        } catch (Throwable $e) {
            Log::error('Could not open Paystack checkout', ['order' => $order->id, 'error' => $e->getMessage()]);

            return redirect()->route('orders.show', $order)
                ->withErrors(['order' => 'We could not open the payment page. Please try again in a moment.']);
        }
    }

    public function show(Request $request, Order $order)
    {
        $user = $request->user();

        abort_unless($order->involves($user), 403);

        // Sellers never see an order before it is paid
        if ($order->seller_id === $user->id && ! $order->paid_at) {
            abort(404);
        }

        if ($order->status === 'awaiting_payment' && $order->payment_expires_at && $order->payment_expires_at->isPast()) {
            $this->payments->expire($order);
            $order->refresh();
        }

        $order->load(['buyer', 'seller', 'listing.images', 'payments']);

        return view('orders.show', [
            'order' => $order,
            'isBuyer' => $order->buyer_id === $user->id,
            'isSeller' => $order->seller_id === $user->id,
        ]);
    }

    public function transition(Request $request, Order $order, string $action)
    {
        $user = $request->user();

        abort_unless($order->involves($user), 403);

        $outcome = null;       // wallet, card, choice or null
        $cardPayment = null;   // set when a card refund must be sent after the transaction

        $error = DB::transaction(function () use ($request, $order, $action, $user, &$outcome, &$cardPayment) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            $isSeller = $order->seller_id === $user->id;
            $isBuyer = $order->buyer_id === $user->id;
            $unavailable = 'That action is not available for this order right now.';

            switch ($action) {
                case 'confirm':
                    if (! ($isSeller && $order->status === 'pending')) {
                        return $unavailable;
                    }
                    $order->update(['status' => 'confirmed', 'confirmed_at' => now()]);
                    break;

                case 'ship':
                    if (! ($isSeller && $order->status === 'confirmed')) {
                        return $unavailable;
                    }
                    $order->update(['status' => 'shipped', 'shipped_at' => now()]);
                    break;

                case 'receive':
                    if (! ($isBuyer && $order->status === 'shipped')) {
                        return $unavailable;
                    }
                    $this->settlement->complete($order, 'buyer');
                    break;

                case 'cancel':
                    $allowed = ($isBuyer && in_array($order->status, ['awaiting_payment', 'pending'], true))
                        || ($isSeller && in_array($order->status, ['pending', 'confirmed'], true));

                    if (! $allowed) {
                        return $unavailable;
                    }

                    $paidKobo = $order->paid_kobo; // zero for unpaid and older orders
                    $choice = $request->input('refund_method');

                    if ($paidKobo > 0 && $isBuyer && $order->payment_method === 'paystack'
                        && ! in_array($choice, ['wallet', 'card'], true)) {
                        return 'Choose how you want to be refunded.';
                    }

                    $order->update([
                        'status' => 'cancelled',
                        'cancelled_at' => now(),
                        'cancelled_by' => $isBuyer ? 'buyer' : 'seller',
                        'payment_expires_at' => null,
                    ]);
                    $order->releaseStock();

                    if ($paidKobo > 0) {
                        if ($order->payment_method === 'wallet') {
                            // Paid from the wallet, so it always goes back to the wallet
                            $this->payments->claimWalletRefund($order);
                            $outcome = 'wallet';
                        } elseif ($isBuyer && $choice === 'wallet') {
                            $this->payments->claimWalletRefund($order);
                            $outcome = 'wallet';
                        } elseif ($isBuyer) {
                            $cardPayment = $this->payments->claimCardRefund($order);
                            $outcome = 'card';
                        } else {
                            // The seller cancelled, so the buyer chooses later
                            $outcome = 'choice';
                        }
                    }
                    break;
            }

            return null;
        });

        if ($error) {
            return redirect()->route('orders.show', $order)->withErrors(['order' => $error]);
        }

        if ($cardPayment) {
            $this->payments->refund($cardPayment, 'Order cancelled');
        }

        $fresh = $order->fresh();

        $messages = [
            'confirm' => 'Order confirmed.',
            'ship' => 'Order marked as shipped.',
            'receive' => 'Thanks! The order is complete.',
            'cancel' => match ($outcome) {
                'wallet' => 'Order cancelled. ' . $fresh->paid_formatted . ' was added to the buyer\'s wallet.',
                'card' => 'Order cancelled. A refund to the original payment method has been requested.',
                'choice' => 'Order cancelled. The buyer can now choose how to be refunded.',
                default => 'Order cancelled.',
            },
        ];

        return redirect()->route('orders.show', $order)->with('status', $messages[$action]);
    }

    // The buyer chooses how to get their money back after the seller cancelled
    public function chooseRefund(Request $request, Order $order)
    {
        abort_unless($order->buyer_id === $request->user()->id, 403);

        $data = $request->validate([
            'refund_method' => ['required', 'in:wallet,card'],
        ]);

        $cardPayment = null;

        $error = DB::transaction(function () use ($order, $data, &$cardPayment) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! $order->needs_refund_choice) {
                return 'There is no refund waiting for you on this order.';
            }

            if ($data['refund_method'] === 'wallet') {
                $this->payments->claimWalletRefund($order);
            } else {
                $cardPayment = $this->payments->claimCardRefund($order);
            }

            return null;
        });

        if ($error) {
            return redirect()->route('orders.show', $order)->withErrors(['order' => $error]);
        }

        if ($cardPayment) {
            $this->payments->refund($cardPayment, 'Order cancelled');

            return redirect()->route('orders.show', $order)
                ->with('status', 'A refund to your original payment method has been requested.');
        }

        return redirect()->route('orders.show', $order)
            ->with('status', $order->fresh()->paid_formatted . ' was added to your wallet.');
    }

    private function unavailableReason(Listing $listing, User $user): ?string
    {
        if ($listing->seller_id === $user->id) {
            return "You can't buy your own listing.";
        }

        if (in_array($listing->status, ['hidden', 'removed'], true)) {
            return 'This listing is not available.';
        }

        if ($listing->status !== 'active' || $listing->quantity < 1) {
            return 'This item is out of stock.';
        }

        if ($user->hasBlockWith($listing->seller)) {
            return "You can't order from this seller.";
        }

        return null;
    }
}