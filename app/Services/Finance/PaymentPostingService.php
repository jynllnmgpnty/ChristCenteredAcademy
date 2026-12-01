<?php

namespace App\Services\Finance;

use App\Mail\PaymentReceiptMail;
use App\Models\DocumentRequest;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\StudentInstallment;
use App\Models\User;
use App\Notifications\PaymentReceivedPush;
use App\Services\AuditLogger;
use App\Services\NotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class PaymentPostingService
{
    /**
     * Atomically post a payment transaction with multi-item fee allocations.
     *
     * @param array $data
     * @param User|null $cashier
     * @return Payment
     * @throws ValidationException
     */
    public function postPayment(array $data, ?User $cashier = null): Payment
    {
        $amount = round((float) ($data['amount'] ?? 0), 2);
        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Payment amount must be greater than zero.',
            ]);
        }

        $studentId = $data['student_id'] ?? null;
        if (!$studentId && !empty($data['student_fee_id'])) {
            $studentId = StudentFee::whereKey($data['student_fee_id'])->value('student_id');
        }

        if (!$studentId) {
            throw ValidationException::withMessages([
                'student_id' => 'Please select a valid student profile or fee account.',
            ]);
        }

        $student = Student::with('user')->findOrFail($studentId);

        // Validate that any supplied student_fee_id actually belongs to this student
        $primaryFeeId = !empty($data['student_fee_id']) ? (int) $data['student_fee_id'] : null;
        if ($primaryFeeId && !StudentFee::where('id', $primaryFeeId)->where('student_id', $student->id)->exists()) {
            $primaryFeeId = null;
        }

        // Ensure student has assessed fees if none exist yet
        if (StudentFee::where('student_id', $student->id)->count() === 0) {
            try {
                app(FeeAssessmentManager::class)->assessStudent($student, null, false, true);
            } catch (\Throwable $e) {
                Log::warning("On-demand fee assessment during payment posting failed: " . $e->getMessage());
            }
        }

        // Check for duplicate OR number
        $orNumber = !empty($data['or_number']) ? trim((string) $data['or_number']) : null;
        if ($orNumber !== null && $orNumber !== '') {
            $duplicate = Payment::with('student.user')
                ->where('or_number', $orNumber)
                ->first();

            if ($duplicate) {
                if ($duplicate->status === Payment::STATUS_POSTED) {
                    $dupStudentName = $duplicate->student?->full_name ?: 'another student';
                    throw ValidationException::withMessages([
                        'or_number' => "Official Receipt #{$orNumber} has already been issued for Student {$dupStudentName} (Payment #{$duplicate->id}).",
                    ]);
                }

                if (in_array($duplicate->status, [Payment::STATUS_VOIDED, Payment::STATUS_REVERSED], true)) {
                    // Archive voided OR number so the DB unique index allows re-encoding the physical receipt
                    $duplicate->update([
                        'or_number' => substr("{$orNumber}-VOID-{$duplicate->id}", 0, 50),
                    ]);
                } else {
                    $dupStudentName = $duplicate->student?->full_name ?: 'another student';
                    throw ValidationException::withMessages([
                        'or_number' => "Official Receipt #{$orNumber} is already associated with Payment #{$duplicate->id} ({$dupStudentName}).",
                    ]);
                }
            }
        } else {
            // Auto-generate sequential OR number safely without SQL CAST failures on alphanumeric OR strings
            $lastOr = 9994;
            $existingOrNumbers = Payment::whereNotNull('or_number')->pluck('or_number');
            foreach ($existingOrNumbers as $existingOr) {
                $trimmedOr = trim((string) $existingOr);
                if ($trimmedOr !== '' && ctype_digit($trimmedOr)) {
                    $lastOr = max($lastOr, (int) $trimmedOr);
                }
            }
            $nextOr = $lastOr + 1;
            while (Payment::where('or_number', (string) $nextOr)->exists()) {
                $nextOr++;
            }
            $orNumber = (string) $nextOr;
        }

        // Resolve any linked Document Requests ("Other Payments")
        $docRequestIds = [];
        if (!empty($data['document_request_ids']) && is_array($data['document_request_ids'])) {
            $docRequestIds = array_values(array_unique(array_map('intval', array_filter($data['document_request_ids']))));
        } elseif (!empty($data['document_request_id'])) {
            $docRequestIds = [(int) $data['document_request_id']];
        }
        $hasDocRequests = !empty($docRequestIds);
        $hasExplicitAllocations = !empty($data['allocations']) && is_array($data['allocations']);
        $isPureOtherPayment = $hasDocRequests && !$hasExplicitAllocations && !$primaryFeeId;

        $payment = DB::transaction(function () use ($data, $amount, $student, $primaryFeeId, $orNumber, $cashier, $docRequestIds, $hasDocRequests, $hasExplicitAllocations, $isPureOtherPayment) {
            $docRequests = collect();
            $docTotal = 0.0;
            if ($hasDocRequests) {
                $docRequests = DocumentRequest::with('documentType')
                    ->where('student_id', $student->id)
                    ->whereIn('id', $docRequestIds)
                    ->lockForUpdate()
                    ->get();

                if ($docRequests->count() !== count($docRequestIds)) {
                    throw ValidationException::withMessages([
                        'document_request_ids' => 'One or more selected document requests do not belong to the chosen pupil.',
                    ]);
                }

                $alreadyPaidDoc = $docRequests->first(fn (DocumentRequest $dr) => (bool) $dr->is_paid);
                if ($alreadyPaidDoc) {
                    throw ValidationException::withMessages([
                        'document_request_ids' => "Document request #{$alreadyPaidDoc->tracking_number} has already been marked as paid.",
                    ]);
                }

                $docTotal = round((float) $docRequests->sum('fee_amount'), 2);
            }

            $studentFees = StudentFee::with('feeStructure')
                ->where('student_id', $student->id)
                ->orderBy('id', 'asc')
                ->lockForUpdate()
                ->get();

            if (!$isPureOtherPayment && !$primaryFeeId && $studentFees->isNotEmpty()) {
                $firstUnpaid = $studentFees->first(fn (StudentFee $sf) => (float) $sf->balance > 0);
                $primaryFeeId = ($firstUnpaid ?: $studentFees->first())->id;
            }

            // 1. Create Payment record
            $payment = Payment::create([
                'student_id'          => $student->id,
                'student_fee_id'      => $isPureOtherPayment ? null : $primaryFeeId,
                'document_request_id' => $hasDocRequests ? $docRequests->first()->id : null,
                'payment_category'    => $isPureOtherPayment ? Payment::CATEGORY_OTHER_PAYMENT : ($data['payment_category'] ?? Payment::CATEGORY_ASSESSED_FEE),
                'amount'              => $amount,
                'payment_date'        => $data['payment_date'] ?? now()->toDateString(),
                'payment_method'      => $data['payment_method'] ?? 'cash',
                'or_number'           => $orNumber,
                'reference_number'    => $data['reference_number'] ?? null,
                'status'              => $data['status'] ?? Payment::STATUS_POSTED,
                'remarks'             => $data['remarks'] ?? null,
                'processed_by'        => $cashier ? $cashier->id : auth()->id(),
            ]);

            // 2. Resolve allocations (skip StudentFee allocations when pure Other Payment)
            $allocations = [];
            if ($hasExplicitAllocations) {
                $allocations = $data['allocations'];
            } elseif ($isPureOtherPayment) {
                $allocations = [];
            } elseif ($primaryFeeId) {
                $sf = $studentFees->firstWhere('id', $primaryFeeId) ?: StudentFee::with('feeStructure')->find($primaryFeeId);
                $cat = $this->inferCategoryFromStudentFee($sf);
                $allocations = [
                    [
                        'student_fee_id' => $primaryFeeId,
                        'amount'         => $amount,
                        'fee_category'   => $cat,
                        'period_label'   => $data['period_label'] ?? null,
                    ],
                ];
            } else {
                // Auto-allocate across student's outstanding fees
                $unpaidFees = $studentFees->filter(fn (StudentFee $sf) => (float) $sf->balance > 0)->values();

                $remainingToAllocate = $amount;
                foreach ($unpaidFees as $idx => $uf) {
                    if ($remainingToAllocate <= 0) {
                        break;
                    }
                    $isLast = ($idx === $unpaidFees->count() - 1);
                    $allocAmount = $isLast ? $remainingToAllocate : min($remainingToAllocate, (float) $uf->balance);
                    $allocations[] = [
                        'student_fee_id' => $uf->id,
                        'amount'         => round($allocAmount, 2),
                        'fee_category'   => $this->inferCategoryFromStudentFee($uf),
                        'period_label'   => $data['period_label'] ?? null,
                    ];
                    $remainingToAllocate = round($remainingToAllocate - $allocAmount, 2);
                }
            }

            // 3. Persist allocations & recalculate fee balances
            $affectedFeeIds = [];
            foreach ($allocations as $alloc) {
                $feeId = !empty($alloc['student_fee_id']) ? (int) $alloc['student_fee_id'] : null;
                $allocAmount = round((float) ($alloc['amount'] ?? 0), 2);
                $feeCategory = $alloc['fee_category'] ?? null;
                $periodLabel = $alloc['period_label'] ?? ($data['period_label'] ?? null);

                if ($allocAmount <= 0) {
                    continue;
                }

                // If feeId is missing, resolve student fee matching the category with full alias support
                if (!$feeId && $feeCategory && $studentFees->isNotEmpty()) {
                    $matchedFee = $this->findMatchingStudentFeeForCategory($studentFees, $feeCategory, $affectedFeeIds);
                    if ($matchedFee) {
                        $feeId = $matchedFee->id;
                    }
                }

                // Fallback to explicitly selected fee account or first available student fee
                if (!$feeId) {
                    $feeId = $primaryFeeId
                        ?: $studentFees->first(fn (StudentFee $sf) => (float) $sf->balance > 0 && !in_array($sf->id, $affectedFeeIds, true))?->id
                        ?: $studentFees->first()?->id;
                }

                // Guard against null student_fee_id if student has no fee records at all
                if (!$feeId) {
                    continue;
                }

                // If feeCategory is missing, derive it from student fee structure
                if (!$feeCategory) {
                    $sf = $studentFees->firstWhere('id', $feeId) ?: StudentFee::with('feeStructure')->find($feeId);
                    $feeCategory = $this->inferCategoryFromStudentFee($sf);
                }

                // Prevent duplicate (payment_id, student_fee_id) constraint violation
                // when multiple breakdown categories resolve to the same StudentFee record
                $existingAlloc = PaymentAllocation::where('payment_id', $payment->id)
                    ->where('student_fee_id', $feeId)
                    ->first();

                if ($existingAlloc) {
                    $existingAlloc->update([
                        'amount'  => round((float) $existingAlloc->amount + $allocAmount, 2),
                        'remarks' => $existingAlloc->remarks
                            ? ($alloc['remarks'] ? "{$existingAlloc->remarks}; {$alloc['remarks']}" : $existingAlloc->remarks)
                            : ($alloc['remarks'] ?? null),
                    ]);
                } else {
                    PaymentAllocation::create([
                        'payment_id'     => $payment->id,
                        'student_fee_id' => $feeId,
                        'amount'         => $allocAmount,
                        'fee_category'   => $feeCategory,
                        'period_label'   => $periodLabel,
                        'remarks'        => $alloc['remarks'] ?? null,
                    ]);
                }

                $affectedFeeIds[] = $feeId;
            }

            if (!$payment->student_fee_id && !empty($affectedFeeIds)) {
                $payment->update(['student_fee_id' => $affectedFeeIds[0]]);
            }

            // Recalculate each affected fee balance authoritatively
            foreach (array_unique($affectedFeeIds) as $feeId) {
                $fee = StudentFee::find($feeId);
                if ($fee) {
                    $fee->recalculateFromAllocations();
                }
            }

            // 4. Mark linked Document Requests as Paid cleanly
            if ($hasDocRequests && $docRequests->isNotEmpty()) {
                $syncMethod = in_array($payment->payment_method, ['cash', 'gcash', 'bank_transfer'], true)
                    ? $payment->payment_method
                    : null;

                foreach ($docRequests as $dr) {
                    $drUpdates = [
                        'is_paid'    => true,
                        'payment_id' => $payment->id,
                    ];
                    if (empty($dr->payment_method) && $syncMethod) {
                        $drUpdates['payment_method'] = $syncMethod;
                    }
                    $dr->update($drUpdates);
                }
            }

            // 5. Update scheduled student installments only for tuition/assessed-fee portion
            $installmentAdvanceAmount = $isPureOtherPayment
                ? 0.0
                : ($hasDocRequests ? max(0.0, round($amount - $docTotal, 2)) : $amount);

            if ($installmentAdvanceAmount > 0) {
                try {
                    $this->advanceInstallments($student->id, $installmentAdvanceAmount);
                } catch (\Throwable $e) {
                    Log::warning("Installment advancement warning for student #{$student->id}: " . $e->getMessage());
                }
            }

            return $payment;
        });

        // 5. Audit Logging & Real-time Notifications
        $this->dispatchPostPaymentEvents($payment);

        return $payment->load(['student.user', 'studentFee.feeStructure', 'allocations.studentFee.feeStructure', 'documentRequests.documentType']);
    }

    /**
     * Resolve the best matching StudentFee for a breakdown category ('tuition', 'osf', 'other').
     */
    private function findMatchingStudentFeeForCategory($studentFees, string $feeCategory, array $alreadyUsedFeeIds = []): ?StudentFee
    {
        $catLower = strtolower(trim($feeCategory));

        $matcher = function (StudentFee $sf) use ($catLower): bool {
            $type = strtolower($sf->feeStructure?->fee_type ?? '');
            $name = strtolower($sf->feeStructure?->name ?? '');

            if ($catLower === 'tuition') {
                return $type === 'tuition' || str_contains($name, 'tuition');
            }

            if ($catLower === 'osf') {
                return $type === 'osf'
                    || str_contains($name, 'osf')
                    || str_contains($name, 'other school fee')
                    || str_contains($name, 'operational service');
            }

            if ($catLower === 'other' || $catLower === 'others') {
                $isOsfName = str_contains($name, 'osf')
                    || str_contains($name, 'other school fee')
                    || str_contains($name, 'operational service');
                if ($isOsfName || $type === 'osf' || $type === 'tuition' || str_contains($name, 'tuition')) {
                    return false;
                }
                return in_array($type, ['other', 'others', 'misc', 'miscellaneous', 'activity'], true)
                    || str_contains($name, 'activity')
                    || str_contains($name, 'robotics')
                    || str_contains($name, 'misc')
                    || str_contains($name, 'other');
            }

            return $type === $catLower || str_contains($name, $catLower);
        };

        // Prefer a matching fee not yet used in this payment's allocations
        $unusedMatch = $studentFees->first(fn (StudentFee $sf) => !in_array($sf->id, $alreadyUsedFeeIds, true) && $matcher($sf));
        if ($unusedMatch) {
            return $unusedMatch;
        }

        return $studentFees->first($matcher);
    }

    /**
     * Infer standardized ledger category ('tuition', 'osf', 'other') from a StudentFee.
     */
    public function inferCategoryFromStudentFee(?StudentFee $sf): string
    {
        if (!$sf || !$sf->feeStructure) {
            return 'tuition';
        }

        $type = strtolower($sf->feeStructure->fee_type ?? '');
        $name = strtolower($sf->feeStructure->name ?? '');

        if ($type === 'tuition' || str_contains($name, 'tuition')) {
            return 'tuition';
        }

        if ($type === 'osf' || str_contains($name, 'osf') || str_contains($name, 'other school fee') || str_contains($name, 'operational service')) {
            return 'osf';
        }

        return $type ?: 'other';
    }

    /**
     * Advance scheduled installments sequentially based on payment amount.
     */
    private function advanceInstallments(int $studentId, float $paymentAmount): void
    {
        $installments = StudentInstallment::where('student_id', $studentId)
            ->whereIn('status', [StudentInstallment::STATUS_PENDING, StudentInstallment::STATUS_PARTIAL, StudentInstallment::STATUS_OVERDUE])
            ->orderBy('installment_number', 'asc')
            ->lockForUpdate()
            ->get();

        $remaining = $paymentAmount;
        foreach ($installments as $inst) {
            if ($remaining <= 0) {
                break;
            }

            $currentBal = (float) $inst->balance;
            if ($currentBal <= 0) {
                continue;
            }

            $payTowardInst = min($remaining, $currentBal);
            $newPaid = (float) $inst->amount_paid + $payTowardInst;
            $newBal = max(0.00, round((float) $inst->expected_amount - $newPaid, 2));

            $status = $newBal <= 0.00 ? StudentInstallment::STATUS_PAID : StudentInstallment::STATUS_PARTIAL;

            $inst->update([
                'amount_paid' => $newPaid,
                'balance'     => $newBal,
                'status'      => $status,
            ]);

            $remaining -= $payTowardInst;
        }
    }

    /**
     * Dispatch email receipts, portal notifications, and audit log.
     */
    private function dispatchPostPaymentEvents(Payment $payment): void
    {
        $payment->load([
            'student.user',
            'student.parents.user',
            'studentFee.feeStructure',
            'allocations.studentFee.feeStructure',
            'processedBy',
        ]);
        $student = $payment->student;
        $studentName = $student ? $student->full_name : 'Student';
        $studentNumber = $student?->student_number ?? 'N/A';

        // 1. In-App Notification to Student
        if ($student?->user) {
            try {
                NotificationService::send(
                    $student->user,
                    "Tuition Payment Recorded: ₱" . number_format($payment->amount, 2),
                    "Official Receipt #{$payment->or_number} has been recorded for your account.",
                    category: 'billing',
                    priority: 'normal',
                    actionUrl: route('student.dashboard', [], false),
                    senderName: 'CCA Cashier Office',
                    icon: 'credit-card'
                );
            } catch (\Throwable $e) {
                Log::warning("Student payment notification dispatch failed: " . $e->getMessage());
            }

            try {
                if ($student->user->pushSubscriptions()->exists()) {
                    $student->user->notify(new PaymentReceivedPush(
                        $studentName,
                        (string) $payment->or_number,
                        route('student.payments.index', [], false)
                    ));
                }
            } catch (\Throwable $e) {
                Log::warning("Student payment web push dispatch failed: " . $e->getMessage());
            }
        }

        // 2. In-App & Web Push Notification to Linked Parent(s)
        $linkedParents = $student?->parents ?? collect();
        $linkedParent = $linkedParents->first();
        if ($linkedParent?->user) {
            try {
                NotificationService::send(
                    $linkedParent->user,
                    "Payment Receipt Confirmed: {$studentName}",
                    "Tuition payment of ₱" . number_format($payment->amount, 2) . " (OR #{$payment->or_number}) has been posted.",
                    category: 'billing',
                    priority: 'normal',
                    actionUrl: route('parent.payments.index', [], false),
                    senderName: 'CCA Cashier Office',
                    icon: 'credit-card'
                );
            } catch (\Throwable $e) {
                Log::warning("Parent payment notification dispatch failed: " . $e->getMessage());
            }
        }

        foreach ($linkedParents as $parentRecord) {
            if ($parentRecord->user) {
                try {
                    if ($parentRecord->user->pushSubscriptions()->exists()) {
                        $parentRecord->user->notify(new PaymentReceivedPush(
                            $studentName,
                            (string) $payment->or_number,
                            route('parent.payments.index', ['student_id' => $student->id], false)
                        ));
                    }
                } catch (\Throwable $e) {
                    Log::warning("Parent payment web push dispatch failed: " . $e->getMessage());
                }
            }
        }

        // 3. Email Dispatch via Gmail SMTP
        $parentEmail = $linkedParent?->email ?: ($student?->guardian_email ?: $student?->user?->email);
        $parentName = $linkedParent?->full_name ?: ($student?->guardian_name ?: 'Parent / Guardian');

        if ($parentEmail) {
            try {
                Mail::to($parentEmail)->send(
                    new PaymentReceiptMail(
                        $payment,
                        $parentName,
                        $studentName,
                        $studentNumber
                    )
                );
            } catch (\Throwable $e) {
                Log::warning("Payment receipt mail dispatch failed: " . $e->getMessage());
            }
        }

        // 4. Immutable Audit Trail
        if (class_exists(AuditLogger::class)) {
            try {
                AuditLogger::log('PAYMENT_RECORDED', "Payment of ₱" . number_format($payment->amount, 2) . " (OR #{$payment->or_number}) recorded for Student {$studentName}.", [
                    'payment_id'        => $payment->id,
                    'student_id'        => $payment->student_id,
                    'amount'            => $payment->amount,
                    'payment_method'    => $payment->payment_method,
                    'or_number'         => $payment->or_number,
                    'reference_number'  => $payment->reference_number,
                    'allocations_count' => $payment->allocations->count(),
                ]);
            } catch (\Throwable $e) {
                Log::warning("Payment audit log failed: " . $e->getMessage());
            }
        }
    }
}

