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
        <x-listing-card :listing="$listing" :editable="$isOwner" />
    @endforeach
</div>
        <div class="mt-6">{{ $listings->links() }}</div>
    @endif
</x-public-layout>