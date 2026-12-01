@extends('layouts.dashboard')

@section('title', 'Documents - Parent Portal')
@section('page_title', 'Document Request')

@section('content')
<style>
    .portal-back-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: white;
        border: 1.5px solid #e2e8f0;
        padding: 8px 18px;
        border-radius: 9999px;
        font-size: 0.85rem;
        font-weight: 800;
        color: #07095a;
        text-decoration: none;
        box-shadow: 0 2px 8px rgba(7, 9, 90, 0.04);
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .portal-back-btn:hover {
        background: #07095a;
        color: #ffde1b;
        border-color: #07095a;
        transform: translateX(-4px);
        box-shadow: 0 4px 14px rgba(7, 9, 90, 0.15);
    }
    .child-selector-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 14px;
        border-radius: 9999px;
        text-decoration: none;
        font-size: 0.82rem;
        font-weight: 800;
        transition: all 0.2s ease;
    }
    .child-selector-pill.active {
        background: #07095a;
        color: #ffffff;
        border: 1.5px solid #07095a;
        box-shadow: 0 3px 10px rgba(7, 9, 90, 0.2);
    }
    .child-selector-pill.inactive {
        background: white;
        border: 1.5px solid #e2e8f0;
        color: #64748b;
    }
    .child-selector-pill.inactive:hover {
        background: #f8fafc;
        border-color: #07095a;
        color: #07095a;
        transform: translateY(-1px);
    }
    /* Calendar Interactive Elements */
    .cal-nav-btn {
        background: white;
        border: 1.5px solid #dce1eb;
        border-radius: 8px;
        width: 32px;
        height: 32px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        color: #07095a;
        transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        padding: 0;
    }
    .cal-nav-btn:hover:not(:disabled) {
        background: #07095a;
        color: #ffde1b;
        border-color: #07095a;
        transform: scale(1.08);
        box-shadow: 0 3px 10px rgba(7, 9, 90, 0.2);
    }
    .cal-nav-btn:disabled {
        opacity: 0.3;
        cursor: not-allowed;
        background: #f1f5f9;
        border-color: #e2e8f0;
        color: #94a3b8;
    }
    .calendar-days span.available-day {
        cursor: pointer;
        transition: all 0.18s ease;
        position: relative;
        user-select: none;
    }
    .calendar-days span.available-day:hover {
        background: #eef2ff;
        color: #07095a;
        font-weight: 700;
        transform: scale(1.12);
        box-shadow: 0 2px 8px rgba(7, 9, 90, 0.12);
    }
    .calendar-days span.selected {
        background: #07095a !important;
        color: #ffffff !important;
        box-shadow: 0 4px 14px rgba(7, 9, 90, 0.35) !important;
        transform: scale(1.08) !important;
        font-weight: 800 !important;
    }
    .calendar-days span.disabled {
        cursor: not-allowed !important;
        opacity: 0.35;
        pointer-events: none;
        color: #94a3b8;
    }
    .calendar-days span.holiday {
        background: #fef2f2 !important;
        color: #dc2626 !important;
        cursor: not-allowed !important;
        opacity: 0.8 !important;
        pointer-events: none;
        position: relative;
        text-decoration: line-through;
        font-weight: 700;
    }
    .calendar-days span.holiday::after {
        content: "";
        position: absolute;
        bottom: 2px;
        width: 4px;
        height: 4px;
        border-radius: 50%;
        background: #dc2626;
    }
    .calendar-days span.today-marker:not(.selected) {
        border: 1.5px solid #07095a;
        color: #07095a;
        font-weight: 700;
    }
    .selected-appointment-badge {
        margin-top: 14px;
        padding: 10px 14px;
        background: #f0fdf4;
        border: 1.5px solid #bbf7d0;
        border-radius: 10px;
        color: #166534;
        font-size: 0.83rem;
        display: flex;
        align-items: center;
        gap: 8px;
        font-weight: 600;
        box-shadow: 0 2px 6px rgba(22, 101, 52, 0.06);
    }
    .time-slot {
        cursor: pointer;
        transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        user-select: none;
    }
    .time-slot:hover {
        border-color: #07095a;
        background: #fafbff;
        transform: translateX(2px);
    }
    .time-slot.active {
        border-color: #07095a !important;
        background: #f0f4fc !important;
        color: #07095a !important;
        font-weight: 800 !important;
        box-shadow: 0 2px 8px rgba(7, 9, 90, 0.1);
    }
    .calendar-legend {
        margin-top: 12px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 0.72rem;
        color: #64748b;
        flex-wrap: wrap;
        gap: 6px;
        padding-top: 8px;
        border-top: 1px dashed #e2e8f0;
    }
    .legend-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        display: inline-block;
        margin-right: 4px;
    }
    .legend-dot.available { background: #07095a; }
    .legend-dot.holiday { background: #dc2626; }
    .legend-dot.sunday { background: #94a3b8; }
    .custom-dropdown-item.is-locked-doc {
        opacity: 0.70;
        background: #fef2f2 !important;
        border-color: #fecaca !important;
        cursor: not-allowed !important;
    }
    .custom-dropdown-item.is-locked-doc:hover {
        background: #fee2e2 !important;
        border-color: #fca5a5 !important;
        transform: none !important;
    }
</style>

@php
    $unsettledBalance = $unsettledBalance ?? ($student ? $student->getUnsettledFeesBalance() : 0.0);
    $hasUnsettledFees = $hasUnsettledFees ?? ($unsettledBalance > 0);

    // If student has unsettled fees, default to the first non-report-card document type
    if ($hasUnsettledFees) {
        $selectedType = $documentTypes->first(fn($t) => !$t->isReportCard()) ?: $documentTypes->first();
    } else {
        $selectedType = $documentTypes->first();
    }
    $noClassLookup = $noClassDates ?? [];

    // Helper to calculate earliest claim date skipping weekends (Sat & Sun) & school calendar holidays/no-class days
    $calcClaimDate = function($days) use ($noClassLookup) {
        $d = now();
        $added = 0;
        while ($added < $days) {
            $d->addDay();
            if ($d->isWeekday() && !isset($noClassLookup[$d->format('Y-m-d')])) {
                $added++;
            }
        }
        return $d;
    };

    $initialDays = $selectedType?->processing_days ?? 3;
    $hasAdminClaimDate = !empty($latestRequest?->admin_claim_date);
    $claimDate = $latestRequest?->admin_claim_date ?? $latestRequest?->appointment_date ?? $calcClaimDate($initialDays);
    $activeStatus = $latestRequest?->status ?? 'pending';
    $statusSteps = [
        ['key' => 'pending', 'label' => 'Pending', 'note' => 'Your request has been submitted.'],
        ['key' => 'processing', 'label' => 'Processed', 'note' => 'Your request is being processed by the school.'],
        ['key' => 'ready', 'label' => 'Ready for Pickup', 'note' => 'Your document will be ready for pickup on the estimated date.'],
    ];
    $statusIndex = ['pending' => 0, 'processing' => 1, 'ready' => 2, 'released' => 2, 'rejected' => 0][$activeStatus] ?? 0;
@endphp

<div class="doc-request-page">
    {{-- Back Button & Header --}}
    <div style="margin-bottom: var(--space-md);">
        <div style="margin-bottom: 14px;">
            <a href="{{ route('parent.dashboard') }}" class="portal-back-btn">
                <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i>
                <span>Back to Dashboard</span>
            </a>
        </div>

        <div style="background: white; border-radius: 16px; border: 1.5px solid #e2e8f0; padding: 18px 22px; box-shadow: 0 4px 16px rgba(7,9,90,0.04); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px; border-left: 5px solid #07095a;">
            <div>
                <h4 style="margin: 0 0 4px 0; font-size: 1.2rem; font-weight: 900; font-family: var(--font-heading); color: #07095a; letter-spacing: -0.01em;">
                    Document Request Service
                </h4>
                <p style="color: #64748b; margin: 0; font-size: 0.88rem;">Request official certificates, Form 137 transcripts, and academic records for your student.</p>
            </div>

            @if($student)
                @if($students->count() > 1)
                    <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                        @foreach($students as $item)
                            <a href="{{ route('parent.documents.index', ['student_id' => $item->id]) }}" 
                               class="child-selector-pill {{ ($student && $student->id === $item->id) ? 'active' : 'inactive' }}">
                                <i data-lucide="user" style="width: 13px; height: 13px;"></i>
                                <span>{{ $item->full_name }}</span>
                            </a>
                        @endforeach
                    </div>
                @else
                    <div style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 14px; background: #07095a; border-radius: 9999px; font-size: 0.82rem; font-weight: 800; color: #ffffff;">
                        <i data-lucide="user" style="width: 14px; height: 14px; color: #ffde1b;"></i>
                        <span>{{ $student->full_name }}</span>
                    </div>
                @endif
            @endif
        </div>
    </div>

    @if(!$student)
        <section class="request-history-card">
            <p style="margin:0;color:var(--gray-500);">No linked students found.</p>
        </section>
    @else
        <div class="doc-workspace">
            <section class="doc-form-card">
                @if($hasUnsettledFees)
                    <div style="background: #fffbeb; border: 1.5px solid #fde68a; border-radius: 12px; padding: 14px 18px; margin-bottom: 18px; display: flex; align-items: flex-start; gap: 14px; box-shadow: 0 2px 8px rgba(217, 119, 6, 0.08);">
                        <div style="color: #d97706; margin-top: 2px; flex-shrink: 0;">
                            <i data-lucide="alert-triangle" style="width: 22px; height: 22px;"></i>
                        </div>
                        <div style="font-size: 0.86rem; color: #92400e; line-height: 1.45;">
                            <strong style="color: #b45309; font-size: 0.90rem; display: block; margin-bottom: 2px;">Financial Hold on Report Card Requests:</strong>
                            {{ $student->first_name }} has an outstanding unsettled school fee balance of <strong>₱{{ number_format($unsettledBalance, 2) }}</strong>. Official Report Card (SF9 / Form 138) requests are temporarily locked until this balance is settled at the Cashier. Other credentials (Certificate of Good Moral, Certificate of Enrollment, Form 137) remain available for request.
                        </div>
                    </div>
                @endif

                <form method="POST" action="{{ route('parent.documents.store') }}">
                    @csrf
                    <input type="hidden" name="student_id" value="{{ $student->id }}">

                    <div class="field-group">
                        <label id="doc-type-label">Select Document Type <span>*</span></label>
                        
                        <!-- Hidden input for standard form submission -->
                        <input type="hidden" name="document_type_id" id="document_type_id" value="{{ old('document_type_id', $selectedType?->id) }}" required>
                        
                        <!-- Custom Modernized Dropdown Component -->
                        <div class="custom-dropdown-container" id="custom-doc-dropdown">
                            <button type="button" class="custom-dropdown-trigger" id="doc-dropdown-trigger" aria-haspopup="listbox" aria-expanded="false" aria-labelledby="doc-type-label">
                                <div class="trigger-left">
                                    <span class="trigger-icon">
                                        <i data-lucide="file-text"></i>
                                    </span>
                                    <div class="trigger-text">
                                        <span class="trigger-title" id="selected-doc-name">{{ $selectedType?->name ?? 'Select a Document Type' }}</span>
                                        <span class="trigger-subtitle" id="selected-doc-sub">
                                            <i data-lucide="clock" style="width: 12px; height: 12px;"></i>
                                            <span id="selected-doc-days-label">{{ $selectedType?->processing_days ?? 3 }} {{ Str::plural('Working Day', $selectedType?->processing_days ?? 3) }} Turnaround</span>
                                        </span>
                                    </div>
                                </div>
                                <span class="trigger-chevron">
                                    <i data-lucide="chevron-down"></i>
                                </span>
                            </button>

                            <!-- Modernized Floating Options Menu -->
                            <div class="custom-dropdown-menu" id="doc-dropdown-menu" role="listbox" tabindex="-1">
                                <div class="dropdown-menu-header">
                                    <span>Available School Documents</span>
                                    <span class="menu-count">{{ $documentTypes->count() }} {{ Str::plural('item', $documentTypes->count()) }}</span>
                                </div>
                                <div class="dropdown-items-list">
                                    @forelse($documentTypes as $type)
                                        @php
                                            $isLocked = ($hasUnsettledFees && $type->isReportCard());
                                            $isSelected = (old('document_type_id', $selectedType?->id) == $type->id && !$isLocked);
                                        @endphp
                                        <div class="custom-dropdown-item {{ $isSelected ? 'is-selected' : '' }} {{ $isLocked ? 'is-locked-doc' : '' }}" 
                                             role="option" 
                                             aria-selected="{{ $isSelected ? 'true' : 'false' }}"
                                             data-id="{{ $type->id }}" 
                                             data-name="{{ $type->name }}" 
                                             data-days="{{ $type->processing_days }}"
                                             data-fee="{{ (float) $type->fee_amount }}"
                                             data-desc="{{ $type->description ?: 'Official academic record issued by Registrar.' }}"
                                             data-locked="{{ $isLocked ? 'true' : 'false' }}"
                                             data-locked-reason="Cannot request {{ $type->name }}. {{ $student->first_name }} has an outstanding unsettled school fee balance of ₱{{ number_format($unsettledBalance, 2) }}. Please settle all outstanding balances at the Cashier first."
                                             tabindex="{{ $isLocked ? '-1' : '0' }}">
                                            <div class="item-icon-box" style="{{ $isLocked ? 'background: #fee2e2; color: #dc2626;' : '' }}">
                                                <i data-lucide="{{ $isLocked ? 'lock' : 'file-check-2' }}"></i>
                                            </div>
                                            <div class="item-body">
                                                <div class="item-title-row">
                                                    <strong class="item-title" style="{{ $isLocked ? 'color: #991b1b;' : '' }}">{{ $type->name }}</strong>
                                                    <div style="display: inline-flex; align-items: center; gap: 6px;">
                                                        @if($isLocked)
                                                            <span class="item-badge" style="background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; font-weight: 800;">
                                                                <i data-lucide="lock" style="width: 10px; height: 10px;"></i>
                                                                Unsettled Balance Lock
                                                            </span>
                                                        @else
                                                            <span class="item-badge" style="background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0;">
                                                                {{ (float) $type->fee_amount > 0 ? '₱' . number_format((float) $type->fee_amount, 2) : 'Free' }}
                                                            </span>
                                                            <span class="item-badge">
                                                                <i data-lucide="clock" style="width: 11px; height: 11px;"></i>
                                                                {{ $type->processing_days }} {{ Str::plural('day', $type->processing_days) }}
                                                            </span>
                                                        @endif
                                                    </div>
                                                </div>
                                                <p class="item-description" style="{{ $isLocked ? 'color: #b91c1c;' : '' }}">
                                                    @if($isLocked)
                                                        <strong>Restricted:</strong> Settle outstanding school fees (₱{{ number_format($unsettledBalance, 2) }}) at the Cashier to unlock report card requests.
                                                    @else
                                                        {{ $type->description ?: 'Official academic credential verified and certified by the Registrar Office.' }}
                                                    @endif
                                                </p>
                                            </div>
                                            <div class="item-check">
                                                <i data-lucide="{{ $isLocked ? 'lock' : 'check' }}"></i>
                                            </div>
                                        </div>
                                    @empty
                                        <div class="dropdown-empty-state">
                                            <i data-lucide="folder-x"></i>
                                            <span>No document types available at this moment</span>
                                        </div>
                                    @endforelse
                                </div>
                            </div>
                        </div>

                        <!-- Live Turnaround Info Card -->
                        <div id="doc-type-summary" class="doc-turnaround-card">
                            <div class="turnaround-icon">
                                <i data-lucide="clock"></i>
                            </div>
                            <div class="turnaround-info">
                                <span class="turnaround-label">Estimated Processing Turnaround</span>
                                <strong id="summary-days" class="turnaround-value">{{ $selectedType?->processing_days ?? 3 }} Working Days</strong>
                                <span class="turnaround-subtext">Estimated schedule excludes Sundays & official school holidays.</span>
                            </div>
                        </div>
                    </div>

                    {{-- Purpose & Quantity Row --}}
                    <div style="display: grid; grid-template-columns: 1fr auto; gap: 14px; margin-top: 14px; align-items: start;">
                        <div class="field-group" style="margin: 0;">
                            <label for="doc-purpose">Request Purpose <span>*</span></label>
                            <input type="text" name="purpose" id="doc-purpose" value="{{ old('purpose', 'Academic document request') }}" required placeholder="e.g. Enrollment, Scholarship, Transfer, Visa, Employment" style="width: 100%; padding: 10px 14px; border: 1.5px solid #cbd5e1; border-radius: 10px; font-size: 0.88rem; background: #fff;">
                        </div>

                        <div class="field-group" style="margin: 0; min-width: 130px;">
                            <label>Copies <span>*</span></label>
                            <div style="display: flex; align-items: center; gap: 6px; margin-top: 2px;">
                                <button type="button" id="btn-qty-minus" style="width: 34px; height: 38px; border-radius: 8px; border: 1.5px solid #cbd5e1; background: #f8fafc; font-weight: 800; cursor: pointer; color: #07095a; transition: all 0.2s;">-</button>
                                <input type="number" name="quantity" id="doc-quantity" value="{{ old('quantity', 1) }}" min="1" max="5" style="width: 46px; height: 38px; text-align: center; font-weight: 800; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 0.95rem; color: #07095a; background: #fff;" readonly>
                                <button type="button" id="btn-qty-plus" style="width: 34px; height: 38px; border-radius: 8px; border: 1.5px solid #cbd5e1; background: #f8fafc; font-weight: 800; cursor: pointer; color: #07095a; transition: all 0.2s;">+</button>
                            </div>
                        </div>
                    </div>

                    {{-- Dynamic Fee Summary Box --}}
                    <div class="doc-fee-summary-box" style="margin-top: 14px; background: #f8fafc; border: 1.5px solid #e2e8f0; border-radius: 12px; padding: 12px 16px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <div style="width: 34px; height: 34px; border-radius: 8px; background: #e0e7ff; color: #1e40af; display: flex; align-items: center; justify-content: center;">
                                <i data-lucide="receipt" style="width: 18px; height: 18px;"></i>
                            </div>
                            <div>
                                <span style="font-size: 0.72rem; color: #64748b; font-weight: 800; text-transform: uppercase;">Total Assessment Fee</span>
                                <div id="display-fee-subtext" style="font-size: 0.76rem; color: #475569; font-weight: 600;">
                                    {{ (float) ($selectedType?->fee_amount ?? 0) > 0 ? '₱' . number_format((float) $selectedType->fee_amount, 2) . ' × 1 copy' : 'Free of Charge (₱0.00)' }}
                                </div>
                            </div>
                        </div>
                        <div style="text-align: right;">
                            <strong id="display-total-fee" style="font-size: 1.35rem; color: #071764; font-weight: 900; letter-spacing: -0.02em;">
                                {{ (float) ($selectedType?->fee_amount ?? 0) > 0 ? '₱ ' . number_format((float) $selectedType->fee_amount, 2) : 'Free' }}
                            </strong>
                        </div>
                    </div>



                    <div class="doc-divider"></div>

                    <div class="field-group">
                        <label>Schedule Physical Claim Appointment <span>*</span></label>
                        <p>Select your preferred date and time to pick up the document.</p>
                        
                        @if($errors->has('appointment_date'))
                            <div style="background: #fef2f2; border: 1.5px solid #fecaca; color: #b91c1c; padding: 10px 14px; border-radius: 8px; font-size: 0.85rem; margin-top: 8px; display: flex; align-items: center; gap: 8px; font-weight: 600;">
                                <i data-lucide="alert-circle" style="width: 16px; height: 16px; flex-shrink: 0;"></i>
                                <span>{{ $errors->first('appointment_date') }}</span>
                            </div>
                        @endif

                        {{-- Hidden inputs submitted with the form --}}
                        <input type="hidden" name="appointment_date" id="appointment_date" value="{{ $claimDate->format('Y-m-d') }}">
                        <input type="hidden" name="appointment_time" id="appointment_time" value="9:30 AM - 10:00 AM">
                    </div>

                    <div class="schedule-grid">
                        <div class="calendar-box">
                            <div class="calendar-head">
                                <button type="button" class="cal-nav-btn" id="cal-prev-btn" aria-label="Previous Month" title="Previous Month">
                                    <i data-lucide="chevron-left"></i>
                                </button>
                                <strong id="calendar-month-year">{{ $claimDate->format('F Y') }}</strong>
                                <button type="button" class="cal-nav-btn" id="cal-next-btn" aria-label="Next Month" title="Next Month">
                                    <i data-lucide="chevron-right"></i>
                                </button>
                            </div>
                            <div class="calendar-week">
                                <span>Sun</span><span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span>
                            </div>
                            <div class="calendar-days" id="calendar-days-grid">
                                {{-- Dynamically populated by JS --}}
                            </div>
                            <div class="selected-appointment-badge" id="selected-appointment-badge">
                                <i data-lucide="calendar-check" style="width: 16px; height: 16px; flex-shrink: 0;"></i>
                                <span>Selected: <strong id="selected-appointment-text">{{ $claimDate->format('D, M d, Y') }} &bull; 9:30 AM - 10:00 AM</strong></span>
                            </div>
                            <div class="calendar-legend">
                                <span><span class="legend-dot available"></span> Available</span>
                                <span><span class="legend-dot holiday"></span> Holiday / No Class</span>
                                <span><span class="legend-dot sunday"></span> Sunday (Closed)</span>
                            </div>
                        </div>

                        <div class="time-slots">
                            <strong>Select Time Slot</strong>
                            @foreach(['8:30 AM - 9:00 AM', '9:00 AM - 9:30 AM', '9:30 AM - 10:00 AM', '10:00 AM - 10:30 AM', '10:30 AM - 11:00 AM'] as $slot)
                                <label class="time-slot {{ $loop->index === 2 ? 'active' : '' }}" data-slot="{{ $slot }}">
                                    <input type="radio" name="time_slot_radio" value="{{ $slot }}" {{ $loop->index === 2 ? 'checked' : '' }} style="accent-color: #07095a;">
                                    <span>{{ $slot }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    {{-- Predictive Turnaround & Admin Release Disclaimer Callout --}}
                    <div class="doc-estimate-disclaimer-card" style="margin-top: 14px; margin-bottom: 14px; background: #fffbeb; border: 1.5px solid #fde68a; border-left: 5px solid #f59e0b; border-radius: 12px; padding: 14px 16px;">
                        <div style="display: flex; align-items: center; gap: 8px; color: #b45309; font-weight: 800; font-size: 0.88rem; margin-bottom: 4px;">
                            <i data-lucide="sparkles" style="width: 18px; height: 18px; color: #f59e0b;"></i>
                            <span>Notice Regarding Claiming Schedule &amp; Predictive Analytics</span>
                        </div>
                        <p style="font-size: 0.83rem; color: #78350f; line-height: 1.5; margin: 0 0 8px 0;">
                            Even if you have selected a preferred physical appointment date, please note that your claiming schedule is an <strong>ESTIMATE</strong> generated by our <strong>Predictive Processing Analytics</strong> (based on document turnaround time, current processing queue volume, and calendar working days).
                        </p>
                        <div style="background: rgba(245, 158, 11, 0.12); padding: 8px 12px; border-radius: 8px; font-size: 0.8rem; color: #92400e; display: flex; align-items: center; gap: 8px;">
                            <i data-lucide="shield-check" style="width: 16px; height: 16px; color: #16a34a; flex-shrink: 0;"></i>
                            <span><strong>Admin-Confirmed Release Schedule:</strong> The official release date depends on Registrar verification, processing, and document issuance. Please ensure your request status has reached <strong>Ready for Pickup</strong> before proceeding to the Registrar Office.</span>
                        </div>
                    </div>

                    <div class="doc-info-strip">
                        <i data-lucide="info"></i>
                        Please arrive on time during office hours. Late arrivals may result in rescheduling.
                    </div>

                    <div class="doc-actions">
                        <a href="{{ route('parent.dashboard') }}" class="cancel-btn">Cancel</a>
                        <button type="submit" class="submit-btn">
                            <i data-lucide="file-plus-2"></i>
                            Submit Request
                        </button>
                    </div>
                </form>
            </section>

            <aside class="doc-side">
                <section class="doc-status-card">
                    <h2>Request Status</h2>
                    <div class="timeline">
                        @foreach($statusSteps as $index => $step)
                            <div class="timeline-step {{ $index < $statusIndex ? 'done' : '' }} {{ $index === $statusIndex ? 'current' : '' }}">
                                <span class="timeline-dot">
                                    @if($index < $statusIndex)
                                        <i data-lucide="check"></i>
                                    @endif
                                </span>
                                <div>
                                    <strong>{{ $step['label'] }}</strong>
                                    <p>{{ $step['note'] }}</p>
                                    @if($latestRequest && $index <= $statusIndex)
                                        <small>{{ ($index === 0 ? $latestRequest->created_at : ($latestRequest->processed_at ?? $latestRequest->created_at))->format('M d, Y') }} &bull; {{ ($index === 0 ? $latestRequest->created_at : ($latestRequest->processed_at ?? $latestRequest->created_at))->format('g:i A') }}</small>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>

                <section class="claim-card">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                        <h3 style="margin: 0;">Estimated Claim Date</h3>
                        @if($hasAdminClaimDate)
                            <span style="font-size:0.68rem; font-weight:800; background:#dcfce7; color:#166534; padding:2px 8px; border-radius:12px;">Admin Confirmed</span>
                        @else
                            <span style="font-size:0.68rem; font-weight:800; background:#fef3c7; color:#92400e; padding:2px 8px; border-radius:12px;">Predictive Estimate</span>
                        @endif
                    </div>
                    <div class="claim-date-row">
                        <span><i data-lucide="calendar-days"></i></span>
                        <div>
                            <strong>{{ $claimDate->format('M d, Y') }}</strong>
                            <p>{{ $claimDate->format('l') }}</p>
                        </div>
                    </div>
                    @if($hasAdminClaimDate)
                        <div style="margin-top: 8px; display: inline-flex; align-items: center; gap: 5px; background: #ecfdf5; border: 1px solid #a7f3d0; color: #047857; font-size: 0.74rem; font-weight: 800; padding: 3px 8px; border-radius: 6px;">
                            <i data-lucide="check-circle-2" style="width: 12px; height: 12px;"></i>
                            <span>Official Claim Date (Marked by Admin)</span>
                        </div>
                    @endif
                    <div class="claim-note">
                        <i data-lucide="info"></i>
                        Please wait for the "Ready for Pickup" status before claiming your document.
                    </div>
                </section>
            </aside>
        </div>

        <section class="request-history-card">
            <div class="history-head">
                <h2>Request History</h2>
            </div>
            @if($requests->count() > 0)
                <div class="dashboard-table-wrap">
                    <div class="desktop-table-view">
                        <table>
                            <thead>
                                <tr>
                                    <th>Date Requested</th>
                                    <th>Document Type</th>
                                    <th>Purpose / Appointment</th>
                                    <th>Assessed Fee &amp; Status</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($requests as $request)
                                @php
                                    $channel = $request->payment_method ? ($paymentChannels[$request->payment_method] ?? null) : null;
                                @endphp
                                <tr>
                                    <td>
                                        <div style="font-weight: 800; color: #07095a;">{{ $request->created_at->format('M d, Y') }}</div>
                                        @if($request->tracking_number)
                                            <span style="font-family: monospace; font-size: 0.72rem; background: #f1f5f9; color: #07095a; padding: 2px 6px; border-radius: 4px; font-weight: 700; display: inline-block; margin-top: 3px; border: 1px solid #cbd5e1;">
                                                {{ $request->tracking_number }}
                                            </span>
                                        @endif
                                    </td>
                                    <td>
                                        <div style="font-weight: 800; color: #07095a;">{{ $request->documentType->name ?? 'Standard Document' }} @if($request->quantity > 1)<span class="muted-text">(x{{ $request->quantity }})</span>@endif</div>
                                        @if($request->predicted_processing_days)
                                            <div style="font-size: 0.74rem; color: #64748b; margin-top: 2px;">
                                                Estimated turnaround: {{ number_format($request->predicted_processing_days, 1) }} working days
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        <div>{{ $request->purpose }}</div>
                                        @if($request->admin_claim_date)
                                            <div style="font-size: 0.76rem; color: #047857; margin-top: 4px; display: inline-flex; align-items: center; gap: 5px; background: #ecfdf5; padding: 2px 8px; border-radius: 4px; font-weight: 800; border: 1px solid #a7f3d0;">
                                                <i data-lucide="calendar-check" style="width: 11px; height: 11px;"></i>
                                                <span>Official Claim: {{ $request->admin_claim_date->format('M d, Y') }}</span>
                                            </div>
                                        @elseif($request->predicted_claim_date)
                                            <div style="font-size: 0.76rem; color: #0284c7; margin-top: 4px; display: inline-flex; align-items: center; gap: 5px; background: #f0f9ff; padding: 2px 8px; border-radius: 4px; font-weight: 800; border: 1px solid #bae6fd;">
                                                <i data-lucide="clock" style="width: 11px; height: 11px;"></i>
                                                <span>Estimated Ready: {{ $request->predicted_claim_date->format('M d, Y') }}</span>
                                            </div>
                                        @elseif($request->appointment_date)
                                            <div style="font-size: 0.76rem; color: #07095a; margin-top: 4px; display: inline-flex; align-items: center; gap: 5px; background: #eef2ff; padding: 2px 8px; border-radius: 4px; font-weight: 700; border: 1px solid #dce4f8;">
                                                <i data-lucide="calendar" style="width: 11px; height: 11px;"></i>
                                                <span>Claim Requested: {{ $request->appointment_date->format('M d, Y') }} {{ $request->appointment_time ? '('.$request->appointment_time.')' : '' }}</span>
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        <div style="font-weight: 800; color: #07095a; font-size: 0.92rem; margin-bottom: 4px;">
                                            {{ (float) $request->fee_amount > 0 ? '₱ ' . number_format($request->fee_amount, 2) : 'Free of Charge' }}
                                        </div>
                                        <div>
                                            @if($request->is_paid)
                                                <span style="display: inline-flex; align-items: center; gap: 4px; background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; font-size: 0.72rem; font-weight: 800; padding: 2px 8px; border-radius: 999px;">
                                                    <i data-lucide="check" style="width: 11px; height: 11px;"></i>
                                                    PAID {{ $request->payment?->or_number ? '• OR #' . $request->payment->or_number : '' }}
                                                </span>
                                            @elseif((float) $request->fee_amount <= 0)
                                                <span style="display: inline-flex; align-items: center; gap: 4px; background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; font-size: 0.72rem; font-weight: 800; padding: 2px 8px; border-radius: 999px;">
                                                    No Fee Required
                                                </span>
                                            @else
                                                <span style="display: inline-flex; align-items: center; gap: 4px; background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; font-size: 0.72rem; font-weight: 800; padding: 2px 8px; border-radius: 999px;">
                                                    <i data-lucide="alert-circle" style="width: 11px; height: 11px;"></i>
                                                    UNPAID
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                    <td><span class="status-pill status-{{ $request->status }}">{{ ucfirst($request->status) }}</span></td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="mobile-cards-view">
                        @foreach($requests as $request)
                        <div class="portal-card-record">
                            <div class="portal-card-header">
                                <div>
                                    <div class="portal-card-title">{{ $request->documentType->name ?? 'Standard Document' }}</div>
                                    <div class="portal-card-subtitle">Requested: {{ $request->created_at->format('M d, Y') }}</div>
                                </div>
                                <span class="status-pill status-{{ $request->status }}">{{ ucfirst($request->status) }}</span>
                            </div>
                            <div class="portal-card-body">
                                @if($request->quantity > 1)
                                <div class="portal-card-field">
                                    <span class="portal-card-label">Quantity:</span>
                                    <span class="portal-card-value font-semibold">{{ $request->quantity }} copies</span>
                                </div>
                                @endif
                                <div class="portal-card-field">
                                    <span class="portal-card-label">Purpose:</span>
                                    <span class="portal-card-value" style="word-break: break-word;">{{ $request->purpose ?: '—' }}</span>
                                </div>
                                @if($request->admin_claim_date)
                                <div class="portal-card-field" style="flex-direction: column; align-items: flex-start; gap: 4px;">
                                    <span class="portal-card-label">Official Claim Date:</span>
                                    <div style="font-size: 0.8rem; color: #047857; display: inline-flex; align-items: center; gap: 5px; background: #ecfdf5; padding: 3px 8px; border-radius: 4px; font-weight: 800; border: 1px solid #a7f3d0;">
                                        <i data-lucide="calendar-check" style="width: 13px; height: 13px;"></i>
                                        <span>{{ $request->admin_claim_date->format('M d, Y') }} (Set by Admin)</span>
                                    </div>
                                </div>
                                @elseif($request->appointment_date)
                                <div class="portal-card-field" style="flex-direction: column; align-items: flex-start; gap: 4px;">
                                    <span class="portal-card-label">Appointment Date:</span>
                                    <div style="font-size: 0.8rem; color: #07095a; display: inline-flex; align-items: center; gap: 5px; background: #eef2ff; padding: 3px 8px; border-radius: 4px; font-weight: 700; border: 1px solid #dce4f8;">
                                        <i data-lucide="calendar" style="width: 13px; height: 13px;"></i>
                                        <span>{{ $request->appointment_date->format('M d, Y') }} {{ $request->appointment_time ? '('.$request->appointment_time.')' : '' }}</span>
                                    </div>
                                </div>
                                @endif

                                <div class="portal-card-field" style="flex-direction: column; align-items: flex-start; gap: 6px; padding-top: 6px; border-top: 1px dashed #e2e8f0;">
                                    <div style="display: flex; align-items: center; gap: 8px; width: 100%; justify-content: space-between;">
                                        <span class="portal-card-label">Fee: <strong style="color: #07095a;">{{ (float) $request->fee_amount > 0 ? '₱ ' . number_format($request->fee_amount, 2) : 'Free' }}</strong></span>
                                        <span style="font-size: 0.74rem; font-weight: 800; color: {{ $request->is_paid ? '#059669' : '#b91c1c' }};">
                                            {{ $request->is_paid ? 'PAID' . ($request->payment?->or_number ? ' (OR #' . $request->payment->or_number . ')' : '') : ((float) $request->fee_amount <= 0 ? 'NO FEE' : 'UNPAID') }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
                <div style="margin-top:12px;">{{ $requests->links() }}</div>
            @else
                <div class="empty-docs">
                    <i data-lucide="file-text"></i>
                    <p>No document requests found.</p>
                </div>
            @endif
        </section>
    @endif
</div>

<script @nonce>
    document.addEventListener('DOMContentLoaded', function () {
        // Document Dropdown Elements
        const dropdownContainer = document.getElementById('custom-doc-dropdown');
        const dropdownTrigger = document.getElementById('doc-dropdown-trigger');
        const dropdownMenu = document.getElementById('doc-dropdown-menu');
        const hiddenInput = document.getElementById('document_type_id');
        const selectedTitle = document.getElementById('selected-doc-name');
        const selectedDaysLabel = document.getElementById('selected-doc-days-label');
        const summaryDays = document.getElementById('summary-days');
        const hasActiveRequest = {{ $latestRequest ? 'true' : 'false' }};
        const estClaimDateStr = document.querySelector('.claim-card strong');
        const estClaimDayStr = document.querySelector('.claim-card p');
        const items = document.querySelectorAll('.custom-dropdown-item');

        // Appointment Picker Elements
        const appointmentDateInput = document.getElementById('appointment_date');
        const appointmentTimeInput = document.getElementById('appointment_time');
        const calendarMonthYear = document.getElementById('calendar-month-year');
        const calendarDaysGrid = document.getElementById('calendar-days-grid');
        const calPrevBtn = document.getElementById('cal-prev-btn');
        const calNextBtn = document.getElementById('cal-next-btn');
        const appointmentBadgeText = document.getElementById('selected-appointment-text');
        const timeSlotLabels = document.querySelectorAll('.time-slot');

        const monthNames = [
            'January', 'February', 'March', 'April', 'May', 'June',
            'July', 'August', 'September', 'October', 'November', 'December'
        ];
        const dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

        const today = new Date();
        today.setHours(0, 0, 0, 0);

        // School Calendar Holidays & No-Class Days
        const noClassDates = @json($noClassDates ?? []);

        // Determine initial turnaround days
        let activeTurnaroundDays = 3;
        const initialSelected = document.querySelector('.custom-dropdown-item.is-selected');
        if (initialSelected) {
            activeTurnaroundDays = parseInt(initialSelected.getAttribute('data-days')) || 3;
        }

        // Calculate earliest available claim date (excluding Weekends: Sat & Sun, and School Calendar Holidays)
        function calculateEarliestDate(days) {
            const d = new Date(today);
            let count = 0;
            while (count < days) {
                d.setDate(d.getDate() + 1);
                const ymd = formatYMD(d);
                const dayOfWeek = d.getDay(); // 0 = Sunday, 6 = Saturday
                // Working days are Monday (1) through Friday (5) only (school office closed on weekends & declared holidays)
                if (dayOfWeek !== 0 && dayOfWeek !== 6 && !noClassDates[ymd]) {
                    count++;
                }
            }
            return d;
        }

        let earliestDate = calculateEarliestDate(activeTurnaroundDays);
        let selectedDate = new Date(earliestDate);
        let currentViewYear = selectedDate.getFullYear();
        let currentViewMonth = selectedDate.getMonth();
        let selectedTimeSlot = '9:30 AM - 10:00 AM';

        // Check matching day
        function isSameDay(d1, d2) {
            return d1 && d2 &&
                   d1.getFullYear() === d2.getFullYear() &&
                   d1.getMonth() === d2.getMonth() &&
                   d1.getDate() === d2.getDate();
        }

        // Format to YYYY-MM-DD
        function formatYMD(d) {
            const year = d.getFullYear();
            const month = String(d.getMonth() + 1).padStart(2, '0');
            const day = String(d.getDate()).padStart(2, '0');
            return `${year}-${month}-${day}`;
        }

        // Update appointment summary badge & hidden inputs
        function updateAppointmentBadge() {
            const dateOptions = { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' };
            const formattedDate = selectedDate.toLocaleDateString('en-US', dateOptions);

            if (appointmentBadgeText) {
                appointmentBadgeText.innerHTML = `${formattedDate} &bull; ${selectedTimeSlot}`;
            }
            if (appointmentDateInput) {
                appointmentDateInput.value = formatYMD(selectedDate);
            }
            if (appointmentTimeInput) {
                appointmentTimeInput.value = selectedTimeSlot;
            }

            // Only sync sidebar claim card with the appointment picker if there is no active request already being tracked
            if (!hasActiveRequest) {
                const sideDateOptions = { month: 'short', day: '2-digit', year: 'numeric' };
                if (estClaimDateStr) {
                    estClaimDateStr.textContent = selectedDate.toLocaleDateString('en-US', sideDateOptions);
                }
                if (estClaimDayStr) {
                    estClaimDayStr.textContent = dayNames[selectedDate.getDay()] + ' • ' + selectedTimeSlot;
                }
            }
        }

        // Render calendar days dynamically
        function renderCalendar(year, month) {
            if (!calendarDaysGrid) return;

            if (calendarMonthYear) {
                calendarMonthYear.textContent = `${monthNames[month]} ${year}`;
            }

            // Disable prev button if viewing the current month
            if (calPrevBtn) {
                const isCurrentOrPastMonth = (year < today.getFullYear()) || (year === today.getFullYear() && month <= today.getMonth());
                calPrevBtn.disabled = isCurrentOrPastMonth;
            }

            calendarDaysGrid.innerHTML = '';

            const firstDayIndex = new Date(year, month, 1).getDay(); // 0 = Sun
            const daysInMonth = new Date(year, month + 1, 0).getDate();
            const daysInPrevMonth = new Date(year, month, 0).getDate();

            // Previous month trailing days
            for (let i = firstDayIndex - 1; i >= 0; i--) {
                const span = document.createElement('span');
                span.className = 'muted prev-month disabled';
                span.textContent = daysInPrevMonth - i;
                calendarDaysGrid.appendChild(span);
            }

            // Current month days
            for (let d = 1; d <= daysInMonth; d++) {
                const cellDate = new Date(year, month, d);
                cellDate.setHours(0, 0, 0, 0);

                const span = document.createElement('span');
                span.textContent = d;
                const cellYmd = formatYMD(cellDate);
                span.dataset.date = cellYmd;

                const isSunday = cellDate.getDay() === 0;
                const isSaturday = cellDate.getDay() === 6;
                const isWeekend = isSunday || isSaturday;
                const isPast = cellDate < today;
                const isBeforeEarliest = cellDate < earliestDate;
                const holidayEventTitle = noClassDates[cellYmd];
                const isHolidayOrNoClass = !!holidayEventTitle;

                if (isWeekend) {
                    span.className = 'muted disabled weekend';
                    span.title = 'School office is closed on weekends (Saturdays & Sundays)';
                } else if (isHolidayOrNoClass) {
                    span.className = 'muted disabled holiday';
                    span.title = `School Calendar: ${holidayEventTitle} (Holiday / No Classes - Office Closed)`;
                } else if (isPast) {
                    span.className = 'muted disabled past';
                    span.title = 'Past dates cannot be selected';
                } else if (isBeforeEarliest) {
                    span.className = 'muted disabled processing-day';
                    span.title = `This document requires ${activeTurnaroundDays} working day(s). Earlier dates cannot be selected (earliest available: ${earliestDate.toLocaleDateString('en-US')})`;
                } else {
                    span.className = 'available-day';
                    span.title = 'Click to select this appointment date';

                    if (isSameDay(cellDate, selectedDate)) {
                        span.classList.add('selected');
                    }

                    span.addEventListener('click', function () {
                        selectedDate = new Date(cellDate);
                        updateAppointmentBadge();
                        renderCalendar(currentViewYear, currentViewMonth);
                    });
                }

                if (isSameDay(cellDate, today)) {
                    span.classList.add('today-marker');
                }

                calendarDaysGrid.appendChild(span);
            }

            // Next month days to complete 7-day row
            const totalCellsSoFar = firstDayIndex + daysInMonth;
            const remainingCells = (7 - (totalCellsSoFar % 7)) % 7;
            for (let d = 1; d <= remainingCells; d++) {
                const span = document.createElement('span');
                span.className = 'muted next-month disabled';
                span.textContent = d;
                calendarDaysGrid.appendChild(span);
            }
        }

        // Previous and Next month buttons
        if (calPrevBtn) {
            calPrevBtn.addEventListener('click', function () {
                currentViewMonth--;
                if (currentViewMonth < 0) {
                    currentViewMonth = 11;
                    currentViewYear--;
                }
                renderCalendar(currentViewYear, currentViewMonth);
                if (window.lucide && typeof window.lucide.createIcons === 'function') {
                    window.lucide.createIcons();
                }
            });
        }

        if (calNextBtn) {
            calNextBtn.addEventListener('click', function () {
                currentViewMonth++;
                if (currentViewMonth > 11) {
                    currentViewMonth = 0;
                    currentViewYear++;
                }
                renderCalendar(currentViewYear, currentViewMonth);
                if (window.lucide && typeof window.lucide.createIcons === 'function') {
                    window.lucide.createIcons();
                }
            });
        }

        // Time slot selection handlers
        timeSlotLabels.forEach(label => {
            const radio = label.querySelector('input[type="radio"]');
            if (radio && radio.checked) {
                selectedTimeSlot = radio.value || label.getAttribute('data-slot') || '9:30 AM - 10:00 AM';
            }

            label.addEventListener('click', function () {
                timeSlotLabels.forEach(l => {
                    l.classList.remove('active');
                    const r = l.querySelector('input[type="radio"]');
                    if (r) r.checked = false;
                });
                label.classList.add('active');
                if (radio) {
                    radio.checked = true;
                    selectedTimeSlot = radio.value || label.getAttribute('data-slot');
                }
                updateAppointmentBadge();
            });
        });

        // Dropdown toggle & option logic
        function toggleDropdown(open) {
            if (!dropdownContainer || !dropdownTrigger) return;
            const isOpen = open !== undefined ? open : !dropdownContainer.classList.contains('is-open');
            if (isOpen) {
                dropdownContainer.classList.add('is-open');
                dropdownTrigger.setAttribute('aria-expanded', 'true');
                const activeItem = dropdownMenu ? (dropdownMenu.querySelector('.custom-dropdown-item.is-selected') || dropdownMenu.querySelector('.custom-dropdown-item')) : null;
                if (activeItem) {
                    setTimeout(() => activeItem.focus(), 50);
                }
            } else {
                dropdownContainer.classList.remove('is-open');
                dropdownTrigger.setAttribute('aria-expanded', 'false');
            }
        }

        function updateTurnaround(days) {
            activeTurnaroundDays = days;
            if (summaryDays) {
                summaryDays.textContent = days + (days === 1 ? ' Working Day' : ' Working Days');
            }

            earliestDate = calculateEarliestDate(activeTurnaroundDays);

            // If selectedDate is now earlier than the new turnaround requirement, advance it
            if (selectedDate < earliestDate) {
                selectedDate = new Date(earliestDate);
                currentViewYear = selectedDate.getFullYear();
                currentViewMonth = selectedDate.getMonth();
            }

            updateAppointmentBadge();
            renderCalendar(currentViewYear, currentViewMonth);
            if (window.lucide && typeof window.lucide.createIcons === 'function') {
                window.lucide.createIcons();
            }
        }

        function selectOption(item) {
            if (!item) return;

            if (item.getAttribute('data-locked') === 'true') {
                const reason = item.getAttribute('data-locked-reason') || 'This document cannot be requested due to an unsettled balance.';
                alert(reason);
                return;
            }

            const docId = item.getAttribute('data-id');
            const docName = item.getAttribute('data-name');
            const days = parseInt(item.getAttribute('data-days')) || 3;

            // Update hidden input
            if (hiddenInput) {
                hiddenInput.value = docId;
                hiddenInput.dispatchEvent(new Event('change', { bubbles: true }));
            }

            // Update trigger display
            if (selectedTitle) selectedTitle.textContent = docName;
            if (selectedDaysLabel) {
                selectedDaysLabel.textContent = days + (days === 1 ? ' Working Day' : ' Working Days') + ' Turnaround';
            }

            // Update active class
            items.forEach(el => {
                el.classList.remove('is-selected');
                el.setAttribute('aria-selected', 'false');
            });
            item.classList.add('is-selected');
            item.setAttribute('aria-selected', 'true');

            // Update live unit fee & total
            currentUnitFee = parseFloat(item.getAttribute('data-fee')) || 0;
            if (typeof updateLiveFee === 'function') {
                updateLiveFee();
            }

            updateTurnaround(days);
            toggleDropdown(false);
            dropdownTrigger.focus();
        }

        if (dropdownTrigger) {
            dropdownTrigger.addEventListener('click', function (e) {
                e.stopPropagation();
                toggleDropdown();
            });

            dropdownTrigger.addEventListener('keydown', function (e) {
                if (e.key === 'ArrowDown' || e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    toggleDropdown(true);
                }
            });
        }

        items.forEach((item, index) => {
            item.addEventListener('click', function (e) {
                e.stopPropagation();
                selectOption(this);
            });

            item.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    selectOption(this);
                } else if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    const nextItem = items[index + 1] || items[0];
                    if (nextItem) nextItem.focus();
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    const prevItem = items[index - 1] || items[items.length - 1];
                    if (prevItem) prevItem.focus();
                } else if (e.key === 'Escape') {
                    e.preventDefault();
                    toggleDropdown(false);
                    dropdownTrigger.focus();
                }
            });
        });

        // Close on click outside
        document.addEventListener('click', function (e) {
            if (dropdownContainer && !dropdownContainer.contains(e.target)) {
                toggleDropdown(false);
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && dropdownContainer && dropdownContainer.classList.contains('is-open')) {
                toggleDropdown(false);
                dropdownTrigger.focus();
            }
        });

        // Dynamic Live Fee Calculation
        let currentUnitFee = parseFloat(dropdownMenu?.querySelector('.custom-dropdown-item.is-selected')?.getAttribute('data-fee') || '{{ (float) ($selectedType?->fee_amount ?? 0) }}') || 0;
        let currentQuantity = parseInt(document.getElementById('doc-quantity')?.value) || 1;

        function updateLiveFee() {
            const total = currentUnitFee * currentQuantity;
            const feeDisplay = document.getElementById('display-total-fee');
            const cashBannerAmount = document.getElementById('cash-banner-amount');
            const feeSubtext = document.getElementById('display-fee-subtext');
            const formatted = '₱ ' + total.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            
            if (feeDisplay) {
                feeDisplay.textContent = total > 0 ? formatted : 'Free';
            }
            if (cashBannerAmount) {
                cashBannerAmount.textContent = total > 0 ? formatted : 'Free (₱0.00)';
            }
            if (feeSubtext) {
                feeSubtext.textContent = currentUnitFee > 0 
                    ? '(₱' + currentUnitFee.toLocaleString('en-US', { minimumFractionDigits: 2 }) + ' × ' + currentQuantity + (currentQuantity === 1 ? ' copy' : ' copies') + ')'
                    : 'Free of Charge (₱0.00)';
            }
        }

        // Quantity controls
        const btnQtyMinus = document.getElementById('btn-qty-minus');
        const btnQtyPlus = document.getElementById('btn-qty-plus');
        const inputQty = document.getElementById('doc-quantity');

        if (btnQtyMinus && inputQty) {
            btnQtyMinus.addEventListener('click', function(e) {
                e.preventDefault();
                let val = parseInt(inputQty.value) || 1;
                if (val > 1) {
                    val--;
                    inputQty.value = val;
                    currentQuantity = val;
                    updateLiveFee();
                }
            });
        }
        if (btnQtyPlus && inputQty) {
            btnQtyPlus.addEventListener('click', function(e) {
                e.preventDefault();
                let val = parseInt(inputQty.value) || 1;
                if (val < 5) {
                    val++;
                    inputQty.value = val;
                    currentQuantity = val;
                    updateLiveFee();
                }
            });
        }

        // Initialize appointment picker and calendar on page load
        updateLiveFee();
        updateAppointmentBadge();
        renderCalendar(currentViewYear, currentViewMonth);

        // Refresh icons if lucide is available
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }
    });
</script>

@include('student.documents._request_styles')
@endsection
