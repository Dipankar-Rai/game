<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientCoins;
use App\Models\GameRound;
use App\Services\SkyRush;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SkyRushController extends Controller
{
    public function __construct(private SkyRush $game) {}

    public function show(Request $request): View
    {
        $round = $this->game->settle($request->user());

        return view('games.sky-rush', [
            'round' => $round?->isActive() ? $this->describe($round) : null,
            'history' => $request->user()->gameRounds()->where('game', SkyRush::GAME)
                ->where('status', GameRound::FINISHED)->latest('id')->limit(12)->get(),
            'limits' => config('game.stakes.sky-rush'),
        ]);
    }

    public function start(Request $request): JsonResponse
    {
        $limits = config('game.stakes.sky-rush');
        $data = $request->validate([
            'stake' => ['required', 'integer', "between:{$limits['min']},{$limits['max']}"],
            'auto' => ['nullable', 'decimal:0,2', 'between:1.01,'.SkyRush::MAX / 100],
            'request_key' => ['required', 'uuid'],
        ], attributes: ['auto' => 'automatic cash-out']);

        try {
            $round = $this->game->start(
                $request->user(), (int) $data['stake'],
                isset($data['auto']) ? (int) round($data['auto'] * 100) : null, $data['request_key'],
            );
        } catch (InsufficientCoins $e) {
            throw ValidationException::withMessages(['stake' => $e->getMessage()]);
        }

        return response()->json($this->describe($round));
    }

    public function status(Request $request, int $round): JsonResponse
    {
        $this->game->settle($request->user());

        return response()->json($this->describe($this->find($request, $round)));
    }

    public function cashOut(Request $request, int $round): JsonResponse
    {
        return response()->json($this->describe($this->game->cashOut($this->find($request, $round))));
    }

    private function find(Request $request, int $round): GameRound
    {
        return $request->user()->gameRounds()->where('game', SkyRush::GAME)->findOrFail($round);
    }

    /** What the browser may know. The crash point is only included once the round is over. */
    private function describe(GameRound $round): array
    {
        return [
            'id' => $round->id,
            'active' => $round->isActive(),
            'stake' => $round->stake,
            'elapsed' => $round->isActive() ? $this->game->elapsed($round) : null,
            'payout' => $round->payout,
            'cashOut' => $round->result['cash_out'] ?? null,
            'crash' => $round->result['crash'] ?? null,
            'balance' => $round->user->wallet->balance,
        ];
    }
}
