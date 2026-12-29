<?php

namespace Tests\Feature;

use App\Models\GameRound;
use App\Models\User;
use App\Services\RoundService;
use App\Services\SkyRush;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SkyRushTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
        $this->freezeTime();
    }

    private function fly(int $crash, ?string $auto = null, int $stake = 100): int
    {
        $this->app->bind(SkyRush::class, fn () => new class(app(RoundService::class), $crash) extends SkyRush
        {
            public function __construct(RoundService $rounds, private int $crash)
            {
                parent::__construct($rounds);
            }

            protected function crashPoint(): int
            {
                return $this->crash;
            }
        });

        return $this->postJson('/games/sky-rush', ['stake' => $stake, 'auto' => $auto, 'request_key' => (string) Str::uuid()])
            ->assertOk()->assertJson(['active' => true, 'crash' => null])->json('id');
    }

    private function balance(): int
    {
        return $this->user->wallet->fresh()->balance;
    }

    public function test_cashing_out_pays_the_multiplier_once(): void
    {
        $id = $this->fly(300);
        $this->travel(11600)->milliseconds(); // 2.00x

        $this->postJson("/games/sky-rush/{$id}/cash-out")->assertJson(['active' => false, 'cashOut' => 200, 'payout' => 200, 'crash' => 300]);
        $this->postJson("/games/sky-rush/{$id}/cash-out")->assertJson(['payout' => 200]);
        $this->assertSame(1100, $this->balance());
        $this->artisan('wallet:check')->assertSuccessful();
    }

    public function test_cashing_out_too_late_loses(): void
    {
        $id = $this->fly(150);
        $this->travel(6700)->milliseconds(); // 1.49x
        $this->getJson("/games/sky-rush/{$id}")->assertJson(['active' => true, 'crash' => null]);
        $this->travel(100)->milliseconds(); // 1.50x

        $this->postJson("/games/sky-rush/{$id}/cash-out")->assertJson(['active' => false, 'cashOut' => null, 'payout' => 0, 'crash' => 150]);
        $this->assertSame(900, $this->balance());
    }

    public function test_automatic_cash_out_works_after_the_browser_is_closed(): void
    {
        $this->fly(250, '2.5');
        $this->travel(1)->hours();
        $this->get('/games/sky-rush')->assertOk();
        $this->assertSame(1150, $this->balance());
    }

    public function test_automatic_cash_out_just_above_the_crash_point_loses(): void
    {
        $this->fly(249, '2.5');
        $this->travel(1)->hours();
        $this->get('/games/sky-rush');
        $this->assertSame(900, $this->balance());
    }

    public function test_the_longest_flight_pays_100x(): void
    {
        $id = $this->fly(SkyRush::MAX, null, 10);
        $this->travel(80)->seconds();
        $this->getJson("/games/sky-rush/{$id}")->assertJson(['cashOut' => 10000, 'payout' => 1000]);
    }

    public function test_the_crash_point_is_never_sent_during_a_flight(): void
    {
        $id = $this->fly(7777);
        $this->assertStringNotContainsString('7777', $this->getJson("/games/sky-rush/{$id}")->content());
        $this->assertStringNotContainsString('7777', $this->get('/games/sky-rush')->content());
    }

    public function test_only_one_flight_at_a_time_and_only_your_own(): void
    {
        $id = $this->fly(500);
        $this->assertSame($id, $this->fly(500));
        $this->assertSame(900, $this->balance());

        $this->actingAs(User::factory()->create());
        $this->getJson("/games/sky-rush/{$id}")->assertNotFound();
        $this->postJson("/games/sky-rush/{$id}/cash-out")->assertNotFound();
        $this->assertTrue(GameRound::sole()->isActive());
    }

    public function test_bad_bets_are_refused(): void
    {
        foreach ([['stake' => 9], ['stake' => 501], ['stake' => 10, 'auto' => '1'], ['stake' => 10, 'auto' => '100.01']] as $bet) {
            $this->postJson('/games/sky-rush', [...$bet, 'request_key' => (string) Str::uuid()])->assertUnprocessable();
        }
        $this->assertSame(1000, $this->balance());
    }

    public function test_every_cash_out_point_returns_about_97_percent(): void
    {
        $range = 100000;
        foreach ([101, 150, 200, 1000, 10000] as $target) {
            $wins = 0;
            for ($random = 1; $random <= $range; $random++) {
                $wins += SkyRush::crashFromRandom($random, $range) >= $target ? 1 : 0;
            }
            $this->assertEqualsWithDelta(0.97, $wins / $range * $target / 100, 0.001);
        }
    }
}
