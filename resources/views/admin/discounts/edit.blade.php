@extends('layouts.dashboard')

@section('title', 'Edit Discount Policy - Finance Administration')
@section('page_title', 'Edit Discount Policy')

@section('content')
<style>
    .discount-form-wrapper {
        display: grid;
        grid-template-columns: 1.35fr 0.95fr;
        gap: 24px;
        align-items: start;
    }
    .form-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 26px 28px;
        box-shadow: 0 4px 18px rgba(7, 9, 90, 0.04);
    }
    .preview-card {
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 16px;
        padding: 24px;
        box-shadow: 0 8px 24px rgba(7, 9, 90, 0.06);
        position: sticky;
        top: 24px;
    }
    .form-label {
        display: block;
        font-weight: 800;
        margin-bottom: 6px;
        color: #07095a;
        font-size: 0.82rem;
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }
    .form-input-control {
        width: 100%;
        padding: 10px 14px;
        border: 1.5px solid #cbd5e1;
        border-radius: 10px;
        font-size: 0.88rem;
        color: #1e293b;
        background: #f8fafc;
        transition: all 0.2s ease;
        box-sizing: border-box;
    }
    .form-input-control:focus {
        background: #ffffff;
        border-color: #07095a;
        outline: none;
        box-shadow: 0 0 0 3px rgba(7, 9, 90, 0.12);
    }
    .input-addon-group {
        position: relative;
        display: flex;
        align-items: center;
    }
    .input-addon-prefix {
        position: absolute;
        left: 14px;
        font-weight: 800;
        color: #64748b;
        font-size: 0.9rem;
        pointer-events: none;
    }
    .input-addon-control {
        padding-left: 32px !important;
    }

    @media (max-width: 960px) {
        .discount-form-wrapper { grid-template-columns: 1fr; }
        .preview-card { position: static; }
    }
</style>

{{-- Breadcrumb Navigation --}}
<div style="display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 20px; flex-wrap: wrap;">
    <div style="display: flex; align-items: center; gap: 8px; font-size: 0.85rem; color: #64748b;">
        <a href="{{ route('admin.discounts.index') }}" style="color: #07095a; text-decoration: none; font-weight: 700;">Discount Policies</a>
        <span>/</span>
        <span style="font-weight: 600; color: #1e293b;">Edit Policy: {{ $discount->name }}</span>
    </div>
    <div style="display: flex; align-items: center; gap: 8px;">
        <a href="{{ route('admin.discounts.index') }}" class="btn" style="background: #f1f5f9; color: #334155; text-decoration: none; padding: 8px 16px; border-radius: 8px; font-weight: 700; font-size: 0.82rem; display: inline-flex; align-items: center; gap: 6px;">
            <i data-lucide="arrow-left" style="width: 14px; height: 14px;"></i>
            <span>Back to Discounts</span>
        </a>
    </div>
</div>

