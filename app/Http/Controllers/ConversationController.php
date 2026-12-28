<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Listing;
use App\Models\Message;
use App\Notifications\NewMessageReceived;
use Illuminate\Support\Facades\Log;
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

    public function start(Request $request, Listing $listing)
    {
        $user = $request->user();

        abort_if($listing->seller_id === $user->id, 403);
        abort_if(in_array($listing->status, ['hidden', 'removed']), 404);

        if ($user->hasBlockWith($listing->seller)) {
            return back()->with('status', "You can't message this seller.");
        }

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

        $other = $conversation->otherParty($user);

        return view('conversations.show', [
            'conversation' => $conversation,
            'other' => $other,
            'iBlocked' => $user->hasBlocked($other),
            'canReply' => ! $user->hasBlockWith($other),
        ]);
    }

   public function store(Request $request, Conversation $conversation)
    {
        $user = $request->user();

        abort_unless($conversation->includes($user), 403);

        $recipient = $conversation->otherParty($user);

        if ($user->hasBlockWith($recipient)) {
            return back()->withErrors(['body' => "You can't send messages in this conversation."]);
        }

        $data = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        // Only email when the recipient has no earlier unread message from this sender,
        // so a burst of five messages sends one email, not five.
        $alreadyUnread = $conversation->messages()
            ->whereNull('read_at')
            ->where('sender_id', $user->id)
            ->exists();

        $message = DB::transaction(function () use ($conversation, $user, $data) {
            $message = $conversation->messages()->create([
                'sender_id' => $user->id,
                'body' => trim($data['body']),
            ]);

            $conversation->update(['last_message_at' => now()]);

            return $message;
        });

        if (! $alreadyUnread && ! $recipient->suspended_at) {
            try {
                $recipient->notify(new NewMessageReceived($message));
            } catch (\Throwable $e) {
                // A mail problem should never stop a message from being sent
                Log::warning('Could not send message notification: ' . $e->getMessage());
            }
        }

        return redirect()->route('conversations.show', $conversation);
    }
}