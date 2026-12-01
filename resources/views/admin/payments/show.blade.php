@extends('layouts.dashboard')

@section('title', 'Payment Receipt #' . $payment->or_number . ' - Finance')
@section('page_title', 'Payment Receipt Details')

@section('content')
<div style="display: flex; flex-direction: column; gap: 20px; max-width: 800px; margin: 0 auto;">
    {{-- Non-printable Toolbar --}}
    <div class="no-print" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
        <a href="{{ route('admin.payments.index') }}" class="btn btn-outline btn-sm" style="display: inline-flex; align-items: center; gap: 6px; font-weight: 700;">
            <i data-lucide="arrow-left" style="width: 14px; height: 14px;"></i> Back to Payments
        </a>
        <div style="display: flex; align-items: center; gap: 8px;">
            @if(!$payment->isVoided())
                <a href="{{ route('admin.payments.edit', $payment) }}" class="btn btn-gold btn-sm" style="display: inline-flex; align-items: center; gap: 6px; font-weight: 700;">
                    <i data-lucide="edit-3" style="width: 14px; height: 14px;"></i> Edit Record
                </a>
            @endif
            <button type="button" class="btn btn-navy btn-sm" onclick="window.print()" style="display: inline-flex; align-items: center; gap: 6px; font-weight: 700;">
                <i data-lucide="printer" style="width: 14px; height: 14px;"></i> Print Receipt
            </button>
        </div>
    </div>

    {{-- Printable Receipt Card --}}
    <div class="card" style="padding: 32px; border-radius: 18px; box-shadow: 0 4px 25px rgba(7, 9, 90, 0.06); background: #ffffff;">
        {{-- Header --}}
        <div style="display: flex; justify-content: space-between; align-items: flex-start; padding-bottom: 20px; border-bottom: 2px dashed #e2e8f0; margin-bottom: 24px;">
            <div style="display: flex; align-items: center; gap: 14px;">
                <div style="width: 52px; height: 52px; border-radius: 14px; background: linear-gradient(135deg, #07095a, #143a91); color: #ffde1b; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 14px rgba(7, 9, 90, 0.2);">
                    <i data-lucide="receipt" style="width: 28px; height: 28px;"></i>
                </div>
                <div>
                    <h2 style="margin: 0; color: #07095a; font-size: 1.35rem; font-weight: 800;">Official Payment Receipt</h2>
                    <p style="margin: 4px 0 0; color: #64748b; font-size: 0.85rem;">Christ-Centered Academy of Lipa City Inc.</p>
                </div>
            </div>
            <div style="text-align: right;">
                <div style="font-size: 0.78rem; text-transform: uppercase; font-weight: 800; color: #64748b; letter-spacing: 0.05em;">OR Number</div>
                <div style="font-family: monospace; font-size: 1.25rem; font-weight: 900; color: #07095a;">{{ $payment->or_number ?: 'N/A' }}</div>
                <div style="margin-top: 4px;">
                    @if($payment->isVoided())
                        <span style="display: inline-block; background: #fee2e2; color: #dc2626; border: 1px solid #fecaca; font-weight: 800; font-size: 0.75rem; padding: 2px 10px; border-radius: 999px;">
                            VOIDED TRANSACTION
                        </span>
                    @else
                        <span style="display: inline-block; background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; font-weight: 800; font-size: 0.75rem; padding: 2px 10px; border-radius: 999px;">
                            POSTED & CLEARED
                        </span>
                    @endif
                </div>
            </div>
        </div>

        {{-- Meta Summary Grid --}}
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 24px; padding: 16px; background: #f8fafc; border-radius: 12px; border: 1px solid #e2e8f0;">
            <div>
                <span style="display: block; font-size: 0.76rem; font-weight: 700; color: #64748b; text-transform: uppercase;">Learner Name</span>
                <span style="font-size: 0.98rem; font-weight: 800; color: #07095a;">{{ $payment->student?->full_name ?? 'N/A' }}</span>
                <span style="display: block; font-size: 0.8rem; color: #64748b;">ID: {{ $payment->student?->student_number ?? '—' }} ({{ $payment->student?->grade_level ?? '—' }})</span>
            </div>
            <div>
                <span style="display: block; font-size: 0.76rem; font-weight: 700; color: #64748b; text-transform: uppercase;">Payment Date</span>
                <span style="font-size: 0.98rem; font-weight: 800; color: #07095a;">{{ $payment->payment_date ? $payment->payment_date->format('M d, Y') : '—' }}</span>
            </div>
            <div>
                <span style="display: block; font-size: 0.76rem; font-weight: 700; color: #64748b; text-transform: uppercase;">Payment Method</span>
                <span style="font-size: 0.98rem; font-weight: 800; color: #07095a; text-transform: uppercase;">{{ str_replace('_', ' ', $payment->payment_method) }}</span>
                @if($payment->reference_number)
                    <span style="display: block; font-size: 0.78rem; color: #64748b;">Ref: {{ $payment->reference_number }}</span>
                @endif
            </div>
            <div>
                <span style="display: block; font-size: 0.76rem; font-weight: 700; color: #64748b; text-transform: uppercase;">Processed By</span>
                <span style="font-size: 0.92rem; font-weight: 700; color: #07095a;">{{ $payment->processedBy?->name ?? 'System Automated' }}</span>
            </div>
        </div>

        {{-- Allocation Breakdown Table --}}
        <div style="margin-bottom: 24px;">
            <h4 style="margin: 0 0 12px 0; font-size: 0.95rem; font-weight: 800; color: #07095a;">Collection Itemization</h4>
            <table style="width: 100%; border-collapse: collapse; font-size: 0.88rem;">
                <thead>
                    <tr style="background: #f1f5f9; border-bottom: 2px solid #cbd5e1; text-align: left;">
                        <th style="padding: 10px 14px; font-weight: 700; color: #07095a;">Fee Category / Description</th>
                        <th style="padding: 10px 14px; font-weight: 700; color: #07095a;">Period</th>
                        <th style="padding: 10px 14px; font-weight: 700; color: #07095a; text-align: right;">Amount Collected</th>
                    </tr>
                </thead>
                <tbody>
                    @if($payment->allocations && $payment->allocations->isNotEmpty())
                        @foreach($payment->allocations as $alloc)
                            <tr style="border-bottom: 1px solid #e2e8f0;">
                                <td style="padding: 12px 14px; font-weight: 700; color: #1e293b;">
                                    {{ $alloc->studentFee?->feeStructure?->name ?? strtoupper($alloc->fee_category) }}
                                </td>
                                <td style="padding: 12px 14px; color: #64748b;">
                                    {{ $alloc->period_label ?: 'Regular Term' }}
                                </td>
                                <td style="padding: 12px 14px; text-align: right; font-weight: 800; color: #07095a; font-family: monospace; font-size: 0.98rem;">
                                    ₱{{ number_format($alloc->amount, 2) }}
                                </td>
                            </tr>
                        @endforeach
                    @else
                        <tr style="border-bottom: 1px solid #e2e8f0;">
                            <td style="padding: 12px 14px; font-weight: 700; color: #1e293b;">
                                {{ $payment->studentFee?->feeStructure?->name ?? 'Direct Institutional Assessment' }}
                            </td>
                            <td style="padding: 12px 14px; color: #64748b;">Standard Term</td>
                            <td style="padding: 12px 14px; text-align: right; font-weight: 800; color: #07095a; font-family: monospace; font-size: 0.98rem;">
                                ₱{{ number_format($payment->amount, 2) }}
                            </td>
                        </tr>
                    @endif
                </tbody>
                <tfoot>
                    <tr style="background: #faf5ff; border-top: 2px solid #e9d5ff;">
                        <td colspan="2" style="padding: 14px; font-weight: 800; color: #581c87; font-size: 1.05rem; text-align: right;">Total Amount Received:</td>
                        <td style="padding: 14px; text-align: right; font-weight: 900; color: #581c87; font-size: 1.25rem; font-family: monospace;">
                            ₱{{ number_format($payment->amount, 2) }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>

        {{-- Remarks / Notes --}}
        @if($payment->remarks)
            <div style="padding: 12px 16px; background: #f8fafc; border-radius: 10px; border-left: 4px solid #143a91; margin-bottom: 20px;">
                <span style="font-weight: 700; color: #07095a; font-size: 0.8rem; display: block;">Notes / Remarks:</span>
                <span style="font-size: 0.86rem; color: #475569;">{{ $payment->remarks }}</span>
            </div>
        @endif

        @if($payment->isVoided())
            <div style="padding: 14px 18px; background: #fef2f2; border: 1.5px solid #fecaca; border-radius: 12px;">
                <span style="font-weight: 800; color: #b91c1c; font-size: 0.88rem; display: block;">Void Audit Record</span>
                <span style="font-size: 0.84rem; color: #7f1d1d; display: block; margin-top: 2px;">
                    Voided on {{ $payment->voided_at ? $payment->voided_at->format('M d, Y h:i A') : '—' }} by {{ $payment->voidedByUser?->name ?? 'Administrator' }}.
                </span>
                @if($payment->void_reason)
                    <span style="font-size: 0.82rem; color: #991b1b; display: block; margin-top: 4px; font-style: italic;">
                        Reason: "{{ $payment->void_reason }}"
                    </span>
                @endif
            </div>
        @endif
    </div>
</div>
@endsection

