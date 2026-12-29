<x-layout title="Wallet">
    <div class="split wide-end wallet">
    <section>
            <h1>Your wallet</h1>
            <p class="big">{{ number_format($wallet->balance) }} <small>coins</small></p>
        <form method="post" action="{{ route('wallet.daily') }}">
            @csrf
            <button class="button" @disabled($claimed)>{{ $claimed ? 'Claimed today' : 'Claim '.number_format(config('game.daily_coins')).' free coins' }}</button>
        </form>
    </section>
    <section>
    <h2>History</h2>
    <div class="scroll">
        <table>
            <thead><tr><th>When</th><th>What</th><th class="num">Coins</th><th class="num">Balance</th></tr></thead>
            <tbody>
                @foreach ($entries as $entry)
                    <tr>
                        <td>{{ $entry->created_at->timezone(config('game.timezone'))->format('d M Y, H:i') }}</td>
                        <td>{{ $entry->transaction->description }}</td>
                        <td class="num {{ $entry->amount > 0 ? 'win' : '' }}">{{ $entry->amount > 0 ? '+' : '' }}{{ number_format($entry->amount) }}</td>
                        <td class="num">{{ number_format($entry->balance_after) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <nav class="pages">
        @if ($entries->previousPageUrl())<a href="{{ $entries->previousPageUrl() }}">Newer</a>@endif
        @if ($entries->nextPageUrl())<a href="{{ $entries->nextPageUrl() }}">Older</a>@endif
    </nav>
    </section>
    </div>
</x-layout>
