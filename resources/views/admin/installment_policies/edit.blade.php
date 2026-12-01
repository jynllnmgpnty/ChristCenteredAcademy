@extends('layouts.dashboard')

@section('title', 'Edit Installment Policy - Finance Administration')
@section('page_title', 'Edit Installment Policy')

@section('content')
<style>
    .policy-form-wrapper {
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
    .live-schedule-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.8rem;
        margin-top: 12px;
    }
    .live-schedule-table th {
        background: #f8fafc;
        padding: 8px 10px;
        font-weight: 800;
        color: #475569;
        text-transform: uppercase;
        font-size: 0.7rem;
        border-bottom: 1.5px solid #e2e8f0;
    }
    .live-schedule-table td {
        padding: 8px 10px;
        border-bottom: 1px solid #f1f5f9;
        color: #334155;
    }

    @media (max-width: 960px) {
        .policy-form-wrapper { grid-template-columns: 1fr; }
        .preview-card { position: static; }
    }
</style>

{{-- Breadcrumb Navigation --}}
<div style="display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 20px; flex-wrap: wrap;">
    <div style="display: flex; align-items: center; gap: 8px; font-size: 0.85rem; color: #64748b;">
        <a href="{{ route('admin.installment-policies.index') }}" style="color: #07095a; text-decoration: none; font-weight: 700;">Installment Policies</a>
        <span>/</span>
        <span style="font-weight: 600; color: #1e293b;">Edit: {{ $installmentPolicy->name }}</span>
    </div>
    <a href="{{ route('admin.installment-policies.index', ['school_year_id' => $installmentPolicy->school_year_id]) }}" class="btn" style="background: #f1f5f9; color: #334155; text-decoration: none; padding: 8px 16px; border-radius: 8px; font-weight: 700; font-size: 0.82rem; display: inline-flex; align-items: center; gap: 6px;">
        <i data-lucide="arrow-left" style="width: 14px; height: 14px;"></i>
        <span>Back to List</span>
    </a>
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

