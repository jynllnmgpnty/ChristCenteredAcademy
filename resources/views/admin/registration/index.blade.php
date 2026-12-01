@extends('layouts.dashboard')

@section('title', 'Registration Hub - Admin')
@section('page_title', $tab === 'parents' ? 'Parents & Guardians' : 'Registration Hub')

@section('content')
<style>
    /* ─── CCA System Theme & Registration Hub ─── */
    .reg-module-wrap {
        display: flex;
        flex-direction: column;
        gap: 20px;
        font-family: var(--font-body, 'Open Sans', sans-serif);
    }

    /* System Status Chips Bar for Registration Tabs */
    .reg-nav-tabs {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        align-items: center;
    }
    .reg-nav-chip {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 8px 18px;
        border-radius: var(--radius-full, 9999px);
        border: 1.5px solid #cbd5e1;
        background: #ffffff;
        font-family: var(--font-heading, 'Montserrat', sans-serif);
        font-size: 0.8rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        color: #475569;
        text-decoration: none;
        transition: all 0.2s ease;
        box-shadow: 0 1px 3px rgba(0,0,0,0.03);
    }
    .reg-nav-chip:hover {
        border-color: #07095a;
        color: #07095a;
        transform: translateY(-1px);
    }
    .reg-nav-chip.active {
        background: #07095a;
        border-color: #07095a;
        color: #ffffff;
        box-shadow: 0 4px 12px rgba(7, 9, 90, 0.25);
    }
    .reg-nav-chip .chip-count {
        font-size: 0.74rem;
        font-weight: 800;
        background: rgba(0, 0, 0, 0.08);
        padding: 2px 8px;
        border-radius: 999px;
    }
    .reg-nav-chip.active .chip-count {
        background: #ffde1b;
        color: #07095a;
    }

    /* Card Panels */
    .card {
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid #e2e8f0;
        padding: 24px;
        box-shadow: 0 4px 20px rgba(7, 9, 90, 0.03);
    }
    .card-title-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 18px;
        border-bottom: 1px solid #f1f5f9;
        padding-bottom: 14px;
    }
    .card-title-bar h3 {
        margin: 0;
        font-family: var(--font-heading, 'Montserrat', sans-serif);
        font-size: 1.05rem;
        font-weight: 800;
        color: #07095a;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    /* Filter & Search Bar */
    .reg-filter-card {
        padding: 16px 20px;
        border-radius: 14px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        margin-bottom: 20px;
        display: flex;
        gap: 12px;
        flex-wrap: wrap;
        align-items: center;
    }
    .reg-filter-form {
        display: flex;
        gap: 12px;
        flex-wrap: wrap;
        align-items: center;
        width: 100%;
    }
    .reg-search-wrap {
        flex: 2;
        min-width: 250px;
        position: relative;
    }
    .reg-search-wrap i,
    .reg-search-wrap svg {
        position: absolute;
        left: 14px;
        top: 50%;
        transform: translateY(-50%);
        width: 16px !important;
        height: 16px !important;
        color: #94a3b8;
        pointer-events: none;
        z-index: 2;
    }
    .reg-search-input {
        width: 100%;
        height: 40px;
        padding-left: 40px;
        padding-right: 14px;
        border-radius: 10px;
        border: 1.5px solid #cbd5e1;
        background: #ffffff;
        font-size: 0.86rem;
        color: #1e293b;
        outline: none;
        box-sizing: border-box;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .reg-search-input:focus {
        border-color: #07095a;
        box-shadow: 0 0 0 3px rgba(7, 9, 90, 0.1);
    }
    .reg-select-pill {
        height: 40px;
        padding: 0 14px;
        border-radius: 10px;
        border: 1.5px solid #cbd5e1;
        background: #ffffff;
        font-size: 0.84rem;
        color: #1e293b;
        outline: none;
        cursor: pointer;
        transition: border-color 0.15s ease;
    }
    .reg-select-pill:focus {
        border-color: #07095a;
    }

    /* Floating Multi-Select Bulk Bar */
    .system-bulk-bar {
        position: fixed;
        left: 50%;
        transform: translateX(-50%);
        bottom: calc(24px + env(safe-area-inset-bottom, 0px));
        background: #07095a;
        color: #ffffff;
        border-radius: 16px;
        padding: 10px 18px 10px 22px;
        display: none;
        align-items: center;
        gap: 16px;
        flex-wrap: wrap;
        box-shadow: 0 12px 36px rgba(7, 9, 90, 0.45);
        z-index: 1000;
        border: 2px solid #ffde1b;
        animation: slideUpBulk 0.25s cubic-bezier(0.16, 1, 0.3, 1);
    }
    @keyframes slideUpBulk {
        from { transform: translate(-50%, 20px); opacity: 0; }
        to { transform: translate(-50%, 0); opacity: 1; }
    }
    .system-bulk-bar.visible {
        display: flex;
    }
    .system-bulk-bar .bulk-count {
        font-family: var(--font-heading, sans-serif);
        font-weight: 800;
        color: #ffde1b;
        font-size: 0.92rem;
    }
    .btn-bulk-activate {
        background: #ffde1b !important;
        color: #07095a !important;
        font-family: var(--font-heading, sans-serif);
        font-weight: 800 !important;
        font-size: 0.8rem !important;
        padding: 7px 18px !important;
        border-radius: 9999px !important;
        border: none !important;
        cursor: pointer !important;
        display: inline-flex !important;
        align-items: center !important;
        gap: 6px !important;
        text-transform: uppercase !important;
        letter-spacing: 0.03em !important;
        box-shadow: 0 4px 14px rgba(255, 222, 27, 0.4) !important;
        transition: all 0.18s ease !important;
    }
    .btn-bulk-activate:hover {
        background: #f5d410 !important;
        transform: translateY(-1px) !important;
        box-shadow: 0 6px 18px rgba(255, 222, 27, 0.5) !important;
    }
    .btn-bulk-deselect {
        background: #ffffff !important;
        color: #07095a !important;
        font-family: var(--font-heading, sans-serif);
        font-weight: 800 !important;
        font-size: 0.8rem !important;
        padding: 7px 16px !important;
        border-radius: 9999px !important;
        border: 1.5px solid #cbd5e1 !important;
        cursor: pointer !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        text-transform: uppercase !important;
        letter-spacing: 0.03em !important;
        transition: all 0.18s ease !important;
    }
    .btn-bulk-deselect:hover {
        background: #fef2f2 !important;
        color: #cf0707 !important;
        border-color: #fca5a5 !important;
    }
    .mobile-select-toolbar {
        display: none;
    }
    @media (max-width: 768px) {
        .mobile-select-toolbar {
            display: flex !important;
        }
        .system-bulk-bar {
            bottom: calc(75px + env(safe-area-inset-bottom, 0px) + 10px);
            width: calc(100vw - 24px);
            max-width: 480px;
            justify-content: center;
            padding: 10px 14px;
            gap: 10px;
        }
        .btn-bulk-activate,
        .btn-bulk-deselect {
            font-size: 0.74rem !important;
            padding: 6px 12px !important;
        }
    }

    /* System Modal */
    .system-modal-scrim {
        position: fixed;
        inset: 0;
        background: rgba(7, 9, 90, 0.6);
        backdrop-filter: blur(4px);
        display: none;
        place-items: center;
        padding: 16px;
        z-index: 2000;
        overflow-y: auto;
    }
    .system-modal-scrim.open {
        display: grid;
    }
    .system-modal-card {
        background: #ffffff;
        border-radius: 16px;
        width: 100%;
        max-width: 540px;
        box-shadow: 0 20px 45px rgba(7, 9, 90, 0.2);
        display: flex;
        flex-direction: column;
        border: 1px solid #e2e8f0;
        overflow: hidden;
    }
    .system-modal-head {
        padding: 18px 24px;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: #f8fafc;
    }
    .system-modal-head h3 {
        margin: 0;
        font-family: var(--font-heading);
        color: #07095a;
        font-size: 1.15rem;
        font-weight: 800;
    }
    .system-modal-body {
        padding: 22px 24px;
        display: flex;
        flex-direction: column;
        gap: 16px;
    }
    .system-modal-foot {
        padding: 16px 24px;
        border-top: 1px solid #e2e8f0;
        display: flex;
        gap: 10px;
        justify-content: flex-end;
        background: #f8fafc;
    }

    .form-field-group {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }
    .form-field-group label {
        font-family: var(--font-heading);
        font-size: 0.78rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #334155;
    }
    .form-field-group select,
    .form-field-group input {
        width: 100%;
        height: 42px;
        padding: 8px 14px;
        border-radius: 10px;
        border: 1.5px solid #cbd5e1;
        font-size: 0.88rem;
        color: #1e293b;
        background: #ffffff;
        box-sizing: border-box;
    }
    .form-field-group select:focus,
    .form-field-group input:focus {
        border-color: #07095a;
        box-shadow: 0 0 0 3px rgba(7, 9, 90, 0.12);
        outline: none;
    }
</style>

<div class="reg-module-wrap">
    {{-- Shared Brand Hero Banner --}}
    <div class="admin-hero-banner">
        <div class="admin-hero-content">
            <div style="display: inline-flex; align-items: center; gap: 8px; background: rgba(255, 222, 27, 0.15); border: 1px solid rgba(255, 222, 27, 0.35); padding: 4px 12px; border-radius: 999px; margin-bottom: 10px; width: fit-content;">
                <span style="width: 8px; height: 8px; border-radius: 50%; background: #ffde1b; display: inline-block; box-shadow: 0 0 8px #ffde1b;"></span>
                <span style="color: #ffde1b; font-size: 0.74rem; font-weight: 800; letter-spacing: 0.05em; text-transform: uppercase;">Learner Provisioning</span>
            </div>
            <h1 class="admin-hero-title">
                {{ $tab === 'parents' ? 'Parents & Guardians Directory' : 'Registration & Admissions Hub' }}
            </h1>
            <p class="admin-hero-subtitle">
                {{ $tab === 'parents' 
                    ? 'Manage registered guardians, review linked siblings, and establish learner-family relationships.' 
                    : 'Actionable work queue of learners who still require parent linkage or portal credential dispatch.' }}
            </p>
        </div>
        <div class="admin-hero-actions">
            <a href="{{ route('admin.students.create') }}" class="btn btn-hero-glass btn-sm">
                <i data-lucide="user-plus"></i> <span>Register New Student</span>
            </a>
            <a href="{{ route('admin.parents.create') }}" class="btn btn-hero-glass btn-sm">
                <i data-lucide="users"></i> <span>Register New Parent</span>
            </a>
            <a href="{{ route('admin.students.import') }}" class="btn btn-hero-glass btn-sm">
                <i data-lucide="upload"></i> <span>Bulk Import</span>
            </a>
            @if($tab === 'students' && ($readyToActivateCount ?? 0) > 0)
                <button type="button" class="btn btn-gold btn-sm" onclick="triggerBatchReadyActivation()">
                    <i data-lucide="send"></i> <span>Activate All Ready ({{ $readyToActivateCount }})</span>
                </button>
            @endif
        </div>
    </div>

    {{-- System Stat Grid for Action Items --}}
    @if($tab === 'students')
        <div class="admin-stat-grid">
            <a href="{{ route('admin.registration.index', ['tab' => 'students', 'queue_filter' => 'need_parent']) }}" class="admin-stat-card" style="text-decoration: none; color: inherit; {{ ($queueFilter ?? '') === 'need_parent' ? 'border-color: #ffde1b; box-shadow: 0 4px 16px rgba(255, 222, 27, 0.2);' : '' }}">
                <div class="admin-stat-icon icon-gold">
                    <i data-lucide="user-x" style="width: 22px; height: 22px;"></i>
                </div>
                <div>
                    <div class="admin-stat-val">{{ number_format($needParentCount ?? 0) }}</div>
                    <div class="admin-stat-label">Need Parent Info</div>
                    <div class="admin-stat-meta">Pending guardian link</div>
                </div>
            </a>

            <a href="{{ route('admin.registration.index', ['tab' => 'students', 'queue_filter' => 'ready']) }}" class="admin-stat-card" style="text-decoration: none; color: inherit; {{ ($queueFilter ?? '') === 'ready' ? 'border-color: #047857; box-shadow: 0 4px 16px rgba(4, 120, 87, 0.12);' : '' }}">
                <div class="admin-stat-icon icon-emerald">
                    <i data-lucide="send" style="width: 22px; height: 22px;"></i>
                </div>
                <div>
                    <div class="admin-stat-val">{{ number_format($readyToActivateCount ?? 0) }}</div>
                    <div class="admin-stat-label">Ready to Activate</div>
                    <div class="admin-stat-meta">Has valid parent email</div>
                </div>
            </a>

            <a href="{{ route('admin.registration.index', ['tab' => 'students', 'queue_filter' => 'need_email']) }}" class="admin-stat-card" style="text-decoration: none; color: inherit; {{ ($queueFilter ?? '') === 'need_email' ? 'border-color: #cf0707; box-shadow: 0 4px 16px rgba(207, 7, 7, 0.12);' : '' }}">
                <div class="admin-stat-icon icon-red">
                    <i data-lucide="mail-warning" style="width: 22px; height: 22px;"></i>
                </div>
                <div>
                    <div class="admin-stat-val">{{ number_format($needValidEmailCount ?? 0) }}</div>
                    <div class="admin-stat-label">Need Valid Email</div>
                    <div class="admin-stat-meta">Missing Gmail destination</div>
                </div>
            </a>

            <a href="{{ route('admin.registration.index', ['tab' => 'students']) }}" class="admin-stat-card" style="text-decoration: none; color: inherit; {{ empty($queueFilter) ? 'border-color: #07095a; box-shadow: 0 4px 16px rgba(7, 9, 90, 0.08);' : '' }}">
                <div class="admin-stat-icon icon-navy">
                    <i data-lucide="inbox" style="width: 22px; height: 22px;"></i>
                </div>
                <div>
                    <div class="admin-stat-val">{{ number_format($pendingActivationCount ?? 0) }}</div>
                    <div class="admin-stat-label">Total In Queue</div>
                    <div class="admin-stat-meta">Awaiting completion</div>
                </div>
            </a>
        </div>
    @else
        <div class="admin-stat-grid">
            <a href="{{ route('admin.registration.index', ['tab' => 'parents']) }}" class="admin-stat-card" style="text-decoration: none; color: inherit; {{ empty($credentialStatus) && empty($parentStatus) ? 'border-color: #07095a; box-shadow: 0 4px 16px rgba(7, 9, 90, 0.08);' : '' }}">
                <div class="admin-stat-icon icon-navy">
                    <i data-lucide="users" style="width: 22px; height: 22px;"></i>
                </div>
                <div>
                    <div class="admin-stat-val">{{ number_format($totalParents) }}</div>
                    <div class="admin-stat-label">Total Parents</div>
                    <div class="admin-stat-meta">Registered guardians</div>
                </div>
            </a>

            <a href="{{ route('admin.registration.index', ['tab' => 'parents', 'credential_status' => 'resend']) }}" class="admin-stat-card" style="text-decoration: none; color: inherit; {{ ($credentialStatus ?? $parentStatus ?? '') === 'resend' ? 'border-color: #ffde1b; box-shadow: 0 4px 16px rgba(255, 222, 27, 0.2);' : '' }}">
                <div class="admin-stat-icon icon-gold">
                    <i data-lucide="refresh-cw" style="width: 22px; height: 22px;"></i>
                </div>
                <div>
                    <div class="admin-stat-val">{{ number_format($parentsResendCount ?? 0) }}</div>
                    <div class="admin-stat-label">Resend Pass</div>
                    <div class="admin-stat-meta">Pending first login</div>
                </div>
            </a>

            <a href="{{ route('admin.registration.index', ['tab' => 'parents', 'credential_status' => 'reset_link']) }}" class="admin-stat-card" style="text-decoration: none; color: inherit; {{ ($credentialStatus ?? $parentStatus ?? '') === 'reset_link' ? 'border-color: #047857; box-shadow: 0 4px 16px rgba(4, 120, 87, 0.15);' : '' }}">
                <div class="admin-stat-icon icon-emerald">
                    <i data-lucide="key-round" style="width: 22px; height: 22px;"></i>
                </div>
                <div>
                    <div class="admin-stat-val">{{ number_format($parentsResetLinkCount ?? 0) }}</div>
                    <div class="admin-stat-label">Reset Link</div>
                    <div class="admin-stat-meta">Already active accounts</div>
                </div>
            </a>

            <a href="{{ route('admin.registration.index', ['tab' => 'parents', 'parent_status' => 'need_email']) }}" class="admin-stat-card" style="text-decoration: none; color: inherit; {{ ($credentialStatus ?? $parentStatus ?? '') === 'need_email' ? 'border-color: #cf0707; box-shadow: 0 4px 16px rgba(207, 7, 7, 0.12);' : '' }}">
                <div class="admin-stat-icon icon-red">
                    <i data-lucide="mail-warning" style="width: 22px; height: 22px;"></i>
                </div>
                <div>
                    <div class="admin-stat-val">{{ number_format($parentsWithoutEmailCount ?? 0) }}</div>
                    <div class="admin-stat-label">Need Valid Email</div>
                    <div class="admin-stat-meta">Missing email address</div>
                </div>
            </a>
        </div>
    @endif

    {{-- System Navigation Chips / Tabs --}}
    <div class="reg-nav-tabs" role="group" aria-label="Registration navigation">
        <a href="{{ route('admin.registration.index', ['tab' => 'students']) }}" class="reg-nav-chip {{ $tab === 'students' ? 'active' : '' }}">
            <i data-lucide="inbox" style="width: 15px; height: 15px;"></i>
            <span>Learners Queue</span>
            <span class="chip-count">{{ number_format($pendingActivationCount) }}</span>
        </a>

        <a href="{{ route('admin.registration.index', ['tab' => 'parents']) }}" class="reg-nav-chip {{ $tab === 'parents' ? 'active' : '' }}">
            <i data-lucide="users" style="width: 15px; height: 15px;"></i>
            <span>Parents &amp; Guardians</span>
            <span class="chip-count">{{ number_format($totalParents) }}</span>
        </a>
    </div>

    {{-- ==========================================================
         TAB 1: LEARNERS ACTION WORK QUEUE
         ========================================================== --}}
    @if($tab === 'students')
        <div class="card" style="padding: 24px;">
            <div class="card-title-bar" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <h3 style="margin: 0;"><i data-lucide="clock" style="width: 18px; height: 18px; color: #07095a;"></i> Action Work Queue</h3>
                    @if(($queueFilter ?? '') === 'need_parent')
                        <span class="admin-badge badge-warning" style="font-size: 0.74rem;">Filtered: Need Parent Info</span>
                    @elseif(($queueFilter ?? '') === 'need_email')
                        <span class="admin-badge badge-danger" style="font-size: 0.74rem;">Filtered: Need Valid Email</span>
                    @elseif(($queueFilter ?? '') === 'ready')
                        <span class="admin-badge badge-success" style="font-size: 0.74rem;">Filtered: Ready to Activate</span>
                    @elseif(($queueFilter ?? '') === 'resend')
                        <span class="admin-badge badge-warning" style="font-size: 0.74rem;">Filtered: Resend (Parent Not Logged In)</span>
                    @elseif(($queueFilter ?? '') === 'reset_link')
                        <span class="admin-badge badge-success" style="font-size: 0.74rem;">Filtered: Reset Link (Parent Already Active)</span>
                    @endif
                </div>
                <div style="display: flex; align-items: center; gap: 10px;">
                    @if(!empty($queueFilter))
                        <a href="{{ route('admin.registration.index', ['tab' => 'students']) }}" class="btn btn-outline btn-sm" style="padding: 3px 10px; font-size: 0.76rem;">Clear Queue Filter</a>
                    @endif
                    <span style="font-size: 0.82rem; color: #64748b;">Showing {{ $recentStudents->total() }} learners in queue</span>
                </div>
            </div>

            {{-- Search & Filter Toolbar for Action Work Queue --}}
            <div class="reg-filter-card">
                <form method="GET" action="{{ route('admin.registration.index') }}" class="reg-filter-form">
                    <input type="hidden" name="tab" value="students">
                    @if(!empty($activationStatus))
                        <input type="hidden" name="activation_status" value="{{ $activationStatus }}">
                    @endif

                    {{-- Search Input --}}
                    <div class="reg-search-wrap">
                        <i data-lucide="search"></i>
                        <input type="text" 
                               name="search" 
                               value="{{ $search }}" 
                               placeholder="Search learner name, LRN, student #, guardian..." 
                               class="reg-search-input"
                               autocomplete="off"
                               data-auto-search="true">
                    </div>

                    {{-- Queue Filter Dropdown --}}
                    <div style="flex: 1; min-width: 170px;">
                        <select name="queue_filter" class="reg-select-pill" style="width: 100%;" onchange="this.form.submit()">
                            <option value="">All Action Items ({{ number_format($pendingActivationCount ?? 0) }})</option>
                            <option value="ready" {{ ($queueFilter ?? '') === 'ready' ? 'selected' : '' }}>
                                Ready to Activate ({{ number_format($readyToActivateCount ?? 0) }})
                            </option>
                            <option value="resend" {{ ($queueFilter ?? '') === 'resend' ? 'selected' : '' }}>
                                Resend Credentials (Parent Not Logged In) ({{ number_format($resendQueueCount ?? 0) }})
                            </option>
                            <option value="reset_link" {{ ($queueFilter ?? '') === 'reset_link' ? 'selected' : '' }}>
                                Reset Link (Parent Already Active) ({{ number_format($resetLinkQueueCount ?? 0) }})
                            </option>
                            <option value="need_parent" {{ ($queueFilter ?? '') === 'need_parent' ? 'selected' : '' }}>
                                Need Parent Info ({{ number_format($needParentCount ?? 0) }})
                            </option>
                            <option value="need_email" {{ ($queueFilter ?? '') === 'need_email' ? 'selected' : '' }}>
                                Need Valid Email ({{ number_format($needValidEmailCount ?? 0) }})
                            </option>
                        </select>
                    </div>

                    {{-- Grade Level Dropdown --}}
                    <div style="flex: 1; min-width: 150px;">
                        <select name="grade_level" class="reg-select-pill" style="width: 100%;" onchange="this.form.submit()">
                            <option value="">All Grade Levels</option>
                            @foreach($gradeLevels as $gl)
                                <option value="{{ $gl }}" {{ ($gradeLevel ?? '') === $gl ? 'selected' : '' }}>{{ $gl }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- School Year Dropdown --}}
                    <div style="flex: 1; min-width: 150px;">
                        <select name="school_year_id" class="reg-select-pill" style="width: 100%;" onchange="this.form.submit()">
                            <option value="all" {{ $schoolYearId === 'all' ? 'selected' : '' }}>All Academic Years</option>
                            @foreach($schoolYears as $sy)
                                <option value="{{ $sy->id }}" {{ ((string)($schoolYearId ?? '')) === (string)$sy->id ? 'selected' : '' }}>
                                    {{ $sy->name }}{{ $sy->is_current ? ' (Current Active)' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Submit & Reset Buttons --}}
                    <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                        <button type="submit" class="btn btn-navy btn-sm" style="height: 40px; padding: 0 16px; font-weight: 700;">
                            <i data-lucide="filter" style="width: 14px; height: 14px;"></i> <span>Filter</span>
                        </button>
                        @if(!empty($search) || !empty($queueFilter) || !empty($gradeLevel) || !empty($schoolYearId))
                            <a href="{{ route('admin.registration.index', ['tab' => 'students']) }}" class="btn btn-outline btn-sm" style="height: 40px; padding: 0 14px; display: inline-flex; align-items: center; gap: 6px; font-size: 0.82rem;" title="Reset all search queries and filters">
                                <i data-lucide="rotate-ccw" style="width: 14px; height: 14px;"></i> <span>Reset</span>
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            @if(!$isCurrentSchoolYear)
                <div style="margin-bottom: 16px; padding: 12px 16px; border-radius: 12px; background: #fffbeb; border: 1px solid #fef3c7; color: #92400e; display: flex; align-items: center; gap: 10px; font-size: 0.88rem; font-weight: 600;">
                    <i data-lucide="archive" style="width: 18px; height: 18px; color: #d97706; flex-shrink: 0;"></i>
                    <span>Viewing Historical Academic Year. Account activation and dual credentials dispatch are only required for learners registered in the active current academic year ({{ $activeSchoolYear->name ?? 'Current Active' }}).</span>
                </div>
            @endif

            @if($recentStudents->count() > 0)
                {{-- Desktop Table View --}}
                <div class="desktop-table-view">
                    <div class="dashboard-table-wrap">
                        <table style="width: 100%; border-collapse: collapse; min-width: 820px; font-size: 0.88rem;">
                            <thead>
                                <tr>
                                    <th style="width: 44px; padding: 12px 14px; text-align: center;">
                                        <input type="checkbox" id="selectAllStudents" title="Select all on this page" style="width: 17px; height: 17px; accent-color: #07095a; cursor: pointer;">
                                    </th>
                                    <th style="padding: 12px 16px;">Learner</th>
                                    <th style="padding: 12px 16px;">Missing Requirement</th>
                                    <th style="padding: 12px 16px;">Parent on File</th>
                                    <th style="padding: 12px 16px; text-align: right;">Next Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($recentStudents as $student)
                                    @php
                                        $primaryParent = $student->parents->first();
                                        $parentName = $primaryParent ? $primaryParent->full_name : $student->detected_guardian_name;
                                        $parentEmail = $primaryParent ? $primaryParent->email : $student->detected_guardian_email;
                                        $hasParentRecord = $student->parents->isNotEmpty();
                                        $hasParentName = !empty($parentName) && !in_array(strtolower(trim($parentName)), ['parent / guardian', 'none', 'n/a', '-', '']);
                                        $hasValidEmail = !empty($parentEmail) && filter_var($parentEmail, FILTER_VALIDATE_EMAIL);
                                        $relationship = $primaryParent ? ($primaryParent->pivot->relationship ?? 'Guardian') : ($student->detected_guardian_relationship ?: 'Guardian');
                                        $isActivated = $student->isActivated();
                                        $parentNeverLoggedIn = $student->parentNeverLoggedIn();
                                        $studentNeverLoggedIn = $student->studentNeverLoggedIn();
                                    @endphp
                                    <tr style="border-bottom: 1px solid #f1f5f9; transition: background 0.15s ease;">
                                        <td style="width: 44px; padding: 14px; text-align: center;">
                                            <input type="checkbox" 
                                                   name="selected_students[]" 
                                                   value="{{ $student->id }}" 
                                                   class="student-select-cb" 
                                                   data-ready="{{ $hasValidEmail && !$isActivated ? '1' : '0' }}" 
                                                   data-activated="{{ $isActivated ? '1' : '0' }}"
                                                   data-name="{{ $student->full_name }}" 
                                                   style="width: 17px; height: 17px; accent-color: #07095a; cursor: pointer;">
                                        </td>
                                        <td style="padding: 14px 16px;">
                                            <div style="font-weight: 700; color: #07095a;">
                                                <a href="{{ route('admin.students.show', $student) }}" style="color: inherit; text-decoration: none;">
                                                    {{ $student->full_name }}
                                                </a>
                                            </div>
                                            <span style="color: #64748b; font-size: 0.78rem;">
                                                {{ $student->student_number }} &bull; {{ $student->grade_level }} &bull; {{ $student->section }}
                                            </span>
                                        </td>
                                        <td style="padding: 14px 16px;">
                                            @if(!$hasParentRecord && !$hasParentName)
                                                <span class="admin-badge badge-warning">
                                                    <i data-lucide="alert-triangle" style="width: 12px; height: 12px;"></i> Need Parent Info
                                                </span>
                                            @elseif(!$hasValidEmail)
                                                <span class="admin-badge badge-danger">
                                                    <i data-lucide="mail-warning" style="width: 12px; height: 12px;"></i> Need Valid Email
                                                </span>
                                            @elseif(!$isActivated)
                                                <span class="admin-badge badge-warning">
                                                    <i data-lucide="clock" style="width: 12px; height: 12px;"></i> Not Activated
                                                </span>
                                            @elseif($parentNeverLoggedIn)
                                                <span class="admin-badge badge-warning" style="background: #fef3c7; color: #92400e; border: 1px solid #fde68a;">
                                                    <i data-lucide="mail-check" style="width: 12px; height: 12px;"></i> Sent (Not Logged In)
                                                </span>
                                            @else
                                                <span class="admin-badge badge-success">
                                                    <i data-lucide="check-check" style="width: 12px; height: 12px;"></i> Parent Logged In
                                                </span>
                                            @endif
                                        </td>
                                        <td style="padding: 14px 16px;">
                                            @if($hasParentRecord || $hasParentName)
                                                <div style="font-weight: 700; color: #1e293b;">{{ $parentName ?: 'Registered Parent' }}</div>
                                                <span style="font-family: monospace; font-size: 0.78rem; color: {{ $hasValidEmail ? '#64748b' : '#dc2626' }};">
                                                    {{ $parentEmail ?: 'Missing email' }}
                                                </span>
                                            @else
                                                <span style="color: #94a3b8;">&mdash;</span>
                                            @endif
                                        </td>
                                        <td style="padding: 14px 16px; text-align: right;">
                                            @if(!$hasParentRecord && !$hasParentName)
                                                <a href="{{ route('admin.students.show', $student) }}#Family" class="btn btn-outline btn-sm">
                                                    <i data-lucide="user-plus" style="width: 13px; height: 13px;"></i> Add Parent
                                                </a>
                                            @elseif(!$hasValidEmail)
                                                <a href="{{ route('admin.students.show', $student) }}#Family" class="btn btn-outline btn-sm" style="color: #cf0707; border-color: #fca5a5;">
                                                    <i data-lucide="edit-3" style="width: 13px; height: 13px;"></i> Fix Email
                                                </a>
                                            @elseif(!$isActivated)
                                                <form method="POST" action="{{ route('admin.registration.activate-dual') }}" style="display: inline;">
                                                    @csrf
                                                    <input type="hidden" name="student_id" value="{{ $student->id }}">
                                                    <input type="hidden" name="parent_selection" value="from_sis">
                                                    <input type="hidden" name="custom_parent_name" value="{{ $parentName }}">
                                                    <input type="hidden" name="custom_parent_email" value="{{ $parentEmail }}">
                                                    <input type="hidden" name="relationship" value="{{ $relationship }}">
                                                    <button type="submit" class="btn btn-navy btn-sm" style="font-weight: 700;">
                                                        <i data-lucide="send" style="width: 13px; height: 13px;"></i> Activate &amp; Send
                                                    </button>
                                                </form>
                                            @elseif($parentNeverLoggedIn)
                                                <div style="display: inline-flex; align-items: center; gap: 6px;">
                                                    <form method="POST" action="{{ route('admin.registration.activate-dual') }}" style="display: inline;"
                                                          data-confirm="Parent has not logged in yet. Resend temporary login credentials to {{ $parentEmail }}? Learner account will remain untouched."
                                                          data-confirm-title="Resend Parent Credentials"
                                                          data-confirm-btn="Yes, Resend Credentials">
                                                        @csrf
                                                        <input type="hidden" name="student_id" value="{{ $student->id }}">
                                                        <input type="hidden" name="parent_selection" value="from_sis">
                                                        <input type="hidden" name="custom_parent_name" value="{{ $parentName }}">
                                                        <input type="hidden" name="custom_parent_email" value="{{ $parentEmail }}">
                                                        <input type="hidden" name="relationship" value="{{ $relationship }}">
                                                        <input type="hidden" name="is_resend" value="1">
                                                        <input type="hidden" name="credential_target" value="parent_only">
                                                        <button type="submit" class="btn btn-gold btn-sm" style="font-weight: 800; box-shadow: 0 2px 8px rgba(255, 222, 27, 0.35);" title="Parent has not logged in yet. Resend parent credentials without touching learner account.">
                                                            <i data-lucide="refresh-cw" style="width: 13px; height: 13px;"></i> Resend Parent
                                                        </button>
                                                    </form>
                                                    <a href="{{ route('admin.students.show', $student) }}" class="btn btn-outline btn-sm" title="View Profile">
                                                        <i data-lucide="eye" style="width: 13px; height: 13px;"></i>
                                                    </a>
                                                </div>
                                            @else
                                                <div style="display: inline-flex; align-items: center; gap: 6px;">
                                                    <form method="POST" action="{{ route('admin.registration.activate-dual') }}" style="display: inline;"
                                                          data-confirm="Parent has already activated their account. Send username and password reset recovery link to {{ $parentEmail }}?"
                                                          data-confirm-title="Send Password Reset Link"
                                                          data-confirm-btn="Yes, Send Reset Link">
                                                        @csrf
                                                        <input type="hidden" name="student_id" value="{{ $student->id }}">
                                                        <input type="hidden" name="parent_selection" value="from_sis">
                                                        <input type="hidden" name="custom_parent_name" value="{{ $parentName }}">
                                                        <input type="hidden" name="custom_parent_email" value="{{ $parentEmail }}">
                                                        <input type="hidden" name="relationship" value="{{ $relationship }}">
                                                        <input type="hidden" name="is_resend" value="1">
                                                        <input type="hidden" name="credential_target" value="parent_only">
                                                        <button type="submit" class="btn btn-outline btn-sm" style="font-weight: 700; color: #07095a; border-color: #cbd5e1;" title="Send username and password reset recovery link">
                                                            <i data-lucide="key-round" style="width: 13px; height: 13px;"></i> Reset Link
                                                        </button>
                                                    </form>
                                                    <a href="{{ route('admin.students.show', $student) }}" class="btn btn-outline btn-sm" title="View Profile">
                                                        <i data-lucide="eye" style="width: 13px; height: 13px;"></i>
                                                    </a>
                                                </div>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Mobile Cards View (< 768px) --}}
                <div class="mobile-cards-view" style="margin-top: 14px;">
                    {{-- Mobile Select All Toolbar --}}
                    <div class="mobile-select-toolbar" style="display: none; justify-content: space-between; align-items: center; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 10px 14px; margin-bottom: 12px;">
                        <label style="display: flex; align-items: center; gap: 8px; margin: 0; font-size: 0.82rem; font-weight: 700; color: #07095a; cursor: pointer;">
                            <input type="checkbox" id="mobileSelectAll" style="width: 18px; height: 18px; accent-color: #07095a; cursor: pointer;">
                            <span>Select All (Page)</span>
                        </label>
                        <span id="mobileSelectedCount" style="font-size: 0.76rem; color: #64748b; font-weight: 600;">0 selected</span>
                    </div>

                    @foreach($recentStudents as $student)
                        @php
                            $primaryParent = $student->parents->first();
                            $parentName = $primaryParent ? $primaryParent->full_name : $student->detected_guardian_name;
                            $parentEmail = $primaryParent ? $primaryParent->email : $student->detected_guardian_email;
                            $hasParentRecord = $student->parents->isNotEmpty();
                            $hasParentName = !empty($parentName) && !in_array(strtolower(trim($parentName)), ['parent / guardian', 'none', 'n/a', '-', '']);
                            $hasValidEmail = !empty($parentEmail) && filter_var($parentEmail, FILTER_VALIDATE_EMAIL);
                            $relationship = $primaryParent ? ($primaryParent->pivot->relationship ?? 'Guardian') : ($student->detected_guardian_relationship ?: 'Guardian');
                            $isActivated = $student->isActivated();
                            $parentNeverLoggedIn = $student->parentNeverLoggedIn();
                        @endphp
                        <div class="portal-card-record">
                            <div class="portal-card-record-header" style="display: flex; align-items: flex-start; justify-content: space-between; gap: 10px;">
                                <div style="display: flex; align-items: flex-start; gap: 10px; min-width: 0;">
                                    <input type="checkbox" 
                                           name="selected_students[]" 
                                           value="{{ $student->id }}" 
                                           class="student-select-cb mobile-select-cb" 
                                           data-ready="{{ $hasValidEmail && !$isActivated ? '1' : '0' }}" 
                                           data-activated="{{ $isActivated ? '1' : '0' }}"
                                           data-name="{{ $student->full_name }}" 
                                           style="width: 19px; height: 19px; accent-color: #07095a; cursor: pointer; margin-top: 2px;">
                                    <div style="min-width: 0;">
                                        <a href="{{ route('admin.students.show', $student) }}" class="portal-card-record-title" style="text-decoration: none;">
                                            {{ $student->full_name }}
                                        </a>
                                        <div class="portal-card-record-sub">
                                            {{ $student->student_number }} &bull; {{ $student->grade_level }} &bull; {{ $student->section }}
                                        </div>
                                    </div>
                                </div>
                                <div>
                                    @if(!$hasParentRecord && !$hasParentName)
                                        <span class="admin-badge badge-warning" style="font-size: 0.68rem;">Need Parent</span>
                                    @elseif(!$hasValidEmail)
                                        <span class="admin-badge badge-danger" style="font-size: 0.68rem;">Need Email</span>
                                    @elseif(!$isActivated)
                                        <span class="admin-badge badge-warning" style="font-size: 0.68rem;">Not Active</span>
                                    @elseif($parentNeverLoggedIn)
                                        <span class="admin-badge badge-warning" style="font-size: 0.68rem; background: #fef3c7; color: #92400e; border: 1px solid #fde68a;">Not Logged In</span>
                                    @else
                                        <span class="admin-badge badge-success" style="font-size: 0.68rem;">Logged In</span>
                                    @endif
                                </div>
                            </div>

                            <div class="portal-card-record-grid">
                                <div class="portal-card-record-item full-width">
                                    <span class="portal-card-record-label">Parent / Guardian On File</span>
                                    <span class="portal-card-record-value">
                                        @if($hasParentRecord || $hasParentName)
                                            <strong>{{ $parentName ?: 'Registered Parent' }}</strong> <span style="color: #64748b; font-size: 0.76rem;">({{ $relationship }})</span>
                                            <div style="font-family: monospace; font-size: 0.76rem; color: {{ $hasValidEmail ? '#64748b' : '#dc2626' }};">
                                                {{ $parentEmail ?: 'Missing email address' }}
                                            </div>
                                        @else
                                            <span style="color: #94a3b8; font-style: italic;">No parent recorded in SIS</span>
                                        @endif
                                    </span>
                                </div>
                            </div>

                            <div class="portal-card-record-actions">
                                @if(!$hasParentRecord && !$hasParentName)
                                    <a href="{{ route('admin.students.show', $student) }}#Family" class="btn btn-outline btn-sm" style="flex: 1; min-height: 40px;">
                                        <i data-lucide="user-plus" style="width: 14px; height: 14px;"></i> Add Parent
                                    </a>
                                @elseif(!$hasValidEmail)
                                    <a href="{{ route('admin.students.show', $student) }}#Family" class="btn btn-outline btn-sm" style="color: #cf0707; border-color: #fca5a5; flex: 1; min-height: 40px;">
                                        <i data-lucide="edit-3" style="width: 14px; height: 14px;"></i> Fix Email
                                    </a>
                                @elseif(!$isActivated)
                                    <form method="POST" action="{{ route('admin.registration.activate-dual') }}" style="display: flex; flex: 1;">
                                        @csrf
                                        <input type="hidden" name="student_id" value="{{ $student->id }}">
                                        <input type="hidden" name="parent_selection" value="from_sis">
                                        <input type="hidden" name="custom_parent_name" value="{{ $parentName }}">
                                        <input type="hidden" name="custom_parent_email" value="{{ $parentEmail }}">
                                        <input type="hidden" name="relationship" value="{{ $relationship }}">
                                        <button type="submit" class="btn btn-navy btn-sm" style="font-weight: 700; width: 100%; min-height: 40px;">
                                            <i data-lucide="send" style="width: 14px; height: 14px;"></i> Activate &amp; Send
                                        </button>
                                    </form>
                                @elseif($parentNeverLoggedIn)
                                    <form method="POST" action="{{ route('admin.registration.activate-dual') }}" style="display: flex; flex: 1;"
                                          data-confirm="Parent has not logged in yet. Resend temporary login credentials to {{ $parentEmail }}? Learner account will remain untouched."
                                          data-confirm-title="Resend Parent Credentials"
                                          data-confirm-btn="Yes, Resend Credentials">
                                        @csrf
                                        <input type="hidden" name="student_id" value="{{ $student->id }}">
                                        <input type="hidden" name="parent_selection" value="from_sis">
                                        <input type="hidden" name="custom_parent_name" value="{{ $parentName }}">
                                        <input type="hidden" name="custom_parent_email" value="{{ $parentEmail }}">
                                        <input type="hidden" name="relationship" value="{{ $relationship }}">
                                        <input type="hidden" name="is_resend" value="1">
                                        <input type="hidden" name="credential_target" value="parent_only">
                                        <button type="submit" class="btn btn-gold btn-sm" style="font-weight: 800; width: 100%; min-height: 40px; box-shadow: 0 2px 8px rgba(255, 222, 27, 0.35);" title="Parent has not logged in yet. Click to resend parent credentials without touching learner account.">
                                            <i data-lucide="refresh-cw" style="width: 14px; height: 14px;"></i> Resend Parent
                                        </button>
                                    </form>
                                    <a href="{{ route('admin.students.show', $student) }}" class="btn btn-outline btn-sm" style="min-height: 40px; padding: 0 12px; display: inline-flex; align-items: center; justify-content: center;" title="View Profile">
                                        <i data-lucide="eye" style="width: 15px; height: 15px;"></i>
                                    </a>
                                @else
                                    <form method="POST" action="{{ route('admin.registration.activate-dual') }}" style="display: flex; flex: 1;"
                                          data-confirm="Parent has already activated their account. Send username and password reset recovery link to {{ $parentEmail }}?"
                                          data-confirm-title="Send Password Reset Link"
                                          data-confirm-btn="Yes, Send Reset Link">
                                        @csrf
                                        <input type="hidden" name="student_id" value="{{ $student->id }}">
                                        <input type="hidden" name="parent_selection" value="from_sis">
                                        <input type="hidden" name="custom_parent_name" value="{{ $parentName }}">
                                        <input type="hidden" name="custom_parent_email" value="{{ $parentEmail }}">
                                        <input type="hidden" name="relationship" value="{{ $relationship }}">
                                        <input type="hidden" name="is_resend" value="1">
                                        <input type="hidden" name="credential_target" value="parent_only">
                                        <button type="submit" class="btn btn-outline btn-sm" style="font-weight: 700; color: #07095a; width: 100%; min-height: 40px; border-color: #cbd5e1;" title="Send username and password reset recovery link">
                                            <i data-lucide="key-round" style="width: 14px; height: 14px;"></i> Send Reset Link
                                        </button>
                                    </form>
                                    <a href="{{ route('admin.students.show', $student) }}" class="btn btn-outline btn-sm" style="min-height: 40px; padding: 0 12px; display: inline-flex; align-items: center; justify-content: center;" title="View Profile">
                                        <i data-lucide="eye" style="width: 15px; height: 15px;"></i>
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Multi-Select Bulk Activation Form & Bar --}}
                <form id="bulkActivateForm" method="POST" action="{{ route('admin.registration.activate-dual-bulk') }}">
                    @csrf
                    <div id="bulkStudentHiddenInputs"></div>
                    <div class="system-bulk-bar" id="bulkActionBar">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <i data-lucide="check-square" style="width: 18px; height: 18px; color: #ffde1b;"></i>
                            <span class="bulk-count"><span id="selectedCountText">0</span> Selected</span>
                        </div>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <button type="submit" class="btn-bulk-activate" id="btnBulkActivateSubmit" onclick="return confirmBulkActivation()">
                                <i data-lucide="send" style="width: 14px; height: 14px;"></i> <span>Activate Selected</span>
                            </button>
                            <button type="button" class="btn-bulk-deselect" onclick="deselectAllStudents()">
                                Deselect All
                            </button>
                        </div>
                    </div>
                </form>

                <div style="padding-top: 18px;">
                    {{ $recentStudents->appends(request()->query())->links('vendor.pagination.cca') }}
                </div>
            @else
                <div style="text-align: center; padding: 48px 20px; color: #64748b;">
                    <i data-lucide="check-circle" style="width: 42px; height: 42px; color: #047857; margin-bottom: 10px;"></i>
                    <h3 style="margin: 0; color: #07095a; font-family: var(--font-heading); font-size: 1.15rem; font-weight: 800;">No Pending Activations</h3>
                    <p style="margin: 4px 0 0 0; font-size: 0.88rem;">Everyone enrolled has portal access. All caught up.</p>
                </div>
            @endif
        </div>

    {{-- ==========================================================
         TAB 2: PARENTS & GUARDIANS DIRECTORY
         ========================================================== --}}
    @elseif($tab === 'parents')
        {{-- Search & Filter Toolbar for Parents Registry --}}
        <div class="reg-filter-card">
            <form method="GET" action="{{ route('admin.registration.index') }}" class="reg-filter-form">
                <input type="hidden" name="tab" value="parents">

                {{-- Search Input --}}
                <div class="reg-search-wrap" style="flex: 2; min-width: 240px;">
                    <i data-lucide="search"></i>
                    <input type="text" 
                           name="search" 
                           value="{{ $search }}" 
                           placeholder="Search guardian name, email, phone..." 
                           class="reg-search-input"
                           autocomplete="off"
                           data-auto-search="true">
                </div>

                {{-- Child Grade Filter Dropdown --}}
                <div style="flex: 1; min-width: 170px;">
                    <select name="child_grade" class="reg-select-pill" style="width: 100%;" onchange="this.form.submit()">
                        <option value="">All Child Grades</option>
                        @foreach($gradeLevels as $gl)
                            <option value="{{ $gl }}" {{ ($childGrade ?? '') === $gl ? 'selected' : '' }}>
                                {{ $gl }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Credential / Action Status Dropdown --}}
                <div style="flex: 1; min-width: 220px;">
                    <select name="credential_status" class="reg-select-pill" style="width: 100%;" onchange="this.form.submit()">
                        <option value="">All Statuses ({{ number_format($totalParents) }})</option>
                        <option value="resend" {{ ($credentialStatus ?? $parentStatus ?? '') === 'resend' ? 'selected' : '' }}>
                            Resend (Never Logged In) ({{ number_format($parentsResendCount ?? 0) }})
                        </option>
                        <option value="reset_link" {{ ($credentialStatus ?? $parentStatus ?? '') === 'reset_link' ? 'selected' : '' }}>
                            Reset Link (Already Active) ({{ number_format($parentsResetLinkCount ?? 0) }})
                        </option>
                        <option value="need_email" {{ ($credentialStatus ?? $parentStatus ?? '') === 'need_email' ? 'selected' : '' }}>
                            Need Valid Email ({{ number_format($parentsWithoutEmailCount ?? 0) }})
                        </option>
                        <option value="linked" {{ ($credentialStatus ?? $parentStatus ?? '') === 'linked' ? 'selected' : '' }}>
                            Child Linked ({{ number_format($linkedStudentsCount ?? 0) }})
                        </option>
                        <option value="unlinked" {{ ($credentialStatus ?? $parentStatus ?? '') === 'unlinked' ? 'selected' : '' }}>
                            No Child Linked ({{ number_format($unlinkedStudentsCount ?? 0) }})
                        </option>
                    </select>
                </div>

                {{-- Filter & Reset Buttons --}}
                <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                    <button type="submit" class="btn btn-navy btn-sm" style="height: 40px; padding: 0 16px; font-weight: 700;">
                        <i data-lucide="filter" style="width: 14px; height: 14px;"></i> <span>Filter</span>
                    </button>
                    @if(!empty($search) || !empty($childGrade) || !empty($credentialStatus) || !empty($parentStatus))
                        <a href="{{ route('admin.registration.index', ['tab' => 'parents']) }}" class="btn btn-outline btn-sm" style="height: 40px; padding: 0 14px; display: inline-flex; align-items: center; gap: 6px; font-size: 0.82rem;" title="Reset all parent search queries and filters">
                            <i data-lucide="rotate-ccw" style="width: 14px; height: 14px;"></i> <span>Reset</span>
                        </a>
                    @endif
                </div>
            </form>
        </div>

        {{-- Parents Table --}}
        <div class="card" style="padding: 24px;">
            <div class="card-title-bar" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;">
                <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                    <h3 style="margin: 0;"><i data-lucide="users" style="width: 18px; height: 18px; color: #07095a;"></i> Parent Profiles Registry</h3>
                    @if(($credentialStatus ?? $parentStatus ?? '') === 'resend')
                        <span class="admin-badge badge-warning" style="font-size: 0.74rem;">Filtered: Resend (Never Logged In)</span>
                    @elseif(($credentialStatus ?? $parentStatus ?? '') === 'reset_link')
                        <span class="admin-badge badge-success" style="font-size: 0.74rem;">Filtered: Reset Link (Already Active)</span>
                    @elseif(($credentialStatus ?? $parentStatus ?? '') === 'need_email')
                        <span class="admin-badge badge-danger" style="font-size: 0.74rem;">Filtered: Need Valid Email</span>
                    @elseif(($credentialStatus ?? $parentStatus ?? '') === 'linked')
                        <span class="admin-badge badge-success" style="font-size: 0.74rem;">Filtered: Linked</span>
                    @elseif(($credentialStatus ?? $parentStatus ?? '') === 'unlinked')
                        <span class="admin-badge badge-warning" style="font-size: 0.74rem;">Filtered: Unlinked</span>
                    @endif
                    @if(!empty($childGrade))
                        <span class="admin-badge badge-navy" style="font-size: 0.74rem;">Grade: {{ $childGrade }}</span>
                    @endif
                </div>
                <div style="display: flex; align-items: center; gap: 10px;">
                    @if(!empty($childGrade) || !empty($credentialStatus) || !empty($parentStatus) || !empty($search))
                        <a href="{{ route('admin.registration.index', ['tab' => 'parents']) }}" class="btn btn-outline btn-sm" style="padding: 3px 10px; font-size: 0.76rem;">Clear Filters</a>
                    @endif
                    <span style="font-size: 0.82rem; color: #64748b;">Showing {{ $recentParents->total() }} of {{ number_format($totalParents) }} guardians</span>
                </div>
            </div>

            @if($recentParents->count() > 0)
                <div class="desktop-table-view">
                    <div class="dashboard-table-wrap">
                        <table style="width: 100%; border-collapse: collapse; min-width: 780px; font-size: 0.88rem;">
                            <thead>
                                <tr>
                                    <th style="width: 44px; padding: 12px 14px; text-align: center;">
                                        <input type="checkbox" id="selectAllParents" title="Select all on this page" style="width: 17px; height: 17px; accent-color: #07095a; cursor: pointer;">
                                    </th>
                                    <th style="padding: 12px 16px;">Parent / Guardian</th>
                                    <th style="padding: 12px 16px;">Mobile</th>
                                    <th style="padding: 12px 16px;">Linked Children</th>
                                    <th style="padding: 12px 16px; text-align: right;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($recentParents as $p)
                                    @php
                                        $parentHasEmail = !empty($p->email) && filter_var($p->email, FILTER_VALIDATE_EMAIL);
                                        $pNeverLoggedIn = $p->hasNeverLoggedIn();
                                    @endphp
                                    <tr style="border-bottom: 1px solid #f1f5f9; transition: background 0.15s ease;">
                                        <td style="width: 44px; padding: 14px 14px; text-align: center;">
                                            <input type="checkbox" 
                                                   class="parent-select-cb" 
                                                   value="{{ $p->id }}" 
                                                   data-has-email="{{ $parentHasEmail ? '1' : '0' }}" 
                                                   data-never-logged-in="{{ $pNeverLoggedIn ? '1' : '0' }}"
                                                   data-parent-name="{{ $p->full_name }}"
                                                   style="width: 17px; height: 17px; accent-color: #07095a; cursor: pointer;"
                                                   title="Select {{ $p->full_name }}">
                                        </td>
                                        <td style="padding: 14px 16px;">
                                            <strong style="color: #07095a; font-family: var(--font-heading);">{{ $p->full_name }}</strong>
                                            <div style="font-family: monospace; font-size: 0.78rem; color: {{ $parentHasEmail ? '#64748b' : '#dc2626' }}; margin-top: 2px;">
                                                {{ $p->email ?: 'No email recorded' }}
                                            </div>
                                            @if(!$parentHasEmail)
                                                <div style="margin-top: 5px;">
                                                    <span class="admin-badge badge-danger" style="font-size: 0.72rem; padding: 2px 8px; display: inline-flex; align-items: center; gap: 4px;">
                                                        <i data-lucide="mail-warning" style="width: 11px; height: 11px;"></i> Need Valid Email
                                                    </span>
                                                </div>
                                            @endif
                                        </td>
                                        <td style="padding: 14px 16px; color: #334155;">
                                            {{ (!empty($p->phone) && !str_starts_with(trim($p->phone), '#')) ? $p->phone : '—' }}
                                        </td>
                                        <td style="padding: 14px 16px;">
                                            @if($p->students->count() > 0)
                                                <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                                                    @foreach($p->students as $child)
                                                        <a href="{{ route('admin.students.show', $child) }}" class="btn btn-outline btn-sm" style="padding: 3px 10px; font-size: 0.76rem; border-color: #cbd5e1;">
                                                            <i data-lucide="user" style="width: 11px; height: 11px;"></i>
                                                            <span>{{ $child->full_name }} ({{ $child->grade_level }})</span>
                                                        </a>
                                                    @endforeach
                                                </div>
                                            @else
                                                <span class="admin-badge badge-warning">
                                                    <i data-lucide="alert-circle" style="width: 12px; height: 12px;"></i> No Child Linked
                                                </span>
                                            @endif
                                        </td>
                                        <td style="padding: 14px 16px; text-align: right;">
                                            <div style="display: inline-flex; align-items: center; justify-content: flex-end; gap: 6px;">
                                                @if($parentHasEmail && $pNeverLoggedIn)
                                                    <form method="POST" action="{{ route('admin.parents.resend-credentials', $p) }}" style="display: inline;"
                                                          data-confirm="Parent has not logged in yet. Resend temporary login credentials to {{ $p->email }}?"
                                                          data-confirm-title="Resend Parent Credentials"
                                                          data-confirm-btn="Yes, Resend Credentials">
                                                        @csrf
                                                        <button type="submit" class="btn btn-gold btn-sm" style="font-weight: 800; font-size: 0.76rem; padding: 5px 11px;" title="Parent has not logged in yet. Resend temporary login credentials.">
                                                            <i data-lucide="refresh-cw" style="width: 12px; height: 12px;"></i> Resend
                                                        </button>
                                                    </form>
                                                @elseif($parentHasEmail)
                                                    <form method="POST" action="{{ route('admin.parents.resend-credentials', $p) }}" style="display: inline;"
                                                          data-confirm="Parent has already activated their account. Send username and password reset recovery link to {{ $p->email }}?"
                                                          data-confirm-title="Send Password Reset Link"
                                                          data-confirm-btn="Yes, Send Reset Link">
                                                        @csrf
                                                        <button type="submit" class="btn btn-outline btn-sm" style="font-weight: 700; color: #07095a; font-size: 0.76rem; padding: 5px 11px; border-color: #cbd5e1;" title="Send username and password reset recovery link">
                                                            <i data-lucide="key-round" style="width: 12px; height: 12px;"></i> Reset Link
                                                        </button>
                                                    </form>
                                                @endif
                                                <button type="button" class="btn btn-navy btn-sm" style="font-weight: 700;" onclick="openLinkChildModal({{ $p->id }}, '{{ addslashes($p->full_name) }}')">
                                                    <i data-lucide="link" style="width: 13px; height: 13px;"></i> Link Child
                                                </button>
                                                @if(auth()->user() && (auth()->user()->isSuperAdmin() || auth()->user()->hasAdminPermission('students')))
                                                    <button type="button" class="btn btn-outline btn-sm btn-delete-parent"
                                                            data-parent-id="{{ $p->id }}"
                                                            data-parent-name="{{ $p->full_name }}"
                                                            data-parent-email="{{ $p->email }}"
                                                            data-students-count="{{ $p->students->count() }}"
                                                            data-delete-url="{{ route('admin.parents.destroy', $p->id) }}"
                                                            style="padding: 5px 9px; font-size: 0.76rem; color: #dc2626; border-color: #fca5a5;"
                                                            title="Delete Parent Record">
                                                        <i data-lucide="trash-2" style="width: 13px; height: 13px;"></i>
                                                    </button>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Mobile Cards View (< 768px) --}}
                <div class="mobile-cards-view" style="margin-top: 14px;">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px; padding: 10px 14px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px;">
                        <label style="display: flex; align-items: center; gap: 8px; font-weight: 700; font-size: 0.82rem; color: #07095a; cursor: pointer; margin: 0;">
                            <input type="checkbox" id="mobileSelectAllParents" style="width: 18px; height: 18px; accent-color: #07095a;">
                            <span>Select All on Page</span>
                        </label>
                        <span style="font-size: 0.78rem; color: #64748b;" id="mobileParentSelectedCount">0 selected</span>
                    </div>

                    @foreach($recentParents as $p)
                        @php
                            $parentHasEmail = !empty($p->email) && filter_var($p->email, FILTER_VALIDATE_EMAIL);
                            $pNeverLoggedIn = $p->hasNeverLoggedIn();
                        @endphp
                        <div class="portal-card-record">
                            <div class="portal-card-record-header" style="display: flex; align-items: flex-start; gap: 10px;">
                                <input type="checkbox" 
                                       class="parent-select-cb" 
                                       value="{{ $p->id }}" 
                                       data-has-email="{{ $parentHasEmail ? '1' : '0' }}" 
                                       data-never-logged-in="{{ $pNeverLoggedIn ? '1' : '0' }}"
                                       data-parent-name="{{ $p->full_name }}"
                                       style="width: 18px; height: 18px; accent-color: #07095a; cursor: pointer; flex-shrink: 0; margin-top: 2px;">
                                <div style="flex: 1; min-width: 0;">
                                    <div class="portal-card-record-title">{{ $p->full_name }}</div>
                                    <div style="font-family: monospace; font-size: 0.78rem; color: {{ $parentHasEmail ? '#64748b' : '#dc2626' }}; margin-top: 2px;">
                                        {{ $p->email ?: 'No email recorded' }}
                                    </div>
                                </div>
                                <div>
                                    @if(!$parentHasEmail)
                                        <span class="admin-badge badge-danger" style="font-size: 0.68rem;"><i data-lucide="mail-warning" style="width: 10px; height: 10px;"></i> Need Email</span>
                                    @elseif($pNeverLoggedIn)
                                        <span class="admin-badge badge-warning" style="font-size: 0.68rem; background: #fef3c7; color: #92400e; border: 1px solid #fde68a;"><i data-lucide="clock" style="width: 10px; height: 10px;"></i> Not Logged In</span>
                                    @else
                                        <span class="admin-badge badge-success" style="font-size: 0.68rem;"><i data-lucide="check-check" style="width: 10px; height: 10px;"></i> Logged In</span>
                                    @endif
                                </div>
                            </div>

                            <div class="portal-card-record-grid">
                                <div class="portal-card-record-item">
                                    <span class="portal-card-record-label">Mobile Number</span>
                                    <span class="portal-card-record-value">{{ (!empty($p->phone) && !str_starts_with(trim($p->phone), '#')) ? $p->phone : 'Not provided' }}</span>
                                </div>
                                <div class="portal-card-record-item">
                                    <span class="portal-card-record-label">Children Linked</span>
                                    <span class="portal-card-record-value">{{ $p->students->count() }} learner(s)</span>
                                </div>
                                <div class="portal-card-record-item full-width">
                                    <span class="portal-card-record-label">Linked Learners</span>
                                    <span class="portal-card-record-value">
                                        @if($p->students->count() > 0)
                                            <div style="display: flex; gap: 6px; flex-wrap: wrap; margin-top: 4px;">
                                                @foreach($p->students as $child)
                                                    <a href="{{ route('admin.students.show', $child) }}" class="btn btn-outline btn-sm" style="padding: 4px 10px; font-size: 0.74rem; border-color: #cbd5e1;">
                                                        <i data-lucide="user" style="width: 12px; height: 12px;"></i>
                                                        <span>{{ $child->full_name }} ({{ $child->grade_level }})</span>
                                                    </a>
                                                @endforeach
                                            </div>
                                        @else
                                            <span class="admin-badge badge-warning" style="font-size: 0.7rem;">
                                                <i data-lucide="alert-circle" style="width: 10px; height: 10px;"></i> No Child Linked
                                            </span>
                                        @endif
                                    </span>
                                </div>
                            </div>

                            <div class="portal-card-record-actions" style="display: flex; gap: 8px;">
                                @if($parentHasEmail && $pNeverLoggedIn)
                                    <form method="POST" action="{{ route('admin.parents.resend-credentials', $p) }}" style="flex: 1;"
                                          data-confirm="Parent has not logged in yet. Resend temporary login credentials to {{ $p->email }}?"
                                          data-confirm-title="Resend Parent Credentials"
                                          data-confirm-btn="Yes, Resend Credentials">
                                        @csrf
                                        <button type="submit" class="btn btn-gold btn-sm" style="font-weight: 800; width: 100%; min-height: 40px; box-shadow: 0 2px 8px rgba(255, 222, 27, 0.35);" title="Parent has not logged in yet. Resend temporary credentials.">
                                            <i data-lucide="refresh-cw" style="width: 14px; height: 14px;"></i> Resend
                                        </button>
                                    </form>
                                @elseif($parentHasEmail)
                                    <form method="POST" action="{{ route('admin.parents.resend-credentials', $p) }}" style="flex: 1;"
                                          data-confirm="Parent has already activated their account. Send username and password reset recovery link to {{ $p->email }}?"
                                          data-confirm-title="Send Password Reset Link"
                                          data-confirm-btn="Yes, Send Reset Link">
                                        @csrf
                                        <button type="submit" class="btn btn-outline btn-sm" style="font-weight: 700; color: #07095a; width: 100%; min-height: 40px; border-color: #cbd5e1;" title="Send username and password reset recovery link">
                                            <i data-lucide="key-round" style="width: 14px; height: 14px;"></i> Reset Link
                                        </button>
                                    </form>
                                @endif
                                <button type="button" class="btn btn-navy btn-sm" style="flex: 1; min-height: 40px; font-weight: 700;" onclick="openLinkChildModal({{ $p->id }}, '{{ addslashes($p->full_name) }}')">
                                    <i data-lucide="link" style="width: 14px; height: 14px;"></i> Link Enrolled Learner
                                </button>
                                @if(auth()->user() && (auth()->user()->isSuperAdmin() || auth()->user()->hasAdminPermission('students')))
                                    <button type="button" class="btn btn-outline btn-delete-parent"
                                            data-parent-id="{{ $p->id }}"
                                            data-parent-name="{{ $p->full_name }}"
                                            data-parent-email="{{ $p->email }}"
                                            data-students-count="{{ $p->students->count() }}"
                                            data-delete-url="{{ route('admin.parents.destroy', $p->id) }}"
                                            style="padding: 4px 10px; font-size: 0.78rem; color: #dc2626; border-color: #fca5a5; min-height: 40px;"
                                            title="Delete Parent Record">
                                        <i data-lucide="trash-2" style="width: 14px; height: 14px;"></i>
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Multi-Select Bulk Action Form & Bar for Parents --}}
                <form id="bulkParentActionForm" method="POST" action="{{ route('admin.parents.bulk-resend') }}">
                    @csrf
                    <div id="bulkParentHiddenInputs"></div>
                    <input type="hidden" name="action_type" id="bulkParentActionType" value="smart">
                    <div class="system-bulk-bar" id="bulkParentActionBar">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <i data-lucide="check-square" style="width: 18px; height: 18px; color: #ffde1b;"></i>
                            <span class="bulk-count"><span id="parentSelectedCountText">0</span> Selected</span>
                        </div>
                        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                            <button type="button" class="btn-bulk-activate" style="background: #ffde1b; color: #07095a; font-weight: 800;" onclick="submitBulkParentAction('smart')" title="Automatically dispatch credentials to all selected: temp passwords to unlogged parents, password reset links to active parents">
                                <i data-lucide="send" style="width: 14px; height: 14px;"></i> <span>Dispatch to All Selected</span>
                            </button>
                            <button type="button" class="btn btn-gold btn-sm" style="font-weight: 800; padding: 6px 12px; font-size: 0.78rem; box-shadow: 0 2px 8px rgba(255, 222, 27, 0.35);" onclick="submitBulkParentAction('resend')" title="Send temp login credentials to selected parents who haven't logged in yet">
                                <i data-lucide="refresh-cw" style="width: 12px; height: 12px;"></i> <span>Resend Temp Pass (<span id="countResendEligible">0</span>)</span>
                            </button>
                            <button type="button" class="btn btn-outline btn-sm" style="background: rgba(255,255,255,0.15); border-color: rgba(255,255,255,0.4); color: #ffffff; font-weight: 700; padding: 6px 12px; font-size: 0.78rem;" onclick="submitBulkParentAction('reset_link')" title="Send password reset link to selected parents who are already active">
                                <i data-lucide="key-round" style="width: 12px; height: 12px;"></i> <span>Reset Links (<span id="countResetEligible">0</span>)</span>
                            </button>
                            <button type="button" class="btn-bulk-deselect" onclick="deselectAllParents()">
                                Deselect All
                            </button>
                        </div>
                    </div>
                </form>

                <div style="padding-top: 18px;">
                    {{ $recentParents->appends(request()->query())->links('vendor.pagination.cca') }}
                </div>
            @else
                <div style="text-align: center; padding: 48px 20px; color: #64748b;">
                    <i data-lucide="users" style="width: 42px; height: 42px; opacity: 0.5; margin-bottom: 10px;"></i>
                    <h3 style="margin: 0; color: #07095a; font-family: var(--font-heading); font-size: 1.15rem; font-weight: 800;">No Parent Profiles Found</h3>
                    <p style="margin: 4px 0 0 0; font-size: 0.88rem;">Try another name, email address, or phone number.</p>
                </div>
            @endif
        </div>
    @endif
