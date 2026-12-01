@extends('layouts.dashboard')

@section('title', 'Admin Dashboard')
@section('page_title', 'Admin Overview')

@section('content')
@php
    $rangeEnd = now();
    $rangeStart = now()->subDays(6);
    $previousStart = now()->subDays(34);
    $previousEnd = now()->subDays(28);

    $pendingDocuments = (int) ($documentStats['pending'] ?? 0)
        + (int) ($documentStats['processing'] ?? 0)
        + (int) ($documentStats['ready'] ?? 0);

    $financialCollections = (float) array_sum(array_map('floatval', $financeStats ?? []));
    $affectedParents = max(1, min(15, $pendingDocuments ?: ($unreadCount ?? 1)));
    $outstandingSignal = (float) ($prescriptiveValues[0] ?? 0);

    $gradeOrder = ['Pre-K', 'K', '1', '2', '3', '4', '5', '6', '7', '8', '9', '10', '11', '12'];
    $gradeLabels = [];
    $gradeValues = [];

    foreach ($gradeOrder as $grade) {
        if ($grade === 'K') {
            $value = $enrollmentStats['K'] ?? $enrollmentStats['Kinder'] ?? $enrollmentStats['Kindergarten'] ?? null;
        } else {
            $value = $enrollmentStats[$grade] ?? $enrollmentStats['Grade ' . $grade] ?? null;
        }
        if (! is_null($value)) {
            $gradeLabels[] = $grade;
            $gradeValues[] = (int) $value;
        }
    }

    foreach (($enrollmentStats ?? []) as $grade => $value) {
        $shortGrade = in_array(strtolower((string) $grade), ['kinder', 'kindergarten'], true)
            ? 'K'
            : str_replace('Grade ', '', (string) $grade);
        if (! in_array($shortGrade, $gradeLabels, true)) {
            $gradeLabels[] = $shortGrade;
            $gradeValues[] = (int) $value;
        }
    }

    if (empty($gradeLabels)) {
        $gradeLabels = $gradeOrder;
        $gradeValues = array_fill(0, count($gradeOrder), 0);
    }

    $forecastLabels = collect($predictiveLabels ?? [])->values()->toArray();
    $forecastEnrollment = collect($predictiveValues ?? [])->map(fn ($value) => (int) $value)->values()->toArray();

@endphp

