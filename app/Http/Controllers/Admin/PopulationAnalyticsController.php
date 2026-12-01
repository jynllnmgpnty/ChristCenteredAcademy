<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\SchoolYear;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PopulationAnalyticsController extends Controller
{
    public function index(Request $request)
    {
        $availableSchoolYears = SchoolYear::orderByDesc('is_current')
            ->orderByDesc('start_date')
            ->get();

        $selectedSchoolYearId = $request->query('school_year_id');
        $selectedSchoolYear = null;
        if ($selectedSchoolYearId) {
            $selectedSchoolYear = $availableSchoolYears->firstWhere('id', (int) $selectedSchoolYearId);
        }
        if (!$selectedSchoolYear) {
            $selectedSchoolYear = $availableSchoolYears->firstWhere('is_current', true) ?: $availableSchoolYears->first();
        }
        $targetSyId = $selectedSchoolYear?->id;

        $hasEnrollmentRecords = $targetSyId ? Enrollment::where('school_year_id', $targetSyId)->exists() : false;

        if ($hasEnrollmentRecords) {
            $totalActive = Enrollment::where('school_year_id', $targetSyId)->where('enrollment_status', 'enrolled')->count();
            $totalDropped = Enrollment::where('school_year_id', $targetSyId)->where('enrollment_status', 'dropped')->count();
            $totalTransferred = Enrollment::where('school_year_id', $targetSyId)->where('enrollment_status', 'transferred')->count();

            $gradeDistribution = Enrollment::where('school_year_id', $targetSyId)
                ->where('enrollment_status', 'enrolled')
                ->select('grade_level', DB::raw('count(*) as total'))
                ->groupBy('grade_level')
                ->orderBy('grade_level')
                ->pluck('total', 'grade_level')
                ->toArray();
        } elseif ($targetSyId) {
            $studentQuery = Student::forSchoolYear((int) $targetSyId);

            $totalActive = (clone $studentQuery)->where('enrollment_status', 'enrolled')->count();
            $totalDropped = (clone $studentQuery)->where('enrollment_status', 'dropped')->count();
            $totalTransferred = (clone $studentQuery)->where('enrollment_status', 'transferred')->count();

            $gradeDistribution = (clone $studentQuery)
                ->where('enrollment_status', 'enrolled')
                ->select('grade_level', DB::raw('count(*) as total'))
                ->groupBy('grade_level')
                ->orderBy('grade_level')
                ->pluck('total', 'grade_level')
                ->toArray();
        } else {
            $totalActive = Student::where('enrollment_status', 'enrolled')->count();
            $totalDropped = Student::where('enrollment_status', 'dropped')->count();
            $totalTransferred = Student::where('enrollment_status', 'transferred')->count();

            $gradeDistribution = Student::select('grade_level', DB::raw('count(*) as total'))
                ->where('enrollment_status', 'enrolled')
                ->groupBy('grade_level')
                ->orderBy('grade_level')
                ->pluck('total', 'grade_level')
                ->toArray();
        }
        
        if (isset($gradeDistribution['Kindergarten'])) {
            $gradeDistribution['Kinder'] = (int) ($gradeDistribution['Kinder'] ?? 0) + (int) $gradeDistribution['Kindergarten'];
            unset($gradeDistribution['Kindergarten']);
        }

        $cohortTotal = $totalActive + $totalDropped + $totalTransferred;
        $retentionRate = $cohortTotal > 0 
            ? round(($totalActive / $cohortTotal) * 100, 1) 
            : 100.0;

        // Historical / Monthly Enrolment (trend based on date_enrolled)
        $driver = DB::connection()->getDriverName();
        $monthFormat = $driver === 'sqlite'
            ? "strftime('%Y-%m', date_enrolled) as month"
            : "TO_CHAR(date_enrolled, 'YYYY-MM') as month";

        $enrollmentTrendQuery = Student::select(
                DB::raw($monthFormat),
                DB::raw('count(*) as total')
            )
            ->whereNotNull('date_enrolled')
            ->where('enrollment_status', 'enrolled');

        if ($targetSyId && !$hasEnrollmentRecords) {
            $enrollmentTrendQuery->where('school_year_id', $targetSyId);
        } elseif ($targetSyId && $hasEnrollmentRecords) {
            $enrollmentTrendQuery->whereHas('enrollments', function ($q) use ($targetSyId) {
                $q->where('school_year_id', $targetSyId)->where('enrollment_status', 'enrolled');
            });
        }

        $enrollmentTrend = $enrollmentTrendQuery->groupBy('month')
            ->orderBy('month', 'desc')
            ->take(6)
            ->pluck('total', 'month')
            ->toArray();
            
        // Reverse for chart (oldest to newest)
        $enrollmentTrend = array_reverse($enrollmentTrend);

        return view('admin.analytics.population', compact(
            'totalActive', 'totalDropped', 'totalTransferred', 'retentionRate', 'gradeDistribution', 'enrollmentTrend', 'availableSchoolYears', 'selectedSchoolYear'
        ));
    }
}
