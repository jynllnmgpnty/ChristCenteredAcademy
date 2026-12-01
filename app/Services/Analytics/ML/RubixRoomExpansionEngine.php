<?php

namespace App\Services\Analytics\ML;

/**
 * Rubix ML Room Expansion & Facility Optimization Engine.
 *
 * Provides the transparent baseline cohort projection and prescriptive
 * decision rules used when no trained enrollment model is active.
 */
class RubixRoomExpansionEngine
{
    // Prescriptive Strategy Labels
    public const STRATEGY_SURGE_EXPANSION       = 'SURGE_EXPANSION_CRITICAL';
    public const STRATEGY_SURGE_EXPANSION_CRITICAL = 'SURGE_EXPANSION_CRITICAL';
    public const STRATEGY_SURGE_DOUBLE_SHIFT     = 'SURGE_DOUBLE_SHIFT_RECOMMENDED';
    public const STRATEGY_REALLOCATION_RECOMMENDED = 'REALLOCATION_RECOMMENDED';
    public const STRATEGY_CAPACITY_WARNING       = 'CAPACITY_WARNING_ALERT';
    public const STRATEGY_OPTIMAL                = 'OPTIMAL_BALANCED_CAPACITY';
    public const STRATEGY_LOW_RETENTION_RISK     = 'UNDER_ENROLLMENT_RETENTION_RISK';
    public const STRATEGY_MARKETING_OUTREACH     = 'UNDER_ENROLLMENT_OUTREACH';
    public const STRATEGY_LOW_CONSOLIDATION      = 'UNDER_ENROLLMENT_CONSOLIDATION';
    public const STRATEGY_TRANSIENT_UNDER_CAPACITY = 'TRANSIENT_UNDER_CAPACITY';

    public const STANDARD_ROOM_CAPACITY          = 25;
    public const KINDER_MAX_CAPACITY             = 25; // DepEd Order 47, s. 2016
    public const CONSTRUCTION_COST_PER_ROOM      = 450000; // ₱450,000 standard DepEd compliant room build
    public const FURNISHING_COST_PER_ROOM        = 45000;  // ₱45,000 for 30 armchairs, teacher table, whiteboard, lighting
    public const TEACHER_ANNUAL_OPEX_PER_ROOM    = 364000; // ₱28,000/mo * 13 months LPT Teacher salary benchmark

    public static function getConstructionCost(): float
    {
        return (float) config('analytics.room_expansion.construction_cost_per_room', self::CONSTRUCTION_COST_PER_ROOM);
    }

    public static function getFurnishingCost(): float
    {
        return (float) config('analytics.room_expansion.furnishing_cost_per_room', self::FURNISHING_COST_PER_ROOM);
    }

    public static function getTeacherAnnualOpex(): float
    {
        return (float) config('analytics.room_expansion.teacher_annual_opex_per_room', self::TEACHER_ANNUAL_OPEX_PER_ROOM);
    }

    public static function getDoubleShiftCapex(): float
    {
        return (float) config('analytics.room_expansion.double_shift_capex_estimate', 15000);
    }