<div class="policy-form-wrapper">
    {{-- Left Column: Form Fields --}}
    <div class="form-card">
        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 18px; border-bottom: 1.5px solid #f1f5f9; padding-bottom: 14px;">
            <div style="width: 36px; height: 36px; border-radius: 8px; background: rgba(7, 9, 90, 0.08); color: #07095a; display: flex; align-items: center; justify-content: center;">
                <i data-lucide="edit-3" style="width: 20px; height: 20px;"></i>
            </div>
            <div>
                <h3 style="margin: 0; font-size: 1.05rem; font-weight: 800; color: #07095a;">Update Installment Policy</h3>
                <p style="margin: 0; font-size: 0.78rem; color: #64748b;">Editing terms for <strong>{{ $installmentPolicy->name }}</strong> ({{ $installmentPolicy->grade_level }}).</p>
            </div>
        </div>

        <form action="{{ route('admin.installment-policies.update', $installmentPolicy) }}" method="POST" id="installment-policy-form">
            @csrf
            @method('PUT')

            {{-- Policy Name & Grade Level --}}
            <div style="display: grid; grid-template-columns: 1.6fr 1fr; gap: 16px; margin-bottom: 16px;">
                <div>
                    <label class="form-label" for="policy-name">Policy Name <span style="color: #dc2626;">*</span></label>
                    <input type="text" id="policy-name" name="name" value="{{ old('name', $installmentPolicy->name) }}" required class="form-input-control" oninput="updateLivePreview()">
                </div>
                <div>
                    <label class="form-label" for="policy-grade">Grade Level <span style="color: #dc2626;">*</span></label>
                    <select id="policy-grade" name="grade_level" required class="form-input-control" onchange="updateLivePreview()">
                        @foreach(['Kindergarten', 'Grade 1', 'Grade 2', 'Grade 3', 'Grade 4', 'Grade 5', 'Grade 6'] as $gl)
                            <option value="{{ $gl }}" {{ old('grade_level', $installmentPolicy->grade_level) == $gl ? 'selected' : '' }}>{{ $gl }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Academic Year & Scheme --}}
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px;">
                <div>
                    <label class="form-label" for="policy-sy">Academic Year <span style="color: #dc2626;">*</span></label>
                    <select id="policy-sy" name="school_year_id" required class="form-input-control">
                        @foreach($schoolYears as $sy)
                            <option value="{{ $sy->id }}" {{ old('school_year_id', $installmentPolicy->school_year_id) == $sy->id ? 'selected' : '' }}>
                                {{ $sy->name ?? $sy->year_code }} {{ $sy->is_current ? '★ (Current SY)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label" for="policy-scheme">Payment Scheme <span style="color: #dc2626;">*</span></label>
                    <select id="policy-scheme" name="payment_scheme" required class="form-input-control" onchange="updateLivePreview()">
                        <option value="installment" {{ old('payment_scheme', $installmentPolicy->payment_scheme) == 'installment' ? 'selected' : '' }}>Installment Plan (Tranches)</option>
                        <option value="full_payment" {{ old('payment_scheme', $installmentPolicy->payment_scheme) == 'full_payment' ? 'selected' : '' }}>Full Payment (Lump Sum Upon Enrollment)</option>
                    </select>
                </div>
            </div>

            {{-- Downpayment, Number of Terms, Frequency --}}
            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 14px; margin-bottom: 16px;">
                <div>
                    <label class="form-label" for="policy-downpayment">Downpayment <span style="color: #dc2626;">*</span></label>
                    <div class="input-addon-group">
                        <span class="input-addon-prefix">₱</span>
                        <input type="number" id="policy-downpayment" step="0.01" min="0" name="downpayment_amount" value="{{ old('downpayment_amount', $installmentPolicy->downpayment_amount) }}" required class="form-input-control input-addon-control" oninput="updateLivePreview()">
                    </div>
                </div>
                <div>
                    <label class="form-label" for="policy-terms">Installment Terms <span style="color: #dc2626;">*</span></label>
                    <input type="number" id="policy-terms" min="1" max="24" name="number_of_installments" value="{{ old('number_of_installments', $installmentPolicy->number_of_installments) }}" required class="form-input-control" oninput="updateLivePreview()">
                </div>
                <div>
                    <label class="form-label" for="policy-frequency">Frequency <span style="color: #dc2626;">*</span></label>
                    <select id="policy-frequency" name="frequency" required class="form-input-control" onchange="updateLivePreview()">
                        <option value="monthly" {{ old('frequency', $installmentPolicy->frequency) == 'monthly' ? 'selected' : '' }}>Monthly</option>
                        <option value="quarterly" {{ old('frequency', $installmentPolicy->frequency) == 'quarterly' ? 'selected' : '' }}>Quarterly</option>
                        <option value="semi_annual" {{ old('frequency', $installmentPolicy->frequency) == 'semi_annual' ? 'selected' : '' }}>Semi-Annual</option>
                    </select>
                </div>
            </div>

            {{-- Monthly Tuition Fee & Due Day --}}
            <div style="display: grid; grid-template-columns: 1.2fr 1fr; gap: 16px; margin-bottom: 16px;">
                <div>
                    <label class="form-label" for="policy-monthly-fee">Monthly Tuition Rate (Optional Standard)</label>
                    <div class="input-addon-group">
                        <span class="input-addon-prefix">₱</span>
                        <input type="number" id="policy-monthly-fee" step="0.01" min="0" name="monthly_tuition_fee" value="{{ old('monthly_tuition_fee', $installmentPolicy->monthly_tuition_fee > 0 ? $installmentPolicy->monthly_tuition_fee : '') }}" placeholder="Leave blank to auto-divide remaining balance" class="form-input-control input-addon-control" oninput="updateLivePreview()">
                    </div>
                    <div style="font-size: 0.74rem; color: #64748b; margin-top: 4px;">If left blank, student fee balances are divided evenly across terms.</div>
                </div>
                <div>
                    <label class="form-label" for="policy-due-day">Monthly Due Day <span style="color: #dc2626;">*</span></label>
                    <input type="number" id="policy-due-day" min="1" max="31" name="due_day_of_month" value="{{ old('due_day_of_month', $installmentPolicy->due_day_of_month) }}" required class="form-input-control" oninput="updateLivePreview()">
                    <div style="font-size: 0.74rem; color: #64748b; margin-top: 4px;">Standard CCA due date is the <strong>15th of the month</strong>.</div>
                </div>
            </div>

            {{-- Policy Notes & Remarks --}}
            <div style="margin-bottom: 20px;">
                <label class="form-label" for="policy-notes">Policy Notes &amp; Guidelines</label>
                <textarea id="policy-notes" name="notes" rows="2" class="form-input-control">{{ old('notes', $installmentPolicy->notes) }}</textarea>
            </div>

            {{-- Active Status Toggle --}}
            <div style="background: #f8fafc; border: 1.5px solid #e2e8f0; border-radius: 12px; padding: 14px 18px; margin-bottom: 24px; display: flex; align-items: center; justify-content: space-between;">
                <div>
                    <strong style="color: #07095a; font-size: 0.88rem; display: block;">Policy Status</strong>
                    <span style="font-size: 0.76rem; color: #64748b;">Active policies are applied dynamically to enrolled student accounts during fee assessment.</span>
                </div>
                <label style="position: relative; display: inline-block; width: 44px; height: 24px; margin: 0; cursor: pointer;">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', $installmentPolicy->is_active) ? 'checked' : '' }} style="opacity: 0; width: 0; height: 0;" id="policy-active-toggle" onchange="updateLivePreview()">
                    <span class="toggle-slider" style="position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #cbd5e1; transition: .25s; border-radius: 24px;"></span>
                </label>
            </div>

            {{-- Form Submit Buttons --}}
            <div style="display: flex; align-items: center; justify-content: flex-end; gap: 12px;">
                <a href="{{ route('admin.installment-policies.index', ['school_year_id' => $installmentPolicy->school_year_id]) }}" class="btn" style="background: #f1f5f9; color: #475569; text-decoration: none; padding: 10px 20px; border-radius: 10px; font-weight: 700;">
                    Cancel
                </a>
                <button type="submit" class="btn btn-navy" style="padding: 10px 24px; border-radius: 10px; font-weight: 800; display: inline-flex; align-items: center; gap: 8px;">
                    <i data-lucide="check-circle" style="width: 16px; height: 16px;"></i>
                    <span>Update Installment Policy</span>
                </button>
            </div>
        </form>
    </div>

    {{-- Right Column: Live Schedule Preview Simulator --}}
    <div class="preview-card">
        <div style="display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 14px; border-bottom: 1.5px solid #e2e8f0; padding-bottom: 12px;">
            <div style="display: flex; align-items: center; gap: 8px;">
                <span style="width: 10px; height: 10px; border-radius: 50%; background: #16a34a; display: inline-block;"></span>
                <h4 style="margin: 0; font-size: 0.95rem; font-weight: 900; color: #07095a;">Live Schedule Preview</h4>
            </div>
            <span id="preview-status-pill" style="font-size: 0.72rem; font-weight: 800; padding: 3px 8px; border-radius: 6px; background: #dcfce7; color: #166534;">ACTIVE</span>
        </div>

        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 14px; margin-bottom: 16px;">
            <div style="font-size: 0.76rem; color: #64748b; font-weight: 700; text-transform: uppercase; margin-bottom: 2px;">Target Grade Scope</div>
            <div id="preview-grade-name" style="font-size: 1rem; font-weight: 900; color: #07095a;">{{ $installmentPolicy->grade_level }}</div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 10px; padding-top: 10px; border-top: 1px dashed #cbd5e1;">
                <div>
                    <div style="font-size: 0.72rem; color: #64748b; font-weight: 600;">Downpayment:</div>
                    <div id="preview-downpayment-val" style="font-size: 0.95rem; font-weight: 800; color: #07095a;">₱{{ number_format($installmentPolicy->downpayment_amount, 2) }}</div>
                </div>
                <div>
                    <div style="font-size: 0.72rem; color: #64748b; font-weight: 600;">Monthly Due:</div>
                    <div id="preview-monthly-val" style="font-size: 0.95rem; font-weight: 800; color: #166534;">
                        {{ $installmentPolicy->monthly_tuition_fee > 0 ? '₱' . number_format($installmentPolicy->monthly_tuition_fee, 2) : 'Auto Calculated' }}
                    </div>
                </div>
            </div>
        </div>

        <div style="font-size: 0.8rem; font-weight: 800; color: #07095a; margin-bottom: 6px; display: flex; align-items: center; justify-content: space-between;">
            <span>Generated Tranche Timeline:</span>
            <span id="preview-terms-count" style="color: #64748b; font-weight: 600;">{{ $installmentPolicy->number_of_installments }} Terms</span>
        </div>

        <div style="max-height: 320px; overflow-y: auto; border: 1px solid #e2e8f0; border-radius: 10px;">
            <table class="live-schedule-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Tranche Name</th>
                        <th>Estimated Due Date</th>
                    </tr>
                </thead>
                <tbody id="preview-schedule-body">
                    <!-- Populated dynamically via JS -->
                </tbody>
            </table>
        </div>

        <div style="margin-top: 14px; font-size: 0.74rem; color: #64748b; line-height: 1.4; background: #eff6ff; padding: 10px 12px; border-radius: 8px; border: 1px solid #bfdbfe;">
            <i data-lucide="info" style="width: 14px; height: 14px; color: #1d4ed8; vertical-align: -2px; margin-right: 4px;"></i>
            Installment tranches are automatically bound to student ledger accounts upon SIS registration or batch assessment.
        </div>
    </div>
</div>

<style>
    #policy-active-toggle:checked + .toggle-slider {
        background-color: #16a34a;
    }
    #policy-active-toggle:checked + .toggle-slider:before {
        transform: translateX(20px);
    }
    .toggle-slider:before {
        position: absolute;
        content: "";
        height: 18px;
        width: 18px;
        left: 3px;
        bottom: 3px;
        background-color: white;
        transition: .25s;
        border-radius: 50%;
        box-shadow: 0 1px 3px rgba(0,0,0,0.25);
    }
