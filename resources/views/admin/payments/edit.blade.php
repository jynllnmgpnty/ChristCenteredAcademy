@extends('layouts.dashboard')

@section('title', 'Edit Payment Record - Financial Management')
@section('page_title', 'Edit Payment Record')

@section('content')
<style>
    .edit-page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 22px;
        flex-wrap: wrap;
        gap: 12px;
    }

    .edit-layout-grid {
        display: flex;
        flex-direction: column;
        gap: 24px;
        width: 100%;
    }

    .edit-card {
        background: #ffffff;
        border-radius: 14px;
        border: 1px solid var(--gray-200, #e2e8f0);
        padding: 24px;
        box-shadow: 0 4px 18px rgba(7, 9, 90, 0.04);
        width: 100%;
        box-sizing: border-box;
    }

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

    /* Learner Card Header Banner */
    .learner-summary-banner {
        background: linear-gradient(135deg, #07095a 0%, #0f172a 100%);
        border-radius: 12px;
        padding: 20px 24px;
        color: #ffffff;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px;
        margin-bottom: 24px;
        border-left: 5px solid #ffde1b;
        box-shadow: 0 6px 20px rgba(7, 9, 90, 0.12);
    }

    .learner-profile-meta {
        display: flex;
        align-items: center;
        gap: 16px;
    }

    .learner-avatar-ring {
        width: 52px;
        height: 52px;
        border-radius: 50%;
        background: #030443;
        color: #ffde1b;
        border: 2.5px solid #ffde1b;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 900;
        font-size: 1.15rem;
        font-family: 'Outfit', sans-serif;
        flex-shrink: 0;
    }

    .learner-info-col h3 {
        margin: 0 0 4px 0;
        font-size: 1.18rem;
        font-weight: 800;
        color: #ffffff;
        letter-spacing: -0.01em;
    }

    .learner-chips-row {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    .learner-chip {
        font-size: 0.74rem;
        font-weight: 700;
        padding: 3px 9px;
        border-radius: 6px;
        background: rgba(255, 255, 255, 0.12);
        color: #e2e8f0;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    .learner-chip.gold {
        background: rgba(255, 222, 27, 0.2);
        color: #ffde1b;
        border: 1px solid rgba(255, 222, 27, 0.35);
    }

    /* Fee Account Grid Cards */
    .fee-accounts-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
        gap: 16px;
        margin-top: 12px;
    }

    .fee-account-card {
        background: #ffffff;
        border: 1.5px solid #e2e8f0;
        border-radius: 12px;
        padding: 16px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.03);
        transition: all 0.2s ease;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }

    .fee-account-card.active-allocated {
        border-color: #07095a;
        background: #f8fafc;
        box-shadow: 0 4px 14px rgba(7, 9, 90, 0.08);
    }

    .fee-card-top {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 10px;
    }

    .fee-card-title {
        font-size: 0.92rem;
        font-weight: 800;
        color: #07095a;
        margin: 0 0 2px 0;
    }

    .fee-card-cat-badge {
        font-size: 0.68rem;
        font-weight: 800;
        text-transform: uppercase;
        padding: 2px 7px;
        border-radius: 999px;
        letter-spacing: 0.04em;
    }

    .fee-card-cat-tuition { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
    .fee-card-cat-osf     { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
    .fee-card-cat-other   { background: #fef3c7; color: #b45309; border: 1px solid #fde68a; }

    .fee-metrics-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 8px;
        background: #f1f5f9;
        border-radius: 8px;
        padding: 8px 12px;
        margin-bottom: 12px;
        font-size: 0.76rem;
    }

    .fee-metric-item span.lbl {
        color: #64748b;
        display: block;
        font-weight: 600;
    }

    .fee-metric-item span.val {
        color: #0f172a;
        font-weight: 800;
        font-family: monospace;
        font-size: 0.84rem;
    }

    /* Mode Radio Cards */
    .mode-cards-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 12px;
    }

    @media (max-width: 768px) {
        .mode-cards-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    .mode-radio-label {
        border: 1.5px solid #cbd5e1;
        border-radius: 10px;
        padding: 12px 14px;
        cursor: pointer;
        transition: all 0.2s ease;
        display: flex;
        align-items: center;
        gap: 10px;
        background: #ffffff;
    }

    .mode-radio-label:hover {
        border-color: #94a3b8;
        background: #f8fafc;
    }

    .mode-radio-label.active {
        border-color: #07095a;
        background: #eff6ff;
        box-shadow: 0 0 0 2px rgba(7, 9, 90, 0.15);
    }

    .mode-radio-label input[type="radio"] {
        accent-color: #07095a;
        width: 16px;
        height: 16px;
        margin: 0;
    }

    /* Suggestions Quick Chips */
    .remarks-chips-wrap {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-top: 8px;
    }

    .remark-chip-btn {
        background: #f1f5f9;
        border: 1px solid #cbd5e1;
        border-radius: 999px;
        padding: 3px 10px;
        font-size: 0.74rem;
        font-weight: 700;
        color: #334155;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .remark-chip-btn:hover {
        background: #07095a;
        color: #ffffff;
        border-color: #07095a;
    }

    /* Sticky Bottom Actions Bar */
    .edit-actions-bar {
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 12px;
        padding: 16px 22px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px;
        box-shadow: 0 4px 16px rgba(7, 9, 90, 0.08);
        position: sticky;
        bottom: 20px;
        z-index: 50;
    }

    .btn-update-navy {
        background: #07095a;
        color: #ffde1b;
        font-family: 'Outfit', sans-serif;
        font-size: 0.95rem;
        font-weight: 800;
        padding: 11px 24px;
        border-radius: 9px;
        border: none;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.2s ease;
        letter-spacing: 0.02em;
        box-shadow: 0 4px 12px rgba(7, 9, 90, 0.2);
    }

    .btn-update-navy:hover {
        background: #0c0f75;
        transform: translateY(-1px);
        box-shadow: 0 6px 16px rgba(7, 9, 90, 0.28);
    }

    .btn-cancel-plain {
        color: #64748b;
        background: transparent;
        border: 1.5px solid #cbd5e1;
        font-family: 'Outfit', sans-serif;
        font-size: 0.88rem;
        font-weight: 700;
        padding: 10px 18px;
        border-radius: 9px;
        text-decoration: none;
        transition: all 0.2s ease;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .btn-cancel-plain:hover {
        background: #f1f5f9;
        color: #0f172a;
        border-color: #94a3b8;
    }
</style>

<div class="edit-page-header">
    <div>
        <a href="{{ route('admin.payments.index') }}" style="display: inline-flex; align-items: center; gap: 6px; color: #07095a; text-decoration: none; font-size: 0.84rem; font-weight: 700; margin-bottom: 6px;">
            <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i> Back to Payment Transactions
        </a>
        <h2 style="margin: 0; color: #07095a; font-family: 'Outfit', sans-serif; font-weight: 900; font-size: 1.45rem;">
            Edit Payment Record #{{ $payment->id }}
        </h2>
        <p style="margin: 4px 0 0 0; color: #64748b; font-size: 0.86rem;">
            Modify transaction allocations, settlement receipt details, and official accounting distribution.
        </p>
    </div>

    <div style="display: flex; align-items: center; gap: 10px;">
        <span style="background: #ecfdf5; color: #065f46; border: 1.5px solid #a7f3d0; font-weight: 800; font-size: 0.74rem; padding: 4px 10px; border-radius: 999px; text-transform: uppercase;">
            Status: {{ ucfirst($payment->status) }}
        </span>
        <span style="background: #07095a; color: #ffde1b; font-weight: 800; font-size: 0.74rem; padding: 4px 12px; border-radius: 999px;">
            OR #{{ $payment->or_number }}
        </span>
    </div>
</div>

@if(isset($errors) && $errors->any())
<div style="background: #fee2e2; border: 1px solid #fecaca; color: #991b1b; padding: 14px 18px; border-radius: 10px; margin-bottom: 22px; font-size: 0.86rem; font-weight: 600;">
    <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px;">
        <i data-lucide="alert-triangle" style="width: 18px; height: 18px; color: #cf0707;"></i>
        <span>Please correct the errors below before updating:</span>
    </div>
    <ul style="margin: 0; padding-left: 24px; font-weight: 500;">
        @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
</div>
@endif

{{-- 1. LEARNER IDENTITY BANNER --}}
<div class="learner-summary-banner">
    <div class="learner-profile-meta">
        <div class="learner-avatar-ring">
            @if($payment->student?->avatar_url)
                <img src="{{ $payment->student->avatar_url }}" alt="" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover;">
            @else
                {{ $payment->student?->initials ?? 'ST' }}
            @endif
        </div>
        <div class="learner-info-col">
            <h3>{{ $payment->student?->full_name ?? 'N/A' }}</h3>
            <div class="learner-chips-row">
                <span class="learner-chip gold">
                    <i data-lucide="hash" style="width: 12px; height: 12px;"></i>
                    {{ $payment->student?->student_number ?? 'No ID' }}
                </span>
                @if($payment->student?->lrn)
                    <span class="learner-chip">LRN: {{ $payment->student->lrn }}</span>
                @endif
                <span class="learner-chip">
                    {{ $payment->student?->grade_level ?? '—' }} &bull; {{ $payment->student?->section ?? 'Regular' }}
                </span>
                <span class="learner-chip" style="text-transform: capitalize;">
                    Plan: {{ $payment->student?->payment_scheme ?? 'Installment' }}
                </span>
            </div>
        </div>
    </div>

    @php
        $studentFees = $payment->student?->studentFees ?? collect();
        if ($studentFees->isEmpty() && $payment->studentFee) {
            $studentFees = collect([$payment->studentFee]);
        }
        $totalBalance = (float) $studentFees->sum('balance');
    @endphp

    <div style="text-align: right;">
        <div style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.05em; color: #94a3b8; font-weight: 800;">
            Total Outstanding Balance
        </div>
        <div style="font-size: 1.45rem; font-weight: 900; color: #ffde1b; font-family: monospace;">
            ₱{{ number_format($totalBalance, 2) }}
        </div>
        <div style="font-size: 0.72rem; color: #cbd5e1; margin-top: 2px;">
            Across {{ $studentFees->count() }} Assessed Fee Accounts
        </div>
    </div>
</div>

<form action="{{ route('admin.payments.update', $payment) }}" method="POST" id="editPaymentForm">
    @csrf
    @method('PUT')

    <div class="edit-layout-grid">
        {{-- STEP 1: FEE ACCOUNT ALLOCATIONS --}}
        <div class="form-section-block">
            <div class="form-section-title">
                <span class="step-pill-tag">STEP 1</span>
                <span>Fee Account Allocations & Ledger Breakdown</span>
            </div>
            <p style="margin: 0 0 16px 0; color: #64748b; font-size: 0.82rem; line-height: 1.5;">
                Adjust how this payment of <strong>₱{{ number_format($payment->amount, 2) }}</strong> is distributed across the pupil's fee accounts. 
                Each account's capacity is strictly capped at its remaining balance plus this payment's current allocation.
            </p>

            <div class="fee-accounts-grid">
                @foreach($studentFees as $fee)
                    @php
                        $feeName = $fee->feeStructure?->name ?? 'Fee #' . $fee->id;
                        $feeCat = 'other';
                        $lowName = strtolower($feeName);
                        if (str_contains($lowName, 'tuition')) {
                            $feeCat = 'tuition';
                        } elseif (str_contains($lowName, 'osf') || str_contains($lowName, 'other school fee')) {
                            $feeCat = 'osf';
                        }

                        // Existing allocation in this payment
                        $existingAlloc = $payment->allocations->firstWhere('student_fee_id', $fee->id);
                        $currentAllocAmt = $existingAlloc 
                            ? (float) $existingAlloc->amount 
                            : ($payment->student_fee_id === $fee->id && $payment->allocations->isEmpty() ? (float) $payment->amount : 0.0);

                        $remBalance = (float) $fee->balance;
                        $maxCap = round($remBalance + $currentAllocAmt, 2);
                        $initialVal = old("allocations.{$fee->id}", number_format($currentAllocAmt, 2, '.', ''));
                    @endphp

                    <div class="fee-account-card {{ (float)$initialVal > 0 ? 'active-allocated' : '' }}" id="card_fee_{{ $fee->id }}">
                        <div>
                            <div class="fee-card-top">
                                <div>
                                    <h4 class="fee-card-title">{{ $feeName }}</h4>
                                    <span class="fee-card-cat-badge fee-card-cat-{{ $feeCat }}">{{ strtoupper($feeCat) }}</span>
                                </div>
                                <span style="font-size: 0.7rem; font-weight: 800; padding: 2px 7px; border-radius: 4px; {{ $fee->status === 'paid' ? 'background: #dcfce7; color: #15803d;' : ($fee->status === 'partial' ? 'background: #fef9c3; color: #854d0e;' : 'background: #fee2e2; color: #b91c1c;') }}">
                                    {{ strtoupper($fee->status ?? 'UNPAID') }}
                                </span>
                            </div>

                            <div class="fee-metrics-row">
                                <div class="fee-metric-item">
                                    <span class="lbl">Total Assessed:</span>
                                    <span class="val">₱{{ number_format((float) $fee->total_amount, 2) }}</span>
                                </div>
                                <div class="fee-metric-item">
                                    <span class="lbl">Current Balance:</span>
                                    <span class="val">₱{{ number_format($remBalance, 2) }}</span>
                                </div>
                            </div>
                        </div>

                        <div>
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                                <label class="form-field-label" style="margin: 0; font-size: 0.74rem;">Allocated in this Payment (₱)</label>
                                <span style="font-size: 0.7rem; color: #64748b;">Max: <strong>₱{{ number_format($maxCap, 2) }}</strong></span>
                            </div>

                            <div style="position: relative; margin-bottom: 6px;">
                                <span style="position: absolute; left: 10px; top: 50%; transform: translateY(-50%); font-weight: 800; color: #64748b; font-size: 0.85rem;">₱</span>
                                <input type="number" 
                                       step="0.01" 
                                       min="0" 
                                       max="{{ $maxCap }}" 
                                       name="allocations[{{ $fee->id }}]" 
                                       id="alloc_{{ $fee->id }}"
                                       value="{{ $initialVal }}" 
                                       data-fee-id="{{ $fee->id }}" 
                                       data-max="{{ $maxCap }}" 
                                       data-fee-name="{{ $feeName }}"
                                       class="form-control-custom alloc-input" 
                                       style="padding-left: 24px; font-weight: 800; font-family: monospace; font-size: 0.95rem;" 
                                       oninput="handleAllocInput(this)">
                            </div>

                            <div style="display: flex; justify-content: space-between; align-items: center; gap: 6px;">
                                <div style="display: flex; gap: 4px;">
                                    <button type="button" onclick="setAllocValue({{ $fee->id }}, 0)" style="background: #f1f5f9; border: 1px solid #cbd5e1; border-radius: 4px; font-size: 0.68rem; font-weight: 700; color: #475569; padding: 2px 6px; cursor: pointer;">
                                        Clear
                                    </button>
                                    <button type="button" onclick="setAllocValue({{ $fee->id }}, {{ $maxCap }})" style="background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 4px; font-size: 0.68rem; font-weight: 700; color: #1d4ed8; padding: 2px 6px; cursor: pointer;">
                                        Full (₱{{ number_format($maxCap, 2) }})
                                    </button>
                                </div>
                                <span id="rem_lbl_{{ $fee->id }}" style="font-size: 0.7rem; font-weight: 700; color: #059669; font-family: monospace;">
                                    Rem: ₱{{ number_format(max(0, $maxCap - (float)$initialVal), 2) }}
                                </span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Allocations Live Sum Banner --}}
            <div style="background: #f8fafc; border: 1.5px dashed #cbd5e1; border-radius: 10px; padding: 12px 16px; margin-top: 18px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                <div style="display: flex; align-items: center; gap: 8px;">
                    <i data-lucide="layers" style="width: 18px; height: 18px; color: #07095a;"></i>
                    <span style="font-size: 0.84rem; font-weight: 800; color: #07095a; text-transform: uppercase; letter-spacing: 0.03em;">
                        Total Allocated Across Accounts:
                    </span>
                </div>
                <div style="display: flex; align-items: center; gap: 12px;">
                    <span id="allocations_sum_display" style="font-size: 1.15rem; font-weight: 900; color: #07095a; font-family: monospace;">
                        ₱{{ number_format($payment->amount, 2) }}
                    </span>
                    <button type="button" onclick="syncAllocSumToTotal()" style="background: #07095a; color: #ffde1b; border: none; padding: 4px 10px; border-radius: 6px; font-size: 0.72rem; font-weight: 800; cursor: pointer;">
                        Sync to Total
                    </button>
                </div>
            </div>
        </div>

        {{-- STEP 2: RECEIPT & TRANSACTION DETAILS --}}
        <div class="form-section-block">
            <div class="form-section-title">
                <span class="step-pill-tag">STEP 2</span>
                <span>Payment Receipt & Audit Details</span>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 16px;">
                <div>
                    <label class="form-field-label">Receipt # / OR Number <span class="required">*</span></label>
                    <div style="position: relative;">
                        <input type="text" 
                               name="or_number" 
                               id="input_or_number"
                               value="{{ old('or_number', $payment->or_number) }}" 
                               required 
                               class="form-control-custom" 
                               style="font-family: monospace; font-weight: 800; font-size: 0.95rem; padding-left: 34px;">
                        <span style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); font-weight: 800; color: #64748b;">#</span>
                    </div>
                    @error('or_number') <span style="color: #cf0707; font-size: 0.78rem; font-weight: 600;">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="form-field-label">Payment Date <span class="required">*</span></label>
                    <input type="date" 
                           name="payment_date" 
                           id="input_payment_date"
                           value="{{ old('payment_date', $payment->payment_date ? $payment->payment_date->format('Y-m-d') : now()->format('Y-m-d')) }}" 
                           required 
                           class="form-control-custom">
                    @error('payment_date') <span style="color: #cf0707; font-size: 0.78rem; font-weight: 600;">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="form-field-label">Total Payment Amount (₱) <span class="required">*</span></label>
                    <div style="position: relative;">
                        <span style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); font-weight: 900; color: #07095a;">₱</span>
                        <input type="number" 
                               step="0.01" 
                               min="0.01" 
                               name="amount" 
                               id="input_amount" 
                               value="{{ old('amount', number_format($payment->amount, 2, '.', '')) }}" 
                               required 
                               class="form-control-custom" 
                               style="padding-left: 28px; font-weight: 900; font-family: monospace; font-size: 1.05rem; color: #07095a;"
                               oninput="handleTotalInput(this)">
                    </div>
                    @error('amount') <span style="color: #cf0707; font-size: 0.78rem; font-weight: 600;">{{ $message }}</span> @enderror
                </div>

                <div id="group_ref_number" style="{{ in_array(old('payment_method', $payment->payment_method), ['gcash', 'bank_transfer']) ? '' : 'display: none;' }}">
                    <label class="form-field-label">Reference Number / Trace</label>
                    <input type="text" 
                           name="reference_number" 
                           id="input_reference_number"
                           value="{{ old('reference_number', $payment->reference_number) }}" 
                           placeholder="e.g. GCash Ref / Bank Trace #" 
                           class="form-control-custom">
                    @error('reference_number') <span style="color: #cf0707; font-size: 0.78rem; font-weight: 600;">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        {{-- STEP 3: PAYMENT METHOD --}}
        <div class="form-section-block">
            <div class="form-section-title">
                <span class="step-pill-tag">STEP 3</span>
                <span>Payment Method</span>
            </div>

            @php $currentMethod = old('payment_method', $payment->payment_method); @endphp
            <div class="mode-cards-grid">
                <label class="mode-radio-label {{ $currentMethod === 'cash' ? 'active' : '' }}">
                    <input type="radio" name="payment_method" value="cash" {{ $currentMethod === 'cash' ? 'checked' : '' }} onchange="handleMethodChange(this)">
                    <div>
                        <div style="font-weight: 800; font-size: 0.88rem; color: #07095a;">💵 Cash</div>
                        <div style="font-size: 0.72rem; color: #64748b;">Physical cash</div>
                    </div>
                </label>

                <label class="mode-radio-label {{ $currentMethod === 'gcash' ? 'active' : '' }}">
                    <input type="radio" name="payment_method" value="gcash" {{ $currentMethod === 'gcash' ? 'checked' : '' }} onchange="handleMethodChange(this)">
                    <div>
                        <div style="font-weight: 800; font-size: 0.88rem; color: #0284c7;">📱 GCash</div>
                        <div style="font-size: 0.72rem; color: #64748b;">Electronic wallet</div>
                    </div>
                </label>

                <label class="mode-radio-label {{ $currentMethod === 'bank_transfer' ? 'active' : '' }}">
                    <input type="radio" name="payment_method" value="bank_transfer" {{ $currentMethod === 'bank_transfer' ? 'checked' : '' }} onchange="handleMethodChange(this)">
                    <div>
                        <div style="font-weight: 800; font-size: 0.88rem; color: #07095a;">🏦 Bank Transfer</div>
                        <div style="font-size: 0.72rem; color: #64748b;">Direct deposit</div>
                    </div>
                </label>

                <label class="mode-radio-label {{ $currentMethod === 'check' ? 'active' : '' }}">
                    <input type="radio" name="payment_method" value="check" {{ $currentMethod === 'check' ? 'checked' : '' }} onchange="handleMethodChange(this)">
                    <div>
                        <div style="font-weight: 800; font-size: 0.88rem; color: #07095a;">🧾 Check</div>
                        <div style="font-size: 0.72rem; color: #64748b;">Bank check</div>
                    </div>
                </label>
            </div>
            @error('payment_method') <span style="color: #cf0707; font-size: 0.78rem; font-weight: 600; display: block; margin-top: 6px;">{{ $message }}</span> @enderror
        </div>

        {{-- STEP 4: REMARKS & SETTLEMENT DESCRIPTION --}}
        <div class="form-section-block">
            <div class="form-section-title">
                <span class="step-pill-tag">STEP 4</span>
                <span>Settlement Description & Remarks</span>
            </div>

            <textarea name="remarks" 
                      id="input_remarks" 
                      rows="3" 
                      class="form-control-custom" 
                      placeholder="e.g. Activity Fee, Aug. OSF, Sep. Tuition Fee...">{{ old('remarks', $payment->remarks) }}</textarea>
            @error('remarks') <span style="color: #cf0707; font-size: 0.78rem; font-weight: 600;">{{ $message }}</span> @enderror

            <div class="remarks-chips-wrap">
                <span style="font-size: 0.72rem; font-weight: 800; color: #64748b; margin-right: 4px; display: inline-flex; align-items: center;">Quick Add:</span>
                <button type="button" class="remark-chip-btn" onclick="appendRemark('Tuition Downpayment')">+ Tuition Downpayment</button>
                <button type="button" class="remark-chip-btn" onclick="appendRemark('Sep. Tuition Fee')">+ Sep. Tuition Fee</button>
                <button type="button" class="remark-chip-btn" onclick="appendRemark('Aug. OSF')">+ Aug. OSF</button>
                <button type="button" class="remark-chip-btn" onclick="appendRemark('Activity Fee')">+ Activity Fee</button>
                <button type="button" class="remark-chip-btn" onclick="appendRemark('Full Settlement')">+ Full Settlement</button>
            </div>
        </div>

        {{-- STICKY ACTIONS BAR --}}
        <div class="edit-actions-bar">
            <div>
                <div style="font-size: 0.74rem; font-weight: 800; color: #64748b; text-transform: uppercase;">Payment Total Comparison</div>
                <div style="display: flex; align-items: center; gap: 8px; margin-top: 2px;">
                    <span style="font-size: 0.88rem; font-weight: 700; color: #64748b; font-family: monospace;">Original: ₱{{ number_format($payment->amount, 2) }}</span>
                    <i data-lucide="arrow-right" style="width: 14px; height: 14px; color: #94a3b8;"></i>
                    <span id="summary_updated_total" style="font-size: 1.15rem; font-weight: 900; color: #07095a; font-family: monospace;">
                        ₱{{ number_format($payment->amount, 2) }}
                    </span>
                    <span id="summary_diff_badge" style="font-size: 0.72rem; font-weight: 800; padding: 2px 7px; border-radius: 999px; background: #f1f5f9; color: #475569;">
                        Unchanged
                    </span>
                </div>
            </div>

            <div style="display: flex; align-items: center; gap: 12px;">
                <a href="{{ route('admin.payments.index') }}" class="btn-cancel-plain">
                    Cancel
                </a>
                <button type="submit" class="btn-update-navy">
                    <i data-lucide="save" style="width: 17px; height: 17px;"></i>
                    Save Changes
                </button>
            </div>
        </div>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
    recalculateAllocations();
});

