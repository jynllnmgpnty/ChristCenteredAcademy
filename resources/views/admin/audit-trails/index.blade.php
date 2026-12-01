@extends('layouts.dashboard')

@section('title', 'System Audit Trails - Admin')
@section('page_title', 'System Audit Trails')

@section('content')
<style>
    .audit-stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
        gap: 16px;
    }

    .audit-stat-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 18px 20px;
        display: flex;
        align-items: center;
        gap: 14px;
        box-shadow: 0 4px 15px rgba(7, 9, 90, 0.03);
        transition: transform 0.2s cubic-bezier(0.4, 0, 0.2, 1), box-shadow 0.2s;
    }

    .audit-stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(7, 9, 90, 0.08);
        border-color: #cbd5e1;
    }

    .audit-stat-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #ffffff;
        flex-shrink: 0;
    }

    .audit-stat-icon.total { background: linear-gradient(135deg, #07095a, #143a91); }
    .audit-stat-icon.sec-alert { background: linear-gradient(135deg, #cf0707, #ef4444); }
    .audit-stat-icon.admin { background: linear-gradient(135deg, #b8922e, #ffde1b); color: #07095a; }
    .audit-stat-icon.grade { background: linear-gradient(135deg, #0284c7, #38bdf8); }

    .audit-stat-value {
        font-size: 1.6rem;
        font-weight: 900;
        color: #07095a;
        line-height: 1.1;
    }

    .audit-stat-label {
        font-size: 0.74rem;
        font-weight: 800;
        text-transform: uppercase;
        color: #64748b;
        letter-spacing: 0.04em;
        margin-top: 2px;
    }

    .filter-panel {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 18px 22px;
        box-shadow: 0 4px 15px rgba(7, 9, 90, 0.03);
    }

    .filter-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 12px;
        align-items: flex-end;
    }

    .filter-group {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .filter-label {
        font-size: 0.74rem;
        font-weight: 800;
        text-transform: uppercase;
        color: #07095a;
        letter-spacing: 0.04em;
    }

    .filter-input {
        border: 1.5px solid #cbd5e1;
        border-radius: 10px;
        padding: 9px 12px;
        font-size: 0.86rem;
        color: #07095a;
        background: #ffffff;
        transition: border-color 0.2s, box-shadow 0.2s;
        box-sizing: border-box;
        width: 100%;
        outline: none;
    }

    .filter-input:focus {
        border-color: #143a91;
        box-shadow: 0 0 0 3px rgba(20, 58, 145, 0.1);
    }

    .action-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 0.72rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }

    .action-badge.login { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
    .action-badge.logout { background: #fdf2f8; color: #be185d; border: 1px solid #fbcfe8; }
    .action-badge.security { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
    .action-badge.config { background: #f5f3ff; color: #6d28d9; border: 1px solid #ddd6fe; }
    .action-badge.grade { background: #f0f9ff; color: #0369a1; border: 1px solid #bae6fd; }
    .action-badge.default { background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; }

    .role-tag {
        display: inline-flex;
        align-items: center;
        padding: 2px 8px;
        border-radius: 6px;
        font-size: 0.68rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }
    .role-tag.admin { background: #fef3c7; color: #92400e; }
    .role-tag.teacher { background: #e0f2fe; color: #0369a1; }
    .role-tag.parent { background: #ede9fe; color: #5b21b6; }
    .role-tag.student { background: #dcfce7; color: #166534; }
    .role-tag.guest { background: #f1f5f9; color: #475569; }

    /* Modal Styles */
    .audit-modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(7, 9, 90, 0.45);
        backdrop-filter: blur(6px);
        -webkit-backdrop-filter: blur(6px);
        z-index: 1050;
        align-items: center;
        justify-content: center;
        padding: 16px;
    }

    .audit-modal.active {
        display: flex;
    }

    .audit-modal-content {
        background: #ffffff;
        border-radius: 20px;
        width: min(92%, 620px);
        box-shadow: 0 20px 40px rgba(0, 0, 0, 0.25);
        border: 1px solid #cbd5e1;
        overflow: hidden;
        animation: modalFadeIn 0.25s cubic-bezier(0.16, 1, 0.3, 1);
    }

    @keyframes modalFadeIn {
        from { transform: translateY(16px) scale(0.97); opacity: 0; }
        to { transform: translateY(0) scale(1); opacity: 1; }
    }

    .audit-modal-header {
        background: linear-gradient(135deg, #07095a 0%, #143a91 100%);
        color: #ffffff;
        padding: 18px 24px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        border-bottom: 2.5px solid #ffde1b;
    }

    .audit-modal-body {
        padding: 24px;
        display: flex;
        flex-direction: column;
        gap: 16px;
    }

    .payload-pre {
        background: #0f172a;
        color: #38bdf8;
        border-radius: 10px;
        padding: 16px;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 0.8rem;
        overflow-x: auto;
        margin: 0;
        max-height: 260px;
        border: 1px solid #1e293b;
    }

    .policy-radio-card {
        transition: all 0.15s ease;
    }
    .policy-radio-card:hover {
        border-color: #07095a !important;
        background: #f8fafc !important;
    }
    .policy-radio-card:has(input:checked) {
        border-color: #07095a !important;
        background: #eff6ff !important;
        box-shadow: 0 0 0 1px #07095a;
    }
</style>

<div style="display: flex; flex-direction: column; gap: 24px;">

    {{-- Brand Hero Banner --}}
    <div class="admin-hero-banner">
        <div style="position: relative; z-index: 2; max-width: 750px;">
            <div style="display: inline-flex; align-items: center; gap: 8px; background: rgba(255, 222, 27, 0.15); border: 1px solid rgba(255, 222, 27, 0.4); padding: 4px 14px; border-radius: 999px; margin-bottom: 12px;">
                <i data-lucide="shield-check" style="width: 14px; height: 14px; color: #ffde1b;"></i>
                <span style="color: #ffde1b; font-size: 0.76rem; font-weight: 800; letter-spacing: 0.05em; text-transform: uppercase;">System Oversight • Security & Compliance</span>
            </div>
            <h1 style="color: #ffffff; font-size: clamp(1.4rem, 2.5vw, 1.9rem); font-weight: 900; margin: 0 0 8px 0; letter-spacing: -0.02em;">
                System Audit Trails & Security Logs
            </h1>
            <p style="color: rgba(255, 255, 255, 0.85); font-size: 0.92rem; margin: 0; line-height: 1.5;">
                Immutable activity records capturing user authentications, permission checks, administrative updates, and institutional event logs.
            </p>
        </div>

        <div class="admin-hero-actions" style="flex-direction: column; align-items: flex-end; gap: 8px;">
            <button type="button" onclick="openArchiveModal()" class="btn btn-hero-gold">
                <i data-lucide="archive"></i>
                <span>Archive &amp; Cleanup Logs</span>
            </button>
            <span class="admin-hero-pill">
                <i data-lucide="lock" style="width: 12px; height: 12px; color: #ffde1b;"></i> Tamper-Proof Audit Store
            </span>
        </div>
    </div>

    {{-- System Flash Feedback Notifications --}}
    @if(session('success'))
        <div style="background: #ecfdf5; border: 1.5px solid #a7f3d0; border-radius: 12px; padding: 14px 18px; display: flex; align-items: center; gap: 12px; color: #065f46; font-size: 0.88rem; font-weight: 600;">
            <i data-lucide="check-circle" style="width: 20px; height: 20px; color: #059669; flex-shrink: 0;"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if(session('error'))
        <div style="background: #fef2f2; border: 1.5px solid #fecaca; border-radius: 12px; padding: 14px 18px; display: flex; align-items: center; gap: 12px; color: #991b1b; font-size: 0.88rem; font-weight: 600;">
            <i data-lucide="alert-octagon" style="width: 20px; height: 20px; color: #dc2626; flex-shrink: 0;"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif
    @if(session('warning'))
        <div style="background: #fffbeb; border: 1.5px solid #fde68a; border-radius: 12px; padding: 14px 18px; display: flex; align-items: center; gap: 12px; color: #92400e; font-size: 0.88rem; font-weight: 600;">
            <i data-lucide="alert-triangle" style="width: 20px; height: 20px; color: #d97706; flex-shrink: 0;"></i>
            <span>{{ session('warning') }}</span>
        </div>
    @endif

    {{-- Institutional Retention Status Overview Strip --}}
    <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 18px 24px; box-shadow: 0 4px 15px rgba(7, 9, 90, 0.03); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
        <div style="display: flex; align-items: center; gap: 14px;">
            <div style="width: 44px; height: 44px; border-radius: 12px; background: #f0fdf4; color: #16a34a; border: 1px solid #bbf7d0; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <i data-lucide="history" style="width: 22px; height: 22px;"></i>
            </div>
            <div>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <h4 style="margin: 0; font-size: 0.95rem; font-weight: 800; color: #07095a;">Institutional Retention Policy</h4>
                    <span style="background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; font-size: 0.72rem; font-weight: 800; padding: 2px 8px; border-radius: 999px;">90 Days Recommended</span>
                </div>
                <p style="margin: 3px 0 0 0; font-size: 0.8rem; color: #64748b;">
                    Oldest active record: <strong>{{ $archiveMetrics['oldest_log_date'] ? $archiveMetrics['oldest_log_date']->format('M d, Y') . ' (' . $archiveMetrics['oldest_log_date']->diffForHumans() . ')' : 'None' }}</strong>
                    &bull; <strong>{{ $archiveMetrics['archives_count'] }}</strong> compressed package{{ $archiveMetrics['archives_count'] == 1 ? '' : 's' }} stored ({{ $archiveMetrics['archives_total_size'] }})
                </p>
            </div>
        </div>

        <div style="display: flex; align-items: center; gap: 10px;">
            @if($archiveMetrics['archives_count'] > 0)
                <button type="button" onclick="document.getElementById('archives-section').scrollIntoView({behavior: 'smooth'});" class="btn" style="background: #f8fafc; border: 1.5px solid #cbd5e1; color: #07095a; padding: 8px 14px; border-radius: 8px; font-weight: 700; font-size: 0.8rem; cursor: pointer; display: inline-flex; align-items: center; gap: 6px;">
                    <i data-lucide="folder-archive" style="width: 14px; height: 14px; color: #07095a;"></i> View Archives ({{ $archiveMetrics['archives_count'] }})
                </button>
            @endif
            <button type="button" onclick="openArchiveModal()" class="btn btn-navy" style="padding: 8px 16px; border-radius: 8px; font-weight: 700; font-size: 0.8rem; display: inline-flex; align-items: center; gap: 6px; cursor: pointer;">
                <i data-lucide="archive" style="width: 14px; height: 14px; color: #ffde1b;"></i> Cleanup / Archival Wizard
            </button>
        </div>
    </div>

    {{-- Aggregate KPI Cards --}}
    <div class="audit-stats-grid">
        <div class="audit-stat-card">
            <div class="audit-stat-icon total">
                <i data-lucide="activity"></i>
            </div>
            <div>
                <div class="audit-stat-value">{{ number_format($stats['total']) }}</div>
                <div class="audit-stat-label">Total Logs</div>
            </div>
        </div>
        
        <div class="audit-stat-card">
            <div class="audit-stat-icon sec-alert">
                <i data-lucide="shield-alert"></i>
            </div>
            <div>
                <div class="audit-stat-value" style="color: #cf0707;">{{ number_format($stats['security_alerts']) }}</div>
                <div class="audit-stat-label">Security Alerts</div>
            </div>
        </div>

        <div class="audit-stat-card">
            <div class="audit-stat-icon admin">
                <i data-lucide="key-round"></i>
            </div>
            <div>
                <div class="audit-stat-value">{{ number_format($stats['admin_actions']) }}</div>
                <div class="audit-stat-label">Admin Controls</div>
            </div>
        </div>

        <div class="audit-stat-card">
            <div class="audit-stat-icon grade">
                <i data-lucide="edit-3"></i>
            </div>
            <div>
                <div class="audit-stat-value">{{ number_format($stats['grade_encodes']) }}</div>
                <div class="audit-stat-label">Grade Updates</div>
            </div>
        </div>
    </div>

    {{-- Dynamic Filtering Panel --}}
    <div class="filter-panel">
        <form method="GET" action="{{ route('admin.audit-trails.index') }}">
            <div class="filter-grid">
                <div class="filter-group" style="grid-column: span 2;">
                    <label class="filter-label" for="search">Search Details / Users</label>
                    <div style="position: relative;">
                        <i data-lucide="search" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); width: 15px; height: 15px; color: #94a3b8;"></i>
                        <input type="text" id="search" name="search" class="filter-input" style="padding-left: 36px;" value="{{ request('search') }}" placeholder="Search IP, name, action detail..." data-auto-search="true">
                    </div>
                </div>

                <div class="filter-group">
                    <label class="filter-label" for="action_type">Action Type</label>
                    <select id="action_type" name="action_type" class="filter-input" onchange="this.form.submit()">
                        <option value="">All Actions</option>
                        @foreach($actionTypes as $type)
                            <option value="{{ $type }}" {{ request('action_type') === $type ? 'selected' : '' }}>{{ $type }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="filter-group">
                    <label class="filter-label" for="role">User Role</label>
                    <select id="role" name="role" class="filter-input" onchange="this.form.submit()">
                        <option value="">All Roles</option>
                        <option value="admin" {{ request('role') === 'admin' ? 'selected' : '' }}>Admin</option>
                        <option value="teacher" {{ request('role') === 'teacher' ? 'selected' : '' }}>Teacher</option>
                        <option value="parent" {{ request('role') === 'parent' ? 'selected' : '' }}>Parent</option>
                        <option value="student" {{ request('role') === 'student' ? 'selected' : '' }}>Student</option>
                        <option value="guest" {{ request('role') === 'guest' ? 'selected' : '' }}>Guest / System</option>
                    </select>
                </div>

                <div class="filter-group">
                    <label class="filter-label" for="date">Time Range</label>
                    <select id="date" name="date" class="filter-input" onchange="this.form.submit()">
                        <option value="">All Time</option>
                        <option value="today" {{ request('date') === 'today' ? 'selected' : '' }}>Today Only</option>
                        <option value="yesterday" {{ request('date') === 'yesterday' ? 'selected' : '' }}>Yesterday</option>
                        <option value="week" {{ request('date') === 'week' ? 'selected' : '' }}>Last 7 Days</option>
                        <option value="month" {{ request('date') === 'month' ? 'selected' : '' }}>Last 30 Days</option>
                    </select>
                </div>

                <div style="display:flex; gap: 8px;">
                    <button type="submit" class="btn btn-navy" style="flex:1; justify-content:center; padding: 10px; border-radius: 10px; font-weight: 700; font-size: 0.85rem; border: none; cursor: pointer;">
                        <i data-lucide="filter" style="width:14px;height:14px;"></i> Filter
                    </button>
                    <a href="{{ route('admin.audit-trails.index') }}" class="btn" style="background: #f1f5f9; color: #475569; border-radius: 10px; justify-content:center; padding: 10px 14px; text-decoration: none;" title="Reset Filters">
                        <i data-lucide="rotate-ccw" style="width:14px;height:14px;"></i>
                    </a>
                </div>
            </div>
        </form>
    </div>

    {{-- Audit Logs Listing Card --}}
    <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04); overflow: hidden;">
        <div style="padding: 18px 24px; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
            <div>
                <h3 style="margin: 0; color: #07095a; font-size: 1.15rem; font-weight: 800;">Audit Trails Stream</h3>
                <p style="margin: 3px 0 0 0; color: #64748b; font-size: 0.82rem;">Chronological immutable security & action audit entries</p>
            </div>
            <span style="background: #f8fafc; border: 1px solid #e2e8f0; color: #07095a; font-weight: 800; font-size: 0.78rem; padding: 4px 12px; border-radius: 20px;">
                {{ $logs->total() }} Log Event{{ $logs->total() == 1 ? '' : 's' }}
            </span>
        </div>

        <div class="dashboard-table-wrap" style="border: none; border-radius: 0;">
            <div class="desktop-table-view">
                <table style="width: 100%; border-collapse: separate; border-spacing: 0;">
                    <thead>
                        <tr>
                            <th style="padding: 14px 18px; width: 150px;">Timestamp</th>
                            <th style="padding: 14px 18px; width: 170px;">User & Role</th>
                            <th style="padding: 14px 18px; width: 160px;">Action Type</th>
                            <th style="padding: 14px 18px;">Activity Description</th>
                            <th style="padding: 14px 18px; width: 130px;">IP Address</th>
                            <th style="padding: 14px 18px; width: 100px; text-align: center;">Details</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logs as $log)
                            @php
                                $actionLower = strtolower($log->action);
                                $badgeClass = 'default';
                                if (str_contains($actionLower, 'login')) $badgeClass = 'login';
                                elseif (str_contains($actionLower, 'logout')) $badgeClass = 'logout';
                                elseif (str_contains($actionLower, 'alert') || str_contains($actionLower, 'security')) $badgeClass = 'security';
                                elseif (str_contains($actionLower, 'config') || str_contains($actionLower, 'setting')) $badgeClass = 'config';
                                elseif (str_contains($actionLower, 'grade')) $badgeClass = 'grade';
                            @endphp
                            <tr style="border-bottom: 1px solid #f1f5f9; transition: background 0.15s;">
                                {{-- Timestamp --}}
                                <td style="padding: 14px 18px; vertical-align: middle;">
                                    <div style="font-weight: 800; color: #07095a; font-size: 0.85rem;">{{ $log->created_at->format('M d, Y') }}</div>
                                    <div style="font-size: 0.74rem; color: #64748b; margin-top: 2px;">{{ $log->created_at->format('h:i:s A') }}</div>
                                </td>

                                {{-- User & Role --}}
                                <td style="padding: 14px 18px; vertical-align: middle;">
                                    <div style="font-size: 0.88rem; font-weight: 800; color: #07095a; margin-bottom: 4px;">{{ $log->user_name ?: 'System Process' }}</div>
                                    <span class="role-tag {{ $log->user_role }}">{{ $log->user_role }}</span>
                                </td>

                                {{-- Action Badge --}}
                                <td style="padding: 14px 18px; vertical-align: middle;">
                                    <span class="action-badge {{ $badgeClass }}">
                                        <i data-lucide="{{ $badgeClass === 'security' ? 'alert-triangle' : ($badgeClass === 'login' ? 'log-in' : ($badgeClass === 'logout' ? 'log-out' : 'check-circle-2')) }}" style="width:12px;height:12px;"></i>
                                        {{ $log->action }}
                                    </span>
                                </td>

                                {{-- Description --}}
                                <td style="padding: 14px 18px; vertical-align: middle; font-size: 0.86rem; color: #334155; font-weight: 500; line-height: 1.45;">
                                    {{ $log->description }}
                                </td>

                                {{-- IP Address --}}
                                <td style="padding: 14px 18px; vertical-align: middle; font-family: monospace; font-size: 0.82rem; color: #64748b;">
                                    {{ $log->ip_address }}
                                </td>

                                {{-- Detail Button --}}
                                <td style="padding: 14px 18px; vertical-align: middle; text-align: center;">
                                    <button 
                                        type="button" 
                                        class="view-details-btn" 
                                        style="background: #f0f4ff; border: 1px solid #c7d7fe; color: #143a91; font-weight: 800; padding: 6px 12px; border-radius: 8px; font-size: 0.75rem; cursor: pointer; display: inline-flex; align-items: center; gap: 4px; transition: all 0.2s;"
                                        data-ip="{{ $log->ip_address }}"
                                        data-agent="{{ $log->user_agent }}"
                                        data-payload='{!! json_encode($log->payload, JSON_HEX_APOS | JSON_HEX_QUOT) !!}'
                                        data-action="{{ $log->action }}"
                                    >
                                        <i data-lucide="eye" style="width: 13px; height: 13px;"></i> Details
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="text-align: center; padding: 60px 20px;">
                                    <div style="width: 56px; height: 56px; border-radius: 50%; background: rgba(7, 9, 90, 0.05); color: #07095a; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 12px;">
                                        <i data-lucide="shield-question" style="width: 28px; height: 28px;"></i>
                                    </div>
                                    <h4 style="margin: 0 0 4px 0; color: #07095a; font-weight: 800; font-size: 1rem;">No Activity Trail Logs Found</h4>
                                    <p style="margin: 0; color: #64748b; font-size: 0.85rem;">No security or event records match the specified filters.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards View --}}
            <div class="mobile-cards-view" style="padding: 14px;">
                @forelse($logs as $log)
                    @php
                        $actionLower = strtolower($log->action);
                        $badgeClass = 'default';
                        if (str_contains($actionLower, 'login')) $badgeClass = 'login';
                        elseif (str_contains($actionLower, 'logout')) $badgeClass = 'logout';
                        elseif (str_contains($actionLower, 'alert') || str_contains($actionLower, 'security')) $badgeClass = 'security';
                        elseif (str_contains($actionLower, 'config') || str_contains($actionLower, 'setting')) $badgeClass = 'config';
                        elseif (str_contains($actionLower, 'grade')) $badgeClass = 'grade';
                    @endphp
                    <div class="portal-card-record" style="margin-bottom: 12px; border-left: 3px solid {{ $badgeClass === 'security' ? '#ef4444' : ($badgeClass === 'login' ? '#10b981' : '#07095a') }};">
                        <div class="portal-card-header" style="display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; margin-bottom: 8px;">
                            <div style="min-width: 0; flex: 1;">
                                <div style="font-weight: 800; color: #07095a; font-size: 0.95rem; word-break: break-word;">{{ $log->user_name ?: 'System Process' }}</div>
                                <div style="margin-top: 3px;">
                                    <span class="role-tag {{ $log->user_role }}">{{ $log->user_role }}</span>
                                </div>
                            </div>
                            <div style="text-align: right; flex-shrink: 0;">
                                <div style="font-weight: 700; color: #07095a; font-size: 0.8rem;">{{ $log->created_at->format('M d, Y') }}</div>
                                <div style="font-size: 0.72rem; color: #64748b;">{{ $log->created_at->format('h:i:s A') }}</div>
                            </div>
                        </div>

                        <div style="display: flex; flex-wrap: wrap; gap: 6px; align-items: center; margin-bottom: 8px;">
                            <span class="action-badge {{ $badgeClass }}" style="font-size: 0.72rem;">
                                <i data-lucide="{{ $badgeClass === 'security' ? 'alert-triangle' : ($badgeClass === 'login' ? 'log-in' : ($badgeClass === 'logout' ? 'log-out' : 'check-circle-2')) }}" style="width:11px;height:11px;"></i>
                                {{ $log->action }}
                            </span>
                            <span style="font-family: monospace; font-size: 0.75rem; color: #64748b; background: #f1f5f9; padding: 2px 6px; border-radius: 4px;">
                                {{ $log->ip_address }}
                            </span>
                        </div>

                        <div style="font-size: 0.82rem; color: #334155; line-height: 1.45; margin-bottom: 10px; word-break: break-word;">
                            {{ $log->description }}
                        </div>

                        <div style="display: flex; justify-content: flex-end; border-top: 1px dashed #e2e8f0; padding-top: 8px;">
                            <button 
                                type="button" 
                                class="view-details-btn" 
                                style="background: #f0f4ff; border: 1px solid #c7d7fe; color: #143a91; font-weight: 800; padding: 6px 14px; border-radius: 8px; font-size: 0.75rem; cursor: pointer; display: inline-flex; align-items: center; gap: 4px;"
                                data-ip="{{ $log->ip_address }}"
                                data-agent="{{ $log->user_agent }}"
                                data-payload='{!! json_encode($log->payload, JSON_HEX_APOS | JSON_HEX_QUOT) !!}'
                                data-action="{{ $log->action }}"
                            >
                                <i data-lucide="eye" style="width: 13px; height: 13px;"></i> Details
                            </button>
                        </div>
                    </div>
                @empty
                    <div style="text-align: center; padding: 40px 16px; color: #64748b;">
                        <i data-lucide="shield-question" style="width: 32px; height: 32px; margin-bottom: 8px; opacity: 0.5;"></i>
                        <h4 style="margin: 0 0 4px 0; color: #07095a; font-weight: 800; font-size: 0.95rem;">No Activity Trail Logs Found</h4>
                        <p style="margin: 0; color: #64748b; font-size: 0.8rem;">No security or event records match the specified filters.</p>
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Pagination Links --}}
        <div style="padding: 16px 24px; border-top: 1px solid #f1f5f9; background: #fafbfc;">
            {{ $logs->links() }}
        </div>
    </div>

    {{-- Long-Term Compressed Audit Archives Section --}}
    <div id="archives-section" style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04); overflow: hidden;">
        <div style="padding: 18px 24px; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; background: #fafbfc;">
            <div>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <i data-lucide="archive" style="width: 18px; height: 18px; color: #07095a;"></i>
                    <h3 style="margin: 0; color: #07095a; font-size: 1.05rem; font-weight: 800;">Long-Term Compressed Audit Archives</h3>
                </div>
                <p style="margin: 3px 0 0 0; color: #64748b; font-size: 0.8rem;">
                    Verified ZIP packages containing complete JSON &amp; CSV log dumps and SHA256 integrity manifests.
                </p>
            </div>
            <div style="display: flex; align-items: center; gap: 8px;">
                <span style="font-size: 0.78rem; font-weight: 700; color: #475569;">
                    Total Archive Footprint: <strong>{{ $archiveMetrics['archives_total_size'] }}</strong>
                </span>
            </div>
        </div>

        @if(count($archiveMetrics['archives_list']) > 0)
            <div class="dashboard-table-wrap" style="border: none; border-radius: 0;">
                <div class="desktop-table-view">
                    <table style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr style="background: #07095a; color: #ffffff;">
                                <th style="padding: 12px 18px; font-size: 0.72rem; text-transform: uppercase;">Archive Filename</th>
                                <th style="padding: 12px 18px; font-size: 0.72rem; text-transform: uppercase;">Retention Scope</th>
                                <th style="padding: 12px 18px; font-size: 0.72rem; text-transform: uppercase; text-align: center;">Records Purged</th>
                                <th style="padding: 12px 18px; font-size: 0.72rem; text-transform: uppercase;">Date Archived</th>
                                <th style="padding: 12px 18px; font-size: 0.72rem; text-transform: uppercase;">File Size</th>
                                <th style="padding: 12px 18px; font-size: 0.72rem; text-transform: uppercase; text-align: right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($archiveMetrics['archives_list'] as $arc)
                                <tr style="border-bottom: 1px solid #f1f5f9;">
                                    <td style="padding: 12px 18px;">
                                        <div style="font-weight: 800; color: #07095a; font-size: 0.84rem; display: flex; align-items: center; gap: 6px; font-family: monospace;">
                                            <i data-lucide="file-archive" style="width: 14px; height: 14px; color: #d97706;"></i>
                                            {{ $arc['filename'] }}
                                        </div>
                                        <div style="font-size: 0.72rem; color: #64748b; margin-top: 2px;">
                                            Archived by: {{ $arc['archived_by'] }} &bull; Span: {{ $arc['oldest_record'] ?? 'N/A' }} – {{ $arc['newest_record'] ?? 'N/A' }}
                                        </div>
                                    </td>
                                    <td style="padding: 12px 18px;">
                                        <span style="display: inline-block; padding: 2px 8px; border-radius: 6px; background: #eff6ff; color: #1e40af; font-size: 0.74rem; font-weight: 700;">
                                            {{ $arc['retention_policy'] }}
                                        </span>
                                    </td>
                                    <td style="padding: 12px 18px; text-align: center; font-weight: 800; color: #07095a;">
                                        {{ $arc['records_count'] ? number_format($arc['records_count']) : 'N/A' }}
                                    </td>
                                    <td style="padding: 12px 18px; font-size: 0.8rem; color: #475569;">
                                        {{ $arc['created_at']->format('M d, Y - h:i A') }}
                                    </td>
                                    <td style="padding: 12px 18px; font-weight: 700; color: #16a34a; font-size: 0.82rem;">
                                        {{ $arc['size_formatted'] }}
                                    </td>
                                    <td style="padding: 12px 18px; text-align: right;">
                                        <div style="display: inline-flex; align-items: center; gap: 6px;">
                                            <a href="{{ route('admin.audit-trails.archives.download', ['filename' => $arc['filename']]) }}" class="btn" style="background: #07095a; color: #ffffff; padding: 6px 12px; border-radius: 6px; font-size: 0.76rem; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 5px;">
                                                <i data-lucide="download" style="width: 13px; height: 13px; color: #ffde1b;"></i> Download
                                            </a>
                                            <form method="POST" action="{{ route('admin.audit-trails.archives.destroy', ['filename' => $arc['filename']]) }}" onsubmit="return confirm('Are you sure you want to permanently delete this compressed archive package? This cannot be undone.');" style="margin: 0; display: inline;">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn" style="background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; padding: 6px 10px; border-radius: 6px; font-size: 0.76rem; font-weight: 700; cursor: pointer;">
                                                    <i data-lucide="trash-2" style="width: 13px; height: 13px;"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Cards View --}}
                <div class="mobile-cards-view" style="padding: 14px;">
                    @foreach($archiveMetrics['archives_list'] as $arc)
                    <div class="portal-card-record" style="margin-bottom: 12px; border-left: 3px solid #d97706;">
                        <div class="portal-card-header" style="display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; margin-bottom: 6px;">
                            <div style="min-width: 0; flex: 1;">
                                <div style="font-weight: 800; color: #07095a; font-size: 0.85rem; font-family: monospace; word-break: break-all; display: flex; align-items: center; gap: 4px;">
                                    <i data-lucide="file-archive" style="width: 14px; height: 14px; color: #d97706; flex-shrink: 0;"></i>
                                    {{ $arc['filename'] }}
                                </div>
                            </div>
                            <div style="text-align: right; flex-shrink: 0;">
                                <span style="font-weight: 700; color: #16a34a; font-size: 0.8rem;">{{ $arc['size_formatted'] }}</span>
                            </div>
                        </div>

                        <div style="display: flex; flex-wrap: wrap; gap: 6px; align-items: center; margin-bottom: 8px;">
                            <span style="display: inline-block; padding: 2px 8px; border-radius: 6px; background: #eff6ff; color: #1e40af; font-size: 0.72rem; font-weight: 700;">
                                {{ $arc['retention_policy'] }}
                            </span>
                            <span style="font-size: 0.72rem; color: #475569; font-weight: 700;">
                                {{ $arc['records_count'] ? number_format($arc['records_count']) . ' records' : 'N/A' }}
                            </span>
                        </div>

                        <div style="font-size: 0.74rem; color: #64748b; margin-bottom: 10px; line-height: 1.4;">
                            Archived by: {{ $arc['archived_by'] }} &bull; {{ $arc['created_at']->format('M d, Y - h:i A') }}
                        </div>

                        <div style="display: flex; gap: 6px; justify-content: flex-end; align-items: center; border-top: 1px dashed #e2e8f0; padding-top: 8px;">
                            <a href="{{ route('admin.audit-trails.archives.download', ['filename' => $arc['filename']]) }}" class="btn" style="background: #07095a; color: #ffffff; padding: 6px 12px; border-radius: 6px; font-size: 0.75rem; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 4px;">
                                <i data-lucide="download" style="width: 12px; height: 12px; color: #ffde1b;"></i> Download
                            </a>
                            <form method="POST" action="{{ route('admin.audit-trails.archives.destroy', ['filename' => $arc['filename']]) }}" onsubmit="return confirm('Are you sure you want to permanently delete this compressed archive package? This cannot be undone.');" style="margin: 0; display: inline;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn" style="background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; padding: 6px 10px; border-radius: 6px; font-size: 0.75rem; font-weight: 700; cursor: pointer;" title="Delete">
                                    <i data-lucide="trash-2" style="width: 12px; height: 12px;"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        @else
            <div style="text-align: center; padding: 36px 20px; color: #64748b;">
                <i data-lucide="archive" style="width: 36px; height: 36px; color: #cbd5e1; margin-bottom: 8px;"></i>
                <div style="font-weight: 700; font-size: 0.95rem; color: #475569;">No Archive Packages Yet</div>
                <div style="font-size: 0.8rem; color: #94a3b8; max-width: 460px; margin: 4px auto 14px auto;">
                    Use the Retention &amp; Cleanup Wizard to export older audit logs into verified compressed ZIP files and free up active table capacity.
                </div>
                <button type="button" onclick="openArchiveModal()" class="btn btn-navy btn-sm" style="font-weight: 700;">
                    <i data-lucide="play" style="width: 13px; height: 13px; color: #ffde1b;"></i> Open Archival Wizard
                </button>
            </div>
        @endif
    </div>

</div>

{{-- Details Diagnostics Modal Dialog --}}
<div class="audit-modal" id="details-modal">
    <div class="audit-modal-content">
        <div class="audit-modal-header">
            <h4 style="margin: 0; display:flex; align-items:center; gap: 8px; font-size: 1rem; font-weight: 800; color: #ffffff;">
                <i data-lucide="shield-check" style="width: 18px; height: 18px; color: #ffde1b;"></i> Audit Activity Diagnostics
            </h4>
            <button type="button" id="close-modal-btn" style="background: none; border: none; color: #ffffff; cursor: pointer; display: flex; align-items: center; justify-content: center; padding: 4px;">
                <i data-lucide="x" style="width: 18px; height: 18px;"></i>
            </button>
        </div>
        <div class="audit-modal-body">
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 16px;">
                <strong style="font-size: 0.72rem; text-transform: uppercase; color: #64748b; display: block; margin-bottom: 4px; letter-spacing: 0.04em;">Client IP Address</strong>
                <span id="modal-ip" style="font-family: monospace; font-size: 0.95rem; font-weight: 800; color: #07095a;"></span>
            </div>

            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 16px;">
                <strong style="font-size: 0.72rem; text-transform: uppercase; color: #64748b; display: block; margin-bottom: 4px; letter-spacing: 0.04em;">User Agent / Client Fingerprint</strong>
                <p id="modal-agent" style="font-size: 0.82rem; color: #334155; margin: 0; line-height: 1.45; font-weight: 600;"></p>
            </div>

            <div id="payload-container">
                <strong style="font-size: 0.72rem; text-transform: uppercase; color: #64748b; display: block; margin-bottom: 6px; letter-spacing: 0.04em;">Activity Payload (Structured JSON)</strong>
                <pre class="payload-pre"><code id="modal-payload"></code></pre>
            </div>
        </div>
    </div>
</div>

{{-- Audit Trail Archival & Retention Cleanup Modal --}}
<div class="audit-modal" id="archive-modal">
    <div class="audit-modal-content" style="width: min(94%, 660px); max-height: 90vh; display: flex; flex-direction: column;">
        <div class="audit-modal-header" style="background: #07095a; padding: 16px 22px; display: flex; justify-content: space-between; align-items: center;">
            <h4 style="margin: 0; display: flex; align-items: center; gap: 8px; font-size: 1.05rem; font-weight: 800; color: #ffffff;">
                <i data-lucide="archive" style="width: 18px; height: 18px; color: #ffde1b;"></i>
                Audit Log Archival &amp; Retention Cleanup
            </h4>
            <button type="button" onclick="closeArchiveModal()" style="background: none; border: none; color: #ffffff; cursor: pointer; display: flex; align-items: center; justify-content: center; padding: 4px;">
                <i data-lucide="x" style="width: 18px; height: 18px;"></i>
            </button>
        </div>

        <form method="POST" action="{{ route('admin.audit-trails.archive') }}" id="auditArchiveForm" style="margin: 0; display: flex; flex-direction: column; overflow-y: auto;">
            @csrf
            <div class="audit-modal-body" style="padding: 20px 24px; display: flex; flex-direction: column; gap: 16px;">

                {{-- Best Retention Policy Explainer Box --}}
                <div style="background: #f0fdf4; border: 1.5px solid #86efac; border-radius: 12px; padding: 14px 16px;">
                    <div style="display: flex; align-items: flex-start; gap: 10px;">
                        <i data-lucide="shield-check" style="width: 20px; height: 20px; color: #16a34a; flex-shrink: 0; margin-top: 2px;"></i>
                        <div style="font-size: 0.82rem; color: #166534; line-height: 1.45;">
                            <strong style="color: #14532d; font-size: 0.86rem; display: block; margin-bottom: 2px;">
                                Best Retention Policy Standard (90-Day Active Horizon)
                            </strong>
                            In compliance with institutional security and audit guidelines, active database logs are retained for <strong>90 days</strong> for fast live searches. Older logs are compiled into structured JSON &amp; CSV formats, verified with SHA256 hashes, compressed into long-term ZIP storage, and safely purged.
                        </div>
                    </div>
                </div>

                {{-- Retention Policy Selection Cards --}}
                <div>
                    <label style="font-weight: 800; color: #07095a; font-size: 0.84rem; text-transform: uppercase; letter-spacing: 0.04em; display: block; margin-bottom: 8px;">
                        Select Retention Threshold:
                    </label>

                    <div style="display: flex; flex-direction: column; gap: 8px;">
                        {{-- Policy 1: 90 Days (Recommended) --}}
                        <label class="policy-radio-card" style="border: 2px solid #07095a; background: #fafbfc; border-radius: 10px; padding: 12px 14px; display: flex; align-items: flex-start; gap: 10px; cursor: pointer;">
                            <input type="radio" name="policy" value="90_days" checked onchange="toggleCustomDate(false)" style="margin-top: 3px; accent-color: #07095a;">
                            <div style="flex: 1;">
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <strong style="font-size: 0.88rem; color: #07095a;">90 Days Active Retention <span style="background: #ffde1b; color: #07095a; font-size: 0.68rem; font-weight: 800; padding: 1px 6px; border-radius: 4px; margin-left: 6px;">RECOMMENDED</span></strong>
                                    <span style="font-size: 0.78rem; font-weight: 700; color: {{ $archiveMetrics['count_older_90'] > 0 ? '#16a34a' : '#94a3b8' }};">
                                        {{ number_format($archiveMetrics['count_older_90']) }} logs eligible
                                    </span>
                                </div>
                                <div style="font-size: 0.76rem; color: #64748b; margin-top: 2px;">
                                    Purge records before {{ now()->subDays(90)->format('M d, Y') }}. Balances query performance with standard compliance.
                                </div>
                            </div>
                        </label>

                        {{-- Policy 2: 30 Days (Space Saver) --}}
                        <label class="policy-radio-card" style="border: 1px solid #cbd5e1; border-radius: 10px; padding: 12px 14px; display: flex; align-items: flex-start; gap: 10px; cursor: pointer;">
                            <input type="radio" name="policy" value="30_days" onchange="toggleCustomDate(false)" style="margin-top: 3px; accent-color: #07095a;">
                            <div style="flex: 1;">
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <strong style="font-size: 0.88rem; color: #07095a;">30 Days Active Retention (Aggressive Cleanup)</strong>
                                    <span style="font-size: 0.78rem; font-weight: 700; color: {{ $archiveMetrics['count_older_30'] > 0 ? '#16a34a' : '#94a3b8' }};">
                                        {{ number_format($archiveMetrics['count_older_30']) }} logs eligible
                                    </span>
                                </div>
                                <div style="font-size: 0.76rem; color: #64748b; margin-top: 2px;">
                                    Purge records before {{ now()->subDays(30)->format('M d, Y') }}. Recommended for freeing database space immediately.
                                </div>
                            </div>
                        </label>

                        {{-- Policy 3: 60 Days --}}
                        <label class="policy-radio-card" style="border: 1px solid #cbd5e1; border-radius: 10px; padding: 12px 14px; display: flex; align-items: flex-start; gap: 10px; cursor: pointer;">
                            <input type="radio" name="policy" value="60_days" onchange="toggleCustomDate(false)" style="margin-top: 3px; accent-color: #07095a;">
                            <div style="flex: 1;">
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <strong style="font-size: 0.88rem; color: #07095a;">60 Days Active Retention</strong>
                                    <span style="font-size: 0.78rem; font-weight: 700; color: {{ $archiveMetrics['count_older_60'] > 0 ? '#16a34a' : '#94a3b8' }};">
                                        {{ number_format($archiveMetrics['count_older_60']) }} logs eligible
                                    </span>
                                </div>
                                <div style="font-size: 0.76rem; color: #64748b; margin-top: 2px;">
                                    Purge records before {{ now()->subDays(60)->format('M d, Y') }}.
                                </div>
                            </div>
                        </label>

                        {{-- Policy 4: 180 Days --}}
                        <label class="policy-radio-card" style="border: 1px solid #cbd5e1; border-radius: 10px; padding: 12px 14px; display: flex; align-items: flex-start; gap: 10px; cursor: pointer;">
                            <input type="radio" name="policy" value="180_days" onchange="toggleCustomDate(false)" style="margin-top: 3px; accent-color: #07095a;">
                            <div style="flex: 1;">
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <strong style="font-size: 0.88rem; color: #07095a;">180 Days Active Retention (Semi-Annual)</strong>
                                    <span style="font-size: 0.78rem; font-weight: 700; color: {{ $archiveMetrics['count_older_180'] > 0 ? '#16a34a' : '#94a3b8' }};">
                                        {{ number_format($archiveMetrics['count_older_180']) }} logs eligible
                                    </span>
                                </div>
                                <div style="font-size: 0.76rem; color: #64748b; margin-top: 2px;">
                                    Purge records before {{ now()->subDays(180)->format('M d, Y') }}. Keeps a full 6-month live audit window.
                                </div>
                            </div>
                        </label>

                        {{-- Policy 5: 365 Days --}}
                        <label class="policy-radio-card" style="border: 1px solid #cbd5e1; border-radius: 10px; padding: 12px 14px; display: flex; align-items: flex-start; gap: 10px; cursor: pointer;">
                            <input type="radio" name="policy" value="365_days" onchange="toggleCustomDate(false)" style="margin-top: 3px; accent-color: #07095a;">
                            <div style="flex: 1;">
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <strong style="font-size: 0.88rem; color: #07095a;">365 Days (1 Full Academic Year)</strong>
                                    <span style="font-size: 0.78rem; font-weight: 700; color: {{ $archiveMetrics['count_older_365'] > 0 ? '#16a34a' : '#94a3b8' }};">
                                        {{ number_format($archiveMetrics['count_older_365']) }} logs eligible
                                    </span>
                                </div>
                                <div style="font-size: 0.76rem; color: #64748b; margin-top: 2px;">
                                    Purge records older than 1 full calendar year.
                                </div>
                            </div>
                        </label>

                        {{-- Policy 6: Custom Cutoff Date --}}
                        <label class="policy-radio-card" style="border: 1px solid #cbd5e1; border-radius: 10px; padding: 12px 14px; display: flex; align-items: flex-start; gap: 10px; cursor: pointer;">
                            <input type="radio" name="policy" value="custom" onchange="toggleCustomDate(true)" style="margin-top: 3px; accent-color: #07095a;">
                            <div style="flex: 1;">
                                <strong style="font-size: 0.88rem; color: #07095a;">Specific Cutoff Date</strong>
                                <div style="font-size: 0.76rem; color: #64748b; margin-top: 2px;">
                                    Archive and delete all audit trail entries created prior to a specified calendar date.
                                </div>
                                <div id="custom-date-container" style="display: none; margin-top: 8px;">
                                    <input type="date" name="custom_date" id="custom_date" max="{{ date('Y-m-d') }}" class="filter-input" style="width: 100%; max-width: 240px; padding: 6px 10px; font-size: 0.85rem;">
                                </div>
                            </div>
                        </label>
                    </div>
                </div>

                {{-- Administrative Memo / Notes --}}
                <div>
                    <label style="font-weight: 700; color: #475569; font-size: 0.78rem; text-transform: uppercase; display: block; margin-bottom: 4px;">
                        Administrative Memo (Optional):
                    </label>
                    <input type="text" name="notes" placeholder="e.g., Q1 Archival &amp; routine DB cleanup per security policy" class="filter-input" style="width: 100%;">
                </div>

                {{-- Safety Verification Guarantee Box --}}
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 12px 14px;">
                    <div style="font-size: 0.76rem; color: #475569; line-height: 1.45;">
                        <strong style="color: #07095a; display: block; margin-bottom: 4px;">
                            🛡 Automated Integrity Verification Process:
                        </strong>
                        <ul style="margin: 0; padding-left: 18px;">
                            <li>Generates verified JSON &amp; CSV records inside a ZIP package with SHA256 checksums.</li>
                            <li>Re-opens the generated ZIP file to test structure, manifest reconciliation, and entry integrity.</li>
                            <li><strong>Only upon 100% verification</strong> will the matching entries be deleted from the active table.</li>
                        </ul>
                    </div>
                </div>

                {{-- Confirmation Checkbox --}}
                <label style="display: flex; align-items: flex-start; gap: 8px; cursor: pointer; font-size: 0.82rem; color: #1e293b; background: #fffbeb; padding: 10px 12px; border-radius: 8px; border: 1px solid #fde68a;">
                    <input type="checkbox" id="confirmArchiveCheckbox" required style="margin-top: 3px; accent-color: #07095a;">
                    <span>I authorize exporting the selected audit records to a compressed archive in long-term storage and purging them from the active database table.</span>
                </label>

            </div>

            <div style="padding: 14px 24px; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; gap: 10px; background: #f8fafc;">
                <button type="button" onclick="closeArchiveModal()" class="btn" style="background: #ffffff; border: 1px solid #cbd5e1; color: #475569; padding: 9px 18px; border-radius: 8px; font-weight: 700; font-size: 0.84rem; cursor: pointer;">
                    Cancel
                </button>
                <button type="submit" id="btnRunArchive" class="btn" style="background: #07095a; color: #ffffff; padding: 9px 22px; border-radius: 8px; font-weight: 800; font-size: 0.84rem; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 8px;">
                    <i data-lucide="shield-check" style="width: 15px; height: 15px; color: #ffde1b;"></i>
                    <span>Execute Verified Archive &amp; Purge</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openArchiveModal() {
        const modal = document.getElementById('archive-modal');
        if (modal) modal.classList.add('active');
    }

    function closeArchiveModal() {
        const modal = document.getElementById('archive-modal');
        if (modal) modal.classList.remove('active');
    }

    function toggleCustomDate(isCustom) {
        const container = document.getElementById('custom-date-container');
        const input = document.getElementById('custom_date');
        if (!container || !input) return;

        if (isCustom) {
            container.style.display = 'block';
            input.required = true;
            input.focus();
        } else {
            container.style.display = 'none';
            input.required = false;
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        const modal = document.getElementById('details-modal');
        const closeModalBtn = document.getElementById('close-modal-btn');
        const modalIp = document.getElementById('modal-ip');
        const modalAgent = document.getElementById('modal-agent');
        const modalPayload = document.getElementById('modal-payload');
        const payloadContainer = document.getElementById('payload-container');

        document.querySelectorAll('.view-details-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                const ip = btn.getAttribute('data-ip');
                const agent = btn.getAttribute('data-agent');
                const payloadStr = btn.getAttribute('data-payload');

                modalIp.textContent = ip || 'N/A';
                modalAgent.textContent = agent || 'N/A';

                try {
                    const parsed = JSON.parse(payloadStr);
                    if (parsed && Object.keys(parsed).length > 0) {
                        modalPayload.textContent = JSON.stringify(parsed, null, 2);
                        payloadContainer.style.display = 'block';
                    } else {
                        payloadContainer.style.display = 'none';
                    }
                } catch (e) {
                    payloadContainer.style.display = 'none';
                }

                modal.classList.add('active');
            });
        });

        const closeModal = () => modal.classList.remove('active');

        if (closeModalBtn) closeModalBtn.addEventListener('click', closeModal);
        if (modal) {
            modal.addEventListener('click', (e) => {
                if (e.target === modal) closeModal();
            });
        }

        const archiveModal = document.getElementById('archive-modal');
        if (archiveModal) {
            archiveModal.addEventListener('click', (e) => {
                if (e.target === archiveModal) closeArchiveModal();
            });
        }

        const archiveForm = document.getElementById('auditArchiveForm');
        if (archiveForm) {
            archiveForm.addEventListener('submit', function(e) {
                const btn = document.getElementById('btnRunArchive');
                if (btn) {
                    btn.disabled = true;
                    btn.style.opacity = '0.7';
                    btn.innerHTML = '<i data-lucide="loader" class="spin-icon" style="width: 15px; height: 15px;"></i> Verifying &amp; Compressing...';
                }
            });
        }
    });
</script>
@endsection
