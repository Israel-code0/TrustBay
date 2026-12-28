<x-public-layout title="Saved items">
    <h1 class="text-2xl font-bold mb-4">Saved items</h1>

    @if ($listings->isEmpty())
        <div class="bg-white border rounded-lg p-8 text-center">
            <p class="text-gray-600">You haven't saved anything yet.</p>
            <a href="{{ route('listings.index') }}" class="inline-block mt-4 bg-black text-white px-4 py-2 rounded">Browse items</a>
        </div>
    @else
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            @foreach ($listings as $listing)
                <x-listing-card :listing="$listing" />
            @endforeach
        </div>
        <div class="mt-6">{{ $listings->links() }}</div>
    @endif
</x-public-layout>