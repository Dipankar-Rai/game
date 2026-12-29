<?php

namespace App\Services;

use App\Models\GameRound;
use App\Models\User;
use Random\Randomizer;

/**
 * A plane climbs and its multiplier grows until it flies away at a secret, random point.
 * The player keeps stake x multiplier by cashing out first.
 *
 * Multipliers are whole numbers of hundredths: 250 means 2.50x. Only the server's clock counts.
 */
class SkyRush
{
    public const GAME = 'sky-rush';

    /** The plane always lands, and pays, at 100x. */
    public const MAX = 10000;

    public const GROWTH = 0.00006;

    public function __construct(private RoundService $rounds) {}

    public function start(User $user, int $stake, ?int $autoCashOut, string $requestKey): GameRound
    {
        $this->settle($user);

        return $this->rounds->start($user, self::GAME, $stake, [
            'crash' => $this->crashPoint(),
            'auto' => min($autoCashOut ?? self::MAX, self::MAX),
            'started_ms' => $this->now(),
        ], $requestKey);
    }

    /** The open round, after ending it if the plane has already gone or auto cash-out was reached. */
    public function settle(User $user): ?GameRound
    {
        $round = $user->gameRounds()->active(self::GAME)->first();

        if ($round === null || $this->outcome($round) === null) {
            return $round;
        }

        return $this->rounds->move($round, $round->version, fn (GameRound $round) => $this->end($round, $this->outcome($round)));
    }

    public function cashOut(GameRound $round): GameRound
    {
        if (! $round->isActive()) {
            return $round;
        }

        return $this->rounds->move($round, $round->version, fn (GameRound $round) => $this->end(
            $round, $this->outcome($round) ?? self::multiplierAt($this->elapsed($round)),
        ));
    }

    public function elapsed(GameRound $round): int
    {
        return max(0, $this->now() - $round->state['started_ms']);
    }

    public static function multiplierAt(int $milliseconds): int
    {
        return (int) min(self::MAX, floor(100 * exp(self::GROWTH * $milliseconds)));
    }

    /** The chance of reaching any multiplier m is 97% / m, so every cash-out point returns about 97%. */
    public static function crashFromRandom(int $random, int $range): int
    {
        return max(100, min(self::MAX, intdiv(97 * $range, $random)));
    }

    /** The multiplier to pay, 0 for a loss, or null while the plane is still climbing. */
    private function outcome(GameRound $round): ?int
    {
        ['crash' => $crash, 'auto' => $auto] = $round->state;
        $now = self::multiplierAt($this->elapsed($round));

        return match (true) {
            $auto <= $crash && $now >= $auto => $auto,
            $now >= $crash => 0,
            default => null,
        };
    }

    private function end(GameRound $round, int $multiplier): void
    {
        $this->rounds->finish($round, intdiv($round->stake * $multiplier, 100), [
            'cash_out' => $multiplier ?: null, 'crash' => $round->state['crash'],
        ]);
    }

    protected function crashPoint(): int
    {
        $range = 2 ** 52;

        return self::crashFromRandom((new Randomizer)->getInt(1, $range), $range);
    }

    private function now(): int
    {
        return now()->getTimestampMs();
    }
}
