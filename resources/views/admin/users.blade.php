<x-public-layout title="Admin: Users">
    <x-admin-nav />
    <div class="flex items-center justify-between mb-4">
        <h1 class="text-2xl font-bold">Users</h1>
        <a href="{{ route('admin.reports') }}" class="text-sm underline">← Reports</a>
    </div>

    <form method="GET" action="{{ route('admin.users') }}" class="flex gap-2 mb-4">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search name, email or business" class="flex-1 rounded border-gray-300">
        <button class="bg-black text-white px-4 py-2 rounded">Search</button>
    </form>

    <div class="bg-white border rounded-lg overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="text-left text-gray-500 border-b">
                <tr>
                    <th class="p-3">Member</th>
                    <th class="p-3">Email</th>
                    <th class="p-3">Listings</th>
                    <th class="p-3">Open reports</th>
                    <th class="p-3">Joined</th>
                    <th class="p-3">Status</th>
                    <th class="p-3"></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($users as $user)
                    <tr class="border-b last:border-0">
                        <td class="p-3">
                            <a href="{{ route('members.show', $user) }}" class="underline">{{ $user->display_name }}</a>
                            @if ($user->business_name)<span class="text-gray-500"> ({{ $user->name }})</span>@endif
                            @if ($user->is_admin)<span class="ml-1 text-xs bg-gray-200 rounded px-1.5 py-0.5">Admin</span>@endif
                        </td>
                        <td class="p-3">{{ $user->email }}</td>
                        <td class="p-3">{{ $user->listings_count }}</td>
                        <td class="p-3 {{ $user->open_reports_count ? 'text-red-700 font-medium' : '' }}">{{ $user->open_reports_count }}</td>
                        <td class="p-3 whitespace-nowrap">{{ $user->created_at->format('j M Y') }}</td>
                        <td class="p-3">{{ $user->suspended_at ? 'Suspended' : 'Active' }}</td>
                        <td class="p-3">
                            @if (! $user->is_admin && $user->id !== auth()->id())
                                @if ($user->suspended_at)
                                    <form method="POST" action="{{ route('admin.users.unsuspend', $user) }}">
                                        @csrf
                                        <button class="underline">Unsuspend</button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('admin.users.suspend', $user) }}" onsubmit="return confirm('Suspend this member and remove all their listings?')">
                                        @csrf
                                        <button class="underline text-red-700">Suspend</button>
                                    </form>
                                @endif
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-6">{{ $users->links() }}</div>
</x-public-layout>