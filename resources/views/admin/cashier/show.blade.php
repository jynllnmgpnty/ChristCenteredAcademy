@extends('layouts.dashboard')

@section('title', 'Daily Closing Report — ' . \Carbon\Carbon::parse($cashierClosing->closing_date)->format('M j, Y'))
@section('page_title', 'Cashier Closing Report')

@section('content')
<div class="portal-page-container">

    {{-- Back Navigation --}}
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; margin-bottom: 24px;">
        <a href="{{ route('admin.cashier.index') }}" style="color: #64748b; display: inline-flex; align-items: center; gap: 6px; font-size: 0.85rem; text-decoration: none;">
            <i data-lucide="arrow-left" style="width: 14px; height: 14px;"></i> Back to Closing History
        </a>
        <button onclick="window.print()" style="display: inline-flex; align-items: center; gap: 6px; padding: 8px 18px; border: 1.5px solid #e2e8f0; border-radius: 8px; background: white; color: #475569; font-size: 0.82rem; font-weight: 700; cursor: pointer;">
            <i data-lucide="printer" style="width: 14px; height: 14px;"></i> Print Report
        </button>
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div style="background: #f0fdf4; border: 1px solid #86efac; border-radius: 8px; padding: 12px 16px; margin-bottom: 20px; color: #166534; font-size: 0.875rem;">
            ✅ {{ session('success') }}
        </div>
    @endif
    @if(session('info'))
        <div style="background: #eff6ff; border: 1px solid #93c5fd; border-radius: 8px; padding: 12px 16px; margin-bottom: 20px; color: #1d4ed8; font-size: 0.875rem;">
            ℹ️ {{ session('info') }}
        </div>
    @endif
    @if($errors->any())
        <div style="background: #fef2f2; border: 1px solid #fca5a5; border-radius: 8px; padding: 12px 16px; margin-bottom: 20px; color: #991b1b; font-size: 0.875rem;">
            ⚠️ {{ $errors->first() }}
        </div>
    @endif

    {{-- Header Info Card --}}
    @php
        $statusConfig = match($cashierClosing->status) {
            'approved'   => ['bg' => '#f0fdf4', 'border' => '#86efac', 'text' => '#166534', 'label' => '✓ Approved',    'icon' => 'shield-check'],
            'discrepant' => ['bg' => '#fff7ed', 'border' => '#fcd34d', 'text' => '#c2410c', 'label' => '⚠ Discrepant', 'icon' => 'alert-triangle'],
            default      => ['bg' => '#eff6ff', 'border' => '#93c5fd', 'text' => '#1d4ed8', 'label' => '⏳ Pending',    'icon' => 'clock'],
        };
    @endphp
    <div style="background: white; border: 1.5px solid #e2e8f0; border-radius: 14px; padding: 22px 28px; margin-bottom: 24px; display: flex; flex-wrap: wrap; gap: 20px; align-items: center; justify-content: space-between;">
        <div>
            <h2 style="margin: 0 0 4px; font-size: 1.3rem; font-weight: 800; color: #07095a;">
                Daily Closing Report
            </h2>
            <p style="margin: 0; font-size: 0.92rem; color: #64748b;">
                {{ \Carbon\Carbon::parse($cashierClosing->closing_date)->format('l, F j, Y') }}
                &mdash; Submitted by <strong>{{ $cashierClosing->cashier?->name ?? 'Unknown' }}</strong>
            </p>
            <p style="margin: 4px 0 0; font-size: 0.80rem; color: #94a3b8;">
                S.Y. {{ $cashierClosing->schoolYear?->name ?? '—' }}
                &nbsp;|&nbsp; Closing ID: #{{ $cashierClosing->id }}
                @if($cashierClosing->approved_at)
                    &nbsp;|&nbsp; Approved by <strong>{{ $cashierClosing->approver?->name }}</strong>
                    on {{ \Carbon\Carbon::parse($cashierClosing->approved_at)->format('M j, Y g:i A') }}
                @endif
            </p>
        </div>
        <span style="padding: 6px 18px; border-radius: 999px; font-size: 0.82rem; font-weight: 800;
              background: {{ $statusConfig['bg'] }}; color: {{ $statusConfig['text'] }};
              border: 1.5px solid {{ $statusConfig['border'] }};">
            {{ $statusConfig['label'] }}
        </span>
    </div>

    {{-- KPI Cards Row --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 14px; margin-bottom: 28px;">

        {{-- Gross Collections --}}
        <div style="background: #f0fdf4; border: 1px solid #86efac; border-radius: 10px; padding: 16px 18px;">
            <div style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase; color: #166534; letter-spacing: 0.05em; margin-bottom: 4px;">Gross Collections</div>
            <div style="font-size: 1.35rem; font-weight: 800; font-family: 'Courier New', monospace; color: #166534;">₱{{ number_format($cashierClosing->gross_collections, 2) }}</div>
        </div>

        {{-- Cash --}}
        <div style="background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 10px; padding: 16px 18px;">
            <div style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase; color: #059669; letter-spacing: 0.05em; margin-bottom: 4px;">Cash Receipts</div>
            <div style="font-size: 1.35rem; font-weight: 800; font-family: 'Courier New', monospace; color: #059669;">₱{{ number_format($cashierClosing->cash_collections, 2) }}</div>
        </div>

        {{-- GCash --}}
        <div style="background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 10px; padding: 16px 18px;">
            <div style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase; color: #1d4ed8; letter-spacing: 0.05em; margin-bottom: 4px;">GCash</div>
            <div style="font-size: 1.35rem; font-weight: 800; font-family: 'Courier New', monospace; color: #1d4ed8;">₱{{ number_format($cashierClosing->gcash_collections, 2) }}</div>
        </div>

        {{-- Bank Transfer --}}
        <div style="background: #f5f3ff; border: 1px solid #c4b5fd; border-radius: 10px; padding: 16px 18px;">
            <div style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase; color: #6d28d9; letter-spacing: 0.05em; margin-bottom: 4px;">Bank Transfer</div>
            <div style="font-size: 1.35rem; font-weight: 800; font-family: 'Courier New', monospace; color: #6d28d9;">₱{{ number_format($cashierClosing->bank_collections, 2) }}</div>
        </div>

        {{-- Check --}}
        <div style="background: #fff7ed; border: 1px solid #fde68a; border-radius: 10px; padding: 16px 18px;">
            <div style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase; color: #b45309; letter-spacing: 0.05em; margin-bottom: 4px;">Check</div>
            <div style="font-size: 1.35rem; font-weight: 800; font-family: 'Courier New', monospace; color: #b45309;">₱{{ number_format($cashierClosing->check_collections, 2) }}</div>
        </div>

        {{-- Cash Variance --}}
        @php
            $variance = $cashierClosing->cash_variance;
            $varColor = $variance == 0 ? '#059669' : ($variance > 0 ? '#0284c7' : '#cf0707');
            $varBg    = $variance == 0 ? '#f0fdf4' : ($variance > 0 ? '#eff6ff' : '#fef2f2');
            $varBorder= $variance == 0 ? '#86efac' : ($variance > 0 ? '#bfdbfe' : '#fca5a5');
            $varLabel = $variance == 0 ? 'Zero Variance ✓' : ($variance > 0 ? 'Cash Surplus' : 'Cash Shortage');
        @endphp
        <div style="background: {{ $varBg }}; border: 1px solid {{ $varBorder }}; border-radius: 10px; padding: 16px 18px;">
            <div style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase; color: {{ $varColor }}; letter-spacing: 0.05em; margin-bottom: 4px;">{{ $varLabel }}</div>
            <div style="font-size: 1.35rem; font-weight: 800; font-family: 'Courier New', monospace; color: {{ $varColor }};">
                {{ $variance >= 0 ? '+' : '' }}₱{{ number_format($variance, 2) }}
            </div>
        </div>

    </div>

    {{-- Posted Transactions Table --}}
    <div style="background: white; border: 1.5px solid #e2e8f0; border-radius: 12px; margin-bottom: 24px; overflow: hidden;">
        <div style="padding: 16px 20px; border-bottom: 1px solid #f1f5f9; display: flex; align-items: center; gap: 8px;">
            <i data-lucide="receipt" style="width: 16px; height: 16px; color: #07095a;"></i>
            <h3 style="margin: 0; font-size: 1rem; font-weight: 800; color: #07095a;">Posted Transactions</h3>
            <span style="margin-left: auto; background: #07095a; color: #ffde1b; font-size: 0.72rem; font-weight: 700; padding: 2px 10px; border-radius: 999px;">{{ $transactions->count() }}</span>
        </div>
        @if($transactions->count() > 0)
        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; font-size: 0.85rem;">
                <thead>
                    <tr style="background: #f8fafc; border-bottom: 2px solid #e2e8f0;">
                        <th style="padding: 10px 16px; text-align: left; font-weight: 700; font-size: 0.75rem; text-transform: uppercase; color: #64748b;">OR #</th>
                        <th style="padding: 10px 16px; text-align: left; font-weight: 700; font-size: 0.75rem; text-transform: uppercase; color: #64748b;">Student</th>
                        <th style="padding: 10px 16px; text-align: left; font-weight: 700; font-size: 0.75rem; text-transform: uppercase; color: #64748b;">Fee(s)</th>
                        <th style="padding: 10px 16px; text-align: center; font-weight: 700; font-size: 0.75rem; text-transform: uppercase; color: #64748b;">Method</th>
                        <th style="padding: 10px 16px; text-align: right; font-weight: 700; font-size: 0.75rem; text-transform: uppercase; color: #64748b;">Amount</th>
                        <th style="padding: 10px 16px; text-align: left; font-weight: 700; font-size: 0.75rem; text-transform: uppercase; color: #64748b;">Processed By</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($transactions as $txn)
                    @php
                        $methodColors = [
                            'cash'          => ['bg' => '#f0fdf4', 'text' => '#166534', 'label' => 'Cash'],
                            'gcash'         => ['bg' => '#eff6ff', 'text' => '#1d4ed8', 'label' => 'GCash'],
                            'bank_transfer' => ['bg' => '#f5f3ff', 'text' => '#6d28d9', 'label' => 'Bank'],
                            'check'         => ['bg' => '#fff7ed', 'text' => '#b45309', 'label' => 'Check'],
                        ];
                        $mc = $methodColors[$txn->payment_method] ?? ['bg' => '#f1f5f9', 'text' => '#475569', 'label' => ucfirst($txn->payment_method)];
                        $feeNames = $txn->allocations->map(fn($a) => $a->studentFee?->feeStructure?->name)->filter()->unique()->implode(', ');
                    @endphp
                    <tr style="border-top: 1px solid #f1f5f9; {{ $loop->even ? 'background: #f8fafc;' : '' }}">
                        <td style="padding: 11px 16px; font-family: 'Courier New', monospace; font-weight: 700; color: #07095a;">
                            {{ $txn->or_number ?? '—' }}
                        </td>
                        <td style="padding: 11px 16px;">
                            <div style="font-weight: 700; color: #0f172a;">{{ $txn->student?->full_name ?? $txn->student?->last_name . ', ' . $txn->student?->first_name ?? '—' }}</div>
                            <div style="font-size: 0.75rem; color: #94a3b8;">{{ $txn->student?->student_number ?? '' }}</div>
                        </td>
                        <td style="padding: 11px 16px; color: #475569; font-size: 0.82rem;">
                            {{ $feeNames ?: '—' }}
                        </td>
                        <td style="padding: 11px 16px; text-align: center;">
                            <span style="padding: 2px 10px; border-radius: 999px; font-size: 0.72rem; font-weight: 700; background: {{ $mc['bg'] }}; color: {{ $mc['text'] }};">
                                {{ $mc['label'] }}
                            </span>
                        </td>
                        <td style="padding: 11px 16px; text-align: right; font-family: 'Courier New', monospace; font-weight: 700; color: #059669;">
                            ₱{{ number_format($txn->amount, 2) }}
                        </td>
                        <td style="padding: 11px 16px; color: #64748b; font-size: 0.82rem;">
                            {{ $txn->processedBy?->name ?? 'System' }}
                        </td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr style="border-top: 2px solid #e2e8f0; background: #f8fafc;">
                        <td colspan="4" style="padding: 12px 16px; font-weight: 800; color: #07095a;">Total Posted</td>
                        <td style="padding: 12px 16px; text-align: right; font-family: 'Courier New', monospace; font-weight: 900; color: #07095a; font-size: 1rem;">
                            ₱{{ number_format($transactions->sum('amount'), 2) }}
                        </td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        @else
        <div style="text-align: center; padding: 32px; color: #94a3b8; font-size: 0.875rem;">
            No posted transactions found for this date.
        </div>
        @endif
    </div>

    {{-- Voided Transactions (transparency section) --}}
    @if($voidedTransactions->count() > 0)
    <div style="background: white; border: 1.5px solid #fca5a5; border-radius: 12px; margin-bottom: 24px; overflow: hidden; opacity: 0.85;">
        <div style="padding: 14px 20px; border-bottom: 1px solid #fca5a5; display: flex; align-items: center; gap: 8px; background: #fef2f2;">
            <i data-lucide="ban" style="width: 16px; height: 16px; color: #cf0707;"></i>
            <h3 style="margin: 0; font-size: 0.95rem; font-weight: 800; color: #991b1b;">Voided Transactions (Excluded from Totals)</h3>
            <span style="margin-left: auto; background: #cf0707; color: #fff; font-size: 0.72rem; font-weight: 700; padding: 2px 10px; border-radius: 999px;">{{ $voidedTransactions->count() }}</span>
        </div>
        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; font-size: 0.83rem;">
                <thead>
                    <tr style="background: #fef2f2; border-bottom: 1px solid #fca5a5;">
                        <th style="padding: 9px 16px; text-align: left; font-weight: 700; font-size: 0.72rem; text-transform: uppercase; color: #991b1b;">OR #</th>
                        <th style="padding: 9px 16px; text-align: left; font-weight: 700; font-size: 0.72rem; text-transform: uppercase; color: #991b1b;">Student</th>
                        <th style="padding: 9px 16px; text-align: center; font-weight: 700; font-size: 0.72rem; text-transform: uppercase; color: #991b1b;">Method</th>
                        <th style="padding: 9px 16px; text-align: right; font-weight: 700; font-size: 0.72rem; text-transform: uppercase; color: #991b1b;">Amount</th>
                        <th style="padding: 9px 16px; text-align: left; font-weight: 700; font-size: 0.72rem; text-transform: uppercase; color: #991b1b;">Void Reason</th>
                        <th style="padding: 9px 16px; text-align: left; font-weight: 700; font-size: 0.72rem; text-transform: uppercase; color: #991b1b;">Voided By</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($voidedTransactions as $vtxn)
                    <tr style="border-top: 1px solid #fecaca; text-decoration: line-through; color: #9ca3af;">
                        <td style="padding: 9px 16px; font-family: 'Courier New', monospace;">{{ $vtxn->or_number ?? '—' }}</td>
                        <td style="padding: 9px 16px;">{{ $vtxn->student?->last_name }}, {{ $vtxn->student?->first_name }}</td>
                        <td style="padding: 9px 16px; text-align: center;">{{ ucfirst(str_replace('_', ' ', $vtxn->payment_method)) }}</td>
                        <td style="padding: 9px 16px; text-align: right; font-family: 'Courier New', monospace;">₱{{ number_format($vtxn->amount, 2) }}</td>
                        <td style="padding: 9px 16px; font-size: 0.78rem; max-width: 220px;">{{ $vtxn->void_reason ?? '—' }}</td>
                        <td style="padding: 9px 16px; font-size: 0.78rem;">{{ $vtxn->voidedByUser?->name ?? '—' }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    {{-- Denomination Breakdown --}}
    @if($cashierClosing->denominations->count() > 0)
    <div style="background: white; border: 1.5px solid #e2e8f0; border-radius: 12px; margin-bottom: 24px; overflow: hidden;">
        <div style="padding: 16px 20px; border-bottom: 1px solid #f1f5f9; display: flex; align-items: center; gap: 8px;">
            <i data-lucide="coins" style="width: 16px; height: 16px; color: #07095a;"></i>
            <h3 style="margin: 0; font-size: 1rem; font-weight: 800; color: #07095a;">Physical Cash Breakdown</h3>
        </div>
        <div style="padding: 20px; display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 14px;">
            @foreach($cashierClosing->denominations->sortByDesc('denomination') as $denom)
            <div style="display: flex; align-items: center; justify-content: space-between; padding: 10px 16px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px;">
                <div>
                    <span style="font-weight: 800; color: #07095a; font-size: 0.95rem;">₱{{ number_format((float)$denom->denomination, 2) }}</span>
                    <span style="color: #94a3b8; font-size: 0.8rem; margin-left: 6px;">× {{ $denom->quantity }}</span>
                </div>
                <span style="font-family: 'Courier New', monospace; font-weight: 700; color: #059669; font-size: 0.95rem;">
                    ₱{{ number_format($denom->subtotal, 2) }}
                </span>
            </div>
            @endforeach
        </div>
        <div style="padding: 12px 20px; border-top: 2px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; background: #f8fafc;">
            <span style="font-weight: 800; color: #07095a;">Total Counted</span>
            <span style="font-family: 'Courier New', monospace; font-weight: 900; font-size: 1.1rem; color: #07095a;">
                ₱{{ number_format($cashierClosing->actual_cash_counted, 2) }}
            </span>
        </div>
    </div>
    @endif

    {{-- Notes --}}
    @if($cashierClosing->notes)
    <div style="background: #fffbeb; border: 1.5px solid #fde68a; border-radius: 10px; padding: 14px 20px; margin-bottom: 24px;">
        <div style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; color: #b45309; margin-bottom: 4px;">Cashier Notes</div>
        <div style="color: #78350f; font-size: 0.875rem; line-height: 1.6;">{{ $cashierClosing->notes }}</div>
    </div>
    @endif

    {{-- Approve Button (only if not yet approved AND current user is NOT the cashier) --}}
    @if($cashierClosing->status !== \App\Models\CashierClosing::STATUS_APPROVED && auth()->id() !== $cashierClosing->cashier_id)
    <div style="border-top: 2px solid #e2e8f0; padding-top: 24px; display: flex; align-items: center; gap: 14px; flex-wrap: wrap;">
        <div>
            <h4 style="margin: 0 0 2px; font-size: 0.95rem; font-weight: 800; color: #07095a;">Supervisor Approval</h4>
            <p style="margin: 0; font-size: 0.8rem; color: #64748b;">
                You are about to approve this daily closing. This action is logged in the security audit trail and cannot be undone.
            </p>
        </div>
        @php $closingDateFormatted = \Carbon\Carbon::parse($cashierClosing->closing_date)->format('M j, Y'); @endphp
        <form method="POST" action="{{ route('admin.cashier.approve', $cashierClosing) }}"
              onsubmit="return confirm('Confirm approval of this daily closing report for {{ $closingDateFormatted }}?');">
            @csrf
            <button type="submit"
                    style="background: #07095a; color: #ffde1b; font-weight: 800; padding: 10px 26px; border-radius: 8px; border: none; cursor: pointer; font-size: 0.9rem; display: inline-flex; align-items: center; gap: 8px;">
                <i data-lucide="shield-check" style="width: 16px; height: 16px;"></i>
                Approve Closing
            </button>
        </form>
    </div>
    @elseif($cashierClosing->status === \App\Models\CashierClosing::STATUS_APPROVED)
    <div style="border-top: 2px solid #86efac; padding-top: 18px; display: flex; align-items: center; gap: 10px; color: #166534;">
        <i data-lucide="shield-check" style="width: 18px; height: 18px;"></i>
        <span style="font-weight: 800; font-size: 0.9rem;">
            Approved by {{ $cashierClosing->approver?->name }} on {{ \Carbon\Carbon::parse($cashierClosing->approved_at)->format('F j, Y \a\t g:i A') }}
        </span>
    </div>
    @endif

</div>

{{-- Print-friendly overrides --}}
<style>
@media print {
    .sidebar, .topbar, nav, [data-lucide], button, a.portal-back-btn { display: none !important; }
    .portal-page-container { padding: 0 !important; }
    body { font-size: 11pt; }
}
</style>
@endsection