{{-- Validation Error Banner --}}
@if($errors->any())
    <div class="alert alert-danger" style="margin-bottom: 20px; padding: 14px 18px; border-radius: 10px; background: #fee2e2; color: #991b1b; font-weight: 600; border: 1px solid #fecaca;">
        <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px;">
            <i data-lucide="alert-triangle" style="width: 18px; height: 18px;"></i>
            <strong>Please correct the following errors:</strong>
        </div>
        <ul style="margin: 0; padding-left: 24px; font-size: 0.85rem;">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="discount-form-wrapper">
    {{-- Left Column: Form Fields --}}
    <div class="form-card">
        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 18px; border-bottom: 1.5px solid #f1f5f9; padding-bottom: 14px;">
            <div style="width: 36px; height: 36px; border-radius: 8px; background: rgba(7, 9, 90, 0.08); color: #07095a; display: flex; align-items: center; justify-content: center;">
                <i data-lucide="edit-3" style="width: 20px; height: 20px;"></i>
            </div>
            <div>
                <h3 style="margin: 0; font-size: 1.05rem; font-weight: 800; color: #07095a;">Edit Policy Specifications</h3>
                <p style="margin: 0; font-size: 0.78rem; color: #64748b;">Update terms, deduction values, and applicable fee categories for this institutional policy.</p>
            </div>
        </div>

        <form action="{{ route('admin.discounts.update', $discount) }}" method="POST" id="discount-policy-form">
            @csrf
            @method('PUT')

            {{-- Policy Name & Code --}}
            <div style="display: grid; grid-template-columns: 1.7fr 1fr; gap: 16px; margin-bottom: 16px;">
                <div>
                    <label class="form-label" for="discount-name">Policy Name <span style="color: #dc2626;">*</span></label>
                    <input type="text" id="discount-name" name="name" value="{{ old('name', $discount->name) }}" required placeholder="e.g. 2nd Child Sibling Discount, Pastoral Scholarship" class="form-input-control" oninput="updateDiscountPreview()">
                </div>
                <div>
                    <label class="form-label" for="discount-code">Policy Code</label>
                    <input type="text" id="discount-code" name="code" value="{{ old('code', $discount->code) }}" placeholder="e.g. SIBLING20" class="form-input-control" style="text-transform: uppercase; font-family: monospace;" oninput="updateDiscountPreview()">
                </div>
            </div>

            {{-- Description / Terms --}}
            <div style="margin-bottom: 16px;">
                <label class="form-label" for="discount-desc">Policy Description / Eligibility Guidelines</label>
                <textarea id="discount-desc" name="description" rows="2" placeholder="Eligibility criteria, required proof documents, or special terms..." class="form-input-control">{{ old('description', $discount->description) }}</textarea>
            </div>

            {{-- Type & Amount --}}
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px;">
                <div>
                    <label class="form-label" for="discount-type">Discount Type <span style="color: #dc2626;">*</span></label>
                    <select id="discount-type" name="type" required class="form-input-control" onchange="updateDiscountPreview()">
                        <option value="percentage" {{ old('type', $discount->type) == 'percentage' ? 'selected' : '' }}>Percentage (%)</option>
                        <option value="fixed_amount" {{ old('type', $discount->type) == 'fixed_amount' ? 'selected' : '' }}>Fixed Amount (₱)</option>
                    </select>
                </div>
                <div>
                    <label class="form-label" for="discount-amount">Value / Amount <span style="color: #dc2626;">*</span></label>
                    <div class="input-addon-group">
                        <span class="input-addon-prefix" id="amount-prefix">{{ $discount->type == 'percentage' ? '%' : '₱' }}</span>
                        <input type="number" id="discount-amount" step="0.01" min="0.01" name="amount" value="{{ old('amount', $discount->amount) }}" required placeholder="e.g. 20 or 1000.00" class="form-input-control input-addon-control" oninput="updateDiscountPreview()">
                    </div>
                </div>
            </div>

            {{-- Category Multi-Select & Applicable Grade Level --}}
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px;">
                <div style="position: relative;" id="category-multiselect-container">
                    <label class="form-label" style="display: flex; justify-content: space-between; align-items: center;">
                        <span>Applies To Category <span style="color: #dc2626;">*</span></span>
                        <span style="font-size: 0.72rem; color: #64748b; font-weight: 600; text-transform: none;">(Multiple allowed)</span>
                    </label>

                    @php
                        $categoriesList = [
                            'Tuition'      => 'Tuition Fee (Standard)',
                            'OSF'          => 'OSF (Operational Service Fee)',
                            'Total'        => 'Total Assessment (Excludes Books)',
                            'Activity Fee' => 'Activity Fee',
                            'Robotics'     => 'Robotics',
                            'Uniforms'     => 'Uniforms',
                            'Others'       => 'Others',
                        ];
                        $rawCat = old('applies_to_category', $discount->applies_to_category);
                        $selectedCategories = is_array($rawCat) ? $rawCat : (is_string($rawCat) ? array_map('trim', explode(',', $rawCat)) : ['Tuition']);
                    @endphp

                    <div id="category-trigger" tabindex="0" role="button" aria-haspopup="listbox" aria-expanded="false" style="width: 100%; min-height: 44px; padding: 6px 12px; border: 1.5px solid #cbd5e1; border-radius: 10px; background: #f8fafc; cursor: pointer; display: flex; align-items: center; justify-content: space-between; gap: 8px; box-sizing: border-box; transition: all 0.2s;">
                        <div id="category-badges" style="display: flex; flex-wrap: wrap; gap: 6px; align-items: center;">
                            <!-- Populated dynamically via JavaScript -->
                        </div>
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink: 0; transition: transform 0.2s;" id="category-chevron">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </div>

                    <!-- Floating Dropdown Menu -->
                    <div id="category-dropdown" style="display: none; position: absolute; top: calc(100% + 4px); left: 0; right: 0; z-index: 1050; background: #ffffff; border: 1.5px solid #cbd5e1; border-radius: 10px; box-shadow: 0 10px 25px -5px rgba(0,0,0,0.12); padding: 8px 0; max-height: 270px; overflow-y: auto;">
                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 6px 14px 8px; border-bottom: 1px solid #f1f5f9; font-size: 0.8rem;">
                            <span style="color: #64748b; font-weight: 700;">Select Categories</span>
                            <div style="display: flex; gap: 10px;">
                                <button type="button" id="cat-select-all" style="background: none; border: none; color: #1e40af; font-weight: 700; cursor: pointer; padding: 0; font-size: 0.78rem;">Select All</button>
                                <span style="color: #cbd5e1;">|</span>
                                <button type="button" id="cat-clear-all" style="background: none; border: none; color: #dc2626; font-weight: 700; cursor: pointer; padding: 0; font-size: 0.78rem;">Clear</button>
                            </div>
                        </div>
                        <div style="padding: 4px 6px;">
                            @foreach($categoriesList as $catKey => $catLabel)
                                <label style="display: flex; align-items: center; gap: 10px; padding: 8px 10px; border-radius: 6px; cursor: pointer; margin-bottom: 2px; transition: background 0.15s;" class="cat-option-row">
                                    <input type="checkbox" name="applies_to_category[]" value="{{ $catKey }}" class="cat-checkbox" {{ in_array($catKey, $selectedCategories, true) ? 'checked' : '' }} style="width: 16px; height: 16px; accent-color: #07095a; cursor: pointer;">
                                    <div style="display: flex; flex-direction: column;">
                                        <span style="font-weight: 700; color: #07095a; font-size: 0.85rem;">{{ $catKey }}</span>
                                        <span style="font-size: 0.75rem; color: #64748b;">{{ $catLabel }}</span>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <div style="font-size: 0.73rem; color: #b45309; background: #fffbeb; border: 1px solid #fef3c7; border-radius: 6px; padding: 4px 8px; margin-top: 5px; display: flex; align-items: center; gap: 5px;">
                        <i data-lucide="info" style="width: 13px; height: 13px; flex-shrink: 0;"></i>
                        <span>Textbooks &amp; instructional workbooks are publisher-supplied materials and strictly exempt from discount deductions.</span>
                    </div>
                </div>

                <div>
                    <label class="form-label" for="discount-grade">Applicable Grade Level</label>
                    <select id="discount-grade" name="applicable_grade_level" class="form-input-control" onchange="updateDiscountPreview()">
                        <option value="">All Grade Levels (Kinder to Grade 6)</option>
                        @foreach(['Kindergarten', 'Grade 1', 'Grade 2', 'Grade 3', 'Grade 4', 'Grade 5', 'Grade 6'] as $gl)
                            <option value="{{ $gl }}" {{ old('applicable_grade_level', $discount->applicable_grade_level) == $gl ? 'selected' : '' }}>{{ $gl }}</option>
                        @endforeach
                    </select>
                    <div style="font-size: 0.74rem; color: #64748b; margin-top: 4px;">Leave blank to allow application across all elementary levels.</div>
                </div>
            </div>

            {{-- Academic Year --}}
            <div style="margin-bottom: 20px;">
                <label class="form-label" for="discount-sy">Academic Year (Optional)</label>
                <select id="discount-sy" name="school_year_id" class="form-input-control">
                    <option value="">All Academic Years</option>
                    @foreach($schoolYears as $sy)
                        <option value="{{ $sy->id }}" {{ old('school_year_id', $discount->school_year_id) == $sy->id ? 'selected' : '' }}>
                            {{ $sy->name ?? $sy->year_code }} {{ $sy->is_current ? '★ (Current SY)' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Toggles: Combinability, Approval, Active --}}
            <div style="background: #f8fafc; border: 1.5px solid #e2e8f0; border-radius: 12px; padding: 18px 20px; margin-bottom: 24px; display: flex; flex-direction: column; gap: 14px;">
                <label style="display: flex; align-items: flex-start; gap: 10px; cursor: pointer;">
                    <input type="checkbox" name="is_combinable" value="1" {{ old('is_combinable', $discount->is_combinable) ? 'checked' : '' }} style="width: 17px; height: 17px; accent-color: #07095a; margin-top: 2px;">
                    <div>
                        <strong style="color: #07095a; font-size: 0.86rem; display: block;">Combinable With Other Discounts</strong>
                        <span style="font-size: 0.76rem; color: #64748b;">Allow this discount to stack with sibling tiers or early OSF deductions on the same ledger.</span>
                    </div>
                </label>

                <label style="display: flex; align-items: flex-start; gap: 10px; cursor: pointer;">
                    <input type="checkbox" name="requires_approval" value="1" {{ old('requires_approval', $discount->requires_approval) ? 'checked' : '' }} style="width: 17px; height: 17px; accent-color: #07095a; margin-top: 2px;">
                    <div>
                        <strong style="color: #07095a; font-size: 0.86rem; display: block;">Requires Administrative Approval</strong>
                        <span style="font-size: 0.76rem; color: #64748b;">Requires finance officer confirmation before applying deduction to the student statement of account.</span>
                    </div>
                </label>

                <label style="display: flex; align-items: flex-start; gap: 10px; cursor: pointer;">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', $discount->is_active) ? 'checked' : '' }} style="width: 17px; height: 17px; accent-color: #07095a; margin-top: 2px;" id="discount-active-toggle" onchange="updateDiscountPreview()">
                    <div>
                        <strong style="color: #07095a; font-size: 0.86rem; display: block;">Active Policy</strong>
                        <span style="font-size: 0.76rem; color: #64748b;">Make this discount available immediately for selection in registration and fee assessment.</span>
                    </div>
                </label>
            </div>

            {{-- Action Buttons --}}
            <div style="display: flex; align-items: center; justify-content: flex-end; gap: 12px;">
                <a href="{{ route('admin.discounts.index') }}" class="btn" style="background: #f1f5f9; color: #475569; text-decoration: none; padding: 10px 20px; border-radius: 10px; font-weight: 700;">
                    Cancel
                </a>
                <button type="submit" class="btn btn-navy" style="padding: 10px 24px; border-radius: 10px; font-weight: 800; display: inline-flex; align-items: center; gap: 8px;">
                    <i data-lucide="check-circle" style="width: 16px; height: 16px;"></i>
                    <span>Update Discount Policy</span>
                </button>
            </div>
        </form>
    </div>

    {{-- Right Column: Live Discount Impact Simulator --}}
    <div class="preview-card">
        <div style="display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 14px; border-bottom: 1.5px solid #e2e8f0; padding-bottom: 12px;">
            <div style="display: flex; align-items: center; gap: 8px;">
                <span style="width: 10px; height: 10px; border-radius: 50%; background: #16a34a; display: inline-block;"></span>
                <h4 style="margin: 0; font-size: 0.95rem; font-weight: 900; color: #07095a;">Live Impact Simulator</h4>
            </div>
            <span id="preview-policy-code" style="font-family: monospace; font-size: 0.76rem; font-weight: 800; padding: 2px 8px; border-radius: 6px; background: #e0e7ff; color: #3730a3;">{{ $discount->code ?: 'NO-CODE' }}</span>
        </div>

        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 14px; margin-bottom: 16px;">
            <div style="font-size: 0.74rem; color: #64748b; font-weight: 700; text-transform: uppercase; margin-bottom: 2px;">Policy Headline</div>
            <div id="preview-policy-name" style="font-size: 1rem; font-weight: 900; color: #07095a;">{{ $discount->name }}</div>
            <div id="preview-grade-badge" style="font-size: 0.76rem; color: #1e40af; font-weight: 700; margin-top: 4px;">
                {{ $discount->applicable_grade_level ?: 'All Grade Levels (Kinder–G6)' }}
            </div>
        </div>

        <div style="margin-bottom: 16px;">
            <label style="display: block; font-weight: 800; font-size: 0.78rem; color: #07095a; margin-bottom: 6px; text-transform: uppercase;">Test on Sample Fee Amount:</label>
            <div class="input-addon-group">
                <span class="input-addon-prefix">₱</span>
                <input type="number" id="sim-base-amount" value="17000" step="500" class="form-input-control input-addon-control" style="font-weight: 800; color: #07095a;" oninput="updateDiscountPreview()">
            </div>
            <div style="display: flex; gap: 6px; margin-top: 6px;">
                <button type="button" class="btn" style="background: #f1f5f9; padding: 3px 8px; border-radius: 6px; font-size: 0.72rem; font-weight: 700; color: #334155;" onclick="setSimAmount(15000)">₱15k (Kinder)</button>
                <button type="button" class="btn" style="background: #f1f5f9; padding: 3px 8px; border-radius: 6px; font-size: 0.72rem; font-weight: 700; color: #334155;" onclick="setSimAmount(17000)">₱17k (G1–3)</button>
                <button type="button" class="btn" style="background: #f1f5f9; padding: 3px 8px; border-radius: 6px; font-size: 0.72rem; font-weight: 700; color: #334155;" onclick="setSimAmount(19000)">₱19k (G4–6)</button>
            </div>
        </div>

        {{-- Calculation Result Box --}}
        <div style="background: linear-gradient(135deg, #07095a 0%, #143a91 100%); color: #ffffff; border-radius: 12px; padding: 16px; margin-bottom: 16px; box-shadow: 0 4px 14px rgba(7, 9, 90, 0.2);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; font-size: 0.82rem; color: #cbd5e1;">
                <span>Original Fee:</span>
                <span id="sim-display-original" style="font-family: monospace; font-weight: 700; color: #ffffff;">₱17,000.00</span>
            </div>
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; font-size: 0.86rem; color: #86efac; font-weight: 800;">
                <span>Discount Deduction:</span>
                <span id="sim-display-deduction" style="font-family: monospace;">-₱0.00</span>
            </div>
            <div style="display: flex; justify-content: space-between; align-items: center; padding-top: 10px; border-top: 1px solid rgba(255,255,255,0.2); font-size: 1rem; font-weight: 900; color: #ffde1b;">
                <span>Net Payable:</span>
                <span id="sim-display-net" style="font-family: monospace; font-size: 1.15rem;">₱17,000.00</span>
            </div>
        </div>

        <div style="font-size: 0.74rem; color: #64748b; line-height: 1.45; background: #f8fafc; padding: 10px 12px; border-radius: 8px; border: 1px solid #e2e8f0;">
            <i data-lucide="info" style="width: 13px; height: 13px; color: #07095a; vertical-align: -2px; margin-right: 4px;"></i>
            When applied to student accounts via the <strong>Registration Hub</strong> or <strong>Payment Ledger</strong>, the deduction reduces the student fee balance atomically.
        </div>
    </div>
