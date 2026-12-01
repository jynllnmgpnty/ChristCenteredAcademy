<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnalyticsModel extends Model
{
    protected $fillable = [
        'model_type',
        'model_version',
        'algorithm',
        'file_path',
        'training_rows',
        'validation_rows',
        'validation_mae',
        'validation_rmse',
        'validation_mape',
        'status',
        'metadata',
        'trained_at',
    ];

    protected $casts = [
        'metadata' => 'array',
        'trained_at' => 'datetime',
        'validation_mae' => 'float',
        'validation_rmse' => 'float',
        'validation_mape' => 'float',
    ];
}
