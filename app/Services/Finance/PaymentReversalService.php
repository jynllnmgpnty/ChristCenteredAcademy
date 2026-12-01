<?php

namespace App\Services\Finance;

use App\Models\DocumentRequest;
use App\Models\Payment;
use App\Models\StudentFee;
use App\Models\StudentInstallment;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentReversalService
{
    /**
     * Non-destructively void a payment transaction, restore balances, and record audit trail.
     *
     * @param Payment $payment
     * @param User $actor
     * @param string $reason
     * @return Payment
     * @throws ValidationException
     */
    public function voidPayment(Payment $payment, User $actor, string $reason): Payment
    {
        if ($payment->isVoided()) {
            throw ValidationException::withMessages([
                'payment' => "Payment #{$payment->id} (OR #{$payment->or_number}) has already been voided.",
            ]);
        }

        if (empty(trim($reason))) {
            throw ValidationException::withMessages([
                'reason' => 'A valid justification reason is required to void a payment transaction.',
            ]);
        }

        return DB::transaction(function () use ($payment, $actor, $reason) {
            // Compute linked document request fee total before unlinking
            $linkedDocsQuery = DocumentRequest::where('payment_id', $payment->id)
                ->when($payment->document_request_id, fn ($q) => $q->orWhere('id', $payment->document_request_id));
            $docFeesAmount = (float) (clone $linkedDocsQuery)->sum('fee_amount');

            // 1. Mark transaction as voided
            $payment->update([
                'status'      => Payment::STATUS_VOIDED,
                'voided_at'   => now(),
                'voided_by'   => $actor->id,
                'void_reason' => trim($reason),
            ]);

            // 2. Rollback linked Document Requests (Other Payments)
            $linkedDocsQuery->update([
                'is_paid'    => false,
                'payment_id' => null,
            ]);

            // 3. Identify affected fees from allocations (and fallback to student_fee_id)
            $affectedFeeIds = $payment->allocations()->pluck('student_fee_id')->toArray();
            if ($payment->student_fee_id) {
                $affectedFeeIds[] = $payment->student_fee_id;
            }
            $affectedFeeIds = array_values(array_filter(array_unique($affectedFeeIds)));

            foreach ($affectedFeeIds as $feeId) {
                $fee = StudentFee::find($feeId);
                if ($fee) {
                    $fee->recalculateFromAllocations();
                }
            }

            // 4. Rollback any advanced installments (excluding standalone Other Payments)
            $installmentVoidAmount = $payment->payment_category === Payment::CATEGORY_OTHER_PAYMENT
                ? 0.0
                : max(0.0, round((float) $payment->amount - $docFeesAmount, 2));

            if ($installmentVoidAmount > 0) {
                $this->revertInstallments($payment->student_id, $installmentVoidAmount);
            }

            // 4. Immutable Audit Trail
            if (class_exists(AuditLogger::class)) {
                AuditLogger::log('PAYMENT_VOIDED', "Payment #{$payment->id} (₱" . number_format($payment->amount, 2) . ", OR: {$payment->or_number}) was voided by {$actor->name}. Reason: {$reason}", [
                    'payment_id'  => $payment->id,
                    'student_id'  => $payment->student_id,
                    'amount'      => $payment->amount,
                    'or_number'   => $payment->or_number,
                    'voided_by'   => $actor->id,
                    'void_reason' => $reason,
                ]);
            }

            return $payment->fresh(['student', 'voidedByUser']);
        });
    }

    /**
     * Rollback installments sequentially when a payment is voided.
     */
    private function revertInstallments(int $studentId, float $voidAmount): void
    {
        $installments = StudentInstallment::where('student_id', $studentId)
            ->where('amount_paid', '>', 0)
            ->orderBy('installment_number', 'desc')
            ->lockForUpdate()
            ->get();

        $remainingToDeduct = $voidAmount;
        foreach ($installments as $inst) {
            if ($remainingToDeduct <= 0) {
                break;
            }

            $currentPaid = (float) $inst->amount_paid;
            $deduct = min($remainingToDeduct, $currentPaid);

            $newPaid = max(0.00, round($currentPaid - $deduct, 2));
            $newBal = round((float) $inst->expected_amount - $newPaid, 2);

            $status = $newPaid <= 0.00 ? StudentInstallment::STATUS_PENDING : StudentInstallment::STATUS_PARTIAL;
            if ($inst->due_date < now()->toDateString() && $newBal > 0) {
                $status = StudentInstallment::STATUS_OVERDUE;
            }

            $inst->update([
                'amount_paid' => $newPaid,
                'balance'     => $newBal,
                'status'      => $status,
            ]);

            $remainingToDeduct -= $deduct;
        }
    }
}

