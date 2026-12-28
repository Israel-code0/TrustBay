@php $member = $report->reportedUser; @endphp

<x-public-layout title="Review report">
    <div class="max-w-3xl">
        <a href="{{ route('admin.reports') }}" class="text-sm underline">← All reports</a>

        <h1 class="text-2xl font-bold mt-2">Report #{{ $report->id }}</h1>
        <p class="text-sm text-gray-600">
            Filed {{ $report->created_at->format('j M Y, g:i A') }} by {{ $report->reporter->display_name }} ({{ $report->reporter->email }})
        </p>

        <div class="bg-white border rounded-lg p-4 mt-4 space-y-1">
            <p><span class="font-medium">Reason:</span> {{ $report->reason_label }}</p>
            <p class="whitespace-pre-line"><span class="font-medium">Details:</span> {{ $report->details ?: 'None given' }}</p>
            <p><span class="font-medium">Status:</span> {{ ucfirst($report->status) }}
                @if ($report->handled_at)
                    · by {{ $report->handler?->display_name ?? 'unknown' }} on {{ $report->handled_at->format('j M Y, g:i A') }}
                @endif
            </p>
            @if ($report->admin_note)
                <p class="whitespace-pre-line"><span class="font-medium">Admin note:</span> {{ $report->admin_note }}</p>
            @endif
        </div>

        <div class="bg-white border rounded-lg p-4 mt-4">
            <h2 class="font-semibold mb-2">Reported member</h2>
            <p>
                <a href="{{ route('members.show', $member) }}" class="underline font-medium">{{ $member->display_name }}</a>
                @if ($member->business_name) ({{ $member->name }}) @endif
            </p>
            <p class="text-sm text-gray-600">{{ $member->email }} · member since {{ $member->created_at->format('M Y') }}</p>
            <p class="text-sm text-gray-600">{{ $otherReports }} other {{ \Illuminate\Support\Str::plural('report', $otherReports) }} against this member</p>

            @if ($member->suspended_at)
                <p class="mt-2 text-sm text-red-700 font-medium">Suspended on {{ $member->suspended_at->format('j M Y') }}</p>
            @endif

            @if (! $member->is_admin && $member->id !== auth()->id())
                <div class="mt-3">
                    @if ($member->suspended_at)
                        <form method="POST" action="{{ route('admin.users.unsuspend', $member) }}">
                            @csrf
                            <button class="px-4 py-2 rounded border">Unsuspend member</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('admin.users.suspend', $member) }}" onsubmit="return confirm('Suspend this member and remove all their listings?')">
                            @csrf
                            <button class="px-4 py-2 rounded bg-red-600 text-white">Suspend member</button>
                        </form>
                    @endif
                </div>
            @endif
        </div>

        @if ($report->listing)
            <div class="bg-white border rounded-lg p-4 mt-4">
                <h2 class="font-semibold mb-2">Reported listing</h2>
                <div class="flex items-center gap-3">
                    @if ($report->listing->images->first())
                        <img src="{{ $report->listing->images->first()->thumb_url }}" alt="" style="width:64px;height:64px;min-width:64px;object-fit:cover;border-radius:6px;">
                    @endif
                    <div>
                        <a href="{{ route('listings.show', $report->listing) }}" class="underline font-medium">{{ $report->listing->title }}</a>
                        <p class="text-sm text-gray-600">{{ $report->listing->price_formatted }} · Status: {{ $report->listing->status }}</p>
                    </div>
                </div>

                <div class="mt-3">
                    @if ($report->listing->status === 'removed')
                        <form method="POST" action="{{ route('admin.listings.restore', $report->listing) }}">
                            @csrf
                            <button class="px-4 py-2 rounded border">Restore listing</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('admin.listings.remove', $report->listing) }}" onsubmit="return confirm('Remove this listing from the marketplace?')">
                            @csrf
                            <button class="px-4 py-2 rounded bg-red-600 text-white">Remove listing</button>
                        </form>
                    @endif
                </div>
            </div>
        @elseif ($report->listing_title)
            <div class="bg-white border rounded-lg p-4 mt-4">
                <h2 class="font-semibold mb-1">Reported listing</h2>
                <p class="text-sm text-gray-600">"{{ $report->listing_title }}" no longer exists. The owner deleted it.</p>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.reports.update', $report) }}" class="bg-white border rounded-lg p-4 mt-4 space-y-3">
            @csrf
            @method('PATCH')
            <h2 class="font-semibold">Close this report</h2>
            <textarea name="admin_note" rows="3" maxlength="1000" placeholder="Note for your records (optional)" class="w-full rounded border-gray-300">{{ old('admin_note', $report->admin_note) }}</textarea>
            <div class="flex gap-3">
                <button name="status" value="resolved" class="bg-black text-white px-4 py-2 rounded">Mark resolved</button>
                <button name="status" value="dismissed" class="px-4 py-2 rounded border">Dismiss</button>
            </div>
        </form>
    </div>
</x-public-layout>