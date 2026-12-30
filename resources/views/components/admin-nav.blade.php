@php
    $refundProblems = \App\Models\Payment::whereIn('refund_status', ['failed', 'needs_attention'])->count();
@endphp

<div class="flex flex-wrap gap-2 mb-6 text-sm border-b pb-3">
    <a href="{{ route('admin.reports') }}"
       class="px-3 py-1 rounded {{ request()->routeIs('admin.reports*') ? 'bg-black text-white' : 'bg-white border' }}">Reports</a>
    <a href="{{ route('admin.orders') }}"
       class="px-3 py-1 rounded {{ request()->routeIs('admin.orders*') ? 'bg-black text-white' : 'bg-white border' }}">Orders</a>
    <a href="{{ route('admin.refunds') }}"
       class="px-3 py-1 rounded {{ request()->routeIs('admin.refunds*') ? 'bg-black text-white' : 'bg-white border' }}">
        Refunds
        @if ($refundProblems > 0)
            <span class="ml-1 bg-red-600 text-white text-xs rounded-full px-2 py-0.5">{{ $refundProblems }}</span>
        @endif
    </a>
    <a href="{{ route('admin.finance') }}"
       class="px-3 py-1 rounded {{ request()->routeIs('admin.finance*') ? 'bg-black text-white' : 'bg-white border' }}">Finance</a>
    <a href="{{ route('admin.credits.index') }}"
       class="px-3 py-1 rounded {{ request()->routeIs('admin.credits*') ? 'bg-black text-white' : 'bg-white border' }}">Credits</a>
    <a href="{{ route('admin.users') }}"
       class="px-3 py-1 rounded {{ request()->routeIs('admin.users*') ? 'bg-black text-white' : 'bg-white border' }}">Users</a>
</div>