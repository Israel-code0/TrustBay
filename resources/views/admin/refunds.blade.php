<x-public-layout title="Admin: Refunds">
    <x-admin-nav />

    <h1 class="text-2xl font-bold mb-4">Refunds</h1>

    @php
        $tabs = [
            'all' => 'All',
            'progress' => 'In progress',
            'success' => 'Successful',
            'failed' => 'Failed',
            'attention' => 'Needs attention',
            'waiting' => 'Waiting for buyer',
            'wallet' => 'Wallet credits',
        ];
    @endphp

    <div class="flex flex-wrap gap-2 mb-4 text-sm">
        @foreach ($tabs as $key => $label)
            @php $count = $counts[$key] ?? 0; @endphp
            <a href="{{ route('admin.refunds', ['status' => $key]) }}"
               class="px-3 py-1 rounded border {{ $status === $key ? 'bg-black text-white' : 'bg-white' }}">
                {{ $label }}
                <span class="{{ in_array($key, ['failed', 'attention'], true) && $count > 0 && $status !== $key ? 'text-red-700 font-semibold' : 'opacity-70' }}">({{ $count }})</span>
            </a>
        @endforeach
    </div>

    <p class="text-xs text-gray-500 mb-3">
        "Successful" means Paystack processed the refund (or the buyer was credited in the wallet).
        Banks can take up to 10 business days to show a card refund.
    </p>

    @if ($orders->isEmpty())
        <div class="bg-white border rounded-lg p-8 text-center text-gray-600">No refunds in this view.</div>
    @else
        <div class="bg-white border rounded-lg overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="text-left text-gray-500 border-b">
                    <tr>
                        <th class="p-3">Order</th>
                        <th class="p-3">Item</th>
                        <th class="p-3">Buyer</th>
                        <th class="p-3">Amount</th>
                        <th class="p-3">Refund</th>
                        <th class="p-3">Last update</th>
                        <th class="p-3"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($orders as $order)
                        @php
                            $state = $order->refund_state;
                            $payment = $order->payments->first(fn ($p) => $p->refund_status);
                            $updated = $payment?->refund_updated_at ?? $order->refunded_at ?? $order->cancelled_at;
                        @endphp
                        <tr class="border-b last:border-0 {{ ($state['kind'] ?? '') === 'failed' ? 'bg-red-50' : '' }}">
                            <td class="p-3 whitespace-nowrap font-medium">{{ $order->order_number }}</td>
                            <td class="p-3">{{ \Illuminate\Support\Str::limit($order->listing_title, 28) }}</td>
                            <td class="p-3">{{ $order->buyer->display_name }}</td>
                            <td class="p-3 whitespace-nowrap">{{ $order->paid_formatted }}</td>
                            <td class="p-3">
                                @if ($state)
                                    <span class="text-xs px-2 py-0.5 rounded whitespace-nowrap" style="{{ $state['style'] }}">{{ $state['label'] }}</span>
                                @endif
                            </td>
                            <td class="p-3 whitespace-nowrap">{{ $updated?->format('j M, g:i A') }}</td>
                            <td class="p-3"><a href="{{ route('admin.orders.show', $order) }}" class="underline">View</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-6">{{ $orders->links() }}</div>
    @endif
</x-public-layout>