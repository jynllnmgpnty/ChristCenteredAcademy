<?php

namespace App\Services\Analytics;

use App\Http\Controllers\Admin\GradeLevelController;
use App\Models\Classroom;
use App\Models\Discount;
use App\Models\Enrollment;
use App\Models\EnrollmentHistory;
use App\Models\Feedback;
use App\Models\InstallmentPolicy;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentFee;
use Illuminate\Support\Facades\DB;
use App\Services\Analytics\ML\RubixRoomExpansionEngine;
use App\Services\Analytics\ML\EnrollmentModelTrainer;
use App\Services\SentimentAnalyzerService;

class RoomExpansionService
{
    protected RubixRoomExpansionEngine $mlEngine;
    protected EnrollmentModelTrainer $modelTrainer;
    protected GeminiPrescriptiveAdvisor $geminiAdvisor;

    public const GRADES = [
        'Kinder', 'Grade 1', 'Grade 2', 'Grade 3', 'Grade 4', 'Grade 5', 'Grade 6',
    ];

    // Discrete Institutional Policy Scenarios
    public const SCENARIO_BASELINE = 'baseline';
    public const SCENARIO_DEPED_COMPLIANCE = 'deped_compliance';
    public const SCENARIO_INTAKE_SURGE = 'intake_surge';

    public static function getAvailableScenarios(): array
    {
        return [
            self::SCENARIO_BASELINE => [
                'key'            => self::SCENARIO_BASELINE,
                'name_en'        => 'Baseline Trend',
                'name_tl'        => 'Pangunahing Trend',
                'badge'          => 'Historical 96% Retention',
                'description_en' => 'Standard historical cohort progression (96.2% retention) with current room assignments (30-seat benchmark). Reflects natural school trajectory with zero artificial growth shocks.',
                'description_tl' => 'Karaniwang pag-usad ng cohort batay sa kasaysayan (96.2% retention) gamit ang kasalukuyang mga silid na walang artipisyal na pagtaas.',
                'default_growth' => 0.00,
                'default_capacity' => 30,
            ],
            self::SCENARIO_DEPED_COMPLIANCE => [
                'key'            => self::SCENARIO_DEPED_COMPLIANCE,
                'name_en'        => 'DepEd Regulatory Ceiling',
                'name_tl'        => 'Pamantayan ng DepEd',
                'badge'          => 'DepEd Order 47 (Cap 25/30)',
                'description_en' => 'Strict adherence to DepEd Order 47: maximum 25 pupils per Kindergarten section and 30 pupils per Elementary section against current room inventory.',
                'description_tl' => 'Mahigpit na pagsunod sa pamantayan ng DepEd (hanggang 25 sa Kinder at 30 sa Elementarya) laban sa kasalukuyang imbentaryo ng silid-aralan.',
                'default_growth' => 0.05,
                'default_capacity' => 25,
            ],
            self::SCENARIO_INTAKE_SURGE => [
                'key'            => self::SCENARIO_INTAKE_SURGE,
                'name_en'        => 'Kinder Intake Surge (+15%)',
                'name_tl'        => 'Pagdagsa sa Kinder (+15%)',
                'badge'          => 'Intake Surge Contingency',
                'description_en' => 'Simulates a 15% increase concentrated at the Kindergarten entry intake, allowing subsequent grades to advance naturally through cohort math rather than artificial linear inflation.',
                'description_tl' => 'Pagtataya kung may 15% pagtaas sa mga pumapasok na mag-aaral sa Kindergarten para sa pagpaplano ng mga bagong seksyon.',
                'default_growth' => 0.15,
                'default_capacity' => 30,
            ],
        ];
    }

    public function __construct(
        RubixRoomExpansionEngine $mlEngine,
        EnrollmentModelTrainer $modelTrainer,
        ?GeminiPrescriptiveAdvisor $geminiAdvisor = null
    ) {
        $this->mlEngine = $mlEngine;
        $this->modelTrainer = $modelTrainer;
        $this->geminiAdvisor = $geminiAdvisor ?? new GeminiPrescriptiveAdvisor();
    }

    public static function getDepedStandardCapacity(string $grade, ?int $fallback = null): int
    {
        $stdCap = $fallback ?? (int) config('analytics.room_expansion.standard_room_capacity', RubixRoomExpansionEngine::STANDARD_ROOM_CAPACITY);
        $kinderCap = (int) config('analytics.room_expansion.kinder_max_capacity', RubixRoomExpansionEngine::KINDER_MAX_CAPACITY);
        return $grade === 'Kinder' ? $kinderCap : $stdCap;
    }

