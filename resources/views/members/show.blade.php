<x-public-layout :title="$member->name">
    <div class="mb-6">
        <h1 class="text-2xl font-bold">{{ $member->name }}</h1>
        <p class="text-sm text-gray-600">Member since {{ $member->created_at->format('F Y') }}</p>
        @if ($isOwner)
            <a href="{{ route('listings.create') }}" class="inline-block mt-3 bg-black text-white px-4 py-2 rounded">New listing</a>
        @endif
    </div>

    @if ($listings->isEmpty())
        <p class="text-gray-600">No listings yet.</p>
    @else
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            @foreach ($listings as $listing)
                <div class="bg-white rounded-lg overflow-hidden border">
                    <a href="{{ route('listings.show', $listing) }}">
                        @if ($listing->images->first())
                            <img src="{{ asset('storage/' . $listing->images->first()->path) }}" alt="{{ $listing->title }}" class="w-full h-40 object-cover" loading="lazy">
                        @else
                            <div class="w-full h-40 bg-gray-200"></div>
                        @endif
                        <div class="p-3">
                            <p class="font-semibold">{{ $listing->price_formatted }}</p>
                            <p class="text-sm truncate">{{ $listing->title }}</p>
                            @if ($isOwner)
                                <span class="inline-block mt-1 text-xs px-2 py-0.5 rounded {{ $listing->status === 'active' ? 'bg-green-100 text-green-800' : 'bg-gray-200 text-gray-700' }}">
                                    {{ ucfirst($listing->status) }}
                                </span>
                            @endif
                        </div>
                    </a>
                    @if ($isOwner)
                        <div class="px-3 pb-3">
                            <a href="{{ route('listings.edit', $listing) }}" class="text-sm underline">Edit</a>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
        <div class="mt-6">{{ $listings->links() }}</div>
    @endif
</x-public-layout>