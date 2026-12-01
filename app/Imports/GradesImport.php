<?php

namespace App\Imports;

use App\Models\Grade;
use App\Models\SubjectAssignment;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Illuminate\Support\Facades\Auth;

class GradesImport implements ToCollection, WithHeadingRow
{
    protected $assignment;
    protected $students;
    public $updatedCount = 0;
    public $skippedCount = 0;

    public function __construct(SubjectAssignment $assignment, Collection $students)
    {
        $this->assignment = $assignment;
        $this->students = $students;
    }

    public function collection(Collection $rows)
    {
        $termColumnAliases = [
            1 => ['term_1', 'term1', 't1', 'q1', 'first_term', '1st_term'],
            2 => ['term_2', 'term2', 't2', 'q2', 'second_term', '2nd_term'],
            3 => ['term_3', 'term3', 't3', 'q3', 'third_term', '3rd_term'],
        ];

        foreach ($rows as $row) {
            // Slugified headers: 'student_number'
            $studentNumber = trim($row['student_number'] ?? '');
            if (!$studentNumber) {
                // Try fallback with raw header case
                $studentNumber = trim($row['student_number'] ?? $row['student_id'] ?? '');
            }
            
            if (!$studentNumber) {
                continue;
            }

            $student = $this->students->get($studentNumber) ?? $this->students->firstWhere('student_number', $studentNumber);
            if (!$student) {
                $this->skippedCount++;
                continue;
            }

            $gradeLevel = $this->assignment->grade_level ?: optional($this->assignment->subject)->grade_level;
            $isKinder = in_array(strtolower(trim((string) $gradeLevel)), ['kinder', 'kindergarten'], true);

            foreach ($termColumnAliases as $term => $aliases) {
                $value = null;
                foreach ($aliases as $colName) {
                    if (isset($row[$colName]) && trim($row[$colName]) !== '') {
                        $value = trim($row[$colName]);
                        break;
                    }
                }

                if ($value === null || $value === '') {
                    continue;
                }

                if ($isKinder) {
                    $upperVal = strtoupper($value);
                    if ($upperVal === 'C' || $upperVal === 'CO' || $value == '3' || $value == '3.00') {
                        $dbVal = 3.00;
                    } elseif ($upperVal === 'D' || $upperVal === 'DV' || $value == '2' || $value == '2.00') {
                        $dbVal = 2.00;
                    } elseif ($upperVal === 'B' || $upperVal === 'BG' || $value == '1' || $value == '1.00') {
                        $dbVal = 1.00;
                    } else {
                        $this->skippedCount++;
                        continue;
                    }
                } else {
                    if (!is_numeric($value) || $value < 60 || $value > 100) {
                        $this->skippedCount++;
                        continue;
                    }
                    $dbVal = (float)$value;
                }

                Grade::updateOrCreate(
                    [
                        'student_id' => $student->id,
                        'subject_id' => $this->assignment->subject_id,
                        'school_year_id' => $this->assignment->school_year_id,
                        'quarter' => $term,
                    ],
                    [
                        'grade_value' => $dbVal,
                        'encoded_by' => Auth::id(),
                        'encoded_at' => now(),
                    ]
                );

                $this->updatedCount++;
            }
        }
    }
}
