<x-layout>
    @guest
        <section class="hero">
            <h1>Play for fun, never for money</h1>
            <div>
                <p>Join and get {{ number_format(config('game.welcome_coins')) }} free coins, plus {{ number_format(config('game.daily_coins')) }} more every day.</p>
                <a class="button" href="{{ route('register') }}">Create a free account</a>
            </div>
        </section>
    @else
        <h1>Hello, {{ auth()->user()->name }}</h1>
    @endguest
    <section class="games" id="games">
        <h2>Games</h2>
        <nav class="tabs" aria-label="Game categories">
            @foreach ($categories as $key => $category)
                <a href="{{ route('home', ['category' => $key]) }}#games" @if ($selected === $key) aria-current="page" @endif>{{ $category['name'] }}</a>
            @endforeach
        </nav>
        <div class="grid">
            @foreach ($games as $key => $game)
                @if (isset($game['url']))
                    <a class="card game" href="{{ url($game['url']) }}">
                        <img src="{{ asset("images/games/{$key}.webp") }}" alt="" width="1200" height="900">
                        <span class="caption"><strong>{{ $game['name'] }}</strong><span>{{ $game['text'] }}</span></span>
                    </a>
                @else
                    <div class="card game soon">
                        <img src="{{ asset("images/games/{$key}.webp") }}" alt="" width="1200" height="900">
                        <span class="caption"><strong>{{ $game['name'] }}</strong><span>{{ $game['text'] }}</span></span>
                    </div>
                @endif
            @endforeach
        </div>
    </section>
</x-layout>