</style>

<script>
    const monthNames = ["January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December"];

    function updateLivePreview() {
        const grade = document.getElementById('policy-grade').value || 'All Assigned Grades';
        const scheme = document.getElementById('policy-scheme').value;
        const downpayment = parseFloat(document.getElementById('policy-downpayment').value) || 0;
        const terms = parseInt(document.getElementById('policy-terms').value) || 1;
        const monthly = parseFloat(document.getElementById('policy-monthly-fee').value);
        const dueDay = parseInt(document.getElementById('policy-due-day').value) || 15;
        const frequency = document.getElementById('policy-frequency').value;
        const isActive = document.getElementById('policy-active-toggle').checked;

        document.getElementById('preview-grade-name').textContent = grade;
        document.getElementById('preview-downpayment-val').textContent = '₱' + downpayment.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
        
        if (!isNaN(monthly) && monthly > 0) {
            document.getElementById('preview-monthly-val').textContent = '₱' + monthly.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
        } else {
            document.getElementById('preview-monthly-val').textContent = 'Auto (Remaining ÷ ' + terms + ')';
        }

        const pill = document.getElementById('preview-status-pill');
        if (isActive) {
            pill.textContent = 'ACTIVE';
            pill.style.background = '#dcfce7';
            pill.style.color = '#166534';
        } else {
            pill.textContent = 'INACTIVE';
            pill.style.background = '#f1f5f9';
            pill.style.color = '#64748b';
        }

        const tbody = document.getElementById('preview-schedule-body');
        tbody.innerHTML = '';

        if (scheme === 'full_payment') {
            document.getElementById('preview-terms-count').textContent = '1 Term (Full)';
            tbody.innerHTML = `
                <tr>
                    <td style="font-weight: 800; color: #07095a;">1</td>
                    <td><strong>Full Tuition Payment</strong></td>
                    <td>Upon Enrollment</td>
                </tr>
            `;
            return;
        }

        document.getElementById('preview-terms-count').textContent = terms + ' Terms (' + frequency + ')';

        // Downpayment row
        if (downpayment > 0) {
            const trDown = document.createElement('tr');
            trDown.style.background = 'rgba(7, 9, 90, 0.03)';
            trDown.innerHTML = `
                <td style="font-weight: 800; color: #07095a;">★</td>
                <td><strong style="color: #07095a;">Initial Downpayment</strong></td>
                <td><span style="background: #e0f2fe; color: #0369a1; padding: 2px 6px; border-radius: 4px; font-weight: 700; font-size: 0.72rem;">Upon Enrollment</span></td>
            `;
            tbody.appendChild(trDown);
        }

        let currentMonthIdx = 5; // June
        let currentYear = 2026;
        let step = (frequency === 'quarterly') ? 3 : ((frequency === 'semi_annual') ? 6 : 1);

        for (let i = 1; i <= terms; i++) {
            const tr = document.createElement('tr');
            const mName = monthNames[currentMonthIdx % 12];
            const displayYear = currentYear + Math.floor(currentMonthIdx / 12);
            
            tr.innerHTML = `
                <td style="font-weight: 800; color: #475569;">${i}</td>
                <td><strong>Installment #${i}</strong></td>
                <td>${mName} ${dueDay}, ${displayYear}</td>
            `;
            tbody.appendChild(tr);

            currentMonthIdx += step;
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        updateLivePreview();
        if (window.lucide) lucide.createIcons();
    });
</script>
@endsection
