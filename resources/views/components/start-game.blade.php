@props(['game', 'label', 'limits', 'requestKey', 'button'])
<form class="start" method="post" action="{{ route('games.cards.start', $game->key()) }}">
    @csrf
    <input type="hidden" name="request_key" value="{{ $requestKey }}">
    <x-field name="stake" :label="$label.' ('.$limits['min'].' to '.$limits['max'].')'" type="number"
        :value="$limits['min']" :min="$limits['min']" :max="$limits['max']" step="1" inputmode="numeric" />
    <button class="button">{{ $button }}</button>
</form>
