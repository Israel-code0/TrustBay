<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $tab = $request->query('tab') === 'selling' ? 'selling' : 'buying';

        $orders = Order::with(['buyer', 'seller', 'listing.images'])
            ->where($tab === 'buying' ? 'buyer_id' : 'seller_id', $user->id)
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('orders.index', [
            'orders' => $orders,
            'tab' => $tab,
            'pendingSales' => $user->pendingSalesCount(),
        ]);
    }

    public function create(Request $request, Listing $listing)
    {
        $user = $request->user();

        abort_if(in_array($listing->status, ['hidden', 'removed'], true), 404);

        if ($reason = $this->unavailableReason($listing, $user)) {
            return redirect()->route('listings.show', $listing)->with('status', $reason);
        }

        $quantity = max(1, min((int) $request->query('quantity', 1), $listing->quantity));

        $listing->load('images');

        return view('orders.create', [
            'listing' => $listing,
            'quantity' => $quantity,
        ]);
    }

    public function store(Request $request, Listing $listing)
    {
        $user = $request->user();

        abort_if(in_array($listing->status, ['hidden', 'removed'], true), 404);

        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:1000'],
            'delivery_method' => ['required', 'in:pickup,delivery'],
            'recipient_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'address' => ['required_if:delivery_method,delivery', 'nullable', 'string', 'max:255'],
            'city' => ['required_if:delivery_method,delivery', 'nullable', 'string', 'max:80'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $order = DB::transaction(function () use ($listing, $user, $data) {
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

            $locked->quantity -= $data['quantity'];
            if ($locked->quantity < 1) {
                $locked->status = 'sold';
            }
            $locked->save();

            // Work in whole kobo to avoid rounding errors
            $unitKobo = (int) round(((float) $locked->price) * 100);
            $isDelivery = $data['delivery_method'] === 'delivery';
            [$readyFrom, $readyTo] = $locked->readyWindow();

            return Order::create([
                'listing_id' => $locked->id,
                'buyer_id' => $user->id,
                'seller_id' => $locked->seller_id,
                'listing_title' => $locked->title,
                'quantity' => $data['quantity'],
                'unit_price' => $unitKobo / 100,
                'total' => ($unitKobo * $data['quantity']) / 100,
                'currency' => $locked->currency,
                'delivery_method' => $data['delivery_method'],
                'recipient_name' => trim($data['recipient_name']),
                'phone' => trim($data['phone']),
                'address' => $isDelivery ? trim($data['address']) : null,
                'city' => $isDelivery ? trim($data['city']) : null,
                'note' => $data['note'] ?? null,
                'ready_from' => $readyFrom->toDateString(),
                'ready_to' => $readyTo->toDateString(),
            ]);
        });

        return redirect()->route('orders.show', $order)
            ->with('status', 'Order placed. The seller can now confirm it.');
    }

    public function show(Request $request, Order $order)
    {
        $user = $request->user();

        abort_unless($order->involves($user), 403);

        $order->load(['buyer', 'seller', 'listing.images']);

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

        $error = DB::transaction(function () use ($order, $action, $user) {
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
                    $order->update(['status' => 'completed', 'completed_at' => now()]);
                    break;

                case 'cancel':
                    $allowed = ($isBuyer && $order->status === 'pending')
                        || ($isSeller && in_array($order->status, ['pending', 'confirmed'], true));

                    if (! $allowed) {
                        return $unavailable;
                    }

                    $order->update([
                        'status' => 'cancelled',
                        'cancelled_at' => now(),
                        'cancelled_by' => $isBuyer ? 'buyer' : 'seller',
                    ]);
                    $this->restock($order);
                    break;
            }

            return null;
        });

        if ($error) {
            return redirect()->route('orders.show', $order)->withErrors(['order' => $error]);
        }

        $messages = [
            'confirm' => 'Order confirmed.',
            'ship' => 'Order marked as shipped.',
            'receive' => 'Thanks! The order is complete.',
            'cancel' => 'Order cancelled.',
        ];

        return redirect()->route('orders.show', $order)->with('status', $messages[$action]);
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

    private function restock(Order $order): void
    {
        if (! $order->listing_id) {
            return;
        }

        $listing = Listing::whereKey($order->listing_id)->lockForUpdate()->first();

        if (! $listing) {
            return;
        }

        $wasSoldOut = $listing->quantity < 1;
        $listing->quantity += $order->quantity;

        if ($wasSoldOut && $listing->status === 'sold') {
            $listing->status = 'active';
        }

        $listing->save();
    }
}