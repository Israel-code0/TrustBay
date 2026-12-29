<x-public-layout title="Edit listing">
    <h1 class="text-2xl font-bold mb-4">Edit listing</h1>

    @if ($errors->any())
        <div class="mb-4 p-3 bg-red-100 text-red-800 rounded">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="bg-white p-6 rounded-lg border max-w-xl mb-6">
        <p class="text-sm font-medium mb-3">Current photos</p>
        <div class="grid grid-cols-3 gap-3">
            @foreach ($listing->images as $image)
                <div>
                    <img src="{{ $image->thumb_url }}" alt="" class="w-full h-24 object-cover rounded">
                    <form method="POST" action="{{ route('listings.images.destroy', [$listing, $image]) }}" onsubmit="return confirm('Remove this photo?')">
                        @csrf
                        @method('DELETE')
                        <button class="text-red-600 text-xs underline mt-1">Remove</button>
                    </form>
                </div>
            @endforeach
        </div>
    </div>

    <form method="POST" action="{{ route('listings.update', $listing) }}" enctype="multipart/form-data" class="bg-white p-6 rounded-lg border space-y-4 max-w-xl">
        @csrf
        @method('PUT')

        <div>
            <label class="block text-sm font-medium">Title</label>
            <input type="text" name="title" value="{{ old('title', $listing->title) }}" required class="w-full rounded border-gray-300">
        </div>

        <div>
            <label class="block text-sm font-medium">Category</label>
            <select name="category_id" required class="w-full rounded border-gray-300">
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(old('category_id', $listing->category_id) == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-sm font-medium">Description</label>
            <textarea name="description" rows="5" required class="w-full rounded border-gray-300">{{ old('description', $listing->description) }}</textarea>
        </div>

        <div>
            <label class="block text-sm font-medium">Price (₦)</label>
            <input type="number" name="price" step="0.01" min="1" value="{{ old('price', $listing->price) }}" required class="w-full rounded border-gray-300">
        </div>

        <div>
            <label class="block text-sm font-medium">Quantity in stock</label>
            <input type="number" name="quantity" min="0" value="{{ old('quantity', $listing->quantity) }}" required class="w-full rounded border-gray-300">
            <p class="text-xs text-gray-500 mt-1">Set to 0 to mark it as out of stock.</p>
        </div>

        <div>
            <label class="block text-sm font-medium">Condition</label>
            <select name="condition" required class="w-full rounded border-gray-300">
                @foreach (['new' => 'New', 'like_new' => 'Like new', 'good' => 'Good', 'fair' => 'Fair'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('condition', $listing->condition) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-sm font-medium">City</label>
            <input type="text" name="city" value="{{ old('city', $listing->city) }}" required class="w-full rounded border-gray-300">
        </div>

        <div>
            <label class="block text-sm font-medium">Status</label>
            <select name="status" required class="w-full rounded border-gray-300">
                @foreach (['active' => 'Active (visible to buyers)', 'sold' => 'Sold', 'hidden' => 'Hidden'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('status', $listing->status) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-sm font-medium">Add more photos (6 maximum in total)</label>
            <input type="file" name="photos[]" multiple accept="image/*" class="w-full">
        </div>

        <div>
            <label class="block text-sm font-medium">How long do you need to get an order ready?</label>
            <select name="processing" required class="w-full rounded border-gray-300">
                @foreach (\App\Models\Listing::READY_OPTIONS as $key => $option)
                    <option value="{{ $key }}" @selected(old('processing', $listing->ready_key) === $key)>{{ $option['label'] }}</option>
                @endforeach
            </select>
            <p class="text-xs text-gray-500 mt-1">Buyers see this estimate. Be realistic: late orders hurt your reputation.</p>
        </div>

        <button class="bg-black text-white px-5 py-2 rounded">Save changes</button>
    </form>
</x-public-layout>