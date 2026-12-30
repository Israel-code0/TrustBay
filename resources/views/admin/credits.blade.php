<x-public-layout title="Admin: Credits">
    <x-admin-nav />

    <h1 class="text-2xl font-bold mb-1">Wallet credits</h1>
    <p class="text-sm text-gray-600 mb-4">
        Give a user wallet credit, for example as a goodwill gesture or a launch offer.
        This is real money you are giving away, because wallet credit pays for orders and the sellers earn from them.
    </p>

    @if ($errors->any())
        <div class="mb-4 p-3 bg-red-100 text-red-800 rounded text-sm">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('admin.credits.store') }}"
          class="bg-white border rounded-lg p-4 mb-6 grid grid-cols-1 md:grid-cols-2 gap-3 max-w-3xl"
          onsubmit="return confirm('Credit this wallet? This cannot be undone.')">
        @csrf
        <input type="hidden" name="request_id" value="{{ \Illuminate\Support\Str::uuid() }}">

        <div>
            <label class="block text-sm font-medium">User's email</label>
            <input type="email" name="email" value="{{ old('email') }}" required class="w-full rounded border-gray-300">
        </div>
        <div>
            <label class="block text-sm font-medium">Amount (₦, up to {{ number_format($max) }})</label>
            <input type="number" name="amount" step="0.01" min="1" max="{{ $max }}" value="{{ old('amount') }}" required class="w-full rounded border-gray-300">
        </div>
        <div class="md:col-span-2">
            <label class="block text-sm font-medium">Reason (kept on record)</label>
            <input type="text" name="reason" value="{{ old('reason') }}" minlength="5" maxlength="300" required
                   placeholder="e.g. Apology for a late delivery on ORD-ABC123" class="w-full rounded border-gray-300">
        </div>
        <div class="md:col-span-2">
            <button class="bg-black text-white px-5 py-2 rounded">Credit wallet</button>
        </div>
    </form>

    <p class="text-sm mb-2">Total given so far: <strong>{{ \App\Support\Money::naira($totalGiven) }}</strong></p>

    @forelse ($credits as $credit)
        <div class="bg-white border rounded-lg p-3 mb-2 text-sm">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="font-medium">{{ $credit->user->display_name }} <span class="text-gray-500 font-normal">({{ $credit->user->email }})</span></p>
                <p class="font-semibold text-green-700">{{ $credit->amount_formatted }}</p>
            </div>
            <p class="text-xs text-gray-600 mt-1">{{ $credit->reason }}</p>
            <p class="text-xs text-gray-500">
                By {{ $credit->creator?->display_name ?? 'unknown' }} · {{ $credit->created_at->format('j M Y, g:i A') }}
            </p>
        </div>
    @empty
        <div class="bg-white border rounded-lg p-6 text-center text-sm text-gray-600">No credits given yet.</div>
    @endforelse

    <div class="mt-4">{{ $credits->links() }}</div>
</x-public-layout>