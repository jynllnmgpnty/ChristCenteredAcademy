@extends('layouts.dashboard')

@section('title', 'Students - SIS')
@section('page_title', 'Student Information System')

@section('content')
<style>
    /* ─── CCA System Theme Overrides & Component Alignments ─── */
    .students-container {
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    /* System Status Chips Bar */
    .system-chips-bar {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        align-items: center;
    }
    .system-chip {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 8px 16px;
        border-radius: var(--radius-full, 9999px);
        border: 1.5px solid #cbd5e1;
        background: #ffffff;
        font-family: var(--font-heading);
        font-size: 0.8rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        color: #475569;
        text-decoration: none;
        transition: all 0.2s ease;
        box-shadow: 0 1px 3px rgba(0,0,0,0.03);
    }
    .system-chip:hover {
        border-color: var(--portal-navy);
        color: var(--portal-navy);
        transform: translateY(-1px);
    }
    .system-chip.active {
        background: var(--portal-navy);
        border-color: var(--portal-navy);
        color: #ffffff;
        box-shadow: 0 4px 12px rgba(7, 9, 90, 0.25);
    }
    .system-chip .chip-count {
        font-size: 0.74rem;
        font-weight: 800;
        background: rgba(0, 0, 0, 0.08);
        padding: 2px 8px;
        border-radius: 999px;
    }
    .system-chip.active .chip-count {
        background: #ffde1b;
        color: #07095a;
    }

    /* Filter Toolbar Card */
    .system-filter-card {
        padding: 16px 20px;
        border-radius: 16px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04);
        display: flex;
        gap: 12px;
        flex-wrap: wrap;
        align-items: center;
    }

    .filter-tag-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #eff6ff;
        color: #1e40af;
        border: 1px solid #bfdbfe;
        padding: 5px 12px;
        border-radius: 999px;
        font-family: var(--font-heading);
        font-size: 0.74rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.02em;
    }
    .filter-tag-chip button {
        border: none;
        background: transparent;
        color: inherit;
        cursor: pointer;
        font-size: 1rem;
        line-height: 1;
        padding: 0 2px;
    }

    /* Split Button Dropdown - Unified Pill Container */
    .split-dropdown-wrap {
        position: relative;
        display: inline-flex;
        border-radius: var(--radius-full, 9999px);
        box-shadow: 0 4px 16px rgba(255, 222, 27, 0.35);
        vertical-align: middle;
    }
    .split-button-group {
        display: inline-flex;
        border-radius: 12px;
        overflow: hidden;
        border: 1px solid #e2be12;
        background: linear-gradient(135deg, #ffde1b 0%, #f4d03f 100%);
        box-shadow: 0 4px 18px rgba(255, 222, 27, 0.4), 0 2px 6px rgba(0, 0, 0, 0.2);
        transition: all 0.22s cubic-bezier(0.4, 0, 0.2, 1);
        vertical-align: middle;
    }
    .split-button-group:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 26px rgba(255, 222, 27, 0.58), 0 3px 10px rgba(0, 0, 0, 0.25);
    }
    .split-button-group:active {
        transform: translateY(0);
        box-shadow: 0 2px 8px rgba(255, 222, 27, 0.3);
    }
    .split-button-group .btn {
        border-radius: 0 !important;
        border: none !important;
        box-shadow: none !important;
        margin: 0 !important;
        min-height: 42px !important;
        height: 42px !important;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        line-height: 1;
        font-family: var(--font-heading, inherit);
        font-size: 0.86rem;
        font-weight: 800;
        color: #07095a !important;
        background: transparent !important;
        text-decoration: none !important;
        transition: background 0.15s ease;
    }
    .split-button-group .split-btn-primary {
        padding: 0 18px !important;
        border-top-left-radius: 12px !important;
        border-bottom-left-radius: 12px !important;
    }
    .split-button-group .split-btn-primary:hover {
        background: rgba(255, 255, 255, 0.25) !important;
    }
    .split-button-group .split-btn-toggle {
        padding: 0 12px !important;
        border-top-right-radius: 12px !important;
        border-bottom-right-radius: 12px !important;
        border-left: 1.5px solid rgba(7, 9, 90, 0.18) !important;
        cursor: pointer;
    }
    .split-button-group .split-btn-toggle:hover {
        background: rgba(7, 9, 90, 0.08) !important;
    }
    .split-button-group .btn:focus-visible {
        outline: 2px solid #07095a !important;
        outline-offset: -2px !important;
        z-index: 2;
    }
    .split-popover {
        position: fixed !important;
        z-index: 99999 !important;
        min-width: 280px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 12px 32px rgba(7, 9, 90, 0.22);
        padding: 6px;
        display: none;
        flex-direction: column;
    }
    .split-popover.open {
        display: flex !important;
    }
    .split-popover a {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 10px 14px;
        text-decoration: none;
        color: #1e293b;
        border-radius: 8px;
        transition: background 0.15s ease;
    }
    .split-popover a:hover,
    .split-popover a:focus-visible {
        background: #f8fafc;
        color: var(--portal-navy);
        outline: none;
    }
    .split-popover strong {
        font-family: var(--font-heading);
        font-size: 0.84rem;
        font-weight: 800;
        display: block;
    }
    .split-popover small {
        font-size: 0.74rem;
        color: #64748b;
        display: block;
        margin-top: 2px;
    }

    /* Students View Layout & Two-Layer Table Container */
    .students-container {
        display: flex;
        flex-direction: column;
        gap: 20px;
        min-width: 0;
        width: 100%;
    }
    .students-container .admin-hero-banner {
        overflow: visible !important;
        position: relative;
        z-index: 30;
    }
    .students-container .admin-hero-actions {
        position: relative;
        z-index: 35;
    }
    .table-card {
        border-radius: 16px !important;
        overflow: hidden !important;
        background: #ffffff !important;
        border: 1px solid #e2e8f0 !important;
        box-shadow: 0 4px 20px rgba(7, 9, 90, 0.05) !important;
        width: 100%;
    }
    .table-scroll {
        overflow-x: auto;
        width: 100%;
        -webkit-overflow-scrolling: touch;
    }
    .table-scroll:focus-visible {
        outline: 2px solid var(--portal-gold);
        outline-offset: -2px;
    }
    .students-data-table {
        width: 100%;
        min-width: 1100px;
        border-collapse: collapse;
        table-layout: fixed;
        margin: 0;
    }
    .students-data-table thead tr th {
        background: var(--portal-navy) !important;
        color: #ffffff !important;
        font-family: var(--font-heading);
        font-size: 0.74rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        padding: 14px 16px;
        border: none;
        vertical-align: middle;
        white-space: nowrap;
    }
    .students-data-table tbody tr {
        border-bottom: 1px solid #f1f5f9;
        transition: background-color 0.15s ease;
    }
    .students-data-table tbody tr.interactive-row {
        cursor: pointer;
    }
    .students-data-table tbody tr:hover td {
        background: #f4f6fc !important;
    }
    .students-data-table tbody td {
        padding: 13px 16px;
        vertical-align: middle;
        background: #ffffff;
        font-size: 0.88rem;
    }
    .students-data-table td.chk-cell,
    .students-data-table th.chk-cell {
        width: 48px;
        min-width: 48px;
        max-width: 48px;
        text-align: center;
        padding: 14px 8px;
    }
    .students-data-table td.chk-cell input,
    .students-data-table th.chk-cell input {
        width: 17px;
        height: 17px;
        accent-color: var(--portal-navy);
        cursor: pointer;
    }

    /* Sticky Left Columns: Checkbox & Student Details */
    .students-data-table th.col-sticky-chk,
    .students-data-table td.col-sticky-chk {
        position: sticky;
        left: 0;
        z-index: 10;
        background: #ffffff;
    }
    .students-data-table th.col-sticky-chk {
        z-index: 20;
        background: var(--portal-navy) !important;
        color: #ffffff !important;
    }
    .students-data-table tr.interactive-row:hover td.col-sticky-chk {
        background: #f4f6fc !important;
    }

    .students-data-table th.col-sticky-student,
    .students-data-table td.col-sticky-student {
        position: sticky;
        left: 48px; /* exactly col 1 width */
        z-index: 10;
        background: #ffffff;
        box-shadow: 4px 0 10px rgba(7, 9, 90, 0.08);
    }
    .students-data-table th.col-sticky-student {
        z-index: 20;
        background: var(--portal-navy) !important;
        color: #ffffff !important;
    }
    .students-data-table tr.interactive-row:hover td.col-sticky-student {
        background: #f4f6fc !important;
    }

    /* Sticky Actions Column */
    .students-data-table th.col-sticky-actions,
    .students-data-table td.col-sticky-actions {
        position: sticky;
        right: 0;
        box-shadow: -4px 0 10px rgba(7, 9, 90, 0.06);
    }
    .students-data-table th.col-sticky-actions {
        z-index: 10;
        background: var(--portal-navy) !important;
        color: #ffffff !important;
    }
    .students-data-table td.col-sticky-actions {
        z-index: 5;
        background: #ffffff;
    }
    .students-data-table tr.interactive-row:hover td.col-sticky-actions {
        background: #f4f6fc !important;
    }

    /* Status Select Badge Pill */
    .status-select-pill {
        appearance: none;
        -webkit-appearance: none;
        -moz-appearance: none;
        font-family: var(--font-heading, 'Montserrat', sans-serif);
        font-size: 0.74rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        padding: 5px 24px 5px 12px;
        border-radius: 999px;
        cursor: pointer;
        outline: none;
        transition: all 0.2s ease;
        background-repeat: no-repeat;
        background-position: right 8px center;
        background-size: 10px 10px;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%23475569' stroke-width='2.5'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' d='M19 9l-7 7-7-7'%3E%3C/path%3E%3C/svg%3E");
    }
    .status-select-pill:focus {
        box-shadow: 0 0 0 3px rgba(7, 9, 90, 0.15);
    }
    .status-select-pill:disabled {
        opacity: 0.6;
        cursor: not-allowed;
    }
    .status-pill-enrolled {
        background-color: #ecfdf5 !important;
        color: #065f46 !important;
        border: 1.5px solid #a7f3d0 !important;
    }
    .status-pill-dropped {
        background-color: #fef2f2 !important;
        color: #991b1b !important;
        border: 1.5px solid #fecaca !important;
    }
    .status-pill-transferred {
        background-color: #fffbeb !important;
        color: #92400e !important;
        border: 1.5px solid #fde68a !important;
    }
    .status-pill-pending {
        background-color: #fefce8 !important;
        color: #854d0e !important;
        border: 1.5px solid #fef08a !important;
    }
    .status-pill-graduated {
        background-color: #eff6ff !important;
        color: #1e40af !important;
        border: 1.5px solid #bfdbfe !important;
    }
    .status-pill-archived {
        background-color: #f1f5f9 !important;
        color: #475569 !important;
        border: 1.5px solid #cbd5e1 !important;
    }

    /* Row Popover Menu */
    .row-popover-menu {
        position: fixed;
        z-index: 1050;
        min-width: 220px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 12px 32px rgba(7, 9, 90, 0.18);
        padding: 6px;
        display: none;
        flex-direction: column;
    }
    .row-popover-menu.open {
        display: flex;
    }
    .row-popover-menu a, .row-popover-menu button {
        display: flex;
        align-items: center;
        gap: 10px;
        width: 100%;
        text-align: left;
        padding: 8px 12px;
        background: none;
        border: 0;
        border-radius: 8px;
        font-family: var(--font-heading);
        font-size: 0.78rem;
        font-weight: 700;
        color: #1e293b;
        text-decoration: none;
        cursor: pointer;
        transition: background 0.15s ease;
    }
    .row-popover-menu a:hover, .row-popover-menu button:hover {
        background: #f1f5f9;
        color: var(--portal-navy);
    }
    .row-popover-menu hr {
        border: 0;
        border-top: 1px solid #e2e8f0;
        margin: 4px 0;
    }
    .row-popover-menu .danger-link {
        color: var(--portal-red) !important;
    }
    .row-popover-menu .danger-link:hover {
        background: #fef2f2 !important;
    }

    /* Floating Multi-Select Bulk Bar */
    .system-bulk-bar {
        position: fixed;
        left: 50%;
        transform: translateX(-50%);
        bottom: calc(24px + env(safe-area-inset-bottom, 0px));
        background: var(--portal-navy);
        color: #ffffff;
        border-radius: 16px;
        padding: 10px 16px 10px 22px;
        display: none;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
        box-shadow: 0 12px 36px rgba(7, 9, 90, 0.45);
        z-index: 1000;
        border: 2px solid #ffde1b;
    }
    .system-bulk-bar.visible {
        display: flex;
    }
    .system-bulk-bar .bulk-count {
        font-family: var(--font-heading);
        font-weight: 800;
        color: #ffde1b;
        font-size: 0.9rem;
    }
    @media (max-width: 1023px) {
        .system-bulk-bar {
            bottom: calc(75px + env(safe-area-inset-bottom, 0px) + 10px);
            width: calc(100vw - 24px);
            max-width: 480px;
            justify-content: center;
            padding: 10px 14px;
            gap: 8px;
        }
        .system-bulk-bar .btn {
            font-size: 0.74rem !important;
            padding: 6px 10px !important;
        }
    }

    /* Modal System Dialogs */
    .system-modal-scrim {
        position: fixed;
        inset: 0;
        background: rgba(7, 9, 90, 0.65);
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
        max-width: 580px;
        box-shadow: 0 25px 50px rgba(0,0,0,0.25);
        display: flex;
        flex-direction: column;
        border: 1px solid #e2e8f0;
        overflow: hidden;
    }
    .system-modal-header {
        background: linear-gradient(135deg, #07095a 0%, #143a91 100%);
        padding: 16px 22px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-bottom: 3px solid #ffde1b;
    }
    .system-modal-header h3 {
        margin: 0;
        color: #ffffff;
        font-family: var(--font-heading);
        font-size: 1.15rem;
        font-weight: 800;
    }
    .system-modal-body {
        padding: 20px 24px;
        display: flex;
        flex-direction: column;
        gap: 14px;
    }
    .system-modal-footer {
        padding: 14px 24px;
        border-top: 1px solid #e2e8f0;
        display: flex;
        gap: 10px;
        justify-content: flex-end;
        background: #f8fafc;
    }

    /* Floating Toast */
    .system-toast-banner {
        position: fixed;
        top: 80px;
        right: 24px;
        z-index: 3000;
        background: #030443;
        color: #ffffff;
        padding: 14px 20px;
        border-radius: 12px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
        display: none;
        align-items: center;
        gap: 16px;
        font-size: 0.88rem;
        border-left: 4px solid #ffde1b;
    }
    .system-toast-banner.visible {
        display: flex;
    }
    .system-toast-banner button {
        background: none;
        border: none;
        color: #ffde1b;
        font-family: var(--font-heading);
        font-weight: 800;
        text-transform: uppercase;
        cursor: pointer;
        padding: 0;
        font-size: 0.78rem;
    }
</style>

<div class="students-container">
    {{-- Shared Brand Hero Banner --}}
    <div class="admin-hero-banner">
        <div class="admin-hero-content">
            <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 10px;">
                <div style="display: inline-flex; align-items: center; gap: 8px; background: rgba(255, 222, 27, 0.15); border: 1px solid rgba(255, 222, 27, 0.35); padding: 4px 12px; border-radius: 999px; width: fit-content;">
                    <span style="width: 8px; height: 8px; border-radius: 50%; background: #ffde1b; display: inline-block; box-shadow: 0 0 8px #ffde1b;"></span>
                    <span style="color: #ffde1b; font-size: 0.74rem; font-weight: 800; letter-spacing: 0.05em; text-transform: uppercase;">Learner Registry</span>
                </div>
                @if($activeSchoolYear)
                    <a href="{{ route('admin.school-years.index') }}" class="admin-hero-pill" title="Manage Academic Years in Institutional Settings">
                        <i data-lucide="calendar" style="width: 12px; height: 12px; color: #ffde1b;"></i>
                        <span>Active Term: {{ $activeSchoolYear->name }}</span>
                    </a>
                @endif
            </div>
            <h1 class="admin-hero-title">Students &amp; SIS Directory</h1>
            <p class="admin-hero-subtitle">
                Centralized registry of enrolled learners, portal activation states, LRN tracking, and profile administration.
            </p>
        </div>
        <div class="admin-hero-actions">
            {{-- Export CSV (Secondary) --}}
            <a href="{{ route('admin.reports.students.export') }}" class="btn btn-hero-glass btn-sm">
                <i data-lucide="download"></i> <span>Export CSV</span>
            </a>

            {{-- Split Button: Primary Add Student --}}
            <div class="split-dropdown-wrap" id="splitAddStudent">
                <div class="split-button-group">
                    <a href="{{ route('admin.students.create') }}" class="btn split-btn-primary">
                        <i data-lucide="plus-circle" style="width: 16px; height: 16px;"></i> <span>Add Student</span>
                    </a>
                    <button type="button" class="btn split-btn-toggle" id="btnToggleSplitMenu" aria-label="More ways to register students" aria-haspopup="menu" aria-expanded="false">
                        <i data-lucide="chevron-down" style="width: 15px; height: 15px;"></i>
                    </button>
                </div>
                <div class="split-popover" id="splitMenuDropdown" role="menu">
                    <a href="{{ route('admin.students.create') }}" role="menuitem">
                        <i data-lucide="user-plus" style="width: 18px; height: 18px; color: var(--portal-navy); margin-top: 2px;"></i>
                        <div>
                            <strong>Single Student</strong>
                            <small>Manual registration with full bio-data and parent linking</small>
                        </div>
                    </a>
                    <a href="{{ route('admin.students.import') }}" role="menuitem">
                        <i data-lucide="file-up" style="width: 18px; height: 18px; color: var(--portal-navy); margin-top: 2px;"></i>
                        <div>
                            <strong>Bulk Import</strong>
                            <small>Upload official DepEd CSV or Excel student roster</small>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- Saved Status Views Chips Bar --}}
    <div class="system-chips-bar" role="group" aria-label="Filter learners by status">
        <a href="{{ route('admin.students.index', array_merge(request()->except(['page', 'status_filter']), ['status_filter' => 'all'])) }}" 
           class="system-chip {{ $statusFilter === 'all' ? 'active' : '' }}">
            <span>All</span>
            <span class="chip-count">{{ number_format($counts['all']) }}</span>
        </a>

        <a href="{{ route('admin.students.index', array_merge(request()->except(['page', 'status_filter']), ['status_filter' => 'pending'])) }}" 
           class="system-chip {{ $statusFilter === 'pending' ? 'active' : '' }}">
            <span>Pending Activation</span>
            <span class="chip-count">{{ number_format($counts['pending']) }}</span>
        </a>

        <a href="{{ route('admin.students.index', array_merge(request()->except(['page', 'status_filter']), ['status_filter' => 'activated'])) }}" 
           class="system-chip {{ $statusFilter === 'activated' ? 'active' : '' }}">
            <span>Activated</span>
            <span class="chip-count">{{ number_format($counts['activated']) }}</span>
        </a>

        <a href="{{ route('admin.students.index', array_merge(request()->except(['page', 'status_filter']), ['status_filter' => 'noparent'])) }}" 
           class="system-chip {{ $statusFilter === 'noparent' ? 'active' : '' }}">
            <span>Missing Parent Info</span>
            <span class="chip-count">{{ number_format($counts['noparent']) }}</span>
        </a>
    </div>

    {{-- System Filter Toolbar Card --}}
    <div class="system-filter-card">
        <form method="GET" action="{{ route('admin.students.index') }}" style="display: flex; gap: 12px; flex-wrap: wrap; align-items: center; width: 100%;">
            @if(request('status_filter'))
                <input type="hidden" name="status_filter" value="{{ request('status_filter') }}">
            @endif

            {{-- System Search Box --}}
            <div class="admin-search-box" style="flex: 2; min-width: 260px; position: relative;">
                <i data-lucide="search" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); width: 16px; height: 16px; color: #94a3b8; pointer-events: none;"></i>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search Student ID, LRN, or Name..." class="admin-search-input" data-auto-search="true">
            </div>

            {{-- System Select Pill for Academic Year --}}
            <div style="flex: 1; min-width: 180px;">
                <select name="school_year_id" class="admin-select-pill" style="width: 100%;" onchange="this.form.submit()">
                    @if($activeSchoolYear)
                        <option value="{{ $activeSchoolYear->id }}" {{ $selectedSchoolYear == $activeSchoolYear->id ? 'selected' : '' }}>
                            {{ $activeSchoolYear->name }} (Active Term)
                        </option>
                    @endif
                    <option value="all" {{ $selectedSchoolYear === 'all' ? 'selected' : '' }}>All Academic Years (Search All)</option>
                    @foreach($schoolYears as $sy)
                        @if(!$activeSchoolYear || $sy->id !== $activeSchoolYear->id)
                            <option value="{{ $sy->id }}" {{ $selectedSchoolYear == $sy->id ? 'selected' : '' }}>
                                {{ $sy->name }} {{ $sy->isPast() ? '(Archived / Historical)' : '' }}
                            </option>
                        @endif
                    @endforeach
                </select>
            </div>

            {{-- System Select Pill for Grade Level --}}
            <div style="flex: 1; min-width: 170px;">
                <select name="grade_level" class="admin-select-pill" style="width: 100%;" onchange="this.form.submit()">
                    <option value="">All Grade Levels</option>
                    @foreach($gradeLevels as $gl)
                        <option value="{{ $gl }}" {{ request('grade_level') == $gl ? 'selected' : '' }}>{{ $gl }}</option>
                    @endforeach
                </select>
            </div>

            <div style="display: flex; gap: 8px;">
                <button type="submit" class="btn btn-navy btn-sm" style="display: inline-flex; align-items: center; gap: 6px; padding: 10px 18px; font-weight: 700;">
                    <i data-lucide="filter" style="width: 15px; height: 15px;"></i> Filter
                </button>
            </div>

            {{-- Removable active filter chips --}}
            @if($selectedSchoolYear === 'all')
                <span class="filter-tag-chip">
                    All Terms
                    <button type="button" onclick="clearParam('school_year_id')" aria-label="Reset to active academic year">&times;</button>
                </span>
            @elseif($selectedSchoolYear && $activeSchoolYear && $selectedSchoolYear != $activeSchoolYear->id)
                @php $chosenSy = $schoolYears->firstWhere('id', $selectedSchoolYear); @endphp
                @if($chosenSy)
                    <span class="filter-tag-chip">
                        Term: {{ $chosenSy->name }}
                        <button type="button" onclick="clearParam('school_year_id')" aria-label="Reset to active academic year">&times;</button>
                    </span>
                @endif
            @endif

            @if(request('search'))
                <span class="filter-tag-chip">
                    Search: "{{ request('search') }}"
                    <button type="button" onclick="clearParam('search')" aria-label="Clear search">&times;</button>
                </span>
            @endif

            @if(request('grade_level'))
                <span class="filter-tag-chip">
                    {{ request('grade_level') }}
                    <button type="button" onclick="clearParam('grade_level')" aria-label="Clear grade filter">&times;</button>
                </span>
            @endif

            @if(request('search') || request('grade_level') || (request('status_filter') && request('status_filter') !== 'all') || ($selectedSchoolYear && $selectedSchoolYear === 'all') || ($selectedSchoolYear && $activeSchoolYear && $selectedSchoolYear != $activeSchoolYear->id))
                <a href="{{ route('admin.students.index') }}" class="btn btn-outline btn-sm" style="padding: 10px 14px;" title="Reset to active academic year">
                    <i data-lucide="rotate-ccw" style="width: 15px; height: 15px;"></i> Reset to Active Term
                </a>
            @endif
        </form>
    </div>

    {{-- Notice when viewing historical past academic year data --}}
    @if($selectedSchoolYear && $activeSchoolYear && $selectedSchoolYear != $activeSchoolYear->id && $selectedSchoolYear !== 'all')
        @php $viewingSy = $schoolYears->firstWhere('id', $selectedSchoolYear); @endphp
        @if($viewingSy)
            <div style="background: #f8fafc; border: 1px solid #cbd5e1; border-left: 4px solid #64748b; padding: 12px 16px; border-radius: 8px; margin-bottom: 16px; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <i data-lucide="archive" style="width: 18px; height: 18px; color: #64748b; flex-shrink: 0;"></i>
                    <span style="font-size: 0.88rem; color: #334155; font-weight: 600;">
                        Viewing historical SIS data for <strong>Academic Year {{ $viewingSy->name }}</strong>. Historical records are accessible without activating the academic year.
                    </span>
                </div>
                <a href="{{ route('admin.students.index') }}" style="font-size: 0.82rem; font-weight: 700; color: #07095a; text-decoration: none;">
                    Back to Active Term ({{ $activeSchoolYear->name }}) &rarr;
                </a>
            </div>
        @endif
    @endif

    {{-- Alert when search finds matches in past academic years --}}
    @if(!empty($pastMatchesCount) && $pastMatchesCount > 0)
        <div style="background: #eff6ff; border: 1px solid #bfdbfe; border-left: 4px solid #3b82f6; color: #1e40af; padding: 12px 16px; border-radius: 8px; margin-bottom: 16px; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <i data-lucide="info" style="width: 18px; height: 18px; color: #2563eb; flex-shrink: 0;"></i>
                <span style="font-size: 0.88rem; font-weight: 600;">
                    Found <strong>{{ $pastMatchesCount }}</strong> student record(s) matching your search in other academic years.
                </span>
            </div>
            <a href="{{ route('admin.students.index', array_merge(request()->all(), ['school_year_id' => 'all'])) }}" class="btn btn-navy btn-sm" style="font-weight: 700; display: inline-flex; align-items: center; gap: 6px;">
                <i data-lucide="search" style="width: 14px; height: 14px;"></i> Search All Academic Years
            </a>
        </div>
    @endif

    {{-- System Table Card with Universal Navy Thead Header --}}
    <div class="card table-card" style="padding: 0;">
        @if($students->count() > 0)
            <div class="desktop-table-view">
                <div class="table-scroll" tabindex="0" role="region" aria-label="Students Directory Table">
                    <table class="students-data-table">
                        <colgroup>
                            <col style="width: 48px;">
                            <col style="width: 260px;">
                            <col style="width: 140px;">
                            <col style="width: 150px;">
                            <col style="width: 140px;">
                            <col style="width: 140px;">
                            <col style="width: 140px;">
                            <col style="width: 190px;">
                            <col style="width: 180px;">
                        </colgroup>
                        <thead>
                            <tr>
                                <th class="chk-cell col-sticky-chk">
                                    <input type="checkbox" id="chkSelectAll" aria-label="Select all students on this page">
                                </th>
                                <th class="col-sticky-student">Student Details</th>
                                <th>ID Number / LRN</th>
                                <th>Grade &amp; Section</th>
                                <th>Status</th>
                                <th>Payment Plan</th>
                                <th>Portal Access</th>
                                <th>Parent / Guardian</th>
                                <th class="col-sticky-actions" style="text-align: right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($students as $student)
                                @php
                                    $primaryParent = $student->parents->first();
                                    $parentName = $primaryParent ? $primaryParent->full_name : $student->sis_guardian_name;
                                    $parentEmail = $primaryParent ? $primaryParent->email : $student->sis_guardian_email;
                                    $hasParentName = !empty($parentName) && !in_array(strtolower(trim($parentName)), ['parent / guardian', 'none', 'n/a', '-', '']);
                                    $hasParentEmail = !empty($parentEmail) && filter_var($parentEmail, FILTER_VALIDATE_EMAIL);
                                    $hasParent = !empty($primaryParent) || $hasParentName;
                                    $relationship = $primaryParent ? ($primaryParent->pivot->relationship ?? 'Guardian') : ($student->guardian_relationship ?: 'Guardian');
                                    $isActivated = $student->isActivated();
                                    $contextSyId = ($selectedSchoolYear && $selectedSchoolYear !== 'all') ? (int) $selectedSchoolYear : null;
                                    $isPastData = $student->isPastData($contextSyId);
                                @endphp
                                <tr class="interactive-row" data-href="{{ route('admin.students.show', $student) }}" data-id="{{ $student->id }}">
                                    <td class="chk-cell col-sticky-chk" onclick="event.stopPropagation();">
                                        <input type="checkbox" class="stu-select-cb" 
                                               value="{{ $student->id }}" 
                                               data-name="{{ $student->full_name }}" 
                                               data-email="{{ $parentEmail }}" 
                                               data-id-card-url="{{ route('admin.students.id-card', $student) }}"
                                               aria-label="Select {{ $student->full_name }}">
                                    </td>
                                    <td class="col-sticky-student">
                                        <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                                            @if($student->avatar_url)
                                                <img src="{{ $student->avatar_url }}" alt="" style="width: 38px; height: 38px; border-radius: 50%; object-fit: cover; border: 2px solid #ffde1b; flex-shrink: 0;">
                                            @else
                                                <div style="width: 38px; height: 38px; border-radius: 50%; background: linear-gradient(135deg, #07095a, #143a91); color: #ffffff; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 0.88rem; border: 2px solid #ffde1b; flex-shrink: 0;">
                                                    {{ $student->initials }}
                                                </div>
                                            @endif
                                            <div style="min-width: 0; flex: 1;">
                                                <div style="font-weight: 800; color: #07095a; font-size: 0.94rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="{{ $student->full_name }}">{{ $student->full_name }}</div>
                                                <div style="font-size: 0.78rem; color: #64748b; white-space: nowrap;">{{ $student->gender ? ucfirst($student->gender) : 'No gender set' }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div style="font-weight: 700; color: #1e293b; font-family: monospace; font-size: 0.88rem; white-space: nowrap;">{{ $student->student_number }}</div>
                                        <div style="font-size: 0.76rem; color: #64748b; font-family: monospace; white-space: nowrap;">LRN: {{ $student->lrn ?? 'N/A' }}</div>
                                    </td>
                                    <td>
                                        @php
                                            $yearEnrollment = $student->preferredEnrollment(
                                                ($selectedSchoolYear && $selectedSchoolYear !== 'all') ? (int) $selectedSchoolYear : null
                                            );
                                            $displayGrade = $yearEnrollment?->grade_level ?: $student->grade_level;
                                            $displaySection = $yearEnrollment?->section ?: ($student->section ?: 'Regular');
                                            $curStatus = strtolower($yearEnrollment?->enrollment_status ?: ($student->enrollment_status ?? 'enrolled'));
                                        @endphp
                                        <span class="admin-badge badge-navy" style="white-space: nowrap;">
                                            {{ $displayGrade }} &bull; {{ $displaySection }}
                                        </span>
                                        @if($selectedSchoolYear === 'all' && $yearEnrollment?->schoolYear)
                                            <div style="font-size: 0.7rem; color: #64748b; margin-top: 2px;">
                                                AY {{ $yearEnrollment->schoolYear->name }}
                                            </div>
                                        @endif
                                    </td>
                                    <td onclick="event.stopPropagation();">
                                        <select class="status-select-pill status-pill-{{ $curStatus }}" 
                                                data-student-id="{{ $student->id }}" 
                                                data-original="{{ $curStatus }}"
                                                onchange="handleStudentStatusChange(this, {{ $student->id }})"
                                                title="Change enrollment status for {{ $student->full_name }}">
                                            <option value="enrolled" {{ $curStatus === 'enrolled' ? 'selected' : '' }}>Enrolled</option>
                                            <option value="dropped" {{ $curStatus === 'dropped' ? 'selected' : '' }}>Dropped</option>
                                            <option value="transferred" {{ $curStatus === 'transferred' ? 'selected' : '' }}>Transferred</option>
                                            @if(!in_array($curStatus, ['enrolled', 'dropped', 'transferred']))
                                                <option value="{{ $curStatus }}" selected>{{ ucfirst($curStatus) }}</option>
                                            @endif
                                        </select>
                                    </td>
                                    </td>
                                    <td>
                                        @if($student->isFullPayment())
                                            <span class="admin-badge badge-success" style="white-space: nowrap;">
                                                <i data-lucide="zap" style="width: 11px; height: 11px;"></i> Full Payment
                                            </span>
                                        @else
                                            <span class="admin-badge badge-navy" style="white-space: nowrap;">
                                                <i data-lucide="calendar" style="width: 11px; height: 11px;"></i> Installment
                                            </span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($isActivated)
                                            <span class="admin-badge badge-success" style="white-space: nowrap;">
                                                <i data-lucide="check" style="width: 11px; height: 11px;"></i> Activated
                                            </span>
                                        @elseif(!$hasParent)
                                            <span class="admin-badge badge-danger" style="white-space: nowrap;">
                                                <i data-lucide="alert-triangle" style="width: 11px; height: 11px;"></i> Needs Parent
                                            </span>
                                        @elseif(!$hasParentEmail)
                                            <span class="admin-badge badge-danger" style="white-space: nowrap;">
                                                <i data-lucide="mail-warning" style="width: 11px; height: 11px;"></i> Need Valid Email
                                            </span>
                                        @else
                                            <span class="admin-badge badge-warning" style="white-space: nowrap;">
                                                <i data-lucide="clock" style="width: 11px; height: 11px;"></i> Pending
                                            </span>
                                        @endif
                                    </td>
                                    <td onclick="event.stopPropagation();">
                                        @if($hasParent)
                                            <div style="font-weight: 700; color: #1e293b; font-size: 0.86rem; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; line-height: 1.3;" title="{{ $parentName }}">{{ $parentName }}</div>
                                            <div style="font-size: 0.76rem; color: #64748b; white-space: nowrap;">({{ $relationship }})</div>
                                        @else
                                            <span style="color: #94a3b8; font-size: 0.82rem; font-style: italic;">No parent linked</span>
                                        @endif
                                    </td>
                                    <td class="col-sticky-actions" style="text-align: right;" onclick="event.stopPropagation();">
                                        <div style="display: inline-flex; align-items: center; gap: 6px;">
                                            @if($isPastData)
                                                <button type="button" class="btn btn-outline btn-sm" disabled style="opacity: 0.55; cursor: not-allowed; padding: 6px 12px; font-size: 0.78rem; background: #f8fafc; border-color: #cbd5e1; color: #64748b;" title="Account activation is only available for the current active operational year. Historical year records are archived.">
                                                    <i data-lucide="lock" style="width: 12px; height: 12px;"></i> Archived
                                                </button>
                                            @elseif(!$isActivated && $hasParent)
                                                <button type="button" class="btn btn-navy btn-sm btn-trigger-activate"
                                                        data-id="{{ $student->id }}"
                                                        data-name="{{ $student->full_name }}"
                                                        data-parent-name="{{ $parentName }}"
                                                        data-parent-email="{{ $parentEmail }}"
                                                        data-relationship="{{ $relationship }}"
                                                        data-is-resend="0"
                                                        data-student-never-logged-in="{{ $student->studentNeverLoggedIn() ? '1' : '0' }}"
                                                        data-student-has-logged-in="{{ $student->studentHasLoggedIn() ? '1' : '0' }}"
                                                        data-parent-never-logged-in="{{ $student->parentNeverLoggedIn() ? '1' : '0' }}"
                                                        data-parent-has-logged-in="{{ $student->parentHasLoggedIn() ? '1' : '0' }}"
                                                        style="padding: 6px 14px; font-size: 0.78rem;">
                                                    Activate
                                                </button>
                                            @elseif(!$hasParent)
                                                <a href="{{ route('admin.students.show', $student) }}#Family" class="btn btn-outline btn-sm" style="color: #b45309; border-color: #fde68a; padding: 6px 12px; font-size: 0.78rem;">
                                                    Add Parent
                                                </a>
                                            @elseif($student->parentNeverLoggedIn())
                                                <button type="button" class="btn btn-gold btn-sm btn-trigger-activate"
                                                        data-id="{{ $student->id }}"
                                                        data-name="{{ $student->full_name }}"
                                                        data-parent-name="{{ $parentName }}"
                                                        data-parent-email="{{ $parentEmail }}"
                                                        data-relationship="{{ $relationship }}"
                                                        data-is-resend="1"
                                                        data-parent-never-logged-in="1"
                                                        data-parent-has-logged-in="0"
                                                        data-student-never-logged-in="{{ $student->studentNeverLoggedIn() ? '1' : '0' }}"
                                                        data-student-has-logged-in="{{ $student->studentHasLoggedIn() ? '1' : '0' }}"
                                                        style="font-weight: 800; padding: 6px 12px; font-size: 0.78rem; box-shadow: 0 2px 8px rgba(255, 222, 27, 0.35);"
                                                        title="Parent has not logged in yet. Resend temporary login credentials.">
                                                    <i data-lucide="refresh-cw" style="width: 12px; height: 12px;"></i> Resend
                                                </button>
                                            @else
                                                <a href="{{ route('admin.students.id-card', $student) }}" class="btn btn-outline btn-sm" target="_blank" style="padding: 6px 12px; font-size: 0.78rem;" title="Print Official ID Card">
                                                    ID Card
                                                </a>
                                            @endif

                                            <button type="button" class="btn btn-outline btn-sm btn-trigger-menu" 
                                                    data-id="{{ $student->id }}" 
                                                    data-name="{{ $student->full_name }}"
                                                    data-number="{{ $student->student_number }}"
                                                    data-parent-email="{{ $parentEmail }}"
                                                    data-parent-name="{{ $parentName }}"
                                                    data-relationship="{{ $relationship }}"
                                                    data-is-activated="{{ $isActivated ? '1' : '0' }}"
                                                    data-is-historical="{{ $isPastData ? '1' : '0' }}"
                                                    data-parent-never-logged-in="{{ $student->parentNeverLoggedIn() ? '1' : '0' }}"
                                                    data-parent-has-logged-in="{{ $student->parentHasLoggedIn() ? '1' : '0' }}"
                                                    data-student-never-logged-in="{{ $student->studentNeverLoggedIn() ? '1' : '0' }}"
                                                    data-student-has-logged-in="{{ $student->studentHasLoggedIn() ? '1' : '0' }}"
                                                    data-profile-url="{{ route('admin.students.show', $student) }}"
                                                    data-edit-url="{{ route('admin.students.edit', $student) }}"
                                                    data-idcard-url="{{ route('admin.students.id-card', $student) }}"
                                                    data-destroy-url="{{ route('admin.students.destroy', $student) }}"
                                                    style="padding: 6px 9px;"
                                                    aria-label="More actions for {{ $student->full_name }}">
                                                <i data-lucide="more-horizontal" style="width: 15px; height: 15px;"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Mobile Cards View (< 768px) --}}
            <div class="mobile-cards-view" style="padding: 12px;">
                @foreach($students as $student)
                    @php
                        $primaryParent = $student->parents->first();
                        $parentName = $primaryParent ? $primaryParent->full_name : $student->sis_guardian_name;
                        $parentEmail = $primaryParent ? $primaryParent->email : $student->sis_guardian_email;
                        $hasParentName = !empty($parentName) && !in_array(strtolower(trim($parentName)), ['parent / guardian', 'none', 'n/a', '-', '']);
                        $hasParentEmail = !empty($parentEmail) && filter_var($parentEmail, FILTER_VALIDATE_EMAIL);
                        $hasParent = !empty($primaryParent) || $hasParentName;
                        $relationship = $primaryParent ? ($primaryParent->pivot->relationship ?? 'Guardian') : ($student->guardian_relationship ?: 'Guardian');
                        $isActivated = $student->isActivated();
                    @endphp
                    <div class="portal-card-record interactive-row" data-href="{{ route('admin.students.show', $student) }}" data-id="{{ $student->id }}">
                        <div class="portal-card-record-header">
                            <div style="display: flex; align-items: center; gap: 10px; min-width: 0;">
                                <div onclick="event.stopPropagation();" style="display: flex; align-items: center;">
                                    <input type="checkbox" class="stu-select-cb" 
                                           value="{{ $student->id }}" 
                                           data-name="{{ $student->full_name }}" 
                                           data-email="{{ $parentEmail }}" 
                                           data-id-card-url="{{ route('admin.students.id-card', $student) }}"
                                           aria-label="Select {{ $student->full_name }}">
                                </div>
                                @if($student->avatar_url)
                                    <img src="{{ $student->avatar_url }}" alt="" style="width: 38px; height: 38px; border-radius: 50%; object-fit: cover; border: 2px solid #ffde1b; flex-shrink: 0;">
                                @else
                                    <div style="width: 38px; height: 38px; border-radius: 50%; background: linear-gradient(135deg, #07095a, #143a91); color: #ffffff; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 0.85rem; border: 2px solid #ffde1b; flex-shrink: 0;">
                                        {{ $student->initials }}
                                    </div>
                                @endif
                                <div style="min-width: 0;">
                                    <div class="portal-card-record-title">{{ $student->full_name }}</div>
                                    <div class="portal-card-record-sub">{{ $student->gender ? ucfirst($student->gender) : 'No gender set' }}</div>
                                </div>
                            </div>
                            <div>
                                @if($isActivated)
                                    <span class="admin-badge badge-success" style="font-size: 0.7rem;"><i data-lucide="check" style="width: 10px; height: 10px;"></i> Active</span>
                                @elseif(!$hasParent)
                                    <span class="admin-badge badge-danger" style="font-size: 0.7rem;"><i data-lucide="alert-triangle" style="width: 10px; height: 10px;"></i> No Parent</span>
                                @elseif(!$hasParentEmail)
                                    <span class="admin-badge badge-danger" style="font-size: 0.7rem;"><i data-lucide="mail-warning" style="width: 10px; height: 10px;"></i> Need Email</span>
                                @else
                                    <span class="admin-badge badge-warning" style="font-size: 0.7rem;"><i data-lucide="clock" style="width: 10px; height: 10px;"></i> Pending</span>
                                @endif
                            </div>
                        </div>

                        <div class="portal-card-record-grid">
                            <div class="portal-card-record-item">
                                <span class="portal-card-record-label">Student ID</span>
                                <span class="portal-card-record-value" style="font-family: monospace;">{{ $student->student_number }}</span>
                            </div>
                            <div class="portal-card-record-item">
                                <span class="portal-card-record-label">LRN</span>
                                <span class="portal-card-record-value" style="font-family: monospace;">{{ $student->lrn ?? 'N/A' }}</span>
                            </div>
                            <div class="portal-card-record-item">
                                <span class="portal-card-record-label">Grade &amp; Section</span>
                                <span class="portal-card-record-value">
                                    @php
                                        $mobileEnrollment = $student->preferredEnrollment(
                                            ($selectedSchoolYear && $selectedSchoolYear !== 'all') ? (int) $selectedSchoolYear : null
                                        );
                                        $mobileGrade = $mobileEnrollment?->grade_level ?: $student->grade_level;
                                        $mobileSection = $mobileEnrollment?->section ?: ($student->section ?: 'Regular');
                                    @endphp
                                    <span class="admin-badge badge-navy" style="font-size: 0.72rem;">{{ $mobileGrade }} &bull; {{ $mobileSection }}</span>
                                    @if($selectedSchoolYear === 'all' && $mobileEnrollment?->schoolYear)
                                        <div style="font-size: 0.68rem; color: #64748b; margin-top: 2px;">
                                            AY {{ $mobileEnrollment->schoolYear->name }}
                                        </div>
                                    @endif
                                </span>
                            </div>
                            <div class="portal-card-record-item">
                                <span class="portal-card-record-label">Payment Plan</span>
                                <span class="portal-card-record-value">
                                    @if($student->isFullPayment())
                                        <span class="admin-badge badge-success" style="font-size: 0.72rem;"><i data-lucide="zap" style="width: 10px; height: 10px;"></i> Full</span>
                                    @else
                                        <span class="admin-badge badge-navy" style="font-size: 0.72rem;"><i data-lucide="calendar" style="width: 10px; height: 10px;"></i> Installment</span>
                                    @endif
                                </span>
                            </div>
                            <div class="portal-card-record-item" onclick="event.stopPropagation();">
                                <span class="portal-card-record-label">Status</span>
                                <span class="portal-card-record-value">
                                    @php
                                        $mobileStatus = strtolower($mobileEnrollment?->enrollment_status ?: ($student->enrollment_status ?? 'enrolled'));
                                    @endphp
                                    <select class="status-select-pill status-pill-{{ $mobileStatus }}" 
                                            data-student-id="{{ $student->id }}" 
                                            data-original="{{ $mobileStatus }}"
                                            onchange="handleStudentStatusChange(this, {{ $student->id }})"
                                            title="Change enrollment status for {{ $student->full_name }}">
                                        <option value="enrolled" {{ $mobileStatus === 'enrolled' ? 'selected' : '' }}>Enrolled</option>
                                        <option value="dropped" {{ $mobileStatus === 'dropped' ? 'selected' : '' }}>Dropped</option>
                                        <option value="transferred" {{ $mobileStatus === 'transferred' ? 'selected' : '' }}>Transferred</option>
                                        @if(!in_array($mobileStatus, ['enrolled', 'dropped', 'transferred']))
                                            <option value="{{ $mobileStatus }}" selected>{{ ucfirst($mobileStatus) }}</option>
                                        @endif
                                    </select>
                                </span>
                            </div>
                            <div class="portal-card-record-item full-width">
                                <span class="portal-card-record-label">Parent / Guardian</span>
                                <span class="portal-card-record-value">
                                    @if($hasParent)
                                        <strong>{{ $parentName }}</strong> <span style="color: #64748b; font-size: 0.76rem;">({{ $relationship }})</span>
                                        @if($hasParentEmail)
                                            <div style="font-size: 0.76rem; color: #64748b; font-family: monospace;">{{ $parentEmail }}</div>
                                        @endif
                                    @else
                                        <span style="color: #94a3b8; font-style: italic;">No parent linked</span>
                                    @endif
                                </span>
                            </div>
                        </div>

                        <div class="portal-card-record-actions" onclick="event.stopPropagation();">
                            @if($isPastData)
                                <button type="button" class="btn btn-outline btn-sm" disabled style="opacity: 0.55; cursor: not-allowed; flex: 1; min-height: 40px; background: #f8fafc; border-color: #cbd5e1; color: #64748b;" title="Account activation is only available for the current active operational year. Historical year records are archived.">
                                    <i data-lucide="lock" style="width: 13px; height: 13px;"></i> Archived
                                </button>
                            @elseif(!$isActivated && $hasParent)
                                <button type="button" class="btn btn-navy btn-sm btn-trigger-activate"
                                        data-id="{{ $student->id }}"
                                        data-name="{{ $student->full_name }}"
                                        data-parent-name="{{ $parentName }}"
                                        data-parent-email="{{ $parentEmail }}"
                                        data-relationship="{{ $relationship }}"
                                        data-is-resend="0"
                                        data-student-never-logged-in="{{ $student->studentNeverLoggedIn() ? '1' : '0' }}"
                                        data-student-has-logged-in="{{ $student->studentHasLoggedIn() ? '1' : '0' }}"
                                        data-parent-never-logged-in="{{ $student->parentNeverLoggedIn() ? '1' : '0' }}"
                                        data-parent-has-logged-in="{{ $student->parentHasLoggedIn() ? '1' : '0' }}"
                                        style="flex: 1; min-height: 40px;">
                                    Activate
                                </button>
                            @elseif(!$hasParent)
                                <a href="{{ route('admin.students.show', $student) }}#Family" class="btn btn-outline btn-sm" style="color: #b45309; border-color: #fde68a; flex: 1; min-height: 40px;">
                                    Add Parent
                                </a>
                            @elseif($student->parentNeverLoggedIn())
                                <button type="button" class="btn btn-gold btn-sm btn-trigger-activate"
                                        data-id="{{ $student->id }}"
                                        data-name="{{ $student->full_name }}"
                                        data-parent-name="{{ $parentName }}"
                                        data-parent-email="{{ $parentEmail }}"
                                        data-relationship="{{ $relationship }}"
                                        data-is-resend="1"
                                        data-parent-never-logged-in="1"
                                        data-parent-has-logged-in="0"
                                        data-student-never-logged-in="{{ $student->studentNeverLoggedIn() ? '1' : '0' }}"
                                        data-student-has-logged-in="{{ $student->studentHasLoggedIn() ? '1' : '0' }}"
                                        style="flex: 1; min-height: 40px; font-weight: 800; box-shadow: 0 2px 8px rgba(255, 222, 27, 0.35);"
                                        title="Parent has not logged in yet. Resend temporary login credentials.">
                                    <i data-lucide="refresh-cw" style="width: 14px; height: 14px;"></i> Resend
                                </button>
                            @else
                                <a href="{{ route('admin.students.id-card', $student) }}" class="btn btn-outline btn-sm" target="_blank" style="flex: 1; min-height: 40px;">
                                    ID Card
                                </a>
                            @endif

                            <button type="button" class="btn btn-outline btn-sm btn-trigger-menu" 
                                    data-id="{{ $student->id }}" 
                                    data-name="{{ $student->full_name }}"
                                    data-number="{{ $student->student_number }}"
                                    data-parent-email="{{ $parentEmail }}"
                                    data-parent-name="{{ $parentName }}"
                                    data-relationship="{{ $relationship }}"
                                    data-is-activated="{{ $isActivated ? '1' : '0' }}"
                                    data-is-historical="{{ $isPastData ? '1' : '0' }}"
                                    data-parent-never-logged-in="{{ $student->parentNeverLoggedIn() ? '1' : '0' }}"
                                    data-parent-has-logged-in="{{ $student->parentHasLoggedIn() ? '1' : '0' }}"
                                    data-student-never-logged-in="{{ $student->studentNeverLoggedIn() ? '1' : '0' }}"
                                    data-student-has-logged-in="{{ $student->studentHasLoggedIn() ? '1' : '0' }}"
                                    data-profile-url="{{ route('admin.students.show', $student) }}"
                                    data-edit-url="{{ route('admin.students.edit', $student) }}"
                                    data-idcard-url="{{ route('admin.students.id-card', $student) }}"
                                    data-destroy-url="{{ route('admin.students.destroy', $student) }}"
                                    style="min-height: 40px; padding: 0 14px;"
                                    aria-label="More actions for {{ $student->full_name }}">
                                <i data-lucide="more-horizontal" style="width: 16px; height: 16px;"></i>
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- System Pagination Bar --}}
            <div style="padding: 16px 20px; border-top: 1px solid #f1f5f9; background: #fafbfc;">
                {{ $students->links('vendor.pagination.cca') }}
            </div>
        @else
            <div style="text-align: center; padding: 56px 20px; background: #f8fafc; border-radius: 12px; border: 2px dashed #cbd5e1; margin: 24px;">
                <div style="width: 58px; height: 58px; border-radius: 50%; background: rgba(7, 9, 90, 0.06); display: inline-flex; align-items: center; justify-content: center; margin-bottom: 12px;">
                    <i data-lucide="users" style="width: 28px; height: 28px; color: #07095a;"></i>
                </div>
                <h3 style="color: #07095a; font-family: var(--font-heading); font-weight: 800; font-size: 1.15rem; margin: 0 0 6px;">No student records found</h3>
                <p style="color: #64748b; font-size: 0.9rem; margin-bottom: 18px;">Try adjusting your search criteria or resetting filters.</p>
                <a href="{{ route('admin.students.index') }}" class="btn btn-navy btn-sm" style="font-weight: 700;">
                    Reset Filters
                </a>
            </div>
        @endif
    </div>
