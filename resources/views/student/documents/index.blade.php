@extends('layouts.dashboard')

@section('title', 'Document Requests - Student Portal')
@section('page_title', 'Document Requests')

@section('content')
@php
    $hasAdminClaimDate = !empty($latestRequest?->admin_claim_date);
    $claimDate = $latestRequest?->effective_claim_date
        ?? ($latestRequest ? $latestRequest->created_at->copy()->addDays($latestRequest->documentType?->processing_days ?? 3) : null);
    $activeStatus = $latestRequest?->status ?? 'pending';
    $statusSteps = [
        ['key' => 'pending', 'label' => 'Pending Request', 'note' => 'Submitted and awaiting registrar review.'],
        ['key' => 'processing', 'label' => 'In Processing', 'note' => 'The document is currently being prepared and verified.'],
        ['key' => 'ready', 'label' => 'Ready for Pickup', 'note' => 'Your document is printed and available at the Registrar office.'],
    ];
    $statusIndex = ['pending' => 0, 'processing' => 1, 'ready' => 2, 'released' => 2, 'rejected' => 0][$activeStatus] ?? 0;
@endphp
<div style="margin-bottom: 14px;">
    <a href="{{ route('student.dashboard') }}" class="portal-back-btn">
        <i data-lucide="arrow-left"></i>
        <span>Back to Dashboard</span>
    </a>
</div>

