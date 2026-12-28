@props(['listing', 'editable' => false])

@php
    $isOwner = auth()->id() === $listing->seller_id;
    $isFavorited = (bool) ($listing->is_favorited ?? false);
@endphp

<div class="relative bg-white rounded-lg overflow-hidden border {{ $listing->is_sold_out ? '' : 'hover:shadow' }}">
    @if (! $isOwner)
        <div class="absolute top-2 right-2 z-10">
            @auth
                <form method="POST" action="{{ route('favorites.toggle', $listing) }}">
                    @csrf
                    <button type="submit"
                            aria-label="{{ $isFavorited ? 'Remove from saved' : 'Save item' }}"
                            class="w-9 h-9 flex items-center justify-center rounded-full bg-white/90 shadow text-xl {{ $isFavorited ? 'text-red-600' : 'text-gray-500' }}">
                        {{ $isFavorited ? '♥' : '♡' }}
                    </button>
                </form>
            @else
                <a href="{{ route('login') }}" aria-label="Log in to save"
                   class="w-9 h-9 flex items-center justify-center rounded-full bg-white/90 shadow text-xl text-gray-500">♡</a>
            @endauth
        </div>
    @endif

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
            @endif
        </div>
        <div class="p-3">
            <p class="font-semibold {{ $listing->is_sold_out ? 'text-gray-400' : '' }}">{{ $listing->price_formatted }}</p>
            <p class="text-sm truncate">{{ $listing->title }}</p>
            <p class="text-xs font-medium mt-1 {{ $listing->stock_color }}">{{ $listing->stock_label }}</p>
            <p class="text-xs text-gray-700 truncate mt-1">👤 {{ $listing->seller->display_name }}</p>
            <p class="text-xs text-gray-500">{{ $listing->city }}</p>
            @if ($editable)
                <span class="inline-block mt-1 text-xs px-2 py-0.5 rounded bg-gray-200 text-gray-700">{{ ucfirst($listing->status) }}</span>
            @endif
        </div>
    </a>
    @if ($editable)
        <div class="px-3 pb-3">
            <a href="{{ route('listings.edit', $listing) }}" class="text-sm underline">Edit</a>
        </div>
    @endif
</div>