</div>

{{-- Row Action Popover Menu --}}
<div class="row-popover-menu" id="rowActionMenu">
    <a href="#" id="menuItemProfile"><i data-lucide="user" style="width: 15px; height: 15px;"></i> Open Profile</a>
    <a href="#" id="menuItemEdit"><i data-lucide="edit-3" style="width: 15px; height: 15px;"></i> Edit Details</a>
    <a href="#" id="menuItemIdCard" target="_blank"><i data-lucide="credit-card" style="width: 15px; height: 15px;"></i> Print ID Card</a>
    <button type="button" id="menuItemActivate"><i data-lucide="send" style="width: 15px; height: 15px;"></i> <span id="menuItemActivateText">Activate &amp; Send</span></button>
    <hr>
    <button type="button" class="danger-link" id="menuItemArchive"><i data-lucide="archive" style="width: 15px; height: 15px;"></i> Archive Student&hellip;</button>
</div>

{{-- System Floating Bulk Action Bar --}}
<div class="system-bulk-bar" id="bulkActionBar">
    <span class="bulk-count" id="bulkSelectedCount">0 selected</span>
    <button type="button" class="btn btn-gold btn-sm" id="btnBulkActivate" style="font-weight: 800;">
        <i data-lucide="send" style="width: 14px; height: 14px;"></i> Activate &amp; Send Credentials
    </button>
    <button type="button" class="btn btn-outline btn-sm" id="btnBulkExport" style="background: rgba(255,255,255,0.15); border-color: rgba(255,255,255,0.3); color: #ffffff;">
        <i data-lucide="download" style="width: 14px; height: 14px;"></i> Export Selected
    </button>
    <button type="button" class="btn btn-outline btn-sm" id="btnBulkIdCards" style="background: rgba(255,255,255,0.15); border-color: rgba(255,255,255,0.3); color: #ffffff;">
        <i data-lucide="credit-card" style="width: 14px; height: 14px;"></i> Print ID Cards
    </button>
    <button type="button" class="btn btn-outline btn-sm" id="btnClearSelection" style="background: transparent; border-color: transparent; color: rgba(255,255,255,0.8);">
        Clear Selection
    </button>