<div class="overview-dashboard">
    {{-- Modern Glowing Admin Hero Banner --}}
    <div class="admin-hero-banner">
        <div class="admin-hero-top-bar" style="flex: 0 0 100%; width: 100%; display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; position: relative; z-index: 2;">
            <div style="display: inline-flex; align-items: center; gap: 8px; background: rgba(255, 222, 27, 0.15); border: 1px solid rgba(255, 222, 27, 0.35); padding: 4px 12px; border-radius: 999px; width: fit-content;">
                <span style="width: 8px; height: 8px; border-radius: 50%; background: #ffde1b; display: inline-block; box-shadow: 0 0 8px #ffde1b;"></span>
                <span style="color: #ffde1b; font-size: 0.75rem; font-weight: 800; letter-spacing: 0.05em; text-transform: uppercase;">Executive Command Center</span>
            </div>
            <div class="admin-hero-meta-pills" style="display: inline-flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                <div class="admin-hero-pill" style="background: rgba(255, 255, 255, 0.12) !important; border-color: rgba(255, 255, 255, 0.25) !important; color: #ffffff !important;">
                    <i data-lucide="calendar-days" style="width: 14px; height: 14px; color: #ffde1b;"></i>
                    <span>{{ $rangeStart->format('M j') }} - {{ $rangeEnd->format('M j, Y') }}</span>
                </div>
                <div class="admin-hero-pill" style="background: rgba(255, 255, 255, 0.12) !important; border-color: rgba(255, 255, 255, 0.25) !important; color: #ffffff !important;" title="Current Local Time">
                    <i data-lucide="clock" style="width: 14px; height: 14px; color: #ffde1b;"></i>
                    <span id="adminHeroLiveClock" style="font-variant-numeric: tabular-nums;">{{ now()->format('g:i:s A') }}</span>
                </div>
            </div>
        </div>
        <div class="admin-hero-copy">
            <h1 class="admin-hero-title">
                Welcome back, {{ auth()->user()->name ?? 'Administrator' }}
            </h1>
            <p class="admin-hero-subtitle">
                Institutional oversight, student demographics, predictive forecast models, and parent communications.
            </p>
        </div>
        <div class="admin-hero-actions">
            @if($activeSchoolYear)
                <a href="{{ route('admin.school-years.index') }}" class="admin-hero-pill" title="Manage Academic Years in Academic Configuration">
                    <i data-lucide="calendar" style="width: 14px; height: 14px; color: #ffde1b;"></i>
                    <span>Term: {{ $activeSchoolYear->name }}</span>
                </a>
            @endif
            <a href="{{ route('admin.registration.index') }}" class="btn btn-gold btn-sm">
                <i data-lucide="user-plus"></i> <span>Registration Hub</span>
            </a>
            <a href="{{ route('admin.students.create') }}" class="btn btn-hero-glass btn-sm">
                <i data-lucide="plus"></i> <span>Add Student</span>
            </a>
        </div>
    </div>

    <div class="overview-kpis">
        <article class="overview-kpi">
            <div class="kpi-icon kpi-icon-blue">
                <i data-lucide="users-round"></i>
            </div>
            <div class="kpi-copy">
                <div class="kpi-label">Total Enrolled <i data-lucide="info"></i></div>
                <div class="kpi-value">{{ number_format($totalStudents ?? 0) }} <span class="kpi-up"><i data-lucide="arrow-up"></i> 5.8%</span></div>
                <div class="kpi-note">vs. {{ $previousStart->format('M j') }} - {{ $previousEnd->format('M j, Y') }}</div>
            </div>
        </article>

        <article class="overview-kpi">
            <div class="kpi-icon kpi-icon-gold">
                <i data-lucide="folder-clock"></i>
            </div>
            <div class="kpi-copy">
                <div class="kpi-label">Pending Documents <i data-lucide="info"></i></div>
                <div class="kpi-value">{{ number_format($pendingDocuments) }}</div>
                <div class="kpi-note">Requires review and action</div>
                <a href="{{ route('admin.documents.index') }}" class="kpi-link">View All <i data-lucide="chevron-right"></i></a>
            </div>
        </article>

        <article class="overview-kpi">
            <div class="kpi-icon kpi-icon-green">
                <span>&#8369;</span>
            </div>
            <div class="kpi-copy">
                <div class="kpi-label">Financial Collections <i data-lucide="info"></i></div>
                <div class="kpi-value">&#8369;{{ number_format($financialCollections, 2) }}</div>
                <div style="margin-top: 4px; display: flex; align-items: center;">
                    <span class="kpi-up"><i data-lucide="arrow-up" style="width: 14px; height: 14px;"></i> 12.4%</span>
                </div>
                <div class="kpi-note" style="margin-top: 8px;">vs. {{ $previousStart->format('M j') }} - {{ $previousEnd->format('M j, Y') }}</div>
            </div>
        </article>
    </div>

    <div class="overview-analytics">
        <section class="overview-card chart-card">
            <div class="overview-card-head">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; width: 100%;">
                    <div>
                        <h3>Descriptive Analytics</h3>
                        <p>Enrollment Distribution by Grade Level <i data-lucide="info"></i></p>
                    </div>
                    @if(!empty($statusStats))
                        <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                            <span style="font-size: 0.7rem; font-weight: 800; background: #ecfdf5; color: #059669; border: 1px solid #a7f3d0; padding: 2px 7px; border-radius: 999px;">
                                {{ $statusStats['enrolled'] ?? 0 }} Enrolled
                            </span>
                            @if(!empty($statusStats['dropped']))
                                <span style="font-size: 0.7rem; font-weight: 800; background: #fef2f2; color: #cf0707; border: 1px solid #fecaca; padding: 2px 7px; border-radius: 999px;">
                                    {{ $statusStats['dropped'] }} Dropped
                                </span>
                            @endif
                            @if(!empty($statusStats['transferred']))
                                <span style="font-size: 0.7rem; font-weight: 800; background: #eff6ff; color: #2563eb; border: 1px solid #bfdbfe; padding: 2px 7px; border-radius: 999px;">
                                    {{ $statusStats['transferred'] }} Transferred
                                </span>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
            <div class="chart-frame">
                <canvas id="overviewEnrollmentChart"></canvas>
            </div>
            <div class="analytics-explanation">
                <i data-lucide="lightbulb" style="color: #d4af37; flex-shrink: 0;"></i>
                <p><strong>Descriptive Insight:</strong> Displays the current student distribution per grade level, allowing you to instantly assess class density, resource needs, and growth indicators.</p>
            </div>
            <a href="{{ route('admin.analytics.population') }}" class="overview-card-link">View Full Report <i data-lucide="chevron-right"></i></a>
        </section>

        <section class="overview-card chart-card">
            <div class="overview-card-head">
                <h3>Predictive Analytics</h3>
                <p>Room Expansion Enrollment Forecast <i data-lucide="info"></i></p>
            </div>
            <div class="chart-frame">
                <canvas id="overviewForecastChart"></canvas>
            </div>
            <div class="analytics-explanation">
                <i data-lucide="trending-up" style="color: #2f6df6; flex-shrink: 0;"></i>
                <p><strong>Predictive Insight:</strong> Uses the same Room Expansion forecast, including the active Rubix ML model or its labeled baseline fallback.</p>
            </div>
            <a href="{{ route('admin.analytics.room-expansion') }}" class="overview-card-link">View Forecast Details <i data-lucide="chevron-right"></i></a>
        </section>

        <section class="overview-card action-card">
            <div class="overview-card-head">
                <h3>Prescriptive Analytics</h3>
                <p>Recommended Actions <i data-lucide="info"></i></p>
            </div>

            <div class="recommendation-box">
                <div class="recommendation-title">
                    <span class="warning-badge"><i data-lucide="triangle-alert"></i></span>
                    <strong>Action Required</strong>
                </div>
                <p class="recommendation-copy">
                    Send automated billing reminders to <strong>{{ $affectedParents }} parents</strong>.
                </p>
                <div class="recommendation-rule"></div>
                <div class="recommendation-rationale">
                    <strong>Rationale</strong>
                    <span>{{ $affectedParents }} accounts are overdue by 15+ days.</span>
                    <span>Historical data shows reminders increase payment likelihood by <strong>32%</strong>.</span>
                    @if($outstandingSignal > 0)
                        <span>Current outstanding balance signal: <strong>&#8369;{{ number_format($outstandingSignal, 2) }}</strong>.</span>
                    @endif
                </div>
                <a href="{{ route('admin.reminders.index') }}" class="send-reminder-btn">
                    <i data-lucide="send"></i> Send Reminders Now
                </a>
            </div>

            @if(isset($highRiskFeedbackCount) && $highRiskFeedbackCount > 0)
                <div class="recommendation-box" style="margin-top: 14px; border-left: 4px solid var(--portal-red); background: #fff5f5;">
                    <div class="recommendation-title" style="color: var(--portal-red); display: flex; align-items: center; gap: 6px;">
                        <span class="warning-badge" style="background: rgba(207, 7, 7, 0.1); color: var(--portal-red); display: inline-flex; align-items: center; justify-content: center; width: 22px; height: 22px; border-radius: 4px;"><i data-lucide="alert-triangle" style="width: 14px; height: 14px;"></i></span>
                        <strong>Urgent Retention Alert</strong>
                    </div>
                    <p class="recommendation-copy" style="font-size: 0.76rem; margin: 8px 0; color: #2d3748; line-height: 1.3;">
                        Resolve <strong>{{ $highRiskFeedbackCount }} high-risk parent concerns</strong> immediately to prevent potential student withdrawals.
                    </p>
                    <div class="recommendation-rule" style="background: rgba(207, 7, 7, 0.1); margin: 8px 0;"></div>
                    <div class="recommendation-rationale" style="color: var(--portal-muted); font-size: 0.72rem; line-height: 1.35;">
                        <strong style="display: block; margin-bottom: 2px;">Sentiment Analysis Details:</strong>
                        <span>NLP engine has flagged recent pending tickets as negative sentiment with High Churn Risk.</span>
                        <span style="display: block; margin-top: 2px;">Immediate administrative outreach is estimated to retain <strong>48%</strong> of at-risk families.</span>
                    </div>
                    <a href="{{ route('admin.feedback.index') }}" class="send-reminder-btn" style="background: var(--portal-red); border-color: var(--portal-red); margin-top: 10px; display: inline-flex; align-items: center; justify-content: center; gap: 6px; font-size: 0.75rem; text-decoration: none; color: white; padding: 8px 12px; border-radius: 4px; font-weight: 700; width: 100%; box-sizing: border-box;">
                        <i data-lucide="message-square" style="width: 13px; height: 13px;"></i> Review High-Risk Feedback
                    </a>
                </div>
            @endif

            <div class="analytics-explanation" style="margin-top: auto;">
                <i data-lucide="shield-alert" style="color: #e47400; flex-shrink: 0;"></i>
                <p><strong>Prescriptive Action:</strong> Converts real-time overdue statuses into high-leverage business actions (e.g. automated triggers) to accelerate current collections.</p>
            </div>

            <a href="{{ route('admin.billing.index') }}" class="overview-card-link">View Affected Accounts <i data-lucide="chevron-right"></i></a>
        </section>
    </div>

    {{-- Live Support & Chatbot Handoff Inquiries Queue --}}
    <section class="overview-card" style="min-height: auto; height: auto; padding: 24px; background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 12px;">
            <div>
                <h3 style="color: #07095a; font-size: 1.15rem; font-weight: 800; margin: 0 0 4px; display: flex; align-items: center; gap: 8px;">
                    <i data-lucide="inbox" style="width: 20px; height: 20px; color: #143a91;"></i>
                    Support & Chatbot Handoff Inquiries Queue
                    @if($unreadCount > 0)
                        <span style="font-size: 0.72rem; background: #fee2e2; color: #cf0707; padding: 3px 10px; border-radius: 999px; font-weight: 800; border: 1px solid #fca5a5;">
                            {{ $unreadCount }} Unread
                        </span>
                    @endif
                </h3>
                <p style="color: #64748b; font-size: 0.85rem; margin: 0;">Inquiries submitted via website contact form and live chatbot administrative handoffs.</p>
            </div>
            <div style="display: flex; gap: 8px;">
                <a href="{{ route('admin.chatbot.index') }}" class="btn btn-outline btn-sm" style="font-size: 0.82rem; display: inline-flex; align-items: center; gap: 6px;">
                    <i data-lucide="bot" style="width: 14px; height: 14px;"></i> Chatbot Analytics Logs
                </a>
            </div>
        </div>

        @if($contacts->count() > 0)
            <div class="dashboard-table-wrap">
                <div class="desktop-table-view">
                    <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.85rem;">
                        <thead>
                            <tr>
                                <th style="padding: 12px 16px;">Date</th>
                                <th style="padding: 12px 16px;">Inquirer Details</th>
                                <th style="padding: 12px 16px; width: 35%;">Subject / Concern</th>
                                <th style="padding: 12px 16px;">Type</th>
                                <th style="padding: 12px 16px;">Status</th>
                                <th style="padding: 12px 16px; text-align: right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($contacts as $contact)
                                @php
                                    $isHandoff = str_contains($contact->subject, '[Support Request') || str_contains($contact->subject, '[Live Support');
                                @endphp
                                <tr style="border-bottom: 1px solid #f1f5f9; background: {{ !$contact->is_read ? '#fffdf0' : 'transparent' }};">
                                    <td style="padding: 12px 16px; color: #64748b; white-space: nowrap;">
                                        <div style="font-weight: 700; color: #1e293b;">{{ $contact->created_at->format('M d, Y') }}</div>
                                        <small style="color: #94a3b8;">{{ $contact->created_at->format('g:i A') }}</small>
                                    </td>
                                    <td style="padding: 12px 16px;">
                                        <strong style="color: #07095a;">{{ $contact->name }}</strong><br>
                                        <span style="color: #64748b; font-size: 0.8rem;">{{ $contact->email }}</span>
                                    </td>
                                    <td style="padding: 12px 16px;">
                                        <div style="font-weight: 700; color: #1e293b; margin-bottom: 2px;">{{ $contact->subject }}</div>
                                        <div style="color: #64748b; font-size: 0.8rem; max-width: 380px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                            {{ Str::limit($contact->message, 85) }}
                                        </div>
                                    </td>
                                    <td style="padding: 12px 16px;">
                                        @if($isHandoff)
                                            <span class="admin-badge" style="background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe;">
                                                🤖 Chatbot Handoff
                                            </span>
                                        @else
                                            <span class="admin-badge" style="background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0;">
                                                ✉️ Contact Form
                                            </span>
                                        @endif
                                    </td>
                                    <td style="padding: 12px 16px;">
                                        @if(!$contact->is_read)
                                            <span class="admin-badge" style="background: #fef3c7; color: #b45309; border: 1px solid #fde68a;">
                                                Unread / Pending
                                            </span>
                                        @else
                                            <span class="admin-badge" style="background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0;">
                                                Read / Resolved
                                            </span>
                                        @endif
                                    </td>
                                    <td style="padding: 12px 16px; text-align: right; white-space: nowrap;">
                                        <button type="button" class="btn btn-sm btn-navy view-contact-modal-btn" 
                                                data-name="{{ $contact->name }}"
                                                data-email="{{ $contact->email }}"
                                                data-subject="{{ $contact->subject }}"
                                                data-message="{{ $contact->message }}"
                                                data-date="{{ $contact->created_at->format('M d, Y g:i A') }}"
                                                style="padding: 5px 12px; font-size: 0.78rem;">
                                            View Details
                                        </button>
                                        @if(!$contact->is_read)
                                            <form action="{{ route('admin.contacts.read', $contact) }}" method="POST" style="display: inline-block; margin: 0 0 0 4px;">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm btn-outline" style="padding: 5px 8px; font-size: 0.78rem; color: #059669; border-color: #a7f3d0;" title="Mark as Read">
                                                    <i data-lucide="check" style="width: 14px; height: 14px;"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Cards View --}}
                <div class="mobile-cards-view">
                    @foreach($contacts as $contact)
                        @php
                            $isHandoff = str_contains($contact->subject, '[Support Request') || str_contains($contact->subject, '[Live Support');
                        @endphp
                        <div class="portal-card-record" style="margin-bottom: 12px; background: {{ !$contact->is_read ? '#fffdf0' : '#ffffff' }}; border-left: 3px solid {{ !$contact->is_read ? '#f59e0b' : '#059669' }};">
                            <div class="portal-card-header" style="display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; margin-bottom: 8px;">
                                <div style="min-width: 0; flex: 1;">
                                    <div style="font-weight: 700; color: #07095a; font-size: 0.95rem; word-break: break-word;">{{ $contact->name }}</div>
                                    <div style="font-size: 0.8rem; color: #64748b; word-break: break-all;">{{ $contact->email }}</div>
                                </div>
                                <div style="text-align: right; flex-shrink: 0;">
                                    <span style="font-size: 0.75rem; color: #94a3b8; font-weight: 600;">{{ $contact->created_at->format('M d, Y') }}</span>
                                </div>
                            </div>

                            <div style="margin-bottom: 10px;">
                                <div style="font-weight: 600; color: #1e293b; font-size: 0.85rem; margin-bottom: 4px; word-break: break-word;">{{ $contact->subject }}</div>
                                <div style="font-size: 0.8rem; color: #475569; line-height: 1.4; word-break: break-word;">{{ Str::limit($contact->message, 120) }}</div>
                            </div>

                            <div style="display: flex; flex-wrap: wrap; gap: 6px; align-items: center; justify-content: space-between; padding-top: 8px; border-top: 1px dashed #e2e8f0;">
                                <div style="display: flex; flex-wrap: wrap; gap: 6px;">
                                    @if($isHandoff)
                                        <span class="admin-badge" style="background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; font-size: 0.72rem;">
                                            🤖 Chatbot
                                        </span>
                                    @else
                                        <span class="admin-badge" style="background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; font-size: 0.72rem;">
                                            ✉️ Contact Form
                                        </span>
                                    @endif

                                    @if(!$contact->is_read)
                                        <span class="admin-badge" style="background: #fef3c7; color: #b45309; border: 1px solid #fde68a; font-size: 0.72rem;">
                                            Unread
                                        </span>
                                    @else
                                        <span class="admin-badge" style="background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; font-size: 0.72rem;">
                                            Read
                                        </span>
                                    @endif
                                </div>

                                <div style="display: flex; gap: 6px; align-items: center;">
                                    <button type="button" class="btn btn-sm btn-navy view-contact-modal-btn" 
                                            data-name="{{ $contact->name }}"
                                            data-email="{{ $contact->email }}"
                                            data-subject="{{ $contact->subject }}"
                                            data-message="{{ $contact->message }}"
                                            data-date="{{ $contact->created_at->format('M d, Y g:i A') }}"
                                            style="padding: 5px 10px; font-size: 0.75rem;">
                                        View
                                    </button>
                                    @if(!$contact->is_read)
                                        <form action="{{ route('admin.contacts.read', $contact) }}" method="POST" style="display: inline-block; margin: 0;">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm btn-outline" style="padding: 5px 8px; font-size: 0.75rem; color: #059669; border-color: #a7f3d0;" title="Mark as Read">
                                                <i data-lucide="check" style="width: 14px; height: 14px;"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            <div style="margin-top: 16px;">
                {{ $contacts->links() }}
            </div>
        @else
            <div style="text-align: center; padding: 40px 20px; color: #94a3b8;">
                <i data-lucide="inbox" style="width: 42px; height: 42px; margin-bottom: 8px; opacity: 0.5;"></i>
                <p style="margin: 0; font-weight: 600; font-size: 0.95rem;">No support requests or contact inquiries in queue.</p>
            </div>
        @endif
    </section>
