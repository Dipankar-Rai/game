<?php

namespace Tests\Feature;

use App\Games\Card;
use App\Games\RummyHand;
use App\Games\TeenPattiHand;
use App\Models\GameRound;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CardGamesTest extends TestCase
{
    use RefreshDatabase;

    private static function cards(string $labels): array
    {
        return array_map(fn (string $label) => $label === 'JK' ? Card::JOKER : Card::make($label), explode(' ', $labels));
    }

    private function start(string $game, int $stake, ?string $key = null): GameRound
    {
        $this->post("/games/{$game}", ['stake' => $stake, 'request_key' => $key ?? (string) Str::uuid()])->assertSessionHasNoErrors();

        return GameRound::where('game', $game)->latest('id')->first();
    }

    private function move(GameRound $round, string $action, ?int $card = null, ?int $version = null)
    {
        return $this->post("/games/{$round->game}/play", [
            'round' => $round->id, 'version' => $version ?? $round->fresh()->version, 'action' => $action, 'card' => $card,
        ]);
    }

    private function change(GameRound $round, callable $change): void
    {
        $state = $round->fresh()->state;
        $change($state);
        GameRound::whereKey($round->id)->update(['state' => json_encode($state)]);
    }

    public function test_teen_patti_hands_are_ranked_correctly(): void
    {
        $order = ['2♠ 3♥ 5♣', 'A♠ K♥ J♣', '2♠ 2♥ 3♣', 'A♠ A♥ K♣', '2♠ 3♠ 5♠', 'A♠ K♠ J♠', '2♠ 3♥ 4♣',
            'K♠ Q♥ J♣', 'A♠ 2♥ 3♣', 'A♠ K♥ Q♣', '2♠ 3♠ 4♠', 'A♠ K♠ Q♠', '2♠ 2♥ 2♣', 'A♠ A♥ A♣'];
        $scores = array_map(fn (string $hand) => TeenPattiHand::score(self::cards($hand)), $order);
        $sorted = $scores;
        sort($sorted);

        $this->assertSame($sorted, $scores);
        $this->assertSame(TeenPattiHand::score(self::cards('9♠ 7♥ 4♣')), TeenPattiHand::score(self::cards('4♠ 9♥ 7♣')));
    }

    public static function rummyHands(): array
    {
        return [
            'complete' => ['3♠ 4♠ 5♠ 7♥ 8♥ 9♥ K♠ K♥ K♣ Q♠ Q♥ Q♦ Q♣', 0],
            'complete with jokers' => ['3♠ 4♠ 5♠ 7♥ JK 9♥ K♠ K♥ 2♣ Q♠ Q♥ Q♦ 2♦', 0],
            'joker rank used as itself' => ['A♠ 2♠ 3♠ 7♥ 8♥ 9♥ K♠ K♥ K♣ Q♠ Q♥ Q♦ Q♣', 0],
            'ace high' => ['Q♠ K♠ A♠ 7♥ 8♥ 9♥ K♠ K♥ K♣ 5♠ 5♥ 5♦ 5♣', 0],
            'no wrapping round the ace' => ['K♠ A♠ 3♠ 7♥ 8♥ 9♥ 4♥ 5♥ 6♥ 5♠ 5♥ 5♦ 5♣', 23],
            'no pure sequence' => ['3♠ JK 5♠ 7♥ JK 9♥ K♠ K♥ K♣ Q♠ Q♥ Q♦ Q♣', 80],
            'only one sequence' => ['3♠ 4♠ 5♠ K♠ K♥ K♣ 9♠ 9♥ 9♣ 6♥ 6♦ 6♣ 6♠', 75],
        ];
    }

    #[DataProvider('rummyHands')]
    public function test_rummy_points(string $hand, int $points): void
    {
        $this->assertSame($points, (new RummyHand(self::cards($hand), 2))->arrange()['points']);
    }

    public function test_a_teen_patti_win_pays_the_pot(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $round = $this->start('teen-patti', 10);
        $this->assertSame(990, $user->wallet->fresh()->balance);

        $this->change($round, function (array &$state) {
            $state['players'][0]['cards'] = self::cards('A♠ A♥ A♣');
            $state['players'][1]['cards'] = self::cards('K♠ K♥ K♣');
            $state['players'][2]['packed'] = $state['players'][3]['packed'] = true;
        });
        $this->move($round, 'see');
        $this->move($round, 'show')->assertRedirect('/games/teen-patti#table');

        $round->refresh();
        $this->assertSame([30, 60], [$round->stake, $round->payout]);
        $this->assertSame(1030, $user->wallet->fresh()->balance);
        $this->artisan('wallet:check')->assertSuccessful();
    }

    public function test_asking_for_a_show_loses_a_tie(): void
    {
        $this->actingAs(User::factory()->create());
        $round = $this->start('teen-patti', 10);
        $this->change($round, function (array &$state) {
            $state['players'][0]['cards'] = self::cards('A♠ K♥ 9♣');
            $state['players'][1]['cards'] = self::cards('A♥ K♠ 9♦');
            $state['players'][2]['packed'] = $state['players'][3]['packed'] = true;
        });
        $this->move($round, 'show');

        $this->assertSame([1], $round->fresh()->state['winners']);
        $this->assertSame(0, $round->fresh()->payout);
    }

    public function test_hidden_cards_are_not_sent_to_the_browser(): void
    {
        $this->actingAs(User::factory()->create());
        $round = $this->start('teen-patti', 10);
        $page = $this->get('/games/teen-patti')->assertOk();
        $this->assertSame(12, substr_count($page->content(), 'Face-down card'));
        $this->assertStringNotContainsString(' of spades', $page->content());

        $round = $this->start('rummy', 1);
        $page = $this->get('/games/rummy')->assertOk()->content();
        // The player's 13 cards, the open card and the joker.
        $this->assertSame(15, substr_count($page, 'class="playing-card') - substr_count($page, 'playing-card back'));
    }

    public function test_repeated_and_invalid_moves_change_nothing(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $key = (string) Str::uuid();
        $round = $this->start('teen-patti', 10, $key);
        $this->start('teen-patti', 10, $key);
        $this->start('teen-patti', 10);
        $this->assertDatabaseCount('game_rounds', 1);

        $this->move($round, 'show')->assertSessionHasErrors('move');
        $this->move($round, 'nonsense')->assertSessionHasErrors('move');
        $this->assertSame(990, $user->wallet->fresh()->balance);

        $this->move($round, 'bet', version: 0);
        $after = [$round->fresh()->state, $user->wallet->fresh()->balance];
        $this->move($round, 'bet', version: 0);
        $this->assertSame($after, [$round->fresh()->state, $user->wallet->fresh()->balance]);
    }

    public function test_a_bet_without_enough_coins_is_refused(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $round = $this->start('teen-patti', 50);
        $this->change($round, fn (array &$state) => $state['unit'] = 2000);
        $before = $round->fresh()->state;
        $this->move($round, 'bet')->assertSessionHasErrors('move');

        $this->assertSame($before, $round->fresh()->state);
        $this->assertSame(0, $round->fresh()->version);
        $this->assertSame(950, $user->wallet->fresh()->balance);
    }

    public function test_players_cannot_touch_each_others_games(): void
    {
        $this->actingAs(User::factory()->create());
        $round = $this->start('teen-patti', 10);

        $this->actingAs(User::factory()->create());
        $this->move($round, 'pack')->assertNotFound();
    }

    public function test_declaring_a_complete_rummy_hand_wins(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $round = $this->start('rummy', 2);
        $this->assertSame(840, $user->wallet->fresh()->balance);

        $this->move($round, 'declare')->assertSessionHasErrors('move');
        $this->change($round, function (array &$state) {
            $state['wildRank'] = 2;
            $state['hands'][0] = self::cards('3♠ 4♠ 5♠ 7♥ 8♥ 9♥ K♠ K♥ K♣ Q♠ Q♥ Q♦ Q♣');
            $state['hands'][1] = self::cards('3♠ 4♠ 5♠ 7♥ 8♥ 9♥ K♠ K♥ K♣ Q♠ Q♥ 9♦ 6♣');
            $state['stock'][] = Card::make('4♦');
        });
        $this->move($round, 'stock');
        $this->get('/games/rummy')->assertSee('Declare and win');
        $this->move($round, 'declare');

        // The computer had Q, Q, 9 and 6 left over: 35 points at 2 coins each.
        $this->assertSame(1070, $user->wallet->fresh()->balance);
        $this->get('/games/rummy')->assertOk();
        $this->artisan('wallet:check')->assertSuccessful();
    }

    public function test_dropping_rummy_costs_20_then_40_points(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $this->move($this->start('rummy', 1), 'drop');
        $this->assertSame(980, $user->wallet->fresh()->balance);

        $round = $this->start('rummy', 1);
        $this->change($round, fn (array &$state) => $state['turn'] = 2);
        $this->move($round, 'drop');
        $this->assertSame(940, $user->wallet->fresh()->balance);
    }

    public function test_a_card_taken_from_the_open_pile_cannot_be_discarded_at_once(): void
    {
        $this->actingAs(User::factory()->create());
        $round = $this->start('rummy', 1);
        $this->move($round, 'open');
        $state = $round->fresh()->state;
        $this->move($round, 'discard', array_search($state['taken'], $state['hands'][0]))->assertSessionHasErrors('move');
        $this->move($round, 'discard')->assertSessionHasErrors('move');
        $this->assertCount(14, $round->fresh()->state['hands'][0]);
    }
}