</div>

{{-- 3-Step Dual Activation System Modal --}}
<div class="system-modal-scrim" id="modalActivation">
    <div class="system-modal-card">
        <div class="system-modal-header">
            <h3>Activate Portal Access</h3>
            <button type="button" class="btn btn-outline btn-sm" onclick="closeActivationModal()" style="border: none; background: transparent; color: #ffffff; padding: 4px;">
                <i data-lucide="x" style="width: 18px; height: 18px;"></i>
            </button>
        </div>
        <div class="system-modal-body">
            {{-- Stepper Indicators --}}
            <div style="display: flex; gap: 8px; justify-content: center; margin-bottom: 8px;">
                <span class="admin-badge badge-navy" id="stepTab1">1. Verify Parent</span>
                <span class="admin-badge" id="stepTab2" style="background: #f1f5f9; color: #64748b;">2. Preview Email</span>
                <span class="admin-badge" id="stepTab3" style="background: #f1f5f9; color: #64748b;">3. Complete</span>
            </div>

            {{-- Step 1: Verification Form --}}
            <div id="stepContent1" style="display: flex; flex-direction: column; gap: 12px;">
                <p style="font-size: 0.88rem; color: #64748b; margin: 0;">
                    Confirm who receives official student &amp; parent credentials for <strong id="actModalStudentName" style="color: var(--portal-navy);"></strong>.
                </p>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div>
                        <label style="display: block; font-family: var(--font-heading); font-size: 0.74rem; font-weight: 800; text-transform: uppercase; margin-bottom: 4px; color: #334155;">Parent Full Name</label>
                        <input type="text" id="actParentName" class="admin-search-input" style="padding-left: 14px !important; height: 38px;">
                    </div>
                    <div>
                        <label style="display: block; font-family: var(--font-heading); font-size: 0.74rem; font-weight: 800; text-transform: uppercase; margin-bottom: 4px; color: #334155;">Relationship</label>
                        <select id="actRelationship" class="admin-select-pill" style="height: 38px; width: 100%;">
                            <option value="Mother">Mother</option>
                            <option value="Father">Father</option>
                            <option value="Guardian">Guardian</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label style="display: block; font-family: var(--font-heading); font-size: 0.74rem; font-weight: 800; text-transform: uppercase; margin-bottom: 4px; color: #334155;">Parent Email Address</label>
                    <input type="email" id="actParentEmail" class="admin-search-input" style="padding-left: 14px !important; height: 38px; font-family: monospace;">
                </div>

                {{-- Targeting Options --}}
                <div id="actTargetingContainer" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px 12px; margin-top: 4px;">
                    <label style="display: block; font-family: var(--font-heading); font-size: 0.74rem; font-weight: 800; text-transform: uppercase; margin-bottom: 6px; color: #334155;">Credential Target</label>
                    <div style="display: flex; gap: 14px; font-size: 0.82rem; flex-wrap: wrap;">
                        <label style="display: flex; align-items: center; gap: 6px; cursor: pointer; margin: 0;">
                            <input type="radio" name="modal_credential_target" value="both" checked> Both Parent &amp; Student
                        </label>
                        <label style="display: flex; align-items: center; gap: 6px; cursor: pointer; margin: 0;">
                            <input type="radio" name="modal_credential_target" value="parent_only"> Parent Only
                        </label>
                        <label style="display: flex; align-items: center; gap: 6px; cursor: pointer; margin: 0;">
                            <input type="radio" name="modal_credential_target" value="student_only"> Student Only
                        </label>
                    </div>
                    <div id="actStudentStatusNotice" style="font-size: 0.76rem; color: #15803d; margin-top: 6px; display: none;">
                        <i data-lucide="check-circle" style="width: 12px; height: 12px; display: inline-block; vertical-align: middle;"></i> Student account is already active. Their password will remain untouched and active.
                    </div>
                </div>
            </div>

            {{-- Step 2: Email Template Preview --}}
            <div id="stepContent2" style="display: none; flex-direction: column; gap: 10px;">
                <p style="font-size: 0.84rem; color: #64748b; margin: 0;">
                    Previewing credentials dispatch notification:
                </p>
                <div style="border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden; background: #ffffff;">
                    <div style="background: #f8fafc; padding: 10px 14px; border-bottom: 1px solid #e2e8f0; font-size: 0.8rem; color: #334155;">
                        <div><strong>To:</strong> <span id="prevParentEmail"></span></div>
                        <div style="margin-top: 2px;"><strong>Subject:</strong> Official Christ Centered Academy Portal Credentials</div>
                    </div>
                    <div style="padding: 16px; font-size: 0.86rem; color: #1e293b; line-height: 1.5;">
                        <p style="margin: 0 0 8px;">Dear <span id="prevParentName">Parent</span>,</p>
                        <p style="margin: 0 0 10px;">Your parent portal credentials and the institutional student credentials for <strong id="prevStudentName">Learner</strong> have been generated.</p>
                        <div id="actPrevDetailsBox" style="background: #eff6ff; border-left: 3px solid #07095a; padding: 8px 12px; border-radius: 6px; font-size: 0.82rem;">
                            <div><strong>Student Username:</strong> student ID number</div>
                            <div><strong>Parent Account:</strong> this email address</div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Step 3: Result --}}
            <div id="stepContent3" style="display: none; flex-direction: column; gap: 12px; text-align: center; padding: 16px;">
                <div id="actResultSpinner">
                    <i data-lucide="loader-2" class="animate-spin" style="width: 32px; height: 32px; color: var(--portal-navy); margin: 0 auto 8px auto; display: block;"></i>
                    <p style="font-size: 0.88rem; font-weight: 700; color: var(--portal-navy);">Transmitting credentials via queue&hellip;</p>
                </div>
                <div id="actResultSuccess" style="display: none;">
                    <span class="admin-badge badge-success" style="font-size: 0.88rem; padding: 6px 16px; margin-bottom: 10px;">
                        <i data-lucide="check-circle" style="width: 15px; height: 15px;"></i> <span id="actSuccessTitle">Credentials Dispatched Successfully</span>
                    </span>
                    <p id="actSuccessDesc" style="font-size: 0.86rem; color: #64748b; margin: 6px 0 0 0;">An email containing secure login instructions was sent to the parent mailbox.</p>
                </div>
            </div>
        </div>

        <div class="system-modal-footer">
            <button type="button" class="btn btn-outline btn-sm" id="btnActBack" style="display: none;" onclick="activationPrevStep()">Back</button>
            <button type="button" class="btn btn-outline btn-sm" id="btnActCancel" onclick="closeActivationModal()">Cancel</button>
            <button type="button" class="btn btn-navy btn-sm" id="btnActNext" onclick="activationNextStep()">Continue</button>
        </div>
    </div>
