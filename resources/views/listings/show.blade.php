<x-public-layout :title="$listing->title">
    <div class="grid md:grid-cols-2 gap-6">
        <div>
            @forelse ($listing->images as $image)
                <img src="{{ asset('storage/' . $image->path) }}" alt="{{ $listing->title }}" class="w-full rounded-lg mb-3">
            @empty
                <div class="w-full h-64 bg-gray-200 rounded-lg"></div>
            @endforelse
        </div>
        <div>
            <h1 class="text-2xl font-bold">{{ $listing->title }}</h1>
            <p class="text-3xl font-semibold mt-2">{{ $listing->price_formatted }}</p>
            <p class="text-sm text-gray-600 mt-1">
                {{ ucfirst(str_replace('_', ' ', $listing->condition)) }} · {{ $listing->city }} · {{ $listing->category->name }}
            </p>
            <p class="mt-4 whitespace-pre-line">{{ $listing->description }}</p>
            <p class="mt-4 text-sm text-gray-600">Sold by {{ $listing->seller->name }}</p>

            @auth
                @if (auth()->id() === $listing->seller_id)
                    <form method="POST" action="{{ route('listings.destroy', $listing) }}" onsubmit="return confirm('Delete this listing?')" class="mt-6">
                        @csrf
                        @method('DELETE')
                        <button class="text-red-600 underline">Delete listing</button>
                    </form>
                @else
                    <button disabled class="mt-6 bg-gray-300 text-gray-600 px-6 py-3 rounded">Buy now (coming next)</button>
                @endif
            @else
                <a href="{{ route('login') }}" class="inline-block mt-6 bg-black text-white px-6 py-3 rounded">Log in to buy</a>
            @endauth
        </div>
    </div>
</x-public-layout>