    /**
     * Predict 3-Year Enrollment Headcounts using demographic cohort progression.
     *
     * @param array $gradeEnrollments Key-value pairs of [Grade => current_count]
     * @param float $annualGrowthRate e.g. 0.08 (+8%)
     * @param float|null $retentionRate Cohort progression retention rate (derived empirically if null)
     * @return array Multi-year projections [grade => [year_1 => N, year_2 => N, year_3 => N]]
     */
    public function predictMultiYearEnrollment(
        array $gradeEnrollments,
        float $annualGrowthRate = 0.05,
        ?float $retentionRate = null
    ): array {
        $grades = array_keys($gradeEnrollments);
        if (empty($grades)) {
            $grades = ['Kinder', 'Grade 1', 'Grade 2', 'Grade 3', 'Grade 4', 'Grade 5', 'Grade 6'];
        }

        // Empirically derive cohort retention rate and historical transferees if not supplied
        if ($retentionRate === null) {
            $totalEnrolled = (int) \App\Models\EnrollmentHistory::sum('enrolled_count');
            $totalDropped = (int) \App\Models\EnrollmentHistory::sum('dropped_count');
            $retentionRate = $totalEnrolled > 0
                ? max(0.80, min(1.0, 1 - ($totalDropped / $totalEnrolled)))
                : 0.96;
        }

        $avgHistoricalTransferees = (float) (\App\Models\EnrollmentHistory::where('grade_level', '!=', 'Kinder')->avg('transfer_in_count') ?? 3.0);

        // Grade historical baselines to avoid arbitrary fallbacks
        $gradeBaselines = \App\Models\EnrollmentHistory::query()
            ->selectRaw('grade_level, AVG(enrolled_count) as avg_enrolled')
            ->groupBy('grade_level')
            ->pluck('avg_enrolled', 'grade_level')
            ->toArray();

        $projections = [];
        $current = $gradeEnrollments;

        for ($year = 1; $year <= 3; $year++) {
            $yearKey = "year_{$year}";
            $nextYearCounts = [];

            foreach ($grades as $idx => $grade) {
                $gradeDefaultBaseline = (int) round($gradeBaselines[$grade] ?? 25);
                if ($idx === 0) {
                    // Kindergarten intake advances with annual growth rate
                    $base = $current[$grade] ?? $gradeDefaultBaseline;
                    $forecast = round($base * (1 + $annualGrowthRate));
                } else {
                    // Grade 1 to 6 cohort progression from previous grade + net transferees
                    $prevGrade = $grades[$idx - 1];
                    $prevBaseline = (int) round($gradeBaselines[$prevGrade] ?? 25);
                    $prevCohort = $current[$prevGrade] ?? $prevBaseline;
                    $transferees = round($avgHistoricalTransferees * (1 + ($annualGrowthRate * 0.5)));
                    $forecast = round(($prevCohort * $retentionRate) + $transferees);
                }

                $pred = max(1, (int) $forecast);
                $margin = $year === 3 ? 2 : 1;
                $min = max(1, $pred - $margin);
                $max = $pred + $margin;

                $nextYearCounts[$grade] = $pred;
                $projections[$grade][$yearKey] = $pred;
                $projections[$grade]["{$yearKey}_min"] = $min;
                $projections[$grade]["{$yearKey}_max"] = $max;
                $projections[$grade]["{$yearKey}_margin"] = "±{$margin}";
                $projections[$grade]["{$yearKey}_range"] = "{$min}–{$max}";
            }

            // Advance cohort for next year iteration
            $current = $nextYearCounts;
        }

        return $projections;
    }

    /**
     * Classify Prescriptive Expansion Strategy based on current and forward-projected milestones.
     */
    public function classifyStrategy(
        float $utilizationPct,
        int $roomDeficit,
        ?float $sentimentIndex = null,
        int $highChurnCount = 0,
        float $retentionRate = 0.96,
        float $projectedUtilY3 = 0.0,
        bool $sentimentReliable = true,
        int $overdueStudentCount = 0,
        ?string $grade = null
    ): string {
        // High Surge Tree Path
        if ($roomDeficit >= 1 || $projectedUtilY3 >= 100.0) {
            return self::STRATEGY_SURGE_EXPANSION;
        }

        if ($projectedUtilY3 >= 90.0 || $utilizationPct >= 90.0) {
            return self::STRATEGY_SURGE_DOUBLE_SHIFT;
        }

        if ($projectedUtilY3 >= 80.0 || $utilizationPct >= 80.0) {
            return self::STRATEGY_CAPACITY_WARNING;
        }

        // Low Enrollment / Under-Capacity Tree Path
        if ($utilizationPct < 65.0) {
            // If enrollment is temporarily low but projected to surge, do NOT close or repurpose room
            if ($projectedUtilY3 >= 75.0) {
                return self::STRATEGY_TRANSIENT_UNDER_CAPACITY;
            }

            // Require corroborating retention risk before escalating to URGENT_RETENTION:
            // actual attrition (< 90%), multiple churn flags (>= 2), material overdue receivables (>= 3),
            // or statistically reliable negative sentiment (< 70%).
            $hasReliableLowSentiment = $sentimentReliable && $sentimentIndex !== null && $sentimentIndex < 70.0;
            if ($retentionRate < 0.90 || $highChurnCount >= 2 || $overdueStudentCount >= 3 || $hasReliableLowSentiment) {
                return self::STRATEGY_LOW_RETENTION_RISK;
            }

            // Healthy retention & low sample or no churn: distinguish feeder/admissions growth vs room consolidation
            $isEntryGrade = in_array($grade, ['Kinder', 'Kindergarten', 'Grade 1', 'Grade 7'], true);
            if ($isEntryGrade || $utilizationPct < 55.0) {
                return self::STRATEGY_MARKETING_OUTREACH;
            }

            return self::STRATEGY_LOW_CONSOLIDATION;
        }

        return self::STRATEGY_OPTIMAL;
    }

