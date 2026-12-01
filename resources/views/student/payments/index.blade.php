@extends('layouts.dashboard')

@section('title', 'My Financial Record - SIS')
@section('page_title', 'Financial Record')

@section('content')
<div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 18px;">
    <a href="{{ route('student.dashboard') }}" class="portal-back-btn">
        <i data-lucide="arrow-left"></i>
        <span>Back to Dashboard</span>
    </a>

    @if($student->payment_scheme === 'full_payment')
        <div style="background: #eef2ff; color: #3730a3; border: 1.5px solid #c7d2fe; padding: 7px 16px; border-radius: 9999px; font-size: 0.78rem; font-weight: 800; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 2px 6px rgba(7,9,90,0.04);">
            <i data-lucide="zap" style="width: 14px; height: 14px; color: #4f46e5;"></i>
            Payment Plan: Full Payment (One-Time Annual)
        </div>
    @else
        <div style="background: #f0fdf4; color: #166534; border: 1.5px solid #bbf7d0; padding: 7px 16px; border-radius: 9999px; font-size: 0.78rem; font-weight: 800; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 2px 6px rgba(7,9,90,0.04);">
            <i data-lucide="calendar" style="width: 14px; height: 14px; color: #16a34a;"></i>
            Payment Plan: Installment Plan (10 Monthly Terms)
        </div>
    @endif
</div>

@php
    $totalFees = isset($ledger) && $ledger ? $ledger['total_net_assessed'] : $fees->sum('total_amount');
    $totalPaid = isset($ledger) && $ledger ? $ledger['total_posted_paid'] : $fees->sum('amount_paid');
    $totalBalance = isset($ledger) && $ledger ? $ledger['outstanding_balance'] : $fees->sum('balance');
@endphp

{{-- Summary Stats with Official CCA Website Colors --}}
<div class="grid-responsive-3" style="margin-bottom: 22px; gap: 16px;">
    <div style="background: white; border-radius: 16px; border: 1.5px solid #e2e8f0; border-top: 4px solid #07095a; padding: 18px 20px; text-align: center; box-shadow: 0 4px 14px rgba(7,9,90,0.04);">
        <div style="color: #64748b; font-size: 0.75rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em;">Total Assessed Fees</div>
        <div style="font-size: 1.45rem; font-weight: 900; color: #07095a; font-family: var(--font-heading); margin-top: 4px;">₱ {{ number_format($totalFees, 2) }}</div>
    </div>
    <div style="background: white; border-radius: 16px; border: 1.5px solid #e2e8f0; border-top: 4px solid #f59e0b; padding: 18px 20px; text-align: center; box-shadow: 0 4px 14px rgba(7,9,90,0.04);">
        <div style="color: #64748b; font-size: 0.75rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em;">Total Amount Paid</div>
        <div style="font-size: 1.45rem; font-weight: 900; color: #b45309; font-family: var(--font-heading); margin-top: 4px;">₱ {{ number_format($totalPaid, 2) }}</div>
    </div>
    <div style="background: white; border-radius: 16px; border: 1.5px solid #e2e8f0; border-top: 4px solid #cf0707; padding: 18px 20px; text-align: center; box-shadow: 0 4px 14px rgba(7,9,90,0.04);">
        <div style="color: #64748b; font-size: 0.75rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em;">Remaining Balance</div>
        <div style="font-size: 1.45rem; font-weight: 900; color: #cf0707; font-family: var(--font-heading); margin-top: 4px;">₱ {{ number_format($totalBalance, 2) }}</div>
    </div>
</div>

