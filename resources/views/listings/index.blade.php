<x-public-layout title="Browse">
    @php
        $hasFilters = request()->hasAny(['q', 'category', 'condition', 'city', 'min_price', 'max_price'])
            && collect(['q', 'category', 'condition', 'city', 'min_price', 'max_price'])->contains(fn ($k) => filled(request($k)));
    @endphp

    @if ($errors->any())
        <div class="mb-4 p-3 bg-red-100 text-red-800 rounded">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="GET" action="{{ route('listings.index') }}" class="bg-white border rounded-lg p-4 mb-6 space-y-3">
        <div class="flex flex-col sm:flex-row gap-2">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Search items" class="flex-1 rounded border-gray-300">
            <button class="bg-black text-white px-4 py-2 rounded">Search</button>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-6 gap-2">
            <select name="category" class="rounded border-gray-300 text-sm">
                <option value="">All categories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->slug }}" @selected(request('category') === $category->slug)>{{ $category->name }}</option>
                @endforeach
            </select>

            <select name="city" class="rounded border-gray-300 text-sm">
                <option value="">All cities</option>
                @foreach ($cities as $city)
                    <option value="{{ $city }}" @selected(request('city') === $city)>{{ $city }}</option>
                @endforeach
            </select>

            <select name="condition" class="rounded border-gray-300 text-sm">
                <option value="">Any condition</option>
                @foreach (['new' => 'New', 'like_new' => 'Like new', 'good' => 'Good', 'fair' => 'Fair'] as $value => $label)
                    <option value="{{ $value }}" @selected(request('condition') === $value)>{{ $label }}</option>
                @endforeach
            </select>

            <input type="number" name="min_price" min="0" step="0.01" value="{{ request('min_price') }}" placeholder="Min ₦" class="rounded border-gray-300 text-sm">
            <input type="number" name="max_price" min="0" step="0.01" value="{{ request('max_price') }}" placeholder="Max ₦" class="rounded border-gray-300 text-sm">

            <select name="sort" class="rounded border-gray-300 text-sm">
                <option value="newest" @selected(request('sort', 'newest') === 'newest')>Newest first</option>
                <option value="price_asc" @selected(request('sort') === 'price_asc')>Price: low to high</option>
                <option value="price_desc" @selected(request('sort') === 'price_desc')>Price: high to low</option>
            </select>
        </div>

        <div class="flex items-center justify-between text-sm">
            <p class="text-gray-600">{{ $listings->total() }} {{ \Illuminate\Support\Str::plural('item', $listings->total()) }} found</p>
            @if ($hasFilters)
                <a href="{{ route('listings.index') }}" class="underline">Clear filters</a>
            @endif
        </div>
    </form>

    @if ($listings->isEmpty())
        <div class="bg-white border rounded-lg p-8 text-center">
            <p class="text-gray-600">No items match your search.</p>
            @if ($hasFilters)
                <a href="{{ route('listings.index') }}" class="inline-block mt-4 bg-black text-white px-4 py-2 rounded">Clear filters</a>
            @endif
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