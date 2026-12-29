<x-layout title="Sky Rush">
    <h1>Sky Rush</h1>
    <div class="split">
    <section class="card table" id="sky" data-url="{{ route('games.sky-rush') }}" data-growth="{{ App\Services\SkyRush::GROWTH }}" data-max="{{ App\Services\SkyRush::MAX }}" data-round="{{ json_encode($round) }}">
        <ol class="crashes" aria-label="Your last flights">
            @foreach ($history as $old)<li @class(['win' => $old->payout])>{{ number_format($old->result['crash'] / 100, 2) }}x</li>@endforeach
        </ol>
        <div class="sky">
            <svg viewBox="0 0 600 260" aria-hidden="true">
                <path class="trail-fill" d=""/><path class="trail" d=""/>
                <g class="plane"><path d="M-30 4L-22 4L-14 -3L4 -7L-6 -20L2 -20L18 -9L30 -10Q38 -8 32 -3L14 3L6 16L-1 16L2 5L-14 7Z"/></g>
            </svg>
            <p class="multiplier"><span>1.00</span>x</p>
        </div>
        <p class="result" role="status">Take off, then cash out before the plane flies away.</p>
        <form>
            <x-field name="stake" :label="'Coins to play ('.$limits['min'].' to '.$limits['max'].')'" type="number" :value="$limits['min']" :min="$limits['min']" :max="$limits['max']" step="1" inputmode="numeric" />
            <div class="field"><label for="auto">Cash out automatically at (optional)</label>
                <input id="auto" name="auto" type="number" min="1.01" max="100" step="0.01" placeholder="For example 2.00" inputmode="decimal"></div>
            <button class="button wide">Take off</button>
        </form>
    </section>
    <aside>
    <details>
        <summary>Rules and payouts</summary>
        <p>The multiplier starts at 1.00x and climbs until the plane flies away at a random point. Cash out first and you get your coins times the multiplier. If you do not, you lose them.</p>
        <p>The flight is decided by the server at take-off and is not affected by your bet. About 3 in 100 flights end at once. At 100x you are cashed out automatically.</p>
        <p>On average about 97% of the coins played are returned, so your balance will usually go down over time. Earlier flights do not help predict the next one.</p>
        <p>The server's clock decides when you cashed out. If your connection is slow, use automatic cash-out.</p>
    </details>
    </aside>
    </div>
    <script src="{{ asset('js/sky-rush.js') }}" defer></script>
</x-layout>