    /**
     * Generate Comprehensive Actionable Prescriptions with Multi-Horizon Timing & Cross-Grade Allocation.
     */
    public function generatePrescriptions(
        array $gradeAnalytics,
        array $sentimentStats,
        int $standardCapacity = self::STANDARD_ROOM_CAPACITY,
        array $schoolYears = [],
        array $policyContext = []
    ): array {
        $y1Label = $schoolYears['year_1'] ?? 'Upcoming S.Y.';
        $y2Label = $schoolYears['year_2'] ?? 'Year 2';
        $y3Label = $schoolYears['year_3'] ?? 'Year 3';

        $sampleSize = (int) ($sentimentStats['total'] ?? ($sentimentStats['total_feedback'] ?? 0));
        $sentimentReliable = (bool) ($sentimentStats['is_statistically_reliable'] ?? ($sampleSize >= 5));
        $satIndex = $sentimentStats['satisfaction_index'] ?? null;
        $campusRetentionPct = round((float) ($policyContext['campus_retention_rate'] ?? 96.0), 1);
        $rawPolicies = $policyContext['installment_policies'] ?? [];
        $rawDiscounts = $policyContext['discounts'] ?? [];
        $gradeFinanceMap = $policyContext['grade_finance'] ?? [];

        $prescriptions = [
            'high_surge' => [],
            'low_enrollment' => [],
            'financial_capex' => [
                'total_rooms_needed' => 0,
                'construction_subtotal' => 0,
                'furnishing_subtotal' => 0,
                'grand_total_capex' => 0,
                'teachers_to_hire' => 0,
                'teacher_annual_opex' => 0,
                'total_three_year_budget' => 0,
                'school_years' => [
                    'current' => $schoolYears['current'] ?? 'Current S.Y.',
                    'year_1'  => $y1Label,
                    'year_2'  => $y2Label,
                    'year_3'  => $y3Label,
                ],
            ],
            'summary_counts' => [
                'critical_surges' => 0,
                'warnings' => 0,
                'reallocations' => 0,
                'under_enrolled' => 0,
                'outreach' => 0,
                'optimal' => 0,
            ],
        ];

        // 1. Calculate Campus-Wide Room Surplus (for Cross-Grade Optimization)
        $surplusRooms = 0;
        $surplusGrades = [];
        foreach ($gradeAnalytics as $gradeName => $gStats) {
            $gradeStandard = $gradeName === 'Kinder' ? self::KINDER_MAX_CAPACITY : $standardCapacity;
            $y3Count = $gStats['projections']['year_3'] ?? $gStats['current_enrolled'];
            $needed = max(1, (int) ceil($y3Count / $gradeStandard));
            $active = $gStats['active_rooms'];
            if ($active > $needed) {
                $surplus = $active - $needed;
                $surplusRooms += $surplus;
                $surplusGrades[$gradeName] = $surplus;
            }
        }

        $constructionCostPerRoom  = self::getConstructionCost();
        $furnishingCostPerRoom    = self::getFurnishingCost();
        $teacherAnnualOpexPerRoom = self::getTeacherAnnualOpex();
        $doubleShiftCapexEstimate = self::getDoubleShiftCapex();

        $totalRoomsNeeded = 0;
        $totalTeachersNeeded = 0;

        foreach ($gradeAnalytics as $grade => $stats) {
            $strategy = $stats['strategy'];
            $currentEnrolled = $stats['current_enrolled'];
            $rooms = $stats['active_rooms'];
            $gradeStandard = $grade === 'Kinder' ? self::KINDER_MAX_CAPACITY : $standardCapacity;

            $y1 = $stats['projections']['year_1'] ?? $currentEnrolled;
            $y2 = $stats['projections']['year_2'] ?? $y1;
            $y3 = $stats['projections']['year_3'] ?? $y2;

            $defY1 = max(0, (int) ceil($y1 / $gradeStandard) - $rooms);
            $defY2 = max(0, (int) ceil($y2 / $gradeStandard) - $rooms);
            $defY3 = max(0, (int) ceil($y3 / $gradeStandard) - $rooms);

            $gradeFin = $gradeFinanceMap[$grade] ?? [
                'unsettled_students' => 0,
                'overdue_students' => 0,
                'unsettled_balance' => 0.0,
                'retention_rate' => $campusRetentionPct,
            ];
            $gradeRetentionPct = round((float) ($gradeFin['retention_rate'] ?? $campusRetentionPct), 1);

            switch ($strategy) {
                case self::STRATEGY_SURGE_EXPANSION:
                    $roomsToAddress = max(1, $defY3);

                    // Cross-Grade Optimization: If another grade has a vacant surplus room, reallocate first!
                    if ($surplusRooms > 0 && !empty($surplusGrades)) {
                        $sourceGrade = array_key_first($surplusGrades);
                        $surplusGrades[$sourceGrade]--;
                        if ($surplusGrades[$sourceGrade] <= 0) {
                            unset($surplusGrades[$sourceGrade]);
                        }
                        $surplusRooms--;

                        $prescriptions['summary_counts']['reallocations']++;
                        $prescriptions['high_surge'][] = [
                            'type'           => 'SPACE_REALLOCATION',
                            'priority'       => 'RECOMMENDED_OPTIMIZATION',
                            'priority_label' => 'Optimization',
                            'category_label' => 'Space Reallocation',
                            'severity'       => 'normal',
                            'badge_color'    => '#059669',
                            'grade'          => $grade,
                            'title'          => "Zero-CapEx Internal Facility Reallocation ({$sourceGrade} → {$grade})",
                            'description'    => "Projected enrollment in {$grade} reaches {$y3} students. Instead of constructing a new building, reallocate 1 surplus room from under-utilized {$sourceGrade} to {$grade}.",
                            'evidence_badges' => [
                                "Projected {$y3Label}: {$y3} pupils",
                                "Surplus from {$sourceGrade}",
                                "Savings: ₱" . number_format($constructionCostPerRoom + $furnishingCostPerRoom),
                            ],
                            'action_items' => [
                                "Execute administrative room assignment transfer between {$sourceGrade} and {$grade} prior to next term.",
                                "Update building signage and seating configuration to match {$grade} curriculum specifications.",
                                "Avoids ₱" . number_format($constructionCostPerRoom + $furnishingCostPerRoom) . " in unnecessary capital expenditure.",
                            ],
                            'cta_actions' => [
                                ['label' => 'Review Classroom Inventory', 'route' => 'admin.analytics.room-expansion', 'params' => []],
                            ],
                            'capex_estimate' => 0,
                            'timeline' => 'Immediate Planning (Term Preparation)',
                        ];
                        break;
                    }

                    // Physical Construction needed: determine milestone phase
                    $prescriptions['summary_counts']['critical_surges']++;
                    $totalRoomsNeeded += $roomsToAddress;
                    $totalTeachersNeeded += $roomsToAddress;

                    if ($defY1 > 0) {
                        $phase = "Phase 1: Immediate Action Required ({$y1Label})";
                        $timeline = "Target Completion before {$y1Label} Launch";
                        $priority = "CRITICAL ({$y1Label})";
                        $priorityLabel = "Critical ({$y1Label})";
                        $severity = 'high';
                        $color = '#cf0707';
                    } elseif ($defY2 > 0) {
                        $phase = "Phase 2: Medium-Term Expansion ({$y2Label})";
                        $timeline = "Begin Bidding & Procurement for {$y2Label}";
                        $priority = "HIGH ({$y2Label})";
                        $priorityLabel = "High ({$y2Label})";
                        $severity = 'high';
                        $color = '#ea580c';
                    } else {
                        $phase = "Phase 3: Strategic Facility Wing ({$y3Label})";
                        $timeline = "Board Capital Outlay for {$y3Label}";
                        $priority = "PLANNED ({$y3Label})";
                        $priorityLabel = "Planned ({$y3Label})";
                        $severity = 'medium';
                        $color = '#d97706';
                    }

                    $effectiveCap = $stats['seating_capacity'] ?? ($rooms * $gradeStandard);
                    $capex = ($roomsToAddress * $constructionCostPerRoom) + ($roomsToAddress * $furnishingCostPerRoom);

                    $prescriptions['high_surge'][] = [
                        'type'           => 'CONSTRUCTION',
                        'priority'       => $priority,
                        'priority_label' => $priorityLabel,
                        'category_label' => 'Construction',
                        'severity'       => $severity,
                        'badge_color'    => $color,
                        'grade'          => $grade,
                        'title'          => "{$phase}: Classroom Expansion for {$grade}",
                        'description'    => "Projected cohort expands to {$y3} pupils by {$y3Label} against {$rooms} room(s) (Effective Cap: {$effectiveCap}). Recommend constructing {$roomsToAddress} standard classroom(s) conforming to DepEd guidelines.",
                        'evidence_badges' => [
                            "Y3 Projection: {$y3} pupils",
                            "Current Cap: {$effectiveCap} ({$rooms} rm)",
                            "Deficit: +{$roomsToAddress} rm(s)",
                        ],
                        'action_items' => [
                            "Commence board budget appropriation and architectural review.",
                            "Design standard 7m × 9m DepEd classroom layout with dual egress and LED illumination.",
                            "Procure " . ($roomsToAddress * $gradeStandard) . " student armchairs, whiteboards, and faculty workstations.",
                        ],
                        'cta_actions' => [
                            ['label' => 'Open Facility Console', 'route' => 'admin.analytics.room-expansion', 'params' => []],
                        ],
                        'capex_estimate' => $capex,
                        'timeline' => $timeline,
                    ];
                    break;

                case self::STRATEGY_SURGE_DOUBLE_SHIFT:
                    $prescriptions['summary_counts']['warnings']++;
                    $prescriptions['high_surge'][] = [
                        'type'           => 'SCHEDULING',
                        'priority'       => 'HIGH_WARNING',
                        'priority_label' => 'Capacity Warning',
                        'category_label' => 'Scheduling',
                        'severity'       => 'medium',
                        'badge_color'    => '#d97706',
                        'grade'          => $grade,
                        'title'          => "Implement Double-Shift Sessions / Space Partition for {$grade}",
                        'description'    => "Utilization is currently {$stats['utilization_pct']}% and projected at {$stats['projected_util_y3']}% by {$y3Label}. If capital construction is deferred, split {$grade} into alternating morning and afternoon shifts.",
                        'evidence_badges' => [
                            "Current Util: {$stats['utilization_pct']}%",
                            "Y3 Util: {$stats['projected_util_y3']}%",
                        ],
                        'action_items' => [
                            "Session A: Morning Shift (7:00 AM – 12:00 PM) for early literacy & core foundations.",
                            "Session B: Afternoon Shift (12:30 PM – 5:30 PM) for intermediate cohort.",
                            "Temporarily partition multi-purpose areas into modular acoustic spaces if double-shift is inconvenient for parents.",
                        ],
                        'cta_actions' => [
                            ['label' => 'Open Facility Console', 'route' => 'admin.analytics.room-expansion', 'params' => []],
                        ],
                        'capex_estimate' => $doubleShiftCapexEstimate,
                        'timeline' => 'Interim Solution (Activate when enrollment crosses 90% room cap)',
                    ];
                    break;

                case self::STRATEGY_CAPACITY_WARNING:
                    $prescriptions['summary_counts']['warnings']++;
                    $effectiveCapWarning = $stats['seating_capacity'] ?? ($rooms * $gradeStandard);
                    $prescriptions['high_surge'][] = [
                        'type'           => 'POLICY',
                        'priority'       => 'MONITOR',
                        'priority_label' => 'Monitor',
                        'category_label' => 'Admissions Policy',
                        'severity'       => 'medium',
                        'badge_color'    => '#2563eb',
                        'grade'          => $grade,
                        'title'          => "Admissions Quota & Early Waitlisting for {$grade}",
                        'description'    => "Grade is operating at {$stats['utilization_pct']}% capacity ({$stats['projected_util_y3']}% projected by {$y3Label}). Remaining buffer is " . max(0, $effectiveCapWarning - $currentEnrolled) . " seats.",
                        'evidence_badges' => [
                            "Current Util: {$stats['utilization_pct']}%",
                            "Remaining Buffer: " . max(0, $effectiveCapWarning - $currentEnrolled) . " seats",
                        ],
                        'action_items' => [
                            "Establish section ceiling of {$gradeStandard} pupils to protect Christian educational standards.",
                            "Activate online waitlist on admissions portal for applicants beyond the cap.",
                            "Prioritize returning sibling cohorts and early registrants.",
                        ],
                        'cta_actions' => [
                            ['label' => 'Review Grade Roster', 'route' => 'admin.students.index', 'params' => []],
                        ],
                        'capex_estimate' => 0,
                        'timeline' => 'Ongoing Admissions Period',
                    ];
                    break;

                case self::STRATEGY_TRANSIENT_UNDER_CAPACITY:
                    $prescriptions['summary_counts']['optimal']++;
                    $prescriptions['low_enrollment'][] = [
                        'type'           => 'COHORT_PRESERVATION',
                        'priority'       => 'HOLD_SPACE',
                        'priority_label' => 'Hold Space',
                        'category_label' => 'Cohort Preservation',
                        'severity'       => 'normal',
                        'badge_color'    => '#059669',
                        'grade'          => $grade,
                        'title'          => "Preserve Classroom Allocation for Advancing Cohort ({$grade})",
                        'description'    => "Current enrollment is temporarily at {$stats['utilization_pct']}%, but the feeder cohort expands to {$y3} students ({$stats['projected_util_y3']}%) by {$y3Label}. Maintain existing room allocation to accommodate impending growth.",
                        'evidence_badges' => [
                            "Current Util: {$stats['utilization_pct']}%",
                            "Y3 Projection: {$y3} pupils ({$stats['projected_util_y3']}%)",
                        ],
                        'action_items' => [
                            "Do not convert or partition this homeroom; preserve dedicated seating inventory.",
                            "Utilize temporary room availability for small-group reading or robotics during open periods.",
                        ],
                        'cta_actions' => [
                            ['label' => 'View Forecast Breakdown', 'route' => 'admin.analytics.room-expansion', 'params' => []],
                        ],
                        'expected_impact' => 'Zero reallocation disruption when advancing cohort surges',
                    ];
                    break;

                case self::STRATEGY_LOW_RETENTION_RISK:
                    $prescriptions['summary_counts']['under_enrolled']++;
                    $unsettledStudents = (int) ($gradeFin['unsettled_students'] ?? 0);
                    $overdueStudents = (int) ($gradeFin['overdue_students'] ?? 0);
                    $unsettledBalance = (float) ($gradeFin['unsettled_balance'] ?? 0.0);

                    $evidence = [
                        "Util: {$stats['utilization_pct']}%",
                        "Retention: {$gradeRetentionPct}%",
                    ];
                    if ($unsettledStudents > 0) {
                        $evidence[] = "Unsettled: {$unsettledStudents} students (₱" . number_format($unsettledBalance, 0) . ")";
                    }
                    $evidence[] = $sampleSize > 0
                        ? ($sentimentReliable ? "Satisfaction: {$satIndex}% (n={$sampleSize})" : "Feedback: {$satIndex}% (Low Sample n={$sampleSize})")
                        : "Feedback: No submissions";

                    $actions = [];
                    $installmentSummary = $this->summarizeInstallmentPolicies($rawPolicies, $grade);
                    $discountSummary = $this->summarizeDiscounts($rawDiscounts, $grade, true);
                    if ($overdueStudents > 0 || $unsettledStudents > 0) {
                        $actions[] = "Follow up with {$unsettledStudents} unsettled {$grade} account(s) totaling ₱" . number_format($unsettledBalance, 2) . " via automated payment notices before arrears compound.";
                    }
                    $actions[] = "Offer CCA's configured installment schedules ({$installmentSummary}) to ease tuition cashflow pressure.";
                    $actions[] = "Apply eligible tuition assistance or sibling grants ({$discountSummary}) for returning multi-child families.";
                    if (!$sentimentReliable) {
                        $actions[] = "Run a targeted {$grade} parent pulse check (current sample n={$sampleSize}) alongside advisor check-ins to confirm root concerns.";
                    } else {
                        $actions[] = "Conduct personal adviser/concierge check-ins with at-risk families flagged in {$grade} sentiment logs.";
                    }

                    $prescriptions['low_enrollment'][] = [
                        'type'           => 'RETENTION_FINANCE',
                        'priority'       => 'URGENT_RETENTION',
                        'priority_label' => 'Urgent Action',
                        'category_label' => 'Retention & Finance',
                        'severity'       => 'high',
                        'badge_color'    => '#cf0707',
                        'grade'          => $grade,
                        'title'          => "Retention Intervention & Fee Support ({$grade})",
                        'description'    => $this->buildRetentionDescription($grade, $stats['utilization_pct'], $gradeRetentionPct, $satIndex, $sampleSize, $sentimentReliable, $unsettledStudents, $overdueStudents),
                        'evidence_badges' => $evidence,
                        'action_items'   => $actions,
                        'cta_actions'    => [
                            ['label' => 'Installment Policies', 'route' => 'admin.installment-policies.index', 'params' => []],
                            ['label' => 'Discount Rules', 'route' => 'admin.discounts.index', 'params' => []],
                            ['label' => 'Send Reminders', 'route' => 'admin.reminders.index', 'params' => []],
                        ],
                        'expected_impact' => 'Protects returning cohort & stabilizes tuition collections',
                    ];
                    break;

                case self::STRATEGY_MARKETING_OUTREACH:
                    $prescriptions['summary_counts']['outreach']++;
                    $unsettledStudents = (int) ($gradeFin['unsettled_students'] ?? 0);
                    $evidence = [
                        "Util: {$stats['utilization_pct']}% ({$currentEnrolled}/" . ($stats['seating_capacity'] ?? $gradeStandard) . " seats)",
                        "Retention: {$gradeRetentionPct}%",
                        $sampleSize > 0
                            ? ($sentimentReliable ? "Satisfaction: {$satIndex}% (n={$sampleSize})" : "Feedback Sample: Low (n={$sampleSize})")
                            : "Feedback Sample: n=0",
                    ];

                    $installmentSummary = $this->summarizeInstallmentPolicies($rawPolicies, $grade);
                    $promoDiscountSummary = $this->summarizeDiscounts($rawDiscounts, $grade, true);
                    $actions = [
                        "Launch local feeder-daycare, parish, and barangay admissions caravans to fill " . max(0, ($stats['seating_capacity'] ?? $gradeStandard) - $currentEnrolled) . " open seats in {$grade}.",
                        "Promote CCA's configured discount incentives ({$promoDiscountSummary}) and flexible billing ({$installmentSummary}) during inquiry open houses.",
                    ];
                    if ($unsettledStudents > 0) {
                        $actions[] = "Clear {$unsettledStudents} unsettled {$grade} billing account(s) early so continuing families complete re-enrollment smoothly.";
                    }
                    if (!$sentimentReliable) {
                        $actions[] = "Collect at least 5 parent feedback responses for {$grade} (currently n={$sampleSize}) to raise sentiment monitoring confidence.";
                    } else {
                        $actions[] = "Highlight top parent satisfaction themes in {$grade} admissions brochures and social posts.";
                    }

                    $prescriptions['low_enrollment'][] = [
                        'type'           => 'ADMISSIONS_OUTREACH',
                        'priority'       => 'STRATEGIC_GROWTH',
                        'priority_label' => 'Strategic Growth',
                        'category_label' => 'Admissions Outreach',
                        'severity'       => 'medium',
                        'badge_color'    => '#2563eb',
                        'grade'          => $grade,
                        'title'          => "Admissions Pipeline & Community Outreach ({$grade})",
                        'description'    => "Seat utilization in {$grade} is {$stats['utilization_pct']}% ({$currentEnrolled} enrolled), while student retention remains healthy at {$gradeRetentionPct}%. The primary opportunity is new-student intake rather than churn recovery.",
                        'evidence_badges' => $evidence,
                        'action_items'   => $actions,
                        'cta_actions'    => [
                            ['label' => 'Manage Discounts', 'route' => 'admin.discounts.index', 'params' => []],
                            ['label' => 'Parent Feedback', 'route' => 'admin.feedback.index', 'params' => []],
                        ],
                        'expected_impact' => 'Lifts incoming enrollment toward 75%+ target seat utilization',
                    ];
                    break;

                case self::STRATEGY_LOW_CONSOLIDATION:
                    $prescriptions['summary_counts']['under_enrolled']++;
                    $roomAction = $rooms > 1
                        ? "Consolidate {$grade} students from {$rooms} rooms into " . max(1, $rooms - 1) . " homeroom(s) and convert the surplus room into a shared STEM or Reading Lab."
                        : "Leverage shared off-period blocks in the {$grade} classroom for remedial reading, robotics, or Christian mentoring groups.";

                    $prescriptions['low_enrollment'][] = [
                        'type'           => 'SPACE_REPURPOSING',
                        'priority'       => 'OPTIMIZATION',
                        'priority_label' => 'Optimization',
                        'category_label' => 'Space Optimization',
                        'severity'       => 'normal',
                        'badge_color'    => '#059669',
                        'grade'          => $grade,
                        'title'          => ($rooms > 1 ? "Consolidate Sections & Repurpose Surplus Room ({$grade})" : "Multi-Purpose Space Utilization & Growth Push ({$grade})"),
                        'description'    => "With {$currentEnrolled} students enrolled in {$grade} ({$stats['utilization_pct']}% utilization, {$gradeRetentionPct}% retention), classroom capacity has comfortable slack for shared academic enrichment.",
                        'evidence_badges' => [
                            "Util: {$stats['utilization_pct']}% ({$currentEnrolled} pupils)",
                            "Rooms: {$rooms}",
                            "Retention: {$gradeRetentionPct}%",
                        ],
                        'action_items'   => [
                            $roomAction,
                            "Feature {$grade}'s low student-to-teacher ratio and personalized instruction during parent campus tours.",
                            "Promote sibling & early-bird incentives (" . $this->summarizeDiscounts($rawDiscounts, $grade, true) . ") to raise cohort size sustainably.",
                        ],
                        'cta_actions'    => [
                            ['label' => 'Room Inventory', 'route' => 'admin.analytics.room-expansion', 'params' => []],
                            ['label' => 'Discount Policies', 'route' => 'admin.discounts.index', 'params' => []],
                        ],
                        'expected_impact' => 'Lower facility overhead per pupil + stronger campus tour conversion',
                    ];
                    break;

                default:
                    $prescriptions['summary_counts']['optimal']++;
                    break;
            }
        }

        // Add Faculty Staffing Requisite Card if new rooms are prescribed
        if ($totalTeachersNeeded > 0) {
            $annualTeacherSalary = $totalTeachersNeeded * $teacherAnnualOpexPerRoom;
            $prescriptions['high_surge'][] = [
                'type'           => 'STAFFING_OPEX',
                'priority'       => 'HIGH',
                'priority_label' => 'High Priority',
                'category_label' => 'Faculty Staffing',
                'severity'       => 'high',
                'badge_color'    => '#4338ca',
                'grade'          => 'School-Wide Faculty',
                'title'          => "Faculty Recruitment: {$totalTeachersNeeded} New Homeroom Adviser(s) (LPT)",
                'description'    => "To match prescribed room expansions and preserve the DepEd teacher-student ratio, hire qualified Christian educators prior to academic year launch.",
                'evidence_badges' => [
                    "Hiring Need: {$totalTeachersNeeded} LPT(s)",
                    "Annual OpEx: ₱" . number_format($annualTeacherSalary),
                ],
                'action_items' => [
                    "Open teacher recruitment postings 3 months prior to S.Y. start.",
                    "Verify PRC Licensure for Professional Teachers (LPT) and Christian ministry alignment.",
                    "Schedule teacher orientation and curriculum training in May.",
                    "Budget annual teacher operational investment: ₱" . number_format($annualTeacherSalary) . " / year (₱" . number_format($teacherAnnualOpexPerRoom) . "/teacher).",
                ],
                'cta_actions' => [
                    ['label' => 'Open Facility Console', 'route' => 'admin.analytics.room-expansion', 'params' => []],
                ],
                'capex_estimate' => 0,
                'timeline' => 'Faculty Hiring Season (March – May)',
            ];
        }

        // Compile Financial CapEx & OpEx Totals
        $constructionTotal = $totalRoomsNeeded * $constructionCostPerRoom;
        $furnishingTotal   = $totalRoomsNeeded * $furnishingCostPerRoom;
        $grandTotalCapex   = $constructionTotal + $furnishingTotal;
        $teacherAnnualOpex = $totalTeachersNeeded * $teacherAnnualOpexPerRoom;

        $prescriptions['financial_capex'] = [
            'total_rooms_needed'      => $totalRoomsNeeded,
            'construction_subtotal'   => $constructionTotal,
            'furnishing_subtotal'     => $furnishingTotal,
            'grand_total_capex'       => $grandTotalCapex,
            'teachers_to_hire'        => $totalTeachersNeeded,
            'teacher_annual_opex'     => $teacherAnnualOpex,
            'total_three_year_budget' => $grandTotalCapex + ($teacherAnnualOpex * 3),
            'unit_costs'              => [
                'construction' => $constructionCostPerRoom,
                'furnishing'   => $furnishingCostPerRoom,
                'teacher_opex' => $teacherAnnualOpexPerRoom,
            ],
        ];

        $prescriptions['default_scenario'] = count($prescriptions['high_surge']) > 0
            ? 'surge'
            : (count($prescriptions['low_enrollment']) > 0 ? 'low' : 'surge');

        return $prescriptions;
    }

