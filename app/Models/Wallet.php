<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Only WalletService may change a balance, so it is deliberately not fillable.
 */
class Wallet extends Model
{
    public const ISSUANCE = 'issuance';

    public const CASINO = 'casino';

    protected $fillable = [];

    protected $attributes = ['balance' => 0];

    protected function casts(): array
    {
        return ['balance' => 'integer'];
    }

    public static function system(string $code): self
    {
        return self::where('code', $code)->firstOrFail();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function entries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class);
    }
}
