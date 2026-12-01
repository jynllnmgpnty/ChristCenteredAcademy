<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SchoolYear extends Model
{
    protected $fillable = [
        'name',
        'start_date',
        'end_date',
        'is_current',
        'is_active',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'is_current' => 'boolean',
    ];

    protected static function booted(): void
    {
        // Enrollment history is the source of truth. Deleting a school year that
        // still has enrollment rows is blocked at the model layer (and in the
        // admin controller) to prevent accidental data loss. If the year has
        // no enrollments, the year row is removed and its enrollments are
        // cascade‑deleted by the database foreign‑key constraints.
        static::deleting(function (SchoolYear $schoolYear) {
            return !$schoolYear->enrollments()->exists();
        });
    }

    public function setIsActiveAttribute($value): void
    {
        $this->attributes['is_current'] = (bool) $value;
    }

    public function getIsActiveAttribute(): bool
    {
        return (bool) ($this->attributes['is_current'] ?? false);
    }

    /**
     * Get the current active school year.
     */
    public static function getActive(): ?self
    {
        return static::where('is_current', true)->first();
    }

    /**
     * Determine if this school year is a past historical academic year.
     */
    public function isPast(): bool
    {
        if ($this->is_current) {
            return false;
        }

        if ($this->end_date && $this->end_date->isPast()) {
            return true;
        }

        $activeYear = self::where('is_current', true)->first();
        if ($activeYear && $this->start_date && $activeYear->start_date && $this->start_date->lt($activeYear->start_date)) {
            return true;
        }

        return false;
    }



    /**
     * Get the enrollments recorded for this school year.
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /**
     * Get the distinct students with enrollments in this school year.
     */
    public function enrolledStudents(): \Illuminate\Database\Eloquent\Relations\HasManyThrough
    {
        return $this->hasManyThrough(Student::class, Enrollment::class, 'school_year_id', 'id', 'id', 'student_id');
    }

    /**
     * Get the students enrolled in this school year.
     */
    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    public function calendarEvents(): HasMany
    {
        return $this->hasMany(CalendarEvent::class);
    }

    public function academicHistories(): HasMany
    {
        return $this->hasMany(StudentAcademicHistory::class);
    }

    public function feeStructures(): HasMany
    {
        return $this->hasMany(FeeStructure::class);
    }

    public function subjectAssignments(): HasMany
    {
        return $this->hasMany(SubjectAssignment::class);
    }

    public function studentFees(): HasMany
    {
        return $this->hasMany(StudentFee::class);
    }

    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }
}
