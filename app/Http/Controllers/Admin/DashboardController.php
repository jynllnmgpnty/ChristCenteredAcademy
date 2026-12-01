<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Services\Analytics\RoomExpansionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(RoomExpansionService $roomExpansionService)
    {
        $activeSchoolYear = \App\Models\SchoolYear::where('is_current', true)->first();
        $enrollmentQuery = $activeSchoolYear
            ? \App\Models\Enrollment::where('school_year_id', $activeSchoolYear->id)
            : null;
        $usesEnrollmentFacts = $enrollmentQuery && (clone $enrollmentQuery)->exists();
        $studentQuery = ($activeSchoolYear && !$usesEnrollmentFacts)
            ? \App\Models\Student::forSchoolYear($activeSchoolYear->id)
            : \App\Models\Student::query();

        $contacts = Contact::latest()->paginate(15);
        $unreadCount = Contact::where('is_read', false)->count();
        $totalCount = Contact::count();
        $totalStudents = $usesEnrollmentFacts
            ? (clone $enrollmentQuery)->distinct('student_id')->count('student_id')
            : (clone $studentQuery)->count();
        $totalTeachers = \App\Models\User::where('role', 'teacher')->count();

        // Descriptive: enrollment status distribution (scoped to active school year)
        if ($usesEnrollmentFacts) {
            $statusStats = (clone $enrollmentQuery)->groupBy('enrollment_status')
                ->selectRaw('enrollment_status, count(*) as total')
                ->pluck('total', 'enrollment_status')
                ->toArray();
        } elseif ($activeSchoolYear) {
            $statusQuery = (clone $studentQuery)->reorder();
            $statusQuery->getQuery()->columns = null;
            $statusStats = $statusQuery
                ->selectRaw('COALESCE(enrollments.enrollment_status, students.enrollment_status) as enrollment_status, count(*) as total')
                ->groupBy(DB::raw('COALESCE(enrollments.enrollment_status, students.enrollment_status)'))
                ->pluck('total', 'enrollment_status')
                ->toArray();
        } else {
            $statusStats = (clone $studentQuery)->groupBy('enrollment_status')
                ->selectRaw('enrollment_status, count(*) as total')
                ->pluck('total', 'enrollment_status')
                ->toArray();
        }

        $descriptiveLabels = array_map(static function ($label) {
            return ucfirst(str_replace('_', ' ', $label));
        }, array_keys($statusStats));
        $descriptiveValues = array_values($statusStats);

        // Predictive: use the same Room Expansion forecast as the dedicated analytics page.
        try {
            $roomAnalytics = $roomExpansionService->getFullAnalytics();
            $predictiveLabels = [
                $roomAnalytics['predictive']['school_years']['year_1'] ?? 'Year 1',
                $roomAnalytics['predictive']['school_years']['year_2'] ?? 'Year 2',
                $roomAnalytics['predictive']['school_years']['year_3'] ?? 'Year 3',
            ];
            $predictiveValues = [
                $roomAnalytics['predictive']['projected_year_1'] ?? 0,
                $roomAnalytics['predictive']['projected_year_2'] ?? 0,
                $roomAnalytics['predictive']['projected_year_3'] ?? 0,
            ];
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Predictive analytics fallback on admin dashboard: ' . $e->getMessage());
            $predictiveLabels = ['Year 1', 'Year 2', 'Year 3'];
            $predictiveValues = [0, 0, 0];
        }

        // Prescriptive: action priority signals
        $outstandingBalance = \App\Models\StudentFee::where('status', '!=', 'paid')->sum('balance');
        $pendingDocs = \App\Models\DocumentRequest::whereIn('status', ['pending', 'processing', 'ready'])->count();
        $inactiveUsers = \App\Models\User::where('is_active', false)->count();

        $prescriptiveLabels = ['Outstanding Balance', 'Pending Documents', 'Inactive Users'];
        $prescriptiveValues = [
            (float) $outstandingBalance,
            (int) $pendingDocs,
            (int) $inactiveUsers,
        ];

        // Chart Data: Enrollment by Grade Level (scoped to active school year)
        if ($usesEnrollmentFacts) {
            $enrollmentStats = (clone $enrollmentQuery)->groupBy('grade_level')
                ->selectRaw('grade_level, count(*) as total')
                ->pluck('total', 'grade_level')
                ->toArray();
        } elseif ($activeSchoolYear) {
            $gradeQuery = (clone $studentQuery)->reorder();
            $gradeQuery->getQuery()->columns = null;
            $enrollmentStats = $gradeQuery
                ->selectRaw('COALESCE(enrollments.grade_level, students.grade_level) as grade_level, count(*) as total')
                ->groupBy(DB::raw('COALESCE(enrollments.grade_level, students.grade_level)'))
                ->pluck('total', 'grade_level')
                ->toArray();
        } else {
            $enrollmentStats = (clone $studentQuery)->groupBy('grade_level')
                ->selectRaw('grade_level, count(*) as total')
                ->pluck('total', 'grade_level')
                ->toArray();
        }

        if (isset($enrollmentStats['Kindergarten'])) {
            $enrollmentStats['Kinder'] = (int) ($enrollmentStats['Kinder'] ?? 0) + (int) $enrollmentStats['Kindergarten'];
            unset($enrollmentStats['Kindergarten']);
        }

        // Chart Data: Document Requests Status
        $documentStats = \App\Models\DocumentRequest::groupBy('status')
            ->selectRaw('status, count(*) as total')
            ->pluck('total', 'status')
            ->toArray();

        // Chart Data: Finance Collection
        $financeStats = \App\Models\Payment::groupBy('payment_method')
            ->selectRaw('payment_method, sum(amount) as total')
            ->pluck('total', 'payment_method')
            ->toArray();

        // Count active high-risk parent feedbacks (negative sentiment in pending)
        $pendingFeedbacks = \App\Models\Feedback::where('status', 'pending')->get();
        $highRiskFeedbackCount = 0;
        foreach ($pendingFeedbacks as $fb) {
            $analysis = \App\Services\SentimentAnalyzerService::analyze($fb->message, $fb->category);
            if ($analysis['label'] === 'negative') {
                $highRiskFeedbackCount++;
            }
        }

        return view('admin.dashboard', compact(
            'contacts', 'unreadCount', 'totalCount', 
            'totalStudents', 'totalTeachers', 
            'enrollmentStats', 'documentStats', 'financeStats',
            'statusStats',
            'descriptiveLabels', 'descriptiveValues',
            'predictiveLabels', 'predictiveValues',
            'prescriptiveLabels', 'prescriptiveValues',
            'highRiskFeedbackCount',
            'activeSchoolYear'
        ));
    }

    public function exportReport()
    {
        $fileName = 'CCA_Analytics_Report_' . date('Y-m-d') . '.csv';

        $totalStudents = \App\Models\Student::count();
        $totalRevenue = \App\Models\Payment::sum('amount');
        $totalDocRequests = \App\Models\DocumentRequest::count();

        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$fileName",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $columns = ['Metric Category', 'Metric Name', 'Value'];

        $sanitizeRow = function (array $row): array {
            return array_map([$this, 'sanitizeForCsv'], $row);
        };

        $callback = function() use($columns, $totalStudents, $totalRevenue, $totalDocRequests, $sanitizeRow) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $sanitizeRow($columns));

            fputcsv($file, $sanitizeRow(['Enrollment', 'Total Active Students', $totalStudents]));
            
            // Enrollment by Grade
            $enrollmentStats = \App\Models\Student::groupBy('grade_level')->selectRaw('grade_level, count(*) as total')->get();
            foreach($enrollmentStats as $stat) {
                fputcsv($file, $sanitizeRow(['Enrollment Breakdown', $stat->grade_level, $stat->total]));
            }

            fputcsv($file, $sanitizeRow(['Finance', 'Total Revenue Collected (PHP)', number_format($totalRevenue, 2, '.', '')]));
            
            // Finance by Method
            $financeStats = \App\Models\Payment::groupBy('payment_method')->selectRaw('payment_method, sum(amount) as total')->get();
            foreach($financeStats as $stat) {
                 fputcsv($file, $sanitizeRow(['Finance Breakdown', ucfirst($stat->payment_method), number_format($stat->total, 2, '.', '')]));
            }

            fputcsv($file, $sanitizeRow(['Operations', 'Total Document Requests', $totalDocRequests]));
            
            // Docs by status
            $docStats = \App\Models\DocumentRequest::groupBy('status')->selectRaw('status, count(*) as total')->get();
            foreach($docStats as $stat) {
                 fputcsv($file, $sanitizeRow(['Operations Breakdown', 'Docs ' . ucfirst($stat->status), $stat->total]));
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function sanitizeForCsv($value): string
    {
        $string = is_null($value) ? '' : (string) $value;
        if ($string !== '' && in_array($string[0], ['=', '+', '-', '@'], true)) {
            return "'" . $string;
        }

        return $string;
    }

    public function markAsRead(Contact $contact)
    {
        $contact->update(['is_read' => true]);
        return back()->with('success', 'Message marked as read.');
    }

    public function destroy(Contact $contact)
    {
        $contact->delete();
        return back()->with('success', 'Message deleted.');
    }
}
