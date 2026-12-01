<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReminderSetting extends Model
{
    protected $fillable = ['key', 'settings'];

    protected $casts = [
        'settings' => 'array',
    ];
}
