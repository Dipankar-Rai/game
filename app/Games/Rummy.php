<?php

namespace App\Games;

/**
 * Points rummy, 13 cards, against one computer player. The loser pays their points times the
 * point value, so 80 points are held at the start and settled at the end.
 */
class Rummy implements CardGame
{
    private const FIRST_DROP = 20;

    private const LATER_DROP = 40;

    public function key(): string
    {
        return 'rummy';
    }

    public function openingCost(int $stake): int
    {
        return $stake * RummyHand::MAX_POINTS;
    }

    public function deal(int $stake): array
    {
        $deck = Card::shuffle([...range(0, 51), ...range(0, 51), Card::JOKER, Card::JOKER]);
        $hands = [array_splice($deck, 0, 13), array_splice($deck, 0, 13)];
        $wild = array_pop($deck);
        $wildRank = $wild === Card::JOKER ? 1 : Card::rank($wild);

        // The first open card is never a joker.
        $first = array_key_first(array_filter($deck, fn (int $card) => ! RummyHand::isJoker($card, $wildRank)));
        $open = array_splice($deck, $first, 1);

        return [
            'value' => $stake, 'wild' => $wild, 'wildRank' => $wildRank,
            'stock' => $deck, 'open' => $open,
            'hands' => [$this->sort($hands[0]), $hands[1]],
            'phase' => 'draw', 'drawn' => null, 'taken' => null, 'turn' => 1,
            'log' => [], 'done' => false, 'payout' => 0, 'summary' => '',
        ];
    }

    public function dropPoints(array $state): int
    {
        return $state['turn'] === 1 ? self::FIRST_DROP : self::LATER_DROP;
    }

    public function canTakeOpen(array $state): bool
    {
        return ! RummyHand::isJoker(end($state['open']), $state['wildRank']);
    }

    /** The position of a card the player can discard to finish, if there is one. */
    public function winningDiscard(array $state): ?int
    {
        if ($state['done'] || $state['phase'] !== 'discard') {
            return null;
        }

        $hand = new RummyHand($state['hands'][0], $state['wildRank']);
        foreach ($state['hands'][0] as $i => $card) {
            if ($hand->arrange($i)['points'] === 0) {
                return $i;
            }
        }

        return null;
    }

    public function play(array &$state, string $action, ?int $card = null): int
    {
        $phase = in_array($action, ['stock', 'open', 'drop'], true) ? 'draw' : 'discard';
        if ($state['phase'] !== $phase || ! in_array($action, ['stock', 'open', 'drop', 'discard', 'declare'], true)) {
            throw new InvalidMove('You cannot do that now.');
        }

        match ($action) {
            'drop' => $this->playerLoses($state, $this->dropPoints($state), 'You dropped.'),
            'discard' => $this->discard($state, $card),
            'declare' => $this->declare($state),
            default => $this->draw($state, $action),
        };

        return 0;
    }

    private function draw(array &$state, string $from): void
    {
        if ($from === 'open' && ! $this->canTakeOpen($state)) {
            throw new InvalidMove('A joker cannot be taken from the open pile.');
        }

        $card = $this->take($state, $from);
        $state['drawn'] = $card;
        $state['taken'] = $from === 'open' ? $card : null;
        $state['hands'][0] = $this->sort([...$state['hands'][0], $card]);
        $state['phase'] = 'discard';
        $state['log'] = ['You drew the '.Card::name($card).'.'];
    }

    private function discard(array &$state, ?int $position): void
    {
        if ($position === null || ! isset($state['hands'][0][$position])) {
            throw new InvalidMove('Choose a card to discard.');
        }
        if ($state['hands'][0][$position] === $state['taken']) {
            throw new InvalidMove('You cannot discard the card you just took from the open pile.');
        }

        $card = $this->remove($state, 0, $position);
        $state['phase'] = 'draw';
        $state['drawn'] = $state['taken'] = null;
        $state['log'] = ['You discarded the '.Card::name($card).'.'];
        $this->computerTurn($state);
        $state['turn']++;
    }

    private function declare(array &$state): void
    {
        $position = $this->winningDiscard($state) ?? throw new InvalidMove('Your hand is not ready to declare yet.');
        $this->remove($state, 0, $position);

        $points = (new RummyHand($state['hands'][1], $state['wildRank']))->arrange()['points'];
        $won = $points * $state['value'];
        $this->finish($state, $this->openingCost($state['value']) + $won,
            "You declared and won. The computer had {$points} points, so you gained ".number_format($won).' coins.');
    }

    /** The computer uses only its own cards and the top open card. */
    private function computerTurn(array &$state): void
    {
        $now = (new RummyHand($state['hands'][1], $state['wildRank']))->progress();
        $from = 'stock';

        if ($this->canTakeOpen($state)) {
            $open = end($state['open']);
            [, $progress] = $this->bestDiscard([...$state['hands'][1], $open], $state['wildRank'], $open);
            $from = $progress > $now + 8 ? 'open' : 'stock';
        }

        $card = $this->take($state, $from);
        $state['hands'][1][] = $card;
        [$position, $progress] = $this->bestDiscard($state['hands'][1], $state['wildRank'], $from === 'open' ? $card : null);
        $discard = $this->remove($state, 1, $position);

        $state['log'][] = $from === 'open'
            ? 'The computer took the '.Card::name($card).' and discarded the '.Card::name($discard).'.'
            : 'The computer drew from the closed pile and discarded the '.Card::name($discard).'.';

        if ($progress >= 10000) {
            $points = (new RummyHand($state['hands'][0], $state['wildRank']))->arrange()['points'];
            $this->playerLoses($state, $points, 'The computer declared.');
        }
    }

    /** @return array{int, float} Position to discard, and the progress of the hand that is left */
    private function bestDiscard(array $cards, int $wildRank, ?int $keep): array
    {
        $hand = new RummyHand($cards, $wildRank);
        $best = [0, -INF];
        foreach ($cards as $i => $card) {
            if ($card !== $keep && ($progress = $hand->progress($i)) > $best[1]) {
                $best = [$i, $progress];
            }
        }

        return $best;
    }

    private function take(array &$state, string $from): int
    {
        if ($from === 'open') {
            return array_pop($state['open']);
        }

        $card = array_pop($state['stock']);
        if ($state['stock'] === []) {
            // Reuse the open pile, leaving its top card in place.
            $top = array_pop($state['open']);
            $state['stock'] = Card::shuffle($state['open']);
            $state['open'] = [$top];
        }

        return $card;
    }

    private function remove(array &$state, int $player, int $position): int
    {
        [$card] = array_splice($state['hands'][$player], $position, 1);
        $state['open'][] = $card;

        return $card;
    }

    private function playerLoses(array &$state, int $points, string $reason): void
    {
        $lost = $points * $state['value'];
        $this->finish($state, $this->openingCost($state['value']) - $lost,
            "{$reason} You had {$points} points and lost ".number_format($lost).' coins.');
    }

    private function finish(array &$state, int $payout, string $summary): void
    {
        $state['done'] = true;
        $state['payout'] = $payout;
        $state['summary'] = $summary;
    }

    /** @param  list<int>  $cards */
    private function sort(array $cards): array
    {
        sort($cards);

        return $cards;
    }
}
