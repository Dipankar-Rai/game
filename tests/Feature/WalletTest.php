<?php

namespace Tests\Feature;

use App\Exceptions\InsufficientCoins;
use App\Models\LedgerEntry;
use App\Models\User;
use App\Models\Wallet;
use App\Services\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;
use Tests\TestCase;

class WalletTest extends TestCase
{
    use RefreshDatabase;

    public function test_daily_coins_can_be_claimed_once_per_indian_day(): void
    {
        $user = User::factory()->create();
        $this->travelTo('2026-12-29 18:00:00'); // 23:30 in India

        $this->actingAs($user)->post('/wallet/daily')->assertRedirect('/wallet');
        $this->post('/wallet/daily');
        $this->assertSame(1500, $user->wallet->fresh()->balance);

        $this->travelTo('2026-12-29 18:31:00'); // 00:01 the next day in India
        $this->post('/wallet/daily');
        $this->assertSame(2000, $user->wallet->fresh()->balance);
        $this->get('/wallet')->assertOk()->assertSee('2,000')->assertSee('Daily free coins')->assertSee('Claimed today');
        $this->artisan('wallet:check')->assertSuccessful();
    }

    public function test_spending_too_much_changes_nothing(): void
    {
        $wallet = User::factory()->create()->wallet;
        $entries = LedgerEntry::count();

        try {
            app(WalletService::class)->transfer($wallet, Wallet::system('casino'), 1001, 'stake', 'k', 'Test');
            $this->fail('The transfer should have been refused.');
        } catch (InsufficientCoins) {
        }

        $this->assertSame(1000, $wallet->fresh()->balance);
        $this->assertSame($entries, LedgerEntry::count());
        $this->assertDatabaseMissing('ledger_transactions', ['idempotency_key' => 'k']);
    }

    public function test_a_repeated_key_moves_coins_once_and_cannot_be_reused(): void
    {
        $service = app(WalletService::class);
        $wallet = User::factory()->create()->wallet;
        $casino = Wallet::system('casino');

        $first = $service->transfer($wallet, $casino, 100, 'stake', 'same', 'Test');
        $second = $service->transfer($wallet, $casino, 100, 'stake', 'same', 'Test');

        $this->assertTrue($first->is($second));
        $this->assertSame(900, $wallet->fresh()->balance);

        $this->expectException(InvalidArgumentException::class);
        $service->transfer($wallet, $casino, 200, 'stake', 'same', 'Test');
    }

    public function test_negative_amounts_are_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        app(WalletService::class)->transfer(User::factory()->create()->wallet, Wallet::system('casino'), -5, 'stake', 'k', 'Test');
    }

    public function test_ledger_entries_cannot_be_changed(): void
    {
        User::factory()->create();
        $this->expectException(LogicException::class);
        LedgerEntry::first()->update(['amount' => 5]);
    }

    public function test_the_check_finds_a_changed_balance(): void
    {
        $user = User::factory()->create();
        DB::table('wallets')->where('user_id', $user->id)->update(['balance' => 999999]);
        $this->artisan('wallet:check')->assertFailed();
    }
}
