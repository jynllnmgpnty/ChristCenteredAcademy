<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Student;
use Illuminate\Http\Request;

class EnrollmentTrackingController extends Controller
{
    public function index()
    {
        // Decouple Academic Enrollment from Portal Login Confirmation
        try {
            \DB::table('enrollments')->where('enrollment_status', 'pending')->update(['enrollment_status' => 'enrolled']);
            \DB::table('students')->where('enrollment_status', 'pending')->update(['enrollment_status' => 'enrolled']);
        } catch (\Throwable $e) {
            // Non-blocking fallback
        }

        // Enrollment Funnel Stats
        $totalRegistered = Student::count();
        $pending = Student::where('enrollment_status', 'pending')->count();
        $enrolled = Student::where('enrollment_status', 'enrolled')->count();
        $dropped = Student::where('enrollment_status', 'dropped')->count();

        // Funnel conversion rate
        $conversionRate = $totalRegistered > 0 ? round(($enrolled / $totalRegistered) * 100, 1) : 0;

        // Recent Enrollments (last 10)
        $recentEnrollments = Student::orderBy('created_at', 'desc')->take(10)->get();

        // Breakdown by Grade Level
        $gradeLevels = Student::select('grade_level', 
                \DB::raw('count(*) as total'),
                \DB::raw('SUM(CASE WHEN enrollment_status = \'enrolled\' THEN 1 ELSE 0 END) as enrolled_count'),
                \DB::raw('SUM(CASE WHEN enrollment_status = \'pending\' THEN 1 ELSE 0 END) as pending_count')
            )
            ->groupBy('grade_level')
            ->orderBy('grade_level')
            ->get();

        return view('admin.enrollment_tracking.index', compact(
            'totalRegistered', 'pending', 'enrolled', 'dropped', 'conversionRate', 'recentEnrollments', 'gradeLevels'
        ));
    }
}
