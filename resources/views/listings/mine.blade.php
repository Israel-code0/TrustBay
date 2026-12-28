<x-public-layout title="My listings">
    <div class="flex items-center justify-between mb-4">
        <h1 class="text-2xl font-bold">My listings</h1>
        <a href="{{ route('listings.create') }}" class="bg-black text-white px-4 py-2 rounded">New listing</a>
    </div>

    @forelse ($listings as $listing)
        <a href="{{ route('listings.show', $listing) }}" class="flex items-center gap-4 bg-white border rounded-lg p-3 mb-3 hover:shadow">
            @if ($listing->images->first())
                <img src="{{ asset('storage/' . $listing->images->first()->path) }}" class="w-16 h-16 object-cover rounded" alt="">
            @else
                <div class="w-16 h-16 bg-gray-200 rounded"></div>
            @endif
            <div>
                <p class="font-medium">{{ $listing->title }}</p>
                <p class="text-sm text-gray-600">{{ $listing->price_formatted }} · {{ $listing->status }}</p>
            </div>
        </a>
    @empty
        <p class="text-gray-600">You haven't listed anything yet.</p>
    @endforelse
</x-public-layout>