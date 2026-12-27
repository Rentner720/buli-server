<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    public const HIDE_TABLE_PREDICTION = 'hide_table_prediction';
    public const HIDE_PAYOUT_TABLE = 'hide_payout_table';
    public const USER_TABLE_HIDDEN_FROM = 'user_table_hidden_from';

    public $timestamps = false;
    public $incrementing = false;

    protected $primaryKey = 'key';
    protected $keyType = 'string';
    protected $fillable = ['key', 'value'];

    public static function get(string $key): ?string
    {
        return static::find($key)?->value;
    }

    public static function put(string $key, ?string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }

    /** Season whose user table an admin has released again. */
    public const USER_TABLE_RELEASED_SEASON = 'user_table_released_season';

    /**
     * Current season only: hidden from the first kickoff of the configured
     * matchday until an admin releases the table.
     */
    public static function userTableHidden(int $season): bool
    {
        $from = (int) static::get(self::USER_TABLE_HIDDEN_FROM);

        return $from > 0
            && $season === Fixture::currentSeason()
            && (int) static::get(self::USER_TABLE_RELEASED_SEASON) !== $season
            && Fixture::where('season', $season)->where('matchday', $from)->where('kickoff_at', '<=', now())->exists();
    }
}
