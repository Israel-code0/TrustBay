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
        @if ($order->refund_state)
            <div class="mt-3 p-3 rounded text-sm font-medium" style="{{ $order->refund_state['style'] }}">
                Refund status: {{ $order->refund_state['label'] }}
            </div>
        @endif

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
        <p class="text-xs text-gray-500 mb-2">
            Paid with: {{ $order->payment_method === 'wallet' ? 'wallet' : 'Paystack' }}
            @if ($order->refund_method) · Refund choice: {{ $order->refund_method }} @endif
        </p>

        @forelse ($order->payments as $payment)
            @php $badge = $payment->refund_badge; @endphp
            <div class="text-sm border-b last:border-0 py-2">
                <p>
                    <strong>{{ $payment->amount_formatted }}</strong> · {{ ucfirst($payment->status) }}
                    @if ($payment->channel) · {{ $payment->channel }} @endif
                </p>
                <p class="text-xs text-gray-500">Ref: {{ $payment->reference }} · {{ $payment->created_at->format('j M Y, g:i A') }}</p>
                @if ($payment->gateway_response)
                    <p class="text-xs text-gray-500">{{ $payment->gateway_response }}</p>
                @endif

                @if ($badge)
                    <div class="mt-2 p-3 rounded" style="{{ $badge['style'] }}">
                        <p class="font-semibold">{{ $badge['label'] }}</p>
                        <p class="text-xs mt-1">{{ $badge['help'] }}</p>
                        <p class="text-xs mt-2">
                            @if ($payment->refund_requested_at) Requested {{ $payment->refund_requested_at->format('j M, g:i A') }} @endif
                            @if ($payment->refund_updated_at) · Last update {{ $payment->refund_updated_at->format('j M, g:i A') }} @endif
                            @if ($payment->refund_expected_at && $badge['kind'] === 'progress') · Expected by {{ $payment->refund_expected_at->format('j M') }} @endif
                        </p>
                        @if ($payment->refund_note)
                            <p class="text-xs mt-1">Note: {{ $payment->refund_note }}</p>
                        @endif
                        @if ($payment->refund_reference)
                            <p class="text-xs mt-1">Refund ref: {{ $payment->refund_reference }}</p>
                        @else
                            <p class="text-xs mt-1">Created before tracking was added. Check this one in the Paystack dashboard.</p>
                        @endif
                    </div>

                    <div class="mt-2 flex flex-wrap gap-2">
                        @if ($payment->refund_reference && in_array($payment->refund_status, ['pending', 'processing', 'needs_attention', 'failed'], true))
                            <form method="POST" action="{{ route('admin.payments.sync-refund', $payment) }}">
                                @csrf
                                <button class="px-3 py-1 rounded border text-sm">Check status with Paystack</button>
                            </form>
                        @endif

                        @if ($payment->refund_status === 'failed')
                            <form method="POST" action="{{ route('admin.payments.retry-refund', $payment) }}"
                                onsubmit="return confirm('Send this card refund to Paystack again?')">
                                @csrf
                                <button class="px-3 py-1 rounded border text-sm">Retry card refund</button>
                            </form>

                            <form method="POST" action="{{ route('admin.payments.wallet-refund', $payment) }}"
                                onsubmit="return confirm('Credit the buyer\'s wallet instead of refunding the card?')">
                                @csrf
                                <button class="px-3 py-1 rounded border text-sm">Credit buyer's wallet instead</button>
                            </form>
                        @endif
                    </div>
                @endif
            </div>
        @empty
            <p class="text-sm text-gray-500">
                {{ $order->payment_method === 'wallet' ? 'This order was paid from the wallet.' : 'No payment records. This order was placed before online payments.' }}
            </p>
        @endforelse
    </div>

    @php
        $ledgerTxns = \App\Models\LedgerTransaction::with('entries.user')->where('order_id', $order->id)->oldest()->get();
    @endphp

    <div class="bg-white border rounded-lg p-4 mt-4">
        <h2 class="font-semibold mb-2">Money trail</h2>

        @if ($order->released_at)
            <p class="text-sm mb-2">
                Released {{ $order->released_at->format('j M Y, g:i A') }}
                ({{ $order->completion_type === 'auto' ? 'automatically' : 'buyer confirmed' }})
                · seller earned {{ \App\Support\Money::naira((int) $order->seller_earning_kobo) }}
                · commission {{ \App\Support\Money::naira((int) $order->commission_kobo) }}
            </p>
        @endif

        @forelse ($ledgerTxns as $txn)
            <div class="text-sm border-b last:border-0 py-2">
                <p class="font-medium">{{ $txn->description }}</p>
                <p class="text-xs text-gray-500">{{ $txn->created_at->format('j M Y, g:i A') }} · {{ str_replace('_', ' ', $txn->type) }}</p>
                <div class="flex flex-wrap gap-x-4 gap-y-1 mt-1 text-xs">
                    @foreach ($txn->entries as $entry)
                        <span class="{{ $entry->amount < 0 ? 'text-red-700' : 'text-green-700' }}">
                            {{ $entry->account_label }}@if ($entry->user) ({{ $entry->user->display_name }})@endif:
                            {{ $entry->amount > 0 ? '+' : '' }}{{ \App\Support\Money::naira($entry->amount) }}
                        </span>
                    @endforeach
                </div>
            </div>
        @empty
            <p class="text-sm text-gray-500">No ledger records for this order.</p>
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