{{-- Tables --}}
<div style="display: flex; flex-direction: column; gap: 20px;">
    {{-- Fee Breakdown --}}
    <div style="background: white; border-radius: 16px; border: 1.5px solid #e2e8f0; padding: 22px; box-shadow: 0 4px 16px rgba(7,9,90,0.04);">
        <h4 style="margin: 0 0 16px 0; font-size: 1.05rem; font-weight: 900; font-family: var(--font-heading); color: #07095a; padding-bottom: 12px; border-bottom: 2px solid #f1f5f9; display: flex; align-items: center; gap: 8px;">
            <i data-lucide="file-spreadsheet" style="width: 18px; height: 18px; color: #07095a;"></i>
            Fee Assessment Breakdown
        </h4>
        @if($fees->count() > 0)
            <div class="dashboard-table-wrap">
                <div class="desktop-table-view">
                    <table style="width: 100%; text-align: left; border-collapse: collapse; font-size: 0.88rem;">
                        <thead>
                            <tr style="background: #07095a; color: white;">
                                <th style="padding: 10px 14px; font-weight: 800; text-transform: uppercase; font-size: 0.75rem;">Fee Structure</th>
                                <th style="padding: 10px 14px; text-align: right; font-weight: 800; text-transform: uppercase; font-size: 0.75rem;">Total</th>
                                <th style="padding: 10px 14px; text-align: right; font-weight: 800; text-transform: uppercase; font-size: 0.75rem;">Paid</th>
                                <th style="padding: 10px 14px; text-align: right; font-weight: 800; text-transform: uppercase; font-size: 0.75rem;">Balance</th>
                                <th style="padding: 10px 14px; text-align: center; font-weight: 800; text-transform: uppercase; font-size: 0.75rem;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($fees as $fee)
                            <tr style="border-bottom: 1px solid #f1f5f9;">
                                <td style="padding: 12px 14px; font-weight: 700; color: #07095a;">
                                    {{ $fee->feeStructure->name }}
                                    <div style="font-size: 0.75rem; color: #64748b; font-weight: 500;">{{ $fee->schoolYear->name }}</div>
                                </td>
                                <td style="padding: 12px 14px; font-weight: 700; text-align: right; color: #07095a;">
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
                                <td style="padding: 12px 14px; font-weight: 800; color: #b45309; text-align: right;">₱{{ number_format($fee->amount_paid, 2) }}</td>
                                <td style="padding: 12px 14px; font-weight: 800; color: #cf0707; text-align: right;">₱{{ number_format($fee->balance, 2) }}</td>
                                <td style="padding: 12px 14px; text-align: center;">
                                    <span style="font-size: 0.72rem; font-weight: 900; text-transform: uppercase; padding: 4px 10px; border-radius: 12px;
                                        background: {{ $fee->status == 'paid' ? 'rgba(7, 9, 90, 0.1)' : ($fee->status == 'partial' ? 'rgba(255, 222, 27, 0.3)' : 'rgba(207, 7, 7, 0.12)') }};
                                        color: {{ $fee->status == 'paid' ? '#07095a' : ($fee->status == 'partial' ? '#92400e' : '#cf0707') }};
                                        border: 1px solid {{ $fee->status == 'paid' ? 'rgba(7, 9, 90, 0.2)' : ($fee->status == 'partial' ? '#f59e0b' : 'rgba(207, 7, 7, 0.3)') }};">
                                        {{ $fee->status }}
                                    </span>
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
                                <div class="portal-card-subtitle">{{ $fee->schoolYear->name }}</div>
                            </div>
                            <span style="font-size: 0.72rem; font-weight: 900; text-transform: uppercase; padding: 4px 10px; border-radius: 12px;
                                background: {{ $fee->status == 'paid' ? 'rgba(7, 9, 90, 0.1)' : ($fee->status == 'partial' ? 'rgba(255, 222, 27, 0.3)' : 'rgba(207, 7, 7, 0.12)') }};
                                color: {{ $fee->status == 'paid' ? '#07095a' : ($fee->status == 'partial' ? '#92400e' : '#cf0707') }};
                                border: 1px solid {{ $fee->status == 'paid' ? 'rgba(7, 9, 90, 0.2)' : ($fee->status == 'partial' ? '#f59e0b' : 'rgba(207, 7, 7, 0.3)') }};">
                                {{ $fee->status }}
                            </span>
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
                                <span class="portal-card-value font-bold" style="color: #cf0707;">₱{{ number_format($fee->balance, 2) }}</span>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        @else
            <p style="color: #64748b; font-size: 0.85rem; margin: 0;">No fees assessed yet.</p>
        @endif
    </div>

    {{-- Payment History --}}
    <div style="background: white; border-radius: 16px; border: 1.5px solid #e2e8f0; padding: 22px; box-shadow: 0 4px 16px rgba(7,9,90,0.04);">
        <h4 style="margin: 0 0 16px 0; font-size: 1.05rem; font-weight: 900; font-family: var(--font-heading); color: #07095a; padding-bottom: 12px; border-bottom: 2px solid #f1f5f9; display: flex; align-items: center; gap: 8px;">
            <i data-lucide="receipt" style="width: 18px; height: 18px; color: #cf0707;"></i>
            Recent Payments & Receipts
        </h4>
        @if($payments->count() > 0)
            <div class="dashboard-table-wrap">
                <div class="desktop-table-view">
                    <table style="width: 100%; text-align: left; border-collapse: collapse; font-size: 0.88rem;">
                        <thead>
                            <tr style="background: #07095a; color: white;">
                                <th style="padding: 10px 14px; font-weight: 800; text-transform: uppercase; font-size: 0.75rem;">Payment Date</th>
                                <th style="padding: 10px 14px; text-align: right; font-weight: 800; text-transform: uppercase; font-size: 0.75rem;">Amount</th>
                                <th style="padding: 10px 14px; text-align: center; font-weight: 800; text-transform: uppercase; font-size: 0.75rem;">OR #</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($payments as $payment)
                            <tr style="border-bottom: 1px solid #f1f5f9;">
                                <td style="padding: 12px 14px; font-weight: 600; color: #1e293b;">{{ $payment->payment_date->format('M d, Y') }}</td>
                                <td style="padding: 12px 14px; font-weight: 800; color: #07095a; text-align: right;">₱{{ number_format($payment->amount, 2) }}</td>
                                <td style="padding: 12px 14px; text-align: center; font-weight: 700; color: #cf0707;">{{ $payment->or_number ?? '—' }}</td>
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
                                <div class="portal-card-title">{{ $payment->payment_date->format('M d, Y') }}</div>
                                <div class="portal-card-subtitle">Official Payment</div>
                            </div>
                            <span style="font-size: 0.76rem; font-weight: 800; color: #cf0707; background: rgba(207, 7, 7, 0.08); padding: 4px 10px; border-radius: 6px; border: 1px solid rgba(207, 7, 7, 0.2);">
                                OR #{{ $payment->or_number ?? '—' }}
                            </span>
                        </div>
                        <div class="portal-card-body">
                            <div class="portal-card-field">
                                <span class="portal-card-label">Amount Paid:</span>
                                <span class="portal-card-value font-bold" style="color: #07095a; font-size: 1.05rem;">₱{{ number_format($payment->amount, 2) }}</span>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        @else
            <p style="color: #64748b; font-size: 0.85rem; margin: 0;">No payment transactions found.</p>
        @endif
    </div>

    {{-- Expected Installments --}}
    <div style="background: white; border-radius: 16px; border: 1.5px solid #e2e8f0; padding: 22px; box-shadow: 0 4px 16px rgba(7,9,90,0.04);">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; margin-bottom: 12px; padding-bottom: 12px; border-bottom: 1.5px solid #f1f5f9;">
            <h4 style="margin: 0; font-size: 1.05rem; font-weight: 900; font-family: var(--font-heading); color: #07095a; display: flex; align-items: center; gap: 8px;">
                <i data-lucide="calendar" style="width: 20px; height: 20px; color: #ffde1b;"></i>
                Expected Payment Installments Ledger (SY 2026–2027)
            </h4>
            @if($student->payment_scheme === 'full_payment')
                <span style="background: #eef2ff; color: #3730a3; border: 1px solid #c7d2fe; font-size: 0.72rem; font-weight: 800; padding: 4px 10px; border-radius: 9999px;">
                    Full Payment Account
                </span>
            @else
                <span style="background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0; font-size: 0.72rem; font-weight: 800; padding: 4px 10px; border-radius: 9999px;">
                    Installment Schedule
                </span>
            @endif
        </div>

        @if($student->payment_scheme === 'full_payment')
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-left: 4px solid #07095a; border-radius: 10px; padding: 12px 16px; margin-bottom: 16px; font-size: 0.82rem; color: #475569; display: flex; align-items: center; gap: 10px;">
                <i data-lucide="info" style="width: 18px; height: 18px; color: #07095a; flex-shrink: 0;"></i>
                <span>You are registered under the <strong>Full Payment Plan</strong>. This installment schedule serves as an institutional reference; your annual tuition is consolidated without recurring monthly notices.</span>
            </div>
        @else
            <p style="color: #64748b; font-size: 0.82rem; margin: 0 0 16px 0;">
                Calculated standard ledger tranches for <strong>{{ $student->grade_level }}</strong>.
            </p>
        @endif

        @php
            if (empty($installments) || (is_object($installments) && $installments->isEmpty()) || (is_array($installments) && empty($installments))) {
                $baseCosts = \App\Services\FinanceEngine::getBaseCosts($student->grade_level);
                $scheduleItems = \App\Services\FinanceEngine::generateLedger($student->grade_level, $baseCosts['tuition'], $baseCosts['osf']);
            } else {
                $scheduleItems = collect($installments)->map(function($inst) {
                    if (is_array($inst)) return $inst;
                    return [
                        'type'        => str_contains(strtolower($inst->title), 'tuition') ? 'Tuition' : 'OSF',
                        'description' => $inst->title,
                        'due_date'    => $inst->due_date ? \Carbon\Carbon::parse($inst->due_date)->format('M d, Y') : 'N/A',
                        'amount'      => (float) $inst->expected_amount,
                        'paid'        => (float) $inst->amount_paid,
                        'balance'     => (float) $inst->balance,
                        'status'      => $inst->status,
                    ];
                });
            }
        @endphp

        <div class="dashboard-table-wrap">
            <div class="desktop-table-view">
                <table style="width: 100%; text-align: left; border-collapse: collapse; font-size: 0.88rem;">
                    <thead>
                        <tr style="background: #07095a; color: white;">
                            <th style="padding: 10px 14px; width: 90px; font-weight: 800; text-transform: uppercase; font-size: 0.75rem;">Type</th>
                            <th style="padding: 10px 14px; font-weight: 800; text-transform: uppercase; font-size: 0.75rem;">Tranche Description</th>
                            <th style="padding: 10px 14px; font-weight: 800; text-transform: uppercase; font-size: 0.75rem;">Target Due Date</th>
                            <th style="padding: 10px 14px; text-align: right; font-weight: 800; text-transform: uppercase; font-size: 0.75rem;">Amount Expected</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($scheduleItems as $inst)
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <td style="padding: 12px 14px;">
                                <span style="padding: 4px 10px; font-weight: 800; font-size: 0.7rem; border-radius: 12px; text-transform: uppercase;
                                    background: {{ $inst['type'] === 'Tuition' ? 'rgba(7, 9, 90, 0.1)' : 'rgba(255, 222, 27, 0.3)' }};
                                    color: {{ $inst['type'] === 'Tuition' ? '#07095a' : '#92400e' }};
                                    border: 1px solid {{ $inst['type'] === 'Tuition' ? 'rgba(7, 9, 90, 0.2)' : '#f59e0b' }};">
                                    {{ $inst['type'] }}
                                </span>
                            </td>
                            <td style="padding: 12px 14px; font-weight: 700; color: #1e293b;">{{ $inst['description'] }}</td>
                            <td style="padding: 12px 14px; color: #64748b; font-weight: 600;">{{ $inst['due_date'] }}</td>
                            <td style="padding: 12px 14px; text-align: right; font-weight: 800; color: #07095a;">₱{{ number_format($inst['amount'], 2) }}</td>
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
                        <span style="padding: 4px 10px; font-weight: 800; font-size: 0.7rem; border-radius: 12px; text-transform: uppercase;
                            background: {{ $inst['type'] === 'Tuition' ? 'rgba(7, 9, 90, 0.1)' : 'rgba(255, 222, 27, 0.3)' }};
                            color: {{ $inst['type'] === 'Tuition' ? '#07095a' : '#92400e' }};
                            border: 1px solid {{ $inst['type'] === 'Tuition' ? 'rgba(7, 9, 90, 0.2)' : '#f59e0b' }};">
                            {{ $inst['type'] }}
                        </span>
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
</div>
@endsection