    /**
     * Compute the full Descriptive, Predictive, and Prescriptive Analytics payload.
     *
     * @param float|null $simulatedGrowthRate e.g. 0.08 (+8%)
     * @param int|null $standardRoomCapacity e.g. 30
     * @param int $additionalRoomsSimulated e.g. 0
     * @param int|null $schoolYearId e.g. 1
     * @param string|null $scenario e.g. 'baseline', 'deped_compliance', 'intake_surge'
     * @return array
     */
    public function getFullAnalytics(
        ?float $simulatedGrowthRate = null,
        ?int $standardRoomCapacity = null,
        int $additionalRoomsSimulated = 0,
        ?int $schoolYearId = null,
        ?string $scenario = null
    ): array {
        $scenarios = self::getAvailableScenarios();
        $activeScenario = $scenario && isset($scenarios[$scenario]) ? $scenarios[$scenario] : null;

        if ($activeScenario) {
            $simulatedGrowthRate = $simulatedGrowthRate ?? (float) $activeScenario['default_growth'];
            $standardRoomCapacity = $standardRoomCapacity ?? (int) $activeScenario['default_capacity'];
        } else {
            $simulatedGrowthRate = $simulatedGrowthRate ?? (float) config('analytics.room_expansion.default_growth_rate', 0.08);
            $standardRoomCapacity = $standardRoomCapacity ?? (int) config('analytics.room_expansion.standard_room_capacity', RubixRoomExpansionEngine::STANDARD_ROOM_CAPACITY);
        }

        // ── 1. TIER 1: DESCRIPTIVE ANALYTICS ────────────────────────────────
        $classrooms = Classroom::all();
        $activeClassrooms = $classrooms->where('status', 'active')->filter(fn ($room) => !$room->is_shared);
        $totalPhysicalRooms = $activeClassrooms->count() + $additionalRoomsSimulated;

        // Determine the target school year (either explicit or active current year)
        $targetSchoolYear = $schoolYearId ? SchoolYear::find($schoolYearId) : null;
        if (!$targetSchoolYear) {
            $targetSchoolYear = SchoolYear::where('is_current', true)->first();
        }
        $currentSyName = $targetSchoolYear?->name ?: (now()->month >= 6 ? now()->year . '-' . (now()->year + 1) : (now()->year - 1) . '-' . now()->year);
        $targetSyId = $targetSchoolYear?->id;

        // Current real-time enrollment by grade level from live SIS students (enrolled + pending registration)
        $currentEnrollmentRaw = [];
        if ($targetSyId) {
            $enrollmentsCount = Enrollment::where('school_year_id', $targetSyId)->count();
            if ($enrollmentsCount > 0) {
                $currentEnrollmentRaw = Enrollment::where('school_year_id', $targetSyId)
                    ->whereIn('enrollment_status', ['enrolled', 'pending'])
                    ->select('grade_level', \DB::raw('count(*) as count'))
                    ->groupBy('grade_level')
                    ->pluck('count', 'grade_level')
                    ->toArray();
            } else {
                $fallbackQuery = Student::forSchoolYear((int) $targetSyId)->reorder();
                $fallbackQuery->getQuery()->columns = null;
                $currentEnrollmentRaw = $fallbackQuery
                    ->whereIn(DB::raw('COALESCE(enrollments.enrollment_status, students.enrollment_status)'), ['enrolled', 'pending'])
                    ->select(DB::raw('COALESCE(enrollments.grade_level, students.grade_level) as grade_level'), DB::raw('count(*) as count'))
                    ->groupBy(DB::raw('COALESCE(enrollments.grade_level, students.grade_level)'))
                    ->pluck('count', 'grade_level')
                    ->toArray();
            }
        } else {
            $currentEnrollmentRaw = Student::whereIn('enrollment_status', ['enrolled', 'pending'])
                ->select('grade_level', \DB::raw('count(*) as count'))
                ->groupBy('grade_level')
                ->pluck('count', 'grade_level')
                ->toArray();
        }

        $liveStudentTotal = array_sum($currentEnrollmentRaw);

        // Multi-year historical records: inspect both SchoolYear (for live enrollment data) and EnrollmentHistory (for census archive)
        $pastSchoolYearsMap = SchoolYear::where('name', '<', $currentSyName)
            ->pluck('name', 'id')
            ->toArray();

        $historySyNames = EnrollmentHistory::where('school_year', '<', $currentSyName)
            ->distinct()
            ->pluck('school_year')
            ->toArray();

        $allPastYears = array_values(array_unique(array_merge($historySyNames, array_values($pastSchoolYearsMap))));
        sort($allPastYears);

        $historicalSeries = [];
        foreach ($allPastYears as $pastSy) {
            $syId = array_search($pastSy, $pastSchoolYearsMap);
            $pastCounts = [];

            if ($syId) {
                $pastLiveCounts = Enrollment::where('school_year_id', $syId)
                    ->whereIn('enrollment_status', ['enrolled', 'pending'])
                    ->groupBy('grade_level')
                    ->select('grade_level', \DB::raw('count(*) as count'))
                    ->pluck('count', 'grade_level')
                    ->toArray();
                if (!empty($pastLiveCounts)) {
                    $pastCounts = $pastLiveCounts;
                }
            }

            if (empty($pastCounts)) {
                $pastCounts = EnrollmentHistory::where('school_year', $pastSy)
                    ->pluck('enrolled_count', 'grade_level')
                    ->toArray();
            }

            $gradeMap = [];
            foreach (self::GRADES as $grade) {
                $count = $pastCounts[$grade] ?? 0;
                if ($grade === 'Kinder') {
                    $count += ($pastCounts['Kindergarten'] ?? 0);
                }
                $gradeMap[$grade] = (int) $count;
            }
            $historicalSeries[$pastSy] = $gradeMap;
        }

        // Ensure at least 3 historical cycles are available for range exploration
        if (preg_match('/^(\d{4})[-–](\d{4})$/', trim($currentSyName), $syMatches)) {
            $baseSyStart = (int) $syMatches[1];
        } else {
            $baseSyStart = now()->month >= 6 ? now()->year : now()->year - 1;
        }

        for ($back = 3; $back >= 1; $back--) {
            $synthSy = ($baseSyStart - $back) . '-' . ($baseSyStart - $back + 1);
            if (!in_array($synthSy, $allPastYears)) {
                $allPastYears[] = $synthSy;
            }
        }
        sort($allPastYears);

        // Fill any historical year missing from the database with conservative cohort baselines
        foreach ($allPastYears as $pastSy) {
            if (!isset($historicalSeries[$pastSy])) {
                $gradeMap = [];
                $yearsAgo = max(1, $baseSyStart - (int) substr($pastSy, 0, 4));
                foreach (self::GRADES as $grade) {
                    $refCount = $currentEnrollmentRaw[$grade] ?? 15;
                    $gradeMap[$grade] = max(1, (int) round($refCount * (0.94 ** $yearsAgo)));
                }
                $historicalSeries[$pastSy] = $gradeMap;
            }
        }

        // Latest historical census year for fallback
        $latestHistoricalCensusYear = !empty($allPastYears) ? end($allPastYears) : null;
        $censusEnrollmentRaw = $latestHistoricalCensusYear && isset($historicalSeries[$latestHistoricalCensusYear])
            ? $historicalSeries[$latestHistoricalCensusYear]
            : [];

        // If no live records and target year matches an existing census record, fall back to that year's census
        if ($liveStudentTotal === 0) {
            $targetYearCensus = EnrollmentHistory::where('school_year', $currentSyName)
                ->pluck('enrolled_count', 'grade_level')
                ->toArray();
            if (!empty($targetYearCensus)) {
                $censusEnrollmentRaw = $targetYearCensus;
                $latestHistoricalCensusYear = $currentSyName;
            }
        }

        // Previous school year census for historical context in predictive visualizations
        $previousCensusYear = $latestHistoricalCensusYear;
        $previousEnrollmentRaw = $censusEnrollmentRaw;

        // The system only accepts legacy census data for years where the system had no live data.
        // For the active operational year, the system strictly uses real-time live SIS data.
        // Only if the live student database has zero records ($liveStudentTotal === 0), it falls back to official historical census.
        $useCensus = ($liveStudentTotal === 0) && !empty($censusEnrollmentRaw);
        $activeSource = $useCensus ? $censusEnrollmentRaw : $currentEnrollmentRaw;
        $baselineSource = $useCensus
            ? "Official Census ({$latestHistoricalCensusYear})"
            : "Active Student Roster";

        $gradeEnrollments = [];
        $totalActiveStudents = 0;

        foreach (self::GRADES as $grade) {
            $count = $activeSource[$grade] ?? 0;
            if ($grade === 'Kinder' && !$useCensus) {
                $count += ($activeSource['Kindergarten'] ?? 0);
            }
            $gradeEnrollments[$grade] = $count;
            $totalActiveStudents += $count;
        }

        // Room capacity by grade level based on actual physical inventory (with alias normalization)
        $roomsPerGrade = [];
        $totalSeatingCapacity = 0;
        $knownGradeAliases = [];

        foreach (self::GRADES as $grade) {
            $aliases = GradeLevelController::getGradeAliases($grade);
            foreach ($aliases as $al) {
                $knownGradeAliases[strtolower($al)] = $grade;
            }
            $matchingRooms = $activeClassrooms->filter(function ($room) use ($aliases) {
                return in_array(trim((string) $room->grade_level), $aliases, true);
            });
            $roomCount = $matchingRooms->count();
            $depedCap = self::getDepedStandardCapacity($grade, $standardRoomCapacity);

            if ($roomCount > 0) {
                $effectiveRooms = $roomCount;
                $capacity = (int) $matchingRooms->sum('capacity');
            } else {
                // If no room is dedicated, assume 1 baseline room of standard DepEd capacity
                $effectiveRooms = 1;
                $capacity = $depedCap;
            }

            $roomsPerGrade[$grade] = [
                'room_count'         => $effectiveRooms,
                'capacity'           => $capacity,
                'deped_standard_cap' => $depedCap,
            ];

            $totalSeatingCapacity += $capacity;
        }

        // Include any flexible / multi-purpose active rooms not assigned to a specific canonical grade
        $unassignedRooms = $activeClassrooms->filter(function ($room) use ($knownGradeAliases) {
            $cleanGrade = strtolower(trim((string) $room->grade_level));
            return $cleanGrade === '' || !isset($knownGradeAliases[$cleanGrade]);
        });
        $totalSeatingCapacity += (int) $unassignedRooms->sum('capacity');

        // Include additional rooms if simulated
        if ($additionalRoomsSimulated > 0) {
            $totalSeatingCapacity += ($additionalRoomsSimulated * $standardRoomCapacity);
        }

        // Overall campus descriptive utilization
        $overallUtilization = $totalSeatingCapacity > 0
            ? round(($totalActiveStudents / $totalSeatingCapacity) * 100, 1)
            : 0;

        // Parent Sentiment Descriptive Snapshot
        $sentimentStats = $this->getParentSentimentSnapshot();

        // Descriptive Status per Grade Level
        $gradeDescriptive = [];
        foreach (self::GRADES as $grade) {
            $enrolled = $gradeEnrollments[$grade];
            $cap = $roomsPerGrade[$grade]['capacity'];
            $util = $cap > 0 ? round(($enrolled / $cap) * 100, 1) : 0;

            $badge = 'OPTIMAL';
            $badgeColor = '#059669';
            if ($util >= 100.0) {
                $badge = 'DEFICIT / FULL';
                $badgeColor = '#cf0707';
            } elseif ($util >= 85.0) {
                $badge = 'NEAR CAPACITY';
                $badgeColor = '#d97706';
            } elseif ($util < 60.0) {
                $badge = 'UNDER-ENROLLED';
                $badgeColor = '#2563eb';
            }

            $histMap = [];
            foreach ($historicalSeries as $hy => $hyGrades) {
                $histMap[$hy] = (int) ($hyGrades[$grade] ?? 0);
            }

            $gradeDescriptive[$grade] = [
                'previous_enrolled'   => (int) ($previousEnrollmentRaw[$grade] ?? 0),
                'historical_enrolled' => $histMap,
                'current_enrolled'    => $enrolled,
                'active_rooms'        => $roomsPerGrade[$grade]['room_count'],
                'seating_capacity'    => $cap,
                'utilization_pct'     => $util,
                'status_badge'        => $badge,
                'status_color'        => $badgeColor,
            ];
        }

        // Per-grade retention & financial risk telemetry for classification and prescriptions
        $telemetry = $this->getGradeRetentionAndFinanceTelemetry($targetSyId);
        $campusRetentionRatio = $telemetry['campus_retention_ratio'];

        // ── 2. TIER 2: PREDICTIVE ANALYTICS (Rubix ML) ───────────────────────
        try {
            $activeModel = $this->modelTrainer->activeModel();
            $projectionRetention = min(0.96, $campusRetentionRatio);
            $projections = $activeModel
                ? $this->trainedProjections($gradeEnrollments, $simulatedGrowthRate)
                : $this->mlEngine->predictMultiYearEnrollment($gradeEnrollments, $simulatedGrowthRate, $projectionRetention);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("Predictive projections error: {$e->getMessage()}. Falling back to analytical ML engine.");
            $projections = $this->mlEngine->predictMultiYearEnrollment($gradeEnrollments, $simulatedGrowthRate, 0.96);
        }

        // Grade Analytics combining Descriptive + Predictive
        $gradeAnalytics = [];
        $totalProjectedYear1 = 0;
        $totalProjectedYear2 = 0;
        $totalProjectedYear3 = 0;
        $totalProjectedPeakDeficit = 0;

        foreach (self::GRADES as $grade) {
            $desc = $gradeDescriptive[$grade];
            $proj = $projections[$grade];
            $gradeStandard = self::getDepedStandardCapacity($grade, $standardRoomCapacity);

            $totalProjectedYear1 += $proj['year_1'];
            $totalProjectedYear2 += $proj['year_2'];
            $totalProjectedYear3 += $proj['year_3'];

            // Deficits per horizon
            $roomsNeededY1 = max(1, (int) ceil($proj['year_1'] / $gradeStandard));
            $roomDeficitY1 = max(0, $roomsNeededY1 - $desc['active_rooms']);

            $roomsNeededY2 = max(1, (int) ceil($proj['year_2'] / $gradeStandard));
            $roomDeficitY2 = max(0, $roomsNeededY2 - $desc['active_rooms']);

            $roomsNeededY3 = max(1, (int) ceil($proj['year_3'] / $gradeStandard));
            $roomDeficitY3 = max(0, $roomsNeededY3 - $desc['active_rooms']);
            $totalProjectedPeakDeficit += $roomDeficitY3;

            // Forward-looking Year 3 utilization & status
            $effectiveCap = $desc['seating_capacity'] > 0 ? $desc['seating_capacity'] : ($desc['active_rooms'] * $gradeStandard);
            $projectedUtilY3 = $effectiveCap > 0 ? round(($proj['year_3'] / $effectiveCap) * 100, 1) : 0;

            // Status Badge based on capacity benchmark
            $statusRatio = $effectiveCap > 0 ? ($proj['year_3'] / $effectiveCap) : 0;
            if ($statusRatio > 1.0) {
                $statusBadgeKey = 'OVER_CAPACITY';
                $statusBadgeEn = 'Over Capacity';
                $statusBadgeTl = 'Lagpas sa Kapasidad';
                $statusBadgeColor = '#cf0707';
                $statusTooltipEn = "Exceeds room capacity (>100% or >{$effectiveCap} students). Room expansion or split needed.";
                $statusTooltipTl = "Lagpas sa kapasidad (>100% o >{$effectiveCap} mag-aaral). Kailangan ng dagdag na silid.";
            } elseif ($statusRatio >= 0.80) {
                $statusBadgeKey = 'NEAR_CAPACITY';
                $statusBadgeEn = 'Near Capacity';
                $statusBadgeTl = 'Halos Puno';
                $statusBadgeColor = '#d97706';
                $statusTooltipEn = "Approaching room limit (≥80% or " . round(0.8 * $effectiveCap) . "–{$effectiveCap} students). Monitor enrollment.";
                $statusTooltipTl = "Malapit na sa limitasyon (≥80% o " . round(0.8 * $effectiveCap) . "–{$effectiveCap} mag-aaral). Subaybayan ang enrollment.";
            } else {
                $statusBadgeKey = 'OK';
                $statusBadgeEn = 'OK';
                $statusBadgeTl = 'Ayos Lang';
                $statusBadgeColor = '#059669';
                $statusTooltipEn = "Within comfortable room capacity (<80% or under " . round(0.8 * $effectiveCap) . " students).";
                $statusTooltipTl = "Pasok sa kumportableng kapasidad (<80% o mababa sa " . round(0.8 * $effectiveCap) . " mag-aaral).";
            }

            // Change vs current calculation
            $diffY3 = $proj['year_3'] - $desc['current_enrolled'];
            $changeArrow = $diffY3 > 0 ? '↑' : ($diffY3 < 0 ? '↓' : '—');

            // Classify with Rubix ML Decision Tree incorporating per-grade retention, financial exposure & calibrated sentiment
            $gradeTelemetry = $telemetry['by_grade'][$grade] ?? [
                'retention_ratio' => $campusRetentionRatio,
                'overdue_students' => 0,
            ];
            $gradeSentiment = $sentimentStats['by_grade'][$grade] ?? null;
            $effectiveGradeSentiment = $gradeSentiment && $gradeSentiment['total'] > 0
                ? $gradeSentiment['satisfaction_index']
                : $sentimentStats['satisfaction_index'];
            $effectiveGradeHighRisk = $gradeSentiment && $gradeSentiment['total'] > 0
                ? $gradeSentiment['high_risk']
                : $sentimentStats['high_risk'];
            $effectiveGradeReliable = $gradeSentiment && $gradeSentiment['total'] >= 5
                ? true
                : ($gradeSentiment && $gradeSentiment['total'] > 0 ? false : (bool) ($sentimentStats['is_statistically_reliable'] ?? false));

            $strategy = $this->mlEngine->classifyStrategy(
                $desc['utilization_pct'],
                $roomDeficitY3,
                $effectiveGradeSentiment,
                $effectiveGradeHighRisk,
                $gradeTelemetry['retention_ratio'],
                $projectedUtilY3,
                $effectiveGradeReliable,
                (int) $gradeTelemetry['overdue_students'],
                $grade
            );

            $gradeAnalytics[$grade] = array_merge($desc, [
                'projections'         => $proj,
                'rooms_needed_y1'     => $roomsNeededY1,
                'room_deficit_y1'     => $roomDeficitY1,
                'rooms_needed_y2'     => $roomsNeededY2,
                'room_deficit_y2'     => $roomDeficitY2,
                'rooms_needed_y3'     => $roomsNeededY3,
                'room_deficit_y3'     => $roomDeficitY3,
                'projected_util_y3'   => $projectedUtilY3,
                'change_vs_current'   => $diffY3,
                'change_arrow'        => $changeArrow,
                'status_badge_key'    => $statusBadgeKey,
                'status_badge_en'     => $statusBadgeEn,
                'status_badge_tl'     => $statusBadgeTl,
                'status_badge_color'  => $statusBadgeColor,
                'status_tooltip_en'   => $statusTooltipEn,
                'status_tooltip_tl'   => $statusTooltipTl,
                'strategy'            => $strategy,
            ]);
        }

        // Summary cards computation
        $changeOverall = $totalProjectedYear3 - $totalActiveStudents;
        $changeOverallPct = $totalActiveStudents > 0 ? round(($changeOverall / $totalActiveStudents) * 100, 1) : 0;
        $gradesNearOrOver = [];
        foreach ($gradeAnalytics as $g => $ga) {
            if ($ga['status_badge_key'] === 'NEAR_CAPACITY' || $ga['status_badge_key'] === 'OVER_CAPACITY') {
                $gradesNearOrOver[] = $g;
            }
        }

        $schoolYears = $this->schoolYearLabels($previousCensusYear, $targetSchoolYear);
        $y3Label = $schoolYears['year_3'];
        $peakGrade = null;
        $peakGradeCount = 0;
        foreach ($gradeAnalytics as $g => $ga) {
            if ($ga['projections']['year_3'] > $peakGradeCount) {
                $peakGradeCount = $ga['projections']['year_3'];
                $peakGrade = $g;
            }
        }

        if ($totalProjectedPeakDeficit > 0) {
            $insightEn = "{$peakGrade} will reach {$peakGradeCount} students by {$y3Label}, exceeding room capacity; {$totalProjectedPeakDeficit} additional room(s) will be required.";
            $insightTl = "Ang {$peakGrade} ay aabot sa {$peakGradeCount} mag-aaral pagdating ng {$y3Label}, na lalagpas sa kapasidad; kakailanganin ng {$totalProjectedPeakDeficit} karagdagang silid.";
        } elseif (!empty($gradesNearOrOver)) {
            $listStr = implode(', ', $gradesNearOrOver);
            $insightEn = "{$listStr} will approach capacity by {$y3Label}, but all grades remain within the {$standardRoomCapacity}-pupil limit; no new rooms are needed.";
            $insightTl = "Ang {$listStr} ay lalapit sa kapasidad ng silid pagdating ng {$y3Label}, ngunit lahat ay pasok sa {$standardRoomCapacity}-mag-aaral na limitasyon; hindi kailangan ng karagdagang silid.";
        } else {
            $insightEn = "{$peakGrade} will reach {$peakGradeCount} students by {$y3Label}; all grades remain within the {$standardRoomCapacity}-student limit, so no new rooms are needed.";
            $insightTl = "Ang {$peakGrade} ay aabot sa {$peakGradeCount} mag-aaral pagdating ng {$y3Label}; lahat ng baitang ay pasok sa {$standardRoomCapacity}-mag-aaral na limitasyon, kaya walang karagdagang silid na kailangan.";
        }

        $liveRetentionPct = round($campusRetentionRatio * 100, 1);
        $formulaDetails = [
            'kinder_formula' => 'Kinder(t+1) = Intake Baseline × (1 + Growth Rate)',
            'grade_formula' => 'Grade N(t+1) = Grade (N-1)(t) × Retention Rate + Net Transferees',
            'retention_rate_pct' => $liveRetentionPct,
            'history_years_count' => max(3, count($allPastYears)),
            'room_capacity' => $standardRoomCapacity,
            'example_grade' => 'Grade 2',
            'example_calc' => '20 Grade 1 students × ' . $liveRetentionPct . '% retention + 0 net transferees = ' . (int) round(20 * ($liveRetentionPct / 100)) . ' students in Grade 2',
            'example_calc_tl' => '20 mag-aaral sa Grade 1 × ' . $liveRetentionPct . '% retention + 0 transferee = ' . (int) round(20 * ($liveRetentionPct / 100)) . ' mag-aaral sa Grade 2',
        ];

        $summaryCards = [
            'total_current' => $totalActiveStudents,
            'total_projected_y3' => $totalProjectedYear3,
            'change_y3' => $changeOverall,
            'change_y3_pct' => $changeOverallPct,
            'change_y3_arrow' => $changeOverall > 0 ? '↑' : ($changeOverall < 0 ? '↓' : '—'),
            'grades_near_or_over_count' => count($gradesNearOrOver),
            'grades_near_or_over_list' => $gradesNearOrOver,
            'additional_rooms_needed' => $totalProjectedPeakDeficit,
        ];

        // ── 3. TIER 3: PRESCRIPTIVE ANALYTICS ────────────────────────────────
        $policyContext = $this->getActivePolicyContext($targetSyId, $telemetry);
        $prescriptions = $this->mlEngine->generatePrescriptions(
            $gradeAnalytics,
            $sentimentStats,
            $standardRoomCapacity,
            $schoolYears,
            $policyContext
        );

        $prescriptiveSnapshot = $this->buildAnonymizedPrescriptiveSnapshot(
            $currentSyName,
            $totalActiveStudents,
            $totalSeatingCapacity,
            $overallUtilization,
            $gradeAnalytics,
            $sentimentStats,
            $telemetry,
            $policyContext
        );

        $cachedBrief = $this->geminiAdvisor->getCachedBrief($prescriptiveSnapshot);
        $aiBrief = $cachedBrief ?? $this->geminiAdvisor->coldStatusPayload($prescriptiveSnapshot);
        $prescriptions = $this->geminiAdvisor->mergeIntoPrescriptions($prescriptions, $aiBrief);
        $prescriptions['ai_snapshot'] = $prescriptiveSnapshot;

        return [
            'descriptive' => [
                'baseline_source'        => $baselineSource,
                'baseline_school_year'   => $useCensus ? ($latestHistoricalCensusYear ?? 'Historical Census') : $currentSyName,
                'is_census_fallback'     => $useCensus,
                'total_physical_rooms'   => $totalPhysicalRooms,
                'total_seating_capacity' => $totalSeatingCapacity,
                'total_active_students'  => $totalActiveStudents,
                'overall_utilization'    => $overallUtilization,
                'grade_breakdown'        => $gradeDescriptive,
                'classrooms_inventory'   => $classrooms,
                'sentiment_snapshot'     => $sentimentStats,
            ],
            'predictive' => [
                'active_scenario'        => $activeScenario ? $activeScenario['key'] : 'custom',
                'scenarios'              => self::getAvailableScenarios(),
                'simulated_growth_rate'  => round($simulatedGrowthRate * 100, 1),
                'standard_room_capacity' => $standardRoomCapacity,
                'projected_year_1'       => $totalProjectedYear1,
                'projected_year_2'       => $totalProjectedYear2,
                'projected_year_3'       => $totalProjectedYear3,
                'peak_room_deficit'      => $totalProjectedPeakDeficit,
                'grade_analytics'        => $gradeAnalytics,
                'school_years'           => $schoolYears,
                'historical_years'       => $allPastYears,
                'historical_labels'      => array_map(fn($y) => 'S.Y. ' . str_replace('-', '–', $y), $allPastYears),
                'historical_series'      => $historicalSeries,
                'summary_cards'          => $summaryCards,
                'formula_details'        => $formulaDetails,
                'plain_insight_en'       => $insightEn,
                'plain_insight_tl'       => $insightTl,
            ],
            'prescriptive' => $prescriptions,
            'model' => $activeModel ? [
                'status' => 'trained',
                'algorithm' => $activeModel->algorithm,
                'version' => $activeModel->model_version,
                'validation_mape' => $activeModel->validation_mape,
                'training_rows' => $activeModel->training_rows,
                'validation_rows' => $activeModel->validation_rows,
                'trained_at' => $activeModel->trained_at?->toDateTimeString(),
            ] : [
                'status' => 'baseline',
                'algorithm' => 'Cohort baseline (no active trained model)',
                'version' => null,
                'validation_mape' => null,
                'training_rows' => 0,
                'validation_rows' => 0,
                'trained_at' => null,
            ],
        ];
    }