const originalAmount = parseFloat("{{ (float)$payment->amount }}") || 0;
const totalAmountInput = document.getElementById('input_amount');
const allocSumDisplay = document.getElementById('allocations_sum_display');
const summaryUpdatedTotal = document.getElementById('summary_updated_total');
const summaryDiffBadge = document.getElementById('summary_diff_badge');

function handleAllocInput(input) {
    const val = parseFloat(input.value) || 0;
    const max = parseFloat(input.getAttribute('data-max')) || 0;
    const feeId = input.getAttribute('data-fee-id');
    const card = document.getElementById('card_fee_' + feeId);
    const remLbl = document.getElementById('rem_lbl_' + feeId);

    if (val > max + 0.001) {
        input.style.borderColor = '#cf0707';
        if (remLbl) {
            remLbl.textContent = 'Exceeds capacity!';
            remLbl.style.color = '#cf0707';
        }
    } else {
        input.style.borderColor = '#cbd5e1';
        const rem = Math.max(0, max - val);
        if (remLbl) {
            remLbl.textContent = 'Rem: ₱' + rem.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            remLbl.style.color = '#059669';
        }
    }

    if (card) {
        if (val > 0) {
            card.classList.add('active-allocated');
        } else {
            card.classList.remove('active-allocated');
        }
    }

    recalculateAllocations(true);
}