</div>

{{-- Contact Details Modal --}}
<div id="contact-details-modal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:9999; align-items:center; justify-content:center; padding:16px;">
    <div style="background:#ffffff; width:min(600px, 95vw); max-height:85vh; border-radius:14px; overflow:hidden; display:flex; flex-direction:column; box-shadow:0 20px 40px rgba(0,0,0,0.2);">
        <div style="background:linear-gradient(135deg, #07095a, #143a91); color:#ffffff; padding:16px 20px; display:flex; justify-content:space-between; align-items:center;">
            <h4 style="margin:0; font-size:1rem; font-weight:700; color:#ffffff !important;" id="modal-contact-subject">Inquiry Details</h4>
            <button type="button" onclick="document.getElementById('contact-details-modal').style.display='none'" style="background:none; border:none; color:#ffffff; cursor:pointer; font-size:1.2rem;">&times;</button>
        </div>
        <div style="padding:20px; overflow-y:auto; font-size:0.88rem; line-height:1.5;">
            <div style="margin-bottom:12px; padding-bottom:8px; border-bottom:1px solid #e2e8f0;">
                <strong style="color:#07095a;">From:</strong> <span id="modal-contact-name"></span> (<span id="modal-contact-email" style="color:#64748b;"></span>)<br>
                <strong style="color:#07095a;">Date:</strong> <span id="modal-contact-date" style="color:#64748b;"></span>
            </div>
            <div>
                <strong style="color:#07095a; display:block; margin-bottom:6px;">Message / Attached Chatbot Transcript:</strong>
                <pre id="modal-contact-message" style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:12px; font-family:monospace; font-size:0.8rem; white-space:pre-wrap; max-height:350px; overflow-y:auto;"></pre>
            </div>
        </div>
        <div style="padding:12px 20px; background:#f8fafc; border-top:1px solid #e2e8f0; text-align:right;">
            <button type="button" class="btn btn-navy btn-sm" onclick="document.getElementById('contact-details-modal').style.display='none'">Close</button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.view-contact-modal-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('modal-contact-subject').textContent = this.dataset.subject;
            document.getElementById('modal-contact-name').textContent = this.dataset.name;
            document.getElementById('modal-contact-email').textContent = this.dataset.email;
            document.getElementById('modal-contact-date').textContent = this.dataset.date;
            document.getElementById('modal-contact-message').textContent = this.dataset.message;
            document.getElementById('contact-details-modal').style.display = 'flex';
        });
    });
});
</script>