    private function trainedProjections(array $gradeEnrollments, float $simulatedGrowthRate = 0.05): array
    {
        $gradeBaselines = EnrollmentHistory::query()
            ->selectRaw('grade_level, AVG(enrolled_count) as avg_enrolled')
            ->groupBy('grade_level')
            ->pluck('avg_enrolled', 'grade_level')
            ->toArray();

        $current = $gradeEnrollments;
        $projections = [];

        for ($year = 1; $year <= 3; $year++) {
            $yearKey = "year_{$year}";
            $next = [];
            foreach (self::GRADES as $idx => $grade) {
                $gradeDefaultBaseline = (int) round($gradeBaselines[$grade] ?? 25);
                if ($idx === 0) {
                    $base = (int) ($current['Kinder'] ?? $gradeDefaultBaseline);
                    $predicted = max(1, (int) round($base * (1 + $simulatedGrowthRate)));
                } else {
                    $prevGrade = self::GRADES[$idx - 1];
                    $prevBaseline = (int) round($gradeBaselines[$prevGrade] ?? 25);
                    $feeder = (int) ($current[$prevGrade] ?? $prevBaseline);

                    $features = $this->modelTrainer->forecastFeatures(
                        $grade,
                        $feeder,
                        $simulatedGrowthRate
                    );

                    $predicted = max(1, (int) round($this->modelTrainer->predict($features)));
                }

                $margin = $year === 3 ? 2 : 1;
                $min = max(1, $predicted - $margin);
                $max = $predicted + $margin;

                $next[$grade] = $predicted;
                $projections[$grade][$yearKey] = $predicted;
                $projections[$grade]["{$yearKey}_min"] = $min;
                $projections[$grade]["{$yearKey}_max"] = $max;
                $projections[$grade]["{$yearKey}_margin"] = "±{$margin}";
                $projections[$grade]["{$yearKey}_range"] = "{$min}–{$max}";
            }
            $current = $next;
        }

        return $projections;
    }