</div>

@if($tab === 'parents')
{{-- Link Child Modal for Parent Directory --}}
<div class="system-modal-scrim" id="modalLinkChild">
    <div class="system-modal-card">
        <div class="system-modal-head">
            <h3>Link Enrolled Learner</h3>
            <button type="button" class="btn btn-outline btn-sm" style="padding: 4px 8px; border: none; font-size: 1.2rem;" onclick="closeLinkChildModal()">&times;</button>
        </div>
        <form method="POST" action="{{ route('admin.registration.link') }}">
            @csrf
            <input type="hidden" name="parent_id" id="linkParentId">
            <div class="system-modal-body">
                <p style="margin: 0; font-size: 0.88rem; color: #64748b;">
                    Attach an enrolled student to <strong id="linkParentName" style="color: #07095a;"></strong>.
                </p>
                <div class="form-field-group">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                        <label style="margin: 0; font-weight: 700; color: #1e293b; font-size: 0.82rem;">Select Enrolled Learner</label>
                        <span id="linkStudentMatchCount" style="font-size: 0.74rem; color: #64748b;">{{ count($allStudents) }} learners</span>
                    </div>

                    {{-- Search Input --}}
                    <div style="position: relative; margin-bottom: 8px;">
                        <i data-lucide="search" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); width: 14px; height: 14px; color: #94a3b8; pointer-events: none;"></i>
                        <input type="text" 
                               id="linkStudentSearch" 
                               placeholder="Type name, student number, or grade..." 
                               class="admin-search-input" 
                               style="width: 100%; height: 38px; padding-left: 36px; padding-right: 12px; font-size: 0.84rem; border: 1.5px solid #cbd5e1; border-radius: 8px; box-sizing: border-box;"
                               autocomplete="off">
                    </div>

                    {{-- Learner Select Options --}}
                    <select name="student_id" id="linkStudentSelect" required size="6" style="width: 100%; height: 175px; padding: 6px; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 0.84rem; background: #ffffff; outline: none;">
                        <option value="" disabled selected style="color: #94a3b8; padding: 4px 6px;">-- Click a learner to link --</option>
                        @foreach($allStudents as $st)
                            <option value="{{ $st->id }}" 
                                    data-search="{{ strtolower($st->full_name . ' ' . ($st->student_number ?? '') . ' ' . $st->grade_level) }}"
                                    style="padding: 7px 10px; border-radius: 4px; margin-bottom: 2px;">
                                {{ $st->full_name }} &bull; LRN: {{ $st->student_number ?: 'N/A' }} ({{ $st->grade_level }})
                            </option>
                        @endforeach
                    </select>

                    <div id="linkStudentEmptyState" style="display: none; padding: 14px 12px; text-align: center; font-size: 0.82rem; color: #64748b; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 8px; margin-top: 6px;">
                        <i data-lucide="alert-circle" style="width: 16px; height: 16px; color: #94a3b8; display: inline-block; vertical-align: middle; margin-right: 4px;"></i>
                        No learners match "<span id="linkStudentSearchTerm" style="font-weight: 700; color: #07095a;"></span>"
                    </div>
                </div>

                <div class="form-field-group">
                    <label>Family Relationship</label>
                    <select name="relationship" required>
                        <option value="Mother">Mother</option>
                        <option value="Father">Father</option>
                        <option value="Guardian" selected>Guardian</option>
                    </select>
                </div>
            </div>
            <div class="system-modal-foot">
                <button type="button" class="btn btn-outline btn-sm" onclick="closeLinkChildModal()">Cancel</button>
                <button type="submit" class="btn btn-navy btn-sm" style="font-weight: 700;">
                    <i data-lucide="link" style="width: 14px; height: 14px;"></i> Link Child
                </button>
            </div>
        </form>
    </div>
