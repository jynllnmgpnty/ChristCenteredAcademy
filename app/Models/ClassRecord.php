<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClassRecord extends Model
{
    protected $fillable = [
        'subject_assignment_id',
        'quarter',
        'preset',
        'transmute',
        'components',
        'scores',
    ];

    protected $casts = [
        'quarter' => 'integer',
        'components' => 'array',
        'scores' => 'array',
    ];

    /**
     * Get the subject assignment that this class record belongs to.
     */
    public function subjectAssignment(): BelongsTo
    {
        return $this->belongsTo(SubjectAssignment::class);
    }
}