function setAllocValue(feeId, amount) {
    const input = document.getElementById('alloc_' + feeId);
    if (input) {
        input.value = amount.toFixed(2);
        handleAllocInput(input);
    }
}

function recalculateAllocations(syncToTotalInput = false) {
    let sum = 0;
    document.querySelectorAll('.alloc-input').forEach(function(inp) {
        const val = parseFloat(inp.value) || 0;
        sum += val;
    });

    const formattedSum = '₱' + sum.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    if (allocSumDisplay) {
        allocSumDisplay.textContent = formattedSum;
    }

    if (syncToTotalInput && totalAmountInput) {
        totalAmountInput.value = sum.toFixed(2);
    }

    updateSummaryDisplay(parseFloat(totalAmountInput ? totalAmountInput.value : sum) || 0);
}

function syncAllocSumToTotal() {
    let sum = 0;
    document.querySelectorAll('.alloc-input').forEach(function(inp) {
        sum += parseFloat(inp.value) || 0;
    });
    if (totalAmountInput) {
        totalAmountInput.value = sum.toFixed(2);
        updateSummaryDisplay(sum);
    }
}

function handleTotalInput(input) {
    const val = parseFloat(input.value) || 0;
    updateSummaryDisplay(val);
}

function updateSummaryDisplay(newTotal) {
    if (summaryUpdatedTotal) {
        summaryUpdatedTotal.textContent = '₱' + newTotal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    if (summaryDiffBadge) {
        const diff = roundTo2(newTotal - originalAmount);
        if (Math.abs(diff) < 0.01) {
            summaryDiffBadge.textContent = 'Unchanged';
            summaryDiffBadge.style.background = '#f1f5f9';
            summaryDiffBadge.style.color = '#475569';
        } else if (diff > 0) {
            summaryDiffBadge.textContent = '+₱' + diff.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            summaryDiffBadge.style.background = '#ecfdf5';
            summaryDiffBadge.style.color = '#047857';
        } else {
            summaryDiffBadge.textContent = '-₱' + Math.abs(diff).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            summaryDiffBadge.style.background = '#fee2e2';
            summaryDiffBadge.style.color = '#b91c1c';
        }
    }
}

function roundTo2(num) {
    return Math.round((num + Number.EPSILON) * 100) / 100;
}

function handleMethodChange(radio) {
    document.querySelectorAll('.mode-radio-label').forEach(l => l.classList.remove('active'));
    radio.closest('.mode-radio-label').classList.add('active');

    const groupRef = document.getElementById('group_ref_number');
    if (groupRef) {
        if (radio.value === 'gcash' || radio.value === 'bank_transfer') {
            groupRef.style.display = 'block';
        } else {
            groupRef.style.display = 'none';
        }
    }
}

function appendRemark(text) {
    const textarea = document.getElementById('input_remarks');
    if (!textarea) return;
    const curr = textarea.value.trim();
    if (curr === '') {
        textarea.value = text;
    } else if (!curr.toLowerCase().includes(text.toLowerCase())) {
        textarea.value = curr + ', ' + text;
    }
    textarea.focus();
}

// Form validation before submission
document.getElementById('editPaymentForm').addEventListener('submit', function (e) {
    let allocSum = 0;
    let hasOverCap = false;
    let overCapMsg = '';

    document.querySelectorAll('.alloc-input').forEach(function(inp) {
        const val = parseFloat(inp.value) || 0;
        const max = parseFloat(inp.getAttribute('data-max')) || 0;
        const feeName = inp.getAttribute('data-fee-name') || 'Fee';
        allocSum += val;
        if (val > max + 0.001) {
            hasOverCap = true;
            overCapMsg = `Allocated amount for ${feeName} (₱${val.toLocaleString()}) exceeds the maximum allowed capacity of ₱${max.toLocaleString()}.`;
        }
    });

    if (hasOverCap) {
        e.preventDefault();
        alert(overCapMsg);
        return false;
    }

    const totalVal = parseFloat(totalAmountInput ? totalAmountInput.value : 0) || 0;
    if (totalVal <= 0) {
        e.preventDefault();
        alert('Total payment amount must be greater than zero.');
        return false;
    }

    if (allocSum > 0 && Math.abs(allocSum - totalVal) > 0.05) {
        const confirmSync = confirm(`The sum of fee allocations (₱${allocSum.toFixed(2)}) does not match the Total Payment Amount (₱${totalVal.toFixed(2)}).\n\nClick OK to automatically synchronize the Total Amount to ₱${allocSum.toFixed(2)} and proceed with saving.`);
        if (confirmSync) {
            totalAmountInput.value = allocSum.toFixed(2);
        } else {
            e.preventDefault();
            return false;
        }
    }
});
</script>
@endsection
