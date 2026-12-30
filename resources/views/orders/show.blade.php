@php
    $other = $isBuyer ? $order->seller : $order->buyer;
    $thumb = $order->listing?->images->first();
    $isPickup = $order->delivery_method === 'pickup';
    $listingOpen = $order->listing && ! in_array($order->listing->status, ['hidden', 'removed'], true);

    $paid = $order->payments->firstWhere('status', 'success');
    $paidByWallet = $order->payment_method === 'wallet' && $order->paid_at;
    $cardRefund = $order->payments->first(fn ($p) => $p->refund_status);
    $cancelNeedsChoice = $isBuyer && $order->status === 'pending' && $order->payment_method === 'paystack' && $paid;

    $steps = [['Order placed', $order->created_at]];
    if ($order->status === 'cancelled') {
        $steps[] = $order->paid_at ? ['Payment received', $order->paid_at] : ['Payment', null];
        $steps[] = [$order->cancelled_by === 'system' ? 'Expired: not paid in time' : 'Cancelled by the ' . $order->cancelled_by, $order->cancelled_at];
    } else {
        $steps[] = ['Payment received', $order->paid_at];
        $steps[] = ['Confirmed by seller', $order->confirmed_at];
        $steps[] = [$isPickup ? 'Ready for pickup' : 'Shipped', $order->shipped_at];
        $steps[] = ['Completed', $order->completed_at];
    }
@endphp

