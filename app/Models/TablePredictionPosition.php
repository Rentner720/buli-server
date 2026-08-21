<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TablePredictionPosition extends Model
{
    protected $fillable = [
        'table_prediction_id',
        'team_id',
        'position',
    ];

    protected $casts = [
        'position' => 'integer',
    ];

    public function tablePrediction(): BelongsTo
    {
        return $this->belongsTo(TablePrediction::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }
}