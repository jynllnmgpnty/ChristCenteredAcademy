<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConversationSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'partner_id',
        'is_archived',
        'archived_at',
        'cleared_at',
    ];

    protected $casts = [
        'user_id'     => 'integer',
        'partner_id'  => 'integer',
        'is_archived' => 'boolean',
        'archived_at' => 'datetime',
        'cleared_at'  => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'partner_id');
    }
}

