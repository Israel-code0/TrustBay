<x-public-layout :title="'Chat with ' . $other->display_name">
    <div class="max-w-2xl mx-auto">
        <a href="{{ route('conversations.index') }}" class="text-sm underline">← All messages</a>

        <a href="{{ route('listings.show', $conversation->listing) }}" class="flex items-center gap-3 bg-white border rounded-lg p-3 mt-3">
            @if ($conversation->listing->images->first())
                <img src="{{ $conversation->listing->images->first()->thumb_url }}" alt="" class="w-14 h-14 object-cover rounded">
            @else
                <div class="w-14 h-14 bg-gray-200 rounded"></div>
            @endif
            <div class="min-w-0">
                <p class="font-medium truncate">{{ $conversation->listing->title }}</p>
                <p class="text-sm text-gray-600">{{ $conversation->listing->price_formatted }} · <span class="{{ $conversation->listing->stock_color }}">{{ $conversation->listing->stock_label }}</span></p>
            </div>
        </a>

        <p class="text-xs text-gray-500 mt-3">
            Chatting with <a href="{{ route('members.show', $other) }}" class="underline">{{ $other->display_name }}</a>.
            Never send money or share card or bank details in chat.
        </p>

        <div class="bg-white border rounded-lg p-4 mt-3 space-y-3">
            @forelse ($conversation->messages as $msg)
                @php $mine = $msg->sender_id === auth()->id(); @endphp
                <div class="flex {{ $mine ? 'justify-end' : 'justify-start' }}">
                    <div class="max-w-[80%]">
                        <div class="px-3 py-2 rounded-lg whitespace-pre-line break-words {{ $mine ? 'bg-black text-white' : 'bg-gray-100' }}">{{ $msg->body }}</div>
                        <p class="text-xs text-gray-400 mt-1 {{ $mine ? 'text-right' : '' }}">
                            {{ $msg->created_at->format('D j M, g:i A') }}@if ($mine && $msg->read_at) · Seen @endif
                        </p>
                    </div>
                </div>
            @empty
                <p class="text-sm text-gray-500 text-center">Say hello. Ask if the item is still available, or where you can pick it up.</p>
            @endforelse
        </div>
        <div id="chat-end"></div>

        <form method="POST" action="{{ route('conversations.store', $conversation) }}" class="mt-4">
            @csrf
            <textarea name="body" rows="3" required maxlength="2000" placeholder="Write a message" class="w-full rounded border-gray-300">{{ old('body') }}</textarea>
            @error('body')
                <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
            @enderror
            <button class="mt-2 bg-black text-white px-5 py-2 rounded">Send</button>
        </form>
    </div>

    <script>
        document.getElementById('chat-end')?.scrollIntoView();
    </script>
</x-public-layout>