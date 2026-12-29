<?php

namespace App\Games;

/**
 * Teen Patti for one player and three computer players. Seat 0 is the player.
 *
 * "unit" is the current blind bet. A player who has seen their cards pays twice as much.
 */
class TeenPatti implements CardGame
{
    public const NAMES = ['You', 'Meera (computer)', 'Ravi (computer)', 'Kabir (computer)'];

    /** The blind bet cannot go above this many times the boot. */
    private const UNIT_LIMIT = 8;

    /** Everyone left must show when the pot reaches this many times the boot. */
    public const POT_LIMIT = 100;

    public function key(): string
    {
        return 'teen-patti';
    }

    public function openingCost(int $stake): int
    {
        return $stake;
    }

    public function deal(int $stake): array
    {
        $deck = Card::shuffle(range(0, 51));

        return [
            'boot' => $stake,
            'unit' => $stake,
            'pot' => $stake * 4,
            'round' => 1,
            'players' => array_map(fn (int $seat) => [
                'cards' => array_slice($deck, $seat * 3, 3), 'seen' => false, 'packed' => false, 'bet' => $stake,
            ], range(0, 3)),
            'log' => ['Everyone paid the boot of '.$stake.'.'],
            'done' => false, 'payout' => 0, 'summary' => '',
        ];
    }

    /** Coins each action costs a player now. An action that is not listed is not allowed. */
    public function options(array $state, int $seat = 0): array
    {
        $player = $state['players'][$seat];
        $bet = $state['unit'] * ($player['seen'] ? 2 : 1);

        return array_filter([
            'see' => $player['seen'] ? null : 0,
            'bet' => $bet,
            'raise' => $state['unit'] * 2 <= $state['boot'] * self::UNIT_LIMIT ? $bet * 2 : null,
            'show' => count($this->active($state)) === 2 ? $bet : null,
            'pack' => 0,
        ], fn (?int $cost) => $cost !== null);
    }

    public function play(array &$state, string $action, ?int $card = null): int
    {
        $cost = $this->options($state)[$action] ?? throw new InvalidMove('You cannot do that now.');
        $state['log'] = [];
        $this->act($state, 0, $action);

        if ($action !== 'see') {
            foreach ([1, 2, 3] as $seat) {
                if (! $state['done'] && ! $state['players'][$seat]['packed']) {
                    $this->computerTurn($state, $seat);
                }
            }
            $state['round']++;
        }

        return $cost;
    }

    /** @return list<int> Seats still in the game */
    public function active(array $state): array
    {
        return array_keys(array_filter($state['players'], fn (array $player) => ! $player['packed']));
    }

    private function act(array &$state, int $seat, string $action): void
    {
        $cost = $this->options($state, $seat)[$action];
        $player = &$state['players'][$seat];
        $player['bet'] += $cost;
        $state['pot'] += $cost;

        if ($action === 'raise') {
            $state['unit'] *= 2;
        }
        if ($action === 'see') {
            $player['seen'] = true;
        }
        if ($action === 'pack') {
            $player['packed'] = true;
        }

        $state['log'][] = self::NAMES[$seat].' '.match ($action) {
            'see' => 'looked at the cards.',
            'bet' => 'bet '.$cost.($player['seen'] ? '.' : ' blind.'),
            'raise' => 'raised with '.$cost.($player['seen'] ? '.' : ' blind.'),
            'show' => 'paid '.$cost.' for a show.',
            'pack' => 'packed.',
        };

        $active = $this->active($state);

        if ($seat === 0 && $action === 'pack') {
            $this->finish($state, [], 'You packed.');
        } elseif (count($active) === 1) {
            $this->finish($state, $active, 'Everyone else packed.');
        } elseif ($action === 'show') {
            // On an exact tie, the player who asked for the show loses.
            $winners = $this->best($state, $active);
            $this->finish($state, count($winners) > 1 ? array_values(array_diff($winners, [$seat])) : $winners);
        } elseif ($state['pot'] >= $state['boot'] * self::POT_LIMIT) {
            $state['log'][] = 'The pot reached its limit, so everyone showed.';
            $this->finish($state, $this->best($state, $active));
        }
    }

    /** The computer uses only its own cards and the public bets, never the player's cards. */
    private function computerTurn(array &$state, int $seat): void
    {
        $player = $state['players'][$seat];

        if (! $player['seen']) {
            if (random_int(1, 100) > 25 + 20 * $state['round']) {
                $this->act($state, $seat, isset($this->options($state, $seat)['raise']) && random_int(1, 10) === 1 ? 'raise' : 'bet');

                return;
            }
            $this->act($state, $seat, 'see');
        }

        $options = $this->options($state, $seat);
        $strength = TeenPattiHand::strength($player['cards']);
        $chance = 1.0;
        foreach ($this->active($state) as $other) {
            if ($other !== $seat) {
                // An opponent who has looked and is still betting probably has a better hand.
                $chance *= $state['players'][$other]['seen'] ? max(0, ($strength - .35) / .65) : $strength;
            }
        }

        $this->act($state, $seat, match (true) {
            $chance < $options['bet'] / ($state['pot'] + $options['bet']) && random_int(1, 100) > 7 => 'pack',
            isset($options['raise']) && $strength > .9 && random_int(1, 100) <= 60 => 'raise',
            isset($options['show']) && ($state['round'] >= 6 || ($state['round'] >= 3 && $strength < .9)) => 'show',
            default => 'bet',
        });
    }

    /** @return list<int> The seats with the best hand; more than one on an exact tie */
    private function best(array $state, array $seats): array
    {
        $scores = array_map(fn (int $seat) => TeenPattiHand::score($state['players'][$seat]['cards']), array_combine($seats, $seats));

        return array_keys($scores, max($scores));
    }

    private function finish(array &$state, array $winners, ?string $reason = null): void
    {
        $won = in_array(0, $winners, true);
        $state['done'] = true;
        $state['winners'] = $winners;
        $state['payout'] = $won ? intdiv($state['pot'], count($winners)) : 0;

        $names = implode(' and ', array_map(fn (int $seat) => self::NAMES[$seat], $winners));
        $state['summary'] = $reason
            ?? $names.' won with '.lcfirst(TeenPattiHand::name($state['players'][$winners[0]]['cards'])).'.';
    }
}
