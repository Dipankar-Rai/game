<?php

namespace App\Games;

final class TeenPattiHand
{
    public const NAMES = ['High card', 'Pair', 'Colour', 'Sequence', 'Pure sequence', 'Trail'];

    /**
     * A list that ranks the hand: compare two with <=>. The first number is the kind of hand.
     *
     * @param  array{int, int, int}  $cards
     * @return list<int>
     */
    public static function score(array $cards): array
    {
        $ranks = array_map(fn (int $card) => Card::rank($card) === 1 ? 14 : Card::rank($card), $cards);
        rsort($ranks);
        [$a, $b, $c] = $ranks;
        $flush = count(array_unique(array_map(Card::suit(...), $cards))) === 1;

        if ($a === $c) {
            return [5, $a, 0, 0];
        }

        // A-K-Q is the highest sequence, A-2-3 the second highest, then K-Q-J.
        $run = match (true) {
            $ranks === [14, 13, 12] => 15,
            $ranks === [14, 3, 2] => 14,
            $a - 1 === $b && $b - 1 === $c => $a,
            default => 0,
        };

        return match (true) {
            $run > 0 => [$flush ? 4 : 3, $run, 0, 0],
            $flush => [2, $a, $b, $c],
            $a === $b => [1, $a, $c, 0],
            $b === $c => [1, $b, $a, 0],
            default => [0, $a, $b, $c],
        };
    }

    public static function name(array $cards): string
    {
        return self::NAMES[self::score($cards)[0]];
    }

    /** Roughly the share of random hands that this hand beats, from 0 to 1. */
    public static function strength(array $cards): float
    {
        [$kind, $top, $middle] = self::score($cards);

        if ($kind > 0) {
            // Where each kind starts and how much of all hands it covers.
            [$start, $share] = [1 => [.7439, .1694], [.9133, .0496], [.9629, .0326], [.9955, .0022], [.9976, .0024]][$kind];

            return $start + $share * ($top - 2) / 13;
        }

        // Count high-card hands with a lower top card, then place this one by its middle card.
        $hands = fn (int $t) => intdiv(($t - 2) * ($t - 3), 2) - ($t >= 4 ? 1 : 0) - ($t === 14 ? 1 : 0);
        $below = array_sum(array_map($hands, range(4, 14))) - array_sum(array_map($hands, range($top, 14)));

        return .7439 * ($below + $hands($top) * ($middle - 3) / max(1, $top - 3)) / 284;
    }
}
