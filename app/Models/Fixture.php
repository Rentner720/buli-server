<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Fixture extends Model
{
    protected $fillable = [
        'external_id',
        'season',
        'matchday',
        'home_team_id',
        'home_team',
        'away_team_id',
        'away_team',
        'kickoff_at',
        'status',
        'home_score',
        'away_score',
    ];

    protected function casts(): array
    {
        return [
            'kickoff_at' => 'datetime',
            'home_score' => 'integer',
            'away_score' => 'integer',
            'season' => 'integer',
        ];
    }
    
    public static function currentSeason(): int
    {
        return (int) (static::max('season') ?? now()->subMonths(6)->year);
    }

    public function homeTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'home_team_id');
    }

    public function awayTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'away_team_id');
    }

    public function predictions(): HasMany
    {
        return $this->hasMany(Prediction::class);
    }
}