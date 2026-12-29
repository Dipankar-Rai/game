<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LedgerTransaction extends Model
{
    use AppendOnly;

    public const UPDATED_AT = null;

    protected $fillable = ['type', 'idempotency_key', 'description'];

    public function entries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class);
    }
}
