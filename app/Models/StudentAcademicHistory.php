<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentAcademicHistory extends Model
{
    protected $fillable = [
        'student_id',
        'school_year_id',
        'grade_level',
        'section',
        'general_average',
        'promotion_status',
        'promoted_to_grade_level',
        'remarks',
        'action_taken_by',
    ];

    protected $casts = [
        'general_average' => 'decimal:2',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function schoolYear(): BelongsTo
    {
        return $this->belongsTo(SchoolYear::class);
    }
}
