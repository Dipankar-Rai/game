@use('App\Games\TeenPatti')
@use('App\Games\TeenPattiHand')
@php
    $state = $round?->state;
    $active = $round?->isActive();
    $showdown = $round && ! $active && ! $state['players'][0]['packed'] && count($game->active($state)) > 1;
    $labels = ['see' => 'See my cards', 'bet' => $state && $state['players'][0]['seen'] ? 'Chaal' : 'Blind', 'raise' => 'Raise', 'show' => 'Show', 'pack' => 'Pack'];
@endphp
<x-layout title="Teen Patti">
    <h1>Teen Patti</h1>
    <div class="split">
    <section class="card table" id="table">
        @error('move')<p class="error" role="alert">{{ $message }}</p>@enderror
        @if ($round)
            <p class="pot">Pot <strong>{{ number_format($state['pot']) }}</strong> <small>Blind bet {{ $state['unit'] }}, seen bet {{ $state['unit'] * 2 }}</small></p>
            <div class="seats">
                @foreach ($state['players'] as $seat => $player)
                    @php($visible = $seat === 0 ? ($player['seen'] || ! $active) : ($showdown && ! $player['packed']))
                    <div @class(['seat', 'you' => $seat === 0, 'packed' => $player['packed'], 'winner' => ! $active && in_array($seat, $state['winners'] ?? [])])>
                        <strong>{{ TeenPatti::NAMES[$seat] }}</strong>
                        <div class="hand">@foreach ($player['cards'] as $card)<x-card :card="$visible ? $card : null" />@endforeach</div>
                        <span>{{ $player['packed'] ? 'Packed' : ($visible ? TeenPattiHand::name($player['cards']) : ($player['seen'] ? 'Seen' : 'Blind')) }}, bet {{ number_format($player['bet']) }}</span>
                    </div>
                @endforeach
            </div>
            <ul class="log" role="status">@foreach ($state['log'] as $line)<li>{{ $line }}</li>@endforeach</ul>
            @if ($active)
                <form class="actions" method="post" action="{{ route('games.cards.play', 'teen-patti') }}">
                    @csrf
                    <input type="hidden" name="round" value="{{ $round->id }}">
                    <input type="hidden" name="version" value="{{ $round->version }}">
                    @foreach ($game->options($state) as $action => $cost)
                        <button @class(['button', 'plain' => $action !== 'bet']) name="action" value="{{ $action }}">{{ $labels[$action] }}{{ $cost ? ' '.number_format($cost) : '' }}</button>
                    @endforeach
                </form>
            @else
                <p class="result {{ $round->payout ? 'win' : '' }}" role="status">{{ $state['summary'] }} {{ $round->payout ? 'You collected '.number_format($round->payout).' coins.' : '' }}</p>
            @endif
        @else
            <p>Three cards each, against three computer players. The best hand, or the last player left, takes the pot.</p>
        @endif
        @unless ($active)
            <x-start-game :$game :$limits :$requestKey label="Boot: coins each player puts in" :button="$round ? 'Play again' : 'Deal the cards'" />
        @endunless
    </section>
    <aside>
    <details>
        <summary>How to play</summary>
        <p><strong>Blind or seen:</strong> bet without looking (blind), or see your cards and pay double (chaal). Raise doubles the bet. Pack gives up your cards.</p>
        <p><strong>Show:</strong> when two players are left, pay for a show to compare hands. On an exact tie, whoever asked for the show loses. Everyone shows if the pot reaches {{ TeenPatti::POT_LIMIT }} times the boot.</p>
        <p><strong>Hands, best first:</strong> trail (three of a kind), pure sequence (same suit), sequence, colour (same suit), pair, high card. A-K-Q is the best sequence, then A-2-3.</p>
        <p>The computer players cannot see your cards, and no fee is taken from the pot.</p>
    </details>
    <x-history :rounds="$history" />
    </aside>
    </div>
</x-layout>