<x-public-layout :title="$order->order_number">
    <div class="max-w-2xl mx-auto">
        <a href="{{ route('orders.index', ['tab' => $isBuyer ? 'buying' : 'selling']) }}" class="text-sm underline">← All orders</a>

        <div class="flex items-center justify-between gap-2 mt-2">
            <h1 class="text-2xl font-bold">{{ $order->order_number }}</h1>
            <span class="text-sm px-3 py-1 rounded" style="{{ $order->status_style }}">{{ $order->status_label }}</span>
        </div>
        <p class="text-sm text-gray-600">Placed {{ $order->created_at->format('j M Y, g:i A') }}</p>

        <div class="mt-4 p-3 bg-amber-100 text-amber-900 rounded text-sm">
            Test mode: payments use Paystack test cards, so no real money moves.
        </div>

        @if ($errors->any())
            <div class="mt-4 p-3 bg-red-100 text-red-800 rounded">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        @if ($isBuyer && $order->status === 'awaiting_payment')
            <div class="mt-4 p-4 rounded" style="background:#fef2f2;border:1px solid #fecaca;">
                <p class="font-semibold">Complete your payment</p>
                <p class="text-sm text-gray-700 mt-1">
                    Your items are reserved until {{ $order->payment_expires_at?->format('g:i A') }}.
                    If you don't pay by then, the order is cancelled and the items go back on sale.
                </p>
                <form method="POST" action="{{ route('orders.pay', $order) }}" class="mt-3">
                    @csrf
                    <button class="bg-black text-white px-6 py-3 rounded">Pay {{ $order->total_formatted }} now</button>
                </form>
            </div>
        @endif

        @if ($paidByWallet && $order->status !== 'cancelled')
            <div class="mt-4 p-3 rounded text-sm" style="background:#f0fdf4;border:1px solid #bbf7d0;color:#166534;">
                ✓ {{ $isBuyer ? 'You paid' : 'Payment of' }} <strong>{{ $order->total_formatted }}</strong>
                {{ $isBuyer ? 'from your wallet.' : 'received.' }}
            </div>
        @elseif ($paid && $order->status !== 'cancelled')
            <div class="mt-4 p-3 rounded text-sm" style="background:#f0fdf4;border:1px solid #bbf7d0;color:#166534;">
                ✓ Payment of <strong>{{ $paid->amount_formatted }}</strong> received{{ $paid->channel ? ' by ' . $paid->channel : '' }}.
                @if ($isBuyer)
                    <span class="block text-xs mt-1">Reference: {{ $paid->reference }}</span>
                @endif
            </div>
        @endif

        {{-- The buyer still has to choose how to be refunded --}}
        @if ($isBuyer && $order->needs_refund_choice)
            <div class="mt-4 p-4 rounded" style="background:#fffbeb;border:1px solid #fde68a;">
                <p class="font-semibold">Choose how to get your money back</p>
                <p class="text-sm text-gray-700 mt-1">This order was cancelled. You paid {{ $order->paid_formatted }}.</p>
                <form method="POST" action="{{ route('orders.refund', $order) }}" class="mt-3 flex flex-wrap gap-3">
                    @csrf
                    <button name="refund_method" value="wallet" class="bg-black text-white px-5 py-2 rounded">Add to my wallet (instant)</button>
                    <button name="refund_method" value="card" class="px-5 py-2 rounded border bg-white">Refund to my card or bank</button>
                </form>
                <p class="text-xs text-gray-600 mt-2">
                    Wallet credit is instant and can pay for any order here. A card or bank refund goes through Paystack and can take a few days.
                </p>
            </div>
        @endif

        @if ($order->refund_method === 'wallet')
            <div class="mt-4 p-3 rounded text-sm" style="background:#f0fdf4;border:1px solid #bbf7d0;color:#166534;">
                @if ($isBuyer)
                    ✓ {{ $order->paid_formatted }} was added to your wallet.
                    <a href="{{ route('wallet.index') }}" class="underline">View wallet</a>
                @else
                    The buyer was refunded {{ $order->paid_formatted }} as wallet credit.
                @endif
            </div>
                @elseif ($cardRefund && $cardRefund->refund_badge)
            <div class="mt-4 p-3 rounded text-sm" style="{{ $cardRefund->refund_badge['style'] }}">
                @switch($cardRefund->refund_status)
                    @case('pending')
                    @case('processing')
                        Your refund of {{ $cardRefund->amount_formatted }} is on its way. Paystack is processing it.
                        @break
                    @case('processed')
                        ✓ Your refund of {{ $cardRefund->amount_formatted }} was processed. Banks can take up to 10 business days to show it.
                        @break
                    @case('needs_attention')
                        We need a little more information to finish your refund. Our team will contact you.
                        @break
                    @default
                        We could not send your refund automatically. Our team is handling it and may add the amount to your wallet.
                @endswitch
            </div>
        @endif

        @if ($order->ready_label && in_array($order->status, ['pending', 'confirmed', 'shipped'], true))
            <div class="mt-4 p-3 rounded text-sm" style="background:#eff6ff;border:1px solid #bfdbfe;color:#1e3a8a;">
                ⏱ This order should be ready <strong>{{ $order->ready_label }}</strong>.
                @if ($order->delivery_method === 'delivery')
                    <span class="block text-xs mt-1" style="color:#1d4ed8;">Delivery time is extra and agreed with the seller.</span>
                @endif
            </div>
        @endif

        @php
            $heldNow = $order->paid_at && in_array($order->status, ['pending', 'confirmed', 'shipped'], true);
            $feePercent = rtrim(rtrim(number_format(\App\Support\Commission::percent(), 2), '0'), '.');
        @endphp

        @if ($heldNow)
            <div class="mt-4 p-3 rounded text-sm" style="background:#f5f3ff;border:1px solid #ddd6fe;color:#4c1d95;">
                🔒
                @if ($isBuyer)
                    Your payment is held safely. It is only released to the seller when you tap <strong>I received it</strong>.
                    @if ($order->auto_release_at)
                        If you don't respond, it is released automatically on <strong>{{ $order->auto_release_at->format('jS \o\f F') }}</strong>.
                    @endif
                @else
                    The buyer's payment is held. It is released to you when they confirm delivery{{ $order->auto_release_at ? ', or automatically on ' . $order->auto_release_at->format('jS \o\f F') : '' }}.
                    You will receive <strong>{{ \App\Support\Money::naira($order->estimated_earning_kobo) }}</strong> after our {{ $feePercent }}% fee.
                @endif
            </div>
        @elseif ($order->status === 'completed' && $order->released_at)
            <div class="mt-4 p-3 rounded text-sm" style="background:#f0fdf4;border:1px solid #bbf7d0;color:#166534;">
                @if ($isSeller)
                    ✓ Released to you: <strong>{{ \App\Support\Money::naira((int) $order->seller_earning_kobo) }}</strong>
                    ({{ $order->paid_formatted }} less a {{ \App\Support\Money::naira((int) $order->commission_kobo) }} fee).
                    <a href="{{ route('earnings.index') }}" class="underline">View earnings</a>
                @else
                    ✓ Your payment was released to the seller on {{ $order->released_at->format('j M Y') }}{{ $order->completion_type === 'auto' ? ' automatically' : '' }}.
                @endif
            </div>
        @endif

        <div class="flex items-center gap-3 bg-white border rounded-lg p-3 mt-4">
            @if ($thumb)
                <img src="{{ $thumb->thumb_url }}" alt=""
                     style="width:64px;height:64px;min-width:64px;object-fit:cover;border-radius:6px;">
            @else
                <div style="width:64px;height:64px;min-width:64px;border-radius:6px;background:#e5e7eb;"></div>
            @endif
            <div class="min-w-0">
                @if ($order->listing)
                    <a href="{{ route('listings.show', $order->listing) }}" class="font-medium underline truncate block">{{ $order->listing_title }}</a>
                @else
                    <p class="font-medium truncate">{{ $order->listing_title }}</p>
                    <p class="text-xs text-gray-500">This listing no longer exists.</p>
                @endif
                <p class="text-sm text-gray-600">{{ $order->quantity }} × {{ $order->unit_price_formatted }}</p>
                <p class="font-semibold">Total: {{ $order->total_formatted }}</p>
            </div>
        </div>

        <div class="bg-white border rounded-lg p-4 mt-4 space-y-1 text-sm">
            <h2 class="font-semibold text-base mb-1">{{ $isPickup ? 'Pickup' : 'Delivery' }} details</h2>
            <p><span class="text-gray-500">Name:</span> {{ $order->recipient_name }}</p>
            <p><span class="text-gray-500">Phone:</span> {{ $order->phone }}</p>
            @unless ($isPickup)
                <p><span class="text-gray-500">Address:</span> {{ $order->address }}, {{ $order->city }}</p>
            @endunless
            @if ($order->note)
                <p class="whitespace-pre-line"><span class="text-gray-500">Note:</span> {{ $order->note }}</p>
            @endif
        </div>

        <div class="bg-white border rounded-lg p-4 mt-4 text-sm">
            <h2 class="font-semibold text-base mb-1">{{ $isBuyer ? 'Seller' : 'Buyer' }}</h2>
            <a href="{{ route('members.show', $other) }}" class="underline">{{ $other->display_name }}</a>

            @if ($isBuyer && $listingOpen)
                <form method="POST" action="{{ route('conversations.start', $order->listing) }}" class="mt-2">
                    @csrf
                    <button class="px-3 py-2 rounded border">✉ Message seller</button>
                </form>
            @endif
        </div>

        <div class="bg-white border rounded-lg p-4 mt-4">
            <h2 class="font-semibold mb-2">Progress</h2>
            <ul class="space-y-2 text-sm">
                @foreach ($steps as [$label, $date])
                    <li class="flex items-center gap-2 {{ $date ? '' : 'text-gray-400' }}">
                        <span>{{ $date ? '●' : '○' }}</span>
                        <span>{{ $label }}</span>
                        @if ($date)
                            <span class="text-gray-500">· {{ $date->format('j M, g:i A') }}</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>

        <div class="mt-4 flex flex-wrap gap-3">
            @if ($isSeller && $order->status === 'pending')
                <form method="POST" action="{{ route('orders.transition', [$order, 'confirm']) }}">
                    @csrf
                    <button class="bg-black text-white px-5 py-2 rounded">Confirm order</button>
                </form>
            @endif

            @if ($isSeller && $order->status === 'confirmed')
                <form method="POST" action="{{ route('orders.transition', [$order, 'ship']) }}">
                    @csrf
                    <button class="bg-black text-white px-5 py-2 rounded">{{ $isPickup ? 'Mark as ready for pickup' : 'Mark as shipped' }}</button>
                </form>
            @endif

            @if ($isBuyer && $order->status === 'shipped')
                <form method="POST" action="{{ route('orders.transition', [$order, 'receive']) }}" onsubmit="return confirm('Confirm that you received this item?')">
                    @csrf
                    <button class="bg-black text-white px-5 py-2 rounded">I received it</button>
                </form>
            @endif
        </div>

        @if (($isBuyer && in_array($order->status, ['awaiting_payment', 'pending'], true)) || ($isSeller && in_array($order->status, ['pending', 'confirmed'], true)))
            <form method="POST" action="{{ route('orders.transition', [$order, 'cancel']) }}"
                  class="mt-4 bg-white border rounded-lg p-4"
                  onsubmit="return confirm('Cancel this order? The item goes back in stock.')">
                @csrf

                @if ($cancelNeedsChoice)
                    <p class="text-sm font-medium mb-1">If you cancel, how do you want your {{ $order->paid_formatted }} back?</p>
                    <label class="flex items-center gap-2 py-1 text-sm">
                        <input type="radio" name="refund_method" value="wallet" required>
                        <span>Wallet credit (instant, spend it on any order here)</span>
                    </label>
                    <label class="flex items-center gap-2 py-1 text-sm">
                        <input type="radio" name="refund_method" value="card" required>
                        <span>Back to my card or bank (through Paystack, can take a few days)</span>
                    </label>
                @elseif ($paidByWallet && $isBuyer)
                    <p class="text-sm text-gray-600 mb-1">You paid from your wallet, so a cancelled order is refunded to your wallet.</p>
                @elseif ($isSeller && $order->status === 'pending')
                    <p class="text-sm text-gray-600 mb-1">If you decline, the buyer will be refunded.</p>
                @endif

                <button class="mt-2 px-5 py-2 rounded border text-red-700">
                    {{ $isSeller && $order->status === 'pending' ? 'Decline and cancel' : 'Cancel order' }}
                </button>
            </form>
        @endif
    </div>
</x-public-layout>