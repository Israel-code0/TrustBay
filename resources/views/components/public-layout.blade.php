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
    <div class="max-w-6xl mx-auto px-4 py-3 flex items-center justify-between">
        <a href="{{ route('listings.index') }}" class="text-xl font-bold">{{ config('app.name') }}</a>
        <nav class="flex items-center gap-4 text-sm">
            @auth
                <a href="{{ route('listings.create') }}" class="bg-black text-white px-3 py-2 rounded">Sell</a>
                <a href="{{ route('favorites.index') }}">♥ Saved</a>
                <a href="{{ route('listings.mine') }}">Selling</a>
                <a href="{{ route('members.show', auth()->user()) }}">My profile</a>
                <a href="{{ route('profile.edit') }}">Settings</a>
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
    @if (session('status'))
        <div class="mb-4 p-3 bg-green-100 text-green-800 rounded">{{ session('status') }}</div>
    @endif
    {{ $slot }}
</main>
</body>
</html>