<x-public-layout :title="$listing->title">
    @if ($listing->status === 'removed')
        <div class="mb-4 p-3 bg-red-100 text-red-800 rounded">
            This listing was removed by a moderator and is not visible to buyers.
        </div>
    @endif

    <div class="grid md:grid-cols-2 gap-6">
        <div>
            <x-image-slider :images="$listing->images" :alt="$listing->title" :dimmed="$listing->is_sold_out" />
        </div>

        <div>
            <h1 class="text-2xl font-bold">{{ $listing->title }}</h1>

            <p class="text-3xl font-semibold mt-2">{{ $listing->price_formatted }}</p>

            <p class="mt-2 font-semibold {{ $listing->stock_color }}">
                {{ $listing->stock_label }}
                @if (! $listing->is_sold_out && $listing->quantity <= 3)
                    <span class="font-normal">· order soon</span>
                @endif
            </p>

            @if ($savedCount > 0)
                <p class="text-sm text-gray-500 mt-1">♥ {{ $savedCount }} {{ \Illuminate\Support\Str::plural('person', $savedCount) }} saved this</p>
            @endif

            <p class="text-sm text-gray-600 mt-2">
                {{ ucfirst(str_replace('_', ' ', $listing->condition)) }} · {{ $listing->city }} · {{ $listing->category->name }}
            </p>

            @unless ($listing->is_sold_out)
                <p class="text-sm text-gray-600 mt-2">⏱ Ready time: <strong>{{ $listing->ready_label }}</strong></p>
            @endunless

            <p class="mt-4 whitespace-pre-line">{{ $listing->description }}</p>

            <p class="mt-4 text-sm text-gray-600">
                Listed by <a href="{{ route('members.show', $listing->seller) }}" class="underline font-medium">{{ $listing->seller->display_name }}</a>
                @if ($listing->seller->business_name)
                    <span class="text-gray-500">({{ $listing->seller->name }})</span>
                @endif
            </p>

            @auth
                @if (auth()->id() === $listing->seller_id)
                    <a href="{{ route('listings.edit', $listing) }}" class="inline-block mt-6 bg-black text-white px-5 py-2 rounded">Edit listing</a>

                    <form method="POST" action="{{ route('listings.destroy', $listing) }}" onsubmit="return confirm('Delete this listing?')" class="mt-3">
                        @csrf
                        @method('DELETE')
                        <button class="text-red-600 underline">Delete listing</button>
                    </form>
                @else
                    <div class="mt-6 flex flex-wrap items-center gap-3">
                        @if ($listing->is_sold_out)
                            <button disabled class="bg-gray-300 text-gray-600 px-6 py-3 rounded">Out of stock</button>
                        @else
                            <form method="GET" action="{{ route('orders.create', $listing) }}" class="flex items-center gap-2">
                                <input type="number" name="quantity" value="1" min="1" max="{{ $listing->quantity }}"
                                       aria-label="Quantity" style="width:80px;" class="rounded border-gray-300">
                                <button class="bg-black text-white px-6 py-3 rounded">Buy now</button>
                            </form>
                        @endif

                        <form method="POST" action="{{ route('conversations.start', $listing) }}">
                            @csrf
                            <button type="submit" class="px-4 py-3 rounded border text-gray-700">✉ Message seller</button>
                        </form>

                        <form method="POST" action="{{ route('favorites.toggle', $listing) }}">
                            @csrf
                            <button type="submit" class="px-4 py-3 rounded border {{ $isSaved ? 'text-red-600 border-red-300 bg-red-50' : 'text-gray-700' }}">
                                {{ $isSaved ? '♥ Saved' : '♡ Save' }}
                            </button>
                        </form>
                    </div>

                    <p class="mt-4 text-sm">
                        <a href="{{ route('reports.listing.create', $listing) }}" class="text-gray-500 underline">⚑ Report this listing</a>
                    </p>
                @endif
            @else
                <div class="mt-6 flex flex-wrap items-center gap-3">
                    @if ($listing->is_sold_out)
                        <button disabled class="bg-gray-300 text-gray-600 px-6 py-3 rounded">Out of stock</button>
                    @else
                        <a href="{{ route('login') }}" class="inline-block bg-black text-white px-6 py-3 rounded">Log in to buy</a>
                    @endif
                    <a href="{{ route('login') }}" class="px-4 py-3 rounded border text-gray-700">✉ Message seller</a>
                    <a href="{{ route('login') }}" class="px-4 py-3 rounded border text-gray-700">♡ Save</a>
                </div>
            @endauth
        </div>
    </div>
</x-public-layout>