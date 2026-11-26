<?php

namespace App\Models\Concerns;

use LogicException;

/** Historical events and versioned definitions are inserted, never edited in place. */
trait AppendOnly
{
    protected static function bootAppendOnly(): void
    {
        static::updating(function (): never {
            throw new LogicException('Historical records are append-only; create a new event or version.');
        });

        static::deleting(function (): never {
            throw new LogicException('Historical records cannot be deleted through Eloquent.');
        });
    }
}
