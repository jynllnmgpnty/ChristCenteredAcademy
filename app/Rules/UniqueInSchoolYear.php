<?php

namespace App\Rules;

use App\Models\Student;
use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;

class UniqueInSchoolYear implements ValidationRule, DataAwareRule
{
    protected array $data = [];
    protected string $column;
    protected static array $seenInFile = [];

    public function __construct(string $column = 'student_number')
    {
        $this->column = $column;
    }

    public static function resetSeen(): void
    {
        self::$seenInFile = [];
    }

    public function setData(array $data): static
    {
        $this->data = $data;
        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        $cleanValue = trim((string) $value);
        if ($cleanValue === '' || in_array(strtoupper($cleanValue), ['N/A', 'NA', 'NONE', '0', '-'], true)) {
            return;
        }

        // Support Maatwebsite array validation where attribute is "2.student_number"
        $rowData = $this->data;
        if (str_contains($attribute, '.')) {
            $parts = explode('.', $attribute);
            $rowIndex = $parts[0];
            if (isset($this->data[$rowIndex]) && is_array($this->data[$rowIndex])) {
                $rowData = $this->data[$rowIndex];
            }
        }

        $syId = $rowData['school_year_id'] ?? ($this->data['school_year_id'] ?? null);
        $label = str_replace('_', ' ', str_contains($attribute, '.') ? explode('.', $attribute, 2)[1] : $attribute);
        $fileKey = "{$this->column}:" . strtolower($cleanValue) . ":" . ($syId ?? 'null');

        // 1. Duplicate inside the same imported file (same person-year).
        if (isset(self::$seenInFile[$fileKey])) {
            $fail("The {$label} '{$cleanValue}' appears multiple times in this file for the same academic year.");
            return;
        }

        // 2. LRN is a permanent-person identifier. It may be re-imported for
        // the same student, but it cannot be reassigned to another learner.
        if ($this->column === 'lrn') {
            $owner = Student::where('lrn', $cleanValue)->first();
            $studentNumber = trim((string) ($rowData['student_number'] ?? ''));

            if ($owner && ($studentNumber === '' || trim((string) $owner->student_number) !== $studentNumber)) {
                $fail("The LRN '{$cleanValue}' already belongs to {$owner->first_name} {$owner->last_name} (Student #{$owner->student_number}).");
                return;
            }
        } elseif ($this->column !== 'student_number') {
            // Fallback for any future non-identity column: keep it unique
            // within the imported file and the database.
            if (Student::where($this->column, $cleanValue)->exists()) {
                $fail("The {$label} '{$cleanValue}' is already registered in the system.");
                return;
            }
        }

        // Student numbers are global identity keys, so an existing profile is
        // an UPDATE, not a conflict. Ownership is enforced by the importer.
        self::$seenInFile[$fileKey] = true;
    }
}

