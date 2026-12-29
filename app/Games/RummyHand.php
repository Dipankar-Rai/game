<?php

namespace App\Games;

/**
 * Finds the best way to group a rummy hand.
 *
 * A finished hand needs a pure sequence (no jokers), a second sequence, and every other card
 * in a sequence or set. Jokers score nothing and can join any group except the pure sequence,
 * so a hand is finished exactly when its points are zero.
 */
final class RummyHand
{
    public const MAX_POINTS = 80;

    /** @var list<array{mask: int, jokers: int, wild: int, points: int, kind: string, order: list<int>}> */
    private array $groups = [];

    /** @var list<int> */
    private array $points = [];

    private int $jokerMask = 0;

    /** @var array<int, array{int, list<int>}> */
    private array $memo = [];

    /** @var array<int, list<int>> Group numbers by their lowest card position */
    private array $byLowest = [];

    /** @param  list<int>  $cards  Up to 14 cards */
    public function __construct(private array $cards, private int $wildRank)
    {
        foreach ($cards as $i => $card) {
            $joker = self::isJoker($card, $wildRank);
            $this->points[$i] = $joker ? 0 : self::cardPoints($card);
            $this->jokerMask |= $joker ? 1 << $i : 0;
        }
        $this->findGroups();
    }

    public static function isJoker(int $card, int $wildRank): bool
    {
        return $card === Card::JOKER || Card::rank($card) === $wildRank;
    }

    public static function cardPoints(int $card): int
    {
        $rank = Card::rank($card);

        return $rank === 1 || $rank > 10 ? 10 : $rank;
    }

    /**
     * @param  int|null  $without  Leave out the card in this position (the one being discarded)
     * @return array{points: int, groups: list<array{kind: string, cards: list<int>}>, loose: list<int>}
     *                                                                                                   Cards are given as positions in the hand
     */
    public function arrange(?int $without = null): array
    {
        [$points, $chosen] = $this->solve($this->available($without));

        return ['points' => $points] + $this->describe($chosen, $this->available($without));
    }

    /** How close the hand is to finished, for choosing the computer's moves. Higher is better. */
    public function progress(?int $without = null): float
    {
        $all = $this->available($without);
        [$points, $chosen] = $this->solve($all);

        if ($points === 0) {
            return 10000;
        }

        $loose = $all & ~$this->jokerMask;
        $pure = false;
        $score = 0.0;
        foreach ($chosen as $g) {
            $loose &= ~$this->groups[$g]['mask'];
            $score += $this->groups[$g]['points'];
            $pure = $pure || $this->groups[$g]['kind'] === 'Pure sequence';
        }
        $score += ($pure ? 30 : 0) + 8 * $this->count($all & $this->jokerMask);

        // Loose cards are worth more when another card could turn them into a group.
        $positions = $this->positions($loose);
        foreach ($positions as $n => $i) {
            $score -= $this->points[$i] / 5;
            foreach (array_slice($positions, $n + 1) as $j) {
                $score += $this->fit($this->cards[$i], $this->cards[$j]);
            }
        }

        return $score;
    }

    private function fit(int $a, int $b): float
    {
        if (Card::suit($a) !== Card::suit($b)) {
            return Card::rank($a) === Card::rank($b) ? 3 : 0;
        }

        $gap = abs(Card::rank($a) - Card::rank($b));
        $gap = min($gap, Card::rank($a) === 1 || Card::rank($b) === 1 ? 13 - $gap : $gap);

        return [1 => 5, 2 => 3][$gap] ?? 0;
    }

    private function available(?int $without): int
    {
        return ((1 << count($this->cards)) - 1) & ~($without === null ? 0 : 1 << $without);
    }

    /** @return array{int, list<int>} Points left over, and the groups used */
    private function solve(int $all): array
    {
        $jokers = $this->count($all & $this->jokerMask);
        $total = array_sum(array_map(fn (int $i) => $this->points[$i], $this->positions($all)));
        $usable = fn (array $g, int $mask, int $free) => ($g['mask'] & ~$mask) === 0 && $free >= $g['jokers'] + $g['wild'];

        // Without a pure sequence every card counts, but still group them to help the player.
        $best = [min(self::MAX_POINTS, $total), $this->cover($all, $jokers)[1]];
        $bestPure = -1;

        foreach ($this->groups as $p => $pure) {
            if ($pure['kind'] !== 'Pure sequence' || ! $usable($pure, $all, $jokers)) {
                continue;
            }
            $rest = $all & ~$pure['mask'];
            $free = $jokers - $pure['wild'];

            // With no second sequence, only the pure sequence is safe.
            if ($pure['points'] > $bestPure && min(self::MAX_POINTS, $total - $pure['points']) <= $best[0]) {
                $bestPure = $pure['points'];
                $best = [min(self::MAX_POINTS, $total - $bestPure), [$p, ...$this->cover($rest, $free)[1]]];
            }

            foreach ($this->groups as $s => $second) {
                if ($second['kind'] === 'Set' || ! $usable($second, $rest, $free)) {
                    continue;
                }
                [$covered, $others] = $this->cover($rest & ~$second['mask'], $free - $second['jokers'] - $second['wild']);
                $points = min(self::MAX_POINTS, $total - $pure['points'] - $second['points'] - $covered);
                if ($points < $best[0]) {
                    $best = [$points, [$p, $s, ...$others]];
                }
                if ($points === 0) {
                    return $best;
                }
            }
        }

        return $best;
    }

