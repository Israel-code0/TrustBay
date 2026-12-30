<x-public-layout title="Wallet">
    <div class="max-w-2xl mx-auto">
        <h1 class="text-2xl font-bold mb-4">Wallet</h1>

        <div class="bg-white border rounded-lg p-6 mb-4">
            <p class="text-sm text-gray-600">Available balance</p>
            <p class="text-3xl font-semibold mt-1">₦{{ number_format($balance / 100, 2) }}</p>
            <p class="text-xs text-gray-500 mt-3">
                Wallet credit can be used to pay for orders on {{ config('app.name') }}. It can't be withdrawn to a bank account yet.
            </p>
        </div>

        <h2 class="font-semibold mb-2">History</h2>

        @forelse ($entries as $entry)
            <div class="flex items-center justify-between gap-3 bg-white border rounded-lg p-3 mb-2 text-sm">
                <div class="min-w-0">
                    <p class="font-medium truncate">{{ $entry->description }}</p>
                    <p class="text-xs text-gray-500">
                        {{ $entry->created_at->format('j M Y, g:i A') }}
                        @if ($entry->order)
                            · <a href="{{ route('orders.show', $entry->order) }}" class="underline">{{ $entry->order->order_number }}</a>
                        @endif
                    </p>
                </div>
                <p class="font-semibold whitespace-nowrap {{ $entry->amount < 0 ? 'text-gray-700' : 'text-green-700' }}">
                    {{ $entry->amount_formatted }}
                </p>
            </div>
        @empty
            <div class="bg-white border rounded-lg p-8 text-center text-gray-600">
                Nothing here yet. If a paid order is cancelled, you can choose to get a refund as wallet credit.
            </div>
        @endforelse

        <div class="mt-4">{{ $entries->links() }}</div>
    </div>
</x-public-layout>