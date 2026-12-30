<x-public-layout title="Admin: Orders">
    <x-admin-nav />

    <h1 class="text-2xl font-bold mb-4">All orders</h1>

    @php
       $tabs = [
            'all' => ['All', $counts->all_count],
            'awaiting_payment' => ['Awaiting payment', $counts->awaiting_payment],
            'pending' => ['Paid, awaiting seller', $counts->pending],
            'confirmed' => ['Confirmed', $counts->confirmed],
            'shipped' => ['Shipped', $counts->shipped],
            'completed' => ['Completed', $counts->completed],
            'declined' => ['Declined by seller', $counts->declined],
            'cancelled' => ['Cancelled by buyer', $counts->cancelled],
            'expired' => ['Expired (unpaid)', $counts->expired],
            'overdue' => ['Overdue', $counts->overdue],
        ];
    @endphp

    <div class="flex flex-wrap gap-2 mb-4 text-sm">
        @foreach ($tabs as $key => [$label, $count])
            <a href="{{ route('admin.orders', array_merge(request()->except('page'), ['status' => $key])) }}"
               class="px-3 py-1 rounded border {{ $status === $key ? 'bg-black text-white' : 'bg-white' }}">
                {{ $label }}
                <span class="{{ $key === 'overdue' && $count > 0 && $status !== $key ? 'text-red-700 font-semibold' : 'opacity-70' }}">({{ (int) $count }})</span>
            </a>
        @endforeach
    </div>

    <form method="GET" action="{{ route('admin.orders') }}" class="bg-white border rounded-lg p-3 mb-4 grid grid-cols-1 md:grid-cols-5 gap-2 text-sm">
        <input type="hidden" name="status" value="{{ $status }}">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Order no., item, name, email, phone"
               class="md:col-span-2 rounded border-gray-300">
        <input type="date" name="from" value="{{ request('from') }}" class="rounded border-gray-300" aria-label="From date">
        <input type="date" name="to" value="{{ request('to') }}" class="rounded border-gray-300" aria-label="To date">
        <div class="flex gap-2">
            <button class="bg-black text-white px-4 py-2 rounded">Filter</button>
            @if (request()->hasAny(['q', 'from', 'to']))
                <a href="{{ route('admin.orders', ['status' => $status]) }}" class="underline self-center">Clear</a>
            @endif
        </div>
    </form>

    <p class="text-sm text-gray-600 mb-2">
        {{ $orders->total() }} {{ \Illuminate\Support\Str::plural('order', $orders->total()) }} in this view
        · value excluding cancelled: <strong>₦{{ number_format((float) $value, 2) }}</strong>
    </p>

    @if ($orders->isEmpty())
        <div class="bg-white border rounded-lg p-8 text-center text-gray-600">No orders match this view.</div>
    @else
        <div class="bg-white border rounded-lg overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="text-left text-gray-500 border-b">
                    <tr>
                        <th class="p-3">Order</th>
                        <th class="p-3">Placed</th>
                        <th class="p-3">Item</th>
                        <th class="p-3">Buyer</th>
                        <th class="p-3">Seller</th>
                        <th class="p-3">Total</th>
                        <th class="p-3">Status</th>
                        <th class="p-3">Refund</th>
                        <th class="p-3">Ready by</th>
                        <th class="p-3"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($orders as $order)
                        <tr class="border-b last:border-0">
                            <td class="p-3 whitespace-nowrap font-medium">{{ $order->order_number }}</td>
                            <td class="p-3 whitespace-nowrap">{{ $order->created_at->format('j M Y, g:i A') }}</td>
                            <td class="p-3">{{ \Illuminate\Support\Str::limit($order->listing_title, 30) }} × {{ $order->quantity }}</td>
                            <td class="p-3">{{ $order->buyer->display_name }}</td>
                            <td class="p-3">{{ $order->seller->display_name }}</td>
                            <td class="p-3 whitespace-nowrap">{{ $order->total_formatted }}</td>
                            <td class="p-3 whitespace-nowrap">
                                <span class="text-xs px-2 py-0.5 rounded" style="{{ $order->status_style }}">{{ $order->admin_status_label }}</span>
                            </td>
                            <td class="p-3 whitespace-nowrap">
                                @if ($order->refund_state)
                                    <span class="text-xs px-2 py-0.5 rounded" style="{{ $order->refund_state['style'] }}">{{ $order->refund_state['label'] }}</span>
                                @else
                                    <span class="text-gray-400">-</span>
                                @endif
                            </td>
                            <td class="p-3 whitespace-nowrap {{ $order->is_overdue ? 'text-red-700 font-medium' : '' }}">
                                {{ $order->ready_to ? $order->ready_to->format('j M') : '-' }}
                                @if ($order->is_overdue) (overdue) @endif
                            </td>
                            <td class="p-3"><a href="{{ route('admin.orders.show', $order) }}" class="underline">View</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-6">{{ $orders->links() }}</div>
    @endif
</x-public-layout>