</div>
@endif

{{-- Contextual Delete Parent Modal for Parent Directory --}}
<div class="system-modal-scrim" id="deleteParentModal" style="display: none;">
    <div class="system-modal-card" style="max-width: 480px;">
        <div class="system-modal-head" style="border-bottom: 1px solid #fee2e2;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <div style="width: 38px; height: 38px; border-radius: 50%; background: #fee2e2; color: #dc2626; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <i data-lucide="alert-triangle" style="width: 20px; height: 20px;"></i>
                </div>
                <div>
                    <h3 style="color: #991b1b; margin: 0; font-size: 1.15rem;">Delete Parent Record</h3>
                    <p style="margin: 2px 0 0; font-size: 0.8rem; color: #64748b;">Confirm permanent deletion of this guardian</p>
                </div>
            </div>
            <button type="button" class="btn btn-outline btn-sm" id="closeDeleteParentModalBtn" aria-label="Close modal" style="border:none;font-size:1.2rem;">&times;</button>
        </div>

        <form method="POST" action="" id="deleteParentModalForm">
            @csrf
            @method('DELETE')

            <div class="system-modal-body" style="padding: 20px 24px;">
                <p style="margin: 0 0 14px; font-size: 0.88rem; color: #334155; line-height: 1.5;">
                    Are you sure you want to permanently delete the parent/guardian profile for:
                </p>

                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 16px; margin-bottom: 16px;">
                    <div id="delete_modal_parent_name" style="font-size: 1rem; font-weight: 800; color: #07095a;"></div>
                    <div id="delete_modal_parent_email" style="font-size: 0.82rem; color: #64748b; margin-top: 2px;"></div>
                </div>

                <div style="background: #fffbeb; border: 1px solid #fde68a; border-radius: 8px; padding: 12px 14px; font-size: 0.82rem; color: #92400e; display: flex; gap: 10px; align-items: flex-start;">
                    <i data-lucide="info" style="width: 16px; height: 16px; flex-shrink: 0; margin-top: 2px;"></i>
                    <div>
                        <strong>Notice:</strong> This action will safely unbind all linked student records (<span id="delete_modal_linked_count">0</span> currently linked). Student profiles will <strong>not</strong> be deleted. The parent portal login account will be permanently removed.
                    </div>
                </div>
            </div>

            <div class="system-modal-foot" style="padding: 14px 24px; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" class="btn btn-outline" id="cancelDeleteParentModalBtn" style="padding: 8px 16px; font-size: 0.88rem;">Cancel</button>
                <button type="submit" class="btn" id="confirmDeleteParentBtn" style="background: #dc2626; color: white; border: none; padding: 8px 20px; font-size: 0.88rem; font-weight: 700; display: inline-flex; align-items: center; gap: 6px;">
                    <i data-lucide="trash-2" style="width: 14px; height: 14px;"></i>
                    <span>Delete Parent</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function triggerBatchReadyActivation() {
        const readyBoxes = Array.from(document.querySelectorAll('.student-select-cb[data-ready="1"]'));
        const uniqueReadyIds = new Set(readyBoxes.map(cb => cb.value));
        if (uniqueReadyIds.size === 0) {
            alert('No ready learners found on the current page view.');
            return;
        }
        const confirmMsg = `Activate accounts for all ${uniqueReadyIds.size} ready learner(s) on this page and dispatch login credentials?`;
        if (typeof window.ccaConfirmAction === 'function') {
            window.ccaConfirmAction({
                title: 'Batch Account Activation',
                message: confirmMsg,
                confirmBtnText: 'Yes, Activate & Dispatch',
                onConfirm: function() {
                    deselectAllStudents();
                    document.querySelectorAll('.student-select-cb').forEach(cb => {
                        if (uniqueReadyIds.has(cb.value)) cb.checked = true;
                    });
                    updateBulkBar();
                    const form = document.getElementById('bulkActivateForm');
                    if (form) form.submit();
                }
            });
            return;
        }
        if (!confirm(confirmMsg)) return;
        deselectAllStudents();
        document.querySelectorAll('.student-select-cb').forEach(cb => {
            if (uniqueReadyIds.has(cb.value)) cb.checked = true;
        });
        updateBulkBar();
        const form = document.getElementById('bulkActivateForm');
        if (form) form.submit();
    }

    function updateBulkBar() {
        const checkboxes = document.querySelectorAll('.student-select-cb:checked');
        const uniqueIds = new Set();
        checkboxes.forEach(cb => uniqueIds.add(cb.value));
        const count = uniqueIds.size;
        const bar = document.getElementById('bulkActionBar');
        const countText = document.getElementById('selectedCountText');
        const mobileCount = document.getElementById('mobileSelectedCount');
        const hiddenContainer = document.getElementById('bulkStudentHiddenInputs');

        if (countText) countText.textContent = count;
        if (mobileCount) mobileCount.textContent = count + ' selected';

        if (hiddenContainer) {
            hiddenContainer.innerHTML = '';
            uniqueIds.forEach(id => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'student_ids[]';
                input.value = id;
                hiddenContainer.appendChild(input);
            });
        }

        if (bar) {
            if (count > 0) {
                bar.classList.add('visible');
            } else {
                bar.classList.remove('visible');
            }
        }
    }

    function deselectAllStudents() {
        document.querySelectorAll('.student-select-cb').forEach(cb => cb.checked = false);
        const selectAll = document.getElementById('selectAllStudents');
        if (selectAll) selectAll.checked = false;
        const mobileSelectAll = document.getElementById('mobileSelectAll');
        if (mobileSelectAll) mobileSelectAll.checked = false;
        updateBulkBar();
    }

    function confirmBulkActivation() {
        const checked = document.querySelectorAll('.student-select-cb:checked');
        const count = new Set(Array.from(checked).map(cb => cb.value)).size;
        if (count === 0) {
            alert('Please select at least one learner to activate.');
            return false;
        }
        return confirm(`Are you sure you want to activate accounts for ${count} selected learner(s) and dispatch login credentials to their parents?`);
    }

    function updateParentBulkBar() {
        const checkboxes = document.querySelectorAll('.parent-select-cb:checked');
        const selectedParentsMap = new Map();

        checkboxes.forEach(cb => {
            if (!selectedParentsMap.has(cb.value)) {
                selectedParentsMap.set(cb.value, {
                    hasEmail: cb.dataset.hasEmail === '1',
                    neverLoggedIn: cb.dataset.neverLoggedIn === '1',
                });
            }
        });

        const count = selectedParentsMap.size;
        const bar = document.getElementById('bulkParentActionBar');
        const countText = document.getElementById('parentSelectedCountText');
        const mobileCount = document.getElementById('mobileParentSelectedCount');
        const hiddenContainer = document.getElementById('bulkParentHiddenInputs');
        const resendSpan = document.getElementById('countResendEligible');
        const resetSpan = document.getElementById('countResetEligible');

        let resendEligible = 0;
        let resetEligible = 0;

        selectedParentsMap.forEach(info => {
            if (info.hasEmail && info.neverLoggedIn) resendEligible++;
            if (info.hasEmail && !info.neverLoggedIn) resetEligible++;
        });

        if (countText) countText.textContent = count;
        if (mobileCount) mobileCount.textContent = count + ' selected';
        if (resendSpan) resendSpan.textContent = resendEligible;
        if (resetSpan) resetSpan.textContent = resetEligible;

        if (hiddenContainer) {
            hiddenContainer.innerHTML = '';
            selectedParentsMap.forEach((_, id) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'parent_ids[]';
                input.value = id;
                hiddenContainer.appendChild(input);
            });
        }

        if (bar) {
            if (count > 0) {
                bar.classList.add('visible');
            } else {
                bar.classList.remove('visible');
            }
        }
    }

    function deselectAllParents() {
        document.querySelectorAll('.parent-select-cb').forEach(cb => cb.checked = false);
        const selectAll = document.getElementById('selectAllParents');
        if (selectAll) selectAll.checked = false;
        const mobileSelectAll = document.getElementById('mobileSelectAllParents');
        if (mobileSelectAll) mobileSelectAll.checked = false;
        updateParentBulkBar();
    }

    function submitBulkParentAction(actionType) {
        const checked = document.querySelectorAll('.parent-select-cb:checked');
        const count = new Set(Array.from(checked).map(cb => cb.value)).size;
        if (count === 0) {
            alert('Please select at least one parent.');
            return;
        }

        let confirmMsg = '';
        if (actionType === 'resend') {
            const resendCount = document.getElementById('countResendEligible')?.textContent || '0';
            confirmMsg = `Resend fresh temporary login credentials to ${resendCount} selected parent(s) who haven't logged in yet? (Active accounts will be safely skipped)`;
        } else if (actionType === 'reset_link') {
            const resetCount = document.getElementById('countResetEligible')?.textContent || '0';
            confirmMsg = `Send account reminder and password reset links to ${resetCount} selected active parent(s)? (Unlogged accounts will be skipped)`;
        } else {
            confirmMsg = `Dispatch credentials to all ${count} selected parent(s)?\n• Unlogged parents will receive fresh login credentials.\n• Already-active parents will receive a password reset link (passwords preserved).`;
        }

        if (typeof window.ccaConfirmAction === 'function') {
            window.ccaConfirmAction({
                title: actionType === 'resend' ? 'Resend Temporary Passwords' : (actionType === 'reset_link' ? 'Send Password Reset Links' : 'Dispatch Credentials'),
                message: confirmMsg,
                confirmBtnText: 'Yes, Proceed',
                onConfirm: function() {
                    const typeInput = document.getElementById('bulkParentActionType');
                    if (typeInput) typeInput.value = actionType;
                    const form = document.getElementById('bulkParentActionForm');
                    if (form) form.submit();
                }
            });
            return;
        }

        if (!confirm(confirmMsg)) return;

        const typeInput = document.getElementById('bulkParentActionType');
        if (typeInput) typeInput.value = actionType;
        const form = document.getElementById('bulkParentActionForm');
        if (form) form.submit();
    }

    function openLinkChildModal(parentId, parentName) {
        const linkParentId = document.getElementById('linkParentId');
        const linkParentName = document.getElementById('linkParentName');
        if (linkParentId) linkParentId.value = parentId;
        if (linkParentName) linkParentName.textContent = parentName;
        
        const searchInput = document.getElementById('linkStudentSearch');
        const selectElem = document.getElementById('linkStudentSelect');
        const emptyState = document.getElementById('linkStudentEmptyState');
        const countBadge = document.getElementById('linkStudentMatchCount');

        if (searchInput) searchInput.value = '';
        if (emptyState) emptyState.style.display = 'none';
        if (selectElem) {
            selectElem.style.display = 'block';
            selectElem.selectedIndex = 0;
            const options = selectElem.querySelectorAll('option[data-search]');
            options.forEach(opt => opt.style.display = '');
            if (countBadge) countBadge.textContent = `${options.length} learners`;
        }

        const modal = document.getElementById('modalLinkChild');
        if (modal) {
            modal.classList.add('open');
            if (searchInput) {
                setTimeout(() => searchInput.focus(), 120);
            }
        }

        if (window.lucide) {
            lucide.createIcons();
        }
    }

    function closeLinkChildModal() {
        const modal = document.getElementById('modalLinkChild');
        if (modal) modal.classList.remove('open');
    }

    document.addEventListener('DOMContentLoaded', () => {
        // Master select all (desktop)
        const selectAll = document.getElementById('selectAllStudents');
        if (selectAll) {
            selectAll.addEventListener('change', function() {
                const isChecked = this.checked;
                document.querySelectorAll('.student-select-cb').forEach(cb => {
                    cb.checked = isChecked;
                });
                const mobileSelectAll = document.getElementById('mobileSelectAll');
                if (mobileSelectAll) mobileSelectAll.checked = isChecked;
                updateBulkBar();
            });
        }

        // Master select all (mobile)
        const mobileSelectAll = document.getElementById('mobileSelectAll');
        if (mobileSelectAll) {
            mobileSelectAll.addEventListener('change', function() {
                const isChecked = this.checked;
                document.querySelectorAll('.student-select-cb').forEach(cb => {
                    cb.checked = isChecked;
                });
                if (selectAll) selectAll.checked = isChecked;
                updateBulkBar();
            });
        }

        // Individual checkboxes change
        document.querySelectorAll('.student-select-cb').forEach(cb => {
            cb.addEventListener('change', function() {
                const val = this.value;
                const checked = this.checked;
                // Sync matching checkboxes for this student
                document.querySelectorAll(`.student-select-cb[value="${val}"]`).forEach(other => {
                    other.checked = checked;
                });

                // Update master select all status
                const desktopCbs = document.querySelectorAll('.desktop-table-view .student-select-cb');
                if (selectAll && desktopCbs.length > 0) {
                    selectAll.checked = Array.from(desktopCbs).every(c => c.checked);
                }
                const mobileCbs = document.querySelectorAll('.mobile-cards-view .student-select-cb');
                if (mobileSelectAll && mobileCbs.length > 0) {
                    mobileSelectAll.checked = Array.from(mobileCbs).every(c => c.checked);
                }

                updateBulkBar();
            });
        });

        // Master select all parents (desktop)
        const selectAllParents = document.getElementById('selectAllParents');
        if (selectAllParents) {
            selectAllParents.addEventListener('change', function() {
                const isChecked = this.checked;
                document.querySelectorAll('.parent-select-cb').forEach(cb => cb.checked = isChecked);
                const mobileSelectAll = document.getElementById('mobileSelectAllParents');
                if (mobileSelectAll) mobileSelectAll.checked = isChecked;
                updateParentBulkBar();
            });
        }

        // Master select all parents (mobile)
        const mobileSelectAllParents = document.getElementById('mobileSelectAllParents');
        if (mobileSelectAllParents) {
            mobileSelectAllParents.addEventListener('change', function() {
                const isChecked = this.checked;
                document.querySelectorAll('.parent-select-cb').forEach(cb => cb.checked = isChecked);
                if (selectAllParents) selectAllParents.checked = isChecked;
                updateParentBulkBar();
            });
        }

        // Individual parent checkboxes
        document.querySelectorAll('.parent-select-cb').forEach(cb => {
            cb.addEventListener('change', function() {
                const val = this.value;
                const checked = this.checked;
                document.querySelectorAll(`.parent-select-cb[value="${val}"]`).forEach(other => other.checked = checked);

                const desktopCbs = document.querySelectorAll('.desktop-table-view .parent-select-cb');
                if (selectAllParents && desktopCbs.length > 0) {
                    selectAllParents.checked = Array.from(desktopCbs).every(c => c.checked);
                }
                const mobileCbs = document.querySelectorAll('.mobile-cards-view .parent-select-cb');
                if (mobileSelectAllParents && mobileCbs.length > 0) {
                    mobileSelectAllParents.checked = Array.from(mobileCbs).every(c => c.checked);
                }

                updateParentBulkBar();
            });
        });

        // Parent linking search filter
        const searchInput = document.getElementById('linkStudentSearch');
        const selectElem = document.getElementById('linkStudentSelect');
        const emptyState = document.getElementById('linkStudentEmptyState');
        const searchTermSpan = document.getElementById('linkStudentSearchTerm');
        const countBadge = document.getElementById('linkStudentMatchCount');

        if (searchInput && selectElem) {
            searchInput.addEventListener('input', () => {
                const query = searchInput.value.trim().toLowerCase();
                const options = selectElem.querySelectorAll('option[data-search]');
                let matchCount = 0;

                options.forEach(opt => {
                    const text = opt.getAttribute('data-search') || '';
                    if (!query || text.includes(query)) {
                        opt.style.display = '';
                        matchCount++;
                    } else {
                        opt.style.display = 'none';
                    }
                });

                if (countBadge) {
                    countBadge.textContent = `${matchCount} ${matchCount === 1 ? 'match' : 'matches'}`;
                }

                if (matchCount === 0 && query !== '') {
                    if (emptyState) {
                        searchTermSpan.textContent = searchInput.value.trim();
                        emptyState.style.display = 'block';
                    }
                    selectElem.style.display = 'none';
                } else {
                    if (emptyState) emptyState.style.display = 'none';
                    selectElem.style.display = 'block';
                }
            });
        }

        // Contextual Delete Parent Modal in Parent Directory
        const deleteParentModal = document.getElementById('deleteParentModal');
        const closeDeleteParentModalBtn = document.getElementById('closeDeleteParentModalBtn');
        const cancelDeleteParentModalBtn = document.getElementById('cancelDeleteParentModalBtn');
        const openDeleteParentBtns = document.querySelectorAll('.btn-delete-parent');
        const deleteParentModalForm = document.getElementById('deleteParentModalForm');
        const deleteModalParentName = document.getElementById('delete_modal_parent_name');
        const deleteModalParentEmail = document.getElementById('delete_modal_parent_email');
        const deleteModalLinkedCount = document.getElementById('delete_modal_linked_count');

        if (openDeleteParentBtns.length > 0 && deleteParentModal) {
            openDeleteParentBtns.forEach(btn => {
                btn.addEventListener('click', function() {
                    const parentName = this.dataset.parentName;
                    const parentEmail = this.dataset.parentEmail;
                    const studentsCount = this.dataset.studentsCount || '0';
                    const deleteUrl = this.dataset.deleteUrl;

                    if (deleteModalParentName) deleteModalParentName.textContent = parentName;
                    if (deleteModalParentEmail) deleteModalParentEmail.textContent = parentEmail || 'No email registered';
                    if (deleteModalLinkedCount) deleteModalLinkedCount.textContent = studentsCount;
                    if (deleteParentModalForm) deleteParentModalForm.action = deleteUrl;

                    deleteParentModal.style.display = 'flex';
                    if (window.lucide) window.lucide.createIcons();
                });
            });

            const closeDeleteParentModal = () => {
                deleteParentModal.style.display = 'none';
            };

            if (closeDeleteParentModalBtn) closeDeleteParentModalBtn.addEventListener('click', closeDeleteParentModal);
            if (cancelDeleteParentModalBtn) cancelDeleteParentModalBtn.addEventListener('click', closeDeleteParentModal);
            deleteParentModal.addEventListener('click', function(e) {
                if (e.target === deleteParentModal) closeDeleteParentModal();
            });
        }

        if (window.lucide) {
            lucide.createIcons();
        }
    });
</script>
@endsection
