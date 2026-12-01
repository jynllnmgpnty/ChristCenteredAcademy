<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Assignment extends Model
{
    protected $fillable = [
        'subject_assignment_id',
        'class_id',
        'quarter',
        'type', // 'assignment', 'activity', 'announcement'
        'topic',
        'title',
        'instructions',
        'description',
        'attachment_file',
        'attachment_name',
        'due_date',
        'points',
        'max_points',
        'created_by',
    ];

    protected $casts = [
        'due_date' => 'datetime',
        'quarter' => 'integer',
        'points' => 'integer',
        'max_points' => 'integer',
    ];

    /**
     * Get the subject assignment (teaching load) associated with this assignment.
     */
    public function subjectAssignment(): BelongsTo
    {
        return $this->belongsTo(SubjectAssignment::class, 'subject_assignment_id');
    }

    /**
     * Get the submissions for this assignment.
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(AssignmentSubmission::class);
    }

    /**
     * Check if the assignment is past due.
     */
    public function isPastDue(): bool
    {
        return $this->due_date ? now()->greaterThan($this->due_date) : false;
    }

    /**
     * Get user-friendly type label.
     */
    public function getTypeLabelAttribute(): string
    {
        return match($this->type) {
            'activity' => 'Activity',
            'announcement' => 'Announcement / Material',
            default => 'Assignment',
        };
    }

    /**
     * Get effective instructions/details.
     */
    public function getDetailsAttribute(): ?string
    {
        return $this->instructions ?: $this->description;
    }
}
