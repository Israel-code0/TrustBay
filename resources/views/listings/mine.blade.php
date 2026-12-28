<x-public-layout title="Selling">
    <div class="flex items-center justify-between mb-4">
        <h1 class="text-2xl font-bold">Selling</h1>
        <a href="{{ route('listings.create') }}" class="bg-black text-white px-4 py-2 rounded">New listing</a>
    </div>

    @forelse ($listings as $listing)
        <div class="flex items-center justify-between gap-4 bg-white border rounded-lg p-3 mb-3">
            <a href="{{ route('listings.show', $listing) }}" class="flex items-center gap-4 flex-1 min-w-0">
                @if ($listing->images->first())
                    <img src="{{ $listing->images->first()->thumb_url }}" alt=""
                         style="width:64px;height:64px;min-width:64px;object-fit:cover;border-radius:6px;"
                         class="{{ $listing->is_sold_out ? 'grayscale opacity-60' : '' }}">
                @else
                    <div style="width:64px;height:64px;min-width:64px;border-radius:6px;background:#e5e7eb;"></div>
                @endif
                <div class="min-w-0">
                    <p class="font-medium truncate">{{ $listing->title }}</p>
                    <p class="text-sm text-gray-600">{{ $listing->price_formatted }} · {{ ucfirst($listing->status) }}</p>
                    <p class="text-sm font-medium {{ $listing->stock_color }}">{{ $listing->stock_label }}</p>
                </div>
            </a>
            <a href="{{ route('listings.edit', $listing) }}" class="text-sm underline">Edit</a>
        </div>
    @empty
        <p class="text-gray-600">You haven't listed anything yet.</p>
    @endforelse
</x-public-layout>