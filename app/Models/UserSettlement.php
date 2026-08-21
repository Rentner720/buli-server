<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserSettlement extends Model
{
    protected $fillable = [
        'user_id',
        'season',
        'matchdays',
        'special_prediction',
    ];

    protected function casts(): array
    {
        return [
            'season' => 'integer',
            'matchdays' => 'array',
            'special_prediction' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}