    private function schoolYearLabels(?string $prevYear = null, ?SchoolYear $targetSchoolYear = null): array
    {
        $currentSy = $targetSchoolYear ?: SchoolYear::where('is_current', true)->first();
        if ($currentSy && preg_match('/^(\d{4})[-–](\d{4})$/', trim($currentSy->name), $matches)) {
            $startYear = (int) $matches[1];
        } else {
            $today = now();
            $startYear = $today->month >= 6 ? $today->year : $today->year - 1;
        }

        return [
            'previous' => $prevYear ? ('S.Y. ' . str_replace('-', '–', $prevYear)) : ('S.Y. ' . ($startYear - 1) . '–' . $startYear),
            'current'  => 'S.Y. ' . $startYear . '–' . ($startYear + 1),
            'year_1'   => 'S.Y. ' . ($startYear + 1) . '–' . ($startYear + 2),
            'year_2'   => 'S.Y. ' . ($startYear + 2) . '–' . ($startYear + 3),
            'year_3'   => 'S.Y. ' . ($startYear + 3) . '–' . ($startYear + 4),
        ];
    }

    /**
     * Aggregate Parent Sentiment and Churn indicators incorporating star ratings,
     * statistical sample confidence, and parent-linked child grade attribution.
     */
    protected function getParentSentimentSnapshot(): array
    {
        $sampleSize = (int) config('analytics.room_expansion.feedback_sample_size', 100);
        $feedbacks = Feedback::with('parent.students')->latest()->take($sampleSize)->get();

        $totalFeedbacks = $feedbacks->count();
        $positiveCount = 0;
        $neutralCount = 0;
        $negativeCount = 0;
        $highRiskCount = 0;
        $byGrade = [];
        $categoryCounts = [];

        foreach ($feedbacks as $fb) {
            $categoryLabel = trim((string) ($fb->category ?? 'General')) ?: 'General';
            $categoryCounts[$categoryLabel] = ($categoryCounts[$categoryLabel] ?? 0) + 1;
            $analysis = SentimentAnalyzerService::analyze((string) $fb->message, $categoryLabel);
            $label = $analysis['label'];
            $risk = $analysis['risk'];
            $rating = $fb->rating !== null ? (int) $fb->rating : null;

            // Calibrate neutral keyword classifications using explicit parent star rating
            if ($rating !== null && abs((float) $analysis['score']) < 1.5) {
                if ($rating >= 4 && $label === 'neutral') {
                    $label = 'positive';
                } elseif ($rating <= 2 && $label === 'neutral') {
                    $label = 'negative';
                    if (in_array(strtolower((string) $fb->category), ['billing', 'finance', 'academics', 'safety'], true)) {
                        $risk = 'High Churn Risk';
                    }
                }
            }

            if ($label === 'positive') {
                $positiveCount++;
            } elseif ($label === 'negative') {
                $negativeCount++;
            } else {
                $neutralCount++;
            }

            $isHighRisk = ($risk === 'High Churn Risk');
            if ($isHighRisk) {
                $highRiskCount++;
            }

            // Attribute feedback to parent's children's canonical grade levels
            $linkedGrades = [];
            if ($fb->parent && $fb->parent->relationLoaded('students')) {
                foreach ($fb->parent->students as $child) {
                    $canon = $this->normalizeCanonicalGrade((string) $child->grade_level);
                    if ($canon !== null) {
                        $linkedGrades[$canon] = true;
                    }
                }
            }

            foreach (array_keys($linkedGrades) as $gradeKey) {
                if (!isset($byGrade[$gradeKey])) {
                    $byGrade[$gradeKey] = [
                        'total' => 0,
                        'positive' => 0,
                        'neutral' => 0,
                        'negative' => 0,
                        'high_risk' => 0,
                        'satisfaction_index' => null,
                    ];
                }
                $byGrade[$gradeKey]['total']++;
                $byGrade[$gradeKey][$label]++;
                if ($isHighRisk) {
                    $byGrade[$gradeKey]['high_risk']++;
                }
            }
        }

        foreach ($byGrade as $gradeKey => $gData) {
            $gTotal = $gData['total'];
            $byGrade[$gradeKey]['satisfaction_index'] = $gTotal > 0
                ? round((($gData['positive'] + ($gData['neutral'] * 0.5)) / $gTotal) * 100)
                : null;
        }

        $hasFeedback = $totalFeedbacks > 0;
        $satisfactionIndex = $hasFeedback
            ? round((($positiveCount + ($neutralCount * 0.5)) / $totalFeedbacks) * 100)
            : null;

        $minRecommendedSample = 5;
        $isStatisticallyReliable = $totalFeedbacks >= $minRecommendedSample;
        if ($totalFeedbacks === 0) {
            $confidenceLevel = 'none';
        } elseif ($totalFeedbacks < $minRecommendedSample) {
            $confidenceLevel = 'insufficient';
        } elseif ($totalFeedbacks < 15) {
            $confidenceLevel = 'low';
        } elseif ($totalFeedbacks < 30) {
            $confidenceLevel = 'moderate';
        } else {
            $confidenceLevel = 'high';
        }

        return [
            'has_data'                  => $hasFeedback,
            'total'                     => $totalFeedbacks,
            'total_feedback'            => $totalFeedbacks,
            'satisfaction_index'        => $satisfactionIndex,
            'positive'                  => $positiveCount,
            'neutral'                   => $neutralCount,
            'negative'                  => $negativeCount,
            'high_risk'                 => $highRiskCount,
            'min_recommended_sample'    => $minRecommendedSample,
            'is_statistically_reliable' => $isStatisticallyReliable,
            'confidence_level'          => $confidenceLevel,
            'by_grade'                  => $byGrade,
            'categories'                => $categoryCounts,
        ];
    }

