<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeacherSubstitution extends Model
{
    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'class_schedule_id',
        'subject_assignment_id',
        'original_teacher_id',
        'substitute_teacher_id',
        'substitute_date',
        'day_of_week',
        'start_time',
        'end_time',
        'status',
        'reason',
        'remarks',
        'lesson_endorsement',
        'created_by',
    ];

    protected $casts = [
        'substitute_date' => 'date',
    ];

    public function classSchedule(): BelongsTo
    {
        return $this->belongsTo(ClassSchedule::class);
    }

    public function subjectAssignment(): BelongsTo
    {
        return $this->belongsTo(SubjectAssignment::class);
    }

    public function originalTeacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'original_teacher_id');
    }

    public function substituteTeacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'substitute_teacher_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeScheduled(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_SCHEDULED);
    }

    public function scopeForDate(Builder $query, string $date): Builder
    {
        return $query->whereDate('substitute_date', $date);
    }

    public function scopeToday(Builder $query): Builder
    {
        return $query->whereDate('substitute_date', now()->toDateString());
    }

    public function scopeForSubstitute(Builder $query, int $teacherId): Builder
    {
        return $query->where('substitute_teacher_id', $teacherId);
    }

    public function scopeForOriginalTeacher(Builder $query, int $teacherId): Builder
    {
        return $query->where('original_teacher_id', $teacherId);
    }

    public function getFormattedTimeAttribute(): string
    {
        if (!$this->start_time || !$this->end_time) {
            return 'TBA';
        }

        $start = Carbon::parse($this->start_time)->format('g:i A');
        $end = Carbon::parse($this->end_time)->format('g:i A');

        return "{$start} – {$end}";
    }
}

