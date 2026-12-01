<?php

namespace App\Services\Finance;

use App\Models\FeeStructure;
use App\Models\Payment;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HistoricalFinancialImportService
{
    public function __construct(
        protected PaymentPostingService $postingService,
        protected LedgerReconciliationService $ledgerService
    ) {}

    /**
     * Process an array of digitized pupil accounting records.
     *
     * @param array $records Array of student accounting records from pupil accounting sheets.
     * @param int $schoolYearId
     * @param User $actor
     * @param bool $dryRun If true, performs validation and reconciliation without committing DB changes.
     * @return array Reconciliation report with matches, discrepancies, and execution summary.
     */
    public function processBatch(array $records, int $schoolYearId, User $actor, bool $dryRun = true): array
    {
        $schoolYear = SchoolYear::findOrFail($schoolYearId);

        $results = [
            'school_year'        => $schoolYear->name,
            'dry_run'            => $dryRun,
            'total_records'      => count($records),
            'matched_students'   => 0,
            'unmatched_students' => 0,
            'total_assessed'     => 0.00,
            'total_discounts'    => 0.00,
            'total_payments'     => 0.00,
            'total_or_count'     => 0,
            'discrepancies'      => [],
            'errors'             => [],
            'reconciled_items'   => [],
        ];

        // Pre-fetch active fee structures for this school year to validate fee types
        $feeTemplates = FeeStructure::where('school_year_id', $schoolYearId)->get();

        $processedOrNumbers = [];

        DB::beginTransaction();
        try {
            foreach ($records as $index => $row) {
                $rowNumber = $index + 1;
                $student = $this->resolveStudent($row);

                if (!$student) {
                    $results['unmatched_students']++;
                    $results['errors'][] = [
                        'row'     => $rowNumber,
                        'name'    => $row['name'] ?? 'Unknown',
                        'message' => 'No matching student record found by ID, LRN, or Name.',
                    ];
                    continue;
                }

                $results['matched_students']++;

                // 1. Calculate and reconcile assessments
                $tuitionAmount  = (float) ($row['tuition_fee'] ?? 0.00);
                $osfAmount      = (float) ($row['osf'] ?? 0.00);
                $activityAmount = (float) ($row['activity_fee'] ?? 0.00);
                $roboticsAmount = (float) ($row['robotics_fee'] ?? 0.00);
                $grossAssessed  = round($tuitionAmount + $osfAmount + $activityAmount + $roboticsAmount, 2);

                // 2. Discounts
                $discountAmount = (float) ($row['discount_amount'] ?? 0.00);
                $discountType   = $row['discount_type'] ?? null;
                $discountReason = $row['discount_reason'] ?? null;

                $netAssessed = max(0.00, round($grossAssessed - $discountAmount, 2));

                // 3. Payments validation
                $payments = $row['payments'] ?? [];
                $studentPaymentsSum = 0.00;
                $studentOrList = [];

                foreach ($payments as $pIdx => $pRow) {
                    $orNumber = trim($pRow['or_number'] ?? '');
                    $pAmount  = round((float) ($pRow['amount'] ?? 0.00), 2);
                    $pDate    = $pRow['date'] ?? today()->toDateString();
                    $pMethod  = strtolower($pRow['method'] ?? 'cash');

                    if (empty($orNumber)) {
                        $results['discrepancies'][] = [
                            'student' => $student->full_name,
                            'message' => "Payment item #{$pIdx} has missing OR number on {$pDate}.",
                        ];
                    } else {
                        // Check duplicate in current batch
                        if (in_array($orNumber, $processedOrNumbers, true)) {
                            $results['discrepancies'][] = [
                                'student' => $student->full_name,
                                'message' => "Duplicate OR #{$orNumber} found in this import batch.",
                            ];
                        }
                        $processedOrNumbers[] = $orNumber;

                        // Check duplicate in existing DB
                        $existsInDb = Payment::where('or_number', $orNumber)->where('status', Payment::STATUS_POSTED)->exists();
                        if ($existsInDb) {
                            $results['discrepancies'][] = [
                                'student' => $student->full_name,
                                'message' => "OR #{$orNumber} already exists in the live database.",
                            ];
                        }
                    }

                    $studentPaymentsSum += $pAmount;
                    $studentOrList[] = $orNumber;
                }

                $computedBalance = max(0.00, round($netAssessed - $studentPaymentsSum, 2));
                $sourceBalance   = isset($row['source_balance']) ? round((float) $row['source_balance'], 2) : $computedBalance;
                $balanceVariance = round($computedBalance - $sourceBalance, 2);

                $isBalanced = abs($balanceVariance) <= 0.01;

                if (!$isBalanced) {
                    $results['discrepancies'][] = [
                        'student'          => $student->full_name,
                        'computed_balance' => $computedBalance,
                        'source_balance'   => $sourceBalance,
                        'variance'         => $balanceVariance,
                        'message'          => "Balance mismatch for {$student->full_name}: Sheet states ₱" . number_format($sourceBalance, 2) . ", computed ledger is ₱" . number_format($computedBalance, 2),
                    ];
                }

                $results['total_assessed']  += $grossAssessed;
                $results['total_discounts'] += $discountAmount;
                $results['total_payments']  += $studentPaymentsSum;
                $results['total_or_count']  += count($payments);

                $reconciledItem = [
                    'student_id'       => $student->id,
                    'student_number'   => $student->student_number,
                    'name'             => $student->full_name,
                    'grade_level'      => $student->grade_level,
                    'gross_assessed'   => $grossAssessed,
                    'discount_amount'  => $discountAmount,
                    'net_assessed'     => $netAssessed,
                    'total_paid'       => $studentPaymentsSum,
                    'computed_balance' => $computedBalance,
                    'source_balance'   => $sourceBalance,
                    'is_reconciled'    => $isBalanced,
                    'payment_count'    => count($payments),
                    'or_numbers'       => implode(', ', array_filter($studentOrList)),
                ];

                $results['reconciled_items'][] = $reconciledItem;

                // 4. If NOT dry-run, commit assessments and payments
                if (!$dryRun) {
                    $this->commitStudentFinancials(
                        $student,
                        $schoolYearId,
                        $row,
                        $actor
                    );
                }
            }

            if ($dryRun) {
                DB::rollBack();
            } else {
                DB::commit();

                if (class_exists(AuditLogger::class)) {
                    AuditLogger::log('HISTORICAL_FINANCE_IMPORT_COMMITTED', "Historical financial batch committed for SY {$schoolYear->name}. Matched: {$results['matched_students']} students, Payments: {$results['total_or_count']}", [
                        'school_year_id' => $schoolYearId,
                        'total_records'  => $results['total_records'],
                        'total_assessed' => $results['total_assessed'],
                        'total_payments' => $results['total_payments'],
                        'discrepancies'  => count($results['discrepancies']),
                        'actor_id'       => $actor->id,
                    ]);
                }
            }

        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        return $results;
    }

    /**
     * Resolve a student model from diverse input keys (ID, Student Number, LRN, Name).
     */
    public function resolveStudent(array $row): ?Student
    {
        if (!empty($row['student_id'])) {
            $student = Student::find($row['student_id']);
            if ($student) return $student;
        }

        if (!empty($row['student_number'])) {
            $cleaned = trim($row['student_number']);
            $student = Student::where('student_number', $cleaned)->first();
            if ($student) return $student;
        }

        if (!empty($row['lrn'])) {
            $cleaned = trim($row['lrn']);
            $student = Student::where('lrn', $cleaned)->first();
            if ($student) return $student;
        }

        if (!empty($row['name'])) {
            $name = trim($row['name']);
            // Try last_name, first_name or first_name last_name
            if (str_contains($name, ',')) {
                [$last, $first] = array_map('trim', explode(',', $name, 2));
                $student = Student::whereRaw('LOWER(last_name) LIKE ?', [strtolower($last) . '%'])
                    ->whereRaw('LOWER(first_name) LIKE ?', [strtolower($first) . '%'])
                    ->first();
                if ($student) return $student;
            } else {
                $student = Student::whereRaw("LOWER(COALESCE(first_name, '') || ' ' || COALESCE(last_name, '')) LIKE ?", ['%' . strtolower($name) . '%'])->first();
                if ($student) return $student;
            }
        }

        return null;
    }

    /**
     * Commit individual student financial records into database.
     */
    protected function commitStudentFinancials(
        Student $student,
        int $schoolYearId,
        array $row,
        User $actor
    ): void {
        $gradeLevel = $student->grade_level;

        // 1. Fee items mapping
        $feeItems = [
            'tuition'     => ['name' => "Tuition Fee - {$gradeLevel}", 'amount' => (float)($row['tuition_fee'] ?? 0.00), 'type' => 'Tuition'],
            'osf'         => ['name' => "Other School Fees - {$gradeLevel}", 'amount' => (float)($row['osf'] ?? 0.00), 'type' => 'OSF'],
            'activity'    => ['name' => "Activity Fee - {$gradeLevel}", 'amount' => (float)($row['activity_fee'] ?? 0.00), 'type' => 'OSF'],
            'robotics'    => ['name' => "Robotics Fee - {$gradeLevel}", 'amount' => (float)($row['robotics_fee'] ?? 0.00), 'type' => 'OSF'],
        ];

        $createdFees = [];

        foreach ($feeItems as $key => $feeData) {
            if ($feeData['amount'] <= 0) {
                continue;
            }

            // Find or create fee structure template
            $feeStructure = FeeStructure::firstOrCreate(
                [
                    'name'           => $feeData['name'],
                    'school_year_id' => $schoolYearId,
                    'grade_level'    => $gradeLevel,
                ],
                [
                    'amount'    => $feeData['amount'],
                    'fee_type'  => $feeData['type'],
                    'is_active' => true,
                ]
            );

            // Create or update StudentFee assessment
            $discountAmount = 0.00;
            $discountType   = null;
            $discountRemarks= null;

            // If discount applies to this fee type (e.g. tuition discount, OSF discount, or general discount defaulting to tuition)
            $discountTarget = strtolower($row['discount_type'] ?? '');
            if (!empty($row['discount_amount'])) {
                if (str_contains($discountTarget, 'osf') && $key === 'osf') {
                    $discountAmount  = (float) $row['discount_amount'];
                    $discountType    = $row['discount_type'];
                    $discountRemarks = $row['discount_reason'] ?? 'Historical discount';
                } elseif (!str_contains($discountTarget, 'osf') && $key === 'tuition') {
                    $discountAmount  = (float) $row['discount_amount'];
                    $discountType    = $row['discount_type'];
                    $discountRemarks = $row['discount_reason'] ?? 'Historical discount';
                }
            }

            $netBalance = max(0.00, round($feeData['amount'] - $discountAmount, 2));

            $studentFee = StudentFee::updateOrCreate(
                [
                    'student_id'       => $student->id,
                    'fee_structure_id' => $feeStructure->id,
                    'school_year_id'   => $schoolYearId,
                ],
                [
                    'total_amount'       => $feeData['amount'],
                    'discount_amount'    => $discountAmount,
                    'discount_type'      => $discountType,
                    'discount_remarks'   => $discountRemarks,
                    'balance'            => $netBalance,
                    'amount_paid'        => 0.00,
                    'status'             => $netBalance <= 0 ? 'paid' : 'unpaid',
                ]
            );

            $createdFees[$key] = $studentFee;
        }

        // 2. Post historical payments
        $payments = $row['payments'] ?? [];
        foreach ($payments as $pRow) {
            $orNumber = trim($pRow['or_number'] ?? '');
            $pAmount  = round((float) ($pRow['amount'] ?? 0.00), 2);
            $pDate    = $pRow['date'] ?? today()->toDateString();
            $pMethod  = strtolower($pRow['method'] ?? 'cash');

            if ($pAmount <= 0) {
                continue;
            }

            // Distribute allocations across fees based on allocation breakdown if given
            $allocations = [];
            $tuitionAlloc = (float) ($pRow['alloc_tuition'] ?? 0.00);
            $osfAlloc     = (float) ($pRow['alloc_osf'] ?? 0.00);
            $otherAlloc   = (float) ($pRow['alloc_other'] ?? 0.00);

            if ($tuitionAlloc > 0 && isset($createdFees['tuition'])) {
                $allocations[] = ['student_fee_id' => $createdFees['tuition']->id, 'amount' => $tuitionAlloc];
            }
            if ($osfAlloc > 0 && isset($createdFees['osf'])) {
                $allocations[] = ['student_fee_id' => $createdFees['osf']->id, 'amount' => $osfAlloc];
            }
            if ($otherAlloc > 0) {
                $targetFee = $createdFees['activity'] ?? ($createdFees['robotics'] ?? null);
                if ($targetFee) {
                    $allocations[] = ['student_fee_id' => $targetFee->id, 'amount' => $otherAlloc];
                }
            }

            // If no specific allocation breakdown, allocate to available fee with positive balance
            if (empty($allocations)) {
                $remainingToAllocate = $pAmount;
                foreach ($createdFees as $fee) {
                    $fee->refresh();
                    if ($fee->balance > 0 && $remainingToAllocate > 0) {
                        $allocAmt = min($fee->balance, $remainingToAllocate);
                        $allocations[] = ['student_fee_id' => $fee->id, 'amount' => $allocAmt];
                        $remainingToAllocate -= $allocAmt;
                    }
                }
            }

            $this->postingService->postPayment([
                'student_id'       => $student->id,
                'amount'           => $pAmount,
                'payment_date'     => $pDate,
                'payment_method'   => $pMethod,
                'or_number'        => $orNumber ?: ('HIST-' . strtoupper(uniqid())),
                'reference_number' => $pRow['reference_number'] ?? null,
                'remarks'          => $pRow['remarks'] ?? 'Historical accounting file import',
                'allocations'      => $allocations,
            ], $actor);
        }
    }
}
