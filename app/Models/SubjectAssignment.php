<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubjectAssignment extends Model
{
    protected $fillable = [
        'teacher_id',
        'subject_id',
        'grade_level',
        'school_year_id',
    ];

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function schoolYear(): BelongsTo
    {
        return $this->belongsTo(SchoolYear::class);
    }

    public const NON_ACADEMIC_KEYWORDS = [
        'recess',
        'lunch',
        'break',
        'arrival',
        'assembly',
        'flag ceremony',
        'dismissal',
        'homeroom routine',
        'routine',
        'dispersal',
        'cleanup',
        'clean-up',
        'quiet time',
    ];

    public function schedules(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ClassSchedule::class);
    }

    public function classRecords(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ClassRecord::class);
    }

    /**
     * Scope query to strictly academic subjects with an assigned teacher.
     * Excludes non-subjects (arrival, assembly, recess, lunch, routine periods) and unassigned loads.
     */
    public function scopeAcademicOnly($query)
    {
        return $query->whereNotNull('teacher_id')
            ->whereHas('teacher')
            ->whereHas('subject', function ($q) {
                if (\Illuminate\Support\Facades\Schema::hasColumn('subjects', 'is_subject')) {
                    $q->where(function ($sub) {
                        $sub->whereNull('is_subject')
                            ->orWhere('is_subject', true);
                    });
                }
                foreach (self::NON_ACADEMIC_KEYWORDS as $kw) {
                    $q->where('name', 'NOT LIKE', "%{$kw}%")
                      ->where('code', 'NOT LIKE', "%{$kw}%");
                }
            });
    }

    /**
     * Check if this load is an academic subject with an active teacher.
     */
    public function isAcademic(): bool
    {
        if (empty($this->teacher_id)) {
            return false;
        }

        if ($this->subject && isset($this->subject->is_subject) && $this->subject->is_subject === false) {
            return false;
        }

        $name = strtolower($this->subject?->name ?? '');
        $code = strtolower($this->subject?->code ?? '');

        foreach (self::NON_ACADEMIC_KEYWORDS as $kw) {
            if (str_contains($name, $kw) || str_contains($code, $kw)) {
                return false;
            }
        }

        return true;
    }
}
