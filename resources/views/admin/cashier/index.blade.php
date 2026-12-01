@extends('layouts.dashboard')

@section('title', 'Cashier Daily Closing - Financial Management')
@section('page_title', 'Cashier Daily Closing')

@section('content')
<div class="portal-page-container">

    {{-- Page Header --}}
    <div class="portal-page-header" style="margin-bottom: 24px;">
        <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
            <div>
                <h2 style="margin: 0; font-size: 1.4rem; font-weight: 800; color: #07095a;">Daily Cashier Reconciliation</h2>
                <p style="margin: 4px 0 0; font-size: 0.875rem; color: #64748b;">Review and approve all daily closing reports. Voided transactions are excluded from physical cash on hand.</p>
            </div>
            <a href="{{ route('admin.cashier.create') }}" class="btn" style="background: #07095a; color: #ffde1b; font-weight: 700; padding: 10px 20px; border-radius: 8px; display: inline-flex; align-items: center; gap: 8px; text-decoration: none;">
                <i data-lucide="plus-circle" style="width: 16px; height: 16px;"></i>
                Open Daily Closing
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert-success" style="background: #f0fdf4; border: 1px solid #86efac; border-radius: 8px; padding: 12px 16px; margin-bottom: 20px; color: #166534; font-size: 0.875rem;">
            ✅ {{ session('success') }}
        </div>
    @endif

    {{-- Closings Table --}}
    @if($closings->count() > 0)
    <div style="background: #fff; border-radius: 12px; border: 1px solid #e2e8f0; overflow: hidden;">
        <table style="width: 100%; border-collapse: collapse; font-size: 0.875rem;">
            <thead>
                <tr style="background: #07095a; color: #fff;">
                    <th style="padding: 12px 16px; text-align: left; font-weight: 700; font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.04em;">Date</th>
                    <th style="padding: 12px 16px; text-align: left;">Cashier</th>
                    <th style="padding: 12px 16px; text-align: right;">Gross Collections</th>
                    <th style="padding: 12px 16px; text-align: right;">Cash</th>
                    <th style="padding: 12px 16px; text-align: right;">GCash / Bank</th>
                    <th style="padding: 12px 16px; text-align: right;">Actual Cash</th>
                    <th style="padding: 12px 16px; text-align: right;">Variance</th>
                    <th style="padding: 12px 16px; text-align: center;">Status</th>
                    <th style="padding: 12px 16px; text-align: center;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($closings as $closing)
                @php
                    $statusColor = match($closing->status) {
                        'approved'    => ['bg' => '#f0fdf4', 'text' => '#166534', 'label' => 'Approved'],
                        'discrepant'  => ['bg' => '#fff7ed', 'text' => '#c2410c', 'label' => '⚠ Discrepant'],
                        default       => ['bg' => '#eff6ff', 'text' => '#1d4ed8', 'label' => 'Pending'],
                    };
                @endphp
                <tr style="border-top: 1px solid #f1f5f9; {{ $loop->even ? 'background: #f8fafc;' : '' }}">
                    <td style="padding: 11px 16px; font-weight: 600; color: #0f172a;">{{ \Carbon\Carbon::parse($closing->closing_date)->format('M j, Y') }}</td>
                    <td style="padding: 11px 16px; color: #475569;">{{ $closing->cashier?->name ?? '—' }}</td>
                    <td style="padding: 11px 16px; text-align: right; font-family: 'Courier New', monospace; font-weight: 700;">₱{{ number_format($closing->gross_collections, 2) }}</td>
                    <td style="padding: 11px 16px; text-align: right; font-family: 'Courier New', monospace; color: #059669;">₱{{ number_format($closing->cash_collections, 2) }}</td>
                    <td style="padding: 11px 16px; text-align: right; font-family: 'Courier New', monospace; color: #0284c7;">₱{{ number_format($closing->gcash_collections + $closing->bank_collections, 2) }}</td>
                    <td style="padding: 11px 16px; text-align: right; font-family: 'Courier New', monospace;">₱{{ number_format($closing->actual_cash_counted, 2) }}</td>
                    <td style="padding: 11px 16px; text-align: right; font-family: 'Courier New', monospace; font-weight: 700; color: {{ $closing->cash_variance == 0 ? '#059669' : ($closing->cash_variance > 0 ? '#0284c7' : '#cf0707') }};">
                        {{ $closing->cash_variance >= 0 ? '+' : '' }}₱{{ number_format($closing->cash_variance, 2) }}
                    </td>
                    <td style="padding: 11px 16px; text-align: center;">
                        <span style="padding: 3px 10px; border-radius: 999px; font-size: 0.75rem; font-weight: 700; background: {{ $statusColor['bg'] }}; color: {{ $statusColor['text'] }};">
                            {{ $statusColor['label'] }}
                        </span>
                    </td>
                    <td style="padding: 11px 16px; text-align: center;">
                        <a href="{{ route('admin.cashier.show', $closing) }}" style="color: #07095a; font-size: 0.82rem; font-weight: 600; text-decoration: none;">View</a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div style="margin-top: 16px;">{{ $closings->links() }}</div>
    @else
    <div style="text-align: center; padding: 64px 20px; background: #f8fafc; border-radius: 12px; border: 1px dashed #cbd5e1;">
        <p style="font-size: 2.5rem; margin-bottom: 8px;">🏦</p>
        <h4 style="margin: 0 0 6px; color: #07095a; font-size: 1.1rem;">No daily closings on record</h4>
        <p style="color: #64748b; font-size: 0.875rem; margin: 0 0 20px;">Start your first daily cashier closing report for today.</p>
        <a href="{{ route('admin.cashier.create') }}" class="btn" style="background: #07095a; color: #ffde1b; font-weight: 700; padding: 10px 24px; border-radius: 8px; text-decoration: none;">Open Daily Closing</a>
    </div>
    @endif

</div>
@endsection

