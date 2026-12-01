<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subject extends Model
{
    protected $fillable = [
        'name',
        'code',
        'grade_level',
        'description',
        'is_subject',
        'is_active',
    ];

    protected $casts = [
        'is_subject' => 'boolean',
    ];

    public function isAcademicSubject(): bool
    {
        if (isset($this->is_subject) && $this->is_subject === false) {
            return false;
        }

        $name = strtolower($this->name ?? '');
        $code = strtolower($this->code ?? '');

        foreach (SubjectAssignment::NON_ACADEMIC_KEYWORDS as $kw) {
            if (str_contains($name, $kw) || str_contains($code, $kw)) {
                return false;
            }
        }

        return true;
    }

    public function scopeAcademicSubjects($query)
    {
        $query->where(function ($sub) {
            $sub->whereNull('is_subject')
                ->orWhere('is_subject', true);
        });

        foreach (SubjectAssignment::NON_ACADEMIC_KEYWORDS as $kw) {
            $query->where('name', 'NOT LIKE', "%{$kw}%")
                  ->where('code', 'NOT LIKE', "%{$kw}%");
        }

        return $query;
    }

    public function scopeRoutineOnly($query)
    {
        return $query->where('is_subject', false);
    }

    public function setIsActiveAttribute($value): void
    {
        // Virtual attribute - subjects table does not have an is_active column
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(SubjectAssignment::class);
    }

    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }

    /**
     * Automatically generate a unique internal subject code from the Subject Title and Grade Level.
     */
    public static function generateUniqueCode(string $name, string $gradeLevel, ?int $ignoreId = null): string
    {
        $cleanName = preg_replace('/[^A-Za-z0-9]/', '', strtoupper($name));
        $prefix = substr($cleanName ?: 'SUBJ', 0, 4);

        $gradeTag = match (strtolower(trim($gradeLevel))) {
            'kindergarten', 'kinder' => 'K',
            'grade 1' => 'G1',
            'grade 2' => 'G2',
            'grade 3' => 'G3',
            'grade 4' => 'G4',
            'grade 5' => 'G5',
            'grade 6' => 'G6',
            default   => strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $gradeLevel), 0, 3)) ?: 'GEN',
        };

        $baseCode = "{$prefix}-{$gradeTag}";
        $candidate = $baseCode;
        $counter = 2;

        while (
            static::where('code', $candidate)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $candidate = "{$baseCode}-{$counter}";
            $counter++;
        }

        return $candidate;
    }
}
