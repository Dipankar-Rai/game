@use('App\Games\RummyHand')
@php
    $state = $round?->state;
    $active = $round?->isActive();
    if ($round) {
        $cards = $state['hands'][0];
        $isJoker = fn (int $card) => RummyHand::isJoker($card, $state['wildRank']);
        $mine = (new RummyHand($cards, $state['wildRank']))->arrange();
        $discarding = $active && $state['phase'] === 'discard';
        $ready = $game->winningDiscard($state) !== null;
        $fresh = $discarding ? array_search($state['drawn'], $cards, true) : null;
        $groups = [...$mine['groups'], ...($mine['loose'] ? [['kind' => 'Not grouped', 'cards' => $mine['loose']]] : [])];
    }
@endphp
<x-layout title="Rummy">
    <h1>Rummy</h1>
    <div class="split">
    <section class="card table" id="table">
        @error('move')<p class="error" role="alert">{{ $message }}</p>@enderror
        @if ($round)
            @if ($state['log'])<ul class="log" role="status">@foreach ($state['log'] as $line)<li>{{ $line }}</li>@endforeach</ul>@endif
            @if (! $active)<p class="result {{ $round->payout > $round->stake ? 'win' : '' }}" role="status">{{ $state['summary'] }}</p>@endif
            <form method="post" action="{{ route('games.cards.play', 'rummy') }}">
                @csrf
                <input type="hidden" name="round" value="{{ $round->id }}">
                <input type="hidden" name="version" value="{{ $round->version }}">
                <div class="piles">
                    <div><x-card /><span>Closed pile</span>
                        @if ($active && ! $discarding)<button class="button small" name="action" value="stock">Draw</button>@endif</div>
                    <div><x-card :card="end($state['open'])" :wild="$isJoker(end($state['open']))" /><span>Open pile</span>
                        @if ($active && ! $discarding && $game->canTakeOpen($state))<button class="button small plain" name="action" value="open">Take</button>@endif</div>
                    <div><x-card :card="$state['wild']" wild /><span>Joker</span></div>
                </div>
                <h2>Your cards @unless ($discarding)<small>{{ $mine['points'] }} points</small>@endunless</h2>
                <div class="groups">
                    @foreach ($groups as $group)
                        <fieldset><legend>{{ $group['kind'] }}</legend>
                            @foreach ($group['cards'] as $i)
                                @if ($discarding)
                                    <label class="pick"><input type="radio" name="card" value="{{ $i }}" @disabled($cards[$i] === $state['taken'])><x-card :card="$cards[$i]" :wild="$isJoker($cards[$i])" :fresh="$i === $fresh" /></label>
                                @else
                                    <x-card :card="$cards[$i]" :wild="$isJoker($cards[$i])" />
                                @endif
                            @endforeach
                        </fieldset>
                    @endforeach
                </div>
                @if ($discarding)
                    <p>{{ $ready ? 'Your hand is complete. Declare to win!' : 'Choose a card, then discard it.' }}</p>
                    <div class="actions">
                        @if ($ready)<button class="button" name="action" value="declare">Declare and win</button>@endif
                        <button @class(['button', 'plain' => $ready]) name="action" value="discard">Discard</button>
                    </div>
                @elseif ($active)
                    <p>Draw from the closed pile, or take the open card.</p>
                    <div class="actions"><button class="button plain" name="action" value="drop">Drop (lose {{ number_format($game->dropPoints($state) * $state['value']) }} coins)</button></div>
                @endif
            </form>
            @if (! $active)
                @php($other = (new RummyHand($state['hands'][1], $state['wildRank']))->arrange())
                <h2>Computer's cards <small>{{ $other['points'] }} points</small></h2>
                <div class="groups">
                    @foreach ([...$other['groups'], ...($other['loose'] ? [['kind' => 'Not grouped', 'cards' => $other['loose']]] : [])] as $group)
                        <fieldset><legend>{{ $group['kind'] }}</legend>@foreach ($group['cards'] as $i)<x-card :card="$state['hands'][1][$i]" :wild="$isJoker($state['hands'][1][$i])" />@endforeach</fieldset>
                    @endforeach
                </div>
            @endif
        @else
            <p>Arrange 13 cards into sequences and sets before the computer does. Your cards are grouped for you.</p>
        @endif
        @unless ($active)
            <x-start-game :$game :$limits :$requestKey label="Coins per point" :button="$round ? 'Play again' : 'Deal the cards'" />
            <p class="quiet">{{ RummyHand::MAX_POINTS }} points are held when the game starts. What you do not lose is returned at the end.</p>
        @endunless
    </section>
    <aside>
    <details>
        <summary>How to play</summary>
        <p><strong>Your turn:</strong> draw one card, then discard one. Declare when your hand is complete.</p>
        <p><strong>A complete hand</strong> has at least two sequences, one of them pure, and every other card in a sequence or set. A sequence is three or more cards in a row in one suit. A set is three or four cards of the same rank in different suits. A pure sequence uses no jokers.</p>
        <p><strong>Jokers:</strong> printed jokers and every card with the same rank as the joker on the table can stand in for any card. If a printed joker is turned up, aces are jokers.</p>
        <p><strong>Points:</strong> A, K, Q and J count 10, other cards their number, and jokers 0. All cards count until you have a pure sequence, up to {{ RummyHand::MAX_POINTS }}. The loser pays their points times the coins per point.</p>
        <p><strong>Drop:</strong> give up before drawing for 20 points on your first turn, or 40 later.</p>
        <p>The computer cannot see your cards or the closed pile, and no fee is taken.</p>
    </details>
    <x-history :rounds="$history" />
    </aside>
    </div>
</x-layout>
