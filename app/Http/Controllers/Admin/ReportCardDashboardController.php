<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SchoolYear;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportCardDashboardController extends Controller
{
    public function index(Request $request)
    {
        $gradeLevelFilter = $request->input('grade_level');
        $search = $request->input('search');

        // School Year Resolution (Default to active school year)
        $activeSchoolYear = SchoolYear::getActive();
        $schoolYears = SchoolYear::orderByDesc('start_date')->get();

        $rawSy = $request->input('school_year_id');
        if ($rawSy === 'all') {
            $selectedSchoolYearId = 'all';
        } elseif ($request->filled('school_year_id')) {
            $selectedSchoolYearId = (int) $request->input('school_year_id');
        } else {
            $selectedSchoolYearId = $activeSchoolYear ? $activeSchoolYear->id : null;
        }
        $isAllYears = ($selectedSchoolYearId === 'all');

        // Scoping base students query to active or selected school year
        if ($isAllYears || !$selectedSchoolYearId) {
            $baseStudentsQuery = Student::where('enrollment_status', 'enrolled');
        } else {
            $targetSyId = $selectedSchoolYearId;
            $baseStudentsQuery = Student::where(function ($q) use ($targetSyId) {
                $q->whereHas('enrollments', fn($eq) => $eq->where('school_year_id', $targetSyId)->where('enrollment_status', 'enrolled'))
                  ->orWhere(fn($sq) => $sq->where('school_year_id', $targetSyId)->where('enrollment_status', 'enrolled')->whereDoesntHave('enrollments', fn($eq) => $eq->where('school_year_id', $targetSyId)));
            });
        }

        // Grade levels catalog & cohort-wide readiness calculation
        $gradeLevels = GradeLevelController::GRADE_LEVELS;
        $sectionReadiness = [];
        $totalReadyCount = 0;

        foreach ($gradeLevels as $gl) {
            $aliases = GradeLevelController::getGradeAliases($gl);
            $gradeCohortQ = (clone $baseStudentsQuery)->where(function ($q) use ($aliases, $selectedSchoolYearId, $isAllYears) {
                if (!$isAllYears && $selectedSchoolYearId) {
                    $q->whereHas('enrollments', fn($eq) => $eq->where('school_year_id', $selectedSchoolYearId)->whereIn('grade_level', $aliases))
                      ->orWhere(fn($sq) => $sq->whereIn('grade_level', $aliases)->whereDoesntHave('enrollments', fn($eq) => $eq->where('school_year_id', $selectedSchoolYearId)));
                } else {
                    $q->whereIn('grade_level', $aliases);
                }
            });

            $gradeCohortStudents = (clone $gradeCohortQ)->withCount([
                'grades' => function ($gq) use ($selectedSchoolYearId, $isAllYears) {
                    if (!$isAllYears && $selectedSchoolYearId) {
                        $gq->where('school_year_id', $selectedSchoolYearId);
                    }
                }
            ])->get();

            $totalCohort = $gradeCohortStudents->count();
            $readyCohort = $gradeCohortStudents->filter(fn($st) => $st->grades_count >= 8)->count();
            $totalReadyCount += $readyCohort;

            $sectionReadiness[$gl] = [
                'total'   => $totalCohort,
                'ready'   => $readyCohort,
                'blocked' => max(0, $totalCohort - $readyCohort),
                'pct'     => $totalCohort > 0 ? (int) round(($readyCohort / $totalCohort) * 100) : 0,
            ];
        }

        // Build paginated query
        $studentsQuery = (clone $baseStudentsQuery)->withCount([
            'grades' => function ($gq) use ($selectedSchoolYearId, $isAllYears) {
                if (!$isAllYears && $selectedSchoolYearId) {
                    $gq->where('school_year_id', $selectedSchoolYearId);
                }
            }
        ]);

        if ($gradeLevelFilter) {
            $aliases = GradeLevelController::getGradeAliases($gradeLevelFilter);
            $studentsQuery->where(function ($q) use ($aliases, $selectedSchoolYearId, $isAllYears) {
                if (!$isAllYears && $selectedSchoolYearId) {
                    $q->whereHas('enrollments', fn($eq) => $eq->where('school_year_id', $selectedSchoolYearId)->whereIn('grade_level', $aliases))
                      ->orWhere(fn($sq) => $sq->whereIn('grade_level', $aliases)->whereDoesntHave('enrollments', fn($eq) => $eq->where('school_year_id', $selectedSchoolYearId)));
                } else {
                    $q->whereIn('grade_level', $aliases);
                }
            });
        }

        if ($search) {
            $studentsQuery->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('student_number', 'like', "%{$search}%")
                  ->orWhere('lrn', 'like', "%{$search}%");
            });
        }

        $students = $studentsQuery->orderBy('grade_level')->orderBy('last_name')->paginate(15)->withQueryString();

        // Statistics
        $totalGradesQuery = DB::table('grades');
        if (!$isAllYears && $selectedSchoolYearId) {
            $totalGradesQuery->where('school_year_id', $selectedSchoolYearId);
        }
        $totalGradesEncoded = $totalGradesQuery->count();
        $studentsWithCompleteGrades = $totalReadyCount;

        return view('admin.report_cards.index', compact(
            'students',
            'gradeLevels',
            'gradeLevelFilter',
            'search',
            'totalGradesEncoded',
            'studentsWithCompleteGrades',
            'schoolYears',
            'selectedSchoolYearId',
            'sectionReadiness'
        ));
    }
}
