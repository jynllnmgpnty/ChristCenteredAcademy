<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FeeStructure;
use App\Models\SchoolYear;
use App\Services\AuditLogger;
use App\Services\Finance\FeeAssessmentManager;
use App\Services\Finance\InstallmentPolicyManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FeeController extends Controller
{
    public function __construct(
        protected FeeAssessmentManager $assessmentManager
    ) {}

    public function index(Request $request)
    {
        $status = $request->query('status', 'active'); // 'active' (default), 'archived', 'all'

        $query = FeeStructure::with('schoolYear')->orderBy('school_year_id', 'desc')->orderBy('name');

        if ($status === 'active') {
            $query->active();
        } elseif ($status === 'archived') {
            $query->where(function ($q) {
                $q->where('is_active', false)->orWhereNotNull('retired_at');
            });
        }

        if ($request->filled('grade_level')) {
            $gradeAliases = FeeAssessmentManager::getGradeAliases($request->grade_level);
            $query->whereIn('grade_level', $gradeAliases);
        }

        if ($request->filled('school_year_id')) {
            $query->where('school_year_id', $request->school_year_id);
        }

        $fees = $query->paginate(15)->withQueryString();
        $schoolYears = SchoolYear::orderByDesc('start_date')->get();

        $activeCount = FeeStructure::active()->count();
        $archivedCount = FeeStructure::where(function ($q) {
            $q->where('is_active', false)->orWhereNotNull('retired_at');
        })->count();

        return view('admin.fees.index', compact('fees', 'schoolYears', 'status', 'activeCount', 'archivedCount'));
    }

    public function create()
    {
        $schoolYears = SchoolYear::orderByDesc('start_date')->get();
        return view('admin.fees.create', compact('schoolYears'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'           => 'required|string|max:255',
            'grade_level'    => 'required|string',
            'school_year_id' => 'required|exists:school_years,id',
            'amount'         => 'required|numeric|min:0',
            'fee_type'       => 'required|string|max:100',
            'description'    => 'nullable|string',
        ]);

        $fee = FeeStructure::create($validated);

        if (class_exists(AuditLogger::class)) {
            AuditLogger::log('FEE_STRUCTURE_CREATED', "Created fee structure '{$fee->name}' (₱" . number_format($fee->amount, 2) . ") for {$fee->grade_level}.", [
                'fee_id'         => $fee->id,
                'name'           => $fee->name,
                'amount'         => $fee->amount,
                'grade_level'    => $fee->grade_level,
                'school_year_id' => $fee->school_year_id,
            ]);
        }

        return redirect()->route('admin.fees.index')->with('success', 'Fee structure created successfully.');
    }

    public function edit(FeeStructure $fee)
    {
        $schoolYears = SchoolYear::orderByDesc('start_date')->get();
        return view('admin.fees.edit', compact('fee', 'schoolYears'));
    }

    public function update(Request $request, FeeStructure $fee)
    {
        $validated = $request->validate([
            'name'           => 'required|string|max:255',
            'grade_level'    => 'required|string',
            'school_year_id' => 'required|exists:school_years,id',
            'amount'         => 'required|numeric|min:0',
            'fee_type'       => 'required|string|max:100',
            'description'    => 'nullable|string',
        ]);

        $oldAmount = (float) $fee->amount;
        $fee->update($validated);
        $newAmount = (float) $fee->amount;

        $syncedMessage = '';
        if ($oldAmount !== $newAmount) {
            $syncedCount = $this->assessmentManager->syncFeeStructureUpdate($fee, $oldAmount, $newAmount);
            if ($syncedCount > 0) {
                $syncedMessage = " Synchronized updated amount across {$syncedCount} student fee account(s).";
            }
        }

        if (class_exists(AuditLogger::class)) {
            AuditLogger::log('FEE_STRUCTURE_UPDATED', "Updated fee structure '{$fee->name}' (ID: {$fee->id}).{$syncedMessage}", [
                'fee_id'      => $fee->id,
                'name'        => $fee->name,
                'old_amount'  => $oldAmount,
                'new_amount'  => $newAmount,
                'grade_level' => $fee->grade_level,
            ]);
        }

        return redirect()->route('admin.fees.index')->with('success', 'Fee structure updated successfully.' . $syncedMessage);
    }

    /**
     * Delete or safely retire fee structure if already referenced in student fee assessments.
     */
    public function destroy(FeeStructure $fee)
    {
        $feeName = $fee->name;
        $feeId = $fee->id;

        // Check if any actual payments or allocations have been recorded for this fee structure
        if ($fee->hasPayments()) {
            $fee->retire();
            $message = "Fee structure '{$feeName}' has recorded student payments and was safely archived rather than deleted to protect financial accounting records.";

            if (class_exists(AuditLogger::class)) {
                AuditLogger::log('FEE_STRUCTURE_RETIRED', $message, ['fee_id' => $feeId]);
            }

            return redirect()->route('admin.fees.index')->with('warning', $message);
        }

        // No payments recorded: permanently delete fee structure and clean up uncollected assessment records
        DB::transaction(function () use ($fee, $feeName, $feeId) {
            $studentIds = $fee->studentFees()->pluck('student_id')->unique();
            $schoolYearId = $fee->school_year_id;

            // Delete uncollected student fee records
            $fee->studentFees()->delete();

            // Delete the fee structure itself
            $fee->delete();

            // Re-sync installment schedules for affected students
            try {
                $installmentManager = app(InstallmentPolicyManager::class);
                if ($installmentManager && $studentIds->isNotEmpty()) {
                    $students = \App\Models\Student::whereIn('id', $studentIds)->get();
                    foreach ($students as $student) {
                        $installmentManager->syncPlanWithAssessments($student, $schoolYearId);
                    }
                }
            } catch (\Throwable $e) {
                // Non-blocking installment schedule sync
            }

            if (class_exists(AuditLogger::class)) {
                AuditLogger::log('FEE_STRUCTURE_DELETED', "Permanently deleted fee structure '{$feeName}'.", ['fee_id' => $feeId]);
            }
        });

        return redirect()->route('admin.fees.index')->with('success', "Fee structure '{$feeName}' was deleted successfully.");
    }

    /**
     * Restore an archived fee structure back to active status.
     */
    public function restore(FeeStructure $fee)
    {
        $fee->restore();

        if (class_exists(AuditLogger::class)) {
            AuditLogger::log('FEE_STRUCTURE_RESTORED', "Restored fee structure '{$fee->name}' to active schedules.", ['fee_id' => $fee->id]);
        }

        return redirect()->route('admin.fees.index')->with('success', "Fee structure '{$fee->name}' was restored to active schedules.");
    }

    /**
     * Batch assess active fee structures to enrolled students.
     */
    public function batchAssess(Request $request)
    {
        $validated = $request->validate([
            'grade_level'    => 'nullable|string',
            'school_year_id' => 'nullable|exists:school_years,id',
            'preview'        => 'nullable|boolean',
        ]);

        $previewOnly = $request->boolean('preview');

        if (!empty($validated['grade_level'])) {
            $result = $this->assessmentManager->batchAssessGradeLevel(
                $validated['grade_level'],
                $validated['school_year_id'] ?? null,
                $previewOnly
            );
        } else {
            $result = $this->assessmentManager->batchAssessAllEnrolled(
                $validated['school_year_id'] ?? null,
                $previewOnly
            );
        }

        if ($request->wantsJson()) {
            return response()->json($result);
        }

        return redirect()->route('admin.fees.index')->with('success', $result['message']);
    }
}