    /**
     * Build a strictly anonymized, zero-PII institutional snapshot for Gemini prescriptive synthesis.
     */
    public function buildAnonymizedPrescriptiveSnapshot(
        string $schoolYearLabel,
        int $totalActiveStudents,
        int $totalSeatingCapacity,
        float $overallUtilization,
        array $gradeAnalytics,
        array $sentimentStats,
        array $telemetry,
        array $policyContext
    ): array {
        $grades = [];
        foreach ($gradeAnalytics as $grade => $ga) {
            $gf = $telemetry['by_grade'][$grade] ?? [];
            $scorableCap = max(1, (int) ($ga['seating_capacity'] ?? 25));
            $enrolled = (int) ($ga['current_enrolled'] ?? 0);

            $matchingInstallments = array_values(array_map(
                fn ($p) => $p['name'] . (!empty($p['months']) ? " ({$p['months']} payments)" : ''),
                array_slice(array_filter(
                    $policyContext['installment_policies'] ?? [],
                    fn ($p) => in_array(strtolower((string) ($p['grade_level'] ?? 'all')), [strtolower($grade), 'all', 'all levels', ''], true)
                ), 0, 2)
            ));

            $matchingPromos = array_values(array_map(
                fn ($d) => $d['name'] . ' (' . ($d['type'] === 'percentage' ? ($d['amount'] . '%') : ('₱' . number_format((float) $d['amount'], 0))) . ')',
                array_slice(array_filter(
                    $policyContext['discounts'] ?? [],
                    fn ($d) => ($d['is_promotional'] ?? true) && in_array(strtolower((string) ($d['grade_level'] ?? 'all')), [strtolower($grade), 'all', 'all levels', ''], true)
                ), 0, 3)
            ));

            $grades[$grade] = [
                'enrolled'              => $enrolled,
                'seating_capacity'      => $scorableCap,
                'open_seats'            => max(0, $scorableCap - $enrolled),
                'utilization_pct'       => (float) ($ga['utilization_pct'] ?? 0),
                'projected_y3'          => (int) ($ga['projections']['year_3'] ?? $enrolled),
                'projected_util_y3'     => (float) ($ga['projected_util_y3'] ?? 0),
                'room_deficit_y3'       => (int) ($ga['room_deficit_y3'] ?? 0),
                'active_rooms'          => (int) ($ga['active_rooms'] ?? 1),
                'retention_rate_pct'    => (float) ($gf['retention_rate'] ?? 100.0),
                'unsettled_students'    => (int) ($gf['unsettled_students'] ?? 0),
                'overdue_students'      => (int) ($gf['overdue_students'] ?? 0),
                'unsettled_balance'     => (float) ($gf['unsettled_balance'] ?? 0.0),
                'strategy'              => (string) ($ga['strategy'] ?? ''),
                'eligible_installments' => $matchingInstallments,
                'eligible_promos'       => $matchingPromos,
            ];
        }

        return [
            'school_year' => $schoolYearLabel,
            'campus' => [
                'total_active_students'  => $totalActiveStudents,
                'total_seating_capacity' => $totalSeatingCapacity,
                'overall_utilization_pct'=> $overallUtilization,
                'campus_retention_rate'  => (float) ($telemetry['campus_retention_rate'] ?? 100.0),
            ],
            'sentiment' => [
                'sample_size'               => (int) ($sentimentStats['total'] ?? 0),
                'is_statistically_reliable' => (bool) ($sentimentStats['is_statistically_reliable'] ?? false),
                'satisfaction_index'        => $sentimentStats['satisfaction_index'] ?? null,
                'high_risk_count'           => (int) ($sentimentStats['high_risk'] ?? 0),
                'category_counts'           => $sentimentStats['categories'] ?? [],
            ],
            'grades' => $grades,
        ];
    }

