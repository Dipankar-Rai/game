<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class HomeTest extends TestCase
{
    use RefreshDatabase;

    private const GAMES = ['Teen Patti', 'Rummy', 'Sky Rush'];

    public static function tabs(): array
    {
        return [
            'default' => ['/', 'Card and crash games', self::GAMES],
            'games' => ['/?category=games', 'Card and crash games', self::GAMES],
            'sports' => ['/?category=sports', 'Sports', ['Cricket', 'Football']],
            'unknown' => ['/?category=nope', 'Card and crash games', self::GAMES],
            'not text' => ['/?category[]=cards', 'Card and crash games', self::GAMES],
        ];
    }

    #[DataProvider('tabs')]
    public function test_each_tab_shows_its_games(string $url, string $tab, array $games): void
    {
        $page = $this->get($url)->assertOk()->content();

        $this->assertSame(1, preg_match_all('/aria-current="page"\s*>([^<]+)</', $page, $current));
        $this->assertSame($tab, $current[1][0]);
        preg_match_all('/<strong>([^<]+)</', $page, $shown);
        $this->assertSame($games, $shown[1]);
    }

    public function test_every_listed_game_opens(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (config('games') as $category) {
            foreach (array_filter(array_column($category['games'], 'url')) as $url) {
                $this->get($url)->assertOk();
            }
        }
    }
}
