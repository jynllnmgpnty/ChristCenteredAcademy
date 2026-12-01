<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ParentRecord extends Model
{
    use HasFactory;

    protected $table = 'parents';

    protected $fillable = [
        'user_id',
        'first_name',
        'last_name',
        'email',
        'phone',
        'occupation',
        'address',
    ];

    /**
     * Get the sanitized phone number, filtering out Excel column overflow artifacts ('###...').
     */
    public function getPhoneAttribute($value): ?string
    {
        if ($value !== null && str_starts_with(trim((string)$value), '#')) {
            return null;
        }
        return $value;
    }

    /**
     * Set the phone number, converting Excel column overflow artifacts ('###...') to null.
     */
    public function setPhoneAttribute($value): void
    {
        if ($value !== null && str_starts_with(trim((string)$value), '#')) {
            $this->attributes['phone'] = null;
        } else {
            $this->attributes['phone'] = $value !== null ? trim((string)$value) : null;
        }
    }

    /**
     * Get the user account associated with this parent.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the students associated with this parent.
     */
    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'parent_student', 'parent_id', 'student_id')
                    ->withPivot('relationship')
                    ->withTimestamps();
    }
    
    /**
     * Get the parent's full name.
     */
    public function getFullNameAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    /**
     * Get the feedback submitted by this parent.
     */
    public function feedback(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Feedback::class, 'parent_id');
    }

    /**
     * Check if the parent user has logged into the portal.
     */
    public function hasLoggedIn(): bool
    {
        return $this->user ? $this->user->hasLoggedInFirstTime() : false;
    }

    /**
     * Check if the parent has never logged in yet (or still has unverified temporary password).
     */
    public function hasNeverLoggedIn(): bool
    {
        return !$this->user || $this->user->hasNeverLoggedIn();
    }
}
