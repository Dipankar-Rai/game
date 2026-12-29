<?php

namespace App\Services;

use App\Games\CardGame;
use App\Models\GameRound;
use App\Models\User;

/** Connects the rules of a card game to saved rounds and coins. */
class CardTable
{
    public function __construct(private RoundService $rounds) {}

    public function start(User $user, CardGame $game, int $stake, string $requestKey): GameRound
    {
        return $this->rounds->start($user, $game->key(), $game->openingCost($stake), $game->deal($stake), $requestKey);
    }

    public function play(GameRound $round, CardGame $game, int $version, string $action, ?int $card): GameRound
    {
        return $this->rounds->move($round, $version, function (GameRound $round) use ($game, $action, $card) {
            $state = $round->state;
            $this->rounds->charge($round, $game->play($state, $action, $card));
            $round->state = $state;

            if ($state['done']) {
                $this->rounds->finish($round, $state['payout'], ['summary' => $state['summary']]);
            }
        });
    }
}
