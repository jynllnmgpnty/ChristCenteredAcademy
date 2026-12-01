@extends('layouts.dashboard')

@section('title', 'Billing - Parent Portal')
@section('page_title', 'Billing Overview')

@section('content')
<style>
    /* =========================================================
       PARENT PORTAL — BILLING OVERVIEW MODERN CCA BRAND REDESIGN
       Palette: Navy (#07095a), Deep Blue (#143a91), Gold (#ffde1b), Red (#cf0707)
       ========================================================= */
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

    /* Header Banner Card */
    .billing-header-card {
        background: #ffffff;
        border: 1.5px solid #e2e8f0;
        border-radius: 18px;
        padding: 22px 26px;
        margin-bottom: 24px;
        box-shadow: 0 4px 20px -2px rgba(7, 9, 90, 0.04);
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 20px;
        flex-wrap: wrap;
        border-left: 5px solid #07095a;
    }
    .billing-header-title {
        margin: 0;
        font-size: 1.2rem;
        font-weight: 900;
        font-family: var(--font-heading);
        color: #07095a;
        letter-spacing: -0.01em;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .billing-header-sub {
        margin: 5px 0 0 0;
        color: #64748b;
        font-size: 0.84rem;
        line-height: 1.4;
    }
    .billing-student-pill {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 6px 14px;
        border-radius: 9999px;
        font-size: 0.82rem;
        font-weight: 800;
        text-decoration: none;
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        border: 1.5px solid transparent;
    }
    .billing-student-pill.active {
        background: #07095a;
        color: #ffffff;
        border-color: #07095a;
        box-shadow: 0 3px 10px rgba(7, 9, 90, 0.2);
    }
    .billing-student-pill.inactive {
        background: #ffffff;
        border-color: #e2e8f0;
        color: #64748b;
    }
    .billing-student-pill.inactive:hover {
        background: #f8fafc;
        color: #07095a;
        border-color: #07095a;
        transform: translateY(-1px);
    }
    .billing-student-avatar {
        width: 22px;
        height: 22px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: rgba(255, 255, 255, 0.2);
        font-size: 0.62rem;
        font-weight: 800;
        overflow: hidden;
        flex-shrink: 0;
    }
    .billing-student-avatar img {
        width: 100%;
        height: 100%;
        border-radius: 50%;
        object-fit: cover;
        display: block;
    }
    .billing-student-pill.inactive .billing-student-avatar {
        background: rgba(7, 9, 90, 0.08);
        color: #07095a;
    }

    /* Summary Metric Cards */
    .billing-metrics-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 20px;
        margin-bottom: 26px;
    }
    @media (max-width: 900px) {
        .billing-metrics-grid {
            grid-template-columns: 1fr;
            gap: 16px;
        }
    }
    .billing-metric-card {
        background: #ffffff;
        border: 1.5px solid #e2e8f0;
        border-radius: 18px;
        padding: 22px 24px;
        box-shadow: 0 4px 16px rgba(7, 9, 90, 0.04);
        position: relative;
        overflow: hidden;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .billing-metric-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 24px rgba(7, 9, 90, 0.08);
    }
    .billing-metric-card.fees {
        border-top: 4px solid #07095a;
    }
    .billing-metric-card.paid {
        border-top: 4px solid #f59e0b;
    }
    .billing-metric-card.balance {
        border-top: 4px solid #cf0707;
    }
    .metric-card-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 12px;
    }
    .metric-label {
        font-size: 0.75rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #64748b;
    }

    .metric-icon-badge {
        width: 38px;
        height: 38px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .billing-metric-card.fees .metric-icon-badge {
        background: rgba(7, 9, 90, 0.08);
        color: #07095a;
    }
    .billing-metric-card.paid .metric-icon-badge {
        background: rgba(245, 158, 11, 0.12);
        color: #b45309;
    }
    .billing-metric-card.balance .metric-icon-badge {
        background: rgba(207, 7, 7, 0.1);
        color: #cf0707;
    }

    .metric-amount {
        font-size: 1.75rem;
        font-weight: 900;
        font-family: var(--font-heading);
        line-height: 1.15;
        letter-spacing: -0.02em;
        margin-bottom: 6px;
        font-variant-numeric: tabular-nums;
    }
    .billing-metric-card.fees .metric-amount { color: #07095a; }
    .billing-metric-card.paid .metric-amount { color: #b45309; }
    .billing-metric-card.balance .metric-amount { color: #cf0707; }

    .metric-footnote {
        font-size: 0.78rem;
        color: #64748b;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 5px;
    }

    /* Sections Cards & Tables */
    .billing-section-card {
        background: #ffffff;
        border: 1.5px solid #e2e8f0;
        border-radius: 18px;
        padding: 24px 28px;
        margin-bottom: 24px;
        box-shadow: 0 4px 16px rgba(7, 9, 90, 0.04);
    }
    .section-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 18px;
        padding-bottom: 14px;
        border-bottom: 1.5px solid #f1f5f9;
        flex-wrap: wrap;
    }
    .section-card-header-left {
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .section-header-icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        background: rgba(7, 9, 90, 0.08);
        color: #07095a;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .section-title {
        margin: 0;
        font-size: 1.1rem;
        font-weight: 900;
        font-family: var(--font-heading);
        color: #07095a;
        letter-spacing: -0.01em;
    }
    .section-subtitle {
        margin: 3px 0 0 0;
        color: #64748b;
        font-size: 0.82rem;
    }

    /* Modern Clean Table */
    .billing-table-wrapper {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        border-radius: 14px;
        border: 1.5px solid #e2e8f0;
    }
    .billing-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.86rem;
        text-align: left;
    }
    .billing-table thead tr {
        background: #07095a;
        color: #ffffff;
    }
    .billing-table th {
        padding: 12px 16px;
        font-size: 0.74rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #ffffff;
        border: none;
        white-space: nowrap;
    }
    .billing-table td {
        padding: 13px 16px;
        color: #1e293b;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
        transition: background 0.15s ease;
    }
    .billing-table tbody tr:nth-child(even) td {
        background: #fafbfc;
    }
    .billing-table tbody tr:hover td {
        background: #f8faff !important;
    }
    .billing-table tbody tr:last-child td {
        border-bottom: none;
    }

    /* Numeric columns */
    .billing-table .text-right {
        text-align: right;
        font-variant-numeric: tabular-nums;
    }
    .billing-table .text-center {
        text-align: center;
    }

    /* Badges */
    .pill-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 10px;
        border-radius: 9999px;
        font-size: 0.72rem;
        font-weight: 800;
        letter-spacing: 0.02em;
        text-transform: uppercase;
    }
    .pill-badge.paid {
        background: rgba(7, 9, 90, 0.08);
        color: #07095a;
        border: 1px solid rgba(7, 9, 90, 0.2);
    }
    .pill-badge.partial {
        background: rgba(255, 222, 27, 0.25);
        color: #b45309;
        border: 1px solid #f59e0b;
    }
    .pill-badge.unpaid {
        background: rgba(207, 7, 7, 0.12);
        color: #cf0707;
        border: 1px solid rgba(207, 7, 7, 0.3);
    }

    .pill-badge.tuition {
        background: rgba(7, 9, 90, 0.08);
        color: #07095a;
        border: 1px solid rgba(7, 9, 90, 0.2);
    }
    .pill-badge.osf {
        background: rgba(255, 222, 27, 0.25);
        color: #854d0e;
        border: 1px solid rgba(202, 138, 4, 0.3);
    }
    .pill-badge.or-number {
        background: #f1f5f9;
        color: #cf0707;
        border: 1px solid #e2e8f0;
        font-family: monospace;
        font-size: 0.75rem;
        font-weight: 800;
        text-transform: none;
    }

    /* Empty state card */
    .billing-empty-box {
        text-align: center;
        padding: 36px 20px;
        color: #64748b;
    }
    .billing-empty-box i {
        color: #cf0707;
        margin-bottom: 10px;
    }
    .billing-empty-box p {
        margin: 0;
        font-size: 0.88rem;
    }
    @media (max-width: 768px) {
        .billing-table-wrapper {
            border: none;
            overflow-x: visible;
        }
    }
</style>

{{-- 1. Standardized Back Button --}}
<div style="margin-bottom: 16px;">
    <a href="{{ route('parent.dashboard') }}" class="portal-back-btn">
        <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i>
        <span>Back to Dashboard</span>
    </a>
</div>

{{-- 2. Header & Student Selector Banner --}}
<div class="billing-header-card">
    <div>
        <h3 class="billing-header-title">
            <span>Billing Overview</span>
            <span style="font-size: 0.72rem; font-weight: 800; padding: 3px 10px; background: rgba(7, 9, 90, 0.08); color: #07095a; border-radius: 9999px; text-transform: uppercase;">
                Parent Portal
            </span>
        </h3>
        <p class="billing-header-sub">Review academic assessments, recorded official receipts, and scheduled installment obligations.</p>
    </div>

    @if($student)
        @if($students->count() > 1)
            <div style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
                <span style="font-size: 0.75rem; color: #64748b; font-weight: 800; text-transform: uppercase; margin-right: 4px;">Student:</span>
                @foreach($students as $item)
                    <a href="{{ route('parent.payments.index', ['student_id' => $item->id]) }}" 
                       class="billing-student-pill {{ ($student && $student->id === $item->id) ? 'active' : 'inactive' }}">
                        <span class="billing-student-avatar">
                            @if($item->avatar_url)
                                <img src="{{ $item->avatar_url }}" alt="{{ $item->full_name }}">
                            @else
                                {{ $item->initials }}
                            @endif
                        </span>
                        <span>{{ $item->full_name }}</span>
                        <span style="font-size: 0.68rem; opacity: 0.85; padding: 1px 6px; border-radius: 4px; background: rgba(0,0,0,0.12);">
                            {{ $item->payment_scheme === 'full_payment' ? 'Full' : 'Installment' }}
                        </span>
                    </a>
                @endforeach
                <a href="{{ route('parent.children.accounting-file', $student) }}" class="btn btn-navy" style="display: inline-flex; align-items: center; gap: 6px; font-weight: 800; font-size: 0.76rem; padding: 6px 14px; border-radius: 9999px; text-decoration: none; margin-left: 4px;">
                    <i data-lucide="file-spreadsheet" style="width: 13px; height: 13px; color: #ffde1b;"></i>
                    Pupil's Accounting File
                </a>
            </div>
        @else
            <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                <div class="billing-student-pill active" style="cursor: default;">
                    <span class="billing-student-avatar">
                        @if($student->avatar_url)
                            <img src="{{ $student->avatar_url }}" alt="{{ $student->full_name }}">
                        @else
                            {{ $student->initials }}
                        @endif
                    </span>
                    <span>{{ $student->full_name }}</span>
                    <span style="opacity: 0.8; font-size: 0.74rem; font-weight: 500; margin-left: 2px;">• {{ $student->grade_level }}</span>
                </div>
                <span class="pill-badge" style="background: rgba(7, 9, 90, 0.08); color: #07095a; border: 1px solid rgba(7, 9, 90, 0.2); font-size: 0.74rem;">
                    <i data-lucide="{{ $student->payment_scheme === 'full_payment' ? 'zap' : 'calendar' }}" style="width: 12px; height: 12px;"></i> {{ $student->payment_scheme_label }}
                </span>
                <a href="{{ route('parent.children.accounting-file', $student) }}" class="btn btn-navy" style="display: inline-flex; align-items: center; gap: 6px; font-weight: 800; font-size: 0.76rem; padding: 6px 14px; border-radius: 9999px; text-decoration: none;">
                    <i data-lucide="file-spreadsheet" style="width: 13px; height: 13px; color: #ffde1b;"></i>
                    Pupil's Accounting File
                </a>
            </div>
        @endif
    @endif
</div>

@if(!$student)
    <div class="billing-section-card">
        <div class="billing-empty-box">
            <i data-lucide="user-x" style="width: 44px; height: 44px;"></i>
            <p style="font-weight: 800; color: #07095a; margin-bottom: 4px;">No Linked Students Found</p>
            <p style="font-size: 0.82rem; color: #64748b;">Please verify your registered parent directory profile or contact the school cashier.</p>
        </div>
    </div>
@else
    @php
        $totalFees = isset($ledger) && $ledger ? $ledger['total_net_assessed'] : $fees->sum('total_amount');
        $totalPaid = isset($ledger) && $ledger ? $ledger['total_posted_paid'] : $fees->sum('amount_paid');
        $totalBalance = isset($ledger) && $ledger ? $ledger['outstanding_balance'] : $fees->sum('balance');
        $percentPaid = $totalFees > 0 ? round(($totalPaid / $totalFees) * 100) : 0;
    @endphp

    {{-- 3. Summary Cards (Total Fees / Total Paid / Balance) --}}
    <div class="billing-metrics-grid">
        {{-- Card 1: Total Fees --}}
        <div class="billing-metric-card fees">
            <div class="metric-card-top">
                <span class="metric-label">Total Assessed Fees</span>
                <div class="metric-icon-badge">
                    <i data-lucide="layers" style="width: 18px; height: 18px;"></i>
                </div>
            </div>
            <div class="metric-amount">₱ {{ number_format($totalFees, 2) }}</div>
            <div class="metric-footnote">
                <i data-lucide="calendar" style="width: 13px; height: 13px; color: #07095a;"></i>
                <span>Academic Year 2026–2027 Assessment</span>
            </div>
        </div>

        {{-- Card 2: Total Paid --}}
        <div class="billing-metric-card paid">
            <div class="metric-card-top">
                <span class="metric-label">Total Amount Paid</span>
                <div class="metric-icon-badge">
                    <i data-lucide="check-circle-2" style="width: 18px; height: 18px;"></i>
                </div>
            </div>
            <div class="metric-amount">₱ {{ number_format($totalPaid, 2) }}</div>
            <div class="metric-footnote">
                <i data-lucide="trending-up" style="width: 13px; height: 13px; color: #b45309;"></i>
                <span>{{ $percentPaid }}% of total assessed fees recorded</span>
            </div>
        </div>

        {{-- Card 3: Outstanding Balance --}}
        <div class="billing-metric-card balance">
            <div class="metric-card-top">
                <span class="metric-label">Outstanding Balance</span>
                <div class="metric-icon-badge">
                    <i data-lucide="{{ $totalBalance > 0 ? 'clock' : 'shield-check' }}" style="width: 18px; height: 18px;"></i>
                </div>
            </div>
            <div class="metric-amount">₱ {{ number_format($totalBalance, 2) }}</div>
            <div class="metric-footnote">
                @if($totalBalance <= 0)
                    <span style="color: #07095a; font-weight: 800; display: inline-flex; align-items: center; gap: 4px;">
                        <i data-lucide="check-check" style="width: 14px; height: 14px; color: #ffde1b;"></i> All current fees cleared
                    </span>
                @else
                    <span style="color: #cf0707; font-weight: 800; display: inline-flex; align-items: center; gap: 4px;">
                        <i data-lucide="alert-circle" style="width: 13px; height: 13px; color: #cf0707;"></i>
                        <span>Remaining balance across scheduled tranches</span>
                    </span>
                @endif
            </div>
        </div>
    </div>

    {{-- 4. Section: Fee Breakdown --}}
    <div class="billing-section-card">
        <div class="section-card-header">
            <div class="section-card-header-left">
                <div class="section-header-icon">
                    <i data-lucide="receipt" style="width: 18px; height: 18px;"></i>
                </div>
                <div>
                    <h4 class="section-title">Fee Breakdown</h4>
                    <p class="section-subtitle">Itemized tuition and institutional fees assessed for this student</p>
                </div>
            </div>
            @if($fees->count() > 0)
                <span style="font-size: 0.74rem; font-weight: 800; color: #07095a; background: rgba(7, 9, 90, 0.06); padding: 4px 10px; border-radius: 8px; border: 1px solid rgba(7, 9, 90, 0.15);">
                    {{ $fees->count() }} {{ \Illuminate\Support\Str::plural('Item', $fees->count()) }}
                </span>
            @endif
        </div>

        @if($fees->count() > 0)
            <div class="billing-table-wrapper">
                <div class="desktop-table-view">
                    <table class="billing-table">
                        <thead>
                            <tr>
                                <th style="min-width: 180px;">Fee Category</th>
                                <th class="text-right" style="min-width: 120px;">Total Amount</th>
                                <th class="text-right" style="min-width: 120px;">Amount Paid</th>
                                <th class="text-right" style="min-width: 120px;">Remaining Balance</th>
                                <th class="text-center" style="min-width: 110px;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($fees as $fee)
                            <tr>
                                <td>
                                    <div style="font-weight: 800; color: #07095a;">{{ $fee->feeStructure->name }}</div>
                                    <div style="font-size: 0.74rem; color: #64748b; margin-top: 2px;">{{ $fee->schoolYear->name ?? 'SY 2026–2027' }}</div>
                                </td>
                                <td class="text-right" style="font-weight: 800; color: #07095a;">
                                    @if($fee->discount_amount > 0)
                                        <div>₱{{ number_format($fee->net_amount, 2) }}</div>
                                        <small style="color: #16a34a; font-size: 0.72rem; font-weight: 700; display: block;">
                                            -₱{{ number_format($fee->discount_amount, 2) }} ({{ $fee->discount_type ?: 'Discount' }})
                                        </small>
                                        <small style="color: #94a3b8; text-decoration: line-through; font-size: 0.72rem;">₱{{ number_format($fee->total_amount, 2) }}</small>
                                    @else
                                        ₱{{ number_format($fee->total_amount, 2) }}
                                    @endif
                                </td>
                                <td class="text-right" style="font-weight: 800; color: #b45309;">
                                    ₱{{ number_format($fee->amount_paid, 2) }}
                                </td>
                                <td class="text-right" style="font-weight: 900; color: {{ $fee->balance > 0 ? '#cf0707' : '#07095a' }};">
                                    ₱{{ number_format($fee->balance, 2) }}
                                </td>
                                <td class="text-center">
                                    @if(strtolower($fee->status) === 'paid')
                                        <span class="pill-badge paid">
                                            <i data-lucide="check" style="width: 12px; height: 12px;"></i> Paid
                                        </span>
                                    @elseif(strtolower($fee->status) === 'partial')
                                        <span class="pill-badge partial">
                                            <i data-lucide="clock" style="width: 12px; height: 12px;"></i> Partial
                                        </span>
                                    @else
                                        <span class="pill-badge unpaid">
                                            <i data-lucide="alert-circle" style="width: 12px; height: 12px;"></i> Unpaid
                                        </span>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mobile-cards-view">
                    @foreach($fees as $fee)
                    <div class="portal-card-record">
                        <div class="portal-card-header">
                            <div>
                                <div class="portal-card-title">{{ $fee->feeStructure->name }}</div>
                                <div class="portal-card-subtitle">{{ $fee->schoolYear->name ?? 'SY 2026–2027' }}</div>
                            </div>
                            @if(strtolower($fee->status) === 'paid')
                                <span class="pill-badge paid"><i data-lucide="check" style="width: 12px; height: 12px;"></i> Paid</span>
                            @elseif(strtolower($fee->status) === 'partial')
                                <span class="pill-badge partial"><i data-lucide="clock" style="width: 12px; height: 12px;"></i> Partial</span>
                            @else
                                <span class="pill-badge unpaid"><i data-lucide="alert-circle" style="width: 12px; height: 12px;"></i> Unpaid</span>
                            @endif
                        </div>
                        <div class="portal-card-body">
                            <div class="portal-card-field">
                                <span class="portal-card-label">Assessed Amount:</span>
                                <span class="portal-card-value font-semibold">
                                    @if($fee->discount_amount > 0)
                                        <span>₱{{ number_format($fee->net_amount, 2) }}</span>
                                        <small style="color: #16a34a; font-size: 0.72rem; font-weight: 700; display: block;">
                                            -₱{{ number_format($fee->discount_amount, 2) }} ({{ $fee->discount_type ?: 'Discount' }})
                                        </small>
                                    @else
                                        ₱{{ number_format($fee->total_amount, 2) }}
                                    @endif
                                </span>
                            </div>
                            <div class="portal-card-field">
                                <span class="portal-card-label">Amount Paid:</span>
                                <span class="portal-card-value font-semibold" style="color: #b45309;">₱{{ number_format($fee->amount_paid, 2) }}</span>
                            </div>
                            <div class="portal-card-field">
                                <span class="portal-card-label">Remaining Balance:</span>
                                <span class="portal-card-value font-bold" style="color: {{ $fee->balance > 0 ? '#cf0707' : '#07095a' }};">₱{{ number_format($fee->balance, 2) }}</span>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        @else
            <div class="billing-empty-box">
                <i data-lucide="file-question" style="width: 38px; height: 38px;"></i>
                <p>No fee breakdown assessed for this student yet.</p>
            </div>
        @endif
    </div>

    {{-- 5. Section: Recent Payments --}}
    <div class="billing-section-card">
        <div class="section-card-header">
            <div class="section-card-header-left">
                <div class="section-header-icon">
                    <i data-lucide="credit-card" style="width: 18px; height: 18px;"></i>
                </div>
                <div>
                    <h4 class="section-title">Recent Payments</h4>
                    <p class="section-subtitle">Official payment receipts and ledger postings recorded by the cashier</p>
                </div>
            </div>
            @if($payments->count() > 0)
                <span style="font-size: 0.74rem; font-weight: 800; color: #07095a; background: rgba(7, 9, 90, 0.06); padding: 4px 10px; border-radius: 8px; border: 1px solid rgba(7, 9, 90, 0.15);">
                    {{ $payments->count() }} Posted Transactions
                </span>
            @endif
        </div>

        @if($payments->count() > 0)
            <div class="billing-table-wrapper">
                <div class="desktop-table-view">
                    <table class="billing-table">
                        <thead>
                            <tr>
                                <th style="min-width: 140px;">Payment Date</th>
                                <th style="min-width: 180px;">Fee Allocation</th>
                                <th class="text-center" style="min-width: 130px;">Official Receipt #</th>
                                <th class="text-right" style="min-width: 140px;">Amount Posted</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($payments as $payment)
                            <tr>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 6px; font-weight: 600; color: #1e293b;">
                                        <i data-lucide="calendar" style="width: 14px; height: 14px; color: #64748b;"></i>
                                        <span>{{ $payment->payment_date->format('M d, Y') }}</span>
                                    </div>
                                </td>
                                <td>
                                    <div style="font-weight: 700; color: #07095a;">
                                        @php
                                            $feeName = $payment->studentFee?->feeStructure?->name;
                                            if (!$feeName && $payment->relationLoaded('allocations') && $payment->allocations->isNotEmpty()) {
                                                $feeName = $payment->allocations->map(fn($a) => $a->studentFee?->feeStructure?->name)->filter()->unique()->implode(', ');
                                            }
                                        @endphp
                                        {{ $feeName ?: 'Standard Institutional Assessment' }}
                                    </div>
                                </td>
                                <td class="text-center">
                                    @if($payment->or_number)
                                        <span class="pill-badge or-number">{{ $payment->or_number }}</span>
                                    @else
                                        <span style="color: #64748b; font-size: 0.8rem;">—</span>
                                    @endif
                                </td>
                                <td class="text-right" style="font-weight: 900; color: #07095a; font-size: 0.92rem;">
                                    ₱{{ number_format($payment->amount, 2) }}
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mobile-cards-view">
                    @foreach($payments as $payment)
                    <div class="portal-card-record">
                        <div class="portal-card-header">
                            <div>
                                @php
                                    $mobileFeeName = $payment->studentFee?->feeStructure?->name;
                                    if (!$mobileFeeName && $payment->relationLoaded('allocations') && $payment->allocations->isNotEmpty()) {
                                        $mobileFeeName = $payment->allocations->map(fn($a) => $a->studentFee?->feeStructure?->name)->filter()->unique()->implode(', ');
                                    }
                                @endphp
                                <div class="portal-card-title">{{ $mobileFeeName ?: 'Standard Assessment' }}</div>
                                <div class="portal-card-subtitle">{{ $payment->payment_date->format('M d, Y') }}</div>
                            </div>
                            @if($payment->or_number)
                                <span class="pill-badge or-number">OR #{{ $payment->or_number }}</span>
                            @endif
                        </div>
                        <div class="portal-card-body">
                            <div class="portal-card-field">
                                <span class="portal-card-label">Amount Posted:</span>
                                <span class="portal-card-value font-bold" style="color: #07095a; font-size: 1.05rem;">₱{{ number_format($payment->amount, 2) }}</span>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        @else
            <div class="billing-empty-box">
                <i data-lucide="wallet" style="width: 38px; height: 38px;"></i>
                <p>No payment transactions found for this student.</p>
            </div>
        @endif
    </div>

    {{-- 6. Section: Expected Payment Installments Ledger --}}
    @php
        if (empty($installments) || (is_object($installments) && $installments->isEmpty()) || (is_array($installments) && empty($installments))) {
            $baseCosts = \App\Services\FinanceEngine::getBaseCosts($student->grade_level);
            $scheduleItems = \App\Services\FinanceEngine::generateLedger($student->grade_level, $baseCosts['tuition'], $baseCosts['osf']);
        } else {
            $scheduleItems = collect($installments)->map(function($inst) {
                if (is_array($inst)) return $inst;
                return [
                    'type'        => str_contains(strtolower($inst->title), 'tuition') ? 'TUITION' : 'OSF',
                    'description' => $inst->title,
                    'due_date'    => $inst->due_date ? \Carbon\Carbon::parse($inst->due_date)->format('M j, Y') : 'N/A',
                    'amount'      => (float) $inst->expected_amount,
                    'paid'        => (float) $inst->amount_paid,
                    'balance'     => (float) $inst->balance,
                    'status'      => $inst->status,
                ];
            });
        }
    @endphp

    <div class="billing-section-card">
        <div class="section-card-header">
            <div class="section-card-header-left">
                <div class="section-header-icon" style="background: rgba(255, 222, 27, 0.2); color: #07095a;">
                    <i data-lucide="calendar-clock" style="width: 18px; height: 18px;"></i>
                </div>
                <div>
                    <h4 class="section-title">Expected Payment Installments Ledger (SY 2026–2027)</h4>
                    <p class="section-subtitle">
                        Calculated standard ledger tranches for <strong style="color: #07095a;">{{ $student->grade_level }}</strong> based on the institutional school fees matrix.
                    </p>
                </div>
            </div>
            <span style="font-size: 0.74rem; font-weight: 800; color: #07095a; background: rgba(255, 222, 27, 0.25); padding: 4px 10px; border-radius: 8px; border: 1px solid rgba(255, 222, 27, 0.5);">
                Schedule Reference
            </span>
        </div>

        @if($student->payment_scheme === 'full_payment')
            <div style="background: #eef2ff; border: 1.5px solid #c7d2fe; border-radius: 14px; padding: 14px 18px; margin-bottom: 18px; display: flex; align-items: center; gap: 12px; color: #3730a3; font-size: 0.85rem;">
                <i data-lucide="zap" style="width: 20px; height: 20px; color: #4f46e5; flex-shrink: 0;"></i>
                <div>
                    <strong>Full Payment Plan Enrolled:</strong> This student is registered under the Full Payment Scheme. The schedule below serves as an institutional reference; full annual settlement is consolidated without mandatory monthly term invoices.
                </div>
            </div>
        @else
            <div style="background: #f8faff; border: 1.5px solid #c7d2fe; border-radius: 14px; padding: 14px 18px; margin-bottom: 18px; display: flex; align-items: center; gap: 12px; color: #07095a; font-size: 0.85rem;">
                <i data-lucide="calendar" style="width: 20px; height: 20px; color: #cf0707; flex-shrink: 0;"></i>
                <div>
                    <strong>10-Month Installment Plan Active:</strong> Monthly tuition tranches are payable on or before the 15th of each month from June 2026 to March 2027.
                </div>
            </div>
        @endif

        <div class="billing-table-wrapper">
            <div class="desktop-table-view">
                <table class="billing-table">
                    <thead>
                        <tr>
                            <th style="width: 110px;">Type</th>
                            <th style="min-width: 200px;">Tranche Description</th>
                            <th style="min-width: 150px;">Target Due Date</th>
                            <th class="text-right" style="min-width: 140px;">Amount Expected</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($scheduleItems as $inst)
                        <tr>
                            <td>
                                @if(strtoupper($inst['type']) === 'TUITION')
                                    <span class="pill-badge tuition">Tuition</span>
                                @else
                                    <span class="pill-badge osf">OSF</span>
                                @endif
                            </td>
                            <td style="font-weight: 700; color: #07095a;">
                                {{ $inst['description'] }}
                            </td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 6px; color: #64748b; font-size: 0.82rem;">
                                    <i data-lucide="clock" style="width: 13px; height: 13px; color: #64748b;"></i>
                                    <span>{{ $inst['due_date'] }}</span>
                                </div>
                            </td>
                            <td class="text-right" style="font-weight: 900; color: #07095a; font-size: 0.9rem;">
                                ₱{{ number_format($inst['amount'], 2) }}
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mobile-cards-view">
                @foreach($scheduleItems as $inst)
                <div class="portal-card-record">
                    <div class="portal-card-header">
                        <div>
                            <div class="portal-card-title">{{ $inst['description'] }}</div>
                            <div class="portal-card-subtitle">Due: {{ $inst['due_date'] }}</div>
                        </div>
                        @if(strtoupper($inst['type']) === 'TUITION')
                            <span class="pill-badge tuition">Tuition</span>
                        @else
                            <span class="pill-badge osf">OSF</span>
                        @endif
                    </div>
                    <div class="portal-card-body">
                        <div class="portal-card-field">
                            <span class="portal-card-label">Expected Amount:</span>
                            <span class="portal-card-value font-bold" style="color: #07095a; font-size: 1.05rem;">₱{{ number_format($inst['amount'], 2) }}</span>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
@endif
@endsection