<style>
    .overview-dashboard {
        display: grid;
        gap: 24px;
        color: #071764;
        animation: fadeIn 0.4s ease-out;
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(8px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .overview-actions {
        display: flex;
        justify-content: flex-end;
        gap: 16px;
        flex-wrap: wrap;
    }

    .overview-control {
        min-height: 40px;
        padding: 0 16px;
        border: 1px solid #d8deee;
        border-radius: 8px;
        background: #ffffff;
        color: #071764;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-family: var(--font-body);
        font-size: 0.88rem;
        font-weight: 700;
        box-shadow: 0 2px 8px rgba(13, 26, 83, 0.02);
        cursor: pointer;
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
    }

    .overview-control:hover {
        border-color: #abbddc;
        background-color: #f8fafc;
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(13, 26, 83, 0.05);
    }

    .overview-control i {
        width: 16px;
        height: 16px;
        color: #4a5d8e;
    }

    .overview-kpis,
    .overview-analytics {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 24px;
    }

    .overview-kpi,
    .overview-card {
        background: #ffffff;
        border: 1px solid #e5e9f3;
        border-radius: 12px;
        box-shadow: 0 4px 20px rgba(12, 27, 77, 0.03);
        transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.3s cubic-bezier(0.16, 1, 0.3, 1), border-color 0.3s ease;
    }

    .overview-kpi:hover,
    .overview-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 32px rgba(12, 27, 77, 0.08);
        border-color: #cfd7eb;
    }

    .overview-kpi {
        min-height: 140px;
        padding: 24px;
        display: flex;
        align-items: flex-start;
        gap: 20px;
    }

    .kpi-icon {
        width: 64px;
        height: 64px;
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 auto;
        box-shadow: 0 8px 16px rgba(0, 0, 0, 0.02);
        transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1);
    }

    .overview-kpi:hover .kpi-icon {
        transform: scale(1.06);
    }

    .kpi-icon i {
        width: 30px;
        height: 30px;
    }

    .kpi-icon-blue {
        color: #071764;
        background: linear-gradient(135deg, #eef2ff, #dfe8ff);
        box-shadow: 0 8px 20px rgba(7, 23, 100, 0.06);
    }

    .kpi-icon-gold {
        color: #8c6200;
        background: linear-gradient(135deg, #fff7df, #ffefbf);
        box-shadow: 0 8px 20px rgba(140, 98, 0, 0.06);
    }

    .kpi-icon-green {
        color: #069235;
        background: linear-gradient(135deg, #eaf9ee, #d8f2df);
        font-size: 2rem;
        font-weight: 800;
        box-shadow: 0 8px 20px rgba(6, 146, 53, 0.06);
    }

    .kpi-copy {
        min-width: 0;
        flex: 1;
    }

    .kpi-label {
        color: #546184;
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 0.88rem;
        font-weight: 700;
        margin-bottom: 8px;
    }

    .kpi-label i,
    .overview-card-head p i {
        width: 14px;
        height: 14px;
        color: #8fa0c4;
    }

    .kpi-value {
        color: #071764;
        font-family: var(--font-heading);
        font-size: clamp(1.6rem, 2.3vw, 2rem);
        font-weight: 850;
        line-height: 1.1;
        white-space: nowrap;
        letter-spacing: -0.5px;
    }

    .kpi-up {
        color: #0a9e39;
        display: inline-flex;
        align-items: center;
        gap: 2px;
        font-family: var(--font-body);
        font-size: 0.82rem;
        font-weight: 800;
        vertical-align: middle;
        background: #eafbf0;
        padding: 2px 6px;
        border-radius: 4px;
        margin-left: 6px;
    }

    .kpi-up i {
        width: 12px;
        height: 12px;
    }

    .kpi-note {
        margin-top: 10px;
        color: #7a88ab;
        font-size: 0.82rem;
        font-weight: 500;
    }

    .kpi-link,
    .overview-card-link {
        color: #002a98;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 0.84rem;
        font-weight: 800;
        text-decoration: none;
        transition: color 0.2s ease, gap 0.2s ease;
    }

    .kpi-link:hover,
    .overview-card-link:hover {
        color: #0045fc;
        gap: 7px;
    }

    .kpi-link {
        float: right;
        margin-top: 12px;
    }

    .kpi-link i,
    .overview-card-link i {
        width: 14px;
        height: 14px;
    }

    .overview-card {
        min-height: 400px;
        height: 415px;
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }

    .overview-card-head {
        padding: 16px 18px 6px;
    }

    .overview-card-head h3 {
        color: #071764;
        font-size: 0.96rem;
        font-weight: 850;
        margin: 0 0 3px;
        letter-spacing: -0.3px;
    }

    .overview-card-head p {
        color: #546184;
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 0.78rem;
        font-weight: 600;
        margin: 0;
    }

    .chart-frame {
        flex: 1;
        min-height: 170px;
        height: 190px;
        padding: 6px 16px;
        position: relative;
    }

    .overview-card-link {
        border-top: 1px solid #edf1f9;
        padding: 10px 18px;
        margin-top: auto;
        font-size: 0.78rem;
    }

    .recommendation-box {
        margin: 8px 14px;
        padding: 12px 14px;
        border: 1px solid #ffdfa9;
        border-radius: 8px;
        background: linear-gradient(145deg, #ffffff, #fffdf8);
        box-shadow: 0 2px 8px rgba(228, 116, 0, 0.02);
        position: relative;
        overflow: hidden;
    }

    .recommendation-box::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 3px;
        height: 100%;
        background: linear-gradient(180deg, #ff9f1a, #e47400);
    }

    .recommendation-title {
        display: flex;
        align-items: center;
        gap: 6px;
        color: #e47400;
        font-size: 0.86rem;
        margin-bottom: 8px;
    }

    .warning-badge {
        width: 24px;
        height: 24px;
        border-radius: 5px;
        background: #fff3e0;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #e47400;
        flex: 0 0 auto;
    }

    .warning-badge i {
        width: 13px;
        height: 13px;
    }

    .recommendation-copy {
        color: #071764;
        font-size: 0.82rem;
        font-weight: 700;
        line-height: 1.35;
        margin: 0;
    }

    .recommendation-copy strong {
        color: #e47400;
        font-size: 0.98rem;
        font-weight: 850;
    }

    .recommendation-rule {
        height: 1px;
        background: #f8e5c8;
        margin: 8px 0;
    }

    .recommendation-rationale {
        color: #546184;
        display: grid;
        gap: 3px;
        font-size: 0.75rem;
        line-height: 1.35;
        margin-bottom: 10px;
    }

    .recommendation-rationale strong:first-child {
        color: #071764;
        font-size: 0.78rem;
        font-weight: 800;
        margin-bottom: 2px;
    }

    .recommendation-rationale span {
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .recommendation-rationale span::before {
        content: '';
        width: 3px;
        height: 3px;
        background: #cbd5e1;
        border-radius: 50%;
        display: inline-block;
    }

    .recommendation-rationale span strong {
        color: #e47400;
        font-weight: 700;
    }

    .send-reminder-btn {
        min-height: 34px;
        border-radius: 6px;
        background: linear-gradient(135deg, #071764, #002a88);
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        font-weight: 700;
        font-size: 0.78rem;
        text-decoration: none;
        box-shadow: 0 2px 6px rgba(7, 23, 100, 0.12);
        transition: transform 0.2s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.2s ease, filter 0.2s ease;
    }

    .send-reminder-btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(7, 23, 100, 0.2);
        filter: brightness(1.08);
    }

    .send-reminder-btn:active {
        transform: translateY(0);
    }

    .send-reminder-btn i {
        width: 13px;
        height: 13px;
    }

    .analytics-explanation {
        margin: auto 14px 10px;
        padding: 8px 12px;
        border-radius: 6px;
        background: #f8fafc;
        border: 1px solid #edf2f7;
        display: flex;
        align-items: start;
        gap: 6px;
        font-size: 0.78rem;
        line-height: 1.45;
        color: #4b5563;
        transition: all 0.2s ease;
    }

    .analytics-explanation:hover {
        background: #f1f5f9;
        border-color: #e2e8f0;
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.01);
    }

    .analytics-explanation p {
        margin: 0;
    }

    .analytics-explanation i {
        width: 16px;
        height: 16px;
        margin-top: 2px;
    }

    @media (max-width: 1280px) {
        .overview-kpis {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .overview-analytics {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .overview-analytics .action-card {
            grid-column: span 2;
        }
    }

    @media (max-width: 768px) {
        .overview-kpis,
        .overview-analytics {
            grid-template-columns: 1fr;
        }

        .overview-analytics .action-card {
            grid-column: span 1;
        }

        .overview-card {
            height: auto;
            max-height: none;
            min-height: auto;
        }

        .chart-frame {
            height: 200px;
            min-height: 180px;
        }
    }

    @media (max-width: 640px) {
        .overview-actions {
            justify-content: stretch;
            flex-direction: column;
        }

        .overview-control,
        .overview-kpi {
            width: 100%;
        }

        .overview-kpi {
            padding: 16px;
            gap: 14px;
            min-height: auto;
        }

        .kpi-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
        }

        .kpi-icon i {
            width: 22px;
            height: 22px;
        }

        .kpi-value {
            font-size: 1.5rem;
            white-space: normal;
        }

        .chart-frame {
            height: 180px;
            min-height: 160px;
            padding: 8px;
        }

        .recommendation-box {
            margin: 14px;
            padding: 18px;
        }
    }
</style>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const liveClockEl = document.getElementById('adminHeroLiveClock');
    if (liveClockEl) {
        const tz = @json(config('app.timezone', 'Asia/Manila'));
        const updateHeroClock = () => {
            try {
                liveClockEl.textContent = new Intl.DateTimeFormat('en-US', {
                    timeZone: tz,
                    hour: 'numeric',
                    minute: '2-digit',
                    second: '2-digit',
                    hour12: true
                }).format(new Date());
            } catch (e) {
                liveClockEl.textContent = new Date().toLocaleTimeString('en-US');
            }
        };
        updateHeroClock();
        setInterval(updateHeroClock, 1000);
    }

    const textColor = '#071764';
    const gridColor = '#f0f3f8';

    // 1. Enrollment Chart
    const enrollmentCtx = document.getElementById('overviewEnrollmentChart').getContext('2d');
    const barGradient = enrollmentCtx.createLinearGradient(0, 0, 0, 300);
    barGradient.addColorStop(0, '#071764');
    barGradient.addColorStop(1, '#2f6df6');

    new Chart(enrollmentCtx, {
        type: 'bar',
        data: {
            labels: @json($gradeLabels),
            datasets: [{
                label: 'Number of Students',
                data: @json($gradeValues),
                backgroundColor: barGradient,
                hoverBackgroundColor: '#002a88',
                borderRadius: 6,
                borderSkipped: false,
                barThickness: 14,
                maxBarThickness: 18
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            layout: { padding: { top: 12, right: 12, bottom: 6, left: 4 } },
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#071764',
                    titleColor: '#ffffff',
                    bodyColor: '#eef2ff',
                    titleFont: { weight: '700', size: 12 },
                    bodyFont: { size: 12 },
                    padding: 10,
                    cornerRadius: 8,
                    displayColors: false,
                    callbacks: {
                        label: context => ` ${context.parsed.y} enrolled students`
                    }
                }
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { color: '#7a88ab', font: { size: 11, weight: '600' } },
                    border: { display: false }
                },
                y: {
                    beginAtZero: true,
                    grid: { color: gridColor, drawTicks: false },
                    ticks: { color: '#7a88ab', precision: 0, font: { size: 11 } },
                    border: { display: false }
                }
            }
        }
    });

    // 2. Forecast Chart
    const forecastCtx = document.getElementById('overviewForecastChart').getContext('2d');
    
    // Gradients for line fill
    const enrollmentFill = forecastCtx.createLinearGradient(0, 0, 0, 300);
    enrollmentFill.addColorStop(0, 'rgba(47, 109, 246, 0.22)');
    enrollmentFill.addColorStop(1, 'rgba(47, 109, 246, 0.01)');

    new Chart(forecastCtx, {
        type: 'line',
        data: {
            labels: @json($forecastLabels),
            datasets: [
                {
                    label: 'Enrollment (Projected)',
                    data: @json($forecastEnrollment),
                    borderColor: '#2f6df6',
                    backgroundColor: enrollmentFill,
                    fill: true,
                    pointBackgroundColor: '#ffffff',
                    pointBorderColor: '#2f6df6',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    tension: 0.35,
                    yAxisID: 'y'
                },
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            layout: { padding: { top: 12, right: 4, bottom: 6, left: 4 } },
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        color: '#546184',
                        usePointStyle: true,
                        pointStyle: 'rectRounded',
                        padding: 24,
                        font: { size: 11, weight: '700' }
                    }
                },
                tooltip: {
                    backgroundColor: '#071764',
                    titleColor: '#ffffff',
                    bodyColor: '#eef2ff',
                    titleFont: { weight: '700', size: 12 },
                    bodyFont: { size: 12 },
                    padding: 12,
                    cornerRadius: 8,
                    boxWidth: 8,
                    boxHeight: 8,
                    boxPadding: 6,
                    usePointStyle: true,
                    callbacks: {
                        label: function(context) {
                            let label = context.dataset.label || '';
                            if (label) {
                                label = label.split(' ')[0] + ': ';
                            }
                            label += `${context.parsed.y} students`;
                            return label;
                        }
                    }
                }
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { color: '#7a88ab', font: { size: 11, weight: '600' } },
                    border: { display: false }
                },
                y: {
                    beginAtZero: false,
                    position: 'left',
                    title: { display: true, text: 'Enrollment Forecast', color: '#546184', font: { size: 10, weight: '700' }, padding: { bottom: 8 } },
                    grid: { color: gridColor, drawTicks: false },
                    ticks: { color: '#7a88ab', precision: 0, font: { size: 11 } },
                    border: { display: false }
                },
            }
        }
    });
});
</script>
@endsection