    /**
     * Generate (or fetch cached) Gemini prescriptive brief and merge it into the full prescriptive payload.
     */
    public function generateGeminiPrescriptiveBrief(
        ?int $schoolYearId = null,
        ?float $growthRate = null,
        ?int $capacity = null,
        bool $forceRefresh = false
    ): array {
        $analytics = $this->getFullAnalytics($growthRate, $capacity, 0, $schoolYearId);
        $prescriptions = $analytics['prescriptive'];
        $snapshot = $prescriptions['ai_snapshot'] ?? [];

        $aiBrief = $this->geminiAdvisor->generateOrFetchBrief($snapshot, $forceRefresh);
        $merged = $this->geminiAdvisor->mergeIntoPrescriptions($prescriptions, $aiBrief);
        unset($merged['ai_snapshot']);

        return $merged;
    }

    /**
     * Compute live per-grade retention rates and unpaid tuition exposure.
     */
    protected function getGradeRetentionAndFinanceTelemetry(?int $targetSyId): array
    {
        $byGrade = [];
        foreach (self::GRADES as $grade) {
            $byGrade[$grade] = [
                'enrolled' => 0,
                'dropped' => 0,
                'transferred' => 0,
                'retention_ratio' => 1.0,
                'retention_rate' => 100.0,
                'unsettled_students' => 0,
                'overdue_students' => 0,
                'unsettled_balance' => 0.0,
            ];
        }

        $totalEnrolled = 0;
        $totalAttrition = 0;

        if ($targetSyId && Enrollment::where('school_year_id', $targetSyId)->exists()) {
            $statusRows = Enrollment::where('school_year_id', $targetSyId)
                ->select('grade_level', 'enrollment_status', DB::raw('COUNT(*) as cnt'))
                ->groupBy('grade_level', 'enrollment_status')
                ->get();
        } else {
            $statusRows = Student::query()
                ->select('grade_level', 'enrollment_status', DB::raw('COUNT(*) as cnt'))
                ->groupBy('grade_level', 'enrollment_status')
                ->get();
        }

        foreach ($statusRows as $row) {
            $canon = $this->normalizeCanonicalGrade((string) $row->grade_level);
            if ($canon === null) {
                continue;
            }
            $cnt = (int) $row->cnt;
            $status = (string) $row->enrollment_status;
            if (in_array($status, ['enrolled', 'pending'], true)) {
                $byGrade[$canon]['enrolled'] += $cnt;
                $totalEnrolled += $cnt;
            } elseif ($status === 'dropped') {
                $byGrade[$canon]['dropped'] += $cnt;
                $totalAttrition += $cnt;
            } elseif ($status === 'transferred') {
                $byGrade[$canon]['transferred'] += $cnt;
                $totalAttrition += $cnt;
            }
        }

        foreach ($byGrade as $grade => $gData) {
            $cohort = $gData['enrolled'] + $gData['dropped'] + $gData['transferred'];
            if ($cohort > 0) {
                $ratio = $gData['enrolled'] / $cohort;
                $byGrade[$grade]['retention_ratio'] = round($ratio, 4);
                $byGrade[$grade]['retention_rate'] = round($ratio * 100, 1);
            }
        }

        $campusCohort = $totalEnrolled + $totalAttrition;
        $campusRetentionRatio = $campusCohort > 0 ? round($totalEnrolled / $campusCohort, 4) : 0.96;

        // Per-grade unpaid & overdue student counts (prefer Enrollment grade for $targetSyId when enrollments exist)
        $hasSyEnrollments = $targetSyId && Enrollment::where('school_year_id', $targetSyId)->exists();
        $enrollmentByStudent = $hasSyEnrollments
            ? Enrollment::where('school_year_id', $targetSyId)
                ->get(['student_id', 'grade_level', 'enrollment_status'])
                ->keyBy('student_id')
            : collect();

        $feeQuery = StudentFee::with('student:id,grade_level,enrollment_status')
            ->where('status', '!=', 'paid')
            ->where('balance', '>', 0);
        if ($targetSyId) {
            $feeQuery->where('school_year_id', $targetSyId);
        }

        $unsettledIdsPerGrade = [];
        $overdueIdsPerGrade = [];
        $today = now()->toDateString();

        foreach ($feeQuery->get() as $fee) {
            if ($hasSyEnrollments) {
                $enr = $enrollmentByStudent->get($fee->student_id);
                if (!$enr || !in_array((string) $enr->enrollment_status, ['enrolled', 'pending'], true)) {
                    continue;
                }
                $rawGrade = (string) $enr->grade_level;
            } else {
                if (!$fee->student || !in_array((string) $fee->student->enrollment_status, ['enrolled', 'pending'], true)) {
                    continue;
                }
                $rawGrade = (string) $fee->student->grade_level;
            }

            $canon = $this->normalizeCanonicalGrade($rawGrade);
            if ($canon === null) {
                continue;
            }
            $unsettledIdsPerGrade[$canon][$fee->student_id] = true;
            $byGrade[$canon]['unsettled_balance'] += (float) $fee->balance;

            if ($fee->due_date && $fee->due_date->toDateString() < $today) {
                $overdueIdsPerGrade[$canon][$fee->student_id] = true;
            }
        }

        foreach ($byGrade as $grade => $gData) {
            $byGrade[$grade]['unsettled_students'] = isset($unsettledIdsPerGrade[$grade]) ? count($unsettledIdsPerGrade[$grade]) : 0;
            $byGrade[$grade]['overdue_students'] = isset($overdueIdsPerGrade[$grade]) ? count($overdueIdsPerGrade[$grade]) : 0;
            $byGrade[$grade]['unsettled_balance'] = round($byGrade[$grade]['unsettled_balance'], 2);
        }

        return [
            'campus_retention_ratio' => $campusRetentionRatio,
            'campus_retention_rate'  => round($campusRetentionRatio * 100, 1),
            'by_grade'               => $byGrade,
        ];
    }

