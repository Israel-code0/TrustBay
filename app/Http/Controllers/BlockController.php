<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class BlockController extends Controller
{
    public function store(Request $request, User $user)
    {
        abort_if($user->id === $request->user()->id, 403);

        $request->user()->blockedUsers()->syncWithoutDetaching([$user->id]);

        return back()->with('status', 'You blocked ' . $user->display_name . '.');
    }

    public function destroy(Request $request, User $user)
    {
        $request->user()->blockedUsers()->detach($user->id);

        return back()->with('status', 'You unblocked ' . $user->display_name . '.');
    }
}