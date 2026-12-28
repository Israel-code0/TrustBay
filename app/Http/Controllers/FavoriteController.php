<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    public function index(Request $request)
    {
        $userId = $request->user()->id;

        $listings = $request->user()->favorites()
            ->whereNotIn('listings.status', ['hidden', 'removed'])
            ->with(['images', 'seller'])
            ->withExists(['favoritedBy as is_favorited' => fn ($q) => $q->where('users.id', $userId)])
            ->latest('favorites.created_at')
            ->paginate(12);

        return view('favorites.index', ['listings' => $listings]);
    }

    public function toggle(Request $request, Listing $listing)
    {
        abort_if($listing->seller_id === $request->user()->id, 403);
        abort_if(in_array($listing->status, ['hidden', 'removed']), 404);

        $request->user()->favorites()->toggle($listing->id);

        return back();
    }
}