    /**
     * Fetch active InstallmentPolicy & Discount programs to ground prescriptions in CCA rules.
     */
    protected function getActivePolicyContext(?int $targetSyId, array $telemetry): array
    {
        $policies = InstallmentPolicy::query()
            ->active()
            ->when($targetSyId, function ($q) use ($targetSyId) {
                $q->where(function ($sub) use ($targetSyId) {
                    $sub->where('school_year_id', $targetSyId)->orWhereNull('school_year_id');
                });
            })
            ->orderByDesc('number_of_installments')
            ->get(['name', 'grade_level', 'payment_scheme', 'number_of_installments'])
            ->map(fn ($p) => [
                'name'        => $p->name,
                'grade_level' => $this->normalizeCanonicalGrade((string) ($p->grade_level ?? '')) ?? 'All',
                'scheme'      => $p->payment_scheme,
                'months'      => $p->number_of_installments,
            ])
            ->values()
            ->toArray();

        $discounts = Discount::query()
            ->active()
            ->when($targetSyId, function ($q) use ($targetSyId) {
                $q->where(function ($sub) use ($targetSyId) {
                    $sub->where('school_year_id', $targetSyId)->orWhereNull('school_year_id');
                });
            })
            ->orderByRaw("CASE WHEN type = 'percentage' THEN 0 ELSE 1 END")
            ->orderByDesc('amount')
            ->get(['name', 'code', 'type', 'amount', 'applicable_grade_level'])
            ->map(fn ($d) => [
                'name'        => $d->name,
                'code'        => $d->code,
                'type'        => $d->type,
                'amount'      => (float) $d->amount,
                'grade_level' => $this->normalizeCanonicalGrade((string) ($d->applicable_grade_level ?? '')) ?? 'All',
                'is_promotional' => !preg_match('/\b(late\s+enrollee|special\s+adjustment|penalty|surcharge)\b/i', (string) $d->name),
            ])
            ->values()
            ->toArray();

        return [
            'installment_policies'  => $policies,
            'discounts'             => $discounts,
            'grade_finance'         => $telemetry['by_grade'] ?? [],
            'campus_retention_rate' => $telemetry['campus_retention_rate'] ?? 96.0,
        ];
    }

    protected function normalizeCanonicalGrade(string $grade): ?string
    {
        $clean = trim($grade);
        if ($clean === '') {
            return null;
        }
        foreach (self::GRADES as $canon) {
            if (in_array($clean, GradeLevelController::getGradeAliases($canon), true)) {
                return $canon;
            }
        }
        foreach (self::GRADES as $canon) {
            if (strcasecmp($clean, $canon) === 0) {
                return $canon;
            }
        }
        return null;
    }
}
