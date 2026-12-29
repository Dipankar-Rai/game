<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    private function form(array $changes = []): array
    {
        return [...[
            'name' => 'Test Player', 'email' => 'Player@Example.com', 'date_of_birth' => '1995-05-05',
            'password' => 'secret123', 'password_confirmation' => 'secret123', 'terms' => '1',
        ], ...$changes];
    }

    public function test_joining_creates_an_account_with_welcome_coins(): void
    {
        $this->post('/register', $this->form())->assertRedirect('/');

        $this->assertAuthenticated();
        $this->assertSame(1000, User::where('email', 'player@example.com')->sole()->wallet->balance);
        $this->artisan('wallet:check')->assertSuccessful();
    }

    public function test_under_18s_cannot_join_but_someone_turning_18_today_can(): void
    {
        $eighteenToday = now(config('game.timezone'))->subYears(18);

        $this->post('/register', $this->form(['date_of_birth' => $eighteenToday->copy()->addDay()->toDateString()]))
            ->assertSessionHasErrors('date_of_birth');
        $this->assertGuest();

        $this->post('/register', $this->form(['date_of_birth' => $eighteenToday->toDateString()]))->assertSessionHasNoErrors();
        $this->assertAuthenticated();
    }

    public function test_bad_sign_up_details_are_rejected(): void
    {
        User::factory()->create(['email' => 'player@example.com']);

        $this->post('/register', $this->form(['password' => 'short', 'terms' => null]))
            ->assertSessionHasErrors(['email', 'password', 'terms']);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_login_and_logout(): void
    {
        User::factory()->create(['email' => 'player@example.com']);

        $this->post('/login', ['email' => 'PLAYER@example.com', 'password' => 'password'])->assertRedirect('/');
        $this->assertAuthenticated();
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_repeated_wrong_passwords_are_blocked(): void
    {
        User::factory()->create(['email' => 'player@example.com']);

        foreach (range(1, 5) as $_) {
            $this->post('/login', ['email' => 'player@example.com', 'password' => 'wrong']);
        }

        $this->post('/login', ['email' => 'player@example.com', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_password_reset(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status');
        $this->post('/forgot-password', ['email' => 'nobody@example.com'])->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $this->get("/reset-password/{$notification->token}?email={$user->email}")->assertOk();
            $this->post('/reset-password', [
                'token' => $notification->token, 'email' => $user->email,
                'password' => 'newpass123', 'password_confirmation' => 'newpass123',
            ])->assertRedirect('/login');

            return true;
        });

        $this->post('/login', ['email' => $user->email, 'password' => 'newpass123']);
        $this->assertAuthenticatedAs($user);
    }

    public function test_guests_cannot_reach_the_wallet_or_games(): void
    {
        $this->get('/')->assertOk();
        $this->get('/wallet')->assertRedirect('/login');
        $this->post('/wallet/daily')->assertRedirect('/login');
        foreach (['teen-patti', 'rummy', 'sky-rush'] as $game) {
            $this->get("/games/{$game}")->assertRedirect('/login');
            $this->post("/games/{$game}")->assertRedirect('/login');
        }
    }
}