</div>

{{-- Archive Confirmation System Modal --}}
<div class="system-modal-scrim" id="modalArchive">
    <div class="system-modal-card">
        <div class="system-modal-header">
            <h3>Archive Student Record</h3>
            <button type="button" class="btn btn-outline btn-sm" onclick="closeArchiveModal()" style="border: none; background: transparent; color: #ffffff; padding: 4px;">
                <i data-lucide="x" style="width: 18px; height: 18px;"></i>
            </button>
        </div>
        <div class="system-modal-body">
            <p style="margin: 0; font-size: 0.92rem;">
                Are you sure you want to archive <strong id="archiveStudentName" style="color: var(--portal-navy);"></strong>?
            </p>
            <div style="background: #fefce8; border: 1px solid #fef08a; padding: 12px 14px; border-radius: 10px; font-size: 0.85rem; color: #854d0e; display: flex; gap: 10px; align-items: flex-start;">
                <i data-lucide="info" style="width: 16px; height: 16px; flex-shrink: 0; margin-top: 2px;"></i>
                <span>This learner will be hidden from active lists, while preserving all grades, billing ledgers, and attendance history. You can restore them anytime.</span>
            </div>
            <button type="button" onclick="switchToHardDeleteModal()" style="background: none; border: none; color: #dc2626; font-size: 0.8rem; text-decoration: underline; cursor: pointer; text-align: left; padding: 0;">
                Delete permanently instead&hellip;
            </button>
        </div>
        <div class="system-modal-footer">
            <button type="button" class="btn btn-outline btn-sm" onclick="closeArchiveModal()">Cancel</button>
            <button type="button" class="btn btn-navy btn-sm" id="btnConfirmArchive">Archive Student</button>
        </div>
    </div>
