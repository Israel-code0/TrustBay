<div class="flex flex-wrap gap-2 mb-6 text-sm border-b pb-3">
    <a href="{{ route('admin.reports') }}"
       class="px-3 py-1 rounded {{ request()->routeIs('admin.reports*') ? 'bg-black text-white' : 'bg-white border' }}">Reports</a>
    <a href="{{ route('admin.orders') }}"
       class="px-3 py-1 rounded {{ request()->routeIs('admin.orders*') ? 'bg-black text-white' : 'bg-white border' }}">Orders</a>
    <a href="{{ route('admin.users') }}"
       class="px-3 py-1 rounded {{ request()->routeIs('admin.users*') ? 'bg-black text-white' : 'bg-white border' }}">Users</a>
</div>