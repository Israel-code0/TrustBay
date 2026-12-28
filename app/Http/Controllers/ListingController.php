<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Listing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ListingController extends Controller
{
    public function index(Request $request)
    {
        $listings = Listing::with(['images', 'category'])
            ->where('status', 'active')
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
        if ($listing->status !== 'active' && $listing->seller_id !== $request->user()?->id) {
            abort(404);
        }

        $listing->load(['images', 'seller', 'category']);

        return view('listings.show', ['listing' => $listing]);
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