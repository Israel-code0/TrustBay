<x-public-layout title="Browse">
    <form method="GET" action="{{ route('listings.index') }}" class="flex flex-col sm:flex-row gap-2 mb-6">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search items" class="flex-1 rounded border-gray-300">
        <select name="category" class="rounded border-gray-300">
            <option value="">All categories</option>
            @foreach ($categories as $category)
                <option value="{{ $category->slug }}" @selected(request('category') === $category->slug)>{{ $category->name }}</option>
            @endforeach
        </select>
        <button class="bg-black text-white px-4 py-2 rounded">Search</button>
    </form>

    @if ($listings->isEmpty())
        <p class="text-gray-600">No items found yet.</p>
    @else
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            @foreach ($listings as $listing)
                <a href="{{ route('listings.show', $listing) }}" class="bg-white rounded-lg overflow-hidden border hover:shadow">
                    @if ($listing->images->first())
                        <img src="{{ asset('storage/' . $listing->images->first()->path) }}" alt="{{ $listing->title }}" class="w-full h-40 object-cover" loading="lazy">
                    @else
                        <div class="w-full h-40 bg-gray-200"></div>
                    @endif
                    <div class="p-3">
                        <p class="font-semibold">{{ $listing->price_formatted }}</p>
                        <p class="text-sm truncate">{{ $listing->title }}</p>
                        <p class="text-xs text-gray-500">{{ $listing->city }}</p>
                    </div>
                </a>
            @endforeach
        </div>
        <div class="mt-6">{{ $listings->links() }}</div>
    @endif
</x-public-layout>