<x-public-layout title="Earnings">
    @php
        $money = fn (int $kobo) => \App\Support\Money::naira($kobo);
        $feePercent = rtrim(rtrim(number_format(\App\Support\Commission::percent(), 2), '0'), '.');
    @endphp

    <div class="max-w-3xl mx-auto">
        <h1 class="text-2xl font-bold mb-4">Earnings</h1>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-4">
            <div class="bg-white border rounded-lg p-4">
                <p class="text-xs text-gray-500">Available</p>
                <p class="text-2xl font-semibold mt-1 text-green-700">{{ $money($available) }}</p>
                <p class="text-xs text-gray-500 mt-1">Released to you after delivery.</p>
            </div>
            <div class="bg-white border rounded-lg p-4">
                <p class="text-xs text-gray-500">On hold</p>
                <p class="text-2xl font-semibold mt-1">{{ $money($onHold) }}</p>
                <p class="text-xs text-gray-500 mt-1">Paid orders waiting for delivery.</p>
            </div>
            <div class="bg-white border rounded-lg p-4">
                <p class="text-xs text-gray-500">Earned in total</p>
                <p class="text-2xl font-semibold mt-1">{{ $money($lifetime) }}</p>
                <p class="text-xs text-gray-500 mt-1">After {{ $money($fees) }} in fees.</p>
            </div>
        </div>

        <p class="text-xs text-gray-500 mb-6">
            A {{ $feePercent }}% fee is taken from each completed sale. Withdrawals to your bank account are coming in the next update.
        </p>

        <h2 class="font-semibold mb-2">Orders on hold</h2>

        @forelse ($held as $order)
            <a href="{{ route('orders.show', $order) }}" class="flex items-center justify-between gap-3 bg-white border rounded-lg p-3 mb-2 text-sm hover:shadow">
                <div class="min-w-0">
                    <p class="font-medium truncate">{{ $order->listing_title }}</p>
                    <p class="text-xs text-gray-500">
                        {{ $order->order_number }} · {{ $order->status_label }}
                        @if ($order->auto_release_at)
                            · released by {{ $order->auto_release_at->format('j M') }} if the buyer does nothing
                        @endif
                    </p>
                </div>
                <p class="font-semibold whitespace-nowrap">{{ $money($order->estimated_earning_kobo) }}</p>
            </a>
        @empty
            <div class="bg-white border rounded-lg p-6 text-center text-sm text-gray-600 mb-2">Nothing on hold right now.</div>
        @endforelse

        <h2 class="font-semibold mt-6 mb-2">History</h2>

        @forelse ($entries as $entry)
            <div class="flex items-center justify-between gap-3 bg-white border rounded-lg p-3 mb-2 text-sm">
                <div class="min-w-0">
                    <p class="font-medium truncate">{{ $entry->transaction->description }}</p>
                    <p class="text-xs text-gray-500">
                        {{ $entry->created_at->format('j M Y, g:i A') }}
                        @if ($entry->transaction->order)
                            · <a href="{{ route('orders.show', $entry->transaction->order) }}" class="underline">{{ $entry->transaction->order->order_number }}</a>
                        @endif
                    </p>
                </div>
                <p class="font-semibold whitespace-nowrap {{ $entry->amount < 0 ? 'text-gray-700' : 'text-green-700' }}">
                    {{ $entry->amount > 0 ? '+' : '' }}{{ $money($entry->amount) }}
                </p>
            </div>
        @empty
            <div class="bg-white border rounded-lg p-6 text-center text-sm text-gray-600">
                Nothing yet. When a buyer confirms delivery, your earnings appear here.
            </div>
        @endforelse

        <div class="mt-4">{{ $entries->links() }}</div>
    </div>
</x-public-layout>