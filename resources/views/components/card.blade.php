@props(['card' => null, 'wild' => false, 'fresh' => false])
@use('App\Games\Card')
@if ($card === null)
    <span class="playing-card back" role="img" aria-label="Face-down card"></span>
@else
    <span role="img" aria-label="{{ Card::name($card) }}{{ $wild ? ' (joker)' : '' }}{{ $fresh ? ' (just drawn)' : '' }}"
        @class(['playing-card', 'red' => Card::isRed($card), 'wild' => $wild, 'fresh' => $fresh, 'printed' => $card === Card::JOKER])>
        @if ($card === Card::JOKER)<b>★</b><i>Joker</i>@else<b>{{ Card::rankLabel(Card::rank($card)) }}</b><i>{{ Card::suitLabel($card) }}</i>@endif
    </span>
@endif