    /**
     * The most points that groups can cover, using at most this many jokers.
     *
     * @return array{int, list<int>}
     */
    private function cover(int $mask, int $jokers): array
    {
        if ($mask === 0) {
            return [0, []];
        }

        $key = $mask << 5 | $jokers;
        if (isset($this->memo[$key])) {
            return $this->memo[$key];
        }

        $low = $this->positions($mask & -$mask)[0];
        $best = $this->cover($mask & ~(1 << $low), $jokers);

        foreach ($this->byLowest[$low] ?? [] as $g) {
            $group = $this->groups[$g];
            $cost = $group['jokers'] + $group['wild'];
            if (($group['mask'] & ~$mask) === 0 && $cost <= $jokers) {
                [$points, $others] = $this->cover($mask & ~$group['mask'], $jokers - $cost);
                if ($points + $group['points'] > $best[0]) {
                    $best = [$points + $group['points'], [$g, ...$others]];
                }
            }
        }

        return $this->memo[$key] = $best;
    }

    /**
     * List every group of up to five cards. Longer sequences are always two shorter ones, and
     * spare jokers can join any group, so each group is listed with the fewest jokers it needs.
     */
    private function findGroups(): void
    {
        $max = $this->count($this->jokerMask);
        $suits = $ranks = [];
        foreach ($this->cards as $i => $card) {
            if ($card !== Card::JOKER) {
                $rank = Card::rank($card);
                $suits[Card::suit($card)][$rank][] = $i;
                $ranks[$rank][Card::suit($card)][] = $i;
                if ($rank === 1) {
                    $suits[Card::suit($card)][14][] = $i;
                }
            }
        }

        foreach ($suits as $byRank) {
            foreach (array_keys($byRank) as $start) {
                $this->extendSequence($byRank, $start, $start, [], $max);
            }
        }

        foreach ($ranks as $bySuit) {
            $sets = [[]];
            foreach ($bySuit as $positions) {
                foreach ($sets as $set) {
                    foreach ($positions as $i) {
                        $sets[] = [...$set, $i];
                    }
                }
            }
            foreach ($sets as $set) {
                if (count($set) >= 2 && 3 - count($set) <= $max) {
                    $this->addGroup($set, max(0, 3 - count($set)), 'Set');
                }
            }
        }
    }

    private function extendSequence(array $byRank, int $start, int $rank, array $cards, int $max): void
    {
        foreach ($byRank[$rank] as $i) {
            if (in_array($i, $cards, true)) {
                continue;
            }
            $now = [...$cards, $i];
            $length = $rank - $start + 1;
            $jokers = max($length, 3) - count($now);
            if ($jokers <= $max) {
                $this->addGroup($now, $jokers, $jokers === 0 ? 'Pure sequence' : 'Sequence');
            }
            for ($next = $rank + 1; $next <= min(14, $start + 4); $next++) {
                if (isset($byRank[$next]) && $next - $start - count($now) <= $max) {
                    $this->extendSequence($byRank, $start, $next, $now, $max);
                }
            }
        }
    }

    private function addGroup(array $cards, int $jokers, string $kind): void
    {
        $mask = array_reduce($cards, fn (int $mask, int $i) => $mask | 1 << $i, 0);
        $this->byLowest[min($cards)][] = count($this->groups);
        $this->groups[] = [
            'mask' => $mask,
            'jokers' => $jokers,
            // Wild cards used as themselves are no longer free to be jokers.
            'wild' => $this->count($mask & $this->jokerMask),
            'points' => array_sum(array_map(fn (int $i) => $this->points[$i], $cards)),
            'kind' => $kind,
            'order' => $cards,
        ];
    }

    private function describe(array $chosen, int $left): array
    {
        $order = ['Pure sequence' => 0, 'Sequence' => 1, 'Set' => 2];
        usort($chosen, fn (int $a, int $b) => $order[$this->groups[$a]['kind']] <=> $order[$this->groups[$b]['kind']]);

        foreach ($chosen as $g) {
            $left &= ~$this->groups[$g]['mask'];
        }
        $spare = $this->positions($left & $this->jokerMask);

        $groups = [];
        foreach ($chosen as $g) {
            $group = $this->groups[$g];
            $jokers = array_splice($spare, 0, $group['jokers']);
            $left &= ~array_reduce($jokers, fn (int $mask, int $i) => $mask | 1 << $i, 0);
            $groups[] = ['kind' => $group['kind'], 'cards' => [...$group['order'], ...$jokers]];
        }

        return ['groups' => $groups, 'loose' => $this->positions($left)];
    }

    /** @return list<int> */
    private function positions(int $mask): array
    {
        $positions = [];
        for ($i = 0; $mask >> $i; $i++) {
            if ($mask >> $i & 1) {
                $positions[] = $i;
            }
        }

        return $positions;
    }

    private function count(int $mask): int
    {
        return substr_count(decbin($mask), '1');
    }
}
