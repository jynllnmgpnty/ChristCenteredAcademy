@extends('layouts.dashboard')

@section('title', 'User Feedback & Sentiment Analysis - Admin')
@section('page_title', 'Parent Feedback & Sentiment Console')

@section('content')
<div class="dashboard-content-shell" style="font-family: 'Open Sans', sans-serif;">
    
    {{-- Descriptive Analytics Counters --}}
    <div class="dashboard-grid-4" style="margin-bottom: var(--space-md); gap: 14px;">
        <div class="dashboard-stat" style="padding: 12px 14px;">
            <div class="dashboard-stat-label">
                <i data-lucide="inbox" style="width:16px;height:16px;color:var(--portal-navy);"></i>
                <span>Total Feedback Tickets</span>
            </div>
            <div class="dashboard-stat-value" style="font-size: 1.6rem; font-weight: 800;">{{ $stats['total'] }}</div>
        </div>
        <div class="dashboard-stat" style="border-left: 4px solid var(--warning); padding: 12px 14px;">
            <div class="dashboard-stat-label">
                <i data-lucide="clock" style="width:16px;height:16px;color:var(--warning);"></i>
                <span>Pending Review</span>
            </div>
            <div class="dashboard-stat-value" style="font-size: 1.6rem; font-weight: 800; color: var(--warning);">{{ $stats['pending'] }}</div>
        </div>
        <div class="dashboard-stat" style="border-left: 4px solid #3498db; padding: 12px 14px;">
            <div class="dashboard-stat-label">
                <i data-lucide="eye" style="width:16px;height:16px;color:#3498db;"></i>
                <span>Reviewed Log</span>
            </div>
            <div class="dashboard-stat-value" style="font-size: 1.6rem; font-weight: 800; color: #3498db;">{{ $stats['reviewed'] }}</div>
        </div>
        <div class="dashboard-stat" style="border-left: 4px solid var(--success); padding: 12px 14px;">
            <div class="dashboard-stat-label">
                <i data-lucide="check-circle" style="width:16px;height:16px;color:var(--success);"></i>
                <span>Resolved Tickets</span>
            </div>
            <div class="dashboard-stat-value" style="font-size: 1.6rem; font-weight: 800; color: var(--success);">{{ $stats['resolved'] }}</div>
        </div>
    </div>

    {{-- Predictive & Prescriptive Analytics Counters --}}
    <div class="dashboard-grid-4" style="margin-bottom: var(--space-lg); gap: 14px;">
        <!-- Parent Satisfaction Index -->
        <div class="dashboard-stat" style="border-left: 4px solid #9b59b6; padding: 12px 14px; background: #faf8fc;">
            <div class="dashboard-stat-label">
                <i data-lucide="smile" style="width:16px;height:16px;color:#9b59b6;"></i>
                <span>Parent Satisfaction Index</span>
            </div>
            <div style="display: flex; align-items: baseline; gap: 6px; margin-top: 4px;">
                <span class="dashboard-stat-value" style="font-size: 1.6rem; font-weight: 800; color: #9b59b6; line-height: 1;">{{ $stats['satisfaction_index'] }}%</span>
                <span style="font-size: 0.68rem; color: var(--portal-muted); font-weight: 700; text-transform: uppercase;">Overall Rating</span>
            </div>
        </div>

        <!-- Positive Sentiment Count -->
        <div class="dashboard-stat" style="border-left: 4px solid #10b981; padding: 12px 14px; background: #f0fdf4;">
            <div class="dashboard-stat-label">
                <i data-lucide="smile" style="width:16px;height:16px;color:#10b981;"></i>
                <span>Positive Comments</span>
            </div>
            <div class="dashboard-stat-value" style="font-size: 1.6rem; font-weight: 800; color: #10b981;">{{ $stats['positive'] }}</div>
        </div>

        <!-- Neutral Sentiment Count -->
        <div class="dashboard-stat" style="border-left: 4px solid #64748b; padding: 12px 14px; background: #f8fafc;">
            <div class="dashboard-stat-label">
                <i data-lucide="meh" style="width:16px;height:16px;color:#64748b;"></i>
                <span>Neutral Feedback</span>
            </div>
            <div class="dashboard-stat-value" style="font-size: 1.6rem; font-weight: 800; color: #64748b;">{{ $stats['neutral'] }}</div>
        </div>

        <!-- Negative High Risk Churn Alerts -->
        <div class="dashboard-stat" style="border-left: 4px solid #cf0707; padding: 12px 14px; background: #fff5f5;">
            <div class="dashboard-stat-label">
                <i data-lucide="alert-triangle" style="width:16px;height:16px;color:#cf0707;"></i>
                <span>High Churn Risk Alerts</span>
            </div>
            <div class="dashboard-stat-value" style="font-size: 1.6rem; font-weight: 800; color: #cf0707;">{{ $stats['high_risk'] }}</div>
        </div>
    </div>

    {{-- Main Panel Card --}}
    <div class="card" style="padding: 20px; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04); overflow: hidden;">
        <div style="padding-bottom: 16px; margin-bottom: 16px; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px;">
            <div>
                <h3 style="margin: 0; font-weight: 800; color: #07095a; font-size: 1.15rem; display: flex; align-items: center; gap: 8px;">
                    <i data-lucide="message-square" style="width: 20px; height: 20px; color: #07095a;"></i>
                    Feedback Directory &amp; Sentiment Predictions
                </h3>
                <p style="margin: 3px 0 0 0; color: #64748b; font-size: 0.8rem;">Review parent feedback tickets, sentiment scoring, and operational prescriptions</p>
            </div>

            <form action="{{ route('admin.feedback.index') }}" method="GET" style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                <div class="admin-search-box" style="min-width: 220px; position: relative;">
                    <i data-lucide="search" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); width: 15px; height: 15px; color: #94a3b8; pointer-events: none; z-index: 2;"></i>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search parent, subject, message..." class="admin-search-input" style="height: 38px; font-size: 0.82rem !important;" data-auto-search="true">
                </div>
                <select name="status" class="admin-select-pill" style="height: 38px; font-size: 0.82rem; padding: 0 12px;" onchange="this.form.submit()">
                    <option value="">All Statuses</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending Action</option>
                    <option value="reviewed" {{ request('status') === 'reviewed' ? 'selected' : '' }}>Reviewed</option>
                    <option value="resolved" {{ request('status') === 'resolved' ? 'selected' : '' }}>Resolved</option>
                </select>
                @if(request()->hasAny(['search', 'status']))
                    <a href="{{ route('admin.feedback.index') }}" class="btn btn-outline btn-sm" style="display: inline-flex; align-items: center; justify-content: center; height: 38px; padding: 0 12px;" title="Reset Filters">
                        <i data-lucide="rotate-ccw" style="width: 14px; height: 14px;"></i>
                    </a>
                @endif
            </form>
        </div>

        @if(session('success'))
            <div class="alert-success" style="margin-bottom: var(--space-md); padding: 10px 14px; background: #e6f9ed; border: 1px solid #ccefd8; color: #1e7e34; font-size: 0.82rem; font-weight: 600; display: flex; align-items: center; gap: 6px;">
                <i data-lucide="check-circle" style="width: 14px; height: 14px;"></i>
                {{ session('success') }}
            </div>
        @endif

        @if($feedbacks->count() > 0)
            <div class="dashboard-table-wrap" style="border: none;">
                <div class="desktop-table-view">
                    <table style="width: 100%; text-align: left; border-collapse: collapse;">
                        <thead>
                            <tr style="border-bottom: 2px solid var(--portal-line);">
                                <th style="padding: 12px 14px; font-weight: 800; font-size: 0.72rem; color: #ffffff;">Date Submitted</th>
                                <th style="padding: 12px 14px; font-weight: 800; font-size: 0.72rem; color: #ffffff;">Parent Profile</th>
                                <th style="padding: 12px 14px; font-weight: 800; font-size: 0.72rem; color: #ffffff; width: 140px;">Category & Sentiment</th>
                                <th style="padding: 12px 14px; font-weight: 800; font-size: 0.72rem; color: #ffffff;">Subject, Message & Prescriptions</th>
                                <th style="padding: 12px 14px; font-weight: 800; font-size: 0.72rem; color: #ffffff; width: 260px;">Status & Administrative Remarks</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($feedbacks as $feedback)
                            <tr style="border-bottom: 1px solid #f0f0f0; vertical-align: top;">
                                <!-- Date Column -->
                                <td style="padding: 14px 10px; width: 120px; font-size: 0.78rem;">
                                    <strong>{{ $feedback->created_at->format('M d, Y') }}</strong><br>
                                    <span style="font-size: 0.72rem; color: var(--portal-muted);">{{ $feedback->created_at->format('h:i A') }}</span>
                                </td>

                                <!-- Parent Info -->
                                <td style="padding: 14px 10px; width: 180px; font-size: 0.78rem;">
                                    <strong style="color: #2d3748;">{{ $feedback->parent->user->name ?? 'Unknown Parent' }}</strong><br>
                                    <span style="font-size: 0.72rem; color: var(--portal-muted);">{{ $feedback->parent->user->email ?? '' }}</span>
                                </td>

                                <!-- Category & Sentiment Badge -->
                                <td style="padding: 14px 10px; font-size: 0.78rem;">
                                    <span style="display: inline-block; background: rgba(7, 9, 90, 0.05); padding: 3px 8px; border-radius: 4px; font-size: 0.72rem; font-weight: 700; color: var(--portal-navy);">
                                        {{ $feedback->category }}
                                    </span>
                                    <div style="margin-top: 5px; display: flex; align-items: center; gap: 2px;">
                                        @for($s = 1; $s <= 5; $s++)
                                            <i data-lucide="star" style="width: 11px; height: 11px; color: {{ $s <= ($feedback->rating ?? 5) ? '#f59e0b' : '#cbd5e1' }}; fill: {{ $s <= ($feedback->rating ?? 5) ? '#ffde1b' : 'none' }};"></i>
                                        @endfor
                                        <span style="font-size: 0.7rem; font-weight: 800; color: #b45309; margin-left: 3px;">{{ $feedback->rating ?? 5 }}.0</span>
                                    </div>
                                    <br>
                                    @if($feedback->sentiment['label'] === 'positive')
                                        <span style="display: inline-flex; align-items: center; gap: 3px; margin-top: 6px; background: #e6f9ed; color: #1e7e34; padding: 3px 8px; border-radius: 4px; font-size: 0.68rem; font-weight: 800; text-transform: uppercase;">
                                            <i data-lucide="smile" style="width:10px;height:10px;"></i> Positive
                                        </span>
                                    @elseif($feedback->sentiment['label'] === 'negative')
                                        <span style="display: inline-flex; align-items: center; gap: 3px; margin-top: 6px; background: #fff1f2; color: #e11d48; padding: 3px 8px; border-radius: 4px; font-size: 0.68rem; font-weight: 800; text-transform: uppercase;">
                                            <i data-lucide="frown" style="width:10px;height:10px;"></i> Negative
                                        </span>
                                    @else
                                        <span style="display: inline-flex; align-items: center; gap: 3px; margin-top: 6px; background: #f1f5f9; color: #475569; padding: 3px 8px; border-radius: 4px; font-size: 0.68rem; font-weight: 800; text-transform: uppercase;">
                                            <i data-lucide="meh" style="width:10px;height:10px;"></i> Neutral
                                        </span>
                                    @endif
                                </td>

                                <!-- Subject, Message and Predictive/Prescriptive Box -->
                                <td style="padding: 14px 10px;">
                                    <strong style="color: var(--portal-navy-dark); font-size: 0.82rem; display: block; margin-bottom: 4px;">{{ $feedback->subject }}</strong>
                                    <p style="margin: 0; font-size: 0.78rem; color: #4a5568; line-height: 1.45;">
                                        "{{ $feedback->message }}"
                                    </p>
                                    
                                    {{-- Predictive & Prescriptive Insights Box --}}
                                    <div style="margin-top: 10px; padding: 10px; border-radius: 4px; background: #fafafa; border: 1px solid #eaeaea; border-left: 4px solid {{ $feedback->sentiment['risk_color'] }}; font-size: 0.76rem;">
                                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px; flex-wrap: wrap; gap: 4px;">
                                            <span style="font-weight: 700; color: #1a202c; display: flex; align-items: center; gap: 4px;">
                                                <i data-lucide="brain-circuit" style="width:12px;height:12px;color:{{ $feedback->sentiment['risk_color'] }}"></i>
                                                Churn Risk Forecast: 
                                                <span style="color: {{ $feedback->sentiment['risk_color'] }}; font-weight: 800;">{{ $feedback->sentiment['risk'] }}</span>
                                            </span>
                                            <span style="font-size: 0.68rem; color: var(--portal-muted); font-weight: 600; font-family: monospace;">Lexicon Score: {{ number_format($feedback->sentiment['score'], 1) }}</span>
                                        </div>
                                        <p style="margin: 0; color: #2d3748; line-height: 1.4; font-weight: 600; font-style: italic;">
                                            {{ $feedback->sentiment['prescription'] }}
                                        </p>
                                    </div>
                                </td>

                                <!-- Status Forms & Remarks -->
                                <td style="padding: 14px 10px; font-size: 0.78rem;">
                                    <form action="{{ route('admin.feedback.update', $feedback) }}" method="POST" style="display: flex; flex-direction: column; gap: 8px; margin: 0;">
                                        @csrf
                                        @method('PUT')
                                        
                                        <select name="status" style="width: 100%; padding: 6px; border: 1px solid var(--portal-line); border-radius: 4px; font-size: 0.75rem; font-weight: 700; background: #ffffff; min-height: 30px;">
                                            <option value="pending" {{ $feedback->status == 'pending' ? 'selected' : '' }}>Pending Action</option>
                                            <option value="reviewed" {{ $feedback->status == 'reviewed' ? 'selected' : '' }}>Under Review</option>
                                            <option value="resolved" {{ $feedback->status == 'resolved' ? 'selected' : '' }}>Resolved</option>
                                        </select>

                                        <textarea name="admin_remarks" placeholder="Add administrative remarks..." style="width: 100%; padding: 6px; border: 1px solid var(--portal-line); border-radius: 4px; font-size: 0.72rem; resize: vertical; min-height: 48px; font-family: inherit;">{{ $feedback->admin_remarks }}</textarea>

                                        <button type="submit" class="btn btn-navy btn-sm" style="align-self: flex-end; font-size: 0.72rem; padding: 4px 10px; min-height: 26px;">
                                            Update Ticket
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Cards View --}}
                <div class="mobile-cards-view">
                    @foreach($feedbacks as $feedback)
                    <div class="portal-card-record" style="margin-bottom: 14px; border-left: 3px solid {{ $feedback->status === 'resolved' ? '#059669' : ($feedback->status === 'reviewed' ? '#1d4ed8' : '#f59e0b') }};">
                        <div class="portal-card-header" style="display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; margin-bottom: 8px;">
                            <div style="min-width: 0; flex: 1;">
                                <div style="font-weight: 800; color: #07095a; font-size: 0.95rem; word-break: break-word;">{{ $feedback->parent->user->name ?? 'Unknown Parent' }}</div>
                                <div style="font-size: 0.76rem; color: #64748b; word-break: break-all;">{{ $feedback->parent->user->email ?? '' }}</div>
                            </div>
                            <div style="text-align: right; flex-shrink: 0;">
                                <span style="font-size: 0.75rem; color: #64748b; font-weight: 600;">{{ $feedback->created_at->format('M d, Y') }}</span>
                            </div>
                        </div>

                        <div style="display: flex; flex-wrap: wrap; gap: 6px; align-items: center; margin-bottom: 10px;">
                            <span class="admin-badge" style="background: rgba(7, 9, 90, 0.05); color: #07095a; font-size: 0.72rem; font-weight: 700;">
                                {{ $feedback->category }}
                            </span>
                            <div style="display: inline-flex; align-items: center; gap: 2px;">
                                @for($s = 1; $s <= 5; $s++)
                                    <i data-lucide="star" style="width: 11px; height: 11px; color: {{ $s <= ($feedback->rating ?? 5) ? '#f59e0b' : '#cbd5e1' }}; fill: {{ $s <= ($feedback->rating ?? 5) ? '#ffde1b' : 'none' }};"></i>
                                @endfor
                                <span style="font-size: 0.7rem; font-weight: 800; color: #b45309; margin-left: 2px;">{{ $feedback->rating ?? 5 }}.0</span>
                            </div>
                            @if($feedback->sentiment['label'] === 'positive')
                                <span style="display: inline-flex; align-items: center; gap: 2px; background: #e6f9ed; color: #1e7e34; padding: 2px 6px; border-radius: 4px; font-size: 0.68rem; font-weight: 800; text-transform: uppercase;">
                                    <i data-lucide="smile" style="width:10px;height:10px;"></i> Positive
                                </span>
                            @elseif($feedback->sentiment['label'] === 'negative')
                                <span style="display: inline-flex; align-items: center; gap: 2px; background: #fff1f2; color: #e11d48; padding: 2px 6px; border-radius: 4px; font-size: 0.68rem; font-weight: 800; text-transform: uppercase;">
                                    <i data-lucide="frown" style="width:10px;height:10px;"></i> Negative
                                </span>
                            @else
                                <span style="display: inline-flex; align-items: center; gap: 2px; background: #f1f5f9; color: #475569; padding: 2px 6px; border-radius: 4px; font-size: 0.68rem; font-weight: 800; text-transform: uppercase;">
                                    <i data-lucide="meh" style="width:10px;height:10px;"></i> Neutral
                                </span>
                            @endif
                        </div>

                        <div style="margin-bottom: 10px;">
                            <strong style="color: #07095a; font-size: 0.88rem; display: block; margin-bottom: 4px; word-break: break-word;">{{ $feedback->subject }}</strong>
                            <p style="margin: 0; font-size: 0.82rem; color: #4a5568; line-height: 1.45; word-break: break-word;">
                                "{{ $feedback->message }}"
                            </p>
                        </div>

                        {{-- Predictive & Prescriptive Insights Box --}}
                        <div style="margin-bottom: 12px; padding: 8px 10px; border-radius: 6px; background: #f8fafc; border: 1px solid #e2e8f0; border-left: 4px solid {{ $feedback->sentiment['risk_color'] }}; font-size: 0.76rem;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px; flex-wrap: wrap; gap: 4px;">
                                <span style="font-weight: 700; color: #1a202c; display: flex; align-items: center; gap: 4px;">
                                    <i data-lucide="brain-circuit" style="width:12px;height:12px;color:{{ $feedback->sentiment['risk_color'] }}"></i>
                                    Churn Risk: 
                                    <span style="color: {{ $feedback->sentiment['risk_color'] }}; font-weight: 800;">{{ $feedback->sentiment['risk'] }}</span>
                                </span>
                                <span style="font-size: 0.68rem; color: #64748b; font-weight: 600; font-family: monospace;">Score: {{ number_format($feedback->sentiment['score'], 1) }}</span>
                            </div>
                            <p style="margin: 0; color: #2d3748; line-height: 1.35; font-weight: 600; font-style: italic; word-break: break-word;">
                                {{ $feedback->sentiment['prescription'] }}
                            </p>
                        </div>

                        {{-- Status Forms & Remarks --}}
                        <div style="border-top: 1px dashed #e2e8f0; padding-top: 10px;">
                            <form action="{{ route('admin.feedback.update', $feedback) }}" method="POST" style="display: flex; flex-direction: column; gap: 8px; margin: 0;">
                                @csrf
                                @method('PUT')
                                
                                <div style="display: flex; gap: 8px; align-items: center;">
                                    <label style="font-size: 0.74rem; font-weight: 700; color: #64748b; text-transform: uppercase;">Status:</label>
                                    <select name="status" style="flex: 1; padding: 6px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.78rem; font-weight: 700; background: #ffffff;">
                                        <option value="pending" {{ $feedback->status == 'pending' ? 'selected' : '' }}>Pending Action</option>
                                        <option value="reviewed" {{ $feedback->status == 'reviewed' ? 'selected' : '' }}>Under Review</option>
                                        <option value="resolved" {{ $feedback->status == 'resolved' ? 'selected' : '' }}>Resolved</option>
                                    </select>
                                </div>

                                <textarea name="admin_remarks" placeholder="Add administrative remarks..." style="width: 100%; padding: 6px 10px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.78rem; resize: vertical; min-height: 44px; font-family: inherit;">{{ $feedback->admin_remarks }}</textarea>

                                <button type="submit" class="btn btn-navy btn-sm" style="align-self: flex-end; font-size: 0.75rem; padding: 6px 14px;">
                                    Update Ticket
                                </button>
                            </form>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>

            <div style="padding: 16px 20px; border-top: 1px solid #f1f5f9; background: #fafbfc;">
                {{ $feedbacks->withQueryString()->links() }}
            </div>
        @else
            <div style="text-align: center; padding: 40px; background: #fafafa; border-radius: 6px; color: var(--portal-muted);">
                <i data-lucide="info" style="width:32px;height:32px;margin-bottom: 8px; color: #cbd5e1; display: block; margin: 0 auto 8px;"></i>
                <p style="margin: 0; font-size: 0.8rem;">No parent feedback entries recorded yet.</p>
            </div>
        @endif
    </div>
</div>
@endsection
