@extends('layouts.dashboard')

@section('title', 'Document Request Predictive Analytics - Reports')
@section('page_title', 'Document Request Predictive Analytics')

@section('content')
<div style="display: flex; flex-direction: column; gap: 24px;">

    {{-- 1. Brand Hero Banner --}}
    <div class="admin-hero-banner">
        <div style="position: relative; z-index: 2; max-width: 780px;">
            <div style="display: inline-flex; align-items: center; gap: 8px; background: rgba(255, 222, 27, 0.15); border: 1px solid rgba(255, 222, 27, 0.4); padding: 4px 14px; border-radius: 999px; margin-bottom: 12px;">
                <i data-lucide="file-clock" style="width: 14px; height: 14px; color: #ffde1b;"></i>
                <span style="color: #ffde1b; font-size: 0.76rem; font-weight: 800; letter-spacing: 0.05em; text-transform: uppercase;">Reports &amp; Analytics • Rubix ML Turnaround Engine</span>
            </div>
            <h1 style="color: #ffffff; font-size: clamp(1.4rem, 2.5vw, 1.9rem); font-weight: 900; margin: 0 0 8px 0; letter-spacing: -0.02em;">
                Document Request Predictive Analytics
            </h1>
            <p style="color: rgba(255, 255, 255, 0.85); font-size: 0.92rem; margin: 0; line-height: 1.5;">
                Evaluate processing velocity, forecast daily claiming volumes, monitor prediction accuracy (MAE), and manage the Rubix ML turnaround regressor.
            </p>
        </div>

        <div class="admin-hero-actions">
            <a href="{{ route('admin.documents.index') }}" class="btn btn-hero-gold">
                <i data-lucide="inbox"></i> <span>Fulfillment Hub</span>
            </a>
            <a href="{{ route('admin.analytics.document-requests.export') }}" class="btn btn-hero-glass">
                <i data-lucide="download"></i> <span>Export Analytics CSV</span>
            </a>
        </div>
    </div>

    {{-- 2. 5 Master KPI Tiles --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px;">
        {{-- Avg Turnaround Time --}}
        <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 20px; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04);">
            <div style="font-size: 0.72rem; font-weight: 800; text-transform: uppercase; color: #64748b; letter-spacing: 0.05em; margin-bottom: 6px;">Avg Processing Duration</div>
            <div style="font-size: 2.0rem; font-weight: 900; color: #07095a; line-height: 1.1;">
                {{ $avgProcessingDays > 0 ? $avgProcessingDays . ' d' : '—' }}
            </div>
            <div style="font-size: 0.76rem; color: #059669; font-weight: 700; margin-top: 6px; display: flex; align-items: center; gap: 4px;">
                <i data-lucide="calendar" style="width: 12px; height: 12px;"></i> Official Working Days
            </div>
        </div>

        {{-- On-Time Completion Rate --}}
        <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 20px; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04);">
            <div style="font-size: 0.72rem; font-weight: 800; text-transform: uppercase; color: #64748b; letter-spacing: 0.05em; margin-bottom: 6px;">On-Time Claim Rate</div>
            <div style="font-size: 2.0rem; font-weight: 900; color: {{ $onTimeRate >= 90 ? '#059669' : ($onTimeRate >= 75 ? '#d97706' : '#cf0707') }}; line-height: 1.1;">
                {{ $completedCount > 0 ? $onTimeRate . '%' : '100%' }}
            </div>
            <div style="font-size: 0.76rem; color: #64748b; font-weight: 700; margin-top: 6px;">
                Ready on or before estimated date
            </div>
        </div>

        {{-- Prediction Error (MAE) --}}
        <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 20px; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04);">
            <div style="font-size: 0.72rem; font-weight: 800; text-transform: uppercase; color: #64748b; letter-spacing: 0.05em; margin-bottom: 6px;">Prediction Error (MAE)</div>
            <div style="font-size: 2.0rem; font-weight: 900; color: #0284c7; line-height: 1.1;">
                ±{{ $mae > 0 ? $mae . ' d' : '0.0 d' }}
            </div>
            <div style="font-size: 0.76rem; color: #64748b; font-weight: 700; margin-top: 6px;">
                Mean Absolute Deviation from actual
            </div>
        </div>

        {{-- Workload Index --}}
        <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 20px; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04);">
            <div style="font-size: 0.72rem; font-weight: 800; text-transform: uppercase; color: #64748b; letter-spacing: 0.05em; margin-bottom: 6px;">Queue Workload Index</div>
            <div style="font-size: 2.0rem; font-weight: 900; color: {{ $workloadIndex > 100 ? '#cf0707' : ($workloadIndex > 70 ? '#d97706' : '#07095a') }}; line-height: 1.1;">
                {{ $workloadIndex }}%
            </div>
            <div style="font-size: 0.76rem; color: #64748b; font-weight: 700; margin-top: 6px;">
                Active: {{ $activeQueue }} &bull; Daily Cap: {{ $typeStats->sum('daily_capacity') }}
            </div>
        </div>

        {{-- Completed Samples Volume --}}
        <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 20px; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04);">
            <div style="font-size: 0.72rem; font-weight: 800; text-transform: uppercase; color: #64748b; letter-spacing: 0.05em; margin-bottom: 6px;">Historical Dataset</div>
            <div style="font-size: 2.0rem; font-weight: 900; color: #7c3aed; line-height: 1.1;">
                {{ $completedCount }}
            </div>
            <div style="font-size: 0.76rem; color: #64748b; font-weight: 700; margin-top: 6px;">
                Total Completed Records
            </div>
        </div>
    </div>

    {{-- 3. Processing Performance by Document Type --}}
    <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04); overflow: hidden;">
        <div style="padding: 18px 24px; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h3 style="margin: 0; color: #07095a; font-size: 1.1rem; font-weight: 800;">Processing Performance &amp; Active Model Tier</h3>
                <p style="margin: 3px 0 0 0; color: #64748b; font-size: 0.80rem;">Comparison of baseline rules, daily capacities, empirical medians, and active model levels</p>
            </div>
            <span style="font-size: 0.76rem; font-weight: 800; color: #07095a; background: #f8fafc; border: 1px solid #e2e8f0; padding: 4px 10px; border-radius: 8px;">
                {{ $typeStats->count() }} Document Types
            </span>
        </div>

        <div class="dashboard-table-wrap" style="border: none; border-radius: 0; overflow-x: auto;">
            <table style="width: 100%; text-align: left; border-collapse: separate; border-spacing: 0;">
                <thead>
                    <tr style="background: #f8fafc;">
                        <th style="padding: 12px 18px;">Document Type</th>
                        <th style="padding: 12px 18px;">Base Days</th>
                        <th style="padding: 12px 18px;">Daily Capacity</th>
                        <th style="padding: 12px 18px;">Active Backlog</th>
                        <th style="padding: 12px 18px;">Avg Actual Time</th>
                        <th style="padding: 12px 18px;">Completed Samples</th>
                        <th style="padding: 12px 18px;">Active Model Tier</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($typeStats as $stat)
                    @php
                        $badgeStyles = [
                            'rubix' => ['bg' => '#ecfdf5', 'color' => '#065f46', 'border' => '#a7f3d0'],
                            'historical' => ['bg' => '#eff6ff', 'color' => '#1e40af', 'border' => '#bfdbfe'],
                            'workload' => ['bg' => '#fdf4ff', 'color' => '#86198f', 'border' => '#f5d0fe'],
                            'baseline' => ['bg' => '#f8fafc', 'color' => '#475569', 'border' => '#e2e8f0'],
                        ];
                        $badge = $badgeStyles[$stat['tier_badge']] ?? $badgeStyles['baseline'];
                    @endphp
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td style="padding: 14px 18px; font-weight: 800; color: #07095a; font-size: 0.88rem;">
                            {{ $stat['name'] }}
                        </td>
                        <td style="padding: 14px 18px; font-size: 0.84rem; color: #334155;">
                            {{ $stat['processing_days'] }} working days
                        </td>
                        <td style="padding: 14px 18px; font-size: 0.84rem; color: #334155;">
                            {{ $stat['daily_capacity'] ? $stat['daily_capacity'] . ' req/day' : 'Unlimited' }}
                        </td>
                        <td style="padding: 14px 18px;">
                            <span style="font-weight: 800; color: {{ $stat['active_requests'] > 0 ? '#d97706' : '#64748b' }}; font-size: 0.86rem;">
                                {{ $stat['active_requests'] }} active
                            </span>
                        </td>
                        <td style="padding: 14px 18px; font-weight: 800; color: #07095a; font-size: 0.88rem;">
                            {{ $stat['avg_actual_days'] ? $stat['avg_actual_days'] . ' days' : '— (No samples)' }}
                        </td>
                        <td style="padding: 14px 18px; font-size: 0.82rem; color: #64748b;">
                            {{ $stat['sample_count'] }} record{{ $stat['sample_count'] == 1 ? '' : 's' }}
                        </td>
                        <td style="padding: 14px 18px;">
                            <span style="display: inline-block; background: {{ $badge['bg'] }}; color: {{ $badge['color'] }}; border: 1px solid {{ $badge['border'] }}; font-size: 0.72rem; font-weight: 800; padding: 2px 8px; border-radius: 6px;">
                                {{ $stat['model_tier'] }}
                            </span>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- 4. Predictive Claiming Schedule (Next 14 Days Forecast) --}}
    <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 22px; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04);">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 16px; flex-wrap: wrap; gap: 10px;">
            <div>
                <h3 style="margin: 0; color: #07095a; font-size: 1.1rem; font-weight: 800;">Predictive Claiming Schedule (Next 14 Days)</h3>
                <p style="margin: 3px 0 0 0; color: #64748b; font-size: 0.80rem;">Projected document readiness dates based on system predictions and admin appointments</p>
            </div>
            <div style="display: flex; align-items: center; gap: 8px; font-size: 0.72rem; font-weight: 700; color: #64748b;">
                <span style="display: inline-flex; align-items: center; gap: 4px;"><span style="width: 8px; height: 8px; border-radius: 50%; background: #059669;"></span> Working Day</span>
                <span style="display: inline-flex; align-items: center; gap: 4px;"><span style="width: 8px; height: 8px; border-radius: 50%; background: #cbd5e1;"></span> Closed / Holiday</span>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(130px, 1fr)); gap: 10px;">
            @foreach($upcomingForecast as $forecast)
            <div style="background: {{ $forecast['is_working'] ? '#ffffff' : '#f8fafc' }}; border: 1px solid {{ $forecast['count'] > 0 ? '#93c5fd' : '#e2e8f0' }}; border-radius: 10px; padding: 12px; text-align: center; {{ $forecast['count'] > 0 ? 'box-shadow: 0 2px 8px rgba(2, 132, 199, 0.08);' : '' }}">
                <div style="font-size: 0.72rem; font-weight: 800; color: {{ $forecast['is_working'] ? '#07095a' : '#94a3b8' }};">
                    {{ $forecast['label'] }}
                </div>
                <div style="font-size: 1.4rem; font-weight: 900; color: {{ $forecast['count'] > 0 ? '#0284c7' : '#cbd5e1' }}; margin: 4px 0;">
                    {{ $forecast['count'] }}
                </div>
                <div style="font-size: 0.68rem; font-weight: 700; color: {{ $forecast['is_working'] ? '#64748b' : '#94a3b8' }};">
                    {{ $forecast['count'] == 1 ? 'ready doc' : 'ready docs' }}
                </div>
            </div>
            @endforeach
        </div>
    </div>

    {{-- 5. Delay Analysis Breakdown & Rubix ML Model Management (2 Columns) --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(360px, 1fr)); gap: 18px;">
        
        {{-- Delay Analysis --}}
        <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 22px; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04); display: flex; flex-direction: column;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
                <h3 style="margin: 0; color: #07095a; font-size: 1.05rem; font-weight: 800; display: flex; align-items: center; gap: 8px;">
                    <i data-lucide="alert-triangle" style="width: 18px; height: 18px; color: #cf0707;"></i> Delayed Requests Analysis
                </h3>
                <span style="font-size: 0.74rem; font-weight: 800; background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; padding: 2px 8px; border-radius: 999px;">
                    {{ $delayedRequestsList->count() }} Recorded
                </span>
            </div>

            @if($delayedRequestsList->count() > 0)
                <div style="display: flex; flex-direction: column; gap: 10px; overflow-y: auto; max-height: 360px;">
                    @foreach($delayedRequestsList as $delayed)
                    <div style="background: #fff8f8; border: 1px solid #fecdd3; border-radius: 10px; padding: 12px 14px;">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 4px;">
                            <span style="font-family: monospace; font-size: 0.76rem; font-weight: 800; color: #07095a;">
                                {{ $delayed->tracking_number ?? 'DOC-' . $delayed->id }}
                            </span>
                            <span style="font-size: 0.70rem; font-weight: 800; color: #b91c1c; text-transform: uppercase;">
                                {{ $delayed->status }}
                            </span>
                        </div>
                        <div style="font-weight: 800; color: #07095a; font-size: 0.85rem;">
                            {{ $delayed->student ? ($delayed->student->last_name . ', ' . $delayed->student->first_name) : 'Student' }}
                        </div>
                        <div style="font-size: 0.75rem; color: #64748b; margin-top: 2px;">
                            {{ $delayed->documentType->name ?? 'Document' }} &bull; Target: <strong style="color: #b91c1c;">{{ $delayed->effective_claim_date ? $delayed->effective_claim_date->format('M d, Y') : '—' }}</strong>
                        </div>
                        @if($delayed->delay_reason)
                            <div style="margin-top: 6px; font-size: 0.74rem; color: #7f1d1d; background: #ffffff; padding: 4px 8px; border-radius: 6px; border: 1px solid #fecdd3;">
                                <strong>Reason:</strong> {{ $delayed->delay_reason }}
                            </div>
                        @endif
                    </div>
                    @endforeach
                </div>
            @else
                <div style="padding: 40px 20px; text-align: center; color: #64748b;">
                    <i data-lucide="check-circle" style="width: 32px; height: 32px; color: #059669; margin-bottom: 8px;"></i>
                    <div style="font-weight: 800; color: #07095a;">No Processing Delays</div>
                    <p style="font-size: 0.80rem; margin: 2px 0 0 0;">All requests are proceeding on or ahead of their predicted schedules.</p>
                </div>
            @endif
        </div>

        {{-- Rubix ML Regressor Management Console --}}
        <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 22px; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04); display: flex; flex-direction: column; justify-content: space-between;">
            <div>
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
                    <h3 style="margin: 0; color: #07095a; font-size: 1.05rem; font-weight: 800; display: flex; align-items: center; gap: 8px;">
                        <i data-lucide="cpu" style="width: 18px; height: 18px; color: #0284c7;"></i> Rubix ML Regressor Console
                    </h3>
                    <span style="font-size: 0.72rem; font-weight: 800; background: {{ $isMlAvailable ? '#ecfdf5' : '#fffbeb' }}; border: 1px solid {{ $isMlAvailable ? '#a7f3d0' : '#fde68a' }}; color: {{ $isMlAvailable ? '#065f46' : '#92400e' }}; padding: 2px 8px; border-radius: 999px;">
                        {{ $isMlAvailable ? 'Model Active' : 'Standby / Data Gathering' }}
                    </span>
                </div>

                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px; margin-bottom: 16px;">
                    <div style="font-size: 0.72rem; font-weight: 800; text-transform: uppercase; color: #64748b; margin-bottom: 2px;">Algorithm Architecture</div>
                    <div style="font-weight: 800; color: #07095a; font-size: 0.86rem;">
                        Rubix ML Ridge Regressor with Z-Scale Standardization
                    </div>

                    <div style="margin-top: 10px; display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                        <div>
                            <span style="font-size: 0.70rem; color: #64748b; font-weight: 700;">Validation MAE</span>
                            <div style="font-weight: 900; color: #0284c7; font-size: 1.05rem;">
                                {{ $mlMetadata['mae'] ?? '—' }} {{ isset($mlMetadata['mae']) ? 'days' : '' }}
                            </div>
                        </div>
                        <div>
                            <span style="font-size: 0.70rem; color: #64748b; font-weight: 700;">Validation Accuracy</span>
                            <div style="font-weight: 900; color: #059669; font-size: 1.05rem;">
                                {{ $mlMetadata['accuracy_rate'] ?? '—' }}{{ isset($mlMetadata['accuracy_rate']) ? '%' : '' }}
                            </div>
                        </div>
                    </div>

                    @if($mlMetadata)
                        <div style="margin-top: 10px; font-size: 0.74rem; color: #64748b;">
                            Version: <code>{{ $mlMetadata['version'] ?? 'N/A' }}</code> &bull; Trained: {{ !empty($mlMetadata['trained_at']) ? \Carbon\Carbon::parse($mlMetadata['trained_at'])->format('M d, Y h:i A') : '—' }}
                        </div>
                    @endif
                </div>

                <div style="font-size: 0.78rem; color: #475569; line-height: 1.45; margin-bottom: 16px;">
                    <strong>Phased Intelligence Policy:</strong> Rubix ML trains strictly on real historical request records with verified start and ready timestamps. Minimum requirement: <strong>15 completed records</strong>. Current valid completed records: <strong style="color: #07095a;">{{ $completedCount }}</strong>.
                </div>
            </div>

            <div>
                <form action="{{ route('admin.analytics.document-requests.train') }}" method="POST" style="margin: 0;">
                    @csrf
                    <button type="submit" class="btn btn-navy" style="width: 100%; justify-content: center; font-weight: 800; {{ !$canTrainMl ? 'opacity: 0.55; cursor: not-allowed;' : '' }}" {{ !$canTrainMl ? 'disabled' : '' }}>
                        <i data-lucide="refresh-cw" style="width: 14px; height: 14px;"></i>
                        {{ $isMlAvailable ? 'Retrain Rubix ML Regressor' : 'Train Initial Rubix ML Regressor' }}
                    </button>
                </form>
                @if(!$canTrainMl)
                    <p style="font-size: 0.72rem; color: #94a3b8; text-align: center; margin: 6px 0 0 0;">
                        {{ 15 - $completedCount }} more completed record(s) required to activate training.
                    </p>
                @endif
            </div>
        </div>

    </div>

</div>
@endsection

