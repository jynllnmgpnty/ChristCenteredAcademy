<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Feedback extends Model
{
    protected $fillable = [
        'parent_id',
        'category',
        'subject',
        'message',
        'rating',
        'status',
        'admin_remarks',
    ];

    /**
     * Automatically censor profanity / offensive language (English & Tagalog/Taglish)
     * whenever a Feedback record is saved, and flush landing page feedback cache.
     */
    protected static function booted(): void
    {
        static::saving(function (Feedback $feedback) {
            if (!empty($feedback->subject)) {
                $feedback->attributes['subject'] = \App\Services\SentimentAnalyzerService::censorProfanity($feedback->subject);
            }
            if (!empty($feedback->message)) {
                $feedback->attributes['message'] = \App\Services\SentimentAnalyzerService::censorProfanity($feedback->message);
            }
        });

        static::saved(function () {
            \Illuminate\Support\Facades\Cache::forget('landing_feedbacks_pool');
        });

        static::deleted(function () {
            \Illuminate\Support\Facades\Cache::forget('landing_feedbacks_pool');
        });
    }

    /**
     * Get computed sentiment analysis dynamically on any Feedback instance.
     */
    public function getSentimentAttribute(): array
    {
        return \App\Services\SentimentAnalyzerService::analyze($this->message ?? '', $this->category ?? 'General');
    }

    /**
     * Ensure subject is always censored when accessed (even for legacy rows).
     */
    public function getSubjectAttribute(?string $value): string
    {
        return \App\Services\SentimentAnalyzerService::censorProfanity($value ?? '');
    }

    /**
     * Ensure message is always censored when accessed (even for legacy rows).
     */
    public function getMessageAttribute(?string $value): string
    {
        return \App\Services\SentimentAnalyzerService::censorProfanity($value ?? '');
    }

    /**
     * Check whether this feedback had profanity / offensive words censored.
     */
    public function getHasCensoredProfanityAttribute(): bool
    {
        return \App\Services\SentimentAnalyzerService::containsProfanity($this->attributes['subject'] ?? '')
            || \App\Services\SentimentAnalyzerService::containsProfanity($this->attributes['message'] ?? '');
    }

    /**
     * Get the parent who submitted this feedback.
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(ParentRecord::class, 'parent_id');
    }

    /**
     * Return masked anonymous parent name (First letter visible, remainder asterisks).
     * Example: 'Maria Dela Cruz' -> 'M**** D**** C****'
     */
    public function getMaskedParentNameAttribute(): string
    {
        $fullName = trim(($this->parent->first_name ?? '') . ' ' . ($this->parent->last_name ?? ''));
        if (empty($fullName) && $this->parent && $this->parent->user) {
            $fullName = trim($this->parent->user->name ?? '');
        }
        if (empty($fullName)) {
            return 'C** P*****';
        }

        $words = preg_split('/\s+/', $fullName, -1, PREG_SPLIT_NO_EMPTY);
        $maskedWords = [];
        foreach ($words as $word) {
            $firstChar = mb_strtoupper(mb_substr($word, 0, 1));
            $length = mb_strlen($word);
            $stars = str_repeat('*', max($length - 1, 3));
            $maskedWords[] = $firstChar . $stars;
        }

        return implode(' ', $maskedWords);
    }

    /**
     * Self-healing synchronization that ensures existing database records
     * have accurate star ratings that match their sentiment analysis.
     * Prevents negative comments from displaying inaccurate 5-star ratings.
     */
    public static function alignRatingsWithSentiment(): void
    {
        try {
            $feedbacks = static::all();
            foreach ($feedbacks as $fb) {
                $analysis = \App\Services\SentimentAnalyzerService::analyze($fb->message, $fb->category ?? 'General');
                
                // If sentiment is negative, rating must be 1 or 2 stars (never 3, 4 or 5)
                if ($analysis['label'] === 'negative') {
                    $expectedRating = ($analysis['score'] <= -1.5 || $analysis['risk'] === 'High Churn Risk' || $fb->has_censored_profanity) ? 1 : 2;
                    if ($fb->rating > $expectedRating) {
                        $fb->rating = $expectedRating;
                        $fb->saveQuietly();
                    }
                } 
                // If sentiment is neutral with constructive critique, align to 3 or 4 stars
                elseif ($analysis['label'] === 'neutral') {
                    $msgLower = strtolower($fb->message);
                    if ($fb->rating == 5 && (str_contains($msgLower, 'slow') || str_contains($msgLower, 'mabagal') || str_contains($msgLower, 'damaged') || str_contains($msgLower, 'but') || str_contains($msgLower, 'pero') || str_contains($msgLower, 'kaso') || str_contains($msgLower, 'issue') || str_contains($msgLower, 'problem') || str_contains($msgLower, 'delay'))) {
                        $fb->rating = 3;
                        $fb->saveQuietly();
                    }
                }
            }
        } catch (\Throwable $e) {
            // Silently catch to avoid breaking requests
        }
    }
}
