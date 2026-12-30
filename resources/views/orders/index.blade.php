<x-public-layout title="Orders">
    <h1 class="text-2xl font-bold mb-4">Orders</h1>

    <div class="flex gap-2 mb-4 text-sm">
        <a href="{{ route('orders.index', ['tab' => 'buying']) }}"
           class="px-3 py-1 rounded border {{ $tab === 'buying' ? 'bg-black text-white' : 'bg-white' }}">
            My purchases
            @if ($refundChoices > 0)
                <span class="ml-1 bg-red-600 text-white text-xs rounded-full px-2 py-0.5">{{ $refundChoices }}</span>
            @endif
        </a>
        <a href="{{ route('orders.index', ['tab' => 'selling']) }}"
           class="px-3 py-1 rounded border {{ $tab === 'selling' ? 'bg-black text-white' : 'bg-white' }}">
            My sales
            @if ($pendingSales > 0)
                <span class="ml-1 bg-red-600 text-white text-xs rounded-full px-2 py-0.5">{{ $pendingSales }}</span>
            @endif
        </a>
    </div>

    @forelse ($orders as $order)
        @php $thumb = $order->listing?->images->first(); @endphp
        <a href="{{ route('orders.show', $order) }}" class="flex items-center gap-4 bg-white border rounded-lg p-3 mb-3 hover:shadow">
            @if ($thumb)
                <img src="{{ $thumb->thumb_url }}" alt=""
                     style="width:64px;height:64px;min-width:64px;object-fit:cover;border-radius:6px;">
            @else
                <div style="width:64px;height:64px;min-width:64px;border-radius:6px;background:#e5e7eb;"></div>
            @endif

            <div class="flex-1 min-w-0">
                <div class="flex items-center justify-between gap-2">
                    <p class="font-medium truncate">{{ $order->listing_title }}</p>
                    <span class="text-xs px-2 py-0.5 rounded whitespace-nowrap" style="{{ $order->status_style }}">{{ $order->status_label }}</span>
                </div>
                <p class="text-sm text-gray-600">
                    {{ $order->order_number }} · {{ $order->quantity }} × {{ $order->unit_price_formatted }} = <strong>{{ $order->total_formatted }}</strong>
                </p>
                <p class="text-xs text-gray-500">
                    {{ $tab === 'buying' ? 'Seller: ' . $order->seller->display_name : 'Buyer: ' . $order->buyer->display_name }}
                    · {{ $order->created_at->format('j M Y, g:i A') }}
                </p>
                @if ($tab === 'buying' && $order->needs_refund_choice)
                    <p class="text-xs font-medium mt-1" style="color:#b45309;">Choose how to get your refund</p>
                @endif
            </div>
        </a>
    @empty
        <div class="bg-white border rounded-lg p-8 text-center">
            <p class="text-gray-600">
                {{ $tab === 'buying' ? "You haven't bought anything yet." : "You haven't received any orders yet." }}
            </p>
            <a href="{{ route('listings.index') }}" class="inline-block mt-4 bg-black text-white px-4 py-2 rounded">Browse items</a>
        </div>
    @endforelse

    <div class="mt-6">{{ $orders->links() }}</div>
</x-public-layout>