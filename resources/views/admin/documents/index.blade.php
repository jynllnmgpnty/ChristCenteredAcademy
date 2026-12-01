@extends('layouts.dashboard')

@section('title', 'Document Requests & Predictive Fulfillment - Portal')
@section('page_title', 'Document Requests & Predictive Fulfillment')

@section('content')
<div style="display: flex; flex-direction: column; gap: 24px;">

    {{-- 1. Brand Hero Banner --}}
    <div class="admin-hero-banner">
        <div style="position: relative; z-index: 2; max-width: 750px;">
            <div style="display: inline-flex; align-items: center; gap: 8px; background: rgba(255, 222, 27, 0.15); border: 1px solid rgba(255, 222, 27, 0.4); padding: 4px 14px; border-radius: 999px; margin-bottom: 12px;">
                <i data-lucide="file-text" style="width: 14px; height: 14px; color: #ffde1b;"></i>
                <span style="color: #ffde1b; font-size: 0.76rem; font-weight: 800; letter-spacing: 0.05em; text-transform: uppercase;">Documents • Predictive Fulfillment</span>
            </div>
            <h1 style="color: #ffffff; font-size: clamp(1.4rem, 2.5vw, 1.9rem); font-weight: 900; margin: 0 0 8px 0; letter-spacing: -0.02em;">
                Official Document Requests
            </h1>
            <p style="color: rgba(255, 255, 255, 0.85); font-size: 0.92rem; margin: 0; line-height: 1.5;">
                Track student document requests, encode cashier payments, and print official certificates once paid &amp; processed.
            </p>
        </div>

        <div class="admin-hero-actions">
            <button type="button" class="btn btn-hero-gold" onclick="document.getElementById('capacityConfigModal').style.display='flex'">
                <i data-lucide="sliders"></i> <span>Fees &amp; Capacity Settings</span>
            </button>
            <a href="{{ route('admin.analytics.document-requests') }}" class="btn btn-hero-glass">
                <i data-lucide="line-chart"></i> <span>Predictive Analytics</span>
            </a>
            <a href="{{ route('admin.reports.documents.export') }}" class="btn btn-hero-glass">
                <i data-lucide="download"></i> <span>Export CSV</span>
            </a>
        </div>
    </div>

    {{-- 2. Predictive Model Engine Status Pill Strip --}}
    <div style="background: #ffffff; border-radius: 14px; border: 1px solid #e2e8f0; padding: 12px 18px; box-shadow: 0 2px 10px rgba(7, 9, 90, 0.03); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
        <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
            <div style="display: flex; align-items: center; gap: 6px;">
                <span style="width: 10px; height: 10px; border-radius: 50%; background: {{ $isMlAvailable ? '#059669' : '#d97706' }};"></span>
                <span style="font-size: 0.82rem; font-weight: 800; color: #07095a;">
                    {{ $isMlAvailable ? 'Rubix ML Regressor Active' : 'Phased Statistical Engine Active' }}
                </span>
            </div>
            <span style="color: #cbd5e1;">|</span>
            <span style="font-size: 0.80rem; color: #64748b;">
                @if($isMlAvailable && $mlMetadata)
                    Model v{{ $mlMetadata['version'] ?? '' }} (MAE: ±{{ $mlMetadata['mae'] ?? '0' }} days, Accuracy: {{ $mlMetadata['accuracy_rate'] ?? '0' }}%, Samples: {{ $mlMetadata['total_samples'] ?? '0' }})
                @else
                    Accumulated: <strong style="color: #07095a;">{{ $totalCompletedRecords }}</strong> / 15 completed records required for Rubix ML training.
                @endif
            </span>
        </div>

        <div style="display: flex; align-items: center; gap: 8px;">
            @if($totalCompletedRecords >= 15)
                <form action="{{ route('admin.documents.retrain-ml') }}" method="POST" style="margin: 0;" onsubmit="return confirm('Retrain the Rubix ML document processing regressor on current completed records?');">
                    @csrf
                    <button type="submit" class="btn btn-sm" style="background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; font-size: 0.76rem; font-weight: 800; border-radius: 8px; padding: 5px 12px; cursor: pointer; display: inline-flex; align-items: center; gap: 5px;">
                        <i data-lucide="cpu" style="width: 13px; height: 13px;"></i> Retrain Rubix ML
                    </button>
                </form>
            @endif
        </div>
    </div>

    {{-- 3. 6 Overview Statistics Cards --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px;">
        {{-- Total Requests --}}
        <div style="background: #ffffff; border-radius: 16px; padding: 18px 20px; border: 1px solid #e2e8f0; box-shadow: 0 4px 15px rgba(7, 9, 90, 0.03); display: flex; align-items: center; gap: 14px;">
            <div style="width: 46px; height: 46px; border-radius: 12px; background: rgba(7, 9, 90, 0.08); display: flex; align-items: center; justify-content: center; color: #07095a; flex-shrink: 0;">
                <i data-lucide="files" style="width: 22px; height: 22px;"></i>
            </div>
            <div>
                <div style="font-size: 1.6rem; font-weight: 900; color: #07095a; line-height: 1.1;">{{ number_format($totalCount) }}</div>
                <div style="font-size: 0.74rem; font-weight: 800; text-transform: uppercase; color: #64748b; letter-spacing: 0.04em;">Total Requests</div>
            </div>
        </div>

        {{-- Pending --}}
        <div style="background: #ffffff; border-radius: 16px; padding: 18px 20px; border: 1px solid #e2e8f0; box-shadow: 0 4px 15px rgba(7, 9, 90, 0.03); display: flex; align-items: center; gap: 14px;">
            <div style="width: 46px; height: 46px; border-radius: 12px; background: rgba(245, 159, 0, 0.12); display: flex; align-items: center; justify-content: center; color: #d97706; flex-shrink: 0;">
                <i data-lucide="clock" style="width: 22px; height: 22px;"></i>
            </div>
            <div>
                <div style="font-size: 1.6rem; font-weight: 900; color: #d97706; line-height: 1.1;">{{ number_format($pendingCount) }}</div>
                <div style="font-size: 0.74rem; font-weight: 800; text-transform: uppercase; color: #64748b; letter-spacing: 0.04em;">Pending Queue</div>
            </div>
        </div>

        {{-- Processing --}}
        <div style="background: #ffffff; border-radius: 16px; padding: 18px 20px; border: 1px solid #e2e8f0; box-shadow: 0 4px 15px rgba(7, 9, 90, 0.03); display: flex; align-items: center; gap: 14px;">
            <div style="width: 46px; height: 46px; border-radius: 12px; background: rgba(2, 132, 199, 0.12); display: flex; align-items: center; justify-content: center; color: #0284c7; flex-shrink: 0;">
                <i data-lucide="refresh-cw" style="width: 22px; height: 22px;"></i>
            </div>
            <div>
                <div style="font-size: 1.6rem; font-weight: 900; color: #0284c7; line-height: 1.1;">{{ number_format($processingCount) }}</div>
                <div style="font-size: 0.74rem; font-weight: 800; text-transform: uppercase; color: #64748b; letter-spacing: 0.04em;">Processing</div>
            </div>
        </div>

        {{-- Ready --}}
        <div style="background: #ffffff; border-radius: 16px; padding: 18px 20px; border: 1px solid #e2e8f0; box-shadow: 0 4px 15px rgba(7, 9, 90, 0.03); display: flex; align-items: center; gap: 14px;">
            <div style="width: 46px; height: 46px; border-radius: 12px; background: rgba(124, 58, 237, 0.12); display: flex; align-items: center; justify-content: center; color: #7c3aed; flex-shrink: 0;">
                <i data-lucide="package-check" style="width: 22px; height: 22px;"></i>
            </div>
            <div>
                <div style="font-size: 1.6rem; font-weight: 900; color: #7c3aed; line-height: 1.1;">{{ number_format($readyCount) }}</div>
                <div style="font-size: 0.74rem; font-weight: 800; text-transform: uppercase; color: #64748b; letter-spacing: 0.04em;">Ready for Claim</div>
            </div>
        </div>

        {{-- Released --}}
        <div style="background: #ffffff; border-radius: 16px; padding: 18px 20px; border: 1px solid #e2e8f0; box-shadow: 0 4px 15px rgba(7, 9, 90, 0.03); display: flex; align-items: center; gap: 14px;">
            <div style="width: 46px; height: 46px; border-radius: 12px; background: rgba(16, 185, 129, 0.12); display: flex; align-items: center; justify-content: center; color: #059669; flex-shrink: 0;">
                <i data-lucide="check-circle-2" style="width: 22px; height: 22px;"></i>
            </div>
            <div>
                <div style="font-size: 1.6rem; font-weight: 900; color: #059669; line-height: 1.1;">{{ number_format($releasedCount) }}</div>
                <div style="font-size: 0.74rem; font-weight: 800; text-transform: uppercase; color: #64748b; letter-spacing: 0.04em;">Released</div>
            </div>
        </div>

        {{-- Delayed Requests --}}
        <div style="background: #ffffff; border-radius: 16px; padding: 18px 20px; border: 1px solid {{ $delayedCount > 0 ? '#fca5a5' : '#e2e8f0' }}; box-shadow: 0 4px 15px rgba(7, 9, 90, 0.03); display: flex; align-items: center; gap: 14px; {{ $delayedCount > 0 ? 'background: #fff8f8;' : '' }}">
            <div style="width: 46px; height: 46px; border-radius: 12px; background: rgba(207, 7, 7, 0.12); display: flex; align-items: center; justify-content: center; color: #cf0707; flex-shrink: 0;">
                <i data-lucide="alert-triangle" style="width: 22px; height: 22px;"></i>
            </div>
            <div>
                <div style="font-size: 1.6rem; font-weight: 900; color: #cf0707; line-height: 1.1;">{{ number_format($delayedCount) }}</div>
                <div style="font-size: 0.74rem; font-weight: 800; text-transform: uppercase; color: #64748b; letter-spacing: 0.04em;">Delayed Requests</div>
            </div>
        </div>
    </div>

    {{-- 4. Filter Panel --}}
    <div style="background: #ffffff; border-radius: 16px; padding: 18px 22px; border: 1px solid #e2e8f0; box-shadow: 0 4px 15px rgba(7, 9, 90, 0.03);">
        <form action="{{ route('admin.documents.index') }}" method="GET" style="display: flex; gap: 14px; align-items: flex-end; flex-wrap: wrap; margin: 0;">
            <div style="flex: 1; min-width: 220px;">
                <label style="display: block; font-size: 0.76rem; font-weight: 800; color: #07095a; margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.03em;">
                    Search Tracking Number / Student
                </label>
                <div style="position: relative;">
                    <i data-lucide="search" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); width: 16px; height: 16px; color: #94a3b8;"></i>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="DOC-2026-..., student name, or LRN..." style="width: 100%; padding: 10px 12px 10px 38px; border: 1.5px solid #cbd5e1; border-radius: 10px; font-size: 0.88rem; outline: none; transition: border-color 0.2s;" onfocus="this.style.borderColor='#143a91'" onblur="this.style.borderColor='#cbd5e1'">
                </div>
            </div>

            <div style="width: 180px;">
                <label style="display: block; font-size: 0.76rem; font-weight: 800; color: #07095a; margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.03em;">
                    Filter by Status
                </label>
                <select name="status" style="width: 100%; padding: 10px 12px; border: 1.5px solid #cbd5e1; border-radius: 10px; font-size: 0.88rem; outline: none; background: #ffffff;">
                    <option value="">All Statuses</option>
                    <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="processing" {{ request('status') == 'processing' ? 'selected' : '' }}>Processing</option>
                    <option value="ready" {{ request('status') == 'ready' ? 'selected' : '' }}>Ready for Claim</option>
                    <option value="released" {{ request('status') == 'released' ? 'selected' : '' }}>Released</option>
                    <option value="delayed" {{ request('status') == 'delayed' ? 'selected' : '' }}>Delayed Only</option>
                    <option value="rejected" {{ request('status') == 'rejected' ? 'selected' : '' }}>Rejected</option>
                </select>
            </div>

            <div style="width: 220px;">
                <label style="display: block; font-size: 0.76rem; font-weight: 800; color: #07095a; margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.03em;">
                    Document Type
                </label>
                <select name="document_type_id" style="width: 100%; padding: 10px 12px; border: 1.5px solid #cbd5e1; border-radius: 10px; font-size: 0.88rem; outline: none; background: #ffffff;">
                    <option value="">All Document Types</option>
                    @foreach($documentTypes as $type)
                        <option value="{{ $type->id }}" {{ request('document_type_id') == $type->id ? 'selected' : '' }}>
                            {{ $type->name }}{{ !$type->is_active ? ' (Archived)' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div style="display: flex; gap: 8px;">
                <button type="submit" class="btn btn-navy" style="background: linear-gradient(135deg, #07095a 0%, #143a91 100%); color: #ffffff; border-radius: 10px; padding: 10px 18px; font-weight: 700; font-size: 0.86rem; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 6px;">
                    <i data-lucide="filter" style="width: 15px; height: 15px;"></i> Filter
                </button>
                @if(request()->hasAny(['search', 'status', 'document_type_id', 'date_from', 'date_to']))
                    <a href="{{ route('admin.documents.index') }}" class="btn" style="background: #f1f5f9; color: #475569; border-radius: 10px; padding: 10px 14px; font-weight: 700; font-size: 0.86rem; text-decoration: none; display: inline-flex; align-items: center; gap: 6px;">
                        <i data-lucide="x" style="width: 15px; height: 15px;"></i> Clear
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- 5. Main Document Requests Table Card --}}
    <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04); overflow: hidden;">
        <div style="padding: 20px 24px; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
            <div>
                <h3 style="margin: 0; color: #07095a; font-size: 1.15rem; font-weight: 800;">Fulfillment &amp; Prediction Queue</h3>
                <p style="margin: 3px 0 0 0; color: #64748b; font-size: 0.82rem;">Reference numbers, predictive dates, and chronological processing workflows</p>
            </div>
            <span style="background: #f8fafc; border: 1px solid #e2e8f0; color: #07095a; font-weight: 800; font-size: 0.78rem; padding: 4px 12px; border-radius: 20px;">
                {{ $requests->total() }} Record{{ $requests->total() == 1 ? '' : 's' }} Found
            </span>
        </div>

        @if($requests->count() > 0)
            <div class="desktop-table-view">
                <div class="dashboard-table-wrap" style="border: none; border-radius: 0; overflow-x: auto;">
                    <table style="width: 100%; text-align: left; border-collapse: separate; border-spacing: 0;">
                        <thead>
                            <tr style="background: #f8fafc;">
                                <th style="padding: 14px 16px;">Reference &amp; Date</th>
                                <th style="padding: 14px 16px;">Student</th>
                                <th style="padding: 14px 16px;">Document Type</th>
                                <th style="padding: 14px 16px;">Status</th>
                                <th style="padding: 14px 16px;">Predicted Turnaround</th>
                                <th style="padding: 14px 16px;">Claiming Dates</th>
                                <th style="padding: 14px 16px;">Fee</th>
                                <th style="padding: 14px 16px; text-align: right;">Fulfillment &amp; Timeline</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($requests as $request)
                            @php
                                $status = $request->status;
                                $statusStyles = [
                                    'pending' => ['bg' => '#fffbeb', 'color' => '#b45309', 'border' => '#fde68a', 'icon' => 'clock'],
                                    'processing' => ['bg' => '#f0f9ff', 'color' => '#0369a1', 'border' => '#bae6fd', 'icon' => 'refresh-cw'],
                                    'ready' => ['bg' => '#faf5ff', 'color' => '#7e22ce', 'border' => '#e9d5ff', 'icon' => 'package-check'],
                                    'released' => ['bg' => '#ecfdf5', 'color' => '#047857', 'border' => '#a7f3d0', 'icon' => 'check-circle-2'],
                                    'rejected' => ['bg' => '#fef2f2', 'color' => '#b91c1c', 'border' => '#fecaca', 'icon' => 'x-circle'],
                                ];
                                $curr = $statusStyles[$status] ?? ['bg' => '#f1f5f9', 'color' => '#475569', 'border' => '#cbd5e1', 'icon' => 'help-circle'];

                                $methodPills = [
                                    'RUBIX_ML_REGRESSION' => ['label' => 'Rubix ML', 'bg' => '#ecfdf5', 'color' => '#065f46', 'border' => '#a7f3d0'],
                                    'HISTORICAL' => ['label' => 'Historical Median', 'bg' => '#eff6ff', 'color' => '#1e40af', 'border' => '#bfdbfe'],
                                    'WORKLOAD_ADJUSTED' => ['label' => 'Workload Adjusted', 'bg' => '#fdf4ff', 'color' => '#86198f', 'border' => '#f5d0fe'],
                                    'BASELINE' => ['label' => 'Baseline', 'bg' => '#f8fafc', 'color' => '#475569', 'border' => '#e2e8f0'],
                                ];
                                $methodPill = $methodPills[$request->prediction_method] ?? $methodPills['BASELINE'];

                                $isDelayed = $request->isDelayed();
                            @endphp
                            <tr style="border-bottom: 1px solid #f1f5f9; transition: background 0.15s; {{ $isDelayed ? 'background: #fffdfd;' : '' }}">
                                {{-- Reference & Date --}}
                                <td style="padding: 14px 16px; vertical-align: middle;">
                                    <div style="display: flex; align-items: center; gap: 6px;">
                                        <span style="font-family: monospace; font-size: 0.78rem; font-weight: 800; background: #f1f5f9; color: #07095a; padding: 2px 7px; border-radius: 5px; border: 1px solid #cbd5e1;">
                                            {{ $request->tracking_number ?? 'DOC-' . $request->id }}
                                        </span>
                                    </div>
                                    <div style="font-weight: 700; color: #07095a; font-size: 0.84rem; margin-top: 4px;">
                                        {{ $request->created_at ? $request->created_at->format('M d, Y') : '—' }}
                                    </div>
                                    <div style="font-size: 0.72rem; color: #64748b;">
                                        {{ $request->created_at ? $request->created_at->format('h:i A') : '' }}
                                    </div>
                                </td>

                                {{-- Student Info --}}
                                <td style="padding: 14px 16px; vertical-align: middle;">
                                    <div style="font-weight: 800; color: #07095a; font-size: 0.90rem;">
                                        @if($request->student)
                                            <a href="{{ route('admin.students.show', $request->student) }}" style="color: inherit; text-decoration: none;">
                                                {{ $request->student->last_name }}, {{ $request->student->first_name }}
                                            </a>
                                        @else
                                            <span style="color: #94a3b8;">Unassigned Student</span>
                                        @endif
                                    </div>
                                    <div style="font-size: 0.75rem; color: #64748b; margin-top: 2px;">
                                        LRN: {{ $request->student->student_number ?? 'N/A' }} &bull; {{ $request->student->grade_level ?? 'Regular' }}
                                    </div>
                                </td>

                                {{-- Document Type & Quantity --}}
                                <td style="padding: 14px 16px; vertical-align: middle;">
                                    <div style="font-weight: 800; color: #07095a; font-size: 0.88rem;">
                                        {{ $request->documentType->name ?? 'Document' }}
                                    </div>
                                    <div style="font-size: 0.76rem; color: #64748b; margin-top: 2px;">
                                        Qty: <strong style="color: #07095a;">{{ $request->quantity }}</strong> copy &bull; {{ Str::limit($request->purpose ?: 'Official use', 26) }}
                                    </div>
                                </td>

                                {{-- Processing Status Badge --}}
                                <td style="padding: 14px 16px; vertical-align: middle;">
                                    <span style="display: inline-flex; align-items: center; gap: 5px; background: {{ $curr['bg'] }}; border: 1px solid {{ $curr['border'] }}; color: {{ $curr['color'] }}; font-weight: 800; font-size: 0.74rem; padding: 3px 10px; border-radius: 999px; text-transform: uppercase;">
                                        <i data-lucide="{{ $curr['icon'] }}" style="width: 12px; height: 12px;"></i>
                                        {{ $request->status }}
                                    </span>

                                    @if($isDelayed)
                                        <div style="margin-top: 4px;">
                                            <span style="display: inline-flex; align-items: center; gap: 4px; background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; font-size: 0.70rem; font-weight: 800; padding: 2px 7px; border-radius: 4px;">
                                                <i data-lucide="alert-triangle" style="width: 10px; height: 10px;"></i> Delayed
                                            </span>
                                        </div>
                                    @endif
                                </td>

                                {{-- Predicted Turnaround & Method --}}
                                <td style="padding: 14px 16px; vertical-align: middle;">
                                    <div style="font-weight: 800; color: #07095a; font-size: 0.86rem;">
                                        {{ $request->predicted_processing_days ? number_format($request->predicted_processing_days, 1) . ' working days' : ($request->documentType->processing_days . ' days (base)') }}
                                    </div>
                                    <div style="margin-top: 3px;">
                                        <span style="display: inline-block; background: {{ $methodPill['bg'] }}; color: {{ $methodPill['color'] }}; border: 1px solid {{ $methodPill['border'] }}; font-size: 0.68rem; font-weight: 800; padding: 1px 6px; border-radius: 4px;">
                                            {{ $methodPill['label'] }}
                                        </span>
                                    </div>
                                </td>

                                {{-- Claiming Dates: Estimated vs Admin Adjusted --}}
                                <td style="padding: 14px 16px; vertical-align: middle;">
                                    {{-- Estimated / Predicted Date --}}
                                    <div style="font-size: 0.76rem; color: #64748b;">
                                        Estimated: <strong style="color: #07095a;">{{ $request->predicted_claim_date ? $request->predicted_claim_date->format('M d, Y') : ($request->appointment_date ? $request->appointment_date->format('M d, Y') : '—') }}</strong>
                                    </div>

                                    {{-- Admin Adjusted Claim Date --}}
                                    @if($request->admin_claim_date)
                                        <div style="margin-top: 3px; display: inline-flex; align-items: center; gap: 4px; background: #ecfdf5; border: 1px solid #a7f3d0; padding: 2px 7px; border-radius: 4px; font-size: 0.72rem; color: #047857; font-weight: 800;" title="Official Date Overridden by Admin">
                                            <i data-lucide="check-check" style="width: 11px; height: 11px;"></i>
                                            <span>Official: {{ $request->admin_claim_date->format('M d, Y') }}</span>
                                        </div>
                                    @endif

                                    @if($request->released_at)
                                        <div style="font-size: 0.72rem; color: #059669; font-weight: 700; margin-top: 2px;">
                                            Released: {{ $request->released_at->format('M d, Y') }}
                                        </div>
                                    @endif
                                </td>

                                {{-- Fee & Payment --}}
                                <td style="padding: 14px 16px; vertical-align: middle;">
                                    <div style="font-weight: 900; font-size: 0.92rem; color: #07095a;">
                                        ₱ {{ number_format($request->fee_amount, 2) }}
                                    </div>
                                    <div style="margin-top: 4px; display: flex; flex-direction: column; gap: 3px; align-items: flex-start;">
                                        @if($request->is_paid)
                                            <span style="display: inline-flex; align-items: center; gap: 3px; background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; font-size: 0.68rem; font-weight: 800; padding: 2px 7px; border-radius: 999px;">
                                                <i data-lucide="check" style="width: 10px; height: 10px;"></i>
                                                Paid {{ $request->payment?->or_number ? '• OR #' . $request->payment->or_number : '' }}
                                            </span>
                                        @elseif((float) $request->fee_amount <= 0)
                                            <span style="display: inline-flex; align-items: center; gap: 3px; background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; font-size: 0.68rem; font-weight: 800; padding: 2px 7px; border-radius: 999px;">
                                                Fee Exempt
                                            </span>
                                        @else
                                            <span style="display: inline-flex; align-items: center; gap: 3px; background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; font-size: 0.68rem; font-weight: 800; padding: 2px 7px; border-radius: 999px;">
                                                <i data-lucide="alert-circle" style="width: 10px; height: 10px;"></i> Unpaid (Cashier)
                                            </span>
                                        @endif
                                    </div>
                                </td>

                                {{-- Fulfillment Actions & Interactive Details --}}
                                <td style="padding: 14px 16px; vertical-align: middle; text-align: right;">
                                    <div style="display: flex; flex-direction: column; align-items: flex-end; gap: 6px;">
                                        {{-- Quick Status & Official Claim Date Form (No manual Paid toggle; Cashier settles payment) --}}
                                        <form action="{{ route('admin.documents.update', $request) }}" method="POST" style="display: flex; gap: 4px; align-items: center; margin: 0; flex-wrap: wrap; justify-content: flex-end;">
                                            @csrf
                                            @method('PUT')
                                            <select name="status" title="Fulfillment Status" style="padding: 5px 8px; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 0.74rem; font-weight: 700; color: #07095a; background: #ffffff; outline: none;">
                                                <option value="pending" {{ $request->status == 'pending' ? 'selected' : '' }}>Pending</option>
                                                <option value="processing" {{ $request->status == 'processing' ? 'selected' : '' }}>Processing</option>
                                                <option value="ready" {{ $request->status == 'ready' ? 'selected' : '' }}>Ready</option>
                                                <option value="released" {{ $request->status == 'released' ? 'selected' : '' }}>Released</option>
                                                <option value="rejected" {{ $request->status == 'rejected' ? 'selected' : '' }}>Rejected</option>
                                            </select>

                                            <input type="date" name="admin_claim_date" value="{{ $request->admin_claim_date?->format('Y-m-d') ?? $request->predicted_claim_date?->format('Y-m-d') ?? $request->appointment_date?->format('Y-m-d') }}" title="Set Official Claim Date" style="padding: 4px 6px; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 0.72rem; font-weight: 700; color: #07095a; background: #ffffff; outline: none; width: 112px;">

                                            <button type="submit" class="btn btn-navy btn-sm" style="padding: 5px 10px; font-size: 0.74rem; border-radius: 8px; font-weight: 700;" title="Save Status &amp; Claim Date">
                                                Save
                                            </button>
                                        </form>

                                        {{-- Action Buttons --}}
                                        <div style="display: flex; align-items: center; gap: 5px; flex-wrap: wrap; justify-content: flex-end;">
                                            <a href="{{ route('admin.documents.show', $request) }}" style="font-size: 0.72rem; color: #07095a; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 3px; background: #ffffff; border: 1px solid #cbd5e1; padding: 3px 8px; border-radius: 6px;">
                                                Details
                                            </a>

                                            <button type="button" class="btn btn-sm" style="font-size: 0.72rem; color: #07095a; background: #f1f5f9; border: 1px solid #cbd5e1; padding: 3px 8px; border-radius: 6px; cursor: pointer; display: inline-flex; align-items: center; gap: 4px; font-weight: 700;" onclick="openTimelineModal({{ json_encode([
                                                'tracking_number' => $request->tracking_number ?? 'DOC-' . $request->id,
                                                'student_name' => $request->student ? ($request->student->first_name . ' ' . $request->student->last_name) : 'Student',
                                                'document_type' => $request->documentType->name ?? 'Document',
                                                'quantity' => $request->quantity,
                                                'purpose' => $request->purpose ?: 'Official use',
                                                'status' => ucfirst($request->status),
                                                'created_at' => $request->created_at ? $request->created_at->format('M d, Y h:i A') : '—',
                                                'processing_started_at' => $request->processing_started_at ? $request->processing_started_at->format('M d, Y h:i A') : 'Pending',
                                                'ready_at' => $request->ready_at ? $request->ready_at->format('M d, Y h:i A') : 'Not ready',
                                                'released_at' => $request->released_at ? $request->released_at->format('M d, Y h:i A') : 'Not released',
                                                'predicted_days' => $request->predicted_processing_days ? number_format($request->predicted_processing_days, 1) : ($request->documentType->processing_days ?? '—'),
                                                'predicted_claim_date' => $request->predicted_claim_date ? $request->predicted_claim_date->format('M d, Y') : '—',
                                                'admin_claim_date' => $request->admin_claim_date ? $request->admin_claim_date->format('M d, Y') : null,
                                                'prediction_method' => $methodPill['label'],
                                                'override_reason' => $request->prediction_override_reason,
                                                'delay_reason' => $request->delay_reason,
                                                'is_delayed' => $isDelayed,
                                            ]) }})">
                                                <i data-lucide="clock" style="width: 12px; height: 12px;"></i> Timeline
                                            </button>

                                            @if(!$request->is_paid && (float) $request->fee_amount > 0 && $request->status !== 'rejected' && $request->student)
                                                <a href="{{ route('admin.payments.create', ['student_id' => $request->student_id, 'document_request_id' => $request->id]) }}" style="font-size: 0.72rem; color: #071764; font-weight: 800; text-decoration: none; display: inline-flex; align-items: center; gap: 3px; background: #fef9c3; border: 1px solid #f4d03f; padding: 3px 8px; border-radius: 6px;">
                                                    <i data-lucide="banknote" style="width: 12px; height: 12px;"></i> Encode Payment
                                                </a>
                                            @endif

                                            @if($request->isPrintable())
                                                <a href="{{ route('admin.reports.documents.print', $request) }}" target="_blank" style="font-size: 0.72rem; color: #059669; font-weight: 800; text-decoration: none; display: inline-flex; align-items: center; gap: 3px; background: #ecfdf5; border: 1px solid #a7f3d0; padding: 3px 8px; border-radius: 6px;">
                                                    <i data-lucide="printer" style="width: 12px; height: 12px;"></i> Print
                                                </a>
                                            @endif

                                            <form action="{{ route('admin.documents.destroy', $request) }}" method="POST" onsubmit="return confirm('Permanently delete this document request?');" style="margin: 0; display: inline;">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" style="font-size: 0.72rem; color: #cf0707; font-weight: 700; background: #fff1f2; border: 1px solid #fecdd3; padding: 3px 6px; border-radius: 6px; cursor: pointer; display: inline-flex; align-items: center;" title="Delete Record">
                                                    <i data-lucide="trash-2" style="width: 12px; height: 12px;"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Mobile Cards View (< 768px) --}}
            <div class="mobile-cards-view" style="padding: 14px; display: none;">
                @foreach($requests as $request)
                <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px; margin-bottom: 12px;">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 8px;">
                        <span style="font-family: monospace; font-size: 0.76rem; font-weight: 800; background: #f1f5f9; padding: 2px 6px; border-radius: 4px;">
                            {{ $request->tracking_number ?? 'DOC-' . $request->id }}
                        </span>
                        <span style="font-size: 0.72rem; font-weight: 800; text-transform: uppercase;">
                            {{ $request->status }} &bull; {{ $request->is_paid ? 'Paid' : 'Unpaid' }}
                        </span>
                    </div>
                    <div style="font-weight: 800; color: #07095a; font-size: 0.90rem;">
                        {{ $request->student ? ($request->student->last_name . ', ' . $request->student->first_name) : 'Student' }}
                    </div>
                    <div style="font-size: 0.78rem; color: #475569; margin: 4px 0;">
                        {{ $request->documentType->name ?? 'Document' }} (Qty: {{ $request->quantity }})
                    </div>
                    <div style="font-size: 0.76rem; color: #64748b; margin-bottom: 8px;">
                        Estimated Claim: <strong style="color: #07095a;">{{ $request->predicted_claim_date ? $request->predicted_claim_date->format('M d, Y') : ($request->appointment_date ? $request->appointment_date->format('M d, Y') : '—') }}</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center; padding-top: 8px; border-top: 1px solid #f1f5f9; gap: 6px; flex-wrap: wrap;">
                        <span style="font-weight: 900; color: #07095a;">₱ {{ number_format($request->fee_amount, 2) }}</span>
                        <div style="display: flex; gap: 6px; align-items: center;">
                            @if(!$request->is_paid && (float) $request->fee_amount > 0 && $request->status !== 'rejected' && $request->student)
                                <a href="{{ route('admin.payments.create', ['student_id' => $request->student_id, 'document_request_id' => $request->id]) }}" class="btn btn-sm" style="background: #fef9c3; color: #071764; border: 1px solid #f4d03f; font-weight: 800; display: inline-flex; align-items: center; gap: 4px;">
                                    <i data-lucide="banknote" style="width: 12px; height: 12px;"></i> Encode Payment
                                </a>
                            @endif
                            @if($request->isPrintable())
                                <a href="{{ route('admin.reports.documents.print', $request) }}" target="_blank" class="btn btn-sm" style="background: #ecfdf5; color: #059669; border: 1px solid #a7f3d0; font-weight: 800;">Print</a>
                            @endif
                            <a href="{{ route('admin.documents.show', $request) }}" class="btn btn-sm btn-navy">Details</a>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>

            <div style="padding: 16px 20px; border-top: 1px solid #f1f5f9;">
                {{ $requests->links() }}
            </div>
        @else
            <div style="padding: 50px 20px; text-align: center;">
                <div style="width: 56px; height: 56px; border-radius: 50%; background: #f1f5f9; display: inline-flex; align-items: center; justify-content: center; color: #94a3b8; margin-bottom: 12px;">
                    <i data-lucide="file-question" style="width: 28px; height: 28px;"></i>
                </div>
                <h4 style="font-size: 1.05rem; font-weight: 800; color: #07095a; margin: 0 0 4px 0;">No Document Requests Found</h4>
                <p style="font-size: 0.85rem; color: #64748b; margin: 0;">Try adjusting your search criteria or status filter.</p>
            </div>
        @endif
    </div>

