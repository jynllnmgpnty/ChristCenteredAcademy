<?php

namespace App\Console\Commands;

use App\Models\FeeStructure;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Services\Billing\FeeAssessmentService;
use Illuminate\Console\Command;

class AssessCurrentSchoolYearFees extends Command
{
    protected $signature = 'billing:assess-current-school-year
        {--school-year= : School year ID to assess}
        {--grade= : Limit assessment to one grade level}
        {--dry-run : Report eligible records without creating fees}';

    protected $description = 'Assess configured fees for enrolled students in the active school year';

    public function handle(FeeAssessmentService $assessmentService): int
    {
        $schoolYearId = $this->option('school-year')
            ?: SchoolYear::where('is_current', true)->value('id');

        if (!$schoolYearId) {
            $this->error('No current school year is configured.');

            return self::FAILURE;
        }

        if (!FeeStructure::where('school_year_id', $schoolYearId)->exists()) {
            $this->error("No fee structures exist for school year {$schoolYearId}.");

            return self::FAILURE;
        }

        $students = Student::query()
            ->where('enrollment_status', 'enrolled')
            ->when($this->option('grade'), fn ($query, $grade) => $query->where('grade_level', $grade))
            ->get();

        if ($this->option('dry-run')) {
            $existing = \App\Models\StudentFee::where('school_year_id', $schoolYearId)
                ->whereIn('student_id', $students->pluck('id'))
                ->count();

            $this->info("Dry run: {$students->count()} enrolled students found; {$existing} existing fee records would be preserved.");

            return self::SUCCESS;
        }

        $studentsAssessed = 0;
        $feesCreated = 0;

        foreach ($students as $student) {
            $result = $assessmentService->assessStudent($student, (int) $schoolYearId);
            $created = (int) ($result['created'] ?? 0);

            if ($created > 0) {
                $studentsAssessed++;
                $feesCreated += $created;
            }
        }

        $this->info("Assessment complete: {$feesCreated} fee records created for {$studentsAssessed} students.");

        return self::SUCCESS;
    }
}
