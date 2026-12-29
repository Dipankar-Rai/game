@props(['title' => null])
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' - ' : '' }}{{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body>
    <header class="bar">
        <a class="brand" href="{{ route('home') }}">{{ config('app.name') }}</a>
        <nav>
            @auth
                <a class="coins" href="{{ route('wallet') }}">{{ number_format(auth()->user()->wallet()->value('balance')) }} coins</a>
                <form method="post" action="{{ route('logout') }}">@csrf<button class="link">Log out</button></form>
            @else
                <a href="{{ route('login') }}">Log in</a>
                <a class="button small" href="{{ route('register') }}">Join free</a>
            @endauth
        </nav>
    </header>
    <main>
        @if (session('status'))
            <p class="notice" role="status">{{ session('status') }}</p>
        @endif
        {{ $slot }}
    </main>
    <footer>Adults {{ config('game.minimum_age') }}+ only. Coins are free, have no cash value, and cannot be bought or withdrawn.</footer>
</body>
</html>
