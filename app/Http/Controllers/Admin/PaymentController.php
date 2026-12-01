<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Traits\SanitizesFormInput;
use App\Models\DocumentRequest;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\StudentFee;
use App\Models\Student;
use App\Models\SchoolYear;
use App\Models\Enrollment;
use App\Services\Finance\FeeAssessmentManager;
use App\Services\Finance\PaymentPostingService;
use App\Services\Finance\PaymentReversalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentController extends Controller
{
    use SanitizesFormInput;

    public function __construct(
        protected PaymentPostingService $postingService,
        protected PaymentReversalService $reversalService,
        protected FeeAssessmentManager $assessmentManager
    ) {}

    public function index(Request $request)
    {
        $query = Payment::with([
            'student.user',
            'studentFee.feeStructure',
            'allocations.studentFee.feeStructure',
            'processedBy',
            'voidedByUser',
        ]);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('or_number', 'like', '%' . $search . '%')
                  ->orWhere('reference_number', 'like', '%' . $search . '%')
                  ->orWhere('remarks', 'like', '%' . $search . '%')
                  ->orWhereHas('student', function($sq) use ($search) {
                      $sq->where('first_name', 'like', '%' . $search . '%')
                         ->orWhere('last_name', 'like', '%' . $search . '%')
                         ->orWhere('middle_name', 'like', '%' . $search . '%')
                         ->orWhere('student_number', 'like', '%' . $search . '%');
                  })
                  ->orWhereHas('studentFee.feeStructure', function($fq) use ($search) {
                      $fq->where('name', 'like', '%' . $search . '%');
                  });
            });
        }

        if ($request->filled('date')) {
            $query->whereDate('payment_date', $request->date);
        }

        if ($request->filled('payment_method')) {
            $query->where('payment_method', $request->payment_method);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('grade_level')) {
            $gradeAliases = FeeAssessmentManager::getGradeAliases($request->grade_level);
            $query->whereHas('student', function($sq) use ($gradeAliases) {
                $sq->whereIn('grade_level', $gradeAliases);
            });
        }

        // Summary calculations for cashier daily settlement (strictly posted collections)
        $postedQuery = (clone $query)->where('status', Payment::STATUS_POSTED);
        $totalAmount   = (float) (clone $postedQuery)->sum('amount');
        $gcashAmount   = (float) (clone $postedQuery)->where('payment_method', 'gcash')->sum('amount');
        $netCashAmount = (float) (clone $postedQuery)->where('payment_method', 'cash')->sum('amount');

        $perPage = $request->input('per_page', 25);
        $payments = $query->orderBy('payment_date', 'desc')->orderBy('id', 'desc')->paginate($perPage)->withQueryString();

        return view('admin.payments.index', compact('payments', 'totalAmount', 'gcashAmount', 'netCashAmount'));
    }

    public function create(Request $request)
    {
        $selectedStudentId = $request->query('student_id');
        $selectedDocRequestId = $request->query('document_request_id');
        if ($selectedDocRequestId && !$selectedStudentId) {
            $selectedStudentId = DocumentRequest::whereKey($selectedDocRequestId)->value('student_id');
        }

        // Academic Year Scoping: defaults to active school year with optional past/all year browsing
        $activeSchoolYear = SchoolYear::where('is_current', true)->first();
        $schoolYears = SchoolYear::orderByDesc('start_date')->get();

        $selectedSchoolYear = $request->query('school_year_id');
        if (!$request->has('school_year_id') && $activeSchoolYear) {
            $selectedSchoolYear = (string) $activeSchoolYear->id;
        }

        $studentQuery = Student::with(['studentFees.feeStructure', 'user', 'enrollments'])
            ->where(function ($q) {
                $q->whereNull('students.enrollment_status')
                  ->orWhere('students.enrollment_status', '!=', 'archived');
            });

        if ($selectedSchoolYear === 'all') {
            $targetSyId = $activeSchoolYear?->id;
            $studentQuery->where(function ($q) {
                $q->whereIn('students.enrollment_status', ['enrolled', 'pending'])
                  ->orWhereHas('studentFees', fn($fq) => $fq->where('balance', '>', 0));
            });
            if ($targetSyId) {
                $studentQuery->whereDoesntHave('enrollments', function ($eq) use ($targetSyId) {
                    $eq->where('school_year_id', $targetSyId)
                       ->where('enrollment_status', 'archived');
                });
            }
        } elseif (!empty($selectedSchoolYear)) {
            $syId = (int) $selectedSchoolYear;
            $targetSyId = $syId;

            // Strict School-Year Archive Exclusion: Never load archived enrollments
            $studentQuery->whereDoesntHave('enrollments', function ($eq) use ($syId) {
                $eq->where('school_year_id', $syId)
                   ->where('enrollment_status', 'archived');
            });

            $hasEnrollmentFacts = Enrollment::where('school_year_id', $syId)->exists();
            if ($hasEnrollmentFacts) {
                $studentQuery->where(function ($q) use ($syId) {
                    $q->whereHas('enrollments', function ($eq) use ($syId) {
                        $eq->where('school_year_id', $syId)
                           ->whereIn('enrollment_status', ['enrolled', 'pending']);
                    })->orWhere(function ($sq) use ($syId) {
                        $sq->where('students.school_year_id', $syId)
                           ->whereIn('students.enrollment_status', ['enrolled', 'pending'])
                           ->whereDoesntHave('enrollments');
                    })->orWhere(function ($dq) use ($syId) {
                        $dq->where(function ($sub) use ($syId) {
                            $sub->whereHas('enrollments', function ($eq) use ($syId) {
                                $eq->where('school_year_id', $syId)
                                   ->whereIn('enrollment_status', ['dropped', 'transferred']);
                            })->orWhere(function ($subq) use ($syId) {
                                $subq->where('students.school_year_id', $syId)
                                     ->whereIn('students.enrollment_status', ['dropped', 'transferred'])
                                     ->whereDoesntHave('enrollments');
                            });
                        })->whereHas('studentFees', function ($fq) use ($syId) {
                            $fq->where('school_year_id', $syId)
                               ->where('balance', '>', 0);
                        });
                    });
                });
            } else {
                $studentQuery->where('students.school_year_id', $syId)
                    ->where(function ($q) use ($syId) {
                        $q->whereIn('students.enrollment_status', ['enrolled', 'pending'])
                          ->orWhere(function ($dq) use ($syId) {
                              $dq->whereIn('students.enrollment_status', ['dropped', 'transferred'])
                                 ->whereHas('studentFees', function ($fq) use ($syId) {
                                     $fq->where('school_year_id', $syId)
                                        ->where('balance', '>', 0);
                                 });
                          });
                    });
            }
        } elseif ($activeSchoolYear) {
            $targetSyId = $activeSchoolYear->id;

            // Strict School-Year Archive Exclusion: Never load archived enrollments
            $studentQuery->whereDoesntHave('enrollments', function ($eq) use ($targetSyId) {
                $eq->where('school_year_id', $targetSyId)
                   ->where('enrollment_status', 'archived');
            });

            $hasEnrollmentFacts = Enrollment::where('school_year_id', $targetSyId)->exists();
            if ($hasEnrollmentFacts) {
                $studentQuery->where(function ($q) use ($targetSyId) {
                    $q->whereHas('enrollments', function ($eq) use ($targetSyId) {
                        $eq->where('school_year_id', $targetSyId)
                           ->whereIn('enrollment_status', ['enrolled', 'pending']);
                    })->orWhere(function ($sq) use ($targetSyId) {
                        $sq->where('students.school_year_id', $targetSyId)
                           ->whereIn('students.enrollment_status', ['enrolled', 'pending'])
                           ->whereDoesntHave('enrollments');
                    })->orWhere(function ($dq) use ($targetSyId) {
                        $dq->where(function ($sub) use ($targetSyId) {
                            $sub->whereHas('enrollments', function ($eq) use ($targetSyId) {
                                $eq->where('school_year_id', $targetSyId)
                                   ->whereIn('enrollment_status', ['dropped', 'transferred']);
                            })->orWhere(function ($subq) use ($targetSyId) {
                                $subq->where('students.school_year_id', $targetSyId)
                                     ->whereIn('students.enrollment_status', ['dropped', 'transferred'])
                                     ->whereDoesntHave('enrollments');
                            });
                        })->whereHas('studentFees', function ($fq) use ($targetSyId) {
                            $fq->where('school_year_id', $targetSyId)
                               ->where('balance', '>', 0);
                        });
                    });
                });
            } else {
                $studentQuery->where('students.school_year_id', $targetSyId)
                    ->whereIn('students.enrollment_status', ['enrolled', 'pending']);
            }
        } else {
            $targetSyId = null;
            $studentQuery->whereIn('students.enrollment_status', ['enrolled', 'pending']);
        }

        $students = $studentQuery->orderBy('last_name')->get();

        // If a specific student was targeted, ensure they are present and assessed (excluding archived)
        if ($selectedStudentId) {
            if (!$students->contains('id', (int) $selectedStudentId)) {
                $targeted = Student::with(['studentFees.feeStructure', 'user', 'enrollments'])
                    ->where(function ($q) {
                        $q->whereNull('enrollment_status')
                          ->orWhere('enrollment_status', '!=', 'archived');
                    })
                    ->when($targetSyId, function ($q) use ($targetSyId) {
                        $q->whereDoesntHave('enrollments', function ($eq) use ($targetSyId) {
                            $eq->where('school_year_id', $targetSyId)
                               ->where('enrollment_status', 'archived');
                        });
                    })
                    ->find($selectedStudentId);
                if ($targeted) {
                    $students->prepend($targeted);
                }
            }
            $targetStudent = $students->firstWhere('id', (int) $selectedStudentId);
            if ($targetStudent) {
                try {
                    $this->assessmentManager->assessStudent($targetStudent, $targetSyId, false, true);
                } catch (\Throwable $fe) {
                    \Illuminate\Support\Facades\Log::warning("On-demand fee assessment failed: " . $fe->getMessage());
                }
            }
        }

        // For enrolled or pending students in list, ensure all active fee structures for their grade level are assessed
        $emptyTemplateKeys = [];
        foreach ($students as $student) {
            $activeEnrollment = $student->enrollments?->firstWhere('school_year_id', $targetSyId);
            $effectiveGrade = $activeEnrollment?->grade_level ?: $student->grade_level;
            $effectiveStatus = $activeEnrollment?->enrollment_status ?: $student->enrollment_status;

            if (in_array($effectiveStatus, ['enrolled', 'pending'], true) && $student->enrollment_status !== 'archived') {
                $cacheKey = ($targetSyId ?? 'cur') . ':' . strtolower((string) $effectiveGrade);
                if (isset($emptyTemplateKeys[$cacheKey])) {
                    continue;
                }
                try {
                    $assessed = $this->assessmentManager->assessStudent($student, $targetSyId, false, true);
                    if (($assessed['success'] ?? true) === false) {
                        $emptyTemplateKeys[$cacheKey] = true;
                    }
                } catch (\Throwable $fe) {
                    // Suppress and continue
                }
            }
        }

        // Authoritatively refresh fee records & unpaid document requests so UI collections match the fresh database state
        $students->load([
            'studentFees.feeStructure',
            'documentRequests' => fn ($q) => $q->with('documentType')
                ->where('is_paid', false)
                ->where('status', '!=', 'rejected')
                ->where('fee_amount', '>', 0)
                ->orderByDesc('id'),
        ]);

        $recentWith = ['student.user', 'studentFee.feeStructure'];
        if (\Illuminate\Support\Facades\Schema::hasColumn('document_requests', 'payment_id')) {
            $recentWith[] = 'documentRequests.documentType';
        }

        $recentPayments = Payment::with($recentWith)
            ->where('status', Payment::STATUS_POSTED)
            ->latest('payment_date')
            ->latest('id')
            ->take(5)
            ->get();

        return view('admin.payments.create', compact(
            'students',
            'recentPayments',
            'selectedStudentId',
            'selectedDocRequestId',
            'schoolYears',
            'selectedSchoolYear',
            'activeSchoolYear',
            'targetSyId'
        ));
    }

    public function store(Request $request)
    {
        $this->sanitizeCommonInputs($request, ['amount', 'tuition_amount', 'osf_amount', 'others_amount']);

        $validated = $request->validate([
            'student_fee_id'         => 'nullable|exists:student_fees,id',
            'student_id'             => 'nullable|exists:students,id',
            'amount'                 => 'required_without_all:fees,document_request_ids|nullable|numeric|min:0.01',
            'payment_date'           => 'required|date',
            'payment_method'         => 'required|in:cash,check,bank_transfer,gcash',
            'or_number'              => 'nullable|string|max:50',
            'reference_number'       => 'nullable|string|max:100',
            'remarks'                => 'nullable|string|max:500',
            'general_remarks'        => 'nullable|string|max:500',
            'description'            => 'nullable|string|max:500',
            'period_label'           => 'nullable|string|max:100',
            'tuition_amount'         => 'nullable|numeric|min:0',
            'osf_amount'             => 'nullable|numeric|min:0',
            'others_amount'          => 'nullable|numeric|min:0',
            'fees'                   => 'nullable|array',
            'fees.*.student_fee_id'  => 'required_with:fees|exists:student_fees,id',
            'fees.*.amount'          => 'nullable|numeric|min:0',
            'fees.*.kind'            => 'nullable|string|max:100',
            'fees.*.selected'        => 'nullable',
            'document_request_ids'   => 'nullable|array',
            'document_request_ids.*' => 'exists:document_requests,id',
        ]);

        $docRequestIds = array_values(array_unique(array_filter(array_map('intval', (array) ($validated['document_request_ids'] ?? [])))));

        if (empty($validated['student_fee_id']) && empty($validated['student_id']) && empty($validated['fees']) && empty($docRequestIds)) {
            throw ValidationException::withMessages([
                'student_id' => 'Please select a pupil, fee account, or other payment item to record payment.',
            ]);
        }

        // Branch 1: Modern Multi-Fee Cards & Other Payments (Document Requests) Encoding Flow
        $hasFeesPayload = $request->filled('fees') && is_array($request->input('fees'));
        if ($hasFeesPayload || !empty($docRequestIds)) {
            $allocations = [];
            $feeTotal = 0.0;
            $docTotal = 0.0;
            $kindsList = [];
            $primaryFeeId = null;

            if ($hasFeesPayload) {
                $feesInput = $request->input('fees');
                $activeFees = array_filter($feesInput, function ($item) {
                    $isSelected = isset($item['selected']) && ($item['selected'] === '1' || $item['selected'] === 1 || $item['selected'] === true || $item['selected'] === 'true' || $item['selected'] === 'on');
                    $hasAmount = isset($item['amount']) && (float) $item['amount'] > 0;
                    return $isSelected || $hasAmount;
                });

                if (empty($activeFees) && empty($docRequestIds)) {
                    throw ValidationException::withMessages([
                        'fees' => 'Please select at least one assessed fee account or document request to settle.',
                    ]);
                }

                foreach ($activeFees as $item) {
                    $feeId = $item['student_fee_id'] ?? null;
                    $feeAmount = round((float) ($item['amount'] ?? 0), 2);
                    if (!$feeId || $feeAmount <= 0) {
                        continue;
                    }

                    $studentFee = StudentFee::with('feeStructure')->find($feeId);
                    if (!$studentFee) {
                        continue;
                    }

                    $currentBal = (float) $studentFee->balance;
                    if ($currentBal <= 0) {
                        throw ValidationException::withMessages([
                            'fees' => "The fee '{$studentFee->feeStructure?->name}' has already been fully settled (₱0.00).",
                        ]);
                    }

                    if ($feeAmount > $currentBal) {
                        $feeName = $studentFee->feeStructure?->name ?? 'Fee #' . $studentFee->id;
                        throw ValidationException::withMessages([
                            'fees' => "Amount for {$feeName} (₱" . number_format($feeAmount, 2) . ") cannot exceed its remaining balance of ₱" . number_format($currentBal, 2) . ".",
                        ]);
                    }

                    $rawType = strtolower($studentFee->feeStructure?->fee_type ?? '');
                    $rawName = strtolower($studentFee->feeStructure?->name ?? '');

                    if ($rawType === 'tuition' || str_contains($rawName, 'tuition')) {
                        $category = 'tuition';
                    } elseif ($rawType === 'osf' || str_contains($rawName, 'osf') || str_contains($rawName, 'other school fee') || str_contains($rawName, 'operational service')) {
                        $category = 'osf';
                    } else {
                        $category = 'other';
                    }

                    $kind = trim($item['kind'] ?? '');
                    if ($kind === '') {
                        $kind = $studentFee->feeStructure?->name ?? 'Fee Payment';
                    }

                    $allocations[] = [
                        'student_fee_id' => $studentFee->id,
                        'amount'         => $feeAmount,
                        'fee_category'   => $category,
                        'period_label'   => $kind,
                        'remarks'        => $kind,
                    ];

                    $feeTotal += $feeAmount;
                    $kindsList[] = $kind;
                    if (!$primaryFeeId) {
                        $primaryFeeId = $studentFee->id;
                    }
                    if (empty($validated['student_id'])) {
                        $validated['student_id'] = $studentFee->student_id;
                    }
                }
            }

            if (!empty($docRequestIds)) {
                $docRequests = DocumentRequest::with('documentType')
                    ->whereIn('id', $docRequestIds)
                    ->get();

                if ($docRequests->isEmpty()) {
                    throw ValidationException::withMessages([
                        'document_request_ids' => 'Selected document request(s) could not be found.',
                    ]);
                }

                if (empty($validated['student_id'])) {
                    $validated['student_id'] = $docRequests->first()->student_id;
                }

                foreach ($docRequests as $dr) {
                    if ((int) $dr->student_id !== (int) $validated['student_id']) {
                        throw ValidationException::withMessages([
                            'document_request_ids' => "Document request #{$dr->tracking_number} belongs to another pupil.",
                        ]);
                    }
                    if ($dr->is_paid) {
                        throw ValidationException::withMessages([
                            'document_request_ids' => "Document request #{$dr->tracking_number} has already been paid.",
                        ]);
                    }
                    $drFee = round((float) $dr->fee_amount, 2);
                    if ($drFee <= 0) {
                        continue;
                    }
                    $docTotal += $drFee;
                    $docLabel = ($dr->documentType?->name ?? 'Document Request') . " (#{$dr->tracking_number})";
                    $kindsList[] = $docLabel;
                }
            }

            $totalAmount = round($feeTotal + $docTotal, 2);

            if ((empty($allocations) && empty($docRequestIds)) || $totalAmount <= 0) {
                throw ValidationException::withMessages([
                    'fees' => 'Please enter a valid payment amount greater than zero for at least one selected fee account or other payment item.',
                ]);
            }

            $validated['allocations'] = $allocations;
            $validated['document_request_ids'] = $docRequestIds;
            $validated['amount'] = $totalAmount;
            $validated['student_fee_id'] = $primaryFeeId;

            // Compile descriptive remarks summarizing all paid items
            $customDesc = trim($request->input('description') ?? $request->input('general_remarks') ?? '');
            $compiledRemarks = implode(', ', $kindsList);
            if ($customDesc !== '') {
                if ($compiledRemarks !== '') {
                    if (!str_contains($compiledRemarks, $customDesc)) {
                        $compiledRemarks .= ' — ' . $customDesc;
                    }
                } else {
                    $compiledRemarks = $customDesc;
                }
            }
            $validated['remarks'] = $compiledRemarks;
        } else {
            // Branch 2: Legacy Single Payment or Manual Breakdown Allocation
            if (empty($validated['student_fee_id']) && empty($validated['student_id'])) {
                throw ValidationException::withMessages([
                    'student_fee_id' => 'Please select a student fee account or student profile.',
                ]);
            }

            $allocations = [];
            if ($request->filled('tuition_amount') && (float)$request->tuition_amount > 0) {
                $allocations[] = [
                    'fee_category' => 'tuition',
                    'amount'       => (float)$request->tuition_amount,
                    'period_label' => $request->period_label,
                ];
            }
            if ($request->filled('osf_amount') && (float)$request->osf_amount > 0) {
                $allocations[] = [
                    'fee_category' => 'osf',
                    'amount'       => (float)$request->osf_amount,
                    'period_label' => $request->period_label,
                ];
            }
            if ($request->filled('others_amount') && (float)$request->others_amount > 0) {
                $allocations[] = [
                    'fee_category' => 'other',
                    'amount'       => (float)$request->others_amount,
                    'period_label' => $request->period_label,
                ];
            }
            if (!empty($allocations)) {
                $validated['allocations'] = $allocations;
            }
        }

        // Post through authoritative service
        $payment = $this->postingService->postPayment($validated, Auth::user());

        return redirect()->route('admin.payments.index')
            ->with('success', "Payment recorded successfully (OR #{$payment->or_number}). A receipt has been issued.");
    }

    public function show(Payment $payment)
    {
        $payment->load([
            'student.user',
            'studentFee.feeStructure',
            'allocations.studentFee.feeStructure',
            'processedBy',
            'voidedByUser',
        ]);

        return view('admin.payments.show', compact('payment'));
    }

    public function edit(Payment $payment)
    {
        if ($payment->isVoided()) {
            return redirect()->route('admin.payments.index')
                ->with('error', 'Cannot edit a voided payment transaction.');
        }

        $payment->load([
            'student.user',
            'student.enrollments',
            'student.studentFees.feeStructure',
            'studentFee.feeStructure',
            'allocations.studentFee.feeStructure',
            'processedBy',
        ]);

        // Ensure student fees are loaded and assessed
        if ($payment->student && $payment->student->studentFees->isEmpty()) {
            try {
                $this->assessmentManager->assessStudent($payment->student, $payment->student->school_year_id, false, true);
                $payment->student->load(['studentFees.feeStructure']);
            } catch (\Throwable $e) {
                // Continue safely
            }
        }

        return view('admin.payments.edit', compact('payment'));
    }

    public function update(Request $request, Payment $payment)
    {
        if ($payment->isVoided()) {
            return redirect()->route('admin.payments.index')
                ->with('error', 'Cannot modify a voided payment transaction.');
        }

        $this->sanitizeCommonInputs($request, ['amount']);

        $validated = $request->validate([
            'amount'           => 'required|numeric|min:0.01',
            'payment_date'     => 'required|date',
            'payment_method'   => 'required|in:cash,check,bank_transfer,gcash',
            'or_number'        => 'required|string|max:50|unique:payments,or_number,' . $payment->id,
            'reference_number' => 'nullable|string|max:100',
            'remarks'          => 'nullable|string|max:500',
            'allocations'      => 'nullable|array',
            'allocations.*'    => 'nullable|numeric|min:0',
        ]);

        $payment->load(['student.user', 'studentFee', 'allocations.studentFee']);

        DB::transaction(function () use ($payment, $validated, $request) {
            $oldAmount = (float) $payment->amount;
            $newAmount = (float) $validated['amount'];
            $amountDiff = $newAmount - $oldAmount;

            $hasExplicitAllocations = $request->has('allocations') && is_array($request->input('allocations'));
            $submittedAllocations = collect($request->input('allocations', []))
                ->map(fn($amt) => round((float)$amt, 2))
                ->filter(fn($amt) => $amt > 0);

            if ($hasExplicitAllocations && $submittedAllocations->isNotEmpty()) {
                $allocSum = round($submittedAllocations->sum(), 2);
                if (abs($allocSum - $newAmount) > 0.05) {
                    $newAmount = $allocSum;
                    $validated['amount'] = $allocSum;
                }

                $existingFeeIds = $payment->allocations->pluck('student_fee_id')->filter()->all();
                if ($payment->student_fee_id) {
                    $existingFeeIds[] = $payment->student_fee_id;
                }
                $newFeeIds = $submittedAllocations->keys()->map(fn($k) => (int)$k)->all();
                $allAffectedFeeIds = array_unique(array_merge($existingFeeIds, $newFeeIds));

                $studentFees = StudentFee::with('feeStructure')
                    ->where('student_id', $payment->student_id)
                    ->whereIn('id', $allAffectedFeeIds)
                    ->get()
                    ->keyBy('id');

                foreach ($submittedAllocations as $feeId => $allocAmt) {
                    $sf = $studentFees->get($feeId);
                    if (!$sf) {
                        continue;
                    }
                    $currentAlloc = (float) ($payment->allocations->firstWhere('student_fee_id', $feeId)?->amount ?? ($payment->student_fee_id == $feeId ? $oldAmount : 0.0));
                    $maxCap = round((float)$sf->balance + $currentAlloc, 2);
                    if ($allocAmt > $maxCap + 0.01) {
                        $feeName = $sf->feeStructure?->name ?? "Fee #{$feeId}";
                        throw ValidationException::withMessages([
                            "allocations.{$feeId}" => "Allocation for {$feeName} (₱" . number_format($allocAmt, 2) . ") cannot exceed remaining capacity (₱" . number_format($maxCap, 2) . ").",
                        ]);
                    }
                }

                // Delete previous allocations
                $payment->allocations()->delete();

                // Insert updated allocations
                foreach ($submittedAllocations as $feeId => $allocAmt) {
                    $sf = $studentFees->get($feeId);
                    $category = $sf ? $this->postingService->inferCategoryFromStudentFee($sf) : 'other';
                    $periodLabel = $sf?->feeStructure?->name ?? 'Fee #' . $feeId;

                    PaymentAllocation::create([
                        'payment_id'     => $payment->id,
                        'student_fee_id' => $feeId,
                        'amount'         => $allocAmt,
                        'fee_category'   => $category,
                        'period_label'   => $periodLabel,
                        'remarks'        => $validated['remarks'] ?? null,
                    ]);
                }

                $validated['student_fee_id'] = $submittedAllocations->keys()->first();
                unset($validated['allocations']);
                $payment->update($validated);

                // Recalculate balances for all affected fees
                foreach ($allAffectedFeeIds as $fId) {
                    $sf = $studentFees->get($fId) ?: StudentFee::find($fId);
                    $sf?->recalculateFromAllocations();
                }
            } else {
                unset($validated['allocations']);
                $payment->update($validated);

                if (abs($amountDiff) > 0.001) {
                    $allocations = $payment->allocations;
                    if ($allocations->count() === 1) {
                        $alloc = $allocations->first();
                        $alloc->update(['amount' => $newAmount]);
                        $alloc->studentFee?->recalculateFromAllocations();
                    } elseif ($allocations->count() > 1 && $oldAmount > 0) {
                        $ratio = $newAmount / $oldAmount;
                        $runningAllocTotal = 0.0;
                        $allocCount = $allocations->count();
                        foreach ($allocations as $idx => $alloc) {
                            if ($idx === $allocCount - 1) {
                                $allocAmount = round($newAmount - $runningAllocTotal, 2);
                            } else {
                                $allocAmount = round($alloc->amount * $ratio, 2);
                                $runningAllocTotal += $allocAmount;
                            }
                            $alloc->update(['amount' => $allocAmount]);
                            $alloc->studentFee?->recalculateFromAllocations();
                        }
                    } elseif ($payment->studentFee) {
                        $payment->studentFee->recalculateFromAllocations();
                    }
                }
            }

            // Sync installment schedule if applicable
            if ($payment->student && $payment->student->isInstallment()) {
                try {
                    app(\App\Services\Finance\InstallmentPlanManager::class)
                        ->syncPlanWithAssessments($payment->student, $payment->student->school_year_id);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning("Installment sync on payment update failed: " . $e->getMessage());
                }
            }

            if (class_exists(\App\Services\AuditLogger::class)) {
                \App\Services\AuditLogger::log(
                    'PAYMENT_UPDATE',
                    "Updated Payment #{$payment->id} (OR #{$payment->or_number}) for Student {$payment->student?->full_name}. New Amount: ₱" . number_format((float)$payment->amount, 2),
                    [
                        'payment_id' => $payment->id,
                        'student_id' => $payment->student_id,
                        'or_number'  => $payment->or_number,
                        'old_amount' => $oldAmount,
                        'new_amount' => (float)$payment->amount,
                    ]
                );
            }
        });

        return redirect()->route('admin.payments.index')
            ->with('success', "Payment #{$payment->id} (OR #{$payment->or_number}) updated successfully.");
    }

    /**
     * Non-destructive void / reversal of payment transaction.
     */
    public function destroy(Request $request, Payment $payment)
    {
        $reason = $request->input('reason', 'Administrative Cancellation via Cashier Terminal');

        $this->reversalService->voidPayment($payment, Auth::user(), $reason);

        return redirect()->route('admin.payments.index')
            ->with('success', "Payment #{$payment->id} (OR #{$payment->or_number}) has been voided. Student ledger balances restored.");
    }
}
