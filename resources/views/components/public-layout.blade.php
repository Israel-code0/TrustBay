@props(['title' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title . ' | ' : '' }}{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-50 text-gray-900">
<header class="bg-white border-b">
    <div class="max-w-6xl mx-auto px-4 py-3 flex flex-wrap items-center justify-between gap-y-2">
        <a href="{{ route('listings.index') }}" class="text-xl font-bold">{{ config('app.name') }}</a>
        <nav class="flex flex-wrap items-center justify-end gap-x-4 gap-y-2 text-sm">
            @auth
                @php
                    $unread = auth()->user()->unreadMessagesCount();
                    $ordersBadge = auth()->user()->pendingSalesCount() + auth()->user()->refundChoicesCount();
                    $walletKobo = auth()->user()->walletBalanceKobo();
                @endphp
                <a href="{{ route('listings.create') }}" class="bg-black text-white px-3 py-2 rounded">Sell</a>
                <a href="{{ route('orders.index') }}">
                    Orders
                    @if ($ordersBadge > 0)
                        <span class="ml-1 bg-red-600 text-white text-xs rounded-full px-2 py-0.5">{{ $ordersBadge }}</span>
                    @endif
                </a>
                <a href="{{ route('wallet.index') }}">
                    Wallet
                    <!-- @if ($walletKobo > 0)
                        <span class="text-green-700">₦{{ number_format($walletKobo / 100, 2) }}</span>
                    @endif -->
                </a>
                <a href="{{ route('earnings.index') }}">Earnings</a>
                <a href="{{ route('conversations.index') }}">
                    ✉ Messages
                    @if ($unread > 0)
                        <span class="ml-1 bg-red-600 text-white text-xs rounded-full px-2 py-0.5">{{ $unread }}</span>
                    @endif
                </a>
                <a href="{{ route('favorites.index') }}">♥ Saved</a>
                <a href="{{ route('listings.mine') }}">Selling</a>
                <a href="{{ route('members.show', auth()->user()) }}">My profile</a>
                <a href="{{ route('profile.edit') }}">Settings</a>
                @if (auth()->user()->is_admin)
                    <a href="{{ route('admin.reports') }}" class="text-red-700 font-medium">Admin</a>
                @endif
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="text-gray-600">Log out</button>
                </form>
            @else
                <a href="{{ route('login') }}">Log in</a>
                <a href="{{ route('register') }}" class="bg-black text-white px-3 py-2 rounded">Sign up</a>
            @endauth
        </nav>
    </div>
</header>
<main class="max-w-6xl mx-auto px-4 py-6">
    @auth
        @unless (auth()->user()->hasVerifiedEmail())
            <div class="mb-4 p-3 bg-amber-100 text-amber-900 rounded text-sm flex flex-wrap items-center justify-between gap-2">
                <span>Please verify your email to sell, buy, message and save items. Check your inbox for the link.</span>
                <form method="POST" action="{{ route('verification.send') }}">
                    @csrf
                    <button class="underline">Resend email</button>
                </form>
            </div>
        @endunless
    @endauth

    @if (session('status'))
        <div class="mb-4 p-3 bg-green-100 text-green-800 rounded">{{ session('status') }}</div>
    @endif
    {{ $slot }}
</main>
</body>
</html>