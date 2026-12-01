@extends('layouts.dashboard')

@section('title', 'Historical Import Reconciliation Report - Admin')
@section('page_title', 'Reconciliation Report')

@section('content')
<div class="portal-page-container">

    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; margin-bottom: 24px;">
        <a href="{{ route('admin.billing.historical-import') }}" style="color: #64748b; display: inline-flex; align-items: center; gap: 6px; font-size: 0.85rem; text-decoration: none;">
            <i data-lucide="arrow-left" style="width: 14px; height: 14px;"></i> Upload Another Batch
        </a>
        <button onclick="window.print()" style="display: inline-flex; align-items: center; gap: 6px; padding: 8px 18px; border: 1.5px solid #e2e8f0; border-radius: 8px; background: white; color: #475569; font-size: 0.82rem; font-weight: 700; cursor: pointer;">
            <i data-lucide="printer" style="width: 14px; height: 14px;"></i> Print Report
        </button>
    </div>

    {{-- Mode Banner --}}
    @if($dryRun)
        <div style="background: #eff6ff; border: 1.5px solid #93c5fd; border-radius: 12px; padding: 16px 20px; margin-bottom: 24px; color: #1e40af; display: flex; align-items: center; gap: 12px;">
            <i data-lucide="info" style="width: 22px; height: 22px; flex-shrink: 0;"></i>
            <div>
                <strong>Dry-Run Mode Active:</strong> No database modifications were committed. Review the reconciliation metrics below. If verified, re-upload with <em>Live Commit</em> mode.
            </div>
        </div>
    @else
        <div style="background: #f0fdf4; border: 1.5px solid #86efac; border-radius: 12px; padding: 16px 20px; margin-bottom: 24px; color: #166534; display: flex; align-items: center; gap: 12px;">
            <i data-lucide="check-circle-2" style="width: 22px; height: 22px; flex-shrink: 0;"></i>
            <div>
                <strong>Records Successfully Committed:</strong> All matched student assessments, approved discounts, and official payment transactions have been written to the authoritative ledger.
            </div>
        </div>
    @endif

    {{-- KPI Cards --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 14px; margin-bottom: 26px;">
        <div style="background: white; border: 1.5px solid #e2e8f0; border-radius: 10px; padding: 16px 18px;">
            <div style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; color: #64748b; margin-bottom: 4px;">Matched Students</div>
            <div style="font-size: 1.5rem; font-weight: 900; color: #07095a;">{{ $report['matched_students'] }} / {{ $report['total_records'] }}</div>
        </div>
        <div style="background: white; border: 1.5px solid #e2e8f0; border-radius: 10px; padding: 16px 18px;">
            <div style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; color: #64748b; margin-bottom: 4px;">Total Assessed</div>
            <div style="font-size: 1.5rem; font-weight: 900; color: #07095a; font-family: 'Courier New', monospace;">₱{{ number_format($report['total_assessed'], 2) }}</div>
        </div>
        <div style="background: white; border: 1.5px solid #e2e8f0; border-radius: 10px; padding: 16px 18px;">
            <div style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; color: #059669; margin-bottom: 4px;">Posted Payments</div>
            <div style="font-size: 1.5rem; font-weight: 900; color: #059669; font-family: 'Courier New', monospace;">₱{{ number_format($report['total_payments'], 2) }}</div>
        </div>
        <div style="background: white; border: 1.5px solid #e2e8f0; border-radius: 10px; padding: 16px 18px;">
            <div style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; color: #b45309; margin-bottom: 4px;">Approved Discounts</div>
            <div style="font-size: 1.5rem; font-weight: 900; color: #b45309; font-family: 'Courier New', monospace;">₱{{ number_format($report['total_discounts'], 2) }}</div>
        </div>
        <div style="background: white; border: 1.5px solid #e2e8f0; border-radius: 10px; padding: 16px 18px;">
            <div style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; color: #cf0707; margin-bottom: 4px;">Discrepancies</div>
            <div style="font-size: 1.5rem; font-weight: 900; color: {{ count($report['discrepancies']) > 0 ? '#cf0707' : '#059669' }};">
                {{ count($report['discrepancies']) }}
            </div>
        </div>
    </div>

    {{-- Discrepancy Warnings --}}
    @if(!empty($report['discrepancies']))
    <div style="background: #fff7ed; border: 1.5px solid #fde68a; border-radius: 12px; padding: 18px 22px; margin-bottom: 24px;">
        <h4 style="margin: 0 0 10px; color: #c2410c; font-size: 1rem; font-weight: 800; display: flex; align-items: center; gap: 8px;">
            <i data-lucide="alert-triangle" style="width: 18px; height: 18px;"></i>
            Reconciliation Flags &amp; Variances ({{ count($report['discrepancies']) }})
        </h4>
        <ul style="margin: 0; padding-left: 20px; font-size: 0.85rem; color: #9a3412; line-height: 1.6;">
            @foreach($report['discrepancies'] as $disc)
                <li><strong>{{ $disc['student'] ?? 'General' }}:</strong> {{ $disc['message'] }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    {{-- Reconciled Student Items Table --}}
    <div style="background: white; border: 1.5px solid #e2e8f0; border-radius: 12px; overflow: hidden; margin-bottom: 24px;">
        <div style="padding: 16px 20px; border-bottom: 1px solid #f1f5f9; background: #f8fafc;">
            <h4 style="margin: 0; font-size: 1rem; font-weight: 800; color: #07095a;">Student Reconciliation Matrix</h4>
        </div>
        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; font-size: 0.85rem;">
                <thead>
                    <tr style="background: #07095a; color: white;">
                        <th style="padding: 10px 14px; text-align: left;">Student</th>
                        <th style="padding: 10px 14px; text-align: left;">Grade</th>
                        <th style="padding: 10px 14px; text-align: right;">Gross Assessed</th>
                        <th style="padding: 10px 14px; text-align: right;">Discount</th>
                        <th style="padding: 10px 14px; text-align: right;">Payments</th>
                        <th style="padding: 10px 14px; text-align: right;">Computed Bal.</th>
                        <th style="padding: 10px 14px; text-align: right;">Source Sheet Bal.</th>
                        <th style="padding: 10px 14px; text-align: center;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($report['reconciled_items'] as $item)
                    <tr style="border-top: 1px solid #f1f5f9; {{ $loop->even ? 'background: #f8fafc;' : '' }}">
                        <td style="padding: 10px 14px; font-weight: 700; color: #07095a;">
                            {{ $item['name'] }}
                            <div style="font-size: 0.75rem; color: #94a3b8;">{{ $item['student_number'] }}</div>
                        </td>
                        <td style="padding: 10px 14px;">{{ $item['grade_level'] }}</td>
                        <td style="padding: 10px 14px; text-align: right; font-family: monospace;">₱{{ number_format($item['gross_assessed'], 2) }}</td>
                        <td style="padding: 10px 14px; text-align: right; font-family: monospace; color: #b45309;">-₱{{ number_format($item['discount_amount'], 2) }}</td>
                        <td style="padding: 10px 14px; text-align: right; font-family: monospace; color: #059669;">₱{{ number_format($item['total_paid'], 2) }}</td>
                        <td style="padding: 10px 14px; text-align: right; font-family: monospace; font-weight: 700;">₱{{ number_format($item['computed_balance'], 2) }}</td>
                        <td style="padding: 10px 14px; text-align: right; font-family: monospace; font-weight: 700;">₱{{ number_format($item['source_balance'], 2) }}</td>
                        <td style="padding: 10px 14px; text-align: center;">
                            @if($item['is_reconciled'])
                                <span style="background: #f0fdf4; color: #166534; font-weight: 800; font-size: 0.72rem; padding: 3px 10px; border-radius: 999px; border: 1px solid #86efac;">
                                    ✓ Reconciled
                                </span>
                            @else
                                <span style="background: #fef2f2; color: #991b1b; font-weight: 800; font-size: 0.72rem; padding: 3px 10px; border-radius: 999px; border: 1px solid #fca5a5;">
                                    ⚠ Discrepant
                                </span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection

