<?php

namespace App\Services\Finance;

use App\Models\Discount;
use App\Models\FeeStructure;
use App\Models\Payment;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentDiscount;
use App\Models\StudentFee;
use App\Models\User;
use App\Notifications\NewBillingStatementPush;
use App\Services\AuditLogger;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class FeeAssessmentManager
{
    public function __construct(
        protected ?InstallmentPlanManager $installmentManager = null
    ) {
        $this->installmentManager = $this->installmentManager ?: new InstallmentPlanManager();
    }

    /**
     * Authoritatively assess matching fee structures to a specific student.
     * Enforces itemized fees, discount evaluations, idempotency, and schedule syncing.
     */
    public function assessStudent(Student $student, ?int $schoolYearId = null, bool $previewOnly = false, bool $silent = false): array
    {
        $activeCurrentYearId = SchoolYear::where('is_current', true)->value('id');
        $schoolYearId = $schoolYearId 
            ?: $activeCurrentYearId
            ?: ($student->school_year_id 
                ?: SchoolYear::orderByDesc('start_date')->value('id'));

        if (!$schoolYearId) {
            return [
                'success' => false,
                'message' => 'No active school year found to assess fees.',
                'created' => 0,
                'fees'    => collect(),
            ];
        }

        // 1. Retrieve configured fee templates for student's current/active grade level or universal levels
        $enrollmentGrade = $student->enrollments()
            ->where('school_year_id', $schoolYearId)
            ->value('grade_level');
        $effectiveGrade = $enrollmentGrade ?: $student->grade_level;
        $gradeAliases = static::getGradeAliases($effectiveGrade);

        $feeStructures = FeeStructure::where('school_year_id', $schoolYearId)
            ->where(function ($q) {
                $q->where('is_active', true)
                  ->orWhereNull('is_active');
            })
            ->where(function ($q) use ($gradeAliases) {
                $q->whereIn('grade_level', $gradeAliases)
                  ->orWhere('grade_level', 'All')
                  ->orWhere('grade_level', 'All Levels');
            })
            ->get();

        if ($feeStructures->isEmpty()) {
            if (!$previewOnly && !empty($gradeAliases)) {
                DB::transaction(function () use ($student, $schoolYearId, $gradeAliases) {
                    $pruneResult = $this->pruneStaleGradeFees($student, $schoolYearId, $gradeAliases);
                    if ($pruneResult['removed_count'] > 0 && $this->installmentManager) {
                        $this->installmentManager->syncPlanWithAssessments($student, $schoolYearId);
                    }
                });
            }

            return [
                'success' => false,
                'message' => "No fee templates defined for {$effectiveGrade} in this academic year.",
                'created' => 0,
                'fees'    => collect(),
            ];
        }

        // Preview Mode
        if ($previewOnly) {
            $previewFees = $feeStructures->map(function ($fee) use ($student, $schoolYearId) {
                return [
                    'student_id'       => $student->id,
                    'fee_structure_id' => $fee->id,
                    'name'             => $fee->name,
                    'fee_type'         => $fee->fee_type,
                    'total_amount'     => (float) $fee->amount,
                ];
            });

            return [
                'success' => true,
                'message' => "Preview: {$previewFees->count()} fee(s) eligible for assessment.",
                'created' => $previewFees->count(),
                'fees'    => $previewFees,
            ];
        }

        $createdFees = collect();

        DB::transaction(function () use ($student, $schoolYearId, $feeStructures, $gradeAliases, &$createdFees) {
            // Remove unallocated fees from any previous grade level before assessing the current grade
            if (!empty($gradeAliases)) {
                $this->pruneStaleGradeFees($student, $schoolYearId, $gradeAliases);
            }

            // Assess each fee item idempotently
            foreach ($feeStructures as $fee) {
                if ($fee->amount <= 0) {
                    continue; // Do not generate zero-amount fee entries
                }

                $existing = StudentFee::where('student_id', $student->id)
                    ->where('fee_structure_id', $fee->id)
                    ->where('school_year_id', $schoolYearId)
                    ->first();

                if (!$existing) {
                    $newFee = StudentFee::create([
                        'student_id'       => $student->id,
                        'fee_structure_id' => $fee->id,
                        'school_year_id'   => $schoolYearId,
                        'total_amount'     => $fee->amount,
                        'amount_paid'      => 0.00,
                        'balance'          => $fee->amount,
                        'status'           => 'unpaid',
                        'due_date'         => null,
                    ]);
                    $createdFees->push($newFee);
                } else {
                    // Authoritative sync: update total_amount if fee structure amount changed
                    if ((float) $existing->total_amount !== (float) $fee->amount) {
                        $existing->total_amount = $fee->amount;
                        $existing->save();
                    }
                    // Authoritatively sync paid amount and balance from actual allocations
                    $existing->recalculateFromAllocations();
                }
            }

            // Apply any active approved discounts for this student
            $this->reapplyApprovedDiscounts($student, $schoolYearId);

            // Re-sync installment plan
            if ($this->installmentManager) {
                $this->installmentManager->syncPlanWithAssessments($student, $schoolYearId);
            }
        });

        if ($createdFees->isNotEmpty() && !$silent) {
            if (class_exists(AuditLogger::class)) {
                AuditLogger::log('FEE_ASSESSED', "Assessed {$createdFees->count()} fee(s) to {$student->full_name}.", [
                    'student_id'     => $student->id,
                    'school_year_id' => $schoolYearId,
                    'fee_count'      => $createdFees->count(),
                ]);
            }

            try {
                $student->loadMissing('user');
                $studentName = $student->full_name ?: 'Learner';
                $linkedParents = $student->parents()->with('user')->get();
                foreach ($linkedParents as $parentRecord) {
                    if ($parentRecord->user && $parentRecord->user->pushSubscriptions()->exists()) {
                        $parentRecord->user->notify(new NewBillingStatementPush(
                            $studentName,
                            route('parent.payments.index', ['student_id' => $student->id], false)
                        ));
                    }
                }

                if ($student->user && $student->user->pushSubscriptions()->exists()) {
                    $student->user->notify(new NewBillingStatementPush(
                        $studentName,
                        route('student.payments.index', [], false)
                    ));
                }
            } catch (\Throwable $e) {
                Log::warning("Billing statement web push dispatch failed: " . $e->getMessage());
            }
        }

        return [
            'success' => true,
            'message' => "Successfully assessed {$createdFees->count()} fee(s) to {$student->full_name}.",
            'created' => $createdFees->count(),
            'fees'    => $createdFees,
        ];
    }

    /**
     * Apply a formal discount policy to a student.
     */
    public function applyStudentDiscountPolicy(
        Student $student,
        Discount $discount,
        int $schoolYearId,
        User $actor,
        ?string $remarks = null,
        bool $forceAllowMultiple = false
    ): array {
        // 1. Eligibility Check: Grade Level
        if ($discount->applicable_grade_level && !in_array($discount->applicable_grade_level, ['All', 'All Levels'], true)) {
            $discountAliases = static::getGradeAliases($discount->applicable_grade_level);
            $studentAliases = static::getGradeAliases($student->grade_level);
            if (empty(array_intersect($discountAliases, $studentAliases))) {
                return [
                    'success' => false,
                    'message' => "Student's grade level ({$student->grade_level}) is not eligible for this discount (requires {$discount->applicable_grade_level}).",
                ];
            }
        }

        // 2. Combinability Check
        if (!$forceAllowMultiple && !$discount->is_combinable) {
            $hasExisting = StudentDiscount::where('student_id', $student->id)
                ->where('school_year_id', $schoolYearId)
                ->where('status', StudentDiscount::STATUS_APPROVED)
                ->where('discount_id', '!=', $discount->id)
                ->exists();

            if ($hasExisting) {
                return [
                    'success' => false,
                    'message' => "Discount policy '{$discount->name}' cannot be combined with existing approved discounts for this student.",
                ];
            }
        }

        // 3. Compute discount amount against applicable fee category
        // Strictly exclude non-discountable fees (e.g. Books, worktexts) under all circumstances
        $feesQuery = StudentFee::with('feeStructure')
            ->where('student_id', $student->id)
            ->where('school_year_id', $schoolYearId)
            ->whereDoesntHave('feeStructure', function ($q) {
                $q->whereRaw('LOWER(fee_type) IN (?, ?)', ['book', 'books'])
                  ->orWhereRaw('LOWER(name) LIKE ?', ['%book%'])
                  ->orWhereRaw('LOWER(name) LIKE ?', ['%textbook%'])
                  ->orWhereRaw('LOWER(name) LIKE ?', ['%worktext%']);
            });

        $rawCategories = array_filter(array_map('trim', explode(',', strtolower($discount->applies_to_category ?? ''))));
        $isAll = empty($rawCategories) || in_array('all', $rawCategories, true) || in_array('total', $rawCategories, true);

        if (!$isAll) {
            $feesQuery->whereHas('feeStructure', function ($q) use ($rawCategories) {
                $q->where(function ($subQ) use ($rawCategories) {
                    foreach ($rawCategories as $cat) {
                        $isTuition = str_contains($cat, 'tuition');
                        $isOsf = str_contains($cat, 'osf') || str_contains($cat, 'other');

                        $subQ->orWhereRaw('LOWER(fee_type) = ?', [$cat])
                             ->orWhereRaw('LOWER(name) LIKE ?', ["%{$cat}%"]);

                        if ($isTuition) {
                            $subQ->orWhereRaw('LOWER(fee_type) = ?', ['tuition'])
                                 ->orWhereRaw('LOWER(name) LIKE ?', ['%tuition%']);
                        }
                        if ($isOsf) {
                            $subQ->orWhereRaw('LOWER(fee_type) = ?', ['osf'])
                                 ->orWhereRaw('LOWER(name) LIKE ?', ['%other school%'])
                                 ->orWhereRaw('LOWER(name) LIKE ?', ['%osf%']);
                        }
                    }
                });
            });
        }

        $eligibleFees = $feesQuery->get();
        if ($eligibleFees->isEmpty()) {
            return [
                'success' => false,
                'message' => "No assessed fee records found matching category '{$discount->applies_to_category}' for this student.",
            ];
        }

        $baseAmount = (float) $eligibleFees->sum('total_amount');
        $calculatedDiscount = $discount->computeAmount($baseAmount);

        return DB::transaction(function () use (
            $student,
            $discount,
            $schoolYearId,
            $actor,
            $remarks,
            $calculatedDiscount
        ) {
            // Save or update StudentDiscount
            $sd = StudentDiscount::updateOrCreate(
                [
                    'student_id'     => $student->id,
                    'discount_id'    => $discount->id,
                    'school_year_id' => $schoolYearId,
                ],
                [
                    'discount_name'     => $discount->name,
                    'discount_type'     => $discount->type,
                    'discount_value'    => $discount->amount,
                    'calculated_amount' => $calculatedDiscount,
                    'status'            => StudentDiscount::STATUS_APPROVED,
                    'approved_by'       => $actor->id,
                    'approved_at'       => now(),
                    'remarks'           => $remarks,
                ]
            );

            // Authoritatively recalculate and distribute all approved discounts across student fees
            $this->recalculateAllFeeDiscounts($student, $schoolYearId);

            if (class_exists(AuditLogger::class)) {
                AuditLogger::log('DISCOUNT_APPLIED', "Applied policy discount of ₱" . number_format($calculatedDiscount, 2) . " ({$discount->name}) to {$student->full_name}.", [
                    'student_id'  => $student->id,
                    'discount_id' => $discount->id,
                    'amount'      => $calculatedDiscount,
                ]);
            }

            return [
                'success' => true,
                'message' => "Successfully applied '{$discount->name}' (₱" . number_format($calculatedDiscount, 2) . ") to {$student->full_name}.",
                'record'  => $sd,
                'amount'  => $calculatedDiscount,
            ];
        });
    }

    /**
     * Authoritative distribution of all approved student discounts across fee structures.
     * Supports multiple concurrent combinable discounts (e.g. Sibling + Early Bird + Scholarship).
     */
    public function recalculateAllFeeDiscounts(Student $student, int $schoolYearId): void
    {
        $fees = StudentFee::with('feeStructure')
            ->where('student_id', $student->id)
            ->where('school_year_id', $schoolYearId)
            ->get();

        $approvedDiscounts = StudentDiscount::with('discount')
            ->where('student_id', $student->id)
            ->where('school_year_id', $schoolYearId)
            ->where('status', StudentDiscount::STATUS_APPROVED)
            ->get();

        $feeDiscounts = [];
        $feeDiscNames = [];
        foreach ($fees as $fee) {
            $feeDiscounts[$fee->id] = 0.00;
            $feeDiscNames[$fee->id] = [];
        }

        foreach ($approvedDiscounts as $sd) {
            $discount = $sd->discount;
            if (!$discount) {
                continue;
            }

            $rawCategories = array_filter(array_map('trim', explode(',', strtolower($discount->applies_to_category ?? ''))));
            $isAll = empty($rawCategories) || in_array('all', $rawCategories, true) || in_array('total', $rawCategories, true);

            $eligibleFees = $fees->filter(function ($fee) use ($rawCategories, $isAll) {
                // Strictly exclude Books and instructional workbooks from receiving discounts
                if (static::isNonDiscountableFee($fee)) {
                    return false;
                }

                if ($isAll) {
                    return true;
                }
                $feeType = strtolower($fee->feeStructure?->fee_type ?? '');
                $feeName = strtolower($fee->feeStructure?->name ?? '');

                foreach ($rawCategories as $cat) {
                    if ($cat === $feeType || str_contains($feeName, $cat)) {
                        return true;
                    }
                    if (str_contains($cat, 'tuition') && (str_contains($feeType, 'tuition') || str_contains($feeName, 'tuition'))) {
                        return true;
                    }
                    if ((str_contains($cat, 'osf') || str_contains($cat, 'other')) && (str_contains($feeType, 'osf') || str_contains($feeName, 'other') || str_contains($feeName, 'osf'))) {
                        return true;
                    }
                }
                return false;
            });

            $remainingDisc = (float) $sd->calculated_amount;
            foreach ($eligibleFees as $fee) {
                if ($remainingDisc <= 0) {
                    break;
                }
                $availableCap = max(0.00, (float) $fee->total_amount - $feeDiscounts[$fee->id]);
                $applyToThis = min($remainingDisc, $availableCap);
                if ($applyToThis > 0) {
                    $feeDiscounts[$fee->id] += $applyToThis;
                    $feeDiscNames[$fee->id][] = $discount->name;
                    $remainingDisc -= $applyToThis;
                }
            }
        }

        foreach ($fees as $fee) {
            $fee->discount_amount = round($feeDiscounts[$fee->id], 2);
            $fee->discount_type = !empty($feeDiscNames[$fee->id]) ? implode(', ', array_unique($feeDiscNames[$fee->id])) : null;
            $fee->discount_remarks = !empty($feeDiscNames[$fee->id]) ? implode('; ', array_unique($feeDiscNames[$fee->id])) : null;
            $fee->save();
            $fee->recalculateFromAllocations();
        }

        if ($this->installmentManager) {
            $this->installmentManager->syncPlanWithAssessments($student, $schoolYearId);
        }
    }

    /**
     * Remove an applied student discount and recompute balances.
     */
    public function removeStudentDiscount(StudentDiscount $sd, User $actor): void
    {
        DB::transaction(function () use ($sd, $actor) {
            $student = $sd->student;
            $schoolYearId = $sd->school_year_id;
            $discName = $sd->discount_name;
            $discCode = $sd->discount?->code;

            $sd->delete();

            // Recalculate remaining fee discounts authoritatively
            $this->recalculateAllFeeDiscounts($student, $schoolYearId);

            // Update student and enrollment discount_code string to remove this code
            if ($student && !empty($discCode) && !empty($student->discount_code)) {
                $codes = array_filter(array_map('trim', explode(',', $student->discount_code)));
                $remainingCodes = array_filter($codes, fn($c) => strtoupper($c) !== strtoupper($discCode));
                $newCodeString = !empty($remainingCodes) ? implode(', ', $remainingCodes) : null;
                $student->discount_code = $newCodeString;
                $student->save();

                $student->enrollments()
                    ->where('school_year_id', $schoolYearId)
                    ->update(['discount_code' => $newCodeString]);
            }

            if (class_exists(AuditLogger::class)) {
                AuditLogger::log('DISCOUNT_REVOKED', "Revoked discount '{$discName}' from {$student->full_name}.", [
                    'student_id' => $student->id,
                    'actor_id'   => $actor->id,
                ]);
            }
        });
    }

    /**
     * Authoritatively reassess all fee structures, apply/update discount code policies,
     * recalculate net fee balances, and re-sync installment amortization schedules.
     */
    public function reassessStudentFinancials(
        Student $student,
        ?int $schoolYearId = null,
        ?string $discountCode = null,
        ?User $actor = null
    ): array {
        $activeCurrentYearId = SchoolYear::where('is_current', true)->value('id');
        $schoolYearId = $schoolYearId 
            ?: $activeCurrentYearId
            ?: ($student->school_year_id 
                ?: SchoolYear::orderByDesc('start_date')->value('id'));

        $actor = $actor ?: (auth()->user() ?: User::where('role', 'admin')->first() ?: User::first());

        return DB::transaction(function () use ($student, $schoolYearId, $discountCode, $actor) {
            // 1. If discountCode is explicitly passed (even null/empty), update student and enrollment pointers
            if ($discountCode !== null) {
                $cleanCodes = array_values(array_filter(array_map('trim', explode(',', $discountCode))));
                $cleanCodeString = !empty($cleanCodes) ? implode(', ', array_map('strtoupper', $cleanCodes)) : null;
                $oldCode = $student->discount_code;

                $student->discount_code = $cleanCodeString;
                $student->save();

                $student->enrollments()
                    ->where('school_year_id', $schoolYearId)
                    ->update(['discount_code' => $cleanCodeString]);

                // If code was cleared/removed OR changed to a different code, revoke prior student discounts
                $newUpperCodes = array_map('strtoupper', $cleanCodes);
                $existingDiscounts = StudentDiscount::with('discount')
                    ->where('student_id', $student->id)
                    ->where('school_year_id', $schoolYearId)
                    ->get();

                foreach ($existingDiscounts as $sd) {
                    $code = strtoupper($sd->discount?->code ?? '');
                    if (!in_array($code, $newUpperCodes, true)) {
                        $this->removeStudentDiscount($sd, $actor);
                    }
                }
            }

            // 2. Assess base fee structures for student's grade level
            $assessResult = $this->assessStudent($student, $schoolYearId);

            // 3. Resolve active discount code(s) (supports multiple comma-separated codes)
            $activeCode = $student->discount_code 
                ?: $student->enrollments()->where('school_year_id', $schoolYearId)->value('discount_code');

            $discountsApplied = [];
            if (!empty($activeCode)) {
                $codesToApply = array_values(array_filter(array_map('trim', explode(',', $activeCode))));
                foreach ($codesToApply as $c) {
                    $discount = Discount::whereRaw('UPPER(code) = ?', [strtoupper($c)])->where('is_active', true)->first();
                    if ($discount) {
                        $policyRes = $this->applyStudentDiscountPolicy(
                            $student,
                            $discount,
                            $schoolYearId,
                            $actor,
                            "Applied via SIS Registration Code: {$discount->code}",
                            true // forceAllowMultiple
                        );
                        if ($policyRes['success']) {
                            $discountsApplied[] = $policyRes;
                        }
                    }
                }
            }

            // 4. Force re-sync installment plan
            if ($this->installmentManager) {
                $this->installmentManager->syncPlanWithAssessments($student, $schoolYearId);
            }

            $totalNet = StudentFee::where('student_id', $student->id)
                ->where('school_year_id', $schoolYearId)
                ->get()
                ->sum(fn($f) => $f->net_amount);

            $totalBalance = StudentFee::where('student_id', $student->id)
                ->where('school_year_id', $schoolYearId)
                ->sum('balance');

            return [
                'success'           => true,
                'student_id'        => $student->id,
                'discount_code'     => $activeCode,
                'discounts_applied' => $discountsApplied,
                'discount_applied'  => $discountsApplied[0] ?? null,
                'total_net'         => $totalNet,
                'total_balance'     => $totalBalance,
                'message'           => "Financial assessment for {$student->full_name} completed. Net Total: ₱" . number_format($totalNet, 2),
            ];
        });
    }

    /**
     * Internal helper to re-apply any approved student discounts.
     */
    protected function reapplyApprovedDiscounts(Student $student, int $schoolYearId): void
    {
        // If student has discount_code(s) on profile or enrollment, ensure policy is applied
        $discountCode = $student->discount_code ?: $student->enrollments()->where('school_year_id', $schoolYearId)->value('discount_code');
        if (!empty($discountCode)) {
            $codes = array_values(array_filter(array_map('trim', explode(',', $discountCode))));
            foreach ($codes as $c) {
                $discount = Discount::whereRaw('UPPER(code) = ?', [strtoupper($c)])->where('is_active', true)->first();
                if ($discount) {
                    $actor = auth()->user() ?: User::where('role', 'admin')->first() ?: User::first();
                    $this->applyStudentDiscountPolicy($student, $discount, $schoolYearId, $actor, "Applied via SIS Registration Code: {$discount->code}", true);
                }
            }
        }

        $approvedDiscounts = StudentDiscount::with(['discount', 'approver'])
            ->where('student_id', $student->id)
            ->where('school_year_id', $schoolYearId)
            ->where('status', StudentDiscount::STATUS_APPROVED)
            ->get();

        foreach ($approvedDiscounts as $sd) {
            if ($sd->discount) {
                $this->applyStudentDiscountPolicy(
                    $student,
                    $sd->discount,
                    $schoolYearId,
                    $sd->approver ?: (auth()->user() ?: User::first()),
                    $sd->remarks,
                    true
                );
            }
        }
    }

    /**
     * Remove unallocated student fee rows belonging to a previous/different grade level
     * in the target school year while preserving any rows with payment records attached.
     *
     * @return array{removed_count: int, preserved_paid_count: int}
     */
    protected function pruneStaleGradeFees(Student $student, int $schoolYearId, array $gradeAliases): array
    {
        $allowedGrades = array_map('strtolower', array_merge($gradeAliases, ['All', 'All Levels']));

        $existingFees = StudentFee::with('feeStructure')
            ->where('student_id', $student->id)
            ->where('school_year_id', $schoolYearId)
            ->get();

        $removedCount = 0;
        $preservedPaidCount = 0;

        foreach ($existingFees as $existingFee) {
            $structureGrade = strtolower(trim((string) ($existingFee->feeStructure?->grade_level ?? '')));

            // Keep fee rows belonging to the active grade aliases or universal fee levels
            if ($structureGrade === '' || in_array($structureGrade, $allowedGrades, true)) {
                continue;
            }

            $hasLinkedPayments = (float) $existingFee->amount_paid > 0.0
                || $existingFee->allocations()->exists()
                || Payment::where('student_fee_id', $existingFee->id)->exists();

            if ($hasLinkedPayments) {
                $preservedPaidCount++;
                continue;
            }

            $existingFee->delete();
            $removedCount++;
        }

        if ($removedCount > 0 && class_exists(AuditLogger::class)) {
            AuditLogger::log('STALE_GRADE_FEES_PRUNED', "Removed {$removedCount} stale previous-grade fee assessment(s) for {$student->full_name}.", [
                'student_id'           => $student->id,
                'school_year_id'       => $schoolYearId,
                'removed_count'        => $removedCount,
                'preserved_paid_count' => $preservedPaidCount,
                'target_grade_aliases' => $gradeAliases,
            ]);
        }

        return [
            'removed_count'        => $removedCount,
            'preserved_paid_count' => $preservedPaidCount,
        ];
    }

    /**
     * Resolve grade level aliases for queries and comparisons (e.g. 'Kinder' vs 'Kindergarten').
     */
    public static function getGradeAliases(?string $gradeLevel): array
    {
        if (empty($gradeLevel)) {
            return [];
        }

        $trimmed = trim($gradeLevel);
        if (in_array(strtolower($trimmed), ['kinder', 'kindergarten'], true)) {
            return ['Kinder', 'Kindergarten'];
        }

        return [$trimmed];
    }

    /**
     * Determine if a fee item is strictly exempt from discount deductions (e.g. Books, worktexts).
     */
    public static function isNonDiscountableFee($fee): bool
    {
        $type = strtolower($fee instanceof StudentFee ? ($fee->feeStructure?->fee_type ?? '') : ($fee->fee_type ?? ''));
        $name = strtolower($fee instanceof StudentFee ? ($fee->feeStructure?->name ?? '') : ($fee->name ?? ''));

        return $type === 'book' || $type === 'books' || str_contains($name, 'book') || str_contains($name, 'textbook') || str_contains($name, 'worktext');
    }

    /**
     * Batch assess fees to all students enrolled in a specific grade level.
     */
    public function batchAssessGradeLevel(string $gradeLevel, ?int $schoolYearId = null, bool $previewOnly = false): array
    {
        $schoolYearId = $schoolYearId ?: SchoolYear::where('is_current', true)->value('id');
        $gradeAliases = static::getGradeAliases($gradeLevel);

        $students = Student::whereIn('grade_level', $gradeAliases)
            ->where(function ($q) {
                $q->whereIn('enrollment_status', ['enrolled', 'pending'])
                  ->orWhereNull('enrollment_status');
            })
            ->get();

        if ($previewOnly) {
            $feeCount = FeeStructure::where('school_year_id', $schoolYearId)
                ->where(function ($q) use ($gradeAliases) {
                    $q->whereIn('grade_level', $gradeAliases)
                      ->orWhere('grade_level', 'All')
                      ->orWhere('grade_level', 'All Levels');
                })
                ->where(fn($q) => $q->where('is_active', true)->orWhereNull('is_active'))
                ->count();

            $totalProposed = FeeStructure::where('school_year_id', $schoolYearId)
                ->where(function ($q) use ($gradeAliases) {
                    $q->whereIn('grade_level', $gradeAliases)
                      ->orWhere('grade_level', 'All')
                      ->orWhere('grade_level', 'All Levels');
                })
                ->where(fn($q) => $q->where('is_active', true)->orWhereNull('is_active'))
                ->sum('amount');

            return [
                'success'           => true,
                'is_preview'        => true,
                'students_count'    => $students->count(),
                'fee_templates'     => $feeCount,
                'estimated_total'   => round($totalProposed * $students->count(), 2),
                'students'          => $students->map(fn($s) => [
                    'id'             => $s->id,
                    'student_number' => $s->student_number,
                    'name'           => $s->full_name,
                    'grade_level'    => $s->grade_level,
                ]),
            ];
        }

        $studentsAssessed = 0;
        $totalFeesCreated = 0;

        foreach ($students as $student) {
            $result = $this->assessStudent($student, $schoolYearId);
            if (!empty($result['created'])) {
                $studentsAssessed++;
                $totalFeesCreated += $result['created'];
            }
        }

        return [
            'success'           => true,
            'students_assessed' => $studentsAssessed,
            'fees_created'      => $totalFeesCreated,
            'message'           => "Batch assessment complete: {$totalFeesCreated} fee ledger entries generated across {$studentsAssessed} student(s) in {$gradeLevel}.",
        ];
    }

    /**
     * Batch assess fees to all enrolled students across all grade levels.
     */
    public function batchAssessAllEnrolled(?int $schoolYearId = null, bool $previewOnly = false): array
    {
        $schoolYearId = $schoolYearId ?: SchoolYear::where('is_current', true)->value('id');
        $students = Student::whereIn('enrollment_status', ['enrolled', 'pending'])->get();

        if ($previewOnly) {
            return [
                'success'        => true,
                'is_preview'     => true,
                'students_count' => $students->count(),
            ];
        }

        $studentsAssessed = 0;
        $totalFeesCreated = 0;

        foreach ($students as $student) {
            $result = $this->assessStudent($student, $schoolYearId);
            if (!empty($result['created'])) {
                $studentsAssessed++;
                $totalFeesCreated += $result['created'];
            }
        }

        return [
            'success'           => true,
            'students_assessed' => $studentsAssessed,
            'fees_created'      => $totalFeesCreated,
            'message'           => "Assessed {$totalFeesCreated} fee item(s) across {$studentsAssessed} enrolled students.",
        ];
    }

    /**
     * Apply an authorized discount to a specific student fee (direct adjustment).
     */
    public function applyDiscount(StudentFee $fee, float $discountAmount, string $type, ?string $remarks = null): void
    {
        DB::transaction(function () use ($fee, $discountAmount, $type, $remarks) {
            $fee->discount_amount = max(0.00, round($discountAmount, 2));
            $fee->discount_type = $type;
            $fee->discount_remarks = $remarks;
            $fee->save();

            $fee->recalculateFromAllocations();

            if ($this->installmentManager && $fee->student) {
                $this->installmentManager->syncPlanWithAssessments($fee->student, $fee->school_year_id);
            }

            if (class_exists(AuditLogger::class)) {
                AuditLogger::log('DISCOUNT_APPLIED', "Applied direct discount of ₱" . number_format($discountAmount, 2) . " ({$type}) to Fee #{$fee->id}.", [
                    'student_fee_id'  => $fee->id,
                    'student_id'      => $fee->student_id,
                    'discount_amount' => $discountAmount,
                    'discount_type'   => $type,
                    'remarks'         => $remarks,
                ]);
            }
        });
    }

    /**
     * Apply an authorized financial adjustment (charge or reduction) to a student fee.
     */
    public function applyAdjustment(StudentFee $fee, float $adjustmentAmount, ?string $remarks = null): void
    {
        DB::transaction(function () use ($fee, $adjustmentAmount, $remarks) {
            $fee->adjustment_amount = round($adjustmentAmount, 2);
            $fee->adjustment_remarks = $remarks;
            $fee->save();

            $fee->recalculateFromAllocations();

            if ($this->installmentManager && $fee->student) {
                $this->installmentManager->syncPlanWithAssessments($fee->student, $fee->school_year_id);
            }

            if (class_exists(AuditLogger::class)) {
                AuditLogger::log('ADJUSTMENT_APPLIED', "Applied fee adjustment of ₱" . number_format($adjustmentAmount, 2) . " to Fee #{$fee->id}.", [
                    'student_fee_id'    => $fee->id,
                    'student_id'        => $fee->student_id,
                    'adjustment_amount' => $adjustmentAmount,
                    'remarks'           => $remarks,
                ]);
            }
        });
    }

    /**
     * Authoritatively synchronize a FeeStructure amount or specification update across all existing StudentFee records.
     * Recalculates net amount, remaining balance, and status while preserving all historical payment allocations.
     * Re-syncs installment schedules and writes an immutable audit trail.
     *
     * @param FeeStructure $fee
     * @param float $oldAmount
     * @param float $newAmount
     * @return int Count of synchronized student fee records
     */
    public function syncFeeStructureUpdate(FeeStructure $fee, float $oldAmount, float $newAmount): int
    {
        return DB::transaction(function () use ($fee, $oldAmount, $newAmount) {
            $studentFees = StudentFee::with(['student', 'allocations'])
                ->where('fee_structure_id', $fee->id)
                ->get();

            if ($studentFees->isEmpty()) {
                return 0;
            }

            $syncedCount = 0;
            $newAmountRounded = round($newAmount, 2);

            foreach ($studentFees as $sf) {
                $sf->total_amount = $newAmountRounded;
                
                // Calculate net amount considering approved discounts & adjustments
                $discountAmt = (float) $sf->discount_amount;
                $adjustmentAmt = (float) $sf->adjustment_amount;
                $netAmount = max(0.00, round($newAmountRounded - $discountAmt + $adjustmentAmt, 2));

                // Recalculate amount paid authoritatively from posted allocations (or existing amount_paid fallback)
                $postedAllocationsPaid = (float) $sf->allocations()
                    ->whereHas('payment', function ($q) {
                        $q->where('status', 'posted');
                    })
                    ->sum('amount');

                $amountPaid = max((float) $sf->amount_paid, $postedAllocationsPaid);
                $balance = max(0.00, round($netAmount - $amountPaid, 2));

                $status = 'unpaid';
                if ($balance <= 0.00) {
                    $status = 'paid';
                } elseif ($amountPaid > 0.00) {
                    $status = 'partial';
                }

                $sf->amount_paid = $amountPaid;
                $sf->balance = $balance;
                $sf->status = $status;
                $sf->save();

                // Re-sync 10-month installment plan if applicable
                if ($this->installmentManager && $sf->student) {
                    try {
                        $this->installmentManager->syncPlanWithAssessments($sf->student, $sf->school_year_id);
                    } catch (\Throwable $e) {
                        // Suppress individual installment sync failures
                    }
                }

                $syncedCount++;
            }

            if (class_exists(AuditLogger::class)) {
                AuditLogger::log('FEE_STRUCTURE_SYNCED', "Synchronized FeeStructure '{$fee->name}' (ID: {$fee->id}) amount update from ₱" . number_format($oldAmount, 2) . " to ₱" . number_format($newAmount, 2) . " across {$syncedCount} student fee account(s).", [
                    'fee_structure_id' => $fee->id,
                    'old_amount'       => $oldAmount,
                    'new_amount'       => $newAmount,
                    'synced_count'     => $syncedCount,
                ]);
            }

            return $syncedCount;
        });
    }
}
