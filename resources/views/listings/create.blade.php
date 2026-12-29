<x-public-layout title="Sell an item">
    <h1 class="text-2xl font-bold mb-4">Sell an item</h1>

    @if ($errors->any())
        <div class="mb-4 p-3 bg-red-100 text-red-800 rounded">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('listings.store') }}" enctype="multipart/form-data" class="bg-white p-6 rounded-lg border space-y-4 max-w-xl">
        @csrf

        <div>
            <label class="block text-sm font-medium">Title</label>
            <input type="text" name="title" value="{{ old('title') }}" required class="w-full rounded border-gray-300">
        </div>

        <div>
            <label class="block text-sm font-medium">Category</label>
            <select name="category_id" required class="w-full rounded border-gray-300">
                <option value="">Choose a category</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-sm font-medium">Description</label>
            <textarea name="description" rows="5" required class="w-full rounded border-gray-300">{{ old('description') }}</textarea>
        </div>

        <div>
            <label class="block text-sm font-medium">Price (₦)</label>
            <input type="number" name="price" step="0.01" min="1" value="{{ old('price') }}" required class="w-full rounded border-gray-300">
        </div>

        <div>
            <label class="block text-sm font-medium">Quantity in stock</label>
            <input type="number" name="quantity" min="1" value="{{ old('quantity', 1) }}" required class="w-full rounded border-gray-300">
        </div>

        <div>
            <label class="block text-sm font-medium">Condition</label>
            <select name="condition" required class="w-full rounded border-gray-300">
                <option value="new" @selected(old('condition') === 'new')>New</option>
                <option value="like_new" @selected(old('condition') === 'like_new')>Like new</option>
                <option value="good" @selected(old('condition') === 'good')>Good</option>
                <option value="fair" @selected(old('condition') === 'fair')>Fair</option>
            </select>
        </div>

        <div>
            <label class="block text-sm font-medium">City</label>
            <input type="text" name="city" value="{{ old('city') }}" placeholder="e.g. Lagos" required class="w-full rounded border-gray-300">
        </div>

        <div>
            <label class="block text-sm font-medium">Photos (1 to 6)</label>
            <input type="file" name="photos[]" multiple accept="image/*" required class="w-full">
        </div>

        <div>
            <label class="block text-sm font-medium">How long do you need to get an order ready?</label>
            <select name="processing" required class="w-full rounded border-gray-300">
                @foreach (\App\Models\Listing::READY_OPTIONS as $key => $option)
                    <option value="{{ $key }}" @selected(old('processing', '3-5') === $key)>{{ $option['label'] }}</option>
                @endforeach
            </select>
            <p class="text-xs text-gray-500 mt-1">Buyers see this estimate. Be realistic: late orders hurt your reputation.</p>
        </div>

        <button class="bg-black text-white px-5 py-2 rounded">Publish listing</button>
    </form>
</x-public-layout>