</div>

{{-- ── 6. Chronological Processing Timeline Modal ── --}}
<div id="timelineModal" style="display: none; position: fixed; inset: 0; z-index: 9999; background: rgba(7, 9, 90, 0.45); backdrop-filter: blur(4px); align-items: center; justify-content: center; padding: 20px;">
    <div style="background: #ffffff; border-radius: 18px; max-width: 620px; width: 100%; box-shadow: 0 20px 40px rgba(7, 9, 90, 0.2); overflow: hidden; max-height: 90vh; display: flex; flex-direction: column;">
        <div style="padding: 18px 24px; background: linear-gradient(135deg, #07095a 0%, #143a91 100%); color: #ffffff; display: flex; justify-content: space-between; align-items: center;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <i data-lucide="git-commit" style="width: 20px; height: 20px; color: #ffde1b;"></i>
                <div>
                    <h3 style="margin: 0; font-size: 1.1rem; font-weight: 900; color: #ffffff;" id="modalTrackingTitle">Request Timeline</h3>
                    <p style="margin: 2px 0 0 0; font-size: 0.78rem; color: rgba(255,255,255,0.8);" id="modalStudentSubtitle">Student Details</p>
                </div>
            </div>
            <button type="button" onclick="document.getElementById('timelineModal').style.display='none'" style="background: transparent; border: none; color: #ffffff; font-size: 1.5rem; cursor: pointer; line-height: 1;">&times;</button>
        </div>

        <div style="padding: 22px 24px; overflow-y: auto;">
            {{-- Prediction Overview Card --}}
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 16px; margin-bottom: 22px;">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div>
                        <span style="font-size: 0.72rem; font-weight: 800; text-transform: uppercase; color: #64748b;">Predicted Turnaround</span>
                        <div style="font-size: 0.95rem; font-weight: 900; color: #07095a;" id="modalPredictedDays">—</div>
                    </div>
                    <div>
                        <span style="font-size: 0.72rem; font-weight: 800; text-transform: uppercase; color: #64748b;">Prediction Method</span>
                        <div style="font-size: 0.88rem; font-weight: 800; color: #0284c7;" id="modalPredictionMethod">—</div>
                    </div>
                    <div>
                        <span style="font-size: 0.72rem; font-weight: 800; text-transform: uppercase; color: #64748b;">Estimated Claim Date</span>
                        <div style="font-size: 0.90rem; font-weight: 800; color: #07095a;" id="modalPredictedClaim">—</div>
                    </div>
                    <div>
                        <span style="font-size: 0.72rem; font-weight: 800; text-transform: uppercase; color: #64748b;">Official Claim Date</span>
                        <div style="font-size: 0.90rem; font-weight: 800; color: #059669;" id="modalAdminClaim">Not Overridden</div>
                    </div>
                </div>

                <div id="modalOverrideSection" style="margin-top: 10px; pt-2; border-top: 1px solid #e2e8f0; display: none;">
                    <span style="font-size: 0.72rem; font-weight: 800; color: #047857;">Admin Override Reason:</span>
                    <p style="margin: 2px 0 0 0; font-size: 0.80rem; color: #334155;" id="modalOverrideReason">—</p>
                </div>

                <div id="modalDelaySection" style="margin-top: 10px; pt-2; border-top: 1px solid #fecaca; display: none;">
                    <span style="font-size: 0.72rem; font-weight: 800; color: #b91c1c;">Delay Reason Note:</span>
                    <p style="margin: 2px 0 0 0; font-size: 0.80rem; color: #991b1b;" id="modalDelayReason">—</p>
                </div>
            </div>

            {{-- 4-Step Chronological Processing Stepper --}}
            <h4 style="font-size: 0.85rem; font-weight: 800; text-transform: uppercase; color: #07095a; margin: 0 0 16px 0; letter-spacing: 0.04em;">Processing Timeline</h4>
            <div style="position: relative; padding-left: 30px; display: flex; flex-direction: column; gap: 20px;">
                {{-- Vertical Line --}}
                <div style="position: absolute; left: 11px; top: 8px; bottom: 8px; width: 2px; background: #e2e8f0;"></div>

                {{-- Step 1: Request Submitted --}}
                <div style="position: relative;">
                    <div style="position: absolute; left: -30px; top: 0; width: 24px; height: 24px; border-radius: 50%; background: #07095a; color: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 0.72rem; font-weight: 900;">
                        1
                    </div>
                    <div style="font-weight: 800; color: #07095a; font-size: 0.88rem;">Request Submitted</div>
                    <div style="font-size: 0.76rem; color: #64748b;" id="modalStep1Time">—</div>
                    <div style="font-size: 0.76rem; color: #334155; margin-top: 2px;">Initial entry logged into fulfillment system</div>
                </div>

                {{-- Step 2: Processing Started --}}
                <div style="position: relative;">
                    <div style="position: absolute; left: -30px; top: 0; width: 24px; height: 24px; border-radius: 50%; background: #0284c7; color: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 0.72rem; font-weight: 900;">
                        2
                    </div>
                    <div style="font-weight: 800; color: #07095a; font-size: 0.88rem;">Processing Started</div>
                    <div style="font-size: 0.76rem; color: #64748b;" id="modalStep2Time">—</div>
                    <div style="font-size: 0.76rem; color: #334155; margin-top: 2px;">Registrar commenced official record verification &amp; seal preparation</div>
                </div>

                {{-- Step 3: Document Ready --}}
                <div style="position: relative;">
                    <div style="position: absolute; left: -30px; top: 0; width: 24px; height: 24px; border-radius: 50%; background: #7c3aed; color: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 0.72rem; font-weight: 900;">
                        3
                    </div>
                    <div style="font-weight: 800; color: #07095a; font-size: 0.88rem;">Document Ready for Pickup</div>
                    <div style="font-size: 0.76rem; color: #64748b;" id="modalStep3Time">—</div>
                    <div style="font-size: 0.76rem; color: #334155; margin-top: 2px;">Printed, authenticated, and staged at registrar physical claiming desk</div>
                </div>

                {{-- Step 4: Released --}}
                <div style="position: relative;">
                    <div style="position: absolute; left: -30px; top: 0; width: 24px; height: 24px; border-radius: 50%; background: #059669; color: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 0.72rem; font-weight: 900;">
                        4
                    </div>
                    <div style="font-weight: 800; color: #07095a; font-size: 0.88rem;">Released to Parent / Student</div>
                    <div style="font-size: 0.76rem; color: #64748b;" id="modalStep4Time">—</div>
                    <div style="font-size: 0.76rem; color: #334155; margin-top: 2px;">Officially handed over with verified acknowledgment</div>
                </div>
            </div>
        </div>

        <div style="padding: 14px 24px; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end;">
            <button type="button" class="btn btn-navy btn-sm" onclick="document.getElementById('timelineModal').style.display='none'">
                Close Timeline
            </button>
        </div>
    </div>
