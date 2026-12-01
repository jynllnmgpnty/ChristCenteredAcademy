<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectAssignment;
use App\Models\User;
use Illuminate\Http\Request;

class GradeLevelController extends Controller
{
    public const GRADE_LEVELS = [
        'Kinder', 'Grade 1', 'Grade 2', 'Grade 3', 'Grade 4', 'Grade 5', 'Grade 6',
    ];

    /**
     * Map grade level variations (e.g. Kinder <=> Kindergarten) to an array of aliases.
     */
    public static function getGradeAliases(string $gradeLevel): array
    {
        $clean = trim($gradeLevel);
        if (in_array(strtolower($clean), ['kinder', 'kindergarten'], true)) {
            return ['Kinder', 'Kindergarten'];
        }
        return [$clean];
    }

    public function index(Request $request)
    {
        $activeSchoolYear = SchoolYear::getActive();
        $schoolYears = SchoolYear::orderByDesc('start_date')->get();

        // Automatically default to active academic year unless user selects another or 'all'
        $selectedSchoolYearId = $request->input('school_year_id');
        if ($selectedSchoolYearId === null && $activeSchoolYear) {
            $selectedSchoolYearId = (string) $activeSchoolYear->id;
        }

        $isAllYears = ($selectedSchoolYearId === 'all');
        $targetSyId = (!$isAllYears && !empty($selectedSchoolYearId)) ? (int) $selectedSchoolYearId : null;
        $selectedSchoolYear = $targetSyId ? $schoolYears->firstWhere('id', $targetSyId) : null;

        // Build stats per grade level
        $gradeLevels = collect(self::GRADE_LEVELS)->map(function ($level) use ($isAllYears, $targetSyId) {
            $aliases = self::getGradeAliases($level);

            // 1. Enrolled & Pending Learners
            if ($isAllYears) {
                $enrolledCount = Student::whereIn('grade_level', $aliases)->where('enrollment_status', 'enrolled')->count();
                $pendingCount  = Student::whereIn('grade_level', $aliases)->where('enrollment_status', 'pending')->count();
            } else {
                $enrolledCount = Enrollment::where('school_year_id', $targetSyId)
                    ->whereIn('grade_level', $aliases)
                    ->where('enrollment_status', 'enrolled')
                    ->count();
                $enrolledCount += Student::where('school_year_id', $targetSyId)
                    ->whereIn('grade_level', $aliases)
                    ->where('enrollment_status', 'enrolled')
                    ->whereDoesntHave('enrollments', fn($eq) => $eq->where('school_year_id', $targetSyId))
                    ->count();

                $pendingCount = Enrollment::where('school_year_id', $targetSyId)
                    ->whereIn('grade_level', $aliases)
                    ->where('enrollment_status', 'pending')
                    ->count();
                $pendingCount += Student::where('school_year_id', $targetSyId)
                    ->whereIn('grade_level', $aliases)
                    ->where('enrollment_status', 'pending')
                    ->whereDoesntHave('enrollments', fn($eq) => $eq->where('school_year_id', $targetSyId))
                    ->count();
            }

            // 2. Curriculum Subjects (Official subjects defined for this grade level in the curriculum catalog)
            $curriculumSubjectCount = Subject::whereIn('grade_level', $aliases)->count();

            // 3. Assigned Teaching Loads (Instructors assigned for the target academic year)
            $assignedLoadsQuery = SubjectAssignment::whereIn('grade_level', $aliases);
            if (!$isAllYears && $targetSyId) {
                $assignedLoadsQuery->where('school_year_id', $targetSyId);
            }
            $assignedLoadsCount = $assignedLoadsQuery->count();

            return [
                'name'           => $level,
                'student_count'  => $enrolledCount,
                'subject_count'  => $curriculumSubjectCount, // Total curriculum subjects (e.g. 9 in Kinder, 8 in G1-G3, etc.)
                'assigned_count' => $assignedLoadsCount,     // Active teaching loads assigned for this year
                'pending_count'  => $pendingCount,
            ];
        });

        if ($isAllYears) {
            $totalEnrolled = Student::where('enrollment_status', 'enrolled')->count();
        } else {
            $totalEnrolled = Enrollment::where('school_year_id', $targetSyId)
                ->where('enrollment_status', 'enrolled')
                ->count();
            $totalEnrolled += Student::where('school_year_id', $targetSyId)
                ->where('enrollment_status', 'enrolled')
                ->whereDoesntHave('enrollments', fn($eq) => $eq->where('school_year_id', $targetSyId))
                ->count();
        }

        $totalCurriculumSubjects = Subject::count();
        $totalAssignedLoads = SubjectAssignment::when(!$isAllYears && $targetSyId, fn($q) => $q->where('school_year_id', $targetSyId))->count();

        return view('admin.grade_levels.index', compact(
            'gradeLevels',
            'totalEnrolled',
            'totalCurriculumSubjects',
            'totalAssignedLoads',
            'schoolYears',
            'selectedSchoolYearId',
            'selectedSchoolYear',
            'activeSchoolYear'
        ));
    }

