@php
    $thumb = $order->listing?->images->first();
    $isPickup = $order->delivery_method === 'pickup';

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
    <x-admin-nav />

    <div class="max-w-3xl">
        <a href="{{ url()->previous() === url()->current() ? route('admin.orders') : route('admin.orders') }}" class="text-sm underline">← All orders</a>

        <div class="flex items-center justify-between gap-2 mt-2">
            <h1 class="text-2xl font-bold">{{ $order->order_number }}</h1>
            <span class="text-sm px-3 py-1 rounded" style="{{ $order->status_style }}">{{ $order->admin_status_label }}</span>
        </div>
        <p class="text-sm text-gray-600">Placed {{ $order->created_at->format('j M Y, g:i A') }}</p>

        @if ($order->is_overdue)
            <div class="mt-3 p-3 bg-red-100 text-red-800 rounded text-sm">
                This order is overdue. It was due {{ $order->ready_label }} and is still {{ strtolower($order->status_label) }}.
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
                    <a href="{{ route('listings.show', $order->listing) }}" class="font-medium underline">{{ $order->listing_title }}</a>
                    <p class="text-xs text-gray-500">Listing status: {{ $order->listing->status }}</p>
                @else
                    <p class="font-medium">{{ $order->listing_title }}</p>
                    <p class="text-xs text-gray-500">The listing was deleted. The order keeps a copy of what was bought.</p>
                @endif
                <p class="text-sm text-gray-600">{{ $order->quantity }} × {{ $order->unit_price_formatted }}</p>
                <p class="font-semibold">Total: {{ $order->total_formatted }}</p>
            </div>
        </div>

        <div class="grid md:grid-cols-2 gap-4 mt-4">
            @foreach ([['Buyer', $order->buyer, $buyerOpenReports], ['Seller', $order->seller, $sellerOpenReports]] as [$role, $person, $reports])
                <div class="bg-white border rounded-lg p-4 text-sm">
                    <h2 class="font-semibold text-base mb-1">{{ $role }}</h2>
                    <a href="{{ route('members.show', $person) }}" class="underline font-medium">{{ $person->display_name }}</a>
                    @if ($person->business_name) <span class="text-gray-500">({{ $person->name }})</span> @endif
                    <p class="text-gray-600">{{ $person->email }}</p>
                    <p class="text-gray-600">Member since {{ $person->created_at->format('M Y') }}</p>
                    @if ($reports > 0)
                        <p class="text-red-700 font-medium mt-1">{{ $reports }} open {{ \Illuminate\Support\Str::plural('report', $reports) }} against them</p>
                    @endif
                    @if ($person->suspended_at)
                        <p class="text-red-700 font-medium mt-1">Suspended</p>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="bg-white border rounded-lg p-4 mt-4 space-y-1 text-sm">
            <h2 class="font-semibold text-base mb-1">{{ $isPickup ? 'Pickup' : 'Delivery' }} details</h2>
            <p><span class="text-gray-500">Name:</span> {{ $order->recipient_name }}</p>
            <p><span class="text-gray-500">Phone:</span> {{ $order->phone }}</p>
            @unless ($isPickup)
                <p><span class="text-gray-500">Address:</span> {{ $order->address }}, {{ $order->city }}</p>
            @endunless
            @if ($order->note)
                <p class="whitespace-pre-line"><span class="text-gray-500">Buyer's note:</span> {{ $order->note }}</p>
            @endif
            <p><span class="text-gray-500">Promised ready:</span> {{ $order->ready_label ?? 'not recorded (older order)' }}</p>
        </div>

        <div class="bg-white border rounded-lg p-4 mt-4">
            <h2 class="font-semibold mb-2">Payments</h2>
            @forelse ($order->payments as $payment)
                <div class="text-sm border-b last:border-0 py-2">
                    <p>
                        <strong>{{ $payment->amount_formatted }}</strong> · {{ ucfirst($payment->status) }}
                        @if ($payment->channel) · {{ $payment->channel }} @endif
                    </p>
                    <p class="text-xs text-gray-500">Ref: {{ $payment->reference }} · {{ $payment->created_at->format('j M Y, g:i A') }}</p>
                    @if ($payment->gateway_response)
                        <p class="text-xs text-gray-500">{{ $payment->gateway_response }}</p>
                    @endif
                    @if ($payment->refund_status)
                        <p class="text-xs font-medium {{ $payment->refund_status === 'failed' ? 'text-red-700' : 'text-amber-700' }}">
                            Refund {{ $payment->refund_status === 'failed' ? 'FAILED: handle this in the Paystack dashboard' : 'requested' }}
                            @if ($payment->refund_note) ({{ $payment->refund_note }}) @endif
                        </p>
                    @endif
                </div>
            @empty
                <p class="text-sm text-gray-500">No payment records. This order was placed before online payments.</p>
            @endforelse
        </div>

        <div class="bg-white border rounded-lg p-4 mt-4">
            <h2 class="font-semibold mb-2">Timeline</h2>
            <ul class="space-y-2 text-sm">
                @foreach ($steps as [$label, $date])
                    <li class="flex items-center gap-2 {{ $date ? '' : 'text-gray-400' }}">
                        <span>{{ $date ? '●' : '○' }}</span>
                        <span>{{ $label }}</span>
                        @if ($date)
                            <span class="text-gray-500">· {{ $date->format('j M Y, g:i A') }}</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>

        <p class="text-xs text-gray-500 mt-4">
            This page is read-only. Your view of this order is recorded in the server log.
        </p>
    </div>
</x-public-layout>