<?php

namespace App\Services\Finance;

use App\Models\InstallmentPolicy;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\StudentInstallment;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class InstallmentPlanManager
{
    /**
     * Generate an installment schedule preview without persisting.
     */
    public function generatePlanPreview(Student $student, ?int $schoolYearId = null, ?float $customDownpayment = null): array
    {
        $schoolYearId = $schoolYearId ?: ($student->school_year_id ?: SchoolYear::where('is_current', true)->value('id'));
        $sy = SchoolYear::find($schoolYearId);
        $syStartYear = $sy ? (int) date('Y', strtotime($sy->start_date)) : (int) date('Y');

        // Net assessed fees
        $fees = StudentFee::where('student_id', $student->id)
            ->where('school_year_id', $schoolYearId)
            ->get();

        $totalNetAssessed = $fees->sum(fn($f) => $f->net_amount);

        // Fallback if no fees assessed yet
        if ($totalNetAssessed <= 0) {
            $policy = InstallmentPolicy::findForStudent($student, $schoolYearId);
            $totalNetAssessed = $policy ? ($policy->downpayment_amount + (($policy->monthly_tuition_fee ?? 1700) * 10)) : 32600.00;
        }

        // Full Payment
        if ($student->isFullPayment()) {
            return [
                'scheme'          => 'full_payment',
                'policy_name'     => 'Full Annual Payment Plan',
                'total_amount'    => $totalNetAssessed,
                'installments'    => [
                    [
                        'installment_number' => 1,
                        'title'              => 'Full Annual Payment',
                        'due_date'           => "{$syStartYear}-06-15",
                        'expected_amount'    => $totalNetAssessed,
                    ]
                ],
            ];
        }

        // Resolve Configurable Installment Policy
        $policy = InstallmentPolicy::findForStudent($student, $schoolYearId);
        $numTerms = $policy ? $policy->number_of_installments : 10;
        $downpayment = $customDownpayment !== null 
            ? $customDownpayment 
            : ($policy ? (float)$policy->downpayment_amount : 5600.00);

        $downpayment = min($downpayment, $totalNetAssessed);
        $dueDay = $policy ? str_pad($policy->due_day_of_month, 2, '0', STR_PAD_LEFT) : '15';

        $remainingBalance = max(0.00, round($totalNetAssessed - $downpayment, 2));

        $schedule = [];
        // Installment #1: Downpayment (May / Enrollment)
        $schedule[] = [
            'installment_number' => 1,
            'title'              => 'Downpayment / Initial Assessment',
            'due_date'           => "{$syStartYear}-05-25",
            'expected_amount'    => $downpayment,
        ];

        if ($numTerms <= 0) {
            $numTerms = 10;
        }

        // Month sequence (June to March)
        $monthOffset = [
            1  => ['name' => 'June Term',      'year' => $syStartYear,     'm' => '06'],
            2  => ['name' => 'July Term',      'year' => $syStartYear,     'm' => '07'],
            3  => ['name' => 'August Term',    'year' => $syStartYear,     'm' => '08'],
            4  => ['name' => 'September Term', 'year' => $syStartYear,     'm' => '09'],
            5  => ['name' => 'October Term',   'year' => $syStartYear,     'm' => '10'],
            6  => ['name' => 'November Term',  'year' => $syStartYear,     'm' => '11'],
            7  => ['name' => 'December Term',  'year' => $syStartYear,     'm' => '12'],
            8  => ['name' => 'January Term',   'year' => $syStartYear + 1, 'm' => '01'],
            9  => ['name' => 'February Term',  'year' => $syStartYear + 1, 'm' => '02'],
            10 => ['name' => 'March Term',     'year' => $syStartYear + 1, 'm' => '03'],
            11 => ['name' => 'April Term',     'year' => $syStartYear + 1, 'm' => '04'],
            12 => ['name' => 'May Term',       'year' => $syStartYear + 1, 'm' => '05'],
        ];

        // Monthly amount calculation rule
        $termCount = min($numTerms, 12);
        $standardTermAmount = round($remainingBalance / $termCount, 2);

        $runningTotal = $downpayment;

        for ($i = 1; $i <= $termCount; $i++) {
            $meta = $monthOffset[$i] ?? [
                'name' => "Term {$i}",
                'year' => $syStartYear,
                'm'    => str_pad($i, 2, '0', STR_PAD_LEFT),
            ];

            $amt = $standardTermAmount;
            if ($i === $termCount) {
                // Exact reconciliation on final installment to avoid cent rounding discrepancies
                $amt = round($totalNetAssessed - $runningTotal, 2);
            }
            $runningTotal += $amt;

            $schedule[] = [
                'installment_number' => $i + 1,
                'title'              => $meta['name'],
                'due_date'           => "{$meta['year']}-{$meta['m']}-{$dueDay}",
                'expected_amount'    => $amt,
            ];
        }

        return [
            'scheme'       => 'installment',
            'policy_name'  => $policy ? $policy->name : 'Standard Installment Policy',
            'total_amount' => $totalNetAssessed,
            'downpayment'  => $downpayment,
            'monthly'      => $standardTermAmount,
            'terms'        => $termCount,
            'installments' => $schedule,
        ];
    }

    /**
     * Authoritatively save and commit the student's installment payment plan.
     */
    public function savePlan(Student $student, int $schoolYearId, array $installments): Collection
    {
        return DB::transaction(function () use ($student, $schoolYearId, $installments) {
            // Delete pending/unpaid installments to re-create
            StudentInstallment::where('student_id', $student->id)
                ->where('school_year_id', $schoolYearId)
                ->where('amount_paid', '<=', 0)
                ->delete();

            $created = collect();
            foreach ($installments as $item) {
                $existing = StudentInstallment::where('student_id', $student->id)
                    ->where('school_year_id', $schoolYearId)
                    ->where('installment_number', $item['installment_number'])
                    ->first();
                $paid = $existing ? (float)$existing->amount_paid : 0.00;
                $balance = max(0.00, round((float)$item['expected_amount'] - $paid, 2));
                $status = $balance <= 0.00 ? 'paid' : ($paid > 0 ? 'partial' : 'pending');

                $inst = StudentInstallment::updateOrCreate(
                    [
                        'student_id'         => $student->id,
                        'school_year_id'     => $schoolYearId,
                        'installment_number' => $item['installment_number'],
                    ],
                    [
                        'title'           => $item['title'],
                        'due_date'        => $item['due_date'],
                        'expected_amount' => $item['expected_amount'],
                        'balance'         => $balance,
                        'status'          => $status,
                        'remarks'         => $item['remarks'] ?? null,
                    ]
                );
                $created->push($inst);
            }

            return $created;
        });
    }

    /**
     * Re-synchronize installment plan for student based on current net assessments.
     */
    public function syncPlanWithAssessments(Student $student, ?int $schoolYearId = null): array
    {
        $schoolYearId = $schoolYearId ?: ($student->school_year_id ?: SchoolYear::where('is_current', true)->value('id'));
        if (!$schoolYearId) {
            return ['success' => false, 'message' => 'No active school year found.'];
        }

        $preview = $this->generatePlanPreview($student, $schoolYearId);
        if (!empty($preview['installments'])) {
            $saved = $this->savePlan($student, $schoolYearId, $preview['installments']);
            return [
                'success'  => true,
                'schedule' => $preview['installments'],
                'saved'    => $saved,
            ];
        }

        return ['success' => false, 'schedule' => []];
    }
}
