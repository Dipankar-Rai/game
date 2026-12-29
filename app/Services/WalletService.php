<?php

namespace App\Services;

use App\Exceptions\InsufficientCoins;
use App\Models\LedgerTransaction;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * The only code that changes a balance. Every movement takes coins from one wallet and
 * adds the same number to another, so all wallets together always add up to zero.
 */
class WalletService
{
    /** Create a new player's wallet and give the welcome coins. */
    public function open(User $user): Wallet
    {
        return DB::transaction(function () use ($user) {
            $wallet = new Wallet;
            $wallet->user_id = $user->id;
            $wallet->save();

            $this->transfer(
                Wallet::system(Wallet::ISSUANCE), $wallet, config('game.welcome_coins'),
                'welcome', "welcome:{$user->id}", 'Welcome coins',
            );

            return $wallet->refresh();
        });
    }

    /** Give today's free coins. Returns false if they were already claimed. */
    public function claimDaily(User $user): bool
    {
        return $this->transfer(
            Wallet::system(Wallet::ISSUANCE), $user->wallet, config('game.daily_coins'),
            'daily', $this->dailyKey($user), 'Daily free coins',
        )->wasRecentlyCreated;
    }

    public function dailyClaimed(User $user): bool
    {
        return LedgerTransaction::where('idempotency_key', $this->dailyKey($user))->exists();
    }

    /**
     * Move coins between wallets. Repeating a call with the same key moves nothing and
     * returns the original transaction.
     */
    public function transfer(
        Wallet $from, Wallet $to, int $amount, string $type, string $key, string $description,
    ): LedgerTransaction {
        if ($amount <= 0 || $from->is($to)) {
            throw new InvalidArgumentException('A transfer needs a positive amount and two different wallets.');
        }

        try {
            return DB::transaction(function () use ($from, $to, $amount, $type, $key, $description) {
                // Inserted first: the unique key stops a repeated request before any coins move.
                $transaction = LedgerTransaction::create([
                    'type' => $type, 'idempotency_key' => $key, 'description' => $description,
                ]);

                // Always update in id order so two transfers cannot deadlock each other.
                $changes = [$from->id => -$amount, $to->id => $amount];
                ksort($changes);

                foreach ($changes as $walletId => $change) {
                    $this->apply($transaction, $walletId, $change);
                }

                return $transaction;
            });
        } catch (UniqueConstraintViolationException $e) {
            return $this->replay($e, $from, $to, $amount, $type, $key);
        }
    }

    private function apply(LedgerTransaction $transaction, int $walletId, int $change): void
    {
        // The balance check and the change are one SQL statement, so simultaneous requests
        // cannot both spend the same coins. System wallets are allowed to go below zero.
        $updated = Wallet::whereKey($walletId)
            ->when($change < 0, fn ($query) => $query->where(
                fn ($q) => $q->whereNotNull('code')->orWhere('balance', '>=', -$change)
            ))
            ->increment('balance', $change);

        if ($updated !== 1) {
            throw new InsufficientCoins;
        }

        $transaction->entries()->create([
            'wallet_id' => $walletId,
            'amount' => $change,
            'balance_after' => Wallet::whereKey($walletId)->value('balance'),
        ]);
    }

    private function replay(
        UniqueConstraintViolationException $e, Wallet $from, Wallet $to, int $amount, string $type, string $key,
    ): LedgerTransaction {
        $original = LedgerTransaction::with('entries')->where('idempotency_key', $key)->first() ?? throw $e;
        $entries = $original->entries->pluck('amount', 'wallet_id');

        if ($original->type !== $type || $entries->get($from->id) !== -$amount || $entries->get($to->id) !== $amount) {
            throw new InvalidArgumentException('This key was already used for a different transfer.');
        }

        return $original;
    }

    private function dailyKey(User $user): string
    {
        return "daily:{$user->id}:".now(config('game.timezone'))->toDateString();
    }
}
