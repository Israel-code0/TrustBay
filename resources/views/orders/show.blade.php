@php
    $other = $isBuyer ? $order->seller : $order->buyer;
    $thumb = $order->listing?->images->first();
    $isPickup = $order->delivery_method === 'pickup';
    $listingOpen = $order->listing && ! in_array($order->listing->status, ['hidden', 'removed'], true);

    $steps = [['Order placed', $order->created_at]];
    if ($order->status === 'cancelled') {
        $steps[] = ['Cancelled by the ' . $order->cancelled_by, $order->cancelled_at];
    } else {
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
            Test mode: no payment is taken yet. Online payment is coming soon.
        </div>

        @if ($errors->any())
            <div class="mt-4 p-3 bg-red-100 text-red-800 rounded">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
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

        @if ($order->ready_label && in_array($order->status, ['pending', 'confirmed', 'shipped'], true))
            <div class="mt-4 p-3 rounded text-sm" style="background:#eff6ff;border:1px solid #bfdbfe;color:#1e3a8a;">
                ⏱ This order should be ready <strong>{{ $order->ready_label }}</strong>.
                @if ($order->delivery_method === 'delivery')
                    <span class="block text-xs mt-1" style="color:#1d4ed8;">Delivery time is extra and agreed with the seller.</span>
                @endif
            </div>
        @endif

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

            @if (($isBuyer && $order->status === 'pending') || ($isSeller && in_array($order->status, ['pending', 'confirmed'], true)))
                <form method="POST" action="{{ route('orders.transition', [$order, 'cancel']) }}" onsubmit="return confirm('Cancel this order? The item goes back in stock.')">
                    @csrf
                    <button class="px-5 py-2 rounded border text-red-700">{{ $isSeller && $order->status === 'pending' ? 'Decline and cancel' : 'Cancel order' }}</button>
                </form>
            @endif
        </div>
    </div>
</x-public-layout>