</div>

{{-- Type "DELETE" Permanent Removal Modal --}}
<div class="system-modal-scrim" id="modalHardDelete">
    <div class="system-modal-card">
        <div class="system-modal-header" style="background: linear-gradient(135deg, #991b1b, #cf0707); border-bottom-color: #fecaca;">
            <h3 style="color: #ffffff;">Permanent Deletion Guard</h3>
            <button type="button" class="btn btn-outline btn-sm" onclick="closeHardDeleteModal()" style="border: none; background: transparent; color: #ffffff; padding: 4px;">
                <i data-lucide="x" style="width: 18px; height: 18px;"></i>
            </button>
        </div>
        <div class="system-modal-body">
            <div style="background: #fef2f2; border: 1px solid #fecaca; padding: 12px 14px; border-radius: 10px; font-size: 0.84rem; color: #b91c1c;">
                <strong>Warning:</strong> Deleting permanently will erase the student's enrollments, official receipts, quarterly grade sheets, and attendance logs.
            </div>
            <p style="margin: 0; font-size: 0.86rem; color: #334155;">
                To confirm permanent deletion for <strong id="deleteTargetName"></strong>, type <strong style="color: #b91c1c;">DELETE</strong> below:
            </p>
            <input type="text" id="inputDeleteConfirm" placeholder='Type "DELETE"' class="admin-search-input" style="padding-left: 14px !important; font-family: monospace;">
        </div>
        <div class="system-modal-footer">
            <button type="button" class="btn btn-outline btn-sm" onclick="closeHardDeleteModal()">Cancel</button>
            <button type="button" class="btn btn-sm" id="btnExecuteHardDelete" style="background: #dc2626; color: #ffffff; border: none; font-weight: 700;" disabled>Delete Permanently</button>
        </div>
    </div>
