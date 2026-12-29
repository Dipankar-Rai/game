<?php

namespace App\Games;

/**
 * Rules of a card game played against the computer. The rules only change the $state array;
 * CardTable saves it and moves the coins.
 *
 * Every state has: done (bool), payout (int, coins returned to the player) and summary (string).
 */
interface CardGame
{
    public function key(): string;

    /** Coins taken when a game with this stake starts. */
    public function openingCost(int $stake): int;

    /** @return array<string, mixed> */
    public function deal(int $stake): array;

    /**
     * Make the player's move, then the computer's reply.
     *
     * @param  array<string, mixed>  $state
     * @return int Coins the player must pay for this move
     */
    public function play(array &$state, string $action, ?int $card = null): int;
}
