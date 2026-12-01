<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatbotLog extends Model
{
    protected $fillable = [
        'user_id',
        'user_role',
        'user_message',
        'intent',
        'bot_response',
        'is_resolved',
        'feedback',
        'response_time_ms',
    ];

    protected $casts = [
        'is_resolved' => 'boolean',
        'response_time_ms' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
