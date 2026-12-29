<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GameRound extends Model
{
    public const ACTIVE = 'active';

    public const FINISHED = 'finished';

    protected $fillable = ['user_id', 'game', 'request_key', 'stake', 'payout', 'result', 'status', 'active_key', 'state'];

    /** The state holds hidden cards and future results. Never send it to the browser. */
    protected $hidden = ['state'];

    protected $attributes = ['version' => 0];

    protected function casts(): array
    {
        return [
            'stake' => 'integer', 'payout' => 'integer', 'version' => 'integer',
            'result' => 'array', 'state' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeActive(Builder $query, string $game): void
    {
        $query->where('game', $game)->where('status', self::ACTIVE);
    }

    public function isActive(): bool
    {
        return $this->status === self::ACTIVE;
    }
}
