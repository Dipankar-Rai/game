<?php

namespace App\Models;

use LogicException;

/**
 * Ledger records are history: they can be added, never changed or removed.
 */
trait AppendOnly
{
    protected static function bootAppendOnly(): void
    {
        static::updating(fn () => throw new LogicException('Ledger records cannot be changed.'));
        static::deleting(fn () => throw new LogicException('Ledger records cannot be deleted.'));
    }
}
