<?php

namespace App\Console\Commands;

use App\Models\Assignment;
use App\Models\ClassRecord;
use App\Models\ClassRecordScore;
use App\Models\ClassSchedule;
use App\Models\Grade;
use App\Models\Subject;
use App\Models\SubjectAssignment;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ConsolidateDuplicateSubjects extends Command
{
    protected $signature = 'cca:consolidate-duplicate-subjects {--dry-run : Preview changes without writing to database}';

    protected $description = 'Consolidate duplicate subjects and multi-day schedule assignments into canonical records.';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $this->info($dryRun ? '=== PREVIEWING SUBJECT CONSOLIDATION (DRY RUN) ===' : '=== CONSOLIDATING DUPLICATE SUBJECTS ===');

        $duplicateGroups = Subject::select(
            DB::raw('LOWER(TRIM(name)) as norm_name'),
            'grade_level',
            DB::raw('COUNT(*) as total_count')
        )
            ->groupBy(DB::raw('LOWER(TRIM(name))'), 'grade_level')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        if ($duplicateGroups->isEmpty()) {
            $this->info('No duplicate subjects found.');
            return self::SUCCESS;
        }

        $this->info("Found {$duplicateGroups->count()} duplicate subject group(s).");

        DB::beginTransaction();

        try {
            $totalSchedulesMoved = 0;
            $totalAssignmentsMoved = 0;
            $totalClassRecordsMoved = 0;
            $totalGradesMoved = 0;
            $totalSubjectAssignmentsDeleted = 0;
            $totalSubjectsDeleted = 0;

            foreach ($duplicateGroups as $group) {
                $normName = $group->norm_name;
                $gradeLevel = $group->grade_level;

                $subjects = Subject::whereRaw('LOWER(TRIM(name)) = ?', [$normName])
                    ->where('grade_level', $gradeLevel)
                    ->orderBy('id')
                    ->get();

                // Determine canonical subject: prefer one without suffix like -2 or -3, or lowest ID
                $canonicalSubject = $subjects->first(function (Subject $s) {
                    return !preg_match('/-\d+$/', $s->code);
                }) ?? $subjects->first();

                $duplicateSubjects = $subjects->reject(fn (Subject $s) => $s->id === $canonicalSubject->id);

                $this->line("Consolidating '{$canonicalSubject->name}' ({$gradeLevel}): Canonical ID {$canonicalSubject->id} ({$canonicalSubject->code}), " . $duplicateSubjects->count() . " duplicate(s)");

                foreach ($duplicateSubjects as $dupSubj) {
                    // 1. Re-parent grades belonging directly to duplicate subject
                    $grades = Grade::where('subject_id', $dupSubj->id)->get();
                    foreach ($grades as $grade) {
                        $existingCanonicalGrade = Grade::where('subject_id', $canonicalSubject->id)
                            ->where('student_id', $grade->student_id)
                            ->where('school_year_id', $grade->school_year_id)
                            ->first();

                        if ($existingCanonicalGrade) {
                            // Merge quarterly grades if canonical is null
                            foreach (['first_quarter', 'second_quarter', 'third_quarter', 'fourth_quarter', 'final_grade'] as $term) {
                                if ($existingCanonicalGrade->$term === null && $grade->$term !== null) {
                                    if (!$dryRun) {
                                        $existingCanonicalGrade->$term = $grade->$term;
                                        $existingCanonicalGrade->save();
                                    }
                                }
                            }
                            if (!$dryRun) {
                                $grade->delete();
                            }
                        } else {
                            if (!$dryRun) {
                                $grade->update(['subject_id' => $canonicalSubject->id]);
                            }
                        }
                        $totalGradesMoved++;
                    }

                    // 2. Re-parent SubjectAssignments
                    $dupSubjectAssignments = SubjectAssignment::where('subject_id', $dupSubj->id)->get();

                    foreach ($dupSubjectAssignments as $dupSa) {
                        // Find or create canonical SubjectAssignment for this school year
                        $canonicalSa = SubjectAssignment::where('subject_id', $canonicalSubject->id)
                            ->where('grade_level', $dupSa->grade_level)
                            ->where('school_year_id', $dupSa->school_year_id)
                            ->first();

                        if (!$canonicalSa) {
                            if (!$dryRun) {
                                $canonicalSa = SubjectAssignment::create([
                                    'subject_id'     => $canonicalSubject->id,
                                    'teacher_id'     => $dupSa->teacher_id,
                                    'grade_level'    => $dupSa->grade_level,
                                    'school_year_id' => $dupSa->school_year_id,
                                ]);
                            } else {
                                $canonicalSa = new SubjectAssignment([
                                    'id'             => 999999,
                                    'subject_id'     => $canonicalSubject->id,
                                    'teacher_id'     => $dupSa->teacher_id,
                                    'grade_level'    => $dupSa->grade_level,
                                    'school_year_id' => $dupSa->school_year_id,
                                ]);
                            }
                        } elseif (!$canonicalSa->teacher_id && $dupSa->teacher_id) {
                            if (!$dryRun) {
                                $canonicalSa->update(['teacher_id' => $dupSa->teacher_id]);
                            }
                        }

                        // Re-parent ClassSchedules
                        $schedules = ClassSchedule::where('subject_assignment_id', $dupSa->id)->get();
                        foreach ($schedules as $sched) {
                            $duplicateSlot = ClassSchedule::where('subject_assignment_id', $canonicalSa->id)
                                ->where('day_of_week', $sched->day_of_week)
                                ->where('start_time', $sched->start_time)
                                ->where('end_time', $sched->end_time)
                                ->where('id', '!=', $sched->id)
                                ->exists();

                            if ($duplicateSlot) {
                                if (!$dryRun) {
                                    $sched->delete();
                                }
                            } else {
                                if (!$dryRun) {
                                    $sched->update(['subject_assignment_id' => $canonicalSa->id]);
                                }
                            }
                            $totalSchedulesMoved++;
                        }

                        // Re-parent Assignments (classwork/tasks)
                        $assignments = Assignment::where('subject_assignment_id', $dupSa->id)->get();
                        foreach ($assignments as $assn) {
                            if (!$dryRun) {
                                $assn->update(['subject_assignment_id' => $canonicalSa->id]);
                            }
                            $totalAssignmentsMoved++;
                        }

                        // Re-parent ClassRecords
                        $classRecords = ClassRecord::where('subject_assignment_id', $dupSa->id)->get();
                        foreach ($classRecords as $record) {
                            $existingCanonicalRecord = ClassRecord::where('subject_assignment_id', $canonicalSa->id)
                                ->where('quarter', $record->quarter)
                                ->first();

                            if ($existingCanonicalRecord) {
                                // Move scores over if duplicate has any scores
                                ClassRecordScore::where('class_record_id', $record->id)
                                    ->update(['class_record_id' => $existingCanonicalRecord->id]);

                                if (!$dryRun) {
                                    $record->delete();
                                }
                            } else {
                                if (!$dryRun) {
                                    $record->update(['subject_assignment_id' => $canonicalSa->id]);
                                }
                            }
                            $totalClassRecordsMoved++;
                        }

                        if (!$dryRun) {
                            $dupSa->delete();
                        }
                        $totalSubjectAssignmentsDeleted++;
                    }

                    if (!$dryRun) {
                        $dupSubj->delete();
                    }
                    $totalSubjectsDeleted++;
                }
            }

            if ($dryRun) {
                DB::rollBack();
                $this->warn('Dry-run completed. No changes written to database.');
            } else {
                DB::commit();
                $this->info('Database transaction committed successfully.');
            }

            $this->table(
                ['Metric', 'Count'],
                [
                    ['Schedules Moved / Consolidated', $totalSchedulesMoved],
                    ['Assignments (Tasks) Re-linked', $totalAssignmentsMoved],
                    ['Class Records Re-linked', $totalClassRecordsMoved],
                    ['Grades Re-linked', $totalGradesMoved],
                    ['Duplicate Subject Assignments Purged', $totalSubjectAssignmentsDeleted],
                    ['Duplicate Subjects Purged', $totalSubjectsDeleted],
                ]
            );

            return self::SUCCESS;
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error('Failed to consolidate duplicate subjects: ' . $e->getMessage());
            Log::error('ConsolidateDuplicateSubjects failed: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return self::FAILURE;
        }
    }
}