</div>

{{-- System Undo Toast Notification --}}
<div class="system-toast-banner" id="ccaUndoToast">
    <span id="toastMessage">Student was archived.</span>
    <button type="button" id="btnToastUndo">Undo</button>
</div>

<script>
    let activeMenuTarget = null;
    let activationStep = 1;
    let currentStudentId = null;
    let lastArchivedStudentId = null;

    document.addEventListener('DOMContentLoaded', () => {
        // Row clicking -> open profile
        document.querySelectorAll('tr.interactive-row').forEach(row => {
            row.addEventListener('click', (e) => {
                if (e.target.closest('input, button, a, select')) return;
                const url = row.dataset.href;
                if (url) window.location.href = url;
            });
        });

        // Split menu dropdown with fixed positioning calculation
        const splitToggle = document.getElementById('btnToggleSplitMenu');
        const splitDropdown = document.getElementById('splitMenuDropdown');
        if (splitToggle && splitDropdown) {
            splitToggle.addEventListener('click', (e) => {
                e.stopPropagation();
                const isOpen = splitDropdown.classList.toggle('open');
                splitToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
                if (isOpen) {
                    const rect = splitToggle.getBoundingClientRect();
                    splitDropdown.style.top = `${rect.bottom + 8}px`;
                    splitDropdown.style.left = `${Math.max(10, rect.right - 280)}px`;
                }
            });
        }

        // Row overflow menu
        const rowMenu = document.getElementById('rowActionMenu');
        if (rowMenu) {
            rowMenu.addEventListener('click', (e) => {
                e.stopPropagation();
            });
        }

        document.querySelectorAll('.btn-trigger-menu').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                activeMenuTarget = btn.dataset;
                const rect = btn.getBoundingClientRect();
                
                let left = rect.right - 220;
                let top = rect.bottom + 4;
                if (top + 220 > window.innerHeight) {
                    top = rect.top - 220;
                }
                rowMenu.style.top = `${top}px`;
                rowMenu.style.left = `${Math.max(10, left)}px`;
                
                document.getElementById('menuItemProfile').href = btn.dataset.profileUrl || '#';
                document.getElementById('menuItemEdit').href = btn.dataset.editUrl || '#';
                document.getElementById('menuItemIdCard').href = btn.dataset.idcardUrl || '#';
                
                const btnActivate = document.getElementById('menuItemActivate');
                const isActivated = (btn.dataset.isActivated === '1');
                const isArchived = (btn.dataset.isHistorical === '1');
                
                if (btnActivate) {
                    if (isArchived) {
                        btnActivate.disabled = true;
                        btnActivate.style.opacity = '0.45';
                        btnActivate.style.cursor = 'not-allowed';
                        btnActivate.setAttribute('aria-disabled', 'true');
                        btnActivate.title = 'Activation disabled for historical academic year records';
                        document.getElementById('menuItemActivateText').textContent = 'Archived Historical Data';
                    } else if (isActivated) {
                        btnActivate.disabled = false;
                        btnActivate.style.opacity = '1';
                        btnActivate.style.cursor = 'pointer';
                        btnActivate.removeAttribute('aria-disabled');
                        if (btn.dataset.parentNeverLoggedIn === '1') {
                            btnActivate.title = 'Parent has not logged in yet. Resend temporary login credentials.';
                            document.getElementById('menuItemActivateText').textContent = 'Resend Credentials';
                        } else {
                            btnActivate.title = 'Parent account is already active. Send username and password reset recovery link.';
                            document.getElementById('menuItemActivateText').textContent = 'Send Reset Link';
                        }
                    } else {
                        btnActivate.disabled = false;
                        btnActivate.style.opacity = '1';
                        btnActivate.style.cursor = 'pointer';
                        btnActivate.removeAttribute('aria-disabled');
                        btnActivate.title = 'Send portal access credentials';
                        document.getElementById('menuItemActivateText').textContent = 'Activate & Send';
                    }
                }

                rowMenu.classList.add('open');
            });
        });

        // Direct navigation handlers for rowMenu items
        document.getElementById('menuItemProfile')?.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            if (rowMenu) rowMenu.classList.remove('open');
            if (activeMenuTarget?.profileUrl) {
                window.location.href = activeMenuTarget.profileUrl;
            }
        });

        document.getElementById('menuItemEdit')?.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            if (rowMenu) rowMenu.classList.remove('open');
            if (activeMenuTarget?.editUrl) {
                window.location.href = activeMenuTarget.editUrl;
            }
        });

        document.getElementById('menuItemIdCard')?.addEventListener('click', (e) => {
            e.stopPropagation();
            if (rowMenu) rowMenu.classList.remove('open');
        });

        document.addEventListener('click', () => {
            if (splitDropdown) {
                splitDropdown.classList.remove('open');
                if (splitToggle) splitToggle.setAttribute('aria-expanded', 'false');
            }
            if (rowMenu) rowMenu.classList.remove('open');
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                if (splitDropdown) {
                    splitDropdown.classList.remove('open');
                    if (splitToggle) splitToggle.setAttribute('aria-expanded', 'false');
                }
                if (rowMenu) rowMenu.classList.remove('open');
            }
        });

        // Checkbox multi-select
        const chkSelectAll = document.getElementById('chkSelectAll');
        const rowCheckboxes = document.querySelectorAll('.stu-select-cb');
        const bulkBar = document.getElementById('bulkActionBar');
        const bulkCount = document.getElementById('bulkSelectedCount');

        function updateBulkBar() {
            const checked = document.querySelectorAll('.stu-select-cb:checked');
            const uniqueIds = new Set();
            checked.forEach(cb => uniqueIds.add(cb.value));
            const count = uniqueIds.size;
            if (count > 0) {
                bulkCount.textContent = `${count} selected`;
                bulkBar.classList.add('visible');
            } else {
                bulkBar.classList.remove('visible');
            }
        }

        if (chkSelectAll) {
            chkSelectAll.addEventListener('change', () => {
                rowCheckboxes.forEach(cb => cb.checked = chkSelectAll.checked);
                updateBulkBar();
            });
        }

        rowCheckboxes.forEach(cb => {
            cb.addEventListener('change', () => {
                const val = cb.value;
                const isChecked = cb.checked;
                document.querySelectorAll(`.stu-select-cb[value="${val}"]`).forEach(other => other.checked = isChecked);
                if (!isChecked && chkSelectAll) chkSelectAll.checked = false;
                updateBulkBar();
            });
        });

        document.getElementById('btnClearSelection')?.addEventListener('click', () => {
            if (chkSelectAll) chkSelectAll.checked = false;
            rowCheckboxes.forEach(cb => cb.checked = false);
            updateBulkBar();
        });

        document.getElementById('btnBulkIdCards')?.addEventListener('click', () => {
            const checked = document.querySelectorAll('.stu-select-cb:checked');
            if (checked.length === 0) return;
            window.open(checked[0].dataset.idCardUrl, '_blank');
        });

        document.getElementById('btnBulkExport')?.addEventListener('click', () => {
            window.location.href = "{{ route('admin.reports.students.export') }}";
        });

        document.querySelectorAll('.btn-trigger-activate').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                openActivationModal(btn.dataset);
            });
        });

        document.getElementById('menuItemActivate')?.addEventListener('click', (e) => {
            e.stopPropagation();
            const btnActivate = document.getElementById('menuItemActivate');
            if (btnActivate && btnActivate.disabled) return;
            if (rowMenu) rowMenu.classList.remove('open');
            if (activeMenuTarget) openActivationModal(activeMenuTarget);
        });

        document.getElementById('menuItemArchive')?.addEventListener('click', (e) => {
            e.stopPropagation();
            if (rowMenu) rowMenu.classList.remove('open');
            if (activeMenuTarget) openArchiveModal(activeMenuTarget);
        });

        const inputDelete = document.getElementById('inputDeleteConfirm');
        const btnExecDelete = document.getElementById('btnExecuteHardDelete');
        if (inputDelete && btnExecDelete) {
            inputDelete.addEventListener('input', () => {
                btnExecDelete.disabled = (inputDelete.value.trim() !== 'DELETE');
            });
            btnExecDelete.addEventListener('click', () => {
                executeHardDelete();
            });
        }

        document.getElementById('btnConfirmArchive')?.addEventListener('click', () => {
            executeArchive();
        });

        document.getElementById('btnToastUndo')?.addEventListener('click', () => {
            executeUndoArchive();
        });
    });

    function clearParam(paramName) {
        const url = new URL(window.location.href);
        url.searchParams.delete(paramName);
        window.location.href = url.toString();
    }

    let currentIsResend = false;
    let currentParentNeverLoggedIn = true;
    let currentStudentHasLoggedIn = false;

    function openActivationModal(data) {
        currentStudentId = data.id;
        currentIsResend = (data.isActivated === '1' || data.isResend === '1');
        currentParentNeverLoggedIn = (data.parentNeverLoggedIn === '1');
        currentStudentHasLoggedIn = (data.studentHasLoggedIn === '1');
        activationStep = 1;
        document.getElementById('actModalStudentName').textContent = data.name;
        document.getElementById('actParentName').value = data.parentName || '';
        document.getElementById('actParentEmail').value = data.parentEmail || '';
        document.getElementById('actRelationship').value = data.relationship || 'Guardian';

        const radioBoth = document.querySelector('input[name="modal_credential_target"][value="both"]');
        if (radioBoth) radioBoth.checked = true;

        const notice = document.getElementById('actStudentStatusNotice');
        if (notice) {
            notice.style.display = currentStudentHasLoggedIn ? 'block' : 'none';
        }

        updateActivationStepUI();
        document.getElementById('modalActivation').classList.add('open');
        if (window.lucide) lucide.createIcons();
    }

    function closeActivationModal() {
        document.getElementById('modalActivation').classList.remove('open');
    }

    function updateActivationStepUI() {
        document.getElementById('stepTab1').className = (activationStep === 1 ? 'admin-badge badge-navy' : (activationStep > 1 ? 'admin-badge badge-success' : 'admin-badge'));
        document.getElementById('stepTab2').className = (activationStep === 2 ? 'admin-badge badge-navy' : (activationStep > 2 ? 'admin-badge badge-success' : 'admin-badge'));
        document.getElementById('stepTab3').className = (activationStep === 3 ? 'admin-badge badge-navy' : 'admin-badge');

        document.getElementById('stepContent1').style.display = (activationStep === 1 ? 'flex' : 'none');
        document.getElementById('stepContent2').style.display = (activationStep === 2 ? 'flex' : 'none');
        document.getElementById('stepContent3').style.display = (activationStep === 3 ? 'flex' : 'none');

        document.getElementById('btnActBack').style.display = (activationStep === 2 ? 'inline-flex' : 'none');
        
        const selectedTarget = document.querySelector('input[name="modal_credential_target"]:checked')?.value || 'both';

        if (activationStep === 1) {
            document.getElementById('btnActNext').textContent = 'Continue';
            document.getElementById('btnActNext').style.display = 'inline-flex';
        } else if (activationStep === 2) {
            if (currentIsResend && !currentParentNeverLoggedIn && selectedTarget !== 'student_only') {
                document.getElementById('btnActNext').textContent = 'Send Reset Link';
            } else if (currentIsResend) {
                document.getElementById('btnActNext').textContent = 'Resend Credentials';
            } else {
                document.getElementById('btnActNext').textContent = 'Send Credentials';
            }
            document.getElementById('btnActNext').style.display = 'inline-flex';
        } else {
            document.getElementById('btnActNext').textContent = 'Done';
            document.getElementById('btnActCancel').style.display = 'none';
        }
    }

    function activationNextStep() {
        const selectedTarget = document.querySelector('input[name="modal_credential_target"]:checked')?.value || 'both';

        if (activationStep === 1) {
            const email = document.getElementById('actParentEmail').value.trim();
            if (!email || !email.includes('@')) {
                alert('Please enter a valid parent email address.');
                return;
            }
            document.getElementById('prevParentEmail').textContent = email;
            document.getElementById('prevParentName').textContent = document.getElementById('actParentName').value.trim() || 'Parent';
            document.getElementById('prevStudentName').textContent = document.getElementById('actModalStudentName').textContent;

            const previewBox = document.getElementById('actPrevDetailsBox');
            if (previewBox) {
                if (selectedTarget === 'parent_only') {
                    previewBox.innerHTML = '<div><strong>Parent Account:</strong> ' + email + '</div><div style="color: #64748b; font-size: 0.78rem; margin-top: 4px;">Student credentials unchanged.</div>';
                } else if (selectedTarget === 'student_only') {
                    previewBox.innerHTML = '<div><strong>Student Username:</strong> student ID number</div><div style="color: #64748b; font-size: 0.78rem; margin-top: 4px;">Parent credentials unchanged.</div>';
                } else if (currentStudentHasLoggedIn) {
                    previewBox.innerHTML = '<div><strong>Parent Account:</strong> ' + email + '</div><div><strong>Student Username:</strong> student ID number <span style="color: #15803d; font-weight: 600;">(Existing password preserved)</span></div>';
                } else {
                    previewBox.innerHTML = '<div><strong>Student Username:</strong> student ID number</div><div><strong>Parent Account:</strong> ' + email + '</div>';
                }
            }

            activationStep = 2;
            updateActivationStepUI();
        } else if (activationStep === 2) {
            activationStep = 3;
            updateActivationStepUI();
            
            const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            fetch("{{ route('admin.registration.activate-dual') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    student_id: currentStudentId,
                    parent_selection: 'from_sis',
                    custom_parent_name: document.getElementById('actParentName').value.trim(),
                    custom_parent_email: document.getElementById('actParentEmail').value.trim(),
                    relationship: document.getElementById('actRelationship').value,
                    is_resend: currentIsResend ? 1 : 0,
                    credential_target: selectedTarget
                })
            })
            .then(res => res.json())
            .then(data => {
                document.getElementById('actResultSpinner').style.display = 'none';
                if (data.success) {
                    document.getElementById('actResultSuccess').style.display = 'block';
                    if (currentIsResend && !currentParentNeverLoggedIn && selectedTarget !== 'student_only') {
                        document.getElementById('actSuccessTitle').textContent = 'Password Reset Link Dispatched';
                        document.getElementById('actSuccessDesc').textContent = 'An account reminder and secure 60-minute password reset link were sent to the parent mailbox.';
                    } else {
                        document.getElementById('actSuccessTitle').textContent = 'Credentials Dispatched Successfully';
                        document.getElementById('actSuccessDesc').textContent = 'An email containing secure login instructions was sent to the parent mailbox.';
                    }
                } else {
                    alert(data.error || 'Activation could not be completed.');
                    closeActivationModal();
                }
            })
            .catch(() => {
                document.getElementById('actResultSpinner').style.display = 'none';
                alert('An error occurred during account activation.');
                closeActivationModal();
            });
        } else {
            closeActivationModal();
            window.location.reload();
        }
    }

    function activationPrevStep() {
        if (activationStep > 1) {
            activationStep--;
            updateActivationStepUI();
        }
    }

    function openArchiveModal(data) {
        currentStudentId = data.id;
        document.getElementById('archiveStudentName').textContent = data.name;
        document.getElementById('modalArchive').classList.add('open');
    }

    function closeArchiveModal() {
        document.getElementById('modalArchive').classList.remove('open');
    }

    function executeArchive() {
        if (!currentStudentId) return;
        const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        
        fetch(`/admin/students/${currentStudentId}`, {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token,
                'Accept': 'application/json'
            },
            body: JSON.stringify({ action: 'archive' })
        })
        .then(res => res.json())
        .then(data => {
            closeArchiveModal();
            lastArchivedStudentId = currentStudentId;
            showToast("Student was archived. Records are preserved.", true);
            const row = document.querySelector(`tr.interactive-row[data-id="${currentStudentId}"]`);
            if (row) row.style.display = 'none';
        })
        .catch(() => {
            closeArchiveModal();
            window.location.reload();
        });
    }

    function executeUndoArchive() {
        if (!lastArchivedStudentId) return;
        const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        
        fetch(`/admin/students/${lastArchivedStudentId}`, {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token,
                'Accept': 'application/json'
            },
            body: JSON.stringify({ action: 'unarchive' })
        })
        .then(res => res.json())
        .then(() => {
            hideToast();
            window.location.reload();
        });
    }

    function switchToHardDeleteModal() {
        closeArchiveModal();
        if (activeMenuTarget) {
            document.getElementById('deleteTargetName').textContent = activeMenuTarget.name;
            document.getElementById('inputDeleteConfirm').value = '';
            document.getElementById('btnExecuteHardDelete').disabled = true;
            document.getElementById('modalHardDelete').classList.add('open');
        }
    }

    function closeHardDeleteModal() {
        document.getElementById('modalHardDelete').classList.remove('open');
    }

    function executeHardDelete() {
        if (!currentStudentId) return;
        const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        fetch(`/admin/students/${currentStudentId}`, {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token,
                'Accept': 'application/json'
            },
            body: JSON.stringify({ confirm_delete: 'DELETE' })
        })
        .then(res => res.json())
        .then(data => {
            closeHardDeleteModal();
            showToast(data.message || "Student was permanently deleted.", false);
            const row = document.querySelector(`tr.interactive-row[data-id="${currentStudentId}"]`);
            if (row) row.remove();
        })
        .catch(() => {
            closeHardDeleteModal();
            window.location.reload();
        });
    }

    function showToast(msg, canUndo) {
        const toast = document.getElementById('ccaUndoToast');
        document.getElementById('toastMessage').textContent = msg;
        document.getElementById('btnToastUndo').style.display = canUndo ? 'inline' : 'none';
        toast.classList.add('visible');
        setTimeout(() => {
            hideToast();
        }, 6000);
    }

    function hideToast() {
        document.getElementById('ccaUndoToast').classList.remove('visible');
    }

    window.handleStudentStatusChange = function(selectElem, studentId) {
        const newStatus = selectElem.value;
        const oldStatus = selectElem.dataset.original;

        if (newStatus === oldStatus) return;

        selectElem.disabled = true;
        const prevBgClass = `status-pill-${oldStatus}`;
        const newBgClass = `status-pill-${newStatus}`;

        // Get school_year_id if filtered
        const urlParams = new URLSearchParams(window.location.search);
        const schoolYearId = urlParams.get('school_year_id') || '{{ ($selectedSchoolYear && $selectedSchoolYear !== "all") ? $selectedSchoolYear : "" }}';

        const token = document.querySelector('meta[name="csrf-token"]') 
            ? document.querySelector('meta[name="csrf-token"]').getAttribute('content') 
            : '{{ csrf_token() }}';

        fetch(`/admin/students/${studentId}/status`, {
            method: 'PATCH',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': token
            },
            body: JSON.stringify({
                status: newStatus,
                school_year_id: schoolYearId || null
            })
        })
        .then(response => {
            if (!response.ok) {
                return response.json().then(data => {
                    throw new Error(data.message || data.error || 'Server validation error');
                });
            }
            return response.json();
        })
        .then(data => {
            selectElem.disabled = false;
            selectElem.dataset.original = newStatus;

            // Sync all selects for this student (desktop + mobile)
            document.querySelectorAll(`select.status-select-pill[data-student-id="${studentId}"]`).forEach(sel => {
                sel.value = newStatus;
                sel.dataset.original = newStatus;
                sel.className = `status-select-pill status-pill-${newStatus}`;
            });

            showToast(data.message || `Status updated to ${data.status_lbl}.`, false);
        })
        .catch(err => {
            selectElem.disabled = false;
            selectElem.value = oldStatus;
            selectElem.className = `status-select-pill ${prevBgClass}`;

            alert(err.message || 'Failed to update student status.');
        });
    };
</script>
@endsection
