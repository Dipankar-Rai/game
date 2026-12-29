<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientCoins;
use App\Games\CardGame;
use App\Games\InvalidMove;
use App\Games\Rummy;
use App\Games\TeenPatti;
use App\Services\CardTable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CardGameController extends Controller
{
    private const GAMES = ['teen-patti' => TeenPatti::class, 'rummy' => Rummy::class];

    public function show(Request $request, string $game): View
    {
        $rounds = $request->user()->gameRounds()->where('game', $game);

        return view("games.{$game}", [
            'game' => $this->game($game),
            // The open round, or the one that has just finished.
            'round' => (clone $rounds)->active($game)->first()
                ?? (clone $rounds)->whereKey(session('round_id'))->first(),
            'history' => (clone $rounds)->where('status', 'finished')->latest('id')->limit(5)->get(),
            'limits' => config("game.stakes.{$game}"),
            'requestKey' => (string) Str::uuid(),
        ]);
    }

    public function start(Request $request, CardTable $table, string $game): RedirectResponse
    {
        $limits = config("game.stakes.{$game}");
        $data = $request->validate([
            'stake' => ['required', 'integer', "between:{$limits['min']},{$limits['max']}"],
            'request_key' => ['required', 'uuid'],
        ]);

        return $this->respond($game, fn () => $table->start(
            $request->user(), $this->game($game), (int) $data['stake'], $data['request_key'],
        )->id);
    }

    public function play(Request $request, CardTable $table, string $game): RedirectResponse
    {
        $data = $request->validate([
            'round' => ['required', 'integer'],
            'version' => ['required', 'integer'],
            'action' => ['required', 'string', 'max:20'],
            'card' => ['nullable', 'integer'],
        ]);
        $round = $request->user()->gameRounds()->where('game', $game)->findOrFail($data['round']);

        return $this->respond($game, fn () => $table->play(
            $round, $this->game($game), (int) $data['version'], $data['action'],
            isset($data['card']) ? (int) $data['card'] : null,
        )->id);
    }

    private function game(string $game): CardGame
    {
        return app(self::GAMES[$game]);
    }

    /** @param  callable(): int  $action */
    private function respond(string $game, callable $action): RedirectResponse
    {
        $page = redirect()->to(route('games.cards', $game).'#table');

        try {
            return $page->with('round_id', $action())->withInput(request()->only('stake'));
        } catch (InsufficientCoins|InvalidMove $e) {
            return $page->withInput(request()->only('stake'))->withErrors(['move' => $e->getMessage()]);
        }
    }
}
