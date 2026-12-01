@extends('layouts.dashboard')

@section('title', 'Encode Payment - Financial Management')
@section('page_title', 'Encode Payment Transaction')

@section('content')
<style>
    .encode-page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
        flex-wrap: wrap;
        gap: 12px;
    }

    .encode-layout-grid {
        display: flex;
        flex-direction: column;
        gap: 24px;
        width: 100%;
    }

    .encode-card {
        background: #ffffff;
        border-radius: 14px;
        border: 1px solid var(--gray-200, #e2e8f0);
        padding: 24px;
        box-shadow: 0 4px 18px rgba(7, 9, 90, 0.04);
        width: 100%;
        box-sizing: border-box;
    }

    /* System Section Blocks & Headers */
    .form-section-block {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 20px 22px;
        margin-bottom: 22px;
        box-shadow: 0 2px 10px rgba(7, 9, 90, 0.02);
        transition: all 0.2s ease;
    }

    .form-section-block:hover {
        border-color: #cbd5e1;
    }

    .form-section-title {
        font-family: 'Outfit', sans-serif;
        font-size: 0.92rem;
        font-weight: 800;
        color: #07095a;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        margin-bottom: 14px;
        display: flex;
        align-items: center;
        gap: 8px;
        border-bottom: 1.5px solid #f1f5f9;
        padding-bottom: 10px;
    }

    .step-pill-tag {
        background: #07095a;
        color: #ffde1b;
        font-size: 0.72rem;
        font-weight: 900;
        padding: 3px 9px;
        border-radius: 999px;
        letter-spacing: 0.06em;
        display: inline-flex;
        align-items: center;
    }

    .form-field-label {
        font-family: 'Outfit', sans-serif;
        font-size: 0.8rem;
        font-weight: 800;
        color: #07095a;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        display: block;
        margin-bottom: 6px;
    }

    .form-field-label .required {
        color: #cf0707;
        margin-left: 2px;
    }

    .form-control-custom {
        width: 100%;
        padding: 10px 13px;
        border: 1.5px solid #cbd5e1;
        border-radius: 9px;
        font-size: 0.88rem;
        color: #0f172a;
        transition: all 0.2s ease;
        background: #ffffff;
        font-family: 'Outfit', sans-serif;
        box-sizing: border-box;
    }

    .form-control-custom:focus {
        border-color: #07095a;
        outline: none;
        box-shadow: 0 0 0 3px rgba(7, 9, 90, 0.12);
    }

    /* Mode Radio Cards */
    .mode-cards-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 12px;
    }

    @media (max-width: 480px) {
        .mode-cards-grid {
            grid-template-columns: 1fr;
        }
    }

    .mode-radio-label {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 13px 16px;
        border: 1.5px solid #cbd5e1;
        border-radius: 10px;
        cursor: pointer;
        transition: all 0.2s ease;
        background: #ffffff;
        font-size: 0.86rem;
        font-weight: 800;
        color: #334155;
    }

    .mode-radio-label:hover {
        border-color: #07095a;
        background: #f8fafc;
    }

    .mode-radio-input {
        accent-color: #07095a;
        width: 16px;
        height: 16px;
        cursor: pointer;
    }

    .mode-radio-label.active {
        border-color: #07095a;
        background: rgba(7, 9, 90, 0.06);
        color: #07095a;
        box-shadow: 0 3px 12px rgba(7, 9, 90, 0.08);
    }

    .mode-radio-label.active.gcash-active {
        border-color: #0284c7;
        background: rgba(2, 132, 199, 0.08);
        color: #0284c7;
        box-shadow: 0 3px 12px rgba(2, 132, 199, 0.1);
    }

    /* Quick Suggestion Chips */
    .chips-wrapper {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-top: 8px;
    }

    .suggestion-chip {
        background: #f8fafc;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        padding: 5px 11px;
        font-size: 0.74rem;
        font-weight: 800;
        color: #475569;
        cursor: pointer;
        transition: all 0.15s ease;
        user-select: none;
    }

    .suggestion-chip:hover {
        background: #07095a;
        border-color: #07095a;
        color: #ffde1b;
        transform: translateY(-1px);
    }

    .fee-badge {
        font-size: 0.68rem;
        font-weight: 900;
        text-transform: uppercase;
        padding: 3px 8px;
        border-radius: 4px;
        letter-spacing: 0.04em;
        display: inline-block;
    }

    .badge-tuition { background: #e0e7ff; color: #07095a; border: 1px solid #c7d2fe; }
    .badge-osf { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
    .badge-activity { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
    .badge-other { background: #f3e8ff; color: #6b21a8; border: 1px solid #e9d5ff; }

    .badge-settled { background: #dcfce7; color: #15803d; border: 1px solid #86efac; }
    .badge-unpaid { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
    .badge-partial { background: #fef9c3; color: #854d0e; border: 1px solid #fef08a; }

    /* Step 3 Dynamic Fee Cards Grid */
    .step3-fees-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 12px;
        margin-bottom: 18px;
    }

    .step3-fee-box {
        border: 1.5px solid #e2e8f0;
        border-radius: 10px;
        padding: 13px 15px;
        background: #ffffff;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 10px;
        transition: all 0.2s ease;
        box-shadow: 0 2px 6px rgba(0,0,0,0.02);
    }

    .step3-fee-box:hover {
        border-color: #07095a;
        transform: translateY(-1px);
        box-shadow: 0 4px 14px rgba(7, 9, 90, 0.06);
    }

    .step3-fee-box.active-fee {
        border-color: #059669;
        background: #f0fdf4;
        box-shadow: 0 4px 16px rgba(5, 150, 105, 0.1);
    }

    .step3-fee-box.settled-fee {
        background: #f8fafc;
        border-color: #e2e8f0;
        opacity: 0.75;
    }

    .step3-pay-full-btn {
        background: #ecfdf5;
        border: 1px solid #a7f3d0;
        color: #047857;
        font-weight: 800;
        font-size: 0.72rem;
        padding: 2px 8px;
        border-radius: 4px;
        cursor: pointer;
        text-decoration: none;
        transition: all 0.15s ease;
    }

    .step3-pay-full-btn:hover {
        background: #059669;
        color: #ffffff;
        border-color: #059669;
    }

    /* Grand Total Banner */
    .grand-total-banner {
        background: linear-gradient(135deg, #07095a 0%, #143a91 100%);
        color: #ffffff;
        border-radius: 12px;
        padding: 18px 24px;
        margin-bottom: 22px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        box-shadow: 0 6px 20px rgba(7, 9, 90, 0.16);
    }

    /* Action Buttons */
    .btn-submit-encode {
        background: #07095a;
        color: #ffde1b;
        font-weight: 900;
        font-size: 0.95rem;
        padding: 12px 36px;
        border: 1.5px solid #07095a;
        border-radius: 9px;
        cursor: pointer;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        box-shadow: 0 4px 14px rgba(7, 9, 90, 0.16);
        transition: all 0.2s ease;
    }

    .btn-submit-encode:hover {
        background: #143a91;
        border-color: #143a91;
        transform: translateY(-1px);
        box-shadow: 0 6px 18px rgba(7, 9, 90, 0.22);
    }

    .btn-cancel-custom {
        background: #ffffff;
        color: #475569;
        font-weight: 800;
        font-size: 0.9rem;
        padding: 12px 24px;
        border: 1.5px solid #cbd5e1;
        border-radius: 9px;
        text-decoration: none;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.2s ease;
    }

    .btn-cancel-custom:hover {
        background: #f1f5f9;
        color: #1e293b;
        border-color: #94a3b8;
    }

    /* Live Preview Table */
    .preview-table-box {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        overflow: hidden;
        margin-bottom: 20px;
        box-shadow: 0 4px 14px rgba(0,0,0,0.04);
    }

    .preview-header-bar {
        background: linear-gradient(135deg, #07095a, #143a91);
        color: #ffffff;
        padding: 12px 16px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .preview-live-badge {
        background: #ffde1b;
        color: #07095a;
        font-size: 0.68rem;
        font-weight: 900;
        text-transform: uppercase;
        padding: 2px 7px;
        border-radius: 4px;
        letter-spacing: 0.05em;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }

    .preview-settlement-table {
        width: 100%;
        border-collapse: collapse;
        font-family: 'Outfit', sans-serif;
        font-size: 0.82rem;
        border: 1px solid #e2e8f0;
    }

    .preview-settlement-table th,
    .preview-settlement-table td {
        border: 1px solid #e2e8f0;
        padding: 8px 10px;
        text-align: center;
        vertical-align: middle;
    }

    .preview-settlement-table th {
        background: #f8fafc;
        color: #07095a;
        font-weight: 800;
        font-size: 0.78rem;
        text-transform: uppercase;
        border-bottom: 2px solid #07095a;
    }

    @media (max-width: 768px) {
        .preview-settlement-table,
        .preview-settlement-table tbody,
        .preview-settlement-table tr {
            display: block;
            width: 100%;
        }
        .preview-settlement-table thead {
            display: none;
        }
        .preview-settlement-table td {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 12px;
            text-align: right;
            border: none;
            border-bottom: 1px solid #f1f5f9;
        }
        .preview-settlement-table td::before {
            content: attr(data-label);
            font-weight: 800;
            font-size: 0.74rem;
            text-transform: uppercase;
            color: #64748b;
            text-align: left;
            margin-right: 12px;
        }
    }

    /* Recent Payments Sidebar List */
    .recent-payment-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 10px 0;
        border-bottom: 1px dashed #e2e8f0;
        font-size: 0.82rem;
    }

    .recent-payment-item:last-child {
        border-bottom: none;
    }

    /* Selected Student Box */
    .selected-pupil-box {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 12px 14px;
        background: #ecfdf5;
        border: 1.5px solid #a7f3d0;
        border-radius: 8px;
        color: #065f46;
        margin-top: 8px;
    }
</style>

{{-- Header & Back Navigation --}}
<div class="encode-page-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px;">
    <div>
        <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 4px;">
            <a href="{{ route('admin.payments.index') }}" style="color: var(--navy-light); text-decoration: none; font-size: 0.82rem; font-weight: 700; display: inline-flex; align-items: center; gap: 4px;">
                <i data-lucide="arrow-left" style="width:14px;height:14px;"></i> Back to Payment Transactions
            </a>
            <span style="color: var(--gray-400);">&bull;</span>
            <span style="font-size: 0.76rem; background: #e0e7ff; color: #07095a; padding: 2px 8px; border-radius: 999px; font-weight: 800; text-transform: uppercase;">
                Official Cashiering
            </span>
        </div>
        <h2 style="margin: 0; color: var(--navy-dark); font-family: 'Outfit', sans-serif; font-weight: 900;">
            Encode Payment Transaction
        </h2>
        <p style="margin: 4px 0 0 0; color: var(--gray-500); font-size: 0.88rem;">
            Record pupil tuition, other school fees, and issue cashier settlement receipts matching the official settlement format.
        </p>
    </div>

    @if(isset($schoolYears) && $schoolYears->isNotEmpty())
    <div style="display: flex; align-items: center; gap: 8px; background: #ffffff; padding: 6px 12px; border: 1.5px solid #cbd5e1; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
        <i data-lucide="calendar" style="width: 15px; height: 15px; color: #07095a;"></i>
        <span style="font-size: 0.74rem; font-weight: 800; color: #07095a; text-transform: uppercase;">School Year:</span>
        <select id="sy_selector" onchange="window.location.href = '{{ route('admin.payments.create') }}?school_year_id=' + this.value" style="border: none; background: transparent; font-size: 0.82rem; font-weight: 800; color: #07095a; cursor: pointer; outline: none;">
            @foreach($schoolYears as $sy)
                <option value="{{ $sy->id }}" {{ (string)($selectedSchoolYear ?? '') === (string)$sy->id ? 'selected' : '' }}>
                    {{ $sy->name }}{{ $sy->is_current ? ' (Active)' : '' }}
                </option>
            @endforeach
            <option value="all" {{ ($selectedSchoolYear ?? '') === 'all' ? 'selected' : '' }}>All Academic Years</option>
        </select>
    </div>
    @endif
</div>

@if(isset($errors) && $errors->any())
<div style="background: #fee2e2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 16px; border-radius: 10px; margin-bottom: 20px; font-size: 0.85rem; font-weight: 600;">
    <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 4px;">
        <i data-lucide="alert-triangle" style="width: 16px; height: 16px; color: #cf0707;"></i>
        <span>Please correct the errors below:</span>
    </div>
    <ul style="margin: 0; padding-left: 20px; font-weight: 500;">
        @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
</div>
@endif

<div class="encode-layout-grid">
    {{-- LEFT COLUMN: THE ENCODING FORM --}}
    <div class="encode-card">
        <form action="{{ route('admin.payments.store') }}" method="POST" id="encodePaymentForm">
            @csrf

            {{-- TOP ROW: GRADE LEVEL & STUDENT NAME --}}
            <div style="display: grid; grid-template-columns: 170px 1fr; gap: 16px; align-items: start; margin-bottom: 22px;">
                <div>
                    <label class="form-field-label" style="color: #07095a;">Grade Level</label>
                    <select id="grade_filter" class="form-control-custom">
                        <option value="">All Grades</option>
                        <option value="Kinder">Kinder</option>
                        @for($i=1; $i<=6; $i++)
                            <option value="Grade {{ $i }}">Grade {{ $i }}</option>
                        @endfor
                    </select>
                </div>

                <div style="position: relative;">
                    <label class="form-field-label" style="color: #07095a;">Student Name <span class="required">*</span></label>
                    <div style="position: relative;">
                        <input type="text" id="student_search_input" placeholder="Search pupil name (e.g. Juan, Dela Cruz)..." autocomplete="off" class="form-control-custom" style="padding-left: 36px;">
                        <i data-lucide="search" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); width: 15px; height: 15px; color: #64748b;"></i>
                    </div>

                    <select name="student_id" id="student_select_hidden" required style="display: none;">
                        <option value="">-- Select Pupil --</option>
                        @foreach($students as $s)
                            @php
                                $targetYear = $targetSyId ?? $activeSchoolYear?->id;
                                $activeEnrollment = $s->enrollments?->firstWhere('school_year_id', $targetYear);
                                $effectiveGrade = $activeEnrollment?->grade_level ?: $s->grade_level;
                                $effectiveStatus = strtolower($activeEnrollment?->enrollment_status ?: ($s->enrollment_status ?? 'enrolled'));

                                if ($effectiveStatus === 'archived' || $s->enrollment_status === 'archived') {
                                    continue;
                                }

                                // Defense-in-depth: Strict Academic Year Isolation across all grades
                                // Pupil must have an active enrollment in this school year OR student.school_year_id matching this year
                                if ($targetYear) {
                                    $isEnrolledInTarget = $activeEnrollment || ((int)$s->school_year_id === (int)$targetYear);
                                    if (!$isEnrolledInTarget) {
                                        continue;
                                    }
                                }

                                $middle = !empty($s->middle_name) ? ' ' . strtoupper(substr(trim($s->middle_name), 0, 1)) . '.' : '';
                                $displayName = trim($s->first_name . $middle . ' ' . $s->last_name);
                                if(empty($displayName)) $displayName = $s->user?->name ?? 'Student #' . $s->id;
                                $cleanGrade = preg_replace('/^Grade\s*/i', '', $effectiveGrade ?? '—');
                                if(stripos($cleanGrade, 'Kinder') !== false) $cleanGrade = 'Kinder';

                                $scopedFees = $s->studentFees;
                                if (($selectedSchoolYear ?? '') !== 'all' && $targetYear) {
                                    $scopedFees = $scopedFees->where('school_year_id', $targetYear);
                                }
                                $scopedFeeCount = $scopedFees->count();
                                $scopedTotalBal = (float) $scopedFees->sum('balance');
                            @endphp
                            <option value="{{ $s->id }}" 
                                    data-grade="{{ $effectiveGrade }}" 
                                    data-cleangrade="{{ $cleanGrade }}"
                                    data-display="{{ $displayName }}"
                                    data-lrn="{{ $s->lrn ?? $s->student_number }}"
                                    data-status="{{ $effectiveStatus }}"
                                    data-balance="{{ number_format($scopedTotalBal, 2, '.', '') }}"
                                    data-fees-count="{{ $scopedFeeCount }}"
                                    {{ old('student_id', $selectedStudentId ?? '') == $s->id ? 'selected' : '' }}>
                                {{ $displayName }} ({{ $effectiveGrade }})
                            </option>
                        @endforeach
                    </select>

                    {{-- Search Results Dropdown --}}
                    <div id="student_dropdown_results" style="display: none; position: absolute; top: 100%; left: 0; right: 0; background: white; border: 1.5px solid #cbd5e1; border-radius: 8px; max-height: 240px; overflow-y: auto; z-index: 100; box-shadow: 0 10px 25px rgba(7,9,90,0.12); margin-top: 4px;">
                    </div>

                    {{-- Selected Pupil Confirmation Banner (Directly under Student Name label) --}}
                    <div id="selected_pupil_display" class="selected-pupil-box" style="display: none; border: 1.5px solid #a7f3d0; border-radius: 10px; padding: 10px 16px; background: #ecfdf5; justify-content: space-between; align-items: center;">
                        <div>
                            <div style="font-weight: 900; font-size: 0.98rem; color: #065f46;" id="disp_pupil_name"></div>
                            <div style="font-size: 0.8rem; color: #047857; margin-top: 2px;">
                                Grade: <strong id="disp_pupil_grade"></strong> &bull; LRN/ID: <span id="disp_pupil_lrn"></span> &bull; <span id="disp_pupil_balance_wrap">Balance: <strong id="disp_pupil_balance"></strong></span>
                            </div>
                        </div>
                        <button type="button" id="btn_clear_pupil" style="background: #ffffff; border: 1px solid #fca5a5; border-radius: 6px; padding: 4px 10px; color: #cf0707; font-size: 0.78rem; font-weight: 800; cursor: pointer; display: flex; align-items: center; gap: 4px;">
                            <i data-lucide="x" style="width: 13px; height: 13px;"></i> Change
                        </button>
                    </div>
                </div>
            </div>

            {{-- STEP 1: BALANCES BOX --}}
            <div class="form-section-block" id="step1_balances_wrapper">
                <div class="form-section-title">
                    <span class="step-pill-tag">STEP 1:</span>
                    <span>Pupil Assessed Balances</span>
                </div>
                <div id="step1_card_box" style="background: #f8fafc; border: 1.5px solid #e2e8f0; border-radius: 10px; padding: 18px 20px;">
                    <div id="step1_balances_placeholder" style="text-align: center; color: #64748b; padding: 22px 12px; font-size: 0.88rem;">
                        <i data-lucide="user-search" style="width: 26px; height: 26px; color: #94a3b8; margin-bottom: 6px; display: inline-block;"></i>
                        <div style="font-weight: 600;">Please search and select a pupil above to view assessed balances.</div>
                    </div>

                    <div id="step1_balances_content" style="display: none;">
                        <div style="display: flex; justify-content: space-between; align-items: baseline; border-bottom: 1.5px solid #e2e8f0; padding-bottom: 12px; margin-bottom: 14px; flex-wrap: wrap; gap: 8px;">
                            <div>
                                <span style="font-size: 0.82rem; font-weight: 900; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em; display: block;">
                                    BALANCES DUE:
                                </span>
                                <div style="font-size: 2.1rem; font-weight: 900; color: #cf0707; font-family: 'Outfit', sans-serif; line-height: 1.1;">
                                    ₱<span id="step1_disp_total_bal">0.00</span>
                                </div>
                            </div>
                            <span id="step1_account_count_badge" style="font-size: 0.74rem; background: #e0e7ff; color: #07095a; padding: 4px 12px; border-radius: 999px; font-weight: 800;">
                                0 Accounts
                            </span>
                        </div>

                        <div id="step1_breakdown_container" style="display: flex; flex-direction: column; gap: 8px;">
                            {{-- Populated dynamically --}}
                        </div>
                    </div>
                </div>
            </div>

            {{-- STEP 2: DATE & OR --}}
            <div class="form-section-block">
                <div class="form-section-title">
                    <span class="step-pill-tag">STEP 2:</span>
                    <span>Cashier Settlement Details</span>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                    <div>
                        <label class="form-field-label">DATE: <span class="required">*</span></label>
                        <input type="date" name="payment_date" id="input_payment_date" value="{{ old('payment_date', date('Y-m-d')) }}" required class="form-control-custom">
                    </div>

                    <div>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                            <label class="form-field-label" style="margin: 0;">OR: <span class="required">*</span></label>
                            <button type="button" id="btn_auto_or" style="background: #eff6ff; border: 1px solid #bfdbfe; color: #1d4ed8; font-size: 0.72rem; font-weight: 800; border-radius: 4px; padding: 2px 8px; cursor: pointer;">
                                Generate #
                            </button>
                        </div>
                        <div style="position: relative;">
                            <input type="text" name="or_number" id="input_or_number" value="{{ old('or_number') }}" placeholder="e.g. 9998, OR-2026-01" class="form-control-custom" style="padding-left: 34px;" required>
                            <i data-lucide="hash" style="position: absolute; left: 11px; top: 50%; transform: translateY(-50%); width: 15px; height: 15px; color: #94a3b8;"></i>
                        </div>
                    </div>
                </div>
            </div>

            {{-- STEP 3: FEE PAYMENT INPUTS & DESCRIPTION --}}
            <div class="form-section-block" id="step3_payments_wrapper">
                <div class="form-section-title">
                    <span class="step-pill-tag">STEP 3:</span>
                    <span>Fee Payment Allocation &amp; Description</span>
                </div>
                <div id="step3_card_box">
                    <div id="step3_placeholder" style="text-align: center; color: #64748b; padding: 24px 12px; font-size: 0.88rem; background: #f8fafc; border: 1.5px dashed #cbd5e1; border-radius: 10px;">
                        <i data-lucide="layers" style="width: 26px; height: 26px; color: #94a3b8; margin-bottom: 6px; display: inline-block;"></i>
                        <div style="font-weight: 600;">Please select a pupil in Step 1 to enter fee payments.</div>
                    </div>

                    <div id="step3_content" style="display: none;">
                        {{-- Horizontal Grid for ALL Fee Amount Inputs --}}
                        <div id="step3_fee_inputs_grid" class="step3-fees-grid">
                            {{-- Populated dynamically for EVERY fee structure --}}
                        </div>

                        {{-- OTHER PAYMENTS SECTION (Unpaid Document Requests) --}}
                        <div id="step3_other_payments_section" style="display: none; margin-top: 16px; border-top: 1.5px dashed #cbd5e1; padding-top: 14px;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; gap: 8px; flex-wrap: wrap;">
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <span style="background: #fef9c3; color: #854d0e; border: 1px solid #fde047; font-size: 0.72rem; font-weight: 900; padding: 3px 9px; border-radius: 6px; text-transform: uppercase;">
                                        Other Payments
                                    </span>
                                    <span style="font-size: 0.85rem; font-weight: 800; color: #07095a;">
                                        Registrar Document Requests (Isolated from Tuition/OSF Ledger Balance)
                                    </span>
                                </div>
                            </div>
                            <div id="step3_other_payments_grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 10px;">
                                {{-- Populated dynamically per pupil --}}
                            </div>
                        </div>

                        {{-- DESCRIPTION INPUT --}}
                        <div style="border-top: 1.5px dashed #e2e8f0; padding-top: 16px; margin-top: 6px;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                                <label class="form-field-label" style="margin: 0;">DESCRIPTION</label>
                                <span style="font-size: 0.72rem; color: #64748b;">Official Receipt Remark</span>
                            </div>
                            <input type="text" name="description" id="input_description" value="{{ old('description') }}" placeholder="e.g. Sep. Tuition Fee, Aug. OSF..." class="form-control-custom" style="font-size: 0.92rem; font-weight: 700; padding: 11px 14px;">
                            
                            {{-- Quick suggestion chips --}}
                            <div class="chips-wrapper" id="desc_chips_wrapper">
                                <span class="suggestion-chip" data-val="Sep. Tuition Fee">Sep. Tuition Fee</span>
                                <span class="suggestion-chip" data-val="Oct. Tuition Fee">Oct. Tuition Fee</span>
                                <span class="suggestion-chip" data-val="Aug. OSF">Aug. OSF</span>
                                <span class="suggestion-chip" data-val="Sep. OSF">Sep. OSF</span>
                                <span class="suggestion-chip" data-val="Activity Fee">Activity Fee</span>
                                <span class="suggestion-chip" data-val="Tuition Downpayment">Tuition Downpayment</span>
                                <span class="suggestion-chip" data-val="Full Settlement">Full Settlement</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- STEP 4: MODE OF PAYMENT --}}
            <div class="form-section-block">
                <div class="form-section-title">
                    <span class="step-pill-tag">STEP 4:</span>
                    <span>Mode of Payment</span>
                </div>
                <div>
                    <label class="form-field-label" style="text-align: center; display: block; font-size: 0.9rem; letter-spacing: 0.05em; margin-bottom: 14px;">
                        MODE OF PAYMENT
                    </label>

                    <div class="mode-cards-grid">
                        <label class="mode-radio-label active" id="label_mode_cash">
                            <input type="radio" name="payment_method" value="cash" class="mode-radio-input" checked onchange="handleModeChange(this)">
                            <span>💵 Cash (Physical)</span>
                        </label>

                        <label class="mode-radio-label" id="label_mode_gcash">
                            <input type="radio" name="payment_method" value="gcash" class="mode-radio-input" onchange="handleModeChange(this)">
                            <span>📱 GCash (E-Wallet)</span>
                        </label>

                        <label class="mode-radio-label" id="label_mode_bank">
                            <input type="radio" name="payment_method" value="bank_transfer" class="mode-radio-input" onchange="handleModeChange(this)">
                            <span>🏦 Bank Transfer</span>
                        </label>

                        <label class="mode-radio-label" id="label_mode_check">
                            <input type="radio" name="payment_method" value="check" class="mode-radio-input" onchange="handleModeChange(this)">
                            <span>🧾 Bank Check</span>
                        </label>
                    </div>

                    <div class="form-group" id="group_ref_number" style="display: none; margin-top: 14px; margin-bottom: 0;">
                        <label class="form-field-label">Reference / Confirmation #</label>
                        <input type="text" name="reference_number" id="input_reference_number" value="{{ old('reference_number') }}" placeholder="e.g. GCash Ref 100234891 or Bank Wire Ref" class="form-control-custom">
                    </div>
                </div>
            </div>

            {{-- TOTAL BOX --}}
            <div class="grand-total-banner">
                <span style="font-size: 1.15rem; font-weight: 900; color: #ffde1b; letter-spacing: 0.06em; text-transform: uppercase;">
                    TOTAL:
                </span>
                <span style="font-family: 'Outfit', sans-serif; font-size: 2rem; font-weight: 900; color: #ffffff;">
                    ₱<span id="grand_total_display">0.00</span>
                </span>
            </div>
            <input type="hidden" name="amount" id="input_amount" value="{{ old('amount', '0.00') }}">

            {{-- ENCODE & CANCEL BUTTONS --}}
            <div style="display: flex; justify-content: flex-end; gap: 12px; align-items: center; margin-top: 24px;">
                <button type="submit" class="btn-submit-encode" id="btn_submit_encode">
                    <i data-lucide="check-circle" style="width: 17px; height: 17px;"></i> ENCODE
                </button>
                <a href="{{ route('admin.payments.index') }}" class="btn-cancel-custom">
                    CANCEL
                </a>
            </div>
        </form>
    </div>

    {{-- BOTTOM SIDE: LIVE SETTLEMENT ROW PREVIEW & GUIDELINES --}}
    <div>
        {{-- Card: Live Settlement Row Preview --}}
        <div class="preview-table-box">
            <div class="preview-header-bar">
                <div style="font-weight: 800; font-size: 0.86rem; display: flex; align-items: center; gap: 6px;">
                    <i data-lucide="eye" style="width: 15px; height: 15px; color: #ffde1b;"></i>
                    <span>Settlement Sheet Row Preview</span>
                </div>
                <span class="preview-live-badge">
                    <span style="width: 6px; height: 6px; background: #07095a; border-radius: 999px;"></span> Live
                </span>
            </div>

            <div style="padding: 12px; background: #ffffff;">
                <div style="font-size: 0.74rem; color: #64748b; margin-bottom: 8px;">
                    How this transaction will immediately appear on the cashier settlement ledger &amp; printable report:
                </div>

                <div style="overflow-x: auto;">
                    <table class="preview-settlement-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Receipt #</th>
                                <th>Grade/Level</th>
                                <th>Name of Pupil</th>
                                <th>Kind of Payment</th>
                                <th>Payment Mode</th>
                                <th>Total of Payment</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td id="prev_date" data-label="Date" style="white-space: nowrap;">{{ date('M. d, Y') }}</td>
                                <td id="prev_receipt" data-label="Receipt #" style="font-weight: 700;">{{ $suggestedOr ?? '—' }}</td>
                                <td id="prev_grade" data-label="Grade/Level" style="font-weight: 700;">Kinder</td>
                                <td id="prev_pupil" data-label="Name of Pupil" style="font-weight: 700;">— Select Pupil —</td>
                                <td id="prev_kind" data-label="Kind of Payment">Tuition Fee</td>
                                <td id="prev_mode" data-label="Payment Mode" style="font-weight: 600;">cash</td>
                                <td id="prev_amount" data-label="Total Payment" style="font-weight: 700; text-align: right;">0</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div style="margin-top: 10px; padding: 8px 10px; background: #f8fafc; border-radius: 6px; font-size: 0.73rem; color: #475569; display: flex; align-items: center; gap: 6px;">
                    <i data-lucide="info" style="width: 13px; height: 13px; color: #0284c7; flex-shrink: 0;"></i>
                    <span id="prev_deduction_note">Mode is physical Cash. Will add to "Net Cash on Hand" total.</span>
                </div>
            </div>
        </div>

        {{-- Card: Settlement & Encoding Policy --}}
        <div class="encode-card" style="margin-bottom: 20px; padding: 18px;">
            <div style="font-size: 0.8rem; font-weight: 800; color: #07095a; text-transform: uppercase; margin-bottom: 10px; display: flex; align-items: center; gap: 6px;">
                <i data-lucide="shield-check" style="width: 15px; height: 15px; color: #059669;"></i>
                <span>Cashier Settlement Rules</span>
            </div>
            <ul style="margin: 0; padding-left: 18px; font-size: 0.78rem; color: #475569; line-height: 1.55;">
                <li><strong>Gross Collections</strong>: Reflects the total sum of all tuition and OSF payments recorded.</li>
                <li><strong>GCash Deductions</strong>: Any payment selected as <em>GCash</em> will automatically be routed under <code>Less: Payment thru Gcash</code> for electronic bank reconciliation.</li>
                <li><strong>Net Cash on Hand</strong>: Reconciles physical bank notes inside the cashier drawer for end-of-day campus turnover.</li>
            </ul>
        </div>

        {{-- Card: Recent Encoded Payments --}}
        @if(isset($recentPayments) && $recentPayments->count() > 0)
        <div class="encode-card" style="padding: 18px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                <span style="font-size: 0.8rem; font-weight: 800; color: #07095a; text-transform: uppercase;">
                    Recent Encoded Receipts
                </span>
                <a href="{{ route('admin.payments.index') }}" style="font-size: 0.74rem; font-weight: 700; color: #2563eb; text-decoration: none;">View All &rarr;</a>
            </div>

            @foreach($recentPayments as $rp)
                @php
                    $rpPupil = $rp->student ? trim($rp->student->first_name . ' ' . $rp->student->last_name) : '—';
                    $rpReceipt = $rp->or_number ? preg_replace('/^OR-2026-/i', '', $rp->or_number) : '#' . $rp->id;
                @endphp
                <div class="recent-payment-item">
                    <div>
                        <div style="font-weight: 700; color: #0f172a;">{{ $rpPupil }}</div>
                        <div style="font-size: 0.72rem; color: #64748b;">Receipt #{{ $rpReceipt }} &bull; {{ $rp->payment_date ? $rp->payment_date->format('M. d') : '' }}</div>
                    </div>
                    <div style="text-align: right;">
                        <div style="font-weight: 800; color: #07095a;">₱{{ number_format($rp->amount) }}</div>
                        <span style="font-size: 0.68rem; font-weight: 700; text-transform: uppercase; color: {{ $rp->payment_method === 'gcash' ? '#0284c7' : '#059669' }};">
                            {{ $rp->payment_method === 'gcash' ? 'Gcash' : 'Cash' }}
                        </span>
                    </div>
                </div>
            @endforeach
        </div>
        @endif
    </div>
</div>

<script @nonce>
document.addEventListener('DOMContentLoaded', function() {
    // --- Data Maps ---
    @php
        $targetYear = $targetSyId ?? $activeSchoolYear?->id;
        $feeData = $students->mapWithKeys(function($student) use ($targetYear, $selectedSchoolYear) {
            $fees = $student->studentFees;
            if (($selectedSchoolYear ?? '') !== 'all' && $targetYear) {
                $fees = $fees->where('school_year_id', $targetYear);
            }
            return [$student->id => $fees->map(function($fee) {
                $remBal = (float) $fee->balance;
                $structureType = strtolower($fee->feeStructure?->fee_type ?? '');
                $structureName = strtolower($fee->feeStructure?->name ?? '');

                if ($structureType === 'tuition' || str_contains($structureName, 'tuition')) {
                    $category = 'tuition';
                    $label = 'TUITION';
                    $defaultKind = 'Sep. Tuition Fee';
                    $chips = ['Sep. Tuition Fee', 'Oct. Tuition Fee', 'Tuition Downpayment', 'Monthly Tuition', '1st Qtr Tuition', 'Full Settlement'];
                } elseif ($structureType === 'osf' || str_contains($structureName, 'osf') || str_contains($structureName, 'other school fee') || str_contains($structureName, 'operational service')) {
                    $category = 'osf';
                    $label = 'OSF';
                    $defaultKind = 'Aug. OSF';
                    $chips = ['Aug. OSF', 'Sep. OSF', 'OSF Downpayment', 'Full OSF Settlement'];
                } elseif ($structureType === 'activity' || str_contains($structureName, 'activity')) {
                    $category = 'activity';
                    $label = 'ACTIVITY FEE';
                    $defaultKind = 'Activity Fee';
                    $chips = ['Activity Fee', 'Annual Activity', 'Membership'];
                } else {
                    $category = 'other';
                    $label = strtoupper($fee->feeStructure?->name ?? 'OTHERS');
                    $defaultKind = $fee->feeStructure?->name ?? 'Other Fee';
                    $chips = ['Full Payment', 'Initial Deposit', 'Graduation Fee', 'Books & Materials'];
                }

                return [
                    'id'           => $fee->id,
                    'name'         => $fee->feeStructure?->name ?? 'Fee #' . $fee->id,
                    'label'        => $label,
                    'category'     => $category,
                    'balance'      => number_format($remBal, 2, '.', ''),
                    'amount_paid'  => number_format((float) $fee->amount_paid, 2, '.', ''),
                    'total'        => number_format((float) $fee->total_amount, 2, '.', ''),
                    'is_settled'   => ($remBal <= 0),
                    'default_kind' => $defaultKind,
                    'chips'        => $chips,
                ];
            })->values()];
        });

        $docRequestData = $students->mapWithKeys(function($student) {
            $docs = $student->documentRequests ?? collect();
            return [$student->id => $docs->map(function($dr) {
                return [
                    'id'                       => $dr->id,
                    'tracking_number'          => $dr->tracking_number ?? ('DOC-' . $dr->id),
                    'doc_name'                 => $dr->documentType?->name ?? 'Document Request',
                    'quantity'                 => $dr->quantity,
                    'fee_amount'               => number_format((float) $dr->fee_amount, 2, '.', ''),
                    'payment_method'           => $dr->payment_method,
                    'parent_payment_reference' => $dr->parent_payment_reference,
                    'status'                   => ucfirst($dr->status),
                ];
            })->values()];
        });
    @endphp
    const studentFees = @json($feeData);
    const studentDocRequests = @json($docRequestData);
    const preselectedDocRequestId = {{ !empty($selectedDocRequestId) ? (int) $selectedDocRequestId : 'null' }};
    let appliedPreselectedDoc = false;

    // --- DOM Elements ---
    const studentSelectHidden = document.getElementById('student_select_hidden');
    const studentSearchInput = document.getElementById('student_search_input');
    const studentDropdownResults = document.getElementById('student_dropdown_results');
    const gradeFilter = document.getElementById('grade_filter');

    const selectedPupilDisplay = document.getElementById('selected_pupil_display');
    const dispPupilName = document.getElementById('disp_pupil_name');
    const dispPupilGrade = document.getElementById('disp_pupil_grade');
    const dispPupilLrn = document.getElementById('disp_pupil_lrn');
    const btnClearPupil = document.getElementById('btn_clear_pupil');

    // Step 1 Elements
    const step1BalancesPlaceholder = document.getElementById('step1_balances_placeholder');
    const step1BalancesContent = document.getElementById('step1_balances_content');
    const step1DispTotalBal = document.getElementById('step1_disp_total_bal');
    const step1BreakdownContainer = document.getElementById('step1_breakdown_container');
    const step1AccountCountBadge = document.getElementById('step1_account_count_badge');

    // Step 2 Elements
    const inputPaymentDate = document.getElementById('input_payment_date');
    const inputOrNumber = document.getElementById('input_or_number');
    const btnAutoOr = document.getElementById('btn_auto_or');

    // Step 3 Elements
    const step3Placeholder = document.getElementById('step3_placeholder');
    const step3Content = document.getElementById('step3_content');
    const step3FeeInputsGrid = document.getElementById('step3_fee_inputs_grid');
    const inputDescription = document.getElementById('input_description');

    // Step 4 & Totals Elements
    const groupRefNumber = document.getElementById('group_ref_number');
    const grandTotalDisplay = document.getElementById('grand_total_display');
    const inputAmount = document.getElementById('input_amount');

    // Preview DOM Elements
    const prevDate = document.getElementById('prev_date');
    const prevReceipt = document.getElementById('prev_receipt');
    const prevGrade = document.getElementById('prev_grade');
    const prevPupil = document.getElementById('prev_pupil');
    const prevKind = document.getElementById('prev_kind');
    const prevMode = document.getElementById('prev_mode');
    const prevAmount = document.getElementById('prev_amount');
    const prevDeductionNote = document.getElementById('prev_deduction_note');

    let userHasEditedDescription = false;

    // Build Student Search Array
    const allStudents = Array.from(studentSelectHidden.options)
        .filter(o => o.value !== '' && (o.getAttribute('data-status') || '').toLowerCase() !== 'archived')
        .map(opt => ({
            id: opt.value,
            display: opt.getAttribute('data-display'),
            grade: opt.getAttribute('data-grade'),
            cleanGrade: opt.getAttribute('data-cleangrade'),
            lrn: opt.getAttribute('data-lrn'),
            status: (opt.getAttribute('data-status') || 'enrolled').toLowerCase(),
            balance: parseFloat(opt.getAttribute('data-balance') || '0'),
            feesCount: parseInt(opt.getAttribute('data-fees-count') || '0', 10)
        }));

    function isGradeMatch(studentGrade, studentCleanGrade, filterGrade) {
        if (!filterGrade) return true;
        const norm = str => (str || '').toLowerCase().replace(/kindergarten/g, 'kinder').replace(/^grade\s*/, '').trim();
        const fNorm = norm(filterGrade);
        return norm(studentGrade) === fNorm || norm(studentCleanGrade) === fNorm;
    }

    // --- Smart Grade Extraction Helper ---
    function detectGradeFromQuery(q) {
        if (!q) return null;
        const clean = q.toLowerCase().trim();
        if (clean === 'kinder' || clean === 'kindergarten') {
            return 'Kinder';
        }
        const gMatch = clean.match(/^g([1-6])$/i);
        if (gMatch) {
            return `Grade ${gMatch[1]}`;
        }
        const gradeMatch = clean.match(/^(?:grade|gr)[\s-]*([1-6])$/i);
        if (gradeMatch) {
            return `Grade ${gradeMatch[1]}`;
        }
        return null;
    }

    // --- Search Autocomplete Logic with Smart Grade Detection & Empty State Guidance ---
    function renderDropdown() {
        const rawInput = studentSearchInput.value.trim();
        let query = rawInput.toLowerCase();
        let fGrade = gradeFilter.value;

        studentDropdownResults.innerHTML = '';

        // 1. Smart Grade Search: detect if user typed a grade like "Grade 6", "G6", "Kinder", or "Grade 6 Juan"
        const prefixMatch = rawInput.match(/^(?:g([1-6])|(?:grade|gr)[\s-]*([1-6])|kindergarten|kinder)(?:[\s,:]+(.*))?$/i);
        if (prefixMatch) {
            const num = prefixMatch[1] || prefixMatch[2];
            const detected = num ? `Grade ${num}` : 'Kinder';
            fGrade = detected;
            if (gradeFilter.value !== detected) {
                gradeFilter.value = detected;
            }
            query = (prefixMatch[3] || '').toLowerCase().trim();
        } else {
            const detectedOnly = detectGradeFromQuery(rawInput);
            if (detectedOnly) {
                fGrade = detectedOnly;
                if (gradeFilter.value !== detectedOnly) {
                    gradeFilter.value = detectedOnly;
                }
                query = '';
            }
        }

        // 2. Empty State Guidance: If Grade Level is "All Grades" and user has not typed anything yet
        if (!fGrade && !query) {
            studentDropdownResults.innerHTML = `
                <div style="padding: 18px 14px; text-align: center; color: #64748b; font-size: 0.82rem;">
                    <div style="font-weight: 800; color: #07095a; margin-bottom: 4px; display: flex; align-items: center; justify-content: center; gap: 6px;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: #2563eb;"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                        <span>Select a Grade Level above or type to search pupil name</span>
                    </div>
                    <div style="font-size: 0.74rem; color: #64748b; line-height: 1.4;">
                        Tip: You can also type <strong style="color: #07095a;">&ldquo;Grade 6&rdquo;</strong>, <strong style="color: #07095a;">&ldquo;G6&rdquo;</strong>, or <strong style="color: #07095a;">&ldquo;Kinder&rdquo;</strong> right here to auto-filter by grade level.
                    </div>
                </div>
            `;
            studentDropdownResults.style.display = 'block';
            return;
        }

        // 3. Filter Matching Pupils
        const matches = allStudents.filter(s => {
            if (s.status === 'archived') return false;
            const matchesQuery = !query || s.display.toLowerCase().includes(query) || (s.lrn && s.lrn.toLowerCase().includes(query));
            const matchesGrade = isGradeMatch(s.grade, s.cleanGrade, fGrade);
            return matchesQuery && matchesGrade;
        });

        if (matches.length === 0) {
            studentDropdownResults.innerHTML = `
                <div style="padding: 14px; font-size: 0.84rem; color: #64748b; text-align: center;">
                    No matching pupils found${fGrade ? ' for <strong>' + fGrade + '</strong>' : ''}.
                </div>
            `;
        } else {
            // Header showing count and active level
            const header = document.createElement('div');
            header.style.cssText = 'padding: 6px 14px; background: #f8fafc; border-bottom: 1px solid #e2e8f0; font-size: 0.72rem; font-weight: 800; color: #475569; text-transform: uppercase; letter-spacing: 0.04em; display: flex; justify-content: space-between; align-items: center;';
            const gradeLabel = fGrade || 'All Grades';
            header.innerHTML = `<span>Matching Pupils (${gradeLabel})</span><span>${matches.length} pupil${matches.length === 1 ? '' : 's'}</span>`;
            studentDropdownResults.appendChild(header);

            matches.forEach(s => {
                const item = document.createElement('div');
                item.style.cssText = 'padding: 9px 14px; font-size: 0.86rem; cursor: pointer; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center; gap: 12px;';
                
                let statusBadge = '';
                if (s.status === 'dropped') {
                    statusBadge = '<span style="font-size: 0.68rem; background: #fee2e2; color: #dc2626; padding: 2px 6px; border-radius: 4px; font-weight: 800; margin-left: 6px;">DROPPED</span>';
                } else if (s.status === 'transferred') {
                    statusBadge = '<span style="font-size: 0.68rem; background: #dbeafe; color: #1d4ed8; padding: 2px 6px; border-radius: 4px; font-weight: 800; margin-left: 6px;">TRANSFERRED</span>';
                }

                // Balance Badge / Label
                let balanceBadge = '';
                if (s.feesCount === 0) {
                    balanceBadge = '<span style="font-size: 0.74rem; font-weight: 600; color: #64748b; background: #f1f5f9; border: 1px solid #e2e8f0; padding: 2px 8px; border-radius: 6px; white-space: nowrap;">No Fees</span>';
                } else if (s.balance <= 0) {
                    balanceBadge = '<span style="font-size: 0.74rem; font-weight: 800; color: #15803d; background: #f0fdf4; border: 1px solid #bbf7d0; padding: 2px 8px; border-radius: 6px; white-space: nowrap; display: inline-flex; align-items: center; gap: 4px;">Balance: Fully Paid</span>';
                } else {
                    const formattedBal = s.balance.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                    balanceBadge = `<span style="font-size: 0.74rem; font-weight: 800; color: #b91c1c; background: #fef2f2; border: 1px solid #fecaca; padding: 2px 8px; border-radius: 6px; white-space: nowrap; font-family: 'Outfit', sans-serif;">Balance: ₱${formattedBal}</span>`;
                }

                item.innerHTML = `
                    <div style="min-width: 0; flex: 1;">
                        <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                            <strong style="color: #07095a;">${s.display}</strong>${statusBadge}
                        </div>
                        <div style="font-size: 0.74rem; color: #64748b;">ID/LRN: ${s.lrn || '—'}</div>
                    </div>
                    <div style="display: flex; align-items: center; gap: 10px; flex-shrink: 0;">
                        ${balanceBadge}
                        <span style="font-size: 0.72rem; background: #e0e7ff; color: #07095a; padding: 2px 8px; border-radius: 4px; font-weight: 800; min-width: 48px; text-align: center;">
                            ${s.cleanGrade}
                        </span>
                    </div>
                `;

                item.addEventListener('mouseover', () => item.style.background = '#f8fafc');
                item.addEventListener('mouseout', () => item.style.background = '#ffffff');
                item.addEventListener('click', () => selectStudent(s));

                studentDropdownResults.appendChild(item);
            });
        }

        studentDropdownResults.style.display = 'block';
    }

    function selectStudent(student) {
        studentSelectHidden.value = student.id;
        studentSearchInput.value = '';
        studentDropdownResults.style.display = 'none';
        studentSearchInput.parentElement.style.display = 'none';

        dispPupilName.textContent = student.display;
        dispPupilGrade.textContent = student.grade || '—';
        dispPupilLrn.textContent = student.lrn || '—';

        const dispPupilBal = document.getElementById('disp_pupil_balance');
        if (dispPupilBal) {
            if (student.feesCount === 0) {
                dispPupilBal.textContent = 'No Fees Assessed';
                dispPupilBal.style.color = '#64748b';
            } else if (student.balance <= 0) {
                dispPupilBal.textContent = 'Fully Paid (₱0.00)';
                dispPupilBal.style.color = '#059669';
            } else {
                dispPupilBal.textContent = '₱' + student.balance.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                dispPupilBal.style.color = '#dc2626';
            }
        }

        // Contextual inactive pupil alert box
        const oldAlert = document.getElementById('selected_pupil_status_alert');
        if (oldAlert) oldAlert.remove();

        if (student.status === 'dropped' || student.status === 'transferred') {
            const statusUpper = student.status.toUpperCase();
            const alertBox = document.createElement('div');
            alertBox.id = 'selected_pupil_status_alert';
            alertBox.style.cssText = 'margin-top: 8px; padding: 6px 12px; background: #fffbeb; border: 1px solid #fde68a; border-radius: 6px; font-size: 0.75rem; color: #92400e; display: flex; align-items: center; gap: 6px;';
            alertBox.innerHTML = `<span><strong>Notice:</strong> This learner is officially marked as <strong>${statusUpper}</strong>. Encoded payments will settle remaining account balances.</span>`;
            selectedPupilDisplay.querySelector('div').appendChild(alertBox);
        }

        selectedPupilDisplay.style.display = 'flex';

        // Update Live Preview
        prevPupil.textContent = student.display;
        prevGrade.textContent = student.cleanGrade || student.grade || '—';

        userHasEditedDescription = false;
        inputDescription.value = '';

        // Render Step 1 (Balances) & Step 3 (Payment Inputs)
        renderStep1Balances(student.id);
        renderStep3FeeInputs(student.id);

        if (window.lucide) lucide.createIcons();
    }

    btnClearPupil.addEventListener('click', function() {
        studentSelectHidden.value = '';
        selectedPupilDisplay.style.display = 'none';
        const oldAlert = document.getElementById('selected_pupil_status_alert');
        if (oldAlert) oldAlert.remove();
        const dispPupilBal = document.getElementById('disp_pupil_balance');
        if (dispPupilBal) dispPupilBal.textContent = '';
        studentSearchInput.parentElement.style.display = 'block';
        studentSearchInput.value = '';
        studentDropdownResults.style.display = 'none';

        // Step 1 reset
        step1BalancesContent.style.display = 'none';
        step1BreakdownContainer.innerHTML = '';
        step1DispTotalBal.textContent = '0.00';
        step1BalancesPlaceholder.style.display = 'block';

        // Step 3 reset
        step3Content.style.display = 'none';
        step3FeeInputsGrid.innerHTML = '';
        step3Placeholder.style.display = 'block';
        inputDescription.value = '';
        userHasEditedDescription = false;

        // Total reset
        grandTotalDisplay.textContent = '0.00';
        inputAmount.value = '0.00';

        // Preview reset
        prevPupil.textContent = '— Select Pupil —';
        prevGrade.textContent = '—';
        prevKind.textContent = 'Tuition Fee';
        prevAmount.textContent = '0';

        studentSearchInput.focus();
        if (window.lucide) lucide.createIcons();
    });

    studentSearchInput.addEventListener('input', renderDropdown);
    studentSearchInput.addEventListener('focus', renderDropdown);
    gradeFilter.addEventListener('change', function() {
        if (studentSelectHidden.value) {
            const curr = allStudents.find(s => s.id == studentSelectHidden.value);
            if (curr && !isGradeMatch(curr.grade, curr.cleanGrade, gradeFilter.value)) {
                btnClearPupil.click();
            }
        }
        if (studentSearchInput.parentElement.style.display !== 'none') {
            studentSearchInput.focus();
            renderDropdown();
        }
    });

    document.addEventListener('click', function(e) {
        if (!studentSearchInput.contains(e.target) && !studentDropdownResults.contains(e.target)) {
            studentDropdownResults.style.display = 'none';
        }
    });

    // --- Step 1: Render Fee Balances (Matches Wireframe Layout) ---
    function renderStep1Balances(studentId) {
        step1BreakdownContainer.innerHTML = '';
        const fees = studentFees[studentId] || [];

        if (fees.length === 0) {
            step1BalancesPlaceholder.style.display = 'block';
            step1BalancesPlaceholder.innerHTML = `
                <i data-lucide="alert-circle" style="width: 20px; height: 20px; color: #f59e0b; margin-bottom: 4px; display: inline-block;"></i>
                <div style="font-weight: 700; color: #92400e;">No fee structures recorded for this pupil.</div>
            `;
            step1BalancesContent.style.display = 'none';
            step1DispTotalBal.textContent = '0.00';
            if (step1AccountCountBadge) step1AccountCountBadge.textContent = '0 Accounts';
            return;
        }

        step1BalancesPlaceholder.style.display = 'none';
        step1BalancesContent.style.display = 'block';
        if (step1AccountCountBadge) {
            step1AccountCountBadge.textContent = `${fees.length} Account${fees.length === 1 ? '' : 's'}`;
        }

        let totalRemainingAll = 0.0;
        const otherFees = [];

        fees.forEach(f => {
            const remBal = parseFloat(f.balance) || 0;
            const isSettled = f.is_settled || remBal <= 0;
            totalRemainingAll += remBal;

            if (f.category === 'other') {
                otherFees.push(f);
                return;
            }

            const row = document.createElement('div');
            row.style.cssText = 'display: flex; justify-content: space-between; align-items: center; border-bottom: 1px dashed #e2e8f0; padding-bottom: 6px;';
            row.innerHTML = `
                <div style="display: flex; align-items: center; gap: 8px;">
                    <span class="fee-badge badge-${f.category}">${f.label}</span>
                    <span style="font-weight: 700; color: #334155; font-size: 0.88rem;">${f.name}</span>
                </div>
                <span style="font-weight: 900; font-family: 'Outfit', sans-serif; font-size: 0.95rem; color: ${isSettled ? '#15803d' : '#07095a'};">
                    ₱${remBal.toLocaleString('en-US', {minimumFractionDigits: 2})}
                    ${isSettled ? '<span class="fee-badge badge-settled" style="margin-left: 6px;">PAID</span>' : ''}
                </span>
            `;
            step1BreakdownContainer.appendChild(row);
        });

        // Group other fees under OTHERS:
        if (otherFees.length > 0) {
            const othersHeader = document.createElement('div');
            othersHeader.style.cssText = 'margin-top: 6px; padding-top: 6px; border-top: 1px dashed #e2e8f0; font-weight: 800; font-size: 0.78rem; color: #64748b; text-transform: uppercase; letter-spacing: 0.04em;';
            othersHeader.innerHTML = `<span>Other Accounts:</span>`;
            step1BreakdownContainer.appendChild(othersHeader);

            otherFees.forEach(of => {
                const remBal = parseFloat(of.balance) || 0;
                const isSettled = of.is_settled || remBal <= 0;
                const subRow = document.createElement('div');
                subRow.style.cssText = 'display: flex; justify-content: space-between; align-items: center; padding-left: 10px; font-size: 0.85rem; color: #334155; margin-top: 4px;';
                subRow.innerHTML = `
                    <div style="display: flex; align-items: center; gap: 6px;">
                        <span class="fee-badge badge-other">OTHER</span>
                        <span style="font-weight: 700;">${of.name}</span>
                    </div>
                    <span style="font-weight: 800; font-family: 'Outfit', sans-serif; color: ${isSettled ? '#15803d' : '#07095a'};">
                        ₱${remBal.toLocaleString('en-US', {minimumFractionDigits: 2})}
                        ${isSettled ? '<span class="fee-badge badge-settled" style="margin-left: 6px;">PAID</span>' : ''}
                    </span>
                `;
                step1BreakdownContainer.appendChild(subRow);
            });
        }

        step1DispTotalBal.textContent = totalRemainingAll.toLocaleString('en-US', {minimumFractionDigits: 2});
    }

    // --- Step 3: Render Fee Inputs (TUITION, OSF, ACTIVITY FEE, OTHERS) & Document Requests ---
    function renderStep3FeeInputs(studentId) {
        step3FeeInputsGrid.innerHTML = '';
        const otherSection = document.getElementById('step3_other_payments_section');
        const otherGrid = document.getElementById('step3_other_payments_grid');
        if (otherGrid) otherGrid.innerHTML = '';

        const fees = studentFees[studentId] || [];
        const docs = studentDocRequests[studentId] || [];

        if (fees.length === 0 && docs.length === 0) {
            step3Placeholder.style.display = 'block';
            step3Placeholder.innerHTML = `
                <i data-lucide="alert-circle" style="width: 20px; height: 20px; color: #f59e0b; margin-bottom: 4px; display: inline-block;"></i>
                <div style="font-weight: 700; color: #92400e;">No active fee accounts or unpaid document requests available for payment.</div>
            `;
            step3Content.style.display = 'none';
            if (otherSection) otherSection.style.display = 'none';
            inputAmount.value = '0.00';
            recalculateGrandTotals();
            return;
        }

        step3Placeholder.style.display = 'none';
        step3Content.style.display = 'block';

        fees.forEach((f, idx) => {
            const remBal = parseFloat(f.balance) || 0;
            const isSettled = f.is_settled || remBal <= 0;

            const feeBox = document.createElement('div');
            feeBox.id = `fee_box_${f.id}`;
            feeBox.className = `step3-fee-box ${isSettled ? 'settled-fee' : ''}`;

            feeBox.innerHTML = `
                <div>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                        <span class="fee-badge badge-${f.category}">${f.label}</span>
                        ${!isSettled ? `
                            <button type="button" class="step3-pay-full-btn btn-step3-pay-full" data-fee-id="${f.id}" data-bal="${remBal}">
                                Pay Full
                            </button>
                        ` : `
                            <span class="fee-badge badge-settled">Settled</span>
                        `}
                    </div>
                    <div style="font-size: 0.82rem; font-weight: 800; color: #07095a; margin-bottom: 4px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="${f.name}">
                        ${f.name}
                    </div>
                    <div style="font-size: 0.74rem; color: #64748b;">
                        Rem: <strong style="color: #0f172a; font-family: 'Outfit', sans-serif;">₱${remBal.toLocaleString('en-US', {minimumFractionDigits: 2})}</strong>
                    </div>
                </div>

                <div style="margin-top: 6px;">
                    <input type="hidden" name="fees[${idx}][student_fee_id]" value="${f.id}">
                    <input type="hidden" name="fees[${idx}][selected]" value="1">
                    <input type="hidden" name="fees[${idx}][kind]" id="fee_kind_${f.id}" value="${f.default_kind}">
                    
                    <div style="position: relative;">
                        <span style="position: absolute; left: 10px; top: 50%; transform: translateY(-50%); font-weight: 800; font-size: 0.85rem; color: #64748b;">₱</span>
                        <input type="number" 
                               step="0.01" 
                               min="0" 
                               max="${remBal}" 
                               name="fees[${idx}][amount]" 
                               id="fee_amt_${f.id}" 
                               data-fee-id="${f.id}" 
                               data-label="${f.label}" 
                               data-name="${f.name}"
                               data-default-kind="${f.default_kind}" 
                               data-max="${remBal}" 
                               placeholder="0.00" 
                               class="form-control-custom fee-amount-field" 
                               style="padding-left: 24px; font-size: 0.95rem; font-weight: 900; font-family: 'Outfit', sans-serif;" 
                               ${isSettled ? 'disabled' : ''}>
                    </div>
                </div>
            `;

            step3FeeInputsGrid.appendChild(feeBox);
        });

        // Render Unpaid Document Requests ("Other Payments")
        if (otherSection && otherGrid) {
            if (docs.length > 0) {
                otherSection.style.display = 'block';
                docs.forEach(dr => {
                    const isPreselected = !appliedPreselectedDoc && preselectedDocRequestId && Number(dr.id) === Number(preselectedDocRequestId);
                    const amt = parseFloat(dr.fee_amount) || 0;
                    const card = document.createElement('label');
                    card.className = 'step3-fee-box';
                    card.style.cssText = 'cursor: pointer; display: flex; flex-direction: column; gap: 6px; padding: 12px 14px; border-radius: 10px; border: 1.5px solid ' + (isPreselected ? '#071764' : '#e2e8f0') + '; background: ' + (isPreselected ? '#eef2ff' : '#ffffff') + ';';
                    card.innerHTML = `
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 8px;">
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <input type="checkbox" name="document_request_ids[]" value="${dr.id}" class="doc-request-checkbox" data-amount="${amt.toFixed(2)}" data-label="${dr.doc_name} (#${dr.tracking_number})" data-method="${dr.payment_method || ''}" data-ref="${dr.parent_payment_reference || ''}" ${isPreselected ? 'checked' : ''} style="width: 17px; height: 17px; accent-color: #071764;">
                                <div>
                                    <div style="font-weight: 800; color: #07095a; font-size: 0.85rem;">${dr.doc_name} (x${dr.quantity})</div>
                                    <div style="font-family: monospace; font-size: 0.72rem; color: #475569;">#${dr.tracking_number} &bull; ${dr.status}</div>
                                </div>
                            </div>
                            <strong style="color: #071764; font-family: 'Outfit', sans-serif; font-size: 0.96rem;">₱${amt.toLocaleString('en-US', {minimumFractionDigits: 2})}</strong>
                        </div>
                        <div style="display: flex; gap: 6px; flex-wrap: wrap; font-size: 0.72rem;">
                            ${dr.payment_method ? `<span style="background: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe; padding: 1px 6px; border-radius: 4px; font-weight: 700; text-transform: uppercase;">${dr.payment_method.replace('_', ' ')}</span>` : ''}
                            ${dr.parent_payment_reference ? `<span style="background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0; padding: 1px 6px; border-radius: 4px; font-family: monospace; font-weight: 700;">Parent Ref: ${dr.parent_payment_reference}</span>` : ''}
                        </div>
                    `;
                    otherGrid.appendChild(card);

                    if (isPreselected) {
                        appliedPreselectedDoc = true;
                        if (dr.payment_method) {
                            const radio = document.querySelector(`.mode-radio-input[value="${dr.payment_method}"]`);
                            if (radio) {
                                radio.checked = true;
                                handleModeChange(radio);
                            }
                        }
                        const refInput = document.getElementById('input_reference_number');
                        if (refInput && dr.parent_payment_reference && !refInput.value) {
                            refInput.value = dr.parent_payment_reference;
                        }
                    }
                });
            } else {
                otherSection.style.display = 'none';
            }
        }

        attachStep3Events();
        recalculateGrandTotals();
        if (window.lucide) lucide.createIcons();
    }

    function attachStep3Events() {
        // Pay Full shortcuts
        document.querySelectorAll('.btn-step3-pay-full').forEach(btn => {
            btn.addEventListener('click', function() {
                const feeId = this.getAttribute('data-fee-id');
                const bal = parseFloat(this.getAttribute('data-bal')) || 0;
                const input = document.getElementById(`fee_amt_${feeId}`);
                if (input) {
                    input.value = bal > 0 ? bal.toFixed(2) : '';
                    input.dispatchEvent(new Event('input'));
                }
            });
        });

        // Amount input changes
        document.querySelectorAll('.fee-amount-field').forEach(input => {
            input.addEventListener('input', function() {
                recalculateGrandTotals();
            });
        });

        // Document Request ("Other Payments") checkbox toggles
        document.querySelectorAll('.doc-request-checkbox').forEach(cb => {
            cb.addEventListener('change', function() {
                const parentCard = this.closest('.step3-fee-box');
                if (parentCard) {
                    parentCard.style.borderColor = this.checked ? '#071764' : '#e2e8f0';
                    parentCard.style.background = this.checked ? '#eef2ff' : '#ffffff';
                }
                if (this.checked) {
                    const method = this.getAttribute('data-method');
                    const pRef = this.getAttribute('data-ref');
                    if (method) {
                        const radio = document.querySelector(`.mode-radio-input[value="${method}"]`);
                        if (radio) {
                            radio.checked = true;
                            handleModeChange(radio);
                        }
                    }
                    const refInput = document.getElementById('input_reference_number');
                    if (refInput && pRef && !refInput.value) {
                        refInput.value = pRef;
                    }
                }
                recalculateGrandTotals();
            });
        });
    }

    // Description input change
    inputDescription.addEventListener('input', function() {
        userHasEditedDescription = true;
        recalculateGrandTotals();
    });

    // Suggestion chips under DESCRIPTION
    document.querySelectorAll('#desc_chips_wrapper .suggestion-chip').forEach(chip => {
        chip.addEventListener('click', function() {
            const val = this.getAttribute('data-val');
            userHasEditedDescription = true;
            if (!inputDescription.value.trim()) {
                inputDescription.value = val;
            } else if (!inputDescription.value.includes(val)) {
                inputDescription.value += ', ' + val;
            }
            recalculateGrandTotals();
        });
    });

    function recalculateGrandTotals() {
        let total = 0.0;
        const activeKinds = [];

        document.querySelectorAll('.fee-amount-field').forEach(input => {
            const amt = parseFloat(input.value) || 0;
            const feeId = input.getAttribute('data-fee-id');
            const defaultKind = input.getAttribute('data-default-kind') || input.getAttribute('data-label') || 'Fee';
            const feeBox = document.getElementById(`fee_box_${feeId}`);

            if (amt > 0) {
                total += amt;
                activeKinds.push(defaultKind);
                if (feeBox) feeBox.classList.add('active-fee');
            } else {
                if (feeBox) feeBox.classList.remove('active-fee');
            }
        });

        document.querySelectorAll('.doc-request-checkbox:checked').forEach(cb => {
            const amt = parseFloat(cb.getAttribute('data-amount')) || 0;
            const label = cb.getAttribute('data-label') || 'Document Request';
            if (amt > 0) {
                total += amt;
                activeKinds.push(label);
            }
        });

        grandTotalDisplay.textContent = total.toLocaleString('en-US', {minimumFractionDigits: 2});
        inputAmount.value = total > 0 ? total.toFixed(2) : '0.00';

        // Auto-suggest description if not manually customized
        if (!userHasEditedDescription) {
            if (activeKinds.length > 0) {
                inputDescription.value = activeKinds.join(', ');
            } else {
                inputDescription.value = '';
            }
        }

        // Live preview row update
        const descText = inputDescription.value.trim() || activeKinds.join(', ') || 'Tuition Fee';
        prevKind.textContent = descText;
        prevAmount.textContent = total > 0 ? Number(total).toLocaleString('en-US') : '0';
    }

    // Form submission validation safeguard
    const encodeForm = document.getElementById('encodePaymentForm');
    if (encodeForm) {
        encodeForm.addEventListener('submit', function(e) {
            const studentId = studentSelectHidden.value;
            if (!studentId) {
                e.preventDefault();
                alert('Please search and select a pupil first.');
                studentSearchInput.focus();
                return false;
            }

            let totalAmt = 0.0;
            let exceedError = null;

            document.querySelectorAll('.fee-amount-field').forEach(input => {
                const amt = parseFloat(input.value) || 0;
                const max = parseFloat(input.getAttribute('data-max')) || 0;
                const label = input.getAttribute('data-label') || 'Fee';

                if (amt > 0) {
                    totalAmt += amt;
                    if (amt > max) {
                        exceedError = `Payment amount for ${label} (₱${amt.toLocaleString()}) cannot exceed remaining balance (₱${max.toLocaleString()}).`;
                    }
                }
            });

            document.querySelectorAll('.doc-request-checkbox:checked').forEach(cb => {
                totalAmt += (parseFloat(cb.getAttribute('data-amount')) || 0);
            });

            if (exceedError) {
                e.preventDefault();
                alert(exceedError);
                return false;
            }

            if (totalAmt <= 0) {
                e.preventDefault();
                alert('Please enter a fee payment amount or select at least one Other Payment item in Step 3.');
                return false;
            }
        });
    }

    // --- Auto OR Generation ---
    btnAutoOr.addEventListener('click', function() {
        const randomReceipt = Math.floor(9000 + Math.random() * 999);
        inputOrNumber.value = randomReceipt;
        updateLivePreview();
    });

    // --- Live Preview Event Listeners ---
    function updateLivePreview() {
        // Date formatting: Sep. 28, 2026
        const dVal = inputPaymentDate.value;
        if (dVal) {
            const dateObj = new Date(dVal + 'T00:00:00');
            const months = ['Jan.', 'Feb.', 'Mar.', 'Apr.', 'May', 'Jun.', 'Jul.', 'Aug.', 'Sep.', 'Oct.', 'Nov.', 'Dec.'];
            prevDate.textContent = `${months[dateObj.getMonth()]} ${dateObj.getDate()}, ${dateObj.getFullYear()}`;
        } else {
            prevDate.textContent = '—';
        }

        // Receipt
        prevReceipt.textContent = inputOrNumber.value.trim() || '—';
    }

    inputPaymentDate.addEventListener('input', updateLivePreview);
    inputOrNumber.addEventListener('input', updateLivePreview);

    // Initial old value load (if redirected back with validation)
    if (studentSelectHidden.value) {
        const preSelected = allStudents.find(s => s.id === studentSelectHidden.value);
        if (preSelected) {
            selectStudent(preSelected);
        }
    }

    @if(!empty($selectedStudentId))
        const preselectedStudent = allStudents.find(s => s.id == '{{ $selectedStudentId }}');
        if (preselectedStudent) {
            selectStudent(preselectedStudent);
        }
    @endif

    updateLivePreview();
});

// Helper for Payment Mode Radio Cards
function handleModeChange(radio) {
    const val = radio.value;
    const prevMode = document.getElementById('prev_mode');
    const prevDeductionNote = document.getElementById('prev_deduction_note');
    const groupRefNumber = document.getElementById('group_ref_number');

    // Update active card classes
    document.querySelectorAll('.mode-radio-label').forEach(l => {
        l.classList.remove('active', 'gcash-active');
    });

    const parentLabel = radio.closest('.mode-radio-label');
    parentLabel.classList.add('active');

    if (val === 'gcash') {
        parentLabel.classList.add('gcash-active');
        prevMode.textContent = 'Gcash';
        prevMode.style.color = '#0284c7';
        prevDeductionNote.innerHTML = '<span style="color:#0284c7; font-weight:700;">Mode is GCash.</span> Will automatically route under <strong>"Less: Payment thru Gcash"</strong> deduction in settlement totals.';
        if (groupRefNumber) groupRefNumber.style.display = 'block';
    } else if (val === 'bank_transfer') {
        prevMode.textContent = 'Bank Transfer';
        prevMode.style.color = '#07095a';
        prevDeductionNote.innerHTML = '<span style="color:#07095a; font-weight:700;">Mode is Bank Transfer.</span> Non-cash electronic settlement.';
        if (groupRefNumber) groupRefNumber.style.display = 'block';
    } else if (val === 'cash') {
        prevMode.textContent = 'cash';
        prevMode.style.color = '#0f172a';
        prevDeductionNote.innerHTML = '<span style="color:#059669; font-weight:700;">Mode is physical Cash.</span> Will add directly to <strong>"Net Cash on Hand"</strong> collection totals.';
        if (groupRefNumber) groupRefNumber.style.display = 'none';
    } else {
        prevMode.textContent = val.replace('_', ' ');
        prevMode.style.color = '#0f172a';
        prevDeductionNote.innerHTML = `Mode is ${val.replace('_', ' ')}. Non-cash settlement transaction.`;
        if (groupRefNumber) groupRefNumber.style.display = 'none';
    }
}
</script>
@endsection
