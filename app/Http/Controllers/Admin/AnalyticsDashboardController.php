<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\DocumentRequest;
use App\Models\Enrollment;
use App\Models\Feedback;
use App\Models\Payment;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentFee;
use App\Services\Analytics\RoomExpansionService;
use App\Services\SentimentAnalyzerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnalyticsDashboardController extends Controller
{
    protected RoomExpansionService $expansionService;

    public function __construct(RoomExpansionService $expansionService)
    {
        $this->expansionService = $expansionService;
    }

    /**
     * Display the consolidated Analytics Dashboard.
     */
    public function index(Request $request)
    {
        // 0. Resolve Academic Year Context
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

        // 1. Room Expansion Analytics (Descriptive, Predictive, Prescriptive, Model info)
        $defaultGrowth = (float) config('analytics.room_expansion.default_growth_rate', 0.08);
        $defaultCap    = (int) config('analytics.room_expansion.standard_room_capacity', 25);
        $growthRate    = (float) $request->query('growth_rate', $defaultGrowth);
        $capacity      = (int) $request->query('capacity', $defaultCap);

        $analytics = $this->expansionService->getFullAnalytics($growthRate, $capacity, 0, $targetSyId);

        // Date formatting helper for cross-driver support (PostgreSQL & SQLite)
        $driver = DB::connection()->getDriverName();
        $monthFormat = $driver === 'sqlite'
            ? "strftime('%Y-%m', date_enrolled)"
            : "TO_CHAR(date_enrolled, 'YYYY-MM')";
        $currentMonth = date('Y-m');

        // 2. Enrollment Tracking / Funnel (Scoped by Selected Academic Year)
        // Decouple Academic Enrollment from Portal Login Confirmation:
        // All admitted/registered learners in the school census are officially enrolled pupils of CCA.
        // Self-heal any legacy records left in 'pending' status so the census immediately reflects actual enrollment.
        try {
            DB::table('enrollments')->where('enrollment_status', 'pending')->update(['enrollment_status' => 'enrolled']);
            DB::table('students')->where('enrollment_status', 'pending')->update(['enrollment_status' => 'enrolled']);
        } catch (\Throwable $e) {
            // Non-blocking fallback
        }

        $hasEnrollmentRecords = $targetSyId ? Enrollment::where('school_year_id', $targetSyId)->exists() : false;

        if ($hasEnrollmentRecords) {
            $totalRegistered = Enrollment::where('school_year_id', $targetSyId)->count();
            $pending = Enrollment::where('school_year_id', $targetSyId)->where('enrollment_status', 'pending')->count();
            $enrolled = Enrollment::where('school_year_id', $targetSyId)->where('enrollment_status', 'enrolled')->count();
            $dropped = Enrollment::where('school_year_id', $targetSyId)->where('enrollment_status', 'dropped')->count();
            $transferred = Enrollment::where('school_year_id', $targetSyId)->where('enrollment_status', 'transferred')->count();

            $recentEnrollments = Student::whereHas('enrollments', function ($q) use ($targetSyId) {
                $q->where('school_year_id', $targetSyId);
            })->latest('created_at')->take(6)->get();

            $rawIntake = Enrollment::where('school_year_id', $targetSyId)
                ->select(
                    'grade_level',
                    DB::raw('count(*) as total'),
                    DB::raw('SUM(CASE WHEN enrollment_status = \'enrolled\' THEN 1 ELSE 0 END) as enrolled_count'),
                    DB::raw('SUM(CASE WHEN enrollment_status = \'pending\' THEN 1 ELSE 0 END) as pending_count')
                )
                ->groupBy('grade_level')
                ->get()
                ->keyBy('grade_level');

            $rawDistribution = Enrollment::where('school_year_id', $targetSyId)
                ->where('enrollment_status', 'enrolled')
                ->select('grade_level', DB::raw('count(*) as total'))
                ->groupBy('grade_level')
                ->pluck('total', 'grade_level')
                ->toArray();

            $enrollmentVelocity = Enrollment::where('school_year_id', $targetSyId)
                ->where('enrollment_status', 'enrolled')
                ->whereNotNull('date_enrolled')
                ->whereRaw(($driver === 'sqlite' ? "strftime('%Y-%m', date_enrolled)" : "TO_CHAR(date_enrolled, 'YYYY-MM')") . ' = ?', [$currentMonth])
                ->count();
        } elseif ($targetSyId) {
            // Fallback: no enrollment rows yet, so use the profile pointer
            // through the shared year scope.
            $studentQuery = Student::forSchoolYear((int) $targetSyId);

            $totalRegistered = (clone $studentQuery)->count();
            $pending = (clone $studentQuery)->whereRaw("COALESCE(enrollments.enrollment_status, students.enrollment_status) = 'pending'")->count();
            $enrolled = (clone $studentQuery)->whereRaw("COALESCE(enrollments.enrollment_status, students.enrollment_status) = 'enrolled'")->count();
            $dropped = (clone $studentQuery)->whereRaw("COALESCE(enrollments.enrollment_status, students.enrollment_status) = 'dropped'")->count();
            $transferred = (clone $studentQuery)->whereRaw("COALESCE(enrollments.enrollment_status, students.enrollment_status) = 'transferred'")->count();

            $recentEnrollments = (clone $studentQuery)->orderBy('students.created_at', 'desc')->take(6)->get();

            $intakeQuery = (clone $studentQuery)->reorder();
            $intakeQuery->getQuery()->columns = null;
            $rawIntake = $intakeQuery
                ->select(
                    DB::raw('COALESCE(enrollments.grade_level, students.grade_level) as grade_level'),
                    DB::raw('count(*) as total'),
                    DB::raw("SUM(CASE WHEN COALESCE(enrollments.enrollment_status, students.enrollment_status) = 'enrolled' THEN 1 ELSE 0 END) as enrolled_count"),
                    DB::raw("SUM(CASE WHEN COALESCE(enrollments.enrollment_status, students.enrollment_status) = 'pending' THEN 1 ELSE 0 END) as pending_count")
                )
                ->groupBy(DB::raw('COALESCE(enrollments.grade_level, students.grade_level)'))
                ->get()
                ->keyBy('grade_level');

            $distQuery = (clone $studentQuery)->reorder();
            $distQuery->getQuery()->columns = null;
            $rawDistribution = $distQuery
                ->whereRaw("COALESCE(enrollments.enrollment_status, students.enrollment_status) = 'enrolled'")
                ->select(DB::raw('COALESCE(enrollments.grade_level, students.grade_level) as grade_level'), DB::raw('count(*) as total'))
                ->groupBy(DB::raw('COALESCE(enrollments.grade_level, students.grade_level)'))
                ->pluck('total', 'grade_level')
                ->toArray();

            $enrollmentVelocity = (clone $studentQuery)
                ->whereRaw("COALESCE(enrollments.enrollment_status, students.enrollment_status) = 'enrolled'")
                ->whereRaw(($driver === 'sqlite' ? "strftime('%Y-%m', COALESCE(enrollments.date_enrolled, students.date_enrolled, students.created_at))" : "TO_CHAR(COALESCE(enrollments.date_enrolled, students.date_enrolled, students.created_at), 'YYYY-MM')") . ' = ?', [$currentMonth])
                ->count();
        } else {
            $totalRegistered = Student::count();
            $pending = Student::where('enrollment_status', 'pending')->count();
            $enrolled = Student::where('enrollment_status', 'enrolled')->count();
            $dropped = Student::where('enrollment_status', 'dropped')->count();
            $transferred = Student::where('enrollment_status', 'transferred')->count();
            $recentEnrollments = Student::orderBy('created_at', 'desc')->take(6)->get();

            $rawIntake = Student::select(
                    'grade_level',
                    DB::raw('count(*) as total'),
                    DB::raw('SUM(CASE WHEN enrollment_status = \'enrolled\' THEN 1 ELSE 0 END) as enrolled_count'),
                    DB::raw('SUM(CASE WHEN enrollment_status = \'pending\' THEN 1 ELSE 0 END) as pending_count')
                )
                ->groupBy('grade_level')
                ->get()
                ->keyBy('grade_level');

            $rawDistribution = Student::select('grade_level', DB::raw('count(*) as total'))
                ->where('enrollment_status', 'enrolled')
                ->groupBy('grade_level')
                ->pluck('total', 'grade_level')
                ->toArray();

            $enrollmentVelocity = Student::where('enrollment_status', 'enrolled')
                ->whereRaw("{$monthFormat} = ?", [$currentMonth])
                ->count();
        }

        $conversionRate = $totalRegistered > 0 ? round(($enrolled / $totalRegistered) * 100, 1) : 0;

        $gradesList = RoomExpansionService::GRADES;
        $gradeIntake = [];
        foreach ($gradesList as $g) {
            $aliases = GradeLevelController::getGradeAliases($g);
            $totalVal = 0;
            $enrolledVal = 0;
            $pendingVal = 0;
            foreach ($aliases as $alias) {
                $row = $rawIntake->get($alias);
                if ($row) {
                    $totalVal += (int) $row->total;
                    $enrolledVal += (int) $row->enrolled_count;
                    $pendingVal += (int) $row->pending_count;
                }
            }
            $gradeIntake[$g] = [
                'grade' => $g,
                'total' => $totalVal,
                'enrolled_count' => $enrolledVal,
                'pending_count' => $pendingVal,
            ];
        }

        // 2b. Digital Portal Onboarding Statistics (Decoupled from Academic Enrollment)
        $portalActivatedCount = $targetSyId
            ? Student::whereHas('enrollments', fn($q) => $q->where('school_year_id', $targetSyId))
                ->where(fn($q) => $q->whereNotNull('credentials_sent_at')->orWhereNotNull('user_id'))->count()
            : Student::where(fn($q) => $q->whereNotNull('credentials_sent_at')->orWhereNotNull('user_id'))->count();
        $portalPendingCount = max(0, $totalRegistered - $portalActivatedCount);
        $portalAdoptionRate = $totalRegistered > 0 ? round(($portalActivatedCount / $totalRegistered) * 100, 1) : 0;

        // 3. Population & Attrition Demographics
        $totalActive = $enrolled;
        $totalDropped = $dropped;
        $totalTransferred = $transferred;
        $totalCohort = $totalActive + $totalDropped + $totalTransferred;
        $retentionRate = $totalCohort > 0 
            ? round(($totalActive / $totalCohort) * 100, 1) 
            : 100.0;
        $attritionRate = $totalCohort > 0
            ? round((($totalDropped + $totalTransferred) / $totalCohort) * 100, 1)
            : 0.0;

        $gradeDistribution = [];
        foreach ($gradesList as $g) {
            $aliases = GradeLevelController::getGradeAliases($g);
            $distVal = 0;
            foreach ($aliases as $alias) {
                $distVal += (int) ($rawDistribution[$alias] ?? 0);
            }
            $gradeDistribution[$g] = $distVal;
        }

        // 4. Financial Summaries
        $documentRevenue = (float) DocumentRequest::where('is_paid', true)->sum('fee_amount');
        if ($targetSyId) {
            $paymentTotal = (float) Payment::whereHas('studentFee', function ($q) use ($targetSyId) {
                $q->where('school_year_id', $targetSyId);
            })->sum('amount');

            // Fallback for standalone payments if active year
            if ($paymentTotal === 0.0 && (!$selectedSchoolYear || $selectedSchoolYear->is_current)) {
                $paymentTotal = (float) Payment::sum('amount');
            }
            $totalRevenue = $paymentTotal + $documentRevenue;

            $unsettledBaseQuery = StudentFee::where('school_year_id', $targetSyId)
                ->where('status', '!=', 'paid')
                ->where('balance', '>', 0);

            $pendingCollections = (float) (clone $unsettledBaseQuery)->sum('balance');
            $pendingFeeItemsCount = (clone $unsettledBaseQuery)->count();
            $pendingCount = (clone $unsettledBaseQuery)->distinct('student_id')->count('student_id');
            $overdueStudentCount = (clone $unsettledBaseQuery)
                ->whereDate('due_date', '<', now()->toDateString())
                ->distinct('student_id')
                ->count('student_id');
        } else {
            $unsettledBaseQuery = StudentFee::where('status', '!=', 'paid')
                ->where('balance', '>', 0);

            $paymentTotal = (float) Payment::sum('amount');
            $totalRevenue = $paymentTotal + $documentRevenue;
            $pendingCollections = (float) (clone $unsettledBaseQuery)->sum('balance');
            $pendingFeeItemsCount = (clone $unsettledBaseQuery)->count();
            $pendingCount = (clone $unsettledBaseQuery)->distinct('student_id')->count('student_id');
            $overdueStudentCount = (clone $unsettledBaseQuery)
                ->whereDate('due_date', '<', now()->toDateString())
                ->distinct('student_id')
                ->count('student_id');
        }

        $revenueByMethod = Payment::select('payment_method', DB::raw('SUM(amount) as total'))
            ->groupBy('payment_method')
            ->pluck('total', 'payment_method')
            ->toArray();
        if ($documentRevenue > 0) {
            $revenueByMethod['document_fees'] = $documentRevenue;
        }

        $paymentMonthFormat = $driver === 'sqlite'
            ? "strftime('%Y-%m', payment_date)"
            : "TO_CHAR(payment_date, 'YYYY-MM')";

        $dbRevenue = Payment::select(
                DB::raw("{$paymentMonthFormat} as month"),
                DB::raw('SUM(amount) as total')
            )
            ->whereNotNull('payment_date')
            ->groupBy('month')
            ->pluck('total', 'month')
            ->toArray();

        // Build continuous rolling 6-month trend ending this month
        $revenueTrend = [];
        for ($i = 5; $i >= 0; $i--) {
            $mKey = date('Y-m', strtotime("-{$i} months"));
            $mLabel = date('M Y', strtotime("-{$i} months"));
            $mShort = date('M', strtotime("-{$i} months"));
            $revenueTrend[$mKey] = [
                'label' => $mLabel,
                'short' => $mShort,
                'total' => (float) ($dbRevenue[$mKey] ?? 0.0),
            ];
        }

        // 5. Parent Sentiment Analytics
        $feedbacks = Feedback::with('parent.user')->latest()->get();
        $sentimentStats = $analytics['descriptive']['sentiment_snapshot'] ?? [];
        $totalFeedback = (int) ($sentimentStats['total'] ?? ($sentimentStats['total_feedback'] ?? $feedbacks->count()));
        $sentimentStats['total'] = $totalFeedback;
        $sentimentStats['total_feedback'] = $totalFeedback;
        $sentimentStats['positive'] = (int) ($sentimentStats['positive'] ?? 0);
        $sentimentStats['neutral'] = (int) ($sentimentStats['neutral'] ?? 0);
        $sentimentStats['negative'] = (int) ($sentimentStats['negative'] ?? 0);
        $sentimentStats['high_risk'] = (int) ($sentimentStats['high_risk'] ?? 0);
        $sentimentStats['satisfaction_index'] = $sentimentStats['satisfaction_index'] ?? 100;

        $ratingDistribution = array_fill(1, 5, 0);
        $categoryBreakdown = [];
        $pendingFeedbackCount = 0;
        foreach ($feedbacks as $fb) {
            $r = (int) $fb->rating;
            if ($r >= 1 && $r <= 5) {
                $ratingDistribution[$r]++;
            }
            $cat = $fb->category ?: 'General';
            $categoryBreakdown[$cat] = ($categoryBreakdown[$cat] ?? 0) + 1;
            if ($fb->status === 'pending') {
                $pendingFeedbackCount++;
            }
        }

        return view('admin.analytics.index', compact(
            'analytics',
            'growthRate',
            'capacity',
            'totalRegistered',
            'pending',
            'enrolled',
            'dropped',
            'transferred',
            'conversionRate',
            'recentEnrollments',
            'gradeIntake',
            'totalActive',
            'totalDropped',
            'totalTransferred',
            'retentionRate',
            'attritionRate',
            'gradeDistribution',
            'enrollmentVelocity',
            'totalRevenue',
            'revenueByMethod',
            'revenueTrend',
            'pendingCollections',
            'pendingCount',
            'pendingFeeItemsCount',
            'overdueStudentCount',
            'portalActivatedCount',
            'portalPendingCount',
            'portalAdoptionRate',
            'sentimentStats',
            'pendingFeedbackCount',
            'ratingDistribution',
            'categoryBreakdown',
            'availableSchoolYears',
            'selectedSchoolYear'
        ));
    }

    /**
     * Export a CSV summary of current analytics.
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $selectedSchoolYearId = $request->query('school_year_id');
        $selectedSchoolYear = $selectedSchoolYearId ? SchoolYear::find($selectedSchoolYearId) : null;
        if (!$selectedSchoolYear) {
            $selectedSchoolYear = SchoolYear::where('is_current', true)->first();
        }
        $targetSyId = $selectedSchoolYear?->id;

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="cca_analytics_summary_' . ($selectedSchoolYear ? preg_replace('/[^a-zA-Z0-9]/', '_', $selectedSchoolYear->name) . '_' : '') . date('Y-m-d') . '.csv"',
        ];

        $callback = function () use ($targetSyId, $selectedSchoolYear) {
            $file = fopen('php://output', 'w');

            // Header section
            fputcsv($file, ['Christ Centered Academy of Lipa City - Analytics Dashboard Export']);
            fputcsv($file, ['Academic Year', $selectedSchoolYear ? 'S.Y. ' . $selectedSchoolYear->name : 'All']);
            fputcsv($file, ['Generated Date', date('Y-m-d H:i:s')]);
            fputcsv($file, []);

            // Census and Capacity Table
            fputcsv($file, ['Grade Level', 'Rooms Available', 'Active Enrollment', 'Seating Capacity', 'Utilization %', 'Status']);

            $analytics = $this->expansionService->getFullAnalytics(null, null, 0, $targetSyId);
            $grades = $analytics['descriptive']['grade_breakdown'] ?? [];
            foreach ($grades as $gradeName => $g) {
                fputcsv($file, [
                    $gradeName,
                    $g['active_rooms'] ?? 1,
                    $g['current_enrolled'] ?? 0,
                    $g['seating_capacity'] ?? 25,
                    ($g['utilization_pct'] ?? 0) . '%',
                    $g['status_badge'] ?? 'OK',
                ]);
            }

            fputcsv($file, []);
            fputcsv($file, ['Financial Overview']);
            if ($targetSyId) {
                $paymentTotal = (float) Payment::whereHas('studentFee', function ($q) use ($targetSyId) {
                    $q->where('school_year_id', $targetSyId);
                })->sum('amount');
                if ($paymentTotal === 0.0 && (!$selectedSchoolYear || $selectedSchoolYear->is_current)) {
                    $paymentTotal = (float) Payment::sum('amount');
                }
                $documentRevenue = (float) DocumentRequest::where('is_paid', true)->sum('fee_amount');
                $totalRevenue = $paymentTotal + $documentRevenue;
                $pendingCollections = (float) StudentFee::where('school_year_id', $targetSyId)->where('status', '!=', 'paid')->sum('balance');
            } else {
                $totalRevenue = (float) Payment::sum('amount') + (float) DocumentRequest::where('is_paid', true)->sum('fee_amount');
                $pendingCollections = (float) StudentFee::where('status', '!=', 'paid')->sum('balance');
            }

            fputcsv($file, ['Gross Revenue Collected', 'PHP ' . number_format($totalRevenue, 2)]);
            fputcsv($file, ['Pending Receivables', 'PHP ' . number_format($pendingCollections, 2)]);

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Generate or return cached Hybrid Gemini AI prescriptive strategy brief (JSON).
     */
    public function generateAiBrief(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'school_year_id' => 'nullable|integer|exists:school_years,id',
            'growth_rate'    => 'nullable|numeric|min:-0.25|max:0.50',
            'capacity'       => 'nullable|integer|min:15|max:60',
            'force_refresh'  => 'nullable|boolean',
        ]);

        $targetSyId = $validated['school_year_id'] ?? null;
        if (!$targetSyId) {
            $targetSyId = SchoolYear::where('is_current', true)->value('id')
                ?: SchoolYear::orderByDesc('start_date')->value('id');
        }

        $growthRate = array_key_exists('growth_rate', $validated) && $validated['growth_rate'] !== null
            ? (float) $validated['growth_rate']
            : null;
        $capacity = array_key_exists('capacity', $validated) && $validated['capacity'] !== null
            ? (int) $validated['capacity']
            : null;
        $forceRefresh = (bool) ($validated['force_refresh'] ?? false);

        $prescriptive = $this->expansionService->generateGeminiPrescriptiveBrief(
            $targetSyId ? (int) $targetSyId : null,
            $growthRate,
            $capacity,
            $forceRefresh
        );

        $mapped = self::mapPrescriptiveCardsForDashboard($prescriptive);

        return response()->json([
            'success'          => true,
            'ai_brief'         => $prescriptive['ai_brief'] ?? null,
            'high_surge'       => $mapped['high_surge'],
            'low_enrollment'   => $mapped['low_enrollment'],
            'default_scenario' => $mapped['default_scenario'],
        ]);
    }

    /**
     * Map backend prescriptive cards once into UI-safe card structures with resolved CTA URLs.
     */
    public static function mapPrescriptiveCardsForDashboard(array $prescriptions): array
    {
        $mapCard = function (array $p, bool $isSurge): array {
            $severity = $p['severity'] ?? (
                ($p['priority'] ?? '') === 'URGENT_RETENTION' || str_contains((string) ($p['priority'] ?? ''), 'CRITICAL') || ($p['priority'] ?? '') === 'HIGH'
                    ? 'high'
                    : (in_array(($p['priority'] ?? ''), ['MONITOR', 'HIGH_WARNING', 'STRATEGIC_GROWTH'], true) ? 'medium' : 'normal')
            );
            $priorityClass = match ($severity) {
                'high'   => 'high-priority',
                'medium' => 'medium-priority',
                default  => 'normal-priority',
            };
            $chipClass = match ($severity) {
                'high'   => 'danger',
                'medium' => in_array(($p['type'] ?? ''), ['ADMISSIONS_OUTREACH', 'POLICY'], true) ? 'info' : 'warning',
                default  => 'optimal',
            };

            $priorityText = $p['priority_label'] ?? ucwords(strtolower(str_replace('_', ' ', (string) ($p['priority'] ?? 'Action'))));
            $categoryText = $p['category_label'] ?? ucwords(strtolower(str_replace('_', ' ', (string) ($p['type'] ?? ($isSurge ? 'Facility' : 'Growth')))));

            $ctas = [];
            foreach (($p['cta_actions'] ?? []) as $cta) {
                if (!empty($cta['route']) && Route::has($cta['route'])) {
                    $ctas[] = [
                        'label' => $cta['label'] ?? 'Open Module',
                        'url'   => route($cta['route'], $cta['params'] ?? []),
                    ];
                }
            }

            return [
                'tag'            => $priorityText . ' · ' . $categoryText,
                'chip_class'     => $chipClass,
                'scope'          => $p['grade'] ?? 'School-Wide',
                'title'          => $p['title'] ?? 'Strategic Action',
                'body'           => $p['description'] ?? '',
                'evidence'       => $p['evidence_badges'] ?? [],
                'steps'          => $p['action_items'] ?? [],
                'ctas'           => $ctas,
                'ai_enhanced'    => (bool) ($p['ai_enhanced'] ?? false),
                'priority_class' => $priorityClass,
                'foot'           => $isSurge
                    ? ['Estimated CapEx', ($p['capex_estimate'] ?? 0) > 0 ? '₱' . number_format((float) $p['capex_estimate'], 2) : 'Operational Budget']
                    : ['Expected Impact', $p['expected_impact'] ?? 'Operational Optimization'],
            ];
        };

        $highSurge = array_map(fn ($p) => $mapCard($p, true), $prescriptions['high_surge'] ?? []);
        $lowEnroll = array_map(fn ($p) => $mapCard($p, false), $prescriptions['low_enrollment'] ?? []);

        return [
            'high_surge'       => $highSurge,
            'low_enrollment'   => $lowEnroll,
            'default_scenario' => $prescriptions['default_scenario'] ?? (count($highSurge) > 0 ? 'surge' : (count($lowEnroll) > 0 ? 'low' : 'surge')),
        ];
    }
}
