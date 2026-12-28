<x-public-layout title="Messages">
    <h1 class="text-2xl font-bold mb-4">Messages</h1>

    @forelse ($conversations as $conversation)
        @php
            $other = $conversation->otherParty(auth()->user());
            $iAmBuying = $conversation->buyer_id === auth()->id();
            $last = $conversation->latestMessage;
        @endphp
        <a href="{{ route('conversations.show', $conversation) }}" class="flex items-center gap-4 bg-white border rounded-lg p-3 mb-3 hover:shadow">
            @if ($conversation->listing->images->first())
                <img src="{{ $conversation->listing->images->first()->thumb_url }}" alt="" class="w-16 h-16 object-cover rounded">
            @else
                <div class="w-16 h-16 bg-gray-200 rounded"></div>
            @endif

            <div class="flex-1 min-w-0">
                <div class="flex items-center justify-between gap-2">
                    <p class="font-medium truncate">{{ $other->display_name }}</p>
                    <span class="text-xs text-gray-500 whitespace-nowrap">{{ $conversation->last_message_at->diffForHumans() }}</span>
                </div>
                <p class="text-sm text-gray-600 truncate">
                    {{ $conversation->listing->title }}
                    · <span class="text-xs px-1.5 py-0.5 rounded bg-gray-100">{{ $iAmBuying ? 'Selling' : 'Buying' }}</span>
                </p>
                <p class="text-sm truncate {{ $conversation->unread_count ? 'font-semibold text-gray-900' : 'text-gray-500' }}">
                    {{ $last?->sender_id === auth()->id() ? 'You: ' : '' }}{{ \Illuminate\Support\Str::limit($last?->body, 80) }}
                </p>
            </div>

            @if ($conversation->unread_count)
                <span class="bg-red-600 text-white text-xs rounded-full px-2 py-0.5">{{ $conversation->unread_count }}</span>
            @endif
        </a>
    @empty
        <div class="bg-white border rounded-lg p-8 text-center">
            <p class="text-gray-600">No messages yet. Open an item and tap <strong>Message seller</strong> to ask a question.</p>
            <a href="{{ route('listings.index') }}" class="inline-block mt-4 bg-black text-white px-4 py-2 rounded">Browse items</a>
        </div>
    @endforelse
</x-public-layout>