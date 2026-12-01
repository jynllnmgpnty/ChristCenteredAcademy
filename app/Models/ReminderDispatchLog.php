<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReminderDispatchLog extends Model
{
    protected $fillable = [
        'recipient',
        'channel',
        'type',
        'content',
        'status',
        'failure_reason',
        'sent_at',
    ];

    protected $casts = [
        'sent_at' => 'datetime',
    ];
}
