<x-public-layout title="Admin: Reports">
    <x-admin-nav />
    <div class="flex items-center justify-between mb-4">
        <h1 class="text-2xl font-bold">Reports</h1>
        <a href="{{ route('admin.users') }}" class="text-sm underline">Manage users →</a>
    </div>

    <div class="flex flex-wrap gap-2 mb-4 text-sm">
        @foreach (['open' => 'Open', 'resolved' => 'Resolved', 'dismissed' => 'Dismissed', 'all' => 'All'] as $key => $label)
            <a href="{{ route('admin.reports', ['status' => $key]) }}"
               class="px-3 py-1 rounded border {{ $status === $key ? 'bg-black text-white' : 'bg-white' }}">
                {{ $label }}@if ($key === 'open') ({{ $openCount }})@endif
            </a>
        @endforeach
    </div>

    @if ($reports->isEmpty())
        <div class="bg-white border rounded-lg p-8 text-center text-gray-600">No reports here.</div>
    @else
        <div class="bg-white border rounded-lg overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="text-left text-gray-500 border-b">
                    <tr>
                        <th class="p-3">Date</th>
                        <th class="p-3">Reason</th>
                        <th class="p-3">About</th>
                        <th class="p-3">Reported by</th>
                        <th class="p-3">Status</th>
                        <th class="p-3"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($reports as $report)
                        <tr class="border-b last:border-0">
                            <td class="p-3 whitespace-nowrap">{{ $report->created_at->format('j M, g:i A') }}</td>
                            <td class="p-3">{{ $report->reason_label }}</td>
                            <td class="p-3">
                                @if ($report->listing_title)
                                    Listing: {{ \Illuminate\Support\Str::limit($report->listing_title, 40) }}
                                @else
                                    Member: {{ $report->reportedUser->display_name }}
                                @endif
                            </td>
                            <td class="p-3">{{ $report->reporter->display_name }}</td>
                            <td class="p-3">{{ ucfirst($report->status) }}</td>
                            <td class="p-3"><a href="{{ route('admin.reports.show', $report) }}" class="underline">Review</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-6">{{ $reports->links() }}</div>
    @endif
</x-public-layout>