</div>

{{-- ── 7. Document Type Capacity Configuration Modal ── --}}
<div id="capacityConfigModal" style="display: none; position: fixed; inset: 0; z-index: 9999; background: rgba(7, 9, 90, 0.45); backdrop-filter: blur(4px); align-items: center; justify-content: center; padding: 20px;">
    <div style="background: #ffffff; border-radius: 18px; max-width: 900px; width: 100%; box-shadow: 0 20px 40px rgba(7, 9, 90, 0.2); overflow: hidden; max-height: 90vh; display: flex; flex-direction: column;">
        <div style="padding: 18px 24px; background: linear-gradient(135deg, #07095a 0%, #143a91 100%); color: #ffffff; display: flex; justify-content: space-between; align-items: center;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <i data-lucide="sliders" style="width: 20px; height: 20px; color: #ffde1b;"></i>
                <div>
                    <h3 style="margin: 0; font-size: 1.15rem; font-weight: 900; color: #ffffff;">Document Fees, Processing Capacity &amp; Turnaround</h3>
                    <p style="margin: 2px 0 0 0; font-size: 0.78rem; color: rgba(255,255,255,0.8);">Add, update, or retire official document types — synced automatically across Parent, Student, Cashier &amp; Analytics modules</p>
                </div>
            </div>
            <button type="button" onclick="document.getElementById('capacityConfigModal').style.display='none'" style="background: transparent; border: none; color: #ffffff; font-size: 1.5rem; cursor: pointer; line-height: 1;">&times;</button>
        </div>

        <div style="padding: 22px 24px; overflow-y: auto;">
            <div style="background: #f0f9ff; border: 1px solid #bae6fd; border-radius: 10px; padding: 12px 14px; margin-bottom: 16px; font-size: 0.80rem; color: #0369a1; line-height: 1.45;">
                <strong>Fees, Capacity &amp; Module Sync:</strong> Adding or updating a document type synchronizes immediately with the Parent Portal, Student Portal, Cashier Billing, and Predictive Analytics. Deleting a document with existing historical requests safely archives it so past Official Receipts and records remain intact.
            </div>

            {{-- Add New Document Type Form Card --}}
            <form action="{{ route('admin.documents.types.store') }}" method="POST" style="background: #f8fafc; border: 1.5px dashed #94a3b8; border-radius: 12px; padding: 14px 18px; margin-bottom: 18px;">
                @csrf
                <div style="display: flex; align-items: center; gap: 6px; margin-bottom: 10px; font-size: 0.80rem; font-weight: 900; color: #07095a; text-transform: uppercase; letter-spacing: 0.03em;">
                    <i data-lucide="plus-circle" style="width: 15px; height: 15px; color: #143a91;"></i>
                    <span>Add New Document Type</span>
                </div>
                <div style="display: flex; align-items: flex-end; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
                    <div style="flex: 1.3; min-width: 190px;">
                        <label style="display: block; font-size: 0.70rem; font-weight: 800; color: #475569; text-transform: uppercase; margin-bottom: 3px;">Document Name *</label>
                        <input type="text" name="name" placeholder="e.g. Honorable Dismissal / Transfer" maxlength="120" required style="width: 100%; padding: 6px 10px; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 0.82rem; font-weight: 700; color: #07095a; background: #ffffff;">
                    </div>

                    <div style="flex: 1.4; min-width: 190px;">
                        <label style="display: block; font-size: 0.70rem; font-weight: 800; color: #475569; text-transform: uppercase; margin-bottom: 3px;">Portal Description (Optional)</label>
                        <input type="text" name="description" placeholder="Short note shown in Parent & Student portals" maxlength="500" style="width: 100%; padding: 6px 10px; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 0.80rem; color: #334155; background: #ffffff;">
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.70rem; font-weight: 800; color: #475569; text-transform: uppercase; margin-bottom: 3px;">Default Fee (₱)</label>
                        <input type="number" name="fee_amount" value="50.00" step="0.01" min="0" max="99999.99" required style="width: 95px; padding: 6px 8px; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 0.82rem; font-weight: 700; color: #07095a; background: #ffffff;">
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.70rem; font-weight: 800; color: #475569; text-transform: uppercase; margin-bottom: 3px;">Base Days</label>
                        <input type="number" name="processing_days" value="3" min="1" max="60" required style="width: 72px; padding: 6px 8px; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 0.82rem; font-weight: 700; color: #07095a; background: #ffffff;">
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.70rem; font-weight: 800; color: #475569; text-transform: uppercase; margin-bottom: 3px;">Daily Capacity</label>
                        <input type="number" name="daily_capacity" value="5" min="1" max="100" placeholder="Unlimited" style="width: 82px; padding: 6px 8px; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 0.82rem; font-weight: 700; color: #07095a; background: #ffffff;">
                    </div>

                    <div style="padding-bottom: 5px;">
                        <label style="font-size: 0.74rem; font-weight: 700; color: #475569; display: flex; align-items: center; gap: 4px; cursor: pointer;">
                            <input type="checkbox" name="workload_adjustment_enabled" value="1" checked>
                            Queue Delay
                        </label>
                    </div>

                    <div>
                        <button type="submit" class="btn btn-navy btn-sm" style="padding: 7px 14px; font-weight: 800; font-size: 0.78rem; display: inline-flex; align-items: center; gap: 5px;">
                            <i data-lucide="plus" style="width: 14px; height: 14px;"></i> Add Document
                        </button>
                    </div>
                </div>
            </form>

            <div style="display: flex; flex-direction: column; gap: 14px;">
                @foreach($documentTypes as $type)
                @php
                    $reqCount = (int) ($type->document_requests_count ?? 0);
                @endphp
                <div style="background: {{ $type->is_active ? '#ffffff' : '#f8fafc' }}; border: 1px solid {{ $type->is_active ? '#e2e8f0' : '#cbd5e1' }}; border-radius: 12px; padding: 14px 18px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
                    <form action="{{ route('admin.documents.types.update', $type) }}" method="POST" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; flex: 1; margin: 0;">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="is_active_present" value="1">

                        <div style="flex: 1; min-width: 210px;">
                            <div style="display: flex; align-items: center; gap: 6px; margin-bottom: 4px; flex-wrap: wrap;">
                                <input type="text" name="name" value="{{ $type->name }}" required maxlength="120" style="font-weight: 800; color: #07095a; font-size: 0.90rem; border: 1px solid transparent; border-radius: 6px; padding: 2px 6px; margin-left: -6px; background: transparent; width: 210px;" onfocus="this.style.borderColor='#cbd5e1';this.style.background='#ffffff';" onblur="this.style.borderColor='transparent';this.style.background='transparent';" title="Click to rename document type">
                                @if($type->is_active)
                                    <span style="background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; font-size: 0.65rem; font-weight: 800; padding: 1px 7px; border-radius: 999px; text-transform: uppercase;">Active</span>
                                @else
                                    <span style="background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; font-size: 0.65rem; font-weight: 800; padding: 1px 7px; border-radius: 999px; text-transform: uppercase;">Archived</span>
                                @endif
                                <span style="font-size: 0.68rem; color: #64748b; font-weight: 700;">({{ $reqCount }} {{ Str::plural('req', $reqCount) }})</span>
                            </div>
                            <div style="font-size: 0.74rem; color: #64748b;">Current Catalog Fee: ₱{{ number_format($type->fee_amount, 2) }}</div>
                            <input type="text" name="description" value="{{ $type->description }}" placeholder="Optional portal description..." maxlength="500" style="margin-top: 4px; width: 100%; max-width: 280px; padding: 3px 7px; border: 1px dashed #cbd5e1; border-radius: 6px; font-size: 0.72rem; color: #475569; background: #ffffff;">
                        </div>

                        <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                            <div>
                                <label style="display: block; font-size: 0.70rem; font-weight: 800; color: #64748b; text-transform: uppercase;">Default Fee (₱)</label>
                                <input type="number" name="fee_amount" value="{{ number_format((float) $type->fee_amount, 2, '.', '') }}" step="0.01" min="0" max="99999.99" required style="width: 100px; padding: 6px 8px; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 0.82rem; font-weight: 700; color: #07095a;">
                            </div>

                            <div>
                                <label style="display: block; font-size: 0.70rem; font-weight: 800; color: #64748b; text-transform: uppercase;">Base Days</label>
                                <input type="number" name="processing_days" value="{{ $type->processing_days }}" min="1" max="60" required style="width: 72px; padding: 6px 8px; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 0.82rem; font-weight: 700; color: #07095a;">
                            </div>

                            <div>
                                <label style="display: block; font-size: 0.70rem; font-weight: 800; color: #64748b; text-transform: uppercase;">Daily Capacity</label>
                                <input type="number" name="daily_capacity" value="{{ $type->daily_capacity }}" min="1" max="100" placeholder="Unlimited" style="width: 82px; padding: 6px 8px; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 0.82rem; font-weight: 700; color: #07095a;">
                            </div>

                            <div style="padding-top: 12px; display: flex; flex-direction: column; gap: 3px;">
                                <label style="font-size: 0.72rem; font-weight: 700; color: #475569; display: flex; align-items: center; gap: 4px; cursor: pointer;">
                                    <input type="checkbox" name="workload_adjustment_enabled" value="1" {{ $type->workload_adjustment_enabled ? 'checked' : '' }}>
                                    Queue Delay
                                </label>
                                <label style="font-size: 0.72rem; font-weight: 700; color: #047857; display: flex; align-items: center; gap: 4px; cursor: pointer;" title="Show in Parent and Student portals">
                                    <input type="checkbox" name="is_active" value="1" {{ $type->is_active ? 'checked' : '' }}>
                                    Active in Portals
                                </label>
                            </div>

                            <div style="padding-top: 14px;">
                                <button type="submit" class="btn btn-navy btn-sm" style="padding: 6px 12px; font-weight: 700; font-size: 0.78rem;">
                                    Update
                                </button>
                            </div>
                        </div>
                    </form>

                    <form action="{{ route('admin.documents.types.destroy', $type) }}" method="POST" style="margin: 0; padding-top: 14px;" data-confirm="{{ $reqCount > 0 ? "Archive '{$type->name}'? It has {$reqCount} historical request(s), so it will be hidden from new Parent/Student requests while keeping past records intact." : "Permanently delete '{$type->name}' from the document catalog?" }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" title="{{ $reqCount > 0 ? 'Archive Document Type (Has Historical Requests)' : 'Delete Document Type' }}" style="background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; border-radius: 8px; padding: 6px 10px; font-size: 0.76rem; font-weight: 800; cursor: pointer; display: inline-flex; align-items: center; gap: 4px;">
                            <i data-lucide="trash-2" style="width: 14px; height: 14px;"></i>
                            <span>{{ $reqCount > 0 ? 'Archive' : 'Delete' }}</span>
                        </button>
                    </form>
                </div>
                @endforeach
            </div>
        </div>

        <div style="padding: 14px 24px; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end;">
            <button type="button" class="btn btn-navy btn-sm" onclick="document.getElementById('capacityConfigModal').style.display='none'">
                Done
            </button>
        </div>
    </div>