<div class="doc-request-page">
    <div class="doc-page-heading" style="display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; flex-wrap: wrap;">
        <div>
            <h1>Document Requests</h1>
            <p>Track your official school document requests, processing status, and pickup schedules.</p>
        </div>

        @if($student)
            <div class="doc-student-meta">
                <span class="doc-student-badge">
                    <i data-lucide="user"></i>
                    {{ $student->full_name }}
                </span>
                <span class="doc-student-badge">
                    <i data-lucide="hash"></i>
                    {{ $student->student_number }}
                </span>
                <span class="doc-student-badge">
                    <i data-lucide="graduation-cap"></i>
                    {{ $student->grade_level }}
                </span>
            </div>
        @endif
    </div>

    {{-- Official Policy Notice --}}
    <div class="doc-policy-alert">
        <div class="doc-policy-icon">
            <i data-lucide="info"></i>
        </div>
        <div class="doc-policy-content">
            <h4>Official Document Request Policy</h4>
            <p>
                Official academic records (e.g., Form 137, Certificate of Good Moral, Certificate of Enrollment) must be submitted by your <strong>parent or legal guardian</strong> through the <strong>Parent Portal</strong>, or processed in person at the <strong>Registrar's Office</strong>. You can view real-time tracking updates, processing status, and claim schedules below.
            </p>
        </div>
    </div>

    @if($latestRequest)
        <div class="doc-view-grid">
            {{-- Status & Timeline Tracker --}}
            <section class="doc-status-card">
                <div class="active-request-header">
                    <div>
                        <span style="display: inline-block; font-size: 0.72rem; font-weight: 800; text-transform: uppercase; color: #2563eb; background: #eff6ff; padding: 2px 8px; border-radius: 4px; margin-bottom: 6px;">
                            Latest Active Request
                        </span>
                        <h3>{{ $latestRequest->documentType->name ?? 'Document Request' }}</h3>
                        <p>Requested on {{ $latestRequest->created_at->format('F d, Y \a\t g:i A') }} @if($latestRequest->quantity > 1) &bull; Qty: {{ $latestRequest->quantity }} @endif</p>
                    </div>
                    <div style="text-align: right;">
                        <span class="status-pill status-{{ $latestRequest->status }}">
                            {{ ucfirst($latestRequest->status) }}
                        </span>
                    </div>
                </div>

                <div class="timeline">
                    @foreach($statusSteps as $index => $step)
                        <div class="timeline-step {{ ($index < $statusIndex || $latestRequest->status === 'released') ? 'done' : '' }} {{ ($index === $statusIndex && $latestRequest->status !== 'released') ? 'current' : '' }}">
                            <span class="timeline-dot">
                                @if($index < $statusIndex || $latestRequest->status === 'released')
                                    <i data-lucide="check"></i>
                                @endif
                            </span>
                            <div>
                                <strong>{{ $step['label'] }}</strong>
                                <p>{{ $step['note'] }}</p>
                                @if($index <= $statusIndex)
                                    <small>
                                        {{ ($index === 0 ? $latestRequest->created_at : ($latestRequest->processed_at ?? $latestRequest->created_at))->format('M d, Y • g:i A') }}
                                    </small>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                @if($latestRequest->remarks)
                    <div class="remarks-box">
                        <strong>Registrar Remarks:</strong>
                        {{ $latestRequest->remarks }}
                    </div>
                @endif
            </section>

            {{-- Pickup / Claim Date Card --}}
            <aside class="claim-card">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                    <h3 style="margin:0;">Estimated Claim Schedule</h3>
                    @if($hasAdminClaimDate)
                        <span style="font-size:0.68rem; font-weight:800; background:#dcfce7; color:#166534; padding:2px 8px; border-radius:12px;">Admin Confirmed</span>
                    @elseif($latestRequest && $latestRequest->predicted_claim_date)
                        <span style="font-size:0.68rem; font-weight:800; background:#e0f2fe; color:#0369a1; padding:2px 8px; border-radius:12px;">Predictive Turnaround</span>
                    @endif
                </div>
                @if($claimDate)
                    <div class="claim-date-row">
                        <span><i data-lucide="calendar-days"></i></span>
                        <div>
                            <strong>{{ $claimDate->format('M d, Y') }}</strong>
                            <p>{{ $claimDate->format('l') }}</p>
                        </div>
                    </div>
                @endif

                <div class="claim-note">
                    <i data-lucide="info"></i>
                    @if($hasAdminClaimDate)
                        <span>Official claim date confirmed by administration: <strong>{{ $claimDate->format('M d, Y') }}</strong>. Please ensure the status reaches <strong>Ready for Pickup</strong> before claiming.</span>
                    @elseif($latestRequest && $latestRequest->predicted_claim_date)
                        <span>Estimated turnaround: <strong>{{ $latestRequest->predicted_claim_date->format('M d, Y') }}</strong> (approx. {{ number_format($latestRequest->predicted_processing_days ?? 3, 1) }} working days via Predictive Analytics).</span>
                    @elseif($latestRequest && $latestRequest->appointment_date)
                        <span>Requested appointment date: <strong>{{ $latestRequest->appointment_date->format('M d, Y') }}</strong> ({{ $latestRequest->appointment_time ?? 'Office Hours' }}).</span>
                    @else
                        <span>Please ensure the request is marked <strong>Ready for Pickup</strong> before heading to the Registrar's Office.</span>
                    @endif
                </div>

                {{-- Schedule Disclaimer Callout --}}
                <div style="margin-top: 12px; padding: 10px 12px; border-radius: 8px; background: #fffbeb; border: 1px solid #fde68a; font-size: 0.74rem; color: #92400e; line-height: 1.45;">
                    <strong style="display:block; margin-bottom: 2px; font-weight: 700; color: #78350f;">
                        <i data-lucide="alert-circle" style="width:13px; height:13px; display:inline-block; vertical-align:-2px; margin-right:3px;"></i>
                        Important Schedule Disclaimer:
                    </strong>
                    Even though a requested or appointment date is chosen, please note that claiming dates are <strong>estimates calculated by Predictive Turnaround Analytics</strong> based on document workload. The final release date is determined by the <strong>Admin / Registrar</strong> once the document is marked <strong>Ready for Pickup</strong>.
                </div>

                <div class="pickup-details-list">
                    <div class="pickup-item">
                        <i data-lucide="map-pin"></i>
                        <div class="pickup-item-text">
                            <strong>Claiming Location</strong>
                            <span>Registrar's Office (Window 2), Administration Building</span>
                        </div>
                    </div>
                    <div class="pickup-item">
                        <i data-lucide="clock"></i>
                        <div class="pickup-item-text">
                            <strong>Office Hours</strong>
                            <span>Monday to Friday &bull; 8:00 AM – 4:00 PM</span>
                        </div>
                    </div>
                    <div class="pickup-item">
                        <i data-lucide="shield-alert"></i>
                        <div class="pickup-item-text">
                            <strong>What to Present</strong>
                            <span>Valid School ID or Student Handbook & official request confirmation.</span>
                        </div>
                    </div>
                </div>
            </aside>
        </div>
    @endif

    {{-- Request History --}}
    <section class="request-history-card">
        <div class="history-head">
            <h2>Request History</h2>
            <span style="font-size: 0.82rem; color: #64748b; font-weight: 600;">
                Total Records: {{ $requests->total() }}
            </span>
        </div>

        @if($requests->count() > 0)
            <div class="dashboard-table-wrap">
                <div class="desktop-table-view">
                    <table>
                        <thead>
                            <tr>
                                <th>Date Requested</th>
                                <th>Document Type</th>
                                <th>Purpose</th>
                                <th>Fee &amp; Payment</th>
                                <th>Est. Claim Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($requests as $req)
                            @php
                                $targetDate = $req->effective_claim_date ?? $req->created_at->copy()->addDays($req->documentType?->processing_days ?? 3);
                            @endphp
                            <tr>
                                <td>
                                    <strong>{{ $req->created_at->format('M d, Y') }}</strong>
                                    <div style="font-size: 0.75rem; color: #94a3b8;">{{ $req->created_at->format('g:i A') }}</div>
                                    @if($req->tracking_number)
                                        <div style="margin-top: 3px;">
                                            <span style="font-family: monospace; font-size: 0.70rem; background: #f1f5f9; color: #07095a; padding: 1px 5px; border-radius: 4px; border: 1px solid #cbd5e1; font-weight: 700;">
                                                {{ $req->tracking_number }}
                                            </span>
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    <strong>{{ $req->documentType->name ?? 'Standard Document' }}</strong>
                                    @if($req->quantity > 1)
                                        <span class="muted-text">(x{{ $req->quantity }})</span>
                                    @endif
                                </td>
                                <td style="max-width: 180px; word-break: break-word;">
                                    {{ $req->purpose ?: '—' }}
                                </td>
                                <td>
                                    <div style="font-weight: 700; color: #0f172a; font-size: 0.85rem;">
                                        {{ (float)$req->fee_amount > 0 ? '₱ ' . number_format($req->fee_amount, 2) : 'Free' }}
                                    </div>
                                    <div style="margin-top:3px;">
                                        @if((float)$req->fee_amount <= 0)
                                            <span style="font-size:0.68rem; color:#059669; font-weight:700;">No Fee</span>
                                        @elseif($req->is_paid)
                                            <span style="font-size:0.68rem; color:#059669; font-weight:800;">
                                                PAID {{ $req->payment?->or_number ? '(#'.$req->payment->or_number.')' : '' }}
                                            </span>
                                        @else
                                            <span style="font-size:0.68rem; color:#d97706; font-weight:700;">UNPAID</span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    @if($req->status === 'released')
                                        <span style="color: #059669; font-weight: 600; font-size: 0.82rem;">
                                            Released {{ optional($req->released_at)->format('M d, Y') ?: $targetDate->format('M d, Y') }}
                                        </span>
                                    @elseif($req->admin_claim_date)
                                        <span style="font-size: 0.82rem; color: #047857; font-weight: 700;">
                                            {{ $req->admin_claim_date->format('M d, Y') }}
                                        </span>
                                        <span style="display:block; font-size:0.7rem; color:#059669; font-weight:700;">(Official Admin Schedule)</span>
                                    @elseif($req->predicted_claim_date)
                                        <span style="font-size: 0.82rem; color: #0284c7; font-weight: 700;">
                                            {{ $req->predicted_claim_date->format('M d, Y') }}
                                        </span>
                                        <span style="display:block; font-size:0.7rem; color:#0369a1;">(Predictive Estimate)</span>
                                    @elseif($req->appointment_date)
                                        <span style="font-size: 0.82rem; color: #07095a; font-weight: 600;">
                                            {{ $req->appointment_date->format('M d, Y') }}
                                        </span>
                                        <span style="display:block; font-size:0.7rem; color:#64748b;">(Requested Schedule)</span>
                                    @else
                                        <span style="font-size: 0.82rem; color: #334155;">
                                            {{ $targetDate->format('M d, Y') }}
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    <span class="status-pill status-{{ $req->status }}">
                                        {{ ucfirst($req->status) }}
                                    </span>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mobile-cards-view">
                    @foreach($requests as $req)
                    @php
                        $targetDate = $req->admin_claim_date ?? $req->predicted_claim_date ?? $req->appointment_date ?? $req->created_at->copy()->addDays($req->documentType?->processing_days ?? 3);
                    @endphp
                    <div class="portal-card-record">
                        <div class="portal-card-header">
                            <div>
                                <div class="portal-card-title">{{ $req->documentType->name ?? 'Standard Document' }}</div>
                                <div class="portal-card-subtitle">Requested: {{ $req->created_at->format('M d, Y g:i A') }}</div>
                                @if($req->tracking_number)
                                    <span style="font-family: monospace; font-size: 0.70rem; background: #f1f5f9; color: #07095a; padding: 1px 5px; border-radius: 4px; border: 1px solid #cbd5e1; font-weight: 700;">
                                        {{ $req->tracking_number }}
                                    </span>
                                @endif
                            </div>
                            <span class="status-pill status-{{ $req->status }}">
                                {{ ucfirst($req->status) }}
                            </span>
                        </div>
                        <div class="portal-card-body">
                            @if($req->quantity > 1)
                            <div class="portal-card-field">
                                <span class="portal-card-label">Quantity:</span>
                                <span class="portal-card-value font-semibold">{{ $req->quantity }} copies</span>
                            </div>
                            @endif
                            <div class="portal-card-field">
                                <span class="portal-card-label">Purpose:</span>
                                <span class="portal-card-value" style="word-break: break-word;">{{ $req->purpose ?: '—' }}</span>
                            </div>
                            <div class="portal-card-field">
                                <span class="portal-card-label">Fee &amp; Payment:</span>
                                <span class="portal-card-value">
                                    <strong>{{ (float)$req->fee_amount > 0 ? '₱ ' . number_format($req->fee_amount, 2) : 'Free' }}</strong>
                                    @if((float)$req->fee_amount <= 0)
                                        <span style="font-size:0.72rem; color:#059669; font-weight:700;">• No Fee</span>
                                    @elseif($req->is_paid)
                                        <span style="font-size:0.72rem; color:#059669; font-weight:700;">• PAID {{ $req->payment?->or_number ? '(#'.$req->payment->or_number.')' : '' }}</span>
                                    @else
                                        <span style="font-size:0.72rem; color:#d97706; font-weight:700;">• UNPAID</span>
                                    @endif
                                </span>
                            </div>
                            <div class="portal-card-field">
                                <span class="portal-card-label">Est. Claim Date:</span>
                                <span class="portal-card-value font-semibold" style="color: {{ $req->status === 'released' ? '#059669' : '#07095a' }};">
                                    @if($req->status === 'released')
                                        Released {{ optional($req->released_at)->format('M d, Y') ?: $targetDate->format('M d, Y') }}
                                    @elseif($req->admin_claim_date)
                                        <span style="color:#047857;">{{ $req->admin_claim_date->format('M d, Y') }} (Official Schedule)</span>
                                    @elseif($req->predicted_claim_date)
                                        <span style="color:#0284c7;">{{ $req->predicted_claim_date->format('M d, Y') }} (Predictive Estimate)</span>
                                    @elseif($req->appointment_date)
                                        <span>{{ $req->appointment_date->format('M d, Y') }} {{ $req->appointment_time ? '('.$req->appointment_time.')' : '' }}</span>
                                    @else
                                        {{ $targetDate->format('M d, Y') }}
                                    @endif
                                </span>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            @if($requests->hasPages())
                <div style="margin-top: 16px;">{{ $requests->links() }}</div>
            @endif
        @else
            <div class="empty-docs">
                <i data-lucide="file-clock"></i>
                <h4 style="margin: 6px 0 2px 0; color: #1e293b; font-size: 1rem;">No Document Requests Found</h4>
                <p>There are no document requests on file for your account yet. Requests made by your parent/guardian or the Registrar will appear here.</p>
            </div>
        @endif
    </section>

    {{-- Available Documents & Guidelines Catalogue (Reference Only) --}}
    <section class="doc-catalog-card">
        <h2>Available School Documents & Issuance Guide</h2>
        <p class="catalog-subtitle">Reference guide for official credentials, certifications, and academic records issued by Coleglo de Calumpit.</p>

        <div class="dashboard-table-wrap">
            <div class="desktop-table-view">
                <table class="doc-catalog-table">
                    <thead>
                        <tr>
                            <th style="width: 30%;">Document Title</th>
                            <th style="width: 38%;">Description &amp; Inclusions</th>
                            <th style="width: 14%;">Standard Fee</th>
                            <th style="width: 18%;">Processing Turnaround</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($documentTypes as $type)
                            <tr>
                                <td>
                                    <strong style="color: #0f172a;">{{ $type->name }}</strong>
                                </td>
                                <td style="color: #475569; font-size: 0.84rem;">
                                    {{ $type->description ?: 'Official institutional record issued by the Registrar Office.' }}
                                </td>
                                <td>
                                    <strong style="color: #07095a; font-size: 0.86rem;">
                                        {{ (float) $type->fee_amount > 0 ? '₱' . number_format((float) $type->fee_amount, 2) : 'Free' }}
                                    </strong>
                                </td>
                                <td>
                                    <span class="doc-days-pill">
                                        <i data-lucide="clock" style="width: 12px; height: 12px;"></i>
                                        {{ $type->processing_days }} {{ Str::plural('working day', $type->processing_days) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" style="text-align: center; color: #94a3b8; padding: 20px;">
                                    No document types currently catalogued.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mobile-cards-view">
                @forelse($documentTypes as $type)
                    <div class="portal-card-record">
                        <div class="portal-card-header">
                            <div>
                                <div class="portal-card-title">{{ $type->name }}</div>
                                <div style="font-size: 0.78rem; font-weight: 800; color: #07095a; margin-top: 2px;">
                                    {{ (float) $type->fee_amount > 0 ? '₱' . number_format((float) $type->fee_amount, 2) : 'Free' }}
                                </div>
                            </div>
                            <span class="doc-days-pill">
                                <i data-lucide="clock" style="width: 12px; height: 12px;"></i>
                                {{ $type->processing_days }} {{ Str::plural('day', $type->processing_days) }}
                            </span>
                        </div>
                        <div class="portal-card-body">
                            <div class="portal-card-field" style="flex-direction: column; align-items: flex-start; gap: 4px;">
                                <span class="portal-card-label">Description & Inclusions:</span>
                                <span class="portal-card-value" style="color: #475569; font-size: 0.84rem;">
                                    {{ $type->description ?: 'Official institutional record issued by the Registrar Office.' }}
                                </span>
                            </div>
                        </div>
                    </div>
                @empty
                    <div style="text-align: center; color: #94a3b8; padding: 20px;">
                        No document types currently catalogued.
                    </div>
                @endforelse
            </div>
        </div>
    </section>
</div>

@include('student.documents._request_styles')
@endsection
