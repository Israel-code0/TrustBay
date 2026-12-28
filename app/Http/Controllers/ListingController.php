<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Listing;
use App\Models\ListingImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ListingController extends Controller
{
    public function index(Request $request)
    {
        $listings = Listing::with(['images', 'category', 'seller'])
        ->withExists(['favoritedBy as is_favorited' => fn ($q) => $q->where('users.id', auth()->id())])
            ->whereIn('status', ['active', 'sold'])
            ->orderByRaw("status = 'sold' asc")
            ->when($request->q, function ($query, $term) {
                $query->where(function ($w) use ($term) {
                    $w->where('title', 'like', "%{$term}%")
                      ->orWhere('description', 'like', "%{$term}%");
                });
            })
            ->when($request->category, function ($query, $slug) {
                $query->whereHas('category', fn ($c) => $c->where('slug', $slug));
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('listings.index', [
            'listings' => $listings,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function show(Request $request, Listing $listing)
    {
        if ($listing->status === 'hidden' && $listing->seller_id !== $request->user()?->id) {
            abort(404);
        }

        $listing->load(['images', 'seller', 'category']);

        $savedCount = $listing->favoritedBy()->count();
        $isSaved = $request->user()
            ? $request->user()->favorites()->where('listings.id', $listing->id)->exists()
            : false;

        return view('listings.show', [
            'listing' => $listing,
            'savedCount' => $savedCount,
            'isSaved' => $isSaved,
        ]);
    }
    
    public function create()
    {
        return view('listings.create', [
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'category_id' => ['required', 'exists:categories,id'],
            'description' => ['required', 'string', 'max:5000'],
            'price' => ['required', 'numeric', 'min:1', 'max:100000000'],
            'condition' => ['required', 'in:new,like_new,good,fair'],
            'city' => ['required', 'string', 'max:80'],
            'photos' => ['required', 'array', 'min:1', 'max:6'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
        ]);

        $listing = DB::transaction(function () use ($data, $request) {
            $listing = Listing::create([
                'seller_id' => $request->user()->id,
                'category_id' => $data['category_id'],
                'title' => $data['title'],
                'description' => $data['description'],
                'price' => round($data['price'], 2),
                'currency' => 'NGN',
                'condition' => $data['condition'],
                'city' => $data['city'],
                'quantity' => $data['quantity'],
            ]);

            foreach ($request->file('photos') as $photo) {
                $listing->images()->create([
                    'path' => $photo->store('listings', 'public'),
                ]);
            }

            return $listing;
        });

        return redirect()->route('listings.show', $listing)
            ->with('status', 'Your listing is live.');
    }

    public function mine(Request $request)
    {
        $listings = Listing::with('images')
            ->where('seller_id', $request->user()->id)
            ->latest()
            ->get();

        return view('listings.mine', ['listings' => $listings]);
    }

    public function edit(Request $request, Listing $listing)
    {
        abort_unless($listing->seller_id === $request->user()->id, 403);

        $listing->load('images');

        return view('listings.edit', [
            'listing' => $listing,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

   public function update(Request $request, Listing $listing)
    {
        abort_unless($listing->seller_id === $request->user()->id, 403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'category_id' => ['required', 'exists:categories,id'],
            'description' => ['required', 'string', 'max:5000'],
            'price' => ['required', 'numeric', 'min:1', 'max:100000000'],
            'quantity' => ['required', 'integer', 'min:0', 'max:100000'],
            'condition' => ['required', 'in:new,like_new,good,fair'],
            'city' => ['required', 'string', 'max:80'],
            'status' => ['required', 'in:active,sold,hidden'],
            'photos' => ['nullable', 'array'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $newPhotos = $request->file('photos', []);

        if ($listing->images()->count() + count($newPhotos) > 6) {
            return back()
                ->withErrors(['photos' => 'A listing can have at most 6 photos.'])
                ->withInput();
        }

        // Quantity 0 means sold out. Restocking a sold item makes it active again.
        $wasEmpty = $listing->quantity < 1;

        $status = $data['quantity'] < 1
            ? 'sold'
            : (($wasEmpty && $data['status'] === 'sold') ? 'active' : $data['status']);

        DB::transaction(function () use ($listing, $data, $newPhotos, $status) {
            $listing->update([
                'title' => $data['title'],
                'category_id' => $data['category_id'],
                'description' => $data['description'],
                'price' => round($data['price'], 2),
                'quantity' => $data['quantity'],
                'condition' => $data['condition'],
                'city' => $data['city'],
                'status' => $status,
            ]);

            foreach ($newPhotos as $photo) {
                $listing->images()->create([
                    'path' => $photo->store('listings', 'public'),
                ]);
            }
        });

        return redirect()->route('listings.show', $listing)
            ->with('status', 'Listing updated.');
    }

    public function destroyImage(Request $request, Listing $listing, ListingImage $image)
    {
        abort_unless($listing->seller_id === $request->user()->id, 403);
        abort_unless($image->listing_id === $listing->id, 404);

        if ($listing->images()->count() <= 1) {
            return back()->withErrors(['photos' => 'A listing needs at least one photo.']);
        }

        Storage::disk('public')->delete($image->path);
        $image->delete();

        return back()->with('status', 'Photo removed.');
    }

    public function destroy(Request $request, Listing $listing)
    {
        abort_unless($listing->seller_id === $request->user()->id, 403);

        foreach ($listing->images as $image) {
            Storage::disk('public')->delete($image->path);
        }

        $listing->delete();

        return redirect()->route('listings.mine')->with('status', 'Listing deleted.');
    }
}