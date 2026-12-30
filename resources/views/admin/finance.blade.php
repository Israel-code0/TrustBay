<x-public-layout title="Admin: Finance">
    <x-admin-nav />

    @php $money = fn (int $kobo) => \App\Support\Money::naira($kobo); @endphp

    <h1 class="text-2xl font-bold mb-1">Finance</h1>
    <p class="text-sm text-gray-600 mb-4">Where the money is, according to the ledger. Test mode: none of this is real money yet.</p>

    <div class="grid grid-cols-2 md:grid-cols-3 gap-3 mb-6">
        @foreach ($cards as [$label, $value, $help])
            <div class="bg-white border rounded-lg p-4">
                <p class="text-xs text-gray-500">{{ $label }}</p>
                <p class="text-xl font-semibold mt-1">{{ $money($value) }}</p>
                <p class="text-xs text-gray-500 mt-1">{{ $help }}</p>
            </div>
        @endforeach
    </div>

    <h2 class="font-semibold mb-2">Checks</h2>
    <div class="bg-white border rounded-lg overflow-x-auto mb-2">
        <table class="w-full text-sm">
            <thead class="text-left text-gray-500 border-b">
                <tr>
                    <th class="p-3">Check</th>
                    <th class="p-3">Ledger</th>
                    <th class="p-3">Expected</th>
                    <th class="p-3">Result</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($checks as [$label, $ledgerValue, $expected, $help])
                    @php $ok = $ledgerValue === $expected; @endphp
                    <tr class="border-b last:border-0 {{ $ok ? '' : 'bg-red-50' }}">
                        <td class="p-3">
                            <p class="font-medium">{{ $label }}</p>
                            <p class="text-xs text-gray-500">{{ $help }}</p>
                        </td>
                        <td class="p-3 whitespace-nowrap">{{ $money($ledgerValue) }}</td>
                        <td class="p-3 whitespace-nowrap">{{ $money($expected) }}</td>
                        <td class="p-3 whitespace-nowrap">
                            @if ($ok)
                                <span class="text-xs px-2 py-0.5 rounded" style="background:#dcfce7;color:#166534;">OK</span>
                            @else
                                <span class="text-xs px-2 py-0.5 rounded" style="background:#fee2e2;color:#991b1b;">Mismatch: {{ $money($ledgerValue - $expected) }}</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <p class="text-xs text-gray-500 mb-6">
        A mismatch right after upgrading usually means old test orders from before the ledger existed.
        Run <code>php artisan money:reset-test</code> once to start clean. A mismatch later means something needs investigating.
    </p>

    <h2 class="font-semibold mb-2">Recent ledger transactions</h2>
    @forelse ($transactions as $txn)
        <div class="bg-white border rounded-lg p-3 mb-2 text-sm">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="font-medium">{{ $txn->description }}</p>
                <p class="text-xs text-gray-500">{{ $txn->created_at->format('j M, g:i A') }}</p>
            </div>
            <p class="text-xs text-gray-500">
                {{ str_replace('_', ' ', $txn->type) }}
                @if ($txn->order)
                    · <a href="{{ route('admin.orders.show', $txn->order) }}" class="underline">{{ $txn->order->order_number }}</a>
                @endif
            </p>
            <div class="flex flex-wrap gap-x-4 gap-y-1 mt-2 text-xs">
                @foreach ($txn->entries as $entry)
                    <span class="{{ $entry->amount < 0 ? 'text-red-700' : 'text-green-700' }}">
                        {{ $entry->account_label }}@if ($entry->user) ({{ $entry->user->display_name }})@endif:
                        {{ $entry->amount > 0 ? '+' : '' }}{{ $money($entry->amount) }}
                    </span>
                @endforeach
            </div>
        </div>
    @empty
        <div class="bg-white border rounded-lg p-6 text-center text-sm text-gray-600">No ledger records yet.</div>
    @endforelse
</x-public-layout>