</div>

<script @nonce>
function openTimelineModal(data) {
    document.getElementById('modalTrackingTitle').textContent = 'Tracking #' + data.tracking_number;
    document.getElementById('modalStudentSubtitle').textContent = data.student_name + ' • ' + data.document_type + ' (Qty: ' + data.quantity + ')';
    
    document.getElementById('modalPredictedDays').textContent = data.predicted_days + ' working days';
    document.getElementById('modalPredictionMethod').textContent = data.prediction_method;
    document.getElementById('modalPredictedClaim').textContent = data.predicted_claim_date;
    
    const adminClaimElem = document.getElementById('modalAdminClaim');
    const overrideSection = document.getElementById('modalOverrideSection');
    if (data.admin_claim_date) {
        adminClaimElem.textContent = data.admin_claim_date;
        adminClaimElem.style.color = '#059669';
        if (data.override_reason) {
            document.getElementById('modalOverrideReason').textContent = data.override_reason;
            overrideSection.style.display = 'block';
        } else {
            overrideSection.style.display = 'none';
        }
    } else {
        adminClaimElem.textContent = 'None (Standard Schedule)';
        adminClaimElem.style.color = '#64748b';
        overrideSection.style.display = 'none';
    }

    const delaySection = document.getElementById('modalDelaySection');
    if (data.delay_reason) {
        document.getElementById('modalDelayReason').textContent = data.delay_reason;
        delaySection.style.display = 'block';
    } else {
        delaySection.style.display = 'none';
    }

    document.getElementById('modalStep1Time').textContent = data.created_at;
    document.getElementById('modalStep2Time').textContent = data.processing_started_at;
    document.getElementById('modalStep3Time').textContent = data.ready_at;
    document.getElementById('modalStep4Time').textContent = data.released_at;

    document.getElementById('timelineModal').style.display = 'flex';
}
</script>
@endsection
