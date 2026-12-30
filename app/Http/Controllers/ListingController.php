<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Listing;
use App\Models\ListingImage;
use App\Services\ListingImageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ListingController extends Controller
{
    public function __construct(private ListingImageService $images)
    {
    }

    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
            'condition' => ['nullable', 'in:new,like_new,good,fair'],
            'city' => ['nullable', 'string', 'max:80'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'sort' => ['nullable', 'in:newest,price_asc,price_desc'],
        ]);

        $listings = Listing::with(['images', 'category', 'seller'])
            ->withExists(['favoritedBy as is_favorited' => fn ($q) => $q->where('users.id', auth()->id())])
            ->whereIn('status', ['active', 'sold'])
            ->when($filters['q'] ?? null, function ($query, $term) {
                $query->where(function ($w) use ($term) {
                    $w->where('title', 'like', "%{$term}%")
                      ->orWhere('description', 'like', "%{$term}%");
                });
            })
            ->when($filters['category'] ?? null, function ($query, $slug) {
                $query->whereHas('category', fn ($c) => $c->where('slug', $slug));
            })
            ->when($filters['condition'] ?? null, fn ($query, $condition) => $query->where('condition', $condition))
            ->when($filters['city'] ?? null, fn ($query, $city) => $query->where('city', $city))
            ->when($filters['min_price'] ?? null, fn ($query, $min) => $query->where('price', '>=', $min))
            ->when($filters['max_price'] ?? null, fn ($query, $max) => $query->where('price', '<=', $max))
            // Sold-out items always go to the end, then the chosen sort applies
            ->orderByRaw("status = 'sold' asc")
            ->when(
                $filters['sort'] ?? 'newest',
                fn ($query, $sort) => match ($sort) {
                    'price_asc' => $query->orderBy('price'),
                    'price_desc' => $query->orderByDesc('price'),
                    default => $query->latest(),
                }
            )
            ->paginate(12)
            ->withQueryString();

        $cities = Listing::whereIn('status', ['active', 'sold'])
            ->whereNotNull('city')
            ->distinct()
            ->orderBy('city')
            ->pluck('city');

        return view('listings.index', [
            'listings' => $listings,
            'categories' => Category::orderBy('name')->get(),
            'cities' => $cities,
        ]);
    }

    public function show(Request $request, Listing $listing)
    {
        $viewer = $request->user();
        $canSeeHidden = $viewer && ($viewer->id === $listing->seller_id || $viewer->is_admin);

        if (in_array($listing->status, ['hidden', 'removed']) && ! $canSeeHidden) {
            abort(404);
        }

        $listing->load(['images', 'seller', 'category']);

        $savedCount = $listing->favoritedBy()->count();
        $isSaved = $viewer
            ? $viewer->favorites()->where('listings.id', $listing->id)->exists()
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
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'condition' => ['required', 'in:new,like_new,good,fair'],
            'city' => ['required', 'string', 'max:80'],
            'processing' => ['required', 'in:' . implode(',', array_keys(Listing::READY_OPTIONS))],
            'photos' => ['required', 'array', 'min:1', 'max:6'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ]);

        $ready = Listing::READY_OPTIONS[$data['processing']];

        $listing = DB::transaction(function () use ($data, $ready, $request) {
            $listing = Listing::create([
                'seller_id' => $request->user()->id,
                'category_id' => $data['category_id'],
                'title' => $data['title'],
                'description' => $data['description'],
                'price' => round($data['price'], 2),
                'quantity' => $data['quantity'],
                'currency' => 'NGN',
                'condition' => $data['condition'],
                'city' => $data['city'],
                'ready_min_days' => $ready['min'],
                'ready_max_days' => $ready['max'],
            ]);

            foreach ($request->file('photos') as $photo) {
                $listing->images()->create($this->images->store($photo));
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

        if ($listing->status === 'removed') {
            return redirect()->route('listings.show', $listing)
                ->with('status', 'This listing was removed by a moderator and can no longer be edited.');
        }

        $listing->load('images');

        return view('listings.edit', [
            'listing' => $listing,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Listing $listing)
    {
        abort_unless($listing->seller_id === $request->user()->id, 403);

        if ($listing->status === 'removed') {
            return redirect()->route('listings.show', $listing)
                ->with('status', 'This listing was removed by a moderator and can no longer be edited.');
        }

        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'category_id' => ['required', 'exists:categories,id'],
            'description' => ['required', 'string', 'max:5000'],
            'price' => ['required', 'numeric', 'min:1', 'max:100000000'],
            'quantity' => ['required', 'integer', 'min:0', 'max:100000'],
            'condition' => ['required', 'in:new,like_new,good,fair'],
            'city' => ['required', 'string', 'max:80'],
            'processing' => ['required', 'in:' . implode(',', array_keys(Listing::READY_OPTIONS))],
            'status' => ['required', 'in:active,sold,hidden'],
            'photos' => ['nullable', 'array'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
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

        $ready = Listing::READY_OPTIONS[$data['processing']];

        DB::transaction(function () use ($listing, $data, $newPhotos, $status, $ready) {
            $listing->update([
                'title' => $data['title'],
                'category_id' => $data['category_id'],
                'description' => $data['description'],
                'price' => round($data['price'], 2),
                'quantity' => $data['quantity'],
                'condition' => $data['condition'],
                'city' => $data['city'],
                'ready_min_days' => $ready['min'],
                'ready_max_days' => $ready['max'],
                'status' => $status,
            ]);

            foreach ($newPhotos as $photo) {
                $listing->images()->create($this->images->store($photo));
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

        $this->images->delete($image->path, $image->thumb_path);
        $image->delete();

        return back()->with('status', 'Photo removed.');
    }

    public function destroy(Request $request, Listing $listing)
    {
        abort_unless($listing->seller_id === $request->user()->id, 403);

        if ($listing->orders()->whereIn('status', ['awaiting_payment', 'pending', 'confirmed', 'shipped'])->exists()) {
            return back()->with('status', 'This listing has open orders. Complete or cancel them before deleting it.');
        }

        foreach ($listing->images as $image) {
            $this->images->delete($image->path, $image->thumb_path);
        }

        $listing->delete();

        return redirect()->route('listings.mine')->with('status', 'Listing deleted.');
    }
}