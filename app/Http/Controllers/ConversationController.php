<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Listing;
use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ConversationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $conversations = Conversation::with(['listing.images', 'buyer', 'seller', 'latestMessage'])
            ->withCount(['messages as unread_count' => fn ($q) => $q->whereNull('read_at')->where('sender_id', '!=', $user->id)])
            ->where(fn ($q) => $q->where('buyer_id', $user->id)->orWhere('seller_id', $user->id))
            ->whereNotNull('last_message_at')
            ->orderByDesc('last_message_at')
            ->get();

        return view('conversations.index', ['conversations' => $conversations]);
    }

    // Called by the "Message seller" button on a listing page
    public function start(Request $request, Listing $listing)
    {
        $user = $request->user();

        abort_if($listing->seller_id === $user->id, 403);
        abort_if($listing->status === 'hidden', 404);

        $conversation = Conversation::firstOrCreate(
            ['listing_id' => $listing->id, 'buyer_id' => $user->id],
            ['seller_id' => $listing->seller_id]
        );

        return redirect()->route('conversations.show', $conversation);
    }

    public function show(Request $request, Conversation $conversation)
    {
        $user = $request->user();

        abort_unless($conversation->includes($user), 403);

        // Opening the chat marks the other person's messages as read
        Message::where('conversation_id', $conversation->id)
            ->whereNull('read_at')
            ->where('sender_id', '!=', $user->id)
            ->update(['read_at' => now()]);

        $conversation->load([
            'listing.images',
            'buyer',
            'seller',
            'messages' => fn ($q) => $q->oldest()->with('sender'),
        ]);

        return view('conversations.show', [
            'conversation' => $conversation,
            'other' => $conversation->otherParty($user),
        ]);
    }

    public function store(Request $request, Conversation $conversation)
    {
        $user = $request->user();

        abort_unless($conversation->includes($user), 403);

        $data = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($conversation, $user, $data) {
            $conversation->messages()->create([
                'sender_id' => $user->id,
                'body' => trim($data['body']),
            ]);

            $conversation->update(['last_message_at' => now()]);
        });

        return redirect()->route('conversations.show', $conversation);
    }
}