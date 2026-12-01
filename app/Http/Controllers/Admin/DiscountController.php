<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Discount;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentDiscount;
use App\Services\AuditLogger;
use App\Services\Finance\FeeAssessmentManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DiscountController extends Controller
{
    public function __construct(
        protected FeeAssessmentManager $assessmentManager
    ) {}

    public function index(Request $request)
    {
        $query = Discount::with('schoolYear')->orderBy('is_active', 'desc')->orderBy('name');

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('category')) {
            $cat = $request->category;
            $query->where(function ($q) use ($cat) {
                $q->where('applies_to_category', 'like', "%{$cat}%");
            });
        }

        if ($request->filled('school_year_id')) {
            $query->where('school_year_id', $request->school_year_id);
        }

        $discounts = $query->paginate(15)->withQueryString();
        $schoolYears = SchoolYear::orderByDesc('start_date')->get();

        // Recent student discounts applied
        $recentStudentDiscounts = StudentDiscount::with(['student', 'discount', 'approver'])
            ->latest('id')
            ->take(10)
            ->get();

        return view('admin.discounts.index', compact('discounts', 'schoolYears', 'recentStudentDiscounts'));
    }

    public function create()
    {
        $schoolYears = SchoolYear::orderByDesc('start_date')->get();
        return view('admin.discounts.create', compact('schoolYears'));
    }

    public function store(Request $request)
    {
        // Handle array or string applies_to_category
        $rawCategories = $request->input('applies_to_category');
        if (is_array($rawCategories)) {
            $categories = array_values(array_filter(array_map('trim', $rawCategories)));
            $request->merge([
                'applies_to_category' => !empty($categories) ? implode(', ', $categories) : null,
            ]);
        }

        $validated = $request->validate([
            'name'                   => 'required|string|max:255',
            'code'                   => 'nullable|string|max:50|unique:discounts,code',
            'description'            => 'nullable|string',
            'type'                   => 'required|in:percentage,fixed_amount',
            'amount'                 => 'required|numeric|min:0.01',
            'applies_to_category'    => 'required|string|max:255',
            'applicable_grade_level' => 'nullable|string|max:50',
            'school_year_id'         => 'nullable|exists:school_years,id',
            'is_combinable'          => 'nullable|boolean',
            'requires_approval'      => 'nullable|boolean',
            'is_active'              => 'nullable|boolean',
        ], [
            'applies_to_category.required' => 'Please select at least one fee category that this discount applies to.',
        ]);

        $validated['is_combinable']     = $request->boolean('is_combinable');
        $validated['requires_approval'] = $request->boolean('requires_approval');
        $validated['is_active']         = $request->boolean('is_active', true);

        $discount = Discount::create($validated);

        if (class_exists(AuditLogger::class)) {
            AuditLogger::log('DISCOUNT_POLICY_CREATED', "Created discount policy '{$discount->name}' ({$discount->type}: {$discount->amount}).", [
                'discount_id' => $discount->id,
                'name'        => $discount->name,
                'amount'      => $discount->amount,
                'category'    => $discount->applies_to_category,
            ]);
        }

        return redirect()->route('admin.discounts.index')->with('success', 'Discount policy created successfully.');
    }

    public function edit(Discount $discount)
    {
        $schoolYears = SchoolYear::orderByDesc('start_date')->get();
        return view('admin.discounts.edit', compact('discount', 'schoolYears'));
    }

    public function update(Request $request, Discount $discount)
    {
        // Handle array or string applies_to_category
        $rawCategories = $request->input('applies_to_category');
        if (is_array($rawCategories)) {
            $categories = array_values(array_filter(array_map('trim', $rawCategories)));
            $request->merge([
                'applies_to_category' => !empty($categories) ? implode(', ', $categories) : null,
            ]);
        }

        $validated = $request->validate([
            'name'                   => 'required|string|max:255',
            'code'                   => ['nullable', 'string', 'max:50', Rule::unique('discounts', 'code')->ignore($discount->id)],
            'description'            => 'nullable|string',
            'type'                   => 'required|in:percentage,fixed_amount',
            'amount'                 => 'required|numeric|min:0.01',
            'applies_to_category'    => 'required|string|max:255',
            'applicable_grade_level' => 'nullable|string|max:50',
            'school_year_id'         => 'nullable|exists:school_years,id',
            'is_combinable'          => 'nullable|boolean',
            'requires_approval'      => 'nullable|boolean',
            'is_active'              => 'nullable|boolean',
        ], [
            'applies_to_category.required' => 'Please select at least one fee category that this discount applies to.',
        ]);

        $validated['is_combinable']     = $request->boolean('is_combinable');
        $validated['requires_approval'] = $request->boolean('requires_approval');
        $validated['is_active']         = $request->boolean('is_active');

        $discount->update($validated);

        if (class_exists(AuditLogger::class)) {
            AuditLogger::log('DISCOUNT_POLICY_UPDATED', "Updated discount policy '{$discount->name}' (ID: {$discount->id}).", [
                'discount_id' => $discount->id,
                'name'        => $discount->name,
                'amount'      => $discount->amount,
            ]);
        }

        return redirect()->route('admin.discounts.index')->with('success', 'Discount policy updated successfully.');
    }

    public function destroy(Discount $discount)
    {
        if ($discount->studentDiscounts()->exists()) {
            $discount->update(['is_active' => false]);
            $msg = "Discount policy '{$discount->name}' is applied to students and has been deactivated instead of deleted.";
        } else {
            $discount->delete();
            $msg = "Discount policy deleted successfully.";
        }

        return redirect()->route('admin.discounts.index')->with('success', $msg);
    }

    /**
     * Apply a discount policy to an individual student.
     */
    /**
     * Apply one or more discount policies to an individual student.
     */
    public function applyToStudent(Request $request, Student $student)
    {
        $validated = $request->validate([
            'discount_id'    => 'nullable|exists:discounts,id',
            'discount_ids'   => 'nullable|array',
            'discount_ids.*' => 'exists:discounts,id',
            'school_year_id' => 'nullable|exists:school_years,id',
            'remarks'        => 'nullable|string|max:255',
        ]);

        $ids = !empty($validated['discount_ids'])
            ? array_filter($validated['discount_ids'])
            : (!empty($validated['discount_id']) ? [$validated['discount_id']] : []);

        if (empty($ids)) {
            return back()->with('error', 'Please select at least one discount policy to apply.');
        }

        $schoolYearId = $validated['school_year_id'] ?: ($student->school_year_id ?: SchoolYear::where('is_current', true)->value('id'));
        $discounts = Discount::whereIn('id', $ids)->get();

        $appliedCount = 0;
        $appliedCodes = [];
        $errors = [];

        foreach ($discounts as $discount) {
            $res = $this->assessmentManager->applyStudentDiscountPolicy(
                $student,
                $discount,
                $schoolYearId,
                Auth::user(),
                $validated['remarks'] ?? null,
                true // forceAllowMultiple
            );

            if ($res['success']) {
                $appliedCount++;
                if (!empty($discount->code)) {
                    $appliedCodes[] = $discount->code;
                }
            } else {
                $errors[] = $res['message'];
            }
        }

        if ($appliedCount > 0) {
            $existingCodes = !empty($student->discount_code)
                ? array_filter(array_map('trim', explode(',', $student->discount_code)))
                : [];
            $allCodes = array_values(array_unique(array_filter(array_merge($existingCodes, $appliedCodes))));
            $codeString = !empty($allCodes) ? implode(', ', $allCodes) : null;

            $student->discount_code = $codeString;
            $student->save();
            $student->enrollments()->where('school_year_id', $schoolYearId)->update(['discount_code' => $codeString]);
        }

        if (!empty($errors) && $appliedCount === 0) {
            return back()->with('error', implode(' ', $errors));
        }

        $msg = $appliedCount === 1
            ? "Successfully applied discount to {$student->full_name}."
            : "Successfully applied {$appliedCount} discount policies to {$student->full_name}.";

        return back()->with('success', $msg);
    }

    /**
     * Revoke an applied student discount.
     */
    public function removeStudentDiscount(StudentDiscount $studentDiscount)
    {
        $student = $studentDiscount->student;
        $studentName = $student?->full_name ?? 'student';

        $this->assessmentManager->removeStudentDiscount($studentDiscount, Auth::user());

        return back()->with('success', "Discount removed from {$studentName}. Ledger updated.");
    }

    /**
     * Live AJAX validation for discount codes entered in SIS registration forms.
     * Supports single codes as well as multiple comma-separated codes.
     */
    public function validateCode(Request $request)
    {
        $raw = $request->input('codes') ?: $request->input('code', '');
        $codes = is_array($raw) ? $raw : array_filter(array_map('trim', explode(',', (string) $raw)));

        if (empty($codes)) {
            return response()->json([
                'valid'     => false,
                'message'   => 'Please enter or select at least one discount code.',
                'discounts' => [],
            ]);
        }

        $gradeLevel = $request->input('grade_level');
        $foundDiscounts = [];
        $invalidCodes = [];
        $ineligibleCodes = [];

        foreach ($codes as $c) {
            $clean = strtoupper(trim($c));
            if ($clean === '') {
                continue;
            }

            $discount = Discount::whereRaw('UPPER(code) = ?', [$clean])
                ->where('is_active', true)
                ->first();

            if (!$discount) {
                $invalidCodes[] = $c;
                continue;
            }

            if ($gradeLevel && $discount->applicable_grade_level && !in_array($discount->applicable_grade_level, ['All', 'All Levels'], true)) {
                $discountAliases = FeeAssessmentManager::getGradeAliases($discount->applicable_grade_level);
                $studentAliases = FeeAssessmentManager::getGradeAliases($gradeLevel);
                if (empty(array_intersect($discountAliases, $studentAliases))) {
                    $ineligibleCodes[] = "{$discount->code} (requires {$discount->applicable_grade_level})";
                    continue;
                }
            }

            $valLabel = $discount->isPercentage()
                ? "{$discount->amount}% off on {$discount->applies_to_category}"
                : "₱" . number_format($discount->amount, 2) . " fixed deduction on {$discount->applies_to_category}";

            $foundDiscounts[] = [
                'id'          => $discount->id,
                'code'        => $discount->code,
                'name'        => $discount->name,
                'type'        => $discount->type,
                'amount'      => (float) $discount->amount,
                'category'    => $discount->applies_to_category,
                'val_label'   => $valLabel,
                'description' => $discount->description,
            ];
        }

        $hasErrors = !empty($invalidCodes) || !empty($ineligibleCodes);
        $errMsgs = [];
        if (!empty($invalidCodes)) {
            $errMsgs[] = "Invalid or inactive code(s): " . implode(', ', $invalidCodes);
        }
        if (!empty($ineligibleCodes)) {
            $errMsgs[] = "Grade-ineligible code(s): " . implode(', ', $ineligibleCodes);
        }

        $summary = count($foundDiscounts) === 1
            ? "{$foundDiscounts[0]['name']} ({$foundDiscounts[0]['val_label']})"
            : count($foundDiscounts) . " active discounts selected";

        return response()->json([
            'valid'            => !empty($foundDiscounts) && !$hasErrors,
            'has_discounts'    => !empty($foundDiscounts),
            'discounts'        => $foundDiscounts,
            'discount'         => $foundDiscounts[0] ?? null,
            'invalid_codes'    => $invalidCodes,
            'ineligible_codes' => $ineligibleCodes,
            'message'          => !empty($errMsgs) ? implode('. ', $errMsgs) : "Valid discount selection: {$summary}.",
            'summary'          => $summary,
        ]);
    }

    /**
     * Retrieve list of active discount policies for modal selector.
     */
    public function availablePolicies(Request $request)
    {
        $gradeLevel = $request->input('grade_level');
        $query = Discount::where('is_active', true);

        if ($gradeLevel) {
            $gradeAliases = FeeAssessmentManager::getGradeAliases($gradeLevel);
            $query->where(function ($q) use ($gradeAliases) {
                $q->whereNull('applicable_grade_level')
                  ->orWhereIn('applicable_grade_level', ['All', 'All Levels'])
                  ->orWhereIn('applicable_grade_level', $gradeAliases);
            });
        }

        $discounts = $query->orderBy('name')->get()->map(function ($d) {
            $valLabel = $d->isPercentage()
                ? "{$d->amount}% off on " . ($d->applies_to_category ?: 'Assessment')
                : "₱" . number_format($d->amount, 2) . " off on " . ($d->applies_to_category ?: 'Assessment');

            return [
                'id'                     => $d->id,
                'code'                   => $d->code,
                'name'                   => $d->name,
                'type'                   => $d->type,
                'amount'                 => (float) $d->amount,
                'applies_to_category'    => $d->applies_to_category ?: 'Assessment',
                'applicable_grade_level' => $d->applicable_grade_level,
                'val_label'              => $valLabel,
                'description'            => $d->description,
            ];
        });

        return response()->json([
            'success'   => true,
            'discounts' => $discounts,
        ]);
    }
}

