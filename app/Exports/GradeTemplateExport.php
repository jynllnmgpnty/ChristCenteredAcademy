<?php

namespace App\Exports;

use App\Models\SubjectAssignment;
use App\Models\Student;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Illuminate\Support\Collection;

class GradeTemplateExport implements FromCollection, WithHeadings, WithTitle, ShouldAutoSize
{
    protected $assignment;

    public function __construct(SubjectAssignment $assignment)
    {
        $this->assignment = $assignment;
    }

    /**
     * Get students registered in the assignment's class section.
     */
    public function collection(): Collection
    {
        $gradeLevel = $this->assignment->grade_level ?: optional($this->assignment->subject)->grade_level;
        $studentsQuery = Student::enrolledInTerm($this->assignment->school_year_id, $gradeLevel, ['enrolled', 'pending']);

        $subjectName = optional($this->assignment->subject)->name ?: 'Subject';

        return $studentsQuery->orderBy('last_name')
            ->orderBy('first_name')
            ->get()
            ->map(function ($student) use ($subjectName) {
                return [
                    'student_number' => $student->student_number,
                    'student_name' => "{$student->last_name}, {$student->first_name} " . ($student->middle_name ? substr($student->middle_name, 0, 1) . '.' : ''),
                    'subject' => $subjectName,
                    'term_1' => '',
                    'term_2' => '',
                    'term_3' => '',
                ];
            });
    }

    /**
     * Set standard headers for the importer template.
     */
    public function headings(): array
    {
        return [
            'student_number',
            'student_name',
            'subject',
            'term_1',
            'term_2',
            'term_3',
        ];
    }

    /**
     * Title of the Excel sheet.
     */
    public function title(): string
    {
        $subjectName = optional($this->assignment->subject)->name ?: 'Subject';
        $gradeLevel = $this->assignment->grade_level ?: optional($this->assignment->subject)->grade_level;
        return substr("{$subjectName} - {$gradeLevel}", 0, 31);
    }
}
