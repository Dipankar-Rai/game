@props(['rounds'])
@if ($rounds->isNotEmpty())
    <h2>Your last games</h2>
    <div class="scroll"><table>
        <thead><tr><th>Result</th><th class="num">Played</th><th class="num">Returned</th></tr></thead>
        <tbody>
            @foreach ($rounds as $round)
                <tr><td>{{ $round->result['summary'] ?? '' }}</td><td class="num">{{ number_format($round->stake) }}</td><td class="num {{ $round->payout > $round->stake ? 'win' : '' }}">{{ number_format($round->payout) }}</td></tr>
            @endforeach
        </tbody>
    </table></div>
@endif
