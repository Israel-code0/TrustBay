<x-public-layout :title="$listing->title">
    <div class="grid md:grid-cols-2 gap-6">
        <div>
            @forelse ($listing->images as $image)
                <img src="{{ asset('storage/' . $image->path) }}" alt="{{ $listing->title }}"
                     class="w-full rounded-lg mb-3 {{ $listing->is_sold_out ? 'grayscale opacity-60' : '' }}">
            @empty
                <div class="w-full h-64 bg-gray-200 rounded-lg"></div>
            @endforelse
        </div>

        <div>
            <h1 class="text-2xl font-bold">{{ $member->display_name }}</h1>
            @if ($member->business_name)
                <p class="text-sm text-gray-600">{{ $member->name }}</p>
            @endif

            <p class="text-3xl font-semibold mt-2">{{ $listing->price_formatted }}</p>

            @if ($listing->is_sold_out)
                <span class="inline-block mt-2 bg-red-600 text-white text-sm font-semibold px-3 py-1 rounded">Out of stock</span>
            @else
                <p class="text-sm text-gray-600 mt-1">{{ $listing->quantity }} available</p>
            @endif

            <p class="text-sm text-gray-600 mt-2">
                {{ ucfirst(str_replace('_', ' ', $listing->condition)) }} · {{ $listing->city }} · {{ $listing->category->name }}
            </p>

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
                    @if ($listing->is_sold_out)
                        <button disabled class="mt-6 bg-gray-300 text-gray-600 px-6 py-3 rounded">Out of stock</button>
                    @else
                        <button disabled class="mt-6 bg-gray-300 text-gray-600 px-6 py-3 rounded">Buy now (coming next)</button>
                    @endif
                @endif
            @else
                @if ($listing->is_sold_out)
                    <button disabled class="mt-6 bg-gray-300 text-gray-600 px-6 py-3 rounded">Out of stock</button>
                @else
                    <a href="{{ route('login') }}" class="inline-block mt-6 bg-black text-white px-6 py-3 rounded">Log in to buy</a>
                @endif
            @endauth
        </div>
    </div>
</x-public-layout>