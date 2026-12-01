<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Message extends Model
{
    use HasFactory;

    protected $fillable = [
        'sender_id',
        'receiver_id',
        'content',
        'message_text',
        'is_read',
        'is_edited',
        'is_unsent',
        'edited_at',
    ];

    protected $casts = [
        'sender_id'   => 'integer',
        'receiver_id' => 'integer',
        'is_read'     => 'boolean',
        'is_edited'   => 'boolean',
        'is_unsent'   => 'boolean',
        'edited_at'   => 'datetime',
    ];

    /**
     * Backward and forward compatibility: ensure content and message_text stay synchronized.
     */
    public function getContentAttribute(): string
    {
        return $this->attributes['content'] ?? $this->attributes['message_text'] ?? '';
    }

    public function setContentAttribute($value): void
    {
        $this->attributes['content'] = $value;
        $this->attributes['message_text'] = $value;
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'receiver_id');
    }

    /**
     * Users who soft-deleted this message for themselves.
     */
    public function hiddenForUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'message_user_deletions', 'message_id', 'user_id')
            ->withTimestamps();
    }

    /**
     * Deletion pivot records for this message.
     */
    public function userDeletions(): HasMany
    {
        return $this->hasMany(MessageUserDeletion::class, 'message_id');
    }

    /**
     * Reactions associated with this message.
     */
    public function reactions(): HasMany
    {
        return $this->hasMany(MessageReaction::class, 'message_id');
    }

    /**
     * Get grouped reactions with counts and current viewer status.
     */
    public function getReactionsSummary(?int $viewerId = null): array
    {
        $reactions = $this->relationLoaded('reactions')
            ? $this->reactions
            : $this->reactions()->get();

        if ($reactions->isEmpty()) {
            return [];
        }

        $summary = [];
        foreach (MessageReaction::VALID_REACTIONS as $key => $emoji) {
            $matching = $reactions->where('reaction', $key);
            $count = $matching->count();
            if ($count > 0) {
                $hasReacted = $viewerId ? $matching->contains('user_id', $viewerId) : false;
                $summary[] = [
                    'reaction'    => $key,
                    'emoji'       => $emoji,
                    'count'       => $count,
                    'has_reacted' => $hasReacted,
                ];
            }
        }

        return $summary;
    }

    /**
     * Determine if this message is a tombstone for the given user.
     */
    public function isTombstoneForUser(int $userId): bool
    {
        if ($this->is_unsent) {
            return true;
        }

        if ($this->relationLoaded('hiddenForUsers')) {
            return $this->hiddenForUsers->contains('id', $userId);
        }

        return $this->hiddenForUsers()->where('user_id', $userId)->exists();
    }

    /**
     * Get the computed display text for a specific viewing user.
     */
    public function getDisplayTextForUser(int $userId): string
    {
        $isDeletedForMe = $this->relationLoaded('hiddenForUsers')
            ? $this->hiddenForUsers->contains('id', $userId)
            : $this->hiddenForUsers()->where('user_id', $userId)->exists();

        if ($isDeletedForMe) {
            return 'You deleted a message';
        }

        if ($this->is_unsent) {
            if ((int) $this->sender_id === (int) $userId) {
                return 'You deleted a message';
            }
            $senderName = $this->sender?->name ?? 'User';
            return "{$senderName} deleted this message";
        }

        return $this->content ?: ($this->message_text ?? '');
    }

    /**
     * Authorization checks: Determine if message is eligible for editing.
     */
    public function canBeEditedBy(int $userId): bool
    {
        if ((int) $this->sender_id !== (int) $userId || $this->is_unsent) {
            return false;
        }

        // Strict 15-minute window from created_at
        return $this->created_at->diffInMinutes(Carbon::now()) <= 15;
    }

    /**
     * Determine if message can be unsent by user.
     */
    public function canBeUnsentBy(int $userId): bool
    {
        return (int) $this->sender_id === (int) $userId && !$this->is_unsent;
    }
}
