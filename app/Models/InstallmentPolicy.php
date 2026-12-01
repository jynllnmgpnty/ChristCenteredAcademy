<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InstallmentPolicy extends Model
{
    protected $fillable = [
        'name',
        'grade_level',
        'school_year_id',
        'payment_scheme',
        'downpayment_amount',
        'number_of_installments',
        'frequency',
        'monthly_tuition_fee',
        'due_day_of_month',
        'breakdown_rules',
        'notes',
        'is_active',
    ];

    protected $casts = [
        'downpayment_amount'     => 'decimal:2',
        'monthly_tuition_fee'    => 'decimal:2',
        'number_of_installments' => 'integer',
        'due_day_of_month'       => 'integer',
        'breakdown_rules'        => 'array',
        'is_active'              => 'boolean',
    ];

    public function schoolYear(): BelongsTo
    {
        return $this->belongsTo(SchoolYear::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeForGrade(Builder $query, ?string $gradeLevel): Builder
    {
        return $query->where(function ($q) use ($gradeLevel) {
            $q->where('grade_level', $gradeLevel)
              ->orWhere('grade_level', 'All')
              ->orWhere('grade_level', 'All Levels');
        });
    }

    /**
     * Find best matching installment policy for student & school year.
     */
    public static function findForStudent(Student $student, ?int $schoolYearId = null): ?self
    {
        $schoolYearId = $schoolYearId ?: ($student->school_year_id ?: SchoolYear::where('is_current', true)->value('id'));

        return static::where('school_year_id', $schoolYearId)
            ->where('is_active', true)
            ->where(function ($q) use ($student) {
                $q->where('grade_level', $student->grade_level)
                  ->orWhere('grade_level', 'All');
            })
            ->orderByRaw("CASE WHEN grade_level = ? THEN 1 ELSE 2 END", [$student->grade_level])
            ->first();
    }
}

