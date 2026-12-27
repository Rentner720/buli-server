<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/** Append-only record of retroactive admin changes. */
class ChangeLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['type', 'admin_id', 'admin_name', 'season', 'summary', 'details'];

    protected $casts = ['details' => 'array'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Change logs cannot be edited.'));
        static::deleting(fn () => throw new LogicException('Change logs cannot be deleted.'));
    }
}
