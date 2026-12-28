@props(['listing', 'editable' => false])

<div class="bg-white rounded-lg overflow-hidden border {{ $listing->is_sold_out ? '' : 'hover:shadow' }}">
    <a href="{{ route('listings.show', $listing) }}">
        <div class="relative">
            @if ($listing->images->first())
                <img src="{{ asset('storage/' . $listing->images->first()->path) }}" alt="{{ $listing->title }}"
                     class="w-full h-40 object-cover {{ $listing->is_sold_out ? 'grayscale opacity-60' : '' }}" loading="lazy">
            @else
                <div class="w-full h-40 bg-gray-200"></div>
            @endif

            @if ($listing->is_sold_out)
                <span class="absolute top-2 left-2 bg-red-600 text-white text-xs font-semibold px-2 py-1 rounded">Out of stock</span>
            @elseif ($listing->quantity > 1 && $listing->quantity <= 3)
                <span class="absolute top-2 left-2 bg-amber-500 text-white text-xs font-semibold px-2 py-1 rounded">Only {{ $listing->quantity }} left</span>
            @endif
        </div>
        <div class="p-3">
            <p class="font-semibold {{ $listing->is_sold_out ? 'text-gray-400' : '' }}">{{ $listing->price_formatted }}</p>
            <p class="text-sm truncate">{{ $listing->title }}</p>
            <p class="text-xs text-gray-700 truncate mt-1">👤 {{ $listing->seller->display_name }}</p>
            <p class="text-xs text-gray-500">{{ $listing->city }}</p>
            @if ($editable)
                <span class="inline-block mt-1 text-xs px-2 py-0.5 rounded bg-gray-200 text-gray-700">{{ ucfirst($listing->status) }} · {{ $listing->quantity }} in stock</span>
            @endif
        </div>
    </a>
    @if ($editable)
        <div class="px-3 pb-3">
            <a href="{{ route('listings.edit', $listing) }}" class="text-sm underline">Edit</a>
        </div>
    @endif
</div>