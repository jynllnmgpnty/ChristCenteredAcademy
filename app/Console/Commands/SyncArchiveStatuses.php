<?php

namespace App\Console\Commands;

use App\Models\Enrollment;
use App\Models\SchoolYear;
use App\Models\Student;
use Illuminate\Console\Command;

class SyncArchiveStatuses extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cca:sync-archive-statuses {--dry-run : Preview changes without applying}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Harmonize profile-level (students) and year-level (enrollments) archive statuses and display academic year cohort statistics';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $isDryRun = $this->option('dry-run');
        $activeSy = SchoolYear::where('is_current', true)->first();

        $this->info("=================================================");
        $this->info("  CCA Academic Year & Archive Status Harmonizer" . ($isDryRun ? " [DRY RUN]" : ""));
        $this->info("=================================================");

        if ($activeSy) {
            $this->line("Active Academic Year : {$activeSy->name} (ID: {$activeSy->id})");
            $activeEnrolled = Enrollment::where('school_year_id', $activeSy->id)->where('enrollment_status', 'enrolled')->count();
            $activePending  = Enrollment::where('school_year_id', $activeSy->id)->where('enrollment_status', 'pending')->count();
            $activeArchived = Enrollment::where('school_year_id', $activeSy->id)->where('enrollment_status', 'archived')->count();
            $this->line("Active Cohort Totals : {$activeEnrolled} Enrolled | {$activePending} Pending | {$activeArchived} Archived");
        } else {
            $this->warn("Warning: No academic year is currently flagged as active (is_current = 1).");
        }

        $this->newLine();
        $this->line("Historical Academic Years Overview:");
        $pastYears = SchoolYear::where('is_current', false)->orderByDesc('start_date')->get();
        foreach ($pastYears as $py) {
            $pyEnrolled = Enrollment::where('school_year_id', $py->id)->where('enrollment_status', 'enrolled')->count();
            $pyTotal = Enrollment::where('school_year_id', $py->id)->count();
            $this->line(" - S.Y. {$py->name} (ID: {$py->id}): {$pyTotal} historical records ({$pyEnrolled} enrolled in that year)");
        }

        $this->newLine();
        $this->info("Note: Historical records intentionally retain 'enrolled' status for their respective academic years for official Form 137 / transcript integrity.");
        $this->info("Active operations (Cashier Payments, Reminders, Grading) are strictly isolated to the active academic year ({$activeSy?->name}).");
        $this->newLine();

        $syncedEnrollmentsCount = 0;
        $syncedStudentsCount = 0;

        // 1. If students.enrollment_status = 'archived', harmonize active enrollments
        $archivedStudents = Student::where('enrollment_status', 'archived')->get();
        foreach ($archivedStudents as $student) {
            $activeEnr = $student->enrollments()
                ->when($activeSy, fn($q) => $q->where('school_year_id', $activeSy->id))
                ->where('enrollment_status', '!=', 'archived')
                ->first();

            if ($activeEnr) {
                $this->line(" - Student {$student->id} ({$student->first_name} {$student->last_name}): profile is archived, but active enrollment was '{$activeEnr->enrollment_status}'.");
                if (!$isDryRun) {
                    $activeEnr->update([
                        'status_before_archive' => in_array($activeEnr->enrollment_status, ['enrolled', 'pending', 'dropped', 'transferred', 'graduated']) ? $activeEnr->enrollment_status : 'enrolled',
                        'enrollment_status'     => 'archived',
                    ]);
                }
                $syncedEnrollmentsCount++;
            }
        }

        // 2. If an active enrollment is archived, harmonize student profile
        if ($activeSy) {
            $archivedEnrollments = Enrollment::where('school_year_id', $activeSy->id)
                ->where('enrollment_status', 'archived')
                ->with('student')
                ->get();

            foreach ($archivedEnrollments as $enr) {
                if ($enr->student && $enr->student->enrollment_status !== 'archived') {
                    $this->line(" - Student {$enr->student->id} ({$enr->student->first_name} {$enr->student->last_name}): active enrollment is archived, but profile status was '{$enr->student->enrollment_status}'.");
                    if (!$isDryRun) {
                        $enr->student->update(['enrollment_status' => 'archived']);
                    }
                    $syncedStudentsCount++;
                }
            }
        }

        // 3. Remove accidental pre-admission duplicate historical enrollments (e.g., 2024-2026 Grade 2 students imported into 2023-2024)
        $cleanedAnomaliesCount = 0;
        $allEnrollments = Enrollment::with(['student', 'schoolYear'])->get();
        foreach ($allEnrollments as $enr) {
            $student = $enr->student;
            $sy = $enr->schoolYear;
            if (!$student || !$sy) {
                continue;
            }

            if (preg_match('/^(\d{2})-/', (string) $student->student_number, $m) && preg_match('/^(\d{4})-/', (string) $sy->name, $ym)) {
                $admitYear = 2000 + (int) $m[1];
                $syStartYear = (int) $ym[1];

                // If enrollment is in a school year strictly before the student's admission year AND duplicates their active year grade
                if ($syStartYear < $admitYear && !$sy->is_current) {
                    $hasActiveSameGrade = $student->enrollments()
                        ->where('id', '!=', $enr->id)
                        ->where('grade_level', $enr->grade_level)
                        ->exists();
                    if ($hasActiveSameGrade) {
                        $this->line(" - Removing accidental pre-admission enrollment #{$enr->id} for Student {$student->student_number} in S.Y. {$sy->name} ({$enr->grade_level}).");
                        if (!$isDryRun) {
                            $enr->delete();
                        }
                        $cleanedAnomaliesCount++;
                        continue;
                    }
                }
            }

            // Restore 2023-2024 Nursery enrollments that were overwritten to Grade 2 for learners who were in Kinder in 2024-2025
            if ($sy->name === '2023-2024' && $enr->grade_level === 'Grade 2') {
                $wasKinderIn2024 = $student->enrollments()
                    ->whereHas('schoolYear', fn($q) => $q->where('name', '2024-2025'))
                    ->whereIn('grade_level', ['Kinder', 'Kindergarten'])
                    ->exists();
                if ($wasKinderIn2024) {
                    $this->line(" - Restoring overwritten 2023-2024 enrollment #{$enr->id} for Student {$student->student_number} from 'Grade 2' back to 'Nursery'.");
                    if (!$isDryRun) {
                        $enr->update(['grade_level' => 'Nursery']);
                    }
                    $cleanedAnomaliesCount++;
                }
            }
        }

        // 4. Synchronize cached student pointers (school_year_id, grade_level, enrollment_status, payment_scheme) with active/latest enrollment
        $syncedPointersCount = 0;
        foreach (Student::with('enrollments.schoolYear')->get() as $student) {
            $preferred = $student->preferredEnrollment();
            if ($preferred && ((int) $student->school_year_id !== (int) $preferred->school_year_id || $student->grade_level !== $preferred->grade_level)) {
                $this->line(" - Syncing pointer for Student {$student->student_number}: (SY:{$student->school_year_id}, {$student->grade_level}) -> (SY:{$preferred->school_year_id}, {$preferred->grade_level})");
                if (!$isDryRun) {
                    $student->syncCurrentPointer();
                }
                $syncedPointersCount++;
            }
        }

        // 5. Harmonize and repair parent phone numbers containing Excel artifacts (such as '###...')
        $repairedParentPhonesCount = 0;
        foreach (\App\Models\ParentRecord::with('students')->get() as $parent) {
            $rawPhone = $parent->getRawOriginal('phone');
            if (empty($rawPhone) || str_contains((string) $rawPhone, '#')) {
                $recoveredPhone = null;
                foreach ($parent->students as $child) {
                    $childPhone = trim((string) ($child->guardian_phone ?: ($child->mother_profile['mobile'] ?? null) ?: ($child->father_profile['mobile'] ?? null)));
                    if (!empty($childPhone) && !str_contains($childPhone, '#')) {
                        $recoveredPhone = $childPhone;
                        break;
                    }
                }

                if ($recoveredPhone) {
                    $this->line(" - Repairing phone for Parent {$parent->full_name} (ID: {$parent->id}): '{$rawPhone}' -> '{$recoveredPhone}'");
                    if (!$isDryRun) {
                        $parent->phone = $recoveredPhone;
                        $parent->save();
                    }
                    $repairedParentPhonesCount++;
                } elseif (!empty($rawPhone) && str_contains((string) $rawPhone, '#')) {
                    $this->line(" - Clearing corrupted '#' phone for Parent {$parent->full_name} (ID: {$parent->id})");
                    if (!$isDryRun) {
                        $parent->phone = null;
                        $parent->save();
                    }
                    $repairedParentPhonesCount++;
                }
            }
        }

        $this->newLine();
        $this->info("Harmonization completed:");
        $this->info(" - Alignments applied to active enrollments: {$syncedEnrollmentsCount}");
        $this->info(" - Alignments applied to student profiles:   {$syncedStudentsCount}");
        $this->info(" - Historical enrollment anomalies cleaned:  {$cleanedAnomaliesCount}");
        $this->info(" - Student profile pointers synchronized:    {$syncedPointersCount}");
        $this->info(" - Parent contact phone numbers repaired:     {$repairedParentPhonesCount}");

        return Command::SUCCESS;
    }
}
