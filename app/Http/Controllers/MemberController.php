<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\User;
use Illuminate\Http\Request;

class MemberController extends Controller
{
    public function show(Request $request, User $user)
    {
        $isOwner = $request->user()?->id === $user->id;

        $listings = Listing::with(['images', 'seller'])
        ->withExists(['favoritedBy as is_favorited' => fn ($q) => $q->where('users.id', auth()->id())])
            ->where('seller_id', $user->id)
           ->when(! $isOwner, fn ($q) => $q->whereIn('status', ['active', 'sold']))
            ->latest()
            ->paginate(12);

        return view('members.show', [
            'member' => $user,
            'listings' => $listings,
            'isOwner' => $isOwner,
        ]);
    }
}