    private function summarizeInstallmentPolicies(array $policies, ?string $grade = null): string
    {
        if (empty($policies)) {
            return 'active CCA installment schedules';
        }

        $scoped = $policies;
        if ($grade !== null) {
            $exact = array_values(array_filter($policies, fn ($p) => strcasecmp((string) ($p['grade_level'] ?? ''), $grade) === 0));
            $global = array_values(array_filter($policies, fn ($p) => in_array(strtolower((string) ($p['grade_level'] ?? 'all')), ['all', 'all levels', ''], true)));
            $scoped = !empty($exact) ? array_merge($exact, $global) : (!empty($global) ? $global : $policies);
        }

        $labels = [];
        foreach (array_slice($scoped, 0, 2) as $p) {
            $name = trim((string) ($p['name'] ?? 'Installment Plan'));
            $count = (int) ($p['months'] ?? 0);
            $labels[] = $count > 0 ? "{$name} ({$count} payments)" : $name;
        }

        return !empty($labels) ? implode(' / ', $labels) : 'active CCA installment schedules';
    }

    private function summarizeDiscounts(array $discounts, ?string $grade = null, bool $promotionalOnly = false): string
    {
        if (empty($discounts)) {
            return 'active CCA sibling & scholarship discounts';
        }

        $scoped = $discounts;
        if ($promotionalOnly) {
            $promos = array_values(array_filter($scoped, fn ($d) => ($d['is_promotional'] ?? true) === true));
            if (!empty($promos)) {
                $scoped = $promos;
            }
        }
        if ($grade !== null) {
            $matching = array_values(array_filter($scoped, function ($d) use ($grade) {
                $gl = strtolower(trim((string) ($d['grade_level'] ?? 'all')));
                return $gl === '' || $gl === 'all' || strcasecmp($gl, $grade) === 0;
            }));
            if (!empty($matching)) {
                $scoped = $matching;
            }
        }

        $labels = [];
        foreach (array_slice($scoped, 0, 3) as $d) {
            $name = trim((string) ($d['name'] ?? 'Discount'));
            $amount = (float) ($d['amount'] ?? 0);
            $valText = ($d['type'] ?? 'percentage') === 'percentage'
                ? (rtrim(rtrim(number_format($amount, 2), '0'), '.') . '%')
                : ('₱' . number_format($amount, 0));
            $labels[] = "{$name} ({$valText})";
        }

        return !empty($labels) ? implode(', ', $labels) : 'active CCA sibling & scholarship discounts';
    }

    private function buildRetentionDescription(
        string $grade,
        float $utilizationPct,
        float $retentionPct,
        ?float $satIndex,
        int $sampleSize,
        bool $sentimentReliable,
        int $unsettledStudents,
        int $overdueStudents
    ): string {
        $signals = [];
        if ($retentionPct < 90.0) {
            $signals[] = "grade retention has dipped to {$retentionPct}%";
        }
        if ($overdueStudents >= 3 || $unsettledStudents > 0) {
            $signals[] = "{$unsettledStudents} unsettled student account(s) require billing flexibility";
        }
        if ($sentimentReliable && $satIndex !== null && $satIndex < 70.0) {
            $signals[] = "parent satisfaction is {$satIndex}% across {$sampleSize} responses";
        }

        $signalText = !empty($signals)
            ? implode('; ', $signals) . '.'
            : "cohort metrics indicate elevated retention sensitivity.";

        return "Enrollment utilization in {$grade} is {$utilizationPct}%, and {$signalText}";
    }
}