    public function show(Request $request, string $gradeLevel)
    {
        $gradeLevel = urldecode($gradeLevel);

        if (!in_array($gradeLevel, self::GRADE_LEVELS) && !in_array($gradeLevel, ['Kinder', 'Kindergarten'])) {
            abort(404);
        }

        $aliases = self::getGradeAliases($gradeLevel);
        $activeSchoolYear = SchoolYear::getActive();
        $schoolYears = SchoolYear::orderByDesc('start_date')->get();

        $selectedSchoolYearId = $request->input('school_year_id');
        if ($selectedSchoolYearId === null && $activeSchoolYear) {
            $selectedSchoolYearId = (string) $activeSchoolYear->id;
        }

        $isAllYears = ($selectedSchoolYearId === 'all');
        $targetSyId = (!$isAllYears && !empty($selectedSchoolYearId)) ? (int) $selectedSchoolYearId : null;
        $selectedSchoolYear = $targetSyId ? $schoolYears->firstWhere('id', $targetSyId) : null;

        // 1. Learner Query
        if ($isAllYears) {
            $query = Student::whereIn('grade_level', $aliases);
        } else {
            $query = Student::where(function ($q) use ($aliases, $targetSyId) {
                $q->whereHas('enrollments', fn($eq) => 
                    $eq->whereIn('grade_level', $aliases)
                       ->where('school_year_id', $targetSyId)
                )->orWhere(fn($sq) => 
                    $sq->whereIn('grade_level', $aliases)
                       ->where('school_year_id', $targetSyId)
                       ->whereDoesntHave('enrollments', fn($eq) => $eq->where('school_year_id', $targetSyId))
                );
            });
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $sLower = '%' . strtolower($s) . '%';
            $query->where(fn($q) =>
                $q->whereRaw('LOWER(student_number) LIKE ?', [$sLower])
                  ->orWhereRaw("LOWER(COALESCE(first_name, '') || ' ' || COALESCE(last_name, '')) LIKE ?", [$sLower])
                  ->orWhereRaw("LOWER(COALESCE(last_name, '') || ', ' || COALESCE(first_name, '')) LIKE ?", [$sLower])
                  ->orWhereRaw("LOWER(COALESCE(first_name, '') || ' ' || COALESCE(middle_name, '') || ' ' || COALESCE(last_name, '')) LIKE ?", [$sLower])
                  ->orWhereRaw('LOWER(first_name) LIKE ?', [$sLower])
                  ->orWhereRaw('LOWER(last_name) LIKE ?', [$sLower])
                  ->orWhereRaw('LOWER(lrn) LIKE ?', [$sLower])
            );
        }

        if ($request->filled('status')) {
            $status = $request->status;
            if ($isAllYears) {
                $query->where('enrollment_status', $status);
            } else {
                $query->where(function ($q) use ($status, $targetSyId) {
                    $q->whereHas('enrollments', fn($eq) => 
                        $eq->where('school_year_id', $targetSyId)->where('enrollment_status', $status)
                    )->orWhere(fn($sq) => 
                        $sq->where('school_year_id', $targetSyId)
                           ->where('enrollment_status', $status)
                           ->whereDoesntHave('enrollments', fn($eq) => $eq->where('school_year_id', $targetSyId))
                    );
                });
            }
        }

        $students = $query->orderBy('last_name')->paginate(15)->withQueryString();

        // 2. Curriculum Subjects for this grade level
        $subjects = Subject::whereIn('grade_level', $aliases)->orderBy('name')->get();

        // 3. Subject Assignments (Teaching Loads) for this grade and academic year
        $assignmentsQuery = SubjectAssignment::with(['teacher', 'subject', 'schoolYear'])
            ->whereIn('grade_level', $aliases);
        if (!$isAllYears && $targetSyId) {
            $assignmentsQuery->where('school_year_id', $targetSyId);
        }
        $assignments = $assignmentsQuery->get();

        // 4. Enrolled Learners count for summary card
        if ($isAllYears) {
            $enrolledCount = Student::whereIn('grade_level', $aliases)
                ->where('enrollment_status', 'enrolled')
                ->count();
        } else {
            $enrolledCount = Enrollment::where('school_year_id', $targetSyId)
                ->whereIn('grade_level', $aliases)
                ->where('enrollment_status', 'enrolled')
                ->count();
            $enrolledCount += Student::where('school_year_id', $targetSyId)
                ->whereIn('grade_level', $aliases)
                ->where('enrollment_status', 'enrolled')
                ->whereDoesntHave('enrollments', fn($eq) => $eq->where('school_year_id', $targetSyId))
                ->count();
        }

        return view('admin.grade_levels.show', compact(
            'gradeLevel',
            'students',
            'subjects',
            'assignments',
            'enrolledCount',
            'schoolYears',
            'selectedSchoolYearId',
            'selectedSchoolYear',
            'activeSchoolYear',
            'isAllYears',
            'targetSyId'
        ));
    }
}
