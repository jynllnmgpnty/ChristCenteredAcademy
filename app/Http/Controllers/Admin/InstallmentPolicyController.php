<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InstallmentPolicy;
use App\Models\SchoolYear;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InstallmentPolicyController extends Controller
{
    public function index(Request $request)
    {
        $schoolYears = SchoolYear::orderByDesc('start_date')->get();
        $selectedYearId = $request->input('school_year_id') ?: SchoolYear::where('is_current', true)->value('id');

        $policies = InstallmentPolicy::with('schoolYear')
            ->when($selectedYearId, fn($q) => $q->where('school_year_id', $selectedYearId))
            ->orderBy('grade_level')
            ->get();

        return view('admin.installment_policies.index', compact('policies', 'schoolYears', 'selectedYearId'));
    }

    public function create()
    {
        $schoolYears = SchoolYear::orderByDesc('start_date')->get();
        return view('admin.installment_policies.create', compact('schoolYears'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'                   => 'required|string|max:255',
            'grade_level'            => 'required|string|max:50',
            'school_year_id'         => 'required|exists:school_years,id',
            'payment_scheme'         => 'required|in:installment,full_payment',
            'downpayment_amount'     => 'required|numeric|min:0',
            'number_of_installments' => 'required|integer|min:1|max:24',
            'frequency'              => 'required|in:monthly,quarterly,semi_annual',
            'monthly_tuition_fee'    => 'nullable|numeric|min:0',
            'due_day_of_month'       => 'required|integer|min:1|max:31',
            'notes'                  => 'nullable|string',
            'is_active'              => 'nullable|boolean',
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        $policy = InstallmentPolicy::create($validated);

        if (class_exists(AuditLogger::class)) {
            AuditLogger::log('INSTALLMENT_POLICY_CREATED', "Created installment policy '{$policy->name}' for {$policy->grade_level}.", [
                'policy_id'      => $policy->id,
                'grade_level'    => $policy->grade_level,
                'school_year_id' => $policy->school_year_id,
            ]);
        }

        return redirect()->route('admin.installment-policies.index', ['school_year_id' => $policy->school_year_id])
            ->with('success', 'Installment policy created successfully.');
    }

    public function edit(InstallmentPolicy $installmentPolicy)
    {
        $schoolYears = SchoolYear::orderByDesc('start_date')->get();
        return view('admin.installment_policies.edit', compact('installmentPolicy', 'schoolYears'));
    }

    public function update(Request $request, InstallmentPolicy $installmentPolicy)
    {
        $validated = $request->validate([
            'name'                   => 'required|string|max:255',
            'grade_level'            => 'required|string|max:50',
            'school_year_id'         => 'required|exists:school_years,id',
            'payment_scheme'         => 'required|in:installment,full_payment',
            'downpayment_amount'     => 'required|numeric|min:0',
            'number_of_installments' => 'required|integer|min:1|max:24',
            'frequency'              => 'required|in:monthly,quarterly,semi_annual',
            'monthly_tuition_fee'    => 'nullable|numeric|min:0',
            'due_day_of_month'       => 'required|integer|min:1|max:31',
            'notes'                  => 'nullable|string',
            'is_active'              => 'nullable|boolean',
        ]);

        $validated['is_active'] = $request->boolean('is_active');

        $installmentPolicy->update($validated);

        if (class_exists(AuditLogger::class)) {
            AuditLogger::log('INSTALLMENT_POLICY_UPDATED', "Updated installment policy '{$installmentPolicy->name}'.", [
                'policy_id' => $installmentPolicy->id,
            ]);
        }

        return redirect()->route('admin.installment-policies.index', ['school_year_id' => $installmentPolicy->school_year_id])
            ->with('success', 'Installment policy updated successfully.');
    }

    public function destroy(InstallmentPolicy $installmentPolicy)
    {
        $syId = $installmentPolicy->school_year_id;
        $installmentPolicy->delete();

        return redirect()->route('admin.installment-policies.index', ['school_year_id' => $syId])
            ->with('success', 'Installment policy deleted successfully.');
    }
}

