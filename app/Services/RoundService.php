<?php

namespace App\Services;

use App\Models\GameRound;
use App\Models\User;
use App\Models\Wallet;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Saves game rounds and moves their coins. A move and its coins are saved together or not at all.
 */
class RoundService
{
    public const NAMES = ['teen-patti' => 'Teen Patti', 'rummy' => 'Rummy', 'sky-rush' => 'Sky Rush'];

    public function __construct(private WalletService $wallets) {}

    /**
     * Start a round, or return the player's open round if there is one. Repeating a request
     * key returns the original round.
     *
     * @param  array<string, mixed>  $state
     */
    public function start(User $user, string $game, int $cost, array $state, string $requestKey, int $tries = 5): GameRound
    {
        try {
            return DB::transaction(function () use ($user, $game, $cost, $state, $requestKey) {
                $round = GameRound::create([
                    'user_id' => $user->id, 'game' => $game, 'request_key' => $requestKey,
                    'stake' => 0, 'payout' => 0, 'result' => [], 'state' => $state,
                    'status' => GameRound::ACTIVE, 'active_key' => "{$user->id}:{$game}",
                ]);
                $this->charge($round, $cost);
                $round->save();

                return $round;
            });
        } catch (UniqueConstraintViolationException $e) {
            return $user->gameRounds()->where('request_key', $requestKey)->first()
                ?? $user->gameRounds()->active($game)->first()
                // The round that was in the way has just ended, so try again.
                ?? ($tries > 1 ? $this->start($user, $game, $cost, $state, $requestKey, $tries - 1) : throw $e);
        }
    }

    /**
     * Play one move. If another request already moved past this version, nothing happens and the
     * latest round is returned.
     *
     * @param  Closure(GameRound): void  $move
     */
    public function move(GameRound $round, int $version, Closure $move): GameRound
    {
        return DB::transaction(function () use ($round, $version, $move) {
            // Updating first locks the row, so simultaneous moves are handled one at a time.
            $claimed = GameRound::whereKey($round->id)
                ->where('version', $version)->where('status', GameRound::ACTIVE)
                ->increment('version');

            $round = GameRound::findOrFail($round->id);

            if ($claimed === 1) {
                $move($round);
                $round->save();
            }

            return $round;
        });
    }

    /** Take coins for the round. Call inside start() or move(). */
    public function charge(GameRound $round, int $amount): void
    {
        if ($amount === 0) {
            return;
        }

        $this->wallets->transfer(
            $round->user->wallet, Wallet::system(Wallet::CASINO), $amount,
            'stake', "round:{$round->id}:stake:{$round->version}", self::NAMES[$round->game].' coins played',
        );
        $round->stake += $amount;
    }

    /**
     * End the round and pay the player. Call inside move().
     *
     * @param  array<string, mixed>  $result  Details that are safe to show the player
     */
    public function finish(GameRound $round, int $payout, array $result): void
    {
        if ($payout > 0) {
            $this->wallets->transfer(
                Wallet::system(Wallet::CASINO), $round->user->wallet, $payout,
                'payout', "round:{$round->id}:payout", self::NAMES[$round->game].' coins returned',
            );
        }

        $round->fill(['status' => GameRound::FINISHED, 'active_key' => null, 'payout' => $payout, 'result' => $result]);
    }
}
