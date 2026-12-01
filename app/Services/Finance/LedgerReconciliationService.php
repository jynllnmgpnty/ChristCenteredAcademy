<?php

namespace App\Services\Finance;

use App\Models\Payment;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\StudentInstallment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class LedgerReconciliationService
{
    /**
     * Compute authoritative itemized ledger and derived balances for a student.
     *
     * @param Student $student
     * @param int|null $schoolYearId
     * @return array
     */
    public function getStudentLedger(Student $student, ?int $schoolYearId = null): array
    {
        $schoolYearId = $schoolYearId ?: ($student->school_year_id ?: SchoolYear::where('is_current', true)->value('id'));

        // 1. Assessed Fees query
        $feesQuery = StudentFee::with('feeStructure')
            ->where('student_id', $student->id);

        if ($schoolYearId) {
            $feesQuery->where('school_year_id', $schoolYearId);
        }

        $fees = $feesQuery->get();

        // 2. Computed Assessments
        $totalGrossAssessed = 0.00;
        $totalDiscounts     = 0.00;
        $totalAdjustments   = 0.00;
        $itemizedFees       = [];

        foreach ($fees as $fee) {
            $gross = (float) $fee->total_amount;
            $disc  = (float) $fee->discount_amount;
            $adj   = (float) $fee->adjustment_amount;
            $net   = max(0.00, round($gross - $disc + $adj, 2));

            $totalGrossAssessed += $gross;
            $totalDiscounts     += $disc;
            $totalAdjustments   += $adj;

            $itemizedFees[] = [
                'id'                 => $fee->id,
                'name'               => $fee->feeStructure?->name ?? 'Fee Item',
                'fee_type'           => $fee->feeStructure?->fee_type ?? 'OSF',
                'gross_amount'       => $gross,
                'discount_amount'    => $disc,
                'discount_type'      => $fee->discount_type,
                'discount_remarks'   => $fee->discount_remarks,
                'adjustment_amount'  => $adj,
                'adjustment_remarks' => $fee->adjustment_remarks,
                'net_amount'         => $net,
                'amount_paid'        => (float) $fee->amount_paid,
                'balance'            => (float) $fee->balance,
                'status'             => $fee->status,
                'due_date'           => $fee->due_date?->toDateString(),
            ];
        }

        $totalNetAssessed = max(0.00, round($totalGrossAssessed - $totalDiscounts + $totalAdjustments, 2));

        // 3. Transactions query
        $paymentsQuery = Payment::with('allocations.studentFee.feeStructure')
            ->where('student_id', $student->id);

        if ($schoolYearId) {
            $paymentsQuery->where(function ($q) use ($schoolYearId) {
                $q->whereHas('allocations.studentFee', function ($fq) use ($schoolYearId) {
                    $fq->where('school_year_id', $schoolYearId);
                })->orWhereHas('studentFee', function ($fq) use ($schoolYearId) {
                    $fq->where('school_year_id', $schoolYearId);
                });
            });
        }

        $allPayments = $paymentsQuery->orderBy('payment_date', 'asc')->orderBy('id', 'asc')->get();

        $postedPayments  = $allPayments->where('status', Payment::STATUS_POSTED);
        $voidedPayments  = $allPayments->whereIn('status', [Payment::STATUS_VOIDED, Payment::STATUS_REVERSED]);
        $pendingPayments = $allPayments->where('status', Payment::STATUS_PENDING_VERIFICATION);

        $totalPostedCollections = round((float) $postedPayments->sum('amount'), 2);
        $totalPendingAmount     = round((float) $pendingPayments->sum('amount'), 2);
        $totalVoidedAmount      = round((float) $voidedPayments->sum('amount'), 2);

        // 4. Authoritative Remaining Balance
        $authoritativeBalance = max(0.00, round($totalNetAssessed - $totalPostedCollections, 2));

        // 5. Installments schedule
        $installmentsQuery = StudentInstallment::where('student_id', $student->id);
        if ($schoolYearId) {
            $installmentsQuery->where('school_year_id', $schoolYearId);
        }
        $installments = $installmentsQuery->orderBy('installment_number', 'asc')->get();

        return [
            'student_id'            => $student->id,
            'student_name'          => $student->full_name,
            'student_number'        => $student->student_number,
            'school_year_id'        => $schoolYearId,
            'total_gross_assessed'  => $totalGrossAssessed,
            'total_discounts'       => $totalDiscounts,
            'total_adjustments'     => $totalAdjustments,
            'total_net_assessed'    => $totalNetAssessed,
            'total_posted_paid'     => $totalPostedCollections,
            'total_pending_amount'  => $totalPendingAmount,
            'total_voided_amount'   => $totalVoidedAmount,
            'outstanding_balance'   => $authoritativeBalance,
            'is_fully_settled'      => ($authoritativeBalance <= 0.00 && $totalNetAssessed > 0),
            'fees'                  => $itemizedFees,
            'posted_payments'       => $postedPayments->values(),
            'voided_payments'       => $voidedPayments->values(),
            'pending_payments'      => $pendingPayments->values(),
            'installments'          => $installments,
        ];
    }

    /**
     * Authoritative Single Source of Truth for Institutional Dashboard Metrics.
     * Reusable across Admin Dashboard, BillingController, FinancialAnalytics, and Reports.
     *
     * @param int|null $schoolYearId
     * @return array
     */
    public function getDashboardMetrics(?int $schoolYearId = null): array
    {
        $schoolYearId = $schoolYearId ?: SchoolYear::where('is_current', true)->value('id');

        $feesQuery = StudentFee::query();
        $paymentsQuery = Payment::query();

        if ($schoolYearId) {
            $feesQuery->where('school_year_id', $schoolYearId);
            $paymentsQuery->where(function ($q) use ($schoolYearId) {
                $q->whereHas('studentFee', fn($fq) => $fq->where('school_year_id', $schoolYearId))
                  ->orWhereHas('allocations.studentFee', fn($fq) => $fq->where('school_year_id', $schoolYearId));
            });
        }

        $grossAssessed = (float) (clone $feesQuery)->sum('total_amount');
        $discounts     = (float) (clone $feesQuery)->sum('discount_amount');
        $adjustments   = (float) (clone $feesQuery)->sum('adjustment_amount');
        $netAssessed   = max(0.00, round($grossAssessed - $discounts + $adjustments, 2));

        $totalCollected = (float) (clone $paymentsQuery)->where('status', Payment::STATUS_POSTED)->sum('amount');
        $pendingAmount  = (float) (clone $paymentsQuery)->where('status', Payment::STATUS_PENDING_VERIFICATION)->sum('amount');
        $voidedAmount   = (float) (clone $paymentsQuery)->whereIn('status', [Payment::STATUS_VOIDED, Payment::STATUS_REVERSED])->sum('amount');

        // Authoritative Outstanding Balance
        $outstandingBalance = max(0.00, round($netAssessed - $totalCollected, 2));

        // Collection Rate
        $collectionRate = $netAssessed > 0 ? round(($totalCollected / $netAssessed) * 100, 2) : 0.00;

        // Payment Method Breakdown
        $methodBreakdown = (clone $paymentsQuery)
            ->where('status', Payment::STATUS_POSTED)
            ->select('payment_method', DB::raw('SUM(amount) as total'), DB::raw('COUNT(*) as count'))
            ->groupBy('payment_method')
            ->pluck('total', 'payment_method')
            ->toArray();

        return [
            'school_year_id'      => $schoolYearId,
            'total_assessed'      => $grossAssessed,
            'total_discounts'     => $discounts,
            'total_adjustments'   => $adjustments,
            'net_assessed'        => $netAssessed,
            'total_collected'     => $totalCollected,
            'outstanding_balance' => $outstandingBalance,
            'collection_rate'     => $collectionRate,
            'pending_amount'      => $pendingAmount,
            'voided_amount'       => $voidedAmount,
            'cash_collections'    => (float) ($methodBreakdown['cash'] ?? 0.00),
            'gcash_collections'   => (float) ($methodBreakdown['gcash'] ?? 0.00),
            'bank_collections'    => (float) ($methodBreakdown['bank_transfer'] ?? 0.00),
            'check_collections'   => (float) ($methodBreakdown['check'] ?? 0.00),
        ];
    }

    /**
     * Generate authoritative data structure matching the school's physical Pupil's Accounting File format.
     */
    public function getPupilAccountingFile(Student $student, ?int $schoolYearId = null): array
    {
        $schoolYearId = $schoolYearId ?: ($student->school_year_id ?: SchoolYear::where('is_current', true)->value('id'));
        $sy = SchoolYear::find($schoolYearId) ?: SchoolYear::where('is_current', true)->first();

        // 1. Assessed Fees Breakdown
        $fees = StudentFee::with('feeStructure')
            ->where('student_id', $student->id)
            ->where('school_year_id', $schoolYearId)
            ->get();

        $tuitionFeeAmount = 0.00;
        $osfAmount        = 0.00;
        $activityFeeAmount= 0.00;
        $roboticsAmount   = 0.00;
        $othersAmount     = 0.00;

        foreach ($fees as $fee) {
            $name = strtolower($fee->feeStructure?->name ?? '');
            $type = strtolower($fee->feeStructure?->fee_type ?? '');
            $amt = (float) $fee->total_amount;

            if (str_contains($name, 'tuition') || $type === 'tuition') {
                $tuitionFeeAmount += $amt;
            } elseif (str_contains($name, 'activity')) {
                $activityFeeAmount += $amt;
            } elseif (str_contains($name, 'robotics')) {
                $roboticsAmount += $amt;
            } elseif (str_contains($name, 'other school fee') || str_contains($name, 'osf') || $type === 'osf') {
                $osfAmount += $amt;
            } else {
                $othersAmount += $amt;
            }
        }

        $grossAssessment = $tuitionFeeAmount + $osfAmount + $activityFeeAmount + $roboticsAmount + $othersAmount;

        // 2. Discounts
        $studentDiscounts = \App\Models\StudentDiscount::where('student_id', $student->id)
            ->where('school_year_id', $schoolYearId)
            ->where('status', \App\Models\StudentDiscount::STATUS_APPROVED)
            ->get();

        $totalDiscounts = (float) $fees->sum('discount_amount');
        if ($studentDiscounts->isNotEmpty() && $totalDiscounts <= 0) {
            $totalDiscounts = (float) $studentDiscounts->sum('calculated_amount');
        }

        $hasDiscount = $totalDiscounts > 0 || $studentDiscounts->isNotEmpty();
        $discountDescriptions = [];
        foreach ($studentDiscounts as $sd) {
            $discountDescriptions[] = $sd->discount_name ?: ($sd->discount?->name ?: 'Discount');
        }
        if (empty($discountDescriptions)) {
            foreach ($fees as $f) {
                if ($f->discount_amount > 0 && $f->discount_type) {
                    $discountDescriptions[] = "{$f->discount_type}";
                }
            }
        }
        $discountDescription = implode('; ', array_unique($discountDescriptions));

        $netAssessment = max(0.00, round($grossAssessment - $totalDiscounts, 2));

        // 3. Monthly Tuition Fee & Policy Details
        $policy = \App\Models\InstallmentPolicy::findForStudent($student, $schoolYearId);
        $monthlyTuition = null;
        if ($policy && $policy->monthly_tuition_fee) {
            $monthlyTuition = (float) $policy->monthly_tuition_fee;
        } elseif ($tuitionFeeAmount > 0) {
            $monthlyTuition = round($tuitionFeeAmount / 10, 2);
        }

        // 4. Chronological Payment Ledger & Running Balance
        $hasDocPaymentLink = Schema::hasColumn('document_requests', 'payment_id');
        $withRelations = ['allocations.studentFee.feeStructure', 'processedBy'];
        if ($hasDocPaymentLink) {
            $withRelations[] = 'documentRequests';
        }

        $payments = Payment::with($withRelations)
            ->where('student_id', $student->id)
            ->where('status', Payment::STATUS_POSTED)
            ->where(function ($q) use ($schoolYearId) {
                $q->whereHas('allocations.studentFee', fn($fq) => $fq->where('school_year_id', $schoolYearId))
                  ->orWhereHas('studentFee', fn($fq) => $fq->where('school_year_id', $schoolYearId))
                  ->orWhereNull('student_fee_id');
            })
            ->orderBy('payment_date', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $ledgerRows = [];
        $runningBalance = $netAssessment;

        foreach ($payments as $p) {
            $pTuition = 0.00;
            $pOsf     = 0.00;
            $pOthers  = 0.00;
            $periods  = [];

            if ($p->allocations->isNotEmpty()) {
                foreach ($p->allocations as $alloc) {
                    $cat = strtolower($alloc->fee_category ?? '');
                    $feeName = strtolower($alloc->studentFee?->feeStructure?->name ?? '');
                    $feeType = strtolower($alloc->studentFee?->feeStructure?->fee_type ?? '');
                    $amt = (float) $alloc->amount;

                    if ($cat === 'tuition' || str_contains($feeName, 'tuition') || $feeType === 'tuition') {
                        $pTuition += $amt;
                    } elseif ($cat === 'osf' || str_contains($feeName, 'other school fee') || str_contains($feeName, 'osf') || $feeType === 'osf') {
                        $pOsf += $amt;
                    } else {
                        $pOthers += $amt;
                    }

                    if ($alloc->period_label) {
                        $periods[] = $alloc->period_label;
                    }
                }
            } else {
                // Infer from single linked fee or payment remarks
                $feeName = strtolower($p->studentFee?->feeStructure?->name ?? '');
                $feeType = strtolower($p->studentFee?->feeStructure?->fee_type ?? '');
                $amt = (float) $p->amount;

                if (str_contains($feeName, 'tuition') || $feeType === 'tuition') {
                    $pTuition = $amt;
                } elseif (str_contains($feeName, 'osf') || $feeType === 'osf') {
                    $pOsf = $amt;
                } else {
                    $pOthers = $amt;
                }
            }

            // Running balance deduction (isolate standalone Other Payments / Document Requests from Tuition/OSF balance)
            $docFeesAmount = ($hasDocPaymentLink && $p->relationLoaded('documentRequests'))
                ? (float) $p->documentRequests->sum('fee_amount')
                : 0.00;
            $isPureOtherPayment = ($p->payment_category === Payment::CATEGORY_OTHER_PAYMENT)
                || ($p->document_request_id && $p->allocations->isEmpty() && !$p->student_fee_id);

            if ($isPureOtherPayment) {
                $pTuition = 0.00;
                $pOsf = 0.00;
                $pOthers = (float) $p->amount;
                $deductFromBalance = 0.00;
            } elseif ($docFeesAmount > 0 && $p->allocations->isNotEmpty()) {
                $pOthers += $docFeesAmount;
                $deductFromBalance = max(0.00, round((float) $p->amount - $docFeesAmount, 2));
            } else {
                $deductFromBalance = (float) $p->amount;
            }

            $runningBalance = max(0.00, round($runningBalance - $deductFromBalance, 2));

            $signature = null; // Explicitly null for physical handwritten signature by parent/cashier
            $periodStr = !empty($periods) ? implode(', ', array_unique($periods)) : ($p->remarks ?: '');

            $ledgerRows[] = [
                'payment_id'      => $p->id,
                'or_number'       => $p->or_number,
                'payment_date'    => $p->payment_date ? \Carbon\Carbon::parse($p->payment_date)->format('n-j-y') : '',
                'payment_date_full'=> $p->payment_date ? \Carbon\Carbon::parse($p->payment_date)->format('M d, Y') : '',
                'tuition_fee'     => $pTuition > 0 ? number_format($pTuition, 2) : '—',
                'tuition_raw'     => $pTuition,
                'osf'             => $pOsf > 0 ? number_format($pOsf, 2) : '—',
                'osf_raw'         => $pOsf,
                'others'          => $pOthers > 0 ? number_format($pOthers, 2) : '—',
                'others_raw'      => $pOthers,
                'balance'         => number_format($runningBalance, 2),
                'balance_raw'     => $runningBalance,
                'signature'       => null,
                'period'          => $periodStr,
                'is_full_payment' => ($runningBalance <= 0.00),
            ];
        }

        // Fill up to at least 10 rows for official paper replica
        $blankRowCount = max(0, 10 - count($ledgerRows));

        return [
            'student'              => $student,
            'school_year'          => $sy,
            'school_year_name'     => $sy ? $sy->name : '2026-2027',
            'student_name'         => "{$student->last_name}, {$student->first_name}" . ($student->middle_name ? " {$student->middle_name}" : ''),
            'student_number'       => $student->student_number,
            'grade_level'          => $student->grade_level,
            'date_enrolled'        => $student->date_enrolled ? \Carbon\Carbon::parse($student->date_enrolled)->format('F j, Y') : '—',
            'has_discount'         => $hasDiscount,
            'discount_description' => $discountDescription ?: 'None',
            'tuition_fee'          => $tuitionFeeAmount,
            'osf'                  => $osfAmount,
            'activity_fee'         => $activityFeeAmount,
            'robotics'             => $roboticsAmount,
            'others_charges'       => $othersAmount,
            'gross_assessment'     => $grossAssessment,
            'total_discounts'      => $totalDiscounts,
            'total_assessment'     => $netAssessment,
            'monthly_tuition'      => $monthlyTuition,
            'due_date'             => $policy ? "Every {$policy->due_day_of_month}th of the month" : '15th of the month',
            'current_balance'      => $runningBalance,
            'is_fully_paid'        => ($runningBalance <= 0.00 && $netAssessment > 0),
            'ledger_rows'          => $ledgerRows,
            'blank_row_count'      => $blankRowCount,
        ];
    }
}

