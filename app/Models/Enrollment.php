<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Enrollment extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'school_year_id',
        'grade_level',
        'section_id',
        'section',
        'enrollment_status',
        'status_before_archive',
        'payment_scheme',
        'discount_code',
        'date_enrolled',
        'age_upon_enrollment',
        'previous_school',
        'remarks',
        'document_checklist',
    ];

    protected $casts = [
        'date_enrolled'       => 'date',
        'document_checklist'  => 'array',
        'age_upon_enrollment' => 'integer',
    ];

    /**
     * Get the student profile this enrollment belongs to.
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * Get the academic year for this enrollment.
     */
    public function schoolYear(): BelongsTo
    {
        return $this->belongsTo(SchoolYear::class);
    }

    /**
     * Scope to only actively enrolled records.
     */
    public function scopeEnrolled($query)
    {
        return $query->where('enrollment_status', 'enrolled');
    }

    /**
     * Scope to a specific academic year.
     */
    public function scopeForSchoolYear($query, $schoolYearId)
    {
        return $query->where('school_year_id', $schoolYearId);
    }

    /**
     * Archive this enrollment record, preserving its previous status.
     */
    public function archive(): bool
    {
        if ($this->enrollment_status === 'archived') {
            return true;
        }

        $this->status_before_archive = $this->enrollment_status ?: 'enrolled';
        $this->enrollment_status = 'archived';
        return $this->save();
    }

    /**
     * Restore this enrollment record back to its status prior to archival.
     */
    public function unarchive(?string $defaultStatus = 'enrolled'): bool
    {
        $targetStatus = $this->status_before_archive ?: $defaultStatus;
        if (!in_array($targetStatus, ['enrolled', 'pending', 'dropped', 'transferred', 'graduated'], true)) {
            $targetStatus = 'enrolled';
        }

        $this->enrollment_status = $targetStatus;
        $this->status_before_archive = null;
        return $this->save();
    }
}

