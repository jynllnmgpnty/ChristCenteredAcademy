@extends('layouts.dashboard')

@section('title', 'Teaching Schedule - ' . ($teacher->name ?? 'Faculty'))
@section('page_title', 'Teaching Schedule')

@section('content')
@php
    $selectedYearName = $selectedSchoolYear?->name ?? '2026–2027';
    $hasSchedules = $schedules->isNotEmpty();
    $currentDayName = now()->format('l');
@endphp

<style>
    /* ==========================================================================
       CCA TEACHING SCHEDULE STYLES — FACULTY PORTAL
       ========================================================================== */
    :root {
        --cca-navy: #07095a;
        --cca-navy-dark: #030443;
        --cca-navy-light: rgba(7, 9, 90, 0.06);
        --cca-red: #cf0707;
        --cca-yellow: #ffde1b;
        --cca-yellow-dark: #b45309;
        --cca-bg: #f8fafc;
        --cca-card: #ffffff;
        --cca-border: #e2e8f0;
        --cca-border-strong: #cbd5e1;
        --cca-text-main: #0f172a;
        --cca-text-muted: #64748b;
    }

    /* Page Header */
    .schedule-header-wrap {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
        flex-wrap: wrap;
        gap: 14px;
    }

    .schedule-title-area h3 {
        margin: 0 0 4px 0;
        font-family: var(--font-heading, 'Montserrat', sans-serif);
        color: var(--cca-navy);
        font-weight: 900;
        font-size: 1.45rem;
        letter-spacing: -0.01em;
    }

    .schedule-title-area p {
        color: var(--cca-text-muted);
        margin: 0;
        font-size: 0.88rem;
    }

    .faculty-badge-pill {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #ffffff;
        border: 1.5px solid var(--cca-navy);
        border-radius: 24px;
        padding: 7px 18px;
        font-size: 0.85rem;
        color: var(--cca-navy);
        font-weight: 800;
        box-shadow: 0 2px 8px rgba(7, 9, 90, 0.05);
    }

    /* Summary Stats Grid */
    .schedule-summary-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 16px;
        margin-bottom: 22px;
    }

    @media (max-width: 1024px) {
        .schedule-summary-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media (max-width: 520px) {
        .schedule-summary-grid {
            grid-template-columns: 1fr;
        }
    }

    .summary-metric-card {
        background: #ffffff;
        border: 1.5px solid var(--cca-border);
        border-radius: 16px;
        padding: 18px 20px;
        box-shadow: 0 4px 14px rgba(7, 9, 90, 0.03);
        display: flex;
        align-items: center;
        gap: 16px;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .summary-metric-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(7, 9, 90, 0.07);
    }

    .summary-metric-icon {
        width: 46px;
        height: 46px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .summary-metric-icon.blue { background: rgba(7, 9, 90, 0.08); color: var(--cca-navy); }
    .summary-metric-icon.gold { background: rgba(245, 158, 11, 0.12); color: #b45309; }
    .summary-metric-icon.green { background: rgba(21, 128, 61, 0.1); color: #15803d; }
    .summary-metric-icon.purple { background: rgba(126, 34, 206, 0.1); color: #7e22ce; }

    .summary-metric-info {
        flex: 1;
        min-width: 0;
    }

    .summary-metric-label {
        font-size: 0.74rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: var(--cca-text-muted);
        margin-bottom: 2px;
    }

    .summary-metric-value {
        font-family: var(--font-heading, 'Montserrat', sans-serif);
        font-size: 1.35rem;
        font-weight: 900;
        color: var(--cca-navy);
        line-height: 1.2;
    }

    .summary-metric-sub {
        font-size: 0.74rem;
        color: var(--cca-text-muted);
        margin-top: 2px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    /* Schedule Controls Bar */
    .schedule-controls-card {
        background: #ffffff;
        border: 1.5px solid var(--cca-border);
        border-radius: 16px;
        padding: 14px 20px;
        margin-bottom: 22px;
        box-shadow: 0 4px 16px rgba(7, 9, 90, 0.03);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px;
        border-left: 5px solid var(--cca-navy);
    }

    .controls-left-group,
    .controls-right-group {
        display: flex;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    .schedule-control-field {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .control-label {
        font-size: 0.78rem;
        font-weight: 800;
        color: var(--cca-navy);
        text-transform: uppercase;
        letter-spacing: 0.04em;
        white-space: nowrap;
        flex-shrink: 0;
    }

    .schedule-select {
        padding: 7px 14px;
        font-size: 0.84rem;
        border: 1.5px solid var(--cca-navy);
        border-radius: 20px;
        background: #ffffff;
        font-weight: 800;
        color: var(--cca-navy);
        cursor: pointer;
        outline: none;
        transition: all 0.2s ease;
        max-width: 100%;
    }

    .schedule-select:hover,
    .schedule-select:focus {
        border-color: var(--cca-red);
        box-shadow: 0 0 0 3px rgba(207, 7, 7, 0.12);
    }

    /* View Switcher Segmented Control */
    .view-segmented-control {
        display: inline-flex;
        background: #f1f5f9;
        padding: 4px;
        border-radius: 24px;
        border: 1px solid var(--cca-border);
    }

    .view-toggle-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 16px;
        border-radius: 20px;
        border: none;
        background: transparent;
        font-size: 0.82rem;
        font-weight: 800;
        color: var(--cca-text-muted);
        cursor: pointer;
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        white-space: nowrap;
    }

    .view-toggle-btn.active {
        background: var(--cca-navy);
        color: #ffffff;
        box-shadow: 0 2px 8px rgba(7, 9, 90, 0.22);
    }

    .view-toggle-btn:not(.active):hover {
        color: var(--cca-navy);
        background: rgba(7, 9, 90, 0.05);
    }

    .btn-print-schedule {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #ffffff;
        border: 1.5px solid var(--cca-navy);
        border-radius: 20px;
        padding: 7px 16px;
        font-size: 0.82rem;
        font-weight: 800;
        color: var(--cca-navy);
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .btn-print-schedule:hover {
        background: var(--cca-navy);
        color: #ffffff;
        box-shadow: 0 4px 12px rgba(7, 9, 90, 0.15);
    }

    /* Timetable Grid View */
    .timetable-wrapper {
        background: #ffffff;
        border-radius: 16px;
        border: 1.5px solid var(--cca-border);
        box-shadow: 0 4px 20px rgba(7, 9, 90, 0.05);
        overflow: hidden;
        margin-bottom: 24px;
    }

    .timetable-scroll {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .timetable-grid {
        width: 100%;
        border-collapse: collapse;
        min-width: 820px;
        table-layout: fixed;
    }

    .timetable-grid th {
        background: var(--cca-navy);
        color: #ffffff;
        font-family: var(--font-heading, 'Montserrat', sans-serif);
        font-weight: 800;
        font-size: 0.82rem;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        padding: 14px 10px;
        text-align: center;
        border-right: 1px solid rgba(255, 255, 255, 0.12);
    }

    .timetable-grid th.col-time {
        width: 145px;
        background: var(--cca-navy-dark);
        border-right: 2px solid var(--cca-yellow);
    }

    .timetable-grid th.is-today {
        background: #0d1b4a;
        color: var(--cca-yellow);
        position: relative;
    }

    .timetable-grid th.is-today::after {
        content: 'TODAY';
        display: block;
        font-size: 0.62rem;
        background: var(--cca-yellow);
        color: var(--cca-navy);
        border-radius: 10px;
        padding: 1px 6px;
        margin: 2px auto 0;
        width: fit-content;
        font-weight: 900;
    }

    .timetable-grid td {
        border: 1px solid #eef2f6;
        vertical-align: top;
        padding: 8px;
        height: 96px;
        background: #ffffff;
        position: relative;
    }

    .timetable-grid td.time-cell {
        background: #f8fafc;
        border-right: 2px solid #e2e8f0;
        font-size: 0.75rem;
        font-weight: 800;
        color: var(--cca-navy);
        text-align: center;
        vertical-align: middle;
        padding: 10px 8px;
        white-space: nowrap;
    }

    .timetable-grid td.col-today {
        background: rgba(255, 222, 27, 0.02);
    }

    /* Break Row */
    .timetable-grid tr.break-row td {
        height: 48px;
        background: #fffbeb !important;
        border-color: #fde68a !important;
        vertical-align: middle;
        text-align: center;
    }

    .timetable-grid tr.break-row td.time-cell {
        background: #fef3c7 !important;
        color: #92400e;
        font-weight: 900;
    }

    .break-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #fef3c7;
        border: 1px dashed #d97706;
        color: #b45309;
        font-size: 0.76rem;
        font-weight: 800;
        padding: 4px 14px;
        border-radius: 16px;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }

    /* Class Cards */
    .class-card {
        border-radius: 10px;
        padding: 10px 11px;
        margin-bottom: 6px;
        transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        cursor: pointer;
        position: relative;
        overflow: hidden;
        border-left: 4px solid var(--cca-navy);
        box-shadow: 0 2px 6px rgba(7, 9, 90, 0.04);
    }

    .class-card:last-child {
        margin-bottom: 0;
    }

    .class-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 18px rgba(7, 9, 90, 0.12);
        border-color: var(--cca-navy);
    }

    /* Card Color Schemes */
    .class-card.theme-blue {
        background: #eff6ff;
        border-color: #93c5fd;
        border-left: 4px solid #1d4ed8;
    }
    .class-card.theme-blue .card-subject { color: #1e3a8a; }

    .class-card.theme-green {
        background: #f0fdf4;
        border-color: #86efac;
        border-left: 4px solid #15803d;
    }
    .class-card.theme-green .card-subject { color: #14532d; }

    .class-card.theme-yellow {
        background: #fefce8;
        border-color: #fef08a;
        border-left: 4px solid #a16207;
    }
    .class-card.theme-yellow .card-subject { color: #713f12; }

    .class-card.theme-red {
        background: #fff1f2;
        border-color: #fca5a5;
        border-left: 4px solid #be123c;
    }
    .class-card.theme-red .card-subject { color: #881337; }

    .class-card.theme-purple {
        background: #faf5ff;
        border-color: #d8b4fe;
        border-left: 4px solid #7e22ce;
    }
    .class-card.theme-purple .card-subject { color: #581c87; }

    .class-card.theme-navy {
        background: #f8fafc;
        border-color: #cbd5e1;
        border-left: 4px solid var(--cca-navy);
    }
    .class-card.theme-navy .card-subject { color: var(--cca-navy); }

    .card-top-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 6px;
        margin-bottom: 4px;
    }

    .card-grade-badge {
        font-size: 0.68rem;
        font-weight: 800;
        padding: 2px 7px;
        border-radius: 10px;
        background: rgba(7, 9, 90, 0.09);
        color: var(--cca-navy);
        text-transform: uppercase;
        letter-spacing: 0.03em;
        white-space: nowrap;
    }

    .card-code-badge {
        font-size: 0.68rem;
        font-weight: 800;
        color: #64748b;
        font-family: monospace;
    }

    .card-subject {
        font-family: var(--font-heading, 'Montserrat', sans-serif);
        font-weight: 800;
        font-size: 0.85rem;
        margin-bottom: 5px;
        line-height: 1.25;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .card-meta-line {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 0.75rem;
        color: #334155;
        font-weight: 600;
        margin-bottom: 2px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .card-meta-line i {
        width: 12px;
        height: 12px;
        flex-shrink: 0;
        color: var(--cca-navy);
    }

    .card-time-pill {
        display: inline-block;
        font-size: 0.70rem;
        font-weight: 800;
        color: #07095a;
        background: rgba(255, 255, 255, 0.85);
        border: 1px solid rgba(7, 9, 90, 0.15);
        border-radius: 12px;
        padding: 2px 7px;
        margin-top: 4px;
    }

    /* Mobile Day View */
    .mobile-schedule-container {
        display: none;
    }

    .mobile-day-card {
        background: #ffffff;
        border-radius: 16px;
        border: 1.5px solid var(--cca-border);
        box-shadow: 0 4px 14px rgba(7, 9, 90, 0.04);
        margin-bottom: 16px;
        overflow: hidden;
    }

    .mobile-day-card.today-active {
        border: 2px solid var(--cca-navy);
        box-shadow: 0 6px 20px rgba(7, 9, 90, 0.12);
    }

    .mobile-day-header {
        background: var(--cca-navy);
        color: #ffffff;
        padding: 12px 18px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .mobile-day-card.today-active .mobile-day-header {
        background: var(--cca-navy-dark);
        border-bottom: 3px solid var(--cca-yellow);
    }

    .mobile-day-title {
        font-family: var(--font-heading, 'Montserrat', sans-serif);
        font-weight: 900;
        font-size: 0.95rem;
        letter-spacing: 0.03em;
        text-transform: uppercase;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .mobile-day-tag {
        font-size: 0.72rem;
        background: var(--cca-yellow);
        color: var(--cca-navy);
        padding: 2px 8px;
        border-radius: 10px;
        font-weight: 800;
    }

    .mobile-day-body {
        padding: 14px;
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .mobile-empty-day {
        text-align: center;
        padding: 18px;
        color: var(--cca-text-muted);
        font-size: 0.84rem;
        font-style: italic;
    }

    /* List View Table Styling */
    .list-view-container {
        display: none;
        background: #ffffff;
        border-radius: 16px;
        border: 1.5px solid var(--cca-border);
        box-shadow: 0 4px 16px rgba(7, 9, 90, 0.04);
        overflow: hidden;
        margin-bottom: 24px;
    }

    .schedule-table-wrap {
        overflow-x: auto;
    }

    .cca-list-table {
        width: 100%;
        border-collapse: collapse;
    }

    .cca-list-table th {
        background: var(--cca-navy);
        color: #ffffff;
        font-size: 0.78rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        padding: 14px 16px;
        text-align: left;
    }

    .cca-list-table td {
        padding: 14px 16px;
        font-size: 0.88rem;
        border-bottom: 1px solid #f1f5f9;
        color: #1e293b;
        vertical-align: middle;
    }

    .cca-list-table tr:hover td {
        background: #f8fafc;
    }

    .cca-badge-day {
        display: inline-block;
        font-size: 0.74rem;
        font-weight: 800;
        padding: 3px 10px;
        border-radius: 12px;
        background: rgba(7, 9, 90, 0.08);
        color: var(--cca-navy);
    }

    .cca-badge-grade {
        display: inline-block;
        font-size: 0.74rem;
        font-weight: 800;
        padding: 3px 10px;
        border-radius: 12px;
        background: #e0f2fe;
        color: #0369a1;
    }

    /* Empty State */
    .schedule-empty-card {
        background: #ffffff;
        border-radius: 18px;
        border: 1.5px solid var(--cca-border);
        padding: 48px 24px;
        text-align: center;
        box-shadow: 0 4px 16px rgba(7, 9, 90, 0.03);
        margin-bottom: 24px;
    }

    .empty-icon-wrap {
        width: 64px;
        height: 64px;
        background: rgba(7, 9, 90, 0.06);
        color: var(--cca-navy);
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 14px;
    }

    /* Mobile media query toggle */
    @media (max-width: 768px) {
        .timetable-wrapper {
            display: none !important;
        }
        .mobile-schedule-container {
            display: block !important;
        }
    }

    /* Print Stylesheet */
    @media print {
        header, .sidebar, .sidebar-overlay, .portal-bnav, .portal-scrim, .portal-sheet,
        .portal-bottom-nav, .cca-public-bnav, .cca-public-scrim, .cca-public-sheet, .cca-mobile-bottom-nav,
        .bottom-nav, .schedule-controls-card, .btn-print-schedule, .view-segmented-control,
        .chatbot-toggle, .chatbot-window, .cca-explore-launcher, .att-mobile-sticky-save,
        .topbar, .app-header {
            display: none !important;
            visibility: hidden !important;
        }
        body {
            background: #ffffff !important;
            color: #000000 !important;
            padding: 0 !important;
        }
        .main-content, .dashboard-container {
            margin: 0 !important;
            padding: 0 !important;
            max-width: 100% !important;
        }
        .timetable-wrapper {
            display: block !important;
            box-shadow: none !important;
            border: 1px solid #000 !important;
        }
        .mobile-schedule-container {
            display: none !important;
        }
        .timetable-grid {
            min-width: 100% !important;
        }
        .timetable-grid th {
            background: #f1f5f9 !important;
            color: #000 !important;
            border: 1px solid #000 !important;
        }
        .timetable-grid td {
            border: 1px solid #94a3b8 !important;
        }
        .class-card {
            border: 1px solid #000 !important;
            box-shadow: none !important;
            background: #ffffff !important;
        }
        .print-header-banner {
            display: block !important;
            margin-bottom: 20px;
            padding-bottom: 10px;
        }
    }

    .print-header-banner {
        display: none;
    }
</style>

{{-- Print Header (Visible only when printed) --}}
<div class="print-header-banner">
    <div style="display:flex; align-items:center; gap:16px; border-bottom:2px solid #07095a; padding-bottom:12px;">
        <img src="{{ asset('images/logo1.png') }}" alt="CCA Crest" style="width:65px; height:65px; object-fit:contain; flex-shrink:0;">
        <div style="flex:1;">
            <h1 style="margin:0; color:#07095a; font-family:'Outfit','Montserrat',sans-serif; font-size:1.35rem; font-weight:900; letter-spacing:0.02em; text-transform:uppercase;">Christ Centered Academy of Lipa City Inc.</h1>
            <div style="font-size:0.8rem; color:#475569; font-weight:600; margin-top:2px;">Purok 1, Inosluban, Lipa City, Batangas &bull; School ID: 427030 &bull; Tel: (043) 404-9927</div>
            <div style="font-size:0.85rem; color:#cf0707; font-weight:800; text-transform:uppercase; letter-spacing:0.04em; margin-top:4px;">Official Faculty Teaching Schedule &amp; Timetable</div>
        </div>
        <div style="text-align:right; font-size:0.75rem; color:#475569; line-height:1.45; flex-shrink:0;">
            <div><strong>Faculty:</strong> {{ $teacher->name }}</div>
            <div><strong>Academic Year:</strong> {{ $selectedYearName }}</div>
            <div><strong>Weekly Load:</strong> {{ $totalHours }} Hours ({{ $totalPeriods }} Periods)</div>
            <div><strong>Printed:</strong> {{ now()->format('M d, Y h:i A') }}</div>
        </div>
    </div>
</div>

{{-- 1. Schedule Header Banner --}}
<div class="schedule-header-wrap">
    <div class="schedule-title-area">
        <h3>Teaching Schedule</h3>
        <p>Your official teaching timetable, classroom locations, and weekly class schedule.</p>
    </div>
    <div style="display:flex; align-items:center; gap:10px;">
        <span class="faculty-badge-pill">
            <i data-lucide="shield-check" style="width:16px;height:16px;color:#07095a;"></i>
            <span>{{ $teacher->name }}</span>
        </span>
        <button type="button" class="btn-print-schedule" onclick="window.print()" title="Print or save as PDF">
            <i data-lucide="printer" style="width:15px;height:15px;"></i>
            <span>Print Timetable</span>
        </button>
    </div>
</div>

{{-- 2. Summary Metric Cards --}}
<div class="schedule-summary-grid">
    <div class="summary-metric-card">
        <div class="summary-metric-icon blue">
            <i data-lucide="clock" style="width:22px;height:22px;"></i>
        </div>
        <div class="summary-metric-info">
            <div class="summary-metric-label">Weekly Load</div>
            <div class="summary-metric-value">{{ $totalHours }} <span style="font-size:0.85rem; font-weight:700;">hrs</span></div>
            <div class="summary-metric-sub">{{ $totalPeriods }} class period{{ $totalPeriods === 1 ? '' : 's' }}/week</div>
        </div>
    </div>

    <div class="summary-metric-card">
        <div class="summary-metric-icon gold">
            <i data-lucide="users" style="width:22px;height:22px;"></i>
        </div>
        <div class="summary-metric-info">
            <div class="summary-metric-label">Grade Levels</div>
            <div class="summary-metric-value">{{ count($availableGradeLevels) }}</div>
            <div class="summary-metric-sub">
                @if(count($availableGradeLevels) > 0)
                    {{ implode(', ', $availableGradeLevels) }}
                @else
                    None assigned
                @endif
            </div>
        </div>
    </div>

    <div class="summary-metric-card">
        <div class="summary-metric-icon green">
            <i data-lucide="book-open" style="width:22px;height:22px;"></i>
        </div>
        <div class="summary-metric-info">
            <div class="summary-metric-label">Subjects</div>
            <div class="summary-metric-value">{{ $distinctSubjectsCount }}</div>
            <div class="summary-metric-sub">Distinct courses taught</div>
        </div>
    </div>

    <div class="summary-metric-card">
        <div class="summary-metric-icon purple">
            <i data-lucide="map-pin" style="width:22px;height:22px;"></i>
        </div>
        <div class="summary-metric-info">
            <div class="summary-metric-label">Assigned Rooms</div>
            <div class="summary-metric-value">{{ count($distinctRooms) }}</div>
            <div class="summary-metric-sub">
                @if(count($distinctRooms) > 0)
                    {{ implode(', ', array_slice($distinctRooms, 0, 3)) }}{{ count($distinctRooms) > 3 ? '...' : '' }}
                @else
                    Room TBA
                @endif
            </div>
        </div>
    </div>
</div>

{{-- 3. Filter & View Controls Card --}}
<div class="schedule-controls-card">
    <div class="controls-left-group">
        {{-- Academic Year Selector --}}
        <form method="GET" action="{{ route('teacher.schedule.index') }}" id="schoolYearFilterForm" style="display:flex; align-items:center; gap:8px;">
            @if($selectedGradeLevel)
                <input type="hidden" name="grade_level" value="{{ $selectedGradeLevel }}">
            @endif
            <span class="control-label"><i data-lucide="calendar" style="width:13px;height:13px;display:inline;vertical-align:-1px;"></i> S.Y.:</span>
            <select name="school_year_id" class="schedule-select" onchange="document.getElementById('schoolYearFilterForm').submit()">
                @foreach($schoolYears as $sy)
                    <option value="{{ $sy->id }}" {{ $selectedSchoolYear?->id == $sy->id ? 'selected' : '' }}>
                        {{ $sy->name }} {{ $sy->is_current ? '(Current)' : '' }}
                    </option>
                @endforeach
            </select>
        </form>

        {{-- Grade Level Filter --}}
        @if(count($availableGradeLevels) > 1)
            <form method="GET" action="{{ route('teacher.schedule.index') }}" id="gradeLevelFilterForm" style="display:flex; align-items:center; gap:8px;">
                @if($selectedSchoolYear)
                    <input type="hidden" name="school_year_id" value="{{ $selectedSchoolYear->id }}">
                @endif
                <span class="control-label"><i data-lucide="filter" style="width:13px;height:13px;display:inline;vertical-align:-1px;"></i> Grade:</span>
                <select name="grade_level" class="schedule-select" onchange="document.getElementById('gradeLevelFilterForm').submit()">
                    <option value="">All Grade Levels ({{ count($availableGradeLevels) }})</option>
                    @foreach($availableGradeLevels as $gl)
                        <option value="{{ $gl }}" {{ $selectedGradeLevel === $gl ? 'selected' : '' }}>{{ $gl }}</option>
                    @endforeach
                </select>
            </form>
        @endif
    </div>

    <div class="controls-right-group">
        {{-- View Switcher Segmented Control --}}
        <div class="view-segmented-control" role="group" aria-label="Schedule View Options">
            <button type="button" class="view-toggle-btn active" id="viewBtnGrid" onclick="switchScheduleView('grid')">
                <i data-lucide="calendar-range" style="width:14px;height:14px;"></i>
                <span>Timetable Grid</span>
            </button>
            <button type="button" class="view-toggle-btn" id="viewBtnList" onclick="switchScheduleView('list')">
                <i data-lucide="list" style="width:14px;height:14px;"></i>
                <span>List View</span>
            </button>
        </div>
    </div>
</div>

@if(!$hasSchedules)
    {{-- Empty State --}}
    <div class="schedule-empty-card">
        <div class="empty-icon-wrap">
            <i data-lucide="calendar-x" style="width:32px;height:32px;"></i>
        </div>
        <h4 style="font-family:var(--font-heading); color:var(--cca-navy); font-size:1.2rem; font-weight:900; margin:0 0 6px 0;">
            No Teaching Schedules Found
        </h4>
        <p style="color:var(--cca-text-muted); font-size:0.88rem; max-width:480px; margin:0 auto 16px auto;">
            @if($selectedGradeLevel)
                No classes scheduled for <strong>{{ $selectedGradeLevel }}</strong> in S.Y. {{ $selectedYearName }}. Try viewing all grade levels.
            @else
                There are no scheduled class periods assigned to your teaching load for <strong>{{ $selectedYearName }}</strong> yet.
            @endif
        </p>
        @if($selectedGradeLevel)
            <a href="{{ route('teacher.schedule.index', ['school_year_id' => $selectedSchoolYear?->id]) }}" class="btn-print-schedule" style="text-decoration:none; display:inline-flex;">
                Clear Grade Filter
            </a>
        @else
            <a href="{{ route('teacher.dashboard') }}" class="btn-print-schedule" style="text-decoration:none; display:inline-flex;">
                Return to Dashboard
            </a>
        @endif
    </div>
@else
    {{-- 4. Timetable Grid View (Desktop & Tablet) --}}
    <div class="timetable-wrapper" id="timetableGridView">
        <div class="timetable-scroll">
            <table class="timetable-grid">
                <thead>
                    <tr>
                        <th class="col-time"><i data-lucide="clock" style="width:13px;height:13px;display:inline;vertical-align:-1px;"></i> Period</th>
                        @foreach($daysOfWeek as $day)
                            <th class="{{ $day === $currentDayName ? 'is-today' : '' }}">
                                {{ $day }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($timeSlots as $slot)
                        @if($slot['is_break'])
                            {{-- Break Time Row --}}
                            <tr class="break-row">
                                <td class="time-cell">{{ $slot['label'] }}</td>
                                <td colspan="{{ count($daysOfWeek) }}">
                                    <div class="break-badge">
                                        <i data-lucide="coffee" style="width:13px;height:13px;"></i>
                                        <span>{{ $slot['break_title'] ?? 'Break Time' }}</span>
                                    </div>
                                </td>
                            </tr>
                        @else
                            {{-- Standard Teaching Class Row --}}
                            <tr>
                                <td class="time-cell">{{ $slot['label'] }}</td>
                                @foreach($daysOfWeek as $day)
                                    @php
                                        $classes = $schedulesGrid[$slot['start']][$day] ?? collect();
                                        $isColToday = ($day === $currentDayName);
                                    @endphp
                                    <td class="{{ $isColToday ? 'col-today' : '' }}">
                                        @foreach($classes as $c)
                                            @php
                                                $themeClass = 'theme-' . ($c->color_theme['name'] ?? 'navy');
                                                $subj = $c->subjectAssignment?->subject;
                                                $gradeLevel = $c->subjectAssignment?->grade_level;
                                            @endphp
                                            <div class="class-card {{ $themeClass }}" title="{{ $subj?->name }} ({{ $gradeLevel }})">
                                                <div class="card-top-row">
                                                    @if($gradeLevel)
                                                        <span class="card-grade-badge">{{ $gradeLevel }}</span>
                                                    @endif
                                                    @if($subj?->code)
                                                        <span class="card-code-badge">{{ $subj->code }}</span>
                                                    @endif
                                                </div>
                                                <div class="card-subject">{{ $subj?->name ?? 'Subject' }}</div>
                                                <div class="card-meta-line">
                                                    <i data-lucide="map-pin"></i>
                                                    <span>{{ $c->room ? 'Room ' . $c->room : 'Room TBA' }}</span>
                                                </div>
                                                <div class="card-time-pill">{{ $c->formatted_time }}</div>
                                            </div>
                                        @endforeach
                                    </td>
                                @endforeach
                            </tr>
                        @endif
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- 5. Mobile Day Card View (< 768px) --}}
    <div class="mobile-schedule-container" id="mobileDayView">
        @foreach($daysOfWeek as $day)
            @php
                $dayClasses = $schedulesByDay[$day] ?? collect();
                $isToday = ($day === $currentDayName);
            @endphp
            <div class="mobile-day-card {{ $isToday ? 'today-active' : '' }}">
                <div class="mobile-day-header">
                    <div class="mobile-day-title">
                        <i data-lucide="calendar" style="width:16px;height:16px;"></i>
                        <span>{{ $day }}</span>
                        @if($isToday)
                            <span class="mobile-day-tag">TODAY</span>
                        @endif
                    </div>
                    <div style="font-size:0.75rem; color:#ffde1b; font-weight:800;">
                        {{ $dayClasses->count() }} class{{ $dayClasses->count() === 1 ? '' : 'es' }}
                    </div>
                </div>

                <div class="mobile-day-body">
                    @forelse($dayClasses as $c)
                        @php
                            $themeClass = 'theme-' . ($c->color_theme['name'] ?? 'navy');
                            $subj = $c->subjectAssignment?->subject;
                            $gradeLevel = $c->subjectAssignment?->grade_level;
                        @endphp
                        <div class="class-card {{ $themeClass }}" style="border-radius:12px; padding:12px 14px;">
                            <div class="card-top-row">
                                @if($gradeLevel)
                                    <span class="card-grade-badge">{{ $gradeLevel }}</span>
                                @endif
                                @if($subj?->code)
                                    <span class="card-code-badge">{{ $subj->code }}</span>
                                @endif
                            </div>
                            <div class="card-subject" style="font-size:0.95rem;">{{ $subj?->name }}</div>
                            <div class="card-meta-line" style="font-size:0.8rem;">
                                <i data-lucide="clock"></i>
                                <strong>{{ $c->formatted_time }}</strong>
                            </div>
                            <div class="card-meta-line" style="font-size:0.8rem;">
                                <i data-lucide="map-pin"></i>
                                <span>{{ $c->room ? 'Room ' . $c->room : 'Room TBA' }}</span>
                            </div>
                        </div>
                    @empty
                        <div class="mobile-empty-day">
                            No teaching classes scheduled for {{ $day }}.
                        </div>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>

    {{-- 6. Detailed List Table View (Alternative) --}}
    <div class="list-view-container" id="scheduleListView">
        <div class="schedule-table-wrap">
            <div class="desktop-table-view">
                <table class="cca-list-table">
                    <thead>
                        <tr>
                            <th>Day</th>
                            <th>Time Period</th>
                            <th>Grade Level</th>
                            <th>Subject Code</th>
                            <th>Subject Title</th>
                            <th>Classroom / Room</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($schedules as $sched)
                            @php
                                $subj = $sched->subjectAssignment?->subject;
                                $grade = $sched->subjectAssignment?->grade_level;
                            @endphp
                            <tr>
                                <td>
                                    <span class="cca-badge-day">{{ $sched->day_of_week }}</span>
                                </td>
                                <td>
                                    <div style="display:flex; align-items:center; gap:6px; font-weight:800; color:var(--cca-navy);">
                                        <i data-lucide="clock" style="width:14px;height:14px;color:var(--cca-navy);"></i>
                                        <span>{{ $sched->formatted_time }}</span>
                                    </div>
                                </td>
                                <td>
                                    <span class="cca-badge-grade">{{ $grade ?? 'N/A' }}</span>
                                </td>
                                <td>
                                    <code style="font-weight:800; color:var(--cca-navy); background:#f1f5f9; padding:2px 6px; border-radius:6px;">{{ $subj?->code ?? '—' }}</code>
                                </td>
                                <td>
                                    <div style="font-weight:800; color:#0f172a;">{{ $subj?->name ?? 'N/A' }}</div>
                                </td>
                                <td>
                                    <div style="display:flex; align-items:center; gap:6px; color:#475569; font-weight:700;">
                                        <i data-lucide="map-pin" style="width:13px;height:13px;color:var(--cca-navy);"></i>
                                        <span>{{ $sched->room ? 'Room ' . $sched->room : 'TBA' }}</span>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards View for List Mode --}}
            <div class="mobile-cards-view" style="padding: 12px;">
                @foreach($schedules as $sched)
                    @php
                        $subj = $sched->subjectAssignment?->subject;
                        $grade = $sched->subjectAssignment?->grade_level;
                    @endphp
                    <div class="portal-card-record" style="margin-bottom: 12px; border-left: 3px solid #07095a;">
                        <div class="portal-card-header" style="display:flex; justify-content:space-between; align-items:flex-start; gap:8px; margin-bottom:6px;">
                            <div style="min-width:0; flex:1;">
                                <div style="font-weight:800; color:#0f172a; font-size:0.95rem; word-break:break-word;">
                                    {{ $subj?->name ?? 'N/A' }}
                                </div>
                                <div style="display:flex; gap:6px; align-items:center; margin-top:4px;">
                                    @if($subj?->code)
                                        <code style="font-weight:800; color:var(--cca-navy); background:#f1f5f9; padding:2px 6px; border-radius:4px; font-size:0.72rem;">{{ $subj->code }}</code>
                                    @endif
                                    @if($grade)
                                        <span class="cca-badge-grade" style="font-size:0.7rem; padding:2px 6px;">{{ $grade }}</span>
                                    @endif
                                </div>
                            </div>
                            <div style="text-align:right; flex-shrink:0;">
                                <span class="cca-badge-day" style="font-size:0.72rem;">{{ $sched->day_of_week }}</span>
                            </div>
                        </div>

                        <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; margin-top:8px; background:#f8fafc; padding:8px 10px; border-radius:6px; font-size:0.8rem;">
                            <div style="display:flex; align-items:center; gap:5px; font-weight:800; color:var(--cca-navy);">
                                <i data-lucide="clock" style="width:13px;height:13px;color:var(--cca-navy);"></i>
                                <span>{{ $sched->formatted_time }}</span>
                            </div>
                            <div style="display:flex; align-items:center; gap:5px; color:#475569; font-weight:700;">
                                <i data-lucide="map-pin" style="width:13px;height:13px;color:var(--cca-navy);"></i>
                                <span>{{ $sched->room ? 'Room ' . $sched->room : 'TBA' }}</span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endif

<script>
    function switchScheduleView(viewType) {
        const gridView = document.getElementById('timetableGridView');
        const mobileView = document.getElementById('mobileDayView');
        const listView = document.getElementById('scheduleListView');
        const btnGrid = document.getElementById('viewBtnGrid');
        const btnList = document.getElementById('viewBtnList');

        if (!gridView || !listView) return;

        if (viewType === 'list') {
            gridView.style.display = 'none';
            if (mobileView) mobileView.style.display = 'none';
            listView.style.display = 'block';

            btnGrid.classList.remove('active');
            btnList.classList.add('active');
        } else {
            listView.style.display = 'none';
            gridView.style.display = '';
            if (mobileView) mobileView.style.display = '';

            btnList.classList.remove('active');
            btnGrid.classList.add('active');
        }
    }
</script>
@endsection