</div>

<script>
    function setSimAmount(amt) {
        document.getElementById('sim-base-amount').value = amt;
        updateDiscountPreview();
    }

    function updateDiscountPreview() {
        const name = document.getElementById('discount-name').value.trim() || 'New Discount Policy';
        const code = document.getElementById('discount-code').value.trim() || 'NO-CODE';
        const type = document.getElementById('discount-type').value;
        const amount = parseFloat(document.getElementById('discount-amount').value) || 0;
        const grade = document.getElementById('discount-grade').value || 'All Grade Levels (Kinder–G6)';
        const base = parseFloat(document.getElementById('sim-base-amount').value) || 0;

        document.getElementById('preview-policy-name').textContent = name;
        document.getElementById('preview-policy-code').textContent = code.toUpperCase();
        document.getElementById('preview-grade-badge').textContent = grade;
        document.getElementById('amount-prefix').textContent = (type === 'percentage') ? '%' : '₱';

        let deduction = 0;
        if (type === 'percentage') {
            deduction = base * (amount / 100);
        } else {
            deduction = Math.min(amount, base);
        }

        const net = Math.max(0, base - deduction);

        document.getElementById('sim-display-original').textContent = '₱' + base.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
        document.getElementById('sim-display-deduction').textContent = '-₱' + deduction.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
        document.getElementById('sim-display-net').textContent = '₱' + net.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    }

    document.addEventListener('DOMContentLoaded', function () {
        const container = document.getElementById('category-multiselect-container');
        if (!container) return;

        const trigger = document.getElementById('category-trigger');
        const dropdown = document.getElementById('category-dropdown');
        const chevron = document.getElementById('category-chevron');
        const badgesContainer = document.getElementById('category-badges');
        const checkboxes = container.querySelectorAll('.cat-checkbox');
        const selectAllBtn = document.getElementById('cat-select-all');
        const clearAllBtn = document.getElementById('cat-clear-all');

        function updateBadges() {
            badgesContainer.innerHTML = '';
            const checked = Array.from(checkboxes).filter(cb => cb.checked);

            if (checked.length === 0) {
                badgesContainer.innerHTML = '<span style="color: #94a3b8; font-size: 0.85rem; user-select: none;">Select fee categories...</span>';
                return;
            }

            checked.forEach(cb => {
                const badge = document.createElement('span');
                badge.style.cssText = 'display: inline-flex; align-items: center; gap: 4px; background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; padding: 2px 8px; border-radius: 6px; font-size: 0.76rem; font-weight: 700;';
                badge.textContent = cb.value;

                const removeIcon = document.createElement('span');
                removeIcon.innerHTML = '&times;';
                removeIcon.style.cssText = 'cursor: pointer; font-size: 0.95rem; line-height: 1; font-weight: 800; color: #0284c7; margin-left: 2px;';
                removeIcon.addEventListener('click', (e) => {
                    e.stopPropagation();
                    cb.checked = false;
                    updateBadges();
                });

                badge.appendChild(removeIcon);
                badgesContainer.appendChild(badge);
            });
        }

        function toggleDropdown(show) {
            const isVisible = show !== undefined ? show : dropdown.style.display === 'none';
            dropdown.style.display = isVisible ? 'block' : 'none';
            chevron.style.transform = isVisible ? 'rotate(180deg)' : 'rotate(0deg)';
            trigger.setAttribute('aria-expanded', isVisible ? 'true' : 'false');
            if (isVisible) {
                trigger.style.borderColor = '#07095a';
            } else {
                trigger.style.borderColor = '#cbd5e1';
            }
        }

        trigger.addEventListener('click', (e) => {
            e.stopPropagation();
            toggleDropdown();
        });

        trigger.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                toggleDropdown();
            } else if (e.key === 'Escape') {
                toggleDropdown(false);
            }
        });

        document.addEventListener('click', (e) => {
            if (!container.contains(e.target)) {
                toggleDropdown(false);
            }
        });

        checkboxes.forEach(cb => {
            cb.addEventListener('change', updateBadges);
        });

        selectAllBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            checkboxes.forEach(cb => cb.checked = true);
            updateBadges();
        });

        clearAllBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            checkboxes.forEach(cb => cb.checked = false);
            updateBadges();
        });

        updateBadges();
        updateDiscountPreview();
        if (window.lucide) lucide.createIcons();
    });
</script>
@endsection
